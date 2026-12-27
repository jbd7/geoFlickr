<?php
/**
* Template Name: Photo location map
*
* Content of the map popup. Its styles and scripts are loaded from geoflickr.php.
*/

// Exit if the file is opened directly instead of being loaded by WordPress
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> style="margin-top:0px!important">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>" />
<?php
// Most themes let WordPress print the title in wp_head(). Print it here only for those that don't.
if ( ! current_theme_supports( 'title-tag' ) && ! has_action( 'wp_head', '_block_template_render_title_tag' ) ) {
	echo '<title>' . esc_html( wp_get_document_title() ) . '</title>';
}

wp_head();
?>
</head>

<body>
	<div id="loader" style="text-align: center; margin: auto;"></div>

	<div id="geoflickr_map"></div>
</body>

</html>
