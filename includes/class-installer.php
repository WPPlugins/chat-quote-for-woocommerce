<?php
/**
 * Plugin installer.
 *
 * @package Chat Quote
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TQFW_Installer {

	/**
	 * Run on activation.
	 *
	 * @return void
	 */
	public static function activate() {
		self::migrate_old_data();
		self::create_tables();

		update_option( 'tqfw_version', TQFW_VERSION );
		if ( false === get_option( TQFW_Settings::OPTION_NAME, false ) ) {
			add_option( TQFW_Settings::OPTION_NAME, TQFW_Settings::get_default_settings() );
		}
	}

	/**
	 * Migrate settings options and database tables from wcq to tqfw prefix.
	 *
	 * @return void
	 */
	private static function migrate_old_data() {
		global $wpdb;

		// 1. Migrate Settings Options.
		$old_settings = get_option( 'wcq_settings' );
		if ( false !== $old_settings ) {
			update_option( 'tqfw_settings', $old_settings );
			delete_option( 'wcq_settings' );
		}

		$old_version = get_option( 'wcq_version' );
		if ( false !== $old_version ) {
			update_option( 'tqfw_version', $old_version );
			delete_option( 'wcq_version' );
		}

		// 2. Migrate Database Tables.
		$old_analytics_table = esc_sql( $wpdb->prefix . 'wcq_analytics' );
		$new_analytics_table = esc_sql( $wpdb->prefix . 'tqfw_analytics' );
		$old_messages_table  = esc_sql( $wpdb->prefix . 'wcq_chat_messages' );
		$new_messages_table  = esc_sql( $wpdb->prefix . 'tqfw_chat_messages' );

		// Rename analytics table if old exists and new does not.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $old_analytics_table ) ) === $old_analytics_table ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $new_analytics_table ) ) !== $new_analytics_table ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
				$wpdb->query( "RENAME TABLE `{$old_analytics_table}` TO `{$new_analytics_table}`" );
			}
		}

		// Rename messages table if old exists and new does not.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $old_messages_table ) ) === $old_messages_table ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $new_messages_table ) ) !== $new_messages_table ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
				$wpdb->query( "RENAME TABLE `{$old_messages_table}` TO `{$new_messages_table}`" );
			}
		}
	}

	/**
	 * Create plugin tables.
	 *
	 * @return void
	 */
	private static function create_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$analytics_table = TQFW_Analytics::get_table( 'analytics' );
		$messages_table  = TQFW_Analytics::get_table( 'messages' );

		$sql_analytics = "CREATE TABLE {$analytics_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			product_id bigint(20) unsigned NULL DEFAULT NULL,
			page_type varchar(50) NOT NULL,
			click_date datetime NOT NULL,
			ip_hash varchar(64) NOT NULL,
			PRIMARY KEY  (id),
			KEY product_id (product_id),
			KEY page_type (page_type),
			KEY click_date (click_date)
		) {$charset_collate};";

		$sql_messages = "CREATE TABLE {$messages_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(191) NOT NULL DEFAULT '',
			phone varchar(50) NOT NULL DEFAULT '',
			message longtext NOT NULL,
			product_id bigint(20) unsigned NULL DEFAULT NULL,
			page_url longtext NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY product_id (product_id),
			KEY status (status),
			KEY created_at (created_at)
		) {$charset_collate};";

		dbDelta( $sql_analytics );
		dbDelta( $sql_messages );
	}
}