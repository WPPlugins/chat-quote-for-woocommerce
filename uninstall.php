<?php
/**
 * Uninstall Chat Quote.
 *
 * @package Chat Quote
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'cqfw_settings' );
delete_option( 'cqfw_version' );
delete_option( 'wcq_settings' );
delete_option( 'wcq_version' );

// For Multisite, loop through all sites and delete options.
if ( is_multisite() ) {
	$cqfw_sites = get_sites( array( 'network_id' => get_current_network_id() ) );
	foreach ( $cqfw_sites as $cqfw_site ) {
		switch_to_blog( $cqfw_site->blog_id );
		delete_option( 'cqfw_settings' );
		delete_option( 'cqfw_version' );
		delete_option( 'wcq_settings' );
		delete_option( 'wcq_version' );
		restore_current_blog();
	}
}

// Note: The custom tables cqfw_analytics and cqfw_chat_messages are not removed by default.
// This is a common practice to preserve data, but you could add code here to drop them if desired.