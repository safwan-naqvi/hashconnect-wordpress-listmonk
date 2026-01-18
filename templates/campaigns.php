<?php
/**
 * Campaigns Page Template
 *
 * @package WP_Listmonk_Bridge
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$api = HC_Listmonk_API::instance();
$campaigns = $api->get_campaigns();
?>

<div class="wrap wplm-admin-page">
	<h1>
		<?php esc_html_e( 'Campaigns', 'hashconnect' ); ?>
		<a href="<?php echo esc_url( WPLM()->get_option( 'api_url' ) . '/campaigns/new' ); ?>" target="_blank" class="page-title-action">
			<?php esc_html_e( 'Create in Listmonk', 'hashconnect' ); ?>
		</a>
	</h1>

	<p><?php esc_html_e( 'View and monitor your email campaigns.', 'hashconnect' ); ?></p>

	<?php if ( is_wp_error( $campaigns ) ) : ?>
		<div class="notice notice-error">
			<p><?php echo esc_html( $campaigns->get_error_message() ); ?></p>
		</div>
	<?php else : ?>

		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Name', 'hashconnect' ); ?></th>
					<th><?php esc_html_e( 'Subject', 'hashconnect' ); ?></th>
					<th><?php esc_html_e( 'Status', 'hashconnect' ); ?></th>
					<th><?php esc_html_e( 'Lists', 'hashconnect' ); ?></th>
					<th><?php esc_html_e( 'Sent', 'hashconnect' ); ?></th>
					<th><?php esc_html_e( 'Created', 'hashconnect' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'hashconnect' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php 
				$campaign_list = isset( $campaigns['results'] ) ? $campaigns['results'] : array();
				if ( empty( $campaign_list ) ) : 
				?>
					<tr>
						<td colspan="7" style="text-align:center;">
							<?php esc_html_e( 'No campaigns found.', 'hashconnect' ); ?>
						</td>
					</tr>
				<?php else : ?>
					<?php foreach ( $campaign_list as $campaign ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $campaign['name'] ); ?></strong></td>
							<td><?php echo esc_html( isset( $campaign['subject'] ) ? $campaign['subject'] : '-' ); ?></td>
							<td>
								<?php
								$status = isset( $campaign['status'] ) ? $campaign['status'] : 'draft';
								$badge_class = 'wplm-status-' . strtolower( $status );
								?>
								<span class="wplm-status-badge <?php echo esc_attr( $badge_class ); ?>">
									<?php echo esc_html( ucfirst( $status ) ); ?>
								</span>
							</td>
							<td><?php echo esc_html( isset( $campaign['lists'] ) ? count( $campaign['lists'] ) : 0 ); ?></td>
							<td><?php echo esc_html( isset( $campaign['sent'] ) ? number_format_i18n( $campaign['sent'] ) : '0' ); ?></td>
							<td><?php echo esc_html( isset( $campaign['created_at'] ) ? date_i18n( get_option( 'date_format' ), strtotime( $campaign['created_at'] ) ) : '-' ); ?></td>
							<td>
								<a href="<?php echo esc_url( WPLM()->get_option( 'api_url' ) . '/campaigns/' . $campaign['id'] ); ?>" target="_blank" class="button button-small">
									<?php esc_html_e( 'View in Listmonk', 'hashconnect' ); ?>
								</a>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>

	<?php endif; ?>
</div>
