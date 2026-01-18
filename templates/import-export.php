<?php
/**
 * Import/Export Page Template (Placeholder)
 *
 * @package WP_Listmonk_Bridge
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="wrap wplm-admin-page">
	<h1><?php esc_html_e( 'Import / Export Subscribers', 'hashconnect' ); ?></h1>

	<div class="wplm-dashboard-grid">
		<div class="wplm-dashboard-panel">
			<h2><?php esc_html_e( 'Import from CSV', 'hashconnect' ); ?></h2>
			<p><?php esc_html_e( 'Upload a CSV file to import subscribers to Listmonk.', 'hashconnect' ); ?></p>
			<p class="description"><?php esc_html_e( 'CSV must contain an "email" column. Optional: "name" column.', 'hashconnect' ); ?></p>
			<form method="post" enctype="multipart/form-data" id="wplm-import-form">
				<?php wp_nonce_field( 'HC_admin_nonce', 'HC_nonce' ); ?>
				<input type="file" name="csv_file" accept=".csv" required>
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Import', 'hashconnect' ); ?></button>
			</form>
		</div>

		<div class="wplm-dashboard-panel">
			<h2><?php esc_html_e( 'Export to CSV', 'hashconnect' ); ?></h2>
			<p><?php esc_html_e( 'Download all subscribers as a CSV file.', 'hashconnect' ); ?></p>
			<button type="button" id="wplm-export-subscribers" class="button button-primary">
				<?php esc_html_e( 'Export Subscribers', 'hashconnect' ); ?>
			</button>
		</div>
	</div>
</div>
