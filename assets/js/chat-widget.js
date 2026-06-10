/* global tqfwChat */
( function () {
	'use strict';

	var config = window.tqfwChat || {};
	var settings = config.settings || {};
	var trackAction = config.ajaxActionTrack || 'tqfw_log_click';
	var chatAction = config.ajaxActionChat || 'tqfw_send_chat_message';

	function postAjax( action, data ) {
		var body = new URLSearchParams();

		body.append( 'action', action );
		body.append( 'nonce', config.nonce || '' );

		Object.keys( data || {} ).forEach( function ( key ) {
			body.append( key, data[ key ] );
		} );

		return fetch( config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
			},
			body: body.toString()
		} ).then( function ( response ) {
			return response.json();
		} );
	}

	function getWidgetRoot() {
		return document.querySelector( '.tqfw-widget-root' );
	}

	function getPanel( root ) {
		return root ? root.querySelector( '.tqfw-chat-panel' ) : null;
	}

	function getMessagesArea( panel ) {
		return panel ? panel.querySelector( '.tqfw-chat-panel__messages' ) : null;
	}

	function getForm( panel ) {
		return panel ? panel.querySelector( '.tqfw-chat-form' ) : null;
	}

	function getOptions( panel ) {
		return panel ? panel.querySelector( '.tqfw-chat-panel__options' ) : null;
	}

	function appendBubble( messagesArea, text, className ) {
		var bubble = document.createElement( 'div' );
		bubble.className = 'tqfw-bubble ' + className;
		bubble.textContent = text;
		messagesArea.appendChild( bubble );
		messagesArea.scrollTop = messagesArea.scrollHeight;
	}

	function openPanel( root ) {
		var panel = getPanel( root );
		if ( ! panel ) {
			return;
		}

		root.classList.add( 'is-open' );
		panel.setAttribute( 'aria-hidden', 'false' );
		root.querySelector( '.tqfw-floating-button' ).setAttribute( 'aria-expanded', 'true' );
	}

	function closePanel( root ) {
		var panel = getPanel( root );
		if ( ! panel ) {
			return;
		}

		root.classList.remove( 'is-open' );
		panel.setAttribute( 'aria-hidden', 'true' );
		root.querySelector( '.tqfw-floating-button' ).setAttribute( 'aria-expanded', 'false' );
	}

	function initWidget() {
		var root = getWidgetRoot();
		if ( ! root ) {
			return;
		}

		var panel = getPanel( root );
		var messagesArea = getMessagesArea( panel );
		var form = getForm( panel );
		var options = getOptions( panel );
		var openButton = root.querySelector( '.tqfw-floating-button' );
		var closeButton = root.querySelector( '.tqfw-chat-close' );
		var continueButton = root.querySelector( '.tqfw-option--continue' );
		var whatsappButton = root.querySelector( '.tqfw-option--whatsapp' );
		var whatsappUrl = '';
		var redirectTimer = null;

		function showWelcome() {
			if ( ! messagesArea || messagesArea.childElementCount ) {
				return;
			}

			appendBubble( messagesArea, 'Welcome! Send a message and we will reply shortly.', 'is-bot' );
		}

		function showProductContext() {
			var product = config.product || {};
			if ( ! messagesArea || ! product.product_name ) {
				return;
			}

			appendBubble(
				messagesArea,
				product.product_name + ( product.product_price ? ' - ' + product.product_price : '' ),
				'is-context'
			);
		}

		function resetConversation() {
			if ( form ) {
				form.hidden = false;
			}
			if ( options ) {
				options.hidden = true;
			}
			if ( redirectTimer ) {
				clearTimeout( redirectTimer );
				redirectTimer = null;
			}
		}

		openButton.addEventListener( 'click', function () {
			openPanel( root );
			showWelcome();
			showProductContext();
		} );

		closeButton.addEventListener( 'click', function () {
			closePanel( root );
			resetConversation();
		} );

		continueButton.addEventListener( 'click', function () {
			resetConversation();
			if ( messagesArea ) {
				appendBubble( messagesArea, 'Great, keep chatting here whenever you like.', 'is-bot' );
			}
			form.querySelector( 'textarea[name="message"]' ).focus();
		} );

		whatsappButton.addEventListener( 'click', function () {
			if ( whatsappUrl ) {
				window.location.href = whatsappUrl;
			}
		} );

		form.addEventListener( 'submit', function ( event ) {
			event.preventDefault();

			var nameField = form.querySelector( 'input[name="name"]' );
			var phoneField = form.querySelector( 'input[name="phone"]' );
			var messageField = form.querySelector( 'textarea[name="message"]' );
			var submitButton = form.querySelector( '.tqfw-chat-send' );

			if ( settings.require_phone_number && ! phoneField.value.trim() ) {
				appendBubble( messagesArea, 'Phone number is required.', 'is-error' );
				return;
			}

			if ( ! messageField.value.trim() ) {
				appendBubble( messagesArea, 'Please type a message before sending.', 'is-error' );
				return;
			}

			submitButton.disabled = true;
			submitButton.classList.add( 'is-loading' );

			postAjax(
				chatAction,
				{
					name: nameField.value,
					phone: phoneField.value,
					message: messageField.value,
					product_id: ( config.product && config.product.product_id ) ? config.product.product_id : ( root.dataset.productId || '' ),
					page_url: root.dataset.pageUrl || window.location.href
				}
			).then( function ( response ) {
				if ( response && response.success ) {
					var responseData = response.data || {};

					appendBubble( messagesArea, messageField.value, 'is-user' );
					appendBubble( messagesArea, responseData.message || 'Message sent.', 'is-bot' );
					whatsappUrl = responseData.whatsapp_url || '';

					form.hidden = true;
					options.hidden = false;

					if ( responseData.auto_redirect && whatsappUrl ) {
						redirectTimer = setTimeout( function () {
							window.location.href = whatsappUrl;
						}, 2200 );
					}

					messageField.value = '';
				} else {
					appendBubble( messagesArea, ( response && response.data && response.data.message ) ? response.data.message : 'Something went wrong.', 'is-error' );
				}
			} ).catch( function () {
				appendBubble( messagesArea, 'Network error. Please try again.', 'is-error' );
			} ).finally( function () {
				submitButton.disabled = false;
				submitButton.classList.remove( 'is-loading' );
			} );
		} );
	}

	function trackAndOpen( button ) {
		var url = button.getAttribute( 'data-whatsapp-url' ) || button.getAttribute( 'href' );
		if ( ! url ) {
			return;
		}

		var productId = button.getAttribute( 'data-product-id' ) || '';
		var pageType = button.getAttribute( 'data-page-type' ) || 'page';

		postAjax(
			trackAction,
			{
				product_id: productId,
				page_type: pageType
			}
		).finally( function () {
			window.location.href = url;
		} );
	}

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '.tqfw-wa-button' );
		if ( button ) {
			event.preventDefault();
			trackAndOpen( button );
		}
	} );

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initWidget );
	} else {
		initWidget();
	}
}() );
