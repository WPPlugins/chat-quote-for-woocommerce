/* global cqfwChat */
( function () {
	'use strict';

	var config = window.cqfwChat || {};
	var settings = config.settings || {};
	var trackAction = config.ajaxActionTrack || 'cqfw_log_click';
	var chatAction = config.ajaxActionChat || 'cqfw_send_chat_message';
	var historyAction = config.ajaxActionHistory || 'cqfw_get_chat_history';
	var pollAction = config.ajaxActionPoll || 'cqfw_poll_messages';

	var renderedMessageIds = [];
	var lastMessageId = 0;
	var pollInterval = null;

	/* ---------- Helpers ---------- */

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
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		} ).then( function ( r ) { return r.json(); } );
	}

	function formatTime( dateStr ) {
		if ( ! dateStr ) {
			return '';
		}
		var d = new Date( dateStr.replace( ' ', 'T' ) );
		if ( isNaN( d.getTime() ) ) {
			var now = new Date();
			return now.getHours() + ':' + String( now.getMinutes() ).padStart( 2, '0' );
		}
		return d.getHours() + ':' + String( d.getMinutes() ).padStart( 2, '0' );
	}

	function nowTime() {
		var now = new Date();
		return now.getHours() + ':' + String( now.getMinutes() ).padStart( 2, '0' );
	}

	function getWidgetRoot() { return document.getElementById( 'cqfw-widget-root' ); }
	function getPanel( root ) { return root ? root.querySelector( '.cqfw-chat-panel' ) : null; }
	function getMessagesArea( panel ) { return panel ? panel.querySelector( '.cqfw-chat-panel__messages' ) : null; }
	function getForm( panel ) { return panel ? panel.querySelector( '.cqfw-chat-form' ) : null; }
	function getOptions( panel ) { return panel ? panel.querySelector( '.cqfw-chat-panel__options' ) : null; }
	function getTypingIndicator() { return document.querySelector( '.cqfw-typing-indicator' ); }

	/* ---------- Bubble Rendering ---------- */

	function appendBubble( messagesArea, text, className, id, time ) {
		if ( id ) {
			var msgId = parseInt( id, 10 );
			if ( msgId > lastMessageId ) { lastMessageId = msgId; }
			if ( renderedMessageIds.indexOf( msgId ) !== -1 ) { return; }
			renderedMessageIds.push( msgId );
		}

		var bubble = document.createElement( 'div' );
		bubble.className = 'cqfw-bubble ' + className;

		// Add timestamp
		var timeStr = time ? formatTime( time ) : nowTime();
		if ( className !== 'is-context' && className !== 'is-error' ) {
			var timeSpan = document.createElement( 'span' );
			timeSpan.className = 'cqfw-bubble-time';
			timeSpan.textContent = timeStr;
			bubble.textContent = text;
			bubble.appendChild( timeSpan );
		} else {
			bubble.textContent = text;
		}

		messagesArea.appendChild( bubble );
		messagesArea.scrollTop = messagesArea.scrollHeight;
	}

	/* ---------- Product Context Card ---------- */

	function showProductCard( messagesArea ) {
		var product = config.product || {};
		if ( ! messagesArea || ! product.product_name ) { return; }

		// Don't show if already rendered
		if ( messagesArea.querySelector( '.cqfw-product-card' ) ) { return; }

		var card = document.createElement( 'div' );
		card.className = 'cqfw-product-card';

		var imgHtml = '';
		if ( product.product_image ) {
			imgHtml = '<img class="cqfw-product-card__img" src="' + product.product_image + '" alt="" />';
		} else {
			imgHtml = '<div class="cqfw-product-card__img" style="display:flex;align-items:center;justify-content:center;color:#90a4ae;font-size:22px;">📦</div>';
		}

		var priceHtml = product.product_price ? '<div class="cqfw-product-card__price">' + product.product_price + '</div>' : '';

		card.innerHTML = imgHtml +
			'<div class="cqfw-product-card__info">' +
			'<div class="cqfw-product-card__name">' + product.product_name + '</div>' +
			priceHtml +
			'</div>';

		messagesArea.appendChild( card );
		messagesArea.scrollTop = messagesArea.scrollHeight;
	}

	/* ---------- Typing Indicator ---------- */

	function showTyping() {
		var el = getTypingIndicator();
		if ( el ) {
			el.classList.add( 'is-visible' );
			el.setAttribute( 'aria-hidden', 'false' );
		}
	}

	function hideTyping() {
		var el = getTypingIndicator();
		if ( el ) {
			el.classList.remove( 'is-visible' );
			el.setAttribute( 'aria-hidden', 'true' );
		}
	}

	/* ---------- Panel Open/Close ---------- */

	function openPanel( root ) {
		var panel = getPanel( root );
		if ( ! panel ) { return; }
		root.classList.add( 'is-open' );
		panel.setAttribute( 'aria-hidden', 'false' );
		var toggleBtn = root.querySelector( '.cqfw-floating-button' );
		if ( toggleBtn ) { toggleBtn.setAttribute( 'aria-expanded', 'true' ); }
	}

	function closePanel( root ) {
		var panel = getPanel( root );
		if ( ! panel ) { return; }
		root.classList.remove( 'is-open' );
		panel.setAttribute( 'aria-hidden', 'true' );
		var toggleBtn = root.querySelector( '.cqfw-floating-button' );
		if ( toggleBtn ) { toggleBtn.setAttribute( 'aria-expanded', 'false' ); }
	}

	/* ---------- Auto-resize Textarea ---------- */

	function autoResize( textarea ) {
		if ( ! textarea ) { return; }
		textarea.style.height = 'auto';
		textarea.style.height = Math.min( textarea.scrollHeight, 100 ) + 'px';
	}

	/* ---------- Hide Name/Phone Fields ---------- */

	function hideNamePhoneFields( form ) {
		if ( ! form ) { return; }
		var nameField = form.querySelector( 'input[name="name"]' );
		var phoneField = form.querySelector( 'input[name="phone"]' );
		var inputsContainer = form.querySelector( '.cqfw-form-inputs' );

		if ( inputsContainer ) { inputsContainer.style.display = 'none'; }
		if ( nameField ) { nameField.required = false; }
		if ( phoneField ) { phoneField.required = false; }

		// Add reset link
		var existingReset = form.querySelector( '.cqfw-chat-reset' );
		if ( ! existingReset ) {
			var resetLink = document.createElement( 'button' );
			resetLink.type = 'button';
			resetLink.className = 'cqfw-chat-reset';
			resetLink.textContent = '↻ Start new chat';
			resetLink.addEventListener( 'click', function () {
				localStorage.removeItem( 'cqfw_session_id' );
				localStorage.removeItem( 'cqfw_visitor_name' );
				localStorage.removeItem( 'cqfw_visitor_phone' );
				renderedMessageIds = [];
				lastMessageId = 0;
				if ( pollInterval ) {
					clearInterval( pollInterval );
					pollInterval = null;
				}
				var messagesArea = getMessagesArea( getPanel( getWidgetRoot() ) );
				if ( messagesArea ) { messagesArea.innerHTML = ''; }
				if ( inputsContainer ) { inputsContainer.style.display = ''; }
				if ( nameField ) { nameField.value = ''; }
				if ( phoneField ) { phoneField.value = ''; }
				resetLink.remove();

				// Re-show welcome
				if ( messagesArea ) {
					var welcomeMsg = config.welcomeMessage || 'Hi there! 👋 How can we help you today?';
					appendBubble( messagesArea, welcomeMsg, 'is-bot' );
					showProductCard( messagesArea );
				}
			} );
			form.insertBefore( resetLink, form.firstChild );
		}
	}

	/* ---------- Init Widget ---------- */

	function initWidget() {
		var root = getWidgetRoot();
		if ( ! root ) { return; }

		var panel = getPanel( root );
		var messagesArea = getMessagesArea( panel );
		var form = getForm( panel );
		var options = getOptions( panel );
		var openButton = root.querySelector( '.cqfw-floating-button' );
		var closeButton = root.querySelector( '.cqfw-chat-close' );
		var continueButton = root.querySelector( '.cqfw-option--continue' );
		var whatsappButton = root.querySelector( '.cqfw-option--whatsapp' );
		var messageField = form ? form.querySelector( 'textarea[name="message"]' ) : null;
		var whatsappUrl = '';
		var redirectTimer = null;

		var sessionId = localStorage.getItem( 'cqfw_session_id' ) || '';
		var visitorName = localStorage.getItem( 'cqfw_visitor_name' ) || '';
		var visitorPhone = localStorage.getItem( 'cqfw_visitor_phone' ) || '';

		// Auto-resize textarea
		if ( messageField ) {
			messageField.addEventListener( 'input', function () { autoResize( this ); } );

			// Enter to send, Shift+Enter for newline
			messageField.addEventListener( 'keydown', function ( e ) {
				if ( e.key === 'Enter' && ! e.shiftKey ) {
					e.preventDefault();
					if ( form ) {
						form.dispatchEvent( new Event( 'submit', { cancelable: true } ) );
					}
				}
			} );
		}

		var welcomeMsg = config.welcomeMessage || 'Hi there! 👋 How can we help you today?';

		function showWelcome() {
			if ( ! messagesArea || messagesArea.querySelector( '.cqfw-bubble' ) ) { return; }
			appendBubble( messagesArea, welcomeMsg, 'is-bot' );
		}

		function showProductContext() {
			if ( ! messagesArea ) { return; }
			showProductCard( messagesArea );
		}

		function resetConversation() {
			if ( form ) { form.hidden = false; }
			if ( options ) { options.hidden = true; }
			if ( redirectTimer ) {
				clearTimeout( redirectTimer );
				redirectTimer = null;
			}
		}

		function startPolling() {
			if ( pollInterval ) { clearInterval( pollInterval ); }
			pollInterval = setInterval( function () {
				var currentSessionId = localStorage.getItem( 'cqfw_session_id' );
				if ( ! currentSessionId ) { return; }
				postAjax( pollAction, {
					session_id: currentSessionId,
					last_id: lastMessageId
				} ).then( function ( response ) {
					if ( response && response.success && response.data && response.data.messages && response.data.messages.length ) {
						// Show typing indicator briefly before revealing messages
						showTyping();
						setTimeout( function () {
							hideTyping();
							response.data.messages.forEach( function ( msg ) {
								var type = msg.sender === 'admin' ? 'is-bot' : 'is-user';
								var time = msg.created_at_gmt ? (msg.created_at_gmt.replace(' ', 'T') + 'Z') : msg.created_at;
								appendBubble( messagesArea, msg.message, type, msg.id, time );
							} );
						}, 800 );
					}
				} );
			}, 3000 );
		}

		// Load session history on startup if exists
		if ( sessionId ) {
			if ( form ) {
				var nameField = form.querySelector( 'input[name="name"]' );
				var phoneField = form.querySelector( 'input[name="phone"]' );
				if ( nameField ) { nameField.value = visitorName; }
				if ( phoneField ) { phoneField.value = visitorPhone; }
				hideNamePhoneFields( form );
			}
			postAjax( historyAction, { session_id: sessionId } )
				.then( function ( response ) {
					if ( response && response.success && response.data && response.data.messages ) {
						messagesArea.innerHTML = '';
						showProductContext();
						response.data.messages.forEach( function ( msg ) {
							var type = msg.sender === 'admin' ? 'is-bot' : 'is-user';
							var time = msg.created_at_gmt ? (msg.created_at_gmt.replace(' ', 'T') + 'Z') : msg.created_at;
							appendBubble( messagesArea, msg.message, type, msg.id, time );
						} );
						if ( response.data.messages.length === 0 ) {
							showWelcome();
						}
						startPolling();
					} else {
						showWelcome();
						showProductContext();
					}
				} )
				.catch( function () {
					showWelcome();
					showProductContext();
				} );
		}

		if ( openButton ) {
			openButton.addEventListener( 'click', function () {
				openPanel( root );
				if ( ! localStorage.getItem( 'cqfw_session_id' ) ) {
					showWelcome();
					showProductContext();
				} else {
					showProductContext();
				}
			} );
		}

		if ( closeButton ) {
			closeButton.addEventListener( 'click', function () {
				closePanel( root );
				resetConversation();
			} );
		}

		if ( continueButton ) {
			continueButton.addEventListener( 'click', function () {
				resetConversation();
				if ( messagesArea ) {
					appendBubble( messagesArea, 'Great, keep chatting here whenever you like. 💬', 'is-bot' );
				}
				if ( messageField ) { messageField.focus(); }
			} );
		}

		if ( whatsappButton ) {
			whatsappButton.addEventListener( 'click', function () {
				var productId = root.getAttribute( 'data-product-id' ) || '';
				postAjax( trackAction, { product_id: productId, page_type: 'chat_panel_whatsapp' } )
					.finally( function () {
						if ( whatsappUrl ) { window.location.href = whatsappUrl; }
					} );
			} );
		}

		if ( form ) {
			form.addEventListener( 'submit', function ( event ) {
				event.preventDefault();

				var nameField = form.querySelector( 'input[name="name"]' );
				var phoneField = form.querySelector( 'input[name="phone"]' );
				var msgField = form.querySelector( 'textarea[name="message"]' );
				var submitButton = form.querySelector( '.cqfw-chat-send' );

				var currentSessionId = localStorage.getItem( 'cqfw_session_id' ) || '';

				if ( ! currentSessionId && settings.require_phone_number && ! phoneField.value.trim() ) {
					appendBubble( messagesArea, 'Phone number is required.', 'is-error' );
					return;
				}

				if ( ! msgField.value.trim() ) { return; }

				submitButton.disabled = true;
				submitButton.classList.add( 'is-loading' );

				var postData = {
					session_id: currentSessionId,
					name: nameField ? nameField.value : '',
					phone: phoneField ? phoneField.value : '',
					message: msgField.value,
					product_id: ( config.product && config.product.product_id ) ? config.product.product_id : ( root.dataset.productId || '' ),
					page_url: root.dataset.pageUrl || window.location.href
				};

				postAjax( chatAction, postData )
					.then( function ( response ) {
						if ( response && response.success ) {
							var responseData = response.data || {};

							if ( responseData.session_id ) {
								localStorage.setItem( 'cqfw_session_id', responseData.session_id );
								localStorage.setItem( 'cqfw_visitor_name', responseData.visitor_name || '' );
								localStorage.setItem( 'cqfw_visitor_phone', responseData.visitor_phone || '' );
								hideNamePhoneFields( form );
							}

							var newMsgId = responseData.message_id ? parseInt( responseData.message_id, 10 ) : null;
							if ( newMsgId ) {
								renderedMessageIds.push( newMsgId );
							}
							appendBubble( messagesArea, msgField.value, 'is-user', null );
							whatsappUrl = responseData.whatsapp_url || '';

							// Only show options panel on first message
							if ( ! currentSessionId ) {
								// Show typing indicator, then bot response
								showTyping();
								setTimeout( function () {
									hideTyping();
									appendBubble( messagesArea, responseData.message || 'Message sent! ✓', 'is-bot' );
									form.hidden = true;
									if ( options ) { options.hidden = false; }

									if ( responseData.auto_redirect && whatsappUrl ) {
										redirectTimer = setTimeout( function () {
											window.location.href = whatsappUrl;
										}, 2200 );
									}
								}, 1200 );
							} else {
								startPolling();
							}

							msgField.value = '';
							autoResize( msgField );
						} else {
							appendBubble( messagesArea, ( response && response.data && response.data.message ) ? response.data.message : 'Something went wrong.', 'is-error' );
						}
					} )
					.catch( function () {
						appendBubble( messagesArea, 'Network error. Please try again.', 'is-error' );
					} )
					.finally( function () {
						submitButton.disabled = false;
						submitButton.classList.remove( 'is-loading' );
					} );
			} );
		}
	}

	/* ---------- WooCommerce Button Tracking ---------- */

	function trackAndOpen( button ) {
		var url = button.getAttribute( 'data-whatsapp-url' ) || button.getAttribute( 'href' );
		if ( ! url ) { return; }
		var productId = button.getAttribute( 'data-product-id' ) || '';
		var pageType = button.getAttribute( 'data-page-type' ) || 'page';
		postAjax( trackAction, { product_id: productId, page_type: pageType } )
			.finally( function () { window.location.href = url; } );
	}

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '.cqfw-wa-button' );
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
