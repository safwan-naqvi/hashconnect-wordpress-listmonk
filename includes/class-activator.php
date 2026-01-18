<?php
/**
 * Plugin Activator
 *
 * Handles plugin activation, deactivation, and setup tasks.
 *
 * @package WP_Listmonk_Bridge
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Activator Class
 */
class HC_Activator {

	/**
	 * Plugin activation handler
	 */
	public static function activate() {
		// Set default options
		self::set_default_options();

		// Create custom tables if needed (currently not required)
		// self::create_tables();

		// Flush rewrite rules for custom endpoints
		flush_rewrite_rules();

		// Schedule initial sync if configured
		if ( WPLM()->is_configured() ) {
			self::schedule_initial_sync();
		}

		// Set activation flag
		update_option( 'HC_activated', true );
		update_option( 'HC_version', HC_VERSION );
	}

	/**
	 * Plugin deactivation handler
	 */
	public static function deactivate() {
		// Clear all scheduled actions
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( 'HC_sync_subscribers' );
			as_unschedule_all_actions( 'HC_send_scheduled_campaign' );
		}
		
		// Clear WP Cron events
		wp_clear_scheduled_hook( 'HC_sync_subscribers' );
		wp_clear_scheduled_hook( 'HC_send_scheduled_campaign' );

		// Flush rewrite rules
		flush_rewrite_rules();

		// Clear transients
		HC_Listmonk_API::instance()->clear_cache();
	}

	/**
	 * Set default plugin options
	 */
	private static function set_default_options() {
		$defaults = array(
			// API Settings
			'api_url'                     => '',
			'api_username'                => '',
			'api_password'                => '',

			// Sync Settings
			'auto_sync_on_register'       => true,
			'auto_sync_on_update'         => true,
			'default_list_id'             => '',
			'default_subscriber_status'   => 'confirmed',

			// Double Opt-in
			'enable_double_optin'         => false,
			'optin_list_ids'              => array(),

			// WooCommerce
			'woo_enable'                  => false,
			'woo_list_id'                 => '',
			'woo_subscribe_on_checkout'   => true,

			// Display Settings
			'items_per_page'              => 20,
			'enable_logging'              => false,

			// Advanced
			'cache_duration'              => 3600,
			'api_timeout'                 => 30,
		);

		// Only set if not already exists
		if ( ! get_option( 'HC_settings' ) ) {
			add_option( 'HC_settings', $defaults );
		}
	}

	/**
	 * Schedule initial subscriber sync
	 */
	private static function schedule_initial_sync() {
		if ( function_exists( 'as_schedule_single_action' ) ) {
			// Schedule sync to run in 5 minutes using Action Scheduler
			as_schedule_single_action(
				time() + 300,
				'HC_sync_subscribers',
				array(),
				'HC_sync'
			);
		} else {
			// Fallback to WP Cron
			if ( ! wp_next_scheduled( 'HC_sync_subscribers' ) ) {
				wp_schedule_single_event( time() + 300, 'HC_sync_subscribers' );
			}
		}
	}

	/**
	 * Create custom database tables (if needed in future)
	 */
	private static function create_tables() {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		// Example: Campaign queue table
		$table_name = $wpdb->prefix . 'HC_campaign_queue';

		$sql = "CREATE TABLE $table_name (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			campaign_id bigint(20) NOT NULL,
			scheduled_at datetime NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			campaign_data longtext,
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY status (status),
			KEY scheduled_at (scheduled_at)
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}
}
