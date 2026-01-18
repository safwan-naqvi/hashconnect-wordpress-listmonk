<?php
/**
 * Dashboard Template
 *
 * @package WP_Listmonk_Bridge
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$api = HC_Listmonk_API::instance();

// Get quick stats from Listmonk dashboard API
$lists_count = 0;
$subscribers_count = 0;
$campaigns_count = 0;
$messages_sent = 0;

// Use the dashboard counts endpoint for efficient stats retrieval
$dashboard_counts = $api->get_dashboard_counts();

if ( ! is_wp_error( $dashboard_counts ) ) {
	// Extract counts with correct structure
	$lists_count       = isset( $dashboard_counts['lists']['total'] ) ? intval( $dashboard_counts['lists']['total'] ) : 0;
	$subscribers_count = isset( $dashboard_counts['subscribers']['total'] ) ? intval( $dashboard_counts['subscribers']['total'] ) : 0;
	$campaigns_count   = isset( $dashboard_counts['campaigns']['total'] ) ? intval( $dashboard_counts['campaigns']['total'] ) : 0;
	$messages_sent     = isset( $dashboard_counts['messages'] ) ? intval( $dashboard_counts['messages'] ) : 0;
}
?>

<div class="wrap wplm-admin-page wplm-dashboard">
	<h1><?php esc_html_e( 'Listmonk Dashboard', 'hashconnect' ); ?></h1>

	<?php if ( ! WPLM()->is_configured() ) : ?>
		<div class="notice notice-warning">
			<p>
				<strong><?php esc_html_e( 'Welcome to WP Listmonk Bridge!', 'hashconnect' ); ?></strong><br>
				<?php
				printf(
					/* translators: %s: Settings page URL */
					__( 'Please <a href="%s">configure your API credentials</a> to get started.', 'hashconnect' ),
					esc_url( admin_url( 'admin.php?page=hashconnect-settings' ) )
				);
				?>
			</p>
		</div>
	<?php else : ?>

		<!-- Quick Stats -->
		<div class="wplm-stats-grid">
			<div class="wplm-stat-card">
				<div class="wplm-stat-icon">📊</div>
				<div class="wplm-stat-content">
					<div class="wplm-stat-value"><?php echo esc_html( number_format_i18n( $lists_count ) ); ?></div>
					<div class="wplm-stat-label"><?php esc_html_e( 'Lists', 'hashconnect' ); ?></div>
				</div>
			</div>

			<div class="wplm-stat-card">
				<div class="wplm-stat-icon">👥</div>
				<div class="wplm-stat-content">
					<div class="wplm-stat-value"><?php echo esc_html( number_format_i18n( $subscribers_count ) ); ?></div>
					<div class="wplm-stat-label"><?php esc_html_e( 'Subscribers', 'hashconnect' ); ?></div>
				</div>
			</div>

			<div class="wplm-stat-card">
				<div class="wplm-stat-icon">📧</div>
				<div class="wplm-stat-content">
					<div class="wplm-stat-value"><?php echo esc_html( number_format_i18n( $campaigns_count ) ); ?></div>
					<div class="wplm-stat-label"><?php esc_html_e( 'Campaigns', 'hashconnect' ); ?></div>
				</div>
			</div>

			<div class="wplm-stat-card">
				<div class="wplm-stat-icon">✉️</div>
				<div class="wplm-stat-content">
					<div class="wplm-stat-value"><?php echo esc_html( number_format_i18n( $messages_sent ) ); ?></div>
					<div class="wplm-stat-label"><?php esc_html_e( 'Messages Sent', 'hashconnect' ); ?></div>
				</div>
			</div>
		</div>

		<!-- Action Buttons -->
		<div class="wplm-action-buttons">
			<button type="button" id="wplm-bulk-sync" class="button button-primary button-hero">
				<?php esc_html_e( 'Sync All WordPress Users', 'hashconnect' ); ?>
			</button>
			<button type="button" id="wplm-clear-all-cache" class="button button-secondary button-hero">
				<?php esc_html_e( 'Clear Cache', 'hashconnect' ); ?>
			</button>
		</div>

		<div id="wplm-bulk-sync-results" class="wplm-sync-results" style="display:none;"></div>

		<!-- Recent Activity -->
		<div class="wplm-dashboard-grid">
			<div class="wplm-dashboard-panel">
				<h2><?php esc_html_e( 'Quick Actions', 'hashconnect' ); ?></h2>
				<ul class="wplm-quick-links">
					<li>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=hashconnect-subscribers' ) ); ?>">
							<?php esc_html_e( 'Manage Subscribers', 'hashconnect' ); ?> →
						</a>
					</li>
					<li>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=hashconnect-campaigns' ) ); ?>">
							<?php esc_html_e( 'Create Campaign', 'hashconnect' ); ?> →
						</a>
					</li>
					<li>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=hashconnect-lists' ) ); ?>">
							<?php esc_html_e( 'Manage Lists', 'hashconnect' ); ?> →
						</a>
					</li>
					<li>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=hashconnect-analytics' ) ); ?>">
							<?php esc_html_e( 'View Analytics', 'hashconnect' ); ?> →
						</a>
					</li>
					<li>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=hashconnect-import-export' ) ); ?>">
							<?php esc_html_e( 'Import/Export', 'hashconnect' ); ?> →
						</a>
					</li>
				</ul>
			</div>

			<div class="wplm-dashboard-panel">
				<h2><?php esc_html_e( 'System Status', 'hashconnect' ); ?></h2>
				<table class="wplm-status-table">
					<tr>
						<td><?php esc_html_e( 'API Connection:', 'hashconnect' ); ?></td>
						<td><span class="wplm-status-badge wplm-status-success">✓ <?php esc_html_e( 'Connected', 'hashconnect' ); ?></span></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Auto-Sync:', 'hashconnect' ); ?></td>
						<td>
							<?php if ( WPLM()->get_option( 'auto_sync_on_register', true ) ) : ?>
								<span class="wplm-status-badge wplm-status-success">✓ <?php esc_html_e( 'Enabled', 'hashconnect' ); ?></span>
							<?php else : ?>
								<span class="wplm-status-badge wplm-status-warning">○ <?php esc_html_e( 'Disabled', 'hashconnect' ); ?></span>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'WooCommerce:', 'hashconnect' ); ?></td>
						<td>
							<?php if ( class_exists( 'WooCommerce' ) && WPLM()->get_option( 'woo_enable', false ) ) : ?>
								<span class="wplm-status-badge wplm-status-success">✓ <?php esc_html_e( 'Integrated', 'hashconnect' ); ?></span>
							<?php else : ?>
								<span class="wplm-status-badge wplm-status-inactive">– <?php esc_html_e( 'Not Active', 'hashconnect' ); ?></span>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Webhook URL:', 'hashconnect' ); ?></td>
						<td><code style="font-size: 11px;"><?php echo esc_html( HC_Webhook_Handler::get_webhook_url() ); ?></code></td>
					</tr>
				</table>
			</div>
		</div>

		<!-- Documentation -->
		<div class="wplm-dashboard-panel">
			<h2><?php esc_html_e( 'Getting Started', 'hashconnect' ); ?></h2>
			<div class="wplm-docs-grid">
				<div class="wplm-doc-item">
					<h3><?php esc_html_e( '📋 Shortcodes', 'hashconnect' ); ?></h3>
					<p><?php esc_html_e( 'Add subscription forms to your pages:', 'hashconnect' ); ?></p>
					<code>[listmonk_subscribe list_id="1" title="Subscribe"]</code>
				</div>
				<div class="wplm-doc-item">
					<h3><?php esc_html_e( '🔗 Webhook Setup', 'hashconnect' ); ?></h3>
					<p><?php esc_html_e( 'Configure in Listmonk Settings > Webhooks', 'hashconnect' ); ?></p>
					<code><?php echo esc_html( HC_Webhook_Handler::get_webhook_url() ); ?></code>
				</div>
			</div>
		</div>

	<?php endif; ?>
</div>

<script>
jQuery(document).ready(function($) {
	// Bulk sync
	$('#wplm-bulk-sync').on('click', function() {
		if (!confirm(wplmAdmin.i18n.confirmSync)) {
			return;
		}

		var $button = $(this);
		var $results = $('#wplm-bulk-sync-results');
		
		$button.prop('disabled', true).text(wplmAdmin.i18n.syncing);
		$results.show().html('<p><?php esc_html_e( 'Syncing users... This may take a while.', 'hashconnect' ); ?></p>');
		
		$.ajax({
			url: wplmAdmin.ajaxUrl,
			method: 'POST',
			data: {
				action: 'HC_bulk_sync',
				nonce: wplmAdmin.nonce
			},
			success: function(response) {
				if (response.success) {
					$results.html('<div class="notice notice-success"><p>' + response.data.message + '</p></div>');
				} else {
					$results.html('<div class="notice notice-error"><p>' + response.data.message + '</p></div>');
				}
			},
			error: function() {
				$results.html('<div class="notice notice-error"><p><?php esc_html_e( 'An error occurred during sync', 'hashconnect' ); ?></p></div>');
			},
			complete: function() {
				$button.prop('disabled', false).text('<?php esc_html_e( 'Sync All WordPress Users', 'hashconnect' ); ?>');
			}
		});
	});

	// Clear cache
	$('#wplm-clear-all-cache').on('click', function() {
		var $button = $(this);
		$button.prop('disabled', true).text('<?php esc_html_e( 'Clearing...', 'hashconnect' ); ?>');
		
		$.ajax({
			url: wplmAdmin.ajaxUrl,
			method: 'POST',
			data: {
				action: 'HC_clear_cache',
				nonce: wplmAdmin.nonce
			},
			success: function(response) {
				alert(response.data.message);
				location.reload();
			},
			complete: function() {
				$button.prop('disabled', false).text('<?php esc_html_e( 'Clear Cache', 'hashconnect' ); ?>');
			}
		});
	});
});
</script>
