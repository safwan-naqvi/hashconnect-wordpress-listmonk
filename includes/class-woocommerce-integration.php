<?php
/**
 * WooCommerce Integration
 *
 * Automatically subscribe WooCommerce customers to Listmonk lists.
 *
 * @package WP_Listmonk_Bridge
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce Integration Class
 */
class HC_WooCommerce_Integration {

	/**
	 * API instance
	 *
	 * @var HC_Listmonk_API
	 */
	private $api;

	/**
	 * Subscriber manager instance
	 *
	 * @var HC_Subscriber_Manager
	 */
	private $subscriber_manager;

	/**
	 * Constructor
	 */
	public function __construct() {
		// Only initialize if WooCommerce is active and integration is enabled
		if ( ! class_exists( 'WooCommerce' ) || ! WPLM()->get_option( 'woo_enable', false ) ) {
			return;
		}

		$this->api                = HC_Listmonk_API::instance();
		$this->subscriber_manager = new HC_Subscriber_Manager();

		$this->init_hooks();
	}

	/**
	 * Initialize hooks
	 */
	private function init_hooks() {
		// Add subscription checkbox to checkout
		add_action( 'woocommerce_after_checkout_billing_form', array( $this, 'add_checkout_subscription_field' ) );

		// Subscribe on order completion
		if ( WPLM()->get_option( 'woo_subscribe_on_checkout', true ) ) {
			add_action( 'woocommerce_checkout_order_processed', array( $this, 'subscribe_customer_on_checkout' ), 10, 3 );
		}

		// Subscribe on successful order (backup)
		add_action( 'woocommerce_payment_complete', array( $this, 'subscribe_customer_on_payment' ) );

		// Product-specific subscriptions (meta box)
		add_action( 'add_meta_boxes', array( $this, 'add_product_meta_box' ) );
		add_action( 'save_post_product', array( $this, 'save_product_meta_box' ) );
	}

	/**
	 * Add subscription checkbox to checkout
	 */
	public function add_checkout_subscription_field() {
		$checkbox_text = WPLM()->get_option( 
			'woo_checkout_text', 
			__( 'Subscribe to our newsletter for updates and exclusive offers', 'hashconnect' ) 
		);

		woocommerce_form_field(
			'HC_subscribe',
			array(
				'type'    => 'checkbox',
				'class'   => array( 'wplm-checkout-subscribe' ),
				'label'   => $checkbox_text,
				'default' => 1,
			)
		);
	}

	/**
	 * Subscribe customer on checkout
	 *
	 * @param int   $order_id Order ID.
	 * @param array $posted_data Posted checkout data.
	 * @param WC_Order $order Order object.
	 */
	public function subscribe_customer_on_checkout( $order_id, $posted_data, $order ) {
		// Check if subscription checkbox was checked
		$subscribe = isset( $posted_data['HC_subscribe'] ) && '1' === $posted_data['HC_subscribe'];

		if ( ! $subscribe ) {
			return;
		}

		$this->subscribe_customer( $order );
	}

	/**
	 * Subscribe customer on payment completion
	 *
	 * @param int $order_id Order ID.
	 */
	public function subscribe_customer_on_payment( $order_id ) {
		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			return;
		}

		// Check if already subscribed
		$already_subscribed = $order->get_meta( '_HC_subscribed' );
		if ( $already_subscribed ) {
			return;
		}

		$this->subscribe_customer( $order );
	}

	/**
	 * Subscribe customer to Listmonk
	 *
	 * @param WC_Order $order Order object.
	 */
	private function subscribe_customer( $order ) {
		$email      = $order->get_billing_email();
		$first_name = $order->get_billing_first_name();
		$last_name  = $order->get_billing_last_name();
		$name       = trim( $first_name . ' ' . $last_name );

		// Get list ID from settings
		$list_id = WPLM()->get_option( 'woo_list_id' );
		if ( empty( $list_id ) ) {
			WPLM()->log( 'WooCommerce: No list ID configured', 'warning' );
			return;
		}

		// Check for product-specific lists
		$product_lists = array();
		foreach ( $order->get_items() as $item ) {
			$product_id        = $item->get_product_id();
			$product_list_ids  = get_post_meta( $product_id, '_HC_list_ids', true );
			
			if ( ! empty( $product_list_ids ) && is_array( $product_list_ids ) ) {
				$product_lists = array_merge( $product_lists, $product_list_ids );
			}
		}

		// Combine default and product-specific lists
		$all_lists = array_unique( array_merge( array( (int) $list_id ), $product_lists ) );

		// Check if subscriber exists
		$existing = $this->api->get_subscriber_by_email( $email );

		if ( is_wp_error( $existing ) ) {
			// Create new subscriber
			$subscriber_data = array(
				'email'                      => $email,
				'name'                       => $name,
				'status'                     => 'enabled',
				'lists'                      => $all_lists,
				'preconfirm_subscriptions'   => true,
				'attribs'                    => array(
					'woo_customer'   => true,
					'woo_order_id'   => $order->get_id(),
					'woo_order_date' => $order->get_date_created()->date( 'Y-m-d H:i:s' ),
				),
			);

			$response = $this->api->create_subscriber( $subscriber_data );

			if ( is_wp_error( $response ) ) {
				WPLM()->log( 'WooCommerce: Failed to create subscriber - ' . $response->get_error_message(), 'error' );
				return;
			}

			WPLM()->log( "WooCommerce: Created subscriber for order #{$order->get_id()}" );
		} else {
			// Update existing subscriber - add to lists
			$subscriber_id = $existing['id'];
			
			$current_lists = array();
			if ( isset( $existing['lists'] ) ) {
				foreach ( $existing['lists'] as $list ) {
					$current_lists[] = $list['id'];
				}
			}

			$merged_lists = array_unique( array_merge( $current_lists, $all_lists ) );

			$this->api->update_subscriber_lists( $subscriber_id, $merged_lists );

			WPLM()->log( "WooCommerce: Updated subscriber for order #{$order->get_id()}" );
		}

		// Mark order as subscribed
		$order->update_meta_data( '_HC_subscribed', true );
		$order->update_meta_data( '_HC_subscribed_at', current_time( 'mysql' ) );
		$order->save();
	}

	/**
	 * Add product meta box for list assignment
	 */
	public function add_product_meta_box() {
		add_meta_box(
			'HC_product_lists',
			__( 'Listmonk Lists', 'hashconnect' ),
			array( $this, 'render_product_meta_box' ),
			'product',
			'side',
			'default'
		);
	}

	/**
	 * Render product meta box
	 *
	 * @param WP_Post $post Post object.
	 */
	public function render_product_meta_box( $post ) {
		wp_nonce_field( 'HC_product_meta', 'HC_product_meta_nonce' );

		$selected_lists = get_post_meta( $post->ID, '_HC_list_ids', true );
		if ( ! is_array( $selected_lists ) ) {
			$selected_lists = array();
		}

		// Get lists from Listmonk
		$lists = $this->api->get_lists();

		if ( is_wp_error( $lists ) || empty( $lists ) ) {
			echo '<p>' . esc_html__( 'No lists available.', 'hashconnect' ) . '</p>';
			return;
		}

		echo '<p>' . esc_html__( 'Subscribe customers who purchase this product to:', 'hashconnect' ) . '</p>';

		foreach ( $lists as $list ) {
			$checked = in_array( $list['id'], $selected_lists, true ) ? 'checked' : '';
			?>
			<label>
				<input type="checkbox" name="HC_list_ids[]" value="<?php echo esc_attr( $list['id'] ); ?>" <?php echo esc_attr( $checked ); ?>>
				<?php echo esc_html( $list['name'] ); ?>
			</label><br>
			<?php
		}
	}

	/**
	 * Save product meta box
	 *
	 * @param int $post_id Post ID.
	 */
	public function save_product_meta_box( $post_id ) {
		// Verify nonce
		if ( ! isset( $_POST['HC_product_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['HC_product_meta_nonce'] ) ), 'HC_product_meta' ) ) {
			return;
		}

		// Check autosave
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Check permissions
		if ( ! current_user_can( 'edit_product', $post_id ) ) {
			return;
		}

		// Save list IDs
		$list_ids = isset( $_POST['HC_list_ids'] ) ? array_map( 'intval', $_POST['HC_list_ids'] ) : array();
		update_post_meta( $post_id, '_HC_list_ids', $list_ids );
	}
}
