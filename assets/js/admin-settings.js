( function () {
	'use strict';

	function initColorPickers() {
		if ( window.jQuery && jQuery.fn && jQuery.fn.wpColorPicker ) {
			jQuery( '.tqfw-color-field' ).wpColorPicker();
		}
	}

	function initImageFields() {
		var fields = document.querySelectorAll( '.tqfw-image-field' );

		if ( ! fields.length || ! window.wp || ! wp.media ) {
			return;
		}

		fields.forEach( function ( field ) {
			var uploadButton = field.querySelector( '.tqfw-upload-image' );
			var removeButton = field.querySelector( '.tqfw-remove-image' );
			var urlField = field.querySelector( '.tqfw-image-url' );
			var preview = field.querySelector( '.tqfw-image-preview' );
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
			initColorPickers();
			initImageFields();
		} );
	} else {
		initColorPickers();
		initImageFields();
	}
}() );
