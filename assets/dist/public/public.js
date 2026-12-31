(function($) {
    'use strict';

    $(document).ready(function() {
        initSubscriptionForms();
    });

    function initSubscriptionForms() {
        // $('.ccspmailer_pf_subscription_form_side form').on('submit', function(e) {
        //     e.preventDefault();

        $('.ccspmailer_pf_subscription_form_side form, .ccspmailer_pf_subscription_form form').on('submit', function(e) {
                 e.preventDefault();

            var $form = $(this);
            var $btn = $form.find('.ccspmailer_pf_btn');
            var $btnText = $btn.find('.ccspmailer_pf_btn_text');
            var $btnLoading = $btn.find('.ccspmailer_pf_btn_loading');
            var $messages = $form.find('.ccspmailer_pf_form_messages');

            // Clear previous messages
            $messages.empty().hide();

            // Validate form
            if (!validateSubscriptionForm($form)) {
                $messages.show();
                return false;
            }

            // Show loading state
            $btn.prop('disabled', true);
            $btnText.hide();
            $btnLoading.css('display', 'inline-flex');

            // Prepare form data
            var formData = {
                action: 'ccspmailer_subscribe',
                email: $form.find('input[name="email"]').val(),
                first_name: $form.find('input[name="first_name"]').val() || '',
                last_name: $form.find('input[name="last_name"]').val() || '',
                lists: [],
                ccspmailer_nonce: $form.find('input[name="ccspmailer_nonce"]').val()
            };

            $form.find('input[name="lists[]"]').each(function() {
                formData.lists.push($(this).val());
            });

            // Helper to perform AJAX POST
            function doAjaxSend(fd) {
                $.post(ccspmailer_ajax.ajax_url, fd)
                    .done(function(response) {
                        if (typeof response === 'object' && response !== null) {
                            if (response.success) {
                                showMessage($messages, 'success', typeof response.data === 'string' ? response.data : 'Subscription successful!');
                                $form[0].reset();
                                var redirectUrl = $form.find('input[name="redirect_url"]').val();
                                if (redirectUrl) {
                                    setTimeout(function() {
                                        window.location.href = redirectUrl;
                                    }, 2000);
                                }
                            } else {
                                showMessage($messages, 'error', typeof response.data === 'string' ? response.data : 'There was an error. Please try again.');
                            }
                        } else {
                            showMessage($messages, 'error', 'Unexpected response. Please try again.');
                        }
                        $messages.show()[0].scrollIntoView({behavior: "smooth"});
                    })
                    .fail(function() {
                        showMessage($messages, 'error', 'An error occurred. Please try again.');
                        $messages.show()[0].scrollIntoView({behavior: "smooth"});
                    })
                    .always(function() {
                        $btn.prop('disabled', false);
                        $btnText.show();
                        $btnLoading.hide();
                    });
            }

            // If reCAPTCHA enabled, request token before sending
            if (ccspmailer_ajax.recaptcha_enabled && ccspmailer_ajax.recaptcha_site_key) {
                if (typeof grecaptcha === 'undefined' || !grecaptcha || !grecaptcha.execute) {
                    showMessage($messages, 'error', 'reCAPTCHA is not available. Please try again later.');
                    $btn.prop('disabled', false);
                    $btnText.show();
                    $btnLoading.hide();
                    return false;
                }
                grecaptcha.ready(function() {
                    try {
                        grecaptcha.execute(ccspmailer_ajax.recaptcha_site_key, {action: 'subscribe'}).then(function(token) {
                            formData['g-recaptcha-response'] = token;
                            doAjaxSend(formData);
                        }).catch(function() {
                            showMessage($messages, 'error', 'reCAPTCHA failed. Please try again.');
                            $btn.prop('disabled', false);
                            $btnText.show();
                            $btnLoading.hide();
                        });
                    } catch (e) {
                        showMessage($messages, 'error', 'reCAPTCHA failed. Please try again.');
                        $btn.prop('disabled', false);
                        $btnText.show();
                        $btnLoading.hide();
                    }
                });
            } else {
                // No reCAPTCHA required; send directly
                doAjaxSend(formData);
            }

        });
    }

    function validateSubscriptionForm($form) {
        var isValid = true;
        var $firstName = $form.find('input[name="first_name"]');
        var $lastName = $form.find('input[name="last_name"]');
        var $email = $form.find('input[name="email"]');
        var $gdprConsent = $form.find('input[name="gdpr_consent"]');
        $form.find('.ccspmailer_pf_form_input').removeClass('error');

        if (!$firstName.val().trim()) {
            $firstName.addClass('error');
            showMessage($form.find('.ccspmailer_pf_form_messages'), 'error', 'Please enter your first name. 3-40 chars.');
            isValid = false;
        }
        if (!$lastName.val().trim()) {
            $lastName.addClass('error');
            showMessage($form.find('.ccspmailer_pf_form_messages'), 'error', 'Please enter your last name. 3-40 chars.');
            isValid = false;
        }
        if (!$email.val().trim()) {
            $email.addClass('error');
            showMessage($form.find('.ccspmailer_pf_form_messages'), 'error', 'Please enter your email address.');
            isValid = false;
        } else if (!isValidEmail($email.val())) {
            $email.addClass('error');
            showMessage($form.find('.ccspmailer_pf_form_messages'), 'error', 'Please enter a valid email address.');
            isValid = false;
        }
        if ($gdprConsent.length && !$gdprConsent.is(':checked')) {
            showMessage($form.find('.ccspmailer_pf_form_messages'), 'error', 'Please accept the privacy policy to continue.');
            isValid = false;
        }
        return isValid;
    }

    function isValidEmail(email) {
        var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    function showMessage($container, type, message) {
        var messageClass = type === 'success' ? 'ccspmailer_pf_form_messages success' : 'ccspmailer_pf_form_messages error';
        var $message = $('<div class="ccspmailer_pf_form_messages ' + messageClass + '">' + message + '</div>');
        $container.html($message).show();
        if (type === 'success') {
            setTimeout(function() {
                $message.fadeOut();
            }, 5000);
        }
    }

})(jQuery);