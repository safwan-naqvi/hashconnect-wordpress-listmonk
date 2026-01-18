/**
 * WP Listmonk Bridge - Admin JavaScript
 */

(function ($) {
	'use strict';

	// Add test connection AJAX handler
	$(document).on('click', '#wplm-test-connection', function () {
		// Handled inline in settings template
	});

	// Add clear cache AJAX handler  
	$(document).on('click', '#wplm-clear-cache, #wplm-clear-all-cache', function () {
		// Handled inline in templates
	});

	// Bulk Sync Handler
	$(document).on('click', '#wplm-sync-all, #wplm-sync-now', function (e) {
		e.preventDefault();
		var $button = $(this);
		var originalText = $button.text();

		if (!confirm(wplmAdmin.i18n.confirmSync)) {
			return false;
		}

		$button.prop('disabled', true).text(wplmAdmin.i18n.syncing);

		$.ajax({
			url: wplmAdmin.ajaxUrl,
			method: 'POST',
			data: {
				action: 'wplm_bulk_sync',
				nonce: wplmAdmin.nonce
			},
			success: function (response) {
				if (response.success) {
					alert(response.data.message);
					if (window.location.href.indexOf('page=wp-listmonk-bridge-subscribers') > -1) {
						location.reload();
					}
				} else {
					alert(response.data.message || wplmAdmin.i18n.error);
				}
			},
			error: function () {
				alert(wplmAdmin.i18n.error);
			},
			complete: function () {
				$button.prop('disabled', false).text(originalText);
			}
		});
	});

	// Single User Sync Handler
	$(document).on('click', '.wplm-sync-user', function (e) {
		e.preventDefault();
		var $button = $(this);
		var userId = $button.data('user-id');
		var originalText = $button.text();

		$button.prop('disabled', true).text('...');

		$.ajax({
			url: wplmAdmin.ajaxUrl,
			method: 'POST',
			data: {
				action: 'wplm_sync_single_user',
				user_id: userId,
				nonce: wplmAdmin.nonce
			},
			success: function (response) {
				if (response.success) {
					// Update status badge row if possible, or just alert
					// Ideally finding the row and updating badge
					var $row = $button.closest('tr');
					$row.find('.wplm-status-badge')
						.removeClass('wplm-status-inactive')
						.addClass('wplm-status-success')
						.text('Synced');

					alert(response.data.message);
				} else {
					alert(response.data.message || wplmAdmin.i18n.error);
				}
			},
			error: function () {
				alert(wplmAdmin.i18n.error);
			},
			complete: function () {
				$button.prop('disabled', false).text(originalText);
			}
		});
	});

	// Confirm delete actions
	$('.delete-action').on('click', function (e) {
		if (!confirm(wplmAdmin.i18n.confirmDelete)) {
			e.preventDefault();
			return false;
		}
	});

})(jQuery);
