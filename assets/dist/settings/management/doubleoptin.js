import { ref, reactive, onMounted, onBeforeUnmount, watch } from "vue";
import { ElMessage, ElNotification } from "element-plus";

// Import the EmailEditorPane component exactly as requested
import EmailEditorPane from '../../components/emaileditorpane.js';

export default {
  name: "DoubleOptinSettings",
  components: { EmailEditorPane },
  emits: ["dirty-change", "settings-loaded", "settings-error"],
  setup(props, { emit }) {
    const pageTitle = ref("Double Opt-In Configuration");
    const breadcrumb = ref(["Compliance", "Double Opt-In"]);
    
    const defaultSettings = {
      enable_double_optin: false,
      link_expiration_days: 3,
      email_subject: "Please Confirm Your Subscription",
      email_preheader: "Confirm your email address to activate your subscription.",
      email_body: "Hello! Please confirm your subscription by clicking the link below. <br><br> {{double_optin_emailconfirmation_link}}",
      
      // After Confirmation Settings
      redirect_enabled: false,
      redirect_url: "",
      success_message: "Thank you for confirming your subscription!",
      
      // Confirmation Receipt Email
      send_confirmation_receipt: true,
      receipt_email_subject: "Subscription Confirmed!",
      receipt_email_preheader: "Your subscription has been successfully activated.",
      receipt_email_body: "Thank you! Your subscription has been successfully confirmed. We're excited to have you on board.",
      
      // Tag-Based Redirection
      tag_based_redirection_enabled: false,
      tag_redirects: [] // Array of { tag_id: 101, url: "https://..." }
    };

    const form = reactive({ ...JSON.parse(JSON.stringify(defaultSettings)) });
    const isDirty = ref(false);
    const isLoading = ref(true);
    const hasError = ref(false);
    const isSaving = ref(false);
    let abortController = null;

    // Mock data for tags (Replace with actual AJAX loaded data in real app)
    const availableTags = ref([
      { id: 101, title: "VIP Customer" },
      { id: 102, title: "Weekly Newsletter" },
      { id: 103, title: "Product Updates" }
    ]);


    const normalizeTagOptions = (tags = []) => {
      if (!Array.isArray(tags)) return [];
      return tags
        .map((tag) => {
          if (!tag) return null;
          const id = tag.id ?? tag.tag_id ?? null;
          const name = tag.name ?? tag.tag_name ?? tag.title ?? "";
          if (id === null && !name) return null;
          return { id: id ?? null, name: name || "", label: name || "" };
        })
        .filter(Boolean);
    };

    const normalizeTagRedirectRules = (rules = [], tags = []) => {
      if (!Array.isArray(rules)) return [];

      const normalizedTags = normalizeTagOptions(tags);
      return rules.map((rule) => {
        if (!rule || typeof rule !== "object") {
          return { tag: "", tag_name: "", tag_id: null, url: "" };
        }

        const selectedTag = normalizedTags.find((tag) => {
          const ruleTagId = rule.tag_id ?? rule.id ?? null;
          const sameId = ruleTagId !== null && String(tag.id) === String(ruleTagId);
          const sameName =
            (rule.tag_name || rule.tag)
              ? String(rule.tag_name || rule.tag).toLowerCase() === String(tag.name || "").toLowerCase()
              : false;
          return sameId || sameName;
        });

        const tagName = rule.tag_name || selectedTag?.name || rule.tag || "";
        const tagValue = rule.tag || tagName || "";
        const tagId = rule.tag_id ?? selectedTag?.id ?? null;

        return {
          tag: tagValue,
          tag_name: tagName,
          tag_id: tagId,
          url: rule.url || ""
        };
      });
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
      formData.append('admin_settings_action', 'management_get_doubleoptin_info');
      formData.append('nonce', window.ccspmailer_admin?.nonce || 'dummy_nonce');

      fetch(window.ccspmailer_admin?.ajax_url || '/', {
        method: 'POST', credentials: 'same-origin', body: formData, signal: abortController.signal
      })
      .then(res => res.json())
      .then(data => {
        if (data.success && data.data) {
          const responseData = data.data || {};

          const formDataPayload = { ...responseData };
          delete formDataPayload.available_tags;
          delete formDataPayload.available_lists;
          delete formDataPayload.available_roles;

          formDataPayload.tag_redirect_rules = normalizeTagRedirectRules(
            formDataPayload.tag_redirect_rules || formDataPayload.tag_redirects || [],
            responseData.available_tags || []
          );

          formDataPayload.redirect_enabled = Boolean(formDataPayload.redirect_enabled);
          formDataPayload.tag_based_redirection_enabled = Boolean(formDataPayload.tag_based_redirection_enabled);

          Object.assign(form, formDataPayload);
          availableTags.value = normalizeTagOptions(responseData.available_tags || []);
          Object.assign(defaultSettings, JSON.parse(JSON.stringify(form)));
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
        emit("settings-loaded", { module: "DoubleOptin" });
      });
    };

    const saveSettings = () => {
      isSaving.value = true;
      const formData = new FormData();
      formData.append('action', 'ccspmailer_central_settings');
      formData.append('admin_settings_action', 'management_save_doubleoptin_info');
      formData.append('nonce', window.ccspmailer_admin?.nonce || 'dummy_nonce');

      const payload = {
        ...JSON.parse(JSON.stringify(form))
      };

      payload.tag_redirect_rules = normalizeTagRedirectRules(
        payload.tag_redirect_rules || [],
        availableTags.value
      );
      payload.redirect_enabled = Boolean(payload.redirect_enabled);
      payload.tag_based_redirection_enabled = Boolean(payload.tag_based_redirection_enabled);

      formData.append('doubleoptin_info', JSON.stringify(payload));

      fetch(window.ccspmailer_admin?.ajax_url || '/', {
        method: 'POST',
        credentials: 'same-origin',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          Object.assign(defaultSettings, JSON.parse(JSON.stringify(form)));
          checkDirty();
          ElMessage.success("Settings saved successfully!");
        } else {
          ElMessage.error("Failed to save settings.");
        }
      })
      .catch(err => ElMessage.error("Save error: " + err.message))
      .finally(() => isSaving.value = false);
    };

    const resetSettings = () => {
      Object.assign(form, JSON.parse(JSON.stringify(defaultSettings)));
      checkDirty();
      ElMessage.info("Form reset to last saved state.");
    };

    const onEditorContentChange = () => {
      checkDirty();
    };

    // Tag Redirection Helpers
    const addTagRedirect = () => {
      form.tag_redirect_rules.push({ tag: "", tag_name: "", tag_id: null, url: "" });
    };

    const removeTagRedirect = (index) => {
      form.tag_redirect_rules.splice(index, 1);
    };

    onMounted(() => fetchData());
    onBeforeUnmount(() => { if (abortController) abortController.abort(); });

    return {
      pageTitle, breadcrumb, form, isDirty, isLoading, hasError, isSaving,
      availableTags, fetchData, saveSettings, resetSettings, onEditorContentChange,
      addTagRedirect, removeTagRedirect
    };
  },

  template: `
    <div class="do_wrapper">
      <div class="do_page-header">
        <div class="do_header-left">
          <div class="do_breadcrumb">
            <i class="fas fa-folder"></i>
            <span v-for="(crumb, index) in breadcrumb" :key="index">
              <span class="do_breadcrumb-separator">/</span>
              <span :class="{ 'do_breadcrumb-active': index === breadcrumb.length - 1 }">{{ crumb }}</span>
            </span>
          </div>
          <h2 class="do_page-title">{{ pageTitle }}</h2>
        </div>
        <div class="do_header-right">
          <el-button @click="resetSettings" :disabled="!isDirty" size="medium">
            <i class="fas fa-undo"></i> Reset
          </el-button>
          <el-button type="success" @click="saveSettings" :loading="isSaving" :disabled="!isDirty" size="medium">
            <i class="fas fa-save"></i> Save Changes
          </el-button>
        </div>
      </div>

      <div class="do_form-content" v-if="!isLoading && !hasError">
        
        <!-- 1. Opt-In Configuration -->
        <div class="do_card">
          <div class="do_card-header">
            <i class="fas fa-check-double"></i> Opt-In Configuration
          </div>
          <div class="do_card-body">
            
            <div class="do_toggle-row">
              <div class="do_toggle-info">
                <label class="do_form-label">Enable Double Opt-In</label>
                <span class="do_help-text">Require users to confirm their email address before being added to lists. Highly recommended for compliance.</span>
              </div>
              <label class="do_switch">
                <input type="checkbox" v-model="form.enable_double_optin" />
                <span class="do_slider"></span>
              </label>
            </div>

            <div class="do_info-box" v-if="!form.enable_double_optin">
              <i class="fas fa-info-circle"></i>
              <span>Double Opt-In is currently disabled. Users will be added directly to your lists without email verification.</span>
            </div>

            <div v-if="form.enable_double_optin" style="margin-top: 24px;">
              <div class="do_form-group" style="margin-bottom: 0;">
                <label class="do_form-label">Confirmation Link Expiration (Days)</label>
                <input v-model.number="form.link_expiration_days" type="number" class="do_form_input" min="1" max="30">
                <span class="do_help-text">Number of days before the confirmation link expires and becomes invalid.</span>
              </div>
            </div>

          </div>
        </div>

        <!-- 2. Confirmation Email Request -->
        <div class="do_card" v-if="form.enable_double_optin">
          <div class="do_card-header">
            <i class="fas fa-envelope-open-text"></i> Confirmation Request Email
          </div>
          <div class="do_card-body">
            <div class="do_grid-2" style="margin-bottom: 24px;">
              <div class="do_form-group" style="margin-bottom: 0;">
                <label class="do_form-label">Email Subject</label>
                <input v-model="form.email_subject" type="text" class="do_form_input" placeholder="Subject">
              </div>
              <div class="do_form-group" style="margin-bottom: 0;">
                <label class="do_form-label">Email Preheader</label>
                <input v-model="form.email_preheader" type="text" class="do_form_input" placeholder="Short summary text shown in inbox">
              </div>
            </div>
            <span class="do_help-text" style="display: block; margin-top: -16px; margin-bottom: 24px;">
              The preheader is the short summary text that follows the subject line when an email is viewed in the inbox.
            </span>
          </div>
          
          <div class="do_editor-body">
            <label class="do_form-label" style="padding: 0 24px 10px;">Email Body</label>
            <EmailEditorPane
              v-model="form.email_body"
              editor-id="double-optin-tinymce-editor"
              :editor-height="350"
              data-attribute-name="editor-double-optin"
              instance-id="double-optin-editor"
              @update:modelValue="onEditorContentChange"
            />
            <div class="do_editor-footer">
              <i class="fas fa-lightbulb"></i>
              <span>Use <code v-pre>{{double_optin_emailconfirmation_link}}</code> shortcode to insert the unique confirmation link.</span>
            </div>
          </div>
        </div>

        <!-- 3. After Confirmation Settings -->
        <div class="do_card" v-if="form.enable_double_optin">
          <div class="do_card-header">
            <i class="fas fa-external-link-alt"></i> After Confirmation Settings
          </div>
          <div class="do_card-body">
            
            <!-- Tag Based Redirection -->
            <!-- Tag Based Redirection -->
            <div class="do_toggle-row">
              <div class="do_toggle-info">
                <label class="do_form-label">Enable Tag-Based Redirection</label>
                <span class="do_help-text">Redirect users to specific URLs based on the tags they are assigned upon confirmation.</span>
              </div>
              <label class="do_switch">
                <input type="checkbox" v-model="form.tag_based_redirection_enabled" />
                <span class="do_slider"></span>
              </label>
            </div>

            <div v-if="form.tag_based_redirection_enabled" class="do_sub-section" style="margin-top: 24px; border-top: none; padding-top: 0;">
              <div v-for="(redirect, index) in form.tag_redirect_rules" :key="index" class="do_map-row">
                <div class="do_form-group">
                  <label class="do_form-label">Tag</label>
                  <el-select
                    v-model="redirect.tag_id"
                    class="do_full_width"
                    placeholder="Select tag"
                    @change="(value) => {
                      const selectedTag = availableTags.find((tag) => String(tag.id) === String(value));
                      redirect.tag_id = value;
                      redirect.tag = selectedTag ? selectedTag.name : '';
                      redirect.tag_name = selectedTag ? selectedTag.name : '';
                    }"
                  >
                    <el-option
                      v-for="tag in availableTags"
                      :key="tag.id"
                      :label="tag.name"
                      :value="tag.id"
                    ></el-option>
                  </el-select>
                </div>

                <div class="do_form-group">
                  <label class="do_form-label">Redirect URL</label>
                  <input v-model="redirect.url" type="url" class="do_form_input" placeholder="https://yoursite.com/special-offer">
                </div>

                <button class="do_btn-icon-danger" @click="removeTagRedirect(index)" type="button">
                  <i class="fas fa-times"></i>
                </button>
              </div>

              <button class="do_btn-secondary" @click="addTagRedirect" type="button" style="margin-top: 15px;">
                <i class="fas fa-plus"></i> Add Tag Redirect Rule
              </button>
            </div>

            <!-- Redirect to URL Toggle -->
            <div class="do_toggle-row" style="margin-top: 24px;">
              <div class="do_toggle-info">
                <label class="do_form-label">Redirect to URL After Confirmation</label>
                <span class="do_help-text">Send users to a specific URL after they confirm their subscription.</span>
              </div>
              <label class="do_switch">
                <input type="checkbox" v-model="form.redirect_enabled" />
                <span class="do_slider"></span>
              </label>
            </div>

            <div v-if="form.redirect_enabled" class="do_form-group" style="margin-top: 24px;">
              <label class="do_form-label">Global Redirect URL (Optional)</label>
              <input v-model="form.redirect_url" type="url" class="do_form_input" placeholder="https://yoursite.com/welcome">
              <span class="do_help-text">Where users go after clicking the confirmation link if no tag-based rule matches. Leave blank for default message.</span>
            </div>


            <!-- Success Message -->
            <div class="do_form-group" style="margin-bottom: 0;" v-if="!form.redirect_url && !form.tag_based_redirection_enabled">
              <label class="do_form-label">Success Message</label>
              <textarea v-model="form.success_message" class="do_textarea" rows="3" placeholder="Thank you for confirming!"></textarea>
              <span class="do_help-text">Message displayed to users after they confirm their subscription (if no redirect URL is set).</span>
            </div>

          </div>
        </div>

        <!-- 4. Confirmation Receipt Email -->
        <div class="do_card" v-if="form.enable_double_optin">
          <div class="do_card-header">
            <i class="fas fa-paper-plane"></i> Confirmation Receipt Email
          </div>
          <div class="do_card-body">
            
            <div class="do_toggle-row">
              <div class="do_toggle-info">
                <label class="do_form-label">Send Confirmation Receipt</label>
                <span class="do_help-text">Send a follow-up email to the user immediately after they successfully confirm their subscription.</span>
              </div>
              <label class="do_switch">
                <input type="checkbox" v-model="form.send_confirmation_receipt" />
                <span class="do_slider"></span>
              </label>
            </div>

            <div v-if="form.send_confirmation_receipt" style="margin-top: 24px;">
              <div class="do_grid-2" style="margin-bottom: 24px;">
                <div class="do_form-group" style="margin-bottom: 0;">
                  <label class="do_form-label">Receipt Email Subject</label>
                  <input v-model="form.receipt_email_subject" type="text" class="do_form_input" placeholder="Subscription Confirmed!">
                </div>
                <div class="do_form-group" style="margin-bottom: 0;">
                  <label class="do_form-label">Receipt Email Preheader</label>
                  <input v-model="form.receipt_email_preheader" type="text" class="do_form_input" placeholder="Short summary text shown in inbox">
                </div>
              </div>
              <span class="do_help-text" style="display: block; margin-top: -16px;">
                The preheader text for the confirmation receipt email.
              </span>
            </div>
          </div>
          
          <div class="do_editor-body" v-if="form.send_confirmation_receipt">
            <label class="do_form-label" style="padding: 0 24px 10px;">Receipt Email Body</label>
            <EmailEditorPane
              v-model="form.receipt_email_body"
              editor-id="confirmation-receipt-tinymce-editor"
              :editor-height="300"
              data-attribute-name="editor-confirmation-receipt"
              instance-id="confirmation-receipt-editor"
              @update:modelValue="onEditorContentChange"
            />
            <div class="do_editor-footer">
              <i class="fas fa-lightbulb"></i>
              <span>Welcome the user and provide next steps or links to resources.</span>
            </div>
          </div>
        </div>

      </div>

      <div class="do_skeleton" v-if="isLoading">
        <el-skeleton :rows="12" animated />
      </div>

      <div class="do_error-state" v-if="hasError">
        <i class="fas fa-exclamation-triangle"></i>
        <h3>Failed to Load Settings</h3>
        <p>An error occurred while fetching your double opt-in configuration. Please try again.</p>
        <el-button type="primary" @click="fetchData">Retry</el-button>
      </div>
    </div>
  `
};