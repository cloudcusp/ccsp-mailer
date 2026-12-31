
(function() {
    'use strict';

    var config = window.ccspmailerUnsubscribeDetailed || {};
    var icons = config.icons || {};

    var page = document.querySelector('.ccspmailer-unsub-page');
    if (!page) return;

    // --- Theme Toggle (always available) ---
    var toggleBtn = document.getElementById('ccspmailer-theme-toggle');
    var lightIcon = page.querySelector('.theme-icon-light');
    var darkIcon = page.querySelector('.theme-icon-dark');
    
    function applyTheme(theme) {
        if (theme === 'dark') {
            page.setAttribute('data-ccspmailer-theme', 'dark');
            lightIcon.style.display = 'block';
            darkIcon.style.display = 'none';
        } else {
            page.setAttribute('data-ccspmailer-theme', 'light');
            lightIcon.style.display = 'none';
            darkIcon.style.display = 'block';
        }
    }

    var currentTheme = 'light';
    if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
        currentTheme = 'dark';
    }
   if (lightIcon && darkIcon) {
        applyTheme(currentTheme);
    }

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function() {
            currentTheme = page.getAttribute('data-ccspmailer-theme') === 'dark' ? 'light' : 'dark';
            if (lightIcon && darkIcon) {
                applyTheme(currentTheme);
            }
        });
    }

    // --- Toast Helper (always available) ---
    var toast = document.getElementById('ccspmailer-toast');

    function showToast(message, type) {
        if (!toast) return;
        var iconWrap = toast.querySelector('.ccspmailer-toast-icon');
        var msgWrap  = toast.querySelector('.ccspmailer-toast-msg');
        toast.className = '';
        void toast.offsetWidth;
        
        var iconSvg = icons['check-circle'] || '';
        if (type !== 'success') {
            iconSvg = icons['exclamation-circle'] || '';
        }
        
        iconWrap.innerHTML = iconSvg;
        
        msgWrap.textContent = message;
        toast.classList.add('show', type);
        setTimeout(function() { toast.classList.remove('show'); }, 3500);
    }

    // ===========================================================
    // RESUBSCRIBE LOGIC (when already unsubscribed)
    // ===========================================================
    var resubBtn = document.getElementById('ccspmailer-resubscribe-btn');
    if (resubBtn) {
        var resubUid       = document.getElementById('ccspmailer-resub-uid');
        var resubToken     = document.getElementById('ccspmailer-resub-token');
        var resubNonce     = document.getElementById('ccspmailer-resub-nonce');
        var resubHp        = document.getElementById('ccspmailer-resub-hp');
        var resubLoadedAt  = document.getElementById('ccspmailer-resub-loaded-at');
        var resubSuccess   = document.getElementById('ccspmailer-resub-success');
        var alreadyActions = document.getElementById('ccspmailer-already-actions');

        function setResubLoading(isLoading) {
            if (isLoading) {
                resubBtn.classList.add('loading');
                resubBtn.disabled = true;
            } else {
                resubBtn.classList.remove('loading');
                resubBtn.disabled = false;
            }
        }

        resubBtn.addEventListener('click', async function() {
            // Honeypot check
            if (resubHp && resubHp.value) {
                showToast('Spam detected.', 'error');
                return;
            }

            // Time-trap check (minimum 3 seconds)
            var loadedAt = parseInt(resubLoadedAt.value, 10);
            if (loadedAt && (Math.floor(Date.now() / 1000) - loadedAt) < 3) {
                showToast('Please take a moment before submitting.', 'error');
                return;
            }

            // Validate required fields
            if (!resubUid.value || !resubToken.value || !resubNonce.value) {
                showToast('Missing required security parameters.', 'error');
                return;
            }

            setResubLoading(true);

            try {
                var fd = new FormData();
                fd.append('action', 'ccsp_mailer_process_resubscribe');
                fd.append('ccspmailer_uid', resubUid.value);
                fd.append('ccspmailer_token', resubToken.value);
                fd.append('ccspmailer_nonce', resubNonce.value);
                fd.append('ccspmailer_hp_website', resubHp ? resubHp.value : '');
                fd.append('ccspmailer_form_loaded_at', resubLoadedAt.value);

                if (!config.ajaxUrl) {
                    console.error('CCSP Mailer: AJAX URL was not localized for this page.');
                    showToast('This page could not connect. Please reload and try again.', 'error');
                    return;
                }
                var resp = await fetch(config.ajaxUrl, {
                    method: 'POST',
                    body: fd,
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                var result = await resp.json();
                if (result.success) {
                    showToast(result.data.message || 'Resubscribed successfully!', 'success');
                    // Hide the action buttons and show success state with Manage Preferences button
                    if (alreadyActions) alreadyActions.style.display = 'none';
                    if (resubSuccess) resubSuccess.style.display = 'block';
                    // Disable resub button permanently
                    resubBtn.disabled = true;
                } else {
                    showToast(result.data.message || 'Error processing request.', 'error');
                    setResubLoading(false);
                }
            } catch (err) {
                console.error('CCSPMAILER:', err);
                showToast('Connection error. Please try again.', 'error');
                setResubLoading(false);
            }
        });
    }

    // ===========================================================
    // FORM LOGIC (when active unsubscribe form present)
    // ===========================================================
    var form = document.getElementById('ccspmailer-unsub-form');
    if (!form) return;

    var saveBtn       = form.querySelector('#ccspmailer-submit-btn');
    var loadedAtInput = document.getElementById('ccspmailer-form-loaded-at');
    var confirmCheck  = document.getElementById('ccspmailer_confirm_check');
    var reduceSelect  = form.querySelector('#ccspmailer_reduce_frequency');
    var pauseSelect   = form.querySelector('#ccspmailer_pause_duration');
    
    // Dynamic Text Elements
    var summaryTextEl = document.getElementById('ccspmailer-unsub-summary');
    var confirmLabelEl = document.getElementById('ccspmailer-unsub-confirm-label');
    var btnLabelEl = document.getElementById('ccspmailer-unsub-btn-label');

    function setLoading(isLoading) {
        if (isLoading) {
            saveBtn.classList.add('loading');
            saveBtn.disabled = true;
        } else {
            saveBtn.classList.remove('loading');
            saveBtn.disabled = !confirmCheck.checked;
        }
    }

    // --- Update Confirm Section Dynamically ---
    function updateConfirmSection() {
        var actionInput = form.querySelector('input[name="ccspmailer_unsub_action"]:checked');
        if (!actionInput) return;

        var actionValue = actionInput.value;
        var summary = '';
        var label = '';
        var btnText = '';

        if (actionValue === 'pause') {
            var durationText = pauseSelect.options[pauseSelect.selectedIndex].text;
            summary = 'You are pausing all non-essential emails for <strong>' + durationText + '</strong>. You will not receive Promotional Emails, Newsletters, Product Updates, or Offers and Discounts during this period.';
            label = 'I understand that I will pause emails for ' + durationText + ' and will not receive marketing content during this time.';
            btnText = 'Confirm Pause';
        } else if (actionValue === 'reduce') {
            var freqText = reduceSelect.options[reduceSelect.selectedIndex].text;
            summary = 'You are reducing the frequency of your emails. You will now receive emails on a <strong>' + freqText + '</strong> schedule.';
            label = 'I understand that I will receive emails at a reduced frequency (' + freqText + ').';
            btnText = 'Confirm Frequency Change';
        } else if (actionValue === 'marketing') {
            summary = 'You are unsubscribing from <strong>Marketing Emails</strong>. You will not receive Promotional Emails, Newsletters, or Offers and Discounts.';
            label = 'I understand that I will stop receiving promotional emails, newsletters, offers, and educational content.';
            btnText = 'Confirm Unsubscribe';
        } else if (actionValue === 'everything') {
            summary = 'You are unsubscribing from <strong>Everything</strong>. You will not receive Promotional Emails, Newsletters, Product Updates, or Offers and Discounts.  If you wish to resubscribe in the future, please email our support team to verify your email address and resume communications.';
            label = 'I understand that I will stop receiving all non-essential emails including promotional emails, newsletters, offers, and educational content.';
            btnText = 'Confirm Unsubscribe';
        }

        summaryTextEl.innerHTML = summary;
        confirmLabelEl.innerHTML = label;
        btnLabelEl.innerHTML = btnText;
    }

    // Enable/disable reduce frequency dropdown
    document.querySelectorAll('input[name="ccspmailer_unsub_action"]').forEach(function(input) {
        input.addEventListener('change', function() {
            reduceSelect.disabled = (this.value !== 'reduce');
            pauseSelect.disabled = (this.value !== 'pause');
            updateConfirmSection(); // Update dynamic text
        });
    });

    // Update dynamic text when dropdowns change
    if (pauseSelect) {
        pauseSelect.addEventListener('change', updateConfirmSection);
    }
    if (reduceSelect) {
        reduceSelect.addEventListener('change', updateConfirmSection);
    }

    // Show/hide "Other" text field
    var otherRadio = document.getElementById('ccspmailer_reason_other');
    var otherWrapper = document.getElementById('ccspmailer-other-wrapper');
    var otherText = document.getElementById('ccspmailer-other-text');
    var otherCharLeft = document.getElementById('other-char-left');

    document.querySelectorAll('input[name="ccspmailer_reason"]').forEach(function(input) {
        input.addEventListener('change', function() {
            otherWrapper.style.display = (this.value === 'other') ? 'block' : 'none';
        });
    });

    if (otherText) {
        otherText.addEventListener('input', function() {
            var remaining = 1500 - this.value.length;
            otherCharLeft.textContent = remaining;
        });
    }

    // Additional feedback char count
    var feedbackText = document.getElementById('ccspmailer-feedback-text');
    var feedbackCharLeft = document.getElementById('feedback-char-left');
    if (feedbackText) {
        feedbackText.addEventListener('input', function() {
            var remaining = 2500 - this.value.length;
            feedbackCharLeft.textContent = remaining;
        });
    }

    // safer version
    if (confirmCheck) {
        saveBtn.disabled = !confirmCheck.checked;

        confirmCheck.addEventListener('change', function() {
            saveBtn.disabled = !this.checked;
        });
    }

    function getFormData() {
        var fd = new FormData();
        fd.append('action', 'ccsp_mailer_process_unsubscribe');
        fd.append('ccspmailer_uid', form.querySelector('[name="ccspmailer_uid"]').value);
        fd.append('ccspmailer_token', form.querySelector('[name="ccspmailer_token"]').value);
        fd.append('ccspmailer_nonce', form.querySelector('[name="ccspmailer_nonce"]').value);
        fd.append('ccspmailer_hp_website', form.querySelector('[name="ccspmailer_hp_website"]').value);
        fd.append('ccspmailer_form_loaded_at', loadedAtInput.value);
        fd.append('ccspmailer_confirm_check', confirmCheck.checked ? '1' : '0');

        var actionInput = form.querySelector('input[name="ccspmailer_unsub_action"]:checked');
        if (actionInput) {
            fd.append('ccspmailer_unsub_action', actionInput.value);
            if (actionInput.value === 'pause') {
                fd.append('ccspmailer_pause_duration', pauseSelect.value);
            }
            if (actionInput.value === 'reduce') {
                fd.append('ccspmailer_reduce_frequency', reduceSelect.value);
            }
        }

        var reasonInput = form.querySelector('input[name="ccspmailer_reason"]:checked');
        if (reasonInput) {
            fd.append('ccspmailer_reason', reasonInput.value);
            if (reasonInput.value === 'other') {
                fd.append('ccspmailer_other_reason', otherText.value);
            }
        }

        fd.append('ccspmailer_feedback', feedbackText.value);

        return fd;
    }

    form.addEventListener('submit', async function(e) {
        e.preventDefault();

        if (!confirmCheck.checked) {
            showToast('Please confirm you understand what you will stop receiving.', 'error');
            return;
        }

        var hpVal = form.querySelector('[name="ccspmailer_hp_website"]').value;
        if (hpVal) {
            showToast('Spam detected.', 'error');
            return;
        }

        var loadedAt = parseInt(loadedAtInput.value, 10);
        if (loadedAt && (Math.floor(Date.now() / 1000) - loadedAt) < 3) {
            showToast('Please take a moment to review your selection.', 'error');
            return;
        }

        setLoading(true);
        try {
            var fd = getFormData();
            if (!config.ajaxUrl) {
                console.error('CCSP Mailer: AJAX URL was not localized for this page.');
                showToast('This page could not connect. Please reload and try again.', 'error');
                return;
            }
            var resp = await fetch(config.ajaxUrl, {
                method: 'POST',
                body: fd,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            var result = await resp.json();
            if (result.success) {
                showToast(result.data.message || 'Unsubscribe successful!', 'success');
                setTimeout(function() { location.reload(); }, 1500);
            } else {
                showToast(result.data.message || 'Error processing request.', 'error');
            }
        } catch (err) {
            console.error('CCSPMAILER:', err);
            showToast('Connection error. Please try again.', 'error');
        } finally {
            setLoading(false);
        }
    });

    // Initialize dynamic text on load
    updateConfirmSection();
})();

