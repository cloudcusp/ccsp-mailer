import { ElNotification } from 'element-plus';
import * as echarts from 'echarts';

const SubscriberReport = {
    template: `
        <div class="cprtsub_wrapper" :data-theme="theme" v-loading="loading">
            <!-- TOP FILTER BAR -->
            <div class="cprtsub_filterbar">
                <div class="cprtsub_header_info">
                    <h1 class="cprtsub_title"><i class="fas fa-users"></i> Subscriber Reports</h1>
                    <p class="cprtsub_desc">Comprehensive insights into subscriber growth, behavior, and demographics</p>
                </div>
                <div class="cprtsub_controls">
                    <el-date-picker
                        v-model="filters.dateRange"
                        type="daterange"
                        size="default"
                        range-separator="→"
                        start-placeholder="Start date"
                        end-placeholder="End date"
                        class="cprtsub_date_picker"
                        clearable
                        :shortcuts="dateShortcuts"
                        @change="onFilterChange"
                    ></el-date-picker>
                    <el-button size="default" @click="fetchData" :loading="loading">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </el-button>
                    <!-- <el-button size="default" type="success" plain @click="handleExport">
                        <i class="fas fa-file-export"></i> Export
                    </el-button>  -->
                </div>
            </div>

            <!-- Empty State -->
            <div v-if="!loading && isEmpty && !hasError" class="cprtsub_empty_state">
                <i class="fas fa-users-slash"></i>
                <h3>No Subscriber Data Available</h3>
                <p>Try adjusting your date range or check back later.</p>
            </div>

            <!-- Error State -->
            <div v-if="!loading && hasError" class="cprtsub_empty_state">
                <i class="fas fa-exclamation-triangle"></i>
                <h3>Error Fetching Data</h3>
                <p>There was a network error loading the subscriber report.</p>
                <el-button type="primary" @click="fetchData" style="margin-top: 16px;"><i class="fas fa-redo"></i> Retry</el-button>
            </div>

            <template v-if="!isEmpty && !hasError">
                <!-- KPI SECTION -->
                <div class="cprtsub_kpi_grid">
                    <div v-for="(kpi, index) in kpis" :key="index" class="cprtsub_kpi_card">
                        <div class="cprtsub_kpi_header">
                            <div class="cprtsub_kpi_icon" :style="{ background: kpi.bgColor, color: kpi.iconColor }">
                                <i :class="kpi.icon"></i>
                            </div>
                            <div class="cprtsub_kpi_trend" :class="kpi.trend > 0 ? 'up' : 'down'">
                                <i :class="kpi.trend > 0 ? 'fas fa-arrow-up' : 'fas fa-arrow-down'"></i>
                                {{ Math.abs(kpi.trend) }}%
                            </div>
                        </div>
                        <div class="cprtsub_kpi_label">{{ kpi.label }}</div>
                        <div class="cprtsub_kpi_value">{{ kpi.value }}</div>
                        <div class="cprtsub_kpi_prev">Prev: {{ kpi.prevValue }}</div>
                        <div class="cprtsub_sparkline" :ref="el => sparklineRefs[index] = el"></div>
                    </div>
                </div>

                <!-- CHARTS ROW 1: Growth & Status -->
                <div class="cprtsub_2col_grid">
                    <el-card shadow="never" class="cprtsub_chart_card">
                        <div class="cprtsub_card_header">
                            <div class="cprtsub_card_title"><i class="fas fa-chart-line"></i> Subscriber Growth</div>
                        </div>
                        <div ref="growthChart" class="cprtsub_chart_large"></div>
                    </el-card>
                    <el-card shadow="never" class="cprtsub_chart_card">
                        <div class="cprtsub_card_header">
                            <div class="cprtsub_card_title"><i class="fas fa-chart-pie"></i> Subscribers by Status</div>
                        </div>
                        <div ref="statusChart" class="cprtsub_chart_large"></div>
                    </el-card>
                </div>

                <!-- CHARTS ROW 2: World Map (Full Width) -->
                <div class="cprtsub_1col_grid">
                    <el-card shadow="never" class="cprtsub_chart_card">
                        <div class="cprtsub_card_header">
                            <div class="cprtsub_card_title"><i class="fas fa-globe-americas"></i> Geographic Distribution <el-tag type="warning" size="mini">Map boundaries are indicative only and do not represent or imply any political, territorial, or geopolitical boundaries.</el-tag></div>
                            <div class="cprtsub_map_controls">
                                <el-button-group class="cprtsub_zoom_controls">
                                    <el-button size="small" @click="handleMapZoom('in')"><i class="fas fa-search-plus"></i></el-button>
                                    <el-button size="small" @click="handleMapZoom('out')"><i class="fas fa-search-minus"></i></el-button>
                                    <el-button size="small" @click="handleMapZoom('reset')"><i class="fas fa-undo"></i></el-button>
                                </el-button-group>
                            </div>
                        </div>
                        <div ref="mapChart" class="cprtsub_chart_map"></div>
                    </el-card>
                </div>

                <!-- CHARTS ROW 3: Sources & Devices -->
                <div class="cprtsub_2col_grid">
                    <el-card shadow="never" class="cprtsub_chart_card">
                        <div class="cprtsub_card_header">
                            <div class="cprtsub_card_title"><i class="fas fa-bullseye"></i> Subscription Source</div>
                        </div>
                        <div ref="sourcesChart" class="cprtsub_chart_medium"></div>
                    </el-card>
                    <el-card shadow="never" class="cprtsub_chart_card">
                        <div class="cprtsub_card_header">
                            <div class="cprtsub_card_title"><i class="fas fa-laptop-house"></i> Subscriber Devices</div>
                        </div>
                        <div ref="devicesChart" class="cprtsub_chart_medium"></div>
                    </el-card>
                </div>

                <!-- CHARTS ROW 4: Top Countries (Added Missing Chart) -->
                <div class="cprtsub_1col_grid">
                    <el-card shadow="never" class="cprtsub_chart_card">
                        <div class="cprtsub_card_header">
                            <div class="cprtsub_card_title"><i class="fas fa-map-marker-alt"></i> Top Subscriber Countries</div>
                        </div>
                        <div ref="countriesChart" class="cprtsub_chart_medium"></div>
                    </el-card>
                </div>

                <!-- COHORT TABLE -->
                <div class="cprtsub_1col_grid">
                    <el-card shadow="never" class="cprtsub_chart_card">
                        <div class="cprtsub_card_header">
                            <div class="cprtsub_card_title"><i class="fas fa-table"></i> Cohort Retention</div>
                        </div>
                        <div class="cprtsub_table_wrapper">
                            <table class="cprtsub_cohort_table">
                                <thead>
                                    <tr>
                                        <th>Cohort</th>
                                        <th>Size</th>
                                        <th v-for="(val, idx) in (cohortData[0]?.retention || [])" :key="idx">
                                            Month {{ idx }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(row, i) in cohortData" :key="i">
                                        <td>{{ row.cohort }}</td>
                                        <td>{{ row.size }}</td>
                                        <td v-for="(val, idx) in row.retention" :key="idx" 
                                            :style="{ backgroundColor: getHeatmapColor(val), color: val > 40 ? '#fff' : '#1e293b' }">
                                            {{ val }}%
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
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
            mapLoaded: false,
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
            growthData: {},
            statusData: [],
            sourcesData: [],
            locationsData: [],
            countriesData: [],
            devicesData: [],
            cohortData: [],

            growthChartInstance: null,
            statusChartInstance: null,
            sourcesChartInstance: null,
            mapChartInstance: null,
            devicesChartInstance: null,
            countriesChartInstance: null,
            abortController: null
        };
    },

    computed: {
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
                formData.append('admin_report_action', 'rpt_get_subscriber_analytics');  // ← Update this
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
                        ElNotification.error('No subscriber data available.');
                    }
                })
                .catch(err => {
                    if (err.name !== 'AbortError') {
                        console.error('Fetch error:', err);
                        this.hasError = true;
                        ElNotification.error('Network error fetching subscriber data');
                    }
                })
                .finally(() => this.loading = false);
            } else {
                this.processData(this.getDummyData());
            }
        },

        async processData(data) {
            this.isEmpty = false;
            this.hasError = false;
            this.kpis = data.kpis;
            this.growthData = data.growthData;
            this.statusData = data.statusData;
            this.sourcesData = data.sourcesData;
            this.locationsData = data.locationsData;
            this.countriesData = data.countriesData;
            this.devicesData = data.devicesData;
            this.cohortData = data.cohortData;

            this.$nextTick(async () => {
                const mapReady = await this.loadWorldMap();
                this.initCharts();
                this.initSparklines();
            });
        },

        async loadWorldMap() {
            if (this.mapLoaded) return true;
            if (!window.ccspmailer_admin || !ccspmailer_admin.ccspmailer_map_worldurl) {
                console.error('Map URL is not defined in ccspmailer_admin');
                return false;
            }
            try {
                const response = await fetch(ccspmailer_admin.ccspmailer_map_worldurl);
                const worldMapData = await response.json();
                echarts.registerMap('world', worldMapData);
                this.mapLoaded = true;
                return true;
            } catch (error) {
                console.error('Error loading world map:', error);
                return false;
            }
        },

        initCharts() {
            this.disposeCharts();
            const baseAxisStyle = { axisLabel: { color: this.isDark ? '#a0a3b5' : '#64748b' }, axisLine: { lineStyle: { color: this.isDark ? '#2d3148' : '#e2e8f0' } } };
            const tooltipStyle = { backgroundColor: this.isDark ? 'rgba(26,29,46,0.95)' : 'rgba(255,255,255,0.96)', borderColor: this.isDark ? '#2d3148' : '#e2e8f0', textStyle: { color: this.isDark ? '#e4e6f0' : '#1e293b' } };

            // 1. Growth Chart
            if (this.$refs.growthChart) {
                this.growthChartInstance = echarts.init(this.$refs.growthChart);
                this.growthChartInstance.setOption({
                    tooltip: { trigger: 'axis', ...tooltipStyle },
                    legend: { data: ['New Subscribers', 'Total Subscribers'], right: 0, top: 0, textStyle: { color: this.isDark ? '#a0a3b5' : '#64748b' } },
                    grid: { left: '3%', right: '4%', bottom: '3%', containLabel: true },
                    xAxis: { type: 'category', boundaryGap: false, data: this.growthData.labels, ...baseAxisStyle },
                    yAxis: { type: 'value', ...baseAxisStyle },
                    series: [
                        { name: 'New Subscribers', type: 'bar', data: this.growthData.new, itemStyle: { color: '#60a5fa', borderRadius: [4, 4, 0, 0] } },
                        { name: 'Total Subscribers', type: 'line', smooth: true, data: this.growthData.total, itemStyle: { color: '#3b82f6' }, areaStyle: { color: 'rgba(59, 130, 246, 0.1)' } }
                    ]
                });
            }

            // 2. Status Chart
            if (this.$refs.statusChart) {
                this.statusChartInstance = echarts.init(this.$refs.statusChart);
                this.statusChartInstance.setOption({
                    tooltip: { trigger: 'item', ...tooltipStyle },
                    legend: { bottom: 0, textStyle: { color: this.isDark ? '#a0a3b5' : '#64748b' } },
                    series: [{
                        type: 'pie', radius: ['45%', '70%'], avoidLabelOverlap: false,
                        itemStyle: { borderRadius: 8, borderColor: this.isDark ? '#1a1d2e' : '#fff', borderWidth: 2 },
                        label: { show: false, position: 'center' },
                        emphasis: { label: { show: true, fontSize: 18, fontWeight: 'bold' } },
                        data: this.statusData
                    }]
                });
            }

            // 3. Sources Chart
            if (this.$refs.sourcesChart) {
                this.sourcesChartInstance = echarts.init(this.$refs.sourcesChart);
                this.sourcesChartInstance.setOption({
                    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' }, ...tooltipStyle },
                    grid: { left: '3%', right: '4%', bottom: '3%', containLabel: true },
                    xAxis: { type: 'category', data: this.sourcesData.map(d => d.name), ...baseAxisStyle },
                    yAxis: { type: 'value', ...baseAxisStyle },
                    series: [{ 
                        data: this.sourcesData.map(d => d.value), 
                        type: 'bar', 
                        itemStyle: { 
                            color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                                { offset: 0, color: '#8b5cf6' },
                                { offset: 1, color: 'rgba(139, 92, 246, 0.4)' }
                            ]),
                            borderRadius: [4, 4, 0, 0] 
                        } 
                    }]
                });
            }

            // 4. Map Chart
            if (this.$refs.mapChart && this.mapLoaded) {
                if (this.mapChartInstance) this.mapChartInstance.dispose();
                this.mapChartInstance = echarts.init(this.$refs.mapChart);
                
                const mapData = this.locationsData.map(item => ({
                    name: item.name,
                    country: item.country,
                    value: [...item.coord, item.value]
                }));

                this.mapChartInstance.setOption({
                    tooltip: {
                        trigger: 'item',
                        backgroundColor: this.isDark ? 'rgba(26,29,46,0.95)' : 'rgba(255,255,255,0.96)', 
                        borderColor: this.isDark ? '#2d3148' : '#e2e8f0', 
                        textStyle: { color: this.isDark ? '#e4e6f0' : '#1e293b' },
                        formatter: (params) => {
                            if (params.seriesType === 'effectScatter') {
                                return `<strong>${params.data.name}, ${params.data.country}</strong><br/>Subscribers: <strong>${params.data.value[2]}</strong>`;
                            } else if (params.componentType === 'geo') {
                                const country = params.name;
                                if (!country) return '';
                                
                                const cities = this.locationsData.filter(c => c.country === country);
                                if (cities.length === 0) return country;

                                let totalSubs = 0;
                                let cityList = '<div style="max-height: 150px; overflow-y: auto; margin-top: 5px; padding-top: 5px; border-top: 1px solid rgba(128,128,128,0.3);">';
                                cities.forEach(c => {
                                    totalSubs += c.value;
                                    cityList += `<div style="margin-bottom: 4px;">${c.name}: <strong>${c.value}</strong></div>`;
                                });
                                cityList += '</div>';

                                return `<strong>${country}</strong><br/>Total Subscribers: <strong>${totalSubs}</strong>${cityList}`;
                            }
                            return params.name;
                        }
                    },
                    geo: {
                        map: 'world',
                        roam: true,
                        zoom: 1.2,
                        center: [10, 20],
                        scaleLimit: { min: 1, max: 10 },
                        itemStyle: {
                            areaColor: this.isDark ? '#222538' : '#e5e7eb',
                            borderColor: this.isDark ? '#1a1d2e' : '#d1d5db',
                            borderWidth: 0.5
                        },
                        emphasis: {
                            itemStyle: {
                                areaColor: this.isDark ? '#3a3f5c' : '#c7d2fe',
                                borderColor: this.isDark ? '#4f6ef7' : '#4f6ef7'
                            },
                            label: { show: false }
                        }
                    },
                    series: [{
                        type: 'effectScatter',
                        coordinateSystem: 'geo',
                        data: mapData,
                        symbolSize: function (val) {
                            return Math.max(6, Math.sqrt(val[2]) / 3);
                        },
                        rippleEffect: { brushType: 'stroke', scale: 3 },
                        itemStyle: {
                            color: '#ef4444',
                            shadowBlur: 10,
                            shadowColor: 'rgba(0, 0, 0, 0.3)'
                        },
                        zlevel: 2
                    }]
                });
            }

            // 5. Devices Chart
            if (this.$refs.devicesChart) {
                this.devicesChartInstance = echarts.init(this.$refs.devicesChart);
                this.devicesChartInstance.setOption({
                    tooltip: { trigger: 'item', ...tooltipStyle },
                    legend: { bottom: 0, textStyle: { color: this.isDark ? '#a0a3b5' : '#64748b' } },
                    series: [{
                        type: 'pie', radius: ['45%', '70%'],
                        itemStyle: { borderRadius: 8, borderColor: this.isDark ? '#1a1d2e' : '#fff', borderWidth: 2 },
                        label: { formatter: '{b}: {d}%', color: this.isDark ? '#a0a3b5' : '#64748b' },
                        emphasis: { label: { show: true, fontSize: 14, fontWeight: 'bold' } },
                        data: this.devicesData
                    }]
                });
            }

            // 6. Top Countries Chart
            if (this.$refs.countriesChart) {
                this.countriesChartInstance = echarts.init(this.$refs.countriesChart);
                const sortedCountries = [...this.countriesData]
                    .sort((a, b) => b.value - a.value)
                    .slice(0, 10);

                this.countriesChartInstance.setOption({
                    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' }, ...tooltipStyle },
                    grid: { left: '3%', right: '6%', bottom: '3%', top: '3%', containLabel: true },
                    xAxis: {
                        type: 'category',
                        data: sortedCountries.map(d => d.name),
                        axisLine: { lineStyle: { color: this.isDark ? '#2d3148' : '#e2e8f0' } },
                        axisLabel: { color: this.isDark ? '#a0a3b5' : '#64748b', interval: 0 }
                    },
                    yAxis: {
                        type: 'value',
                        ...baseAxisStyle
                    },
                    series: [{
                        type: 'bar',
                        data: sortedCountries.map(d => d.value),
                        barWidth: '60%',
                        itemStyle: {
                            color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                                { offset: 0, color: '#3b82f6' },
                                { offset: 1, color: 'rgba(59, 130, 246, 0.4)' }
                            ]),
                            borderRadius: [4, 4, 0, 0]
                        },
                        label: {
                            show: true,
                            position: 'top',
                            color: this.isDark ? '#a0a3b5' : '#64748b',
                            fontWeight: 600
                        }
                    }]
                });
            }
        },

        handleMapZoom(type) {
            if (!this.mapChartInstance) return;
            
            if (type === 'reset') {
                this.mapChartInstance.setOption({
                    geo: { zoom: 1.2, center: [10, 20] }
                });
            } else {
                const zoomFactor = type === 'in' ? 1.3 : 0.7;
                this.mapChartInstance.dispatchAction({
                    type: 'geoRoam',
                    zoom: zoomFactor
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
            if (this.growthChartInstance) this.growthChartInstance.dispose();
            if (this.statusChartInstance) this.statusChartInstance.dispose();
            if (this.sourcesChartInstance) this.sourcesChartInstance.dispose();
            if (this.mapChartInstance) this.mapChartInstance.dispose();
            if (this.devicesChartInstance) this.devicesChartInstance.dispose();
            if (this.countriesChartInstance) this.countriesChartInstance.dispose();
            this.sparklineInstances.forEach(s => s && s.dispose());
        },

        handleResize() {
            if (this.growthChartInstance) this.growthChartInstance.resize();
            if (this.statusChartInstance) this.statusChartInstance.resize();
            if (this.sourcesChartInstance) this.sourcesChartInstance.resize();
            if (this.mapChartInstance) this.mapChartInstance.resize();
            if (this.devicesChartInstance) this.devicesChartInstance.resize();
            if (this.countriesChartInstance) this.countriesChartInstance.resize();
            this.sparklineInstances.forEach(s => s && s.resize());
        },

        onFilterChange() {
            this.fetchData();
        },

        handleExport() {
            ElNotification({ title: 'Exporting', message: 'Generating subscriber PDF...', type: 'info' });
        },

        getHeatmapColor(val) {
            const opacity = val / 100;
            return `rgba(59, 130, 246, ${opacity})`;
        },

        getDummyData() {
            return {
                kpis: [
                    { label: 'Total Subscribers', value: '24,586', prevValue: '22,342', trend: 10.0, icon: 'fas fa-users', iconColor: '#3b82f6', bgColor: '#eff6ff', sparkline: [18000, 19500, 20100, 21800, 22000, 23100, 24586] },
                    { label: 'New Subscribers', value: '2,245', prevValue: '1,980', trend: 13.4, icon: 'fas fa-user-plus', iconColor: '#10b981', bgColor: '#ecfdf5', sparkline: [1500, 1600, 1700, 1800, 1980, 2100, 2245] },
                    { label: 'Active Subscribers', value: '19,842', prevValue: '17,950', trend: 10.5, icon: 'fas fa-user-check', iconColor: '#8b5cf6', bgColor: '#f3e8ff', sparkline: [14000, 14500, 15000, 16200, 16500, 17400, 19842] },
                    { label: 'Unsubscribes', value: '423', prevValue: '510', trend: -17.1, icon: 'fas fa-user-minus', iconColor: '#ef4444', bgColor: '#fef2f2', sparkline: [600, 550, 530, 520, 510, 480, 423] },
                    { label: 'Engagement Rate', value: '68.4%', prevValue: '64.2%', trend: 6.5, icon: 'fas fa-heart', iconColor: '#f59e0b', bgColor: '#fff7ed', sparkline: [60, 61, 62, 63, 64, 65, 68.4] }
                ],
                growthData: {
                    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul'],
                    new: [820, 932, 901, 1034, 1290, 1330, 1320],
                    total: [18500, 18650, 18790, 18970, 19180, 19370, 19615]
                },
                statusData: [
                    { value: 19842, name: 'Active', itemStyle: { color: '#10b981' } },
                    { value: 2820, name: 'Inactive', itemStyle: { color: '#cbd5e1' } },
                    { value: 1024, name: 'Bounced', itemStyle: { color: '#f59e0b' } },
                    { value: 900, name: 'Unsubscribed', itemStyle: { color: '#ef4444' } }
                ],
                sourcesData: [
                    { name: 'Website', value: 8800 },
                    { name: 'Social', value: 6200 },
                    { name: 'Referral', value: 4500 },
                    { name: 'Paid Ads', value: 3500 },
                    { name: 'Direct', value: 1586 }
                ],
                locationsData: [
                    { name: 'New York', country: 'United States', value: 2800, coord: [-74.0060, 40.7128] },
                    { name: 'Los Angeles', country: 'United States', value: 1500, coord: [-118.2437, 34.0522] },
                    { name: 'Chicago', country: 'United States', value: 800, coord: [-87.6298, 41.8781] },
                    { name: 'London', country: 'United Kingdom', value: 2450, coord: [-0.1278, 51.5074] },
                    { name: 'Manchester', country: 'United Kingdom', value: 600, coord: [-2.2426, 53.4808] },
                    { name: 'Toronto', country: 'Canada', value: 1800, coord: [-79.3832, 43.6532] },
                    { name: 'Vancouver', country: 'Canada', value: 700, coord: [-123.1207, 49.2827] },
                    { name: 'Sydney', country: 'Australia', value: 1250, coord: [151.2093, -33.8688] },
                    { name: 'Melbourne', country: 'Australia', value: 650, coord: [144.9631, -37.8136] },
                    { name: 'Berlin', country: 'Germany', value: 800, coord: [13.4050, 52.5200] },
                    { name: 'Munich', country: 'Germany', value: 400, coord: [11.5820, 48.1351] },
                    { name: 'Tokyo', country: 'Japan', value: 600, coord: [139.6917, 35.6895] },
                    { name: 'Osaka', country: 'Japan', value: 300, coord: [135.5023, 34.6937] },
                    { name: 'Paris', country: 'France', value: 700, coord: [2.3522, 48.8566] },
                    { name: 'Lyon', country: 'France', value: 250, coord: [4.8357, 45.7640] }
                ],
                countriesData: [
                    { name: 'United States', value: 5100 },
                    { name: 'United Kingdom', value: 3050 },
                    { name: 'Canada', value: 2500 },
                    { name: 'Australia', value: 1900 },
                    { name: 'Germany', value: 1200 },
                    { name: 'Japan', value: 900 },
                    { name: 'France', value: 950 },
                    { name: 'Brazil', value: 600 },
                    { name: 'India', value: 850 },
                    { name: 'South Africa', value: 400 }
                ],
                devicesData: [
                    { value: 54.4, name: 'Mobile', itemStyle: { color: '#3b82f6' } },
                    { value: 38.2, name: 'Desktop', itemStyle: { color: '#8b5cf6' } },
                    { value: 7.4, name: 'Tablet', itemStyle: { color: '#f59e0b' } }
                ],
                cohortData: [
                    { cohort: 'Jan 2023', size: '1.2k', retention: [100, 65, 48, 35, 28, 22] },
                    { cohort: 'Feb 2023', size: '1.5k', retention: [100, 68, 52, 40, 30, 25] },
                    { cohort: 'Mar 2023', size: '1.4k', retention: [100, 70, 55, 42, 35, 0] },
                    { cohort: 'Apr 2023', size: '1.8k', retention: [100, 72, 58, 45, 0, 0] },
                    { cohort: 'May 2023', size: '2.1k', retention: [100, 75, 60, 0, 0, 0] },
                    { cohort: 'Jun 2023', size: '1.9k', retention: [100, 78, 0, 0, 0, 0] }
                ]
            };
        }
    }
};

export default SubscriberReport;