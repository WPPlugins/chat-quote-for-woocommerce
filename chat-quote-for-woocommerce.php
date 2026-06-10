<?php
/**
 * Plugin Name: Chat Quote for WooCommerce
 * Plugin URI: https://wordpress.org/plugins/chat-quote-for-woocommerce/
 * Description: WooCommerce chat and WhatsApp quote buttons with a native on-site messenger widget.
 * Version: 1.0.0
 * Author: Prokash Sarker
 * Author URI: https://profiles.wordpress.org/prokashsarker2026/
 * Text Domain: chat-quote-for-woocommerce
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires Plugins: woocommerce
 * Requires PHP: 7.4
 * WC requires at least: 8.0
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package Chat Quote
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TQFW_VERSION', '1.0.0' );
define( 'TQFW_FILE', __FILE__ );
define( 'TQFW_BASENAME', plugin_basename( __FILE__ ) );
define( 'TQFW_PATH', plugin_dir_path( __FILE__ ) );
define( 'TQFW_URL', plugin_dir_url( __FILE__ ) );

require_once TQFW_PATH . 'includes/class-loader.php';
require_once TQFW_PATH . 'includes/class-settings.php';
require_once TQFW_PATH . 'includes/class-analytics.php';
require_once TQFW_PATH . 'includes/class-whatsapp.php';
require_once TQFW_PATH . 'includes/class-cart.php';
require_once TQFW_PATH . 'includes/class-dashboard.php';
require_once TQFW_PATH . 'includes/class-installer.php';

register_activation_hook( __FILE__, array( 'TQFW_Installer', 'activate' ) );

/**
 * Load the plugin after WordPress is ready.
 */
function tqfw_bootstrap_plugin() {
	$loader = new TQFW_Loader();
	$loader->register_hooks();
}
add_action( 'plugins_loaded', 'tqfw_bootstrap_plugin' );

/**
 * Show a lightweight admin notice if WooCommerce is not active.
 */
function tqfw_admin_notice_missing_woocommerce() {
	if ( current_user_can( 'manage_options' ) && ! class_exists( 'WooCommerce' ) ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Chat Quote for WooCommerce requires WooCommerce to be installed and active.', 'chat-quote-for-woocommerce' ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'tqfw_admin_notice_missing_woocommerce' );
