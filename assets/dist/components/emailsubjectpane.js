

// ✅ Pure ESM imports
import { ref, computed, watch, reactive } from 'vue';
import ElementPlus,{ElNotification, ElLoading, ElMessage, ElMessageBox} from 'element-plus';


export default {
    name: 'EmailSubjectPane',
    template: `
        <div class="glbl_subj_container">
            <!-- Header -->
            <div class="glbl_subj_header">
                <h3 class="glbl_subj_section_title">
                     Email Subject Settings
                </h3>
                <div class="glbl_subj_header_actions">
                    <el-tooltip content="Save Current Configuration" placement="top">
                        <el-button 
                            type="primary" 
                            size="small" 
                            :loading="isSaving" 
                            @click="saveConfiguration">
                            <i class="fas fa-save"></i>
                            Save
                        </el-button>
                    </el-tooltip>
                </div>
            </div>

            <!-- Subject & Preheader Section -->
            <div class="glbl_subj_card">
                <div class="glbl_subj_card_header">
                    <span class="glbl_subj_label_title">Subject & Preheader</span>
                    <div class="glbl_subj_ab_toggle">
                        <el-checkbox 
                            id="glbl_subj_ab_test"
                            v-model="formData.enableAbTest" 
                            size="small"
                            @change="handleAbTestToggle">
                            <span class="glbl_subj_checkbox_text">A/B Testing</span>
                        </el-checkbox>
                        <el-tooltip placement="top" effect="light">
                            <template #content>
                                <div class="glbl_subj_tooltip_content">
                                    <strong>A/B Testing:</strong><br>
                                    Split your audience to test different subject lines. 
                                    Ensure the total distribution equals 100%.
                                </div>
                            </template>
                            <i class="fas fa-info-circle glbl_subj_info_icon"></i>
                        </el-tooltip>
                    </div>
                </div>

                <!-- Subject Lines -->
                <div class="glbl_subj_subjects_wrapper">
                    <div 
                        v-for="(subject, index) in formData.subjects" 
                        :key="subject.id" 
                        class="glbl_subj_subject_entry">
                        
                        <div class="glbl_subj_subject_input_group">
                            <label class="glbl_subj_label_mini" v-if="formData.enableAbTest">Variant {{ index + 1 }}</label>
                            <el-input 
                                v-model="subject.text"
                                placeholder="Enter subject line"
                                class="glbl_subj_input_el"
                                size="small"
                                @input="updateCharCount(subject)">
                                <template #suffix>
                                    <span :class="{'glbl_subj_warn': subject.text.length > 90}">
                                        {{ subject.text.length }}/100
                                    </span>
                                </template>
                            </el-input>
                        </div>

                        <!-- Percentage Input (AB Test Mode) -->
                        <div v-if="formData.enableAbTest" class="glbl_subj_percentage_group">
                            <el-input-number 
                                v-model="subject.percentage" 
                                size="small" 
                                :min="0" 
                                :max="100" 
                                controls-position="right"
                                @change="validatePercentages">
                            </el-input-number>
                            <span class="glbl_subj_percent_sign">%</span>
                            
                            <el-button 
                                v-if="formData.subjects.length > 1"
                                type="danger" 
                                size="mini" 
                                circle
                                @click="removeSubjectVariant(index)">
                                <i class="fas fa-trash-alt"></i>
                            </el-button>
                        </div>
                        
                        <!-- Single Subject Badge (Non-AB Mode) with tooltip -->
                        <div v-if="!formData.enableAbTest" class="glbl_subj_single_badge">
                            <el-tooltip content="This is the only subject line for this email and will be used for all recipients." placement="top">
                                <el-tag type="success" size="small" effect="dark">100%</el-tag>
                            </el-tooltip>
                        </div>
                    </div>

                    <!-- Total Percentage Indicator -->
                    <div v-if="formData.enableAbTest" class="glbl_subj_percentage_total">
                        <el-progress 
                            :percentage="totalPercentage" 
                            :status="percentageStatus"
                            :stroke-width="10">
                        </el-progress>
                        <span class="glbl_subj_total_text">
                            Total: <strong>{{ totalPercentage }}%</strong>
                            <span v-if="totalPercentage !== 100" class="glbl_subj_error_text"> (Must equal 100%)</span>
                        </span>
                    </div>

                    <!-- Add Variant Button -->
                    <el-button 
                        v-if="formData.enableAbTest && formData.subjects.length < 5"
                        type="primary" 
                        size="small" 
                        plain
                        class="glbl_subj_add_variant_btn"
                        @click="addSubjectVariant">
                        <i class="fas fa-plus"></i> Add Variant
                    </el-button>
                </div>

                <!-- Preheader -->
                <div class="glbl_subj_form_group" style="margin-top: 15px;">
                    <label class="glbl_subj_label">
                        Preheader Text 
                        <el-tooltip content="The preview text seen next to the subject line in inbox." placement="top">
                            <i class="fas fa-question-circle glbl_subj_info_icon_small"></i>
                        </el-tooltip>
                    </label>
                    <el-input 
                        v-model="formData.preheader" 
                        type="textarea"
                        :rows="2"
                        placeholder="Enter preheader text (optional)"
                        resize="none"
                        show-word-limit
                        maxlength="150"
                        @input="emitChanges">
                    </el-input>
                </div>
            </div>

            <!-- Grid Layout for Settings -->
            <div class="glbl_subj_settings_grid">
                <!-- Left Column: From Settings -->
                <div class="glbl_subj_card">
                    <h4 class="glbl_subj_card_title">
                        <i class="fas fa-user-circle"></i> From Settings
                    </h4>
                    
                    <div class="glbl_subj_checkbox_group">
                        <el-checkbox 
                            id="glbl_subj_use_global_from"
                            v-model="formData.useGlobalFrom"
                            @change="handleCheckboxChange('useGlobalFrom')">
                            Use Global Settings
                        </el-checkbox>
                    </div>

                    <div v-if="!formData.useGlobalFrom" class="glbl_subj_compact_fields">
                        <div class="glbl_subj_form_group">
                            <label class="glbl_subj_label_mini">From Name</label>
                            <el-input 
                                v-model="formData.fromName" 
                                size="small" 
                                placeholder="Sender Name"
                                @input="emitChanges">
                            </el-input>
                        </div>
                        <div class="glbl_subj_form_group">
                            <label class="glbl_subj_label_mini">From Email</label>
                            <el-input 
                                v-model="formData.fromEmail" 
                                size="small" 
                                placeholder="sender@example.com"
                                @input="emitChanges">
                            </el-input>
                        </div>
                        <div class="glbl_subj_form_group_inline">
                            <div>
                                <label class="glbl_subj_label_mini">Reply-To Name</label>
                                <el-input 
                                    v-model="formData.replyToName" 
                                    size="small"
                                    @input="emitChanges">
                                </el-input>
                            </div>
                            <div>
                                <label class="glbl_subj_label_mini">Reply-To Email</label>
                                <el-input 
                                    v-model="formData.replyToEmail" 
                                    size="small"
                                    @input="emitChanges">
                                </el-input>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Miscellaneous -->
                <div class="glbl_subj_card">
                    <h4 class="glbl_subj_card_title">
                        <i class="fas fa-chart-line"></i> Miscellaneous
                    </h4>
                    
                    <div class="glbl_subj_tracking_checks">
                        <el-checkbox 
                            v-model="formData.trackOpens"
                            @change="handleCheckboxChange('trackOpens')">
                            Track Opens
                        </el-checkbox>
                        <el-checkbox 
                            v-model="formData.trackClicks"
                            @change="handleCheckboxChange('trackClicks')">
                            Track Clicks
                        </el-checkbox>
                        <el-checkbox 
                            v-model="formData.includeUnsubscribe"
                            @change="handleCheckboxChange('includeUnsubscribe')">
                            Unsubscribe Link
                        </el-checkbox>
                        <el-checkbox 
                            v-model="formData.includeViewBrowser"
                            @change="handleCheckboxChange('includeViewBrowser')">
                            View in Browser
                        </el-checkbox>
                        <el-checkbox 
                            v-model="formData.followuserpreferences"
                            @change="handleCheckboxChange('followuserpreferences')">
                            Follow User Preferences
                        </el-checkbox>
                    </div>

                    <el-divider class="glbl_subj_divider"></el-divider>

                    <div class="glbl_subj_utm_checkbox_area">
                        <el-checkbox 
                            v-model="formData.showUtm"
                            @change="handleCheckboxChange('showUtm')">
                            <span class="glbl_subj_utm_label_text">
                                <i class="fas fa-external-link-alt"></i> Enable UTM Parameters
                            </span>
                        </el-checkbox>
                    </div>
                    
                    <el-collapse-transition>
                        <div v-show="showUtm" class="glbl_subj_utm_grid">
                            <el-input 
                                v-model="formData.utm_source" 
                                size="mini" 
                                placeholder="Source (e.g. email)"
                                @input="emitChanges">
                            </el-input>
                            <el-input 
                                v-model="formData.utm_medium" 
                                size="mini" 
                                placeholder="Medium (e.g. newsletter)"
                                @input="emitChanges">
                            </el-input>
                            <el-input 
                                v-model="formData.utm_campaign" 
                                size="mini" 
                                placeholder="Campaign"
                                @input="emitChanges">
                            </el-input>
                            <el-input 
                                v-model="formData.utm_term" 
                                size="mini" 
                                placeholder="Term"
                                @input="emitChanges">
                            </el-input>
                            <el-input 
                                v-model="formData.utm_content" 
                                size="mini" 
                                placeholder="Content"
                                @input="emitChanges">
                            </el-input>
                        </div>
                    </el-collapse-transition>
                </div>
            </div>
        </div>
    `,
props: {
    initialData: {
        type: Object,
        default: () => ({})
    },
    globalVarName: {
        type: String,
        default: 'camp_norm_main_data'
    },
    syncFunctionName: {
        type: String,
        default: 'camp_norm_sync_from_children'
    }
},
    data() {
        return {
            formData: {
                subjects: [{ id: Date.now(), text: '', percentage: 100 }],
                preheader: '',
                useGlobalFrom: true,
                fromName: '',
                fromEmail: '',
                replyToName: '',
                replyToEmail: '',
                utm_source: '',
                utm_medium: '',
                utm_campaign: '',
                utm_term: '',
                utm_content: '',
                trackOpens: true,
                trackClicks: true,
                includeUnsubscribe: true,
                includeViewBrowser: true,
                followuserpreferences: false,
                enableAbTest: false
            },
            isSaving: false,
            showUtm: false
        };
    },
    computed: {
        totalPercentage() {
            return this.formData.subjects.reduce((sum, s) => sum + (Number(s.percentage) || 0), 0);
        },
        percentageStatus() {
            if (this.totalPercentage === 100) return 'success';
            if (this.totalPercentage > 100) return 'exception';
            return 'warning';
        }
    },
    watch: {
        initialData: {
            handler(newInitial) {
                if (newInitial && Object.keys(newInitial).length > 0) {
                    console.log('📥 Received initialData from parent:', newInitial);
                    this.loadFromInitialData(newInitial);
                }
            },
            immediate: true,
            deep: true
        }
    },
    mounted() {
        console.log('✅ EmailSubjectPane mounted');
        this.loadFromGlobal();
    },
    methods: {
        /**
         * Load from initial data passed via props
         */
        loadFromInitialData(data) {
            console.log('🔄 Loading from initialData:', data);
            
            if (data.subjects && Array.isArray(data.subjects) && data.subjects.length > 0) {
                this.formData.subjects = JSON.parse(JSON.stringify(data.subjects));
            }
            
            if (data.preheader) {
                this.formData.preheader = data.preheader;
            }
            
            if (typeof data.useGlobalFrom === 'boolean') {
                this.formData.useGlobalFrom = data.useGlobalFrom;
            }
            
            if (data.fromName) {
                this.formData.fromName = data.fromName;
            }
            
            if (data.fromEmail) {
                this.formData.fromEmail = data.fromEmail;
            }
            
            if (data.replyToName) {
                this.formData.replyToName = data.replyToName;
            }
            
            if (data.replyToEmail) {
                this.formData.replyToEmail = data.replyToEmail;
            }
            
            if (typeof data.trackOpens === 'boolean') {
                this.formData.trackOpens = data.trackOpens;
            }
            
            if (typeof data.trackClicks === 'boolean') {
                this.formData.trackClicks = data.trackClicks;
            }
            
            if (typeof data.includeUnsubscribe === 'boolean') {
                this.formData.includeUnsubscribe = data.includeUnsubscribe;
            }
            
            if (typeof data.includeViewBrowser === 'boolean') {
                this.formData.includeViewBrowser = data.includeViewBrowser;
            }
            
            if (typeof data.followuserpreferences === 'boolean') {
                this.formData.followuserpreferences = data.followuserpreferences;
            }
            
            if (typeof data.enableAbTest === 'boolean') {
                this.formData.enableAbTest = data.enableAbTest;
            }
            
            if (typeof data.utmEnabled === 'boolean') {
                this.formData.showUtm = data.utmEnabled;
                this.showUtm = data.utmEnabled;
            }
            
            if (data.utm_source) {
                this.formData.utm_source = data.utm_source;
            }
            
            if (data.utm_medium) {
                this.formData.utm_medium = data.utm_medium;
            }
            
            if (data.utm_campaign) {
                this.formData.utm_campaign = data.utm_campaign;
            }
            
            if (data.utm_term) {
                this.formData.utm_term = data.utm_term;
            }
            
            if (data.utm_content) {
                this.formData.utm_content = data.utm_content;
            }
            
            console.log('✅ Loaded from initialData, formData now:', this.formData, 'and this.showUtm:', this.showUtm);
        },

        /**
         * Load from global variable (fallback)
         */
        loadFromGlobal() {
            const GLOBAL_VAR = this.globalVarName;
            setTimeout(() => {
                if (window[GLOBAL_VAR]) {
                    console.log('📡 Found global data in window, loading...', window[GLOBAL_VAR]);
                    const globalData = window[GLOBAL_VAR];
                    
                    const mappedData = {
                        subjects: globalData.subjects?.subjects || [{ id: Date.now(), text: '', percentage: 100 }],
                        preheader: globalData.email?.preheader || '',
                        useGlobalFrom: globalData.email?.from?.use_global ?? true,
                        fromName: globalData.email?.from?.name || '',
                        fromEmail: globalData.email?.from?.email || '',
                        replyToName: globalData.email?.reply_to_name || '',
                        replyToEmail: globalData.email?.reply_to_email || '',
                        utmEnabled: globalData.utm?.enabled || false,
                        utm_source: globalData.utm?.parameters?.source || '',
                        utm_medium: globalData.utm?.parameters?.medium || '',
                        utm_campaign: globalData.utm?.parameters?.name || '',
                        utm_term: globalData.utm?.parameters?.term || '',
                        utm_content: globalData.utm?.parameters?.content || '',
                        trackOpens: globalData.settings?.track_opens ?? true,
                        trackClicks: globalData.settings?.track_clicks ?? true,
                        includeUnsubscribe: globalData.settings?.unsubscribe_link ?? true,
                        includeViewBrowser: globalData.settings?.view_in_browser ?? false,
                        followuserpreferences: globalData.settings?.followuserpreferences ?? false,
                        enableAbTest: globalData.subjects?.ab_test || false
                    };

                    console.log('✅ Mapped global data:', mappedData);
                    this.loadFromInitialData(mappedData);
                } else {
                    console.log('ℹ️ No global data found, using component defaults.');
                }
            }, 200);
        },

        /**
         * 🔧 FIXED: Handle checkbox changes properly
         * Use @change instead of @input for checkboxes
         */
        handleCheckboxChange(fieldName) {
            console.log(`✓ ${fieldName} checkbox changed to:`, this.formData[fieldName] || this.showUtm);
            
            // Small delay to ensure Vue has processed the model update
            this.$nextTick(() => {
                this.emitChanges();
            });
        },

        /**
         * Emit changes to parent component - This is the KEY FIX
         */
        emitChanges() {
            console.log('📤 Emitting data changes to parent');
            this.$emit('update:data', JSON.parse(JSON.stringify(this.formData)));
        },

        /**
         * Handle A/B test toggle
         */
        handleAbTestToggle(enabled) {
            console.log('🔀 A/B Test toggled:', enabled);
            
            if (enabled) {
                const count = this.formData.subjects.length || 1;
                const split = Math.floor(100 / count);
                this.formData.subjects.forEach(s => s.percentage = split);
                
                const remainder = 100 - (split * count);
                if (remainder > 0 && this.formData.subjects.length > 0) {
                    this.formData.subjects[this.formData.subjects.length - 1].percentage += remainder;
                }
            } else {
                if (this.formData.subjects.length === 0) {
                    this.formData.subjects = [{ id: Date.now(), text: '', percentage: 100 }];
                } else {
                    this.formData.subjects = [{ ...this.formData.subjects[0], percentage: 100 }];
                }
            }
            
            this.emitChanges();
        },

        /**
         * Add subject variant
         */
        addSubjectVariant() {
            if (this.formData.subjects.length >= 5) return;
            this.formData.subjects.push({ id: Date.now(), text: '', percentage: 0 });
            this.validatePercentages();
            this.emitChanges();
        },

        /**
         * Remove subject variant
         */
        removeSubjectVariant(index) {
            const removedPercentage = this.formData.subjects[index].percentage;
            this.formData.subjects.splice(index, 1);
            if (this.formData.subjects.length > 0) {
                this.formData.subjects[0].percentage += removedPercentage;
            }
            this.validatePercentages();
            this.emitChanges();
        },

        /**
         * Validate percentages
         */
        validatePercentages() {
            console.log('✓ Percentages validated, total:', this.totalPercentage);
            this.emitChanges();
        },

        /**
         * Update character count
         */
        updateCharCount(subject) {
            console.log('📝 Typing in subject...');
            this.emitChanges();
        },

        /**
         * Save configuration
         */
        saveConfiguration() {
            if (this.formData.enableAbTest && this.totalPercentage !== 100) {
                this.$notify.error({
                    title: 'Validation Error',
                    message: 'A/B Test percentage must equal exactly 100%.',
                    duration: 3000
                });
                return;
            }

            this.isSaving = true;
            
            const GLOBAL_VAR = this.globalVarName;
            if(window[GLOBAL_VAR]) {
                window.camp_norm_subjects_data = this.formData;
                
                const syncPayload = {
                    subjectsData: {
                        ab_test: this.formData.enableAbTest,
                        subjects: this.formData.subjects
                    },
                    emailData: {
                        preheader: this.formData.preheader,
                        from: {
                            use_global: this.formData.useGlobalFrom,
                            name: this.formData.fromName,
                            email: this.formData.fromEmail
                        },
                        reply_to_name: this.formData.replyToName,
                        reply_to_email: this.formData.replyToEmail
                    },
                    utmData: {
                        enabled: this.showUtm,
                        parameters: {
                            source: this.formData.utm_source,
                            medium: this.formData.utm_medium,
                            name: this.formData.utm_campaign,
                            term: this.formData.utm_term,
                            content: this.formData.utm_content
                        }
                    },
                    settingsData: {
                        track_opens: this.formData.trackOpens,
                        track_clicks: this.formData.trackClicks,
                        unsubscribe_link: this.formData.includeUnsubscribe,
                        view_in_browser: this.formData.includeViewBrowser,
                        follow_user_preferences: this.formData.followuserpreferences  
                    }
                };

                if (typeof window[this.syncFunctionName] === 'function') {
                    window[this.syncFunctionName]('subjects', syncPayload);
                }
            }

            setTimeout(() => {
                this.isSaving = false;
                this.$notify.success({
                    title: 'Success',
                    message: 'Subject settings saved!',
                    duration: 2000
                });
            }, 500);
        },

        /**
         * Get form data
         */
        getFormData() {
            return this.formData;
        }
    }
};