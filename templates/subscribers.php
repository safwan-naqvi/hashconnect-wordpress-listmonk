<?php
/**
 * Subscribers Page Template
 *
 * @package WP_Listmonk_Bridge
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$api = HC_Listmonk_API::instance();
?>

<div class="wrap wplm-admin-page">
	<h1><?php esc_html_e( 'Subscribers', 'hashconnect' ); ?></h1>

	<p><?php esc_html_e( 'Manage WordPress users and their Listmonk subscriptions.', 'hashconnect' ); ?></p>

	<div class="wplm-actions">
		<button type="button" id="wplm-sync-all" class="button button-primary">
			<?php esc_html_e( 'Sync All Users', 'hashconnect' ); ?>
		</button>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=hashconnect-import-export' ) ); ?>" class="button">
			<?php esc_html_e( 'Import/Export', 'hashconnect' ); ?>
		</a>
	</div>

	<table class="wp-list-table widefat fixed striped">
		<thead>
			<tr>
				<th><?php esc_html_e( 'User', 'hashconnect' ); ?></th>
				<th><?php esc_html_e( 'Email', 'hashconnect' ); ?></th>
				<th><?php esc_html_e( 'Lists', 'hashconnect' ); ?></th>
				<th><?php esc_html_e( 'Status', 'hashconnect' ); ?></th>
				<th><?php esc_html_e( 'Actions', 'hashconnect' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php
			$users = get_users( array( 'number' => 20 ) );
			foreach ( $users as $user ) :
				$subscriber_id = get_user_meta( $user->ID, 'HC_subscriber_id', true );
				?>
				<tr>
					<td><strong><?php echo esc_html( $user->display_name ); ?></strong></td>
					<td><?php echo esc_html( $user->user_email ); ?></td>
					<td>
						<?php if ( $subscriber_id ) : ?>
							<span class="wplm-status-badge wplm-status-success">
								<?php esc_html_e( 'Synced', 'hashconnect' ); ?>
							</span>
						<?php else : ?>
							<span class="wplm-status-badge wplm-status-inactive">
								<?php esc_html_e( 'Not synced', 'hashconnect' ); ?>
							</span>
						<?php endif; ?>
					</td>
					<td>
						<?php
						$synced_at = get_user_meta( $user->ID, 'HC_synced_at', true );
						if ( $synced_at ) {
							printf(
								/* translators: %s: Time since last sync */
								esc_html__( 'Last synced %s ago', 'hashconnect' ),
								esc_html( human_time_diff( strtotime( $synced_at ) ) )
							);
						}
						?>
					</td>
					<td>
						<button type="button" class="button button-small wplm-sync-user" data-user-id="<?php echo esc_attr( $user->ID ); ?>">
							<?php esc_html_e( 'Sync Now', 'hashconnect' ); ?>
						</button>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</div>

<script>
jQuery(document).ready(function($) {
	// Sync single user
	$('.wplm-sync-user').on('click', function() {
		var $button = $(this);
		var userId = $button.data('user-id');
		
		$button.prop('disabled', true).text('<?php esc_html_e( 'Syncing...', 'hashconnect' ); ?>');
		
		$.ajax({
			url: ajaxurl,
			method: 'POST',
			data: {
				action: 'HC_sync_user',
				nonce: wplmAdmin.nonce,
				user_id: userId
			},
			success: function(response) {
				if (response.success) {
					$button.text('<?php esc_html_e( '✓ Synced', 'hashconnect' ); ?>');
					setTimeout(function() {
						location.reload();
					}, 1000);
				} else {
					alert(response.data.message);
					$button.prop('disabled', false).text('<?php esc_html_e( 'Sync Now', 'hashconnect' ); ?>');
				}
			},
			error: function() {
				alert('<?php esc_html_e( 'Sync failed. Please try again.', 'hashconnect' ); ?>');
				$button.prop('disabled', false).text('<?php esc_html_e( 'Sync Now', 'hashconnect' ); ?>');
			}
		});
	});
	
	// Sync all users
	$('#wplm-sync-all').on('click', function() {
		if (!confirm('<?php esc_html_e( 'This will sync all WordPress users to Listmonk. Continue?', 'hashconnect' ); ?>')) {
			return;
		}
		
		var $button = $(this);
		$button.prop('disabled', true).text('<?php esc_html_e( 'Syncing 0%...', 'hashconnect' ); ?>');
		
		function syncBatch(offset) {
			$.ajax({
				url: ajaxurl,
				method: 'POST',
				data: {
					action: 'HC_sync_all_users',
					nonce: wplmAdmin.nonce,
					offset: offset
				},
				success: function(response) {
					if (response.success) {
						$button.text('<?php esc_html_e( 'Syncing ', 'hashconnect' ); ?>' + response.data.progress + '%...');
						
						if (response.data.has_more) {
							syncBatch(response.data.offset);
						} else {
							$button.text('<?php esc_html_e( '✓ All Users Synced!', 'hashconnect' ); ?>');
							setTimeout(function() {
								location.reload();
							}, 1500);
						}
					} else {
						alert(response.data.message);
						$button.prop('disabled', false).text('<?php esc_html_e( 'Sync All Users', 'hashconnect' ); ?>');
					}
				},
				error: function() {
					alert('<?php esc_html_e( 'Sync failed. Please try again.', 'hashconnect' ); ?>');
					$button.prop('disabled', false).text('<?php esc_html_e( 'Sync All Users', 'hashconnect' ); ?>');
				}
			});
		}
		
		syncBatch(0);
	});
});
</script>
