<?php
/**
 * Campaign Manager
 *
 * Handles campaign management including creation, editing, and status updates.
 *
 * @package WP_Listmonk_Bridge
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Campaign Manager Class
 */
class HC_Campaign_Manager {

	/**
	 * API instance
	 *
	 * @var HC_Listmonk_API
	 */
	private $api;

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->api = HC_Listmonk_API::instance();
		$this->init_hooks();
	}

	/**
	 * Initialize WordPress hooks
	 */
	private function init_hooks() {
		// AJAX handlers
		add_action( 'wp_ajax_HC_save_campaign', array( $this, 'ajax_save_campaign' ) );
		add_action( 'wp_ajax_HC_get_campaign', array( $this, 'ajax_get_campaign' ) );
		add_action( 'wp_ajax_HC_delete_campaign', array( $this, 'ajax_delete_campaign' ) );
		add_action( 'wp_ajax_HC_change_campaign_status', array( $this, 'ajax_change_campaign_status' ) );
		add_action( 'wp_ajax_HC_send_test_email', array( $this, 'ajax_send_test_email' ) );
	}

	/**
	 * AJAX: Save (Create or Update) Campaign
	 */
	public function ajax_save_campaign() {
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'hashconnect' ) ) );
		}

		$campaign_id = isset( $_POST['campaign_id'] ) ? intval( $_POST['campaign_id'] ) : 0;
		$name        = isset( $_POST['name'] ) ? sanitize_text_field( $_POST['name'] ) : '';
		$subject     = isset( $_POST['subject'] ) ? sanitize_text_field( $_POST['subject'] ) : '';
		$from_email  = isset( $_POST['from_email'] ) ? sanitize_email( $_POST['from_email'] ) : '';
		$lists       = isset( $_POST['lists'] ) ? array_map( 'intval', $_POST['lists'] ) : array();
		$template_id = isset( $_POST['template_id'] ) ? intval( $_POST['template_id'] ) : 0;
		$tags        = isset( $_POST['tags'] ) ? array_map( 'sanitize_text_field', $_POST['tags'] ) : array();
		$send_at     = isset( $_POST['send_at'] ) ? sanitize_text_field( $_POST['send_at'] ) : null;
		$content_type = isset( $_POST['content_type'] ) ? sanitize_text_field( $_POST['content_type'] ) : 'richtext';
		
		// Body content - preserve HTML
		$body = isset( $_POST['body'] ) ? wp_kses_post( $_POST['body'] ) : '';
		// If content type is HTML, we might want to allow more tags or raw HTML
		if ( 'html' === $content_type && isset( $_POST['body'] ) ) {
			$body = $_POST['body']; // Allow raw HTML for templates
		}

		// Validation
		if ( empty( $name ) || empty( $subject ) ) {
			wp_send_json_error( array( 'message' => __( 'Name and Subject are required.', 'hashconnect' ) ) );
		}

		// Prepare data
		$data = array(
			'name'         => $name,
			'subject'      => $subject,
			'lists'        => $lists,
			'from_email'   => $from_email,
			'type'         => 'regular',
			'content_type' => $content_type,
			'body'         => $body,
			'tags'         => $tags,
		);

		if ( $template_id > 0 ) {
			$data['template_id'] = $template_id;
		}
		
		if ( ! empty( $send_at ) ) {
			// Convert local time to UTC or format as required by Listmonk
			// Listmonk expects ISO 8601
			$data['send_at'] = date( 'c', strtotime( $send_at ) );
		} else {
			$data['send_at'] = null;
		}

		// Handle attributes JSON
		if ( isset( $_POST['attributes'] ) ) {
			$attribs = json_decode( str_replace( '\\', '', $_POST['attributes'] ), true );
			if ( json_last_error() === JSON_ERROR_NONE ) {
				$data['attribs'] = $attribs;
			}
		}

		if ( $campaign_id > 0 ) {
			// Update
			$response = $this->api->update_campaign( $campaign_id, $data );
			$message = __( 'Campaign updated successfully.', 'hashconnect' );
		} else {
			// Create
			$response = $this->api->create_campaign( $data );
			$message = __( 'Campaign created successfully.', 'hashconnect' );
		}

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
		}

		wp_send_json_success( array(
			'message'  => $message,
			'campaign' => $response['data'],
		) );
	}

	/**
	 * AJAX: Get Campaign Details
	 */
	public function ajax_get_campaign() {
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'hashconnect' ) ) );
		}

		$campaign_id = isset( $_POST['campaign_id'] ) ? intval( $_POST['campaign_id'] ) : 0;

		if ( ! $campaign_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid campaign ID.', 'hashconnect' ) ) );
		}

		$response = $this->api->get_campaign( $campaign_id );

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
		}

		wp_send_json_success( array( 'campaign' => $response['data'] ) );
	}

	/**
	 * AJAX: Delete Campaign
	 */
	public function ajax_delete_campaign() {
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'hashconnect' ) ) );
		}

		$campaign_id = isset( $_POST['campaign_id'] ) ? intval( $_POST['campaign_id'] ) : 0;

		if ( ! $campaign_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid campaign ID.', 'hashconnect' ) ) );
		}

		$response = $this->api->delete_campaign( $campaign_id );

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
		}

		wp_send_json_success( array( 'message' => __( 'Campaign deleted successfully.', 'hashconnect' ) ) );
	}

	/**
	 * AJAX: Change Campaign Status
	 */
	public function ajax_change_campaign_status() {
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'hashconnect' ) ) );
		}

		$campaign_id = isset( $_POST['campaign_id'] ) ? intval( $_POST['campaign_id'] ) : 0;
		$status      = isset( $_POST['status'] ) ? sanitize_text_field( $_POST['status'] ) : '';

		if ( ! $campaign_id || empty( $status ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid parameters.', 'hashconnect' ) ) );
		}

		$response = $this->api->update_campaign_status( $campaign_id, $status );

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
		}

		wp_send_json_success( array(
			'message'  => __( 'Campaign status updated.', 'hashconnect' ),
			'campaign' => $response['data'],
		) );
	}

	/**
	 * AJAX: Send Test Email
	 */
	public function ajax_send_test_email() {
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'hashconnect' ) ) );
		}

		$campaign_id = isset( $_POST['campaign_id'] ) ? intval( $_POST['campaign_id'] ) : 0;
		$emails      = isset( $_POST['emails'] ) ? sanitize_text_field( $_POST['emails'] ) : '';

		if ( ! $campaign_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid campaign ID.', 'hashconnect' ) ) );
		}

		// Convert comma-separated emails to array
		$subscribers = array_map( 'trim', explode( ',', $emails ) );
		$subscribers = array_filter( $subscribers, 'is_email' );

		if ( empty( $subscribers ) ) {
			wp_send_json_error( array( 'message' => __( 'No valid email addresses provided.', 'hashconnect' ) ) );
		}

		// Note: send_test_campaign expects an array of email strings
		$response = $this->api->send_test_campaign( $campaign_id, $subscribers );

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
		}

		wp_send_json_success( array( 'message' => __( 'Test email sent successfully.', 'hashconnect' ) ) );
	}
}
