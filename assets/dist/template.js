import { createApp, ref, reactive, computed, onMounted, watch, nextTick } from 'vue';
import ElementPlus,{ElNotification, ElLoading, ElMessage, ElMessageBox} from 'element-plus';

import JSZip from 'jszip';

// Import child components (Adjust paths as necessary for your project structure)
// v8.5 SYNC: also pull the EmailEditorPane's exported allowlist validator and
// sanitizer so this module enforces the SAME email-safety rules when it saves
// template content to the backend DB (imported names come straight from
// ./components/emaileditorpane.js — one module, one set of rules).
import EmailEditorPane, { ccspemlValidateEmailHtml, ccspemlSanitizeEmailHtml } from './components/emaileditorpane.js';


        
        /**
         * Template Editor Modal Component (Reusable)
         * Updated Layout: Compact header, Tabbed Editor, Inline Popovers.

         */
        const TemplateEditor = ({
            name: 'TemplateEditor',

            components: {
                EmailEditorPane
            },

            template: `
                <el-dialog
                    :model-value="visible"
                    :show-close="false"
                    :close-on-click-modal="false"
                    :close-on-press-escape="true"
                    width="100vw"
                    top="0"
                    :lock-scroll="true"
                    show-header="false"
                    header-class="cptdt_template-editor-header"
                    :destroy-on-close="true"
                    class="cptdt_template-editor-modal"
                    modal-class="cptdt_overlay"
                    @close="handleClose"
                    @update:model-value="(val) => !val && handleClose()"
                >
                    <div v-loading="loading" class="cptdt_layout">

                        <!-- ═══ LEFT: Configuration Panel (30%) ═══ -->
                        <aside class="cptdt_config-panel">

                            <!-- Panel Header -->
                            <header class="cptdt_config-header">
                                <h3 class="cptdt_config-title">
                                    <i class="fas fa-file-alt"></i>
                                    {{ isEdit ? 'Edit Template' : 'Create Template' }}
                                </h3>
                            </header>

                            <!-- Scrollable Form Body -->
                            <div class="cptdt_config-body">

                                <!-- Name -->
                                <div class="cptdt_field">
                                    <label class="cptdt_field-label">Name <span class="cptdt_req">*</span></label>
                                    <el-input
                                        v-model="templateData.name"
                                        placeholder="Enter template name"
                                        clearable
                                        @input="generateSlug"
                                        size="default"
                                    />
                                    <div class="cptdt_slug" v-if="templateData.slug">
                                        <span class="cptdt_slug-key">Slug:</span>
                                        <span class="cptdt_slug-val">{{ templateData.slug }}</span>
                                    </div>
                                </div>

                                <!-- Category + Status -->
                                <div class="cptdt_field-row">
                                    <div class="cptdt_field">
                                        <label class="cptdt_field-label">Category</label>
                                        <el-select v-model="templateData.category" placeholder="Select..." size="default" style="width:100%">
                                            <el-option label="Newsletter" value="newsletter" />
                                            <el-option label="Promotional" value="promotional" />
                                            <el-option label="Welcome" value="welcome" />
                                            <el-option label="Announcement" value="announcement" />
                                            <el-option label="Event" value="event" />
                                            <el-option label="Transactional" value="transactional" />
                                        </el-select>
                                    </div>
                                    <div class="cptdt_field">
                                        <label class="cptdt_field-label">Status</label>
                                        <el-select v-model="templateData.status" placeholder="Select..." size="default" style="width:100%">
                                            <el-option label="Draft" value="draft" />
                                            <el-option label="Active" value="active" />
                                            <el-option label="Archived" value="archived" />
                                        </el-select>
                                    </div>
                                </div>

                                <!-- Description -->
                                <div class="cptdt_field">
                                    <label class="cptdt_field-label">Description</label>
                                    <el-input
                                        v-model="templateData.description"
                                        type="textarea"
                                        :rows="3"
                                        placeholder="Enter template description"
                                        resize="none"
                                    />
                                    <div class="cptdt_type-row">
                                        <span class="cptdt_type-key">Type:</span>
                                        <el-tag :type="templateData.type === 'email' ? 'success' : 'info'" size="small" effect="dark">
                                            {{ templateData.type }}
                                        </el-tag>
                                    </div>
                                </div>

                                <!-- Email Subject + Preheader -->
                                <div class="cptdt_field-row">
                                    <div class="cptdt_field">
                                        <label class="cptdt_field-label">Email Subject</label>
                                        <el-input
                                            v-model="templateData.email_subject"
                                            placeholder="Enter email subject"
                                            clearable
                                        />
                                    </div>
                                    <div class="cptdt_field">
                                        <label class="cptdt_field-label">Email Preheader</label>
                                        <el-input
                                            v-model="templateData.email_preheader"
                                            placeholder="Preview text in inbox"
                                            clearable
                                        />
                                    </div>
                                </div>

                                <!-- Thumbnail + Version -->
                                <div class="cptdt_field-row">
                                    <div class="cptdt_field cptdt_field--grow">
                                        <label class="cptdt_field-label">Email Thumbnail</label>
                                        <el-input
                                            v-model="templateData.email_thumbnail"
                                            placeholder="Thumbnail image URL"
                                            clearable
                                        />
                                    </div>
                                    <div class="cptdt_field cptdt_field--shrink">
                                        <label class="cptdt_field-label">Version</label>
                                        <el-input-number
                                            v-model="templateData.version"
                                            :min="1"
                                            controls-position="right"
                                            style="width:100%"
                                        />
                                    </div>
                                </div>

                                <!-- v8.5: the Quick Actions row (Test Email + Preview) was
                                     removed — the EmailEditorPane itself already provides the
                                     validated Preview, Test Email and Save actions right beside
                                     the editor, so this panel no longer duplicates them (and the
                                     removed buttons also bypassed the pane's validation). -->
                            </div>

                            <!-- Fixed Bottom Buttons -->
                            <footer class="cptdt_config-footer">
                                <el-button @click="handleClose" class="cptdt_btn-cancel">Cancel</el-button>
                                <!-- v8.5 SYNC: disabled while the EmailEditorPane holds
                                     content that is not accepted by Gmail / Outlook -->
                                <el-button type="primary" @click="handleSave" :loading="saving" :disabled="!editorValid" class="cptdt_btn-save">
                                    <i class="fas fa-save"></i> {{ isEdit ? 'Update' : 'Create' }}
                                </el-button>
                            </footer>
                        </aside>

                        <!-- ═══ RIGHT: Email Editor Only (auto-fill) ═══ -->
                        <!-- v8.5: the raw-HTML textarea view that used to sit here was
                             REMOVED — it wrote straight into templateData.content and
                             completely bypassed the EmailEditorPane's validation and
                             sanitisation. The pane is now the only editing surface, and
                             templateData.content only ever receives content the pane has
                             already validated (update:modelValue is emitted only for
                             allowlisted email HTML). -->
                        <main class="cptdt_editor-panel">
                            <div class="cptdt_editor-view">
                                <EmailEditorPane
                                    v-model="templateData.content"
                                    editor-id="template-tinymce-editor"
                                    instance-id="template-editor-pane"
                                    :editor-height="600"
                                    @validation-change="onEditorValidationChange"
                                    @save="handleSave"
                                />
                            </div>
                        </main>
                    </div>
                </el-dialog>
            `,

            props: {
                visible: Boolean,
                templateContent: Object,
                isEdit: Boolean,

                emailBlocks: {
                    type: Array,
                    default: () => [
                        { name: 'Hero Banner', icon: 'fas fa-image', html: '<div style="width:100%;background:#f0f0f0;text-align:center;padding:20px;">Hero Image Section</div>' },
                        { name: 'Two Columns', icon: 'fas fa-columns', html: '<table width="100%"><tr><td width="50%">Left Content</td><td width="50%">Right Content</td></tr></table>' },
                        { name: 'Call to Action', icon: 'fas fa-mouse-pointer', html: '<div style="text-align:center;margin:20px 0;"><a href="#" style="background:#409EFF;color:#fff;padding:10px 20px;text-decoration:none;border-radius:4px;">Click Here</a></div>' }
                    ]
                }
            },

            emits: ['save', 'close'],

            data() {
                return {
                    activeGroup: 0,
                    shortcodeSearch: ''
                };
            },

            computed: {
                filteredShortcodes() {
                    const group = this.shortcodes?.[this.activeGroup];
                    if (!group) return [];
                    const search = this.shortcodeSearch.toLowerCase();
                    return group.items.filter(item =>
                        item.key.toLowerCase().includes(search) ||
                        item.value.toLowerCase().includes(search)
                    );
                }
            },

            setup(props, { emit }) {
                const loading = ref(false);
                const saving = ref(false);

                /* ── v8.5 SYNC WITH EMAILEDITORPANE ──────────────────────────
                 * This modal is what persists the EmailEditorPane's content to
                 * the backend DB, so it now enforces the SAME email-safety
                 * rules as the pane:
                 *   • the pane only ever pushes VALIDATED content into
                 *     templateData.content (update:modelValue is emitted only
                 *     for allowlisted email HTML),
                 *   • @validation-change mirrors the pane's live validation
                 *     state here, so the Create/Update button stays disabled
                 *     while the editor holds content email clients reject,
                 *   • handleSave() forces the pane to re-validate the current
                 *     draft, blocks the save on invalid content, re-validates
                 *     the exact string with the pane's own validator
                 *     (imported at the top of this file) and persists the
                 *     SANITIZED version — arbitrary code or unsupported markup
                 *     can never reach the backend save. */
                const editorValid = ref(true);
                const editorIssues = ref([]);
                const editorValidationMode = ref('normal');

                const onEditorValidationChange = (info) => {
                    if (!info) return;
                    editorValid.value = !!info.valid;
                    editorIssues.value = info.issues || [];
                    editorValidationMode.value = info.mode || 'normal';
                };

                // the fixed instanceId passed to the pane above (v8.5) — used to
                // reach the pane's public window API
                const EDITOR_PANE_INSTANCE_ID = 'template-editor-pane';
                const getEditorPaneApi = () => (typeof window !== 'undefined' && window.ccspEmailEditorInstances)
                    ? window.ccspEmailEditorInstances[EDITOR_PANE_INSTANCE_ID]
                    : null;

                // escape issue text before it goes into an HTML notification
                const escapeForNotification = (s) => String(s == null ? '' : s)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;');

                /* The "not accepted by Gmail / Outlook" error shown when a save
                 * is blocked — same wording the pane uses (never mentions the
                 * internal allowlist or validation machinery). */
                const showEditorBlockedNotification = (issues) => {
                    const list = (issues || []).slice(0, 3).map((s) => '• ' + escapeForNotification(s)).join('<br>');
                    const hasArbitraryCode = (issues || []).some((s) => String(s).indexOf('Arbitrary code is not allowed') === 0);
                    ElNotification({
                        title: hasArbitraryCode ? 'Arbitrary Code Is Not Allowed' : 'Not Accepted by Gmail / Outlook',
                        message: (hasArbitraryCode
                            ? 'Only email-safe HTML &amp; CSS (like Gmail / Outlook permit) can be used in email content.'
                            : 'Parts of the email are not accepted by email clients like Gmail and Outlook — they can be dropped and make the email look dull. Please fix them in the editor first.')
                            + (list ? '<br>' + list : ''),
                        dangerouslyUseHTMLString: true,
                        type: 'error',
                        duration: 5000,
                        position: 'bottom-right'
                    });
                };

                const blockCategories = ref([]);
                const activeBlockCategory = ref(0);
                const loadingBlocksCategories = ref(false);
                const blocksPopoverVisible = ref(false);
                const loadingBlockSection = ref(null);

                /* v8.5: `editorInstance` was never assigned (the EmailEditorPane
                 * owns the TinyMCE instance) and is gone together with the raw
                 * HTML view — the pane's public window API above is used
                 * instead. */

                const templateData = reactive({
                    id: 0,
                    name: '',
                    slug: '',
                    description: '',
                    category: 'newsletter',
                    status: 'draft',
                    type: 'email',
                    content: '',
                    email_subject: '',
                    email_preheader: '',
                    email_thumbnail: '',
                    version: 1
                });

                const generateSlug = () => {
                    if (!templateData.name) {
                        templateData.slug = '';
                        return;
                    }
                    templateData.slug = templateData.name
                        .toLowerCase()
                        .trim()
                        .replace(/[^\w\s-]/g, '')
                        .replace(/\s+/g, '-')
                        .replace(/-+/g, '-');
                };

                const initEditor = async () => {
                    console.log('EmailEditorPane will handle editor initialization');
                };

                const insertAtCursor = (content) => {
                    /* v8.5 SYNC: insertions go through the EmailEditorPane's
                     * public API so they pass through the pane's validation
                     * gate — nothing is appended straight into
                     * templateData.content any more. */
                    const api = getEditorPaneApi();
                    if (api && typeof api.insertContent === 'function') {
                        api.insertContent(content);
                    }
                };

                /* v8.5: syncEditorContent() and the editor-tab watcher that
                 * used to live here are gone together with the raw HTML view —
                 * the pane's v-model keeps templateData.content in sync on its
                 * own (and only ever with validated content). */

                const handleClose = () => {
                    Object.assign(templateData, {
                        id: 0,
                        name: '',
                        slug: '',
                        description: '',
                        category: 'newsletter',
                        status: 'draft',
                        type: 'email',
                        content: '',
                        email_subject: '',
                        email_preheader: '',
                        email_thumbnail: '',
                        version: 1
                    });
                    // v8.5: reset the mirrored pane validation state
                    editorValid.value = true;
                    editorIssues.value = [];
                    editorValidationMode.value = 'normal';
                    emit('close');
                };

                /* v8.5: previewTemplate() and sendTestEmailNow() (the Quick
                 * Actions row logic) were removed together with their buttons —
                 * the EmailEditorPane provides the validated Preview, Test Email
                 * and Save actions itself, and the removed paths sent content to
                 * the backend / into a preview window WITHOUT the pane's
                 * validation and sanitisation. */

                /* ── v8.5 SYNC: this is the function that persists the
                 * EmailEditorPane's content to the backend DB, so it now
                 * enforces the pane's validation & sanitisation:
                 *   1. force the pane to re-validate its CURRENT draft (its
                 *      live state can lag a few hundred ms behind typing)
                 *   2. block the save while the draft is invalid — the pane
                 *      keeps only the last VALID content in
                 *      templateData.content, so saving now would silently
                 *      store stale content
                 *   3. re-validate the exact content string with the pane's
                 *      own allowlist validator (imported at the top of this
                 *      file) — belt & braces; this also covers content that
                 *      arrived via props.templateContent (older templates)
                 *   4. persist the SANITIZED version
                 *      (ccspemlSanitizeEmailHtml) so what lands in the DB —
                 *      and later in the view-in-browser iframe — is
                 *      allowlisted end to end */
                const handleSave = async () => {
                    if (!templateData.name.trim()) {
                        ElNotification({ title: 'Error', message: 'Template name is required', type: 'error', duration: 3000, position: 'bottom-right' });
                        return;
                    }

                    const paneApi = getEditorPaneApi();
                    if (paneApi && typeof paneApi.validateNow === 'function') {
                        try { paneApi.validateNow(); } catch (e) { /* state read below is still checked */ }
                    }
                    const paneState = (paneApi && typeof paneApi.getValidationState === 'function')
                        ? paneApi.getValidationState()
                        : null;

                    if (paneState && paneState.valid === false) {
                        editorValid.value = false;
                        editorIssues.value = paneState.issues || [];
                        showEditorBlockedNotification(paneState.issues);
                        return;
                    }

                    // Content: the pane's validated read (the CURRENT draft when
                    // the editor is up); the prop content — which the pane itself
                    // validates on mount — is the fallback.
                    let contentToValidate = templateData.content;
                    if (paneApi && typeof paneApi.getContent === 'function') {
                        try {
                            const fresh = paneApi.getContent();
                            if (typeof fresh === 'string') contentToValidate = fresh;
                        } catch (e) { /* keep the prop content */ }
                    }

                    const mode = ((paneState && paneState.mode === 'strict') || editorValidationMode.value === 'strict')
                        ? 'strict'
                        : 'normal';
                    const check = ccspemlValidateEmailHtml(contentToValidate, mode);
                    if (!check.ok) {
                        editorValid.value = false;
                        editorIssues.value = check.issues || [];
                        showEditorBlockedNotification(check.issues);
                        return;
                    }

                    // Persist the sanitized version of the validated content
                    let contentToSave = contentToValidate;
                    if (typeof ccspemlSanitizeEmailHtml === 'function') {
                        try { contentToSave = ccspemlSanitizeEmailHtml(contentToValidate, mode); } catch (e) { /* keep the validated content */ }
                    }

                    if (!contentToSave.trim()) {
                        ElNotification({ title: 'Error', message: 'Template content is required', type: 'error', duration: 3000, position: 'bottom-right' });
                        return;
                    }

                    saving.value = true;

                    try {
                        const formData = new FormData();
                        formData.append('action', 'ccspmailer_admin_action');
                        formData.append('admin_action', props.isEdit ? 'edit_template' : 'create_template');
                        formData.append('nonce', ccspmailer_admin.nonce);
                        formData.append('template_id', templateData.id);
                        formData.append('template_name', templateData.name);
                        formData.append('template_slug', templateData.slug);
                        formData.append('template_description', templateData.description);
                        formData.append('template_category', templateData.category);
                        formData.append('template_status', templateData.status);
                        formData.append('template_content', contentToSave); // v8.5: validated + sanitized email HTML only
                        formData.append('template_type', 'email');
                        formData.append('template_email_subject', templateData.email_subject || '');
                        formData.append('template_email_preheader', templateData.email_preheader || '');
                        formData.append('template_email_thumbnail', templateData.email_thumbnail || '');
                        formData.append('template_email_version', templateData.version || 1);

                        const response = await fetch(ccspmailer_admin.ajax_url, { method: 'POST', body: formData });
                        const data = await response.json();

                        if (data.success) {
                            // keep the editor in step with what was stored
                            templateData.content = contentToValidate;
                            ElNotification({ title: 'Success', message: data.data.message || 'Template saved successfully', type: 'success', duration: 3000, position: 'bottom-right' });
                            emit('save', templateData);
                            handleClose();
                        } else {
                            ElNotification({ title: 'Error', message: data.data || 'Failed to save template', type: 'error', duration: 3000, position: 'bottom-right' });
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        ElNotification({ title: 'Error', message: 'An error occurred while saving the template', type: 'error', duration: 3000, position: 'bottom-right' });
                    } finally {
                        saving.value = false;
                    }
                };

                const loadBlockCategories = async () => {
                    loadingBlocksCategories.value = true;
                    try {
                        const formData = new FormData();
                        formData.append('action', 'ccspmailer_admin_action');
                        formData.append('admin_action', 'get_email_sections_categories');
                        formData.append('nonce', ccspmailer_admin.nonce);

                        const response = await fetch(ccspmailer_admin.ajax_url, { method: 'POST', body: formData });
                        const data = await response.json();

                        if (data.success) {
                            blockCategories.value = data.data.categories || [];
                            activeBlockCategory.value = 0;
                        } else {
                            ElNotification({ title: 'Error', message: data.data || 'Failed to load block categories', type: 'error', duration: 3000, position: 'bottom-right' });
                        }
                    } catch (error) {
                        console.error('Error loading block categories:', error);
                        ElNotification({ title: 'Error', message: 'Failed to load block categories', type: 'error', duration: 3000, position: 'bottom-right' });
                    } finally {
                        loadingBlocksCategories.value = false;
                    }
                };

                const insertBlockSection = async (section) => {
                    loadingBlockSection.value = section.value;
                    const sectionData = {
                        background_color: '#ffffff',
                        text_color: '#2c3e50',
                        accent_color: '#409EFF'
                    };

                    try {
                        const formData = new FormData();
                        formData.append('action', 'ccspmailer_admin_action');
                        formData.append('admin_action', 'get_email_section_html');
                        formData.append('nonce', ccspmailer_admin.nonce);
                        formData.append('method', section.value);
                        formData.append('section_data', JSON.stringify(sectionData));
                        formData.append('subscriber_data', JSON.stringify({ first_name: 'Friend', email: 'subscriber@example.com' }));

                        const response = await fetch(ccspmailer_admin.ajax_url, { method: 'POST', body: formData });
                        const data = await response.json();

                        if (data.success) {
                            // v8.5 SYNC: server-generated sections go through the
                            // pane's validated insert API too (never straight
                            // into templateData.content)
                            insertAtCursor(data.data.html);
                            blocksPopoverVisible.value = false;
                            ElNotification({ title: 'Success', message: 'Section inserted successfully', type: 'success', duration: 3000, position: 'bottom-right' });
                        } else {
                            ElNotification({ title: 'Error', message: data.data || 'Failed to generate section', type: 'error', duration: 3000, position: 'bottom-right' });
                        }
                    } catch (error) {
                        console.error('Error inserting block section:', error);
                        ElNotification({ title: 'Error', message: 'Failed to insert section', type: 'error', duration: 3000, position: 'bottom-right' });
                    } finally {
                        loadingBlockSection.value = null;
                    }
                };

                watch(() => blocksPopoverVisible.value, (newVal) => {
                    if (newVal && blockCategories.value.length === 0) {
                        loadBlockCategories();
                    }
                });

                onMounted(() => {
                    if (props.visible) {
                        setTimeout(() => { loadBlockCategories(); }, 300);
                    }
                });

                watch(() => props.visible, (newVal) => {
                    if (newVal) {
                        if (props.templateContent) {
                            Object.assign(templateData, props.templateContent);
                        }
                    }
                });

                return {
                    loading,
                    saving,
                    templateData,
                    // v8.5 SYNC: mirrored pane validation state + handlers
                    editorValid,
                    editorIssues,
                    onEditorValidationChange,
                    generateSlug,
                    handleClose,
                    handleSave,
                    insertAtCursor,
                    blockCategories,
                    activeBlockCategory,
                    loadingBlocksCategories,
                    blocksPopoverVisible,
                    insertBlockSection,
                    loadBlockCategories,
                    loadingBlockSection
                };
            }
        });



        /**
         * Canva Upload Modal Component (Improved UI)
         * Layout: 40% Inputs | 60% Upload Area
         */
        const CanvaUploadModal = ({
            template: `
                <el-dialog
                    :model-value="visible"
                    width="78%"
                    top="10vh"
                    class="cpcva_upload_dialog"
                    custom-class="cpcva_upload_dialog"
                    :close-on-click-modal="false"
                    :close-on-press-escape="!uploading && !isValidating"
                    :destroy-on-close="false"
                    @close="handleClose"
                    @update:model-value="(val) => (!val && !uploading && !isValidating) && handleClose()"
                >
                    <!-- Custom Header -->
                    <template #header>
                        <div class="cpcva_dialog_header">
                            <div class="cpcva_header_icon">
                                <i class="fas fa-cloud-upload-alt"></i>
                            </div>
                            <div class="cpcva_header_text">
                                <h3>Import Template</h3>
                                <p>Upload canva zip / export file and configure your email template</p>
                            </div>
                        </div>
                    </template>

                    <div class="cpcva_split_layout">

                        <!-- ========== LEFT: Template Details ========== -->
                        <div class="cpcva_left_panel">
                            <div class="cpcva_panel_header">
                                <div class="cpcva_panel_icon cpcva_icon_blue">
                                    <i class="fas fa-edit"></i>
                                </div>
                                <div>
                                    <h3>Template Details</h3>
                                    <p>Fill in the basic information.</p>
                                </div>
                            </div>

                            <el-form :model="canvaData" label-position="top" class="cpcva_compact_form" size="default">
                                <el-form-item label="Template Name" required>
                                    <el-input v-model="canvaData.name" placeholder="e.g., Modern Resume" clearable>
                                        <template #prefix><i class="fas fa-pen-nib"></i></template>
                                    </el-input>
                                </el-form-item>

                                <el-form-item label="Category" required>
                                    <el-select v-model="canvaData.category" placeholder="Select category" style="width:100%" filterable>
                                        <el-option-group label="Email Types">
                                            <el-option label="Newsletter" value="newsletter" />
                                            <el-option label="Promotional" value="promotional" />
                                            <el-option label="Welcome" value="welcome" />
                                        </el-option-group>
                                        <el-option-group label="Other">
                                            <el-option label="Announcement" value="announcement" />
                                            <el-option label="Event" value="event" />
                                            <el-option label="Transactional" value="transactional" />
                                        </el-option-group>
                                    </el-select>
                                </el-form-item>

                                <el-form-item label="Status" required>
                                    <el-select v-model="canvaData.status" placeholder="Select status" style="width:100%">
                                        <el-option label="Active" value="active">
                                            <i class="fas fa-circle" style="color: #10b981; font-size: 8px; margin-right: 8px;"></i> Active
                                        </el-option>
                                        <el-option label="Draft" value="draft">
                                            <i class="fas fa-circle" style="color: #f59e0b; font-size: 8px; margin-right: 8px;"></i> Draft
                                        </el-option>
                                    </el-select>
                                    <div class="cpcva_field_hint">
                                        <i class="fas fa-info-circle"></i> Only active templates are available for use
                                    </div>
                                </el-form-item>

                                <el-form-item label="Description">
                                    <el-input
                                        v-model="canvaData.description"
                                        type="textarea"
                                        :rows="3"
                                        placeholder="Brief description..."
                                        resize="none"
                                        maxlength="150"
                                        show-word-limit
                                    ></el-input>
                                </el-form-item>
                            </el-form>

                            <!-- Tips Box -->
                            <div class="cpcva_tips_box">
                                <div class="cpcva_tips_header">
                                    <i class="fas fa-lightbulb"></i>
                                    <span>Quick Tips</span>
                                </div>
                                <ul class="cpcva_tips_list">
                                    <li><i class="fas fa-check"></i> Export as ZIP from Canva</li>
                                    <li><i class="fas fa-check"></i> Ensure images are embedded</li>
                                </ul>
                            </div>
                        </div>

                        <!-- ========== MIDDLE: Validation Checklist ========== -->
                        <div class="cpcva_middle_panel">
                            <div class="cpcva_panel_header">
                                <div class="cpcva_panel_icon cpcva_icon_green">
                                    <i class="fas fa-clipboard-check"></i>
                                </div>
                                <div>
                                    <h3>Validation</h3>
                                    <p>Browser-side checks.</p>
                                </div>
                            </div>

                            <!-- Summary Bar -->
                            <div class="cpcva_validation_summary">
                                <div class="cpcva_summary_bar">
                                    <div
                                        class="cpcva_summary_fill"
                                        :class="{ 'cpcva_summary_complete': validCount === validationItems.length && validationItems.length > 0 }"
                                        :style="{ width: validationProgress + '%' }"
                                    ></div>
                                </div>
                                <span class="cpcva_summary_text">{{ validCount }}/{{ validationItems.length }} passed</span>
                            </div>

                            <!-- Validation List -->
                            <div class="cpcva_validation_list">
                                <div
                                    v-for="(item, idx) in validationItems"
                                    :key="item.key"
                                    class="cpcva_validation_item"
                                    :class="[
                                        'cpcva_status_' + item.status,
                                        { 'cpcva_val_animate': item.status === 'checking' }
                                    ]"
                                >
                                    <div class="cpcva_val_icon" :class="'cpcva_val_icon_' + item.status">
                                        <i :class="item.icon"></i>
                                    </div>
                                    <div class="cpcva_val_label">
                                        <span class="cpcva_val_name">{{ item.label }}</span>
                                        <span class="cpcva_val_desc">{{ item.description }}</span>
                                    </div>
                                    <div class="cpcva_val_badge_wrap">
                                        <span v-if="item.status === 'pending'" class="cpcva_badge cpcva_badge_pending">
                                            <i class="fas fa-clock"></i> Pending
                                        </span>
                                        <span v-if="item.status === 'checking'" class="cpcva_badge cpcva_badge_checking">
                                            <i class="fas fa-spinner fa-spin"></i> Checking
                                        </span>
                                        <span v-if="item.status === 'valid'" class="cpcva_badge cpcva_badge_valid">
                                            <i class="fas fa-check-circle"></i> Valid
                                        </span>
                                        <span v-if="item.status === 'invalid'" class="cpcva_badge cpcva_badge_invalid">
                                            <i class="fas fa-times-circle"></i> Invalid
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ========== RIGHT: Template File Upload ========== -->
                        <div class="cpcva_right_panel">
                            <div class="cpcva_panel_header">
                                <div class="cpcva_panel_icon cpcva_icon_purple">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                </div>
                                <div>
                                    <h3>File Upload</h3>
                                    <p>Upload ZIP export.</p>
                                </div>
                            </div>

                            <div class="cpcva_upload_zone_wrapper">

                                <!-- STATE 1: Empty / Drop Zone -->
                                <div
                                    v-if="!selectedFile && !uploading && !uploadCompleted"
                                    class="cpcva_upload_dropzone"
                                    @click="triggerFileInput"
                                    @dragover.prevent="dragover = true"
                                    @dragleave.prevent="dragover = false"
                                    @drop.prevent="handleFileDrop"
                                    :class="{ 'cpcva_is_dragging': dragover }"
                                >
                                    <div class="cpcva_dropzone_content">
                                        <div class="cpcva_dropzone_icon">
                                            <i class="fas fa-file-archive"></i>
                                            <div class="cpcva_dropzone_pulse"></div>
                                        </div>
                                        <h4>Drag & Drop ZIP here</h4>
                                        <p>or click to browse</p>
                                        <div class="cpcva_dropzone_specs">
                                            <el-tag size="small" effect="plain" type="info">
                                                <i class="fas fa-file-archive"></i>&nbsp; .ZIP only
                                            </el-tag>
                                            <el-tag size="small" effect="plain" type="info">
                                                <i class="fas fa-weight-hanging"></i>&nbsp; Max 100MB
                                            </el-tag>
                                        </div>
                                    </div>
                                </div>

                                <!-- STATE 2: File Selected (preview) -->
                                <div
                                    v-if="selectedFile && !uploading && !uploadCompleted"
                                    class="cpcva_file_selected"
                                >
                                    <div class="cpcva_file_card">
                                        <div class="cpcva_file_card_icon">
                                            <i class="fas fa-file-archive"></i>
                                        </div>
                                        <div class="cpcva_file_card_info">
                                            <span class="cpcva_file_card_name">{{ selectedFile.name }}</span>
                                            <span class="cpcva_file_card_size">{{ formatFileSize(selectedFile.size) }}</span>
                                        </div>
                                        <el-tooltip content="Remove file" placement="top">
                                            <el-button type="danger" size="small" circle @click.stop="removeFile" :disabled="isValidating">
                                                <i class="fas fa-trash-alt"></i>
                                            </el-button>
                                        </el-tooltip>
                                    </div>
                                    
                                    <div class="cpcva_file_ready_badge">
                                        <el-tag v-if="validationStatus === 'pending'" type="info" effect="light" round size="small">
                                            <i class="fas fa-hourglass-half"></i>&nbsp; Ready for validation
                                        </el-tag>
                                        <el-tag v-if="validationStatus === 'valid'" type="success" effect="dark" round size="small">
                                            <i class="fas fa-check-circle"></i>&nbsp; Validation Passed
                                        </el-tag>
                                        <el-tag v-if="validationStatus === 'invalid'" type="danger" effect="dark" round size="small">
                                            <i class="fas fa-times-circle"></i>&nbsp; Validation Failed
                                        </el-tag>
                                    </div>

                                    <!-- Validate Button -->
                                    <el-button 
                                        v-if="validationStatus !== 'valid'" 
                                        type="warning" 
                                        class="cpcva_validate_btn" 
                                        @click="validateFile" 
                                        :loading="isValidating"
                                        :disabled="isValidating"
                                    >
                                        <i class="fas fa-clipboard-check" v-if="!isValidating"></i>&nbsp; 
                                        {{ isValidating ? 'Validating...' : 'Validate File' }}
                                    </el-button>
                                </div>

                                <!-- STATE 3: Uploading / Processing -->
                                <div v-if="uploading" class="cpcva_uploading_state">
                                    <div class="cpcva_uploading_card">
                                        <div class="cpcva_uploading_file_icon">
                                            <i class="fas fa-file-archive"></i>
                                        </div>
                                        <div class="cpcva_uploading_file_info">
                                            <span class="cpcva_uploading_file_name">{{ selectedFile ? selectedFile.name : '' }}</span>
                                            <span class="cpcva_uploading_file_status">{{ uploadStatus }}</span>
                                        </div>
                                        <el-tag type="primary" effect="light" size="small">
                                            <i class="fas fa-spinner fa-spin"></i>&nbsp; Uploading
                                        </el-tag>
                                    </div>
                                    <div class="cpcva_progress_wrap">
                                        <el-progress
                                            :percentage="uploadProgress"
                                            :stroke-width="8"
                                            :show-text="false"
                                            :color="progressColors"
                                        ></el-progress>
                                        <div class="cpcva_progress_labels">
                                            <span class="cpcva_progress_pct">{{ uploadProgress }}%</span>
                                            <span class="cpcva_progress_status">{{ uploadStatus }}</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- STATE 4: Completed -->
                                <div v-if="uploadCompleted" class="cpcva_completed_state">
                                    <div class="cpcva_completed_check">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                    <h4>Upload Complete!</h4>
                                    <div class="cpcva_completed_card">
                                        <div class="cpcva_completed_file_icon">
                                            <i class="fas fa-file-archive"></i>
                                        </div>
                                        <div class="cpcva_completed_file_info">
                                            <span class="cpcva_completed_file_name">{{ selectedFile ? selectedFile.name : '' }}</span>
                                            <span class="cpcva_completed_file_size">{{ selectedFile ? formatFileSize(selectedFile.size) : '' }}</span>
                                        </div>
                                        <el-tag type="success" effect="dark" size="small" round>
                                            <i class="fas fa-check"></i>&nbsp; Completed
                                        </el-tag>
                                    </div>
                                    <div class="cpcva_completed_progress">
                                        <el-progress :percentage="100" :stroke-width="6" :show-text="false" status="success"></el-progress>
                                    </div>
                                    <el-button text type="primary" size="small" @click="changeFile" class="cpcva_change_file_btn">
                                        <i class="fas fa-redo"></i>&nbsp; Change File
                                    </el-button>
                                </div>

                                <input
                                    ref="fileInput"
                                    id="cpcva_file_input"
                                    type="file"
                                    accept=".zip,application/zip,application/x-zip-compressed"
                                    style="display:none"
                                    @change="handleFileSelect"
                                />
                            </div>

                            <!-- Export Help Link -->
                            <div class="cpcva_export_help">
                                <i class="fas fa-question-circle"></i>
                                <el-popover placement="top" :width="240" trigger="hover">
                                    <template #reference>
                                        <span>How to export from Canva?</span>
                                    </template>
                                    <div class="cpcva_help_popover">
                                        <ol>
                                            <li>Open design in Canva</li>
                                            <li>Click <strong>Share → Download</strong></li>
                                            <li>Choose <strong>HTML Zip</strong></li>
                                            <li>Upload that ZIP here</li>
                                        </ol>
                                    </div>
                                </el-popover>
                            </div>
                        </div>
                    </div>

                    <!-- Footer -->
                    <template #footer>
                        <div class="cpcva_dialog_footer">
                            <el-button @click="handleClose" :disabled="uploading || isValidating">
                                <i class="fas fa-times"></i>&nbsp; Cancel
                            </el-button>
                            <el-button
                                type="primary"
                                @click="uploadTemplate"
                                :loading="uploading"
                                :disabled="!selectedFile || !canvaData.name.trim() || !canvaData.category || !canvaData.status || validationStatus !== 'valid' || isValidating"
                            >
                                <i class="fas fa-upload" v-if="!uploading"></i>&nbsp; Upload & Process
                            </el-button>
                        </div>
                    </template>
                </el-dialog>
            `,

            props: {
                visible: Boolean
            },

            emits: ['close', 'uploaded'],

            setup(props, { emit }) {
                const fileInput = ref(null);
                const selectedFile = ref(null);
                const uploading = ref(false);
                const isValidating = ref(false);
                const validationStatus = ref('pending'); // pending, valid, invalid
                const uploadProgress = ref(0);
                const uploadStatus = ref('');
                const uploadCompleted = ref(false);
                const dragover = ref(false);

                const canvaData = reactive({
                    name: '',
                    description: '',
                    category: '',
                    status: 'draft'
                });

                const progressColors = [
                    { color: '#f59e0b', percentage: 20 },
                    { color: '#6366f1', percentage: 50 },
                    { color: '#3b82f6', percentage: 80 },
                    { color: '#10b981', percentage: 100 }
                ];

                // ── Extensible Validation Points ──
                const validationItems = reactive([
                    { 
                        key: 'file_format', label: 'File Format', description: 'Must be a .zip file', 
                        icon: 'fas fa-file-archive', status: 'pending', 
                        validate: async (file, zip) => file.name.toLowerCase().endsWith('.zip')
                    },
                    { 
                        key: 'file_size', label: 'File Size', description: 'Max 100 MB limit', 
                        icon: 'fas fa-weight-hanging', status: 'pending', 
                        validate: async (file, zip) => file.size <= 104857600 
                    },
                    { 
                        key: 'html_file', label: 'HTML File', description: 'Contains an HTML file', 
                        icon: 'fas fa-code', status: 'pending', 
                        validate: async (file, zip) => Object.keys(zip.files).some(name => name.endsWith('.html') && !name.startsWith('__MACOSX'))
                    },
                    { 
                        key: 'txt_file', label: 'TXT File', description: 'Contains a TXT file', 
                        icon: 'fas fa-file-alt', status: 'pending', 
                        validate: async (file, zip) => Object.keys(zip.files).some(name => name.endsWith('.txt') && !name.startsWith('__MACOSX'))
                    },
                    { 
                        key: 'images_folder', label: 'Images Folder', description: 'Contains an image folder', 
                        icon: 'fas fa-images', status: 'pending', 
                        validate: async (file, zip) => {
                            const files = Object.keys(zip.files).filter(name => !name.startsWith('__MACOSX'));
                            return files.some(name => (name.toLowerCase().includes('image') || name.toLowerCase().includes('img')) && name.endsWith('/')) || 
                                files.some(name => name.match(/\.(jpg|jpeg|png|gif|svg|webp)$/i));
                        }
                    }
                ]);

                /* ────── Computed ────── */
                const validCount = computed(() => validationItems.filter(i => i.status === 'valid').length);
                const validationProgress = computed(() => Math.round((validCount.value / validationItems.length) * 100));

                /* ────── Helpers ────── */
                const formatFileSize = (bytes) => {
                    if (!bytes || bytes === 0) return '0 Bytes';
                    const k = 1024;
                    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
                    const i = Math.floor(Math.log(bytes) / Math.log(k));
                    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
                };

                const triggerFileInput = () => {
                    if (!uploading.value && !isValidating.value) fileInput.value.click();
                };

                const resetValidation = () => {
                    validationItems.forEach(item => { item.status = 'pending'; });
                    validationStatus.value = 'pending';
                };

                const validateAndSetFile = (file) => {
                    if (!file) return;
                    const isZip = file.type === 'application/zip' ||
                                file.type === 'application/x-zip-compressed' ||
                                file.name.toLowerCase().endsWith('.zip');
                    if (!isZip) {
                        ElNotification({ title: 'Invalid File', message: 'Please select a valid ZIP file.', type: 'error', duration: 3000, position: 'bottom-right' });
                        return;
                    }
                    selectedFile.value = file;
                    resetValidation(); // Reset checks for new file
                };

                const handleFileSelect = (e) => { validateAndSetFile(e.target.files[0]); };
                const handleFileDrop   = (e) => { dragover.value = false; validateAndSetFile(e.dataTransfer.files[0]); };
                const removeFile       = ()  => { selectedFile.value = null; resetValidation(); if (fileInput.value) fileInput.value.value = ''; };
                const changeFile       = ()  => { uploadCompleted.value = false; resetValidation(); removeFile(); };

                /* ────── Dedicated Browser Validation Logic ────── */
                const validateFile = async () => {
                    if (!selectedFile.value) return;

                    isValidating.value = true;
                    resetValidation();

                    try {
                        if (typeof JSZip === 'undefined') {
                            ElNotification({ title: 'Error', message: 'JSZip library is missing. Cannot validate ZIP.', type: 'error', duration: 5000, position: 'bottom-right' });
                            isValidating.value = false;
                            validationStatus.value = 'invalid';
                            return;
                        }

                        const zip = await JSZip.loadAsync(selectedFile.value);
                        let allValid = true;

                        for (let i = 0; i < validationItems.length; i++) {
                            const item = validationItems[i];
                            item.status = 'checking';
                            await new Promise(resolve => setTimeout(resolve, 350)); // Animation delay
                            
                            const isValid = await item.validate(selectedFile.value, zip);
                            item.status = isValid ? 'valid' : 'invalid';
                            
                            if (!isValid) allValid = false;
                        }

                        validationStatus.value = allValid ? 'valid' : 'invalid';

                        if (!allValid) {
                            ElNotification({ title: 'Validation Failed', message: 'The ZIP file did not pass the required structure checks.', type: 'error', duration: 4000, position: 'bottom-right' });
                        } else {
                            ElNotification({ title: 'Validation Passed', message: 'File structure verified. You can now upload.', type: 'success', duration: 3000, position: 'bottom-right' });
                        }

                    } catch (error) {
                        console.error('Validation Error:', error);
                        validationStatus.value = 'invalid';
                        ElNotification({ title: 'Validation Error', message: 'Could not read the ZIP file. It might be corrupted.', type: 'error', duration: 4000, position: 'bottom-right' });
                        validationItems.forEach(item => { if(item.status === 'checking') item.status = 'invalid'; });
                    } finally {
                        isValidating.value = false;
                    }
                };

                /* ────── Main Upload Logic ────── */
                const uploadTemplate = async () => {
                    // 1. Check form inputs
                    if (!canvaData.name.trim() || !canvaData.category || !canvaData.status) {
                        ElNotification({ title: 'Missing Details', message: 'Please fill in Template Name, Category, and Status.', type: 'warning', duration: 3000, position: 'bottom-right' });
                        return;
                    }

                    // 2. Check if validation passed
                    if (validationStatus.value !== 'valid') {
                        ElNotification({ title: 'Validation Required', message: 'Please validate the ZIP file before uploading.', type: 'warning', duration: 3000, position: 'bottom-right' });
                        return;
                    }

                    if (!selectedFile.value) return;

                    uploading.value = true;
                    uploadProgress.value = 0; 
                    uploadStatus.value = 'Uploading file...';

                    try {
                        // 3. Fire AJAX
                        const formData = new FormData();
                        formData.append('action', 'ccspmailer_admin_action');
                        formData.append('admin_action', 'upload_cva_template');
                        formData.append('nonce', ccspmailer_admin.nonce);
                        formData.append('cva_zip', selectedFile.value);
                        formData.append('template_name', canvaData.name);
                        formData.append('template_description', canvaData.description);
                        formData.append('template_category', canvaData.category);
                        formData.append('template_status', canvaData.status);
                        formData.append('template_type', 'email');

                        const progressInterval = setInterval(() => {
                            if (uploadProgress.value < 90) uploadProgress.value += Math.floor(Math.random() * 6) + 2;
                        }, 200);

                        const response = await fetch(ccspmailer_admin.ajax_url, { method: 'POST', body: formData });

                        clearInterval(progressInterval);
                        uploadProgress.value = 95;
                        uploadStatus.value = 'Processing ZIP contents...';

                        await new Promise(resolve => setTimeout(resolve, 100));
                        const data = await response.json();

                        uploadProgress.value = 100;
                        uploadStatus.value = 'Upload Complete';

                        if (data.success) {
                            uploadCompleted.value = true;
                            uploading.value = false;
                            ElNotification({ title: 'Success', message: 'Canva template imported successfully!', type: 'success', duration: 3000, position: 'bottom-right' });
                            setTimeout(() => {
                                emit('uploaded', data.data);
                                handleClose();
                            }, 500);
                        } else {
                            ElNotification({ title: 'Error', message: data.data || 'Failed to process template', type: 'error', duration: 3000, position: 'bottom-right' });
                            resetUploadState();
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        ElNotification({ title: 'Error', message: 'An error occurred during upload', type: 'error', duration: 3000, position: 'bottom-right' });
                        resetUploadState();
                    }
                };

                /* ────── Reset & Close ────── */
                const resetUploadState = () => {
                    uploading.value = false;
                    uploadProgress.value = 0;
                    uploadStatus.value = '';
                    uploadCompleted.value = false;
                };

                const handleClose = () => {
                    if (isValidating.value || uploading.value) return; // Prevent closing during processes
                    selectedFile.value = null;
                    resetUploadState();
                    resetValidation();
                    dragover.value = false;
                    canvaData.name = '';
                    canvaData.description = '';
                    canvaData.category = '';
                    canvaData.status = 'draft';
                    if (fileInput.value) fileInput.value.value = '';
                    emit('close');
                };

                return {
                    fileInput, selectedFile, uploading, isValidating, validationStatus,
                    uploadProgress, uploadStatus, uploadCompleted,
                    dragover, canvaData, validationItems, progressColors,
                    validCount, validationProgress,
                    triggerFileInput, handleFileSelect, handleFileDrop,
                    removeFile, changeFile, validateFile, uploadTemplate,
                    handleClose, formatFileSize
                };
            }
        });

        

        /**
         * Import JSON Modal Component
         * Layout: 40% Inputs | 60% Upload Area
         */
        const ImportJsonModal = ({
            template: `
                <el-dialog
                    :model-value="visible"
                    width="78%"
                    top="10vh"
                    custom-class="cptjson_upload_dialog"
                    class="cptjson_upload_dialog"
                    :close-on-click-modal="false"
                    :close-on-press-escape="!uploading && !isValidating"
                    :destroy-on-close="false"
                    @close="handleClose"
                    @update:model-value="(val) => (!val && !uploading && !isValidating) && handleClose()"
                >
                    <!-- Custom Header -->
                    <template #header>
                        <div class="cptjson_dialog_header">
                            <div class="cptjson_header_icon">
                                <i class="fas fa-file-code"></i>
                            </div>
                            <div class="cptjson_header_text">
                                <h3>Import JSON Template</h3>
                                <p>Upload a JSON file and configure your email template</p>
                            </div>
                        </div>
                    </template>

                    <div class="cptjson_split_layout">

                        <!-- ========== LEFT: Template Details ========== -->
                        <div class="cptjson_left_panel">
                            <div class="cptjson_panel_header">
                                <div class="cptjson_panel_icon cptjson_icon_blue">
                                    <i class="fas fa-edit"></i>
                                </div>
                                <div>
                                    <h3>Template Details</h3>
                                    <p>Verify details for the import.</p>
                                </div>
                            </div>

                            <el-form :model="importData" label-position="top" class="cptjson_compact_form" size="default">
                                <el-form-item label="Template Name" required>
                                    <el-input v-model="importData.name" placeholder="e.g., Weekly Digest" clearable>
                                        <template #prefix><i class="fas fa-pen-nib"></i></template>
                                    </el-input>
                                </el-form-item>

                                <el-form-item label="Category" required>
                                    <el-select v-model="importData.category" placeholder="Select category" style="width:100%" filterable>
                                        <el-option-group label="Email Types">
                                            <el-option label="Newsletter" value="newsletter" />
                                            <el-option label="Promotional" value="promotional" />
                                            <el-option label="Welcome" value="welcome" />
                                        </el-option-group>
                                        <el-option-group label="Other">
                                            <el-option label="Announcement" value="announcement" />
                                            <el-option label="Event" value="event" />
                                            <el-option label="Transactional" value="transactional" />
                                        </el-option-group>
                                    </el-select>
                                </el-form-item>

                                <el-form-item label="Status" required>
                                    <el-select v-model="importData.status" placeholder="Select status" style="width:100%">
                                        <el-option label="Active" value="active">
                                            <i class="fas fa-circle" style="color: #10b981; font-size: 8px; margin-right: 8px;"></i> Active
                                        </el-option>
                                        <el-option label="Draft" value="draft">
                                            <i class="fas fa-circle" style="color: #f59e0b; font-size: 8px; margin-right: 8px;"></i> Draft
                                        </el-option>
                                    </el-select>
                                    <div class="cptjson_field_hint">
                                        <i class="fas fa-info-circle"></i> Only active templates are available for use
                                    </div>
                                </el-form-item>

                                <el-form-item label="Description">
                                    <el-input
                                        v-model="importData.description"
                                        type="textarea"
                                        :rows="3"
                                        placeholder="Brief description..."
                                        resize="none"
                                        maxlength="150"
                                        show-word-limit
                                    ></el-input>
                                </el-form-item>
                            </el-form>

                            <!-- Tips Box -->
                            <div class="cptjson_tips_box">
                                <div class="cptjson_tips_header">
                                    <i class="fas fa-lightbulb"></i>
                                    <span>Quick Tips</span>
                                </div>
                                <ul class="cptjson_tips_list">
                                    <li><i class="fas fa-check"></i> Ensure valid JSON syntax</li>
                                    <li><i class="fas fa-check"></i> File size must be under 10MB</li>
                                </ul>
                            </div>
                        </div>

                        <!-- ========== MIDDLE: Validation Checklist ========== -->
                        <div class="cptjson_middle_panel">
                            <div class="cptjson_panel_header">
                                <div class="cptjson_panel_icon cptjson_icon_green">
                                    <i class="fas fa-clipboard-check"></i>
                                </div>
                                <div>
                                    <h3>Validation</h3>
                                    <p>Browser-side checks.</p>
                                </div>
                            </div>

                            <!-- Summary Bar -->
                            <div class="cptjson_validation_summary">
                                <div class="cptjson_summary_bar">
                                    <div
                                        class="cptjson_summary_fill"
                                        :class="{ 'cptjson_summary_complete': validCount === validationItems.length && validationItems.length > 0 }"
                                        :style="{ width: validationProgress + '%' }"
                                    ></div>
                                </div>
                                <span class="cptjson_summary_text">{{ validCount }}/{{ validationItems.length }} passed</span>
                            </div>

                            <!-- Validation List -->
                            <div class="cptjson_validation_list">
                                <div
                                    v-for="(item, idx) in validationItems"
                                    :key="item.key"
                                    class="cptjson_validation_item"
                                    :class="[
                                        'cptjson_status_' + item.status,
                                        { 'cptjson_val_animate': item.status === 'checking' }
                                    ]"
                                >
                                    <div class="cptjson_val_icon" :class="'cptjson_val_icon_' + item.status">
                                        <i :class="item.icon"></i>
                                    </div>
                                    <div class="cptjson_val_label">
                                        <span class="cptjson_val_name">{{ item.label }}</span>
                                        <span class="cptjson_val_desc">{{ item.description }}</span>
                                    </div>
                                    <div class="cptjson_val_badge_wrap">
                                        <span v-if="item.status === 'pending'" class="cptjson_badge cptjson_badge_pending">
                                            <i class="fas fa-clock"></i> Pending
                                        </span>
                                        <span v-if="item.status === 'checking'" class="cptjson_badge cptjson_badge_checking">
                                            <i class="fas fa-spinner fa-spin"></i> Checking
                                        </span>
                                        <span v-if="item.status === 'valid'" class="cptjson_badge cptjson_badge_valid">
                                            <i class="fas fa-check-circle"></i> Valid
                                        </span>
                                        <span v-if="item.status === 'invalid'" class="cptjson_badge cptjson_badge_invalid">
                                            <i class="fas fa-times-circle"></i> Invalid
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ========== RIGHT: Template File Upload ========== -->
                        <div class="cptjson_right_panel">
                            <div class="cptjson_panel_header">
                                <div class="cptjson_panel_icon cptjson_icon_orange">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                </div>
                                <div>
                                    <h3>File Upload</h3>
                                    <p>Upload JSON export.</p>
                                </div>
                            </div>

                            <div class="cptjson_upload_zone_wrapper">

                                <!-- STATE 1: Empty / Drop Zone -->
                                <div
                                    v-if="!selectedFile && !uploading && !uploadCompleted"
                                    class="cptjson_upload_dropzone"
                                    @click="triggerFileInput"
                                    @dragover.prevent="dragover = true"
                                    @dragleave.prevent="dragover = false"
                                    @drop.prevent="handleFileDrop"
                                    :class="{ 'cptjson_is_dragging': dragover }"
                                >
                                    <div class="cptjson_dropzone_content">
                                        <div class="cptjson_dropzone_icon">
                                            <i class="fas fa-file-code"></i>
                                            <div class="cptjson_dropzone_pulse"></div>
                                        </div>
                                        <h4>Drag & Drop JSON here</h4>
                                        <p>or click to browse</p>
                                        <div class="cptjson_dropzone_specs">
                                            <el-tag size="small" effect="plain" type="info">
                                                <i class="fas fa-file-code"></i>&nbsp; .JSON only
                                            </el-tag>
                                            <el-tag size="small" effect="plain" type="info">
                                                <i class="fas fa-weight-hanging"></i>&nbsp; Max 10MB
                                            </el-tag>
                                        </div>
                                    </div>
                                </div>

                                <!-- STATE 2: File Selected (preview) -->
                                <div
                                    v-if="selectedFile && !uploading && !uploadCompleted"
                                    class="cptjson_file_selected"
                                >
                                    <div class="cptjson_file_card">
                                        <div class="cptjson_file_card_icon">
                                            <i class="fas fa-file-code"></i>
                                        </div>
                                        <div class="cptjson_file_card_info">
                                            <span class="cptjson_file_card_name">{{ selectedFile.name }}</span>
                                            <span class="cptjson_file_card_size">{{ formatFileSize(selectedFile.size) }}</span>
                                        </div>
                                        <el-tooltip content="Remove file" placement="top">
                                            <el-button type="danger" size="small" circle @click.stop="removeFile" :disabled="isValidating">
                                                <i class="fas fa-trash-alt"></i>
                                            </el-button>
                                        </el-tooltip>
                                    </div>
                                    
                                    <div class="cptjson_file_ready_badge">
                                        <el-tag v-if="validationStatus === 'pending'" type="info" effect="light" round size="small">
                                            <i class="fas fa-hourglass-half"></i>&nbsp; Ready for validation
                                        </el-tag>
                                        <el-tag v-if="validationStatus === 'valid'" type="success" effect="dark" round size="small">
                                            <i class="fas fa-check-circle"></i>&nbsp; Validation Passed
                                        </el-tag>
                                        <el-tag v-if="validationStatus === 'invalid'" type="danger" effect="dark" round size="small">
                                            <i class="fas fa-times-circle"></i>&nbsp; Validation Failed
                                        </el-tag>
                                    </div>

                                    <!-- Validate Button -->
                                    <el-button 
                                        v-if="validationStatus !== 'valid'" 
                                        type="warning" 
                                        class="cptjson_validate_btn" 
                                        @click="validateFile" 
                                        :loading="isValidating"
                                        :disabled="isValidating"
                                    >
                                        <i class="fas fa-clipboard-check" v-if="!isValidating"></i>&nbsp; 
                                        {{ isValidating ? 'Validating...' : 'Validate File' }}
                                    </el-button>
                                </div>

                                <!-- STATE 3: Uploading / Processing -->
                                <div v-if="uploading" class="cptjson_uploading_state">
                                    <div class="cptjson_uploading_card">
                                        <div class="cptjson_uploading_file_icon">
                                            <i class="fas fa-file-code"></i>
                                        </div>
                                        <div class="cptjson_uploading_file_info">
                                            <span class="cptjson_uploading_file_name">{{ selectedFile ? selectedFile.name : '' }}</span>
                                            <span class="cptjson_uploading_file_status">{{ uploadStatus }}</span>
                                        </div>
                                        <el-tag type="warning" effect="light" size="small">
                                            <i class="fas fa-spinner fa-spin"></i>&nbsp; Processing
                                        </el-tag>
                                    </div>
                                    <div class="cptjson_progress_wrap">
                                        <el-progress
                                            :percentage="uploadProgress"
                                            :stroke-width="8"
                                            :show-text="false"
                                            :color="progressColors"
                                        ></el-progress>
                                        <div class="cptjson_progress_labels">
                                            <span class="cptjson_progress_pct">{{ uploadProgress }}%</span>
                                            <span class="cptjson_progress_status">{{ uploadStatus }}</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- STATE 4: Completed -->
                                <div v-if="uploadCompleted" class="cptjson_completed_state">
                                    <div class="cptjson_completed_check">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                    <h4>Import Complete!</h4>
                                    <div class="cptjson_completed_card">
                                        <div class="cptjson_completed_file_icon">
                                            <i class="fas fa-file-code"></i>
                                        </div>
                                        <div class="cptjson_completed_file_info">
                                            <span class="cptjson_completed_file_name">{{ selectedFile ? selectedFile.name : '' }}</span>
                                            <span class="cptjson_completed_file_size">{{ selectedFile ? formatFileSize(selectedFile.size) : '' }}</span>
                                        </div>
                                        <el-tag type="success" effect="dark" size="small" round>
                                            <i class="fas fa-check"></i>&nbsp; Completed
                                        </el-tag>
                                    </div>
                                    <div class="cptjson_completed_progress">
                                        <el-progress :percentage="100" :stroke-width="6" :show-text="false" status="success"></el-progress>
                                    </div>
                                    <el-button text type="primary" size="small" @click="changeFile" class="cptjson_change_file_btn">
                                        <i class="fas fa-redo"></i>&nbsp; Change File
                                    </el-button>
                                </div>

                                <input
                                    ref="fileInput"
                                    id="cptjson_file_input"
                                    type="file"
                                    accept=".json,application/json"
                                    style="display:none"
                                    @change="handleFileSelect"
                                />
                            </div>

                            <!-- Export Help Link -->
                            <div class="cptjson_export_help">
                                <i class="fas fa-question-circle"></i>
                                <el-popover placement="top" :width="240" trigger="hover">
                                    <template #reference>
                                        <span>What format is expected?</span>
                                    </template>
                                    <div class="cptjson_help_popover">
                                        <ol>
                                            <li>Must be a valid <strong>.json</strong> file</li>
                                            <li>Content should be a valid JSON object</li>
                                            <li>Ensure file is not corrupted</li>
                                        </ol>
                                    </div>
                                </el-popover>
                            </div>
                        </div>
                    </div>

                    <!-- Footer -->
                    <template #footer>
                        <div class="cptjson_dialog_footer">
                            <el-button @click="handleClose" :disabled="uploading || isValidating">
                                <i class="fas fa-times"></i>&nbsp; Cancel
                            </el-button>
                            <el-button
                                type="primary"
                                @click="importFile"
                                :loading="uploading"
                                :disabled="!selectedFile || !importData.name.trim() || !importData.category || !importData.status || validationStatus !== 'valid' || isValidating"
                            >
                                <i class="fas fa-upload" v-if="!uploading"></i>&nbsp; Import Template
                            </el-button>
                        </div>
                    </template>
                </el-dialog>
            `,

            props: {
                visible: Boolean
            },

            emits: ['close', 'imported'],

            setup(props, { emit }) {
                const fileInput = ref(null);
                const selectedFile = ref(null);
                const uploading = ref(false);
                const isValidating = ref(false);
                const validationStatus = ref('pending'); // pending, valid, invalid
                const uploadProgress = ref(0);
                const uploadStatus = ref('');
                const uploadCompleted = ref(false);
                const dragover = ref(false);

                const importData = reactive({
                    name: '',
                    description: '',
                    category: 'newsletter',
                    status: 'draft'
                });

                const progressColors = [
                    { color: '#f59e0b', percentage: 20 },
                    { color: '#6366f1', percentage: 50 },
                    { color: '#3b82f6', percentage: 80 },
                    { color: '#10b981', percentage: 100 }
                ];

                // ── Extensible Validation Points ──
                const validationItems = reactive([
                    { 
                        key: 'file_format', label: 'File Format', description: 'Must be a .json file', 
                        icon: 'fas fa-file-code', status: 'pending', 
                        validate: async (file, content) => file.name.toLowerCase().endsWith('.json')
                    },
                    { 
                        key: 'file_size', label: 'File Size', description: 'Max 10 MB limit', 
                        icon: 'fas fa-weight-hanging', status: 'pending', 
                        validate: async (file, content) => file.size <= 10485760 // 10MB
                    },
                    { 
                        key: 'json_syntax', label: 'JSON Syntax', description: 'Valid JSON structure', 
                        icon: 'fas fa-code', status: 'pending', 
                        validate: async (file, content) => {
                            try { JSON.parse(content); return true; } catch { return false; }
                        }
                    }
                    // Add more validation points here following the same structure
                ]);

                /* ────── Computed ────── */
                const validCount = computed(() => validationItems.filter(i => i.status === 'valid').length);
                const validationProgress = computed(() => Math.round((validCount.value / validationItems.length) * 100));

                /* ────── Helpers ────── */
                const formatFileSize = (bytes) => {
                    if (!bytes || bytes === 0) return '0 Bytes';
                    const k = 1024;
                    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
                    const i = Math.floor(Math.log(bytes) / Math.log(k));
                    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
                };

                const triggerFileInput = () => {
                    if (!uploading.value && !isValidating.value) fileInput.value.click();
                };

                const resetValidation = () => {
                    validationItems.forEach(item => { item.status = 'pending'; });
                    validationStatus.value = 'pending';
                };

                const validateAndSetFile = (file) => {
                    if (!file) return;
                    const isJson = file.type === 'application/json' || file.name.toLowerCase().endsWith('.json');
                    if (!isJson) {
                        ElNotification({ title: 'Invalid File', message: 'Please select a valid JSON file.', type: 'error', duration: 3000, position: 'bottom-right' });
                        return;
                    }
                    selectedFile.value = file;
                    resetValidation(); 
                    // Auto-fill name if empty
                    if (!importData.name) {
                        importData.name = file.name.replace('.json', '').replace(/[-_]/g, ' ');
                    }
                };

                const handleFileSelect = (e) => { validateAndSetFile(e.target.files[0]); };
                const handleFileDrop   = (e) => { dragover.value = false; validateAndSetFile(e.dataTransfer.files[0]); };
                const removeFile       = ()  => { selectedFile.value = null; resetValidation(); if (fileInput.value) fileInput.value.value = ''; };
                const changeFile       = ()  => { uploadCompleted.value = false; resetValidation(); removeFile(); };

                /* ────── Dedicated Browser Validation Logic ────── */
                const validateFile = async () => {
                    if (!selectedFile.value) return;

                    isValidating.value = true;
                    resetValidation();

                    try {
                        // Read file content for JSON parsing
                        const reader = new FileReader();
                        const content = await new Promise((resolve, reject) => {
                            reader.onload = (e) => resolve(e.target.result);
                            reader.onerror = (error) => reject(error);
                            reader.readAsText(selectedFile.value);
                        });

                        let allValid = true;

                        for (let i = 0; i < validationItems.length; i++) {
                            const item = validationItems[i];
                            item.status = 'checking';
                            await new Promise(resolve => setTimeout(resolve, 350)); // Animation delay
                            
                            const isValid = await item.validate(selectedFile.value, content);
                            item.status = isValid ? 'valid' : 'invalid';
                            
                            if (!isValid) allValid = false;
                        }

                        validationStatus.value = allValid ? 'valid' : 'invalid';

                        if (!allValid) {
                            ElNotification({ title: 'Validation Failed', message: 'The JSON file did not pass the required checks.', type: 'error', duration: 4000, position: 'bottom-right' });
                        } else {
                            ElNotification({ title: 'Validation Passed', message: 'File structure verified. You can now import.', type: 'success', duration: 3000, position: 'bottom-right' });
                        }

                    } catch (error) {
                        console.error('Validation Error:', error);
                        validationStatus.value = 'invalid';
                        ElNotification({ title: 'Validation Error', message: 'Could not read the JSON file. It might be corrupted.', type: 'error', duration: 4000, position: 'bottom-right' });
                        validationItems.forEach(item => { if(item.status === 'checking') item.status = 'invalid'; });
                    } finally {
                        isValidating.value = false;
                    }
                };

                /* ────── Main Upload Logic ────── */
                const importFile = async () => {
                    // 1. Check form inputs
                    if (!importData.name.trim() || !importData.category || !importData.status) {
                        ElNotification({ title: 'Missing Details', message: 'Please fill in Template Name, Category, and Status.', type: 'warning', duration: 3000, position: 'bottom-right' });
                        return;
                    }

                    // 2. Check if validation passed
                    if (validationStatus.value !== 'valid') {
                        ElNotification({ title: 'Validation Required', message: 'Please validate the JSON file before importing.', type: 'warning', duration: 3000, position: 'bottom-right' });
                        return;
                    }

                    if (!selectedFile.value) return;

                    uploading.value = true;
                    uploadProgress.value = 0; 
                    uploadStatus.value = 'Uploading file...';

                    try {
                        // 3. Fire AJAX exactly like the old code
                        const formData = new FormData();
                        formData.append('action', 'ccspmailer_admin_action');
                        formData.append('admin_action', 'import_json_template');
                        formData.append('nonce', ccspmailer_admin.nonce);
                        formData.append('template_file', selectedFile.value);
                        formData.append('template_name', importData.name);
                        formData.append('template_description', importData.description);
                        formData.append('template_category', importData.category);
                        formData.append('template_status', importData.status);

                        const progressInterval = setInterval(() => {
                            if (uploadProgress.value < 90) uploadProgress.value += Math.floor(Math.random() * 6) + 2;
                        }, 200);

                        const response = await fetch(ccspmailer_admin.ajax_url, { method: 'POST', body: formData });

                        clearInterval(progressInterval);
                        uploadProgress.value = 95;
                        uploadStatus.value = 'Processing...';

                        const data = await response.json();

                        uploadProgress.value = 100;
                        uploadStatus.value = 'Import Complete';

                        if (data.success) {
                            uploadCompleted.value = true;
                            uploading.value = false;
                            ElNotification({ title: 'Success', message: 'JSON template imported successfully!', type: 'success', duration: 3000, position: 'bottom-right' });
                            setTimeout(() => {
                                emit('imported', data.data);
                                handleClose();
                            }, 500);
                        } else {
                            ElNotification({ title: 'Error', message: data.data || 'Failed to import JSON', type: 'error', duration: 3000, position: 'bottom-right' });
                            resetUploadState();
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        ElNotification({ title: 'Error', message: 'Error processing file', type: 'error', duration: 3000, position: 'bottom-right' });
                        resetUploadState();
                    }
                };

                /* ────── Reset & Close ────── */
                const resetUploadState = () => {
                    uploading.value = false;
                    uploadProgress.value = 0;
                    uploadStatus.value = '';
                    uploadCompleted.value = false;
                };

                const handleClose = () => {
                    if (isValidating.value || uploading.value) return;
                    selectedFile.value = null;
                    resetUploadState();
                    resetValidation();
                    dragover.value = false;
                    importData.name = '';
                    importData.description = '';
                    importData.category = 'newsletter';
                    importData.status = 'draft';
                    if (fileInput.value) fileInput.value.value = '';
                    emit('close');
                };

                return {
                    fileInput, selectedFile, uploading, isValidating, validationStatus,
                    uploadProgress, uploadStatus, uploadCompleted,
                    dragover, importData, validationItems, progressColors,
                    validCount, validationProgress,
                    triggerFileInput, handleFileSelect, handleFileDrop,
                    removeFile, changeFile, validateFile, importFile,
                    handleClose, formatFileSize
                };
            }
        });

        /**
         * Create Template Drawer Component (Improved)
         */
        const CreateTemplateDrawer = ({
            components: {
                CanvaUploadModal,
                ImportJsonModal
            },
            template: `
                <el-drawer
                    :model-value="visible"
                    :with-header = false
                    size="60%"
                    direction="rtl"
                    class="template-drawer"
                    
                    @close="handleClose"
                >
                    <div class="drawer-content">
                        <!-- Header Section -->
                        <div class="drawer-custom-header">
                            <div class="drawer-custom-header-content">
                                <h3>How would you like to start?</h3>
                                <p>Select an option to begin creating your email template</p>
                            </div>

                            <el-button
                                circle
                                text
                                @click="handleClose"
                            >
                                <i class="fas fa-times"></i>
                            </el-button>
                        </div>

                        <!-- Main Options Row -->
                        <div class="creation-options-row">
                            <div class="option-card" @click="startFromScratch">
                                <div class="option-icon" style="background: #ecfdf5; color: #10b981;">
                                    <i class="fas fa-pencil-alt"></i>
                                </div>
                                <div class="option-content">
                                    <h4>Start from Scratch</h4>
                                    <p>Use the builder to create a new design(Classic Editor).</p>
                                </div>
                                <i class="fas fa-arrow-right"></i>
                            </div>

                            <div class="option-card" @click="openMjmlEditor">
                                <div class="option-icon" style="background:#fef3c7;color:#d97706;">
                                    <i class="fas fa-code"></i>
                                </div>
                                <div class="option-content">
                                    <h4>Open MJML Editor</h4>
                                    <p>Build a responsive email using MJML(Drag & Drop Editor).</p>
                                </div>
                                <i class="fas fa-arrow-right"></i>
                            </div>

                            <div class="option-card" @click="showCanvaModal = true">
                                <div class="option-icon" style="background: #eff6ff; color: #3b82f6;">
                                    <i class="fas fa-image"></i>
                                </div>
                                <div class="option-content">
                                    <h4>Import Template</h4>
                                    <p>Upload a template zip file.</p>
                                </div>
                                <i class="fas fa-arrow-right"></i>
                            </div>


                            <!-- Commented out coz its not available currently -->
                            
                           <!-- <div class="option-card" @click="showJsonModal = true">
                                    <div class="option-icon" style="background: #fef3c7; color: #f59e0b;">
                                        <i class="fas fa-file-code"></i>
                                    </div>
                                    <div class="option-content">
                                        <h4>Import JSON</h4>
                                        <p>Restore a saved template file.</p>
                                    </div>
                                    <i class="fas fa-arrow-right"></i>
                                </div>
                            -->
                        </div>

                        <el-divider content-position="left">
                            <i class="fas fa-layer-group"></i> Or choose a Prebuilt Template
                        </el-divider>

                        <!-- Prebuilt Templates Grid -->
                        <div class="prebuilt-section">
                            <div v-if="prebuiltLoading" class="loading-state">
                                <i class="fas fa-spinner fa-spin"></i> Loading templates...
                            </div>

                            <div v-if="!prebuiltLoading && prebuiltTemplates.length === 0" class="empty-state">
                                <i class="fas fa-folder-open"></i>
                                <p>No prebuilt templates available</p>
                            </div>

                            <div v-if="!prebuiltLoading && prebuiltTemplates.length > 0" class="prebuilt-grid">
                                <div v-for="template in prebuiltTemplates" :key="template.id" class="prebuilt-card">
                                    <div class="prebuilt-preview">
                                        <img v-if="template.thumbnail" :src="template.thumbnail" alt="Preview" />
                                        <div v-else class="preview-placeholder">
                                            <i :class="getCategoryIcon(template.category)"></i>
                                        </div>
                                        <div class="preview-overlay">
                                            <el-button type="primary" size="small" round @click="previewTemplate(template)">
                                                <i class="fas fa-eye"></i> Preview
                                            </el-button>
                                        </div>
                                    </div>
                                    <div class="prebuilt-footer">
                                        <div class="prebuilt-meta">
                                            <span class="name">{{ template.name }}</span>
                                            <el-tag size="small" effect="plain">{{ template.category }}</el-tag>
                                        </div>
                                        <el-button type="success" size="small" plain @click="importPrebuilt(template)">
                                            <i class="fas fa-download"></i> Import
                                        </el-button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Preview Dialog -->
                    <el-dialog
                        v-model="previewVisible"
                        title="Template Preview"
                        width="80%"
                        top="5vh"
                        
                        destroy-on-close
                    >
                        <div class="preview-container">
                            <!-- v8.5 SYNC: sanitized before v-html renders it -->
                            <div v-html="sanitizeForPreview(currentPreview.content)"></div>
                        </div>
                    </el-dialog>

                    <!-- Modals -->
                    <CanvaUploadModal
                        :visible="showCanvaModal"
                        @close="showCanvaModal = false"
                        @uploaded="handleCanvaUploaded"
                    ></CanvaUploadModal>

                    <ImportJsonModal
                        :visible="showJsonModal"
                        @close="showJsonModal = false"
                        @imported="handleJsonImported"
                    ></ImportJsonModal>
                </el-drawer>
            `,
            props: {
                visible: Boolean
            },
            // emits: ['close', 'start-builder'],
            emits: ['close', 'start-builder', 'open-mjml-editor'],
            setup(props, { emit }) {
                const showCanvaModal = ref(false);
                const showJsonModal = ref(false);
                const prebuiltLoading = ref(false);
                const prebuiltTemplates = ref([]);
                
                const previewVisible = ref(false);
                const currentPreview = ref({});

                const handleClose = () => emit('close');

                const startFromScratch = () => {
                    emit('start-builder', {
                        type: 'scratch',
                        content: { name: '', category: 'newsletter', status: 'draft', type: 'email', content: '' }
                    });
                };


                const openMjmlEditor = () => {
                    emit('open-mjml-editor');
                };

                const handleCanvaUploaded = (data) => {
                    // emit('start-builder', { type: 'canva', content: data });
                    // avoiding opeing editor above directly after upload 
                    // instead doing refresh to load the new template in the list and then open it from there
                    emit('close');
                    emit('refresh-templates');
                    // showCreateDrawer.value = false;
                    
                    
                };

                const handleJsonImported = (data) => {
                    emit('start-builder', { type: 'json', content: data });
                };

                /* v8.5 SYNC: prebuilt template previews are rendered with
                 * v-html — pass them through the EmailEditorPane's sanitizer
                 * first so nothing but allowlisted email HTML is ever injected
                 * into the admin DOM. */
                const sanitizeForPreview = (html) => {
                    try {
                        return ccspemlSanitizeEmailHtml(String(html || ''), 'normal');
                    } catch (e) {
                        return '';
                    }
                };

                const previewTemplate = (template) => {
                    currentPreview.value = template;
                    previewVisible.value = true;
                };

                const importPrebuilt = (template) => {
                    emit('start-builder', { type: 'prebuilt', content: template });
                };

                const getCategoryIcon = (category) => {
                    const icons = {
                        'newsletter': 'fas fa-newspaper',
                        'promotional': 'fas fa-tags',
                        'welcome': 'fas fa-hand-paper',
                        'default': 'fas fa-file'
                    };
                    return icons[category] || icons['default'];
                };

                const loadPrebuiltTemplates = async () => {
                    prebuiltLoading.value = true;
                    try {
                        const formData = new FormData();
                        formData.append('action', 'ccspmailer_admin_action');
                        formData.append('admin_action', 'get_prebuilt_templates');
                        formData.append('nonce', ccspmailer_admin.nonce);
                        const response = await fetch(ccspmailer_admin.ajax_url, { method: 'POST', body: formData });
                        const data = await response.json();
                        if (data.success) prebuiltTemplates.value = data.data || [];
                    } catch (error) {
                        console.error(error);
                    } finally {
                        prebuiltLoading.value = false;
                    }
                };

                watch(() => props.visible, (val) => {
                    if (val && prebuiltTemplates.value.length === 0) loadPrebuiltTemplates();
                });

                return {
                    showCanvaModal, showJsonModal, prebuiltLoading, prebuiltTemplates,
                    previewVisible, currentPreview,  openMjmlEditor,
                    handleClose, startFromScratch, handleCanvaUploaded, handleJsonImported,
                    previewTemplate, importPrebuilt, getCategoryIcon,
                    sanitizeForPreview // v8.5 SYNC
                };
            }
        });

        /**
         * Main Templates Manager App
         */
        const TemplatesApp = {
            name: 'TemplatesApp',
            template: `
                <div class="ccsp-templates-manager-wrapper">

                    <!-- ✅ NEW: PROFESSIONAL HEADER -->
                    <div class="ccsp-stats-temp-header">
                        <div class="ccsp-stats-temp-header-left">
                            <h1 class="ccsp-stats-temp-page-title">
                                <i class="fas fa-envelope"></i>
                                Email Templates
                            </h1>
                            <p class="ccsp-stats-temp-page-subtitle">Manage and organize your email template library</p>
                        </div>
                        <div class="ccsp-stats-temp-header-right">
                            <el-button type="primary" @click="openCreateDrawer">
                                    <i class="fas fa-plus"></i> Create Template
                                </el-button>

                        </div>
                    </div>

                    <!-- ✅ NEW: STATS CARDS ROW -->
                    <el-row :gutter="16" class="ccsp-stats-temp-stats-row">
                        <el-col :xs="24" :sm="12" :md="6" v-for="card in statsCards" :key="card.title">
                            <el-card shadow="hover" class="ccsp-stats-temp-stat-card">
                                <div class="ccsp-stat-content">
                                    <div class="ccsp-stat-icon" :style="{ backgroundColor: card.bgColor, color: card.color }">
                                        <i :class="card.icon"></i>
                                    </div>
                                    <div class="ccsp-stat-info">
                                        <div class="ccsp-stat-label">{{ card.title }}</div>
                                        <div class="ccsp-stat-description">{{ card.description }}</div>
                                        <div class="ccsp-stat-value">{{ card.value }}</div>
                                    </div>
                                </div>
                            </el-card>
                        </el-col>
                    </el-row>


                    <!-- Toolbar -->
                    <div class="ccsp-templates-toolbar">
                        <div class="ccsp-templates-toolbar-left">
                            <el-input
                                v-model="searchQuery"
                                placeholder="Search templates..."
                                clearable
                                @input="handleSearch"
                                style="max-width: 300px;"
                            >
                                <template #prefix>
                                    <i class="fas fa-search"></i>
                                </template>
                            </el-input>

                            <el-select v-model="filterStatus" placeholder="Filter by status" clearable style="width: 140px;" @change="handleSearch">
                                <el-option label="Draft" value="draft"></el-option>
                                <el-option label="Active" value="active"></el-option>
                                <el-option label="Archived" value="archived"></el-option>
                            </el-select>

                            <el-select v-model="filterCategory" placeholder="Filter by category" clearable style="width: 140px;" @change="handleSearch">
                                <el-option label="Newsletter" value="newsletter"></el-option>
                                <el-option label="Promotional" value="promotional"></el-option>
                                <el-option label="Welcome" value="welcome"></el-option>
                                <el-option label="Announcement" value="announcement"></el-option>
                                <el-option label="Event" value="event"></el-option>
                                <el-option label="Transactional" value="transactional"></el-option>
                            </el-select>

                            <el-select v-model="filterSystem" placeholder="Filter by source" clearable style="width: 140px;" @change="handleSearch">
                                <el-option label="System" value="system"></el-option>
                                <el-option label="User" value="user"></el-option>
                            </el-select>
                        </div>

                        <div class="ccsp-templates-toolbar-right">
                            <el-button type="primary" @click="openCreateDrawer">
                                <i class="fas fa-plus"></i> Create Template
                            </el-button>
                            <el-button @click="refreshTemplates">
                                <i class="fas fa-sync-alt"></i> Refresh
                            </el-button>
                        </div>
                    </div>

                    <!-- Loading State -->
                    <div v-if="loading" class="ccsp-loading-container">
                        <div class="ccsp-spinner">
                            <i class="fas fa-spinner"></i>
                        </div>
                        <p>Loading templates...</p>
                    </div>

                    <!-- Empty State -->
                    <div v-if="!loading && filteredTemplates.length === 0" class="ccsp-empty-state">
                        <i class="fas fa-file"></i>
                        <h3>No Templates Found</h3>
                        <p>Start creating your first email template by clicking the "Create Template" button above.</p>
                        <el-button type="primary" @click="openCreateDrawer">
                            <i class="fas fa-plus"></i> Create Your First Template
                        </el-button>
                    </div>

                    <!-- Templates Table Card -->
                    <el-card v-if="!loading && filteredTemplates.length > 0" class="ccsp-templates-table-card">
                        <el-table
                            :data="paginatedTemplates"
                            stripe
                            style="width: 100%"
                            v-loading="loading"
                            @sort-change="handleSortChange"
                        >
                            <el-table-column label="Template" min-width="280" fixed="left" sortable>
                                <template #default="{ row }">
                                    <div class="ccsp-template-name-cell">
                                        <div class="template-icon" :style="{ background: getGradient(row.id) }">
                                            <img v-if="row.thumbnail" :src="row.thumbnail" style="width: 100%; height: 100%; object-fit: cover;max-width: 50px;" />
                                            <i v-else class="fas fa-file-alt"></i>
                                        </div>
                                        <div class="template-details">
                                            <div class="template-title">{{ row.name }}</div>
                                            
                                            <div style="margin-top: 6px;">
                                                <el-tag class="template-type" :class="'type-' + row.type">
                                                    {{ row.type }}
                                                </el-tag>
                                                <el-tag v-if="row.is_default" style="margin-left: 4px; background-color: #fff3cd; color: #856404;">
                                                    <i class="fas fa-star"></i> System
                                                </el-tag>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </el-table-column>

                            <el-table-column label="Category" width="140" align="center" sortable>
                                <template #default="{ row }">
                                    <el-tag class="template-category-badge">
                                        <i :class="getCategoryIcon(row.category)" style="margin-right: 4px;"></i>
                                        {{ row.category }}
                                    </el-tag>
                                </template>
                            </el-table-column>

                            <el-table-column label="Status" width="120" align="center" sortable>
                                <template #default="{ row }">
                                    <div class="ccsp-template-status-cell">
                                        <span class="template-status-badge" :class="'status-' + row.status">
                                            {{ row.status }}
                                        </span>
                                    </div>
                                </template>
                            </el-table-column>

                            <el-table-column label="Version" width="110" align="center" sortable>
                                <template #default="{ row }">
                                    <span style="font-weight: 600; color: #0ea5e9;">v{{ row.version || 1 }}</span>
                                </template>
                            </el-table-column>

                            <el-table-column label="Description" min-width="200">
                                <template #default="{ row }">
                                    <el-tooltip :content="row.description" placement="top" v-if="row.description">
                                        <div class="ccsp-template-desc">{{ row.description }}</div>
                                    </el-tooltip>
                                    <span v-else class="text-muted">—</span>
                                </template>
                            </el-table-column>

                            <el-table-column label="Created" width="160" align="center" sortable>
                                <template #default="{ row }">
                                    <div class="ccsp-template-date-cell">
                                        <div class="template-date-text">{{ formatDate(row.created_at) }}</div>
                                        <div class="template-date-ago">{{ timeAgo(row.created_at) }}</div>
                                    </div>
                                </template>
                            </el-table-column>

                            <el-table-column label="Updated" width="160" align="center" sortable>
                                <template #default="{ row }">
                                    <div class="ccsp-template-date-cell">
                                        <div class="template-date-text">{{ formatDate(row.updated_at) }}</div>
                                        <div class="template-date-ago">{{ timeAgo(row.updated_at) }}</div>
                                    </div>
                                </template>
                            </el-table-column>

                            <el-table-column label="Actions" width="180" align="center" fixed="right">
                                <template #default="{ row }">
                                    <div style="display:flex; flex-direction:column; gap:6px;">
                                        
                                        <!-- First Row -->
                                        <el-button-group>
                                            <el-button
                                                type="primary"
                                                size="small"
                                                @click="editTemplate(row)"
                                                :disabled="row.is_default"
                                            >
                                                <i class="fas fa-edit"></i> Edit
                                            </el-button>

                                            <el-button
                                                size="small"
                                                @click="previewTemplate(row)"
                                            >
                                                <i class="fas fa-eye"></i> Preview
                                            </el-button>
                                        </el-button-group>

                                        <!-- Second Row -->
                                        <el-button-group>
                                            <el-button
                                                size="small"
                                                class="cptdt_act-btn"
                                                @click="openExportConfirm(row)"
                                                title="Export template"
                                            >
                                                <i class="fas fa-download"></i> Export
                                            </el-button>

                                            <el-button
                                                type="danger"
                                                size="small"
                                                @click="deleteTemplate(row)"
                                                :disabled="row.is_default"
                                            >
                                                <i class="fas fa-trash"></i> Delete
                                            </el-button>
                                        </el-button-group>

                                    </div>
                                </template>
                            </el-table-column>
                        </el-table>

                        <!-- Pagination -->
                        <div style="padding: 16px 0; display: flex; justify-content: space-between; align-items: center;">
                            <div style="color: #64748b; font-size: 13px;">
                                Showing <strong>{{ (pagination.currentPage - 1) * pagination.pageSize + 1 }}</strong> to <strong>{{ Math.min(pagination.currentPage * pagination.pageSize, filteredTemplates.length) }}</strong> of <strong>{{ filteredTemplates.length }}</strong> templates
                            </div>
                            <el-pagination
                                v-model:current-page="pagination.currentPage"
                                v-model:page-size="pagination.pageSize"
                                :page-sizes="[10, 20, 50, 100]"
                                :total="filteredTemplates.length"
                                layout="sizes, prev, pager, next"
                            ></el-pagination>
                        </div>
                    </el-card>

                    <!-- Modals and Drawers -->
                    <TemplateEditor
                        :visible="showEditorModal"
                        :template-content="editorContent"
                        :is-edit="isEditorEdit"
                        @save="handleEditorSaved"
                        @close="showEditorModal = false"
                    ></TemplateEditor>

                    <CreateTemplateDrawer
                        :visible="showCreateDrawer"
                        @close="showCreateDrawer = false"
                        @start-builder="handleStartBuilder"
                        @open-mjml-editor="openMjmlEditor"
                        @refresh-templates="refreshTemplates"
                    ></CreateTemplateDrawer>
                </div>
            `,

            components: {
                EmailEditorPane,
                TemplateEditor,
                CreateTemplateDrawer
            },

            setup() {
                const loading = ref(false);
                const templates = ref([]);
                const searchQuery = ref('');
                const filterStatus = ref('');
                const filterCategory = ref('');
                const filterSystem = ref('');
                const showEditorModal = ref(false);
                const showCreateDrawer = ref(false);
                const editorContent = ref(null);
                const isEditorEdit = ref(false);


                 // ✅ NEW: Add stats data
                const statsCards = ref([
                    { title: 'Total Templates', value: '0', icon: 'fas fa-envelope', color: '#0ea5e9', bgColor: '#e0f2fe', description: 'All templates' },
                    { title: 'Template Status', value: '0 / 0 / 0', icon: 'fas fa-circle-notch', color: '#10b981', bgColor: '#ecfdf5', description: 'Draft / Active / Archived' },
                    // { title: 'Usage Stats', value: '0 / 0 / 0', icon: 'fas fa-chart-bar', color: '#f59e0b', bgColor: '#fefce8', description: 'Sent / Opens / Clicks' },
                    {title: 'Archived Templates', value: '0', icon: 'fas fa-archive', color: '#6b7280', bgColor: '#f3f4f6', description: 'Templates in archive' },
                    { title: 'Last Created', value: '-', icon: 'fas fa-calendar-alt', color: '#8b5cf6', bgColor: '#f3e8ff', description: 'Most recent template' }
                ]);

                const pagination = reactive({
                    currentPage: 1,
                    pageSize: 10
                });

                const sorting = reactive({
                    prop: '',
                    order: ''
                });

                 // MODIFY the filteredTemplates computed to include sorting
                const filteredTemplates = computed(() => {
                    let filtered = templates.value.filter(template => {
                        const matchSearch = template.name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
                                          template.slug.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
                                          (template.description && template.description.toLowerCase().includes(searchQuery.value.toLowerCase()));

                        const matchStatus = !filterStatus.value || template.status === filterStatus.value;
                        const matchCategory = !filterCategory.value || template.category === filterCategory.value;
                        const matchSystem = !filterSystem.value || 
                            (filterSystem.value === 'system' && template.is_default) ||
                            (filterSystem.value === 'user' && !template.is_default);

                        return matchSearch && matchStatus && matchCategory && matchSystem;
                    });

                    // ADD SORTING LOGIC HERE
                    if (sorting.prop) {
                        filtered.sort((a, b) => {
                            let aVal = a[sorting.prop];
                            let bVal = b[sorting.prop];

                            // Handle date strings
                            if (sorting.prop.includes('_at')) {
                                aVal = new Date(aVal).getTime();
                                bVal = new Date(bVal).getTime();
                            }

                            // Handle version numbers
                            if (sorting.prop === 'version') {
                                aVal = parseFloat(aVal) || 0;
                                bVal = parseFloat(bVal) || 0;
                            }

                            if (aVal < bVal) return sorting.order === 'ascending' ? -1 : 1;
                            if (aVal > bVal) return sorting.order === 'ascending' ? 1 : -1;
                            return 0;
                        });
                    }

                    return filtered;
                });

                const paginatedTemplates = computed(() => {
                    const start = (pagination.currentPage - 1) * pagination.pageSize;
                    const end = start + pagination.pageSize;
                    return filteredTemplates.value.slice(start, end);
                });

                const fetchTemplates = async () => {
                    loading.value = true;
                    try {
                        const formData = new FormData();
                        formData.append('action', 'ccspmailer_admin_action');
                        formData.append('admin_action', 'get_templates_vue');
                        formData.append('nonce', ccspmailer_admin.nonce);

                        const response = await fetch(ccspmailer_admin.ajax_url, {
                            method: 'POST',
                            body: formData
                        });

                        const data = await response.json();

                        if (data.success) {
                            templates.value = data.data || [];

                            // ✅ NEW: Calculate stats after loading templates
                             calculateStats();

                        } else {
                            ElNotification({
                                title: 'Error',
                                message: data.data || 'Failed to load templates',
                                type: 'error',
                                duration: 3000,
                                position: 'bottom-right'
                            });
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        ElNotification({
                            title: 'Error',
                            message: 'An error occurred while loading templates',
                            type: 'error',
                            duration: 3000,
                            position: 'bottom-right'
                        });
                    } finally {
                        loading.value = false;
                    }
                };

                const handleSearch = () => {
                    pagination.currentPage = 1;
                };

                const refreshTemplates = () => {
                    pagination.currentPage = 1;
                    searchQuery.value = '';
                    filterStatus.value = '';
                    filterCategory.value = '';
                    filterSystem.value = '';
                    fetchTemplates();
                };

                const openCreateDrawer = () => {
                    showCreateDrawer.value = true;
                };

                const openMjmlEditor = () => {
                    showCreateDrawer.value = false;

                    nextTick(() => {
                        window.location.hash = '#/templates/mjml-editor';
                    });
                };

                const handleStartBuilder = (config) => {
                    editorContent.value = config.content;
                    isEditorEdit.value = config.content?.id ? true : false;
                    showCreateDrawer.value = false;
                    showEditorModal.value = true;
                };

                const editTemplate = (template) => {
                    editorContent.value = { ...template };
                    isEditorEdit.value = true;
                    showEditorModal.value = true;
                };

                const previewTemplate = (template) => {
                    /* v8.5 SYNC: stored template content is sanitized with the
                     * EmailEditorPane's sanitizer and rendered under a
                     * script-src 'none' CSP (the same defence the pane's own
                     * preview uses) — so a legacy template with old or unsafe
                     * markup can never execute anything in this preview
                     * window. */
                    let html = template.email_html || template.content || '';
                    try { html = ccspemlSanitizeEmailHtml(String(html), 'normal'); } catch (e) { html = ''; }
                    const previewWindow = window.open('', 'preview', 'width=800,height=600');
                    if (previewWindow) {
                        previewWindow.document.write(
                            '<!DOCTYPE html><html><head><meta charset="utf-8">' +
                            '<meta http-equiv="Content-Security-Policy" content="script-src \'none\'">' +
                            '</head><body>' + html + '</body></html>'
                        );
                        previewWindow.document.close();
                    }
                };

                // export button implementation start 


                const openExportConfirm = (template) => {
                    // syncEditorContent();

                    if (!template.id) {
                        ElNotification({
                            title: 'Error',
                            message: 'Please save the template first before exporting',
                            type: 'error',
                            duration: 3000,
                            position: 'bottom-right'
                        });
                        return;
                    }

                    ElMessageBox.confirm(
                        'Are you sure you want to export this template as a ZIP package?',
                        'Export template',
                        {
                            confirmButtonText: 'Export',
                            cancelButtonText: 'Cancel',
                            type: 'warning',
                            distinguishCancelAndClose: true,
                            beforeClose: async (action, instance, done) => {
                                if (action !== 'confirm') {
                                    done();
                                    return;
                                }

                                instance.confirmButtonLoading = true;
                                instance.confirmButtonText = 'Exporting...';

                                try {
                                    const formData = new FormData();
                                    formData.append('action', 'ccspmailer_admin_action');
                                    formData.append('admin_action', 'export_template');
                                    formData.append('nonce', ccspmailer_admin.nonce);
                                    formData.append('template_id', template.id);

                                    const response = await fetch(ccspmailer_admin.ajax_url, {
                                        method: 'POST',
                                        body: formData,
                                        credentials: 'same-origin'
                                    });

                                    const contentType = response.headers.get('content-type') || '';

                                    if (!response.ok) {
                                        let message = 'Failed to export template';

                                        if (contentType.includes('application/json')) {
                                            const data = await response.json();
                                            message = data.data || data.message || message;
                                        } else {
                                            const text = await response.text();
                                            message = text || message;
                                        }

                                        throw new Error(message);
                                    }

                                    const blob = await response.blob();
                                    if (!blob.size) {
                                        throw new Error('No export data received');
                                    }

                                    const fileName = `${(template.slug || template.name || 'template').toLowerCase()
                                        .replace(/[^a-z0-9]+/g, '-')
                                        .replace(/(^-|-$)/g, '') || 'template'}-${Date.now()}.zip`;

                                    const url = window.URL.createObjectURL(blob);

                                    const link = document.createElement('a');
                                    link.href = url;
                                    link.download = fileName;
                                    document.body.appendChild(link);
                                    link.click();
                                    document.body.removeChild(link);
                                    window.URL.revokeObjectURL(url);

                                    done();
                                    ElNotification({
                                        title: 'Success',
                                        message: 'Template exported successfully',
                                        type: 'success',
                                        duration: 3000,
                                        position: 'bottom-right'
                                    });
                                } catch (error) {
                                    console.error('[Template Export] Error:', error);
                                    ElNotification({
                                        title: 'Error',
                                        message: error.message || 'An error occurred while exporting the template',
                                        type: 'error',
                                        duration: 3000,
                                        position: 'bottom-right'
                                    });
                                    done();
                                } finally {
                                    instance.confirmButtonLoading = false;
                                    instance.confirmButtonText = 'Export';
                                }
                            }
                        }
                    ).catch(() => {});
                };

                // export button implementation end


                const deleteTemplate = (template) => {
                    ElMessageBox.confirm(
                        `Are you sure you want to delete template "<strong>${template.name}</strong>"? This action cannot be undone.`,
                        'Delete Template',
                        {
                            dangerouslyUseHTMLString: true,
                            confirmButtonText: 'Delete',
                            cancelButtonText: 'Cancel',
                            type: 'warning'
                        }
                    ).then(async () => {
                        try {
                            const formData = new FormData();
                            formData.append('action', 'ccspmailer_admin_action');
                            formData.append('admin_action', 'delete_template');
                            formData.append('nonce', ccspmailer_admin.nonce);
                            formData.append('template_id', template.id);

                            const response = await fetch(ccspmailer_admin.ajax_url, {
                                method: 'POST',
                                body: formData
                            });

                            const data = await response.json();

                            if (data.success) {
                                ElNotification({
                                    title: 'Success',
                                    message: 'Template deleted successfully',
                                    type: 'success',
                                    duration: 3000,
                                    position: 'bottom-right'
                                });
                                fetchTemplates();
                            } else {
                                ElNotification({
                                    title: 'Error',
                                    message: data.data || 'Failed to delete template',
                                    type: 'error',
                                    duration: 3000,
                                    position: 'bottom-right'
                                });
                            }
                        } catch (error) {
                            console.error('Error:', error);
                            ElNotification({
                                title: 'Error',
                                message: 'An error occurred while deleting the template',
                                type: 'error',
                                duration: 3000,
                                position: 'bottom-right'
                            });
                        }
                    }).catch(() => {});
                };

                const handleEditorSaved = () => {
                    fetchTemplates();
                };

                const formatDate = (dateString) => {
                    if (!dateString) return '—';
                    const date = new Date(dateString);
                    return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
                };

                const timeAgo = (dateString) => {
                    if (!dateString) return '';
                    const date = new Date(dateString);
                    const now = new Date();
                    const seconds = Math.floor((now - date) / 1000);
                    const minutes = Math.floor(seconds / 60);
                    const hours = Math.floor(minutes / 60);
                    const days = Math.floor(hours / 24);

                    if (days > 0) return `${days}d ago`;
                    if (hours > 0) return `${hours}h ago`;
                    if (minutes > 0) return `${minutes}m ago`;
                    return 'Just now';
                };

                const getCategoryIcon = (category) => {
                    const icons = {
                        'newsletter': 'fas fa-newspaper',
                        'promotional': 'fas fa-tags',
                        'welcome': 'fas fa-hand-paper',
                        'announcement': 'fas fa-bullhorn',
                        'event': 'fas fa-calendar',
                        'transactional': 'fas fa-envelope',
                        'general': 'fas fa-file'
                    };
                    return icons[category] || 'fas fa-file';
                };

                const getGradient = (id) => {
                    const gradients = [
                        'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
                        'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)',
                        'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)',
                        'linear-gradient(135deg, #43e97b 0%, #38f9d7 100%)',
                        'linear-gradient(135deg, #fa709a 0%, #fee140 100%)'
                    ];
                    return gradients[id % gradients.length];
                };

                const handleSortChange = ({ prop, order }) => {
                    sorting.prop = prop;
                    sorting.order = order;
                    pagination.currentPage = 1; // Reset to first page when sorting changes
                };

                onMounted(() => {
                    fetchTemplates();
                });

// new stat cards start

                const calculateStats = () => {
                    if (templates.value.length === 0) {
                        statsCards.value[0].value = '0';
                        statsCards.value[1].value = '0 / 0 / 0';
                        // statsCards.value[2].value = '0 / 0 / 0';
                        statsCards.value[2].value = '0';
                        statsCards.value[3].value = '-';
                        return;
                    }

                    // Total templates
                    const totalTemplates = templates.value.length;
                    statsCards.value[0].value = totalTemplates.toString();

                    // Template Status: Draft / Active / Archived
                    const draftCount = templates.value.filter(t => t.status === 'draft').length;
                    const activeCount = templates.value.filter(t => t.status === 'active').length;
                    const archivedCount = templates.value.filter(t => t.status === 'archived').length;
                    statsCards.value[1].value = `${draftCount} / ${activeCount} / ${archivedCount}`;

                    // Usage Stats: Calculate from campaigns using these templates
                    // Note: This requires summing stats from campaigns table where template_id matches
                    // Since we don't have direct access to campaigns from this page, we calculate based on template data
                    const totalSent = templates.value.reduce((sum, t) => sum + parseInt(t.sent_count || 0), 0);
                    const totalOpens = templates.value.reduce((sum, t) => sum + parseInt(t.open_count || 0), 0);
                    const totalClicks = templates.value.reduce((sum, t) => sum + parseInt(t.click_count || 0), 0);
                    // statsCards.value[2].value = `${formatNumberStats(totalSent)} / ${formatNumberStats(totalOpens)} / ${formatNumberStats(totalClicks)}`;

                        // Archived Templates
                    const archivedTemplates = templates.value.filter(t => t.status === 'archived').length;
                    statsCards.value[2].value = archivedTemplates.toString();

                    // Last Created: Most recent template
                    if (templates.value.length > 0) {
                        const sorted = [...templates.value].sort((a, b) => {
                            const dateA = new Date(a.created_at || 0);
                            const dateB = new Date(b.created_at || 0);
                            return dateB - dateA;
                        });
                        
                        const lastTemplate = sorted[0];
                        statsCards.value[3].value = formatDate(lastTemplate.created_at);
                    } else {
                        statsCards.value[3].value = '-';
                    }
                };

                // ✅ NEW: Format large numbers (1M, 1K, etc)
                const formatNumberStats = (num) => {
                    if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M';
                    if (num >= 1000) return (num / 1000).toFixed(1) + 'K';
                    return num.toString();
                };



// new stat cards ends




                return {
                    loading,
                    templates,
                    searchQuery,
                    filterStatus,
                    filterCategory,
                    filterSystem,
                    showEditorModal,
                    showCreateDrawer,
                    editorContent,
                    isEditorEdit,
                    pagination,
                    sorting,  // ADD THIS
                    filteredTemplates,
                    paginatedTemplates,
                    handleSearch,
                    handleSortChange,  // ADD THIS
                    refreshTemplates,
                    openCreateDrawer,
                    openMjmlEditor,
                    handleStartBuilder,
                    editTemplate,
                    previewTemplate,
                    deleteTemplate,
                    handleEditorSaved,
                    formatDate,
                    timeAgo,
                    getCategoryIcon,
                    getGradient,
                    statsCards,           // ✅ NEW
                    calculateStats,       // ✅ NEW
                    formatNumberStats,    // ✅ NEW

                    openExportConfirm,
   
                };
            }
        };

// old working legacey way 

        // app.use(ElementPlus, {
        //     zIndex: 99999
        // });

        // app.component('EmailEditorPane', EmailEditorPane);

        //  const container = document.getElementById('ccspmailer-emailtemplates-vue-container');
        // if (container) {
        //     console.log('✅ Templates container found, mounting Vue app...');
        //     app.mount(container);
        //     console.log('✅ Vue app mounted successfully!');
        // } else {
        //     console.error('❌ CRITICAL: Templates Vue container not found!');
        // }


// old working legacey way 

// new spa way 

export default TemplatesApp;

// Legacy mode mounting
const legacyMount = document.getElementById(
    'ccspmailer-emailtemplates-vue-container'
);

if (legacyMount) {
    const app = createApp(TemplatesApp);

    app.use(ElementPlus, { zIndex: 99999 });
    app.component('EmailEditorPane', EmailEditorPane);
    app.mount(legacyMount);
}



// New spa way 



    