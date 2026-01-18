<?php
/**
 * Admin UI Handler
 *
 * Manages admin menu pages, enqueues assets, and renders admin interface.
 *
 * @package WP_Listmonk_Bridge
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin UI Class
 */
class HC_Admin_UI {

	/**
	 * Admin page slug
	 *
	 * @var string
	 */
	private $page_slug = 'hashconnect';

	/**
	 * Single instance
	 *
	 * @var HC_Admin_UI
	 */
	private static $instance = null;

	/**
	 * Get instance
	 *
	 * @return HC_Admin_UI
	 */
	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 */
	public function __construct() {
		// Prevent multiple instantiations
		if ( ! is_null( self::$instance ) ) {
			return;
		}
		self::$instance = $this;

		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_notices', array( $this, 'show_admin_notices' ) );

		// AJAX handlers for maintenance actions
		add_action( 'wp_ajax_HC_cleanup_subscribers', array( $this, 'ajax_cleanup_subscribers' ) );
		add_action( 'wp_ajax_HC_cleanup_unconfirmed', array( $this, 'ajax_cleanup_unconfirmed' ) );
		add_action( 'wp_ajax_HC_clear_cache', array( $this, 'ajax_clear_cache' ) );
		add_action( 'wp_ajax_HC_test_connection', array( $this, 'ajax_test_connection' ) );
	}

	/**
	 * Add admin menu pages
	 */
	public function add_admin_menu() {

		// Main menu page
		add_menu_page(
			__( 'WP Listmonk Bridge', 'hashconnect' ),
			__( 'Listmonk', 'hashconnect' ),
			'manage_options',
			$this->page_slug,
			array( $this, 'render_dashboard_page' ),
			'dashicons-email-alt',
			30
		);

		// Dashboard (rename first submenu)
		add_submenu_page(
			$this->page_slug,
			__( 'Dashboard', 'hashconnect' ),
			__( 'Dashboard', 'hashconnect' ),
			'manage_options',
			$this->page_slug,
			array( $this, 'render_dashboard_page' )
		);

		// Subscribers
		add_submenu_page(
			$this->page_slug,
			__( 'Subscribers', 'hashconnect' ),
			__( 'Subscribers', 'hashconnect' ),
			'manage_options',
			$this->page_slug . '-subscribers',
			array( $this, 'render_subscribers_page' )
		);

		// Lists
		add_submenu_page(
			$this->page_slug,
			__( 'Lists', 'hashconnect' ),
			__( 'Lists', 'hashconnect' ),
			'manage_options',
			$this->page_slug . '-lists',
			array( $this, 'render_lists_page' )
		);

		// Campaigns
		add_submenu_page(
			$this->page_slug,
			__( 'Campaigns', 'hashconnect' ),
			__( 'Campaigns', 'hashconnect' ),
			'manage_options',
			$this->page_slug . '-campaigns',
			array( $this, 'render_campaigns_page' )
		);

		// Analytics
		add_submenu_page(
			$this->page_slug,
			__( 'Analytics', 'hashconnect' ),
			__( 'Analytics', 'hashconnect' ),
			'manage_options',
			$this->page_slug . '-analytics',
			array( $this, 'render_analytics_page' )
		);

		// Bounces
		add_submenu_page(
			$this->page_slug,
			__( 'Bounces', 'hashconnect' ),
			__( 'Bounces', 'hashconnect' ),
			'manage_options',
			$this->page_slug . '-bounces',
			array( $this, 'render_bounces_page' )
		);

		// Import/Export
		add_submenu_page(
			$this->page_slug,
			__( 'Import/Export', 'hashconnect' ),
			__( 'Import/Export', 'hashconnect' ),
			'manage_options',
			$this->page_slug . '-import-export',
			array( $this, 'render_import_export_page' )
		);

		// Settings
		add_submenu_page(
			$this->page_slug,
			__( 'Settings', 'hashconnect' ),
			__( 'Settings', 'hashconnect' ),
			'manage_options',
			$this->page_slug . '-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Enqueue admin assets
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_assets( $hook ) {
		// Only load on plugin pages
		if ( strpos( $hook, $this->page_slug ) === false ) {
			return;
		}

		// Admin CSS
		wp_enqueue_style(
			'wplm-admin',
			HC_PLUGIN_URL . 'assets/css/listmonk-admin.css',
			array(),
			HC_VERSION
		);

		// Admin JS
		wp_enqueue_script(
			'wplm-admin',
			HC_PLUGIN_URL . 'assets/js/listmonk-admin.js',
			array( 'jquery' ),
			HC_VERSION,
			true
		);

		// Localize script
		wp_localize_script(
			'wplm-admin',
			'wplmAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'HC_admin_nonce' ),
				'i18n'    => array(
					'confirmSync'   => __( 'Are you sure you want to sync all users? This may take a while.', 'hashconnect' ),
					'confirmDelete' => __( 'Are you sure you want to delete this?', 'hashconnect' ),
					'syncing'       => __( 'Syncing...', 'hashconnect' ),
					'success'       => __( 'Success!', 'hashconnect' ),
					'error'         => __( 'An error occurred', 'hashconnect' ),
				),
			)
		);

		// Chart.js for analytics page
		if ( strpos( $hook, 'analytics' ) !== false ) {
			wp_enqueue_script(
				'chart-js',
				'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js',
				array(),
				'4.4.0',
				true
			);

			wp_enqueue_script(
				'wplm-charts',
				HC_PLUGIN_URL . 'assets/js/listmonk-charts.js',
				array( 'chart-js' ),
				HC_VERSION,
				true
			);
		}
	}

	/**
	 * Register plugin settings
	 */
	public function register_settings() {
		register_setting( 'HC_settings_group', 'HC_settings', array( $this, 'sanitize_settings' ) );
	}

	/**
	 * Sanitize settings
	 *
	 * @param array $input Input array.
	 * @return array Sanitized array.
	 */
	public function sanitize_settings( $input ) {
		// Debug: Log that this function was called
		error_log( 'WPLM: sanitize_settings called with input: ' . print_r( $input, true ) );
		
		$sanitized = array();

		// API Settings
		if ( isset( $input['api_url'] ) ) {
			$sanitized['api_url'] = esc_url_raw( $input['api_url'] );
		}

		if ( isset( $input['api_username'] ) ) {
			$sanitized['api_username'] = sanitize_text_field( $input['api_username'] );
		}

		if ( isset( $input['api_key'] ) ) {
			$sanitized['api_key'] = sanitize_text_field( $input['api_key'] );
		} elseif ( isset( $input['api_password'] ) ) {
			// Backward compatibility
			$sanitized['api_key'] = sanitize_text_field( $input['api_password'] );
		}

		// Sync Settings
		$sanitized['auto_sync_on_register'] = isset( $input['auto_sync_on_register'] );
		$sanitized['auto_sync_on_update']   = isset( $input['auto_sync_on_update'] );
		$sanitized['default_list_id']       = isset( $input['default_list_id'] ) ? intval( $input['default_list_id'] ) : '';
		$sanitized['default_subscriber_status'] = isset( $input['default_subscriber_status'] ) ? sanitize_text_field( $input['default_subscriber_status'] ) : 'confirmed';

		// Double Opt-in
		$sanitized['enable_double_optin'] = isset( $input['enable_double_optin'] );

		// WooCommerce
		$sanitized['woo_enable']                = isset( $input['woo_enable'] );
		$sanitized['woo_list_id']               = isset( $input['woo_list_id'] ) ? intval( $input['woo_list_id'] ) : '';
		$sanitized['woo_subscribe_on_checkout'] = isset( $input['woo_subscribe_on_checkout'] );

		// Display
		$sanitized['items_per_page'] = isset( $input['items_per_page'] ) ? intval( $input['items_per_page'] ) : 20;
		$sanitized['enable_logging'] = isset( $input['enable_logging'] );

		// Advanced
		$sanitized['cache_duration'] = isset( $input['cache_duration'] ) ? intval( $input['cache_duration'] ) : 3600;
		$sanitized['api_timeout']    = isset( $input['api_timeout'] ) ? intval( $input['api_timeout'] ) : 30;

		// Debug: Log sanitized output
		error_log( 'WPLM: sanitize_settings returning: ' . print_r( $sanitized, true ) );

		// Clear cache after settings save
		HC_Listmonk_API::instance()->clear_cache();

		// Show success notice
		add_settings_error(
			'HC_settings',
			'HC_settings_saved',
			__( 'Settings saved successfully!', 'hashconnect' ),
			'success'
		);

		return $sanitized;
	}

	/**
	 * Show admin notices
	 */
	public function show_admin_notices() {
		// Check if plugin is configured
		if ( ! WPLM()->is_configured() ) {
			$screen = get_current_screen();
			if ( strpos( $screen->id, $this->page_slug ) !== false ) {
				?>
				<div class="notice notice-warning">
					<p>
						<?php
						printf(
							/* translators: %s: Settings page URL */
							__( '<strong>WP Listmonk Bridge:</strong> Please configure your Listmonk API credentials in the <a href="%s">settings page</a>.', 'hashconnect' ),
							esc_url( admin_url( 'admin.php?page=' . $this->page_slug . '-settings' ) )
						);
						?>
					</p>
				</div>
				<?php
			}
		}
	}

	/**
	 * Render dashboard page
	 */
	public function render_dashboard_page() {
		include HC_PLUGIN_DIR . 'templates/dashboard.php';
	}

	/**
	 * Render subscribers page
	 */
	public function render_subscribers_page() {
		include HC_PLUGIN_DIR . 'templates/subscribers.php';
	}

	/**
	 * Render lists page
	 */
	public function render_lists_page() {
		include HC_PLUGIN_DIR . 'templates/lists.php';
	}

	/**
	 * Render campaigns page
	 */
	public function render_campaigns_page() {
		include HC_PLUGIN_DIR . 'templates/campaigns.php';
	}

	/**
	 * Render analytics page
	 */
	public function render_analytics_page() {
		include HC_PLUGIN_DIR . 'templates/analytics.php';
	}

	/**
	 * Render import/export page
	 */
	public function render_import_export_page() {
		include HC_PLUGIN_DIR . 'templates/import-export.php';
	}

	/**
	 * Render settings page
	 */
	public function render_settings_page() {
		include HC_PLUGIN_DIR . 'templates/settings.php';
	}

	/**
	 * Render bounces page
	 */
	public function render_bounces_page() {
		include HC_PLUGIN_DIR . 'templates/bounces.php';
	}

	/**
	 * Get admin nonce
	 *
	 * @return string Nonce value.
	 */
	public static function get_nonce() {
		return wp_create_nonce( 'HC_admin_nonce' );
	}

	// =====================================================
	// AJAX HANDLERS
	// =====================================================

	/**
	 * AJAX: Cleanup subscribers
	 */
	public function ajax_cleanup_subscribers() {
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'hashconnect' ) ) );
		}

		$type = isset( $_POST['type'] ) ? sanitize_text_field( $_POST['type'] ) : 'orphan';
		$api  = HC_Listmonk_API::instance();

		$response = $api->cleanup_subscribers( $type );

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
		}

		wp_send_json_success( array( 'message' => __( 'Cleanup completed successfully', 'hashconnect' ) ) );
	}

	/**
	 * AJAX: Cleanup unconfirmed subscriptions
	 */
	public function ajax_cleanup_unconfirmed() {
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'hashconnect' ) ) );
		}

		$api      = HC_Listmonk_API::instance();
		$response = $api->cleanup_unconfirmed_subscriptions();

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
		}

		wp_send_json_success( array( 'message' => __( 'Unconfirmed subscriptions removed', 'hashconnect' ) ) );
	}

	/**
	 * AJAX: Clear cache
	 */
	public function ajax_clear_cache() {
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'hashconnect' ) ) );
		}

		$api = HC_Listmonk_API::instance();
		$api->clear_cache();

		wp_send_json_success( array( 'message' => __( 'Cache cleared successfully', 'hashconnect' ) ) );
	}

	/**
	 * AJAX: Test API connection
	 */
	public function ajax_test_connection() {
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'hashconnect' ) ) );
		}


		// Get credentials from POST (for testing before saving)
		$api_url      = isset( $_POST['api_url'] ) ? sanitize_text_field( $_POST['api_url'] ) : '';
		$api_username = isset( $_POST['api_username'] ) ? sanitize_text_field( $_POST['api_username'] ) : '';
		
		$api_key = '';
		if ( isset( $_POST['api_key'] ) ) {
			$api_key = $_POST['api_key']; // Secrets shouldn't be heavily sanitized
		} elseif ( isset( $_POST['api_password'] ) ) {
			$api_key = $_POST['api_password'];
		}

		// Validate required fields
		if ( empty( $api_url ) || empty( $api_username ) || empty( $api_key ) ) {
			wp_send_json_error( array( 'message' => __( 'Please fill in all API credentials', 'hashconnect' ) ) );
		}

		// Remove trailing slash from URL
		$api_url = rtrim( $api_url, '/' );

		// Build test URL
		$url = $api_url . '/api/health';

		// Make test request with provided credentials
		$response = wp_remote_request(
			$url,
			array(
				'method'  => 'GET',
				'headers' => array(
					'Authorization' => 'Basic ' . base64_encode( $api_username . ':' . $api_key ),
					'Content-Type'  => 'application/json',
				),
				'timeout'   => 30,
				'sslverify' => false, // Disable SSL verify for testing
			)
		);

		// Handle errors
		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => 'Connection Error: ' . $response->get_error_message() ) );
		}

		// Get response code
		$code = wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );

		// Check for authentication errors
		if ( 401 === $code ) {
			wp_send_json_error( array( 'message' => __( 'Invalid API credentials. Response: ', 'hashconnect' ) . $body ) );
		}

		// Check for other errors
		if ( $code < 200 || $code >= 300 ) {
			wp_send_json_error( array( 'message' => "HTTP Error $code. Response: $body" ) );
		}

		// Success
		wp_send_json_success( array( 'message' => __( 'Successfully connected to Listmonk!', 'hashconnect' ) ) );
	}
}
