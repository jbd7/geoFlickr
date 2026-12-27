#!/usr/bin/env bash
# Stop a release when the version numbers disagree, the version is not higher than the
# public one, or the files mention the tools used to write them.
#
# WordPress.org serves the version named in "Stable tag", while sites compare the
# plugin's "Version" header to decide whether to update. If the two differ, users
# get no update, or are offered the same update again and again.
#
# Expects: SLUG, PLUGIN_DIR, ASSETS_DIR, MAIN_FILE
# Optional: VERSION_CONSTANT (PHP constant holding the version), RELEASE_TAG (set for a release)
set -euo pipefail

main="$PLUGIN_DIR/$MAIN_FILE"
readme="$PLUGIN_DIR/readme.txt"
failed=0

fail() {
	echo "::error::$1"
	failed=1
}

# Print the value of the first "Name: value" line of a file, or nothing if there is none.
header() {
	tr -d '\r' < "$2" | sed -nE "s/^[[:space:]*]*$1:[[:space:]]*(.*[^[:space:]])[[:space:]]*$/\1/p" | sed -n 1p
}

version=$(header "Version" "$main")
stable=$(header "Stable tag" "$readme")

echo "Version in $MAIN_FILE: ${version:-missing}"
echo "Stable tag in readme.txt: ${stable:-missing}"

if [[ ! $version =~ ^[0-9]+(\.[0-9]+)*$ ]]; then
	fail "The Version header of $MAIN_FILE is missing or is not a plain number such as 1.2.3."
	exit 1
fi

[[ $stable == "$version" ]] || fail "Stable tag is '$stable' but the plugin version is '$version'."

if [[ -n ${VERSION_CONSTANT:-} ]]; then
	constant=$(sed -nE "s/^[[:space:]]*define\([[:space:]]*['\"]$VERSION_CONSTANT['\"][[:space:]]*,[[:space:]]*['\"]([^'\"]*)['\"].*/\1/p" "$main" | sed -n 1p)
	echo "$VERSION_CONSTANT: ${constant:-missing}"
	[[ $constant == "$version" ]] || fail "$VERSION_CONSTANT is '$constant' but the plugin version is '$version'."
fi

grep -qE "^= ${version//./\\.}[ =]" "$readme" || fail "readme.txt has no changelog entry for $version."

# Everything sent to WordPress.org: file names, text, and text inside images (-a).
# The svn commit message needs no check: the deploy action always writes
# "Update to version <number> from GitHub".
words='claude|anthropic|\[[0-9]{6}\]\[cc\]'
mentions=$( { grep -rliaE "$words" "$PLUGIN_DIR" "$ASSETS_DIR" || [[ $? == 1 ]]; find "$PLUGIN_DIR" "$ASSETS_DIR" | { grep -iE "$words" || [[ $? == 1 ]]; }; } | sort -u)
if [[ -n $mentions ]]; then
	while IFS= read -r file; do fail "Mentions an AI tool, which must not reach WordPress.org: $file"; done <<< "$mentions"
fi

# WordPress compares versions part by part, so 1.5 is OLDER than 1.41 (5 is less than 41)
# and sites would never be offered it. Work in progress may still have the public version.
info=$(curl -sS --retry 3 "https://api.wordpress.org/plugins/info/1.0/$SLUG.json")
public=$(php -r '
	$info = json_decode( stream_get_contents( STDIN ), true );
	if ( isset( $info["version"] ) ) { echo $info["version"]; }
	elseif ( ( $info["error"] ?? "" ) === "Plugin not found." ) { echo "none"; }
' <<< "$info")
echo "Public version on WordPress.org: ${public:-unknown}"
if [[ -z $public ]]; then
	fail "Could not read the public version from WordPress.org."
elif [[ $public != none ]]; then
	[[ -n ${RELEASE_TAG:-} ]] && operator='>' || operator='>='
	php -r 'exit( version_compare( $argv[1], $argv[2], $argv[3] ) ? 0 : 1 );' -- "$version" "$public" "$operator" ||
		fail "Version $version is not higher than the public version $public, so sites would not be offered it."
fi

if [[ -n ${RELEASE_TAG:-} ]]; then
	echo "Git tag: $RELEASE_TAG"
	[[ ${RELEASE_TAG#v} == "$version" ]] || fail "The git tag is '$RELEASE_TAG' but the plugin version is '$version'."

	# The deploy action ends without an error when the version already exists, so a forgotten
	# version bump would look like a successful release.
	status=$(curl -sS -o /dev/null -w '%{http_code}' --retry 3 "https://plugins.svn.wordpress.org/$SLUG/tags/$version/")
	case $status in
		404) echo "Version $version is not on WordPress.org yet." ;;
		200) fail "Version $version is already on WordPress.org." ;;
		*) fail "Could not check WordPress.org for version $version (HTTP $status)." ;;
	esac
fi

if [[ -n ${GITHUB_OUTPUT:-} && $failed == 0 ]]; then
	echo "version=$version" >> "$GITHUB_OUTPUT"
fi
exit "$failed"
