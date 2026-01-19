<?php
/**
 * Listmonk API Handler - Singleton Pattern
 *
 * This is the core engine that handles all communication with Listmonk API.
 * All API requests must go through this class.
 *
 * @package WP_Listmonk_Bridge
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Listmonk API Handler Class
 */
class HC_Listmonk_API {

	/**
	 * Single instance
	 *
	 * @var HC_Listmonk_API
	 */
	private static $instance = null;

	/**
	 * API base URL
	 *
	 * @var string
	 */
	private $api_url;

	/**
	 * API username
	 *
	 * @var string
	 */
	private $username;

	/**
	 * API Key / Password
	 *
	 * @var string
	 */
	private $api_key;

	/**
	 * Cache duration in seconds
	 *
	 * @var int
	 */
	private $cache_duration = 3600; // 1 hour

	/**
	 * Get singleton instance
	 *
	 * @return HC_Listmonk_API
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
	private function __construct() {
		$this->load_credentials();
	}

	/**
	 * Load API credentials from settings
	 */
	private function load_credentials() {
		$this->api_url  = WPLM()->get_option( 'api_url' );
		$this->username = WPLM()->get_option( 'api_username' );
		
		// Try to get api_key, fallback to api_password for backward compatibility
		$this->api_key = WPLM()->get_option( 'api_key' );
		if ( empty( $this->api_key ) ) {
			$this->api_key = WPLM()->get_option( 'api_password' );
		}

		// Remove trailing slash from URL
		$this->api_url = rtrim( $this->api_url, '/' );
	}

	/**
	 * Make API request
	 *
	 * @param string $endpoint API endpoint (without /api prefix).
	 * @param string $method   HTTP method (GET, POST, PUT, DELETE).
	 * @param array  $data     Request data.
	 * @param bool   $cache    Whether to cache the response.
	 * @return array|WP_Error Response data or error object.
	 */
	private function request( $endpoint, $method = 'GET', $data = array(), $cache = true ) {
		// Check if credentials are set
		if ( empty( $this->api_url ) || empty( $this->username ) || empty( $this->api_key ) ) {
			return new WP_Error(
				'HC_not_configured',
				__( 'Listmonk API credentials not configured. Please check settings.', 'hashconnect' )
			);
		}

		// Build full URL
		$url = $this->api_url . '/api' . $endpoint;

		// Check cache for GET requests
		if ( 'GET' === $method && $cache ) {
			$cache_key = 'HC_api_' . md5( $url );
			$cached    = get_transient( $cache_key );
			if ( false !== $cached ) {
				WPLM()->log( "Cache hit for: {$endpoint}" );
				return $cached;
			}
		}

		// Prepare request arguments
		$args = array(
			'method'  => $method,
			'headers' => array(
				'Authorization' => 'Basic ' . base64_encode( $this->username . ':' . $this->api_key ),
				'Content-Type'  => 'application/json',
			),
			'timeout'   => 30,
			'sslverify' => false, // Maintain disabled SSL verify for consistency with test button
		);

		// Add body for POST/PUT requests
		if ( in_array( $method, array( 'POST', 'PUT', 'PATCH' ), true ) && ! empty( $data ) ) {
			$args['body'] = wp_json_encode( $data );
		}

		// Make request
		WPLM()->log( "API Request: {$method} {$endpoint}" );
		$response = wp_remote_request( $url, $args );

		// Handle errors
		if ( is_wp_error( $response ) ) {
			WPLM()->log( 'API Error: ' . $response->get_error_message(), 'error' );
			return $response;
		}

		// Get response code and body
		$code = wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );

		// Log response
		WPLM()->log( "API Response: {$code} for {$endpoint}" );

		// Handle non-200 responses
		if ( $code < 200 || $code >= 300 ) {
			$error_message = $this->parse_error( $body, $code );
			WPLM()->log( "API Error {$code}: {$error_message}", 'error' );
			return new WP_Error( 'HC_api_error', $error_message, array( 'status' => $code ) );
		}

		// Parse JSON response
		$decoded = json_decode( $body, true );
		if ( json_last_error() !== JSON_ERROR_NONE ) {
			return new WP_Error(
				'HC_json_error',
				__( 'Invalid JSON response from Listmonk API', 'hashconnect' )
			);
		}

		// Cache successful GET requests
		if ( 'GET' === $method && $cache ) {
			set_transient( $cache_key, $decoded, $this->cache_duration );
		}

		return $decoded;
	}

	/**
	 * Parse error message from response
	 *
	 * @param string $body Response body.
	 * @param int    $code HTTP status code.
	 * @return string Error message.
	 */
	private function parse_error( $body, $code ) {
		$decoded = json_decode( $body, true );

		if ( isset( $decoded['message'] ) ) {
			return $decoded['message'];
		}

		// Default error messages based on status code
		$errors = array(
			400 => __( 'Bad request - Invalid data sent to Listmonk', 'hashconnect' ),
			401 => __( 'Unauthorized - Check your API credentials', 'hashconnect' ),
			403 => __( 'Forbidden - Access denied', 'hashconnect' ),
			404 => __( 'Not found - Resource does not exist', 'hashconnect' ),
			500 => __( 'Internal server error - Listmonk encountered an error', 'hashconnect' ),
		);

		return isset( $errors[ $code ] ) ? $errors[ $code ] : sprintf(
			/* translators: %d: HTTP status code */
			__( 'HTTP Error %d', 'hashconnect' ),
			$code
		);
	}

	/**
	 * Clear API cache
	 *
	 * @param string $pattern Optional pattern to match cache keys.
	 */
	public function clear_cache( $pattern = '' ) {
		global $wpdb;

		if ( empty( $pattern ) || 'subscribers' === $pattern || 'campaigns' === $pattern ) {
			// Clear all plugin transients to be safe
			$wpdb->query(
				"DELETE FROM {$wpdb->options} 
				WHERE option_name LIKE '_transient_HC_api_%' 
				OR option_name LIKE '_transient_timeout_HC_api_%'"
			);
			WPLM()->log( 'Cleared API cache' );
		} else {
			// Individual pattern clearing is unreliable due to MD5 keys, but we keep it for now
			$wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$wpdb->options} 
					WHERE option_name LIKE %s 
					OR option_name LIKE %s",
					'_transient_HC_api_' . $pattern . '%',
					'_transient_timeout_HC_api_' . $pattern . '%'
				)
			);
		}
	}

	/**
	 * Test API connection
	 *
	 * @return array|WP_Error Test result.
	 */
	public function test_connection() {
		$response = $this->request( '/health', 'GET', array(), false );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return array(
			'success' => true,
			'message' => __( 'Successfully connected to Listmonk!', 'hashconnect' ),
			'data'    => $response,
		);
	}

	// =====================================================
	// LISTS ENDPOINTS
	// =====================================================

	/**
	 * Get all lists
	 *
	 * @param bool $cache Whether to use cache.
	 * @return array|WP_Error Lists data or error.
	 */
	public function get_lists( $cache = true ) {
		$response = $this->request( '/lists', 'GET', array(), $cache );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return isset( $response['data']['results'] ) ? $response['data']['results'] : array();
	}

	/**
	 * Get single list
	 *
	 * @param int $list_id List ID.
	 * @return array|WP_Error List data or error.
	 */
	public function get_list( $list_id ) {
		$response = $this->request( "/lists/{$list_id}", 'GET' );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return isset( $response['data'] ) ? $response['data'] : array();
	}

	/**
	 * Create new list
	 *
	 * @param array $data List data (name, type, optin, tags).
	 * @return array|WP_Error Created list or error.
	 */
	public function create_list( $data ) {
		$this->clear_cache( 'lists' );
		return $this->request( '/lists', 'POST', $data, false );
	}

	/**
	 * Update list
	 *
	 * @param int   $list_id List ID.
	 * @param array $data    Updated data.
	 * @return array|WP_Error Updated list or error.
	 */
	public function update_list( $list_id, $data ) {
		$this->clear_cache( 'lists' );
		return $this->request( "/lists/{$list_id}", 'PUT', $data, false );
	}

	/**
	 * Delete list
	 *
	 * @param int $list_id List ID.
	 * @return array|WP_Error Response or error.
	 */
	public function delete_list( $list_id ) {
		$this->clear_cache( 'lists' );
		return $this->request( "/lists/{$list_id}", 'DELETE', array(), false );
	}

	// =====================================================
	// SUBSCRIBERS ENDPOINTS
	// =====================================================

	/**
	 * Get subscribers
	 *
	 * @param array $args  Query arguments (page, per_page, query, list_id).
	 * @param bool  $cache Whether to use cache.
	 * @return array|WP_Error Subscribers data or error.
	 */
	public function get_subscribers( $args = array(), $cache = true ) {
		$defaults = array(
			'page'     => 1,
			'per_page' => 100,
			'query'    => '',
			'list_id'  => '',
		);

		$args = wp_parse_args( $args, $defaults );

		// Build query string
		$query_params = array(
			'page'     => $args['page'],
			'per_page' => $args['per_page'],
		);

		if ( ! empty( $args['query'] ) ) {
			$query_params['query'] = $args['query'];
		}

		if ( ! empty( $args['list_id'] ) ) {
			$query_params['list_id'] = $args['list_id'];
		}

		$endpoint = '/subscribers?' . http_build_query( $query_params );
		$response = $this->request( $endpoint, 'GET', array(), $cache );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return isset( $response['data'] ) ? $response['data'] : array();
	}

	/**
	 * Get single subscriber
	 *
	 * @param int  $subscriber_id Subscriber ID.
	 * @param bool $cache         Whether to use cache.
	 * @return array|WP_Error Subscriber data or error.
	 */
	public function get_subscriber( $subscriber_id, $cache = true ) {
		$response = $this->request( "/subscribers/{$subscriber_id}", 'GET', array(), $cache );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return isset( $response['data'] ) ? $response['data'] : array();
	}

	/**
	 * Get subscriber by email
	 *
	 * @param string $email Email address.
	 * @return array|WP_Error Subscriber data or error.
	 */
	public function get_subscriber_by_email( $email ) {
		$response = $this->get_subscribers(
			array(
				'query'    => "subscribers.email = '{$email}'",
				'per_page' => 1,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		if ( isset( $response['results'] ) && ! empty( $response['results'] ) ) {
			return $response['results'][0];
		}

		return new WP_Error(
			'HC_subscriber_not_found',
			__( 'Subscriber not found', 'hashconnect' )
		);
	}

	/**
	 * Create subscriber
	 *
	 * @param array $data Subscriber data (email, name, status, lists, attribs, preconfirm_subscriptions).
	 * @return array|WP_Error Created subscriber or error.
	 */
	public function create_subscriber( $data ) {
		$this->clear_cache( 'subscribers' );
		return $this->request( '/subscribers', 'POST', $data, false );
	}

	/**
	 * Update subscriber
	 *
	 * @param int   $subscriber_id Subscriber ID.
	 * @param array $data          Updated data.
	 * @return array|WP_Error Updated subscriber or error.
	 */
	public function update_subscriber( $subscriber_id, $data ) {
		$this->clear_cache( 'subscribers' );
		return $this->request( "/subscribers/{$subscriber_id}", 'PUT', $data, false );
	}

	/**
	 * Delete subscriber
	 *
	 * @param int $subscriber_id Subscriber ID.
	 * @return array|WP_Error Response or error.
	 */
	public function delete_subscriber( $subscriber_id ) {
		$this->clear_cache( 'subscribers' );
		return $this->request( "/subscribers/{$subscriber_id}", 'DELETE', array(), false );
	}

	/**
	 * Update subscriber lists
	 *
	 * @param int   $subscriber_id Subscriber ID.
	 * @param array $list_ids      Array of list IDs.
	 * @param array $statuses      Array of statuses for each list (optional).
	 * @return array|WP_Error Response or error.
	 */
	public function update_subscriber_lists( $subscriber_id, $list_ids, $statuses = array() ) {
		$lists = array();

		foreach ( $list_ids as $index => $list_id ) {
			$lists[] = array(
				'id'     => (int) $list_id,
				'status' => isset( $statuses[ $index ] ) ? $statuses[ $index ] : 'confirmed',
			);
		}

		$data = array(
			'lists' => $lists,
		);

		$this->clear_cache( 'subscribers' );
		return $this->request( "/subscribers/lists/{$subscriber_id}", 'PUT', $data, false );
	}

	// =====================================================
	// CAMPAIGNS ENDPOINTS
	// =====================================================

	/**
	 * Get campaigns
	 *
	 * @param array $args  Query arguments (status, page, per_page).
	 * @param bool  $cache Whether to use cache.
	 * @return array|WP_Error Campaigns data or error.
	 */
	public function get_campaigns( $args = array(), $cache = true ) {
		$defaults = array(
			'status'   => '',
			'page'     => 1,
			'per_page' => 20,
			'query'    => '',
		);

		$args = wp_parse_args( $args, $defaults );

		$query_params = array(
			'page'     => $args['page'],
			'per_page' => $args['per_page'],
		);

		if ( ! empty( $args['status'] ) ) {
			$query_params['status'] = $args['status'];
		}

		if ( ! empty( $args['query'] ) ) {
			$query_params['query'] = $args['query'];
		}

		$endpoint = '/campaigns?' . http_build_query( $query_params );
		$response = $this->request( $endpoint, 'GET', array(), $cache );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		// Return full response data including pagination info
		return isset( $response['data'] ) ? $response['data'] : array();
	}

	/**
	 * Get single campaign
	 *
	 * @param int  $campaign_id Campaign ID.
	 * @param bool $cache       Whether to use cache.
	 * @return array|WP_Error Campaign data or error.
	 */
	public function get_campaign( $campaign_id, $cache = true ) {
		$response = $this->request( "/campaigns/{$campaign_id}", 'GET', array(), $cache );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return isset( $response['data'] ) ? $response['data'] : array();
	}

	/**
	 * Create campaign
	 *
	 * @param array $data Campaign data (name, subject, lists, type, content_type, body, etc.).
	 * @return array|WP_Error Created campaign or error.
	 */
	public function create_campaign( $data ) {
		$this->clear_cache( 'campaigns' );
		return $this->request( '/campaigns', 'POST', $data, false );
	}

	/**
	 * Update campaign
	 *
	 * @param int   $campaign_id Campaign ID.
	 * @param array $data        Updated data.
	 * @return array|WP_Error Updated campaign or error.
	 */
	public function update_campaign( $campaign_id, $data ) {
		$this->clear_cache( 'campaigns' );
		return $this->request( "/campaigns/{$campaign_id}", 'PUT', $data, false );
	}

	/**
	 * Update campaign status
	 *
	 * @param int    $campaign_id Campaign ID.
	 * @param string $status      Status (scheduled, running, paused, cancelled).
	 * @return array|WP_Error Response or error.
	 */
	public function update_campaign_status( $campaign_id, $status ) {
		$this->clear_cache( 'campaigns' );
		return $this->request( "/campaigns/{$campaign_id}/status", 'PUT', array( 'status' => $status ), false );
	}

	/**
	 * Delete campaign
	 *
	 * @param int $campaign_id Campaign ID.
	 * @return array|WP_Error Response or error.
	 */
	public function delete_campaign( $campaign_id ) {
		$this->clear_cache( 'campaigns' );
		return $this->request( "/campaigns/{$campaign_id}", 'DELETE', array(), false );
	}

	/**
	 * Get campaign preview
	 *
	 * @param int $campaign_id Campaign ID.
	 * @return string|WP_Error HTML preview or error.
	 */
	public function get_campaign_preview( $campaign_id ) {
		$response = $this->request( "/campaigns/{$campaign_id}/preview", 'GET', array(), false );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return $response;
	}

	/**
	 * Get running campaign stats
	 *
	 * @param array $campaign_ids Array of campaign IDs.
	 * @return array|WP_Error Stats data or error.
	 */
	public function get_running_stats( $campaign_ids = array() ) {
		$query_params = array();

		if ( ! empty( $campaign_ids ) ) {
			foreach ( $campaign_ids as $id ) {
				$query_params[] = 'campaign_id=' . intval( $id );
			}
		}

		$endpoint = '/campaigns/running/stats';
		if ( ! empty( $query_params ) ) {
			$endpoint .= '?' . implode( '&', $query_params );
		}

		$response = $this->request( $endpoint, 'GET', array(), false );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return isset( $response['data'] ) ? $response['data'] : array();
	}

	/**
	 * Send test campaign
	 *
	 * @param int   $campaign_id Campaign ID.
	 * @param array $subscribers Array of subscriber emails or IDs.
	 * @return array|WP_Error Response or error.
	 */
	public function send_test_campaign( $campaign_id, $subscribers ) {
		$data = array(
			'subscribers' => $subscribers,
		);

		return $this->request( "/campaigns/{$campaign_id}/test", 'POST', $data, false );
	}

	/**
	 * Archive campaign
	 *
	 * @param int $campaign_id Campaign ID.
	 * @return array|WP_Error Response or error.
	 */
	public function archive_campaign( $campaign_id ) {
		$this->clear_cache( 'campaigns' );
		return $this->request( "/campaigns/{$campaign_id}/archive", 'PUT', array(), false );
	}

	// =====================================================
	// TEMPLATES ENDPOINTS
	// =====================================================

	/**
	 * Get all templates
	 *
	 * @return array|WP_Error Templates data or error.
	 */
	public function get_templates() {
		$response = $this->request( '/templates', 'GET' );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return isset( $response['data']['results'] ) ? $response['data']['results'] : array();
	}

	/**
	 * Get single template
	 *
	 * @param int $template_id Template ID.
	 * @return array|WP_Error Template data or error.
	 */
	public function get_template( $template_id ) {
		$response = $this->request( "/templates/{$template_id}", 'GET' );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return isset( $response['data'] ) ? $response['data'] : array();
	}

	/**
	 * Create template
	 *
	 * @param array $data Template data (name, type, body).
	 * @return array|WP_Error Created template or error.
	 */
	public function create_template( $data ) {
		$this->clear_cache( 'templates' );
		return $this->request( '/templates', 'POST', $data, false );
	}

	/**
	 * Update template
	 *
	 * @param int   $template_id Template ID.
	 * @param array $data        Updated data.
	 * @return array|WP_Error Updated template or error.
	 */
	public function update_template( $template_id, $data ) {
		$this->clear_cache( 'templates' );
		return $this->request( "/templates/{$template_id}", 'PUT', $data, false );
	}

	/**
	 * Delete template
	 *
	 * @param int $template_id Template ID.
	 * @return array|WP_Error Response or error.
	 */
	public function delete_template( $template_id ) {
		$this->clear_cache( 'templates' );
		return $this->request( "/templates/{$template_id}", 'DELETE', array(), false );
	}

	/**
	 * Set template as default
	 *
	 * @param int $template_id Template ID.
	 * @return array|WP_Error Response or error.
	 */
	public function set_default_template( $template_id ) {
		return $this->request( "/templates/{$template_id}/default", 'PUT', array(), false );
	}

	// =====================================================
	// DASHBOARD & STATS ENDPOINTS
	// =====================================================

	/**
	 * Get dashboard charts data
	 *
	 * @return array|WP_Error Chart data or error.
	 */
	public function get_dashboard_charts() {
		$response = $this->request( '/dashboard/charts', 'GET' );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return isset( $response['data'] ) ? $response['data'] : array();
	}

	/**
	 * Get dashboard counts (subscribers, lists, campaigns totals)
	 *
	 * @return array|WP_Error Counts data or error.
	 */
	public function get_dashboard_counts() {
		$response = $this->request( '/dashboard/counts', 'GET' );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return isset( $response['data'] ) ? $response['data'] : array();
	}

	/**
	 * Get server health status
	 *
	 * @return array|WP_Error Health data or error.
	 */
	public function get_health() {
		return $this->request( '/health', 'GET', array(), false );
	}

	/**
	 * Get server config
	 *
	 * @return array|WP_Error Config data or error.
	 */
	public function get_config() {
		$response = $this->request( '/config', 'GET' );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return isset( $response['data'] ) ? $response['data'] : array();
	}

	// =====================================================
	// BOUNCES ENDPOINTS
	// =====================================================

	/**
	 * Get bounces
	 *
	 * @param array $args Query arguments (page, per_page, subscriber_id).
	 * @return array|WP_Error Bounces data or error.
	 */
	public function get_bounces( $args = array() ) {
		$defaults = array(
			'page'          => 1,
			'per_page'      => 50,
			'subscriber_id' => '',
		);

		$args = wp_parse_args( $args, $defaults );

		$query_params = array(
			'page'     => $args['page'],
			'per_page' => $args['per_page'],
		);

		if ( ! empty( $args['subscriber_id'] ) ) {
			$query_params['subscriber_id'] = $args['subscriber_id'];
		}

		$endpoint = '/bounces?' . http_build_query( $query_params );
		$response = $this->request( $endpoint, 'GET' );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return isset( $response['data'] ) ? $response['data'] : array();
	}

	/**
	 * Get single bounce
	 *
	 * @param int $bounce_id Bounce ID.
	 * @return array|WP_Error Bounce data or error.
	 */
	public function get_bounce( $bounce_id ) {
		$response = $this->request( "/bounces/{$bounce_id}", 'GET' );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return isset( $response['data'] ) ? $response['data'] : array();
	}

	/**
	 * Delete single bounce
	 *
	 * @param int $bounce_id Bounce ID.
	 * @return array|WP_Error Response or error.
	 */
	public function delete_bounce( $bounce_id ) {
		return $this->request( "/bounces/{$bounce_id}", 'DELETE', array(), false );
	}

	/**
	 * Delete all bounces
	 *
	 * @return array|WP_Error Response or error.
	 */
	public function delete_all_bounces() {
		return $this->request( '/bounces', 'DELETE', array(), false );
	}

	/**
	 * Get subscriber bounces
	 *
	 * @param int $subscriber_id Subscriber ID.
	 * @return array|WP_Error Bounces data or error.
	 */
	public function get_subscriber_bounces( $subscriber_id ) {
		$response = $this->request( "/subscribers/{$subscriber_id}/bounces", 'GET' );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return isset( $response['data'] ) ? $response['data'] : array();
	}

	/**
	 * Delete subscriber bounces
	 *
	 * @param int $subscriber_id Subscriber ID.
	 * @return array|WP_Error Response or error.
	 */
	public function delete_subscriber_bounces( $subscriber_id ) {
		return $this->request( "/subscribers/{$subscriber_id}/bounces", 'DELETE', array(), false );
	}

	// =====================================================
	// TRANSACTIONAL EMAIL ENDPOINT
	// =====================================================

	/**
	 * Send transactional email
	 *
	 * @param array $data Transactional email data.
	 *                    Required: subscriber_email OR subscriber_id, template_id.
	 *                    Optional: from_email, data (template variables), headers, attachments.
	 * @return array|WP_Error Response or error.
	 */
	public function send_transactional( $data ) {
		return $this->request( '/tx', 'POST', $data, false );
	}

	// =====================================================
	// MEDIA ENDPOINTS
	// =====================================================

	/**
	 * Get all media
	 *
	 * @return array|WP_Error Media list or error.
	 */
	public function get_media() {
		$response = $this->request( '/media', 'GET' );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return isset( $response['data'] ) ? $response['data'] : array();
	}

	/**
	 * Get single media item
	 *
	 * @param int $media_id Media ID.
	 * @return array|WP_Error Media data or error.
	 */
	public function get_media_item( $media_id ) {
		$response = $this->request( "/media/{$media_id}", 'GET' );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return isset( $response['data'] ) ? $response['data'] : array();
	}

	/**
	 * Upload media file
	 *
	 * @param string $file_path Path to the file.
	 * @param string $filename  Filename to use in Listmonk.
	 * @return array|WP_Error Response or error.
	 */
	public function upload_media( $file_path, $filename = '' ) {
		if ( ! file_exists( $file_path ) ) {
			return new WP_Error( 'HC_file_not_found', __( 'File not found', 'hashconnect' ) );
		}

		if ( empty( $filename ) ) {
			$filename = basename( $file_path );
		}

		// Build multipart request
		$boundary = wp_generate_password( 24, false );
		$body     = '';

		// Add file
		$body .= "--{$boundary}\r\n";
		$body .= "Content-Disposition: form-data; name=\"file\"; filename=\"{$filename}\"\r\n";
		$body .= "Content-Type: " . mime_content_type( $file_path ) . "\r\n\r\n";
		$body .= file_get_contents( $file_path ) . "\r\n";
		$body .= "--{$boundary}--\r\n";

		$url = $this->api_url . '/api/media';

		$args = array(
			'method'  => 'POST',
			'headers' => array(
				'Authorization' => 'Basic ' . base64_encode( $this->username . ':' . $this->api_key ),
				'Content-Type'  => 'multipart/form-data; boundary=' . $boundary,
			),
			'body'    => $body,
			'timeout' => 60,
		);

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );

		if ( $code < 200 || $code >= 300 ) {
			return new WP_Error( 'HC_upload_error', $this->parse_error( $body, $code ) );
		}

		$this->clear_cache( 'media' );
		return json_decode( $body, true );
	}

	/**
	 * Delete media
	 *
	 * @param int $media_id Media ID.
	 * @return array|WP_Error Response or error.
	 */
	public function delete_media( $media_id ) {
		$this->clear_cache( 'media' );
		return $this->request( "/media/{$media_id}", 'DELETE', array(), false );
	}

	// =====================================================
	// IMPORT ENDPOINTS
	// =====================================================

	/**
	 * Get import status
	 *
	 * @return array|WP_Error Import status or error.
	 */
	public function get_import_status() {
		$response = $this->request( '/import/subscribers', 'GET', array(), false );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return isset( $response['data'] ) ? $response['data'] : array();
	}

	/**
	 * Get import logs
	 *
	 * @return array|WP_Error Import logs or error.
	 */
	public function get_import_logs() {
		$response = $this->request( '/import/subscribers/logs', 'GET', array(), false );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return isset( $response['data'] ) ? $response['data'] : array();
	}

	/**
	 * Cancel running import
	 *
	 * @return array|WP_Error Response or error.
	 */
	public function cancel_import() {
		return $this->request( '/import/subscribers', 'DELETE', array(), false );
	}

	// =====================================================
	// MAINTENANCE ENDPOINTS
	// =====================================================

	/**
	 * Cleanup orphan subscribers
	 *
	 * @param string $type Cleanup type: 'orphan' or 'blocklisted'.
	 * @return array|WP_Error Response or error.
	 */
	public function cleanup_subscribers( $type = 'orphan' ) {
		$valid_types = array( 'orphan', 'blocklisted' );
		if ( ! in_array( $type, $valid_types, true ) ) {
			return new WP_Error( 'HC_invalid_type', __( 'Invalid cleanup type', 'hashconnect' ) );
		}

		$this->clear_cache( 'subscribers' );
		return $this->request( "/maintenance/subscribers/{$type}", 'DELETE', array(), false );
	}

	/**
	 * Cleanup analytics data
	 *
	 * @param string $type Cleanup type: 'all' or specific type.
	 * @return array|WP_Error Response or error.
	 */
	public function cleanup_analytics( $type = 'all' ) {
		return $this->request( "/maintenance/analytics/{$type}", 'DELETE', array(), false );
	}

	/**
	 * Cleanup unconfirmed subscriptions
	 *
	 * @return array|WP_Error Response or error.
	 */
	public function cleanup_unconfirmed_subscriptions() {
		$this->clear_cache( 'subscribers' );
		return $this->request( '/maintenance/subscriptions/unconfirmed', 'DELETE', array(), false );
	}

	// =====================================================
	// SETTINGS ENDPOINTS
	// =====================================================

	/**
	 * Get Listmonk settings
	 *
	 * @return array|WP_Error Settings data or error.
	 */
	public function get_listmonk_settings() {
		$response = $this->request( '/settings', 'GET' );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return isset( $response['data'] ) ? $response['data'] : array();
	}

	// =====================================================
	// CAMPAIGN ANALYTICS ENDPOINTS
	// =====================================================

	/**
	 * Get campaign analytics
	 *
	 * @param string $type Analytics type: 'views', 'clicks', 'bounces', 'links'.
	 * @return array|WP_Error Analytics data or error.
	 */
	public function get_campaign_analytics( $type = 'views' ) {
		$response = $this->request( "/campaigns/analytics/{$type}", 'GET' );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return isset( $response['data'] ) ? $response['data'] : array();
	}

	/**
	 * Get running campaign stats
	 *
	 * @return array|WP_Error Stats data or error.
	 */
	public function get_running_campaign_stats() {
		$response = $this->request( '/campaigns/running/stats', 'GET' );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return isset( $response['data'] ) ? $response['data'] : array();
	}

	/**
	 * Preview campaign
	 *
	 * @param int $campaign_id Campaign ID.
	 * @return array|WP_Error Preview HTML or error.
	 */
	public function preview_campaign( $campaign_id ) {
		return $this->request( "/campaigns/{$campaign_id}/preview", 'GET' );
	}

	/**
	 * Test campaign (send test email)
	 *
	 * @param int   $campaign_id Campaign ID.
	 * @param array $emails      Array of email addresses to send test to.
	 * @return array|WP_Error Response or error.
	 */
	public function test_campaign( $campaign_id, $emails ) {
		return $this->request( "/campaigns/{$campaign_id}/test", 'POST', array( 'subscribers' => $emails ), false );
	}

	// =====================================================
	// PUBLIC ENDPOINTS
	// =====================================================

	/**
	 * Get public lists
	 *
	 * @return array|WP_Error Public lists or error.
	 */
	public function get_public_lists() {
		$response = $this->request( '/public/lists', 'GET' );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return isset( $response['data'] ) ? $response['data'] : array();
	}

	/**
	 * Public subscription (for frontend forms)
	 *
	 * @param array $data Subscription data (email, name, list_uuids).
	 * @return array|WP_Error Response or error.
	 */
	public function public_subscribe( $data ) {
		return $this->request( '/public/subscription', 'POST', $data, false );
	}

	// =====================================================
	// ADMIN ENDPOINTS
	// =====================================================

	/**
	 * Reload Listmonk app
	 *
	 * @return array|WP_Error Response or error.
	 */
	public function reload_app() {
		return $this->request( '/admin/reload', 'POST', array(), false );
	}

	/**
	 * Get system logs
	 *
	 * @return array|WP_Error Logs data or error.
	 */
	public function get_logs() {
		$response = $this->request( '/logs', 'GET', array(), false );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return isset( $response['data'] ) ? $response['data'] : array();
	}
}
