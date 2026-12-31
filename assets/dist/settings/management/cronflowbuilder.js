import {
  ref, reactive, computed, onMounted, onBeforeUnmount, watch, nextTick,
} from "vue";
import {
  ElNotification, ElMessage, ElMessageBox,
} from "element-plus";

const CronFlowBuilder = {
    name: 'CronFlowBuilder',

    props: {
        mailerCrons: { type: Array, default: () => [] },
        useRealData: { type: Boolean, default: true },
        isDark: { type: Boolean, default: false }
    },

    emits: ['flow-completed'],

    template: `
        <div class="cpcrb_wrapper" :data-theme="isDark ? 'dark' : 'light'">

            <!-- ============ HEADER ============ -->
            <div class="cpcrb_header">
                <div class="cpcrb_header_left">
                    <h3 class="cpcrb_title">
                        <span class="cpcrb_title_icon"><i class="fas fa-project-diagram"></i></span>
                        <span>Execution Flow Builder</span> <span><el-tag type="danger" effect="plain" size="small" >Avoid running long-running cron jobs to prevent timeouts.Instead, schedule them during off-peak hours.</el-tag></span>
                    </h3>
                    <p class="cpcrb_subtitle">Build, save, and execute custom cron job sequences with wait intervals, error handling, and real-time results.</p>
                </div>
                <div class="cpcrb_header_right">
                    <el-tag type="info" effect="plain" size="small" round>
                        <i class="fas fa-list-ol"></i> {{ flowConfig.steps.length }} Step(s)
                    </el-tag>
                    <el-tag :type="flowConfig.mode === 'parallel' ? 'warning' : 'primary'" effect="plain" size="small" round>
                        <i :class="flowConfig.mode === 'parallel' ? 'fas fa-bolt' : 'fas fa-list-ol'"></i> {{ flowConfig.mode === 'parallel' ? 'Parallel' : 'Sequential' }}
                    </el-tag>
                    <el-button type="primary" plain size="small" @click="showSaveForm = !showSaveForm" :disabled="!flowConfig.steps.length || flowExecution.running">
                        <i class="fas fa-save"></i> Save as Preset
                    </el-button>
                </div>
            </div>

            <!-- ============ SAVE FORM (Collapsible) ============ -->
            <transition name="cpcrb_slide_down">
                <div v-if="showSaveForm" class="cpcrb_save_form_wrap">
                    <div class="cpcrb_save_form">
                        <el-input v-model="newPresetName" placeholder="Preset name (e.g. My Daily Flush)..." maxlength="60" show-word-limit>
                            <template #prefix><i class="fas fa-tag"></i></template>
                        </el-input>
                        <el-input v-model="newPresetDescription" placeholder="Short description..." maxlength="120" show-word-limit>
                            <template #prefix><i class="fas fa-align-left"></i></template>
                        </el-input>
                        <div class="cpcrb_save_actions">
                            <el-button size="small" @click="showSaveForm = false">Cancel</el-button>
                            <el-button size="small" type="primary" @click="saveAsPreset" :disabled="!newPresetName || !flowConfig.steps.length">
                                <i class="fas fa-check"></i> Save Preset
                            </el-button>
                        </div>
                    </div>
                    <el-alert type="warning" :closable="false" show-icon class="cpcrb_storage_warning">
                        <template #title>
                            <span style="font-size: 11px;">Custom presets are stored locally in your browser's localStorage. Clearing browser data / cache will permanently remove them.</span>
                        </template>
                    </el-alert>
                </div>
            </transition>

            <!-- ============ THREE COLUMN GRID ============ -->
            <div class="cpcrb_main_grid">

                <!-- ========== LEFT: PRESETS ========== -->
                <div class="cpcrb_panel cpcrb_presets_panel">
                    <div class="cpcrb_panel_header">
                        <span class="cpcrb_panel_title"><i class="fas fa-bookmark"></i> Presets</span>
                        <el-tag size="small" type="info" effect="plain" round>{{ allPresets.length }}</el-tag>
                    </div>
                    <div class="cpcrb_panel_body">

                        <!-- Search -->
                        <div class="cpcrb_search_wrap">
                            <el-input v-model="searchText" placeholder="Search presets..." clearable size="small">
                                <template #prefix><i class="fas fa-search"></i></template>
                            </el-input>
                        </div>

                        <!-- Custom Presets (MY PRESETS - FIRST) -->
                        <div class="cpcrb_preset_section">
                            <div class="cpcrb_preset_section_title">
                                <i class="fas fa-user-cog"></i> My Presets
                                <el-tag size="small" type="warning" effect="plain" round>Local</el-tag>
                            </div>
                            <el-alert type="warning" :closable="false" show-icon class="cpcrb_storage_warning">
                                <template #title>
                                    <span style="font-size: 10.5px; line-height: 1.4;">Stored in browser localStorage. Clearing cache/data will remove these.</span>
                                </template>
                            </el-alert>
                            <div v-for="preset in filteredCustomPresets" :key="preset.id"
                                 class="cpcrb_preset_card cpcrb_preset_custom"
                                 :class="{ 'is-active': selectedPresetId === preset.id }"
                                 @click="loadPreset(preset)">
                                <div class="cpcrb_preset_icon" :style="{ background: preset.color + '22', color: preset.color }">
                                    <i :class="preset.icon"></i>
                                </div>
                                <div class="cpcrb_preset_info">
                                    <span class="cpcrb_preset_name">{{ preset.name }}</span>
                                    <span class="cpcrb_preset_desc">{{ preset.description }}</span>
                                    <div class="cpcrb_preset_meta">
                                        <span class="cpcrb_preset_meta_item"><i class="fas fa-list-ol"></i> {{ preset.config.steps.length }} steps</span>
                                        <span class="cpcrb_preset_meta_sep">·</span>
                                        <span class="cpcrb_preset_meta_item"><i :class="preset.config.mode === 'parallel' ? 'fas fa-bolt' : 'fas fa-stream'"></i> {{ preset.config.mode === 'parallel' ? 'Parallel' : 'Sequential' }}</span>
                                    </div>
                                </div>
                                <el-tooltip content="Delete this custom preset" placement="top">
                                    <el-button size="small" text type="danger" @click.stop="deleteCustomPreset(preset.id)" class="cpcrb_preset_delete">
                                        <i class="fas fa-trash-alt"></i>
                                    </el-button>
                                </el-tooltip>
                            </div>
                            <div v-if="!filteredCustomPresets.length" class="cpcrb_no_presets">
                                <i class="fas fa-folder-open"></i><span>{{ customPresets.length ? 'No matching presets' : 'No custom presets yet' }}</span>
                                <small v-if="!customPresets.length">Save a flow to create one</small>
                            </div>
                        </div>

                        <!-- Built-in Presets (SECOND) -->
                        <div class="cpcrb_preset_section">
                            <div class="cpcrb_preset_section_title">
                                <i class="fas fa-cube"></i> Built-in Presets
                            </div>
                            <div v-for="preset in filteredBuiltInPresets" :key="preset.id"
                                 class="cpcrb_preset_card"
                                 :class="{ 'is-active': selectedPresetId === preset.id }"
                                 @click="loadPreset(preset)">
                                <div class="cpcrb_preset_icon" :style="{ background: preset.color + '22', color: preset.color }">
                                    <i :class="preset.icon"></i>
                                </div>
                                <div class="cpcrb_preset_info">
                                    <span class="cpcrb_preset_name">{{ preset.name }}</span>
                                    <span class="cpcrb_preset_desc">{{ preset.description }}</span>
                                    <div class="cpcrb_preset_meta">
                                        <span class="cpcrb_preset_meta_item"><i class="fas fa-list-ol"></i> {{ preset.config.steps.length }} steps</span>
                                        <span class="cpcrb_preset_meta_sep">·</span>
                                        <span class="cpcrb_preset_meta_item"><i :class="preset.config.mode === 'parallel' ? 'fas fa-bolt' : 'fas fa-stream'"></i> {{ preset.config.mode === 'parallel' ? 'Parallel' : 'Sequential' }}</span>
                                        <span v-if="preset.config.mode === 'sequential'" class="cpcrb_preset_meta_sep">·</span>
                                        <span v-if="preset.config.mode === 'sequential'" class="cpcrb_preset_meta_item"><i class="fas fa-clock"></i> {{ preset.config.waitTime }}s wait</span>
                                    </div>
                                </div>
                                <div class="cpcrb_preset_active_badge" v-if="selectedPresetId === preset.id">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </div>
                            <div v-if="!filteredBuiltInPresets.length" class="cpcrb_no_presets">
                                <i class="fas fa-search"></i><span>No matching presets</span>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- ========== MIDDLE: FLOW BUILDER ========== -->
                <div class="cpcrb_panel cpcrb_builder_panel">
                    <div class="cpcrb_panel_header">
                        <span class="cpcrb_panel_title"><i class="fas fa-stream"></i> Flow Builder</span>
                        <div class="cpcrb_panel_actions">
                            <el-tag v-if="selectedPresetName" size="small" type="primary" effect="plain" round>
                                <i class="fas fa-bookmark"></i> {{ selectedPresetName }}
                            </el-tag>
                            <el-button size="small" text type="danger" @click="clearSteps" :disabled="!flowConfig.steps.length || flowExecution.running">
                                <i class="fas fa-eraser"></i> Clear
                            </el-button>
                        </div>
                    </div>
                    <div class="cpcrb_panel_body">

                        <!-- Steps List -->
                        <div class="cpcrb_steps_list">
                            <div v-for="(step, idx) in flowConfig.steps" :key="step.hook + '_' + idx" class="cpcrb_step_group">
                                <div class="cpcrb_flow_step" :class="getStepStatusClass(idx)">
                                    <div class="cpcrb_step_indicator">{{ idx + 1 }}</div>
                                    <div class="cpcrb_step_icon" :style="getStepIconStyle(step)">
                                        <i v-if="isStepRunning(idx)" class="fas fa-spinner fa-spin"></i>
                                        <i v-else :class="step.icon || 'fas fa-cog'"></i>
                                    </div>
                                    <div class="cpcrb_step_info">
                                        <span class="cpcrb_step_name">{{ step.name }}</span>
                                        <span class="cpcrb_step_hook cpcrb_mono">{{ step.hook }}</span>
                                    </div>
                                    <div class="cpcrb_step_status_badge" v-if="executionResults[idx] && executionResults[idx].status !== 'pending'">
                                        <i v-if="executionResults[idx].status === 'success'" class="fas fa-check-circle"></i>
                                        <i v-else-if="executionResults[idx].status === 'failed'" class="fas fa-times-circle"></i>
                                        <i v-else-if="executionResults[idx].status === 'skipped'" class="fas fa-forward"></i>
                                    </div>
                                    <div class="cpcrb_step_controls">
                                        <el-tooltip content="Move up" placement="top">
                                            <el-button size="small" text @click="moveStep(idx, -1)" :disabled="idx === 0 || flowExecution.running">
                                                <i class="fas fa-arrow-up"></i>
                                            </el-button>
                                        </el-tooltip>
                                        <el-tooltip content="Move down" placement="top">
                                            <el-button size="small" text @click="moveStep(idx, 1)" :disabled="idx === flowConfig.steps.length - 1 || flowExecution.running">
                                                <i class="fas fa-arrow-down"></i>
                                            </el-button>
                                        </el-tooltip>
                                        <el-tooltip content="Remove step" placement="top">
                                            <el-button size="small" text type="danger" @click="removeStep(idx)" :disabled="flowExecution.running">
                                                <i class="fas fa-times-circle"></i>
                                            </el-button>
                                        </el-tooltip>
                                    </div>
                                </div>
                                <!-- Wait Indicator Between Steps -->
                                <div v-if="idx < flowConfig.steps.length - 1 && flowConfig.mode === 'sequential'" class="cpcrb_wait_indicator" :class="{ 'is-active': isStepRunning(idx) }">
                                    <div class="cpcrb_wait_line"></div>
                                    <span class="cpcrb_wait_text"><i class="fas fa-hourglass-half"></i> Wait {{ flowConfig.waitTime }}s</span>
                                    <div class="cpcrb_wait_line"></div>
                                </div>
                            </div>

                            <!-- Empty State -->
                            <div v-if="!flowConfig.steps.length" class="cpcrb_no_steps">
                                <i class="fas fa-inbox"></i>
                                <span>No steps in your flow</span>
                                <small>Select a preset from the left panel or add steps below</small>
                            </div>
                        </div>

                        <!-- Add Step -->
                        <div class="cpcrb_add_step">
                            <el-select v-model="newStepHook" placeholder="Select a cron to add..." filterable clearable :teleported="true"     popper-class="ccsp-element-popper cpcrb_step_select_popper"     :popper-options="{ placement: 'bottom-start', strategy: 'fixed' }"
 class="cpcrb_step_select" :disabled="flowExecution.running">
                                <el-option v-for="cron in mailerCrons" :key="cron.id" :label="cron.name" :value="cron.hook">
                                    <span style="display: flex; align-items: center; gap: 8px;">
                                        <i :class="cron.icon" :style="{ color: cron.color }"></i>
                                        <span>{{ cron.name }}</span>
                                        <el-tag v-if="cron.is_scheduled" size="small" type="success" effect="plain">Scheduled</el-tag>
                                    </span>
                                </el-option>
                                <template #empty>
                                    <div class="cpcrb_select_empty">
                                        <i class="fas fa-info-circle"></i> No crons available
                                    </div>
                                </template>
                            </el-select>
                            <el-button type="primary" plain @click="addStep" :disabled="!newStepHook || flowExecution.running">
                                <i class="fas fa-plus"></i> Add Step
                            </el-button>
                        </div>

                        <!-- Config Section -->
                        <div class="cpcrb_config_section">
                            <div class="cpcrb_config_title"><i class="fas fa-sliders-h"></i> Configuration</div>
                            <el-form label-position="top" class="cpcrb_flow_form">
                                <el-form-item label="Execution Mode">
                                    <el-radio-group v-model="flowConfig.mode" :disabled="flowExecution.running" class="cpcrb_radio_group">
                                        <el-tooltip content="Run one by one in order with wait intervals" placement="top">
                                            <el-radio-button label="sequential"><i class="fas fa-list-ol"></i> Sequential</el-radio-button>
                                        </el-tooltip>
                                        <el-tooltip content="Run all at the same time" placement="top">
                                            <el-radio-button label="parallel"><i class="fas fa-bolt"></i> Parallel</el-radio-button>
                                        </el-tooltip>
                                    </el-radio-group>
                                </el-form-item>
                                <el-form-item label="Wait Time Between Runs (Seconds)">
                                    <el-input-number v-model="flowConfig.waitTime" :min="0" :max="1800" :disabled="flowConfig.mode === 'parallel' || flowExecution.running" style="width: 100%;" />
                                    <small class="cpcrb_text_muted">Max: 1800s (30 mins). Only applies to sequential mode.</small>
                                </el-form-item>
                                <el-form-item label="On Error">
                                    <el-radio-group v-model="flowConfig.onError" :disabled="flowExecution.running" class="cpcrb_radio_group">
                                        <el-tooltip content="Stop the entire flow immediately on error" placement="top">
                                            <el-radio-button label="stop"><i class="fas fa-stop-circle"></i> Stop Flow</el-radio-button>
                                        </el-tooltip>
                                        <el-tooltip content="Proceed to the next cron in the list" placement="top">
                                            <el-radio-button label="continue"><i class="fas fa-forward"></i> Continue</el-radio-button>
                                        </el-tooltip>
                                    </el-radio-group>
                                </el-form-item>
                            </el-form>
                        </div>

                        <!-- Run Section -->
                        <div class="cpcrb_run_section">
                            <div class="cpcrb_run_info" v-if="flowConfig.steps.length">
                                <div class="cpcrb_run_info_item">
                                    <i class="fas fa-clock"></i>
                                    <span v-if="flowConfig.mode === 'sequential'">Est. total wait: ~{{ estimatedWaitTime }}s</span>
                                    <span v-else>All steps run simultaneously</span>
                                </div>
                                <div class="cpcrb_run_info_item" v-if="flowConfig.mode === 'sequential'">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    On error: {{ flowConfig.onError === 'stop' ? 'Stop flow' : 'Continue' }}
                                </div>
                            </div>
                            <el-button type="primary" size="large" @click="runFlow" :loading="flowExecution.running" :disabled="!flowConfig.steps.length" class="cpcrb_run_btn">
                                <i class="fas fa-play" v-if="!flowExecution.running"></i>
                                <span v-if="flowExecution.running">Executing... (Step {{ flowExecution.currentIndex + 1 }}/{{ flowConfig.steps.length }})</span>
                                <span v-else>Run Execution Flow</span>
                            </el-button>
                        </div>
                    </div>
                </div>

                <!-- ========== RIGHT: EXECUTION RESULTS ========== -->
                <div class="cpcrb_panel cpcrb_results_panel">
                    <div class="cpcrb_panel_header">
                        <span class="cpcrb_panel_title"><i class="fas fa-clipboard-check"></i> Execution Results</span>
                        <el-button v-if="executionResults.length" size="small" text type="danger" @click="clearResults" :disabled="flowExecution.running">
                            <i class="fas fa-eraser"></i> Clear
                        </el-button>
                    </div>
                    <div class="cpcrb_panel_body">

                        <!-- Summary Stats -->
                        <div v-if="executionResults.length" class="cpcrb_results_summary">
                            <div class="cpcrb_result_stat cpcrb_stat_success">
                                <span class="cpcrb_stat_icon"><i class="fas fa-check-circle"></i></span>
                                <span class="cpcrb_stat_value">{{ successCount }}</span>
                                <span class="cpcrb_stat_label">Success</span>
                            </div>
                            <div class="cpcrb_result_stat cpcrb_stat_failed">
                                <span class="cpcrb_stat_icon"><i class="fas fa-times-circle"></i></span>
                                <span class="cpcrb_stat_value">{{ failedCount }}</span>
                                <span class="cpcrb_stat_label">Failed</span>
                            </div>
                            <div class="cpcrb_result_stat cpcrb_stat_skipped">
                                <span class="cpcrb_stat_icon"><i class="fas fa-forward"></i></span>
                                <span class="cpcrb_stat_value">{{ skippedCount }}</span>
                                <span class="cpcrb_stat_label">Skipped</span>
                            </div>
                            <div class="cpcrb_result_stat cpcrb_stat_total">
                                <span class="cpcrb_stat_icon"><i class="fas fa-stopwatch"></i></span>
                                <span class="cpcrb_stat_value">{{ totalExecutionDuration }}</span>
                                <span class="cpcrb_stat_label">Total Time</span>
                            </div>
                        </div>

                        <!-- Flow Run Info -->
                        <div v-if="executionResults.length" class="cpcrb_run_meta_bar">
                            <span><i class="fas fa-list"></i> {{ executionResults.length }} step(s) executed</span>
                            <span v-if="lastRunTime"><i class="fas fa-calendar-check"></i> {{ lastRunTime }}</span>
                        </div>

                        <!-- Results List -->
                        <div class="cpcrb_results_list">
                            <div v-for="(result, idx) in executionResults" :key="idx + '_' + result.hook" class="cpcrb_result_item" :class="'is-' + result.status">
                                <div class="cpcrb_result_header">
                                    <div class="cpcrb_result_step_num">{{ idx + 1 }}</div>
                                    <div class="cpcrb_result_icon" :class="'cpcrb_result_icon_' + result.status">
                                        <i v-if="result.status === 'running'" class="fas fa-spinner fa-spin"></i>
                                        <i v-else-if="result.status === 'success'" class="fas fa-check-circle"></i>
                                        <i v-else-if="result.status === 'failed'" class="fas fa-times-circle"></i>
                                        <i v-else-if="result.status === 'skipped'" class="fas fa-forward"></i>
                                        <i v-else class="fas fa-clock"></i>
                                    </div>
                                    <div class="cpcrb_result_info">
                                        <span class="cpcrb_result_name">{{ result.name }}</span>
                                        <span class="cpcrb_result_hook cpcrb_mono">{{ result.hook }}</span>
                                    </div>
                                    <div class="cpcrb_result_badge" :class="'cpcrb_status_badge_' + result.status">
                                        {{ result.status }}
                                    </div>
                                </div>
                                <div class="cpcrb_result_meta" v-if="result.duration || result.startTime || result.message">
                                    <span v-if="result.duration" class="cpcrb_result_meta_item">
                                        <i class="fas fa-stopwatch"></i> {{ result.duration }}
                                    </span>
                                    <span v-if="result.startTime" class="cpcrb_result_meta_item">
                                        <i class="fas fa-clock"></i> {{ formatTime(result.startTime) }}
                                    </span>
                                    <span v-if="result.endTime && result.startTime" class="cpcrb_result_meta_item">
                                        <i class="fas fa-flag-checkered"></i> {{ formatTime(result.endTime) }}
                                    </span>
                                    <el-popover
                                        v-if="result.message"
                                        trigger="hover"
                                        placement="top"
                                        :width="340"
                                        :teleported="true"
                                        :show-after="200"
                                        :hide-after="200"
                                        popper-class="ccsp-element-popper cpcrb_msg_popover"
                                    >
                                        <template #reference>
                                            <span class="cpcrb_result_info_trigger">
                                                <i class="fas fa-info-circle"></i>
                                            </span>
                                        </template>
                                        <div class="cpcrb_popover_body">
                                            <div class="cpcrb_popover_title">
                                                <i class="fas fa-terminal"></i>
                                                <span>Response Data</span>
                                            </div>
                                            <div class="cpcrb_popover_msg">{{ result.message }}</div>
                                        </div>
                                    </el-popover>
                                </div>
                            </div>
                        </div>

                        <!-- Empty State -->
                        <div v-if="!executionResults.length" class="cpcrb_no_results">
                            <i class="fas fa-clipboard"></i>
                            <span>No execution results yet</span>
                            <small>Run a flow to see detailed results here</small>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    `,

    data() {
        return {
            flowConfig: {
                steps: [],
                mode: 'sequential',
                waitTime: 5,
                onError: 'stop'
            },
            flowExecution: {
                running: false,
                currentIndex: -1
            },
            executionResults: [],
            newStepHook: null,
            selectedPresetId: null,
            selectedPresetName: '',
            customPresets: [],
            showSaveForm: false,
            newPresetName: '',
            newPresetDescription: '',
            searchText: '',
            lastRunTime: '',
            cronInfoFallback: {
                'ccspmailer_process_queue': { name: 'Email Queue Processor', icon: 'fas fa-mail-bulk', color: '#6366f1' },
                'ccspmailer_cleanup_logs': { name: 'Cleanup Old Logs', icon: 'fas fa-broom', color: '#f59e0b' },
                'ccspmailer_recurring_campaigns': { name: 'Recurring Campaigns', icon: 'fas fa-sync-alt', color: '#22c55e' },
                'ccspmailer_sequence_emails': { name: 'Sequence Emails', icon: 'fas fa-stream', color: '#06b6d4' },
                'ccspmailer_bounce_handler': { name: 'Bounce Handler', icon: 'fas fa-exclamation-circle', color: '#f43f5e' },
                'ccspmailer_fcm_sender': { name: 'FCM Push Sender', icon: 'fas fa-bell', color: '#a855f7' },
                'ccspmailer_unsubscribe_processor': { name: 'Unsubscribe Processor', icon: 'fas fa-user-times', color: '#ec4899' },
                'ccspmailer_ab_split_processor': { name: 'A/B Split Processor', icon: 'fas fa-code-branch', color: '#94a3b8' }
            }
        };
    },

    computed: {

    builtInPresets() {
        return [
            {
                id: 'builtin_email_delivery_pipeline',
                name: 'Email Delivery Pipeline',
                description: 'Process pending emails first, then clean up old logs to keep email delivery and database maintenance in a single workflow.',
                icon: 'fas fa-mail-bulk',
                color: '#6366f1',
                isBuiltIn: true,
                config: {
                    steps: [
                        { hook: 'ccspmailer_process_queue', name: 'Email Queue Processor', icon: 'fas fa-mail-bulk' },
                        { hook: 'ccspmailer_cleanup_logs', name: 'Cleanup Old Logs', icon: 'fas fa-broom' }
                    ],
                    mode: 'sequential',
                    waitTime: 10,
                    onError: 'stop'
                }
            },
            {
                id: 'builtin_scheduled_campaign_dispatch',
                name: 'Scheduled Campaign Dispatch',
                description: 'Find campaigns scheduled for the current time, then process the email queue to deliver messages generated by the campaign workflow.',
                icon: 'fas fa-paper-plane',
                color: '#f97316',
                isBuiltIn: true,
                config: {
                    steps: [
                        { hook: 'ccspmailer_process_normal_campaigns', name: 'Normal Campaigns Processor', icon: 'fas fa-paper-plane' },
                        { hook: 'ccspmailer_process_queue', name: 'Email Queue Processor', icon: 'fas fa-mail-bulk' }
                    ],
                    mode: 'sequential',
                    waitTime: 5,
                    onError: 'stop'
                }
            },
            {
                id: 'builtin_recurring_campaign_dispatch',
                name: 'Recurring Campaign Dispatch',
                description: 'Process recurring campaign schedules, followed by queued email delivery. Useful for coordinating recurring campaign generation and dispatch.',
                icon: 'fas fa-sync-alt',
                color: '#22c55e',
                isBuiltIn: true,
                config: {
                    steps: [
                        { hook: 'ccspmailer_process_recurring_campaigns', name: 'Recurring Campaigns Processor', icon: 'fas fa-sync-alt' },
                        { hook: 'ccspmailer_process_queue', name: 'Email Queue Processor', icon: 'fas fa-mail-bulk' }
                    ],
                    mode: 'sequential',
                    waitTime: 5,
                    onError: 'stop'
                }
            },
            {
                id: 'builtin_sequence_campaign_dispatch',
                name: 'Automated Email Sequences',
                description: 'Evaluate automated sequence steps and then process the email queue for delivery. Supports workflows driven by sequence delays and conditions.',
                icon: 'fas fa-stream',
                color: '#06b6d4',
                isBuiltIn: true,
                config: {
                    steps: [
                        { hook: 'ccspmailer_process_sequences', name: 'Sequence Email Processor', icon: 'fas fa-stream' },
                        { hook: 'ccspmailer_process_queue', name: 'Email Queue Processor', icon: 'fas fa-mail-bulk' }
                    ],
                    mode: 'sequential',
                    waitTime: 5,
                    onError: 'stop'
                }
            },
            {
                id: 'builtin_campaign_operations',
                name: 'Campaign Operations Suite',
                description: 'Process scheduled and recurring campaigns, evaluate sequence steps, and then process the email queue. Combines the main email campaign execution tasks.',
                icon: 'fas fa-layer-group',
                color: '#8b5cf6',
                isBuiltIn: true,
                config: {
                    steps: [
                        { hook: 'ccspmailer_process_normal_campaigns', name: 'Normal Campaigns Processor', icon: 'fas fa-paper-plane' },
                        { hook: 'ccspmailer_process_recurring_campaigns', name: 'Recurring Campaigns Processor', icon: 'fas fa-sync-alt' },
                        { hook: 'ccspmailer_process_sequences', name: 'Sequence Email Processor', icon: 'fas fa-stream' },
                        { hook: 'ccspmailer_process_queue', name: 'Email Queue Processor', icon: 'fas fa-mail-bulk' }
                    ],
                    mode: 'sequential',
                    waitTime: 5,
                    onError: 'stop'
                }
            },
            {
                id: 'builtin_automation_execution',
                name: 'Marketing Automation Runner',
                description: 'Execute pending automation tasks, then process the email queue for any messages produced by automation workflows.',
                icon: 'fas fa-robot',
                color: '#a855f7',
                isBuiltIn: true,
                config: {
                    steps: [
                        { hook: 'ccspmailer_process_automation_queue', name: 'Automation Queue Processor', icon: 'fas fa-robot' },
                        { hook: 'ccspmailer_process_queue', name: 'Email Queue Processor', icon: 'fas fa-mail-bulk' }
                    ],
                    mode: 'sequential',
                    waitTime: 5,
                    onError: 'stop'
                }
            },
            {
                id: 'builtin_campaign_analytics',
                name: 'Campaign Analytics Refresh',
                description: 'Process raw campaign analytics events and aggregate reporting metrics. Run after the relevant tracking events have been recorded.',
                icon: 'fas fa-chart-line',
                color: '#f43f5e',
                isBuiltIn: true,
                config: {
                    steps: [
                        { hook: 'ccspmailer_campaign_aggregator', name: 'Campaign Metrics Aggregator', icon: 'fas fa-chart-line' }
                    ],
                    mode: 'sequential',
                    waitTime: 0,
                    onError: 'stop'
                }
            },
            {
                id: 'builtin_webhook_event_processing',
                name: 'Incoming Webhook Processing',
                description: 'Process incoming webhook requests and email-provider events. Useful for coordinating inbound integrations and delivery-status event handling.',
                icon: 'fas fa-inbox',
                color: '#ec4899',
                isBuiltIn: true,
                config: {
                    steps: [
                        { hook: 'ccsp_process_incoming_webhooks', name: 'Incoming Webhooks Processor', icon: 'fas fa-inbox' },
                        { hook: 'ccsp_process_email_provider_webhooks', name: 'Email Provider Webhook Processor', icon: 'fas fa-shield-alt' }
                    ],
                    mode: 'sequential',
                    waitTime: 5,
                    onError: 'continue'
                }
            },
            {
                id: 'builtin_outgoing_webhook_dispatch',
                name: 'Outgoing Webhook Dispatch',
                description: 'Process queued outgoing webhooks to deliver event notifications to connected third-party services.',
                icon: 'fas fa-share-square',
                color: '#94a3b8',
                isBuiltIn: true,
                config: {
                    steps: [
                        { hook: 'ccsp_outgoing_webhook_process_queue', name: 'Outgoing Webhooks Processor', icon: 'fas fa-paper-plane' }
                    ],
                    mode: 'sequential',
                    waitTime: 0,
                    onError: 'continue'
                }
            },
            {
                id: 'builtin_email_provider_events',
                name: 'Email Delivery Event Handling',
                description: 'Process email-provider webhook events such as delivery failures, bounces, and complaints. Keeps provider-event handling separate from campaign execution.',
                icon: 'fas fa-shield-alt',
                color: '#6366f1',
                isBuiltIn: true,
                config: {
                    steps: [
                        { hook: 'ccsp_process_email_provider_webhooks', name: 'Email Provider Webhook Processor', icon: 'fas fa-shield-alt' }
                    ],
                    mode: 'sequential',
                    waitTime: 0,
                    onError: 'continue'
                }
            },
            {
                id: 'builtin_push_campaign_delivery',
                name: 'Push Campaign Delivery',
                description: 'Resolve the target audience for push campaigns before processing the push notification queue for delivery.',
                icon: 'fas fa-bell',
                color: '#22c55e',
                isBuiltIn: true,
                config: {
                    steps: [
                        { hook: 'ccsp_pn_process_campaign_audience', name: 'Push Notification Campaign Audience Processor', icon: 'fas fa-users' },
                        { hook: 'ccsp_pn_process_queue', name: 'Push Notification Queue Processor', icon: 'fas fa-bell' }
                    ],
                    mode: 'sequential',
                    waitTime: 5,
                    onError: 'stop'
                }
            },
            {
                id: 'builtin_push_platform_maintenance',
                name: 'Push Platform Maintenance',
                description: 'Synchronize push notification topics and remove old or failed queue entries. Suitable for routine push infrastructure maintenance.',
                icon: 'fas fa-sync',
                color: '#06b6d4',
                isBuiltIn: true,
                config: {
                    steps: [
                        { hook: 'ccsp_pn_sync_topics', name: 'Push Notification Topics Synchronizer', icon: 'fas fa-sync' },
                        { hook: 'ccsp_pn_cleanup_queue', name: 'Push Notification Queue Cleanup', icon: 'fas fa-trash-restore' }
                    ],
                    mode: 'sequential',
                    waitTime: 5,
                    onError: 'continue'
                }
            },
            {
                id: 'builtin_email_push_campaigns',
                name: 'Email & Push Campaign Delivery',
                description: 'Process scheduled email campaigns and their delivery queue, then prepare push campaign audiences and process push notifications.',
                icon: 'fas fa-bullhorn',
                color: '#0ea5e9',
                isBuiltIn: true,
                config: {
                    steps: [
                        { hook: 'ccspmailer_process_normal_campaigns', name: 'Normal Campaigns Processor', icon: 'fas fa-paper-plane' },
                        { hook: 'ccspmailer_process_queue', name: 'Email Queue Processor', icon: 'fas fa-mail-bulk' },
                        { hook: 'ccsp_pn_process_campaign_audience', name: 'Push Notification Campaign Audience Processor', icon: 'fas fa-users' },
                        { hook: 'ccsp_pn_process_queue', name: 'Push Notification Queue Processor', icon: 'fas fa-bell' }
                    ],
                    mode: 'sequential',
                    waitTime: 5,
                    onError: 'continue'
                }
            },
            {
                id: 'builtin_parallel_maintenance',
                name: 'Parallel Maintenance Tasks',
                description: 'Run independent log cleanup, push queue cleanup, and push topic synchronization tasks together to reduce maintenance workflow duration.',
                icon: 'fas fa-broom',
                color: '#f59e0b',
                isBuiltIn: true,
                config: {
                    steps: [
                        { hook: 'ccspmailer_cleanup_logs', name: 'Cleanup Old Logs', icon: 'fas fa-broom' },
                        { hook: 'ccsp_pn_cleanup_queue', name: 'Push Notification Queue Cleanup', icon: 'fas fa-trash-restore' },
                        { hook: 'ccsp_pn_sync_topics', name: 'Push Notification Topics Synchronizer', icon: 'fas fa-sync' }
                    ],
                    mode: 'parallel',
                    waitTime: 0,
                    onError: 'continue'
                }
            },
            {
                id: 'builtin_full_email_maintenance',
                name: 'Email System Maintenance',
                description: 'Refresh campaign metrics, process provider events, dispatch outgoing webhooks, and remove old activity and analytics logs.',
                icon: 'fas fa-tools',
                color: '#f59e0b',
                isBuiltIn: true,
                config: {
                    steps: [
                        { hook: 'ccsp_process_email_provider_webhooks', name: 'Email Provider Webhook Processor', icon: 'fas fa-shield-alt' },
                        { hook: 'ccspmailer_campaign_aggregator', name: 'Campaign Metrics Aggregator', icon: 'fas fa-chart-line' },
                        { hook: 'ccsp_outgoing_webhook_process_queue', name: 'Outgoing Webhooks Processor', icon: 'fas fa-paper-plane' },
                        { hook: 'ccspmailer_cleanup_logs', name: 'Cleanup Old Logs', icon: 'fas fa-broom' }
                    ],
                    mode: 'sequential',
                    waitTime: 5,
                    onError: 'continue'
                }
            },
            {
                id: 'builtin_full_platform_operations',
                name: 'Full Platform Operations',
                description: 'Run scheduled, recurring, and sequence email processing; execute automation tasks; handle webhook events; process email and push queues; refresh analytics; and perform cleanup.',
                icon: 'fas fa-cogs',
                color: '#a855f7',
                isBuiltIn: true,
                config: {
                    steps: [
                        { hook: 'ccsp_process_email_provider_webhooks', name: 'Email Provider Webhook Processor', icon: 'fas fa-shield-alt' },
                        { hook: 'ccsp_process_incoming_webhooks', name: 'Incoming Webhooks Processor', icon: 'fas fa-inbox' },
                        { hook: 'ccspmailer_process_normal_campaigns', name: 'Normal Campaigns Processor', icon: 'fas fa-paper-plane' },
                        { hook: 'ccspmailer_process_recurring_campaigns', name: 'Recurring Campaigns Processor', icon: 'fas fa-sync-alt' },
                        { hook: 'ccspmailer_process_sequences', name: 'Sequence Email Processor', icon: 'fas fa-stream' },
                        { hook: 'ccspmailer_process_automation_queue', name: 'Automation Queue Processor', icon: 'fas fa-robot' },
                        { hook: 'ccspmailer_process_queue', name: 'Email Queue Processor', icon: 'fas fa-mail-bulk' },
                        { hook: 'ccsp_pn_process_campaign_audience', name: 'Push Notification Campaign Audience Processor', icon: 'fas fa-users' },
                        { hook: 'ccsp_pn_process_queue', name: 'Push Notification Queue Processor', icon: 'fas fa-bell' },
                        { hook: 'ccspmailer_campaign_aggregator', name: 'Campaign Metrics Aggregator', icon: 'fas fa-chart-line' },
                        { hook: 'ccsp_outgoing_webhook_process_queue', name: 'Outgoing Webhooks Processor', icon: 'fas fa-paper-plane' },
                        { hook: 'ccspmailer_cleanup_logs', name: 'Cleanup Old Logs', icon: 'fas fa-broom' },
                        { hook: 'ccsp_pn_cleanup_queue', name: 'Push Notification Queue Cleanup', icon: 'fas fa-trash-restore' }
                    ],
                    mode: 'sequential',
                    waitTime: 5,
                    onError: 'continue'
                }
            }
        ];
    },


        allPresets() {
            return [...this.builtInPresets, ...this.customPresets];
        },

        filteredBuiltInPresets() {
            if (!this.searchText) return this.builtInPresets;
            const q = this.searchText.toLowerCase();
            return this.builtInPresets.filter(p =>
                p.name.toLowerCase().includes(q) || p.description.toLowerCase().includes(q)
            );
        },

        filteredCustomPresets() {
            if (!this.searchText) return this.customPresets;
            const q = this.searchText.toLowerCase();
            return this.customPresets.filter(p =>
                p.name.toLowerCase().includes(q) || (p.description || '').toLowerCase().includes(q)
            );
        },

        successCount() {
            return this.executionResults.filter(r => r.status === 'success').length;
        },

        failedCount() {
            return this.executionResults.filter(r => r.status === 'failed').length;
        },

        skippedCount() {
            return this.executionResults.filter(r => r.status === 'skipped').length;
        },

        estimatedWaitTime() {
            if (this.flowConfig.mode !== 'sequential') return 0;
            if (this.flowConfig.steps.length <= 1) return 0;
            return this.flowConfig.waitTime * (this.flowConfig.steps.length - 1);
        },

        totalExecutionDuration() {
            const completed = this.executionResults.filter(r => r.startTime && r.endTime);
            if (!completed.length) return '—';
            const minStart = Math.min(...completed.map(r => r.startTime));
            const maxEnd = Math.max(...completed.map(r => r.endTime));
            return ((maxEnd - minStart) / 1000).toFixed(2) + 's';
        }
    },

    methods: {
        async adminAjax(reportAction, payload = {}) {
            const formData = new FormData();
            formData.append('action', 'ccspmailer_admin_cron_management_action');
            formData.append('admin_action', reportAction);
            formData.append('nonce', ccspmailer_admin.nonce);

            for (const key in payload) {
                if (Array.isArray(payload[key])) {
                    payload[key].forEach((item, index) => formData.append(key + '[' + index + ']', item));
                } else if (payload[key] !== null && payload[key] !== undefined) {
                    formData.append(key, payload[key]);
                }
            }

            const res = await fetch(ccspmailer_admin.ajax_url, {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            });
            return res.json();
        },

        getCronInfo(hook) {
            const cron = this.mailerCrons.find(c => c.hook === hook);
            if (cron) {
                return { name: cron.name, icon: cron.icon, color: cron.color };
            }
            return this.cronInfoFallback[hook] || { name: hook, icon: 'fas fa-cog', color: '#94a3b8' };
        },

        getStepIconStyle(step) {
            const info = this.cronInfoFallback[step.hook] || { color: '#94a3b8' };
            return { background: info.color + '22', color: info.color };
        },

        loadPreset(preset) {
            const steps = preset.config.steps.map(step => {
                const info = this.getCronInfo(step.hook);
                return {
                    hook: step.hook,
                    name: info.name || step.name,
                    icon: info.icon || step.icon
                };
            });

            this.flowConfig = {
                steps: steps,
                mode: preset.config.mode,
                waitTime: preset.config.waitTime,
                onError: preset.config.onError
            };

            this.selectedPresetId = preset.id;
            this.selectedPresetName = preset.name;
            this.executionResults = [];
            this.flowExecution = { running: false, currentIndex: -1 };
            this.showSaveForm = false;

            ElNotification.success({
                title: 'Preset Loaded',
                message: '"' + preset.name + '" loaded into builder',
                duration: 3000
            });
        },

        loadCustomPresetsFromStorage() {
            try {
                const stored = localStorage.getItem('cpcrb_custom_presets');
                if (stored) {
                    this.customPresets = JSON.parse(stored);
                }
            } catch (e) {
                console.error('Failed to load custom presets:', e);
                this.customPresets = [];
            }
        },

        saveCustomPresetsToStorage() {
            try {
                localStorage.setItem('cpcrb_custom_presets', JSON.stringify(this.customPresets));
            } catch (e) {
                console.error('Failed to save custom presets:', e);
                ElNotification.error({
                    title: 'Storage Error',
                    message: 'Failed to save preset to browser storage',
                    duration: 3000
                });
            }
        },

        saveAsPreset() {
            if (!this.newPresetName || !this.flowConfig.steps.length) return;

            const colors = ['#6366f1', '#06b6d4', '#22c55e', '#f59e0b', '#f43f5e', '#a855f7', '#ec4899'];
            const icons = ['fas fa-star', 'fas fa-bookmark', 'fas fa-flag', 'fas fa-bolt', 'fas fa-fire', 'fas fa-magic'];

            const preset = {
                id: 'custom_' + Date.now(),
                name: this.newPresetName,
                description: this.newPresetDescription || 'Custom flow preset',
                icon: icons[this.customPresets.length % icons.length],
                color: colors[this.customPresets.length % colors.length],
                isBuiltIn: false,
                config: {
                    steps: this.flowConfig.steps.map(s => ({
                        hook: s.hook,
                        name: s.name,
                        icon: s.icon
                    })),
                    mode: this.flowConfig.mode,
                    waitTime: this.flowConfig.waitTime,
                    onError: this.flowConfig.onError
                }
            };

            this.customPresets.unshift(preset);
            this.saveCustomPresetsToStorage();

            this.newPresetName = '';
            this.newPresetDescription = '';
            this.showSaveForm = false;
            this.selectedPresetId = preset.id;
            this.selectedPresetName = preset.name;

            ElNotification.success({
                title: 'Preset Saved',
                message: '"' + preset.name + '" saved to local storage',
                duration: 3000
            });
        },

        deleteCustomPreset(id) {
            ElMessageBox.confirm('Delete this custom preset? This cannot be undone.', 'Delete Preset', {
                type: 'warning',
                confirmButtonText: 'Delete',
                cancelButtonText: 'Cancel'
            }).then(() => {
                this.customPresets = this.customPresets.filter(p => p.id !== id);
                this.saveCustomPresetsToStorage();
                if (this.selectedPresetId === id) {
                    this.selectedPresetId = null;
                    this.selectedPresetName = '';
                }
                ElNotification.success({
                    title: 'Deleted',
                    message: 'Custom preset removed',
                    duration: 3000
                });
            }).catch(() => {});
        },

        addStep() {
            if (!this.newStepHook) return;
            const exists = this.flowConfig.steps.find(s => s.hook === this.newStepHook);
            if (exists) {
                ElNotification.warning({
                    title: 'Duplicate',
                    message: 'This cron is already in the flow',
                    duration: 3000
                });
                return;
            }
            const info = this.getCronInfo(this.newStepHook);
            this.flowConfig.steps.push({
                hook: this.newStepHook,
                name: info.name,
                icon: info.icon
            });
            this.newStepHook = null;
            this.selectedPresetId = null;
            this.selectedPresetName = '';
        },

        removeStep(idx) {
            this.flowConfig.steps.splice(idx, 1);
            this.executionResults = [];
            this.flowExecution.currentIndex = -1;
            this.selectedPresetId = null;
            this.selectedPresetName = '';
        },

        moveStep(idx, direction) {
            const newIndex = idx + direction;
            if (newIndex < 0 || newIndex >= this.flowConfig.steps.length) return;
            const steps = [...this.flowConfig.steps];
            [steps[idx], steps[newIndex]] = [steps[newIndex], steps[idx]];
            this.flowConfig.steps = steps;
            this.executionResults = [];
            this.flowExecution.currentIndex = -1;
            this.selectedPresetId = null;
            this.selectedPresetName = '';
        },

        clearSteps() {
            this.flowConfig.steps = [];
            this.executionResults = [];
            this.flowExecution = { running: false, currentIndex: -1 };
            this.selectedPresetId = null;
            this.selectedPresetName = '';
        },

        clearResults() {
            this.executionResults = [];
            this.flowExecution.currentIndex = -1;
            this.lastRunTime = '';
        },

        isStepRunning(idx) {
            return this.flowExecution.running && this.flowExecution.currentIndex === idx;
        },

        getStepStatusClass(idx) {
            if (this.isStepRunning(idx)) return 'is-running';
            if (this.executionResults[idx]) {
                const status = this.executionResults[idx].status;
                if (status === 'success') return 'is-done';
                if (status === 'failed') return 'is-failed';
                if (status === 'skipped') return 'is-skipped';
                if (status === 'running') return 'is-running';
            }
            return '';
        },

        updateResult(idx, updates) {
            const newResults = [...this.executionResults];
            newResults[idx] = { ...newResults[idx], ...updates };
            this.executionResults = newResults;
        },

        formatTime(timestamp) {
            if (!timestamp) return '—';
            return new Date(timestamp).toLocaleTimeString(undefined, {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: true
            });
        },

        async runFlow() {
            if (!this.flowConfig.steps.length || this.flowExecution.running) return;

            this.flowExecution.running = true;
            this.flowExecution.currentIndex = 0;
            this.lastRunTime = new Date().toLocaleString();

            this.executionResults = this.flowConfig.steps.map((step, idx) => {
                const info = this.getCronInfo(step.hook);
                return {
                    index: idx,
                    hook: step.hook,
                    name: info.name,
                    icon: info.icon,
                    color: info.color,
                    status: 'pending',
                    message: '',
                    startTime: null,
                    endTime: null,
                    duration: ''
                };
            });

            if (this.flowConfig.mode === 'parallel') {
                const promises = this.flowConfig.steps.map(async (step, idx) => {
                    this.updateResult(idx, { status: 'running', startTime: Date.now() });

                    try {
                        if (this.useRealData) {
                            const res = await this.adminAjax('rpt_run_cron_event', { hook: step.hook });
                            if (!res.success) throw new Error(res.data?.message || 'Execution failed');
                            this.updateResult(idx, {
                                status: 'success',
                                message: res.data?.message || 'Event triggered successfully'
                            });
                        } else {
                            await new Promise(r => setTimeout(r, 1000 + Math.random() * 1500));
                            if (Math.random() < 0.2) throw new Error('Random execution error');
                            this.updateResult(idx, {
                                status: 'success',
                                message: 'Event triggered successfully. Processed ' + Math.floor(Math.random() * 100) + ' records.'
                            });
                        }
                        ElNotification.success({
                            title: step.name,
                            message: 'Event triggered successfully',
                            duration: 3000
                        });
                    } catch (err) {
                        this.updateResult(idx, {
                            status: 'failed',
                            message: err.message || 'Execution failed'
                        });
                        ElNotification.error({
                            title: step.name,
                            message: err.message || 'Execution failed',
                            duration: 3000
                        });
                    }

                    const endTime = Date.now();
                    const result = this.executionResults[idx];
                    const duration = result.startTime ? ((endTime - result.startTime) / 1000).toFixed(2) + 's' : '—';
                    this.updateResult(idx, { endTime, duration });
                });
                await Promise.all(promises);
            } else {
                for (let i = 0; i < this.flowConfig.steps.length; i++) {
                    this.flowExecution.currentIndex = i;
                    this.updateResult(i, { status: 'running', startTime: Date.now() });

                    let isError = false;
                    let errMsg = '';

                    try {
                        if (this.useRealData) {
                            const res = await this.adminAjax('rpt_run_cron_event', { hook: this.flowConfig.steps[i].hook });
                            if (!res.success) throw new Error(res.data?.message || res.message || 'Execution failed');
                            this.updateResult(i, {
                                status: 'success',
                                message: res.data?.message || 'Event triggered successfully'
                            });
                        } else {
                            await new Promise(r => setTimeout(r, 1000 + Math.random() * 1500));
                            if (Math.random() < 0.3) throw new Error('Simulated execution timeout');
                            this.updateResult(i, {
                                status: 'success',
                                message: 'Event triggered successfully. Processed ' + Math.floor(Math.random() * 100) + ' records.'
                            });
                        }
                        ElNotification.success({
                            title: 'Step ' + (i + 1) + ': ' + this.flowConfig.steps[i].name,
                            message: 'Event triggered successfully',
                            duration: 3000
                        });
                    } catch (err) {
                        this.updateResult(i, {
                            status: 'failed',
                            message: err.message || 'Execution failed'
                        });
                        errMsg = err.message || 'Execution failed';
                        isError = true;
                        ElNotification.error({
                            title: 'Step ' + (i + 1) + ': ' + this.flowConfig.steps[i].name,
                            message: errMsg,
                            duration: 3000
                        });
                    }

                    const endTime = Date.now();
                    const result = this.executionResults[i];
                    const duration = result.startTime ? ((endTime - result.startTime) / 1000).toFixed(2) + 's' : '—';
                    this.updateResult(i, { endTime, duration });

                    if (isError && this.flowConfig.onError === 'stop') {
                        for (let j = i + 1; j < this.flowConfig.steps.length; j++) {
                            this.updateResult(j, {
                                status: 'skipped',
                                message: 'Skipped due to previous error (Stop on Error policy)'
                            });
                        }
                        break;
                    }

                    if (i < this.flowConfig.steps.length - 1 && this.flowConfig.waitTime > 0) {
                        await new Promise(r => setTimeout(r, this.flowConfig.waitTime * 1000));
                    }
                }
            }

            this.flowExecution.running = false;
            this.flowExecution.currentIndex = -1;

            const sc = this.executionResults.filter(r => r.status === 'success').length;
            const fc = this.executionResults.filter(r => r.status === 'failed').length;

            ElNotification.success({
                title: 'Execution Flow Complete',
                message: 'Success: ' + sc + ' | Failed: ' + fc + ' | Total: ' + this.executionResults.length,
                duration: 3000
            });

            this.$emit('flow-completed');
        }
    },

    mounted() {
        this.loadCustomPresetsFromStorage();
    }
};

export default CronFlowBuilder;