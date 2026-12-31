import { createApp, ref, reactive, computed, onMounted, watch } from 'vue';
import ElementPlus, { ElNotification, ElMessageBox } from 'element-plus';

/**
 * Main All Campaigns Manager Component
 */
const AllCampaignsManager = {
    template: `
        <div class="ccsp-all-campaigns-manager-wrapper">
            <!--  NEW: PROFESSIONAL HEADER -->
            <div class="ccsp-campall-header">
                <div class="ccsp-campall-header-left">
                    <h1 class="ccsp-campall-page-title">
                        <i class="fas fa-paper-plane"></i>
                        All Campaigns
                    </h1>
                    <p class="ccsp-campall-page-subtitle">View and manage all your email campaigns across all types</p>
                </div>
            </div>

            <!--  NEW: STATS CARDS ROW -->
            <el-row :gutter="16" class="ccsp-campall-stats-row">
                <el-col :xs="24" :sm="12" :md="6" v-for="card in statsCards" :key="card.title">
                    <el-card shadow="hover" class="ccsp-campall-stat-card">
                        <div class="ccsp-stat-content">
                            <div class="ccsp-stat-icon" :style="{ backgroundColor: card.bgColor, color: card.color }">
                                <i :class="card.icon"></i>
                            </div>
                            <div class="ccsp-stat-info">
                                <div class="ccsp-stat-label">{{ card.title }}</div>
                                <div class="ccsp-stat-description">{{ card.description }}</div>
                                <div class="ccsp-stat-value">{{ card.value }}</div>
                            </div>
                        </div>
                    </el-card>
                </el-col>
            </el-row>

            <!-- EXISTING TOOLBAR - UPDATED STYLING -->
            <div class="ccsp-all-campaigns-toolbar">
                <div class="ccsp-all-campaigns-toolbar-left">
                    <el-input
                        v-model="searchQuery"
                        placeholder="Search campaigns by name, subject, or creator..."
                        clearable
                        @input="handleSearch"
                        style="width: 400px;"
                    >
                        <template #prefix>
                            <i class="fas fa-search"></i>
                        </template>
                    </el-input>

                    <el-select
                        v-model="filterCampaignType"
                        placeholder="Filter by campaign type"
                        clearable
                        @change="handleFilterChange"
                        style="width: 180px; margin-left: 12px;"
                    >
                        <el-option label="All Types" value=""></el-option>
                        <el-option label="Normal Campaigns" value="normal_campaign"></el-option>
                        <el-option label="Sequence Campaigns" value="sequence_campaign"></el-option>
                        <el-option label="Recurring Campaigns" value="recurring_campaign"></el-option>
                    </el-select>

                    <el-select
                        v-model="filterStatus"
                        placeholder="Filter by status"
                        clearable
                        @change="handleFilterChange"
                        style="width: 160px; margin-left: 8px;"
                    >
                        <el-option label="All Status" value=""></el-option>
                        <el-option label="Draft" value="draft"></el-option>
                        <el-option label="Scheduled" value="scheduled"></el-option>
                        <el-option label="Sending" value="sending"></el-option>
                        <el-option label="Sent" value="sent"></el-option>
                        <el-option label="Paused" value="paused"></el-option>
                        <el-option label="Cancelled" value="cancelled"></el-option>
                    </el-select>

                    <el-select
                        v-model="filterEmailType"
                        placeholder="Filter by email type"
                        clearable
                        @change="handleFilterChange"
                        style="width: 160px; margin-left: 8px;"
                    >
                        <el-option label="All Email Types" value=""></el-option>
                        <el-option label="Newsletter" value="newsletter"></el-option>
                        <el-option label="Promotional" value="promotional"></el-option>
                        <el-option label="Transactional" value="transactional"></el-option>
                        <el-option label="Drip" value="drip"></el-option>
                        <el-option label="Automation" value="automation"></el-option>
                    </el-select>

                    <el-date-picker
                        v-model="filterDateRange"
                        type="daterange"
                        range-separator="to"
                        start-placeholder="Created from"
                        end-placeholder="Created to"
                        @change="handleFilterChange"
                        style="max-width: 380px;"
                    ></el-date-picker>
                </div>

                <div class="ccsp-all-campaigns-toolbar-right">
                    <el-button @click="handleExportCampaigns" :disabled="filteredCampaigns.length === 0">
                        <i class="fas fa-download"></i> Export All
                    </el-button>
                    <el-button @click="handleRefresh" :loading="loading">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </el-button>
                </div>
            </div>

            <div v-if="loading" class="ccsp-loading-container">
                <div class="ccsp-spinner">
                    <i class="fas fa-spinner fa-spin"></i>
                </div>
                <p>Loading all campaigns...</p>
            </div>

            <div v-if="!loading && filteredCampaigns.length === 0" class="ccsp-empty-state">
                <i class="fas fa-inbox"></i>
                <h3>No Campaigns Found</h3>
                <p>No campaigns match your filters.</p>
            </div>

            <div v-if="selectedCampaigns.length > 0" class="ccsp-bulk-actions-bar">
                <div class="bulk-info">
                    <i class="fas fa-check-circle"></i>
                    {{ selectedCampaigns.length }} campaign(s) selected
                </div>
                <div class="bulk-actions">
                    <el-button type="warning" size="medium" @click="handleBulkExport">
                        <i class="fas fa-download"></i> Export Selected
                    </el-button>
                    <el-button type="danger" size="medium" @click="handleBulkDelete" :loading="bulkDeleteLoading">
                        <i class="fas fa-trash-alt"></i> Delete Selected
                    </el-button>
                    <el-button type="default" size="medium" @click="selectedCampaigns = []">
                        <i class="fas fa-times"></i> Clear
                    </el-button>
                </div>
            </div>

            <el-card v-if="!loading && filteredCampaigns.length > 0" class="ccsp-all-campaigns-table-card">
                <el-table
                    :data="paginatedCampaigns"
                    stripe
                    style="width: 100%"
                    height="800px"
                    @selection-change="handleSelectionChange"
                >
                    <el-table-column type="selection" width="50"></el-table-column>
                    <el-table-column prop="id" label="ID" width="70" align="center" sortable fixed="left"></el-table-column>

                    <el-table-column prop="name" label="Campaign Name" min-width="280" sortable fixed="left">
                        <template #default="{ row }">
                            <div class="ccsp-campaign-name-cell">
                                <div class="campaign-icon" :style="{ backgroundColor: getCampaignColor(row.status) }">
                                    <i :class="getCampaignTypeIcon(row.campaign_type)"></i>
                                </div>
                                <div class="campaign-details">
                                    <div class="campaign-title">{{ row.name }}</div>
                                    <div class="campaign-meta">
                                        <span class="campaign-type-badge" :class="'type-' + row.campaign_type">
                                            {{ formatCampaignType(row.campaign_type) }}
                                        </span>
                                        <span class="campaign-subtext" v-if="row.created_by_name">by {{ row.created_by_name }}</span>
                                    </div>
                                    <div class="campaign-settings">
                                        <i v-for="icon in row.settings.icons"
                                        :key="icon.label"
                                        class="fas"
                                        :class="[icon.icon, { active: icon.active }]"
                                        :title="icon.label">
                                        </i>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </el-table-column>

                    <el-table-column label="Subject" min-width="230">
                    <template #default="scope">
                        <div
                        v-html="formatSubjectHTML(scope.row.subject)"
                        style="display:flex; flex-wrap:wrap;"
                        ></div>
                    </template>
                    </el-table-column>

                    <el-table-column label="Status" width="130" align="center">
                        <template #default="{ row }">
                            <el-tag :type="getStatusType(row.status)" effect="light">
                                <i :class="getStatusIcon(row.status)"></i>
                                {{ formatStatus(row.status) }}
                            </el-tag>
                        </template>
                    </el-table-column>

                    <el-table-column label="Email Type" width="140" align="center">
                        <template #default="{ row }">
                            <el-tag size="small" effect="light" :style="getEmailTypeStyle(row.email_types)">
                                <i :class="getTypeIcon(row.email_types)"></i>
                                {{ formatType(row.email_types) }}
                            </el-tag>
                        </template>
                    </el-table-column>

                    <el-table-column label="Campaign Type" width="140" align="center">
                        <template #default="{ row }">
                            <el-tag size="small" effect="plain" :style="getCampaignTypeStyle(row.campaign_type)">
                                <i :class="getCampaignTypeIcon(row.campaign_type)"></i>
                                {{ formatCampaignType(row.campaign_type) }}
                            </el-tag>
                        </template>
                    </el-table-column>

                    <el-table-column label="Recipients" width="120" align="center">
                        <template #default="{ row }">
                            <div class="ccsp-recipient-info">
                                <div class="count-number">{{ formatNumber(row.sent_count) }}</div>
                                <div class="count-label">sent</div>
                            </div>
                        </template>
                    </el-table-column>

                    <el-table-column label="Open Rate" width="130" align="center">
                        <template #default="{ row }">
                            <div v-if="row.sent_count > 0">
                                <span style="font-weight: 600; color: #0ea5e9;">
                                    {{ calculateOpenRate(row) }}%
                                </span>
                                <el-progress 
                                    :percentage="parseInt(calculateOpenRate(row))" 
                                    style="margin-top: 4px;"
                                    :color="getProgressColor(calculateOpenRate(row))"
                                ></el-progress>
                            </div>
                            <span v-else style="color: #94a3b8;">—</span>
                        </template>
                    </el-table-column>

                    <el-table-column label="Click Rate" width="130" align="center">
                        <template #default="{ row }">
                            <div v-if="row.sent_count > 0">
                                <span style="font-weight: 600; color: #10b981;">
                                    {{ calculateClickRate(row) }}%
                                </span>
                                <el-progress 
                                    :percentage="parseInt(calculateClickRate(row))" 
                                    style="margin-top: 4px;"
                                    :color="getProgressColor(calculateClickRate(row))"
                                ></el-progress>
                            </div>
                            <span v-else style="color: #94a3b8;">—</span>
                        </template>
                    </el-table-column>

                    <el-table-column label="From" width="200" show-overflow-tooltip>
                        <template #default="{ row }">
                            <div style="font-size: 12px;">
                                <div style="font-weight: 500;">{{ row.from_name }}</div>
                                <div style="color: #94a3b8;">{{ row.from_email }}</div>
                            </div>
                        </template>
                    </el-table-column>

                    <el-table-column prop="created_at" label="Created" width="160" sortable align="center">
                        <template #default="{ row }">
                            <div class="ccsp-date-cell">
                                <div class="date-text">{{ formatDate(row.created_at) }}</div>
                                <div class="date-ago">{{ getTimeAgo(row.created_at) }}</div>
                            </div>
                        </template>
                    </el-table-column>

                    <el-table-column label="Scheduled/Sent" width="160" align="center">
                        <template #default="{ row }">
                            <div v-if="row.sent_at || row.scheduled_at" class="ccsp-date-cell">
                                <div class="date-text">{{ formatDate(row.sent_at || row.scheduled_at) }}</div>
                                <div class="date-ago">{{ getTimeAgo(row.sent_at || row.scheduled_at) }}</div>
                            </div>
                            <span v-else style="color: #94a3b8;">—</span>
                        </template>
                    </el-table-column>

                    <el-table-column label="Pre-Header" width="180" show-overflow-tooltip>
                        <template #default="{ row }">
                            <span v-if="row.pre_header" style="font-size: 12px; color: #64748b;">{{ row.pre_header }}</span>
                            <span v-else style="color: #cbd5e1;">—</span>
                        </template>
                    </el-table-column>

                    <el-table-column label="Description" width="180" show-overflow-tooltip>
                        <template #default="{ row }">
                            <span v-if="row.camp_description" style="font-size: 12px; color: #64748b;">{{ row.camp_description }}</span>
                            <span v-else style="color: #cbd5e1;">—</span>
                        </template>
                    </el-table-column>
                </el-table>

                <div style="margin-top: 10px; padding: 10px; display: flex; justify-content: space-between; align-items: center;">
                    <div style="color: #64748b; font-size: 14px;">
                        Showing {{ (pagination.currentPage - 1) * pagination.pageSize + 1 }} to 
                        {{ Math.min(pagination.currentPage * pagination.pageSize, filteredCampaigns.length) }} 
                        of {{ filteredCampaigns.length }} campaigns
                    </div>
                    <el-pagination
                        v-model:current-page="pagination.currentPage"
                        v-model:page-size="pagination.pageSize"
                        :page-sizes="[10, 20, 50, 100]"
                        :total="filteredCampaigns.length"
                        layout="sizes, prev, pager, next"
                    ></el-pagination>
                </div>
            </el-card>
        </div>
    `,

    setup() {
        const loading = ref(false);
        const bulkDeleteLoading = ref(false);
        const searchQuery = ref('');
        const filterCampaignType = ref('');
        const filterStatus = ref('');
        const filterEmailType = ref('');
        const filterDateRange = ref(null);
        const selectedCampaigns = ref([]);
        const duplicatingId = ref(null);
        const deletingId = ref(null);
        const campaigns = ref([]);

        const statsCards = ref([
            { title: 'Total Campaigns', value: '0', icon: 'fas fa-paper-plane', color: '#0ea5e9', bgColor: '#e0f2fe', description: 'All campaign types' },
            { title: 'Campaign Status', value: '0 / 0 / 0 / 0', icon: 'fas fa-tasks', color: '#10b981', bgColor: '#ecfdf5', description: 'Draft / Active / Paused / Completed' },
            { title: 'Email Stats', value: '0 / 0 / 0', icon: 'fas fa-chart-bar', color: '#f59e0b', bgColor: '#fefce8', description: 'Sent / Opens / Clicks' },
            { title: 'Last Created', value: '-', icon: 'fas fa-calendar-alt', color: '#8b5cf6', bgColor: '#f3e8ff', description: 'Most recent campaign' }
        ]);

        const pagination = reactive({
            currentPage: 1,
            pageSize: 20
        });

        const filteredCampaigns = computed(() => {
            let filtered = [...campaigns.value];

            if (searchQuery.value) {
                const query = searchQuery.value.toLowerCase();
                filtered = filtered.filter(campaign =>
                    (campaign.name || '').toLowerCase().includes(query) ||
                    (campaign.subject || '').toLowerCase().includes(query) ||
                    (campaign.from_email || '').toLowerCase().includes(query) ||
                    (campaign.created_by_name || '').toLowerCase().includes(query)
                );
            }

            if (filterCampaignType.value) {
                filtered = filtered.filter(campaign => campaign.campaign_type === filterCampaignType.value);
            }

            if (filterStatus.value) {
                filtered = filtered.filter(campaign => campaign.status === filterStatus.value);
            }

            if (filterEmailType.value) {
                filtered = filtered.filter(campaign => campaign.email_types === filterEmailType.value);
            }

            if (filterDateRange.value && Array.isArray(filterDateRange.value) && filterDateRange.value.length === 2) {
                const start = new Date(filterDateRange.value[0]).getTime();
                const end = new Date(filterDateRange.value[1]).getTime();
                filtered = filtered.filter(campaign => {
                    const created = new Date(campaign.created_at).getTime();
                    return created >= start && created <= end;
                });
            }

            return filtered;
        });

        const paginatedCampaigns = computed(() => {
            const start = (pagination.currentPage - 1) * pagination.pageSize;
            const end = start + pagination.pageSize;
            return filteredCampaigns.value.slice(start, end);
        });

        const formatSubjectHTML = (subject, maxLength = 20) => {
            if (!subject) return '';
            try {
                const parsed = typeof subject === 'string' ? JSON.parse(subject) : subject;
                if (!parsed?.subjects || !Array.isArray(parsed.subjects)) return '';
                
                const colors = ['#409EFF', '#67C23A', '#E6A23C', '#F56C6C', '#909399'];
                return parsed.subjects.map((s, index) => {
                    let text = s?.text || '';
                    const percentage = s?.percentage ?? 0;
                    if (text.length > maxLength) text = text.slice(0, maxLength) + '...';
                    const color = colors[index % colors.length];
                    const variantLabel = `A${index + 1}`;
                    return `<span style="display:inline-flex;align-items:center;gap:6px;margin-right:8px;margin-bottom:6px;padding:0px 0px 0px 10px;border-radius:5px;background:${color}15;border:1px solid ${color}40;font-size:12px;max-width:100%;min-width:200px;white-space:normal;"><span style="font-weight:600;color:${color};flex-shrink:0;">${variantLabel}</span><span style="white-space:normal;word-break:break-word;line-height:1.3;flex:1;" title="${s.text}">${text}</span><span style="background:${color};color:#fff;border-radius:0px 5px 5px 0px;padding:1px 6px;font-size:11px;font-weight:600;flex-shrink:0;">${percentage}%</span></span>`;
                }).join('');
            } catch (e) {
                console.warn('Invalid subject format:', e);
                return '';
            }
        };

        const fetchAllCampaigns = async () => {
            loading.value = true;
            try {
                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                    method: 'POST',
                    body: new URLSearchParams({
                        action: 'ccspmailer_admin_action',
                        admin_action: 'get_all_campaigns_vue',
                        nonce: ccspmailer_admin.nonce
                    })
                });

                const data = await response.json();
                if (data.success) {
                    campaigns.value = Array.isArray(data.data.campaigns) ? data.data.campaigns : [];
                    pagination.currentPage = 1;
                    calculateStats();
                    ElNotification({ title: 'Success', message: 'All campaigns loaded successfully!', type: 'success', position: 'bottom-right', duration: 3000 });
                } else {
                    ElNotification({ title: 'Error', message: 'Failed to load campaigns - ' + (data.data || 'Unknown error'), type: 'error', position: 'bottom-right', duration: 3000 });
                }
            } catch (error) {
                console.error('Error fetching campaigns:', error);
                ElNotification({ title: 'Error', message: 'Failed to load campaigns .' + error.message, type: 'error', position: 'bottom-right', duration: 3000 });
            } finally {
                loading.value = false;
            }
        };

        const handleSearch = () => { pagination.currentPage = 1; };
        const handleFilterChange = () => { pagination.currentPage = 1; };
        const handleRefresh = () => { fetchAllCampaigns(); };
        const handleSelectionChange = (selection) => { selectedCampaigns.value = selection; };
        const handleBuildCampaign = (campaign) => { window.location.href = `${window.location.origin}/wp-admin/admin.php?page=ccsp-mailer-campaign-builder&campaign_id=${campaign.id}`; };
        const handleViewAnalytics = (campaign) => { window.location.href = `${window.location.origin}/wp-admin/admin.php?page=ccsp-mailer-analytics&campaign_id=${campaign.id}`; };

        const handleDuplicateCampaign = async (campaign) => {
            duplicatingId.value = campaign.id;
            try {
                const formData = new URLSearchParams({ action: 'ccspmailer_admin_action', admin_action: 'duplicate_campaign_vue', campaign_id: campaign.id, nonce: ccspmailer_admin.nonce });
                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', { method: 'POST', body: formData });
                const data = await response.json();
                if (data.success) {
                    ElNotification({ title: 'Success', message: `Campaign ${campaign.name} duplicated successfully!`, type: 'success', position: 'bottom-right', duration: 3000 });
                    await fetchAllCampaigns();
                } else {
                    ElNotification({ title: 'Error', message: data.data || 'Failed to duplicate campaign', type: 'error', position: 'bottom-right', duration: 3000 });
                }
            } catch (error) {
                console.error('Error:', error);
                ElNotification({ title: 'Error', message: 'Failed to duplicate campaign .' + error.message || 'Unknown error', type: 'error', position: 'bottom-right', duration: 3000 });
            } finally {
                duplicatingId.value = null;
            }
        };

        const handleDeleteCampaign = async (campaignId) => {
            try {
                await ElMessageBox.confirm('Are you sure you want to delete this campaign? This action cannot be undone.', 'Delete Campaign', { confirmButtonText: 'Delete', cancelButtonText: 'Cancel', type: 'warning' });
                deletingId.value = campaignId;
                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', { method: 'POST', body: new URLSearchParams({ action: 'ccspmailer_admin_action', admin_action: 'delete_campaign_vue', campaign_id: campaignId, nonce: ccspmailer_admin.nonce }) });
                const data = await response.json();
                if (data.success) {
                    ElNotification({ title: 'Success', message: `Campaign deleted successfully!`, type: 'success', position: 'bottom-right', duration: 3000 });
                    await fetchAllCampaigns();
                } else {
                    ElNotification({ title: 'Error', message: data.data || 'Failed to delete campaign', type: 'error', position: 'bottom-right', duration: 3000 });
                }
            } catch (error) {
                if (error !== 'cancel') {
                    console.error('Error:', error);
                    ElNotification({ title: 'Error', message: 'Failed to delete campaign .' + error.message || 'Unknown error', type: 'error', position: 'bottom-right', duration: 3000 });
                }
            } finally {
                deletingId.value = null;
            }
        };

        const handleBulkDelete = async () => {
            try {
                await ElMessageBox.confirm(`Delete ${selectedCampaigns.value.length} campaign(s)? This action cannot be undone.`, 'Delete Campaigns', { confirmButtonText: 'Delete', cancelButtonText: 'Cancel', type: 'warning' });
                bulkDeleteLoading.value = true;
                let deletedCount = 0;
                for (const campaign of selectedCampaigns.value) {
                    const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', { method: 'POST', body: new URLSearchParams({ action: 'ccspmailer_admin_action', admin_action: 'delete_campaign_vue', campaign_id: campaign.id, nonce: ccspmailer_admin.nonce }) });
                    const data = await response.json();
                    if (data.success) deletedCount++;
                }
                ElNotification({ title: 'Success', message: `${deletedCount} campaign(s) deleted successfully!`, type: 'success', position: 'bottom-right', duration: 5000 });
                selectedCampaigns.value = [];
                await fetchAllCampaigns();
            } catch (error) {
                if (error !== 'cancel') {
                    console.error('Error:', error);
                    ElNotification({ title: 'Error', message: 'Failed to delete campaigns', type: 'error', position: 'bottom-right', duration: 3000 });
                }
            } finally {
                bulkDeleteLoading.value = false;
            }
        };

        const handleExportCampaigns = () => {
            const campaignIds = filteredCampaigns.value.map(c => c.id).join(',');
            window.location.href = `${window.ajaxurl}?action=ccspmailer_admin_action&admin_action=export_campaigns_vue&campaign_ids=${campaignIds}&nonce=${ccspmailer_admin.nonce}`;
            ElNotification({ title: 'Success', message: 'Download starting...', type: 'success', position: 'bottom-right', duration: 3000 });
        };

        const handleBulkExport = () => {
            const campaignIds = selectedCampaigns.value.map(c => c.id).join(',');
            window.location.href = `${window.ajaxurl}?action=ccspmailer_admin_action&admin_action=export_campaigns_vue&campaign_ids=${campaignIds}&nonce=${ccspmailer_admin.nonce}`;
            ElNotification({ title: 'Success', message: 'Download starting...', type: 'success', position: 'bottom-right', duration: 3000 });
        };

        const getStatusType = (status) => { const map = { 'draft': 'info', 'scheduled': 'warning', 'sending': 'success', 'sent': 'success', 'paused': 'warning', 'cancelled': 'danger' }; return map[status] || 'info'; };
        const getStatusIcon = (status) => { const map = { 'draft': 'fas fa-file-alt', 'scheduled': 'fas fa-calendar-alt', 'sending': 'fas fa-paper-plane', 'sent': 'fas fa-check', 'paused': 'fas fa-pause', 'cancelled': 'fas fa-times', 'processing': 'fas fa-cog', 'completed': 'fas fa-check-double', 'active': 'fas fa-play' }; return map[status] || 'fas fa-question'; };
        const getCampaignColor = (status) => { const map = { 'draft': '#3b82f6', 'scheduled': '#f59e0b', 'sending': '#10b981', 'sent': '#10b981', 'paused': '#f59e0b', 'cancelled': '#ef4444', 'processing': '#3b82f6', 'completed': '#10b981', 'active': '#10b981' }; return map[status] || '#6b7280'; };
        const getCampaignTypeIcon = (type) => { const map = { 'normal_campaign': 'fas fa-bullhorn', 'sequence_campaign': 'fas fa-stream', 'recurring_campaign': 'fas fa-sync-alt' }; return map[type] || 'fas fa-envelope'; };
        const getCampaignTypeStyle = (type) => { const map = { 'normal_campaign': { backgroundColor: '#dbeafe', borderColor: '#0284c7', color: '#0c4a6e' }, 'sequence_campaign': { backgroundColor: '#dcfce7', borderColor: '#16a34a', color: '#166534' }, 'recurring_campaign': { backgroundColor: '#fce7f3', borderColor: '#ec4899', color: '#831843' } }; return map[type] || { backgroundColor: '#f3f4f6', borderColor: '#d1d5db', color: '#4b5563' }; };
        const getEmailTypeStyle = (type) => { const map = { 'newsletter': { backgroundColor: '#dbeafe', color: '#0c4a6e' }, 'promotional': { backgroundColor: '#fecaca', color: '#7f1d1d' }, 'transactional': { backgroundColor: '#c7d2fe', color: '#3730a3' }, 'drip': { backgroundColor: '#bfdbfe', color: '#0c2d6b' }, 'automation': { backgroundColor: '#d1d5db', color: '#1f2937' } }; return map[type] || { backgroundColor: '#f3f4f6', color: '#4b5563' }; };
        const formatStatus = (status) => { const map = { 'draft': 'Draft', 'scheduled': 'Scheduled', 'sending': 'Sending', 'sent': 'Sent', 'paused': 'Paused', 'cancelled': 'Cancelled', 'processing': 'Processing', 'completed': 'Completed', 'active': 'Active' }; return map[status] || status; };
        const formatCampaignType = (type) => { const map = { 'normal_campaign': 'Normal', 'sequence_campaign': 'Sequence', 'recurring_campaign': 'Recurring' }; return map[type] || type; };
        const formatType = (type) => { const map = { 'newsletter': 'Newsletter', 'promotional': 'Promotional', 'transactional': 'Transactional', 'drip': 'Drip', 'automation': 'Automation' }; return map[type] || type; };
        const getTypeIcon = (type) => { const map = { 'newsletter': 'fas fa-newspaper', 'promotional': 'fas fa-tag', 'transactional': 'fas fa-receipt', 'drip': 'fas fa-water', 'automation': 'fas fa-robot' }; return map[type] || 'fas fa-envelope'; };

        const formatDate = (dateString) => { if (!dateString) return 'N/A'; const date = new Date(dateString); return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' }); };
        const getTimeAgo = (dateString) => { if (!dateString) return ''; const date = new Date(dateString); const seconds = Math.floor((new Date() - date) / 1000); if (seconds < 60) return 'Just now'; const minutes = Math.floor(seconds / 60); if (minutes < 60) return `${minutes}m ago`; const hours = Math.floor(minutes / 60); if (hours < 24) return `${hours}h ago`; const days = Math.floor(hours / 24); return `${days}d ago`; };
        const formatNumber = (num) => { if (!num) return '0'; num = Number(num); if (num >= 1_000_000_000) return (num / 1_000_000_000).toFixed(1).replace(/\.0$/, '') + 'B'; if (num >= 1_000_000) return (num / 1_000_000).toFixed(1).replace(/\.0$/, '') + 'M'; if (num >= 1_000) return (num / 1_000).toFixed(1).replace(/\.0$/, '') + 'K'; return num.toString(); };
        const calculateOpenRate = (campaign) => { const sent = parseInt(campaign.sent_count || 0); const opened = parseInt(campaign.open_count || 0); if (sent === 0) return '0'; return Math.round((opened / sent) * 100); };
        const calculateClickRate = (campaign) => { const sent = parseInt(campaign.sent_count || 0); const clicked = parseInt(campaign.click_count || 0); if (sent === 0) return '0'; return Math.round((clicked / sent) * 100); };
        const getProgressColor = (percentage) => { if (percentage >= 50) return '#10b981'; if (percentage >= 25) return '#f59e0b'; return '#ef4444'; };

        const calculateStats = () => {
            if (campaigns.value.length === 0) { statsCards.value[0].value = '0'; statsCards.value[1].value = '0 / 0 / 0 / 0'; statsCards.value[2].value = '0 / 0 / 0'; statsCards.value[3].value = '-'; return; }
            const totalCampaigns = campaigns.value.length; statsCards.value[0].value = totalCampaigns.toString();
            const draftCount = campaigns.value.filter(c => c.status === 'draft').length;
            const activeCount = campaigns.value.filter(c => c.status === 'sending' || c.status === 'scheduled').length;
            const pausedCount = campaigns.value.filter(c => c.status === 'paused').length;
            const completedCount = campaigns.value.filter(c => c.status === 'completed' || c.status === 'sent').length;
            statsCards.value[1].value = `${draftCount} / ${activeCount} / ${pausedCount} / ${completedCount}`;
            const totalSent = campaigns.value.reduce((sum, c) => sum + parseInt(c.sent_count || 0), 0);
            const totalOpens = campaigns.value.reduce((sum, c) => sum + parseInt(c.open_count || 0), 0);
            const totalClicks = campaigns.value.reduce((sum, c) => sum + parseInt(c.click_count || 0), 0);
            statsCards.value[2].value = `${formatNumber(totalSent)} / ${formatNumber(totalOpens)} / ${formatNumber(totalClicks)}`;
            if (campaigns.value.length > 0) { const sorted = [...campaigns.value].sort((a, b) => new Date(b.created_at || 0) - new Date(a.created_at || 0)); statsCards.value[3].value = formatDate(sorted[0].created_at); } else { statsCards.value[3].value = '-'; }
        };

        const formatNumberStats = (num) => { if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M'; if (num >= 1000) return (num / 1000).toFixed(1) + 'K'; return num.toString(); };

        onMounted(() => { fetchAllCampaigns(); });

        return {
            loading, bulkDeleteLoading, searchQuery, filterCampaignType, filterStatus, filterEmailType, filterDateRange,
            selectedCampaigns, duplicatingId, deletingId, campaigns, filteredCampaigns, paginatedCampaigns, pagination,
            handleSearch, handleFilterChange, handleRefresh, handleSelectionChange, handleBuildCampaign, handleViewAnalytics,
            handleDuplicateCampaign, handleDeleteCampaign, handleBulkDelete, handleBulkExport, handleExportCampaigns,
            getStatusType, getStatusIcon, getCampaignColor, getCampaignTypeIcon, getCampaignTypeStyle, getEmailTypeStyle,
            formatStatus, formatCampaignType, formatType, getTypeIcon, formatDate, getTimeAgo, formatNumber,
            calculateOpenRate, calculateClickRate, getProgressColor, formatSubjectHTML,
            statsCards, calculateStats, formatNumberStats
        };
    }
};

// ==========================================
// APP INITIALIZATION
// ==========================================

// Works in legacy way 
// const app = createApp({
//     template: '<AllCampaignsManager />',
//     components: { AllCampaignsManager }
// });

// app.use(ElementPlus, {
//     zIndex: 99999
// });

// const container = document.getElementById('ccspmailer-campaign-all-vue-container');
// if (container) {
//     app.mount(container);
// } else {
//     console.error('❌ CRITICAL: all campaigns Vue container not found!');
// }

// Works in legacy way 



// Spa way added 

export default AllCampaignsManager;
export { AllCampaignsManager };

const container = document.getElementById(
    'ccspmailer-campaign-all-vue-container'
);

if (container) {
    const app = createApp({
        template: '<AllCampaignsManager />',
        components: { AllCampaignsManager },
    });

    app.use(ElementPlus, {
        zIndex: 99999,
    });

    app.mount(container);
}

// Spa way added 