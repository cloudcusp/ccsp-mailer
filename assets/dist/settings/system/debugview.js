import { ref, reactive, computed, onMounted, onBeforeUnmount, watch, nextTick } from "vue";
import { ElMessage, ElNotification, ElMessageBox } from "element-plus";
import * as echarts from "echarts";

export default {
  name: "DebugSettings",
  emits: ["dirty-change", "settings-loaded", "settings-error"],
  setup(props, { emit }) {
    const pageTitle = ref("Debug & System Logs");

    const defaultLogSettings = {
      enabled: false,
      min_log_level: "info",
      log_channel: "all",
      stack_traces: true,
      request_data: true,
      response_data: true,
      user_context: true,
      retention_period: 30,
      max_file_size: 5,
      max_files: 10,
      auto_rotate: true,
      compress_old_logs: false,
      include_memory_usage: true,
      log_format: "text",
      date_format: "Y-m-d H:i:s",
      include_ip_address: true,
      deduplication: false,
      rate_limiting: false,
      sampling_rate: 100,
    };

    const defaultSettings = {
      logSettings: { ...defaultLogSettings },
      filesStats: {
        totalFiles: 0,
        totalSize: "0 MB",
        oldestFile: "—",
        oldestDaysAgo: 0,
        newestFile: "—",
        newestDaysAgo: 0,
      },
      filesList: [],
      filesPagination: { current: 1, pageSize: 10 },
      statsData: {
        totalEntries: 0,
        totalFiles: 0,
        totalSize: "0 MB",
        logsOverTime: { dates: [], counts: [] },
        logsByLevel: { labels: [], values: [], colors: [] },
        topSources: [],
        fileSizeOverTime: { dates: [], sizes: [] },
        logsByChannel: [],
      },
      viewerData: {
        currentFile: "",
        currentFileSize: "0 MB",
        entries: [],
      },
      viewerPagination: { current: 1, pageSize: 20, total: 0 },
    };

    const form = reactive(JSON.parse(JSON.stringify(defaultSettings)));
    const isDirty = ref(false);
    const isLoading = ref(true);
    const hasError = ref(false);
    const isSaving = ref(false);

    const activeTab = ref("settings");
    const selectedEntry = ref(null);
    const showDetailPanel = ref(false);
    const viewerFilterLevel = ref("");
    const viewerSearchQuery = ref("");

    const loading = reactive({
      files: false,
      statistics: false,
      viewer: false,
    });

    const dataLoaded = reactive({
      files: false,
      statistics: false,
      viewer: false,
    });

    const chartInstances = reactive({});
    const chartInitRetries = ref(0);
    const maxChartRetries = 15;
    const chartInitTimer = ref(null);

    const logsOverTimeChart = ref(null);
    const logsByLevelChart = ref(null);
    const fileSizeOverTimeChart = ref(null);

    const checkDirty = () => {
      const dirty = JSON.stringify(form.logSettings) !== JSON.stringify(defaultSettings.logSettings);
      if (dirty !== isDirty.value) {
        isDirty.value = dirty;
        emit("dirty-change", dirty);
      }
    };

    watch(() => form.logSettings, checkDirty, { deep: true });

    const fetchData = () => {
      isLoading.value = true;
      hasError.value = false;

      const formData = new FormData();
      formData.append("action", "ccspmailer_central_settings");
      formData.append("admin_settings_action", "system_get_debug_info");
      formData.append("nonce", window.ccspmailer_admin?.nonce || "dummy_nonce");

      fetch(window.ccspmailer_admin?.ajax_url || "/", { method: "POST", body: formData })
        .then((res) => res.json())
        .then((data) => {
          if (data.success && data.data && data.data.logSettings) {
            Object.assign(form.logSettings, data.data.logSettings);
            Object.assign(defaultSettings.logSettings, JSON.parse(JSON.stringify(form.logSettings)));
          } else {
            ElNotification.warning("No saved debug settings found, using defaults.");
          }
        })
        .catch((err) => {
          hasError.value = true;
          ElNotification.error("Network error fetching debug settings.");
          emit("settings-error", err);
        })
        .finally(() => {
          isLoading.value = false;
          checkDirty();
          emit("settings-loaded", { module: "DebugSettings" });
        });
    };

    const saveSettings = () => {
      isSaving.value = true;
      const formData = new FormData();
      formData.append("action", "ccspmailer_central_settings");
      formData.append("admin_settings_action", "system_save_debug_info");
      formData.append("nonce", window.ccspmailer_admin?.nonce || "dummy_nonce");
      formData.append("settings", JSON.stringify(form.logSettings));

      fetch(window.ccspmailer_admin?.ajax_url || "/", { method: "POST", body: formData })
        .then((res) => res.json())
        .then((data) => {
          if (data.success) {
            Object.assign(defaultSettings.logSettings, JSON.parse(JSON.stringify(form.logSettings)));
            checkDirty();
            ElMessage.success("Debug settings saved successfully!");
          } else {
            ElMessage.error("Failed to save debug settings.");
          }
        })
        .catch((err) => ElMessage.error("Save error: " + err.message))
        .finally(() => (isSaving.value = false));
    };

    const resetSettings = () => {
      Object.assign(form.logSettings, JSON.parse(JSON.stringify(defaultSettings.logSettings)));
      checkDirty();
      ElMessage.info("Form reset to last saved state.");
    };

    const toggleDebugging = () => {
      if (!form.logSettings.enabled) {
        disposeCharts();
      }
    };

    const hasStatsData = computed(() => {
      return form.statsData.totalEntries > 0 || !loading.statistics;
    });

    const paginatedFiles = computed(() => {
      const start = (form.filesPagination.current - 1) * form.filesPagination.pageSize;
      const end = start + form.filesPagination.pageSize;
      return form.filesList.slice(start, end);
    });

    const filesPaginationRange = computed(() => {
      const start = (form.filesPagination.current - 1) * form.filesPagination.pageSize + 1;
      const end = Math.min(form.filesPagination.current * form.filesPagination.pageSize, form.filesList.length);
      return { start: Math.min(start, form.filesList.length), end };
    });

    const filteredViewerEntries = computed(() => {
      let entries = form.viewerData.entries || [];
      if (viewerFilterLevel.value) {
        entries = entries.filter((e) => (e.level || "").toLowerCase() === viewerFilterLevel.value.toLowerCase());
      }
      if (viewerSearchQuery.value) {
        const q = viewerSearchQuery.value.toLowerCase();
        entries = entries.filter(
          (e) => (e.message || "").toLowerCase().includes(q) || (e.source || "").toLowerCase().includes(q)
        );
      }
      return entries;
    });

    const paginatedViewerEntries = computed(() => {
      const start = (form.viewerPagination.current - 1) * form.viewerPagination.pageSize;
      const end = start + form.viewerPagination.pageSize;
      return filteredViewerEntries.value.slice(start, end);
    });

    const viewerPaginationRange = computed(() => {
      const total = filteredViewerEntries.value.length;
      const start = (form.viewerPagination.current - 1) * form.viewerPagination.pageSize + 1;
      const end = Math.min(form.viewerPagination.current * form.viewerPagination.pageSize, total);
      return { start: Math.min(start, total), end };
    });

    watch(
      () => loading.statistics,
      (newVal, oldVal) => {
        if (oldVal === true && newVal === false && dataLoaded.statistics) {
          scheduleChartInit();
        }
      }
    );

    onMounted(() => {
      window.addEventListener("resize", handleResize);
      fetchData();
    });

    onBeforeUnmount(() => {
      window.removeEventListener("resize", handleResize);
      disposeCharts();
      if (chartInitTimer.value) {
        clearTimeout(chartInitTimer.value);
        chartInitTimer.value = null;
      }
    });

    const handleTabClick = (tab) => {
      const tabName = tab.props?.name || tab;
      if (!dataLoaded[tabName] && form.logSettings.enabled) {
        loadTabData(tabName);
      } else if (tabName === "statistics" && dataLoaded.statistics && Object.keys(chartInstances).length === 0) {
        scheduleChartInit();
      }
    };

    const loadTabData = (tabName) => {
      loading[tabName] = true;
      const fd = new FormData();
      fd.append("action", "ccspmailer_admin_action");
      fd.append("admin_action", "get_debug_log_" + tabName);
      fd.append("nonce", window.ccspmailer_admin?.nonce || "dummy_nonce");

      fetch(window.ccspmailer_admin?.ajax_url || "/", { method: "POST", body: fd })
        .then((r) => r.json())
        .then((res) => {
          if (res.success && res.data) {
            if (tabName === "files") {
              form.filesStats = { ...form.filesStats, ...res.data.stats };
              form.filesList = res.data.files || [];
            } else if (tabName === "statistics") {
              form.statsData = { ...form.statsData, ...res.data };
              if (!form.statsData.logsOverTime) form.statsData.logsOverTime = { dates: [], counts: [] };
              if (!form.statsData.logsByLevel) form.statsData.logsByLevel = { labels: [], values: [], colors: [] };
              if (!form.statsData.fileSizeOverTime) form.statsData.fileSizeOverTime = { dates: [], sizes: [] };
              if (!form.statsData.topSources) form.statsData.topSources = [];
              if (!form.statsData.logsByChannel) form.statsData.logsByChannel = [];
            } else if (tabName === "viewer") {
              form.viewerData = { ...form.viewerData, ...res.data };
              form.viewerPagination.total = (res.data.entries || []).length;
            }
            dataLoaded[tabName] = true;
          }
        })
        .catch((err) => console.error(`Error loading ${tabName}:`, err))
        .finally(() => {
          loading[tabName] = false;
        });
    };

    const viewFile = (file) => {
      form.viewerData.currentFile = file.name;
      form.viewerData.currentFileSize = file.size;
      activeTab.value = "viewer";
      dataLoaded.viewer = false;
      nextTick(() => loadViewerForFile(file.name));
    };

    const downloadFile = (file) => {
      const fd = new FormData();
      fd.append("action", "ccspmailer_admin_action");
      fd.append("admin_action", "download_log_file");
      fd.append("nonce", window.ccspmailer_admin?.nonce || "dummy_nonce");
      fd.append("file_name", file.name);
      fetch(window.ccspmailer_admin?.ajax_url || "/", { method: "POST", body: fd })
        .then((r) => r.blob())
        .then((blob) => {
          const url = window.URL.createObjectURL(blob);
          const a = document.createElement("a");
          a.href = url;
          a.download = file.name;
          a.click();
          window.URL.revokeObjectURL(url);
        })
        .catch(() => ElMessage.error("Download failed"));
    };

    const deleteFile = (file) => {
      ElMessageBox.confirm("Delete " + file.name + "? This cannot be undone.", "Confirm", { type: "warning" })
        .then(() => performDeleteFile(file))
        .catch(() => {});
    };

    const performDeleteFile = (file) => {
      const fd = new FormData();
      fd.append("action", "ccspmailer_admin_action");
      fd.append("admin_action", "delete_log_file");
      fd.append("nonce", window.ccspmailer_admin?.nonce || "dummy_nonce");
      fd.append("file_name", file.name);
      fetch(window.ccspmailer_admin?.ajax_url || "/", { method: "POST", body: fd })
        .then((r) => r.json())
        .then((res) => {
          if (res.success) {
            form.filesList = form.filesList.filter((f) => f.name !== file.name);
            ElMessage.success("File deleted");
          } else {
            ElMessage.error("Failed to delete file");
          }
        });
    };

    const loadViewerForFile = (fileName) => {
      loading.viewer = true;
      selectedEntry.value = null;
      showDetailPanel.value = false;
      const fd = new FormData();
      fd.append("action", "ccspmailer_admin_action");
      fd.append("admin_action", "get_log_file_entries");
      fd.append("nonce", window.ccspmailer_admin?.nonce || "dummy_nonce");
      fd.append("file_name", fileName);
      fetch(window.ccspmailer_admin?.ajax_url || "/", { method: "POST", body: fd })
        .then((r) => r.json())
        .then((res) => {
          if (res.success && res.data) {
            form.viewerData = { ...form.viewerData, ...res.data };
            form.viewerPagination.total = (res.data.entries || []).length;
            form.viewerPagination.current = 1;
            dataLoaded.viewer = true;
          }
        })
        .finally(() => {
          loading.viewer = false;
        });
    };

    const selectEntry = (entry) => {
      selectedEntry.value = entry;
      showDetailPanel.value = true;
    };

    const closeDetailPanel = () => {
      showDetailPanel.value = false;
      selectedEntry.value = null;
    };

    const downloadCurrentLog = () => {
      if (!form.viewerData.currentFile) return;
      downloadFile({ name: form.viewerData.currentFile, size: form.viewerData.currentFileSize });
    };

    const clearCurrentLog = () => {
      if (!form.viewerData.currentFile) return;
      const fd = new FormData();
      fd.append("action", "ccspmailer_admin_action");
      fd.append("admin_action", "clear_current_log");
      fd.append("nonce", window.ccspmailer_admin?.nonce || "dummy_nonce");
      fd.append("file_name", form.viewerData.currentFile);
      fetch(window.ccspmailer_admin?.ajax_url || "/", { method: "POST", body: fd })
        .then((r) => r.json())
        .then((res) => {
          if (res.success) {
            form.viewerData.entries = [];
            form.viewerPagination.total = 0;
            selectedEntry.value = null;
            showDetailPanel.value = false;
            ElMessage.success("Current log cleared");
          }
        });
    };

    const refreshViewer = () => {
      if (form.viewerData.currentFile) loadViewerForFile(form.viewerData.currentFile);
    };

    const onViewerFilterChange = () => {
      form.viewerPagination.current = 1;
    };

    const handleFilesPageChange = (page) => {
      form.filesPagination.current = page;
    };

    const handleViewerPageChange = (page) => {
      form.viewerPagination.current = page;
    };

    const clearAllLogs = () => {
      const fd = new FormData();
      fd.append("action", "ccspmailer_admin_action");
      fd.append("admin_action", "clear_all_logs");
      fd.append("nonce", window.ccspmailer_admin?.nonce || "dummy_nonce");
      fetch(window.ccspmailer_admin?.ajax_url || "/", { method: "POST", body: fd })
        .then((r) => r.json())
        .then((res) => {
          if (res.success) {
            form.filesList = [];
            form.filesStats = { totalFiles: 0, totalSize: "0 MB", oldestFile: "—", oldestDaysAgo: 0, newestFile: "—", newestDaysAgo: 0 };
            form.statsData.totalEntries = 0;
            form.statsData.totalFiles = 0;
            form.statsData.totalSize = "0 MB";
            form.statsData.topSources = [];
            form.statsData.logsByChannel = [];
            form.statsData.logsOverTime = { dates: [], counts: [] };
            form.statsData.logsByLevel = { labels: [], values: [], colors: [] };
            form.statsData.fileSizeOverTime = { dates: [], sizes: [] };
            disposeCharts();
            ElMessage.success("All logs cleared");
          }
        });
    };

    const refreshStats = () => {
      dataLoaded.statistics = false;
      disposeCharts();
      loadTabData("statistics");
    };

    const exportStats = () => {
      const data = JSON.stringify(form.statsData, null, 2);
      const blob = new Blob([data], { type: "application/json" });
      const url = window.URL.createObjectURL(blob);
      const a = document.createElement("a");
      a.href = url;
      a.download = "debug-log-statistics-" + new Date().toISOString().split("T")[0] + ".json";
      a.click();
      window.URL.revokeObjectURL(url);
    };

    const scheduleChartInit = () => {
      if (chartInitTimer.value) {
        clearTimeout(chartInitTimer.value);
        chartInitTimer.value = null;
      }
      chartInitRetries.value = 0;
      chartInitTimer.value = setTimeout(() => {
        attemptChartInit();
      }, 300);
    };

    const attemptChartInit = () => {
      if (typeof echarts === "undefined") return;

      const refsAvailable = logsOverTimeChart.value && logsByLevelChart.value && fileSizeOverTimeChart.value;

      if (refsAvailable) {
        chartInitRetries.value = 0;
        initAllCharts();
      } else {
        chartInitRetries.value++;
        if (chartInitRetries.value <= maxChartRetries) {
          chartInitTimer.value = setTimeout(() => {
            attemptChartInit();
          }, 200);
        }
      }
    };

    const initAllCharts = () => {
      try { initLogsOverTimeChart(); } catch (e) {}
      try { initLogsByLevelChart(); } catch (e) {}
      try { initFileSizeOverTimeChart(); } catch (e) {}
    };

    const initLogsOverTimeChart = () => {
      const el = logsOverTimeChart.value;
      if (!el) return;
      if (chartInstances.logsOverTime) {
        try { chartInstances.logsOverTime.dispose(); } catch (e) {}
        chartInstances.logsOverTime = null;
      }
      const chart = echarts.init(el);
      const sd = form.statsData;
      const dates = (sd.logsOverTime && sd.logsOverTime.dates) || [];
      const counts = (sd.logsOverTime && sd.logsOverTime.counts) || [];
      chart.setOption({
        tooltip: { trigger: "axis", backgroundColor: "#1e293b", borderColor: "#334155", textStyle: { color: "#e2e8f0", fontSize: 12 } },
        grid: { left: 55, right: 20, top: 24, bottom: 36 },
        xAxis: { type: "category", data: dates, axisLine: { lineStyle: { color: "#e2e8f0" } }, axisLabel: { color: "#64748b", fontSize: 11, rotate: dates.length > 10 ? 45 : 0 }, axisTick: { show: false } },
        yAxis: { type: "value", axisLine: { show: false }, axisLabel: { color: "#64748b", fontSize: 11 }, splitLine: { lineStyle: { color: "#f1f5f9", type: "dashed" } } },
        series: [{ type: "line", data: counts, smooth: true, symbol: "circle", symbolSize: 6, lineStyle: { color: "#6366f1", width: 2.5 }, itemStyle: { color: "#6366f1", borderColor: "#fff", borderWidth: 2 }, areaStyle: { color: { type: "linear", x: 0, y: 0, x2: 0, y2: 1, colorStops: [{ offset: 0, color: "rgba(99,102,241,0.3)" }, { offset: 1, color: "rgba(99,102,241,0.02)" }] } } }]
      });
      chartInstances.logsOverTime = chart;
    };

    const initLogsByLevelChart = () => {
      const el = logsByLevelChart.value;
      if (!el) return;
      if (chartInstances.logsByLevel) {
        try { chartInstances.logsByLevel.dispose(); } catch (e) {}
        chartInstances.logsByLevel = null;
      }
      const chart = echarts.init(el);
      const sd = form.statsData;
      const labels = (sd.logsByLevel && sd.logsByLevel.labels) || [];
      const values = (sd.logsByLevel && sd.logsByLevel.values) || [];
      const serverColors = (sd.logsByLevel && sd.logsByLevel.colors) || [];
      const levelColorMap = { emergency: "#7f1d1d", alert: "#991b1b", critical: "#dc2626", error: "#ef4444", warning: "#f59e0b", notice: "#3b82f6", info: "#6366f1", debug: "#94a3b8" };
      const pieData = labels.map((label, i) => ({ name: label, value: values[i] || 0, itemStyle: { color: serverColors[i] || levelColorMap[(label || "").toLowerCase()] || "#6366f1" } }));
      chart.setOption({
        tooltip: { trigger: "item", backgroundColor: "#1e293b", borderColor: "#334155", textStyle: { color: "#e2e8f0", fontSize: 12 }, formatter: "{b}: {c} ({d}%)" },
        legend: { orient: "vertical", right: 10, top: "center", textStyle: { color: "#64748b", fontSize: 11 }, itemWidth: 10, itemHeight: 10, itemGap: 8 },
        series: [{ type: "pie", radius: ["42%", "70%"], center: ["35%", "50%"], data: pieData, itemStyle: { borderColor: "#fff", borderWidth: 2 }, label: { show: false }, emphasis: { label: { show: true, fontSize: 13, fontWeight: "bold", color: "#1e293b" }, itemStyle: { shadowBlur: 10, shadowOffsetX: 0, shadowColor: "rgba(0,0,0,0.15)" } }, animationType: "scale", animationEasing: "elasticOut" }]
      });
      chartInstances.logsByLevel = chart;
    };

    const initFileSizeOverTimeChart = () => {
      const el = fileSizeOverTimeChart.value;
      if (!el) return;
      if (chartInstances.fileSizeOverTime) {
        try { chartInstances.fileSizeOverTime.dispose(); } catch (e) {}
        chartInstances.fileSizeOverTime = null;
      }
      const chart = echarts.init(el);
      const sd = form.statsData;
      const dates = (sd.fileSizeOverTime && sd.fileSizeOverTime.dates) || [];
      const sizes = (sd.fileSizeOverTime && sd.fileSizeOverTime.sizes) || [];
      chart.setOption({
        tooltip: { trigger: "axis", backgroundColor: "#1e293b", borderColor: "#334155", textStyle: { color: "#e2e8f0", fontSize: 12 } },
        grid: { left: 65, right: 20, top: 24, bottom: 36 },
        xAxis: { type: "category", data: dates, axisLine: { lineStyle: { color: "#e2e8f0" } }, axisLabel: { color: "#64748b", fontSize: 11, rotate: dates.length > 10 ? 45 : 0 }, axisTick: { show: false } },
        yAxis: { type: "value", axisLine: { show: false }, axisLabel: { color: "#64748b", fontSize: 11, formatter: "{value} MB" }, splitLine: { lineStyle: { color: "#f1f5f9", type: "dashed" } } },
        series: [{ type: "bar", data: sizes, itemStyle: { color: { type: "linear", x: 0, y: 0, x2: 0, y2: 1, colorStops: [{ offset: 0, color: "#818cf8" }, { offset: 1, color: "#6366f1" }] }, borderRadius: [4, 4, 0, 0] }, barMaxWidth: 36 }]
      });
      chartInstances.fileSizeOverTime = chart;
    };

    const disposeCharts = () => {
      Object.keys(chartInstances).forEach((key) => {
        if (chartInstances[key]) {
          try { chartInstances[key].dispose(); } catch (e) {}
          delete chartInstances[key];
        }
      });
    };

    const handleResize = () => {
      Object.values(chartInstances).forEach((chart) => {
        if (chart && !chart.isDisposed()) {
          try { chart.resize(); } catch (e) {}
        }
      });
    };

    const formatDate = (dateStr) => {
      if (!dateStr) return "—";
      try {
        const date = new Date(dateStr);
        if (isNaN(date.getTime())) return dateStr;
        return date.toLocaleDateString("en-US", { year: "numeric", month: "short", day: "numeric" });
      } catch (e) { return dateStr; }
    };

    const formatNumber = (num) => (num || 0).toLocaleString();

    const truncateMessage = (msg, maxLen) => {
      if (!msg) return "—";
      return msg.length > maxLen ? msg.substring(0, maxLen) + "..." : msg;
    };

    const getChannelIcon = (name) => {
      const icons = { database: "fas fa-database", mail: "fas fa-envelope", api: "fas fa-plug", cron: "fas fa-clock", all: "fas fa-layer-group" };
      return icons[(name || "").toLowerCase()] || "fas fa-stream";
    };

    return {
      pageTitle,
      form,
      isDirty,
      isLoading,
      hasError,
      isSaving,
      fetchData,
      saveSettings,
      resetSettings,
      activeTab,
      selectedEntry,
      showDetailPanel,
      viewerFilterLevel,
      viewerSearchQuery,
      loading,
      dataLoaded,
      hasStatsData,
      paginatedFiles,
      filesPaginationRange,
      filteredViewerEntries,
      paginatedViewerEntries,
      viewerPaginationRange,
      logsOverTimeChart,
      logsByLevelChart,
      fileSizeOverTimeChart,
      toggleDebugging,
      handleTabClick,
      viewFile,
      downloadFile,
      deleteFile,
      loadViewerForFile,
      selectEntry,
      closeDetailPanel,
      downloadCurrentLog,
      clearCurrentLog,
      refreshViewer,
      onViewerFilterChange,
      handleFilesPageChange,
      handleViewerPageChange,
      clearAllLogs,
      refreshStats,
      exportStats,
      formatDate,
      formatNumber,
      truncateMessage,
      getChannelIcon,
    };
  },

  template: `
    <div class="cpdbg_container">
      <!-- Page Header -->
      <div class="cpdbg_page-header">
        <div class="cpdbg_header-left">
          <h2 class="cpdbg_page-title">{{ pageTitle }}</h2>
        </div>
        <div class="cpdbg_header-right">
          <el-button @click="resetSettings" :disabled="!isDirty" size="medium">
            <i class="fas fa-undo"></i> Reset
          </el-button>
          <el-button type="success" @click="saveSettings" :loading="isSaving" :disabled="!isDirty" size="medium">
            <i class="fas fa-save"></i> Save Changes
          </el-button>
        </div>
      </div>

      <div class="cpdbg_form-content" v-if="!isLoading && !hasError">
        <!-- Master Toggle Header -->
        <div class="cpdbg_master_toggle">
            <div class="cpdbg_toggle_left">
                <div class="cpdbg_toggle_icon">
                    <i class="fas fa-bug"></i>
                </div>
                <div class="cpdbg_toggle_text">
                    <h3 class="cpdbg_toggle_title">Debug Logs <el-tag type="danger" size="small">Keep it off until needed</el-tag></h3>
                    <p class="cpdbg_toggle_desc">View and manage cloudcusp mailer logs, configure logging behavior, and monitor application events.</p>
                </div>
            </div>
            <el-switch
                v-model="form.logSettings.enabled"
                @change="toggleDebugging"
                active-color="#4f46e5"
            ></el-switch>
        </div>

        <!-- Tabbed Content (shown when enabled) -->
        <transition name="cpdbg-slide-fade">
            <div v-if="form.logSettings.enabled" class="cpdbg_tabbed_content">
                <el-tabs v-model="activeTab" @tab-click="handleTabClick" class="cpdbg_tabs">
                    
                    <!-- Tab 1: Log Settings -->
                    <el-tab-pane name="settings">
                        <template #label>
                            <span class="cpdbg_tab_label">
                                <i class="fas fa-cog"></i>
                                <span>Log Settings</span>
                            </span>
                        </template>
                        
                        <div class="cpdbg_settings_grid">
                            <!-- General Settings Card -->
                            <div class="cpdbg_settings_card">
                                <div class="cpdbg_card_header">
                                    <div class="cpdbg_card_header_icon cpdbg_card_icon_indigo">
                                        <i class="fas fa-sliders-h"></i>
                                    </div>
                                    <div class="cpdbg_card_header_text">
                                        <span class="cpdbg_card_header_title">General Settings</span>
                                        <span class="cpdbg_card_header_sub">Core logging configuration</span>
                                    </div>
                                </div>
                                <div class="cpdbg_card_body">
                                    <div class="cpdbg_setting_row">
                                        <div class="cpdbg_setting_info">
                                            <div class="cpdbg_setting_label_row">
                                                <span class="cpdbg_setting_label">Enable Debug Logging</span>
                                                <el-tooltip content="Master switch for the debug logging system. When enabled, all configured log channels will begin recording events based on the minimum log level setting." placement="top" :show-after="400">
                                                    <i class="fas fa-question-circle cpdbg_tooltip_icon"></i>
                                                </el-tooltip>
                                            </div>
                                            <span class="cpdbg_setting_desc">Master switch to activate or deactivate debug logging</span>
                                        </div>
                                        <el-switch v-model="form.logSettings.enabled" active-color="#4f46e5"></el-switch>
                                    </div>
                                    <div class="cpdbg_setting_row">
                                        <div class="cpdbg_setting_info">
                                            <div class="cpdbg_setting_label_row">
                                                <span class="cpdbg_setting_label">Minimum Log Level</span>
                                                <el-tooltip content="Controls the minimum severity level that will be recorded. Only log entries at or above this level will be written. Lower levels produce more verbose logs but consume more disk space." placement="top" :show-after="400">
                                                    <i class="fas fa-question-circle cpdbg_tooltip_icon"></i>
                                                </el-tooltip>
                                            </div>
                                            <span class="cpdbg_setting_desc">Set the minimum severity level to log</span>
                                        </div>
                                        <el-select v-model="form.logSettings.min_log_level" size="small" class="cpdbg_select">
                                            <el-option label="Emergency" value="emergency">
                                                <span class="cpdbg_option_level"><span class="cpdbg_level_dot cpdbg_dot_emergency"></span> Emergency</span>
                                            </el-option>
                                            <el-option label="Alert" value="alert">
                                                <span class="cpdbg_option_level"><span class="cpdbg_level_dot cpdbg_dot_alert"></span> Alert</span>
                                            </el-option>
                                            <el-option label="Critical" value="critical">
                                                <span class="cpdbg_option_level"><span class="cpdbg_level_dot cpdbg_dot_critical"></span> Critical</span>
                                            </el-option>
                                            <el-option label="Error" value="error">
                                                <span class="cpdbg_option_level"><span class="cpdbg_level_dot cpdbg_dot_error"></span> Error</span>
                                            </el-option>
                                            <el-option label="Warning" value="warning">
                                                <span class="cpdbg_option_level"><span class="cpdbg_level_dot cpdbg_dot_warning"></span> Warning</span>
                                            </el-option>
                                            <el-option label="Notice" value="notice">
                                                <span class="cpdbg_option_level"><span class="cpdbg_level_dot cpdbg_dot_notice"></span> Notice</span>
                                            </el-option>
                                            <el-option label="Info" value="info">
                                                <span class="cpdbg_option_level"><span class="cpdbg_level_dot cpdbg_dot_info"></span> Info</span>
                                            </el-option>
                                            <el-option label="Debug" value="debug">
                                                <span class="cpdbg_option_level"><span class="cpdbg_level_dot cpdbg_dot_debug"></span> Debug</span>
                                            </el-option>
                                        </el-select>
                                    </div>
                                    <div class="cpdbg_setting_row">
                                        <div class="cpdbg_setting_info">
                                            <div class="cpdbg_setting_label_row">
                                                <span class="cpdbg_setting_label">Log Channel</span>
                                                <el-tooltip content="Select which system channels to capture logs from. 'All' captures every channel, while selecting a specific channel only records logs from that component." placement="top" :show-after="400">
                                                    <i class="fas fa-question-circle cpdbg_tooltip_icon"></i>
                                                </el-tooltip>
                                            </div>
                                            <span class="cpdbg_setting_desc">Select which channels to capture logs from</span>
                                        </div>
                                        <el-select v-model="form.logSettings.log_channel" size="small" class="cpdbg_select">
                                            <el-option label="All Channels" value="all">
                                                <span class="cpdbg_option_level"><i class="fas fa-layer-group" style="margin-right:6px;color:#6366f1;"></i> All Channels</span>
                                            </el-option>
                                            <el-option label="Database" value="database">
                                                <span class="cpdbg_option_level"><i class="fas fa-database" style="margin-right:6px;color:#3b82f6;"></i> Database</span>
                                            </el-option>
                                            <el-option label="Mail" value="mail">
                                                <span class="cpdbg_option_level"><i class="fas fa-envelope" style="margin-right:6px;color:#10b981;"></i> Mail</span>
                                            </el-option>
                                            <el-option label="API" value="api">
                                                <span class="cpdbg_option_level"><i class="fas fa-plug" style="margin-right:6px;color:#f59e0b;"></i> API</span>
                                            </el-option>
                                            <el-option label="Cron" value="cron">
                                                <span class="cpdbg_option_level"><i class="fas fa-clock" style="margin-right:6px;color:#8b5cf6;"></i> Cron</span>
                                            </el-option>
                                        </el-select>
                                    </div>
                                </div>
                            </div>

                            <!-- Log Contents Card -->
                            <div class="cpdbg_settings_card">
                                <div class="cpdbg_card_header">
                                    <div class="cpdbg_card_header_icon cpdbg_card_icon_teal">
                                        <i class="fas fa-file-alt"></i>
                                    </div>
                                    <div class="cpdbg_card_header_text">
                                        <span class="cpdbg_card_header_title">Log Contents</span>
                                        <span class="cpdbg_card_header_sub">Control what data is included in log entries</span>
                                    </div>
                                </div>
                                <div class="cpdbg_card_body">
                                    <div class="cpdbg_setting_row">
                                        <div class="cpdbg_setting_info">
                                            <div class="cpdbg_setting_label_row">
                                                <span class="cpdbg_setting_label">Include Stack Trace</span>
                                                <el-tooltip content="When enabled, error and exception logs will include the full PHP stack trace, helping you trace the exact origin of issues through the call chain." placement="top" :show-after="400">
                                                    <i class="fas fa-question-circle cpdbg_tooltip_icon"></i>
                                                </el-tooltip>
                                            </div>
                                            <span class="cpdbg_setting_desc">Include stack traces in error logs</span>
                                        </div>
                                        <el-switch v-model="form.logSettings.stack_traces" active-color="#4f46e5"></el-switch>
                                    </div>
                                    <div class="cpdbg_setting_row">
                                        <div class="cpdbg_setting_info">
                                            <div class="cpdbg_setting_label_row">
                                                <span class="cpdbg_setting_label">Log Request Data</span>
                                                <el-tooltip content="Records incoming HTTP request parameters, headers, and body data in log entries. Essential for debugging API calls and form submissions." placement="top" :show-after="400">
                                                    <i class="fas fa-question-circle cpdbg_tooltip_icon"></i>
                                                </el-tooltip>
                                            </div>
                                            <span class="cpdbg_setting_desc">Log incoming request parameters and headers</span>
                                        </div>
                                        <el-switch v-model="form.logSettings.request_data" active-color="#4f46e5"></el-switch>
                                    </div>
                                    <div class="cpdbg_setting_row">
                                        <div class="cpdbg_setting_info">
                                            <div class="cpdbg_setting_label_row">
                                                <span class="cpdbg_setting_label">Log Response Data</span>
                                                <el-tooltip content="Records outgoing HTTP response data including status codes and response bodies. Useful for tracking API output and diagnosing response issues." placement="top" :show-after="400">
                                                    <i class="fas fa-question-circle cpdbg_tooltip_icon"></i>
                                                </el-tooltip>
                                            </div>
                                            <span class="cpdbg_setting_desc">Log outgoing response data and status</span>
                                        </div>
                                        <el-switch v-model="form.logSettings.response_data" active-color="#4f46e5"></el-switch>
                                    </div>
                                    <div class="cpdbg_setting_row">
                                        <div class="cpdbg_setting_info">
                                            <div class="cpdbg_setting_label_row">
                                                <span class="cpdbg_setting_label">Include User Context</span>
                                                <el-tooltip content="Adds current user ID, session ID, and user role information to each log entry. Critical for tracking user-specific issues and auditing." placement="top" :show-after="400">
                                                    <i class="fas fa-question-circle cpdbg_tooltip_icon"></i>
                                                </el-tooltip>
                                            </div>
                                            <span class="cpdbg_setting_desc">Include user ID and session info in entries</span>
                                        </div>
                                        <el-switch v-model="form.logSettings.user_context" active-color="#4f46e5"></el-switch>
                                    </div>
                                    <div class="cpdbg_setting_row">
                                        <div class="cpdbg_setting_info">
                                            <div class="cpdbg_setting_label_row">
                                                <span class="cpdbg_setting_label">Include Memory Usage</span>
                                                <el-tooltip content="Appends PHP memory consumption data (current and peak) to each log entry. Essential for identifying memory leaks and performance bottlenecks." placement="top" :show-after="400">
                                                    <i class="fas fa-question-circle cpdbg_tooltip_icon"></i>
                                                </el-tooltip>
                                            </div>
                                            <span class="cpdbg_setting_desc">Include PHP memory consumption data</span>
                                        </div>
                                        <el-switch v-model="form.logSettings.include_memory_usage" active-color="#4f46e5"></el-switch>
                                    </div>
                                </div>
                            </div>

                            <!-- Log Retention Card -->
                            <div class="cpdbg_settings_card">
                                <div class="cpdbg_card_header">
                                    <div class="cpdbg_card_header_icon cpdbg_card_icon_amber">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                    <div class="cpdbg_card_header_text">
                                        <span class="cpdbg_card_header_title">Log Retention</span>
                                        <span class="cpdbg_card_header_sub">Manage log file lifecycle and rotation</span>
                                    </div>
                                </div>
                                <div class="cpdbg_card_body">
                                    <div class="cpdbg_setting_row">
                                        <div class="cpdbg_setting_info">
                                            <div class="cpdbg_setting_label_row">
                                                <span class="cpdbg_setting_label">Retention Period</span>
                                                <el-tooltip content="Number of days to keep log files before automatic deletion. Older files will be permanently removed during the daily cleanup process." placement="top" :show-after="400">
                                                    <i class="fas fa-question-circle cpdbg_tooltip_icon"></i>
                                                </el-tooltip>
                                            </div>
                                            <span class="cpdbg_setting_desc">Days to keep log files before cleanup</span>
                                        </div>
                                        <div class="cpdbg_number_input">
                                            <el-input-number v-model.number="form.logSettings.retention_period" :min="1" :max="365" size="small" controls-position="right"></el-input-number>
                                            <span class="cpdbg_input_suffix">Days</span>
                                        </div>
                                    </div>
                                    <div class="cpdbg_setting_row">
                                        <div class="cpdbg_setting_info">
                                            <div class="cpdbg_setting_label_row">
                                                <span class="cpdbg_setting_label">Daily Log Rotation</span>
                                                <el-tooltip content="Creates a new log file for each day. This makes it easier to find logs for specific dates and prevents single files from growing too large." placement="top" :show-after="400">
                                                    <i class="fas fa-question-circle cpdbg_tooltip_icon"></i>
                                                </el-tooltip>
                                            </div>
                                            <span class="cpdbg_setting_desc">Create a new log file for each day</span>
                                        </div>
                                        <el-switch v-model="form.logSettings.auto_rotate" active-color="#4f46e5"></el-switch>
                                    </div>
                                    <div class="cpdbg_setting_row">
                                        <div class="cpdbg_setting_info">
                                            <div class="cpdbg_setting_label_row">
                                                <span class="cpdbg_setting_label">Max File Size</span>
                                                <el-tooltip content="Maximum size a single log file can reach before rotation is triggered. Prevents individual files from consuming excessive disk space." placement="top" :show-after="400">
                                                    <i class="fas fa-question-circle cpdbg_tooltip_icon"></i>
                                                </el-tooltip>
                                            </div>
                                            <span class="cpdbg_setting_desc">Size limit before forced rotation</span>
                                        </div>
                                        <div class="cpdbg_number_input">
                                            <el-input-number v-model.number="form.logSettings.max_file_size" :min="1" :max="100" size="small" controls-position="right"></el-input-number>
                                            <span class="cpdbg_input_suffix">MB</span>
                                        </div>
                                    </div>
                                    <div class="cpdbg_setting_row">
                                        <div class="cpdbg_setting_info">
                                            <div class="cpdbg_setting_label_row">
                                                <span class="cpdbg_setting_label">Max Files</span>
                                                <el-tooltip content="Maximum number of rotated log files to retain. When this limit is exceeded, the oldest files are deleted automatically to free disk space." placement="top" :show-after="400">
                                                    <i class="fas fa-question-circle cpdbg_tooltip_icon"></i>
                                                </el-tooltip>
                                            </div>
                                            <span class="cpdbg_setting_desc">Number of rotated files to retain</span>
                                        </div>
                                        <div class="cpdbg_number_input">
                                            <el-input-number v-model.number="form.logSettings.max_files" :min="1" :max="100" size="small" controls-position="right"></el-input-number>
                                            <span class="cpdbg_input_suffix">Files</span>
                                        </div>
                                    </div>
                                   <!-- COmpression is disabled currenlty  -->
                                    <!--<div class="cpdbg_setting_row">
                                        <div class="cpdbg_setting_info">
                                            <div class="cpdbg_setting_label_row">
                                                <span class="cpdbg_setting_label">Compress Old Logs</span>
                                                <el-tooltip content="Automatically compress rotated log files using gzip compression to save disk space. Compressed files typically reduce to 10-20% of original size." placement="top" :show-after="400">
                                                    <i class="fas fa-question-circle cpdbg_tooltip_icon"></i>
                                                </el-tooltip>
                                            </div>
                                            <span class="cpdbg_setting_desc">Gzip compress rotated log files</span>
                                        </div>
                                        <el-switch v-model="form.logSettings.compress_old_logs" active-color="#4f46e5"></el-switch>
                                    </div> -->
                                </div>
                            </div>

                            <!-- Advanced Settings Card -->
                            <div class="cpdbg_settings_card">
                                <div class="cpdbg_card_header">
                                    <div class="cpdbg_card_header_icon cpdbg_card_icon_rose">
                                        <i class="fas fa-flask"></i>
                                    </div>
                                    <div class="cpdbg_card_header_text">
                                        <span class="cpdbg_card_header_title">Advanced Settings</span>
                                        <span class="cpdbg_card_header_sub">Fine-tune logging behavior and output format</span>
                                    </div>
                                </div>
                                <div class="cpdbg_card_body">
                                    <div class="cpdbg_setting_row">
                                        <div class="cpdbg_setting_info">
                                            <div class="cpdbg_setting_label_row">
                                                <span class="cpdbg_setting_label">Log Format</span>
                                                <el-tooltip content="Choose the format for log entries. 'Plain Text' is human-readable for manual review. 'JSON' is machine-parseable for automated processing. 'Structured' balances both readability and parseability." placement="top" :show-after="400">
                                                    <i class="fas fa-question-circle cpdbg_tooltip_icon"></i>
                                                </el-tooltip>
                                            </div>
                                            <span class="cpdbg_setting_desc">Choose the output format for log entries</span>
                                        </div>
                                        <el-select v-model="form.logSettings.log_format" size="small" class="cpdbg_select">
                                            <el-option label="Plain Text" value="text"></el-option>
                                            <el-option label="JSON" value="json"></el-option>
                                            <el-option label="Structured" value="structured"></el-option>
                                        </el-select>
                                    </div>
                                    <div class="cpdbg_setting_row">
                                        <div class="cpdbg_setting_info">
                                            <div class="cpdbg_setting_label_row">
                                                <span class="cpdbg_setting_label">Date Format</span>
                                                <el-tooltip content="Select the timestamp format used in log entries. 'Y-m-d H:i:s' is the standard format. 'ISO 8601' uses the international standard. 'Unix Timestamp' uses seconds since epoch." placement="top" :show-after="400">
                                                    <i class="fas fa-question-circle cpdbg_tooltip_icon"></i>
                                                </el-tooltip>
                                            </div>
                                            <span class="cpdbg_setting_desc">Timestamp format for log entries</span>
                                        </div>
                                        <el-select v-model="form.logSettings.date_format" size="small" class="cpdbg_select">
                                            <el-option label="Y-m-d H:i:s" value="Y-m-d H:i:s"></el-option>
                                            <el-option label="ISO 8601 (c)" value="c"></el-option>
                                            <el-option label="Unix Timestamp (U)" value="U"></el-option>
                                        </el-select>
                                    </div>
                                    <div class="cpdbg_setting_row">
                                        <div class="cpdbg_setting_info">
                                            <div class="cpdbg_setting_label_row">
                                                <span class="cpdbg_setting_label">Include IP Address</span>
                                                <el-tooltip content="Records the client IP address with each log entry. Important for security auditing, geographic tracking of requests, and identifying suspicious patterns." placement="top" :show-after="400">
                                                    <i class="fas fa-question-circle cpdbg_tooltip_icon"></i>
                                                </el-tooltip>
                                            </div>
                                            <span class="cpdbg_setting_desc">Record client IP address with each entry</span>
                                        </div>
                                        <el-switch v-model="form.logSettings.include_ip_address" active-color="#4f46e5"></el-switch>
                                    </div>
                                    <div class="cpdbg_setting_row">
                                        <div class="cpdbg_setting_info">
                                            <div class="cpdbg_setting_label_row">
                                                <span class="cpdbg_setting_label">Enable Deduplication</span>
                                                <el-tooltip content="Prevents identical consecutive log entries from being recorded multiple times. Reduces log file size and noise during error cascades or retry loops." placement="top" :show-after="400">
                                                    <i class="fas fa-question-circle cpdbg_tooltip_icon"></i>
                                                </el-tooltip>
                                            </div>
                                            <span class="cpdbg_setting_desc">Suppress repeated identical log entries</span>
                                        </div>
                                        <el-switch v-model="form.logSettings.deduplication" active-color="#4f46e5"></el-switch>
                                    </div>
                                    <div class="cpdbg_setting_row">
                                        <div class="cpdbg_setting_info">
                                            <div class="cpdbg_setting_label_row">
                                                <span class="cpdbg_setting_label">Rate Limiting</span>
                                                <el-tooltip content="Limits the rate at which log entries are written to prevent log flooding during error cascades, infinite loops, or attack scenarios." placement="top" :show-after="400">
                                                    <i class="fas fa-question-circle cpdbg_tooltip_icon"></i>
                                                </el-tooltip>
                                            </div>
                                            <span class="cpdbg_setting_desc">Limit log write rate to prevent flooding</span>
                                        </div>
                                        <el-switch v-model="form.logSettings.rate_limiting" active-color="#4f46e5"></el-switch>
                                    </div>
                                    <div class="cpdbg_setting_row">
                                        <div class="cpdbg_setting_info">
                                            <div class="cpdbg_setting_label_row">
                                                <span class="cpdbg_setting_label">Sampling Rate</span>
                                                <el-tooltip content="Controls the percentage of log entries to actually record when rate limiting is enabled. 100% records all entries, 50% records every other entry." placement="top" :show-after="400">
                                                    <i class="fas fa-question-circle cpdbg_tooltip_icon"></i>
                                                </el-tooltip>
                                            </div>
                                            <span class="cpdbg_setting_desc">Percentage of entries to record</span>
                                        </div>
                                        <div class="cpdbg_number_input">
                                            <el-input-number v-model.number="form.logSettings.sampling_rate" :min="1" :max="100" size="small" controls-position="right" :disabled="!form.logSettings.rate_limiting"></el-input-number>
                                            <span class="cpdbg_input_suffix">%</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </el-tab-pane>

                    <!-- Tab 2: Log Files -->
                    <el-tab-pane name="files">
                        <template #label>
                            <span class="cpdbg_tab_label">
                                <i class="fas fa-folder-open"></i>
                                <span>Log Files</span>
                            </span>
                        </template>
                        <el-skeleton :loading="loading.files" animated :count="2">
                            <template #template>
                                <div class="cpdbg_skeleton_wrap">
                                    <div class="cpdbg_skeleton_stats_row">
                                        <el-skeleton-item variant="text" style="width:25%;height:72px;" />
                                        <el-skeleton-item variant="text" style="width:25%;height:72px;" />
                                        <el-skeleton-item variant="text" style="width:25%;height:72px;" />
                                        <el-skeleton-item variant="text" style="width:25%;height:72px;" />
                                    </div>
                                    <el-skeleton-item variant="text" style="width:100%;height:44px;margin-bottom:8px;" />
                                    <el-skeleton-item variant="text" style="width:100%;height:40px;margin-bottom:4px;" />
                                    <el-skeleton-item variant="text" style="width:100%;height:40px;" />
                                </div>
                            </template>
                            <template #default>
                                <div v-if="form.filesList.length > 0">
                                    <div class="cpdbg_files_stats">
                                        <div class="cpdbg_stat_card cpdbg_stat_card_blue">
                                            <div class="cpdbg_stat_card_icon"><i class="fas fa-copy"></i></div>
                                            <div class="cpdbg_stat_card_text">
                                                <span class="cpdbg_stat_card_value">{{ form.filesStats.totalFiles }}</span>
                                                <span class="cpdbg_stat_card_label">Total Files</span>
                                            </div>
                                        </div>
                                        <div class="cpdbg_stat_card cpdbg_stat_card_green">
                                            <div class="cpdbg_stat_card_icon"><i class="fas fa-hdd"></i></div>
                                            <div class="cpdbg_stat_card_text">
                                                <span class="cpdbg_stat_card_value">{{ form.filesStats.totalSize }}</span>
                                                <span class="cpdbg_stat_card_label">Total Size</span>
                                            </div>
                                        </div>
                                        <div class="cpdbg_stat_card cpdbg_stat_card_amber">
                                            <div class="cpdbg_stat_card_icon"><i class="fas fa-calendar-minus"></i></div>
                                            <div class="cpdbg_stat_card_text">
                                                <span class="cpdbg_stat_card_value">{{ form.filesStats.oldestFile }}</span>
                                                <span class="cpdbg_stat_card_label">Oldest <span v-if="form.filesStats.oldestDaysAgo" class="cpdbg_stat_ago">({{ form.filesStats.oldestDaysAgo }}d ago)</span></span>
                                            </div>
                                        </div>
                                        <div class="cpdbg_stat_card cpdbg_stat_card_purple">
                                            <div class="cpdbg_stat_card_icon"><i class="fas fa-calendar-plus"></i></div>
                                            <div class="cpdbg_stat_card_text">
                                                <span class="cpdbg_stat_card_value">{{ form.filesStats.newestFile }}</span>
                                                <span class="cpdbg_stat_card_label">Newest <span v-if="form.filesStats.newestDaysAgo !== undefined" class="cpdbg_stat_ago">({{ form.filesStats.newestDaysAgo === 0 ? 'today' : form.filesStats.newestDaysAgo + 'd ago' }})</span></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="cpdbg_files_table_wrap">
                                        <table class="cpdbg_files_table">
                                            <thead>
                                                <tr>
                                                    <th class="cpdbg_th_name"><i class="fas fa-file-alt" style="margin-right:6px;"></i>File Name</th>
                                                    <th class="cpdbg_th_date"><i class="fas fa-calendar" style="margin-right:6px;"></i>Date</th>
                                                    <th class="cpdbg_th_size"><i class="fas fa-weight-hanging" style="margin-right:6px;"></i>Size</th>
                                                    <th class="cpdbg_th_records"><i class="fas fa-list" style="margin-right:6px;"></i>Records</th>
                                                    <th class="cpdbg_th_actions"><i class="fas fa-cog" style="margin-right:6px;"></i>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr v-for="file in paginatedFiles" :key="file.name" class="cpdbg_file_row">
                                                    <td class="cpdbg_td_name">
                                                        <div class="cpdbg_file_name_cell">
                                                            <i class="fas fa-file-alt cpdbg_file_icon"></i>
                                                            <span class="cpdbg_file_name_text">{{ file.name }}</span>
                                                        </div>
                                                    </td>
                                                    <td class="cpdbg_td_date">{{ formatDate(file.date) }}</td>
                                                    <td class="cpdbg_td_size"><span class="cpdbg_size_badge">{{ file.size }}</span></td>
                                                    <td class="cpdbg_td_records">{{ formatNumber(file.records) }}</td>
                                                    <td class="cpdbg_td_actions">
                                                        <el-tooltip content="View log entries" placement="top" :show-after="400">
                                                            <button class="cpdbg_action_btn cpdbg_action_view" @click="viewFile(file)"><i class="fas fa-eye"></i></button>
                                                        </el-tooltip>
                                                        <el-tooltip content="Download this file" placement="top" :show-after="400">
                                                            <button class="cpdbg_action_btn cpdbg_action_download" @click="downloadFile(file)"><i class="fas fa-download"></i></button>
                                                        </el-tooltip>
                                                        <el-tooltip content="Delete this file" placement="top" :show-after="400">
                                                            <button class="cpdbg_action_btn cpdbg_action_delete" @click="deleteFile(file)"><i class="fas fa-trash-alt"></i></button>
                                                        </el-tooltip>
                                                    </td>
                                                </tr>
                                                <tr v-if="paginatedFiles.length === 0">
                                                    <td colspan="5" class="cpdbg_table_empty"><i class="fas fa-search"></i> <span>No log files found</span></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="cpdbg_pagination_wrap" v-if="form.filesList.length > form.filesPagination.pageSize">
                                        <span class="cpdbg_pagination_info">Showing {{ filesPaginationRange.start }}–{{ filesPaginationRange.end }} of {{ form.filesList.length }} files</span>
                                        <el-pagination small layout="prev, pager, next" :total="form.filesList.length" :page-size="form.filesPagination.pageSize" :current-page="form.filesPagination.current" @current-change="handleFilesPageChange"></el-pagination>
                                    </div>
                                </div>
                                <div v-else class="cpdbg_no_data">
                                    <div class="cpdbg_no_data_icon"><i class="fas fa-folder-open"></i></div>
                                    <h4 class="cpdbg_no_data_title">No Log Files</h4>
                                    <p class="cpdbg_no_data_desc">Log files will appear here once debug logging generates entries.</p>
                                </div>
                            </template>
                        </el-skeleton>
                    </el-tab-pane>

                    <!-- Tab 3: Log Statistics -->
                    <el-tab-pane name="statistics">
                        <template #label>
                            <span class="cpdbg_tab_label">
                                <i class="fas fa-chart-bar"></i>
                                <span>Statistics</span>
                            </span>
                        </template>
                        <el-skeleton :loading="loading.statistics" animated :count="2">
                            <template #template>
                                <div class="cpdbg_skeleton_wrap">
                                    <div class="cpdbg_skeleton_stats_row">
                                        <el-skeleton-item variant="text" style="width:33%;height:88px;" />
                                        <el-skeleton-item variant="text" style="width:33%;height:88px;" />
                                        <el-skeleton-item variant="text" style="width:33%;height:88px;" />
                                    </div>
                                    <div class="cpdbg_skeleton_stats_row" style="margin-top:16px;">
                                        <el-skeleton-item variant="rect" style="width:50%;height:280px;" />
                                        <el-skeleton-item variant="rect" style="width:50%;height:280px;" />
                                    </div>
                                </div>
                            </template>
                            <template #default>
                                <div v-if="hasStatsData">
                                    <!-- Summary Cards -->
                                    <div class="cpdbg_stats_summary">
                                        <div class="cpdbg_summary_card cpdbg_summary_indigo">
                                            <div class="cpdbg_summary_icon"><i class="fas fa-list-ol"></i></div>
                                            <div class="cpdbg_summary_info">
                                                <span class="cpdbg_summary_value">{{ formatNumber(form.statsData.totalEntries) }}</span>
                                                <span class="cpdbg_summary_label">Total Entries</span>
                                            </div>
                                        </div>
                                        <div class="cpdbg_summary_card cpdbg_summary_teal">
                                            <div class="cpdbg_summary_icon"><i class="fas fa-copy"></i></div>
                                            <div class="cpdbg_summary_info">
                                                <span class="cpdbg_summary_value">{{ form.statsData.totalFiles }}</span>
                                                <span class="cpdbg_summary_label">Total Files</span>
                                            </div>
                                        </div>
                                        <div class="cpdbg_summary_card cpdbg_summary_rose">
                                            <div class="cpdbg_summary_icon"><i class="fas fa-hdd"></i></div>
                                            <div class="cpdbg_summary_info">
                                                <span class="cpdbg_summary_value">{{ form.statsData.totalSize }}</span>
                                                <span class="cpdbg_summary_label">Total Size</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Charts Grid -->
                                    <div class="cpdbg_charts_grid">
                                        <div class="cpdbg_chart_card">
                                            <div class="cpdbg_chart_header">
                                                <span class="cpdbg_chart_title"><i class="fas fa-chart-line" style="margin-right:8px;"></i>Logs Over Time</span>
                                            </div>
                                            <div class="cpdbg_chart_body">
                                                <div ref="logsOverTimeChart" class="cpdbg_chart_container"></div>
                                            </div>
                                        </div>
                                        <div class="cpdbg_chart_card">
                                            <div class="cpdbg_chart_header">
                                                <span class="cpdbg_chart_title"><i class="fas fa-chart-pie" style="margin-right:8px;"></i>Logs by Level</span>
                                            </div>
                                            <div class="cpdbg_chart_body">
                                                <div ref="logsByLevelChart" class="cpdbg_chart_container"></div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Sources and Channel Row -->
                                    <div class="cpdbg_source_channel_grid">
                                        <div class="cpdbg_sources_card">
                                            <div class="cpdbg_sources_header">
                                                <span class="cpdbg_sources_title"><i class="fas fa-sitemap" style="margin-right:8px;"></i>Top Log Sources</span>
                                            </div>
                                            <div class="cpdbg_sources_list">
                                                <div v-for="(source, idx) in form.statsData.topSources" :key="source.name" class="cpdbg_source_item">
                                                    <div class="cpdbg_source_rank" :class="'cpdbg_rank_' + (idx < 3 ? idx : 'default')">{{ idx + 1 }}</div>
                                                    <div class="cpdbg_source_info">
                                                        <div class="cpdbg_source_name_row">
                                                            <span class="cpdbg_source_name">{{ source.name }}</span>
                                                            <span class="cpdbg_source_count">{{ formatNumber(source.count) }}</span>
                                                        </div>
                                                        <div class="cpdbg_source_bar_wrap">
                                                            <div class="cpdbg_source_bar" :style="{ width: source.percentage + '%' }"></div>
                                                        </div>
                                                        <span class="cpdbg_source_pct">{{ source.percentage }}%</span>
                                                    </div>
                                                </div>
                                                <div v-if="!form.statsData.topSources || form.statsData.topSources.length === 0" class="cpdbg_list_empty">
                                                    <span>No source data available</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="cpdbg_sources_card">
                                            <div class="cpdbg_sources_header">
                                                <span class="cpdbg_sources_title"><i class="fas fa-stream" style="margin-right:8px;"></i>Logs by Channel</span>
                                            </div>
                                            <div class="cpdbg_sources_list">
                                                <div v-for="(ch, idx) in form.statsData.logsByChannel" :key="ch.name" class="cpdbg_source_item">
                                                    <div class="cpdbg_channel_icon" :class="'cpdbg_ch_' + ch.name">
                                                        <i :class="getChannelIcon(ch.name)"></i>
                                                    </div>
                                                    <div class="cpdbg_source_info">
                                                        <div class="cpdbg_source_name_row">
                                                            <span class="cpdbg_source_name">{{ ch.name }}</span>
                                                            <span class="cpdbg_source_count">{{ formatNumber(ch.count) }}</span>
                                                        </div>
                                                        <div class="cpdbg_source_bar_wrap">
                                                            <div class="cpdbg_source_bar cpdbg_channel_bar" :class="'cpdbg_ch_bar_' + ch.name" :style="{ width: ch.percentage + '%' }"></div>
                                                        </div>
                                                        <span class="cpdbg_source_pct">{{ ch.percentage }}%</span>
                                                    </div>
                                                </div>
                                                <div v-if="!form.statsData.logsByChannel || form.statsData.logsByChannel.length === 0" class="cpdbg_list_empty">
                                                    <span>No channel data available</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- File Size Over Time -->
                                    <div class="cpdbg_chart_card cpdbg_chart_full">
                                        <div class="cpdbg_chart_header">
                                            <span class="cpdbg_chart_title"><i class="fas fa-chart-area" style="margin-right:8px;"></i>File Size Over Time</span>
                                        </div>
                                        <div class="cpdbg_chart_body">
                                            <div ref="fileSizeOverTimeChart" class="cpdbg_chart_container cpdbg_chart_container_wide"></div>
                                        </div>
                                    </div>

                                    <!-- Quick Actions -->
                                    <div class="cpdbg_quick_actions">
                                        <div class="cpdbg_quick_actions_header">
                                            <i class="fas fa-bolt"></i>
                                            <span>Quick Actions</span>
                                        </div>
                                        <div class="cpdbg_quick_actions_btns">
                                            <el-popconfirm title="Clear all logs? This cannot be undone." @confirm="clearAllLogs">
                                                <template #reference>
                                                    <el-button size="small" type="danger" plain><i class="fas fa-trash"></i> Clear All Logs</el-button>
                                                </template>
                                            </el-popconfirm>
                                            <el-button size="small" type="success" plain @click="refreshStats"><i class="fas fa-sync-alt"></i> Refresh</el-button>
                                            <el-button size="small" type="primary" plain @click="exportStats"><i class="fas fa-file-export"></i> Export</el-button>
                                        </div>
                                    </div>
                                </div>
                                <div v-else class="cpdbg_no_data">
                                    <div class="cpdbg_no_data_icon"><i class="fas fa-chart-bar"></i></div>
                                    <h4 class="cpdbg_no_data_title">No Statistics Available</h4>
                                    <p class="cpdbg_no_data_desc">Statistics will populate as debug logs accumulate over time.</p>
                                </div>
                            </template>
                        </el-skeleton>
                    </el-tab-pane>

                    <!-- Tab 4: Log Viewer -->
                    <el-tab-pane name="viewer">
                        <template #label>
                            <span class="cpdbg_tab_label">
                                <i class="fas fa-terminal"></i>
                                <span>Log Viewer</span>
                            </span>
                        </template>
                        <el-skeleton :loading="loading.viewer" animated :count="2">
                            <template #template>
                                <div class="cpdbg_skeleton_wrap">
                                    <div class="cpdbg_skeleton_stats_row">
                                        <el-skeleton-item variant="text" style="width:20%;height:32px;" />
                                        <el-skeleton-item variant="text" style="width:20%;height:32px;" />
                                        <el-skeleton-item variant="text" style="width:20%;height:32px;" />
                                        <el-skeleton-item variant="text" style="width:40%;height:32px;" />
                                    </div>
                                    <el-skeleton-item variant="text" style="width:100%;height:300px;margin-top:16px;" />
                                </div>
                            </template>
                            <template #default>
                                <div v-if="form.viewerData.entries && form.viewerData.entries.length > 0">
                                    <div class="cpdbg_viewer_info_bar">
                                        <div class="cpdbg_viewer_badge">
                                            <span class="cpdbg_viewer_badge_label">Debug Logging</span>
                                            <span class="cpdbg_viewer_badge_value cpdbg_badge_on"><span class="cpdbg_status_dot cpdbg_dot_on"></span> ON</span>
                                        </div>
                                        <div class="cpdbg_viewer_badge">
                                            <span class="cpdbg_viewer_badge_label">Minimum Log Level</span>
                                            <span class="cpdbg_viewer_badge_value cpdbg_badge_level">
                                                <span class="cpdbg_level_badge" :class="'cpdbg_level_badge_' + form.logSettings.min_log_level">{{ form.logSettings.min_log_level }}</span>
                                            </span>
                                        </div>
                                        <div class="cpdbg_viewer_badge">
                                            <span class="cpdbg_viewer_badge_label">Log Retention</span>
                                            <span class="cpdbg_viewer_badge_value">{{ form.logSettings.retention_period }} Days</span>
                                        </div>
                                        <div class="cpdbg_viewer_badge cpdbg_viewer_badge_file">
                                            <span class="cpdbg_viewer_badge_label">Current Log File</span>
                                            <span class="cpdbg_viewer_badge_value cpdbg_badge_filename">
                                                <i class="fas fa-file-alt" style="margin-right:4px;"></i>
                                                {{ form.viewerData.currentFile || '—' }}
                                                <span v-if="form.viewerData.currentFileSize" class="cpdbg_badge_filesize">({{ form.viewerData.currentFileSize }})</span>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="cpdbg_viewer_actions">
                                        <el-button size="small" type="primary" plain @click="downloadCurrentLog"><i class="fas fa-download"></i> Download Current Log</el-button>
                                        <el-popconfirm title="Clear current log file? This cannot be undone." @confirm="clearCurrentLog">
                                            <template #reference>
                                                <el-button size="small" type="danger" plain><i class="fas fa-eraser"></i> Clear Current Log</el-button>
                                            </template>
                                        </el-popconfirm>
                                    </div>
                                    <div class="cpdbg_viewer_filters">
                                        <el-select v-model="viewerFilterLevel" size="small" placeholder="Filter by level" clearable class="cpdbg_filter_select" @change="onViewerFilterChange">
                                            <el-option label="Emergency" value="emergency" />
                                            <el-option label="Alert" value="alert" />
                                            <el-option label="Critical" value="critical" />
                                            <el-option label="Error" value="error" />
                                            <el-option label="Warning" value="warning" />
                                            <el-option label="Notice" value="notice" />
                                            <el-option label="Info" value="info" />
                                            <el-option label="Debug" value="debug" />
                                        </el-select>
                                        <el-input v-model="viewerSearchQuery" size="small" placeholder="Search messages..."  clearable class="cpdbg_filter_search" @input="onViewerFilterChange"></el-input>
                                        <el-button size="small" @click="refreshViewer" :loading="loading.viewer">
                                            <i class="fas fa-sync-alt" v-if="!loading.viewer"></i>
                                        </el-button>
                                    </div>
                                    <div class="cpdbg_viewer_content" :class="{ 'cpdbg_viewer_with_detail': showDetailPanel }">
                                        <div class="cpdbg_viewer_table_wrap">
                                            <table class="cpdbg_viewer_table">
                                                <thead>
                                                    <tr>
                                                        <th class="cpdbg_vth_time">Time</th>
                                                        <th class="cpdbg_vth_level">Level</th>
                                                        <th class="cpdbg_vth_message">Message</th>
                                                        <th class="cpdbg_vth_source">Source</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr v-for="(entry, idx) in paginatedViewerEntries" :key="idx"
                                                        class="cpdbg_viewer_row"
                                                        :class="{ 'cpdbg_viewer_row_selected': selectedEntry === entry }"
                                                        @click="selectEntry(entry)">
                                                        <td class="cpdbg_vtd_time">{{ entry.timestamp ? entry.timestamp.split(' ')[1] || entry.timestamp : '—' }}</td>
                                                        <td class="cpdbg_vtd_level">
                                                            <span class="cpdbg_level_badge" :class="'cpdbg_level_badge_' + (entry.level ? entry.level.toLowerCase() : 'info')">{{ entry.level || 'INFO' }}</span>
                                                        </td>
                                                        <td class="cpdbg_vtd_message"><span class="cpdbg_msg_text">{{ truncateMessage(entry.message, 80) }}</span></td>
                                                        <td class="cpdbg_vtd_source">{{ entry.source || '—' }}</td>
                                                    </tr>
                                                    <tr v-if="paginatedViewerEntries.length === 0">
                                                        <td colspan="4" class="cpdbg_table_empty"><i class="fas fa-search"></i> <span>No matching log entries</span></td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                        <transition name="cpdbg-detail-slide">
                                            <div v-if="showDetailPanel && selectedEntry" class="cpdbg_detail_panel">
                                                <div class="cpdbg_detail_header">
                                                    <span class="cpdbg_detail_title">Log Details</span>
                                                    <button class="cpdbg_detail_close" @click="closeDetailPanel"><i class="fas fa-times"></i></button>
                                                </div>
                                                <div class="cpdbg_detail_body">
                                                    <div class="cpdbg_detail_field">
                                                        <span class="cpdbg_detail_label">Timestamp</span>
                                                        <span class="cpdbg_detail_value">{{ selectedEntry.timestamp || '—' }}</span>
                                                    </div>
                                                    <div class="cpdbg_detail_field">
                                                        <span class="cpdbg_detail_label">Level</span>
                                                        <span class="cpdbg_detail_value">
                                                            <span class="cpdbg_level_badge" :class="'cpdbg_level_badge_' + (selectedEntry.level ? selectedEntry.level.toLowerCase() : 'info')">{{ selectedEntry.level || 'INFO' }}</span>
                                                        </span>
                                                    </div>
                                                    <div class="cpdbg_detail_field">
                                                        <span class="cpdbg_detail_label">Source</span>
                                                        <span class="cpdbg_detail_value">{{ selectedEntry.source || '—' }}</span>
                                                    </div>
                                                    <div class="cpdbg_detail_field cpdbg_detail_message">
                                                        <span class="cpdbg_detail_label">Message</span>
                                                        <span class="cpdbg_detail_value cpdbg_detail_msg_text">{{ selectedEntry.message || '—' }}</span>
                                                    </div>
                                                    <div v-if="selectedEntry.stack_trace" class="cpdbg_detail_field cpdbg_detail_stack">
                                                        <span class="cpdbg_detail_label">Stack Trace</span>
                                                        <pre class="cpdbg_detail_pre">{{ selectedEntry.stack_trace }}</pre>
                                                    </div>
                                                    <div v-if="selectedEntry.context" class="cpdbg_detail_field">
                                                        <span class="cpdbg_detail_label">Context</span>
                                                        <pre class="cpdbg_detail_pre">{{ typeof selectedEntry.context === 'string' ? selectedEntry.context : JSON.stringify(selectedEntry.context, null, 2) }}</pre>
                                                    </div>
                                                    <div v-if="selectedEntry.ip_address" class="cpdbg_detail_field">
                                                        <span class="cpdbg_detail_label">IP Address</span>
                                                        <span class="cpdbg_detail_value">{{ selectedEntry.ip_address }}</span>
                                                    </div>
                                                    <div v-if="selectedEntry.user_id" class="cpdbg_detail_field">
                                                        <span class="cpdbg_detail_label">User ID</span>
                                                        <span class="cpdbg_detail_value">{{ selectedEntry.user_id }}</span>
                                                    </div>
                                                    <div v-if="selectedEntry.caller" class="cpdbg_detail_field">
                                                        <span class="cpdbg_detail_label">Caller</span>
                                                        <span class="cpdbg_detail_value">
                                                            {{ selectedEntry.caller.file }}:{{ selectedEntry.caller.line }}
                                                            <span v-if="selectedEntry.caller.function"> — {{ selectedEntry.caller.function }}</span>
                                                        </span>
                                                    </div>
                                                    <div v-if="selectedEntry.memory" class="cpdbg_detail_field">
                                                        <span class="cpdbg_detail_label">Memory</span>
                                                        <span class="cpdbg_detail_value">
                                                            {{ selectedEntry.memory.current }} / Peak: {{ selectedEntry.memory.peak }}
                                                        </span>
                                                    </div>
                                                    <div v-if="selectedEntry.memory && selectedEntry.memory.limit" class="cpdbg_detail_field">
                                                        <span class="cpdbg_detail_label">Memory Limit</span>
                                                        <span class="cpdbg_detail_value">{{ selectedEntry.memory.limit }}</span>
                                                    </div>
                                                    <div v-if="selectedEntry.request && selectedEntry.request.method" class="cpdbg_detail_field">
                                                        <span class="cpdbg_detail_label">Request Method</span>
                                                        <span class="cpdbg_detail_value">{{ selectedEntry.request.method }}</span>
                                                    </div>
                                                    <div v-if="selectedEntry.request && selectedEntry.request.uri" class="cpdbg_detail_field">
                                                        <span class="cpdbg_detail_label">Request URI</span>
                                                        <span class="cpdbg_detail_value">{{ selectedEntry.request.uri }}</span>
                                                    </div>
                                                    <div v-if="selectedEntry.request && selectedEntry.request.ip" class="cpdbg_detail_field">
                                                        <span class="cpdbg_detail_label">Request IP</span>
                                                        <span class="cpdbg_detail_value">{{ selectedEntry.request.ip }}</span>
                                                    </div>
                                                    <div v-if="selectedEntry.request && selectedEntry.request.user_id" class="cpdbg_detail_field">
                                                        <span class="cpdbg_detail_label">Request User ID</span>
                                                        <span class="cpdbg_detail_value">{{ selectedEntry.request.user_id }}</span>
                                                    </div>
                                                    <div v-if="selectedEntry.request && selectedEntry.request.user_email" class="cpdbg_detail_field">
                                                        <span class="cpdbg_detail_label">User Email</span>
                                                        <span class="cpdbg_detail_value">{{ selectedEntry.request.user_email }}</span>
                                                    </div>
                                                    <div v-if="selectedEntry.request && selectedEntry.request.user_roles && selectedEntry.request.user_roles.length" class="cpdbg_detail_field">
                                                        <span class="cpdbg_detail_label">User Roles</span>
                                                        <span class="cpdbg_detail_value">{{ selectedEntry.request.user_roles.join(', ') }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </transition>
                                    </div>
                                    <div class="cpdbg_pagination_wrap" v-if="filteredViewerEntries.length > form.viewerPagination.pageSize">
                                        <span class="cpdbg_pagination_info">Showing {{ viewerPaginationRange.start }}–{{ viewerPaginationRange.end }} of {{ filteredViewerEntries.length }} records</span>
                                        <el-pagination small layout="prev, pager, next" :total="filteredViewerEntries.length" :page-size="form.viewerPagination.pageSize" :current-page="form.viewerPagination.current" @current-change="handleViewerPageChange"></el-pagination>
                                    </div>
                                </div>
                                <div v-else class="cpdbg_no_data">
                                    <div class="cpdbg_no_data_icon"><i class="fas fa-terminal"></i></div>
                                    <h4 class="cpdbg_no_data_title">No Log Entries</h4>
                                    <p class="cpdbg_no_data_desc">Log entries will appear here once debug logging captures events.</p>
                                </div>
                            </template>
                        </el-skeleton>
                    </el-tab-pane>
                </el-tabs>
            </div>
        </transition>

        <!-- Disabled State -->
        <transition name="cpdbg-slide-fade">
            <div v-if="!form.logSettings.enabled" class="cpdbg_disabled_state">
                <div class="cpdbg_disabled_icon"><i class="fas fa-bug"></i></div>
                <h3 class="cpdbg_disabled_title">Debug Logging Disabled</h3>
                <p class="cpdbg_disabled_desc">Enable debug logging above to configure settings, view log files, analyze statistics, and browse log entries in real-time.</p>
            </div>
        </transition>
      </div>

      <div class="cpdbg_skeleton" v-if="isLoading">
        <el-skeleton :rows="10" animated />
      </div>

      <div class="cpdbg_error-state" v-if="hasError">
        <i class="fas fa-exclamation-triangle"></i>
        <h3>Failed to Load Settings</h3>
        <p>An error occurred while fetching your debug configuration. Please try again.</p>
        <el-button type="primary" @click="fetchData">Retry</el-button>
      </div>
    </div>
  `,
};