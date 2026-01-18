<?php
/**
 * Transactional Email Handler
 *
 * Handles sending transactional emails through Listmonk.
 *
 * @package WP_Listmonk_Bridge
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Transactional Email Class
 */
class HC_Transactional {

	/**
	 * API instance
	 *
	 * @var HC_Listmonk_API
	 */
	private $api;

	/**
	 * Single instance
	 *
	 * @var HC_Transactional
	 */
	private static $instance = null;

	/**
	 * Get singleton instance
	 *
	 * @return HC_Transactional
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
		$this->api = HC_Listmonk_API::instance();
		$this->init_hooks();
	}

	/**
	 * Initialize WordPress hooks
	 */
	private function init_hooks() {
		// Optionally replace wp_mail with Listmonk transactional
		if ( WPLM()->get_option( 'replace_wp_mail', false ) ) {
			add_filter( 'pre_wp_mail', array( $this, 'intercept_wp_mail' ), 10, 2 );
		}

		// AJAX handlers
		add_action( 'wp_ajax_HC_send_transactional', array( $this, 'ajax_send_transactional' ) );
		add_action( 'wp_ajax_HC_get_tx_templates', array( $this, 'ajax_get_templates' ) );
	}

	/**
	 * Send transactional email
	 *
	 * @param string $to           Recipient email address.
	 * @param int    $template_id  Listmonk template ID.
	 * @param array  $data         Template variables.
	 * @param array  $options      Additional options (from_email, headers, attachments).
	 * @return array|WP_Error Response or error.
	 */
	public function send( $to, $template_id, $data = array(), $options = array() ) {
		$tx_data = array(
			'subscriber_email' => sanitize_email( $to ),
			'template_id'      => (int) $template_id,
		);

		// Add template data
		if ( ! empty( $data ) ) {
			$tx_data['data'] = $data;
		}

		// Add optional from email
		if ( ! empty( $options['from_email'] ) ) {
			$tx_data['from_email'] = sanitize_email( $options['from_email'] );
		}

		// Add optional headers
		if ( ! empty( $options['headers'] ) && is_array( $options['headers'] ) ) {
			$tx_data['headers'] = $options['headers'];
		}

		// Add content type if specified
		if ( ! empty( $options['content_type'] ) ) {
			$tx_data['content_type'] = $options['content_type'];
		}

		WPLM()->log( "Sending transactional email to: {$to}, template: {$template_id}" );

		return $this->api->send_transactional( $tx_data );
	}

	/**
	 * Send transactional email to subscriber by ID
	 *
	 * @param int   $subscriber_id Listmonk subscriber ID.
	 * @param int   $template_id   Listmonk template ID.
	 * @param array $data          Template variables.
	 * @param array $options       Additional options.
	 * @return array|WP_Error Response or error.
	 */
	public function send_to_subscriber( $subscriber_id, $template_id, $data = array(), $options = array() ) {
		$tx_data = array(
			'subscriber_id' => (int) $subscriber_id,
			'template_id'   => (int) $template_id,
		);

		if ( ! empty( $data ) ) {
			$tx_data['data'] = $data;
		}

		if ( ! empty( $options['from_email'] ) ) {
			$tx_data['from_email'] = sanitize_email( $options['from_email'] );
		}

		if ( ! empty( $options['headers'] ) && is_array( $options['headers'] ) ) {
			$tx_data['headers'] = $options['headers'];
		}

		WPLM()->log( "Sending transactional email to subscriber: {$subscriber_id}, template: {$template_id}" );

		return $this->api->send_transactional( $tx_data );
	}

	/**
	 * Send transactional email to WordPress user
	 *
	 * @param int   $user_id     WordPress user ID.
	 * @param int   $template_id Listmonk template ID.
	 * @param array $data        Template variables.
	 * @param array $options     Additional options.
	 * @return array|WP_Error Response or error.
	 */
	public function send_to_user( $user_id, $template_id, $data = array(), $options = array() ) {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return new WP_Error( 'HC_invalid_user', __( 'Invalid user ID', 'hashconnect' ) );
		}

		// Add user data to template variables
		$user_data = array(
			'user_id'      => $user_id,
			'user_email'   => $user->user_email,
			'display_name' => $user->display_name,
			'first_name'   => $user->first_name,
			'last_name'    => $user->last_name,
		);

		$data = array_merge( $user_data, $data );

		return $this->send( $user->user_email, $template_id, $data, $options );
	}

	/**
	 * Intercept wp_mail and send through Listmonk
	 *
	 * @param null|bool $return      Short-circuit return value.
	 * @param array     $atts        wp_mail attributes.
	 * @return null|bool
	 */
	public function intercept_wp_mail( $return, $atts ) {
		// Get the transactional template ID from settings
		$template_id = WPLM()->get_option( 'tx_default_template_id' );
		
		if ( empty( $template_id ) ) {
			// No template configured, let wp_mail handle it
			return null;
		}

		$to      = $atts['to'];
		$subject = $atts['subject'];
		$message = $atts['message'];
		$headers = $atts['headers'] ?? array();

		// Prepare template data
		$data = array(
			'subject' => $subject,
			'message' => $message,
			'content' => $message,
		);

		// Send through Listmonk
		$result = $this->send( $to, $template_id, $data );

		if ( is_wp_error( $result ) ) {
			WPLM()->log( 'Transactional email failed, falling back to wp_mail: ' . $result->get_error_message(), 'warning' );
			return null; // Let wp_mail continue
		}

		// Email sent successfully through Listmonk
		return true;
	}

	// =====================================================
	// AJAX HANDLERS
	// =====================================================

	/**
	 * AJAX: Send transactional email
	 */
	public function ajax_send_transactional() {
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'hashconnect' ) ) );
		}

		$to          = isset( $_POST['to'] ) ? sanitize_email( $_POST['to'] ) : '';
		$template_id = isset( $_POST['template_id'] ) ? intval( $_POST['template_id'] ) : 0;
		$data        = isset( $_POST['data'] ) ? json_decode( stripslashes( $_POST['data'] ), true ) : array();

		if ( empty( $to ) || empty( $template_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Email and template are required', 'hashconnect' ) ) );
		}

		$response = $this->send( $to, $template_id, $data );

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
		}

		wp_send_json_success( array( 'message' => __( 'Transactional email sent successfully', 'hashconnect' ) ) );
	}

	/**
	 * AJAX: Get transactional templates
	 */
	public function ajax_get_templates() {
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'hashconnect' ) ) );
		}

		$templates = $this->api->get_templates();

		if ( is_wp_error( $templates ) ) {
			wp_send_json_error( array( 'message' => $templates->get_error_message() ) );
		}

		// Filter to only show transactional templates
		$tx_templates = array_filter(
			$templates,
			function( $template ) {
				return isset( $template['type'] ) && 'tx' === $template['type'];
			}
		);

		wp_send_json_success( array_values( $tx_templates ) );
	}
}
