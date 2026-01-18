<?php
/**
 * Lists Page Template
 *
 * @package WP_Listmonk_Bridge
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$api = HC_Listmonk_API::instance();
$lists = $api->get_lists();
?>

<div class="wrap wplm-admin-page">
	<h1><?php esc_html_e( 'Mailing Lists', 'hashconnect' ); ?></h1>

	<?php if ( is_wp_error( $lists ) ) : ?>
		<div class="notice notice-error">
			<p><?php echo esc_html( $lists->get_error_message() ); ?></p>
		</div>
	<?php elseif ( empty( $lists ) ) : ?>
		<p><?php esc_html_e( 'No lists found. Create lists in your Listmonk admin.', 'hashconnect' ); ?></p>
	<?php else : ?>
		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Name', 'hashconnect' ); ?></th>
					<th><?php esc_html_e( 'Type', 'hashconnect' ); ?></th>
					<th><?php esc_html_e( 'Opt-in', 'hashconnect' ); ?></th>
					<th><?php esc_html_e( 'Subscriber Count', 'hashconnect' ); ?></th>
					<th><?php esc_html_e( 'Status', 'hashconnect' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $lists as $list ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $list['name'] ); ?></strong></td>
						<td><?php echo esc_html( ucfirst( $list['type'] ) ); ?></td>
						<td><?php echo esc_html( ucfirst( $list['optin'] ) ); ?></td>
						<td><?php echo esc_html( number_format_i18n( isset( $list['subscriber_count'] ) ? $list['subscriber_count'] : 0 ) ); ?></td>
						<td>
							<?php if ( 'public' === $list['type'] ) : ?>
								<span class="wplm-status-badge wplm-status-success"><?php esc_html_e( 'Public', 'hashconnect' ); ?></span>
							<?php else : ?>
								<span class="wplm-status-badge wplm-status-warning"><?php esc_html_e( 'Private', 'hashconnect' ); ?></span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<p class="description">
		<?php
		printf(
			/* translators: %s: Listmonk admin URL */
			__( 'To create or edit lists, go to your <a href="%s" target="_blank">Listmonk admin panel</a>.', 'hashconnect' ),
			esc_url( WPLM()->get_option( 'api_url' ) )
		);
		?>
	</p>
</div>
