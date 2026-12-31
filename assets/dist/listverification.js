import { createApp, ref, reactive, computed, onMounted, watch, nextTick } from 'vue';
import ElementPlus,{ElNotification, ElLoading, ElSkeleton, ElMessage, ElMessageBox} from 'element-plus';
import * as echarts from 'echarts';

        // ============================================
        // MAIN COMPONENT
        // ============================================
        const ListVerification = {
            template: `
                <div class="ccsplv_wrapper">
                    
                    <!-- Header Section -->
                    <div class="ccsplv_header">
                        <div class="ccsplv_header_content">
                            <h1 class="ccsplv_page_title">
                                <i class="fas fa-shield-alt"></i>
                                Email List Verification
                            </h1>
                            <p class="ccsplv_page_subtitle">Verify and validate your email lists for better deliverability</p>
                        </div>
                        <el-button type="primary" @click="openCreateDrawer" class="ccsplv_btn_create">
                            <i class="fas fa-plus"></i> New Verification List
                        </el-button>
                    </div>

                    <!-- Stats Cards -->
                    <!-- STATS CARDS ROW -->
                    <el-row :gutter="16" class="ccsplv_stats_row">
                        
                        <el-col :xs="24" :sm="12" :md="6">
                            <el-card shadow="hover" class="ccsplv_stat_card stat_total">
                                <div class="ccsplv_stat_content">
                                    <div class="ccsplv_stat_icon">
                                        <i class="fas fa-database"></i>
                                    </div>
                                    <div class="ccsplv_stat_info">
                                        <div class="ccsplv_stat_label">Total Lists</div>
                                        <div class="ccsplv_stat_desc">All uploaded email lists</div>
                                        <div class="ccsplv_stat_value">{{ overviewStats.totalLists }}</div>
                                    </div>
                                </div>
                            </el-card>
                        </el-col>

                        <el-col :xs="24" :sm="12" :md="6">
                            <el-card shadow="hover" class="ccsplv_stat_card stat_valid">
                                <div class="ccsplv_stat_content">
                                    <div class="ccsplv_stat_icon">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                    <div class="ccsplv_stat_info">
                                        <div class="ccsplv_stat_label">Valid Emails</div>
                                        <div class="ccsplv_stat_desc">Safe to send emails</div>
                                        <div class="ccsplv_stat_value">{{ overviewStats.totalValid }}</div>
                                    </div>
                                </div>
                            </el-card>
                        </el-col>

                        <el-col :xs="24" :sm="12" :md="6">
                            <el-card shadow="hover" class="ccsplv_stat_card stat_invalid">
                                <div class="ccsplv_stat_content">
                                    <div class="ccsplv_stat_icon">
                                        <i class="fas fa-times-circle"></i>
                                    </div>
                                    <div class="ccsplv_stat_info">
                                        <div class="ccsplv_stat_label">Invalid Emails</div>
                                        <div class="ccsplv_stat_desc">Failed verification</div>
                                        <div class="ccsplv_stat_value">{{ overviewStats.totalInvalid }}</div>
                                    </div>
                                </div>
                            </el-card>
                        </el-col>

                        <el-col :xs="24" :sm="12" :md="6">
                            <el-card shadow="hover" class="ccsplv_stat_card stat_risky">
                                <div class="ccsplv_stat_content">
                                    <div class="ccsplv_stat_icon">
                                        <i class="fas fa-exclamation-triangle"></i>
                                    </div>
                                    <div class="ccsplv_stat_info">
                                        <div class="ccsplv_stat_label">Risky Emails</div>
                                        <div class="ccsplv_stat_desc">Catch-all / low confidence</div>
                                        <div class="ccsplv_stat_value">{{ overviewStats.totalRisky }}</div>
                                    </div>
                                </div>
                            </el-card>
                        </el-col>

                    </el-row>

                    <!-- Main Verification Lists Table -->
                    <el-card class="ccsplv_section_card" shadow="never">
                        <template #header>
                            <div class="ccsplv_card_header">
                                <span><i class="fas fa-list-ul"></i> Verification Lists</span>
                                <el-button text type="primary" @click="fetchMainLists" :loading="loadingMainLists">
                                    <i class="fas fa-sync-alt"></i> Refresh
                                </el-button>
                            </div>
                        </template>

                        <el-table 
                            :data="paginatedMainLists" 
                            v-loading="loadingMainLists"
                            style="width: 100%"
                            stripe
                        >
                            <el-table-column label="List Name" min-width="200">
                                <template #default="{ row }">
                                    <div class="ccsplv_list_name_cell">
                                        <i class="fas fa-folder-open"></i>
                                        <span>{{ row.name }}</span>
                                    </div>
                                </template>
                            </el-table-column>
                            <el-table-column label="Total Emails" prop="total_emails" width="120" align="center" sortable />
                            <el-table-column label="Valid" width="100" align="center">
                                <template #default="{ row }">
                                    <span class="ccsplv_text_success"><i class="fas fa-check"></i> {{ row.valid_count }}</span>
                                </template>
                            </el-table-column>
                            <el-table-column label="Invalid" width="100" align="center">
                                <template #default="{ row }">
                                    <span class="ccsplv_text_danger"><i class="fas fa-times"></i> {{ row.invalid_count }}</span>
                                </template>
                            </el-table-column>
                            <el-table-column label="Risky" width="100" align="center">
                                <template #default="{ row }">
                                    <span class="ccsplv_text_warning"><i class="fas fa-exclamation"></i> {{ row.risky_count }}</span>
                                </template>
                            </el-table-column>
                            <el-table-column label="Created At" width="180" align="center">
                                <template #default="{ row }">
                                    {{ formatDate(row.created_at) }}
                                </template>
                            </el-table-column>
                            <el-table-column label="Actions" width="150" align="center" fixed="right">
                                <template #default="{ row }">
                                    <el-tooltip content="View Detailed Results" placement="top">
                                        <el-button type="primary" size="small" @click="openDetailsDrawer(row)">
                                            <i class="fas fa-eye"></i>
                                        </el-button>
                                    </el-tooltip>
                                    <el-tooltip content="Delete List" placement="top">
                                        <el-button type="danger" size="small" @click="handleDeleteList(row)">
                                            <i class="fas fa-trash"></i>
                                        </el-button>
                                    </el-tooltip>
                                </template>
                            </el-table-column>
                        </el-table>

                        <!-- Main Table Pagination -->
                        <div class="ccsplv_pagination_footer" v-if="mainLists.length > 0">
                             <el-pagination
                                v-model:current-page="mainPagination.currentPage"
                                v-model:page-size="mainPagination.pageSize"
                                :page-sizes="[5, 10, 20, 50]"
                                :total="mainLists.length"
                                layout="total, sizes, prev, pager, next"
                                background
                            />
                        </div>
                        
                        <!-- Empty State -->
                        <div v-if="!loadingMainLists && mainLists.length === 0" class="ccsplv_empty_state">
                            <i class="fas fa-inbox"></i>
                            <p>No verification lists found. Create one to get started!</p>
                        </div>
                    </el-card>

                    <!-- DETAILS DRAWER -->
                    <el-drawer 
                        v-model="detailsDrawer.visible"
                        :title="'Details: ' + (detailsDrawer.currentList ? detailsDrawer.currentList.name : '')"
                        direction="rtl"
                        size="70%"
                        :close-on-click-modal="true"
                        :close-on-press-escape="true"
                    >
                        <div class="ccsplv_drawer_inner">
                            <!-- Toolbar -->
                            <div class="ccsplv_toolbar">
                                <div class="ccsplv_filters">
                                    <el-input 
                                        v-model="detailsDrawer.search" 
                                        placeholder="Search email..." 
                                        clearable 
                                        style="width: 250px;"
                                        @input="handleDetailSearch"
                                    >
                                        <template #prefix><i class="fas fa-search"></i></template>
                                    </el-input>
                                    <el-select v-model="detailsDrawer.status" placeholder="Status" clearable @change="handleDetailSearch">
                                        <el-option label="Valid" value="valid" />
                                        <el-option label="Invalid" value="invalid" />
                                        <el-option label="Risky" value="risky" />
                                    </el-select>
                                </div>
                                <div class="ccsplv_actions">
                                    <el-button @click="fetchDetailEmails"><i class="fas fa-sync-alt"></i> Refresh</el-button>
                                    <el-button type="success" @click="handleExportDetails"><i class="fas fa-download"></i> Export</el-button>
                                </div>
                            </div>

                            <!-- Table -->
                            <el-table 
                                :data="detailsDrawer.emails" 
                                v-loading="detailsDrawer.loading"
                                style="width: 100%"
                                height="calc(100vh - 250px)"
                                stripe
                            >
                                <el-table-column label="Email" min-width="250">
                                    <template #default="{ row }">
                                        <div class="ccsplv_email_cell">
                                            <span class="ccsplv_email_addr">{{ row.email }}</span>
                                            <span class="ccsplv_email_domain">{{ row.domain }}</span>
                                        </div>
                                    </template>
                                </el-table-column>
                                <el-table-column label="Status" width="110" align="center">
                                    <template #default="{ row }">
                                        <el-tag :type="getStatusType(row.status)" effect="dark" size="small">
                                            {{ row.status }}
                                        </el-tag>
                                    </template>
                                </el-table-column>
                                <el-table-column label="Score" width="180">
                                    <template #default="{ row }">
                                        <div class="ccsplv_score_cell">
                                            <el-progress 
                                                :percentage="parseInt(row.score)" 
                                                :color="getScoreColor(row.score)"
                                                :stroke-width="10"
                                                :show-text="false"
                                                style="flex: 1"
                                            />
                                            <span class="ccsplv_score_text">{{ row.score }}%</span>
                                        </div>
                                    </template>
                                </el-table-column>
                                
                                <!-- Attributes with Rich Tooltips -->
                                <el-table-column label="Attributes" min-width="320">
                                    <template #default="{ row }">
                                        <div class="ccsplv_attr_tags">
                                            <!-- Syntax -->
                                            <el-tooltip placement="top" effect="light">
                                                <template #content>
                                                    <div class="ccsplv_rich_tooltip">
                                                        <strong>Syntax Validation</strong>
                                                        <p>Checks if the email format is correct (e.g., user@domain.com).</p>
                                                        <span :class="row.attributes.is_syntax_valid ? 'text-success' : 'text-danger'">
                                                            Status: {{ row.attributes.is_syntax_valid ? 'Valid Format' : 'Invalid Format' }}
                                                        </span>
                                                    </div>
                                                </template>
                                                <el-tag size="small" :type="row.attributes.is_syntax_valid ? 'success' : 'danger'" effect="plain">Syntax</el-tag>
                                            </el-tooltip>

                                            <!-- MX Record -->
                                            <el-tooltip placement="top" effect="light">
                                                <template #content>
                                                    <div class="ccsplv_rich_tooltip">
                                                        <strong>MX Record</strong>
                                                        <p>Mail Exchange records tell email providers where to deliver emails for this domain.</p>
                                                        <span :class="row.attributes.has_mx_record ? 'text-success' : 'text-danger'">
                                                            Status: {{ row.attributes.has_mx_record ? 'Found (Deliverable)' : 'Not Found (Undeliverable)' }}
                                                        </span>
                                                    </div>
                                                </template>
                                                <el-tag size="small" :type="row.attributes.has_mx_record ? 'success' : 'danger'" effect="plain">MX</el-tag>
                                            </el-tooltip>

                                            <!-- A Record -->
                                            <el-tooltip placement="top" effect="light">
                                                <template #content>
                                                    <div class="ccsplv_rich_tooltip">
                                                        <strong>A Record (IPv4)</strong>
                                                        <p>Indicates the domain has a valid IP address mapped to it.</p>
                                                        <span :class="row.attributes.has_a_record ? 'text-success' : 'text-danger'">
                                                            Status: {{ row.attributes.has_a_record ? 'Found' : 'Not Found' }}
                                                        </span>
                                                    </div>
                                                </template>
                                                <el-tag size="small" :type="row.attributes.has_a_record ? 'success' : 'danger'" effect="plain">A</el-tag>
                                            </el-tooltip>

                                            <!-- AAAA Record -->
                                            <el-tooltip placement="top" effect="light">
                                                <template #content>
                                                    <div class="ccsplv_rich_tooltip">
                                                        <strong>AAAA Record (IPv6)</strong>
                                                        <p>Indicates the domain supports the newer IPv6 protocol.</p>
                                                        <span :class="row.attributes.has_aaaa_record ? 'text-success' : 'text-info'">
                                                            Status: {{ row.attributes.has_aaaa_record ? 'Found' : 'Not Found' }}
                                                        </span>
                                                    </div>
                                                </template>
                                                <el-tag size="small" :type="row.attributes.has_aaaa_record ? 'success' : 'info'" effect="plain">AAAA</el-tag>
                                            </el-tooltip>

                                            <!-- Disposable -->
                                            <el-tooltip placement="top" effect="light">
                                                <template #content>
                                                    <div class="ccsplv_rich_tooltip">
                                                        <strong>Disposable Email</strong>
                                                        <p>Temporary email addresses often used for spam or bypassing forms.</p>
                                                        <span :class="!row.attributes.is_disposable ? 'text-success' : 'text-danger'">
                                                            Status: {{ !row.attributes.is_disposable ? 'Safe (Not Disposable)' : 'Warning (Disposable)' }}
                                                        </span>
                                                    </div>
                                                </template>
                                                <el-tag size="small" :type="row.attributes.is_disposable ? 'danger' : 'success'" effect="plain">Disp</el-tag>
                                            </el-tooltip>

                                            <!-- Role Based -->
                                            <el-tooltip placement="top" effect="light">
                                                <template #content>
                                                    <div class="ccsplv_rich_tooltip">
                                                        <strong>Role-based Email</strong>
                                                        <p>Addresses like admin@, support@. High deliverability but often lower engagement.</p>
                                                        <span :class="!row.attributes.is_role_based ? 'text-success' : 'text-warning'">
                                                            Status: {{ !row.attributes.is_role_based ? 'Personal' : 'Role-based' }}
                                                        </span>
                                                    </div>
                                                </template>
                                                <el-tag size="small" :type="row.attributes.is_role_based ? 'warning' : 'success'" effect="plain">Role</el-tag>
                                            </el-tooltip>

                                            <!-- Free Provider -->
                                            <el-tooltip placement="top" effect="light">
                                                <template #content>
                                                    <div class="ccsplv_rich_tooltip">
                                                        <strong>Free Provider</strong>
                                                        <p>Email from providers like Gmail, Yahoo, etc. versus corporate domains.</p>
                                                        <span :class="!row.attributes.is_free_provider ? 'text-info' : 'text-success'">
                                                            Status: {{ row.attributes.is_free_provider ? 'Free Provider' : 'Corporate/Custom Domain' }}
                                                        </span>
                                                    </div>
                                                </template>
                                                <el-tag size="small" :type="row.attributes.is_free_provider ? 'info' : 'success'" effect="plain">Free</el-tag>
                                            </el-tooltip>
                                        </div>
                                    </template>
                                </el-table-column>
                            </el-table>

                            <!-- Server Side Pagination -->
                            <div class="ccsplv_pagination_footer" v-if="detailsDrawer.total > 0">
                                <el-pagination
                                    v-model:current-page="detailsDrawer.currentPage"
                                    v-model:page-size="detailsDrawer.perPage"
                                    :page-sizes="[10, 25, 50, 100]"
                                    :total="detailsDrawer.total"
                                    layout="total, sizes, prev, pager, next"
                                    background
                                    @current-change="fetchDetailEmails"
                                    @size-change="fetchDetailEmails"
                                />
                            </div>
                            
                            <!-- Empty State -->
                            <div v-if="!detailsDrawer.loading && detailsDrawer.emails.length === 0" class="ccsplv_empty_state">
                                <i class="fas fa-inbox"></i>
                                <p>No emails found in this list.</p>
                            </div>
                        </div>
                    </el-drawer>

                    <!-- CREATE NEW LIST DRAWER -->
                    <el-drawer 
                        v-model="createDrawer.visible" 
                        title="Create Verification List" 
                        direction="rtl" 
                        size="450px"
                    >
                        <div class="ccsplv_drawer_content">
                            <el-form label-position="top">
                                <el-form-item label="List Name" required>
                                    <el-input v-model="createDrawer.formData.listName" placeholder="e.g., November Newsletter" />
                                </el-form-item>
                                <el-form-item label="Upload CSV / TXT">
                                    <el-upload
                                        drag
                                        action="#"
                                        :auto-upload="false"
                                        :on-change="handleFileSelect"
                                        :limit="1"
                                        accept=".csv,.txt"
                                    >
                                        <i class="el-icon-upload"></i>
                                        <div class="el-upload__text">Drop file or <em>click to upload</em></div>
                                    </el-upload>
                                </el-form-item>
                                <el-form-item label="Or Paste Emails">
                                    <el-input 
                                        type="textarea" 
                                        :rows="5"
                                        v-model="createDrawer.formData.emails" 
                                        @input="parseManualEmails"
                                        placeholder="Enter emails separated by commas or newlines"
                                    />
                                </el-form-item>
                                <el-form-item label="Limit">
                                    <el-select v-model="createDrawer.formData.limit" style="width: 100%;">
                                        <el-option label="First 100" :value="100" />
                                        <el-option label="First 500" :value="500" />
                                        <el-option label="All" :value="0" />
                                    </el-select>
                                </el-form-item>
                                <div class="ccsplv_counter_badge">
                                    Emails Detected: <strong>{{ createDrawer.extractedEmails.length }}</strong>
                                </div>
                            </el-form>
                        </div>
                        <template #footer>
                            <el-button @click="createDrawer.visible = false">Cancel</el-button>
                            <el-button 
                                type="primary" 
                                @click="submitNewList"
                                :loading="createDrawer.loading"
                                :disabled="!createDrawer.formData.listName || createDrawer.extractedEmails.length === 0"
                            >
                                Start Verification
                            </el-button>
                        </template>
                    </el-drawer>
                </div>
            `,

            setup() {
                // ========== CONFIGURATION FLAGS ==========
                const useRealData = ref(true); // Set to false to use dummy data

                // --- State ---
                const loadingMainLists = ref(false);
                const mainLists = ref([]);
                
                // Main Table Pagination
                const mainPagination = reactive({
                    currentPage: 1,
                    pageSize: 5
                });

                // Computed for Client Side Pagination of Main List
                const paginatedMainLists = computed(() => {
                    const start = (mainPagination.currentPage - 1) * mainPagination.pageSize;
                    const end = start + mainPagination.pageSize;
                    return mainLists.value.slice(start, end);
                });

                const overviewStats = computed(() => {
                    let total = 0, valid = 0, invalid = 0, risky = 0;
                    mainLists.value.forEach(l => {
                        total += parseInt(l.total_emails || 0);
                        valid += parseInt(l.valid_count || 0);
                        invalid += parseInt(l.invalid_count || 0);
                        risky += parseInt(l.risky_count || 0);
                    });
                    return { 
                        totalLists: mainLists.value.length, 
                        totalValid: valid, 
                        totalInvalid: invalid, 
                        totalRisky: risky 
                    };
                });

                // Details Drawer State
                const detailsDrawer = reactive({
                    visible: false,
                    loading: false,
                    currentList: null,
                    emails: [],
                    currentPage: 1,
                    perPage: 10,
                    total: 0,
                    search: '',
                    status: ''
                });

                // Create Drawer State
                const createDrawer = reactive({
                    visible: false,
                    loading: false,
                    formData: { listName: '', emails: '', limit: 500 },
                    extractedEmails: []
                });

                // --- Dummy Data (for development/testing) ---
                const DUMMY_LISTS = [
                    { id: '1', name: 'November Marketing', total_emails: 523, valid_count: 412, invalid_count: 58, risky_count: 53, created_at: '2025-11-08 14:30:00' },
                    { id: '2', name: 'Product Launch', total_emails: 1247, valid_count: 986, invalid_count: 142, risky_count: 119, created_at: '2025-11-07 09:15:00' },
                    { id: '3', name: 'Newsletter Q4', total_emails: 856, valid_count: 721, invalid_count: 67, risky_count: 68, created_at: '2025-11-05 16:45:00' },
                    { id: '4', name: 'Affiliate Partners', total_emails: 150, valid_count: 120, invalid_count: 10, risky_count: 20, created_at: '2025-11-04 10:00:00' },
                    { id: '5', name: 'Customer Support', total_emails: 3400, valid_count: 3000, invalid_count: 200, risky_count: 200, created_at: '2025-11-01 09:00:00' },
                ];

                const DUMMY_EMAILS = [
                    { id: '1', list_id: '1', email: 'john.doe@example.com', domain: 'example.com', status: 'valid', score: '100', attributes: { is_syntax_valid: 1, has_mx_record: 1, has_a_record: 1, has_aaaa_record: 1, is_disposable: 0, is_role_based: 0, is_free_provider: 0 } },
                    { id: '2', list_id: '1', email: 'admin@techcorp.io', domain: 'techcorp.io', status: 'valid', score: '85', attributes: { is_syntax_valid: 1, has_mx_record: 1, has_a_record: 1, has_aaaa_record: 0, is_disposable: 0, is_role_based: 1, is_free_provider: 0 } },
                    { id: '3', list_id: '1', email: 'test@tempmail.com', domain: 'tempmail.com', status: 'invalid', score: '15', attributes: { is_syntax_valid: 1, has_mx_record: 1, has_a_record: 1, has_aaaa_record: 0, is_disposable: 1, is_role_based: 0, is_free_provider: 1 } },
                    { id: '4', list_id: '1', email: 'invalid-email', domain: '', status: 'invalid', score: '0', attributes: { is_syntax_valid: 0, has_mx_record: 0, has_a_record: 0, has_aaaa_record: 0, is_disposable: 0, is_role_based: 0, is_free_provider: 0 } },
                    { id: '5', list_id: '1', email: 'support@startup.co', domain: 'startup.co', status: 'risky', score: '65', attributes: { is_syntax_valid: 1, has_mx_record: 1, has_a_record: 0, has_aaaa_record: 0, is_disposable: 0, is_role_based: 1, is_free_provider: 0 } },
                ];

                // --- Methods ---

                /**
                 * Fetch verification lists - switches between real/dummy data
                 */
                const fetchMainLists = async () => {
                    loadingMainLists.value = true;
                    try {
                        if (useRealData.value) {
                            // Fetch from AJAX
                            await fetchMainListsFromAjax();
                        } else {
                            // Simulate delay and use dummy data
                            await new Promise(r => setTimeout(r, 500));
                            mainLists.value = DUMMY_LISTS;
                        }
                    } catch (e) {
                        console.error('Error loading lists:', e);
                        ElNotification({ title: 'Error', message: 'Could not load lists',
                            type: 'error',
                            position: 'bottom-right',
                            duration: 3000
                         });
                        // Fallback to dummy data if AJAX fails and useRealData is true
                        if (useRealData.value) {
                            mainLists.value = [];
                        }
                    } finally {
                        loadingMainLists.value = false;
                    }
                };

                /**
                 * Fetch main lists via AJAX
                 */
                const fetchMainListsFromAjax = () => {
                    return fetch(ajaxurl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: new URLSearchParams({
                            action: 'ccspmailer_admin_action',
                            admin_action: 'get_recent_verification_lists_vue',
                            nonce: ccspmailer_admin.nonce,
                           
                            limit: 100
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.data) {
                            mainLists.value = data.data;
                        } else {
                            mainLists.value = [];
                            if (data.data?.message) {
                                ElNotification({ title: 'Info', message: data.data.message,
                                    type: 'warning',
                                    position: 'bottom-right',
                                    duration: 3000
                                 });
                            }
                        }
                    });
                };

                /**
                 * Open details drawer for a list
                 */
                const openDetailsDrawer = (list) => {
                    detailsDrawer.currentList = list;
                    detailsDrawer.visible = true;
                    detailsDrawer.currentPage = 1;
                    detailsDrawer.search = '';
                    detailsDrawer.status = '';
                    fetchDetailEmails();
                };

                /**
                 * Fetch detail emails - switches between real/dummy data
                 */
                const fetchDetailEmails = async () => {
                    if (!detailsDrawer.currentList) return;
                    
                    detailsDrawer.loading = true;
                    try {
                        if (useRealData.value) {
                            // Fetch from AJAX
                            await fetchDetailEmailsFromAjax();
                        } else {
                            // Simulate delay and use dummy data
                            await new Promise(r => setTimeout(r, 600));
                            applyDetailFilters();
                        }
                    } catch (e) {
                        console.error('Error loading emails:', e);
                        ElNotification({ title: 'Error', message: 'Could not load emails',
                            type: 'error',
                            position: 'bottom-right',
                            duration: 3000
                         });
                        // Fallback to empty if AJAX fails
                        if (useRealData.value) {
                            detailsDrawer.emails = [];
                            detailsDrawer.total = 0;
                        }
                    } finally {
                        detailsDrawer.loading = false;
                    }
                };

                /**
                 * Fetch detail emails via AJAX
                 */
                const fetchDetailEmailsFromAjax = () => {
                    return fetch(ajaxurl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: new URLSearchParams({

                            action: 'ccspmailer_admin_action',
                            admin_action: 'get_verification_results_vue',
                            nonce: ccspmailer_admin.nonce,

                            list_id: detailsDrawer.currentList.id,
                            page: detailsDrawer.currentPage,
                            per_page: detailsDrawer.perPage,
                            search: detailsDrawer.search,
                            status: detailsDrawer.status
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.data) {
                            detailsDrawer.emails = data.data.emails || [];
                            detailsDrawer.total = data.data.total || 0;
                        } else {
                            detailsDrawer.emails = [];
                            detailsDrawer.total = 0;
                        }
                    });
                };

                /**
                 * Apply filters to dummy emails
                 */
                const applyDetailFilters = () => {
                    let filtered = [...DUMMY_EMAILS];
                    
                    if (detailsDrawer.search) {
                        filtered = filtered.filter(e => 
                            e.email.toLowerCase().includes(detailsDrawer.search.toLowerCase())
                        );
                    }
                    
                    if (detailsDrawer.status) {
                        filtered = filtered.filter(e => e.status === detailsDrawer.status);
                    }

                    detailsDrawer.total = filtered.length;
                    const start = (detailsDrawer.currentPage - 1) * detailsDrawer.perPage;
                    detailsDrawer.emails = filtered.slice(start, start + detailsDrawer.perPage);
                };

                /**
                 * Handle detail search filter
                 */
                const handleDetailSearch = () => {
                    detailsDrawer.currentPage = 1;
                    fetchDetailEmails();
                };

                /**
                 * Export verification results
                 */
                const handleExportDetails = () => {
                    if (!detailsDrawer.currentList) return;

                    fetch(ajaxurl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: new URLSearchParams({
                            action: 'ccspmailer_admin_action',
                            admin_action: 'export_verification_results_vue',
                            nonce: ccspmailer_admin.nonce,

                            list_id: detailsDrawer.currentList.id,
                            search: detailsDrawer.search,
                            status: detailsDrawer.status
                        })
                    })
                    .then(response => response.blob()) // 👈 important for file download
                    .then(blob => {
                        // Create download link
                        const url = window.URL.createObjectURL(blob);
                        const a = document.createElement('a');
                        a.href = url;

                        // Optional: dynamic filename
                        a.download = `verification-results-${detailsDrawer.currentList.id}.csv`;

                        document.body.appendChild(a);
                        a.click();
                        a.remove();

                        window.URL.revokeObjectURL(url);
                    })
                    .catch(err => {
                        console.error('Export failed:', err);
                    });
                };

                /**
                 * Open create drawer
                 */
                const openCreateDrawer = () => {
                    createDrawer.visible = true;
                    createDrawer.formData = { listName: '', emails: '', limit: 500 };
                    createDrawer.extractedEmails = [];
                };

                /**
                 * Parse manual emails input
                 */
                const parseManualEmails = () => {
                    const regex = /[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/g;
                    const matches = createDrawer.formData.emails.match(regex) || [];
                    createDrawer.extractedEmails = [...new Set(matches)];
                };

                /**
                 * Handle file select
                 */
                const handleFileSelect = (file) => {
                    if (file && file.raw) {
                        const reader = new FileReader();
                        reader.onload = (e) => {
                            createDrawer.formData.emails = e.target.result;
                            parseManualEmails();
                        };
                        reader.readAsText(file.raw);
                    }
                };

                /**
                 * Submit new verification list
                 */
                const submitNewList = async () => {
                    if (!createDrawer.formData.listName) {
                        ElMessage.warning('Please enter a list name');
                        return;
                    }
                    
                    if (createDrawer.extractedEmails.length === 0) {
                        ElMessage.warning('Please add at least one email');
                        return;
                    }

                    createDrawer.loading = true;
                    try {
                        const response = await fetch(ajaxurl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: new URLSearchParams({
                                action: 'ccspmailer_admin_action',
                                admin_action: 'create_verification_list_vue',
                                nonce: ccspmailer_admin.nonce,
                                list_name: createDrawer.formData.listName,
                                emails: JSON.stringify(createDrawer.extractedEmails),
                                limit: createDrawer.formData.limit
                            })
                        });

                        const data = await response.json();

                        if (data.success) {
                            ElNotification({ 
                                title: 'Success', 
                                message: 'List created successfully! Starting verification...' ,
                                type: 'success',
                                position: 'bottom-right',
                                duration: 3000
                            });
                            createDrawer.visible = false;
                            fetchMainLists();
                        } else {
                            ElNotification({ 
                                title: 'Error', 
                                message: data.data?.message || 'Failed to create list' ,
                                type: 'error',
                                    position: 'bottom-right',
                                    duration: 3000
                            });
                        }
                    } catch (e) {
                        console.error('Error creating list:', e);
                        ElNotification({ 
                            title: 'Error', 
                            message: 'Failed to create list' ,
                            type: 'error',
                            position: 'bottom-right',
                            duration: 3000
                        });
                    } finally {
                        createDrawer.loading = false;
                    }
                };

                /**
                 * Delete verification list
                 */
                const handleDeleteList = (row) => {
                    ElMessageBox.confirm('Delete this verification list and all its results?', 'Warning', { 
                        type: 'warning',
                        confirmButtonText: 'Delete',
                        cancelButtonText: 'Cancel'
                    })
                        .then(async () => {
                            try {
                                const response = await fetch(ajaxurl, {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/x-www-form-urlencoded',
                                    },
                                    body: new URLSearchParams({
                                        

                                        action: 'ccspmailer_admin_action',
                                        admin_action: 'delete_verification_list_vue',
                                        nonce: ccspmailer_admin.nonce,

                                        list_id: row.id
                                    })
                                });

                                const data = await response.json();

                                if (data.success) {
                                    ElNotification({ title: 'Success', message: 'List deleted successfully',
                                        type: 'success',
                                        position: 'bottom-right',
                                        duration: 3000
                                     });
                                    fetchMainLists();
                                } else {
                                    ElNotification({ 
                                        title: 'Error', 
                                        message: data.data?.message || 'Failed to delete list' ,
                                        type: 'error',
                                        position: 'bottom-right',
                                        duration: 3000
                                    });
                                }
                            } catch (e) {
                                console.error('Error deleting list:', e);
                                ElNotification({ 
                                    title: 'Error', 
                                    message: 'Failed to delete list' ,
                                    type: 'error',
                                    position: 'bottom-right',
                                    duration: 3000
                                });
                            }
                        })
                        .catch(() => {});
                };

                // --- Utility Functions ---
                const formatDate = (d) => {
                    if (!d) return 'N/A';
                    return new Date(d).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
                };

                const getStatusType = (s) => {
                    const types = { valid: 'success', invalid: 'danger', risky: 'warning' };
                    return types[s] || 'info';
                };

                const getScoreColor = (s) => {
                    const n = parseInt(s);
                    if (n >= 80) return '#10b981';
                    if (n >= 50) return '#f59e0b';
                    return '#ef4444';
                };

                onMounted(() => {
                    fetchMainLists();
                });

                return {
                    useRealData,
                    loadingMainLists, 
                    mainLists, 
                    mainPagination, 
                    paginatedMainLists, 
                    overviewStats,
                    detailsDrawer, 
                    openDetailsDrawer, 
                    fetchDetailEmails, 
                    handleDetailSearch, 
                    handleExportDetails,
                    createDrawer, 
                    openCreateDrawer, 
                    handleFileSelect, 
                    parseManualEmails, 
                    submitNewList,
                    handleDeleteList,
                    formatDate, 
                    getStatusType, 
                    getScoreColor
                };
            }
        };

        // ============================================
        // APP INITIALIZATION
        // ============================================

        // Old working legacy way 
        // const app = createApp({
        //     template: '<ListVerification />',
        //     components: { ListVerification }
        // });

        // app.use(ElementPlus, { zIndex: 99999 });

        // const container = document.getElementById('ccspmailer-verification-panel');
        // if (container) {
        //     console.log('✅ Container found, mounting Vue app...');
        //     app.mount(container);
        //     console.log('✅ Vue app mounted successfully!');
        // } else {
        //     console.error('❌ CRITICAL: verification Vue container not found!');
        // }
         // Old working legacy way 



        //  New spa way 

// Export the existing component for the SPA.
export default ListVerification;
export { ListVerification };

// Preserve legacy WordPress mounting.
const container = document.getElementById(
    'ccspmailer-verification-panel'
);

if (container) {
    const app = createApp({
        name: 'ListVerificationLegacyApp',
        template: '<ListVerification />',
        components: {
            ListVerification
        }
    });

    app.use(ElementPlus, {
        zIndex: 99999
    });

    window.__CCSP_LEGACY_APPS =
        window.__CCSP_LEGACY_APPS || {};

    window.__CCSP_LEGACY_APPS.verification = app;

    app.mount(container);

    console.log(
        '✅ List Verification legacy Vue app mounted successfully!'
    );
}

 //  New spa way 

