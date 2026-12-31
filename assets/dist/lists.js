
import { createApp, ref, reactive, computed, onMounted, watch, nextTick } from 'vue';
import ElementPlus,{ElNotification, ElLoading, ElMessage, ElMessageBox} from 'element-plus';
import * as echarts from 'echarts';


        /**
         * Create/Edit List Modal Component
         */
        const CreateListModal = {
            template: `
                <el-dialog
                    :model-value="visible"
                    :title="isEdit ? 'Edit List' : 'Create New List'"
                    width="550px"
                    @close="handleClose"
                    @update:model-value="(val) => !val && handleClose()"
                    class="ccsp-newlist-create"
                >
                    <div v-if="loadingData" style="text-align: center; padding: 40px;">
                        <div style="font-size: 24px; color: #0ea5e9; margin-bottom: 12px;">
                            <i class="fas fa-spinner fa-spin"></i>
                        </div>
                        <p style="color: #64748b;">Loading list data...</p>
                    </div>

                    <el-form v-if="!loadingData" :model="form" label-width="130px" @submit.prevent="handleSubmit">
                        <el-form-item label="List Name" required>
                            <el-input
                                v-model="form.name"
                                placeholder="e.g., Premium Subscribers"
                                clearable
                                @input="generateSlug"
                            ></el-input>
                        </el-form-item>

                        <el-form-item label="Slug" v-if ="!isEdit">
                            <div style="display: flex;  gap: 8px; align-items: center; width: 100%;">
                                <el-input
                                    v-model="form.slug"
                                    placeholder="Auto-generated from name"
                                    clearable
                                ></el-input>
                            </div>
                            <small style="color: #94a3b8; margin-top: 4px; display: block;">
                                URL-friendly identifier for this list
                            </small>
                        </el-form-item>

                        <el-form-item label="Description">
                            <el-input
                                v-model="form.description"
                                type="textarea"
                                rows="3"
                                placeholder="Optional description for this list..."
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

                          
                        <!--NOo need -->
                      <!--  <el-form-item label="Type">
                            <el-select v-model="form.type" placeholder="Select list type">
                                <el-option label="Standard List" value="list"></el-option>
                                <el-option label="Dynamic Segment" value="segment"></el-option>
                                <el-option label="Group" value="group"></el-option>
                            </el-select>
                        </el-form-item> -->

                        <el-form-item label="Visibility">
                            <el-select v-model="form.visibility" placeholder="Select visibility">
                                <el-option label="Private" value="private"></el-option>
                                <el-option label="Public" value="public"></el-option>
                            </el-select>
                        </el-form-item>

                        <el-form-item v-if="form.type === 'segment'" label="Conditions">
                            <el-input
                                v-model="form.conditions"
                                type="textarea"
                                rows="3"
                                placeholder="JSON conditions for dynamic segment..."
                            ></el-input>
                        </el-form-item>
                    </el-form>

                    <template #footer>
                        <el-button @click="handleClose">Cancel</el-button>
                        <el-button type="primary" @click="handleSubmit" :loading="submitting">
                            {{ isEdit ? 'Update List' : 'Create List' }}
                        </el-button>
                    </template>
                </el-dialog>
            `,

            props: {
                visible: Boolean,
                editingList: Object
            },

            emits: ['save', 'close'],

            setup(props, { emit }) {
                const submitting = ref(false);
                const loadingData = ref(false);
                const isEdit = ref(false);
                const form = reactive({
                    id: null,
                    name: '',
                    slug: '',
                    description: '',
                    type: 'list',
                    visibility: 'private',
                    color: '#0ea5e9',
                    conditions: ''
                });

                const predefinedColors = ref([
                    '#0ea5e9', '#06b6d4', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899',
                ]);

                const generateSlug = () => {
                    if (!isEdit.value) {
                        form.slug = form.name.toLowerCase()
                            .replace(/[^\w\s-]/g, '')
                            .replace(/\s+/g, '-')
                            .replace(/-+/g, '-')
                            .substring(0, 50);
                    }
                };

                const handleSubmit = async () => {
                    if (!form.name.trim()) {
                        ElNotification({
                            title: 'Success',
                            message: 'Please enter a list name',
                            type: 'success',
                            duration: 3000,
                            position: 'bottom-right'
                        });
                        return;
                    }
                    // if (!form.slug.trim()) {
                    //     ElNotification({
                    //         title: 'Error',
                    //         message: 'Please enter a slug',
                    //         type: 'error',
                    //         duration: 3000,
                    //         position: 'bottom-right'
                    //     });
                    //     return;
                    // }

                    submitting.value = true;

                    try {
                        const formData = new URLSearchParams({
                            action: 'ccspmailer_admin_action',
                            admin_action: isEdit.value ? 'edit_list' : 'create_list',
                            nonce: ccspmailer_admin.nonce,
                            list_id: form.id || 0,
                            list_name: form.name,
                            slug: form.slug,
                            list_description: form.description,
                            type: form.type,
                            visibility: form.visibility,
                            color: form.color,
                            conditions: form.conditions
                        });

                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: formData
                        });

                        const data = await response.json();

                        if (data.success) {
                            ElNotification({
                                title: 'Success',
                                message: isEdit.value ? 'List updated successfully!' : 'List created successfully!',
                                type: 'success',
                                duration: 3000,
                                position: 'bottom-right'
                            });
                            emit('save');
                            handleClose();
                        } else {
                            ElNotification({
                                title: 'Error',
                                message: data.data || 'Failed to save list',
                                type: 'error',
                                duration: 3000,
                                position: 'bottom-right'
                            });
                        }
                    } catch (error) {
                        console.error('Error saving list:', error);
                        ElNotification({
                            title: 'Error',
                            message: 'An error occurred while saving',
                            type: 'error',
                            duration: 3000,
                            position: 'bottom-right'
                        });
                    } finally {
                        submitting.value = false;
                    }
                };

                const handleClose = () => {
                    resetForm();
                    emit('close');
                };

                const resetForm = () => {
                    form.id = null;
                    form.name = '';
                    form.slug = '';
                    form.description = '';
                    form.type = 'list';
                    form.visibility = 'private';
                    form.color = '#0ea5e9';
                    form.conditions = '';
                    isEdit.value = false;
                    loadingData.value = false;
                };

                const loadEditData = async (listData) => {
                    if (!listData || !listData.id) {
                        return;
                    }

                    loadingData.value = true;
                    isEdit.value = true;

                    try {
                        form.id = listData.id;
                        form.name = listData.name || '';
                        form.slug = listData.slug || '';
                        form.description = listData.description || '';
                        form.type = listData.type || 'list';
                        form.visibility = listData.visibility || 'private';
                        form.color = listData.color || '#0ea5e9';
                        form.conditions = listData.conditions || '';
                    } catch (error) {
                        console.error('Error loading edit data:', error);
                        ElNotification({
                            title: 'Error',
                            message: 'Failed to load list data',
                            type: 'error',
                            duration: 3000,
                            position: 'bottom-right'
                        });
                    } finally {
                        loadingData.value = false;
                    }
                };

                // Watch for changes to editingList prop
                watch(() => props.editingList, (newVal) => {
                    if (newVal && newVal.id && props.visible) {
                        loadEditData(newVal);
                    }
                }, { deep: true });

                // Also check when modal becomes visible
                watch(() => props.visible, (newVal) => {
                    if (newVal && props.editingList && props.editingList.id) {
                        loadEditData(props.editingList);
                    } else if (newVal) {
                        resetForm();
                    }
                });

                return {
                    form,
                    submitting,
                    isEdit,
                    loadingData,
                    predefinedColors,
                    generateSlug,
                    handleSubmit,
                    handleClose
                };
            }
        };

        /**
         * Add Subscribers Modal Component
         */
        const AddSubscribersModal = {
            template: `
                <el-dialog
                    :model-value="visible"
                    title="Add Subscribers to List"
                    width="700px"
                    style="top: -10vh; max-height: 100%;"
                    :body-style="{ paddingTop: '0', paddingBottom: '0' }"
                    @close="handleClose"
                    @update:model-value="(val) => !val && handleClose()"
                >
                    <div v-if="loading" style="text-align: center; padding: 40px;">
                        <div style="font-size: 24px; color: #0ea5e9; margin-bottom: 12px;">
                            <i class="fas fa-spinner fa-spin"></i>
                        </div>
                        <p style="color: #64748b;">Loading subscribers...</p>
                    </div>

                    <div v-if="!loading" style="margin-bottom: 10px; ">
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
                        style="width: 100%; "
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
                listId: Number
            },

            emits: ['added', 'close'],

            setup(props, { emit }) {
                const subscribers = ref([]);
                const selectedSubscribers = ref([]);
                const searchQuery = ref('');
                const adding = ref(false);
                const loading = ref(false);

                const filteredSubscribers = computed(() => {
                    if (!searchQuery.value) return subscribers.value;
                    
                    const query = searchQuery.value.toLowerCase();
                    return subscribers.value.filter(sub =>
                        (sub.email || '').toLowerCase().includes(query) ||
                        (sub.first_name || '').toLowerCase().includes(query) ||
                        (sub.last_name || '').toLowerCase().includes(query)
                    );
                });

                const fetchSubscribers = async () => {
                    loading.value = true;
                    try {
                        const formData = new URLSearchParams({
                            action: 'ccspmailer_admin_action',
                            admin_action: 'get_all_active_subscribers',
                            nonce: ccspmailer_admin.nonce
                        });

                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: formData
                        });

                        const data = await response.json();
                        if (data.success) {
                            subscribers.value = Array.isArray(data.data) ? data.data : [];
                            ElNotification({
                                title: 'Success',
                                message: `${subscribers.value.length} subscribers loaded successfully!`,
                                position: 'bottom-right',
                                type: 'success',
                                duration: 3000
                            });
                            console.log('✅ Subscribers loaded:', subscribers.value.length);
                        } else {
                            ElNotification({
                                title: 'Error',
                                message: 'Failed to load subscribers',
                                position: 'bottom-right',
                                type: 'error',
                                duration: 3000
                            });
                        }
                    } catch (error) {
                        console.error('Error fetching subscribers:', error);
                        ElNotification({
                            title: 'Error',
                            message: 'Failed to load subscribers',
                            position: 'bottom-right',
                            type: 'error',
                            duration: 3000
                        });
                    } finally {
                        loading.value = false;
                    }
                };

                const handleSelectionChange = (selection) => {
                    selectedSubscribers.value = selection;
                };

                const handleSearch = () => {
                    // Filtering handled by computed property
                };

                const handleAddSubscribers = async () => {
                    if (selectedSubscribers.value.length === 0) {
                        ElNotification({
                            title: 'Warning',
                            message: 'Please select at least one subscriber',
                            position: 'bottom-right',
                            type: 'warning',
                            duration: 3000
                        });
                        return;
                    }

                    adding.value = true;

                    try {
                        const subscriberIds = selectedSubscribers.value.map(s => s.id);
                        const formData = new URLSearchParams({
                            action: 'ccspmailer_admin_action',
                            admin_action: 'add_subscribers_to_list',
                            nonce: ccspmailer_admin.nonce,
                            list_id: props.listId
                        });

                        subscriberIds.forEach(id => {
                            formData.append('subscriber_ids[]', id);
                        });

                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: formData
                        });

                        const data = await response.json();

                        if (data.success) {
                            ElNotification({
                                title: 'Success',
                                message: `${selectedSubscribers.value.length} subscriber(s) added successfully!`,
                                position: 'bottom-right',
                                type: 'success',
                                duration: 3000
                            });
                            emit('added');
                            handleClose();
                        } else {
                            ElNotification({
                                title: 'Error',
                                message: data.data || 'Failed to add subscribers',
                                position: 'bottom-right',
                                type: 'error',
                                duration: 3000
                            });
                        }
                    } catch (error) {
                        console.error('Error adding subscribers:', error);
                        ElNotification({
                            title: 'Error',
                            message: 'An error occurred while adding subscribers',
                            position: 'bottom-right',
                            type: 'error',
                            duration: 3000
                        });
                           
                    } finally {
                        adding.value = false;
                    }
                };

                const handleClose = () => {
                    selectedSubscribers.value = [];
                    searchQuery.value = '';
                    emit('close');
                };

                watch(() => props.visible, (newVal) => {
                    if (newVal) {
                        fetchSubscribers();
                    }
                });

                return {
                    subscribers,
                    selectedSubscribers,
                    searchQuery,
                    adding,
                    loading,
                    filteredSubscribers,
                    handleSelectionChange,
                    handleSearch,
                    handleAddSubscribers,
                    handleClose
                };
            }
        };

        /**
         * View Members Modal Component -> TRANSFORMED TO DRAWER
         */
        const ViewMembersModal = {
            template: `
                <el-drawer
                    :model-value="visible"
                    title="List Members"
                    direction="rtl"
                    size="70%"
                    custom-class="ccsp-members-drawer"
                    @close="handleClose"
                    @update:model-value="(val) => !val && handleClose()"
                >
                    <!-- Custom Header Content -->
                    <template #header>
                        <div class="ccsp-drawer-header" v-if="list">
                            <div class="header-top">
                                <h3>{{ list.name }}</h3>
                            </div>
                            <div class="header-badges">
                                <el-tag :color="list.color || '#0ea5e9'" effect="dark" style="border:none;">
                                    <i class="fas fa-list"></i> {{ formatType(list.type) }}
                                </el-tag>
                                <el-tag :type="list.visibility === 'public' ? 'success' : 'info'" effect="plain">
                                    <i :class="list.visibility === 'public' ? 'fas fa-globe' : 'fas fa-lock'"></i> {{ formatVisibility(list.visibility) }}
                                </el-tag>
                                <el-tag type="warning" effect="plain">
                                    <i class="fas fa-users"></i> {{ formatNumber(list.subscriber_count) }} Members
                                </el-tag>
                            </div>
                        </div>
                    </template>

                    <!-- Body Content -->
                    <div class="ccsp-drawer-body">
                        <!-- Loading State -->
                        <div v-if="loading" class="ccsp-drawer-loading">
                            <div style="font-size: 24px; color: #0ea5e9; margin-bottom: 12px;">
                                <i class="fas fa-spinner fa-spin"></i>
                            </div>
                            <p style="color: #64748b;">Loading members...</p>
                        </div>

                        <div v-if="!loading" class="ccsp-listdrawer-content">
                            <!-- Toolbar -->
                            <div class="ccsp-drawer-toolbar">
                                <el-input
                                    v-model="searchQuery"
                                    placeholder="Search by name or email..."
                                    clearable
                                    @input="handleSearch"
                                    style="width: 300px;"
                                >
                                    <template #prefix><i class="fas fa-search"></i></template>
                                </el-input>
                                
                                <div style="flex: 1;"></div>

                                <el-button type="primary" @click="showAddModal = true">
                                    <i class="fas fa-plus"></i> Add Subscribers
                                </el-button>
                            </div>

                            <!-- Table Container -->
                            <div class="ccsp-drawer-table-container">
                                <el-table
                                    :data="paginatedMembers"
                                    stripe
                                    style="width: 100%; height: 100%;"
                                >
                                    <el-table-column prop="email" label="Email" min-width="220">
                                        <template #default="{ row }">
                                            <span style="font-weight: 500;">{{ row.email }}</span>
                                        </template>
                                    </el-table-column>
                                    <el-table-column prop="first_name" label="First Name" width="140"></el-table-column>
                                    <el-table-column prop="last_name" label="Last Name" width="140"></el-table-column>
                                    <el-table-column label="Status" width="120" align="center">
                                        <template #default="{ row }">
                                            <el-tag :type="row.status === 'active' ? 'success' : 'info'" size="small">
                                                {{ row.status }}
                                            </el-tag>
                                        </template>
                                    </el-table-column>
                                    <el-table-column label="Subscribed At" width="160" align="center">
                                        <template #default="{ row }">
                                            {{ formatDate(row.subscribed_at) }}
                                        </template>
                                    </el-table-column>
                                    <el-table-column label="Action" width="100" align="center" fixed="right">
                                        <template #default="{ row }">
                                            <el-button type="danger" size="small" @click="handleRemoveSubscriber(row.id)" :loading="removingId === row.id" title="Remove from list">
                                                <i class="fas fa-trash"></i>
                                            </el-button>
                                        </template>
                                    </el-table-column>
                                </el-table>
                            </div>

                            <!-- Pagination -->
                            <div class="ccsp-drawer-pagination">
                                <div style="color: #64748b; font-size: 14px;">
                                    Showing {{ (pagination.currentPage - 1) * pagination.pageSize + 1 }} to 
                                    {{ Math.min(pagination.currentPage * pagination.pageSize, filteredMembers.length) }} 
                                    of {{ filteredMembers.length }} entries
                                </div>
                                <el-pagination
                                    v-model:current-page="pagination.currentPage"
                                    v-model:page-size="pagination.pageSize"
                                    :page-sizes="[10, 20, 50, 100]"
                                    :total="filteredMembers.length"
                                    layout="sizes, prev, pager, next"
                                ></el-pagination>
                            </div>
                        </div>

                        <!-- Nested Add Subscribers Modal -->
                        <AddSubscribersModal
                            :visible="showAddModal"
                            :list-id="list?.id"
                            @added="handleSubscribersAdded"
                            @close="showAddModal = false"
                        ></AddSubscribersModal>
                    </div>
                </el-drawer>
            `,
            components: { AddSubscribersModal },
            props: { visible: Boolean, list: Object },
            emits: ['close'],
            setup(props, { emit }) {
                const members = ref([]); const loading = ref(false); const removingId = ref(null); const showAddModal = ref(false); const searchQuery = ref('');
                const pagination = reactive({ currentPage: 1, pageSize: 20 });

                const filteredMembers = computed(() => {
                    if (!searchQuery.value) return members.value;
                    const query = searchQuery.value.toLowerCase();
                    return members.value.filter(member =>
                        (member.email || '').toLowerCase().includes(query) ||
                        (member.first_name || '').toLowerCase().includes(query) ||
                        (member.last_name || '').toLowerCase().includes(query)
                    );
                });

                const paginatedMembers = computed(() => {
                    const start = (pagination.currentPage - 1) * pagination.pageSize;
                    const end = start + pagination.pageSize;
                    return filteredMembers.value.slice(start, end);
                });

                const fetchMembers = async () => {
                    if (!props.list?.id) return;
                    loading.value = true;
                    try {
                        const formData = new URLSearchParams({ action: 'ccspmailer_admin_action', admin_action: 'get_list_subscribers', nonce: ccspmailer_admin.nonce, list_id: props.list.id });
                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', { method: 'POST', body: formData });
                        const data = await response.json();
                        if (data.success) { members.value = Array.isArray(data.data) ? data.data : []; pagination.currentPage = 1; }
                        else { ElNotification({ title: 'Error', message: 'Failed to load members', position: 'bottom-right', type: 'error', duration: 3000 }); }
                    } catch (error) { console.error('Error fetching members:', error); } finally { loading.value = false; }
                };

                const handleSearch = () => { pagination.currentPage = 1; };

                const handleRemoveSubscriber = async (subscriberId) => {
                    try {
                        await ElMessageBox.confirm('Remove this subscriber from the list?', 'Remove Subscriber', { confirmButtonText: 'Remove', cancelButtonText: 'Cancel', type: 'warning' });
                        removingId.value = subscriberId;
                        const formData = new URLSearchParams({ action: 'ccspmailer_admin_action', admin_action: 'remove_subscriber_from_list', nonce: ccspmailer_admin.nonce, subscriber_id: subscriberId, list_id: props.list.id });
                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', { method: 'POST', body: formData });
                        const data = await response.json();
                        if (data.success) { ElNotification({ title: 'Success', message: 'Subscriber removed!', position: 'bottom-right', type: 'success', duration: 3000 }); await fetchMembers(); }
                        else { ElNotification({ title: 'Error', message: data.data || 'Failed', position: 'bottom-right', type: 'error', duration: 3000 }); }
                    } catch (error) { if (error !== 'cancel') console.error(error); } finally { removingId.value = null; }
                };

                const handleSubscribersAdded = () => { fetchMembers(); };
                const handleClose = () => { members.value = []; searchQuery.value = ''; pagination.currentPage = 1; showAddModal.value = false; emit('close'); };

                const formatDate = (dateString) => { if (!dateString) return 'N/A'; const date = new Date(dateString); return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' }); };
                
                // Helper functions for the header badges
                const formatType = (type) => { const types = { 'list': 'Standard List', 'segment': 'Dynamic Segment', 'group': 'Group', 'system': 'System' }; return types[type] || type; };
                const formatVisibility = (visibility) => { return visibility === 'public' ? 'Public' : 'Private'; };
                const formatNumber = (num) => { if (!num) return '0'; return parseInt(num).toLocaleString(); };

                watch(() => props.visible, (newVal) => { if (newVal && props.list?.id) fetchMembers(); });

                return {
                    members, loading, removingId, showAddModal, searchQuery, pagination, filteredMembers, paginatedMembers,
                    handleSearch, handleRemoveSubscriber, handleSubscribersAdded, handleClose, formatDate,
                    formatType, formatVisibility, formatNumber
                };
            }
        };

        /**
         * Import Lists Modal Component
         */
        const ImportListsModal = {
            template: `
                <el-dialog
                    :model-value="visible"
                    title="Import Lists from CSV"
                    width="500px"
                    @close="handleClose"
                    @update:model-value="(val) => !val && handleClose()"
                    class="impt-list-csv"
                >
                    <div style="margin-bottom: 20px;">
                        <p style="color: #64748b; font-size: 13px; margin-bottom: 12px;">
                            Upload a CSV file with columns: Name, Slug, Description, Type, Visibility, Color
                        </p>
                        <el-upload
                            ref="uploadRef"
                            action="#"
                            :auto-upload="false"
                            :limit="1"
                            accept=".csv"
                            @change="handleFileChange"
                        >
                            <template #default>
                                <el-button type="primary">
                                    <i class="fas fa-upload"></i> Choose CSV File
                                </el-button>
                            </template>
                            <template #file="{ file }">
                                <div style="display: flex; justify-content: space-between; align-items: center; padding: 8px 0;">
                                    <span>{{ file.name }}</span>
                                    <el-button type="danger" size="small" @click="selectedFile = null">
                                        <i class="fas fa-times"></i>
                                    </el-button>
                                </div>
                            </template>
                        </el-upload>
                    </div>

                    <template #footer>
                        <el-button @click="handleClose">Cancel</el-button>
                        <el-button 
                            type="primary" 
                            @click="handleImport" 
                            :disabled="!selectedFile"
                            :loading="importing"
                        >
                            <i class="fas fa-check"></i> Import
                        </el-button>
                    </template>
                </el-dialog>
            `,

            props: {
                visible: Boolean
            },

            emits: ['imported', 'close'],

            setup(props, { emit }) {
                const selectedFile = ref(null);
                const importing = ref(false);
                const uploadRef = ref(null);

                const handleFileChange = (file) => {
                    selectedFile.value = file.raw;
                };

                const handleImport = async () => {
                    if (!selectedFile.value) {
                        ElNotification({
                            title: 'Error',
                            message: 'Please select a CSV file',
                            position: 'bottom-right',
                            type: 'error',
                            duration: 3000
                        });
                        return;
                    }

                    importing.value = true;

                    try {
                        const formData = new FormData();
                        formData.append('action', 'ccspmailer_admin_action');
                        formData.append('admin_action', 'import_lists');
                        formData.append('nonce', ccspmailer_admin.nonce);
                        formData.append('csv_file', selectedFile.value);

                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: formData
                        });

                        const data = await response.json();

                        if (data.success) {
                            ElNotification({
                                title: 'Success',
                                message: `${data.data.imported} list(s) imported, ${data.data.skipped} skipped!`,
                                position: 'bottom-right',
                                type: 'success',
                                duration: 3000
                            });
                            emit('imported');
                            handleClose();
                        } else {
                            ElNotification({
                                title: 'Error',
                                message: data.data || 'Failed to import lists',
                                position: 'bottom-right',
                                type: 'error',
                                duration: 3000
                            });
                        }
                    } catch (error) {
                        console.error('Error importing lists:', error);
                        ElNotification({
                            title: 'Error',
                            message: 'An error occurred while importing',
                            position: 'bottom-right',
                            type: 'error',
                            duration: 3000
                        });
                            
                    } finally {
                        importing.value = false;
                    }
                };

                const handleClose = () => {
                    selectedFile.value = null;
                    if (uploadRef.value) {
                        uploadRef.value.clearFiles();
                    }
                    emit('close');
                };

                return {
                    selectedFile,
                    importing,
                    uploadRef,
                    handleFileChange,
                    handleImport,
                    handleClose
                };
            }
        };

        /**
         * Main Lists Manager Component
         */
        const ListsManager = {
            template: `
                <div class="ccsp-lists-manager-wrapper">

                    <!-- ✅ NEW: PROFESSIONAL HEADER -->
                    <div class="ccsp-lists-header">
                        <div class="ccsp-lists-header-left">
                            <h1 class="ccsp-lists-page-title">
                                <i class="fas fa-list"></i>
                                Lists
                            </h1>
                            <p class="ccsp-lists-page-subtitle">Organize subscribers into targeted lists and dynamic segments</p>
                        </div>
                        <el-button type="primary" @click="handleCreateList" class="ccsp-header-action-btn">
                            <i class="fas fa-plus"></i> Create List
                        </el-button>
                    </div>

                    <!-- ✅ NEW: STATS CARDS ROW -->
                    <el-row :gutter="16" class="ccsp-lists-stats-row">
                        <el-col :xs="24" :sm="12" :md="6" v-for="card in statsCards" :key="card.title">
                            <el-card shadow="hover" class="ccsp-lists-stat-card">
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


                    <div class="ccsp-lists-toolbar">
                        <div class="ccsp-lists-toolbar-left">
                            <el-input
                                v-model="searchQuery"
                                placeholder="Search lists by name or description..."
                                clearable
                                @input="handleSearch"
                                style="width: 350px;"
                            >
                                <template #prefix>
                                    <i class="fas fa-search"></i>
                                </template>
                            </el-input>

                            <el-select
                                v-model="filterType"
                                placeholder="Filter by type"
                                clearable
                                @change="handleFilterChange"
                                style="width: 150px; margin-left: 12px;"
                            >
                                <el-option label="All Types" value=""></el-option>
                                <el-option label="List" value="list"></el-option>
                                <el-option label="Segment" value="segment"></el-option>
                                <el-option label="Group" value="group"></el-option>
                            </el-select>
                        </div>

                        <div class="ccsp-lists-toolbar-right">
                            <el-button type="primary" @click="handleCreateList">
                                <i class="fas fa-plus"></i> Create List
                            </el-button>
                            <el-button @click="handleExportLists" :disabled="filteredLists.length === 0">
                                <i class="fas fa-download"></i> Export
                            </el-button>
                            <el-button @click="showImportModal = true">
                                <i class="fas fa-upload"></i> Import
                            </el-button>
                        </div>
                    </div>

                    <div v-if="loading" class="ccsp-loading-container">
                        <div class="ccsp-spinner">
                            <i class="fas fa-spinner fa-spin"></i>
                        </div>
                        <p>Loading lists...</p>
                    </div>

                    <div v-if="!loading && filteredLists.length === 0" class="ccsp-empty-state">
                        <i class="fas fa-inbox"></i>
                        <h3>No Lists Found</h3>
                        <p>Create your first list to organize your subscribers.</p>
                        <el-button type="primary" @click="handleCreateList">
                            <i class="fas fa-plus"></i> Create List
                        </el-button>
                    </div>

                    <div v-if="selectedLists.length > 0" class="ccsp-bulk-actions-bar">
                        <div class="bulk-info">
                            <i class="fas fa-check-circle"></i>
                            {{ selectedLists.length }} list(s) selected
                        </div>
                        <div class="bulk-actions">
                            <el-button type="warning" size="small" @click="handleBulkExport">
                                <i class="fas fa-download"></i> Export Selected
                            </el-button>
                            <el-button type="danger" size="small" @click="handleBulkDelete" :loading="bulkDeleteLoading">
                                <i class="fas fa-trash-alt"></i> Delete Selected
                            </el-button>
                            <el-button type="info" size="small" @click="selectedLists = []">
                                <i class="fas fa-times"></i> Clear
                            </el-button>
                        </div>
                    </div>

                    <el-card v-if="!loading && filteredLists.length > 0" class="ccsp-lists-table-card">
                        <el-table
                            :data="paginatedLists"
                            stripe
                            style="width: 100%"
                            height="auto"
                            @selection-change="handleSelectionChange"
                        >
                            <el-table-column type="selection" width="50"></el-table-column>
                            <el-table-column prop="id" label="ID" width="70" align="center" sortable></el-table-column>
                            <el-table-column prop="name" label="List Name" min-width="280" sortable>
                                <template #default="{ row }">
                                    <div class="ccsp-list-name-cell">
                                        <div class="list-icon" :style="{ backgroundColor: row.color || '#0ea5e9', color: 'white' }">
                                            <i class="fas fa-list"></i>
                                        </div>
                                        <div class="list-details">
                                            <div class="list-title">{{ row.name }}</div>
                                            <div class="list-type" :class="'type-' + row.type">
                                                {{ formatType(row.type) }}
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </el-table-column>

                            <el-table-column prop="description" label="Description" min-width="280" show-overflow-tooltip>
                                <template #default="{ row }">
                                    <div class="ccsp-list-desc">
                                        {{ row.description || '(No description)' }}
                                    </div>
                                </template>
                            </el-table-column>

                            <el-table-column label="Subscribers" width="140" align="center">
                                <template #default="{ row }">
                                    <div class="ccsp-subscriber-count">
                                        <span class="count-number">{{ formatNumber(row.subscriber_count) }}</span>
                                        <span class="count-label">members</span>
                                    </div>
                                </template>
                            </el-table-column>

                            <el-table-column label="Visibility" width="120" align="center">
                                <template #default="{ row }">
                                    <el-tag
                                        :type="row.visibility === 'public' ? 'success' : 'info'"
                                        effect="dark"
                                    >
                                        <i :class="row.visibility === 'public' ? 'fas fa-globe' : 'fas fa-lock'"></i>
                                        {{ formatVisibility(row.visibility) }}
                                    </el-tag>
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

                            <el-table-column label="Actions" width="230" fixed="right" align="center">
                                <template #default="{ row }">
                                    <el-button-group>
                                        
                                        <el-tooltip content="View Members" placement="top">
                                            <el-button type="primary" size="small" @click="handleViewMembers(row)">
                                                <i class="fas fa-users"></i> View
                                            </el-button>
                                        </el-tooltip>

                                        <el-tooltip content="Edit List" placement="top">
                                            <el-button type="info" size="small" @click="handleEditList(row)">
                                                <i class="fas fa-edit"></i> Edit
                                            </el-button>
                                        </el-tooltip>

                                        <el-tooltip content="Duplicate List" placement="top">
                                            <el-button
                                                type="warning"
                                                size="small"
                                                @click="handleDuplicateList(row)"
                                                :loading="duplicatingId === row.id"
                                            >
                                                <i class="fas fa-copy"></i>
                                            </el-button>
                                        </el-tooltip>

                                        <el-tooltip content="Delete List" placement="top">
                                            <el-button
                                                type="danger"
                                                size="small"
                                                @click="handleDeleteList(row.id)"
                                                :loading="deletingId === row.id"
                                            >
                                                <i class="fas fa-trash"></i>
                                            </el-button>
                                        </el-tooltip>

                                    </el-button-group>
                                </template>
                            </el-table-column>
                        </el-table>

                        <div style="margin-top: 10px; padding: 10px; display: flex; justify-content: space-between; align-items: center;">
                            <div style="color: #64748b; font-size: 14px;">
                                Showing {{ (pagination.currentPage - 1) * pagination.pageSize + 1 }} to 
                                {{ Math.min(pagination.currentPage * pagination.pageSize, filteredLists.length) }} 
                                of {{ filteredLists.length }} lists
                            </div>
                            <el-pagination
                                v-model:current-page="pagination.currentPage"
                                v-model:page-size="pagination.pageSize"
                                :page-sizes="[10, 20, 50, 100]"
                                :total="filteredLists.length"
                                layout="sizes, prev, pager, next"
                            ></el-pagination>
                        </div>
                    </el-card>

                    

                    <CreateListModal
                        :visible="showCreateModal"
                        :editing-list="editingList"
                        @save="handleListSaved"
                        @close="showCreateModal = false"
                    ></CreateListModal>

                    <ViewMembersModal
                        :visible="showMembersModal"
                        :list="viewingList"
                        @close="showMembersModal = false"
                    ></ViewMembersModal>

                    <ImportListsModal
                        :visible="showImportModal"
                        @imported="handleListsImported"
                        @close="showImportModal = false"
                    ></ImportListsModal>
                </div>
            `,

            components: { CreateListModal, ViewMembersModal, ImportListsModal },

            setup() {
                const loading = ref(false);
                const bulkDeleteLoading = ref(false);
                const showCreateModal = ref(false);
                const showMembersModal = ref(false);
                const showImportModal = ref(false);
                const searchQuery = ref('');
                const filterType = ref('');
                const selectedLists = ref([]);
                const duplicatingId = ref(null);
                const deletingId = ref(null);
                const lists = ref([]);
                const editingList = ref(null);
                const viewingList = ref(null);


                // ✅ NEW: Add stats data
                const statsCards = ref([
                    { title: 'Total Lists', value: '0', icon: 'fas fa-list', color: '#0ea5e9', bgColor: '#e0f2fe', description: 'All lists' },
                    { title: 'Subscribers Lists', value: '0', icon: 'fas fa-users', color: '#10b981', bgColor: '#ecfdf5', description: 'Asscociation across lists' },
                    { title: 'Avg per List', value: '0', icon: 'fas fa-chart-pie', color: '#f59e0b', bgColor: '#fefce8', description: 'Average members' },
                    { title: 'Public / Private', value: '0 / 0', icon: 'fas fa-lock-open', color: '#8b5cf6', bgColor: '#f3e8ff', description: 'List visibility' }
                ]);

                const calculateStats = () => {
                    if (lists.value.length === 0) {
                        statsCards.value[0].value = '0';
                        statsCards.value[1].value = '0';
                        statsCards.value[2].value = '0';
                        statsCards.value[3].value = '0 / 0';
                        return;
                    }

                    // Total lists
                    const totalLists = lists.value.length;
                    statsCards.value[0].value = totalLists.toString();

                    // Total subscribers across all lists
                    const totalSubscribers = lists.value.reduce((sum, list) => sum + parseInt(list.subscriber_count || 0), 0);
                    statsCards.value[1].value = formatNumber(totalSubscribers);

                    // Average subscribers per list
                    const avgPerList = totalLists > 0 ? Math.round(totalSubscribers / totalLists) : 0;
                    statsCards.value[2].value = avgPerList.toString();

                    // Public / Private count
                    const publicCount = lists.value.filter(l => l.visibility === 'public').length;
                    const privateCount = lists.value.filter(l => l.visibility === 'private').length;
                    statsCards.value[3].value = `${publicCount} / ${privateCount}`;
                };


                // New add stats data ends

                const pagination = reactive({
                    currentPage: 1,
                    pageSize: 20
                });

                const filteredLists = computed(() => {
                    let filtered = [...lists.value];

                    if (searchQuery.value) {
                        const query = searchQuery.value.toLowerCase();
                        filtered = filtered.filter(list =>
                            (list.name || '').toLowerCase().includes(query) ||
                            (list.description || '').toLowerCase().includes(query) ||
                            (list.slug || '').toLowerCase().includes(query)
                        );
                    }

                    if (filterType.value) {
                        filtered = filtered.filter(list => list.type === filterType.value);
                    }

                    return filtered;
                });

                const paginatedLists = computed(() => {
                    const start = (pagination.currentPage - 1) * pagination.pageSize;
                    const end = start + pagination.pageSize;
                    return filteredLists.value.slice(start, end);
                });

                const fetchLists = async () => {
                    loading.value = true;
                    try {
                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: 'ccspmailer_admin_action',
                                admin_action: 'get_lists_vue',
                                nonce: ccspmailer_admin.nonce
                            })
                        });

                        const data = await response.json();
                        if (data.success) {
                            lists.value = Array.isArray(data.data) ? data.data : [];
                            pagination.currentPage = 1;

                             // ✅ NEW: Calculate stats after loading lists
                            calculateStats();


                            console.log('✅ Lists loaded:', lists.value.length);
                            console.table(lists.value);
                        } else {
                            ElNotification({
                                title: 'Error',
                                message: 'Failed to load lists',
                                position: 'bottom-right',
                                type: 'error',
                                duration: 3000
                            });
                        }
                    } catch (error) {
                        console.error('Error fetching lists:', error);
                        ElNotification({
                            title: 'Error',
                            message: 'Failed to load lists',
                            position: 'bottom-right',
                            type: 'error',
                            duration: 3000
                        });
                    } finally {
                        loading.value = false;
                    }
                };

                const handleSearch = () => {
                    pagination.currentPage = 1;
                };

                const handleFilterChange = () => {
                    pagination.currentPage = 1;
                };

                const handleSelectionChange = (selection) => {
                    selectedLists.value = selection;
                };

                const handleCreateList = () => {
                    editingList.value = null;
                    showCreateModal.value = true;
                    console.log('Create list modal opened');
                };

                const handleEditList = (list) => {
                    console.log('Edit list:', list);
                    editingList.value = list;
                    showCreateModal.value = true;
                };

                const handleViewMembers = (list) => {
                    console.log('View members for list:', list);
                    viewingList.value = list;
                    showMembersModal.value = true;
                };

                const handleDuplicateList = async (list) => {
                    duplicatingId.value = list.id;
                    try {
                        const formData = new URLSearchParams({
                            action: 'ccspmailer_admin_action',
                            admin_action: 'duplicate_list',
                            list_id: list.id,
                            nonce: ccspmailer_admin.nonce
                        });

                        console.log('Duplicating list:', list.id);

                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: formData
                        });

                        const data = await response.json();
                        console.log('Duplicate response:', data);

                        if (data.success) {
                            ElNotification({
                                title: 'Success',
                                message: 'List duplicated successfully!',
                                position: 'bottom-right',
                                type: 'success',
                                duration: 3000
                            });
                            await fetchLists();
                        } else {
                            ElNotification({
                                title: 'Error',
                                message: data.data || 'Failed to duplicate list',
                                position: 'bottom-right',
                                type: 'error',
                                duration: 3000
                            });
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        ElNotification({
                            title: 'Error',
                            message: 'Failed to duplicate list',
                            position: 'bottom-right',
                            type: 'error',
                            duration: 3000
                        });
                    } finally {
                        duplicatingId.value = null;
                    }
                };

                const handleDeleteList = async (listId) => {
                    try {
                        await ElMessageBox.confirm(
                            'Are you sure you want to delete this list? This action cannot be undone.',
                            'Delete List',
                            { confirmButtonText: 'Delete', cancelButtonText: 'Cancel', type: 'warning' }
                        );

                        deletingId.value = listId;
                        const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: 'ccspmailer_admin_action',
                                admin_action: 'delete_list',
                                list_id: listId,
                                nonce: ccspmailer_admin.nonce
                            })
                        });

                        const data = await response.json();
                        if (data.success) {
                            ElNotification({
                                title: 'Success',
                                message: 'List deleted successfully!',
                                position: 'bottom-right',
                                type: 'success',
                                duration: 3000
                            });
                            await fetchLists();
                        } else {
                            ElNotification({
                                title: 'Error',
                                message: data.data || 'Failed to delete list',
                                position: 'bottom-right',
                                type: 'error',
                                duration: 3000
                            });
                        }
                    } catch (error) {
                        if (error !== 'cancel') {
                            console.error('Error:', error);
                            ElNotification({
                                title: 'Error',
                                message: 'Failed to delete list',
                                position: 'bottom-right',
                                type: 'error',
                                duration: 3000
                            });
                        }
                    } finally {
                        deletingId.value = null;
                    }
                };

                const handleBulkDelete = async () => {
                    try {
                        await ElMessageBox.confirm(
                            `Delete ${selectedLists.value.length} list(s)? This action cannot be undone.`,
                            'Delete Lists',
                            { confirmButtonText: 'Delete', cancelButtonText: 'Cancel', type: 'warning' }
                        );

                        bulkDeleteLoading.value = true;
                        let deletedCount = 0;

                        for (const list of selectedLists.value) {
                            const response = await fetch(window.ajaxurl || '/wp-admin/admin-ajax.php', {
                                method: 'POST',
                                body: new URLSearchParams({
                                    action: 'ccspmailer_admin_action',
                                    admin_action: 'delete_list',
                                    list_id: list.id,
                                    nonce: ccspmailer_admin.nonce
                                })
                            });

                            const data = await response.json();
                            if (data.success) deletedCount++;
                        }

                        ElNotification({
                            title: 'Success',
                            message: `${deletedCount} list(s) deleted successfully!`,
                            position: 'bottom-right',
                            type: 'success',
                            duration: 3000
                        });
                        selectedLists.value = [];
                        await fetchLists();
                    } catch (error) {
                        if (error !== 'cancel') {
                            console.error('Error:', error);
                            ElNotification({ 
                                title: 'Error',
                                message: 'Failed to delete lists',
                                position: 'bottom-right',
                                type: 'error',
                                duration: 3000
                            });
                        }
                    } finally {
                        bulkDeleteLoading.value = false;
                    }
                };

                const handleExportLists = () => {
                    const listIds = filteredLists.value.map(l => l.id).join(',');
                    window.location.href = `${window.ajaxurl}?action=ccspmailer_admin_action&admin_action=export_lists&list_ids=${listIds}&nonce=${ccspmailer_admin.nonce}`;
                    ElNotification({
                        title: 'Success',
                        message: 'Download starting...',
                        position: 'bottom-right',
                        type: 'success',
                        duration: 3000
                    });
                };

                const handleBulkExport = () => {
                    const listIds = selectedLists.value.map(l => l.id).join(',');
                    window.location.href = `${window.ajaxurl}?action=ccspmailer_admin_action&admin_action=export_lists&list_ids=${listIds}&nonce=${ccspmailer_admin.nonce}`;
                    ElNotification({
                        title: 'Success',
                        message: 'Download starting...',
                        position: 'bottom-right',
                        type: 'success',
                        duration: 3000
                    });
                };

                const handleListSaved = () => {
                    fetchLists();
                };

                const handleListsImported = () => {
                    fetchLists();
                };

                const formatType = (type) => {
                    const types = {
                        'list': 'Standard List',
                        'segment': 'Dynamic Segment',
                        'group': 'Group',
                        'system': 'System'
                    };
                    return types[type] || type;
                };

                const formatVisibility = (visibility) => {
                    return visibility === 'public' ? 'Public' : 'Private';
                };

                const formatDate = (dateString) => {
                    if (!dateString) return 'N/A';
                    const date = new Date(dateString);
                    return date.toLocaleDateString('en-US', { 
                        year: 'numeric', 
                        month: 'short', 
                        day: 'numeric' 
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

                const formatNumber = (num) => {
                    if (!num) return '0';
                    return parseInt(num).toLocaleString();
                };

                onMounted(() => {
                    fetchLists();
                });

                return {
                    loading,
                    bulkDeleteLoading,
                    showCreateModal,
                    showMembersModal,
                    showImportModal,
                    searchQuery,
                    filterType,
                    selectedLists,
                    duplicatingId,
                    deletingId,
                    editingList,
                    viewingList,
                    lists,
                    filteredLists,
                    paginatedLists,
                    pagination,
                    statsCards,           // ✅ NEW
                    calculateStats,       // ✅ NEW
   
                    handleSearch,
                    handleFilterChange,
                    handleSelectionChange,
                    handleCreateList,
                    handleEditList,
                    handleViewMembers,
                    handleDuplicateList,
                    handleDeleteList,
                    handleBulkDelete,
                    handleBulkExport,
                    handleExportLists,
                    handleListSaved,
                    handleListsImported,
                    formatType,
                    formatVisibility,
                    formatDate,
                    getTimeAgo,
                    formatNumber
                };
            }
        };

   
// old leagacy way working 

        // const app = createApp({
        //     template: '<ListsManager />',
        //     components: { ListsManager }
        // });

        // // Use Element Plus
        // app.use(ElementPlus, {
        //     zIndex: 99999
        // });

        // const container = document.getElementById('ccspmailer-lists-vue-container');
        // if (container) {
        //     console.log('✅ Container found, mounting Vue app...');
        //     app.mount(container);
        //     console.log('✅ Vue app mounted successfully!');
        // } else {
        //     console.error('❌ CRITICAL: lists Vue container not found!');
        // }
 // old leagacy way working 


//  New spa way 

// Export the existing component for the SPA.
export default ListsManager;
export { ListsManager };
// Preserve legacy WordPress mounting.
const container = document.getElementById(
    'ccspmailer-lists-vue-container'
);

if (container) {
    const app = createApp({
        name: 'ListsLegacyApp',
        template: '<ListsManager />',
        components: {
            ListsManager
        }
    });

    app.use(ElementPlus, {
        zIndex: 99999
    });

    window.__CCSP_LEGACY_APPS =
        window.__CCSP_LEGACY_APPS || {};

    window.__CCSP_LEGACY_APPS.lists = app;

    app.mount(container);

    console.log('✅ Lists legacy Vue app mounted successfully!');
}

// new spa way