<?php
/**
 * Frontend Subscription Form Template
 *
 * @package WP_Listmonk_Bridge
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Extract shortcode attributes
$list_id      = isset( $atts['list_id'] ) ? $atts['list_id'] : '';
$title        = isset( $atts['title'] ) ? $atts['title'] : '';
$description  = isset( $atts['description'] ) ? $atts['description'] : '';
$button_text  = isset( $atts['button_text'] ) ? $atts['button_text'] : __( 'Subscribe', 'hashconnect' );
$show_name    = isset( $atts['show_name'] ) && 'yes' === $atts['show_name'];
$redirect_url = isset( $atts['redirect_url'] ) ? $atts['redirect_url'] : '';
$class        = isset( $atts['class'] ) ? $atts['class'] : '';
?>

<div class="wplm-form-container <?php echo esc_attr( $class ); ?>">
	<?php if ( ! empty( $title ) ) : ?>
		<h3 class="wplm-form-title"><?php echo esc_html( $title ); ?></h3>
	<?php endif; ?>

	<?php if ( ! empty( $description ) ) : ?>
		<p class="wplm-form-description"><?php echo esc_html( $description ); ?></p>
	<?php endif; ?>

	<form class="wplm-subscription-form" data-list-id="<?php echo esc_attr( $list_id ); ?>" data-redirect="<?php echo esc_attr( $redirect_url ); ?>">
		<?php wp_nonce_field( 'HC_frontend_nonce', 'HC_nonce' ); ?>

		<?php if ( $show_name ) : ?>
			<div class="wplm-form-field">
				<label for="wplm-name-<?php echo esc_attr( $list_id ); ?>">
					<?php esc_html_e( 'Name', 'hashconnect' ); ?>
				</label>
				<input 
					type="text" 
					id="wplm-name-<?php echo esc_attr( $list_id ); ?>" 
					name="name" 
					placeholder="<?php esc_attr_e( 'Your Name', 'hashconnect' ); ?>"
					class="wplm-input"
				>
			</div>
		<?php endif; ?>

		<div class="wplm-form-field">
			<label for="wplm-email-<?php echo esc_attr( $list_id ); ?>">
				<?php esc_html_e( 'Email Address', 'hashconnect' ); ?> <span class="required">*</span>
			</label>
			<input 
				type="email" 
				id="wplm-email-<?php echo esc_attr( $list_id ); ?>" 
				name="email" 
				placeholder="<?php esc_attr_e( 'your@email.com', 'hashconnect' ); ?>"
				class="wplm-input"
				required
			>
		</div>

		<?php if ( WPLM()->get_option( 'enable_double_optin', false ) ) : ?>
			<p class="wplm-form-notice">
				<small><?php esc_html_e( 'You will receive a confirmation email.', 'hashconnect' ); ?></small>
			</p>
		<?php endif; ?>

		<div class="wplm-form-messages"></div>

		<button type="submit" class="wplm-submit-button">
			<span class="wplm-button-text"><?php echo esc_html( $button_text ); ?></span>
			<span class="wplm-button-loading" style="display:none;"><?php esc_html_e( 'Submitting...', 'hashconnect' ); ?></span>
		</button>
	</form>
</div>
