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

// Determine view mode
$action = isset( $_GET['action'] ) ? sanitize_text_field( $_GET['action'] ) : 'list';
$campaign_id = isset( $_GET['id'] ) ? intval( $_GET['id'] ) : 0;

// ---------- EDITOR VIEW ----------
if ( 'new' === $action || 'edit' === $action ) :
	
	$campaign = array();
	$is_new = true;
	
	if ( 'edit' === $action && $campaign_id > 0 ) {
		$response = $api->get_campaign( $campaign_id, false );
		if ( ! is_wp_error( $response ) && isset( $response['data'] ) ) {
			$campaign = $response['data'];
			$is_new = false;
		} else {
			echo '<div class="error"><p>' . esc_html__( 'Campaign not found.', 'hashconnect' ) . '</p></div>';
			$is_new = true; // Fallback to new
		}
	}
	
	// Default values
	$name = isset( $campaign['name'] ) ? $campaign['name'] : '';
	$subject = isset( $campaign['subject'] ) ? $campaign['subject'] : '';
	$from_email = isset( $campaign['from_email'] ) ? $campaign['from_email'] : ''; // Should fallback to default from settings if possible
	$body = isset( $campaign['body'] ) ? $campaign['body'] : '';
	$type = isset( $campaign['type'] ) ? $campaign['type'] : 'regular';
	$content_type = isset( $campaign['content_type'] ) ? $campaign['content_type'] : 'richtext';
	$status = isset( $campaign['status'] ) ? $campaign['status'] : 'draft';
	$template_id = isset( $campaign['template_id'] ) ? intval( $campaign['template_id'] ) : 1;
	$selected_lists = isset( $campaign['lists'] ) ? wp_list_pluck( $campaign['lists'], 'id' ) : array();
	$tags = isset( $campaign['tags'] ) ? $campaign['tags'] : array();
	$attribs = isset( $campaign['attribs'] ) ? $campaign['attribs'] : (object) array();
	
	// Get lists and templates
	$lists = $api->get_lists();
	$templates_response = $api->get_templates();
	$templates = isset( $templates_response['results'] ) ? $templates_response['results'] : array();
	
	?>
	<div class="wrap wplm-admin-page">
		<h1 class="wp-heading-inline">
			<?php echo $is_new ? esc_html__( 'New Campaign', 'hashconnect' ) : esc_html__( 'Edit Campaign', 'hashconnect' ); ?>
		</h1>
		
		<div class="wplm-editor-header">
			<div class="wplm-status-indicator">
				<span class="wplm-campaign-status wplm-status-<?php echo esc_attr( $status ); ?>">
					<?php echo esc_html( ucfirst( $status ) ); ?>
				</span>
				<?php if ( ! $is_new ) : ?>
					<span class="wplm-campaign-id">ID: <?php echo esc_html( $campaign_id ); ?></span>
				<?php endif; ?>
			</div>
			<div class="wplm-editor-actions">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=hashconnect-campaigns' ) ); ?>" class="button">
					<?php esc_html_e( 'Close', 'hashconnect' ); ?>
				</a>
				<button type="button" class="button button-primary" id="wplm-save-campaign">
					<?php esc_html_e( 'Save changes', 'hashconnect' ); ?>
				</button>
				<?php if ( ! $is_new && 'draft' === $status ) : ?>
					<button type="button" class="button button-primary" id="wplm-start-campaign" style="background-color: #007cba;">
						<?php esc_html_e( 'Start campaign', 'hashconnect' ); ?>
					</button>
				<?php endif; ?>
			</div>
		</div>

		<form id="wplm-campaign-form">
			<input type="hidden" name="campaign_id" id="campaign_id" value="<?php echo esc_attr( $is_new ? 0 : $campaign_id ); ?>">
			
			<div class="wplm-campaign-title-wrap">
				<input type="text" name="name" id="campaign_name" value="<?php echo esc_attr( $name ); ?>" placeholder="<?php esc_attr_e( 'Campaign Name', 'hashconnect' ); ?>" required>
			</div>

			<div class="nav-tab-wrapper wplm-tabs">
				<a href="#tab-campaign" class="nav-tab nav-tab-active"><?php esc_html_e( 'Campaign', 'hashconnect' ); ?></a>
				<a href="#tab-content" class="nav-tab"><?php esc_html_e( 'Content', 'hashconnect' ); ?></a>
				<a href="#tab-attributes" class="nav-tab"><?php esc_html_e( 'Attributes', 'hashconnect' ); ?></a>
			</div>

			<div class="wplm-tab-content active" id="tab-campaign">
				<div class="wplm-grid-layout">
					<div class="wplm-main-column">
						<div class="wplm-card">
							<div class="wplm-form-group">
								<label for="campaign_subject"><?php esc_html_e( 'Subject', 'hashconnect' ); ?></label>
								<input type="text" name="subject" id="campaign_subject" value="<?php echo esc_attr( $subject ); ?>" class="widefat">
							</div>
							
							<div class="wplm-form-group">
								<label for="from_email"><?php esc_html_e( 'From address', 'hashconnect' ); ?></label>
								<input type="email" name="from_email" id="from_email" value="<?php echo esc_attr( $from_email ); ?>" class="widefat" placeholder="Name <email@example.com>">
							</div>
							
							<div class="wplm-form-group">
								<label><?php esc_html_e( 'Lists', 'hashconnect' ); ?></label>
								<div class="wplm-lists-multiselect">
									<?php if ( ! is_wp_error( $lists ) && ! empty( $lists ) ) : ?>
										<?php foreach ( $lists as $list ) : ?>
											<label>
												<input type="checkbox" name="lists[]" value="<?php echo esc_attr( $list['id'] ); ?>" <?php checked( in_array( $list['id'], $selected_lists ) ); ?>>
												<?php echo esc_html( $list['name'] ); ?>
												<span class="count">(<?php echo esc_html( $list['subscriber_count'] ); ?>)</span>
											</label>
										<?php endforeach; ?>
									<?php else : ?>
										<p><?php esc_html_e( 'No lists found.', 'hashconnect' ); ?></p>
									<?php endif; ?>
								</div>
							</div>
							
							<div class="wplm-row">
								<div class="wplm-col">
									<label for="messenger"><?php esc_html_e( 'Messenger', 'hashconnect' ); ?></label>
									<select name="messenger" id="messenger" class="widefat" disabled>
										<option value="email"><?php esc_html_e( 'Email', 'hashconnect' ); ?></option>
									</select>
								</div>
								<div class="wplm-col">
									<label for="content_type"><?php esc_html_e( 'Format', 'hashconnect' ); ?></label>
									<select name="content_type" id="content_type" class="widefat">
										<option value="richtext" <?php selected( $content_type, 'richtext' ); ?>><?php esc_html_e( 'Rich text', 'hashconnect' ); ?></option>
										<option value="html" <?php selected( $content_type, 'html' ); ?>><?php esc_html_e( 'HTML', 'hashconnect' ); ?></option>
										<option value="markdown" <?php selected( $content_type, 'markdown' ); ?>><?php esc_html_e( 'Markdown', 'hashconnect' ); ?></option>
										<option value="plain" <?php selected( $content_type, 'plain' ); ?>><?php esc_html_e( 'Plain text', 'hashconnect' ); ?></option>
									</select>
								</div>
							</div>
							
							<div class="wplm-form-group">
								<label for="tags"><?php esc_html_e( 'Tags', 'hashconnect' ); ?></label>
								<input type="text" name="tags" id="tags" value="<?php echo esc_attr( implode( ', ', $tags ) ); ?>" class="widefat" placeholder="<?php esc_attr_e( 'comma, separated, tags', 'hashconnect' ); ?>">
							</div>
						</div>
					</div>
					
					<div class="wplm-sidebar-column">
						<?php if ( ! $is_new ) : ?>
							<div class="wplm-card">
								<h3><?php esc_html_e( 'Send test message', 'hashconnect' ); ?></h3>
								<div class="wplm-form-group">
									<label for="test_emails"><?php esc_html_e( 'E-mails', 'hashconnect' ); ?></label>
									<textarea id="test_emails" class="widefat" rows="3" placeholder="<?php esc_attr_e( 'Enter email addresses...', 'hashconnect' ); ?>"></textarea>
									<p class="description">
										<?php esc_html_e( 'Hit Enter after typing an address to add multiple recipients.', 'hashconnect' ); ?>
									</p>
								</div>
								<button type="button" class="button" id="wplm-send-test">
									<?php esc_html_e( 'Send', 'hashconnect' ); ?>
								</button>
							</div>
						<?php else: ?>
							<div class="wplm-card">
								<p class="description">
									<?php esc_html_e( 'Save the campaign first to enable test sending.', 'hashconnect' ); ?>
								</p>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<div class="wplm-tab-content" id="tab-content">
				<div class="wplm-editor-toolbar">
					<div class="wplm-form-group template-select">
						<label for="template_id"><?php esc_html_e( 'Template', 'hashconnect' ); ?>: </label>
						<select name="template_id" id="template_id">
							<?php foreach ( $templates as $tpl ) : ?>
								<option value="<?php echo esc_attr( $tpl['id'] ); ?>" <?php selected( $template_id, $tpl['id'] ); ?>>
									<?php echo esc_html( $tpl['name'] ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>
				
				<div id="content-editor-wrapper">
					<?php
					wp_editor( $body, 'campaign_body', array(
						'media_buttons' => true,
						'textarea_name' => 'body',
						'textarea_rows' => 20,
						'teeny'         => false,
						'editor_class'  => 'wplm-campaign-editor',
					) );
					?>
				</div>
				<div id="html-editor-wrapper" style="display: none;">
					<textarea name="body_html" id="body_html" class="widefat code" rows="20"><?php echo esc_textarea( $body ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Enter raw HTML code here. This will override the Rich Text editor content.', 'hashconnect' ); ?></p>
				</div>
			</div>

			<div class="wplm-tab-content" id="tab-attributes">
				<div class="wplm-card">
					<h3><?php esc_html_e( 'Attributes', 'hashconnect' ); ?></h3>
					<textarea name="attributes" id="attributes" class="widefat code" rows="10"><?php echo esc_textarea( json_encode( $attribs, JSON_PRETTY_PRINT ) ); ?></textarea>
					<p class="description">
						<?php esc_html_e( 'Custom JSON object {} attributes for this campaign. Use in template with {{ .Campaign.Attribs.key }}.', 'hashconnect' ); ?>
					</p>
				</div>
			</div>
		</form>
	</div>

	<script>
	jQuery(document).ready(function($) {
		// Tabs
		$('.nav-tab-wrapper a').on('click', function(e) {
			e.preventDefault();
			$('.nav-tab-wrapper a').removeClass('nav-tab-active');
			$(this).addClass('nav-tab-active');
			$('.wplm-tab-content').removeClass('active');
			var target = $(this).attr('href');
			$(target).addClass('active');
			
			// Refresh editor if visible to fix rendering issues
			if (target === '#tab-content' && typeof tinymce !== 'undefined') {
				// tinymce.get('campaign_body').execCommand('mceRepaint');
			}
		});

		// Content Type Toggle
		$('#content_type').on('change', function() {
			var type = $(this).val();
			if (type === 'html') {
				$('#content-editor-wrapper').hide();
				$('#html-editor-wrapper').show();
				// Sync content from TinyMCE to HTML textarea
				if (typeof tinymce !== 'undefined' && tinymce.get('campaign_body')) {
					$('#body_html').val(tinymce.get('campaign_body').getContent());
				}
			} else {
				$('#html-editor-wrapper').hide();
				$('#content-editor-wrapper').show();
				// Sync content from HTML textarea to TinyMCE
				if (typeof tinymce !== 'undefined' && tinymce.get('campaign_body')) {
					tinymce.get('campaign_body').setContent($('#body_html').val());
				} else {
					$('#campaign_body').val($('#body_html').val());
				}
			}
		});
		
		// Initial checks
		if ($('#content_type').val() === 'html') {
			$('#content-editor-wrapper').hide();
			$('#html-editor-wrapper').show();
		}

		// Save Campaign
		$('#wplm-save-campaign').on('click', function() {
			var $btn = $(this);
			$btn.prop('disabled', true).text('<?php esc_html_e( 'Saving...', 'hashconnect' ); ?>');
			
			// Prepare lists
			var lists = [];
			$('input[name="lists[]"]:checked').each(function() {
				lists.push($(this).val());
			});
			
			// Get content based on type
			var content = '';
			var contentType = $('#content_type').val();
			
			if (contentType === 'html') {
				content = $('#body_html').val();
			} else {
				if (typeof tinymce !== 'undefined' && tinymce.get('campaign_body') && !tinymce.get('campaign_body').isHidden()) {
					content = tinymce.get('campaign_body').getContent();
				} else {
					content = $('#campaign_body').val();
				}
			}
			
			// Parse tags
			var tags = $('#tags').val().split(',').map(function(item) {
				return item.trim();
			}).filter(function(item) {
				return item.length > 0;
			});

			$.ajax({
				url: ajaxurl,
				method: 'POST',
				data: {
					action: 'HC_save_campaign',
					nonce: wplmAdmin.nonce,
					campaign_id: $('#campaign_id').val(),
					name: $('#campaign_name').val(),
					subject: $('#campaign_subject').val(),
					from_email: $('#from_email').val(),
					lists: lists,
					template_id: $('#template_id').val(),
					content_type: contentType,
					body: content,
					tags: tags,
					attributes: $('#attributes').val()
				},
				success: function(response) {
					$btn.prop('disabled', false).text('<?php esc_html_e( 'Save changes', 'hashconnect' ); ?>');
					if (response.success) {
						alert(response.data.message);
						var cid = response.data.campaign.id;
						// Preserve current tab and action
						var currentTab = $('.nav-tab-active').attr('href');
						// If new, redirect to edit mode
						if ($('#campaign_id').val() == 0) {
							window.location.href = 'admin.php?page=hashconnect-campaigns&action=edit&id=' + cid;
						} else {
                            // Don't reload, just update ID if needed
                            $('#campaign_id').val(cid);
                        }
					} else {
						alert(response.data.message);
					}
				},
				error: function() {
					$btn.prop('disabled', false).text('<?php esc_html_e( 'Save changes', 'hashconnect' ); ?>');
					alert('<?php esc_html_e( 'Error saving campaign.', 'hashconnect' ); ?>');
				}
			});
		});
		
		// Send Test
		$('#wplm-send-test').on('click', function() {
			var recipient = $('#test_emails').val();
			if (!recipient) {
				alert('<?php esc_html_e( 'Please enter an email address.', 'hashconnect' ); ?>');
				return;
			}
			
			var $btn = $(this);
			$btn.prop('disabled', true).text('<?php esc_html_e( 'Sending...', 'hashconnect' ); ?>');
			
			$.ajax({
				url: ajaxurl,
				method: 'POST',
				data: {
					action: 'HC_send_test_email',
					nonce: wplmAdmin.nonce,
					campaign_id: $('#campaign_id').val(),
					emails: recipient
				},
				success: function(response) {
					$btn.prop('disabled', false).text('<?php esc_html_e( 'Send', 'hashconnect' ); ?>');
					alert(response.success ? response.data.message : response.data.message);
				},
				error: function() {
					$btn.prop('disabled', false).text('<?php esc_html_e( 'Send', 'hashconnect' ); ?>');
					alert('<?php esc_html_e( 'Failed to send test email.', 'hashconnect' ); ?>');
				}
			});
		});

		// Start/Change Status
		$(document).on('click', '#wplm-start-campaign', function() {
			if (!confirm('<?php esc_html_e( 'Are you sure you want to start this campaign? It will be scheduled/sent immediately.', 'hashconnect' ); ?>')) {
				return;
			}
			
			var $btn = $(this);
			$btn.prop('disabled', true).text('...');
			
			$.ajax({
				url: ajaxurl,
				method: 'POST',
				data: {
					action: 'HC_change_campaign_status',
					nonce: wplmAdmin.nonce,
					campaign_id: $('#campaign_id').val(),
					status: 'running' // or scheduled if date set
				},
				success: function(response) {
					if (response.success) {
						location.reload();
					} else {
						alert(response.data.message);
						$btn.prop('disabled', false).text('<?php esc_html_e( 'Start campaign', 'hashconnect' ); ?>');
					}
				}
			});
		});
	});
	</script>

	<style>
		.wplm-editor-header {
			display: flex;
			justify-content: space-between;
			align-items: center;
			margin-bottom: 20px;
			background: #fff;
			padding: 15px;
			border: 1px solid #ccd0d4;
			border-radius: 4px;
		}
		.wplm-status-indicator {
			display: flex;
			align-items: center;
			gap: 10px;
		}
		.wplm-campaign-title-wrap {
			margin-bottom: 20px;
		}
		#campaign_name {
			width: 100%;
			font-size: 24px;
			padding: 10px;
			height: auto;
		}
		.wplm-tabs {
			margin-bottom: 20px;
		}
		.wplm-tab-content {
			display: none;
		}
		.wplm-tab-content.active {
			display: block;
		}
		.wplm-grid-layout {
			display: grid;
			grid-template-columns: 2fr 1fr;
			gap: 20px;
		}
		.wplm-card {
			background: #fff;
			border: 1px solid #ccd0d4;
			border-radius: 4px;
			padding: 20px;
			margin-bottom: 20px;
		}
		.wplm-form-group {
			margin-bottom: 15px;
		}
		.wplm-form-group label {
			display: block;
			font-weight: 600;
			margin-bottom: 5px;
		}
		.wplm-lists-multiselect {
			max-height: 200px;
			overflow-y: auto;
			border: 1px solid #ddd;
			padding: 10px;
			background: #f9f9f9;
		}
		.wplm-lists-multiselect label {
			display: block;
			font-weight: normal;
			margin-bottom: 5px;
		}
		.wplm-row {
			display: flex;
			gap: 20px;
		}
		.wplm-col {
			flex: 1;
		}
		.wplm-editor-toolbar {
			margin-bottom: 15px;
			padding: 10px;
			background: #fff;
			border: 1px solid #e2e4e7;
		}
	</style>

<?php else : 
// ---------- LIST VIEW ----------

// Get parameters
$paged = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1;
$per_page = HC()->get_option( 'items_per_page', 20 );
$status_filter = isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : '';
$search_query = isset( $_GET['s'] ) ? sanitize_text_field( $_GET['s'] ) : '';

// Build API arguments
$api_args = array(
	'page'     => $paged,
	'per_page' => $per_page,
);

// Add status filter
if ( ! empty( $status_filter ) ) {
	$api_args['status'] = $status_filter;
}

// Add search query
if ( ! empty( $search_query ) ) {
	$api_args['query'] = "name LIKE '%" . esc_sql( $search_query ) . "%'";
}

// Fetch campaigns from Listmonk API
$response = $api->get_campaigns( $api_args, false );
?>

<div class="wrap wplm-admin-page">
	<h1>
		<?php esc_html_e( 'Campaigns', 'hashconnect' ); ?>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=hashconnect-campaigns&action=new' ) ); ?>" class="page-title-action">
			<?php esc_html_e( 'Create Campaign', 'hashconnect' ); ?>
		</a>
	</h1>

	<p><?php esc_html_e( 'View and monitor your email campaigns with detailed analytics.', 'hashconnect' ); ?></p>

	<!-- Search and Filter Form -->
	<div class="tablenav top">
		<div class="alignleft actions">
			<form method="get" style="display: inline-flex; gap: 10px; align-items: center;">
				<input type="hidden" name="page" value="hashconnect-campaigns">
				
				<!-- Search -->
				<input type="search" name="s" value="<?php echo esc_attr( $search_query ); ?>" placeholder="<?php esc_attr_e( 'Search campaigns...', 'hashconnect' ); ?>" style="width: 250px;">
				
				<!-- Status Filter -->
				<select name="status" style="width: 150px;">
					<option value=""><?php esc_html_e( 'All Statuses', 'hashconnect' ); ?></option>
					<option value="draft" <?php selected( $status_filter, 'draft' ); ?>><?php esc_html_e( 'Draft', 'hashconnect' ); ?></option>
					<option value="scheduled" <?php selected( $status_filter, 'scheduled' ); ?>><?php esc_html_e( 'Scheduled', 'hashconnect' ); ?></option>
					<option value="running" <?php selected( $status_filter, 'running' ); ?>><?php esc_html_e( 'Running', 'hashconnect' ); ?></option>
					<option value="paused" <?php selected( $status_filter, 'paused' ); ?>><?php esc_html_e( 'Paused', 'hashconnect' ); ?></option>
					<option value="finished" <?php selected( $status_filter, 'finished' ); ?>><?php esc_html_e( 'Finished', 'hashconnect' ); ?></option>
					<option value="cancelled" <?php selected( $status_filter, 'cancelled' ); ?>><?php esc_html_e( 'Cancelled', 'hashconnect' ); ?></option>
				</select>
				
				<button type="submit" class="button"><?php esc_html_e( 'Filter', 'hashconnect' ); ?></button>
				
				<?php if ( ! empty( $search_query ) || ! empty( $status_filter ) ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=hashconnect-campaigns' ) ); ?>" class="button">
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
		$campaigns = isset( $response['results'] ) ? $response['results'] : array();
		$total = isset( $response['total'] ) ? intval( $response['total'] ) : 0;
		$total_pages = $per_page > 0 ? ceil( $total / $per_page ) : 1;
		?>

		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th style="width: 50px;"><?php esc_html_e( 'ID', 'hashconnect' ); ?></th>
					<th><?php esc_html_e( 'Campaign', 'hashconnect' ); ?></th>
					<th><?php esc_html_e( 'Lists', 'hashconnect' ); ?></th>
					<th><?php esc_html_e( 'Status', 'hashconnect' ); ?></th>
					<th><?php esc_html_e( 'Progress', 'hashconnect' ); ?></th>
					<th><?php esc_html_e( 'Views', 'hashconnect' ); ?></th>
					<th><?php esc_html_e( 'Clicks', 'hashconnect' ); ?></th>
					<th><?php esc_html_e( 'Performance', 'hashconnect' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'hashconnect' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( ! empty( $campaigns ) ) : ?>
					<?php foreach ( $campaigns as $campaign ) : ?>
						<?php
						$status = isset( $campaign['status'] ) ? $campaign['status'] : 'draft';
						$sent = isset( $campaign['sent'] ) ? intval( $campaign['sent'] ) : 0;
						$to_send = isset( $campaign['to_send'] ) ? intval( $campaign['to_send'] ) : 0;
						$views = isset( $campaign['views'] ) ? intval( $campaign['views'] ) : 0;
						$clicks = isset( $campaign['clicks'] ) ? intval( $campaign['clicks'] ) : 0;
						$performance = $sent > 0 ? round( ( $views / $sent ) * 100, 1 ) : 0;
						$ctr = $views > 0 ? round( ( $clicks / $views ) * 100, 1 ) : 0;
						?>
						<tr>
							<td><?php echo esc_html( $campaign['id'] ); ?></td>
							<td>
								<strong>
									<a href="<?php echo esc_url( admin_url( 'admin.php?page=hashconnect-campaigns&action=edit&id=' . $campaign['id'] ) ); ?>">
										<?php echo esc_html( $campaign['name'] ); ?>
									</a>
								</strong>
								<div style="font-size: 12px; color: #666; margin-top: 3px;">
									<?php echo esc_html( isset( $campaign['subject'] ) ? $campaign['subject'] : '-' ); ?>
								</div>
								<div style="font-size: 11px; color: #999; margin-top: 2px;">
									<?php
									$type = isset( $campaign['type'] ) ? ucfirst( $campaign['type'] ) : 'Regular';
									$content_type = isset( $campaign['content_type'] ) ? ucfirst( $campaign['content_type'] ) : 'HTML';
									printf( '%s • %s', esc_html( $type ), esc_html( $content_type ) );
									?>
								</div>
							</td>
							<td>
								<?php if ( ! empty( $campaign['lists'] ) ) : ?>
									<?php foreach ( array_slice( $campaign['lists'], 0, 2 ) as $list ) : ?>
										<div style="margin-bottom: 2px;">
											<span class="wplm-list-badge"><?php echo esc_html( $list['name'] ); ?></span>
										</div>
									<?php endforeach; ?>
									<?php if ( count( $campaign['lists'] ) > 2 ) : ?>
										<small style="color: #666;">+<?php echo esc_html( count( $campaign['lists'] ) - 2 ); ?> more</small>
									<?php endif; ?>
								<?php else : ?>
									<span style="color: #999;">—</span>
								<?php endif; ?>
							</td>
							<td>
								<span class="wplm-campaign-status wplm-status-<?php echo esc_attr( strtolower( $status ) ); ?>">
									<?php echo esc_html( ucfirst( $status ) ); ?>
								</span>
								<?php if ( isset( $campaign['send_at'] ) && 'scheduled' === $status ) : ?>
									<div style="font-size: 11px; color: #666; margin-top: 3px;">
										<?php echo esc_html( mysql2date( 'M j, g:i a', $campaign['send_at'] ) ); ?>
									</div>
								<?php endif; ?>
							</td>
							<td>
								<?php if ( $to_send > 0 ) : ?>
									<div style="margin-bottom: 3px;">
										<strong><?php echo number_format_i18n( $sent ); ?></strong> / <?php echo number_format_i18n( $to_send ); ?>
									</div>
									<div class="wplm-progress-bar">
										<div class="wplm-progress-fill" style="width: <?php echo esc_attr( min( 100, ( $sent / $to_send ) * 100 ) ); ?>%"></div>
									</div>
								<?php else : ?>
									<span style="color: #999;">—</span>
								<?php endif; ?>
							</td>
							<td>
								<strong><?php echo number_format_i18n( $views ); ?></strong>
							</td>
							<td>
								<strong><?php echo number_format_i18n( $clicks ); ?></strong>
								<?php if ( $ctr > 0 ) : ?>
									<div style="font-size: 11px; color: #666;">CTR: <?php echo esc_html( $ctr ); ?>%</div>
								<?php endif; ?>
							</td>
							<td>
								<?php if ( $performance > 0 ) : ?>
									<strong><?php echo esc_html( $performance ); ?>%</strong>
									<div style="font-size: 11px; color: #666;">Open Rate</div>
								<?php else : ?>
									<span style="color: #999;">—</span>
								<?php endif; ?>
							</td>
							<td>
								<div class="wplm-actions-wrapper">
									<a href="<?php echo esc_url( admin_url( 'admin.php?page=hashconnect-campaigns&action=edit&id=' . $campaign['id'] ) ); ?>" 
									   class="button button-small"
									   title="<?php esc_attr_e( 'Edit Campaign', 'hashconnect' ); ?>">
										<?php esc_html_e( 'Edit', 'hashconnect' ); ?>
									</a>
									<button type="button" class="button button-small wplm-delete-campaign" 
											data-id="<?php echo esc_attr( $campaign['id'] ); ?>"
											title="<?php esc_attr_e( 'Delete Campaign', 'hashconnect' ); ?>">
										<?php esc_html_e( 'Delete', 'hashconnect' ); ?>
									</button>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php else : ?>
					<tr>
						<td colspan="9" style="text-align: center; padding: 20px;">
							<?php esc_html_e( 'No campaigns found.', 'hashconnect' ); ?>
							<?php if ( ! empty( $search_query ) || ! empty( $status_filter ) ) : ?>
								<br>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=hashconnect-campaigns' ) ); ?>">
									<?php esc_html_e( 'Clear filters to see all campaigns', 'hashconnect' ); ?>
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
					<?php
					$base_url = add_query_arg(
						array(
							'page' => 'hashconnect-campaigns',
							's'    => $search_query,
							'status' => $status_filter,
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

<script>
jQuery(document).ready(function($) {
	// Delete Campaign (List View)
	$('.wplm-delete-campaign').on('click', function() {
		if (!confirm('<?php esc_html_e( 'Are you sure you want to delete this campaign?', 'hashconnect' ); ?>')) {
			return;
		}
		
		var $btn = $(this);
		var campaignId = $btn.data('id');
		$btn.prop('disabled', true);
		
		$.ajax({
			url: ajaxurl,
			method: 'POST',
			data: {
				action: 'HC_delete_campaign',
				nonce: wplmAdmin.nonce,
				campaign_id: campaignId
			},
			success: function(response) {
				if (response.success) {
					location.reload();
				} else {
					alert(response.data.message);
					$btn.prop('disabled', false);
				}
			},
			error: function() {
				alert('<?php esc_html_e( 'Error deleting campaign.', 'hashconnect' ); ?>');
				$btn.prop('disabled', false);
			}
		});
	});
});
</script>

<?php endif; ?>

<style>
/* Shared Styles */
.wplm-campaign-status {
	display: inline-block;
	padding: 3px 10px;
	border-radius: 3px;
	font-size: 11px;
	font-weight: 600;
	text-transform: uppercase;
	letter-spacing: 0.5px;
}
.wplm-status-draft { background: #e2e3e5; color: #383d41; }
.wplm-status-scheduled { background: #d1ecf1; color: #0c5460; }
.wplm-status-running { background: #d4edda; color: #155724; }
.wplm-status-paused { background: #fff3cd; color: #856404; }
.wplm-status-finished { background: #cce5ff; color: #004085; }
.wplm-status-cancelled { background: #f8d7da; color: #721c24; }

.wplm-list-badge {
	display: inline-block;
	padding: 2px 8px;
	background: #e0e0e0;
	border-radius: 3px;
	font-size: 11px;
}
.wplm-progress-bar {
	width: 100px;
	height: 6px;
	background: #e0e0e0;
	border-radius: 3px;
	overflow: hidden;
}
.wplm-progress-fill {
	height: 100%;
	background: linear-gradient(90deg, #4caf50, #8bc34a);
	transition: width 0.3s ease;
}
.wplm-actions-wrapper {
	display: flex;
	gap: 5px;
}
</style>
