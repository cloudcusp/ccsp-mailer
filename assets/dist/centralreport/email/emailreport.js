import { ElNotification } from 'element-plus';
import * as echarts from 'echarts';

const EmailReport = {
    template: `
        <div class="cprptem_wrapper" :data-theme="theme" v-loading="loading">

            <!-- ==================== FILTER BAR ==================== -->
            <div class="cprptem_filterbar">
                <div class="cprptem_header_info">
                    <h1 class="cprptem_page_title">
                        <i class="fas fa-envelope-open-text"></i> Email Analytics
                    </h1>
                    <p class="cprptem_page_subtitle">Performance overview and engagement metrics</p>
                </div>
                <div class="cprptem_controls">
                    <el-date-picker
                        v-model="filters.dateRange"
                        type="daterange"
                        size="default"
                        range-separator="→"
                        start-placeholder="Start date"
                        end-placeholder="End date"
                        class="cprptem_date_picker"
                        clearable
                        :shortcuts="dateShortcuts"
                        @change="onFilterChange"
                    ></el-date-picker>
                    <el-select
                        v-model="filters.campaign"
                        placeholder="All Campaigns"
                        clearable
                        size="default"
                        class="cprptem_filter_select"
                        @change="onFilterChange"
                    >
                        <el-option
                            v-for="c in campaignOptions"
                            :key="c.value"
                            :label="c.label"
                            :value="c.value"
                        ></el-option>
                    </el-select>
                    <el-select
                        v-model="filters.status"
                        placeholder="All Status"
                        clearable
                        size="default"
                        class="cprptem_filter_select cprptem_filter_narrow"
                        @change="onFilterChange"
                    >
                        <el-option label="Completed" value="completed"></el-option>
                        <el-option label="Processing" value="processing"></el-option>
                        <el-option label="Draft" value="draft"></el-option>
                        <el-option label="Sent" value="sent"></el-option>
                        <el-option label="Scheduled" value="scheduled"></el-option>
                    </el-select>
                    <el-tooltip content="Refresh data" placement="top">
                        <el-button
                            size="default"
                            class="cprptem_icon_btn"
                            :loading="refreshing"
                            @click="refreshData"
                        >
                            <i class="fas fa-sync-alt"></i>
                        </el-button>
                    </el-tooltip>
                    <el-dropdown trigger="click" @command="handleExport">
                        <el-button size="default" class="cprptem_export_btn">
                            <i class="fas fa-download"></i> <span>Export</span>
                        </el-button>
                        <template #dropdown>
                            <el-dropdown-menu>
                                <el-dropdown-item command="csv">
                                    <i class="fas fa-file-csv"></i> Export CSV
                                </el-dropdown-item>
                                <el-dropdown-item command="pdf">
                                    <i class="fas fa-file-pdf"></i> Export PDF
                                </el-dropdown-item>
                                <el-dropdown-item command="png">
                                    <i class="fas fa-file-image"></i> Export Charts
                                </el-dropdown-item>
                            </el-dropdown-menu>
                        </template>
                    </el-dropdown>
                </div>
            </div>

            <!-- ==================== EMPTY STATE ==================== -->
            <div v-if="!loading && isEmpty && !hasError" class="cprptem_empty_state">
                <el-empty description="No email data available for the selected period">
                    <el-button type="primary" @click="resetFilters">
                        <i class="fas fa-filter"></i> Reset Filters
                    </el-button>
                </el-empty>
            </div>

            <!-- ==================== ERROR STATE ==================== -->
            <div v-if="!loading && hasError" class="cprptem_error_state">
                <el-empty description="Failed to load email report data">
                    <el-button type="primary" @click="retryFetch">
                        <i class="fas fa-redo"></i> Retry
                    </el-button>
                </el-empty>
            </div>

            <!-- ==================== MAIN CONTENT ==================== -->
            <!-- Changed to v-show to prevent ECharts DOM destruction -->
            <div v-show="!isEmpty && !hasError" class="cprptem_content">

                <!-- ====== KPI CARDS ====== -->
                <section class="cprptem_kpi_grid" aria-label="Key Performance Indicators">
                    <div
                        v-for="(kpi, idx) in kpis"
                        :key="kpi.key"
                        class="cprptem_kpi_card"
                        :class="'cprptem_kpi_' + kpi.key"
                    >
                        <div class="cprptem_kpi_header">
                            <div class="cprptem_kpi_icon" :style="{ background: kpi.bgColor, color: kpi.iconColor }">
                                <i :class="kpi.icon"></i>
                            </div>
                            <el-tooltip :content="kpi.tooltip" placement="top">
                                <i class="fas fa-info-circle cprptem_kpi_info"></i>
                            </el-tooltip>
                        </div>
                        <div class="cprptem_kpi_body">
                            <span class="cprptem_kpi_label">{{ kpi.label }}</span>
                            <div class="cprptem_kpi_value_row">
                                <span class="cprptem_kpi_value">{{ formatKpiValue(kpi) }}</span>
                                <span
                                    class="cprptem_kpi_trend"
                                    :class="getTrendClass(kpi)"
                                    v-if="kpi.change !== 0"
                                >
                                    <i :class="kpi.trend === 'up' ? 'fas fa-arrow-up' : 'fas fa-arrow-down'"></i>
                                    {{ Math.abs(kpi.change) }}%
                                </span>
                            </div>
                            <span class="cprptem_kpi_comparison">{{ kpi.comparison }}</span>
                        </div>
                        <div class="cprptem_sparkline" :ref="el => { if (el) sparklineRefs[idx] = el; }"></div>
                    </div>
                </section>

                <!-- ====== CHARTS ROW 1 ====== -->
                <div class="cprptem_charts_row">
                    <el-card shadow="hover" class="cprptem_chart_card cprptem_chart_wide">
                        <template #header>
                            <div class="cprptem_card_header">
                                <div class="cprptem_card_title_group">
                                    <h3 class="cprptem_card_title"><i class="fas fa-chart-line"></i> Email Sending Trends</h3>
                                    <span class="cprptem_card_sub">Daily volume over selected period</span>
                                </div>
                                <el-radio-group v-model="trendMode" size="small" @change="updateTrendChart">
                                    <el-radio-button label="sent">Sent</el-radio-button>
                                    <el-radio-button label="delivered">Delivered</el-radio-button>
                                    <el-radio-button label="opened">Opened</el-radio-button>
                                    <el-radio-button label="all">All</el-radio-button>
                                </el-radio-group>
                            </div>
                        </template>
                        <div ref="trendChartEl" class="cprptem_chart_box"></div>
                    </el-card>
                    <el-card shadow="hover" class="cprptem_chart_card cprptem_chart_narrow">
                        <template #header>
                            <div class="cprptem_card_header">
                                <div class="cprptem_card_title_group">
                                    <h3 class="cprptem_card_title"><i class="fas fa-filter"></i> Engagement Funnel</h3>
                                    <span class="cprptem_card_sub">Conversion through stages</span>
                                </div>
                            </div>
                        </template>
                        <div ref="funnelChartEl" class="cprptem_chart_box"></div>
                    </el-card>
                </div>

                <!-- ====== GEOGRAPHIC INTERACTION MAP ====== -->
                <el-card shadow="hover" class="cprptem_chart_card cprptem_map_card_full">
                    <template #header>
                        <div class="cprptem_card_header">
                            <div class="cprptem_card_title_group">
                                <h3 class="cprptem_card_title"><i class="fas fa-globe-americas"></i> Geographic Interaction Map</h3>
                                <span class="cprptem_card_sub">Opens and clicks plotted by coordinates</span>
                            </div>
                            <div class="cprptem_map_controls">
                                <el-radio-group v-model="mapMode" size="small" @change="updateGeoChart">
                                    <el-radio-button label="opens">Opens</el-radio-button>
                                    <el-radio-button label="clicks">Clicks</el-radio-button>
                                    <el-radio-button label="all">All</el-radio-button>
                                </el-radio-group>
                                <el-button-group class="cprptem_zoom_controls">
                                    <el-button size="small" @click="handleMapZoom('in')"><i class="fas fa-search-plus"></i></el-button>
                                    <el-button size="small" @click="handleMapZoom('out')"><i class="fas fa-search-minus"></i></el-button>
                                    <el-button size="small" @click="handleMapZoom('reset')"><i class="fas fa-undo"></i></el-button>
                                </el-button-group>
                            </div>
                        </div>
                    </template>
                    <div ref="geoChartEl" class="cprptem_chart_box cprptem_map_box"></div>
                </el-card>

                <!-- ====== CHARTS ROW 2 ====== -->
                <div class="cprptem_charts_row">
                    <el-card shadow="hover" class="cprptem_chart_card cprptem_chart_narrow">
                        <template #header>
                            <div class="cprptem_card_header">
                                <div class="cprptem_card_title_group">
                                    <h3 class="cprptem_card_title"><i class="fas fa-desktop"></i> Device Distribution</h3>
                                    <span class="cprptem_card_sub">Opens by device type</span>
                                </div>
                            </div>
                        </template>
                        <div ref="deviceChartEl" class="cprptem_chart_box"></div>
                    </el-card>
                    <el-card shadow="hover" class="cprptem_chart_card cprptem_chart_wide">
                        <template #header>
                            <div class="cprptem_card_header">
                                <div class="cprptem_card_title_group">
                                    <h3 class="cprptem_card_title"><i class="fas fa-calendar-day"></i> Performance by Day of Week</h3>
                                    <span class="cprptem_card_sub">Open and click rates comparison</span>
                                </div>
                            </div>
                        </template>
                        <div ref="dayChartEl" class="cprptem_chart_box"></div>
                    </el-card>
                </div>

                <!-- ====== CHARTS ROW 3 ====== -->
                <div class="cprptem_charts_row">
                    <el-card shadow="hover" class="cprptem_chart_card cprptem_chart_wide">
                        <template #header>
                            <div class="cprptem_card_header">
                                <div class="cprptem_card_title_group">
                                    <h3 class="cprptem_card_title"><i class="fas fa-th"></i> Engagement Heatmap</h3>
                                    <span class="cprptem_card_sub">Open rates by day of week and hour</span>
                                </div>
                            </div>
                        </template>
                        <div ref="heatmapChartEl" class="cprptem_chart_box" style="height: 340px;"></div>
                    </el-card>
                    <el-card shadow="hover" class="cprptem_chart_card cprptem_chart_narrow">
                        <template #header>
                            <div class="cprptem_card_header">
                                <div class="cprptem_card_title_group">
                                    <h3 class="cprptem_card_title"><i class="fas fa-user-minus"></i> Subscriber Loss Trends</h3>
                                    <span class="cprptem_card_sub">Unsubscribes and complaints over time</span>
                                </div>
                            </div>
                        </template>
                        <div ref="retentionChartEl" class="cprptem_chart_box" style="height: 340px;"></div>
                    </el-card>
                </div>

                <!-- ====== CAMPAIGN TABLE ====== -->
                <el-card shadow="hover" class="cprptem_table_card">
                    <template #header>
                        <div class="cprptem_table_header">
                            <div class="cprptem_table_title_group">
                                <h3 class="cprptem_card_title"><i class="fas fa-table"></i> Campaign Performance</h3>
                                <span class="cprptem_table_count">{{ filteredTableData.length }} campaigns</span>
                            </div>
                            <div class="cprptem_table_actions">
                                <el-input
                                    v-model="tableSearch"
                                    placeholder="Search campaigns..."
                                    prefix-icon="el-icon-search"
                                    size="default"
                                    clearable
                                    class="cprptem_table_search"
                                ></el-input>
                                <el-dropdown trigger="click" @command="toggleColumn">
                                    <el-button size="default" class="cprptem_icon_btn">
                                        <i class="fas fa-columns"></i>
                                    </el-button>
                                    <template #dropdown>
                                        <el-dropdown-menu>
                                            <el-dropdown-item
                                                v-for="col in allColumns"
                                                :key="col.prop"
                                                :command="col.prop"
                                            >
                                                <i :class="visibleColumns.includes(col.prop) ? 'fas fa-check-square' : 'far fa-square'"></i>
                                                {{ col.label }}
                                            </el-dropdown-item>
                                        </el-dropdown-menu>
                                    </template>
                                </el-dropdown>
                            </div>
                        </div>
                    </template>
                    <el-scrollbar class="cprptem_table_scroll">
                        <el-table
                            :data="paginatedTableData"
                            style="width: 100%"
                            :default-sort="{ prop: 'date', order: 'descending' }"
                            @sort-change="onSortChange"
                            @row-click="openDrawer"
                            stripe
                        >
                            <el-table-column
                                v-for="col in visibleColumnDefs"
                                :key="col.prop"
                                :prop="col.prop"
                                :label="col.label"
                                :sortable="col.sortable ? 'custom' : false"
                                :width="col.width"
                                :min-width="col.minWidth"
                                :align="col.align || 'left'"
                            >
                                <template #default="{ row }">
                                    <template v-if="col.prop === 'status'">
                                        <el-tag :type="statusTagType(row.status)" size="small" effect="light" round>
                                            {{ row.status }}
                                        </el-tag>
                                    </template>
                                    <template v-else-if="col.prop === 'open_rate' || col.prop === 'click_rate' || col.prop === 'bounce_rate'">
                                        <span class="cprptem_rate_cell" :class="getRateClass(row[col.prop], col.prop)">
                                            {{ row[col.prop] }}%
                                        </span>
                                    </template>
                                    <template v-else-if="col.prop === 'name'">
                                        <div class="cprptem_name_cell">
                                            <span class="cprptem_name_text">{{ row.name }}</span>
                                            <span class="cprptem_subject_text">{{ parseSubject(row.subject) }}</span>
                                        </div>
                                    </template>
                                    <template v-else>
                                        {{ row[col.prop] }}
                                    </template>
                                </template>
                            </el-table-column>
                            <el-table-column label="Actions" width="80" align="center" fixed="right">
                                <template #default="{ row }">
                                    <el-dropdown trigger="click" @command="(cmd) => handleRowAction(cmd, row)">
                                        <el-button size="small" class="cprptem_row_action_btn">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </el-button>
                                        <template #dropdown>
                                            <el-dropdown-menu>
                                                <el-dropdown-item command="view"><i class="fas fa-eye"></i> View Details</el-dropdown-item>
                                                <el-dropdown-item command="duplicate"><i class="fas fa-copy"></i> Duplicate</el-dropdown-item>
                                                <el-dropdown-item command="delete" divided><i class="fas fa-trash"></i> Delete</el-dropdown-item>
                                            </el-dropdown-menu>
                                        </template>
                                    </el-dropdown>
                                </template>
                            </el-table-column>
                        </el-table>
                    </el-scrollbar>
                    <div class="cprptem_pagination_wrap">
                        <el-pagination
                            v-model:current-page="tablePage"
                            v-model:page-size="tablePageSize"
                            :page-sizes="[10, 20, 50, 100]"
                            :total="filteredTableData.length"
                            layout="total, sizes, prev, pager, next, jumper"
                            background
                        ></el-pagination>
                    </div>
                </el-card>

                <!-- ====== INSIGHTS ====== -->
                <section class="cprptem_insights_section" aria-label="Insights and Recommendations" style="display:none;">
                    <h2 class="cprptem_section_title">
                        <i class="fas fa-lightbulb"></i> Insights &amp; Recommendations
                    </h2>
                    <div class="cprptem_insights_grid">
                        <div
                            v-for="(ins, i) in insights"
                            :key="i"
                            class="cprptem_insight_card"
                            :class="'cprptem_insight_' + ins.type"
                        >
                            <div class="cprptem_insight_icon" :class="'cprptem_insight_icon_' + ins.type">
                                <i :class="ins.icon"></i>
                            </div>
                            <div class="cprptem_insight_body">
                                <h4 class="cprptem_insight_title">{{ ins.title }}</h4>
                                <p class="cprptem_insight_desc">{{ ins.description }}</p>
                                <el-button
                                    size="small"
                                    :type="ins.type === 'warning' ? 'warning' : ins.type === 'success' ? 'success' : 'primary'"
                                    text
                                    class="cprptem_insight_action"
                                    @click="handleInsightAction(ins)"
                                >
                                    {{ ins.action }} <i class="fas fa-arrow-right"></i>
                                </el-button>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- ====== FOOTER ====== -->
                <footer class="cprptem_footer" style="display:none;">
                    <div class="cprptem_footer_stats">
                        <div class="cprptem_footer_stat">
                            <span class="cprptem_footer_stat_label">Avg. Delivery Time</span>
                            <span class="cprptem_footer_stat_value">1.8s</span>
                        </div>
                        <div class="cprptem_footer_stat">
                            <span class="cprptem_footer_stat_label">List Growth Rate</span>
                            <span class="cprptem_footer_stat_value cprptem_trend_up_text">+5.2%</span>
                        </div>
                        <div class="cprptem_footer_stat">
                            <span class="cprptem_footer_stat_label">Unsubscribe Rate</span>
                            <span class="cprptem_footer_stat_value">0.18%</span>
                        </div>
                        <div class="cprptem_footer_stat">
                            <span class="cprptem_footer_stat_label">Spam Complaints</span>
                            <span class="cprptem_footer_stat_value cprptem_trend_down_text">0.04%</span>
                        </div>
                        <div class="cprptem_footer_stat">
                            <span class="cprptem_footer_stat_label">Data Refreshed</span>
                            <span class="cprptem_footer_stat_value">{{ lastRefreshed }}</span>
                        </div>
                    </div>
                </footer>
            </div>

            <!-- ==================== DETAIL DRAWER ==================== -->
            <el-drawer
                v-model="drawerVisible"
                :title="drawerData ? drawerData.name : 'Campaign Details'"
                direction="rtl"
                size="480px"
                :destroy-on-close="true"
            >
                <div v-if="drawerData" class="cprptem_drawer_content">
                    <div class="cprptem_drawer_section">
                        <h4 class="cprptem_drawer_label">Campaign</h4>
                        <p class="cprptem_drawer_value">{{ drawerData.name }}</p>
                    </div>
                    <div class="cprptem_drawer_section">
                        <h4 class="cprptem_drawer_label">Subject Line</h4>
                        <p class="cprptem_drawer_value">{{ parseSubject(drawerData.subject) }}</p>
                    </div>
                    <div class="cprptem_drawer_section">
                        <h4 class="cprptem_drawer_label">Status</h4>
                        <el-tag :type="statusTagType(drawerData.status)" effect="light" round>
                            {{ drawerData.status }}
                        </el-tag>
                    </div>
                    <el-divider></el-divider>
                    <div class="cprptem_drawer_metrics">
                        <div class="cprptem_drawer_metric">
                            <span class="cprptem_drawer_metric_label">Sent</span>
                            <span class="cprptem_drawer_metric_value">{{ formatNumber(drawerData.sent) }}</span>
                        </div>
                        <div class="cprptem_drawer_metric">
                            <span class="cprptem_drawer_metric_label">Delivered</span>
                            <span class="cprptem_drawer_metric_value">{{ formatNumber(drawerData.delivered) }}</span>
                        </div>
                        <div class="cprptem_drawer_metric">
                            <span class="cprptem_drawer_metric_label">Opened</span>
                            <span class="cprptem_drawer_metric_value">{{ formatNumber(drawerData.opened) }}</span>
                        </div>
                        <div class="cprptem_drawer_metric">
                            <span class="cprptem_drawer_metric_label">Clicked</span>
                            <span class="cprptem_drawer_metric_value">{{ formatNumber(drawerData.clicked) }}</span>
                        </div>
                        <div class="cprptem_drawer_metric">
                            <span class="cprptem_drawer_metric_label">Bounced</span>
                            <span class="cprptem_drawer_metric_value">{{ formatNumber(drawerData.bounced) }}</span>
                        </div>
                    </div>
                    <el-divider></el-divider>
                    <div class="cprptem_drawer_rates">
                        <div class="cprptem_drawer_rate">
                            <span class="cprptem_drawer_rate_label">Open Rate</span>
                            <el-progress :percentage="Math.min(100, Math.max(0, drawerData.open_rate || 0))" :stroke-width="8" color="var(--cprptem-primary)"></el-progress>
                        </div>
                        <div class="cprptem_drawer_rate">
                            <span class="cprptem_drawer_rate_label">Click Rate</span>
                            <el-progress :percentage="Math.min(100, Math.max(0, drawerData.click_rate || 0))" :stroke-width="8" color="var(--cprptem-success)"></el-progress>
                        </div>
                        <div class="cprptem_drawer_rate">
                            <span class="cprptem_drawer_rate_label">Bounce Rate</span>
                            <el-progress :percentage="Math.min(100, Math.max(0, drawerData.bounce_rate || 0))" :stroke-width="8" color="var(--cprptem-danger)"></el-progress>
                        </div>
                    </div>
                    <div class="cprptem_drawer_section">
                        <h4 class="cprptem_drawer_label">Date Sent</h4>
                        <p class="cprptem_drawer_value">{{ drawerData.date || 'Not sent yet' }}</p>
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
            refreshing: false,
            isEmpty: false,
            hasError: false,
            lastRefreshed: '',
            abortController: null,
            mapLoaded: false,

            filters: {
                dateRange: [],
                campaign: '',
                status: ''
            },

            dateShortcuts: [
                { text: 'Today', value: () => { const d = new Date(); d.setHours(0,0,0,0); return [d, d]; } },
                { text: 'Yesterday', value: () => { const d = new Date(); d.setHours(0,0,0,0); d.setDate(d.getDate()-1); return [d, d]; } },
                { text: 'Last 6 Days', value: () => { const e = new Date(); e.setHours(0,0,0,0); const s = new Date(e); s.setDate(s.getDate()-5); return [s, e]; } },
                { text: 'Last Week', value: () => { const e = new Date(); e.setHours(0,0,0,0); const s = new Date(e); s.setDate(s.getDate()-7); return [s, e]; } },
                { text: 'Last Month', value: () => { const e = new Date(); e.setHours(0,0,0,0); const s = new Date(e); s.setMonth(s.getMonth()-1); return [s, e]; } }
            ],

            trendMode: 'all',
            mapMode: 'all',
            tableSearch: '',
            tablePage: 1,
            tablePageSize: 10,
            sortProp: 'date',
            sortOrder: 'descending',
            drawerVisible: false,
            drawerData: null,

            sparklineRefs: [],
            sparklineInstances: [],

            // Chart instances
            trendChartInstance: null,
            funnelChartInstance: null,
            deviceChartInstance: null,
            dayChartInstance: null,
            retentionChartInstance: null,
            heatmapChartInstance: null,
            geoChartInstance: null,

            // Data models
            kpis: [],
            trendData: {},
            funnelData: [],
            deviceData: [],
            dayData: {},
            retentionData: {},
            heatmapData: {},
            geoData: [],
            tableData: [],
            insights: [],

            // Table columns
            allColumns: [
                { prop: 'name', label: 'Campaign', minWidth: 220, sortable: true },
                { prop: 'sent', label: 'Sent', width: 100, align: 'right', sortable: true },
                { prop: 'delivered', label: 'Delivered', width: 110, align: 'right', sortable: true },
                { prop: 'opened', label: 'Opened', width: 100, align: 'right', sortable: true },
                { prop: 'clicked', label: 'Clicked', width: 100, align: 'right', sortable: true },
                { prop: 'bounced', label: 'Bounced', width: 100, align: 'right', sortable: true },
                { prop: 'open_rate', label: 'Open Rate', width: 120, align: 'right', sortable: true },
                { prop: 'click_rate', label: 'Click Rate', width: 120, align: 'right', sortable: true },
                { prop: 'bounce_rate', label: 'Bounce Rate', width: 130, align: 'right', sortable: true },
                { prop: 'status', label: 'Status', width: 110, align: 'center', sortable: true },
                { prop: 'date', label: 'Date', width: 120, sortable: true }
            ],
            visibleColumns: ['name', 'sent', 'delivered', 'opened', 'clicked', 'open_rate', 'click_rate', 'status', 'date'],

            resizeObserver: null
        };
    },

    computed: {
        campaignOptions() {
            if (!Array.isArray(this.tableData)) return [];
            const names = [...new Set(this.tableData.map(r => r.name).filter(n => n))];
            return names.map(n => ({ label: n, value: n }));
        },

        visibleColumnDefs() {
            return this.allColumns.filter(c => this.visibleColumns.includes(c.prop));
        },

        filteredTableData() {
            let data = Array.isArray(this.tableData) ? [...this.tableData] : [];
            if (this.tableSearch) {
                const q = this.tableSearch.toLowerCase();
                data = data.filter(r =>
                    (r.name || '').toLowerCase().includes(q) ||
                    (r.subject || '').toLowerCase().includes(q)
                );
            }
            if (this.filters.status) {
                data = data.filter(r => r.status === this.filters.status);
            }
            if (this.sortProp) {
                const dir = this.sortOrder === 'ascending' ? 1 : -1;
                data.sort((a, b) => {
                    const va = a[this.sortProp];
                    const vb = b[this.sortProp];
                    if (va == null) return 1;
                    if (vb == null) return -1;
                    if (typeof va === 'number' && typeof vb === 'number') return (va - vb) * dir;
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
                if (this.mapLoaded) this.updateGeoChart();
            });
        }
    },

    mounted() {
        this.fetchData();
        window.addEventListener('resize', this.handleResize);
        this.setupResizeObserver();
    },

    beforeUnmount() {
        window.removeEventListener('resize', this.handleResize);
        this.disposeCharts();
        if (this.resizeObserver) this.resizeObserver.disconnect();
        if (this.abortController) this.abortController.abort();
    },

    methods: {
        // ==================== DATA FETCHING ====================
        fetchData() {
            if (this.abortController) this.abortController.abort();
            this.abortController = new AbortController();

            if (this.use_real_data) {
                this.loading = true;
                this.hasError = false;
                this.isEmpty = false;

                const formData = new FormData();
                formData.append('action', 'ccspmailer_admin_central_report');
                formData.append('admin_report_action', 'rpt_get_email_analytics');
                formData.append('nonce', ccspmailer_admin.nonce);
                formData.append('filters', JSON.stringify({
                    dateRange: this.filters.dateRange,
                    campaign: this.filters.campaign,
                    status: this.filters.status
                }));

                fetch(ccspmailer_admin.ajax_url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: formData,
                    signal: this.abortController.signal
                })
                .then(res => res.json())
                .then(data => {
                    if (data && data.success && data.data && data.data.kpis) {
                        return this.processData(data.data);
                    } else {
                        this.isEmpty = true;
                        ElNotification.error('No email data available for the selected period.');
                    }
                })
                .catch(err => {
                    if (err.name !== 'AbortError') {
                        console.error('Fetch error:', err);
                        this.hasError = true;
                        ElNotification.error('Network error fetching email analytics');
                    }
                })
                .finally(() => {
                    this.loading = false;
                });
            } else {
                this.processData(this.getDummyData());
            }
        },

        async processData(data) {
            try {
                this.isEmpty = false;
                this.hasError = false;

                // Normalize incoming payload to safe shapes
                const d = this.normalizeReportData(data || {});

                this.kpis = Array.isArray(d.kpis) ? d.kpis : [];
                this.trendData = d.trends || { dates: [], sent: [], delivered: [], opened: [], clicked: [] };
                this.funnelData = Array.isArray(d.funnel) ? d.funnel : [];
                this.deviceData = Array.isArray(d.devices) ? d.devices : [];
                this.dayData = d.dayPerformance || { days: [], openRates: [], clickRates: [] };
                this.retentionData = d.retention || { dates: [], unsubscribes: [], complaints: [], hardBounces: [] };
                this.heatmapData = d.heatmap || { hours: [], days: [], data: [] };
                this.geoData = Array.isArray(d.geo) ? d.geo : [];
                this.tableData = Array.isArray(d.campaigns) ? d.campaigns : [];
                this.insights = Array.isArray(d.insights) ? d.insights : [];
                this.lastRefreshed = new Date().toLocaleTimeString();

                // Wait for DOM to be fully rendered and visible
                await this.$nextTick();

                this.initSparklines();
                this.initCharts();

                // load world map (if required) then ensure geo chart updates
                const mapReady = await this.loadWorldMap();
                if (mapReady) {
                    this.initGeoChart();
                }
            } catch (err) {
                console.error('processData error:', err);
                this.hasError = true;
            }
        },

        // helper to pad arrays and sanitize values
        padArray(arr, len) {
            arr = Array.isArray(arr) ? arr.slice() : [];
            while (arr.length < len) arr.push(0);
            if (arr.length > len) arr = arr.slice(0, len);
            return arr.map(v => (v === null || v === undefined || isNaN(v) ? 0 : Number(v)));
        },

        normalizeReportData(raw) {
            const out = Object.assign({}, raw);

            // KPIs - pass through but ensure sparkline is array
            if (Array.isArray(out.kpis)) {
                out.kpis = out.kpis.map(k => ({
                    ...k,
                    sparkline: Array.isArray(k.sparkline) ? k.sparkline : [],
                    displayValue: k.displayValue != null ? String(k.displayValue) : '0',
                    change: Number(k.change) || 0,
                    trend: k.trend === 'up' ? 'up' : 'down'
                }));
            }

            // trends
            const trends = out.trends || {};
            const dates = Array.isArray(trends.dates) ? trends.dates.slice() : [];
            const n = dates.length || 0;
            const keys = ['sent','delivered','opened','clicked','delivery_rate','open_rate','click_rate','bounce_rate'];
            keys.forEach(k => {
                trends[k] = this.padArray(trends[k], n);
            });
            trends.dates = dates;
            out.trends = trends;

            // funnel
            if (!Array.isArray(out.funnel)) out.funnel = [];
            out.funnel = out.funnel.map(f => ({
                name: (f && f.name) ? f.name : 'N/A',
                value: Number(f && f.value != null ? f.value : 0)
            }));

            // devices
            if (!Array.isArray(out.devices)) out.devices = [];
            out.devices = out.devices.map(d => ({
                name: (d && d.name) ? d.name : 'Unknown',
                value: Number(d && d.value != null ? d.value : 0)
            }));

            // dayPerformance (7 days expected)
            const day = out.dayPerformance || {};
            const days = Array.isArray(day.days) ? day.days.slice() : ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
            const dn = days.length;
            day.openRates = this.padArray(day.openRates, dn);
            day.clickRates = this.padArray(day.clickRates, dn);
            day.days = days;
            out.dayPerformance = day;

            // retention
            const retention = out.retention || {};
            const rdates = Array.isArray(retention.dates) ? retention.dates.slice() : [];
            const rn = rdates.length;
            retention.unsubscribes = this.padArray(retention.unsubscribes, rn);
            retention.complaints = this.padArray(retention.complaints, rn);
            retention.hardBounces = this.padArray(retention.hardBounces, rn);
            retention.dates = rdates;
            out.retention = retention;

            // heatmap: ensure items are [hourIndex, dayIndex, value]
            const heat = out.heatmap || { hours: [], days: [], data: [] };
            if (!Array.isArray(heat.hours)) heat.hours = [];
            if (!Array.isArray(heat.days)) heat.days = [];
            if (!Array.isArray(heat.data)) heat.data = [];
            heat.data = heat.data.filter(item => Array.isArray(item) && item.length >= 3)
                .map(item => [Number(item[0]), Number(item[1]), Number(item[2])])
                .filter(item => !isNaN(item[0]) && !isNaN(item[1]) && !isNaN(item[2]));
            out.heatmap = heat;

            // geo: handle BOTH "coord" (backend) and "coords" (legacy) field names
            if (!Array.isArray(out.geo)) out.geo = [];
            out.geo = out.geo.map(g => {
                const coordSrc = (g && Array.isArray(g.coord)) ? g.coord : (g && Array.isArray(g.coords) ? g.coords : null);
                if (!coordSrc || coordSrc.length < 2) return null;
                const lng = Number(coordSrc[0]);
                const lat = Number(coordSrc[1]);
                if (isNaN(lng) || isNaN(lat)) return null;
                return {
                    city: (g && g.city) ? g.city : 'Unknown',
                    country: (g && g.country) ? g.country : 'Unknown',
                    coords: [lng, lat],
                    coord: [lng, lat],
                    opens: Number(g && g.opens != null ? g.opens : 0),
                    clicks: Number(g && g.clicks != null ? g.clicks : 0)
                };
            }).filter(g => g !== null);

            // campaigns - normalize fields
            if (!Array.isArray(out.campaigns)) out.campaigns = [];
            out.campaigns = out.campaigns.map(c => ({
                id: c.id || 0,
                name: c.name || 'Untitled',
                subject: c.subject || '',
                sent: Number(c.sent) || 0,
                delivered: Number(c.delivered) || 0,
                opened: Number(c.opened) || 0,
                clicked: Number(c.clicked) || 0,
                bounced: Number(c.bounced) || 0,
                open_rate: Number(c.open_rate) || 0,
                click_rate: Number(c.click_rate) || 0,
                bounce_rate: Number(c.bounce_rate) || 0,
                status: c.status || 'unknown',
                date: c.date || ''
            }));

            // insights
            if (!Array.isArray(out.insights)) out.insights = [];

            return out;
        },

        async loadWorldMap() {
            if (this.mapLoaded) return true;
            if (!window.ccspmailer_admin || !ccspmailer_admin.ccspmailer_map_worldurl) {
                console.warn('Map URL is not defined in ccspmailer_admin - geo chart will be limited');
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

        // ==================== DUMMY DATA ====================
        getDummyData() {
            return {
                kpis: [
                    { key: 'sent', label: 'Emails Sent', displayValue: '34562', change: 12.3, trend: 'up', comparison: 'vs last period', icon: 'fas fa-paper-plane', iconColor: '#4f6ef7', bgColor: 'rgba(79,110,247,0.12)', tooltip: 'Total emails sent in the selected period', sparkline: [820,932,901,1034,1290,1330,1320,1450,1500,1380,1520,1600,1550,1480,1620,1700,1680,1750,1820,1900,1850,1780,1920,2000,1950,2050,2100,2150,2200,2300] },
                    { key: 'delivered', label: 'Delivery Rate', displayValue: '97', change: 0.5, trend: 'up', comparison: 'vs last period', icon: 'fas fa-check-circle', iconColor: '#22c55e', bgColor: 'rgba(34,197,94,0.12)', tooltip: 'Percentage of emails successfully delivered', sparkline: [96,96,97,97,96,97,97,97,97,97,98,97,97,97,98,97,97,98,97,97,98,97,98,97,97,98,98,97,97,97] },
                    { key: 'opens', label: 'Open Rate', displayValue: '24.7', change: -2.1, trend: 'down', comparison: 'vs last period', icon: 'fas fa-envelope-open', iconColor: '#f59e0b', bgColor: 'rgba(245,158,11,0.12)', tooltip: 'Percentage of delivered emails that were opened', sparkline: [28,27,26,26,25,25,26,25,24,25,24,24,25,24,24,24,25,24,25,25,24,24,25,24,25,24,25,24,25,24] },
                    { key: 'clicks', label: 'Click Rate', displayValue: '4.8', change: 0.8, trend: 'up', comparison: 'vs last period', icon: 'fas fa-mouse-pointer', iconColor: '#8b5cf6', bgColor: 'rgba(139,92,246,0.12)', tooltip: 'Percentage of opened emails that received a click', sparkline: [3.8,3.9,4.0,4.1,4.0,4.2,4.3,4.2,4.4,4.5,4.4,4.6,4.5,4.7,4.6,4.8,4.7,4.6,4.8,4.9,4.8,4.7,4.9,4.8,4.7,4.8,4.9,4.8,4.7,4.8] },
                    { key: 'bounces', label: 'Bounce Rate', displayValue: '2.7', change: -0.3, trend: 'down', comparison: 'vs last period', icon: 'fas fa-exclamation-triangle', iconColor: '#ef4444', bgColor: 'rgba(239,68,68,0.12)', tooltip: 'Percentage of emails that could not be delivered', sparkline: [3.9,3.5,3.2,3.0,3.1,2.9,2.7,2.8,2.6,2.7,2.5,2.7,2.9,2.6,2.4,2.7,2.8,2.5,2.7,2.6,2.4,2.7,2.5,2.6,2.7,2.5,2.4,2.7,2.6,2.7] }
                ],
                trends: {
                    dates: Array.from({ length: 30 }, (_, i) => { const d = new Date(); d.setDate(d.getDate() - (29 - i)); return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }); }),
                    sent: [820,932,901,1034,1290,1330,1320,1450,1500,1380,1520,1600,1550,1480,1620,1700,1680,1750,1820,1900,1850,1780,1920,2000,1950,2050,2100,2150,2200,2300],
                    delivered: [798,910,879,1010,1260,1300,1290,1415,1465,1350,1485,1565,1515,1445,1580,1655,1640,1708,1778,1855,1805,1735,1875,1950,1902,2000,2048,2096,2146,2245],
                    opened: [197,225,216,258,318,327,324,356,369,340,374,393,381,364,399,418,411,430,447,466,453,436,472,492,479,503,515,528,541,566],
                    clicked: [38,43,42,50,62,63,62,68,71,65,72,75,73,70,76,80,79,82,85,89,87,84,91,94,92,96,99,102,105,110],
                    delivery_rate: [97,97,98,98,97,98,97,97,98,98,98,98,98,97,98,98,98,98,98,98,98,97,98,98,98,98,98,98,98,97],
                    open_rate: [24,25,24,25,25,25,24,25,25,25,25,25,25,25,25,25,25,25,25,25,25,25,25,25,25,25,25,25,25,25],
                    click_rate: [4.6,4.7,4.7,4.8,4.9,4.8,4.8,4.8,4.8,4.8,4.8,4.8,4.8,4.8,4.8,4.8,4.8,4.8,4.8,4.8,4.8,4.8,4.9,4.8,4.8,4.8,4.9,4.9,4.9,4.8],
                    bounce_rate: [3.9,3.5,3.2,3.0,3.1,2.9,2.7,2.8,2.6,2.7,2.5,2.7,2.9,2.6,2.4,2.7,2.8,2.5,2.7,2.6,2.4,2.7,2.5,2.6,2.7,2.5,2.4,2.7,2.6,2.7]
                },
                funnel: [
                    { name: 'Sent', value: 34562 },
                    { name: 'Delivered', value: 33629 },
                    { name: 'Opened', value: 8296 },
                    { name: 'Clicked', value: 1659 },
                    { name: 'Converted', value: 412 }
                ],
                devices: [
                    { name: 'Desktop', value: 52 },
                    { name: 'Mobile', value: 38 },
                    { name: 'Tablet', value: 10 }
                ],
                dayPerformance: {
                    days: ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
                    openRates: [22.4, 28.1, 25.3, 24.8, 23.1, 17.5, 14.9],
                    clickRates: [4.2, 5.8, 4.9, 4.7, 4.3, 3.1, 2.6]
                },
                retention: {
                    dates: Array.from({ length: 30 }, (_, i) => { const d = new Date(); d.setDate(d.getDate() - (29 - i)); return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }); }),
                    unsubscribes: [12, 15, 11, 18, 14, 10, 9, 16, 19, 12, 15, 13, 11, 14, 17, 20, 15, 12, 14, 11, 13, 10, 9, 12, 14, 16, 11, 10, 13, 12],
                    complaints: [2, 3, 1, 4, 2, 1, 0, 3, 2, 1, 4, 2, 3, 1, 2, 3, 4, 2, 1, 0, 2, 1, 1, 3, 2, 4, 1, 0, 2, 1],
                    hardBounces: [5, 6, 4, 8, 5, 3, 4, 7, 6, 5, 8, 4, 5, 6, 7, 9, 5, 4, 6, 3, 5, 4, 4, 6, 5, 7, 3, 2, 5, 4]
                },
                heatmap: {
                    hours: ['12a', '1a', '2a', '3a', '4a', '5a', '6a', '7a', '8a', '9a', '10a', '11a', '12p', '1p', '2p', '3p', '4p', '5p', '6p', '7p', '8p', '9p', '10p', '11p'],
                    days: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                    data: (function() {
                        let data = [];
                        for (let i = 0; i < 7; i++) {
                            for (let j = 0; j < 24; j++) {
                                let val = Math.floor(Math.random() * 5);
                                if (i < 5 && j > 6 && j < 18) val += Math.floor(Math.random() * 35) + 15;
                                if (i >= 5 && j > 9 && j < 14) val += Math.floor(Math.random() * 20) + 10;
                                data.push([j, i, val]);
                            }
                        }
                        return data;
                    })()
                },
                geo: [
                    { city: 'New York', country: 'United States', coord: [-74.006, 40.7128], opens: 1200, clicks: 300 },
                    { city: 'London', country: 'United Kingdom', coord: [-0.1276, 51.5074], opens: 950, clicks: 240 },
                    { city: 'Sydney', country: 'Australia', coord: [151.2093, -33.8688], opens: 700, clicks: 190 }
                ],
                campaigns: [
                    { id:1, name:'Welcome Series', subject:'{"ab_test":true,"subjects":[{"text":"Welcome to our platform!","percentage":100}]}', sent:5200, delivered:5100, opened:1428, clicked:312, bounced:100, open_rate:28.0, click_rate:6.1, bounce_rate:1.9, status:'completed', date:'2024-01-15' },
                    { id:2, name:'January Newsletter', subject:'{"ab_test":true,"subjects":[{"text":"Monthly updates and tips","percentage":100}]}', sent:8400, delivered:8150, opened:1956, clicked:391, bounced:250, open_rate:24.0, click_rate:4.8, bounce_rate:3.0, status:'completed', date:'2024-01-12' },
                    { id:3, name:'Product Launch', subject:'{"ab_test":true,"subjects":[{"text":"Introducing our new feature","percentage":100}]}', sent:6800, delivered:6650, opened:1729, clicked:356, bounced:150, open_rate:26.0, click_rate:5.4, bounce_rate:2.2, status:'processing', date:'2024-01-10' },
                    { id:4, name:'Re-engagement', subject:'{"ab_test":true,"subjects":[{"text":"We miss you! Come back","percentage":100}]}', sent:0, delivered:0, opened:0, clicked:0, bounced:0, open_rate:0, click_rate:0, bounce_rate:0, status:'draft', date:'' }
                ],
                insights: [
                    { type: 'success', icon: 'fas fa-check-circle', title: 'Email performance is stable', description: 'Your latest campaign metrics are consistent. Continue optimizing subject lines and segmentation.', action: 'Create campaign' },
                    { type: 'warning', icon: 'fas fa-chart-line', title: 'Open Rate Declining', description: 'Open rate decreased by 2.1% compared to the previous period. Consider A/B testing subject lines to improve engagement.', action: 'Create A/B Test' }
                ]
            };
        },

        // ==================== CHART HELPERS ====================
        chartTextColor() { return this.isDark ? '#a0a3b5' : '#6b6e82'; },
        chartAxisColor() { return this.isDark ? '#2d3148' : '#e4e7ed'; },
        chartSplitColor() { return this.isDark ? '#222538' : '#f0f2f5'; },
        chartTooltipBg() { return this.isDark ? 'rgba(26,29,46,0.95)' : 'rgba(255,255,255,0.96)'; },
        chartTooltipBorder() { return this.isDark ? '#2d3148' : '#e4e7ed'; },
        chartTooltipText() { return this.isDark ? '#e4e6f0' : '#1a1a2e'; },

        parseSubject(subject) {
            if (!subject) return '';
            try {
                const parsed = JSON.parse(subject);
                if (parsed && parsed.subjects && Array.isArray(parsed.subjects)) {
                    return parsed.subjects.map(s => s.text || '').join(' | ');
                }
            } catch (e) {
                return subject;
            }
            return subject;
        },

        formatKpiValue(kpi) {
            if (!kpi || kpi.displayValue == null) return '0';
            const val = String(kpi.displayValue);
            const rateKeys = ['delivered', 'opens', 'clicks', 'bounces'];
            if (rateKeys.includes(kpi.key) && !val.includes('%')) {
                return val + '%';
            }
            return val;
        },

        // ==================== CHART INITIALIZATION ====================
        initCharts() {
            if (this.trendData && Array.isArray(this.trendData.dates) && this.trendData.dates.length > 0) {
                this.initTrendChart();
            } else if (this.trendChartInstance) {
                this.trendChartInstance.clear();
            }

            if (Array.isArray(this.funnelData) && this.funnelData.length > 0) {
                this.initFunnelChart();
            } else if (this.funnelChartInstance) {
                this.funnelChartInstance.clear();
            }

            if (Array.isArray(this.deviceData) && this.deviceData.length > 0) {
                this.initDeviceChart();
            } else if (this.deviceChartInstance) {
                this.deviceChartInstance.clear();
            }

            if (this.dayData && Array.isArray(this.dayData.days) && this.dayData.days.length > 0) {
                this.initDayChart();
            } else if (this.dayChartInstance) {
                this.dayChartInstance.clear();
            }

            if (this.retentionData && Array.isArray(this.retentionData.dates) && this.retentionData.dates.length > 0) {
                this.initRetentionChart();
            } else if (this.retentionChartInstance) {
                this.retentionChartInstance.clear();
            }

            if (this.heatmapData && Array.isArray(this.heatmapData.data) && this.heatmapData.data.length > 0) {
                this.initHeatmapChart();
            } else if (this.heatmapChartInstance) {
                this.heatmapChartInstance.clear();
            }
        },

        updateTrendChart() {
            try {
                if (!this.trendChartInstance) { this.initTrendChart(); }
                if (!this.trendChartInstance) return;

                const d = this.trendData || {};
                const dates = Array.isArray(d.dates) ? d.dates : [];
                const n = dates.length;
                if (n === 0) return;

                const sent = this.padArray(d.sent, n);
                const delivered = this.padArray(d.delivered, n);
                const opened = this.padArray(d.opened, n);
                const clicked = this.padArray(d.clicked, n);

                const mode = this.trendMode || 'all';
                const colorMap = { Sent: '#4f6ef7', Delivered: '#22c55e', Opened: '#f59e0b', Clicked: '#8b5cf6' };
                const series = [];

                const addSeries = (name, data) => {
                    series.push({
                        name,
                        type: 'line',
                        data,
                        smooth: true,
                        symbol: 'circle',
                        symbolSize: 6,
                        showSymbol: false,
                        lineStyle: { width: 2.5, color: colorMap[name] },
                        itemStyle: { color: colorMap[name] },
                        areaStyle: {
                            color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                                { offset: 0, color: colorMap[name] + '30' },
                                { offset: 1, color: colorMap[name] + '02' }
                            ])
                        }
                    });
                };

                if (mode === 'sent' || mode === 'all') addSeries('Sent', sent);
                if (mode === 'delivered' || mode === 'all') addSeries('Delivered', delivered);
                if (mode === 'opened' || mode === 'all') addSeries('Opened', opened);
                if (mode === 'all') addSeries('Clicked', clicked);

                const option = {
                    backgroundColor: 'transparent',
                    tooltip: {
                        trigger: 'axis',
                        backgroundColor: this.chartTooltipBg(),
                        borderColor: this.chartTooltipBorder(),
                        textStyle: { color: this.chartTooltipText(), fontSize: 12 },
                        axisPointer: { type: 'shadow', shadowStyle: { color: 'rgba(79,110,247,0.08)' } }
                    },
                    legend: {
                        data: series.map(s => s.name),
                        bottom: 0,
                        textStyle: { color: this.chartTextColor(), fontSize: 12 },
                        icon: 'roundRect',
                        itemWidth: 12,
                        itemHeight: 12
                    },
                    grid: { left: '3%', right: '3%', top: '5%', bottom: '15%', containLabel: true },
                    xAxis: {
                        type: 'category',
                        data: dates,
                        boundaryGap: false,
                        axisLine: { lineStyle: { color: this.chartAxisColor() } },
                        axisLabel: { color: this.chartTextColor(), fontSize: 11 },
                        axisTick: { show: false }
                    },
                    yAxis: {
                        type: 'value',
                        axisLine: { show: false },
                        axisTick: { show: false },
                        axisLabel: { color: this.chartTextColor(), fontSize: 11 },
                        splitLine: { lineStyle: { color: this.chartSplitColor(), type: 'dashed' } }
                    },
                    series
                };

                this.trendChartInstance.setOption(option, { notMerge: true });
                this.trendChartInstance.resize();
            } catch (err) {
                console.warn('updateTrendChart failed', err);
            }
        },

        initTrendChart() {
            try {
                const el = this.$refs.trendChartEl;
                if (!el) return;
                if (!this.trendChartInstance) this.trendChartInstance = echarts.init(el);
                this.updateTrendChart();
            } catch (err) {
                console.warn('initTrendChart error', err);
            }
        },

        initFunnelChart() {
            try {
                const el = this.$refs.funnelChartEl;
                if (!el) return;
                if (!this.funnelChartInstance) this.funnelChartInstance = echarts.init(el);

                const data = Array.isArray(this.funnelData) ? this.funnelData : [];
                if (data.length === 0) { this.funnelChartInstance.clear(); return; }

                const colors = ['#4f6ef7', '#22c55e', '#f59e0b', '#8b5cf6', '#ef4444'];
                const values = data.map(i => Number(i.value || 0));
                const maxVal = Math.max(1, ...values);

                const option = {
                    backgroundColor: 'transparent',
                    tooltip: {
                        trigger: 'item',
                        backgroundColor: this.chartTooltipBg(),
                        borderColor: this.chartTooltipBorder(),
                        textStyle: { color: this.chartTooltipText(), fontSize: 12 },
                        formatter: '{b}: {c}'
                    },
                    series: [{
                        type: 'funnel',
                        left: '10%',
                        top: 20,
                        bottom: 20,
                        width: '80%',
                        min: 0,
                        max: maxVal,
                        gap: 2,
                        label: {
                            show: true,
                            position: 'inside',
                            color: '#fff',
                            fontWeight: 'bold',
                            fontSize: 13
                        },
                        itemStyle: {
                            borderColor: '#fff',
                            borderWidth: 1
                        },
                        data: data.map((i, idx) => ({
                            name: i.name,
                            value: Number(i.value || 0),
                            itemStyle: { color: colors[idx % colors.length] }
                        }))
                    }]
                };

                this.funnelChartInstance.setOption(option, { notMerge: true });
                this.funnelChartInstance.resize();
            } catch (err) {
                console.warn('initFunnelChart error', err);
            }
        },

        initDeviceChart() {
            try {
                const el = this.$refs.deviceChartEl;
                if (!el) return;
                if (!this.deviceChartInstance) this.deviceChartInstance = echarts.init(el);

                const data = Array.isArray(this.deviceData)
                    ? this.deviceData.map(i => ({ name: i.name || 'Unknown', value: Number(i.value || 0) }))
                    : [];
                if (data.length === 0) { this.deviceChartInstance.clear(); return; }

                const colors = ['#4f6ef7', '#22c55e', '#f59e0b', '#8b5cf6', '#ef4444'];

                const option = {
                    backgroundColor: 'transparent',
                    tooltip: {
                        trigger: 'item',
                        backgroundColor: this.chartTooltipBg(),
                        borderColor: this.chartTooltipBorder(),
                        textStyle: { color: this.chartTooltipText(), fontSize: 12 },
                        formatter: '{b}: {c} ({d}%)'
                    },
                    legend: {
                        bottom: 0,
                        textStyle: { color: this.chartTextColor(), fontSize: 12 },
                        icon: 'circle'
                    },
                    color: colors,
                    series: [{
                        name: 'Devices',
                        type: 'pie',
                        radius: ['40%', '70%'],
                        center: ['50%', '45%'],
                        avoidLabelOverlap: false,
                        label: {
                            show: true,
                            formatter: '{d}%',
                            color: this.chartTextColor(),
                            fontSize: 12
                        },
                        emphasis: {
                            label: { show: true, fontSize: 14, fontWeight: 'bold' }
                        },
                        data
                    }]
                };

                this.deviceChartInstance.setOption(option, { notMerge: true });
                this.deviceChartInstance.resize();
            } catch (err) {
                console.warn('initDeviceChart error', err);
            }
        },

        initDayChart() {
            try {
                const el = this.$refs.dayChartEl;
                if (!el) return;
                if (!this.dayChartInstance) this.dayChartInstance = echarts.init(el);

                const days = Array.isArray(this.dayData.days) ? this.dayData.days : [];
                if (days.length === 0) { this.dayChartInstance.clear(); return; }

                const openRates = this.padArray(this.dayData.openRates, days.length);
                const clickRates = this.padArray(this.dayData.clickRates, days.length);

                const option = {
                    backgroundColor: 'transparent',
                    tooltip: {
                        trigger: 'axis',
                        backgroundColor: this.chartTooltipBg(),
                        borderColor: this.chartTooltipBorder(),
                        textStyle: { color: this.chartTooltipText(), fontSize: 12 },
                        axisPointer: { type: 'shadow', shadowStyle: { color: 'rgba(79,110,247,0.08)' } }
                    },
                    legend: {
                        data: ['Open Rate', 'Click Rate'],
                        bottom: 0,
                        textStyle: { color: this.chartTextColor(), fontSize: 12 },
                        icon: 'roundRect',
                        itemWidth: 12,
                        itemHeight: 12
                    },
                    grid: { left: '3%', right: '3%', top: '5%', bottom: '15%', containLabel: true },
                    xAxis: {
                        type: 'category',
                        data: days,
                        axisLine: { lineStyle: { color: this.chartAxisColor() } },
                        axisLabel: { color: this.chartTextColor(), fontSize: 11 },
                        axisTick: { show: false }
                    },
                    yAxis: {
                        type: 'value',
                        axisLine: { show: false },
                        axisTick: { show: false },
                        axisLabel: { color: this.chartTextColor(), fontSize: 11, formatter: '{value}%' },
                        splitLine: { lineStyle: { color: this.chartSplitColor(), type: 'dashed' } }
                    },
                    series: [
                        {
                            name: 'Open Rate',
                            type: 'bar',
                            data: openRates,
                            barWidth: '30%',
                            itemStyle: {
                                color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                                    { offset: 0, color: '#4f6ef7' },
                                    { offset: 1, color: '#4f6ef780' }
                                ]),
                                borderRadius: [4, 4, 0, 0]
                            }
                        },
                        {
                            name: 'Click Rate',
                            type: 'bar',
                            data: clickRates,
                            barWidth: '30%',
                            itemStyle: {
                                color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                                    { offset: 0, color: '#8b5cf6' },
                                    { offset: 1, color: '#8b5cf680' }
                                ]),
                                borderRadius: [4, 4, 0, 0]
                            }
                        }
                    ]
                };

                this.dayChartInstance.setOption(option, { notMerge: true });
                this.dayChartInstance.resize();
            } catch (err) {
                console.warn('initDayChart error', err);
            }
        },

        initRetentionChart() {
            try {
                const el = this.$refs.retentionChartEl;
                if (!el) return;
                if (!this.retentionChartInstance) this.retentionChartInstance = echarts.init(el);

                const dates = Array.isArray(this.retentionData.dates) ? this.retentionData.dates : [];
                if (dates.length === 0) { this.retentionChartInstance.clear(); return; }

                const unsub = this.padArray(this.retentionData.unsubscribes, dates.length);
                const complaints = this.padArray(this.retentionData.complaints, dates.length);
                const hardBounces = this.padArray(this.retentionData.hardBounces, dates.length);

                const colorMap = { 'Unsubscribes': '#ef4444', 'Complaints': '#f59e0b', 'Hard Bounces': '#8b5cf6' };

                const addLine = (name, data) => ({
                    name,
                    type: 'line',
                    data,
                    smooth: true,
                    symbol: 'circle',
                    symbolSize: 5,
                    showSymbol: false,
                    lineStyle: { width: 2, color: colorMap[name] },
                    itemStyle: { color: colorMap[name] },
                    areaStyle: {
                        color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                            { offset: 0, color: colorMap[name] + '25' },
                            { offset: 1, color: colorMap[name] + '02' }
                        ])
                    }
                });

                const option = {
                    backgroundColor: 'transparent',
                    tooltip: {
                        trigger: 'axis',
                        backgroundColor: this.chartTooltipBg(),
                        borderColor: this.chartTooltipBorder(),
                        textStyle: { color: this.chartTooltipText(), fontSize: 12 }
                    },
                    legend: {
                        data: ['Unsubscribes', 'Complaints', 'Hard Bounces'],
                        bottom: 0,
                        textStyle: { color: this.chartTextColor(), fontSize: 11 },
                        icon: 'roundRect',
                        itemWidth: 10,
                        itemHeight: 10
                    },
                    grid: { left: '3%', right: '3%', top: '5%', bottom: '15%', containLabel: true },
                    xAxis: {
                        type: 'category',
                        data: dates,
                        boundaryGap: false,
                        axisLine: { lineStyle: { color: this.chartAxisColor() } },
                        axisLabel: { color: this.chartTextColor(), fontSize: 10 },
                        axisTick: { show: false }
                    },
                    yAxis: {
                        type: 'value',
                        axisLine: { show: false },
                        axisTick: { show: false },
                        axisLabel: { color: this.chartTextColor(), fontSize: 11 },
                        splitLine: { lineStyle: { color: this.chartSplitColor(), type: 'dashed' } }
                    },
                    series: [
                        addLine('Unsubscribes', unsub),
                        addLine('Complaints', complaints),
                        addLine('Hard Bounces', hardBounces)
                    ]
                };

                this.retentionChartInstance.setOption(option, { notMerge: true });
                this.retentionChartInstance.resize();
            } catch (err) {
                console.warn('initRetentionChart error', err);
            }
        },

        initHeatmapChart() {
            try {
                const el = this.$refs.heatmapChartEl;
                if (!el) return;
                if (!this.heatmapChartInstance) this.heatmapChartInstance = echarts.init(el);

                const heat = this.heatmapData || { hours: [], days: [], data: [] };
                const hours = Array.isArray(heat.hours) ? heat.hours : [];
                const days = Array.isArray(heat.days) ? heat.days : [];
                const data = Array.isArray(heat.data) ? heat.data : [];

                if (hours.length === 0 || days.length === 0 || data.length === 0) {
                    this.heatmapChartInstance.clear();
                    return;
                }

                const maxVal = Math.max(1, ...data.map(d => d[2]));

                const option = {
                    backgroundColor: 'transparent',
                    tooltip: {
                        position: 'top',
                        backgroundColor: this.chartTooltipBg(),
                        borderColor: this.chartTooltipBorder(),
                        textStyle: { color: this.chartTooltipText(), fontSize: 12 },
                        formatter: (params) => {
                            const hourLabel = hours[params.value[0]] || params.value[0];
                            const dayLabel = days[params.value[1]] || params.value[1];
                            return `${dayLabel} ${hourLabel}<br/>Engagement: <strong>${params.value[2]}</strong>`;
                        }
                    },
                    grid: { left: '3%', right: '5%', top: '5%', bottom: '15%', containLabel: true },
                    xAxis: {
                        type: 'category',
                        data: hours,
                        splitArea: { show: true },
                        axisLine: { lineStyle: { color: this.chartAxisColor() } },
                        axisLabel: { color: this.chartTextColor(), fontSize: 10 },
                        axisTick: { show: false }
                    },
                    yAxis: {
                        type: 'category',
                        data: days,
                        splitArea: { show: true },
                        axisLine: { lineStyle: { color: this.chartAxisColor() } },
                        axisLabel: { color: this.chartTextColor(), fontSize: 11 },
                        axisTick: { show: false }
                    },
                    visualMap: {
                        min: 0,
                        max: maxVal,
                        calculable: true,
                        orient: 'horizontal',
                        left: 'center',
                        bottom: 0,
                        textStyle: { color: this.chartTextColor(), fontSize: 11 },
                        inRange: { color: ['#e0e7ff', '#4f6ef7', '#8b5cf6', '#ef4444'] }
                    },
                    series: [{
                        name: 'Engagement',
                        type: 'heatmap',
                        data: data,
                        label: { show: false },
                        emphasis: {
                            itemStyle: { shadowBlur: 10, shadowColor: 'rgba(0, 0, 0, 0.5)' }
                        }
                    }]
                };

                this.heatmapChartInstance.setOption(option, { notMerge: true });
                this.heatmapChartInstance.resize();
            } catch (err) {
                console.warn('initHeatmapChart error', err);
            }
        },

        initGeoChart() {
            try {
                const el = this.$refs.geoChartEl;
                if (!el) return;
                if (!this.geoChartInstance) this.geoChartInstance = echarts.init(el);

                if (!this.mapLoaded) {
                    this.geoChartInstance.setOption({
                        title: {
                            text: 'Map data unavailable',
                            subtext: 'World map could not be loaded',
                            left: 'center',
                            top: 'center',
                            textStyle: { color: this.chartTextColor(), fontSize: 14 },
                            subtextStyle: { color: this.chartTextColor(), fontSize: 12 }
                        }
                    }, true);
                    return;
                }

                this.updateGeoChart();
            } catch (err) {
                console.warn('initGeoChart error', err);
            }
        },

        updateGeoChart() {
            if (!this.geoChartInstance) { this.initGeoChart(); return; }
            if (!this.mapLoaded) return;

            const data = Array.isArray(this.geoData) ? this.geoData : [];
            if (data.length === 0) {
                this.geoChartInstance.setOption({
                    title: {
                        text: 'No geographic data available',
                        left: 'center',
                        top: 'center',
                        textStyle: { color: this.chartTextColor(), fontSize: 14 }
                    }
                }, true);
                return;
            }

            const mode = this.mapMode;
            let symbolSizeVal, color;

            if (mode === 'opens') {
                color = '#4f6ef7';
                symbolSizeVal = (val) => Math.max(6, Math.sqrt(Number(val[2]) || 0) / 2);
            } else if (mode === 'clicks') {
                color = '#22c55e';
                symbolSizeVal = (val) => Math.max(6, Math.sqrt(Number(val[3]) || 0) / 2);
            } else {
                color = '#8b5cf6';
                symbolSizeVal = (val) => Math.max(6, Math.sqrt((Number(val[2]) || 0) + (Number(val[3]) || 0)) / 2.5);
            }

            const seriesData = data.map(item => ({
                name: item.city || item.country || 'Unknown',
                value: [
                    Number(item.coords[0]) || 0,
                    Number(item.coords[1]) || 0,
                    Number(item.opens) || 0,
                    Number(item.clicks) || 0,
                    item.country || ''
                ]
            }));

            const option = {
                backgroundColor: 'transparent',
                tooltip: {
                    trigger: 'item',
                    backgroundColor: this.chartTooltipBg(),
                    borderColor: this.chartTooltipBorder(),
                    textStyle: { color: this.chartTooltipText(), fontSize: 12 },
                    formatter: (params) => {
                        if (params.seriesType === 'effectScatter' && params.data) {
                            const v = params.data.value;
                            return `<strong>${params.data.name}</strong>${v[4] ? ', ' + v[4] : ''}<br/>
                                    Opens: <strong>${v[2]}</strong><br/>
                                    Clicks: <strong>${v[3]}</strong>`;
                        } else if (params.componentType === 'geo') {
                            const country = params.name;
                            if (!country) return '';
                            const cities = data.filter(c => c.country === country);
                            if (cities.length === 0) return country;

                            let totalOpens = 0, totalClicks = 0;
                            let cityList = '<div style="max-height: 150px; overflow-y: auto; margin-top: 5px; padding-top: 5px; border-top: 1px solid rgba(128,128,128,0.3);">';
                            cities.forEach(c => {
                                totalOpens += c.opens;
                                totalClicks += c.clicks;
                                cityList += `<div style="margin-bottom: 4px;">${c.city}: <strong>${c.opens}</strong> opens, <strong>${c.clicks}</strong> clicks</div>`;
                            });
                            cityList += '</div>';

                            return `<strong>${country}</strong><br/>
                                    Total Opens: <strong>${totalOpens}</strong><br/>
                                    Total Clicks: <strong>${totalClicks}</strong>${cityList}`;
                        }
                        return params.name || '';
                    }
                },
                geo: {
                    map: 'world',
                    roam: true,
                    zoom: 1.2,
                    center: [10, 20],
                    scaleLimit: { min: 1, max: 10 },
                    itemStyle: {
                        areaColor: this.isDark ? '#222538' : '#e0e7ff',
                        borderColor: this.isDark ? '#2d3148' : '#ffffff',
                        borderWidth: 0.5
                    },
                    emphasis: {
                        itemStyle: {
                            areaColor: this.isDark ? '#3a3f5c' : '#c7d2fe',
                            borderColor: '#4f6ef7'
                        },
                        label: { show: false }
                    }
                },
                series: [{
                    name: 'Interactions',
                    type: 'effectScatter',
                    coordinateSystem: 'geo',
                    data: seriesData,
                    symbolSize: symbolSizeVal,
                    rippleEffect: { brushType: 'stroke', scale: 3 },
                    itemStyle: {
                        color: color,
                        shadowBlur: 10,
                        shadowColor: 'rgba(0, 0, 0, 0.3)'
                    },
                    zlevel: 2
                }]
            };

            this.geoChartInstance.setOption(option, true);
            this.geoChartInstance.resize();
        },

        handleMapZoom(type) {
            if (!this.geoChartInstance) return;

            if (type === 'reset') {
                this.updateGeoChart();
            } else {
                const zoomFactor = type === 'in' ? 1.3 : 0.7;
                this.geoChartInstance.dispatchAction({
                    type: 'geoRoam',
                    zoom: zoomFactor
                });
            }
        },

        initSparklines() {
            this.sparklineInstances.forEach(s => { try { s && s.dispose(); } catch(e) {} });
            this.sparklineInstances = [];

            if (!Array.isArray(this.kpis)) return;

            this.kpis.forEach((kpi, index) => {
                const el = this.sparklineRefs[index];
                if (!el) return;

                const sparkData = Array.isArray(kpi.sparkline) ? kpi.sparkline : [];
                if (sparkData.length === 0) return;

                try {
                    const chart = echarts.init(el);
                    chart.setOption({
                        grid: { left: 0, right: 0, top: 2, bottom: 2 },
                        xAxis: {
                            type: 'category',
                            show: false,
                            boundaryGap: false,
                            data: sparkData.map((_, i) => i)
                        },
                        yAxis: {
                            type: 'value',
                            show: false,
                            min: 'dataMin',
                            max: 'dataMax'
                        },
                        series: [{
                            type: 'line',
                            showSymbol: false,
                            data: sparkData,
                            lineStyle: { width: 1.8, color: kpi.iconColor },
                            areaStyle: {
                                color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                                    { offset: 0, color: kpi.iconColor + '40' },
                                    { offset: 1, color: kpi.iconColor + '05' }
                                ])
                            },
                            smooth: true
                        }],
                        animation: true,
                        animationDuration: 600
                    });
                    this.sparklineInstances.push(chart);
                } catch (err) {
                    console.warn('Sparkline init error for KPI', kpi.key, err);
                    this.sparklineInstances.push(null);
                }
            });
        },

        disposeCharts() {
            const instances = [
                'trendChartInstance', 'funnelChartInstance', 'deviceChartInstance',
                'dayChartInstance', 'retentionChartInstance', 'heatmapChartInstance', 'geoChartInstance'
            ];
            instances.forEach(k => {
                try {
                    const inst = this[k];
                    if (inst && inst.dispose) inst.dispose();
                } catch (e) {
                    console.warn('disposeCharts error for', k, e);
                }
                this[k] = null;
            });

            this.sparklineInstances.forEach(s => {
                try { s && s.dispose(); } catch(e) {}
            });
            this.sparklineInstances = [];
        },

        handleResize() {
            const safeResize = inst => {
                if (!inst) return;
                const dom = inst.getDom();
                if (!dom || !dom.isConnected) return; // Prevent resize error if DOM is hidden
                try { 
                    inst.resize(); 
                } catch (e) { 
                    /* silent */ 
                }
            };
            safeResize(this.trendChartInstance);
            safeResize(this.funnelChartInstance);
            safeResize(this.deviceChartInstance);
            safeResize(this.dayChartInstance);
            safeResize(this.retentionChartInstance);
            safeResize(this.heatmapChartInstance);
            safeResize(this.geoChartInstance);
            this.sparklineInstances.forEach(s => safeResize(s));
        },

        setupResizeObserver() {
            if (this.resizeObserver) this.resizeObserver.disconnect();
            const wrapper = this.$el;
            if (wrapper) {
                this.resizeObserver = new ResizeObserver(() => {
                    this.handleResize();
                });
                this.resizeObserver.observe(wrapper);
            }
        },

        // ==================== UTILITY METHODS ====================
        formatNumber(n) {
            if (n == null) return '0';
            return Number(n).toLocaleString('en-US');
        },

        statusTagType(status) {
            const map = {
                completed: 'success',
                processing: 'warning',
                draft: 'info',
                sent: 'success',
                scheduled: 'warning'
            };
            return map[status] || 'info';
        },

        getTrendClass(kpi) {
            if (kpi.key === 'bounces') {
                return kpi.trend === 'down' ? 'cprptem_trend_good' : 'cprptem_trend_bad';
            }
            return kpi.trend === 'up' ? 'cprptem_trend_good' : 'cprptem_trend_bad';
        },

        getRateClass(val, prop) {
            val = Number(val) || 0;
            if (prop === 'bounce_rate') return val > 5 ? 'cprptem_rate_bad' : val > 2 ? 'cprptem_rate_warn' : 'cprptem_rate_good';
            if (prop === 'open_rate') return val > 25 ? 'cprptem_rate_good' : val > 15 ? 'cprptem_rate_warn' : 'cprptem_rate_bad';
            if (prop === 'click_rate') return val > 5 ? 'cprptem_rate_good' : val > 2 ? 'cprptem_rate_warn' : 'cprptem_rate_bad';
            return '';
        },

        // ==================== EVENT HANDLERS ====================
        onFilterChange() {
            this.tablePage = 1;
            this.fetchData();
        },

        refreshData() {
            this.refreshing = true;
            this.fetchData();
            setTimeout(() => { this.refreshing = false; }, 1000);
        },

        retryFetch() {
            this.hasError = false;
            this.isEmpty = false;
            this.fetchData();
        },

        resetFilters() {
            this.filters.dateRange = [];
            this.filters.campaign = '';
            this.filters.status = '';
            this.fetchData();
        },

        onSortChange({ prop, order }) {
            this.sortProp = prop;
            this.sortOrder = order;
        },

        toggleColumn(prop) {
            const idx = this.visibleColumns.indexOf(prop);
            if (idx > -1) {
                if (this.visibleColumns.length > 3) {
                    this.visibleColumns.splice(idx, 1);
                }
            } else {
                this.visibleColumns.push(prop);
            }
        },

        openDrawer(row) {
            this.drawerData = row;
            this.drawerVisible = true;
        },

        handleRowAction(cmd, row) {
            if (cmd === 'view') {
                this.openDrawer(row);
            } else if (cmd === 'duplicate') {
                ElNotification.success('Campaign "' + row.name + '" duplicated');
            } else if (cmd === 'delete') {
                ElNotification.warning('Campaign "' + row.name + '" deleted');
            }
        },

        handleExport(cmd) {
            ElNotification.success('Exporting report as ' + cmd.toUpperCase() + '...');
        },

        handleInsightAction(insight) {
            ElNotification.info('Action: ' + insight.action);
        }
    }
};

export default EmailReport;