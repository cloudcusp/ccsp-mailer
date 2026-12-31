import { ref, reactive, computed, watch, onMounted, onUnmounted, nextTick } from 'vue';
import { ElNotification, ElLoading, ElMessage, ElMessageBox } from 'element-plus';

export default {
    name: 'EmailRecipientPane',

    template: `
        <div class="erp-v2-container">

            <!-- ========== HEADER: Title + Stats ========== -->
            <div class="erp-v2-header">
                <div class="erp-v2-header-row">
                    <div class="erp-v2-header-title">
                        <div>
                            <h3>Audience Builder
                                <el-tag v-if="unsavedChanges" type="warning" class="unsaved-badge" size="small">Unsaved changes</el-tag>
                            </h3>
                            <span class="erp-v2-header-sub">Define who receives this campaign</span>
                        </div>
                    </div>
                    <div class="erp-v2-footer-metrics">
                        <div class="erp-v2-metric-item">
                            <i class="fas fa-envelope-open-text" style="color: var(--cprtdb-primary);"></i>
                            <div><span>Est. Opens</span><strong>{{ formatNumber(estimatedMetrics.opens) }} ({{ estimatedMetrics.open_rate }}%)</strong></div>
                        </div>
                        <div class="erp-v2-metric-item">
                            <i class="fas fa-mouse-pointer" style="color: var(--cprtdb-success);"></i>
                            <div><span>Est. Clicks</span><strong>{{ formatNumber(estimatedMetrics.clicks) }} ({{ estimatedMetrics.click_rate }}%)</strong></div>
                        </div>
                        <div class="erp-v2-metric-item">
                            <i class="fas fa-exclamation-triangle" style="color: var(--cprtdb-danger);"></i>
                            <div><span>Est. Bounces</span><strong>{{ formatNumber(estimatedMetrics.bounces) }} ({{ estimatedMetrics.bounce_rate }}%)</strong></div>
                        </div>
                    </div>
                    <div class="erp-v2-header-actions">
                        <div class="erp-v2-header-badge" v-if="stats.total_available > 0">
                            <i class="fas fa-database"></i>
                            <span>{{ formatNumber(stats.total_available) }} in database</span>
                        </div>
                        <el-tooltip content="Recalculate audience based on current filters" placement="top">
                            <el-button type="primary" warning size="small" @click="recalculateAudience" :loading="loading.stats">
                                <i class="fas fa-sync-alt" v-if="!loading.stats"></i> Recalculate
                            </el-button>
                        </el-tooltip>
                    </div>
                </div>

                <!-- Stats Bar -->
                <div class="erp-v2-stats-bar">
                    <div class="erp-v2-stat-item">
                        <el-tooltip content="Total number of subscribers in your entire database before any filters are applied." placement="bottom">
                            <div class="erp-v2-stat-icon" style="background: var(--cprtdb-primary-light); color: var(--cprtdb-primary);"><i class="fas fa-users"></i></div>
                        </el-tooltip>
                        <div class="erp-v2-stat-info">
                            <span class="erp-v2-stat-label">Total</span>
                            <span class="erp-v2-stat-value">{{ formatNumber(stats.total_available) }}</span>
                        </div>
                    </div>
                    <div class="erp-v2-stat-item">
                        <el-tooltip content="Number of subscribers who are currently active and not blocked." placement="bottom">
                            <div class="erp-v2-stat-icon" style="background: var(--cprtdb-info-light); color: var(--cprtdb-info);"><i class="fas fa-user-check"></i></div>
                        </el-tooltip>
                        <div class="erp-v2-stat-info">
                            <span class="erp-v2-stat-label">Active</span>
                            <span class="erp-v2-stat-value" style="color: var(--cprtdb-info);">{{ formatNumber(stats.active) }}</span>
                        </div>
                    </div>
                    <div class="erp-v2-stat-item">
                        <el-tooltip content="Number of subscribers who match your inclusion rules." placement="bottom">
                            <div class="erp-v2-stat-icon" style="background: var(--cprtdb-success-light); color: var(--cprtdb-success);"><i class="fas fa-plus-circle"></i></div>
                        </el-tooltip>
                        <div class="erp-v2-stat-info">
                            <span class="erp-v2-stat-label">Matched</span>
                            <span class="erp-v2-stat-value" style="color: var(--cprtdb-success);">{{ formatNumber(stats.included) }}</span>
                        </div>
                    </div>
                    <div class="erp-v2-stat-item">
                        <el-tooltip content="Number of subscribers actively blocked by your exclusion rules." placement="bottom">
                            <div class="erp-v2-stat-icon" style="background: var(--cprtdb-danger-light); color: var(--cprtdb-danger);"><i class="fas fa-minus-circle"></i></div>
                        </el-tooltip>
                        <div class="erp-v2-stat-info">
                            <span class="erp-v2-stat-label">Excluded</span>
                            <span class="erp-v2-stat-value" style="color: var(--cprtdb-danger);">{{ formatNumber(stats.excluded) }}</span>
                        </div>
                    </div>
                    <div class="erp-v2-stat-item" v-if="follow_preferences">
                        <el-tooltip content="Number of subscribers filtered out due to their user preferences." placement="bottom">
                            <div class="erp-v2-stat-icon" style="background: var(--cprtdb-warning-light); color: var(--cprtdb-warning);"><i class="fas fa-filter"></i></div>
                        </el-tooltip>
                        <div class="erp-v2-stat-info">
                            <span class="erp-v2-stat-label">Pref Filtered</span>
                            <span class="erp-v2-stat-value" style="color: var(--cprtdb-warning);">{{ formatNumber(stats.pref_filtered) }}</span>
                        </div>
                    </div>
                    <div class="erp-v2-stat-item highlight">
                        <el-tooltip content="The exact number of emails that will be sent out for this campaign." placement="bottom">
                            <div class="erp-v2-stat-icon" style="background: var(--cprtdb-primary-light); color: var(--cprtdb-text-primary);"><i class="fas fa-bullseye"></i></div>
                        </el-tooltip>
                        <div class="erp-v2-stat-info">
                            <span class="erp-v2-stat-label">Final Audience</span>
                            <span class="erp-v2-stat-value" style="color: var(--cprtdb-text-primary);">{{ formatNumber(stats.final_count) }}</span>
                        </div>
                    </div>
                    <div class="erp-v2-stat-item">
                        <div class="erp-v2-stat-icon" style="background: var(--cprtdb-info-light); color: var(--cprtdb-text-primary);"><i class="fas fa-percentage"></i></div>
                        <div class="erp-v2-stat-info">
                            <span class="erp-v2-stat-label">Coverage</span>
                            <span class="erp-v2-stat-value">{{ stats.percentage }}%</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========== MAIN BODY ========== -->
            <div class="erp-v2-body">

                <!-- LEFT: Tabs + Content -->
                <div class="erp-v2-main">
                    <el-tabs v-model="activeTab" type="card" class="erp-v2-tabs" @tab-change="handleTabChange">

                        <!-- ===== TAB 1: Lists & Tags (REDESIGNED) ===== -->
                        <el-tab-pane name="lists_tags">
                            <template #label>
                                <el-badge :value="listsTagsCount" :hidden="activeTab !== 'lists_tags' || listsTagsCount === 0" class="erp-v2-tab-badge">
                                    <span class="erp-v2-tab-label"><i class="fas fa-layer-group"></i> <span class="erp-v2-tab-text">Lists &amp; Tags</span></span>
                                </el-badge>
                            </template>
                            <div class="erp-v2-tab-content" v-loading="loading.lists_tags">
                                <div class="erp-v2-tab-summary-bar">
                                    <div class="erp-v2-tab-summary-item include">
                                        <i class="fas fa-user-plus"></i>
                                        <span>Matched (Lists & Tags):</span>
                                        <strong>{{ formatNumber(listsTagsSummary.included) }}</strong>
                                    </div>
                                    <div class="erp-v2-tab-summary-item exclude">
                                        <i class="fas fa-user-minus"></i>
                                        <span>Excluded (Lists & Tags):</span>
                                        <strong>{{ formatNumber(listsTagsSummary.excluded) }}</strong>
                                    </div>
                                </div>

                                <div class="erp-v2-logic-hint">
                                    <i class="fas fa-info-circle"></i>
                                    <span>Three independent categories (Lists, Tags, Companies) are combined with <strong>AND</strong>. Within each, Include &amp; Exclude sections are evaluated independently then combined as <strong>(Include) AND NOT (Exclude)</strong>.</span>
                                </div>

                                <!-- ===== LISTS CATEGORY ===== -->
                                <div class="erp-v2-category-card">
                                    <div class="erp-v2-category-header">
                                        <div class="erp-v2-category-title">
                                            <i class="fas fa-list" style="color: var(--cprtdb-primary);"></i>
                                            <h4>Lists</h4>
                                            <erp-tooltip content="Filter contacts based on which subscriber lists they belong to."></erp-tooltip>
                                        </div>
                                        <div class="erp-v2-category-count">
                                            <span>{{ filters.lists_tags.lists.include.items.length + filters.lists_tags.lists.exclude.items.length }} selected</span>
                                        </div>
                                    </div>
                                    <div class="erp-v2-category-body">
                                        <!-- Include -->
                                        <div class="erp-v2-rule-row include">
                                            <div class="erp-v2-rule-label">
                                                <i class="fas fa-check-circle" style="color: var(--cprtdb-success);"></i>
                                                <span>Include</span>
                                                <erp-tooltip content="Contacts must satisfy this Include rule to be eligible. Empty = ignored."></erp-tooltip>
                                            </div>
                                            <div class="erp-v2-rule-controls">
                                                <el-select v-model="filters.lists_tags.lists.include.operator" size="small" style="width: 110px;" @change="handleFiltersChange">
                                                    <el-option label="Any Of" value="any"></el-option>
                                                    <el-option label="All Of" value="all"></el-option>
                                                </el-select>
                                                <el-select v-model="filters.lists_tags.lists.include.items" multiple placeholder="Select lists to include..." filterable clearable collapse-tags size="small" style="flex:1;" @change="handleFiltersChange">
                                                    <el-option v-for="list in availableLists" :key="list.id" :label="list.name" :value="list.id"></el-option>
                                                </el-select>
                                            </div>
                                        </div>
                                        <!-- Exclude -->
                                        <div class="erp-v2-rule-row exclude">
                                            <div class="erp-v2-rule-label">
                                                <i class="fas fa-times-circle" style="color: var(--cprtdb-danger);"></i>
                                                <span>Exclude</span>
                                                <erp-tooltip content="Contacts matching this rule are removed. Empty = ignored."></erp-tooltip>
                                            </div>
                                            <div class="erp-v2-rule-controls">
                                                <el-select v-model="filters.lists_tags.lists.exclude.operator" size="small" style="width: 110px;" @change="handleFiltersChange">
                                                    <el-option label="Any Of" value="any"></el-option>
                                                    <el-option label="All Of" value="all"></el-option>
                                                </el-select>
                                                <el-select v-model="filters.lists_tags.lists.exclude.items" multiple placeholder="Select lists to exclude..." filterable clearable collapse-tags size="small" style="flex:1;" @change="handleFiltersChange">
                                                    <el-option v-for="list in availableLists" :key="list.id" :label="list.name" :value="list.id"></el-option>
                                                </el-select>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- ===== TAGS CATEGORY ===== -->
                                <div class="erp-v2-category-card">
                                    <div class="erp-v2-category-header">
                                        <div class="erp-v2-category-title">
                                            <i class="fas fa-tag" style="color: var(--cprtdb-purple);"></i>
                                            <h4>Tags</h4>
                                            <erp-tooltip content="Filter contacts based on which tags are assigned to them."></erp-tooltip>
                                        </div>
                                        <div class="erp-v2-category-count">
                                            <span>{{ filters.lists_tags.tags.include.items.length + filters.lists_tags.tags.exclude.items.length }} selected</span>
                                        </div>
                                    </div>
                                    <div class="erp-v2-category-body">
                                        <div class="erp-v2-rule-row include">
                                            <div class="erp-v2-rule-label">
                                                <i class="fas fa-check-circle" style="color: var(--cprtdb-success);"></i>
                                                <span>Include</span>
                                                <erp-tooltip content="Contacts must satisfy this Include rule to be eligible."></erp-tooltip>
                                            </div>
                                            <div class="erp-v2-rule-controls">
                                                <el-select v-model="filters.lists_tags.tags.include.operator" size="small" style="width: 110px;" @change="handleFiltersChange">
                                                    <el-option label="Any Of" value="any"></el-option>
                                                    <el-option label="All Of" value="all"></el-option>
                                                </el-select>
                                                <el-select v-model="filters.lists_tags.tags.include.items" multiple placeholder="Select tags to include..." filterable clearable collapse-tags size="small" style="flex:1;" @change="handleFiltersChange">
                                                    <el-option v-for="tag in availableTags" :key="tag.id" :label="tag.name" :value="tag.id"></el-option>
                                                </el-select>
                                            </div>
                                        </div>
                                        <div class="erp-v2-rule-row exclude">
                                            <div class="erp-v2-rule-label">
                                                <i class="fas fa-times-circle" style="color: var(--cprtdb-danger);"></i>
                                                <span>Exclude</span>
                                                <erp-tooltip content="Contacts matching this rule are removed."></erp-tooltip>
                                            </div>
                                            <div class="erp-v2-rule-controls">
                                                <el-select v-model="filters.lists_tags.tags.exclude.operator" size="small" style="width: 110px;" @change="handleFiltersChange">
                                                    <el-option label="Any Of" value="any"></el-option>
                                                    <el-option label="All Of" value="all"></el-option>
                                                </el-select>
                                                <el-select v-model="filters.lists_tags.tags.exclude.items" multiple placeholder="Select tags to exclude..." filterable clearable collapse-tags size="small" style="flex:1;" @change="handleFiltersChange">
                                                    <el-option v-for="tag in availableTags" :key="tag.id" :label="tag.name" :value="tag.id"></el-option>
                                                </el-select>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- ===== COMPANIES CATEGORY ===== -->
                                <div class="erp-v2-category-card">
                                    <div class="erp-v2-category-header">
                                        <div class="erp-v2-category-title">
                                            <i class="fas fa-building" style="color: var(--cprtdb-info);"></i>
                                            <h4>Companies</h4>
                                            <erp-tooltip content="Filter contacts based on which company they belong to."></erp-tooltip>
                                        </div>
                                        <div class="erp-v2-category-count">
                                            <span>{{ filters.lists_tags.companies.include.items.length + filters.lists_tags.companies.exclude.items.length }} selected</span>
                                        </div>
                                    </div>
                                    <div class="erp-v2-category-body">
                                        <div class="erp-v2-rule-row include">
                                            <div class="erp-v2-rule-label">
                                                <i class="fas fa-check-circle" style="color: var(--cprtdb-success);"></i>
                                                <span>Include</span>
                                                <erp-tooltip content="Contacts must satisfy this Include rule to be eligible."></erp-tooltip>
                                            </div>
                                            <div class="erp-v2-rule-controls">
                                                <el-select v-model="filters.lists_tags.companies.include.operator" size="small" style="width: 110px;" @change="handleFiltersChange">
                                                    <el-option label="Any Of" value="any"></el-option>
                                                    <el-option label="All Of" value="all"></el-option>
                                                </el-select>
                                                <el-select v-model="filters.lists_tags.companies.include.items" multiple placeholder="Select companies to include..." filterable clearable collapse-tags size="small" style="flex:1;" @change="handleFiltersChange">
                                                    <el-option v-for="company in availableCompanies" :key="company.id" :label="company.name" :value="company.id"></el-option>
                                                </el-select>
                                            </div>
                                        </div>
                                        <div class="erp-v2-rule-row exclude">
                                            <div class="erp-v2-rule-label">
                                                <i class="fas fa-times-circle" style="color: var(--cprtdb-danger);"></i>
                                                <span>Exclude</span>
                                                <erp-tooltip content="Contacts matching this rule are removed."></erp-tooltip>
                                            </div>
                                            <div class="erp-v2-rule-controls">
                                                <el-select v-model="filters.lists_tags.companies.exclude.operator" size="small" style="width: 110px;" @change="handleFiltersChange">
                                                    <el-option label="Any Of" value="any"></el-option>
                                                    <el-option label="All Of" value="all"></el-option>
                                                </el-select>
                                                <el-select v-model="filters.lists_tags.companies.exclude.items" multiple placeholder="Select companies to exclude..." filterable clearable collapse-tags size="small" style="flex:1;" @change="handleFiltersChange">
                                                    <el-option v-for="company in availableCompanies" :key="company.id" :label="company.name" :value="company.id"></el-option>
                                                </el-select>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Clear All -->
                                <div class="erp-v2-category-actions">
                                    <el-button size="small" plain @click="clearListsTags"><i class="fas fa-eraser"></i> Clear All Lists/Tags/Companies</el-button>
                                </div>
                            </div>
                        </el-tab-pane>

                        <!-- ===== TAB 2: Segments ===== -->
                        <el-tab-pane name="segments">
                            <template #label>
                                <el-badge :value="filters.segment_ids.length" :hidden="activeTab !== 'segments' || filters.segment_ids.length === 0" class="erp-v2-tab-badge">
                                    <span class="erp-v2-tab-label"><i class="fas fa-chart-pie"></i> <span class="erp-v2-tab-text">Segments</span></span>
                                </el-badge>
                            </template>
                            <div class="erp-v2-tab-content" v-loading="loading.segments">
                                <div class="erp-v2-tab-summary-bar">
                                    <div class="erp-v2-tab-summary-item include">
                                        <i class="fas fa-user-plus"></i>
                                        <span>Matched (Segments):</span>
                                        <strong>{{ formatNumber(segmentsSummary.included) }}</strong>
                                    </div>
                                    <div class="erp-v2-tab-summary-item exclude">
                                        <i class="fas fa-user-minus"></i>
                                        <span>Excluded (Segments):</span>
                                        <strong>{{ formatNumber(segmentsSummary.excluded) }}</strong>
                                    </div>
                                </div>

                                <div class="erp-v2-segment-toolbar">
                                    <el-input v-model="segmentSearch" placeholder="Search segments..." clearable size="default">
                                        <template #prefix><i class="fas fa-search"></i></template>
                                    </el-input>
                                    <el-button size="default" plain @click="filters.segment_ids = []; handleFiltersChange()"><i class="fas fa-times"></i> Clear All</el-button>
                                </div>
                                
                                <div class="erp-v2-segment-controls">
                                    <div class="erp-v2-segment-logic">
                                        <label>Segment Match Logic <erp-tooltip content="OR: Match any segment. AND: Must match all segments."></erp-tooltip></label>
                                        <el-radio-group v-model="segmentState.logic" size="small" @change="handleFiltersChange">
                                            <el-radio-button label="or">Match Any (OR)</el-radio-button>
                                            <el-radio-button label="and">Match All (AND)</el-radio-button>
                                        </el-radio-group>
                                    </div>
                                    <div class="erp-v2-segment-exclude">
                                        <label>Exclude Selected? <erp-tooltip content="If enabled, subscribers in these segments will be blocked."></erp-tooltip></label>
                                        <el-switch v-model="segmentState.exclude" @change="handleFiltersChange" active-color="#ef4444"></el-switch>
                                    </div>
                                </div>

                                <div class="erp-v2-segment-summary" v-if="filters.segment_ids.length > 0">
                                    <i class="fas fa-users"></i> 
                                    <span>{{ filters.segment_ids.length }} segments selected</span>
                                    <strong> | Total Matched: {{ formatNumber(totalSegmentSubscribers) }}</strong>
                                </div>

                                <div class="erp-v2-segments-grid">
                                    <div v-for="segment in filteredSegments" :key="segment.id" class="erp-v2-segment-card" :class="{ active: filters.segment_ids.includes(segment.id), excluded: segmentState.exclude }" @click="toggleSegment(segment.id)">
                                        <div class="erp-v2-segment-card-top">
                                            <div class="erp-v2-segment-icon"><i class="fas fa-chart-pie"></i></div>
                                            <div class="erp-v2-segment-meta">
                                                <h5 class="erp-v2-segment-name">{{ segment.name }}</h5>
                                                <p class="erp-v2-segment-desc">{{ segment.description || 'No description' }}</p>
                                            </div>
                                            <div class="erp-v2-segment-check" :class="{ checked: filters.segment_ids.includes(segment.id) }"><i class="fas fa-check"></i></div>
                                        </div>
                                        <div class="erp-v2-segment-card-bottom">
                                            <span class="erp-v2-segment-info"><i class="fas fa-user-check"></i> {{ formatNumber(segment.subscriber_count) }}</span>
                                            <span class="erp-v2-segment-date"><i class="far fa-clock"></i> {{ segment.last_updated || 'N/A' }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </el-tab-pane>

                        <!-- ===== TAB 3: Subscription Status ===== -->
                        <el-tab-pane name="subscription">
                            <template #label>
                                <el-badge :value="subscriptionStatus.statuses.length" :hidden="activeTab !== 'subscription' || subscriptionStatus.statuses.length === 0" class="erp-v2-tab-badge">
                                    <span class="erp-v2-tab-label"><i class="fas fa-heartbeat"></i> <span class="erp-v2-tab-text">Sub Status</span></span>
                                </el-badge>
                            </template>
                            <div class="erp-v2-tab-content">
                                <div class="erp-v2-tab-summary-bar">
                                    <div class="erp-v2-tab-summary-item include">
                                        <i class="fas fa-user-plus"></i>
                                        <span>Matched (Sub Status):</span>
                                        <strong>{{ formatNumber(subscriptionSummary.included) }}</strong>
                                    </div>
                                    <div class="erp-v2-tab-summary-item exclude">
                                        <i class="fas fa-user-minus"></i>
                                        <span>Excluded (Sub Status):</span>
                                        <strong>{{ formatNumber(subscriptionSummary.excluded) }}</strong>
                                    </div>
                                </div>

                                <h4 class="erp-v2-section-title primary"><i class="fas fa-filter"></i> Filter by Subscription Status <erp-tooltip content="Select which statuses to include. Bounced/Complained should usually be excluded."></erp-tooltip></h4>
                                <div class="erp-v2-status-grid">
                                    <div v-for="status in subscriptionStatuses" :key="status.id" class="erp-v2-status-card" :class="{ active: subscriptionStatus.statuses.includes(status.id) }" @click="toggleStatus(status.id)">
                                        <div class="erp-v2-status-icon" :style="{ background: status.color + '22', color: status.color }"><i :class="'fas ' + status.icon"></i></div>
                                        <div class="erp-v2-status-info">
                                            <span class="erp-v2-status-name">{{ status.name }}</span>
                                            <span class="erp-v2-status-count">{{ formatNumber(status.count) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </el-tab-pane>

                        <!-- ===== TAB 4: Engagement ===== -->
                        <el-tab-pane name="engagement">
                            <template #label>
                                <el-badge :value="engagementCount" :hidden="activeTab !== 'engagement' || engagementCount === 0" class="erp-v2-tab-badge">
                                    <span class="erp-v2-tab-label"><i class="fas fa-fire"></i> <span class="erp-v2-tab-text">Engagement</span></span>
                                </el-badge>
                            </template>
                            <div class="erp-v2-tab-content">
                                <div class="erp-v2-tab-summary-bar">
                                    <div class="erp-v2-tab-summary-item include">
                                        <i class="fas fa-user-plus"></i>
                                        <span>Matched (Engagement):</span>
                                        <strong>{{ formatNumber(engagementSummary.included) }}</strong>
                                    </div>
                                    <div class="erp-v2-tab-summary-item exclude">
                                        <i class="fas fa-user-minus"></i>
                                        <span>Excluded (Engagement):</span>
                                        <strong>{{ formatNumber(engagementSummary.excluded) }}</strong>
                                    </div>
                                </div>
                                
                                <div class="erp-v2-engage-card" v-for="(eng, key) in engagementConfig" :key="key">
                                    <div class="erp-v2-engage-header">
                                        <h4><i :class="eng.icon"></i> {{ eng.title }} <erp-tooltip :content="eng.tooltip || 'Enable to filter by this engagement metric.'"></erp-tooltip></h4>
                                        <el-switch v-model="engagement[key].enabled" @change="handleFiltersChange" :active-color="eng.color"></el-switch>
                                    </div>
                                    <div class="erp-v2-engage-body" v-if="engagement[key].enabled">
                                        <span v-if="eng.prefix">{{ eng.prefix }}</span>
                                        <el-input-number v-model="engagement[key].value" :min="1" size="small" controls-position="right" @change="handleFiltersChange" style="width: 80px;"></el-input-number>
                                        <el-select v-model="engagement[key].unit" size="small" @change="handleFiltersChange" style="width: 100px;">
                                            <el-option label="Days" value="days"></el-option>
                                            <el-option label="Weeks" value="weeks"></el-option>
                                            <el-option label="Months" value="months"></el-option>
                                        </el-select>
                                        <span v-if="eng.suffix">{{ eng.suffix }}</span>
                                    </div>
                                </div>

                                <div class="erp-v2-engage-card">
                                    <div class="erp-v2-engage-header">
                                        <h4><i class="fas fa-star"></i> Engagement Score <erp-tooltip content="Filter contacts based on their calculated engagement score (0-100)."></erp-tooltip></h4>
                                        <el-switch v-model="engagement.score_min.enabled" @change="handleFiltersChange" active-color="#f59e0b"></el-switch>
                                    </div>
                                    <div class="erp-v2-engage-body" v-if="engagement.score_min.enabled">
                                        <el-slider v-model="engagement.score_min.value" :min="0" :max="100" :step="5" @change="handleFiltersChange" :marks="{ 0: 'Low', 50: 'Med', 100: 'High' }" />
                                    </div>
                                </div>
                            </div>
                        </el-tab-pane>

                        <!-- ===== TAB 5: Advanced Filters ===== -->
                        <el-tab-pane name="advanced">
                            <template #label>
                                <el-badge :value="advancedCount" :hidden="activeTab !== 'advanced' || advancedCount === 0" class="erp-v2-tab-badge">
                                    <span class="erp-v2-tab-label"><i class="fas fa-sliders-h"></i> <span class="erp-v2-tab-text">Advanced</span></span>
                                </el-badge>
                            </template>
                            <div class="erp-v2-tab-content">
                                <div class="erp-v2-tab-summary-bar">
                                    <div class="erp-v2-tab-summary-item include">
                                        <i class="fas fa-user-plus"></i>
                                        <span>Matched (Advanced):</span>
                                        <strong>{{ formatNumber(advancedSummary.included) }}</strong>
                                    </div>
                                    <div class="erp-v2-tab-summary-item exclude">
                                        <i class="fas fa-user-minus"></i>
                                        <span>Excluded (Advanced):</span>
                                        <strong>{{ formatNumber(advancedSummary.excluded) }}</strong>
                                    </div>
                                </div>

                                <div class="erp-v2-grid">
                                    <div class="erp-v2-col">
                                        <div class="erp-v2-field">
                                            <label><i class="fas fa-user-tag"></i> Contact Type <erp-tooltip content="Filter by the contact's lifecycle stage."></erp-tooltip></label>
                                            <el-select v-model="advancedFilter.contact_type" multiple placeholder="Any Type" filterable clearable collapse-tags size="default" @change="handleFiltersChange">
                                                <el-option v-for="opt in availableContactTypes" :key="opt.value" :label="opt.label" :value="opt.value"></el-option>
                                            </el-select>
                                        </div>
                                        <div class="erp-v2-field">
                                            <label><i class="fas fa-globe"></i> Country <erp-tooltip content="Filter by contact's country."></erp-tooltip></label>
                                            <el-select v-model="advancedFilter.country" multiple placeholder="Any Country" filterable clearable collapse-tags size="default" @change="handleFiltersChange">
                                                <el-option v-for="opt in availableCountries" :key="opt.value" :label="opt.label" :value="opt.value"></el-option>
                                            </el-select>
                                        </div>
                                        <div class="erp-v2-field">
                                            <label><i class="fas fa-language"></i> Language <erp-tooltip content="Filter by the preferred language of the contact."></erp-tooltip></label>
                                            <el-select v-model="advancedFilter.language" multiple placeholder="Any Language" filterable clearable collapse-tags size="default" @change="handleFiltersChange">
                                                <el-option v-for="opt in availableLanguages" :key="opt.value" :label="opt.label" :value="opt.value"></el-option>
                                            </el-select>
                                        </div>
                                        <div class="erp-v2-field">
                                            <label><i class="fas fa-download"></i> Acquisition Source <erp-tooltip content="How the contact was added to your database."></erp-tooltip></label>
                                            <el-select v-model="advancedFilter.source" multiple placeholder="Any Source" filterable clearable collapse-tags size="default" @change="handleFiltersChange">
                                                <el-option v-for="opt in availableSources" :key="opt.value" :label="opt.label" :value="opt.value"></el-option>
                                            </el-select>
                                        </div>
                                    </div>
                                    <div class="erp-v2-col">
                                        <div class="erp-v2-field">
                                            <label><i class="fas fa-calendar-alt"></i> Date Added <erp-tooltip content="Filter by the date the contact subscribed."></erp-tooltip></label>
                                            <el-date-picker v-model="advancedFilter.date_added_range" type="daterange" range-separator="→" start-placeholder="Start" end-placeholder="End" size="default" @change="handleFiltersChange" style="width: 95%;" value-format="YYYY-MM-DD" />
                                        </div>
                                        <div class="erp-v2-field">
                                            <label><i class="fas fa-at"></i> Email Domain <erp-tooltip content="Filter by specific email domains (e.g., gmail.com)."></erp-tooltip></label>
                                            <el-select v-model="advancedFilter.email_domain" multiple placeholder="Select domains..." filterable clearable collapse-tags size="default" @change="handleFiltersChange">
                                                <el-option v-for="opt in availableDomains" :key="opt" :label="opt" :value="opt"></el-option>
                                            </el-select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </el-tab-pane>

                    </el-tabs>
                </div>

                <!-- RIGHT: Preferences + Breakdown + Preview -->
                <div class="erp-v2-sidebar">
                    
                    <!-- Secondary Filter: User Preferences -->
                    <div class="erp-v2-pref-sidebar">
                        <div class="erp-v2-pref-toggle-header" :class="{ active: follow_preferences }">
                            <div class="erp-v2-pref-toggle-info">
                                <i class="fas fa-sliders-h"></i>
                                <div>
                                    <strong>Follow User Preferences</strong>
                                    <p>Apply as a second-degree filter</p>
                                </div>
                            </div>
                            <el-switch v-model="follow_preferences" @change="handleFiltersChange" active-color="#3b82f6" />
                        </div>

                        <transition name="erp-slide-down">
                            <div class="erp-v2-pref-settings" v-if="follow_preferences">
                                <div class="erp-v2-pref-control" v-for="(conf, key) in preferenceConfig" :key="key">
                                    <div class="erp-v2-pref-control-head">
                                        <label>{{ conf.label }} <erp-tooltip :content="conf.tooltip"></erp-tooltip></label>
                                        <div class="erp-v2-pref-actions">
                                            <el-button text size="small" @click="selectAllPref(key)">Select All</el-button>
                                            <el-button text size="small" @click="deselectAllPref(key)">Clear</el-button>
                                        </div>
                                    </div>
                                    <el-select v-model="preferences[key]" multiple placeholder="Select..." filterable clearable collapse-tags size="small" @change="handleFiltersChange" style="width: 100%;">
                                        <el-option
                                            v-for="opt in conf.options"
                                            :key="typeof opt === 'string' ? opt : (opt.value || opt.slug || opt.id)"
                                            :label="typeof opt === 'string' ? opt : (opt.label || opt.display_name || opt.slug)"
                                            :value="typeof opt === 'string' ? opt : (opt.value || opt.slug || opt.id)"
                                        ></el-option>
                                    </el-select>
                                </div>

                                <div class="erp-v2-pref-control">
                                    <label>Match Mode <erp-tooltip content="ANY: Has at least one. ALL: Has all selected. NONE: Does not have selected."></erp-tooltip></label>
                                    <el-radio-group v-model="preferences.match_mode" size="small" @change="handleFiltersChange" style="width: 100%;">
                                        <el-radio-button label="any">Match Any</el-radio-button>
                                        <el-radio-button label="all">Match All</el-radio-button>
                                        <el-radio-button label="none">Do Not Match</el-radio-button>
                                    </el-radio-group>
                                </div>

                                <div class="erp-v2-pref-control">
                                    <label>Missing Preference Handling <erp-tooltip content="What to do with users who haven't set any preferences."></erp-tooltip></label>
                                    <el-select v-model="preferences.missing_handling" size="small" @change="handleFiltersChange" style="width: 100%;">
                                        <el-option label="Include Them" value="include"></el-option>
                                        <el-option label="Exclude Them" value="exclude"></el-option>
                                    </el-select>
                                </div>
                            </div>
                        </transition>
                    </div>

                    <!-- Audience Breakdown (Context-Aware) -->
                    <div class="erp-v2-breakdown">
                        <h4 class="erp-v2-sidebar-title">
                            <i class="fas fa-chart-bar"></i> 
                            Audience Breakdown
                            <span class="erp-v2-breakdown-tag">{{ activeTabLabel }}</span>
                        </h4>
                        <div class="erp-v2-breakdown-list">
                            <!-- Lists & Tags breakdown -->
                            <template v-if="activeTab === 'lists_tags'">
                                <div class="erp-v2-breakdown-item">
                                    <el-tooltip content="Lists selected for inclusion." placement="right">
                                        <span class="erp-v2-breakdown-label"><i class="fas fa-list" style="color:var(--cprtdb-primary);"></i> Lists Included</span>
                                    </el-tooltip>
                                    <span class="erp-v2-breakdown-value">{{ filters.lists_tags.lists.include.items.length }}</span>
                                </div>
                                <div class="erp-v2-breakdown-item">
                                    <el-tooltip content="Lists selected for exclusion." placement="right">
                                        <span class="erp-v2-breakdown-label"><i class="fas fa-list" style="color:var(--cprtdb-danger);"></i> Lists Excluded</span>
                                    </el-tooltip>
                                    <span class="erp-v2-breakdown-value">{{ filters.lists_tags.lists.exclude.items.length }}</span>
                                </div>
                                <div class="erp-v2-breakdown-item">
                                    <el-tooltip content="Tags selected for inclusion." placement="right">
                                        <span class="erp-v2-breakdown-label"><i class="fas fa-tag" style="color:var(--cprtdb-purple);"></i> Tags Included</span>
                                    </el-tooltip>
                                    <span class="erp-v2-breakdown-value">{{ filters.lists_tags.tags.include.items.length }}</span>
                                </div>
                                <div class="erp-v2-breakdown-item">
                                    <el-tooltip content="Tags selected for exclusion." placement="right">
                                        <span class="erp-v2-breakdown-label"><i class="fas fa-tag" style="color:var(--cprtdb-danger);"></i> Tags Excluded</span>
                                    </el-tooltip>
                                    <span class="erp-v2-breakdown-value">{{ filters.lists_tags.tags.exclude.items.length }}</span>
                                </div>
                                <div class="erp-v2-breakdown-item">
                                    <el-tooltip content="Companies selected for inclusion." placement="right">
                                        <span class="erp-v2-breakdown-label"><i class="fas fa-building" style="color:var(--cprtdb-info);"></i> Companies Included</span>
                                    </el-tooltip>
                                    <span class="erp-v2-breakdown-value">{{ filters.lists_tags.companies.include.items.length }}</span>
                                </div>
                                <div class="erp-v2-breakdown-item">
                                    <el-tooltip content="Companies selected for exclusion." placement="right">
                                        <span class="erp-v2-breakdown-label"><i class="fas fa-building" style="color:var(--cprtdb-danger);"></i> Companies Excluded</span>
                                    </el-tooltip>
                                    <span class="erp-v2-breakdown-value">{{ filters.lists_tags.companies.exclude.items.length }}</span>
                                </div>
                                <div class="erp-v2-breakdown-item">
                                    <el-tooltip content="Estimated matched subscribers." placement="right">
                                        <span class="erp-v2-breakdown-label"><i class="fas fa-user-check" style="color:var(--cprtdb-success);"></i> Matched</span>
                                    </el-tooltip>
                                    <span class="erp-v2-breakdown-value" style="color:var(--cprtdb-success);">{{ formatNumber(listsTagsSummary.included) }}</span>
                                </div>
                            </template>

                            <!-- Segments breakdown -->
                            <template v-else-if="activeTab === 'segments'">
                                <div class="erp-v2-breakdown-item">
                                    <el-tooltip content="Number of segments selected." placement="right">
                                        <span class="erp-v2-breakdown-label"><i class="fas fa-chart-pie" style="color:var(--cprtdb-primary);"></i> Segments Selected</span>
                                    </el-tooltip>
                                    <span class="erp-v2-breakdown-value">{{ filters.segment_ids.length }}</span>
                                </div>
                                <div class="erp-v2-breakdown-item">
                                    <el-tooltip content="Match logic used." placement="right">
                                        <span class="erp-v2-breakdown-label"><i class="fas fa-code-branch" style="color:var(--cprtdb-info);"></i> Match Logic</span>
                                    </el-tooltip>
                                    <span class="erp-v2-breakdown-value">{{ segmentState.logic.toUpperCase() }}</span>
                                </div>
                                <div class="erp-v2-breakdown-item">
                                    <el-tooltip content="Whether segments are being excluded." placement="right">
                                        <span class="erp-v2-breakdown-label"><i class="fas fa-ban" style="color:var(--cprtdb-danger);"></i> Exclusion Mode</span>
                                    </el-tooltip>
                                    <span class="erp-v2-breakdown-value" :style="{ color: segmentState.exclude ? 'var(--cprtdb-danger)' : 'var(--cprtdb-success)' }">{{ segmentState.exclude ? 'Yes' : 'No' }}</span>
                                </div>
                                <div class="erp-v2-breakdown-item">
                                    <el-tooltip content="Estimated matched subscribers." placement="right">
                                        <span class="erp-v2-breakdown-label"><i class="fas fa-user-check" style="color:var(--cprtdb-success);"></i> Matched</span>
                                    </el-tooltip>
                                    <span class="erp-v2-breakdown-value" style="color:var(--cprtdb-success);">{{ formatNumber(segmentsSummary.included) }}</span>
                                </div>
                            </template>

                            <!-- Subscription Status breakdown -->
                            <template v-else-if="activeTab === 'subscription'">
                                <div class="erp-v2-breakdown-item" v-for="status in subscriptionStatuses" :key="status.id">
                                    <span class="erp-v2-breakdown-label"><i :class="'fas ' + status.icon" :style="{ color: status.color }"></i> {{ status.name }}</span>
                                    <span class="erp-v2-breakdown-value" :style="{ color: subscriptionStatus.statuses.includes(status.id) ? status.color : 'var(--cprtdb-text-muted)' }">{{ formatNumber(status.count) }}</span>
                                </div>
                                <div class="erp-v2-breakdown-item">
                                    <span class="erp-v2-breakdown-label"><i class="fas fa-check-circle" style="color:var(--cprtdb-success);"></i> Selected</span>
                                    <span class="erp-v2-breakdown-value" style="color:var(--cprtdb-success);">{{ formatNumber(subscriptionSummary.included) }}</span>
                                </div>
                            </template>

                            <!-- Engagement breakdown -->
                            <template v-else-if="activeTab === 'engagement'">
                                <div class="erp-v2-breakdown-item" v-for="(eng, key) in engagementConfig" :key="key">
                                    <span class="erp-v2-breakdown-label"><i :class="eng.icon" :style="{ color: eng.color }"></i> {{ eng.title }}</span>
                                    <span class="erp-v2-breakdown-value" :style="{ color: engagement[key].enabled ? eng.color : 'var(--cprtdb-text-muted)' }">
                                        {{ engagement[key].enabled ? engagement[key].value + ' ' + engagement[key].unit : 'Off' }}
                                    </span>
                                </div>
                                <div class="erp-v2-breakdown-item">
                                    <span class="erp-v2-breakdown-label"><i class="fas fa-star" style="color:var(--cprtdb-warning);"></i> Score Min</span>
                                    <span class="erp-v2-breakdown-value" :style="{ color: engagement.score_min.enabled ? 'var(--cprtdb-warning)' : 'var(--cprtdb-text-muted)' }">
                                        {{ engagement.score_min.enabled ? engagement.score_min.value : 'Off' }}
                                    </span>
                                </div>
                            </template>

                            <!-- Advanced breakdown -->
                            <template v-else-if="activeTab === 'advanced'">
                                <div class="erp-v2-breakdown-item">
                                    <span class="erp-v2-breakdown-label"><i class="fas fa-user-tag" style="color:var(--cprtdb-primary);"></i> Contact Types</span>
                                    <span class="erp-v2-breakdown-value">{{ advancedFilter.contact_type.length }}</span>
                                </div>
                                <div class="erp-v2-breakdown-item">
                                    <span class="erp-v2-breakdown-label"><i class="fas fa-globe" style="color:var(--cprtdb-info);"></i> Countries</span>
                                    <span class="erp-v2-breakdown-value">{{ advancedFilter.country.length }}</span>
                                </div>
                                <div class="erp-v2-breakdown-item">
                                    <span class="erp-v2-breakdown-label"><i class="fas fa-language" style="color:var(--cprtdb-purple);"></i> Languages</span>
                                    <span class="erp-v2-breakdown-value">{{ advancedFilter.language.length }}</span>
                                </div>
                                <div class="erp-v2-breakdown-item">
                                    <span class="erp-v2-breakdown-label"><i class="fas fa-download" style="color:var(--cprtdb-warning);"></i> Sources</span>
                                    <span class="erp-v2-breakdown-value">{{ advancedFilter.source.length }}</span>
                                </div>
                                <div class="erp-v2-breakdown-item">
                                    <span class="erp-v2-breakdown-label"><i class="fas fa-at" style="color:var(--cprtdb-danger);"></i> Domains</span>
                                    <span class="erp-v2-breakdown-value">{{ advancedFilter.email_domain.length }}</span>
                                </div>
                                <div class="erp-v2-breakdown-item">
                                    <span class="erp-v2-breakdown-label"><i class="fas fa-calendar-alt" style="color:var(--cprtdb-success);"></i> Date Range</span>
                                    <span class="erp-v2-breakdown-value">{{ advancedFilter.date_added_range ? 'Set' : 'Off' }}</span>
                                </div>
                            </template>

                            <!-- Preference Filter Row (when enabled) -->
                            <template v-if="follow_preferences">
                                <div class="erp-v2-breakdown-divider"></div>
                                <div class="erp-v2-breakdown-item">
                                    <el-tooltip content="Number of subscribers filtered by user preferences." placement="right">
                                        <span class="erp-v2-breakdown-label"><i class="fas fa-filter" style="color:var(--cprtdb-warning);"></i> Pref Filtered</span>
                                    </el-tooltip>
                                    <span class="erp-v2-breakdown-value" style="color:var(--cprtdb-warning);">{{ formatNumber(stats.pref_filtered) }}</span>
                                </div>
                            </template>

                            <div class="erp-v2-breakdown-divider"></div>
                            <div class="erp-v2-breakdown-item total">
                                <span class="erp-v2-breakdown-label"><i class="fas fa-bullseye" style="color:var(--cprtdb-primary);"></i> Final Audience</span>
                                <span class="erp-v2-breakdown-value final">{{ formatNumber(stats.final_count) }}</span>
                            </div>
                        </div>
                        <div class="erp-v2-progress-wrapper">
                            <div class="erp-v2-progress-label">
                                <span><i class="fas fa-percentage"></i> Coverage</span>
                                <strong>{{ stats.percentage }}%</strong>
                            </div>
                            <el-progress :percentage="parseFloat(stats.percentage) || 0" :stroke-width="10" :show-text="false" :color="progressColors" />
                        </div>
                    </div>

                    <!-- Preview Recipients -->
                    <div class="erp-v2-preview">
                        <div class="erp-v2-preview-header">
                            <h4 class="erp-v2-sidebar-title"><i class="fas fa-eye"></i> Preview</h4>
                            <el-button text size="small" @click="loadPreviewRecipients" :loading="loading.preview">
                                <i class="fas fa-sync-alt" v-if="!loading.preview"></i>
                            </el-button>
                        </div>
                        <div class="erp-v2-preview-list" v-loading="loading.preview">
                            <div v-if="previewRecipients.length === 0 && !loading.preview" class="erp-v2-empty-preview">
                                <i class="fas fa-inbox"></i>
                                <p>No preview available</p>
                            </div>
                            <div v-for="r in previewRecipients" :key="r.id || r.email" class="erp-v2-preview-item">
                                <div class="erp-v2-preview-avatar" :style="{ background: getAvatarColor(r.email) }">{{ getInitials(r.name || r.email) }}</div>
                                <div class="erp-v2-preview-info">
                                    <span class="erp-v2-preview-name">{{ r.name || 'Unknown' }}</span>
                                    <span class="erp-v2-preview-email">{{ r.email }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- ========== FOOTER ========== -->
            <div class="erp-v2-footer">
                <div class="erp-v2-footer-left">
                    <el-button @click="handleReset" size="default" plain><i class="fas fa-undo"></i> Reset All</el-button>
                </div>

                <div class="erp-v2-footer-right">
                    <div class="erp-v2-delivery-estimate">
                        <i class="fas fa-paper-plane"></i><strong>{{ formatNumber(stats.final_count) }}</strong><span>recipients</span>
                    </div>
                    <el-button type="primary" @click="handleApply" size="default" round><i class="fas fa-check"></i> Save &amp; Continue</el-button>
                </div>
            </div>
        </div>
    `,

    props: {
        modelValue: {
            type: Object,
            default: () => ({})
        },
        globalVarName: {
            type: String,
            default: 'camp_norm_main_data'
        },
        syncFunctionName: {
            type: String,
            default: 'camp_norm_sync_from_children'
        }
    },

    emits: ['update:modelValue', 'change'],

    setup(props, { emit }) {
const GLOBAL_VAR = props.globalVarName;
        const activeTab = ref('lists_tags');
        const segmentSearch = ref('');
        const follow_preferences = ref(false);

        const loading = reactive({
            lists_tags: false, segments: false, subscription: false, 
            engagement: false, advanced: false, stats: false, preview: false
        });

        const stats = reactive({
            total_available: 0, active: 0, included: 0, excluded: 0, final_count: 0, percentage: 0,
            pref_filtered: 0, suppressed: 0,
            breakdown: { matched_by_lists: 0, matched_by_segments: 0, matched_by_sub_status: 0, matched_by_engagement: 0, matched_by_advanced: 0 }
        });

        // ===== NEW STRUCTURE: lists_tags with operators per category (Lists, Tags, Companies) =====
        const filters = reactive({
            lists_tags: {
                lists: {
                    include: { operator: 'any', items: [] },
                    exclude: { operator: 'any', items: [] }
                },
                tags: {
                    include: { operator: 'any', items: [] },
                    exclude: { operator: 'any', items: [] }
                },
                companies: {
                    include: { operator: 'any', items: [] },
                    exclude: { operator: 'any', items: [] }
                }
            },
            segment_ids: []
        });

        const segmentState = reactive({
            logic: 'or',
            exclude: false
        });

        const preferences = reactive({
            email_categories: [],
            topics_of_interest: [],
            product_interests: [],
            match_mode: 'any',
            missing_handling: 'include'
        });

        const subscriptionStatus = reactive({ statuses: [] });

        const engagement = reactive({
            opens: { enabled: false, value: 30, unit: 'days' },
            clicks: { enabled: false, value: 60, unit: 'days' },
            no_engagement: { enabled: false, value: 90, unit: 'days' },
            last_active: { enabled: false, value: 30, unit: 'days' },
            score_min: { enabled: false, value: 0 }
        });

        const advancedFilter = reactive({
            contact_type: [], country: [], language: [], source: [], date_added_range: null, email_domain: []
        });

        const availableLists = ref([]);
        const availableTags = ref([]);
        const availableCompanies = ref([]);
        const availableSegments = ref([]);
        const subscriptionStatuses = ref([]);
        const availableContactTypes = ref([]);
        const availableCountries = ref([]);
        const availableLanguages = ref([]);
        const availableSources = ref([]);
        const availableDomains = ref([]);
        const previewRecipients = ref([]);

        const unsavedChanges = ref(false);
        let isInitialized = false;

        const preferenceConfig = {
            email_categories: {
                label: 'Email Categories',
                tooltip: 'Types of emails the user opted in for.',
                options: [
                    { label: 'Product Updates', value: 'product_updates' },
                    { label: 'Newsletter', value: 'newsletter' },
                    { label: 'Marketing', value: 'marketing' },
                    { label: 'Announcements', value: 'announcements' }
                ]
            },
            topics_of_interest: {
                label: 'Topics of Interest',
                tooltip: 'Content topics the user prefers.',
                options: [
                    { label: 'AI', value: 'ai' },
                    { label: 'Automation', value: 'automation' },
                    { label: 'Technology', value: 'technology' },
                    { label: 'Marketing', value: 'marketing' }
                ]
            },
            product_interests: {
                label: 'Product Interests',
                tooltip: 'Specific products the user is interested in.',
                options: [
                    { label: 'Core Platform', value: 'core_platform' },
                    { label: 'Integrations', value: 'integrations' },
                    { label: 'API', value: 'api' },
                    { label: 'Analytics', value: 'analytics' }
                ]
            }
        };

        const engagementConfig = {
            opens: { title: 'Email Opened', icon: 'fas fa-envelope-open', color: '#3b82f6', prefix: 'within the last', tooltip: 'Filter contacts who opened an email within the specified timeframe.' },
            clicks: { title: 'Email Clicked', icon: 'fas fa-mouse-pointer', color: '#10b981', prefix: 'within the last', tooltip: 'Filter contacts who clicked a link in an email within the specified timeframe.' },
            no_engagement: { title: 'No Engagement', icon: 'fas fa-bell-slash', color: '#ef4444', prefix: 'for the last', tooltip: 'Filter contacts who have not engaged with any emails for the specified timeframe.' },
            last_active: { title: 'Last Active', icon: 'fas fa-history', color: '#0ea5e9', prefix: 'within the last', tooltip: 'Filter contacts based on their last activity date.' }
        };

        const progressColors = [
            { color: '#ef4444', percentage: 10 }, { color: '#f59e0b', percentage: 30 },
            { color: '#3b82f6', percentage: 70 }, { color: '#10b981', percentage: 100 }
        ];

        // ========== COMPUTED ==========
        const listsTagsCount = computed(() => {
            const lt = filters.lists_tags;
            return lt.lists.include.items.length + lt.lists.exclude.items.length
                 + lt.tags.include.items.length + lt.tags.exclude.items.length
                 + lt.companies.include.items.length + lt.companies.exclude.items.length;
        });

        const engagementCount = computed(() => Object.values(engagement).filter(e => e.enabled).length);
        const advancedCount = computed(() => advancedFilter.contact_type.length + advancedFilter.country.length + advancedFilter.language.length + advancedFilter.source.length + (advancedFilter.date_added_range ? 1 : 0) + (advancedFilter.email_domain.length ? 1 : 0));
        const totalSegmentSubscribers = computed(() => availableSegments.value.filter(s => filters.segment_ids.includes(s.id)).reduce((sum, s) => sum + s.subscriber_count, 0));

        const activeTabLabel = computed(() => {
            const map = { lists_tags: 'Lists & Tags', segments: 'Segments', subscription: 'Sub Status', engagement: 'Engagement', advanced: 'Advanced' };
            return map[activeTab.value] || '';
        });

        const filteredSegments = computed(() => {
            if (!segmentSearch.value) return availableSegments.value;
            const search = segmentSearch.value.toLowerCase();
            return availableSegments.value.filter(s => (s.name && s.name.toLowerCase().includes(search)) || (s.description && s.description.toLowerCase().includes(search)));
        });

        const listsTagsSummary = computed(() => {
            const lt = filters.lists_tags;
            let included = 0, excluded = 0;
            const calcCat = (cat, source) => {
                if (cat.include.items.length) {
                    included += cat.include.items.reduce((acc, id) => {
                        const item = source.value.find(x => x.id === id);
                        return acc + (item?.subscriber_count || 0);
                    }, 0);
                }
                if (cat.exclude.items.length) {
                    excluded += cat.exclude.items.reduce((acc, id) => {
                        const item = source.value.find(x => x.id === id);
                        return acc + (item?.subscriber_count || 0);
                    }, 0);
                }
            };
            calcCat(lt.lists, availableLists);
            calcCat(lt.tags, availableTags);
            calcCat(lt.companies, availableCompanies);
            return { included, excluded };
        });

        const segmentsSummary = computed(() => {
            if (filters.segment_ids.length === 0) return { included: 0, excluded: 0 };
            const inc = totalSegmentSubscribers.value || 0;
            const exc = segmentState.exclude ? inc : 0;
            return { included: inc, excluded: exc };
        });

        const subscriptionSummary = computed(() => {
            if (subscriptionStatus.statuses.length === 0) return { included: 0, excluded: 0 };
            let included = 0, excluded = 0;
            subscriptionStatuses.value.forEach(s => {
                if (subscriptionStatus.statuses.includes(s.id)) included += s.count || 0;
                else excluded += s.count || 0;
            });
            return { included, excluded };
        });

        const engagementSummary = computed(() => {
            const isFiltered = Object.values(engagement).some(e => e.enabled);
            if (!isFiltered) return { included: 0, excluded: 0 };
            return { included: stats.included || 0, excluded: stats.excluded || 0 };
        });

        const advancedSummary = computed(() => {
            const isFiltered = advancedCount.value > 0;
            if (!isFiltered) return { included: 0, excluded: 0 };
            return { included: stats.included || 0, excluded: stats.excluded || 0 };
        });

        const estimatedMetrics = computed(() => {
            const base = stats.final_count || 0;
            let openRate = 22, clickRate = 3.5, bounceRate = 1.2;
            if (engagement.opens.enabled) openRate = Math.min(45, openRate + 15);
            if (engagement.clicks.enabled) clickRate = Math.min(12, clickRate + 4);
            if (engagement.score_min.enabled && engagement.score_min.value > 50) { openRate += 10; clickRate += 3; }
            return {
                opens: Math.round((base * openRate) / 100), open_rate: openRate.toFixed(1),
                clicks: Math.round((base * clickRate) / 100), click_rate: clickRate.toFixed(1),
                bounces: Math.round((base * bounceRate) / 100), bounce_rate: bounceRate.toFixed(1)
            };
        });

        // ========== METHODS ==========
        const formatNumber = (num) => (!num || isNaN(num) ? '0' : parseInt(num).toLocaleString());
        const getAvatarColor = (email) => {
            if (!email) return '#3b82f6';
            const colors = ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'];
            const hash = email.split('').reduce((a, b) => a + b.charCodeAt(0), 0);
            return colors[hash % colors.length];
        };
        const getInitials = (name) => {
            if (!name) return '?';
            const parts = name.split('@')[0].split(/[\s._\-]+/).filter(p => p.length > 0);
            return parts.length === 0 ? '?' : parts.map(p => p[0]).join('').toUpperCase().slice(0, 2);
        };

        const toggleSegment = (id) => {
            const idx = filters.segment_ids.indexOf(id);
            if (idx > -1) filters.segment_ids.splice(idx, 1);
            else filters.segment_ids.push(id);
            handleFiltersChange();
        };
        const toggleStatus = (id) => {
            const idx = subscriptionStatus.statuses.indexOf(id);
            if (idx > -1) subscriptionStatus.statuses.splice(idx, 1);
            else subscriptionStatus.statuses.push(id);
            handleFiltersChange();
        };
        
        const selectAllPref = (key) => {
            preferences[key] = (preferenceConfig[key].options || []).map(opt => {
                return typeof opt === 'string' ? opt : (opt.value || opt.slug || opt.id);
            }).filter(Boolean);
            handleFiltersChange();
        };        
        
        const deselectAllPref = (key) => { preferences[key] = []; handleFiltersChange(); };

        const clearListsTags = () => {
            const lt = filters.lists_tags;
            lt.lists.include.items = []; lt.lists.exclude.items = [];
            lt.tags.include.items = []; lt.tags.exclude.items = [];
            lt.companies.include.items = []; lt.companies.exclude.items = [];
            handleFiltersChange();
        };

        const handleTabChange = () => { handleFiltersChange(); };

        /**
         * Build the strictly-structured payload.
         * Every category has `enabled: true/false`.
         * Only active tab + (optionally) preferences get enabled: true.
         */
        const buildPayload = () => {
            const tab = activeTab.value;
            const emptyListTags = {
                lists: { include: { operator: 'any', items: [] }, exclude: { operator: 'any', items: [] } },
                tags: { include: { operator: 'any', items: [] }, exclude: { operator: 'any', items: [] } },
                companies: { include: { operator: 'any', items: [] }, exclude: { operator: 'any', items: [] } }
            };

            // Deep clone current lists_tags state
            const currentListTags = JSON.parse(JSON.stringify(filters.lists_tags));

            const payload = {
                active_tab: tab,
                primary_filter: {
                    lists_tags: {
                        enabled: tab === 'lists_tags',
                        ...currentListTags
                    },
                    segments: {
                        enabled: tab === 'segments',
                        segment_ids: tab === 'segments' ? [...filters.segment_ids] : [],
                        logic: tab === 'segments' ? segmentState.logic : 'or',
                        exclude: tab === 'segments' ? segmentState.exclude : false
                    },
                    subscription: {
                        enabled: tab === 'subscription',
                        statuses: tab === 'subscription' ? [...subscriptionStatus.statuses] : []
                    },
                    engagement: {
                        enabled: tab === 'engagement',
                        ...JSON.parse(JSON.stringify(engagement))
                    },
                    advanced: {
                        enabled: tab === 'advanced',
                        ...JSON.parse(JSON.stringify(advancedFilter))
                    }
                },
                secondary_filter: {
                    enabled: follow_preferences.value,
                    preferences: follow_preferences.value ? { ...preferences } : {
                        email_categories: [], topics_of_interest: [], product_interests: [],
                        match_mode: 'any', missing_handling: 'include'
                    }
                },
                coverage: stats.percentage,
                final_count: stats.final_count
            };

            // If a tab is not active, reset its values to empty in payload
            if (tab !== 'lists_tags') {
                payload.primary_filter.lists_tags.lists.include.items = [];
                payload.primary_filter.lists_tags.lists.exclude.items = [];
                payload.primary_filter.lists_tags.tags.include.items = [];
                payload.primary_filter.lists_tags.tags.exclude.items = [];
                payload.primary_filter.lists_tags.companies.include.items = [];
                payload.primary_filter.lists_tags.companies.exclude.items = [];
            }
            if (tab !== 'engagement') {
                Object.keys(payload.primary_filter.engagement).forEach(k => {
                    if (k !== 'enabled' && payload.primary_filter.engagement[k]) {
                        payload.primary_filter.engagement[k].enabled = false;
                    }
                });
            }
            if (tab !== 'advanced') {
                payload.primary_filter.advanced.contact_type = [];
                payload.primary_filter.advanced.country = [];
                payload.primary_filter.advanced.language = [];
                payload.primary_filter.advanced.source = [];
                payload.primary_filter.advanced.date_added_range = null;
                payload.primary_filter.advanced.email_domain = [];
            }

            return payload;
        };

        // ========== AJAX CALLS ==========
        const loadInitialData = async () => {
            loading.lists_tags = true; loading.segments = true;
            try {
                const formData = new URLSearchParams({ action: 'ccspmailer_admin_recipient_pane', admin_emailrecipient_action: 'glbl_fltr_get_audience_meta', nonce: ccspmailer_admin.nonce });
                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', { method: 'POST', body: formData });
                const result = await response.json();
                if (result.success) {
                    availableLists.value = result.data.lists || [];
                    availableTags.value = result.data.tags || [];
                    availableCompanies.value = result.data.companies || [];
                    availableSegments.value = result.data.segments || [];
                    subscriptionStatuses.value = result.data.subscription_statuses || [];
                    availableContactTypes.value = result.data.advanced_options?.contact_types || [];
                    availableCountries.value = result.data.advanced_options?.countries || [];
                    availableLanguages.value = result.data.advanced_options?.languages || [];
                    availableSources.value = result.data.advanced_options?.sources || [];
                    availableDomains.value = result.data.advanced_options?.email_domains || [];
                    
                    stats.total_available = result.data.total_available || 0;
                    stats.active = result.data.active || 0;


                    // user preferecne
                    const userPrefSource = result.data.advanced_options?.user_preferences || {};

                    const mapPrefItems = (items, fallback) => {
                        if (!Array.isArray(items) || items.length === 0) {
                            return fallback;
                        }

                        return items.map(item => {
                            if (typeof item === 'string') {
                                return { label: item, value: item };
                            }
                            return {
                                label: item.display_name || item.label || item.slug || String(item.id || ''),
                                value: item.slug || item.value || item.id || item.label || ''
                            };
                        }).filter(opt => opt.value);
                    };

                    preferenceConfig.email_categories.options = mapPrefItems(
                        userPrefSource.email_categories,
                        preferenceConfig.email_categories.options
                    );

                    preferenceConfig.topics_of_interest.options = mapPrefItems(
                        userPrefSource.topics_interests,
                        preferenceConfig.topics_of_interest.options
                    );

                    preferenceConfig.product_interests.options = mapPrefItems(
                        userPrefSource.product_interests,
                        preferenceConfig.product_interests.options
                    );



                }
            } catch (e) { console.error(e); } finally { loading.lists_tags = false; loading.segments = false; }
        };


        // New fix to auto load previously saved data added on 05-august-2026


        // --- Apply incoming modelValue to local pane state (prefill) ---
        const applyModelValue = (r) => {
            if (!r) return;
            let payload = r;
            if (typeof payload === 'string') {
                try { payload = JSON.parse(payload); } catch(e) { payload = {}; }
            }
            // structured payload (new)
            if (payload.primary_filter || payload.active_tab) {
                activeTab.value = payload.active_tab || payload.primary_filter?.active_tab || activeTab.value;
                if (payload.primary_filter?.lists_tags) {
                    const lt = payload.primary_filter.lists_tags;
                    if (lt.lists) {
                        if (lt.lists.include) filters.lists_tags.lists.include = { operator: lt.lists.include.operator || 'any', items: lt.lists.include.items || [] };
                        if (lt.lists.exclude) filters.lists_tags.lists.exclude = { operator: lt.lists.exclude.operator || 'any', items: lt.lists.exclude.items || [] };
                    }
                    if (lt.tags) {
                        if (lt.tags.include) filters.lists_tags.tags.include = { operator: lt.tags.include.operator || 'any', items: lt.tags.include.items || [] };
                        if (lt.tags.exclude) filters.lists_tags.tags.exclude = { operator: lt.tags.exclude.operator || 'any', items: lt.tags.exclude.items || [] };
                    }
                    if (lt.companies) {
                        if (lt.companies.include) filters.lists_tags.companies.include = { operator: lt.companies.include.operator || 'any', items: lt.companies.include.items || [] };
                        if (lt.companies.exclude) filters.lists_tags.companies.exclude = { operator: lt.companies.exclude.operator || 'any', items: lt.companies.exclude.items || [] };
                    }
                }
                if (payload.primary_filter?.segments) {
                    filters.segment_ids = payload.primary_filter.segments.segment_ids || [];
                    segmentState.logic = payload.primary_filter.segments.logic || segmentState.logic;
                    segmentState.exclude = payload.primary_filter.segments.exclude || false;
                }
                if (payload.primary_filter?.subscription) {
                    subscriptionStatus.statuses = payload.primary_filter.subscription.statuses || [];
                }
                if (payload.primary_filter?.engagement) {
                    Object.assign(engagement, payload.primary_filter.engagement);
                }
                if (payload.primary_filter?.advanced) {
                    Object.assign(advancedFilter, payload.primary_filter.advanced);
                }
                if (payload.secondary_filter) {
                    follow_preferences.value = payload.secondary_filter.enabled || false;
                    if (payload.secondary_filter.preferences) Object.assign(preferences, payload.secondary_filter.preferences);
                }
                // stats
                if (payload.final_count || payload.finalcount) stats.final_count = payload.final_count ?? payload.finalcount;
                if (payload.coverage || payload.percentage) stats.percentage = payload.coverage ?? payload.percentage;
            } else {
                // legacy / flat shape fallback
                if (payload.include) {
                    filters.lists_tags.lists.include = { operator: payload.include.lists?.operator || 'any', items: payload.include.lists?.items || payload.include.lists || [] };
                    filters.lists_tags.tags.include = { operator: payload.include.tags?.operator || 'any', items: payload.include.tags?.items || payload.include.tags || [] };
                }
                if (payload.exclude) {
                    filters.lists_tags.lists.exclude = { operator: payload.exclude.lists?.operator || 'any', items: payload.exclude.lists?.items || payload.exclude.lists || [] };
                    filters.lists_tags.tags.exclude = { operator: payload.exclude.tags?.operator || 'any', items: payload.exclude.tags?.items || payload.exclude.tags || [] };
                }
                if (payload.segment_ids) {
                    filters.segment_ids = Array.isArray(payload.segment_ids) ? payload.segment_ids : [];
                    segmentState.logic = payload.segment_logic || segmentState.logic;
                    segmentState.exclude = !!payload.segment_exclude;
                }
                if (payload.follow_preferences) follow_preferences.value = !!payload.follow_preferences;
                if (payload.preferences) Object.assign(preferences, payload.preferences);
                if (payload.finalcount || payload.final_count) stats.final_count = payload.finalcount ?? payload.final_count;
                if (payload.coverage || payload.percentage) stats.percentage = payload.coverage ?? payload.percentage;
            }

            // recalc UI stats/preview
            nextTick(() => {
                if (typeof calculateStats === 'function') calculateStats();
                if (typeof loadPreviewRecipients === 'function') loadPreviewRecipients();
            });
        };

        // Watch incoming prop modelValue to prefill pane (immediate)
        watch(() => props.modelValue, (v) => {
            if (v && Object.keys(v).length > 0) {
                applyModelValue(v);
                unsavedChanges.value = false;
            }
        }, { immediate: true, deep: true });

        // new fix to auto load previously saved data added on 05-august-2026

        const calculateStats = async () => {
            loading.stats = true;
            try {
                const payload = buildPayload();
                const formData = new URLSearchParams({
                    action: 'ccspmailer_admin_recipient_pane',
                    admin_emailrecipient_action: 'glbl_fltr_calculate_recipients',
                    nonce: ccspmailer_admin.nonce,
                    payload: JSON.stringify(payload)
                });
                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', { method: 'POST', body: formData });
                const result = await response.json();
                if (result.success) {
                    Object.assign(stats, {
                        total_available: result.data.total_available || 0,
                        active: result.data.active || 0,
                        included: result.data.included || 0,
                        excluded: result.data.excluded || 0,
                        final_count: result.data.final_count || 0,
                        percentage: result.data.percentage || 0,
                        pref_filtered: result.data.pref_filtered || 0,
                        suppressed: result.data.suppressed || 0
                    });
                    if (result.data.breakdown) Object.assign(stats.breakdown, result.data.breakdown);
                }
            } catch (e) { console.error(e); } finally { loading.stats = false; }
        };

        const loadPreviewRecipients = async () => {
            loading.preview = true;
            try {
                const payload = buildPayload();
                const formData = new URLSearchParams({
                    action: 'ccspmailer_admin_recipient_pane',
                    admin_emailrecipient_action: 'glbl_fltr_get_preview_recipients',
                    nonce: ccspmailer_admin.nonce,
                    payload: JSON.stringify(payload),
                    limit: '10'
                });
                const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', { method: 'POST', body: formData });
                const result = await response.json();
                previewRecipients.value = result.success ? (result.data.recipients || []) : [];
            } catch (e) { console.error(e); previewRecipients.value = []; } finally { loading.preview = false; }
        };

        // ========== HANDLERS ==========
        let statsTimer = null;
        const handleFiltersChange = () => {
            clearTimeout(statsTimer);
            statsTimer = setTimeout(() => calculateStats(), 450);
            if (isInitialized) unsavedChanges.value = true;
        };
        const recalculateAudience = () => { calculateStats(); ElMessage({ type: 'info', message: 'Recalculating...', duration: 1000 }); };
        
        const handleReset = () => {
            ElMessageBox.confirm('Reset all filters?', 'Confirm', { type: 'warning' }).then(() => {
                // Reset lists_tags
                filters.lists_tags = {
                    lists: { include: { operator: 'any', items: [] }, exclude: { operator: 'any', items: [] } },
                    tags: { include: { operator: 'any', items: [] }, exclude: { operator: 'any', items: [] } },
                    companies: { include: { operator: 'any', items: [] }, exclude: { operator: 'any', items: [] } }
                };
                filters.segment_ids = [];
                segmentState.logic = 'or'; segmentState.exclude = false;
                follow_preferences.value = false;
                preferences.email_categories = []; preferences.topics_of_interest = []; preferences.product_interests = [];
                preferences.match_mode = 'any'; preferences.missing_handling = 'include';
                subscriptionStatus.statuses = [];
                Object.keys(engagement).forEach(k => engagement[k].enabled = false);
                advancedFilter.contact_type = []; advancedFilter.country = []; advancedFilter.language = []; advancedFilter.source = [];
                advancedFilter.date_added_range = null; advancedFilter.email_domain = [];
                handleFiltersChange();
                ElMessage.success('Filters reset');
            }).catch(() => {});
        };

        const handleApply = () => {
            if (stats.final_count === 0) return ElMessage.warning('No recipients match.');
            const payload = buildPayload();
            // Also include flat aliases for backward compatibility

            // Removing flat aliases to avoid confusion, since we now have a structured payload. The parent component should use the structured payload instead.

            // payload.include = { ...filters.lists_tags.lists.include };
            // payload.exclude = { ...filters.lists_tags.lists.exclude };
            // payload.segment_ids = [...filters.segment_ids];
            // payload.segment_logic = segmentState.logic;
            // payload.segment_exclude = segmentState.exclude;
            // payload.follow_preferences = follow_preferences.value;
            // payload.preferences = { ...preferences };
            // payload.subscription_status = { ...subscriptionStatus };
            // payload.engagement = JSON.parse(JSON.stringify(engagement));
            // payload.advanced_filter = { ...advancedFilter };
            // payload.coverage = stats.percentage;
            // payload.finalcount = stats.final_count;

            emit('update:modelValue', payload);
            emit('change', payload);
            
            if (typeof window[props.syncFunctionName] === 'function') {
                window[props.syncFunctionName]('recipients', payload);
            }            
            ElMessage.success(`Applied! ${formatNumber(stats.final_count)} recipients.`);

            unsavedChanges.value = false;
        };

        onMounted(async () => {
            await loadInitialData();
            
            setTimeout(() => {
                if (window[GLOBAL_VAR] && window[GLOBAL_VAR].recipients) {
                    const r = window[GLOBAL_VAR].recipients;
                    // Restore from new structure
                    if (r.primary_filter) {
                        activeTab.value = r.primary_filter.active_tab || r.active_tab || 'lists_tags';
                        if (r.primary_filter.lists_tags) {
                            const lt = r.primary_filter.lists_tags;
                            if (lt.lists) {
                                if (lt.lists.include) filters.lists_tags.lists.include = { operator: lt.lists.include.operator || 'any', items: lt.lists.include.items || [] };
                                if (lt.lists.exclude) filters.lists_tags.lists.exclude = { operator: lt.lists.exclude.operator || 'any', items: lt.lists.exclude.items || [] };
                            }
                            if (lt.tags) {
                                if (lt.tags.include) filters.lists_tags.tags.include = { operator: lt.tags.include.operator || 'any', items: lt.tags.include.items || [] };
                                if (lt.tags.exclude) filters.lists_tags.tags.exclude = { operator: lt.tags.exclude.operator || 'any', items: lt.tags.exclude.items || [] };
                            }
                            if (lt.companies) {
                                if (lt.companies.include) filters.lists_tags.companies.include = { operator: lt.companies.include.operator || 'any', items: lt.companies.include.items || [] };
                                if (lt.companies.exclude) filters.lists_tags.companies.exclude = { operator: lt.companies.exclude.operator || 'any', items: lt.companies.exclude.items || [] };
                            }
                        }
                        if (r.primary_filter.segments) {
                            filters.segment_ids = r.primary_filter.segments.segment_ids || [];
                            segmentState.logic = r.primary_filter.segments.logic || 'or';
                            segmentState.exclude = r.primary_filter.segments.exclude || false;
                        }
                        if (r.primary_filter.subscription) {
                            subscriptionStatus.statuses = r.primary_filter.subscription.statuses || [];
                        }
                        if (r.primary_filter.engagement) Object.assign(engagement, r.primary_filter.engagement);
                        if (r.primary_filter.advanced) Object.assign(advancedFilter, r.primary_filter.advanced);
                        if (r.secondary_filter) {
                            follow_preferences.value = r.secondary_filter.enabled || false;
                            if (r.secondary_filter.preferences) Object.assign(preferences, r.secondary_filter.preferences);
                        }
                    } else {
                        // Legacy fallback (old flat structure)
                        if (r.segment_ids) filters.segment_ids = [...r.segment_ids];
                        if (r.segment_logic) segmentState.logic = r.segment_logic;
                        if (r.segment_exclude) segmentState.exclude = r.segment_exclude;
                        if (r.follow_preferences) follow_preferences.value = r.follow_preferences;
                        if (r.preferences) Object.assign(preferences, r.preferences);
                        if (r.subscription_status) subscriptionStatus.statuses = r.subscription_status.statuses || [];
                        if (r.engagement) Object.assign(engagement, r.engagement);
                        if (r.advanced_filter) Object.assign(advancedFilter, r.advanced_filter);
                    }
                    calculateStats();
                    
                }
                isInitialized = true;
            }, 300);
        });

        return {
            activeTab, loading, stats, filters, segmentState, follow_preferences, preferences, subscriptionStatus,
            engagement, advancedFilter, availableLists, availableTags, availableCompanies, availableSegments, previewRecipients,
            preferenceConfig, engagementConfig, subscriptionStatuses, progressColors, filteredSegments,
            listsTagsCount, engagementCount, advancedCount, totalSegmentSubscribers, estimatedMetrics,
            listsTagsSummary, segmentsSummary, subscriptionSummary, engagementSummary, advancedSummary,
            activeTabLabel,
            availableContactTypes, availableCountries, availableLanguages, availableSources, availableDomains,
            formatNumber, getAvatarColor, getInitials, toggleSegment, toggleStatus, selectAllPref, deselectAllPref,
            clearListsTags, handleTabChange, handleFiltersChange, recalculateAudience, handleReset, handleApply, loadPreviewRecipients,

            // unsaved badge addition 

            handleReset, handleApply, loadPreviewRecipients, unsavedChanges,
        };
    },

    components: {
        'erp-tooltip': {
            props: { content: String },
            template: `<el-tooltip :content="content" placement="top"><i class="fas fa-question-circle erp-v2-tooltip-icon"></i></el-tooltip>`
        }
    }
};