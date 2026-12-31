import { ElNotification } from 'element-plus';
import * as echarts from 'echarts';

const DatabaseReport = {
    template: `
        <div class="cprtdb_wrapper" :data-theme="theme" v-loading="loading">
            <!-- TOP FILTER BAR -->
            <div class="cprtdb_filterbar">
                <div class="cprtdb_header_info">
                    <h1 class="cprtdb_title"><i class="fas fa-database"></i> Database Statistics</h1>
                    <p class="cprtdb_desc">Comprehensive insights into database size, records, and table performance</p>
                </div>
                <div class="cprtdb_controls">
                    <el-button size="default" @click="fetchData" :loading="loading">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </el-button>
                    <!--<el-button size="default" type="success" plain @click="handleExport">
                        <i class="fas fa-file-export"></i> Export
                    </el-button> -->
                </div>
            </div>

            <!-- Empty State -->
            <div v-if="!loading && isEmpty && !hasError" class="cprtdb_empty_state">
                <i class="fas fa-database"></i>
                <h3>No Database Data Available</h3>
                <p>Could not retrieve database statistics. Please check your connection.</p>
            </div>

            <!-- Error State -->
            <div v-if="!loading && hasError" class="cprtdb_empty_state">
                <i class="fas fa-exclamation-triangle"></i>
                <h3>Error Fetching Data</h3>
                <p>There was a network error loading the database report.</p>
                <el-button type="primary" @click="fetchData" style="margin-top: 16px;"><i class="fas fa-redo"></i> Retry</el-button>
            </div>

            <template v-if="!isEmpty && !hasError">
                <!-- KPI SECTION -->
                <div class="cprtdb_kpi_grid">
                    <div v-for="(kpi, index) in kpis" :key="index" class="cprtdb_kpi_card">
                        <div class="cprtdb_kpi_header">
                            <div class="cprtdb_kpi_icon" :style="{ background: kpi.bgColor, color: kpi.iconColor }">
                                <i :class="kpi.icon"></i>
                            </div>
                            <div class="cprtdb_kpi_trend" :class="kpi.trend > 0 ? 'up' : 'down'">
                                <i :class="kpi.trend > 0 ? 'fas fa-arrow-up' : 'fas fa-arrow-down'"></i>
                                {{ Math.abs(kpi.trend) }}%
                            </div>
                        </div>
                        <div class="cprtdb_kpi_label">{{ kpi.label }}</div>
                        <div class="cprtdb_kpi_value">{{ kpi.value }}</div>
                        <div class="cprtdb_kpi_prev">Prev: {{ kpi.prevValue }}</div>
                        <div class="cprtdb_sparkline" :ref="el => sparklineRefs[index] = el"></div>
                    </div>
                </div>

                <!-- TABLE AND TOP LISTS (2 COLUMNS) -->
                <div class="cprtdb_2col_grid">
                    <!-- Database Tables List -->
                    <el-card shadow="never" class="cprtdb_chart_card cprtdb_table_card">
                        <div class="cprtdb_table_header">
                            <div class="cprtdb_card_title"><i class="fas fa-table"></i> Database Tables</div>
                            <div class="cprtdb_table_actions">
                                <el-input
                                    v-model="tableSearch"
                                    placeholder="Search tables..."
                                    prefix-icon="el-icon-search"
                                    size="small"
                                    clearable
                                    class="cprtdb_search_input"
                                ></el-input>
                                <el-popover placement="bottom" :width="280" trigger="click">
                                    <template #reference>
                                        <el-button size="small" class="cprtdb_icon_btn">
                                            <i class="fas fa-sliders-h"></i> Health Rules
                                        </el-button>
                                    </template>
                                    <div class="cprtdb_popover_content">
                                        <h4 class="cprtdb_popover_title">Configure Health Thresholds (MB)</h4>
                                        <div class="cprtdb_threshold_row">
                                            <span class="cprtdb_threshold_label">Warning ( > )</span>
                                            <el-input-number v-model="healthThresholds.warning" size="small" :min="0" :step="10"></el-input-number>
                                        </div>
                                        <div class="cprtdb_threshold_row">
                                            <span class="cprtdb_threshold_label">Unhealthy ( > )</span>
                                            <el-input-number v-model="healthThresholds.unhealthy" size="small" :min="healthThresholds.warning" :step="10"></el-input-number>
                                        </div>
                                        <p class="cprtdb_threshold_info">
                                            <i class="fas fa-info-circle"></i> 
                                            Tables < {{ healthThresholds.warning }}MB are Healthy. Between {{ healthThresholds.warning }}MB and {{ healthThresholds.unhealthy }}MB are Warning.
                                        </p>
                                    </div>
                                </el-popover>
                            </div>
                        </div>
                        
                        <el-table :data="paginatedTableData" stripe style="width: 100%" @sort-change="onSortChange" @row-click="openTableDrawer">
                            <el-table-column prop="name" label="Table Name" min-width="160" sortable="custom">
                                <template #default="{ row }">
                                    <div class="cprtdb_tablename">
                                        <i class="fas fa-table" style="color: var(--cprtdb-primary); margin-right: 8px;"></i>
                                        {{ row.name }}
                                    </div>
                                </template>
                            </el-table-column>
                            <el-table-column prop="records" label="Records" width="110" align="right" sortable="custom">
                                <template #default="{ row }">
                                    {{ row.records.toLocaleString() }}
                                </template>
                            </el-table-column>
                            <el-table-column prop="size_raw" label="Total Size" width="120" align="right" sortable="custom">
                                <template #default="{ row }">
                                    <strong>{{ row.size }}</strong>
                                </template>
                            </el-table-column>
                            <el-table-column prop="data_size_raw" label="Data" width="90" align="right" sortable="custom">
                                <template #default="{ row }">
                                    {{ row.data_size }}
                                </template>
                            </el-table-column>
                            <el-table-column prop="index_size_raw" label="Index" width="90" align="right" sortable="custom">
                                <template #default="{ row }">
                                    {{ row.index_size }}
                                </template>
                            </el-table-column>
                            <el-table-column prop="overhead_raw" label="Overhead" width="120" align="right" sortable="custom">
                                <template #default="{ row }">
                                    <span :style="{ color: row.overhead_raw > 10 ? 'var(--cprtdb-warning)' : 'inherit' }">{{ row.overhead }}</span>
                                </template>
                            </el-table-column>
                            <el-table-column label="Health" width="120" align="center" sortable="custom" prop="size_raw">
                                <template #default="{ row }">
                                    <el-tag 
                                        size="small" 
                                        :type="getHealthStatus(row.size_raw).type" 
                                        :effect="getHealthStatus(row.size_raw).effect"
                                        round
                                    >
                                        <i :class="getHealthStatus(row.size_raw).icon" style="margin-right: 4px;"></i>
                                        {{ getHealthStatus(row.size_raw).text }}
                                    </el-tag>
                                </template>
                            </el-table-column>
                            <el-table-column prop="engine" label="Engine" width="100" align="center">
                                <template #default="{ row }">
                                    <el-tag size="small" effect="plain">{{ row.engine }}</el-tag>
                                </template>
                            </el-table-column>
                            <el-table-column prop="collation" label="Collation" width="180" align="center">
                                <template #default="{ row }">
                                    <el-tag size="small" effect="plain">{{ row.collation }}</el-tag>
                                </template>
                            </el-table-column>
                        </el-table>
                        <div class="cprtdb_pagination_wrap">
                            <el-pagination
                                v-model:current-page="tablePage"
                                v-model:page-size="tablePageSize"
                                :page-sizes="[10, 20, 50, 100]"
                                :total="filteredTableData.length"
                                layout="total, sizes, prev, pager, next"
                                background
                                small
                            ></el-pagination>
                        </div>
                    </el-card>

                    <!-- Top 5 Lists & Storage Chart -->
                    <div class="cprtdb_top_lists_col">
                        <el-card shadow="never" class="cprtdb_chart_card">
                            <div class="cprtdb_card_header">
                                <div class="cprtdb_card_title"><i class="fas fa-chart-pie"></i> Storage Breakdown</div>
                            </div>
                            <div ref="storageChart" class="cprtdb_chart_medium"></div>
                        </el-card>

                        <el-card shadow="never" class="cprtdb_chart_card" style="margin-top: 18px;">
                            <div class="cprtdb_card_header">
                                <div class="cprtdb_card_title"><i class="fas fa-trophy"></i> Top 5 Largest Tables</div>
                            </div>
                            <div class="cprtdb_geo_list">
                                <div v-for="(item, i) in topLargest" :key="'large-'+i" class="cprtdb_geo_item">
                                    <div class="cprtdb_geo_info">
                                        <span class="cprtdb_geo_name">{{ item.name }}</span>
                                        <span class="cprtdb_geo_count">{{ item.size }}</span>
                                    </div>
                                    <el-progress :percentage="item.percentage" :color="item.color" :show-text="false" :stroke-width="8"></el-progress>
                                </div>
                            </div>
                        </el-card>

                        <el-card shadow="never" class="cprtdb_chart_card" style="margin-top: 18px;">
                            <div class="cprtdb_card_header">
                                <div class="cprtdb_card_title"><i class="fas fa-chart-line"></i> Top 5 Fastest Growing</div>
                            </div>
                            <div class="cprtdb_geo_list">
                                <div v-for="(item, i) in topFastest" :key="'fast-'+i" class="cprtdb_geo_item">
                                    <div class="cprtdb_geo_info">
                                        <span class="cprtdb_geo_name">{{ item.name }}</span>
                                        <span class="cprtdb_geo_count" style="color: var(--cprtdb-success);">+{{ item.growth }}%</span>
                                    </div>
                                    <el-progress :percentage="item.growth" :color="'#10b981'" :show-text="false" :stroke-width="8"></el-progress>
                                </div>
                            </div>
                        </el-card>
                    </div>
                </div>

                <!-- CHARTS ROW -->
                <div class="cprtdb_2col_grid">
                    <el-card shadow="never" class="cprtdb_chart_card">
                        <div class="cprtdb_card_header">
                            <div class="cprtdb_card_title"><i class="fas fa-chart-bar"></i> Size Breakdown by Table</div>
                        </div>
                        <div ref="sizeChart" class="cprtdb_chart_large"></div>
                    </el-card>

                    <!-- Insights & Optimization -->
                    <el-card shadow="never" class="cprtdb_chart_card">
                        <div class="cprtdb_card_header">
                            <div class="cprtdb_card_title"><i class="fas fa-lightbulb"></i> Insights & Optimization</div>
                        </div>
                        <div class="cprtdb_insights_list">
                            <div v-for="(ins, i) in insights" :key="i" class="cprtdb_insight_item">
                                <div class="cprtdb_insight_icon" :style="{ background: ins.bgColor, color: ins.iconColor }">
                                    <i :class="ins.icon"></i>
                                </div>
                                <div class="cprtdb_insight_content">
                                    <div class="cprtdb_insight_title">{{ ins.title }}</div>
                                    <div class="cprtdb_insight_desc">{{ ins.description }}</div>
                                </div>
                            </div>
                        </div>
                    </el-card>
                </div>
            </template>

            <!-- Table Details Drawer -->
            <el-drawer
                v-model="drawerVisible"
                :title="selectedTable ? selectedTable.name + ' Details' : 'Table Details'"
                direction="rtl"
                size="450px"
                :destroy-on-close="true"
            >
                <div v-if="selectedTable" class="cprtdb_drawer_content">
                    <div class="cprtdb_drawer_section">
                        <h4 class="cprtdb_drawer_label">Table Name</h4>
                        <p class="cprtdb_drawer_value">{{ selectedTable.name }}</p>
                    </div>
                    <div class="cprtdb_drawer_metrics">
                        <div class="cprtdb_drawer_metric">
                            <span class="cprtdb_drawer_metric_label">Total Size</span>
                            <span class="cprtdb_drawer_metric_value">{{ selectedTable.size }}</span>
                        </div>
                        <div class="cprtdb_drawer_metric">
                            <span class="cprtdb_drawer_metric_label">Data Size</span>
                            <span class="cprtdb_drawer_metric_value">{{ selectedTable.data_size }}</span>
                        </div>
                        <div class="cprtdb_drawer_metric">
                            <span class="cprtdb_drawer_metric_label">Index Size</span>
                            <span class="cprtdb_drawer_metric_value">{{ selectedTable.index_size }}</span>
                        </div>
                        <div class="cprtdb_drawer_metric">
                            <span class="cprtdb_drawer_metric_label">Overhead</span>
                            <span class="cprtdb_drawer_metric_value">{{ selectedTable.overhead }}</span>
                        </div>
                        <div class="cprtdb_drawer_metric">
                            <span class="cprtdb_drawer_metric_label">Records</span>
                            <span class="cprtdb_drawer_metric_value">{{ selectedTable.records.toLocaleString() }}</span>
                        </div>
                        <div class="cprtdb_drawer_metric">
                            <span class="cprtdb_drawer_metric_label">Auto Increment</span>
                            <span class="cprtdb_drawer_metric_value">{{ selectedTable.auto_increment ? selectedTable.auto_increment.toLocaleString() : 'N/A' }}</span>
                        </div>
                    </div>
                    <el-divider></el-divider>
                    <div class="cprtdb_drawer_section">
                        <h4 class="cprtdb_drawer_label">Engine & Collation</h4>
                        <div class="cprtdb_drawer_tags">
                            <el-tag size="large" effect="plain">{{ selectedTable.engine }}</el-tag>
                            <el-tag size="large" effect="plain" type="info">{{ selectedTable.collation }}</el-tag>
                        </div>
                    </div>
                    <div class="cprtdb_drawer_section">
                        <h4 class="cprtdb_drawer_label">Health Status</h4>
                        <el-tag 
                            size="large" 
                            :type="getHealthStatus(selectedTable.size_raw).type" 
                            :effect="getHealthStatus(selectedTable.size_raw).effect"
                            round
                        >
                            <i :class="getHealthStatus(selectedTable.size_raw).icon" style="margin-right: 4px;"></i>
                            {{ getHealthStatus(selectedTable.size_raw).text }}
                        </el-tag>
                    </div>
                    <div class="cprtdb_drawer_section">
                        <h4 class="cprtdb_drawer_label">Last Updated</h4>
                        <p class="cprtdb_drawer_value">{{ selectedTable.lastUpdated }}</p>
                    </div>
                </div>
            </el-drawer>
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
            
            // Table state
            tablePage: 1,
            tablePageSize: 20,
            sortProp: 'size_raw',
            sortOrder: 'descending',
            tableSearch: '',
            drawerVisible: false,
            selectedTable: null,

            // Configurable Health Thresholds (in MB)
            healthThresholds: {
                warning: 150,
                unhealthy: 200
            },

            // Data Models
            kpis: [],
            tablesData: [],
            topLargest: [],
            topFastest: [],
            insights: [],
            storageBreakdown: {},

            // Chart Instances
            sizeChartInstance: null,
            storageChartInstance: null,
            abortController: null
        };
    },

    computed: {
        filteredTableData() {
            let data = [...this.tablesData];
            if (this.tableSearch) {
                const q = this.tableSearch.toLowerCase();
                data = data.filter(r => r.name.toLowerCase().includes(q));
            }
            if (this.sortProp) {
                const dir = this.sortOrder === 'ascending' ? 1 : -1;
                data.sort((a, b) => {
                    const va = a[this.sortProp];
                    const vb = b[this.sortProp];
                    if (typeof va === 'number') return (va - vb) * dir;
                    return String(va).localeCompare(String(vb)) * dir;
                });
            }
            return data;
        },
        paginatedTableData() {
            const start = (this.tablePage - 1) * this.tablePageSize;
            return this.filteredTableData.slice(start, start + this.tablePageSize);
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
                formData.append('admin_report_action', 'rpt_get_database_analytics');
                formData.append('nonce', ccspmailer_admin.nonce);
                formData.append('filters', JSON.stringify({}));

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
                        ElNotification.error('No database data available.');
                    }
                })
                .catch(err => {
                    if (err.name !== 'AbortError') {
                        console.error('Fetch error:', err);
                        this.hasError = true;
                        ElNotification.error('Network error fetching database statistics');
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
            this.tablesData = data.tablesData;
            this.topLargest = data.topLargest;
            this.topFastest = data.topFastest;
            this.insights = data.insights;
            this.storageBreakdown = data.storageBreakdown;

            this.$nextTick(() => {
                this.initCharts();
                this.initSparklines();
            });
        },

        getHealthStatus(sizeInMB) {
            if (sizeInMB > this.healthThresholds.unhealthy) {
                return { text: 'Unhealthy', type: 'danger', effect: 'dark', icon: 'fas fa-times-circle' };
            }
            if (sizeInMB < this.healthThresholds.warning) {
                return { text: 'Healthy', type: 'success', effect: 'light', icon: 'fas fa-check-circle' };
            }
            return { text: 'Warning', type: 'warning', effect: 'dark', icon: 'fas fa-exclamation-circle' };
        },

        openTableDrawer(row) {
            this.selectedTable = row;
            this.drawerVisible = true;
        },

        initCharts() {
            this.disposeCharts();
            const baseAxisStyle = { axisLabel: { color: this.isDark ? '#a0a3b5' : '#64748b' }, axisLine: { lineStyle: { color: this.isDark ? '#2d3148' : '#e2e8f0' } } };
            const tooltipStyle = { backgroundColor: this.isDark ? 'rgba(26,29,46,0.95)' : 'rgba(255,255,255,0.96)', borderColor: this.isDark ? '#2d3148' : '#e2e8f0', textStyle: { color: this.isDark ? '#e4e6f0' : '#1e293b' } };

            // 1. Size Breakdown Bar Chart
            if (this.$refs.sizeChart) {
                this.sizeChartInstance = echarts.init(this.$refs.sizeChart);
                this.sizeChartInstance.setOption({
                    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' }, ...tooltipStyle },
                    grid: { left: '3%', right: '4%', bottom: '3%', containLabel: true },
                    xAxis: { type: 'category', data: this.topLargest.map(d => d.name), ...baseAxisStyle },
                    yAxis: { type: 'value', name: 'Size (MB)', ...baseAxisStyle },
                    series: [{
                        data: this.topLargest.map(d => d.size_raw),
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

            // 2. Storage Breakdown Donut Chart
            if (this.$refs.storageChart) {
                this.storageChartInstance = echarts.init(this.$refs.storageChart);
                this.storageChartInstance.setOption({
                    tooltip: { trigger: 'item', ...tooltipStyle },
                    legend: { bottom: 0, textStyle: { color: this.isDark ? '#a0a3b5' : '#64748b' } },
                    series: [{
                        type: 'pie', radius: ['48%', '72%'], center: ['50%', '45%'],
                        avoidLabelOverlap: true,
                        itemStyle: { borderRadius: 8, borderColor: this.isDark ? '#1a1d2e' : '#fff', borderWidth: 3 },
                        label: {
                            show: true,
                            formatter: '{b}\n{d}%',
                            color: this.isDark ? '#a0a3b5' : '#64748b', fontSize: 11, lineHeight: 16
                        },
                        data: [
                            { name: 'Data Size', value: this.storageBreakdown.data, itemStyle: { color: '#3b82f6' } },
                            { name: 'Index Size', value: this.storageBreakdown.index, itemStyle: { color: '#8b5cf6' } },
                            { name: 'Overhead', value: this.storageBreakdown.overhead, itemStyle: { color: '#f59e0b' } }
                        ]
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
            if (this.sizeChartInstance) this.sizeChartInstance.dispose();
            if (this.storageChartInstance) this.storageChartInstance.dispose();
            this.sparklineInstances.forEach(s => s && s.dispose());
        },

        handleResize() {
            if (this.sizeChartInstance) this.sizeChartInstance.resize();
            if (this.storageChartInstance) this.storageChartInstance.resize();
            this.sparklineInstances.forEach(s => s && s.resize());
        },

        onSortChange({ prop, order }) {
            this.sortProp = prop;
            this.sortOrder = order;
        },

        handleExport() {
            ElNotification({ title: 'Exporting', message: 'Generating database PDF...', type: 'info' });
        },

        getDummyData() {
            return {
                kpis: [
                    { label: 'Total Tables', value: '42', prevValue: '40', trend: 5.0, icon: 'fas fa-table', iconColor: '#3b82f6', bgColor: '#eff6ff', sparkline: [38, 39, 39, 40, 40, 41, 42] },
                    { label: 'Total Records', value: '168,734', prevValue: '155,200', trend: 8.7, icon: 'fas fa-lists', iconColor: '#10b981', bgColor: '#ecfdf5', sparkline: [140000, 145000, 149000, 152000, 158000, 162000, 168734] },
                    { label: 'Total Size', value: '428.47 MB', prevValue: '418.20 MB', trend: 2.5, icon: 'fas fa-hdd', iconColor: '#8b5cf6', bgColor: '#f3e8ff', sparkline: [405, 408, 412, 415, 418, 422, 428.47] },
                    { label: 'Avg Size/Table', value: '10.20 MB', prevValue: '10.45 MB', trend: -2.4, icon: 'fas fa-balance-scale', iconColor: '#f59e0b', bgColor: '#fff7ed', sparkline: [10.6, 10.5, 10.4, 10.5, 10.4, 10.45, 10.20] }
                ],
                storageBreakdown: {
                    data: 310.50,
                    index: 95.20,
                    overhead: 22.77
                },
                tablesData: [
                    { name: 'subscribers', records: 12586, size: '245.2 MB', size_raw: 245.2, data_size: '210.0 MB', data_size_raw: 210.0, index_size: '35.2 MB', index_size_raw: 35.2, overhead: '12.0 MB', overhead_raw: 12.0, engine: 'InnoDB', collation: 'utf8mb4_unicode_ci', auto_increment: 12587, lastUpdated: '2023-10-27' },
                    { name: 'campaigns', records: 3420, size: '128.1 MB', size_raw: 128.1, data_size: '100.0 MB', data_size_raw: 100.0, index_size: '28.1 MB', index_size_raw: 28.1, overhead: '5.0 MB', overhead_raw: 5.0, engine: 'InnoDB', collation: 'utf8mb4_unicode_ci', auto_increment: 3421, lastUpdated: '2023-10-26' },
                    { name: 'email_logs', records: 85400, size: '55.4 MB', size_raw: 55.4, data_size: '45.0 MB', data_size_raw: 45.0, index_size: '10.4 MB', index_size_raw: 10.4, overhead: '2.1 MB', overhead_raw: 2.1, engine: 'InnoDB', collation: 'utf8mb4_unicode_ci', auto_increment: 85401, lastUpdated: '2023-10-27' },
                    { name: 'lists', records: 210, size: '42.8 MB', size_raw: 42.8, data_size: '35.0 MB', data_size_raw: 35.0, index_size: '7.8 MB', index_size_raw: 7.8, overhead: '1.5 MB', overhead_raw: 1.5, engine: 'InnoDB', collation: 'utf8mb4_unicode_ci', auto_increment: 211, lastUpdated: '2023-10-25' },
                    { name: 'templates', records: 85, size: '18.6 MB', size_raw: 18.6, data_size: '15.0 MB', data_size_raw: 15.0, index_size: '3.6 MB', index_size_raw: 3.6, overhead: '0.5 MB', overhead_raw: 0.5, engine: 'InnoDB', collation: 'utf8mb4_unicode_ci', auto_increment: 86, lastUpdated: '2023-10-22' },
                    { name: 'analytics', records: 62100, size: '36.2 MB', size_raw: 36.2, data_size: '30.0 MB', data_size_raw: 30.0, index_size: '6.2 MB', index_size_raw: 6.2, overhead: '1.8 MB', overhead_raw: 1.8, engine: 'InnoDB', collation: 'utf8mb4_unicode_ci', auto_increment: 62101, lastUpdated: '2023-10-27' },
                    { name: 'settings', records: 45, size: '2.1 MB', size_raw: 2.1, data_size: '1.5 MB', data_size_raw: 1.5, index_size: '0.6 MB', index_size_raw: 0.6, overhead: '0.1 MB', overhead_raw: 0.1, engine: 'InnoDB', collation: 'utf8mb4_unicode_ci', auto_increment: 46, lastUpdated: '2023-10-20' },
                    { name: 'bounces', records: 1200, size: '11.8 MB', size_raw: 11.8, data_size: '10.0 MB', data_size_raw: 10.0, index_size: '1.8 MB', index_size_raw: 1.8, overhead: '0.2 MB', overhead_raw: 0.2, engine: 'InnoDB', collation: 'utf8mb4_unicode_ci', auto_increment: 1201, lastUpdated: '2023-10-27' },
                    { name: 'webhooks', records: 12, size: '0.8 MB', size_raw: 0.8, data_size: '0.6 MB', data_size_raw: 0.6, index_size: '0.2 MB', index_size_raw: 0.2, overhead: '0.0 MB', overhead_raw: 0.0, engine: 'InnoDB', collation: 'utf8mb4_unicode_ci', auto_increment: 13, lastUpdated: '2023-09-15' },
                    { name: 'api_tokens', records: 8, size: '0.5 MB', size_raw: 0.5, data_size: '0.4 MB', data_size_raw: 0.4, index_size: '0.1 MB', index_size_raw: 0.1, overhead: '0.0 MB', overhead_raw: 0.0, engine: 'InnoDB', collation: 'utf8mb4_unicode_ci', auto_increment: 9, lastUpdated: '2023-10-01' },
                    { name: 'user_meta', records: 12586, size: '180.5 MB', size_raw: 180.5, data_size: '160.0 MB', data_size_raw: 160.0, index_size: '20.5 MB', index_size_raw: 20.5, overhead: '8.5 MB', overhead_raw: 8.5, engine: 'InnoDB', collation: 'utf8mb4_unicode_ci', auto_increment: 12587, lastUpdated: '2023-10-27' },
                    { name: 'audit_trail', records: 45200, size: '160.2 MB', size_raw: 160.2, data_size: '140.0 MB', data_size_raw: 140.0, index_size: '20.2 MB', index_size_raw: 20.2, overhead: '6.2 MB', overhead_raw: 6.2, engine: 'InnoDB', collation: 'utf8mb4_unicode_ci', auto_increment: 45201, lastUpdated: '2023-10-27' }
                ],
                topLargest: [
                    { name: 'subscribers', size: '245.2 MB', size_raw: 245.2, percentage: 100, color: '#3b82f6' },
                    { name: 'user_meta', size: '180.5 MB', size_raw: 180.5, percentage: 73, color: '#8b5cf6' },
                    { name: 'audit_trail', size: '160.2 MB', size_raw: 160.2, percentage: 65, color: '#10b981' },
                    { name: 'campaigns', size: '128.1 MB', size_raw: 128.1, percentage: 52, color: '#f59e0b' },
                    { name: 'email_logs', size: '55.4 MB', size_raw: 55.4, percentage: 22, color: '#0ea5e9' }
                ],
                topFastest: [
                    { name: 'email_logs', growth: 24, color: '#10b981' },
                    { name: 'subscribers', growth: 18, color: '#3b82f6' },
                    { name: 'analytics', growth: 12, color: '#8b5cf6' },
                    { name: 'campaigns', growth: 9, color: '#f59e0b' },
                    { name: 'bounces', growth: 5, color: '#0ea5e9' }
                ],
                insights: [
                    { icon: 'fas fa-trash-alt', title: 'Log Table Optimization', description: 'The email_logs table is growing rapidly. Consider archiving records older than 30 days to save space.', bgColor: '#ecfdf5', iconColor: '#10b981' },
                    { icon: 'fas fa-exclamation-triangle', title: 'Unhealthy Tables Detected', description: 'The subscribers table exceeds the unhealthy threshold. Consider partitioning or archiving old data.', bgColor: '#fef2f2', iconColor: '#ef4444' },
                    { icon: 'fas fa-database', title: 'InnoDB Usage', description: 'All tables are using InnoDB engine. This is optimal for transactional data and row-level locking.', bgColor: '#eff6ff', iconColor: '#3b82f6' },
                    { icon: 'fas fa-shield-alt', title: 'Backup Recommended', description: 'Database size has increased by 8.7% since last month. Ensure automated backups are running daily.', bgColor: '#f3e8ff', iconColor: '#8b5cf6' }
                ]
            };
        }
    }
};

export default DatabaseReport;