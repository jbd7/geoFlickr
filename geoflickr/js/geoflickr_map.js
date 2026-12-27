// Callback required by the Google Maps API, runs when Google Maps is loaded.
// Nothing to do here: the map is drawn on window load, below.
function geoflickr_hideloader() {
}

(function ($) {

	window.addEventListener('load', function () {
		// Adapts the map to smaller screens
		var parentWidth = window.parent.innerWidth;
		var mapWidth = (parentWidth <= 640 && parentWidth > 50) ? parentWidth - 40 + 28 - 46 : 628;
		$('#geoflickr_map').css({ width: mapWidth + 'px', height: '412px' });

		// Prevents the thickbox from showing scrollbars while the map is loading
		var popup = window.parent.document.getElementById('TB_iframeContent');
		if (popup) {
			popup.setAttribute('scrolling', 'no');
		}

		geoflickr_init(geoflickr_map_vars.flickr_api_key, geoflickr_map_vars.flickr_id);

		$('#loader').hide();
	});

	// Shows an error in place of the map. "details" holds text strings and DOM elements:
	// strings are added as text, so that nothing coming from Flickr can run as HTML.
	function show_error(details) {
		$('#geoflickr_map').empty().append(
			$('<h2>').css('color', 'grey').text('Could not load map'),
			$('<p>').css('color', 'grey').append($.map(details, function (detail) {
				return typeof detail === 'string' ? document.createTextNode(detail) : detail;
			}))
		);
	}

	// Place name shown when clicking on the marker
	function get_description(location) {
		var names = [];
		$.each(['locality', 'county', 'region', 'country'], function (i, level) {
			if (location[level]) {
				names.push(location[level]._content + (level === 'country' ? '' : ', '));
			}
		});

		return $('<div>').append(
			document.createTextNode(names.join('')),
			$('<br>'),
			document.createTextNode('. '),
			$('<p>').css('font-size', '6pt').text('(Location description may be incomplete or inaccurate)')
		)[0];
	}

	function geoflickr_init(flickr_api_key, flickr_id) {
		if (!flickr_id) {
			show_error(['Flickr Image ID incorrect. Please notify the webmaster.']);
			return;
		}

		// Plain JSON rather than JSONP, which would run whatever script the server returns
		$.getJSON('https://api.flickr.com/services/rest/', {
			method: 'flickr.photos.geo.getLocation',
			api_key: flickr_api_key,
			photo_id: flickr_id,
			format: 'json',
			nojsoncallback: 1
		}, function (geodata) {
			if (geodata.stat === 'fail') {
				// Error codes: https://www.flickr.com/services/api/flickr.photos.geo.getLocation.htm
				// Error sample: {"stat":"fail","code":100,"message":"Invalid API Key (Key has invalid format)"}
				show_error([
					'Additionally, ',
					$('<a>').css('color', 'grey').attr('href', 'https://www.flickr.com/services/api/flickr.photos.geo.getLocation.htm').text('Flickr API')[0],
					' said: ' + geodata.message
				]);
				return;
			}

			var latlng = new google.maps.LatLng(geodata.photo.location.latitude, geodata.photo.location.longitude);
			var map = new google.maps.Map(document.getElementById('geoflickr_map'), {
				zoom: 13,
				center: latlng,
				mapTypeId: google.maps.MapTypeId.HYBRID
			});
			var infowindow = new google.maps.InfoWindow({
				content: get_description(geodata.photo.location)
			});

			// google.maps.Marker is deprecated but still supported. Its replacement requires
			// a Map ID, which each user would have to create in the Google Cloud console.
			var marker = new google.maps.Marker({ position: latlng, map: map, title: 'Click for address' });

			marker.addListener('click', function () {
				infowindow.open(map, marker);
			});
		});
	}

})(jQuery);
