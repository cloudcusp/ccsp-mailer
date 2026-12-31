(function () {
        'use strict';

        var config = window.ccspmailerManagePrefs || {};
        var icons = config.icons || {};
        var labels = config.labels || {};

        var form = document.getElementById('ccspmailer-pref-form');
        if (!form) return;

        var saveBtn = document.getElementById('ccspmailer-save-btn');
        var resetBtn = document.getElementById('ccspmailer-reset-btn');
        var unsubsBtn = document.getElementById('ccspmailer-unsubscribe-all-btn');
        var toast = document.getElementById('ccspmailer-toast');
        var themeToggle = document.getElementById('ccspmailer-theme-toggle');
        var pageWrap = document.querySelector('.ccspmailer-pref-page');
        var loadedAtInput = document.getElementById('ccspmailer-form-loaded-at');
        var selectAllBtns = document.querySelectorAll('.ccspmailer-select-all-btn');
        var timeRadios = form.querySelectorAll('input[name="ccspmailer_email_time"]');
        var customTimeInp = form.querySelector('input[name="ccspmailer_custom_email_time"]');

        var initialFormData = null;

        // ------------------------------------------------------------------
        // Capture initial form state (for reset)
        // ------------------------------------------------------------------
        function captureFormData() {
            var data = {};
            Array.prototype.forEach.call(form.querySelectorAll('input[type="checkbox"], input[type="radio"]'), function (el) {
                if (!el.disabled) {
                    data[el.name + '::' + el.value] = el.checked;
                }
            });
            // Also capture custom time value
            if (customTimeInp) {
                data['custom_time'] = customTimeInp.value;
            }
            return data;
        }
        initialFormData = captureFormData();

        // ------------------------------------------------------------------
        // Toast helper — shows success or error messages from backend
        // ------------------------------------------------------------------
        function showToast(message, type) {
            var iconWrap = toast.querySelector('.ccspmailer-toast-icon');
            var msgWrap = toast.querySelector('.ccspmailer-toast-msg');
            toast.className = '';
            void toast.offsetWidth;

            // Pick icon based on type
            var iconSvg = icons['check-circle'] || '';
            if (type !== 'success') {
                iconSvg = icons['exclamation-circle'] || '';
            }

            iconWrap.innerHTML = iconSvg;

            msgWrap.textContent = message;
            toast.classList.add('show', type);
            setTimeout(function () { toast.classList.remove('show'); }, 3500);
        }

        // ------------------------------------------------------------------
        // Loading state on Save button
        // ------------------------------------------------------------------
        function setLoading(isLoading) {
            if (isLoading) {
                saveBtn.classList.add('loading');
                saveBtn.disabled = true;
            } else {
                saveBtn.classList.remove('loading');
                saveBtn.disabled = false;
            }
        }

        // ------------------------------------------------------------------
        // Build well-structured AJAX payload
        //
        // The preferences object is sent as JSON in the 'preferences' field.
        // Backend should: json_decode($_POST['preferences'], true)
        //
        // Structure:
        // {
        //   action: 'ccsp_mailer_update_preferences',
        //   ccspmailer_uid: string,
        //   ccspmailer_token: string,
        //   ccspmailer_nonce: string,
        //   ccspmailer_hp_website: string (honeypot),
        //   ccspmailer_form_loaded_at: string (timestamp),
        //   preferences: JSON string of:
        //   {
        //     communication_channels: string[],         // e.g., ["email","sms"]
        //     email_frequency: string,                  // e.g., "weekly"
        //     email_time: string,                       // e.g., "morning" | "afternoon" | "evening" | "custom"
        //     custom_email_time: string,                // e.g., "08:00" (only when email_time === "custom")
        //     email_categories: string[],               // e.g., ["security_alerts","billing","newsletter"]
        //     topics_of_interest: string[],             // e.g., ["ai","technology"]
        //     product_interests: string[]               // e.g., ["core_platform","api"]
        //   }
        // }
        // ------------------------------------------------------------------
        function getFormData() {
            // -- Build structured preferences object --
            var preferences = {};

            // 1) Communication Channels (checkboxes → array)
            var channels = [];
            Array.prototype.forEach.call(form.querySelectorAll('input[name="ccspmailer_communication_channels[]"]:checked'), function (input) {
                channels.push(input.value);
            });
            preferences.communication_channels = channels;

            // 2) Email Frequency (radio → string)
            var freqInput = form.querySelector('input[name="ccspmailer_email_frequency"]:checked');
            preferences.email_frequency = freqInput ? freqInput.value : '';

            // 3) Email Delivery Time (radio → string)
            var timeInput = form.querySelector('input[name="ccspmailer_email_time"]:checked');
            preferences.email_time = timeInput ? timeInput.value : '';

            // 4) Custom Email Time (only populated when "custom" is selected)
            if (preferences.email_time === 'custom' && customTimeInp) {
                preferences.custom_email_time = customTimeInp.value || '08:00';
            } else {
                preferences.custom_email_time = '';
            }

            // 5) Email Categories (checkboxes → array, includes locked/essential)
            var categories = [];
            Array.prototype.forEach.call(form.querySelectorAll('input[name="ccspmailer_email_categories[]"]'), function (input) {
                if (input.checked) categories.push(input.value);
            });
            preferences.email_categories = categories;

            // 6) Topics of Interest (checkboxes → array)
            var topics = [];
            Array.prototype.forEach.call(form.querySelectorAll('input[name="ccspmailer_topics_of_interest[]"]:checked'), function (input) {
                topics.push(input.value);
            });
            preferences.topics_of_interest = topics;

            // 7) Product Interests (checkboxes → array)
            var products = [];
            Array.prototype.forEach.call(form.querySelectorAll('input[name="ccspmailer_product_interests[]"]:checked'), function (input) {
                products.push(input.value);
            });
            preferences.product_interests = products;

            // -- Build FormData with security fields + JSON preferences --
            var fd = new FormData();
            fd.append('action', 'ccsp_mailer_update_preferences');
            fd.append('ccspmailer_uid', form.querySelector('[name="ccspmailer_uid"]').value);
            fd.append('ccspmailer_token', form.querySelector('[name="ccspmailer_token"]').value);
            fd.append('ccspmailer_nonce', form.querySelector('[name="ccspmailer_nonce"]').value);
            fd.append('ccspmailer_hp_website', form.querySelector('[name="ccspmailer_hp_website"]').value);
            fd.append('ccspmailer_form_loaded_at', loadedAtInput.value);
            fd.append('preferences', JSON.stringify(preferences));

            return fd;
        }

        // ------------------------------------------------------------------
        // Form submit → AJAX save
        // ------------------------------------------------------------------
        form.addEventListener('submit', async function (e) {
            e.preventDefault();

            // Honeypot check
            var hpVal = form.querySelector('[name="ccspmailer_hp_website"]').value;
            if (hpVal) {
                showToast('Spam detected.', 'error');
                return;
            }

            // Time-based spam check (form filled too quickly)
            var loadedAt = parseInt(loadedAtInput.value, 10);
            if (loadedAt && (Math.floor(Date.now() / 1000) - loadedAt) < 3) {
                showToast('Please take a moment to review your preferences.', 'error');
                return;
            }

            // If custom time is selected but no time entered, warn
            var checkedTime = form.querySelector('input[name="ccspmailer_email_time"]:checked');
            if (checkedTime && checkedTime.value === 'custom' && customTimeInp && !customTimeInp.value) {
                showToast('Please select a custom delivery time.', 'error');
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

                // Backend should return: { success: true/false, data: { message: "..." } }
                if (result.success) {
                    showToast(result.data.message || 'Preferences updated successfully!', 'success');
                    initialFormData = captureFormData();
                    updateSummary();
                    updateSelectAllButtons();
                } else {
                    showToast(result.data.message || 'Error saving preferences.', 'error');
                }
            } catch (err) {
                console.error('CCSPMAILER:', err);
                showToast('Connection error. Please try again.', 'error');
            } finally {
                setLoading(false);
            }
        });

        // ------------------------------------------------------------------
        // Reset Changes
        // ------------------------------------------------------------------
        resetBtn.addEventListener('click', function () {
            if (!confirm('Reset all changes back to your last saved preferences?')) return;
            Array.prototype.forEach.call(form.querySelectorAll('input[type="checkbox"], input[type="radio"]'), function (el) {
                var key = el.name + '::' + el.value;
                if (initialFormData.hasOwnProperty(key)) {
                    el.checked = initialFormData[key];
                }
            });
            // Reset custom time
            if (customTimeInp && initialFormData['custom_time']) {
                customTimeInp.value = initialFormData['custom_time'];
            }
            updateCustomTimeVisibility();
            updateSummary();
            updateSelectAllButtons();
            showToast('Changes reset.', 'success');
        });

        // ------------------------------------------------------------------
        // Unsubscribe All
        // ------------------------------------------------------------------
        if (unsubsBtn) {
            unsubsBtn.addEventListener('click', async function () {
                if (!confirm('Are you sure you want to unsubscribe from all email lists?')) return;
                var original = this.innerHTML;
                // Unsubscribe-all loading content:
                this.innerHTML = (icons.spinner || '') + ' ' + (labels.processing || 'Processing...');

                this.disabled = true;
                var fd = new FormData();
                fd.append('action', 'ccsp_mailer_unsubscribe_all');
                fd.append('ccspmailer_uid', form.querySelector('[name="ccspmailer_uid"]').value);
                fd.append('ccspmailer_token', form.querySelector('[name="ccspmailer_token"]').value);
                fd.append('ccspmailer_nonce', form.querySelector('[name="ccspmailer_nonce"]').value);
                try {
                    if (!config.ajaxUrl) {
                        console.error('CCSP Mailer: AJAX URL was not localized for this page.');
                        showToast('This page could not connect. Please reload and try again.', 'error');
                        return;
                    }
                    var resp = await fetch(config.ajaxUrl, {
                        method: 'POST', body: fd, credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    var result = await resp.json();
                    if (result.success) {
                        showToast('Successfully unsubscribed from all lists.', 'success');
                        setTimeout(function () { location.reload(); }, 2000);
                    } else {
                        showToast(result.data.message || 'Error processing request.', 'error');
                    }
                } catch (e) {
                    showToast('Connection error. Please try again.', 'error');
                } finally {
                    this.innerHTML = original;
                    this.disabled = false;
                }
            });
        }

        // ------------------------------------------------------------------
        // Select All / Deselect All
        // ------------------------------------------------------------------
        selectAllBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var targetName = this.getAttribute('data-target');
                var checkboxes = form.querySelectorAll('input[name="' + targetName + '[]"]:not(:disabled)');
                var isAllChecked = true;

                checkboxes.forEach(function (cb) {
                    if (!cb.checked) isAllChecked = false;
                });

                checkboxes.forEach(function (cb) {
                    cb.checked = !isAllChecked;
                });

                updateSummary();
                updateSelectAllButtons();
            });
        });

        function updateSelectAllButtons() {
            selectAllBtns.forEach(function (btn) {
                var targetName = btn.getAttribute('data-target');
                var checkboxes = form.querySelectorAll('input[name="' + targetName + '[]"]:not(:disabled)');
                var checkedBoxes = form.querySelectorAll('input[name="' + targetName + '[]"]:not(:disabled):checked');

                if (checkboxes.length > 0 && checkboxes.length === checkedBoxes.length) {
                    btn.classList.add('selected');
                        // Select-all button labels:
                        btn.innerHTML = (icons['times'] || '') + ' ' + (labels.deselectAll || 'Deselect All');
                } else {
                    btn.classList.remove('selected');
                        btn.innerHTML = (icons['check-double'] || '') + ' ' + (labels.selectAll || 'Select All');
                }

            });
        }

        // ------------------------------------------------------------------
        // Custom Time input visibility toggle
        // ------------------------------------------------------------------
        function updateCustomTimeVisibility() {
            var customRadio = form.querySelector('input[name="ccspmailer_email_time"][value="custom"]');
            // The wrapper uses CSS :has() for show/hide, but we also update
            // the label text dynamically when custom is selected
            if (customRadio && customRadio.checked) {
                var customLabel = customRadio.parentElement.querySelector('.ccspmailer-time-value');
                if (customLabel && customTimeInp) {
                    customLabel.textContent = customTimeInp.value || '--:--';
                }
            } else {
                // Restore original label text for non-custom options
                timeRadios.forEach(function (radio) {
                    if (radio.value !== 'custom') {
                        var label = radio.parentElement.querySelector('.ccspmailer-time-value');
                        // Labels are set by PHP, no need to change
                    }
                });
            }
        }

        // Update custom time label when user changes the time input
        if (customTimeInp) {
            customTimeInp.addEventListener('change', function () {
                updateCustomTimeVisibility();
                updateSummary();
            });
            customTimeInp.addEventListener('input', function () {
                updateCustomTimeVisibility();
                updateSummary();
            });
        }

        // Listen for time radio changes
        timeRadios.forEach(function (radio) {
            radio.addEventListener('change', function () {
                updateCustomTimeVisibility();
                updateSummary();
            });
        });

        // ------------------------------------------------------------------
        // Update Sidebar Summary
        // ------------------------------------------------------------------
        function updateSummary() {
            var channels = form.querySelectorAll('input[name="ccspmailer_communication_channels[]"]:checked').length;
            var cats = form.querySelectorAll('input[name="ccspmailer_email_categories[]"]:checked').length;
            var topics = form.querySelectorAll('input[name="ccspmailer_topics_of_interest[]"]:checked').length;
            var prods = form.querySelectorAll('input[name="ccspmailer_product_interests[]"]:checked').length;

            // Frequency label
            var freqInput = form.querySelector('input[name="ccspmailer_email_frequency"]:checked');
            var freqLabel = '—';
            if (freqInput) {
                freqLabel = freqInput.parentElement.querySelector('.ccspmailer-freq-label').textContent;
            }

            // Time label
            var timeInput = form.querySelector('input[name="ccspmailer_email_time"]:checked');
            var timeLabel = '—';
            if (timeInput) {
                var timeItem = timeInput.parentElement;
                var timeLabelText = timeItem.querySelector('.ccspmailer-time-label').textContent;
                if (timeInput.value === 'custom') {
                    // Show custom time value
                    if (customTimeInp && customTimeInp.value) {
                        timeLabel = customTimeInp.value;
                    } else {
                        timeLabel = 'Custom';
                    }
                } else {
                    var timeValue = timeItem.querySelector('.ccspmailer-time-value');
                    timeLabel = timeValue ? timeValue.textContent : timeLabelText;
                }
            }

            document.getElementById('ccspmailer-sum-channels').textContent = channels;
            document.getElementById('ccspmailer-sum-cats').textContent = cats;
            document.getElementById('ccspmailer-sum-topics').textContent = topics;
            document.getElementById('ccspmailer-sum-prods').textContent = prods;
            document.getElementById('ccspmailer-sum-freq').textContent = freqLabel;
            document.getElementById('ccspmailer-sum-time').textContent = timeLabel;

            var totalPossible = 4 + 14 + 16 + 10;
            var selected = channels + cats + topics + prods;
            var pct = Math.min(100, Math.round((selected / totalPossible) * 100));
            document.getElementById('ccspmailer-sum-bar').style.width = pct + '%';
        }

        // ------------------------------------------------------------------
        // Generic change listener
        // ------------------------------------------------------------------
        form.addEventListener('change', function () {
            updateSummary();
            updateSelectAllButtons();
        });

        // ------------------------------------------------------------------
        // Theme toggle
        // ------------------------------------------------------------------
        themeToggle.addEventListener('click', function () {
            var current = pageWrap.getAttribute('data-ccspmailer-theme');
            if (current === 'dark') {
                pageWrap.setAttribute('data-ccspmailer-theme', 'light');
                    themeToggle.innerHTML = icons.moon || '';
            } else if (current === 'light') {
                pageWrap.setAttribute('data-ccspmailer-theme', 'auto');
                    themeToggle.innerHTML = icons.adjust || '';
            } else {
                pageWrap.setAttribute('data-ccspmailer-theme', 'dark');
                    themeToggle.innerHTML = icons.sun || '';            }
        });


        // ------------------------------------------------------------------
        // Initialisation
        // ------------------------------------------------------------------
        updateCustomTimeVisibility();
        updateSummary();
        updateSelectAllButtons();

        if (config.successMessage) {
            showToast(config.successMessage, 'success');
        }
        if (config.rateLimitMessage) {
            showToast(config.rateLimitMessage, 'error');
        }


    })();
