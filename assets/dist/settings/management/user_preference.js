import { ref, reactive, computed, onMounted, onBeforeUnmount, watch } from "vue";
import { ElMessage, ElNotification } from "element-plus";

export default {
  name: "UserPreferences",
  emits: ["dirty-change", "settings-loaded", "settings-error"],
  setup(props, { emit }) {
    const pageTitle = ref("User Preferences");
    const breadcrumb = ref(["System", "User Preferences"]);

    /* ======================== Tab Configuration ======================== */
    const tabConfig = {
      email_categories: {
        label: "Email Categories",
        icon: "fas fa-envelope",
        accent: "blue",
        description:
          "Manage email categories used for segmentation and targeting. Subscribers can choose which email types they want to receive, improving engagement and reducing unsubscribes."
      },
      topic_interests: {
        label: "Topic Interests",
        icon: "fas fa-lightbulb",
        accent: "purple",
        description:
          "Manage topics of interest that subscribers can follow. These preferences help personalize content delivery and improve overall engagement rates."
      },
      product_interests: {
        label: "Product Interests",
        icon: "fas fa-box-open",
        accent: "teal",
        description:
          "Manage product interests that subscribers can track. These preferences help tailor product recommendations, updates, and relevant announcements."
      }
    };

    /* ======================== Reactive State ======================== */
    const activeTab = ref("email_categories");
    const searchQuery = ref("");
    const statusFilter = ref("");
    const currentPage = ref(1);
    const pageSize = ref(10);

    const savedPreferences = ref({
      email_categories: [],
      topic_interests: [],
      product_interests: []
    });

    const preferences = reactive({
      email_categories: [],
      topic_interests: [],
      product_interests: []
    });

    const isDirty = ref(false);
    const isLoading = ref(true);
    const hasError = ref(false);
    const isSaving = ref(false);
    const lastSavedAt = ref(null);
    let abortController = null;

    /* ======================== Modal State ======================== */
    const modalVisible = ref(false);
    const modalMode = ref("add");
    const modalFormRef = ref(null);
    const slugManuallyEdited = ref(false);

    const modalForm = reactive({
      id: null,
      display_name: "",
      slug: "",
      description: "",
      status: "enabled"
    });

    const deleteModalVisible = ref(false);
    const deleteTarget = ref(null);

    const importModalVisible = ref(false);
    const importData = ref("");
    const importMode = ref("merge");

    /* ======================== Computed Properties ======================== */
    const currentItems = computed(() => preferences[activeTab.value] || []);

    const filteredItems = computed(() => {
      let items = currentItems.value;
      if (searchQuery.value) {
        const q = searchQuery.value.toLowerCase();
        items = items.filter(
          (item) =>
            (item.display_name || "").toLowerCase().includes(q) ||
            (item.slug || "").toLowerCase().includes(q) ||
            (item.description || "").toLowerCase().includes(q)
        );
      }
      if (statusFilter.value) {
        items = items.filter((item) => item.status === statusFilter.value);
      }
      return items;
    });

    const paginatedItems = computed(() => {
      const start = (currentPage.value - 1) * pageSize.value;
      return filteredItems.value.slice(start, start + pageSize.value);
    });

    const stats = computed(() => {
      const items = currentItems.value;
      return {
        total: items.length,
        active: items.filter((i) => i.status === "enabled").length,
        disabled: items.filter((i) => i.status === "disabled").length,
        subscribers: items.reduce((sum, i) => sum + (i.subscribers_count || 0), 0)
      };
    });

    /* ======================== Dirty Checking ======================== */
    const checkDirty = () => {
      const dirty =
        JSON.stringify(preferences) !== JSON.stringify(savedPreferences.value);
      if (dirty !== isDirty.value) {
        isDirty.value = dirty;
        emit("dirty-change", dirty);
      }
    };

    watch(preferences, checkDirty, { deep: true });

    watch([searchQuery, statusFilter], () => {
      currentPage.value = 1;
    });

    watch(activeTab, () => {
      searchQuery.value = "";
      statusFilter.value = "";
      currentPage.value = 1;
    });

    /* ======================== Utility Methods ======================== */
    const generateSlug = (name) => {
      return name
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9\s-]/g, "")
        .replace(/[\s-]+/g, "_")
        .replace(/^_+|_+$/g, "");
    };

    const formatNumber = (num) => {
      return new Intl.NumberFormat().format(num || 0);
    };

    const timestamp = () => {
      return new Date().toISOString().replace("T", " ").substring(0, 19);
    };

    const normalizePreferences = (prefs) => {
      const result = {
        email_categories: [],
        topic_interests: [],
        product_interests: []
      };
      for (const key of Object.keys(result)) {
        if (prefs[key] && Array.isArray(prefs[key])) {
          result[key] = prefs[key].map((item) => {
            if (typeof item === "string") {
              return {
                id: "legacy_" + key + "_" + item,
                slug: item,
                display_name: item
                  .split("_")
                  .map((w) => w.charAt(0).toUpperCase() + w.slice(1))
                  .join(" "),
                description: "",
                status: "enabled",
                subscribers_count: 0,
                created_at: timestamp(),
                updated_at: timestamp()
              };
            }
            return item;
          });
        }
      }
      return result;
    };

    /* ======================== Fetch Data ======================== */
    const fetchData = () => {
      if (abortController) abortController.abort();
      abortController = new AbortController();
      isLoading.value = true;
      hasError.value = false;

      const formData = new FormData();
      formData.append("action", "ccspmailer_central_settings");
      formData.append("admin_settings_action", "preferences_get_all");
      formData.append("nonce", window.ccspmailer_admin?.nonce || "dummy_nonce");

      fetch(window.ccspmailer_admin?.ajax_url || "/", {
        method: "POST",
        credentials: "same-origin",
        body: formData,
        signal: abortController.signal
      })
        .then((res) => res.json())
        .then((data) => {
          if (data.success && data.data) {
            const normalized = normalizePreferences(data.data);
            preferences.email_categories = normalized.email_categories;
            preferences.topic_interests = normalized.topic_interests;
            preferences.product_interests = normalized.product_interests;
            savedPreferences.value = JSON.parse(JSON.stringify(preferences));
            if (data.data.last_saved) {
              lastSavedAt.value = new Date(data.data.last_saved);
            }
          } else {
            ElNotification.warning("No saved preferences found, using defaults.");
          }
        })
        .catch((err) => {
          if (err.name !== "AbortError") {
            hasError.value = true;
            ElNotification.error("Network error fetching preferences.");
            emit("settings-error", err);
          }
        })
        .finally(() => {
          isLoading.value = false;
          checkDirty();
          emit("settings-loaded", { module: "UserPreferences" });
        });
    };

    /* ======================== Save Settings ======================== */
    const saveSettings = () => {
      isSaving.value = true;
      const formData = new FormData();
      formData.append("action", "ccspmailer_central_settings");
      formData.append("admin_settings_action", "preferences_save_all");
      formData.append("nonce", window.ccspmailer_admin?.nonce || "dummy_nonce");
      formData.append("preferences", JSON.stringify(preferences));

      fetch(window.ccspmailer_admin?.ajax_url || "/", {
        method: "POST",
        credentials: "same-origin",
        body: formData
      })
        .then((res) => res.json())
        .then((data) => {
          if (data.success) {
            if (data.data && data.data.preferences) {
              const normalized = normalizePreferences(data.data.preferences);
              preferences.email_categories = normalized.email_categories;
              preferences.topic_interests = normalized.topic_interests;
              preferences.product_interests = normalized.product_interests;
            }
            savedPreferences.value = JSON.parse(JSON.stringify(preferences));
            lastSavedAt.value = new Date();
            checkDirty();
            ElMessage.success("Preferences saved successfully!");
          } else {
            ElMessage.error(
              data.data?.message || "Failed to save preferences."
            );
          }
        })
        .catch((err) => ElMessage.error("Save error: " + err.message))
        .finally(() => (isSaving.value = false));
    };

    /* ======================== Reset Settings ======================== */
    const resetSettings = () => {
      Object.assign(
        preferences,
        JSON.parse(JSON.stringify(savedPreferences.value))
      );
      checkDirty();
      ElMessage.info("Changes reverted to last saved state.");
    };

    /* ======================== Modal Methods ======================== */
    const openAddModal = () => {
      modalMode.value = "add";
      modalForm.id = null;
      modalForm.display_name = "";
      modalForm.slug = "";
      modalForm.description = "";
      modalForm.status = "enabled";
      slugManuallyEdited.value = false;
      modalVisible.value = true;
    };

    const openEditModal = (item) => {
      modalMode.value = "edit";
      modalForm.id = item.id;
      modalForm.display_name = item.display_name || "";
      modalForm.slug = item.slug || "";
      modalForm.description = item.description || "";
      modalForm.status = item.status || "enabled";
      slugManuallyEdited.value = true;
      modalVisible.value = true;
    };

    const onDisplayNameChange = (val) => {
      if (!slugManuallyEdited.value) {
        modalForm.slug = generateSlug(val);
      }
    };

    const onSlugInput = () => {
      slugManuallyEdited.value = true;
    };

    const validateSlug = (rule, value, callback) => {
      if (!value) {
        callback(new Error("Slug is required"));
        return;
      }
      if (!/^[a-z0-9_]+$/.test(value)) {
        callback(
          new Error(
            "Slug must contain only lowercase letters, numbers, and underscores"
          )
        );
        return;
      }
      const existing = preferences[activeTab.value].find(
        (item) => item.slug === value && item.id !== modalForm.id
      );
      if (existing) {
        callback(new Error("This slug is already in use"));
        return;
      }
      callback();
    };

    const modalRules = {
      display_name: [
        { required: true, message: "Display name is required", trigger: "blur" },
        {
          min: 2,
          max: 50,
          message: "Length must be between 2 and 50 characters",
          trigger: "blur"
        }
      ],
      slug: [{ required: true, validator: validateSlug, trigger: "blur" }],
      description: [
        {
          max: 200,
          message: "Description must not exceed 200 characters",
          trigger: "blur"
        }
      ]
    };

    const handleModalSave = async () => {
      if (!modalFormRef.value) return;
      try {
        await modalFormRef.value.validate();
      } catch (e) {
        return;
      }

      const itemData = {
        display_name: modalForm.display_name,
        slug: modalForm.slug,
        description: modalForm.description,
        status: modalForm.status
      };

      if (modalMode.value === "add") {
        const newItem = {
          ...itemData,
          id: "new_" + Date.now(),
          subscribers_count: 0,
          created_at: timestamp(),
          updated_at: timestamp()
        };
        preferences[activeTab.value].push(newItem);
        ElMessage.success("Item added. Click Save Changes to persist.");
      } else {
        const index = preferences[activeTab.value].findIndex(
          (item) => item.id === modalForm.id
        );
        if (index !== -1) {
          preferences[activeTab.value][index] = {
            ...preferences[activeTab.value][index],
            ...itemData,
            updated_at: timestamp()
          };
        }
        ElMessage.success("Item updated. Click Save Changes to persist.");
      }

      modalVisible.value = false;
      checkDirty();
    };

    const onModalClosed = () => {
      modalForm.id = null;
      modalForm.display_name = "";
      modalForm.slug = "";
      modalForm.description = "";
      modalForm.status = "enabled";
      slugManuallyEdited.value = false;
      if (modalFormRef.value) {
        modalFormRef.value.resetFields();
      }
    };

    /* ======================== Duplicate ======================== */
    const handleDuplicate = (item) => {
      const copy = {
        ...JSON.parse(JSON.stringify(item)),
        id: "new_" + Date.now(),
        slug: item.slug + "_copy",
        display_name: item.display_name + " (Copy)",
        subscribers_count: 0,
        created_at: timestamp(),
        updated_at: timestamp()
      };
      preferences[activeTab.value].push(copy);
      checkDirty();
      ElMessage.success("Item duplicated. Click Save Changes to persist.");
    };

    /* ======================== Delete ======================== */
    const openDeleteModal = (item) => {
      deleteTarget.value = item;
      deleteModalVisible.value = true;
    };

    const handleDelete = () => {
      if (!deleteTarget.value) return;
      const index = preferences[activeTab.value].findIndex(
        (item) => item.id === deleteTarget.value.id
      );
      if (index !== -1) {
        preferences[activeTab.value].splice(index, 1);
      }
      deleteModalVisible.value = false;
      deleteTarget.value = null;
      checkDirty();
      ElMessage.success("Item removed. Click Save Changes to persist.");
    };

    /* ======================== Toggle Status ======================== */
    const handleToggleStatus = (row) => {
      row.status = row.status === "enabled" ? "disabled" : "enabled";
      checkDirty();
    };

    /* ======================== Import ======================== */
    const openImportModal = () => {
      importData.value = "";
      importMode.value = "merge";
      importModalVisible.value = true;
    };

    const handleImport = () => {
      try {
        const parsed = JSON.parse(importData.value);
        if (!Array.isArray(parsed)) {
          ElMessage.error("Invalid format: expected an array of items.");
          return;
        }

        if (importMode.value === "replace") {
          preferences[activeTab.value] = [];
        }

        let importedCount = 0;
        parsed.forEach((item) => {
          if (item.slug && item.display_name) {
            const existingIndex = preferences[activeTab.value].findIndex(
              (i) => i.slug === item.slug
            );
            const newItem = {
              id: "new_" + Date.now() + "_" + Math.random().toString(36).substr(2, 5),
              display_name: item.display_name,
              slug: item.slug,
              description: item.description || "",
              status: item.status || "enabled",
              subscribers_count: item.subscribers_count || 0,
              created_at: timestamp(),
              updated_at: timestamp()
            };
            if (existingIndex !== -1 && importMode.value === "merge") {
              preferences[activeTab.value][existingIndex] = {
                ...preferences[activeTab.value][existingIndex],
                ...newItem
              };
            } else {
              preferences[activeTab.value].push(newItem);
            }
            importedCount++;
          }
        });

        importModalVisible.value = false;
        checkDirty();
        ElMessage.success(
          `Imported ${importedCount} item(s). Click Save Changes to persist.`
        );
      } catch (e) {
        ElMessage.error("Invalid JSON: " + e.message);
      }
    };

    const handleFileChange = (file) => {
      const reader = new FileReader();
      reader.onload = (e) => {
        importData.value = e.target.result;
      };
      reader.readAsText(file.raw);
    };

    const downloadTemplate = () => {
      const template = JSON.stringify(
        [
          {
            display_name: "Example Category",
            slug: "example_category",
            description: "This is an example category",
            status: "enabled"
          }
        ],
        null,
        2
      );
      const blob = new Blob([template], { type: "application/json" });
      const url = URL.createObjectURL(blob);
      const a = document.createElement("a");
      a.href = url;
      a.download = "preference_template.json";
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
    };

    /* ======================== Export ======================== */
    const handleExport = () => {
      const data = JSON.stringify(currentItems.value, null, 2);
      const blob = new Blob([data], { type: "application/json" });
      const url = URL.createObjectURL(blob);
      const a = document.createElement("a");
      a.href = url;
      a.download = `${activeTab.value}_${Date.now()}.json`;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
      ElMessage.success("Export downloaded successfully.");
    };

    /* ======================== Lifecycle ======================== */
    onMounted(() => fetchData());
    onBeforeUnmount(() => {
      if (abortController) abortController.abort();
    });

    return {
      pageTitle,
      breadcrumb,
      activeTab,
      tabConfig,
      searchQuery,
      statusFilter,
      currentPage,
      pageSize,
      preferences,
      isDirty,
      isLoading,
      hasError,
      isSaving,
      lastSavedAt,
      modalVisible,
      modalMode,
      modalForm,
      modalFormRef,
      modalRules,
      slugManuallyEdited,
      deleteModalVisible,
      deleteTarget,
      importModalVisible,
      importData,
      importMode,
      currentItems,
      filteredItems,
      paginatedItems,
      stats,
      fetchData,
      saveSettings,
      resetSettings,
      openAddModal,
      openEditModal,
      handleModalSave,
      onModalClosed,
      onDisplayNameChange,
      onSlugInput,
      handleDuplicate,
      openDeleteModal,
      handleDelete,
      handleToggleStatus,
      openImportModal,
      handleImport,
      handleFileChange,
      downloadTemplate,
      handleExport,
      formatNumber
    };
  },

  template: `
    <div class="cpup_wrapper">
      <!-- ==================== Sticky Header ==================== -->
      <div class="cpup_page-header">
        <div class="cpup_header-left">
          <div class="cpup_breadcrumb">
            <i class="fas fa-folder"></i>
            <span v-for="(crumb, index) in breadcrumb" :key="index">
              <span class="cpup_breadcrumb-separator">/</span>
              <span :class="{ 'cpup_breadcrumb-active': index === breadcrumb.length - 1 }">{{ crumb }}</span>
            </span>
          </div>
          <h2 class="cpup_page-title">
            {{ pageTitle }}
            <span class="cpup_dirty-badge" v-if="isDirty">Unsaved Changes</span>
          </h2>
          <span class="cpup_last-saved" v-if="lastSavedAt">
            <i class="fas fa-check-circle"></i> Last saved: {{ lastSavedAt.toLocaleString() }}
          </span>
        </div>
        <div class="cpup_header-right">
          <el-button @click="resetSettings" :disabled="!isDirty" size="default">
            <i class="fas fa-undo"></i> Reset
          </el-button>
          <el-button type="success" @click="saveSettings" :loading="isSaving" :disabled="!isDirty" size="default">
            <i class="fas fa-save"></i> Save Changes
          </el-button>
        </div>
      </div>

      <!-- ==================== Loading Skeleton ==================== -->
      <div class="cpup_skeleton" v-if="isLoading">
        <el-skeleton :rows="8" animated />
      </div>

      <!-- ==================== Error State ==================== -->
      <div class="cpup_error-state" v-if="hasError">
        <i class="fas fa-exclamation-triangle"></i>
        <h3>Failed to Load Preferences</h3>
        <p>An error occurred while fetching your preferences. Please try again.</p>
        <el-button type="primary" @click="fetchData">Retry</el-button>
      </div>

      <!-- ==================== Main Content ==================== -->
      <div class="cpup_form-content" v-if="!isLoading && !hasError">

        <!-- Info Banner -->
        <div class="cpup_info-banner" :class="'cpup_banner-' + tabConfig[activeTab].accent">
          <div class="cpup_banner-icon">
            <i :class="tabConfig[activeTab].icon"></i>
          </div>
          <div class="cpup_banner-text">
            <h4>{{ tabConfig[activeTab].label }}</h4>
            <p>{{ tabConfig[activeTab].description }}</p>
          </div>
        </div>

        <!-- Tabs -->
        <el-tabs v-model="activeTab" class="cpup_tabs">
          <el-tab-pane v-for="(config, key) in tabConfig" :key="key" :name="key">
            <template #label>
              <span class="cpup_tab-label">
                <i :class="config.icon" class="cpup_tab-icon"></i>
                <span class="cpup_tab-text">{{ config.label }}</span>
                <span class="cpup_tab-count">{{ preferences[key]?.length || 0 }}</span>
              </span>
            </template>
          </el-tab-pane>
        </el-tabs>

        <!-- Tab Content -->
        <div class="cpup_tab-content" :key="activeTab">

          <!-- Action Bar -->
          <div class="cpup_action-bar">
            <div class="cpup_action-left">
              <el-input
                v-model="searchQuery"
                placeholder="Search by name, slug, or description..."
                clearable
                class="cpup_search-input"
              >
                <template #prefix>
                  <i class="fas fa-search"></i>
                </template>
              </el-input>
              <el-select
                v-model="statusFilter"
                placeholder="All Status"
                clearable
                class="cpup_status-filter"
              >
                <el-option label="All Status" value=""></el-option>
                <el-option label="Enabled" value="enabled"></el-option>
                <el-option label="Disabled" value="disabled"></el-option>
              </el-select>
            </div>
            <div class="cpup_action-right">
              <el-button @click="openImportModal" size="default">
                <i class="fas fa-file-import"></i> Import
              </el-button>
              <el-button @click="handleExport" size="default">
                <i class="fas fa-file-export"></i> Export
              </el-button>
              <el-button type="primary" @click="openAddModal" size="default">
                <i class="fas fa-plus"></i> Add New
              </el-button>
            </div>
          </div>

          <!-- Stats Row -->
          <div class="cpup_stats-row">
            <div class="cpup_stat-card">
              <div class="cpup_stat-icon cpup_stat-icon-blue">
                <i class="fas fa-list"></i>
              </div>
              <div class="cpup_stat-info">
                <span class="cpup_stat-label">Total Items</span>
                <span class="cpup_stat-value">{{ stats.total }}</span>
              </div>
            </div>
            <div class="cpup_stat-card">
              <div class="cpup_stat-icon cpup_stat-icon-green">
                <i class="fas fa-check-circle"></i>
              </div>
              <div class="cpup_stat-info">
                <span class="cpup_stat-label">Active</span>
                <span class="cpup_stat-value">{{ stats.active }}</span>
              </div>
            </div>
            <div class="cpup_stat-card">
              <div class="cpup_stat-icon cpup_stat-icon-red">
                <i class="fas fa-pause-circle"></i>
              </div>
              <div class="cpup_stat-info">
                <span class="cpup_stat-label">Disabled</span>
                <span class="cpup_stat-value">{{ stats.disabled }}</span>
              </div>
            </div>
            <div class="cpup_stat-card">
              <div class="cpup_stat-icon cpup_stat-icon-purple">
                <i class="fas fa-users"></i>
              </div>
              <div class="cpup_stat-info">
                <span class="cpup_stat-label">Subscribers</span>
                <span class="cpup_stat-value">{{ formatNumber(stats.subscribers) }}</span>
              </div>
            </div>
          </div>

          <!-- Table -->
          <el-table
            :data="paginatedItems"
            row-key="id"
            stripe
            border
            class="cpup_table"
            header-row-class-name="cpup_table-header"
            empty-text="No preferences found. Click Add New to create one."
          >
            <el-table-column type="index" label="#" width="55" align="center" />

            <el-table-column label="Display Name" min-width="200" sortable :sort-by="'display_name'">
              <template #default="{ row }">
                <div class="cpup_name-cell">
                  <span class="cpup_name-icon" :class="'cpup_icon-' + activeTab.replace('_', '-')">
                    <i :class="tabConfig[activeTab].icon"></i>
                  </span>
                  <span class="cpup_name-text">{{ row.display_name }}</span>
                </div>
              </template>
            </el-table-column>

            <el-table-column label="Slug" width="200">
              <template #default="{ row }">
                <code class="cpup_slug-code">{{ row.slug }}</code>
              </template>
            </el-table-column>

            <el-table-column label="Description" min-width="250" show-overflow-tooltip>
              <template #default="{ row }">
                <span class="cpup_desc-text">{{ row.description || '—' }}</span>
              </template>
            </el-table-column>

            <el-table-column label="Status" width="120" align="center">
              <template #default="{ row }">
                <el-switch
                  :model-value="row.status"
                  active-value="enabled"
                  inactive-value="disabled"
                  @change="handleToggleStatus(row)"
                />
              </template>
            </el-table-column>

            <el-table-column label="Subscribers" width="140" align="center" sortable :sort-by="'subscribers_count'">
              <template #default="{ row }">
                <span class="cpup_subscriber-count">
                  <i class="fas fa-users"></i>
                  {{ formatNumber(row.subscribers_count) }}
                </span>
              </template>
            </el-table-column>

            <el-table-column label="Actions" width="170" align="center" fixed="right">
              <template #default="{ row }">
                <div class="cpup_action-buttons">
                  <el-tooltip content="Edit" placement="top">
                    <el-button text size="small" @click="openEditModal(row)" class="cpup_btn-edit">
                      <i class="fas fa-edit"></i>
                    </el-button>
                  </el-tooltip>
                  <el-tooltip content="Duplicate" placement="top">
                    <el-button text size="small" @click="handleDuplicate(row)" class="cpup_btn-duplicate">
                      <i class="fas fa-copy"></i>
                    </el-button>
                  </el-tooltip>
                  <el-tooltip content="Delete" placement="top">
                    <el-button text size="small" type="danger" @click="openDeleteModal(row)" class="cpup_btn-delete">
                      <i class="fas fa-trash-alt"></i>
                    </el-button>
                  </el-tooltip>
                </div>
              </template>
            </el-table-column>
          </el-table>

          <!-- Pagination -->
          <div class="cpup_pagination">
            <el-pagination
              v-model:current-page="currentPage"
              v-model:page-size="pageSize"
              :total="filteredItems.length"
              :page-sizes="[10, 20, 50]"
              layout="total, sizes, prev, pager, next, jumper"
              background
            />
          </div>

          <!-- Tips -->
          <div class="cpup_tips">
            <i class="fas fa-lightbulb"></i>
            <span>Changes are staged locally. Click <strong>Save Changes</strong> in the header to persist all modifications to the server.</span>
          </div>

        </div>
      </div>

      <!-- ==================== Add / Edit Modal ==================== -->
      <el-dialog
        v-model="modalVisible"
        :title="modalMode === 'add' ? 'Add New ' + tabConfig[activeTab].label.replace(/s$/, '') : 'Edit ' + tabConfig[activeTab].label.replace(/s$/, '')"
        width="600px"
        :close-on-click-modal="false"
        @closed="onModalClosed"
        class="cpup_dialog"
      >
        <el-form
          ref="modalFormRef"
          :model="modalForm"
          :rules="modalRules"
          label-position="top"
          class="cpup_modal-form"
        >
          <el-form-item label="Display Name" prop="display_name">
            <el-input
              v-model="modalForm.display_name"
              @input="onDisplayNameChange"
              placeholder="e.g., Product Updates"
              maxlength="50"
              show-word-limit
            />
          </el-form-item>

          <el-form-item label="Slug" prop="slug">
            <el-input
              v-model="modalForm.slug"
              @input="onSlugInput"
              placeholder="e.g., product_updates"
            >
              <template #prepend><i class="fas fa-tag"></i></template>
            </el-input>
            <div class="cpup_slug-hint">
              <i class="fas fa-info-circle"></i>
              Auto-generated from display name. Use only lowercase letters, numbers, and underscores.
            </div>
          </el-form-item>

          <el-form-item label="Description" prop="description">
            <el-input
              v-model="modalForm.description"
              type="textarea"
              :rows="3"
              placeholder="Brief description of this preference..."
              maxlength="200"
              show-word-limit
            />
          </el-form-item>

          <el-form-item label="Status">
            <el-switch
              v-model="modalForm.status"
              active-value="enabled"
              inactive-value="disabled"
              active-text="Enabled"
              inactive-text="Disabled"
            />
          </el-form-item>
        </el-form>

        <template #footer>
          <el-button @click="modalVisible = false">Cancel</el-button>
          <el-button type="primary" @click="handleModalSave">
            <i class="fas fa-save"></i> {{ modalMode === 'add' ? 'Add ' + tabConfig[activeTab].label.replace(/s$/, '') : 'Save Changes' }}
          </el-button>
        </template>
      </el-dialog>

      <!-- ==================== Delete Confirmation ==================== -->
      <el-dialog
        v-model="deleteModalVisible"
        title="Delete Confirmation"
        width="480px"
        :close-on-click-modal="false"
        class="cpup_dialog"
      >
        <div class="cpup_delete-content" v-if="deleteTarget">
          <div class="cpup_delete-icon">
            <i class="fas fa-exclamation-triangle"></i>
          </div>
          <h3 class="cpup_delete-title">
            Are you sure you want to delete "{{ deleteTarget.display_name }}"?
          </h3>
          <p class="cpup_delete-info" v-if="deleteTarget.subscribers_count > 0">
            This preference has <strong>{{ formatNumber(deleteTarget.subscribers_count) }}</strong> subscriber(s).
            Deleting it will not remove subscriber records, but they will no longer be categorized under this preference.
          </p>
          <p class="cpup_delete-info" v-else>
            This preference has no subscribers. You can safely delete it.
          </p>
        </div>
        <template #footer>
          <el-button @click="deleteModalVisible = false">Cancel</el-button>
          <el-button type="danger" @click="handleDelete">
            <i class="fas fa-trash-alt"></i> Delete
          </el-button>
        </template>
      </el-dialog>

      <!-- ==================== Import Modal ==================== -->
      <el-dialog
        v-model="importModalVisible"
        title="Import Preferences"
        width="640px"
        :close-on-click-modal="false"
        class="cpup_dialog"
      >
        <el-form label-position="top" class="cpup_modal-form">
          <el-form-item label="Import Mode">
            <el-radio-group v-model="importMode">
              <el-radio value="merge">Merge with existing (update duplicates)</el-radio>
              <el-radio value="replace">Replace all existing items</el-radio>
            </el-radio-group>
          </el-form-item>

          <el-form-item label="JSON Data">
            <el-input
              v-model="importData"
              type="textarea"
              :rows="10"
              placeholder='[{"display_name":"Example","slug":"example","description":"...","status":"enabled"}]'
            />
          </el-form-item>

          <div class="cpup_import-actions">
            <el-upload
              :auto-upload="false"
              :on-change="handleFileChange"
              accept=".json"
              :show-file-list="false"
            >
              <el-button size="small"><i class="fas fa-upload"></i> Upload JSON File</el-button>
            </el-upload>
            <el-button size="small" @click="downloadTemplate">
              <i class="fas fa-download"></i> Download Template
            </el-button>
          </div>

          <div class="cpup_import-hint">
            <i class="fas fa-info-circle"></i>
            Paste a JSON array of preference items or upload a .json file. Each item must have at least <code>display_name</code> and <code>slug</code> fields.
          </div>
        </el-form>
        <template #footer>
          <el-button @click="importModalVisible = false">Cancel</el-button>
          <el-button type="primary" @click="handleImport">
            <i class="fas fa-file-import"></i> Import
          </el-button>
        </template>
      </el-dialog>

    </div>
  `
};