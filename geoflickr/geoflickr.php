<?php

	/*
	 * Plugin Name: GeoFlickr
	 * Plugin URI: https://www.wordpress.org/plugins/geoflickr/
	 * Description: GeoFlickr displays a map of the location where the photo was taken, for all embedded Flickr photos that contain GPS coordinates.
	 * Author: jbd7
	 * Author URI: https://github.com/jbd7
	 * License: GPL-3.0-or-later
	 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
	 * Version: 1.50
	 * Requires at least: 5.0
	 * Requires PHP: 5.3
	 * Text Domain: geoflickr
	 * 
	 * Copyright (c) 2016 - 2026 jbd7. All rights reserved.
	 * 
	 * This program is free software: you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation, either version 3 of the License, or (at your option) any later version.
	 * 
	 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
	 * 
	 * You should have received a copy of the GNU General Public License along with this program. If not, see <https://www.gnu.org/licenses/>.
	 */	 

	// Exit if the file is opened directly instead of being loaded by WordPress
	if ( ! defined( 'ABSPATH' ) ) {
		exit;
	}

	# Thanks to the original author of Flickr foto info: Tarique Sani (www.sanisoft.com)
	
	# Uncomment the next two lines to see error messages if things fail...
	# error_reporting(E_ALL);
	# ini_set("display_errors", 1);

	define('GEOFLICKR_VERSION', '1.50'); // Use this constant wherever versioning is needed

	add_action('admin_menu', 'geoflickr_config_page');
	add_action('admin_init', 'geoflickr_admininit' );


	// Version added to the address of a script or stylesheet. It includes the time the file was changed:
	// browsers can keep these files for days, and a page refresh doesn't renew those of the popup.
	function geoflickr_file_version( $file ) {
		$path = dirname( __FILE__ ) . '/' . $file;
		return GEOFLICKR_VERSION . ( file_exists( $path ) ? '.' . filemtime( $path ) : '' );
	}


	// The Flickr photo ID in the address, digits only, or '' if there is none
	function geoflickr_get_photo_id() {
		$geoflickr_id = get_query_var( 'geoflickr_id' );
		return is_scalar( $geoflickr_id ) ? preg_replace( '/\D/', '', (string) $geoflickr_id ) : '';
	}


	// Remembers whether a part of the page contains Flickr photos, and returns that part unchanged.
	// Called without argument, only tells whether some were found.
	function geoflickr_watch_content( $html = null ) {
		static $found = false;
		if ( func_num_args() === 0 ) {
			return $found;
		}
		if ( ! $found && is_string( $html ) && false !== stripos( $html, 'flickr' ) ) {
			$found = true;
		}
		return $html;
	}

	// Late priority, to see the final HTML: posts and pages, blocks (including block themes and block widgets),
	// shortcodes, widgets, featured images, and descriptions of categories and tags
	foreach ( array( 'the_content', 'render_block', 'do_shortcode_tag', 'widget_text', 'widget_custom_html_content', 'post_thumbnail_html', 'term_description' ) as $geoflickr_hook ) {
		add_filter( $geoflickr_hook, 'geoflickr_watch_content', PHP_INT_MAX );
	}
	unset( $geoflickr_hook );


	// Runs at the end of the page, once its content is known, to load the balloon only where there are Flickr photos
	function geoflickr_load_toolbar() {
			// The map popup has its own scripts, see geoflickr_load_mapjs()
			if ( '' != get_query_var( 'geoflickr_id' ) ) {
				return;
			}

			/**
			 * Filters whether the balloon is loaded on the current page.
			 *
			 * Return true for photos that the plugin can't see, for example written in a theme file.
			 *
			 * @param bool $load Whether Flickr photos were found in the page.
			 */
			if ( ! apply_filters( 'geoflickr_load_toolbar', geoflickr_watch_content() ) ) {
				return;
			}

			wp_enqueue_style('thickbox');
			wp_enqueue_style( 'geoflickr_flickrToolbarCss', plugin_dir_url( __FILE__ ) . 'css/geoflickr_toolbar.css', array(), geoflickr_file_version( 'css/geoflickr_toolbar.css' ) );

			wp_enqueue_script('thickbox');

			// thickbox is left out of the dependencies: a theme that removes it would otherwise block this script too.
			// Before WordPress 6.3, the last argument only means "load in the footer"
			wp_enqueue_script(
				'geoflickr_flickrToolbarJs',
				plugin_dir_url( __FILE__ ) . 'js/geoflickr_toolbar.js',
				array('jquery'),
				geoflickr_file_version( 'js/geoflickr_toolbar.js' ),
				array( 'strategy' => 'defer', 'in_footer' => true )
			);

			wp_localize_script( 'geoflickr_flickrToolbarJs', 'geoflickr_vars', array(
				'geoflickrexcludedclasses' => get_option('geoflickr_excludedclasses', ''),
				'geoflickrrequiredclasses' => get_option('geoflickr_requiredclasses', ''),
				'geoflickrverticaloffset' => get_option('geoflickr_verticaloffset', ''),
				'geoflickrplugindirurl' => plugin_dir_url( __FILE__ )
			) );
	}
	// Before priority 20, when WordPress prints the scripts and styles of the footer
	add_action( 'wp_footer', 'geoflickr_load_toolbar', 1 );


	function geoflickr_register_query_vars( $vars ) {
		$vars[] = 'geoflickr_id';
		return $vars;
	}
	add_filter( 'query_vars', 'geoflickr_register_query_vars' );



	function geoflickr_load_map( $template ) {
		if ( '' != get_query_var( 'geoflickr_id' ) ) {
			// 99: after the styles and scripts of the theme and the other plugins
			add_action( 'wp_enqueue_scripts', 'geoflickr_load_mapcss', 99 );
			add_action( 'wp_enqueue_scripts', 'geoflickr_load_mapjs', 99 );
			// Keep search engines from indexing the popup as a page of its own
			add_filter( 'wp_robots', 'wp_robots_no_robots' );
			$template = dirname( __FILE__ ) . '/map.php';
		}
		return $template;
	}
	// template_include runs for every kind of page (posts, home, categories, search...), whereas
	// single_template and page_template left the popup showing the normal page everywhere else.
	// Late priority, so that a theme or plugin choosing its own template doesn't replace the map.
	add_filter( 'template_include', 'geoflickr_load_map', 99 );


	// Thickbox leaves a "&" at the end of the popup's address, which WordPress would remove with a
	// redirect: the page would load twice before the map shows
	function geoflickr_no_redirect( $redirect_url ) {
		return '' != get_query_var( 'geoflickr_id' ) ? false : $redirect_url;
	}
	add_filter( 'redirect_canonical', 'geoflickr_no_redirect' );


	function geoflickr_load_mapcss() {
		// Remove the styles that may conflict with the blank template
		wp_styles()->queue = array();
		wp_enqueue_style( 'geoflickr_flickrMapCss', plugin_dir_url( __FILE__ ) . 'css/geoflickr_popup.css', array(), geoflickr_file_version( 'css/geoflickr_popup.css' ) );
	}


	function geoflickr_load_mapjs() {
		wp_enqueue_script( 'geoflickr_flickrMapJs', plugin_dir_url( __FILE__ ) . 'js/geoflickr_popup.js', array('jquery'), geoflickr_file_version( 'js/geoflickr_popup.js' ), false );
		wp_localize_script( 'geoflickr_flickrMapJs', 'geoflickr_map_vars', array(
			'flickr_api_key' => get_option( 'geoflickr_flickrapikey', '' ),
			'flickr_id' => geoflickr_get_photo_id()
		) );

		$google_js_url = 'https://maps.googleapis.com/maps/api/js';
		$google_api_key = get_option( 'geoflickr_googleapikey', '' );
		if ( $google_api_key ) {
			$google_js_url .= '?key=' . rawurlencode( $google_api_key ) . '&callback=geoflickr_hideloader';
		}
		wp_enqueue_script( 'geoflickr_googlemaps', $google_js_url, array('geoflickr_flickrMapJs'), GEOFLICKR_VERSION, false );

		// Google Maps requires a callback, but there is nothing to do in it: the map is drawn on window load.
		// Written in the page, because caching plugins may run the scripts in another order.
		wp_add_inline_script( 'geoflickr_googlemaps', 'function geoflickr_hideloader() {}', 'before' );
	}

        //Functions for settings page

	function geoflickr_admininit(){
		register_setting( 'geoflickr_plugin_options', 'geoflickr_flickrapikey', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'geoflickr_plugin_options', 'geoflickr_googleapikey', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'geoflickr_plugin_options', 'geoflickr_excludedclasses', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'geoflickr_plugin_options', 'geoflickr_requiredclasses', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'geoflickr_plugin_options', 'geoflickr_verticaloffset', array( 'type' => 'string', 'sanitize_callback' => 'geoflickr_sanitize_offset' ) );

	}

	// The offset can be negative, or left blank
	function geoflickr_sanitize_offset( $value ) {
		return is_numeric( $value ) ? (string) (int) $value : '';
	}




	function geoflickr_config_page() {
		add_options_page(
			__('GeoFlickr', 'geoflickr'),
			__('GeoFlickr', 'geoflickr'),
			'manage_options',
			'geoflickr_options',
			'geoflickr_options_page'
		);
	}

	function geoflickr_options_page() {
	?>
	<div class="wrap">
		<div class="icon32" id="icon-options-general"><br></div>
		<h2>GeoFlickr by <a href="https://github.com/jbd7/geoFlickr/" target="_blank">jbd7</a></h2>
		<hr>
		<p>GeoFlickr is aimed at Flickr photographers who are also WordPress bloggers, and who geotag their photos on Flickr.</p>
		<hr>
			<form method="post" action="options.php">
				<?php settings_fields('geoflickr_plugin_options'); ?>
				<?php $geoflickr_optionsflickr = get_option('geoflickr_flickrapikey'); ?>
				<?php $geoflickr_optionsgoogle = get_option('geoflickr_googleapikey'); ?>
				<?php $geoflickr_excludedclasses = get_option('geoflickr_excludedclasses'); ?>
				<?php $geoflickr_requiredclasses = get_option('geoflickr_requiredclasses'); ?>
				<?php $geoflickr_verticaloffset = get_option('geoflickr_verticaloffset'); ?>
				<table class="form-table">
					<tr>
						<th scope="row">Flickr API Key</th>
						<td>
							<input type="text" size="57" name="geoflickr_flickrapikey" value="<?php echo esc_attr($geoflickr_optionsflickr); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"></th>
						<td>
						Enter your Flickr API key which you can find on the <a href="https://www.flickr.com/services/apps/" target="_blank">Flickr API page</a>.<br>If you don't have one yet, you can request an API key from the <a href='https://www.flickr.com/services/apps/create/apply/' target="_blank">Flickr App Garden</a>. It's free for non-commercial websites and takes a minute to obtain.
						</td>
					</tr>
					<tr>
						<th scope="row">Google API Key (optional)</th>
						<td>
							<input type="text" size="57" name="geoflickr_googleapikey" value="<?php echo esc_attr($geoflickr_optionsgoogle); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"></th>
						<td>
						Can be left blank, but Google recommends one for Maps API v3.<br>Enter your Google API key enabled for Maps, which can be requested via <a href="https://developers.google.com/maps/documentation/geocoding/get-api-key" target="_blank">Google Developers</a>. It's free up to USD 200 of monthly usage, which covers about 1000 GeoFlickr requests per day.
						</td>
					</tr>
					<tr>
						<th scope="row">Excluded classes (optional)</th>
						<td>
							<input type="text" size="57" name="geoflickr_excludedclasses" value="<?php echo esc_attr($geoflickr_excludedclasses); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"></th>
						<td>
						Space-separated list of classes for <code>&lt;img&gt;</code> or a parent <code>&lt;figure&gt;</code> tag, on which GeoFlickr will not attach a location balloon.<br>
						Can be left blank. Regardless of this field, images with the class <code>nogeoflickr</code> are automatically excluded.
						</td>
					</tr>
					<tr>
						<th scope="row">Required classes (optional)</th>
						<td>
							<input type="text" size="57" name="geoflickr_requiredclasses" value="<?php echo esc_attr($geoflickr_requiredclasses); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"></th>
						<td>
						Space-separated list of classes for <code>&lt;img&gt;</code> or a parent <code>&lt;figure&gt;</code> tag, on which GeoFlickr will exclusively attach a location balloon.<br>
						If left blank, GeoFlickr will attach the location balloon to all Flickr images found on the website.<br>
						If not blank, GeoFlickr will only consider Flickr images with the Required classes, minus the Flickr images with the Excluded  classes.
						</td>
					</tr>
					<tr>
						<th scope="row">Vertical offset (optional)</th>
						<td>
							<input type="number" size="57" name="geoflickr_verticaloffset" value="<?php echo esc_attr($geoflickr_verticaloffset); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"></th>
						<td>
						Offset (pixels) to add to the balloon, to adjust it vertically over a Flickr image. Can be left blank.<br>Use this to compensate for your layout if the ballons do not appear on the top left corner of images (e.g. a site banner added by a plugin). A positive value positions the ballon higher on the page, a negative value positions it lower.
						</td>
					</tr>
				</table>
				<p class="submit">
				<input type="submit" class="button-primary" value="<?php esc_attr_e('Save Changes', 'geoflickr'); ?>" />
				</p>
			</form>
	</div>
	<?php
	}


	add_filter( 'plugin_action_links', 'geoflickr_plugin_action_links', 10, 2 );

	// Display a Settings link on the main Plugins page

	function geoflickr_plugin_action_links( $links, $file ) {
		if ( $file == plugin_basename( __FILE__ ) ) {
			$geoflickr_posk_links = '<a href="' . esc_url( admin_url( 'options-general.php?page=geoflickr_options' ) ) . '">' . esc_html__('Settings', 'geoflickr') . '</a>';

			// make the 'Settings' link appear first
			array_unshift( $links, $geoflickr_posk_links );
		}

		return $links;
	}
	
	
	add_filter( 'plugin_row_meta', 'geoflickr_plugin_row_meta', 10, 2 );

	// Display links under plugin name

	function geoflickr_plugin_row_meta( $links, $file ) {
		if ( $file == plugin_basename( __FILE__ ) ) {
			$geoflickr_pluginpage_link = '<a target="_blank" href="https://wordpress.org/plugins/geoflickr/">'.esc_html__('Visit plugin site', 'geoflickr').'</a>';
			$geoflickr_donate_link = '<a target="_blank" href="https://www.buymeacoffee.com/jbd7">'.esc_html__('Donate', 'geoflickr').'</a>';
			array_push( $links, $geoflickr_pluginpage_link );
			array_push( $links, $geoflickr_donate_link );
		}

		return $links;
	}
