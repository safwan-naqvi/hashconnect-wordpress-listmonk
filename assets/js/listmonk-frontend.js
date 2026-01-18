/**
 * WP Listmonk Bridge - Frontend JavaScript
 */

(function ($) {
    'use strict';

    // Handle subscription form submission
    $('.wplm-subscription-form, .wplm-form[data-action="unsubscribe"]').on('submit', function (e) {
        e.preventDefault();

        var $form = $(this);
        var $button = $form.find('.wplm-submit-button, button[type="submit"]');
        var $messages = $form.find('.wplm-form-messages');
        var $buttonText = $button.find('.wplm-button-text');
        var $buttonLoading = $button.find('.wplm-button-loading');

        // Get form data
        var formData = {
            action: 'wplm_subscribe',
            nonce: $form.find('[name="wplm_nonce"]').val(),
            email: $form.find('[name="email"]').val(),
            name: $form.find('[name="name"]').val() || '',
            list_id: $form.data('list-id') || $form.find('[name="list_id"]').val()
        };

        // Validate email
        if (!formData.email || !isValidEmail(formData.email)) {
            showMessage($messages, wplmFrontend.i18n.invalidEmail, 'error');
            return;
        }

        // Disable button and show loading
        $button.prop('disabled', true);
        if ($buttonText.length && $buttonLoading.length) {
            $buttonText.hide();
            $buttonLoading.show();
        } else {
            $button.data('original-text', $button.text());
            $button.text(wplmFrontend.i18n.submitting);
        }

        // Clear previous messages
        $messages.removeClass('show success error').html('');

        // Submit via AJAX
        $.ajax({
            url: wplmFrontend.ajaxUrl,
            method: 'POST',
            data: formData,
            success: function (response) {
                if (response.success) {
                    showMessage($messages, response.data.message, 'success');
                    $form[0].reset();

                    // Redirect if specified
                    var redirect = $form.data('redirect');
                    if (redirect) {
                        setTimeout(function () {
                            window.location.href = redirect;
                        }, 2000);
                    }
                } else {
                    showMessage($messages, response.data.message || wplmFrontend.i18n.error, 'error');
                }
            },
            error: function () {
                showMessage($messages, wplmFrontend.i18n.error, 'error');
            },
            complete: function () {
                // Re-enable button
                $button.prop('disabled', false);
                if ($buttonText.length && $buttonLoading.length) {
                    $buttonText.show();
                    $buttonLoading.hide();
                } else {
                    $button.text($button.data('original-text') || wplmFrontend.i18n.submit);
                }
            }
        });
    });

    /**
     * Show message in form
     */
    function showMessage($container, message, type) {
        $container
            .addClass('show ' + type)
            .html('<p>' + message + '</p>');

        // Auto-hide after 5 seconds
        setTimeout(function () {
            $container.removeClass('show');
        }, 5000);
    }

    /**
     * Validate email format
     */
    function isValidEmail(email) {
        var regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return regex.test(email);
    }

})(jQuery);
