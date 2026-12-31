import { createApp, ref, reactive, computed, onMounted, watch, nextTick } from 'vue';
import ElementPlus,{ElNotification, ElLoading, ElSkeleton, ElMessage, ElMessageBox} from 'element-plus';
import * as echarts from 'echarts';

        const AllEmailsManager = {
            template: `
                <div class="ccsp-all-emails-manager-wrapper">

                    <!--    NEW: PROFESSIONAL HEADER -->
                    <div class="allemail-header">
                        <div class="allemail-header-left">
                            <h1 class="allemail-page-title">
                                <i class="fas fa-envelope"></i>
                                All Emails
                            </h1>
                            <p class="allemail-page-subtitle">Monitor and manage all sent emails from your campaigns</p>
                        </div>
                    </div>


                    <!--    NEW: STATS CARDS ROW -->
                    <el-row :gutter="16" class="allemail-stats-row">
                        <el-col :xs="24" :sm="12" :md="6" v-for="card in statsCards" :key="card.title">
                            <el-card shadow="hover" class="allemail-stat-card">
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


                    

                    
                        <div class="ccsp-all-emails-toolbar">
                            <div class="ccsp-all-emails-toolbar-left">
                                <el-input
                                    v-model="searchQuery"
                                    placeholder="Search emails by recipient, subject, or campaign..."
                                    clearable
                                    @input="handleSearch"
                                    style="width: 420px;"
                                >
                                    <template #prefix>
                                        <i class="fas fa-search"></i>
                                    </template>
                                </el-input>

                                <el-select
                                    v-model="filterStatus"
                                    placeholder="Filter by status"
                                    clearable
                                    @change="handleFilterChange"
                                    style="width: 160px; margin-left: 12px;"
                                >
                                    <el-option label="All Status" value=""></el-option>
                                    <el-option label="Pending" value="pending"></el-option>
                                    <el-option label="Processing" value="processing"></el-option>
                                    <el-option label="Sent" value="sent"></el-option>
                                    <el-option label="Failed" value="failed"></el-option>
                                    <el-option label="Bounced" value="bounced"></el-option>
                                </el-select>

                                <el-select
                                    v-model="filterCampaignStatus"
                                    placeholder="Filter by campaign"
                                    clearable
                                    @change="handleFilterChange"
                                    style="width: 180px; margin-left: 8px;"
                                >
                                    <el-option label="All Campaigns" value=""></el-option>
                                    <el-option v-for="campaign in uniqueCampaigns" 
                                        :key="campaign.id" 
                                        :label="campaign.name" 
                                        :value="campaign.id">
                                    </el-option>
                                </el-select>

                                <el-date-picker
                                    v-model="filterDateRange"
                                    type="daterange"
                                    range-separator="to"
                                    start-placeholder="From"
                                    end-placeholder="To"
                                    @change="handleFilterChange"
                                    style="max-width: 780px;"
                                ></el-date-picker>
                            </div>

                            <div class="ccsp-all-emails-toolbar-right">
                                <el-button @click="handleRefresh" :loading="loading">
                                    <i class="fas fa-sync-alt"></i> Refresh
                                </el-button>
                                <el-button @click="handleExportEmails" :disabled="filteredEmails.length === 0">
                                    <i class="fas fa-download"></i> Export
                                </el-button>
                            </div>
                        </div>

                        <!-- Loading Spinner -->
                        <div v-if="loading" class="ccsp-loading-overlay">
                            <div class="ccsp-loading-spinner-wrapper">
                                <div class="ccsp-spinner">
                                    <i class="fas fa-spinner fa-spin"></i>
                                </div>
                                <p class="ccsp-loading-text">{{ loadingMessage }}</p>
                            </div>
                        </div>

                        <div v-if="selectedEmails.length > 0" class="ccsp-bulk-actions-bar">
                            <div class="bulk-info">
                                <i class="fas fa-check-circle"></i>
                                {{ selectedEmails.length }} email(s) selected
                            </div>
                            <div class="bulk-actions">
                                <!-- ✅ NEW: Bulk Hold Button -->
                                <el-button 
                                    type="warning" 
                                    size="small" 
                                    @click="handleBulkHold" 
                                    :loading="bulkHoldLoading"
                                    :disabled="selectedEmails.every(e => ['sent', 'processing'].includes(e.status))"
                                >
                                    <i class="fas fa-pause"></i> Hold Selected
                                </el-button>

                                <!-- ✅ NEW: Bulk Resume Button -->
                                <el-button 
                                    type="success" 
                                    size="small" 
                                    @click="handleBulkResume" 
                                    :loading="bulkResumeLoading"
                                    :disabled="!selectedEmails.some(e => e.status === 'onhold')"
                                >
                                    <i class="fas fa-play"></i> Resume Selected
                                </el-button>

                                <el-button type="warning" size="small" @click="handleBulkResend" :loading="bulkResendLoading">
                                    <i class="fas fa-paper-plane"></i> Resend Selected
                                </el-button>
                                <el-button type="primary" size="small" @click="handleBulkExport">
                                    <i class="fas fa-download"></i> Export Selected
                                </el-button>
                                <el-button type="danger" size="small" @click="handleBulkDelete" :loading="bulkDeleteLoading">
                                    <i class="fas fa-trash-alt"></i> Delete Selected
                                </el-button>
                                <el-button type="default" size="small" @click="selectedEmails = []">
                                    <i class="fas fa-times"></i> Clear
                                </el-button>
                            </div>
                        </div>


                        <div v-if="!loading" class="ccsp-all-emails-manager-content">
                            <div v-if="!loading && filteredEmails.length === 0" class="ccsp-empty-state">
                                <i class="fas fa-envelope-open"></i>
                                <h3>No Emails Found</h3>
                                <p>No emails match your filters.</p>
                            </div>

                        <el-card v-if="!loading && filteredEmails.length > 0" class="ccsp-all-emails-table-card">
                            <el-table
                                :data="paginatedEmails"
                                stripe
                                style="width: 100%"
                                max-height="600"
                                @selection-change="handleSelectionChange"
                            >
                                <el-table-column type="selection" width="30"></el-table-column>
                                <el-table-column prop="id" label="ID" width="65" align="center" sortable fixed="left"></el-table-column>

                                <el-table-column prop="email" label="Recipient Email" min-width="230" sortable fixed="left" show-overflow-tooltip>
                                    <template #default="{ row }">
                                        <div class="email-recipient-cell">
                                            <i class="fas fa-envelope" style="color: #0ea5e9; margin-right: 8px;"></i>
                                            <span>{{ row.email_to }}</span>
                                        </div>
                                        <div v-if="row.subscriber_name" style="display: flex; align-items: center; gap: 6px;">
                                            <i class="fas fa-user-circle" style="color: #8b5cf6;"></i>
                                            <span>{{ row.subscriber_name }}</span>
                                        </div>
                                        <span v-else style="color: #cbd5e1;">—</span>
                                    </template>
                                </el-table-column>

                                <el-table-column prop="subject" label="Subject" min-width="280" show-overflow-tooltip>
                                    <template #default="{ row }">
                                        <span style=" font-weight: 500;">{{ row.email_subject }}</span>
                                    </template>
                                </el-table-column>

                                <el-table-column prop="campaign_name" label="Campaign" min-width="200" show-overflow-tooltip>
                                    <template #default="{ row }">
                                        <div class="campaign-name-cell">
                                            <i class="fas fa-bullhorn" style="color: #f59e0b; margin-right: 6px;"></i>
                                            <span>{{ row.campaign_name || 'N/A' }}</span>
                                        </div>
                                    </template>
                                </el-table-column>

                                

                                <el-table-column label="Status" width="140" align="center">
                                    <template #default="{ row }">
                                        <el-tag :type="getStatusType(row.status)" effect="light">
                                            <i :class="getStatusIcon(row.status)"></i>
                                            {{ formatStatus(row.status) }}
                                        </el-tag>
                                    </template>
                                </el-table-column>

                                <el-table-column label="Attempts" width="100" align="center">
                                    <template #default="{ row }">
                                        <div style="display: flex; align-items: center; justify-content: center; gap: 4px;">
                                            <span style="font-weight: 600;">{{ row.attempts || 0 }}</span>
                                            <i v-if="row.attempts > 0" class="fas fa-redo" style="color: #f59e0b; font-size: 12px;"></i>
                                        </div>
                                    </template>
                                </el-table-column>

                                <el-table-column   label="Error Message"    min-width="240" align="center">
                                    <template #default="{ row }">
                                        <div v-if="row.error_message"
                                            style="display:flex;align-items:center;gap:6px;">
                                            <el-tooltip placement="top" :show-after="300">
                                                <template #content>
                                                    <div style="max-width:400px;white-space:normal; word-break:break-word;">
                                                        {{ row.error_message }}
                                                    </div>
                                                </template>
                                                <i class="fas fa-exclamation-circle" style="color:#ef4444;cursor:pointer;"></i>
                                            </el-tooltip>
                                            <span style="color:#ef4444;font-size:12px;">
                                                {{ truncateText(row.error_message, 40) }}
                                            </span>
                                        </div>
                                        <span v-else style="color:#cbd5e1;">—</span>
                                    </template>
                                </el-table-column>

                                <el-table-column label="Scheduled At" width="160" align="center">
                                    <template #default="{ row }">
                                        <div class="ccsp-date-cell">
                                            <div class="date-text">{{ formatDate(row.scheduled_at) }}</div>
                                            <div class="date-ago">{{ getTimeAgo(row.scheduled_at) }}</div>
                                        </div>
                                    </template>
                                </el-table-column>

                                <el-table-column label="Sent At" width="160" align="center">
                                    <template #default="{ row }">
                                        <div v-if="row.sent_at" class="ccsp-date-cell">
                                            <div class="date-text">{{ formatDate(row.sent_at) }}</div>
                                            <div class="date-ago">{{ getTimeAgo(row.sent_at) }}</div>
                                        </div>
                                        <span v-else style="color: #cbd5e1;">—</span>
                                    </template>
                                </el-table-column>

                                <el-table-column label="Delivered At" width="160" align="center">
                                    <template #default="{ row }">
                                        <div v-if="row.delivered_at" class="ccsp-date-cell" style="display: flex; flex-direction: column; align-items: center; ">
                                            <div class="date-text">{{ formatDate(row.delivered_at) }}</div>
                                            <el-tag size="mini" effect="dark" style="margin-left: 6px; max-height:1.2rem; max-width:fit-content;" :type="row.delivered_at ? 'success' : 'info'">
                                               {{ getTimeAgo(row.delivered_at) }}
                                            </el-tag>
                                        </div>
                                        <span v-else style="color: #cbd5e1;">—</span>
                                    </template>
                                </el-table-column>

                                <el-table-column label="Created At" width="160" align="center" sortable>
                                    <template #default="{ row }">
                                        <div class="ccsp-date-cell">
                                            <div class="date-text">{{ formatDate(row.created_at) }}</div>
                                            <div class="date-ago">{{ getTimeAgo(row.created_at) }}</div>
                                        </div>
                                    </template>
                                </el-table-column>

                                <el-table-column label="Actions" width="160" fixed="right" align="center">
                                    <template #default="{ row }">
                                        <div>
                                            <!-- Row 1 -->
                                            <el-button-group>
                                                <el-tooltip content="View Email Content" placement="top">
                                                    <el-button type="info" size="small" @click="handleViewEmail(row)">
                                                        <i class="fas fa-eye"></i>
                                                    </el-button>
                                                </el-tooltip>

                                                <el-tooltip content="View Subscriber" placement="top">
                                                    <el-button 
                                                        type="primary" 
                                                        size="small" 
                                                        @click="handleOpenSubscriberDrawer(row)"
                                                        :disabled="!row.subscriber_id"
                                                    >
                                                        <i class="fas fa-user"></i>
                                                    </el-button>
                                                </el-tooltip>

                                                <el-tooltip content="View Campaign" placement="top">
                                                    <el-button 
                                                        type="success" 
                                                        size="small" 
                                                        @click="handleOpenCampaignDrawer(row)"
                                                        :disabled="!row.campaign_id"
                                                    >
                                                        <i class="fas fa-chart-bar"></i>
                                                    </el-button>
                                                </el-tooltip>
                                            </el-button-group>

                                            <!-- Row 2 -->
                                            <el-button-group style="margin-top: 5px;">
                                                <el-tooltip 
                                                    :content="row.status === 'onhold' ? 'Resume Email' : 'Hold Email'" 
                                                    placement="top"
                                                >
                                                    <el-button 
                                                        :type="row.status === 'onhold' ? 'success' : 'warning'" 
                                                        size="small" 
                                                        @click="handleToggleHoldEmail(row)"
                                                        :disabled="['sent', 'processing'].includes(row.status)"
                                                        :loading="holdingId === row.id || resumingId === row.id"
                                                    >
                                                        <i :class="row.status === 'onhold' ? 'fas fa-play' : 'fas fa-pause'"></i>
                                                    </el-button>
                                                </el-tooltip>

                                                <el-tooltip content="Resend Email" placement="top">
                                                    <el-button 
                                                        type="warning" 
                                                        size="small" 
                                                        @click="handleResendEmail(row)"
                                                        :disabled="row.status === 'sent' || row.status === 'processing'"
                                                        :loading="resendingId === row.id"
                                                    >
                                                        <i class="fas fa-paper-plane"></i>
                                                    </el-button>
                                                </el-tooltip>

                                                <el-tooltip content="Delete Email" placement="top">
                                                    <el-button 
                                                        type="danger" 
                                                        size="small" 
                                                        @click="handleDeleteEmail(row.id)"
                                                        :loading="deletingId === row.id"
                                                    >
                                                        <i class="fas fa-trash"></i>
                                                    </el-button>
                                                </el-tooltip>
                                            </el-button-group>
                                        </div>
                                    </template>
                                </el-table-column>


                            </el-table>

                            <div style="margin-top: 16px; padding: 12px; display: flex; justify-content: space-between; align-items: center; border-radius: 6px; ">
                                <div style="color: #64748b; font-size: 14px; font-weight: 500;">
                                    Showing {{ (pagination.currentPage - 1) * pagination.pageSize + 1 }} to 
                                    {{ Math.min(pagination.currentPage * pagination.pageSize, pagination.total) }} 
                                    of {{ pagination.total }} emails
                                </div>
                                <el-pagination
                                    v-model:current-page="pagination.currentPage"
                                    v-model:page-size="pagination.pageSize"
                                    :page-sizes="[10, 20, 50, 100, 500, 1000, 10000, 100000, 1000000]"
                                    :total="pagination.total"
                                    layout="sizes, prev, pager, next"
                                    @current-change="handlePageChange"
                                    @size-change="handlePageSizeChange"
                                ></el-pagination>
                            </div>
                        </el-card>

                        


                       <!-- Email Details Modal - ROBUST & PROFESSIONAL -->
                        <!-- Email Details Modal - ROBUST & PROFESSIONAL (UPDATED) -->
                        <el-dialog 
                            v-model="emailViewDialog.visible" 
                            title="" 
                            width="90%" 
                            :close-on-click-modal="false"
                            :show-close = "false"
                            custom-class="all_email_cp_dialog"
                            class="all_email_cp_dialog"
                            top="5vh"
                        >
                            <!-- Loading State -->
                            <div v-if="emailViewDialog.loading" class="all_email_cp_loading">
                                <i class="fas fa-spinner fa-spin"></i>
                                <span>Fetching email details...</span>
                            </div>

                            <!-- Main Content Wrapper -->
                            <div v-else-if="emailViewDialog.email" class="all_email_cp_wrapper">
                                
                                <!-- Header Section (Fixed) -->
                                <div class="all_email_cp_header">
                                    <div class="all_email_cp_header_left">
                                        <el-tag :type="getStatusType(emailViewDialog.email.status)" effect="dark" size="large" class="all_email_cp_status_badge">
                                            <i :class="getStatusIcon(emailViewDialog.email.status)"></i>
                                            {{ formatStatus(emailViewDialog.email.status) }}
                                        </el-tag>
                                        <div class="all_email_cp_title_group">
                                            <h2 class="all_email_cp_subject">{{ emailViewDialog.email.email_subject }}</h2>
                                            <div class="all_email_cp_meta_inline">
                                                <span><i class="fas fa-user"></i> {{ emailViewDialog.email.subscriber_name || 'Unknown' }}</span>
                                                <span class="separator">•</span>
                                                <span><i class="fas fa-envelope"></i> {{ emailViewDialog.email.email_to }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="all_email_cp_header_right">
                                        <el-button size="small" @click="handleResendEmail(emailViewDialog.email)" :disabled="emailViewDialog.email.status === 'sent'">
                                            <i class="fas fa-redo"></i> Resend
                                        </el-button>
                                    </div>
                                </div>

                                <!-- Main Grid Layout (Split View) -->
                                <div class="all_email_cp_grid">
                                    
                                    <!-- Left Column: Metadata (INDEPENDENT SCROLL) -->
                                    <div class="all_email_cp_sidebar">
                                        
                                        <!-- Recipient Card -->
                                        <div class="all_email_cp_card">
                                            <div class="all_email_cp_card_title">
                                                <i class="fas fa-user-circle"></i> Recipient
                                            </div>
                                            <div class="all_email_cp_card_content">
                                                <div class="all_email_cp_row">
                                                    <span class="all_email_cp_label">Email</span>
                                                    <span class="all_email_cp_value text-primary">{{ emailViewDialog.email.email_to }}</span>
                                                </div>
                                                <div class="all_email_cp_row">
                                                    <span class="all_email_cp_label">Subscriber ID</span>
                                                    <span class="all_email_cp_value">
                                                        <el-tag size="small" effect="plain">#{{ emailViewDialog.email.subscriber_id || 'N/A' }}</el-tag>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Sender Card -->
                                        <div class="all_email_cp_card">
                                            <div class="all_email_cp_card_title">
                                                <i class="fas fa-paper-plane"></i> Sender
                                            </div>
                                            <div class="all_email_cp_card_content">
                                                <div class="all_email_cp_row">
                                                    <span class="all_email_cp_label">From</span>
                                                    <span class="all_email_cp_value">{{ emailViewDialog.email.from_name || 'N/A' }} <span class="text-muted">&lt;{{ emailViewDialog.email.from_email || 'N/A' }}&gt;</span></span>
                                                </div>
                                                <div class="all_email_cp_row">
                                                    <span class="all_email_cp_label">Reply-To</span>
                                                    <span class="all_email_cp_value">{{ emailViewDialog.email.email_reply_to || 'N/A' }}</span>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Schedule Card -->
                                        <div class="all_email_cp_card">
                                            <div class="all_email_cp_card_title">
                                                <i class="fas fa-clock"></i> Timing
                                            </div>
                                            <div class="all_email_cp_card_content">
                                                <div class="all_email_cp_row">
                                                    <span class="all_email_cp_label">Created</span>
                                                    <span class="all_email_cp_value">{{ formatDate(emailViewDialog.email.created_at) }}</span>
                                                </div>
                                                <div class="all_email_cp_row">
                                                    <span class="all_email_cp_label">Scheduled</span>
                                                    <span class="all_email_cp_value">{{ formatDate(emailViewDialog.email.scheduled_at) }}</span>
                                                </div>
                                                <div class="all_email_cp_row">
                                                    <span class="all_email_cp_label">Sent</span>
                                                    <span class="all_email_cp_value text-success">{{ emailViewDialog.email.sent_at ? formatDate(emailViewDialog.email.sent_at) : 'Pending' }}</span>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Status & Error Card -->
                                        <div class="all_email_cp_card">
                                            <div class="all_email_cp_card_title">
                                                <i class="fas fa-info-circle"></i> Status
                                            </div>
                                            <div class="all_email_cp_card_content">
                                                <div class="all_email_cp_row">
                                                    <span class="all_email_cp_label">Attempts</span>
                                                    <span class="all_email_cp_value">
                                                        <el-tag size="small" :type="emailViewDialog.email.attempts > 1 ? 'warning' : 'info'">
                                                            {{ emailViewDialog.email.attempts || 0 }}
                                                        </el-tag>
                                                    </span>
                                                </div>
                                                <div v-if="emailViewDialog.email.error_message" class="all_email_cp_error_box">
                                                    <i class="fas fa-exclamation-triangle"></i>
                                                    <div>{{ emailViewDialog.email.error_message }}</div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Campaign Card -->
                                        <div class="all_email_cp_card" v-if="emailViewDialog.email.campaign_id">
                                            <div class="all_email_cp_card_title">
                                                <i class="fas fa-bullhorn"></i> Campaign
                                            </div>
                                            <div class="all_email_cp_card_content">
                                                <div class="all_email_cp_row">
                                                    <span class="all_email_cp_label">Name</span>
                                                    <span class="all_email_cp_value">{{ emailViewDialog.email.campaign_name || 'N/A' }}</span>
                                                </div>
                                                <div class="all_email_cp_row">
                                                    <span class="all_email_cp_label">ID</span>
                                                    <span class="all_email_cp_value">#{{ emailViewDialog.email.campaign_id }}</span>
                                                </div>
                                            </div>
                                        </div>

                                    </div>

                                    <!-- Right Column: Content (INDEPENDENT SCROLL) -->
                                    <div class="all_email_cp_main">
                                        <div class="all_email_cp_content_header">
                                            <span><i class="fas fa-layer-group"></i> Email Content</span>
                                        </div>
                                        
                                        <div class="all_email_cp_content_body">
                                            <!-- Preheader -->
                                            <div v-if="emailViewDialog.email.email_preheader" class="all_email_cp_preheader">
                                                <strong>Preheader:</strong> {{ emailViewDialog.email.email_preheader }}
                                            </div>

                                            <!-- Email Body -->
                                            <div class="all_email_cp_iframe_container">
                                                <iframe 
                                                    v-if="emailViewDialog.email.email_body"
                                                    :srcdoc="emailViewDialog.email.email_body" 
                                                    class="all_email_cp_iframe"
                                                    sandbox="allow-same-origin"
                                                ></iframe>
                                                <div v-else class="all_email_cp_no_content">
                                                    <i class="fas fa-file-alt"></i>
                                                    <p>No content available</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>
                            </div>

                            <!-- Error State -->
                            <div v-else class="all_email_cp_error_state">
                                <i class="fas fa-times-circle"></i>
                                <p>Could not load email data.</p>
                            </div>

                            <!-- Footer -->
                            <template #footer>
                                <div class="all_email_cp_footer">
                                    <el-button @click="emailViewDialog.visible = false">
                                        <i class="fas fa-times"></i> Close
                                    </el-button>
                                </div>
                            </template>
                        </el-dialog>



                        <!-- Subscriber Drawer -->
                        <el-drawer
                            v-model="subscriberDrawer.visible"
                            :title="'Subscriber Details'"
                            direction="rtl"
                            size="45%"
                        >
                            <div v-if="subscriberDrawer.loading" class="drawer-loading">
                                <i class="fas fa-spinner fa-spin"></i>
                                <p>Loading subscriber details...</p>
                            </div>

                            <div v-else-if="subscriberDrawer.data" class="subscriber-details-drawer">
                                <!-- Subscriber Header -->
                                <div class="subscriber-header">
                                    <div class="subscriber-avatar">
                                        {{ subscriberDrawer.data.first_name?.charAt(0).toUpperCase() }}{{ subscriberDrawer.data.last_name?.charAt(0).toUpperCase() }}
                                    </div>
                                    <div class="subscriber-info">
                                        <h3>{{ subscriberDrawer.data.first_name }} {{ subscriberDrawer.data.last_name }}</h3>
                                        <p>{{ subscriberDrawer.data.email }}</p>
                                    </div>
                                </div>

                                <!-- Subscriber Status -->
                                <div class="subscriber-status">
                                    <el-tag :type="subscriberDrawer.data.status === 'subscribed' ? 'success' : 'danger'" effect="light">
                                        {{ subscriberDrawer.data.status ? subscriberDrawer.data.status.toUpperCase() : 'N/A' }}
                                    </el-tag>
                                </div>

                                <!-- Divider -->
                                <el-divider></el-divider>

                                <!-- Details Grid -->
                                <div class="drawer-details-grid">
                                    <div class="detail-item">
                                        <span class="detail-label"><i class="fas fa-envelope"></i> Email</span>
                                        <span class="detail-value">{{ subscriberDrawer.data.email }}</span>
                                    </div>

                                    <div class="detail-item">
                                        <span class="detail-label"><i class="fas fa-user"></i> First Name</span>
                                        <span class="detail-value">{{ subscriberDrawer.data.first_name || 'N/A' }}</span>
                                    </div>

                                    <div class="detail-item">
                                        <span class="detail-label"><i class="fas fa-user"></i> Last Name</span>
                                        <span class="detail-value">{{ subscriberDrawer.data.last_name || 'N/A' }}</span>
                                    </div>

                                    <div class="detail-item">
                                        <span class="detail-label"><i class="fas fa-phone"></i> Phone</span>
                                        <span class="detail-value">{{ subscriberDrawer.data.phone || 'N/A' }}</span>
                                    </div>

                                    <div class="detail-item">
                                        <span class="detail-label"><i class="fas fa-map-marker-alt"></i> Country</span>
                                        <span class="detail-value">{{ subscriberDrawer.data.country || 'N/A' }}</span>
                                    </div>

                                    <div class="detail-item">
                                        <span class="detail-label"><i class="fas fa-globe"></i> City</span>
                                        <span class="detail-value">{{ subscriberDrawer.data.city || 'N/A' }}</span>
                                    </div>

                                    <div class="detail-item">
                                        <span class="detail-label"><i class="fas fa-briefcase"></i> Company</span>
                                        <span class="detail-value">{{ subscriberDrawer.data.company || 'N/A' }}</span>
                                    </div>

                                    <div class="detail-item">
                                        <span class="detail-label"><i class="fas fa-calendar"></i> Joined Date</span>
                                        <span class="detail-value">{{ formatDate(subscriberDrawer.data.created_at) }}</span>
                                    </div>

                                    <div class="detail-item full-width">
                                        <span class="detail-label"><i class="fas fa-list"></i> Lists</span>
                                        <div class="lists-tags">
                                            <el-tag v-for="list in subscriberDrawer.data.lists" :key="list.id" type="info" style="margin-right: 5px; margin-bottom: 5px;">
                                                {{ list.name }}
                                            </el-tag>
                                            <span v-if="!subscriberDrawer.data.lists || subscriberDrawer.data.lists.length === 0" class="text-muted">No lists</span>
                                        </div>
                                    </div>

                                    <div class="detail-item full-width">
                                        <span class="detail-label"><i class="fas fa-tags"></i> Tags</span>
                                        <div class="tags-container">
                                            <el-tag v-for="tag in subscriberDrawer.data.tags" :key="tag.id" style="margin-right: 5px; margin-bottom: 5px;">
                                                {{ tag.name }}
                                            </el-tag>
                                            <span v-if="!subscriberDrawer.data.tags || subscriberDrawer.data.tags.length === 0" class="text-muted">No tags</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Actions -->
                                <el-divider></el-divider>
                                <div class="drawer-actions">
                                    <el-button @click="subscriberDrawer.visible = false">
                                        <i class="fas fa-times"></i> Close
                                    </el-button>
                                    <el-button style="display:none !important;" type="primary" @click="editSubscriber(subscriberDrawer.data.id)">
                                        <i class="fas fa-edit"></i> Edit Subscriber
                                    </el-button>
                                </div>
                            </div>

                            <div v-else class="drawer-error">
                                <i class="fas fa-exclamation-triangle"></i>
                                <p>Failed to load subscriber details</p>
                            </div>
                        </el-drawer>

                        <!-- Campaign Drawer -->
                        <el-drawer
                            v-model="campaignDrawer.visible"
                            :title="'Campaign Details'"
                            direction="rtl"
                            size="45%"
                        >
                            <div v-if="campaignDrawer.loading" class="drawer-loading">
                                <i class="fas fa-spinner fa-spin"></i>
                                <p>Loading campaign details...</p>
                            </div>

                            <div v-else-if="campaignDrawer.data" class="campaign-details-drawer">
                                <!-- Campaign Header -->
                                <div class="campaign-header">
                                    <div class="campaign-icon" :style="{ backgroundColor: getCampaignColor(campaignDrawer.data.campaign_type) }">
                                        <i :class="getCampaignIcon(campaignDrawer.data.campaign_type)"></i>
                                    </div>
                                    <div class="campaign-info">
                                        <h3>{{ campaignDrawer.data.name }}</h3>
                                        <p>{{ campaignDrawer.data.campaign_type ? campaignDrawer.data.campaign_type.replace('_', ' ').toUpperCase() : 'N/A' }}</p>
                                    </div>
                                </div>

                                <!-- Campaign Status -->
                                <div class="campaign-status">
                                    <el-tag :type="getCampaignStatusType(campaignDrawer.data.status)" effect="light">
                                        {{ campaignDrawer.data.status ? campaignDrawer.data.status.toUpperCase() : 'N/A' }}
                                    </el-tag>
                                </div>

                                <!-- Divider -->
                                <el-divider></el-divider>

                                <!-- Details Grid -->
                                <div class="drawer-details-grid">
                                    <div class="detail-item">
                                        <span class="detail-label"><i class="fas fa-heading"></i> Campaign Name</span>
                                        <span class="detail-value">{{ campaignDrawer.data.name }}</span>
                                    </div>

                                    <div class="detail-item">
                                        <span class="detail-label"><i class="fas fa-list"></i> Type</span>
                                        <span class="detail-value">{{ campaignDrawer.data.campaign_type ? campaignDrawer.data.campaign_type.replace('_', ' ') : 'N/A' }}</span>
                                    </div>

                                    <div class="detail-item">
                                        <span class="detail-label"><i class="fas fa-check-circle"></i> Status</span>
                                        <span class="detail-value">{{ campaignDrawer.data.status || 'N/A' }}</span>
                                    </div>

                                    <div class="detail-item">
                                        <span class="detail-label"><i class="fas fa-users"></i> Recipients</span>
                                        <span class="detail-value">{{ campaignDrawer.data.recipient_count || 0 }}</span>
                                    </div>

                                    <div class="detail-item">
                                        <span class="detail-label"><i class="fas fa-calendar"></i> Scheduled At</span>
                                        <span class="detail-value">{{ campaignDrawer.data.scheduled_at ? formatDate(campaignDrawer.data.scheduled_at) : 'Not scheduled' }}</span>
                                    </div>

                                    <div class="detail-item">
                                        <span class="detail-label"><i class="fas fa-calendar-check"></i> Created At</span>
                                        <span class="detail-value">{{ formatDate(campaignDrawer.data.created_at) }}</span>
                                    </div>

                                    <div class="detail-item full-width">
                                        <span class="detail-label"><i class="fas fa-heading"></i> Subject</span>
                                        <span class="detail-value">{{ campaignDrawer.data.subject || 'N/A' }}</span>
                                    </div>

                                    <div class="detail-item full-width">
                                        <span class="detail-label"><i class="fas fa-link"></i> UTM Parameters</span>
                                        <div class="utm-params">
                                            <div v-if="campaignDrawer.data.utm_campaign || campaignDrawer.data.utm_term || campaignDrawer.data.utm_content" class="utm-grid">
                                                <div v-if="campaignDrawer.data.utm_campaign" class="utm-item">
                                                    <span class="utm-key">Campaign:</span>
                                                    <span class="utm-value">{{ campaignDrawer.data.utm_campaign }}</span>
                                                </div>
                                                <div v-if="campaignDrawer.data.utm_term" class="utm-item">
                                                    <span class="utm-key">Term:</span>
                                                    <span class="utm-value">{{ campaignDrawer.data.utm_term }}</span>
                                                </div>
                                                <div v-if="campaignDrawer.data.utm_content" class="utm-item">
                                                    <span class="utm-key">Content:</span>
                                                    <span class="utm-value">{{ campaignDrawer.data.utm_content }}</span>
                                                </div>
                                            </div>
                                            <span v-else class="text-muted">No UTM parameters</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Campaign Stats -->
                                <el-divider></el-divider>
                                <div class="campaign-stats">
                                    <h4><i class="fas fa-chart-bar"></i> Campaign Statistics</h4>
                                    <div class="stats-grid">
                                        <div class="stat-card">
                                            <span class="stat-label">Total Sent</span>
                                            <span class="stat-value">{{ campaignDrawer.data.sent_count || 0 }}</span>
                                        </div>
                                        <div class="stat-card">
                                            <span class="stat-label">Opens</span>
                                            <span class="stat-value">{{ campaignDrawer.data.open_count || 0 }}</span>
                                        </div>
                                        <div class="stat-card">
                                            <span class="stat-label">Clicks</span>
                                            <span class="stat-value">{{ campaignDrawer.data.click_count || 0 }}</span>
                                        </div>
                                        <div class="stat-card">
                                            <span class="stat-label">Failed</span>
                                            <span class="stat-value" style="color: #ef4444;">{{ campaignDrawer.data.failed_count || 0 }}</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Actions -->
                                <el-divider></el-divider>
                                <div class="drawer-actions">
                                    <el-button @click="campaignDrawer.visible = false">
                                        <i class="fas fa-times"></i> Close
                                    </el-button>
                                    <!-- <el-button type="primary" @click="viewCampaignAnalytics(campaignDrawer.data.id)">
                                        <i class="fas fa-chart-pie"></i> View Analytics
                                    </el-button> -->
                                </div>
                            </div>

                            <div v-else class="drawer-error">
                                <i class="fas fa-exclamation-triangle"></i>
                                <p>Failed to load campaign details</p>
                            </div>
                        </el-drawer>
                    </div>
                </div>
            `,

            setup() {
                const loading = ref(true);
                const loadingMessage = ref('Loading emails...');
                const bulkDeleteLoading = ref(false);
                const bulkResendLoading = ref(false);
                const searchQuery = ref('');
                const filterStatus = ref('');
                const filterCampaignStatus = ref('');
                const filterDateRange = ref(null);
                const selectedEmails = ref([]);
                const resendingId = ref(null);
                const deletingId = ref(null);
                const emails = ref([]);
                const campaigns = ref([]);


                const holdingId = ref(null);
                const resumingId = ref(null);
                const bulkHoldLoading = ref(false);
                const bulkResumeLoading = ref(false);

                //    NEW: Add stats data
                const statsCards = ref([
                    { title: 'Total Emails', value: '0', icon: 'fas fa-envelope', color: '#0ea5e9', bgColor: '#e0f2fe', description: 'All emails' },
                    { title: 'Email Status', value: '0 / 0 / 0', icon: 'fas fa-tasks', color: '#10b981', bgColor: '#ecfdf5', description: 'Sent / Processing / Pending' },
                    { title: 'Error Status', value: '0 / 0', icon: 'fas fa-exclamation-circle', color: '#ef4444', bgColor: '#fee2e2', description: 'Failed / Bounced' },
                    { title: 'Campaigns', value: '0', icon: 'fas fa-bullhorn', color: '#f59e0b', bgColor: '#fefce8', description: 'Distinct campaigns' }
                ]);

                const emailViewDialog = reactive({
                    visible: false,
                    email: null,
                    loading: false,
                    subscriberName: null
                });

                // Subscriber Drawer State
                const subscriberDrawer = reactive({
                    visible: false,
                    loading: false,
                    data: null
                });

                // Campaign Drawer State
                const campaignDrawer = reactive({
                    visible: false,
                    loading: false,
                    data: null
                });

                const pagination = reactive({
                    currentPage: 1,
                    pageSize: 20,
                    total: 0
                });

                const uniqueCampaigns = computed(() => {
                    return [...campaigns.value].sort((a, b) => a.name.localeCompare(b.name));
                });

                const filteredEmails = computed(() => emails.value);
                const paginatedEmails = computed(() => emails.value);

                const formatDateForApi = (value) => {
                    if (!value) return '';
                    const date = value instanceof Date ? value : new Date(value);
                    return isNaN(date.getTime()) ? '' : date.toISOString().slice(0, 10);
                };

                const fetchAllEmails = async () => {
                    loading.value = true;
                    loadingMessage.value = 'Loading emails...';

                    try {
                        const body = new URLSearchParams({
                            action: 'ccspmailer_admin_action',
                            admin_action: 'get_all_emails_vue',
                            nonce: ccspmailer_admin.nonce,
                            page: String(pagination.currentPage),
                            per_page: String(pagination.pageSize),
                            search: searchQuery.value || '',
                            status: filterStatus.value || '',
                            campaign_id: filterCampaignStatus.value || '',
                            date_from: formatDateForApi(filterDateRange.value?.[0] ?? ''),
                            date_to: formatDateForApi(filterDateRange.value?.[1] ?? '')
                        });

                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body
                        });

                        const data = await response.json();

                        if (data.success) {
                            emails.value = Array.isArray(data.data.emails) ? data.data.emails : [];
                            campaigns.value = Array.isArray(data.data.campaigns) ? data.data.campaigns : [];

                            pagination.total = Number(data.data.pagination?.total || emails.value.length || 0);
                            pagination.currentPage = Number(data.data.pagination?.current_page || pagination.currentPage || 1);
                            pagination.pageSize = Number(data.data.pagination?.per_page || pagination.pageSize || 20);

                            if (data.data.stats) {
                                applyStatsFromPayload(data.data.stats);
                            } else {
                                calculateStats();
                            }
                        } else {
                            console.error('❌ API Error:', data.data);
                            if (typeof ElNotification !== 'undefined') {
                                ElNotification({
                                    title: 'Failed to load emails',
                                    message: data.data || 'Unknown error',
                                    type: 'error',
                                    duration: 3000,
                                    position: 'bottom-right'
                                });
                            }
                        }
                    } catch (error) {
                        console.error('❌ Fetch Error:', error);
                        if (typeof ElNotification !== 'undefined') {
                            ElNotification({
                                title: 'Failed to load emails',
                                message: 'Failed to load emails: ' + error.message,
                                type: 'error',
                                duration: 3000,
                                position: 'bottom-right'
                            });
                        }
                    } finally {
                        loading.value = false;
                    }
                };

                // Fetch subscriber details
                const fetchSubscriberDetails = async (subscriberId) => {
                    subscriberDrawer.loading = true;
                    try {
                        console.log('👤 Fetching subscriber details...');
                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: 'ccspmailer_admin_action',
                                admin_action: 'get_subscriber_details_vue',
                                subscriber_id: subscriberId,
                                nonce: ccspmailer_admin.nonce
                            })
                        });

                        const data = await response.json();
                        console.log('👤 Subscriber data:', data);

                        if (data.success && data.data) {
                            subscriberDrawer.data = data.data;
                        } else {
                            console.error('❌ Failed to load subscriber:', data.data);
                            subscriberDrawer.data = null;
                            if (typeof ElNotification !== 'undefined') {
                                ElNotification({ title: 'Failed to load subscriber details', message: data.data || 'Unknown error',
                                    type: 'error',
                                    duration: 3000,
                                    position: 'bottom-right' 

                                });
                            }
                        }
                    } catch (error) {
                        console.error('❌ Error:', error);
                        subscriberDrawer.data = null;
                        if (typeof ElNotification !== 'undefined') {
                            ElNotification({ title: 'Failed to load subscriber details', message: 'Failed to load subscriber details: ' + error.message,
                                type: 'error',
                                duration: 3000,
                                position: 'bottom-right' 

                            });
                        }
                    } finally {
                        subscriberDrawer.loading = false;
                    }
                };

                // Fetch campaign details
                const fetchCampaignDetails = async (campaignId) => {
                    campaignDrawer.loading = true;
                    try {
                        console.log('📊 Fetching campaign details...');
                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: 'ccspmailer_admin_action',
                                admin_action: 'get_campaign_details_vue',
                                campaign_id: campaignId,
                                nonce: ccspmailer_admin.nonce
                            })
                        });

                        const data = await response.json();
                        console.log('📊 Campaign data:', data);

                        if (data.success && data.data) {
                            campaignDrawer.data = data.data;
                        } else {
                            console.error('❌ Failed to load campaign:', data.data);
                            campaignDrawer.data = null;
                            if (typeof ElNotification !== 'undefined') {
                                ElNotification({ title: 'Failed to load campaign details', message: data.data || 'Unknown error',
                                    type: 'error',
                                    duration: 3000,
                                    position: 'bottom-right' 

                                });
                            }
                        }
                    } catch (error) {
                        console.error('❌ Error:', error);
                        campaignDrawer.data = null;
                        if (typeof ElNotification !== 'undefined') {
                            ElNotification({ title: 'Failed to load campaign details', message: 'Failed to load campaign details: ' + error.message,
                                type: 'error',
                                duration: 3000,
                                position: 'bottom-right' 

                            });
                        }
                    } finally {
                        campaignDrawer.loading = false;
                    }
                };

                const handleSearch = () => {
                    pagination.currentPage = 1;
                    fetchAllEmails();
                };

                const handleFilterChange = () => {
                    pagination.currentPage = 1;
                    fetchAllEmails();
                };

                const handlePageChange = (page) => {
                    pagination.currentPage = page;
                    fetchAllEmails();
                };

                const handlePageSizeChange = (size) => {
                    pagination.pageSize = size;
                    pagination.currentPage = 1;
                    fetchAllEmails();
                };

                const handleRefresh = () => {
                    fetchAllEmails();
                };

                const handleSelectionChange = (selection) => {
                    selectedEmails.value = selection;
                };

                const handleViewEmail = async (email) => {
                    emailViewDialog.loading = true;
                    emailViewDialog.email = null;
                    emailViewDialog.subscriberName = null;
                    emailViewDialog.visible = true;

                    try {
                        // Fetch full email details from backend
                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: 'ccspmailer_admin_action',
                                admin_action: 'get_email_details_vue',
                                email_id: email.id,
                                nonce: ccspmailer_admin.nonce
                            })
                        });

                        const data = await response.json();
                        console.log('📧 Email details response:', data);

                        if (data.success && data.data) {
                            // Format the email data
                            emailViewDialog.email = {
                                id: data.data.id,
                                campaign_id: data.data.campaign_id,
                                subscriber_id: data.data.subscriber_id,
                                email_to: data.data.email_to,
                                email_subject: data.data.email_subject,
                                email_preheader: data.data.email_preheader,
                                email_body: data.data.email_body,
                                from_name: data.data.from_name,
                                from_email: data.data.from_email,
                                email_reply_to_name: data.data.email_reply_to_name,
                                email_reply_to: data.data.email_reply_to,
                                status: data.data.status,
                                scheduled_at: data.data.scheduled_at,
                                sent_at: data.data.sent_at,
                                delivered_at: data.data.delivered_at,
                                created_at: data.data.created_at,
                                attempts: data.data.attempts,
                                error_message: data.data.error_message
                            };
                            emailViewDialog.subscriberName = data.data.subscriber_name || null;
                        } else {
                            console.error('❌ Failed to load email details:', data.data);
                            if (typeof ElNotification !== 'undefined') {
                                ElNotification({ title: 'Failed to load email details', message: data.data || 'Unknown error',
                                    type: 'error',
                                    duration: 3000,
                                    position: 'bottom-right'
                                 });
                            }
                            emailViewDialog.email = null;
                        }
                    } catch (error) {
                        console.error('❌ Error fetching email details:', error);
                        if (typeof ElNotification !== 'undefined') {
                            ElNotification({ title: 'Error loading email details', message: 'Error loading email details: ' + error.message,
                                type: 'error',
                                duration: 3000,
                                position: 'bottom-right'
                             });
                        }
                        emailViewDialog.email = null;
                    } finally {
                        emailViewDialog.loading = false;
                    }
                };

                // Open subscriber drawer
                const handleOpenSubscriberDrawer = (email) => {
                    if (email.subscriber_id) {
                        subscriberDrawer.visible = true;
                        fetchSubscriberDetails(email.subscriber_id);
                    }
                };

                // Open campaign drawer
                const handleOpenCampaignDrawer = (email) => {
                    if (email.campaign_id) {
                        campaignDrawer.visible = true;
                        fetchCampaignDetails(email.campaign_id);
                    }
                };

                // Edit subscriber (redirect)
                const editSubscriber = (subscriberId) => {
                    window.location.href = `${window.location.origin}/wp-admin/admin.php?page=ccsp-mailer-subscribers&action=edit&subscriber_id=${subscriberId}`;
                };

                // View campaign analytics (redirect)
                const viewCampaignAnalytics = (campaignId) => {
                    window.location.href = `${window.location.origin}/wp-admin/admin.php?page=ccsp-mailer-analytics&campaign_id=${campaignId}`;
                };

                const handleResendEmail = async (email) => {
                    try {
                        await ElMessageBox.confirm(
                            `Resend email to ${email.email}?`,
                            'Resend Email',
                            { confirmButtonText: 'Resend', cancelButtonText: 'Cancel', type: 'warning' }
                        );

                        resendingId.value = email.id;
                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: 'ccspmailer_admin_action',
                                admin_action: 'resend_email_queue',
                                email_id: email.id,
                                nonce: ccspmailer_admin.nonce
                            })
                        });

                        const data = await response.json();
                        if (data.success) {
                            if (typeof ElNotification !== 'undefined') {
                                ElNotification({ title: 'Email queued for resending', message: 'Email queued for resending!', type: 'success', duration: 5000, position: 'bottom-right' });
                            }
                            await fetchAllEmails();
                        } else {
                            if (typeof ElNotification !== 'undefined') {
                                ElNotification({ title: 'Failed to resend email', message: data.data || 'Unknown error', type: 'error', duration: 3000, position: 'bottom-right' });
                            }
                        }
                    } catch (error) {
                        if (error !== 'cancel') {
                            console.error('Error:', error);
                            if (typeof ElNotification !== 'undefined') {
                                ElNotification({ title: 'Failed to resend email', message: 'Failed to resend email', type: 'error', duration: 3000, position: 'bottom-right' });
                            }
                        }
                    } finally {
                        resendingId.value = null;
                    }
                };

                const handleDeleteEmail = async (emailId) => {
                    try {
                        await ElMessageBox.confirm(
                            'Are you sure you want to delete this email? This action cannot be undone.',
                            'Delete Email',
                            { confirmButtonText: 'Delete', cancelButtonText: 'Cancel', type: 'warning' }
                        );

                        deletingId.value = emailId;
                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: 'ccspmailer_admin_action',
                                admin_action: 'delete_email_queue',
                                email_id: emailId,
                                nonce: ccspmailer_admin.nonce
                            })
                        });

                        const data = await response.json();
                        if (data.success) {
                            if (typeof ElNotification !== 'undefined') {
                                ElNotification({ title: 'Email deleted successfully', message: 'Email deleted successfully!', type: 'success', duration: 5000, position: 'bottom-right' });
                            }
                            await fetchAllEmails();
                        } else {
                            if (typeof ElNotification !== 'undefined') {
                                ElNotification({ title: 'Failed to delete email', message: data.data || 'Unknown error', type: 'error', duration: 3000, position: 'bottom-right' });
                            }
                        }
                    } catch (error) {
                        if (error !== 'cancel') {
                            console.error('Error:', error);
                            if (typeof ElNotification !== 'undefined') {
                                ElNotification({ title: 'Failed to delete email', message: 'Failed to delete email', type: 'error', duration: 3000, position: 'bottom-right' }  );
                            }
                        }
                    } finally {
                        deletingId.value = null;
                    }
                };

                const handleBulkResend = async () => {
                    try {
                        await ElMessageBox.confirm(
                            `Resend ${selectedEmails.value.length} email(s)?`,
                            'Bulk Resend Emails',
                            { confirmButtonText: 'Resend', cancelButtonText: 'Cancel', type: 'warning' }
                        );

                        bulkResendLoading.value = true;
                        const emailIds = selectedEmails.value.map(e => e.id).join(',');

                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: 'ccspmailer_admin_action',
                                admin_action: 'bulk_resend_emails',
                                email_ids: emailIds,
                                nonce: ccspmailer_admin.nonce
                            })
                        });

                        const data = await response.json();
                        if (data.success) {
                            if (typeof ElNotification !== 'undefined') {
                                ElNotification({ title: 'Emails queued for resending', message: `${selectedEmails.value.length} email(s) queued for resending!`, type: 'success', duration: 5000, position: 'bottom-right' });
                            }
                            selectedEmails.value = [];
                            await fetchAllEmails();
                        } else {
                            if (typeof ElNotification !== 'undefined') {
                                ElNotification({ title: 'Failed to resend emails', message: data.data || 'Unknown error', type: 'error', duration: 3000, position: 'bottom-right' });
                            }
                        }
                    } catch (error) {
                        if (error !== 'cancel') {
                            console.error('Error:', error);
                            if (typeof ElNotification !== 'undefined') {
                                ElNotification({ title: 'Failed to resend emails', message: 'Failed to resend emails', type: 'error', duration: 3000, position: 'bottom-right' });
                            }
                        }
                    } finally {
                        bulkResendLoading.value = false;
                    }
                };

                const handleBulkDelete = async () => {
                    try {
                        await ElMessageBox.confirm(
                            `Delete ${selectedEmails.value.length} email(s)? This action cannot be undone.`,
                            'Delete Emails',
                            { confirmButtonText: 'Delete', cancelButtonText: 'Cancel', type: 'warning' }
                        );

                        bulkDeleteLoading.value = true;
                        const emailIds = selectedEmails.value.map(e => e.id).join(',');

                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: 'ccspmailer_admin_action',
                                admin_action: 'bulk_delete_emails',
                                email_ids: emailIds,
                                nonce: ccspmailer_admin.nonce
                            })
                        });

                        const data = await response.json();
                        if (data.success) {
                            if (typeof ElNotification !== 'undefined') {
                                ElNotification({ title: 'Emails deleted successfully', message: `${selectedEmails.value.length} email(s) deleted successfully!`, type: 'success', duration: 5000, position: 'bottom-right' });
                            }
                            selectedEmails.value = [];
                            await fetchAllEmails();
                        } else {
                            if (typeof ElNotification !== 'undefined') {
                                ElNotification({ title: 'Failed to delete emails', message: data.data || 'Unknown error', type: 'error', duration: 3000, position: 'bottom-right' });
                            }
                        }
                    } catch (error) {
                        if (error !== 'cancel') {
                            console.error('Error:', error);
                            if (typeof ElNotification !== 'undefined') {
                                ElNotification({ title: 'Failed to delete emails', message: 'Failed to delete emails', type: 'error', duration: 3000, position: 'bottom-right' });
                            }
                        }
                    } finally {
                        bulkDeleteLoading.value = false;
                    }
                };

                const handleBulkExport = () => {
                    const emailIds = selectedEmails.value.map(e => e.id).join(',');
                    window.location.href = `${window.ajaxurl}?action=ccspmailer_admin_action&admin_action=export_emails_vue&email_ids=${emailIds}&nonce=${ccspmailer_admin.nonce}`;
                    if (typeof ElNotification !== 'undefined') {
                        ElNotification({ title: 'Download starting', message: 'Download starting...', type: 'success', duration: 3000, position: 'bottom-right' });
                    }
                };

                const handleExportEmails = () => {
                    const emailIds = filteredEmails.value.map(e => e.id).join(',');
                    window.location.href = `${window.ajaxurl}?action=ccspmailer_admin_action&admin_action=export_emails_vue&email_ids=${emailIds}&nonce=${ccspmailer_admin.nonce}`;
                    if (typeof ElNotification !== 'undefined') {
                        ElNotification({ title: 'Download starting', message: 'Download starting...', type: 'success', duration: 3000, position: 'bottom-right' });
                    }
                };

                const getStatusType = (status) => {
                    const map = {
                        'pending': 'warning',
                        'processing': 'info',
                        'sent': 'success',
                        'failed': 'danger',
                        'bounced': 'danger',
                        'resuming': 'info',
                        'onhold': 'warning'  //    NEW: Added onhold status
                    };
                    return map[status] || 'info';
                };

                const getStatusIcon = (status) => {
                    const map = {
                        'pending': 'fas fa-hourglass-half',
                        'processing': 'fas fa-cog',
                        'sent': 'fas fa-check',
                        'failed': 'fas fa-times',
                        'bounced': 'fas fa-undo',
                        'onhold': 'fas fa-pause' , //    NEW: Added onhold status
                        'resuming': 'fas fa-play'
                    };
                    return map[status] || 'fas fa-question';
                };

                const getCampaignStatusType = (status) => {
                    const map = {
                        'draft': 'info',
                        'scheduled': 'warning',
                        'sent': 'success',
                        'paused': 'warning',
                        'failed': 'danger',
                        'onhold': 'warning',  //    NEW: Added onhold status
                        'resuming': 'info'
                    };
                    return map[status] || 'info';
                };

                const getCampaignIcon = (type) => {
                    const map = {
                        'normal_campaign': 'fas fa-envelope',
                        'sequence_campaign': 'fas fa-arrows-alt-h',
                        'recurring_campaign': 'fas fa-redo'
                    };
                    return map[type] || 'fas fa-envelope';
                };

                const getCampaignColor = (type) => {
                    const map = {
                        'normal_campaign': '#0ea5e9',
                        'sequence_campaign': '#10b981',
                        'recurring_campaign': '#f59e0b'
                    };
                    return map[type] || '#64748b';
                };

                const formatStatus = (status) => {
                    const map = {
                        'pending': 'Pending',
                        'processing': 'Processing',
                        'sent': 'Sent',
                        'failed': 'Failed',
                        'bounced': 'Bounced',
                        'onhold': 'On Hold',   //    NEW: Added onhold status
                        'resuming': 'Resuming'
                    };
                    return map[status] || status;
                };

                const formatDate = (dateString) => {
                    if (!dateString) return 'N/A';
                    const date = new Date(dateString);
                    return date.toLocaleDateString('en-US', { 
                        year: 'numeric', 
                        month: 'short', 
                        day: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit'
                    });
                };

                const getTimeAgo = (dateString) => {
                    if (!dateString) return '';
                    const date = new Date(dateString);
                    const seconds = Math.floor((new Date() - date) / 1000);
                    if (seconds < 60) return 'Just now';
                    const minutes = Math.floor(seconds / 60);
                    if (minutes < 60) return `${minutes}m ago`;
                    const hours = Math.floor(minutes / 60);
                    if (hours < 24) return `${hours}h ago`;
                    const days = Math.floor(hours / 24);
                    return `${days}d ago`;
                };

                const truncateText = (text, length) => {
                    if (!text) return '';
                    return text.length > length ? text.substring(0, length) + '...' : text;
                };

                onMounted(() => {
                    console.log('   Vue component mounted');
                    fetchAllEmails();
                });

                const applyStatsFromPayload = (statsData = {}) => {
                    const safe = statsData || {};

                    statsCards.value[0].value = String(safe.total_emails ?? 0);
                    statsCards.value[1].value = `${safe.sent_count ?? 0} / ${safe.processing_count ?? 0} / ${safe.pending_count ?? 0}`;
                    statsCards.value[2].value = `${safe.failed_count ?? 0} / ${safe.bounced_count ?? 0}`;
                    statsCards.value[3].value = String(safe.campaign_count ?? 0);
                };

                const calculateStats = () => {
                    if (!emails.value.length) {
                        applyStatsFromPayload({
                            total_emails: 0,
                            sent_count: 0,
                            processing_count: 0,
                            pending_count: 0,
                            failed_count: 0,
                            bounced_count: 0,
                            campaign_count: 0
                        });
                        return;
                    }

                    const sentCount = emails.value.filter(e => e.status === 'sent').length;
                    const processingCount = emails.value.filter(e => e.status === 'processing').length;
                    const pendingCount = emails.value.filter(e => e.status === 'pending').length;
                    const failedCount = emails.value.filter(e => e.status === 'failed').length;
                    const bouncedCount = emails.value.filter(e => e.status === 'bounced').length;

                    const campaignIds = new Set();
                    emails.value.forEach(email => {
                        if (email.campaign_id) {
                            campaignIds.add(email.campaign_id);
                        }
                    });

                    applyStatsFromPayload({
                        total_emails: emails.value.length,
                        sent_count: sentCount,
                        processing_count: processingCount,
                        pending_count: pendingCount,
                        failed_count: failedCount,
                        bounced_count: bouncedCount,
                        campaign_count: campaignIds.size
                    });
                };



                // ✅ NEW: Toggle Hold/Resume for single email
                const handleToggleHoldEmail = async (email) => {
                    const action = email.status === 'onhold' ? 'resume' : 'hold';
                    const actionLabel = action === 'resume' ? 'Resume' : 'Hold';
                    
                    try {
                        await ElMessageBox.confirm(
                            `${actionLabel} email to ${email.email_to}?`,
                            `${actionLabel} Email`,
                            { confirmButtonText: actionLabel, cancelButtonText: 'Cancel', type: 'warning' }
                        );

                        if (action === 'resume') {
                            resumingId.value = email.id;
                        } else {
                            holdingId.value = email.id;
                        }

                        const adminAction = action === 'resume' ? 'resume_email_queue' : 'hold_email_queue';
                        
                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: 'ccspmailer_admin_action',
                                admin_action: adminAction,
                                email_id: email.id,
                                nonce: ccspmailer_admin.nonce
                            })
                        });

                        const data = await response.json();
                        if (data.success) {
                            const message = action === 'resume' 
                                ? 'Email resumed for sending!'
                                : 'Email placed on hold!';
                            if (typeof ElNotification !== 'undefined') {
                                ElNotification({ title: action === 'resume' ? 'Email Resumed' : 'Email Held', message, type: action === 'resume' ? 'success' : 'warning', duration: 5000, position: 'bottom-right' });
                            }
                            await fetchAllEmails();
                        } else {
                            if (typeof ElNotification !== 'undefined') {
                                ElNotification({ title: `Failed to ${action} email`, message: data.data || 'Unknown error', type: 'error', duration: 3000, position: 'bottom-right' });
                            }
                        }
                    } catch (error) {
                        if (error !== 'cancel') {
                            console.error('Error:', error);
                            if (typeof ElNotification !== 'undefined') {
                                ElNotification({ title: `Failed to ${action} email`, message: `Failed to ${action} email`, type: 'error', duration: 3000, position: 'bottom-right' });
                            }
                        }
                    } finally {
                        holdingId.value = null;
                        resumingId.value = null;
                    }
                };

                // ✅ NEW: Bulk hold emails
                const handleBulkHold = async () => {
                    try {
                        await ElMessageBox.confirm(
                            `Hold ${selectedEmails.value.length} email(s)?`,
                            'Bulk Hold Emails',
                            { confirmButtonText: 'Hold', cancelButtonText: 'Cancel', type: 'warning' }
                        );

                        bulkHoldLoading.value = true;
                        const emailIds = selectedEmails.value.map(e => e.id).join(',');

                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: 'ccspmailer_admin_action',
                                admin_action: 'bulk_hold_emails',
                                email_ids: emailIds,
                                nonce: ccspmailer_admin.nonce
                            })
                        });

                        const data = await response.json();
                        if (data.success) {
                            if (typeof ElNotification !== 'undefined') {
                                ElNotification({ title: 'Emails Held', message: `${selectedEmails.value.length} email(s) placed on hold!`, type: 'warning', duration: 5000, position: 'bottom-right' });
                            }
                            selectedEmails.value = [];
                            await fetchAllEmails();
                        } else {
                            if (typeof ElNotification !== 'undefined') {
                                ElNotification({ title: 'Failed to Hold Emails', message: data.data || 'Failed to hold emails', type: 'error', duration: 3000, position: 'bottom-right' });
                            }
                        }
                    } catch (error) {
                        if (error !== 'cancel') {
                            console.error('Error:', error);
                            if (typeof ElNotification !== 'undefined') {
                                ElNotification({ title: 'Failed to Hold Emails', message: 'Failed to hold emails', type: 'error', duration: 3000, position: 'bottom-right' });
                            }
                        }
                    } finally {
                        bulkHoldLoading.value = false;
                    }
                };

                // ✅ NEW: Bulk resume emails
                const handleBulkResume = async () => {
                    try {
                        await ElMessageBox.confirm(
                            `Resume ${selectedEmails.value.length} email(s)?`,
                            'Bulk Resume Emails',
                            { confirmButtonText: 'Resume', cancelButtonText: 'Cancel', type: 'warning' }
                        );

                        bulkResumeLoading.value = true;
                        const emailIds = selectedEmails.value.map(e => e.id).join(',');

                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: 'ccspmailer_admin_action',
                                admin_action: 'bulk_resume_emails',
                                email_ids: emailIds,
                                nonce: ccspmailer_admin.nonce
                            })
                        });

                        const data = await response.json();
                        if (data.success) {
                            if (typeof ElNotification !== 'undefined') {
                                ElNotification({ title: 'Emails Resumed', message: `${selectedEmails.value.length} email(s) resumed!`, type: 'success', duration: 5000, position: 'bottom-right' });
                            }
                            selectedEmails.value = [];
                            await fetchAllEmails();
                        } else {
                            if (typeof ElNotification !== 'undefined') {
                                ElNotification({ title: 'Failed to Resume Emails', message: data.data || 'Failed to resume emails', type: 'error', duration: 3000, position: 'bottom-right' });
                            }
                        }
                    } catch (error) {
                        if (error !== 'cancel') {
                            console.error('Error:', error);
                            if (typeof ElNotification !== 'undefined') {
                                ElNotification({ title: 'Failed to Resume Emails', message: 'Failed to resume emails', type: 'error', duration: 3000, position: 'bottom-right' });
                            }
                        }
                    } finally {
                        bulkResumeLoading.value = false;
                    }
                };


                return {
                    loading,
                    loadingMessage,
                    bulkDeleteLoading,
                    bulkResendLoading,
                    searchQuery,
                    filterStatus,
                    filterCampaignStatus,
                    filterDateRange,
                    selectedEmails,
                    resendingId,
                    deletingId,
                    emails,
                    campaigns,
                    uniqueCampaigns,
                    filteredEmails,
                    paginatedEmails,
                    pagination,
                    emailViewDialog,
                    subscriberDrawer,
                    campaignDrawer,
                    handleSearch,
                    handleFilterChange,
                    handleRefresh,
                    handleSelectionChange,
                    handleViewEmail,
                    handleOpenSubscriberDrawer,
                    handleOpenCampaignDrawer,
                    handleResendEmail,
                    handleDeleteEmail,
                    handleBulkResend,
                    handleBulkDelete,
                    handleBulkExport,
                    handleExportEmails,
                    editSubscriber,
                    viewCampaignAnalytics,
                    getStatusType,
                    getStatusIcon,
                    getCampaignStatusType,
                    getCampaignIcon,
                    getCampaignColor,
                    formatStatus,
                    formatDate,
                    getTimeAgo,
                    truncateText,
                    statsCards,           //    NEW
                    calculateStats,       //    NEW
    
                    bulkHoldLoading,        
                    bulkResumeLoading,  
                    holdingId,             
                    resumingId,  
                    handleToggleHoldEmail,  
                    handleBulkHold,        
                    handleBulkResume, 
                    

                    handlePageChange,
                    handlePageSizeChange,
                    applyStatsFromPayload,

                };
            }
        };

//    old legacy way working 
   
        // const app = createApp({
        //     template: '<AllEmailsManager />',
        //     components: { AllEmailsManager }
        // });

        // app.use(ElementPlus, {
        //     zIndex: 99999
        // });

        // const container = document.getElementById('ccspmailer-emails-all-vue-container');
        // if (container) {
        //     console.log('   All emails container found, mounting Vue app...');
        //     app.mount(container);
        //     console.log('   Vue app mounted successfully!');
        // } else {
        //     console.error('❌ CRITICAL: All emails Vue container not found!');
        //     console.log('Available DOM:', document.body.innerHTML.substring(0, 500));
        // }
    //    old legacy way working 


    // new spa way 


    export default AllEmailsManager;

// Legacy page mounting
const legacyContainer =
    document.getElementById('ccspmailer-emails-all-vue-container');

if (legacyContainer) {
    const app = createApp({
        template: '<AllEmailsManager />',
        components: { AllEmailsManager },
    });

    app.use(ElementPlus, {
        zIndex: 99999,
    });

    app.mount(legacyContainer);
}


    // new spa way 