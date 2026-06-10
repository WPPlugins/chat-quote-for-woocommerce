<?php
/**
 * Analytics and database interactions.
 *
 * @package Chat Quote
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TQFW_Analytics {

	/**
	 * Get a table name.
	 *
	 * @param string $type Table type (analytics or messages).
	 * @return string
	 */
	public static function get_table( $type ) {
		global $wpdb;

		$tables = array(
			'analytics' => $wpdb->prefix . 'tqfw_analytics',
			'messages'  => $wpdb->prefix . 'tqfw_chat_messages',
		);

		return isset( $tables[ $type ] ) ? $tables[ $type ] : '';
	}

	/**
	 * Register hooks.
	 */
	public function register_hooks() {
		add_action( 'wp_ajax_tqfw_log_click', array( $this, 'log_click' ) );
		add_action( 'wp_ajax_nopriv_tqfw_log_click', array( $this, 'log_click' ) );

		add_action( 'wp_ajax_tqfw_send_chat_message', array( $this, 'send_chat_message' ) );
		add_action( 'wp_ajax_nopriv_tqfw_send_chat_message', array( $this, 'send_chat_message' ) );
	}

	/**
	 * Log click.
	 */
	public function log_click() {
		check_ajax_referer( 'tqfw_nonce', 'nonce' );

		global $wpdb;

		$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
		$page_type  = isset( $_POST['page_type'] ) ? sanitize_text_field( wp_unslash( $_POST['page_type'] ) ) : '';
		$ip_address = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$ip_hash    = $ip_address ? hash( 'sha256', $ip_address ) : '';

		$table = self::get_table( 'analytics' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			"`$table`",
			array(
				'product_id' => $product_id,
				'page_type'  => $page_type,
				'click_date' => current_time( 'mysql' ),
				'ip_hash'    => $ip_hash,
			),
			array( '%d', '%s', '%s', '%s' )
		);

		wp_send_json_success();
	}

	/**
	 * Total clicks (cached).
	 */
	public function get_total_clicks() {
		global $wpdb;

		$cache_key = 'tqfw_total_clicks';
		$cached    = wp_cache_get( $cache_key );

		if ( false !== $cached ) {
			return (int) $cached;
		}

		$table = self::get_table( 'analytics' );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$table`" );

		wp_cache_set( $cache_key, $total, '', 300 );

		return $total;
	}

	/**
	 * Top products.
	 */
	public function get_top_products( $limit = 10 ) {
		global $wpdb;

		$limit     = max( 1, absint( $limit ) );
		$cache_key = 'tqfw_top_products_' . $limit;
		$cached    = wp_cache_get( $cache_key );

		if ( false !== $cached ) {
			return (array) $cached;
		}

		$limit = max( 1, absint( $limit ) );
		$table = self::get_table( 'analytics' );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$sql = $wpdb->prepare(
			"SELECT a.product_id, p.post_title AS product_name, COUNT(a.id) AS clicks
			FROM `$table` a
			LEFT JOIN {$wpdb->posts} p ON p.ID = a.product_id
			WHERE a.product_id > %d
			GROUP BY a.product_id
			ORDER BY clicks DESC
			LIMIT %d",
			0,
			$limit
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery
		$results = (array) $wpdb->get_results( $sql, ARRAY_A );
		wp_cache_set( $cache_key, $results, '', 300 );

		return $results;
	}

	/**
	 * Last 7 days clicks.
	 */
	public function get_last_seven_days_clicks() {
		global $wpdb;

		$cache_key = 'tqfw_last_seven_days_clicks';
		$cached    = wp_cache_get( $cache_key );

		if ( false !== $cached ) {
			return (array) $cached;
		}

		$table = self::get_table( 'analytics' );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$sql = $wpdb->prepare(
			"SELECT DATE(click_date) AS day, COUNT(id) AS clicks
			FROM `$table`
			WHERE click_date >= %s
			GROUP BY DATE(click_date)
			ORDER BY day ASC",
			gmdate( 'Y-m-d', strtotime( '-7 days' ) )
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery
		$results = (array) $wpdb->get_results( $sql, ARRAY_A );
		wp_cache_set( $cache_key, $results, '', 300 );

		return $results;
	}

	/**
	 * Save chat message.
	 */
	public function send_chat_message() {
		check_ajax_referer( 'tqfw_nonce', 'nonce' );

		global $wpdb;

		$table = self::get_table( 'messages' );
		$message = self::normalize_plain_text( sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			"`$table`",
			array(
				'name'       => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
				'phone'      => sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ),
				'message'    => $message,
				'product_id' => absint( wp_unslash( $_POST['product_id'] ?? 0 ) ),
				'page_url'   => esc_url_raw( wp_unslash( $_POST['page_url'] ?? '' ) ),
				'status'     => 'pending',
				'created_at' => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%d', '%s', '%s', '%s' )
		);

		wp_send_json_success(
			array(
				'message'       => __( 'Message sent.', 'chat-quote-for-woocommerce' ),
				'whatsapp_url'  => $this->build_whatsapp_url( $message ),
				'auto_redirect' => (bool) TQFW_Settings::get_setting( 'auto_redirect_whatsapp', 0 ),
			)
		);
	}

	/**
	 * Message count.
	 */
	public function get_message_count( $status = 'pending' ) {
		global $wpdb;

		$cache_key = 'tqfw_message_count_' . $status;
		$cached    = wp_cache_get( $cache_key );

		if ( false !== $cached ) {
			return (int) $cached;
		}

		$table = self::get_table( 'messages' );

		if ( 'all' === $status ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery
			$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$table`" );
			wp_cache_set( $cache_key, $count, '', 300 );
			return $count;
		}

		$allowed = array( 'pending', 'read', 'replied', 'spam' );

		if ( ! in_array( $status, $allowed, true ) ) {
			$status = 'pending';
		}

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$sql = $wpdb->prepare(
			"SELECT COUNT(*) FROM `$table` WHERE status = %s",
			$status
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery
		$count = (int) $wpdb->get_var( $sql );
		wp_cache_set( $cache_key, $count, '', 300 );

		return $count;
	}

	/**
	 * Get messages.
	 */
	public function get_messages( $args ) {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				'per_page' => 20,
				'paged'    => 1,
				'search'   => '',
			)
		);

		$cache_key = 'tqfw_messages_' . md5( wp_json_encode( $args ) );
		$cached    = wp_cache_get( $cache_key, 'tqfw' );

		if ( false !== $cached ) {
			return $cached;
		}

		$table = self::get_table( 'messages' );

		$where  = '';
		$params = array();

		if ( ! empty( $args['search'] ) ) {
			$like    = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where   = " WHERE name LIKE %s OR phone LIKE %s OR message LIKE %s";
			$params  = array( $like, $like, $like );
		}

		$count_sql = "SELECT COUNT(*) FROM `$table` {$where}";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery
		$total     = (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ); // @phpstan-ignore-line

		$offset = ( $args['paged'] - 1 ) * $args['per_page'];

		$list_sql = "SELECT * FROM `$table` {$where} ORDER BY created_at DESC LIMIT %d OFFSET %d";

		$list_params   = $params;
		$list_params[] = $args['per_page'];
		$list_params[] = $offset;

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery
		$items = $wpdb->get_results( $wpdb->prepare( $list_sql, $list_params ), ARRAY_A ); // @phpstan-ignore-line

		$result = array(
			'items' => (array) $items,
			'total' => $total,
		);

		wp_cache_set( $cache_key, $result, 'tqfw', 300 );

		return $result;
	}

	/**
	 * Single message.
	 */
	public function get_message( $id ) {
		global $wpdb;

		$id        = absint( $id );
		$cache_key = 'tqfw_message_' . $id;
		$cached    = wp_cache_get( $cache_key );

		if ( false !== $cached ) {
			return (array) $cached;
		}

		$table = self::get_table( 'messages' );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$sql = $wpdb->prepare(
			"SELECT * FROM `$table` WHERE id = %d",
			absint( $id )
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery
		$message = $wpdb->get_row( $sql, ARRAY_A );
		wp_cache_set( $cache_key, $message, '', 300 );

		return $message;
	}

	/**
	 * Update status.
	 */
	public function update_message_status( $id, $status ) {
		global $wpdb;

		wp_cache_delete( 'tqfw_message_' . absint( $id ) );

		$table = self::get_table( 'messages' );

		$allowed = array( 'pending', 'read', 'replied', 'spam' );

		if ( ! in_array( $status, $allowed, true ) ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		return false !== $wpdb->update(
			"`$table`",
			array( 'status' => $status ),
			array( 'id' => absint( $id ) ),
			array( '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Delete message.
	 */
	public function delete_message( $id ) {
		global $wpdb;

		wp_cache_delete( 'tqfw_message_' . absint( $id ) );

		$table = self::get_table( 'messages' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		return false !== $wpdb->delete(
			"`$table`",
			array( 'id' => absint( $id ) ),
			array( '%d' )
		);
	}

	/**
	 * WhatsApp URL.
	 */
	public function build_whatsapp_url( $message ) {
		$number = TQFW_Settings::get_setting( 'whatsapp_number' );

		if ( empty( $number ) ) {
			return '';
		}

		return 'https://wa.me/' . preg_replace( '/\D/', '', $number ) .
			'?text=' . rawurlencode( self::normalize_plain_text( $message ) );
	}

	/**
	 * Default template.
	 */
	public static function get_default_template() {
		return "Hello,\n\nI am interested in:\n\nProduct: {product_name}\nPrice: {product_price}\nQuantity: {product_qty}\n\nPlease provide a quote.";
	}

	/**
	 * Format price.
	 */
	public static function format_price_text( $price ) {
		$formatted = function_exists( 'wc_price' )
			? wp_strip_all_tags( wc_price( $price ) )
			: (string) $price;

		return self::normalize_plain_text( $formatted );
	}

	/**
	 * Decode HTML entities and normalize whitespace for plain text messages.
	 *
	 * @param string $text Text to normalize.
	 * @return string
	 */
	public static function normalize_plain_text( $text ) {
		$text = html_entity_decode( (string) $text, ENT_QUOTES, get_bloginfo( 'charset' ) );
		$text = str_replace( "\xc2\xa0", ' ', $text );

		return trim( $text );
	}
}
