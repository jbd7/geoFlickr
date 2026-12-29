// Wrapped in a function, so that these names can't clash with those of other scripts
(function ($j) {

// Regular expression with the pattern of Flickr images
const re = new RegExp('<img.+src=[\'"].*flickr.com\/.*\/([^\'"]+?)_.*([^(_s|_t|_m)])\.jpg[\'"].*>', 'i');

var toolbar_div = "";

$j(document).ready(geoflickr_findimages);

// Find Flickr images when scrolling has stopped - from https://gomakethings.com/detecting-when-a-visitor-has-stopped-scrolling-with-vanilla-javascript/

	// Setup isScrolling variable
	var isScrolling;

	// Listen for scroll events
	window.addEventListener('scroll', function ( event ) {

		// Clear our timeout throughout the scroll
		window.clearTimeout( isScrolling );

		// Set a timeout to run after scrolling ends
		isScrolling = setTimeout(function() {

			// Run the callback
			//console.log( "GeoFlickrDebug: " + 'GeoFlickr Scrolling has stopped.' );
			geoflickr_findimages();
		}, 1001);

	}, { passive: true });


// Turns a space-separated list of classes into an array
function geoflickr_split_classes(classes) {
	return (classes || '').split(' ').filter(Boolean);
}


function geoflickr_findimages() {

	// This function runs again each time scrolling stops: create the toolbar only once
	if (!toolbar_div) {
		toolbar_div = $j("<div class='geoflickr_flickr-toolbar'></div>");
		$j('body').append(toolbar_div);

		//Prevent the toolbar flickr when hovered upon
		toolbar_div.on('mouseenter', function () {
			$j(this).show();
		}).on('mouseleave', function () {
			$j(this).hide();
		});
	}

	// Classes set in the plugin settings
	const excluded_classes = geoflickr_split_classes(geoflickr_vars.geoflickrexcludedclasses).concat('nogeoflickr');
	const required_classes = geoflickr_split_classes(geoflickr_vars.geoflickrrequiredclasses);

	// console.log("GeoFlickrDebug: Excluded classes: " + excluded_classes);
	// console.log("GeoFlickrDebug: Required classes: " + required_classes);


	// Find images with flickr in the img tag
	let flickr_images = $j("img[src*='flickr'], img[data-src*='flickr']");


	// console.log("GeoFlickrDebug: All Flickr images: ");
	// console.log(flickr_images);

	// If there is one or more required class, we only fetch these
	if (required_classes.length > 0) {
	  flickr_images = flickr_images.filter(function() {
		const $this = $j(this);
		const $parentFigure = $this.closest("figure");
		const hasRequiredClass = required_classes.some(className => $this.hasClass(className) || $parentFigure.hasClass(className));
		return hasRequiredClass;
	  });
	}
	
	// console.log("GeoFlickrDebug: Required Flickr images: ");
	// console.log(flickr_images);
	

	// Excludes images that have excluded classes in that <img> tag or in the parent <figure> tag
	let filtered_images = flickr_images.filter(function() {
		const $this = $j(this);
		const hasExcludedClass = excluded_classes.some(className => $this.hasClass(className) || $this.closest('figure').hasClass(className));
		return !hasExcludedClass;
	  });


	// console.log("GeoFlickrDebug: After Excluded Images: ");
	// console.log(filtered_images);
	
	// Iterates through found images and add the toolbar
    $j(filtered_images).each(function () {

        // Skip images handled by an earlier run, so that only newly loaded ones are added
        if ($j(this).data('geoflickr_ready')) {
            return;
        }
        $j(this).data('geoflickr_ready', true);

        $j(this).on('mouseenter', function () {
            const img_html = $j('<div>').append($j(this).clone()).remove().html();
            const matches = re.exec(img_html);
            if (matches) {
                geoflickr_show_toolbar(matches[1], $j(this).offset());
            }
        }).on('mouseleave', function () {
            toolbar_div.hide();
        });
    });
		
}


// Thickbox adds the class "modal-open" to the page. WordPress styles, often loaded only for logged-in users,
// then hide what overflows the body. In themes where <body> is only as tall as the window and <html> has the
// scrollbar, that cuts the page to one screen, which sends the visitor back to its top.
// Keep the overflow that the page had before the popup, until the popup is closed.
function geoflickr_keep_scroll() {
	const body = document.body;
	const before = window.getComputedStyle(body);
	const properties = ['overflow-x', 'overflow-y'].map(name => ({
		name: name,
		computed: before.getPropertyValue(name),
		inline: body.style.getPropertyValue(name),
		priority: body.style.getPropertyPriority(name)
	}));

	properties.forEach(property => body.style.setProperty(property.name, property.computed, 'important'));

	$j(body).one('thickbox:removed', function () {
		properties.forEach(property => body.style.setProperty(property.name, property.inline, property.priority));
	});
}


function geoflickr_show_toolbar(flickr_id, image_offset) {
  /* Adjust balloon position if a toolbar takes up height space at the top of the webpage */

  var adjustment = 0; 
  if (document.getElementById('wprmenu_bar') != null) {
            adjustment += document.getElementById('wprmenu_bar').offsetHeight;
     }
  if (document.getElementById('wpadminbar') != null) {
            adjustment += document.getElementById('wpadminbar').offsetHeight;
     }
  if (geoflickr_vars.geoflickrverticaloffset != null && parseInt(geoflickr_vars.geoflickrverticaloffset)) {
            adjustment += parseInt(geoflickr_vars.geoflickrverticaloffset);
     }
	
	// console.log("GeoFlickrDebug: vert offset = " + geoflickr_vars.geoflickrverticaloffset + " and adjustment is " + adjustment);
	
    const toolbar_top = parseInt(image_offset.top) + 10 - adjustment;
    const toolbar_left = parseInt(image_offset.left) + 10;

	// console.log(("GeoFlickrDebug: window.innerWidth = " + window.innerWidth);
	
	// 600 on desktop, less on narrow screens: Thickbox adds 30px, and the popup's CSS limits it to 90% of the
	// page width. Rounded down, because a map can't fill a popup whose width is not a whole number.
	const iframeWidth = Math.min(600, Math.floor(document.documentElement.clientWidth * 0.9) - 30);
	// TB width will have 29px added, height have 12 px added.
	// Built as elements rather than as an HTML string, so that the image address can't inject code
    const toolbar_link = $j('<a>', {
        'class': 'thickbox',
        href: '?geoflickr_id=' + encodeURIComponent(flickr_id) + '&TB_iframe=true&height=400&width=' + iframeWidth
    }).append($j('<img>', {
        title: 'Location',
        alt: 'Location',
        src: geoflickr_vars.geoflickrplugindirurl + 'images/red_marker16.png'
    }));

    toolbar_link.on('click', geoflickr_keep_scroll);

    toolbar_div.empty().append(toolbar_link).css({
        left: toolbar_left + 'px',
        top: toolbar_top + 'px'
    });

    toolbar_div.show();

}

})(jQuery);
