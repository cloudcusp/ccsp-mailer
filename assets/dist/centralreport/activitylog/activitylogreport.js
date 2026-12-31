import { ElNotification } from 'element-plus';
import * as echarts from 'echarts';

// Recursive component to beautifully render nested metadata
const MetadataViewer = {
    name: 'MetadataViewer',
    props: {
        data: { type: [Object, Array], default: () => ({}) }
    },
    template: `
        <div class="cprtal_meta_viewer">
            <div v-for="(val, key) in data" :key="key" class="cprtal_meta_item">
                <span class="cprtal_meta_key">{{ key }}</span>
                <span class="cprtal_meta_colon">:</span>
                <div class="cprtal_meta_value_wrapper">
                    <metadata-viewer v-if="val !== null && typeof val === 'object'" :data="val" />
                    <span v-else class="cprtal_meta_val">{{ val }}</span>
                </div>
            </div>
        </div>
    `
};
// Register component recursively for itself
MetadataViewer.components = { MetadataViewer };

const ActivityLogReport = {
    components: {
        MetadataViewer
    },

    template: `
        <div class="cprtal_wrapper" :data-theme="theme" v-loading="loading">
            <!-- TOP FILTER BAR -->
            <div class="cprtal_filterbar">
                <div class="cprtal_header_info">
                    <h1 class="cprtal_title"><i class="fas fa-clipboard-list"></i> Activity Log</h1>
                    <p class="cprtal_desc">Monitoring system events, user actions, and security tracking</p>
                </div>
                <div class="cprtal_controls">
                    <el-date-picker
                        v-model="filters.dateRange"
                        type="daterange"
                        size="default"
                        range-separator="→"
                        start-placeholder="Start date"
                        end-placeholder="End date"
                        class="cprtal_date_picker"
                        clearable
                        :shortcuts="dateShortcuts"
                        @change="onFilterChange"
                    ></el-date-picker>
                    <el-select
                        v-model="filters.severity"
                        placeholder="All Severity"
                        clearable
                        size="default"
                        class="cprtal_filter_select"
                        @change="onFilterChange"
                    >
                        <el-option label="Successful" value="Successful" />
                        <el-option label="Warning" value="Warning" />
                        <el-option label="Error" value="Error" />
                        <el-option label="Critical" value="Critical" />
                    </el-select>
                    <el-input
                        v-model="filters.search"
                        placeholder="Search activity..."
                        prefix-icon="el-icon-search"
                        size="default"
                        clearable
                        class="cprtal_search_input"
                        @clear="onFilterChange"
                        @keyup.enter="onFilterChange"
                    ></el-input>
                    <el-button size="default" @click="fetchData" :loading="loading">
                        <i class="fas fa-sync-alt"></i> Refresh All
                    </el-button>
                    <!-- <el-button size="default" type="success" plain @click="handleExport">
                        <i class="fas fa-file-export"></i> Export
                    </el-button> -->
                </div>
            </div>

            <!-- Empty State -->
            <div v-if="!loading && isEmpty && !hasError" class="cprtal_empty_state">
                <i class="fas fa-clipboard-list"></i>
                <h3>No Activity Logs Available</h3>
                <p>Try adjusting your date range or filters.</p>
            </div>

            <!-- Error State -->
            <div v-if="!loading && hasError" class="cprtal_empty_state">
                <i class="fas fa-exclamation-triangle"></i>
                <h3>Error Fetching Data</h3>
                <p>There was a network error loading the activity logs.</p>
                <el-button type="primary" @click="fetchData" style="margin-top: 16px;"><i class="fas fa-redo"></i> Retry</el-button>
            </div>

            <template v-if="!isEmpty && !hasError">
                <!-- KPI SECTION -->
                <div class="cprtal_kpi_grid">
                    <div v-for="(kpi, index) in kpis" :key="index" class="cprtal_kpi_card">
                        <div class="cprtal_kpi_header">
                            <div class="cprtal_kpi_icon" :style="{ background: kpi.bgColor, color: kpi.iconColor }">
                                <i :class="kpi.icon"></i>
                            </div>
                            <div class="cprtal_kpi_trend" :class="kpi.trend > 0 ? 'up' : 'down'">
                                <i :class="kpi.trend > 0 ? 'fas fa-arrow-up' : 'fas fa-arrow-down'"></i>
                                {{ Math.abs(kpi.trend) }}%
                            </div>
                        </div>
                        <div class="cprtal_kpi_label">{{ kpi.label }}</div>
                        <div class="cprtal_kpi_value">{{ kpi.value }}</div>
                        <div class="cprtal_kpi_prev">Prev: {{ kpi.prevValue }}</div>
                        <div class="cprtal_sparkline" :ref="el => sparklineRefs[index] = el"></div>
                    </div>
                </div>

                <!-- CHARTS ROW -->
                <div class="cprtal_3col_grid">
                    <el-card shadow="never" class="cprtal_chart_card cprtal_span_2">
                        <div class="cprtal_card_header">
                            <div class="cprtal_card_title"><i class="fas fa-chart-area"></i> Activity Trends</div>
                        </div>
                        <div ref="trendChart" class="cprtal_chart_large"></div>
                    </el-card>
                    <el-card shadow="never" class="cprtal_chart_card">
                        <div class="cprtal_card_header">
                            <div class="cprtal_card_title"><i class="fas fa-chart-pie"></i> Severity Distribution</div>
                        </div>
                        <div ref="severityChart" class="cprtal_chart_large"></div>
                    </el-card>
                </div>

                <!-- TABLE SECTION -->
                <el-card shadow="never" class="cprtal_table_card">
                    <div class="cprtal_table_toolbar">
                        <div class="cprtal_card_title"><i class="fas fa-list-alt"></i> Activity Log Records</div>
                        <div class="cprtal_toolbar_filters">
                            <el-select v-model="tableFilters.actor" placeholder="Filter Actor" clearable size="default" class="cprtal_toolbar_select">
                                <el-option v-for="actor in uniqueActors" :key="actor" :label="actor" :value="actor" />
                            </el-select>
                            <el-select v-model="tableFilters.type" placeholder="Filter Type" clearable size="default" class="cprtal_toolbar_select">
                                <el-option v-for="type in uniqueTypes" :key="type" :label="type" :value="type" />
                            </el-select>
                            <el-select v-model="tableFilters.severity" placeholder="Filter Severity" clearable size="default" class="cprtal_toolbar_select">
                                <el-option v-for="sev in uniqueSeverities" :key="sev" :label="sev" :value="sev" />
                            </el-select>
                            <el-input v-model="tableFilters.search" placeholder="Search table..." prefix-icon="el-icon-search" clearable size="default" class="cprtal_toolbar_search" />
                            <el-button size="default" @click="fetchData" :loading="loading">
                                <i class="fas fa-sync-alt"></i> Refresh Table
                            </el-button>
                            <el-button size="default" type="plain" @click="clearTableFilters">
                                <i class="fas fa-times-circle"></i> Clear
                            </el-button>
                        </div>
                    </div>
                    
                        <el-table 
                            ref="activityTable"
                            :data="tableData"
                            style="width: 100%"
                            row-key="id"
                            stripe
                            @row-click="handleRowClick"
                        >
                        <el-table-column type="expand">
                            <template #default="{ row }">
                                <div class="cprtal_timeline_container">
                                    <div v-for="(event, i) in row.timeline" :key="i" class="cprtal_timeline_item">
                                        <div class="cprtal_timeline_dot" :class="'cprtal_dot_' + event.status"></div>
                                        <div class="cprtal_timeline_content">
                                            <div class="cprtal_timeline_text">{{ event.text }}</div>
                                            <div class="cprtal_timeline_time"> {{ event.time }} </div>
                                            <div v-if="event.details" class="cprtal_timeline_details">
                                                <div v-for="(val, key) in event.details" :key="key" class="cprtal_timeline_detail_item">
                                                    <span class="cprtal_detail_key">{{ key }}:</span>
                                                    <span class="cprtal_detail_val">{{ val }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </el-table-column>
                        
                        <el-table-column
                            prop="timestamp"
                            label="Time"
                            width="220"
                            sortable
                            :sort-method="sortTimestamp"
                        >
                            <template #default="{ row }">
                                <div class="cprtal_timestamp_cell">
                                    <div class="cprtal_timestamp_human">{{ humaniseTimestamp(row.timestamp) }}</div>
                                    <div class="cprtal_timestamp_full">{{ formatToLocalDateTime(row.timestamp) }}</div>
                                </div>
                            </template>
                        </el-table-column>
                        
                        <el-table-column prop="activity" label="Activity" min-width="260">
                            <template #default="{ row }">
                                <div class="cprtal_activity_text">{{ row.activity }}</div>
                            </template>
                        </el-table-column>
                        <el-table-column prop="actor" label="Actor" width="180">
                            <template #default="{ row }">
                                <div class="cprtal_actor_cell">
                                    <i class="fas fa-user-circle"></i> {{ row.actor }}
                                </div>
                            </template>
                        </el-table-column>
                       <el-table-column prop="type" label="Type" width="170" align="center">
                            <template #default="{ row }">
                                <el-tag
                                    size="small"
                                    effect="plain"
                                    class="ccspdash_wrap_tag"
                                >
                                    {{ row.type }}
                                </el-tag>
                            </template>
                        </el-table-column>
                        <el-table-column prop="severity" label="Severity" width="130" align="center">
                            <template #default="{ row }">
                               <el-tag
                                    size="small"
                                    :type="severityTagType(row.severity)"
                                    :effect="row.severity === 'Critical' ? 'dark' : 'light'"
                                >
                                    {{ row.severity }}
                                </el-tag>
                            </template>
                        </el-table-column>
                        <el-table-column label="Metadata" width="110" align="center">
                            <template #default="{ row }">
                                <el-popover
                                    placement="left"
                                    :width="450"
                                    trigger="hover"
                                >
                                    <template #reference>
                                        <el-button size="small" class="cprtal_meta_btn" circle @click.stop>
                                            <i class="fas fa-info-circle"></i>
                                        </el-button>
                                    </template>
                                    <div class="cprtal_popover_content">
                                        <h4 class="cprtal_popover_title">Activity Metadata</h4>
                                        <div class="cprtal_meta_pre_render">
                                            <metadata-viewer :data="row.metadata" />
                                        </div>
                                    </div>
                                </el-popover>
                            </template>
                        </el-table-column>
                    </el-table>

                        <div class="cprtal_pagination_wrap">
                            <el-pagination
                                v-model:current-page="tablePage"
                                v-model:page-size="tablePageSize"
                                :page-sizes="[10, 20, 50, 100, 500, 1000]"
                                :total="tableTotal"
                                layout="total, sizes, prev, pager, next, jumper"
                                background
                                @size-change="handleTableSizeChange"
                                @current-change="handleTablePageChange"
                            ></el-pagination>
                        </div>
                </el-card>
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
            sparklineRefs: [],
            sparklineInstances: [],
            
            filters: {
                dateRange: [],
                severity: '',
                search: ''
            },

            tableFilters: {
                actor: '',
                type: '',
                severity: '',
                search: ''
            },

            dateShortcuts: [
                { text: 'Today', value: () => { const d = new Date(); d.setHours(0,0,0,0); return [d, d]; } },
                { text: 'Yesterday', value: () => { const d = new Date(); d.setHours(0,0,0,0); d.setDate(d.getDate()-1); return [d, d]; } },
                { text: 'Last 6 Days', value: () => { const e = new Date(); e.setHours(0,0,0,0); const s = new Date(e); s.setDate(s.getDate()-5); return [s, e]; } },
                { text: 'Last Week', value: () => { const e = new Date(); e.setHours(0,0,0,0); const s = new Date(e); s.setDate(s.getDate()-7); return [s, e]; } },
                { text: 'Last Month', value: () => { const e = new Date(); e.setHours(0,0,0,0); const s = new Date(e); s.setMonth(s.getMonth()-1); return [s, e]; } }
            ],

            tableTotal: 0,
            tablePage: 1,
            tablePageSize: 10,

            kpis: [],
            trendData: {},
            severityData: [],
            tableData: [],

            trendChartInstance: null,
            severityChartInstance: null,
            abortController: null
        };
    },

    computed: {
        uniqueActors() {
            return [...new Set(this.tableData.map(r => r.actor))];
        },
        uniqueTypes() {
            return [...new Set(this.tableData.map(r => r.type))];
        },
        uniqueSeverities() {
            return [...new Set(this.tableData.map(r => r.severity))];
        },
        filteredTableData() {
            return this.tableData || [];
        },
        paginatedTableData() {
            return this.tableData || [];
        },
        isDark() {
            return this.theme === 'dark';
        }
    },

    watch: {
        theme() {
            this.$nextTick(() => {
                this.initCharts();
                this.initSparklines();
            });
        }
    },

    mounted() {
        this.fetchData();
        window.addEventListener('resize', this.handleResize);
    },

    beforeUnmount() {
        window.removeEventListener('resize', this.handleResize);
        this.disposeCharts();
        if (this.abortController) this.abortController.abort();
    },

    methods: {
        fetchData() {
            if (this.abortController) this.abortController.abort();
            this.abortController = new AbortController();

            if (this.use_real_data) {
                this.loading = true;
                const formData = new FormData();
                formData.append('action', 'ccspmailer_admin_central_report');
                formData.append('admin_report_action', 'rpt_get_activity_log_analytics');
                formData.append('nonce', ccspmailer_admin.nonce);
                formData.append('page', this.tablePage);
                formData.append('per_page', this.tablePageSize);

                const payload = {
                    ...this.filters,
                    tableFilters: this.tableFilters
                };

                formData.append('filters', JSON.stringify(payload));
                fetch(ccspmailer_admin.ajax_url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: formData,
                    signal: this.abortController.signal
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.data && data.data.kpis) {
                        this.processData(data.data);
                    } else {
                        this.isEmpty = true;
                        ElNotification.error('No activity log data available.');
                    }
                })
                .catch(err => {
                    if (err.name !== 'AbortError') {
                        console.error('Fetch error:', err);
                        this.hasError = true;
                        ElNotification.error('Network error fetching activity logs');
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
            this.trendData = data.trendData || { dates: [], success: [], warning: [], error: [] };
            this.severityData = data.severityData || [];
            this.tableData = data.tableData || [];
            this.tableTotal = Number(data.pagination?.total || this.tableData.length);

            this.$nextTick(() => {
                this.initCharts();
                this.initSparklines();
            });
        },

        handleTablePageChange(page) {
            this.tablePage = page;
            this.fetchData();
        },

        handleTableSizeChange(size) {
            this.tablePageSize = size;
            this.tablePage = 1;
            this.fetchData();
        },

        initCharts() {
            this.disposeCharts();
            const baseAxisStyle = { axisLabel: { color: this.isDark ? '#a0a3b5' : '#64748b' }, axisLine: { lineStyle: { color: this.isDark ? '#2d3148' : '#e2e8f0' } } };
            const tooltipStyle = { backgroundColor: this.isDark ? 'rgba(26,29,46,0.95)' : 'rgba(255,255,255,0.96)', borderColor: this.isDark ? '#2d3148' : '#e2e8f0', textStyle: { color: this.isDark ? '#e4e6f0' : '#1e293b' } };

            if (this.$refs.trendChart) {
                this.trendChartInstance = echarts.init(this.$refs.trendChart);
                this.trendChartInstance.setOption({
                    tooltip: { trigger: 'axis', ...tooltipStyle },
                    legend: { data: ['Successful', 'Warning', 'Error'], bottom: 0, textStyle: { color: this.isDark ? '#a0a3b5' : '#64748b' } },
                    grid: { left: '3%', right: '4%', bottom: '12%', containLabel: true },
                    xAxis: { type: 'category', boundaryGap: false, data: this.trendData.dates, ...baseAxisStyle },
                    yAxis: { type: 'value', ...baseAxisStyle },
                    series: [
                        { name: 'Successful', type: 'line', smooth: true, data: this.trendData.success, itemStyle: { color: '#10b981' }, areaStyle: { color: 'rgba(16, 185, 129, 0.1)' } },
                        { name: 'Warning', type: 'line', smooth: true, data: this.trendData.warning, itemStyle: { color: '#f59e0b' }, areaStyle: { color: 'rgba(245, 158, 11, 0.1)' } },
                        { name: 'Error', type: 'line', smooth: true, data: this.trendData.error, itemStyle: { color: '#ef4444' }, areaStyle: { color: 'rgba(239, 68, 68, 0.1)' } }
                    ]
                });
            }

            if (this.$refs.severityChart) {
                this.severityChartInstance = echarts.init(this.$refs.severityChart);
                this.severityChartInstance.setOption({
                    tooltip: { trigger: 'item', ...tooltipStyle },
                    legend: { bottom: 0, textStyle: { color: this.isDark ? '#a0a3b5' : '#64748b' } },
                    series: [{
                        type: 'pie', radius: ['45%', '70%'], avoidLabelOverlap: false,
                        itemStyle: { borderRadius: 8, borderColor: this.isDark ? '#1a1d2e' : '#fff', borderWidth: 2 },
                        label: { show: false, position: 'center' },
                        emphasis: { label: { show: true, fontSize: 16, fontWeight: 'bold' } },
                        data: this.severityData
                    }]
                });
            }
        },

        initSparklines() {
            this.sparklineInstances.forEach(s => s && s.dispose());
            this.sparklineInstances = [];
            this.kpis.forEach((kpi, index) => {
                const el = this.sparklineRefs[index];
                if (el) {
                    const chart = echarts.init(el);
                    chart.setOption({
                        grid: { left: 0, right: 0, top: 0, bottom: 0 },
                        xAxis: { type: 'category', show: false, boundaryGap: false, data: kpi.sparkline },
                        yAxis: { type: 'value', show: false },
                        series: [{ type: 'line', showSymbol: false, data: kpi.sparkline, lineStyle: { width: 2, color: kpi.iconColor }, areaStyle: { color: kpi.bgColor } }]
                    });
                    this.sparklineInstances.push(chart);
                }
            });
        },

        disposeCharts() {
            if (this.trendChartInstance) this.trendChartInstance.dispose();
            if (this.severityChartInstance) this.severityChartInstance.dispose();
            this.sparklineInstances.forEach(s => s && s.dispose());
        },

        handleResize() {
            if (this.trendChartInstance) this.trendChartInstance.resize();
            if (this.severityChartInstance) this.severityChartInstance.resize();
            this.sparklineInstances.forEach(s => s && s.resize());
        },

        onFilterChange() {
            this.tablePage = 1;
            this.fetchData();
        },

        handleExport() {
            ElNotification({ title: 'Exporting', message: 'Generating activity log CSV...', type: 'info' });
        },

        severityTagType(severity) {
            switch ((severity || '').trim().toLowerCase()) {
                case 'success':
                case 'successful':
                case 'succeeded':
                case 'completed':
                case 'complete':
                    return 'success';
                case 'info':
                case 'information':
                    return 'info';
                case 'warning':
                case 'warn':
                    return 'warning';
                case 'error':
                case 'failed':
                case 'failure':
                case 'fail':
                case 'critical':
                case 'fatal':
                    return 'danger';
                default:
                    return 'info';
            }
        },

        handleRowClick(row, column, event) {
            // Prevent expansion if clicking on the metadata info button
            if (event.target.closest('.cprtal_meta_btn')) return;
            this.$refs.activityTable.toggleRowExpansion(row);
        },

        // humasise date time for display robust one with 5 min ago , hr days, ago etc and formatted date
        parseTimestamp(ts) {
            if (!ts) return null;

            if (ts instanceof Date) return ts;
            if (typeof ts === 'number') return new Date(ts);

            if (typeof ts === 'string') {
                const value = ts.trim();

                // Handles values like: "2024-05-31 14:32:10"
                const normalized = value.includes('T') || value.includes('Z')
                    ? value
                    : value.replace(' ', 'T');

                const date = new Date(normalized);
                if (!isNaN(date.getTime())) return date;
            }

            return new Date(ts);
        },

        humaniseTimestamp(ts) {
            const date = this.parseTimestamp(ts);

            if (!date || isNaN(date.getTime())) {
                return 'Invalid date';
            }

            const now = new Date();
            const diff = date.getTime() - now.getTime();
            const absDiff = Math.abs(diff);

            const seconds = Math.floor(absDiff / 1000);
            const minutes = Math.floor(seconds / 60);
            const hours = Math.floor(minutes / 60);
            const days = Math.floor(hours / 24);
            const weeks = Math.floor(days / 7);
            const months = Math.floor(days / 30);
            const years = Math.floor(days / 365);

            const isFuture = diff > 0;

            const humanize = (value, unit) => {
                const label = `${value} ${unit}${value !== 1 ? 's' : ''}`;
                return isFuture ? `in ${label}` : `${label} ago`;
            };

            if (seconds < 10) return isFuture ? 'in a few seconds' : 'Just now';
            if (seconds < 60) return humanize(seconds, 'second');
            if (minutes < 60) return humanize(minutes, 'minute');
            if (hours < 24) return humanize(hours, 'hour');
            if (days === 1) return isFuture ? 'Tomorrow' : 'Yesterday';
            if (days < 7) return humanize(days, 'day');
            if (weeks < 5) return humanize(weeks, 'week');
            if (months < 12) return humanize(months, 'month');
            if (years < 2) return isFuture ? 'Next year' : 'Last year';

            return new Intl.DateTimeFormat(undefined, {
                dateStyle: 'medium',
                timeStyle: 'short'
            }).format(date);
        },

        formatToLocalDateTime(ts) {
            const date = this.parseTimestamp(ts);

            if (!date || isNaN(date.getTime())) {
                return 'Invalid date';
            }

            return new Intl.DateTimeFormat(undefined, {
                dateStyle: 'medium',
                timeStyle: 'medium'
            }).format(date);
        },

        sortTimestamp(a, b) {
            const aTime = this.parseTimestamp(a.timestamp);
            const bTime = this.parseTimestamp(b.timestamp);

            if (!aTime || !bTime) return 0;
            return aTime.getTime() - bTime.getTime();
        },


        getDummyData() {
            return {
                kpis: [
                    { label: 'Total Activities', value: '24,583', prevValue: '22,100', trend: 11.2, icon: 'fas fa-bolt', iconColor: '#3b82f6', bgColor: '#eff6ff', sparkline: [18200, 19500, 20100, 21800, 22000, 23100, 24583] },
                    { label: 'Successful', value: '18,324', prevValue: '16,950', trend: 8.1, icon: 'fas fa-check-circle', iconColor: '#10b981', bgColor: '#ecfdf5', sparkline: [14000, 14500, 15000, 16200, 16500, 17400, 18324] },
                    { label: 'Warnings', value: '2,145', prevValue: '1,890', trend: 13.5, icon: 'fas fa-exclamation-circle', iconColor: '#f59e0b', bgColor: '#fff7ed', sparkline: [1500, 1600, 1700, 1800, 1890, 1950, 2145] },
                    { label: 'Errors', value: '1,823', prevValue: '1,940', trend: -6.0, icon: 'fas fa-times-circle', iconColor: '#ef4444', bgColor: '#fef2f2', sparkline: [2100, 2050, 1980, 1960, 1940, 1880, 1823] },
                    { label: 'Critical', value: '291', prevValue: '320', trend: -9.1, icon: 'fas fa-radiation', iconColor: '#dc2626', bgColor: '#fef2f2', sparkline: [350, 340, 320, 310, 320, 305, 291] }
                ],
                trendData: {
                    dates: ['May 1', 'May 5', 'May 10', 'May 15', 'May 20', 'May 25', 'May 31'],
                    success: [620, 750, 680, 810, 790, 850, 890],
                    warning: [80, 110, 95, 120, 115, 130, 140],
                    error: [90, 85, 100, 75, 95, 80, 70]
                },
                severityData: [
                    { value: 18324, name: 'Successful', itemStyle: { color: '#10b981' } },
                    { value: 2145, name: 'Warning', itemStyle: { color: '#f59e0b' } },
                    { value: 1823, name: 'Error', itemStyle: { color: '#ef4444' } },
                    { value: 291, name: 'Critical', itemStyle: { color: '#dc2626' } }
                ],
                tableData: [
                    { 
                        id: 1, timestamp: '2024-05-31 14:32:10', activity: 'User Login via 2FA', actor: 'admin@ccsp.com', type: 'Authentication', severity: 'Successful',
                        metadata: { ip: '192.168.1.10', user_agent: 'Chrome/124.0', location: { city: 'New York', country: 'US', coordinates: { lat: 40.7128, lng: -74.0060 } }, mfa_method: 'Authenticator App' },
                        timeline: [
                            { time: '14:32:10', text: 'Authentication attempt started', status: 'Successful', details: { ip: '192.168.1.10', user_agent: 'Chrome/124.0', session_id: 'sess_88492' } },
                            { time: '14:32:11', text: '2FA Code verified', status: 'Successful', details: { method: 'Authenticator App', code_hash: 'a8f9c2...' } },
                            { time: '14:32:12', text: 'Session token generated', status: 'Successful', details: { token_type: 'JWT', expires_in: '3600s' } }
                        ]
                    },
                    { 
                        id: 2, timestamp: '2024-05-31 14:28:05', activity: 'Subscriber Import Failed', actor: 'system', type: 'Data Operation', severity: 'Error',
                        metadata: { file: 'subscribers_may.csv', records_processed: 1240, error_line: 892, error_msg: 'Invalid email format on line 892', batch_info: { batch_id: 'IMP-992', triggered_by: 'cron_job' } },
                        timeline: [
                            { time: '14:28:05', text: 'Upload initiated', status: 'Successful', details: { file_size: '4.2MB', temp_path: '/tmp/up_992' } },
                            { time: '14:28:08', text: 'Validation started', status: 'Successful', details: { validator: 'StrictEmailValidator' } },
                            { time: '14:28:12', text: 'Validation failed at line 892', status: 'Error', details: { invalid_email: 'john@doe@com', line: 892 } },
                            { time: '14:28:12', text: 'Import rolled back', status: 'Warning', details: { rollback_duration: '120ms' } }
                        ]
                    },
                    { 
                        id: 3, timestamp: '2024-05-31 14:15:44', activity: 'API Rate Limit Reached', actor: 'api_user_23', type: 'API', severity: 'Warning',
                        metadata: { endpoint: '/api/v1/subscribers', limit: '1000/min', attempted: 1042, ip: '203.0.113.42' },
                        timeline: [
                            { time: '14:15:40', text: 'Rate limit 80% reached', status: 'Warning', details: { requests: 800, window: '60s' } },
                            { time: '14:15:44', text: 'Rate limit 100% reached', status: 'Error', details: { requests: 1042, blocked: true } },
                            { time: '14:15:44', text: 'Subsequent requests blocked', status: 'Error', details: { retry_after: '15s' } }
                        ]
                    },
                    { 
                        id: 4, timestamp: '2024-05-31 13:58:12', activity: 'Plugin Setting Updated', actor: 'admin@ccsp.com', type: 'System', severity: 'Successful',
                        metadata: { setting: 'email_delivery_method', old_value: 'PHP Mail', new_value: 'SMTP' },
                        timeline: [
                            { time: '13:58:12', text: 'Settings update requested', status: 'Successful', details: { user_id: 1, role: 'Administrator' } },
                            { time: '13:58:13', text: 'Configuration saved to database', status: 'Successful', details: { db_table: 'wp_options', option_name: 'ccspmailer_settings' } }
                        ]
                    },
                    { 
                        id: 5, timestamp: '2024-05-31 13:45:01', activity: 'Database Connection Lost', actor: 'system', type: 'System', severity: 'Critical',
                        metadata: { host: 'db-primary.internal', error: 'Too many connections', fallback: 'Initiated read-replica' },
                        timeline: [
                            { time: '13:45:01', text: 'Primary DB unresponsive', status: 'Critical', details: { active_connections: 250, max_connections: 250 } },
                            { time: '13:45:03', text: 'Health check failed', status: 'Error', details: { timeout: '5000ms' } },
                            { time: '13:45:06', text: 'Falling back to read-replica', status: 'Warning', details: { replica_host: 'db-replica.internal' } },
                            { time: '13:45:15', text: 'Connection restored', status: 'Successful', details: { restarted_by: 'auto-healer' } }
                        ]
                    },
                    { 
                        id: 6, timestamp: '2024-05-31 13:30:22', activity: 'Campaign Scheduled', actor: 'marketing@ccsp.com', type: 'Campaign', severity: 'Successful',
                        metadata: { campaign_id: 'CMP-452', schedule: '2024-06-01 09:00 AM', recipients: 5840 },
                        timeline: [
                            { time: '13:30:22', text: 'Schedule request received', status: 'Successful', details: { campaign_name: 'June Newsletter' } },
                            { time: '13:30:23', text: 'Cron job registered', status: 'Successful', details: { cron_id: 'cron_88421', execution_time: '2024-06-01 09:00:00' } }
                        ]
                    }
                ]
            };
        }
    }
};

export default ActivityLogReport;