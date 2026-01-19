<?php
/**
 * Plugin Name: HashConnect – Listmonk Newsletter Integration
 * Plugin URI: https://hashtechwave.com/
 * Description: Connect WordPress & WooCommerce to your self-hosted Listmonk newsletter server. Sync subscribers, display forms, track campaigns.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Tested up to: 6.6
 * Requires PHP: 8.0
 * Author: HashBitStudio
 * Author URI: https://hashbitstudio.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: hashconnect
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants
define( 'HC_VERSION', '1.1.0' );
define( 'HC_PLUGIN_FILE', __FILE__ );
define( 'HC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'HC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'HC_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Main plugin class - Singleton pattern
 */
class HashConnect {

	/**
	 * Single instance of the class
	 *
	 * @var HashConnect
	 */
	private static $instance = null;

	/**
	 * API handler instance
	 *
	 * @var HC_Listmonk_API
	 */
	public $api;

	/**
	 * Subscriber manager instance
	 *
	 * @var HC_Subscriber_Manager
	 */
	public $subscribers;

	/**
	 * Admin UI instance
	 *
	 * @var HC_Admin_UI
	 */
	public $admin;

	/**
	 * Get the singleton instance
	 *
	 * @return HashConnect
	 */
	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor - Initialize plugin
	 */
	private function __construct() {
		$this->load_dependencies();
		$this->init_hooks();
	}

	/**
	 * Load required files
	 */
	private function load_dependencies() {
		// Core classes
		require_once HC_PLUGIN_DIR . 'includes/class-listmonk-api.php';
		require_once HC_PLUGIN_DIR . 'includes/class-subscriber-manager.php';
		require_once HC_PLUGIN_DIR . 'includes/class-admin-ui.php';
		require_once HC_PLUGIN_DIR . 'includes/class-activator.php';

		// Extended features
		require_once HC_PLUGIN_DIR . 'includes/class-webhook-handler.php';
		require_once HC_PLUGIN_DIR . 'includes/class-import-export.php';
		require_once HC_PLUGIN_DIR . 'includes/class-shortcodes.php';
		require_once HC_PLUGIN_DIR . 'includes/class-blocks.php';

		// New feature classes
		require_once HC_PLUGIN_DIR . 'includes/class-bounce-manager.php';
		require_once HC_PLUGIN_DIR . 'includes/class-transactional.php';
		require_once HC_PLUGIN_DIR . 'includes/class-media-manager.php';
		require_once HC_PLUGIN_DIR . 'includes/class-subscriber-sync.php';
		require_once HC_PLUGIN_DIR . 'includes/class-campaign-manager.php';

		// WooCommerce integration (conditional)
		if ( class_exists( 'WooCommerce' ) ) {
			require_once HC_PLUGIN_DIR . 'includes/class-woocommerce-integration.php';
		}

		// Note: Campaign scheduling removed - campaigns can be created directly in Listmonk
	}


	/**
	 * Initialize WordPress hooks
	 */
	private function init_hooks() {
		add_action( 'plugins_loaded', array( $this, 'init' ) );
		add_action( 'init', array( $this, 'load_textdomain' ) );

		// Activation/Deactivation hooks
		register_activation_hook( HC_PLUGIN_FILE, array( 'HC_Activator', 'activate' ) );
		register_deactivation_hook( HC_PLUGIN_FILE, array( 'HC_Activator', 'deactivate' ) );
	}

	/**
	 * Initialize plugin components
	 */
	public function init() {
		$this->api         = HC_Listmonk_API::instance();
		$this->subscribers = new HC_Subscriber_Manager();
		$this->admin       = HC_Admin_UI::instance();

		// Initialize extended features
		new HC_Webhook_Handler();
		new HC_Import_Export();
		new HC_Shortcodes();
		new HC_Blocks();

		// Initialize new feature classes
		new HC_Bounce_Manager();
		HC_Transactional::instance();
		new HC_Media_Manager();
		HC_Subscriber_Sync::instance();
		new HC_Campaign_Manager();

		// Initialize WooCommerce integration if available
		if ( class_exists( 'WooCommerce' ) && $this->get_option( 'woo_enable', false ) ) {
			new HC_WooCommerce_Integration();
		}

		// Fire init action
		do_action( 'hc_init' );
	}

	/**
	 * Load plugin text domain for translations
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'hashconnect',
			false,
			dirname( HC_PLUGIN_BASENAME ) . '/languages'
		);
	}

	/**
	 * Get plugin option with default fallback
	 *
	 * @param string $key     Option key.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	public function get_option( $key, $default = '' ) {
		$options = get_option( 'HC_settings', array() );
		return isset( $options[ $key ] ) ? $options[ $key ] : $default;
	}

	/**
	 * Update plugin option
	 *
	 * @param string $key   Option key.
	 * @param mixed  $value Option value.
	 * @return bool
	 */
	public function update_option( $key, $value ) {
		$options         = get_option( 'HC_settings', array() );
		$options[ $key ] = $value;
		return update_option( 'HC_settings', $options );
	}

	/**
	 * Check if plugin is configured
	 *
	 * @return bool
	 */
	public function is_configured() {
		$api_url      = $this->get_option( 'api_url' );
		$api_username = $this->get_option( 'api_username' );
		$api_key      = $this->get_option( 'api_key' );
		$api_password = $this->get_option( 'api_password' );

		return ! empty( $api_url ) && ! empty( $api_username ) && ( ! empty( $api_key ) || ! empty( $api_password ) );
	}

	/**
	 * Log message to debug log if enabled
	 *
	 * @param string $message Log message.
	 * @param string $level   Log level (info, warning, error).
	 */
	public function log( $message, $level = 'info' ) {
		if ( $this->get_option( 'enable_logging', false ) ) {
			$log_entry = sprintf(
				'[%s] [%s] %s',
				current_time( 'mysql' ),
				strtoupper( $level ),
				$message
			);

			error_log( '[WP Listmonk Bridge] ' . $log_entry );
		}
	}
}

/**
 * Get the main plugin instance
 *
 * @return HashConnect
 */
function HC() {
	return HashConnect::instance();
}

/**
 * Legacy function for backward compatibility
 *
 * @return HashConnect
 */
function WPLM() {
	return HC();
}

// Initialize the plugin
HC();
