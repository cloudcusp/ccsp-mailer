/**
 * CCSP CRM Analytics Dashboard
 * Vue 3 + Element Plus + ECharts
 * Light Theme Version
 */
import { createApp, ref, reactive, computed, onMounted, watch, nextTick } from 'vue';
import ElementPlus,{ElNotification, ElLoading, ElSkeleton, ElMessage, ElMessageBox} from 'element-plus';
import * as echarts from 'echarts';

    // ============ CONFIGURATION ============
    const USE_REAL_DATA = true; // Toggle between real and dummy data
    const AJAX_NONCE = ccspmailer_admin?.nonce || '';
    const AJAX_URL = ccspmailer_admin?.ajax_url || '';

    // console.log('Analytics Dashboard Config - Using Real Data:', USE_REAL_DATA);
    // console.log('Analytics page AJAX URL:', AJAX_URL);
    // console.log('Analytics page AJAX Nonce:', AJAX_NONCE ? 'Available - Ajax Nonce: ' + AJAX_NONCE : 'Missing');

    // Color palette - Modern Light Theme
    const COLORS = {
        primary: '#0d9488', // Teal
        secondary: '#6366f1', // Indigo
        accent: '#f59e0b', // Amber
        danger: '#ef4444', // Red
        success: '#10b981', // Emerald
        info: '#3b82f6', // Blue
        purple: '#8b5cf6', // Violet
        pink: '#ec4899', // Pink
        cyan: '#06b6d4', // Cyan
        lime: '#84cc16', // Lime
        bg: '#f8fafc',
        card: '#ffffff',
        cardHover: '#f1f5f9',
        border: '#e2e8f0',
        text: '#0f172a',
        textMuted: '#64748b'
    };

    // Chart color gradients (Hex format for ECharts)
    const GRADIENTS = {
        primary: ['#0d9488', '#14b8a6'],
        secondary: ['#6366f1', '#818cf8'],
        accent: ['#f59e0b', '#fbbf24'],
        info: ['#3b82f6', '#60a5fa'],
        purple: ['#8b5cf6', '#a78bfa'],
        pink: ['#ec4899', '#f472b6']
    };

    // ============ AJAX HELPER FUNCTIONS ============

    const makeAjaxRequest = async (action, data = {}) => {
        try {
            const formData = new FormData();
            formData.append('action', 'ccspmailer_admin_action');
            formData.append('admin_action', action);
            formData.append('nonce', AJAX_NONCE);
            
            Object.keys(data).forEach(key => {
                formData.append(key, typeof data[key] === 'string' ? data[key] : JSON.stringify(data[key]));
            });

            const response = await fetch(AJAX_URL, {
                method: 'POST',
                body: formData
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const result = await response.json();
            
            if (!result.success) {
                throw new Error(result.data?.message || 'Unknown error');
            }

            return result.data;
        } catch (error) {
            console.error(`AJAX Error (${action}):`, error);
            throw error;
        }
    };

    // ============ ADD THESE NEW FUNCTIONS FOR SPARKLINE DATA ============

    /**
     * Fetch real sparkline data for summary cards
     * Each card gets the last 30 days of trend data
     */
    const fetchRealSparklineData = async (metric_type) => {
        try {
            const data = await makeAjaxRequest('ccspmailer_get_sparkline_data', {
                metric_type: metric_type,
                days: 30
            });
            
            if (!data || !data.values || data.values.length === 0) {
                console.warn(`No sparkline data for ${metric_type}`);
                return generateDummySparklineData(30);
            }
            
            return data.values; // Array of 30 numeric values
        } catch (error) {
            console.error(`Error fetching ${metric_type} sparkline:`, error);
            return generateDummySparklineData(30);
        }
    };

    /**
     * Generate dummy sparkline data (only when USE_REAL_DATA = false)
     */
    const generateDummySparklineData = (length) => {
        const data = [];
        let sum = 0;
        for (let i = 0; i < length; i++) {
            const value = Math.floor(Math.random() * (100 - 10 + 1)) + 10;
            sum += value;
            data.push(sum);
        }
        return data;
    };

    // ============ END SPARKLINE DATA FUNCTIONS ============

    // Dummy data generator
    const generateDateRange = (days) => {
        const dates = [];
        const today = new Date();
        for (let i = days - 1; i >= 0; i--) {
            const date = new Date(today);
            date.setDate(date.getDate() - i);
            dates.push(date.toISOString().split('T')[0]);
        }
        return dates;
    };

    const generateRandomData = (length, min, max, cumulative = false) => {
        const data = [];
        let sum = 0;
        for (let i = 0; i < length; i++) {
            const value = Math.floor(Math.random() * (max - min + 1)) + min;
            sum += value;
            data.push(cumulative ? sum : value);
        }
        return data;
    };

    // ============ REAL DATA FETCHING FUNCTIONS ============
    const fetchRealAnalyticsData = async (endpoint, params = {}) => {
        try {
            let data = {};

            switch(endpoint) {
                case 'summary':
                    data = await makeAjaxRequest('ccspmailer_get_analytics_summary', params);
                    return data;
                

                case 'geoLocation':
                    data = await makeAjaxRequest('ccspmailer_get_geo_location_data', {
                        metric_type: params.metric_type || 'subscribers'
                    });
                    return data;

                case 'deviceBreakdown':
                    data = await makeAjaxRequest('ccspmailer_get_device_breakdown_data', {
                        filter_type: params.filter_type || 'all'
                    });
                    return data;    


                case 'subscriberGrowth':
                    data = await makeAjaxRequest('ccspmailer_get_subscriber_growth', {
                        days: params.days || 30
                    });
                    return data;
                
                case 'emailSending':
                    data = await makeAjaxRequest('ccspmailer_get_email_sending_stats', {
                        days: params.days || 30
                    });
                    return data;
                
                case 'emailOpens':
                    data = await makeAjaxRequest('ccspmailer_get_email_opens_stats', {
                        days: params.days || 30
                    });
                    return data;
                
                case 'emailClicks':
                    data = await makeAjaxRequest('ccspmailer_get_email_clicks_stats', {
                        days: params.days || 30
                    });
                    return data;
                
                case 'databaseStats':
                    data = await makeAjaxRequest('ccspmailer_get_database_stats');
                    return data;
                
                case 'activityLog':
                    data = await makeAjaxRequest('ccspmailer_get_activity_logs_dashboard', {
                        limit: params.limit || 60
                    });
                    return data;

                    
                
                default:
                    return {};
            }
        } catch (error) {
            console.error('Error fetching real data:', error);
            ElNotification({
                title: 'Data Fetch Error',
                message: error.message,
                type: 'error',
                position: 'bottom-right',
                duration: 3000
            });
            throw error;
        }
    };

    // ============ DUMMY DATA GENERATOR (Original) ============
    const fetchAnalyticsData = async (endpoint, params = {}) => {
        await new Promise(resolve => setTimeout(resolve, 300 + Math.random() * 500));
        
        const days = params.days || 30;
        const dates = generateDateRange(days);
        
        switch(endpoint) {
            case 'summary':
                return {
                    totalSubscribers: { value: 24847, change: 12.5, trend: 'up' },
                    activeCampaigns: { value: 34, change: 8.2, trend: 'up' },
                    emailsSent: { value: 156420, change: 23.1, trend: 'up' },
                    avgOpenRate: { value: 42.8, change: -2.4, trend: 'down' },
                    clickRate: { value: 18.6, change: 5.7, trend: 'up' },
                    revenue: { value: 89420, change: 15.3, trend: 'up' }
                };
            
            case 'subscriberGrowth':
                return {
                    dates: dates,
                    newSubscribers: generateRandomData(days, 50, 200),
                    cumulative: generateRandomData(days, 50, 200, true),
                    unsubscribes: generateRandomData(days, 5, 30)
                };
            
            case 'emailSending':
                return {
                    dates: dates,
                    sent: generateRandomData(days, 500, 2000),
                    cumulative: generateRandomData(days, 500, 2000, true),
                    delivered: generateRandomData(days, 450, 1900),
                    bounced: generateRandomData(days, 10, 50)
                };
            
            case 'emailOpens':
                return {
                    dates: dates,
                    opens: generateRandomData(days, 100, 500),
                    cumulative: generateRandomData(days, 100, 500, true),
                    uniqueOpens: generateRandomData(days, 80, 400)
                };
            
            case 'emailClicks':
                return {
                    dates: dates,
                    clicks: generateRandomData(days, 30, 150),
                    cumulative: generateRandomData(days, 30, 150, true),
                    uniqueClicks: generateRandomData(days, 25, 120)
                };
            
            case 'databaseStats':
                return [
                    { table: 'subscribers', records: 24847, size: '45.2 MB', growth: '+2.3%', status: 'healthy' },
                    { table: 'campaigns', records: 342, size: '12.8 MB', growth: '+5.1%', status: 'healthy' },
                    { table: 'email_logs', records: 892451, size: '234.5 MB', growth: '+12.4%', status: 'warning' },
                    { table: 'click_tracks', records: 45678, size: '28.3 MB', growth: '+8.7%', status: 'healthy' },
                    { table: 'unsubscribes', records: 1245, size: '2.1 MB', growth: '+1.2%', status: 'healthy' },
                    { table: 'bounces', records: 892, size: '1.4 MB', growth: '+0.8%', status: 'healthy' }
                ];
            


            case 'activityLog':
                    const activities = [
                        { 
                            type: 'email', 
                            action: 'Campaign sent', 
                            user: 'John Doe', 
                            details: 'Summer Sale Newsletter', 
                            status: 'success', 
                            timestamp: '2024-01-15 14:32:00',
                            metadata: JSON.stringify({
                                campaign_id: 33,
                                queued_count: 2450,
                                schedule_type: 'immediate',
                                ab_test_subjects_count: 1,
                                recipients_total: 2450,
                                sent_successfully: 2448,
                                failed_count: 2,
                                open_rate: '42.8%'
                            })
                        },
                        { 
                            type: 'subscriber', 
                            action: 'Bulk import', 
                            user: 'Jane Smith', 
                            details: '1,234 subscribers imported', 
                            status: 'success', 
                            timestamp: '2024-01-15 13:45:00',
                            metadata: JSON.stringify({
                                import_batch_id: 'IMP_001',
                                total_imported: 1234,
                                duplicate_skipped: 45,
                                invalid_emails: 12,
                                import_source: 'CSV File',
                                processing_time_seconds: 28
                            })
                        },
                        { 
                            type: 'campaign', 
                            action: 'Campaign created', 
                            user: 'Mike Johnson', 
                            details: 'Product Launch Series', 
                            status: 'info', 
                            timestamp: '2024-01-15 12:20:00',
                            metadata: JSON.stringify({
                                campaign_id: 34,
                                campaign_type: 'automation',
                                template_id: 5,
                                list_count: 3,
                                tag_count: 2
                            })
                        },
                        { 
                            type: 'system', 
                            action: 'API integration', 
                            user: 'System', 
                            details: 'Webhook configured', 
                            status: 'info', 
                            timestamp: '2024-01-15 11:55:00',
                            metadata: JSON.stringify({
                                webhook_id: 'WH_123456',
                                event_type: 'subscriber.created',
                                endpoint: 'https://example.com/webhook',
                                retries: 3,
                                active: true
                            })
                        },
                        { 
                            type: 'subscriber', 
                            action: 'Unsubscribe', 
                            user: 'Auto', 
                            details: 'user@example.com unsubscribed', 
                            status: 'warning', 
                            timestamp: '2024-01-15 11:30:00',
                            metadata: JSON.stringify({
                                subscriber_id: 5432,
                                email: 'user@example.com',
                                unsubscribe_method: 'link_click',
                                campaign_id: 32,
                                list_id: 2
                            })
                        },
                        { 
                            type: 'email', 
                            action: 'Bounce detected', 
                            user: 'System', 
                            details: 'bounce@example.com - Hard bounce', 
                            status: 'error', 
                            timestamp: '2024-01-15 10:45:00',
                            metadata: JSON.stringify({
                                bounce_type: 'hard',
                                subscriber_id: 1234,
                                bounce_code: '550',
                                bounce_reason: 'Mailbox does not exist',
                                campaign_id: 31
                            })
                        }
                    ];
                    
                    const allActivities = [...activities];
                    for (let i = 0; i < 50; i++) {
                        const template = activities[i % activities.length];
                        const newDate = new Date(template.timestamp);
                        newDate.setDate(newDate.getDate() - Math.floor(i / 10));
                        allActivities.push({
                            ...template,
                            timestamp: newDate.toISOString().replace('T', ' ').slice(0, 19)
                        });
                    }
                    return allActivities;
                
            case 'geoLocation':
                 return [
                        // Major cities with high activity
                        { latitude: 40.7128, longitude: -74.0060, city: 'New York', country: 'USA', count: 2500, count_detail: { active: 2300, pending: 150, unsubscribed: 50 } },
                        { latitude: 51.5074, longitude: -0.1278, city: 'London', country: 'UK', count: 1800, count_detail: { active: 1600, pending: 150, unsubscribed: 50 } },
                        { latitude: 48.8566, longitude: 2.3522, city: 'Paris', country: 'France', count: 1500, count_detail: { active: 1350, pending: 120, unsubscribed: 30 } },
                        { latitude: 35.6762, longitude: 139.6503, city: 'Tokyo', country: 'Japan', count: 1200, count_detail: { active: 1050, pending: 100, unsubscribed: 50 } },
                        { latitude: -33.8688, longitude: 151.2093, city: 'Sydney', country: 'Australia', count: 950, count_detail: { active: 850, pending: 80, unsubscribed: 20 } },
                        { latitude: 37.7749, longitude: -122.4194, city: 'San Francisco', country: 'USA', count: 1100, count_detail: { active: 980, pending: 80, unsubscribed: 40 } }
                    ];
            case 'deviceBreakdown':
                return {
                    'Desktop': {
                        total: 6500,
                        details: { 'Windows': 4200, 'MacOS': 1800, 'Linux': 500 }
                    },
                    'Mobile': {
                        total: 8200,
                        details: { 'iOS': 4500, 'Android': 3700 }
                    },
                    'Tablet': {
                        total: 2100,
                        details: { 'iPad': 1400, 'Android Tablet': 700 }
                    },
                    'SmartTV': {
                        total: 300,
                        details: { 'Samsung': 150, 'LG': 100, 'Other': 50 }
                    },
                    'Bot': {
                        total: 450,
                        details: { 'Google': 200, 'Facebook': 150, 'Other': 100 }
                    }
                };
            
            default:
                return {};
        }
    };

    // Summary Card Component
    
    const SummaryCard = {
        props: ['data', 'icon', 'title', 'color', 'prefix', 'suffix'],
        template: `
            <div class="csspreport-summary-card" :style="{ '--card-color': color }">
                <div class="csspreport-card-glow"></div>
                <div class="csspreport-card-content">
                    <div class="csspreport-card-icon">
                        <i :class="icon"></i>
                    </div>
                    <div class="csspreport-card-info">
                        <span class="csspreport-card-title">{{ title }}</span>
                        <div class="csspreport-card-value">
                            <span class="prefix" v-if="prefix">{{ prefix }}</span>
                            <span class="value">{{ formattedValue }}</span>
                            <span class="suffix" v-if="suffix">{{ suffix }}</span>
                        </div>
                        <div class="csspreport-card-change" :class="trendClass">
                            <i :class="trendIcon"></i>
                            <span>{{ Math.abs(data.change) }}%</span>
                            <span class="change-label">vs last period</span>
                        </div>
                    </div>
                </div>
                <div class="csspreport-card-sparkline">
                    <canvas ref="sparklineCanvas"></canvas>
                </div>
            </div>
        `,
        setup(props) {
            const sparklineCanvas = ref(null);
            const sparklineData = ref([]);
            const isLoadingSparkline = ref(USE_REAL_DATA); // Show loading state for real data
            
            const formattedValue = computed(() => {
                const val = props.data.value;
                if (val >= 1000000) return (val / 1000000).toFixed(1) + 'M';
                if (val >= 1000) return (val / 1000).toFixed(1) + 'K';
                return val.toLocaleString();
            });
            
            const trendClass = computed(() => ({
                'trend-up': props.data.trend === 'up',
                'trend-down': props.data.trend === 'down'
            }));
            
            const trendIcon = computed(() => 
                props.data.trend === 'up' ? 'fas fa-arrow-up' : 'fas fa-arrow-down'
            );

            /**
             * Draw sparkline chart on canvas
             */
            const drawSparkline = (data) => {
                if (!sparklineCanvas.value || !data || data.length === 0) {
                    console.warn('Cannot draw sparkline: missing canvas or data');
                    return;
                }

                const ctx = sparklineCanvas.value.getContext('2d');
                const width = sparklineCanvas.value.offsetWidth;
                const height = sparklineCanvas.value.offsetHeight;
                
                sparklineCanvas.value.width = width * 2;
                sparklineCanvas.value.height = height * 2;
                ctx.scale(2, 2);
                
                const max = Math.max(...data);
                const min = Math.min(...data);
                const range = max - min || 1;
                const step = width / (data.length - 1 || 1);
                
                // Draw line
                ctx.beginPath();
                ctx.moveTo(0, height - ((data[0] - min) / range) * height);
                data.forEach((val, i) => {
                    ctx.lineTo(i * step, height - ((val - min) / range) * height);
                });
                ctx.strokeStyle = props.color;
                ctx.lineWidth = 2;
                ctx.stroke();
                
                // Draw fill
                ctx.lineTo(width, height);
                ctx.lineTo(0, height);
                ctx.closePath();
                const gradient = ctx.createLinearGradient(0, 0, 0, height);
                gradient.addColorStop(0, props.color + '40');
                gradient.addColorStop(1, props.color + '00');
                ctx.fillStyle = gradient;
                ctx.fill();
            };

            /**
             * Load sparkline data based on title
             */
            const loadSparklineData = async () => {
                isLoadingSparkline.value = true;
                
                try {
                    // Map title to metric type
                    let metric_type = 'total_subscribers';
                    if (props.title.includes('Subscriber')) metric_type = 'total_subscribers';
                    else if (props.title.includes('Campaign')) metric_type = 'active_campaigns';
                    else if (props.title.includes('Sent')) metric_type = 'emails_sent';
                    else if (props.title.includes('Open')) metric_type = 'open_rate';
                    else if (props.title.includes('Click')) metric_type = 'click_rate';
                    
                    if (USE_REAL_DATA) {
                        // Fetch real data from AJAX
                        sparklineData.value = await fetchRealSparklineData(metric_type);
                    } else {
                        // Generate dummy data
                        sparklineData.value = generateDummySparklineData(30);
                    }
                    
                    // Draw after data is loaded
                    await nextTick();
                    drawSparkline(sparklineData.value);
                } catch (error) {
                    console.error('Error loading sparkline data:', error);
                    // Fallback to dummy data
                    if (!USE_REAL_DATA) {
                        sparklineData.value = generateDummySparklineData(30);
                        drawSparkline(sparklineData.value);
                    }
                } finally {
                    isLoadingSparkline.value = false;
                }
            };
            
            onMounted(() => {
                loadSparklineData();
            });
            
            return { 
                sparklineCanvas, 
                formattedValue, 
                trendClass, 
                trendIcon,
                sparklineData,
                isLoadingSparkline
            };
        }
    };

    // Chart Card Component
    const ChartCard = {
        props: ['title', 'loading'],
        template: `
            <div class="csspreport-chart-card">
                <div class="csspreport-chart-header">
                    <h3 class="csspreport-chart-title">
                        <i class="fas fa-chart-line csspreport-chart-title-icon"></i>
                        {{ title }}
                    </h3>
                    <div class="csspreport-chart-actions">
                        <el-date-picker
                            v-model="dateRange"
                            type="daterange"
                            size="small"
                            :shortcuts="dateShortcuts"
                            range-separator="To"
                            start-placeholder="Start"
                            end-placeholder="End"
                            @change="onDateChange"
                        />
                    </div>
                </div>
                <div class="csspreport-chart-body" v-loading="loading">
                    <div ref="chartContainer" class="csspreport-chart-container"></div>
                </div>
                <div class="csspreport-chart-footer">
                    <slot name="footer"></slot>
                </div>
            </div>
        `,
        setup(props, { emit }) {
            const dateRange = ref(null);
            const chartContainer = ref(null);
            let chartInstance = null;
            
            const dateShortcuts = [
                { text: 'Last 7 days', value: () => {
                    const end = new Date();
                    const start = new Date();
                    start.setTime(start.getTime() - 7 * 24 * 3600 * 1000);
                    return [start, end];
                }},
                { text: 'Last 30 days', value: () => {
                    const end = new Date();
                    const start = new Date();
                    start.setTime(start.getTime() - 30 * 24 * 3600 * 1000);
                    return [start, end];
                }},
                { text: 'Last 90 days', value: () => {
                    const end = new Date();
                    const start = new Date();
                    start.setTime(start.getTime() - 90 * 24 * 3600 * 1000);
                    return [start, end];
                }}
            ];
            
            const onDateChange = (val) => {
                if (val) {
                    const days = Math.ceil((val[1] - val[0]) / (1000 * 60 * 60 * 24));
                    emit('date-change', days);
                }
            };
            
            const initChart = (options) => {
                if (chartContainer.value) {
                    if (chartInstance) {
                        chartInstance.dispose();
                    }
                    chartInstance = echarts.init(chartContainer.value);
                    chartInstance.setOption(options);
                    
                    window.addEventListener('resize', () => {
                        chartInstance && chartInstance.resize();
                    });
                }
            };
            
            const updateChart = (options) => {
                if (chartInstance) {
                    chartInstance.setOption(options, true);
                }
            };
            
            const resizeChart = () => {
                if (chartInstance) {
                    chartInstance.resize();
                }
            };
            
            return { dateRange, chartContainer, dateShortcuts, onDateChange, initChart, updateChart, resizeChart };
        }
    };

    // GEO LOCATION CHART COMPONENT
    
    const GeoLocationChart = {
        props: ['title', 'loading'],
        template: `
            <div class="csspreport-chart-card csspreport-geo-chart-card">
                <div class="csspreport-chart-header">
                    <h3 class="csspreport-chart-title">
                        <i class="fas fa-globe csspreport-chart-title-icon"></i>
                        {{ title }}
                    </h3>
                    <div class="csspreport-chart-actions" style="display: flex; align-items: center; gap: 8px;">
                         <!-- Reset Button for map -->
                        <el-button 
                            v-if="viewMode === 'map'" 
                            size="small" 
                            @click="resetMap"
                            class="reset-map-btn">
                            <i class="fas fa-redo"></i> Reset
                        </el-button>

                        <!-- View Toggle Button -->
                        <el-button-group style="display: flex; align-items: center;">
                            <el-button 
                                :type="viewMode === 'map' ? 'primary' : 'default'" 
                                size="small" 
                                @click="switchView('map')"
                                class="view-toggle-btn">
                                <i class="fas fa-map"></i> Map
                            </el-button>
                            <el-button 
                                :type="viewMode === 'bar' ? 'primary' : 'default'" 
                                size="small" 
                                @click="switchView('bar')"
                                class="view-toggle-btn">
                                <i class="fas fa-chart-bar"></i> Chart
                            </el-button>
                        </el-button-group>

                        <!-- Status Filter -->
                        <el-select 
                            v-model="selectedStatus" 
                            size="tiny" 
                            @change="onStatusChange" 
                            style="max-width: 150px; "
                            class="csspreport-geo-status-select">
                            <el-option label="All" value="all" />
                            <el-option label="Active" value="active" />
                            <el-option label="Pending" value="pending" />
                            <el-option label="Unsubscribed" value="unsubscribed" />
                            <el-option label="Bounced" value="bounced" />
                            <el-option label="Complained" value="complained" />
                        </el-select>

                        <!-- Date Range Picker -->
                        <el-select 
                            v-model="selectedDays" 
                            size="tiny" 
                            @change="onDaysChange"
                            style="max-width: 150px; "
                            class="csspreport-geo-days-select">
                            <el-option label="Last 7 days" :value="7" />
                            <el-option label="Last 30 days" :value="30" />
                            <el-option label="Last 90 days" :value="90" />
                            <el-option label="Last 6 months" :value="180" />
                            <el-option label="All time" :value="999" />
                        </el-select>

                       
                    </div>
                </div>

                <div class="csspreport-chart-body" v-loading="loading">
                    <!-- Map View -->
                    <div v-show="viewMode === 'map'" ref="geoContainer" class="csspreport-geo-container"></div>
                    
                    <!-- Bar Chart View -->
                    <div v-show="viewMode === 'bar'" ref="barContainer" class="csspreport-bar-container"></div>
                </div>

                <div class="csspreport-chart-footer" v-if="viewMode === 'map'">
                    <div class="csspreport-geo-legend">
                        <span class="csspreport-geo-legend-item">
                            <span class="csspreport-geo-dot" style="background: radial-gradient(circle, #0d9488 0%, #0d9488 30%, transparent 70%);"></span>
                            High Activity (100+)
                        </span>
                        <span class="csspreport-geo-legend-item">
                            <span class="csspreport-geo-dot" style="background: radial-gradient(circle, #14b8a6 0%, #14b8a6 30%, transparent 70%);"></span>
                            Medium Activity (20-99)
                        </span>
                        <span class="csspreport-geo-legend-item">
                            <span class="csspreport-geo-dot" style="background: radial-gradient(circle, #7dd3c0 0%, #7dd3c0 30%, transparent 70%);"></span>
                            Low Activity (1-19)
                        </span>
                    </div>
                </div>
            </div>
        `,
        setup(props, { emit }) {
            const geoContainer = ref(null);
            const barContainer = ref(null);
            const selectedStatus = ref('active');
            const selectedDays = ref(30);
            const viewMode = ref('map');
            let geoChartInstance = null;
            let barChartInstance = null;
            let worldMapData = null;
            let cachedGeoData = null;

            const switchView = async (newMode) => {
                viewMode.value = newMode;
                await nextTick();
                
                if (newMode === 'map') {
                    if (geoChartInstance) {
                        geoChartInstance.resize();
                    } else if (cachedGeoData && worldMapData) {
                        initGeoChart(cachedGeoData);
                    }
                } else if (newMode === 'bar') {
                    if (barChartInstance) {
                        barChartInstance.resize();
                    } else if (cachedGeoData) {
                        initBarChart(cachedGeoData);
                    }
                }
            };

            const onStatusChange = () => {
                loadGeoData();
            };

            const onDaysChange = () => {
                loadGeoData();
            };

            const resetMap = () => {
                if (geoChartInstance) {
                    geoChartInstance.dispatchAction({
                        type: 'restore'
                    });
                }
            };

            const loadWorldMap = async () => {
                try {
                    const response = await fetch(ccspmailer_admin.ccspmailer_map_worldurl);
                    worldMapData = await response.json();
                    echarts.registerMap('world', worldMapData);
                    return true;
                } catch (error) {
                    console.error('Error loading world map:', error);
                    return false;
                }
            };

            const loadGeoData = async () => {
                try {
                    cachedGeoData = await makeAjaxRequest('ccspmailer_get_geo_location_data', {
                        status: selectedStatus.value,
                        days: selectedDays.value
                    });

                    await nextTick();
                    
                    if (viewMode.value === 'map') {
                        initGeoChart(cachedGeoData);
                    } else {
                        initBarChart(cachedGeoData);
                    }
                } catch (error) {
                    console.error('Error fetching geo data:', error);
                    ElNotification({
                        title: 'Error',
                        message: 'Failed to load geographic data',
                        type: 'error'
                    });
                }
            };

            const initGeoChart = (geoData) => {
                if (!geoContainer.value) {
                    console.warn('Geo container not found');
                    return;
                }

                if (!worldMapData) {
                    console.warn('World map data not loaded');
                    return;
                }

                if (geoChartInstance) {
                    geoChartInstance.dispose();
                }

                try {
                    geoChartInstance = echarts.init(geoContainer.value);

                    // Prepare scatter data with all necessary information
                    const validData = (geoData.locations || []).filter(item =>
                        item && Array.isArray(item.value) && item.value.length >= 3
                    );

                    const scatterData = validData.map(item => ({
                        name: item.name || 'Unknown',
                        value: item.value
                    }));

                    const getSize = (val) => {
                        const count = val[2] || 0;
                        return count > 100 ? 20 : count > 20 ? 12 : 6;
                    };

                    const getColor = (val) => {
                        const count = val[2] || 0;
                        return count > 100 ? '#0d9488' : count > 20 ? '#14b8a6' : '#7dd3c0';
                    };

                    const option = {
                        backgroundColor: 'transparent',

                        tooltip: {
                            trigger: 'item',
                            confine: true,
                            backgroundColor: '#ffffff',
                            borderColor: '#cbd5e1',
                            borderWidth: 1,
                            textStyle: { 
                                color: '#0f172a',
                                fontSize: 11
                            },
                            padding: [12, 16],
                            boxShadow: '0 4px 16px rgba(0, 0, 0, 0.12)',
                            
                            formatter: (params) => {
                                if (!params.value) return '';

                                const data = params.value;
                                const city = data[3] || 'Unknown City';
                                const state = data[4] || '';
                                const country = data[5] || 'Unknown';
                                const count = data[2] || 0;

                                const countryBreakdown = (geoData.country_breakdown || [])
                                    .find(c => c.country === country);

                                const cities = countryBreakdown ? countryBreakdown.cities : [];

                                const statusColors = {
                                    active: '#10b981',
                                    pending: '#f59e0b',
                                    unsubscribed: '#ef4444',
                                    bounced: '#f97316',
                                    complained: '#84cc16'
                                };

                                let html = `
                                    <div style="
                                        font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;
                                        min-width:280px;
                                        max-width:420px;
                                    ">
                                        <!-- Header -->
                                        <div style="
                                            font-weight:600;
                                            font-size:13px;
                                            color:#0d9488;
                                            margin-bottom:6px;
                                            display:flex;
                                            justify-content:space-between;
                                            align-items:center;
                                            border-bottom:1px solid #e2e8f0;
                                            padding-bottom:4px;
                                        ">
                                            <span>${country}</span>
                                            <span style="font-size:11px;color:#64748b;">
                                                Total: ${(countryBreakdown ? countryBreakdown.total : count).toLocaleString()}
                                            </span>
                                        </div>
                                `;

                                // Status badges
                                if (countryBreakdown) {
                                    html += `<div style="display:flex;flex-wrap:wrap;gap:4px;margin-bottom:6px;">`;

                                    Object.keys(statusColors).forEach(status => {
                                        const value = countryBreakdown[status] || 0;
                                        if (value > 0) {
                                            html += `
                                                <span style="
                                                    background:${statusColors[status]}15;
                                                    color:${statusColors[status]};
                                                    padding:2px 6px;
                                                    border-radius:3px;
                                                    font-size:10px;
                                                    font-weight:600;
                                                    display:inline-flex;
                                                    align-items:center;
                                                    gap:4px;
                                                ">
                                                    ${status.charAt(0).toUpperCase() + status.slice(1)}: ${value}
                                                </span>
                                            `;
                                        }
                                    });

                                    html += `</div>`;
                                }

                                // City badges (NO SCROLL, auto expand)
                                if (cities && Array.isArray(cities) && cities.length > 0) {
                                    const sortedCities = [...cities]
                                        .sort((a, b) => (b.count || 0) - (a.count || 0))
                                        .slice(0, 12); // slightly increased since no scroll

                                    html += `
                                        <div style="
                                            border-top:1px solid #e2e8f0;
                                            padding-top:6px;
                                            display:flex;
                                            flex-wrap:wrap;
                                            gap:4px;
                                        ">
                                    `;

                                    sortedCities.forEach(cityItem => {
                                        const cityPercent = countryBreakdown && countryBreakdown.total > 0
                                            ? ((cityItem.count / countryBreakdown.total) * 100).toFixed(0)
                                            : 0;

                                        html += `
                                            <span style="
                                                background:#f1f5f9;
                                                color:#334155;
                                                padding:2px 6px;
                                                border-radius:3px;
                                                font-size:10px;
                                                font-weight:500;
                                                white-space:nowrap;
                                            ">
                                                ${cityItem.city}${cityItem.state && cityItem.state !== 'N/A' ? ', ' + cityItem.state : ''}
                                                <span style="color:#0d9488;font-weight:600;">
                                                    ${cityItem.count} (${cityPercent}%)
                                                </span>
                                            </span>
                                        `;
                                    });

                                    html += `</div>`;
                                }

                                html += `</div>`;
                                return html;
                            }
                        },

                        geo: {
                            map: 'world',
                            roam: true,
                            zoom: 1.1,
                            scaleLimit: { min: 1, max: 8 },

                            itemStyle: {
                                areaColor: '#f1f5f9',
                                borderColor: '#cbd5e1',
                                borderWidth: 0.5
                            },
                            emphasis: {
                                itemStyle: {
                                    areaColor: '#e2e8f0',
                                    borderColor: '#0d9488',
                                    borderWidth: 1
                                }
                            }
                        },

                        series: [
                            {
                                name: 'Subscribers',
                                type: 'scatter',
                                coordinateSystem: 'geo',
                                data: scatterData,

                                symbolSize: function(val) {
                                    return getSize(val);
                                },

                                itemStyle: {
                                    color: function(params) {
                                        return getColor(params.value);
                                    },
                                    borderColor: '#fff',
                                    borderWidth: 2,
                                    shadowBlur: 15,
                                    shadowColor: function(params) {
                                        return getColor(params.value);
                                    }
                                },

                                emphasis: {
                                    scale: 1.5,
                                    itemStyle: {
                                        borderWidth: 3,
                                        shadowBlur: 25,
                                        shadowOffsetX: 0,
                                        shadowOffsetY: 0
                                    }
                                }
                            },

                            // Ripple effect for top locations
                            {
                                name: 'Top Locations',
                                type: 'effectScatter',
                                coordinateSystem: 'geo',
                                data: scatterData.slice(0, 10),

                                symbolSize: function(val) {
                                    return getSize(val) + 2;
                                },

                                showEffectOn: 'render',

                                rippleEffect: {
                                    brushType: 'stroke',
                                    scale: 3,
                                    period: 6
                                },

                                itemStyle: {
                                    color: '#0d9488',
                                    shadowBlur: 20,
                                    shadowColor: 'rgba(13, 148, 136, 0.8)'
                                },

                                zlevel: 2
                            }
                        ],

                        animationDuration: 1200,
                        animationEasing: 'cubicOut'
                    };

                    geoChartInstance.setOption(option);

                    // Handle window resize
                    let resizeTimer;
                    const handleResize = () => {
                        clearTimeout(resizeTimer);
                        resizeTimer = setTimeout(() => {
                            if (geoChartInstance && !geoChartInstance.isDisposed()) {
                                geoChartInstance.resize();
                            }
                        }, 200);
                    };

                    window.addEventListener('resize', handleResize);

                } catch (error) {
                    console.error('Error initializing geo chart:', error);
                }
            };

            const initBarChart = (geoData) => {
                if (!barContainer.value) {
                    console.warn('Bar container not found');
                    return;
                }

                if (barChartInstance) {
                    barChartInstance.dispose();
                }

                try {
                    barChartInstance = echarts.init(barContainer.value);

                    const countries = (geoData.country_breakdown || [])
                        .sort((a, b) => b.total - a.total)
                        .slice(0, 20);

                    if (countries.length === 0) {
                        barChartInstance.setOption({
                            title: {
                                text: 'No data available',
                                left: 'center',
                                top: 'center'
                            }
                        });
                        return;
                    }

                    // Get all unique cities
                    const citySet = new Set();
                    countries.forEach(country => {
                        if (country.cities) {
                            country.cities.forEach(city => {
                                citySet.add(city.city + '|' + city.state);
                            });
                        }
                    });

                    const uniqueCities = Array.from(citySet).sort();

                    const cityColors = [
                        '#0d9488', '#6366f1', '#f59e0b', '#ef4444', '#10b981',
                        '#06b6d4', '#8b5cf6', '#ec4899', '#f97316', '#3b82f6',
                        '#84cc16', '#14b8a6'
                    ];

                    // Build series
                    const series = uniqueCities.map((cityKey, idx) => {
                        const [cityName, stateName] = cityKey.split('|');
                        const cityData = countries.map(country => {
                            if (country.cities) {
                                const city = country.cities.find(c => c.city === cityName && c.state === stateName);
                                return city ? city.count : 0;
                            }
                            return 0;
                        });

                        return {
                            name: cityName + (stateName && stateName !== 'N/A' ? ', ' + stateName : ''),
                            type: 'bar',
                            stack: 'countries',
                            emphasis: {
                                focus: 'series',
                                itemStyle: {
                                    shadowBlur: 10,
                                    shadowColor: 'rgba(0, 0, 0, 0.3)',
                                    borderWidth: 2,
                                    borderColor: '#fff'
                                }
                            },
                            data: cityData,
                            itemStyle: {
                                color: cityColors[idx % cityColors.length],
                                borderRadius: idx === 0 ? [6, 6, 0, 0] : idx === (uniqueCities.length - 1) ? [0, 0, 6, 6] : 0
                            }
                        };
                    });

                    const option = {
                        backgroundColor: 'transparent',
                        
                        legend: {
                            data: uniqueCities.map(cityKey => {
                                const [cityName, stateName] = cityKey.split('|');
                                return cityName + (stateName && stateName !== 'N/A' ? ', ' + stateName : '');
                            }),
                            bottom: 0,
                            left: 'center',
                            type: 'scroll',
                            orient: 'horizontal',
                            textStyle: {
                                color: '#64748b',
                                fontSize: 11
                            }
                        },

                        tooltip: {
                            trigger: 'axis',
                            axisPointer: { 
                                type: 'shadow',
                                shadowStyle: {
                                    color: 'rgba(13, 148, 136, 0.05)'
                                }
                            },
                            backgroundColor: '#ffffff',
                            borderColor: '#cbd5e1',
                            borderWidth: 1,
                            textStyle: { 
                                color: '#0f172a',
                                fontSize: 11
                            },
                            padding: [12, 16],
                            boxShadow: '0 4px 16px rgba(0, 0, 0, 0.12)',
                            
                            formatter: (params) => {
                                if (!params || params.length === 0) return '';

                                const countryName = params[0]?.axisValue || 'Unknown';

                                const countryData = (geoData.country_breakdown || [])
                                    .find(c => c.country === countryName);

                                if (!countryData) return '';

                                const statusColors = {
                                    active: '#10b981',
                                    pending: '#f59e0b',
                                    unsubscribed: '#ef4444',
                                    bounced: '#f97316',
                                    complained: '#84cc16'
                                };

                                let html = `
                                    <div style="
                                        font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;
                                        min-width:280px;
                                        max-width:420px;
                                    ">
                                        <!-- Header -->
                                        <div style="
                                            font-weight:600;
                                            font-size:13px;
                                            color:#0d9488;
                                            margin-bottom:6px;
                                            display:flex;
                                            justify-content:space-between;
                                            align-items:center;
                                            border-bottom:1px solid #e2e8f0;
                                            padding-bottom:4px;
                                        ">
                                            <span>${countryName}</span>
                                            <span style="font-size:11px;color:#64748b;">
                                                Total: ${countryData.total.toLocaleString()}
                                            </span>
                                        </div>
                                `;

                                // Status badges
                                html += `<div style="display:flex;flex-wrap:wrap;gap:4px;margin-bottom:6px;">`;

                                Object.keys(statusColors).forEach(status => {
                                    const value = countryData[status] || 0;
                                    if (value > 0) {
                                        html += `
                                            <span style="
                                                background:${statusColors[status]}15;
                                                color:${statusColors[status]};
                                                padding:2px 6px;
                                                border-radius:3px;
                                                font-size:10px;
                                                font-weight:600;
                                                display:inline-flex;
                                                align-items:center;
                                            ">
                                                ${status.charAt(0).toUpperCase() + status.slice(1)}: ${value}
                                            </span>
                                        `;
                                    }
                                });

                                html += `</div>`;

                                // City badges (NO SCROLL, auto expand)
                                if (countryData.cities && countryData.cities.length > 0) {
                                    const topCities = [...countryData.cities]
                                        .sort((a, b) => b.count - a.count)
                                        .slice(0, 12);

                                    html += `
                                        <div style="
                                            border-top:1px solid #e2e8f0;
                                            padding-top:6px;
                                            display:flex;
                                            flex-wrap:wrap;
                                            gap:4px;
                                        ">
                                    `;

                                    topCities.forEach(city => {
                                        const cityPercent = countryData.total > 0
                                            ? ((city.count / countryData.total) * 100).toFixed(0)
                                            : 0;

                                        html += `
                                            <span style="
                                                background:#f1f5f9;
                                                color:#334155;
                                                padding:2px 6px;
                                                border-radius:3px;
                                                font-size:10px;
                                                font-weight:500;
                                                white-space:nowrap;
                                            ">
                                                ${city.city}${city.state && city.state !== 'N/A' ? ', ' + city.state : ''}
                                                <span style="color:#0d9488;font-weight:600;">
                                                    ${city.count} (${cityPercent}%)
                                                </span>
                                            </span>
                                        `;
                                    });

                                    html += `</div>`;
                                }

                                html += `</div>`;
                                return html;
                            }
                        },

                        grid: {
                            left: '3%',
                            right: '4%',
                            bottom: '15%',
                            top: '10%',
                            containLabel: true
                        },

                        xAxis: {
                            type: 'category',
                            data: countries.map(c => c.country),
                            axisLine: { lineStyle: { color: '#cbd5e1' } },
                            axisLabel: { 
                                color: '#64748b',
                                rotate: 45,
                                fontSize: 11,
                                interval: 0
                            },
                            splitLine: { show: false }
                        },

                        yAxis: {
                            type: 'value',
                            axisLine: { show: false },
                            axisLabel: { 
                                color: '#64748b',
                                fontSize: 11
                            },
                            splitLine: { 
                                lineStyle: { 
                                    color: '#f1f5f9',
                                    type: 'dashed'
                                } 
                            }
                        },

                        series: series,

                        animationDuration: 1500,
                        animationEasing: 'cubicOut'
                    };

                    barChartInstance.setOption(option);

                    let resizeTimer;
                    const handleResize = () => {
                        clearTimeout(resizeTimer);
                        resizeTimer = setTimeout(() => {
                            if (barChartInstance && !barChartInstance.isDisposed()) {
                                barChartInstance.resize();
                            }
                        }, 200);
                    };

                    window.addEventListener('resize', handleResize);

                } catch (error) {
                    console.error('Error initializing bar chart:', error);
                }
            };

            onMounted(async () => {
                const mapLoaded = await loadWorldMap();
                if (mapLoaded) {
                    await loadGeoData();
                } else {
                    ElNotification({
                        title: 'Warning',
                        message: 'Could not load world map. Please refresh the page.',
                        type: 'warning'
                    });
                }
            });

            return { 
            geoContainer, 
            barContainer,
            selectedStatus,
            selectedDays,
            viewMode,
            switchView,
            onStatusChange,
            onDaysChange,
            resetMap,
            loadGeoData,       // ✅ ADD THIS
            initGeoChart,      // ✅ ADD THIS
            initBarChart,      // ✅ ADD THIS
            loadWorldMap       // ✅ ADD THIS
        };
        }
    };

    // DEVICE BREAKDOWN PIE CHART COMPONENT
    
    const DeviceBreakdownChart = {
        props: ['title', 'loading'],
        template: `
            <div class="csspreport-chart-card csspreport-device-chart-card">
                <div class="csspreport-chart-header">
                    <h3 class="csspreport-chart-title">
                        <i class="fas fa-mobile-alt csspreport-chart-title-icon"></i>
                        {{ title }}
                    </h3>
                    
                </div>

                <div class="csspreport-chart-body" v-loading="loading">
                    <div ref="deviceContainer" class="csspreport-device-container"></div>
                </div>

                <div class="csspreport-chart-footer">
                    <div class="csspreport-device-stats">
                        <span class="stat-item">
                            <i class="fas fa-database"></i>
                            Total Records: <strong>{{ totalRecords }}</strong>
                        </span>
                    </div>
                </div>
            </div>
        `,
        setup(props, { emit }) {
            const deviceContainer = ref(null);
            const selectedMetric = ref('all');
            const selectedDays = ref(30);
            const totalRecords = ref(0);
            let deviceChartInstance = null;

            const onMetricChange = () => {
                loadDeviceData();
            };

            const onDaysChange = () => {
                loadDeviceData();
            };

            const loadDeviceData = async () => {
                try {
                    const data = await makeAjaxRequest('ccspmailer_get_device_breakdown_data', {
                        metric: selectedMetric.value,
                        days: selectedDays.value
                    });

                    totalRecords.value = data.total_records || 0;

                    await nextTick();
                    initDeviceChart(data);
                } catch (error) {
                    console.error('Error fetching device data:', error);
                }
            };

            const initDeviceChart = (chartData) => {
                if (!deviceContainer.value) return;

                if (deviceChartInstance) {
                    deviceChartInstance.dispose();
                }

                deviceChartInstance = echarts.init(deviceContainer.value);

                const innerData = chartData.inner_series || [];
                const outerData = chartData.outer_series || [];
                const legend = chartData.legend || [];
                const deviceCountry = chartData.device_country_matrix || {};

                if (innerData.length === 0) {
                    deviceChartInstance.setOption({
                        title: {
                            text: 'No device data available',
                            left: 'center',
                            top: 'center',
                            textStyle: {
                                color: '#94a3b8',
                                fontSize: 14
                            }
                        }
                    });
                    return;
                }

                // Enhanced tooltip with device-country details
                const formatTooltip = (params) => {
                    if (!params.value) return '';

                    const name = params.name || 'Unknown';
                    const value = params.value || 0;
                    const percent = params.percent || 0;

                    let html = `
                        <div style="
                            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
                            min-width: 200px;
                            padding: 8px 12px;
                        ">
                            <div style="
                                font-weight: 600;
                                color: #0f172a;
                                margin-bottom: 6px;
                                font-size: 13px;
                            ">${name}</div>
                            <div style="
                                display: flex;
                                justify-content: space-between;
                                gap: 12px;
                                padding: 4px 0;
                                border-bottom: 1px solid #e2e8f0;
                                margin-bottom: 6px;
                            ">
                                <span style="color: #64748b; font-size: 12px;">Count:</span>
                                <span style="
                                    font-weight: 600;
                                    color: #0f172a;
                                    font-size: 12px;
                                ">${value.toLocaleString()}</span>
                            </div>
                            <div style="
                                display: flex;
                                justify-content: space-between;
                                gap: 12px;
                                color: #64748b;
                                font-size: 12px;
                            ">
                                <span>Percentage:</span>
                                <span style="font-weight: 500; color: #0f172a;">${percent.toFixed(2)}%</span>
                            </div>
                        </div>
                    `;

                    return html;
                };

                const option = {
                    backgroundColor: '#ffffff',

                    tooltip: {
                        trigger: 'item',
                        confine: true,
                        backgroundColor: '#ffffff',
                        borderColor: '#e2e8f0',
                        borderWidth: 1,
                        textStyle: {
                            color: '#0f172a',
                            fontSize: 12
                        },
                        extraCssText: `
                            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
                            border-radius: 10px;
                        `,
                        formatter: function (params) {
                            if (!params.value) return '';

                            const name = params.name || 'Unknown';
                            const value = params.value || 0;
                            const percent = params.percent || 0;

                            // Split device-country if exists
                            let device = name;
                            let country = '';
                            if (name.includes(' - ')) {
                                const parts = name.split(' - ');
                                device = parts[0];
                                country = parts[1];
                            }

                            return `
                                <div style="
                                    min-width: 220px;
                                    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
                                ">
                                    <div style="
                                        font-weight: 600;
                                        font-size: 13px;
                                        margin-bottom: 8px;
                                        color: #0f172a;
                                    ">
                                        ${device}
                                        ${country ? `<span style="color:#64748b;"> - ${country}</span>` : ''}
                                    </div>

                                    <div style="
                                        display:flex;
                                        justify-content:space-between;
                                        margin-bottom:6px;
                                        font-size:12px;
                                    ">
                                        <span style="color:#64748b;">Count</span>
                                        <span style="font-weight:600;">${value.toLocaleString()}</span>
                                    </div>

                                    <div style="
                                        display:flex;
                                        justify-content:space-between;
                                        margin-bottom:6px;
                                        font-size:12px;
                                    ">
                                        <span style="color:#64748b;">Share</span>
                                        <span style="font-weight:600;">${percent.toFixed(2)}%</span>
                                    </div>

                                    <div style="
                                        height:6px;
                                        background:#f1f5f9;
                                        border-radius:4px;
                                        overflow:hidden;
                                        margin-top:6px;
                                    ">
                                        <div style="
                                            width:${percent}%;
                                            background:#3b82f6;
                                            height:100%;
                                        "></div>
                                    </div>
                                </div>
                            `;
                        }
                    },

                    legend: {
                        type: 'scroll',
                        orient: 'horizontal',
                        bottom: 0,
                        left: 'center',
                        icon: 'circle',
                        itemWidth: 10,
                        itemHeight: 10,
                        itemGap: 16,
                        textStyle: {
                            color: '#475569',
                            fontSize: 11
                        },
                        data: legend
                    },

                    series: [
                        // INNER PIE
                        {
                            name: 'Device Type',
                            type: 'pie',
                            radius: ['0%', '35%'],
                            center: ['50%', '45%'], // centered
                            avoidLabelOverlap: true,
                            label: {
                                position: 'inner',
                                fontSize: 12,
                                fontWeight: 600,
                                color: '#ffffff'
                            },
                            labelLine: { show: false },
                            itemStyle: {
                                borderColor: '#ffffff',
                                borderWidth: 2
                            },
                            emphasis: {
                                scale: true,
                                itemStyle: {
                                    borderWidth: 3,
                                    shadowBlur: 15,
                                    shadowColor: 'rgba(0,0,0,0.15)'
                                }
                            },
                            data: innerData.map(item => ({
                                value: item.value,
                                name: item.name,
                                itemStyle: {
                                    color: item.itemStyle?.color || '#94a3b8'
                                }
                            }))
                        },

                        // OUTER PIE
                        {
                            name: 'Device - Country',
                            type: 'pie',
                            radius: ['42%', '68%'],
                            center: ['50%', '45%'], // centered
                            avoidLabelOverlap: true,
                            label: {
                                show: true,
                                position: 'outside',
                                formatter: function (p) {
                                    if (p.percent < 2) return '';
                                    const parts = p.name.split(' - ');
                                    return `${parts[1] || parts[0]}\n${p.percent.toFixed(1)}%`;
                                },
                                fontSize: 10,
                                color: '#475569',
                                lineHeight: 14
                            },
                            labelLine: {
                                show: true,
                                length: 10,
                                length2: 6,
                                maxSurfaceAngle: 80,
                                lineStyle: {
                                    color: '#cbd5e1',
                                    width: 1
                                }
                            },
                            itemStyle: {
                                borderColor: '#ffffff',
                                borderWidth: 1
                            },
                            emphasis: {
                                scale: true,
                                itemStyle: {
                                    borderWidth: 2,
                                    shadowBlur: 20,
                                    shadowColor: 'rgba(0,0,0,0.15)'
                                }
                            },
                            data: outerData.map(item => ({
                                value: item.value,
                                name: item.name,
                                itemStyle: {
                                    color: item.itemStyle?.color || '#94a3b8'
                                }
                            }))
                        }
                    ],

                    grid: {
                        top: 10,
                        bottom: 70, // space for legend
                        left: 10,
                        right: 10,
                        containLabel: true
                    },

                    animationDuration: 1200,
                    animationEasing: 'cubicOut'
                };

                deviceChartInstance.setOption(option);

                // Handle resize
                let resizeTimer;
                window.addEventListener('resize', () => {
                    clearTimeout(resizeTimer);
                    resizeTimer = setTimeout(() => {
                        deviceChartInstance && deviceChartInstance.resize();
                    }, 200);
                });
            };

            onMounted(() => {
                loadDeviceData();
            });

             return { 
                deviceContainer, 
                selectedMetric,
                selectedDays,
                totalRecords,
                onMetricChange,
                onDaysChange,
                loadDeviceData,
                initDeviceChart
            };
        }
    };



    // INTERACTION NESTED PIE CHART COMPONENT
    const InteractionDeviceBreakdownChart = {
        props: ['title', 'loading'],
        template: `
            <div class="csspreport-chart-card csspreport-interaction-chart-card">
                <div class="csspreport-chart-header">
                    <h3 class="csspreport-chart-title">
                        <i class="fas fa-chart-pie csspreport-chart-title-icon"></i>
                        {{ title }}
                    </h3>
                    
                    <div class="csspreport-chart-actions" style="display: flex; align-items: center; gap: 8px;">
                        <!-- Metric Type Filter -->
                        <el-select 
                            v-model="selectedMetricType" 
                            size="small" 
                            @change="onMetricTypeChange"
                            style="max-width: 150px;"
                            class="csspreport-interaction-metric-select">
                            <el-option label="Opens" value="opens" />
                            <el-option label="Clicks" value="clicks" />
                            <el-option label="Cumulative" value="cumulative" />
                        </el-select>

                        <!-- Date Range Picker -->
                        <el-select 
                            v-model="selectedDays" 
                            size="small" 
                            @change="onDaysChange"
                            style="max-width: 140px;"
                            class="csspreport-interaction-days-select">
                            <el-option label="Last 7 days" :value="7" />
                            <el-option label="Last 30 days" :value="30" />
                            <el-option label="Last 90 days" :value="90" />
                            <el-option label="Last 6 months" :value="180" />
                            <el-option label="All time" :value="999" />
                        </el-select>
                    </div>
                </div>

                <div class="csspreport-chart-body" v-loading="loading">
                    <div ref="deviceInteractionContainer" class="csspreport-device-interaction-container"></div>
                </div>

                <div class="csspreport-chart-footer">
                    <div class="csspreport-interaction-legend">
                        <span class="csspreport-legend-item">
                            <i class="fas fa-circle" style="font-size: 6px; color: #0d9488;"></i>
                            Inner Ring: Device Type
                        </span>
                        <span class="csspreport-legend-item">
                            <i class="fas fa-circle" style="font-size: 6px; color: #6366f1;"></i>
                            Outer Ring: Country Breakdown
                        </span>
                    </div>
                </div>
            </div>
        `,
        setup(props, { emit }) {
            const deviceInteractionContainer = ref(null);
            const selectedMetricType = ref('opens');
            const selectedDays = ref(30);
            let interactionChartInstance = null;

            const onMetricTypeChange = () => {
                loadInteractionData();
            };

            const onDaysChange = () => {
                loadInteractionData();
            };

            const loadInteractionData = async () => {
                try {
                    const data = await makeAjaxRequest('ccspmailer_get_device_clicks_opens_nested', {
                        metric_type: selectedMetricType.value,
                        days: selectedDays.value
                    });

                    await nextTick();
                    initInteractionChart(data);
                } catch (error) {
                    console.error('Error fetching interaction data:', error);
                    ElNotification({
                        title: 'Error',
                        message: 'Failed to load interaction data',
                        type: 'error'
                    });
                }
            };

            const initInteractionChart = (chartData) => {
                if (!deviceInteractionContainer.value) return;

                if (interactionChartInstance) {
                    interactionChartInstance.dispose();
                }

                interactionChartInstance = echarts.init(deviceInteractionContainer.value);

                const innerData = chartData.inner_series || [];
                const outerData = chartData.outer_series || [];
                const legend = chartData.legend || [];

                if (innerData.length === 0) {
                    interactionChartInstance.setOption({
                        title: {
                            text: 'No data available',
                            left: 'center',
                            top: 'center',
                            textStyle: {
                                color: '#94a3b8',
                                fontSize: 14
                            }
                        }
                    });
                    return;
                }

                const option = {
                    backgroundColor: 'transparent',

                    tooltip: {
                        trigger: 'item',
                        confine: true,
                        backgroundColor: '#ffffff',
                        borderColor: '#e2e8f0',
                        borderWidth: 1,
                        textStyle: {
                            color: '#0f172a',
                            fontSize: 12
                        },
                        extraCssText: `
                            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
                            border-radius: 10px;
                        `,
                        formatter: function (params) {
                            if (!params.value) return '';

                            const name = params.name || 'Unknown';
                            const value = params.value || 0;
                            const percent = params.percent || 0;

                            // Get details from matrix for outer ring
                            let details = '';
                            const matrixData = chartData.device_country_matrix[name];
                            if (matrixData) {
                                const cityCount = Object.keys(matrixData.cities || {}).length;
                                details = `
                                    <div style="margin-top: 8px; padding-top: 8px; border-top: 1px solid #f1f5f9; font-size: 11px;">
                                        <div style="color: #64748b; margin-bottom: 4px;">
                                            <strong>Opens:</strong> ${matrixData.opens.toLocaleString()}
                                        </div>
                                        <div style="color: #64748b;">
                                            <strong>Clicks:</strong> ${matrixData.clicks.toLocaleString()}
                                        </div>
                                        <div style="color: #64748b; margin-top: 4px;">
                                            <strong>Cities:</strong> ${cityCount}
                                        </div>
                                    </div>
                                `;
                            }

                            return `
                                <div style="
                                    min-width: 220px;
                                    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
                                ">
                                    <div style="
                                        font-weight: 600;
                                        font-size: 13px;
                                        margin-bottom: 8px;
                                        color: #0f172a;
                                    ">
                                        ${name}
                                    </div>

                                    <div style="
                                        display:flex;
                                        justify-content:space-between;
                                        margin-bottom:6px;
                                        font-size:12px;
                                    ">
                                        <span style="color:#64748b;">Count</span>
                                        <span style="font-weight:600;">${value.toLocaleString()}</span>
                                    </div>

                                    <div style="
                                        display:flex;
                                        justify-content:space-between;
                                        font-size:12px;
                                    ">
                                        <span style="color:#64748b;">Share</span>
                                        <span style="font-weight:600;">${percent.toFixed(2)}%</span>
                                    </div>

                                    <div style="
                                        height:6px;
                                        background:#f1f5f9;
                                        border-radius:4px;
                                        overflow:hidden;
                                        margin-top:6px;
                                    ">
                                        <div style="
                                            width:${percent}%;
                                            background:#0d9488;
                                            height:100%;
                                        "></div>
                                    </div>

                                    ${details}
                                </div>
                            `;
                        }
                    },

                    legend: {
                        type: 'scroll',
                        orient: 'vertical',
                        right: 0,
                        top: 'center',
                        icon: 'circle',
                        itemWidth: 10,
                        itemHeight: 10,
                        itemGap: 12,
                        textStyle: {
                            color: '#475569',
                            fontSize: 11
                        },
                        data: legend
                    },

                    series: [
                        // INNER PIE - Device Type
                        {
                            name: 'Device Type',
                            type: 'pie',
                            radius: ['0%', '30%'],
                            center: ['40%', '50%'],
                            avoidLabelOverlap: true,
                            label: {
                                position: 'inner',
                                fontSize: 11,
                                fontWeight: 600,
                                color: '#ffffff'
                            },
                            labelLine: { show: false },
                            itemStyle: {
                                borderColor: '#ffffff',
                                borderWidth: 2
                            },
                            emphasis: {
                                scale: true,
                                itemStyle: {
                                    borderWidth: 3,
                                    shadowBlur: 15,
                                    shadowColor: 'rgba(0,0,0,0.15)'
                                }
                            },
                            data: innerData.map(item => ({
                                value: item.value,
                                name: item.name,
                                itemStyle: {
                                    color: item.itemStyle?.color || '#94a3b8'
                                }
                            }))
                        },

                        // OUTER PIE - Country Level
                        {
                            name: 'Country Breakdown',
                            type: 'pie',
                            radius: ['36%', '65%'],
                            center: ['40%', '50%'],
                            avoidLabelOverlap: true,
                            label: {
                                show: false,
                                position: 'outside'
                            },
                            labelLine: {
                                show: false
                            },
                            itemStyle: {
                                borderColor: '#ffffff',
                                borderWidth: 1
                            },
                            emphasis: {
                                scale: true,
                                itemStyle: {
                                    borderWidth: 2,
                                    shadowBlur: 20,
                                    shadowColor: 'rgba(0,0,0,0.15)'
                                }
                            },
                            data: outerData.map(item => ({
                                value: item.value,
                                name: item.name,
                                itemStyle: {
                                    color: item.itemStyle?.color || '#94a3b8'
                                }
                            }))
                        }
                    ],

                    grid: {
                        left: 0,
                        right: 100,
                        top: 20,
                        bottom: 20,
                        containLabel: false
                    },

                    animationDuration: 1200,
                    animationEasing: 'cubicOut'
                };

                interactionChartInstance.setOption(option);

                // Handle resize
                let resizeTimer;
                window.addEventListener('resize', () => {
                    clearTimeout(resizeTimer);
                    resizeTimer = setTimeout(() => {
                        interactionChartInstance && interactionChartInstance.resize();
                    }, 200);
                });
            };

            onMounted(() => {
                loadInteractionData();
            });

            return {
                deviceInteractionContainer,
                selectedMetricType,
                selectedDays,
                onMetricTypeChange,
                onDaysChange,
                loadInteractionData
            };
        }
    };

    // GEO INTERACTION MAP COMPONENT
    const GeoInteractionMapChart = {
        props: ['title', 'loading'],
        template: `
            <div class="csspreport-chart-card csspreport-geo-interaction-card">
                <div class="csspreport-chart-header">
                    <h3 class="csspreport-chart-title">
                        <i class="fas fa-globe csspreport-chart-title-icon"></i>
                        {{ title }}
                    </h3>
                    
                    <div class="csspreport-chart-actions" style="display: flex; align-items: center; gap: 8px;">
                        <!-- Reset Button -->
                        <el-button 
                            size="small" 
                            @click="resetMap"
                            class="reset-map-btn">
                            <i class="fas fa-redo"></i> Reset
                        </el-button>

                        <!-- Metric Type Filter -->
                        <el-select 
                            v-model="selectedMetricType" 
                            size="small" 
                            @change="onMetricTypeChange"
                            style="max-width: 150px;"
                            class="csspreport-interaction-metric-select">
                            <el-option label="Opens" value="opens" />
                            <el-option label="Clicks" value="clicks" />
                            <el-option label="Cumulative" value="cumulative" />
                        </el-select>

                        <!-- Date Range Picker -->
                        <el-select 
                            v-model="selectedDays" 
                            size="small" 
                            @change="onDaysChange"
                            style="max-width: 140px;"
                            class="csspreport-interaction-days-select">
                            <el-option label="Last 7 days" :value="7" />
                            <el-option label="Last 30 days" :value="30" />
                            <el-option label="Last 90 days" :value="90" />
                            <el-option label="Last 6 months" :value="180" />
                            <el-option label="All time" :value="999" />
                        </el-select>
                    </div>
                </div>

                <div class="csspreport-chart-body" v-loading="loading">
                    <div ref="geoInteractionContainer" class="csspreport-geo-interaction-container"></div>
                </div>

                <div class="csspreport-chart-footer">
                    <div class="csspreport-geo-interaction-legend">
                        <span class="csspreport-geo-legend-item">
                            <span class="csspreport-geo-dot" style="background: radial-gradient(circle, #0d9488 0%, #0d9488 30%, transparent 70%);"></span>
                            High Activity (100+)
                        </span>
                        <span class="csspreport-geo-legend-item">
                            <span class="csspreport-geo-dot" style="background: radial-gradient(circle, #14b8a6 0%, #14b8a6 30%, transparent 70%);"></span>
                            Medium Activity (20-99)
                        </span>
                        <span class="csspreport-geo-legend-item">
                            <span class="csspreport-geo-dot" style="background: radial-gradient(circle, #7dd3c0 0%, #7dd3c0 30%, transparent 70%);"></span>
                            Low Activity (1-19)
                        </span>
                    </div>
                </div>
            </div>
        `,
        setup(props, { emit }) {
            const geoInteractionContainer = ref(null);
            const selectedMetricType = ref('opens');
            const selectedDays = ref(30);
            let geoInteractionChartInstance = null;
            let worldMapData = null;

            const onMetricTypeChange = () => {
                loadGeoInteractionData();
            };

            const onDaysChange = () => {
                loadGeoInteractionData();
            };

            const resetMap = () => {
                if (geoInteractionChartInstance) {
                    geoInteractionChartInstance.dispatchAction({
                        type: 'geoRoam',
                        geoIndex: 0,
                        zoom: 1.1
                    });
                }
            };

            // const loadWorldMap = async () => {
            //     try {
            //         const response = await fetch('https://echarts.apache.org/examples/data/world.js');
            //         const text = await response.text();
            //         eval(text);
            //         return typeof world !== 'undefined';
            //     } catch (error) {
            //         console.error('Error loading world map:', error);
            //         return false;
            //     }
            // };
            const loadWorldMap = async () => {
                try {
                    const response = await fetch(ccspmailer_admin.ccspmailer_map_worldurl);
                    worldMapData = await response.json();
                    echarts.registerMap('world', worldMapData);
                    return true;
                } catch (error) {
                    console.error('Error loading world map:', error);
                    return false;
                }
            };

            const loadGeoInteractionData = async () => {
                try {
                    const data = await makeAjaxRequest('ccspmailer_get_geo_interaction_map_data', {
                        metric_type: selectedMetricType.value,
                        days: selectedDays.value
                    });

                    await nextTick();
                    initGeoInteractionChart(data);
                } catch (error) {
                    console.error('Error fetching geo interaction data:', error);
                    ElNotification({
                        title: 'Error',
                        message: 'Failed to load geo interaction data',
                        type: 'error'
                    });
                }
            };

            const initGeoInteractionChart = (chartData) => {
                if (!geoInteractionContainer.value) return;

                if (geoInteractionChartInstance) {
                    geoInteractionChartInstance.dispose();
                }

                geoInteractionChartInstance = echarts.init(geoInteractionContainer.value);

                const scatterData = (chartData.scatter_data || []).map(item => ({
                    value: item,
                    itemStyle: {
                        color: item[2] > 99 ? '#0d9488' : (item[2] > 19 ? '#14b8a6' : '#7dd3c0'),
                        borderColor: '#fff',
                        borderWidth: 2,
                        shadowBlur: 15,
                        shadowColor: item[2] > 99 ? 'rgba(13, 148, 136, 0.8)' : (item[2] > 19 ? 'rgba(20, 184, 166, 0.6)' : 'rgba(125, 211, 192, 0.4)')
                    }
                }));

                const option = {
                    backgroundColor: 'transparent',

                    tooltip: {
                        trigger: 'item',
                        confine: true,
                        backgroundColor: '#ffffff',
                        borderColor: '#cbd5e1',
                        borderWidth: 1,
                        textStyle: { 
                            color: '#0f172a',
                            fontSize: 11
                        },
                        padding: [12, 16],
                        boxShadow: '0 4px 16px rgba(0, 0, 0, 0.12)',
                        
                        formatter: (params) => {
                            if (params.seriesType === 'scatter' || params.seriesType === 'effectScatter') {
                                const val = params.value;
                                const country = val[3];
                                const city = val[4];
                                const count = val[2];

                                // Find country data for additional info
                                const countryData = chartData.country_breakdown.find(c => c.country === country);
                                
                                let html = `<div style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;">
                                    <div style="font-weight: 600; margin-bottom: 8px; color: #0f172a; font-size: 13px;">
                                        ${country}
                                    </div>
                                    <div style="display: flex; justify-content: space-between; gap: 12px; margin-bottom: 6px; font-size: 12px;">
                                        <span style="color: #64748b;">Total ${selectedMetricType.value}:</span>
                                        <span style="font-weight: 600; color: #0f172a;">${count.toLocaleString()}</span>
                                    </div>`;

                                if (countryData && countryData.cities && Object.keys(countryData.cities).length > 0) {
                                    html += `<div style="margin-top: 8px; padding-top: 8px; border-top: 1px solid #f1f5f9;">
                                        <div style="font-weight: 600; font-size: 11px; color: #64748b; margin-bottom: 6px;">Top Cities:</div>`;
                                    
                                    const topCities = Object.entries(countryData.cities)
                                        .sort((a, b) => b[1].total - a[1].total)
                                        .slice(0, 5);
                                    
                                    topCities.forEach(([cityName, cityData]) => {
                                        html += `<div style="display: flex; justify-content: space-between; font-size: 11px; margin-bottom: 4px;">
                                            <span style="color: #64748b;">${cityName}:</span>
                                            <span style="font-weight: 600; color: #0f172a;">${cityData.total}</span>
                                        </div>`;
                                    });
                                    
                                    html += `</div>`;
                                }

                                html += `</div>`;
                                return html;
                            }
                        }
                    },

                    geo: {
                        map: 'world',
                        roam: true,
                        zoom: 1.1,
                        scaleLimit: { min: 1, max: 8 },

                        itemStyle: {
                            areaColor: '#f1f5f9',
                            borderColor: '#cbd5e1',
                            borderWidth: 0.5
                        },
                        emphasis: {
                            itemStyle: {
                                areaColor: '#e2e8f0',
                                borderColor: '#0d9488',
                                borderWidth: 1
                            }
                        }
                    },

                    series: [
                        {
                            name: selectedMetricType.value.charAt(0).toUpperCase() + selectedMetricType.value.slice(1),
                            type: 'scatter',
                            coordinateSystem: 'geo',
                            data: scatterData,

                            symbolSize: function(val) {
                                const count = val[2];
                                if (count > 99) return 20;
                                if (count > 19) return 14;
                                return 8;
                            },

                            itemStyle: {
                                borderColor: '#fff',
                                borderWidth: 2,
                                shadowBlur: 15
                            },

                            emphasis: {
                                scale: 1.5,
                                itemStyle: {
                                    borderWidth: 3,
                                    shadowBlur: 25,
                                    shadowOffsetX: 0,
                                    shadowOffsetY: 0
                                }
                            }
                        },
                        {
                            name: 'Top Locations',
                            type: 'effectScatter',
                            coordinateSystem: 'geo',
                            data: scatterData.slice(0, 10),

                            symbolSize: function(val) {
                                return val[2] > 99 ? 18 : 12;
                            },

                            showEffectOn: 'render',

                            rippleEffect: {
                                brushType: 'stroke',
                                scale: 3,
                                period: 6
                            },

                            itemStyle: {
                                color: '#0d9488',
                                shadowBlur: 20,
                                shadowColor: 'rgba(13, 148, 136, 0.8)'
                            },

                            zlevel: 2
                        }
                    ],

                    animationDuration: 1200,
                    animationEasing: 'cubicOut'
                };

                geoInteractionChartInstance.setOption(option);

                let resizeTimer;
                const handleResize = () => {
                    clearTimeout(resizeTimer);
                    resizeTimer = setTimeout(() => {
                        geoInteractionChartInstance && geoInteractionChartInstance.resize();
                    }, 200);
                };

                window.addEventListener('resize', handleResize);
            };

            onMounted(async () => {
                const mapLoaded = await loadWorldMap();
                if (mapLoaded) {
                    await loadGeoInteractionData();
                } else {
                    ElNotification({
                        title: 'Warning',
                        message: 'Could not load world map for geo data',
                        type: 'warning'
                    });
                }
            });

            return {
                geoInteractionContainer,
                selectedMetricType,
                selectedDays,
                onMetricTypeChange,
                onDaysChange,
                resetMap,
                loadGeoInteractionData
            };
        }
    };


    // Main Analytics App
    const AnalyticsApp = {
        template: `
            <div class="csspreport-analytics-dashboard">
                <!-- Header -->
                <header class="csspreport-dashboard-header">
                    <div class="csspreport-header-left">
                        <h1 class="csspreport-dashboard-title">Analytics Overview</h1>
                        <p class="csspreport-dashboard-subtitle">Track your CRM performance in real-time</p>
                    </div>
                    <div class="csspreport-header-right">
                        <el-button-group>
                            <el-button :type="period === '7d' ? 'primary' : 'default'" size="small" @click="setPeriod('7d')">7D</el-button>
                            <el-button :type="period === '30d' ? 'primary' : 'default'" size="small" @click="setPeriod('30d')">30D</el-button>
                            <el-button :type="period === '90d' ? 'primary' : 'default'" size="small" @click="setPeriod('90d')">90D</el-button>
                        </el-button-group>
                        <el-button type="primary" @click="refreshAll" :loading="refreshing" style="color:#fff;">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </el-button>
                        <el-button @click="exportReport">
                            <i class="fas fa-download"></i> Export
                        </el-button>
                    </div>
                </header>

                <!-- Summary Cards -->
                <section class="csspreport-summary-section" v-loading="summaryLoading">
                    <div class="csspreport-summary-grid">
                        <summary-card
                            v-for="(card, index) in summaryCards"
                            :key="index"
                            :data="card.data"
                            :icon="card.icon"
                            :title="card.title"
                            :color="card.color"
                            :prefix="card.prefix"
                            :suffix="card.suffix"
                        />
                    </div>
                </section>

                <!-- Charts Row 0 -->
                <section class="csspreport-charts-row csspreport-charts-row-wide">
                    <geo-location-chart 
                        ref="geoChart"
                        title="Subscriber Locations" 
                        :loading="chartsLoading.geo"
                        @metric-change="(metric) => fetchGeoLocationData()"
                        class="csspreport-chart-card-twothird"
                    />
                    
                    <device-breakdown-chart 
                        ref="deviceChart"
                        title="Subscriber Devices" 
                        :loading="chartsLoading.device"
                        @filter-change="(filter) => fetchDeviceBreakdownData()"
                        class="csspreport-chart-card-twothird"
                    />
                </section>

                <!-- Charts Row 1 -->
                <section class="csspreport-charts-row">
                    <chart-card 
                        ref="subscriberChart"
                        title="Subscriber Growth" 
                        :loading="chartsLoading.subscriber"
                        @date-change="updateSubscriberChart"
                        class="csspreport-chart-card-wide"
                    >
                        <template #footer>
                            <div class="csspreport-chart-legend">
                                <span class="csspreport-legend-item"><i class="fas fa-circle" style="color: #0d9488"></i> New Subscribers</span>
                                <span class="csspreport-legend-item"><i class="fas fa-circle" style="color: #6366f1"></i> Cumulative</span>
                                <span class="csspreport-legend-item"><i class="fas fa-circle" style="color: #ef4444"></i> Unsubscribes</span>
                            </div>
                        </template>
                    </chart-card>
                    
                    <chart-card 
                        ref="emailSendingChart"
                        title="Email Sending Statistics" 
                        :loading="chartsLoading.sending"
                        @date-change="updateEmailSendingChart"
                        class="csspreport-chart-card-wide"
                    >
                        <template #footer>
                            <div class="csspreport-chart-legend">
                                <span class="csspreport-legend-item"><i class="fas fa-circle" style="color: #3b82f6"></i> Sent</span>
                                <span class="csspreport-legend-item"><i class="fas fa-circle" style="color: #10b981"></i> Delivered</span>
                                <span class="csspreport-legend-item"><i class="fas fa-circle" style="color: #f59e0b"></i> Cumulative</span>
                            </div>
                        </template>
                    </chart-card>
                </section>


                <!-- INTERACTION CHARTS ROW 2 -->
                <section class="csspreport-charts-row csspreport-charts-row-wide-alt">
                    <interaction-device-breakdown-chart 
                        ref="interactionDeviceChart"
                        title="Interaction Devices" 
                        :loading="chartsLoading.interactionDevice"
                        @metric-change="(metric) => fetchInteractionDeviceData()"
                        class="csspreport-chart-card-twothird"
                    />
                    
                    <geo-interaction-map-chart 
                        ref="geoInteractionChart"
                        title="Geographic Interaction Map" 
                        :loading="chartsLoading.geoInteraction"
                        @metric-change="(metric) => fetchGeoInteractionData()"
                        class="csspreport-chart-card-twothird"
                    />
                </section>

                <!-- Charts Row 3 -->
                <section class="csspreport-charts-row">
                    <chart-card 
                        ref="emailOpensChart"
                        title="Email Opening Statistics" 
                        :loading="chartsLoading.opens"
                        @date-change="updateEmailOpensChart"
                    />
                    <chart-card 
                        ref="emailClicksChart"
                        title="Email Link Click Statistics" 
                        :loading="chartsLoading.clicks"
                        @date-change="updateEmailClicksChart"
                    />
                </section>

                <!-- Activity Log Table -->
                <section class="csspreport-activity-section">
                    <div class="csspreport-activity-card">
                        <div class="csspreport-activity-header">
                            <h3 class="csspreport-activity-title">
                                <i class="fas fa-history"></i> Activity Log
                            </h3>
                            <div class="csspreport-activity-toolbar">
                                <el-input
                                    v-model="activitySearch"
                                    placeholder="Search activities..."
                                    prefix-icon="Search"
                                    size="small"
                                    clearable
                                    class="csspreport-search-input"
                                    @keyup.enter="refreshActivityLog"
                                />
                                <!-- Activity Type Filter - DYNAMIC -->
                                <el-select 
                                    v-model="activityFilter" 
                                    placeholder="Filter by type" 
                                    size="small" 
                                    clearable 
                                    class="csspreport-filter-select"
                                    @change="refreshActivityLog">
                                    <el-option 
                                        v-for="type in availableActivityTypes"
                                        :key="type.value"
                                        :label="type.label"
                                        :value="type.value"
                                    />
                                </el-select>

                                <!-- Action Filter - DYNAMIC -->
                                <el-select 
                                    v-model="actionFilter" 
                                    placeholder="Filter by action" 
                                    size="small" 
                                    clearable 
                                    class="csspreport-filter-select"
                                    @change="refreshActivityLog">
                                    <el-option 
                                        v-for="action in availableActions"
                                        :key="action.value"
                                        :label="action.label"
                                        :value="action.value"
                                    />
                                </el-select>

                                <!-- Actor Filter - DYNAMIC -->
                                <el-select 
                                    v-model="actorFilter" 
                                    placeholder="Filter by actor" 
                                    size="small" 
                                    clearable 
                                    class="csspreport-filter-select"
                                    @change="refreshActivityLog">
                                    <el-option 
                                        v-for="actor in availableActors"
                                        :key="actor.value"
                                        :label="actor.label"
                                        :value="actor.value"
                                    />
                                </el-select>

                                <!-- Status Filter - DYNAMIC -->
                                <el-select 
                                    v-model="statusFilter" 
                                    placeholder="Status" 
                                    size="small" 
                                    clearable 
                                    class="csspreport-filter-select"
                                    @change="refreshActivityLog">
                                    <el-option 
                                        v-for="status in availableStatuses"
                                        :key="status.value"
                                        :label="status.label"
                                        :value="status.value"
                                    />
                                </el-select>

                                <!-- Date Range Picker - REPLACES DROPDOWN -->
                                <el-date-picker
                                    v-model="dateRangeFilter"
                                    type="daterange"
                                    range-separator="To"
                                    start-placeholder="Start"
                                    end-placeholder="End"
                                    size="small"
                                    clearable
                                    :shortcuts="dateRangeShortcuts"
                                    @change="refreshActivityLog"
                                    class="csspreport-daterange-picker"
                                    style="width: 120px;"
                                />

                                <!-- Refresh Button -->
                                <el-button 
                                    type="primary" 
                                    size="medium" 
                                    @click="refreshActivityLog"
                                    :loading="activityLoading"
                                    class="csspreport-activity-refresh-btn">
                                    <i class="fas fa-sync-alt"></i> Refresh
                                </el-button>
                            </div>
                        </div>
                        <!-- Activity Log Table -->
                        <el-table
                            :data="paginatedActivities"
                            style="width: 100%"
                            :row-class-name="tableRowClass"
                            v-loading="activityLoading"
                        >
                            <el-table-column label="Type" width="180">
                                <template #default="{ row }">
                                    <div class="csspreport-type-badge" :class="'type-' + row.type">
                                        <i :class="getTypeIcon(row.type)"></i>
                                        {{ formatActivityType(row.type) }}
                                    </div>
                                </template>
                            </el-table-column>
                            <el-table-column prop="action" label="Action" min-width="150" />
                            <el-table-column prop="user" label="Actor" width="140">
                                <template #default="{ row }">
                                    <div class="csspreport-user-cell">
                                        <div class="csspreport-user-avatar">{{ getInitials(row.user) }}</div>
                                        {{ row.user }}
                                    </div>
                                </template>
                            </el-table-column>
                            <el-table-column prop="details" label="Details" min-width="200" show-overflow-tooltip />
                            
                            <!-- Metadata Column -->
                            <el-table-column label="Metadata" width="80" align="center">
                                <template #default="{ row }">
                                    <el-popover
                                        v-if="row.metadata"
                                        placement="left"
                                        :width="350"
                                        trigger="hover"
                                        :popper-class="'metadata-popover'"
                                    >
                                        <template #reference>
                                            <div style="cursor: pointer; display: flex; align-items: center; justify-content: center;">
                                                <i class="fas fa-info-circle" style="font-size: 16px; color: #0d9488; transition: all 0.3s ease;" 
                                                onmouseenter="this.style.color='#06b6d4'; this.style.transform='scale(1.2)'" 
                                                onmouseleave="this.style.color='#0d9488'; this.style.transform='scale(1)'"></i>
                                            </div>
                                        </template>
                                        
                                        <!-- Metadata Popover Content -->
                                        <div style="padding: 0;">
                                            <div style="background: linear-gradient(135deg, #0d9488 0%, #14b8a6 100%); padding: 12px 16px; border-radius: 6px 6px 0 0; margin: -12px -16px 12px -16px;">
                                                <h4 style="margin: 0; color: white; font-size: 14px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                                                    <i class="fas fa-database"></i> Event Metadata 
                                                    <i class="fas fa-check-circle"></i>
                                                    Total Fields: {{ Object.keys(parseMetadata(row.metadata)).length }}
                                                </h4>
                                            </div>
                                            
                                            <div style="display: flex; flex-direction: column; gap: 5px; max-height: 300px; overflow-y: auto; padding: 0 8px 8px 8px;">
                                                <div 
                                                    v-for="(value, key) in parseMetadata(row.metadata)" 
                                                    :key="key"
                                                    style="
                                                        display: grid;
                                                        grid-template-columns: 120px 1fr;
                                                        gap: 10px;
                                                        padding: 8px 0;
                                                        border-bottom: 1px solid #f1f5f9;
                                                        align-items: start;
                                                    "
                                                >
                                                    <!-- KEY -->
                                                    <span style="
                                                        font-size: 12px;
                                                        font-weight: 500;
                                                        color: #64748b;
                                                        text-transform: capitalize;
                                                        letter-spacing: 0.3px;
                                                        align-self: start;
                                                        padding-top: 6px;
                                                    ">
                                                        {{ formatMetadataKey(key) }}
                                                    </span>

                                                    <!-- VALUE -->
                                                    <el-tag 
                                                        :type="getMetadataTagType(key, value)"
                                                        effect="light"
                                                        size="small"
                                                        style="
                                                            width: 100%;
                                                            height: auto;
                                                            white-space: normal;
                                                            word-break: break-word;
                                                            line-height: 1.5;
                                                            padding: 6px 10px;
                                                        "
                                                    >
                                                        <span style="
                                                            font-weight: 600;
                                                            display: block;
                                                        ">
                                                            {{ formatMetadataValue(value) }}
                                                        </span>
                                                    </el-tag>
                                                </div>
                                                
                                                <!-- Footer -->
                                                <div style="
                                                    margin-top: 8px;
                                                    padding-top: 8px;
                                                    border-top: 2px solid #f1f5f9;
                                                    font-size: 11px;
                                                    color: #94a3b8;
                                                    display: flex;
                                                    align-items: center;
                                                    gap: 4px;
                                                ">
                                                    <i class="fas fa-check-circle"></i>
                                                    Total Fields: {{ Object.keys(parseMetadata(row.metadata)).length }}
                                                </div>
                                            </div>
                                        </div>
                                    </el-popover>
                                    
                                    <span v-else style="color: #cbd5e1; font-size: 12px;">—</span>
                                </template>
                            </el-table-column>
                            
                            <el-table-column label="Status" width="100">
                                <template #default="{ row }">
                                    <el-tag :type="getStatusType(row.status)" size="small" effect="light">
                                        {{ row.status }}
                                    </el-tag>
                                </template>
                            </el-table-column>
                            <el-table-column prop="timestamp" label="Timestamp" width="180">
                                <template #default="{ row }">
                                    <div class="csspreport-timestamp-cell" style="display: flex; flex-direction: column; gap: 2px;">
                                        <div class="time-main">
                                            <i class="far fa-clock"></i>
                                            {{ formatTimestamp(row.timestamp) }}
                                        </div>
                                        <div class="time-ago">
                                            <strong>{{ formatTimeago(row.timestamp) }}</strong>
                                        </div>
                                    </div>
                                </template>
                            </el-table-column>
                        </el-table>
                        <div class="csspreport-activity-footer">
                            <el-pagination
                                v-model:current-page="currentPage"
                                v-model:page-size="pageSize"
                                :page-sizes="[10, 20, 50, 100]"
                                :total="activityTotalCount"
                                layout="total, sizes, prev, pager, next, jumper"
                                background
                            />
                        </div>
                    </div>
                </section>

                

                <!-- Database Stats Row -->
                <!-- Database Stats Row with Health Status -->
                <section class="csspreport-charts-row">
                    <div class="csspreport-db-table-card">
                        <div class="csspreport-db-header">
                            <div style="display: flex; align-items: center; justify-content: space-between; width: 100%;">
                                <h3 class="csspreport-db-title">
                                    <i class="fas fa-database"></i> Database Tables
                                </h3>
                                <!-- NEW: Overall Health Status Badge -->
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div v-if="dbMetadata.health" style="text-align: right; font-size: 12px;">
                                        <div style="color: #94a3b8; margin-bottom: 4px;">Overall Health</div>
                                        <div class="csspreport-health-indicator" :class="dbMetadata.health">
                                            <span class="csspreport-health-dot"></span>
                                            {{ dbMetadata.health }}
                                        </div>
                                    </div>
                                    <div v-if="dbMetadata.totalSize" style="text-align: right; font-size: 12px; border-left: 1px solid #e2e8f0; padding-left: 12px;">
                                        <div style="color: #94a3b8; margin-bottom: 2px;">Total Size</div>
                                        <div style="font-weight: 600; color: #0f172a; font-size: 14px;">{{ dbMetadata.totalSize }} MB</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <el-table :data="dbStats" style="width: 100%" v-loading="dbLoading" max-height="400">
                            <!-- Table Name Column -->
                            <el-table-column prop="table" label="Table" min-width="140" fixed>
                                <template #default="{ row }">
                                    <div class="csspreport-table-name">
                                        <i class="fas fa-table"></i>
                                        <span :title="row.table">{{ row.table }}</span>
                                    </div>
                                </template>
                            </el-table-column>

                            <!-- Records Column -->
                            <el-table-column prop="records" label="Records" width="120" align="right">
                                <template #default="{ row }">
                                    {{ (row.records || 0).toLocaleString() }}
                                </template>
                            </el-table-column>

                            <!-- Size Column (in MB) -->
                            <el-table-column label="Size" width="100" align="right">
                                <template #default="{ row }">
                                    <span style="font-weight: 500; color: #0f172a;">
                                        {{ typeof row.size === 'string' ? row.size : (row.size_mb + ' MB') }}
                                    </span>
                                </template>
                            </el-table-column>

                            <!-- Growth Column -->
                            <el-table-column prop="growth" label="Growth" width="100" align="center">
                                <template #default="{ row }">
                                    <span class="csspreport-growth-value" :class="row.growth && row.growth.includes('+') ? 'positive' : 'negative'">
                                        {{ row.growth || '+0%' }}
                                    </span>
                                </template>
                            </el-table-column>

                            <!-- Health Status Column -->
                            <el-table-column label="Health" width="110" align="center">
                                <template #default="{ row }">
                                    <div class="csspreport-health-indicator" :class="row.status || 'healthy'">
                                        <span class="csspreport-health-dot"></span>
                                        {{ row.status || 'healthy' }}
                                    </div>
                                </template>
                            </el-table-column>

                            <!-- Info Column (Detailed Metadata) -->
                            <el-table-column label="Info" width="80" align="center" fixed="right">
                                <template #default="{ row }">
                                    <el-popover
                                        placement="left"
                                        :width="320"
                                        trigger="hover"
                                        popper-class="db-stats-popover"
                                    >
                                        <template #reference>
                                            <div style="cursor: pointer; display: flex; align-items: center; justify-content: center;">
                                                <i class="fas fa-info-circle" style="font-size: 14px; color: #0d9488; transition: all 0.3s ease;" 
                                                   onmouseenter="this.style.color='#06b6d4'; this.style.transform='scale(1.2)'" 
                                                   onmouseleave="this.style.color='#0d9488'; this.style.transform='scale(1)'"></i>
                                            </div>
                                        </template>

                                        <!-- Popover Content -->
                                        <div style="padding: 0;">
                                            <div style="background: linear-gradient(135deg, #0d9488 0%, #14b8a6 100%); padding: 12px; border-radius: 6px 6px 0 0; margin: -12px -16px 12px -16px;">
                                                <h4 style="margin: 0; color: white; font-size: 14px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                                                    <i class="fas fa-database"></i> Table Details
                                                </h4>
                                            </div>
                                            
                                            <div style="display: flex; flex-direction: column; gap: 8px; padding: 12px 0;">
                                                <div style="display: grid; grid-template-columns: 100px 1fr; gap: 12px; padding: 8px 0; border-bottom: 1px solid #f1f5f9;">
                                                    <span style="font-size: 12px; font-weight: 500; color: #64748b;">Table:</span>
                                                    <span style="font-size: 12px; font-weight: 600; color: #0f172a;">{{ row.table }}</span>
                                                </div>
                                                
                                                <div style="display: grid; grid-template-columns: 100px 1fr; gap: 12px; padding: 8px 0; border-bottom: 1px solid #f1f5f9;">
                                                    <span style="font-size: 12px; font-weight: 500; color: #64748b;">Records:</span>
                                                    <span style="font-size: 12px; font-weight: 600; color: #0f172a;">{{ (row.records || 0).toLocaleString() }}</span>
                                                </div>

                                                <div style="display: grid; grid-template-columns: 100px 1fr; gap: 12px; padding: 8px 0; border-bottom: 1px solid #f1f5f9;">
                                                    <span style="font-size: 12px; font-weight: 500; color: #64748b;">Size (MB):</span>
                                                    <span style="font-size: 12px; font-weight: 600; color: #0f172a;">{{ typeof row.size === 'string' ? row.size : (row.size_mb + ' MB') }}</span>
                                                </div>

                                                <div style="display: grid; grid-template-columns: 100px 1fr; gap: 12px; padding: 8px 0; border-bottom: 1px solid #f1f5f9;">
                                                    <span style="font-size: 12px; font-weight: 500; color: #64748b;">Size (Bytes):</span>
                                                    <span style="font-size: 12px; font-weight: 600; color: #0f172a;">{{ (row.size_bytes || 0).toLocaleString() }}</span>
                                                </div>

                                                <div style="display: grid; grid-template-columns: 100px 1fr; gap: 12px; padding: 8px 0; border-bottom: 1px solid #f1f5f9;">
                                                    <span style="font-size: 12px; font-weight: 500; color: #64748b;">Growth:</span>
                                                    <span style="font-size: 12px; font-weight: 600; color: {{ row.growth && row.growth.includes('+') ? '#10b981' : '#ef4444' }};">{{ row.growth || '+0%' }}</span>
                                                </div>

                                                <div style="display: grid; grid-template-columns: 100px 1fr; gap: 12px; padding: 8px 0;">
                                                    <span style="font-size: 12px; font-weight: 500; color: #64748b;">Status:</span>
                                                    <div class="csspreport-health-indicator" :class="row.status || 'healthy'">
                                                        <span class="csspreport-health-dot"></span>
                                                        {{ row.status || 'healthy' }}
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Footer -->
                                            <div style="margin-top: 8px; padding-top: 8px; border-top: 2px solid #f1f5f9; font-size: 11px; color: #94a3b8; display: flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-check-circle"></i>
                                                Table information current as of {{ new Date().toLocaleString() }}
                                            </div>
                                        </div>
                                    </el-popover>
                                </template>
                            </el-table-column>
                        </el-table>
                    </div>
                    
                    <chart-card 
                        ref="dbChart"
                        title="Database Size Breakdown" 
                        :loading="dbLoading"
                    />
                </section>

                <!-- Footer -->
                <footer class="csspreport-dashboard-footer">
                    <p>Last updated: {{ lastUpdated }}</p>
                </footer>
            </div>
        `,
            setup() {
                const dataSource = computed(() => USE_REAL_DATA ? '📡 REAL DATA' : '📊 DEMO DATA');
                
                const period = ref('30d');
                const refreshing = ref(false);
                const lastUpdated = ref(new Date().toLocaleString());
                
                const summaryLoading = ref(false);
                const activityLoading = ref(false);
                const dbLoading = ref(false);
                const chartsLoading = reactive({
                    subscriber: false,
                    sending: false,
                    opens: false,
                    clicks: false,
                    geo: false,
                    device: false,
                    interactionDevice: false,      // ADD THIS
                    geoInteraction: false           // ADD THIS
                });

                // new geo chart start 

                const geoChart = ref(null);
                const deviceChart = ref(null);

                // new geo chart ends

                // new interaction geo  charts start

                const interactionDeviceChart = ref(null);
                const geoInteractionChart = ref(null);
                const fetchInteractionDeviceData = async () => {
                    chartsLoading.interactionDevice = true;
                    try {
                        if (interactionDeviceChart.value && interactionDeviceChart.value.loadInteractionData) {
                            await interactionDeviceChart.value.loadInteractionData();
                        }
                    } catch (error) {
                        console.error('Error fetching interaction device data:', error);
                        ElNotification({
                            title: 'Error',
                            message: 'Failed to load interaction data',
                            type: 'error'
                        });
                    } finally {
                        chartsLoading.interactionDevice = false;
                    }
                };

                const fetchGeoInteractionData = async () => {
                    chartsLoading.geoInteraction = true;
                    try {
                        if (geoInteractionChart.value && geoInteractionChart.value.loadGeoInteractionData) {
                            await geoInteractionChart.value.loadGeoInteractionData();
                        }
                    } catch (error) {
                        console.error('Error fetching geo interaction data:', error);
                        ElNotification({
                            title: 'Error',
                            message: 'Failed to load geo interaction data',
                            type: 'error'
                        });
                    } finally {
                        chartsLoading.geoInteraction = false;
                    }
                };
                                // new interaction geo charts end
                
                const summaryCards = ref([
                    { title: 'Total Subscribers', icon: 'fas fa-users', color: COLORS.primary, prefix: '', suffix: '', data: { value: 0, change: 0, trend: 'up' } },
                    { title: 'Active Campaigns', icon: 'fas fa-bullhorn', color: COLORS.secondary, prefix: '', suffix: '', data: { value: 0, change: 0, trend: 'up' } },
                    { title: 'Emails Sent', icon: 'fas fa-envelope', color: COLORS.info, prefix: '', suffix: '', data: { value: 0, change: 0, trend: 'up' } },
                    { title: 'Avg Open Rate', icon: 'fas fa-eye', color: COLORS.accent, prefix: '', suffix: '%', data: { value: 0, change: 0, trend: 'up' } },
                    { title: 'Click Rate', icon: 'fas fa-mouse-pointer', color: COLORS.purple, prefix: '', suffix: '%', data: { value: 0, change: 0, trend: 'up' } },
                    { title: 'Revenue', icon: 'fas fa-dollar-sign', color: COLORS.success, prefix: '$', suffix: '', data: { value: 0, change: 0, trend: 'up' } }
                ]);


                const activities = ref([]);
                const activitySearch = ref('');
                const activityFilter = ref('');
                const actionFilter = ref('');  // NEW
                const actorFilter = ref('');   // NEW
                const statusFilter = ref('');
                const dateRangeFilter = ref(null);  // NEW - for date range picker

                // NEW: Filter options from database
                const availableActivityTypes = ref([]);
                const availableActions = ref([]);
                const availableActors = ref([]);
                const availableStatuses = ref([]);

                const currentPage = ref(1);
                const pageSize = ref(10);
                const activityTotalCount = ref(0);

                const dbStats = ref([]);
                
                // const activities = ref([]);
                // const activitySearch = ref('');
                // const activityFilter = ref('');
                // const statusFilter = ref('');
                // const currentPage = ref(1);
                // const pageSize = ref(10);
                // const activityTotalCount = ref(0);  // Track total count

                
                // const dbStats = ref([]);
                
                const subscriberChart = ref(null);
                const emailSendingChart = ref(null);
                const emailOpensChart = ref(null);
                const emailClicksChart = ref(null);
                const dbChart = ref(null);


                //metadata helper functions start 
                
                const dbMetadata = reactive({
                    totalSize: 0,
                    health: 'healthy',
                    mysqlVersion: '',
                    diskFree: 0,
                    database: '',
                    timestamp: ''
                });

                // Date range shortcuts for the date picker
                const dateRangeShortcuts = [
                    {
                        text: 'Last 7 days',
                        value: () => {
                            const end = new Date();
                            const start = new Date();
                            start.setTime(start.getTime() - 3600 * 1000 * 24 * 7);
                            return [start, end];
                        }
                    },
                    {
                        text: 'Last 30 days',
                        value: () => {
                            const end = new Date();
                            const start = new Date();
                            start.setTime(start.getTime() - 3600 * 1000 * 24 * 30);
                            return [start, end];
                        }
                    },
                    {
                        text: 'Last 90 days',
                        value: () => {
                            const end = new Date();
                            const start = new Date();
                            start.setTime(start.getTime() - 3600 * 1000 * 24 * 90);
                            return [start, end];
                        }
                    },
                    {
                        text: 'Last 6 months',
                        value: () => {
                            const end = new Date();
                            const start = new Date();
                            start.setTime(start.getTime() - 3600 * 1000 * 24 * 180);
                            return [start, end];
                        }
                    },
                    {
                        text: 'This month',
                        value: () => {
                            const now = new Date();
                            const start = new Date(now.getFullYear(), now.getMonth(), 1);
                            const end = new Date(now.getFullYear(), now.getMonth() + 1, 0);
                            return [start, end];
                        }
                    }
                ];

                // ============ METADATA HELPER FUNCTIONS ============

                const parseMetadata = (metadata) => {
                    if (!metadata) return {};
                    
                    if (typeof metadata === 'string') {
                        try {
                            return JSON.parse(metadata);
                        } catch (e) {
                            console.warn('Invalid metadata JSON:', metadata);
                            return {};
                        }
                    }
                    
                    if (typeof metadata === 'object') {
                        return metadata;
                    }
                    
                    return {};
                };

                const formatMetadataKey = (key) => {
                    // Convert snake_case or camelCase to Title Case
                    return key
                        .replace(/([A-Z])/g, ' $1') // Add space before capital letters
                        .replace(/_/g, ' ') // Replace underscores with spaces
                        .replace(/\b\w/g, l => l.toUpperCase()) // Capitalize each word
                        .trim();
                };

                const formatMetadataValue = (value) => {
                    // Format different types of values
                    if (value === null || value === undefined) {
                        return '—';
                    }
                    
                    if (typeof value === 'boolean') {
                        return value ? 'Yes' : 'No';
                    }
                    
                    if (typeof value === 'number') {
                        // Format large numbers with commas
                        if (value > 1000) {
                            return value.toLocaleString();
                        }
                        return value.toString();
                    }
                    
                    if (typeof value === 'object') {
                        return JSON.stringify(value);
                    }
                    
                    if (typeof value === 'string') {
                        // Truncate long strings
                        if (value.length > 2700) {
                            return value.substring(0, 2700) + '...';
                        }
                        return value;
                    }
                    
                    return String(value);
                };

                const getMetadataTagType = (key, value) => {
                    // Color code based on key name and value
                    const keyLower = key.toLowerCase();
                    
                    // Campaign-related keys - Teal
                    if (keyLower.includes('campaign')) {
                        return 'info';
                    }
                    
                    // Count/quantity keys - Success
                    if (keyLower.includes('count') || keyLower.includes('total') || keyLower.includes('quantity')) {
                        return 'success';
                    }
                    
                    // Status/type keys - Primary
                    if (keyLower.includes('status') || keyLower.includes('type') || keyLower.includes('schedule')) {
                        return 'primary';
                    }
                    
                    // Error/warning keys - Danger/Warning
                    if (keyLower.includes('error') || keyLower.includes('failed')) {
                        return 'danger';
                    }
                    
                    if (keyLower.includes('warning')) {
                        return 'warning';
                    }
                    
                    // ID keys - Secondary
                    if (keyLower.includes('id')) {
                        return 'info';
                    }
                    
                    // Boolean values
                    if (typeof value === 'boolean') {
                        return value ? 'success' : 'warning';
                    }
                    
                    // Default - Gray
                    return 'info';
                };


                // metadzta helper functions end


                
                const filteredActivities = computed(() => {
                    return activities.value.filter(item => {
                        const matchesSearch = !activitySearch.value || 
                            item.action.toLowerCase().includes(activitySearch.value.toLowerCase()) ||
                            item.details.toLowerCase().includes(activitySearch.value.toLowerCase());
                        const matchesType = !activityFilter.value || item.type === activityFilter.value;
                        const matchesStatus = !statusFilter.value || item.status === statusFilter.value;
                        return matchesSearch && matchesType && matchesStatus;
                    });
                });
                
                const paginatedActivities = computed(() => {
                    return activities.value;  // Already paginated from server
                });

                // const paginatedActivities = computed(() => {
                //     const start = (currentPage.value - 1) * pageSize.value;
                //     const end = start + pageSize.value;
                //     return filteredActivities.value.slice(start, end);
                // });

                const handleActivitySearchEnter = (event) => {
                    if (event.key === 'Enter') {
                        refreshActivityLog();
                    }
                };
                
                // Helper functions (unchanged)
                const getTypeIcon = (type) => {
                    const icons = {
                        system_event: 'fas fa-server',
                        segment_action: 'fas fa-filter',
                        verification_action: 'fas fa-shield-check',
                        settings_action: 'fas fa-sliders-h',
                        campaign_action: 'fas fa-bullhorn',
                        subscriber_action: 'fas fa-user',
                        admin_action: 'fas fa-user-shield',
                        list_action: 'fas fa-list',
                        sequence_action: 'fas fa-project-diagram',
                        email_event: 'fas fa-envelope-open-text',
                        email_action: 'fas fa-paper-plane',
                        webhook_action: 'fas fa-plug',
                        api_event: 'fas fa-code'
                        ,
                        webhook_event: 'fas fa-link'
                    };

                    return icons[type] || 'fas fa-info-circle';
                };


                const formatActivityType = (type) => {
                    return type
                        .replace(/_/g, ' ')
                        .replace(/\b\w/g, c => c.toUpperCase());
                };
                                
                const getInitials = (name) => {
                    return name.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2);
                };
                
                const getStatusType = (status) => {
                    const types = {
                        success: 'success',
                        warning: 'warning',
                        error: 'danger',
                        info: 'info'
                    };
                    return types[status] || 'info';
                };
                
                const formatTimestamp = (timestamp) => {
                    return new Date(timestamp).toLocaleString();
                };

                const formatTimeago = (timestamp) => {
                    const now = Date.now();
                    const time = new Date(timestamp).getTime();
                    const diff = Math.floor((now - time) / 1000);

                    if (diff < 0) return "in the future";
                    if (diff < 5) return "just now";
                    if (diff < 60) return `${diff}s ago`;
                    if (diff < 3600) return `${Math.floor(diff / 60)}m ago`;
                    if (diff < 86400) return `${Math.floor(diff / 3600)}h ago`;
                    if (diff < 604800) return `${Math.floor(diff / 86400)}d ago`;

                    return new Date(timestamp).toLocaleDateString();
                };
                
                const tableRowClass = ({ row }) => {
                    return `row-${row.status}`;
                };
                
                // Chart configuration builders (unchanged from original)
                const buildAreaChartOptions = (title, data, colors) => {
                    return {
                        backgroundColor: 'transparent',
                        tooltip: {
                            trigger: 'axis',
                            axisPointer: {
                                type: 'cross',
                                crossStyle: { color: '#999' },
                                lineStyle: { color: '#cbd5e1', type: 'dashed' },
                                label: {
                                    backgroundColor: colors[0],
                                    color: '#fff',
                                },
                            },
                            backgroundColor: 'rgba(255, 255, 255, 0.96)',
                            borderColor: '#e2e8f0',
                            borderWidth: 1,
                            textStyle: { color: '#1e293b' },
                            boxShadow: '0 4px 6px -1px rgba(0, 0, 0, 0.1)',
                            formatter: function(params) {
                                let html = `<div style="font-weight:600;margin-bottom:8px;color:#64748b">${params[0].axisValue}</div>`;
                                params.forEach(param => {
                                    html += `<div style="display:flex;align-items:center;gap:8px;margin:4px 0">
                                        <span style="width:10px;height:10px;border-radius:50%;background:${param.color}"></span>
                                        <span style="color:#64748b">${param.seriesName}:</span>
                                        <span style="font-weight:600;color:#0f172a">${param.value.toLocaleString()}</span>
                                    </div>`;
                                });
                                return html;
                            }
                        },
                        toolbox: {
                            feature: {
                                saveAsImage: { title: 'Download', pixelRatio: 2 },
                                dataView: { title: 'Data View', lang: ['Data View', 'Close', 'Refresh'], readOnly: true }
                            },
                            iconStyle: { borderColor: '#64748b' },
                            emphasis: { iconStyle: { borderColor: '#0f172a' } }
                        },
                        grid: {
                            left: '3%',
                            right: '8%',
                            bottom: '3%',
                            top: '10%',
                            containLabel: true
                        },
                        xAxis: {
                            type: 'category',
                            boundaryGap: false,
                            data: data.dates,
                            axisLine: { lineStyle: { color: '#e2e8f0' } },
                            axisLabel: { 
                                color: '#64748b',
                                formatter: value => value.slice(5)
                            },
                            splitLine: { show: false }
                        },
                        yAxis: [
                            {
                                type: 'value',
                                name: 'Cumulative',
                                position: 'left',
                                axisLine: { 
                                    show: true,
                                    lineStyle: { color: colors[1], width: 2 }
                                },
                                axisLabel: { 
                                    color: '#64748b',
                                    formatter: '{value}'
                                },
                                nameTextStyle: {
                                    color: colors[1],
                                    fontSize: 12,
                                    fontWeight: 'bold'
                                },
                                splitLine: { lineStyle: { color: '#f1f5f9' } }
                            },
                            {
                                type: 'value',
                                name: 'Daily',
                                position: 'right',
                                axisLine: { 
                                    show: true,
                                    lineStyle: { color: colors[0], width: 2 }
                                },
                                axisLabel: { 
                                    color: '#64748b',
                                    formatter: '{value}'
                                },
                                nameTextStyle: {
                                    color: colors[0],
                                    fontSize: 12,
                                    fontWeight: 'bold'
                                },
                                splitLine: { show: false }
                            }
                        ],
                        series: [
                            {
                                name: 'Daily',
                                type: 'line',
                                smooth: true,
                                symbol: 'circle',
                                symbolSize: 6,
                                sampling: 'lttb',
                                yAxisIndex: 1,
                                itemStyle: { color: colors[0] },
                                areaStyle: {
                                    color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                                        { offset: 0, color: colors[0] + '40' },
                                        { offset: 0.5, color: colors[0] + '20' },
                                        { offset: 1, color: colors[0] + '00' }
                                    ])
                                },
                                lineStyle: { width: 2, color: colors[0] },
                                data: data.daily
                            },
                            {
                                name: 'Cumulative',
                                type: 'line',
                                smooth: true,
                                symbol: 'circle',
                                symbolSize: 6,
                                yAxisIndex: 0,
                                itemStyle: { color: colors[1] },
                                lineStyle: { width: 2, color: colors[1], type: 'dashed' },
                                data: data.cumulative
                            }
                        ],
                        animationDuration: 1500,
                        animationEasing: 'cubicOut'
                    };
                };

                const buildLineChartOptions = (title, data, colors) => {
                    return {
                        backgroundColor: 'transparent',
                        tooltip: {
                            trigger: 'axis',
                            axisPointer: {
                                type: 'cross',
                                crossStyle: { color: '#999' },
                                label: {
                                    backgroundColor: colors[0],
                                    color: '#fff',
                                },
                            },
                            backgroundColor: 'rgba(255, 255, 255, 0.96)',
                            borderColor: '#e2e8f0',
                            borderWidth: 1,
                            textStyle: { color: '#1e293b' }
                        },
                        toolbox: {
                            feature: {
                                saveAsImage: { pixelRatio: 2 }
                            },
                            iconStyle: { borderColor: '#64748b' },
                            right: 20
                        },
                        grid: {
                            left: '3%',
                            right: '8%',
                            bottom: '3%',
                            top: '15%',
                            containLabel: true
                        },
                        xAxis: {
                            type: 'category',
                            boundaryGap: true,
                            data: data.dates,
                            axisLine: { lineStyle: { color: '#e2e8f0' } },
                            axisLabel: { 
                                color: '#64748b',
                                formatter: value => value.slice(5)
                            }
                        },
                        yAxis: [
                            {
                                type: 'value',
                                name: 'Cumulative',
                                position: 'left',
                                axisLine: { 
                                    show: true,
                                    lineStyle: { color: colors[1], width: 2 }
                                },
                                axisLabel: { color: '#64748b' },
                                nameTextStyle: {
                                    color: colors[1],
                                    fontSize: 12,
                                    fontWeight: 'bold'
                                },
                                splitLine: { lineStyle: { color: '#f1f5f9' } }
                            },
                            {
                                type: 'value',
                                name: 'Daily',
                                position: 'right',
                                axisLine: { 
                                    show: true,
                                    lineStyle: { color: colors[0], width: 2 }
                                },
                                axisLabel: { color: '#64748b' },
                                nameTextStyle: {
                                    color: colors[0],
                                    fontSize: 12,
                                    fontWeight: 'bold'
                                },
                                splitLine: { show: false }
                            }
                        ],
                        series: [
                            {
                                name: 'Daily',
                                type: 'line',
                                smooth: true,
                                symbol: 'emptyCircle',
                                symbolSize: 8,
                                yAxisIndex: 1,
                                itemStyle: { color: colors[0] },
                                lineStyle: { width: 3, color: colors[0] },
                                areaStyle: {
                                    color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                                        { offset: 0, color: colors[0] + '30' },
                                        { offset: 1, color: colors[0] + '00' }
                                    ])
                                },
                                emphasis: {
                                    focus: 'series',
                                    itemStyle: { borderWidth: 3, borderColor: '#fff' }
                                },
                                data: data.daily
                            },
                            {
                                name: 'Cumulative',
                                type: 'line',
                                smooth: true,
                                symbol: 'diamond',
                                symbolSize: 6,
                                yAxisIndex: 0,
                                itemStyle: { color: colors[1] },
                                lineStyle: { width: 2, color: colors[1], type: 'dotted' },
                                data: data.cumulative
                            }
                        ],
                        animationDuration: 2000,
                        animationEasing: 'elasticOut'
                    };
                };

                const buildBarChartOptions = (data, totalSize) => {
                    // Handle both old format (array of objects) and new format (with metadata)
                    let tableData = Array.isArray(data) ? data : (data.tables || []);
                    
                    if (!tableData || tableData.length === 0) {
                        return {
                            backgroundColor: 'transparent',
                            title: {
                                text: 'No data available',
                                left: 'center',
                                top: 'center',
                                textStyle: {
                                    color: '#94a3b8',
                                    fontSize: 16
                                }
                            },
                            xAxis: { type: 'category', data: [] },
                            yAxis: { type: 'value' },
                            series: []
                        };
                    }

                    const sizes = tableData.map(d => {
                        // Handle both "45.32 MB" and numeric formats
                        if (typeof d.size === 'string') {
                            return parseFloat(d.size);
                        }
                        return d.size_mb || parseFloat(d.size) || 0;
                    });

                    return {
                        backgroundColor: 'transparent',
                        tooltip: {
                            trigger: 'axis',
                            axisPointer: { type: 'shadow' },
                            backgroundColor: 'rgba(255, 255, 255, 0.96)',
                            borderColor: '#e2e8f0',
                            borderWidth: 1,
                            textStyle: { color: '#1e293b' },
                            formatter: function(params) {
                                if (!params || !params[0]) return '';
                                
                                const dataIndex = params[0].dataIndex;
                                const d = tableData[dataIndex];
                                
                                return `
                                    <div style="font-weight:600;margin-bottom:8px;color:#0d9488">
                                        <i class="fas fa-table" style="margin-right:6px;"></i>${d.table || d.label}
                                    </div>
                                    <div style="display:flex;flex-direction:column;gap:6px;margin:8px 0;">
                                        <div style="display:flex;justify-content:space-between;gap:16px;">
                                            <span style="color:#64748b">Records:</span>
                                            <span style="font-weight:600;color:#0f172a">${(d.records || 0).toLocaleString()}</span>
                                        </div>
                                        <div style="display:flex;justify-content:space-between;gap:16px;">
                                            <span style="color:#64748b">Size:</span>
                                            <span style="font-weight:600;color:#0f172a">${d.size || (d.size_mb + ' MB')}</span>
                                        </div>
                                        <div style="display:flex;justify-content:space-between;gap:16px;">
                                            <span style="color:#64748b">Growth:</span>
                                            <span style="font-weight:600;color:${d.growth && d.growth.includes('+') ? '#10b981' : '#ef4444'}">${d.growth || '+0%'}</span>
                                        </div>
                                        <div style="display:flex;justify-content:space-between;gap:16px;margin-top:4px;padding-top:6px;border-top:1px solid #f1f5f9;">
                                            <span style="color:#64748b">Status:</span>
                                            <span style="font-weight:600;display:flex;align-items:center;gap:4px;">
                                                <span style="width:8px;height:8px;border-radius:50%;background:${
                                                    d.status === 'critical' ? '#ef4444' : 
                                                    d.status === 'warning' ? '#f59e0b' : 
                                                    '#10b981'
                                                };box-shadow:0 0 8px rgba(${
                                                    d.status === 'critical' ? '239,68,68' : 
                                                    d.status === 'warning' ? '245,158,11' : 
                                                    '16,185,129'
                                                },0.5);"></span>
                                                ${d.status || 'unknown'}
                                            </span>
                                        </div>
                                    </div>
                                `;
                            }
                        },
                        toolbox: {
                            feature: {
                                saveAsImage: { pixelRatio: 2, title: 'Download' },
                                dataView: { readOnly: true, title: 'Data View', lang: ['Data View', 'Close', 'Refresh'] }
                            },
                            iconStyle: { borderColor: '#64748b' },
                            right: 20,
                            top: 8
                        },
                        grid: {
                            left: '3%',
                            right: '4%',
                            bottom: '10%',
                            top: '10%',
                            containLabel: true
                        },
                        xAxis: {
                            type: 'category',
                            data: tableData.map(d => {
                                // Truncate long table names
                                const name = d.table || d.label || 'unknown';
                                return name.length > 20 ? name.substring(0, 17) + '...' : name;
                            }),
                            axisLine: { lineStyle: { color: '#e2e8f0' } },
                            axisLabel: { 
                                color: '#64748b',
                                rotate: 45,
                                fontSize: 10,
                                interval: 0
                            },
                            splitLine: { show: false }
                        },
                        yAxis: {
                            type: 'value',
                            name: 'Size (MB)',
                            nameTextStyle: { 
                                color: '#64748b',
                                fontSize: 11
                            },
                            axisLine: { show: false },
                            axisLabel: { 
                                color: '#64748b',
                                fontSize: 10
                            },
                            splitLine: { 
                                lineStyle: { 
                                    color: '#f1f5f9',
                                    type: 'dashed'
                                } 
                            }
                        },
                        series: [{
                            type: 'bar',
                            barWidth: '60%',
                            itemStyle: {
                                borderRadius: [8, 8, 0, 0],
                                color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                                    { offset: 0, color: COLORS.primary },
                                    { offset: 0.5, color: COLORS.secondary },
                                    { offset: 1, color: COLORS.info }
                                ])
                            },
                            emphasis: {
                                itemStyle: {
                                    color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                                        { offset: 0, color: COLORS.accent },
                                        { offset: 0.5, color: COLORS.purple },
                                        { offset: 1, color: COLORS.pink }
                                    ]),
                                    borderColor: '#fff',
                                    borderWidth: 2
                                },
                                focus: 'series'
                            },
                            data: sizes,
                            label: {
                                show: false,
                                position: 'top',
                                color: '#64748b',
                                fontSize: 10,
                                formatter: function(params) {
                                    return params.value.toFixed(1) + ' MB';
                                }
                            }
                        }],
                        animationDuration: 1500,
                        animationEasing: 'cubicOut'
                    };
                };

                
                // ============ DATA FETCHING FUNCTIONS ============
                const fetchSummary = async () => {
                    summaryLoading.value = true;
                    try {
                        let data;
                        if (USE_REAL_DATA) {
                            data = await fetchRealAnalyticsData('summary');
                        } else {
                            data = await fetchAnalyticsData('summary');
                        }
                        
                        summaryCards.value[0].data = data.totalSubscribers;
                        summaryCards.value[1].data = data.activeCampaigns;
                        summaryCards.value[2].data = data.emailsSent;
                        summaryCards.value[3].data = data.avgOpenRate;
                        summaryCards.value[4].data = data.clickRate;
                        summaryCards.value[5].data = data.revenue;
                    } catch (error) {
                        console.error('Error fetching summary:', error);
                    } finally {
                        summaryLoading.value = false;
                    }
                };
                
                const fetchSubscriberChart = async (days = 30) => {
                    chartsLoading.subscriber = true;
                    try {
                        const data = USE_REAL_DATA 
                            ? await fetchRealAnalyticsData('subscriberGrowth', { days })
                            : await fetchAnalyticsData('subscriberGrowth', { days });
                        
                        const options = buildAreaChartOptions('Subscriber Growth', {
                            dates: data.dates,
                            daily: data.newSubscribers,
                            cumulative: data.cumulative
                        }, GRADIENTS.primary);
                        
                        options.series.push({
                            name: 'Unsubscribes',
                            type: 'line',
                            smooth: true,
                            symbol: 'circle',
                            symbolSize: 4,
                            yAxisIndex: 1,
                            itemStyle: { color: COLORS.danger },
                            lineStyle: { width: 1, color: COLORS.danger, type: 'dotted' },
                            data: data.unsubscribes
                        });
                        
                        await nextTick();
                        subscriberChart.value?.initChart(options);
                    } catch (error) {
                        console.error('Error fetching subscriber chart:', error);
                    } finally {
                        chartsLoading.subscriber = false;
                    }
                };
                
                const fetchEmailSendingChart = async (days = 30) => {
                    chartsLoading.sending = true;
                    try {
                        const data = USE_REAL_DATA 
                            ? await fetchRealAnalyticsData('emailSending', { days })
                            : await fetchAnalyticsData('emailSending', { days });
                        
                        const options = buildAreaChartOptions('Email Sending', {
                            dates: data.dates,
                            daily: data.sent,
                            cumulative: data.cumulative
                        }, GRADIENTS.info);
                        
                        options.series.push({
                            name: 'Delivered',
                            type: 'line',
                            smooth: true,
                            symbol: 'circle',
                            symbolSize: 4,
                            itemStyle: { color: COLORS.success },
                            lineStyle: { width: 2, color: COLORS.success },
                            data: data.delivered
                        });
                        
                        options.series.push({
                            name: 'Bounced',
                            type: 'line',
                            smooth: true,
                            symbol: 'circle',
                            symbolSize: 4,
                            itemStyle: { color: COLORS.danger },
                            lineStyle: { width: 1, color: COLORS.danger, type: 'dashed' },
                            data: data.bounced
                        });
                        
                        await nextTick();
                        emailSendingChart.value?.initChart(options);
                    } catch (error) {
                        console.error('Error fetching email sending chart:', error);
                    } finally {
                        chartsLoading.sending = false;
                    }
                };
                
                const fetchEmailOpensChart = async (days = 30) => {
                    chartsLoading.opens = true;
                    try {
                        const data = USE_REAL_DATA 
                            ? await fetchRealAnalyticsData('emailOpens', { days })
                            : await fetchAnalyticsData('emailOpens', { days });
                        
                        const options = buildLineChartOptions('Email Opens', {
                            dates: data.dates,
                            daily: data.opens,
                            cumulative: data.cumulative
                        }, GRADIENTS.accent);
                        
                        options.series.push({
                            name: 'Unique Opens',
                            type: 'line',
                            smooth: true,
                            symbol: 'triangle',
                            symbolSize: 6,
                            itemStyle: { color: COLORS.lime },
                            lineStyle: { width: 2, color: COLORS.lime },
                            data: data.uniqueOpens
                        });
                        
                        await nextTick();
                        emailOpensChart.value?.initChart(options);
                    } catch (error) {
                        console.error('Error fetching email opens chart:', error);
                    } finally {
                        chartsLoading.opens = false;
                    }
                };
                
                const fetchEmailClicksChart = async (days = 30) => {
                    chartsLoading.clicks = true;
                    try {
                        const data = USE_REAL_DATA 
                            ? await fetchRealAnalyticsData('emailClicks', { days })
                            : await fetchAnalyticsData('emailClicks', { days });
                        
                        const options = buildLineChartOptions('Link Clicks', {
                            dates: data.dates,
                            daily: data.clicks,
                            cumulative: data.cumulative
                        }, GRADIENTS.purple);
                        
                        options.series.push({
                            name: 'Unique Clicks',
                            type: 'line',
                            smooth: true,
                            symbol: 'rect',
                            symbolSize: 6,
                            itemStyle: { color: COLORS.pink },
                            lineStyle: { width: 2, color: COLORS.pink },
                            data: data.uniqueClicks
                        });
                        
                        await nextTick();
                        emailClicksChart.value?.initChart(options);
                    } catch (error) {
                        console.error('Error fetching email clicks chart:', error);
                    } finally {
                        chartsLoading.clicks = false;
                    }
                };

                // Load filter options from backend
                const loadActivityLogFilterOptions = async () => {
                    try {
                        const data = await makeAjaxRequest('ccspmailer_get_activity_log_filter_options', {});
                        
                        if (data && data.activity_types) {
                            availableActivityTypes.value = data.activity_types;
                        }
                        if (data && data.actions) {
                            availableActions.value = data.actions;
                        }
                        if (data && data.actors) {
                            availableActors.value = data.actors;
                        }
                        if (data && data.statuses) {
                            availableStatuses.value = data.statuses;
                        }
                        
                        console.log('Filter options loaded:', {
                            types: availableActivityTypes.value.length,
                            actions: availableActions.value.length,
                            actors: availableActors.value.length,
                            statuses: availableStatuses.value.length
                        });
                    } catch (error) {
                        console.error('Error loading filter options:', error);
                        // Fallback to default options if loading fails
                        availableActivityTypes.value = [
                            { value: 'system_event', label: 'System' },
                            { value: 'subscriber_action', label: 'Subscriber' },
                            { value: 'campaign_action', label: 'Campaign' }
                        ];
                        availableStatuses.value = [
                            { value: 'info', label: 'Info' },
                            { value: 'success', label: 'Success' },
                            { value: 'warning', label: 'Warning' },
                            { value: 'error', label: 'Error' }
                        ];
                    }
                };
                
                const fetchActivityLog = async () => {
                    activityLoading.value = true;
                    try {
                        // Format date range for backend
                        let daterangeParam = null;
                        if (dateRangeFilter.value && Array.isArray(dateRangeFilter.value) && dateRangeFilter.value.length === 2) {
                            daterangeParam = [
                                new Date(dateRangeFilter.value[0]).toISOString().split('T')[0],
                                new Date(dateRangeFilter.value[1]).toISOString().split('T')[0]
                            ];
                        }

                        const data = USE_REAL_DATA 
                            ? await makeAjaxRequest('ccspmailer_get_activity_logs_dashboard', {
                                page: currentPage.value,
                                per_page: pageSize.value,
                                search: activitySearch.value,
                                filter_type: activityFilter.value,
                                filter_action: actionFilter.value,      // NEW
                                filter_actor: actorFilter.value,        // NEW
                                filter_status: statusFilter.value,
                                filter_daterange: daterangeParam        // NEW
                            })
                            : await fetchAnalyticsData('activityLog');
                        
                        // Handle new response structure
                        if (USE_REAL_DATA && data && data.activities) {
                            activities.value = data.activities;
                            activityTotalCount.value = parseInt(data.total) || 0;
                            console.log('Activity log fetched:', {
                                activities: activities.value.length,
                                total: activityTotalCount.value,
                                page: currentPage.value,
                                pageSize: pageSize.value
                            });
                        } else if (Array.isArray(data)) {
                            // Fallback for dummy data
                            activities.value = data;
                            activityTotalCount.value = data.length;
                        } else {
                            // Fallback if no data
                            activities.value = [];
                            activityTotalCount.value = 0;
                        }
                    } catch (error) {
                        console.error('Error fetching activity log:', error);
                        activities.value = [];
                        activityTotalCount.value = 0;
                    } finally {
                        activityLoading.value = false;
                    }
                };

                //  Refresh function
                const refreshActivityLog = async () => {
                    currentPage.value = 1;  // Reset to first page
                    await fetchActivityLog();
                };
                
                const fetchDbStats = async () => {
                    dbLoading.value = true;
                    try {
                        const data = USE_REAL_DATA 
                            ? await fetchRealAnalyticsData('databaseStats')
                            : await fetchAnalyticsData('databaseStats');
                        
                        // Handle new response structure
                        let tableStats = data;
                        let totalSizeMb = 0;
                        let overallHealth = 'healthy';

                        // If new structure with metadata
                        if (data.tables && Array.isArray(data.tables)) {
                            tableStats = data.tables;
                            totalSizeMb = data.total_size_mb || 0;
                            overallHealth = data.overall_health_status || 'healthy';
                        } else if (Array.isArray(data)) {
                            // Old format - just array of tables
                            tableStats = data;
                            // Calculate total if not provided
                            tableStats.forEach(t => {
                                totalSizeMb += parseFloat(t.size) || 0;
                            });
                        }

                        // Update dbStats for table display
                        dbStats.value = tableStats;

                        // UPDATE: Use reactive object instead of window.dbMetadata
                        dbMetadata.totalSize = totalSizeMb;
                        dbMetadata.health = overallHealth;
                        dbMetadata.mysqlVersion = data.mysql_version || '';
                        dbMetadata.diskFree = data.disk_free_mb || 0;
                        dbMetadata.database = data.database_name || DB_NAME;
                        dbMetadata.timestamp = data.timestamp || new Date().toLocaleString();

                        await nextTick();
                        const chartOptions = buildBarChartOptions(tableStats, totalSizeMb);
                        dbChart.value?.initChart(chartOptions);

                    } catch (error) {
                        console.error('Error fetching database stats:', error);
                        // Fallback to dummy data
                        if (!USE_REAL_DATA) {
                            const dummyData = await fetchAnalyticsData('databaseStats');
                            dbStats.value = dummyData;
                            
                            // Set default metadata
                            dbMetadata.totalSize = 0;
                            dbMetadata.health = 'healthy';
                            dummyData.forEach(t => {
                                dbMetadata.totalSize += parseFloat(t.size) || 0;
                            });
                            
                            await nextTick();
                            const chartOptions = buildBarChartOptions(dummyData);
                            dbChart.value?.initChart(chartOptions);
                        }
                    } finally {
                        dbLoading.value = false;
                    }
                };


                // new geo chart start 

                
                const fetchGeoLocationData = async () => {
                    chartsLoading.geo = true;
                    try {
                        // ✅ Call loadGeoData on the component which handles all logic
                        if (geoChart.value && geoChart.value.loadGeoData) {
                            await geoChart.value.loadGeoData();
                        } else {
                            console.warn('Geo chart component not ready');
                        }
                    } catch (error) {
                        console.error('Error fetching geo data:', error);
                        ElNotification({
                            title: 'Error',
                            message: 'Failed to load geographic data: ' + error.message,
                            type: 'error'
                        });
                    } finally {
                        chartsLoading.geo = false;
                    }
                };

                // FIND the fetchDeviceBreakdownData function and REPLACE it with this:

                const fetchDeviceBreakdownData = async () => {
                    chartsLoading.device = true;
                    try {
                        // ✅ Call loadDeviceData on the component
                        if (deviceChart.value && deviceChart.value.loadDeviceData) {
                            await deviceChart.value.loadDeviceData();
                        } else {
                            console.warn('Device chart component not ready');
                        }
                    } catch (error) {
                        console.error('Error fetching device data:', error);
                        ElNotification({
                            title: 'Error',
                            message: 'Failed to load device data: ' + error.message,
                            type: 'error'
                        });
                    } finally {
                        chartsLoading.device = false;
                    }
                };




                // new geochart ends
                
                const setPeriod = (p) => {
                    period.value = p;
                    const days = parseInt(p);
                    fetchSubscriberChart(days);
                    fetchEmailSendingChart(days);
                    fetchEmailOpensChart(days);
                    fetchEmailClicksChart(days);
                };
                
                const updateSubscriberChart = (days) => fetchSubscriberChart(days);
                const updateEmailSendingChart = (days) => fetchEmailSendingChart(days);
                const updateEmailOpensChart = (days) => fetchEmailOpensChart(days);
                const updateEmailClicksChart = (days) => fetchEmailClicksChart(days);
                
                const refreshAll = async () => {
                    refreshing.value = true;
                    try {
                        await Promise.all([
                            fetchSummary(),
                            fetchSubscriberChart(),
                            fetchEmailSendingChart(),
                            fetchEmailOpensChart(),
                            fetchEmailClicksChart(),
                            fetchActivityLog(),
                            fetchDbStats()
                        ]);
                        lastUpdated.value = new Date().toLocaleString();
                        ElNotification({ 
                            title: 'Success', 
                            message: 'Data refreshed successfully', 
                            type: 'success',
                            position: 'bottom-right',
                            duration: 3000
                        });

                    } catch (error) {
                        console.error('Error refreshing data:', error);
                        ElNotification({ 
                            title: 'Error', 
                            message: 'Failed to refresh data',
                            type: 'error',
                            position: 'bottom-right',
                            duration: 3000
                        });
                    } finally {
                        refreshing.value = false;
                    }
                };
                
                const exportReport = () => {
                    ElNotification({ 
                        title: 'Info', 
                        message: 'Exporting report...', 
                        type: 'info', 
                        position: 'bottom-right',
                        duration: 3000
                    });
                };
                
                onMounted(async () => {
                    // Load filter options FIRST
                    await loadActivityLogFilterOptions();
    
                    // Load base data
                    await Promise.all([
                        fetchSummary(),
                        fetchSubscriberChart(),
                        fetchEmailSendingChart(),
                        fetchEmailOpensChart(),
                        fetchEmailClicksChart(),
                        fetchActivityLog(),
                        fetchDbStats()
                    ]);

                    // Load geo and device data with delay to ensure components are mounted
                    await nextTick();
                    
                    setTimeout(async () => {
                        try {
                            await fetchGeoLocationData();
                        } catch (error) {
                            console.error('Geo data load error:', error);
                        }

                        try {
                            await fetchDeviceBreakdownData();
                        } catch (error) {
                            console.error('Device data load error:', error);
                        }
                    }, 500); // Small delay to ensure components are fully mounted
                    
                    
                    // for the interaction geo chart
                    setTimeout(async () => {
                        try {
                            await fetchInteractionDeviceData();
                        } catch (error) {
                            console.error('Interaction device data load error:', error);
                        }

                        try {
                            await fetchGeoInteractionData();
                        } catch (error) {
                            console.error('Geo interaction data load error:', error);
                        }
                    }, 500);

                    // Watch for page or page size changes
                    watch([currentPage, pageSize], async () => {
                        await fetchActivityLog();
                    });

                    // Watch for filter/search changes
                    watch([activitySearch, activityFilter, actionFilter, actorFilter, statusFilter, dateRangeFilter], async () => {
                        currentPage.value = 1;  // Reset to first page when filters change
                        await fetchActivityLog();
                    });



                });
                
                return {
                    dataSource,
                    period,
                    refreshing,
                    lastUpdated,
                    summaryLoading,
                    activityLoading,
                    dbLoading,
                    chartsLoading,
                    summaryCards,
                    activities,
                    activitySearch,
                    activityFilter,

                    actionFilter,              // NEW
                    actorFilter,               // NEW
                    
                    dateRangeFilter,           // NEW
                    dateRangeShortcuts,        // NEW
                    availableActivityTypes,    // NEW
                    availableActions,          // NEW
                    availableActors,           // NEW
                    availableStatuses,         // NEW
                    


                    refreshActivityLog,
                    handleActivitySearchEnter, 
                    activityTotalCount,
                    statusFilter,
                    currentPage,
                    pageSize,
                    filteredActivities,
                    paginatedActivities,
                    dbStats,
                    dbMetadata,
                    subscriberChart,
                    emailSendingChart,
                    emailOpensChart,
                    emailClicksChart,
                    dbChart,
                    getTypeIcon,
                    formatActivityType,
                    getInitials,
                    getStatusType,
                    formatTimestamp,
                    formatTimeago,
                    tableRowClass,

                    // NEW:metadata helper functions
                    parseMetadata,
                    formatMetadataKey,
                    formatMetadataValue,
                    getMetadataTagType,

                    setPeriod,
                    updateSubscriberChart,
                    updateEmailSendingChart,
                    updateEmailOpensChart,
                    updateEmailClicksChart,
                    refreshAll,
                    exportReport,



                    // Add to return statement
                    geoChart,
                    deviceChart,
                    fetchGeoLocationData,
                    fetchDeviceBreakdownData,

                    interactionDeviceChart,
                    geoInteractionChart,
                    fetchInteractionDeviceData,
                    fetchGeoInteractionData,
                };
            }
    };

    const app = createApp(AnalyticsApp);
    app.component('SummaryCard', SummaryCard);
    app.component('ChartCard', ChartCard);
    app.component('GeoLocationChart', GeoLocationChart);
    app.component('DeviceBreakdownChart', DeviceBreakdownChart);
   
    app.component('interaction-device-breakdown-chart', InteractionDeviceBreakdownChart);
    app.component('geo-interaction-map-chart', GeoInteractionMapChart);
    
    // for (const [key, component] of Object.entries(ElementPlusIconsVue || {})) {
    //     app.component(key, component);
    // }
    
    app.use(ElementPlus, {
            zIndex: 99999
        });
    app.mount('#cccspmailer-analytics-vue');


    export default AnalyticsApp;