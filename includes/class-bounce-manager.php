<?php
/**
 * Bounce Manager
 *
 * Handles bounce management and cleanup operations.
 *
 * @package WP_Listmonk_Bridge
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bounce Manager Class
 */
class HC_Bounce_Manager {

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
		add_action( 'wp_ajax_HC_get_bounces', array( $this, 'ajax_get_bounces' ) );
		add_action( 'wp_ajax_HC_delete_bounce', array( $this, 'ajax_delete_bounce' ) );
		add_action( 'wp_ajax_HC_delete_all_bounces', array( $this, 'ajax_delete_all_bounces' ) );
		add_action( 'wp_ajax_HC_delete_subscriber_bounces', array( $this, 'ajax_delete_subscriber_bounces' ) );
	}

	/**
	 * Get bounces with pagination
	 *
	 * @param array $args Query arguments.
	 * @return array|WP_Error Bounces data or error.
	 */
	public function get_bounces( $args = array() ) {
		return $this->api->get_bounces( $args );
	}

	/**
	 * Delete single bounce
	 *
	 * @param int $bounce_id Bounce ID.
	 * @return array|WP_Error Response or error.
	 */
	public function delete_bounce( $bounce_id ) {
		return $this->api->delete_bounce( $bounce_id );
	}

	/**
	 * Delete all bounces
	 *
	 * @return array|WP_Error Response or error.
	 */
	public function delete_all_bounces() {
		return $this->api->delete_all_bounces();
	}

	/**
	 * Get subscriber bounces
	 *
	 * @param int $subscriber_id Subscriber ID.
	 * @return array|WP_Error Bounces data or error.
	 */
	public function get_subscriber_bounces( $subscriber_id ) {
		return $this->api->get_subscriber_bounces( $subscriber_id );
	}

	/**
	 * Delete subscriber bounces
	 *
	 * @param int $subscriber_id Subscriber ID.
	 * @return array|WP_Error Response or error.
	 */
	public function delete_subscriber_bounces( $subscriber_id ) {
		return $this->api->delete_subscriber_bounces( $subscriber_id );
	}

	// =====================================================
	// AJAX HANDLERS
	// =====================================================

	/**
	 * AJAX: Get bounces
	 */
	public function ajax_get_bounces() {
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'hashconnect' ) ) );
		}

		$page     = isset( $_POST['page'] ) ? intval( $_POST['page'] ) : 1;
		$per_page = isset( $_POST['per_page'] ) ? intval( $_POST['per_page'] ) : 20;

		$bounces = $this->get_bounces(
			array(
				'page'     => $page,
				'per_page' => $per_page,
			)
		);

		if ( is_wp_error( $bounces ) ) {
			wp_send_json_error( array( 'message' => $bounces->get_error_message() ) );
		}

		wp_send_json_success( $bounces );
	}

	/**
	 * AJAX: Delete single bounce
	 */
	public function ajax_delete_bounce() {
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'hashconnect' ) ) );
		}

		$bounce_id = isset( $_POST['bounce_id'] ) ? intval( $_POST['bounce_id'] ) : 0;

		if ( empty( $bounce_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid bounce ID', 'hashconnect' ) ) );
		}

		$response = $this->delete_bounce( $bounce_id );

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
		}

		wp_send_json_success( array( 'message' => __( 'Bounce deleted successfully', 'hashconnect' ) ) );
	}

	/**
	 * AJAX: Delete all bounces
	 */
	public function ajax_delete_all_bounces() {
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'hashconnect' ) ) );
		}

		$response = $this->delete_all_bounces();

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
		}

		wp_send_json_success( array( 'message' => __( 'All bounces deleted successfully', 'hashconnect' ) ) );
	}

	/**
	 * AJAX: Delete subscriber bounces
	 */
	public function ajax_delete_subscriber_bounces() {
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'hashconnect' ) ) );
		}

		$subscriber_id = isset( $_POST['subscriber_id'] ) ? intval( $_POST['subscriber_id'] ) : 0;

		if ( empty( $subscriber_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid subscriber ID', 'hashconnect' ) ) );
		}

		$response = $this->delete_subscriber_bounces( $subscriber_id );

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
		}

		wp_send_json_success( array( 'message' => __( 'Subscriber bounces deleted successfully', 'hashconnect' ) ) );
	}
}
