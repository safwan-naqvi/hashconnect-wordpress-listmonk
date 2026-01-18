<?php
/**
 * Uninstall Script for HashConnect
 *
 * Fired when the plugin is uninstalled via WordPress admin.
 * Cleans up all plugin data from the database.
 *
 * @package HashConnect
 * @since 1.0.0
 */

// If uninstall not called from WordPress, exit
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Delete all plugin options
 */
function hc_uninstall_delete_options() {
	// Main settings
	delete_option( 'HC_settings' ); // Legacy name, will update during rename
	delete_option( 'hc_settings' );   // New name
	delete_option( 'hc_version' );
	
	// Clear all transients (cached API data)
	global $wpdb;
	$wpdb->query( 
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_HC_%' OR option_name LIKE '_transient_timeout_HC_%'"
	);
	$wpdb->query( 
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_hc_%' OR option_name LIKE '_transient_timeout_hc_%'"
	);
}

/**
 * Delete all user meta created by the plugin
 */
function hc_uninstall_delete_user_meta() {
	global $wpdb;
	
	// Delete subscriber IDs and sync timestamps
	$wpdb->query( 
		"DELETE FROM {$wpdb->usermeta} WHERE meta_key IN ('HC_subscriber_id', 'HC_synced_at', 'hc_subscriber_id', 'hc_synced_at')"
	);
}

/**
 * Delete plugin database tables (if any were created)
 */
function hc_uninstall_delete_tables() {
	global $wpdb;
	
	// Currently no custom tables, but prepared for future
	// Example: $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}hc_custom_table" );
}

/**
 * Main uninstall function
 */
function hc_uninstall() {
	//  Only delete data if user explicitly wants to
	// Check if a constant or option is set to preserve data on uninstall
	if ( ! defined( 'HC_PRESERVE_DATA_ON_UNINSTALL' ) || ! HC_PRESERVE_DATA_ON_UNINSTALL ) {
		hc_uninstall_delete_options();
		hc_uninstall_delete_user_meta();
		hc_uninstall_delete_tables();
	}
	
	// Clear any scheduled cron jobs
	wp_clear_scheduled_hook( 'hc_daily_cleanup' );
	wp_clear_scheduled_hook( 'HC_daily_cleanup' ); // Legacy
}

// Run the uninstall
hc_uninstall();
