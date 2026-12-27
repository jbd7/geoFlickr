#!/usr/bin/env bash
# Stop a release when the version numbers disagree.
#
# WordPress.org serves the version named in "Stable tag", while sites compare the
# plugin's "Version" header to decide whether to update. If the two differ, users
# get no update, or are offered the same update again and again.
#
# Expects: SLUG, PLUGIN_DIR, MAIN_FILE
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
