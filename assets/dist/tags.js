
import { createApp, ref, reactive, computed, onMounted, watch, nextTick } from 'vue';
import ElementPlus,{ElNotification, ElLoading, ElMessage, ElMessageBox} from 'element-plus';
import * as echarts from 'echarts';


        /**
         * Create/Edit Tag Modal Component
         */
        const CreateTagModal = {
            template: `
                <el-dialog
                    :model-value="visible"
                    :title="isEdit ? 'Edit Tag' : 'Create New Tag'"
                    width="550px"
                    @close="handleClose"
                    @update:model-value="(val) => !val && handleClose()"
                    class="ccsp-tag-crt-new"
                >
                    <div v-if="loadingData" style="text-align: center; padding: 40px;">
                        <div style="font-size: 24px; color: #0ea5e9; margin-bottom: 12px;">
                            <i class="fas fa-spinner fa-spin"></i>
                        </div>
                        <p style="color: #64748b;">Loading tag data...</p>
                    </div>

                    <el-form v-if="!loadingData" :model="form" label-width="130px" @submit.prevent="handleSubmit">
                        <el-form-item label="Tag Name" required>
                            <el-input
                                v-model="form.name"
                                placeholder="e.g., VIP Customers"
                                clearable
                                :disabled="Number(form.is_system) === 1"
                                @input="generateSlug"
                            ></el-input>
                        </el-form-item>

                        <el-form-item label="Slug">
                            <div style="display: flex; gap: 8px; align-items: center; width: 100%;">
                                <el-input
                                    v-model="form.slug"
                                    placeholder="Auto-generated from name"
                                    clearable
                                    :disabled="Number(form.is_system) === 1"
                                ></el-input>
                            </div>
                            <small style="color: #94a3b8; margin-top: 4px; display: block;">
                                URL-friendly identifier for this tag
                            </small>
                        </el-form-item>

                        <el-form-item label="Description">
                            <el-input
                                v-model="form.description"
                                type="textarea"
                                rows="3"
                                placeholder="Optional description for this tag..."
                                clearable
                            ></el-input>
                        </el-form-item>

                        <el-form-item label="Color">
                            <div style="display: flex; gap: 12px; align-items: center;">
                                <el-color-picker
                                    v-model="form.color"
                                    :predefine="predefinedColors"
                                ></el-color-picker>
                                <el-input
                                    type="text"
                                    v-model="form.color"
                                    placeholder="#0ea5e9"
                                    style="flex: 1; padding: 6px 12px;  border-radius: 4px; font-family: monospace;"
                                />
                            </div>
                        </el-form-item>

                        <el-form-item label="Type">
                            <el-select v-model="form.type" placeholder="Select tag type" :disabled="Number(form.is_system) === 1">
                                <el-option label="User Tag" value="user"></el-option>
                                <el-option label="Custom Tag" value="custom"></el-option>
                            </el-select>
                        </el-form-item>

                        <el-form-item v-if="Number(form.is_system) === 1" label="System Tag">
                            <el-tag type="warning" effect="dark">
                                This is a system tag and cannot be modified
                            </el-tag>
                        </el-form-item>
                    </el-form>

                    <template #footer>
                        <el-button @click="handleClose">Cancel</el-button>
                        <el-button type="primary" @click="handleSubmit" :loading="submitting">
                            {{ isEdit ? 'Update Tag' : 'Create Tag' }}
                        </el-button>
                    </template>
                </el-dialog>
            `,

            props: {
                visible: Boolean,
                editingTag: Object
            },

            emits: ['save', 'close'],

            setup(props, { emit }) {
                const loadingData = ref(false);
                const submitting = ref(false);
                const isEdit = ref(false);
                
                const form = reactive({
                    name: '',
                    slug: '',
                    description: '',
                    color: '#0ea5e9',
                    type: 'user',
                    is_system: 0
                });

                const predefinedColors = [
                    '#0ea5e9', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6',
                    '#ec4899', '#14b8a6', '#f97316', '#06b6d4', '#6366f1'
                ];

                const generateSlug = () => {
                    if (!form.name) {
                        form.slug = '';
                        return;
                    }
                    form.slug = form.name
                        .toLowerCase()
                        .replace(/[^a-z0-9]+/g, '-')
                        .replace(/^-+|-+$/g, '');
                };

                const loadTagData = () => {
                    if (!props.editingTag) return;
                    isEdit.value = true;
                    form.name = props.editingTag.name || '';
                    form.slug = props.editingTag.slug || '';
                    form.description = props.editingTag.description || '';
                    form.color = props.editingTag.color || '#0ea5e9';
                    form.type = props.editingTag.type || 'user';
                    form.is_system = props.editingTag.is_system || 0;
                };

                const handleSubmit = async () => {
                    if (!form.name.trim()) {
                        ElMessage.error('Tag name is required');
                        return;
                    }

                    submitting.value = true;

                    try {
                        const response = await jQuery.post(ccspmailer_admin.ajax_url, {
                            action: 'ccspmailer_admin_action',
                            admin_action: isEdit.value ? 'edit_tag' : 'create_tag',
                            nonce: ccspmailer_admin.nonce,
                            tag_id: isEdit.value ? props.editingTag.id : 0,
                            name: form.name,
                            slug: form.slug,
                            description: form.description,
                            color: form.color,
                            type: form.type
                        });

                        if (response.success) {
                            ElNotification({
                                title: isEdit.value ? 'Tag Updated' : 'Tag Created',
                                message: response.data.message || (isEdit.value ? 'Tag updated successfully' : 'Tag created successfully'), 
                                position:'bottom-right',
                                type: 'success',
                                duration: 3000
                            });
                            emit('save');
                            handleClose();
                        } else {
                            ElNotification({
                                title: 'Error',
                                message: response.data || 'Error occurred',
                                position:'bottom-right',
                                type: 'error',
                                duration: 3000
                            });
                        }
                    } catch (error) {
                        ElNotification({
                            title: 'Error',
                            message: 'Error saving tag',
                            position:'bottom-right',
                            type: 'error',
                            duration: 3000
                        });

                        console.error('Error:', error);
                    } finally {
                        submitting.value = false;
                    }
                };

                const handleClose = () => {
                    form.name = '';
                    form.slug = '';
                    form.description = '';
                    form.color = '#0ea5e9';
                    form.type = 'user';
                    form.is_system = 0;
                    isEdit.value = false;
                    emit('close');
                };

                watch(() => props.visible, (newVal) => {
                    if (newVal && props.editingTag) {
                        loadTagData();
                    }
                });

                return {
                    loadingData,
                    submitting,
                    isEdit,
                    form,
                    predefinedColors,
                    generateSlug,
                    handleSubmit,
                    handleClose
                };
            }
        };

        /**
         * Add Subscribers to Tag Modal Component
         */
        const AddSubscribersModal = {
            template: `
                <el-dialog
                    :model-value="visible"
                    title="Add Subscribers to Tag"
                    width="700px"
                    @close="handleClose"
                    @update:model-value="(val) => !val && handleClose()"
                >
                    <div v-if="loading" style="text-align: center; padding: 40px;">
                        <div style="font-size: 24px; color: #0ea5e9; margin-bottom: 12px;">
                            <i class="fas fa-spinner fa-spin"></i>
                        </div>
                        <p style="color: #64748b;">Loading subscribers...</p>
                    </div>

                    <div v-if="!loading" style="margin-bottom: 20px;">
                        <el-input
                            v-model="searchQuery"
                            placeholder="Search by name or email..."
                            clearable
                            @input="handleSearch"
                        >
                            <template #prefix>
                                <i class="fas fa-search"></i>
                            </template>
                        </el-input>
                    </div>

                    <el-table
                        v-if="!loading"
                        v-loading="loading"
                        :data="filteredSubscribers"
                        stripe
                        style="width: 100%; margin-bottom: 20px;"
                        height="400"
                        @selection-change="handleSelectionChange"
                    >
                        <el-table-column type="selection" width="50"></el-table-column>
                        <el-table-column prop="email" label="Email" min-width="200"></el-table-column>
                        <el-table-column prop="first_name" label="First Name" width="120"></el-table-column>
                        <el-table-column prop="last_name" label="Last Name" width="120"></el-table-column>
                    </el-table>

                    <template #footer>
                        <el-button @click="handleClose">Cancel</el-button>
                        <el-button 
                            type="primary" 
                            @click="handleAddSubscribers" 
                            :disabled="selectedSubscribers.length === 0"
                            :loading="adding"
                        >
                            <i class="fas fa-plus"></i> Add {{ selectedSubscribers.length }} Subscriber(s)
                        </el-button>
                    </template>
                </el-dialog>
            `,

            props: {
                visible: Boolean,
                tagId: Number
            },

            emits: ['added', 'close'],

            setup(props, { emit }) {
                const loading = ref(false);
                const adding = ref(false);
                const searchQuery = ref('');
                const allSubscribers = ref([]);
                const selectedSubscribers = ref([]);

                const filteredSubscribers = computed(() => {
                    if (!searchQuery.value) return allSubscribers.value;
                    return allSubscribers.value.filter(sub =>
                        sub.email.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
                        (sub.first_name && sub.first_name.toLowerCase().includes(searchQuery.value.toLowerCase())) ||
                        (sub.last_name && sub.last_name.toLowerCase().includes(searchQuery.value.toLowerCase()))
                    );
                });

                const loadSubscribers = async () => {
                    loading.value = true;
                    try {
                        const response = await jQuery.post(ccspmailer_admin.ajax_url, {
                            action: 'ccspmailer_admin_action',
                            admin_action: 'get_all_active_subscribers',
                            nonce: ccspmailer_admin.nonce
                        });

                        if (response.success) {
                            allSubscribers.value = response.data || [];
                            ElNotification({
                                title: 'Subscribers Loaded',
                                message: allSubscribers.value.length + ' active subscriber(s) loaded',
                                position:'bottom-right',
                                type: 'success',
                                duration: 3000
                            });


                        } else {
                            ElNotification({
                                title: 'Error',
                                message: 'Failed to load subscribers',
                                position:'bottom-right',
                                type: 'error',
                                duration: 3000
                            });

                        }
                    } catch (error) {
                        ElNotification({
                            title: 'Error', 
                            message: 'Error loading subscribers' + (error.message ? ': ' + error.message : ''),
                            position:'bottom-right',
                            type: 'error',
                            duration: 3000  

                        });

                        console.error('Error:', error);
                    } finally {
                        loading.value = false;
                    }
                };

                const handleSearch = () => {
                    // Filtered list is computed automatically
                };

                const handleSelectionChange = (selection) => {
                    selectedSubscribers.value = selection;
                };

                const handleAddSubscribers = async () => {
                    if (selectedSubscribers.value.length === 0) {
                        ElNotification({
                            title: 'No Subscribers Selected',
                            message: 'Please select at least one subscriber to add to the tag.',
                            position:'bottom-right',
                            type: 'warning',
                            duration: 3000
                        });


                        return;
                    }

                    adding.value = true;
                    try {
                        const subscriberIds = selectedSubscribers.value.map(s => s.id);
                        const response = await jQuery.post(ccspmailer_admin.ajax_url, {
                            action: 'ccspmailer_admin_action',
                            admin_action: 'add_subscribers_to_tag',
                            nonce: ccspmailer_admin.nonce,
                            tag_id: props.tagId,
                            subscriber_ids: subscriberIds
                        });

                        if (response.success) {

                            ElNotification({
                                title: 'Subscribers Added',
                                message: response.data.message || 'Subscribers added to tag',
                                position:'bottom-right',
                                type: 'success',
                                duration: 3000
                            });
                            emit('added');
                            handleClose();
                        } else {
                            ElNotification({
                                title: 'Error',
                                message: response.data || 'Error occurred',
                                position:'bottom-right',
                                type: 'error',
                                duration: 3000
                            });
                        }
                    } catch (error) {
                        ElNotification({
                            title: 'Error',
                            message: 'Error adding subscribers',
                            position:'bottom-right',
                            type: 'error',
                            duration: 3000
                        });
                        console.error('Error:', error);
                    } finally {
                        adding.value = false;
                    }
                };

                const handleClose = () => {
                    searchQuery.value = '';
                    selectedSubscribers.value = [];
                    emit('close');
                };

                watch(() => props.visible, (newVal) => {
                    if (newVal) {
                        loadSubscribers();
                    }
                });

                return {
                    loading,
                    adding,
                    searchQuery,
                    filteredSubscribers,
                    selectedSubscribers,
                    handleSearch,
                    handleSelectionChange,
                    handleAddSubscribers,
                    handleClose
                };
            }
        };

        /**
         * View Tagged Subscribers Drawer Component
         */
        const ViewTaggedSubscribersDrawer = {
            template: `
                <el-drawer
                    :model-value="visible"
                    :title="'Subscribers Tagged: ' + (tag?.name || '')"
                    size="70%"
                    @close="handleClose"
                >
                    <div v-if="loading" style="text-align: center; padding: 40px;">
                        <div style="font-size: 24px; color: #0ea5e9; margin-bottom: 12px;">
                            <i class="fas fa-spinner fa-spin"></i>
                        </div>
                        <p style="color: #64748b;">Loading subscribers...</p>
                    </div>

                    <div v-if="!loading" style="display: flex; flex-direction: column; height: 100%; gap: 16px;">
                        <!-- Search Bar -->
                        <div style="display: flex; gap: 12px; align-items: center;">
                            <el-input
                                v-model="searchQuery"
                                placeholder="Search subscribers..."
                                clearable
                                @input="handleSearch"
                                style="flex: 1;"
                            >
                                <template #prefix>
                                    <i class="fas fa-search"></i>
                                </template>
                            </el-input>
                            <el-button
                                type="primary"
                                @click="showAddModal = true"
                                style="white-space: nowrap;"
                            >
                                <i class="fas fa-plus"></i> Add Subscribers
                            </el-button>
                        </div>

                        <!-- Subscribers Table -->
                        <div style="flex: 1; overflow: auto;">
                            <el-table
                                v-loading="loading"
                                :data="paginatedSubscribers"
                                stripe
                                style="width: 100%;"
                                height="auto"
                            >
                                <el-table-column prop="email" label="Email" min-width="180" show-overflow-tooltip></el-table-column>
                                <el-table-column prop="first_name" label="First Name" width="120"></el-table-column>
                                <el-table-column prop="last_name" label="Last Name" width="120"></el-table-column>
                                <el-table-column label="Status" width="100" align="center">
                                    <template #default="{ row }">
                                        <el-tag :type="row.status === 'subscribed' || row.status === 'active' ? 'success' : 'info'">
                                            {{ row.status }}
                                        </el-tag>
                                    </template>
                                </el-table-column>
                                <el-table-column label="Tagged" width="140" align="center">
                                    <template #default="{ row }">
                                        {{ formatDate(row.tagged_at) }}
                                    </template>
                                </el-table-column>
                                <el-table-column label="Action" width="90" align="center" fixed="right">
                                    <template #default="{ row }">
                                        <el-button
                                            type="danger"
                                            size="small"
                                            @click="handleRemoveSubscriber(row.id)"
                                            :loading="removingId === row.id"
                                            title="Remove tag"
                                        >
                                            <i class="fas fa-trash"></i>
                                        </el-button>
                                    </template>
                                </el-table-column>
                            </el-table>
                        </div>

                        <!-- Pagination -->
                        <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 12px; border-top: 1px solid #e5e7eb;">
                            <div style="color: #64748b; font-size: 14px;">
                                Total: <strong>{{ subscribers.length }}</strong> subscriber(s)
                            </div>
                            <el-pagination
                                v-model:current-page="pagination.currentPage"
                                v-model:page-size="pagination.pageSize"
                                :page-sizes="[10, 20, 50]"
                                :total="filteredSubscribers.length"
                                layout="sizes, prev, pager, next"
                                small
                            ></el-pagination>
                        </div>
                    </div>

                    <!-- Add Subscribers Modal inside Drawer -->
                    <AddSubscribersModal
                        :visible="showAddModal"
                        :tag-id="tag?.id"
                        @added="handleSubscribersAdded"
                        @close="showAddModal = false"
                    ></AddSubscribersModal>

                    <!-- Drawer Footer Actions -->
                    <template #footer>
                        <div style="display: flex; justify-content: flex-end; gap: 8px;">
                            <el-button @click="handleClose">Close</el-button>
                        </div>
                    </template>
                </el-drawer>
            `,

            components: { AddSubscribersModal },

            props: {
                visible: Boolean,
                tag: Object
            },

            emits: ['close'],

            setup(props, { emit }) {
                const loading = ref(false);
                const searchQuery = ref('');
                const subscribers = ref([]);
                const removingId = ref(null);
                const showAddModal = ref(false);

                const pagination = reactive({
                    currentPage: 1,
                    pageSize: 10
                });

                const filteredSubscribers = computed(() => {
                    if (!searchQuery.value) return subscribers.value;
                    return subscribers.value.filter(sub =>
                        sub.email.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
                        (sub.first_name && sub.first_name.toLowerCase().includes(searchQuery.value.toLowerCase())) ||
                        (sub.last_name && sub.last_name.toLowerCase().includes(searchQuery.value.toLowerCase()))
                    );
                });

                const paginatedSubscribers = computed(() => {
                    const start = (pagination.currentPage - 1) * pagination.pageSize;
                    const end = start + pagination.pageSize;
                    return filteredSubscribers.value.slice(start, end);
                });

                const loadSubscribers = async () => {
                    if (!props.tag) return;
                    loading.value = true;
                    try {
                        const response = await jQuery.post(ccspmailer_admin.ajax_url, {
                            action: 'ccspmailer_admin_action',
                            admin_action: 'get_tagged_subscribers',
                            nonce: ccspmailer_admin.nonce,
                            tag_id: props.tag.id
                        });

                        if (response.success) {
                            subscribers.value = response.data || [];
                            ElNotification({
                                title: 'Subscribers Loaded',
                                message: subscribers.value.length + ' subscriber(s) tagged with "' + props.tag.name + '"',
                                position:'bottom-right',
                                type: 'success',
                                duration: 3000
                            });
                            
                        } else {
                            ElNotification({
                                title: 'Error',
                                message: 'Failed to load subscribers',
                                position:'bottom-right',
                                type: 'error',
                                duration: 3000
                            });
                        }
                    } catch (error) {
                        ElNotification({
                            title: 'Error',
                            message: 'Error loading subscribers',
                            position:'bottom-right',
                            type: 'error',
                            duration: 3000
                        });
                        console.error('Error:', error);
                    } finally {
                        loading.value = false;
                    }
                };

                const handleSearch = () => {
                    pagination.currentPage = 1;
                };

                const formatDate = (date) => {
                    if (!date) return '-';
                    return new Date(date).toLocaleDateString();
                };

                const handleRemoveSubscriber = async (subscriberId) => {
                    if (!confirm('Remove tag from this subscriber?')) return;

                    removingId.value = subscriberId;
                    try {
                        const response = await jQuery.post(ccspmailer_admin.ajax_url, {
                            action: 'ccspmailer_admin_action',
                            admin_action: 'remove_subscriber_from_tag',
                            nonce: ccspmailer_admin.nonce,
                            tag_id: props.tag.id,
                            subscriber_id: subscriberId
                        });

                        if (response.success) {
                            ElNotification({
                                title: 'Subscriber Updated',
                                message: 'Tag removed from subscriber',
                                position:'bottom-right',
                                type: 'success',
                                duration: 3000
                            });

                            loadSubscribers();
                        } else {
                            ElNotification({
                                title: 'Error',
                                message: response.data || 'Error occurred',
                                position:'bottom-right',
                                type: 'error',
                                duration: 3000
                            });
                        }
                    } catch (error) {
                        ElNotification({
                            title: 'Error',
                            message: 'Error removing tag',
                            position:'bottom-right',
                            type: 'error',
                            duration: 3000
                        });
                        console.error('Error:', error);
                    } finally {
                        removingId.value = null;
                    }
                };

                const handleSubscribersAdded = () => {
                    loadSubscribers();
                };

                const handleClose = () => {
                    searchQuery.value = '';
                    subscribers.value = [];
                    pagination.currentPage = 1;
                    emit('close');
                };

                watch(() => props.visible, (newVal) => {
                    if (newVal && props.tag) {
                        loadSubscribers();
                    }
                });

                return {
                    loading,
                    searchQuery,
                    subscribers,
                    filteredSubscribers,
                    paginatedSubscribers,
                    removingId,
                    showAddModal,
                    pagination,
                    formatDate,
                    handleSearch,
                    handleRemoveSubscriber,
                    handleSubscribersAdded,
                    handleClose
                };
            }
        };


        /**
         * Main Tags Manager App
         */
const TagsManager = {
    name: 'TagsManager',

    template: `
                <div class="ccsp-tags-manager-wrapper">


                     <!-- ✅ NEW: PROFESSIONAL HEADER -->
                    <div class="ccsp-tags-header">
                        <div class="ccsp-tags-header-left">
                            <h1 class="ccsp-tags-page-title">
                                <i class="fas fa-tags"></i>
                                Tags & Labels
                            </h1>
                            <p class="ccsp-tags-page-subtitle">Organize and categorize subscribers with custom tags</p>
                        </div>
                        <el-button type="primary" @click="showCreateModal = true" class="ccsp-header-action-btn">
                            <i class="fas fa-plus"></i> Create Tag
                        </el-button>
                    </div>

                     <!-- ✅ NEW: STATS CARDS ROW -->
                    <el-row :gutter="16" class="ccsp-tags-stats-row">
                        <el-col :xs="24" :sm="12" :md="6" v-for="card in statsCards" :key="card.title">
                            <el-card shadow="hover" class="ccsp-tags-stat-card">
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

                    <!-- Toolbar -->
                    <div class="ccsp-tags-toolbar">
                        <div class="ccsp-tags-toolbar-left">
                            <el-input
                                v-model="searchQuery"
                                placeholder="Search tags..."
                                clearable
                                @input="handleSearch"
                                style="max-width: 400px;"
                            >
                                <template #prefix>
                                    <i class="fas fa-search"></i>
                                </template>
                            </el-input>
                        </div>
                        <div class="ccsp-tags-toolbar-right">
                            <el-button
                                type="primary"
                                @click="showCreateModal = true"
                            >
                                <i class="fas fa-plus"></i> Create Tag
                            </el-button>
                            <el-button @click="refreshTags">
                                <i class="fas fa-sync-alt"></i> Refresh
                            </el-button>
                        </div>
                    </div>

                    <!-- Loading State -->
                    <div v-if="loadingTags" class="ccsp-loading-container">
                        <div class="ccsp-spinner">
                            <i class="fas fa-spinner fa-spin"></i>
                        </div>
                        <p>Loading tags...</p>
                    </div>

                    <!-- Empty State -->
                    <div v-else-if="filteredTags.length === 0" class="ccsp-empty-state">
                        <i class="fas fa-tags"></i>
                        <h3>No Tags Yet</h3>
                        <p>Create your first tag to organize and manage subscribers</p>
                        <el-button type="primary" @click="showCreateModal = true">
                            <i class="fas fa-plus"></i> Create Your First Tag
                        </el-button>
                    </div>

                    <!-- Tags Table -->
                    <div v-else class="ccsp-tags-table-card">
                        <!-- Bulk Actions Bar -->
                        <div v-if="selectedTags.length > 0" class="ccsp-bulk-actions-bar">
                            <div class="bulk-info">
                                <i class="fas fa-check-square"></i>
                                {{ selectedTags.length }} tag(s) selected
                            </div>
                            <div class="bulk-actions">
                                <el-button
                                    type="danger"
                                    size="small"
                                    @click="handleBulkDelete"
                                    :loading="bulkDeleting"
                                >
                                    <i class="fas fa-trash"></i> Delete Selected
                                </el-button>
                            </div>
                        </div>
                        <el-card>
                            <el-table
                                :data="paginatedTags"
                                stripe
                                style="width: 100%"
                                @selection-change="handleSelectionChange"
                            >
                                <el-table-column type="selection" width="50"></el-table-column>
                                <el-table-column label="ID" width="70" align="center" sortable>
                                    <template #default="{ row }">
                                        <span style="">{{ row.id }}</span>
                                    </template>
                                </el-table-column>
                                <el-table-column label="Tag Name" min-width="280" sortable>
                                    <template #default="{ row }">
                                        <div class="ccsp-tag-name-cell">
                                            
                                            <div class="ccsp-tag-color-indicator" :style="{ backgroundColor: row.color || '#0ea5e9', color: 'white' }">
                                                <i class="fas fa-tag"></i>
                                            </div>
                                            
                                            <div class="ccsp-tag-info">
                                                <div class="tag-title">{{ row.name }}</div>

                                                <div style="display:flex;gap:4px;align-items:center;">
                                                    
                                                    <span
                                                        v-if="row.is_system == 1"
                                                        style="
                                                            display:inline-flex;
                                                            align-items:center;
                                                            gap:4px;
                                                            font-size:11px;
                                                            font-weight:600;
                                                            padding:2px 6px;
                                                            border-radius:4px;
                                                            background:#fef2f2;
                                                            color:#dc2626;
                                                        "
                                                    >
                                                        <i class="fas fa-lock" style="font-size:10px;"></i>
                                                        System
                                                    </span>

                                                    <span
                                                        v-else
                                                        class="tag-type"
                                                        :class="'type-' + row.type"
                                                    >
                                                        {{ row.type }}
                                                    </span>

                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </el-table-column>

                                <el-table-column label="Description" min-width="200">
                                    <template #default="{ row }">
                                        <span class="ccsp-tag-desc">
                                            {{ row.description || '-' }}
                                        </span>
                                    </template>
                                </el-table-column>

                                <el-table-column label="Subscribers" width="140" align="center" sortable>
                                    <template #default="{ row }">
                                        <div class="ccsp-subscriber-tag-count">
                                            <div class="tag-count-number">{{ row.subscriber_count || 0 }}</div>
                                            <div class="tag-count-label">Subscribers</div>
                                        </div>
                                    </template>
                                </el-table-column>

                                <el-table-column label="Created" width="160" align="center" sortable>
                                    <template #default="{ row }">
                                        <div class="ccsp-tag-date-cell">
                                            <div class="tag-date-text">{{ formatDate(row.created_at) }}</div>
                                            <div class="tag-date-ago">{{ formatDateAgo(row.created_at) }}</div>
                                        </div>
                                    </template>
                                </el-table-column>

                                <el-table-column label="Actions" width="220" align="center" fixed="right">
                                    <template #default="{ row }">
                                        <el-button-group>
                                            <el-button
                                                type="primary"
                                                size="small"
                                                @click="showViewDrawer = true; selectedTag = row"
                                                title="View subscribers"
                                            >
                                                <i class="fas fa-users"></i> View
                                            </el-button>

                                            <el-button
                                                type="info"
                                                size="small"
                                                @click="handleDuplicateTag(row)"
                                                :loading="duplicatingId === row.id"
                                                title="Duplicate tag"
                                            >
                                                <i class="fas fa-copy"></i> 
                                            </el-button>

                                            <el-button
                                                size="small"
                                                @click="showCreateModal = true; editingTag = row"
                                                :disabled="row.is_system == 1"
                                                title="Edit tag"
                                            >
                                                <i class="fas fa-edit"></i>
                                            </el-button>

                                            <el-button
                                                type="danger"
                                                size="small"
                                                @click="handleDeleteTag(row.id)"
                                                :disabled="row.is_system == 1"
                                                :loading="deletingId === row.id"
                                                title="Delete tag"
                                            >
                                                <i class="fas fa-trash"></i>
                                            </el-button>
                                        </el-button-group>
                                    </template>
                                </el-table-column>
                            </el-table>

                            <!-- Pagination -->
                            <div style="margin-top: 10px; padding: 10px; display: flex; justify-content: space-between; align-items: center;">
                                <div style="color: #64748b; font-size: 14px;">
                                    Total: {{ filteredTags.length }} tag(s)
                                </div>
                                <el-pagination
                                    v-model:current-page="pagination.currentPage"
                                    v-model:page-size="pagination.pageSize"
                                    :page-sizes="[10, 20, 50, 100]"
                                    :total="filteredTags.length"
                                    layout="sizes, prev, pager, next"
                                ></el-pagination>
                            </div>
                        </el-card>
                    </div>

                    

                    <!-- Modals -->
                    <CreateTagModal
                        :visible="showCreateModal"
                        :editing-tag="editingTag"
                        @save="handleTagSaved"
                        @close="showCreateModal = false; editingTag = null"
                    ></CreateTagModal>

                    <ViewTaggedSubscribersDrawer
                        :visible="showViewDrawer"
                        :tag="selectedTag"
                        @close="showViewDrawer = false; selectedTag = null"
                    ></ViewTaggedSubscribersDrawer>
                </div>
            `,

            components: {
                CreateTagModal,
                AddSubscribersModal,
                ViewTaggedSubscribersDrawer
            },

            setup() {
                const loadingTags = ref(false);
                const tags = ref([]);
                const searchQuery = ref('');
                const showCreateModal = ref(false);
                // const showViewModal = ref(false); Changed to drawer
                const editingTag = ref(null);
                const selectedTag = ref(null);
                const selectedTags = ref([]);
                const deletingId = ref(null);
                const bulkDeleting = ref(false);


                const duplicatingId = ref(null);
                const showViewDrawer = ref(false);  // Changed from showViewModal
    
                // ✅ NEW: Add stats data
                const statsCards = ref([
                    { title: 'Total Tags', value: '0', icon: 'fas fa-tags', color: '#0ea5e9', bgColor: '#e0f2fe', description: 'All tags' },
                    { title: 'Subscribers Tags', value: '0', icon: 'fas fa-users', color: '#10b981', bgColor: '#ecfdf5', description: 'Association across tags' },
                    { title: 'Avg per Tag', value: '0', icon: 'fas fa-chart-bar', color: '#f59e0b', bgColor: '#fefce8', description: 'Average members' },
                    { title: 'Last Created', value: '-', icon: 'fas fa-clock', color: '#8b5cf6', bgColor: '#f3e8ff', description: 'Most recent tag' }
                ]);

                const calculateStats = () => {
                    if (tags.value.length === 0) {
                        statsCards.value[0].value = '0';
                        statsCards.value[1].value = '0';
                        statsCards.value[2].value = '0';
                        statsCards.value[3].value = '-';
                        return;
                    }

                    // Total tags
                    const totalTags = tags.value.length;
                    statsCards.value[0].value = totalTags.toString();

                    // Total subscribers across all tags
                    const totalSubscribers = tags.value.reduce((sum, tag) => sum + parseInt(tag.subscriber_count || 0), 0);
                    statsCards.value[1].value = formatNumber(totalSubscribers);

                    // Average subscribers per tag
                    const avgPerTag = totalTags > 0 ? Math.round(totalSubscribers / totalTags) : 0;
                    statsCards.value[2].value = avgPerTag.toString();

                    // Last created tag (most recent by created_at)
                    if (tags.value.length > 0) {
                        const sorted = [...tags.value].sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
                        const lastTag = sorted[0];
                        statsCards.value[3].value = formatDateAgo(lastTag.created_at);
                    } else {
                        statsCards.value[3].value = '-';
                    }
                };

                const formatNumber = (num) => {
                    if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M';
                    if (num >= 1000) return (num / 1000).toFixed(1) + 'K';
                    return num.toString();
                };


                // new add stats ends 

                const pagination = reactive({
                    currentPage: 1,
                    pageSize: 10
                });

                const filteredTags = computed(() => {
                    if (!searchQuery.value) return tags.value;
                    return tags.value.filter(tag =>
                        tag.name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
                        (tag.description && tag.description.toLowerCase().includes(searchQuery.value.toLowerCase())) ||
                        (tag.slug && tag.slug.toLowerCase().includes(searchQuery.value.toLowerCase()))
                    );
                });

                const paginatedTags = computed(() => {
                    const start = (pagination.currentPage - 1) * pagination.pageSize;
                    const end = start + pagination.pageSize;
                    return filteredTags.value.slice(start, end);
                });

                const loadTags = async () => {
                    loadingTags.value = true;
                    try {
                        const response = await jQuery.post(ccspmailer_admin.ajax_url, {
                            action: 'ccspmailer_admin_action',
                            admin_action: 'get_tags_vue',
                            nonce: ccspmailer_admin.nonce
                        });

                        if (response.success) {
                            tags.value = response.data || [];

                             // ✅ NEW: Calculate stats after loading tags
                            calculateStats();
                                
                        } else {
                            ElNotification({
                                title: 'Error',
                                message: 'Failed to load tags', 
                                position:'bottom-right',
                                type: 'error',
                                duration: 3000
                             });

                        }
                    } catch (error) {
                        ElNotification({
                            title: 'Error',
                            message: 'Error loading tags',
                            position:'bottom-right',
                            type: 'error',
                            duration: 3000
                        });
                        console.error('Error:', error);
                    } finally {
                        loadingTags.value = false;
                    }
                };

                const handleSearch = () => {
                    pagination.currentPage = 1;
                };

                const refreshTags = () => {
                    pagination.currentPage = 1;
                    searchQuery.value = '';
                    loadTags();
                };

                const handleSelectionChange = (selection) => {
                    selectedTags.value = selection;
                };

                const handleTagSaved = () => {
                    loadTags();
                    editingTag.value = null;
                };

               
                const handleDeleteTag = async (tagId) => {
                    try {
                        await ElMessageBox.confirm(
                            'Are you sure you want to delete this tag? This action cannot be undone.',
                            'Delete Tag',
                            { confirmButtonText: 'Delete', cancelButtonText: 'Cancel', type: 'warning' }
                        );

                        deletingId.value = tagId;

                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: 'ccspmailer_admin_action',
                                admin_action: 'delete_tag',
                                tag_id: tagId,
                                nonce: ccspmailer_admin.nonce
                            })
                        });

                        const data = await response.json();

                        if (data.success) {
                                ElNotification({
                                    title: 'Tag Deleted',
                                    message: 'Tag deleted successfully',
                                    position:'bottom-right',
                                    type: 'success',
                                    duration: 3000
                                });
                            await loadTags();
                        } else {
                            ElNotification({
                                title: 'Error',
                                message: data.data || 'Failed to delete tag',
                                position:'bottom-right',
                                type: 'error',
                                duration: 3000
                            });
                        }

                    } catch (error) {
                        if (error !== 'cancel') {
                            console.error('Error:', error);
                            ElNotification({
                                title: 'Error',
                                message: 'Failed to delete tag',
                                position:'bottom-right',
                                type: 'error',
                                duration: 3000
                            });
                        }
                    } finally {
                        deletingId.value = null;
                    }
                };

                const handleBulkDelete = async () => {
                    if (selectedTags.value.length === 0) {
                        ElMessage.error('No tags selected');
                        return;
                    }

                    
                    try {
                        await ElMessageBox.confirm(
                            `Are you sure you want to delete ${selectedTags.value.length} tag(s)? This action cannot be undone.`,
                            'Delete Tag',
                            {
                                confirmButtonText: 'Delete',
                                cancelButtonText: 'Cancel',
                                type: 'warning',
                            }
                        );

                    } catch (e) {
                        // ❌ User cancelled → do nothing
                        return;
                    }
                   

                    bulkDeleting.value = true;
                    try {
                        const tagIds = selectedTags.value.map(t => t.id);
                        const response = await jQuery.post(ccspmailer_admin.ajax_url, {
                            action: 'ccspmailer_admin_action',
                            admin_action: 'delete_multiple_tags',
                            nonce: ccspmailer_admin.nonce,
                            tag_ids: tagIds
                        });

                        if (response.success) {
                            ElMessage.success('Tags deleted successfully');
                            loadTags();
                            selectedTags.value = [];
                        } else {
                            ElMessage.error(response.data || 'Error deleting tags');
                        }
                    } catch (error) {
                        ElMessage.error('Error deleting tags');
                        console.error('Error:', error);
                    } finally {
                        bulkDeleting.value = false;
                    }
                };

                const formatDate = (date) => {
                    if (!date) return '-';
                    return new Date(date).toLocaleDateString();
                };

                const formatDateAgo = (date) => {
                    if (!date) return '-';
                    const now = new Date();
                    const then = new Date(date);
                    const seconds = Math.floor((now - then) / 1000);

                    if (seconds < 60) return 'Just now';
                    const minutes = Math.floor(seconds / 60);
                    if (minutes < 60) return `${minutes}m ago`;
                    const hours = Math.floor(minutes / 60);
                    if (hours < 24) return `${hours}h ago`;
                    const days = Math.floor(hours / 24);
                    return `${days}d ago`;
                };

                const handleDuplicateTag = async (tag) => {
                    if (!confirm(`Duplicate tag "${tag.name}"?`)) return;

                    

                    duplicatingId.value = tag.id;
                    try {
                        const response = await jQuery.post(ccspmailer_admin.ajax_url, {
                            action: 'ccspmailer_admin_action',
                            admin_action: 'duplicate_tag',
                            nonce: ccspmailer_admin.nonce,
                            tag_id: tag.id
                        });

                        if (response.success) {

                            ElNotification({
                                title: 'Tag Duplicated',
                                message: 'Tag duplicated successfully',
                                position:'bottom-right',
                                type: 'success',
                                duration: 3000
                            });

                            loadTags();
                        } else {

                            ElNotification({
                                title: 'Error',
                                message: response.data || 'Failed to duplicate tag',
                                position:'bottom-right',
                                type: 'error',
                                duration: 3000
                            });

                        }
                    } catch (error) {
                        ElNotification({
                            title: 'Error',
                            message: 'Error duplicating tag',
                            position:'bottom-right',
                            type: 'error',
                            duration: 3000
                        });
                        console.error('Error:', error);
                    } finally {
                        duplicatingId.value = null;
                    }
                };

                onMounted(() => {
                    loadTags();
                });

                return {
                    loadingTags,
                    tags,
                    searchQuery,
                    showCreateModal,
                    // showViewModal,
                    showViewDrawer,  // Changed from showViewModal
                    duplicatingId,
                    handleDuplicateTag,
                    editingTag,
                    selectedTag,
                    selectedTags,
                    deletingId,
                    bulkDeleting,
                    pagination,
                    filteredTags,
                    paginatedTags,
                     statsCards,           // ✅ NEW
                    calculateStats,       // ✅ NEW
                    formatNumber,         // ✅ NEW
    
                    handleSearch,
                    refreshTags,
                    handleSelectionChange,
                    handleTagSaved,
                    handleDeleteTag,
                    handleBulkDelete,
                    formatDate,
                    formatDateAgo,
                    loadTags
                };
            }
        };

        // Use Element Plus
export default TagsManager;
export { TagsManager };

const container = document.getElementById(
    'ccspmailer-tags-panel'
);

if (container) {
    const app = createApp({
        name: 'TagsLegacyApp',
        template: '<TagsManager />',
        components: {
            TagsManager
        }
    });

    app.use(ElementPlus, {
        zIndex: 99999
    });

    window.__CCSP_LEGACY_APPS =
        window.__CCSP_LEGACY_APPS || {};

    window.__CCSP_LEGACY_APPS.tags = app;

    app.mount(container);

    console.log(
        '✅ Tags legacy Vue app mounted successfully!'
    );
}