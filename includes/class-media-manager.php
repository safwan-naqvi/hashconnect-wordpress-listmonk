<?php
/**
 * Media Manager
 *
 * Handles media upload and management in Listmonk.
 *
 * @package WP_Listmonk_Bridge
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Media Manager Class
 */
class HC_Media_Manager {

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
		add_action( 'wp_ajax_HC_get_media', array( $this, 'ajax_get_media' ) );
		add_action( 'wp_ajax_HC_upload_media', array( $this, 'ajax_upload_media' ) );
		add_action( 'wp_ajax_HC_delete_media', array( $this, 'ajax_delete_media' ) );
	}

	/**
	 * Get all media items
	 *
	 * @return array|WP_Error Media items or error.
	 */
	public function get_media() {
		return $this->api->get_media();
	}

	/**
	 * Get single media item
	 *
	 * @param int $media_id Media ID.
	 * @return array|WP_Error Media data or error.
	 */
	public function get_media_item( $media_id ) {
		return $this->api->get_media_item( $media_id );
	}

	/**
	 * Upload media from WordPress media library
	 *
	 * @param int $attachment_id WordPress attachment ID.
	 * @return array|WP_Error Response or error.
	 */
	public function upload_from_wp( $attachment_id ) {
		$file_path = get_attached_file( $attachment_id );
		
		if ( ! $file_path || ! file_exists( $file_path ) ) {
			return new WP_Error( 'HC_file_not_found', __( 'Attachment file not found', 'hashconnect' ) );
		}

		$filename = basename( $file_path );
		
		return $this->api->upload_media( $file_path, $filename );
	}

	/**
	 * Upload media from file path
	 *
	 * @param string $file_path Full path to file.
	 * @param string $filename  Optional custom filename.
	 * @return array|WP_Error Response or error.
	 */
	public function upload( $file_path, $filename = '' ) {
		return $this->api->upload_media( $file_path, $filename );
	}

	/**
	 * Delete media
	 *
	 * @param int $media_id Media ID.
	 * @return array|WP_Error Response or error.
	 */
	public function delete( $media_id ) {
		return $this->api->delete_media( $media_id );
	}

	// =====================================================
	// AJAX HANDLERS
	// =====================================================

	/**
	 * AJAX: Get media items
	 */
	public function ajax_get_media() {
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'hashconnect' ) ) );
		}

		$media = $this->get_media();

		if ( is_wp_error( $media ) ) {
			wp_send_json_error( array( 'message' => $media->get_error_message() ) );
		}

		wp_send_json_success( $media );
	}

	/**
	 * AJAX: Upload media from WordPress
	 */
	public function ajax_upload_media() {
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'hashconnect' ) ) );
		}

		// Check if file was uploaded
		if ( empty( $_FILES['file'] ) ) {
			wp_send_json_error( array( 'message' => __( 'No file uploaded', 'hashconnect' ) ) );
		}

		// Handle file upload
		$file = $_FILES['file'];
		
		// Validate file type
		$allowed_types = array( 'image/jpeg', 'image/png', 'image/gif', 'image/webp' );
		if ( ! in_array( $file['type'], $allowed_types, true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid file type. Only images are allowed.', 'hashconnect' ) ) );
		}

		// Upload to Listmonk
		$response = $this->upload( $file['tmp_name'], $file['name'] );

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'message' => __( 'Media uploaded successfully', 'hashconnect' ),
				'data'    => $response,
			)
		);
	}

	/**
	 * AJAX: Delete media
	 */
	public function ajax_delete_media() {
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'hashconnect' ) ) );
		}

		$media_id = isset( $_POST['media_id'] ) ? intval( $_POST['media_id'] ) : 0;

		if ( empty( $media_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid media ID', 'hashconnect' ) ) );
		}

		$response = $this->delete( $media_id );

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
		}

		wp_send_json_success( array( 'message' => __( 'Media deleted successfully', 'hashconnect' ) ) );
	}
}
