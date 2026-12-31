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

// ================================================================
// v8.3 FREE/PRO — ALL campaign report components are loaded LAZILY
// via `loader` (dynamic import()). Every registry entry — free OR pro
// — uses a `loader`, never a static `component`. This means flipping a
// report module between free and pro is a ONE-LINE change: just set
// `tier`. The loader stays the same; only the gating decision changes.
//
// Why this is safe on BOTH builds:
//   • Free-tier report files are built by BOTH the Free and Pro Vite
//     builds, so their `import()` always resolves.
//   • Pro-tier report files are built ONLY by the Pro Vite build. They
//     are GATED (never imported) on the Free build AND on a Pro build
//     without a valid license — so the missing file is never fetched
//     and nothing throws. (Mirrors main.js::lazyModule and the
//     Settings Center's cpsetGetAsyncComponent / Reports Center's
//     ccsprptGetAsyncComponent / Task Center's cptskGetAsyncComponent /
//     Inbox Center's cpibxGetAsyncComponent / Push Center's
//     cppnGetAsyncComponent / WhatsApp Center's cpwaGetAsyncComponent.)
//
// The static report component imports that used to live here have been
// removed; each report module is now fetched on demand via its
// registry `loader`. (Pro-only report imports stay commented out
// below as a reminder.)
// ================================================================

// Import actual report component directly at the top
// import DummyNormReport from "./dummynorm.js";

// overview
// import NormCampOverview from "./overview/overview.js";             // tier: "free"
// Activity log table
// import NormalCampaignActivityLog from "./activity/activity.js";    // tier: "pro"
// recipients
// import NormalCampaignRecipients from "./recipients/recipients.js"; // tier: "free"
// abtest
// import NormalCampaignABTest from "./abtest/abtest.js";             // tier: "pro"
// templates
// import NormalCampaignTemplates from "./templates/templates.js";   // tier: "free"


// Actions filters
// import NormalCampaignFilters from "./actions/filters.js";          // tier: "pro"

// Async dynamic loading kept for compatibility (unused by the registry,
// which now resolves every report module through its own `loader`).
const AsyncDummyNormReport = defineAsyncComponent({
  loader: () => import("./dummynorm.js"),
  loadingComponent: {
    template:
      '<div class="cpcnr_loading-placeholder"><i class="fas fa-spinner fa-spin"></i> Loading Report Module...</div>',
  },
  errorComponent: {
    template:
      '<div class="cpcnr_error-placeholder">Failed to load report component.</div>',
  },
  delay: 200,
  timeout: 10000,
});

/* ================================================================
 * v8.3 FREE/PRO GATING (Normal Campaign Reports Center)
 * ----------------------------------------------------------------
 * Mirrors the Settings Center's cpset* gating engine, the Reports
 * Center's ccsprpt* gating engine, the Task Center's cptsk* gating
 * engine, the Inbox Center's cpibx* gating engine, the Push Notify
 * Center's cppn* gating engine, and the WhatsApp Center's cpwa*
 * gating engine (all themselves mirror the SPA's free/pro
 * segregation: main.js::isModuleGated / lazyModule / FreeProFallback
 * and class-ccsp-spa.php). All symbols use the `cpcnr` / `Cpcnr`
 * prefix so they never collide with the Settings Center's `cpset`
 * symbols, the Reports Center's `ccsprpt` symbols, the Task Center's
 * `cptsk` symbols, the Inbox Center's `cpibx` symbols, the Push
 * Center's `cppn` symbols, the WhatsApp Center's `cpwa` symbols, or
 * the SPA's `ccsp` symbols.
 *
 * The SPA exposes its load state on window.CCSP_MAILER_SPA. We read
 * that single global here so the Normal Campaign Reports Center
 * behaves identically to the SPA nav, the Settings Center, the
 * Reports Center, the Task Center, the Inbox Center, the Push Notify
 * Center and the WhatsApp Center:
 *
 *   • Pro build + valid license (freePro.hasProAccess === true)
 *       → NOTHING is gated. Every report module (including pro-only
 *         ones) loads its real component normally.
 *   • Pro build + invalid/unactivated license (hasProAccess === false)
 *       → Pro-tier modules (`tier: "pro"`) are GATED and show the
 *         CpcnrFreeProFallback card with an "Activate License" button
 *         that opens the in-app license page. Free modules still load.
 *   • Free build (freePro.isProBuild === false)
 *       → Any registry entry with `tier: "pro"` is GATED. Its real
 *         JS/CSS may be absent from the free Vite build, so we MUST
 *         NOT import it. We render the CpcnrFreeProFallback upgrade
 *         card instead (the import() is never attempted).
 *       → Modules with `tier: "free"` (the default) always load
 *         normally in both builds.
 *
 * Every registry entry carries a `tier: "free" | "pro"` field. To
 * flip a module, just change its tier — no other wiring is needed
 * (every entry already has a `loader`, so no component/loader swap).
 * A missing `tier` is treated as `"free"` (safe default).
 *
 * The fallback content has a `default` plus module-specific entries
 * (activitylog / abtest / filters). If a module has its own fallback
 * it is shown; otherwise the default fallback is shown. Module-specific
 * content from the SPA
 * (window.CCSP_MAILER_SPA.freePro.fallbacks [<moduleKey>]) is merged
 * over our built-in defaults, so the PHP side can override copy via
 * the `ccsp_spa_freepro_fallbacks` filter without touching JS.
 * ================================================================ */

const CCPCNR_RAW =
  typeof window !== "undefined" && window.CCSP_MAILER_SPA
    ? window.CCSP_MAILER_SPA
    : {};

// Pro build = true on the Pro Vite build (CCSP_MAILER_ISPRO).
function cpcnrIsProBuild() {
  return !!(CCPCNR_RAW.freePro && CCPCNR_RAW.freePro.isProBuild);
}

// "Active Pro" = Pro build AND a valid license. Drives whether a
// pro-tier module is gated (false here → gated) and whether the
// fallback CTA says "Upgrade to Pro" (free build) or "Activate
// License" (pro build + invalid license).
function cpcnrHasProAccess() {
  return !!(CCPCNR_RAW.freePro && CCPCNR_RAW.freePro.hasProAccess);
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
const CCPCNR_UPGRADE_URL = "#"; // ← replace with your upgrade/pricing URL

// "Upgrade to Pro" link — used on the FREE build. Honors the manual
// CCPCNR_UPGRADE_URL first, then falls back to the SPA license page.
function cpcnrGetUpgradeUrl() {
  if (CCPCNR_UPGRADE_URL && CCPCNR_UPGRADE_URL !== "#") {
    return CCPCNR_UPGRADE_URL;
  }
  const fp = CCPCNR_RAW.freePro || {};
  if (fp.licensePageUrl) return fp.licensePageUrl;
  const lic = CCPCNR_RAW.license || {};
  if (lic.pageUrl) return lic.pageUrl;
  return "#";
}

// "Activate License" link — used on a PRO build with an invalid /
// unactivated license. Always prefers the in-app license page, then
// falls back to the manual upgrade URL.
function cpcnrGetActivateUrl() {
  const fp = CCPCNR_RAW.freePro || {};
  if (fp.licensePageUrl) return fp.licensePageUrl;
  const lic = CCPCNR_RAW.license || {};
  if (lic.pageUrl) return lic.pageUrl;
  if (CCPCNR_UPGRADE_URL && CCPCNR_UPGRADE_URL !== "#") {
    return CCPCNR_UPGRADE_URL;
  }
  return "#";
}

// Where the "Back to Dashboard" button should land when no router is
// available (e.g. the legacy standalone mount). The SPA app root is
// admin.php?page=ccsp-mailer-app and its dashboard route is #/ —
// built from wpAdminUrl exactly like class-ccsp-spa.php builds the
// license URL. Override the slug via CCPCNR_RAW.appSlug if needed.
function cpcnrGetDashboardUrl() {
  const raw = CCPCNR_RAW || {};
  if (raw.dashboardUrl) return raw.dashboardUrl;
  if (raw.appUrl) return raw.appUrl;
  const wpAdminUrl = raw.wpAdminUrl || "";
  if (wpAdminUrl) {
    const slug = raw.appSlug || "ccsp-mailer-app";
    return wpAdminUrl + "admin.php?page=" + slug + "#/";
  }
  return "";
}

// Map a Normal Campaign Reports module id → the fallback content key
// (and the SPA module key whose per-page fallback content lives in
// window.CCSP_MAILER_SPA.freePro.fallbacks).
const CCPCNR_FALLBACK_MODULE_MAP = {
  "norm-activitylog": "activitylog",
  "norm-abtest": "abtest",
  "norm-filters": "filters",
};

// Built-in fallback copy (used when the SPA did not ship one for the
// module, or when running outside the SPA entirely). Shape matches the
// SPA fallback object: { title, headline, description, bullets, icon }.
// The `default` entry is shown for any gated module that has no
// module-specific entry of its own.
const CCPCNR_BUILTIN_FALLBACKS = {
  default: {
    icon: "fa-lock",
    headline: "This report is part of CloudCusp Mailer Pro",
    description:
      "Upgrade to Pro to unlock this campaign report along with advanced analytics, A/B testing, and action filters.",
    bullets: [
      "Advanced activity-log analytics",
      "A/B test result comparison",
      "Action & segment filters",
      "Exportable reports and priority support",
    ],
  },
  activitylog: {
    icon: "fa-history",
    headline: "Activity Log — a Pro feature",
    description:
      "Track every send, delivery, open, click and bounce event for this campaign in a detailed, filterable activity log. Upgrade to Pro to unlock the activity log.",
    bullets: [
      "Per-recipient event timeline",
      "Delivery, open & click tracking",
      "Bounce & complaint auditing",
      "Filterable & exportable",
    ],
  },
  abtest: {
    icon: "fa-flask",
    headline: "A/B Test Results — a Pro feature",
    description:
      "Compare variant performance side-by-side — opens, clicks, conversions and statistical significance — to pick the winning campaign. Upgrade to Pro to unlock A/B test results.",
    bullets: [
      "Side-by-side variant comparison",
      "Open, click & conversion metrics",
      "Statistical significance scoring",
      "Winner recommendation",
    ],
  },
  filters: {
    icon: "fa-filter",
    headline: "Filters — a Pro feature",
    description:
      "Slice this campaign's data by audience segment, action, status and more with powerful report filters. Upgrade to Pro to unlock action filters.",
    bullets: [
      "Audience & segment filters",
      "Action & status filters",
      "Saved filter presets",
      "Drill-down reporting",
    ],
  },
};

// Resolve the fallback content for a report module id.
// Module-specific content wins over `default`; within each, builtin
// defaults are merged first then SPA-supplied (remote) overrides win.
// If a module has NO specific entry at all, only `default` is used.
function cpcnrGetFallbackContent(reportId) {
  const fp = CCPCNR_RAW.freePro || {};
  const remote = fp.fallbacks || {};
  const moduleKey = CCPCNR_FALLBACK_MODULE_MAP[reportId] || "default";
  const hasSpecific = !!(
    CCPCNR_BUILTIN_FALLBACKS[moduleKey] || remote[moduleKey]
  );
  const resolvedKey = hasSpecific ? moduleKey : "default";
  const builtinDef = CCPCNR_BUILTIN_FALLBACKS.default || {};
  const builtinSpec = CCPCNR_BUILTIN_FALLBACKS[resolvedKey] || {};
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
function cpcnrIsReportGated(rep) {
  if (!rep) return false;
  if ((rep.tier || "free") !== "pro") return false;
  // Pro-tier module: gated whenever the user lacks Pro access — on the
  // Free build OR on a Pro build without a valid license. In both
  // cases the CpcnrFreeProFallback card is shown (its CTA says
  // "Upgrade to Pro" on Free builds and "Activate License" on Pro
  // builds without a valid license). The real Pro JS is never
  // imported while access is missing.
  if (cpcnrHasProAccess()) return false;
  return true;
}

// Cache of defineAsyncComponent wrappers for report modules. All
// registry entries use a loader now (free + pro). Only ever consulted
// when the module is NOT gated, so the file is guaranteed to exist when
// import() runs (pro module files exist on the Pro build; free module
// files exist on both builds).
const cpcnrAsyncComponentCache = Object.create(null);

function cpcnrGetAsyncComponent(rep) {
  if (!rep || typeof rep.loader !== "function") return null;
  if (cpcnrAsyncComponentCache[rep.id]) return cpcnrAsyncComponentCache[rep.id];
  const asyncComp = defineAsyncComponent({
    loader: rep.loader,
    loadingComponent: {
      template:
        '<div class="cpcnr_loading-placeholder"><i class="fas fa-spinner fa-spin"></i> Loading Report Module...</div>',
    },
    errorComponent: {
      template:
        '<div class="cpcnr_error-placeholder"><i class="fas fa-exclamation-triangle"></i> Failed to load this report module.</div>',
    },
    delay: 200,
    timeout: 30000,
  });
  cpcnrAsyncComponentCache[rep.id] = asyncComp;
  return asyncComp;
}

// The fallback component — a beautiful upgrade card rendered in place
// of a gated report module. Mirrors the Settings Center's
// CpsetFreeProFallback, the Reports Center's CcsprptFreeProFallback,
// the Task Center's CptskFreeProFallback, the Inbox Center's
// CpibxFreeProFallback, the Push Notify Center's CppnFreeProFallback,
// and the WhatsApp Center's CpwaFreeProFallback (and the SPA's
// FreeProFallback) but as a single prop-driven component with the
// `cpcnr` prefix. Includes a router-aware "Back to Dashboard" button
// that falls back to a URL when no Vue Router is available (legacy
// standalone mount).
const CpcnrFreeProFallback = {
  name: "CpcnrFreeProFallback",
  props: {
    reportId: { type: String, default: "" },
    title: { type: String, default: "" },
    icon: { type: String, default: "fas fa-chart-bar" },
  },
  computed: {
    fallback() {
      return cpcnrGetFallbackContent(this.reportId);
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
      if (cpcnrIsProBuild() && !cpcnrHasProAccess()) {
        return cpcnrGetActivateUrl();
      }
      return cpcnrGetUpgradeUrl();
    },
    upgradeLabel() {
      // Pro build + invalid license → "Activate". Free build → "Upgrade".
      if (cpcnrIsProBuild() && !cpcnrHasProAccess()) {
        return "Activate License";
      }
      return "Upgrade to Pro";
    },
    badgeLabel() {
      return "Pro";
    },
    footnote() {
      return cpcnrIsProBuild() && !cpcnrHasProAccess()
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
      const url = cpcnrGetDashboardUrl();
      if (url) {
        window.location.href = url;
      }
    },
  },
  template: `
    <div class="cpcnr-freepro-fallback">
      <div class="cpcnr-freepro-fallback__glow"></div>
      <div class="cpcnr-freepro-fallback__card">
        <div class="cpcnr-freepro-fallback__header">
          <div class="cpcnr-freepro-fallback__icon">
            <i :class="['fas', displayIcon]"></i>
          </div>
          <span class="cpcnr-freepro-fallback__badge">{{ badgeLabel }}</span>
        </div>
        <div class="cpcnr-freepro-fallback__module">{{ moduleTitle }}</div>
        <h2 class="cpcnr-freepro-fallback__headline">{{ headline }}</h2>
        <p class="cpcnr-freepro-fallback__desc">{{ description }}</p>
        <ul v-if="bullets.length" class="cpcnr-freepro-fallback__bullets">
          <li
            v-for="(b, i) in bullets"
            :key="i"
            class="cpcnr-freepro-fallback__bullet"
          >
            <span class="cpcnr-freepro-fallback__bullet-icon">
              <i class="fas fa-check"></i>
            </span>
            <span class="cpcnr-freepro-fallback__bullet-text">{{ b }}</span>
          </li>
        </ul>
        <div class="cpcnr-freepro-fallback__actions">
          <button class="cpcnr-freepro-fallback__cta" @click="goUpgrade">
            <i class="fas fa-crown"></i>
            <span>{{ upgradeLabel }}</span>
          </button>
          <button class="cpcnr-freepro-fallback__back" @click="goDashboard">
            <i class="fas fa-arrow-left"></i>
            <span>Back to Dashboard</span>
          </button>
        </div>
        <p class="cpcnr-freepro-fallback__footnote">{{ footnote }}</p>
      </div>
    </div>
  `,
};

/**
 * Centralized Normal Campaign Reports Registry
 * Single source of truth for all campaign report pages.
 * Supports component references and sortOrder.
 *
 * v8.3: every entry now carries `tier: "free" | "pro"` and a `loader`
 * (dynamic import). Pro-tier modules (Activity Log, A/B Test Results,
 * Filters here) are gated on the Free build AND on a Pro build without
 * a valid license — their loader is never called when gated, so a
 * missing pro file on the Free build cannot throw. To gate another
 * module, just set its tier to "pro"; nothing else needs to change.
 */

const reportsRegistry = reactive([
  // ─────────────────────────────────────────────
  // PERFORMANCE
  // ─────────────────────────────────────────────
  {
    id: "norm-overview",
    title: "Campaign Overview",
    category: "Performance",
    icon: "fas fa-chart-pie",
    tier: "pro",
    loader: () => import("./overview/overview.js").then((m) => m.default),
    permissions: ["view_reports"],
    badge: null,
    sortOrder: 1,
    enabled: true,
    version: "1.0.0",
  },
  {
    id: "norm-recipients",
    title: "Recipients",
    category: "Performance",
    icon: "fas fa-users",
    tier: "pro",
    loader: () => import("./recipients/recipients.js").then((m) => m.default),
    permissions: ["view_reports"],
    badge: null,
    sortOrder: 2,
    enabled: true,
    version: "1.0.0",
  },
  {
    // v8.3: Pro-only module. Loaded lazily via `loader` so its JS is
    // never fetched on the Free build (where the file is absent).
    // On the Free build — OR on a Pro build without a valid license —
    // the CpcnrFreeProFallback card is shown.
    id: "norm-activitylog",
    title: "Activity Log",
    category: "Performance",
    icon: "fas fa-history",
    tier: "pro",
    loader: () => import("./activity/activity.js").then((m) => m.default),
    permissions: ["view_reports"],
    badge: "New",
    sortOrder: 3,
    enabled: true,
    version: "1.0.0",
  },

  // ─────────────────────────────────────────────
  // AUDIENCE
  // ─────────────────────────────────────────────
  {
    id: "norm-templates",
    title: "Templates",
    category: "Audience",
    icon: "fas fa-photo-video",
    tier: "pro",
    loader: () => import("./templates/templates.js").then((m) => m.default),
    permissions: ["view_reports", "export_reports"],
    badge: null,
    sortOrder: 1,
    enabled: true,
    version: "1.0.0",
  },

  // ─────────────────────────────────────────────
  // OPTIMIZATION
  // ─────────────────────────────────────────────
  {
    // v8.3: Pro-only module. Loaded lazily via `loader`.
    id: "norm-abtest",
    title: "A/B Test Results",
    category: "Optimization",
    icon: "fas fa-flask",
    tier: "pro",
    loader: () => import("./abtest/abtest.js").then((m) => m.default),
    permissions: ["view_reports"],
    badge: "Beta",
    sortOrder: 1,
    enabled: true,
    version: "1.0.0",
  },
  {
    // v8.3: Pro-only module. Loaded lazily via `loader`.
    id: "norm-filters",
    title: "Filters",
    category: "Actions",
    icon: "fas fa-filter",
    tier: "pro",
    loader: () => import("./actions/filters.js").then((m) => m.default),
    permissions: ["view_reports"],
    badge: null,
    sortOrder: 2,
    enabled: true,
    version: "1.0.0",
  },

  // ─────────────────────────────────────────────
  // CONVERSION
  // ─────────────────────────────────────────────
  // {
  //   id: "roi",
  //   title: "ROI Analysis",
  //   category: "Conversion",
  //   icon: "fas fa-chart-line",
  //   component: AsyncDummyNormReport,
  //   permissions: ["view_reports", "export_reports"],
  //   badge: "Premium",
  //   sortOrder: 1,
  //   enabled: true,
  //   version: "1.0.0",
  // },
]);

// const reportsRegistry = reactive([
//   {
//     id: "overview",
//     title: "Campaign Overview",
//     category: "Performance",
//     icon: "fas fa-chart-pie",
//     component: NormCampOverview,
//     permissions: ["view_reports"],
//     badge: null,
//     sortOrder: 1,
//     enabled: true,
//     version: "1.0.0",
//   },
//   {
//     id: "ActivityLog",
//     title: "Activity Log",
//     category: "Performance",
//     icon: "fas fa-history",
//     component: NormalCampaignActivityLog,
//     permissions: ["view_reports"],
//     badge: "New",
//     sortOrder: 2,
//     enabled: true,
//     version: "1.0.0",
//   },
//   {
//     id: "recipients",
//     title: "Recipients",
//     category: "Performance",
//     icon: "fas fa-paper-plane",
//     component: NormalCampaignRecipients,
//     permissions: ["view_reports"],
//     badge: null,
//     sortOrder: 3,
//     enabled: true,
//     version: "1.0.0",
//   },

//   {
//     id: "abtest",
//     title: "AB Test",
//     category: "Audience",
//     icon: "fas fa-flask",
//     component: NormalCampaignABTest,
//     permissions: ["view_reports"],
//     badge: "Beta",
//     sortOrder: 1,
//     enabled: true,
//     version: "1.0.0",
//   },
//   {
//     id: "templates",
//     title: "Template",
//     category: "Performance",
//     icon: "fas fa-bullseye",
//     component: NormalCampaignTemplates,
//     permissions: ["view_reports", "export_reports"],
//     badge: null,
//     sortOrder: 1,
//     enabled: true,
//     version: "1.0.0",
//   },
//   {
//     id: "roi",
//     title: "ROI Analysis",
//     category: "Conversion",
//     icon: "fas fa-coins",
//     component: AsyncDummyNormReport,
//     permissions: ["view_reports", "export_reports"],
//     badge: "Premium",
//     sortOrder: 2,
//     enabled: true,
//     version: "1.0.0",
//   },
//   {
//     id: "abtest",
//     title: "A/B Test Results",
//     category: "Optimization",
//     icon: "fas fa-flask",
//     component: AsyncDummyNormReport,
//     permissions: ["view_reports"],
//     badge: "Experimental",
//     sortOrder: 1,
//     enabled: true,
//     version: "1.0.0",
//   },
//   {
//     id: "channels",
//     title: "Channel Comparison",
//     category: "Optimization",
//     icon: "fas fa-network-wired",
//     component: DummyNormReport,
//     permissions: ["view_reports"],
//     badge: null,
//     sortOrder: 2,
//     enabled: true,
//     version: "1.0.0",
//   },
// ]);

const NormCampCentral = {
  template: `
    <div
        class="cpcnr_center"
        :class="{ 'cpcnr_collapsed': isCollapsed, 'cpcnr_mobile-open': isMobileOpen }"
        @keydown="handleKeydown"
    >
        <!-- Mobile Toggle -->
        <el-button class="cpcnr_mobile-toggle" type="primary" circle @click="isMobileOpen = !isMobileOpen" aria-label="Toggle navigation">
            <i class="fas" :class="isMobileOpen ? 'fa-times' : 'fa-bars'"></i>
        </el-button>

        <!-- Overlay for Mobile -->
        <div v-if="isMobileOpen" class="cpcnr_overlay" @click="isMobileOpen = false"></div>

        <!-- LEFT NAVIGATION PANEL -->
        <aside
            class="cpcnr_sidebar"
            aria-label="Campaign Reports Navigation"
            role="navigation"
            :style="{ width: isCollapsed ? '64px' : '260px' }"
        >
            <div class="cpcnr_sidebar-header">
                <h2 v-if="!isCollapsed" class="cpcnr_sidebar-title">
                    <i class="fas fa-bullhorn"></i> Campaign Reports
                </h2>
                <el-tooltip :content="isCollapsed ? 'Expand' : 'Collapse'" placement="right">
                    <el-button class="cpcnr_collapse-btn" type="text" @click="toggleCollapse" aria-label="Collapse menu">
                        <i class="fas" :class="isCollapsed ? 'fa-chevron-right' : 'fa-chevron-left'"></i>
                    </el-button>
                </el-tooltip>
            </div>

            <div class="cpcnr_search-wrapper" v-if="!isCollapsed">
                <el-input
                    v-model="searchQuery"
                    placeholder="Search reports..."
                    clearable
                    aria-label="Search reports"
                >
                    <template #prefix><i class="fas fa-search"></i></template>
                </el-input>
            </div>

            <div class="cpcnr_nav-scroll" ref="navScroll">
                <!-- Favorites Section -->
                <div v-if="favorites.length > 0 && !searchQuery && !isCollapsed" class="cpcnr_nav-group">
                    <div class="cpcnr_group-title cpcnr_group-title-fav">
                        <i class="fas fa-star"></i> Favorites
                    </div>
                    <div
                        v-for="rep in favoritesList"
                        :key="'fav-'+rep.id"
                        class="cpcnr_nav-item"
                        :class="{ 'active': activeReportId === rep.id, 'is-gated': isReportGated(rep) }"
                        @click="selectReport(rep.id)"
                        tabindex="0"
                        @keyup.enter="selectReport(rep.id)"
                        :aria-current="activeReportId === rep.id ? 'page' : false"
                    >
                        <i :class="rep.icon" class="cpcnr_nav-icon"></i>
                        <span class="cpcnr_nav-text">{{ rep.title }}</span>
                        <i
                            v-if="isReportGated(rep)"
                            class="fas fa-lock cpcnr_nav-lock"
                            aria-label="Pro feature — click to see upgrade options"
                        ></i>
                        <i class="fas fa-star cpcnr_fav-icon active" @click.stop="toggleFavorite(rep.id)"></i>
                    </div>
                </div>

                <!-- Flat Categories -->
                <div v-for="(reports, cat) in filteredNestedReports" :key="cat" class="cpcnr_nav-group">
                    <div
                        v-if="!isCollapsed"
                        class="cpcnr_group-title"
                        @click="toggleCategoryExpand(cat)"
                        role="button"
                        :aria-expanded="isCategoryExpanded(cat)"
                    >
                        <i class="fas fa-chevron-down cpcnr_expand-arrow" :class="{ 'cpcnr_collapsed-arrow': !isCategoryExpanded(cat) }"></i>
                        {{ cat }} <span class="cpcnr_group-counter">{{ reports.length }}</span>
                    </div>

                    <div v-show="isCategoryExpanded(cat) || isCollapsed || searchQuery">
                        <div
                            v-for="rep in reports"
                            :key="rep.id"
                            class="cpcnr_nav-item"
                            :class="{ 'active': activeReportId === rep.id, 'is-gated': isReportGated(rep) }"
                            @click="selectReport(rep.id)"
                            tabindex="0"
                            @keyup.enter="selectReport(rep.id)"
                            :aria-current="activeReportId === rep.id ? 'page' : false"
                        >
                            <el-tooltip v-if="isCollapsed" :content="rep.title" placement="right">
                                <i :class="rep.icon" class="cpcnr_nav-icon"></i>
                            </el-tooltip>
                            <i v-else :class="rep.icon" class="cpcnr_nav-icon"></i>

                            <span v-if="!isCollapsed" class="cpcnr_nav-text">{{ rep.title }}</span>

                            <el-tag v-if="rep.badge && !isCollapsed" size="mini" effect="plain" class="cpcnr_badge" :type="getBadgeType(rep.badge)">{{ rep.badge }}</el-tag>

                            <i
                                v-if="!isCollapsed && isReportGated(rep)"
                                class="fas fa-lock cpcnr_nav-lock"
                                aria-label="Pro feature — click to see upgrade options"
                            ></i>

                            <i
                                v-if="!isCollapsed"
                                class="fas cpcnr_fav-icon"
                                :class="favorites.includes(rep.id) ? 'fa-star active' : 'fa-star'"
                                @click.stop="toggleFavorite(rep.id)"
                                :aria-label="favorites.includes(rep.id) ? 'Remove from favorites' : 'Add to favorites'"
                            ></i>
                        </div>
                    </div>
                </div>

                <!-- No Results -->
                <div v-if="Object.keys(filteredNestedReports).length === 0 && !isCollapsed" class="cpcnr_no-results">
                    <i class="fas fa-search"></i>
                    <p>No reports found matching "{{ searchQuery }}".</p>
                </div>
            </div>
        </aside>

        <!-- RIGHT REPORT CONTENT AREA -->
        <main class="cpcnr_content" role="main">
            <div class="cpcnr_content-header">
                <div class="cpcnr_header-left">
                    <h1 v-if="activeReport">{{ activeReport.title }}</h1>
                    <el-tag v-if="activeReport && activeReport.version" size="small" type="info" effect="plain">v{{ activeReport.version }}</el-tag>
                </div>
                <div class="cpcnr_header-right">
                    <el-button v-if="activeReport" @click="handleGlobalReset" type="warning" plain size="small">
                        <i class="fas fa-undo"></i> Reset
                    </el-button>
                    <!--<el-button v-if="activeReport" @click="handleGlobalExport" type="success" size="small" :disabled="!isDirty">
                        <i class="fas fa-file-export"></i> Export
                    </el-button>-->
                </div>
            </div>

            <div class="cpcnr_content-body" ref="contentScroll">
                <!-- Error Boundary -->
                <div v-if="boundaryError" class="cpcnr_error-state">
                    <i class="fas fa-exclamation-triangle"></i>
                    <h3>Application Error</h3>
                    <p>{{ boundaryError }}</p>
                    <el-button type="primary" @click="boundaryError = null">Clear Error</el-button>
                </div>

                <!-- Loading Skeleton -->
                <div v-else-if="isLoading" class="cpcnr_skeleton">
                    <el-skeleton :rows="12" animated />
                </div>

                <!-- Empty State -->
                <div v-else-if="!activeReport" class="cpcnr_empty-state">
                    <i class="fas fa-chart-bar"></i>
                    <h3>Welcome to Campaign Reports</h3>
                    <p>Select a report from the left panel to view your normal campaign analytics.</p>
                </div>

                <!-- Dynamic Report Rendering with Keep-Alive for Caching -->
                <!-- v8.3: activeReportComponent resolves to the real
                     report module (free module, or pro module when Pro
                     access is granted) OR to the CpcnrFreeProFallback
                     card (pro module on a Free build OR on a Pro build
                     without a valid license). The gated path never
                     triggers the pro module's dynamic import(), so a
                     missing file on the Free build cannot throw. The
                     :campaign-id binding is preserved for real report
                     modules; on the fallback it falls through to the
                     root element harmlessly (the fallback declares no
                     campaignId prop). -->
                <keep-alive v-else>
                  <component
                    :is="activeReportComponent"
                    :key="activeReport.id"
                    :campaign-id="selectedCampaignId || campaignId"
                    v-bind="activeReportComponentProps"
                    @dirty-change="onDirtyChange"
                    @report-loaded="onReportLoaded"
                    @report-error="onReportError"
                  />
                </keep-alive>


            </div>
        </main>
    </div>
  `,
  props: {
  campaignId: {
    type: [Number, String],
    default: null
  }
},

  setup(props) {
      const selectedCampaignId = computed(() => props.campaignId);

    // Global Error Boundary
    const boundaryError = ref(null);
    onErrorCaptured((err) => {
      console.error("Campaign Reports Center Error Boundary:", err);
      boundaryError.value =
        err.message ||
        "An unknown error occurred while rendering the report module.";
      return false; // Prevent error from propagating further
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
      isDirty: false,
      favorites: [],
      recentlyViewed: [],
      expandedCategories: {},
      userPermissions: ["view_reports", "export_reports"],
      reportsRegistry: reportsRegistry,
    };
  },

  computed: {
    activeReport() {
      return this.reportsRegistry.find((r) => r.id === this.activeReportId);
    },

    // v8.3: Resolve the actual component to render for the active
    // report module. Gated pro modules (Free build, OR Pro build with
    // no valid license) get the fallback card; non-gated modules get
    // the lazily-loaded async component via their `loader`.
    activeReportComponent() {
      const rep = this.activeReport;
      if (!rep) return null;
      if (cpcnrIsReportGated(rep)) {
        return CpcnrFreeProFallback;
      }
      if (typeof rep.loader === "function") {
        return cpcnrGetAsyncComponent(rep);
      }
      return rep.component || null;
    },

    // v8.3: Props forwarded to the rendered component. Only the
    // fallback consumes props (reportId/title/icon); real report
    // modules ignore extra attributes (they declare no such props, so
    // Vue's fallthrough attrs go to their root element harmlessly, and
    // an empty object means nothing is forwarded anyway).
    activeReportComponentProps() {
      const rep = this.activeReport;
      if (!rep) return {};
      if (cpcnrIsReportGated(rep)) {
        return {
          reportId: rep.id,
          title: rep.title,
          icon: rep.icon,
        };
      }
      return {};
    },

    // Filtered and flat structure for navigation
    filteredNestedReports() {
      const tree = {};
      const term = this.searchQuery.toLowerCase();

      this.reportsRegistry.forEach((rep) => {
        if (!rep.enabled) return;
        // Check permissions
        if (!rep.permissions.some((p) => this.userPermissions.includes(p)))
          return;
        // Search filter
        if (
          term &&
          !rep.title.toLowerCase().includes(term) &&
          !rep.category.toLowerCase().includes(term)
        )
          return;

        const cat = rep.category || "Uncategorized";

        if (!tree[cat]) tree[cat] = [];
        tree[cat].push(rep);
      });

      // Sort reports by sortOrder
      Object.keys(tree).forEach((c) => {
        tree[c].sort((a, b) => (a.sortOrder || 99) - (b.sortOrder || 99));
      });

      return tree;
    },

    favoritesList() {
      return this.favorites
        .map((id) => this.reportsRegistry.find((r) => r.id === id))
        .filter(
          (r) =>
            r &&
            r.enabled &&
            r.permissions.some((p) => this.userPermissions.includes(p)),
        );
    },
  },

  mounted() {
    // Restore sidebar collapse state
    const savedCollapse = localStorage.getItem("cpcnr_collapsed");
    if (savedCollapse !== null) this.isCollapsed = JSON.parse(savedCollapse);

    // Restore favorites
    const savedFavs = localStorage.getItem("cpcnr_favorites");
    if (savedFavs) this.favorites = JSON.parse(savedFavs);

    // Restore expanded categories state
    const savedExpanded = localStorage.getItem("cpcnr_expanded_categories");
    if (savedExpanded) {
      this.expandedCategories = JSON.parse(savedExpanded);
    }

    // Restore last active report from localStorage (replaces URL
    // deep-linking — no popstate / URL-bar manipulation). The user
    // still returns to their last-viewed report on reload.
    const savedReportId = localStorage.getItem("cpcnr_active_report");
    if (savedReportId) {
      const savedReport = this.reportsRegistry.find(
        (rep) =>
          rep.id === savedReportId &&
          rep.enabled &&
          rep.permissions.some((p) => this.userPermissions.includes(p)),
      );
      if (savedReport) {
        this.activeReportId = savedReport.id;
      }
    }
  },

  beforeUnmount() {
  },

  methods: {
    // Plugin Extensibility: Allow external registration
    registerReportPage(config) {
      const exists = this.reportsRegistry.find((r) => r.id === config.id);
      if (!exists) {
        this.reportsRegistry.push(config);
      }
    },

    // v8.3: Gating check exposed to the template (nav lock indicator).
    isReportGated(rep) {
      return cpcnrIsReportGated(rep);
    },

    toggleCollapse() {
      this.isCollapsed = !this.isCollapsed;
      localStorage.setItem("cpcnr_collapsed", JSON.stringify(this.isCollapsed));
    },

    // Category Expansion Logic
    isCategoryExpanded(key) {
      // If searching, auto-expand everything for better UX
      if (this.searchQuery) return true;
      // Default to true if not explicitly set to false
      return this.expandedCategories[key] !== false;
    },

    toggleCategoryExpand(key) {
      this.expandedCategories[key] = !this.isCategoryExpanded(key);
      localStorage.setItem(
        "cpcnr_expanded_categories",
        JSON.stringify(this.expandedCategories),
      );
    },

    selectReport(id) {
      if (this.activeReportId === id) return;

      this.isLoading = true;
      this.activeReportId = id;
      this.isMobileOpen = false;
      this.isDirty = false; // Reset dirty state on navigation

      // Update recently viewed
      if (!this.recentlyViewed.includes(id)) {
        this.recentlyViewed.unshift(id);
        if (this.recentlyViewed.length > 5) this.recentlyViewed.pop();
      }

      // Persist the active report so the user returns to it on reload
      // (replaces URL deep-linking — no URL-bar / history manipulation).
      try {
        localStorage.setItem("cpcnr_active_report", id);
      } catch (error) {
        console.warn("Unable to save the active report page.", error);
      }

      // Simulate async loading delay for skeleton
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
      localStorage.setItem("cpcnr_favorites", JSON.stringify(this.favorites));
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

    onDirtyChange(isDirty) {
      this.isDirty = isDirty;
    },

    handleGlobalExport() {
      ElNotification({
        title: "Exporting Report",
        message: "Preparing export for current report...",
        type: "info",
        position: "bottom-right",
      });
      this.trackAnalytics("export_action", { id: this.activeReportId });
      this.isDirty = false;
    },

    handleGlobalReset() {
      const currentId = this.activeReportId;
      this.activeReportId = null;
      this.$nextTick(() => {
        this.activeReportId = currentId;
      });
      this.isDirty = false;
      this.trackAnalytics("reset_action", { id: currentId });
    },

    // Lifecycle Hooks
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

export default NormCampCentral;

// Fallback mounting logic for standalone testing
if (
  typeof window !== "undefined" &&
  document.getElementById("cpcnr_norm_camp_vue")
) {
  const app = createApp(NormCampCentral);
  app.use(ElementPlus, { zIndex: 99999 });
  app.mount("#cpcnr_norm_camp_vue");
}