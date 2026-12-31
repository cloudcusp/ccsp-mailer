(function($) {
    'use strict';

    $(document).ready(function() {
        initForm5Subscription();
    });

    function initForm5Subscription() {
        $('.ccsp_form5_container form.ccsp_form5_form').on('submit', function(e) {
            e.preventDefault();

            var $form = $(this);
            var $btn = $form.find('.ccsp_form5_btn');
            var $btnText = $btn.find('.ccsp_form5_btn_text');
            var $btnLoading = $btn.find('.ccsp_form5_btn_loading');
            var $messages = $form.find('.ccsp_form5_form_messages');

            $messages.empty().hide();

            if (!validateForm5($form)) {
                $messages.show();
                return false;
            }

            $btn.prop('disabled', true);
            $btnText.hide();
            $btnLoading.css('display', 'inline-flex');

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

            function doAjaxSend(fd) {
                $.post(ccspmailer_ajax.ajax_url, fd)
                    .done(function(response) {
                        if (typeof response === 'object' && response !== null) {
                            if (response.success) {
                                showForm5Msg($messages, 'success', typeof response.data === 'string' ? response.data : 'Subscription successful!');
                                $form[0].reset();
                                var redirectUrl = $form.find('input[name="redirect_url"]').val();
                                if (redirectUrl) {
                                    setTimeout(function() { window.location.href = redirectUrl; }, 2000);
                                }
                            } else {
                                showForm5Msg($messages, 'error', typeof response.data === 'string' ? response.data : 'There was an error. Please try again.');
                            }
                        } else {
                            showForm5Msg($messages, 'error', 'Unexpected response. Please try again.');
                        }
                        $messages.show()[0].scrollIntoView({ behavior: 'smooth' });
                    })
                    .fail(function() {
                        showForm5Msg($messages, 'error', 'An error occurred. Please try again.');
                        $messages.show()[0].scrollIntoView({ behavior: 'smooth' });
                    })
                    .always(function() {
                        $btn.prop('disabled', false);
                        $btnText.show();
                        $btnLoading.hide();
                    });
            }

            if (ccspmailer_ajax.recaptcha_enabled && ccspmailer_ajax.recaptcha_site_key) {
                if (typeof grecaptcha === 'undefined' || !grecaptcha || !grecaptcha.execute) {
                    showForm5Msg($messages, 'error', 'reCAPTCHA is not available. Please try again later.');
                    $btn.prop('disabled', false);
                    $btnText.show();
                    $btnLoading.hide();
                    return false;
                }
                grecaptcha.ready(function() {
                    try {
                        grecaptcha.execute(ccspmailer_ajax.recaptcha_site_key, { action: 'subscribe' }).then(function(token) {
                            formData['g-recaptcha-response'] = token;
                            doAjaxSend(formData);
                        }).catch(function() {
                            showForm5Msg($messages, 'error', 'reCAPTCHA failed. Please try again.');
                            $btn.prop('disabled', false);
                            $btnText.show();
                            $btnLoading.hide();
                        });
                    } catch (e) {
                        showForm5Msg($messages, 'error', 'reCAPTCHA failed. Please try again.');
                        $btn.prop('disabled', false);
                        $btnText.show();
                        $btnLoading.hide();
                    }
                });
            } else {
                doAjaxSend(formData);
            }
        });
    }

    function validateForm5($form) {
        var isValid = true;
        var $firstName = $form.find('input[name="first_name"]');
        var $lastName = $form.find('input[name="last_name"]');
        var $email = $form.find('input[name="email"]');
        var $gdpr = $form.find('input[name="gdpr_consent"]');

        $form.find('.ccsp_form5_input').removeClass('error');

        if ($firstName.length && !$firstName.val().trim()) {
            $firstName.addClass('error');
            showForm5Msg($form.find('.ccsp_form5_form_messages'), 'error', 'Please enter your first name (3-40 characters).');
            isValid = false;
        }
        if ($lastName.length && !$lastName.val().trim()) {
            $lastName.addClass('error');
            showForm5Msg($form.find('.ccsp_form5_form_messages'), 'error', 'Please enter your last name (3-40 characters).');
            isValid = false;
        }
        if (!$email.val().trim()) {
            $email.addClass('error');
            showForm5Msg($form.find('.ccsp_form5_form_messages'), 'error', 'Please enter your email address.');
            isValid = false;
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test($email.val())) {
            $email.addClass('error');
            showForm5Msg($form.find('.ccsp_form5_form_messages'), 'error', 'Please enter a valid email address.');
            isValid = false;
        }
        if ($gdpr.length && !$gdpr.is(':checked')) {
            showForm5Msg($form.find('.ccsp_form5_form_messages'), 'error', 'Please accept the privacy policy to continue.');
            isValid = false;
        }
        return isValid;
    }

    function showForm5Msg($container, type, message) {
        var cls = type === 'success' ? 'ccsp_form5_form_messages success' : 'ccsp_form5_form_messages error';
        var $msg = $('<div class="' + cls + '">' + message + '</div>');
        $container.html($msg).show();
        if (type === 'success') {
            setTimeout(function() { $msg.fadeOut(); }, 5000);
        }
    }

})(jQuery);
