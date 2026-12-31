import { createApp, ref, reactive, computed, onMounted, watch, nextTick } from 'vue';
import ElementPlus, { ElNotification, ElLoading, ElMessage, ElMessageBox } from 'element-plus';
import * as echarts from 'echarts';
// import { getFixedColumnOffset } from 'element-plus/es/components/table/src/util.mjs';
// import { id } from 'element-plus/es/locales.mjs';

/* ============================================================
   CHILD COMPONENT: Smart Link Edit Dialog (Placeholder)
   Props: visible (Boolean), smartlink (Object)
   Emits: update:visible, save
   ============================================================ */
const SmartLinkEditDialog = {
    name: 'SmartLinkEditDialog',
    props: {
        visible: { type: Boolean, default: false },
        editId: { type: [Number, String], default: null },
        useRealData: { type: Boolean, default: true },
        availableCampaigns: { type: Array, default: () => [] },
        availableLists: { type: Array, default: () => [] },
        availableTags: { type: Array, default: () => [] },
    },
    emits: ['update:visible', 'saved'],
    data() {
        return {
            loading: false,
            saving: false,
            activeTab: 'details',
            form: {
                id: null,
                title: '',
                slug: '',
                link_type: 'tracking',
                status: 'active',
                target_url: '',
                campaign_id: null,
                color: '#3b82f6',
                notes: '',
                
                // Actions & Behavior
                action_add_tags: false,
                add_tags_list: [],
                action_remove_tags: false,
                remove_tags_list: [],
                action_engagement_score: false,
                engagement_score_value: 5,
                action_add_lists: false,
                add_lists_list: [],
                action_remove_lists: false,
                remove_lists_list: [],
                action_trigger_webhook: false,
                webhook_url: '',
                allow_multiple_clicks: 1,
                expire_link: 0,
                expires_at: null,
                
                // Tracking & Settings
                utm_source: '',
                utm_medium: '',
                utm_campaign: '',
                utm_content: '',
                utm_term: '',
                track_bots: 1,
                track_device: 1,
                track_geo: 1,
                track_referrer: 1,
                track_unique: 1,
                click_alerts: 0,
                
                // Meta
                created_at: null,
                updated_at: null,
                cached_total_clicks: 0,
                cached_unique_clicks: 0
            },
            linkTypes: [
                { value: 'tracking', label: 'Tracking Link', icon: 'fas fa-mouse-pointer' },
                { value: 'survey', label: 'Survey Link', icon: 'fas fa-poll' },
                { value: 'preference_center', label: 'Preference Center', icon: 'fas fa-cog' },
                { value: 'unsubscribe', label: 'Unsubscribe Link', icon: 'fas fa-sign-out-alt' },
                { value: 'webinar', label: 'Webinar Link', icon: 'fas fa-video' },
                { value: 'custom', label: 'Custom Link', icon: 'fas fa-star' }
            ],
            statusOptions: [
                { value: 'active', label: 'Active' },
                { value: 'paused', label: 'Paused' },
                { value: 'archived', label: 'Archived' }
            ],
            colorOptions: ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#0ea5e9', '#ec4899', '#14b8a6'],
            campaignOptions: [
                { id: 1, name: 'Summer Sale 2025' },
                { id: 2, name: 'Product Demo Webinar' },
                { id: 3, name: 'Q3 Newsletter' },
                { id: 4, name: 'Onboarding Sequence' }
            ],
            tagOptions: [
                {id: 1, name: 'Hot Lead'},
                {id: 2, name: 'Newsletter Subscriber'},
                {id: 3, name: 'Beta Tester'},
                {id: 4, name: 'VIP Customer'},
                {id: 5, name: 'Webinar Attendee'}
            ],
            listOptions: [
                {id: 1, name: 'Newsletter'},
                {id: 2, name: 'Customers'},
                {id: 3, name: 'Product Updates'},
                {id: 4, name: 'Affiliates'},
                {id: 5, name: 'Beta Testers'}
            ]
        };
    },
    computed: {
        modalTitle() {
            return this.editId ? 'Edit Smart Link' : 'Create Smart Link';
        },
        smartUrl() {
            if (!this.form.slug) return 'Enter a title to generate URL';
            // return this type of smarturl http://127.0.0.1:8081/?ccspsl=wintercampwku6&dest=www.example.com
            return `${window.location.origin}/?ccspsl=${this.form.slug}&dest=${encodeURIComponent(this.form.target_url)}`;
        },
        qrCodeUrl() {
            if (!this.form.slug) return '';
            // return `https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=${encodeURIComponent(this.smartUrl)}`;
        },
        selectedCampaignName() {
            const c = this.campaignOptions.find(c => c.id === this.form.campaign_id);
            return c ? c.name : '—';
        },
        selectedLinkTypeName() {
            const t = this.linkTypes.find(t => t.value === this.form.link_type);
            return t ? t.label : '—';
        },
        activeActionsCount() {
            let count = 0;
            if (this.form.action_add_tags) count++;
            if (this.form.action_remove_tags) count++;
            if (this.form.action_engagement_score) count++;
            if (this.form.action_add_lists) count++;
            if (this.form.action_remove_lists) count++;
            if (this.form.action_trigger_webhook) count++;
            return count;
        }
    },
    watch: {
        visible(val) {
            if (val) {
                if (this.editId) {
                    this.fetchSmartLinkData();
                } else {
                    this.resetForm();
                }
            }
        },
        'form.title'(val) {
            if (!this.editId || !this.form.slug) {
                this.form.slug = this.slugify(val) + Math.random().toString(36).substring(2, 6);
            }
        },
        availableCampaigns: {
            immediate: true,
            handler(newVal) {
                this.campaignOptions = Array.isArray(newVal) ? [...newVal] : [];
            }
        },
        availableLists: {
            immediate: true,
            handler(newVal) {
                this.listOptions = Array.isArray(newVal) ? [...newVal] : [];
            }
        },
        availableTags: {
            immediate: true,
            handler(newVal) {
                this.tagOptions = Array.isArray(newVal) ? [...newVal] : [];
            }
        }
    },
    methods: {
        // slugify(text) {
        //     return text.toString().toLowerCase()
        //         .replace(/\s+/g, '-')
        //         .replace(/[^\w\-]+/g, '')
        //         .replace(/\-\-+/g, '-')
        //         .replace(/^-+/, '')
        //         .replace(/-+$/, '');
        // },

        // new one for slugify which do not keep hyphen etc
        slugify(text) {
            return String(text)
                .toLowerCase()
                .trim()
                .replace(/[^a-z0-9]/g, '');
        },
        fetchSmartLinkData() {
            this.loading = true;
            if (this.useRealData) {
                const formData = new FormData();
                formData.append('action', 'ccspmailer_admin_action');
                formData.append('admin_action', 'get_smartlink_data');
                formData.append('nonce', ccspmailer_admin.nonce);
                formData.append('id', this.editId);

                fetch(ccspmailer_admin.ajax_url, { method: 'POST', credentials: 'same-origin', body: formData })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            const linkData = data.data;
                            this.mapDataToForm(linkData);
                        } else {
                            ElNotification({ title: 'Error', message: 'Failed to fetch data', type: 'error' });
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        ElNotification({ title: 'Error', message: 'AJAX error', type: 'error' });
                    })
                    .finally(() => { this.loading = false; });
            } else {
                setTimeout(() => {
                    const dummy = {
                        id: this.editId, title: 'Existing Smart Link', slug: 'Ex1st1ngSlug',
                        link_type: 'webinar', status: 'active', target_url: 'https://example.com/landing',
                        campaign_id: 2, color: '#8b5cf6', notes: 'Loaded from dummy data',
                        action_add_tags: true, add_tags_list: ['Hot Lead'], allow_multiple_clicks: 0,
                        expire_link: 1, expires_at: '2025-12-31 23:59:59', utm_source: 'email',
                        created_at: '2025-01-01 10:00:00', updated_at: '2025-06-01 12:00:00', cached_total_clicks: 456
                    };
                    this.mapDataToForm(dummy);
                    this.loading = false;
                }, 1000);
            }
        },
        normalizeOptionList(items) {
            if (!Array.isArray(items)) return [];
            return items.map(item => ({
                ...item,
                id: String(item?.id ?? item)
            }));
        },
        normalizeSelectedValues(value) {
            if (value === null || value === undefined) return [];
            if (Array.isArray(value)) {
                return value.map(v => String(v));
            }
            return value === '' ? [] : [String(value)];
        },
        mapDataToForm(data) {
            this.form = { ...this.form, ...data };

            if (this.form.expires_at && typeof this.form.expires_at === 'string') {
                this.form.expires_at = new Date(this.form.expires_at);
            }

            // Normalize selected values so they match the option values exactly
            this.form.campaign_id =
                this.form.campaign_id === null || this.form.campaign_id === undefined
                    ? null
                    : String(this.form.campaign_id);

            this.form.add_tags_list = this.normalizeSelectedValues(this.form.add_tags_list);
            this.form.remove_tags_list = this.normalizeSelectedValues(this.form.remove_tags_list);
            this.form.add_lists_list = this.normalizeSelectedValues(this.form.add_lists_list);
            this.form.remove_lists_list = this.normalizeSelectedValues(this.form.remove_lists_list);

            // Normalize option arrays from props or ajax response
            const campaignOptions = this.normalizeOptionList(
                Array.isArray(this.availableCampaigns) && this.availableCampaigns.length
                    ? this.availableCampaigns
                    : (data.available_campaigns || [])
            );

            const tagOptions = this.normalizeOptionList(
                Array.isArray(this.availableTags) && this.availableTags.length
                    ? this.availableTags
                    : (data.available_tags || [])
            );

            const listOptions = this.normalizeOptionList(
                Array.isArray(this.availableLists) && this.availableLists.length
                    ? this.availableLists
                    : (data.available_lists || [])
            );

            this.campaignOptions = campaignOptions;
            this.tagOptions = tagOptions;
            this.listOptions = listOptions;
        },
        resetForm() {
            this.form = {
                id: null, title: '', slug: '', link_type: 'tracking', status: 'active', target_url: '',
                campaign_id: null, color: '#3b82f6', notes: '',
                action_add_tags: false, add_tags_list: [], action_remove_tags: false, remove_tags_list: [],
                action_engagement_score: false, engagement_score_value: 5,
                action_add_lists: false, add_lists_list: [], action_remove_lists: false, remove_lists_list: [],
                action_trigger_webhook: false, webhook_url: '',
                allow_multiple_clicks: 1, expire_link: 0, expires_at: null,
                utm_source: '', utm_medium: '', utm_campaign: '', utm_content: '', utm_term: '',
                track_bots: 1, track_device: 1, track_geo: 1, track_referrer: 1, track_unique: 1, click_alerts: 0,
                created_at: null, updated_at: null, cached_total_clicks: 0, cached_unique_clicks: 0
            };

            this.campaignOptions = this.normalizeOptionList(
                this.availableCampaigns.length
                    ? this.availableCampaigns
                    : [
                        { id: 1, name: 'Summer Sale 2025' },
                        { id: 2, name: 'Product Demo Webinar' },
                        { id: 3, name: 'Q3 Newsletter' },
                        { id: 4, name: 'Onboarding Sequence' }
                    ]
            );

            this.tagOptions = this.normalizeOptionList(
                this.availableTags.length
                    ? this.availableTags
                    : []
            );

            this.listOptions = this.normalizeOptionList(
                this.availableLists.length
                    ? this.availableLists
                    : []
            );
            
            console.log('Available tags and lists and campaigns from props:', {
                campaigns: this.availableCampaigns,
                tags: this.availableTags,
                lists: this.availableLists
            });

            this.activeTab = 'details';
        },
        handleSave() {
            if (!this.form.title || !this.form.target_url) {
                ElNotification({ title: 'Validation', message: 'Title and Target URL are required', type: 'warning' });
                this.activeTab = 'details';
                return;
            }
            this.saving = true;
            if (this.useRealData) {
                const formData = new FormData();
                formData.append('action', 'ccspmailer_admin_action');
                formData.append('admin_action', 'save_smartlink');
                formData.append('nonce', ccspmailer_admin.nonce);
                formData.append('data', JSON.stringify(this.form));

                fetch(ccspmailer_admin.ajax_url, { method: 'POST', credentials: 'same-origin', body: formData })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            // ElNotification({ title: 'Success', message: 'Smart Link saved!', type: 'success' });
                            this.$emit('saved', data.data);
                            this.closeModal();
                        } else {
                            ElNotification({ title: 'Error', message: 'Failed to save', type: 'error' });
                        }
                    })
                    .catch(err => { console.error(err); })
                    .finally(() => { this.saving = false; });
            } else {
                setTimeout(() => {
                    ElNotification({ title: 'Success', message: 'Smart Link saved! (Demo)', type: 'success' });
                    this.$emit('saved', { ...this.form });
                    this.saving = false;
                    this.closeModal();
                }, 1000);
            }
        },
        closeModal() {
            this.$emit('update:visible', false);
        },
        copyUrl() {
            if (!this.form.slug) return;
            navigator.clipboard.writeText(this.smartUrl).then(() => {
                ElNotification({ title: 'Copied', message: 'Smart URL copied', type: 'success', duration: 1500 });
            });
        },
        goToTab(tab) {
            this.activeTab = tab;
        }
    },
    template: `
    <el-dialog 
        :model-value="visible" 
        @update:model-value="closeModal" 
        width="1200px" 
        top="5vh"
        class="cpslce_modal_dialog"
        :close-on-click-modal="false"
        :show-close="false"
    >
        <div class="cpslce_modal_container" v-loading="loading" element-loading-text="Loading Smart Link Data...">
            
            <!-- ==================== FIXED HEADER ==================== -->
            <div class="cpslce_modal_header">
                <div class="cpslce_header_left">
                    <div class="cpslce_breadcrumb">
                        Smart Links <i class="fas fa-chevron-right"></i> {{ editId ? 'Edit Smart Link' : 'Create Smart Link' }}
                    </div>
                    <h2 class="cpslce_main_title">{{ modalTitle }}</h2>
                </div>
                <div class="cpslce_header_right">
                    <div class="cpslce_header_preview">
                        <div class="cpslce_preview_url_box">
                            <span class="cpslce_preview_label">Tracking URL</span>
                            <div class="cpslce_preview_url_row">
                                <code>{{ smartUrl }}</code>
                                <el-tooltip content="Copy URL" placement="top">
                                    <el-button size="small" circle @click="copyUrl" :disabled="!form.slug"><i class="fas fa-copy"></i></el-button>
                                </el-tooltip>
                                <el-tooltip content="Open in new tab" placement="top">
                                    <el-button size="small" circle type="primary" plain @click="window.open(smartUrl, '_blank')" :disabled="!form.slug"><i class="fas fa-external-link-alt"></i></el-button>
                                </el-tooltip>
                            </div>
                        </div>
                        <!--<div class="cpslce_header_qr">
                            <img v-if="qrCodeUrl" :src="qrCodeUrl" alt="QR Code" class="cpslce_qr_img" />
                            <div v-else class="cpslce_qr_placeholder"><i class="fas fa-qrcode"></i></div>
                        </div> -->
                    </div>
                    <el-button type="danger" circle @click="closeModal" class="cpslce_close_btn"><i class="fas fa-times"></i></el-button>
                </div>
            </div>

            <!-- ==================== BODY (Tabs + Content + Sidebar) ==================== -->
            <div class="cpslce_modal_body">
                
                <!-- LEFT & MAIN CONTENT -->
                <div class="cpslce_main_area">
                    
                    <!-- Step Navigation -->
                    <div class="cpslce_tabs_nav">
                        <div class="cpslce_tab_item" :class="{ active: activeTab === 'details' }" @click="activeTab = 'details'">
                            <div class="cpslce_tab_num"><i class="fas fa-info-circle"></i></div>
                            <div class="cpslce_tab_info">
                                <span class="cpslce_tab_title">Link Details</span>
                            </div>
                        </div>
                        <div class="cpslce_tab_item" :class="{ active: activeTab === 'actions' }" @click="activeTab = 'actions'">
                            <div class="cpslce_tab_num"><i class="fas fa-bolt"></i></div>
                            <div class="cpslce_tab_info">
                                <span class="cpslce_tab_title">Actions & Behavior</span>
                            </div>
                        </div>
                        <div class="cpslce_tab_item" :class="{ active: activeTab === 'tracking' }" @click="activeTab = 'tracking'">
                            <div class="cpslce_tab_num"><i class="fas fa-chart-line"></i></div>
                            <div class="cpslce_tab_info">
                                <span class="cpslce_tab_title">Tracking & Settings</span>
                            </div>
                        </div>
                    </div>

                    <!-- Scrollable Form Content -->
                    <div class="cpslce_scroll_content">
                        
                        <!-- TAB 1: LINK DETAILS -->
                        <div v-show="activeTab === 'details'" class="cpslce_tab_panel">
                            <div class="cpslce_section">
                                <h3 class="cpslce_section_title">Basic Information</h3>
                                <div class="cpslce_form_grid">
                                    <div class="cpslce_form_group cpslce_span_2">
                                        <label>Smart Link Name <span class="cpslce_req">*</span></label>
                                        <el-input v-model="form.title" placeholder="e.g. Summer Sale Pricing CTA"></el-input>
                                    </div>
                                    <div class="cpslce_form_group">
                                        <label>
                                            Slug 
                                            <el-tooltip content="Auto-generated from the title. This creates the unique tracking URL." placement="top">
                                                <i class="fas fa-info-circle cpslce_info_icon"></i>
                                            </el-tooltip>
                                        </label>
                                        <el-input v-model="form.slug" placeholder="auto-generated"></el-input>
                                    </div>
                                    <div class="cpslce_form_group">
                                        <label>
                                            Link Type 
                                            <el-tooltip content="Categorizes the link for reporting and can trigger default system behaviors." placement="top">
                                                <i class="fas fa-info-circle cpslce_info_icon"></i>
                                            </el-tooltip>
                                        </label>
                                        <el-select v-model="form.link_type" style="width: 100%">
                                            <el-option v-for="t in linkTypes" :key="t.value" :label="t.label" :value="t.value">
                                                <i :class="t.icon" style="margin-right: 8px;"></i> {{ t.label }}
                                            </el-option>
                                        </el-select>
                                    </div>
                                    <div class="cpslce_form_group">
                                        <label>Status</label>
                                        <el-select v-model="form.status" style="width: 100%">
                                            <el-option v-for="s in statusOptions" :key="s.value" :label="s.label" :value="s.value"></el-option>
                                        </el-select>
                                    </div>
                                    <div class="cpslce_form_group">
                                        <label>Campaign</label>
                                        <el-select v-model="form.campaign_id" filterable clearable placeholder="Select campaign" style="width: 100%">
                                            <el-option v-for="c in campaignOptions" :key="c.id" :label="c.name" :value="c.id"></el-option>
                                        </el-select>
                                    </div>
                                    <div class="cpslce_form_group cpslce_span_2">
                                        <label>
                                            Destination URL <span class="cpslce_req">*</span>
                                            <el-tooltip content="Where the user will be redirected after tracking and actions are processed." placement="top">
                                                <i class="fas fa-info-circle cpslce_info_icon"></i>
                                            </el-tooltip>
                                        </label>
                                        <el-input v-model="form.target_url" placeholder="https://example.com/landing-page">
                                            <template #prepend><i class="fas fa-globe"></i></template>
                                        </el-input>
                                    </div>
                                    <div class="cpslce_form_group">
                                        <label>Color Tag</label>
                                        <div class="cpslce_color_picker">
                                            <span v-for="c in colorOptions" :key="c" class="cpslce_color_swatch" 
                                                  :class="{ active: form.color === c }" 
                                                  :style="{ background: c }"
                                                  @click="form.color = c"></span>
                                        </div>
                                    </div>
                                    <div class="cpslce_form_group cpslce_span_2">
                                        <label>Notes</label>
                                        <el-input type="textarea" v-model="form.notes" :rows="2" placeholder="Internal notes for your team..."></el-input>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 2: ACTIONS & BEHAVIOR -->
                        <div v-show="activeTab === 'actions'" class="cpslce_tab_panel">
                            <div class="cpslce_section">
                                <h3 class="cpslce_section_title">Automation Actions</h3>
                                <p class="cpslce_section_desc">Configure actions that execute sequentially when a contact clicks this smart link.</p>
                                
                                <div class="cpslce_action_cards">
                                    <!-- Add Tags -->
                                    <div class="cpslce_action_card" :class="{ active: form.action_add_tags }">
                                        <div class="cpslce_action_head">
                                            <div class="cpslce_action_icon" style="color: #10b981; background: rgba(16,185,129,0.1)"><i class="fas fa-tag"></i></div>
                                            <div class="cpslce_action_info">
                                                <h4>Add Tags</h4>
                                                <p>Append tags to the contact's profile.</p>
                                            </div>
                                            <el-switch v-model="form.action_add_tags"></el-switch>
                                        </div>
                                        <transition name="el-zoom-in-top">
                                            <div class="cpslce_action_body" v-show="form.action_add_tags">
                                                <el-select
                                                    v-model="form.add_tags_list"
                                                    multiple
                                                    filterable
                                                    allow-create
                                                    default-first-option
                                                    placeholder="Select or type tags..."
                                                    style="width: 100%"
                                                >
                                                    <el-option
                                                        v-for="tag in tagOptions"
                                                        :key="tag.id"
                                                        :label="tag.name"
                                                        :value="tag.id"
                                                    ></el-option>
                                                </el-select>
                                            </div>
                                        </transition>
                                    </div>

                                    <!-- Remove Tags -->
                                    <div class="cpslce_action_card" :class="{ active: form.action_remove_tags }">
                                        <div class="cpslce_action_head">
                                            <div class="cpslce_action_icon" style="color: #ef4444; background: rgba(239,68,68,0.1)"><i class="fas fa-tag"></i></div>
                                            <div class="cpslce_action_info">
                                                <h4>Remove Tags</h4>
                                                <p>Remove specific tags from the contact.</p>
                                            </div>
                                            <el-switch v-model="form.action_remove_tags"></el-switch>
                                        </div>
                                        <transition name="el-zoom-in-top">
                                            <div class="cpslce_action_body" v-show="form.action_remove_tags">
                                                <el-select
                                                    v-model="form.remove_tags_list"
                                                    multiple
                                                    filterable
                                                    allow-create
                                                    default-first-option
                                                    placeholder="Select tags to remove..."
                                                    style="width: 100%"
                                                >
                                                    <el-option
                                                        v-for="tag in tagOptions"
                                                        :key="tag.id"
                                                        :label="tag.name"
                                                        :value="tag.id"
                                                    />
                                                </el-select>
                                            </div>
                                        </transition>
                                    </div>

                                    <!-- Increase Engagement Score (NEW) -->
                                    <div class="cpslce_action_card" :class="{ active: form.action_engagement_score }">
                                        <div class="cpslce_action_head">
                                            <div class="cpslce_action_icon" style="color: #f59e0b; background: rgba(245,158,11,0.1)"><i class="fas fa-fire"></i></div>
                                            <div class="cpslce_action_info">
                                                <h4>Increase Engagement Score</h4>
                                                <p>Boost the contact's engagement metric upon click.</p>
                                            </div>
                                            <el-switch v-model="form.action_engagement_score"></el-switch>
                                        </div>
                                        <transition name="el-zoom-in-top">
                                            <div class="cpslce_action_body" v-show="form.action_engagement_score">
                                                <div class="cpslce_action_input_row">
                                                    <label>Points to Add</label>
                                                    <el-input-number v-model="form.engagement_score_value" :min="1" :max="100"></el-input-number>
                                                </div>
                                            </div>
                                        </transition>
                                    </div>

                                    <!-- Add to Lists -->
                                    <div class="cpslce_action_card" :class="{ active: form.action_add_lists }">
                                        <div class="cpslce_action_head">
                                            <div class="cpslce_action_icon" style="color: #3b82f6; background: rgba(59,130,246,0.1)"><i class="fas fa-list"></i></div>
                                            <div class="cpslce_action_info">
                                                <h4>Add To Lists</h4>
                                                <p>Subscribe contact to mailing lists.</p>
                                            </div>
                                            <el-switch v-model="form.action_add_lists"></el-switch>
                                        </div>
                                        <transition name="el-zoom-in-top">
                                            <div class="cpslce_action_body" v-show="form.action_add_lists">
                                                <el-select
                                                    v-model="form.add_lists_list"
                                                    multiple
                                                    filterable
                                                    placeholder="Select lists..."
                                                    style="width: 100%"
                                                >
                                                    <el-option
                                                        v-for="list in listOptions"
                                                        :key="list.id"
                                                        :label="list.name"
                                                        :value="list.id"
                                                    ></el-option>
                                                </el-select>
                                            </div>
                                        </transition>
                                    </div>

                                    <!-- Remove from Lists -->
                                    <div class="cpslce_action_card" :class="{ active: form.action_remove_lists }">
                                        <div class="cpslce_action_head">
                                            <div class="cpslce_action_icon" style="color: #8b5cf6; background: rgba(139,92,246,0.1)"><i class="fas fa-list"></i></div>
                                            <div class="cpslce_action_info">
                                                <h4>Remove From Lists</h4>
                                                <p>Unsubscribe contact from mailing lists.</p>
                                            </div>
                                            <el-switch v-model="form.action_remove_lists"></el-switch>
                                        </div>
                                        <transition name="el-zoom-in-top">
                                            <div class="cpslce_action_body" v-show="form.action_remove_lists">
                                                <el-select
                                                    v-model="form.remove_lists_list"
                                                    multiple
                                                    filterable
                                                    placeholder="Select lists to remove from..."
                                                    style="width: 100%"
                                                >
                                                    <el-option
                                                        v-for="list in listOptions"
                                                        :key="list.id"
                                                        :label="list.name"
                                                        :value="list.id"
                                                    ></el-option>
                                                </el-select>
                                            </div>
                                        </transition>
                                    </div>

                                    <!-- Trigger Webhook (NEW) -->
                                    <div class="cpslce_action_card" :class="{ active: form.action_trigger_webhook }">
                                        <div class="cpslce_action_head">
                                            <div class="cpslce_action_icon" style="color: #0ea5e9; background: rgba(14,165,233,0.1)"><i class="fas fa-satellite-dish"></i></div>
                                            <div class="cpslce_action_info">
                                                <h4>Trigger Webhook</h4>
                                                <p>Send a payload to an external URL on click.</p>
                                            </div>
                                            <el-switch v-model="form.action_trigger_webhook"></el-switch>
                                        </div>
                                        <transition name="el-zoom-in-top">
                                            <div class="cpslce_action_body" v-show="form.action_trigger_webhook">
                                                <el-input v-model="form.webhook_url" placeholder="https://api.yourservice.com/webhook">
                                                    <template #prepend><i class="fas fa-link"></i></template>
                                                </el-input>
                                            </div>
                                        </transition>
                                    </div>
                                </div>
                            </div>

                            <div class="cpslce_section">
                                <h3 class="cpslce_section_title">Behavior Settings</h3>
                                <div class="cpslce_setting_row">
                                    <div class="cpslce_setting_info">
                                        <h4>Allow Multiple Clicks <el-tooltip content="If disabled, actions will only run the very first time the contact clicks the link." placement="top"><i class="fas fa-info-circle cpslce_info_icon"></i></el-tooltip></h4>
                                        <p>Let the same subscriber trigger actions repeatedly.</p>
                                    </div>
                                    <el-switch v-model="form.allow_multiple_clicks" :active-value="1" :inactive-value="0"></el-switch>
                                </div>
                                <div class="cpslce_setting_row">
                                    <div class="cpslce_setting_info">
                                        <h4>Expire Link</h4>
                                        <p>Deactivate automatically after a specific date.</p>
                                    </div>
                                    <el-switch v-model="form.expire_link" :active-value="1" :inactive-value="0"></el-switch>
                                </div>
                                <transition name="el-zoom-in-top">
                                    <div class="cpslce_setting_expand" v-show="form.expire_link">
                                        <el-date-picker v-model="form.expires_at" type="datetime" placeholder="Select expiration date and time" style="width: 100%"></el-date-picker>
                                    </div>
                                </transition>
                            </div>
                        </div>

                        <!-- TAB 3: TRACKING & SETTINGS -->
                        <div v-show="activeTab === 'tracking'" class="cpslce_tab_panel">
                            <div class="cpslce_section">
                                <h3 class="cpslce_section_title">UTM Parameters</h3>
                                <div class="cpslce_form_grid">
                                    <div class="cpslce_form_group">
                                        <label>UTM Source</label>
                                        <el-input v-model="form.utm_source" placeholder="newsletter"></el-input>
                                    </div>
                                    <div class="cpslce_form_group">
                                        <label>UTM Medium</label>
                                        <el-input v-model="form.utm_medium" placeholder="email"></el-input>
                                    </div>
                                    <div class="cpslce_form_group">
                                        <label>UTM Campaign</label>
                                        <el-input v-model="form.utm_campaign" placeholder="summer-sale"></el-input>
                                    </div>
                                    <div class="cpslce_form_group">
                                        <label>UTM Content</label>
                                        <el-input v-model="form.utm_content" placeholder="header-button"></el-input>
                                    </div>
                                    <div class="cpslce_form_group">
                                        <label>UTM Term</label>
                                        <el-input v-model="form.utm_term" placeholder="marketing"></el-input>
                                    </div>
                                </div>
                            </div>

                            <div class="cpslce_section">
                                <h3 class="cpslce_section_title">Tracking Features</h3>
                                <div class="cpslce_tracking_grid">
                                    <div class="cpslce_tracking_card">
                                        <div class="cpslce_track_info">
                                            <i class="fas fa-robot"></i>
                                            <div><h4>Bot Filtering</h4><p>Ignore security scanners.</p></div>
                                        </div>
                                        <el-switch v-model="form.track_bots"></el-switch>
                                    </div>
                                    <div class="cpslce_tracking_card">
                                        <div class="cpslce_track_info">
                                            <i class="fas fa-laptop"></i>
                                            <div><h4>Device Tracking</h4><p>Track OS & browser.</p></div>
                                        </div>
                                        <el-switch v-model="form.track_device"></el-switch>
                                    </div>
                                    <div class="cpslce_tracking_card">
                                        <div class="cpslce_track_info">
                                            <i class="fas fa-map-marker-alt"></i>
                                            <div><h4>Geo-location</h4><p>Track country & city.</p></div>
                                        </div>
                                        <el-switch v-model="form.track_geo"></el-switch>
                                    </div>
                                    <div class="cpslce_tracking_card">
                                        <div class="cpslce_track_info">
                                            <i class="fas fa-external-link-alt"></i>
                                            <div><h4>Referrer Tracking</h4><p>Store HTTP referrer.</p></div>
                                        </div>
                                        <el-switch v-model="form.track_referrer"></el-switch>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RIGHT SIDEBAR (Fixed) -->
                <div class="cpslce_sidebar_area">
                    <div class="cpslce_summary_card">
                        <div class="cpslce_summary_header">
                            <div class="cpslce_summary_dot" :style="{ background: form.color }"></div>
                            <h3>Live Summary</h3>
                        </div>
                        
                        <div class="cpslce_summary_body">
                            <div class="cpslce_summary_item">
                                <span class="cpslce_sum_label">Link Name</span>
                                <span class="cpslce_sum_value">{{ form.title || 'Untitled Link' }}</span>
                            </div>
                            <div class="cpslce_summary_item">
                                <span class="cpslce_sum_label">Link Type</span>
                                <span class="cpslce_sum_value">{{ selectedLinkTypeName }}</span>
                            </div>
                            <div class="cpslce_summary_item">
                                <span class="cpslce_sum_label">Status</span>
                                <span class="cpslce_sum_value" :class="'cpslce_status_' + form.status">{{ form.status }}</span>
                            </div>
                            <div class="cpslce_summary_item">
                                <span class="cpslce_sum_label">Campaign</span>
                                <span class="cpslce_sum_value">{{ selectedCampaignName }}</span>
                            </div>
                            <div class="cpslce_summary_item">
                                <span class="cpslce_sum_label">Active Actions</span>
                                <span class="cpslce_sum_value"><i class="fas fa-bolt"></i> {{ activeActionsCount }}</span>
                            </div>
                            <div class="cpslce_summary_item">
                                <span class="cpslce_sum_label">Expires</span>
                                <span class="cpslce_sum_value">{{ form.expire_link ? (form.expires_at ? 'Yes' : 'Not Set') : 'Never' }}</span>
                            </div>
                        </div>

                        <div class="cpslce_summary_footer" v-if="editId">
                            <div class="cpslce_mini_stat">
                                <i class="fas fa-mouse-pointer"></i>
                                <div>
                                    <span class="cpslce_stat_num">{{ form.cached_total_clicks }}</span>
                                    <span class="cpslce_stat_lab">Total Clicks</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- ==================== FIXED FOOTER ==================== -->
            <div class="cpslce_modal_footer">
                <div class="cpslce_footer_tabs">
                 <!--   <el-button :type="activeTab === 'details' ? 'primary' : 'default'" size="large" @click="goToTab('details')">1. Details</el-button>
                    <el-button :type="activeTab === 'actions' ? 'primary' : 'default'" size="large" @click="goToTab('actions')">2. Actions</el-button>
                    <el-button :type="activeTab === 'tracking' ? 'primary' : 'default'" size="large" @click="goToTab('tracking')">3. Tracking</el-button> 
                    -->
                </div> 
                <div class="cpslce_footer_actions">
                    <el-button size="large" @click="closeModal">Cancel</el-button>
                    <el-button type="primary" size="large" @click="handleSave" :loading="saving">
                        <i class="fas fa-save" v-if="!saving"></i>
                        {{ editId ? 'Save Changes' : 'Create Smart Link' }}
                    </el-button>
                </div>
            </div>

        </div>
    </el-dialog>
    `
};

/* ============================================================
   CHILD COMPONENT: Smart Link Analytics Dialog 
   Props: visible (Boolean), smartlink (Object)
   Emits: update:visible
   ============================================================ */
const SmartLinkAnalyticsDialog = {
    name: 'SmartLinkAnalyticsDialog',
    props: {
        visible: { type: Boolean, default: false },
        smartlink: { type: Object, default: null }
    },
    emits: ['update:visible'],
    data() {
        return {
            use_real_data: true,
            loading: false,
            activeTab: 'overview',
            dateRange: '30',
            analytics: null,
            recentClicks: [],
            clicksCurrentPage: 1,
            clicksPageSize: 10,
            clicksSearch: '',
            clickFilter: { device: '', browser: '', bot_only: false },
            showFilters: false,
            drawerSize: '80%',
            charts: {},
            resizeHandler: null
        };
    },

    computed: {
        hasData() {
            return this.analytics && this.analytics.summary &&
                (this.analytics.summary.total_clicks > 0 ||
                 (this.analytics.trend && this.analytics.trend.length > 0));
        },
        summary() { return this.analytics?.summary || {}; },
        uniqueRate() {
            if (!this.summary.total_clicks) return '0.0';
            return ((this.summary.unique_clicks / this.summary.total_clicks) * 100).toFixed(1);
        },
        botRate() {
            if (!this.summary.total_clicks) return '0.0';
            return ((this.summary.bot_clicks / this.summary.total_clicks) * 100).toFixed(1);
        },
        statCards() {
            const s = this.summary;
            return [
                { label: 'Total Clicks', value: this.formatNumber(s.total_clicks), icon: 'fa-mouse-pointer', color: 'var(--cprtdb-primary)', bg: 'var(--cprtdb-primary-light)' },
                { label: 'Unique Clicks', value: this.formatNumber(s.unique_clicks), icon: 'fa-user-check', color: 'var(--cprtdb-success)', bg: 'var(--cprtdb-success-light)' },
                { label: 'Unique Rate', value: this.uniqueRate + '%', icon: 'fa-percentage', color: 'var(--cprtdb-info)', bg: 'var(--cprtdb-info-light)' },
                { label: 'Bot Clicks', value: this.formatNumber(s.bot_clicks), icon: 'fa-robot', color: 'var(--cprtdb-warning)', bg: 'var(--cprtdb-warning-light)' },
                { label: 'Bot Rate', value: this.botRate + '%', icon: 'fa-shield-alt', color: 'var(--cprtdb-danger)', bg: 'var(--cprtdb-danger-light)' },
                { label: 'Avg Response', value: (s.avg_response_time || 0) + 'ms', icon: 'fa-bolt', color: 'var(--cprtdb-purple)', bg: 'rgba(139,92,246,0.08)' }
            ];
        },
        linkIcon() {
            const icons = { tracking: 'fa-link', survey: 'fa-poll-h', unsubscribe: 'fa-bell-slash', preference_center: 'fa-sliders-h', webinar: 'fa-video', automation_trigger: 'fa-bolt', custom: 'fa-star' };
            return icons[this.smartlink?.link_type] || 'fa-link';
        },
        statusTagType() {
            const types = { active: 'success', paused: 'warning', archived: 'info', expired: 'danger' };
            return types[this.smartlink?.status] || 'info';
        },
        parsedActions() {
            if (!this.smartlink?.actions) return [];
            try {
                const p = typeof this.smartlink.actions === 'string' ? JSON.parse(this.smartlink.actions) : this.smartlink.actions;
                return Array.isArray(p) ? p : [];
            } catch { return []; }
        },
        filteredClicks() {
            let r = this.recentClicks;
            if (this.clicksSearch) {
                const q = this.clicksSearch.toLowerCase();
                r = r.filter(c => (c.country_name||'').toLowerCase().includes(q) || (c.city_name||'').toLowerCase().includes(q) || (c.browser_name||'').toLowerCase().includes(q) || (c.os_name||'').toLowerCase().includes(q) || (c.ip_address||'').includes(q));
            }
            if (this.clickFilter.device) r = r.filter(c => c.device_type === this.clickFilter.device);
            if (this.clickFilter.browser) r = r.filter(c => c.browser_name === this.clickFilter.browser);
            if (this.clickFilter.bot_only) r = r.filter(c => c.is_bot === 1);
            return r;
        },
        paginatedClicks() {
            const s = (this.clicksCurrentPage - 1) * this.clicksPageSize;
            return this.filteredClicks.slice(s, s + this.clicksPageSize);
        }
    },

    watch: {
        visible(val) {
            if (val) {
                this.activeTab = 'overview';
                this.clicksCurrentPage = 1;
                this.analytics = null;
                this.recentClicks = [];
                this.$nextTick(() => this.loadData());
            } else {
                this.disposeCharts();
            }
        },
        dateRange() { if (this.visible && !this.loading) this.loadData(); },
        activeTab() { this.$nextTick(() => this.initChartsForTab()); }
    },

    mounted() {
        this.updateDrawerSize();
        this.resizeHandler = () => { this.updateDrawerSize(); this.resizeCharts(); };
        window.addEventListener('resize', this.resizeHandler);
    },
    beforeUnmount() {
        if (this.resizeHandler) window.removeEventListener('resize', this.resizeHandler);
        this.disposeCharts();
    },

    methods: {
        updateDrawerSize() { this.drawerSize = window.innerWidth < 768 ? '100%' : '80%'; },

        handleDrawerUpdate(val) {
            if (!val) this.disposeCharts();
            this.$emit('update:visible', val);
        },

        loadData() {
            if (this.use_real_data) { this.fetchAnalytics(); }
            else {
                this.loading = true;
                setTimeout(() => {
                    this.analytics = this.generateDummyAnalytics();
                    this.recentClicks = this.generateDummyClicks();
                    this.loading = false;
                    this.$nextTick(() => setTimeout(() => this.initChartsForTab(), 100));
                }, 600);
            }
        },

        fetchAnalytics() {
            this.loading = true;
            const fd = new FormData();
            fd.append('action', 'ccspmailer_admin_analytics_data');
            fd.append('admin_analytics_action', 'get_smartlink_analytics');
            fd.append('nonce', ccspmailer_admin.nonce);
            fd.append('smartlink_slug', this.smartlink?.slug || '');
            fd.append('date_range', this.dateRange || '30');

            fetch(ccspmailer_admin.ajax_url, { method: 'POST', credentials: 'same-origin', body: fd })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        const rd = data.data;
                        this.analytics = rd.analytics || rd;
                        this.recentClicks = rd.recent_clicks || [];
                        if (!this.hasData) this.analytics = null;
                        this.$nextTick(() => setTimeout(() => this.initChartsForTab(), 100));
                    } else {
                        this.analytics = null;
                        this.showNotification('Error', data.data?.message || 'Failed to fetch analytics', 'error');
                    }
                })
                .catch(err => {
                    console.error('Error:', err);
                    this.analytics = null;
                    this.showNotification('Error', 'Failed to fetch analytics data', 'error');
                })
                .finally(() => { this.loading = false; });
        },

        showNotification(title, msg, type) {
            if (typeof ElNotification !== 'undefined')
                ElNotification({ title, message: msg, type, position: 'bottom-right', duration: 3000 });
        },

        /* ===== Chart Theme ===== */
        getTheme() {
            const d = document.documentElement.getAttribute('data-theme') === 'dark';
            return {
                textColor: d ? '#a0a3b5' : '#475569',
                axisLine: d ? '#2d3148' : '#e4e7ed',
                splitLine: d ? '#252840' : '#f0f2f5',
                tooltipBg: d ? '#222538' : '#ffffff',
                tooltipBorder: d ? '#2d3148' : '#e4e7ed',
                tooltipText: d ? '#e4e6f0' : '#1e293b'
            };
        },

        /* ===== Chart Init Per Tab ===== */
        initChartsForTab() {
            this.disposeCharts();
            this.$nextTick(() => {
                if (this.loading || !this.analytics) return;
                if (this.activeTab === 'overview') { this.initTrendChart(); this.initDeviceChart(); this.initGeoChart(); }
                else if (this.activeTab === 'devices') { this.initDevicePieChart(); this.initOsChart(); }
                else if (this.activeTab === 'geo') { this.initGeoDetailChart(); this.initRegionChart(); this.initCityChart(); }
                else if (this.activeTab === 'browsers') { this.initBrowserChart(); }
                else if (this.activeTab === 'utm') { this.initUtmCharts(); }
            });
        },

        initTrendChart() {
            const el = this.$refs.trendChart; if (!el || !this.analytics.trend) return;
            const t = this.getTheme();
            this.charts.trend = echarts.init(el);
            this.charts.trend.setOption({
                tooltip: { trigger: 'axis', backgroundColor: t.tooltipBg, borderColor: t.tooltipBorder, textStyle: { color: t.tooltipText } },
                legend: { data: ['Total Clicks','Unique Clicks','Bot Clicks'], textStyle: { color: t.textColor }, top: 0, itemWidth: 12, itemHeight: 12 },
                grid: { left: '2%', right: '3%', bottom: '3%', top: 40, containLabel: true },
                xAxis: { type: 'category', data: this.analytics.trend.map(d => d.label || d.date), axisLine: { lineStyle: { color: t.axisLine } }, axisLabel: { color: t.textColor, fontSize: 11 }, boundaryGap: false },
                yAxis: { type: 'value', axisLine: { lineStyle: { color: t.axisLine } }, axisLabel: { color: t.textColor }, splitLine: { lineStyle: { color: t.splitLine } } },
                series: [
                    { name: 'Total Clicks', type: 'line', smooth: true, data: this.analytics.trend.map(d => d.clicks), itemStyle: { color: '#3b82f6' }, areaStyle: { color: new echarts.graphic.LinearGradient(0,0,0,1,[{offset:0,color:'rgba(59,130,246,0.25)'},{offset:1,color:'rgba(59,130,246,0)'}]) }, symbol: 'circle', symbolSize: 5 },
                    { name: 'Unique Clicks', type: 'line', smooth: true, data: this.analytics.trend.map(d => d.unique), itemStyle: { color: '#10b981' }, areaStyle: { color: new echarts.graphic.LinearGradient(0,0,0,1,[{offset:0,color:'rgba(16,185,129,0.25)'},{offset:1,color:'rgba(16,185,129,0)'}]) }, symbol: 'circle', symbolSize: 5 },
                    { name: 'Bot Clicks', type: 'line', smooth: true, data: this.analytics.trend.map(d => d.bot || 0), itemStyle: { color: '#f59e0b' }, symbol: 'circle', symbolSize: 4 }
                ]
            });
        },

        initDeviceChart() {
            const el = this.$refs.deviceChart; if (!el || !this.analytics.devices) return;
            const t = this.getTheme();
            const colors = ['#3b82f6','#10b981','#f59e0b','#ef4444'];
            this.charts.device = echarts.init(el);
            this.charts.device.setOption({
                tooltip: { trigger: 'item', backgroundColor: t.tooltipBg, borderColor: t.tooltipBorder, textStyle: { color: t.tooltipText }, formatter: '{b}: {c} ({d}%)' },
                legend: { bottom: 0, textStyle: { color: t.textColor }, itemWidth: 12, itemHeight: 12 },
                series: [{ type: 'pie', radius: ['42%','68%'], center: ['50%','42%'], avoidLabelOverlap: false, label: { show: false }, emphasis: { label: { show: true, fontSize: 13, fontWeight: 'bold', color: t.textColor } }, data: this.analytics.devices.map((d,i) => ({ name: d.name, value: d.value, itemStyle: { color: colors[i % colors.length] } })) }]
            });
        },

        initGeoChart() {
            const el = this.$refs.geoChart; if (!el || !this.analytics.countries) return;
            this.createBarChart(el, 'geo', this.analytics.countries, 'clicks', '#3b82f6', '#0ea5e9');
        },

        initDevicePieChart() {
            const el = this.$refs.devicePieChart; if (!el || !this.analytics.devices) return;
            const t = this.getTheme();
            const colors = ['#3b82f6','#10b981','#f59e0b','#ef4444'];
            this.charts.devicePie = echarts.init(el);
            this.charts.devicePie.setOption({
                tooltip: { trigger: 'item', backgroundColor: t.tooltipBg, borderColor: t.tooltipBorder, textStyle: { color: t.tooltipText }, formatter: '{b}: {c} ({d}%)' },
                legend: { bottom: 0, textStyle: { color: t.textColor } },
                series: [{ type: 'pie', radius: '62%', center: ['50%','42%'], data: this.analytics.devices.map((d,i) => ({ name: d.name, value: d.value, itemStyle: { color: colors[i % colors.length] } })), label: { color: t.textColor } }]
            });
        },

        initOsChart() {
            const el = this.$refs.osChart; if (!el || !this.analytics.os) return;
            this.createBarChart(el, 'os', this.analytics.os, 'value', '#8b5cf6', '#6366f1');
        },

        initGeoDetailChart() {
            const el = this.$refs.geoDetailChart; if (!el || !this.analytics.countries) return;
            this.createBarChart(el, 'geoDetail', this.analytics.countries, 'clicks', '#3b82f6', '#0ea5e9');
        },

        initRegionChart() {
            const el = this.$refs.regionChart; if (!el || !this.analytics.regions) return;
            this.createBarChart(el, 'region', this.analytics.regions, 'clicks', '#10b981', '#059669');
        },

        initCityChart() {
            const el = this.$refs.cityChart; if (!el || !this.analytics.cities) return;
            this.createBarChart(el, 'city', this.analytics.cities, 'clicks', '#f59e0b', '#d97706');
        },

        initBrowserChart() {
            const el = this.$refs.browserChart; if (!el || !this.analytics.browsers) return;
            const t = this.getTheme();
            const colors = { Chrome:'#3b82f6', Safari:'#10b981', Firefox:'#f59e0b', Edge:'#8b5cf6', Opera:'#ef4444', Other:'#6b6e82' };
            this.charts.browser = echarts.init(el);
            this.charts.browser.setOption({
                tooltip: { trigger: 'item', backgroundColor: t.tooltipBg, borderColor: t.tooltipBorder, textStyle: { color: t.tooltipText }, formatter: '{b}: {c} ({d}%)' },
                legend: { bottom: 0, textStyle: { color: t.textColor } },
                series: [{ type: 'pie', radius: ['40%','70%'], center: ['50%','42%'], avoidLabelOverlap: false, label: { show: false }, emphasis: { label: { show: true, fontSize: 14, fontWeight: 'bold', color: t.textColor } }, data: this.analytics.browsers.map(d => ({ name: d.name, value: d.value, itemStyle: { color: colors[d.name] || '#6b6e82' } })) }]
            });
        },

        initUtmCharts() {
            const t = this.getTheme();
            if (this.$refs.utmSourceChart && this.analytics.utm?.sources)
                this.createBarChart(this.$refs.utmSourceChart, 'utmSource', this.analytics.utm.sources, 'value', '#3b82f6', '#2563eb');
            if (this.$refs.utmMediumChart && this.analytics.utm?.mediums)
                this.createBarChart(this.$refs.utmMediumChart, 'utmMedium', this.analytics.utm.mediums, 'value', '#10b981', '#059669');
            if (this.$refs.utmCampaignChart && this.analytics.utm?.campaigns)
                this.createBarChart(this.$refs.utmCampaignChart, 'utmCampaign', this.analytics.utm.campaigns, 'value', '#8b5cf6', '#6366f1');
        },

        createBarChart(el, key, data, valueKey, c1, c2) {
            if (!el || !data || !data.length) return;
            const t = this.getTheme();
            const sorted = [...data].sort((a,b) => (a[valueKey]||a.clicks||0) - (b[valueKey]||b.clicks||0)).slice(-10);
            const valFn = (d) => d[valueKey] !== undefined ? d[valueKey] : (d.clicks || d.value || 0);
            this.charts[key] = echarts.init(el);
            this.charts[key].setOption({
                tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' }, backgroundColor: t.tooltipBg, borderColor: t.tooltipBorder, textStyle: { color: t.tooltipText } },
                grid: { left: '3%', right: '10%', bottom: '3%', top: '3%', containLabel: true },
                xAxis: { type: 'value', axisLine: { lineStyle: { color: t.axisLine } }, axisLabel: { color: t.textColor }, splitLine: { lineStyle: { color: t.splitLine } } },
                yAxis: { type: 'category', data: sorted.map(d => d.name), axisLine: { lineStyle: { color: t.axisLine } }, axisLabel: { color: t.textColor, fontSize: 11 } },
                series: [{ type: 'bar', data: sorted.map(valFn), itemStyle: { color: new echarts.graphic.LinearGradient(0,0,1,0,[{offset:0,color:c1},{offset:1,color:c2}]), borderRadius: [0,6,6,0] }, barWidth: '60%', label: { show: true, position: 'right', color: t.textColor, fontSize: 11 } }]
            });
        },

        resizeCharts() { Object.values(this.charts).forEach(c => { if (c) c.resize(); }); },
        disposeCharts() { Object.values(this.charts).forEach(c => { if (c) c.dispose(); }); this.charts = {}; },

        /* ===== Helpers ===== */
        copyTargetUrl() {
            if (!this.smartlink?.target_url) return;
            navigator.clipboard.writeText(this.smartlink.target_url)
                .then(() => this.showNotification('Copied', 'Target URL copied to clipboard', 'success'))
                .catch(() => this.showNotification('Error', 'Failed to copy URL', 'error'));
        },
        openTargetUrl() { if (this.smartlink?.target_url) window.open(this.smartlink.target_url, '_blank'); },
        exportClicksCsv() {
            if (!this.filteredClicks.length) return;
            const headers = ['Time','Country','City','Browser','OS','Device','Brand','Unique','Bot','IP'];
            const rows = this.filteredClicks.map(c => [c.click_timestamp, c.country_name, c.city_name, c.browser_name, c.os_name, c.device_type, c.device_brand, c.is_unique?'Yes':'No', c.is_bot?'Yes':'No', c.ip_address]);
            const csv = [headers, ...rows].map(r => r.map(v => `"${v||''}"`).join(',')).join('\n');
            const blob = new Blob([csv], { type: 'text/csv' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a'); a.href = url; a.download = `clicks-${this.smartlink?.slug||'export'}.csv`; a.click();
            URL.revokeObjectURL(url);
        },
        formatNumber(n) { return new Intl.NumberFormat('en-US').format(n || 0); },
        formatDateTime(dt) {
            if (!dt) return 'N/A';
            const d = new Date(dt);
            if (isNaN(d)) return dt;
            return d.toLocaleString('en-US', { month:'short', day:'numeric', year:'numeric', hour:'2-digit', minute:'2-digit' });
        },
        maskIp(ip) { if (!ip) return 'N/A'; const p = ip.split('.'); return p.length === 4 ? `${p[0]}.${p[1]}.xxx.xxx` : ip; },
        deviceIcon(d) { return { desktop:'fa-desktop', mobile:'fa-mobile-alt', tablet:'fa-tablet-alt', bot:'fa-robot' }[d] || 'fa-question-circle'; },
        actionTagType(type) {
            return { add_list:'success', remove_list:'danger', add_tag:'success', remove_tag:'danger', redirect:'primary', trigger_automation:'warning', send_email:'info', log_event:'info' }[type] || 'info';
        },

        /* ===== Dummy Data ===== */
        generateDummyAnalytics() {
            const tc = 1245, uc = 678, bc = 62;
            const trend = [];
            for (let i = 29; i >= 0; i--) {
                const d = new Date(); d.setDate(d.getDate() - i);
                trend.push({ date: d.toISOString().split('T')[0], label: d.toLocaleDateString('en-US',{month:'short',day:'numeric'}), clicks: Math.floor(Math.random()*60)+20, unique: Math.floor(Math.random()*35)+10, bot: Math.floor(Math.random()*5) });
            }
            return {
                summary: { total_clicks: tc, unique_clicks: uc, bot_clicks: bc, unique_rate: ((uc/tc)*100).toFixed(1), bot_rate: ((bc/tc)*100).toFixed(1), avg_response_time: Math.floor(Math.random()*100)+80, top_country:'United States', top_device:'Desktop', top_browser:'Chrome', top_os:'Windows' },
                trend,
                devices: [ {name:'Desktop',value:520}, {name:'Mobile',value:410}, {name:'Tablet',value:153}, {name:'Bot',value:62} ],
                countries: [ {name:'United States',code:'US',clicks:450}, {name:'India',code:'IN',clicks:280}, {name:'United Kingdom',code:'GB',clicks:180}, {name:'Germany',code:'DE',clicks:120}, {name:'Canada',code:'CA',clicks:85}, {name:'Australia',code:'AU',clicks:65}, {name:'France',code:'FR',clicks:45}, {name:'Other',code:'XX',clicks:20} ],
                browsers: [ {name:'Chrome',value:580,percentage:46.6}, {name:'Safari',value:280,percentage:22.5}, {name:'Firefox',value:150,percentage:12.0}, {name:'Edge',value:120,percentage:9.6}, {name:'Opera',value:55,percentage:4.4}, {name:'Other',value:60,percentage:4.8} ],
                os: [ {name:'Windows',value:450}, {name:'Android',value:320}, {name:'iOS',value:220}, {name:'macOS',value:150}, {name:'Linux',value:65}, {name:'Other',value:40} ],
                device_brands: [ {name:'Apple',value:320}, {name:'Samsung',value:250}, {name:'Dell',value:180}, {name:'HP',value:150}, {name:'Lenovo',value:120}, {name:'Xiaomi',value:100} ],
                regions: [ {name:'California',clicks:180}, {name:'Texas',clicks:120}, {name:'Maharashtra',clicks:110}, {name:'New York',clicks:95}, {name:'Ontario',clicks:70}, {name:'Bavaria',clicks:60} ],
                cities: [ {name:'San Francisco',clicks:95}, {name:'Mumbai',clicks:80}, {name:'New York',clicks:75}, {name:'London',clicks:65}, {name:'Toronto',clicks:50}, {name:'Berlin',clicks:45} ],
                utm: {
                    sources: [ {name:'newsletter',value:450}, {name:'facebook',value:280}, {name:'twitter',value:180}, {name:'google',value:150}, {name:'direct',value:185} ],
                    mediums: [ {name:'email',value:680}, {name:'social',value:280}, {name:'cpc',value:150}, {name:'organic',value:100}, {name:'referral',value:35} ],
                    campaigns: [ {name:'black-friday-2026',value:320}, {name:'summer-sale',value:280}, {name:'webinar-promo',value:200}, {name:'ebook-launch',value:150}, {name:'holiday-special',value:95} ]
                }
            };
        },

        generateDummyClicks() {
            const clicks = [];
            const countries = [ {name:'United States',code:'US',city:'San Francisco'}, {name:'India',code:'IN',city:'Mumbai'}, {name:'United Kingdom',code:'GB',city:'London'}, {name:'Germany',code:'DE',city:'Berlin'}, {name:'Canada',code:'CA',city:'Toronto'}, {name:'Australia',code:'AU',city:'Sydney'}, {name:'France',code:'FR',city:'Paris'} ];
            const browsers = ['Chrome','Safari','Firefox','Edge'];
            const oses = ['Windows','macOS','Android','iOS','Linux'];
            const devices = ['desktop','mobile','tablet'];
            const brands = ['Apple','Samsung','Dell','HP','Lenovo','Xiaomi'];
            for (let i = 1; i <= 50; i++) {
                const co = countries[Math.floor(Math.random()*countries.length)];
                const d = new Date(); d.setMinutes(d.getMinutes() - i * 37);
                clicks.push({
                    id: i, click_timestamp: d.toISOString().replace('T',' ').substring(0,19),
                    country_name: co.name, country_code: co.code, city_name: co.city,
                    browser_name: browsers[Math.floor(Math.random()*browsers.length)], browser_version: '1'+Math.floor(Math.random()*9)+'.0',
                    os_name: oses[Math.floor(Math.random()*oses.length)], os_version: '1'+Math.floor(Math.random()*9),
                    device_type: devices[Math.floor(Math.random()*devices.length)], device_brand: brands[Math.floor(Math.random()*brands.length)],
                    is_unique: Math.random()>0.4?1:0, is_bot: Math.random()>0.95?1:0,
                    ip_address: `${Math.floor(Math.random()*255)}.${Math.floor(Math.random()*255)}.${Math.floor(Math.random()*255)}.${Math.floor(Math.random()*255)}`,
                    referer_url: 'https://mail.google.com', response_time_ms: Math.floor(Math.random()*200)+50,
                    utm_source: 'newsletter', utm_medium: 'email', utm_campaign: 'black-friday-2026', action_execution_status: 'success'
                });
            }
            return clicks;
        }
    },

    template: `
    <el-drawer :model-value="visible" @update:model-value="handleDrawerUpdate" :size="drawerSize" direction="rtl" :with-header="false" class="cpslan_drawer" :close-on-click-modal="true" >
        <div class="cpslan_container" v-if="smartlink">
            <!-- ===== Header ===== -->
            <div class="cpslan_header">
                <div class="cpslan_header_left">
                    <div class="cpslan_avatar" :style="{ background: smartlink.color || 'var(--cprtdb-primary-light)', color: smartlink.color ? '#fff' : 'var(--cprtdb-primary)' }">
                        <i class="fas" :class="linkIcon"></i>
                    </div>
                    <div class="cpslan_header_info">
                        <h2 class="cpslan_title">{{ smartlink.title }}</h2>
                        <div class="cpslan_meta">
                            <span class="cpslan_meta_slug"><i class="fas fa-link"></i>/{{ smartlink.slug }}</span>
                            <el-tag :type="statusTagType" size="small" effect="light">{{ smartlink.status }}</el-tag>
                            <el-tag size="small" effect="plain" type="info">{{ smartlink.link_type }}</el-tag>
                            <span class="cpslan_meta_date"><i class="far fa-clock"></i>{{ formatDateTime(smartlink.created_at) }}</span>
                        </div>
                    </div>
                </div>
                <div class="cpslan_header_right">
                  <!--  <el-tooltip content="Toggle Live / Demo data" placement="bottom">
                        <div class="cpslan_data_toggle">
                            <span class="cpslan_toggle_label" :class="{ active: !use_real_data }">DEMO</span>
                            <el-switch v-model="use_real_data" size="small" @change="loadData" />
                            <span class="cpslan_toggle_label" :class="{ active: use_real_data }">LIVE</span>
                        </div>
                    </el-tooltip> -->
                    <el-select v-model="dateRange" size="small" style="width:130px">
                        <el-option label="Last 7 Days" value="7"></el-option>
                        <el-option label="Last 30 Days" value="30"></el-option>
                        <el-option label="Last 90 Days" value="90"></el-option>
                        <el-option label="All Time" value="all"></el-option>
                    </el-select>
                    <el-tooltip content="Refresh" placement="bottom">
                        <el-button circle size="small" @click="loadData" :loading="loading"><i class="fas fa-sync-alt"></i></el-button>
                    </el-tooltip>
                    <el-tooltip content="Close" placement="bottom">
                        <el-button circle size="small" @click="handleDrawerUpdate(false)"><i class="fas fa-times"></i></el-button>
                    </el-tooltip>
                </div>
            </div>

            <!-- ===== Body ===== -->
            <div class="cpslan_body">
                <!-- Sidebar -->
                <aside class="cpslan_sidebar">
                    <el-menu :default-active="activeTab" @select="activeTab = $event" class="cpslan_menu">
                        <el-menu-item index="overview"><i class="fas fa-chart-pie"></i><span>Overview</span></el-menu-item>
                        <el-menu-item index="clicks"><i class="fas fa-mouse-pointer"></i><span>Recent Clicks</span><el-badge v-if="recentClicks.length" :value="recentClicks.length" :max="999" class="cpslan_badge"/></el-menu-item>
                        <el-menu-item index="devices"><i class="fas fa-laptop"></i><span>Devices</span></el-menu-item>
                        <el-menu-item index="geo"><i class="fas fa-globe-americas"></i><span>Geography</span></el-menu-item>
                        <el-menu-item index="browsers"><i class="fab fa-chrome"></i><span>Browsers</span></el-menu-item>
                        <el-menu-item index="utm"><i class="fas fa-tags"></i><span>UTM Analytics</span></el-menu-item>
                        <el-menu-item index="info"><i class="fas fa-info-circle"></i><span>Link Info</span></el-menu-item>
                    </el-menu>
                    <div class="cpslan_sidebar_footer">
                        <label class="cpslan_target_label">Target URL</label>
                        <div class="cpslan_target_url">{{ smartlink.target_url }}</div>
                        <div class="cpslan_target_actions">
                            <el-button size="small" @click="copyTargetUrl"><i class="fas fa-copy"></i>Copy</el-button>
                            <el-button size="small" type="primary" plain @click="openTargetUrl"><i class="fas fa-external-link-alt"></i>Open</el-button>
                        </div>
                    </div>
                </aside>

                <!-- Main -->
                <main class="cpslan_main">
                    <el-scrollbar class="cpslan_scrollbar">
                        <!-- Loading -->
                        <div v-if="loading" class="cpslan_loading">
                            <div class="cpslan_skeleton_stats">
                                <el-skeleton-item v-for="i in 6" :key="i" variant="rect" style="height:88px;border-radius:14px"/>
                            </div>
                            <el-skeleton-item variant="rect" style="height:300px;border-radius:14px;margin-top:16px"/>
                            <div class="cpslan_skeleton_grid">
                                <el-skeleton-item variant="rect" style="height:260px;border-radius:14px"/>
                                <el-skeleton-item variant="rect" style="height:260px;border-radius:14px"/>
                            </div>
                        </div>

                        <!-- Empty -->
                        <div v-else-if="!analytics" class="cpslan_empty">
                            <div class="cpslan_empty_icon"><i class="fas fa-chart-bar"></i></div>
                            <h3>No Analytics Data</h3>
                            <p>No tracking data is available for this smart link yet. Once visitors start clicking your link, analytics data will appear here.</p>
                            <el-button v-if="!use_real_data" type="primary" round @click="loadData"><i class="fas fa-flask"></i> Load Demo Data</el-button>
                        </div>

                        <!-- ===== Content ===== -->
                        <template v-else>
                            <!-- OVERVIEW -->
                            <div v-show="activeTab === 'overview'" class="cpslan_tab">
                                <div class="cpslan_stats_grid">
                                    <div v-for="s in statCards" :key="s.label" class="cpslan_stat_card">
                                        <div class="cpslan_stat_icon" :style="{background:s.bg,color:s.color}"><i class="fas" :class="s.icon"></i></div>
                                        <div class="cpslan_stat_body">
                                            <div class="cpslan_stat_value">{{ s.value }}</div>
                                            <div class="cpslan_stat_label">{{ s.label }}</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="cpslan_chart_card">
                                    <div class="cpslan_chart_header"><h3><i class="fas fa-chart-line"></i>Clicks Over Time</h3></div>
                                    <div ref="trendChart" class="cpslan_chart" style="height:300px"></div>
                                </div>
                                <div class="cpslan_chart_grid">
                                    <div class="cpslan_chart_card">
                                        <div class="cpslan_chart_header"><h3><i class="fas fa-desktop"></i>Device Breakdown</h3></div>
                                        <div ref="deviceChart" class="cpslan_chart" style="height:260px"></div>
                                    </div>
                                    <div class="cpslan_chart_card">
                                        <div class="cpslan_chart_header"><h3><i class="fas fa-globe"></i>Top Countries</h3></div>
                                        <div ref="geoChart" class="cpslan_chart" style="height:260px"></div>
                                    </div>
                                </div>
                                <div class="cpslan_chart_card">
                                    <div class="cpslan_chart_header"><h3><i class="fab fa-chrome"></i>Browser Breakdown</h3></div>
                                    <div class="cpslan_progress_list">
                                        <div v-for="(b,i) in analytics.browsers" :key="b.name" class="cpslan_progress_item">
                                            <span class="cpslan_progress_name">{{ b.name }}</span>
                                            <div class="cpslan_progress_bar">
                                                <div class="cpslan_progress_fill" :style="{width:b.percentage+'%',background:['#3b82f6','#10b981','#f59e0b','#8b5cf6','#ef4444','#6b6e82'][i%6]}"></div>
                                            </div>
                                            <span class="cpslan_progress_value">{{ b.value }} <small>({{ b.percentage }}%)</small></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- CLICKS -->
                            <div v-show="activeTab === 'clicks'" class="cpslan_tab">
                                <div class="cpslan_table_card">
                                    <div class="cpslan_table_header">
                                        <h3><i class="fas fa-list"></i>Recent Clicks <span class="cpslan_count">({{ filteredClicks.length }})</span></h3>
                                        <div class="cpslan_table_actions">
                                            <el-input v-model="clicksSearch" placeholder="Search..." size="small" clearable style="width:180px">
                                                <template #prefix><i class="fas fa-search"></i></template>
                                            </el-input>
                                            <el-button size="small" @click="showFilters=!showFilters"><i class="fas fa-filter"></i>Filters</el-button>
                                            <el-button size="small" @click="exportClicksCsv"><i class="fas fa-download"></i>Export</el-button>
                                        </div>
                                    </div>
                                    <div v-if="showFilters" class="cpslan_filters">
                                        <el-select v-model="clickFilter.device" placeholder="Device" size="small" clearable style="width:130px">
                                            <el-option label="Desktop" value="desktop"/><el-option label="Mobile" value="mobile"/><el-option label="Tablet" value="tablet"/>
                                        </el-select>
                                        <el-select v-model="clickFilter.browser" placeholder="Browser" size="small" clearable style="width:130px">
                                            <el-option label="Chrome" value="Chrome"/><el-option label="Safari" value="Safari"/><el-option label="Firefox" value="Firefox"/><el-option label="Edge" value="Edge"/>
                                        </el-select>
                                        <el-checkbox v-model="clickFilter.bot_only">Bots only</el-checkbox>
                                        <el-button size="small" text @click="clickFilter={device:'',browser:'',bot_only:false}">Reset</el-button>
                                    </div>
                                    <el-table :data="paginatedClicks" stripe size="small" class="cpslan_table" style="width:100%">
                                        <el-table-column label="Time" width="160">
                                            <template #default="{row}"><span class="cpslan_cell_time">{{ formatDateTime(row.click_timestamp) }}</span></template>
                                        </el-table-column>
                                        <el-table-column label="Location" min-width="160">
                                            <template #default="{row}">
                                                <div class="cpslan_cell_loc">
                                                    <span class="cpslan_flag">{{ row.country_code }}</span>
                                                    <div><div>{{ row.country_name || 'Unknown' }}</div><small v-if="row.city_name">{{ row.city_name }}</small></div>
                                                </div>
                                            </template>
                                        </el-table-column>
                                        <el-table-column label="Device" width="110">
                                            <template #default="{row}"><div class="cpslan_cell_device"><i class="fas" :class="deviceIcon(row.device_type)"></i><span>{{ row.device_type }}</span></div></template>
                                        </el-table-column>
                                        <el-table-column label="Browser" width="120">
                                            <template #default="{row}">{{ row.browser_name }} <small v-if="row.browser_version">v{{ row.browser_version }}</small></template>
                                        </el-table-column>
                                        <el-table-column label="OS" width="100" prop="os_name"></el-table-column>
                                        <el-table-column label="Type" width="90">
                                            <template #default="{row}"><el-tag v-if="row.is_unique" type="success" size="small" effect="plain">Unique</el-tag><el-tag v-else type="info" size="small" effect="plain">Repeat</el-tag></template>
                                        </el-table-column>
                                        <el-table-column label="Bot" width="75">
                                            <template #default="{row}"><el-tag v-if="row.is_bot" type="warning" size="small">Bot</el-tag><el-tag v-else type="success" size="small" effect="plain">Human</el-tag></template>
                                        </el-table-column>
                                        <el-table-column label="IP" width="130">
                                            <template #default="{row}"><span class="cpslan_cell_ip">{{ maskIp(row.ip_address) }}</span></template>
                                        </el-table-column>
                                        <el-table-column label="Resp." width="85">
                                            <template #default="{row}"><span :class="['cpslan_cell_resp', row.response_time_ms>200?'slow':'fast']">{{ row.response_time_ms }}ms</span></template>
                                        </el-table-column>
                                    </el-table>
                                    <div class="cpslan_pagination">
                                        <el-pagination v-model:current-page="clicksCurrentPage" :page-size="clicksPageSize" :total="filteredClicks.length" layout="total, prev, pager, next" small></el-pagination>
                                    </div>
                                </div>
                            </div>

                            <!-- DEVICES -->
                            <div v-show="activeTab === 'devices'" class="cpslan_tab">
                                <div class="cpslan_chart_grid">
                                    <div class="cpslan_chart_card">
                                        <div class="cpslan_chart_header"><h3><i class="fas fa-desktop"></i>Device Types</h3></div>
                                        <div ref="devicePieChart" class="cpslan_chart" style="height:300px"></div>
                                    </div>
                                    <div class="cpslan_chart_card">
                                        <div class="cpslan_chart_header"><h3><i class="fas fa-server"></i>Operating Systems</h3></div>
                                        <div ref="osChart" class="cpslan_chart" style="height:300px"></div>
                                    </div>
                                </div>
                                <div class="cpslan_chart_card">
                                    <div class="cpslan_chart_header"><h3><i class="fas fa-mobile-alt"></i>Device Brands</h3></div>
                                    <div class="cpslan_progress_list">
                                        <div v-for="(b,i) in (analytics.device_brands||[])" :key="b.name" class="cpslan_progress_item">
                                            <span class="cpslan_progress_name">{{ b.name }}</span>
                                            <div class="cpslan_progress_bar">
                                                <div class="cpslan_progress_fill" :style="{width:(b.value/(analytics.device_brands[0]?.value||1)*100)+'%',background:['#3b82f6','#10b981','#f59e0b','#8b5cf6','#ef4444','#0ea5e9'][i%6]}"></div>
                                            </div>
                                            <span class="cpslan_progress_value">{{ b.value }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- GEOGRAPHY -->
                            <div v-show="activeTab === 'geo'" class="cpslan_tab">
                                <div class="cpslan_chart_card">
                                    <div class="cpslan_chart_header"><h3><i class="fas fa-globe-americas"></i>Top Countries</h3></div>
                                    <div ref="geoDetailChart" class="cpslan_chart" style="height:400px"></div>
                                </div>
                                <div class="cpslan_chart_grid">
                                    <div class="cpslan_chart_card">
                                        <div class="cpslan_chart_header"><h3><i class="fas fa-map"></i>Top Regions</h3></div>
                                        <div ref="regionChart" class="cpslan_chart" style="height:300px"></div>
                                    </div>
                                    <div class="cpslan_chart_card">
                                        <div class="cpslan_chart_header"><h3><i class="fas fa-city"></i>Top Cities</h3></div>
                                        <div ref="cityChart" class="cpslan_chart" style="height:300px"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- BROWSERS -->
                            <div v-show="activeTab === 'browsers'" class="cpslan_tab">
                                <div class="cpslan_chart_card">
                                    <div class="cpslan_chart_header"><h3><i class="fab fa-chrome"></i>Browser Distribution</h3></div>
                                    <div ref="browserChart" class="cpslan_chart" style="height:350px"></div>
                                </div>
                                <div class="cpslan_chart_card">
                                    <div class="cpslan_chart_header"><h3><i class="fas fa-list-ul"></i>Detailed Breakdown</h3></div>
                                    <div class="cpslan_progress_list">
                                        <div v-for="(b,i) in analytics.browsers" :key="b.name" class="cpslan_progress_item">
                                            <span class="cpslan_progress_name">{{ b.name }}</span>
                                            <div class="cpslan_progress_bar">
                                                <div class="cpslan_progress_fill" :style="{width:b.percentage+'%',background:['#3b82f6','#10b981','#f59e0b','#8b5cf6','#ef4444','#6b6e82'][i%6]}"></div>
                                            </div>
                                            <span class="cpslan_progress_value">{{ b.value }} <small>({{ b.percentage }}%)</small></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- UTM -->
                            <div v-show="activeTab === 'utm'" class="cpslan_tab">
                                <div class="cpslan_chart_grid">
                                    <div class="cpslan_chart_card">
                                        <div class="cpslan_chart_header"><h3><i class="fas fa-bullhorn"></i>UTM Sources</h3></div>
                                        <div ref="utmSourceChart" class="cpslan_chart" style="height:300px"></div>
                                    </div>
                                    <div class="cpslan_chart_card">
                                        <div class="cpslan_chart_header"><h3><i class="fas fa-share-alt"></i>UTM Mediums</h3></div>
                                        <div ref="utmMediumChart" class="cpslan_chart" style="height:300px"></div>
                                    </div>
                                </div>
                                <div class="cpslan_chart_card">
                                    <div class="cpslan_chart_header"><h3><i class="fas fa-tags"></i>UTM Campaigns</h3></div>
                                    <div ref="utmCampaignChart" class="cpslan_chart" style="height:300px"></div>
                                </div>
                            </div>

                            <!-- LINK INFO -->
                            <div v-show="activeTab === 'info'" class="cpslan_tab">
                                <div class="cpslan_info_grid">
                                    <div class="cpslan_info_card">
                                        <h3 class="cpslan_info_title"><i class="fas fa-info-circle"></i>Basic Information</h3>
                                        <el-descriptions :column="2" border size="small">
                                            <el-descriptions-item label="Title">{{ smartlink.title }}</el-descriptions-item>
                                            <el-descriptions-item label="Slug">{{ smartlink.slug }}</el-descriptions-item>
                                            <el-descriptions-item label="Link Type">{{ smartlink.link_type }}</el-descriptions-item>
                                            <el-descriptions-item label="Status"><el-tag :type="statusTagType" size="small">{{ smartlink.status }}</el-tag></el-descriptions-item>
                                            <el-descriptions-item label="Target URL" :span="2"><a :href="smartlink.target_url" target="_blank" class="cpslan_link_url">{{ smartlink.target_url }}</a></el-descriptions-item>
                                            <el-descriptions-item label="Created">{{ formatDateTime(smartlink.created_at) }}</el-descriptions-item>
                                            <el-descriptions-item label="Updated">{{ formatDateTime(smartlink.updated_at) }}</el-descriptions-item>
                                        </el-descriptions>
                                    </div>
                                    <div class="cpslan_info_card">
                                        <h3 class="cpslan_info_title"><i class="fas fa-cog"></i>Configuration</h3>
                                        <el-descriptions :column="2" border size="small">
                                            <el-descriptions-item label="Campaign ID">{{ smartlink.campaign_id || 'N/A' }}</el-descriptions-item>
                                            <el-descriptions-item label="Is Automation"><el-tag :type="smartlink.is_automation?'success':'info'" size="small">{{ smartlink.is_automation ? 'Yes' : 'No' }}</el-tag></el-descriptions-item>
                                            <el-descriptions-item label="Automation ID">{{ smartlink.automation_id || 'N/A' }}</el-descriptions-item>
                                            <el-descriptions-item label="Allow Multiple"><el-tag :type="smartlink.allow_multiple_clicks?'success':'warning'" size="small">{{ smartlink.allow_multiple_clicks ? 'Yes' : 'No' }}</el-tag></el-descriptions-item>
                                            <el-descriptions-item label="Expires At">{{ smartlink.expires_at ? formatDateTime(smartlink.expires_at) : 'Never' }}</el-descriptions-item>
                                            <el-descriptions-item label="Created By">{{ smartlink.created_by || 'N/A' }}</el-descriptions-item>
                                        </el-descriptions>
                                    </div>
                                    <div class="cpslan_info_card">
                                        <h3 class="cpslan_info_title"><i class="fas fa-bolt"></i>Actions</h3>
                                        <div v-if="parsedActions.length" class="cpslan_actions_list">
                                            <div v-for="(action,i) in parsedActions" :key="i" class="cpslan_action_item">
                                                <el-tag size="small" :type="actionTagType(action.type||action.action)">{{ action.type || action.action }}</el-tag>
                                                <span v-if="action.value||action.target" class="cpslan_action_val">{{ action.value || action.target }}</span>
                                            </div>
                                        </div>
                                        <el-empty v-else description="No actions configured" :image-size="60"></el-empty>
                                    </div>
                                    <div class="cpslan_info_card">
                                        <h3 class="cpslan_info_title"><i class="fas fa-chart-bar"></i>Cached Statistics</h3>
                                        <el-descriptions :column="2" border size="small">
                                            <el-descriptions-item label="Cached Total Clicks">{{ formatNumber(smartlink.cached_total_clicks) }}</el-descriptions-item>
                                            <el-descriptions-item label="Cached Unique Clicks">{{ formatNumber(smartlink.cached_unique_clicks) }}</el-descriptions-item>
                                        </el-descriptions>
                                    </div>
                                    <div v-if="smartlink.notes" class="cpslan_info_card">
                                        <h3 class="cpslan_info_title"><i class="fas fa-sticky-note"></i>Notes</h3>
                                        <div class="cpslan_notes">{{ smartlink.notes }}</div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </el-scrollbar>
                </main>
            </div>
        </div>
    </el-drawer>
    `
};

/* ============================================================
   MAIN COMPONENT: Smart Links Manager (Element Plus Enhanced)
   ============================================================ */
const SmartLinksManager = {
    name: 'SmartLinksManager',
    components: { SmartLinkEditDialog, SmartLinkAnalyticsDialog },

    data() {
        return {
            /* ========== CONFIGURATION ========== */
            use_real_data: true, // Set to true to fetch from server via AJAX
            siteUrl: window.location.origin,

            /* ========== STATE ========== */
            loading: false,
            smartlinks: [],
            totalCount: 0,

            editingSmartLinkId: null,  // ADD THIS LINE



            currentPage: 1,
            pageSize: 10,
            searchQuery: '',
            searchDebounce: null,
            statusFilter: '',
            typeFilter: '',
            sortBy: 'created_at',
            sortOrder: 'desc',
            selectedRows: [], // Stores IDs of selected rows
            expandedRows: [], // Stores IDs of expanded rows
            copiedItems: {},

            /* ========== DIALOGS ========== */
            editDialogVisible: false,
            analyticsDialogVisible: false,
            currentSmartLink: null,

            availableCampaigns: [],
            availableLists: [],
            availableTags: [],

            /* ========== STATS ========== */
            stats: {
                total_smartlinks: 0,
                total_clicks: 0,
                contact_clicks: 0,
                unique_clicks: 0,
                active_links: 0,
                avg_click_rate: 0,
                growth_smartlinks: 20,
                growth_clicks: 18.6,
                growth_contact_clicks: 12.4,
                growth_unique_clicks: 15.2,
                growth_active: 8.5,
                growth_rate: -2.3
            },

            /* ========== LINK TYPE CONFIG ========== */
            linkTypeConfig: {
                tracking:           { label: 'Tracking',           color: '#3b82f6', bg: 'rgba(59,130,246,0.1)',   icon: 'fas fa-mouse-pointer' },
                survey:             { label: 'Survey',             color: '#8b5cf6', bg: 'rgba(139,92,246,0.1)',   icon: 'fas fa-poll' },
                unsubscribe:        { label: 'Unsubscribe',        color: '#ef4444', bg: 'rgba(239,68,68,0.1)',    icon: 'fas fa-sign-out-alt' },
                preference_center:  { label: 'Preference Center',  color: '#0ea5e9', bg: 'rgba(14,165,233,0.1)',   icon: 'fas fa-cog' },
                webinar:            { label: 'Webinar',            color: '#f59e0b', bg: 'rgba(245,158,11,0.1)',   icon: 'fas fa-video' },
                automation_trigger: { label: 'Automation',         color: '#10b981', bg: 'rgba(16,185,129,0.1)',   icon: 'fas fa-bolt' },
                custom:             { label: 'Custom',             color: '#64748b', bg: 'rgba(100,116,139,0.1)',  icon: 'fas fa-star' }
            },

            statusConfig: {
                active:   { color: '#10b981', bg: 'rgba(16,185,129,0.1)',   dot: '#10b981' },
                paused:   { color: '#f59e0b', bg: 'rgba(245,158,11,0.1)',   dot: '#f59e0b' },
                archived: { color: '#64748b', bg: 'rgba(100,116,139,0.1)',  dot: '#64748b' },
                expired:  { color: '#ef4444', bg: 'rgba(239,68,68,0.1)',    dot: '#ef4444' }
            }
        };
    },

    computed: {
        filteredSmartLinks() {
            let result = [...this.smartlinks];

            // Search filter
            if (this.searchQuery.trim()) {
                const q = this.searchQuery.toLowerCase();
                result = result.filter(l =>
                    l.title.toLowerCase().includes(q) ||
                    l.slug.toLowerCase().includes(q) ||
                    (l.target_url && l.target_url.toLowerCase().includes(q))
                );
            }

            // Status filter
            if (this.statusFilter) {
                result = result.filter(l => l.status === this.statusFilter);
            }

            // Type filter
            if (this.typeFilter) {
                result = result.filter(l => l.link_type === this.typeFilter);
            }

            // Sorting
            result.sort((a, b) => {
                let valA = a[this.sortBy];
                let valB = b[this.sortBy];
                if (typeof valA === 'string') valA = valA.toLowerCase();
                if (typeof valB === 'string') valB = valB.toLowerCase();
                if (valA < valB) return this.sortOrder === 'asc' ? -1 : 1;
                if (valA > valB) return this.sortOrder === 'asc' ? 1 : -1;
                return 0;
            });

            return result;
        },

        paginatedSmartLinks() {
            const start = (this.currentPage - 1) * this.pageSize;
            return this.filteredSmartLinks.slice(start, start + this.pageSize);
        },

        totalPages() {
            return Math.ceil(this.filteredSmartLinks.length / this.pageSize);
        },

        hasFilters() {
            return this.searchQuery || this.statusFilter || this.typeFilter;
        },

        statsCards() {
            return [
                {
                    label: 'Total Smart Links',
                    value: this.stats.total_smartlinks,
                    growth: this.stats.growth_smartlinks,
                    icon: 'fas fa-link',
                    color: 'var(--cprtdb-primary)',
                    bg: 'var(--cprtdb-primary-light)'
                },
                {
                    label: 'Total Clicks',
                    value: this.stats.total_clicks,
                    growth: this.stats.growth_clicks,
                    icon: 'fas fa-mouse-pointer',
                    color: 'var(--cprtdb-success)',
                    bg: 'var(--cprtdb-success-light)'
                },
                {
                    label: 'Contact Clicks',
                    value: this.stats.contact_clicks,
                    growth: this.stats.growth_contact_clicks,
                    icon: 'fas fa-users',
                    color: 'var(--cprtdb-info)',
                    bg: 'var(--cprtdb-info-light)'
                },
                {
                    label: 'Unique Clicks',
                    value: this.stats.unique_clicks,
                    growth: this.stats.growth_unique_clicks,
                    icon: 'fas fa-user-check',
                    color: 'var(--cprtdb-purple)',
                    bg: 'rgba(139,92,246,0.08)'
                },
                {
                    label: 'Active Links',
                    value: this.stats.active,
                    growth: this.stats.growth_active,
                    icon: 'fas fa-bolt',
                    color: 'var(--cprtdb-warning)',
                    bg: 'var(--cprtdb-warning-light)'
                },
                {
                    label: 'Avg. Click Rate',
                    value: this.stats.avg_click_rate + '%',
                    growth: this.stats.growth_rate,
                    icon: 'fas fa-percentage',
                    color: 'var(--cprtdb-danger)',
                    bg: 'var(--cprtdb-danger-light)',
                    isPercentage: true
                }
            ];
        }
    },

    methods: {
        /* ========== DATA LOADING ========== */
        loadData() {
            if (this.use_real_data) {
                this.fetchSmartLinks();
            } else {
                this.loadDummyData();
            }
        },

        fetchSmartLinks() {
            this.loading = true;
            const formData = new FormData();
            formData.append('action', 'ccspmailer_admin_action');
            formData.append('admin_action', 'get_smartlinks');
            formData.append('nonce', ccspmailer_admin.nonce);
            formData.append('search', this.searchQuery);
            formData.append('status', this.statusFilter);
            formData.append('type', this.typeFilter);
            formData.append('page', this.currentPage);
            formData.append('per_page', this.pageSize);

            fetch(ccspmailer_admin.ajax_url, {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Correctly access nested data structure from backend
                    this.smartlinks = data.data.data || [];
                    this.totalCount = data.data.total || this.smartlinks.length;

                    if (data.data.stats) {
                        this.stats = { ...this.stats, ...data.data.stats };
                    } else {
                        this.calculateStats();
                    }


                    this.availableTags = data.data.available_tags || [];
                    this.availableLists = data.data.available_lists || [];
                    this.availableCampaigns = data.data.available_campaigns || [];

                    console.log('fetched lists and tags and campaigns:', this.availableLists, this.availableTags, this.availableCampaigns);

                } else {
                    ElNotification({
                        title: 'Error',
                        message: data.data || 'Failed to fetch smart links',
                        type: 'error',
                        position: 'bottom-right',
                        duration: 3000
                    });
                    this.smartlinks = [];
                    this.totalCount = 0;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                ElNotification({
                    title: 'Error',
                    message: 'Failed to fetch smart links',
                    type: 'error',
                    position: 'bottom-right',
                    duration: 3000
                });
                this.smartlinks = [];
                this.totalCount = 0;
            })
            .finally(() => {
                this.loading = false;
            });
        },


// new methods added 24june start     //  

// Helper methods for table display
getParsedActions(row) {
    if (!row.actions) return [];
    try {
        const actions = typeof row.actions === 'string' 
            ? JSON.parse(row.actions) 
            : row.actions;
        
        // Flatten the actions structure for display
        const result = [];
        
        if (actions.add_tags?.enabled && actions.add_tags?.tag_ids?.length) {
            result.push({ type: 'add_tags', value: `${actions.add_tags.tag_ids.length} tags` });
        }
        if (actions.remove_tags?.enabled && actions.remove_tags?.tag_ids?.length) {
            result.push({ type: 'remove_tags', value: `${actions.remove_tags.tag_ids.length} tags` });
        }
        if (actions.engagement_score?.enabled) {
            result.push({ type: 'engagement_score', value: `+${actions.engagement_score.points} pts` });
        }
        if (actions.add_lists?.enabled && actions.add_lists?.list_ids?.length) {
            result.push({ type: 'add_lists', value: `${actions.add_lists.list_ids.length} lists` });
        }
        if (actions.remove_lists?.enabled && actions.remove_lists?.list_ids?.length) {
            result.push({ type: 'remove_lists', value: `${actions.remove_lists.list_ids.length} lists` });
        }
        if (actions.webhook?.enabled && actions.webhook?.url) {
            result.push({ type: 'webhook', value: 'Webhook trigger' });
        }



        return result;
    } catch (e) {
        console.error('Error parsing actions:', e);
        return [];
    }
},

getutmparams(row) {
    if (!row.actions) return {};
    // utm parameters extraction for display
        //    "utm": {
            //     "source": "winter",
            //     "medium": "sale",
            //     "campaign": "for sure",
            //     "content": "utm cont",
            //     "term": "maker"
            //   },
    try {
        const actions = typeof row.actions === 'string' 
            ? JSON.parse(row.actions) 
            : row.actions;
        return actions.utm || {};
    } catch (e) {
        console.error('Error parsing utm params:', e);
        return {};
    }
},

getActionCount(row) {
    return this.getParsedActions(row).length;
},

getActionColor(actionType) {
    const colors = {
        'add_tags': '#10b981',
        'remove_tags': '#ef4444',
        'engagement_score': '#f59e0b',
        'add_lists': '#3b82f6',
        'remove_lists': '#8b5cf6',
        'webhook': '#0ea5e9',
    };
    return colors[actionType] || '#64748b';
},

getActionIcon(actionType) {
    const icons = {
        'add_tags': 'fas fa-tag',
        'remove_tags': 'fas fa-trash',
        'engagement_score': 'fas fa-fire',
        'add_lists': 'fas fa-list',
        'remove_lists': 'fas fa-list-ul',
        'webhook': 'fas fa-satellite-dish',
    };
    return icons[actionType] || 'fas fa-bolt';
},

getSmartUrl(slug,targetUrl) {
    // return this type of smartlink url: http://127.0.0.1:8081/?ccspsl=wintercampwku6&dest=www.example.com
    return `${this.siteUrl}/?ccspsl=${slug}&dest=${encodeURIComponent(targetUrl)}`;
},

getLinkTypeStyle(linkType) {
    const config = this.linkTypeConfig[linkType];
    return config ? { color: config.color, background: config.bg } : {};
},

getStatusStyle(status) {
    const config = this.statusConfig[status];
    return config ? { color: config.color, background: config.bg } : {};
},

getUniqueRate(row) {
    if (!row.cached_total_clicks) return '0.0';
    return ((row.cached_unique_clicks / row.cached_total_clicks) * 100).toFixed(1);
},

formatNumber(num) {
    return new Intl.NumberFormat('en-US').format(num);
},

formatDate(dateStr) {
    if (!dateStr) return '—';
    const date = new Date(dateStr);
    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
},

formatDateTime(dateStr) {
    if (!dateStr || dateStr === '0000-00-00 00:00:00') return '—';
    const date = new Date(dateStr);
    return date.toLocaleString('en-US', { 
        month: 'short', 
        day: 'numeric', 
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
},

copyToClipboard(text, key) {
    navigator.clipboard.writeText(text).then(() => {
        this.copiedItems[key] = true;
        setTimeout(() => {
            this.copiedItems[key] = false;
        }, 2000);
    });
},

calculateStats() {
    // Calculate stats from current smartlinks
    this.stats.total_smartlinks = this.smartlinks.length;
    this.stats.active_links = this.smartlinks.filter(l => l.status === 'active').length;
    this.stats.total_clicks = this.smartlinks.reduce((sum, l) => sum + parseInt(l.cached_total_clicks || 0), 0);
    this.stats.unique_clicks = this.smartlinks.reduce((sum, l) => sum + parseInt(l.cached_unique_clicks || 0), 0);
},

handleSearch() {
    clearTimeout(this.searchDebounce);
    this.searchDebounce = setTimeout(() => {
        this.currentPage = 1;
        this.fetchSmartLinks();
    }, 300);
},

applyFilters() {
    this.currentPage = 1;
    this.fetchSmartLinks();
},

resetFilters() {
    this.searchQuery = '';
    this.statusFilter = '';
    this.typeFilter = '';
    this.currentPage = 1;
    this.fetchSmartLinks();
},

handleSortChange(column) {
    if (column.prop) {
        this.sortBy = column.prop;
        this.sortOrder = column.order === 'ascending' ? 'asc' : 'desc';
    }
},

handleSelectionChange(rows) {
    this.selectedRows = rows.map(row => row.id);
},

handleExpandChange(row, expandedRows) {
    this.expandedRows = expandedRows.map(r => r.id);
},

handlePageChange(page) {
    this.currentPage = page;
    this.fetchSmartLinks();
},

handlePageSizeChange(size) {
    this.pageSize = size;
    this.currentPage = 1;
    this.fetchSmartLinks();
},

handleDelete(row) {
    ElMessageBox.confirm(
        `Delete "${row.title}"? This action cannot be undone.`,
        'Confirm Delete',
        { confirmButtonText: 'Delete', cancelButtonText: 'Cancel', type: 'warning', confirmButtonClass: 'el-button--danger' }
    ).then(() => {
        this.deleteSmartLinkAjax(row.id);
    }).catch(() => {});
},

deleteSmartLinkAjax(id) {
    const formData = new FormData();
    formData.append('action', 'ccspmailer_admin_action');
    formData.append('admin_action', 'delete_smartlink');
    formData.append('nonce', ccspmailer_admin.nonce);
    formData.append('id', id);

    fetch(ccspmailer_admin.ajax_url, {
        method: 'POST',
        credentials: 'same-origin',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            this.smartlinks = this.smartlinks.filter(l => l.id != id);
            this.totalCount = this.smartlinks.length;
            this.calculateStats();
            ElNotification({
                title: 'Deleted',
                message: 'Smart link deleted successfully',
                type: 'success',
                position: 'bottom-right',
                duration: 2000
            });
        }
    })
    .catch(error => console.error('Error:', error));
},

handleAnalytics(row) {
    this.currentSmartLink = row;
    this.analyticsDialogVisible = true;
},

handleSaveEdit(data) {
    if (this.editingSmartLinkId) {
        // Update existing
        const idx = this.smartlinks.findIndex(l => l.id == this.editingSmartLinkId);
        if (idx > -1) {
            this.smartlinks[idx] = { ...this.smartlinks[idx], ...data };
        }
    } else {
        // Add new
        this.smartlinks.unshift(data);
    }
    this.totalCount = this.smartlinks.length;
    this.calculateStats();
    this.editDialogVisible = false;
    this.fetchSmartLinks(); // Refresh data from server
    ElNotification({
        title: 'Success',
        message: 'Smart link saved successfully from manager',
        type: 'success',
        position: 'bottom-right',
        duration: 5000
    });
},

handleBulkDelete() {
    if (this.selectedRows.length === 0) return;
    ElMessageBox.confirm(
        `Delete ${this.selectedRows.length} smart link(s)? This action cannot be undone.`,
        'Bulk Delete',
        { confirmButtonText: 'Delete All', cancelButtonText: 'Cancel', type: 'warning', confirmButtonClass: 'el-button--danger' }
    ).then(() => {
        const formData = new FormData();
        formData.append('action', 'ccspmailer_admin_action');
        formData.append('admin_action', 'bulk_delete_smartlinks');
        formData.append('nonce', ccspmailer_admin.nonce);
        formData.append('ids', JSON.stringify(this.selectedRows));

        fetch(ccspmailer_admin.ajax_url, {
            method: 'POST',
            credentials: 'same-origin',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                this.smartlinks = this.smartlinks.filter(l => !this.selectedRows.includes(l.id));
                this.totalCount = this.smartlinks.length;
                this.calculateStats();
                this.selectedRows = [];
                ElNotification({
                    title: 'Success',
                    message: `${data.deleted_count} smart link(s) deleted`,
                    type: 'success',
                    position: 'bottom-right',
                    duration: 2000
                });
            }
        })
        .catch(err => console.error(err));
    }).catch(() => {});
},

toggleRealData() {
    this.use_real_data = !this.use_real_data;
    this.currentPage = 1;
    this.selectedRows = [];
    this.loadData();
},

exportCSV() {
    const headers = ['Title', 'Smart URL', 'Target URL', 'Type', 'Status', 'Total Clicks', 'Unique Clicks', 'Created'];
    const rows = this.filteredSmartLinks.map(l => [
        `"${l.title}"`,
        `"${this.getSmartUrl(l.slug, l.target_url)}"`,
        `"${l.target_url}"`,
        l.link_type,
        l.status,
        l.cached_total_clicks,
        l.cached_unique_clicks,
        this.formatDate(l.created_at)
    ]);
    const csv = [headers.join(','), ...rows.map(r => r.join(','))].join('\n');
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `smart-links-${new Date().toISOString().slice(0,10)}.csv`;
    a.click();
    URL.revokeObjectURL(url);
},




// new methods added 24 une ends 

        loadDummyData() {
            this.loading = true;
            // Simulate async loading
            setTimeout(() => {
                this.smartlinks = [
                    {
                        id: 1, title: 'Summer Sale 2025 - Pricing CTA', slug: 'Jv2ti4g4qH',
                        link_type: 'tracking', target_url: 'https://example.com/summer-sale/pricing',
                        campaign_id: 5, is_automation: 1, automation_id: 3, status: 'active',
                        actions: JSON.stringify([
                            { type: 'add_tag', value: 'interested-in-sale' },
                            { type: 'add_list', value: 'Summer 2025 Promo' },
                            { type: 'trigger_automation', value: '3' }
                        ]),
                        notes: 'Main pricing CTA for summer sale email campaign',
                        color: '#3b82f6', allow_multiple_clicks: 1,
                        expires_at: '2025-09-30 23:59:59',
                        cached_total_clicks: 1842, cached_unique_clicks: 1203,
                        created_by: 1, created_at: '2025-06-15 10:30:00', updated_at: '2025-06-20 14:22:00',
                        utm_source: 'newsletter', utm_medium: 'email', utm_campaign: 'summer-sale-2025'
                    },
                    {
                        id: 2, title: 'Product Demo Registration', slug: 'Kp9Xm2vR7n',
                        link_type: 'webinar', target_url: 'https://example.com/demo/register',
                        campaign_id: 3, is_automation: 0, automation_id: null, status: 'active',
                        actions: JSON.stringify([
                            { type: 'add_tag', value: 'demo-requested' },
                            { type: 'send_email', value: 'demo-confirmation' }
                        ]),
                        notes: 'Product demo registration link',
                        color: '#f59e0b', allow_multiple_clicks: 1,
                        expires_at: null,
                        cached_total_clicks: 956, cached_unique_clicks: 712,
                        created_by: 1, created_at: '2025-06-10 09:15:00', updated_at: '2025-06-18 11:30:00',
                        utm_source: 'email', utm_medium: 'email', utm_campaign: 'product-demo-june'
                    },
                    {
                        id: 3, title: 'AI Ebook Download', slug: 'Bn5Wq8zY3x',
                        link_type: 'tracking', target_url: 'https://example.com/resources/ai-ebook.pdf',
                        campaign_id: 7, is_automation: 1, automation_id: 5, status: 'active',
                        actions: JSON.stringify([
                            { type: 'add_tag', value: 'downloaded-ai-ebook' },
                            { type: 'add_list', value: 'AI Content Subscribers' },
                            { type: 'trigger_automation', value: '5' }
                        ]),
                        notes: 'AI ebook download from nurture sequence',
                        color: '#8b5cf6', allow_multiple_clicks: 0,
                        expires_at: null,
                        cached_total_clicks: 1432, cached_unique_clicks: 1198,
                        created_by: 2, created_at: '2025-05-28 14:00:00', updated_at: '2025-06-19 16:45:00',
                        utm_source: 'automation', utm_medium: 'email', utm_campaign: 'ai-nurture-sequence'
                    },
                    {
                        id: 4, title: 'Newsletter Unsubscribe', slug: 'Un6Pb4sK2w',
                        link_type: 'unsubscribe', target_url: 'https://example.com/unsubscribe',
                        campaign_id: null, is_automation: 0, automation_id: null, status: 'active',
                        actions: JSON.stringify([
                            { type: 'remove_list', value: 'All Subscribers' },
                            { type: 'add_tag', value: 'unsubscribed' }
                        ]),
                        notes: 'Global unsubscribe link included in all emails',
                        color: '#ef4444', allow_multiple_clicks: 1,
                        expires_at: null,
                        cached_total_clicks: 89, cached_unique_clicks: 85,
                        created_by: 1, created_at: '2025-01-05 08:00:00', updated_at: '2025-06-01 10:00:00',
                        utm_source: 'email', utm_medium: 'email', utm_campaign: 'footer-unsubscribe'
                    },
                    {
                        id: 5, title: 'Black Friday Landing Page', slug: 'Cf3Rk9jL5m',
                        link_type: 'tracking', target_url: 'https://example.com/black-friday-2025',
                        campaign_id: 12, is_automation: 0, automation_id: null, status: 'paused',
                        actions: JSON.stringify([
                            { type: 'add_tag', value: 'bf-2025-interest' },
                            { type: 'redirect', value: 'https://example.com/black-friday-2025' }
                        ]),
                        notes: 'Paused - campaign not yet started. Will activate Nov 24.',
                        color: '#10b981', allow_multiple_clicks: 1,
                        expires_at: '2025-12-01 23:59:59',
                        cached_total_clicks: 0, cached_unique_clicks: 0,
                        created_by: 3, created_at: '2025-06-22 11:00:00', updated_at: '2025-06-22 11:00:00',
                        utm_source: 'newsletter', utm_medium: 'email', utm_campaign: 'black-friday-2025'
                    },
                    {
                        id: 6, title: 'Webinar Replay - Q2 Results', slug: 'Wr2Hd7fN4q',
                        link_type: 'webinar', target_url: 'https://example.com/webinars/q2-replay',
                        campaign_id: 8, is_automation: 0, automation_id: null, status: 'active',
                        actions: JSON.stringify([
                            { type: 'add_tag', value: 'watched-q2-replay' },
                            { type: 'log_event', value: 'webinar_replay_viewed' }
                        ]),
                        notes: 'Q2 results webinar replay link',
                        color: '#0ea5e9', allow_multiple_clicks: 1,
                        expires_at: '2025-08-15 23:59:59',
                        cached_total_clicks: 567, cached_unique_clicks: 421,
                        created_by: 2, created_at: '2025-06-05 13:30:00', updated_at: '2025-06-21 09:15:00',
                        utm_source: 'followup', utm_medium: 'email', utm_campaign: 'q2-webinar-replay'
                    },
                    {
                        id: 7, title: 'Preference Center Update', slug: 'Pc8Vt3gM6y',
                        link_type: 'preference_center', target_url: 'https://example.com/preferences',
                        campaign_id: null, is_automation: 0, automation_id: null, status: 'active',
                        actions: JSON.stringify([
                            { type: 'log_event', value: 'preference_center_accessed' }
                        ]),
                        notes: 'Preference center link for email footer',
                        color: '#64748b', allow_multiple_clicks: 1,
                        expires_at: null,
                        cached_total_clicks: 234, cached_unique_clicks: 198,
                        created_by: 1, created_at: '2025-03-10 10:00:00', updated_at: '2025-06-15 14:30:00',
                        utm_source: 'email', utm_medium: 'email', utm_campaign: 'preference-center'
                    },
                    {
                        id: 8, title: 'Customer Feedback Survey', slug: 'Sv4Fg1hJ9r',
                        link_type: 'survey', target_url: 'https://survey.example.com/q3-feedback',
                        campaign_id: 15, is_automation: 1, automation_id: 7, status: 'active',
                        actions: JSON.stringify([
                            { type: 'add_tag', value: 'survey-sent' },
                            { type: 'trigger_automation', value: '7' }
                        ]),
                        notes: 'Q3 customer feedback survey trigger',
                        color: '#8b5cf6', allow_multiple_clicks: 0,
                        expires_at: '2025-09-30 23:59:59',
                        cached_total_clicks: 345, cached_unique_clicks: 289,
                        created_by: 3, created_at: '2025-06-18 16:00:00', updated_at: '2025-06-22 10:30:00',
                        utm_source: 'automation', utm_medium: 'email', utm_campaign: 'q3-feedback-survey'
                    },
                    {
                        id: 9, title: 'Onboarding Video Series', slug: 'Ob3Tq6wK7z',
                        link_type: 'automation_trigger', target_url: 'https://example.com/onboarding/video-1',
                        campaign_id: null, is_automation: 1, automation_id: 2, status: 'active',
                        actions: JSON.stringify([
                            { type: 'trigger_automation', value: '2' },
                            { type: 'add_tag', value: 'onboarding-started' },
                            { type: 'send_email', value: 'onboarding-day-1' }
                        ]),
                        notes: 'Triggers onboarding automation sequence',
                        color: '#10b981', allow_multiple_clicks: 0,
                        expires_at: null,
                        cached_total_clicks: 678, cached_unique_clicks: 534,
                        created_by: 1, created_at: '2025-04-20 12:00:00', updated_at: '2025-06-20 15:45:00',
                        utm_source: 'automation', utm_medium: 'email', utm_campaign: 'onboarding-sequence'
                    },
                    {
                        id: 10, title: 'Holiday Special - End of Year', slug: 'Hl9Yb5cR2d',
                        link_type: 'tracking', target_url: 'https://example.com/holiday-special-2025',
                        campaign_id: 20, is_automation: 0, automation_id: null, status: 'archived',
                        actions: JSON.stringify([
                            { type: 'add_tag', value: 'holiday-2025' },
                            { type: 'redirect', value: 'https://example.com/holiday-special-2025' }
                        ]),
                        notes: 'Archived - holiday campaign ended',
                        color: '#f59e0b', allow_multiple_clicks: 1,
                        expires_at: '2025-01-15 23:59:59',
                        cached_total_clicks: 1599, cached_unique_clicks: 1234,
                        created_by: 2, created_at: '2024-11-15 09:00:00', updated_at: '2025-01-20 10:00:00',
                        utm_source: 'newsletter', utm_medium: 'email', utm_campaign: 'holiday-2025'
                    },
                    {
                        id: 11, title: 'Partner Program Signup', slug: 'Pp6Xn3vT8k',
                        link_type: 'custom', target_url: 'https://partners.example.com/apply',
                        campaign_id: 18, is_automation: 0, automation_id: null, status: 'active',
                        actions: JSON.stringify([
                            { type: 'add_tag', value: 'partner-interest' },
                            { type: 'add_list', value: 'Partner Program Leads' },
                            { type: 'send_email', value: 'partner-info-pack' }
                        ]),
                        notes: 'Partner program application link',
                        color: '#ec4899', allow_multiple_clicks: 1,
                        expires_at: null,
                        cached_total_clicks: 412, cached_unique_clicks: 345,
                        created_by: 3, created_at: '2025-06-01 14:00:00', updated_at: '2025-06-22 11:30:00',
                        utm_source: 'email', utm_medium: 'email', utm_campaign: 'partner-program-2025'
                    },
                    {
                        id: 12, title: 'Annual Report Download', slug: 'Ar2Kf9bW4m',
                        link_type: 'tracking', target_url: 'https://example.com/reports/annual-2024.pdf',
                        campaign_id: 22, is_automation: 1, automation_id: 9, status: 'active',
                        actions: JSON.stringify([
                            { type: 'add_tag', value: 'downloaded-annual-report' },
                            { type: 'trigger_automation', value: '9' }
                        ]),
                        notes: 'Annual report download with follow-up sequence',
                        color: '#14b8a6', allow_multiple_clicks: 1,
                        expires_at: null,
                        cached_total_clicks: 588, cached_unique_clicks: 489,
                        created_by: 1, created_at: '2025-05-15 10:00:00', updated_at: '2025-06-21 16:20:00',
                        utm_source: 'newsletter', utm_medium: 'email', utm_campaign: 'annual-report-2024'
                    }
                ];
                this.totalCount = this.smartlinks.length;
                this.calculateStats();
                this.loading = false;
            }, 800);
        },

        // calculateStats() {
        //     const links = this.smartlinks;
        //     this.stats.total_smartlinks = links.length;
        //     this.stats.total_clicks = links.reduce((sum, l) => sum + (l.cached_total_clicks || 0), 0);
        //     this.stats.unique_clicks = links.reduce((sum, l) => sum + (l.cached_unique_clicks || 0), 0);
        //     this.stats.contact_clicks = Math.floor(this.stats.unique_clicks * 0.75);
        //     this.stats.active_links = links.filter(l => l.status === 'active').length;
        //     this.stats.avg_click_rate = this.stats.total_clicks > 0
        //         ? ((this.stats.unique_clicks / this.stats.total_clicks) * 100).toFixed(1)
        //         : 0;
        // },

        /* ========== UTILITY METHODS ========== */
        // getSmartUrl(slug) {
        //     return `${this.siteUrl}/?ccspsl=${slug}`;
        // },

        // formatNumber(num) {
        //     return new Intl.NumberFormat('en-US').format(num || 0);
        // },

        // formatDate(dateStr) {
        //     if (!dateStr) return '—';
        //     const d = new Date(dateStr.replace(' ', 'T'));
        //     return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        // },

        // formatDateTime(dateStr) {
        //     if (!dateStr) return '—';
        //     const d = new Date(dateStr.replace(' ', 'T'));
        //     return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' });
        // },

        // getUniqueRate(link) {
        //     if (!link.cached_total_clicks || link.cached_total_clicks === 0) return 0;
        //     return ((link.cached_unique_clicks / link.cached_total_clicks) * 100).toFixed(1);
        // },

        // getActionCount(link) {
        //     if (!link.actions) return 0;
        //     try {
        //         const actions = typeof link.actions === 'string' ? JSON.parse(link.actions) : link.actions;
        //         return Array.isArray(actions) ? actions.length : 0;
        //     } catch (e) {
        //         return 0;
        //     }
        // },

        // getParsedActions(link) {
        //     if (!link.actions) return [];
        //     try {
        //         const actions = typeof link.actions === 'string' ? JSON.parse(link.actions) : link.actions;
        //         return Array.isArray(actions) ? actions : [];
        //     } catch (e) {
        //         return [];
        //     }
        // },

        // getActionIcon(type) {
        //     const icons = {
        //         add_tag: 'fas fa-tag',
        //         remove_tag: 'fas fa-tag',
        //         add_list: 'fas fa-list',
        //         remove_list: 'fas fa-list',
        //         redirect: 'fas fa-external-link-alt',
        //         trigger_automation: 'fas fa-bolt',
        //         send_email: 'fas fa-envelope',
        //         log_event: 'fas fa-history'
        //     };
        //     return icons[type] || 'fas fa-cog';
        // },

        // getActionColor(type) {
        //     const colors = {
        //         add_tag: '#10b981',
        //         remove_tag: '#ef4444',
        //         add_list: '#3b82f6',
        //         remove_list: '#ef4444',
        //         redirect: '#0ea5e9',
        //         trigger_automation: '#f59e0b',
        //         send_email: '#8b5cf6',
        //         log_event: '#64748b'
        //     };
        //     return colors[type] || '#64748b';
        // },

        // getLinkTypeStyle(type) {
        //     const config = this.linkTypeConfig[type] || this.linkTypeConfig.custom;
        //     return {
        //         color: config.color,
        //         background: config.bg,
        //         border: `1px solid ${config.color}30`
        //     };
        // },

        // getStatusStyle(status) {
        //     const config = this.statusConfig[status] || this.statusConfig.archived;
        //     return {
        //         color: config.color,
        //         background: config.bg,
        //         border: `1px solid ${config.color}30`
        //     };
        // },

        /* ========== COPY FUNCTIONALITY ========== */
        copyToClipboard(text, key) {
            const fallbackCopy = (str) => {
                const textarea = document.createElement('textarea');
                textarea.value = str;
                textarea.style.position = 'fixed';
                textarea.style.opacity = '0';
                document.body.appendChild(textarea);
                textarea.select();
                try {
                    document.execCommand('copy');
                } catch (e) {
                    console.error('Copy failed:', e);
                }
                document.body.removeChild(textarea);
            };

            const showSuccess = () => {
                this.copiedItems[key] = true;
                ElNotification({
                    title: 'Copied!',
                    message: 'Link copied to clipboard',
                    type: 'success',
                    position: 'bottom-right',
                    duration: 1500,
                    customClass: 'cpsmg_copy_notification'
                });
                setTimeout(() => {
                    this.copiedItems[key] = false;
                }, 2000);
            };

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(showSuccess).catch(() => {
                    fallbackCopy(text);
                    showSuccess();
                });
            } else {
                fallbackCopy(text);
                showSuccess();
            }
        },

        /* ========== TABLE EVENT HANDLERS ========== */
        handleSelectionChange(val) {
            this.selectedRows = val.map(item => item.id);
        },

        handleExpandChange(row, expandedList) {
            this.expandedRows = expandedList.map(item => item.id);
        },

        handleSortChange({ prop, order }) {
            this.sortBy = prop || 'created_at';
            this.sortOrder = order === 'ascending' ? 'asc' : 'desc';
        },

        /* ========== SEARCH & FILTERS ========== */
        handleSearch() {
            clearTimeout(this.searchDebounce);
            this.searchDebounce = setTimeout(() => {
                this.currentPage = 1;
                if (this.use_real_data) {
                    this.fetchSmartLinks();
                }
            }, 400);
        },

        applyFilters() {
            this.currentPage = 1;
            if (this.use_real_data) {
                this.fetchSmartLinks();
            }
        },

        resetFilters() {
            this.searchQuery = '';
            this.statusFilter = '';
            this.typeFilter = '';
            this.currentPage = 1;
            if (this.use_real_data) {
                this.fetchSmartLinks();
            }
        },

        /* ========== PAGINATION ========== */
        handlePageChange(page) {
            this.currentPage = page;
            if (this.use_real_data) {
                this.fetchSmartLinks();
            }
        },

        handlePageSizeChange(size) {
            this.pageSize = size;
            this.currentPage = 1;
        },

        /* ========== CRUD ACTIONS ========== */
        handleCreate() {
            this.editingSmartLinkId = null;  // null = create mode
            this.editDialogVisible = true;
           
            // this.availableTags = this.available_tags;
            // this.availableLists = this.available_lists;
            // this.availableCampaigns = this.available_campaigns;

            // console.log('Available lists, tags , campaigns being sent to the create dialog:', {
            //     campaigns: this.available_campaigns,
            //     lists: this.available_lists,
            //     tags: this.available_tags
            // });
            

        },

        handleEdit(row) {
            this.editingSmartLinkId = row.id;  // Set ID BEFORE showing dialog
            this.editDialogVisible = true;
        },

        handleAnalytics(link) {
            this.currentSmartLink = { ...link };
            this.analyticsDialogVisible = true;
        },

        handleDelete(link) {
            ElMessageBox.confirm(
                `Are you sure you want to delete "${link.title}"? This action cannot be undone.`,
                'Delete Smart Link',
                {
                    confirmButtonText: 'Delete',
                    cancelButtonText: 'Cancel',
                    type: 'warning',
                    confirmButtonClass: 'el-button--danger'
                }
            ).then(() => {
                if (this.use_real_data) {
                    this.deleteSmartLinkAjax(link.id);
                } else {
                    this.smartlinks = this.smartlinks.filter(l => l.id !== link.id);
                    this.totalCount = this.smartlinks.length;
                    this.calculateStats();
                    ElNotification({
                        title: 'Deleted',
                        message: 'Smart link deleted successfully',
                        type: 'success',
                        position: 'bottom-right',
                        duration: 2000
                    });
                }
            }).catch(() => {});
        },

        deleteSmartLinkAjax(id) {
            const formData = new FormData();
            formData.append('action', 'ccspmailer_admin_action');
            formData.append('admin_action', 'delete_smartlink');
            formData.append('nonce', ccspmailer_admin.nonce);
            formData.append('id', id);

            fetch(ccspmailer_admin.ajax_url, {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.smartlinks = this.smartlinks.filter(l => l.id !== id);
                    this.totalCount = this.smartlinks.length;
                    this.calculateStats();
                    ElNotification({
                        title: 'Deleted',
                        message: 'Smart link deleted successfully',
                        type: 'success',
                        position: 'bottom-right',
                        duration: 2000
                    });
                } else {
                    ElNotification({
                        title: 'Error',
                        message: data.data || 'Failed to delete smart link',
                        type: 'error',
                        position: 'bottom-right',
                        duration: 3000
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                ElNotification({
                    title: 'Error',
                    message: 'Failed to delete smart link',
                    type: 'error',
                    position: 'bottom-right',
                    duration: 3000
                });
            });
        },

        handleBulkDelete() {
            if (this.selectedRows.length === 0) return;
            ElMessageBox.confirm(
                `Are you sure you want to delete ${this.selectedRows.length} smart link(s)? This action cannot be undone.`,
                'Bulk Delete',
                {
                    confirmButtonText: 'Delete All',
                    cancelButtonText: 'Cancel',
                    type: 'warning',
                    confirmButtonClass: 'el-button--danger'
                }
            ).then(() => {
                if (this.use_real_data) {
                    const formData = new FormData();
                    formData.append('action', 'ccspmailer_admin_action');
                    formData.append('admin_action', 'bulk_delete_smartlinks');
                    formData.append('nonce', ccspmailer_admin.nonce);
                    formData.append('ids', JSON.stringify(this.selectedRows));

                    fetch(ccspmailer_admin.ajax_url, {
                        method: 'POST',
                        credentials: 'same-origin',
                        body: formData
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            this.smartlinks = this.smartlinks.filter(l => !this.selectedRows.includes(l.id));
                            this.totalCount = this.smartlinks.length;
                            this.calculateStats();
                            this.selectedRows = [];
                            ElNotification({ title: 'Success', message: 'Smart links deleted', type: 'success', position: 'bottom-right', duration: 2000 });
                        }
                    })
                    .catch(err => console.error(err));
                } else {
                    this.smartlinks = this.smartlinks.filter(l => !this.selectedRows.includes(l.id));
                    this.totalCount = this.smartlinks.length;
                    this.calculateStats();
                    this.selectedRows = [];
                    ElNotification({
                        title: 'Deleted',
                        message: `${this.smartlinks.length} smart links remaining`,
                        type: 'success',
                        position: 'bottom-right',
                        duration: 2000
                    });
                }
            }).catch(() => {});
        },

        handleSaveEdit(formData) {
            if (this.currentSmartLink && this.currentSmartLink.id) {
                const idx = this.smartlinks.findIndex(l => l.id === this.currentSmartLink.id);
                if (idx > -1) {
                    this.smartlinks[idx] = { ...this.smartlinks[idx], ...formData };
                }
            } else {
                const newLink = {
                    ...formData,
                    id: Math.max(...this.smartlinks.map(l => l.id), 0) + 1,
                    slug: formData.slug || Math.random().toString(36).substring(2, 12),
                    cached_total_clicks: 0,
                    cached_unique_clicks: 0,
                    created_by: 1,
                    created_at: new Date().toISOString().replace('T', ' ').substring(0, 19),
                    updated_at: new Date().toISOString().replace('T', ' ').substring(0, 19)
                };
                this.smartlinks.unshift(newLink);
            }
            this.totalCount = this.smartlinks.length;
            this.calculateStats();
            this.editDialogVisible = false;
            // refresh data from server if using real data
            if (this.use_real_data) {
                this.fetchSmartLinks();
            }
            ElNotification({
                title: 'Saved',
                message: 'Smart link saved successfully',
                type: 'success',
                position: 'bottom-right',
                duration: 2000
            });
        },

        /* ========== EXPORT ========== */
        exportCSV() {
            const headers = ['Title', 'Smart URL', 'Target URL', 'Type', 'Status', 'Total Clicks', 'Unique Clicks', 'Created At'];
            const rows = this.filteredSmartLinks.map(l => [
                `"${l.title}"`,
                `"${this.getSmartUrl(l.slug, l.target_url)}"`,
                `"${l.target_url}"`,
                l.link_type,
                l.status,
                l.cached_total_clicks,
                l.cached_unique_clicks,
                l.created_at
            ]);
            const csv = [headers.join(','), ...rows.map(r => r.join(','))].join('\n');
            const blob = new Blob([csv], { type: 'text/csv' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'smart-links-export.csv';
            a.click();
            URL.revokeObjectURL(url);
            ElNotification({
                title: 'Exported',
                message: 'CSV file downloaded',
                type: 'success',
                position: 'bottom-right',
                duration: 2000
            });
        },

        /* ========== TOGGLE REAL DATA ========== */
        toggleRealData() {
            this.use_real_data = !this.use_real_data;
            this.currentPage = 1;
            this.selectedRows = [];
            this.expandedRows = [];
            this.loadData();
        }
    },

    mounted() {
        this.loadData();
    },

    template: `
    <div class="cpsmg_manager">
        <!-- ==================== PAGE HEADER ==================== -->
        <div class="cpsmg_page_header">
            <div class="cpsmg_header_left">
                <div class="cpsmg_header_icon">
                    <i class="fas fa-link"></i>
                </div>
                <div>
                    <h1 class="cpsmg_page_title">Smart Links</h1>
                    <p class="cpsmg_page_subtitle">Create, track and manage your smart links with advanced analytics and insights.</p>
                </div>
            </div>
            <div class="cpsmg_header_right">
              <!--  <el-tooltip :content="use_real_data ? 'Currently using live server data' : 'Currently using dummy demo data'" placement="top">
                    <div class="cpsmg_data_toggle" @click="toggleRealData">
                        <span class="cpsmg_toggle_dot" :class="{ live: use_real_data }"></span>
                        <span class="cpsmg_toggle_label">{{ use_real_data ? 'Live' : 'Demo' }}</span>
                    </div>
                </el-tooltip> -->
                <el-button  @click="exportCSV" :disabled="loading || filteredSmartLinks.length === 0"><i class="fas fa-download"></i> Export</el-button>
                <el-button type="primary"  @click="handleCreate"><i class="fas fa-plus"></i> Create Smart Link</el-button>
            </div>
        </div>

        <!-- ==================== STATS CARDS ==================== -->
        <el-row :gutter="16" class="cpsmg_stats_grid">
            <el-col :xs="24" :sm="12" :md="8" :lg="4" v-for="(stat, i) in statsCards" :key="i">
                <el-card shadow="hover" class="cpsmg_stat_card">
                    <div class="cpsmg_stat_icon_wrap" :style="{ background: stat.bg, color: stat.color }">
                        <i :class="stat.icon"></i>
                    </div>
                    <div class="cpsmg_stat_body">
                        <span class="cpsmg_stat_label">{{ stat.label }}</span>
                        <span class="cpsmg_stat_value">{{ stat.isPercentage ? stat.value : formatNumber(stat.value) }}</span>
                        <div class="cpsmg_stat_growth" :class="stat.growth >= 0 ? 'positive' : 'negative'">
                            <i :class="stat.growth >= 0 ? 'fas fa-arrow-trend-up' : 'fas fa-arrow-trend-down'"></i>
                            <span>{{ Math.abs(stat.growth) }}%</span>
                            <span class="cpsmg_stat_growth_text">vs last period</span>
                        </div>
                    </div>
                </el-card>
            </el-col>
        </el-row>

        <!-- ==================== TOOLBAR ==================== -->
        <div class="cpsmg_toolbar">
            <div class="cpsmg_toolbar_left">
                <el-input
                    v-model="searchQuery"
                    placeholder="Search by title, slug, or URL..."
                    class="cpsmg_search_input"
                    clearable
                    @input="handleSearch"
                    @clear="handleSearch"
                >
                    <template #prefix><i class="fas fa-search"></i></template>
                </el-input>

                <el-select v-model="statusFilter" placeholder="All Status" clearable @change="applyFilters" class="cpsmg_filter_select">
                    <el-option label="Active" value="active"></el-option>
                    <el-option label="Paused" value="paused"></el-option>
                    <el-option label="Archived" value="archived"></el-option>
                    <el-option label="Expired" value="expired"></el-option>
                </el-select>

                <el-select v-model="typeFilter" placeholder="All Types" clearable @change="applyFilters" class="cpsmg_filter_select">
                    <el-option v-for="(config, key) in linkTypeConfig" :key="key" :label="config.label" :value="key"></el-option>
                </el-select>
            </div>
            <div class="cpsmg_toolbar_right">
                <el-button v-if="selectedRows.length > 0" type="danger" plain  @click="handleBulkDelete">
                  <i class="fas fa-trash-alt"></i>  Delete ({{ selectedRows.length }})
                </el-button>
                <el-button v-if="hasFilters"  @click="resetFilters"> <i class="fas fa-undo"></i> Reset</el-button>
                <el-button  :loading="loading" @click="loadData"><i class="fas fa-sync-alt"></i> Refresh</el-button>
            </div>
        </div>

        <!-- ==================== TABLE ==================== -->
        <el-card shadow="never" class="cpsmg_table_card" body-style="padding: 0;">
            <el-table
                :data="paginatedSmartLinks"
                v-loading="loading"
                style="width: 100%"
                row-key="id"
                @selection-change="handleSelectionChange"
                @expand-change="handleExpandChange"
                @sort-change="handleSortChange"
                :expand-row-keys="expandedRows"
                class="cpsmg_el_table"
                empty-text="No Smart Links Found"
            >
                <!-- Selection Column -->
                <el-table-column type="selection" width="55" align="center"></el-table-column>

                <!-- Expand Column -->
                <el-table-column type="expand">
                    <template #default="{ row }">
                        <div class="cpsmg_expanded">
                            <div class="cpsmg_expanded_grid">
                                <!-- Actions Configuration -->
                                <div class="cpsmg_expanded_section">
                                    <h4 class="cpsmg_expanded_title"><i class="fas fa-bolt"></i> Configured Actions</h4>
                                    <div class="cpsmg_actions_list">
                                        <div v-for="(action, i) in getParsedActions(row)" :key="i" class="cpsmg_action_item">
                                            <span class="cpsmg_action_icon" :style="{ color: getActionColor(action.type), background: getActionColor(action.type) + '15' }">
                                                <i :class="getActionIcon(action.type)"></i>
                                            </span>
                                            <div class="cpsmg_action_info">
                                                <span class="cpsmg_action_type">{{ action.type.replace(/_/g, ' ') }}</span>
                                                <span class="cpsmg_action_value">{{ action.value }}</span>
                                            </div>
                                        </div>
                                        <div v-if="getParsedActions(row).length === 0" class="cpsmg_no_actions">No actions configured</div>
                                    </div>
                                </div>

                                <!-- Notes -->
                                <div class="cpsmg_expanded_section">
                                    <h4 class="cpsmg_expanded_title"><i class="fas fa-sticky-note"></i> Notes</h4>
                                    <p class="cpsmg_notes_text">{{ row.notes || 'No notes available.' }}</p>
                                </div>

                                <!-- Metadata -->
                                <div class="cpsmg_expanded_section">
                                    <h4 class="cpsmg_expanded_title"><i class="fas fa-info-circle"></i> Metadata</h4>
                                    <div class="cpsmg_meta_grid">
                                        <div class="cpsmg_meta_entry">
                                            <span class="cpsmg_meta_key">ID</span>
                                            <span class="cpsmg_meta_val">#{{ row.id }}</span>
                                        </div>
                                        <div class="cpsmg_meta_entry">
                                            <span class="cpsmg_meta_key">Slug</span>
                                            <span class="cpsmg_meta_val"><code>{{ row.slug }}</code></span>
                                        </div>
                                        <div class="cpsmg_meta_entry">
                                            <span class="cpsmg_meta_key">Created By</span>
                                            <span class="cpsmg_meta_val">User #{{ row.created_by }}</span>
                                        </div>
                                        <div class="cpsmg_meta_entry">
                                            <span class="cpsmg_meta_key">Created</span>
                                            <span class="cpsmg_meta_val">{{ formatDateTime(row.created_at) }}</span>
                                        </div>
                                        <div class="cpsmg_meta_entry">
                                            <span class="cpsmg_meta_key">Updated</span>
                                            <span class="cpsmg_meta_val">{{ formatDateTime(row.updated_at) }}</span>
                                        </div>
                                        <div class="cpsmg_meta_entry">
                                            <span class="cpsmg_meta_key">Multi-Click</span>
                                            <span class="cpsmg_meta_val">
                                                <span :class="row.allow_multiple_clicks ? 'cpsmg_yes' : 'cpsmg_no'">
                                                    {{ row.allow_multiple_clicks ? 'Allowed' : 'Single Only' }}
                                                </span>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </el-table-column>

                <!-- Link Details Column -->
                <el-table-column prop="title" label="Link Details" sortable="custom" min-width="280">
                    <template #default="{ row }">
                        <div class="cpsmg_link_top">
                            <span class="cpsmg_color_dot" :style="{ background: row.color || '#3b82f6' }"></span>
                            <span class="cpsmg_link_title">{{ row.title }}</span>
                        </div>
                        <div class="cpsmg_smart_url_row">
                            <code class="cpsmg_smart_url">{{ getSmartUrl(row.slug, row.target_url) }}</code>
                            <el-tooltip content="Copy Smart URL" placement="top">
                                <el-button size="small" circle class="cpsmg_copy_btn" :class="{ copied: copiedItems['url_' + row.id] }" @click="copyToClipboard(getSmartUrl(row.slug, row.target_url), 'url_' + row.id)">
                                    <i :class="copiedItems['url_' + row.id] ? 'fas fa-check' : 'fas fa-copy'"></i>
                                </el-button>
                            </el-tooltip>
                            <el-tooltip content="Open in new tab" placement="top">
                                <el-button size="small" circle class="cpsmg_open_btn" @click="window.open(getSmartUrl(row.slug, row.target_url), '_blank')">
                                    <i class="fas fa-external-link-alt"></i>
                                </el-button>
                            </el-tooltip>
                        </div>
                        <div class="cpsmg_link_meta">
                            <span class="cpsmg_type_badge" :style="getLinkTypeStyle(row.link_type)">
                                <i :class="linkTypeConfig[row.link_type] ? linkTypeConfig[row.link_type].icon : 'fas fa-star'"></i>
                                {{ linkTypeConfig[row.link_type] ? linkTypeConfig[row.link_type].label : row.link_type }}
                            </span>
                            <span class="cpsmg_meta_item">
                                <i class="far fa-calendar"></i>
                                {{ formatDate(row.created_at) }}
                            </span>
                            <el-tooltip v-if="!row.allow_multiple_clicks" content="Single click only" placement="top">
                                <span class="cpsmg_meta_item cpsmg_meta_warning">
                                    <i class="fas fa-lock"></i>
                                    Single click
                                </span>
                            </el-tooltip>
                        </div>
                    </template>
                </el-table-column>

                <!-- Destination & UTM Column -->
                <el-table-column label="Destination & UTM" min-width="220">
                    <template #default="{ row }">
                        <div class="cpsmg_dest_row">
                            <i class="fas fa-external-link-alt cpsmg_dest_icon"></i>
                            <a :href="row.target_url" target="_blank" class="cpsmg_dest_url" :title="row.target_url">{{ row.target_url }}</a>
                            <el-tooltip content="Copy Target URL" placement="top">
                                <el-button size="small" circle class="cpsmg_copy_btn" :class="{ copied: copiedItems['dest_' + row.id] }" @click="copyToClipboard(row.target_url, 'dest_' + row.id)">
                                    <i :class="copiedItems['dest_' + row.id] ? 'fas fa-check' : 'fas fa-copy'"></i>
                                </el-button>
                            </el-tooltip>
                        </div>
                        <div v-if="(utm = getutmparams(row)) && Object.keys(utm).length" class="cpsmg_utm_row">
                            <span v-if="utm.source" class="cpsmg_utm_tag"><strong>src:</strong> {{ utm.source }}</span>
                            <span v-if="utm.medium" class="cpsmg_utm_tag"><strong>med:</strong> {{ utm.medium }}</span>
                            <span v-if="utm.campaign" class="cpsmg_utm_tag"><strong>camp:</strong> {{ utm.campaign }}</span>
                            <span v-if="utm.content" class="cpsmg_utm_tag"><strong>cont:</strong> {{ utm.content }}</span>
                        </div>
                        <div v-else class="cpsmg_utm_empty">No UTM parameters</div>
                    </template>
                </el-table-column>

                <!-- Performance Column -->
                <el-table-column prop="cached_total_clicks" label="Performance" sortable="custom" min-width="180">
                    <template #default="{ row }">
                        <div class="cpsmg_perf_grid">
                            <div class="cpsmg_perf_item">
                                <i class="fas fa-mouse-pointer cpsmg_perf_icon_total"></i>
                                <div>
                                    <span class="cpsmg_perf_num">{{ formatNumber(row.cached_total_clicks) }}</span>
                                    <span class="cpsmg_perf_label">Total</span>
                                </div>
                            </div>
                            <div class="cpsmg_perf_item">
                                <i class="fas fa-user-check cpsmg_perf_icon_unique"></i>
                                <div>
                                    <span class="cpsmg_perf_num">{{ formatNumber(row.cached_unique_clicks) }}</span>
                                    <span class="cpsmg_perf_label">Unique</span>
                                </div>
                            </div>
                        </div>
                        <el-progress 
                            :percentage="parseFloat(getUniqueRate(row))" 
                            :color="getUniqueRate(row) < 40 ? '#ef4444' : (getUniqueRate(row) >= 70 ? '#10b981' : '#f59e0b')"
                            :stroke-width="6"
                            :show-text="false"
                            class="cpsmg_perf_bar"
                        />
                        <span class="cpsmg_perf_rate">{{ getUniqueRate(row) }}% unique</span>
                    </template>
                </el-table-column>

                <!-- Configuration Column -->
                <el-table-column label="Configuration" min-width="160">
                    <template #default="{ row }">
                        <div class="cpsmg_config_tags">
                            <el-tag v-if="row.campaign_id" size="small" type="info" effect="plain" class="cpsmg_config_tag">
                                <i class="fas fa-bullhorn"></i> Campaign #{{ row.campaign_id }}
                            </el-tag>
                            <el-tag v-if="row.is_automation===1" size="small" type="success" effect="plain" class="cpsmg_config_tag">
                                <i class="fas fa-robot"></i> Auto #{{ row.automation_id }}
                            </el-tag>
                            <el-tag size="small" type="warning" effect="plain" class="cpsmg_config_tag">
                                <i class="fas fa-bolt"></i> {{ getActionCount(row) }} action{{ getActionCount(row) !== 1 ? 's' : '' }}
                            </el-tag>
                            <el-tag v-if="row.expires_at" size="small" type="danger" effect="plain" class="cpsmg_config_tag" :class="{ expired: new Date(row.expires_at) < new Date() }">
                                <i class="far fa-clock"></i> {{ formatDate(row.expires_at) }}
                            </el-tag>
                        </div>
                    </template>
                </el-table-column>

                <!-- Status Column -->
                <el-table-column prop="status" label="Status" sortable="custom" width="120">
                    <template #default="{ row }">
                        <span class="cpsmg_status_badge" :style="getStatusStyle(row.status)">
                            <span class="cpsmg_status_dot" :style="{ background: statusConfig[row.status] ? statusConfig[row.status].dot : '#64748b' }"></span>
                            {{ row.status }}
                        </span>
                    </template>
                </el-table-column>

                <!-- Actions Column -->
                <el-table-column label="Actions" width="140" fixed="right" align="center">
                    <template #default="{ row }">
                        <el-tooltip content="Edit" placement="top">
                            <el-button size="small" circle type="primary" plain @click="handleEdit(row)">
                                <i class="fas fa-edit"></i>
                            </el-button>
                        </el-tooltip>
                        <el-tooltip content="Analytics" placement="top">
                            <el-button size="small" circle type="info" plain @click="handleAnalytics(row)">
                                <i class="fas fa-chart-bar"></i>
                            </el-button>
                        </el-tooltip>
                        <el-tooltip content="Delete" placement="top">
                            <el-button size="small" circle type="danger" plain @click="handleDelete(row)">
                                <i class="fas fa-trash-alt"></i>
                            </el-button>
                        </el-tooltip>
                    </template>
                </el-table-column>

                <!-- Empty State (Overrides default if needed, though el-table handles it) -->
                <template #empty>
                    <div class="cpsmg_empty_state">
                        <div class="cpsmg_empty_icon"><i class="fas fa-inbox"></i></div>
                        <h3 class="cpsmg_empty_title">No Smart Links Found</h3>
                        <p class="cpsmg_empty_text">
                            {{ hasFilters ? 'Try adjusting your filters or search terms.' : 'Get started by creating your first smart link.' }}
                        </p>
                        <el-button v-if="hasFilters" type="default" @click="resetFilters">Clear Filters</el-button>
                        <el-button v-else type="primary" @click="handleCreate">Create Smart Link</el-button>
                    </div>
                </template>
            </el-table>
        </el-card>

        <!-- ==================== PAGINATION ==================== -->
        <div v-if="!loading && filteredSmartLinks.length > 0" class="cpsmg_pagination">
            <el-pagination
                v-model:current-page="currentPage"
                v-model:page-size="pageSize"
                :page-sizes="[5, 10, 20, 50]"
                layout="total, sizes, prev, pager, next"
                :total="filteredSmartLinks.length"
                @size-change="handlePageSizeChange"
                @current-change="handlePageChange"
                background
            />
        </div>

        <!-- ==================== EDIT DIALOG ==================== -->
        <!-- Also pass the available tags and lists and campaigns in the smartlink object for dropdowns -->
        <SmartLinkEditDialog
            v-model:visible="editDialogVisible"
            :editId="editingSmartLinkId"

            :available-campaigns="availableCampaigns"
            :available-lists="availableLists"
            :available-tags="availableTags"
           
            :useRealData="use_real_data"
            @saved="handleSaveEdit"
        />

        <!-- ==================== ANALYTICS DIALOG ==================== -->
        <SmartLinkAnalyticsDialog
            v-model:visible="analyticsDialogVisible"
            :smartlink="currentSmartLink"
        />
    </div>
    `
};

/* ============================================================
   APP MOUNT
   ============================================================ */

// old leagacy way working 
//    const app = createApp({
//     components: { SmartLinksManager },
//     template: '<SmartLinksManager />'
// });

// app.use(ElementPlus, { zIndex: 99999 });

// const container = document.getElementById('ccspmailer-smartlinks-vue-container');
// if (container) {
//     console.log('✅ Smart Links container found, mounting Vue app...');
//     app.mount(container);
//     console.log('✅ Vue app mounted successfully!');
// } else {
//     console.error('❌ CRITICAL: Smart Links Vue container not found!');
// }


// old leagacy way working 


// new spa way 

export default SmartLinksManager;

// Legacy page mounting
const legacyContainer =
    document.getElementById('ccspmailer-smartlinks-vue-container');

if (legacyContainer) {
    const app = createApp({
        components: { SmartLinksManager },
        template: '<SmartLinksManager />',
    });

    app.use(ElementPlus, { zIndex: 99999 });
    app.mount(legacyContainer);
}