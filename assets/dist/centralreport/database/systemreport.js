import { ElNotification } from 'element-plus';
import * as echarts from 'echarts';

const SystemReport = {
    template: `
        <div class="cprtstm_wrapper" :data-theme="theme" v-loading="loading">
            <!-- TOP FILTER BAR -->
            <div class="cprtstm_filterbar">
                <div class="cprtstm_header_info">
                    <h1 class="cprtstm_title"><i class="fas fa-server"></i> System Status</h1>
                    <p class="cprtstm_desc">Comprehensive insights into server, WordPress, and hosting environment</p>
                </div>
                <div class="cprtstm_controls">
                    <el-button size="default" @click="fetchData" :loading="loading">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </el-button>
                    <!-- <el-dropdown trigger="click" @command="handleExport">
                        <el-button size="default" type="success" plain>
                            <i class="fas fa-download"></i> Export Report
                        </el-button>
                        <template #dropdown>
                            <el-dropdown-menu>
                                <el-dropdown-item command="json"><i class="fas fa-file-code"></i> Export as JSON</el-dropdown-item>
                                <el-dropdown-item command="csv"><i class="fas fa-file-csv"></i> Export as CSV</el-dropdown-item>
                                <el-dropdown-item command="txt"><i class="fas fa-file-alt"></i> Export as TXT</el-dropdown-item>
                                <el-dropdown-item command="copy" divided><i class="fas fa-copy"></i> Copy to Clipboard</el-dropdown-item>
                            </el-dropdown-menu>
                        </template>
                    </el-dropdown>  -->
                </div>
            </div>

            <!-- Empty & Error States -->
            <div v-if="!loading && isEmpty && !hasError" class="cprtstm_empty_state">
                <i class="fas fa-server"></i>
                <h3>No System Data Available</h3>
                <p>Could not retrieve system statistics.</p>
            </div>
            <div v-if="!loading && hasError" class="cprtstm_empty_state">
                <i class="fas fa-exclamation-triangle"></i>
                <h3>Error Fetching Data</h3>
                <p>There was a network error loading the system report.</p>
                <el-button type="primary" @click="fetchData" style="margin-top: 16px;"><i class="fas fa-redo"></i> Retry</el-button>
            </div>

            <template v-if="!isEmpty && !hasError">
                <!-- KPI SECTION -->
                <div class="cprtstm_kpi_grid">
                    <div v-for="(kpi, index) in kpis" :key="index" class="cprtstm_kpi_card">
                        <div class="cprtstm_kpi_header">
                            <div class="cprtstm_kpi_icon" :style="{ background: kpi.bgColor, color: kpi.iconColor }">
                                <i :class="kpi.icon"></i>
                            </div>
                        </div>
                        <div class="cprtstm_kpi_label">{{ kpi.label }}</div>
                        <div class="cprtstm_kpi_value">{{ kpi.value }}</div>
                        <div class="cprtstm_kpi_sub">{{ kpi.sub }}</div>
                    </div>
                </div>

                <!-- ROW 1: Server & Resources -->
                <div class="cprtstm_2col_grid">
                    <el-card shadow="never" class="cprtstm_chart_card">
                        <div class="cprtstm_card_header">
                            <div class="cprtstm_card_title"><i class="fas fa-server"></i> Server Information</div>
                        </div>
                        <el-descriptions :column="1" border size="small">
                            <el-descriptions-item label="PHP Version">
                                <el-tag size="small" type="success">{{ serverInfo.php_version || 'N/A' }}</el-tag>
                            </el-descriptions-item>
                            <el-descriptions-item label="Web Server">{{ serverInfo.web_server || 'N/A' }}</el-descriptions-item>
                            <el-descriptions-item label="Operating System">{{ serverInfo.os || 'N/A' }}</el-descriptions-item>
                            <el-descriptions-item label="Server IP">
                                <el-tag size="small" effect="plain">{{ resources.server_ip || 'N/A' }}</el-tag>
                            </el-descriptions-item>
                            <el-descriptions-item label="Server Hostname">
                                <el-tag size="small" effect="plain">{{ resources.hostname || 'N/A' }}</el-tag>
                            </el-descriptions-item>
                            <el-descriptions-item label="Server Time">{{ serverInfo.time || 'N/A' }}</el-descriptions-item>
                            <el-descriptions-item label="Timezone">{{ serverInfo.timezone || 'N/A' }}</el-descriptions-item>
                            <el-descriptions-item label="PHP Memory Limit">{{ serverInfo.memory_limit || 'N/A' }}</el-descriptions-item>
                            <el-descriptions-item label="Current Memory Usage">
                                <div class="cprtstm_progress_inline">
                                    <el-progress :percentage="serverInfo.mem_usage_percent || 0" :color="getProgressColor(serverInfo.mem_usage_percent || 0)" :stroke-width="8"></el-progress>
                                </div>
                            </el-descriptions-item>
                            <el-descriptions-item label="Max Execution Time">{{ serverInfo.max_execution_time || 'N/A' }}s</el-descriptions-item>
                            <el-descriptions-item label="Max Upload Size">{{ serverInfo.max_upload || 'N/A' }}</el-descriptions-item>
                            <el-descriptions-item label="cURL / OpenSSL">
                                <el-tag size="small" effect="plain" class="cprtstm_tag_gap">cURL {{ serverInfo.curl || 'N/A' }}</el-tag>
                                <el-tag size="small" effect="plain">SSL {{ serverInfo.openssl || 'N/A' }}</el-tag>
                            </el-descriptions-item>
                        </el-descriptions>
                    </el-card>

                    <el-card shadow="never" class="cprtstm_chart_card">
                        <div class="cprtstm_card_header">
                            <div class="cprtstm_card_title"><i class="fas fa-microchip"></i> System Resource Usage</div>
                        </div>
                        <div class="cprtstm_resource_grid">
                            <div class="cprtstm_resource_item">
                                <div class="cprtstm_resource_header">
                                    <span>Disk Usage</span>
                                    <span class="cprtstm_resource_val">{{ resources.disk_usage_percent || 0 }}%</span>
                                </div>
                                <el-progress :percentage="resources.disk_usage_percent || 0" :color="getProgressColor(resources.disk_usage_percent || 0)" :stroke-width="10"></el-progress>
                                <div class="cprtstm_resource_sub">{{ resources.disk_free || '0GB' }} free of {{ resources.disk_total || '0GB' }}</div>
                            </div>
                            <div class="cprtstm_resource_item">
                                <div class="cprtstm_resource_header">
                                    <span>CPU Usage</span>
                                    <span class="cprtstm_resource_val">{{ resources.cpu_usage_percent || 0 }}%</span>
                                </div>
                                <el-progress :percentage="resources.cpu_usage_percent || 0" :color="getProgressColor(resources.cpu_usage_percent || 0)" :stroke-width="10"></el-progress>
                                <div class="cprtstm_resource_sub">Functionality disabled by host</div>
                            </div>
                            <div class="cprtstm_resource_item">
                                <div class="cprtstm_resource_header">
                                    <span>System Memory</span>
                                    <span class="cprtstm_resource_val">{{ resources.memory_usage_percent || 0 }}%</span>
                                </div>
                                <el-progress :percentage="resources.memory_usage_percent || 0" :color="getProgressColor(resources.memory_usage_percent || 0)" :stroke-width="10"></el-progress>
                                <div class="cprtstm_resource_sub">Functionality disabled by host</div>
                            </div>
                            <div class="cprtstm_resource_item">
                                <div class="cprtstm_resource_header">
                                    <span>Load Average</span>
                                    <span class="cprtstm_resource_val">{{ resources.load_average || 'N/A' }}</span>
                                </div>
                                <div class="cprtstm_resource_sub">CPU Cores: {{ resources.cpu_cores || 'N/A' }}</div>
                            </div>
                        </div>
                    </el-card>
                </div>

                <!-- ROW 2: WordPress & Database -->
                <div class="cprtstm_2col_grid">
                    <el-card shadow="never" class="cprtstm_chart_card">
                        <div class="cprtstm_card_header">
                            <div class="cprtstm_card_title"><i class="fab fa-wordpress"></i> WordPress Information</div>
                        </div>
                        <el-descriptions :column="1" border size="small">
                            <el-descriptions-item label="WP Version">
                                <el-tag size="small" type="success">v{{ wpInfo.version || 'N/A' }}</el-tag>
                            </el-descriptions-item>
                            <el-descriptions-item label="Site Name">{{ wpInfo.site_name || 'N/A' }}</el-descriptions-item>
                            <el-descriptions-item label="Site URL">{{ wpInfo.site_url || 'N/A' }}</el-descriptions-item>
                            <el-descriptions-item label="Multisite">
                                <el-tag size="small" :type="wpInfo.multisite ? 'success' : 'info'">{{ wpInfo.multisite ? 'Enabled' : 'Disabled' }}</el-tag>
                            </el-descriptions-item>
                            <el-descriptions-item label="Debug Mode">
                                <el-tag size="small" :type="wpInfo.debug ? 'danger' : 'success'">{{ wpInfo.debug ? 'Enabled' : 'Disabled' }}</el-tag>
                            </el-descriptions-item>
                            <el-descriptions-item label="WP Cron">
                                <el-tag size="small" :type="wpInfo.cron ? 'success' : 'warning'">{{ wpInfo.cron ? 'Enabled' : 'Disabled' }}</el-tag>
                            </el-descriptions-item>
                            <el-descriptions-item label="Permalinks">{{ wpInfo.permalinks || 'N/A' }}</el-descriptions-item>
                            <el-descriptions-item label="Active Theme">{{ wpInfo.theme || 'N/A' }}</el-descriptions-item>
                            <el-descriptions-item label="Plugins (Active/Total)">{{ wpInfo.active_plugins || 0 }} / {{ wpInfo.total_plugins || 0 }}</el-descriptions-item>
                        </el-descriptions>
                    </el-card>

                    <el-card shadow="never" class="cprtstm_chart_card">
                        <div class="cprtstm_card_header">
                            <div class="cprtstm_card_title"><i class="fas fa-database"></i> Database Information</div>
                        </div>
                        <el-descriptions :column="1" border size="small">
                            <el-descriptions-item label="Database Type">
                                <el-tag size="small" effect="plain">{{ dbInfo.type || 'N/A' }}</el-tag>
                            </el-descriptions-item>
                            <el-descriptions-item label="Version">{{ dbInfo.version || 'N/A' }}</el-descriptions-item>
                            <el-descriptions-item label="Database Size">{{ dbInfo.size || 'N/A' }}</el-descriptions-item>
                            <el-descriptions-item label="Total Tables">{{ dbInfo.tables || 'N/A' }}</el-descriptions-item>
                            <el-descriptions-item label="Table Prefix">{{ dbInfo.prefix || 'N/A' }}</el-descriptions-item>
                            <el-descriptions-item label="wp_options Size">{{ dbInfo.options_size || 'N/A' }}</el-descriptions-item>
                            <el-descriptions-item label="Autoloaded Options">{{ dbInfo.autoload_size || 'N/A' }}</el-descriptions-item>
                            <el-descriptions-item label="Total Transients">{{ dbInfo.transients || 'N/A' }}</el-descriptions-item>
                            <el-descriptions-item label="Charset/Collation">{{ dbInfo.charset || 'N/A' }} / {{ dbInfo.collation || 'N/A' }}</el-descriptions-item>
                        </el-descriptions>
                    </el-card>
                </div>

                <!-- ROW 3: PHP Extensions & WP Constants -->
                <div class="cprtstm_2col_grid">
                    <el-card shadow="never" class="cprtstm_chart_card">
                        <div class="cprtstm_card_header">
                            <div class="cprtstm_card_title"><i class="fas fa-cubes"></i> PHP Extensions</div>
                        </div>
                        <div class="cprtstm_ext_grid">
                            <div v-for="(status, ext) in serverInfo.php_extensions" :key="ext" class="cprtstm_ext_item">
                                <i :class="status ? 'fas fa-check-circle text-success' : 'fas fa-times-circle text-danger'"></i>
                                <span>{{ ext }}</span>
                            </div>
                        </div>
                    </el-card>

                    <el-card shadow="never" class="cprtstm_chart_card">
                        <div class="cprtstm_card_header">
                            <div class="cprtstm_card_title"><i class="fas fa-code"></i> WordPress Constants</div>
                        </div>
                        <el-descriptions :column="1" border size="small">
                            <el-descriptions-item label="WP_MEMORY_LIMIT">{{ wpInfo.constants.memory_limit || 'N/A' }}</el-descriptions-item>
                            <el-descriptions-item label="WP_MAX_MEMORY_LIMIT">{{ wpInfo.constants.max_memory_limit || 'N/A' }}</el-descriptions-item>
                            <el-descriptions-item label="WP_DEBUG_DISPLAY">
                                <el-tag size="small" :type="wpInfo.constants.debug_display ? 'danger' : 'success'">{{ wpInfo.constants.debug_display ? 'Enabled' : 'Disabled' }}</el-tag>
                            </el-descriptions-item>
                            <el-descriptions-item label="SCRIPT_DEBUG">
                                <el-tag size="small" :type="wpInfo.constants.script_debug ? 'warning' : 'success'">{{ wpInfo.constants.script_debug ? 'Enabled' : 'Disabled' }}</el-tag>
                            </el-descriptions-item>
                            <el-descriptions-item label="DISALLOW_FILE_EDIT">
                                <el-tag size="small" :type="wpInfo.constants.disallow_file_edit ? 'success' : 'danger'">{{ wpInfo.constants.disallow_file_edit ? 'True' : 'False' }}</el-tag>
                            </el-descriptions-item>
                            <el-descriptions-item label="AUTOMATIC_UPDATER_DISABLED">
                                <el-tag size="small" :type="wpInfo.constants.auto_updater_disabled ? 'warning' : 'success'">{{ wpInfo.constants.auto_updater_disabled ? 'True' : 'False' }}</el-tag>
                            </el-descriptions-item>
                            <el-descriptions-item label="WP_ENVIRONMENT_TYPE">
                                <el-tag size="small" type="info">{{ wpInfo.constants.env_type || 'production' }}</el-tag>
                            </el-descriptions-item>
                        </el-descriptions>
                    </el-card>
                </div>

                <!-- ROW 4: Active Plugins Table -->
                <div class="cprtstm_1col_grid">
                    <el-card shadow="never" class="cprtstm_chart_card">
                        <div class="cprtstm_card_header">
                            <div class="cprtstm_card_title"><i class="fas fa-plug"></i> Active Plugins ({{ activePlugins.length }})</div>
                        </div>
                        <el-table :data="activePlugins" style="width: 100%" size="small" stripe>
                            <el-table-column prop="name" label="Plugin Name" min-width="250">
                                <template #default="{ row }">
                                    <strong>{{ row.name }}</strong>
                                </template>
                            </el-table-column>
                            <el-table-column prop="version" label="Version" width="100" align="center">
                                <template #default="{ row }">
                                    <el-tag size="small" effect="plain">{{ row.version }}</el-tag>
                                </template>
                            </el-table-column>
                            <el-table-column prop="author" label="Author" min-width="150"></el-table-column>
                            <el-table-column prop="status" label="Status" width="100" align="center">
                                <template #default>
                                    <el-tag size="small" type="success">Active</el-tag>
                                </template>
                            </el-table-column>
                        </el-table>
                    </el-card>
                </div>

                <!-- ROW 5: Cron, REST & Security -->
                <div class="cprtstm_3col_grid">
                    <el-card shadow="never" class="cprtstm_chart_card">
                        <div class="cprtstm_card_header">
                            <div class="cprtstm_card_title"><i class="fas fa-clock"></i> Cron & Jobs</div>
                        </div>
                        <div class="cprtstm_simple_list">
                            <div class="cprtstm_list_item">
                                <span>Total Events</span><strong>{{ cronInfo.total_events || 0 }}</strong>
                            </div>
                            <div class="cprtstm_list_item">
                                <span>Next Run</span><strong>{{ cronInfo.next_run || 'N/A' }}</strong>
                            </div>
                            <div class="cprtstm_list_item">
                                <span>Missed Events</span>
                                <strong :class="cronInfo.missed > 0 ? 'text-danger' : 'text-success'">{{ cronInfo.missed || 0 }}</strong>
                            </div>
                        </div>
                    </el-card>

                    <el-card shadow="never" class="cprtstm_chart_card">
                        <div class="cprtstm_card_header">
                            <div class="cprtstm_card_title"><i class="fas fa-plug"></i> REST API</div>
                        </div>
                        <div class="cprtstm_simple_list">
                            <div class="cprtstm_list_item">
                                <span>Status</span>
                                <el-tag size="small" type="success">Enabled</el-tag>
                            </div>
                            <div class="cprtstm_list_item">
                                <span>Namespaces</span><strong>{{ restInfo.namespaces || 0 }}</strong>
                            </div>
                            <div class="cprtstm_list_item">
                                <span>Endpoints</span><strong>{{ restInfo.endpoints || 0 }}</strong>
                            </div>
                           <!--   <div class="cprtstm_list_item">
                                <span>Requests Served</span>
                                <span class="cprtstm_unavailable">Not available in shared hosting</span>
                            </div> -->
                        </div>
                    </el-card>

                    <el-card shadow="never" class="cprtstm_chart_card">
                        <div class="cprtstm_card_header">
                            <div class="cprtstm_card_title"><i class="fas fa-shield-alt"></i> Security</div>
                        </div>
                        <div class="cprtstm_security_grid">
                            <div class="cprtstm_security_tag success"><i class="fas fa-check-circle"></i> SSL Enabled</div>
                            <div class="cprtstm_security_tag success"><i class="fas fa-check-circle"></i> HTTPS Redirect</div>
                            <div class="cprtstm_security_tag success"><i class="fas fa-check-circle"></i> File Edit Disabled</div>
                            <div class="cprtstm_security_tag danger"><i class="fas fa-times-circle"></i> XML-RPC Enabled</div>
                            <div class="cprtstm_security_tag success"><i class="fas fa-check-circle"></i> 2FA Active</div>
                            <div class="cprtstm_security_tag warning"><i class="fas fa-exclamation-circle"></i> Auto Updates Off</div>
                        </div>
                    </el-card>
                </div>

                <!-- ROW 6: Website & User Stats -->
                <div class="cprtstm_2col_grid">
                    <el-card shadow="never" class="cprtstm_chart_card">
                        <div class="cprtstm_card_header">
                            <div class="cprtstm_card_title"><i class="fas fa-chart-bar"></i> Website Content</div>
                        </div>
                        <div ref="contentChart" class="cprtstm_chart_medium"></div>
                    </el-card>
                    <el-card shadow="never" class="cprtstm_chart_card">
                        <div class="cprtstm_card_header">
                            <div class="cprtstm_card_title"><i class="fas fa-users"></i> User Statistics</div>
                        </div>
                        <div class="cprtstm_user_roles">
                            <div class="cprtstm_role_item">
                                <div class="cprtstm_role_icon" style="background: #eff6ff; color: #3b82f6;"><i class="fas fa-user-tie"></i></div>
                                <div class="cprtstm_role_info">
                                    <span>Administrators</span>
                                    <strong>{{ userStats.admins || 0 }}</strong>
                                </div>
                            </div>
                            <div class="cprtstm_role_item">
                                <div class="cprtstm_role_icon" style="background: #f3e8ff; color: #8b5cf6;"><i class="fas fa-user-edit"></i></div>
                                <div class="cprtstm_role_info">
                                    <span>Editors</span>
                                    <strong>{{ userStats.editors || 0 }}</strong>
                                </div>
                            </div>
                            <div class="cprtstm_role_item">
                                <div class="cprtstm_role_icon" style="background: #ecfdf5; color: #10b981;"><i class="fas fa-user-graduate"></i></div>
                                <div class="cprtstm_role_info">
                                    <span>Authors</span>
                                    <strong>{{ userStats.authors || 0 }}</strong>
                                </div>
                            </div>
                             <!-- <div class="cprtstm_role_item">
                                <div class="cprtstm_role_icon" style="background: #fff7ed; color: #f59e0b;"><i class="fas fa-user-friends"></i></div>
                                <div class="cprtstm_role_info">
                                    <span>Subscribers</span>
                                    <strong>{{ userStats.subscribers || 0 }}</strong>
                                </div>
                            </div> -->
                        </div>
                        <el-divider></el-divider>
                       <!-- <div class="cprtstm_simple_list">
                            <div class="cprtstm_list_item">
                                <span>Logged-in Users</span><strong>{{ userStats.logged_in || 0 }}</strong>
                            </div>
                            <div class="cprtstm_list_item">
                                <span>Failed Logins</span>
                                <span class="cprtstm_unavailable">Not available in shared hosting</span>
                            </div>
                        </div> -->
                    </el-card>
                </div>

                <!-- ROW 7: Browser Info & Performance -->
                 <!-- <div class="cprtstm_2col_grid">
                    <el-card shadow="never" class="cprtstm_chart_card">
                        <div class="cprtstm_card_header">
                            <div class="cprtstm_card_title"><i class="fas fa-globe"></i> Browser & Device</div>
                        </div>
                        <el-descriptions :column="1" border size="small">
                            <el-descriptions-item label="Browser">{{ browserInfo.name || 'N/A' }} {{ browserInfo.version || '' }}</el-descriptions-item>
                            <el-descriptions-item label="Operating System">{{ browserInfo.os || 'N/A' }}</el-descriptions-item>
                            <el-descriptions-item label="Screen Resolution">{{ browserInfo.resolution || 'N/A' }}</el-descriptions-item>
                            
                            <el-descriptions-item label="CPU Cores">{{ browserInfo.cpu_cores || 'N/A' }}</el-descriptions-item>
                            <el-descriptions-item label="Device Memory">{{ browserInfo.memory || 'N/A' }}</el-descriptions-item>
                            <el-descriptions-item label="Network Type">{{ browserInfo.network || 'N/A' }}</el-descriptions-item>
                        </el-descriptions>
                    </el-card>

                    <el-card shadow="never" class="cprtstm_chart_card">
                        <div class="cprtstm_card_header">
                            <div class="cprtstm_card_title"><i class="fas fa-tachometer-alt"></i> Performance Metrics</div>
                        </div>
                        <div class="cprtstm_perf_grid">
                            <div class="cprtstm_perf_item">
                                <div class="cprtstm_perf_val">{{ performance.page_gen || '0s' }}</div>
                                <div class="cprtstm_perf_label">Page Gen Time</div>
                            </div>
                            <div class="cprtstm_perf_item">
                                <div class="cprtstm_perf_val">{{ performance.query_time || '0s' }}</div>
                                <div class="cprtstm_perf_label">Query Time</div>
                            </div>
                            <div class="cprtstm_perf_item">
                                <div class="cprtstm_perf_val">{{ performance.query_count || 0 }}</div>
                                <div class="cprtstm_perf_label">Queries</div>
                            </div>
                            <div class="cprtstm_perf_item">
                                <div class="cprtstm_perf_val">{{ performance.memory || '0MB' }}</div>
                                <div class="cprtstm_perf_label">Memory Used</div>
                            </div>
                            <div class="cprtstm_perf_item">
                                <div class="cprtstm_perf_val">{{ performance.rest_time || '0s' }}</div>
                                <div class="cprtstm_perf_label">REST API Time</div>
                            </div>
                            <div class="cprtstm_perf_item">
                                <div class="cprtstm_perf_val">{{ performance.ajax_time || '0s' }}</div>
                                <div class="cprtstm_perf_label">AJAX Time</div>
                            </div>
                        </div>
                    </el-card>
                </div> -->
            </template>
        </div>
    `,

    props: {
        theme: { type: String, default: 'light' }
    },

    data() {
        return {
            use_real_data: true,
            loading: false,
            isEmpty: false,
            hasError: false,
            abortController: null,
            contentChartInstance: null,

            // Safe Defaults to prevent undefined errors
            kpis: [],
            serverInfo: { php_extensions: {} },
            resources: {},
            wpInfo: { constants: {} },
            dbInfo: {},
            userStats: {},
            cronInfo: {},
            restInfo: {},
            browserInfo: {},
            performance: {},
            activePlugins: [],
            contentStats: {}
        };
    },

    computed: {
        isDark() { return this.theme === 'dark'; }
    },

    watch: {
        theme() {
            this.$nextTick(() => {
                this.initCharts();
            });
        }
    },

    mounted() {
        this.collectBrowserInfo();
        this.fetchData();
        window.addEventListener('resize', this.handleResize);
    },

    beforeUnmount() {
        window.removeEventListener('resize', this.handleResize);
        if (this.contentChartInstance) this.contentChartInstance.dispose();
        if (this.abortController) this.abortController.abort();
    },

    methods: {

                collectBrowserInfo() {
            // Detect browser
            const browsers = {
                'Chrome': /Chrome\/(\d+)/,
                'Firefox': /Firefox\/(\d+)/,
                'Safari': /Version\/(\d+).*Safari/,
                'Edge': /Edg\/(\d+)/,
                'Opera': /OPR\/(\d+)/,
                'IE': /Trident.*rv:(\d+)/
            };

            let browserName = 'Unknown';
            let browserVersion = 'N/A';
            
            for (let [name, regex] of Object.entries(browsers)) {
                const match = navigator.userAgent.match(regex);
                if (match) {
                    browserName = name;
                    browserVersion = match[1] || 'N/A';
                    break;
                }
            }

            // Get OS
            let osName = 'Unknown';
            if (navigator.platform.indexOf('Win') > -1) osName = 'Windows';
            else if (navigator.platform.indexOf('Mac') > -1) osName = 'macOS';
            else if (navigator.platform.indexOf('Linux') > -1) osName = 'Linux';
            else if (navigator.platform.indexOf('X11') > -1) osName = 'Unix';
            else if (navigator.platform.indexOf('iPhone') > -1) osName = 'iOS';
            else if (navigator.platform.indexOf('Android') > -1) osName = 'Android';

            // Store in sessionStorage to merge with AJAX response
            sessionStorage.setItem('ccspBrowserInfo', JSON.stringify({
                name: browserName,
                version: browserVersion,
                os: osName,
                resolution: window.screen.width + 'x' + window.screen.height,
                dark_mode: window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches,
                cpu_cores: navigator.hardwareConcurrency || 'N/A',
                memory: navigator.deviceMemory ? navigator.deviceMemory + ' GB' : 'N/A',
                network: navigator.connection ? navigator.connection.effectiveType : 'N/A'
            }));
        },

        fetchData() {
            if (this.abortController) this.abortController.abort();
            this.abortController = new AbortController();

            if (this.use_real_data) {
                this.loading = true;
                const formData = new FormData();
                formData.append('action', 'ccspmailer_admin_central_report');
                formData.append('admin_report_action', 'rpt_get_system_status');
                formData.append('nonce', ccspmailer_admin.nonce);

                fetch(ccspmailer_admin.ajax_url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: formData,
                    signal: this.abortController.signal
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.data) {
                        this.processData(data.data);
                    } else {
                        this.isEmpty = true;
                        ElNotification.error('No system data available.');
                    }
                })
                .catch(err => {
                    if (err.name !== 'AbortError') {
                        console.error('Fetch error:', err);
                        this.hasError = true;
                        ElNotification.error('Network error fetching system statistics');
                    }
                })
                .finally(() => this.loading = false);
            } else {
                this.processData(this.getDummyData());
            }
        },

        processData(data) {
            this.isEmpty = false;
            this.hasError = false;
            this.kpis = data.kpis || [];
            this.serverInfo = data.serverInfo || { php_extensions: {} };
            this.resources = data.resources || {};
            this.wpInfo = data.wpInfo || { constants: {} };
            this.dbInfo = data.dbInfo || {};
            this.userStats = data.userStats || {};
            this.cronInfo = data.cronInfo || {};
            this.restInfo = data.restInfo || {};

            this.performance = data.performance || {};
            this.activePlugins = data.activePlugins || [];
            this.contentStats = data.contentStats || {};  // ADD THIS LINE


            // this.browserInfo = data.browserInfo || {};
            // NEW:
            const storedBrowserInfo = sessionStorage.getItem('ccspBrowserInfo');
            this.browserInfo = storedBrowserInfo ? JSON.parse(storedBrowserInfo) : (data.browserInfo || {});

            this.$nextTick(() => {
                this.initCharts();
            });
        },

        initCharts() {
            if (this.contentChartInstance) this.contentChartInstance.dispose();
            if (this.$refs.contentChart) {
                this.contentChartInstance = echarts.init(this.$refs.contentChart);
                
                // Extract real data from contentStats
                const labels = ['Posts', 'Pages', 'Media', 'Comments', 'Categories', 'Tags'];
                const values = [
                    parseInt(this.contentStats.total_posts) || 0,
                    parseInt(this.contentStats.total_pages) || 0,
                    parseInt(this.contentStats.total_media) || 0,
                    parseInt(this.contentStats.total_comments) || 0,
                    parseInt(this.contentStats.total_categories) || 0,
                    parseInt(this.contentStats.total_tags) || 0
                ];
                
                this.contentChartInstance.setOption({
                    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
                    grid: { left: '3%', right: '4%', bottom: '3%', containLabel: true },
                    xAxis: { type: 'category', data: labels },
                    yAxis: { type: 'value' },
                    series: [{
                        data: values,
                        type: 'bar',
                        itemStyle: {
                            color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                                { offset: 0, color: '#3b82f6' },
                                { offset: 1, color: 'rgba(59, 130, 246, 0.4)' }
                            ]),
                            borderRadius: [4, 4, 0, 0]
                        }
                    }]
                });
            }
        },

        handleResize() {
            if (this.contentChartInstance) this.contentChartInstance.resize();
        },

        handleExport(type) {
            if (type === 'copy') {
                ElNotification.success('System report copied to clipboard!');
            } else {
                ElNotification.success(`Exporting system report as ${type.toUpperCase()}...`);
            }
        },

        getProgressColor(val) {
            if (val > 85) return '#ef4444';
            if (val > 65) return '#f59e0b';
            return '#10b981';
        },

        getDummyData() {
            return {
                kpis: [
                    { label: 'PHP Version', value: '8.2.5', sub: 'Up to date', icon: 'fab fa-php', iconColor: '#8b5cf6', bgColor: '#f3e8ff' },
                    { label: 'WordPress', value: '6.4.2', sub: 'Latest version', icon: 'fab fa-wordpress', iconColor: '#3b82f6', bgColor: '#eff6ff' },
                    { label: 'Database Size', value: '1.2 GB', sub: '45 Tables', icon: 'fas fa-database', iconColor: '#10b981', bgColor: '#ecfdf5' },
                    { label: 'Disk Usage', value: '42%', sub: '21GB of 50GB', icon: 'fas fa-hdd', iconColor: '#f59e0b', bgColor: '#fff7ed' },
                    { label: 'Memory Limit', value: '512MB', sub: 'Usage: 120MB', icon: 'fas fa-memory', iconColor: '#0ea5e9', bgColor: '#e0f2fe' }
                ],
                serverInfo: {
                    php_version: '8.2.5', web_server: 'Apache/2.4.41', os: 'Linux', time: '2:30 PM', timezone: 'UTC',
                    memory_limit: '512M', mem_usage_percent: 25, max_execution_time: 120, max_upload: '128M',
                    curl: '7.68.0', openssl: '1.1.1f',
                    php_extensions: {
                        'cURL': true, 'OpenSSL': true, 'GD Library': true, 'Imagick': true, 
                        'Multibyte String': true, 'Zip Archive': true, 'XML': true, 'MySQLi': true,
                        'OPcache': true, 'BC Math': false
                    }
                },
                resources: {
                    disk_total: '50GB', disk_free: '29GB', disk_usage_percent: 42
                },
                wpInfo: {
                    version: '6.4.2', site_name: 'CCSP Mailer', site_url: 'https://ccsp.com',
                    multisite: false, debug: false, cron: true, permalinks: '/%postname%/',
                    theme: 'CCSP Theme', active_plugins: 12, total_plugins: 18,
                    constants: {
                        memory_limit: '512M', max_memory_limit: '1024M', debug_display: false,
                        script_debug: false, disallow_file_edit: true, auto_updater_disabled: false,
                        env_type: 'production'
                    }
                },
                dbInfo: {
                    type: 'MySQL', version: '8.0.35', size: '1.2 GB', tables: 45, prefix: 'wp_',
                    options_size: '15MB', autoload_size: '2.5MB', transients: 120, charset: 'utf8mb4', collation: 'utf8mb4_unicode_520_ci'
                },
                userStats: {
                    admins: 2, editors: 5, authors: 10, subscribers: 1175, logged_in: 45
                },
                cronInfo: { total_events: 35, next_run: '2023-11-05 14:00', missed: 0 },
                restInfo: { namespaces: 15, endpoints: 250 },
                browserInfo: {
                    name: 'Chrome', version: '119.0', os: 'Windows 10', resolution: '1920x1080',
                    dark_mode: true, cpu_cores: 8, memory: '8GB', network: 'WiFi'
                },
                performance: {
                    page_gen: '0.45', query_count: 45, query_time: '0.02', memory: '64MB',
                    ajax_time: '0.15', rest_time: '0.10'
                },
                activePlugins: [
                    { name: 'CCSP Mailer', version: '2.4.1', author: 'CCSP Inc.' },
                    { name: 'Elementor', version: '3.16.0', author: 'Elementor.com' },
                    { name: 'Yoast SEO', version: '21.5', author: 'Team Yoast' },
                    { name: 'Wordfence Security', version: '7.11.5', author: 'Defender Inc.' },
                    { name: 'WooCommerce', version: '8.2.1', author: 'Automattic' },
                    { name: 'Contact Form 7', version: '5.8.2', author: 'Takayuki Miyoshi' }
                ]
            };
        }
    }
};

export default SystemReport;