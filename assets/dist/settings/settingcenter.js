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
// v8.3 FREE/PRO — ALL settings pages are loaded LAZILY via `loader`
// (dynamic import()). Every registry entry — free OR pro — uses a
// `loader`, never a static `component`. This means flipping a page
// between free and pro is a ONE-LINE change: just set `tier`. The
// loader stays the same; only the gating decision changes.
//
// Why this is safe on BOTH builds:
//   • Free-tier page files are built by BOTH the Free and Pro Vite
//     builds, so their `import()` always resolves.
//   • Pro-tier page files are built ONLY by the Pro Vite build. They
//     are GATED (never imported) on the Free build AND on a Pro
//     build without a valid license — so the missing file is never
//     fetched and nothing throws. (Mirrors main.js::lazyModule.)
//
// The static page imports that used to live here have been removed;
// each module is now fetched on demand via its registry `loader`.
// (Pro-only pages stay commented out below as a reminder.)
// ================================================================

// import DummySettings from "./dummysettings.js";

// ─── v8.3: Pro-only pages (loaded lazily; never imported when gated) ───
// import AIWriterSettings from "./ai/aiwriter.js";                 // tier: "pro"
// import AIWriter from "./ai/aiwriterui.js";                       // tier: "pro"
// import EmailInboxSettings from "../inbox/email/inboxsettings.js"; // tier: "pro"
// ───────────────────────────────────────────────────────────────

// Async dynamic loading for other settings to support code splitting and lazy loading
// const AsyncDummySettings = defineAsyncComponent({
//   loader: () => import("./dummysettings.js"),
//   loadingComponent: {
//     template:
//       '<div class="cpset_loading-placeholder"><i class="fas fa-spinner fa-spin"></i> Loading Settings Module...</div>',
//   },
//   errorComponent: {
//     template:
//       '<div class="cpset_error-placeholder">Failed to load settings component.</div>',
//   },
//   delay: 200,
//   timeout: 10000,
// });

/* ================================================================
 * v8.3 FREE/PRO GATING (Settings Center)
 * ----------------------------------------------------------------
 * Mirrors the SPA's free/pro segregation engine (see main.js::
 * isModuleGated / lazyModule / FreeProFallback and class-ccsp-spa
 * .php::get_modules_config / get_freepro_fallbacks).
 *
 * The SPA exposes its load state on window.CCSP_MAILER_SPA. We read
 * that single global here so the Settings Center behaves identically
 * to the SPA nav:
 *
 *   • Pro build + valid license (freePro.hasProAccess === true)
 *       → NOTHING is gated. Every settings page (including pro-only
 *         ones) loads its real component normally.
 *   • Pro build + invalid/unactivated license (hasProAccess === false)
 *       → Pro-tier pages (`tier: "pro"`) are GATED and show the
 *         CpsetFreeProFallback card with an "Activate License" button
 *         that opens the in-app license page. Free pages still load.
 *   • Free build (freePro.isProBuild === false)
 *       → Any registry entry with `tier: "pro"` is GATED. Its real
 *         JS/CSS may be absent from the free Vite build, so we MUST
 *         NOT import it. We render the CpsetFreeProFallback upgrade
 *         card instead (the import() is never attempted).
 *       → Pages with `tier: "free"` (the default) always load
 *         normally in both builds.
 *
 * Every registry entry carries a `tier: "free" | "pro"` field. To
 * flip a page, just change its tier — no other wiring is needed
 * (every entry already has a `loader`, so no component/loader swap).
 * A missing `tier` is treated as `"free"` (safe default).
 *
 * The fallback content has a `default` plus page-specific entries
 * (aiwriter / email-inbox). If a page has its own fallback it is
 * shown; otherwise the default fallback is shown. Page-specific
 * content from the SPA (window.CCSP_MAILER_SPA.freePro.fallbacks
 * [<moduleKey>]) is merged over our built-in defaults, so the PHP
 * side can override copy via the `ccsp_spa_freepro_fallbacks`
 * filter without touching JS.
 * ================================================================ */

const CCSP_RAW =
  typeof window !== "undefined" && window.CCSP_MAILER_SPA
    ? window.CCSP_MAILER_SPA
    : {};

// Pro build = true on the Pro Vite build (CCSP_MAILER_ISPRO).
function cpsetIsProBuild() {
  return !!(CCSP_RAW.freePro && CCSP_RAW.freePro.isProBuild);
}

// "Active Pro" = Pro build AND a valid license. Drives whether a
// pro-tier page is gated (false here → gated) and whether the
// fallback CTA says "Upgrade to Pro" (free build) or "Activate
// License" (pro build + invalid license).
function cpsetHasProAccess() {
  return !!(CCSP_RAW.freePro && CCSP_RAW.freePro.hasProAccess);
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
const CPSET_UPGRADE_URL = "#"; // ← replace with your upgrade/pricing URL

// "Upgrade to Pro" link — used on the FREE build. Honors the manual
// CPSET_UPGRADE_URL first, then falls back to the SPA license page.
function cpsetGetUpgradeUrl() {
  if (CPSET_UPGRADE_URL && CPSET_UPGRADE_URL !== "#") {
    return CPSET_UPGRADE_URL;
  }
  const fp = CCSP_RAW.freePro || {};
  if (fp.licensePageUrl) return fp.licensePageUrl;
  const lic = CCSP_RAW.license || {};
  if (lic.pageUrl) return lic.pageUrl;
  return "#";
}

// "Activate License" link — used on a PRO build with an invalid /
// unactivated license. Always prefers the in-app license page, then
// falls back to the manual upgrade URL.
function cpsetGetActivateUrl() {
  const fp = CCSP_RAW.freePro || {};
  if (fp.licensePageUrl) return fp.licensePageUrl;
  const lic = CCSP_RAW.license || {};
  if (lic.pageUrl) return lic.pageUrl;
  if (CPSET_UPGRADE_URL && CPSET_UPGRADE_URL !== "#") {
    return CPSET_UPGRADE_URL;
  }
  return "#";
}

// Where the "Back to Dashboard" button should land when no router is
// available (e.g. the legacy standalone mount). The SPA app root is
// admin.php?page=ccsp-mailer-app and its dashboard route is #/ —
// built from wpAdminUrl exactly like class-ccsp-spa.php builds the
// license URL. Override the slug via CCSP_RAW.appSlug if needed.
function cpsetGetDashboardUrl() {
  const raw = CCSP_RAW || {};
  if (raw.dashboardUrl) return raw.dashboardUrl;
  if (raw.appUrl) return raw.appUrl;
  const wpAdminUrl = raw.wpAdminUrl || "";
  if (wpAdminUrl) {
    const slug = raw.appSlug || "ccsp-mailer-app";
    return wpAdminUrl + "admin.php?page=" + slug + "#/";
  }
  return "";
}

// Map a Settings Center page id → the SPA module key whose per-page
// fallback content lives in window.CCSP_MAILER_SPA.freePro.fallbacks.
const CPSET_FALLBACK_MODULE_MAP = {
  aiwritersettings: "aiwriter",
  aiwriterui: "aiwriter",
  emailinboxsettings: "email-inbox",
};

// Built-in fallback copy (used when the SPA did not ship one for the
// page, or when running outside the SPA entirely). Shape matches the
// SPA fallback object: { title, headline, description, bullets, icon }.
// The `default` entry is shown for any gated page that has no
// page-specific entry of its own.
const CPSET_BUILTIN_FALLBACKS = {
  default: {
    icon: "fa-lock",
    headline: "This page is part of CloudCusp Mailer Pro",
    description:
      "Upgrade to Pro to unlock this settings page along with advanced automation, AI tools, and integrations.",
    bullets: [
      "Advanced AI Writer tools and presets",
      "Dedicated Email Inbox management",
      "Priority support and regular updates",
    ],
  },
  aiwriter: {
    icon: "fa-feather-alt",
    headline: "AI Writer Settings — a Pro feature",
    description:
      "The AI Writer generates subject lines, email copy and campaign ideas from natural-language prompts. Upgrade to Pro to configure providers, models and tone presets.",
    bullets: [
      "Multiple AI providers (OpenAI, Anthropic, and more)",
      "Tone, length and persona presets",
      "Subject-line and full-body generation",
      "Per-brand prompt templates",
    ],
  },
  "email-inbox": {
    icon: "fa-inbox",
    headline: "Email Inbox Settings — a Pro feature",
    description:
      "Connect and manage shared inboxes, IMAP/SMTP accounts and conversation routing. Upgrade to Pro to configure inbound mailboxes and reply automation.",
    bullets: [
      "Unlimited IMAP/SMTP mailbox connections",
      "Per-mailbox sender identities",
      "Conversation threading and assignment",
      "Automated reply and forwarding rules",
    ],
  },
};

// Resolve the fallback content for a settings page id.
// Page-specific content wins over `default`; within each, builtin
// defaults are merged first then SPA-supplied (remote) overrides win.
// If a page has NO specific entry at all, only `default` is used.
function cpsetGetFallbackContent(settingsId) {
  const fp = CCSP_RAW.freePro || {};
  const remote = fp.fallbacks || {};
  const moduleKey = CPSET_FALLBACK_MODULE_MAP[settingsId] || "default";
  const hasSpecific = !!(
    CPSET_BUILTIN_FALLBACKS[moduleKey] || remote[moduleKey]
  );
  const resolvedKey = hasSpecific ? moduleKey : "default";
  const builtinDef = CPSET_BUILTIN_FALLBACKS.default || {};
  const builtinSpec = CPSET_BUILTIN_FALLBACKS[resolvedKey] || {};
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
function cpsetIsSettingsGated(set) {
  if (!set) return false;
  if ((set.tier || "free") !== "pro") return false;
  // Pro-tier page: gated whenever the user lacks Pro access — on the
  // Free build OR on a Pro build without a valid license. In both
  // cases the CpsetFreeProFallback card is shown (its CTA says
  // "Upgrade to Pro" on Free builds and "Activate License" on Pro
  // builds without a valid license). The real Pro JS is never
  // imported while access is missing.
  if (cpsetHasProAccess()) return false;
  return true;
}

// Cache of defineAsyncComponent wrappers for settings pages. All
// registry entries use a loader now (free + pro). Only ever
// consulted when the page is NOT gated, so the file is guaranteed to
// exist when import() runs (pro page files exist on the Pro build;
// free page files exist on both builds).
const cpsetAsyncComponentCache = Object.create(null);

function cpsetGetAsyncComponent(set) {
  if (!set || typeof set.loader !== "function") return null;
  if (cpsetAsyncComponentCache[set.id]) return cpsetAsyncComponentCache[set.id];
  const asyncComp = defineAsyncComponent({
    loader: set.loader,
    loadingComponent: {
      template:
        '<div class="cpset_loading-placeholder"><i class="fas fa-spinner fa-spin"></i> Loading Settings Module...</div>',
    },
    errorComponent: {
      template:
        '<div class="cpset_error-placeholder"><i class="fas fa-exclamation-triangle"></i> Failed to load this settings module.</div>',
    },
    delay: 200,
    timeout: 30000,
  });
  cpsetAsyncComponentCache[set.id] = asyncComp;
  return asyncComp;
}

// The fallback component — a beautiful upgrade card rendered in
// place of a gated settings page. Mirrors the SPA's FreeProFallback
// render but as a single prop-driven component. Includes a
// router-aware "Back to Dashboard" button that falls back to a URL
// when no Vue Router is available (legacy standalone mount).
const CpsetFreeProFallback = {
  name: "CpsetFreeProFallback",
  props: {
    settingsId: { type: String, default: "" },
    title: { type: String, default: "" },
    icon: { type: String, default: "fa-cog" },
  },
  computed: {
    fallback() {
      return cpsetGetFallbackContent(this.settingsId);
    },
    displayIcon() {
      return this.fallback.icon || this.icon || "fa-lock";
    },
    moduleTitle() {
      return this.title || this.fallback.title || "Pro Feature";
    },
    headline() {
      return (
        this.fallback.headline ||
        "This page is part of CloudCusp Mailer Pro"
      );
    },
    description() {
      return (
        this.fallback.description ||
        "Upgrade to Pro to unlock this settings page."
      );
    },
    bullets() {
      return Array.isArray(this.fallback.bullets) ? this.fallback.bullets : [];
    },
    upgradeHref() {
      // Pro build + invalid license → in-app license page (Activate).
      // Free build → manual upgrade link (Upgrade to Pro).
      if (cpsetIsProBuild() && !cpsetHasProAccess()) {
        return cpsetGetActivateUrl();
      }
      return cpsetGetUpgradeUrl();
    },
    upgradeLabel() {
      // Pro build + invalid license → "Activate". Free build → "Upgrade".
      if (cpsetIsProBuild() && !cpsetHasProAccess()) {
        return "Activate License";
      }
      return "Upgrade to Pro";
    },
    badgeLabel() {
      return "Pro";
    },
    footnote() {
      return cpsetIsProBuild() && !cpsetHasProAccess()
        ? "Activate your license to unlock this settings page."
        : "The free build does not include this settings page. Upgrade to Pro to access it.";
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
      const url = cpsetGetDashboardUrl();
      if (url) {
        window.location.href = url;
      }
    },
  },
  template: `
    <div class="cpset-freepro-fallback">
      <div class="cpset-freepro-fallback__glow"></div>
      <div class="cpset-freepro-fallback__card">
        <div class="cpset-freepro-fallback__header">
          <div class="cpset-freepro-fallback__icon">
            <i :class="['fas', displayIcon]"></i>
          </div>
          <span class="cpset-freepro-fallback__badge">{{ badgeLabel }}</span>
        </div>
        <div class="cpset-freepro-fallback__module">{{ moduleTitle }}</div>
        <h2 class="cpset-freepro-fallback__headline">{{ headline }}</h2>
        <p class="cpset-freepro-fallback__desc">{{ description }}</p>
        <ul v-if="bullets.length" class="cpset-freepro-fallback__bullets">
          <li
            v-for="(b, i) in bullets"
            :key="i"
            class="cpset-freepro-fallback__bullet"
          >
            <span class="cpset-freepro-fallback__bullet-icon">
              <i class="fas fa-check"></i>
            </span>
            <span class="cpset-freepro-fallback__bullet-text">{{ b }}</span>
          </li>
        </ul>
        <div class="cpset-freepro-fallback__actions">
          <button class="cpset-freepro-fallback__cta" @click="goUpgrade">
            <i class="fas fa-crown"></i>
            <span>{{ upgradeLabel }}</span>
          </button>
          <button class="cpset-freepro-fallback__back" @click="goDashboard">
            <i class="fas fa-arrow-left"></i>
            <span>Back to Dashboard</span>
          </button>
        </div>
        <p class="cpset-freepro-fallback__footnote">{{ footnote }}</p>
      </div>
    </div>
  `,
};

/* ================================================================
 * Centralized Settings Registry
 * ----------------------------------------------------------------
 * Single source of truth for all settings pages. Every entry has the
 * SAME shape so new pages drop in uniformly:
 *
 *   {
 *     id:           "unique-id",
 *     title:        "Page Title",
 *     category:     "Group Name",          // nav grouping
 *     icon:         "fas fa-...",
 *     tier:         "free" | "pro",        // v8.3 gating flag
 *     loader:       () => import("./x.js"),// EVERY entry uses a loader
 *     permissions:  ["manage_settings"],
 *     badge:        null | "New" | "Setup",
 *     sortOrder:    1,
 *     enabled:      true,
 *     // parentCategory: "System",          // optional nested parent
 *     // version:        "1.0.0",           // optional
 *   }
 *
 * To flip a page between free and pro, change ONLY its `tier`. The
 * loader stays the same on both tiers — that is the whole point of
 * every entry using a loader. A missing `tier` defaults to "free".
 *
 *   • tier "free" → file is built by BOTH Free and Pro Vite builds;
 *     its loader always resolves; never gated.
 *   • tier "pro"  → file is built ONLY by the Pro build. Gated (never
 *     imported) on the Free build AND on a Pro build without a valid
 *     license; the CpsetFreeProFallback card is shown instead.
 * ================================================================ */
const settingsRegistry = reactive([
  {
    id: "businessinfo",
    title: "Business Info",
    category: "Core Settings",
    icon: "fas fa-building",
    tier: "free",
    loader: () => import("./core/businessinfo.js"),
    permissions: ["manage_settings"],
    badge: null,
    sortOrder: 1,
    enabled: true,
    // parentCategory: "System",
    // version: "1.0.0",
  },
  {
    id: "emailservice",
    title: "Email Service",
    category: "Core Settings",
    icon: "fas fa-envelope",
    tier: "free",
    loader: () => import("./core/emailservice.js"),
    permissions: ["manage_settings"],
    badge: "Setup",
    sortOrder: 1,
    enabled: true,
    // parentCategory: "System",
    // version: "1.0.0",
  },
  {
    id: "senderidentity",
    title: "Sender Identity",
    category: "Core Settings",
    icon: "fas fa-envelope-open-text",
    tier: "free",
    loader: () => import("./core/senderidentity.js"),
    permissions: ["manage_settings"],
    badge: null,
    sortOrder: 1,
    enabled: true,
    // parentCategory: "System",
    // version: "1.0.0",
  },
  {
    id: "crmdigest",
    title: "CRM Digest",
    category: "Core Settings",
    icon: "fas fa-newspaper",
    tier: "pro",
    loader: () => import("./core/crmdigest.js"),
    permissions: ["manage_settings"],
    badge: null,
    sortOrder: 1,
    enabled: true,
    // parentCategory: "System",
    // version: "1.0.0",
  },
  {
    id: "subscription-form",
    title: "Subscription Form",
    category: "Management",
    icon: "fas fa-list-alt",
    tier: "free",
    loader: () => import("./management/general.js"),
    permissions: ["manage_settings"],
    badge: null,
    sortOrder: 1,
    enabled: true,
    // parentCategory: "System",
    // version: "1.0.0",
  },
  {
    id: "rolespermissions",
    title: "Roles & Permissions",
    category: "Management",
    icon: "fas fa-user-shield",
    tier: "pro",
    loader: () => import("./management/roles.js"),
    permissions: ["manage_settings"],
    badge: null,
    sortOrder: 1,
    enabled: true,
    // parentCategory: "System",
    // version: "1.0.0",
  },
  {
    id: "doubleoptin",
    title: "Double Opt-in",
    category: "Management",
    icon: "fas fa-check-double",
    tier: "free",
    loader: () => import("./management/doubleoptin.js"),
    permissions: ["manage_settings"],
    badge: null,
    sortOrder: 1,
    enabled: true,
    // parentCategory: "System",
    // version: "1.0.0",
  },
  {
    id: "userpreferences",
    title: "User Preferences",
    category: "Management",
    icon: "fas fa-user-cog",
    tier: "free",
    loader: () => import("./management/user_preference.js"),
    permissions: ["manage_settings"],
    badge: null,
    sortOrder: 1,
    enabled: true,
    // parentCategory: "System",
    // version: "1.0.0",
  },
  {
    id: "geography",
    title: "Geography",
    category: "Management",
    icon: "fas fa-globe",
    tier: "pro",
    loader: () => import("./management/compliance.js"),
    permissions: ["manage_settings"],
    badge: null,
    sortOrder: 1,
    enabled: true,
    // parentCategory: "System",
    // version: "1.0.0",
  },
  {
    id: "cronmanager",
    title: "Cron Manager",
    category: "Management",
    icon: "fas fa-clock",
    tier: "free",
    loader: () => import("./management/cronmanager.js"),
    permissions: ["manage_settings"],
    badge: null,
    sortOrder: 1,
    enabled: true,
    // parentCategory: "System",
    // version: "1.0.0",
  },
  {
    id: "systemtools",
    title: "System Tools",
    category: "System",
    icon: "fas fa-tools",
    tier: "free",
    loader: () => import("./system/systemtools.js"),
    permissions: ["manage_settings"],
    badge: null,
    sortOrder: 1,
    enabled: true,
    // parentCategory: "System",
    // version: "1.0.0",
  },
  {
    id: "advancedsettings",
    title: "Advanced Settings",
    category: "System",
    icon: "fas fa-atom",
    tier: "pro",
    loader: () => import("./system/advancedsetting.js"),
    permissions: ["manage_settings"],
    badge: null,
    sortOrder: 1,
    enabled: true,
    // parentCategory: "System",
    // version: "1.0.0",
  },
  {
    id: "debugsettings",
    title: "Debug Settings",
    category: "System",
    icon: "fas fa-bug",
    tier: "free",
    loader: () => import("./system/debugview.js"),
    permissions: ["manage_settings"],
    badge: null,
    sortOrder: 3,
    enabled: true,
    // parentCategory: "System",
    // version: "1.0.0",
  },
  {
    // v8.3: Pro-only page. Loaded lazily via `loader` so its JS is
    // never fetched on the Free build (where the file is absent).
    // On the Free build — OR on a Pro build without a valid license —
    // the CpsetFreeProFallback card is shown.
    id: "aiwritersettings",
    title: "AI Writer Settings",
    category: "AI Tools",
    icon: "fas fa-feather-alt",
    tier: "pro",
    loader: () => import("./ai/aiwriter.js"),
    permissions: ["manage_settings"],
    badge: null,
    sortOrder: 3,
    enabled: true,
    // parentCategory: "System",
    // version: "1.0.0",
  },
  {
    // v8.3: Pro-only page. Loaded lazily via `loader`.
    id: "aiwriterui",
    title: "AI Writer Chat",
    category: "AI Tools",
    icon: "fas fa-comments",
    tier: "pro",
    loader: () => import("./ai/aiwriterui.js"),
    permissions: ["manage_settings"],
    badge: null,
    sortOrder: 3,
    enabled: true,
    // parentCategory: "System",
    // version: "1.0.0",
  },
  {
    // v8.3: Pro-only page. Loaded lazily via `loader`.
    id: "emailinboxsettings",
    title: "Email Inbox Settings",
    category: "Inboxes",
    icon: "fas fa-inbox",
    tier: "pro",
    loader: () => import("../inbox/email/inboxsettings.js"),
    permissions: ["manage_settings"],
    badge: null,
    sortOrder: 3,
    enabled: true,
    // parentCategory: "System",
    // version: "1.0.0",
  },
]);

const SettingsCenter = {
  template: `
    <div 
        class="cpset_center" 
        :class="{ 'cpset_collapsed': isCollapsed, 'cpset_mobile-open': isMobileOpen }"
        @keydown="handleKeydown"
    >
        <!-- Mobile Toggle -->
        <el-button class="cpset_mobile-toggle" type="primary" circle @click="isMobileOpen = !isMobileOpen" aria-label="Toggle navigation">
            <i class="fas" :class="isMobileOpen ? 'fa-times' : 'fa-bars'"></i>
        </el-button>

        <!-- Overlay for Mobile -->
        <div v-if="isMobileOpen" class="cpset_overlay" @click="isMobileOpen = false"></div>

        <!-- LEFT NAVIGATION PANEL (20%) -->
        <aside 
            class="cpset_sidebar" 
            aria-label="Settings Navigation"
            role="navigation"
            :style="{ width: isCollapsed ? '44px' : '280px' }"
        >
            <div class="cpset_sidebar-header">
                <h2 v-if="!isCollapsed" class="cpset_sidebar-title">
                    <i class="fas fa-cogs"></i> Settings Center
                </h2>
                <el-tooltip :content="isCollapsed ? 'Expand' : 'Collapse'" placement="right">
                    <el-button class="cpset_collapse-btn" type="text" @click="toggleCollapse" aria-label="Collapse menu">
                        <i class="fas" :class="isCollapsed ? 'fa-chevron-right' : 'fa-chevron-left'"></i>
                    </el-button>
                </el-tooltip>
            </div>

            <div class="cpset_search-wrapper" v-if="!isCollapsed">
                <el-input 
                    v-model="searchQuery" 
                    placeholder="Search settings..." 
                    clearable
                    aria-label="Search settings"
                >
                    <template #prefix><i class="fas fa-search"></i></template>
                </el-input>
            </div>

            <div class="cpset_nav-scroll" ref="navScroll">
                <!-- Favorites Section -->
                <div v-if="favorites.length > 0 && !searchQuery && !isCollapsed" class="cpset_nav-parent-group">
                    <div class="cpset_parent-title">
                        <i class="fas fa-star"></i> Favorites
                    </div>
                    <div 
                        v-for="set in favoritesList" 
                        :key="'fav-'+set.id" 
                        class="cpset_nav-item" 
                        :class="{ 'active': activeSettingsId === set.id, 'is-gated': isSettingsGated(set) }"
                        @click="selectSettings(set.id)"
                        tabindex="0"
                        @keyup.enter="selectSettings(set.id)"
                        :aria-current="activeSettingsId === set.id ? 'page' : false"
                    >
                        <i :class="set.icon" class="cpset_nav-icon"></i>
                        <span class="cpset_nav-text">{{ set.title }}</span>
                        <i
                          v-if="isSettingsGated(set)"
                          class="fas fa-lock cpset_nav-lock"
                          aria-label="Pro feature — click to see upgrade options"
                        ></i>
                        <i class="fas fa-star cpset_fav-icon active" @click.stop="toggleFavorite(set.id)"></i>
                    </div>
                </div>

                <!-- Nested Categories -->
                <div v-for="(categories, parentCat) in filteredNestedSettings" :key="parentCat" class="cpset_nav-parent-group">
                    <div 
                        v-if="!isCollapsed" 
                        class="cpset_parent-title" 
                        style ="display:none !important"
                        @click="toggleCategoryExpand(parentCat)"
                        role="button"
                        :aria-expanded="isCategoryExpanded(parentCat)"
                    >
                        <i class="fas fa-chevron-down cpset_expand-arrow" :class="{ 'cpset_collapsed-arrow': !isCategoryExpanded(parentCat) }"></i>
                        <i class="fas fa-folder"></i> {{ parentCat }}
                    </div>
                    
                    <div v-show="isCategoryExpanded(parentCat) || isCollapsed || searchQuery">
                        <div v-for="(settings, cat) in categories" :key="cat" class="cpset_nav-group">
                            <div 
                                v-if="!isCollapsed" 
                                class="cpset_group-title" 
                                @click="toggleCategoryExpand(parentCat + '__' + cat)"
                                role="button"
                                :aria-expanded="isCategoryExpanded(parentCat + '__' + cat)"
                            >
                               <div class="cpset_group-content">
                                    {{ cat }} <span class="cpset_group-counter">{{ settings.length }}</span>
                                </div>

                                <i class="fas fa-chevron-down cpset_expand-arrow" :class="{ 'cpset_collapsed-arrow': !isCategoryExpanded(parentCat + '__' + cat) }"></i>

                            </div>
                            
                            <div v-show="isCategoryExpanded(parentCat + '__' + cat) || isCollapsed || searchQuery">
                                <div 
                                    v-for="set in settings" 
                                    :key="set.id" 
                                    class="cpset_nav-item" 
                                    :class="{ 'active': activeSettingsId === set.id, 'is-gated': isSettingsGated(set) }"
                                    @click="selectSettings(set.id)"
                                    tabindex="0"
                                    @keyup.enter="selectSettings(set.id)"
                                    :aria-current="activeSettingsId === set.id ? 'page' : false"
                                >
                                    <el-tooltip v-if="isCollapsed" :content="set.title" placement="right">
                                        <i :class="set.icon" class="cpset_nav-icon"></i>
                                    </el-tooltip>
                                    <i v-else :class="set.icon" class="cpset_nav-icon"></i>
                                    
                                    <span v-if="!isCollapsed" class="cpset_nav-text">{{ set.title }}</span>
                                    
                                    <el-tag v-if="set.badge && !isCollapsed" size="mini" effect="plain" class="cpset_badge" :type="getBadgeType(set.badge)">{{ set.badge }}</el-tag>

                                    <i
                                      v-if="!isCollapsed && isSettingsGated(set)"
                                      class="fas fa-lock cpset_nav-lock"
                                      aria-label="Pro feature — click to see upgrade options"
                                    ></i>
                                    
                                    <i 
                                        v-if="!isCollapsed" 
                                        class="fas cpset_fav-icon" 
                                        :class="favorites.includes(set.id) ? 'fa-star active' : 'fa-star'"
                                        @click.stop="toggleFavorite(set.id)"
                                        :aria-label="favorites.includes(set.id) ? 'Remove from favorites' : 'Add to favorites'"
                                    ></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- No Results -->
                <div v-if="Object.keys(filteredNestedSettings).length === 0 && !isCollapsed" class="cpset_no-results">
                    <i class="fas fa-search"></i>
                    <p>No settings found matching "{{ searchQuery }}".</p>
                </div>
            </div>
        </aside>

        <!-- RIGHT SETTINGS CONTENT AREA (80%) -->
        <main class="cpset_content" role="main">
            <div class="cpset_content-header">
                <div class="cpset_header-left">
                    <h1 v-if="activeSettings">{{ activeSettings.title }}</h1>
                    <el-tag v-if="activeSettings && activeSettings.version" size="small" type="info" effect="plain">v{{ activeSettings.version }}</el-tag>
                </div>
                <div class="cpset_header-right">
                   <!--  <el-button v-if="activeSettings" @click="handleGlobalReset" type="warning" plain size="small">
                        <i class="fas fa-undo"></i> Reset Page
                    </el-button> -->
                    <el-button v-if="activeSettings" @click="handleGlobalSave" type="success" size="small" :disabled="!isDirty">
                        <i class="fas fa-save"></i> Save All
                    </el-button>
                </div>
            </div>
            
            <div class="cpset_content-body" ref="contentScroll">
                <!-- Error Boundary -->
                <div v-if="boundaryError" class="cpset_error-state">
                    <i class="fas fa-exclamation-triangle"></i>
                    <h3>Application Error</h3>
                    <p>{{ boundaryError }}</p>
                    <el-button type="primary" @click="boundaryError = null">Clear Error</el-button>
                </div>

                <!-- Loading Skeleton -->
                <div v-else-if="isLoading" class="cpset_skeleton">
                    <el-skeleton :rows="12" animated />
                </div>

                <!-- Empty State -->
                <div v-else-if="!activeSettings" class="cpset_empty-state">
                    <i class="fas fa-cogs"></i>
                    <h3>Welcome to Settings Center</h3>
                    <p>Select a settings page from the left panel to configure your CRM.</p>
                </div>

                <!-- Dynamic Settings Rendering with Keep-Alive for Caching -->
                <!-- v8.3: activeSettingsComponent resolves to the real
                     component (free page, or pro page when Pro access
                     is granted) OR to the CpsetFreeProFallback card
                     (pro page on a Free build OR on a Pro build without
                     a valid license). The gated path never triggers the
                     pro page's dynamic import(), so a missing file on
                     the Free build cannot throw. -->
                <keep-alive v-else>
                    <component 
                        :is="activeSettingsComponent" 
                        :key="activeSettings.id"
                        v-bind="activeSettingsComponentProps"
                        @dirty-change="onDirtyChange"
                        @settings-loaded="onSettingsLoaded"
                        @settings-error="onSettingsError"
                    />
                </keep-alive>
            </div>
        </main>
    </div>
  `,

  setup() {
    // Global Error Boundary
    const boundaryError = ref(null);
    onErrorCaptured((err) => {
      console.error("Settings Center Error Boundary:", err);
      boundaryError.value =
        err.message ||
        "An unknown error occurred while rendering the settings module.";
      return false; // Prevent error from propagating further
    });

    return { boundaryError };
  },

  data() {
    return {
      isCollapsed: false,
      isMobileOpen: false,
      searchQuery: "",
      activeSettingsId: null,
      isLoading: false,
      isDirty: false,
      favorites: [],
      recentlyViewed: [],
      expandedCategories: {}, // Object map for expanded state persistence
      userPermissions: ["manage_settings", "developer"], // Mock permissions
      settingsRegistry: settingsRegistry,
    };
  },

  computed: {
    activeSettings() {
      return this.settingsRegistry.find((r) => r.id === this.activeSettingsId);
    },

    // v8.3: Resolve the actual component to render for the active
    // settings page. Gated pro pages (Free build, OR Pro build with
    // no valid license) get the fallback card; non-gated pages get
    // the lazily-loaded async component via their `loader`.
    activeSettingsComponent() {
      const set = this.activeSettings;
      if (!set) return null;
      if (cpsetIsSettingsGated(set)) {
        return CpsetFreeProFallback;
      }
      if (typeof set.loader === "function") {
        return cpsetGetAsyncComponent(set);
      }
      return set.component || null;
    },

    // v8.3: Props forwarded to the rendered component. Only the
    // fallback consumes props (settingsId/title/icon); real settings
    // components ignore extra attributes (they declare no such props,
    // so Vue's fallthrough attrs go to their root element harmlessly,
    // and an empty object means nothing is forwarded anyway).
    activeSettingsComponentProps() {
      const set = this.activeSettings;
      if (!set) return {};
      if (cpsetIsSettingsGated(set)) {
        return {
          settingsId: set.id,
          title: set.title,
          icon: set.icon,
        };
      }
      return {};
    },

    // Filtered and nested structure for navigation
    filteredNestedSettings() {
      const tree = {};
      const term = this.searchQuery.toLowerCase();

      this.settingsRegistry.forEach((set) => {
        if (!set.enabled) return;
        // Check permissions
        if (!set.permissions.some((p) => this.userPermissions.includes(p)))
          return;
        // Search filter
        if (
          term &&
          !set.title.toLowerCase().includes(term) &&
          !set.category.toLowerCase().includes(term)
        )
          return;

        const parent = set.parentCategory || "General";
        const cat = set.category || "Uncategorized";

        if (!tree[parent]) tree[parent] = {};
        if (!tree[parent][cat]) tree[parent][cat] = [];

        tree[parent][cat].push(set);
      });

      // Sort settings by sortOrder
      Object.keys(tree).forEach((p) => {
        Object.keys(tree[p]).forEach((c) => {
          tree[p][c].sort((a, b) => (a.sortOrder || 99) - (b.sortOrder || 99));
        });
      });

      return tree;
    },

    favoritesList() {
      return this.favorites
        .map((id) => this.settingsRegistry.find((r) => r.id === id))
        .filter(
          (r) =>
            r &&
            r.enabled &&
            r.permissions.some((p) => this.userPermissions.includes(p)),
        );
    },
  },

mounted() {
  // Restore the collapse state
  const savedCollapse = localStorage.getItem("cpset_collapsed");
  if (savedCollapse !== null) {
    this.isCollapsed = JSON.parse(savedCollapse);
  }

  // Restore favorites
  const savedFavs = localStorage.getItem("cpset_favorites");
  if (savedFavs) {
    this.favorites = JSON.parse(savedFavs);
  }

  // Restore expanded categories
  const savedExpanded = localStorage.getItem("cpset_expanded_categories");
  if (savedExpanded) {
    this.expandedCategories = JSON.parse(savedExpanded);
  }

  // Restore the last selected settings page without changing the SPA URL.
  const savedSettingsId = localStorage.getItem("cpset_active_settings");
  const savedSettings = this.settingsRegistry.find(
    (item) =>
      item.id === savedSettingsId &&
      item.enabled &&
      item.permissions.some((permission) =>
        this.userPermissions.includes(permission)
      )
  );

  if (savedSettings) {
    this.activeSettingsId = savedSettings.id;
  } else {
    const firstSettings = this.settingsRegistry.find(
      (item) =>
        item.enabled &&
        item.permissions.some((permission) =>
          this.userPermissions.includes(permission)
        )
    );

    this.activeSettingsId = firstSettings ? firstSettings.id : null;
  }
},

  beforeUnmount() {

  },

  methods: {
    // Plugin Extensibility: Allow external registration
    registerSettingsPage(config) {
      const exists = this.settingsRegistry.find((r) => r.id === config.id);
      if (!exists) {
        this.settingsRegistry.push(config);
      }
    },

    // v8.3: Gating check exposed to the template (nav lock indicator).
    isSettingsGated(set) {
      return cpsetIsSettingsGated(set);
    },

    toggleCollapse() {
      this.isCollapsed = !this.isCollapsed;
      localStorage.setItem("cpset_collapsed", JSON.stringify(this.isCollapsed));
    },

    // Category Expansion Logic
    isCategoryExpanded(key) {
      // If searching, auto-expand everything for better UX
      if (this.searchQuery) return true;
      // Default to true if not explicitly set to false
      return this.expandedCategories[key] !== false;
    },

    toggleCategoryExpand(key) {
      // Use $set equivalent for reactive object property addition in Vue 3
      this.expandedCategories[key] = !this.isCategoryExpanded(key);
      localStorage.setItem(
        "cpset_expanded_categories",
        JSON.stringify(this.expandedCategories),
      );
    },

    selectSettings(id) {
      if (this.activeSettingsId === id) return;

      this.isLoading = true;
      this.activeSettingsId = id;
      this.isMobileOpen = false;
      this.isDirty = false; // Reset dirty state on navigation

      // Update recently viewed
      if (!this.recentlyViewed.includes(id)) {
        this.recentlyViewed.unshift(id);
        if (this.recentlyViewed.length > 5) this.recentlyViewed.pop();
      }
        // Remember internally, without changing the browser URL.

      try {
        localStorage.setItem("cpset_active_settings", id);
      } catch (error) {
        console.warn("Unable to save the active settings page.", error);
      }
      // Simulate async loading delay for skeleton
      setTimeout(() => {
        this.isLoading = false;
        this.trackAnalytics("settings_view", { id, timestamp: Date.now() });
      }, 300);
    },


    toggleFavorite(id) {
      const index = this.favorites.indexOf(id);
      if (index > -1) {
        this.favorites.splice(index, 1);
      } else {
        this.favorites.push(id);
      }
      localStorage.setItem("cpset_favorites", JSON.stringify(this.favorites));
    },

    getBadgeType(badge) {
      const types = {
        New: "success",
        Setup: "warning",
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

    handleGlobalSave() {
      ElNotification({
        title: "Saving Settings",
        message: "Attempting to save all changes...",
        type: "info",
        position: "bottom-right",
      });
      this.trackAnalytics("save_action", { id: this.activeSettingsId });
      this.isDirty = false; // Assume save success resets dirty state
    },

    handleGlobalReset() {
      // By changing the key, we force remount of the cached component, resetting its internal state
      const currentId = this.activeSettingsId;
      this.activeSettingsId = null;
      this.$nextTick(() => {
        this.activeSettingsId = currentId;
      });
      this.isDirty = false;
      this.trackAnalytics("reset_action", { id: currentId });
    },

    // Lifecycle Hooks
    onSettingsLoaded(data) {
      this.trackAnalytics("settings_loaded", data);
    },
    onSettingsError(err) {
      ElNotification({
        title: "Settings Error",
        message: err.message,
        type: "error",
      });
    },

    trackAnalytics(event, payload) {
      // Future hook for CRM analytics integration
      console.log(`[Settings] ${event}:`, payload);
    },

    handleKeydown(e) {
      // Basic Keyboard navigation: Alt + C to toggle collapse
      if (e.altKey && e.key.toLowerCase() === "c") {
        this.toggleCollapse();
      }
    },
  },
};


// OLd legacy way needed to show via teh settings.php file 
// const app = createApp(SettingsCenter);

// app.use(ElementPlus, {
//   zIndex: 99999,
// });

// // Mount directly without export default
// app.mount("#cpset_settings_center_vue");

// OLd legacy way needed to show via teh settings.php file 


// New way for both legacy way and spa way 

// Export the component for the SPA.
// The SPA dynamically imports this module and renders it through RouterView.
export { SettingsCenter };
export default SettingsCenter;

// Mount automatically only on the legacy WordPress settings page.
// The SPA page intentionally has no cpset_settings_center_vue element.
function mountLegacySettingsCenter() {
  const mountEl = document.getElementById("cpset_settings_center_vue");

  if (!mountEl || mountEl.__ccspSettingsMounted) {
    return;
  }

  mountEl.__ccspSettingsMounted = true;

  const app = createApp(SettingsCenter);

  app.use(ElementPlus, {
    zIndex: 99999,
  });

  app.mount(mountEl);
}

if (typeof window !== "undefined" && typeof document !== "undefined") {
  if (document.readyState === "loading") {
    document.addEventListener(
      "DOMContentLoaded",
      mountLegacySettingsCenter,
      { once: true }
    );
  } else {
    mountLegacySettingsCenter();
  }
}


// New way for both legacy and spa way 