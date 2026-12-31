import { ref, reactive, onMounted, onBeforeUnmount, watch } from "vue";
import { ElMessage, ElNotification } from "element-plus";

export default {
  name: "GeneralSettings",
  emits: ["dirty-change", "settings-loaded", "settings-error"],
  setup(props, { emit }) {
    const pageTitle = ref("Subscription Form");
    const breadcrumb = ref(["Management", "General"]);
    
    const defaultSettings = {
      subscriptionform: {
        subscription_form_enabled: true,
        subscription_form_security_enabled: true,
        subscription_form_security_provider: "google_recaptcha",
        subscription_form_google_recaptcha_site_key: "",
        subscription_form_google_recaptcha_secret_key: "",
        
        // Rate Limiting - Per IP
        subscription_form_rate_limit_per_ip_enabled: true,
        subscription_form_rate_limit_per_ip_max_attempts: 5,
        subscription_form_rate_limit_per_ip_window_seconds: 3600,
        
        // Rate Limiting - Per Email (New)
        subscription_form_rate_limit_per_email_new_enabled: true,
        subscription_form_rate_limit_per_email_new_max_attempts: 3,
        subscription_form_rate_limit_per_email_new_window_seconds: 86400,
        
        // Rate Limiting - Per Email (Pending)
        subscription_form_rate_limit_per_email_pending_enabled: true,
        subscription_form_rate_limit_per_email_pending_max_attempts: 2,
        subscription_form_rate_limit_per_email_pending_window_seconds: 3600,
        
        // Rate Limiting - Per Email (Active)
        subscription_form_rate_limit_per_email_active_enabled: true,
        subscription_form_rate_limit_per_email_active_max_attempts: 1,
        subscription_form_rate_limit_per_email_active_window_seconds: 86400,
        
        // Rate Limiting - Global Hourly
        subscription_form_rate_limit_global_hourly_enabled: true,
        subscription_form_rate_limit_global_hourly_max_requests: 100,
      },
      signup: { 
        enabled: false, 
        lists: [],      
        tags: []        
      },
      role_mapping: {
        enabled: false,
        maps: []        
      },
      comment_sub: {
        enabled: false,
        lists: [],      
        tags: []        
      }
    };

    const form = reactive({ ...JSON.parse(JSON.stringify(defaultSettings)) });
    const isDirty = ref(false);
    const isLoading = ref(true);
    const hasError = ref(false);
    const isSaving = ref(false);
    let abortController = null;

    // Mock data for dropdowns
    const availableLists = ref([
      { id: 1, name: "Newsletter Subscribers" },
      { id: 2, name: "VIP Customers" },
      { id: 3, name: "Weekly Updates" }
    ]);
    const availableTags = ref([
      { id: 101, name: "Lead" },
      { id: 102, name: "Customer" },
      { id: 103, name: "Pending Payment" }
    ]);
    const availableRoles = ref([
      { role: "administrator", name: "Administrator" },
      { role: "editor", name: "Editor" },
      { role: "author", name: "Author" },
      { role: "subscriber", name: "Subscriber" }
    ]);

    const populateAvailableOptions = (payload) => {
      if (payload?.available_lists && Array.isArray(payload.available_lists)) {
        availableLists.value = payload.available_lists.map(item => ({
          id: item.id,
          name: item.name
        }));
      }

      if (payload?.available_tags && Array.isArray(payload.available_tags)) {
        availableTags.value = payload.available_tags.map(item => ({
          id: item.id,
          name: item.name
        }));
      }

      if (payload?.available_roles && typeof payload.available_roles === "object") {
        availableRoles.value = Object.entries(payload.available_roles).map(([role, name]) => ({
          role,
          name
        }));
      }
    };

    // Popovers and Inputs
    const popoverState = reactive({ signupList: false, signupTag: false });
    const newListName = ref("");
    const newTagName = ref("");

    const addNewList = (target) => {
      if (newListName.value) {
        const newId = Date.now();
        availableLists.value.push({ id: newId, name: newListName.value });
        if (target === 'signup') {
          form.signup.lists.push(newId);
        }
        newListName.value = '';
        popoverState.signupList = false;
      }
    };

    const addNewTag = (target) => {
      if (newTagName.value) {
        const newId = Date.now();
        availableTags.value.push({ id: newId, name: newTagName.value });
        if (target === 'signup') {
          form.signup.tags.push(newId);
        }
        newTagName.value = '';
        popoverState.signupTag = false;
      }
    };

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
      formData.append('action', 'ccspmailer_central_settings');
      formData.append('admin_settings_action', 'management_get_general_info');
      formData.append('nonce', window.ccspmailer_admin?.nonce || 'dummy_nonce');

      fetch(window.ccspmailer_admin?.ajax_url || '/', {
        method: 'POST', credentials: 'same-origin', body: formData, signal: abortController.signal
      })
      .then(res => res.json())
      .then(data => {
        if (data.success && data.data) {
          const settingsPayload = {};

          ["auto_sync_enabled", "subscriptionform", "signup", "role_mapping", "comment_sub"].forEach(key => {
            if (Object.prototype.hasOwnProperty.call(data.data, key)) {
              settingsPayload[key] = data.data[key];
            }
          });

          Object.assign(form, settingsPayload);
          Object.assign(defaultSettings, JSON.parse(JSON.stringify(form)));

          // populate dropdown options from DB response
          populateAvailableOptions(data.data);
        } else {
          ElNotification.warning('No saved settings found, using defaults.');
        }
      })
      .catch(err => {
        if (err.name !== 'AbortError') {
          hasError.value = true;
          ElNotification.error('Network error fetching settings.');
          emit("settings-error", err);
        }
      })
      .finally(() => {
        isLoading.value = false;
        checkDirty();
        emit("settings-loaded", { module: "General" });
      });
    };

    const saveSettings = () => {
      isSaving.value = true;
      const formData = new FormData();
      formData.append('action', 'ccspmailer_central_settings');
      formData.append('admin_settings_action', 'management_save_general_info');
      formData.append('nonce', window.ccspmailer_admin?.nonce || 'dummy_nonce');
      formData.append('management_general_info', JSON.stringify(form));

      fetch(window.ccspmailer_admin?.ajax_url || '/', { method: 'POST', credentials: 'same-origin', body: formData })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          Object.assign(defaultSettings, JSON.parse(JSON.stringify(form)));
          checkDirty();
          ElMessage.success("Settings saved successfully!");
        } else { ElMessage.error("Failed to save settings."); }
      })
      .catch(err => ElMessage.error("Save error: " + err.message))
      .finally(() => isSaving.value = false);
    };

    const resetSettings = () => {
      Object.assign(form, JSON.parse(JSON.stringify(defaultSettings)));
      checkDirty();
      ElMessage.info("Form reset to last saved state.");
    };

    // Role Mapping Helpers
    const addRoleMap = () => {
      form.role_mapping.maps.push({ role: "", tags: [] });
    };
    const removeRoleMap = (index) => {
      form.role_mapping.maps.splice(index, 1);
    };

    onMounted(() => fetchData());
    onBeforeUnmount(() => { if (abortController) abortController.abort(); });

    return {
      pageTitle, breadcrumb, form, isDirty, isLoading, hasError, isSaving,
      availableLists, availableTags, availableRoles, 
      popoverState, newListName, newTagName, addNewList, addNewTag,
      fetchData, saveSettings, resetSettings, addRoleMap, removeRoleMap
    };
  },

  template: `
    <div class="gen_wrapper">
      <div class="gen_page-header">
        <div class="gen_header-left">
          <div class="gen_breadcrumb">
            <i class="fas fa-folder"></i>
            <span v-for="(crumb, index) in breadcrumb" :key="index">
              <span class="gen_breadcrumb-separator">/</span>
              <span :class="{ 'gen_breadcrumb-active': index === breadcrumb.length - 1 }">{{ crumb }}</span>
            </span>
          </div>
          <h2 class="gen_page-title">{{ pageTitle }}</h2>
        </div>
        <div class="gen_header-right">
          <el-button @click="resetSettings" :disabled="!isDirty" size="medium">
            <i class="fas fa-undo"></i> Reset
          </el-button>
          <el-button type="success" @click="saveSettings" :loading="isSaving" :disabled="!isDirty" size="medium">
            <i class="fas fa-save"></i> Save Changes
          </el-button>
        </div>
      </div>

      <div class="gen_form-content" v-if="!isLoading && !hasError">

        <!-- 1. Subscription Form Settings -->
        <div class="gen_card">
          <div class="gen_card-header">
            <i class="fas fa-shield-alt"></i> Subscription Form Settings
          </div>
          <div class="gen_card-body">
            
            <!-- Enable Form -->
            <div class="gen_toggle-row">
              <div class="gen_toggle-info">
                <label class="gen_form-label">Enable Frontend Subscription Forms</label>
                <span class="gen_help-text">Allow users to subscribe via frontend forms and shortcodes</span>
              </div>
              <label class="gen_switch">
                <input type="checkbox" v-model="form.subscriptionform.subscription_form_enabled" />
                <span class="gen_slider"></span>
              </label>
            </div>

            <!-- Form Security Settings -->
            <div class="gen_sub-section" v-if="form.subscriptionform.subscription_form_enabled">
              <div class="gen_sub-title">Form Security Settings</div>
              
              <div class="gen_toggle-row">
                <div class="gen_toggle-info">
                  <label class="gen_form-label">Enable Form Security</label>
                  <span class="gen_help-text">Enable reCAPTCHA or other security measures to prevent spam</span>
                </div>
                <label class="gen_switch">
                  <input type="checkbox" v-model="form.subscriptionform.subscription_form_security_enabled" />
                  <span class="gen_slider"></span>
                </label>
              </div>

              <div v-if="form.subscriptionform.subscription_form_security_enabled" class="gen_grid-2" style="margin-top: 24px; margin-bottom: 0;">
                <div class="gen_form-group">
                  <label class="gen_form-label">Security Provider</label>
                  <el-select v-model="form.subscriptionform.subscription_form_security_provider" class="gen_full_width" placeholder="Select security provider">
                    <el-option label="Google reCAPTCHA v3" value="google_recaptcha"></el-option>
                    <el-option label="None" value="none"></el-option>
                  </el-select>
                  <span class="gen_help-text">Choose the security method for form submissions</span>
                </div>
                
                <div class="gen_form-group" v-if="form.subscriptionform.subscription_form_security_provider === 'google_recaptcha'">
                  <label class="gen_form-label">Google reCAPTCHA Site Key <span class="gen_req">*</span></label>
                  <el-input v-model="form.subscriptionform.subscription_form_google_recaptcha_site_key" type="password" placeholder="Enter your reCAPTCHA site key" class="gen_full_width"></el-input>
                  <span class="gen_help-text">Get your keys from <a href="https://www.google.com/recaptcha/admin" target="_blank">Google reCAPTCHA console</a></span>
                </div>

                <div class="gen_form-group" v-if="form.subscriptionform.subscription_form_security_provider === 'google_recaptcha'" style="margin-bottom: 0;">
                  <label class="gen_form-label">Google reCAPTCHA Secret Key <span class="gen_req">*</span></label>
                  <el-input v-model="form.subscriptionform.subscription_form_google_recaptcha_secret_key" type="password" placeholder="Enter your reCAPTCHA secret key" class="gen_full_width"></el-input>
                </div>
              </div>
            </div>

            <!-- Rate Limiting Settings -->
            <div class="gen_sub-section" v-if="form.subscriptionform.subscription_form_enabled">
              <div class="gen_sub-title" style="display: flex; align-items: center;">
                <i class="fas fa-exclamation-triangle" style="color: #e6a23c; margin-right: 8px;"></i> Rate Limiting Settings
              </div>
              
              <div class="gen_rl-grid">
                <!-- Per-IP Rate Limit -->
                <div class="gen_rl-card">
                  <div class="gen_rl-header">
                    <label class="gen_switch">
                      <input type="checkbox" v-model="form.subscriptionform.subscription_form_rate_limit_per_ip_enabled" />
                      <span class="gen_slider"></span>
                    </label>
                    <span class="gen_rl-title">Per-IP Rate Limiting</span>
                  </div>
                  <div class="gen_rl-body" v-if="form.subscriptionform.subscription_form_rate_limit_per_ip_enabled">
                    <div class="gen_form-group">
                      <label class="gen_form-label">Max Attempts</label>
                      <el-input-number v-model="form.subscriptionform.subscription_form_rate_limit_per_ip_max_attempts" :min="1" :max="100" class="gen_full_width" controls-position="right"></el-input-number>
                      <span class="gen_help-text">Maximum requests per time window</span>
                    </div>
                    <div class="gen_form-group" style="margin-bottom: 0;">
                      <label class="gen_form-label">Time Window (seconds)</label>
                      <el-input-number v-model="form.subscriptionform.subscription_form_rate_limit_per_ip_window_seconds" :min="60" :max="86400" :step="60" class="gen_full_width" controls-position="right"></el-input-number>
                      <span class="gen_help-text">Duration of rate limit window</span>
                    </div>
                  </div>
                </div>

                <!-- Per-Email Rate Limit (New Subscribers) -->
                <div class="gen_rl-card">
                  <div class="gen_rl-header">
                    <label class="gen_switch">
                      <input type="checkbox" v-model="form.subscriptionform.subscription_form_rate_limit_per_email_new_enabled" />
                      <span class="gen_slider"></span>
                    </label>
                    <span class="gen_rl-title">Per-Email Rate Limiting (New Subscribers)</span>
                  </div>
                  <div class="gen_rl-body" v-if="form.subscriptionform.subscription_form_rate_limit_per_email_new_enabled">
                    <div class="gen_form-group">
                      <label class="gen_form-label">Max Attempts</label>
                      <el-input-number v-model="form.subscriptionform.subscription_form_rate_limit_per_email_new_max_attempts" :min="1" :max="50" class="gen_full_width" controls-position="right"></el-input-number>
                    </div>
                    <div class="gen_form-group" style="margin-bottom: 0;">
                      <label class="gen_form-label">Time Window (seconds)</label>
                      <el-input-number v-model="form.subscriptionform.subscription_form_rate_limit_per_email_new_window_seconds" :min="60" :max="604800" :step="60" class="gen_full_width" controls-position="right"></el-input-number>
                    </div>
                  </div>
                </div>

                <!-- Per-Email Rate Limit (Pending Subscribers) -->
                <div class="gen_rl-card">
                  <div class="gen_rl-header">
                    <label class="gen_switch">
                      <input type="checkbox" v-model="form.subscriptionform.subscription_form_rate_limit_per_email_pending_enabled" />
                      <span class="gen_slider"></span>
                    </label>
                    <span class="gen_rl-title">Per-Email Rate Limiting (Pending Confirmation)</span>
                  </div>
                  <div class="gen_rl-body" v-if="form.subscriptionform.subscription_form_rate_limit_per_email_pending_enabled">
                    <div class="gen_form-group">
                      <label class="gen_form-label">Max Attempts</label>
                      <el-input-number v-model="form.subscriptionform.subscription_form_rate_limit_per_email_pending_max_attempts" :min="1" :max="50" class="gen_full_width" controls-position="right"></el-input-number>
                    </div>
                    <div class="gen_form-group" style="margin-bottom: 0;">
                      <label class="gen_form-label">Time Window (seconds)</label>
                      <el-input-number v-model="form.subscriptionform.subscription_form_rate_limit_per_email_pending_window_seconds" :min="60" :max="604800" :step="60" class="gen_full_width" controls-position="right"></el-input-number>
                    </div>
                  </div>
                </div>

                <!-- Per-Email Rate Limit (Active Subscribers) -->
                <div class="gen_rl-card">
                  <div class="gen_rl-header">
                    <label class="gen_switch">
                      <input type="checkbox" v-model="form.subscriptionform.subscription_form_rate_limit_per_email_active_enabled" />
                      <span class="gen_slider"></span>
                    </label>
                    <span class="gen_rl-title">Per-Email Rate Limiting (Active Subscribers)</span>
                  </div>
                  <div class="gen_rl-body" v-if="form.subscriptionform.subscription_form_rate_limit_per_email_active_enabled">
                    <div class="gen_form-group">
                      <label class="gen_form-label">Max Attempts</label>
                      <el-input-number v-model="form.subscriptionform.subscription_form_rate_limit_per_email_active_max_attempts" :min="1" :max="50" class="gen_full_width" controls-position="right"></el-input-number>
                    </div>
                    <div class="gen_form-group" style="margin-bottom: 0;">
                      <label class="gen_form-label">Time Window (seconds)</label>
                      <el-input-number v-model="form.subscriptionform.subscription_form_rate_limit_per_email_active_window_seconds" :min="60" :max="604800" :step="60" class="gen_full_width" controls-position="right"></el-input-number>
                    </div>
                  </div>
                </div>

                <!-- Global Hourly Rate Limit -->
                <div class="gen_rl-card">
                  <div class="gen_rl-header">
                    <label class="gen_switch">
                      <input type="checkbox" v-model="form.subscriptionform.subscription_form_rate_limit_global_hourly_enabled" />
                      <span class="gen_slider"></span>
                    </label>
                    <span class="gen_rl-title">Global Hourly Rate Limiting</span>
                  </div>
                  <div class="gen_rl-body" v-if="form.subscriptionform.subscription_form_rate_limit_global_hourly_enabled">
                    <div class="gen_form-group" style="margin-bottom: 0;">
                      <label class="gen_form-label">Max Requests Per Hour</label>
                      <el-input-number v-model="form.subscriptionform.subscription_form_rate_limit_global_hourly_max_requests" :min="10" :max="10000" :step="10" class="gen_full_width" controls-position="right"></el-input-number>
                      <span class="gen_help-text">Maximum subscriptions allowed per hour across all users</span>
                    </div>
                  </div>
                </div>
              </div>

              <div class="gen_info-box">
                <strong>Rate Limiting Info:</strong>
                <ol>
                  <li><strong>Per-IP:</strong> Prevents single IP from flooding</li>
                  <li><strong>Per-Email (New):</strong> Applied to unknown/new emails</li>
                  <li><strong>Per-Email (Pending):</strong> Applied to unconfirmed emails</li>
                  <li><strong>Per-Email (Active):</strong> Applied to already subscribed emails</li>
                  <li><strong>Global Hourly:</strong> System-wide protection</li>
                </ol>
              </div>
            </div>

          </div>
        </div>

        <!-- 2. User Signup Opt-in -->
        <div class="gen_card">
          <div class="gen_card-header">
            <i class="fas fa-user-check"></i> User Signup Opt-in
          </div>
          <div class="gen_card-body">
            <div class="gen_toggle-row">
              <div class="gen_toggle-info">
                <label class="gen_form-label">Enable for new registrations</label>
                <span class="gen_help-text">Automatically subscribe users to your mailing lists who register on your site.</span>
              </div>
              <label class="gen_switch">
                <input type="checkbox" v-model="form.signup.enabled" />
                <span class="gen_slider"></span>
              </label>
            </div>

            <div class="gen_sub-settings" v-if="form.signup.enabled">
              <div class="gen_form-group">
                <label class="gen_form-label">
                  Assign Lists
                  <el-popover placement="right" :width="260" trigger="click" v-model:visible="popoverState.signupList">
                    <template #reference>
                    <!--  <button class="gen_btn-mini" type="button"><i class="fas fa-plus"></i> Add New</button> -->
                    </template>
                    <div class="gen_popover-form">
                      <input v-model="newListName" type="text" class="gen_form_input" placeholder="New list name">
                      <button class="gen_btn-save-sm" @click="addNewList('signup')" type="button">Save</button>
                    </div>
                  </el-popover>
                </label>
                <el-select v-model="form.signup.lists" multiple placeholder="Select Lists" class="gen_full_width">
                  <el-option v-for="list in availableLists" :key="list.id" :label="list.name" :value="list.id"></el-option>
                </el-select>
              </div>
              <div class="gen_form-group" style="margin-bottom: 0;">
                <label class="gen_form-label">
                  Assign Tags
                  <el-popover placement="right" :width="260" trigger="click" v-model:visible="popoverState.signupTag">
                    <template #reference>
                     <!-- <button class="gen_btn-mini" type="button"><i class="fas fa-plus"></i> Add New</button> -->
                    </template>
                    <div class="gen_popover-form">
                      <input v-model="newTagName" type="text" class="gen_form_input" placeholder="New tag name">
                      <button class="gen_btn-save-sm" @click="addNewTag('signup')" type="button">Save</button>
                    </div>
                  </el-popover>
                </label>
                <el-select v-model="form.signup.tags" multiple placeholder="Select Tags" class="gen_full_width">
                  <el-option v-for="tag in availableTags" :key="tag.id" :label="tag.name" :value="tag.id"></el-option>
                </el-select>
              </div>
            </div>
          </div>
        </div>

        <!-- 3. WP User Role Mapping -->
        <div class="gen_card">
          <div class="gen_card-header">
            <i class="fas fa-users-cog"></i> WP User Role Mapping
          </div>
          <div class="gen_card-body">
            <div class="gen_toggle-row">
              <div class="gen_toggle-info">
                <label class="gen_form-label">Enable Role Mapping</label>
                <span class="gen_help-text">Automatically assign tags when a user role changes.</span>
              </div>
              <label class="gen_switch">
                <input type="checkbox" v-model="form.role_mapping.enabled" />
                <span class="gen_slider"></span>
              </label>
            </div>
            
            <div v-if="form.role_mapping.enabled" class="gen_sub-settings">
              <div v-for="(map, index) in form.role_mapping.maps" :key="index" class="gen_map-row">
                <div class="gen_form-group">
                  <label class="gen_form-label">User Role</label>
                  <el-select v-model="map.role" placeholder="Select Role" class="gen_full_width">
                    <el-option v-for="role in availableRoles" :key="role.role" :label="role.name" :value="role.role"></el-option>
                  </el-select>
                </div>
                <div class="gen_form-group">
                  <label class="gen_form-label">Assign Tags</label>
                  <el-select v-model="map.tags" multiple placeholder="Assign Tags" class="gen_full_width">
                    <el-option v-for="tag in availableTags" :key="tag.id" :label="tag.name" :value="tag.id"></el-option>
                  </el-select>
                </div>
                <button class="gen_btn-icon-danger" @click="removeRoleMap(index)" type="button">
                  <i class="fas fa-times"></i>
                </button>
              </div>
              <button class="gen_btn-secondary" @click="addRoleMap" type="button" style="margin-top: 15px;">
                <i class="fas fa-plus"></i> Add Mapping
              </button>
            </div>
          </div>
        </div>

        <!-- 4. Comment Form Subscription -->
        <div class="gen_card">
          <div class="gen_card-header">
            <i class="fas fa-comment-dots"></i> Comment Form Subscription
          </div>
          <div class="gen_card-body">
            <div class="gen_toggle-row">
              <div class="gen_toggle-info">
                <label class="gen_form-label">Enable on Comments</label>
                <span class="gen_help-text">Add commenters to your mailing list.</span>
              </div>
              <label class="gen_switch">
                <input type="checkbox" v-model="form.comment_sub.enabled" />
                <span class="gen_slider"></span>
              </label>
            </div>

            <div v-if="form.comment_sub.enabled" class="gen_sub-settings">
              <div class="gen_form-group">
                <label class="gen_form-label">Assign Lists</label>
                <el-select v-model="form.comment_sub.lists" multiple placeholder="Select Lists" class="gen_full_width">
                  <el-option v-for="list in availableLists" :key="list.id" :label="list.name" :value="list.id"></el-option>
                </el-select>
              </div>
              <div class="gen_form-group" style="margin-bottom: 0;">
                <label class="gen_form-label">Assign Tags</label>
                <el-select v-model="form.comment_sub.tags" multiple placeholder="Select Tags" class="gen_full_width">
                  <el-option v-for="tag in availableTags" :key="tag.id" :label="tag.name" :value="tag.id"></el-option>
                </el-select>
              </div>
            </div>
          </div>
        </div>

      </div>

      <div class="gen_skeleton" v-if="isLoading">
        <el-skeleton :rows="12" animated />
      </div>

      <div class="gen_error-state" v-if="hasError">
        <i class="fas fa-exclamation-triangle"></i>
        <h3>Failed to Load Settings</h3>
        <p>An error occurred while fetching your general settings. Please try again.</p>
        <el-button type="primary" @click="fetchData">Retry</el-button>
      </div>
    </div>
  `
};