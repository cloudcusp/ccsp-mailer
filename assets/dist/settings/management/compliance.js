import { ref, reactive, onMounted, onBeforeUnmount, watch, computed } from "vue";
import { ElMessage, ElNotification, ElMessageBox } from "element-plus";

export default {
  name: "ComplianceSettings",
  emits: ["dirty-change", "settings-loaded", "settings-error"],
  setup(props, { emit }) {
    const pageTitle = ref("Geography & Privacy");
    const breadcrumb = ref(["Management", "Geography"]);
    
    const defaultSettings = {
      gravatar: false,
      delete_contact_on_user_delete: false,
      geo_tracking: {
        enabled: false,
        databases: {
          city: {
            name: 'GeoLite2 City',
            description: 'Provides city-level geolocation data for IP addresses',
            enabled: false,
            file_path: '',
            file_size: 0,
            last_updated: null,
            uploaded_at: null,
            version: '',
            status: 'not_uploaded'
          },
          country: {
            name: 'GeoLite2 Country',
            description: 'Provides country-level geolocation data for IP addresses',
            enabled: false,
            file_path: '',
            file_size: 0,
            last_updated: null,
            uploaded_at: null,
            version: '',
            status: 'not_uploaded'
          },
          asn: {
            name: 'GeoLite2 ASN',
            description: 'Provides ASN and ISP data for IP addresses',
            enabled: false,
            file_path: '',
            file_size: 0,
            last_updated: null,
            uploaded_at: null,
            version: '',
            status: 'not_uploaded'
          }
        },
        tracking_scope: {
          open_tracking: false,
          click_tracking: false
        },
        storage: {
          store_location_data: true,
          show_location_in_crm: true,
          anonymise_ip_address: false
        }
      }
    };

    const form = reactive({ ...JSON.parse(JSON.stringify(defaultSettings)) });
    const isDirty = ref(false);
    const isLoading = ref(true);
    const hasError = ref(false);
    const isSaving = ref(false);
    let abortController = null;

    // ==================== GEO INFO STATE ====================
    const uploadingDb = ref(null);
    const deletingDb = ref(null);
    const uploadProgress = ref(0);
    const uploadError = ref(null);
    const uploadSpeed = ref(0);
    const uploadLoaded = ref(0);
    const uploadTotal = ref(0);
    const uploadStartTime = ref(null);
    const uploadXhr = ref(null);
    const uploadSpeedSamples = ref([]);
    const databaseStats = ref({
      city: { size: '0 MB', records: 0, status: 'not_uploaded' },
      country: { size: '0 MB', records: 0, status: 'not_uploaded' },
      asn: { size: '0 MB', records: 0, status: 'not_uploaded' }
    });
    const activeDbCount = ref(0);
    const lastSyncDate = ref(null);
    const showAdditionalSettings = ref(true);
    const loadingStats = ref(true);
    const modalFileInput = ref(null);

    // Modal state
    const showUploadModal = ref(false);
    const modalDbType = ref(null);
    const modalState = ref('idle'); // idle, uploading, error, success
    const modalDragOver = ref(false);
    const modalSelectedFile = ref(null);
    const modalCanClose = ref(true);
    const modalValidationErrors = ref([]);
    const modalChecklist = reactive({
      extension: 'pending',
      name: 'pending',
      size: 'pending'
    });

    // ==================== COMPUTED ====================
    const checkDirty = () => {
      const dirty = JSON.stringify(form) !== JSON.stringify(defaultSettings);
      if (dirty !== isDirty.value) {
        isDirty.value = dirty;
        emit("dirty-change", dirty);
      }
    };

    watch(form, checkDirty, { deep: true });

    const uploadTimeRemaining = computed(() => {
      if (!uploadSpeed.value || uploadSpeed.value <= 0 || uploadTotal.value <= 0) {
        return 'Calculating...';
      }
      const remainingBytes = uploadTotal.value - uploadLoaded.value;
      const remainingSeconds = remainingBytes / uploadSpeed.value;
      if (remainingSeconds < 1) return 'Almost done';
      if (remainingSeconds < 60) return Math.ceil(remainingSeconds) + 's remaining';
      const minutes = Math.floor(remainingSeconds / 60);
      const seconds = Math.ceil(remainingSeconds % 60);
      return minutes + 'm ' + seconds + 's remaining';
    });

    const computedTotalSize = computed(() => {
      let totalMB = 0;
      for (const dbType in databaseStats.value) {
        const sizeStr = databaseStats.value[dbType].size || '0 MB';
        const sizeNum = parseFloat(sizeStr);
        if (sizeStr.includes('GB')) {
          totalMB += sizeNum * 1024;
        } else {
          totalMB += sizeNum;
        }
      }
      if (totalMB === 0) return '0 MB';
      if (totalMB >= 1024) return (totalMB / 1024).toFixed(1) + ' GB';
      return totalMB.toFixed(1) + ' MB';
    });

    const modalExpectedFileName = computed(() => {
      if (!modalDbType.value) return '';
      const names = {
        city: 'GeoLite2-City.mmdb',
        country: 'GeoLite2-Country.mmdb',
        asn: 'GeoLite2-ASN.mmdb'
      };
      return names[modalDbType.value] || '';
    });

    const modalChecklistItems = computed(() => {
      return [
        { key: 'extension', label: 'File Extension' },
        { key: 'name', label: 'Name Convention' },
        { key: 'size', label: 'File Size' }
      ];
    });

    // ==================== DATA FETCH / SAVE ====================
    const fetchData = () => {
      if (abortController) abortController.abort();
      abortController = new AbortController();
      isLoading.value = true;
      hasError.value = false;

      const formData = new FormData();
      formData.append('action', 'ccspmailer_central_settings');
      formData.append('admin_settings_action', 'management_get_compliance_info');
      formData.append('nonce', window.ccspmailer_admin?.nonce || 'dummy_nonce');

      fetch(window.ccspmailer_admin?.ajax_url || '/', {
        method: 'POST', credentials: 'same-origin', body: formData, signal: abortController.signal
      })
      .then(res => res.json())
      .then(data => {
        if (data.success && data.data) {
          Object.assign(form, data.data);
          Object.assign(defaultSettings, JSON.parse(JSON.stringify(form)));
        } else {
          ElNotification.warning('No saved settings found, using defaults.');
        }
      })
      .catch(err => {
        if (err.name !== 'AbortError') {
          hasError.value = true;
          ElNotification.error('Network error fetching settings.');
          emit("settings-error", err);
        }
      })
      .finally(() => {
        isLoading.value = false;
        checkDirty();
        emit("settings-loaded", { module: "Compliance" });
      });
    };

    const saveSettings = () => {
      isSaving.value = true;
      const formData = new FormData();
      formData.append('action', 'ccspmailer_central_settings');
      formData.append('admin_settings_action', 'management_save_compliance_info');
      formData.append('nonce', window.ccspmailer_admin?.nonce || 'dummy_nonce');
      formData.append('compliance_info', JSON.stringify(form));

      fetch(window.ccspmailer_admin?.ajax_url || '/', { method: 'POST', credentials: 'same-origin', body: formData })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          Object.assign(defaultSettings, JSON.parse(JSON.stringify(form)));
          checkDirty();
          ElMessage.success("Settings saved successfully!");
        } else { ElMessage.error("Failed to save settings."); }
      })
      .catch(err => ElMessage.error("Save error: " + err.message))
      .finally(() => isSaving.value = false);
    };

    const resetSettings = () => {
      Object.assign(form, JSON.parse(JSON.stringify(defaultSettings)));
      checkDirty();
      ElMessage.info("Form reset to last saved state.");
    };

    // ==================== GEO INFO METHODS ====================
    const getDbIcon = (dbType) => {
      const icons = { city: 'fa-globe-americas', country: 'fa-flag', asn: 'fa-server' };
      return icons[dbType] || 'fa-database';
    };

    const getDbStatus = (dbType) => {
      const db = form.geo_tracking.databases[dbType];
      if (!db.file_path) return 'not_uploaded';
      return db.status || (db.enabled ? 'up_to_date' : 'not_uploaded');
    };

    const getStatusIcon = (status) => {
      const icons = { up_to_date: 'fa-check-circle', update_available: 'fa-sync-alt', not_uploaded: 'fa-times-circle' };
      return icons[status] || 'fa-question-circle';
    };

    const getStatusLabel = (status) => {
      const labels = { up_to_date: 'Up to date', update_available: 'Update available', not_uploaded: 'Not uploaded' };
      return labels[status] || 'Unknown';
    };

    const getShortDbName = (dbType) => {
      const names = { city: 'City', country: 'Country', asn: 'ASN' };
      return names[dbType] || dbType;
    };

    const getDbInfo = (dbType) => {
      const info = {
        city: { name: 'GeoLite2 City', description: 'City-level geolocation data for IP addresses' },
        country: { name: 'GeoLite2 Country', description: 'Country-level geolocation data for IP addresses' },
        asn: { name: 'GeoLite2 ASN', description: 'ASN and ISP data for IP addresses' }
      };
      return info[dbType] || { name: '', description: '' };
    };

    const getDbTypeKeyword = () => {
      const keywords = { city: 'City', country: 'Country', asn: 'ASN' };
      return keywords[modalDbType.value] || '';
    };

    const formatDate = (dateStr) => {
      if (!dateStr) return 'Never';
      try {
        const date = new Date(dateStr);
        const options = { year: 'numeric', month: 'short', day: 'numeric' };
        return date.toLocaleDateString('en-US', options);
      } catch (e) {
        return 'Unknown';
      }
    };

    const formatDateShort = (dateStr) => {
      if (!dateStr) return '—';
      try {
        const date = new Date(dateStr);
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
      } catch (e) {
        return '—';
      }
    };

    const formatFileSize = (bytes) => {
      if (!bytes || bytes === 0) return '0 B';
      const units = ['B', 'KB', 'MB', 'GB'];
      let unitIndex = 0;
      let size = bytes;
      while (size >= 1024 && unitIndex < units.length - 1) {
        size /= 1024;
        unitIndex++;
      }
      return size.toFixed(1) + ' ' + units[unitIndex];
    };

    const formatSpeed = (bytesPerSec) => {
      if (!bytesPerSec || bytesPerSec <= 0) return '0 KB/s';
      if (bytesPerSec >= 1024 * 1024) return (bytesPerSec / (1024 * 1024)).toFixed(1) + ' MB/s';
      if (bytesPerSec >= 1024) return (bytesPerSec / 1024).toFixed(1) + ' KB/s';
      return Math.round(bytesPerSec) + ' B/s';
    };

    const openUploadModal = (dbType) => {
      modalDbType.value = dbType;
      showUploadModal.value = true;
      resetModalState();
    };

    const resetModalState = () => {
      modalState.value = 'idle';
      modalSelectedFile.value = null;
      modalDragOver.value = false;
      modalValidationErrors.value = [];
      modalChecklist.extension = 'pending';
      modalChecklist.name = 'pending';
      modalChecklist.size = 'pending';
      if (modalFileInput.value) {
        modalFileInput.value.value = '';
      }
    };

    const handleModalBeforeClose = (done) => {
      if (!modalCanClose.value) return;
      done();
    };

    const triggerModalFilePicker = () => {
      if (modalState.value === 'uploading') return;
      modalFileInput.value.click();
    };

    const handleModalDrop = (event) => {
      modalDragOver.value = false;
      const file = event.dataTransfer.files[0];
      if (file) validateAndSelectFile(file);
    };

    const handleModalFileSelect = (event) => {
      const file = event.target.files[0];
      if (file) validateAndSelectFile(file);
    };

    const validateAndSelectFile = (file) => {
      modalSelectedFile.value = file;
      modalValidationErrors.value = [];
      modalChecklist.extension = 'pending';
      modalChecklist.name = 'pending';
      modalChecklist.size = 'pending';

      const ext = file.name.split('.').pop().toLowerCase();
      const nameWithoutExt = file.name.substring(0, file.name.lastIndexOf('.')).toLowerCase();
      const keyword = getDbTypeKeyword().toLowerCase();
      
      // 1. Extension validation
      const validExtensions = ['mmdb'];
      if (validExtensions.includes(ext)) {
        modalChecklist.extension = 'valid';
      } else {
        modalChecklist.extension = 'invalid';
        modalValidationErrors.value.push(`Invalid file extension ".${ext}". Only .mmdb files are allowed.`);
      }

      // 2. Name matching validation
      if (nameWithoutExt.includes(keyword)) {
        modalChecklist.name = 'valid';
      } else {
        modalChecklist.name = 'invalid';
        modalValidationErrors.value.push(`File name mismatch. The name must contain "${keyword}" for a ${getDbInfo(modalDbType.value).name} upload.`);
      }

      // 3. Size validation (100MB limit)
      if (file.size <= 100 * 1024 * 1024) {
        modalChecklist.size = 'valid';
      } else {
        modalChecklist.size = 'invalid';
        modalValidationErrors.value.push('File size exceeds the 100MB limit.');
      }

      // Proceed or show error
      if (modalValidationErrors.value.length === 0) {
        startModalUpload();
      } else {
        modalState.value = 'error';
      }
    };

    const getChecklistStatus = (key) => {
      return modalChecklist[key] || 'pending';
    };

    const getChecklistIcon = (key) => {
      const status = modalChecklist[key];
      if (status === 'valid') return 'fa-check-circle';
      if (status === 'invalid') return 'fa-times-circle';
      return 'fa-minus-circle';
    };

    const getChecklistDetail = (key) => {
      const status = modalChecklist[key];
      if (key === 'extension') {
        return status === 'valid' ? 'Valid extension detected' : (status === 'invalid' ? 'Invalid extension' : 'Requires .mmdb file');
      }
      if (key === 'name') {
        return status === 'valid' ? 'Name matches type' : (status === 'invalid' ? 'Name mismatch' : `Must contain "${getDbTypeKeyword()}"`);
      }
      if (key === 'size') {
        return status === 'valid' ? 'Size is within limits' : (status === 'invalid' ? 'Over 100MB limit' : 'Max 100MB allowed');
      }
      return '';
    };

    const copyToClipboard = (text) => {
      navigator.clipboard.writeText(text).then(() => {
        ElNotification({ title: 'Success', message: 'Copied to clipboard!', type: 'success', duration: 1500 });
      }).catch(() => {
        ElNotification({ title: 'Error', message: 'Failed to copy', type: 'error', duration: 2000 });
      });
    };

    const startModalUpload = () => {
      modalState.value = 'uploading';
      modalCanClose.value = false;
      uploadProgress.value = 0;
      uploadError.value = null;
      uploadLoaded.value = 0;
      uploadTotal.value = modalSelectedFile.value.size;
      uploadSpeed.value = 0;
      uploadStartTime.value = Date.now();
      uploadSpeedSamples.value = [];
      uploadingDb.value = modalDbType.value;

      const formData = new FormData();
      formData.append('action', 'ccspmailer_admin_action');
      formData.append('admin_action', 'upload_geo_database');
      formData.append('nonce', window.ccspmailer_admin?.nonce || 'dummy_nonce');
      formData.append('db_type', modalDbType.value);
      formData.append('file', modalSelectedFile.value);

      const xhr = new XMLHttpRequest();
      uploadXhr.value = xhr;

      let lastLoaded = 0;
      let lastTime = Date.now();

      xhr.upload.addEventListener('progress', (e) => {
        if (e.lengthComputable) {
          uploadProgress.value = Math.round((e.loaded / e.total) * 100);
          uploadLoaded.value = e.loaded;
          uploadTotal.value = e.total;

          const now = Date.now();
          const elapsed = (now - lastTime) / 1000;
          if (elapsed >= 0.5) {
            const bytesSinceLast = e.loaded - lastLoaded;
            const instantSpeed = bytesSinceLast / elapsed;
            uploadSpeedSamples.value.push(instantSpeed);
            if (uploadSpeedSamples.value.length > 6) uploadSpeedSamples.value.shift();
            uploadSpeed.value = uploadSpeedSamples.value.reduce((a, b) => a + b, 0) / uploadSpeedSamples.value.length;
            lastLoaded = e.loaded;
            lastTime = now;
          }
        }
      });

      xhr.addEventListener('load', () => {
        if (xhr.status === 200) {
          try {
            const response = JSON.parse(xhr.responseText);
            if (response.success) {
              const data = response.data;
              const dbType = modalDbType.value;

              form.geo_tracking.databases[dbType].file_path = data.file_path;
              form.geo_tracking.databases[dbType].file_size = data.file_size || uploadTotal.value;
              form.geo_tracking.databases[dbType].uploaded_at = new Date().toISOString();
              form.geo_tracking.databases[dbType].last_updated = data.last_updated || new Date().toISOString();
              form.geo_tracking.databases[dbType].version = data.version || '';
              form.geo_tracking.databases[dbType].enabled = true;
              form.geo_tracking.databases[dbType].status = data.status || 'up_to_date';

              databaseStats.value[dbType] = {
                size: data.formatted_size || formatFileSize(data.file_size),
                records: data.record_count || 0,
                status: data.status || 'up_to_date'
              };

              updateOverviewStats();

              modalState.value = 'success';
              modalCanClose.value = true;
              uploadingDb.value = null;
              
              ElNotification({
                title: 'Success',
                message: form.geo_tracking.databases[dbType].name + ' uploaded successfully',
                type: 'success'
              });
            } else {
              modalState.value = 'error';
              modalCanClose.value = true;
              uploadingDb.value = null;
              modalValidationErrors.value = [response.data?.message || 'Upload failed. Please try again.'];
              ElNotification({ title: 'Error', message: 'Upload failed. Please try again.', type: 'error' });
            }
          } catch (e) {
            modalState.value = 'error';
            modalCanClose.value = true;
            uploadingDb.value = null;
            modalValidationErrors.value = ['Invalid server response.'];
            ElNotification({ title: 'Error', message: 'Invalid server response.', type: 'error' });
          }
        } else {
          modalState.value = 'error';
          modalCanClose.value = true;
          uploadingDb.value = null;
          modalValidationErrors.value = ['Server error (' + xhr.status + '). Please try again.'];
          ElNotification({ title: 'Error', message: 'Server error (' + xhr.status + ')', type: 'error' });
        }
      });

      xhr.addEventListener('error', () => {
        modalState.value = 'error';
        modalCanClose.value = true;
        uploadingDb.value = null;
        modalValidationErrors.value = ['Network error. Please check your connection.'];
        ElNotification({ title: 'Error', message: 'Network error.', type: 'error' });
      });

      xhr.addEventListener('abort', () => {
        modalState.value = 'idle';
        modalCanClose.value = true;
        uploadingDb.value = null;
        ElNotification({ title: 'Info', message: 'Upload cancelled.', type: 'info' });
      });

      xhr.open('POST', window.ccspmailer_admin?.ajax_url || '/');
      xhr.send(formData);
    };

    const cancelModalUpload = () => {
      if (uploadXhr.value) {
        uploadXhr.value.abort();
        uploadXhr.value = null;
      }
    };

    const removeDatabaseFile = (dbType) => {
      const dbName = form.geo_tracking.databases[dbType].name;
      ElMessageBox.confirm('Remove ' + dbName + '? This will disable geo tracking for this database.', 'Confirm Removal', {
        confirmButtonText: 'Remove',
        cancelButtonText: 'Cancel',
        type: 'warning',
        confirmButtonClass: 'el-button--danger'
      }).then(() => {
        deletingDb.value = dbType;
        
        const formData = new FormData();
        formData.append('action', 'ccspmailer_admin_action');
        formData.append('admin_action', 'remove_geo_database');
        formData.append('nonce', window.ccspmailer_admin?.nonce || 'dummy_nonce');
        formData.append('db_type', dbType);

        fetch(window.ccspmailer_admin?.ajax_url || '/', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(response => {
          deletingDb.value = null;
          if (response.success) {
            form.geo_tracking.databases[dbType].file_path = '';
            form.geo_tracking.databases[dbType].file_size = 0;
            form.geo_tracking.databases[dbType].enabled = false;
            form.geo_tracking.databases[dbType].uploaded_at = null;
            form.geo_tracking.databases[dbType].last_updated = null;
            form.geo_tracking.databases[dbType].version = '';
            form.geo_tracking.databases[dbType].status = 'not_uploaded';

            databaseStats.value[dbType] = { size: '0 MB', records: 0, status: 'not_uploaded' };
            updateOverviewStats();

            ElNotification({ title: 'Success', message: dbName + ' removed successfully', type: 'success' });
          } else {
            ElNotification({ title: 'Error', message: response.data?.message || 'Failed to remove database', type: 'error' });
          }
        })
        .catch(() => {
          deletingDb.value = null;
          ElNotification({ title: 'Error', message: 'Network error. Please try again.', type: 'error' });
        });
      }).catch(() => {});
    };

    const toggleGeoTracking = () => {
      checkDirty();
    };

    const toggleTrackingScope = (type) => {
      if (!form.geo_tracking.tracking_scope) {
        form.geo_tracking.tracking_scope = { open_tracking: false, click_tracking: false };
      }
      checkDirty();
    };

    const toggleStorageSetting = (type) => {
      if (!form.geo_tracking.storage) {
        form.geo_tracking.storage = {
          store_location_data: true,
          show_location_in_crm: true,
          anonymise_ip_address: false
        };
      }
      checkDirty();
    };

    const updateOverviewStats = () => {
      let activeCount = 0;
      for (const dbType in form.geo_tracking.databases) {
        if (form.geo_tracking.databases[dbType] && form.geo_tracking.databases[dbType].file_path) {
          activeCount++;
        }
      }
      activeDbCount.value = activeCount;
    };

    const fetchDatabaseStats = async () => {
      loadingStats.value = true;
      try {
        const formData = new FormData();
        formData.append('action', 'ccspmailer_admin_action');
        formData.append('admin_action', 'get_geo_database_stats');
        formData.append('nonce', window.ccspmailer_admin?.nonce || 'dummy_nonce');

        const response = await fetch(window.ccspmailer_admin?.ajax_url || '/', { method: 'POST', body: formData });
        const data = await response.json();

        if (data.success && data.data && data.data.databases) {
          databaseStats.value = data.data.databases;
          for (const dbType in data.data.databases) {
            const dbData = data.data.databases[dbType];
            if (form.geo_tracking.databases[dbType]) {
              form.geo_tracking.databases[dbType].file_path = dbData.file_path || '';
              form.geo_tracking.databases[dbType].file_size = dbData.bytes || 0;
              form.geo_tracking.databases[dbType].status = dbData.status || 'not_uploaded';
              form.geo_tracking.databases[dbType].uploaded_at = dbData.uploaded_at || null;
              form.geo_tracking.databases[dbType].last_updated = dbData.last_updated || null;
              form.geo_tracking.databases[dbType].enabled = dbData.enabled || false;
              form.geo_tracking.databases[dbType].version = dbData.version || '';
              form.geo_tracking.databases[dbType].name = dbData.name || '';
              form.geo_tracking.databases[dbType].description = dbData.description || '';
              form.geo_tracking.databases[dbType].dbType = dbData.dbType || dbType;
            }
          }
          if (data.data.active_databases !== undefined) {
            activeDbCount.value = data.data.active_databases;
          } else {
            updateOverviewStats();
          }
          if (data.data.last_sync) {
            lastSyncDate.value = data.data.last_sync;
          }
        } else {
          console.error('[GEO Stats] Invalid response:', data);
        }
      } catch (error) {
        console.error('Failed to fetch database stats:', error);
      } finally {
        loadingStats.value = false;
      }
    };

    onMounted(() => {
      fetchData();
      fetchDatabaseStats();
      updateOverviewStats();
    });

    onBeforeUnmount(() => {
      if (abortController) abortController.abort();
      if (uploadXhr.value) {
        uploadXhr.value.abort();
      }
    });

    return {
      pageTitle, breadcrumb, form, isDirty, isLoading, hasError, isSaving,
      fetchData, saveSettings, resetSettings,
      // Geo Info exports
      uploadingDb, deletingDb, uploadProgress, uploadError, uploadSpeed, uploadLoaded, uploadTotal,
      uploadXhr, uploadSpeedSamples, databaseStats, activeDbCount, lastSyncDate, showAdditionalSettings,
      loadingStats, showUploadModal, modalDbType, modalState, modalDragOver, modalSelectedFile,
      modalCanClose, modalValidationErrors, modalChecklist, modalFileInput,
      uploadTimeRemaining, computedTotalSize, modalExpectedFileName, modalChecklistItems,
      getDbIcon, getDbStatus, getStatusIcon, getStatusLabel, getShortDbName, getDbInfo, getDbTypeKeyword,
      formatDate, formatDateShort, formatFileSize, formatSpeed, openUploadModal, resetModalState,
      handleModalBeforeClose, triggerModalFilePicker, handleModalDrop, handleModalFileSelect,
      validateAndSelectFile, getChecklistStatus, getChecklistIcon, getChecklistDetail, copyToClipboard,
      startModalUpload, cancelModalUpload, removeDatabaseFile, toggleGeoTracking, toggleTrackingScope,
      toggleStorageSetting, updateOverviewStats, fetchDatabaseStats
    };
  },

  template: `
    <div class="comp_wrapper">
      <div class="comp_page-header">
        <div class="comp_header-left">
          <div class="comp_breadcrumb">
            <i class="fas fa-folder"></i>
            <span v-for="(crumb, index) in breadcrumb" :key="index">
              <span class="comp_breadcrumb-separator">/</span>
              <span :class="{ 'comp_breadcrumb-active': index === breadcrumb.length - 1 }">{{ crumb }}</span>
            </span>
          </div>
          <h2 class="comp_page-title">{{ pageTitle }}</h2>
        </div>
        <div class="comp_header-right">
          <el-button @click="resetSettings" :disabled="!isDirty" size="medium">
            <i class="fas fa-undo"></i> Reset
          </el-button>
          <el-button type="success" @click="saveSettings" :loading="isSaving" :disabled="!isDirty" size="medium">
            <i class="fas fa-save"></i> Save Changes
          </el-button>
        </div>
      </div>

      <div class="comp_form-content" v-if="!isLoading && !hasError">

        <!-- 1. Tracking & Services (GeoInfo Merged) -->
        <div class="comp_card">
          <div class="comp_card-header">
            <i class="fas fa-chart-line"></i> Tracking & Services
          </div>
          
          <div class="cpgeo_container">
            <!-- LEFT SECTION -->
            <div class="cpgeo_left_section">
                <!-- Master Toggle Header -->
                <div class="cpgeo_master_toggle">
                    <div class="cpgeo_toggle_top">
                        <div class="cpgeo_toggle_text">
                            <div class="cpgeo_toggle_title_row">
                                <div class="cpgeo_toggle_icon_wrap">
                                    <i class="fas fa-map-marker-alt"></i>
                                </div>
                                <h3 class="cpgeo_toggle_title">Geo Tracking</h3>
                            </div>
                            <p class="cpgeo_toggle_desc">Track the location of email opens and link clicks using MaxMind GeoLite2 database.</p>
                        </div>
                        <el-switch
                            v-model="form.geo_tracking.enabled"
                            @change="toggleGeoTracking"
                            active-color="#4f46e5"
                        ></el-switch>
                    </div>
                    <transition name="cpgeo-slide-fade">
                        <div v-if="form.geo_tracking.enabled" class="cpgeo_security_badge">
                            <i class="fas fa-shield-alt"></i>
                            <span>Your data is secure and stored locally on your server</span>
                        </div>
                    </transition>
                </div>

                <!-- Enabled Content -->
                <transition name="cpgeo-slide-fade">
                    <div v-if="form.geo_tracking.enabled" class="cpgeo_enabled_content">
                        <!-- Database Section -->
                        <div class="cpgeo_db_section">
                            <div class="cpgeo_section_heading">
                                <i class="fas fa-database"></i>
                                <span>GeoLite2 Databases</span>
                            </div>

                            <!-- Database Cards -->
                            <div class="cpgeo_db_cards">
                                <div
                                    v-for="(db, dbType) in form.geo_tracking.databases"
                                    :key="dbType"
                                    class="cpgeo_db_card"
                                    v-loading="deletingDb === dbType"
                                    element-loading-text="Deleting..."
                                    :class="{ 'cpgeo_db_card_uploading': uploadingDb === dbType }"
                                >
                                    <!-- Card Top: Icon + Info + Badge -->
                                    <div class="cpgeo_db_card_top">
                                        <div class="cpgeo_db_icon_wrap" :class="'cpgeo_db_icon_' + dbType">
                                            <i class="fas" :class="getDbIcon(dbType)"></i>
                                        </div>
                                        <div class="cpgeo_db_card_meta">
                                            <div class="cpgeo_db_name_row">
                                                <span class="cpgeo_db_name">{{ db.name }}</span>
                                                <span class="cpgeo_db_badge" :class="'cpgeo_badge_' + getDbStatus(dbType)">
                                                    <i class="fas" :class="getStatusIcon(getDbStatus(dbType))"></i>
                                                    {{ getStatusLabel(getDbStatus(dbType)) }}
                                                </span>
                                            </div>
                                            <p class="cpgeo_db_desc">{{ db.description }}</p>
                                        </div>

                                        <!-- Idle State Buttons -->
                                        <div v-if="uploadingDb !== dbType && deletingDb !== dbType" class="cpgeo_upload_idle">
                                            <button
                                                class="cpgeo_upload_btn"
                                                :class="{ 'cpgeo_upload_btn_new': db.file_path }"
                                                @click="openUploadModal(dbType)"
                                                type="button"
                                            >
                                                <i :class="db.file_path ? 'fas fa-sync-alt' : 'fas fa-cloud-upload-alt'"></i>
                                                <span>{{ db.file_path ? 'Upload New' : 'Upload Database' }}</span>
                                            </button>
                                            <button
                                                v-if="db.file_path"
                                                class="cpgeo_remove_btn"
                                                @click="removeDatabaseFile(dbType)"
                                                type="button"
                                                title="Remove database"
                                            >
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </div>

                                        <!-- Uploading Mini Indicator -->
                                        <div v-if="uploadingDb === dbType" class="cpgeo_card_uploading_badge">
                                            <i class="fas fa-circle-notch fa-spin"></i>
                                            <span>Uploading...</span>
                                        </div>
                                    </div>

                                    <!-- File Info (when file exists and not uploading) -->
                                    <div v-if="db.file_path && uploadingDb !== dbType" class="cpgeo_db_file_info">
                                        <div class="cpgeo_file_info_item">
                                            <i class="fas fa-calendar-alt"></i>
                                            <span class="cpgeo_file_info_label">Last updated</span>
                                            <span class="cpgeo_file_info_value">{{ formatDate(db.last_updated || db.uploaded_at) }}</span>
                                        </div>
                                        <div class="cpgeo_file_info_item">
                                            <i class="fas fa-hdd"></i>
                                            <span class="cpgeo_file_info_label">File size</span>
                                            <span class="cpgeo_file_info_value">{{ formatFileSize(db.file_size) }}</span>
                                        </div>
                                        <div class="cpgeo_file_info_item" v-if="db.version">
                                            <i class="fas fa-tag"></i>
                                            <span class="cpgeo_file_info_label">Version</span>
                                            <span class="cpgeo_file_info_value">{{ db.version }}</span>
                                        </div>
                                    </div>

                                    <!-- Card Footer: MaxMind Link + Help -->
                                    <div class="cpgeo_db_card_footer">
                                        <span class="cpgeo_footer_text">
                                            Get database from
                                            <a href="https://www.maxmind.com/en/geolite2/signup" target="_blank" rel="noopener" class="cpgeo_maxmind_link">
                                                MaxMind <i class="fas fa-external-link-alt"></i>
                                            </a>
                                        </span>
                                        <el-popover
                                            placement="top-end"
                                            :width="300"
                                            trigger="hover"
                                            popper-class="cpgeo_help_popover"
                                        >
                                            <div class="cpgeo_popover_content">
                                                <div class="cpgeo_popover_title">
                                                    <i class="fas fa-info-circle"></i>
                                                    How to Get MaxMind Database
                                                </div>
                                                <div class="cpgeo_popover_steps">
                                                    <div class="cpgeo_popover_step">
                                                        <span class="cpgeo_step_num">1</span>
                                                        <div class="cpgeo_step_text">
                                                            <strong>Create Account</strong>
                                                            <p>Sign up for a free MaxMind account at maxmind.com</p>
                                                        </div>
                                                    </div>
                                                    <div class="cpgeo_popover_step">
                                                        <span class="cpgeo_step_num">2</span>
                                                        <div class="cpgeo_step_text">
                                                            <strong>Generate License Key</strong>
                                                            <p>Go to Account > Manage License Keys and create a new key</p>
                                                        </div>
                                                    </div>
                                                    <div class="cpgeo_popover_step">
                                                        <span class="cpgeo_step_num">3</span>
                                                        <div class="cpgeo_step_text">
                                                            <strong>Download Database</strong>
                                                            <p>Navigate to Download Files and download GeoLite2 .mmdb files</p>
                                                        </div>
                                                    </div>
                                                    <div class="cpgeo_popover_step">
                                                        <span class="cpgeo_step_num">4</span>
                                                        <div class="cpgeo_step_text">
                                                            <strong>Upload Here</strong>
                                                            <p>Use the upload button above to import the database file</p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <template #reference>
                                                <i class="fas fa-question-circle cpgeo_help_icon"></i>
                                            </template>
                                        </el-popover>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Tracking Scope Section -->
                        <div class="cpgeo_tracking_scope">
                            <div class="cpgeo_section_heading">
                                <i class="fas fa-crosshairs"></i>
                                <span>Tracking Scope</span>
                            </div>
                            <p class="cpgeo_scope_desc">Select which interactions to track geographic data for</p>

                            <div class="cpgeo_scope_items">
                                <div class="cpgeo_scope_item" :class="{ 'cpgeo_scope_active': form.geo_tracking.tracking_scope.open_tracking }">
                                    <el-checkbox
                                        v-model="form.geo_tracking.tracking_scope.open_tracking"
                                        @change="toggleTrackingScope('open_tracking')"
                                    ></el-checkbox>
                                    <div class="cpgeo_scope_item_info">
                                        <span class="cpgeo_scope_label">
                                            <i class="fas fa-envelope-open-text cpgeo_scope_label_icon"></i>
                                            Track Email Opens
                                        </span>
                                        <span class="cpgeo_scope_item_desc">Capture geographic location when subscribers open your emails <el-tag type="warning" size="small"> Individual Campaigns settings override this </el-tag></span>
                                    </div>
                                </div>

                                <div class="cpgeo_scope_item" :class="{ 'cpgeo_scope_active': form.geo_tracking.tracking_scope.click_tracking }">
                                    <el-checkbox
                                        v-model="form.geo_tracking.tracking_scope.click_tracking"
                                        @change="toggleTrackingScope('click_tracking')"
                                    ></el-checkbox>
                                    <div class="cpgeo_scope_item_info">
                                        <span class="cpgeo_scope_label">
                                            <i class="fas fa-mouse-pointer cpgeo_scope_label_icon"></i>
                                            Track Link Clicks
                                        </span>
                                        <span class="cpgeo_scope_item_desc">Capture geographic location when subscribers click tracked links <el-tag type="warning" size="small"> Individual Campaigns settings override this </el-tag></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </transition>

                <!-- Disabled State -->
                <transition name="cpgeo-slide-fade">
                    <div v-if="!form.geo_tracking.enabled" class="cpgeo_disabled_state">
                        <div class="cpgeo_disabled_icon">
                            <i class="fas fa-globe-americas"></i>
                        </div>
                        <h3 class="cpgeo_disabled_title">Geo Tracking Disabled</h3>
                        <p class="cpgeo_disabled_desc">Enable geo tracking to configure database uploads and tracking settings</p>
                    </div>
                </transition>
            </div>

            <!-- RIGHT SECTION -->
            <div class="cpgeo_right_section" v-loading="loadingStats" element-loading-text="Loading stats..." element-loading-background="rgba(255,255,255,0.85)">
                <!-- Database Overview Card -->
                <div class="cpgeo_overview_card">
                    <div class="cpgeo_overview_header">
                        <div class="cpgeo_overview_header_icon">
                            <i class="fas fa-chart-pie"></i>
                        </div>
                        <span>Database Overview</span>
                    </div>

                    <div class="cpgeo_overview_body">
                        <el-skeleton :loading="loadingStats" animated :count="1">
                            <template #template>
                                <div class="cpgeo_skeleton_wrap">
                                    <el-skeleton-item variant="circle" style="width: 48px; height: 48px; margin-bottom: 12px;" />
                                    <el-skeleton-item variant="text" style="width: 60%; margin-bottom: 8px;" />
                                    <el-skeleton-item variant="text" style="width: 40%; margin-bottom: 16px;" />
                                    <el-skeleton-item variant="text" style="width: 80%; margin-bottom: 8px;" />
                                    <el-skeleton-item variant="text" style="width: 70%; margin-bottom: 8px;" />
                                    <el-skeleton-item variant="text" style="width: 50%;" />
                                </div>
                            </template>

                            <template #default>
                                <div class="cpgeo_overview_stats">
                                    <div class="cpgeo_overview_main_stat">
                                        <div class="cpgeo_main_stat_value">
                                            {{ activeDbCount }}
                                            <span class="cpgeo_main_stat_total">/ 3</span>
                                        </div>
                                        <div class="cpgeo_main_stat_label">Active Databases</div>
                                    </div>
                                    <div class="cpgeo_overview_divider"></div>
                                    <div class="cpgeo_overview_stat_row">
                                        <span class="cpgeo_stat_row_label">Total Size</span>
                                        <span class="cpgeo_stat_row_value">{{ computedTotalSize }}</span>
                                    </div>
                                    <div class="cpgeo_overview_stat_row" v-if="lastSyncDate">
                                        <span class="cpgeo_stat_row_label">Last Synced</span>
                                        <span class="cpgeo_stat_row_value">{{ formatDateShort(lastSyncDate) }}</span>
                                    </div>
                                </div>
                                <div class="cpgeo_overview_db_list">
                                    <div v-for="(db, dbType) in form.geo_tracking.databases" :key="dbType" class="cpgeo_overview_db_item">
                                        <div class="cpgeo_overview_db_left">
                                            <span class="cpgeo_overview_db_dot" :class="'cpgeo_dot_' + getDbStatus(dbType)"></span>
                                            <span class="cpgeo_overview_db_name">{{ db.name || getShortDbName(dbType) }}</span>
                                        </div>
                                        <span class="cpgeo_overview_db_size">{{ databaseStats?.[dbType]?.size || '—' }}</span>
                                    </div>
                                </div>
                            </template>
                        </el-skeleton>
                    </div>
                </div>

                <!-- Additional Settings -->
                <div class="cpgeo_additional_settings">
                    <div class="cpgeo_additional_header" @click="showAdditionalSettings = !showAdditionalSettings">
                        <div class="cpgeo_additional_title">
                            <i class="fas fa-sliders-h"></i>
                            <span>Additional Settings</span>
                        </div>
                        <i class="fas cpgeo_additional_arrow" :class="showAdditionalSettings ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                    </div>
                    <transition name="cpgeo-expand">
                        <div v-show="showAdditionalSettings" class="cpgeo_additional_body">
                            <div class="cpgeo_setting_item">
                                <el-switch v-model="form.geo_tracking.storage.store_location_data" @change="toggleStorageSetting('store_location_data')" active-color="#4f46e5"></el-switch>
                                <div class="cpgeo_setting_info">
                                    <span class="cpgeo_setting_name">Store Location Data</span>
                                    <span class="cpgeo_setting_desc">Save geographic data in subscriber records</span>
                                </div>
                            </div>
                            <div class="cpgeo_setting_item">
                                <el-switch v-model="form.geo_tracking.storage.show_location_in_crm" @change="toggleStorageSetting('show_location_in_crm')" active-color="#4f46e5"></el-switch>
                                <div class="cpgeo_setting_info">
                                    <span class="cpgeo_setting_name">Display in CRM</span>
                                    <span class="cpgeo_setting_desc">Show geographic location in subscriber profiles</span>
                                </div>
                            </div>
                            <div class="cpgeo_setting_item">
                                <el-switch v-model="form.geo_tracking.storage.anonymise_ip_address" @change="toggleStorageSetting('anonymise_ip_address')" active-color="#4f46e5"></el-switch>
                                <div class="cpgeo_setting_info">
                                    <span class="cpgeo_setting_name">Anonymise IP Addresses</span>
                                    <span class="cpgeo_setting_desc">GDPR compliant: Mask last octet of IP addresses</span>
                                </div>
                            </div>
                            <div class="cpgeo_settings_tip">
                                <i class="fas fa-info-circle"></i>
                                <span>Uploaded databases are stored locally and never shared with third parties.</span>
                            </div>
                        </div>
                    </transition>
                </div>
            </div>

            <!-- ============================================
                 UPLOAD VALIDATION MODAL
                 ============================================ -->
            <el-dialog
                v-model="showUploadModal"
                width="1080px"
                custom-class="cpgeo_upload_dialog"
                :close-on-click-modal="false"
                :close-on-press-escape="modalCanClose"
                :show-close="modalCanClose"
                :before-close="handleModalBeforeClose"
                
                destroy-on-close
            >
                <template #title>
                    <div class="cpgeo_modal_header" v-if="modalDbType">
                        <div class="cpgeo_modal_header_icon" :class="'cpgeo_db_icon_' + modalDbType">
                            <i class="fas" :class="getDbIcon(modalDbType)"></i>
                        </div>
                        <div class="cpgeo_modal_header_text">
                            <span class="cpgeo_modal_title_text">Upload {{ getDbInfo(modalDbType).name }}</span>
                            <span class="cpgeo_modal_subtitle_text">Validate and upload your GeoLite2 database file</span>
                        </div>
                    </div>
                </template>

                <div class="cpgeo_modal_body" v-if="modalDbType">
                    <!-- LEFT PANEL: Requirements & Validation -->
                    <div class="cpgeo_modal_left">
                        <!-- Database Info Mini Card -->
                        <div class="cpgeo_modal_db_card" :class="'cpgeo_modal_db_card_' + modalDbType">
                            <div class="cpgeo_modal_db_card_icon">
                                <i class="fas" :class="getDbIcon(modalDbType)"></i>
                            </div>
                            <div class="cpgeo_modal_db_card_info">
                                <span class="cpgeo_modal_db_card_name">{{ getDbInfo(modalDbType).name }}</span>
                                <span class="cpgeo_modal_db_card_desc">{{ getDbInfo(modalDbType).description }}</span>
                            </div>
                        </div>

                        <!-- Expected File Name -->
                        <div class="cpgeo_modal_req_section">
                            <div class="cpgeo_modal_req_label">
                                <i class="fas fa-file-code"></i>
                                Expected File Name
                            </div>
                            <div class="cpgeo_modal_req_filename">
                                <code>{{ modalExpectedFileName }}</code>
                                <el-tooltip content="Copy to clipboard" placement="top" :show-after="500">
                                    <button class="cpgeo_copy_btn" @click="copyToClipboard(modalExpectedFileName)" type="button">
                                        <i class="fas fa-copy"></i>
                                    </button>
                                </el-tooltip>
                            </div>
                        </div>

                        <!-- Accepted Extensions -->
                        <div class="cpgeo_modal_req_section">
                            <div class="cpgeo_modal_req_label">
                                <i class="fas fa-puzzle-piece"></i>
                                Accepted Formats
                            </div>
                            <div class="cpgeo_modal_ext_tags">
                                <el-tag size="small" type="success" effect="plain">
                                    <i class="fas fa-check-circle" style="margin-right:3px;font-size:9px;"></i> .mmdb
                                </el-tag>
                            </div>
                        </div>
                        <!-- Unaccepted Extensions -->
                        <div class="cpgeo_modal_req_section">
                            <div class="cpgeo_modal_req_label">
                                <i class="fas fa-puzzle-piece"></i>
                                Unaccepted Formats
                            </div>
                            <div class="cpgeo_modal_ext_tags">
                                
                                <el-tag size="small" type="error" effect="plain"><i class="fas fa-times-circle"></i> .gz</el-tag>
                                <el-tag size="small" type="error" effect="plain"><i class="fas fa-times-circle"></i> .gzip</el-tag>
                            </div>
                        </div>

                        <!-- Naming Convention -->
                        <div class="cpgeo_modal_req_section">
                            <div class="cpgeo_modal_req_label">
                                <i class="fas fa-tag"></i>
                                Naming Convention
                            </div>
                            <div class="cpgeo_modal_naming_rule">
                                File name must contain
                                <el-tag size="small" type="warning" effect="dark" style="margin:0 4px; vertical-align: middle;">{{ getDbTypeKeyword() }}</el-tag>
                                (case-insensitive)
                            </div>
                        </div>

                        


                    </div>
                    <!-- MIDDLE PANEL: Validation -->
                    <div class="cpgeo_modal_middle">
                            <!-- Validation Checklist -->
                            <div class="cpgeo_modal_checklist">
                                <div class="cpgeo_modal_checklist_heading">
                                    <i class="fas fa-clipboard-check"></i>
                                    Validation Checklist
                                </div>
                                <div class="cpgeo_checklist_items">
                                    <div
                                        v-for="item in modalChecklistItems"
                                        :key="item.key"
                                        class="cpgeo_checklist_item"
                                        :class="'cpgeo_checklist_' + getChecklistStatus(item.key)"
                                    >
                                        <div class="cpgeo_checklist_indicator">
                                            <i class="fas" :class="getChecklistIcon(item.key)"></i>
                                        </div>
                                        <div class="cpgeo_checklist_body">
                                            <span class="cpgeo_checklist_label">{{ item.label }}</span>
                                            <span class="cpgeo_checklist_detail">{{ getChecklistDetail(item.key) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Tip -->
                            <div class="cpgeo_modal_tip">
                                <i class="fas fa-lightbulb"></i>
                                <span>Download from <a href="https://www.maxmind.com/en/geolite2/signup" target="_blank" rel="noopener">MaxMind <i class="fas fa-external-link-alt"></i></a></span>
                            </div>
                    </div>

                    <!-- RIGHT PANEL: Drop Zone & Upload -->
                    <div class="cpgeo_modal_right">
                        <transition name="cpgeo-modal-fade" mode="out-in">

                            <!-- IDLE: Drop Zone -->
                            <div v-if="modalState === 'idle'" key="idle" class="cpgeo_modal_state">
                                <div
                                    class="cpgeo_dropzone"
                                    :class="{ 'cpgeo_dropzone_active': modalDragOver }"
                                    @click="triggerModalFilePicker"
                                    @dragover.prevent="modalDragOver = true"
                                    @dragenter.prevent="modalDragOver = true"
                                    @dragleave.prevent="modalDragOver = false"
                                    @drop.prevent="handleModalDrop"
                                >
                                    <div class="cpgeo_dropzone_icon">
                                        <i class="fas fa-cloud-upload-alt"></i>
                                    </div>
                                    <div class="cpgeo_dropzone_text">
                                        <span class="cpgeo_dropzone_main">Drag & drop your file here</span>
                                        <span class="cpgeo_dropzone_sub">or click to browse files</span>
                                    </div>
                                    <div class="cpgeo_dropzone_formats">
                                        <el-tag size="small" effect="plain" type="success">.mmdb</el-tag>
                                        <el-tag size="small" effect="plain" type="error">.gz</el-tag>
                                        <el-tag size="small" effect="plain" type="error">.gzip</el-tag>
                                    </div>
                                </div>
                                <input
                                    type="file"
                                    ref="modalFileInput"
                                    @change="handleModalFileSelect"
                                    accept=".mmdb,.gz,.gzip"
                                    style="display: none;"
                                />
                            </div>

                            <!-- UPLOADING STATE -->
                            <div v-if="modalState === 'uploading'" key="uploading" class="cpgeo_modal_state">
                                <div class="cpgeo_upload_info">
                                    <i class="fas fa-file-archive"></i>
                                    <span>{{ modalSelectedFile ? modalSelectedFile.name : 'Uploading...' }}</span>
                                </div>
                                <div class="cpgeo_progress_wrapper">
                                    <div class="cpgeo_progress_bar">
                                        <div class="cpgeo_progress_fill" :style="{ width: uploadProgress + '%' }">
                                            <span class="cpgeo_progress_pct" v-if="uploadProgress > 15">{{ uploadProgress }}%</span>
                                        </div>
                                    </div>
                                    <span class="cpgeo_progress_pct_outside" v-if="uploadProgress <= 15">{{ uploadProgress }}%</span>
                                </div>
                                <div class="cpgeo_progress_details">
                                    <span class="cpgeo_detail_item cpgeo_detail-size">
                                        <i class="fas fa-file-download"></i>
                                        {{ formatFileSize(uploadLoaded) }} / {{ formatFileSize(uploadTotal) }}
                                    </span>
                                    <span class="cpgeo_detail_item cpgeo_detail_speed">
                                        <i class="fas fa-tachometer-alt"></i>
                                        {{ formatSpeed(uploadSpeed) }}
                                    </span>
                                    <span class="cpgeo_detail_item cpgeo_detail_time">
                                        <i class="fas fa-hourglass-half"></i>
                                        {{ uploadTimeRemaining }}
                                    </span>
                                </div>
                                <button class="cpgeo_cancel_upload_btn" @click="cancelModalUpload" type="button">
                                    <i class="fas fa-times-circle"></i>
                                    <span>Cancel Upload</span>
                                </button>
                            </div>

                            <!-- ERROR STATE -->
                            <div v-if="modalState === 'error'" key="error" class="cpgeo_modal_state">
                                <div class="cpgeo_modal_error_state">
                                    <div class="cpgeo_error_icon">
                                        <i class="fas fa-exclamation-triangle"></i>
                                    </div>
                                    <div class="cpgeo_error_title">Validation Failed</div>
                                    <div class="cpgeo_error_list">
                                        <div v-for="(err, index) in modalValidationErrors" :key="index" class="cpgeo_error_item">
                                            <i class="fas fa-times-circle"></i>
                                            <span>{{ err }}</span>
                                        </div>
                                    </div>
                                    <button class="cpgeo_choose_other_btn" @click="resetModalState" type="button">
                                        <i class="fas fa-redo"></i>
                                        <span>Choose Another File</span>
                                    </button>
                                </div>
                            </div>

                            <!-- SUCCESS STATE -->
                            <div v-if="modalState === 'success'" key="success" class="cpgeo_modal_state">
                                <div class="cpgeo_modal_success_state">
                                    <div class="cpgeo_success_icon">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                    <div class="cpgeo_success_title">Upload Successful!</div>
                                    <div class="cpgeo_success_desc">Your database has been updated and is ready to use.</div>
                                </div>
                            </div>
                        </transition>
                    </div>
                </div>
            </el-dialog>

          </div>
        </div>

        <!-- 2. Privacy Settings -->
        <div class="comp_card">
          <div class="comp_card-header">
            <i class="fas fa-user-secret"></i> Privacy
          </div>
          <div class="comp_card-body">
            
            <div class="comp_toggle-block">
              <div class="comp_toggle-info">
                <label class="comp_form-label">Enable Gravatar Service</label>
                <p class="comp_help-text">Automatically fetch user profile images from Gravatar.</p>
              </div>
              <el-switch v-model="form.gravatar"></el-switch>
            </div>
            
            <div class="comp_toggle-block" style="margin-bottom: 0;">
              <div class="comp_toggle-info">
                <label class="comp_form-label">Delete Contact on User Delete</label>
                <p class="comp_help-text">Automatically delete contact records when the associated WordPress user is deleted.</p>
              </div>
              <el-switch v-model="form.delete_contact_on_user_delete"></el-switch>
            </div>

          </div>
        </div>

      </div>

      <div class="comp_skeleton" v-if="isLoading">
        <el-skeleton :rows="8" animated />
      </div>

      <div class="comp_error-state" v-if="hasError">
        <i class="fas fa-exclamation-triangle"></i>
        <h3>Failed to Load Settings</h3>
        <p>An error occurred while fetching your compliance settings. Please try again.</p>
        <el-button type="primary" @click="fetchData">Retry</el-button>
      </div>
    </div>
  `
};