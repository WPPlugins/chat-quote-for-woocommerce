<?php
/**
 * Admin dashboard widget and chat messages screen.
 *
 * @package Chat Quote
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class TQFW_Dashboard {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'admin_menu', array( $this, 'register_admin_pages' ) );
		add_action( 'wp_dashboard_setup', array( $this, 'register_dashboard_widget' ) );
		add_action( 'admin_post_tqfw_update_message_status', array( $this, 'handle_status_update' ) );
		add_action( 'admin_post_tqfw_delete_message', array( $this, 'handle_delete_message' ) );
	}

	/**
	 * Register admin pages.
	 *
	 * @return void
	 */
	public function register_admin_pages() {
		add_submenu_page(
			'tqfw-settings',
			__( 'Chat Messages', 'chat-quote-for-woocommerce' ),
			__( 'Chat Messages', 'chat-quote-for-woocommerce' ),
			'manage_woocommerce',
			'tqfw-messages',
			array( $this, 'render_messages_page' )
		);

		add_submenu_page(
			'tqfw-settings',
			__( 'Analytics', 'chat-quote-for-woocommerce' ),
			__( 'Analytics', 'chat-quote-for-woocommerce' ),
			'manage_woocommerce',
			'tqfw-analytics',
			array( $this, 'render_analytics_page' )
		);
	}

	/**
	 * Register dashboard widget.
	 *
	 * @return void
	 */
	public function register_dashboard_widget() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'tqfw_dashboard_widget',
			__( 'Chat Quote for WooCommerce Analytics', 'chat-quote-for-woocommerce' ),
			array( $this, 'render_dashboard_widget' )
		);
	}

	/**
	 * Render dashboard widget.
	 *
	 * @return void
	 */
	public function render_dashboard_widget() {
		$analytics = new TQFW_Analytics();
		$total     = $analytics->get_total_clicks();
		$top       = $analytics->get_top_products( 10 );
		$days      = $analytics->get_last_seven_days_clicks();
		$pending   = $analytics->get_message_count( 'pending' );

		echo '<div class="tqfw-dashboard-stats">';
		echo '<p><strong>' . esc_html__( 'Total Clicks:', 'chat-quote-for-woocommerce' ) . '</strong> ' . esc_html( (string) $total ) . '</p>';
		echo '<p><strong>' . esc_html__( 'Unread Messages:', 'chat-quote-for-woocommerce' ) . '</strong> ' . esc_html( (string) $pending ) . '</p>';
		echo '</div>';

		echo '<h4>' . esc_html__( 'Top 10 Products', 'chat-quote-for-woocommerce' ) . '</h4>';
		echo '<ol>';
		foreach ( $top as $row ) {
			printf(
				'<li>%1$s <span class="count">(%2$d)</span></li>',
				esc_html( $row['product_name'] ),
				(int) $row['clicks']
			);
		}
		echo '</ol>';

		echo '<h4>' . esc_html__( 'Last 7 Days Clicks', 'chat-quote-for-woocommerce' ) . '</h4>';
		echo '<ul>';
		foreach ( $days as $row ) {
			printf(
				'<li>%1$s - %2$d</li>',
				esc_html( $row['day'] ),
				(int) $row['clicks']
			);
		}
		echo '</ul>';
	}

	/**
	 * Render analytics page.
	 *
	 * @return void
	 */
	public function render_analytics_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$analytics = new TQFW_Analytics();
		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Chat Quote for WooCommerce Analytics', 'chat-quote-for-woocommerce' ) . '</h1>';
		echo '<p>' . esc_html__( 'Summary of product, shop, and cart button clicks.', 'chat-quote-for-woocommerce' ) . '</p>';
		echo '<table class="widefat striped"><tbody>';
		printf( '<tr><th>%s</th><td>%s</td></tr>', esc_html__( 'Total Clicks', 'chat-quote-for-woocommerce' ), esc_html( (string) $analytics->get_total_clicks() ) );
		printf( '<tr><th>%s</th><td>%s</td></tr>', esc_html__( 'Pending Messages', 'chat-quote-for-woocommerce' ), esc_html( (string) $analytics->get_message_count( 'pending' ) ) );
		echo '</tbody></table>';
		echo '</div>';
	}

	/**
	 * Render messages admin page.
	 *
	 * @return void
	 */
	public function render_messages_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$table = new TQFW_Messages_List_Table();
		$table->prepare_items();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin view, no data mutation.
		$view_id = isset( $_GET['view_id'] ) ? absint( wp_unslash( $_GET['view_id'] ) ) : 0;
		$message = $view_id ? ( new TQFW_Analytics() )->get_message( $view_id ) : null;

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Chat Messages', 'chat-quote-for-woocommerce' ) . '</h1>';

		if ( $message ) {
			echo '<div class="notice notice-info"><p><strong>' . esc_html__( 'Message Details', 'chat-quote-for-woocommerce' ) . '</strong></p>';
			echo '<p><strong>' . esc_html__( 'Name:', 'chat-quote-for-woocommerce' ) . '</strong> ' . esc_html( $message['name'] ) . '</p>';
			echo '<p><strong>' . esc_html__( 'Phone:', 'chat-quote-for-woocommerce' ) . '</strong> ' . esc_html( $message['phone'] ) . '</p>';
			echo '<p><strong>' . esc_html__( 'Status:', 'chat-quote-for-woocommerce' ) . '</strong> ' . esc_html( $message['status'] ) . '</p>';
			echo '<p><strong>' . esc_html__( 'Page URL:', 'chat-quote-for-woocommerce' ) . '</strong> <a href="' . esc_url( $message['page_url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $message['page_url'] ) . '</a></p>';
			echo '<p><strong>' . esc_html__( 'Message:', 'chat-quote-for-woocommerce' ) . '</strong><br />' . nl2br( esc_html( $message['message'] ) ) . '</p>';
			echo '</div>';
		}

		echo '<form method="get">';
		echo '<input type="hidden" name="page" value="tqfw-messages" />';
		$table->search_box( __( 'Search Messages', 'chat-quote-for-woocommerce' ), 'tqfw-search' );
		$table->display();
		echo '</form>';
		echo '</div>';
	}

	/**
	 * Handle status update action.
	 *
	 * @return void
	 */
	public function handle_status_update() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Access denied.', 'chat-quote-for-woocommerce' ) );
		}

		$message_id = isset( $_GET['message_id'] ) ? absint( wp_unslash( $_GET['message_id'] ) ) : 0;
		$status     = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : '';
		$nonce      = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'tqfw_message_action_' . $message_id ) ) {
			wp_die( esc_html__( 'Invalid nonce.', 'chat-quote-for-woocommerce' ) );
		}

		$allowed = array( 'pending', 'read', 'replied' );
		if ( ! in_array( $status, $allowed, true ) ) {
			wp_die( esc_html__( 'Invalid status.', 'chat-quote-for-woocommerce' ) );
		}

		( new TQFW_Analytics() )->update_message_status( $message_id, $status );
		wp_safe_redirect( admin_url( 'admin.php?page=tqfw-messages' ) );
		exit;
	}

	/**
	 * Handle delete action.
	 *
	 * @return void
	 */
	public function handle_delete_message() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Access denied.', 'chat-quote-for-woocommerce' ) );
		}

		$message_id = isset( $_GET['message_id'] ) ? absint( wp_unslash( $_GET['message_id'] ) ) : 0;
		$nonce      = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'tqfw_message_delete_' . $message_id ) ) {
			wp_die( esc_html__( 'Invalid nonce.', 'chat-quote-for-woocommerce' ) );
		}

		( new TQFW_Analytics() )->delete_message( $message_id );
		wp_safe_redirect( admin_url( 'admin.php?page=tqfw-messages' ) );
		exit;
	}
}

/**
 * List table for chat messages.
 */
class TQFW_Messages_List_Table extends WP_List_Table {

	/**
	 * Analytics instance.
	 *
	 * @var TQFW_Analytics
	 */
	private $analytics;

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'tqfw_message',
				'plural'   => 'tqfw_messages',
				'ajax'     => false,
			)
		);

		$this->analytics = new TQFW_Analytics();
	}

	/**
	 * Get columns.
	 *
	 * @return array<string,string>
	 */
	public function get_columns() {
		return array(
			'name'       => __( 'Name', 'chat-quote-for-woocommerce' ),
			'phone'      => __( 'Phone', 'chat-quote-for-woocommerce' ),
			'message'    => __( 'Message', 'chat-quote-for-woocommerce' ),
			'status'     => __( 'Status', 'chat-quote-for-woocommerce' ),
			'created_at' => __( 'Date', 'chat-quote-for-woocommerce' ),
		);
	}

	/**
	 * Prepare items.
	 *
	 * @return void
	 */
	public function prepare_items() {
		$per_page     = 20;
		$current_page = $this->get_pagenum();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only search filter in admin list table.
		$search       = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '';

		$result = $this->analytics->get_messages(
			array(
				'per_page' => $per_page,
				'paged'    => $current_page,
				'search'   => $search,
			)
		);

		$this->items = $result['items'];
		$this->set_pagination_args(
			array(
				'total_items' => $result['total'],
				'per_page'    => $per_page,
				'total_pages'  => ceil( $result['total'] / $per_page ),
			)
		);
	}

	/**
	 * Default column renderer.
	 *
	 * @param array<string,mixed> $item Item row.
	 * @param string              $column_name Column name.
	 * @return string
	 */
	public function column_default( $item, $column_name ) {
		if ( 'message' === $column_name ) {
			return esc_html( wp_trim_words( $item['message'], 18, '...' ) );
		}

		if ( 'created_at' === $column_name ) {
			return esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $item['created_at'] ) );
		}

		if ( 'status' === $column_name ) {
			return esc_html( $item['status'] );
		}

		return isset( $item[ $column_name ] ) ? esc_html( $item[ $column_name ] ) : '';
	}

	/**
	 * Name column with actions.
	 *
	 * @param array<string,mixed> $item Item row.
	 * @return string
	 */
	public function column_name( $item ) {
		$view_url = admin_url( 'admin.php?page=tqfw-messages&view_id=' . absint( $item['id'] ) );

		$actions = array(
			'view'    => sprintf( '<a href="%s">%s</a>', esc_url( $view_url ), esc_html__( 'View', 'chat-quote-for-woocommerce' ) ),
			'read'    => sprintf(
				'<a href="%s">%s</a>',
				esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tqfw_update_message_status&message_id=' . absint( $item['id'] ) . '&status=read' ), 'tqfw_message_action_' . absint( $item['id'] ) ) ),
				esc_html__( 'Mark Read', 'chat-quote-for-woocommerce' )
			),
			'replied' => sprintf(
				'<a href="%s">%s</a>',
				esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tqfw_update_message_status&message_id=' . absint( $item['id'] ) . '&status=replied' ), 'tqfw_message_action_' . absint( $item['id'] ) ) ),
				esc_html__( 'Mark Replied', 'chat-quote-for-woocommerce' )
			),
			'delete'  => sprintf(
				'<a class="submitdelete" href="%s" onclick="return confirm(\'%s\');">%s</a>',
				esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tqfw_delete_message&message_id=' . absint( $item['id'] ) ), 'tqfw_message_delete_' . absint( $item['id'] ) ) ),
				esc_js( __( 'Delete this message?', 'chat-quote-for-woocommerce' ) ),
				esc_html__( 'Delete', 'chat-quote-for-woocommerce' )
			),
		);

		return sprintf(
			'<strong>%1$s</strong><br />%2$s',
			esc_html( $item['name'] ),
			implode( ' | ', $actions )
		);
	}

	/**
	 * Checkbox column not used.
	 *
	 * @return array
	 */
	public function get_sortable_columns() {
		return array();
	}
}
