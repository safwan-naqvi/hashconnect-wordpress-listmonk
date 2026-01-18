<?php
/**
 * Bounces Page Template
 *
 * @package WP_Listmonk_Bridge
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$api     = HC_Listmonk_API::instance();
$bounces = $api->get_bounces( array( 'per_page' => 50 ) );
?>

<div class="wrap wplm-admin-page wplm-bounces">
	<h1><?php esc_html_e( 'Bounce Management', 'hashconnect' ); ?></h1>

	<?php if ( ! WPLM()->is_configured() ) : ?>
		<div class="notice notice-warning">
			<p><?php esc_html_e( 'Please configure your Listmonk API credentials first.', 'hashconnect' ); ?></p>
		</div>
	<?php else : ?>

		<div class="wplm-bounces-actions">
			<button type="button" id="wplm-refresh-bounces" class="button">
				<?php esc_html_e( 'Refresh', 'hashconnect' ); ?>
			</button>
			<button type="button" id="wplm-delete-all-bounces" class="button button-link-delete">
				<?php esc_html_e( 'Delete All Bounces', 'hashconnect' ); ?>
			</button>
		</div>

		<?php if ( is_wp_error( $bounces ) ) : ?>
			<div class="notice notice-error">
				<p><?php echo esc_html( $bounces->get_error_message() ); ?></p>
			</div>
		<?php elseif ( empty( $bounces['results'] ) ) : ?>
			<div class="notice notice-info">
				<p><?php esc_html_e( 'No bounces recorded. Your email delivery is healthy!', 'hashconnect' ); ?></p>
			</div>
		<?php else : ?>
			<table class="wp-list-table widefat fixed striped wplm-bounces-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'ID', 'hashconnect' ); ?></th>
						<th><?php esc_html_e( 'Email', 'hashconnect' ); ?></th>
						<th><?php esc_html_e( 'Campaign', 'hashconnect' ); ?></th>
						<th><?php esc_html_e( 'Type', 'hashconnect' ); ?></th>
						<th><?php esc_html_e( 'Source', 'hashconnect' ); ?></th>
						<th><?php esc_html_e( 'Date', 'hashconnect' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'hashconnect' ); ?></th>
					</tr>
				</thead>
				<tbody id="wplm-bounces-list">
					<?php foreach ( $bounces['results'] as $bounce ) : ?>
						<tr data-bounce-id="<?php echo esc_attr( $bounce['id'] ); ?>">
							<td><?php echo esc_html( $bounce['id'] ); ?></td>
							<td>
								<?php echo esc_html( isset( $bounce['email'] ) ? $bounce['email'] : '-' ); ?>
								<?php if ( isset( $bounce['subscriber_id'] ) ) : ?>
									<br><small>Subscriber ID: <?php echo esc_html( $bounce['subscriber_id'] ); ?></small>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( isset( $bounce['campaign']['name'] ) ? $bounce['campaign']['name'] : '-' ); ?></td>
							<td>
								<span class="wplm-bounce-type wplm-bounce-<?php echo esc_attr( strtolower( $bounce['type'] ?? 'unknown' ) ); ?>">
									<?php echo esc_html( $bounce['type'] ?? 'Unknown' ); ?>
								</span>
							</td>
							<td><?php echo esc_html( $bounce['source'] ?? '-' ); ?></td>
							<td><?php echo esc_html( isset( $bounce['created_at'] ) ? date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $bounce['created_at'] ) ) : '-' ); ?></td>
							<td>
								<button type="button" class="button button-small wplm-delete-bounce" data-id="<?php echo esc_attr( $bounce['id'] ); ?>">
									<?php esc_html_e( 'Delete', 'hashconnect' ); ?>
								</button>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<?php if ( isset( $bounces['total'] ) && $bounces['total'] > 50 ) : ?>
				<p class="wplm-pagination-note">
					<?php
					printf(
						/* translators: 1: Number shown, 2: Total bounces */
						esc_html__( 'Showing 50 of %d bounces', 'hashconnect' ),
						$bounces['total']
					);
					?>
				</p>
			<?php endif; ?>
		<?php endif; ?>

	<?php endif; ?>
</div>

<style>
.wplm-bounces-actions {
	margin: 20px 0;
	display: flex;
	gap: 10px;
}
.wplm-bounce-type {
	display: inline-block;
	padding: 2px 8px;
	border-radius: 3px;
	font-size: 12px;
	font-weight: 500;
}
.wplm-bounce-hard {
	background: #ffebee;
	color: #c62828;
}
.wplm-bounce-soft {
	background: #fff3e0;
	color: #ef6c00;
}
.wplm-pagination-note {
	margin-top: 15px;
	color: #666;
	font-style: italic;
}
</style>

<script>
jQuery(document).ready(function($) {
	// Delete single bounce
	$('.wplm-delete-bounce').on('click', function() {
		var $button = $(this);
		var bounceId = $button.data('id');
		
		if (!confirm('<?php esc_html_e( 'Delete this bounce record?', 'hashconnect' ); ?>')) {
			return;
		}
		
		$button.prop('disabled', true);
		
		$.ajax({
			url: wplmAdmin.ajaxUrl,
			method: 'POST',
			data: {
				action: 'HC_delete_bounce',
				nonce: wplmAdmin.nonce,
				bounce_id: bounceId
			},
			success: function(response) {
				if (response.success) {
					$button.closest('tr').fadeOut(300, function() {
						$(this).remove();
					});
				} else {
					alert(response.data.message);
					$button.prop('disabled', false);
				}
			},
			error: function() {
				alert('<?php esc_html_e( 'An error occurred', 'hashconnect' ); ?>');
				$button.prop('disabled', false);
			}
		});
	});

	// Delete all bounces
	$('#wplm-delete-all-bounces').on('click', function() {
		if (!confirm('<?php esc_html_e( 'Are you sure you want to delete ALL bounce records? This cannot be undone.', 'hashconnect' ); ?>')) {
			return;
		}
		
		var $button = $(this);
		$button.prop('disabled', true).text('<?php esc_html_e( 'Deleting...', 'hashconnect' ); ?>');
		
		$.ajax({
			url: wplmAdmin.ajaxUrl,
			method: 'POST',
			data: {
				action: 'HC_delete_all_bounces',
				nonce: wplmAdmin.nonce
			},
			success: function(response) {
				if (response.success) {
					location.reload();
				} else {
					alert(response.data.message);
					$button.prop('disabled', false).text('<?php esc_html_e( 'Delete All Bounces', 'hashconnect' ); ?>');
				}
			},
			error: function() {
				alert('<?php esc_html_e( 'An error occurred', 'hashconnect' ); ?>');
				$button.prop('disabled', false).text('<?php esc_html_e( 'Delete All Bounces', 'hashconnect' ); ?>');
			}
		});
	});

	// Refresh
	$('#wplm-refresh-bounces').on('click', function() {
		location.reload();
	});
});
</script>
