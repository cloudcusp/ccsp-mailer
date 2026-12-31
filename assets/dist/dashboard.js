import { t8 } from 'i18n_helper';
import { createApp, ref, reactive, computed, onMounted,onUnmounted, watch, nextTick } from 'vue';
import ElementPlus,{ElNotification, ElLoading, ElMessage, ElMessageBox} from 'element-plus';
import * as echarts from 'echarts';

import {
    useRouter,
    useRoute
} from 'vue-router';

// For translation use strings like this in your code, and they will be picked up by the POT generator:

console.log(
    t8('TEST TRANSLATION STRING', 'ccsp-mailer')
);

    // ✅ REAL DATA TOGGLE - Set to false for dummy data, true for real data
    const USE_REAL_DATA = true;
    const AJAX_NONCE = ccspmailer_admin?.nonce || '';
    const AJAX_URL = ccspmailer_admin?.ajax_url || '';



    // Color Palette for Light Theme
     
    // Refined professional color palette (indigo-forward).
    // NOTE: stat colors come from the backend (stat.color); this palette
    // drives chart lines + dummy fallback data only, so changing it does
    // not affect the real data returned by the backend.
    const COLORS = {
        primary: '#6366f1',   // Indigo
        secondary: '#8b5cf6', // Violet
        accent: '#f59e0b',    // Amber
        danger: '#ef4444',
        success: '#10b981',
        info: '#3b82f6',
        purple: '#a855f7',
        pink: '#ec4899',
        text: '#1e293b',
        textMuted: '#64748b',
        border: '#e2e8f0',
        bg: '#f8fafc'
    };

    // ✅ AJAX SERVICE WITH REAL DATA SUPPORT - Compatible with class-ccsp-analytics-vue.php
    const ajaxService = {
        delay: (ms) => new Promise(resolve => setTimeout(resolve, ms)),
        
        /**
         * Real data fetching - uses WordPress ajax_url and AJAX handler
         * Calls: handle_analytics_data() in class-ccsp-analytics-vue.php
         * Action: ccspmailer_admin_analytics_data
         */

        getRealAdminInfo: async () => {
            try {
                const response = await fetch(ajaxurl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams({
                        action: 'ccspmailer_admin_analytics_data',
                        admin_analytics_action: 'get_dashboard_admin_info',
                        nonce: ccspmailer_admin.nonce
                    })
                });
                const data = await response.json();
                if (data.success) {
                    return data.data || {};
                }
                console.warn('Admin info error:', data.data);
                return {};
            } catch (error) {
                console.error('Error fetching admin info:', error);
                return {};
            }
        },
        
        getRealDashboardStats: async () => {
            try {
                const response = await fetch(ajaxurl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams({
                        action: 'ccspmailer_admin_analytics_data',
                        admin_analytics_action: 'get_dashboard_stats',
                        nonce: ccspmailer_admin.nonce
                    })
                });
                const data = await response.json();
                if (data.success) {
                    return data.data || [];
                }
                console.warn('Dashboard stats error:', data.data);
                return [];
            } catch (error) {
                console.error('Error fetching dashboard stats:', error);
                return [];
            }
        },

        getRealChartData: async (type, days = 30) => {
            try {
                const response = await fetch(ajaxurl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams({
                        action: 'ccspmailer_admin_analytics_data',
                        admin_analytics_action: 'get_dashboard_chart_data',
                        type: type,
                        days: days,
                        nonce: ccspmailer_admin.nonce
                    })
                });
                const data = await response.json();
                if (data.success) {
                    return data.data || { dates: [], data: [], label: '' };
                }
                console.warn('Chart data error:', data.data);
                return { dates: [], data: [], label: '' };
            } catch (error) {
                console.error('Error fetching chart data:', error);
                return { dates: [], data: [], label: '' };
            }
        },

        getRealEmailPerformance: async () => {
            try {
                const response = await fetch(ajaxurl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams({
                        action: 'ccspmailer_admin_analytics_data',
                        admin_analytics_action: 'get_dashboard_email_performance',
                        nonce: ccspmailer_admin.nonce
                    })
                });
                const data = await response.json();
                if (data.success) {
                    return data.data || [];
                }
                console.warn('Email performance error:', data.data);
                return [];
            } catch (error) {
                console.error('Error fetching email performance:', error);
                return [];
            }
        },

        getRealGettingStarted: async () => {
            try {
                const response = await fetch(ajaxurl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams({
                        action: 'ccspmailer_admin_analytics_data',
                        admin_analytics_action: 'get_dashboard_getting_started',
                        nonce: ccspmailer_admin.nonce
                    })
                });
                const data = await response.json();
                if (data.success) {
                    return data.data || { completed: 0, total: 0, steps: [] };
                }
                console.warn('Getting started error:', data.data);
                return { completed: 0, total: 0, steps: [] };
            } catch (error) {
                console.error('Error fetching getting started:', error);
                return { completed: 0, total: 0, steps: [] };
            }
        },

        getRealRecentCampaigns: async () => {
            try {
                const response = await fetch(ajaxurl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams({
                        action: 'ccspmailer_admin_analytics_data',
                        admin_analytics_action: 'get_dashboard_recent_campaigns',
                        nonce: ccspmailer_admin.nonce
                    })
                });
                const data = await response.json();
                if (data.success) {
                    return data.data || [];
                }
                console.warn('Recent campaigns error:', data.data);
                return [];
            } catch (error) {
                console.error('Error fetching recent campaigns:', error);
                return [];
            }
        },

        getRealRecentSubscribers: async () => {
            try {
                const response = await fetch(ajaxurl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams({
                        action: 'ccspmailer_admin_analytics_data',
                        admin_analytics_action: 'get_dashboard_recent_subscribers',
                        nonce: ccspmailer_admin.nonce
                    })
                });
                const data = await response.json();
                if (data.success) {
                    return data.data || [];
                }
                console.warn('Recent subscribers error:', data.data);
                return [];
            } catch (error) {
                console.error('Error fetching recent subscribers:', error);
                return [];
            }
        },

        getRealAutomationActivity: async () => {
            try {
                const response = await fetch(ajaxurl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams({
                        action: 'ccspmailer_admin_analytics_data',
                        admin_analytics_action: 'get_dashboard_automation_activity',
                        nonce: ccspmailer_admin.nonce
                    })
                });
                const data = await response.json();
                if (data.success) {
                    return data.data || [];
                }
                console.warn('Automation activity error:', data.data);
                return [];
            } catch (error) {
                console.error('Error fetching automation activity:', error);
                return [];
            }
        },

       
        getRealPushNotificationStats: async () => {
            try {
                const response = await fetch(ajaxurl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams({
                        action: 'ccspmailer_admin_analytics_data',
                        admin_analytics_action: 'get_dashboard_push_notification_stats',
                        nonce: ccspmailer_admin.nonce
                    })
                });
                const data = await response.json();
                if (data.success) {
                    return data.data || [];
                }
                console.warn('Push notification stats error:', data.data);
                return [];
            } catch (error) {
                console.error('Error fetching push notification stats:', error);
                return [];
            }
        },

        getRealAutomationStats: async () => {
            try {
                const response = await fetch(ajaxurl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams({
                        action: 'ccspmailer_admin_analytics_data',
                        admin_analytics_action: 'get_dashboard_automation_stats',
                        nonce: ccspmailer_admin.nonce
                    })
                });
                const data = await response.json();
                if (data.success) {
                    return data.data || [];
                }
                console.warn('Automation stats error:', data.data);
                return [];
            } catch (error) {
                console.error('Error fetching automation stats:', error);
                return [];
            }
        },
        // Dummy fallback data:
        getAutomationStats: async () => {
            await ajaxService.delay(300);
            return [
                { id: 1, label: 'Active Automations', value: 12, icon: 'fas fa-robot', color: COLORS.primary, change: '+3%' },
                { id: 2, label: 'Triggered This Week', value: 1524, icon: 'fas fa-bolt', color: COLORS.secondary, change: '+15%' },
                { id: 3, label: 'Avg Enrollment Rate', value: '67.5%', icon: 'fas fa-chart-pie', color: COLORS.success, change: '+4.2%' },
                { id: 4, label: 'Completion Rate', value: '82.3%', icon: 'fas fa-check-double', color: COLORS.accent, change: '+2.8%' }
            ];
        },

        getRealRecentActivities: async (filter = 'all') => {
            try {
                const response = await fetch(ajaxurl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams({
                        action: 'ccspmailer_admin_analytics_data',
                        admin_analytics_action: 'get_dashboard_recent_activities',
                        filter: filter,
                        nonce: ccspmailer_admin.nonce
                    })
                });
                const data = await response.json();
                if (data.success) {
                    return data.data || [];
                }
                console.warn('Recent activities error:', data.data);
                return [];
            } catch (error) {
                console.error('Error fetching recent activities:', error);
                return [];
            }
        },

        // Dummy data methods (keep as fallback)
        getPushNotificationStats: async () => {
            await ajaxService.delay(300);
            return [
                { id: 1, label: 'Total FCM Tokens', value: 5234, icon: 'fas fa-key', color: COLORS.primary, change: '+5%' },
                { id: 2, label: 'Active Devices', value: 3821, icon: 'fas fa-mobile-alt', color: COLORS.secondary, change: '+12%' },
                { id: 3, label: 'New This Week', value: 342, icon: 'fas fa-plus-circle', color: COLORS.success, change: '+8%' },
                { id: 4, label: 'Delivery Rate', value: '94.2%', icon: 'fas fa-check-double', color: COLORS.accent, change: '+2.1%' }
            ];
        },

        getRecentActivities: async (filter = 'all') => {
            await ajaxService.delay(300);
            const activities = [
                { 
                    id: 1, 
                    type: 'subscriber_action', 
                    action: 'subscriber_added', 
                    actor: 'admin', 
                    details: 'New subscriber john@example.com added to Newsletter Subscribers',
                    time: '5 min ago',
                    severity: 'success',
                    metadata: { email: 'john@example.com', list: 'Newsletter Subscribers', source: 'api' }
                },
                { 
                    id: 2, 
                    type: 'campaign_action', 
                    action: 'campaign_sent', 
                    actor: 'automation', 
                    details: 'Campaign "Summer Sale" sent to 500 subscribers',
                    time: '1 hour ago',
                    severity: 'info',
                    metadata: { campaign: 'Summer Sale', recipients: 500, status: 'completed' }
                },
                { 
                    id: 3, 
                    type: 'system_event', 
                    action: 'email_bounced', 
                    actor: 'system', 
                    details: 'Email bounce detected for invalid@mail.test',
                    time: '2 hours ago',
                    severity: 'warning',
                    metadata: { email: 'invalid@mail.test', type: 'hard_bounce', smtp_code: '550' }
                },
                { 
                    id: 4, 
                    type: 'subscriber_action', 
                    action: 'tag_added', 
                    actor: 'admin', 
                    details: 'Tag "VIP" added to subscriber jane@example.com',
                    time: '3 hours ago',
                    severity: 'success',
                    metadata: { email: 'jane@example.com', tag: 'VIP', source: 'manual' }
                },
                { 
                    id: 5, 
                    type: 'system_event', 
                    action: 'automation_triggered', 
                    actor: 'automation', 
                    details: 'Automation "Welcome Series" triggered for new subscriber',
                    time: '4 hours ago',
                    severity: 'info',
                    metadata: { automation: 'Welcome Series', subscriber_count: 3 }
                }
            ];
            return activities;
        },

        // Keep dummy data functions as fallback
        getAdminInfo: async () => {
            await ajaxService.delay(200);
            return {
                admin_name: 'John Administrator',
                admin_email: 'admin@example.com',
                admin_initials: 'JA',
                avatar_url: '',
                avatar_bg_color: '#3b82f6',
                first_name: 'John',
                last_name: 'Administrator',
                user_id: 1
            };
        },
        getDashboardStats: async () => {
            await ajaxService.delay(300);
            return [
                { id: 1, label: 'Total Subscribers', value: 12453, icon: 'fas fa-users', color: COLORS.primary, change: '+12%' },
                { id: 2, label: 'Emails Sent', value: 84520, icon: 'fas fa-paper-plane', color: COLORS.info, change: '+8%' },
                { id: 3, label: 'Open Rate', value: '24.8%', icon: 'fas fa-envelope-open', color: COLORS.secondary, change: '+2.1%' },
                { id: 4, label: 'Click Rate', value: '3.2%', icon: 'fas fa-mouse-pointer', color: COLORS.accent, change: '-0.4%' }
            ];
        },

        getChartData: async (type, days = 30) => {
            await ajaxService.delay(400);
            const dates = [];
            const today = new Date();
            for (let i = days - 1; i >= 0; i--) {
                const date = new Date(today);
                date.setDate(date.getDate() - i);
                dates.push(date.toISOString().split('T')[0]);
            }

            const genData = (min, max) => dates.map(() => Math.floor(Math.random() * (max - min + 1)) + min);

            switch(type) {
                case 'subscriber':
                    return { dates, data: genData(10, 150), label: 'New Subscribers' };
                case 'sending':
                    return { dates, data: genData(500, 2000), label: 'Emails Sent' };
                case 'opens':
                    return { dates, data: genData(100, 500), label: 'Email Opens' };
                case 'clicks':
                    return { dates, data: genData(20, 150), label: 'Link Clicks' };
                default:
                    return { dates, data: [], label: '' };
            }
        },

        getEmailPerformance: async () => {
            await ajaxService.delay(300);
            return [
                { name: 'Sent', value: 10000, percent: 100 },
                { name: 'Delivered', value: 9800, percent: 98.0 },
                { name: 'Opened', value: 2450, percent: 24.5 },
                { name: 'Clicked', value: 367, percent: 3.7 },
                { name: 'Bounced', value: 200, percent: 2.0 }
            ];
        },

        getGettingStarted: async () => {
            await ajaxService.delay(200);
            return {
                completed: 3,
                total: 6,
                steps: [
                    { title: 'Set up your profile', done: true, icon: 'fas fa-user-circle' },
                    { title: 'Configure SMTP settings', done: true, icon: 'fas fa-cog' },
                    { title: 'Import contacts', done: true, icon: 'fas fa-users' },
                    { title: 'Create Your first List & Tag', done: false, icon: 'fas fa-list'},
                    { title: 'Create your first campaign', done: false, icon: 'fas fa-bullhorn' },
                    { title: 'Review reports', done: false, icon: 'fas fa-chart-bar' }
                ]
            };
        },

        getRecentCampaigns: async () => {
            await ajaxService.delay(400);
            // Return empty array to test fallback:
            // return []; 
            return [
                { id: 1, name: 'Summer Sale Announcement', status: 'Sent', sent: 4500, opens: '24%', clicks: '3.2%', date: '2024-01-15' },
                { id: 2, name: 'Monthly Newsletter', status: 'Draft', sent: 0, opens: '-', clicks: '-', date: '2024-01-14' },
                { id: 3, name: 'Product Update', status: 'Sent', sent: 8200, opens: '28%', clicks: '4.1%', date: '2024-01-10' }
            ];
        },

        getRecentSubscribers: async () => {
            await ajaxService.delay(300);
            const names = ['John Doe', 'Jane Smith', 'Mike Johnson', 'Emily Davis', 'Chris Wilson', 'Sarah Brown', 'Alex Thompson', 'Lisa White', 'Tom Harris', 'Anna Moore'];
            return names.map((name, i) => ({
                id: i + 1,
                name: name,
                email: `${name.toLowerCase().replace(' ', '.')}@example.com`,
                date: new Date(Date.now() - i * 3600000).toLocaleString()
            }));
        },

        getAutomationActivity: async () => {
            await ajaxService.delay(300);
            const actions = [
                { action: 'User subscribed via API', time: '5 min ago', icon: 'fas fa-plug', color: COLORS.purple },
                { action: 'Sequence #3 triggered', time: '15 min ago', icon: 'fas fa-robot', color: COLORS.info },
                { action: 'Bounce detected', time: '1 hour ago', icon: 'fas fa-exclamation-triangle', color: COLORS.accent },
                { action: 'New lead imported', time: '2 hours ago', icon: 'fas fa-user-plus', color: COLORS.success },
                { action: 'Campaign completed', time: '3 hours ago', icon: 'fas fa-check-circle', color: COLORS.primary }
            ];
            return actions;
        }

        
    };

    // Main Dashboard Application
    const DashboardApp = {
        template: `
<div class="ccspdash_dashboard-container">
                <!-- Main Content Area (Left) -->
                <div class="ccspdash_main-content">

                    <!-- Greetings to admin -->
                    <div class="ccspdash_greeting-section">
                        <el-skeleton v-if="adminInfoLoading" :rows="1" animated />
                        <div v-else class="ccspdash_greeting-header">
                            <div
                                class="ccspdash_greeting-avatar"
                                :style="adminAvatarUrl && !adminAvatarLoadFailed
                                    ? {}
                                    : { background: adminAvatarBgColor }"
                            >
                                <img
                                    v-if="adminAvatarUrl && !adminAvatarLoadFailed"
                                    :src="adminAvatarUrl"
                                    :alt="adminName"
                                    @error="adminAvatarLoadFailed = true"
                                >
                                <span v-else>{{ adminInitials }}</span>
                            </div>
                            <div class="ccspdash_greeting-content">
                                <h2 class="ccspdash_greeting-title">{{ greeting }}, {{ adminName }}! <span class="ccspdash_wave">👋</span></h2>
                                <p class="ccspdash_greeting-subtitle">{{ greetingSubtitle }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Stats Section (full width — 3 groups of 4 cards as before) -->
                    <div class="ccspdash_stats-section">
                        <!-- Email Stats Group -->
                        <el-skeleton v-if="loading.stats" :rows="3" animated />
                        <div v-else class="ccspdash_stats-group">
                            <div class="ccspdash_stats-group-title">
                                <i class="fas fa-envelope"></i> Email
                            </div>
                            <div class="ccspdash_stats-row" v-loading="loading.stats">
                                <div v-if="stats.length === 0" class="ccspdash_no-data">No data available</div>
                                <div v-for="stat in stats" :key="stat.id" class="ccspdash_stat-card">
                                    <div class="ccspdash_stat-icon" :style="{ background: stat.color + '15', color: stat.color }">
                                        <i :class="stat.icon"></i>
                                    </div>
                                    <div class="ccspdash_stat-info">
                                        <span class="ccspdash_stat-value">{{ stat.value }}</span>
                                        <span class="ccspdash_stat-label">{{ stat.label }}</span>
                                        <span class="ccspdash_stat-change" :class="stat.change.startsWith('+') ? 'is-up' : 'is-down'">
                                            <i :class="stat.change.startsWith('+') ? 'fas fa-arrow-up' : 'fas fa-arrow-down'"></i>
                                            {{ stat.change }}
                                        </span>
                                    </div>
                                    <span class="ccspdash_stat-last30">Last 30 days stats</span>
                                </div>
                            </div>
                        </div>

                        <!-- Notification Stats Group — Pro feature (hidden entirely on free) -->
                        <template v-if="!pushNotificationGated">
                        <el-skeleton v-if="loading.pushStats" :rows="3" animated />
                        <div v-else class="ccspdash_stats-group">
                            <div class="ccspdash_stats-group-title">
                                <i class="fas fa-bell"></i> Notification
                            </div>
                            <div class="ccspdash_stats-row" v-loading="loading.pushStats">
                                <div v-if="pushNotificationStats.length === 0" class="ccspdash_no-data">Push notification stats not available</div>
                                <div v-for="stat in pushNotificationStats" :key="stat.id" class="ccspdash_stat-card">
                                    <div class="ccspdash_stat-icon" :style="{ background: stat.color + '15', color: stat.color }">
                                        <i :class="stat.icon"></i>
                                    </div>
                                    <div class="ccspdash_stat-info">
                                        <span class="ccspdash_stat-value">{{ stat.value }}</span>
                                        <span class="ccspdash_stat-label">{{ stat.label }}</span>
                                        <span class="ccspdash_stat-change" :class="stat.change.startsWith('+') ? 'is-up' : 'is-down'">
                                            <i :class="stat.change.startsWith('+') ? 'fas fa-arrow-up' : 'fas fa-arrow-down'"></i>
                                            {{ stat.change }}
                                        </span>
                                    </div>
                                    <span class="ccspdash_stat-last30">Last 30 days stats</span>
                                </div>
                            </div>
                        </div>
                        </template>

                        <!-- Automation Stats Group — shown ONLY with Pro access.
                             On the free build / no license this group is hidden
                             entirely (the bottom Automation Activity card carries
                             the single Pro upsell, so the top stats stay clean). -->
                        <template v-if="!automationGated">
                            <el-skeleton v-if="loading.automationStats" :rows="3" animated />
                            <div v-else class="ccspdash_stats-group">
                                <div class="ccspdash_stats-group-title">
                                    <i class="fas fa-project-diagram"></i> Automation
                                </div>
                                <div class="ccspdash_stats-row" v-loading="loading.automationStats">
                                    <div v-if="automationStats.length === 0" class="ccspdash_no-data">Automation stats not available</div>
                                    <div v-for="stat in automationStats" :key="stat.id" class="ccspdash_stat-card">
                                        <div class="ccspdash_stat-icon" :style="{ background: stat.color + '15', color: stat.color }">
                                            <i :class="stat.icon"></i>
                                        </div>
                                        <div class="ccspdash_stat-info">
                                            <span class="ccspdash_stat-value">{{ stat.value }}</span>
                                            <span class="ccspdash_stat-label">{{ stat.label }}</span>
                                            <span class="ccspdash_stat-change" :class="stat.change.startsWith('+') ? 'is-up' : 'is-down'">
                                                <i :class="stat.change.startsWith('+') ? 'fas fa-arrow-up' : 'fas fa-arrow-down'"></i>
                                                {{ stat.change }}
                                            </span>
                                        </div>
                                        <span class="ccspdash_stat-last30">Last 30 days stats</span>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Main Chart Section -->
                    <div class="ccspdash_chart-section">
                        <div class="ccspdash_section-header">
                            <div class="ccspdash_header-left">
                                <h3><i class="fas fa-chart-area"></i> Performance Overview</h3>
                            </div>
                            <div class="ccspdash_header-right">
                                <el-select v-model="selectedChartType" size="medium" class="ccspdash_chart-select" popper-class="ccspdash-select-popper">
                                    <el-option v-for="item in chartOptions" :key="item.value" :label="item.label" :value="item.value" />
                                </el-select>
                                <el-date-picker
                                    v-model="chartDateRange"
                                    type="daterange"
                                    size="medium"
                                    range-separator="To"
                                    start-placeholder="Start"
                                    end-placeholder="End"
                                    :shortcuts="dateShortcuts"
                                    @change="loadChartData"
                                />
                            </div>
                        </div>
                        <div class="ccspdash_chart-wrapper" v-loading="loading.chart">
                            <div v-if="chartDataLoaded === false && !loading.chart" class="ccspdash_no-data">
                                No chart data available
                            </div>
                            <div v-else ref="mainChartContainer" class="ccspdash_echarts-box"></div>
                        </div>
                    </div>

                    <!-- Recent Campaigns Table -->
                    <div class="ccspdash_campaign-section">
                        <div class="ccspdash_section-header">
                            <h3><i class="fas fa-bullhorn"></i> Recent Campaigns</h3>
                            <el-button type="primary" size="small" plain @click="onAddCampaign">
                                <i class="fas fa-plus"></i> New Campaign
                            </el-button>
                        </div>
                        <div v-if="!loading.campaigns && campaigns.length === 0" class="ccspdash_empty-state">
                            <i class="fas fa-inbox"></i>
                            <h4>Looks like you don't have any campaigns now.</h4>
                            <p>Start engaging with your audience by creating your first campaign.</p>
                            <el-button type="primary" @click="onAddCampaign">Add a Campaign</el-button>
                        </div>
                        <el-table
                            v-else
                            :data="campaigns"
                            style="width: 100%"
                            v-loading="loading.campaigns"
                            class="ccspdash_data-table"
                        >
                            <el-table-column prop="name" label="Campaign Name" min-width="180">
                                <template #default="{ row }">
                                    <div class="ccspdash_table-name">
                                        <i class="fas fa-bullhorn"></i> {{ row.name }}
                                    </div>
                                </template>
                            </el-table-column>
                            <el-table-column prop="status" label="Status" width="100">
                                <template #default="{ row }">
                                    <el-tag :type="row.status === 'Sent' || row.status === 'sent' ? 'success' : 'info'" size="small" effect="plain">
                                        {{ row.status }}
                                    </el-tag>
                                </template>
                            </el-table-column>
                            <el-table-column prop="sent" label="Sent" width="100">
                                <template #default="{ row }">
                                    <span class="ccspdash_table-count">{{ row.sent ? row.sent.toLocaleString() : '0' }}</span>
                                </template>
                            </el-table-column>
                            <el-table-column prop="opens" label="Opens" width="100" />
                            <el-table-column prop="clicks" label="Clicks" width="100" />
                            <el-table-column prop="date" label="Date" width="120">
                                <template #default="{ row }">
                                    <span class="ccspdash_table-date">{{ row.date }}</span>
                                </template>
                            </el-table-column>
                        </el-table>
                    </div>

                    <!-- Bottom Row: Subscribers & Automation -->
                    <div
                        class="ccspdash_bottom-row"
                        :class="{ 'ccspdash_bottom-row--single': !hasProAccess }"
                    >

                        <!-- Recent Subscribers -->
                        <div class="ccspdash_bottom-card">
                            <div class="ccspdash_section-header">
                                <h3><i class="fas fa-users"></i> Recent Subscribers</h3>
                                <a
                                    :href="spaUrl('contacts.subscriber')"
                                    class="ccspdash_view-all"
                                    @click="openSpaRoute($event, 'contacts.subscriber')"
                                >
                                    View All <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                            <ul class="ccspdash_simple-list" v-loading="loading.subscribers">
                                <li v-if="!loading.subscribers && subscribers.length === 0" class="ccspdash_list-empty">
                                    No recent subscribers.
                                </li>
                                <li v-for="sub in subscribers" :key="sub.id">
                                    <div class="ccspdash_list-avatar">{{ getInitials(sub.name || sub.email) }}</div>
                                    <div class="ccspdash_list-content">
                                        <span class="ccspdash_list-title">{{ sub.name || sub.email }}</span>
                                        <span class="ccspdash_list-sub">{{ sub.email }}</span>
                                    </div>
                                    <span class="ccspdash_list-time">{{ sub.time || formatDate(sub.subscribed_at) }}</span>
                                </li>
                            </ul>
                        </div>

                        <!-- Automation Activity (Pro gated) -->
                        <!-- Automation Activity: visible only when Pro access is active -->
                        <div
                            v-if="hasProAccess"
                            class="ccspdash_bottom-card ccspdash_automation-card"
                        >
                            <div class="ccspdash_section-header">
                                <h3><i class="fas fa-project-diagram"></i> Automation Activity</h3>
                                <a
                                    :href="spaUrl('automations')"
                                    class="ccspdash_view-all"
                                    @click="openSpaRoute($event, 'automations')"
                                >
                                    View All <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>

                            <ul class="ccspdash_simple-list" v-loading="loading.automation">
                                <li
                                    v-if="!loading.automation && automation.length === 0"
                                    class="ccspdash_list-empty"
                                >
                                    No automation activity.
                                </li>
                                <li v-for="(act, index) in automation" :key="index">
                                    <div
                                        class="ccspdash_list-icon"
                                        :style="{ background: act.color + '15', color: act.color }"
                                    >
                                        <i :class="act.icon"></i>
                                    </div>
                                    <div class="ccspdash_list-content">
                                        <span class="ccspdash_list-title">{{ act.action }}</span>
                                        <span
                                            v-if="act.tags"
                                            style="display:flex;gap:4px;flex-wrap:wrap;margin-top:4px"
                                        >
                                            <el-tag
                                                v-for="(tag, i) in act.tags.split(',')"
                                                :key="tag"
                                                size="small"
                                                :type="['primary', 'success', 'warning', 'danger', 'info'][i % 5]"
                                            >
                                                {{ tag.trim() }}
                                            </el-tag>
                                        </span>
                                    </div>
                                    <span class="ccspdash_list-time">{{ act.time }}</span>
                                </li>
                            </ul>
                        </div>


                    </div>

                    <!-- Help Us Grow Section -->
                    <div class="ccspdash_help-grow-section">
                        <div class="ccspdash_hg-header">
                            <div class="ccspdash_hg-icon-wrapper">
                                <i class="fas fa-rocket"></i>
                                <i class="fas fa-chart-line ccspdash_hg-icon-small"></i>
                            </div>
                            <div class="ccspdash_hg-header-content">
                                <h3>Help Us Grow</h3>
                                <p>Your support means the world to us! Every review, follow, and share helps us improve and reach more people who need our solution.</p>
                            </div>
                        </div>
                        <div class="ccspdash_hg-features">
                            <div class="ccspdash_hg-feature ccspdash_hg-feature-green">
                                <span class="ccspdash_hg-feature-icon"><i class="fas fa-check-circle"></i></span>
                                <span class="ccspdash_hg-feature-text">Elevate Quality</span>
                            </div>
                            <div class="ccspdash_hg-feature ccspdash_hg-feature-pink">
                                <span class="ccspdash_hg-feature-icon"><i class="fas fa-handshake"></i></span>
                                <span class="ccspdash_hg-feature-text">Empower Others</span>
                            </div>
                            <div class="ccspdash_hg-feature ccspdash_hg-feature-orange">
                                <span class="ccspdash_hg-feature-icon"><i class="fas fa-compass"></i></span>
                                <span class="ccspdash_hg-feature-text">Leave Your Mark</span>
                            </div>
                        </div>
                        <div class="ccspdash_hg-actions-grid">
                            <div class="ccspdash_hg-action-card">
                                <div class="ccspdash_hg-action-top">
                                    <div class="ccspdash_hg-action-icon ccspdash_hg-icon-trustpilot"><i class="fas fa-star"></i></div>
                                    <span class="ccspdash_hg-tag">Recommended</span>
                                </div>
                                <div class="ccspdash_hg-action-info">
                                    <h4>Trustpilot Review</h4>
                                    <p>Share your experience with others.</p>
                                </div>
                                <el-button type="warning" size="small" plain @click="leaveReview">Leave Review</el-button>
                            </div>
                            <div class="ccspdash_hg-action-card">
                                <div class="ccspdash_hg-action-top">
                                    <div class="ccspdash_hg-action-icon ccspdash_hg-icon-discord"><i class="fab fa-discord"></i></div>
                                </div>
                                <div class="ccspdash_hg-action-info">
                                    <h4>Join Discord</h4>
                                    <p>Connect with our community.</p>
                                </div>
                                <el-button type="warning" size="small" plain @click="joinDiscord">Join Discord</el-button>
                            </div>
                            <div class="ccspdash_hg-action-card">
                                <div class="ccspdash_hg-action-top">
                                    <div class="ccspdash_hg-action-icon ccspdash_hg-icon-linkedin"><i class="fab fa-linkedin-in"></i></div>
                                </div>
                                <div class="ccspdash_hg-action-info">
                                    <h4>Follow on LinkedIn</h4>
                                    <p>Stay updated with our latest news.</p>
                                </div>
                                <el-button type="warning" size="small" plain @click="followLinkedIn">Follow</el-button>
                            </div>
                            <div class="ccspdash_hg-action-card">
                                <div class="ccspdash_hg-action-top">
                                    <div class="ccspdash_hg-action-icon ccspdash_hg-icon-youtube"><i class="fab fa-youtube"></i></div>
                                </div>
                                <div class="ccspdash_hg-action-info">
                                    <h4>Subscribe on YouTube</h4>
                                    <p>Watch tutorials &amp; updates.</p>
                                </div>
                                <el-button type="warning" size="small" plain @click="subscribeYouTube">Subscribe</el-button>
                            </div>
                            <div class="ccspdash_hg-action-card">
                                <div class="ccspdash_hg-action-top">
                                    <div class="ccspdash_hg-action-icon ccspdash_hg-icon-website"><i class="fas fa-globe"></i></div>
                                </div>
                                <div class="ccspdash_hg-action-info">
                                    <h4>Review on Website</h4>
                                    <p>Leave feedback on our site.</p>
                                </div>
                                <el-button type="warning" size="small" plain @click="reviewOnWebsite">Leave Review</el-button>
                            </div>
                        </div>
                        <div class="ccspdash_hg-footer">
                            <i class="fas fa-gift"></i>
                            <span>Thank you for being part of our journey!</span>
                        </div>
                    </div>
                </div>

                <!-- Sidebar (Right) -->
                <div class="ccspdash_sidebar">

<!-- Live Snapshot — animated story panel (configurable scenes).
     Each scene can be type 'stats' (mini cards + sparkline),
     'list' (compact items — activity / subscribers),
     'html' (raw HTML) or 'image'. Add more scenes in storyScenes(). -->
                    <div class="ccspdash_card ccspdash_story-panel" v-if="storyScenes.length > 0">
                        <div class="ccspdash_story-panel-head">
                            <span class="ccspdash_story-panel-label">
                                <span class="ccspdash_story-live-dot"></span>
                                Live Snapshot
                            </span>
                            <span class="ccspdash_story-panel-hint">{{ currentScene + 1 }} / {{ storyScenes.length }}</span>
                        </div>
                        <div class="ccspdash_story-stage">
                            <div
                                v-for="(scene, i) in storyScenes"
                                :key="scene.id"
                                class="ccspdash_story-layer"
                                :class="{ 'is-active': currentScene === i }"
                            >
                                <div class="ccspdash_story-scene-label">{{ scene.label }}</div>

                                <!-- Stats scene: mini cards + sparkline -->
                                <template v-if="!scene.type || scene.type === 'stats'">
                                    <div class="ccspdash_story-mini-grid">
                                        <div
                                            v-for="(card, ci) in scene.cards.slice(0, 4)"
                                            :key="ci"
                                            class="ccspdash_story-mini"
                                            :style="{ '--i': ci }"
                                        >
                                            <span class="ccspdash_story-mini-label">{{ card.label }}</span>
                                            <span class="ccspdash_story-mini-value" :style="{ color: card.color }">{{ card.value }}</span>
                                            <span
                                                v-if="card.change"
                                                class="ccspdash_story-mini-change"
                                                :class="String(card.change).startsWith('+') ? 'is-up' : 'is-down'"
                                            >{{ card.change }}</span>
                                        </div>
                                    </div>
                                    <div v-if="scene.sparkline && scene.sparkline.length > 1" class="ccspdash_story-spark-wrap">
                                        <svg class="ccspdash_story-spark" viewBox="0 0 200 40" preserveAspectRatio="none">
                                            <path
                                                :d="buildSparklinePath(scene.sparkline, 200, 40)"
                                                fill="none"
                                                stroke="var(--ccspdash-primary)"
                                                stroke-width="2"
                                                stroke-linejoin="round"
                                                stroke-linecap="round"
                                            />
                                        </svg>
                                    </div>
                                </template>

                                <!-- List scene: compact items (activity / subscribers) -->
                                <div v-else-if="scene.type === 'list'" class="ccspdash_story-list">
                                    <div
                                        v-for="(item, ii) in scene.items"
                                        :key="ii"
                                        class="ccspdash_story-list-item"
                                        :style="{ '--i': ii }"
                                    >
                                        <div v-if="item.avatar" class="ccspdash_story-list-avatar">{{ item.avatar }}</div>
                                        <div v-else class="ccspdash_story-list-icon" :style="{ background: (item.color || '#6366f1') + '15', color: item.color || '#6366f1' }">
                                            <i :class="item.icon"></i>
                                        </div>
                                        <div class="ccspdash_story-list-content">
                                            <span class="ccspdash_story-list-title">{{ item.title }}</span>
                                            <span v-if="item.sub" class="ccspdash_story-list-sub">{{ item.sub }}</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- HTML scene: configurable raw HTML -->
                                <div v-else-if="scene.type === 'html'" class="ccspdash_story-html" v-html="scene.html"></div>

                                <!-- Image scene: configurable image -->
                                <div v-else-if="scene.type === 'image'" class="ccspdash_story-image">
                                    <img :src="scene.src" :alt="scene.alt || scene.label" />
                                </div>
                            </div>
                        </div>
                        <div class="ccspdash_story-bars">
                            <button
                                v-for="(scene, i) in storyScenes"
                                :key="i"
                                type="button"
                                class="ccspdash_story-bar"
                                :class="{ 'is-active': currentScene === i, 'is-done': currentScene > i }"
                                @click="goToScene(i)"
                                :aria-label="'View ' + scene.label"
                            >
                                <span class="ccspdash_story-bar-track">
                                    <span class="ccspdash_story-bar-fill"></span>
                                </span>
                            </button>
                        </div>
                    </div>
                    <!-- Getting Started — sort order is driven by CSS flex order
                         on .ccspdash_sidebar; once all steps are done the card picks
                         up .ccspdash_gs-done and drops to the bottom of the sidebar. -->
                    <div class="ccspdash_card ccspdash_getting-started" :class="{ 'ccspdash_gs-done': allStepsDone }" v-loading="loading.started">
                        <div class="ccspdash_card-header">
                            <h3><i class="fas fa-flag-checkered"></i> Getting Started</h3>
                            <span v-if="!allStepsDone" class="ccspdash_badge">{{ started.completed }}/{{ started.total }} Done</span>
                            <span v-else class="ccspdash_badge ccspdash_badge-done">Complete</span>
                        </div>

                        <!-- All steps completed: show ONLY the success message beautifully -->
                        <div v-if="allStepsDone" class="ccspdash_all-done">
                            <div class="ccspdash_all-done-burst"></div>
                            <div class="ccspdash_all-done-check">
                                <i class="fas fa-check"></i>
                            </div>
                            <h4>Awesome! You're all set up.</h4>
                            <p>Start sending campaigns!</p>
                            <el-button type="primary" size="small" @click="onAddCampaign">
                                <i class="fas fa-rocket"></i> Create Campaign
                            </el-button>
                        </div>

                        <!-- In progress: show progress bar + steps -->
                        <template v-else>
                            <div class="ccspdash_progress-bar">
                                <div class="ccspdash_progress-fill" :style="{ width: startedPct + '%' }"></div>
                            </div>
                            <ul class="ccspdash_steps-list">
                                <li v-for="(step, i) in started.steps" :key="i" :class="{ 'is-done': step.done }">
                                    <i :class="step.done ? 'fas fa-check-circle' : 'far fa-circle'"></i>
                                    <span>{{ step.title }}</span>
                                </li>
                            </ul>
                        </template>
                    </div>

                    <!-- Email Performance -->
                    <div class="ccspdash_card ccspdash_sb-email">
                        <div class="ccspdash_card-header">
                            <h3><i class="fas fa-chart-bar"></i> Email Performance</h3>
                        </div>
                        <div class="ccspdash_chart-box" style="height: 220px;" v-loading="loading.emailPerf">
                            <div v-if="!loading.emailPerf && emailPerfData.length === 0" class="ccspdash_no-data">
                                <i class="fas fa-inbox"></i>
                                <p>No performance data available</p>
                            </div>
                            <div v-else ref="emailPerfChart" style="width: 100%; height: 100%;"></div>
                        </div>
                    </div>

                    <!-- Recent Activities Card -->
                    <div class="ccspdash_card ccspdash_sb-activities" v-loading="loading.activities">
                        <div class="ccspdash_card-header">
                            <h3><i class="fas fa-history"></i> Recent Activities</h3>
                        </div>
                        <div class="ccspdash_activity-filters">
                            <label class="ccspdash_radio-label">
                                <input type="radio" v-model="activityFilter" value="all" />
                                <span>All</span>
                            </label>
                            <label class="ccspdash_radio-label">
                                <input type="radio" v-model="activityFilter" value="yesterday" />
                                <span>Yesterday</span>
                            </label>
                            <label class="ccspdash_radio-label">
                                <input type="radio" v-model="activityFilter" value="this_week" />
                                <span>This Week</span>
                            </label>
                        </div>
                        <ul class="ccspdash_activity-list" v-if="recentActivities.length > 0">
                            <li v-for="activity in recentActivities.slice(0, 10)" :key="activity.id" class="ccspdash_activity-item">
                                <div class="ccspdash_activity-icon" :class="'severity-' + activity.severity">
                                    <i :class="getActivityIcon(activity.action)"></i>
                                </div>
                                <div class="ccspdash_activity-content">
                                    <div class="ccspdash_activity-title">{{ activity.details }}</div>
                                    <div class="ccspdash_activity-time">{{ formatTimeAgo(activity.timestamp || activity.created_at || activity.time) }}</div>
                                </div>
                                <div class="ccspdash_activity-actions">
                                    <el-popover
                                        v-if="activity.metadata && Object.keys(activity.metadata).length > 0"
                                        placement="left"
                                        :width="300"
                                        trigger="hover"
                                        popper-class="ccspdash_activity-popover"
                                    >
                                        <template #default>
                                            <div class="ccspdash_metadata-content">
                                                <div v-for="(value, key) in activity.metadata" :key="key" class="ccspdash_metadata-item">
                                                    <span class="ccspdash_metadata-key">{{ key }}:</span>
                                                    <span class="ccspdash_metadata-value">{{ value }}</span>
                                                </div>
                                            </div>
                                        </template>
                                        <template #reference>
                                            <i class="fas fa-info-circle ccspdash_info-icon"></i>
                                        </template>
                                    </el-popover>
                                </div>
                            </li>
                        </ul>
                        <div v-else class="ccspdash_no-data">
                            No activities found
                        </div>
                    </div>

                    <!-- Quick Links -->
                    <div class="ccspdash_card ccspdash_sb-quick">
                        <div class="ccspdash_card-header">
                            <h3><i class="fas fa-bolt"></i> Quick Links</h3>
                        </div>
                        <div class="ccspdash_quick-links">
                            <a :href="spaUrl('contacts.segments')" class="ccspdash_q-link" @click="openSpaRoute($event, 'contacts.segments')">
                                <i class="fas fa-filter"></i> Contact Segments
                            </a>
                            <a :href="spaUrl('campaigns.recurring')" class="ccspdash_q-link" @click="openSpaRoute($event, 'campaigns.recurring')">
                                <i class="fas fa-redo"></i> Recurring Campaigns
                            </a>
                            <a :href="spaUrl('campaigns.sequence')" class="ccspdash_q-link" @click="openSpaRoute($event, 'campaigns.sequence')">
                                <i class="fas fa-stream"></i> Email Sequences
                            </a>
                            <a :href="spaUrl('templates')" class="ccspdash_q-link" @click="openSpaRoute($event, 'templates')">
                                <i class="fas fa-book"></i> Templates
                            </a>
                            <a :href="spaUrl('push-notifications')" class="ccspdash_q-link" @click="openSpaRoute($event, 'push-notifications')">
                                <i class="fas fa-bell"></i> Push Notification
                            </a>
                            <a :href="spaUrl('settings')" class="ccspdash_q-link" @click="openSpaRoute($event, 'settings')">
                                <i class="fas fa-server"></i> SMTP/Mail Settings
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        `,
        setup() {
            // Refs
            const mainChartContainer = ref(null);
            const emailPerfChart = ref(null);
            const chartDataLoaded = ref(false);
            const chartRawData = ref(null);



           
            const isSpaMode =
                typeof window !== 'undefined'
                && typeof window.CCSP_MAILER_SPA !== 'undefined'
                && !!document.getElementById('ccsp-spa-app');

            let router = null;

            if (isSpaMode) {
                router = useRouter();
            }

            
            // State
            const loading = reactive({
                stats: false,
                pushStats: false,  // NEW
                chart: false,
                campaigns: false,
                subscribers: false,
                automation: false,
                activities: false,  // NEW
                started: false,
                emailPerf: false
            });
// new stats cards start 


// dashboard avatra 
const adminAvatarLoadFailed = ref(false);



            // Add these new refs
            const pushNotificationStats = ref([]);
            const recentActivities = ref([]);
            const activityFilter = ref('all'); // NEW - for filter buttons

            // Automation stats ref
            const automationStats = ref([]);


            // Add this watcher for activity filter
            watch(activityFilter, () => {
                loadActivities();
            });

            // Add these loader functions before onMounted:

            const loadPushNotificationStats = async () => {
                loading.pushStats = true;
                if (USE_REAL_DATA) {
                    pushNotificationStats.value = await ajaxService.getRealPushNotificationStats();
                } else {
                    pushNotificationStats.value = await ajaxService.getPushNotificationStats();
                }
                loading.pushStats = false;
            };

            const loadAutomationStats = async () => {
                loading.automationStats = true;
                if (USE_REAL_DATA) {
                    automationStats.value = await ajaxService.getRealAutomationStats();
                } else {
                    automationStats.value = await ajaxService.getAutomationStats();
                }
                loading.automationStats = false;
            };

            const loadActivities = async () => {
                loading.activities = true;
                if (USE_REAL_DATA) {
                    recentActivities.value = await ajaxService.getRealRecentActivities(activityFilter.value);
                } else {
                    recentActivities.value = await ajaxService.getRecentActivities(activityFilter.value);
                }
                loading.activities = false;
            };



// new stats cards end



            const stats = ref([]);
            const campaigns = ref([]);
            const subscribers = ref([]);
            const automation = ref([]);
            const started = ref({ completed: 0, total: 0, steps: [] });
            const emailPerfData = ref([]);

            const selectedChartType = ref('subscriber');
            const chartDateRange = ref(null);
            
            const chartOptions = [
                { label: 'Subscriber Growth', value: 'subscriber' },
                { label: 'Email Sending Stats', value: 'sending' },
                { label: 'Email Open Stats', value: 'opens' },
                { label: 'Link Click Stats', value: 'clicks' }
            ];

            const dateShortcuts = [
                { text: 'Last 7 days', value: () => { const end = new Date(); const start = new Date(); start.setTime(start.getTime() - 7 * 24 * 3600 * 1000); return [start, end]; } },
                { text: 'Last 30 days', value: () => { const end = new Date(); const start = new Date(); start.setTime(start.getTime() - 30 * 24 * 3600 * 1000); return [start, end]; } },
                { text: 'Last 90 days', value: () => { const end = new Date(); const start = new Date(); start.setTime(start.getTime() - 90 * 24 * 3600 * 1000); return [start, end]; } }
            ];

            // Chart Instances
            let mainChartInstance = null;
            let perfChartInstance = null;

            // Helpers
            const getInitials = (name) => {
                if (!name) return 'N/A';
                return name.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2);
            };

            const getActivityIcon = (action) => {
                const iconMap = {
                    'subscriber_added': 'fas fa-user-plus',
                    'subscriber_removed': 'fas fa-user-minus',
                    'campaign_sent': 'fas fa-paper-plane',
                    'campaign_created': 'fas fa-file-alt',
                    'email_bounced': 'fas fa-exclamation-circle',
                    'tag_added': 'fas fa-tag',
                    'list_created': 'fas fa-list',
                    'automation_triggered': 'fas fa-robot',
                    'email_opened': 'fas fa-envelope-open',
                    'link_clicked': 'fas fa-mouse-pointer',
                    'unsubscribed': 'fas fa-ban'
                };
                return iconMap[action] || 'fas fa-circle';
            };

            const formatDate = (dateString) => {
                if (!dateString) return '';
                const date = new Date(dateString);
                const now = new Date();
                const diff = now - date;
                const minutes = Math.floor(diff / 60000);
                const hours = Math.floor(diff / 3600000);
                const days = Math.floor(diff / 86400000);

                if (minutes < 60) return `${minutes}m ago`;
                if (hours < 24) return `${hours}h ago`;
                if (days < 7) return `${days}d ago`;
                return date.toLocaleDateString();
            };

            // const navigateTo = (page) => {
            //     ElMessage.info(`Navigating to ${page} page...`);

            //     setTimeout(() => {
            //         const url = `${window.location.origin}/wp-admin/admin.php?page=ccsp-mailer-${page}`;
            //         window.open(url, '_blank');
            //     }, 600);
            // };

            // spa mode 
            const spaUrl = (routeName) => {
                if (!router) {
                    return '#';
                }

                try {
                    const resolved = router.resolve({ name: routeName });
                    return (
                        window.location.origin
                        + window.location.pathname
                        + window.location.search
                        + '#' + resolved.fullPath
                    );
                } catch (error) {
                    console.error('[dashboard] Cannot resolve route:', routeName, error);
                    return '#';
                }
            };

            const navigateRoute = (routeName) => {
                if (!router) {
                    const fallbackUrls = {
                        'contacts.subscriber': '/wp-admin/admin.php?page=ccsp-mailer-subscribers',
                        'automations': '/wp-admin/admin.php?page=ccsp-mailer-automation',
                        'contacts.segments': '/wp-admin/admin.php?page=ccsp-mailer-lists',
                        'campaigns.create': '/wp-admin/admin.php?page=ccsp-mailer-campaigns',
                        'campaigns.recurring': '/wp-admin/admin.php?page=ccsp-mailer-campaigns',
                        'campaigns.sequence': '/wp-admin/admin.php?page=ccsp-mailer-campaigns',
                        'templates': '/wp-admin/admin.php?page=ccsp-mailer-templates',
                        'push-notifications': '/wp-admin/admin.php?page=ccsp-mailer-push-notifications',
                        'settings': '/wp-admin/admin.php?page=ccsp-mailer-settings'
                    };

                    window.location.href =
                        fallbackUrls[routeName]
                        || '/wp-admin/admin.php?page=ccsp-mailer-app';
                    return;
                }

                router.push({ name: routeName }).catch((error) => {
                    if (error && error.name !== 'NavigationDuplicated') {
                        console.error('[dashboard] SPA navigation failed:', error);
                    }
                });
            };

            const openSpaRoute = (event, routeName) => {
                // Allow native browser behavior for middle-click, Ctrl/Cmd-click,
                // Shift-click and right-click/open-in-new-tab.
                if (
                    event
                    && (
                        event.button !== 0
                        || event.ctrlKey
                        || event.metaKey
                        || event.shiftKey
                        || event.altKey
                    )
                ) {
                    return;
                }

                event.preventDefault();
                navigateRoute(routeName);
            };


const onAddCampaign = () => {
    navigateRoute('campaigns.normal');
};

            const leaveReview = () => {
                ElMessage.success('Thanks for wanting to support us!');
                setTimeout(() => {
                    window.open(
                        'https://www.trustpilot.com/review/www.cloudcusp.com',
                        '_blank'
                    );
                }, 800);
            };

            const joinDiscord = () => {
                ElMessage.info('Opening Discord community...');
                setTimeout(() => {
                    window.open('https://discord.gg/8jU6Qefwm', '_blank');
                }, 600);
            };

            const followLinkedIn = () => {
                ElMessage.info('Opening LinkedIn...');
                setTimeout(() => {
                    window.open('https://www.linkedin.com/company/cloudcusp', '_blank');
                }, 600);
            };

            const subscribeYouTube = () => {
                ElMessage.info('Opening YouTube...');
                setTimeout(() => {
                    window.open('https://www.youtube.com/@cloudcusp', '_blank');
                }, 600);
            };

            const reviewOnWebsite = () => {
                ElMessage.success('Thanks for your feedback!');
                setTimeout(() => {
                    window.open('https://cloudcusp.com/mailer/#ccsp_rstemp6_', '_blank');
                }, 800);
            };

            // Chart Builders
            const buildMainChart = (data) => {
                if (!mainChartContainer.value || !data || !data.dates || data.dates.length === 0) {
                    chartDataLoaded.value = false;
                    return;
                }
                
                chartDataLoaded.value = true;
                if (mainChartInstance) mainChartInstance.dispose();
                mainChartInstance = echarts.init(mainChartContainer.value);

                const option = {
                    color: [COLORS.primary],
                    tooltip: {
                        trigger: 'axis',
                        backgroundColor: '#fff',
                        borderColor: '#e2e8f0',
                        borderWidth: 1,
                        textStyle: { color: '#334155' }
                    },
                    grid: {
                        left: '3%', right: '4%', bottom: '3%', top: '10%',
                        containLabel: true
                    },
                    xAxis: {
                        type: 'category',
                        boundaryGap: false,
                        data: data.dates,
                        axisLine: { lineStyle: { color: '#e2e8f0' } },
                        axisLabel: { color: '#64748b', formatter: val => val.slice(5) }
                    },
                    yAxis: {
                        type: 'value',
                        axisLine: { show: false },
                        axisLabel: { color: '#64748b' },
                        splitLine: { lineStyle: { color: '#f1f5f9' } }
                    },
                    series: [
                        {
                            name: data.label || 'Data',
                            type: 'line',
                            smooth: true,
                            symbol: 'circle',
                            symbolSize: 6,
                            areaStyle: {
                                color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                                    { offset: 0, color: COLORS.primary + '40' },
                                    { offset: 1, color: COLORS.primary + '05' }
                                ])
                            },
                            lineStyle: { width: 2, color: COLORS.primary },
                            data: data.data || []
                        }
                    ]
                };
                mainChartInstance.setOption(option);
            };

            // REPLACE the buildPerfChart function (around line 620-680) with this corrected version:

            const buildPerfChart = (data) => {
                if (!emailPerfChart.value || !data || data.length === 0) {
                    console.warn('Email performance data empty or chart container missing');
                    return;
                }

                if (perfChartInstance) perfChartInstance.dispose();
                perfChartInstance = echarts.init(emailPerfChart.value);

                // Extract data for chart
                const chartData = data.map(d => ({
                    name: d.name,
                    value: d.percent,
                    actualValue: d.value // Keep actual value for tooltip
                }));

                const option = {
                    color: [COLORS.info],
                    tooltip: {
                        trigger: 'axis',
                        axisPointer: { type: 'shadow' },
                        formatter: function(params) {
                            if (!params || params.length === 0) return '';
                            const param = params[0];
                            const dataIndex = param.dataIndex;
                            const d = data[dataIndex];
                            return `${d.name}<br/>Value: ${d.value.toLocaleString()}<br/>Percent: ${d.percent}%`;
                        }
                    },
                    grid: {
                        left: '3%', 
                        right: '15%', 
                        bottom: '3%', 
                        top: '3%',
                        containLabel: true
                    },
                    xAxis: { 
                        type: 'value', 
                        show: false,
                        max: 100 
                    },
                    yAxis: { 
                        type: 'category', 
                        data: data.map(d => d.name),
                        axisLine: { show: false },
                        axisTick: { show: false },
                        axisLabel: { 
                            color: '#64748b', 
                            fontWeight: 500,
                            fontSize: 12
                        }
                    },
                    series: [
                        {
                            type: 'bar',
                            barWidth: '60%',
                            itemStyle: {
                                borderRadius: [0, 4, 4, 0],
                                color: function(params) {
                                    const colors = {
                                        'Sent': COLORS.info,
                                        'Delivered': COLORS.primary,
                                        'Opened': COLORS.secondary,
                                        'Clicked': COLORS.accent,
                                        'Bounced': COLORS.danger
                                    };
                                    const dataName = data[params.dataIndex].name;
                                    return colors[dataName] || COLORS.primary;
                                }
                            },
                            label: {
                                show: true,
                                position: 'right',
                                color: '#64748b',
                                fontSize: 11,
                                formatter: function(params) {
                                    const d = data[params.dataIndex];
                                    return `${d.percent}%`;
                                }
                            },
                            data: data.map(d => d.percent),
                            animationDuration: 800
                        }
                    ],
                    animationDuration: 800
                };
                
                perfChartInstance.setOption(option);
                
                // Ensure chart resizes properly
                setTimeout(() => {
                    perfChartInstance && perfChartInstance.resize();
                }, 100);
            };

            // Data Loaders - WITH REAL DATA SUPPORT
            const loadStats = async () => {
                loading.stats = true;
                if (USE_REAL_DATA) {
                    stats.value = await ajaxService.getRealDashboardStats();
                    if (stats.value.length === 0) {
                        ElMessage.warning('No dashboard stats available');
                    }
                } else {
                    stats.value = await ajaxService.getDashboardStats();
                }
                loading.stats = false;
            };

            const loadChartData = async () => {
                loading.chart = true;
                chartDataLoaded.value = false;
                const days = chartDateRange.value 
                    ? Math.ceil((chartDateRange.value[1] - chartDateRange.value[0]) / (1000 * 60 * 60 * 24))
                    : 30;
                
                let data;
                if (USE_REAL_DATA) {
                    data = await ajaxService.getRealChartData(selectedChartType.value, days);
                    if (!data || !data.dates || data.dates.length === 0) {
                        chartDataLoaded.value = false;
                        loading.chart = false;
                        return;
                    }
                } else {
                    data = await ajaxService.getChartData(selectedChartType.value, days);
                }
                chartRawData.value = data;
                buildMainChart(data);
                loading.chart = false;
            };

            const loadCampaigns = async () => {
                loading.campaigns = true;
                if (USE_REAL_DATA) {
                    campaigns.value = await ajaxService.getRealRecentCampaigns();
                } else {
                    campaigns.value = await ajaxService.getRecentCampaigns();
                }
                loading.campaigns = false;
            };

            const loadSubscribers = async () => {
                loading.subscribers = true;
                if (USE_REAL_DATA) {
                    subscribers.value = await ajaxService.getRealRecentSubscribers();
                } else {
                    subscribers.value = await ajaxService.getRecentSubscribers();
                }
                loading.subscribers = false;
            };

            const loadAutomation = async () => {
                loading.automation = true;
                if (USE_REAL_DATA) {
                    automation.value = await ajaxService.getRealAutomationActivity();
                } else {
                    automation.value = await ajaxService.getAutomationActivity();
                }
                loading.automation = false;
            };


            const loadSidebar = async () => {
                loading.started = true;
                if (USE_REAL_DATA) {
                    started.value = await ajaxService.getRealGettingStarted();
                } else {
                    started.value = await ajaxService.getGettingStarted();
                }
                loading.started = false;

                // Load email performance
                loading.emailPerf = true;
                let perfData;
                if (USE_REAL_DATA) {
                    perfData = await ajaxService.getRealEmailPerformance();
                    // console.log('Real email perf data:', perfData); // Debug log
                } else {
                    perfData = await ajaxService.getEmailPerformance();
                    // console.log('Dummy email perf data:', perfData); // Debug log
                }
                
                // Only build chart if we have valid data
                if (perfData && perfData.length > 0) {
                    emailPerfData.value = perfData;
                    // Wait for DOM to be ready
                    await nextTick();
                    buildPerfChart(perfData);
                } else {
                    console.warn('No email performance data to display');
                    emailPerfData.value = [];
                }
                loading.emailPerf = false;
            };

            const formatTimeAgo = (timestamp) => {
                if (!timestamp) return 'just now';
                
                // Handle both string timestamps and Date objects
                const date = typeof timestamp === 'string' ? new Date(timestamp) : timestamp;
                
                // Return 'invalid' if date is not valid
                if (isNaN(date.getTime())) return 'just now';
                
                const now = new Date();
                const diffMs = now - date;
                const diffSecs = Math.floor(diffMs / 1000);
                const diffMins = Math.floor(diffSecs / 60);
                const diffHours = Math.floor(diffMins / 60);
                const diffDays = Math.floor(diffHours / 24);
                const diffWeeks = Math.floor(diffDays / 7);
                const diffMonths = Math.floor(diffDays / 30);
                
                if (diffSecs < 60) return 'just now';
                if (diffMins < 60) return `${diffMins}m ago`;
                if (diffHours < 24) return `${diffHours}h ago`;
                if (diffDays < 7) return `${diffDays}d ago`;
                if (diffWeeks < 4) return `${diffWeeks}w ago`;
                if (diffMonths < 12) return `${diffMonths}mo ago`;
                
                return date.toLocaleDateString();
            };


// admin greetings start 

// Admin info refs
const adminName = ref('');
const adminEmail = ref('');
const adminInitials = ref('A');
const adminAvatarUrl = ref('');
const adminAvatarBgColor = ref('#3b82f6');
const greeting = ref('');
const greetingSubtitle = ref('');

// Loading state for admin info
const adminInfoLoading = ref(false);

// Time-based greeting — variations across 4 day-parts (morning / afternoon /
// evening / night). Each band carries several "Welcome back"-style messages.
// refreshGreeting() advances to the next message in the CURRENT band and is
// called on mount + every ~7 minutes, so the greeting stays fresh through the
// day and shifts naturally as morning → afternoon → evening → night.
const GREETING_VARIATIONS = {
    morning: [   // 05:00 – 11:59
        "Welcome back! Ready to tackle today's campaigns.",
        "Rise and shine! Let's make today productive.",
        "A fresh day, a fresh start — your campaigns await.",
        "Coffee in hand? Let's check those numbers.",
        "Hope your day is off to a great start!",
        "New day, new opportunities. Let's dive in.",
        "Ready to grow your audience today?"
    ],
    afternoon: [ // 12:00 – 16:59
        "Welcome back! Your afternoon dashboard is ready.",
        "Hope your day is going well so far!",
        "Midday check-in — here's your latest activity.",
        "Halfway through the day. How are campaigns doing?",
        "Afternoon insights, fresh and ready.",
        "Let's see what's happening with your audience.",
        "Your dashboard is up to date — take a look."
    ],
    evening: [   // 17:00 – 21:59
        "Welcome back! Here's your evening summary.",
        "Wrapping up? Here's how today went.",
        "Evening insights are ready for you.",
        "Hope you had a productive day!",
        "End-of-day summary, right this way.",
        "Let's review today's performance together.",
        "Winding down? Your stats are all caught up."
    ],
    night: [     // 22:00 – 04:59
        "Welcome back! Burning the midnight oil?",
        "Late-night session? Stay productive.",
        "Your campaigns never sleep — here's the latest.",
        "Quiet hours, but your data is wide awake.",
        "Late-night check-in — everything looks good.",
        "Dedication at its finest. Here's your update.",
        "The night is young — and so is your data."
    ]
};

const getGreetingBand = () => {
    const h = new Date().getHours();
    if (h >= 5 && h < 12) return 'morning';
    if (h >= 12 && h < 17) return 'afternoon';
    if (h >= 17 && h < 22) return 'evening';
    return 'night';
};

const getGreetingWord = () => {
    const h = new Date().getHours();
    if (h >= 5 && h < 12) return 'Good Morning';
    if (h >= 12 && h < 17) return 'Good Afternoon';
    if (h >= 17 && h < 22) return 'Good Evening';
    return 'Working Late';
};

// Refresh the greeting: advance to the next variation in the current time band.
// Called once on mount and then every GREETING_REFRESH_MS (~7 minutes).
let greetingIdx = -1;
const refreshGreeting = () => {
    const arr = GREETING_VARIATIONS[getGreetingBand()];
    greetingIdx = (greetingIdx + 1) % arr.length;
    greeting.value = getGreetingWord();
    greetingSubtitle.value = arr[greetingIdx];
};

// ~7 minutes — within the 5–10 minute window requested.
const GREETING_REFRESH_MS = 7 * 60 * 1000;
let greetingTimer = null;
const startGreetingRotation = () => {
    stopGreetingRotation();
    greetingTimer = setInterval(refreshGreeting, GREETING_REFRESH_MS);
};
const stopGreetingRotation = () => {
    if (greetingTimer) { clearInterval(greetingTimer); greetingTimer = null; }
};
// Load admin info from backend
const loadAdminInfo = async () => {
    adminInfoLoading.value = true;
    let adminInfo = {};
    
    if (USE_REAL_DATA) {
        adminInfo = await ajaxService.getRealAdminInfo();
    } else {
        adminInfo = await ajaxService.getAdminInfo();
    }
    
    // Set all admin info
    // if (adminInfo && Object.keys(adminInfo).length > 0) {
    //     adminName.value = adminInfo.admin_name || 'Administrator';
    //     adminEmail.value = adminInfo.admin_email || '';
    //     adminInitials.value = adminInfo.admin_initials || 'A';
    //     adminAvatarUrl.value = adminInfo.avatar_url || '';
    //     adminAvatarBgColor.value = adminInfo.avatar_bg_color || '#3b82f6';
    // } else {
    //     adminName.value = 'Administrator';
    //     adminInitials.value = 'A';
    // }
    if (adminInfo && Object.keys(adminInfo).length > 0) {
        adminName.value = adminInfo.admin_name || 'Administrator';
        adminEmail.value = adminInfo.admin_email || '';
        adminInitials.value = adminInfo.admin_initials || 'A';
        adminAvatarUrl.value = adminInfo.avatar_url || '';
        adminAvatarLoadFailed.value = false;
        adminAvatarBgColor.value =
            adminInfo.avatar_bg_color || '#3b82f6';
    } else {
        adminName.value = 'Administrator';
        adminInitials.value = 'A';
        adminAvatarUrl.value = '';
        adminAvatarLoadFailed.value = false;
    }
    
    // Greeting is initialized + rotated by refreshGreeting() in onMounted
    
    adminInfoLoading.value = false;
};

const handleAvatarUpdated = (event) => {
    const data = event.detail || {};

    adminAvatarUrl.value = data.avatar || '';
    adminAvatarLoadFailed.value = false;
};

// admin greeting ends

            // ════════════════════════════════════════════════════════════
            // v8.3 FREE/PRO GATING (ccspdash prefix)
            // Mirrors the Sequence Campaign Reports Center's cpseqrt* pattern.
            // Automation is a Pro feature — on the free build OR a pro build
            // without a valid license, the Automation Activity card and the
            // Automation stats group show a fallback card instead of data,
            // and the automation AJAX loaders are never called.
            // ════════════════════════════════════════════════════════════
            const CCSPDASH_SPA = (typeof window !== 'undefined' && window.CCSP_MAILER_SPA) || {};
            const CCSPDASH_FREEPRO = CCSPDASH_SPA.freePro || {};
            const isProBuild = ref(!!CCSPDASH_FREEPRO.isProBuild);
            const hasProAccess = ref(!!CCSPDASH_FREEPRO.hasProAccess);
            const automationGated = computed(() => !hasProAccess.value);
            // Push notifications are also a Pro feature — gated the same way as automation
            const pushNotificationGated = computed(() => !hasProAccess.value);
            const upgradeLabel = computed(() =>
                isProBuild.value && !hasProAccess.value ? 'Activate License' : 'Upgrade to Pro'
            );
            const goUpgrade = () => {
                const fp = CCSPDASH_FREEPRO || {};
                let url = '#';
                if (isProBuild.value && !hasProAccess.value) {
                    url = fp.licensePageUrl
                        || (CCSPDASH_SPA.license && CCSPDASH_SPA.license.pageUrl)
                        || '#';
                } else {
                    url = fp.upgradeUrl || fp.licensePageUrl || '#';
                }
                if (url && url !== '#') {
                    window.location.href = url;
                } else {
                    ElMessage.info('Upgrade to Pro to unlock automation features.');
                }
            };

            // ════════════════════════════════════════════════════════════
            // GETTING STARTED — all-done state
            // When every step is completed, hide the steps list and show ONLY
            // a beautiful "Awesome! You're all set up." success card.
            // ════════════════════════════════════════════════════════════
            const allStepsDone = computed(() =>
                started.value.total > 0 && started.value.completed === started.value.total
            );
            const startedPct = computed(() => {
                if (!started.value.total) return 0;
                return Math.round((started.value.completed / started.value.total) * 100);
            });

            // ════════════════════════════════════════════════════════════
            // MOVING CARDS — animated "Live Snapshot" story panel.
            // Auto-advances through scenes (Email / Push / Automation) every
            // 6s with a crossfade + rising mini-cards + progress bars.
            // Inspired by the reference animated story-panel design.
            // ════════════════════════════════════════════════════════════
            const buildSparklinePath = (values, width, height) => {
                width = width || 200;
                height = height || 40;
                if (!values || values.length < 2) return '';
                const max = Math.max.apply(null, values);
                const min = Math.min.apply(null, values);
                const range = max - min || 1;
                const step = width / (values.length - 1);
                return values.map(function (v, i) {
                    const x = i * step;
                    const y = height - 2 - ((v - min) / range) * (height - 4);
                    return (i === 0 ? 'M' : 'L') + x.toFixed(1) + ',' + y.toFixed(1);
                }).join(' ');
            };

            // ── Configurable Live Snapshot scenes ──
            // Each scene: { id, label, type, ... }
            //   type 'stats' : { cards:[{label,value,change,color}], sparkline:[...] }
            //   type 'list'  : { items:[{title,sub,icon?,color?,avatar?}] }
            //   type 'html'  : { html:'<raw html>' }   (add your own)
            //   type 'image' : { src, alt? }           (add your own)
            // To add a scene, push another object — the template renders by type.
            const storyScenes = computed(() => {
                const scenes = [];
                const mapCard = (s) => ({
                    label: s.label, value: s.value, change: s.change, color: s.color
                });

                // 1. Email Performance
                if (stats.value && stats.value.length > 0) {
                    scenes.push({
                        id: 'email', type: 'stats', label: 'Email Performance',
                        cards: stats.value.map(mapCard),
                        sparkline: (chartRawData.value && chartRawData.value.data) || []
                    });
                }
                // 2. Push Notifications
                if (!pushNotificationGated.value && pushNotificationStats.value && pushNotificationStats.value.length > 0) {
                    scenes.push({
                        id: 'push', type: 'stats', label: 'Push Notifications',
                        cards: pushNotificationStats.value.map(mapCard),
                        sparkline: []
                    });
                }
                // 3. Automation (only with Pro access)
                if (!automationGated.value && automationStats.value && automationStats.value.length > 0) {
                    scenes.push({
                        id: 'automation', type: 'stats', label: 'Automation',
                        cards: automationStats.value.map(mapCard),
                        sparkline: []
                    });
                }
                // 4. Recent Activity — top one only, fits inside the card (no overflow)
                if (recentActivities.value && recentActivities.value.length > 0) {
                    const a = recentActivities.value[0];
                    const sev = a.severity;
                    scenes.push({
                        id: 'activity', type: 'list', label: 'Recent Activity',
                        items: [{
                            title: a.details,
                            sub: formatTimeAgo(a.timestamp || a.created_at || a.time),
                            icon: getActivityIcon(a.action),
                            color: sev === 'success' ? '#10b981'
                                 : sev === 'warning' ? '#f59e0b'
                                 : sev === 'error' ? '#ef4444' : '#3b82f6'
                        }]
                    });
                }
                // 5. Recent Subscribers — top 3 that fit
                if (subscribers.value && subscribers.value.length > 0) {
                    scenes.push({
                        id: 'subscribers', type: 'list', label: 'Recent Subscribers',
                        items: subscribers.value.slice(0, 3).map((s) => ({
                            title: s.name || s.email,
                            sub: s.email,
                            avatar: getInitials(s.name || s.email)
                        }))
                    });
                }
                return scenes;
            });

            const currentScene = ref(0);
            let storyTimer = null;
            const STORY_INTERVAL = 6000;
            const startStory = () => {
                stopStory();
                if (storyScenes.value.length <= 1) return;
                storyTimer = setInterval(() => {
                    if (storyScenes.value.length === 0) return;
                    currentScene.value = (currentScene.value + 1) % storyScenes.value.length;
                }, STORY_INTERVAL);
            };
            const stopStory = () => {
                if (storyTimer) { clearInterval(storyTimer); storyTimer = null; }
            };
            const goToScene = (i) => {
                currentScene.value = i;
                startStory();
            };

            // Restart the story timer whenever scenes change (data loads async)
            watch(storyScenes, () => {
                if (currentScene.value >= storyScenes.value.length) {
                    currentScene.value = 0;
                }
                startStory();
            }, { deep: true });

            // Watchers
            watch(selectedChartType, () => {
                loadChartData();
            });

            // Lifecycle
            const handleResize = () => {
                mainChartInstance && mainChartInstance.resize();
                perfChartInstance && perfChartInstance.resize();
            };

            onMounted(() => {
                window.addEventListener(
                    'ccsp-avatar-updated',
                    handleAvatarUpdated
                );

                // Greeting — initialize now and rotate every ~7 min through the day
                refreshGreeting();
                startGreetingRotation();

                loadAdminInfo();
                loadStats();
                // Push notifications are a Pro feature — only load with Pro access
                if (!pushNotificationGated.value) {
                    loadPushNotificationStats();
                }
                // Only load automation data when Pro access is available
                // (free build / no license → fallback card, no AJAX call)
                if (!automationGated.value) {
                    loadAutomationStats();
                    loadAutomation();
                }
                loadChartData();
                loadCampaigns();
                loadSubscribers();
                loadActivities();
                loadSidebar();

                window.addEventListener('resize', handleResize);
                nextTick(() => startStory());
            });

            onUnmounted(() => {
                window.removeEventListener(
                    'ccsp-avatar-updated',
                    handleAvatarUpdated
                );
                window.removeEventListener('resize', handleResize);
                stopStory();
                stopGreetingRotation();
            });

             return {
                loading, stats, pushNotificationStats, automationStats,
                campaigns, subscribers, automation, started, emailPerfData,
                recentActivities, activityFilter,

                adminName, adminEmail, adminInitials, adminAvatarUrl, adminAvatarLoadFailed, adminAvatarBgColor, greeting, greetingSubtitle,
                adminInfoLoading,

                formatTimeAgo,
                mainChartContainer, emailPerfChart, chartDataLoaded, chartRawData,
                selectedChartType, chartOptions, chartDateRange, dateShortcuts,
                COLORS, getInitials, formatDate, onAddCampaign, leaveReview, joinDiscord, followLinkedIn, subscribeYouTube, reviewOnWebsite, loadChartData, getActivityIcon,

                // v8.3 free/pro gating + Getting Started all-done + story panel
                isProBuild, hasProAccess, automationGated, pushNotificationGated, upgradeLabel, goUpgrade,
                allStepsDone, startedPct,
                currentScene, storyScenes, goToScene, buildSparklinePath,

                // SPA navigation helpers
                spaUrl,
                navigateRoute,
                openSpaRoute
            };
        }
    };

   export default DashboardApp;

    // const app = createApp(DashboardApp);
    // // Use Element Plus
    //     app.use(ElementPlus, {
    //         zIndex: 99999
    //     });
    // app.mount('#cccspmailer-analytics-vue');


    // ── DUAL-MODE: legacy standalone mount + SPA module export ──────────
    // This file works TWO ways:
    //
    //   1. SPA mode — the SPA (spa/main.js) imports this module's default
    //      export (DashboardApp) and renders it as a route component inside
    //      the SPA's own Vue app (which already has ElementPlus installed).
    //      In that case window.CCSP_MAILER_SPA exists and / or #ccsp-spa-app
    //      is present, so we MUST NOT create a second app here — that would
    //      double-mount and crash. We detect SPA mode and skip.
    //
    //   2. Legacy mode — the old dashboard.php page renders a
    //      <div id="cccspmailer-analytics-vue"> and loads this file directly
    //      (not via the SPA). Then we create our own app + ElementPlus and
    //      mount to that element.
    //
    // The `__ccspDashboardMounted` flag prevents double-mounting even if the
    // file is evaluated twice (e.g. dev hot-reload).
    if (typeof document !== 'undefined') {
        const spaActive =
            (typeof window !== 'undefined' && typeof window.CCSP_MAILER_SPA !== 'undefined')
            || !!document.getElementById('ccsp-spa-app');

        const mountPoint = document.getElementById('cccspmailer-analytics-vue');

        if (!spaActive && mountPoint && !mountPoint.__ccspDashboardMounted) {
            mountPoint.__ccspDashboardMounted = true;

            const app = createApp(DashboardApp);

            app.use(ElementPlus, {
                zIndex: 99999
            });

            app.mount(mountPoint);
        }
    }



