import { ElNotification } from 'element-plus';
import * as echarts from 'echarts';

const OverviewReport = {
    template: `
        <div class="cprtovr_wrapper" :data-theme="theme" v-loading="loading">
            <!-- TOP FILTER BAR -->
            <div class="cprtovr_filterbar">
                <div class="cprtovr_header_info">
                    <h1 class="cprtovr_title"><i class="fas fa-chart-pie"></i> Overview</h1>
                    <p class="cprtovr_desc">Cross-channel performance: Email, Push, Webhooks, Automations & CRM</p>
                </div>
                <div class="cprtovr_controls">
                    <el-date-picker
                        v-model="filters.dateRange"
                        type="daterange"
                        size="default"
                        range-separator="→"
                        start-placeholder="Start date"
                        end-placeholder="End date"
                        class="cprtovr_date_picker"
                        clearable
                        :shortcuts="dateShortcuts"
                        @change="onFilterChange"
                    ></el-date-picker>
                    <el-button size="default" @click="fetchData" :loading="loading">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </el-button>
                    <el-button size="default" type="success" plain @click="handleExport">
                        <i class="fas fa-file-export"></i> Export
                    </el-button>
                </div>
            </div>

            <!-- Empty & Error States -->
            <div v-if="!loading && isEmpty && !hasError" class="cprtovr_empty_state">
                <i class="fas fa-chart-pie"></i>
                <h3>No Overview Data Available</h3>
                <p>Try adjusting your date range or check back later.</p>
            </div>
            <div v-if="!loading && hasError" class="cprtovr_empty_state">
                <i class="fas fa-exclamation-triangle"></i>
                <h3>Error Fetching Data</h3>
                <p>There was a network error loading the overview report.</p>
                <el-button type="primary" @click="fetchData" style="margin-top: 16px;"><i class="fas fa-redo"></i> Retry</el-button>
            </div>

            <template v-if="!isEmpty && !hasError">
                <!-- KPI SECTION -->
                <div class="cprtovr_kpi_grid">
                    <div v-for="(kpi, index) in kpis" :key="index" class="cprtovr_kpi_card">
                        <div class="cprtovr_kpi_header">
                            <div class="cprtovr_kpi_icon" :style="{ background: kpi.bgColor, color: kpi.iconColor }">
                                <i :class="kpi.icon"></i>
                            </div>
                            <div class="cprtovr_kpi_trend" :class="kpi.trend > 0 ? 'up' : 'down'">
                                <i :class="kpi.trend > 0 ? 'fas fa-arrow-up' : 'fas fa-arrow-down'"></i>
                                {{ Math.abs(kpi.trend) }}%
                            </div>
                        </div>
                        <div class="cprtovr_kpi_label">{{ kpi.label }}</div>
                        <div class="cprtovr_kpi_value">{{ kpi.value }}</div>
                        <div class="cprtovr_kpi_prev">Prev: {{ kpi.prevValue }}</div>
                        <div class="cprtovr_sparkline" :ref="el => sparklineRefs[index] = el"></div>
                    </div>
                </div>

                <!-- CHARTS ROW 1: Multi-Channel Trends & Distribution -->
                <div class="cprtovr_3col_grid">
                    <el-card shadow="never" class="cprtovr_chart_card cprtovr_span_2">
                        <div class="cprtovr_card_header">
                            <div class="cprtovr_card_title"><i class="fas fa-chart-line"></i> Cross-Channel Engagement</div>
                        </div>
                        <div ref="trendChart" class="cprtovr_chart_large"></div>
                    </el-card>
                    <el-card shadow="never" class="cprtovr_chart_card">
                        <div class="cprtovr_card_header">
                            <div class="cprtovr_card_title"><i class="fas fa-share-alt"></i> Traffic by Channel</div>
                        </div>
                        <div ref="channelChart" class="cprtovr_chart_large"></div>
                    </el-card>
                </div>

                <!-- CHARTS ROW 2: Funnel & Top Campaigns -->
                <div class="cprtovr_3col_grid">
                    <el-card shadow="never" class="cprtovr_chart_card">
                        <div class="cprtovr_card_header">
                            <div class="cprtovr_card_title"><i class="fas fa-filter"></i> Conversion Funnel</div>
                        </div>
                        <div ref="funnelChart" class="cprtovr_chart_medium"></div>
                    </el-card>
                    
                    <el-card shadow="never" class="cprtovr_chart_card cprtovr_span_2">
                        <div class="cprtovr_card_header">
                            <div class="cprtovr_card_title"><i class="fas fa-trophy"></i> Top Performing Campaigns</div>
                        </div>
                        <el-table :data="campaignsData" stripe style="width: 100%">
                            <el-table-column prop="name" label="Campaign" min-width="180">
                                <template #default="{ row }">
                                    <div class="cprtovr_campaign_name">{{ row.name }}</div>
                                </template>
                            </el-table-column>
                            <el-table-column prop="channel" label="Channel" width="110" align="center">
                                <template #default="{ row }">
                                    <el-tag size="small" :type="getChannelTag(row.channel)" effect="plain">{{ row.channel }}</el-tag>
                                </template>
                            </el-table-column>
                            <el-table-column prop="sent" label="Sent" width="100" align="right">
                                <template #default="{ row }">{{ row.sent.toLocaleString() }}</template>
                            </el-table-column>
                            <el-table-column prop="open_rate" label="Engagement" width="120" align="center">
                                <template #default="{ row }">
                                    <div class="cprtovr_rate_cell" :class="row.open_rate > 25 ? 'good' : 'warn'">{{ row.open_rate }}%</div>
                                </template>
                            </el-table-column>
                            <el-table-column prop="revenue" label="Revenue" width="130" align="right">
                                <template #default="{ row }">
                                    <div style="font-weight: 600; color: var(--cprtovr-success);">{{ row.revenue.toLocaleString() }}</div>
                                </template>
                            </el-table-column>
                        </el-table>
                    </el-card>
                </div>

                <!-- CHARTS ROW 3: Webhooks & Automations -->
                <div class="cprtovr_2col_grid">
                    <el-card shadow="never" class="cprtovr_chart_card">
                        <div class="cprtovr_card_header">
                            <div class="cprtovr_card_title"><i class="fas fa-plug"></i> Webhook Performance</div>
                        </div>
                        <div ref="webhookChart" class="cprtovr_chart_medium"></div>
                    </el-card>
                    <el-card shadow="never" class="cprtovr_chart_card">
                        <div class="cprtovr_card_header">
                            <div class="cprtovr_card_title"><i class="fas fa-project-diagram"></i> Automation Workflows</div>
                        </div>
                        <el-table :data="automationsData" stripe style="width: 100%">
                            <el-table-column prop="name" label="Automation" min-width="160">
                                <template #default="{ row }">
                                    <div class="cprtovr_campaign_name">{{ row.name }}</div>
                                </template>
                            </el-table-column>
                            <el-table-column prop="triggered" label="Triggered" width="100" align="right">
                                <template #default="{ row }">{{ row.triggered.toLocaleString() }}</template>
                            </el-table-column>
                            <el-table-column prop="success_rate" label="Success Rate" width="120" align="center">
                                <template #default="{ row }">
                                    <div class="cprtovr_rate_cell" :class="row.success_rate > 95 ? 'good' : 'warn'">{{ row.success_rate }}%</div>
                                </template>
                            </el-table-column>
                            <el-table-column prop="status" label="Status" width="100" align="center">
                                <template #default="{ row }">
                                    <el-tag size="small" :type="row.status === 'Active' ? 'success' : 'info'" effect="light">{{ row.status }}</el-tag>
                                </template>
                            </el-table-column>
                        </el-table>
                    </el-card>
                </div>

                <!-- BOTTOM ROW: Activities & Insights -->
                <div class="cprtovr_2col_grid">
                    <el-card shadow="never" class="cprtovr_chart_card">
                        <div class="cprtovr_card_header">
                            <div class="cprtovr_card_title"><i class="fas fa-history"></i> Recent Activities</div>
                        </div>
                        <div class="cprtovr_timeline">
                            <div v-for="(act, i) in activitiesData" :key="i" class="cprtovr_timeline_item">
                                <div class="cprtovr_timeline_icon" :style="{ background: act.bgColor, color: act.iconColor }">
                                    <i :class="act.icon"></i>
                                </div>
                                <div class="cprtovr_timeline_content">
                                    <div class="cprtovr_timeline_text">{{ act.text }}</div>
                                    <div class="cprtovr_timeline_time">{{ act.time }}</div>
                                </div>
                            </div>
                        </div>
                    </el-card>

                    <el-card shadow="never" class="cprtovr_chart_card">
                        <div class="cprtovr_card_header">
                            <div class="cprtovr_card_title"><i class="fas fa-lightbulb"></i> Insights & Recommendations</div>
                        </div>
                        <div class="cprtovr_insights_list">
                            <div v-for="(ins, i) in insightsData" :key="i" class="cprtovr_insight_item">
                                <div class="cprtovr_insight_icon" :style="{ background: ins.bgColor, color: ins.iconColor }">
                                    <i :class="ins.icon"></i>
                                </div>
                                <div class="cprtovr_insight_content">
                                    <div class="cprtovr_insight_title">{{ ins.title }}</div>
                                    <div class="cprtovr_insight_desc">{{ ins.description }}</div>
                                    <el-button size="small" :type="ins.btnType" text class="cprtovr_insight_btn">
                                        {{ ins.action }} <i class="fas fa-arrow-right"></i>
                                    </el-button>
                                </div>
                            </div>
                        </div>
                    </el-card>
                </div>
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
                dateRange: []
            },

            dateShortcuts: [
                { text: 'Today', value: () => { const d = new Date(); d.setHours(0,0,0,0); return [d, d]; } },
                { text: 'Yesterday', value: () => { const d = new Date(); d.setHours(0,0,0,0); d.setDate(d.getDate()-1); return [d, d]; } },
                { text: 'Last 6 Days', value: () => { const e = new Date(); e.setHours(0,0,0,0); const s = new Date(e); s.setDate(s.getDate()-5); return [s, e]; } },
                { text: 'Last Week', value: () => { const e = new Date(); e.setHours(0,0,0,0); const s = new Date(e); s.setDate(s.getDate()-7); return [s, e]; } },
                { text: 'Last Month', value: () => { const e = new Date(); e.setHours(0,0,0,0); const s = new Date(e); s.setMonth(s.getMonth()-1); return [s, e]; } }
            ],

            kpis: [],
            trendData: {},
            channelData: [],
            funnelData: [],
            campaignsData: [],
            webhookData: {},
            automationsData: [],
            activitiesData: [],
            insightsData: [],

            trendChartInstance: null,
            channelChartInstance: null,
            funnelChartInstance: null,
            webhookChartInstance: null,
            abortController: null
        };
    },

    computed: {
        isDark() { return this.theme === 'dark'; }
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
                formData.append('admin_report_action', 'get_overview_analytics');
                formData.append('nonce', ccspmailer_admin.nonce);
                formData.append('filters', JSON.stringify(this.filters));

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
                        ElNotification.error('No overview data available.');
                    }
                })
                .catch(err => {
                    if (err.name !== 'AbortError') {
                        console.error('Fetch error:', err);
                        this.hasError = true;
                        ElNotification.error('Network error fetching overview report');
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
            this.kpis = data.kpis;
            this.trendData = data.trendData;
            this.channelData = data.channelData;
            this.funnelData = data.funnelData;
            this.campaignsData = data.campaignsData;
            this.webhookData = data.webhookData;
            this.automationsData = data.automationsData;
            this.activitiesData = data.activitiesData;
            this.insightsData = data.insightsData;

            this.$nextTick(() => {
                this.initCharts();
                this.initSparklines();
            });
        },

        initCharts() {
            this.disposeCharts();
            const baseAxisStyle = { axisLabel: { color: this.isDark ? '#a0a3b5' : '#64748b' }, axisLine: { lineStyle: { color: this.isDark ? '#2d3148' : '#e2e8f0' } } };
            const tooltipStyle = { backgroundColor: this.isDark ? 'rgba(26,29,46,0.95)' : 'rgba(255,255,255,0.96)', borderColor: this.isDark ? '#2d3148' : '#e2e8f0', textStyle: { color: this.isDark ? '#e4e6f0' : '#1e293b' } };

            // 1. Trend Chart
            if (this.$refs.trendChart) {
                this.trendChartInstance = echarts.init(this.$refs.trendChart);
                this.trendChartInstance.setOption({
                    tooltip: { trigger: 'axis', ...tooltipStyle },
                    legend: { data: ['Emails', 'Push', 'Webhooks'], bottom: 0, textStyle: { color: this.isDark ? '#a0a3b5' : '#64748b' } },
                    grid: { left: '3%', right: '4%', bottom: '12%', containLabel: true },
                    xAxis: { type: 'category', boundaryGap: false, data: this.trendData.labels, ...baseAxisStyle },
                    yAxis: { type: 'value', ...baseAxisStyle },
                    series: [
                        { name: 'Emails', type: 'line', smooth: true, data: this.trendData.emails, itemStyle: { color: '#3b82f6' }, areaStyle: { color: 'rgba(59, 130, 246, 0.1)' } },
                        { name: 'Push', type: 'line', smooth: true, data: this.trendData.push, itemStyle: { color: '#8b5cf6' }, areaStyle: { color: 'rgba(139, 92, 246, 0.1)' } },
                        { name: 'Webhooks', type: 'line', smooth: true, data: this.trendData.webhooks, itemStyle: { color: '#10b981' } }
                    ]
                });
            }

            // 2. Channel Chart
            if (this.$refs.channelChart) {
                this.channelChartInstance = echarts.init(this.$refs.channelChart);
                this.channelChartInstance.setOption({
                    tooltip: { trigger: 'item', ...tooltipStyle },
                    legend: { bottom: 0, textStyle: { color: this.isDark ? '#a0a3b5' : '#64748b' } },
                    series: [{
                        type: 'pie', radius: ['45%', '70%'], center: ['50%', '45%'],
                        itemStyle: { borderRadius: 8, borderColor: this.isDark ? '#1a1d2e' : '#fff', borderWidth: 2 },
                        label: { show: true, formatter: '{b}\n{d}%', color: this.isDark ? '#a0a3b5' : '#64748b' },
                        data: this.channelData
                    }]
                });
            }

            // 3. Funnel Chart
            if (this.$refs.funnelChart) {
                this.funnelChartInstance = echarts.init(this.$refs.funnelChart);
                this.funnelChartInstance.setOption({
                    tooltip: { trigger: 'item', ...tooltipStyle, formatter: '{b}: {c}' },
                    series: [{
                        type: 'funnel', left: '10%', top: 10, bottom: 10, width: '80%',
                        min: 0, max: 100, minSize: '20%', maxSize: '100%',
                        sort: 'descending', gap: 4,
                        label: { show: true, position: 'inside', formatter: '{b}\n{c}', color: '#fff', fontWeight: 600 },
                        itemStyle: { borderColor: this.isDark ? '#1a1d2e' : '#fff', borderWidth: 2 },
                        data: this.funnelData
                    }]
                });
            }

            // 4. Webhook Chart
            if (this.$refs.webhookChart) {
                this.webhookChartInstance = echarts.init(this.$refs.webhookChart);
                this.webhookChartInstance.setOption({
                    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' }, ...tooltipStyle },
                    legend: { data: ['Success', 'Failed'], bottom: 0, textStyle: { color: this.isDark ? '#a0a3b5' : '#64748b' } },
                    grid: { left: '3%', right: '4%', bottom: '12%', containLabel: true },
                    xAxis: { type: 'category', data: this.webhookData.labels, ...baseAxisStyle },
                    yAxis: { type: 'value', ...baseAxisStyle },
                    series: [
                        { name: 'Success', type: 'bar', stack: 'webhook', data: this.webhookData.success, itemStyle: { color: '#10b981', borderRadius: [0, 0, 4, 4] } },
                        { name: 'Failed', type: 'bar', stack: 'webhook', data: this.webhookData.failed, itemStyle: { color: '#ef4444' } }
                    ]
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
                        series: [{ 
                            type: 'line', 
                            showSymbol: false, 
                            data: kpi.sparkline, 
                            lineStyle: { width: 2, color: kpi.iconColor }, 
                            areaStyle: { 
                                color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                                    { offset: 0, color: kpi.iconColor + '40' },
                                    { offset: 1, color: kpi.iconColor + '05' }
                                ])
                            },
                            smooth: true
                        }]
                    });
                    this.sparklineInstances.push(chart);
                }
            });
        },

        disposeCharts() {
            if (this.trendChartInstance) this.trendChartInstance.dispose();
            if (this.channelChartInstance) this.channelChartInstance.dispose();
            if (this.funnelChartInstance) this.funnelChartInstance.dispose();
            if (this.webhookChartInstance) this.webhookChartInstance.dispose();
            this.sparklineInstances.forEach(s => s && s.dispose());
        },

        handleResize() {
            if (this.trendChartInstance) this.trendChartInstance.resize();
            if (this.channelChartInstance) this.channelChartInstance.resize();
            if (this.funnelChartInstance) this.funnelChartInstance.resize();
            if (this.webhookChartInstance) this.webhookChartInstance.resize();
            this.sparklineInstances.forEach(s => s && s.resize());
        },

        onFilterChange() {
            this.fetchData();
        },

        handleExport() {
            ElNotification({ title: 'Exporting', message: 'Generating overview PDF...', type: 'info' });
        },

        getChannelTag(channel) {
            const map = { 'Email': 'primary', 'Push': 'success', 'Webhook': 'warning', 'CRM': 'info' };
            return map[channel] || 'info';
        },

        getDummyData() {
            return {
                kpis: [
                    { label: 'Total Reach', value: '48,250', prevValue: '42,100', trend: 14.5, icon: 'fas fa-broadcast-tower', iconColor: '#3b82f6', bgColor: '#eff6ff', sparkline: [35000, 38000, 39000, 40500, 41000, 45000, 48250] },
                    { label: 'Email Open Rate', value: '24.8%', prevValue: '22.1%', trend: 12.2, icon: 'fas fa-envelope-open', iconColor: '#8b5cf6', bgColor: '#f3e8ff', sparkline: [20, 21, 21.5, 22, 22.1, 23.5, 24.8] },
                    { label: 'Push CTR', value: '8.4%', prevValue: '7.1%', trend: 18.3, icon: 'fas fa-mobile-alt', iconColor: '#10b981', bgColor: '#ecfdf5', sparkline: [6.0, 6.2, 6.5, 6.8, 7.1, 7.9, 8.4] },
                    { label: 'Webhooks Sent', value: '12,450', prevValue: '11,200', trend: 11.2, icon: 'fas fa-plug', iconColor: '#f59e0b', bgColor: '#fff7ed', sparkline: [9000, 9500, 10000, 10500, 11000, 12000, 12450] },
                    { label: 'CRM Revenue', value: '$84,320', prevValue: '$73,100', trend: 15.3, icon: 'fas fa-dollar-sign', iconColor: '#ef4444', bgColor: '#fef2f2', sparkline: [65000, 68000, 71000, 72500, 73100, 78000, 84320] }
                ],
                trendData: {
                    labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                    emails: [4200, 4500, 4800, 5200, 5100, 2400, 2100],
                    push: [1800, 1900, 2100, 2200, 2300, 1200, 1100],
                    webhooks: [1500, 1600, 1800, 1900, 1850, 900, 850]
                },
                channelData: [
                    { value: 45, name: 'Email', itemStyle: { color: '#3b82f6' } },
                    { value: 25, name: 'Push Notifications', itemStyle: { color: '#8b5cf6' } },
                    { value: 15, name: 'Webhooks', itemStyle: { color: '#10b981' } },
                    { value: 15, name: 'CRM (Direct)', itemStyle: { color: '#f59e0b' } }
                ],
                funnelData: [
                    { name: 'Total Reach', value: 48250, itemStyle: { color: '#3b82f6' } },
                    { name: 'Engaged', value: 18500, itemStyle: { color: '#8b5cf6' } },
                    { name: 'Clicked', value: 6400, itemStyle: { color: '#a78bfa' } },
                    { name: 'Signed Up', value: 2100, itemStyle: { color: '#10b981' } },
                    { name: 'Purchased', value: 480, itemStyle: { color: '#f59e0b' } }
                ],
                campaignsData: [
                    { name: 'Summer Kickoff Sale', channel: 'Email', sent: 14500, open_rate: 28.4, revenue: 18400 },
                    { name: 'App Update Alert', channel: 'Push', sent: 8200, open_rate: 32.1, revenue: 0 },
                    { name: 'Product Launch', channel: 'Email', sent: 5600, open_rate: 32.5, revenue: 12500 },
                    { name: 'Cart Abandonment', channel: 'Webhook', sent: 3200, open_rate: 45.9, revenue: 8500 },
                    { name: 'Weekly Newsletter', channel: 'Email', sent: 12000, open_rate: 21.2, revenue: 1200 }
                ],
                webhookData: {
                    labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                    success: [1450, 1550, 1750, 1850, 1800, 880, 830],
                    failed: [50, 50, 50, 50, 50, 20, 20]
                },
                automationsData: [
                    { name: 'Welcome Series', triggered: 1250, success_rate: 98.5, status: 'Active' },
                    { name: 'Lead Scoring', triggered: 840, success_rate: 99.1, status: 'Active' },
                    { name: 'Re-engagement', triggered: 320, success_rate: 94.2, status: 'Active' },
                    { name: 'Post-Purchase', triggered: 180, success_rate: 96.8, status: 'Paused' }
                ],
                activitiesData: [
                    { text: 'Webhook "Stripe Payment" failed to deliver', time: '2 mins ago', icon: 'fas fa-times-circle', bgColor: '#fef2f2', iconColor: '#ef4444' },
                    { text: 'Push campaign "App Update" sent to 8.2k devices', time: '1 hour ago', icon: 'fas fa-mobile-alt', bgColor: '#ecfdf5', iconColor: '#10b981' },
                    { text: 'Automation "Welcome Series" enrolled 45 new users', time: '3 hours ago', icon: 'fas fa-project-diagram', bgColor: '#eff6ff', iconColor: '#3b82f6' },
                    { text: 'Email campaign "Q3 Promo" delivered successfully', time: '5 hours ago', icon: 'fas fa-paper-plane', bgColor: '#f3e8ff', iconColor: '#8b5cf6' },
                    { text: 'New CRM deal created: $4,500', time: '1 day ago', icon: 'fas fa-handshake', bgColor: '#fff7ed', iconColor: '#f59e0b' }
                ],
                insightsData: [
                    { title: 'Push Notification Dominance', description: 'Push notifications are seeing a 32% CTR, significantly outperforming email. Consider shifting more critical alerts to push.', icon: 'fas fa-rocket', bgColor: '#ecfdf5', iconColor: '#10b981', btnType: 'success', action: 'View Push Stats' },
                    { title: 'Webhook Failures Detected', description: '5% of webhooks to the Stripe endpoint are failing with 500 errors. Immediate developer review is recommended.', icon: 'fas fa-exclamation-triangle', bgColor: '#fef2f2', iconColor: '#ef4444', btnType: 'danger', action: 'View Webhook Logs' },
                    { title: 'Automation Bottleneck', description: 'The "Re-engagement" automation has a lower success rate (94.2%) due to outdated email templates. Updating content is advised.', icon: 'fas fa-project-diagram', bgColor: '#fff7ed', iconColor: '#f59e0b', btnType: 'warning', action: 'Edit Automation' }
                ]
            };
        }
    }
};

export default OverviewReport;