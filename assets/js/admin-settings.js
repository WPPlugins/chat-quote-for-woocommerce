( function () {
	'use strict';

	function initTabs() {
		var tabs = document.querySelectorAll( '.cqfw-nav-tab' );
		var panes = document.querySelectorAll( '.cqfw-tab-pane' );

		if ( ! tabs.length || ! panes.length ) {
			return;
		}

		// Check URL hash for active tab
		var hash = window.location.hash;
		if ( hash ) {
			var targetTab = document.querySelector( '.cqfw-nav-tab[data-target="' + hash.replace( '#', '' ) + '"]' );
			if ( targetTab ) {
				activateTab( targetTab );
			}
		}

		tabs.forEach( function ( tab ) {
			tab.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				activateTab( tab );
			} );
		} );

		function activateTab( activeTab ) {
			tabs.forEach( function ( t ) { t.classList.remove( 'nav-tab-active' ); } );
			panes.forEach( function ( p ) { p.classList.remove( 'is-active' ); } );

			activeTab.classList.add( 'nav-tab-active' );
			var targetPane = document.getElementById( activeTab.getAttribute( 'data-target' ) );
			if ( targetPane ) {
				targetPane.classList.add( 'is-active' );
				// Update URL hash without jumping
				if ( history.pushState ) {
					history.pushState( null, null, '#' + activeTab.getAttribute( 'data-target' ) );
				} else {
					window.location.hash = activeTab.getAttribute( 'data-target' );
				}
			}
		}
	}

	function initColorPickers() {
		if ( window.jQuery && jQuery.fn && jQuery.fn.wpColorPicker ) {
			jQuery( '.cqfw-color-field' ).wpColorPicker();
		}
	}

	function initImageFields() {
		var fields = document.querySelectorAll( '.cqfw-image-field' );

		if ( ! fields.length || ! window.wp || ! wp.media ) {
			return;
		}

		fields.forEach( function ( field ) {
			var uploadButton = field.querySelector( '.cqfw-upload-image' );
			var removeButton = field.querySelector( '.cqfw-remove-image' );
			var urlField = field.querySelector( '.cqfw-image-url' );
			var preview = field.querySelector( '.cqfw-image-preview' );
			var previewImg = preview ? preview.querySelector( 'img' ) : null;

			if ( ! uploadButton || ! removeButton || ! urlField ) {
				return;
			}

			uploadButton.addEventListener( 'click', function ( event ) {
				event.preventDefault();

				var frame = wp.media( {
					title: 'Select Button Icon',
					button: {
						text: 'Use This Image'
					},
					multiple: false
				} );

				frame.on( 'select', function () {
					var attachment = frame.state().get( 'selection' ).first().toJSON();
					urlField.value = attachment.url || '';

					if ( preview && previewImg ) {
						previewImg.src = attachment.url || '';
						preview.style.display = attachment.url ? '' : 'none';
					}
				} );

				frame.open();
			} );

			removeButton.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				urlField.value = '';

				if ( preview && previewImg ) {
					previewImg.src = '';
					preview.style.display = 'none';
				}
			} );
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			initTabs();
			initColorPickers();
			initImageFields();
		} );
	} else {
		initTabs();
		initColorPickers();
		initImageFields();
	}
}() );
