<?php
/**
 * Subscriber Manager
 *
 * Handles subscriber synchronization between WordPress and Listmonk.
 *
 * @package WP_Listmonk_Bridge
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Subscriber Manager Class
 */
class HC_Subscriber_Manager {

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
		// Auto-sync on user registration
		if ( WPLM()->get_option( 'auto_sync_on_register', true ) ) {
			add_action( 'user_register', array( $this, 'sync_user_on_register' ), 10, 1 );
		}

		// Auto-sync on profile update
		if ( WPLM()->get_option( 'auto_sync_on_update', true ) ) {
			add_action( 'profile_update', array( $this, 'sync_user_on_update' ), 10, 2 );
		}

		// Bulk sync action
		add_action( 'HC_sync_subscribers', array( $this, 'bulk_sync_users' ) );

		// AJAX handlers
		add_action( 'wp_ajax_HC_update_subscriber_lists', array( $this, 'ajax_update_subscriber_lists' ) );
		add_action( 'wp_ajax_HC_sync_single_user', array( $this, 'ajax_sync_single_user' ) );
		add_action( 'wp_ajax_HC_bulk_sync', array( $this, 'ajax_bulk_sync' ) );
		
		// Subscriber CRUD AJAX handlers
		add_action( 'wp_ajax_HC_get_subscriber', array( $this, 'ajax_get_subscriber' ) );
		add_action( 'wp_ajax_HC_update_subscriber', array( $this, 'ajax_update_subscriber' ) );
		add_action( 'wp_ajax_HC_delete_subscriber', array( $this, 'ajax_delete_subscriber' ) );
	}

	/**
	 * Sync user on registration
	 *
	 * @param int $user_id User ID.
	 */
	public function sync_user_on_register( $user_id ) {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return;
		}

		WPLM()->log( "Auto-syncing new user: {$user->user_email}" );

		// Get default list ID
		$default_list = WPLM()->get_option( 'default_list_id' );
		if ( empty( $default_list ) ) {
			WPLM()->log( 'No default list configured, skipping auto-sync', 'warning' );
			return;
		}

		// Create subscriber
		$this->create_or_update_subscriber( $user_id, array( (int) $default_list ) );
	}

	/**
	 * Sync user on profile update
	 *
	 * @param int      $user_id       User ID.
	 * @param WP_User  $old_user_data Old user data object.
	 */
	public function sync_user_on_update( $user_id, $old_user_data ) {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return;
		}

		// Check if email changed
		if ( $user->user_email !== $old_user_data->user_email ) {
			WPLM()->log( "User email changed: {$old_user_data->user_email} -> {$user->user_email}" );
			// Update subscriber email in Listmonk
			$this->update_subscriber_email( $user_id, $old_user_data->user_email, $user->user_email );
		}

		// Update subscriber name
		$subscriber_id = get_user_meta( $user_id, 'HC_subscriber_id', true );
		if ( $subscriber_id ) {
			$this->update_subscriber_name( $subscriber_id, $user );
		}
	}

	/**
	 * Create or update subscriber in Listmonk
	 *
	 * @param int   $user_id  User ID.
	 * @param array $list_ids List IDs to subscribe to.
	 * @return array|WP_Error Response or error.
	 */
	public function create_or_update_subscriber( $user_id, $list_ids = array() ) {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return new WP_Error( 'HC_invalid_user', __( 'Invalid user ID', 'hashconnect' ) );
		}

		// Check if subscriber already exists
		$existing = $this->api->get_subscriber_by_email( $user->user_email );

		// Prepare subscriber data
		$name = trim( $user->first_name . ' ' . $user->last_name );
		if ( empty( $name ) ) {
			$name = $user->display_name;
		}

		$subscriber_data = array(
			'email'  => $user->user_email,
			'name'   => $name,
			'status' => WPLM()->get_option( 'default_subscriber_status', 'confirmed' ),
			'lists'  => array(),
			'attribs' => array(
				'wp_user_id' => $user_id,
				'wp_role'    => implode( ',', $user->roles ),
			),
		);

		// Add lists
		if ( ! empty( $list_ids ) ) {
			foreach ( $list_ids as $list_id ) {
				$subscriber_data['lists'][] = (int) $list_id;
			}
		}

		// Handle double opt-in
		if ( WPLM()->get_option( 'enable_double_optin', false ) ) {
			$subscriber_data['preconfirm_subscriptions'] = false;
		} else {
			$subscriber_data['preconfirm_subscriptions'] = true;
		}

		if ( is_wp_error( $existing ) ) {
			// Create new subscriber
			WPLM()->log( "Creating new subscriber: {$user->user_email}" );
			$response = $this->api->create_subscriber( $subscriber_data );

			if ( ! is_wp_error( $response ) && isset( $response['data']['id'] ) ) {
				// Store subscriber ID in user meta
				update_user_meta( $user_id, 'HC_subscriber_id', $response['data']['id'] );
				update_user_meta( $user_id, 'HC_synced_at', current_time( 'mysql' ) );
				if ( isset( $response['data']['status'] ) ) {
					update_user_meta( $user_id, 'HC_status', $response['data']['status'] );
				}
				WPLM()->log( "Subscriber created with ID: {$response['data']['id']}" );
			}

			return $response;
		} else {
			// Update existing subscriber
			$subscriber_id = $existing['id'];
			WPLM()->log( "Updating existing subscriber: {$user->user_email} (ID: {$subscriber_id})" );

			// Update subscriber details
			$update_data = array(
				'name'    => $name,
				'attribs' => $subscriber_data['attribs'],
			);

			$response = $this->api->update_subscriber( $subscriber_id, $update_data );

			// Update lists if provided
			if ( ! empty( $list_ids ) ) {
				$this->api->update_subscriber_lists( $subscriber_id, $list_ids );
			}

			// Store subscriber ID in user meta
			update_user_meta( $user_id, 'HC_subscriber_id', $subscriber_id );
			update_user_meta( $user_id, 'HC_synced_at', current_time( 'mysql' ) );
			if ( ! is_wp_error( $response ) && isset( $response['data']['status'] ) ) {
				update_user_meta( $user_id, 'HC_status', $response['data']['status'] );
			}

			return $response;
		}
	}

	/**
	 * Update subscriber email
	 *
	 * @param int    $user_id   User ID.
	 * @param string $old_email Old email address.
	 * @param string $new_email New email address.
	 * @return array|WP_Error Response or error.
	 */
	private function update_subscriber_email( $user_id, $old_email, $new_email ) {
		$subscriber = $this->api->get_subscriber_by_email( $old_email );

		if ( is_wp_error( $subscriber ) ) {
			return $subscriber;
		}

		return $this->api->update_subscriber(
			$subscriber['id'],
			array( 'email' => $new_email )
		);
	}

	/**
	 * Update subscriber name
	 *
	 * @param int     $subscriber_id Subscriber ID.
	 * @param WP_User $user          User object.
	 * @return array|WP_Error Response or error.
	 */
	private function update_subscriber_name( $subscriber_id, $user ) {
		$name = trim( $user->first_name . ' ' . $user->last_name );
		if ( empty( $name ) ) {
			$name = $user->display_name;
		}

		return $this->api->update_subscriber(
			$subscriber_id,
			array( 'name' => $name )
		);
	}

	/**
	 * Bulk sync all WordPress users
	 *
	 * @param int $batch_size Number of users per batch.
	 * @return array Sync results.
	 */
	public function bulk_sync_users( $batch_size = 50 ) {
		WPLM()->log( 'Starting bulk user sync' );

		$users = get_users(
			array(
				'number' => $batch_size,
				'fields' => 'ID',
			)
		);

		$results = array(
			'success' => 0,
			'failed'  => 0,
			'skipped' => 0,
		);

		$default_list = WPLM()->get_option( 'default_list_id' );
		$list_ids     = ! empty( $default_list ) ? array( (int) $default_list ) : array();

		foreach ( $users as $user_id ) {
			$response = $this->create_or_update_subscriber( $user_id, $list_ids );

			if ( is_wp_error( $response ) ) {
				$results['failed']++;
				WPLM()->log( "Failed to sync user {$user_id}: " . $response->get_error_message(), 'error' );
			} else {
				$results['success']++;
			}
		}

		WPLM()->log( "Bulk sync completed. Success: {$results['success']}, Failed: {$results['failed']}" );

		return $results;
	}

	/**
	 * Get subscriber status for a user
	 *
	 * @param int $user_id User ID.
	 * @return array|WP_Error Subscriber data or error.
	 */
	public function get_user_subscriber_status( $user_id ) {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return new WP_Error( 'HC_invalid_user', __( 'Invalid user ID', 'hashconnect' ) );
		}

		// Try to get from cache first
		$subscriber_id = get_user_meta( $user_id, 'HC_subscriber_id', true );

		if ( $subscriber_id ) {
			return $this->api->get_subscriber( $subscriber_id );
		}

		// Fallback: search by email
		return $this->api->get_subscriber_by_email( $user->user_email );
	}

	// =====================================================
	// AJAX HANDLERS
	// =====================================================

	/**
	 * AJAX: Update subscriber lists
	 */
	public function ajax_update_subscriber_lists() {
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'hashconnect' ) ) );
		}

		$user_id  = isset( $_POST['user_id'] ) ? intval( $_POST['user_id'] ) : 0;
		$list_ids = isset( $_POST['list_ids'] ) ? array_map( 'intval', $_POST['list_ids'] ) : array();

		if ( empty( $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid user ID', 'hashconnect' ) ) );
		}

		// Get subscriber ID
		$subscriber_id = get_user_meta( $user_id, 'HC_subscriber_id', true );

		if ( empty( $subscriber_id ) ) {
			// Create subscriber first
			$response = $this->create_or_update_subscriber( $user_id, $list_ids );
		} else {
			// Update lists
			$response = $this->api->update_subscriber_lists( $subscriber_id, $list_ids );
		}

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'message' => __( 'Subscriber lists updated successfully', 'hashconnect' ),
				'data'    => $response,
			)
		);
	}

	/**
	 * AJAX: Sync single user
	 */
	public function ajax_sync_single_user() {
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'hashconnect' ) ) );
		}

		$user_id = isset( $_POST['user_id'] ) ? intval( $_POST['user_id'] ) : 0;

		if ( empty( $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid user ID', 'hashconnect' ) ) );
		}

		$default_list = WPLM()->get_option( 'default_list_id' );
		$list_ids     = ! empty( $default_list ) ? array( (int) $default_list ) : array();

		$response = $this->create_or_update_subscriber( $user_id, $list_ids );

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'message' => __( 'User synced successfully', 'hashconnect' ),
				'data'    => $response,
			)
		);
	}

	/**
	 * AJAX: Bulk sync all users
	 */
	public function ajax_bulk_sync() {
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'hashconnect' ) ) );
		}

		$results = $this->bulk_sync_users();

		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: 1: Success count, 2: Failed count */
					__( 'Sync completed. Success: %1$d, Failed: %2$d', 'hashconnect' ),
					$results['success'],
					$results['failed']
				),
				'results' => $results,
			)
		);
	}

	/**
	 * AJAX: Get subscriber details
	 */
	public function ajax_get_subscriber() {
		// Verify nonce
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		// Check permissions
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'hashconnect' ) ) );
		}

		$subscriber_id = isset( $_POST['subscriber_id'] ) ? intval( $_POST['subscriber_id'] ) : 0;

		if ( ! $subscriber_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid subscriber ID.', 'hashconnect' ) ) );
		}

		$api = HC_Listmonk_API::instance();
		$subscriber = $api->get_subscriber( $subscriber_id );

		if ( is_wp_error( $subscriber ) ) {
			wp_send_json_error( array( 'message' => $subscriber->get_error_message() ) );
		}

		wp_send_json_success( array( 'subscriber' => $subscriber ) );
	}

	/**
	 * AJAX: Update subscriber
	 */
	public function ajax_update_subscriber() {
		// Verify nonce
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		// Check permissions
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'hashconnect' ) ) );
		}

		$subscriber_id = isset( $_POST['subscriber_id'] ) ? intval( $_POST['subscriber_id'] ) : 0;
		$name = isset( $_POST['name'] ) ? sanitize_text_field( $_POST['name'] ) : '';
		$email = isset( $_POST['email'] ) ? sanitize_email( $_POST['email'] ) : '';
		$status = isset( $_POST['status'] ) ? sanitize_text_field( $_POST['status'] ) : 'enabled';
		$lists = isset( $_POST['lists'] ) ? $_POST['lists'] : array();

		// Log what we received (for debugging)
		error_log( 'HC Update Subscriber - ID: ' . $subscriber_id );
		error_log( 'HC Update Subscriber - Lists received: ' . print_r( $lists, true ) );

		if ( ! $subscriber_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid subscriber ID.', 'hashconnect' ) ) );
		}

		if ( empty( $email ) || ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid email address.', 'hashconnect' ) ) );
		}

		$api = HC_Listmonk_API::instance();

		// Update subscriber info including lists (single call)
		$data = array(
			'email'  => $email,
			'name'   => $name,
			'status' => $status,
			'lists'  => array_map( 'intval', $lists ),
		);

		$result = $api->update_subscriber( $subscriber_id, $data );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( array(
			'message'    => __( 'Subscriber updated successfully.', 'hashconnect' ),
			'subscriber' => isset( $result['data'] ) ? $result['data'] : $result,
		) );
	}

	/**
	 * AJAX: Delete subscriber
	 */
	public function ajax_delete_subscriber() {
		// Verify nonce
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		// Check permissions
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'hashconnect' ) ) );
		}

		$subscriber_id = isset( $_POST['subscriber_id'] ) ? intval( $_POST['subscriber_id'] ) : 0;

		if ( ! $subscriber_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid subscriber ID.', 'hashconnect' ) ) );
		}

		$api = HC_Listmonk_API::instance();
		$result = $api->delete_subscriber( $subscriber_id );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( array( 'message' => __( 'Subscriber deleted successfully.', 'hashconnect' ) ) );
	}
}
