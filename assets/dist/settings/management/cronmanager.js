import {
  ref, reactive, computed, onMounted, onBeforeUnmount, watch, nextTick,
  defineAsyncComponent, onErrorCaptured,
} from "vue";
import ElementPlus, {
  ElNotification, ElLoading, ElMessage, ElMessageBox,
} from "element-plus";
import * as echarts from "echarts";
import CronFlowBuilder from './cronflowbuilder.js';

const CronJobsManagement = {
    name: 'CronJobsManagement',

    components: {
        CronFlowBuilder
    },

    props: {
        appId: { type: [Number, String], default: null }
    },

    template: `
        <div class="cpcrns_wrapper" :data-theme="isDark ? 'dark' : 'light'" v-loading="loadingInit" element-loading-text="Loading Cron Settings...">
            
            <!-- ============ HEADER ============ -->
            <div class="cpcrns_header_bar">
                <div class="cpcrns_header_left">
                    <h2 class="cpcrns_campaign_name">
                        <span class="cpcrns_name_icon"><i class="fas fa-cog"></i></span>
                        <el-tooltip content="Manage WordPress cron jobs, schedules, and execution logs" placement="top">
                            <span>Cron Jobs Management</span>
                        </el-tooltip>
                    </h2>
                    <div class="cpcrns_campaign_meta">
                        <el-tooltip content="System cron status" placement="top">
                            <el-tag :type="settings.status && settings.status.is_working ? 'success' : 'danger'" effect="dark" size="small" round>
                                <i :class="settings.status && settings.status.is_working ? 'fas fa-check-circle' : 'fas fa-times-circle'"></i> 
                                {{ settings.status && settings.status.is_working ? 'Cron Working' : 'Cron Disabled/Error' }}
                            </el-tag>
                        </el-tooltip>
                        <el-tooltip content="Total active cron events" placement="top">
                            <el-tag type="info" effect="plain" size="small">
                                <i class="fas fa-calendar-check"></i> {{ settings.status ? settings.status.total_events : 0 }} Events
                            </el-tag>
                        </el-tooltip>
                        <el-tooltip placement="top">
                            <template #content>
                                <div>
                                    <strong>Cron Job Caution</strong>
                                    <ul style="margin: 6px 0 0; padding-left: 18px;">
                                        <li>Avoid running long-running cron jobs to prevent timeouts.</li>
                                        <li>Schedule resource-intensive tasks during off-peak hours.</li>
                                        <li>Monitor execution times and server resource usage.</li>
                                    </ul>
                                </div>
                            </template>
                            <el-tag type="danger" effect="dark" size="small">
                                <i class="fas fa-exclamation-triangle"></i> Caution
                            </el-tag>
                        </el-tooltip>
                    </div>
                </div>

                <div class="cpcrns_header_right">
                    <el-tooltip content="Reload all cron data" placement="top">
                        <el-button size="default" @click="initData" :loading="loadingInit" class="cpcrns_btn_ghost">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </el-button>
                    </el-tooltip>
                    <el-tooltip content="Clear all cron logs" placement="top">
                        <el-button type="danger" plain size="default" @click="clearLogs" :loading="actionLoading.clear_logs">
                            <i class="fas fa-trash"></i> Clear All Logs
                        </el-button>
                    </el-tooltip>
                </div>
            </div>

            <!-- ============ TABS ============ -->
            <div class="cpcrns_tabs_container">
                <el-tabs v-model="activeTab" class="cpcrns_tabs" @tab-change="handleTabChange">
                    
                    <!-- ============ TAB 1: GENERAL SETTINGS ============ -->
                    <el-tab-pane name="settings">
                        <template #label>
                            <span class="cpcrns_tab_label"><i class="fas fa-sliders-h"></i> General Settings</span>
                        </template>
                        
                        <div v-if="loadingInit" class="cpcrns_bento_grid">
                            <el-skeleton :rows="6" animated class="cpcrns_span_8" />
                            <el-skeleton :rows="8" animated class="cpcrns_span_4" />
                        </div>

                        <div v-else-if="hasError" class="cpcrns_state_wrap">
                            <div class="cpcrns_state_icon error"><i class="fas fa-exclamation-triangle"></i></div>
                            <h3 class="cpcrns_state_title">Error Fetching Settings</h3>
                            <el-button type="primary" @click="initData">Retry</el-button>
                        </div>

                        <div v-else>
                            <!-- Row 1: Config & Status -->
                            <div class="cpcrns_bento_grid">
                                <el-card shadow="never" class="cpcrns_card cpcrns_span_8">
                                    <template #header>
                                        <div class="cpcrns_card_header">
                                            <span class="cpcrns_card_title"><i class="fas fa-wrench"></i> Cron Configuration</span>
                                        </div>
                                    </template>
                                    <el-form label-position="top" class="cpcrns_settings_form">
                                        <el-form-item label="Enable Cron System">
                                            <el-tooltip content="Turn off to halt all automated background tasks" placement="top">
                                                <el-switch v-model="settings.config.enabled" active-text="Cron Enabled" inactive-text="Disabled" />
                                            </el-tooltip>
                                        </el-form-item>
                                        <el-form-item label="Cron Execution Method">
                                            <el-radio-group v-model="settings.config.execution_method">
                                                <el-tooltip content="Uses site visitors to trigger background tasks" placement="top">
                                                    <el-radio-button label="wp">WordPress Native</el-radio-button>
                                                </el-tooltip>
                                                <el-tooltip content="Requires setting up a manual crontab on your server" placement="top">
                                                    <el-radio-button label="server">Server Cron (CLI)</el-radio-button>
                                                </el-tooltip>
                                            </el-radio-group>
                                        </el-form-item>
                                        <el-form-item label="Default Fallback Interval">
                                            <el-select v-model="settings.config.default_interval" placeholder="Select interval" style="width: 100%;">
                                                <el-option v-for="s in cronSchedules" :key="s.key" :label="s.display" :value="s.key"></el-option>
                                            </el-select>
                                        </el-form-item>
                                        <el-form-item>
                                            <el-button type="primary" @click="saveSettings" :loading="actionLoading.save_settings">
                                                <i class="fas fa-save"></i> Save Configuration
                                            </el-button>
                                        </el-form-item>
                                    </el-form>
                                </el-card>

                                <el-card shadow="never" class="cpcrns_card cpcrns_span_4">
                                    <template #header>
                                        <div class="cpcrns_card_header">
                                            <span class="cpcrns_card_title"><i class="fas fa-heartbeat"></i> System Status</span>
                                        </div>
                                    </template>
                                    <div class="cpcrns_details_list">
                                        <div class="cpcrns_detail_item">
                                            <span class="cpcrns_detail_label"><i class="fas fa-server"></i> WP Cron</span>
                                            <span class="cpcrns_detail_value" :class="settings.status.is_working ? 'cpcrns_success_val' : 'cpcrns_danger_val'">
                                                {{ settings.status.is_working ? 'Working' : 'Disabled' }}
                                            </span>
                                        </div>
                                        <div class="cpcrns_detail_item">
                                            <span class="cpcrns_detail_label"><i class="fas fa-code"></i> DISABLE_WP_CRON</span>
                                            <span class="cpcrns_detail_value" :class="settings.status.constants_disabled ? 'cpcrns_danger_val' : 'cpcrns_success_val'">
                                                {{ settings.status.constants_disabled ? 'True' : 'False' }}
                                            </span>
                                        </div>
                                        <div class="cpcrns_detail_item">
                                            <span class="cpcrns_detail_label"><i class="fas fa-clock"></i> Last Check</span>
                                            <span class="cpcrns_detail_value">{{ humaniseTimestamp(settings.status.last_check) }}</span>
                                        </div>
                                        <div class="cpcrns_detail_item">
                                            <span class="cpcrns_detail_label"><i class="fas fa-hourglass-start"></i> Next Run</span>
                                            <span class="cpcrns_detail_value">{{ humaniseTimestamp(settings.status.next_run) }}</span>
                                        </div>
                                        <div class="cpcrns_detail_item">
                                            <span class="cpcrns_detail_label"><i class="fas fa-list-ul"></i> Total Events</span>
                                            <span class="cpcrns_detail_value">{{ settings.status.total_events }}</span>
                                        </div>
                                        <div class="cpcrns_detail_item">
                                            <span class="cpcrns_detail_label"><i class="fas fa-bolt"></i> Max Exec Time</span>
                                            <span class="cpcrns_detail_value">{{ settings.status.max_execution_time }}s</span>
                                        </div>
                                        <div class="cpcrns_detail_item">
                                            <span class="cpcrns_detail_label"><i class="fas fa-memory"></i> Memory Limit</span>
                                            <span class="cpcrns_detail_value">{{ settings.status.memory_limit }}</span>
                                        </div>
                                        <div class="cpcrns_detail_item">
                                            <span class="cpcrns_detail_label"><i class="fab fa-php"></i> PHP Version</span>
                                            <span class="cpcrns_detail_value">{{ settings.status.php_version }}</span>
                                        </div>
                                    </div>
                                </el-card>
                            </div>

                            <!-- Row 2: WP vs Server Cron Info Guide -->
                            <el-card shadow="never" class="cpcrns_card cpcrns_info_guide">
                                <template #header>
                                    <div class="cpcrns_card_header">
                                        <span class="cpcrns_card_title"><i class="fas fa-book-open"></i> WordPress vs Server Cron</span>
                                    </div>
                                </template>
                                <div class="cpcrns_info_content">
                                    <el-row :gutter="20">
                                        <el-col :span="12">
                                            <div class="cpcrns_info_block">
                                                <h4><i class="fab fa-wordpress"></i> WordPress Native Cron</h4>
                                                <p>WP-Cron relies on site visitors to trigger scheduled tasks. When a user visits your site, WP checks if any scheduled tasks are due. If yes, it redirects the request to execute the cron in the background.</p>
                                                <ul>
                                                    <li><strong>Pros:</strong> Easy setup, requires no server access.</li>
                                                    <li><strong>Cons:</strong> Unreliable for low-traffic sites, can cause delays, can lead to race conditions on high-traffic sites.</li>
                                                </ul>
                                            </div>
                                        </el-col>
                                        <el-col :span="12">
                                            <div class="cpcrns_info_block">
                                                <h4><i class="fas fa-server"></i> Server Cron (CLI)</h4>
                                                <p>Server Cron is managed at the OS level (Linux). It runs independently of website traffic, executing at exact intervals via the command line (WP-CLI or wp-cron.php).</p>
                                                <ul>
                                                    <li><strong>Pros:</strong> Highly reliable, executes at precise times, improves site performance.</li>
                                                    <li><strong>Cons:</strong> Requires server/SSH access to set up.</li>
                                                </ul>
                                            </div>
                                        </el-col>
                                    </el-row>
                                    <el-divider content-position="left"><span class="cpcrns_text_muted">How to setup Server Cron</span></el-divider>
                                    
                                    <el-alert title="Step 1: Disable WP Native Cron" type="warning"  :closable="false" show-icon class="cpcrns_step_alert">
                                        Edit your <code>wp-config.php</code> file and add this line above <code>/* That's all, stop editing! */</code>:
                                    </el-alert>

                                    <div class="cpcrns_code_block">
                                        <el-button class="cpcrns_copy_btn" size="small" text @click="copyCode('define(\\'DISABLE_WP_CRON\\', true);')">
                                            <i class="fas fa-copy"></i> Copy
                                        </el-button>
                                        <pre><code>define('DISABLE_WP_CRON', true);</code></pre>
                                    </div>

                                    <el-tabs type="border-card" class="cpcrns_setup_tabs">
                                        <el-tab-pane label="Apache / cPanel">
                                            <p><strong>For cPanel Users:</strong></p>
                                            <ol class="cpcrns_setup_list">
                                                <li>Log into cPanel.</li>
                                                <li>Under "Advanced", click on "Cron Jobs".</li>
                                                <li>Set the schedule (e.g., Every 5 Minutes).</li>
                                                <li>In the Command field, enter: <code>wget -q -O - https://yourdomain.com/wp-cron.php?doing_wp_cron</code></li>
                                                <li>Click "Add New Cron Job".</li>
                                            </ol>
                                            <p><strong>For Apache/Ubuntu (CLI):</strong></p>
                                            <p>Open crontab:</p>
                                            <div class="cpcrns_code_block">
                                                <el-button class="cpcrns_copy_btn" size="small" text @click="copyCode('crontab -e')"><i class="fas fa-copy"></i> Copy</el-button>
                                                <pre><code>crontab -e</code></pre>
                                            </div>
                                            <p>Add the following line for every 5 minutes:</p>
                                            <div class="cpcrns_code_block">
                                                <el-button class="cpcrns_copy_btn" size="small" text @click="copyCode('*/5 * * * * wget -q -O - https://yourdomain.com/wp-cron.php?doing_wp_cron')"><i class="fas fa-copy"></i> Copy</el-button>
                                                <pre><code>*/5 * * * * wget -q -O - https://yourdomain.com/wp-cron.php?doing_wp_cron</code></pre>
                                            </div>
                                        </el-tab-pane>
                                        <el-tab-pane label="Nginx / Ubuntu">
                                            <p><strong>For Nginx (CLI):</strong></p>
                                            <p>Open crontab:</p>
                                            <div class="cpcrns_code_block">
                                                <el-button class="cpcrns_copy_btn" size="small" text @click="copyCode('crontab -e')"><i class="fas fa-copy"></i> Copy</el-button>
                                                <pre><code>crontab -e</code></pre>
                                            </div>
                                            <p>Add the following line for every 5 minutes:</p>
                                            <div class="cpcrns_code_block">
                                                <el-button class="cpcrns_copy_btn" size="small" text @click="copyCode('*/5 * * * * wget -q -O - https://yourdomain.com/wp-cron.php?doing_wp_cron')"><i class="fas fa-copy"></i> Copy</el-button>
                                                <pre><code>*/5 * * * * wget -q -O - https://yourdomain.com/wp-cron.php?doing_wp_cron</code></pre>
                                            </div>
                                            <el-alert type="info" :closable="false" show-icon class="cpcrns_step_alert">
                                                Alternatively, use PHP CLI directly for better performance: <br>
                                                <code>*/5 * * * * /usr/bin/php /var/www/html/wp-cron.php?doing_wp_cron</code>
                                            </el-alert>
                                            <p><strong>Using Systemd Timers (Alternative):</strong></p>
                                            <p>Create a service file <code>/etc/systemd/system/wp-cron.service</code>:</p>
                                            <div class="cpcrns_code_block">
                                                <el-button class="cpcrns_copy_btn" size="small" text @click="copyCode('[Unit]\\nDescription=WP Cron\\n\\n[Service]\\nExecStart=/usr/bin/php /var/www/html/wp-cron.php')"><i class="fas fa-copy"></i> Copy</el-button>
                                                <pre><code>[Unit]
Description=WP Cron

[Service]
ExecStart=/usr/bin/php /var/www/html/wp-cron.php</code></pre>
                                            </div>
                                            <p>Create a timer file <code>/etc/systemd/system/wp-cron.timer</code>:</p>
                                            <div class="cpcrns_code_block">
                                                <el-button class="cpcrns_copy_btn" size="small" text @click="copyCode('[Timer]\\nOnCalendar=*:0/5\\nPersistent=true')"><i class="fas fa-copy"></i> Copy</el-button>
                                                <pre><code>[Timer]
OnCalendar=*:0/5
Persistent=true</code></pre>
                                            </div>
                                            <p>Enable and start it:</p>
                                            <div class="cpcrns_code_block">
                                                <el-button class="cpcrns_copy_btn" size="small" text @click="copyCode('systemctl enable --now wp-cron.timer')"><i class="fas fa-copy"></i> Copy</el-button>
                                                <pre><code>systemctl enable --now wp-cron.timer</code></pre>
                                            </div>
                                        </el-tab-pane>
                                    </el-tabs>
                                </div>
                            </el-card>
                        </div>
                    </el-tab-pane>

                    <!-- ============ TAB 2: SCHEDULED EVENTS ============ -->
                    <el-tab-pane name="events" lazy>
                        <template #label>
                            <span class="cpcrns_tab_label"><i class="fas fa-list-alt"></i> Scheduled Events</span>
                        </template>
                        
                        <div v-if="loading.events" class="cpcrns_bento_grid">
                            <el-skeleton :rows="12" animated class="cpcrns_span_12" />
                        </div>
                        <div v-else-if="hasErrorEvents" class="cpcrns_state_wrap">
                            <div class="cpcrns_state_icon error"><i class="fas fa-exclamation-triangle"></i></div>
                            <h3 class="cpcrns_state_title">Error Fetching Events</h3>
                            <el-button type="primary" @click="fetchScheduledEvents">Retry</el-button>
                        </div>
                        <div v-else-if="!scheduledEvents.length && use_real_data" class="cpcrns_no_data">
                            <i class="fas fa-inbox"></i>
                            <span>No scheduled events available</span>
                        </div>
                        
                        <div v-else>
                            <!-- KPI Cards -->
                            <div class="cpcrns_kpi_grid">
                                <div class="cpcrns_kpi_card">
                                    <div class="cpcrns_kpi_icon cpcrns_kpi_bg_primary"><i class="fas fa-calendar-day"></i></div>
                                    <div class="cpcrns_kpi_info">
                                        <span class="cpcrns_kpi_value">{{ eventStats.total }}</span>
                                        <span class="cpcrns_kpi_label">Total Events</span>
                                    </div>
                                </div>
                                <div class="cpcrns_kpi_card">
                                    <div class="cpcrns_kpi_icon cpcrns_kpi_bg_success"><i class="fas fa-check-circle"></i></div>
                                    <div class="cpcrns_kpi_info">
                                        <span class="cpcrns_kpi_value">{{ eventStats.active }}</span>
                                        <span class="cpcrns_kpi_label">Active Events</span>
                                    </div>
                                </div>
                                <div class="cpcrns_kpi_card">
                                    <div class="cpcrns_kpi_icon cpcrns_kpi_bg_warning"><i class="fas fa-hourglass-half"></i></div>
                                    <div class="cpcrns_kpi_info">
                                        <span class="cpcrns_kpi_value">{{ eventStats.due_soon }}</span>
                                        <span class="cpcrns_kpi_label">Due Soon (Next 1h)</span>
                                    </div>
                                </div>
                                <div class="cpcrns_kpi_card">
                                    <div class="cpcrns_kpi_icon cpcrns_kpi_bg_info"><i class="fas fa-layer-group"></i></div>
                                    <div class="cpcrns_kpi_info">
                                        <span class="cpcrns_kpi_value">{{ eventStats.groups }}</span>
                                        <span class="cpcrns_kpi_label">Unique Groups</span>
                                    </div>
                                </div>
                            </div>

                            <el-card shadow="never" class="cpcrns_card cpcrns_table_card">
                                <template #header>
                                    <div class="cpcrns_table_header">
                                        <div class="cpcrns_table_header_left">
                                            <span class="cpcrns_card_title"><i class="fas fa-calendar-times"></i> All Scheduled Tasks</span>
                                        </div>
                                        <div class="cpcrns_table_filters">
                                            <el-input v-model="eventFilters.search" placeholder="Search hook name..." clearable style="width: 220px;" @keyup.enter.native="eventPagination.page = 1; fetchScheduledEvents()">
                                                <template #append><el-button @click="eventPagination.page = 1; fetchScheduledEvents()"><i class="fas fa-search"></i></el-button></template>
                                            </el-input>
                                            <el-select v-model="eventFilters.status" placeholder="Status" clearable style="width: 130px;" @change="eventPagination.page = 1; fetchScheduledEvents()">
                                                <el-option label="Active" value="active"></el-option>
                                                <el-option label="Inactive" value="inactive"></el-option>
                                            </el-select>
                                        </div>
                                    </div>
                                </template>
                                <el-table 
                                    :data="scheduledEvents" 
                                    style="width: 100%" 
                                    class="cpcrns_token_table"
                                    :empty-text="use_real_data ? 'No scheduled events found' : 'No data available'"
                                    :header-cell-style="{ background: 'var(--cpcrns-surface-secondary)', color: 'var(--cpcrns-text-secondary)', fontWeight: '700', fontSize: '11px', textTransform: 'uppercase' }"
                                >
                                    <el-table-column label="ID" width="180" prop="id">
                                        <template #default="{ row }">
                                            <el-tooltip
                                            :content="String(row.id)"
                                            placement="top"
                                            :disabled="!row.id || String(row.id).length <= 35"
                                            >
                                            <span>
                                                {{ String(row.id).length > 35 ? String(row.id).slice(0, 35) + '...' : row.id }}
                                            </span>
                                            </el-tooltip>
                                        </template>
                                    </el-table-column>

                                    <el-table-column label="Hook Name" min-width="220">
                                        <template #default="{ row }">
                                            <span class="cpcrns_mono">{{ row.hook }}</span>
                                        </template>
                                    </el-table-column>
                                    <el-table-column label="Group" width="140">
                                        <template #default="{ row }">
                                            <el-tag size="small" effect="plain" :type="row.group === 'ActionScheduler' ? 'warning' : 'info'">{{ row.group || 'Core' }}</el-tag>
                                        </template>
                                    </el-table-column>
                                    <el-table-column label="Arguments" min-width="140">
                                        <template #default="{ row }">
                                            <el-tooltip :content="JSON.stringify(row.args)" placement="top" :disabled="!row.args || row.args.length === 0">
                                                <span class="cpcrns_text_muted">[{{ row.args ? row.args.length : 0 }} Args]</span>
                                            </el-tooltip>
                                        </template>
                                    </el-table-column>
                                    <el-table-column label="Schedule" min-width="180">
                                        <template #default="{ row }">
                                            <el-tag size="small" effect="plain">{{ row.schedule }}</el-tag>
                                        </template>
                                    </el-table-column>
                                    <el-table-column label="Interval" width="120">
                                        <template #default="{ row }">
                                            <span class="cpcrns_text_muted">{{ row.interval }}s</span>
                                        </template>
                                    </el-table-column>
                                    <el-table-column label="Next Run" width="240">
                                        <template #default="{ row }">
                                            <el-tooltip :content="formatToLocalDateTime(row.next_run)" placement="top">
                                                <span class="cpcrns_time_human"><i class="far fa-clock cpcrns_time_icon"></i> {{ formatTimeWithAmPm(row.next_run) }} <small>({{ humaniseTimestamp(row.next_run) }})</small></span>
                                            </el-tooltip>
                                        </template>
                                    </el-table-column>
                                    <el-table-column label="Last Run" width="240">
                                        <template #default="{ row }">
                                            <el-tooltip :content="formatToLocalDateTime(row.last_run)" placement="top">
                                                <span class="cpcrns_time_human"><i class="far fa-clock cpcrns_time_icon"></i> {{ formatTimeWithAmPm(row.last_run) }} <small>({{ humaniseTimestamp(row.last_run) }})</small></span>
                                            </el-tooltip>
                                        </template>
                                    </el-table-column>
                                    <el-table-column label="Status" width="100" align="center">
                                        <template #default="{ row }">
                                            <div class="cpcrns_status_badge" :class="row.is_active ? 'cpcrns_status_active' : 'cpcrns_status_inactive'">
                                                <span class="cpcrns_status_dot"></span>
                                                <span>{{ row.is_active ? 'Active' : 'Inactive' }}</span>
                                            </div>
                                        </template>
                                    </el-table-column>
                                    <el-table-column label="Actions" width="150" align="center" fixed="right">
                                        <template #default="{ row }">
                                            <el-tooltip content="Run this event immediately" placement="top">
                                                <el-button size="small" type="primary" plain @click="runEvent(row.hook, row.id, 'events')" :loading="actionLoading['run_' + row.id]">
                                                    <i class="fas fa-play"></i>
                                                </el-button>
                                            </el-tooltip>
                                            <el-tooltip content="Delete/Unschedule this event" placement="top">
                                                <el-button size="small" type="danger" plain @click="deleteEvent(row.hook, row.id)" :loading="actionLoading['del_' + row.id]">
                                                    <i class="fas fa-trash"></i>
                                                </el-button>
                                            </el-tooltip>
                                        </template>
                                    </el-table-column>
                                </el-table>
                                <div class="cpcrns_pagination_wrap">
                                    <el-pagination
                                        v-model:current-page="eventPagination.page"
                                        v-model:page-size="eventPagination.perPage"
                                        :page-sizes="[10, 20, 50, 100]"
                                        layout="total, sizes, prev, pager, next"
                                        :total="eventPagination.total"
                                        @size-change="fetchScheduledEvents"
                                        @current-change="fetchScheduledEvents"
                                    />
                                </div>
                            </el-card>
                        </div>
                    </el-tab-pane>

                    <!-- ============ TAB 3: MAILER SPECIFIC CRONS ============ -->
                    <el-tab-pane name="mailer" lazy>
                        <template #label>
                            <span class="cpcrns_tab_label"><i class="fas fa-envelope-open-text"></i> Mailer Crons</span>
                        </template>

                        <div v-if="loading.mailer" class="cpcrns_mailer_grid">
                            <el-skeleton v-for="i in 8" :key="i" :rows="6" animated class="cpcrns_mailer_skel" />
                        </div>
                        <div v-else-if="hasErrorMailer" class="cpcrns_state_wrap">
                            <div class="cpcrns_state_icon error"><i class="fas fa-exclamation-triangle"></i></div>
                            <h3 class="cpcrns_state_title">Error Fetching Mailer Crons</h3>
                            <el-button type="primary" @click="fetchMailerCrons">Retry</el-button>
                        </div>
                        <div v-else-if="!mailerCrons.length && use_real_data" class="cpcrns_no_data">
                            <i class="fas fa-inbox"></i>
                            <span>No mailer specific cron jobs found</span>
                        </div>

                        <div v-else>
                            <!-- KPI Cards for Mailer -->
                            <div class="cpcrns_kpi_grid">
                                <div class="cpcrns_kpi_card">
                                    <div class="cpcrns_kpi_icon cpcrns_kpi_bg_primary"><i class="fas fa-cogs"></i></div>
                                    <div class="cpcrns_kpi_info">
                                        <span class="cpcrns_kpi_value">{{ mailerStats.total }}</span>
                                        <span class="cpcrns_kpi_label">Total Mailer Crons</span>
                                    </div>
                                </div>
                                <div class="cpcrns_kpi_card">
                                    <div class="cpcrns_kpi_icon cpcrns_kpi_bg_success"><i class="fas fa-play"></i></div>
                                    <div class="cpcrns_kpi_info">
                                        <span class="cpcrns_kpi_value">{{ mailerStats.active }}</span>
                                        <span class="cpcrns_kpi_label">Scheduled/Active</span>
                                    </div>
                                </div>
                                <div class="cpcrns_kpi_card">
                                    <div class="cpcrns_kpi_icon cpcrns_kpi_bg_danger"><i class="fas fa-stop"></i></div>
                                    <div class="cpcrns_kpi_info">
                                        <span class="cpcrns_kpi_value">{{ mailerStats.stopped }}</span>
                                        <span class="cpcrns_kpi_label">Stopped/Unscheduled</span>
                                    </div>
                                </div>
                                <div class="cpcrns_kpi_card">
                                    <div class="cpcrns_kpi_icon cpcrns_kpi_bg_warning"><i class="fas fa-clock"></i></div>
                                    <div class="cpcrns_kpi_info">
                                        <span class="cpcrns_kpi_value">{{ mailerStats.lastRunFormatted }}</span>
                                        <span class="cpcrns_kpi_label">Last Execution</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Execution Flow Builder Intro Block -->
                            <el-card shadow="never" class="cpcrns_card cpcrns_flow_intro_card">
                                <div class="cpcrns_flow_intro_content">
                                    <div class="cpcrns_flow_intro_left">
                                        <span class="cpcrns_card_title"><i class="fas fa-project-diagram"></i> Execution Configs</span> <span><el-tag type="danger" effect="dark" size="small" >Always schedule rather than run immediately to avoid timeouts for long-running jobs</el-tag></span>
                                        <p class="cpcrns_flow_intro_desc">Create a custom sequence of cron executions. Run crons one after another with specific wait intervals, or in parallel. The backend will execute these in your defined order and handle errors based on your configuration.</p>
                                    </div>
                                    <el-button type="primary" @click="openFlowModal"><i class="fas fa-cogs"></i> Configure Flow</el-button>
                                </div>
                            </el-card>

                            <!-- Mailer Cron Cards -->
                            <div class="cpcrns_mailer_grid">
                                <el-card shadow="never" class="cpcrns_card cpcrns_mailer_card" v-for="cron in mailerCrons" :key="cron.id">
                                    <div class="cpcrns_mailer_card_top">
                                        <div class="cpcrns_mailer_icon" :style="{ background: cron.color + '22', color: cron.color }">
                                            <i :class="cron.icon"></i>
                                        </div>
                                        <el-tag type="success" effect="dark" size="small" round v-if="cron.is_scheduled">SCHEDULED</el-tag>
                                        <el-tag type="danger" effect="dark" size="small" round v-else>STOPPED</el-tag>
                                    </div>
                                    <h3 class="cpcrns_mailer_title">{{ cron.name }}</h3>
                                    <p class="cpcrns_mailer_desc">{{ cron.description }}</p>
                                    
                                    <div class="cpcrns_mailer_meta">
                                        <div class="cpcrns_mailer_meta_item">
                                            <span class="cpcrns_detail_label"><i class="fas fa-history"></i> Last Run</span>
                                            <span class="cpcrns_detail_value">{{ formatTimeWithAmPm(cron.last_run) }}</span>
                                            <span class="cpcrns_mailer_humanized">{{ humaniseTimestamp(cron.last_run) }}</span>
                                        </div>
                                        <div class="cpcrns_mailer_meta_item">
                                            <span class="cpcrns_detail_label"><i class="fas fa-calendar-day"></i> Next Run</span>
                                            <span class="cpcrns_detail_value">{{ formatTimeWithAmPm(cron.next_run) }}</span>
                                            <span class="cpcrns_mailer_humanized">{{ humaniseTimestamp(cron.next_run) }}</span>
                                        </div>
                                    </div>

                                    <div class="cpcrns_mailer_actions">
                                        <el-select 
                                            v-model="cron.selected_schedule" 
                                            placeholder="Set Schedule" 
                                            size="small" 
                                            class="cpcrns_schedule_select"
                                            @change="updateMailerCronSchedule(cron)"
                                        >
                                            <el-option label="Unschedule" value="unschedule"></el-option>
                                            <el-option v-for="s in cronSchedules" :key="s.key" :label="s.display" :value="s.key"></el-option>
                                        </el-select>

                                        <el-tooltip content="Execute this task manually now" placement="top">
                                            <el-button type="primary" plain size="small" @click="runEvent(cron.hook, cron.id, 'mailer')" :loading="actionLoading['run_' + cron.id]">
                                                <i class="fas fa-play"></i> Run
                                            </el-button>
                                        </el-tooltip>
                                    </div>
                                </el-card>
                            </div>
                        </div>
                    </el-tab-pane>

                    <!-- ============ TAB 4: CRON LOGS ============ -->
                    <el-tab-pane name="logs" lazy >
                        <template #label>
                            <span class="cpcrns_tab_label" style="display:none !important;"><i class="fas fa-terminal"></i> Cron Logs</span>
                        </template>

                        <div v-if="loading.logs" class="cpcrns_bento_grid">
                            <el-skeleton :rows="10" animated class="cpcrns_span_8" />
                            <el-skeleton :rows="4" animated class="cpcrns_span_4" />
                        </div>
                        <div v-else-if="hasErrorLogs" class="cpcrns_state_wrap">
                            <div class="cpcrns_state_icon error"><i class="fas fa-exclamation-triangle"></i></div>
                            <h3 class="cpcrns_state_title">Error Fetching Logs</h3>
                            <el-button type="primary" @click="fetchCronLogs">Retry</el-button>
                        </div>
                        <div v-else-if="!cronLogs.length && use_real_data" class="cpcrns_no_data">
                            <i class="fas fa-inbox"></i>
                            <span>No cron logs available</span>
                        </div>

                        <div v-else class="cpcrns_bento_grid">
                            <!-- KPIs for Logs -->
                            <div class="cpcrns_kpi_grid cpcrns_span_12">
                                <div class="cpcrns_kpi_card">
                                    <div class="cpcrns_kpi_icon cpcrns_kpi_bg_info"><i class="fas fa-database"></i></div>
                                    <div class="cpcrns_kpi_info">
                                        <span class="cpcrns_kpi_value">{{ logStats.total }}</span>
                                        <span class="cpcrns_kpi_label">Total Executions</span>
                                    </div>
                                </div>
                                <div class="cpcrns_kpi_card">
                                    <div class="cpcrns_kpi_icon cpcrns_kpi_bg_success"><i class="fas fa-check-double"></i></div>
                                    <div class="cpcrns_kpi_info">
                                        <span class="cpcrns_kpi_value">{{ logStats.success }}</span>
                                        <span class="cpcrns_kpi_label">Successful Runs</span>
                                    </div>
                                </div>
                                <div class="cpcrns_kpi_card">
                                    <div class="cpcrns_kpi_icon cpcrns_kpi_bg_danger"><i class="fas fa-exclamation-circle"></i></div>
                                    <div class="cpcrns_kpi_info">
                                        <span class="cpcrns_kpi_value">{{ logStats.failed }}</span>
                                        <span class="cpcrns_kpi_label">Failed Runs</span>
                                    </div>
                                </div>
                                <div class="cpcrns_kpi_card">
                                    <div class="cpcrns_kpi_icon cpcrns_kpi_bg_warning"><i class="fas fa-stopwatch"></i></div>
                                    <div class="cpcrns_kpi_info">
                                        <span class="cpcrns_kpi_value">{{ logStats.avgDuration }}s</span>
                                        <span class="cpcrns_kpi_label">Avg Execution Time</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Logs Table -->
                            <el-card shadow="never" class="cpcrns_card cpcrns_span_8 cpcrns_table_card">
                                <template #header>
                                    <div class="cpcrns_table_header">
                                        <div class="cpcrns_table_header_left">
                                            <span class="cpcrns_card_title"><i class="fas fa-stream"></i> Execution History</span>
                                        </div>
                                        <div class="cpcrns_table_filters">
                                            <el-input v-model="logFilters.search" placeholder="Search hook..." clearable style="width: 200px;" @keyup.enter.native="logPagination.page = 1; fetchCronLogs()">
                                                <template #append><el-button @click="logPagination.page = 1; fetchCronLogs()"><i class="fas fa-search"></i></el-button></template>
                                            </el-input>
                                            <el-select v-model="logFilters.status" placeholder="Status" clearable style="width: 120px;" @change="logPagination.page = 1; fetchCronLogs()">
                                                <el-option label="Success" value="success"></el-option>
                                                <el-option label="Failed" value="failed"></el-option>
                                            </el-select>
                                        </div>
                                    </div>
                                </template>
                                <el-table 
                                    :data="cronLogs" 
                                    style="width: 100%" 
                                    class="cpcrns_token_table"
                                    :empty-text="use_real_data ? 'No logs found' : 'No data available'"
                                    :header-cell-style="{ background: 'var(--cpcrns-surface-secondary)', color: 'var(--cpcrns-text-secondary)', fontWeight: '700', fontSize: '11px', textTransform: 'uppercase' }"
                                >
                                    <el-table-column label="ID" width="70">
                                        <template #default="{ row }">#{{ row.id }}</template>
                                    </el-table-column>
                                    <el-table-column label="Hook Name" min-width="200">
                                        <template #default="{ row }">
                                            <span class="cpcrns_mono">{{ row.hook }}</span>
                                        </template>
                                    </el-table-column>
                                    <el-table-column label="Group" width="140">
                                        <template #default="{ row }">
                                            <el-tag size="small" effect="plain" :type="row.group === 'ActionScheduler' ? 'warning' : 'info'">{{ row.group || 'Core' }}</el-tag>
                                        </template>
                                    </el-table-column>
                                    <el-table-column label="Event Type" width="120">
                                        <template #default="{ row }">
                                            <span class="cpcrns_chip" :class="row.event_type === 'manual' ? 'cpcrns_chip_info' : 'cpcrns_chip_warning'">{{ row.event_type }}</span>
                                        </template>
                                    </el-table-column>
                                    <el-table-column label="Status" width="110" align="center">
                                        <template #default="{ row }">
                                            <div class="cpcrns_status_badge" :class="row.status === 'success' ? 'cpcrns_status_active' : 'cpcrns_status_blocked'">
                                                <span class="cpcrns_status_dot"></span>
                                                <span>{{ row.status }}</span>
                                            </div>
                                        </template>
                                    </el-table-column>
                                    <el-table-column label="Duration" width="100" align="center">
                                        <template #default="{ row }">
                                            <span class="cpcrns_text_muted">{{ row.duration }}s</span>
                                        </template>
                                    </el-table-column>
                                    <el-table-column label="Memory" width="110" align="center">
                                        <template #default="{ row }">
                                            <span class="cpcrns_text_muted">{{ row.memory_usage }}</span>
                                        </template>
                                    </el-table-column>
                                    <el-table-column label="Time" width="240">
                                        <template #default="{ row }">
                                            <el-tooltip :content="formatToLocalDateTime(row.created_at)" placement="top">
                                                <span class="cpcrns_time_human"><i class="far fa-clock cpcrns_time_icon"></i> {{ formatTimeWithAmPm(row.created_at) }} <small>({{ humaniseTimestamp(row.created_at) }})</small></span>
                                            </el-tooltip>
                                        </template>
                                    </el-table-column>
                                    <el-table-column label="Actions" width="80" align="center" fixed="right">
                                        <template #default="{ row }">
                                            <el-tooltip content="View detailed log" placement="top">
                                                <el-button text size="small" type="primary" @click="viewLogDetails(row)"><i class="fas fa-eye"></i></el-button>
                                            </el-tooltip>
                                        </template>
                                    </el-table-column>
                                </el-table>
                                <div class="cpcrns_pagination_wrap">
                                    <el-pagination
                                        v-model:current-page="logPagination.page"
                                        v-model:page-size="logPagination.perPage"
                                        :page-sizes="[10, 20, 50, 100]"
                                        layout="total, sizes, prev, pager, next"
                                        :total="logPagination.total"
                                        @size-change="fetchCronLogs"
                                        @current-change="fetchCronLogs"
                                    />
                                </div>
                            </el-card>

                            <!-- Recent Errors -->
                            <el-card shadow="never" class="cpcrns_card cpcrns_span_4">
                                <template #header>
                                    <div class="cpcrns_card_header">
                                        <span class="cpcrns_card_title"><i class="fas fa-bug"></i> Recent Errors</span>
                                    </div>
                                </template>
                                <div class="cpcrns_timeline">
                                    <div v-for="err in recentErrors" :key="err.id" class="cpcrns_timeline_item">
                                        <div class="cpcrns_timeline_dot cpcrns_timeline_danger"><i class="fas fa-exclamation"></i></div>
                                        <div class="cpcrns_timeline_content">
                                            <span class="cpcrns_timeline_title">{{ err.hook }}</span>
                                            <span class="cpcrns_timeline_time cpcrns_danger_val">{{ humaniseTimestamp(err.created_at) }}</span>
                                            <p class="cpcrns_log_msg">{{ err.message }}</p>
                                        </div>
                                    </div>
                                    <div v-if="!recentErrors.length" class="cpcrns_no_data" style="min-height: 200px;">
                                        <i class="fas fa-check-circle"></i>
                                        <span>No recent errors</span>
                                    </div>
                                </div>
                            </el-card>
                        </div>
                    </el-tab-pane>
                </el-tabs>
            </div>

            <!-- ============ LOG DETAIL MODAL ============ -->
            <el-dialog v-model="modals.logDetail.visible" title="Cron Log Details" width="600px" :close-on-click-modal="false">
                <div v-if="modals.logDetail.data" class="cpcrns_details_list">
                    <div class="cpcrns_detail_item">
                        <span class="cpcrns_detail_label"><i class="fas fa-hashtag"></i> Log ID</span>
                        <span class="cpcrns_detail_value">#{{ modals.logDetail.data.id }}</span>
                    </div>
                    <div class="cpcrns_detail_item">
                        <span class="cpcrns_detail_label"><i class="fas fa-link"></i> Hook Name</span>
                        <span class="cpcrns_detail_value cpcrns_mono">{{ modals.logDetail.data.hook }}</span>
                    </div>
                    <div class="cpcrns_detail_item">
                        <span class="cpcrns_detail_label"><i class="fas fa-layer-group"></i> Group</span>
                        <span class="cpcrns_detail_value">{{ modals.logDetail.data.group || 'Core' }}</span>
                    </div>
                    <div class="cpcrns_detail_item">
                        <span class="cpcrns_detail_label"><i class="fas fa-flag"></i> Status</span>
                        <span class="cpcrns_detail_value">
                            <div class="cpcrns_status_badge" :class="modals.logDetail.data.status === 'success' ? 'cpcrns_status_active' : 'cpcrns_status_blocked'">
                                <span class="cpcrns_status_dot"></span>
                                <span>{{ modals.logDetail.data.status }}</span>
                            </div>
                        </span>
                    </div>
                    <div class="cpcrns_detail_item">
                        <span class="cpcrns_detail_label"><i class="fas fa-stopwatch"></i> Duration</span>
                        <span class="cpcrns_detail_value">{{ modals.logDetail.data.duration }}s</span>
                    </div>
                    <div class="cpcrns_detail_item">
                        <span class="cpcrns_detail_label"><i class="fas fa-memory"></i> Memory Used</span>
                        <span class="cpcrns_detail_value">{{ modals.logDetail.data.memory_usage }}</span>
                    </div>
                    <div class="cpcrns_detail_item">
                        <span class="cpcrns_detail_label"><i class="fas fa-clock"></i> Execution Time</span>
                        <span class="cpcrns_detail_value">{{ formatToLocalDateTime(modals.logDetail.data.created_at) }}</span>
                    </div>
                </div>
                
                <div class="cpcrns_json_view">
                    <div class="cpcrns_json_header"><i class="fas fa-brackets-curly"></i><span>Output / Error Message</span></div>
                    <pre>{{ modals.logDetail.data?.message || 'No output or error message recorded.' }}</pre>
                </div>
                
                <template #footer>
                    <el-button @click="modals.logDetail.visible = false">Close</el-button>
                </template>
            </el-dialog>

            <!-- ============ EXECUTION FLOW BUILDER MODAL (Loads CronFlowBuilder Component) ============ -->
            <el-dialog 
                v-model="modals.flowBuilder.visible" 
                title="Execution Configs" 
                width="95vw" 
                :close-on-click-modal="false" 
                :show-close="true" 
                custom-class="cpcrns_flow_dialog cpcrns_flow_dialog_large"
                top="2.5vh"
                destroy-on-close
                
                :z-index="100300"
            >
                <CronFlowBuilder 
                    :mailer-crons="mailerCrons" 
                    :use-real-data="use_real_data"
                    :is-dark="isDark"
                    @flow-completed="fetchMailerCrons"
                />
            </el-dialog>

        </div>
    `,

    data() {
        return {
            use_real_data: true,
            loadingInit: false,
            loading: {
                events: false,
                mailer: false,
                logs: false
            },
            hasError: false,
            hasErrorEvents: false,
            hasErrorMailer: false,
            hasErrorLogs: false,
            isDark: false,
            activeTab: 'settings',
            themeObserver: null,
            abortController: null,

            settings: {
                config: {
                    enabled: true,
                    execution_method: 'wp',
                    default_interval: 'every_15_minutes'
                },
                status: {
                    is_working: true,
                    constants_disabled: false,
                    last_check: null,
                    next_run: null,
                    total_events: 0,
                    max_execution_time: 30,
                    memory_limit: '256M',
                    php_version: '8.1'
                }
            },
            scheduledEvents: [],
            mailerCrons: [],
            cronLogs: [],
            recentErrors: [],

            eventStats: { total: 0, active: 0, due_soon: 0, groups: 0 },
            mailerStats: { total: 0, active: 0, stopped: 0, lastRunFormatted: 'Never' },
            logStats: { total: 0, success: 0, failed: 0, avgDuration: 0 },

            actionLoading: {
                save_settings: false,
                clear_logs: false
            },

            eventFilters: { search: '', status: '' },
            eventPagination: { page: 1, perPage: 20, total: 0 },
            
            logFilters: { search: '', status: '', hook: '' },
            logPagination: { page: 1, perPage: 20, total: 0 },

            modals: {
                logDetail: {
                    visible: false,
                    data: null
                },
                flowBuilder: {
                    visible: false
                }
            },

            cronSchedules: [
                { key: 'every_minute', display: 'Every 1 minute' },
                { key: 'every_2_minutes', display: 'Every 2 minutes' },
                { key: 'every_5_minutes', display: 'Every 5 minutes' },
                { key: 'every_10_minutes', display: 'Every 10 minutes' },
                { key: 'every_30_minutes', display: 'Every 30 minutes' },
                { key: 'hourly', display: 'Hourly' },
                { key: 'every_2_hours', display: 'Every 2 hours' },
                { key: 'every_5_hours', display: 'Every 5 hours' },
                { key: 'every_12_hours', display: 'Every 12 hours' },
                { key: 'daily', display: 'Daily' },
                { key: 'every_2_days', display: 'Every 2 days' },
                { key: 'every_5_days', display: 'Every 5 days' },
                { key: 'weekly', display: 'Weekly' },
                { key: 'every_2_weeks', display: 'Every 2 weeks' },
                { key: 'every_3_weeks', display: 'Every 3 weeks' },
                { key: 'every_4_weeks', display: 'Every 4 weeks' },
                { key: 'monthly', display: 'Monthly' },
                { key: 'every_2_months', display: 'Every 2 months' },
                { key: 'every_3_months', display: 'Every 3 months' },
                { key: 'every_6_months', display: 'Every 6 months' },
                { key: 'yearly', display: 'Yearly' }
            ]
        };
    },

    mounted() {
        this.detectTheme();
        this.themeObserver = new MutationObserver(this.detectTheme);
        this.themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });

        this.initData();
        window.addEventListener('resize', this.handleResize);
    },

    beforeUnmount() {
        window.removeEventListener('resize', this.handleResize);
        if (this.themeObserver) this.themeObserver.disconnect();
        if (this.abortController) this.abortController.abort();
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

        detectTheme() {
            this.isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        },

        handleTabChange(tab) {
            if (tab === 'events' && !this.scheduledEvents.length) this.fetchScheduledEvents();
            if (tab === 'mailer' && !this.mailerCrons.length) this.fetchMailerCrons();
            if (tab === 'logs' && !this.cronLogs.length) this.fetchCronLogs();
        },

        initData() {
            if (this.abortController) this.abortController.abort();
            this.abortController = new AbortController();

            if (this.use_real_data) {
                this.loadingInit = true;
                this.hasError = false;

                this.adminAjax('rpt_get_cron_settings')
                    .then(data => {
                        if (data.success && data.data) {
                            this.settings.config = data.data.config || this.settings.config;
                            this.settings.status = data.data.status || this.settings.status;
                        } else {
                            this.hasError = true;
                        }
                    })
                    .catch(err => {
                        if (err.name !== 'AbortError') {
                            console.error('Fetch settings error:', err);
                            this.hasError = true;
                        }
                    })
                    .finally(() => {
                        this.loadingInit = false;
                    });
            } else {
                this.loadingInit = true;
                setTimeout(() => {
                    this.settings = this.getDummySettings();
                    this.loadingInit = false;
                }, 600);
            }
        },

        async saveSettings() {
            this.actionLoading.save_settings = true;
            try {
                if (this.use_real_data) {
                    const res = await this.adminAjax('rpt_save_cron_settings', this.settings.config);
                    if (res.success) {
                        ElNotification.success('Cron settings saved successfully!');
                    } else {
                        throw new Error(res.data?.message || 'Failed to save settings');
                    }
                } else {
                    await new Promise(r => setTimeout(r, 800));
                    ElNotification.success('Cron settings saved (Dummy Mode).');
                }
            } catch (err) {
                ElNotification.error(err.message || 'Error saving settings');
            } finally {
                this.actionLoading.save_settings = false;
            }
        },

        fetchScheduledEvents() {
            this.loading.events = true;
            this.hasErrorEvents = false;

            if (this.use_real_data) {
                this.adminAjax('rpt_get_scheduled_events', {
                    page: this.eventPagination.page,
                    per_page: this.eventPagination.perPage,
                    search: this.eventFilters.search,
                    status: this.eventFilters.status || ''
                }).then(data => {
                    if (data.success && data.data) {
                        this.scheduledEvents = data.data.events || [];
                        this.eventPagination.total = data.data.total || 0;
                        this.calculateEventStats();
                    } else {
                        this.scheduledEvents = [];
                        this.eventPagination.total = 0;
                    }
                }).catch(err => {
                    console.error('Fetch events error:', err);
                    this.hasErrorEvents = true;
                }).finally(() => {
                    this.loading.events = false;
                });
            } else {
                setTimeout(() => {
                    this.scheduledEvents = this.getDummyEvents();
                    this.eventPagination.total = this.scheduledEvents.length;
                    this.calculateEventStats();
                    this.loading.events = false;
                }, 600);
            }
        },

        calculateEventStats() {
            const now = new Date();
            const oneHourLater = new Date(now.getTime() + 3600000);
            const groups = new Set();

            this.eventStats.total = this.scheduledEvents.length;
            this.eventStats.active = this.scheduledEvents.filter(e => e.is_active).length;
            this.eventStats.due_soon = this.scheduledEvents.filter(e => {
                const d = this.parseTimestamp(e.next_run);
                return e.is_active && d && d >= now && d <= oneHourLater;
            }).length;
            
            this.scheduledEvents.forEach(e => groups.add(e.group || 'Core'));
            this.eventStats.groups = groups.size;
        },

        fetchMailerCrons() {
            this.loading.mailer = true;
            this.hasErrorMailer = false;

            if (this.use_real_data) {
                this.adminAjax('rpt_get_mailer_specific_crons')
                    .then(data => {
                        if (data.success && data.data) {
                            this.mailerCrons = data.data.crons || [];
                            this.calculateMailerStats();
                        } else {
                            this.mailerCrons = [];
                        }
                    })
                    .catch(err => {
                        console.error('Fetch mailer crons error:', err);
                        this.hasErrorMailer = true;
                    })
                    .finally(() => {
                        this.loading.mailer = false;
                    });
            } else {
                setTimeout(() => {
                    this.mailerCrons = this.getDummyMailerCrons();
                    this.calculateMailerStats();
                    this.loading.mailer = false;
                }, 600);
            }
        },

        calculateMailerStats() {
            let lastRunDate = null;

            this.mailerStats.total = this.mailerCrons.length;
            this.mailerStats.active = this.mailerCrons.filter(c => c.is_scheduled).length;
            this.mailerStats.stopped = this.mailerCrons.filter(c => !c.is_scheduled).length;

            this.mailerCrons.forEach(c => {
                const d = this.parseTimestamp(c.last_run);
                if (d && (!lastRunDate || d > lastRunDate)) lastRunDate = d;
            });

            this.mailerStats.lastRunFormatted = lastRunDate ? this.formatTimeWithAmPm(lastRunDate) : 'Never';
        },

        fetchCronLogs() {
            this.loading.logs = true;
            this.hasErrorLogs = false;

            if (this.use_real_data) {
                this.adminAjax('rpt_get_cron_logs', {
                    page: this.logPagination.page,
                    per_page: this.logPagination.perPage,
                    search: this.logFilters.search,
                    status: this.logFilters.status || '',
                    hook: this.logFilters.hook || ''
                }).then(data => {
                    if (data.success && data.data) {
                        this.cronLogs = data.data.logs || [];
                        this.logPagination.total = data.data.total || 0;
                        this.recentErrors = data.data.recent_errors || [];
                        this.calculateLogStats();
                    } else {
                        this.cronLogs = [];
                        this.recentErrors = [];
                        this.logPagination.total = 0;
                    }
                }).catch(err => {
                    console.error('Fetch logs error:', err);
                    this.hasErrorLogs = true;
                }).finally(() => {
                    this.loading.logs = false;
                });
            } else {
                setTimeout(() => {
                    this.cronLogs = this.getDummyLogs();
                    this.recentErrors = this.cronLogs.filter(l => l.status === 'failed').slice(0, 5);
                    this.logPagination.total = this.cronLogs.length;
                    this.calculateLogStats();
                    this.loading.logs = false;
                }, 600);
            }
        },

        calculateLogStats() {
            this.logStats.total = this.cronLogs.length;
            this.logStats.success = this.cronLogs.filter(l => l.status === 'success').length;
            this.logStats.failed = this.cronLogs.filter(l => l.status === 'failed').length;
            
            if (this.cronLogs.length > 0) {
                const totalDuration = this.cronLogs.reduce((acc, l) => acc + parseFloat(l.duration || 0), 0);
                this.logStats.avgDuration = (totalDuration / this.cronLogs.length).toFixed(2);
            } else {
                this.logStats.avgDuration = '0.00';
            }
        },

        async runEvent(hook, id, context = 'events') {
            this.actionLoading['run_' + id] = true;
            try {
                if (this.use_real_data) {
                    const res = await this.adminAjax('rpt_run_cron_event', { hook: hook });
                    if (res.success) {
                        ElNotification.success('Cron event triggered successfully!');
                        if (context === 'events') this.fetchScheduledEvents();
                        if (context === 'mailer') this.fetchMailerCrons();
                    } else {
                        throw new Error(res.data?.message || 'Failed to trigger event');
                    }
                } else {
                    await new Promise(r => setTimeout(r, 800));
                    ElNotification.success('Cron event triggered (Dummy Mode).');
                }
            } catch (err) {
                ElNotification.error(err.message);
            } finally {
                this.actionLoading['run_' + id] = false;
            }
        },

        async deleteEvent(hook, id) {
            try {
                await ElMessageBox.confirm('Permanently unschedule this event? This cannot be undone.', 'Warning', { type: 'warning' });
                this.actionLoading['del_' + id] = true;
                
                if (this.use_real_data) {
                    const res = await this.adminAjax('rpt_delete_cron_event', { hook: hook, id: id });
                    if (res.success) {
                        ElNotification.success('Event deleted successfully.');
                        this.fetchScheduledEvents();
                    } else {
                        throw new Error(res.data?.message || 'Failed to delete event');
                    }
                } else {
                    await new Promise(r => setTimeout(r, 800));
                    this.scheduledEvents = this.scheduledEvents.filter(e => e.id !== id);
                    this.eventPagination.total = this.scheduledEvents.length;
                    this.calculateEventStats();
                    ElNotification.success('Event deleted (Dummy Mode).');
                }
            } catch (err) {
                if (err !== 'cancel') ElNotification.error(err.message || 'Action aborted');
            } finally {
                this.actionLoading['del_' + id] = false;
            }
        },

        async updateMailerCronSchedule(cron) {
            this.actionLoading['schedule_' + cron.id] = true;
            try {
                if (this.use_real_data) {
                    const res = await this.adminAjax('rpt_update_cron_schedule', { hook: cron.hook, schedule_key: cron.selected_schedule });
                    if (res.success) {
                        ElNotification.success('Schedule updated to ' + (cron.selected_schedule === 'unschedule' ? 'Stopped' : cron.selected_schedule));
                        this.fetchMailerCrons(); 
                    } else {
                        throw new Error(res.data?.message || 'Failed to update schedule');
                    }
                } else {
                    await new Promise(r => setTimeout(r, 800));
                    cron.is_scheduled = cron.selected_schedule !== 'unschedule';
                    this.calculateMailerStats();
                    ElNotification.success('Schedule updated (Dummy Mode).');
                }
            } catch (err) {
                ElNotification.error(err.message);
            } finally {
                this.actionLoading['schedule_' + cron.id] = false;
            }
        },

        async clearLogs() {
            try {
                await ElMessageBox.confirm('Permanently delete all cron logs? This cannot be undone.', 'Warning', { type: 'warning' });
                this.actionLoading.clear_logs = true;
                
                if (this.use_real_data) {
                    const res = await this.adminAjax('rpt_clear_cron_logs');
                    if (res.success) {
                        ElNotification.success('Logs cleared successfully.');
                        this.fetchCronLogs();
                    } else {
                        throw new Error(res.data?.message || 'Failed to clear logs');
                    }
                } else {
                    await new Promise(r => setTimeout(r, 800));
                    this.cronLogs = [];
                    this.recentErrors = [];
                    this.logPagination.total = 0;
                    this.calculateLogStats();
                    ElNotification.success('Logs cleared (Dummy Mode).');
                }
            } catch (err) {
                if (err !== 'cancel') ElNotification.error(err.message || 'Action aborted');
            } finally {
                this.actionLoading.clear_logs = false;
            }
        },

        viewLogDetails(row) {
            this.modals.logDetail.data = row;
            this.modals.logDetail.visible = true;
        },

        parseTimestamp(ts) {
            if (!ts) return null;
            if (ts instanceof Date) return ts;
            if (typeof ts === 'number') return new Date(ts);
            if (typeof ts === 'string') {
                const normalized = ts.includes('T') || ts.includes('Z') ? ts : ts.replace(' ', 'T');
                const date = new Date(normalized);
                if (!isNaN(date.getTime())) return date;
            }
            return new Date(ts);
        },

        humaniseTimestamp(ts) {
            const date = this.parseTimestamp(ts);
            if (!date || isNaN(date.getTime())) return 'Never';
            const now = new Date();
            const diff = date.getTime() - now.getTime();
            const absDiff = Math.abs(diff);
            const seconds = Math.floor(absDiff / 1000);
            const minutes = Math.floor(seconds / 60);
            const hours = Math.floor(minutes / 60);
            const days = Math.floor(hours / 24);
            const isFuture = diff > 0;
            const humanize = (value, unit) => {
                const label = value + ' ' + unit + (value !== 1 ? 's' : '');
                return isFuture ? 'in ' + label : label + ' ago';
            };
            if (seconds < 10) return isFuture ? 'in a few seconds' : 'Just now';
            if (seconds < 60) return humanize(seconds, 'second');
            if (minutes < 60) return humanize(minutes, 'minute');
            if (hours < 24) return humanize(hours, 'hour');
            if (days === 1) return isFuture ? 'Tomorrow' : 'Yesterday';
            if (days < 7) return humanize(days, 'day');
            return new Intl.DateTimeFormat(undefined, { dateStyle: 'medium' }).format(date);
        },

        formatToLocalDateTime(ts) {
            const date = this.parseTimestamp(ts);
            if (!date || isNaN(date.getTime())) return '—';
            return new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(date);
        },

        formatTimeWithAmPm(ts) {
            const date = this.parseTimestamp(ts);
            if (!date || isNaN(date.getTime())) return '—';
            return new Intl.DateTimeFormat(undefined, { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true }).format(date);
        },

        copyCode(code) {
            navigator.clipboard.writeText(code).then(() => {
                ElMessage.success('Copied to clipboard!');
            }).catch(() => {
                ElMessage.error('Failed to copy');
            });
        },

        openFlowModal() {
            this.modals.flowBuilder.visible = true;
        },

        handleResize() {
            // Placeholder for potential chart resizes if added later
        },

        getDummySettings() {
            return {
                config: {
                    enabled: true,
                    execution_method: 'wp',
                    default_interval: 'every_15_minutes'
                },
                status: {
                    is_working: true,
                    constants_disabled: false,
                    last_check: new Date(Date.now() - 5 * 60 * 1000).toISOString(),
                    next_run: new Date(Date.now() + 10 * 60 * 1000).toISOString(),
                    total_events: 14,
                    max_execution_time: 30,
                    memory_limit: '256M',
                    php_version: '8.1.2'
                }
            };
        },

        getDummyEvents() {
            return Array.from({length: 10}, (_, i) => ({
                id: i + 1,
                hook: ['ccspmailer_process_queue', 'ccspmailer_send_recurring', 'wp_version_check', 'wp_update_plugins', 'wp_scheduled_delete'][i % 5],
                args: [],
                group: ['Mailer', 'ActionScheduler', 'Core', 'ActionScheduler', 'Core'][i % 5],
                schedule: ['5min', 'hourly', 'twicedaily', 'daily', '5min'][i % 5],
                interval: [300, 3600, 43200, 86400, 300][i % 5],
                next_run: new Date(Date.now() + (i + 1) * 60000).toISOString(),
                last_run: new Date(Date.now() - (i + 1) * 60000).toISOString(),
                is_active: i !== 9
            }));
        },

        getDummyMailerCrons() {
            return [
                { id: 1, hook: 'ccspmailer_process_queue', name: 'Email Queue Processor', description: 'Processes and dispatches pending emails stored in the database queue.', icon: 'fas fa-mail-bulk', color: '#6366f1', selected_schedule: 'every_5_minutes', last_run: new Date(Date.now() - 300000).toISOString(), next_run: new Date(Date.now() + 300000).toISOString(), is_scheduled: true },
                { id: 2, hook: 'ccspmailer_cleanup_logs', name: 'Cleanup Old Logs', description: 'Deletes email delivery and error logs older than 30 days to save database space.', icon: 'fas fa-broom', color: '#f59e0b', selected_schedule: 'daily', last_run: new Date(Date.now() - 86400000).toISOString(), next_run: new Date(Date.now() + 86400000).toISOString(), is_scheduled: true },
                { id: 3, hook: 'ccspmailer_recurring_campaigns', name: 'Recurring Campaigns', description: 'Generates and queues up recurring sequence campaigns for subscribers.', icon: 'fas fa-sync-alt', color: '#22c55e', selected_schedule: 'hourly', last_run: new Date(Date.now() - 3600000).toISOString(), next_run: new Date(Date.now() + 3600000).toISOString(), is_scheduled: true },
                { id: 4, hook: 'ccspmailer_sequence_emails', name: 'Sequence Emails', description: 'Triggers the next step of drip email sequences based on user actions.', icon: 'fas fa-stream', color: '#06b6d4', selected_schedule: 'every_30_minutes', last_run: new Date(Date.now() - 900000).toISOString(), next_run: new Date(Date.now() + 900000).toISOString(), is_scheduled: true },
                { id: 5, hook: 'ccspmailer_bounce_handler', name: 'Bounce Handler', description: 'Processes email bounces and marks hard bounces as unsubscribed.', icon: 'fas fa-exclamation-circle', color: '#f43f5e', selected_schedule: 'unschedule', last_run: new Date(Date.now() - 1800000).toISOString(), next_run: null, is_scheduled: false },
                { id: 6, hook: 'ccspmailer_fcm_sender', name: 'FCM Push Sender', description: 'Sends out queued Firebase Cloud Messaging push notifications.', icon: 'fas fa-bell', color: '#a855f7', selected_schedule: 'every_2_minutes', last_run: new Date(Date.now() - 120000).toISOString(), next_run: new Date(Date.now() + 120000).toISOString(), is_scheduled: true },
                { id: 7, hook: 'ccspmailer_unsubscribe_processor', name: 'Unsubscribe Processor', description: 'Syncs external unsubscribe webhooks back into the local database.', icon: 'fas fa-user-times', color: '#ec4899', selected_schedule: 'hourly', last_run: new Date(Date.now() - 3600000).toISOString(), next_run: new Date(Date.now() + 3600000).toISOString(), is_scheduled: true },
                { id: 8, hook: 'ccspmailer_ab_split_processor', name: 'A/B Split Processor', description: 'Determines the winning variant of an A/B campaign and queues the remainder.', icon: 'fas fa-code-branch', color: '#94a3b8', selected_schedule: 'hourly', last_run: new Date(Date.now() - 3600000).toISOString(), next_run: new Date(Date.now() + 3600000).toISOString(), is_scheduled: true }
            ];
        },

        getDummyLogs() {
            return Array.from({length: 15}, (_, i) => ({
                id: 1048 - i,
                hook: ['ccspmailer_process_queue', 'ccspmailer_cleanup_logs', 'ccspmailer_recurring_campaigns', 'wp_version_check'][i % 4],
                group: ['Mailer', 'Mailer', 'Mailer', 'Core'][i % 4],
                event_type: i % 3 === 0 ? 'manual' : 'automatic',
                status: i % 4 === 0 ? 'failed' : 'success',
                duration: (Math.random() * 5).toFixed(2),
                memory_usage: (Math.random() * 50).toFixed(2) + 'MB',
                message: i % 4 === 0 ? 'Error: Maximum execution time of 30 seconds exceeded.' : 'Task executed successfully. Processed ' + Math.floor(Math.random() * 100) + ' records.',
                created_at: new Date(Date.now() - (i + 1) * 3600000).toISOString()
            }));
        }
    }
};

export default CronJobsManagement;