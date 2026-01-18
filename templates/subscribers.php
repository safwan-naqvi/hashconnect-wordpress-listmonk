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

// Get parameters
$paged = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1;
$per_page = HC()->get_option( 'items_per_page', 20 );
$search_query = isset( $_GET['s'] ) ? sanitize_text_field( $_GET['s'] ) : '';
$list_filter = isset( $_GET['list_id'] ) ? intval( $_GET['list_id'] ) : 0;

// Build API arguments
$api_args = array(
	'page'     => $paged,
	'per_page' => $per_page,
);

// Add search query if provided
if ( ! empty( $search_query ) ) {
	$api_args['query'] = "subscribers.email LIKE '%" . esc_sql( $search_query ) . "%' OR subscribers.name LIKE '%" . esc_sql( $search_query ) . "%'";
}

// Add list filter if provided
if ( $list_filter > 0 ) {
	$api_args['list_id'] = $list_filter;
}

// Fetch subscribers from Listmonk API
$response = $api->get_subscribers( $api_args );

// Get available lists for filter
$lists = $api->get_lists();
?>

<div class="wrap wplm-admin-page">
	<h1><?php esc_html_e( 'Subscribers', 'hashconnect' ); ?></h1>

	<p><?php esc_html_e( 'Manage subscribers from your Listmonk server.', 'hashconnect' ); ?></p>

	<div class="wplm-actions">
		<button type="button" id="wplm-sync-all" class="button button-primary">
			<?php esc_html_e( 'Sync All WordPress Users', 'hashconnect' ); ?>
		</button>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=hashconnect-import-export' ) ); ?>" class="button">
			<?php esc_html_e( 'Import/Export', 'hashconnect' ); ?>
		</a>
	</div>

	<!-- Search and Filter Form -->
	<div class="tablenav top">
		<div class="alignleft actions">
			<form method="get" style="display: inline-flex; gap: 10px; align-items: center;">
				<input type="hidden" name="page" value="hashconnect-subscribers">
				
				<!-- Search -->
				<input type="search" name="s" value="<?php echo esc_attr( $search_query ); ?>" placeholder="<?php esc_attr_e( 'Search subscribers...', 'hashconnect' ); ?>" style="width: 250px;">
				
				<!-- List Filter -->
				<?php if ( ! is_wp_error( $lists ) && ! empty( $lists ) ) : ?>
					<select name="list_id" style="width: 200px;">
						<option value="0"><?php esc_html_e( 'All Lists', 'hashconnect' ); ?></option>
						<?php foreach ( $lists as $list ) : ?>
							<option value="<?php echo esc_attr( $list['id'] ); ?>" <?php selected( $list_filter, $list['id'] ); ?>>
								<?php echo esc_html( $list['name'] ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				<?php endif; ?>
				
				<button type="submit" class="button"><?php esc_html_e( 'Filter', 'hashconnect' ); ?></button>
				
				<?php if ( ! empty( $search_query ) || $list_filter > 0 ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=hashconnect-subscribers' ) ); ?>" class="button">
						<?php esc_html_e( 'Clear Filters', 'hashconnect' ); ?>
					</a>
				<?php endif; ?>
			</form>
		</div>
	</div>

	<?php if ( is_wp_error( $response ) ) : ?>
		<div class="notice notice-error">
			<p><?php echo esc_html( $response->get_error_message() ); ?></p>
		</div>
	<?php else : ?>
		<?php
		$subscribers = isset( $response['results'] ) ? $response['results'] : array();
		$total = isset( $response['total'] ) ? intval( $response['total'] ) : 0;
		$total_pages = $per_page > 0 ? ceil( $total / $per_page ) : 1;
		?>

		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th style="width: 50px;"><?php esc_html_e( 'ID', 'hashconnect' ); ?></th>
					<th><?php esc_html_e( 'Email', 'hashconnect' ); ?></th>
					<th><?php esc_html_e( 'Name', 'hashconnect' ); ?></th>
					<th><?php esc_html_e( 'Lists', 'hashconnect' ); ?></th>
					<th><?php esc_html_e( 'Status', 'hashconnect' ); ?></th>
					<th><?php esc_html_e( 'WP User', 'hashconnect' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'hashconnect' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( ! empty( $subscribers ) ) : ?>
					<?php foreach ( $subscribers as $subscriber ) : ?>
						<?php
						// Check if this email is linked to a WordPress user
						$wp_user = get_user_by( 'email', $subscriber['email'] );
						$subscriber_listmonk_id = $wp_user ? get_user_meta( $wp_user->ID, 'HC_subscriber_id', true ) : '';
						?>
						<tr>
							<td><?php echo esc_html( $subscriber['id'] ); ?></td>
							<td>
								<strong><?php echo esc_html( $subscriber['email'] ); ?></strong>
								<div style="font-size: 11px; color: #666;">
									<?php
									printf(
										/* translators: %s: Date */
										esc_html__( 'Created: %s', 'hashconnect' ),
										esc_html( mysql2date( 'M j, Y', $subscriber['created_at'] ) )
									);
									?>
								</div>
							</td>
							<td><?php echo esc_html( $subscriber['name'] ); ?></td>
							<td>
								<?php if ( ! empty( $subscriber['lists'] ) ) : ?>
									<?php foreach ( $subscriber['lists'] as $list ) : ?>
										<div style="margin-bottom: 3px;">
											<span class="wplm-list-badge">
												<?php echo esc_html( $list['name'] ); ?>
											</span>
											<span class="wplm-status-badge wplm-status-<?php echo esc_attr( strtolower( $list['subscription_status'] ) ); ?>">
												<?php echo esc_html( ucfirst( $list['subscription_status'] ) ); ?>
											</span>
										</div>
									<?php endforeach; ?>
								<?php else : ?>
									<span style="color: #999;"><?php esc_html_e( 'No lists', 'hashconnect' ); ?></span>
								<?php endif; ?>
							</td>
							<td>
								<span class="wplm-status-badge wplm-status-<?php echo esc_attr( strtolower( $subscriber['status'] ) ); ?>">
									<?php echo esc_html( ucfirst( $subscriber['status'] ) ); ?>
								</span>
							</td>
							<td>
								<?php if ( $wp_user ) : ?>
									<span class="wplm-status-badge wplm-status-success" title="<?php esc_attr_e( 'Linked to WordPress user', 'hashconnect' ); ?>">
										✓ <?php echo esc_html( $wp_user->display_name ); ?>
									</span>
								<?php else : ?>
									<span style="color: #999;">—</span>
								<?php endif; ?>
							</td>
							<td>
								<?php
								$listmonk_url = HC()->get_option( 'api_url' );
								if ( $listmonk_url ) :
									?>
									<a href="<?php echo esc_url( rtrim( $listmonk_url, '/' ) . '/subscribers/' . $subscriber['id'] ); ?>" 
									   class="button button-small" 
									   target="_blank"
									   title="<?php esc_attr_e( 'View in Listmonk', 'hashconnect' ); ?>">
										<?php esc_html_e( 'View', 'hashconnect' ); ?>
									</a>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php else : ?>
					<tr>
						<td colspan="7" style="text-align: center; padding: 20px;">
							<?php esc_html_e( 'No subscribers found.', 'hashconnect' ); ?>
							<?php if ( ! empty( $search_query ) || $list_filter > 0 ) : ?>
								<br>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=hashconnect-subscribers' ) ); ?>">
									<?php esc_html_e( 'Clear filters to see all subscribers', 'hashconnect' ); ?>
								</a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>

		<?php if ( $total_pages > 1 ) : ?>
			<div class="tablenav bottom">
				<div class="tablenav-pages">
					<span class="displaying-num">
						<?php
						printf(
							/* translators: %s: Number of subscribers */
							esc_html( _n( '%s subscriber', '%s subscribers', $total, 'hashconnect' ) ),
							number_format_i18n( $total )
						);
						?>
					</span>
					<?php
					$base_url = add_query_arg(
						array(
							'page' => 'hashconnect-subscribers',
							's'    => $search_query,
							'list_id' => $list_filter,
						),
						admin_url( 'admin.php' )
					);
					
					$page_links = paginate_links( array(
						'base'      => add_query_arg( 'paged', '%#%', $base_url ),
						'format'    => '',
						'prev_text' => '&laquo;',
						'next_text' => '&raquo;',
						'total'     => $total_pages,
						'current'   => $paged,
						'type'      => 'plain',
					) );
					
					if ( $page_links ) {
						echo '<span class="pagination-links">' . $page_links . '</span>';
					}
					?>
				</div>
			</div>
		<?php endif; ?>

	<?php endif; ?>
</div>

<style>
.wplm-list-badge {
	display: inline-block;
	padding: 2px 8px;
	background: #e0e0e0;
	border-radius: 3px;
	font-size: 11px;
	margin-right: 5px;
}
.wplm-status-badge {
	display: inline-block;
	padding: 2px 8px;
	border-radius: 3px;
	font-size: 11px;
	font-weight: 600;
}
.wplm-status-enabled {
	background: #d4edda;
	color: #155724;
}
.wplm-status-confirmed {
	background: #d4edda;
	color: #155724;
}
.wplm-status-disabled {
	background: #f8d7da;
	color: #721c24;
}
.wplm-status-blocklisted {
	background: #f8d7da;
	color: #721c24;
}
.wplm-status-unconfirmed {
	background: #fff3cd;
	color: #856404;
}
.wplm-status-unsubscribed {
	background: #e2e3e5;
	color: #383d41;
}
.wplm-status-success {
	background: #d4edda;
	color: #155724;
}
</style>

<script>
jQuery(document).ready(function($) {
	// Sync all WordPress users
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
						$button.prop('disabled', false).text('<?php esc_html_e( 'Sync All WordPress Users', 'hashconnect' ); ?>');
					}
				},
				error: function() {
					alert('<?php esc_html_e( 'Sync failed. Please try again.', 'hashconnect' ); ?>');
					$button.prop('disabled', false).text('<?php esc_html_e( 'Sync All WordPress Users', 'hashconnect' ); ?>');
				}
			});
		}
		
		syncBatch(0);
	});
});
</script>
