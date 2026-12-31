import { createApp, ref, reactive, computed, onMounted, onBeforeUnmount, watch, nextTick } from 'vue';
import ElementPlus, { ElNotification, ElLoading, ElSkeleton, ElMessage, ElMessageBox } from 'element-plus';

const EmailProviderWebhookLogs = {
    template: `
        <div class="cpep_webhook_logs_wrapper" v-loading="backgroundLoading" element-loading-text="Updating data..." element-loading-background="rgba(255, 255, 255, 0.7)">

            <!-- ═══════════════════════════════════════════════════════
                 HEADER
                 ═══════════════════════════════════════════════════════ -->
            <div class="cpep_header">
                <div class="cpep_header_left">
                    <h1 class="cpep_page_title">
                        <i class="fas fa-satellite-dish"></i>
                        Email Provider Webhook Logs
                    </h1>
                    <p class="cpep_page_subtitle">Monitor and manage incoming webhook events from your email providers</p>
                </div>
                <div class="cpep_header_right">
                    <el-tooltip content="Toggle auto-refresh every N seconds" placement="bottom">
                        <div class="cpep_autorefresh_toggle" :class="{ 'is-active': autoRefresh }">
                            <el-switch v-model="autoRefresh" @change="toggleAutoRefresh" size="small" />
                            <span class="cpep_autorefresh_label">Auto</span>
                            <el-input-number v-if="autoRefresh" v-model="autoRefreshInterval" :min="10" :max="300" :step="10" size="small" controls-position="right" style="width: 90px; margin-left: 6px;" />
                            <span v-if="autoRefresh" class="cpep_autorefresh_unit">s</span>
                        </div>
                    </el-tooltip>
                    <el-button @click="handleRefresh" :loading="loading || backgroundLoading" type="primary" plain>
                        <i class="fas fa-sync-alt"></i> Refresh
                    </el-button>
                    <el-button @click="handleCleanupProcessed" :loading="cleanupLoading" type="warning" plain>
                        <i class="fas fa-broom"></i> Cleanup Processed
                    </el-button>
                </div>
            </div>

            <!-- ═══════════════════════════════════════════════════════
                 STATS CARDS SKELETON
                 ═══════════════════════════════════════════════════════ -->
            <el-row :gutter="16" class="cpep_stats_row" v-if="initialLoading">
                <el-col :xs="24" :sm="12" :md="6" v-for="i in 4" :key="'sk-stat-'+i">
                    <el-card shadow="hover" class="cpep_stat_card">
                        <div class="cpep_stat_content">
                            <el-skeleton :rows="1" animated style="width: 52px; height: 52px;" />
                            <div class="cpep_stat_info" style="width: 70%;">
                                <el-skeleton :rows="2" animated />
                            </div>
                        </div>
                    </el-card>
                </el-col>
            </el-row>

            <!-- ═══════════════════════════════════════════════════════
                 STATS CARDS REAL (clickable for quick filter)
                 ═══════════════════════════════════════════════════════ -->
            <el-row :gutter="16" class="cpep_stats_row" v-else>
                <el-col :xs="24" :sm="12" :md="6" v-for="card in statsCards" :key="card.key">
                    <el-card shadow="hover" class="cpep_stat_card" :class="['cpep_stat_card--' + card.key, { 'cpep_stat_card--active': card.filterKey && filters.status === card.filterKey }]" @click="handleStatCardClick(card)">
                        <div class="cpep_stat_content">
                            <div class="cpep_stat_icon" :style="{ backgroundColor: card.bgColor, color: card.color }">
                                <i :class="card.icon"></i>
                            </div>
                            <div class="cpep_stat_info">
                                <div class="cpep_stat_label">{{ card.title }}</div>
                                <div class="cpep_stat_value">{{ card.value }}</div>
                                <div class="cpep_stat_description">{{ card.description }}</div>
                            </div>
                        </div>
                        <div v-if="card.filterKey" class="cpep_stat_card_hint">
                            <i class="fas fa-filter"></i> Click to filter
                        </div>
                    </el-card>
                </el-col>
            </el-row>

            <!-- ═══════════════════════════════════════════════════════
                 FILTER TOOLBAR
                 ═══════════════════════════════════════════════════════ -->
            <div class="cpep_toolbar">
                <div class="cpep_toolbar_left">
                    <el-select v-model="filters.provider" placeholder="Provider" clearable @change="handleFilterChange" style="width: 160px;">
                        <el-option label="All Providers" value=""></el-option>
                        <el-option v-for="p in providerOptions" :key="p" :label="p" :value="p">
                            <span style="display:flex;align-items:center;gap:8px;">
                                <i :class="getProviderIcon(p)" :style="{ color: getProviderColor(p) }"></i>
                                {{ p }}
                            </span>
                        </el-option>
                    </el-select>

                    <el-select v-model="filters.event_category" placeholder="Event Category" clearable @change="handleFilterChange" style="width: 170px; margin-left: 10px;">
                        <el-option label="All Categories" value=""></el-option>
                        <el-option v-for="cat in categoryOptions" :key="cat" :label="cat" :value="cat">
                            <span style="display:flex;align-items:center;gap:8px;">
                                <i :class="getCategoryIcon(cat)"></i> {{ cat }}
                            </span>
                        </el-option>
                    </el-select>

                    <el-select v-model="filters.status" placeholder="Status" clearable @change="handleFilterChange" style="width: 150px; margin-left: 10px;">
                        <el-option label="All Status" value=""></el-option>
                        <el-option label="Pending" value="pending" />
                        <el-option label="Reserved" value="reserved" />
                        <el-option label="Processing" value="processing" />
                        <el-option label="Processed" value="processed" />
                        <el-option label="Failed" value="failed" />
                        <el-option label="Ignored" value="ignored" />
                    </el-select>

                    <el-select v-model="filters.priority" placeholder="Priority" clearable @change="handleFilterChange" style="width: 140px; margin-left: 10px;">
                        <el-option label="All Priorities" value=""></el-option>
                        <el-option label="Critical (0)" :value="0"></el-option>
                        <el-option label="High (1-3)" value="1-3"></el-option>
                        <el-option label="Normal (4-7)" value="4-7"></el-option>
                        <el-option label="Low (8-10)" value="8-10"></el-option>
                    </el-select>

                    <el-select v-model="filters.is_processed" placeholder="Processed" clearable @change="handleFilterChange" style="width: 140px; margin-left: 10px;">
                        <el-option label="All" value=""></el-option>
                        <el-option label="Processed" :value="1"></el-option>
                        <el-option label="Not Processed" :value="0"></el-option>
                    </el-select>

                    <el-input v-model="filters.search" placeholder="Search event type, ID, hash, IP, provider_event_id..." clearable @input="handleSearchDebounced" style="width: 320px; margin-left: 10px;">
                        <template #prefix><i class="fas fa-search"></i></template>
                    </el-input>

                    <el-date-picker v-model="filters.dateRange" type="daterange" range-separator="—" start-placeholder="From" end-placeholder="To" @change="handleFilterChange" style="max-width: 340px; margin-left: 10px;"></el-date-picker>
                </div>

                <div class="cpep_toolbar_right">
                    <el-badge :value="activeFilterCount" :hidden="activeFilterCount === 0" type="info" class="cpep_filter_badge">
                        <el-button size="small" @click="handleResetFilters" :disabled="activeFilterCount === 0">
                            <i class="fas fa-eraser"></i> Reset
                        </el-button>
                    </el-badge>
                    <el-dropdown trigger="click" @command="toggleColumnVisibility" class="cpep_column_dropdown">
                        <el-button size="small">
                            <i class="fas fa-columns"></i> Columns <i class="fas fa-caret-down" style="margin-left:4px;"></i>
                        </el-button>
                        <template #dropdown>
                            <el-dropdown-menu>
                                <el-dropdown-item v-for="col in optionalColumns" :key="col.key" :command="col.key">
                                    <i :class="columnVisibility[col.key] ? 'fas fa-check-square' : 'far fa-square'" :style="{ color: columnVisibility[col.key] ? 'var(--cprtdb-info)' : 'var(--cprtdb-text-muted)' }"></i>
                                    <span style="margin-left: 8px;">{{ col.label }}</span>
                                </el-dropdown-item>
                            </el-dropdown-menu>
                        </template>
                    </el-dropdown>
                    <el-button @click="handleRetryFailed" :loading="retryAllLoading" :disabled="stats.failed === 0" type="danger" plain size="small">
                        <i class="fas fa-redo"></i> Retry All Failed
                    </el-button>
                    <el-button @click="handleExportLogs" :loading="exportingLoading" :disabled="pagination.total === 0" size="small">
                        <i class="fas fa-download"></i> Export
                    </el-button>
                </div>
            </div>

            <!-- ═══════════════════════════════════════════════════════
                 BULK ACTIONS BAR
                 ═══════════════════════════════════════════════════════ -->
            <div v-if="selectedLogs.length > 0" class="cpep_bulk_actions">
                <div class="cpep_bulk_info">
                    <i class="fas fa-check-circle"></i> {{ selectedLogs.length }} event(s) selected
                </div>
                <div class="cpep_bulk_buttons">
                    <el-button type="warning" size="small" @click="handleBulkRetry" :loading="bulkRetryLoading"><i class="fas fa-redo"></i> Retry Selected</el-button>
                    <el-button type="danger" size="small" @click="handleBulkDelete" :loading="bulkDeleteLoading"><i class="fas fa-trash-alt"></i> Delete Selected</el-button>
                    <el-button size="small" @click="selectedLogs = []"><i class="fas fa-times"></i> Clear</el-button>
                </div>
            </div>

            <!-- ═══════════════════════════════════════════════════════
                 TABLE SKELETON
                 ═══════════════════════════════════════════════════════ -->
            <el-card v-if="initialLoading" class="cpep_table_card" shadow="never">
                <el-skeleton :rows="12" animated />
            </el-card>

            <!-- ═══════════════════════════════════════════════════════
                 EMPTY STATE
                 ═══════════════════════════════════════════════════════ -->
            <div v-else-if="!initialLoading && logs.length === 0" class="cpep_empty_state">
                <i class="fas fa-satellite-dish"></i>
                <h3>No Webhook Events Found</h3>
                <p>No webhook events match your current filters or no data is available. Try adjusting your search criteria or refresh.</p>
                <el-button type="primary" @click="handleRefresh" style="margin-top: 16px;" class="cpep_empty_state_button"><i class="fas fa-sync-alt"></i> Refresh Data</el-button>
            </div>

            <!-- ═══════════════════════════════════════════════════════
                 TABLE REAL — SERVER-SIDE PAGINATED & SORTED
                 ═══════════════════════════════════════════════════════ -->
            <el-card v-else class="cpep_table_card" shadow="never">
                <el-table
                    :data="logs"
                    stripe
                    style="width: 100%"
                    max-height="620"
                    @selection-change="handleSelectionChange"
                    @row-dblclick="handleViewDetail"
                    @sort-change="handleSortChange"
                    highlight-current-row
                    :default-sort="{ prop: sorting.prop, order: sorting.order }"
                >
                    <el-table-column type="selection" width="40"></el-table-column>

                    <!-- ID -->
                    <el-table-column prop="id" width="80" align="center" sortable="custom" fixed="left">
                        <template #header>
                            <el-tooltip content="Internal event record ID (auto-increment primary key)" placement="top" :show-after="300">
                                <span class="cpep_th_label"><i class="fas fa-info-circle cpep_th_info"></i> ID</span>
                            </el-tooltip>
                        </template>
                        <template #default="{ row }">
                            <span class="cpep_id_cell" @click="handleViewDetail(row)">#{{ row.id }}</span>
                        </template>
                    </el-table-column>

                    <!-- Provider -->
                    <el-table-column prop="provider" width="145" align="center" sortable="custom">
                        <template #header>
                            <el-tooltip content="Email service provider that sent the webhook (sendgrid, mailgun, ses, postmark, etc)" placement="top" :show-after="300">
                                <span class="cpep_th_label"><i class="fas fa-info-circle cpep_th_info"></i> Provider</span>
                            </el-tooltip>
                        </template>
                        <template #default="{ row }">
                            <el-tag :color="getProviderColor(row.provider)" effect="dark" size="small" class="cpep_provider_badge" style="border: none;">
                                <i :class="getProviderIcon(row.provider)" style="margin-right: 4px;"></i> {{ row.provider }}
                            </el-tag>
                        </template>
                    </el-table-column>

                    <!-- Event Type -->
                    <el-table-column prop="event_type" min-width="190" show-overflow-tooltip sortable="custom">
                        <template #header>
                            <el-tooltip content="Raw provider event type (e.g., email.delivered, bounce, complaint, click)" placement="top" :show-after="300">
                                <span class="cpep_th_label"><i class="fas fa-info-circle cpep_th_info"></i> Event Type</span>
                            </el-tooltip>
                        </template>
                        <template #default="{ row }">
                            <div class="cpep_event_type_cell">
                                <i :class="getEventTypeIcon(row.event_type)" :style="{ color: getEventTypeColor(row.event_type) }"></i>
                                <span class="cpep_event_type_text">{{ row.event_type }}</span>
                            </div>
                        </template>
                    </el-table-column>

                    <!-- Event Category -->
                    <el-table-column prop="event_category" width="135" align="center" sortable="custom">
                        <template #header>
                            <el-tooltip content="Normalized category: email, bounce, complaint, open, click, subscriber, domain, template, etc" placement="top" :show-after="300">
                                <span class="cpep_th_label"><i class="fas fa-info-circle cpep_th_info"></i> Category</span>
                            </el-tooltip>
                        </template>
                        <template #default="{ row }">
                            <el-tag :type="getCategoryTagType(row.event_category)" effect="plain" size="small">
                                <i :class="getCategoryIcon(row.event_category)" style="margin-right: 4px;"></i> {{ row.event_category }}
                            </el-tag>
                        </template>
                    </el-table-column>

                    <!-- Provider Event ID (optional) -->
                    <el-table-column v-if="columnVisibility.provider_event_id" prop="provider_event_id" width="170" show-overflow-tooltip>
                        <template #header>
                            <el-tooltip content="Provider unique event identifier if supplied by the provider" placement="top" :show-after="300">
                                <span class="cpep_th_label"><i class="fas fa-info-circle cpep_th_info"></i> Provider Event ID</span>
                            </el-tooltip>
                        </template>
                        <template #default="{ row }">
                            <span v-if="row.provider_event_id" style="font-family: 'Courier New', monospace; font-size: 11px; color: var(--cprtdb-text-secondary);">{{ truncateText(row.provider_event_id, 20) }}</span>
                            <span v-else style="color: #cbd5e1;">—</span>
                        </template>
                    </el-table-column>

                    <!-- Event Hash (optional) -->
                    <el-table-column v-if="columnVisibility.event_hash" prop="event_hash" width="160" show-overflow-tooltip>
                        <template #header>
                            <el-tooltip content="SHA256 hash of raw payload used for deduplication" placement="top" :show-after="300">
                                <span class="cpep_th_label"><i class="fas fa-info-circle cpep_th_info"></i> Event Hash</span>
                            </el-tooltip>
                        </template>
                        <template #default="{ row }">
                            <div v-if="row.event_hash" class="cpep_hash_cell">
                                <el-tooltip content="Click to copy full hash" placement="top">
                                    <span class="cpep_hash_text" @click="copyToClipboard(row.event_hash)">{{ row.event_hash.substring(0, 16) }}…</span>
                                </el-tooltip>
                            </div>
                            <span v-else style="color: #cbd5e1;">—</span>
                        </template>
                    </el-table-column>

                    <!-- Status -->
                    <el-table-column prop="status" width="130" align="center" sortable="custom">
                        <template #header>
                            <el-tooltip content="Processing status: pending, reserved, processing, processed, failed, ignored" placement="top" :show-after="300">
                                <span class="cpep_th_label"><i class="fas fa-info-circle cpep_th_info"></i> Status</span>
                            </el-tooltip>
                        </template>
                        <template #default="{ row }">
                            <el-tag :type="getStatusTagType(row.status)" :effect="light" size="small" class="cpep_status_badge">
                                <i :class="getStatusIcon(row.status)" style="margin-right: 4px;"></i> {{ row.status }}
                            </el-tag>
                        </template>
                    </el-table-column>

                    <!-- Priority -->
                    <el-table-column prop="priority" width="110" align="center" sortable="custom">
                        <template #header>
                            <el-tooltip content="Job priority (0=high/critical, 10=default). Lower value = higher priority for processing." placement="top" :show-after="300">
                                <span class="cpep_th_label"><i class="fas fa-info-circle cpep_th_info"></i> Priority</span>
                            </el-tooltip>
                        </template>
                        <template #default="{ row }">
                            <el-tag :type="row.priority <= 3 ? 'danger' : row.priority <= 7 ? 'warning' : 'info'" size="small" effect="plain">{{ row.priority }}</el-tag>
                        </template>
                    </el-table-column>

                    <!-- Attempts -->
                    <el-table-column prop="attempts" width="100" align="center" sortable="custom">
                        <template #header>
                            <el-tooltip content="Processing attempts / maximum allowed retry attempts" placement="top" :show-after="300">
                                <span class="cpep_th_label"><i class="fas fa-info-circle cpep_th_info"></i> Attempts</span>
                            </el-tooltip>
                        </template>
                        <template #default="{ row }">
                            <div class="cpep_attempts_cell">
                                <span :style="{ fontWeight: 600, color: row.attempts >= row.max_attempts ? 'var(--cprtdb-danger)' : 'inherit' }">{{ row.attempts }}</span>
                                <span class="cpep_attempts_max">/ {{ row.max_attempts }}</span>
                                <i v-if="row.attempts > 0" class="fas fa-redo" style="color: var(--cprtdb-warning); font-size: 10px; margin-left: 3px;"></i>
                            </div>
                        </template>
                    </el-table-column>

                    <!-- Is Processed (optional) -->
                    <el-table-column v-if="columnVisibility.is_processed" prop="is_processed" width="110" align="center" sortable="custom">
                        <template #header>
                            <el-tooltip content="Boolean flag indicating if the webhook has been fully processed" placement="top" :show-after="300">
                                <span class="cpep_th_label"><i class="fas fa-info-circle cpep_th_info"></i> Processed</span>
                            </el-tooltip>
                        </template>
                        <template #default="{ row }">
                            <el-tag :type="normalizeNumericFlag(row.is_processed) ? 'success' : 'info'" size="small" effect="plain">
                            <i :class="normalizeNumericFlag(row.is_processed) ? 'fas fa-check' : 'fas fa-times'"></i>
                        </el-tag>
                        </template>
                    </el-table-column>

                    <!-- Last Error -->
                    <el-table-column prop="last_error" min-width="200" show-overflow-tooltip>
                        <template #header>
                            <el-tooltip content="Last processing error message (if any)" placement="top" :show-after="300">
                                <span class="cpep_th_label"><i class="fas fa-info-circle cpep_th_info"></i> Last Message</span>
                            </el-tooltip>
                        </template>
                        <template #default="{ row }">
                            <div v-if="row.last_error" class="cpep_error_cell">
                                <el-tooltip placement="top" :show-after="200">
                                    <template #content><div style="max-width: 400px; white-space: normal; word-break: break-word;">{{ row.last_error }}</div></template>
                                    <i class="fas fa-exclamation-circle" style="color: var(--cprtdb-danger); cursor: pointer; flex-shrink: 0;"></i>
                                </el-tooltip>
                                <span class="cpep_error_text">{{ truncateText(row.last_error, 45) }}</span>
                            </div>
                            <span v-else style="color: #cbd5e1;">—</span>
                        </template>
                    </el-table-column>

                    <!-- Source IP -->
                    <el-table-column prop="source_ip" width="140" align="center" show-overflow-tooltip>
                        <template #header>
                            <el-tooltip content="Remote IP address that submitted the webhook request" placement="top" :show-after="300">
                                <span class="cpep_th_label"><i class="fas fa-info-circle cpep_th_info"></i> Source IP</span>
                            </el-tooltip>
                        </template>
                        <template #default="{ row }">
                            <span v-if="row.source_ip" style="font-family: 'Courier New', monospace; font-size: 12px; color: var(--cprtdb-text-secondary);">{{ row.source_ip }}</span>
                            <span v-else style="color: #cbd5e1;">—</span>
                        </template>
                    </el-table-column>

                    <!-- Signature (optional) -->
                    <el-table-column v-if="columnVisibility.signature" prop="signature" width="150" show-overflow-tooltip>
                        <template #header>
                            <el-tooltip content="Webhook signature received from provider for signature verification" placement="top" :show-after="300">
                                <span class="cpep_th_label"><i class="fas fa-info-circle cpep_th_info"></i> Signature</span>
                            </el-tooltip>
                        </template>
                        <template #default="{ row }">
                            <span v-if="row.signature" style="font-family: 'Courier New', monospace; font-size: 11px; color: var(--cprtdb-text-secondary);">{{ truncateText(row.signature, 18) }}</span>
                            <span v-else style="color: #cbd5e1;">—</span>
                        </template>
                    </el-table-column>

                    <!-- Received At -->
                    <el-table-column prop="received_at" width="168" align="center" sortable="custom">
                        <template #header>
                            <el-tooltip content="Time the webhook was received by the system" placement="top" :show-after="300">
                                <span class="cpep_th_label"><i class="fas fa-info-circle cpep_th_info"></i> Received At</span>
                            </el-tooltip>
                        </template>
                        <template #default="{ row }">
                            <div class="cpep_date_cell">
                                <div class="cpep_date_text">{{ formatDate(row.received_at) }}</div>
                                <div class="cpep_date_ago">{{ getTimeAgo(row.received_at) }}</div>
                            </div>
                        </template>
                    </el-table-column>

                    <!-- Available At (optional) -->
                    <el-table-column v-if="columnVisibility.available_at" prop="available_at" width="168" align="center" sortable="custom">
                        <template #header>
                            <el-tooltip content="Time when the job is available for processing (supports delayed retries)" placement="top" :show-after="300">
                                <span class="cpep_th_label"><i class="fas fa-info-circle cpep_th_info"></i> Available At</span>
                            </el-tooltip>
                        </template>
                        <template #default="{ row }">
                            <div class="cpep_date_cell">
                                <div class="cpep_date_text">{{ formatDate(row.available_at) }}</div>
                                <div class="cpep_date_ago">{{ getTimeAgo(row.available_at) }}</div>
                            </div>
                        </template>
                    </el-table-column>

                    <!-- Reserved At (optional) -->
                    <el-table-column v-if="columnVisibility.reserved_at" prop="reserved_at" width="168" align="center" sortable="custom">
                        <template #header>
                            <el-tooltip content="Time when the job was reserved by a worker" placement="top" :show-after="300">
                                <span class="cpep_th_label"><i class="fas fa-info-circle cpep_th_info"></i> Reserved At</span>
                            </el-tooltip>
                        </template>
                        <template #default="{ row }">
                            <div class="cpep_date_cell">
                                <div class="cpep_date_text">{{ row.reserved_at ? formatDate(row.reserved_at) : '—' }}</div>
                                <div class="cpep_date_ago" v-if="row.reserved_at">{{ getTimeAgo(row.reserved_at) }}</div>
                            </div>
                        </template>
                    </el-table-column>

                    <!-- Processed At (optional) -->
                    <el-table-column v-if="columnVisibility.processed_at" prop="processed_at" width="168" align="center" sortable="custom">
                        <template #header>
                            <el-tooltip content="Time event processing was completed" placement="top" :show-after="300">
                                <span class="cpep_th_label"><i class="fas fa-info-circle cpep_th_info"></i> Processed At</span>
                            </el-tooltip>
                        </template>
                        <template #default="{ row }">
                            <div class="cpep_date_cell">
                                <div class="cpep_date_text" :class="{ 'cpep_text_success': row.processed_at }">{{ row.processed_at ? formatDate(row.processed_at) : '—' }}</div>
                                <div class="cpep_date_ago" v-if="row.processed_at">{{ getTimeAgo(row.processed_at) }}</div>
                            </div>
                        </template>
                    </el-table-column>

                    <!-- Actions -->
                    <el-table-column label="Actions" width="180" fixed="right" align="center">
                        <template #header>
                            <el-tooltip content="View details, retry failed event, or delete event" placement="top" :show-after="300">
                                <span class="cpep_th_label"><i class="fas fa-info-circle cpep_th_info"></i> Actions</span>
                            </el-tooltip>
                        </template>
                        <template #default="{ row }">
                            <el-button-group>
                                <el-tooltip content="View Details" placement="top"><el-button type="info" size="small" @click="handleViewDetail(row)"><i class="fas fa-eye"></i></el-button></el-tooltip>
                                <el-tooltip content="Retry Event" placement="top" :disabled="row.status !== 'failed'"><el-button type="warning" size="small" @click="handleRetrySingle(row)" :disabled="row.status !== 'failed'" :loading="retryingId === row.id"><i class="fas fa-redo"></i></el-button></el-tooltip>
                                <el-tooltip content="Delete Event" placement="top"><el-button type="danger" size="small" @click="handleDeleteSingle(row)" :loading="deletingId === row.id"><i class="fas fa-trash-alt"></i></el-button></el-tooltip>
                            </el-button-group>
                        </template>
                    </el-table-column>
                </el-table>

                <!-- ═══════════════════════════════════════════════════════
                     PAGINATION BAR — Server-side with Go-to-Page & Jumper
                     ═══════════════════════════════════════════════════════ -->
                <div class="cpep_pagination_bar">
                    <div class="cpep_pagination_info">
                        <span class="cpep_pagination_showing">Showing <strong>{{ paginationFrom }}</strong>–<strong>{{ paginationTo }}</strong> of <strong>{{ formatNumber(pagination.total) }}</strong> events</span>
                        <span class="cpep_pagination_pages">| Page <strong>{{ pagination.currentPage }}</strong> of <strong>{{ totalPages }}</strong></span>
                    </div>
                    <div class="cpep_pagination_controls">
                        <el-pagination
                            v-model:current-page="pagination.currentPage"
                            v-model:page-size="pagination.pageSize"
                            :page-sizes="[15, 25, 50, 100, 200]"
                            :total="pagination.total"
                            layout="sizes, prev, pager, next, jumper"
                            background
                            @current-change="handlePageChange"
                            @size-change="handleSizeChange"
                        ></el-pagination>
                    </div>
                    <div class="cpep_pagination_goto">
                        <el-input-number v-model="jumpPageInput" :min="1" :max="totalPages" size="small" controls-position="right" placeholder="Page #" style="width: 100px;" />
                        <el-button size="small" type="primary" @click="handleJumpToPage"><i class="fas fa-arrow-right"></i> Go</el-button>
                        <el-tooltip content="Refresh current page" placement="top">
                            <el-button size="small" @click="handleRefresh" :loading="backgroundLoading" circle>
                                <i class="fas fa-sync-alt"></i>
                            </el-button>
                        </el-tooltip>
                    </div>
                </div>
            </el-card>

            <!-- ═══════════════════════════════════════════════════════
                 DETAIL DRAWER — Shows ALL schema fields beautifully
                 ═══════════════════════════════════════════════════════ -->
            <el-drawer v-model="detailDrawer.visible" :title="'Event Detail #' + (detailDrawer.data?.id || '')" direction="rtl" size="60%" :close-on-click-modal="true" class="cpep_detail_drawer">

                <div v-if="detailDrawer.loading" class="cpep_drawer_loading" style="padding: 24px;">
                    <el-skeleton :rows="12" animated />
                </div>

                <div v-else-if="detailDrawer.data" class="cpep_detail_content">

                    <!-- Status Header -->
                    <div class="cpep_detail_status_header">
                        <div class="cpep_detail_status_left">
                            <el-tag :type="getStatusTagType(detailDrawer.data.status)" :effect="detailDrawer.data.status === 'failed' ? 'dark' : 'dark'" size="large"><i :class="getStatusIcon(detailDrawer.data.status)" style="margin-right: 6px;"></i> {{ detailDrawer.data.status?.toUpperCase() }}</el-tag>
                            <el-tag :color="getProviderColor(detailDrawer.data.provider)" effect="dark" size="large" style="border: none;"><i :class="getProviderIcon(detailDrawer.data.provider)" style="margin-right: 5px;"></i> {{ detailDrawer.data.provider }}</el-tag>
                            <el-tag v-if="normalizeNumericFlag(detailDrawer.data.is_processed)" type="success" effect="plain" size="large">
                                <i class="fas fa-check-circle" style="margin-right:4px;"></i> Processed
                            </el-tag>
                        </div>
                        <div class="cpep_detail_status_right">
                            <el-button v-if="detailDrawer.data.status === 'failed'" type="warning" size="small" @click="handleRetrySingle(detailDrawer.data)" :loading="retryingId === detailDrawer.data.id"><i class="fas fa-redo"></i> Retry</el-button>
                            <el-button type="danger" size="small" @click="handleDeleteSingle(detailDrawer.data)" :loading="deletingId === detailDrawer.data.id"><i class="fas fa-trash-alt"></i> Delete</el-button>
                        </div>
                    </div>

                    <!-- Event Banner -->
                    <div class="cpep_detail_event_banner">
                        <i :class="getEventTypeIcon(detailDrawer.data.event_type)" :style="{ color: getEventTypeColor(detailDrawer.data.event_type) }"></i>
                        <div class="cpep_detail_event_banner_text">
                            <span class="cpep_detail_event_type_name">{{ detailDrawer.data.event_type }}</span>
                            <span class="cpep_detail_event_category"><i :class="getCategoryIcon(detailDrawer.data.event_category)"></i> {{ detailDrawer.data.event_category }}</span>
                        </div>
                    </div>

                    <!-- Info Grid — All schema fields -->
                    <div class="cpep_detail_grid">
                        <!-- Basic Information -->
                        <div class="cpep_detail_card">
                            <div class="cpep_detail_card_title"><i class="fas fa-info-circle"></i> Basic Information</div>
                            <div class="cpep_detail_card_body">
                                <div class="cpep_detail_row">
                                    <span class="cpep_detail_label">Internal ID</span>
                                    <span class="cpep_detail_value"><el-tag size="small" effect="plain">#{{ detailDrawer.data.id }}</el-tag></span>
                                </div>
                                <div class="cpep_detail_row">
                                    <span class="cpep_detail_label">Provider</span>
                                    <span class="cpep_detail_value"><el-tag :color="getProviderColor(detailDrawer.data.provider)" effect="dark" size="small" style="border:none;"><i :class="getProviderIcon(detailDrawer.data.provider)" style="margin-right:4px;"></i> {{ detailDrawer.data.provider }}</el-tag></span>
                                </div>
                                <div class="cpep_detail_row">
                                    <span class="cpep_detail_label">Provider Event ID</span>
                                    <span class="cpep_detail_value" style="font-family: 'Courier New', monospace; font-size: 12px;">{{ detailDrawer.data.provider_event_id || '—' }}</span>
                                </div>
                                <div class="cpep_detail_row">
                                    <span class="cpep_detail_label">Event Hash</span>
                                    <span class="cpep_detail_value cpep_hash_value">
                                        <el-tooltip content="Click to copy full SHA256 hash" placement="top">
                                            <span @click="copyToClipboard(detailDrawer.data.event_hash)" style="cursor:pointer;">{{ detailDrawer.data.event_hash ? detailDrawer.data.event_hash.substring(0, 20) + '...' : '—' }} <i class="fas fa-copy" style="font-size: 10px; margin-left: 4px; color: var(--cprtdb-text-muted);"></i></span>
                                        </el-tooltip>
                                    </span>
                                </div>
                                <div class="cpep_detail_row">
                                    <span class="cpep_detail_label">Event Type</span>
                                    <span class="cpep_detail_value" style="font-family: 'Courier New', monospace; font-size: 12px; color: getEventTypeColor(detailDrawer.data.event_type);">{{ detailDrawer.data.event_type }}</span>
                                </div>
                                <div class="cpep_detail_row">
                                    <span class="cpep_detail_label">Event Category</span>
                                    <span class="cpep_detail_value"><el-tag :type="getCategoryTagType(detailDrawer.data.event_category)" size="small" effect="plain"><i :class="getCategoryIcon(detailDrawer.data.event_category)" style="margin-right:4px;"></i> {{ detailDrawer.data.event_category }}</el-tag></span>
                                </div>
                            </div>
                        </div>

                        <!-- Processing -->
                        <div class="cpep_detail_card">
                            <div class="cpep_detail_card_title"><i class="fas fa-cogs"></i> Processing</div>
                            <div class="cpep_detail_card_body">
                                <div class="cpep_detail_row">
                                    <span class="cpep_detail_label">Status</span>
                                    <span class="cpep_detail_value"><el-tag :type="getStatusTagType(detailDrawer.data.status)" size="small"><i :class="getStatusIcon(detailDrawer.data.status)" style="margin-right:4px;"></i> {{ detailDrawer.data.status }}</el-tag></span>
                                </div>
                                <div class="cpep_detail_row">
                                    <span class="cpep_detail_label">Priority</span>
                                    <span class="cpep_detail_value">
                                        <el-tag :type="detailDrawer.data.priority <= 3 ? 'danger' : detailDrawer.data.priority <= 7 ? 'warning' : 'info'" size="small" effect="plain">{{ detailDrawer.data.priority }}</el-tag>
                                        <span style="font-size:11px; color: var(--cprtdb-text-muted); margin-left:6px;">{{ detailDrawer.data.priority <= 3 ? '(High)' : detailDrawer.data.priority <= 7 ? '(Normal)' : '(Low)' }}</span>
                                    </span>
                                </div>
                                <div class="cpep_detail_row">
                                    <span class="cpep_detail_label">Attempts</span>
                                    <span class="cpep_detail_value"><span style="font-weight: 600; color: detailDrawer.data.attempts >= detailDrawer.data.max_attempts ? 'var(--cprtdb-danger)' : 'inherit';">{{ detailDrawer.data.attempts }}</span><span style="color: var(--cprtdb-text-muted);"> / {{ detailDrawer.data.max_attempts }}</span></span>
                                </div>
                                <div class="cpep_detail_row">
                                    <span class="cpep_detail_label">Is Processed</span>
                                    <span class="cpep_detail_value">
                                        <el-tag :type="normalizeNumericFlag(detailDrawer.data.is_processed) ? 'success' : 'info'" size="small" effect="plain">
                                            <i :class="normalizeNumericFlag(detailDrawer.data.is_processed) ? 'fas fa-check' : 'fas fa-times'"></i>
                                            {{ normalizeNumericFlag(detailDrawer.data.is_processed) ? 'Yes' : 'No' }}
                                        </el-tag>                                    
                                    </span>
                                </div>
                                <div class="cpep_detail_row">
                                    <span class="cpep_detail_label">Available At</span>
                                    <span class="cpep_detail_value">{{ formatDate(detailDrawer.data.available_at) }}</span>
                                </div>
                                <div class="cpep_detail_row">
                                    <span class="cpep_detail_label">Processed At</span>
                                    <span class="cpep_detail_value" :class="{ 'cpep_text_success': detailDrawer.data.processed_at }">{{ detailDrawer.data.processed_at ? formatDate(detailDrawer.data.processed_at) : '—' }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Reservation -->
                        <div class="cpep_detail_card">
                            <div class="cpep_detail_card_title"><i class="fas fa-lock"></i> Reservation & Worker Lock</div>
                            <div class="cpep_detail_card_body">
                                <div class="cpep_detail_row">
                                    <span class="cpep_detail_label">Reserved At</span>
                                    <span class="cpep_detail_value">{{ detailDrawer.data.reserved_at ? formatDate(detailDrawer.data.reserved_at) : '—' }}</span>
                                </div>
                                <div class="cpep_detail_row">
                                    <span class="cpep_detail_label">Reserved Key</span>
                                    <span class="cpep_detail_value cpep_hash_value">
                                        <template v-if="detailDrawer.data.reserved_key">
                                            <el-tooltip content="Click to copy worker lock token" placement="top">
                                                <span @click="copyToClipboard(detailDrawer.data.reserved_key)" style="cursor:pointer;">{{ detailDrawer.data.reserved_key.substring(0, 20) }}... <i class="fas fa-copy" style="font-size: 10px; margin-left: 4px; color: var(--cprtdb-text-muted);"></i></span>
                                            </el-tooltip>
                                        </template>
                                        <span v-else>—</span>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Network -->
                        <div class="cpep_detail_card">
                            <div class="cpep_detail_card_title"><i class="fas fa-network-wired"></i> Network & Security</div>
                            <div class="cpep_detail_card_body">
                                <div class="cpep_detail_row">
                                    <span class="cpep_detail_label">Source IP</span>
                                    <span class="cpep_detail_value" style="font-family: 'Courier New', monospace; font-size: 12px;">{{ detailDrawer.data.source_ip || '—' }}</span>
                                </div>
                                <div class="cpep_detail_row">
                                    <span class="cpep_detail_label">Signature</span>
                                    <span class="cpep_detail_value cpep_hash_value">
                                        <template v-if="detailDrawer.data.signature">
                                            <el-tooltip content="Click to copy signature" placement="top">
                                                <span @click="copyToClipboard(detailDrawer.data.signature)" style="cursor:pointer;">{{ detailDrawer.data.signature.substring(0, 25) }}... <i class="fas fa-copy" style="font-size: 10px; margin-left: 4px; color: var(--cprtdb-text-muted);"></i></span>
                                            </el-tooltip>
                                        </template>
                                        <span v-else>—</span>
                                    </span>
                                </div>
                                <div class="cpep_detail_row">
                                    <span class="cpep_detail_label">Received At</span>
                                    <span class="cpep_detail_value">{{ formatDate(detailDrawer.data.received_at) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Last Error -->
                    <div v-if="detailDrawer.data.last_error" class="cpep_detail_error_box">
                        <div class="cpep_detail_error_header"><i class="fas fa-exclamation-triangle"></i> <span>Last Processing Error</span></div>
                        <div class="cpep_detail_error_body">{{ detailDrawer.data.last_error }}</div>
                    </div>

                    <!-- Payload -->
                    <div class="cpep_detail_payload_section">
                        <div class="cpep_detail_section_header">
                            <i class="fas fa-code"></i> <span>Payload (Raw Webhook Body)</span>
                            <el-button-group style="margin-left: auto;">
                                <el-button size="small" :type="payloadViewMode === 'pretty' ? 'primary' : ''" @click="payloadViewMode = 'pretty'"><i class="fas fa-indent"></i> Pretty</el-button>
                                <el-button size="small" :type="payloadViewMode === 'raw' ? 'primary' : ''" @click="payloadViewMode = 'raw'"><i class="fas fa-file-code"></i> Raw</el-button>
                                <el-button size="small" @click="copyToClipboard(detailDrawer.data.payload)"><i class="fas fa-copy"></i> Copy</el-button>
                            </el-button-group>
                        </div>
                        <div class="cpep_detail_payload_body">
                            <pre v-if="payloadViewMode === 'pretty'">{{ formatPayload(detailDrawer.data.payload) }}</pre>
                            <pre v-else>{{ detailDrawer.data.payload }}</pre>
                        </div>
                    </div>

                    <!-- Headers -->
                    <div v-if="detailDrawer.data.headers" class="cpep_detail_payload_section">
                        <div class="cpep_detail_section_header">
                            <i class="fas fa-heading"></i> <span>Request Headers (for debugging & signature verification)</span>
                            <el-button size="small" style="margin-left: auto;" @click="copyToClipboard(detailDrawer.data.headers)"><i class="fas fa-copy"></i> Copy</el-button>
                        </div>
                        <div class="cpep_detail_payload_body"><pre>{{ formatPayload(detailDrawer.data.headers) }}</pre></div>
                    </div>

                    <!-- Timeline -->
                    <div class="cpep_detail_timeline_section">
                        <div class="cpep_detail_section_header"><i class="fas fa-stream"></i> <span>Event Timeline</span></div>
                        <div class="cpep_timeline">
                            <div class="cpep_timeline_item">
                                <div class="cpep_timeline_dot cpep_timeline_dot--received"></div>
                                <div class="cpep_timeline_content">
                                    <div class="cpep_timeline_label">Webhook Received</div>
                                    <div class="cpep_timeline_time">{{ formatDate(detailDrawer.data.received_at) }} <span style="color:var(--cprtdb-text-muted);">({{ getTimeAgo(detailDrawer.data.received_at) }})</span></div>
                                </div>
                            </div>
                            <div class="cpep_timeline_item">
                                <div class="cpep_timeline_dot cpep_timeline_dot--available"></div>
                                <div class="cpep_timeline_content">
                                    <div class="cpep_timeline_label">Available for Processing</div>
                                    <div class="cpep_timeline_time">{{ formatDate(detailDrawer.data.available_at) }}</div>
                                </div>
                            </div>
                            <div v-if="detailDrawer.data.reserved_at" class="cpep_timeline_item">
                                <div class="cpep_timeline_dot cpep_timeline_dot--reserved"></div>
                                <div class="cpep_timeline_content">
                                    <div class="cpep_timeline_label">Reserved by Worker</div>
                                    <div class="cpep_timeline_time">{{ formatDate(detailDrawer.data.reserved_at) }}</div>
                                </div>
                            </div>
                            <div v-if="detailDrawer.data.processed_at" class="cpep_timeline_item">
                                <div class="cpep_timeline_dot cpep_timeline_dot--processed"></div>
                                <div class="cpep_timeline_content">
                                    <div class="cpep_timeline_label">Processing Completed</div>
                                    <div class="cpep_timeline_time">{{ formatDate(detailDrawer.data.processed_at) }}</div>
                                </div>
                            </div>
                            <div v-if="detailDrawer.data.last_error" class="cpep_timeline_item">
                                <div class="cpep_timeline_dot cpep_timeline_dot--error"></div>
                                <div class="cpep_timeline_content">
                                    <div class="cpep_timeline_label">Error Occurred</div>
                                    <div class="cpep_timeline_time">Attempt {{ detailDrawer.data.attempts }} of {{ detailDrawer.data.max_attempts }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                <div v-else class="cpep_drawer_error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <p>Failed to load event details or no data available.</p>
                </div>
            </el-drawer>

        </div>
    `,

    setup() {
        // ─── Configuration Flag ────────────────────────────────────
        const use_real_data = ref(true);

        // ─── Loading States ───────────────────────────────────────
        const initialLoading = ref(true);
        const backgroundLoading = ref(false);
        const cleanupLoading = ref(false);
        const retryAllLoading = ref(false);
        const bulkRetryLoading = ref(false);
        const bulkDeleteLoading = ref(false);
        const retryingId = ref(null);
        const deletingId = ref(null);
        const exportingLoading = ref(false);

        // ─── Data ─────────────────────────────────────────────────
        const logs = ref([]);
        const selectedLogs = ref([]);
        const payloadViewMode = ref('pretty');

        // ─── Stats ────────────────────────────────────────────────
        const stats = reactive({ total: 0, processed: 0, pending: 0, failed: 0, ignored: 0, reserved: 0, processing: 0 });

        // ─── Filters ──────────────────────────────────────────────
        const filters = reactive({
            provider: '',
            event_category: '',
            status: '',
            priority: '',
            is_processed: '',
            search: '',
            dateRange: null
        });

        // ─── Pagination (server-side) ─────────────────────────────
        const pagination = reactive({ currentPage: 1, pageSize: 25, total: 0 });

        // ─── Sorting (server-side) ────────────────────────────────
        const sorting = reactive({ prop: 'id', order: 'descending' });

        // ─── Detail Drawer ────────────────────────────────────────
        const detailDrawer = reactive({ visible: false, loading: false, data: null });

        // ─── Column Visibility ────────────────────────────────────
        const columnVisibility = reactive({
            provider_event_id: false,
            event_hash: false,
            is_processed: false,
            signature: false,
            available_at: false,
            reserved_at: false,
            processed_at: false
        });

        const optionalColumns = [
            { key: 'provider_event_id', label: 'Provider Event ID' },
            { key: 'event_hash', label: 'Event Hash' },
            { key: 'is_processed', label: 'Is Processed' },
            { key: 'signature', label: 'Signature' },
            { key: 'available_at', label: 'Available At' },
            { key: 'reserved_at', label: 'Reserved At' },
            { key: 'processed_at', label: 'Processed At' }
        ];

        // ─── Auto Refresh ─────────────────────────────────────────
        const autoRefresh = ref(false);
        const autoRefreshInterval = ref(30);
        let autoRefreshTimer = null;

        // ─── Jump to Page ─────────────────────────────────────────
        const jumpPageInput = ref(null);

        // ─── Options ─────────────────────────────────────────────
        const providerOptions = ref(['sendgrid', 'mailgun', 'ses', 'postmark', 'emailit', 'mailtrap', 'brevo']);
        const categoryOptions = ref(['email', 'bounce', 'complaint', 'open', 'click', 'subscriber', 'domain', 'template', 'unknown']);

        // ─── Dummy Data ───────────────────────────────────────────
        const dummyLogs = ref([
            { id: 18547, provider: 'sendgrid', provider_event_id: 'sg_92384729', event_hash: 'a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4e5f6a1b2', event_type: 'delivered', event_category: 'email', priority: 10, status: 'processed', attempts: 1, max_attempts: 3, available_at: '2023-10-25T10:00:00', reserved_at: '2023-10-25T10:00:01', reserved_key: null, payload: '{"email":"user@example.com","event":"delivered","sg_message_id":"sg_92384729"}', headers: '{"Content-Type":"application/json"}', signature: 'sig_1234567890', source_ip: '192.168.1.50', is_processed: 1, processed_at: '2023-10-25T10:00:02', last_error: null, received_at: '2023-10-25T10:00:00' },
            { id: 18546, provider: 'mailgun', provider_event_id: 'mg_82736482', event_hash: 'b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3', event_type: 'complained', event_category: 'complaint', priority: 5, status: 'processed', attempts: 1, max_attempts: 3, available_at: '2023-10-25T09:58:00', reserved_at: '2023-10-25T09:58:01', reserved_key: 'worker_001_key', payload: '{"recipient":"spam@example.com","event":"complained"}', headers: '{"X-Mailgun-Signature":"xyz"}', signature: 'sig_9876543210', source_ip: '10.0.0.1', is_processed: 1, processed_at: '2023-10-25T09:58:02', last_error: null, received_at: '2023-10-25T09:57:59' },
            { id: 18545, provider: 'ses', provider_event_id: 'ses_09876543', event_hash: 'c3d4e5f6a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4', event_type: 'bounce', event_category: 'bounce', priority: 2, status: 'failed', attempts: 3, max_attempts: 3, available_at: '2023-10-25T09:55:00', reserved_at: null, reserved_key: null, payload: '{"mail":{"destination":["bademail@domain.com"]},"bounce":{"bounceType":"Permanent"}}', headers: '{"X-Amz-Sns-Message-Id":"1234"}', signature: 'sig_1112223334', source_ip: '54.240.0.1', is_processed: 0, processed_at: null, last_error: 'Permanent bounce: Email address does not exist.', received_at: '2023-10-25T09:54:58' },
            { id: 18544, provider: 'sendgrid', provider_event_id: 'sg_11223344', event_hash: 'd4e5f6a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4e5', event_type: 'click', event_category: 'click', priority: 10, status: 'pending', attempts: 0, max_attempts: 3, available_at: '2023-10-25T10:05:00', reserved_at: null, reserved_key: null, payload: '{"email":"clicker@example.com","url":"https://example.com/promo","event":"click"}', headers: null, signature: null, source_ip: '203.0.113.1', is_processed: 0, processed_at: null, last_error: null, received_at: '2023-10-25T10:04:50' },
            { id: 18543, provider: 'mailgun', provider_event_id: 'mg_55667788', event_hash: 'e5f6a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4e5f6', event_type: 'opened', event_category: 'open', priority: 10, status: 'reserved', attempts: 0, max_attempts: 3, available_at: '2023-10-25T10:02:00', reserved_at: '2023-10-25T10:02:01', reserved_key: 'worker_002_key', payload: '{"recipient":"reader@example.com","event":"opened"}', headers: null, signature: 'sig_5556667788', source_ip: '198.51.100.1', is_processed: 0, processed_at: null, last_error: null, received_at: '2023-10-25T10:01:55' }
        ]);

        const normalizeNumericFlag = (value) => {
            if (value === true || value === 1 || value === '1' || value === 'true' || value === 'yes') {
                return 1;
            }
            if (value === false || value === 0 || value === '0' || value === 'false' || value === 'no' || value === null || value === undefined || value === '') {
                return 0;
            }

            const n = Number(value);
            return Number.isFinite(n) ? (n > 0 ? 1 : 0) : 0;
        };

        const normalizeWebhookRow = (row = {}) => ({
            ...row,
            priority: Number(row.priority ?? 10),
            attempts: Number(row.attempts ?? 0),
            max_attempts: Number(row.max_attempts ?? 0),
            is_processed: normalizeNumericFlag(row.is_processed),
        });

        // ─── Computed ─────────────────────────────────────────────
        const totalPages = computed(() => Math.ceil(pagination.total / pagination.pageSize) || 1);

        const activeFilterCount = computed(() => {
            let count = 0;
            if (filters.provider) count++;
            if (filters.event_category) count++;
            if (filters.status) count++;
            if (filters.priority !== '' && filters.priority !== null) count++;
            if (filters.is_processed !== '' && filters.is_processed !== null) count++;
            if (filters.search) count++;
            if (filters.dateRange && filters.dateRange.length === 2) count++;
            return count;
        });

        const statsCards = computed(() => [
            { key: 'total', title: 'Total Events', value: formatNumber(stats.total), description: 'All webhook events received', icon: 'fas fa-satellite-dish', color: '#0ea5e9', bgColor: '#e0f2fe', filterKey: null },
            { key: 'processed', title: 'Processed', value: formatNumber(stats.processed), description: 'Successfully processed events', icon: 'fas fa-check-circle', color: '#10b981', bgColor: '#d1fae5', filterKey: 'processed' },
            { key: 'pending', title: 'Pending', value: formatNumber(stats.pending + stats.reserved + stats.processing), description: 'Awaiting or in processing', icon: 'fas fa-hourglass-half', color: '#f59e0b', bgColor: '#fef3c7', filterKey: 'pending' },
            { key: 'failed', title: 'Failed', value: formatNumber(stats.failed), description: 'Events that failed processing', icon: 'fas fa-times-circle', color: '#ef4444', bgColor: '#fee2e2', filterKey: 'failed' }
        ]);

        const paginationFrom = computed(() => pagination.total === 0 ? 0 : (pagination.currentPage - 1) * pagination.pageSize + 1);
        const paginationTo = computed(() => Math.min(pagination.currentPage * pagination.pageSize, pagination.total));

        // ─── Stats Calculation (fallback) ────────────────────────
        const calculateStats = (data) => {
            stats.total = data.length;
            stats.processed = data.filter(l => l.status === 'processed').length;
            stats.pending = data.filter(l => l.status === 'pending').length;
            stats.failed = data.filter(l => l.status === 'failed').length;
            stats.ignored = data.filter(l => l.status === 'ignored').length;
            stats.reserved = data.filter(l => l.status === 'reserved').length;
            stats.processing = data.filter(l => l.status === 'processing').length;
        };

        // ─── Debounced Search ────────────────────────────────────
        let searchTimeout = null;
        const handleSearchDebounced = () => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                pagination.currentPage = 1;
                fetchWebhookLogs();
            }, 400);
        };

        // ─── Data Fetching (Main List — Server-Side) ──────────────
        const fetchWebhookLogs = async () => {
            if (initialLoading.value) {
                initialLoading.value = true;
            } else {
                backgroundLoading.value = true;
            }

            try {
                if (!use_real_data.value) {
                    await new Promise(resolve => setTimeout(resolve, 800));
                    logs.value = (data.data.logs || []).map(normalizeWebhookRow);
                    pagination.total = Number(data.data.total || 0);
                    calculateStats(logs.value);
                    return;
                }

                const params = new URLSearchParams({
                    action: 'ccspmailer_admin_action',
                    admin_action: 'get_email_provider_webhook_logs',
                    nonce: ccspmailer_admin.nonce,
                    page: pagination.currentPage,
                    per_page: pagination.pageSize,
                    sort_by: sorting.prop || 'id',
                    sort_order: sorting.order === 'ascending' ? 'asc' : 'desc'
                });

                if (filters.provider) params.append('provider', filters.provider);
                if (filters.event_category) params.append('event_category', filters.event_category);
                if (filters.status) params.append('status', filters.status);
                if (filters.priority !== '' && filters.priority !== null) params.append('priority', filters.priority);
                if (filters.is_processed !== '' && filters.is_processed !== null) params.append('is_processed', filters.is_processed);
                if (filters.search) params.append('search', filters.search);
                if (filters.dateRange && filters.dateRange.length === 2) {
                    params.append('date_from', filters.dateRange[0].toISOString().split('T')[0]);
                    params.append('date_to', filters.dateRange[1].toISOString().split('T')[0]);
                }

                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', { method: 'POST', body: params });
                const data = await response.json();

                if (data.success) {
                    logs.value = data.data.logs || [];
                    pagination.total = data.data.total || 0;

                    if (data.data.stats) {
                        Object.assign(stats, data.data.stats);
                    } else {
                        calculateStats(logs.value);
                    }

                    if (data.data.providers && data.data.providers.length) providerOptions.value = data.data.providers;
                    if (data.data.categories && data.data.categories.length) categoryOptions.value = data.data.categories;
                } else {
                    logs.value = [];
                    pagination.total = 0;
                    ElNotification({ title: 'Failed to load logs', message: data.data || 'Unknown error from backend', type: 'error', duration: 5000, position: 'bottom-right' });
                }
            } catch (error) {
                logs.value = [];
                pagination.total = 0;
                ElNotification({ title: 'Network Error', message: 'Failed to fetch webhook logs: ' + error.message, type: 'error', duration: 5000, position: 'bottom-right' });
            } finally {
                initialLoading.value = false;
                backgroundLoading.value = false;
            }
        };

        // ─── Detail Fetch ─────────────────────────────────────────
        const fetchEventDetail = async (id) => {
            detailDrawer.loading = true;
            detailDrawer.data = null;
            try {
                if (!use_real_data.value) {
                    await new Promise(resolve => setTimeout(resolve, 400));
                    const foundLog = dummyLogs.value.find(l => l.id === id);
                    if (foundLog) { detailDrawer.data = foundLog; } else { throw new Error('Dummy detail not found'); }
                    return;
                }

                const params = new URLSearchParams({ action: 'ccspmailer_admin_action', admin_action: 'get_email_provider_webhook_log_detail', nonce: ccspmailer_admin.nonce, id: id });
                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', { method: 'POST', body: params });
                const data = await response.json();
                if (data.success) {
                    detailDrawer.data = normalizeWebhookRow(data.data.log || data.data);
                } else {
                    detailDrawer.data = null;
                    ElNotification({ title: 'Failed to fetch detail', message: data.data || 'Unknown error', type: 'error', duration: 3000, position: 'bottom-right' });
                }
            } catch (error) {
                detailDrawer.data = null;
                ElNotification({ title: 'Fetch Error', message: 'Failed to fetch event details: ' + error.message, type: 'error', duration: 3000, position: 'bottom-right' });
            } finally {
                detailDrawer.loading = false;
            }
        };

        // ─── Sort Change Handler ──────────────────────────────────
        const handleSortChange = ({ prop, order }) => {
            sorting.prop = prop || 'id';
            sorting.order = order || 'descending';
            fetchWebhookLogs();
        };

        // ─── Pagination Handlers ───────────────────────────────────
        const handlePageChange = (page) => { pagination.currentPage = page; fetchWebhookLogs(); };
        const handleSizeChange = (size) => { pagination.pageSize = size; pagination.currentPage = 1; fetchWebhookLogs(); };
        const handleJumpToPage = () => {
            if (jumpPageInput.value && jumpPageInput.value >= 1 && jumpPageInput.value <= totalPages.value) {
                pagination.currentPage = jumpPageInput.value;
                fetchWebhookLogs();
            }
        };

        // ─── Filter Handlers ──────────────────────────────────────
        const handleFilterChange = () => { pagination.currentPage = 1; fetchWebhookLogs(); };
        const handleResetFilters = () => {
            filters.provider = ''; filters.event_category = ''; filters.status = '';
            filters.priority = ''; filters.is_processed = ''; filters.search = ''; filters.dateRange = null;
            pagination.currentPage = 1;
            fetchWebhookLogs();
        };

        // ─── Stat Card Quick Filter ───────────────────────────────
        const handleStatCardClick = (card) => {
            if (!card.filterKey) return;
            filters.status = filters.status === card.filterKey ? '' : card.filterKey;
            handleFilterChange();
        };

        // ─── Column Visibility Toggle ────────────────────────────
        const toggleColumnVisibility = (key) => { columnVisibility[key] = !columnVisibility[key]; };

        // ─── Auto Refresh ─────────────────────────────────────────
        const toggleAutoRefresh = (val) => {
            autoRefresh.value = val;
            if (val) { startAutoRefresh(); } else { stopAutoRefresh(); }
        };
        const startAutoRefresh = () => { stopAutoRefresh(); autoRefreshTimer = setInterval(() => { fetchWebhookLogs(); }, autoRefreshInterval.value * 1000); };
        const stopAutoRefresh = () => { if (autoRefreshTimer) { clearInterval(autoRefreshTimer); autoRefreshTimer = null; } };
        watch(() => autoRefreshInterval.value, () => { if (autoRefresh.value) { startAutoRefresh(); } });

        // ─── Actions ──────────────────────────────────────────────
        const handleRefresh = () => fetchWebhookLogs();
        const handleViewDetail = (row) => { detailDrawer.visible = true; fetchEventDetail(row.id); };

        const handleRetrySingle = async (row) => {
            retryingId.value = row.id;
            try {
                if (!use_real_data.value) {
                    await new Promise(resolve => setTimeout(resolve, 600));
                    const idx = dummyLogs.value.findIndex(l => l.id === row.id);
                    if (idx !== -1) { dummyLogs.value[idx].status = 'pending'; dummyLogs.value[idx].attempts = 0; dummyLogs.value[idx].last_error = null; }
                    logs.value = [...dummyLogs.value]; calculateStats(logs.value);
                    ElMessage.success('Dummy event queued for retry');
                    return;
                }
                const params = new URLSearchParams({ action: 'ccspmailer_admin_action', admin_action: 'retry_email_provider_webhook_log', nonce: ccspmailer_admin.nonce, id: row.id });
                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', { method: 'POST', body: params });
                const data = await response.json();
                if (data.success) {
                    ElMessage.success('Event queued for retry');
                    fetchWebhookLogs();
                    if (detailDrawer.visible && detailDrawer.data?.id === row.id) fetchEventDetail(row.id);
                } else { throw new Error(data.data || 'Retry failed'); }
            } catch (error) {
                ElNotification({ title: 'Retry Error', message: error.message, type: 'error', duration: 3000, position: 'bottom-right' });
            } finally { retryingId.value = null; }
        };

        const handleDeleteSingle = async (row) => {
            try { await ElMessageBox.confirm(`Are you sure you want to delete event #${row.id}?`, 'Confirm Delete', { confirmButtonText: 'Delete', cancelButtonText: 'Cancel', type: 'warning' }); } catch { return; }
            deletingId.value = row.id;
            try {
                if (!use_real_data.value) {
                    await new Promise(resolve => setTimeout(resolve, 600));
                    dummyLogs.value = dummyLogs.value.filter(l => l.id !== row.id);
                    logs.value = [...dummyLogs.value]; calculateStats(logs.value);
                    ElMessage.success('Dummy event deleted');
                    if (detailDrawer.visible && detailDrawer.data?.id === row.id) detailDrawer.visible = false;
                    return;
                }
                const params = new URLSearchParams({ action: 'ccspmailer_admin_action', admin_action: 'delete_email_provider_webhook_log', nonce: ccspmailer_admin.nonce, id: row.id });
                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', { method: 'POST', body: params });
                const data = await response.json();
                if (data.success) {
                    ElMessage.success('Event deleted');
                    if (detailDrawer.visible && detailDrawer.data?.id === row.id) detailDrawer.visible = false;
                    fetchWebhookLogs();
                } else { throw new Error(data.data || 'Delete failed'); }
            } catch (error) {
                if (error !== 'cancel' && error.message) ElNotification({ title: 'Delete Error', message: error.message, type: 'error', duration: 3000, position: 'bottom-right' });
            } finally { deletingId.value = null; }
        };

        const handleRetryFailed = async () => {
            try { await ElMessageBox.confirm('Retry all failed events?', 'Retry All Failed', { confirmButtonText: 'Retry All', cancelButtonText: 'Cancel', type: 'warning' }); } catch { return; }
            retryAllLoading.value = true;
            try {
                if (!use_real_data.value) {
                    await new Promise(resolve => setTimeout(resolve, 800));
                    dummyLogs.value.forEach(l => { if(l.status === 'failed') { l.status = 'pending'; l.attempts = 0; l.last_error = null; } });
                    logs.value = [...dummyLogs.value]; calculateStats(logs.value);
                    ElMessage.success('Dummy failed events queued for retry');
                    return;
                }
                const params = new URLSearchParams({ action: 'ccspmailer_admin_action', admin_action: 'retry_all_failed_email_provider_webhook_logs', nonce: ccspmailer_admin.nonce });
                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', { method: 'POST', body: params });
                const data = await response.json();
                if (data.success) { ElMessage.success(data.data.message || 'All failed events queued'); fetchWebhookLogs(); }
                else { throw new Error(data.data || 'Failed'); }
            } catch (error) { ElNotification({ title: 'Error', message: error.message, type: 'error', duration: 3000, position: 'bottom-right' }); }
            finally { retryAllLoading.value = false; }
        };

        const handleCleanupProcessed = async () => {
            try { await ElMessageBox.confirm('Remove all processed logs?', 'Cleanup Processed', { confirmButtonText: 'Cleanup', cancelButtonText: 'Cancel', type: 'warning' }); } catch { return; }
            cleanupLoading.value = true;
            try {
                if (!use_real_data.value) {
                    await new Promise(resolve => setTimeout(resolve, 800));
                    dummyLogs.value = dummyLogs.value.filter(l => l.status !== 'processed');
                    logs.value = [...dummyLogs.value]; calculateStats(logs.value);
                    ElMessage.success('Dummy processed logs cleaned up');
                    return;
                }
                const params = new URLSearchParams({ action: 'ccspmailer_admin_action', admin_action: 'cleanup_processed_email_provider_webhook_logs', nonce: ccspmailer_admin.nonce });
                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', { method: 'POST', body: params });
                const data = await response.json();
                if (data.success) { ElMessage.success(data.data.message || 'Cleanup completed'); fetchWebhookLogs(); }
                else { throw new Error(data.data || 'Failed'); }
            } catch (error) { ElNotification({ title: 'Error', message: error.message, type: 'error', duration: 3000, position: 'bottom-right' }); }
            finally { cleanupLoading.value = false; }
        };

        const handleBulkRetry = async () => {
            bulkRetryLoading.value = true;
            try {
                if (!use_real_data.value) {
                    await new Promise(resolve => setTimeout(resolve, 600));
                    const ids = selectedLogs.value.map(l => l.id);
                    dummyLogs.value.forEach(l => { if(ids.includes(l.id)) { l.status = 'pending'; l.attempts = 0; } });
                    logs.value = [...dummyLogs.value]; calculateStats(logs.value);
                    selectedLogs.value = [];
                    ElMessage.success('Dummy selected events queued for retry');
                    return;
                }
                const ids = selectedLogs.value.map(l => l.id);
                const params = new URLSearchParams({ action: 'ccspmailer_admin_action', admin_action: 'bulk_retry_email_provider_webhook_logs', nonce: ccspmailer_admin.nonce });
                ids.forEach(id => params.append('ids[]', id));
                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', { method: 'POST', body: params });
                const data = await response.json();
                if (data.success) { ElMessage.success(data.data.message || 'Selected events queued'); selectedLogs.value = []; fetchWebhookLogs(); }
                else { throw new Error(data.data || 'Failed'); }
            } catch (error) { ElNotification({ title: 'Error', message: error.message, type: 'error', duration: 3000, position: 'bottom-right' }); }
            finally { bulkRetryLoading.value = false; }
        };

        const handleBulkDelete = async () => {
            try { await ElMessageBox.confirm(`Delete ${selectedLogs.value.length} selected event(s)?`, 'Confirm Bulk Delete', { confirmButtonText: 'Delete', cancelButtonText: 'Cancel', type: 'warning' }); } catch { return; }
            bulkDeleteLoading.value = true;
            try {
                if (!use_real_data.value) {
                    await new Promise(resolve => setTimeout(resolve, 600));
                    const ids = selectedLogs.value.map(l => l.id);
                    dummyLogs.value = dummyLogs.value.filter(l => !ids.includes(l.id));
                    logs.value = [...dummyLogs.value]; calculateStats(logs.value);
                    selectedLogs.value = [];
                    ElMessage.success('Dummy selected events deleted');
                    return;
                }
                const ids = selectedLogs.value.map(l => l.id);
                const params = new URLSearchParams({ action: 'ccspmailer_admin_action', admin_action: 'bulk_delete_email_provider_webhook_logs', nonce: ccspmailer_admin.nonce });
                ids.forEach(id => params.append('ids[]', id));
                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', { method: 'POST', body: params });
                const data = await response.json();
                if (data.success) { ElMessage.success(data.data.message || 'Selected events deleted'); selectedLogs.value = []; fetchWebhookLogs(); }
                else { throw new Error(data.data || 'Failed'); }
            } catch (error) { if (error !== 'cancel' && error.message) ElNotification({ title: 'Error', message: error.message, type: 'error', duration: 3000, position: 'bottom-right' }); }
            finally { bulkDeleteLoading.value = false; }
        };

        const handleExportLogs = async () => {
            exportingLoading.value = true;
            try {
                if (!use_real_data.value) {
                    const dataToExport = logs.value.map(l => ({ id: l.id, provider: l.provider, provider_event_id: l.provider_event_id, event_type: l.event_type, event_category: l.event_category, status: l.status, priority: l.priority, attempts: l.attempts, max_attempts: l.max_attempts, last_error: l.last_error, source_ip: l.source_ip, received_at: l.received_at, processed_at: l.processed_at }));
                    const csv = [Object.keys(dataToExport[0]).join(','), ...dataToExport.map(r => Object.values(r).map(v => `"${String(v || '').replace(/"/g, '""')}"`).join(','))].join('\n');
                    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                    const url = URL.createObjectURL(blob);
                    const link = document.createElement('a'); link.href = url; link.download = `webhook_logs_${new Date().toISOString().split('T')[0]}.csv`; link.click(); URL.revokeObjectURL(url);
                    ElMessage.success('Export completed');
                    return;
                }
                const params = new URLSearchParams({
                    action: 'ccspmailer_admin_action', admin_action: 'export_email_provider_webhook_logs', nonce: ccspmailer_admin.nonce,
                    sort_by: sorting.prop || 'id', sort_order: sorting.order === 'ascending' ? 'asc' : 'desc'
                });
                if (filters.provider) params.append('provider', filters.provider);
                if (filters.event_category) params.append('event_category', filters.event_category);
                if (filters.status) params.append('status', filters.status);
                if (filters.priority !== '' && filters.priority !== null) params.append('priority', filters.priority);
                if (filters.is_processed !== '' && filters.is_processed !== null) params.append('is_processed', filters.is_processed);
                if (filters.search) params.append('search', filters.search);
                if (filters.dateRange && filters.dateRange.length === 2) {
                    params.append('date_from', filters.dateRange[0].toISOString().split('T')[0]);
                    params.append('date_to', filters.dateRange[1].toISOString().split('T')[0]);
                }
                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', { method: 'POST', body: params });
                const blob = await response.blob();
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a'); link.href = url; link.download = `webhook_logs_${new Date().toISOString().split('T')[0]}.csv`; link.click(); URL.revokeObjectURL(url);
                ElMessage.success('Export completed');
            } catch (error) {
                ElNotification({ title: 'Export Error', message: error.message, type: 'error', duration: 3000, position: 'bottom-right' });
            } finally { exportingLoading.value = false; }
        };

        const handleSelectionChange = (val) => { selectedLogs.value = val; };

        // ─── Utility Functions ────────────────────────────────────
        const formatNumber = (num) => num === undefined || num === null ? '0' : num.toLocaleString();
        const formatDate = (dateStr) => { if (!dateStr) return '—'; const d = new Date(dateStr); if (isNaN(d.getTime())) return '—'; return d.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }); };
        const getTimeAgo = (dateStr) => { if (!dateStr) return ''; const now = new Date(); const d = new Date(dateStr); if (isNaN(d.getTime())) return ''; const diff = Math.floor((now - d) / 1000); if (diff < 60) return 'just now'; if (diff < 3600) return Math.floor(diff / 60) + 'm ago'; if (diff < 86400) return Math.floor(diff / 3600) + 'h ago'; if (diff < 2592000) return Math.floor(diff / 86400) + 'd ago'; return Math.floor(diff / 2592000) + 'mo ago'; };
        const truncateText = (text, len = 45) => !text ? '' : text.length > len ? text.substring(0, len) + '...' : text;
        const formatPayload = (payload) => { if (!payload) return ''; try { return JSON.stringify(JSON.parse(payload), null, 2); } catch { return payload; } };
        const copyToClipboard = async (text) => { try { await navigator.clipboard.writeText(text); ElMessage.success('Copied to clipboard'); } catch { const ta = document.createElement('textarea'); ta.value = text; document.body.appendChild(ta); ta.select(); document.execCommand('copy'); document.body.removeChild(ta); ElMessage.success('Copied to clipboard'); } };

        // ─── Provider Helpers ─────────────────────────────────────
        const getProviderIcon = (provider) => { const map = { sendgrid: 'fas fa-paper-plane', mailgun: 'fas fa-rocket', ses: 'fab fa-aws', postmark: 'fas fa-envelope-open-text', emailit: 'fas fa-at', mailtrap: 'fas fa-flask', brevo: 'fas fa-bolt' }; return map[provider] || 'fas fa-server'; };
        const getProviderColor = (provider) => { const map = { sendgrid: '#1a82e2', mailgun: '#c7254e', ses: '#ff9900', postmark: '#5e6d84', emailit: '#8b5cf6', mailtrap: '#22d3ee', brevo: '#00b4d8' }; return map[provider] || '#6b7280'; };

        // ─── Event Type Helpers ───────────────────────────────────
        const getEventTypeIcon = (eventType) => { if (!eventType) return 'fas fa-circle'; const t = eventType.toLowerCase(); if (t.includes('deliver')) return 'fas fa-check-double'; if (t.includes('bounce')) return 'fas fa-exclamation-triangle'; if (t.includes('complaint')) return 'fas fa-flag'; if (t.includes('open')) return 'fas fa-envelope-open'; if (t.includes('click')) return 'fas fa-mouse-pointer'; if (t.includes('send')) return 'fas fa-paper-plane'; if (t.includes('reject')) return 'fas fa-ban'; if (t.includes('defer')) return 'fas fa-pause-circle'; if (t.includes('unsubscribe')) return 'fas fa-user-minus'; if (t.includes('spam')) return 'fas fa-bug'; if (t.includes('process')) return 'fas fa-cog'; if (t.includes('drop')) return 'fas fa-arrow-down'; return 'fas fa-satellite-dish'; };
        const getEventTypeColor = (eventType) => { if (!eventType) return '#6b7280'; const t = eventType.toLowerCase(); if (t.includes('deliver')) return '#10b981'; if (t.includes('bounce')) return '#ef4444'; if (t.includes('complaint')) return '#f59e0b'; if (t.includes('open')) return '#3b82f6'; if (t.includes('click')) return '#8b5cf6'; if (t.includes('send')) return '#0ea5e9'; if (t.includes('reject')) return '#dc2626'; if (t.includes('defer')) return '#d97706'; return '#6b7280'; };

        // ─── Category Helpers ─────────────────────────────────────
        const getCategoryIcon = (cat) => { const map = { email: 'fas fa-envelope', delivery: 'fas fa-check-circle', soft_bounce: 'fas fa-exclamation-triangle', hard_bounce: 'fas fa-exclamation-triangle', bounce: 'fas fa-exclamation-triangle', complaint: 'fas fa-flag', open: 'fas fa-envelope-open', click: 'fas fa-mouse-pointer', subscriber: 'fas fa-user', domain: 'fas fa-globe', template: 'fas fa-file-code', unknown: 'fas fa-question-circle' }; return map[cat] || 'fas fa-question-circle'; };
        const getCategoryTagType = (cat) => { const map = { email: '', delivery: 'success', soft_bounce: 'warning', hard_bounce: 'danger', bounce: 'danger', complaint: 'warning', open: '', click: 'success', subscriber: 'info', domain: 'info', template: '', unknown: 'info' }; return map[cat] || 'info'; };

        // ─── Status Helpers ───────────────────────────────────────
        const getStatusIcon = (status) => { const map = { pending: 'fas fa-hourglass-half', reserved: 'fas fa-lock', processing: 'fas fa-cog fa-spin', processed: 'fas fa-check-circle', failed: 'fas fa-times-circle', ignored: 'fas fa-minus-circle' }; return map[status] || 'fas fa-question-circle'; };
        const getStatusTagType = (status) => { const map = { pending: 'warning', reserved: 'info', processing: '', processed: 'success', failed: 'danger', ignored: 'info' }; return map[status] || 'info'; };

        // ─── Lifecycle ────────────────────────────────────────────
        onMounted(() => { fetchWebhookLogs(); });
        onBeforeUnmount(() => { stopAutoRefresh(); });

        return {
            use_real_data, initialLoading, backgroundLoading, logs, selectedLogs, stats, filters, pagination, sorting, detailDrawer, providerOptions, categoryOptions, payloadViewMode,
            cleanupLoading, retryAllLoading, bulkRetryLoading, bulkDeleteLoading, retryingId, deletingId, exportingLoading,
            columnVisibility, optionalColumns, autoRefresh, autoRefreshInterval, jumpPageInput,
            totalPages, activeFilterCount, statsCards, paginationFrom, paginationTo,normalizeNumericFlag ,normalizeWebhookRow,
            handleRefresh, handleFilterChange, handleSearchDebounced, handleResetFilters, handleViewDetail, handleRetrySingle, handleDeleteSingle, handleRetryFailed, handleCleanupProcessed, handleBulkRetry, handleBulkDelete, handleExportLogs, handleSelectionChange,
            handleSortChange, handlePageChange, handleSizeChange, handleJumpToPage, handleStatCardClick, toggleColumnVisibility, toggleAutoRefresh,
            formatDate, getTimeAgo, truncateText, formatPayload, copyToClipboard, formatNumber,
            getProviderIcon, getProviderColor, getEventTypeIcon, getEventTypeColor, getCategoryIcon, getCategoryTagType, getStatusIcon, getStatusTagType
        };
    }
};


// old legacy way 

// const app = createApp({
//     template: '<EmailProviderWebhookLogs />',
//     components: { EmailProviderWebhookLogs }
// });

// app.use(ElementPlus, { zIndex: 99999 });

// const container = document.getElementById('ccspmailer-emailproviderwh_log-vue-container');
// if (container) {
//     app.mount(container);
// } else {
//     console.error('CRITICAL: Email Provider Webhook Logs Vue container not found!');
// }


// old legacy way 


// new spa way 


export default EmailProviderWebhookLogs;

// Legacy page mounting
const legacyContainer =
    document.getElementById('ccspmailer-emailproviderwh_log-vue-container');

if (legacyContainer) {
    const app = createApp({
        template: '<EmailProviderWebhookLogs />',
        components: { EmailProviderWebhookLogs },
    });

    app.use(ElementPlus, {
        zIndex: 99999,
    });

    app.mount(legacyContainer);
}