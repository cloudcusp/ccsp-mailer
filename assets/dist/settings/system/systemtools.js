import { ref, reactive, onMounted, onBeforeUnmount, computed } from "vue";
import { ElMessage, ElNotification, ElMessageBox } from "element-plus";

export default {
  name: "SystemToolsSettings",
  emits: ["dirty-change", "settings-loaded", "settings-error"],
  setup(props, { emit }) {
    const pageTitle = ref("System Tools & Maintenance");
    const breadcrumb = ref(["Advanced", "System Tools"]);

    const isLoading = ref(true);
    const hasError = ref(false);
    let abortController = null;

    // ==================== SYSTEM STATUS ====================
    const systemStatus = ref({
      api_status: true,
      memory_limit: "",
      memory_usage: "",
      memory_peak: "",
      max_execution_time: "",
      upload_max_filesize: "",
      post_max_size: "",
      current_time: "",
      server_time: "",
      timezone: "",
      wp_version: "",
      php_version: "",
      mysql_version: "",
      plugin_version: "",
      db_version: ""
    });

    // CRON JOBS BLOCK — REMOVED (no cronJobs state, no cron methods, no cron UI).

    // ==================== DB TABLES (with permissions + rich metadata) ====================
    const dbTables = ref([]);

    // ==================== DELETE DIALOG STATE ====================
    const deleteDialogVisible = ref(false);
    const deleteLoading = ref(false);
    const deleteType = ref("last_n");
    const deleteNCount = ref(100);
    const deleteBeforeDate = ref(null);

    // ==================== ARCHIVE DIALOG STATE ====================
    const archiveDialogVisible = ref(false);
    const archiveLoading = ref(false);
    const archiveType = ref("all");
    const archiveDateStart = ref(null);
    const archiveDateEnd = ref(null);

    // ==================== TRUNCATE DIALOG STATE (NEW) ====================
    const truncateDialogVisible = ref(false);
    const truncateLoading = ref(false);
    const truncateAcknowledged = ref(false);

    // ==================== TABLE OPERATION DIALOG STATE ====================
    const tableDialogVisible = ref(false);
    const tableDialogTitle = ref("");
    const currentTableAction = ref(""); // 'optimize' | 'analyze' | 'reindex'
    const selectedTable = ref({});

    const tableOperationSteps = ref([
      { id: "validation", label: "Validating Table", status: "pending", icon: "fas fa-check-circle" },
      { id: "execution", label: "Executing Operation", status: "pending", icon: "fas fa-cog" },
      { id: "indexing", label: "Updating Statistics", status: "pending", icon: "fas fa-chart-line" },
      { id: "completion", label: "Finalizing", status: "pending", icon: "fas fa-check" }
    ]);
    const currentStepIndex = ref(0);
    const tableOperationStatus = ref({
      isRunning: false,
      currentStep: null,
      message: "",
      progress: 0,
      errors: []
    });

    // ==================== COMPUTED: per-table button count class ====================
    // Returns the grid modifier class ('has-3', 'has-4', etc.) so the action
    // grid adapts to however many permission buttons are actually allowed.
    const actionGridClass = (table) => {
      const count = (table.permissions || []).length;
      return `has-${Math.max(1, Math.min(6, count))}`;
    };

    // ==================== METHODS ====================

    // Load system data from server (uses get_system_info_new — no cron block)
    const fetchData = async () => {
      if (abortController) abortController.abort();
      abortController = new AbortController();
      isLoading.value = true;
      hasError.value = false;

      try {
        const formData = new FormData();
        formData.append("action", "ccspmailer_admin_action");
        formData.append("admin_action", "ccsp_system_tool_action");
        formData.append("actiontype", "get_system_info_new");
        formData.append("nonce", window.ccspmailer_admin?.nonce || "dummy_nonce");

        const response = await fetch(window.ccspmailer_admin?.ajax_url || "/", {
          method: "POST",
          credentials: "same-origin",
          body: formData,
          signal: abortController.signal
        });

        const result = await response.json();

        if (result.success && result.data) {
          systemStatus.value = result.data.status || systemStatus.value;
          // CRON block intentionally removed
          dbTables.value = result.data.tables || [];
        } else {
          hasError.value = true;
          ElNotification.error("Failed to load system data.");
          emit("settings-error", new Error("Failed to load system data"));
        }
      } catch (err) {
        if (err.name !== "AbortError") {
          hasError.value = true;
          ElNotification.error("Network error fetching system tools.");
          emit("settings-error", err);
        }
      } finally {
        isLoading.value = false;
        emit("settings-loaded", { module: "SystemTools" });
      }
    };

    // Refresh table data
    const refreshTableData = () => {
      fetchData();
      ElNotification({ title: "Refreshed", message: "Table data refreshed", type: "success" });
    };

    // CRON methods (updateCronFrequency / runCronNow) — REMOVED.

    // Open Delete Dialog
    const openDeleteDialog = (table) => {
      selectedTable.value = table;
      deleteType.value = "last_n";
      deleteNCount.value = 100;
      deleteBeforeDate.value = null;
      deleteLoading.value = false;
      deleteDialogVisible.value = true;
    };

    // Open Archive Dialog
    const openArchiveDialog = (table) => {
      selectedTable.value = table;
      archiveType.value = "all";
      archiveDateStart.value = null;
      archiveDateEnd.value = null;
      archiveLoading.value = false;
      archiveDialogVisible.value = true;
    };

    // ==================== NEW: Open Truncate Dialog ====================
    const openTruncateDialog = (table) => {
      selectedTable.value = table;
      truncateAcknowledged.value = false;
      truncateLoading.value = false;
      truncateDialogVisible.value = true;
    };

    // Open Table Dialog (Analyze / Optimize / Reindex)
    const openTableDialog = (table, action) => {
      selectedTable.value = table;
      currentTableAction.value = action;

      const titles = {
        optimize: "Optimize Table",
        analyze: "Analyze Table",
        reindex: "Rebuild Indexes"
      };
      tableDialogTitle.value = titles[action] || "Table Operation";

      tableOperationSteps.value = [
        { id: "validation", label: "Validating Table", status: "pending", icon: "fas fa-check-circle" },
        { id: "execution", label: `${action.charAt(0).toUpperCase() + action.slice(1)}ing Table`, status: "pending", icon: "fas fa-cog" },
        { id: "indexing", label: "Updating Statistics", status: "pending", icon: "fas fa-chart-line" },
        { id: "completion", label: "Finalizing", status: "pending", icon: "fas fa-check" }
      ];
      currentStepIndex.value = 0;
      tableOperationStatus.value = {
        isRunning: false,
        currentStep: null,
        message: "",
        progress: 0,
        errors: []
      };

      tableDialogVisible.value = true;
    };

    // Confirm Delete Data
    const confirmDeleteData = () => {
      const payload = {
        // NOTE: send table_id (short key) — backend validates by whitelist.
        table_id: selectedTable.value.id,
        type: deleteType.value,
        n_count: deleteNCount.value,
        before_date: deleteBeforeDate.value
      };

      ElMessageBox.confirm(
        `This will permanently delete data from ${selectedTable.value.name}. Are you sure?`,
        "Warning",
        { confirmButtonText: "Delete", cancelButtonText: "Cancel", type: "warning" }
      ).then(async () => {
        deleteDialogVisible.value = false;
        deleteLoading.value = true;

        try {
          const formData = new FormData();
          formData.append("action", "ccspmailer_admin_action");
          formData.append("admin_action", "ccsp_system_tool_action");
          formData.append("actiontype", "delete_table_data_new");
          formData.append("nonce", window.ccspmailer_admin?.nonce || "dummy_nonce");
          formData.append("payload", JSON.stringify(payload));

          const response = await fetch(window.ccspmailer_admin?.ajax_url || "/", {
            method: "POST",
            body: formData
          });

          const result = await response.json();

          if (result.success) {
            ElNotification({
              title: "Success",
              message: `${result.data.deleted_count} records deleted successfully`,
              type: "success",
              position: "bottom-right"
            });
            refreshTableData();
          } else {
            ElNotification({
              title: "Failed",
              message: result.data?.message || result.data || "Deletion failed",
              type: "warning",
              position: "bottom-right",
              duration: 5000
            });
            refreshTableData();
          }
        } catch (error) {
          console.error("Delete error:", error);
          ElNotification({
            title: "Error",
            message: error.message || "Failed to delete data",
            type: "error",
            position: "bottom-right"
          });
        } finally {
          deleteLoading.value = false;
        }
      }).catch(() => {});
    };

    // Confirm Archive Data
    const confirmArchiveData = () => {
      if (archiveType.value === "date_range") {
        if (!archiveDateStart.value || !archiveDateEnd.value) {
          ElMessage.error("Please select both start and end dates");
          return;
        }
        if (archiveDateStart.value > archiveDateEnd.value) {
          ElMessage.error("Start date must be before end date");
          return;
        }
      }

      ElMessageBox.confirm(
        `Archive and download all records from ${selectedTable.value.name}?`,
        "Confirm Archive",
        { confirmButtonText: "Download", cancelButtonText: "Cancel", type: "warning" }
      ).then(() => {
        executeArchiveData();
      }).catch(() => {});
    };

    // Execute Archive Data
    const executeArchiveData = async () => {
      archiveLoading.value = true;
      try {
        const formData = new FormData();
        formData.append("action", "ccspmailer_admin_action");
        formData.append("admin_action", "ccsp_system_tool_action");
        formData.append("actiontype", "archive_table_data_new");
        formData.append("nonce", window.ccspmailer_admin?.nonce || "dummy_nonce");
        // NOTE: send table_id (short key) — backend validates by whitelist.
        formData.append("table_id", selectedTable.value.id);
        formData.append("archive_type", archiveType.value);

        if (archiveType.value === "date_range") {
          formData.append("date_start", archiveDateStart.value);
          formData.append("date_end", archiveDateEnd.value);
        }

        const response = await fetch(window.ccspmailer_admin?.ajax_url || "/", {
          method: "POST",
          body: formData
        });

        if (!response.ok) {
          throw new Error("Download failed");
        }

        // If response is JSON (error case), surface the message:
        const contentType = response.headers.get("content-type") || "";
        if (contentType.includes("application/json")) {
          const errJson = await response.json();
          throw new Error(errJson?.data?.message || "Archive failed");
        }

        const contentDisposition = response.headers.get("content-disposition");
        const filename = contentDisposition
          ? contentDisposition.split("filename=")[1].replace(/"/g, "")
          : `archive_${selectedTable.value.id}_${new Date().getTime()}.csv`;

        const blob = await response.blob();
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement("a");
        link.href = url;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        window.URL.revokeObjectURL(url);
        document.body.removeChild(link);

        archiveDialogVisible.value = false;
        ElNotification({
          title: "Success",
          message: `${selectedTable.value.name} archived and downloaded successfully`,
          type: "success",
          position: "bottom-right"
        });

        fetchData();
      } catch (error) {
        console.error("Archive error:", error);
        ElNotification({
          title: "Error",
          message: error.message || "Failed to archive data",
          type: "error",
          position: "bottom-right"
        });
      } finally {
        archiveLoading.value = false;
      }
    };

    // ==================== NEW: Confirm Truncate Data ====================
    const confirmTruncateData = async () => {
      if (!truncateAcknowledged.value) {
        ElMessage.error("Please confirm you understand this is irreversible");
        return;
      }

      ElMessageBox.confirm(
        `FINAL WARNING: This will permanently delete ALL records in ${selectedTable.value.name} and reset auto_increment. Continue?`,
        "Confirm Truncate",
        { confirmButtonText: "Yes, Truncate Now", cancelButtonText: "Cancel", type: "error" }
      ).then(async () => {
        truncateLoading.value = true;
        try {
          const formData = new FormData();
          formData.append("action", "ccspmailer_admin_action");
          formData.append("admin_action", "ccsp_system_tool_action");
          formData.append("actiontype", "truncate_table_new");
          formData.append("nonce", window.ccspmailer_admin?.nonce || "dummy_nonce");
          formData.append("table_id", selectedTable.value.id);

          const response = await fetch(window.ccspmailer_admin?.ajax_url || "/", {
            method: "POST",
            body: formData
          });

          const result = await response.json();

          if (result.success) {
            ElNotification({
              title: "Truncated",
              message: result.data.message || `Table ${selectedTable.value.name} truncated successfully`,
              type: "success",
              position: "bottom-right",
              duration: 5000
            });
            truncateDialogVisible.value = false;
            setTimeout(() => refreshTableData(), 500);
          } else {
            ElNotification({
              title: "Failed",
              message: result.data?.message || "Truncate failed",
              type: "error",
              position: "bottom-right",
              duration: 6000
            });
          }
        } catch (error) {
          console.error("Truncate error:", error);
          ElNotification({
            title: "Error",
            message: error.message || "Failed to truncate table",
            type: "error",
            position: "bottom-right"
          });
        } finally {
          truncateLoading.value = false;
        }
      }).catch(() => {});
    };

    // Execute Step (for table operations)
    const executeStep = async (stepId, operation) => {
      const stepIndex = tableOperationSteps.value.findIndex((s) => s.id === stepId);
      if (stepIndex === -1) return;

      currentStepIndex.value = stepIndex;
      const step = tableOperationSteps.value[stepIndex];

      step.status = "running";
      tableOperationStatus.value.currentStep = stepId;
      tableOperationStatus.value.message = `${step.label}...`;

      try {
        const result = await operation();
        step.status = "completed";
        tableOperationStatus.value.progress = Math.round(
          ((stepIndex + 1) / tableOperationSteps.value.length) * 100
        );
        await new Promise((resolve) => setTimeout(resolve, 800));
        return result;
      } catch (error) {
        step.status = "error";
        tableOperationStatus.value.isRunning = false;
        throw error;
      }
    };

    // Execute Table Action (Analyze / Optimize / Reindex)
    const executeTableAction = async () => {
      const action = currentTableAction.value;
      const tableId = selectedTable.value.id;

      tableOperationStatus.value.isRunning = true;
      currentStepIndex.value = 0;

      try {
        // Step 1: Validation — uses validate_table_new
        await executeStep("validation", async () => {
          const formData = new FormData();
          formData.append("action", "ccspmailer_admin_action");
          formData.append("admin_action", "ccsp_system_tool_action");
          formData.append("actiontype", "validate_table_new");
          formData.append("nonce", window.ccspmailer_admin?.nonce || "dummy_nonce");
          formData.append("table_id", tableId);

          const response = await fetch(window.ccspmailer_admin?.ajax_url || "/", {
            method: "POST",
            body: formData
          });

          const result = await response.json();
          if (!result.success) {
            const msg = result.data?.message || (typeof result.data === "string" ? result.data : "Table validation failed");
            throw new Error("Table validation failed: " + msg);
          }
          return result.data;
        });

        // Step 2: Execution — uses manage_table_new (OPTIMIZE / ANALYZE / REPAIR-or-OPTIMIZE on server)
        await executeStep("execution", async () => {
          const formData = new FormData();
          formData.append("action", "ccspmailer_admin_action");
          formData.append("admin_action", "ccsp_system_tool_action");
          formData.append("actiontype", "manage_table_new");
          formData.append("nonce", window.ccspmailer_admin?.nonce || "dummy_nonce");
          formData.append("table_id", tableId);
          formData.append("operation", action);

          const response = await fetch(window.ccspmailer_admin?.ajax_url || "/", {
            method: "POST",
            body: formData
          });

          const result = await response.json();
          if (!result.success) {
            const msg = result.data?.message || (typeof result.data === "string" ? result.data : `${action} operation failed`);
            throw new Error(msg);
          }
          return result.data;
        });

        // Step 3: Statistics update — uses update_statistics_new (server runs ANALYZE TABLE)
        await executeStep("indexing", async () => {
          const formData = new FormData();
          formData.append("action", "ccspmailer_admin_action");
          formData.append("admin_action", "ccsp_system_tool_action");
          formData.append("actiontype", "update_statistics_new");
          formData.append("nonce", window.ccspmailer_admin?.nonce || "dummy_nonce");
          formData.append("table_id", tableId);

          const response = await fetch(window.ccspmailer_admin?.ajax_url || "/", {
            method: "POST",
            body: formData
          });

          const result = await response.json();
          if (!result.success) {
            // Non-fatal — fall back gracefully (same behavior as old code)
            return { message: "Statistics update skipped" };
          }
          return result.data || { message: "Statistics updated" };
        });

        // Step 4: Completion
        await executeStep("completion", async () => {
          await new Promise((resolve) => setTimeout(resolve, 500));
          return { message: "Operation completed successfully" };
        });

        tableOperationStatus.value.message = "All operations completed successfully!";
        ElNotification({
          title: "Success",
          message: `Table ${action} completed successfully`,
          type: "success",
          position: "bottom-right",
          duration: 3000
        });

        await new Promise((resolve) => setTimeout(resolve, 2000));
        refreshTableData();

        tableOperationStatus.value.isRunning = false;
      } catch (error) {
        console.error("Table operation error:", error);

        if (tableOperationSteps.value[currentStepIndex.value]) {
          tableOperationSteps.value[currentStepIndex.value].status = "error";
        }

        tableOperationStatus.value.isRunning = false;
        tableOperationStatus.value.message = `Error: ${error.message}`;
        tableOperationStatus.value.errors.push(error.message);

        ElNotification({
          title: "Error",
          message: error.message || "Operation failed",
          type: "error",
          position: "bottom-right"
        });
      }
    };

    // Close table dialog (before-close handler)
    const closeTableDialog = (done) => {
      if (!tableOperationStatus.value.isRunning) {
        tableDialogVisible.value = false;
        if (typeof done === "function") done();
      }
    };

    onMounted(() => fetchData());
    onBeforeUnmount(() => {
      if (abortController) abortController.abort();
    });

    return {
      pageTitle,
      breadcrumb,
      isLoading,
      hasError,
      fetchData,
      systemStatus,
      // CRON block intentionally removed
      dbTables,
      // Delete dialog
      deleteDialogVisible,
      deleteLoading,
      deleteType,
      deleteNCount,
      deleteBeforeDate,
      // Archive dialog
      archiveDialogVisible,
      archiveLoading,
      archiveType,
      archiveDateStart,
      archiveDateEnd,
      // Truncate dialog (NEW)
      truncateDialogVisible,
      truncateLoading,
      truncateAcknowledged,
      // Table operation dialog
      tableDialogVisible,
      tableDialogTitle,
      currentTableAction,
      selectedTable,
      tableOperationSteps,
      currentStepIndex,
      tableOperationStatus,
      // Computed / helpers
      actionGridClass,
      // Methods
      refreshTableData,
      openDeleteDialog,
      openArchiveDialog,
      openTruncateDialog,
      openTableDialog,
      confirmDeleteData,
      confirmArchiveData,
      confirmTruncateData,
      executeTableAction,
      closeTableDialog
    };
  },

  template: `
    <div class="st_wrapper">
      <!-- ==================== PAGE HEADER ==================== -->
      <div class="st_page-header">
        <div class="st_header-left">
          <div class="st_breadcrumb">
            <i class="fas fa-folder"></i>
            <span v-for="(crumb, index) in breadcrumb" :key="index">
              <span class="st_breadcrumb-separator">/</span>
              <span :class="{ 'st_breadcrumb-active': index === breadcrumb.length - 1 }">{{ crumb }}</span>
            </span>
          </div>
          <h2 class="st_page-title">{{ pageTitle }}</h2>
        </div>
        <div class="st_header-right">
          <el-button @click="fetchData" size="medium">
            <i class="fas fa-sync-alt"></i> Refresh Data
          </el-button>
        </div>
      </div>

      <!-- ==================== CONTENT ==================== -->
      <div class="st_form-content" v-if="!isLoading && !hasError">

        <!-- ===================== 1. SYSTEM STATUS ===================== -->
        <div class="ccspconfig-card">
          <div class="ccspconfig-card-header">
            <i class="fas fa-server"></i> System Status
          </div>
          <div class="ccspconfig-system-grid">

            <div class="ccspconfig-status-item">
              <div class="status-icon success"><i class="fas fa-plug"></i></div>
              <div class="status-info">
                <span class="label">REST API Status</span>
                <span class="value" :class="systemStatus.api_status ? 'text-success' : 'text-danger'">
                  {{ systemStatus.api_status ? 'Connected' : 'Disconnected' }}
                </span>
              </div>
            </div>
            <div class="ccspconfig-status-item">
              <div class="status-icon info"><i class="fas fa-memory"></i></div>
              <div class="status-info">
                <span class="label">Server Memory Limit</span>
                <span class="value">{{ systemStatus.memory_limit }}</span>
              </div>
            </div>
            <div class="ccspconfig-status-item">
              <div class="status-icon info"><i class="fas fa-microchip"></i></div>
              <div class="status-info">
                <span class="label">Memory Usage</span>
                <span class="value">{{ systemStatus.memory_usage }}</span>
              </div>
            </div>
            <div class="ccspconfig-status-item">
              <div class="status-icon info"><i class="fas fa-chart-line"></i></div>
              <div class="status-info">
                <span class="label">Memory Peak</span>
                <span class="value">{{ systemStatus.memory_peak }}</span>
              </div>
            </div>
            <div class="ccspconfig-status-item">
              <div class="status-icon info"><i class="fas fa-stopwatch"></i></div>
              <div class="status-info">
                <span class="label">Max Execution Time</span>
                <span class="value">{{ systemStatus.max_execution_time }}</span>
              </div>
            </div>
            <div class="ccspconfig-status-item">
              <div class="status-icon warning"><i class="fas fa-upload"></i></div>
              <div class="status-info">
                <span class="label">Upload Max Filesize</span>
                <span class="value">{{ systemStatus.upload_max_filesize }}</span>
              </div>
            </div>
            <div class="ccspconfig-status-item">
              <div class="status-icon warning"><i class="fas fa-exclamation-triangle"></i></div>
              <div class="status-info">
                <span class="label">Post Max Size</span>
                <span class="value">{{ systemStatus.post_max_size }}</span>
              </div>
            </div>
            <div class="ccspconfig-status-item">
              <div class="status-icon primary"><i class="fas fa-clock"></i></div>
              <div class="status-info">
                <span class="label">Server Current Time</span>
                <span class="value">{{ systemStatus.current_time }}</span>
              </div>
            </div>
            <div class="ccspconfig-status-item">
              <div class="status-icon primary"><i class="fas fa-history"></i></div>
              <div class="status-info">
                <span class="label">Server Time</span>
                <span class="value">{{ systemStatus.server_time }}</span>
              </div>
            </div>
            <div class="ccspconfig-status-item">
              <div class="status-icon primary"><i class="fas fa-globe"></i></div>
              <div class="status-info">
                <span class="label">Server Timezone</span>
                <span class="value">{{ systemStatus.timezone }}</span>
              </div>
            </div>
            <div class="ccspconfig-status-item">
              <div class="status-icon success"><i class="fab fa-wordpress"></i></div>
              <div class="status-info">
                <span class="label">WordPress Version</span>
                <span class="value">{{ systemStatus.wp_version }}</span>
              </div>
            </div>
            <div class="ccspconfig-status-item">
              <div class="status-icon success"><i class="fab fa-php"></i></div>
              <div class="status-info">
                <span class="label">PHP Version</span>
                <span class="value">{{ systemStatus.php_version }}</span>
              </div>
            </div>
            <div class="ccspconfig-status-item">
              <div class="status-icon success"><i class="fas fa-database"></i></div>
              <div class="status-info">
                <span class="label">MySQL Version</span>
                <span class="value">{{ systemStatus.mysql_version }}</span>
              </div>
            </div>
            <div class="ccspconfig-status-item">
              <div class="status-icon primary"><i class="fas fa-puzzle-piece"></i></div>
              <div class="status-info">
                <span class="label">CRM Plugin Version</span>
                <span class="value">{{ systemStatus.plugin_version }}</span>
              </div>
            </div>
            <div class="ccspconfig-status-item">
              <div class="status-icon primary"><i class="fas fa-layer-group"></i></div>
              <div class="status-info">
                <span class="label">Plugin Database Version</span>
                <span class="value">{{ systemStatus.db_version }}</span>
              </div>
            </div>

          </div>
        </div>

        <!-- =================================================== -->
        <!-- 2. CRON STATUS & SCHEDULING — BLOCK REMOVED         -->
        <!-- =================================================== -->

        <!-- ===================== 2. DATA MANAGEMENT ===================== -->
        <div class="ccspconfig-card">
          <div class="ccspconfig-card-header">
            <i class="fas fa-database"></i> Data Management <span><el-tag type="danger" effect="light" size="small" >Be Careful When Performing Data Operations It can affect reports, crm data, and other critical information</el-tag></span>
            <button class="ccspconfig-btn-refresh" @click="refreshTableData">
              <i class="fas fa-sync-alt"></i> Refresh Data
            </button>
          </div>

          <div class="ccspconfig-db-grid">
            <div v-for="table in dbTables" :key="table.id" class="ccspconfig-db-card">

              <!-- ===== Card Header ===== -->
              <div class="db-card-header">
                <div class="db-icon"><i :class="table.icon || 'fas fa-table'"></i></div>
                <div class="db-info">
                  <h4>{{ table.name }}</h4>
                  <span class="db-subtitle">{{ table.subtitle }}</span>
                </div>
                <span class="db-status-pill" :class="table.status">
                  {{ table.status === 'active' ? 'Active' : table.status === 'empty' ? 'Empty' : 'Missing' }}
                </span>
              </div>

              <!-- ===== Primary Stats Row (Records / Size / Engine) ===== -->
              <div class="db-stats">
                <div class="stat">
                  <span class="stat-label">Records</span>
                  <span class="stat-value">{{ table.records }}</span>
                </div>
                <div class="stat">
                  <span class="stat-label">Size</span>
                  <span class="stat-value">{{ table.size }}</span>
                </div>
                <div class="stat">
                  <span class="stat-label">Engine</span>
                  <span class="stat-value">{{ table.engine }}</span>
                </div>
              </div>

              <!-- ===== Rich Detail Grid (NEW — fills whitespace) ===== -->
              <div class="db-detail-grid">
               <!-- <div class="db-detail-item">
                  <span class="detail-label"><i class="fas fa-columns"></i> Columns</span>
                  <span class="detail-value">{{ table.column_count }}</span>
                </div> 
                <div class="db-detail-item">
                  <span class="detail-label"><i class="fas fa-key"></i> Indexes</span>
                  <span class="detail-value">{{ table.index_count }}</span>
                </div> -->
                <div class="db-detail-item">
                  <span class="detail-label"><i class="fas fa-sort-numeric-up"></i> Auto Inc.</span>
                  <span class="detail-value">{{ table.auto_increment }}</span>
                </div>
                <div class="db-detail-item">
                  <span class="detail-label"><i class="fas fa-language"></i> Collation</span>
                  <span class="detail-value" :title="table.collation">{{ table.collation }}</span>
                </div>
                <div class="db-detail-item">
                  <span class="detail-label"><i class="fas fa-hdd"></i> Data Len.</span>
                  <span class="detail-value">{{ table.data_length }}</span>
                </div>
                <div class="db-detail-item">
                  <span class="detail-label"><i class="fas fa-indent"></i> Index Len.</span>
                  <span class="detail-value">{{ table.index_length }}</span>
                </div>
              <!--  <div class="db-detail-item">
                  <span class="detail-label"><i class="fas fa-ruler"></i> Avg Row</span>
                  <span class="detail-value">{{ table.avg_row_length }}</span>
                </div>
                <div class="db-detail-item">
                  <span class="detail-label"><i class="fas fa-history"></i> Last Act.</span>
                  <span class="detail-value" :title="table.last_activity">{{ table.last_activity }}</span>
                </div>
                <div class="db-detail-item">
                  <span class="detail-label"><i class="fas fa-plus-circle"></i> Created</span>
                  <span class="detail-value" :title="table.create_time">{{ table.create_time }}</span>
                </div>
                <div class="db-detail-item">
                  <span class="detail-label"><i class="fas fa-edit"></i> Updated</span>
                  <span class="detail-value" :title="table.update_time">{{ table.update_time }}</span>
                </div> -->
              </div>

              <!-- ===== Description (italic muted) ===== -->
              <div class="db-description" :title="table.description">
                <i class="fas fa-info-circle"></i> {{ table.description }}
              </div>

              <!-- ===== Permission-Aware Action Grid ===== -->
              <div class="db-actions" :class="actionGridClass(table)">
                <button v-if="table.permissions && table.permissions.includes('analyze')"
                        class="btn-op btn-analyze"
                        @click="openTableDialog(table, 'analyze')"
                        :title="'Analyze ' + table.name">
                  <i class="fas fa-search"></i> Analyze
                </button>
                <button v-if="table.permissions && table.permissions.includes('optimize')"
                        class="btn-op btn-optimize"
                        @click="openTableDialog(table, 'optimize')"
                        :title="'Optimize ' + table.name">
                  <i class="fas fa-bolt"></i> Optimize
                </button>
                <button v-if="table.permissions && table.permissions.includes('reindex')"
                        class="btn-op btn-reindex"
                        @click="openTableDialog(table, 'reindex')"
                        :title="'Reindex ' + table.name">
                  <i class="fas fa-sync-alt"></i> ReIndex
                </button>
                <button v-if="table.permissions && table.permissions.includes('archive')"
                        class="btn-op btn-archive"
                        @click="openArchiveDialog(table)"
                        :title="'Archive ' + table.name">
                  <i class="fas fa-archive"></i> Archive
                </button>
                <button v-if="table.permissions && table.permissions.includes('delete')"
                        class="btn-op btn-delete"
                        @click="openDeleteDialog(table)"
                        :title="'Delete rows from ' + table.name">
                  <i class="fas fa-trash"></i> Delete
                </button>
                <button v-if="table.permissions && table.permissions.includes('truncate')"
                        class="btn-op btn-truncate"
                        @click="openTruncateDialog(table)"
                        :title="'Truncate ' + table.name + ' (irreversible)'">
                  <i class="fas fa-broom"></i> Truncate
                </button>
              </div>
            </div>
          </div>
        </div>

      </div>

      <!-- ==================== LOADING SKELETON ==================== -->
      <div class="st_skeleton" v-if="isLoading">
        <el-skeleton :rows="10" animated />
      </div>

      <!-- ==================== ERROR STATE ==================== -->
      <div class="st_error-state" v-if="hasError">
        <i class="fas fa-exclamation-triangle"></i>
        <h3>Failed to Load System Data</h3>
        <p>An error occurred while fetching system tools information. Please try again.</p>
        <el-button type="primary" @click="fetchData">Retry</el-button>
      </div>

      <!-- ==================== DELETE DIALOG ==================== -->
      <el-dialog
        v-model="deleteDialogVisible"
        width="540px"
        class="ccspdlg_dialog ccspdlg_dialog_danger"
        :show-close="true"
      >
        <template #header>
          <div class="ccspdlg_header">
            <div class="ccspdlg_icon_badge ccspdlg_danger_badge">
              <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="ccspdlg_header_text">
              <span>Delete Data</span>
              <small>Table: {{ selectedTable.name }}</small>
            </div>
          </div>
        </template>

        <div class="ccspdlg_content">
          <el-alert type="error" :closable="false" show-icon class="ccspdlg_alert">
            <template #title><strong>Irreversible Action</strong></template>
            You are about to permanently delete records from <strong>{{ selectedTable.actual_name }}</strong>. Please proceed with caution.
          </el-alert>

          <div class="ccspdlg_radio_group">
            <div class="ccspdlg_radio_card"
                 :class="{ 'ccspdlg_radio_active': deleteType === 'last_n' }"
                 @click="deleteType = 'last_n'">
              <div class="ccspdlg_rc_icon"><i class="fas fa-sort-amount-down"></i></div>
              <div class="ccspdlg_rc_text">
                <strong>Delete Last N Records</strong>
                <small>Remove oldest records</small>
              </div>
              <el-radio v-model="deleteType" label="last_n">&nbsp;</el-radio>
            </div>
            <div class="ccspdlg_radio_card"
                 :class="{ 'ccspdlg_radio_active': deleteType === 'before_date' }"
                 @click="deleteType = 'before_date'">
              <div class="ccspdlg_rc_icon"><i class="fas fa-calendar-times"></i></div>
              <div class="ccspdlg_rc_text">
                <strong>Delete Before Date</strong>
                <small>Remove records older than a specific date</small>
              </div>
              <el-radio v-model="deleteType" label="before_date">&nbsp;</el-radio>
            </div>
          </div>

          <div class="ccspdlg_input_block" v-if="deleteType === 'last_n'">
            <label><i class="fas fa-hashtag"></i> Number of Records</label>
            <el-input-number v-model="deleteNCount" :min="1" :max="10000" style="width: 100%;" controls-position="right"></el-input-number>
          </div>

          <div class="ccspdlg_input_block" v-if="deleteType === 'before_date'">
            <label><i class="fas fa-calendar-alt"></i> Select Date</label>
            <el-date-picker v-model="deleteBeforeDate" type="date" placeholder="Choose cutoff date" style="width: 100%;"></el-date-picker>
          </div>
        </div>

        <template #footer>
          <div class="ccspdlg_footer">
            <el-button @click="deleteDialogVisible = false" :disabled="deleteLoading">
              <i class="fas fa-times"></i> Cancel
            </el-button>
            <el-button type="danger" :loading="deleteLoading" @click="confirmDeleteData">
              <i class="fas fa-trash-alt"></i> Confirm Delete
            </el-button>
          </div>
        </template>
      </el-dialog>

      <!-- ==================== ARCHIVE DIALOG ==================== -->
      <el-dialog
        v-model="archiveDialogVisible"
        width="540px"
        class="ccspdlg_dialog ccspdlg_dialog_info"
        :show-close="true"
      >
        <template #header>
          <div class="ccspdlg_header">
            <div class="ccspdlg_icon_badge ccspdlg_info_badge">
              <i class="fas fa-archive"></i>
            </div>
            <div class="ccspdlg_header_text">
              <span>Archive Data</span>
              <small>Table: {{ selectedTable.name }}</small>
            </div>
          </div>
        </template>

        <div class="ccspdlg_content">
          <el-alert type="info" :closable="false" show-icon class="ccspdlg_alert">
            <template #title><strong>Export &amp; Archive</strong></template>
            Download records from <strong>{{ selectedTable.actual_name }}</strong> as a backup file.
          </el-alert>

          <div class="ccspdlg_radio_group">
            <div class="ccspdlg_radio_card"
                 :class="{ 'ccspdlg_radio_active': archiveType === 'all' }"
                 @click="archiveType = 'all'">
              <div class="ccspdlg_rc_icon"><i class="fas fa-database"></i></div>
              <div class="ccspdlg_rc_text">
                <strong>Download All Records</strong>
                <small>Export the entire table data</small>
              </div>
              <el-radio v-model="archiveType" label="all">&nbsp;</el-radio>
            </div>
            <div class="ccspdlg_radio_card"
                 :class="{ 'ccspdlg_radio_active': archiveType === 'date_range' }"
                 @click="archiveType = 'date_range'">
              <div class="ccspdlg_rc_icon"><i class="fas fa-calendar-week"></i></div>
              <div class="ccspdlg_rc_text">
                <strong>Download Date Range</strong>
                <small>Export records within a specific period</small>
              </div>
              <el-radio v-model="archiveType" label="date_range">&nbsp;</el-radio>
            </div>
          </div>

          <div class="ccspdlg_input_block" v-if="archiveType === 'date_range'">
            <label><i class="fas fa-sign-in-alt"></i> Start Date</label>
            <el-date-picker v-model="archiveDateStart" type="date" placeholder="Select start date" style="width: 100%;"></el-date-picker>
          </div>
          <div class="ccspdlg_input_block" v-if="archiveType === 'date_range'">
            <label><i class="fas fa-sign-out-alt"></i> End Date</label>
            <el-date-picker v-model="archiveDateEnd" type="date" placeholder="Select end date" style="width: 100%;"></el-date-picker>
          </div>
        </div>

        <template #footer>
          <div class="ccspdlg_footer">
            <el-button @click="archiveDialogVisible = false" :disabled="archiveLoading">
              <i class="fas fa-times"></i> Cancel
            </el-button>
            <el-button type="primary" :loading="archiveLoading" @click="confirmArchiveData">
              <i class="fas fa-download"></i> Download &amp; Archive
            </el-button>
          </div>
        </template>
      </el-dialog>

      <!-- ==================== TRUNCATE DIALOG (NEW) ==================== -->
      <el-dialog
        v-model="truncateDialogVisible"
        width="540px"
        class="ccspdlg_dialog ccspdlg_dialog_danger"
        :show-close="true"
        :close-on-click-modal="false"
      >
        <template #header>
          <div class="ccspdlg_header">
            <div class="ccspdlg_icon_badge ccspdlg_danger_badge">
              <i class="fas fa-broom"></i>
            </div>
            <div class="ccspdlg_header_text">
              <span>Truncate Table</span>
              <small>Table: {{ selectedTable.name }}</small>
            </div>
          </div>
        </template>

        <div class="ccspdlg_content">
          <el-alert type="error" :closable="false" show-icon class="ccspdlg_alert">
            <template #title><strong>Danger Zone — Irreversible</strong></template>
            Truncating <strong>{{ selectedTable.actual_name }}</strong> will permanently remove
            <strong>{{ selectedTable.records }}</strong> record(s) and reset the auto-increment counter.
            This cannot be undone.
          </el-alert>

          <!-- Impact summary -->
          <div class="ccspdlg_input_block">
            <label><i class="fas fa-clipboard-list"></i> Truncation Impact Summary</label>
            <div class="db-detail-grid ccspdlg_impact_grid">
              <div class="db-detail-item">
                <span class="detail-label"><i class="fas fa-database"></i> Table</span>
                <span class="detail-value"><code>{{ selectedTable.actual_name }}</code></span>
              </div>
              <div class="db-detail-item">
                <span class="detail-label"><i class="fas fa-hashtag"></i> Rows</span>
                <span class="detail-value">{{ selectedTable.records }}</span>
              </div>
              <div class="db-detail-item">
                <span class="detail-label"><i class="fas fa-hdd"></i> Size</span>
                <span class="detail-value">{{ selectedTable.size }}</span>
              </div>
              <div class="db-detail-item">
                <span class="detail-label"><i class="fas fa-sort-numeric-up"></i> Auto Inc.</span>
                <span class="detail-value">{{ selectedTable.auto_increment }} <em style="color: var(--st-danger);">(will reset)</em></span>
              </div>
            </div>
          </div>

          <!-- Acknowledgement checkbox -->
          <div class="ccspdlg_input_block ccspdlg_ack_block">
            <label><i class="fas fa-exclamation-circle"></i> Confirm Understanding</label>
            <el-checkbox v-model="truncateAcknowledged">
              I understand that truncating this table is <strong>irreversible</strong> and all data will be lost.
            </el-checkbox>
          </div>
        </div>

        <template #footer>
          <div class="ccspdlg_footer">
            <el-button @click="truncateDialogVisible = false" :disabled="truncateLoading">
              <i class="fas fa-times"></i> Cancel
            </el-button>
            <el-button type="danger"
                       :loading="truncateLoading"
                       :disabled="!truncateAcknowledged"
                       @click="confirmTruncateData">
              <i class="fas fa-broom"></i> Truncate Table
            </el-button>
          </div>
        </template>
      </el-dialog>

      <!-- ==================== OPTIMIZE / ANALYZE / REINDEX DIALOG ==================== -->
      <el-dialog
        v-model="tableDialogVisible"
        :title="tableDialogTitle"
        width="1200px"
        margin-top="12vh"
        class="ccspconfig-table-dialog"
        :before-close="closeTableDialog"
      >
        <div class="table-operation-container">
          <!-- Steps Sidebar -->
          <div class="operation-steps-sidebar">
            <div class="steps-header">
              <i class="fas fa-list-check"></i>
              <span>Operation Steps</span>
            </div>

            <div class="steps-list">
              <div v-for="(step, index) in tableOperationSteps" :key="step.id"
                   :class="['step-item', step.status]">
                <div class="step-number">
                  <i v-if="step.status === 'pending'" class="fas fa-circle"></i>
                  <i v-else-if="step.status === 'running'" class="fas fa-spinner fa-spin"></i>
                  <i v-else-if="step.status === 'completed'" class="fas fa-check-circle"></i>
                  <i v-else-if="step.status === 'error'" class="fas fa-times-circle"></i>
                  <span class="step-num">{{ index + 1 }}</span>
                </div>

                <div class="step-label">
                  <p class="label-text">{{ step.label }}</p>
                  <span v-if="step.status === 'completed'" class="status-text completed">
                    <i class="fas fa-check"></i> Done
                  </span>
                  <span v-else-if="step.status === 'running'" class="status-text running">
                    <i class="fas fa-hourglass-start"></i> Running
                  </span>
                  <span v-else-if="step.status === 'error'" class="status-text error">
                    <i class="fas fa-exclamation"></i> Failed
                  </span>
                </div>

                <div v-if="index < tableOperationSteps.length - 1" class="step-connector"></div>
              </div>
            </div>

            <div class="progress-container" v-if="tableOperationStatus.isRunning || tableOperationStatus.progress > 0">
              <div class="progress-label">Overall Progress</div>
              <div class="progress-bar">
                <div class="progress-fill" :style="{ width: tableOperationStatus.progress + '%' }"></div>
              </div>
              <div class="progress-text">{{ tableOperationStatus.progress }}%</div>
            </div>
          </div>

          <!-- Information and Details -->
          <div class="operation-content">
            <div class="operation-info-section">
              <div class="info-card">
                <div class="info-header">
                  <i :class="'fas fa-' + (currentTableAction === 'optimize' ? 'bolt' : currentTableAction === 'analyze' ? 'search' : 'sync-alt')"></i>
                  <span>{{ tableDialogTitle }}</span>
                </div>

                <div v-if="currentTableAction === 'optimize'" class="info-details">
                  <h4><i class="fas fa-lightbulb"></i> What This Does</h4>
                  <p>Defragments the table, reclaims unused space, and improves storage efficiency. This operation rebuilds the table internally.</p>
                  <h4><i class="fas fa-clock"></i> Expected Duration</h4>
                  <p>Depends on table size. Usually 30 seconds to 5 minutes for medium-sized tables.</p>
                  <h4><i class="fas fa-info-circle"></i> Benefits</h4>
                  <ul>
                    <li>Reduces disk space usage</li>
                    <li>Improves query performance</li>
                    <li>Fixes table fragmentation</li>
                  </ul>
                </div>

                <div v-else-if="currentTableAction === 'analyze'" class="info-details">
                  <h4><i class="fas fa-lightbulb"></i> What This Does</h4>
                  <p>Updates index statistics so the query optimizer can choose the most efficient execution plan.</p>
                  <h4><i class="fas fa-clock"></i> Expected Duration</h4>
                  <p>Very fast. Usually completes in 5-10 seconds even for large tables.</p>
                  <h4><i class="fas fa-info-circle"></i> When to Use</h4>
                  <ul>
                    <li>After large data changes</li>
                    <li>When queries suddenly slow down</li>
                    <li>After data import/migration</li>
                  </ul>
                </div>

                <div v-else-if="currentTableAction === 'reindex'" class="info-details">
                  <h4><i class="fas fa-lightbulb"></i> What This Does</h4>
                  <p>Rebuilds table indexes to improve lookup speed and fix fragmentation. For MyISAM tables this runs <code>REPAIR TABLE</code>; for InnoDB it runs <code>OPTIMIZE TABLE</code>.</p>
                  <h4><i class="fas fa-clock"></i> Expected Duration</h4>
                  <p>Moderate. Usually 1-3 minutes depending on index complexity.</p>
                  <h4><i class="fas fa-info-circle"></i> When to Use</h4>
                  <ul>
                    <li>When indexed queries become slow</li>
                    <li>After heavy updates on indexed columns</li>
                    <li>If index corruption is suspected</li>
                  </ul>
                </div>
              </div>

              <div class="table-info-card">
                <div class="table-info-header">
                  <i class="fas fa-database"></i>
                  <span>Table Information</span>
                </div>
                <div class="table-info-content">
                  <div class="info-row">
                    <span class="label">Table Name:</span>
                    <code>{{ selectedTable.actual_name }}</code>
                  </div>
                  <div class="info-row">
                    <span class="label">Records:</span>
                    <strong>{{ selectedTable.records }}</strong>
                  </div>
                  <div class="info-row">
                    <span class="label">Size:</span>
                    <strong>{{ selectedTable.size }}</strong>
                  </div>
                </div>
              </div>
            </div>

            <div class="operation-details-section">
              <div v-if="tableOperationStatus.message"
                   :class="['status-message', tableOperationStatus.isRunning ? 'running' : tableOperationStatus.errors.length > 0 ? 'error' : 'success']">
                <i :class="tableOperationStatus.isRunning ? 'fas fa-spinner fa-spin' : tableOperationStatus.errors.length > 0 ? 'fas fa-exclamation-circle' : 'fas fa-check-circle'"></i>
                {{ tableOperationStatus.message }}
              </div>

              <div v-if="tableOperationStatus.errors.length > 0" class="errors-box">
                <div class="errors-header">
                  <i class="fas fa-exclamation-triangle"></i>
                  <span>Errors Encountered</span>
                </div>
                <div class="errors-list">
                  <div v-for="(error, index) in tableOperationStatus.errors" :key="index" class="error-item">
                    {{ error }}
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <template #footer>
          <span class="dialog-footer">
            <el-button @click="tableDialogVisible = false" :disabled="tableOperationStatus.isRunning">
              {{ tableOperationStatus.errors.length > 0 ? 'Close' : 'Cancel' }}
            </el-button>
            <el-button v-if="!tableOperationStatus.isRunning && tableOperationStatus.progress === 0"
                       type="primary" @click="executeTableAction">
              <i class="fas fa-play"></i> Proceed
            </el-button>
            <el-button v-else-if="tableOperationStatus.isRunning" loading type="primary" disabled>
              Processing...
            </el-button>
            <el-button v-else type="success" @click="tableDialogVisible = false">
              <i class="fas fa-check"></i> Complete
            </el-button>
          </span>
        </template>
      </el-dialog>

    </div>
  `
};
