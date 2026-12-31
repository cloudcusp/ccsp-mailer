import {
  createApp,
  ref,
  reactive,
  computed,
  onMounted,
  onBeforeUnmount,
  watch,
  nextTick,
  defineAsyncComponent,
  onErrorCaptured,
} from "vue";
import ElementPlus, {
  ElNotification,
  ElLoading,
  ElMessage,
  ElMessageBox,
} from "element-plus";
import * as echarts from "echarts";

// ================================================================
// v8.3 FREE/PRO — ALL report components are loaded LAZILY via `loader`
// (dynamic import()). Every registry entry — free OR pro — uses a
// `loader`, never a static `component`. This means flipping a report
// between free and pro is a ONE-LINE change: just set `tier`. The
// loader stays the same; only the gating decision changes.
//
// Why this is safe on BOTH builds:
//   • Free-tier report files are built by BOTH the Free and Pro Vite
//     builds, so their `import()` always resolves.
//   • Pro-tier report files are built ONLY by the Pro Vite build. They
//     are GATED (never imported) on the Free build AND on a Pro build
//     without a valid license — so the missing file is never fetched
//     and nothing throws. (Mirrors main.js::lazyModule and the
//     Settings Center's cpsetGetAsyncComponent.)
//
// The static report imports that used to live here have been removed;
// each report is now fetched on demand via its registry `loader`.
// (Pro-only report imports stay commented out below as a reminder.)
// ================================================================

// ─── v8.3: Pro-only reports (loaded lazily; never imported when gated) ───
// import IncomingWebhookReport from "./webhooks/incomingwh.js";          // tier: "pro"
// import OutgoingWebhookReport from "./webhooks/outgoingwh.js";          // tier: "pro"
// import { OverviewTab, ActivityTab, ErrorsTab, ExecutionTab, StepsTab }
//   from "../automation/analytics/overall.js";                           // tier: "pro"
// ───────────────────────────────────────────────────────────────────

// Async dynamic loading kept for compatibility (unused by the registry,
// which now resolves every report through its own `loader`).
const SalesOverviewReport = defineAsyncComponent({
  loader: () => import("./overview/overviewreport.js"),
  loadingComponent: {
    template:
      '<div class="ccsprpt_loading-placeholder"><i class="fas fa-spinner fa-spin"></i> Loading Report...</div>',
  },
  errorComponent: {
    template:
      '<div class="ccsprpt_error-placeholder">Failed to load report component.</div>',
  },
  delay: 200,
  timeout: 10000,
});

/* ================================================================
 * v8.3 FREE/PRO GATING (Reports Center)
 * ----------------------------------------------------------------
 * Mirrors the Settings Center's cpset* gating engine (which itself
 * mirrors the SPA's free/pro segregation: main.js::isModuleGated /
 * lazyModule / FreeProFallback and class-ccsp-spa.php). All symbols
 * use the `ccsprpt` / `Ccsprpt` prefix so they never collide with the
 * Settings Center's `cpset` symbols or the SPA's `ccsp` symbols.
 *
 * The SPA exposes its load state on window.CCSP_MAILER_SPA. We read
 * that single global here so the Reports Center behaves identically
 * to the SPA nav and the Settings Center:
 *
 *   • Pro build + valid license (freePro.hasProAccess === true)
 *       → NOTHING is gated. Every report (including pro-only ones)
 *         loads its real component normally.
 *   • Pro build + invalid/unactivated license (hasProAccess === false)
 *       → Pro-tier reports (`tier: "pro"`) are GATED and show the
 *         CcsprptFreeProFallback card with an "Activate License" button
 *         that opens the in-app license page. Free reports still load.
 *   • Free build (freePro.isProBuild === false)
 *       → Any registry entry with `tier: "pro"` is GATED. Its real
 *         JS/CSS may be absent from the free Vite build, so we MUST
 *         NOT import it. We render the CcsprptFreeProFallback upgrade
 *         card instead (the import() is never attempted).
 *       → Reports with `tier: "free"` (the default) always load
 *         normally in both builds.
 *
 * Every registry entry carries a `tier: "free" | "pro"` field. To
 * flip a report, just change its tier — no other wiring is needed
 * (every entry already has a `loader`, so no component/loader swap).
 * A missing `tier` is treated as `"free"` (safe default).
 *
 * The fallback content has a `default` plus report-group-specific
 * entries (automation / webhooks). If a report has its own fallback it
 * is shown; otherwise the default fallback is shown. Page-specific
 * content from the SPA (window.CCSP_MAILER_SPA.freePro.fallbacks
 * [<moduleKey>]) is merged over our built-in defaults, so the PHP
 * side can override copy via the `ccsp_spa_freepro_fallbacks` filter
 * without touching JS.
 * ================================================================ */

const CCSPRPT_RAW =
  typeof window !== "undefined" && window.CCSP_MAILER_SPA
    ? window.CCSP_MAILER_SPA
    : {};

// Pro build = true on the Pro Vite build (CCSP_MAILER_ISPRO).
function ccsprptIsProBuild() {
  return !!(CCSPRPT_RAW.freePro && CCSPRPT_RAW.freePro.isProBuild);
}

// "Active Pro" = Pro build AND a valid license. Drives whether a
// pro-tier report is gated (false here → gated) and whether the
// fallback CTA says "Upgrade to Pro" (free build) or "Activate
// License" (pro build + invalid license).
function ccsprptHasProAccess() {
  return !!(CCSPRPT_RAW.freePro && CCSPRPT_RAW.freePro.hasProAccess);
}

/* ================================================================
 * MANUAL UPGRADE LINK
 * ----------------------------------------------------------------
 * Paste your "Upgrade to Pro" / pricing URL here. This is the link
 * the fallback card opens on the FREE build (the "Upgrade to Pro"
 * button). Leave as "#" to fall back to the SPA's in-app license
 * page when one is available. On a PRO build with an invalid /
 * unactivated license the CTA always opens the in-app license page
 * ("Activate License") regardless of this value.
 * ================================================================ */
const CCSPRPT_UPGRADE_URL = "#"; // ← replace with your upgrade/pricing URL

// "Upgrade to Pro" link — used on the FREE build. Honors the manual
// CCSPRPT_UPGRADE_URL first, then falls back to the SPA license page.
function ccsprptGetUpgradeUrl() {
  if (CCSPRPT_UPGRADE_URL && CCSPRPT_UPGRADE_URL !== "#") {
    return CCSPRPT_UPGRADE_URL;
  }
  const fp = CCSPRPT_RAW.freePro || {};
  if (fp.licensePageUrl) return fp.licensePageUrl;
  const lic = CCSPRPT_RAW.license || {};
  if (lic.pageUrl) return lic.pageUrl;
  return "#";
}

// "Activate License" link — used on a PRO build with an invalid /
// unactivated license. Always prefers the in-app license page, then
// falls back to the manual upgrade URL.
function ccsprptGetActivateUrl() {
  const fp = CCSPRPT_RAW.freePro || {};
  if (fp.licensePageUrl) return fp.licensePageUrl;
  const lic = CCSPRPT_RAW.license || {};
  if (lic.pageUrl) return lic.pageUrl;
  if (CCSPRPT_UPGRADE_URL && CCSPRPT_UPGRADE_URL !== "#") {
    return CCSPRPT_UPGRADE_URL;
  }
  return "#";
}

// Where the "Back to Dashboard" button should land when no router is
// available (e.g. the legacy standalone mount). The SPA app root is
// admin.php?page=ccsp-mailer-app and its dashboard route is #/ —
// built from wpAdminUrl exactly like class-ccsp-spa.php builds the
// license URL. Override the slug via CCSPRPT_RAW.appSlug if needed.
function ccsprptGetDashboardUrl() {
  const raw = CCSPRPT_RAW || {};
  if (raw.dashboardUrl) return raw.dashboardUrl;
  if (raw.appUrl) return raw.appUrl;
  const wpAdminUrl = raw.wpAdminUrl || "";
  if (wpAdminUrl) {
    const slug = raw.appSlug || "ccsp-mailer-app";
    return wpAdminUrl + "admin.php?page=" + slug + "#/";
  }
  return "";
}

// Map a Reports Center report id → the fallback content key (and the
// SPA module key whose per-page fallback content lives in
// window.CCSP_MAILER_SPA.freePro.fallbacks).
const CCSPRPT_FALLBACK_MODULE_MAP = {
  "automation-overall-analytics": "automation",
  "automation-activitytab": "automation",
  "automation-errorstab": "automation",
  "automation-executiontab": "automation",
  "automation-stepstab": "automation",
  "incoming-webhook": "webhooks",
  "outgoing-webhook": "webhooks",
};

// Built-in fallback copy (used when the SPA did not ship one for the
// report, or when running outside the SPA entirely). Shape matches the
// SPA fallback object: { title, headline, description, bullets, icon }.
// The `default` entry is shown for any gated report that has no
// group-specific entry of its own.
const CCSPRPT_BUILTIN_FALLBACKS = {
  default: {
    icon: "fa-lock",
    headline: "This report is part of CloudCusp Mailer Pro",
    description:
      "Upgrade to Pro to unlock this report along with advanced automation analytics, webhook integrations, and detailed insights.",
    bullets: [
      "Advanced automation analytics & execution tracking",
      "Webhook delivery, payload and error monitoring",
      "Step-by-step automation breakdowns",
      "Priority support and regular updates",
    ],
  },
  automation: {
    icon: "fa-project-diagram",
    headline: "Automation Analytics — a Pro feature",
    description:
      "Track automation runs, activity, errors, execution times and step-level breakdowns. Upgrade to Pro to unlock the full automation analytics suite.",
    bullets: [
      "Overview of automation runs and success rates",
      "Per-activity execution timelines",
      "Error tracking with retry insights",
      "Step-by-step execution breakdowns",
    ],
  },
  webhooks: {
    icon: "fa-plug",
    headline: "Webhook Analytics — a Pro feature",
    description:
      "Monitor incoming and outgoing webhook delivery, payloads, response codes and retries. Upgrade to Pro to unlock webhook analytics.",
    bullets: [
      "Incoming webhook delivery logs",
      "Outgoing webhook response tracking",
      "Payload inspection and retries",
      "Error and timeout monitoring",
    ],
  },
};

// Resolve the fallback content for a report id.
// Group-specific content wins over `default`; within each, builtin
// defaults are merged first then SPA-supplied (remote) overrides win.
// If a report has NO specific entry at all, only `default` is used.
function ccsprptGetFallbackContent(reportId) {
  const fp = CCSPRPT_RAW.freePro || {};
  const remote = fp.fallbacks || {};
  const moduleKey = CCSPRPT_FALLBACK_MODULE_MAP[reportId] || "default";
  const hasSpecific = !!(
    CCSPRPT_BUILTIN_FALLBACKS[moduleKey] || remote[moduleKey]
  );
  const resolvedKey = hasSpecific ? moduleKey : "default";
  const builtinDef = CCSPRPT_BUILTIN_FALLBACKS.default || {};
  const builtinSpec = CCSPRPT_BUILTIN_FALLBACKS[resolvedKey] || {};
  return Object.assign(
    { key: resolvedKey },
    builtinDef,
    builtinSpec,
    remote.default || {},
    remote[resolvedKey] || {},
  );
}

// The single gating decision for a registry entry.
//   • tier !== "pro" (default "free") → never gated (loads everywhere)
//   • tier === "pro" + hasProAccess() → not gated (loads normally)
//   • tier === "pro" + no Pro access  → GATED (render fallback, never import)
//     (Free build, OR Pro build with an invalid/unactivated license)
function ccsprptIsReportGated(rep) {
  if (!rep) return false;
  if ((rep.tier || "free") !== "pro") return false;
  // Pro-tier report: gated whenever the user lacks Pro access — on the
  // Free build OR on a Pro build without a valid license. In both
  // cases the CcsprptFreeProFallback card is shown (its CTA says
  // "Upgrade to Pro" on Free builds and "Activate License" on Pro
  // builds without a valid license). The real Pro JS is never
  // imported while access is missing.
  if (ccsprptHasProAccess()) return false;
  return true;
}

// Cache of defineAsyncComponent wrappers for reports. All registry
// entries use a loader now (free + pro). Only ever consulted when the
// report is NOT gated, so the file is guaranteed to exist when
// import() runs (pro report files exist on the Pro build; free report
// files exist on both builds).
const ccsprptAsyncComponentCache = Object.create(null);

function ccsprptGetAsyncComponent(rep) {
  if (!rep || typeof rep.loader !== "function") return null;
  if (ccsprptAsyncComponentCache[rep.id]) return ccsprptAsyncComponentCache[rep.id];
  const asyncComp = defineAsyncComponent({
    loader: rep.loader,
    loadingComponent: {
      template:
        '<div class="ccsprpt_loading-placeholder"><i class="fas fa-spinner fa-spin"></i> Loading Report...</div>',
    },
    errorComponent: {
      template:
        '<div class="ccsprpt_error-placeholder"><i class="fas fa-exclamation-triangle"></i> Failed to load this report.</div>',
    },
    delay: 200,
    timeout: 30000,
  });
  ccsprptAsyncComponentCache[rep.id] = asyncComp;
  return asyncComp;
}

// The fallback component — a beautiful upgrade card rendered in place
// of a gated report. Mirrors the Settings Center's CpsetFreeProFallback
// (and the SPA's FreeProFallback) but as a single prop-driven component
// with the `ccsprpt` prefix. Includes a router-aware "Back to Dashboard"
// button that falls back to a URL when no Vue Router is available
// (legacy standalone mount).
const CcsprptFreeProFallback = {
  name: "CcsprptFreeProFallback",
  props: {
    reportId: { type: String, default: "" },
    title: { type: String, default: "" },
    icon: { type: String, default: "fa-chart-bar" },
  },
  computed: {
    fallback() {
      return ccsprptGetFallbackContent(this.reportId);
    },
    displayIcon() {
      return this.fallback.icon || this.icon || "fa-lock";
    },
    moduleTitle() {
      return this.title || this.fallback.title || "Pro Report";
    },
    headline() {
      return (
        this.fallback.headline ||
        "This report is part of CloudCusp Mailer Pro"
      );
    },
    description() {
      return (
        this.fallback.description ||
        "Upgrade to Pro to unlock this report."
      );
    },
    bullets() {
      return Array.isArray(this.fallback.bullets) ? this.fallback.bullets : [];
    },
    upgradeHref() {
      // Pro build + invalid license → in-app license page (Activate).
      // Free build → manual upgrade link (Upgrade to Pro).
      if (ccsprptIsProBuild() && !ccsprptHasProAccess()) {
        return ccsprptGetActivateUrl();
      }
      return ccsprptGetUpgradeUrl();
    },
    upgradeLabel() {
      // Pro build + invalid license → "Activate". Free build → "Upgrade".
      if (ccsprptIsProBuild() && !ccsprptHasProAccess()) {
        return "Activate License";
      }
      return "Upgrade to Pro";
    },
    badgeLabel() {
      return "Pro";
    },
    footnote() {
      return ccsprptIsProBuild() && !ccsprptHasProAccess()
        ? "Activate your license to unlock this report."
        : "The free build does not include this report. Upgrade to Pro to access it.";
    },
  },
  methods: {
    goUpgrade() {
      const href = this.upgradeHref;
      if (href && href !== "#") {
        window.location.href = href;
      }
    },
    // Router-aware: if we're mounted inside the SPA (router plugin
    // installed on the app), navigate in-app to the dashboard route.
    // Otherwise fall back to a full URL load.
    goDashboard() {
      try {
        if (this.$router && typeof this.$router.push === "function") {
          this.$router.push({ name: "dashboard" }).catch(function () {
            /* swallow duplicate-nav rejection */
          });
          return;
        }
      } catch (e) {
        /* swallow — fall through to URL load */
      }
      const url = ccsprptGetDashboardUrl();
      if (url) {
        window.location.href = url;
      }
    },
  },
  template: `
    <div class="ccsprpt-freepro-fallback">
      <div class="ccsprpt-freepro-fallback__glow"></div>
      <div class="ccsprpt-freepro-fallback__card">
        <div class="ccsprpt-freepro-fallback__header">
          <div class="ccsprpt-freepro-fallback__icon">
            <i :class="['fas', displayIcon]"></i>
          </div>
          <span class="ccsprpt-freepro-fallback__badge">{{ badgeLabel }}</span>
        </div>
        <div class="ccsprpt-freepro-fallback__module">{{ moduleTitle }}</div>
        <h2 class="ccsprpt-freepro-fallback__headline">{{ headline }}</h2>
        <p class="ccsprpt-freepro-fallback__desc">{{ description }}</p>
        <ul v-if="bullets.length" class="ccsprpt-freepro-fallback__bullets">
          <li
            v-for="(b, i) in bullets"
            :key="i"
            class="ccsprpt-freepro-fallback__bullet"
          >
            <span class="ccsprpt-freepro-fallback__bullet-icon">
              <i class="fas fa-check"></i>
            </span>
            <span class="ccsprpt-freepro-fallback__bullet-text">{{ b }}</span>
          </li>
        </ul>
        <div class="ccsprpt-freepro-fallback__actions">
          <button class="ccsprpt-freepro-fallback__cta" @click="goUpgrade">
            <i class="fas fa-crown"></i>
            <span>{{ upgradeLabel }}</span>
          </button>
          <button class="ccsprpt-freepro-fallback__back" @click="goDashboard">
            <i class="fas fa-arrow-left"></i>
            <span>Back to Dashboard</span>
          </button>
        </div>
        <p class="ccsprpt-freepro-fallback__footnote">{{ footnote }}</p>
      </div>
    </div>
  `,
};

/**
 * Centralized Report Registry
 * Single source of truth for all reports.
 *
 * v8.3: every entry now carries `tier: "free" | "pro"` and a `loader`
 * (dynamic import). Pro-tier reports (Automation + Webhooks here) are
 * gated on the Free build AND on a Pro build without a valid license —
 * their loader is never called when gated, so a missing pro file on the
 * Free build cannot throw. To gate another report, just set its tier to
 * "pro"; nothing else needs to change.
 */
const reportRegistry = reactive([
  {
    id: "overview",
    title: "Overview",
    category: "Dashboard",
    icon: "fas fa-tachometer-alt",
    tier: "free",
    loader: () => import("./overview/overviewreport.js").then((m) => m.default),
    permissions: ["view_reports"],
    badge: null,
    sortOrder: 0,
    enabled: false,
    version: "1.0.0",
  },
  {
    id: "activity-log",
    title: "Activity Log",
    category: "Dashboard",
    icon: "fas fa-clipboard-list",
    tier: "free",
    loader: () => import("./activitylog/activitylogreport.js").then((m) => m.default),
    permissions: ["view_reports"],
    badge: null,
    sortOrder: 1,
    enabled: true,
    version: "1.0.0",
  },
  {
    id: "subscribers",
    title: "Subscribers",
    category: "Contacts",
    icon: "fas fa-users",
    tier: "free",
    loader: () => import("./subscriber/subscriberreport.js").then((m) => m.default),
    permissions: ["view_reports"],
    badge: null,
    sortOrder: 1,
    enabled: true,
    version: "1.0.0",
  },
  {
    id: "Push-devices",
    title: "Push Devices",
    category: "Contacts",
    icon: "fas fa-mobile-alt",
    tier: "pro",
    loader: () => import("../pushnotify/devices/devices.js").then((m) => m.default),
    permissions: ["view_reports", "view_push_notifications"],
    badge: "Pro",
    sortOrder: 2,
    enabled: true,
    version: "1.0.0",
  },
  {
    id: "Smartlink Analytics",
    title: "Smartlink Analytics",
    category: "Reports",
    icon: "fas fa-link",
    tier: "pro",
    loader: () => import("./smartlink/smartlinkanalytics.js").then((m) => m.default),
    permissions: ["view_reports"],
    badge: "Pro",
    sortOrder: 1,
    enabled: true,
    version: "1.0.0",
  },
  {
    id: "emails",
    title: "Emails",
    category: "Reports",
    icon: "fas fa-envelope",
    tier: "free",
    loader: () => import("./email/emailreport.js").then((m) => m.default),
    permissions: ["view_reports"],
    badge: null,
    sortOrder: 2,
    enabled: true,
    version: "1.0.0",
  },
  {
    id: "push-analytics",
    title: "Push Analytics",
    category: "Reports",
    icon: "fas fa-bell",
    tier: "pro",
    loader: () => import("../pushnotify/analytics/analytics.js").then((m) => m.default),
    permissions: ["view_reports", "view_push_notifications"],
    badge: "Pro",
    sortOrder: 3,
    enabled: true,
    version: "1.0.0",
  },
  {
    id: "database",
    title: "Database",
    category: "Reports",
    icon: "fas fa-database",
    tier: "free",
    loader: () => import("./database/dbreport.js").then((m) => m.default),
    permissions: ["view_reports"],
    badge: null,
    sortOrder: 4,
    enabled: true,
    version: "1.0.0",
  },
  {
    id: "system",
    title: "System",
    category: "Reports",
    icon: "fas fa-server",
    tier: "free",
    loader: () => import("./database/systemreport.js").then((m) => m.default),
    permissions: ["view_reports"],
    badge: null,
    sortOrder: 5,
    enabled: true,
    version: "1.0.0",
  },
  {
    // v8.3: Pro-only report. Loaded lazily via `loader` so its JS is
    // never fetched on the Free build (where the file is absent).
    // On the Free build — OR on a Pro build without a valid license —
    // the CcsprptFreeProFallback card is shown.
    id: "incoming-webhook",
    title: "Incoming Webhook",
    category: "Webhooks",
    icon: "fas fa-satellite-dish",
    tier: "pro",
    loader: () => import("./webhooks/incomingwh.js").then((m) => m.default),
    permissions: ["view_reports", "view_integrations"],
    badge: "Pro",
    sortOrder: 1,
    enabled: true,
    version: "1.0.0",
  },
  {
    // v8.3: Pro-only report. Loaded lazily via `loader`.
    id: "outgoing-webhook",
    title: "Outgoing Webhook",
    category: "Webhooks",
    icon: "fas fa-plug",
    tier: "pro",
    loader: () => import("./webhooks/outgoingwh.js").then((m) => m.default),
    permissions: ["view_reports", "view_integrations"],
    badge: "Pro",
    sortOrder: 2,
    enabled: true,
    version: "1.0.0",
  },
  {
    // v8.3: Pro-only report. Loaded lazily via `loader`.
    id: "automation-overall-analytics",
    title: "Overview",
    category: "Automation",
    icon: "fas fa-chart-bar",
    tier: "pro",
    loader: () => import("../automation/analytics/overall.js").then((m) => m.OverviewTab),
    permissions: ["view_reports", "view_automation"],
    badge: "Pro",
    sortOrder: 1,
    enabled: true,
    version: "1.0.0",
  },
  {
    // v8.3: Pro-only report. Loaded lazily via `loader`.
    id: "automation-activitytab",
    title: "Activity",
    category: "Automation",
    icon: "fas fa-project-diagram",
    tier: "pro",
    loader: () => import("../automation/analytics/overall.js").then((m) => m.ActivityTab),
    permissions: ["view_reports", "view_automation"],
    badge: "Pro",
    sortOrder: 2,
    enabled: true,
    version: "1.0.0",
  },
  {
    // v8.3: Pro-only report. Loaded lazily via `loader`.
    id: "automation-errorstab",
    title: "Errors",
    category: "Automation",
    icon: "fas fa-bug",
    tier: "pro",
    loader: () => import("../automation/analytics/overall.js").then((m) => m.ErrorsTab),
    permissions: ["view_reports", "view_automation"],
    badge: "Pro",
    sortOrder: 3,
    enabled: true,
    version: "1.0.0",
  },
  {
    // v8.3: Pro-only report. Loaded lazily via `loader`.
    id: "automation-executiontab",
    title: "Execution",
    category: "Automation",
    icon: "fas fa-play",
    tier: "pro",
    loader: () => import("../automation/analytics/overall.js").then((m) => m.ExecutionTab),
    permissions: ["view_reports", "view_automation"],
    badge: "Pro",
    sortOrder: 4,
    enabled: true,
    version: "1.0.0",
  },
  {
    // v8.3: Pro-only report. Loaded lazily via `loader`.
    id: "automation-stepstab",
    title: "Steps",
    category: "Automation",
    icon: "fas fa-list-ol",
    tier: "pro",
    loader: () => import("../automation/analytics/overall.js").then((m) => m.StepsTab),
    permissions: ["view_reports", "view_automation"],
    badge: "Pro",
    sortOrder: 5,
    enabled: true,
    version: "1.0.0",
  }
]);

const ReportsCenter = {
  template: `
    <div
        class="ccsprpt_center"
        :class="{ 'ccsprpt_collapsed': isCollapsed, 'ccsprpt_mobile-open': isMobileOpen }"
        @keydown="handleKeydown"
    >
        <!-- Mobile Toggle -->
        <el-button class="ccsprpt_mobile-toggle" type="primary" circle @click="isMobileOpen = !isMobileOpen" aria-label="Toggle navigation">
            <i class="fas" :class="isMobileOpen ? 'fa-times' : 'fa-bars'"></i>
        </el-button>

        <!-- Overlay for Mobile -->
        <div v-if="isMobileOpen" class="ccsprpt_overlay" @click="isMobileOpen = false"></div>

        <!-- LEFT NAVIGATION PANEL -->
        <aside
            class="ccsprpt_sidebar"
            aria-label="Reports Navigation"
            role="navigation"
            :style="{ width: isCollapsed ? '64px' : '260px' }"
        >
            <div class="ccsprpt_sidebar-header">
                <h2 v-if="!isCollapsed" class="ccsprpt_sidebar-title">
                    <i class="fas fa-chart-pie"></i> Reports Center
                </h2>
                <el-tooltip :content="isCollapsed ? 'Expand' : 'Collapse'" placement="right">
                    <el-button class="ccsprpt_collapse-btn" type="text" @click="toggleCollapse" aria-label="Collapse menu">
                        <i class="fas" :class="isCollapsed ? 'fa-chevron-right' : 'fa-chevron-left'"></i>
                    </el-button>
                </el-tooltip>
            </div>

            <div class="ccsprpt_search-wrapper" v-if="!isCollapsed">
                <el-input
                    v-model="searchQuery"
                    placeholder="Search reports..."
                    clearable
                    aria-label="Search reports"
                >
                    <template #prefix><i class="fas fa-search"></i></template>
                </el-input>
            </div>

            <div class="ccsprpt_nav-scroll" ref="navScroll">
                <!-- Favorites Section -->
                <div v-if="favorites.length > 0 && !searchQuery && !isCollapsed" class="ccsprpt_nav-group">
                    <div class="ccsprpt_group-title ccsprpt_group-title-fav">
                        <i class="fas fa-star"></i> Favorites
                    </div>
                    <div
                        v-for="rep in favoritesList"
                        :key="'fav-'+rep.id"
                        class="ccsprpt_nav-item"
                        :class="{ 'active': activeReportId === rep.id, 'is-gated': isReportGated(rep) }"
                        @click="selectReport(rep.id)"
                        tabindex="0"
                        @keyup.enter="selectReport(rep.id)"
                        :aria-current="activeReportId === rep.id ? 'page' : false"
                    >
                        <i :class="rep.icon" class="ccsprpt_nav-icon"></i>
                        <span class="ccsprpt_nav-text">{{ rep.title }}</span>
                        <i
                            v-if="isReportGated(rep)"
                            class="fas fa-lock ccsprpt_nav-lock"
                            aria-label="Pro feature — click to see upgrade options"
                        ></i>
                        <i class="fas fa-star ccsprpt_fav-icon active" @click.stop="toggleFavorite(rep.id)"></i>
                    </div>
                </div>

                <!-- Flat Categories -->
                <div v-for="(reports, cat) in filteredNestedReports" :key="cat" class="ccsprpt_nav-group">
                    <div
                        v-if="!isCollapsed"
                        class="ccsprpt_group-title"
                        @click="toggleCategoryExpand(cat)"
                        role="button"
                        :aria-expanded="isCategoryExpanded(cat)"
                    >
                        <i class="fas fa-chevron-down ccsprpt_expand-arrow" :class="{ 'ccsprpt_collapsed-arrow': !isCategoryExpanded(cat) }"></i>
                        {{ cat }} <span class="ccsprpt_group-counter">{{ reports.length }}</span>
                    </div>

                    <div v-show="isCategoryExpanded(cat) || isCollapsed || searchQuery">
                        <div
                            v-for="rep in reports"
                            :key="rep.id"
                            class="ccsprpt_nav-item"
                            :class="{ 'active': activeReportId === rep.id, 'is-gated': isReportGated(rep) }"
                            @click="selectReport(rep.id)"
                            tabindex="0"
                            @keyup.enter="selectReport(rep.id)"
                            :aria-current="activeReportId === rep.id ? 'page' : false"
                        >
                            <el-tooltip v-if="isCollapsed" :content="rep.title" placement="right">
                                <i :class="rep.icon" class="ccsprpt_nav-icon"></i>
                            </el-tooltip>
                            <i v-else :class="rep.icon" class="ccsprpt_nav-icon"></i>

                            <span v-if="!isCollapsed" class="ccsprpt_nav-text">{{ rep.title }}</span>

                            <el-tag v-if="rep.badge && !isCollapsed" size="mini" effect="plain" class="ccsprpt_badge" :type="getBadgeType(rep.badge)">{{ rep.badge }}</el-tag>

                            <i
                                v-if="!isCollapsed && isReportGated(rep)"
                                class="fas fa-lock ccsprpt_nav-lock"
                                aria-label="Pro feature — click to see upgrade options"
                            ></i>

                            <i
                                v-if="!isCollapsed"
                                class="fas ccsprpt_fav-icon"
                                :class="favorites.includes(rep.id) ? 'fa-star active' : 'fa-star'"
                                @click.stop="toggleFavorite(rep.id)"
                                :aria-label="favorites.includes(rep.id) ? 'Remove from favorites' : 'Add to favorites'"
                            ></i>
                        </div>
                    </div>
                </div>

                <!-- No Results -->
                <div v-if="Object.keys(filteredNestedReports).length === 0 && !isCollapsed" class="ccsprpt_no-results">
                    <i class="fas fa-search"></i>
                    <p>No reports found matching "{{ searchQuery }}".</p>
                </div>
            </div>
        </aside>

        <!-- RIGHT REPORT CONTENT AREA -->
        <main class="ccsprpt_content" role="main">
            <div class="ccsprpt_content-header">
                <div class="ccsprpt_header-left">
                    <h1 v-if="activeReport">{{ activeReport.title }}</h1>
                    <el-tag v-if="activeReport && activeReport.version" size="small" type="info" effect="plain">v{{ activeReport.version }}</el-tag>
                </div>
                <div class="ccsprpt_header-right">
                    <el-button v-if="activeReport" @click="handleGlobalRefresh" size="small">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </el-button>
                </div>
            </div>

            <div class="ccsprpt_content-body" ref="contentScroll">
                <!-- Error Boundary -->
                <div v-if="boundaryError" class="ccsprpt_error-state">
                    <i class="fas fa-exclamation-triangle"></i>
                    <h3>Application Error</h3>
                    <p>{{ boundaryError }}</p>
                    <el-button type="primary" @click="boundaryError = null">Clear Error</el-button>
                </div>

                <!-- Loading Skeleton -->
                <div v-else-if="isLoading" class="ccsprpt_skeleton">
                    <el-skeleton :rows="12" animated />
                </div>

                <!-- Empty State -->
                <div v-else-if="!activeReport" class="ccsprpt_empty-state">
                    <i class="fas fa-chart-bar"></i>
                    <h3>Welcome to Reports Center</h3>
                    <p>Select a report from the left panel to view detailed analytics and insights.</p>
                </div>

                <!-- Dynamic Report Rendering with Keep-Alive for Caching -->
                <!-- v8.3: activeReportComponent resolves to the real report
                     component (free report, or pro report when Pro access is
                     granted) OR to the CcsprptFreeProFallback card (pro report
                     on a Free build OR on a Pro build without a valid license).
                     The gated path never triggers the pro report's dynamic
                     import(), so a missing file on the Free build cannot throw. -->
                <keep-alive v-else>
                    <component
                        :is="activeReportComponent"
                        :key="activeReport.id"
                        v-bind="activeReportComponentProps"
                        @report-loaded="onReportLoaded"
                        @report-error="onReportError"
                        @export-trigger="onChildExport"
                        @filter-change="onFilterChange"
                    />
                </keep-alive>
            </div>
        </main>
    </div>
  `,

  setup() {
    const boundaryError = ref(null);
    onErrorCaptured((err) => {
      console.error("Reports Center Error Boundary:", err);
      boundaryError.value =
        err.message || "An unknown error occurred while rendering the report.";
      return false;
    });

    return { boundaryError };
  },

  data() {
    return {
      isCollapsed: false,
      isMobileOpen: false,
      searchQuery: "",
      activeReportId: null,
      isLoading: false,
      favorites: [],
      recentlyViewed: [],
      expandedCategories: {},
      userPermissions: [
        "view_reports",
        "view_sales",
        "view_customers",
        "view_revenue",
        "view_push_notifications",
        "view_integrations",
        "view_automation",
        "manage_settings"
      ],
      reportRegistry: reportRegistry,
    };
  },

  computed: {
    activeReport() {
      return this.reportRegistry.find((r) => r.id === this.activeReportId);
    },

    // v8.3: Resolve the actual component to render for the active
    // report. Gated pro reports (Free build, OR Pro build with no valid
    // license) get the fallback card; non-gated reports get the lazily-
    // loaded async component via their `loader`.
    activeReportComponent() {
      const rep = this.activeReport;
      if (!rep) return null;
      if (ccsprptIsReportGated(rep)) {
        return CcsprptFreeProFallback;
      }
      if (typeof rep.loader === "function") {
        return ccsprptGetAsyncComponent(rep);
      }
      return rep.component || null;
    },

    // v8.3: Props forwarded to the rendered component. Only the
    // fallback consumes props (reportId/title/icon); real report
    // components ignore extra attributes (they declare no such props,
    // so Vue's fallthrough attrs go to their root element harmlessly,
    // and an empty object means nothing is forwarded anyway).
    activeReportComponentProps() {
      const rep = this.activeReport;
      if (!rep) return {};
      if (ccsprptIsReportGated(rep)) {
        return {
          reportId: rep.id,
          title: rep.title,
          icon: rep.icon,
        };
      }
      return {};
    },

    filteredNestedReports() {
      const tree = {};
      const term = this.searchQuery.toLowerCase();

      this.reportRegistry.forEach((rep) => {
        if (!rep.enabled) return;
        if (!rep.permissions.some((p) => this.userPermissions.includes(p))) return;

        if (
          term &&
          !rep.title.toLowerCase().includes(term) &&
          !rep.category.toLowerCase().includes(term)
        ) return;

        const cat = rep.category || "Uncategorized";
        if (!tree[cat]) tree[cat] = [];
        tree[cat].push(rep);
      });

      Object.keys(tree).forEach((c) => {
        tree[c].sort((a, b) => (a.sortOrder || 99) - (b.sortOrder || 99));
      });

      return tree;
    },

    favoritesList() {
      return this.favorites
        .map((id) => this.reportRegistry.find((r) => r.id === id))
        .filter(
          (r) =>
            r &&
            r.enabled &&
            r.permissions.some((p) => this.userPermissions.includes(p)),
        );
    },
  },

mounted() {
  const savedCollapse = localStorage.getItem("ccsprpt_collapsed");
  if (savedCollapse !== null) {
    this.isCollapsed = JSON.parse(savedCollapse);
  }

  const savedFavs = localStorage.getItem("ccsprpt_favorites");
  if (savedFavs) {
    this.favorites = JSON.parse(savedFavs);
  }

  const savedExpanded = localStorage.getItem("ccsprpt_expanded_categories");
  if (savedExpanded) {
    this.expandedCategories = JSON.parse(savedExpanded);
  }

  const savedReportId = localStorage.getItem("ccsprpt_active_report");
  const savedReport = this.reportRegistry.find(
    (report) =>
      report.id === savedReportId &&
      report.enabled &&
      report.permissions.some((permission) =>
        this.userPermissions.includes(permission)
      )
  );

  if (savedReport) {
    this.activeReportId = savedReport.id;
  } else {
    const firstReport = this.reportRegistry.find(
      (report) =>
        report.enabled &&
        report.permissions.some((permission) =>
          this.userPermissions.includes(permission)
        )
    );

    this.activeReportId = firstReport ? firstReport.id : null;
  }
},

  beforeUnmount() {
  },

  methods: {
    registerReport(config) {
      const exists = this.reportRegistry.find((r) => r.id === config.id);
      if (!exists) {
        this.reportRegistry.push(config);
      }
    },

    // v8.3: Gating check exposed to the template (nav lock indicator).
    isReportGated(rep) {
      return ccsprptIsReportGated(rep);
    },

    toggleCollapse() {
      this.isCollapsed = !this.isCollapsed;
      localStorage.setItem("ccsprpt_collapsed", JSON.stringify(this.isCollapsed));
    },

    isCategoryExpanded(key) {
      if (this.searchQuery) return true;
      return this.expandedCategories[key] !== false;
    },

    toggleCategoryExpand(key) {
      this.expandedCategories[key] = !this.isCategoryExpanded(key);
      localStorage.setItem("ccsprpt_expanded_categories", JSON.stringify(this.expandedCategories));
    },

    selectReport(id) {
      if (this.activeReportId === id) return;

      this.isLoading = true;
      this.activeReportId = id;
      this.isMobileOpen = false;

      if (!this.recentlyViewed.includes(id)) {
        this.recentlyViewed.unshift(id);
        if (this.recentlyViewed.length > 5) this.recentlyViewed.pop();
      }
// Store the internal report selection without changing the SPA URL.
try {
  localStorage.setItem("ccsprpt_active_report", id);
} catch (error) {
  console.warn("Unable to save the active report.", error);
}

      setTimeout(() => {
        this.isLoading = false;
        this.trackAnalytics("report_view", { id, timestamp: Date.now() });
      }, 300);
    },



    toggleFavorite(id) {
      const index = this.favorites.indexOf(id);
      if (index > -1) {
        this.favorites.splice(index, 1);
      } else {
        this.favorites.push(id);
      }
      localStorage.setItem("ccsprpt_favorites", JSON.stringify(this.favorites));
    },

    getBadgeType(badge) {
      const types = {
        New: "success",
        Beta: "warning",
        Premium: "danger",
        Experimental: "info",
        Deprecated: "info",
      };
      return types[badge] || "info";
    },

    handleGlobalRefresh() {
      const currentId = this.activeReportId;
      this.activeReportId = null;
      this.$nextTick(() => {
        this.activeReportId = currentId;
      });
      this.trackAnalytics("refresh_action", { id: currentId });
    },

    onReportLoaded(data) {
      this.trackAnalytics("report_loaded", data);
    },
    onReportError(err) {
      ElNotification({
        title: "Report Error",
        message: err.message,
        type: "error",
      });
    },
    onChildExport(format) {
      this.trackAnalytics("export_action", { id: this.activeReportId, format });
    },
    onFilterChange(filterData) {
      this.trackAnalytics("filter_usage", {
        id: this.activeReportId,
        filters: filterData,
      });
    },

    trackAnalytics(event, payload) {
      console.log(`[Analytics] ${event}:`, payload);
    },

    handleKeydown(e) {
      if (e.altKey && e.key.toLowerCase() === "c") {
        this.toggleCollapse();
      }
    },
  },
};


// old legacy working

// const app = createApp(ReportsCenter);
// app.use(ElementPlus, { zIndex: 99999 });
// app.mount("#cccspmailer-centralreports-vue");

// old legacy working


// new spa mode

export { ReportsCenter };
export default ReportsCenter;

const legacyMount = document.getElementById(
    "cccspmailer-centralreports-vue"
);

if (legacyMount) {
    const app = createApp(ReportsCenter);
    app.use(ElementPlus, { zIndex: 99999 });
    app.mount(legacyMount);
}

// new spa mode