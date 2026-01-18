<?php
/**
 * Subscriber Sync Handler
 *
 * @package WP_Listmonk_Bridge
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Subscriber Sync Class
 */
class HC_Subscriber_Sync {

	/**
	 * Singleton instance
	 *
	 * @var HC_Subscriber_Sync
	 */
	private static $instance = null;

	/**
	 * Get singleton instance
	 *
	 * @return HC_Subscriber_Sync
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
		// Register AJAX handlers
		add_action( 'wp_ajax_HC_sync_user', array( $this, 'ajax_sync_user' ) );
		add_action( 'wp_ajax_HC_sync_all_users', array( $this, 'ajax_sync_all_users' ) );
	}

	/**
	 * Sync a single WordPress user to Listmonk
	 *
	 * @param int $user_id WordPress user ID.
	 * @return array|WP_Error Sync result.
	 */
	public function sync_user( $user_id ) {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return new WP_Error( 'invalid_user', __( 'Invalid user ID', 'hashconnect' ) );
		}

		$api = HC_Listmonk_API::instance();

		// Check if user already has a subscriber ID
		$subscriber_id = get_user_meta( $user_id, 'HC_subscriber_id', true );

		// Prepare subscriber data
		$subscriber_data = array(
			'email'  => $user->user_email,
			'name'   => $user->display_name,
			'status' => 'enabled',
		);

		// Get default list ID from settings
		$default_list_id = WPLM()->get_option( 'default_list_id' );
		if ( $default_list_id ) {
			$subscriber_data['lists'] = array( intval( $default_list_id ) );
		}

		if ( $subscriber_id ) {
			// Update existing subscriber
			$response = $api->update_subscriber( $subscriber_id, $subscriber_data );
		} else {
			// Create new subscriber
			$response = $api->create_subscriber( $subscriber_data );

			if ( ! is_wp_error( $response ) && isset( $response['id'] ) ) {
				// Store subscriber ID in user meta
				update_user_meta( $user_id, 'HC_subscriber_id', $response['id'] );
				$subscriber_id = $response['id'];
			}
		}

		// Update sync timestamp
		if ( ! is_wp_error( $response ) ) {
			update_user_meta( $user_id, 'HC_synced_at', current_time( 'mysql' ) );
		}

		return $response;
	}

	/**
	 * AJAX: Sync single user
	 */
	public function ajax_sync_user() {
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'hashconnect' ) ) );
		}

		$user_id = isset( $_POST['user_id'] ) ? intval( $_POST['user_id'] ) : 0;
		if ( ! $user_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid user ID', 'hashconnect' ) ) );
		}

		$result = $this->sync_user( $user_id );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( array( 'message' => __( 'User synced successfully!', 'hashconnect' ) ) );
	}

	/**
	 * AJAX: Sync all users
	 */
	public function ajax_sync_all_users() {
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'hashconnect' ) ) );
		}

		$offset = isset( $_POST['offset'] ) ? intval( $_POST['offset'] ) : 0;
		$batch_size = 20; // Process 20 users at a time

		$users = get_users( array(
			'number' => $batch_size,
			'offset' => $offset,
			'fields' => 'ID',
		) );

		$synced = 0;
		$errors = 0;

		foreach ( $users as $user_id ) {
			$result = $this->sync_user( $user_id );
			if ( is_wp_error( $result ) ) {
				$errors++;
			} else {
				$synced++;
			}
		}

		// Check if there are more users
		$total_users = count_users();
		$total = $total_users['total_users'];
		$has_more = ( $offset + $batch_size ) < $total;

		wp_send_json_success( array(
			'synced'   => $synced,
			'errors'   => $errors,
			'offset'   => $offset + $batch_size,
			'has_more' => $has_more,
			'progress' => min( 100, round( ( ( $offset + $batch_size ) / $total ) * 100 ) ),
		) );
	}
}
