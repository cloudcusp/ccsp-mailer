import { ref, computed, watch, onMounted, onBeforeUnmount, nextTick, reactive } from 'vue';
import { ElNotification, ElMessageBox } from 'element-plus';

import {
    EmailEditor,
    DEFAULT_LABELS
} from '@lab2view/vue-email-editor';

/**
 * MjmlTemplateEditor
 * ------------------
 * A robust MJML email template editor.
 *
 * Layout
 *   ┌─ Header ────────────────────────────────────────────────────────┐
 *   │  Title + subtitle + template-name badge                          │
 *   │            [Shortcodes][Test Email][Preview][Back]                    │
 *   ├──────────────┬──────────────────────────────────────────────────┤
 *   │ Sidebar 25%  │  MJML EmailEditor  (75%)                          │
 *   │  Name|Ver    │   @lab2view/vue-email-editor                       │
 *   │  Category|Status                                                  │
 *   │  Description │                                                    │
 *   │  ─────────   │                                                    │
 *   │  [Cancel][Create/Update]                                          │
 *   │  ─────────   │                                                    │
 *   │  Minimap     │                                                    │
 *   └──────────────┴──────────────────────────────────────────────────┘
 *
 * Reused infrastructure (identical to EmailEditorPane)
 *   • Shortcodes list — the full 19-group catalog, same shape.
 *   • Test Email — same ccspmailer_admin ajax (send_test_email_editor).
 *
 * New REST endpoints (MJML template persistence only)
 *
 * These three calls all hit ONE dispatcher route:
 *
 *   POST  /wp-json/ccsp-mailer/v1/templates/mjml?action=get_mjml_template
 *   POST  /wp-json/ccsp-mailer/v1/templates/mjml?action=create_mjml_template
 *   POST  /wp-json/ccsp-mailer/v1/templates/mjml?action=edit_mjml_template
 *
 * The backend class CCSP_Mailer_MjmlTemplates registers a single REST
 * route and dispatches on the `action` query param (same pattern as
 * CCSP_Mailer_MyTasks). There are NO RESTful /templates/{id} paths and
 * no PUT verb — create and edit are both POST with action=.
 *
 * Auth: the WP REST nonce is sent as the X-WP-Nonce header. It is read
 * from (in priority order) window.CCSP_MJML_CONFIG.nonce,
 * window.wpApiSettings.nonce, or window.ccspmailer_admin rest_nonce.
 *
 * The `type` field stored on the template is always 'email' (the
 * backend filters editor_type='mjml' AND type='email' to scope rows to
 * this editor). Do NOT send 'mjml_email' — that value is rejected by
 * the type='email' filter and the row would not load back.
 *
 * CSS scoping
 *   Every class / id is prefixed with `mjml_` — see mjml-template-editor.css.
 */
const MjmlTemplateEditor = {
    name: 'MjmlTemplateEditor',

    components: {
        EmailEditor
    },

    template: `
        <div class="mjml_editor_root" :class="{ 'mjml_editor_root--loading': loading }" v-loading="loading">

            <!-- ════════════════════════════════════════════════ HEADER ════════════════════════════════════════════════ -->
            <header class="mjml_editor_header">
                <div class="mjml_editor_title_block">
                    <h1 class="mjml_editor_title">
                        <i class="fas fa-mail-bulk"></i>
                        MJML Email Editor
                    </h1>
                    <p class="mjml_editor_subtitle">Build responsive email templates with MJML.</p>
                    <span class="mjml_editor_template_badge" v-if="templateData.name">
                        <i class="fas fa-file-alt"></i>
                        {{ templateData.name }}
                    </span>
                </div>

                <div class="mjml_editor_actions">
                    <!-- Shortcodes Popover -->
                    <el-popover
                        placement="bottom-end"
                        :width="560"
                        trigger="click"
                        popper-class="mjml_popover_surface"
                        v-model:visible="shortcodesPopoverVisible"
                    >
                        <template #reference>
                            <el-button size="small" class="mjml_editor_action_btn">
                                <i class="fas fa-code"></i> Shortcodes
                            </el-button>
                        </template>

                        <div class="mjml_shortcode_popover">
                            <div class="mjml_shortcode_groups">
                                <div
                                    v-for="(group, gIndex) in shortcodes"
                                    :key="gIndex"
                                    class="mjml_group_label"
                                    :class="{ 'mjml_group_label--active': activeGroup === gIndex }"
                                    @click="activeGroup = gIndex"
                                >
                                    {{ group.label }}
                                </div>
                                <div class="mjml_group_learn_more">
                                    <el-button type="primary" link size="small">Learn More</el-button>
                                </div>
                            </div>

                            <div class="mjml_shortcode_items">
                                <el-input
                                    v-model="shortcodeSearch"
                                    size="small"
                                    placeholder="Search shortcodes..."
                                    clearable
                                    class="mjml_shortcode_search"
                                >
                                    <template #prefix><i class="fas fa-search"></i></template>
                                </el-input>

                                <div class="mjml_items_list">
                                    <div
                                        v-if="filteredShortcodes.length === 0"
                                        class="mjml_empty_state"
                                    >
                                        <i class="fas fa-inbox"></i>
                                        <p>No shortcodes match your search.</p>
                                    </div>

                                    <div
                                        v-for="(item, index) in filteredShortcodes"
                                        :key="index"
                                        class="mjml_shortcode_item"
                                    >
                                        <div class="mjml_shortcode_content">
                                            <div class="mjml_shortcode_key">{{ item.key }}</div>
                                            <div class="mjml_shortcode_value">{{ item.value }}</div>
                                        </div>
                                        <el-button
                                            type="primary"
                                            circle
                                            size="small"
                                            class="mjml_copy_btn"
                                            :title="'Copy ' + item.value"
                                            @click="copyToClipboard(item.value, item.key)"
                                        >
                                            <i class="fas fa-copy"></i>
                                        </el-button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </el-popover>

                    <!-- Test Email Popover -->
                    <el-popover
                        placement="bottom-end"
                        :width="360"
                        trigger="click"
                        popper-class="mjml_popover_surface"
                        v-model:visible="testEmailPopoverVisible"
                    >
                        <template #reference>
                            <el-button size="small" class="mjml_editor_action_btn">
                                <i class="fas fa-paper-plane"></i> Test Email
                            </el-button>
                        </template>

                        <div class="mjml_test_email">
                            <label class="mjml_test_email_label">Send test email to:</label>
                            <el-input
                                v-model="testEmailAddress"
                                placeholder="Enter email address"
                                type="email"
                                size="small"
                                clearable
                            />
                            <div class="mjml_test_email_actions">
                                <el-button size="small" @click="testEmailPopoverVisible = false">Cancel</el-button>
                                <el-button
                                    type="primary"
                                    size="small"
                                    @click="sendTestEmail"
                                    :loading="sendingTestEmail"
                                    :disabled="!testEmailAddress || sendingTestEmail"
                                >{{ sendingTestEmail ? 'Sending...' : 'Send Test' }}</el-button>
                            </div>
                        </div>
                    </el-popover>

                    <!-- Preview -->
                    <el-button size="small" class="mjml_editor_action_btn" @click="previewFullEmail">
                        <i class="fas fa-eye"></i> Preview
                    </el-button>

                    <!-- Back to Templates -->
                    <el-button size="small" type="info" plain class="mjml_editor_back_btn" @click="goBack">
                        <i class="fas fa-arrow-left"></i> Back to Templates
                    </el-button>
                </div>
            </header>

            <!-- ════════════════════════════════════════════════ BODY ═════════════════════════════════════════════════ -->
            <main class="mjml_editor_body">

                <!-- ───────────── LEFT SIDEBAR (25%) ───────────── -->
                <aside class="mjml_editor_sidebar">
                    <div class="mjml_editor_form">
                        <div class="mjml_form_section_title">
                            <i class="fas fa-sliders-h"></i>
                            {{ isEdit ? 'Edit Template' : 'Template Details' }}
                        </div>

                        <!-- Name + Version (same row) -->
                        <div class="mjml_field_row">
                            <div class="mjml_field mjml_field--grow">
                                <label class="mjml_field_label">
                                    Name <span class="mjml_req">*</span>
                                </label>
                                <el-input
                                    v-model="templateData.name"
                                    placeholder="Enter template name"
                                    clearable
                                    size="default"
                                    @input="generateSlug"
                                />
                            </div>
                            <div class="mjml_field mjml_field--narrow">
                                <label class="mjml_field_label">Version</label>
                                <el-input-number
                                    v-model="templateData.version"
                                    :min="1"
                                    :step="1"
                                    controls-position="right"
                                    style="width:100%"
                                />
                            </div>
                        </div>

                        <div class="mjml_slug" v-if="templateData.slug">
                            <span class="mjml_slug_key">Slug:</span>
                            <span class="mjml_slug_val">{{ templateData.slug }}</span>
                        </div>

                        <!-- Category + Status -->
                        <div class="mjml_field_row">
                            <div class="mjml_field">
                                <label class="mjml_field_label">Category</label>
                                <el-select
                                    v-model="templateData.category"
                                    placeholder="Select..."
                                    size="default"
                                    style="width:100%"
                                >
                                    <el-option label="Newsletter" value="newsletter" />
                                    <el-option label="Promotional" value="promotional" />
                                    <el-option label="Welcome" value="welcome" />
                                    <el-option label="Announcement" value="announcement" />
                                    <el-option label="Event" value="event" />
                                    <el-option label="Transactional" value="transactional" />
                                </el-select>
                            </div>

                            <div class="mjml_field">
                                <label class="mjml_field_label">Status</label>
                                <el-select
                                    v-model="templateData.status"
                                    placeholder="Select..."
                                    size="default"
                                    style="width:100%"
                                >
                                    <el-option label="Draft" value="draft" />
                                    <el-option label="Active" value="active" />
                                    <el-option label="Archived" value="archived" />
                                </el-select>
                            </div>
                        </div>

                        <!-- Description -->
                        <div class="mjml_field">
                            <label class="mjml_field_label">Description</label>
                            <el-input
                                v-model="templateData.description"
                                type="textarea"
                                :rows="3"
                                placeholder="Enter template description"
                                resize="none"
                            />
                        </div>
                    </div>

                    <!-- ───────────── ACTION BUTTONS (above minimap) ───────────── -->
                    <div class="mjml_sidebar_actions">
                        <el-button class="mjml_btn_cancel" @click="handleCancel">
                            Cancel
                        </el-button>
                        <el-button
                            type="primary"
                            class="mjml_btn_save"
                            :loading="saving"
                            @click="handleSave"
                        >
                            <i class="fas fa-save"></i>
                            {{ isEdit ? 'Update' : 'Create' }}
                        </el-button>
                    </div>

                    <!-- ───────────── MINIMAP PREVIEW ───────────── -->
                    <div class="mjml_minimap">
                        <div class="mjml_minimap_header">
                            <span class="mjml_minimap_title">
                                <i class="fas fa-map"></i> Minimap Preview
                            </span>
                            <span class="mjml_minimap_status" v-if="!compiledHtml">
                                <i class="fas fa-circle-notch fa-spin"></i> compiling…
                            </span>
                        </div>

                        <div class="mjml_minimap_viewport">
                            <div class="mjml_minimap_scaled" v-if="compiledHtml">
                                <iframe
                                    class="mjml_minimap_iframe"
                                    :srcdoc="compiledHtml"
                                    title="Minimap preview"
                                    sandbox="allow-same-origin"
                                    scrolling="no"
                                ></iframe>
                            </div>
                            <div class="mjml_minimap_placeholder" v-else>
                                <i class="fas fa-envelope-open-text"></i>
                                <p>Live email preview will appear here as you build.</p>
                            </div>
                        </div>
                    </div>
                </aside>

                <!-- ───────────── RIGHT MAIN EDITOR (75%) ───────────── -->
                <section class="mjml_editor_main">
                    <EmailEditor
                        ref="editorRef"
                        v-model="mjmlSource"
                        :labels="editorLabels"
                        :design-json="designJson"
                        :merge-tags="mergeTags"
                        :theme="emailEditorTheme"
                        @update:model-value="onMjmlUpdate"
                        @update:compiledHtml="onCompiledHtmlUpdate"
                        @update:compiled-html="onCompiledHtmlUpdate"
                        @update:designJson="onDesignJsonUpdate"
                        @update:design-json="onDesignJsonUpdate"
                        @ready="onReady"
                        @error="onError"
                    />
                </section>
            </main>
        </div>
    `,

    props: {
        /** Pass an existing template id to open in EDIT mode. */
        templateId: {
            type: [Number, String],
            default: null
        },

        /** Optionally pre-seed the whole template object instead of fetching by id. */
        initialTemplate: {
            type: Object,
            default: null
        },

        /** Override the REST API base URL (MJML template persistence only). */
        apiBaseUrl: {
            type: String,
            default: ''
        },

        /**
         * Shortcodes list — identical to EmailEditorPane's default prop.
         * Pass your own to override; otherwise the full built-in catalog is used.
         */
        shortcodes: {
            type: Array,
            default: () => DEFAULT_SHORTCODES
        }
    },

    emits: ['saved', 'cancelled'],

    setup(props, { emit }) {
        // ════════════════════════════════════════════ STATE ════════════════════════════════════════════
        const editorRef = ref(null);

        const loading = ref(false);
        const saving = ref(false);

        // ── Unsaved-change tracking (for the leave confirmation) ──
        // `savedMjml` holds the MJML source as it was at the last successful
        // save (or initial load). When the current `mjmlSource` differs from
        // it, the editor has unsaved changes and leaving should be confirmed.
        const savedMjml = ref('');
        // Set to true right after the user confirms "leave anyway" so the
        // beforeunload listener and subsequent navigation don't re-prompt.
        const leaveConfirmed = ref(false);

        const mjmlSource = ref(`<mjml>
  <mj-body background-color="#f4f5f7">
    <mj-section background-color="#ffffff" border-radius="8px">
      <mj-column>
        <mj-text font-size="22px" color="#1e293b" font-weight="700">
          Hello from CloudCusp!
        </mj-text>
        <mj-text font-size="14px" color="#475569">
          Start editing this MJML template. Use the toolbar above to insert
          shortcodes, blocks, or starter templates.
        </mj-text>
      </mj-column>
    </mj-section>
  </mj-body>
</mjml>`.trim());

        const compiledHtml = ref('');
        const designJson = ref(null);

        // Popover state
        const shortcodesPopoverVisible = ref(false);
        const testEmailPopoverVisible = ref(false);

        // Shortcodes
        const activeGroup = ref(0);
        const shortcodeSearch = ref('');

        // Test email
        const testEmailAddress = ref('');
        const sendingTestEmail = ref(false);

        // Template metadata form.
        // NOTE: `type` MUST be 'email' (not 'mjml_email'). The backend
        // CCSP_Mailer_MjmlTemplates filters rows by editor_type='mjml'
        // AND type='email'. Sending any other value would store a row the
        // editor can no longer load back.
        const templateData = reactive({
            id: props.templateId || 0,
            name: '',
            slug: '',
            description: '',
            category: 'newsletter',
            status: 'draft',
            type: 'email',
            version: 1,
            mjml: '',
            html: '',
            design_json: null,
            created_at: null,
            updated_at: null
        });

        const editorLabels = ref({ ...DEFAULT_LABELS });

        const mergeTags = computed(() => {
            // Flatten the shortcode groups into a flat merge-tag list for the
            // vue-email-editor's merge-tag picker.
            const flat = [];
            for (const group of props.shortcodes) {
                for (const item of (group.items || [])) {
                    flat.push({ name: item.key, value: item.value });
                }
            }
            return flat;
        });

        const emailEditorTheme = ref({
            primaryColor: '#3b82f6',
            borderRadius: '8px'
        });

        const isEdit = computed(() => !!templateData.id);

        // True when the editor content has changed since the last save / load.
        const hasUnsavedChanges = computed(() => {
            // While a save or initial load is in flight, don't treat as dirty.
            if (saving.value || loading.value) return false;
            const current = mjmlSource.value || '';
            const saved = savedMjml.value;
            // No snapshot yet and there's content → dirty (new, unsaved template).
            if (!saved && current.trim()) return true;
            return current !== saved;
        });

        // ════════════════════════════════════════════ ccspmailer_admin HELPERS ════════════════════════════════════════════
        /**
         * Resolve the global ccspmailer_admin object injected by the WP plugin.
         * Same source EmailEditorPane uses. Returns null when not present.
         */
        const getMailerAdmin = () => {
            if (typeof window !== 'undefined' && window.ccspmailer_admin) {
                return window.ccspmailer_admin;
            }
            return null;
        };

        const requireMailerAdmin = () => {
            const admin = getMailerAdmin();
            if (!admin || !admin.ajax_url || !admin.nonce) {
                ElNotification({
                    title: 'Configuration missing',
                    message: 'window.ccspmailer_admin is not available. The plugin ajax bridge cannot be reached.',
                    type: 'error',
                    duration: 4000,
                    position: 'bottom-right'
                });
                return null;
            }
            return admin;
        };

        /**
         * Fire the same admin-ajax action EmailEditorPane uses.
         * Builds a FormData with action=ccspmailer_admin_action, admin_action=<name>,
         * nonce, plus any extra fields. Returns parsed JSON or null on failure.
         */
        const fireAdminAjax = async (adminAction, extraFields = {}) => {
            const admin = requireMailerAdmin();
            if (!admin) return null;

            const formData = new FormData();
            formData.append('action', 'ccspmailer_admin_action');
            formData.append('admin_action', adminAction);
            formData.append('nonce', admin.nonce);
            for (const [k, v] of Object.entries(extraFields)) {
                formData.append(k, (v && typeof v === 'object') ? JSON.stringify(v) : v);
            }

            try {
                const response = await fetch(admin.ajax_url, { method: 'POST', body: formData });
                const data = await response.json();
                return data;
            } catch (err) {
                console.error('[mjml_editor] admin-ajax failed:', adminAction, err);
                ElNotification({
                    title: 'Error',
                    message: 'Network error while calling ' + adminAction,
                    type: 'error',
                    duration: 3000,
                    position: 'bottom-right'
                });
                return null;
            }
        };

        // ════════════════════════════════════════════ REST API (MJML template persistence only) ════════════════════════════════════════════
        //
        // The backend class CCSP_Mailer_MjmlTemplates registers ONE REST
        // route and dispatches on the `action` query param:
        //
        //   POST /wp-json/ccsp-mailer/v1/templates/mjml?action=<name>
        //
        // (namespace is "ccsp-mailer/v1" — with a hyphen — and the route
        // is "/templates/mjml"). There are no /templates/{id} paths and
        // no PUT verb. Create / edit / get are all POST with action=.
        //
        // Auth: the WP REST nonce is sent as X-WP-Nonce. It is resolved
        // from, in priority order:
        //   1. window.CCSP_MJML_CONFIG.nonce           (explicit override)
        //   2. window.CCSP_MJML_CONFIG.headers['X-WP-Nonce']
        //   3. window.wpApiSettings.nonce              (WP standard)
        //   4. window.ccspmailer_admin.rest_nonce      (plugin bridge)
        const cfg = (typeof window !== 'undefined' && window.CCSP_MJML_CONFIG) || {};

        // ★ Fix #4: namespace is "ccsp-mailer/v1" (hyphenated), matching
        //   the backend's rest_namespace config.
        const API_BASE = props.apiBaseUrl || cfg.apiBaseUrl || '/wp-json/ccsp-mailer/v1';

        // ★ Fix #6: resolve the WP REST nonce and inject it as X-WP-Nonce
        //   automatically. Callers can still override via cfg.headers.
        const resolveRestNonce = () => {
            if (cfg.nonce) return cfg.nonce;
            if (cfg.headers && cfg.headers['X-WP-Nonce']) return cfg.headers['X-WP-Nonce'];
            if (typeof window !== 'undefined' && window.wpApiSettings && window.wpApiSettings.nonce) {
                return window.wpApiSettings.nonce;
            }
            if (typeof window !== 'undefined' && window.ccspmailer_admin && window.ccspmailer_admin.rest_nonce) {
                return window.ccspmailer_admin.rest_nonce;
            }
            return '';
        };
        const REST_NONCE = resolveRestNonce();

        const AUTH_HEADERS = {
            ...(REST_NONCE ? { 'X-WP-Nonce': REST_NONCE } : {}),
            ...(cfg.headers || cfg.authHeaders || {})
        };

        /**
         * Build the dispatcher URL for a given action.
         * Returns the absolute URL: `${API_BASE}/templates/mjml?action=<name>`.
         * Extra query params (e.g. template_id) can be passed via `extra`.
         */
        const buildDispatcherUrl = (action, extra = {}) => {
            const base = API_BASE.replace(/\/$/, '') + '/templates/mjml';
            const params = new URLSearchParams({ action });
            for (const [k, v] of Object.entries(extra)) {
                if (v !== undefined && v !== null && v !== '') params.append(k, v);
            }
            return base + '?' + params.toString();
        };

        /**
         * Fire a request against the single dispatcher route.
         *
         * @param {string} action   Dispatcher action (e.g. 'get_mjml_template').
         * @param {object} opts     { method:'POST'|'GET', body:object|string, query:{k:v} }
         * @returns {Promise<{ok:boolean,status:number,data:any}>}
         */
        const apiRequest = async (action, opts = {}) => {
            const url = buildDispatcherUrl(action, opts.query || {});
            const headers = {
                'Accept': 'application/json',
                ...(opts.body && !(opts.body instanceof FormData) ? { 'Content-Type': 'application/json' } : {}),
                ...AUTH_HEADERS,
                ...(opts.headers || {})
            };
            const fetchOpts = { method: opts.method || 'POST', headers };
            if (opts.body !== undefined && opts.body !== null) {
                fetchOpts.body = opts.body;
            }
            let response;
            try {
                response = await fetch(url, fetchOpts);
            } catch (networkErr) {
                console.error('[mjml_editor] network error:', networkErr);
                ElNotification({
                    title: 'Network Error',
                    message: 'Could not reach the server. Please check your connection.',
                    type: 'error',
                    duration: 4000,
                    position: 'bottom-right'
                });
                return { ok: false, status: 0, data: { message: networkErr.message } };
            }
            let data = null;
            const ct = response.headers.get('content-type') || '';
            if (ct.includes('application/json')) {
                data = await response.json().catch(() => null);
            } else {
                data = await response.text().catch(() => '');
            }
            return { ok: response.ok, status: response.status, data };
        };

        // ════════════════════════════════════════════ EDITOR HANDLERS ════════════════════════════════════════════
        const onMjmlUpdate = (value) => { mjmlSource.value = value || ''; };
        const onCompiledHtmlUpdate = (value) => { compiledHtml.value = value || ''; };
        const onDesignJsonUpdate = (value) => { designJson.value = value || null; };

        const onReady = () => {
            console.log('[mjml_editor] EmailEditor ready');
            try {
                const html = editorRef.value?.getHtml?.();
                if (html) compiledHtml.value = html;
                const mjml = editorRef.value?.getMjml?.();
                if (mjml) mjmlSource.value = mjml;
            } catch (e) {
                console.warn('[mjml_editor] initial pull failed', e);
            }
        };

        const onError = (error) => {
            console.error('[mjml_editor] EmailEditor error:', error);
            ElNotification({
                title: 'Editor Error',
                message: (error && (error.message || error)) || 'The MJML editor reported an error.',
                type: 'error',
                duration: 4000,
                position: 'bottom-right'
            });
        };

        // ════════════════════════════════════════════ SLUG ════════════════════════════════════════════
        const generateSlug = () => {
            if (!templateData.name) { templateData.slug = ''; return; }
            templateData.slug = templateData.name
                .toLowerCase()
                .trim()
                .replace(/[^\w\s-]/g, '')
                .replace(/\s+/g, '-')
                .replace(/-+/g, '-');
        };

        // ════════════════════════════════════════════ COMPUTED: FILTERED SHORTCODES ════════════════════════════════════════════
        const filteredShortcodes = computed(() => {
            const group = props.shortcodes?.[activeGroup.value];
            if (!group) return [];
            const search = (shortcodeSearch.value || '').toLowerCase();
            if (!search) return group.items;
            return group.items.filter(item =>
                (item.key || '').toLowerCase().includes(search) ||
                (item.value || '').toLowerCase().includes(search)
            );
        });

        // ════════════════════════════════════════════ CLIPBOARD ════════════════════════════════════════════
        const copyToClipboard = async (text, label) => {
            try {
                await navigator.clipboard.writeText(text);
                ElNotification({
                    title: 'Copied!',
                    message: `Shortcode <strong>${text}</strong> for <strong>${label}</strong> copied to clipboard`,
                    dangerouslyUseHTMLString: true,
                    type: 'success',
                    duration: 2000,
                    position: 'bottom-right'
                });
            } catch (e) {
                console.error('[mjml_editor] copy failed', e);
                ElNotification({
                    title: 'Error',
                    message: 'Failed to copy to clipboard.',
                    type: 'error',
                    duration: 3000,
                    position: 'bottom-right'
                });
            }
        };

        // ════════════════════════════════════════════ TEST EMAIL — same ajax as EmailEditorPane ════════════════════════════════════════════
        const sendTestEmail = async () => {
            if (!testEmailAddress.value || !testEmailAddress.value.includes('@')) {
                ElNotification({
                    title: 'Warning',
                    message: 'Please enter a valid email address',
                    type: 'warning',
                    duration: 3000,
                    position: 'bottom-right'
                });
                return;
            }
            sendingTestEmail.value = true;
            const emailContent = getCompiledHtml();
            const data = await fireAdminAjax('send_test_email_editor', {
                email: testEmailAddress.value,
                subject: 'Test Email from MJML Editor',
                content: emailContent,
                keep_global_header: '0',
                keep_global_footer: '0'
            });
            if (data && data.success) {
                ElNotification({
                    title: 'Success',
                    message: 'Test email sent successfully to ' + testEmailAddress.value,
                    type: 'success',
                    duration: 3000,
                    position: 'bottom-right'
                });
                testEmailPopoverVisible.value = false;
                testEmailAddress.value = '';
            } else {
                ElNotification({
                    title: 'Error',
                    message: (data && data.data) || 'Failed to send test email',
                    type: 'error',
                    duration: 3000,
                    position: 'bottom-right'
                });
            }
            sendingTestEmail.value = false;
        };

        // ════════════════════════════════════════════ FULL PREVIEW ════════════════════════════════════════════
        const previewFullEmail = () => {
            const html = getCompiledHtml();
            if (!html || !html.trim()) {
                ElNotification({
                    title: 'Nothing to preview',
                    message: 'Compile or build some MJML first.',
                    type: 'warning',
                    duration: 3000,
                    position: 'bottom-right'
                });
                return;
            }
            const w = window.open('', 'mjml_preview', 'width=900,height=720,scrollbars=yes,resizable=yes');
            if (!w) {
                ElNotification({
                    title: 'Popup blocked',
                    message: 'Allow pop-ups to preview the email.',
                    type: 'warning',
                    duration: 3000,
                    position: 'bottom-right'
                });
                return;
            }
            w.document.write(`<!DOCTYPE html><html><head><meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>MJML Preview</title>
                <style>body{margin:0;padding:24px;background:#f4f5f7;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif}
                .wrap{max-width:640px;margin:0 auto;background:#fff;border-radius:8px;box-shadow:0 4px 24px rgba(0,0,0,.08);overflow:hidden}</style>
                </head><body><div class="wrap">${html}</div></body></html>`);
            w.document.close();
            w.focus();
        };

        // ════════════════════════════════════════════ GETTERS ════════════════════════════════════════════
        const getMjml = () => editorRef.value?.getMjml?.() || mjmlSource.value;
        const getHtml = () => editorRef.value?.getHtml?.() || compiledHtml.value;
        const getCompiledHtml = getHtml;
        const getDocument = () => editorRef.value?.getDocument?.() || null;
        const getDesignJson = () => editorRef.value?.getDesignJson?.() || designJson.value;
        const undo = () => editorRef.value?.undo?.();
        const redo = () => editorRef.value?.redo?.();

        // ════════════════════════════════════════════ LOAD EXISTING TEMPLATE (EDIT MODE) — REST ════════════════════════════════════════════
        const loadTemplate = async () => {
            if (props.initialTemplate) {
                applyTemplate(props.initialTemplate);
                return;
            }
            if (!props.templateId) return;

            loading.value = true;
            try {
                // ★ Dispatcher pattern: POST to /templates/mjml?action=get_mjml_template
                //   with template_id as a query param. The backend reads it
                //   via $request->get_param('template_id') (with an 'id'
                //   fallback). No RESTful /{id} path, no GET verb.
                const res = await apiRequest('get_mjml_template', {
                    method: 'POST',
                    query: { template_id: props.templateId }
                });
                const tpl = res.ok ? (res.data?.data || res.data) : null;
                if (res.ok && tpl) {
                    applyTemplate(tpl);
                } else {
                    ElNotification({
                        title: 'Load failed',
                        message: res.data?.data?.message || res.data?.message || 'Could not load the template.',
                        type: 'error',
                        duration: 4000,
                        position: 'bottom-right'
                    });
                }
            } catch (err) {
                console.error('[mjml_editor] loadTemplate', err);
                ElNotification({
                    title: 'Error',
                    message: 'Failed to load template: ' + err.message,
                    type: 'error',
                    duration: 4000,
                    position: 'bottom-right'
                });
            } finally {
                loading.value = false;
            }
        };

        const applyTemplate = (tpl) => {
            Object.assign(templateData, {
                id: tpl.id || 0,
                name: tpl.name || '',
                slug: tpl.slug || '',
                description: tpl.description || '',
                category: tpl.category || 'newsletter',
                status: tpl.status || 'draft',
                type: tpl.type || 'email',
                version: tpl.version || 1,
                mjml: tpl.mjml || '',
                html: tpl.html || '',
                design_json: tpl.design_json || null,
                created_at: tpl.created_at || null,
                updated_at: tpl.updated_at || null
            });

            if (tpl.mjml) {
                mjmlSource.value = tpl.mjml;
                // Snapshot the loaded content so it isn't treated as "unsaved".
                savedMjml.value = tpl.mjml;
                nextTick(() => {
                    try {
                        if (editorRef.value) {
                            if (typeof editorRef.value.loadMjml === 'function') {
                                editorRef.value.loadMjml(tpl.mjml);
                            } else if (typeof editorRef.value.setMjml === 'function') {
                                editorRef.value.setMjml(tpl.mjml);
                            }
                        }
                    } catch (e) {
                        console.warn('[mjml_editor] loadMjml after applyTemplate', e);
                    }
                });
            }
            if (tpl.design_json) {
                designJson.value = tpl.design_json;
                nextTick(() => {
                    try { editorRef.value?.loadDesign?.(tpl.design_json); } catch (e) { /* ignore */ }
                });
            }
            if (tpl.html) {
                compiledHtml.value = tpl.html;
            }
        };

        // ════════════════════════════════════════════ SAVE (CREATE / UPDATE) — REST ════════════════════════════════════════════
        const handleSave = async () => {
            // 1. Validate
            if (!templateData.name || !templateData.name.trim()) {
                ElNotification({
                    title: 'Missing name',
                    message: 'Template name is required.',
                    type: 'warning',
                    duration: 3000,
                    position: 'bottom-right'
                });
                return false;
            }

            // 2. Pull the latest MJML + HTML from the editor.
            const currentMjml = getMjml();
            if (!currentMjml || !currentMjml.trim()) {
                ElNotification({
                    title: 'Empty content',
                    message: 'Build some MJML before saving.',
                    type: 'warning',
                    duration: 3000,
                    position: 'bottom-right'
                });
                return false;
            }

            // 3. Confirm overwrite when editing.
            if (isEdit.value) {
                try {
                    await ElMessageBox.confirm(
                        'Save changes to this template? The previous version will be overwritten.',
                        'Update template',
                        { confirmButtonText: 'Update', cancelButtonText: 'Cancel', type: 'warning' }
                    );
                } catch (cancelled) {
                    return false; // user dismissed
                }
            }

            saving.value = true;

            // 4. Build payload.
            // `type` is 'email' — see the note on templateData above. The
            // backend stores type='email' + editor_type='mjml' and filters
            // on both, so any other value here would orphan the row.
            const payload = {
                name: templateData.name.trim(),
                slug: templateData.slug,
                description: templateData.description || '',
                category: templateData.category || 'newsletter',
                status: templateData.status || 'draft',
                type: 'email',
                version: templateData.version || 1,
                mjml: currentMjml,
                html: compiledHtml.value || '',
                design_json: getDesignJson() || null
            };

            try {
                let res;
                // ★ Dispatcher pattern (no PUT, no RESTful /{id} path):
                //   edit   → POST /templates/mjml?action=edit_mjml_template   + template_id query
                //   create → POST /templates/mjml?action=create_mjml_template
                // The backend reads template_id from the query string for edit.
                if (isEdit.value) {
                    res = await apiRequest('edit_mjml_template', {
                        method: 'POST',
                        query: { template_id: templateData.id },
                        body: JSON.stringify(payload)
                    });
                } else {
                    res = await apiRequest('create_mjml_template', {
                        method: 'POST',
                        body: JSON.stringify(payload)
                    });
                }

                const saved = res.ok ? (res.data?.data || res.data) : null;
                if (res.ok && saved) {
                    if (saved.id) templateData.id = saved.id;
                    if (saved.slug) templateData.slug = saved.slug;
                    if (saved.html) compiledHtml.value = saved.html;
                    templateData.updated_at = saved.updated_at || templateData.updated_at;

                    // Record the saved snapshot so leave-detection knows we're clean.
                    savedMjml.value = getMjml() || currentMjml;

                    ElNotification({
                        title: 'Success',
                        message: isEdit.value ? 'Template updated.' : 'Template created.',
                        type: 'success',
                        duration: 3000,
                        position: 'bottom-right'
                    });
                    emit('saved', { ...templateData, mjml: currentMjml, html: compiledHtml.value });
                    return true;
                } else {
                    ElNotification({
                        title: 'Save failed',
                        message: res.data?.data?.message || res.data?.message || 'The server rejected the template.',
                        type: 'error',
                        duration: 4000,
                        position: 'bottom-right'
                    });
                    return false;
                }
            } catch (err) {
                console.error('[mjml_editor] handleSave', err);
                ElNotification({
                    title: 'Error',
                    message: 'Failed to save template: ' + err.message,
                    type: 'error',
                    duration: 4000,
                    position: 'bottom-right'
                });
                return false;
            } finally {
                saving.value = false;
            }
        };

        // ════════════════════════════════════════════ CANCEL / BACK / LEAVE CONFIRM ════════════════════════════════════════════
        /**
         * Ask the user what to do with unsaved changes before leaving.
         * Returns one of: 'save' | 'discard' | 'cancel'.
         * Returns 'cancel' if the user closes the dialog or hits Escape.
         */
        const confirmLeave = async (reason = 'leave the editor') => {
            if (!hasUnsavedChanges.value) return 'discard';

            try {
                const action = await ElMessageBox.confirm(
                    `You have unsaved changes. Save the email HTML before ${reason}?`,
                    'Unsaved changes',
                    {
                        confirmButtonText: 'Save',
                        cancelButtonText: "Don't save",
                        distinguishCancelAndClose: true,
                        type: 'warning'
                    }
                );
                // confirmButtonText clicked → resolves to the action string
                return action === 'confirm' ? 'save' : 'discard';
            } catch (action) {
                // 'cancel' → Don't save ; 'close' → X / Esc → stay
                return action === 'cancel' ? 'discard' : 'cancel';
            }
        };

        /**
         * Actually navigate away from the editor screen. Sets a flag first so
         * the beforeunload listener doesn't re-prompt for the same departure.
         */
        const navigateAway = () => {
            leaveConfirmed.value = true;
            if (window.location && window.location.hash !== undefined) {
                window.location.hash = '#/templates';
            }
            emit('cancelled');
        };

        const handleCancel = async () => {
            const choice = await confirmLeave('leaving');
            if (choice === 'cancel') return;            // stay
            if (choice === 'save') {
                const ok = await handleSave();
                // handleSave returns true on success, false/undefined otherwise.
                if (!ok) return;                        // save failed → stay
            }
            navigateAway();
        };

        const goBack = async () => {
            const choice = await confirmLeave('going back to templates');
            if (choice === 'cancel') return;            // stay
            if (choice === 'save') {
                const ok = await handleSave();
                if (!ok) return;
            }
            navigateAway();
        };

        // Browser-level guard: tab close, reload, manual URL change.
        const onBeforeUnload = (event) => {
            if (hasUnsavedChanges.value && !leaveConfirmed.value) {
                event.preventDefault();
                event.returnValue = '';          // Chrome requires this
                return '';                        // legacy
            }
        };

        // ════════════════════════════════════════════ LIFECYCLE ════════════════════════════════════════════
        onMounted(() => {
            if (props.templateId || props.initialTemplate) {
                loadTemplate();
            }
            // Browser-level guard for tab close / reload / manual URL change.
            window.addEventListener('beforeunload', onBeforeUnload);
        });

        onBeforeUnmount(() => {
            window.removeEventListener('beforeunload', onBeforeUnload);
            // vue-email-editor cleans up after itself.
        });

        // ════════════════════════════════════════════ RETURN ════════════════════════════════════════════
        return {
            // refs
            editorRef,

            // state
            loading,
            saving,
            mjmlSource,
            compiledHtml,
            designJson,
            templateData,
            editorLabels,
            emailEditorTheme,

            // popovers
            shortcodesPopoverVisible,
            testEmailPopoverVisible,

            // shortcodes
            activeGroup,
            shortcodeSearch,
            filteredShortcodes,
            copyToClipboard,

            // test email
            testEmailAddress,
            sendingTestEmail,
            sendTestEmail,

            // computed
            mergeTags,
            isEdit,

            // editor handlers
            onMjmlUpdate,
            onCompiledHtmlUpdate,
            onDesignJsonUpdate,
            onReady,
            onError,

            // form helpers
            generateSlug,

            // actions
            handleSave,
            handleCancel,
            goBack,
            previewFullEmail,

            // editor getters (exposed for parent / debugging)
            getMjml,
            getHtml,
            getCompiledHtml,
            getDocument,
            getDesignJson,
            undo,
            redo
        };
    }
};

/* ════════════════════════════════════════════════════════════════════════
   DEFAULT_SHORTCODES
   The exact same 19-group catalog EmailEditorPane uses as its default prop.
   Kept here so the MJML editor ships with an identical shortcode library.
   ════════════════════════════════════════════════════════════════════════ */
const DEFAULT_SHORTCODES = [
    { label: 'Subscriber Info', items: [
        { key: 'Email', value: '{{subscriber_email}}' },{ key: 'First Name', value: '{{subscriber_first_name}}' },
        { key: 'Last Name', value: '{{subscriber_last_name}}' },{ key: 'Full Name', value: '{{subscriber_full_name}}' },
        { key: 'Name', value: '{{subscriber_name}}' },{ key: 'Phone', value: '{{subscriber_phone}}' },
        { key: 'Prefix (Mr./Ms.)', value: '{{subscriber_prefix}}' },{ key: 'Status', value: '{{subscriber_status}}' },
        { key: 'Contact Type', value: '{{subscriber_contact_type}}' },{ key: 'Subscriber ID', value: '{{subscriber_id}}' },
        { key: 'Unique ID', value: '{{subscriber_unique_id}}' }
    ]},
    { label: 'Address Info', items: [
        { key: 'Address Line 1', value: '{{subscriber_address_line_1}}' },{ key: 'Address Line 2', value: '{{subscriber_address_line_2}}' },
        { key: 'City', value: '{{subscriber_city}}' },{ key: 'State/Province', value: '{{subscriber_state}}' },
        { key: 'Postal Code', value: '{{subscriber_postal_code}}' },{ key: 'Country', value: '{{subscriber_country}}' },
        { key: 'Timezone', value: '{{subscriber_timezone}}' },{ key: 'Latitude', value: '{{subscriber_latitude}}' },
        { key: 'Longitude', value: '{{subscriber_longitude}}' },{ key: 'Full Address', value: '{{subscriber_full_address}}' }
    ]},
    { label: 'Personal Details', items: [
        { key: 'Date of Birth', value: '{{subscriber_date_of_birth}}' },{ key: 'Age Group', value: '{{subscriber_age_group}}' },
        { key: 'Avatar URL', value: '{{subscriber_avatar_url}}' },{ key: 'Avatar Image HTML', value: '{{subscriber_avatar_img}}' },
        { key: 'Life Time Value', value: '{{subscriber_life_time_value}}' },{ key: 'Total Points', value: '{{subscriber_total_points}}' }
    ]},
    { label: 'Subscription Dates', items: [
        { key: 'Subscribed Date', value: '{{subscriber_subscribed_date}}' },{ key: 'Subscribed Time', value: '{{subscriber_subscribed_time}}' },
        { key: 'Subscribed DateTime', value: '{{subscriber_subscribed_datetime}}' },{ key: 'Confirmed Date', value: '{{subscriber_confirmed_date}}' },
        { key: 'Confirmed Time', value: '{{subscriber_confirmed_time}}' },{ key: 'Unsubscribed Date', value: '{{subscriber_unsubscribed_date}}' },
        { key: 'Days Subscribed', value: '{{subscriber_days_subscribed}}' },{ key: 'Subscription Duration', value: '{{subscriber_subscription_duration}}' }
    ]},
    { label: 'Activity Tracking', items: [
        { key: 'Last Activity Date', value: '{{subscriber_last_activity_date}}' },{ key: 'Last Activity Time', value: '{{subscriber_last_activity_time}}' },
        { key: 'Last Activity Type', value: '{{subscriber_last_activity}}' },{ key: 'Days Since Activity', value: '{{subscriber_days_since_activity}}' },
        { key: 'Engagement Level', value: '{{subscriber_engagement_level}}' }
    ]},
    { label: 'Source Information', items: [
        { key: 'IP Address', value: '{{subscriber_ip_address}}' },{ key: 'Referrer URL', value: '{{subscriber_referrer}}' },
        { key: 'Referrer Domain', value: '{{subscriber_referrer_domain}}' },{ key: 'User Agent', value: '{{subscriber_user_agent}}' }
    ]},
    { label: 'Engagement Status', items: [
        { key: 'Is Active (yes/no)', value: '{{is_active}}' },{ key: 'Is Pending (yes/no)', value: '{{is_pending}}' },
        { key: 'Is Unsubscribed (yes/no)', value: '{{is_unsubscribed}}' },{ key: 'Is Bounced (yes/no)', value: '{{is_bounced}}' },
        { key: 'Is Complained (yes/no)', value: '{{is_complained}}' }
    ]},
    { label: 'Lists & Tags', items: [
        { key: 'All Lists', value: '{{subscriber_lists}}' },{ key: 'List Count', value: '{{subscriber_list_count}}' },
        { key: 'First List', value: '{{first_list}}' },{ key: 'Last List', value: '{{last_list}}' },
        { key: 'All Tags', value: '{{subscriber_tags}}' },{ key: 'Tag Count', value: '{{subscriber_tag_count}}' },
        { key: 'First Tag', value: '{{first_tag}}' },{ key: 'Last Tag', value: '{{last_tag}}' },
        { key: 'All Segments', value: '{{subscriber_segments}}' },{ key: 'Segment Count', value: '{{subscriber_segment_count}}' }
    ]},
    { label: 'Current Date & Time', items: [
        { key: 'Current Date', value: '{{current_date}}' },{ key: 'Current Time', value: '{{current_time}}' },
        { key: 'Current DateTime', value: '{{current_datetime}}' },{ key: 'Current Year', value: '{{current_year}}' },
        { key: 'Current Month (number)', value: '{{current_month}}' },{ key: 'Current Month (name)', value: '{{current_month_name}}' },
        { key: 'Current Month (short)', value: '{{current_month_short}}' },{ key: 'Current Day (date)', value: '{{current_day}}' },
        { key: 'Current Day (name)', value: '{{current_day_name}}' },{ key: 'Current Day (short)', value: '{{current_day_short}}' },
        { key: 'Current Week Number', value: '{{current_week}}' },{ key: 'Current Quarter', value: '{{current_quarter}}' }
    ]},
    { label: 'Future Dates (+ days)', items: [
        { key: 'Tomorrow (+1 day)', value: '{{tomorrow}}' },{ key: '+1 Day', value: '{{date_plus_1}}' },
        { key: '+2 Days', value: '{{date_plus_2}}' },{ key: '+3 Days', value: '{{date_plus_3}}' },
        { key: '+5 Days', value: '{{date_plus_5}}' },{ key: '+7 Days (1 week)', value: '{{date_plus_7}}' },
        { key: '+14 Days (2 weeks)', value: '{{date_plus_14}}' },{ key: '+30 Days (1 month)', value: '{{date_plus_30}}' },
        { key: '+60 Days (2 months)', value: '{{date_plus_60}}' },{ key: '+90 Days (3 months)', value: '{{date_plus_90}}' },
        { key: '+6 Months', value: '{{date_plus_6m}}' },{ key: '+1 Year', value: '{{date_plus_1y}}' }
    ]},
    { label: 'Past Dates (- days)', items: [
        { key: '-1 Day', value: '{{date_minus_1}}' },{ key: '-7 Days (1 week ago)', value: '{{date_minus_7}}' },
        { key: '-30 Days (1 month ago)', value: '{{date_minus_30}}' },{ key: '-90 Days (3 months ago)', value: '{{date_minus_90}}' }
    ]},
    { label: 'Future Times (+ hours)', items: [
        { key: '+1 Hour', value: '{{time_plus_1h}}' },{ key: '+2 Hours', value: '{{time_plus_2h}}' },
        { key: '+24 Hours (1 day)', value: '{{time_plus_24h}}' }
    ]},
    { label: 'Special Dates', items: [
        { key: 'Next Week', value: '{{next_week}}' },{ key: 'Next Month', value: '{{next_month}}' },
        { key: 'Next Year', value: '{{next_year}}' },{ key: 'Last Week', value: '{{last_week}}' },
        { key: 'Last Month', value: '{{last_month}}' },{ key: 'End of Month', value: '{{month_end}}' },
        { key: 'Start of Next Month', value: '{{next_month_start}}' }
    ]},
    { label: 'Holidays & Seasons', items: [
        { key: 'Christmas (Dec 25)', value: '{{christmas}}' },{ key: 'New Year (Jan 1)', value: '{{new_year}}' },
        { key: 'Easter Sunday', value: '{{easter}}' },{ key: 'Thanksgiving (US)', value: '{{thanksgiving}}' }
    ]},
    { label: 'Countdown Timers', items: [
        { key: 'Days until Month End', value: '{{days_until_month_end}}' },{ key: 'Days until Year End', value: '{{days_until_year_end}}' },
        { key: 'Days until Next Month', value: '{{days_until_next_month}}' }
    ]},
    { label: 'Site & Company', items: [
        { key: 'Site Name', value: '{{site_name}}' },{ key: 'Site Title', value: '{{site_title}}' },
        { key: 'Site URL', value: '{{site_url}}' },{ key: 'Site Home URL', value: '{{site_home}}' },
        { key: 'Site Description', value: '{{site_description}}' },{ key: 'Site Tagline', value: '{{site_tagline}}' },
        { key: 'Site Language', value: '{{site_language}}' },{ key: 'Admin Email', value: '{{admin_email}}' },
        { key: 'WordPress Version', value: '{{wordpress_version}}' },{ key: 'WordPress Charset', value: '{{wordpress_charset}}' }
    ]},
    { label: 'Company Details', items: [
        { key: 'Company Name', value: '{{company_name}}' },{ key: 'Company Address', value: '{{company_address}}' },
        { key: 'Company Phone', value: '{{company_phone}}' },{ key: 'Company Website', value: '{{company_website}}' },
        { key: 'Company Email', value: '{{company_email}}' },{ key: 'Company Tax ID', value: '{{company_tax_id}}' }
    ]},
    { label: 'Action Links', items: [
        { key: 'Unsubscribe Link', value: '{{unsubscribe_link}}' },{ key: 'Manage Preferences Link', value: '{{manage_preferences_link}}' },
        { key: 'View in Browser Link', value: '{{view_in_browser}}' },{ key: 'Double Opt-in Email Confirmation Link', value: '{{double_optin_emailconfirmation_link}}' }
    ]},
    { label: 'Random Values', items: [
        { key: 'Random Number (1-999)', value: '{{random_number}}' },{ key: 'Random Code (6 chars)', value: '{{random_code}}' },
        { key: 'Random Code (12 chars)', value: '{{random_code_12}}' }
    ]}
];

export default MjmlTemplateEditor;