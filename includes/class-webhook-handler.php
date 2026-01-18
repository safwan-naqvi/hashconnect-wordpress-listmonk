<?php
/**
 * Webhook Handler
 *
 * Receives and processes webhooks from Listmonk for real-time synchronization.
 *
 * @package WP_Listmonk_Bridge
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Webhook Handler Class
 */
class HC_Webhook_Handler {

	/**
	 * Webhook endpoint slug
	 *
	 * @var string
	 */
	private $endpoint = 'wplm-webhook';

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'add_rewrite_rule' ) );
		add_action( 'template_redirect', array( $this, 'handle_webhook' ) );
		add_filter( 'query_vars', array( $this, 'add_query_vars' ) );
	}

	/**
	 * Add custom rewrite rule for webhook endpoint
	 */
	public function add_rewrite_rule() {
		add_rewrite_rule(
			'^' . $this->endpoint . '/?$',
			'index.php?HC_webhook=1',
			'top'
		);
	}

	/**
	 * Add query variable
	 *
	 * @param array $vars Query vars.
	 * @return array Modified query vars.
	 */
	public function add_query_vars( $vars ) {
		$vars[] = 'HC_webhook';
		return $vars;
	}

	/**
	 * Handle incoming webhook
	 */
	public function handle_webhook() {
		if ( ! get_query_var( 'HC_webhook' ) ) {
			return;
		}

		// Get webhook payload
		$payload = file_get_contents( 'php://input' );
		$data    = json_decode( $payload, true );

		// Validate webhook secret (optional but recommended)
		$webhook_secret = WPLM()->get_option( 'webhook_secret' );
		if ( ! empty( $webhook_secret ) ) {
			$received_secret = isset( $_SERVER['HTTP_X_LISTMONK_SIGNATURE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_LISTMONK_SIGNATURE'] ) ) : '';
			if ( $received_secret !== $webhook_secret ) {
				WPLM()->log( 'Webhook authentication failed', 'error' );
				status_header( 401 );
				exit;
			}
		}

		if ( ! $data || ! isset( $data['type'] ) ) {
			WPLM()->log( 'Invalid webhook payload', 'error' );
			status_header( 400 );
			exit;
		}

		// Process webhook based on type
		$result = $this->process_webhook( $data );

		if ( is_wp_error( $result ) ) {
			WPLM()->log( 'Webhook processing error: ' . $result->get_error_message(), 'error' );
			status_header( 500 );
			echo wp_json_encode( array( 'error' => $result->get_error_message() ) );
		} else {
			WPLM()->log( "Webhook processed successfully: {$data['type']}" );
			status_header( 200 );
			echo wp_json_encode( array( 'success' => true ) );
		}

		exit;
	}

	/**
	 * Process webhook event
	 *
	 * @param array $data Webhook data.
	 * @return bool|WP_Error True on success, error object on failure.
	 */
	private function process_webhook( $data ) {
		$type = $data['type'];

		WPLM()->log( "Processing webhook: {$type}" );

		switch ( $type ) {
			case 'subscriber.created':
				return $this->handle_subscriber_created( $data );

			case 'subscriber.updated':
				return $this->handle_subscriber_updated( $data );

			case 'subscriber.deleted':
				return $this->handle_subscriber_deleted( $data );

			case 'subscription.confirmed':
				return $this->handle_subscription_confirmed( $data );

			case 'subscription.unsubscribed':
				return $this->handle_subscription_unsubscribed( $data );

			case 'campaign.sent':
				return $this->handle_campaign_sent( $data );

			default:
				WPLM()->log( "Unknown webhook type: {$type}", 'warning' );
				return true; // Return success for unknown types to avoid errors
		}
	}

	/**
	 * Handle subscriber created event
	 *
	 * @param array $data Event data.
	 * @return bool True on success.
	 */
	private function handle_subscriber_created( $data ) {
		if ( ! isset( $data['subscriber'] ) ) {
			return false;
		}

		$subscriber = $data['subscriber'];

		// Try to find matching WordPress user
		$user = get_user_by( 'email', $subscriber['email'] );

		if ( $user ) {
			// Update user meta with Listmonk subscriber ID
			update_user_meta( $user->ID, 'HC_subscriber_id', $subscriber['id'] );
			update_user_meta( $user->ID, 'HC_synced_at', current_time( 'mysql' ) );
		}

		do_action( 'HC_subscriber_created', $subscriber, $user );

		return true;
	}

	/**
	 * Handle subscriber updated event
	 *
	 * @param array $data Event data.
	 * @return bool True on success.
	 */
	private function handle_subscriber_updated( $data ) {
		if ( ! isset( $data['subscriber'] ) ) {
			return false;
		}

		$subscriber = $data['subscriber'];

		// Update WordPress user if exists
		$user = get_user_by( 'email', $subscriber['email'] );

		if ( $user ) {
			update_user_meta( $user->ID, 'HC_synced_at', current_time( 'mysql' ) );
		}

		do_action( 'HC_subscriber_updated', $subscriber, $user );

		return true;
	}

	/**
	 * Handle subscriber deleted event
	 *
	 * @param array $data Event data.
	 * @return bool True on success.
	 */
	private function handle_subscriber_deleted( $data ) {
		if ( ! isset( $data['subscriber'] ) ) {
			return false;
		}

		$subscriber = $data['subscriber'];

		// Find and update WordPress user meta
		$user = get_user_by( 'email', $subscriber['email'] );

		if ( $user ) {
			delete_user_meta( $user->ID, 'HC_subscriber_id' );
			update_user_meta( $user->ID, 'HC_deleted_at', current_time( 'mysql' ) );
		}

		do_action( 'HC_subscriber_deleted', $subscriber, $user );

		return true;
	}

	/**
	 * Handle subscription confirmed event
	 *
	 * @param array $data Event data.
	 * @return bool True on success.
	 */
	private function handle_subscription_confirmed( $data ) {
		if ( ! isset( $data['subscriber'] ) || ! isset( $data['list_id'] ) ) {
			return false;
		}

		$subscriber = $data['subscriber'];
		$list_id    = $data['list_id'];

		do_action( 'HC_subscription_confirmed', $subscriber, $list_id );

		return true;
	}

	/**
	 * Handle subscription unsubscribed event
	 *
	 * @param array $data Event data.
	 * @return bool True on success.
	 */
	private function handle_subscription_unsubscribed( $data ) {
		if ( ! isset( $data['subscriber'] ) || ! isset( $data['list_id'] ) ) {
			return false;
		}

		$subscriber = $data['subscriber'];
		$list_id    = $data['list_id'];

		do_action( 'HC_subscription_unsubscribed', $subscriber, $list_id );

		return true;
	}

	/**
	 * Handle campaign sent event
	 *
	 * @param array $data Event data.
	 * @return bool True on success.
	 */
	private function handle_campaign_sent( $data ) {
		if ( ! isset( $data['campaign'] ) ) {
			return false;
		}

		$campaign = $data['campaign'];

		// Clear campaign cache
		HC_Listmonk_API::instance()->clear_cache( 'campaigns' );

		do_action( 'HC_campaign_sent', $campaign );

		return true;
	}

	/**
	 * Get webhook URL
	 *
	 * @return string Webhook URL.
	 */
	public static function get_webhook_url() {
		return home_url( 'wplm-webhook' );
	}
}
