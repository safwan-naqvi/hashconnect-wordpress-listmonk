<?php
/**
 * Shortcodes Handler
 *
 * Registers and handles shortcodes for frontend subscription forms.
 *
 * @package WP_Listmonk_Bridge
 */

// Exit if accessed directly
if ( ! defined ('ABSPATH' ) ) {
	exit;
}

/**
 * Shortcodes Class
 */
class HC_Shortcodes {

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

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
		add_action( 'wp_ajax_HC_subscribe', array( $this, 'ajax_subscribe' ) );
		add_action( 'wp_ajax_nopriv_HC_subscribe', array( $this, 'ajax_subscribe' ) );

		// Register shortcodes
		add_shortcode( 'listmonk_subscribe', array( $this, 'subscribe_form_shortcode' ) );
		add_shortcode( 'listmonk_unsubscribe', array( $this, 'unsubscribe_form_shortcode' ) );
	}

	/**
	 * Enqueue frontend assets
	 */
	public function enqueue_frontend_assets() {
		wp_enqueue_style(
			'wplm-frontend',
			HC_PLUGIN_URL . 'assets/css/listmonk-frontend.css',
			array(),
			HC_VERSION
		);

		wp_enqueue_script(
			'wplm-frontend',
			HC_PLUGIN_URL . 'assets/js/listmonk-frontend.js',
			array( 'jquery' ),
			HC_VERSION,
			true
		);

		wp_localize_script(
			'wplm-frontend',
			'wplmFrontend',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'HC_frontend_nonce' ),
				'i18n'    => array(
					'submitting'      => __( 'Submitting...', 'hashconnect' ),
					'success'         => __( 'Success! Please check your email.', 'hashconnect' ),
					'error'           => __( 'An error occurred. Please try again.', 'hashconnect' ),
					'invalidEmail'    => __( 'Please enter a valid email address.', 'hashconnect' ),
					'requiredFields'  => __( 'Please fill in all required fields.', 'hashconnect' ),
				),
			)
		);
	}

	/**
	 * Subscribe form shortcode
	 *
	 * Usage: [listmonk_subscribe list_id="1" title="Subscribe to our newsletter"]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string Form HTML.
	 */
	public function subscribe_form_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'list_id'       => '',
				'title'         => __( 'Subscribe to our newsletter', 'hashconnect' ),
				'description'   => '',
				'button_text'   => __( 'Subscribe', 'hashconnect' ),
				'show_name'     => 'yes',
				'redirect_url'  => '',
				'class'         => '',
			),
			$atts,
			'listmonk_subscribe'
		);

		// Get list ID from settings if not provided
		if ( empty( $atts['list_id'] ) ) {
			$atts['list_id'] = WPLM()->get_option( 'default_list_id', '' );
		}

		if ( empty( $atts['list_id'] ) ) {
			return '<p class="wplm-error">' . __( 'No list ID specified', 'hashconnect' ) . '</p>';
		}

		ob_start();
		include HC_PLUGIN_DIR . 'templates/frontend/subscription-form.php';
		return ob_get_clean();
	}

	/**
	 * Unsubscribe form shortcode
	 *
	 * Usage: [listmonk_unsubscribe]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string Form HTML.
	 */
	public function unsubscribe_form_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'title'       => __( 'Unsubscribe', 'hashconnect' ),
				'description' => __( 'Enter your email address to unsubscribe from all lists.', 'hashconnect' ),
				'button_text' => __( 'Unsubscribe', 'hashconnect' ),
			),
			$atts,
			'listmonk_unsubscribe'
		);

		ob_start();
		?>
		<div class="wplm-form-container wplm-unsubscribe-form">
			<h3><?php echo esc_html( $atts['title'] ); ?></h3>
			<?php if ( ! empty( $atts['description'] ) ) : ?>
				<p><?php echo esc_html( $atts['description'] ); ?></p>
			<?php endif; ?>
			
			<form class="wplm-form" data-action="unsubscribe">
				<?php wp_nonce_field( 'HC_frontend_nonce', 'HC_nonce' ); ?>
				
				<div class="wplm-form-field">
					<label for="wplm-unsubscribe-email"><?php esc_html_e( 'Email Address', 'hashconnect' ); ?> *</label>
					<input type="email" id="wplm-unsubscribe-email" name="email" required>
				</div>
				
				<div class="wplm-form-messages"></div>
				
				<button type="submit" class="wplm-submit-button">
					<?php echo esc_html( $atts['button_text'] ); ?>
				</button>
			</form>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * AJAX: Subscribe handler
	 */
	public function ajax_subscribe() {
		check_ajax_referer( 'HC_frontend_nonce', 'nonce' );

		// Sanitize input
		$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$list_id = isset( $_POST['list_id'] ) ? intval( $_POST['list_id'] ) : 0;

		// Validate
		if ( empty( $email ) || ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid email address', 'hashconnect' ) ) );
		}

		if ( empty( $list_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid list ID', 'hashconnect' ) ) );
		}

		// Check if subscriber exists
		$existing = $this->api->get_subscriber_by_email( $email );

		$double_optin = WPLM()->get_option( 'enable_double_optin', false );

		if ( is_wp_error( $existing ) ) {
			// Create new subscriber
			$subscriber_data = array(
				'email'                      => $email,
				'name'                       => $name,
				'status'                     => 'enabled',
				'lists'                      => array( $list_id ),
				'preconfirm_subscriptions'   => ! $double_optin,
			);

			$response = $this->api->create_subscriber( $subscriber_data );

			if ( is_wp_error( $response ) ) {
				wp_send_json_error( array( 'message' => $response->get_error_message() ) );
			}

			$message = $double_optin 
				? __( 'Success! Please check your email to confirm your subscription.', 'hashconnect' )
				: __( 'Successfully subscribed!', 'hashconnect' );

			wp_send_json_success( array( 'message' => $message ) );
		} else {
			// Update existing subscriber - add to list
			$subscriber_id = $existing['id'];
			
			// Get current lists
			$current_lists = array();
			if ( isset( $existing['lists'] ) ) {
				foreach ( $existing['lists'] as $list ) {
					$current_lists[] = $list['id'];
				}
			}

			// Add new list if not already subscribed
			if ( ! in_array( $list_id, $current_lists, true ) ) {
				$current_lists[] = $list_id;
				$this->api->update_subscriber_lists( $subscriber_id, $current_lists );
			}

			wp_send_json_success( array( 'message' => __( 'Successfully subscribed!', 'hashconnect' ) ) );
		}
	}
}
