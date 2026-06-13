/* global cqfwAdminInbox, jQuery */
( function ( $ ) {
	'use strict';

	var config = window.cqfwAdminInbox || {};
	var activeSessionId = '';
	var activePhone = '';
	var activeName = '';
	var lastMessageId = 0;
	var threadPollInterval = null;
	var sidebarPollInterval = null;
	var searchTimeout = null;

	// UI Selectors
	var $root = $( '#cqfw-admin-inbox-root' );
	var $threadsList = $( '#cqfw-inbox-threads-list' );
	var $search = $( '#cqfw-inbox-search' );
	var $noChatSelected = $( '#cqfw-inbox-no-chat-selected' );
	var $activeChat = $( '#cqfw-inbox-active-chat' );
	var $bubblesContainer = $( '#cqfw-chat-bubbles-container' );
	var $replyForm = $( '#cqfw-admin-reply-form' );
	var $replyText = $( '#cqfw-reply-text' );
	var $sendBtn = $( '#cqfw-send-reply-btn' );

	var $activeName = $( '#cqfw-active-name' );
	var $activePhone = $( '#cqfw-active-phone' );
	var $activeContext = $( '#cqfw-active-context-link' );
	var $whatsappReplyLink = $( '#cqfw-whatsapp-reply-link' );
	var $deleteThreadBtn = $( '#cqfw-delete-thread-btn' );
	var $mobileBack = $( '#cqfw-mobile-back' );

	function postAjax( action, data ) {
		var postData = $.extend( {
			action: action,
			nonce: config.nonce || ''
		}, data );

		return $.ajax( {
			url: config.ajaxUrl,
			type: 'POST',
			data: postData,
			dataType: 'json'
		} );
	}

	function formatTime( mysqlDateString ) {
		if ( ! mysqlDateString ) {
			return '';
		}
		var t = mysqlDateString.split(/[- :]/);
		if ( t.length < 6 ) {
			return mysqlDateString;
		}
		var date = new Date( t[0], t[1] - 1, t[2], t[3], t[4], t[5] );
		if ( isNaN( date.getTime() ) ) {
			return mysqlDateString;
		}
		var now = new Date();
		var diff = now.getTime() - date.getTime();
		var oneDay = 24 * 60 * 60 * 1000;

		if ( diff < oneDay && now.getDate() === date.getDate() ) {
			return date.toLocaleTimeString( [], { hour: '2-digit', minute: '2-digit' } );
		} else if ( diff < 2 * oneDay && new Date( now.getTime() - oneDay ).getDate() === date.getDate() ) {
			return 'Yesterday';
		} else {
			return date.toLocaleDateString( [], { month: 'short', day: 'numeric' } );
		}
	}

	function buildWhatsAppUrl( phone, name, messageSnippet ) {
		var number = phone.replace( /\D/g, '' );
		if ( ! number ) {
			return '#';
		}
		var text = "Hello " + name + ",\n\nRegarding your inquiry: \"" + messageSnippet + "\"\n\n";
		return "https://wa.me/" + number + "?text=" + encodeURIComponent( text );
	}

	var avatarColors = ['#00a884','#53bdeb','#e8a239','#ef5350','#7c4dff','#26a69a','#ff7043','#5c6bc0','#66bb6a','#ab47bc'];

	function getAvatarColor( name ) {
		var hash = 0;
		for ( var i = 0; i < name.length; i++ ) {
			hash = name.charCodeAt( i ) + ( ( hash << 5 ) - hash );
		}
		return avatarColors[ Math.abs( hash ) % avatarColors.length ];
	}

	function getInitial( name ) {
		if ( ! name ) { return '?'; }
		return name.charAt( 0 ).toUpperCase();
	}

	function loadConversations( searchVal, isBackground ) {
		var data = {};
		if ( searchVal ) {
			data.search = searchVal;
		}

		if ( ! isBackground ) {
			$threadsList.html( '<div class="cqfw-inbox-loading">Loading conversations...</div>' );
		}

		postAjax( config.getConversations, data ).then( function ( response ) {
			if ( response && response.success && response.data && response.data.conversations ) {
				var conversations = response.data.conversations;
				if ( conversations.length === 0 ) {
					$threadsList.html( '<div class="cqfw-inbox-empty">No conversations yet.</div>' );
					return;
				}

				var html = '';
				conversations.forEach( function ( item ) {
					var activeClass = item.session_id === activeSessionId ? ' is-active' : '';
					var snippet = item.message || '';
					if ( snippet.length > 50 ) {
						snippet = snippet.substring( 0, 47 ) + '...';
					}

					var isUnread = item.status === 'pending' && item.sender === 'visitor';
					var dateClass = isUnread ? ' has-unread' : '';
					var senderPrefix = item.sender === 'admin' ? '<span class="cqfw-snippet-check">✓✓</span> ' : '';
					var avatarBg = getAvatarColor( item.name || 'U' );

					html += '<div class="cqfw-thread-item' + activeClass + '" data-session-id="' + item.session_id + '" data-phone="' + escHtml(item.phone || '') + '" data-name="' + escHtml(item.name || '') + '" data-message="' + encodeURIComponent(item.message || '') + '" data-page-url="' + escHtml(item.page_url || '') + '" data-product-id="' + parseInt(item.product_id || 0, 10) + '" data-product-name="' + escHtml(item.product_name || '') + '" data-product-price="' + escHtml(item.product_price || '') + '" data-product-url="' + escHtml(item.product_url || '') + '" data-product-image="' + escHtml(item.product_image || '') + '">';
					html += '  <div class="cqfw-thread-avatar" style="background:' + avatarBg + '">' + getInitial( item.name ) + '</div>';
					html += '  <div class="cqfw-thread-content">';
					html += '    <div class="cqfw-thread-header">';
					html += '      <h3 class="cqfw-thread-name">' + escHtml( item.name || 'Unknown' ) + '</h3>';
					var timeStr = item.created_at_gmt ? (item.created_at_gmt.replace(' ', 'T') + 'Z') : item.created_at;
					html += '      <span class="cqfw-thread-date' + dateClass + '">' + formatTime( timeStr ) + '</span>';
					html += '    </div>';
					html += '    <p class="cqfw-thread-snippet">' + senderPrefix + escHtml( snippet ) + '</p>';
					html += '  </div>';
					if ( isUnread ) {
						html += '  <span class="cqfw-unread-badge">1</span>';
					}
					html += '</div>';
				} );

				$threadsList.html( html );
			} else if ( ! isBackground ) {
				$threadsList.html( '<div class="cqfw-inbox-empty">Error loading threads.</div>' );
			}
		} );
	}

	function escHtml( string ) {
		var entityMap = {
			'&': '&amp;',
			'<': '&lt;',
			'>': '&gt;',
			'"': '&quot;',
			"'": '&#39;',
			'/': '&#x2F;',
			'`': '&#x60;',
			'=': '&#x3D;'
		};
		return String( string ).replace( /[&<>"'`=\/]/g, function ( s ) {
			return entityMap[ s ];
		} );
	}

	function appendBubble( text, sender, date, msgId ) {
		if ( msgId ) {
			var id = parseInt( msgId, 10 );
			if ( id > lastMessageId ) {
				lastMessageId = id;
			}
		}

		var wrapClass = sender === 'admin' ? 'is-admin' : 'is-visitor';
		var timeHtml = date ? '<span class="cqfw-bubble-time">' + formatTime( date ) + '</span>' : '';
		var bubbleHtml = '<div class="cqfw-admin-bubble-wrap ' + wrapClass + '">';
		bubbleHtml += '  <div class="cqfw-admin-bubble">' + escHtml( text ) + timeHtml + '</div>';
		bubbleHtml += '</div>';

		$bubblesContainer.append( bubbleHtml );
		$bubblesContainer.scrollTop( $bubblesContainer[0].scrollHeight );
	}

	function openConversation( sessionId, phone, name, messageSnippet, pageUrl, productName, productPrice, productUrl, productImage ) {
		activeSessionId = sessionId;
		activePhone = phone;
		activeName = name;
		lastMessageId = 0;

		// Update sidebar active class
		$threadsList.find( '.cqfw-thread-item' ).removeClass( 'is-active' );
		$threadsList.find( '[data-session-id="' + sessionId + '"]' ).addClass( 'is-active' );

		// Switch panel visibility
		$noChatSelected.hide();
		$activeChat.show();

		// Set header info
		$activeName.text( name );
		$activePhone.text( phone );
		$whatsappReplyLink.attr( 'href', buildWhatsAppUrl( phone, name, messageSnippet ) );

		// Update context link and prepare product card
		var productCardHtml = '';
		if ( productName ) {
			productCardHtml = '<div class="cqfw-admin-product-context" style="display:flex; align-items:center; gap: 12px; margin: 15px 20px 5px; padding: 12px 16px; background: #fff; border: 1px solid var(--cq-border); border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">';
			if ( productImage ) {
				productCardHtml += '<img src="' + escHtml( productImage ) + '" alt="" style="width: 48px; height: 48px; object-fit: cover; border-radius: 6px;">';
			}
			productCardHtml += '<div style="flex: 1;">';
			productCardHtml += '<a href="' + escHtml( productUrl || pageUrl ) + '" target="_blank" rel="noopener noreferrer" style="font-weight: 600; font-size: 14px; text-decoration: none; color: var(--cq-text); display: block;">' + escHtml( productName ) + '</a>';
			if ( productPrice ) {
				productCardHtml += '<div style="color: var(--cq-green); font-size: 13px; font-weight: 600; margin-top: 4px;">' + escHtml( productPrice ) + '</div>';
			}
			productCardHtml += '</div>';
			productCardHtml += '<a href="' + escHtml( productUrl || pageUrl ) + '" target="_blank" rel="noopener noreferrer" class="button button-secondary button-small" style="display:flex; align-items:center; gap:4px;">View <span class="dashicons dashicons-external" style="font-size:14px; line-height:1.5;"></span></a>';
			productCardHtml += '</div>';

			$activeContext.html( '<a href="' + escHtml( productUrl || pageUrl ) + '" target="_blank" rel="noopener noreferrer">View Product <span class="dashicons dashicons-external" style="font-size: 14px; line-height: 1.5;"></span></a>' ).show();
		} else if ( pageUrl ) {
			$activeContext.html( '<a href="' + escHtml( pageUrl ) + '" target="_blank" rel="noopener noreferrer">View Source Page <span class="dashicons dashicons-external" style="font-size: 14px; line-height: 1.5;"></span></a>' ).show();
		} else {
			$activeContext.hide();
		}

		// Mobile slide in
		$root.addClass( 'is-thread-active' );

		$bubblesContainer.html( '<div class="cqfw-inbox-loading">Loading message history...</div>' );

		// Stop previous polling
		if ( threadPollInterval ) {
			clearInterval( threadPollInterval );
		}

		// Fetch history
		postAjax( config.getHistory, { session_id: sessionId, nonce: config.nonceUser } ).then( function ( response ) {
			if ( response && response.success && response.data && response.data.messages ) {
				$bubblesContainer.html( '' );
				if ( productCardHtml ) {
					$bubblesContainer.append( productCardHtml );
				}
				var messages = response.data.messages;
				messages.forEach( function ( msg ) {
					appendBubble( msg.message, msg.sender, msg.created_at, msg.id );
				} );
			} else {
				$bubblesContainer.html( '<div class="cqfw-inbox-empty">Failed to load messages.</div>' );
			}

			// Scroll bottom
			$bubblesContainer.scrollTop( $bubblesContainer[0].scrollHeight );

			// Start active polling
			startThreadPolling();
		} ).fail( function() {
			$bubblesContainer.html( '<div class="cqfw-inbox-empty">Failed to load messages (Network Error/Nonce).</div>' );
		} );
	}

	function startThreadPolling() {
		if ( threadPollInterval ) {
			clearInterval( threadPollInterval );
		}
		threadPollInterval = setInterval( function () {
			if ( ! activeSessionId ) {
				return;
			}
			// Use the user nonce for polling visitor messages
			var pollData = {
				session_id: activeSessionId,
				last_id: lastMessageId,
				_wpnonce: config.nonceUser
			};

			// Note: polling endpoint uses nonce validation for cqfw_nonce, so we must send that
			$.ajax( {
				url: config.ajaxUrl,
				type: 'POST',
				data: {
					action: config.pollMessages,
					nonce: config.nonceUser,
					session_id: activeSessionId,
					last_id: lastMessageId
				},
				dataType: 'json'
			} ).then( function ( response ) {
				if ( response && response.success && response.data && response.data.messages ) {
					response.data.messages.forEach( function ( msg ) {
						appendBubble( msg.message, msg.sender, msg.created_at, msg.id );
					} );
				}
			} );
		}, 3000 );
	}

	// Setup DOM triggers
	$threadsList.on( 'click', '.cqfw-thread-item', function () {
		var $this = $( this );
		var sessionId = $this.data( 'session-id' );
		var phone = $this.data( 'phone' );
		var name = $this.data( 'name' );
		var messageSnippet = decodeURIComponent( $this.data( 'message' ) );
		var pageUrl = $this.data( 'page-url' ) || '';
		var productName = $this.data( 'product-name' ) || '';
		var productPrice = $this.data( 'product-price' ) || '';
		var productUrl = $this.data( 'product-url' ) || '';
		var productImage = $this.data( 'product-image' ) || '';

		openConversation( sessionId, phone, name, messageSnippet, pageUrl, productName, productPrice, productUrl, productImage );
	} );

	$mobileBack.on( 'click', function () {
		$root.removeClass( 'is-thread-active' );
		activeSessionId = '';
		if ( threadPollInterval ) {
			clearInterval( threadPollInterval );
			threadPollInterval = null;
		}
		$threadsList.find( '.cqfw-thread-item' ).removeClass( 'is-active' );
		$noChatSelected.show();
		$activeChat.hide();
	} );

	// Reply submission
	$replyForm.on( 'submit', function ( e ) {
		e.preventDefault();
		var replyText = $replyText.val().trim();
		if ( ! replyText || ! activeSessionId ) {
			return;
		}

		$sendBtn.prop( 'disabled', true ).text( 'Sending...' );

		postAjax( config.sendReply, {
			session_id: activeSessionId,
			message: replyText
		} ).then( function ( response ) {
			if ( response && response.success ) {
				$replyText.val( '' );
				var newMsgId = response.data && response.data.message_id ? response.data.message_id : null;
				appendBubble( replyText, 'admin', new Date().toISOString().replace('T', ' ').substring(0, 19), newMsgId );
				// Reload sidebar to show latest snippet
				loadConversations( $search.val(), true );
			} else {
				alert( response.data && response.data.message ? response.data.message : 'Error sending reply.' );
			}
		} ).always( function () {
			$sendBtn.prop( 'disabled', false ).text( 'Send Reply' );
		} );
	} );

	// Press Enter to send, Shift+Enter for new line
	$replyText.on( 'keydown', function ( e ) {
		if ( e.which === 13 && ! e.shiftKey ) {
			e.preventDefault();
			$replyForm.trigger( 'submit' );
		}
	} );

	// Delete thread
	$deleteThreadBtn.on( 'click', function () {
		if ( ! activeSessionId ) {
			return;
		}
		if ( ! confirm( 'Are you sure you want to delete this entire conversation history?' ) ) {
			return;
		}

		postAjax( config.deleteConversation, { session_id: activeSessionId } ).then( function ( response ) {
			if ( response && response.success ) {
				$root.removeClass( 'is-thread-active' );
				activeSessionId = '';
				$noChatSelected.show();
				$activeChat.hide();
				loadConversations( $search.val(), false );
			} else {
				alert( 'Failed to delete conversation.' );
			}
		} );
	} );

	// Search filter
	$search.on( 'input', function () {
		var val = $( this ).val();
		if ( searchTimeout ) {
			clearTimeout( searchTimeout );
		}
		searchTimeout = setTimeout( function () {
			loadConversations( val, false );
		}, 300 );
	} );

	// Initialize dashboard
	loadConversations( '', false );

	// Start background sidebar polling every 3 seconds
	sidebarPollInterval = setInterval( function () {
		loadConversations( $search.val(), true );
	}, 3000 );

} )( jQuery );
