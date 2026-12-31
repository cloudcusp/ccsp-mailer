import { ref, reactive, computed, onMounted, watch } from "vue";
import { ElMessage, ElNotification } from "element-plus";

export default {
  name: "CrmDigestSettings",
  emits: ["dirty-change", "settings-loaded", "settings-error"],
  setup(props, { emit }) {
    const pageTitle = ref("CRM Digest");
    const breadcrumb = ref(["Management", "CRM Digest"]);

    const defaultSettings = {
      enabled: false,
      schedule: {
        frequency: "weekly", // daily, weekly, monthly
        time: "08:00",
        timezone: "site_default",
        days: ["monday"], // Array of active days for weekly
        day_of_month: 1, // For monthly
      },
      recipients: {
        emails: [], // Array of valid email addresses
      },
      content_sections: {
        executive_summary: true,
        system_health: true,
        email_queue: true,
        email_marketing: true,
        push_notifications: true,
        automations: true,
        incoming_webhooks: true,
        outgoing_webhooks: true,
        webhooks_combined: false,
      },
      additional_options: {
        include_charts: true,
        include_quick_links: true,
        hide_empty: false,
      },
      delivery: {
        retry_attempts: 3,
        retry_delay: 5, // minutes
      },
      overview: {
        next_send: "—",
        status: "Paused",
        recipient_count: 0,
      },
      activity: [
        // Mock data structure for activity
        // { date: "2023-10-25 08:00", recipients: 15, status: "Sent" }
      ],
    };

    const form = reactive(JSON.parse(JSON.stringify(defaultSettings)));
    const isDirty = ref(false);
    const isLoading = ref(true);
    const hasError = ref(false);
    const isSaving = ref(false);
    const isSendingTest = ref(false);
    const newEmail = ref("");

    const availableDays = [
      { key: "monday", label: "Mon" },
      { key: "tuesday", label: "Tue" },
      { key: "wednesday", label: "Wed" },
      { key: "thursday", label: "Thu" },
      { key: "friday", label: "Fri" },
      { key: "saturday", label: "Sat" },
      { key: "sunday", label: "Sun" },
    ];

    // Content Sections Configuration
    const contentSectionsConfig = [
      { key: "executive_summary", label: "Executive Summary", desc: "High-level overview of key metrics and performance indicators." },
      { key: "system_health", label: "System Health", desc: "Status of core plugin services, background tasks, and cron jobs." },
      { key: "email_queue", label: "Email Queue", desc: "Current status of the email sending queue and delivery success rates." },
      { key: "email_marketing", label: "Email Marketing", desc: "Campaign performance, open/click rates, and subscriber growth." },
      { key: "push_notifications", label: "Push Notifications", desc: "Recent push notification sends, clicks, and subscriber engagement." },
      { key: "automations", label: "Automations", desc: "Recent workflow triggers, completion rates, and active automations." },
      { key: "incoming_webhooks", label: "Incoming Webhooks", desc: "Data received from external services via incoming webhook endpoints." },
      { key: "outgoing_webhooks", label: "Outgoing Webhooks", desc: "Data dispatched to external services via outgoing webhook triggers." },
      { key: "webhooks_combined", label: "Webhooks Combined", desc: "Aggregate statistics for both incoming and outgoing webhook activity." },
    ];

    const checkDirty = () => {
      const dirty = JSON.stringify(form) !== JSON.stringify(defaultSettings);
      if (dirty !== isDirty.value) {
        isDirty.value = dirty;
        emit("dirty-change", dirty);
      }
    };

    watch(form, checkDirty, { deep: true });

    const fetchData = () => {
      isLoading.value = true;
      hasError.value = false;

      const formData = new FormData();
      formData.append("action", "ccspmailer_central_settings");
      formData.append("admin_settings_action", "core_get_crm_digest_info");
      formData.append("nonce", window.ccspmailer_admin?.nonce || "dummy_nonce");

      fetch(window.ccspmailer_admin?.ajax_url || "/", { method: "POST", body: formData })
        .then((res) => res.json())
        .then((data) => {
          if (data.success && data.data) {
            Object.assign(form, data.data);
            Object.assign(defaultSettings, JSON.parse(JSON.stringify(form)));
          } else {
            ElNotification.warning("No saved digest settings found, using defaults.");
          }
        })
        .catch((err) => {
          hasError.value = true;
          ElNotification.error("Network error fetching digest settings.");
          emit("settings-error", err);
        })
        .finally(() => {
          isLoading.value = false;
          checkDirty();
          emit("settings-loaded", { module: "CrmDigest" });
        });
    };

    const saveSettings = () => {
      isSaving.value = true;
      const formData = new FormData();
      formData.append("action", "ccspmailer_central_settings");
      formData.append("admin_settings_action", "core_save_crm_digest_info");
      formData.append("nonce", window.ccspmailer_admin?.nonce || "dummy_nonce");
      formData.append("settings", JSON.stringify(form));

      fetch(window.ccspmailer_admin?.ajax_url || "/", { method: "POST", body: formData })
        .then((res) => res.json())
        .then((data) => {
          if (data.success) {
            Object.assign(defaultSettings, JSON.parse(JSON.stringify(form)));
            checkDirty();
            ElMessage.success("Digest settings saved successfully!");
          } else {
            ElMessage.error("Failed to save digest settings.");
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

    const sendTestDigest = () => {
      if (form.recipients.emails.length === 0) {
        ElMessage.warning("Please add at least one recipient email address first.");
        return;
      }
      
      isSendingTest.value = true;
      const formData = new FormData();
      formData.append("action", "ccspmailer_central_settings");
      formData.append("admin_settings_action", "core_send_test_crm_digest_email");
      formData.append("nonce", window.ccspmailer_admin?.nonce || "dummy_nonce");
      formData.append("emails", JSON.stringify(form.recipients.emails));

      fetch(window.ccspmailer_admin?.ajax_url || "/", { method: "POST", body: formData })
        .then((res) => res.json())
        .then((data) => {
          if (data.success) {
            ElMessage.success("Test digest sent successfully to " + form.recipients.emails.length + " recipient(s)!");
          } else {
            ElMessage.error(data.data?.message || "Failed to send test digest.");
          }
        })
        .catch((err) => ElMessage.error("Test send error: " + err.message))
        .finally(() => (isSendingTest.value = false));
    };

    const toggleDay = (dayKey) => {
      const index = form.schedule.days.indexOf(dayKey);
      if (index > -1) {
        form.schedule.days.splice(index, 1);
      } else {
        form.schedule.days.push(dayKey);
      }
    };

    // Email validation and tag management
    const validateEmail = (email) => {
      const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      return re.test(email);
    };

    const addEmail = () => {
      const email = newEmail.value.trim();
      if (!email) return;
      
      if (!validateEmail(email)) {
        ElMessage.error("Please enter a valid email address.");
        return;
      }
      
      if (form.recipients.emails.includes(email)) {
        ElMessage.warning("This email address is already in the list.");
        return;
      }
      
      form.recipients.emails.push(email);
      newEmail.value = "";
    };

    const removeEmail = (index) => {
      form.recipients.emails.splice(index, 1);
    };

    onMounted(() => fetchData());

    return {
      pageTitle,
      breadcrumb,
      form,
      isDirty,
      isLoading,
      hasError,
      isSaving,
      isSendingTest,
      newEmail,
      fetchData,
      saveSettings,
      resetSettings,
      sendTestDigest,
      availableDays,
      toggleDay,
      contentSectionsConfig,
      addEmail,
      removeEmail,
    };
  },

  template: `
    <div class="cd_wrapper">
      <div class="cd_page-header">
        <div class="cd_header-left">
          <div class="cd_breadcrumb">
            <i class="fas fa-folder"></i>
            <span v-for="(crumb, index) in breadcrumb" :key="index">
              <span class="cd_breadcrumb-separator">/</span>
              <span :class="{ 'cd_breadcrumb-active': index === breadcrumb.length - 1 }">{{ crumb }}</span>
            </span>
          </div>
          <h2 class="cd_page-title">{{ pageTitle }}</h2>
        </div>
        <div class="cd_header-right">
          <el-button @click="resetSettings" :disabled="!isDirty" size="medium">
            <i class="fas fa-undo"></i> Reset
          </el-button>
          <el-button type="warning" @click="sendTestDigest" :loading="isSendingTest" size="medium">
            <i class="fas fa-paper-plane"></i> Send Test Digest
          </el-button>
          <el-button type="success" @click="saveSettings" :loading="isSaving" :disabled="!isDirty" size="medium">
            <i class="fas fa-save"></i> Save Changes
          </el-button>
        </div>
      </div>

      <div class="cd_form-content" v-if="!isLoading && !hasError">
        
        <!-- Master Enable Toggle -->
        <div class="cd_master_toggle">
          <div class="cd_toggle_left">
            <div class="cd_toggle_icon">
              <i class="fas fa-newspaper"></i>
            </div>
            <div class="cd_toggle_text">
              <h3 class="cd_toggle_title">Automated CRM Digest</h3>
              <p class="cd_toggle_desc">Send periodic summaries of CRM activities, pipeline updates, and metrics to your team.</p>
            </div>
          </div>
          <el-switch v-model="form.enabled" active-color="#4f46e5"></el-switch>
        </div>

        <transition name="cd-slide-fade">
          <div v-if="form.enabled" class="cd_grid_layout">
            
            <!-- Left Column -->
            <div class="cd_col-left">
              
              <!-- Overview Card -->
              <div class="cd_card">
                <div class="cd_card_header">
                  <div class="cd_card_header_icon cd_card_icon_indigo"><i class="fas fa-chart-line"></i></div>
                  <div class="cd_card_header_text">
                    <span class="cd_card_header_title">Digest Overview</span>
                    <span class="cd_card_header_sub">Current status and stats</span>
                  </div>
                </div>
                <div class="cd_card_body">
                  <div class="cd_overview_stats">
                    <div class="cd_overview_stat_item">
                      <span class="cd_overview_stat_label">Next Send</span>
                      <span class="cd_overview_stat_value">{{ form.overview.next_send }}</span>
                    </div>
                    <div class="cd_overview_stat_item">
                      <span class="cd_overview_stat_label">Status</span>
                      <span class="cd_overview_stat_value">
                        <el-tag type="success" size="small" v-if="form.enabled">Active</el-tag>
                        <el-tag type="info" size="small" v-else>Paused</el-tag>
                      </span>
                    </div>
                    <div class="cd_overview_stat_item">
                      <span class="cd_overview_stat_label">Recipients</span>
                      <span class="cd_overview_stat_value">{{ form.recipients.emails.length }}</span>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Schedule Settings Card -->
              <div class="cd_card">
                <div class="cd_card_header">
                  <div class="cd_card_header_icon cd_card_icon_teal"><i class="fas fa-clock"></i></div>
                  <div class="cd_card_header_text">
                    <span class="cd_card_header_title">Schedule Settings</span>
                    <span class="cd_card_header_sub">Define frequency and timing</span>
                  </div>
                </div>
                <div class="cd_card_body">
                  
                  <div class="cd_form_row">
                    <label class="cd_form_label">Frequency</label>
                    <el-select v-model="form.schedule.frequency" class="cd_full_width" size="small">
                      <el-option label="Daily" value="daily"></el-option>
                      <el-option label="Weekly" value="weekly"></el-option>
                    <!--  <el-option label="Monthly" value="monthly"></el-option> -->
                    </el-select>
                  </div>

                  <!-- Weekly Days Selector -->
                  <div class="cd_form_row" v-if="form.schedule.frequency === 'weekly'">
                    <label class="cd_form_label">Send on days</label>
                    <div class="cd_days_grid">
                      <div 
                        v-for="day in availableDays" 
                        :key="day.key" 
                        class="cd_day_pill"
                        :class="{ 'cd_day_active': form.schedule.days.includes(day.key) }"
                        @click="toggleDay(day.key)"
                      >
                        {{ day.label }}
                      </div>
                    </div>
                  </div>

                  <!-- Monthly Day Selector -->
                  <div class="cd_form_row" v-if="form.schedule.frequency === 'monthly'">
                    <label class="cd_form_label">Day of Month</label>
                    <el-input-number v-model="form.schedule.day_of_month" :min="1" :max="31" size="small" controls-position="right"></el-input-number>
                  </div>

                  <div class="cd_form_row">
                    <label class="cd_form_label">Send Time</label>
                    <el-time-picker v-model="form.schedule.time" placeholder="Select time" format="HH:mm" value-format="HH:mm" class="cd_full_width" size="small"></el-time-picker>
                  </div>

                  <div class="cd_form_row">
                    <label class="cd_form_label">Timezone</label>
                    <el-select v-model="form.schedule.timezone" class="cd_full_width" size="small">
                      <el-option label="Site Default" value="site_default"></el-option>
                      <el-option label="UTC" value="UTC"></el-option>
                    </el-select>
                  </div>

                </div>
              </div>

              <!-- Recipient Settings Card -->
              <div class="cd_card">
                <div class="cd_card_header">
                  <div class="cd_card_header_icon cd_card_icon_amber"><i class="fas fa-users"></i></div>
                  <div class="cd_card_header_text">
                    <span class="cd_card_header_title">Recipient Settings</span>
                    <span class="cd_card_header_sub">Who receives the digest?</span>
                  </div>
                </div>
                <div class="cd_card_body">
                  <div class="cd_form_row">
                    <label class="cd_form_label">Email Addresses</label>
                    <div class="cd_email_input_container">
                      <div class="cd_email_tags" v-if="form.recipients.emails.length > 0">
                        <el-tag
                          v-for="(email, index) in form.recipients.emails"
                          :key="index"
                          closable
                          @close="removeEmail(index)"
                          class="cd_email_tag"
                          type="info"
                          effect="plain"
                        >
                          {{ email }}
                        </el-tag>
                      </div>
                      <el-input
                        v-model="newEmail"
                        placeholder="Enter email and press Enter"
                        @keyup.enter="addEmail"
                        size="small"
                        class="cd_email_input"
                      ></el-input>
                    </div>
                    <span class="cd_help_text">Press Enter to add. Only valid email addresses are accepted.</span>
                  </div>
                </div>
              </div>

            </div>

            <!-- Right Column -->
            <div class="cd_col-right">

              <!-- Content Sections Card -->
              <div class="cd_card">
                <div class="cd_card_header">
                  <div class="cd_card_header_icon cd_card_icon_rose"><i class="fas fa-list-alt"></i></div>
                  <div class="cd_card_header_text">
                    <span class="cd_card_header_title">Content Sections</span>
                    <span class="cd_card_header_sub">Choose what to include in the email</span>
                  </div>
                </div>
                <div class="cd_card_body">
                  
                  <div v-for="(section, index) in contentSectionsConfig" :key="section.key" class="cd_toggle_row">
                    <div class="cd_toggle_info">
                      <span class="cd_toggle_label">{{ section.label }}</span>
                      <span class="cd_toggle_desc">{{ section.desc }}</span>
                    </div>
                    <el-switch v-model="form.content_sections[section.key]" active-color="#4f46e5"></el-switch>
                  </div>

                </div>
              </div>

              <!-- Additional Options & Delivery (Grid inside right col) -->
              <div class="cd_inner_grid">
                
                <!-- Additional Options Card -->
                <div class="cd_card">
                  <div class="cd_card_header">
                    <div class="cd_card_header_icon cd_card_icon_teal"><i class="fas fa-sliders-h"></i></div>
                    <div class="cd_card_header_text">
                      <span class="cd_card_header_title">Additional Options</span>
                    </div>
                  </div>
                  <div class="cd_card_body">
                    <div class="cd_toggle_row">
                      <div class="cd_toggle_info">
                        <span class="cd_toggle_label">Include Charts</span>
                        <span class="cd_toggle_desc">Render visual graphs in email</span>
                      </div>
                      <el-switch v-model="form.additional_options.include_charts" active-color="#4f46e5"></el-switch>
                    </div>

                    <div class="cd_toggle_row">
                      <div class="cd_toggle_info">
                        <span class="cd_toggle_label">Quick Links</span>
                        <span class="cd_toggle_desc">Add shortcuts to CRM sections</span>
                      </div>
                      <el-switch v-model="form.additional_options.include_quick_links" active-color="#4f46e5"></el-switch>
                    </div>

                    <div class="cd_toggle_row">
                      <div class="cd_toggle_info">
                        <span class="cd_toggle_label">Hide Empty Sections</span>
                        <span class="cd_toggle_desc">Skip sections with no activity</span>
                      </div>
                      <el-switch v-model="form.additional_options.hide_empty" active-color="#4f46e5"></el-switch>
                    </div>
                  </div>
                </div>

                <!-- Delivery & Reliability Card -->
                <div class="cd_card">
                  <div class="cd_card_header">
                    <div class="cd_card_header_icon cd_card_icon_indigo"><i class="fas fa-shield-alt"></i></div>
                    <div class="cd_card_header_text">
                      <span class="cd_card_header_title">Delivery & Reliability</span>
                    </div>
                  </div>
                  <div class="cd_card_body">
                    <div class="cd_form_row">
                      <label class="cd_form_label">Retry Attempts</label>
                      <el-input-number v-model="form.delivery.retry_attempts" :min="0" :max="5" size="small" controls-position="right" class="cd_full_width"></el-input-number>
                    </div>
                    <div class="cd_form_row">
                      <label class="cd_form_label">Retry Delay (mins)</label>
                      <el-input-number v-model="form.delivery.retry_delay" :min="1" :max="60" size="small" controls-position="right" class="cd_full_width"></el-input-number>
                    </div>
                  </div>
                </div>

              </div>

              <!-- Digest Activity Card -->
              <div class="cd_card">
                    <div class="cd_card_header">
                    <div class="cd_card_header_icon cd_card_icon_amber"><i class="fas fa-history"></i></div>
                    <div class="cd_card_header_text">
                        <span class="cd_card_header_title">Digest Activity</span>
                        <span class="cd_card_header_sub">Recent sending logs</span>
                    </div>
                    </div>
                    <div class="cd_card_body">
                    <div class="cd_activity_table_wrap" v-if="form.activity && form.activity.length > 0">
                        <table class="cd_activity_table">
                        <thead>
                            <tr>
                            <th>Date Sent</th>
                            <th>Recipients</th>
                            <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(log, index) in form.activity" :key="index">
                            <td>{{ log.timestamp }}</td>
                            <td>{{ log.recipients }}</td>
                            <td><el-tag size="small" :type="log.status === 'failed' ? 'danger' : 'success'">{{ log.status }}</el-tag></td>
                            </tr>
                        </tbody>
                        </table>
                    </div>
                    <div v-else class="cd_no_data">
                        <i class="fas fa-inbox"></i>
                        <span>No digest activities yet.</span>
                    </div>
                    </div>
              </div> 

            </div>
          </div>
        </transition>

        <!-- Disabled State -->
        <transition name="cd-slide-fade">
          <div v-if="!form.enabled" class="cd_disabled_state">
            <div class="cd_disabled_icon"><i class="fas fa-newspaper"></i></div>
            <h3 class="cd_disabled_title">CRM Digest Disabled</h3>
            <p class="cd_disabled_desc">Enable the CRM Digest to automate periodic reports and keep your team updated on important metrics.</p>
          </div>
        </transition>
      </div>

      <div class="cd_skeleton" v-if="isLoading">
        <el-skeleton :rows="10" animated />
      </div>

      <div class="cd_error-state" v-if="hasError">
        <i class="fas fa-exclamation-triangle"></i>
        <h3>Failed to Load Settings</h3>
        <p>An error occurred while fetching your digest configuration. Please try again.</p>
        <el-button type="primary" @click="fetchData">Retry</el-button>
      </div>
    </div>
  `,
};