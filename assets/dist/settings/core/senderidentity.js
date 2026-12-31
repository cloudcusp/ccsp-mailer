import { ref, reactive, onMounted, onBeforeUnmount, watch } from "vue";
import { ElMessage, ElNotification } from "element-plus";

// Import the EmailEditorPane component exactly as requested
import EmailEditorPane from '../../components/emaileditorpane.js';

export default {
  name: "SenderIdentitySettings",
  components: { EmailEditorPane },
  emits: ["dirty-change", "settings-loaded", "settings-error"],
  setup(props, { emit }) {
    const pageTitle = ref("Sender Identity & Global Email");
    const breadcrumb = ref(["Core Settings", "Sender Identity"]);
    
    const defaultSettings = {
      from_name: "",
      from_email: "",
      reply_to: "",
      reply_to_name: "Support Team",
      header: "<p>Global Header</p>",
      footer: "<p>Global Footer</p>"
    };

    const form = reactive({ ...JSON.parse(JSON.stringify(defaultSettings)) });
    const isDirty = ref(false);
    const isLoading = ref(true);
    const hasError = ref(false);
    const isSaving = ref(false);
    let abortController = null;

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
      formData.append('admin_settings_action', 'core_get_sender_identity_info');
      formData.append('nonce', window.ccspmailer_admin?.nonce || 'dummy_nonce');

      fetch(window.ccspmailer_admin?.ajax_url || '/', {
        method: 'POST', credentials: 'same-origin', body: formData, signal: abortController.signal
      })
      .then(res => res.json())
      .then(data => {
        if (data.success && data.data) {
          Object.assign(form, data.data);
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
        emit("settings-loaded", { module: "SenderIdentity" });
      });
    };

    const saveSettings = () => {
      isSaving.value = true;
      const formData = new FormData();
      formData.append('action', 'ccspmailer_central_settings');
      formData.append('admin_settings_action', 'core_save_sender_identity_info');
      formData.append('nonce', window.ccspmailer_admin?.nonce || 'dummy_nonce');
      formData.append('sender_identity_info', JSON.stringify(form));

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

    // Method to handle editor content changes (if needed for explicit tracking, though v-model handles it)
    const onEditorContentChange = (field) => {
      checkDirty();
    };

    onMounted(() => fetchData());
    onBeforeUnmount(() => { if (abortController) abortController.abort(); });

    return {
      pageTitle, breadcrumb, form, isDirty, isLoading, hasError, isSaving,
      fetchData, saveSettings, resetSettings, onEditorContentChange
    };
  },

  template: `
    <div class="si_wrapper">
      <div class="si_page-header">
        <div class="si_header-left">
          <div class="si_breadcrumb">
            <i class="fas fa-folder"></i>
            <span v-for="(crumb, index) in breadcrumb" :key="index">
              <span class="si_breadcrumb-separator">/</span>
              <span :class="{ 'si_breadcrumb-active': index === breadcrumb.length - 1 }">{{ crumb }}</span>
            </span>
          </div>
          <h2 class="si_page-title">{{ pageTitle }}</h2>
        </div>
        <div class="si_header-right">
          <el-button @click="resetSettings" :disabled="!isDirty" size="medium">
            <i class="fas fa-undo"></i> Reset
          </el-button>
          <el-button type="success" @click="saveSettings" :loading="isSaving" :disabled="!isDirty" size="medium">
            <i class="fas fa-save"></i> Save Changes
          </el-button>
        </div>
      </div>

      <div class="si_form-content" v-if="!isLoading && !hasError">
        
        <!-- Sender Identity Card -->
        <div class="si_card">
          <div class="si_card-header"><i class="fas fa-user-circle"></i> Sender Identity</div>
          <div class="si_card-body">
            <div class="si_grid-2">
              <div class="si_form-group">
                <label class="si_form-label">From Name</label>
                <input v-model="form.from_name" type="text" class="si_form_input" placeholder="Your Company Name">
              </div>
              <div class="si_form-group">
                <label class="si_form-label">From Email</label>
                <input v-model="form.from_email" type="email" class="si_form_input" placeholder="noreply@yoursite.com">
              </div>
            </div>
            <div class="si_grid-2">
              <div class="si_form-group">
                <label class="si_form-label">Reply To</label>
                <input v-model="form.reply_to" type="email" class="si_form_input" placeholder="support@yoursite.com">
              </div>
              <div class="si_form-group">
                <label class="si_form-label">Reply To Name</label>
                <input v-model="form.reply_to_name" type="text" class="si_form_input" placeholder="Support Team">
              </div>
            </div>
          </div>
        </div>

        <!-- Global Header Editor Card -->
        <div class="si_card" data-editor-global-header>
          <div class="si_card-header">
            <i class="fas fa-heading"></i> Global Header
            <p class="si_help-text" style="margin: 0;">
              This content will appear at the top of all emails. Use the editor below to design your email header.
            </p>
          </div>
          <div class="si_editor-body">
            <EmailEditorPane
              v-model="form.header"
              editor-id="global-header-tinymce-editor"
              :editor-height="450"
              data-attribute-name="editor-global-header"
              instance-id="global-header-editor"
              @update:modelValue="onEditorContentChange('header')"
            />
          </div>
        </div>

        <!-- Global Footer Editor Card -->
        <div class="si_card" data-editor-global-footer>
          <div class="si_card-header">
            <i class="fas fa-grip-lines"></i> Global Footer
            <p class="si_help-text" style="margin: 0;">
              This content will appear at the bottom of all emails. Include unsubscribe links and company details here.
            </p>
          </div>
          <div class="si_editor-body">
            <EmailEditorPane
              v-model="form.footer"
              editor-id="global-footer-tinymce-editor"
              :editor-height="450"
              data-attribute-name="editor-global-footer"
              instance-id="global-footer-editor"
              @update:modelValue="onEditorContentChange('footer')"
            />
          </div>
        </div>

      </div>

      <div class="si_skeleton" v-if="isLoading">
        <el-skeleton :rows="8" animated />
      </div>

      <div class="si_error-state" v-if="hasError">
        <i class="fas fa-exclamation-triangle"></i>
        <h3>Failed to Load Settings</h3>
        <p>An error occurred while fetching your sender identity. Please try again.</p>
        <el-button type="primary" @click="fetchData">Retry</el-button>
      </div>
    </div>
  `
};