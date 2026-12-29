=== GeoFlickr ===
Contributors: jbd7
Tags: flickr, map, geotagged, gps, geolocation
Tested up to: 7.2
Stable tag: 1.50
License: GPL-3.0-or-later
License URI: https://www.gnu.org/licenses/gpl-3.0.html
Donate link: https://www.buymeacoffee.com/jbd7

GeoFlickr displays a map of the location where the photo was taken, for all embedded Flickr photos that contain GPS coordinates.

== Description ==

GeoFlickr is a Wordpress plugin that displays a map of the location where the photo was taken, for all embedded Flickr photos that contain GPS coordinates.

For every photo in a wordpress post/page that is hosted on Flickr, this plugin adds a small red balloon in the top left corner when the mouse is hovering over the photo. If the photo is geotagged on Flickr, meaning it contains GPS coordinates in the EXIF metadata, a click on the balloon displays a pop-up featuring a Google Satellite map of the surroundings.

GeoFlickr features:

*	very discrete overlay on the image
*	jQuery and thickbox
*	Most calls to the Flickr API are done on the client side - so there is minimal additional load or delay on the server
*	If your photo has geo-location data embedded, shows it as a marker on Google map with reverse geo-location to fetch the place name
*	HTTPS compatible


== Installation ==

1.	Install from your Wordpress site by adding a new plugin, search for GeoFlickr

or

1.	Upload the file geoflickr.zip into the '/wp-content/plugins/' folder of your Wordpress installation
1.	Unzip the plugin to create the GeoFlickr folder
1.	Activate the plugin through the 'Plugins' menu in WordPress

== Upgrade Notice ==

= 1.0 =
The old plugin Flickr foto info doesn't work anymore.
Upgrade to this one if you want to recover functionality, however, the EXIF button and HELP button have not been upgraded.


== Configuration ==

1.	To configure plugin, go to 'Settings' -> 'GeoFlickr' from the Wordpress dashboard
2. 	Enter your flickr API key. The key can be obtained for free by visiting https://www.flickr.com/services/apps/
3.  Enter your Google Maps API key. The key can be set up, for free up to a certain threshold, via https://console.cloud.google.com/google/maps-apis/ by following https://support.google.com/googleapi/answer/6158862

== Usage ==

Any post or page of the Wordpress site, that contains a photo embedded from Flickr, will diplay a red balloon when hovering the mouse on the photo. The balloon will show only if the image has EXIF GPS coordinates on Flickr. A click on that balloon will show the map inside a Thickbox popup.

The plugin automatically considers all posts and pages.

== External services ==

This plugin relies on two external services to find where a photo was taken and to show it on a map. Both are contacted by the visitor's browser, and only when the visitor clicks on the red balloon of a photo. As with any web request, they receive the visitor's IP address and browser details.

= Flickr API =
Returns the location of the photo. The browser sends the ID of the photo and the Flickr API key set in the plugin settings.
[Flickr terms of use](https://www.flickr.com/help/terms), [Flickr API terms of use](https://www.flickr.com/help/terms/api), [Flickr privacy policy](https://www.flickr.com/help/privacy)

= Google Maps =
Displays the map. The browser sends the location to display and, if there is one in the plugin settings, the Google API key.
[Google Maps terms of service](https://www.google.com/help/terms_maps/), [Google privacy policy](https://policies.google.com/privacy)

Both API keys are visible to visitors in the source code of the map popup. Restrict your Google API key to your website in the Google Cloud console.

== Thanks ==

Thanks to [tariquesani](http://www.sanisoft.com/ "tarique sani website") who developped Flickr foto info up to v1.4, up to WP3.5.2, until 2014.

== Screenshots ==

1. Embedded Flickr photo on a webpage
2. Embedded Flickr photo on a webpage while mouse on photo
3. Thickbox popup containing the map where the photo was taken

== Changelog ==

= Unreleased =
* Fixed the page going back to its top when opening the map while logged in, with some themes and plugins
* Fixed the balloon appearing above the photo in some themes, for example when logged in. If you set a vertical offset to correct this, set it back to 0

= 1.50 (20261227) =
* Tested with Wordpress 7.2
* Fixed the popup showing the normal page instead of the map on the home, category, tag, archive and search pages
* The whole square around the pin opens the map, not only the pin itself
* Fixed the flash of white when the popup opens, and the thin white lines around the map
* Fixed the empty map for photos taken where Google has no close satellite images, such as at sea: the map now zooms out
* Fixed repeated work each time scrolling stops, which could slow down pages with many photos
* The script and styles of the balloon are only loaded on pages with Flickr photos. For photos written directly in a theme file, use the filter `geoflickr_load_toolbar`
* Security: settings are sanitized when saved, data received from Flickr is never handled as HTML or as a script, and plugin files can't be opened directly
* Search engines are asked not to index the map popup
* Listed the external services used by the plugin in this readme

= 1.41 (20241217) =
* Tested with Wordpress 6.7.1
* Fix unwanted behavior with caching

= 1.4 (20241030) =
* Tested with Wordpress 6.6
* Security fixes

= 1.3 (20230401) = 
* Tested with Wordpress 6.2
* Added customization parameters: height offset, excluded classes
* Made Thickbox responsive for narrow and mobile browsing
* Hidden scrollbars on the Thickbox while the Google Map is loading

= 1.2 (20230212) = 
* Tested with Wordpress 6.1.1
* Updated API call to Google Maps
* Added handling of response cases from the Flickr API 

= 1.1 (20210908) = 
* Tested with Wordpress 5.8
* Ensured compatibility with lazy-loaded images
* Added a loading wheel before the map is displayed

= 1.02 (20181214) = 
* Tested with Wordpress 5.0.1

= 1.01 (20170410) = 
* Fixed map not loading when _content is empty

= 1.0 (20160917) = 
* Fixed old variables calls with up-to-date ones that support HTTPS
* Fixed links to Flickr since it enforced HTTPS
