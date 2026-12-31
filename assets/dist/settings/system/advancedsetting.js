import { ref, reactive, onMounted, onBeforeUnmount, watch } from "vue";
import { ElMessage, ElNotification } from "element-plus";

export default {
  name: "AdvancedSettings",
  emits: ["dirty-change", "settings-loaded", "settings-error"],
  setup(props, { emit }) {
    const pageTitle = ref("Performance & Advanced");
    const breadcrumb = ref(["System", "Advanced Settings"]);

    const defaultSettings = {
      multi_thread: false,
      batch_size: 100,
      max_attempts: 5,
      stuck_timeout_seconds: 1200,
      retry_base_delay_minutes: 30,
      max_campaigns_per_run: 100,
      max_execution_seconds: 240,
      memory_limit_percent: 45,
      email_rate_limit: 14,
      email_daily_limit: 500,
      throttle_between_emails_ms: 0,
      throttle_between_batches_ms: 0,
      enable_multithreaded_sending: true,
      multithreaded_worker_count: 4,
      multithreaded_wave_delay_seconds: 2,
      multithreaded_max_waves: 0,
      thread_lease_seconds: 600,
      thread_heartbeat_seconds: 60,
      campaign_batch_size: 50,
    };

    const form = reactive({ ...JSON.parse(JSON.stringify(defaultSettings)) });
    const isDirty = ref(false);
    const isLoading = ref(true);
    const hasError = ref(false);
    const isSaving = ref(false);
    let abortController = null;

    const checkDirty = () => {
      const dirty = JSON.stringify(form) !== JSON.stringify(defaultSettings);
      if (dirty !== isDirty.value) {
        isDirty.value = dirty;
        emit("dirty-change", dirty);
      }
    };

    watch(form, checkDirty, { deep: true });

    /* ---------- Risk color helper ---------- */
    const getRiskColor = (level) => {
      const map = {
        low: "#10b981",
        medium: "#f59e0b",
        high: "#f97316",
        critical: "#ef4444"
      };
      return map[level] || "#6b7280";
    };

    /* ---------- Rich tooltip HTML builder ---------- */
    const buildTooltip = ({ description, defaultValue, range, impact, risk, tip }) => {
      const riskColor = getRiskColor(risk);
      const riskLabel = risk ? risk.toUpperCase() : "";
      const riskBadge = risk
        ? `<div style="display:inline-block;padding:3px 9px;border-radius:4px;background:${riskColor}1a;color:${riskColor};border:1px solid ${riskColor}55;font-size:10px;font-weight:700;letter-spacing:0.6px;margin-bottom:8px;">⚠ ${riskLabel} RISK</div>`
        : "";
      return `
        <div style="max-width:360px;font-size:12px;line-height:1.55;color:#1f2937;font-family:inherit;">
          ${riskBadge}
          <div style="margin-bottom:10px;" class="ccspadvsett_tt_desc">${description}</div>
          <div style="display:grid;grid-template-columns:auto 1fr;gap:5px 14px;margin-bottom:10px;padding:9px 10px;background:#f9fafb;border-radius:5px;border:1px solid #f3f4f6;">
            <span style="color:#6b7280;font-weight:600;">Default:</span><span style="color:#111827;font-weight:700;">${defaultValue}</span>
            <span style="color:#6b7280;font-weight:600;">Range:</span><span style="color:#111827;">${range}</span>
          </div>
          <div class="ccspadvsett-tt-ipct" style="margin-bottom:8px;padding:7px 9px;background:${riskColor}12;border-left:3px solid ${riskColor};border-radius:3px;">
            <strong style="color:${riskColor};" >Impact:</strong> ${impact}
          </div>
          ${tip ? `<div style="color:#6b7280;font-style:italic;margin-top:6px;font-size:11px;"><span class="ccspadvset_tooltip">💡</span> ${tip}</div>` : ""}
        </div>
      `;
    };

    /* ---------- Per-setting tooltip content ---------- */
    const tooltips = {
      enable_multithreaded_sending: buildTooltip({
        description: "Master switch for parallel email sending. When enabled AND the host supports CLI process spawning, multiple worker processes will process the queue simultaneously.",
        defaultValue: "true (enabled)",
        range: "true / false",
        impact: "Disabling forces single-process sending — safer but dramatically slower for large campaigns. Auto-falls-back on unsupported hosts even when enabled.",
        risk: "medium",
        tip: "Verify your host allows PHP CLI / process spawning (exec(), proc_open) before enabling."
      }),
      multithreaded_worker_count: buildTooltip({
        description: "Number of parallel worker processes spawned per wave. Each worker claims and processes its own batch independently.",
        defaultValue: "4 workers",
        range: "2 – 16 (recommended 2–8 on shared hosting, 8–16 on VPS)",
        impact: "Higher = faster throughput but increases DB connections, CPU load, and API rate pressure. Too high can cause crashes, DB lock contention, or provider throttling.",
        risk: "high",
        tip: "Start with 2–4 on shared hosts. Use 8+ only on dedicated servers with verified resources."
      }),
      multithreaded_wave_delay_seconds: buildTooltip({
        description: "Pause between waves of thread workers. Gives the system breathing room between parallel batches.",
        defaultValue: "2 seconds",
        range: "0 – 30 seconds",
        impact: "Higher = gentler on server but slower overall. Lower = faster but more simultaneous load. 0 is only safe on robust dedicated servers.",
        risk: "low",
        tip: "Keep at 2–5 seconds for shared hosting. Use 0 only on dedicated hardware."
      }),
      multithreaded_max_waves: buildTooltip({
        description: "Maximum number of worker waves per cycle. 0 means unlimited — keeps launching waves until queue is empty or time/memory limits are hit.",
        defaultValue: "0 (unlimited)",
        range: "0 – 100 (0 = unlimited)",
        impact: "Setting too high on time/memory-constrained hosts can cause mid-cycle termination. Setting a low cap leaves emails unsent per cycle (more cron runs needed).",
        risk: "medium",
        tip: "Use 0 with a properly set max_execution_seconds; otherwise set 3–5 waves for tight hosts."
      }),
      thread_lease_seconds: buildTooltip({
        description: "Duration (seconds) a worker holds its claim on a batch. If the worker dies, its claims become recoverable after this period.",
        defaultValue: "600 seconds (10 min)",
        range: "60 – 3600 seconds",
        impact: "Too short: healthy workers may have their batches stolen mid-process, causing duplicates. Too long: crashed worker's emails stay stuck before recovery.",
        risk: "medium",
        tip: "Should be at least 3× your typical batch processing time."
      }),
      thread_heartbeat_seconds: buildTooltip({
        description: "How often a worker refreshes its heartbeat timestamp while processing. Used to detect dead workers for recovery.",
        defaultValue: "60 seconds",
        range: "5 – 300 seconds",
        impact: "Too short: excessive DB writes. Too long: dead workers take longer to detect, delaying recovery. MUST be less than thread_lease_seconds.",
        risk: "low",
        tip: "Keep at roughly 1/4 to 1/3 of thread_lease_seconds."
      }),
      batch_size: buildTooltip({
        description: "Number of emails fetched, sent, and processed per batch. Affects memory usage and DB round-trips.",
        defaultValue: "100 emails",
        range: "20 – 500 (recommended 100–200 for large volumes)",
        impact: "Higher = fewer DB queries but more memory per batch. Too high may exceed PHP memory_limit and crash workers. Too low creates excessive DB overhead.",
        risk: "medium",
        tip: "Use 100 for shared hosting, 200–500 for VPS/dedicated with adequate memory."
      }),
      max_attempts: buildTooltip({
        description: "Maximum retry attempts before an email is permanently marked as failed.",
        defaultValue: "5 attempts",
        range: "1 – 10",
        impact: "Higher = more chances for transient failures (DNS blips, greylisting) to eventually succeed, but more retries on truly bad emails. Lower = faster abandonment.",
        risk: "low",
        tip: "Keep at 3–5 for most use cases. Higher than 5 rarely improves delivery."
      }),
      stuck_timeout_seconds: buildTooltip({
        description: "Seconds after which a 'processing' email is considered stuck and reset to 'pending' for retry. Prevents deadlocks from crashed workers.",
        defaultValue: "1200 seconds (20 min)",
        range: "60 – 3600 seconds",
        impact: "Too short: long-running legitimate sends get reset, causing DUPLICATE emails. Too long: crashed worker's emails stay stuck before recovery, delaying delivery.",
        risk: "high",
        tip: "Should exceed your longest possible batch processing time. 1200s is a safe default."
      }),
      retry_base_delay_minutes: buildTooltip({
        description: "Base delay for exponential backoff. Retry N delay = base × N (e.g., 30, 60, 90, 120, 150 minutes for 5 retries).",
        defaultValue: "30 minutes",
        range: "1 – 180 minutes",
        impact: "Higher = gentler on receiving servers but slower recovery from transient failures. Lower = faster retries but risk of being flagged as aggressive sender / spam.",
        risk: "medium",
        tip: "30 minutes is a good balance for most providers. Avoid going below 10."
      }),
      max_campaigns_per_run: buildTooltip({
        description: "Maximum campaigns processed in a single cycle. Prevents one cycle from running indefinitely on huge account inventories.",
        defaultValue: "100 campaigns",
        range: "1 – 500",
        impact: "Higher = more campaigns processed per cron run but longer execution time. Lower = faster cycles but more cron runs needed for large volumes.",
        risk: "low",
        tip: "Keep at 50–100 for typical use. Lower if you have very large individual campaigns."
      }),
      max_execution_seconds: buildTooltip({
        description: "Soft execution time limit per cycle. Should be set to ~80% of your PHP max_execution_time. 0 = no enforced limit.",
        defaultValue: "240 seconds (4 min)",
        range: "0 – 600 seconds (0 = unlimited)",
        impact: "Too high: cron runs may overlap or hit PHP's hard fatal limit, causing partial failures. Too low: cycle ends prematurely, leaving emails unsent. 0 is dangerous on cron.",
        risk: "high",
        tip: "Check PHP max_execution_time via phpinfo() and use 80% of that value. Never 0 on shared hosting cron."
      }),
      memory_limit_percent: buildTooltip({
        description: "Memory usage threshold as a percentage of PHP's memory_limit. When exceeded, the cycle gracefully stops. 0 = disabled.",
        defaultValue: "45%",
        range: "0 – 100% (0 = disabled)",
        impact: "Too high: PHP fatal memory errors crash workers mid-batch. Too low: cycle ends prematurely with unused memory capacity. 0 is risky on shared hosting.",
        risk: "high",
        tip: "45–60% is safe. Never set 0 on shared hosting. Check PHP memory_limit and budget accordingly."
      }),
      campaign_batch_size: buildTooltip({
        description: "Campaign processing batch size for normal, recurring, and sequence campaigns. This controls how many emails are reserved and processed per campaign cycle.",
        defaultValue: "50 recipients",
        range: "10 – 200000 (recommended 50–200 on shared hosting, 200–500 on VPS/dedicated, and more for high-volume servers)",
        impact: "Higher values reduce DB round-trips and can run faster, but they can also trigger PHP timeout, memory spikes, and provider throttling. Lower values are much safer on shared hosting.",
        risk: "high",
        tip: "Keep this low on shared hosting. Increase it only when your host is reliable, has strong CPU/RAM, and cron is running consistently."
      }),
    };

    /* ---------- Slider marks ---------- */
    const memoryMarks = {
      0: "Off",
      25: "25%",
      50: "50%",
      75: "75%",
      100: "100%"
    };
    const workerMarks = {
      2: "2",
      4: "4",
      8: "8",
      12: "12",
      16: "16"
    };

    const fetchData = () => {
      if (abortController) abortController.abort();
      abortController = new AbortController();
      isLoading.value = true;
      hasError.value = false;

      const formData = new FormData();
      formData.append('action', 'ccspmailer_central_settings');
      formData.append('admin_settings_action', 'system_get_advanced_info');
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
        emit("settings-loaded", { module: "Advanced" });
      });
    };

    const saveSettings = () => {
      isSaving.value = true;
      const formData = new FormData();
      formData.append('action', 'ccspmailer_central_settings');
      formData.append('admin_settings_action', 'system_save_advanced_info');
      formData.append('nonce', window.ccspmailer_admin?.nonce || 'dummy_nonce');
      formData.append('advanced_info', JSON.stringify(form));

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

    onMounted(() => fetchData());
    onBeforeUnmount(() => { if (abortController) abortController.abort(); });

    return {
      pageTitle, breadcrumb, form, isDirty, isLoading, hasError, isSaving,
      fetchData, saveSettings, resetSettings,
      tooltips, memoryMarks, workerMarks
    };
  },

  template: `
    <div class="adv_wrapper">
      <div class="adv_page-header">
        <div class="adv_header-left">
          <div class="adv_breadcrumb">
            <i class="fas fa-folder"></i>
            <span v-for="(crumb, index) in breadcrumb" :key="index">
              <span class="adv_breadcrumb-separator">/</span>
              <span :class="{ 'adv_breadcrumb-active': index === breadcrumb.length - 1 }">{{ crumb }}</span>
            </span>
          </div>
          <h2 class="adv_page-title">{{ pageTitle }}</h2>
        </div>
        <div class="adv_header-right">
          <el-button @click="resetSettings" :disabled="!isDirty" size="default">
            <i class="fas fa-undo"></i> Reset
          </el-button>
          <el-button type="success" @click="saveSettings" :loading="isSaving" :disabled="!isDirty" size="default">
            <i class="fas fa-save"></i> Save Changes
          </el-button>
        </div>
      </div>

      <div class="adv_form-content" v-if="!isLoading && !hasError">

        <!-- Warning Banner -->
        <div class="adv_warning-banner">
          <div class="adv_warning-icon"><i class="fas fa-exclamation-circle"></i></div>
          <div class="adv_warning-content">
            <strong>Critical System Settings:</strong>
            These values directly control queue processing, multi-threading, and execution limits.
            Incorrect values can cause email bounces, server crashes, or duplicate sends.
            Hover the <i class="fas fa-info-circle adv_inline-icon"></i> icon next to each field for detailed guidance, defaults, and risk assessment.
          </div>
        </div>

        <!-- Live Stats Bar -->
        <div class="adv_stats-bar adv_stats-bar--2col">
          <div class="adv_stat">
            <span class="adv_stat-label">Threading</span>
            <span class="adv_stat-value" :class="{ 'adv_stat-on': form.enable_multithreaded_sending, 'adv_stat-off': !form.enable_multithreaded_sending }">
              {{ form.enable_multithreaded_sending ? 'ENABLED' : 'OFF' }}
            </span>
          </div>
          <div class="adv_stat">
            <span class="adv_stat-label">Save State</span>
            <span class="adv_stat-value" :class="{ 'adv_stat-warn': isDirty, 'adv_stat-on': !isDirty }">
              {{ isDirty ? 'UNSAVED' : 'SAVED' }}
            </span>
          </div>
        </div>

        <!-- ===== Card 1: Multi-Threaded Sending ===== -->
        <div class="adv_card adv_card--threading">
          <div class="adv_card-header">
            <div class="adv_card-header-left">
              <span class="adv_card-icon"><i class="fas fa-layer-group"></i></span>
              <div>
                <div class="adv_card-title">Multi-Threaded Sending</div>
                <div class="adv_card-subtitle">Parallel worker processes for high-throughput queue processing</div>
              </div>
            </div>
            <span class="adv_risk-badge adv_risk-badge--high">HIGH IMPACT</span>
          </div>
          <div class="adv_card-body">

            <!-- Master Toggle -->
            <div class="adv_toggle-block">
              <div class="adv_toggle-info">
                <el-tooltip placement="top" effect="light" :show-after="200" :enterable="true">
                  <template #content>
                    <span v-html="tooltips.enable_multithreaded_sending"></span>
                  </template>
                  <label class="adv_form-label">
                    Enable Multi-threaded Email Sending
                    <i class="fas fa-info-circle adv_info-icon"></i>
                  </label>
                </el-tooltip>
                <p class="adv_help-text">Sends emails in parallel batches when the host supports it.</p>
              </div>
              <el-switch v-model="form.enable_multithreaded_sending" active-text="ON" inactive-text="OFF" inline-prompt />
            </div>

            <!-- Thread sub-settings -->
            <div class="adv_sub-settings" :class="{ 'adv_sub-settings--disabled': !form.enable_multithreaded_sending }">
              <div class="adv_sub-title"><i class="fas fa-cogs"></i> Thread Worker Configuration</div>

              <div class="adv_grid adv_grid--2">

                <!-- Worker Count - Slider -->
                <div class="adv_form-group adv_form-group--full">
                  <el-tooltip placement="top" effect="light" :show-after="200" :enterable="true">
                    <template #content>
                      <span v-html="tooltips.multithreaded_worker_count"></span>
                    </template>
                    <label class="adv_form-label">
                      Thread Worker Count
                      <i class="fas fa-info-circle adv_info-icon"></i>
                    </label>
                  </el-tooltip>
                  <div class="adv_slider-group">
                    <el-slider v-model="form.multithreaded_worker_count" :min="2" :max="16" :marks="workerMarks" />
                    <div class="adv_slider-value">{{ form.multithreaded_worker_count }} <small>workers</small></div>
                  </div>
                  <p class="adv_help-text">Parallel processes spawned per wave. Higher = faster but more resource-intensive.</p>
                </div>

                <div class="adv_form-group">
                  <el-tooltip placement="top" effect="light" :show-after="200" :enterable="true">
                    <template #content>
                      <span v-html="tooltips.multithreaded_wave_delay_seconds"></span>
                    </template>
                    <label class="adv_form-label">
                      Thread Wave Delay (seconds)
                      <i class="fas fa-info-circle adv_info-icon"></i>
                    </label>
                  </el-tooltip>
                  <el-input-number v-model="form.multithreaded_wave_delay_seconds" :min="0" :max="30" controls-position="right" class="adv_input-full" />
                  <p class="adv_help-text">Pause between worker waves.</p>
                </div>

                <div class="adv_form-group">
                  <el-tooltip placement="top" effect="light" :show-after="200" :enterable="true">
                    <template #content>
                      <span v-html="tooltips.multithreaded_max_waves"></span>
                    </template>
                    <label class="adv_form-label">
                      Thread Max Waves
                      <i class="fas fa-info-circle adv_info-icon"></i>
                    </label>
                  </el-tooltip>
                  <el-input-number v-model="form.multithreaded_max_waves" :min="0" :max="100" controls-position="right" class="adv_input-full" />
                  <p class="adv_help-text">0 = unlimited until queue empty or limits hit.</p>
                </div>

                <div class="adv_form-group">
                  <el-tooltip placement="top" effect="light" :show-after="200" :enterable="true">
                    <template #content>
                      <span v-html="tooltips.thread_lease_seconds"></span>
                    </template>
                    <label class="adv_form-label">
                      Thread Lease Seconds
                      <i class="fas fa-info-circle adv_info-icon"></i>
                    </label>
                  </el-tooltip>
                  <el-input-number v-model="form.thread_lease_seconds" :min="60" :max="3600" :step="60" controls-position="right" class="adv_input-full" />
                  <p class="adv_help-text">Claim hold time before crashed-worker recovery.</p>
                </div>

                <div class="adv_form-group">
                  <el-tooltip placement="top" effect="light" :show-after="200" :enterable="true">
                    <template #content>
                      <span v-html="tooltips.thread_heartbeat_seconds"></span>
                    </template>
                    <label class="adv_form-label">
                      Thread Heartbeat Seconds
                      <i class="fas fa-info-circle adv_info-icon"></i>
                    </label>
                  </el-tooltip>
                  <el-input-number v-model="form.thread_heartbeat_seconds" :min="5" :max="300" :step="5" controls-position="right" class="adv_input-full" />
                  <p class="adv_help-text">Worker liveness check interval. Must be &lt; lease.</p>
                </div>

              </div>
            </div>

          </div>
        </div>

        <!-- ===== Card 2: Queue & Execution ===== -->
        <div class="adv_card adv_card--queue">
          <div class="adv_card-header">
            <div class="adv_card-header-left">
              <span class="adv_card-icon"><i class="fas fa-tasks"></i></span>
              <div>
                <div class="adv_card-title">Queue Processing & Execution</div>
                <div class="adv_card-subtitle">Batch sizing, retries, timeouts, and resource limits</div>
              </div>
            </div>
            <span class="adv_risk-badge adv_risk-badge--medium">MEDIUM IMPACT</span>
          </div>
          <div class="adv_card-body">
            <div class="adv_grid adv_grid--2">

              <div class="adv_form-group">
                <el-tooltip placement="top" effect="light" :show-after="200" :enterable="true">
                  <template #content><span v-html="tooltips.batch_size"></span></template>
                  <label class="adv_form-label">Batch Size <i class="fas fa-info-circle adv_info-icon"></i></label>
                </el-tooltip>
                <el-input-number v-model="form.batch_size" :min="1" :max="500" :step="10" controls-position="right" class="adv_input-full" />
                <p class="adv_help-text">Emails fetched, sent, and processed per batch.</p>
              </div>

              <div class="adv_form-group">
                <el-tooltip placement="top" effect="light" :show-after="200" :enterable="true">
                  <template #content><span v-html="tooltips.max_attempts"></span></template>
                  <label class="adv_form-label">Max Attempts <i class="fas fa-info-circle adv_info-icon"></i></label>
                </el-tooltip>
                <el-input-number v-model="form.max_attempts" :min="1" :max="10" controls-position="right" class="adv_input-full" />
                <p class="adv_help-text">Retries before an email is permanently failed.</p>
              </div>

              <div class="adv_form-group">
                <el-tooltip placement="top" effect="light" :show-after="200" :enterable="true">
                  <template #content><span v-html="tooltips.stuck_timeout_seconds"></span></template>
                  <label class="adv_form-label">Stuck Timeout (seconds) <i class="fas fa-info-circle adv_info-icon"></i></label>
                </el-tooltip>
                <el-input-number v-model="form.stuck_timeout_seconds" :min="60" :max="3600" :step="60" controls-position="right" class="adv_input-full" />
                <p class="adv_help-text">Reset threshold for stuck 'processing' emails.</p>
              </div>

              <div class="adv_form-group">
                <el-tooltip placement="top" effect="light" :show-after="200" :enterable="true">
                  <template #content><span v-html="tooltips.retry_base_delay_minutes"></span></template>
                  <label class="adv_form-label">Retry Base Delay (minutes) <i class="fas fa-info-circle adv_info-icon"></i></label>
                </el-tooltip>
                <el-input-number v-model="form.retry_base_delay_minutes" :min="1" :max="180" :step="5" controls-position="right" class="adv_input-full" />
                <p class="adv_help-text">Exponential backoff base. Retry N delay = base × N.</p>
              </div>

              <div class="adv_form-group">
                <el-tooltip placement="top" effect="light" :show-after="200" :enterable="true">
                  <template #content><span v-html="tooltips.max_campaigns_per_run"></span></template>
                  <label class="adv_form-label">Max Campaigns per Run <i class="fas fa-info-circle adv_info-icon"></i></label>
                </el-tooltip>
                <el-input-number v-model="form.max_campaigns_per_run" :min="1" :max="500" :step="10" controls-position="right" class="adv_input-full" />
                <p class="adv_help-text">Cap on campaigns processed per cycle.</p>
              </div>

              <div class="adv_form-group">
                <el-tooltip placement="top" effect="light" :show-after="200" :enterable="true">
                  <template #content><span v-html="tooltips.max_execution_seconds"></span></template>
                  <label class="adv_form-label">Max Execution Time (seconds) <i class="fas fa-info-circle adv_info-icon"></i></label>
                </el-tooltip>
                <el-input-number v-model="form.max_execution_seconds" :min="0" :max="600" :step="10" controls-position="right" class="adv_input-full" />
                <p class="adv_help-text">Soft cycle limit. 0 = no limit (risky on cron).</p>
              </div>

              <!-- Memory Limit - Slider -->
              <div class="adv_form-group adv_form-group--full">
                <el-tooltip placement="top" effect="light" :show-after="200" :enterable="true">
                  <template #content><span v-html="tooltips.memory_limit_percent"></span></template>
                  <label class="adv_form-label">Memory Limit % <i class="fas fa-info-circle adv_info-icon"></i></label>
                </el-tooltip>
                <div class="adv_slider-group">
                  <el-slider v-model="form.memory_limit_percent" :min="0" :max="100" :marks="memoryMarks" />
                  <div class="adv_slider-value" :class="{ 'adv_slider-value--danger': form.memory_limit_percent === 0, 'adv_slider-value--warn': form.memory_limit_percent > 75 }">
                    {{ form.memory_limit_percent }}%
                    <small>{{ form.memory_limit_percent === 0 ? 'OFF (risky)' : 'of PHP limit' }}</small>
                  </div>
                </div>
                <p class="adv_help-text">Cycle stops gracefully when this threshold is reached. 0 disables the check.</p>
              </div>

            </div>
          </div>
        </div>


        <!-- ===== Card 3: Campaign Processing Capacity ===== -->
        <div class="adv_card adv_card--campaign">
          <div class="adv_card-header">
            <div class="adv_card-header-left">
              <span class="adv_card-icon"><i class="fas fa-bolt"></i></span>
              <div>
                <div class="adv_card-title">Campaign Processing Capacity</div>
                <div class="adv_card-subtitle">Normal, recurring, and sequence campaign batch size</div>
              </div>
            </div>
            <span class="adv_risk-badge adv_risk-badge--high">HIGH IMPACT</span>
          </div>

          <div class="adv_card-body">
            <div class="adv_grid adv_grid--2">

              <div class="adv_form-group adv_form-group--full">
                <el-tooltip placement="top" effect="light" :show-after="200" :enterable="true">
                  <template #content>
                    <span v-html="tooltips.campaign_batch_size"></span>
                  </template>
                  <label class="adv_form-label">
                    Campaign Batch Size
                    <i class="fas fa-info-circle adv_info-icon"></i>
                  </label>
                </el-tooltip>

                <el-input-number
                  v-model="form.campaign_batch_size"
                  :min="10"
                  :max="200000"
                  :step="10"
                  controls-position="right"
                  class="adv_input-half"
                />

                <p class="adv_help-text">
                  Controls how many emails are processed per campaign cycle for normal, recurring, and sequence campaigns.
                  Keep it low on shared hosting and only increase it on a reliable, high-power server.
                </p>
              </div>

            </div>
          </div>
        </div>




      </div>

      <div class="adv_skeleton" v-if="isLoading">
        <el-skeleton :rows="8" animated />
      </div>

      <div class="adv_error-state" v-if="hasError">
        <i class="fas fa-exclamation-triangle"></i>
        <h3>Failed to Load Settings</h3>
        <p>An error occurred while fetching your advanced settings. Please try again.</p>
        <el-button type="primary" @click="fetchData">Retry</el-button>
      </div>
    </div>
  `
};