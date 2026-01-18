<?php
/**
 * Settings Page Template
 *
 * @package WP_Listmonk_Bridge
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="wrap wplm-admin-page">
	<h1><?php esc_html_e( 'Listmonk Settings', 'hashconnect' ); ?></h1>

	<?php settings_errors( 'HC_settings' ); ?>

	<form method="post" action="options.php">
		<?php
		settings_fields( 'HC_settings_group' );
		$settings = get_option( 'HC_settings', array() );
		?>

		<div class="wplm-settings-tabs">
			<nav class="nav-tab-wrapper">
				<a href="#connection" class="nav-tab nav-tab-active"><?php esc_html_e( 'Connection', 'hashconnect' ); ?></a>
				<a href="#sync" class="nav-tab"><?php esc_html_e( 'Sync Settings', 'hashconnect' ); ?></a>
				<a href="#woocommerce" class="nav-tab"><?php esc_html_e( 'WooCommerce', 'hashconnect' ); ?></a>
				<a href="#advanced" class="nav-tab"><?php esc_html_e( 'Advanced', 'hashconnect' ); ?></a>
			</nav>

			<!-- Connection Tab -->
			<div id="connection" class="wplm-tab-content active">
				<h2><?php esc_html_e( 'API Connection Settings', 'hashconnect' ); ?></h2>
				<p><?php esc_html_e( 'Configure your Listmonk API credentials to connect your WordPress site.', 'hashconnect' ); ?></p>

				<table class="form-table">
					<tr>
						<th scope="row">
							<label for="api_url"><?php esc_html_e( 'Listmonk API URL', 'hashconnect' ); ?> *</label>
						</th>
						<td>
							<input type="url" id="api_url" name="HC_settings[api_url]" 
								value="<?php echo esc_attr( isset( $settings['api_url'] ) ? $settings['api_url'] : '' ); ?>" 
								class="regular-text" placeholder="https://listmonk.example.com" required>
							<p class="description"><?php esc_html_e( 'Full URL to your Listmonk installation (without trailing slash)', 'hashconnect' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="api_username"><?php esc_html_e( 'API Username', 'hashconnect' ); ?> *</label>
						</th>
						<td>
							<input type="text" id="api_username" name="HC_settings[api_username]" 
								value="<?php echo esc_attr( isset( $settings['api_username'] ) ? $settings['api_username'] : '' ); ?>" 
								class="regular-text" placeholder="listmonk_admin" required>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="api_key"><?php esc_html_e( 'API Key / Password', 'hashconnect' ); ?> *</label>
						</th>
						<td>
							<input type="password" id="api_key" name="HC_settings[api_key]" 
								value="<?php echo esc_attr( isset( $settings['api_key'] ) ? $settings['api_key'] : ( isset( $settings['api_password'] ) ? $settings['api_password'] : '' ) ); ?>" 
								class="regular-text" required>
							<p class="description"><?php esc_html_e( 'Enter your user password OR the API secret key', 'hashconnect' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Connection Test', 'hashconnect' ); ?></th>
						<td>
							<button type="button" id="wplm-test-connection" class="button button-secondary">
								<?php esc_html_e( 'Test Connection', 'hashconnect' ); ?>
							</button>
							<span class="wplm-test-result" style="margin-left: 10px; font-weight: bold;"></span>
						</td>
					</tr>
				</table>

				<h3><?php esc_html_e( 'Webhook Settings', 'hashconnect' ); ?></h3>
				<table class="form-table">
					<tr>
						<th scope="row"><?php esc_html_e( 'Webhook URL', 'hashconnect' ); ?></th>
						<td>
							<code><?php echo esc_html( HC_Webhook_Handler::get_webhook_url() ); ?></code>
							<p class="description">
								<?php esc_html_e( '1. Go to your Listmonk Admin > Settings > Webhooks.', 'hashconnect' ); ?><br>
								<?php esc_html_e( '2. Add a new webhook with this URL.', 'hashconnect' ); ?><br>
								<?php esc_html_e( '3. Enable events like "subscriber.created", "campaign.sent".', 'hashconnect' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="webhook_secret"><?php esc_html_e( 'Webhook Secret (Advanced)', 'hashconnect' ); ?></label>
						</th>
						<td>
							<input type="text" id="webhook_secret" name="HC_settings[webhook_secret]" 
								value="<?php echo esc_attr( isset( $settings['webhook_secret'] ) ? $settings['webhook_secret'] : '' ); ?>" 
								class="regular-text">
							<p class="description"><?php esc_html_e( 'Only required if you are setting up external triggers.', 'hashconnect' ); ?></p>
						</td>
					</tr>
				</table>
			</div>

			<!-- Sync Settings Tab -->
			<div id="sync" class="wplm-tab-content">
				<h2><?php esc_html_e( 'Subscriber Sync Settings', 'hashconnect' ); ?></h2>

				<table class="form-table">
					<tr>
						<th scope="row"><?php esc_html_e( 'Manual Sync', 'hashconnect' ); ?></th>
						<td>
							<button type="button" id="wplm-sync-now" class="button button-primary">
								<?php esc_html_e( 'Sync All Subscribers Now', 'hashconnect' ); ?>
							</button>
							<p class="description">
								<?php esc_html_e( 'Manually fetch latest status from Listmonk and update WordPress.', 'hashconnect' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Auto-Sync', 'hashconnect' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="HC_settings[auto_sync_on_register]" value="1" 
									<?php checked( isset( $settings['auto_sync_on_register'] ) ? $settings['auto_sync_on_register'] : true ); ?>>
								<?php esc_html_e( 'Sync users on registration', 'hashconnect' ); ?>
							</label><br>
							<label>
								<input type="checkbox" name="HC_settings[auto_sync_on_update]" value="1" 
									<?php checked( isset( $settings['auto_sync_on_update'] ) ? $settings['auto_sync_on_update'] : true ); ?>>
								<?php esc_html_e( 'Sync users on profile update', 'hashconnect' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="default_list_id"><?php esc_html_e( 'Default List', 'hashconnect' ); ?></label>
						</th>
						<td>
							<?php
							$lists = HC_Listmonk_API::instance()->get_lists();
							if ( ! is_wp_error( $lists ) && ! empty( $lists ) ) :
								?>
								<select id="default_list_id" name="HC_settings[default_list_id]">
									<option value=""><?php esc_html_e( '-- Select a list --', 'hashconnect' ); ?></option>
									<?php foreach ( $lists as $list ) : ?>
										<option value="<?php echo esc_attr( $list['id'] ); ?>" 
											<?php selected( isset( $settings['default_list_id'] ) ? $settings['default_list_id'] : '', $list['id'] ); ?>>
											<?php echo esc_html( $list['name'] ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<p class="description"><?php esc_html_e( 'New WordPress users will be added to this list', 'hashconnect' ); ?></p>
							<?php else : ?>
								<p class="description"><?php esc_html_e( 'Please configure API connection first', 'hashconnect' ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="default_subscriber_status"><?php esc_html_e( 'Default Subscriber Status', 'hashconnect' ); ?></label>
						</th>
						<td>
							<select id="default_subscriber_status" name="HC_settings[default_subscriber_status]">
								<option value="enabled" <?php selected( isset( $settings['default_subscriber_status'] ) ? $settings['default_subscriber_status'] : 'confirmed', 'enabled' ); ?>>
									<?php esc_html_e( 'Enabled', 'hashconnect' ); ?>
								</option>
								<option value="blocklisted" <?php selected( isset( $settings['default_subscriber_status'] ) ? $settings['default_subscriber_status'] : 'confirmed', 'blocklisted' ); ?>>
									<?php esc_html_e( 'Blocklisted', 'hashconnect' ); ?>
								</option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Double Opt-in', 'hashconnect' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="HC_settings[enable_double_optin]" value="1" 
									<?php checked( isset( $settings['enable_double_optin'] ) ? $settings['enable_double_optin'] : false ); ?>>
								<?php esc_html_e( 'Require email confirmation for new subscriptions', 'hashconnect' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'GDPR-compliant subscription process', 'hashconnect' ); ?></p>
						</td>
					</tr>
				</table>
			</div>

			<!-- WooCommerce Tab -->
			<div id="woocommerce" class="wplm-tab-content">
				<h2><?php esc_html_e( 'WooCommerce Integration', 'hashconnect' ); ?></h2>

				<?php if ( class_exists( 'WooCommerce' ) ) : ?>
					<table class="form-table">
						<tr>
							<th scope="row"><?php esc_html_e( 'Enable Integration', 'hashconnect' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="HC_settings[woo_enable]" value="1" 
										<?php checked( isset( $settings['woo_enable'] ) ? $settings['woo_enable'] : false ); ?>>
									<?php esc_html_e( 'Enable WooCommerce integration', 'hashconnect' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="woo_list_id"><?php esc_html_e( 'Customer List', 'hashconnect' ); ?></label>
							</th>
							<td>
								<?php
								if ( ! is_wp_error( $lists ) && ! empty( $lists ) ) :
									?>
									<select id="woo_list_id" name="HC_settings[woo_list_id]">
										<option value=""><?php esc_html_e( '-- Select a list --', 'hashconnect' ); ?></option>
										<?php foreach ( $lists as $list ) : ?>
											<option value="<?php echo esc_attr( $list['id'] ); ?>" 
												<?php selected( isset( $settings['woo_list_id'] ) ? $settings['woo_list_id'] : '', $list['id'] ); ?>>
												<?php echo esc_html( $list['name'] ); ?>
											</option>
										<?php endforeach; ?>
									</select>
									<p class="description"><?php esc_html_e( 'WooCommerce customers will be added to this list', 'hashconnect' ); ?></p>
								<?php endif; ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Checkout Options', 'hashconnect' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="HC_settings[woo_subscribe_on_checkout]" value="1" 
										<?php checked( isset( $settings['woo_subscribe_on_checkout'] ) ? $settings['woo_subscribe_on_checkout'] : true ); ?>>
									<?php esc_html_e( 'Show subscription checkbox at checkout', 'hashconnect' ); ?>
								</label>
							</td>
						</tr>
					</table>
				<?php else : ?>
					<p><?php esc_html_e( 'WooCommerce is not installed or activated.', 'hashconnect' ); ?></p>
				<?php endif; ?>
			</div>

			<!-- Advanced Tab -->
			<div id="advanced" class="wplm-tab-content">
				<h2><?php esc_html_e( 'Advanced Settings', 'hashconnect' ); ?></h2>

				<table class="form-table">
					<tr>
						<th scope="row">
							<label for="items_per_page"><?php esc_html_e( 'Items Per Page', 'hashconnect' ); ?></label>
						</th>
						<td>
							<input type="number" id="items_per_page" name="HC_settings[items_per_page]" 
								value="<?php echo esc_attr( isset( $settings['items_per_page'] ) ? $settings['items_per_page'] : 20 ); ?>" 
								min="10" max="100" class="small-text">
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="cache_duration"><?php esc_html_e( 'Cache Duration (seconds)', 'hashconnect' ); ?></label>
						</th>
						<td>
							<input type="number" id="cache_duration" name="HC_settings[cache_duration]" 
								value="<?php echo esc_attr( isset( $settings['cache_duration'] ) ? $settings['cache_duration'] : 3600 ); ?>" 
								min="300" max="86400" class="small-text">
							<p class="description"><?php esc_html_e( 'How long to cache API responses (default: 3600 = 1 hour)', 'hashconnect' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Logging', 'hashconnect' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="HC_settings[enable_logging]" value="1" 
									<?php checked( isset( $settings['enable_logging'] ) ? $settings['enable_logging'] : false ); ?>>
								<?php esc_html_e( 'Enable debug logging', 'hashconnect' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Logs will be written to PHP error log', 'hashconnect' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Clear Cache', 'hashconnect' ); ?></th>
						<td>
							<button type="button" id="wplm-clear-cache" class="button">
								<?php esc_html_e( 'Clear All Cache', 'hashconnect' ); ?>
							</button>
							<p class="description"><?php esc_html_e( 'Force refresh of all cached Listmonk data', 'hashconnect' ); ?></p>
						</td>
					</tr>
				</table>

				<h3><?php esc_html_e( 'Maintenance Tools', 'hashconnect' ); ?></h3>
				<p class="description"><?php esc_html_e( 'These actions cleanup data in your Listmonk instance. Use with caution.', 'hashconnect' ); ?></p>
				
				<table class="form-table">
					<tr>
						<th scope="row"><?php esc_html_e( 'Cleanup Orphan Subscribers', 'hashconnect' ); ?></th>
						<td>
							<button type="button" id="wplm-cleanup-orphans" class="button">
								<?php esc_html_e( 'Remove Orphan Subscribers', 'hashconnect' ); ?>
							</button>
							<p class="description"><?php esc_html_e( 'Remove subscribers who are not in any list', 'hashconnect' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Cleanup Blocklisted', 'hashconnect' ); ?></th>
						<td>
							<button type="button" id="wplm-cleanup-blocklisted" class="button">
								<?php esc_html_e( 'Remove Blocklisted Subscribers', 'hashconnect' ); ?>
							</button>
							<p class="description"><?php esc_html_e( 'Permanently delete all blocklisted subscribers', 'hashconnect' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Cleanup Unconfirmed', 'hashconnect' ); ?></th>
						<td>
							<button type="button" id="wplm-cleanup-unconfirmed" class="button">
								<?php esc_html_e( 'Remove Unconfirmed Subscriptions', 'hashconnect' ); ?>
							</button>
							<p class="description"><?php esc_html_e( 'Remove subscriptions that were never confirmed (double opt-in pending)', 'hashconnect' ); ?></p>
						</td>
					</tr>
				</table>
			</div>
		</div>

		<?php submit_button(); ?>
	</form>
</div>

<script>
jQuery(document).ready(function($) {
	// Tab switching
	$('.nav-tab').on('click', function(e) {
		e.preventDefault();
		var tab = $(this).attr('href');
		
		$('.nav-tab').removeClass('nav-tab-active');
		$(this).addClass('nav-tab-active');
		
		$('.wplm-tab-content').removeClass('active');
		$(tab).addClass('active');
	});

	// Test connection
	$('#wplm-test-connection').on('click', function() {
		var $button = $(this);
		var $result = $('.wplm-test-result');
		
		$button.prop('disabled', true).text('<?php esc_html_e( 'Testing...', 'hashconnect' ); ?>');
		$result.html('');
		
		$.ajax({
			url: ajaxurl,
			method: 'POST',
			data: {
				action: 'HC_test_connection',
				nonce: wplmAdmin.nonce,
				api_url: $('#api_url').val(),
				api_username: $('#api_username').val(),
				api_key: $('#api_key').val()
			},
			success: function(response) {
				if (response.success) {
					$result.html('<span style="color: green;">✓ ' + response.data.message + '</span>');
				} else {
					$result.html('<span style="color: red;">✗ ' + response.data.message + '</span>');
				}
			},
			complete: function() {
				$button.prop('disabled', false).text('<?php esc_html_e( 'Test Connection', 'hashconnect' ); ?>');
			}
		});
	});

	// Clear cache
	$('#wplm-clear-cache').on('click', function() {
		var $button = $(this);
		$button.prop('disabled', true).text('<?php esc_html_e( 'Clearing...', 'hashconnect' ); ?>');
		
		$.ajax({
			url: ajaxurl,
			method: 'POST',
			data: {
				action: 'HC_clear_cache',
				nonce: wplmAdmin.nonce
			},
			success: function(response) {
				alert(response.data.message);
			},
			complete: function() {
				$button.prop('disabled', false).text('<?php esc_html_e( 'Clear All Cache', 'hashconnect' ); ?>');
			}
		});
	});

	// Maintenance: Cleanup orphan subscribers
	$('#wplm-cleanup-orphans').on('click', function() {
		if (!confirm('<?php esc_html_e( 'Are you sure you want to remove all orphan subscribers (not in any list)? This cannot be undone.', 'hashconnect' ); ?>')) {
			return;
		}
		
		var $button = $(this);
		$button.prop('disabled', true).text('<?php esc_html_e( 'Cleaning...', 'hashconnect' ); ?>');
		
		$.ajax({
			url: ajaxurl,
			method: 'POST',
			data: {
				action: 'HC_cleanup_subscribers',
				nonce: wplmAdmin.nonce,
				type: 'orphan'
			},
			success: function(response) {
				if (response.success) {
					alert('<?php esc_html_e( 'Orphan subscribers removed successfully!', 'hashconnect' ); ?>');
				} else {
					alert(response.data.message);
				}
			},
			error: function() {
				alert('<?php esc_html_e( 'An error occurred', 'hashconnect' ); ?>');
			},
			complete: function() {
				$button.prop('disabled', false).text('<?php esc_html_e( 'Remove Orphan Subscribers', 'hashconnect' ); ?>');
			}
		});
	});

	// Maintenance: Cleanup blocklisted subscribers
	$('#wplm-cleanup-blocklisted').on('click', function() {
		if (!confirm('<?php esc_html_e( 'Are you sure you want to permanently delete all blocklisted subscribers? This cannot be undone.', 'hashconnect' ); ?>')) {
			return;
		}
		
		var $button = $(this);
		$button.prop('disabled', true).text('<?php esc_html_e( 'Cleaning...', 'hashconnect' ); ?>');
		
		$.ajax({
			url: ajaxurl,
			method: 'POST',
			data: {
				action: 'HC_cleanup_subscribers',
				nonce: wplmAdmin.nonce,
				type: 'blocklisted'
			},
			success: function(response) {
				if (response.success) {
					alert('<?php esc_html_e( 'Blocklisted subscribers removed successfully!', 'hashconnect' ); ?>');
				} else {
					alert(response.data.message);
				}
			},
			error: function() {
				alert('<?php esc_html_e( 'An error occurred', 'hashconnect' ); ?>');
			},
			complete: function() {
				$button.prop('disabled', false).text('<?php esc_html_e( 'Remove Blocklisted Subscribers', 'hashconnect' ); ?>');
			}
		});
	});

	// Maintenance: Cleanup unconfirmed subscriptions
	$('#wplm-cleanup-unconfirmed').on('click', function() {
		if (!confirm('<?php esc_html_e( 'Are you sure you want to remove all unconfirmed subscriptions? This cannot be undone.', 'hashconnect' ); ?>')) {
			return;
		}
		
		var $button = $(this);
		$button.prop('disabled', true).text('<?php esc_html_e( 'Cleaning...', 'hashconnect' ); ?>');
		
		$.ajax({
			url: ajaxurl,
			method: 'POST',
			data: {
				action: 'HC_cleanup_unconfirmed',
				nonce: wplmAdmin.nonce
			},
			success: function(response) {
				if (response.success) {
					alert('<?php esc_html_e( 'Unconfirmed subscriptions removed successfully!', 'hashconnect' ); ?>');
				} else {
					alert(response.data.message);
				}
			},
			error: function() {
				alert('<?php esc_html_e( 'An error occurred', 'hashconnect' ); ?>');
			},
			complete: function() {
				$button.prop('disabled', false).text('<?php esc_html_e( 'Remove Unconfirmed Subscriptions', 'hashconnect' ); ?>');
			}
		});
	});
});
</script>
