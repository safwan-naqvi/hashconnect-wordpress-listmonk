<?php
/**
 * Analytics Page Template
 *
 * @package WP_Listmonk_Bridge
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$api = HC_Listmonk_API::instance();
$analytics = $api->get_campaign_analytics( 'overview' );
?>

<div class="wrap wplm-admin-page">
	<h1><?php esc_html_e( 'Analytics', 'hashconnect' ); ?></h1>
	<p><?php esc_html_e( 'Campaign Performance Overview', 'hashconnect' ); ?></p>

	<?php if ( is_wp_error( $analytics ) ) : ?>
		<?php
		$error_message = $analytics->get_error_message();
		// Check if it's a "missing fields" error which typically means no campaigns exist
		if ( strpos( $error_message, 'Missing field' ) !== false || strpos( $error_message, 'id' ) !== false ) :
			?>
			<div class="notice notice-info">
				<p>
					<strong><?php esc_html_e( 'No Campaign Data Available', 'hashconnect' ); ?></strong>
				</p>
				<p>
					<?php esc_html_e( 'You haven\'t created any campaigns yet. Campaign analytics will appear here once you create and send your first campaign in Listmonk.', 'hashconnect' ); ?>
				</p>
				<p>
					<?php
					$api_url = HC()->get_option( 'api_url' );
					if ( $api_url ) :
						?>
						<a href="<?php echo esc_url( rtrim( $api_url, '/' ) . '/campaigns' ); ?>" class="button button-primary" target="_blank">
							<?php esc_html_e( 'Create Campaign in Listmonk', 'hashconnect' ); ?>
						</a>
					<?php endif; ?>
				</p>
			</div>
		<?php else : ?>
			<div class="notice notice-error">
				<p>
					<strong><?php esc_html_e( 'Error Loading Analytics', 'hashconnect' ); ?></strong>
				</p>
				<p><?php echo esc_html( $error_message ); ?></p>
			</div>
		<?php endif; ?>
	<?php else : ?>

		<div class="wplm-analytics-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin: 20px 0;">
			<!-- Total Views -->
			<div class="wplm-stat-card" style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
				<div style="font-size: 14px; color: #666; margin-bottom: 8px;">
					<?php esc_html_e( 'Total Views', 'hashconnect' ); ?>
				</div>
				<div style="font-size: 32px; font-weight: bold; color: #0073aa;">
					<?php echo esc_html( isset( $analytics['views'] ) ? number_format_i18n( $analytics['views'] ) : '0' ); ?>
				</div>
			</div>

			<!-- Total Clicks -->
			<div class="wplm-stat-card" style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
				<div style="font-size: 14px; color: #666; margin-bottom: 8px;">
					<?php esc_html_e( 'Total Clicks', 'hashconnect' ); ?>
				</div>
				<div style="font-size: 32px; font-weight: bold; color: #00a32a;">
					<?php echo esc_html( isset( $analytics['clicks'] ) ? number_format_i18n( $analytics['clicks'] ) : '0' ); ?>
				</div>
			</div>

			<!-- Click Rate -->
			<div class="wplm-stat-card" style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
				<div style="font-size: 14px; color: #666; margin-bottom: 8px;">
					<?php esc_html_e( 'Click Rate', 'hashconnect' ); ?>
				</div>
				<div style="font-size: 32px; font-weight: bold; color: #1d2327;">
					<?php
					$click_rate = 0;
					if ( isset( $analytics['views'] ) && $analytics['views'] > 0 && isset( $analytics['clicks'] ) ) {
						$click_rate = round( ( $analytics['clicks'] / $analytics['views'] ) * 100, 2 );
					}
					echo esc_html( $click_rate . '%' );
					?>
				</div>
			</div>

			<!-- Bounces -->
			<div class="wplm-stat-card" style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
				<div style="font-size: 14px; color: #666; margin-bottom: 8px;">
					<?php esc_html_e( 'Total Bounces', 'hashconnect' ); ?>
				</div>
				<div style="font-size: 32px; font-weight: bold; color: #d63638;">
					<?php echo esc_html( isset( $analytics['bounces'] ) ? number_format_i18n( $analytics['bounces'] ) : '0' ); ?>
				</div>
			</div>
		</div>

		<!-- Campaign-wise Statistics -->
		<h2 style="margin-top: 40px;"><?php esc_html_e( 'Recent Campaign Performance', 'hashconnect' ); ?></h2>
		
		<?php
		$campaigns = $api->get_campaigns( array( 'per_page' => 10, 'order' => 'desc' ) );
		if ( ! is_wp_error( $campaigns ) && isset( $campaigns['results'] ) && ! empty( $campaigns['results'] ) ) :
		?>
			<table class="wp-list-table widefat fixed striped" style="margin-top: 20px;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Campaign', 'hashconnect' ); ?></th>
						<th><?php esc_html_e( 'Sent', 'hashconnect' ); ?></th>
						<th><?php esc_html_e( 'Views', 'hashconnect' ); ?></th>
						<th><?php esc_html_e( 'Clicks', 'hashconnect' ); ?></th>
						<th><?php esc_html_e( 'Bounces', 'hashconnect' ); ?></th>
						<th><?php esc_html_e( 'Status', 'hashconnect' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $campaigns['results'] as $campaign ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $campaign['name'] ); ?></strong></td>
							<td><?php echo esc_html( isset( $campaign['sent'] ) ? number_format_i18n( $campaign['sent'] ) : '0' ); ?></td>
							<td><?php echo esc_html( isset( $campaign['views'] ) ? number_format_i18n( $campaign['views'] ) : '0' ); ?></td>
							<td><?php echo esc_html( isset( $campaign['clicks'] ) ? number_format_i18n( $campaign['clicks'] ) : '0' ); ?></td>
							<td><?php echo esc_html( isset( $campaign['bounces'] ) ? number_format_i18n( $campaign['bounces'] ) : '0' ); ?></td>
							<td>
								<span class="wplm-status-badge wplm-status-<?php echo esc_attr( strtolower( $campaign['status'] ) ); ?>">
									<?php echo esc_html( ucfirst( $campaign['status'] ) ); ?>
								</span>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php else : ?>
			<p><?php esc_html_e( 'No campaign data available.', 'hashconnect' ); ?></p>
		<?php endif; ?>

	<?php endif; ?>
</div>
