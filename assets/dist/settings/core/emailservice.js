import { ref, reactive, computed, onMounted, onBeforeUnmount, watch } from "vue";
import { ElMessage, ElNotification } from "element-plus";

export default {
  name: "EmailServiceSettings",
  emits: ["dirty-change", "settings-loaded", "settings-error"],
  setup(props, { emit }) {
    const pageTitle = ref("Email Service & SMTP");
    const breadcrumb = ref(["Core Settings", "Email Service"]);

    const defaultSettings = {
      provider: "wp_mail",
      rate_limit: 14,
      daily_limit: 500,
      smtp_host: "",
      smtp_port: 587,
      smtp_user: "",
      smtp_pass: "",
      smtp_secure: "tls",
      sendgrid_key: "",
      mailgun_key: "",
      mailgun_domain: "",
      emailit_api_key: "",
      emailit_rate_limit_per_second: 3,
      emailit_rate_limit_per_day: 1000,
      email_quota_used_today: 0,
      bounce_handler: {
        provider: "",
        webhook_urls: {
          sendgrid: "",
          mailgun: "",
          emailit: ""
        },
        provider_wh_secret: {
          sendgrid: { secret: "", showSecret: false },
          mailgun: { secret: "", showSecret: false },
          emailit: { secret: "", showSecret: false }
        }
      }
    };

    const form = reactive({ ...JSON.parse(JSON.stringify(defaultSettings)) });
    const isDirty = ref(false);
    const isLoading = ref(true);
    const hasError = ref(false);
    const isSaving = ref(false);
    let abortController = null;

    // Test Email State
    const testEmailPopoverVisible = ref(false);
    const testEmailData = reactive({
      recipient: "",
      isSending: false,
      message: "",
      messageType: "success"
    });

    const testEmailMessageIcon = computed(() => {
      if (testEmailData.messageType === "success") return "fas fa-check-circle";
      if (testEmailData.messageType === "error") return "fas fa-exclamation-circle";
      return "fas fa-info-circle";
    });

    // Bounce Webhook State
    const bounceWebhookGenerating = ref(false);
    const bounceWebhookData = reactive({ url: "", secret: "" });

    // Quota State & Computed
    const quotaUsed = computed(() => Number(form.email_quota_used_today || 0));
    const quotaPercentage = computed(() => {
      const limit = Number(form.daily_limit || 0);
      if (!limit) return 0;
      return Math.min(Math.round((quotaUsed.value / limit) * 100), 100);
    });
    const quotaRemaining = computed(() =>
      Math.max(Number(form.daily_limit || 0) - quotaUsed.value, 0)
    );
    const quotaProgressColor = computed(() => {
      if (quotaPercentage.value >= 90) return "#f56c6c";
      if (quotaPercentage.value >= 70) return "#e6a23c";
      return "#67c23a";
    });

    const checkDirty = () => {
      const dirty = JSON.stringify(form) !== JSON.stringify(defaultSettings);
      if (dirty !== isDirty.value) {
        isDirty.value = dirty;
        emit("dirty-change", dirty);
      }
    };

    watch(form, checkDirty, { deep: true });

    const fetchData = () => {
      if (abortController) abortController.abort();
      abortController = new AbortController();
      isLoading.value = true;
      hasError.value = false;

      const formData = new FormData();
      formData.append("action", "ccspmailer_central_settings");
      formData.append("admin_settings_action", "core_get_email_service_info");
      formData.append("nonce", window.ccspmailer_admin?.nonce || "dummy_nonce");

      fetch(window.ccspmailer_admin?.ajax_url || "/", {
        method: "POST",
        credentials: "same-origin",
        body: formData,
        signal: abortController.signal
      })
        .then((res) => res.json())
        .then((data) => {
          if (data.success && data.data) {
            Object.assign(form, data.data);
            Object.assign(defaultSettings, JSON.parse(JSON.stringify(form)));
          } else {
            ElNotification.warning("No saved settings found, using defaults.");
          }
        })
        .catch((err) => {
          if (err.name !== "AbortError") {
            hasError.value = true;
            ElNotification.error("Network error fetching settings.");
            emit("settings-error", err);
          }
        })
        .finally(() => {
          isLoading.value = false;
          checkDirty();
          emit("settings-loaded", { module: "EmailService" });
        });
    };

    const saveSettings = () => {
      isSaving.value = true;
      const formData = new FormData();
      formData.append("action", "ccspmailer_central_settings");
      formData.append("admin_settings_action", "core_save_email_service_info");
      formData.append("nonce", window.ccspmailer_admin?.nonce || "dummy_nonce");
      formData.append("settings", JSON.stringify(form));

      fetch(window.ccspmailer_admin?.ajax_url || "/", {
        method: "POST",
        credentials: "same-origin",
        body: formData
      })
        .then((res) => res.json())
        .then((data) => {
          if (data.success) {
            Object.assign(defaultSettings, JSON.parse(JSON.stringify(form)));
            checkDirty();
            ElMessage.success("Settings saved successfully!");
          } else {
            ElMessage.error("Failed to save settings.");
          }
        })
        .catch((err) => ElMessage.error("Save error: " + err.message))
        .finally(() => (isSaving.value = false));
    };

    const resetSettings = () => {
      Object.assign(form, JSON.parse(JSON.stringify(defaultSettings)));
      checkDirty();
      ElMessage.info("Form reset to last saved state.");
    };

    // ==================== Test Email Methods ====================

    const openTestEmailPopover = () => {
      const provider = form.provider;

      if (!provider) {
        ElMessage.error("Please select an email provider first");
        return;
      }

      testEmailData.recipient = "";
      testEmailData.message = "";
      testEmailData.messageType = "success";
      testEmailData.isSending = false;

      testEmailPopoverVisible.value = true;
    };

    const closeTestEmailPopover = () => {
      testEmailPopoverVisible.value = false;
      testEmailData.message = "";
      testEmailData.messageType = "success";
      testEmailData.recipient = "";
    };

    const buildProviderConfig = (provider) => {
      const config = {};

      switch (provider) {
        case "smtp":
          config.host = form.smtp_host;
          config.port = form.smtp_port;
          config.username = form.smtp_user;
          config.password = form.smtp_pass;
          config.secure = form.smtp_secure || "tls";
          break;

        case "sendgrid":
          config.api_key = form.sendgrid_key;
          break;

        case "mailgun":
          config.api_key = form.mailgun_key;
          config.domain = form.mailgun_domain;
          break;

        case "emailit":
          config.api_key = form.emailit_api_key;
          break;

        case "wp_mail":
          // No config needed for WordPress default
          break;

        case "ses":
          // Amazon SES config will be added later
          break;
      }

      return config;
    };

    const sendTestEmail = async () => {
      const { recipient } = testEmailData;
      const provider = form.provider;

      // ===== VALIDATION =====
      if (!recipient || !recipient.includes("@")) {
        ElMessage.error("Please enter a valid email address");
        return;
      }

      if (!provider) {
        ElMessage.error("Please select an email provider");
        return;
      }

      testEmailData.isSending = true;
      testEmailData.message = "";

      try {
        // ===== BUILD PROVIDER CONFIG =====
        const providerConfig = buildProviderConfig(provider);

        // ===== PREPARE FORM DATA =====
        const formData = new FormData();
        formData.append("action", "ccspmailer_admin_action");
        formData.append("admin_action", "send_test_email_provider_setting");
        formData.append("nonce", window.ccspmailer_admin?.nonce || "dummy_nonce");
        formData.append("provider", provider);
        formData.append("recipient", recipient);
        formData.append("config", JSON.stringify(providerConfig));

        // ===== FETCH REQUEST =====
        const response = await fetch(window.ccspmailer_admin?.ajax_url || "/", {
          method: "POST",
          body: formData
        });

        // ===== PARSE RESPONSE =====
        const result = await response.json();

        if (result.success) {
          testEmailData.messageType = "success";
          testEmailData.message = "✓ Email sent successfully! Please check your inbox.";
          testEmailData.recipient = "";

          // Auto-close after 2 seconds
          setTimeout(() => {
            closeTestEmailPopover();
          }, 2000);
        } else {
          testEmailData.messageType = "error";
          testEmailData.message = result.data?.message || "Failed to send test email";
        }
      } catch (error) {
        console.error("[CCSP Mailer] Test email error:", error);
        testEmailData.messageType = "error";
        testEmailData.message = error.message || "Error sending test email. Please try again.";
      } finally {
        testEmailData.isSending = false;
      }
    };

    // ==================== Provider Change Handler ====================

    const onProviderChange = (newProvider) => {
      // Reset test email data on provider change
      testEmailData.message = "";
      testEmailData.recipient = "";
      testEmailData.isSending = false;
    };

    // ==================== Bounce Webhook Methods ====================

    const getBounceWebhookUrl = (provider) => {
      if (!provider || !form.bounce_handler.webhook_urls) {
        return "";
      }
      return form.bounce_handler.webhook_urls[provider] || "";
    };

    const onBounceProviderChange = (newProvider) => {
      console.log("🔄 Bounce provider changed to:", newProvider);

      // Clear generate form when switching providers
      const existingUrl = getBounceWebhookUrl(newProvider);

      if (existingUrl) {
        // URL already exists, populate display
        bounceWebhookData.url = existingUrl;
        bounceWebhookData.secret = extractSecretFromUrl(existingUrl);
        console.log("✓ Existing URL loaded for provider:", newProvider);
      } else {
        // No URL for this provider yet
        bounceWebhookData.url = "";
        bounceWebhookData.secret = "";
        console.log("ℹ No URL configured for provider:", newProvider);
      }
    };

    const generateBounceWebhookUrl = async () => {
      const provider = form.bounce_handler.provider;

      if (!provider) {
        ElMessage.error("Please select a provider first");
        return;
      }

      bounceWebhookGenerating.value = true;

      try {
        const formData = new FormData();
        formData.append("action", "ccspmailer_admin_action");
        formData.append("admin_action", "generate_bounce_webhook_url");
        formData.append("nonce", window.ccspmailer_admin?.nonce || "dummy_nonce");
        formData.append("provider", provider);

        const response = await fetch(window.ccspmailer_admin?.ajax_url || "/", {
          method: "POST",
          body: formData
        });

        const result = await response.json();

        if (result.success) {
          // Store the new URL
          form.bounce_handler.webhook_urls[provider] = result.data.url;
          bounceWebhookData.url = result.data.url;
          bounceWebhookData.secret = result.data.secret;

          ElMessage.success("Webhook URL generated successfully!");
          console.log("✓ New webhook URL generated for:", provider);
        } else {
          ElMessage.error(result.data?.message || "Failed to generate webhook URL");
        }
      } catch (error) {
        console.error("Generate webhook URL error:", error);
        ElMessage.error("Error generating webhook URL: " + error.message);
      } finally {
        bounceWebhookGenerating.value = false;
      }
    };

    const copyBounceWebhookUrl = () => {
      const url = getBounceWebhookUrl(form.bounce_handler.provider);

      if (!url) {
        ElMessage.error("No URL to copy");
        return;
      }

      navigator.clipboard
        .writeText(url)
        .then(() => {
          ElMessage.success("Webhook URL copied to clipboard!");
        })
        .catch(() => {
          ElMessage.error("Failed to copy to clipboard");
        });
    };

    const toggleSecretVisibility = (provider) => {
      if (!provider || !form.bounce_handler.provider_wh_secret[provider]) {
        return;
      }
      form.bounce_handler.provider_wh_secret[provider].showSecret =
        !form.bounce_handler.provider_wh_secret[provider].showSecret;
    };

    const extractSecretFromUrl = (url) => {
      try {
        const urlObj = new URL(url);
        return urlObj.searchParams.get("secret") || "";
      } catch (e) {
        console.warn("Could not extract secret from URL:", e);
        return "";
      }
    };

    const getSecretPlaceholder = (provider) => {
      const placeholders = {
        sendgrid: "Enter webhook signing key from SendGrid",
        mailgun: "Enter webhook signing key from Mailgun",
        emailit: "Enter webhook signing secret from Emailit"
      };
      return placeholders[provider] || "Enter Secret Key for Webhook Security";
    };

    onMounted(() => fetchData());
    onBeforeUnmount(() => {
      if (abortController) abortController.abort();
    });

    return {
      pageTitle,
      breadcrumb,
      form,
      isDirty,
      isLoading,
      hasError,
      isSaving,
      fetchData,
      saveSettings,
      resetSettings,
      testEmailPopoverVisible,
      testEmailData,
      testEmailMessageIcon,
      openTestEmailPopover,
      closeTestEmailPopover,
      sendTestEmail,
      onProviderChange,
      quotaUsed,
      quotaPercentage,
      quotaRemaining,
      quotaProgressColor,
      bounceWebhookGenerating,
      onBounceProviderChange,
      generateBounceWebhookUrl,
      getBounceWebhookUrl,
      copyBounceWebhookUrl,
      toggleSecretVisibility,
      getSecretPlaceholder
    };
  },

  template: `
    <div class="es_wrapper">
      <div class="es_page-header">
        <div class="es_header-left">
          <div class="es_breadcrumb">
            <i class="fas fa-folder"></i>
            <span v-for="(crumb, index) in breadcrumb" :key="index">
              <span class="es_breadcrumb-separator">/</span>
              <span :class="{ 'es_breadcrumb-active': index === breadcrumb.length - 1 }">{{ crumb }}</span>
            </span>
          </div>
          <h2 class="es_page-title">{{ pageTitle }}</h2>
        </div>
        <div class="es_header-right">
          <el-button @click="resetSettings" :disabled="!isDirty" size="medium">
            <i class="fas fa-undo"></i> Reset
          </el-button>
          <el-button type="success" @click="saveSettings" :loading="isSaving" :disabled="!isDirty" size="medium">
            <i class="fas fa-save"></i> Save Changes
          </el-button>
        </div>
      </div>

      <div class="es_form-content" v-if="!isLoading && !hasError">

        <!-- ==================== Sending Limits & Quota ==================== -->
        <div class="es_card es_card-highlight">
          <div class="es_card-header">
            <i class="fas fa-server"></i> Sending Limits
            <span class="es_badge es_badge-warning">Important</span>
          </div>
          <div class="es_card-body">
            <div class="es_flex-row">
              <div class="es_form-group" style="flex: 1;">
                <label class="es_form-label">Max Emails Per Second</label>
                <div class="es_input-group">
                  <input v-model.number="form.rate_limit" type="number" class="es_form_input">
                  <span class="es_input-addon">emails/sec</span>
                </div>
                <span class="es_help-text">Set this to match your Email provider's throttle limit to avoid blocking.</span>
              </div>
              <div class="es_form-group" style="flex: 1;">
                <label class="es_form-label">Max Emails Per Day</label>
                <div class="es_input-group">
                  <input v-model.number="form.daily_limit" type="number" class="es_form_input">
                  <span class="es_input-addon">emails/day</span>
                </div>
                <span class="es_help-text">Set this to match your Email provider's daily limit (Keep some buffer) to avoid blocking.</span>
              </div>

              <!-- Quota Card -->
              <div class="es_quota-card">
                <div class="es_quota-header">
                  <div class="es_quota-title">
                    <i class="fas fa-chart-pie es_quota-header-icon"></i>
                    <span>Today's Quota</span>
                  </div>
                  <span class="es_quota-badge" :class="{
                    'es_quota-badge-success': quotaPercentage < 70,
                    'es_quota-badge-warning': quotaPercentage >= 70 && quotaPercentage < 90,
                    'es_quota-badge-danger': quotaPercentage >= 90
                  }">{{ quotaPercentage }}%</span>
                </div>
                <div class="es_quota-stats">
                  <div class="es_quota-stat-item">
                    <div class="es_quota-stat-label"><i class="fas fa-envelope-open-text"></i> Quota</div>
                    <div class="es_quota-stat-value">{{ form.daily_limit }}</div>
                  </div>
                  <div class="es_quota-stat-item">
                    <div class="es_quota-stat-label"><i class="fas fa-paper-plane"></i> Used</div>
                    <div class="es_quota-stat-value es_quota-stat-used">{{ quotaUsed }}</div>
                  </div>
                  <div class="es_quota-stat-item">
                    <div class="es_quota-stat-label"><i class="fas fa-hourglass-half"></i> Remaining</div>
                    <div class="es_quota-stat-value" :class="{
                      'es_quota-stat-success': quotaPercentage < 70,
                      'es_quota-stat-warning': quotaPercentage >= 70 && quotaPercentage < 90,
                      'es_quota-stat-danger': quotaPercentage >= 90
                    }">{{ quotaRemaining }}</div>
                  </div>
                  <div class="es_quota-stat-item">
                    <div class="es_quota-stat-label"><i class="fas fa-bolt"></i> Status</div>
                    <div class="es_quota-status" :class="{
                      'es_quota-stat-success': quotaPercentage < 70,
                      'es_quota-stat-warning': quotaPercentage >= 70 && quotaPercentage < 90,
                      'es_quota-stat-danger': quotaPercentage >= 90
                    }">{{ quotaPercentage >= 90 ? 'Critical' : quotaPercentage >= 70 ? 'Warning' : 'Healthy' }}</div>
                  </div>
                </div>
                <el-progress :percentage="quotaPercentage" :stroke-width="8" :show-text="false" :color="quotaProgressColor" />
              </div>
            </div>
          </div>
        </div>

        <!-- ==================== Email Provider Selection ==================== -->
        <div class="es_card">
          <el-popover
            v-model:visible="testEmailPopoverVisible"
            placement="top"
            :width="420"
            trigger="manual"
            popper-class="es_test-email-popover"
          >
            <template #reference>
              <div class="es_card-header">
                <i class="fas fa-plug"></i> Email Provider
                <span class="es_badge es_badge-important">Important</span>
                <button
                  type="button"
                  class="es_btn-test-email"
                  @click="openTestEmailPopover"
                  :disabled="!form.provider"
                  ref="testEmailButton"
                >
                  <i class="fas fa-envelope"></i> Send Test Email
                </button>
              </div>
            </template>

            <div class="es_test-email-form">
              <h4 class="es_popover-title"><i class="fas fa-envelope"></i> Send Test Email</h4>

              <div class="es_form-group">
                <label class="es_form-label">Recipient Email</label>
                <input
                  v-model="testEmailData.recipient"
                  type="email"
                  class="es_form_input"
                  placeholder="test@example.com"
                  :disabled="testEmailData.isSending"
                  @keyup.enter="sendTestEmail"
                >
              </div>

              <div v-if="testEmailData.message" :class="['es_test-email-message', testEmailData.messageType]">
                <i :class="testEmailMessageIcon"></i>
                {{ testEmailData.message }}
              </div>

              <div v-if="testEmailData.isSending" class="es_test-email-loading">
                <i class="fas fa-spinner fa-spin"></i>
                Sending test email...
              </div>

              <div class="es_popover-actions">
                <el-button
                  type="success"
                  @click="sendTestEmail"
                  :disabled="!testEmailData.recipient || testEmailData.isSending"
                  size="small"
                >
                  <i :class="testEmailData.isSending ? 'fas fa-spinner fa-spin' : 'fas fa-paper-plane'"></i>
                  {{ testEmailData.isSending ? 'Sending...' : 'Send Test' }}
                </el-button>
                <el-button
                  @click="closeTestEmailPopover"
                  :disabled="testEmailData.isSending"
                  size="small"
                >
                  Cancel
                </el-button>
              </div>

              <div class="es_test-email-note">
                <i class="fas fa-lightbulb"></i>
                <strong>Note:</strong> Please save settings before sending test email.
              </div>
            </div>
          </el-popover>

          <div class="es_card-body">
            <div class="es_form-group">
              <label class="es_form-label">Select Provider</label>
              <el-select
                v-model="form.provider"
                placeholder="Select Provider"
                class="es_full_width"
                @change="onProviderChange"
              >
                <el-option label="WordPress Default (PHP Mail)" value="wp_mail">
                  <span style="float: left">WordPress Default</span>
                  <span style="float: right; color: #8492a6; font-size: 13px">PHP Mail()</span>
                </el-option>
                <el-option label="SMTP" value="smtp"></el-option>
                <el-option label="SendGrid" value="sendgrid"></el-option>
                <el-option label="Mailgun" value="mailgun"></el-option>
                <el-option label="Amazon SES" value="ses"></el-option>
                <el-option label="Emailit" value="emailit">
                  <span style="float: left">Emailit</span>
                  <span style="float: right; color: #8492a6; font-size: 13px">API Service</span>
                </el-option>
              </el-select>
            </div>

            <!-- SMTP Config -->
            <div v-if="form.provider === 'smtp'" class="es_config-block">
              <div class="es_grid-2">
                <div class="es_form-group">
                  <label class="es_form-label">SMTP Host</label>
                  <input v-model="form.smtp_host" type="text" class="es_form_input" placeholder="smtp.example.com">
                </div>
                <div class="es_form-group">
                  <label class="es_form-label">Port</label>
                  <input v-model.number="form.smtp_port" type="number" class="es_form_input" placeholder="587">
                </div>
              </div>
              <div class="es_grid-2">
                <div class="es_form-group">
                  <label class="es_form-label">Username</label>
                  <input v-model="form.smtp_user" type="text" class="es_form_input">
                </div>
                <div class="es_form-group">
                  <label class="es_form-label">Password</label>
                  <input v-model="form.smtp_pass" type="password" class="es_form_input">
                </div>
              </div>
              <div class="es_form-group">
                <label class="es_form-label">Security</label>
                <el-select v-model="form.smtp_secure" class="es_full_width">
                  <el-option label="TLS" value="tls"></el-option>
                  <el-option label="SSL" value="ssl"></el-option>
                  <el-option label="None" value=""></el-option>
                </el-select>
              </div>
            </div>

            <!-- SendGrid Config -->
            <div v-if="form.provider === 'sendgrid'" class="es_config-block">
              <div class="es_form-group">
                <label class="es_form-label">SendGrid API Key</label>
                <input v-model="form.sendgrid_key" type="password" class="es_form_input">
              </div>
            </div>

            <!-- Mailgun Config -->
            <div v-if="form.provider === 'mailgun'" class="es_config-block">
              <div class="es_grid-2">
                <div class="es_form-group">
                  <label class="es_form-label">API Key</label>
                  <input v-model="form.mailgun_key" type="password" class="es_form_input">
                </div>
                <div class="es_form-group">
                  <label class="es_form-label">Domain</label>
                  <input v-model="form.mailgun_domain" type="text" class="es_form_input">
                </div>
              </div>
            </div>

            <!-- Amazon SES Config -->
            <div v-if="form.provider === 'ses'" class="es_config-block">
              <p class="es_help-text">Amazon SES configuration coming soon...</p>
            </div>

            <!-- Emailit Config -->
            <div v-if="form.provider === 'emailit'" class="es_config-block">
              <div class="es_form-group">
                <label class="es_form-label">Emailit API Key</label>
                <input v-model="form.emailit_api_key" type="password" class="es_form_input" placeholder="Your Emailit API Key">
              </div>
              <div class="es_grid-2">
                <div class="es_form-group">
                  <label class="es_form-label">Emailit Rate Limit Per Second</label>
                  <div class="es_input-group">
                    <input v-model.number="form.emailit_rate_limit_per_second" type="number" class="es_form_input" :min="1" :max="1000">
                    <span class="es_input-addon">emails/sec</span>
                  </div>
                </div>
                <div class="es_form-group">
                  <label class="es_form-label">Emailit Rate Limit Per Day</label>
                  <div class="es_input-group">
                    <input v-model.number="form.emailit_rate_limit_per_day" type="number" class="es_form_input" :min="100" :max="1000000">
                    <span class="es_input-addon">emails/day</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- WP Mail Config -->
            <div v-if="form.provider === 'wp_mail'" class="es_config-block">
              <div class="es_info-box">
                <i class="fas fa-info-circle"></i> WordPress Default mail will use your server's mail configuration. No additional setup required. Keep it if you have any smtp plugin installed like WP Mail SMTP.
              </div>
            </div>
          </div>
        </div>

        <!-- ==================== Bounce Handler Webhook ==================== -->
        <div class="es_card">
          <div class="es_card-header">
            <i class="fas fa-bell"></i> Bounce Handler Webhook
            <span class="es_badge es_badge-warning">Setup</span>
          </div>
          <div class="es_card-body">
            <div class="es_form-group">
              <label class="es_form-label">Select Provider for Bounce Handling</label>
              <div class="es_input-group">
                <el-select
                  v-model="form.bounce_handler.provider"
                  placeholder="Select Provider"
                  class="es_full_width"
                  @change="onBounceProviderChange"
                >
                  <el-option label="SendGrid" value="sendgrid"></el-option>
                  <el-option label="Mailgun" value="mailgun"></el-option>
                  <el-option label="Emailit" value="emailit"></el-option>
                </el-select>
                <button
                  type="button"
                  class="es_btn-primary"
                  @click="generateBounceWebhookUrl"
                  :disabled="!form.bounce_handler.provider || bounceWebhookGenerating"
                >
                  <i :class="bounceWebhookGenerating ? 'fas fa-spinner fa-spin' : 'fas fa-refresh'"></i>
                  {{ bounceWebhookGenerating ? 'Generating...' : 'Generate URL' }}
                </button>
              </div>
              <span class="es_help-text" style="color: #fd8923; font-weight: 600;">
                <i class="fas fa-info-circle"></i> Select a provider and click "Generate URL" to create your webhook endpoint.Every time you click on Generate URL,a new url will be generated with new secret key. The old one will stop working. Make sure to update the webhook URL in your email provider's dashboard after new url generation.
              </span>
            </div>

            <!-- Webhook URL Display Section - Shows if URL exists -->
            <div v-if="getBounceWebhookUrl(form.bounce_handler.provider)" class="es_config-block">
              <div class="es_form-group">
                <label class="es_form-label">Webhook URL</label>
                <p class="es_help-text" style="margin-bottom: 10px;">
                  <i class="fas fa-info-circle"></i> Copy this URL and configure it in your {{ form.bounce_handler.provider }} account:
                </p>
                <div class="es_input-group">
                  <input type="text" class="es_form_input" :value="getBounceWebhookUrl(form.bounce_handler.provider)" readonly>
                  <button type="button" class="es_btn-secondary" @click="copyBounceWebhookUrl">
                    <i class="fas fa-copy"></i>
                  </button>
                </div>
                <span class="es_help-text">
                  Paste signing secret key from {{ form.bounce_handler.provider }} below.
                </span>
                <div class="es_input-group" style="margin-top: 10px;">
                  <input
                    :type="form.bounce_handler.provider_wh_secret[form.bounce_handler.provider].showSecret ? 'text' : 'password'"
                    v-model="form.bounce_handler.provider_wh_secret[form.bounce_handler.provider].secret"
                    class="es_form_input"
                    :placeholder="'Enter Secret Key from ' + form.bounce_handler.provider + ' for Webhook Security'"
                  >
                  <el-button
                    type="default"
                    class="es_btn-secondary"
                    @click="toggleSecretVisibility(form.bounce_handler.provider)"
                    :title="form.bounce_handler.provider_wh_secret[form.bounce_handler.provider].showSecret ? 'Hide Secret' : 'Show Secret'"
                  >
                    <i :class="form.bounce_handler.provider_wh_secret[form.bounce_handler.provider].showSecret ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                  </el-button>
                </div>
              </div>

              <!-- Provider-specific instructions -->
              <div v-if="form.bounce_handler.provider === 'sendgrid'" class="es_info-box">
                <strong>SendGrid Setup Instructions:</strong>
                <ol>
                  <li>Go to SendGrid Dashboard > Settings > Mail Send > Event Webhook</li>
                  <li>Click "Add Webhook"</li>
                  <li>Paste the URL above in the "HTTP POST URL" field</li>
                  <li>Enable these events: Bounced, Dropped, Delivered</li>
                  <li>Click "Test Your Integration" to verify</li>
                  <li>Save the webhook</li>
                </ol>
              </div>

              <div v-else-if="form.bounce_handler.provider === 'mailgun'" class="es_info-box">
                <strong>Mailgun Setup Instructions:</strong>
                <ol>
                  <li>Go to Mailgun Dashboard > Sending > Domains</li>
                  <li>Select your domain</li>
                  <li>Click "Webhooks" tab</li>
                  <li>Click "Add Webhook" and select "Bounced"</li>
                  <li>Paste the above URL</li>
                  <li>Click "Add Webhook" to save</li>
                </ol>
              </div>

              <div v-else-if="form.bounce_handler.provider === 'emailit'" class="es_info-box">
                <strong>Emailit Setup Instructions:</strong>
                <ol>
                  <li>Go to Emailit Dashboard > Settings > Webhooks</li>
                  <li>Click "Add Webhook"</li>
                  <li>Paste the above URL</li>
                  <li>Select "Bounce" event type</li>
                  <li>Save the webhook</li>
                  <li>Click the three dots and click show secret to get the secret key.(Always copy updated secret key whenever it's updated)</li>
                  <li>Copy that secret key and paste it in the input field above and save settings to ensure webhook security</li>
                </ol>
              </div>
            </div>
          </div>
        </div>

      </div>

      <div class="es_skeleton" v-if="isLoading">
        <el-skeleton :rows="10" animated />
      </div>

      <div class="es_error-state" v-if="hasError">
        <i class="fas fa-exclamation-triangle"></i>
        <h3>Failed to Load Settings</h3>
        <p>An error occurred while fetching your email service configuration. Please try again.</p>
        <el-button type="primary" @click="fetchData">Retry</el-button>
      </div>
    </div>
  `
};