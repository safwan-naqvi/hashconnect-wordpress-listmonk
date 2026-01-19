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
$search_query = isset( $_GET['s'] ) ? sanitize_text_field( $_GET['s'] ):  '';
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

// Fetch subscribers from Listmonk API (disabled cache for admin view to show fresh data)
$response = $api->get_subscribers( $api_args, false );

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
								<div class="wplm-actions-wrapper">
									<button type="button" class="button button-small wplm-edit-subscriber" 
											data-id="<?php echo esc_attr( $subscriber['id'] ); ?>"
											data-email="<?php echo esc_attr( $subscriber['email'] ); ?>"
											data-name="<?php echo esc_attr( $subscriber['name'] ); ?>"
											data-status="<?php echo esc_attr( $subscriber['status'] ); ?>"
											title="<?php esc_attr_e( 'Edit Subscriber', 'hashconnect' ); ?>">
										<?php esc_html_e( 'Edit', 'hashconnect' ); ?>
									</button>
									<button type="button" class="button button-small wplm-delete-subscriber" 
											data-id="<?php echo esc_attr( $subscriber['id'] ); ?>"
											data-email="<?php echo esc_attr( $subscriber['email'] ); ?>"
											title="<?php esc_attr_e( 'Delete Subscriber', 'hashconnect' ); ?>">
										<?php esc_html_e( 'Delete', 'hashconnect' ); ?>
									</button>
									<?php
									$listmonk_url = HC()->get_option( 'api_url' );
									if ( $listmonk_url ) :
										?>
										<a href="<?php echo esc_url( rtrim( $listmonk_url, '/' ) . '/admin/subscribers/' . $subscriber['id'] ); ?>" 
										   class="button button-small" 
										   target="_blank"
										   title="<?php esc_attr_e( 'View in Listmonk', 'hashconnect' ); ?>">
											<?php esc_html_e( 'View', 'hashconnect' ); ?>
										</a>
									<?php endif; ?>
								</div>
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

<!-- Edit Subscriber Modal -->
<div id="wplm-edit-modal" class="wplm-modal" style="display: none;">
	<div class="wplm-modal-backdrop"></div>
	<div class="wplm-modal-content">
		<div class="wplm-modal-header">
			<h2><?php esc_html_e( 'Edit Subscriber', 'hashconnect' ); ?></h2>
			<button type="button" class="wplm-modal-close">&times;</button>
		</div>
		<div class="wplm-modal-body">
			<form id="wplm-edit-form">
				<input type="hidden" id="edit-subscriber-id" name="subscriber_id">
				
				<div class="wplm-form-group">
					<label for="edit-email"><?php esc_html_e( 'Email', 'hashconnect' ); ?> *</label>
					<input type="email" id="edit-email" name="email" required>
				</div>
				
				<div class="wplm-form-group">
					<label for="edit-name"><?php esc_html_e( 'Name', 'hashconnect' ); ?></label>
					<input type="text" id="edit-name" name="name">
				</div>
				
				<div class="wplm-form-group">
					<label for="edit-status"><?php esc_html_e( 'Status', 'hashconnect' ); ?></label>
					<select id="edit-status" name="status">
						<option value="enabled"><?php esc_html_e( 'Enabled', 'hashconnect' ); ?></option>
						<option value="disabled"><?php esc_html_e( 'Disabled', 'hashconnect' ); ?></option>
						<option value="blocklisted"><?php esc_html_e( 'Blocklisted', 'hashconnect' ); ?></option>
					</select>
				</div>
				
				<div class="wplm-form-group">
					<label><?php esc_html_e( 'Lists', 'hashconnect' ); ?></label>
					<div id="edit-lists-container">
						<?php if ( ! is_wp_error( $lists ) && ! empty( $lists ) ) : ?>
							<?php foreach ( $lists as $list ) : ?>
								<label class="wplm-checkbox-label">
									<input type="checkbox" name="lists[]" value="<?php echo esc_attr( $list['id'] ); ?>">
									<?php echo esc_html( $list['name'] ); ?>
								</label>
							<?php endforeach; ?>
						<?php endif; ?>
					</div>
				</div>
				
				<div class="wplm-loading" style="display: none;">
					<span class="spinner is-active"></span>
					<?php esc_html_e( 'Saving...', 'hashconnect' ); ?>
				</div>
			</form>
		</div>
		<div class="wplm-modal-footer">
			<button type="button" class="button button-large wplm-modal-close">
				<?php esc_html_e( 'Cancel', 'hashconnect' ); ?>
			</button>
			<button type="button" class="button button-primary button-large" id="wplm-save-subscriber">
				<?php esc_html_e( 'Save Changes', 'hashconnect' ); ?>
			</button>
		</div>
	</div>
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
.wplm-actions-wrapper {
	display: flex;
	gap: 5px;
	flex-wrap: wrap;
}
.wplm-modal {
	position: fixed;
	top: 0;
	left: 0;
	right: 0;
	bottom: 0;
	z-index: 100000;
}
.wplm-modal-backdrop {
	position: absolute;
	top: 0;
	left: 0;
	right: 0;
	bottom: 0;
	background: rgba(0, 0, 0, 0.7);
}
.wplm-modal-content {
	position: absolute;
	top: 50%;
	left: 50%;
	transform: translate(-50%, -50%);
	background: #fff;
	border-radius: 4px;
	box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
	max-width: 600px;
	width: 90%;
	max-height: 90vh;
	display: flex;
	flex-direction: column;
}
.wplm-modal-header {
	padding: 20px;
	border-bottom: 1px solid #ddd;
	display: flex;
	justify-content: space-between;
	align-items: center;
}
.wplm-modal-header h2 {
	margin: 0;
	font-size: 18px;
}
.wplm-modal-close {
	background: none;
	border: none;
	font-size: 28px;
	line-height: 1;
	cursor: pointer;
	padding: 0;
	color: #999;
}
.wplm-modal-close:hover {
	color: #333;
}
.wplm-modal-body {
	padding: 20px;
	overflow-y: auto;
	flex: 1;
}
.wplm-modal-footer {
	padding: 15px 20px;
	border-top: 1px solid #ddd;
	display: flex;
	justify-content: flex-end;
	gap: 10px;
}
.wplm-form-group {
	margin-bottom: 20px;
}
.wplm-form-group label {
	display: block;
	margin-bottom: 5px;
	font-weight: 600;
}
.wplm-form-group input[type="text"],
.wplm-form-group input[type="email"],
.wplm-form-group select {
	width: 100%;
	padding: 8px 12px;
	border: 1px solid #ddd;
	border-radius: 4px;
}
.wplm-checkbox-label {
	display: block;
	margin-bottom: 8px;
}
.wplm-checkbox-label input[type="checkbox"] {
	margin-right: 8px;
}
.wplm-loading {
	text-align: center;
	padding: 10px;
	color: #999;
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

	// Edit Subscriber
	$(document).on('click', '.wplm-edit-subscriber', function() {
		var $btn = $(this);
		var subscriberId = $btn.data('id');
		var email = $btn.data('email');
		var name = $btn.data('name');
		var status = $btn.data('status');
		
		// Show modal
		$('#wplm-edit-modal').show();
		
		// Set form values from data attributes first
		$('#edit-subscriber-id').val(subscriberId);
		$('#edit-email').val(email);
		$('#edit-name').val(name);
		$('#edit-status').val(status);
		
		// Uncheck all lists initially
		$('#edit-lists-container input[type="checkbox"]').prop('checked', false);
		
		// Load full subscriber details from API to get lists
		$.ajax({
			url: ajaxurl,
			method: 'POST',
			data: {
				action: 'HC_get_subscriber',
				nonce: wplmAdmin.nonce,
				subscriber_id: subscriberId
			},
			success: function(response) {
				console.log('Get Subscriber Response:', response);
				
				if (response.success && response.data && response.data.subscriber) {
					var subscriber = response.data.subscriber;
					console.log('Subscriber data:', subscriber);
					
					// Update form fields with fresh data from API
					if (subscriber.email) $('#edit-email').val(subscriber.email);
					if (subscriber.name) $('#edit-name').val(subscriber.name);
					if (subscriber.status) $('#edit-status').val(subscriber.status);
					if (subscriber.id) $('#edit-subscriber-id').val(subscriber.id);
					
					// Check lists this subscriber belongs to
					if (subscriber.lists && Array.isArray(subscriber.lists) && subscriber.lists.length > 0) {
						console.log('Subscriber lists:', subscriber.lists);
						subscriber.lists.forEach(function(list) {
							var listId = list.id || list;
							console.log('Checking list:', listId);
							$('#edit-lists-container input[value="' + listId + '"]').prop('checked', true);
						});
					} else {
						console.log('No lists found for subscriber');
					}
				} else {
					console.error('Invalid response structure:', response);
				}
			},
			error: function(xhr, status, error) {
				console.error('AJAX Error getting subscriber:', error);
				console.error('Response:', xhr.responseText);
			}
		});
	});

	// Close Modal
	$('.wplm-modal-close, .wplm-modal-backdrop').on('click', function() {
		$('#wplm-edit-modal').hide();
	});

	// Save Subscriber
	$('#wplm-save-subscriber').on('click', function() {
		var subscriberId = $('#edit-subscriber-id').val();
		var email = $('#edit-email').val();
		var name = $('#edit-name').val();
		var status = $('#edit-status').val();
		var lists = [];
		
		// Build lists array as simple integer IDs (Listmonk standard)
		$('#edit-lists-container input[type="checkbox"]:checked').each(function() {
			lists.push(parseInt($(this).val()));
		});
		
		console.log('Saving subscriber:', {subscriberId, email, name, status, lists});
		console.log('Lists to send:', JSON.stringify(lists));
		
		if (!email) {
			alert('<?php esc_html_e( 'Email is required.', 'hashconnect' ); ?>');
			return;
		}
		
		$('.wplm-loading').show();
		$('#wplm-save-subscriber').prop('disabled', true);
		
		// Prepare form data
		var formData = new FormData();
		formData.append('action', 'HC_update_subscriber');
		formData.append('nonce', wplmAdmin.nonce);
		formData.append('subscriber_id', subscriberId);
		formData.append('email', email);
		formData.append('name', name);
		formData.append('status', status);
		
		// Add lists to formData
		lists.forEach(function(listId) {
			formData.append('lists[]', listId);
		});
		
		$.ajax({
			url: ajaxurl,
			method: 'POST',
			data: formData,
			processData: false,
			contentType: false,
			success: function(response) {
				console.log('Update Response:', response);
				$('.wplm-loading').hide();
				$('#wplm-save-subscriber').prop('disabled', false);
				
				if (response.success) {
					alert(response.data.message || '<?php esc_html_e( 'Subscriber updated successfully.', 'hashconnect' ); ?>');
					$('#wplm-edit-modal').hide();
					location.reload();
				} else {
					alert(response.data.message || '<?php esc_html_e( 'Update failed.', 'hashconnect' ); ?>');
				}
			},
			error: function(xhr, status, error) {
				console.error('AJAX Error updating subscriber:', error);
				console.error('Response:', xhr.responseText);
				$('.wplm-loading').hide();
				$('#wplm-save-subscriber').prop('disabled', false);
				alert('<?php esc_html_e( 'Update failed. Please try again. Check console for details.', 'hashconnect' ); ?>');
			}
		});
	});

	// Delete Subscriber
	$(document).on('click', '.wplm-delete-subscriber', function() {
		var $btn = $(this);
		var subscriberId = $btn.data('id');
		var email = $btn.data('email');
		
		console.log('Deleting subscriber:', subscriberId, email);
		
		if (!confirm('<?php esc_html_e( 'Are you sure you want to delete subscriber: ', 'hashconnect' ); ?>' + email + '?')) {
			return;
		}
		
		$btn.prop('disabled', true).text('<?php esc_html_e( 'Deleting...', 'hashconnect' ); ?>');
		
		$.ajax({
			url: ajaxurl,
			method: 'POST',
			data: {
				action: 'HC_delete_subscriber',
				nonce: wplmAdmin.nonce,
				subscriber_id: subscriberId
			},
			success: function(response) {
				console.log('Delete Response:', response);
				if (response.success) {
					alert(response.data.message || '<?php esc_html_e( 'Subscriber deleted successfully.', 'hashconnect' ); ?>');
					location.reload();
				} else {
					alert(response.data.message || '<?php esc_html_e( 'Delete failed.', 'hashconnect' ); ?>');
					$btn.prop('disabled', false).text('<?php esc_html_e( 'Delete', 'hashconnect' ); ?>');
				}
			},
			error: function(xhr, status, error) {
				console.error('AJAX Error deleting subscriber:', error);
				console.error('Response:', xhr.responseText);
				alert('<?php esc_html_e( 'Delete failed. Please try again. Check console for details.', 'hashconnect' ); ?>');
				$btn.prop('disabled', false).text('<?php esc_html_e( 'Delete', 'hashconnect' ); ?>');
			}
		});
	});
});
</script>
