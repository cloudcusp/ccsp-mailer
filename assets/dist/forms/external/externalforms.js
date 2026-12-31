/**
 * ============================================================================
 *  CloudCusp Mailer — External Form Integrations (Vue 3 + Element Plus)
 * ============================================================================
 *
 *  Two-tab page:
 *    Tab 1 "Connect"      — grid of integration cards + stepped wizard.
 *    Tab 2 "Active Integrations" — robust, paginated table of every saved
 *                                  integration instance (activate/deactivate,
 *                                  edit, delete) with health, events, counts.
 *
 *  Every async button action shows an el-loading spinner so the user always
 *  sees that something is happening (connect / save / activate / deactivate /
 *  delete / edit / reload).
 *
 *  Backend contract (namespace ccspmailer/v1, all JSON):
 *    GET    integrations/picker                       picker (cards + forms)
 *    GET    integrations/<id>/forms/<fid>/fields      form fields
 *    GET    integrations/saved                        list saved instances
 *    POST   integrations/saved                        create instance
 *    GET    integrations/saved/<id>                   one instance
 *    PUT    integrations/saved/<id>                   update instance
 *    DELETE integrations/saved/<id>                   delete instance
 *    POST   integrations/saved/<id>/activate          activate
 *    POST   integrations/saved/<id>/deactivate        deactivate
 *    GET    lists / tags / task-assignees / task-labels
 *
 *  @author    CloudCusp
 *  @version   1.2.0
 */

import { createApp, ref, reactive, computed, onMounted, watch, nextTick } from 'vue';
import ElementPlus, { ElNotification, ElMessageBox, ElLoading } from 'element-plus';

/* ============================================================================
 *  Default subscriber fields (fallback when not localized).
 * ========================================================================== */
const DEFAULT_SUBSCRIBER_FIELDS = [
    { value: 'email',      label: 'Email',       type: 'email' },
    { value: 'first_name', label: 'First Name',  type: 'text' },
    { value: 'last_name',  label: 'Last Name',   type: 'text' },
    { value: 'phone',      label: 'Phone',       type: 'phone' },
    { value: 'notes',      label: 'Notes',       type: 'textarea' },
    { value: 'website',    label: 'Website',     type: 'url' },
    { value: 'company',    label: 'Company',     type: 'text' },
    { value: 'address',    label: 'Address',     type: 'text' },
    { value: 'city',       label: 'City',        type: 'text' },
    { value: 'state',      label: 'State',       type: 'text' },
    { value: 'zip',        label: 'ZIP',         type: 'text' },
    { value: 'country',    label: 'Country',     type: 'text' },
];

const cpisSettings = () => (window.cpisIntegrationSettings || {});
const restUrl     = () => (cpisSettings().restUrl || '/wp-json/ccspmailer/v1/');
const restNonce   = () => (cpisSettings().restNonce || '');
const subscriberFields = () => (cpisSettings().subscriberFields && cpisSettings().subscriberFields.length
    ? cpisSettings().subscriberFields
    : DEFAULT_SUBSCRIBER_FIELDS);


const cpisHasProAccess = (() => {
    const spa = typeof window !== 'undefined' ? window.CCSP_MAILER_SPA : null;
    return !!(spa && spa.freePro && spa.freePro.hasProAccess);
})();


/* ============================================================================
 *  REST helpers (fetch + nonce + JSON).
 * ========================================================================== */
const cpisRest = {
    async get(path) {
        const res = await fetch(restUrl() + path, {
            method: 'GET',
            headers: { 'X-WP-Nonce': restNonce(), 'Content-Type': 'application/json' },
            credentials: 'same-origin',
        });
        if (!res.ok) throw new Error('GET ' + path + ' → HTTP ' + res.status);
        return res.json();
    },
    async post(path, body) {
        const res = await fetch(restUrl() + path, {
            method: 'POST',
            headers: { 'X-WP-Nonce': restNonce(), 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(body || {}),
        });
        if (!res.ok) throw new Error('POST ' + path + ' → HTTP ' + res.status);
        return res.json();
    },
    async put(path, body) {
        const res = await fetch(restUrl() + path, {
            method: 'PUT',
            headers: { 'X-WP-Nonce': restNonce(), 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(body || {}),
        });
        if (!res.ok) throw new Error('PUT ' + path + ' → HTTP ' + res.status);
        return res.json();
    },
    async del(path) {
        const res = await fetch(restUrl() + path, {
            method: 'DELETE',
            headers: { 'X-WP-Nonce': restNonce(), 'Content-Type': 'application/json' },
            credentials: 'same-origin',
        });
        if (!res.ok) throw new Error('DELETE ' + path + ' → HTTP ' + res.status);
        return res.json();
    },
};

/* ============================================================================
 *  <IntegrationCard> — one external form integration (rich detail).
 * ========================================================================== */
const IntegrationCard = {
    name: 'IntegrationCard',
    template: `
        <div class="extform-card" :class="{ 'extform-card--ineligible': !integration.eligible, 'extform-card--active': integration.active }">
            <div class="extform-card-header" :style="headerStyle">
                <div class="extform-card-logo-wrap">
                    <img v-if="integration.logo_or_placeholder" :src="integration.logo_or_placeholder" :alt="integration.name" class="extform-card-logo" />
                    <i v-else class="fas fa-puzzle-piece extform-card-logo-fallback"></i>
                </div>
                <div class="extform-card-title-wrap">
                    <h3 class="extform-card-name">{{ integration.name }}</h3>
                    <div class="extform-card-meta">
                        <span class="extform-card-cat">{{ integration.category_label }}</span>
                        <span v-if="integration.plugin_version" class="extform-card-ver">v{{ integration.plugin_version }}</span>
                        <span v-if="integration.author" class="extform-card-author">by {{ integration.author }}</span>
                    </div>
                </div>
                <div class="extform-card-status-pill" :class="statusPillClass">
                    <i :class="statusPillIcon"></i>
                    <span>{{ statusPillLabel }}</span>
                </div>
            </div>

            <div class="extform-card-body">
                <p class="extform-card-desc">{{ integration.description }}</p>

                <div class="extform-card-badges">
                    <span class="extform-badge" :class="integration.installed ? 'extform-badge--ok' : 'extform-badge--no'">
                        <i :class="integration.installed ? 'fas fa-check-circle' : 'fas fa-times-circle'"></i>
                        {{ integration.installed ? 'Installed' : 'Not installed' }}
                    </span>
                    <span v-if="integration.installed" class="extform-badge" :class="integration.compatible ? 'extform-badge--ok' : 'extform-badge--warn'">
                        <i :class="integration.compatible ? 'fas fa-check-circle' : 'fas fa-exclamation-triangle'"></i>
                        {{ integration.compatible ? 'Compatible' : 'Incompatible' }}
                    </span>
                    <span v-if="integration.enabled" class="extform-badge extform-badge--info">
                        <i class="fas fa-toggle-on"></i> Enabled
                    </span>
                    <span v-if="integration.supports_form_discovery" class="extform-badge extform-badge--purple">
                        <i class="fas fa-list"></i> {{ integration.forms_count }} form{{ integration.forms_count === 1 ? '' : 's' }}
                    </span>
                    <span v-if="integration.events_count" class="extform-badge extform-badge--info">
                        <i class="fas fa-bolt"></i> {{ integration.events_count }} event{{ integration.events_count === 1 ? '' : 's' }}
                    </span>
                </div>

                <el-alert
                    v-if="!integration.eligible && integration.eligibility_reason"
                    :title="integration.eligibility_reason"
                    type="warning"
                    show-icon
                    :closable="false"
                    class="extform-card-reason">
                </el-alert>

                <div v-if="supportedEvents.length" class="extform-card-events">
                    <span class="extform-card-events-label"><i class="fas fa-bolt"></i> Events</span>
                    <div class="extform-card-events-chips">
                        <el-tag v-for="(ev, i) in supportedEvents" :key="i" size="small" effect="plain" type="info">{{ ev }}</el-tag>
                    </div>
                </div>

                <div v-if="integration.features && integration.features.length" class="extform-card-features">
                    <span class="extform-card-features-label"><i class="fas fa-star"></i> Features</span>
                    <div class="extform-card-features-chips">
                        <el-tag v-for="(feat, i) in integration.features" :key="i" size="small" effect="light" type="info">{{ feat }}</el-tag>
                    </div>
                </div>
            </div>

            <div class="extform-card-footer">
                <div class="extform-card-footer-links">
                    <a v-if="integration.documentation_url" :href="integration.documentation_url" target="_blank" rel="noopener" class="extform-card-docs">
                        <i class="fas fa-book"></i> Docs
                    </a>
                    <span v-if="integration.version" class="extform-card-adaptver">adapter v{{ integration.version }}</span>
                </div>
                <div class="extform-card-actions">
                    <el-button
                        type="primary"
                        :disabled="!integration.selectable"
                        :loading="connectingId === integration.id"
                        @click="$emit('connect', integration)">
                        <template v-if="connectingId !== integration.id"><i class="fas fa-link"></i> Connect</template>
                        <template v-else>Connecting…</template>
                    </el-button>
                </div>
            </div>
        </div>
    `,

    props: {
        integration:  { type: Object, required: true },
        connectingId: { type: [String, Number, null], default: null },
    },
    emits: ['connect'],

    setup(props) {
        const headerStyle = computed(() => ({
            background: `linear-gradient(135deg, ${props.integration.color || '#6c5ce7'}22 0%, transparent 100%)`,
            borderLeft: `3px solid ${props.integration.color || '#6c5ce7'}`,
        }));
        const statusPillClass = computed(() => {
            if (props.integration.active)    return 'extform-pill--ok';
            if (props.integration.eligible)  return 'extform-pill--ready';
            return 'extform-pill--no';
        });
        const statusPillIcon = computed(() => {
            if (props.integration.active)    return 'fas fa-circle-check';
            if (props.integration.eligible)  return 'fas fa-circle-dot';
            return 'fas fa-circle-xmark';
        });
        const statusPillLabel = computed(() => {
            if (props.integration.active)    return 'Active';
            if (props.integration.eligible)  return 'Ready';
            if (!props.integration.installed) return 'Missing';
            return 'Ineligible';
        });
        const supportedEvents = computed(() => {
            const ev = props.integration.supported_events;
            return Array.isArray(ev) ? ev.slice(0, 6) : [];
        });
        return { headerStyle, statusPillClass, statusPillIcon, statusPillLabel, supportedEvents };
    },
};

/* ============================================================================
 *  <IntegrationConfigDialog> — stepped wizard: form → map → name & save.
 * ========================================================================== */
const IntegrationConfigDialog = {
    name: 'IntegrationConfigDialog',
    template: `
        <el-dialog
            v-model="visibleRef"
            :title="dialogTitle"
            width="820px"
            top="6vh"
            :close-on-click-modal="false"
            :close-on-press-escape="!saving"
            class="extform-config-dialog"
            @open="onOpen">

            <div class="extform-config-intro">
                <img v-if="integration && integration.logo_or_placeholder" :src="integration.logo_or_placeholder" class="extform-config-intro-logo" />
                <div class="extform-config-intro-text">
                    <h3 v-if="integration">{{ integration.name }}</h3>
                    <p v-if="integration">{{ integration.description }}</p>
                    <span v-if="isEdit" class="extform-config-edit-badge"><i class="fas fa-pen"></i> Editing existing integration</span>
                </div>
            </div>

            <el-steps :active="activeStep" finish-status="success" align-center class="extform-config-steps">
                <el-step title="Select Form"><i class="fas fa-list"></i></el-step>
                <el-step title="Map Fields"><i class="fas fa-random"></i></el-step>
                <el-step title="Name &amp; Save"><i class="fas fa-save"></i></el-step>
            </el-steps>

            <!-- STEP 1: select a form -->
            <div v-show="activeStep === 0" class="extform-config-step">
                <div v-if="loadingForms" class="extform-config-loading">
                    <i class="fas fa-spinner"></i> Discovering forms…
                </div>
                <template v-else>
                    <p class="extform-config-step-hint">Choose which {{ integration && integration.name }} form should feed subscribers into CloudCusp Mailer.</p>
                    <el-select v-model="selectedFormId" placeholder="Select a form" filterable class="extform-config-form-select">
                        <el-option
                            v-for="f in availableForms"
                            :key="f.id"
                            :label="formLabel(f)"
                            :value="f.id">
                            <span class="extform-form-option-title">{{ f.title }}</span>
                            <span class="extform-form-option-count">{{ f.fields_count }} field{{ f.fields_count === 1 ? '' : 's' }}</span>
                        </el-option>
                    </el-select>
                    <div v-if="availableForms.length === 0" class="extform-config-empty">
                        <i class="fas fa-inbox"></i>
                        <p>No forms found in {{ integration && integration.name }}. Create a form there first.</p>
                    </div>
                </template>
            </div>

            <!-- STEP 2: map fields -->
            <div v-show="activeStep === 1" class="extform-config-step">
                <div class="extform-config-step-toolbar">
                    <p class="extform-config-step-hint">Map each form field to a CloudCusp subscriber field. Email is required.</p>
                    <el-button size="small" @click="autoMap" :disabled="loadingFields || formFields.length === 0">
                        <i class="fas fa-magic"></i> Auto-map
                    </el-button>
                </div>
                <div v-if="loadingFields" class="extform-config-loading">
                    <i class="fas fa-spinner"></i> Loading form fields…
                </div>
                <table v-else-if="formFields.length > 0" class="extform-map-table">
                    <thead>
                        <tr>
                            <th>Form Field</th>
                            <th>Type</th>
                            <th>Required</th>
                            <th>→</th>
                            <th>CloudCusp Field</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="f in formFields" :key="f.id">
                            <td class="extform-map-src">{{ f.label || f.id }}</td>
                            <td><el-tag size="small" effect="plain">{{ f.type }}</el-tag></td>
                            <td><i v-if="f.required" class="fas fa-asterisk extform-req"></i></td>
                            <td class="extform-map-arrow"><i class="fas fa-arrow-right"></i></td>
                            <td>
                                <el-select v-model="mapping[f.id]" placeholder="— skip —" clearable size="small" class="extform-map-select">
                                    <el-option v-for="s in subscriberFields" :key="s.value" :label="s.label" :value="s.value"></el-option>
                                </el-select>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div v-else class="extform-config-empty">
                    <i class="fas fa-inbox"></i>
                    <p>This form has no mappable fields.</p>
                </div>
            </div>

            <!-- STEP 3: name & save -->
            <div v-show="activeStep === 2" class="extform-config-step">
                <el-form label-position="top" class="extform-config-form">
                    <el-form-item label="Integration name">
                        <el-input v-model="integrationName" placeholder="e.g. 'Newsletter signup' (helps you recognize it later)">
                            <template #prefix><i class="fas fa-tag"></i></template>
                        </el-input>
                    </el-form-item>

                    <el-form-item label="Description (optional)">
                        <el-input v-model="integrationDescription" type="textarea" :rows="2" placeholder="What does this integration do? Who is it for?"></el-input>
                    </el-form-item>

                    <el-row :gutter="16">
                        <el-col :xs="24" :sm="12">
                            <el-form-item label="Default lists">
                                <el-select v-model="selectedLists" multiple filterable placeholder="Subscribers go into these lists" class="extform-config-multi">
                                    <el-option v-for="l in listOptions" :key="l.id" :label="l.name" :value="l.id">
                                        <span class="extform-opt-name">{{ l.name }}</span>
                                        <span class="extform-opt-meta">{{ l.subscriber_count }} subs</span>
                                    </el-option>
                                </el-select>
                            </el-form-item>
                        </el-col>
                        <el-col :xs="24" :sm="12">
                            <el-form-item label="Default tags">
                                <el-select v-model="selectedTags" multiple filterable placeholder="Tag subscribers imported here" class="extform-config-multi">
                                    <el-option v-for="t in tagOptions" :key="t.id" :label="t.name" :value="t.id"></el-option>
                                </el-select>
                            </el-form-item>
                        </el-col>
                    </el-row>

                    <div v-if="optionsEmpty" class="extform-options-warn">
                        <i class="fas fa-info-circle"></i>
                        <span>No lists or tags found yet — create some in the Lists / Tags pages first. You can still save; just come back later to attach them.</span>
                    </div>

                    <!-- TASK ON SUBMISSION -->
                    <div class="extform-task-block">
                        <div class="extform-task-toggle-row">
                            <el-checkbox v-model="taskEnabled" :disabled="!hasProAccess">
                                <i class="fas fa-tasks"></i>
                                <strong>Add a task on every form submission</strong>
                            </el-checkbox>

                            <el-tag
                                v-if="!hasProAccess"
                                type="warning"
                                effect="dark"
                                size="small">
                                <i class="fas fa-crown"></i> Pro
                            </el-tag>

                            <span class="extform-task-hint">
                                {{ hasProAccess
                                    ? 'A follow-up task is auto-created in the tasks module for each new subscriber.'
                                    : 'Task creation is a Pro feature. Activate a Pro license to enable it.' }}
                            </span>
                        </div>

                        <transition name="extform-slide">
                                    <div v-if="taskEnabled && hasProAccess" class="extform-task-fields">                                <el-row :gutter="16">
                                    <el-col :xs="24" :sm="12">
                                        <el-form-item label="Task name">
                                            <el-input v-model="taskTitle" placeholder="e.g. 'Follow up with new lead'">
                                                <template #prefix><i class="fas fa-heading"></i></template>
                                            </el-input>
                                        </el-form-item>
                                    </el-col>
                                    <el-col :xs="24" :sm="12">
                                        <el-form-item label="Priority">
                                            <el-select v-model="taskPriority" class="extform-config-multi">
                                                <el-option label="Low" value="low"></el-option>
                                                <el-option label="Normal" value="normal"></el-option>
                                                <el-option label="High" value="high"></el-option>
                                                <el-option label="Urgent" value="urgent"></el-option>
                                            </el-select>
                                        </el-form-item>
                                    </el-col>
                                </el-row>
                                <el-form-item label="Description">
                                    <el-input v-model="taskDescription" type="textarea" :rows="2" placeholder="Short note for the assignee (subscriber details are appended automatically)"></el-input>
                                </el-form-item>
                                <el-row :gutter="16">
                                    <el-col :xs="24" :sm="12">
                                        <el-form-item label="Assignee">
                                            <el-select v-model="taskAssignee" filterable clearable placeholder="Who handles this task" class="extform-config-multi">
                                                <el-option v-for="a in assigneeOptions" :key="a.id" :label="a.name" :value="a.id">
                                                    <span class="extform-opt-name">{{ a.name }}</span>
                                                    <span class="extform-opt-meta">{{ a.email }}</span>
                                                </el-option>
                                            </el-select>
                                        </el-form-item>
                                    </el-col>
                                    <el-col :xs="24" :sm="12">
                                        <el-form-item label="Label">
                                            <el-select v-model="taskLabel" filterable clearable placeholder="Tag the task with a label" class="extform-config-multi">
                                                <el-option v-for="l in labelOptions" :key="l.id" :label="l.name" :value="l.id"></el-option>
                                            </el-select>
                                        </el-form-item>
                                    </el-col>
                                </el-row>
                            </div>
                        </transition>
                    </div>

                    <el-form-item>
                        <el-checkbox v-model="enabled">Enable this integration now</el-checkbox>
                    </el-form-item>
                </el-form>
            </div>

            <template #footer>
                <div class="extform-config-footer">
                    <el-button @click="visibleRef = false" :disabled="saving">
                        <i class="fas fa-times"></i> Cancel
                    </el-button>
                    <el-button v-if="activeStep > 0" @click="prevStep" :disabled="saving">
                        <i class="fas fa-arrow-left"></i> Back
                    </el-button>
                    <el-button v-if="activeStep < 2" type="primary" @click="nextStep" :loading="stepping || loadingFields" :disabled="!canAdvance || stepping">
                        Next <i v-if="!(stepping || loadingFields)" class="fas fa-arrow-right"></i>
                    </el-button>
                    <el-button v-else type="primary" @click="save" :loading="saving">
                        <i class="fas fa-save"></i> {{ isEdit ? 'Update integration' : 'Save integration' }}
                    </el-button>
                </div>
            </template>
        </el-dialog>
    `,

    props: {
        visible:    { type: Boolean, default: false },
        integration:{ type: Object,  default: null },
        editRecord: { type: Object,  default: null },
    },

    emits: ['update:visible', 'saved'],

    setup(props, { emit }) {
        const visibleRef        = ref(props.visible);
        const activeStep        = ref(0);
        const selectedFormId    = ref(null);
        const loadingFields     = ref(false);
        const formFields        = ref([]);
        const mapping           = reactive({});
        const integrationName   = ref('');
        const integrationDescription = ref('');
        const selectedLists     = ref([]);
        const selectedTags      = ref([]);
        const enabled           = ref(true);
        const saving            = ref(false);
        const loadingForms      = ref(false);
        const stepping            = ref(false);
        const subscriberFieldsRef = ref([]);

        const listOptions       = ref([]);
        const tagOptions        = ref([]);
        const assigneeOptions   = ref([]);
        const labelOptions      = ref([]);
        const optionsLoaded     = ref(false);

        const taskEnabled       = ref(false);
        const taskTitle         = ref('');
        const taskDescription   = ref('');
        const taskAssignee      = ref(null);
        const taskLabel         = ref(null);
        const taskPriority      = ref('normal');

        watch(() => props.visible,    (v) => { visibleRef.value = v; });
        watch(visibleRef,             (v) => emit('update:visible', v));
        watch(() => props.integration,() => resetWizard());
        watch(() => props.editRecord, () => { /* applied in onOpen */ });

        const isEdit = computed(() => !!(props.editRecord && props.editRecord.id));

        const dialogTitle = computed(() => {
            if (isEdit.value && props.editRecord) return 'Edit — ' + props.editRecord.name;
            return props.integration ? 'Connect ' + props.integration.name : 'Connect integration';
        });

        const availableForms = computed(() => (props.integration && Array.isArray(props.integration.forms)
            ? props.integration.forms
            : []));

        const emailMapped = computed(() => Object.values(mapping).includes('email'));
        const canAdvance = computed(() => {
            if (activeStep.value === 0) return selectedFormId.value !== null;
            if (activeStep.value === 1) return emailMapped.value;
            return true;
        });

        const optionsEmpty = computed(() => optionsLoaded.value && listOptions.value.length === 0 && tagOptions.value.length === 0);

        // Mapping targets: prefer the real subscriber-table columns fetched
        // from GET /subscriber-fields (introspected server-side); fall back to
        // the host-localized list, then the hardcoded defaults.
        const subscriberFields = computed(() =>
            subscriberFieldsRef.value.length
                ? subscriberFieldsRef.value
                : (cpisSettings().subscriberFields && cpisSettings().subscriberFields.length
                    ? cpisSettings().subscriberFields
                    : DEFAULT_SUBSCRIBER_FIELDS)
        );

        function resetWizard() {
            activeStep.value = 0;
            selectedFormId.value = null;
            formFields.value = [];
            loadingFields.value = false;
            Object.keys(mapping).forEach((k) => delete mapping[k]);
            integrationName.value = '';
            integrationDescription.value = '';
            selectedLists.value = [];
            selectedTags.value = [];
            enabled.value = true;
            saving.value = false;
            taskEnabled.value = false;
            taskTitle.value = '';
            taskDescription.value = '';
            taskAssignee.value = null;
            taskLabel.value = null;
            taskPriority.value = 'normal';
        }

        async function onOpen() {
            resetWizard();
            await loadOptions();
            await loadSubscriberFields();
            if (isEdit.value && props.editRecord) {
                const r = props.editRecord;
                integrationName.value = r.name || '';
                integrationDescription.value = r.description || '';
                selectedLists.value = Array.isArray(r.default_lists) ? [...r.default_lists] : [];
                selectedTags.value  = Array.isArray(r.default_tags)  ? [...r.default_tags]  : [];
                enabled.value = r.enabled !== false;
                taskEnabled.value = !!r.task_enabled;
                const tc = r.task_config || {};
                taskTitle.value = tc.title || '';
                taskDescription.value = tc.description || '';
                taskAssignee.value = tc.assignee_id || null;
                taskLabel.value = tc.label_id || null;
                taskPriority.value = tc.priority || 'normal';
                if (r.source_form_id !== null && r.source_form_id !== undefined && r.source_form_id !== '') {
                    selectedFormId.value = r.source_form_id;
                    await loadFormFields(true);
                    if (r.field_mappings && typeof r.field_mappings === 'object') {
                        Object.keys(r.field_mappings).forEach((src) => {
                            mapping[src] = r.field_mappings[src];
                        });
                    }
                }
            }
        }

        async function loadOptions() {
            if (optionsLoaded.value) return;
            try {
                const [lists, tags, assignees, labels] = await Promise.all([
                    cpisRest.get('lists'),
                    cpisRest.get('tags'),
                    cpisRest.get('task-assignees'),
                    cpisRest.get('task-labels'),
                ]);
                listOptions.value     = Array.isArray(lists) ? lists : [];
                tagOptions.value      = Array.isArray(tags) ? tags : [];
                assigneeOptions.value = Array.isArray(assignees) ? assignees : [];
                labelOptions.value    = Array.isArray(labels) ? labels : [];
            } catch (e) {
                ElNotification({ title: 'Could not load options', message: String(e.message || e), type: 'warning', duration: 4000, position: 'bottom-right' });
            } finally {
                optionsLoaded.value = true;
            }
        }

        async function loadSubscriberFields() {
            // Cache per dialog session — only fetch once.
            if (subscriberFieldsRef.value.length) return;
            try {
                const fields = await cpisRest.get('subscriber-fields');
                if (Array.isArray(fields) && fields.length) {
                    subscriberFieldsRef.value = fields;
                }
            } catch (e) {
                // Silent fallback to localized / default fields.
            }
        }

        function formLabel(f) {
            const count = f.fields_count + ' field' + (f.fields_count === 1 ? '' : 's');
            return f.title + ' — ' + count;
        }

        async function nextStep() {
            if (stepping.value) return;
            stepping.value = true;
            try {
                if (activeStep.value === 0 && selectedFormId.value !== null) {
                    await loadFormFields();
                }
                if (activeStep.value < 2 && canAdvance.value) activeStep.value++;
            } finally {
                stepping.value = false;
            }
        }
        function prevStep() { if (activeStep.value > 0) activeStep.value--; }

        async function loadFormFields(silent) {
            if (!props.integration) return;
            loadingFields.value = true;
            formFields.value = [];
            Object.keys(mapping).forEach((k) => delete mapping[k]);
            try {
                const fields = await cpisRest.get(
                    'integrations/' + encodeURIComponent(props.integration.id) +
                    '/forms/' + encodeURIComponent(selectedFormId.value) + '/fields'
                );
                formFields.value = Array.isArray(fields) ? fields : [];
                formFields.value.forEach((f) => { if (!(f.id in mapping)) mapping[f.id] = ''; });
                if (!silent) autoMap();
            } catch (e) {
                ElNotification({ title: 'Could not load fields', message: String(e.message || e), type: 'error', duration: 4000, position: 'bottom-right' });
            } finally {
                loadingFields.value = false;
            }
        }

        function autoMap() {
            const byType = {};
            subscriberFields.value.forEach((s) => { byType[s.type] = s.value; });
            formFields.value.forEach((f) => {
                if (byType[f.type]) { mapping[f.id] = byType[f.type]; return; }
                const label = (f.label || '').toLowerCase();
                if (label.includes('email') && byType.email)         { mapping[f.id] = 'email'; return; }
                if (label.includes('first') && byType.first_name)    { mapping[f.id] = 'first_name'; return; }
                if (label.includes('last') && byType.last_name)      { mapping[f.id] = 'last_name'; return; }
                if ((label.includes('phone') || label.includes('tel')) && byType.phone) { mapping[f.id] = 'phone'; return; }
                if ((label.includes('url') || label.includes('website')) && byType.website) { mapping[f.id] = 'website'; return; }
                if ((label.includes('message') || label.includes('comment')) && byType.notes) { mapping[f.id] = 'notes'; return; }
                mapping[f.id] = '';
            });
        }

        function selectedFormTitle() {
            const f = availableForms.value.find((x) => String(x.id) === String(selectedFormId.value));
            return f ? f.title : '';
        }

        async function save() {
            if (!props.integration) return;
            if (!emailMapped.value) {
                ElNotification({ title: 'Email required', message: 'Map at least one form field to the CloudCusp Email field.', type: 'warning', duration: 4000, position: 'bottom-right' });
                activeStep.value = 1;
                return;
            }
            saving.value = true;
            const payload = {
                integration_key:       props.integration.id,
                name:                  integrationName.value || (props.integration.name + ' — form ' + selectedFormId.value),
                description:           integrationDescription.value || null,
                type:                  props.integration.category || 'forms',
                source_plugin:         props.integration.name,
                source_object_type:    'form',
                source_form_id:        selectedFormId.value,
                source_form_title:     selectedFormTitle(),
                source_plugin_version: props.integration.plugin_version || null,
                event_types:           ['form_submission'],
                field_mappings:        Object.assign({}, mapping),
                default_lists:         selectedLists.value,
                default_tags:          selectedTags.value,
                task_enabled:          !!taskEnabled.value,
                task_config: taskEnabled.value ? {
                    title:        taskTitle.value || '',
                    description:  taskDescription.value || '',
                    assignee_id:  taskAssignee.value || null,
                    label_id:     taskLabel.value || null,
                    priority:     taskPriority.value || 'normal',
                } : {},
                settings: { create_contact_on_submit: true, update_contact_on_submit: true, require_email: true },
                enabled: !!enabled.value,
            };
            try {
                if (isEdit.value && props.editRecord && props.editRecord.id) {
                    await cpisRest.put('integrations/saved/' + encodeURIComponent(props.editRecord.id), payload);
                } else {
                    await cpisRest.post('integrations/saved', payload);
                }
                ElNotification({
                    title: isEdit.value ? 'Integration updated' : 'Integration saved',
                    message: (props.integration.name) + ' is ' + (enabled.value ? 'enabled' : 'saved (disabled)') + '.',
                    type: 'success', duration: 3000, position: 'bottom-right',
                });
                emit('saved', props.integration.id);
                visibleRef.value = false;
            } catch (e) {
                ElNotification({ title: 'Save failed', message: String(e.message || e), type: 'error', duration: 5000, position: 'bottom-right' });
            } finally {
                saving.value = false;
            }
        }

        return {
            visibleRef, activeStep, selectedFormId, loadingForms, loadingFields, stepping,
            formFields, mapping, integrationName, integrationDescription, selectedLists, selectedTags,
            enabled, saving, listOptions, tagOptions, assigneeOptions, labelOptions,
            taskEnabled, taskTitle, taskDescription, taskAssignee, taskLabel, taskPriority,
            dialogTitle, availableForms, emailMapped, canAdvance, isEdit, optionsEmpty,
            subscriberFields,
            onOpen, formLabel, nextStep, prevStep, autoMap, save,

            hasProAccess: cpisHasProAccess,
        };
    },
};

/* ============================================================================
 *  <ActiveIntegrationsTab> — robust, paginated table of saved instances.
 * ========================================================================== */
const ActiveIntegrationsTab = {
    name: 'ActiveIntegrationsTab',
    template: `
        <div class="extform-active-wrap">
            <div class="extform-active-summary">
                <span class="extform-summary-chip extform-summary--ready"><i class="fas fa-circle-check"></i> {{ activeCount }} active</span>
                <span class="extform-summary-chip extform-summary--missing"><i class="fas fa-pause-circle"></i> {{ inactiveCount }} inactive</span>
                <span class="extform-summary-chip"><i class="fas fa-database"></i> {{ rows.length }} total</span>
                <span class="extform-summary-chip"><i class="fas fa-heart"></i> {{ healthyCount }} healthy</span>
                <span v-if="errorCount" class="extform-summary-chip extform-summary--missing"><i class="fas fa-triangle-exclamation"></i> {{ errorCount }} error</span>
            </div>

            <div class="extform-toolbar extform-toolbar--table">
                <div class="extform-toolbar-search">
                    <i class="fas fa-search"></i>
                    <el-input v-model="search" placeholder="Search by name, plugin, form or key…" clearable class="extform-search-input" />
                </div>
                <div class="extform-toolbar-filters">
                    <el-radio-group v-model="statusFilter" size="default">
                        <el-radio-button label="all">All</el-radio-button>
                        <el-radio-button label="active">Active</el-radio-button>
                        <el-radio-button label="inactive">Inactive</el-radio-button>
                    </el-radio-group>
                </div>
                <div class="extform-toolbar-summary">
                    <el-tooltip content="Reload" placement="top">
                        <el-button circle @click="$emit('reload')" :loading="loading">
                            <i class="fas fa-sync-alt"></i>
                        </el-button>
                    </el-tooltip>
                </div>
            </div>

            <div class="extform-table-scroll">
                <el-table
                    :data="pagedRows"
                    v-loading="loading"
                    empty-text="No active integrations yet. Use the Connect tab to wire up a form plugin."
                    class="extform-active-table"
                    stripe
                    row-key="id"
                    style="width: 100%">

                    <el-table-column label="Integration" min-width="220" fixed>
                        <template #default="{ row }">
                            <div class="extform-cell-name">
                                <i class="fas fa-plug"></i>
                                <div>
                                    <div class="extform-cell-title">{{ row.name }}</div>
                                    <div class="extform-cell-sub">{{ row.source_plugin || row.integration_key }}<span v-if="row.source_plugin_version"> v{{ row.source_plugin_version }}</span></div>
                                </div>
                            </div>
                        </template>
                    </el-table-column>

                    <el-table-column label="Type" width="120">
                        <template #default="{ row }">
                            <div class="extform-cell-typestack">
                                <el-tag size="small" effect="light" :type="typeTagType(row.type)">{{ row.type }}</el-tag>
                                <span v-if="row.source_object_type" class="extform-cell-objtype">{{ row.source_object_type }}</span>
                            </div>
                        </template>
                    </el-table-column>

                    <el-table-column label="Form / Object" min-width="170">
                        <template #default="{ row }">
                            <div class="extform-cell-form">
                                <i class="fas fa-file-alt"></i>
                                <span>{{ row.source_form_title || ('#' + row.source_form_id) }}</span>
                            </div>
                        </template>
                    </el-table-column>

                    <el-table-column label="Events" min-width="130">
                        <template #default="{ row }">
                            <span v-if="row.event_types && row.event_types.length" class="extform-chip-row">
                                <el-tag v-for="(ev, i) in row.event_types" :key="'e'+i" size="small" effect="plain" type="info" class="extform-mini-tag">{{ ev }}</el-tag>
                            </span>
                            <span v-else class="extform-cell-muted">—</span>
                        </template>
                    </el-table-column>

                    <el-table-column label="Lists" min-width="150">
                        <template #default="{ row }">
                            <span v-if="namesFor(row.default_lists, listMap).length" class="extform-chip-row">
                                <el-tag v-for="(n, i) in namesFor(row.default_lists, listMap)" :key="'l'+i" size="small" type="success" effect="plain" class="extform-mini-tag">{{ n }}</el-tag>
                            </span>
                            <span v-else class="extform-cell-muted">—</span>
                        </template>
                    </el-table-column>

                    <el-table-column label="Tags" min-width="150">
                        <template #default="{ row }">
                            <span v-if="namesFor(row.default_tags, tagMap).length" class="extform-chip-row">
                                <el-tag v-for="(n, i) in namesFor(row.default_tags, tagMap)" :key="'t'+i" size="small" type="warning" effect="plain" class="extform-mini-tag">{{ n }}</el-tag>
                            </span>
                            <span v-else class="extform-cell-muted">—</span>
                        </template>
                    </el-table-column>

                    <el-table-column label="Task" width="80" align="center">
                        <template #default="{ row }">
                            <el-tooltip v-if="row.task_enabled" :content="taskTooltip(row)" placement="top">
                                <i class="fas fa-tasks extform-task-on"></i>
                            </el-tooltip>
                            <span v-else class="extform-cell-muted">—</span>
                        </template>
                    </el-table-column>

                    <el-table-column label="Health" width="100" align="center">
                        <template #default="{ row }">
                            <span class="extform-health-badge" :class="'extform-health--' + (row.health_status || 'unknown')">
                                <i :class="healthIcon(row.health_status)"></i> {{ row.health_status || 'unknown' }}
                            </span>
                        </template>
                    </el-table-column>

                    <el-table-column label="Activity" min-width="150">
                        <template #default="{ row }">
                            <div class="extform-cell-activity">
                                <div class="extform-cell-counts">
                                    <span class="extform-count-ok"><i class="fas fa-check"></i> {{ row.processed_events_count || 0 }}</span>
                                    <span class="extform-count-fail"><i class="fas fa-exclamation-circle"></i> {{ row.failed_events_count || 0 }}</span>
                                </div>
                                <span class="extform-cell-muted">{{ formatDate(row.last_success_at || row.last_event_at) }}</span>
                            </div>
                        </template>
                    </el-table-column>

                    <el-table-column label="Status" width="120" align="center">
                        <template #default="{ row }">
                            <el-switch
                                :model-value="!!row.enabled"
                                :loading="togglingId === row.id"
                                active-text="On"
                                inactive-text="Off"
                                inline-prompt
                                @change="(val) => $emit('toggle', row, val)" />
                        </template>
                    </el-table-column>

                    <el-table-column label="Created" width="130">
                        <template #default="{ row }">
                            <span class="extform-cell-muted">{{ formatDate(row.created_at) }}</span>
                        </template>
                    </el-table-column>

                    <el-table-column label="Actions" width="140" fixed="right" align="center">
                        <template #default="{ row }">
                            <el-tooltip content="Edit" placement="top">
                                <el-button size="small" circle :loading="editingId === row.id" @click="$emit('edit', row)">
                                    <i v-if="editingId !== row.id" class="fas fa-pen"></i>
                                </el-button>
                            </el-tooltip>
                            <el-tooltip content="Delete" placement="top">
                                <el-button size="small" circle type="danger" :loading="deletingId === row.id" @click="$emit('delete', row)">
                                    <i v-if="deletingId !== row.id" class="fas fa-trash"></i>
                                </el-button>
                            </el-tooltip>
                        </template>
                    </el-table-column>
                </el-table>
            </div>

            <div class="extform-pagination-wrap">
                <el-pagination
                    v-model:current-page="currentPage"
                    v-model:page-size="pageSize"
                    :total="filtered.length"
                    :page-sizes="[10, 20, 50, 100]"
                    layout="total, sizes, prev, pager, next, jumper"
                    background
                    :small="isSmall" />
            </div>
        </div>
    `,

    props: {
        rows:        { type: Array, default: () => [] },
        loading:     { type: Boolean, default: false },
        listMap:     { type: Object, default: () => ({}) },
        tagMap:      { type: Object, default: () => ({}) },
        togglingId:  { type: [Number, null], default: null },
        deletingId:  { type: [Number, null], default: null },
        editingId:   { type: [Number, null], default: null },
        isSmall:     { type: Boolean, default: false },
    },

    emits: ['reload', 'toggle', 'edit', 'delete'],

    setup(props) {
        const search       = ref('');
        const statusFilter = ref('all');
        const currentPage  = ref(1);
        const pageSize     = ref(10);

        const filtered = computed(() => {
            let list = props.rows;
            if (statusFilter.value !== 'all') {
                const want = statusFilter.value === 'active';
                list = list.filter((r) => (!!r.enabled) === want);
            }
            const q = search.value.trim().toLowerCase();
            if (q) {
                list = list.filter((r) => {
                    const hay = [r.name, r.source_plugin, r.source_form_title, r.integration_key, r.type, r.source_object_type || ''].join(' ').toLowerCase();
                    return hay.includes(q);
                });
            }
            return list;
        });

        const pagedRows = computed(() => {
            const start = (currentPage.value - 1) * pageSize.value;
            return filtered.value.slice(start, start + pageSize.value);
        });

        const activeCount   = computed(() => props.rows.filter((r) => !!r.enabled).length);
        const inactiveCount = computed(() => props.rows.filter((r) => !r.enabled).length);
        const healthyCount  = computed(() => props.rows.filter((r) => (r.health_status || 'unknown') === 'healthy').length);
        const errorCount    = computed(() => props.rows.filter((r) => r.health_status === 'error').length);

        // Reset to first page whenever the filter result set changes.
        watch([search, statusFilter, () => props.rows], () => { currentPage.value = 1; });

        function namesFor(ids, map) {
            if (!Array.isArray(ids) || !ids.length) return [];
            return ids.map((id) => (map[id] ? map[id].name : '#' + id)).slice(0, 3);
        }
        function typeTagType(t) {
            if (t === 'forms')     return 'success';
            if (t === 'ecommerce') return 'warning';
            if (t === 'crm')       return 'info';
            return 'primary';
        }
        function healthIcon(h) {
            h = h || 'unknown';
            if (h === 'healthy')  return 'fas fa-circle-check';
            if (h === 'warning')  return 'fas fa-circle-exclamation';
            if (h === 'error')    return 'fas fa-circle-xmark';
            return 'fas fa-circle-question';
        }
        function taskTooltip(row) {
            const tc = row.task_config || {};
            const parts = [];
            if (tc.title) parts.push(tc.title);
            if (tc.priority) parts.push('priority: ' + tc.priority);
            return parts.length ? 'Task: ' + parts.join(' · ') : 'Task created on each submission';
        }
        function formatDate(s) {
            if (!s) return '—';
            const d = new Date(s.replace(' ', 'T'));
            if (isNaN(d.getTime())) return s;
            return d.toLocaleDateString();
        }

        return {
            search, statusFilter, currentPage, pageSize, filtered, pagedRows,
            activeCount, inactiveCount, healthyCount, errorCount,
            namesFor, typeTagType, healthIcon, taskTooltip, formatDate,
        };
    },
};

/* ============================================================================
 *  <ExternalFormsApp> — the page (two tabs).
 * ========================================================================== */
const ExternalFormsApp = {
    name: 'ExternalFormsApp',
    template: `
        <div class="extform-manager-wrapper">

            <!-- HEADER -->
            <div class="extform-stats-header">
                <div class="extform-stats-header-left">
                    <h1 class="extform-page-title">
                        <i class="fas fa-plug"></i>
                        External Form Integrations
                    </h1>
                    <p class="extform-page-subtitle">Connect third-party form plugins, map their fields, and import submissions as subscribers.</p>
                </div>
                <div class="extform-stats-header-right">
                    <el-tooltip content="Reload everything" placement="top">
                        <el-button circle @click="reloadAll" :loading="loading">
                            <i class="fas fa-sync-alt"></i>
                        </el-button>
                    </el-tooltip>
                </div>
            </div>

            <!-- TABS -->
            <el-tabs v-model="activeTab" class="extform-tabs" type="border-card">

                <!-- TAB 1: CONNECT -->
                <el-tab-pane name="connect">
                    <template #label>
                        <span class="extform-tab-label"><i class="fas fa-plus-circle"></i> Connect</span>
                    </template>

                    <el-card class="extform-how-to-card">
                        <template #header>
                            <div class="extform-how-to-header">
                                <i class="fas fa-question-circle"></i>
                                <span>How to connect an external form</span>
                            </div>
                        </template>
                        <el-alert
                            title="Native forms are still available"
                            type="info"
                            show-icon
                            :closable="false"
                            class="extform-how-tip"
                            message="This page is for connecting third-party form plugins (WPForms, Fluent Forms, Gravity Forms, Contact Form 7). For the built-in CloudCusp subscription forms, use the Subscription Forms tab.">
                        </el-alert>
                        <el-row :gutter="20" class="extform-how-to-steps">
                            <el-col :xs="24" :sm="12" :md="6">
                                <div class="extform-how-step">
                                    <div class="extform-step-num">1</div>
                                    <div class="extform-step-body">
                                        <h4>Pick a plugin</h4>
                                        <p>Choose an installed, eligible form plugin below and click <strong>Connect</strong>.</p>
                                    </div>
                                </div>
                            </el-col>
                            <el-col :xs="24" :sm="12" :md="6">
                                <div class="extform-how-step">
                                    <div class="extform-step-num">2</div>
                                    <div class="extform-step-body">
                                        <h4>Select a form</h4>
                                        <p>Pick which of the plugin's forms should feed subscribers into CloudCusp.</p>
                                    </div>
                                </div>
                            </el-col>
                            <el-col :xs="24" :sm="12" :md="6">
                                <div class="extform-how-step">
                                    <div class="extform-step-num">3</div>
                                    <div class="extform-step-body">
                                        <h4>Map the fields</h4>
                                        <p>Match each form field to a subscriber field. <strong>Email is required.</strong></p>
                                    </div>
                                </div>
                            </el-col>
                            <el-col :xs="24" :sm="12" :md="6">
                                <div class="extform-how-step">
                                    <div class="extform-step-num">4</div>
                                    <div class="extform-step-body">
                                        <h4>Name &amp; save</h4>
                                        <p>Give it a name, pick lists/tags, optionally add a task, and enable it.</p>
                                    </div>
                                </div>
                            </el-col>
                        </el-row>
                    </el-card>

                    <div class="extform-toolbar">
                        <div class="extform-toolbar-search">
                            <i class="fas fa-search"></i>
                            <el-input v-model="searchQuery" placeholder="Search integrations…" clearable class="extform-search-input" />
                        </div>
                        <div class="extform-toolbar-filters">
                            <el-radio-group v-model="activeCategory" size="default">
                                <el-radio-button label="all">All <span class="extform-filter-count">{{ allIntegrations.length }}</span></el-radio-button>
                                <el-radio-button v-for="c in categories" :key="c.slug" :label="c.slug">
                                    {{ c.label }} <span class="extform-filter-count">{{ c.count }}</span>
                                </el-radio-button>
                            </el-radio-group>
                        </div>
                        <div class="extform-toolbar-summary">
                            <span class="extform-summary-chip extform-summary--ready"><i class="fas fa-circle-check"></i> {{ readyCount }} ready</span>
                            <span class="extform-summary-chip extform-summary--missing"><i class="fas fa-circle-xmark"></i> {{ missingCount }} missing</span>
                        </div>
                    </div>

                    <div v-if="loading" class="extform-loading-container">
                        <div class="extform-spinner"><i class="fas fa-spinner"></i></div>
                        <p>Loading external form integrations…</p>
                    </div>

                    <div v-else-if="filteredIntegrations.length === 0" class="extform-empty-state">
                        <i class="fas fa-inbox"></i>
                        <h3>No integrations found</h3>
                        <p v-if="searchQuery || activeCategory !== 'all'">No integrations match your filters. Try clearing the search or selecting "All".</p>
                        <p v-else>No form plugin integrations are registered yet.</p>
                    </div>

                    <div v-else class="extform-grid">
                        <IntegrationCard
                            v-for="i in filteredIntegrations"
                            :key="i.id"
                            :integration="i"
                            :connecting-id="connectingId"
                            @connect="openConfig">
                        </IntegrationCard>
                    </div>
                </el-tab-pane>

                <!-- TAB 2: ACTIVE INTEGRATIONS -->
                <el-tab-pane name="active">
                    <template #label>
                        <span class="extform-tab-label">
                            <i class="fas fa-table"></i> Active Integrations
                            <span v-if="savedCount" class="extform-tab-badge">{{ savedCount }}</span>
                        </span>
                    </template>

                    <ActiveIntegrationsTab
                        :rows="savedIntegrations"
                        :loading="savedLoading"
                        :list-map="listMap"
                        :tag-map="tagMap"
                        :toggling-id="togglingId"
                        :deleting-id="deletingId"
                        :editing-id="editingId"
                        :is-small="isSmallScreen"
                        @reload="loadSaved"
                        @toggle="onToggle"
                        @edit="onEditRow"
                        @delete="onDeleteRow">
                    </ActiveIntegrationsTab>
                </el-tab-pane>
            </el-tabs>

            <!-- CONFIG DIALOG (create + edit) -->
            <IntegrationConfigDialog
                v-model:visible="configDialogVisible"
                :integration="selectedIntegration"
                :edit-record="editRecord"
                @saved="onSaved">
            </IntegrationConfigDialog>
        </div>
    `,

    components: { IntegrationCard, IntegrationConfigDialog, ActiveIntegrationsTab },

    setup() {
        const loading                = ref(false);
        const picker                 = ref({ native: null, external: { integrations: [] } });
        const searchQuery            = ref('');
        const activeCategory         = ref('all');
        const configDialogVisible    = ref(false);
        const selectedIntegration    = ref(null);
        const editRecord             = ref(null);

        const activeTab              = ref('connect');

        // Tab 2 state.
        const savedIntegrations      = ref([]);
        const savedLoading           = ref(false);
        const listMap                = ref({});
        const tagMap                 = ref({});

        // Per-row loading flags so every action shows a spinner.
        const connectingId           = ref(null);
        const togglingId             = ref(null);
        const deletingId             = ref(null);
        const editingId              = ref(null);

        // Responsive: small-screen flag for compact pagination.
        const isSmallScreen          = ref(false);

        const allIntegrations = computed(() => {
            const ext = picker.value && picker.value.external && Array.isArray(picker.value.external.integrations)
                ? picker.value.external.integrations
                : [];
            return ext;
        });

        const categories = computed(() => {
            const map = {};
            allIntegrations.value.forEach((i) => {
                const slug = i.category || 'other';
                if (!map[slug]) map[slug] = { slug, label: i.category_label || slug, count: 0 };
                map[slug].count++;
            });
            return Object.values(map).sort((a, b) => a.label.localeCompare(b.label));
        });

        const filteredIntegrations = computed(() => {
            let list = allIntegrations.value;
            if (activeCategory.value !== 'all') {
                list = list.filter((i) => (i.category || 'other') === activeCategory.value);
            }
            const q = searchQuery.value.trim().toLowerCase();
            if (q) {
                list = list.filter((i) => {
                    const hay = [i.name, i.description, i.category_label, i.author || '', ...(i.supported_events || [])].join(' ').toLowerCase();
                    return hay.includes(q);
                });
            }
            return [...list].sort((a, b) => {
                if (!!a.selectable !== !!b.selectable) return a.selectable ? -1 : 1;
                return (a.name || '').localeCompare(b.name || '');
            });
        });

        const readyCount   = computed(() => allIntegrations.value.filter((i) => i.selectable).length);
        const missingCount = computed(() => allIntegrations.value.filter((i) => !i.installed).length);
        const savedCount   = computed(() => savedIntegrations.value.length);

        async function loadPicker() {
            loading.value = true;
            try {
                const data = await cpisRest.get('integrations/picker');
                picker.value = data || { native: null, external: { integrations: [] } };
            } catch (e) {
                ElNotification({ title: 'Failed to load integrations', message: String(e.message || e), type: 'error', duration: 5000, position: 'bottom-right' });
                picker.value = { native: null, external: { integrations: [] } };
            } finally {
                loading.value = false;
            }
        }

        async function loadSaved() {
            savedLoading.value = true;
            try {
                const [rows, lists, tags] = await Promise.all([
                    cpisRest.get('integrations/saved'),
                    cpisRest.get('lists'),
                    cpisRest.get('tags'),
                ]);
                savedIntegrations.value = Array.isArray(rows) ? rows : [];
                const lm = {};
                (Array.isArray(lists) ? lists : []).forEach((l) => { lm[l.id] = { name: l.name, color: l.color }; });
                const tm = {};
                (Array.isArray(tags) ? tags : []).forEach((t) => { tm[t.id] = { name: t.name, color: t.color }; });
                listMap.value = lm;
                tagMap.value = tm;
            } catch (e) {
                ElNotification({ title: 'Failed to load active integrations', message: String(e.message || e), type: 'error', duration: 5000, position: 'bottom-right' });
                savedIntegrations.value = [];
            } finally {
                savedLoading.value = false;
            }
        }

        function reloadAll() {
            loadPicker();
            loadSaved();
        }

        async function openConfig(integration) {
            editRecord.value = null;
            selectedIntegration.value = integration;
            connectingId.value = integration.id;
            // Brief spinner so the user sees the click registered, then open.
            await nextTick();
            configDialogVisible.value = true;
            connectingId.value = null;
        }

        async function onEditRow(record) {
            editingId.value = record.id;
            try {
                if (!allIntegrations.value.length) {
                    await loadPicker();
                }
                const card = allIntegrations.value.find((i) => i.id === record.integration_key) || null;
                if (!card) {
                    ElNotification({ title: 'Source plugin unavailable', message: 'The form plugin for this integration is not currently available.', type: 'warning', duration: 4000, position: 'bottom-right' });
                    return;
                }
                editRecord.value = record;
                selectedIntegration.value = card;
                configDialogVisible.value = true;
            } catch (e) {
                ElNotification({ title: 'Could not open editor', message: String(e.message || e), type: 'error', duration: 4000, position: 'bottom-right' });
            } finally {
                editingId.value = null;
            }
        }

        async function onDeleteRow(record) {
            try {
                await ElMessageBox.confirm(
                    'Delete the integration "' + (record.name || record.integration_key) + '"? This cannot be undone.',
                    'Delete integration',
                    { confirmButtonText: 'Delete', cancelButtonText: 'Cancel', type: 'warning' }
                );
            } catch (_) {
                return; // cancelled
            }
            deletingId.value = record.id;
            try {
                await cpisRest.del('integrations/saved/' + encodeURIComponent(record.id));
                ElNotification({ title: 'Deleted', message: 'Integration removed.', type: 'success', duration: 2500, position: 'bottom-right' });
                await loadSaved();
            } catch (e) {
                ElNotification({ title: 'Delete failed', message: String(e.message || e), type: 'error', duration: 5000, position: 'bottom-right' });
            } finally {
                deletingId.value = null;
            }
        }

        async function onToggle(record, val) {
            togglingId.value = record.id;
            const path = 'integrations/saved/' + encodeURIComponent(record.id) + '/' + (val ? 'activate' : 'deactivate');
            try {
                await cpisRest.post(path, {});
                record.enabled = !!val;
                record.status = val ? 'active' : 'inactive';
                ElNotification({ title: val ? 'Activated' : 'Deactivated', message: (record.name) + ' is now ' + (val ? 'active' : 'inactive') + '.', type: 'success', duration: 2500, position: 'bottom-right' });
            } catch (e) {
                // revert UI on failure
                record.enabled = !val;
                ElNotification({ title: 'Action failed', message: String(e.message || e), type: 'error', duration: 5000, position: 'bottom-right' });
            } finally {
                togglingId.value = null;
            }
        }

        function onSaved() {
            loadPicker();
            loadSaved();
            activeTab.value = 'active';
        }

        // Load saved list lazily when the user first opens the Active tab.
        watch(activeTab, (tab) => {
            if (tab === 'active' && !savedIntegrations.value.length && !savedLoading.value) {
                loadSaved();
            }
        });

        // Track viewport for compact pagination on small screens.
        if (typeof window !== 'undefined') {
            const updateScreen = () => { isSmallScreen.value = window.innerWidth < 768; };
            updateScreen();
            window.addEventListener('resize', updateScreen);
        }

        onMounted(() => { loadPicker(); });

        return {
            loading, searchQuery, activeCategory, configDialogVisible, selectedIntegration, editRecord,
            allIntegrations, categories, filteredIntegrations, readyCount, missingCount,
            activeTab, savedIntegrations, savedLoading, listMap, tagMap, savedCount,
            connectingId, togglingId, deletingId, editingId, isSmallScreen,
            loadPicker, loadSaved, reloadAll, openConfig, onEditRow, onDeleteRow, onToggle, onSaved,
        };
    },
};

export default ExternalFormsApp;

/* ============================================================================
 *  Legacy mount (mirrors the subscription-forms app pattern).
 * ========================================================================== */
const legacyMount = document.getElementById('ccspmailer-externalforms-vue-container');
if (legacyMount) {
    const app = createApp(ExternalFormsApp);
    app.use(ElementPlus, { zIndex: 99999 });
    app.mount(legacyMount);
}