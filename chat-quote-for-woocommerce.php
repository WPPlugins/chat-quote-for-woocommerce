<?php
/**
 * Plugin Name: Chat Quote for WooCommerce
 * Plugin URI: https://wordpress.org/plugins/chat-quote-for-woocommerce/
 * Description: WooCommerce chat and WhatsApp quote buttons with a native on-site messenger widget.
 * Version: 1.1.1
 * Author: Prokash Sarker
 * Author URI: https://profiles.wordpress.org/prokashsarker2026/
 * Text Domain: chat-quote-for-woocommerce
 * Domain Path: /languages
 * Requires at least: 6.1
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

define( 'CQFW_VERSION', '1.1.1' );
define( 'CQFW_FILE', __FILE__ );
define( 'CQFW_BASENAME', plugin_basename( __FILE__ ) );
define( 'CQFW_PATH', plugin_dir_path( __FILE__ ) );
define( 'CQFW_URL', plugin_dir_url( __FILE__ ) );

require_once CQFW_PATH . 'includes/class-loader.php';
require_once CQFW_PATH . 'includes/class-settings.php';
require_once CQFW_PATH . 'includes/class-analytics.php';
require_once CQFW_PATH . 'includes/class-whatsapp.php';
require_once CQFW_PATH . 'includes/class-cart.php';
require_once CQFW_PATH . 'includes/class-dashboard.php';
require_once CQFW_PATH . 'includes/class-quote-form.php';
require_once CQFW_PATH . 'includes/class-quote-manager.php';
require_once CQFW_PATH . 'includes/class-installer.php';

register_activation_hook( __FILE__, array( 'CQFW_Installer', 'activate' ) );

/**
 * Load the plugin after WordPress is ready.
 */
function cqfw_bootstrap_plugin() {
	load_plugin_textdomain( 'chat-quote-for-woocommerce', false, dirname( CQFW_BASENAME ) . '/languages' );
	
	$loader = new CQFW_Loader();
	$loader->register_hooks();

	// Run migration check if version is outdated.
	$installed_version = get_option( 'cqfw_version', '0' );
	if ( version_compare( $installed_version, CQFW_VERSION, '<' ) || ! get_option('cqfw_dev_run_activate') ) {
		CQFW_Installer::activate();
		update_option('cqfw_dev_run_activate', 1);
	}
}
add_action( 'plugins_loaded', 'cqfw_bootstrap_plugin' );

/**
 * Show a lightweight admin notice if WooCommerce is not active.
 */
function cqfw_admin_notice_missing_woocommerce() {
	if ( current_user_can( 'manage_options' ) && ! class_exists( 'WooCommerce' ) ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Chat Quote for WooCommerce requires WooCommerce to be installed and active.', 'chat-quote-for-woocommerce' ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'cqfw_admin_notice_missing_woocommerce' );
