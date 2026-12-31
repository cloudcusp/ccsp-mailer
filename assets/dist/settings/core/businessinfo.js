import { ref, reactive, onMounted, onBeforeUnmount, watch } from "vue";
import { ElMessage, ElNotification } from "element-plus";

export default {
  name: "BusinessInfoSettings",
  emits: ["dirty-change", "settings-loaded", "settings-error"],
  setup(props, { emit }) {
    const pageTitle = ref("Business Information");
    const breadcrumb = ref(["Core Settings", "Business Info"]);
    
    const defaultSettings = {
      name: "",
      legal_name: "",
      address: "123 Main Street, NY",
      country: "US",
      logo: "",
      favicon: "",
      admin_email: "",
      privacy_policy_url: "",
      terms_conditions_url: "",
      support_contact_url: "",
      cookie_policy_url: "",
      cancellation_policy_url: "",
      refund_policy_url: "",
      social_media_links: [{ name: "Facebook", url: "" }]
    };

    const form = reactive({ ...JSON.parse(JSON.stringify(defaultSettings)) });
    const isDirty = ref(false);
    const isLoading = ref(true);
    const hasError = ref(false);
    const isSaving = ref(false);
    let abortController = null;

    // Comprehensive Country List
    const countryList = [
      { code: "AF", name: "Afghanistan" }, { code: "AL", name: "Albania" }, { code: "DZ", name: "Algeria" },
      { code: "AD", name: "Andorra" }, { code: "AO", name: "Angola" }, { code: "AG", name: "Antigua and Barbuda" },
      { code: "AR", name: "Argentina" }, { code: "AM", name: "Armenia" }, { code: "AU", name: "Australia" },
      { code: "AT", name: "Austria" }, { code: "AZ", name: "Azerbaijan" }, { code: "BS", name: "Bahamas" },
      { code: "BH", name: "Bahrain" }, { code: "BD", name: "Bangladesh" }, { code: "BB", name: "Barbados" },
      { code: "BY", name: "Belarus" }, { code: "BE", name: "Belgium" }, { code: "BZ", name: "Belize" },
      { code: "BJ", name: "Benin" }, { code: "BT", name: "Bhutan" }, { code: "BO", name: "Bolivia" },
      { code: "BA", name: "Bosnia and Herzegovina" }, { code: "BW", name: "Botswana" }, { code: "BR", name: "Brazil" },
      { code: "BN", name: "Brunei" }, { code: "BG", name: "Bulgaria" }, { code: "BF", name: "Burkina Faso" },
      { code: "BI", name: "Burundi" }, { code: "KH", name: "Cambodia" }, { code: "CM", name: "Cameroon" },
      { code: "CA", name: "Canada" }, { code: "CV", name: "Cape Verde" }, { code: "CF", name: "Central African Republic" },
      { code: "TD", name: "Chad" }, { code: "CL", name: "Chile" }, { code: "CN", name: "China" },
      { code: "CO", name: "Colombia" }, { code: "KM", name: "Comoros" }, { code: "CG", name: "Congo" },
      { code: "CD", name: "Congo (DRC)" }, { code: "CR", name: "Costa Rica" }, { code: "CI", name: "Côte d'Ivoire" },
      { code: "HR", name: "Croatia" }, { code: "CU", name: "Cuba" }, { code: "CY", name: "Cyprus" },
      { code: "CZ", name: "Czech Republic" }, { code: "DK", name: "Denmark" }, { code: "DJ", name: "Djibouti" },
      { code: "DM", name: "Dominica" }, { code: "DO", name: "Dominican Republic" }, { code: "EC", name: "Ecuador" },
      { code: "EG", name: "Egypt" }, { code: "SV", name: "El Salvador" }, { code: "GQ", name: "Equatorial Guinea" },
      { code: "ER", name: "Eritrea" }, { code: "EE", name: "Estonia" }, { code: "ET", name: "Ethiopia" },
      { code: "FJ", name: "Fiji" }, { code: "FI", name: "Finland" }, { code: "FR", name: "France" },
      { code: "GA", name: "Gabon" }, { code: "GM", name: "Gambia" }, { code: "GE", name: "Georgia" },
      { code: "DE", name: "Germany" }, { code: "GH", name: "Ghana" }, { code: "GR", name: "Greece" },
      { code: "GD", name: "Grenada" }, { code: "GT", name: "Guatemala" }, { code: "GN", name: "Guinea" },
      { code: "GW", name: "Guinea-Bissau" }, { code: "GY", name: "Guyana" }, { code: "HT", name: "Haiti" },
      { code: "HN", name: "Honduras" }, { code: "HK", name: "Hong Kong" }, { code: "HU", name: "Hungary" },
      { code: "IS", name: "Iceland" }, { code: "IN", name: "India" }, { code: "ID", name: "Indonesia" },
      { code: "IR", name: "Iran" }, { code: "IQ", name: "Iraq" }, { code: "IE", name: "Ireland" },
      { code: "IL", name: "Israel" }, { code: "IT", name: "Italy" }, { code: "JM", name: "Jamaica" },
      { code: "JP", name: "Japan" }, { code: "JO", name: "Jordan" }, { code: "KZ", name: "Kazakhstan" },
      { code: "KE", name: "Kenya" }, { code: "KI", name: "Kiribati" }, { code: "KP", name: "Korea (North)" },
      { code: "KR", name: "Korea (South)" }, { code: "KW", name: "Kuwait" }, { code: "KG", name: "Kyrgyzstan" },
      { code: "LA", name: "Laos" }, { code: "LV", name: "Latvia" }, { code: "LB", name: "Lebanon" },
      { code: "LS", name: "Lesotho" }, { code: "LR", name: "Liberia" }, { code: "LY", name: "Libya" },
      { code: "LI", name: "Liechtenstein" }, { code: "LT", name: "Lithuania" }, { code: "LU", name: "Luxembourg" },
      { code: "MO", name: "Macao" }, { code: "MK", name: "Macedonia" }, { code: "MG", name: "Madagascar" },
      { code: "MW", name: "Malawi" }, { code: "MY", name: "Malaysia" }, { code: "MV", name: "Maldives" },
      { code: "ML", name: "Mali" }, { code: "MT", name: "Malta" }, { code: "MR", name: "Mauritania" },
      { code: "MU", name: "Mauritius" }, { code: "MX", name: "Mexico" }, { code: "MD", name: "Moldova" },
      { code: "MC", name: "Monaco" }, { code: "MN", name: "Mongolia" }, { code: "ME", name: "Montenegro" },
      { code: "MA", name: "Morocco" }, { code: "MZ", name: "Mozambique" }, { code: "MM", name: "Myanmar" },
      { code: "NA", name: "Namibia" }, { code: "NP", name: "Nepal" }, { code: "NL", name: "Netherlands" },
      { code: "NZ", name: "New Zealand" }, { code: "NI", name: "Nicaragua" }, { code: "NE", name: "Niger" },
      { code: "NG", name: "Nigeria" }, { code: "NO", name: "Norway" }, { code: "OM", name: "Oman" },
      { code: "PK", name: "Pakistan" }, { code: "PA", name: "Panama" }, { code: "PG", name: "Papua New Guinea" },
      { code: "PY", name: "Paraguay" }, { code: "PE", name: "Peru" }, { code: "PH", name: "Philippines" },
      { code: "PL", name: "Poland" }, { code: "PT", name: "Portugal" }, { code: "QA", name: "Qatar" },
      { code: "RO", name: "Romania" }, { code: "RU", name: "Russia" }, { code: "RW", name: "Rwanda" },
      { code: "SA", name: "Saudi Arabia" }, { code: "SN", name: "Senegal" }, { code: "RS", name: "Serbia" },
      { code: "SC", name: "Seychelles" }, { code: "SL", name: "Sierra Leone" }, { code: "SG", name: "Singapore" },
      { code: "SK", name: "Slovakia" }, { code: "SI", name: "Slovenia" }, { code: "SO", name: "Somalia" },
      { code: "ZA", name: "South Africa" }, { code: "SS", name: "South Sudan" }, { code: "ES", name: "Spain" },
      { code: "LK", name: "Sri Lanka" }, { code: "SD", name: "Sudan" }, { code: "SR", name: "Suriname" },
      { code: "SE", name: "Sweden" }, { code: "CH", name: "Switzerland" }, { code: "SY", name: "Syria" },
      { code: "TW", name: "Taiwan" }, { code: "TJ", name: "Tajikistan" }, { code: "TZ", name: "Tanzania" },
      { code: "TH", name: "Thailand" }, { code: "TL", name: "Timor-Leste" }, { code: "TG", name: "Togo" },
      { code: "TT", name: "Trinidad and Tobago" }, { code: "TN", name: "Tunisia" }, { code: "TR", name: "Turkey" },
      { code: "TM", name: "Turkmenistan" }, { code: "UG", name: "Uganda" }, { code: "UA", name: "Ukraine" },
      { code: "AE", name: "United Arab Emirates" }, { code: "GB", name: "United Kingdom" }, { code: "US", name: "United States" },
      { code: "UY", name: "Uruguay" }, { code: "UZ", name: "Uzbekistan" }, { code: "VU", name: "Vanuatu" },
      { code: "VE", name: "Venezuela" }, { code: "VN", name: "Vietnam" }, { code: "YE", name: "Yemen" },
      { code: "ZM", name: "Zambia" }, { code: "ZW", name: "Zimbabwe" }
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
      if (abortController) abortController.abort();
      abortController = new AbortController();
      isLoading.value = true;
      hasError.value = false;

      const formData = new FormData();
      formData.append('action', 'ccspmailer_central_settings');
      formData.append('admin_settings_action', 'core_get_business_info');
      formData.append('nonce', window.ccspmailer_admin?.nonce || 'dummy_nonce');
      formData.append('filters', JSON.stringify({}));

      fetch(window.ccspmailer_admin?.ajax_url || '/', {
        method: 'POST',
        credentials: 'same-origin',
        body: formData,
        signal: abortController.signal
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
        emit("settings-loaded", { module: "BusinessInfo" });
      });
    };

    const saveSettings = () => {
      isSaving.value = true;
      const formData = new FormData();
      formData.append('action', 'ccspmailer_central_settings');
      formData.append('admin_settings_action', 'core_save_business_info');
      formData.append('nonce', window.ccspmailer_admin?.nonce || 'dummy_nonce');
      formData.append('business_info', JSON.stringify(form));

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

    const addSocialLink = () => {
      form.social_media_links.push({ name: "", url: "" });
    };
    const removeSocialLink = (index) => {
      form.social_media_links.splice(index, 1);
    };

    // WordPress Media Uploader Integration
    const uploadImage = (field) => {
      if (typeof wp === 'undefined' || !wp.media) {
        ElMessage.error("WordPress media uploader not available.");
        return;
      }
      
      const frame = wp.media({
        title: `Select ${field === 'logo' ? 'Company Logo' : 'Favicon'}`,
        multiple: false,
        library: { type: 'image' }
      });

      frame.on('select', () => {
        const attachment = frame.state().get('selection').first().toJSON();
        form[field] = attachment.url;
      });

      frame.open();
    };

    onMounted(() => fetchData());
    onBeforeUnmount(() => { if (abortController) abortController.abort(); });

    return {
      pageTitle, breadcrumb, form, isDirty, isLoading, hasError, isSaving,
      countryList, fetchData, saveSettings, resetSettings, addSocialLink, removeSocialLink, uploadImage
    };
  },

  template: `
    <div class="bi_wrapper">
      <div class="bi_page-header">
        <div class="bi_header-left">
          <div class="bi_breadcrumb">
            <i class="fas fa-folder"></i>
            <span v-for="(crumb, index) in breadcrumb" :key="index">
              <span class="bi_breadcrumb-separator">/</span>
              <span :class="{ 'bi_breadcrumb-active': index === breadcrumb.length - 1 }">{{ crumb }}</span>
            </span>
          </div>
          <h2 class="bi_page-title">{{ pageTitle }}</h2>
        </div>
        <div class="bi_header-right">
          <el-button @click="resetSettings" :disabled="!isDirty" size="medium">
            <i class="fas fa-undo"></i> Reset
          </el-button>
          <el-button type="success" @click="saveSettings" :loading="isSaving" :disabled="!isDirty" size="medium">
            <i class="fas fa-save"></i> Save Changes
          </el-button>
        </div>
      </div>

      <div class="bi_form-content" v-if="!isLoading && !hasError">
        
        <!-- Company Details -->
        <div class="bi_card">
          <div class="bi_card-header">
            <i class="fas fa-building"></i> Company Details
          </div>
          <div class="bi_card-body">
            <div class="bi_grid-2">
              <div class="bi_form-group">
                <label class="bi_form-label">
                  Company Name
                  <el-tooltip content="The public name of your company." placement="top">
                    <i class="fas fa-info-circle bi_info-icon"></i>
                  </el-tooltip>
                </label>
                <input v-model="form.name" type="text" class="bi_form_input" placeholder="Your Company Name">
              </div>
              <div class="bi_form-group">
                <label class="bi_form-label">
                  Legal Business Name
                  <el-tooltip content="The official registered name of your business entity." placement="top">
                    <i class="fas fa-info-circle bi_info-icon"></i>
                  </el-tooltip>
                </label>
                <input v-model="form.legal_name" type="text" class="bi_form_input" placeholder="Official registered name">
              </div>
            </div>
            <div class="bi_form-group">
              <label class="bi_form-label">Company Address</label>
              <textarea v-model="form.address" class="bi_textarea" rows="3" placeholder="Physical Address"></textarea>
              <span class="bi_help-text">Included in email footers for compliance.</span>
            </div>
            <div class="bi_form-group">
              <label class="bi_form-label">
                Country
                <el-tooltip content="Used for localized formatting and compliance rules." placement="top">
                  <i class="fas fa-info-circle bi_info-icon"></i>
                </el-tooltip>
              </label>
              <el-select v-model="form.country" filterable clearable placeholder="Select Country" class="bi_full_width">
                <el-option v-for="country in countryList" :key="country.code" :label="country.name" :value="country.code" />
              </el-select>
            </div>
          </div>
        </div>

        <!-- Branding & Media -->
        <div class="bi_card">
          <div class="bi_card-header">
            <i class="fas fa-image"></i> Branding & Media
          </div>
          <div class="bi_card-body">
            <div class="bi_grid-2">
              <div class="bi_form-group">
                <label class="bi_form-label">
                  Company Logo
                  <el-tooltip content="Recommended size: 260x60px. Used in email headers and receipts." placement="top">
                    <i class="fas fa-info-circle bi_info-icon"></i>
                  </el-tooltip>
                </label>
                <div class="bi_media-uploader">
                  <input v-model="form.logo" type="text" class="bi_form_input" placeholder="URL to logo">
                  <button type="button" class="bi_btn-secondary" @click="uploadImage('logo')">
                    <i class="fas fa-upload"></i>
                  </button>
                </div>
                <div class="bi_media-preview" v-if="form.logo">
                  <img :src="form.logo" class="bi_preview-img" alt="Company Logo">
                </div>
              </div>
              <div class="bi_form-group">
                <label class="bi_form-label">
                  Favicon
                  <el-tooltip content="Recommended size: 60x60px. Used as the browser tab icon." placement="top">
                    <i class="fas fa-info-circle bi_info-icon"></i>
                  </el-tooltip>
                </label>
                <div class="bi_media-uploader">
                  <input v-model="form.favicon" type="text" class="bi_form_input" placeholder="URL to favicon">
                  <button type="button" class="bi_btn-secondary" @click="uploadImage('favicon')">
                    <i class="fas fa-upload"></i>
                  </button>
                </div>
                <div class="bi_media-preview" v-if="form.favicon">
                  <img :src="form.favicon" class="bi_preview-favicon" alt="Favicon">
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Admin Email -->
        <div class="bi_card">
          <div class="bi_card-header"><i class="fas fa-envelope"></i> Admin Email</div>
          <div class="bi_card-body">
            <div class="bi_form-group">
              <label class="bi_form-label">
                Admin Email
                <el-tooltip content="Where system notifications and reports are sent. Multiple emails can be separated by comma." placement="top">
                  <i class="fas fa-info-circle bi_info-icon"></i>
                </el-tooltip>
              </label>
              <input v-model="form.admin_email" type="email" class="bi_form_input" placeholder="e.g., admin@yourdomain.com">
            </div>
          </div>
        </div>

        <!-- Legal & Compliance -->
        <div class="bi_card">
          <div class="bi_card-header"><i class="fas fa-file-contract"></i> Legal & Compliance</div>
          <div class="bi_card-body">
            <div class="bi_form-group">
              <label class="bi_form-label">Privacy Policy URL</label>
              <input v-model="form.privacy_policy_url" type="url" class="bi_form_input" placeholder="https://yoursite.com/privacy-policy">
              <span class="bi_help-text">Link to your privacy policy page for compliance.</span>
            </div>
            <div class="bi_form-group">
              <label class="bi_form-label">Terms & Conditions URL</label>
              <input v-model="form.terms_conditions_url" type="url" class="bi_form_input" placeholder="https://yoursite.com/terms">
              <span class="bi_help-text">Link to your terms and conditions page.</span>
            </div>
            <div class="bi_form-group">
              <label class="bi_form-label">Cookie Policy URL</label>
              <input v-model="form.cookie_policy_url" type="url" class="bi_form_input" placeholder="https://yoursite.com/cookie-policy">
              <span class="bi_help-text">Link to your cookie policy page.</span>
            </div>
            <div class="bi_form-group">
              <label class="bi_form-label">Support Contact URL</label>
              <input v-model="form.support_contact_url" type="url" class="bi_form_input" placeholder="https://yoursite.com/contact-support">
              <span class="bi_help-text">Link to your contact us page.</span>
            </div>
            <div class="bi_form-group">
              <label class="bi_form-label">Cancellation Policy URL</label>
              <input v-model="form.cancellation_policy_url" type="url" class="bi_form_input" placeholder="https://yoursite.com/cancellation-policy">
              <span class="bi_help-text">Link to your cancellation policy page.</span>
            </div>
            <div class="bi_form-group">
              <label class="bi_form-label">Refund Policy URL</label>
              <input v-model="form.refund_policy_url" type="url" class="bi_form_input" placeholder="https://yoursite.com/refund-policy">
              <span class="bi_help-text">Link to your refund policy page.</span>
            </div>
          </div>
        </div>

        <!-- Social Media Links -->
        <div class="bi_card">
          <div class="bi_card-header"><i class="fas fa-share-alt"></i> Social Media Links</div>
          <div class="bi_card-body">
            <p class="bi_help-text" style="margin-top: 0; margin-bottom: 16px;">
              Add your company's social media profiles. You can add multiple links.
            </p>
            <div v-for="(social, index) in form.social_media_links" :key="index" class="bi_social-row">
              <input v-model="social.name" type="text" class="bi_form_input" placeholder="e.g., Facebook, Twitter, LinkedIn" style="flex: 0.4;">
              <input v-model="social.url" type="url" class="bi_form_input" placeholder="https://..." style="flex: 1;">
              <button class="bi_btn-icon-danger" @click="removeSocialLink(index)" type="button">
                <i class="fas fa-times"></i>
              </button>
            </div>
            <button class="bi_btn-secondary" @click="addSocialLink" type="button" style="margin-top: 10px;">
              <i class="fas fa-plus"></i> Add Social Media Link
            </button>
          </div>
        </div>

      </div>

      <div class="bi_skeleton" v-if="isLoading">
        <el-skeleton :rows="12" animated />
      </div>

      <div class="bi_error-state" v-if="hasError">
        <i class="fas fa-exclamation-triangle"></i>
        <h3>Failed to Load Settings</h3>
        <p>An error occurred while fetching your business information. Please try again.</p>
        <el-button type="primary" @click="fetchData">Retry</el-button>
      </div>
    </div>
  `
};