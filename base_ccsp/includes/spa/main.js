/**
 * CloudCusp Mailer SPA — main.js v7 (NESTED HEADER NAV + STREAMLINED ERRORS)
 * ================================================================
 *
 * WHAT'S NEW IN v7 (compared to v6):
 *
 *   1. NESTED MULTI-LEVEL HEADER NAV — AppHeaderNav is now a real
 *      recursive menu. Every top-level pill may carry a `children` array,
 *      and every child may carry its OWN `children` array, to any depth.
 *      So the header can finally mirror a proper IA, e.g.:
 *
 *          Campaigns ▾
 *            ├─ All Campaigns
 *            ├─ Create Campaign
 *            ├─ Normal        ─► (leaf, navigates)
 *            ├─ Recurring     ─► (leaf, navigates)
 *            └─ Sequence      ─► (leaf, navigates)
 *          Contacts ▾
 *            ├─ All Contacts
 *            ├─ Lists
 *            ├─ Segments
 *            └─ Subscriber    ─► (leaf, navigates)
 *
 *      • Top-level parents open a dropdown panel on click (one open at a
 *        time; outside-click + ESC close everything).
 *      • Nested parents open a flyout sub-panel to the right on click
 *        (also one open per level), so sub-submenus work the same way.
 *      • Leaf items (no children) navigate on click and close the menu.
 *      • Overflow top-level pills still collapse into a "More" dropdown,
 *        and that dropdown reuses the SAME recursive renderer — so nested
 *        items work inside "More" too.
 *
 *   2. EASILY CONFIGURABLE — the whole header tree is driven by PHP's
 *      get_header_nav_config() (see class-ccsp-spa.php v7). Each entry
 *      supports: { label, icon, to:{name}, badge, children:[...] }.
 *      Add a menu / submenu / sub-submenu = one nested array entry.
 *      No JS changes required to extend the nav.
 *
 *   3. MINIMAL ERROR UI + RICH CONSOLE — when a route fails to render
 *      (e.g. a module file is missing), the on-screen fallback now shows
 *      ONLY:
 *          Something went wrong. Please try again.
 *          (component): <error message>
 *          [ Retry ]
 *      The full stack trace + lifecycle info moved to the browser console
 *      (ccspDebug.group / ccspDebug.error, always printed). The duplicate
 *      ElNotification toast for route errors was removed so the UI stays
 *      calm. Same minimal treatment for lazyModule/lazyUrl error
 *      fallbacks.
 *
 *   4. NEW ROUTES — /campaigns/normal, /campaigns/recurring,
 *      /campaigns/sequence and /contacts/subscriber were added so the new
 *      header sub-items resolve. They reuse the existing campaigns /
 *      contacts modules (no new files required); the loaded component can
 *      read $route.name / $route.path to switch its internal sub-view.
 *
 *   5. CONFIGURABLE NAV LIMIT — only the first N primary pills render
 *      inline; the rest collapse into "More" so the header stays clean no
 *      matter how many navs exist. N = appConfig.headerNavMaxVisible
 *      (default 4; set via PHP CCSP_HEADER_NAV_MAX_VISIBLE or the
 *      ccsp_spa_header_nav_max_visible filter).
 *
 *   6. LICENSE GATE — when appConfig.license.isValid is true, a gradient
 *      "Pro" badge shows next to the logo and the header nav renders
 *      normally. When false, the badge is hidden and the header nav is
 *      replaced by a compact "License Not Activated" + "Activate Now"
 *      banner linking to the license page (mirrors the old dashboard.php
 *      center fallback).
 *
 *   7. NATIVE "OPEN IN NEW TAB" — header + sidebar nav items are now real
 *      <a href> links (navHref() resolves each route to a full URL). The
 *      browser's right-click "Open in new tab", middle-click and ctrl/cmd-
 *      click all work natively and open that exact route in a new tab.
 *      Plain left-click is still intercepted (preventDefault + router.push)
 *      for smooth client-side routing / submenu toggling.
 *
 *   8. Z-INDEX BASE 99999 — the SPA's z-index floor is now 99999 (CSS
 *      tokens shifted up) so the shell clears the WP admin bar (z 99999)
 *      and every overlay sits above WP modals. See spa-shell.css v7 tokens.
 *
 * WHAT'S NEW IN v6 (compared to v5):
 *
 *   1. MOBILE / TABLET NAV FIX — the #1 bug from v5 is fixed. The drawer
 *      backdrop used to be rendered INSIDE the <aside>, so its
 *      position:fixed;inset:0 covered the sidebar's own nav buttons and
 *      swallowed every tap. The backdrop now lives in AppLayout as a
 *      SIBLING of the sidebar (outside the aside's stacking context), so
 *      the sidebar (z 250) paints above the backdrop (z 200) and menu
 *      taps reach the buttons. Taps on the dimmed area still close the
 *      drawer. See AppLayout.render() + AppSidebar.onNavigate().
 *
 *   2. EXPLICIT DRAWER CLOSE BUTTON — the mobile drawer header now shows
 *      brand + a dedicated X button (.ccsp-sidebar__close) so users have
 *      a visible way to dismiss the drawer (besides tapping the backdrop
 *      or picking an item). Hidden on desktop.
 *
 *   3. ROBUST onNavigate — pushes the route, catches duplicate-nav
 *      rejections, and always closes the drawer on mobile (even when the
 *      target route === current route, so a re-tap dismisses the drawer).
 *
 *   4. HEADER NAV PILLS RESPONSIVE — the center nav is now allowed to
 *      shrink + scroll horizontally on narrow tablets instead of forcing
 *      the right action cluster off-screen.
 *
 *   5. PHP CLASS REBUILT AROUND CCSP_Asset_Loader — see
 *      class-ccsp-spa.php v6. Modules are now registered in clearly
 *      commented, grouped arrays (Overview / Marketing / Audience / …)
 *      and enqueued via CCSP_Asset_Loader::enqueue_assets(), exactly like
 *      the rest of the plugin (tasks.php). Each module is localized with
 *      wp_localize_script() + a hard window[var] fallback. Adding a
 *      module = one entry in the right group.
 *
 * WHAT'S NEW IN v5 (compared to v4):
 *
 *   1. DYNAMIC LAYOUT — two flags from PHP control the chrome:
 *        appConfig.layout.use_leftside_nav → when false, NO sidebar is
 *           rendered at all. Top header + content + (optional) footer.
 *        appConfig.layout.use_ccsp_footer  → when false, NO footer.
 *           Top header + content only.
 *
 *   2. HEADER NAVIGATION PILLS — campaigns, automations, etc. each
 *      with an optional badge ('hot', 'new', 'beta', 'count', 'info').
 *      Driven by PHP's get_header_nav_config(). The same badge info
 *      is also reused by the sidebar entries (kept in sync with the
 *      module registry's `badge` field).
 *
 *   3. COMPACT SIDEBAR — width is 160px (set in CSS via the
 *      --app-sidebar-width token). When collapsed, hovering an item
 *      shows a native browser tooltip (title attr) so labels stay
 *      discoverable.
 *
 *   4. ICON-ONLY SEARCH — the desktop search is now a single square
 *      icon button placed right beside the quick-action (+) button.
 *      Clicking it opens the command palette (⌘K) as before.
 *
 *   5. NOTIFICATION BADGE — always rendered on the bell icon when
 *      there are unread items (count > 0).
 *
 *   6. CENTRALIZED i18n — window.ccspmailer_i18n (also reachable via
 *      appConfig.i18n) contains every translatable string used by
 *      the SPA shell AND by every module. Modules no longer need to
 *      duplicate strings; per-module `localize.data` is reserved for
 *      runtime data (nonces, endpoints, dynamic config).
 *
 *   7. BEAUTIFIED PRELOADER — the static #ccsp-spa-preloader node is
 *      painted by PHP. main.js removes it (with fade-out) once the
 *      router is ready, or shows an error state if boot fails.
 *
 * ──────────────────────────────────────────────────────────────────────────
 * PER-MODULE REGISTRY (unchanged from v4)
 * ──────────────────────────────────────────────────────────────────────────
 *
 * Each existing plugin module (dashboard.js, reports.js, …) is now
 * configured in the PHP file (spa/php/class-ccsp-spa.php →
 * get_modules_config()). The PHP injects a `modules` object into
 * window.CCSP_MAILER_SPA with all the info the SPA needs:
 *
 *   - jsUrl    : fully resolved JS URL (DEV or PROD) with cache-busting version
 *   - cssUrl   : fully resolved CSS URL (or null)
 *   - export   : 'default' or named export name (e.g. 'ReportsComponent')
 *   - name     : component display name
 *   - badge    : null | { text, type }  ← NEW in v5 (hot/new/beta/info/count/success)
 *   - localize : { var: 'window_var_name', data: {...} }
 *                — window[var] = data is set BEFORE the module imports,
 *                  so existing code reading window.ccspmailer_dashboard.nonce
 *                  keeps working exactly as it did in dashboard.php.
 *   - deps     : import-map specifiers the module needs (informational)
 *
 * ──────────────────────────────────────────────────────────────────────────
 * HOW TO ADD YOUR EXISTING COMPONENTS
 * ──────────────────────────────────────────────────────────────────────────
 *
 * Step 1 — Add an entry to the PHP registry
 *   Open spa/php/class-ccsp-spa.php → get_modules_config().
 *   Add a new entry to the $modules array:
 *
 *   'my-module' => array(
 *       'title'      => __('My Module', 'ccsp-mailer'),
 *       'icon'       => 'fa-cube',
 *       'group'      => 'Content',
 *       'capability'  => null,
 *       'badge'       => 'new',         // ← optional, NEW in v5
 *       'path'       => 'my-module',           // → assets/src/tables/my-module.js
 *       'export'     => 'default',             // or 'MyComponent' for named export
 *       'name'       => 'MyModule',
 *       'css'        => true,                  // load my-module.css too
 *       'localize'   => array(
 *           'var'  => 'ccspmailer_my_module',
 *           'data' => array(
 *               'nonce'    => wp_create_nonce('ccsp_my_module_nonce'),
 *               'ajaxurl'  => admin_url('admin-ajax.php'),
 *               'i18n'     => array(
 *                   'title' => __('My Module', 'ccsp-mailer'),
 *               ),
 *           ),
 *       ),
 *   ),
 *
 * Step 2 — Add a route in the routes array below
 *   {
 *       path: '/my-module',
 *       name: 'my-module',
 *       component: lazyModule('my-module'),   // ← just the key
 *       meta: { title: 'My Module', group: 'Content', icon: 'fa-cube' },
 *   },
 *
 * Step 3 — Add a sidebar entry in the navigation array below
 *   { label: 'My Module', icon: 'fa-cube', to: { name: 'my-module' }, name: 'my-module' },
 *
 * Step 4 (optional, NEW in v5) — Surface it as a header pill too
 *   Edit spa/php/class-ccsp-spa.php → get_header_nav_config()
 *   and add a matching entry. The badge info will mirror whatever
 *   the module registry says.
 *
 * That's it. The loader handles:
 *   - CSS injection (once per URL, on first route visit)
 *   - window[var] = data (before importing, so the module can read it)
 *   - Dynamic import with the correct export name
 *   - Loading + error fallback UI
 *
 * ──────────────────────────────────────────────────────────────────────────
 * DEFAULT vs NAMED EXPORTS
 * ──────────────────────────────────────────────────────────────────────────
 *
 * If your file uses:        export default { name: 'Dashboard', ... }
 *   → set 'export' => 'default' in the PHP registry
 *
 * If your file uses:       export const ReportsComponent = { ... }
 *   → set 'export' => 'ReportsComponent' in the PHP registry
 *
 * If your file has multiple exports:
 *   export const ContactList = { ... }
 *   export const ContactDetails = { ... }
 *   → create TWO registry entries pointing at the same 'path' but different
 *     'export' values, then add two routes:
 *       component: lazyModule('contacts')         // uses 'export' from registry
 *     Or override at the route level:
 *       component: lazyModule('contacts', 'ContactList')
 *
 * ──────────────────────────────────────────────────────────────────────────
 * FILES IN SUBFOLDERS
 * ──────────────────────────────────────────────────────────────────────────
 *
 * If a module file is in a subfolder (e.g. settings/geo_info/geoinfo.js),
 * set the 'path' field with the subfolder:
 *
 *   'geo-info' => array(
 *       'path' => 'settings/geo_info/geoinfo',  // ← subfolder path
 *       'export' => 'default',
 *       ...
 *   ),
 *
 * The PHP resolves this to:
 *   DEV : assets/src/tables/settings/geo_info/geoinfo.js
 *   PROD: assets/dist/settings/geo_info/geoinfo.min.js
 *
 * ──────────────────────────────────────────────────────────────────────────
 */

// import { createApp, h, ref, reactive, computed, readonly, onMounted, onUnmounted, onErrorCaptured, nextTick, watch, defineAsyncComponent, Teleport, Fragment } from 'vue';
// import { createRouter, createWebHashHistory, RouterView, RouterLink, useRouter, useRoute } from 'vue-router';

// // other required imports 
// import { t8 } from 'i18n_helper';
// // import { createApp, ref, reactive, computed, onMounted, watch, nextTick } from 'vue';
// import ElementPlus,{ElNotification, ElLoading, ElMessage, ElMessageBox} from 'element-plus';
// import * as echarts from 'echarts';



import { createApp, defineAsyncComponent, nextTick, h, ref, reactive, readonly, computed, watch, markRaw, toRaw, toRef, toRefs, onMounted, onBeforeUnmount, onUnmounted, onActivated, onDeactivated, onBeforeMount, onUpdated, onErrorCaptured, provide, inject, Teleport, Transition, Fragment } from 'vue';
import { createRouter, createWebHashHistory, RouterView, RouterLink, useRouter, useRoute } from 'vue-router';
import ElementPlus, { ElNotification, ElMessage, ElMessageBox, ElLoading } from 'element-plus';
import * as echarts from 'echarts';
import { VueFlow, Handle, Panel, Position, MarkerType } from '@vue-flow/core';
import { Controls, ControlButton } from 'vue-flow-controls';
import { Background } from 'vue-flow-background';
import { MiniMap } from 'vue-flow-minimap';
import Papa from 'papaparse';
import JSZip from 'jszip';
import { t8 } from 'i18n_helper';
import * as markedModule from 'aiwriterparser';
import * as domPurifyModule from 'dompurifier';
import hljs from 'highlighterlib';


// ============================================================================
// CONFIG
// ============================================================================
const RAW = (typeof window !== 'undefined' && window.CCSP_MAILER_SPA) ? window.CCSP_MAILER_SPA : {};
const pick = (v, f) => (v === undefined || v === null || v === '') ? f : v;

const appConfig = {
    pageSlug: pick(RAW.pageSlug, 'ccsp-mailer-app'),
    version: pick(RAW.version, '1.0.0'),
    wpVersion: pick(RAW.wpVersion, ''),

    serverTime: pick(RAW.serverTime, ''),
    pluginUrl: pick(RAW.pluginUrl, ''),
    wpAdminUrl: pick(RAW.wpAdminUrl, ''),
    restBase: pick(RAW.restBase, '/wp-json/ccsp/v1'),
    restNonce: pick(RAW.restNonce, ''),
    branding: Object.assign({ name: 'CloudCusp Mailer', shortName: 'CC', tagline: '', lightLogo: '', darkLogo: '' }, RAW.branding || {}),
    user: Object.assign({ id: 0, displayName: 'User', email: '', avatar: '', capabilities: {}, logoutUrl: '' }, RAW.user || {}),
    features: Object.assign({ commandPalette: true, notifications: true }, RAW.features || {}),
    endpoints: Object.assign({ notifications: '/notifications' }, RAW.endpoints || {}),
    // v8: notification inbox tuning. v9.2: the PHP now seeds `items` (real
    // activity-log alerts OR the dummy seed) plus useRealData, viewAllUrl,
    // storeCap, panelCap, and the AJAX url+nonce for mark-read. We default
    // everything so the SPA still boots if PHP sends a partial config.
    notifications: Object.assign({
        cap: 50, storeCap: 50, panelCap: 15,
        useRealData: true, viewAllUrl: '',
        items: [], ajaxUrl: '', nonce: '',
        markReadAction: 'ccsp_alert_mark_read',
        markAllAction: 'ccsp_alert_mark_all_read',
    }, RAW.notifications || {}),
    // Per-module registry (injected by PHP). Each entry has:
    //   title, icon, group, capability, badge, path, export, name,
    //   jsUrl, cssUrl, jsExists, cssExists, jsVersion,
    //   localize: { var, data }, deps: [...]
    modules: RAW.modules || {},
    // Top-header navigation pills (NEW in v5). Array of:
    //   { label, icon, to: { name }, badge?: 'hot'|'new'|{text,type} }
    headerNav: RAW.headerNav || [],
    // v8: per-menu COUNTS map. PHP injects { 'contacts.lists': 42, ... }
    // keyed by the SAME `to.name` the nav items use. Only menus whose
    // key is in this map (and whose value is > 0) get a count pill — so
    // by default most menus show no count. See countForItem() + the
    // useMenuCounts store in main.js for the consumer; PHP's
    // get_menu_counts_config() is the producer.
    menuCounts: RAW.menuCounts || {},
    // v7: max inline header pills before the rest collapse into "More".
    //   Default 4; PHP overrides via CCSP_HEADER_NAV_MAX_VISIBLE or the
    //   ccsp_spa_header_nav_max_visible filter. CRITICAL: this MUST be read
    //   from RAW — AppHeaderNav.setup() falls back to HEADER_NAV_MAX_VISIBLE
    //   only when this is missing/invalid.
    headerNavMaxVisible: pick(RAW.headerNavMaxVisible, 4),
    // v7: license state — gates the Pro badge + the top-header nav.
    //   • isValid === true  → show Pro badge + render header nav.
    //   • isValid === false → hide Pro badge, replace header nav with the
    //     "License Not Activated" + Activate button fallback.
    //   CRITICAL: this MUST be read from RAW (PHP's get_license_is_valid()).
    //   Without it both gates silently no-op (no badge, nav always shows).
    license: Object.assign({ isValid: false, pageUrl: '' }, RAW.license || {}),
    // v8.3: FREE/PRO segregation engine. PHP computes:
    //   • isProBuild     — true on the Pro build (CCSP_MAILER_ISPRO). When
    //                      true, lazyModule NEVER short-circuits to the
    //                      fallback — every module loads.
    //   • hasProAccess   — true when (Pro build AND valid license). Drives
    //                      "active Pro" vs "upgrade" fallback UI states.
    //   • licensePageUrl — admin URL for the activate-license page.
    //   • fallbacks      — per-module fallback content keyed by module key,
    //                      plus a 'default' entry used when a gated module
    //                      has no specific fallback. See isRouteGated() +
    //                      FreeProFallback in main.js.
    freePro: Object.assign({
        isProBuild: false,
        hasProAccess: false,
        licensePageUrl: '',
        fallbacks: { default: {} },
    }, RAW.freePro || {}),
    // Centralized i18n object (NEW in v5). Read via appConfig.i18n.<section>.<key>
    i18n: RAW.i18n || {},
    // Layout flags (NEW in v5). Booleans — show/hide sidebar + footer.
    layout: Object.assign(
        { use_leftside_nav: true, use_ccsp_footer: true },
        RAW.layout || {}
    ),
    // Legacy fallback path/ext (used by lazyUrl() when a module isn't in the registry)
    modulePath: pick(RAW.modulePath, ''),
    moduleExt: pick(RAW.moduleExt, '.js'),
};

// Expose the centralized i18n on window so any module (legacy or new)
// can read window.ccspmailer_i18n.<section>.<key>. This mirrors what
// PHP's get_localization_config() builds.
if (typeof window !== 'undefined' && !window.ccspmailer_i18n) {
    window.ccspmailer_i18n = appConfig.i18n;
}

// Tiny helper to read a localized string with a fallback.
//   t('common.save')         → "Save"
//   t('common.save', 'Save') → "Save" (with fallback)
function t(path, fallback) {
    const parts = String(path || '').split('.');
    let cur = appConfig.i18n;
    for (let i = 0; i < parts.length; i++) {
        if (cur && typeof cur === 'object' && parts[i] in cur) {
            cur = cur[parts[i]];
        } else {
            return fallback != null ? fallback : path;
        }
    }
    return cur != null ? cur : (fallback != null ? fallback : path);
}

// ============================================================================
// THEME
// ============================================================================
const STORAGE_KEY = 'ccsp-theme-mode';
const systemPrefersDark = ref(false);
const userMode = ref('system');
let themeInitialized = false;

function applyTheme(mode) {
    const resolved = (mode === 'system') ? (systemPrefersDark.value ? 'dark' : 'light') : mode;
    const html = document.documentElement;
    html.setAttribute('data-theme', resolved);
    html.setAttribute('data-theme-mode', mode);
    html.classList.remove('light', 'dark');
    html.classList.add(resolved);
    if (document.body) document.body.classList.toggle('tpgb-dark-active', resolved === 'dark');
    document.dispatchEvent(new CustomEvent('ccsp-theme-change', { detail: { mode, resolved } }));
}

function initTheme() {
    if (themeInitialized) return;
    themeInitialized = true;
    let stored = 'system';
    try { stored = localStorage.getItem(STORAGE_KEY) || 'system'; } catch (e) {}
    if (['light', 'dark', 'system'].indexOf(stored) === -1) stored = 'system';
    userMode.value = stored;
    if (window.matchMedia) {
        const mql = window.matchMedia('(prefers-color-scheme: dark)');
        systemPrefersDark.value = mql.matches;
        const cb = (e) => {
            systemPrefersDark.value = e.matches;
            if (userMode.value === 'system') applyTheme('system');
        };
        if (typeof mql.addEventListener === 'function') mql.addEventListener('change', cb);
        else if (typeof mql.addListener === 'function') mql.addListener(cb);
    }
    applyTheme(userMode.value);
}

function useTheme() {
    if (!themeInitialized) initTheme();

    const resolved = computed(() => {
        return userMode.value === 'system'
            ? (systemPrefersDark.value ? 'dark' : 'light')
            : userMode.value;
    });

    const setMode = (m, event) => {
        if (['light', 'dark', 'system'].indexOf(m) === -1) return;

        const previousResolved = resolved.value;
        const nextResolved = m === 'system'
            ? (systemPrefersDark.value ? 'dark' : 'light')
            : m;

        userMode.value = m;

        try {
            localStorage.setItem(STORAGE_KEY, m);
        } catch (e) {}

        const apply = () => applyTheme(m);

        // No visual reveal if the resolved theme is not actually changing.
        if (previousResolved === nextResolved) {
            apply();
            return;
        }

        // Browsers without View Transitions, or reduced-motion users.
        const reducedMotion =
            window.matchMedia &&
            window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (
            typeof document.startViewTransition !== 'function'
            || reducedMotion
        ) {
            apply();
            return;
        }

        let x;
        let y;
        let rect;

        if (
            event
            && typeof event.clientX === 'number'
            && typeof event.clientY === 'number'
        ) {
            x = event.clientX;
            y = event.clientY;
        }

        // Keyboard activation usually has clientX/clientY at zero.
        // Fall back to the clicked button's center.
        if (!x && !y) {
            const target =
                event?.currentTarget
                || event?.target
                || null;

            rect = target && typeof target.getBoundingClientRect === 'function'
                ? target.getBoundingClientRect()
                : null;

            if (rect) {
                x = rect.left + rect.width / 2;
                y = rect.top + rect.height / 2;
            }
        }

        x = Number.isFinite(x) ? x : window.innerWidth / 2;
        y = Number.isFinite(y) ? y : window.innerHeight / 2;

        const dx = Math.max(x, window.innerWidth - x);
        const dy = Math.max(y, window.innerHeight - y);
        const radius = Math.hypot(dx, dy);

        document.documentElement.style.setProperty('--ccsp-vt-x', x + 'px');
        document.documentElement.style.setProperty('--ccsp-vt-y', y + 'px');
        document.documentElement.style.setProperty('--ccsp-vt-r', radius + 'px');

        document.startViewTransition(() => {
            apply();
        });
    };

    return {
        mode: userMode,
        resolved,
        setMode,
    };
}
// ============================================================================
// NAVIGATION STATE
// ============================================================================
const SIDEBAR_KEY = 'ccsp-spa-sidebar-collapsed';
const sidebarCollapsed = ref(false);
const mobileOpen = ref(false);
const isDesktop = ref(typeof window !== 'undefined' && window.innerWidth >= 1024);
try { sidebarCollapsed.value = localStorage.getItem(SIDEBAR_KEY) === '1'; } catch (e) {}

if (typeof window !== 'undefined') {
    const onResize = () => {
        const wasDesktop = isDesktop.value;
        isDesktop.value = window.innerWidth >= 1024;
        // When switching to mobile, close any open drawer
        if (wasDesktop && !isDesktop.value) {
            mobileOpen.value = false;
        }
    };
    window.addEventListener('resize', onResize, { passive: true });
}

function useNavigation() {
    return {
        collapsed: sidebarCollapsed,
        mobileOpen,
        isDesktop,
        toggleCollapsed: () => {
            sidebarCollapsed.value = !sidebarCollapsed.value;
            try { localStorage.setItem(SIDEBAR_KEY, sidebarCollapsed.value ? '1' : '0'); } catch (e) {}
        },
        setCollapsed: (v) => {
            sidebarCollapsed.value = !!v;
            try { localStorage.setItem(SIDEBAR_KEY, sidebarCollapsed.value ? '1' : '0'); } catch (e) {}
        },
        openMobile: () => { mobileOpen.value = true; },
        closeMobile: () => { mobileOpen.value = false; },
        toggleMobile: () => { mobileOpen.value = !mobileOpen.value; },
    };
}

// ============================================================================
// LAYOUT MODE (v9) — fullscreen vs comfortable
// ============================================================================
// The SPA defaults to "fullscreen": the WP admin bar + WP left admin menu are
// hidden (PHP adds `ccsp-fullscreen` to <body> + injects CSS that hides them)
// and #ccsp-spa-app covers the whole viewport.
//
// "comfortable" keeps the native WP chrome (admin bar on top + left admin
// menu) visible and lets the SPA flow inside #wpbody instead of covering the
// viewport. PHP adds `ccsp-comfortable` to <body> and the SPA's CSS un-fixes
// its root + offsets it below the admin bar / beside the admin menu.
//
// WHY A COOKIE (not localStorage):
// The fullscreen-vs-comfortable decision is made by PHP at page-render time
// (admin_head + show_admin_bar), BEFORE any JS runs. PHP cannot read
// localStorage, so the choice MUST live in an HTTP cookie — which PHP reads
// via $_COOKIE['ccsp_spa_layout']. The cookie is shared across tabs, so a
// link opened in a new tab inherits the same mode automatically. localStorage
// is only used here as an instant-read mirror so the dropdown's active state
// is correct on first paint before PHP's value is consulted; the COOKIE is
// the source of truth and is what gets re-read on the next page load.
//
// Switching mode sets the cookie then RELOADS the page — because the body
// class + admin-bar visibility are decided server-side, a pure client-side
// toggle can't fully flip them without a reload. The reload is the simplest,
// most reliable way to apply the new layout (and matches how a brand-new tab
// would behave, since the cookie is already set).
const LAYOUT_MODE_KEY = 'ccsp_spa_layout';
const layoutMode = ref('fullscreen'); // 'fullscreen' | 'comfortable'

function readLayoutCookie() {
    try {
        const m = (typeof document !== 'undefined' && document.cookie) ? document.cookie : '';
        if (!m) return '';
        const pairs = m.split(';');
        for (let i = 0; i < pairs.length; i++) {
            const p = pairs[i].trim();
            if (p.indexOf(LAYOUT_MODE_KEY + '=') === 0) {
                return decodeURIComponent(p.slice(LAYOUT_MODE_KEY.length + 1));
            }
        }
    } catch (e) {}
    return '';
}

function initLayoutMode() {
    // PHP injects the authoritative current mode as appConfig.layout.mode
    // (it already reconciled the cookie + the ccsp_spa_layout_mode filter).
    // Fall back to the raw cookie, then to 'fullscreen'.
    const fromConfig = appConfig && appConfig.layout && appConfig.layout.mode;
    const raw = (fromConfig || readLayoutCookie() || 'fullscreen').toLowerCase();
    layoutMode.value = (raw === 'comfortable') ? 'comfortable' : 'fullscreen';
}

function writeLayoutCookie(mode) {
    // 1 year, same defaults as the rest of the plugin. Path = '/' so it
    // applies across admin + front. SameSite=Lax is the WP-friendly default.
    const days = 365;
    const d = new Date();
    d.setTime(d.getTime() + days * 24 * 60 * 60 * 1000);
    const kv = LAYOUT_MODE_KEY + '=' + encodeURIComponent(mode) +
        ';expires=' + d.toUTCString() + ';path=/;SameSite=Lax';
    try { document.cookie = kv; } catch (e) {}
}

function useLayoutMode() {
    if (!layoutMode.value) initLayoutMode();
    const setMode = (mode) => {
        if (mode !== 'fullscreen' && mode !== 'comfortable') return;
        if (mode === layoutMode.value) return; // no-op — avoids a needless reload
        layoutMode.value = mode;
        writeLayoutCookie(mode);
        // The body class + admin-bar visibility are decided by PHP, so apply
        // the new mode with a reload. The cookie is now set, so PHP will
        // render the correct layout on the next request.
        //
        // DEFER the reload to the next tick (setTimeout 0) instead of calling
        // it synchronously inside the click handler. Calling reload() mid-
        // Vue-render-cycle races with RouterView's <Transition> + the
        // beforeunload guard and throws:
        //   "InvalidStateError: Transition was aborted because of invalid
        //    state. ViewTransition opt-in disabled"
        // Letting the current call stack unwind first lets Vue finish its
        // render/transition teardown cleanly before the navigation tears the
        // app down. The cookie is already written, so the deferred reload
        // still picks up the new mode from PHP.
        if (typeof window !== 'undefined' && typeof window.location !== 'undefined' && typeof setTimeout === 'function') {
            setTimeout(function () {
                try { window.location.reload(); } catch (e) {}
            }, 0);
        }
    };
    return { mode: layoutMode, setMode };
}

initLayoutMode();

// ============================================================================
// PERMISSIONS
// ============================================================================
const userCapabilities = appConfig.user.capabilities || {};
function usePermissions() {
    const can = (cap) => {
        if (!cap) return true;
        if (cap === true || cap === 'read') return true;
        return !!userCapabilities[cap];
    };
    return { can, capabilities: userCapabilities };
}

// ============================================================================
// APP STORE
// ============================================================================
const appState = reactive({
    isReady: false,
    preloaderVisible: true,
    bootError: null,
    globalLoading: false,
    online: typeof navigator !== 'undefined' ? navigator.onLine : true,
    pageTitle: 'CloudCusp Mailer',
    breadcrumbs: [],
    commandPaletteOpen: false,
    unsavedChangesMessage: null,
});

function useAppStore() {
    return {
        state: readonly(appState),
        isReady: computed(() => appState.isReady),
        preloaderVisible: computed(() => appState.preloaderVisible),
        bootError: computed(() => appState.bootError),
        globalLoading: computed(() => appState.globalLoading),
        online: computed(() => appState.online),
        pageTitle: computed(() => appState.pageTitle),
        breadcrumbs: computed(() => appState.breadcrumbs),
        commandPaletteOpen: computed(() => appState.commandPaletteOpen),
        hasUnsavedChanges: computed(() => !!appState.unsavedChangesMessage),
        setReady: (v) => { appState.isReady = !!v; },
        hidePreloader: () => { appState.preloaderVisible = false; },
        setBootError: (e) => { appState.bootError = e; },
        setGlobalLoading: (v) => { appState.globalLoading = !!v; },
        setPageTitle: (ttl) => {
            appState.pageTitle = ttl || 'CloudCusp Mailer';
            document.title = (ttl ? ttl + ' · ' : '') + 'CloudCusp Mailer';
        },
        setBreadcrumbs: (c) => { appState.breadcrumbs = Array.isArray(c) ? c : []; },
        openCommandPalette: () => { appState.commandPaletteOpen = true; },
        closeCommandPalette: () => { appState.commandPaletteOpen = false; },
        toggleCommandPalette: () => { appState.commandPaletteOpen = !appState.commandPaletteOpen; },
        setUnsaved: (m) => { appState.unsavedChangesMessage = m; },
        clearUnsaved: () => { appState.unsavedChangesMessage = null; },
    };
}

// ============================================================================
// USER STORE
// ============================================================================
// v8.2: singleton — the user store is created ONCE and shared by every
// component that calls useUserStore(). This matters for the avatar feature:
// when the user uploads / deletes their avatar, a single mutation to
// `_userState.avatar` re-renders BOTH the avatar button in the header AND
// any other component reading the store. Previously each call to
// useUserStore() built a fresh reactive object, so an update in one
// component never reached another.
let _userState = null;
let _userStoreInstance = null;
function useUserStore() {
    if (!_userStoreInstance) {
        _userState = reactive({
            id: appConfig.user.id,
            displayName: appConfig.user.displayName,
            email: appConfig.user.email,
            avatar: appConfig.user.avatar,
            // v8.2: tracks whether the current avatar is a user-uploaded
            // image (true) or the Gravatar fallback (false). Drives the
            // "remove avatar" button visibility in the user dropdown.
            hasCustomAvatar: !!(appConfig.user.hasCustomAvatar),
        });
        const initials = computed(() => {
            const name = _userState.displayName || 'U';
            const parts = String(name).trim().split(/\s+/);
            if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
            return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
        });
        _userStoreInstance = {
            state: readonly(_userState),
            initials,
            displayName: computed(() => _userState.displayName),
            email: computed(() => _userState.email),
            avatar: computed(() => _userState.avatar),
            hasCustomAvatar: computed(() => _userState.hasCustomAvatar),
            // v8.2: mutators used by the avatar upload/delete flow. They
            // patch the shared reactive state so every consumer re-renders.
            setAvatar(url, hasCustom) {
                if (!_userState) return;
                _userState.avatar = url || '';
                if (typeof hasCustom === 'boolean') _userState.hasCustomAvatar = hasCustom;
            },
            clearAvatar() {
                if (!_userState) return;
                _userState.avatar = '';
                _userState.hasCustomAvatar = false;
            },
        };
    }
    return _userStoreInstance;
}

// ============================================================================
// NOTIFICATION STORE + SERVICE (Element Plus powered)
// ============================================================================
//
// WHAT GOES WHERE:
//   • The BELL dropdown (header) — backed by notifState below. This is the
//     in-app "inbox" of notifications (items you collect over time).
//   • Toast popups — delegated to Element Plus `ElNotification`. We no longer
//     render a custom ToastHost component. Existing `notify.success(...)` /
//     `notify.error(...)` / `notify.warning(...)` / `notify.info(...)` calls
//     keep working — they now forward to ElNotification under the hood.
//   • Confirm dialogs — delegated to Element Plus `ElMessageBox.confirm(...)`.
//     `notify.confirm({...})` returns the same Promise<boolean> as before.
//   • If Element Plus is NOT loaded for any reason, both APIs fall back to
//     native `window.alert` / `window.confirm` so the app never breaks.
//
// v8: notification inbox cap. PHP can override via appConfig.notifications.cap;
// default 50. The bell panel shows at most the first NOTIF_PANEL_CAP (15) at a
// time and the panel list itself scrolls; this cap bounds the IN-MEMORY inbox
// so it never grows unbounded (the requested "cap to the notification history"
// — also keeps the bell panel inside .ccsp-page-container since the dropdown
// is now bounded + scrollable).
//
// v9.2: storeCap + panelCap now come from PHP (appConfig.notifications). The
// items themselves are seeded from PHP too — REAL activity-log alerts (rows
// where is_alert=1) when useRealData is true, OR the dummy seed otherwise. The
// dummy block that used to live here has moved to PHP (get_dummy_notifications)
// so the data layer is centralized and filterable.
const NOTIF_STORE_CAP = (function () {
    const c = appConfig && appConfig.notifications
        && (appConfig.notifications.storeCap || appConfig.notifications.cap);
    return (typeof c === 'number' && c > 0) ? Math.floor(c) : 50;
})();
// panelCap: max items the bell DROPDOWN renders. Configurable 15-20 from PHP;
// default 15. Used by the render slice + the "Showing N of M" / "Show all"
// footer. Clamped to a sane range so a bad config can't break the dropdown.
const NOTIF_PANEL_CAP = (function () {
    const c = appConfig && appConfig.notifications && appConfig.notifications.panelCap;
    let n = (typeof c === 'number' && c > 0) ? Math.floor(c) : 15;
    if (n < 5) n = 5;
    if (n > 20) n = 20;
    return n;
})();

const notifState = reactive({ items: [] });
let nextLocalId = 1;

// v9.2: Seed the inbox from PHP. appConfig.notifications.items is either real
// activity-log alerts (mapped in PHP via map_activity_row_to_notif_item) or
// the dummy seed (get_dummy_notifications). Each item carries the full notif
// shape (id, alertId, activityType, type, title, body, read, createdAt, url).
// A defensive copy + normalization so a malformed item never crashes render.
if (typeof window !== 'undefined') {
    const seed = (appConfig && appConfig.notifications && appConfig.notifications.items) || [];
    notifState.items = (Array.isArray(seed) ? seed : []).map(function (n) {
        return {
            id: n.id || ('local-' + nextLocalId++),
            alertId: n.alertId || 0,            // raw DB id for mark-read AJAX.
            activityType: n.activityType || '',  // drives the icon.
            type: n.type || 'info',              // drives the color (severity).
            title: n.title || '',
            body: n.body || n.message || '',
            read: !!n.read,
            createdAt: n.createdAt || Date.now(),
            url: n.url || '',
        };
    });
}

// v9.2: Best-effort mark-read POST. The store mutates its UI state FIRST (so
// the bell reacts instantly), then fires the AJAX in the background. A network
// failure or a missing table is swallowed — the row just re-syncs on the next
// page load. `alertId` of 0 means the item is a dummy/locally-added one, so we
// skip the AJAX (nothing to persist) but still update the UI.
//
// Uses api.postForm (application/x-www-form-urlencoded) so the PHP side parses
// it like a normal admin-ajax request, matching the avatar delete pattern.
function persistAlertRead(alertId, all) {
    const cfg = appConfig && appConfig.notifications;
    if (!cfg) return;
    const ajaxUrl = cfg.ajaxUrl || (appConfig.wpAdminUrl + 'admin-ajax.php');
    const nonce = cfg.nonce || '';
    const action = all ? (cfg.markAllAction || 'ccsp_alert_mark_all_read')
                       : (cfg.markReadAction || 'ccsp_alert_mark_read');
    const fields = { action: action, nonce: nonce };
    if (!all && alertId) fields.id = String(alertId);
    // Fire-and-forget. .catch swallows so a 5xx / offline never surfaces to the
    // user (the UI already updated; worst case the row re-appears unread later).
    api.postForm(ajaxUrl, fields).catch(function () { /* best-effort */ });
}

function useNotificationStore() {
    return {
        state: readonly(notifState),
        items: computed(() => notifState.items || []),
        unreadCount: computed(() => (notifState.items || []).filter(n => !n.read).length),
        add: (n) => {
            if (!n) return;
            notifState.items.unshift({
                id: n.id || ('local-' + nextLocalId++),
                alertId: n.alertId || 0,
                activityType: n.activityType || '',
                type: n.type || 'info',
                title: n.title || '',
                body: n.body || n.message || '',
                read: !!n.read,
                createdAt: n.createdAt || Date.now(),
                url: n.url || '',
            });
            // v8: cap the in-memory inbox so it doesn't grow unbounded.
            if (notifState.items.length > NOTIF_STORE_CAP) {
                notifState.items.splice(NOTIF_STORE_CAP);
            }
            // Also pop an ElNotification toast so the user sees it immediately.
            // (Mirror the inbox item into a transient toast.)
            notify[n.type || 'info'] && notify[n.type || 'info'](n.body || n.message || n.title || '', { title: n.title });
        },
        // v9.2: mark-read now persists to the activity-log table (is_alert_read=1)
        // via a best-effort AJAX, AFTER flipping the UI state for instant feedback.
        markRead: (id) => {
            const i = notifState.items.find(n => n.id === id);
            if (!i || i.read) return;
            i.read = true;
            if (i.alertId) persistAlertRead(i.alertId, false);
        },
        markAllRead: () => {
            const hasUnread = notifState.items.some(n => !n.read);
            notifState.items.forEach(n => { n.read = true; });
            if (hasUnread) persistAlertRead(0, true);
        },
        // v8: clear the inbox (used by a "Clear all" button if desired).
        clear: () => { notifState.items.splice(0, notifState.items.length); },
    };
}

// ElNotification type alias (Element Plus supports success/warning/info/error).
const EL_TYPE_MAP = { success: 'success', error: 'error', warning: 'warning', info: 'info' };
const EL_ICON_MAP = {
    success: 'fa-check-circle', error: 'fa-times-circle',
    warning: 'fa-exclamation-circle', info: 'fa-info-circle',
};

// v9.2: Activity-type → ICON map. The activity-log table's activity_type
// column holds the high-level category (subscriber_action, campaign_action,
// email_event, system_event, automation_event, integration_event, etc.). Each
// maps to a FontAwesome glyph that matches the activity's nature, so the bell
// list is scannable at a glance (a paper-plane for campaign sends, a
// user-plus for new subscribers, a cog for system events, etc.).
//
// The map covers every activity_type value the schema documents; an unknown
// type falls back to fa-bell (the neutral alert glyph) so new types added to
// the schema render sensibly without a code change.
const ACTIVITY_TYPE_ICON_MAP = {
    // People / subscribers
    'subscriber':             'fa-user-plus',
    'subscriber_action':      'fa-user-plus',
    // Campaigns / sending
    'campaign_action':        'fa-paper-plane',
    // Email events (delivery, opens, clicks, bounces)
    'email_event':            'fa-envelope',
    'email_inbox_event':      'fa-inbox',
    'email_inbox_imapfetch_event': 'fa-inbox',
    'inbox_settings_event':   'fa-inbox',
    // Lists / segments / sequences (audience org)
    'list_action':            'fa-list-ul',
    'segment_action':         'fa-filter',
    'sequence_action':        'fa-stream',
    // Automation
    'automation_event':       'fa-robot',
    // System / settings / admin
    'system_event':           'fa-cog',
    'settings_action':        'fa-cog',
    'admin_action':           'fa-user-shield',
    'permission_management':  'fa-user-shield',
    'verification_action':    'fa-shield-alt',
    // API / webhooks / integrations
    'api_event':              'fa-plug',
    'webhook_event':          'fa-satellite-dish',
    'integration':            'fa-plug',
    // Push notifications
    'pn_cron_processor':      'fa-bell',
    'pn_device_management':   'fa-mobile-alt',
    'pn_token_management':    'fa-key',
    // Tasks / projects (productivity suite)
    'task_activity':          'fa-tasks',
    'project_activity':       'fa-project-diagram',
    // AI
    'ai_gemini_event':        'fa-microchip',
    'ai_wrapper_event':       'fa-microchip',
    'ai_writer_ui_event':     'fa-pen-fancy',
    'aiwriter_settings_event':'fa-pen-fancy',
    // WordPress user mgmt
    'wp_user_action':         'fa-user-cog',
    // Messaging channels
    'whatsapp':               'fa-whatsapp',
    // Queue / background processing
    'queue_event':            'fa-clock',
    // Exceptions / failures
    'exception_event':        'fa-triangle-exclamation',
};

// v9.2: Resolve the icon for a notification item. Prefers the activity_type
// (precise, from the DB); falls back to the severity-derived glyph (via
// notifTypeIcon) so a locally-added toast with no activityType still gets a
// sensible icon. Returns just the FontAwesome class (without the 'fas ' prefix
// — the caller adds it, matching how the rest of the file builds icon classes).
function activityTypeIcon(n) {
    if (!n) return 'fa-bell';
    const at = String(n.activityType || '').toLowerCase();
    if (at && ACTIVITY_TYPE_ICON_MAP[at]) return ACTIVITY_TYPE_ICON_MAP[at];
    // No activity type (e.g. a locally-added toast) → fall back to the
    // severity-derived glyph so the icon still matches the color.
    return notifTypeIcon(n.type).icon;
}

// v9.1: Notification-list icon + color per type.
// The notification inbox items (ccsp-notifications__item) used to render with
// NO icon — just title + body text. Adding a type-colored icon makes the list
// scannable (a green check for "Campaign sent", a blue info for "New
// subscribers", an amber triangle for delivery warnings, etc.).
//
// v9.2: now the COLOR is driven by the activity-log severity (activity_severity
// column → n.type), while the ICON is driven by activity_type (see
// activityTypeIcon above). notifTypeIcon() is still used to (a) derive the
// fallback icon for items without an activity_type, and (b) compute the color
// modifier (mod) which the CSS turns into the tinted circle.
//
// `notifTypeIcon(type)` returns { icon, mod } where:
//   • icon — the FontAwesome class (reuses EL_ICON_MAP so the bell panel and
//            the toast use the SAME glyph per type — visual consistency).
//   • mod  — a short CSS modifier ('success'|'warning'|'danger'|'info') the
//            item-icon element gets as `ccsp-notifications__item-icon--<mod>`
//            so the CSS can color it via the existing status color tokens.
// 'danger'/'critical' (used by the confirm API + the activity-log severity)
// collapse to the error glyph + the 'danger' color mod.
function notifTypeIcon(type) {
    const raw = String(type || '').toLowerCase();
    let mod;
    if (raw === 'success') mod = 'success';
    else if (raw === 'warning') mod = 'warning';
    else if (raw === 'error' || raw === 'danger' || raw === 'critical') mod = 'danger';
    else mod = 'info'; // 'info' + unknown → info (the default/neutral type)
    const icon = EL_ICON_MAP[(mod === 'danger' ? 'error' : mod)] || 'fa-info-circle';
    return { icon: icon, mod: mod };
}

// Element Plus may not be loaded (e.g. during a failed boot). Resolve the
// ElNotification / ElMessageBox references lazily so we never crash.
//
// The named ES-module import is the PRIMARY source: when main.js (or its
// bundle) imports Element Plus members at the top — e.g.
// `import { ElNotification, ElMessageBox } from 'element-plus'` — those
// become module-scoped bindings, so a bare `typeof ElNotification` check
// finds them. The `window.ElementPlus.*` global is the compatibility
// fallback for UMD/global builds. `typeof` on an undeclared identifier is
// always safe (never throws), so this works whether or not the import exists.
function elNotif() {
    // The named ES-module import is the primary source.
    if (typeof ElNotification === 'function') {
        return ElNotification;
    }

    // Compatibility fallback for environments exposing Element Plus globally.
    if (typeof window !== 'undefined' &&
        window.ElementPlus &&
        window.ElementPlus.ElNotification) {
        return window.ElementPlus.ElNotification;
    }

    return null;
}

function elMsgBox() {
    // The named ES-module import is the primary source.
    if (typeof ElMessageBox === 'object' || typeof ElMessageBox === 'function') {
        return ElMessageBox;
    }

    // Compatibility fallback for environments exposing Element Plus globally.
    if (typeof window !== 'undefined' &&
        window.ElementPlus &&
        window.ElementPlus.ElMessageBox) {
        return window.ElementPlus.ElMessageBox;
    }

    return null;
}

const notify = {
    /**
     * Show an Element Plus notification toast.
     * @param {String} type    success | error | warning | info
     * @param {String} message body text
     * @param {Object} opts    { title, duration, position, closable, ... }
     */
    _toast(type, message, opts) {
        const EP = elNotif();
        if (EP) {
            // ElNotification accepts { title, message, type, duration, position, ... }
            const cfg = Object.assign({
                title: (opts && opts.title) || '',
                message: String(message != null ? message : ''),
                type: EL_TYPE_MAP[type] || 'info',
                duration: (opts && opts.duration != null) ? opts.duration : (type === 'error' ? 6000 : 4500),
                position: (opts && opts.position) || 'top-right',
                showClose: opts && opts.closable !== false,
                customClass: 'ccsp-el-notification',
                dangerouslyUseHTMLString: false,
            }, opts && opts.el ? opts.el : {});
            return EP(cfg);
        }
        // Fallback: native alert so the user still sees the message
        const prefix = (type === 'error') ? '⚠ ' : (type === 'success') ? '✓ ' : '';
        window.alert(prefix + ((opts && opts.title) ? (opts.title + ': ') : '') + message);
        return null;
    },
    success: (m, o) => notify._toast('success', m, o),
    error:   (m, o) => notify._toast('error',   m, o),
    warning: (m, o) => notify._toast('warning', m, o),
    info:    (m, o) => notify._toast('info',    m, o),
    // ElNotification.close / closeAll passthroughs (no-op when EP missing)
    dismiss: (idOrInstance) => {
        const EP = elNotif();
        if (!EP) return;
        try {
            if (idOrInstance && typeof idOrInstance.close === 'function') idOrInstance.close();
            else if (typeof EP.close === 'function') EP.close(idOrInstance);
        } catch (e) { /* ignore */ }
    },
    dismissAll: () => {
        const EP = elNotif();
        if (EP && typeof EP.closeAll === 'function') EP.closeAll();
    },

    /**
     * Confirm dialog — delegates to ElMessageBox.confirm.
     * Returns Promise<boolean> (true = confirm, false = cancel) so existing
     * `await notify.confirm({...})` call sites keep working.
     */
    confirm(opts = {}) {
        const MB = elMsgBox();
        const o = Object.assign({
            title: opts.title || t('messages.confirmTitle', 'Please confirm'),
            message: opts.message || '',
            confirmButtonText: opts.confirmText || t('common.confirm', 'Confirm'),
            cancelButtonText: opts.cancelText || t('common.cancel', 'Cancel'),
            type: opts.type === 'danger' ? 'error' : (opts.type || 'warning'),
            customClass: 'ccsp-el-messagebox',
            confirmButtonClass: opts.type === 'danger' ? 'el-button--danger' : 'el-button--primary',
            showCancelButton: true,
            closeOnClickModal: false,
        }, opts.el ? opts.el : {});

        if (MB && typeof MB.confirm === 'function') {
            return MB.confirm(o.message, o.title, o)
                .then(() => true)
                .catch(() => false);
        }
        // Fallback: native confirm
        try {
            return Promise.resolve(window.confirm(o.title + '\n\n' + o.message));
        } catch (e) {
            return Promise.resolve(false);
        }
    },

    // Legacy confirm-state shim (kept so any code that referenced these
    // internal fields doesn't crash — they're no longer used for rendering
    // since ElMessageBox renders its own dialog).
    confirmState: reactive({ visible: false }),
    confirmYes() {},   // no-op (ElMessageBox is promise-based)
    confirmNo() {},     // no-op
    // Legacy toasts computed (empty array) so ToastHost — which we still
    // keep in the component tree for back-compat — renders nothing. New code
    // should call notify.success/error/... directly.
    toasts: computed(() => []),
};

// ============================================================================
// v8.3 — DIRECT ELEMENT PLUS WRAPPERS (ElNotification + ElMessageBox)
// ============================================================================
// `notify` above is a generic facade with a native `alert`/`confirm` fallback
// for the pre-boot failure path. For feature code that REQUIRES Element Plus
// (the avatar editor, the free/pro upgrade flow) we expose thinner, direct
// wrappers so callers can pass Element Plus's full option set — custom titles,
// HTML messages, button classes, durations, etc. — without going through the
// facade's normalized shape.
//
// All four helpers degrade gracefully: if Element Plus isn't on the window
// yet they fall back to `notify.*` so the message is never lost.
const elNotify = {
    /**
     * Show an ElNotification toast.
     * @param {String} type    success | error | warning | info
     * @param {String|Object} message  body text, OR a full ElNotification options object
     * @param {Object} [opts]  extra ElNotification options (title, duration, position, …)
     * @returns {Object|null} the ElNotification instance (or null on fallback)
     */
    show(type, message, opts) {
        const EP = elNotif();
        const ttype = EL_TYPE_MAP[type] || 'info';
        // Object-shorthand: `elNotify.success({ title, message, ... })`.
        // Done UNCONDITIONALLY (before the EP branch) so the fallback path
        // also receives a real message string + title — otherwise a missing
        // EP would fall through to alert("[object Object]").
        if (message && typeof message === 'object' && !Array.isArray(message)) {
            opts = message;
            message = opts.message || '';
        }
        const msgStr = String(message != null ? message : '');
        const title = (opts && opts.title) || '';

        if (EP) {
            const cfg = Object.assign({
                type: ttype,
                title: title,
                message: msgStr,
                duration: (opts && opts.duration != null) ? opts.duration : (type === 'error' ? 6000 : 4500),
                position: (opts && opts.position) || 'top-right',
                showClose: !opts || opts.closable !== false,
                customClass: 'ccsp-el-notification',
                dangerouslyUseHTMLString: !!(opts && opts.html),
            }, opts && opts.el ? opts.el : {});
            // Don't let `opts.el` clobber the normalized type/message.
            cfg.type = ttype;
            cfg.message = msgStr;
            if (title) cfg.title = title;
            return EP(cfg);
        }
        // Fallback through the generic facade so the message still shows.
        // Pass { title, message } so alert() renders "Title: message".
        notify._toast(type, msgStr, { title: title });
        return null;
    },
    success: (m, o) => elNotify.show('success', m, o),
    error:   (m, o) => elNotify.show('error',   m, o),
    warning: (m, o) => elNotify.show('warning', m, o),
    info:    (m, o) => elNotify.show('info',    m, o),
};

/**
 * ElMessageBox.confirm wrapper. Returns Promise<boolean> (true = confirm,
 * false = cancel/closed) so callers can `if (await elConfirm({...}))`.
 *
 * @param {Object} opts {
 *   title, message,
 *   confirmText, cancelText,
 *   type: 'success'|'warning'|'error'|'info'|'danger',  // 'danger' → red button
 *   html: false,                                          // allow HTML in message
 *   el: { ...extra ElMessageBox options }
 * }
 * @returns {Promise<boolean>}
 */
function elConfirm(opts) {
    const o = opts || {};
    const MB = elMsgBox();
    const type = o.type === 'danger' ? 'error' : (o.type || 'warning');
    const cfg = Object.assign({
        title: o.title || t('messages.confirmTitle', 'Please confirm'),
        message: o.message || '',
        confirmButtonText: o.confirmText || t('common.confirm', 'Confirm'),
        cancelButtonText: o.cancelText || t('common.cancel', 'Cancel'),
        type: type,
        customClass: 'ccsp-el-messagebox',
        confirmButtonClass: o.type === 'danger' ? 'el-button--danger' : 'el-button--primary',
        showCancelButton: true,
        closeOnClickModal: false,
        dangerouslyUseHTMLString: !!o.html,
    }, o.el ? o.el : {});

    if (MB && typeof MB.confirm === 'function') {
        return MB.confirm(cfg.message, cfg.title, cfg)
            .then(function () { return true; })
            .catch(function () { return false; });
    }
    // Fallback through the generic facade (which itself falls back to native).
    return notify.confirm({
        title: cfg.title,
        message: cfg.message,
        confirmText: cfg.confirmButtonText,
        cancelText: cfg.cancelButtonText,
        type: o.type,
    });
}


// ============================================================================
// API SERVICE
// ============================================================================
function buildUrl(path, params) {
    const base = (appConfig.restBase || '').replace(/\/$/, '');
    let url = base + '/' + String(path || '').replace(/^\//, '');
    if (params && Object.keys(params).length) {
        const usp = new URLSearchParams();
        Object.keys(params).forEach(k => {
            if (params[k] !== undefined && params[k] !== null) usp.append(k, params[k]);
        });
        url += (url.indexOf('?') === -1 ? '?' : '&') + usp.toString();
    }
    return url;
}
const api = {
    get: (p, params) => fetch(buildUrl(p, params), {
        method: 'GET', credentials: 'same-origin',
        headers: { 'X-WP-Nonce': appConfig.restNonce || '', 'Accept': 'application/json' },
    }).then(async r => {
        const ct = r.headers.get('content-type') || '';
        let body = null;
        try { body = ct.indexOf('application/json') !== -1 ? await r.json() : await r.text(); } catch (e) {}
        if (!r.ok) {
            const err = new Error((body && body.message) || ('Request failed (' + r.status + ')'));
            err.status = r.status; err.body = body;
            throw err;
        }
        return body;
    }),
    // v8.2: multipart upload helper. `data` is a FormData instance. Do NOT
    // set Content-Type — the browser must set it so the multipart boundary
    // is included. Returns the parsed JSON body (matching api.get's shape).
    upload: (url, data, extraHeaders) => fetch(url, {
        method: 'POST', credentials: 'same-origin',
        body: data,
        headers: Object.assign({}, extraHeaders || {}),
    }).then(async r => {
        const ct = r.headers.get('content-type') || '';
        let body = null;
        try { body = ct.indexOf('application/json') !== -1 ? await r.json() : await r.text(); } catch (e) {}
        if (!r.ok) {
            const err = new Error((body && body.message) || ('Upload failed (' + r.status + ')'));
            err.status = r.status; err.body = body;
            throw err;
        }
        return body;
    }),
    // v8.2: form-urlencoded POST helper (used for the avatar delete action,
    // which sends only a nonce — no file). `fields` is a plain object; we
    // encode it as application/x-www-form-urlencoded so it parses exactly
    // like a normal admin-ajax request on the PHP side.
    postForm: (url, fields, extraHeaders) => {
        const params = new URLSearchParams();
        Object.keys(fields || {}).forEach(k => {
            if (fields[k] !== undefined && fields[k] !== null) params.append(k, fields[k]);
        });
        return fetch(url, {
            method: 'POST', credentials: 'same-origin',
            body: params.toString(),
            headers: Object.assign({ 'Content-Type': 'application/x-www-form-urlencoded' }, extraHeaders || {}),
        }).then(async r => {
            const ct = r.headers.get('content-type') || '';
            let body = null;
            try { body = ct.indexOf('application/json') !== -1 ? await r.json() : await r.text(); } catch (e) {}
            if (!r.ok) {
                const err = new Error((body && body.message) || ('Request failed (' + r.status + ')'));
                err.status = r.status; err.body = body;
                throw err;
            }
            return body;
        });
    },
};

// ============================================================================
// COMPONENT REGISTRY — per-module loader with CSS + localization support
// ============================================================================
//
// HOW IT WORKS:
//
//   1. PHP injects window.CCSP_MAILER_SPA.modules = {
//          'dashboard': {
//              title, icon, group, capability, badge, path, export, name,
//              jsUrl, cssUrl, jsExists, cssExists, jsVersion,
//              localize: { var: 'ccspmailer_dashboard', data: {...} },
//              deps: ['echarts', 'element-plus'],
//          },
//          'reports': { ... },
//          ...
//      }
//
//   2. Routes call:  component: lazyModule('dashboard')
//      — the module key must match a key in the registry.
//
//   3. When the route is visited, the loader:
//      a) Injects the CSS <link> tag (once per URL)
//      b) Sets window[localize.var] = localize.data (before importing)
//      c) Dynamic imports the JS with the correct export name
//      d) Returns the component
//
//   4. If a module isn't in the registry, falls back to the legacy
//      lazyUrl() behavior (modulePath + name + moduleExt).
//
// ============================================================================

// Track which CSS files have been injected (avoid duplicate <link> tags)
const loadedCssUrls = new Set();

/**
 * Inject a CSS stylesheet into <head> (once per URL).
 */
function loadModuleCss(cssUrl) {
    if (!cssUrl || loadedCssUrls.has(cssUrl)) return;
    loadedCssUrls.add(cssUrl);

    const link = document.createElement('link');
    link.rel = 'stylesheet';
    link.type = 'text/css';
    link.href = cssUrl;
    link.media = 'all';
    // Add to head
    document.head.appendChild(link);
}

/**
 * Set window[varName] = data BEFORE importing the module.
 * This replicates wp_localize_script() behavior so existing components
 * that read window.ccspmailer_dashboard.nonce etc. keep working.
 */


function applyModuleLocalization(localize) {
    if (!localize || !localize.var || !localize.data) {
        return;
    }

    try {
        if (localize.var === 'ccspmailer_admin') {
            window.ccspmailer_admin = Object.assign(
                {},
                window.ccspmailer_admin || {},
                localize.data
            );
        } else {
            window[localize.var] = localize.data;
        }
    } catch (e) {
        console.warn(
            '[ccsp-spa] Failed to set window.' +
            localize.var + ':',
            e
        );
    }
}

// function applyModuleLocalization(localize) {
//     if (!localize || !localize.var || !localize.data) return;
//     try {
//         window[localize.var] = localize.data;
//     } catch (e) {
//         console.warn('[ccsp-spa] Failed to set window.' + localize.var + ':', e);
//     }
// }


// ============================================================================
// v8.3 — FREE / PRO SEGREGATION ENGINE (frontend)
// ============================================================================
// The PHP side stamps every module with `gated: true|false` and ships a
// `freePro` config block (isProBuild, hasProAccess, licensePageUrl, fallbacks).
// On the frontend this module decides, for a given ROUTE, whether to load the
// module's real JS bundle or render the Pro-only fallback page instead.
//
// ROUTE → MODULE mapping:
//   The `routes` array (below) maps each route name to a module key via
//   `component: lazyModule('<moduleKey>')`. Many route names can share one
//   module key (e.g. contacts.lists/segments/tags all use 'lists-groups').
//   ROUTE_MODULE_MAP is the explicit reverse index so a route name resolves
//   to its module key in O(1) without re-walking the routes array. Keep it
//   in sync with the routes array — the unit is "the string passed to
//   lazyModule(...) for that route".
const ROUTE_MODULE_MAP = {
    // Overview
    'dashboard': 'dashboard',
    // Marketing
    'campaigns': 'campaigns',
    'campaigns.create': 'campaigns',
    'campaigns.normal': 'campaigns',
    'campaigns.recurring': 'camprecurring',
    'campaigns.sequence': 'campsequence',
    'smart-links': 'smartlinks',
    // Audience
    'contacts.lists': 'lists-groups',
    'contacts.tags': 'lists-groups',
    'contacts.list-verification': 'lists-groups',

    // Pro-only tabs
    'contacts.segments': 'segment',
    'contacts.companies': 'companies',
    // subscriber
    'contacts.subscriber': 'subscriber',
    // Automation
    'automations': 'automations',
    // Forms
    'forms.builtin': 'template-subscribeforms',
    'forms.external': 'external-forms',
    // Content
    'templates': 'templates',
    // 'templates.subscription-forms': 'template-subscribeforms',
    'templates.mjml-editor': 'tempedit-mjml',
    // Communication
    'email-inbox': 'email-inbox',
    'push-notifications': 'push-notifications',
    'whatsapp': 'whatsapp',
    // Reporting
    'reports': 'reports',
    // Configuration
    'settings': 'settings',
    'integrations': 'integrations-center',
    'integrations.outgoing': 'integrations-outgoing',
    'integrations.incoming': 'integrations-incoming',
     'license': 'license',
    // Email activities
    'email-activities': 'email-activities',
    'email-activities.provider-logs': 'email-provider-logs',
    // AI
    'ai': 'ai-center',
    'aiwriter': 'aiwriter',


    // project and tasks 
    'projects-tasks': 'projects-tasks',
    'projects-tasks.projects': 'projects-tasks',
    'projects-tasks.tasks': 'projects-tasks',
    'projects-tasks.my-tasks': 'projects-tasks',
    'projects-tasks.calendar': 'projects-tasks',
    'projects-tasks.activity-log': 'projects-tasks',
    'projects-tasks.settings': 'projects-tasks',



};

/**
 * Resolve a route name → module key. Falls back to the route name itself
 * (the common case where route name === module key, e.g. 'dashboard').
 * @param {String} routeName
 * @returns {String}
 */
function routeToModuleKey(routeName) {
    if (!routeName) return '';
    return ROUTE_MODULE_MAP[routeName] || routeName;
}

/**
 * True when the current build is the Pro build (CCSP_MAILER_ISPRO). On a Pro
 * build NOTHING is gated — every module loads. This is the master switch.
 */
function isProBuild() {
    return !!(appConfig.freePro && appConfig.freePro.isProBuild);
}

/**
 * True when the current request has full Pro access (Pro build AND valid
 * license). Used to switch fallback UI between "Activate" (Pro build, license
 * invalid) and "Upgrade" (Free build). On a Free build this is always false.
 */
function hasProAccess() {
    return !!(appConfig.freePro && appConfig.freePro.hasProAccess);
}

/* ================================================================
 * SPA main.js — isModuleGated  (FINAL VERSION — supersedes the
 * previous patch for this same function)
 * ----------------------------------------------------------------
 * FILE TO EDIT:  your SPA's main.js  (the file you pasted as
 *                "Pasted Content_1797211497089.txt" — ~288 KB, the
 *                one containing createApp / vue-router / isModuleGated).
 * LOCATION:      the `function isModuleGated(moduleKey) { ... }`
 *                definition (around line 1463).
 *
 * WHAT THIS VERSION ADDS (on top of the previous patch):
 *   A LICENSE-PAGE EXEMPTION. The License page (module key 'license',
 *   route #/license) is a Pro-tier module, so the previous patch made
 *   it gated on a Pro build with an invalid license — which blocked
 *   the very page the user needs to open to activate. Now the License
 *   page stays reachable on a Pro build EVEN WITHOUT a valid license,
 *   while remaining gated on the Free build (as requested).
 *
 * BEHAVIOR TABLE (this is the full, final behavior):
 *   • Free build,  free module        → loads              (is_free)
 *   • Free build,  license page       → GATED (fallback)   (Pro-tier, Free build)
 *   • Free build,  other Pro module   → GATED (fallback)
 *   • Pro build + valid license       → loads (everything)
 *   • Pro build + INVALID license,
 *        license page                 → LOADS (no license check)  ← NEW
 *   • Pro build + INVALID license,
 *        other Pro module             → GATED → "Activate License"
 *                                        button → links to #/license
 *                                        → which now loads          ← loop closed
 *
 * The exemption is keyed on moduleKey === 'license' (no PHP change
 * needed). To exempt any OTHER module the same way later, set
 * `always_on_pro: true` on its PHP registry entry — the JS already
 * honors that flag. Everything else (isProBuild, hasProAccess,
 * isRouteGated, lazyModule, FreeProFallback, the router, the nav,
 * class-ccsp-spa.php) is left strictly intact.
 * ================================================================ */


/* ----------------------------------------------------------------
 * REPLACE the current isModuleGated(moduleKey) in main.js.
 *
 * If you already applied the previous patch, your current function is
 * the version shown under "PREVIOUS VERSION" below — replace it with
 * "FINAL VERSION". If you never applied any patch, replace whatever
 * isModuleGated you have (likely the original `if (isProBuild())
 * return false;` version) with "FINAL VERSION".
 * ---------------------------------------------------------------- */

/* --- PREVIOUS VERSION (what the last patch produced — replace this) ---

function isModuleGated(moduleKey) {
    if (!moduleKey) return false;
    const mod = appConfig.modules && appConfig.modules[moduleKey];
    if (!mod) return false;
    if (mod.is_free) return false;
    if (hasProAccess()) return false;
    return true;
}

 * ---------------------------------------------------------------- */


/* === FINAL VERSION (replace with this) =========================== */

function isModuleGated(moduleKey) {
    if (!moduleKey) return false;
    const mod = appConfig.modules && appConfig.modules[moduleKey];
    if (!mod) return false;
    // Free-tier modules always load on every build.
    if (mod.is_free) return false;
    // LICENSE PAGE EXEMPTION: the License page is a Pro-tier module,
    // but it must stay reachable on a Pro build EVEN WHEN the license
    // is invalid / unactivated — otherwise the user can never open it
    // to activate (the "Activate License" CTA on every other gated
    // Pro page links here). It is still gated on the Free build.
    // To exempt any other module the same way, set `always_on_pro:
    // true` on its PHP registry entry (optional — the License page is
    // handled by its module key here, so no PHP change is required).
    if (isProBuild() && (moduleKey === 'license' || mod.always_on_pro)) {
        return false;
    }
    // All other Pro-tier modules: gated whenever the user lacks Pro
    // access — i.e. on the Free build OR on a Pro build with an
    // invalid / unactivated license. The FreeProFallback card is
    // rendered (its CTA shows "Upgrade to Pro" on Free builds and
    // "Activate License" on Pro builds without a valid license, and
    // links to the License page). The real Pro JS bundle is never
    // imported while access is missing.
    if (hasProAccess()) return false;
    return true;
}

/* === END FINAL VERSION ========================================== */



/**
 * True when a ROUTE NAME is gated. Resolves the route → module key first,
 * then delegates to isModuleGated. This is the helper the router + nav use.
 * @param {String} routeName
 * @returns {Boolean}
 */
function isRouteGated(routeName) {
    return isModuleGated(routeToModuleKey(routeName));
}

/**
 * Look up the fallback content for a module key. Returns the module-specific
 * entry when present, otherwise the 'default' entry. Always returns an object
 * (never null) so the FreeProFallback component can render unconditionally.
 * @param {String} moduleKey
 * @returns {Object}
 */
function getModuleFallback(moduleKey) {
    const fallbacks = (appConfig.freePro && appConfig.freePro.fallbacks) || {};
    const def = fallbacks.default || {};
    if (moduleKey && fallbacks[moduleKey]) {
        // Merge over default so every field is present.
        return Object.assign({}, def, fallbacks[moduleKey], { key: moduleKey });
    }
    return Object.assign({ key: 'default' }, def);
}


// ============================================================================
// v8.3 — FreeProFallback component
// ============================================================================
// Rendered IN PLACE of a gated module's real component. Looks up the
// module-specific fallback content (or the default) from
// appConfig.freePro.fallbacks and renders a beautiful "Pro only" upgrade
// page. The component is a FACTORY: `FreeProFallback(moduleKey)` returns a
// fresh component definition bound to that module so each gated route shows
// its own tailored content.
//
// Visual structure:
//   .ccsp-freepro-fallback
//     .ccsp-freepro-fallback__card
//       .ccsp-freepro-fallback__icon        (large module icon in a soft badge)
//       .ccsp-freepro-fallback__badge       ("Pro" pill)
//       h1.ccsp-freepro-fallback__headline
//       p.ccsp-freepro-fallback__desc
//       ul.ccsp-freepro-fallback__bullets   (checkmark list of Pro benefits)
//       .ccsp-freepro-fallback__actions
//         a.ccsp-btn--primary  "Upgrade to Pro"  → license page
//         a.ccsp-btn--ghost    "Back to Dashboard"
function FreeProFallback(moduleKey) {
    const key = moduleKey || 'default';
    return {
        name: 'FreeProFallback_' + String(key).replace(/[^a-zA-Z0-9]/g, '_'),
        setup() {
            const route = useRoute();
            const router = useRouter();
            // The route name might differ from the module key (many routes
            // share one module). Resolve the module key from the route so
            // e.g. contacts.tags shows the 'lists-groups' fallback.
            const resolvedKey = (route && route.name)
                ? routeToModuleKey(String(route.name))
                : key;
            return { route, router, resolvedKey };
        },
        computed: {
            fallback() {
                // Prefer the route-resolved key (more accurate), fall back to
                // the key the factory was built with.
                return getModuleFallback(this.resolvedKey || key);
            },
            moduleTitle() {
                const mod = appConfig.modules && appConfig.modules[this.resolvedKey || key];
                return (mod && mod.title) || this.fallback.title || t('freepro.proFeature', 'Pro Feature');
            },
            upgradeHref() {
                const fp = appConfig.freePro || {};
                // On a Pro build with an invalid license → "Activate".
                // On a Free build → "Upgrade". Both link to the license page.
                return fp.licensePageUrl
                    || (appConfig.license && appConfig.license.pageUrl)
                    || (appConfig.wpAdminUrl + 'admin.php?page=ccsp-mailer-manage-license');
            },
            upgradeLabel() {
                // Pro build + invalid license → the user already HAS Pro code,
                // they just need to activate. Otherwise it's an upgrade.
                if (isProBuild() && !hasProAccess()) {
                    return t('freepro.activate', 'Activate License');
                }
                return t('freepro.upgrade', 'Upgrade to Pro');
            },
            badgeLabel() {
                return t('license.pro', 'Pro');
            },
        },
        methods: {
            goDashboard() {
                try { this.router.push({ name: 'dashboard' }); }
                catch (e) { /* swallow duplicate-nav rejection */ }
            },
            goUpgrade() {
                // External admin page → full navigation, not router push.
                window.location.href = this.upgradeHref;
            },
        },
        render() {
            const fb = this.fallback || {};
            const bullets = Array.isArray(fb.bullets) ? fb.bullets : [];
            const icon = fb.icon || 'fa-lock';
            const headline = fb.headline || t('freepro.defaultHeadline', 'This module is part of CloudCusp Mailer Pro');
            const description = fb.description || t('freepro.defaultDesc', 'Upgrade to Pro to unlock this module along with advanced automation, reporting, and integrations.');

            return h('div', { class: 'ccsp-freepro-fallback' }, [
                h('div', { class: 'ccsp-freepro-fallback__card' }, [
                    // Icon + Pro badge header
                    h('div', { class: 'ccsp-freepro-fallback__header' }, [
                        h('div', { class: 'ccsp-freepro-fallback__icon' }, [
                            h('i', { class: faIconClasses(icon) }),
                        ]),
                        h('span', { class: 'ccsp-freepro-fallback__badge' }, this.badgeLabel),
                    ]),
                    // Module title (small, muted — context for where the user is)
                    h('div', { class: 'ccsp-freepro-fallback__module' }, this.moduleTitle),
                    // Headline + description
                    h('h1', { class: 'ccsp-freepro-fallback__headline' }, headline),
                    h('p', { class: 'ccsp-freepro-fallback__desc' }, description),
                    // Benefits list
                    bullets.length
                        ? h('ul', { class: 'ccsp-freepro-fallback__bullets' },
                            bullets.map(function (b) {
                                return h('li', { class: 'ccsp-freepro-fallback__bullet' }, [
                                    h('i', { class: 'fas fa-check ccsp-freepro-fallback__bullet-icon' }),
                                    h('span', null, b),
                                ]);
                            }))
                        : null,
                    // Actions
                    h('div', { class: 'ccsp-freepro-fallback__actions' }, [
                        h('button', {
                            class: 'ccsp-btn ccsp-btn--primary ccsp-freepro-fallback__cta',
                            onClick: this.goUpgrade,
                        }, [
                            h('i', { class: 'fas fa-crown' }),
                            h('span', null, this.upgradeLabel),
                        ]),
                        h('button', {
                            class: 'ccsp-btn ccsp-btn--ghost',
                            onClick: this.goDashboard,
                        }, [
                            h('i', { class: 'fas fa-arrow-left' }),
                            h('span', null, t('freepro.backToDashboard', 'Back to Dashboard')),
                        ]),
                    ]),
                    // Footnote — different copy for Pro-build-invalid vs Free
                    h('p', { class: 'ccsp-freepro-fallback__footnote' },
                        isProBuild() && !hasProAccess()
                            ? t('freepro.footnoteActivate', 'Activate your license to unlock this module.')
                            : t('freepro.footnoteUpgrade', 'The free build does not include this module. Upgrade to Pro to access it.')),
                ]),
            ]);
        },
    };
}


/**
 * lazyModule — lazy-load an existing plugin module by registry key.
 *
 * Looks up the module in appConfig.modules (injected by PHP). If found,
 * uses the configured jsUrl, cssUrl, export name, and localization.
 *
 * @param {String} moduleKey     Key in the modules registry (e.g. 'dashboard').
 * @param {String} exportName    Override export name (default: from registry).
 * @param {String} componentName Override display name (default: from registry).
 */
function lazyModule(moduleKey, exportName, componentName) {
    const mod = appConfig.modules[moduleKey];

    // If not in registry, fall back to legacy behavior
    if (!mod) {
        console.warn('[ccsp-spa] Module "' + moduleKey + '" not found in registry. Using legacy path resolution.');
        return lazyUrl(moduleKey, exportName || 'default', componentName || moduleKey);
    }

    // v8.3: FREE/PRO gate. If this module is gated (Free build + not flagged
    // is_free), DON'T load its JS — return the FreeProFallback component
    // instead. The fallback reads its content from appConfig.freePro.fallbacks
    // (module-specific or the default). This keeps Pro-only code out of the
    // Free build entirely (the JS bundle is never fetched) and gives the user
    // a beautiful upgrade page. On a Pro build isModuleGated() always returns
    // false so this branch is skipped.
    if (isModuleGated(moduleKey)) {
        return FreeProFallback(moduleKey);
    }

    // v8.3: BELT-AND-SUSPENDERS. The PHP side nulls out `jsUrl` for gated
    // modules (see get_modules_config() in class-ccsp-spa.php). If for any
    // reason the `gated` flag is absent/old but the URL was correctly
    // stripped, a missing jsUrl is treated as gated → render the fallback
    // instead of attempting a `import(null)` which would throw. On a Pro
    // build every module has a real jsUrl, so this never triggers there.
    if (!mod.jsUrl) {
        console.warn('[ccsp-spa] Module "' + moduleKey + '" has no jsUrl (gated on Free build). Rendering fallback.');
        return FreeProFallback(moduleKey);
    }

    const expName = exportName || mod.export || 'default';
    const dispName = componentName || mod.name || moduleKey;
    const jsUrl = mod.jsUrl;
    const cssUrl = mod.cssUrl;
    // v7: capture the last loader error so the (minimal) errorComponent
    // can show the specific message. The full error is also logged to the
    // console in the catch below. One var per lazyModule() call so each
    // module's errorComponent reads its own error.
    let lastError = null;

    return defineAsyncComponent({
        loader: async () => {
            // Check if JS file exists (PHP sets jsExists flag)
            if (mod.jsExists === false) {
                const err = new Error(
                    'Module file not found: ' + jsUrl + '. ' +
                    'Check that the file exists at the expected path. ' +
                    'DEV mode: assets/src/tables/' + (mod.path || moduleKey) + '.js, ' +
                    'PROD mode: assets/dist/' + (mod.path || moduleKey) + '.min.js'
                );
                lastError = { message: err.message, jsUrl: jsUrl, moduleKey: moduleKey, title: mod.title || moduleKey };
                throw err;
            }

            try {
                // 1. Inject CSS (once per URL)
                if (cssUrl) {
                    loadModuleCss(cssUrl);
                }

                // 2. Set window[var] = data (BEFORE importing the module,
                //    so the module's top-level code can read it immediately)
                if (mod.localize) {
                    applyModuleLocalization(mod.localize);
                }

                // 3. Dynamic import the JS module
                const mod_exports = await import(/* @vite-ignore */ jsUrl);

                // 4. Extract the correct export
                let comp;
                if (expName === 'default') {
                    comp = mod_exports.default || mod_exports;
                } else {
                    comp = mod_exports[expName];
                }

                if (!comp) {
                    throw new Error(
                        'Export "' + expName + '" not found in module "' + moduleKey + '". ' +
                        'Available exports: ' + Object.keys(mod_exports).join(', ') + '. ' +
                        'If your file uses `export const ' + expName + ' = {...}`, make sure ' +
                        'the export name matches the "export" field in the PHP registry.'
                    );
                }

                // 5. Ensure component has a name (for keep-alive + devtools)
                if (dispName && !comp.name) {
                    comp = Object.assign({}, comp, { name: dispName });
                }

                return comp;
            } catch (err) {
                // v7: full error always goes to the console (you need it to
                // debug). A one-line summary is stashed on `lastError` so the
                // minimal errorComponent can show the specific message
                // without leaking the stack into the UI.
                console.error('[ccsp-spa] Failed to load module "' + moduleKey + '" from ' + jsUrl + ':', err);
                lastError = {
                    message: (err && err.message) ? err.message : String(err),
                    jsUrl: jsUrl,
                    moduleKey: moduleKey,
                    title: mod.title || moduleKey,
                };
                throw err;
            }
        },
        loadingComponent: {
            name: 'ModuleLoading',
            render() {
                return h('div', { class: 'ccsp-page-loading' }, [
                    h('div', { class: 'ccsp-page-loading__spinner' }),
                    h('p', { class: 'ccsp-page-loading__text' }, 'Loading ' + (mod.title || moduleKey) + '...'),
                ]);
            },
        },
        errorComponent: {
            name: 'ModuleError',
            // v7: minimal on-screen fallback — mirrors the AppPageContainer
            // route-error UI. The full error + stack live in the console.
            render() {
                const err = lastError || {};
                return h('div', { class: 'ccsp-empty-state ccsp-page-error' }, [
                    h('div', { class: 'ccsp-empty-state__icon ccsp-empty-state__icon--error' }, [
                        h('i', { class: 'fas fa-exclamation-triangle' }),
                    ]),
                    h('div', { class: 'ccsp-empty-state__title' },
                        t('messages.genericError', 'Something went wrong. Please try again.')),
                    h('div', { class: 'ccsp-page-error__message' },
                        err.message || ''),
                    h('div', { class: 'ccsp-page-error__actions' }, [
                        h('button', {
                            class: 'ccsp-btn ccsp-btn--primary',
                            onClick: () => window.location.reload(),
                        }, [
                            h('i', { class: 'fas fa-redo' }),
                            t('common.retry', 'Retry'),
                        ]),
                    ]),
                ]);
            },
        },
        delay: 200,
        timeout: 30000,
    });
}

/**
 * lazyUrl — legacy fallback for modules NOT in the registry.
 * Builds URL as modulePath + relativePath + moduleExt.
 *
 * @param {String} relativePath  Path relative to modulePath.
 * @param {String} exportName    'default' or named export name.
 * @param {String} componentName  Display name.
 */
function lazyUrl(relativePath, exportName, componentName) {
    exportName = exportName || 'default';
    const url = appConfig.modulePath + relativePath + appConfig.moduleExt;
    // v7: stash the last loader error so the minimal errorComponent can
    // show the specific message (full error stays in the console).
    let lastError = null;

    return defineAsyncComponent({
        loader: async () => {
            try {
                const mod = await import(/* @vite-ignore */ url);
                let comp = (exportName === 'default') ? (mod.default || mod) : mod[exportName];
                if (!comp) {
                    throw new Error(
                        'Export "' + exportName + '" not found in ' + relativePath +
                        '. Available exports: ' + Object.keys(mod).join(', ')
                    );
                }
                return (componentName && !comp.name)
                    ? Object.assign({}, comp, { name: componentName })
                    : comp;
            } catch (err) {
                // v7: full error to the console; one-line summary for the UI.
                console.error('[ccsp-spa] Failed to load module:', url, err);
                lastError = {
                    message: (err && err.message) ? err.message : String(err),
                    jsUrl: url,
                    moduleKey: relativePath,
                    title: relativePath,
                };
                throw err;
            }
        },
        loadingComponent: {
            name: 'ModuleLoading',
            render() {
                return h('div', { class: 'ccsp-page-loading' }, [
                    h('div', { class: 'ccsp-page-loading__spinner' }),
                    h('p', { class: 'ccsp-page-loading__text' }, 'Loading...'),
                ]);
            },
        },
        errorComponent: {
            name: 'ModuleError',
            // v7: minimal on-screen fallback (mirrors AppPageContainer).
            render() {
                const err = lastError || {};
                return h('div', { class: 'ccsp-empty-state ccsp-page-error' }, [
                    h('div', { class: 'ccsp-empty-state__icon ccsp-empty-state__icon--error' }, [
                        h('i', { class: 'fas fa-exclamation-triangle' }),
                    ]),
                    h('div', { class: 'ccsp-empty-state__title' },
                        t('messages.genericError', 'Something went wrong. Please try again.')),
                    h('div', { class: 'ccsp-page-error__message' },
                        err.message || ''),
                    h('div', { class: 'ccsp-page-error__actions' }, [
                        h('button', {
                            class: 'ccsp-btn ccsp-btn--primary',
                            onClick: () => window.location.reload(),
                        }, [
                            h('i', { class: 'fas fa-redo' }),
                            t('common.retry', 'Retry'),
                        ]),
                    ]),
                ]);
            },
        },
        delay: 200,
        timeout: 30000,
    });
}

// ============================================================================
// BADGE HELPER (NEW in v5)
// ============================================================================
// Both the header nav and the sidebar use the same badge shape:
//   { text: 'New', type: 'new' }     // → CSS knows: hot | new | beta | info | count | success
//   'hot' string shorthand           // → normalized to { text:'Hot', type:'hot' }
// Returns null when no badge is set so the render code can skip it.
function normalizeBadge(badge) {
    if (!badge) return null;
    if (typeof badge === 'string') {
        const type = badge.toLowerCase();
        return { text: type.charAt(0).toUpperCase() + type.slice(1), type: type };
    }
    if (typeof badge === 'object') {
        const type = (badge.type || 'info').toLowerCase();
        const text = badge.text || (type.charAt(0).toUpperCase() + type.slice(1));
        return { text: String(text), type: type };
    }
    return null;
}


// Lookup a module's badge by its EXACT route name. Used to mirror the
// PHP module-registry badge into a sidebar entry that doesn't hard-code
// its own `badge` field.
//
// v8.2 BUG FIX — "every campaign type shows Hot":
// The old code matched the LEADING SEGMENT of a dotted name
// (`campaigns.create` → `campaigns`) so the parent module's badge
// leaked onto EVERY child route. Since the `campaigns` module has
// `badge => 'hot'`, every campaign sub-type (Create, Normal, Recurring,
// Sequence) showed "Hot". The same leak happened for any parent module
// that had a badge (Contacts' children would inherit, etc.).
//
// The fix: EXACT-MATCH ONLY. `badgeForModule('campaigns.create')` now
// returns null (no module is registered under that exact key) so the
// child shows no badge UNLESS it has its own `badge` field in the nav
// config. The parent ('campaigns') still shows 'hot' because it IS the
// exact key.
//
// To put a badge on a child route (e.g. make 'Sequence' show 'Beta'),
// set its OWN `badge` field in the nav config — see the doc comment
// above the `navigation` array below for the full how-to.
function badgeForModule(name) {
    if (!name || !appConfig.modules) return null;
    // EXACT match only — no leading-segment fallback. A parent's badge
    // never inherits to its children. Each child that wants a badge
    // declares it on its own nav item (header nav config in PHP, or the
    // `navigation` array below).
    const mod = appConfig.modules[name];
    return mod ? normalizeBadge(mod.badge) : null;
}

// ── v7: normalizeItem ────────────────────────────────────────────────
// Deep-clone ONE header-nav (or sidebar) item and resolve its badge
// recursively, walking `children` to any depth. The PHP config may give a
// badge as a string ('hot'), an object ({text,type}), or omit it entirely;
// this collapses every shape to a normalized { text, type } (or null) and
// mirrors the module-registry badge when the item's `to.name` matches a
// registered module. Used by AppHeaderNav so the render code never has to
// wonder which badge shape it received.
function normalizeItem(item) {
    if (!item) return item;
    const badge = normalizeBadge(item.badge) || badgeForModule(item.to && item.to.name);
    const out = Object.assign({}, item, { badge: badge });
    if (Array.isArray(item.children) && item.children.length) {
        out.children = item.children.map(normalizeItem);
    } else {
        delete out.children;
    }
    return out;
}

// ── v8: faIconClasses ────────────────────────────────────────────────
// Normalize a Font Awesome icon spec into the right class list for an
// <i> element, WITHOUT forcing the `fas` (solid) prefix.
//
// Background: the rest of the codebase historically rendered every icon as
//   h('i', { class: ['fas', item.icon, 'ccsp-...'] })
// which works for solid icons given as a bare glyph name (`'fa-cog'`) but
// BREAKS for brand / regular icons whose spec already carries its own
// prefix — e.g. `'fab fa-whatsapp'` produced `class="fas fab fa-whatsapp"`,
// and FA 5 treats `fas` + `fab` as conflicting style prefixes, so the
// glyph silently does not render.
//
// This helper accepts BOTH shapes:
//   • `'fa-cog'`                          → ['fas', 'fa-cog']
//   • `'fab fa-whatsapp'`                 → ['fab', 'fa-whatsapp']
//   • `'fas fa-cog'`                      → ['fas', 'fa-cog']
//   • `'fa-circle-notch fa-spin'`         → ['fas', 'fa-circle-notch', 'fa-spin']
//   • `'fab fa-whatsapp fa-lg'`           → ['fab', 'fa-whatsapp', 'fa-lg']
// Any extra classes passed in `extra` are appended verbatim, so existing
// hooks like 'ccsp-sidebar__item-icon' keep working.
//
// The prefix is ONLY defaulted to `fas` when the spec does not already start
// with one of the FA5 free prefixes (fas / fab / far / fal / fad / fat). So
// bare glyph names keep their current behavior, and prefixed specs are
// honored as-is. Returns [] for falsy input so callers can still skip
// rendering when there is nothing to show.
function faIconClasses(iconSpec, extra) {
    const spec = (iconSpec == null ? '' : String(iconSpec)).trim();
    if (!spec) return extra ? (Array.isArray(extra) ? extra.slice() : [extra]) : [];
    const tokens = spec.split(/\s+/).filter(Boolean);
    const FA_PREFIXES = { fas: 1, fab: 1, far: 1, fal: 1, fad: 1, fat: 1 };
    const out = FA_PREFIXES.hasOwnProperty(tokens[0])
        ? tokens.slice()
        : ['fas'].concat(tokens);
    if (extra != null) {
        if (Array.isArray(extra)) {
            for (let i = 0; i < extra.length; i++) {
                if (extra[i] != null && extra[i] !== '') out.push(extra[i]);
            }
        } else {
            out.push(extra);
        }
    }
    return out;
}

// ============================================================================
// NAVIGATION MENU — single source of truth for the sidebar
// ============================================================================
// ── HOW TO PUT A BADGE (hot / new / beta / info / success) ON A NAV BUTTON ──
//
// A badge is a small pill shown to the right of a menu label. There are
// two independent places a badge can come from — the SIDEBAR uses both
// (first one wins):
//
//   1. PER-ITEM `badge` field on the nav item (this `navigation` array
//      below, OR the PHP `get_header_nav_config()` array for the header
//      nav). This is the RECOMMENDED way to badge any specific menu.
//      Supported shapes (normalizeBadge() collapses them all to
//      { text, type }):
//
//          // String shorthand — type doubles as the label, CSS color
//          // comes from .ccsp-badge--<type>.
//          badge: 'hot'        // → { text:'Hot',  type:'hot'  }
//          badge: 'new'        // → { text:'New',  type:'new'  }
//          badge: 'beta'       // → { text:'Beta', type:'beta' }
//          badge: 'info'       // → { text:'Info', type:'info' }
//          badge: 'success'    // → { text:'Success', type:'success' }
//
//          // Object form — full control over the label text + type:
//          badge: { text: 'New',      type: 'new'  }
//          badge: { text: 'Beta',     type: 'beta' }
//          badge: { text: 'Pro only', type: 'info' }   // custom label
//
//      Example — make "Sequence" (a Campaigns child) show "Beta":
//          {
//              label: 'Sequence', icon: 'fa-stream',
//              to: { name: 'campaigns.sequence' }, name: 'campaigns.sequence',
//              badge: { text: 'Beta', type: 'beta' },
//          },
//
//   2. MODULE REGISTRY badge — the PHP module registry (get_modules_config
//      in class-ccsp-spa.php) can set `badge` on a module. The sidebar
//      mirrors it onto any nav item whose `name` EXACTLY matches the
//      module's registry key (via badgeForModule). This is the way a
//      module-level badge (e.g. the Campaigns parent = 'hot') shows up
//      on the parent pill without re-declaring it in the nav item.
//
//      Example:
//          // PHP module registry
//          'campaigns' => array( ..., 'badge' => 'hot', ... ),
//          // sidebar (here or PHP header nav):
//          { label: 'Campaigns', to: { name: 'campaigns' }, name: 'campaigns' }
//          // → 'campaigns' matches the registry key exactly → shows 'Hot'.
//
// ── IMPORTANT: NO INHERITANCE (v8.2 fix) ──────────────────────────────────
// A parent's badge does NOT inherit to its children. Each child that
// wants a badge must declare its own `badge` field (option 1) or have its
// OWN module-registry entry under its exact route name (option 2). The
// old code matched the leading segment of a dotted name
// (`campaigns.create` → `campaigns`) and leaked the parent's badge onto
// every child — that's the "every campaign type shows Hot" bug. The fix
// is exact-match-only lookup in badgeForModule().
//
// ── BADGE vs COUNT ───────────────────────────────────────────────────────
// A static badge (hot/new/beta/info/success) and a dynamic count pill
// (from the menu-counts engine) are mutually exclusive: a count, when
// present, OVERRIDES the static badge so a single menu never shows two
// pills. To show a dynamic number instead of 'Hot', wire a count in PHP's
// get_menu_count_sources() (see class-ccsp-spa.php). A legacy static
// `count`-type badge (e.g. the old hardcoded '12') is IGNORED — only the
// live engine produces count pills.
//
// ── CSS ──────────────────────────────────────────────────────────────────
// The pill color is driven by the `type` via the `.ccsp-badge--<type>`
// class (see spa-shell.css). Built-in types: hot (red), new (blue), beta
// (purple), info (gray), success (green), count (subtle gray). Add a
// new type by adding a `.ccsp-badge--mytype { ... }` rule.
const navigation = [
    { group: true, label: 'Overview' },
    { label: 'Dashboard', icon: 'fa-tachometer-alt', to: { name: 'dashboard' }, name: 'dashboard' },

    { group: true, label: 'Marketing' },
    {
        label: 'Campaigns', icon: 'fa-bullhorn', to: { name: 'campaigns' }, name: 'campaigns',
        children: [
            { label: 'All Campaigns', icon: 'fa-list', to: { name: 'campaigns' }, name: 'campaigns' },
            { label: 'Create Campaign', icon: 'fa-plus-circle', to: { name: 'campaigns.create' }, name: 'campaigns.create' },
            // v7: campaign sub-types (mirror the header nav).
            { label: 'Normal', icon: 'fa-mail-bulk', to: { name: 'campaigns.normal' }, name: 'campaigns.normal' },
            { label: 'Recurring', icon: 'fa-sync-alt', to: { name: 'campaigns.recurring' }, name: 'campaigns.recurring' },
            { label: 'Sequence', icon: 'fa-stream', to: { name: 'campaigns.sequence' }, name: 'campaigns.sequence' },
        ],
    },
    {
        label: 'Smart Links',
        icon: 'fa-link',
        to: { name: 'smart-links' },
        name: 'smart-links',
    },

    { group: true, label: 'Audience' },
    {
        label: 'Contacts', icon: 'fa-users', 
        children: [
            // v7: subscriber sub-type (mirror the header nav).
            { label: 'Subscriber', icon: 'fa-user-tag', to: { name: 'contacts.subscriber' }, name: 'contacts.subscriber' },
        
            { label: 'Lists', icon: 'fa-list-ul', to: { name: 'contacts.lists' }, name: 'contacts.lists' },
            {
                label: 'Tags',
                icon: 'fa-tag',
                to: { name: 'contacts.tags' }
            },
            {
                label: 'List Verification',
                icon: 'fa-shield-alt',
                to: { name: 'contacts.list-verification' }
            },
            { label: 'Segments', icon: 'fa-filter', to: { name: 'contacts.segments' }, name: 'contacts.segments' },

            
            {
                label: 'Companies',
                icon: 'fa-building',
                to: { name: 'contacts.companies' }
            },
        ],
    },

    { group: true, label: 'Automation' },
    { label: 'Automations', icon: 'fa-project-diagram', to: { name: 'automations' }, name: 'automations' },

    { group: true, label: 'Content' },
    {
        label: 'Templates',
        icon: 'fa-file-alt',
        to: { name: 'templates' },
        name: 'templates',
        children: [
            {
                label: 'Email Templates',
                icon: 'fa-envelope',
                to: { name: 'templates' },
                name: 'templates'
            },
            // {
            //     label: 'Subscription Forms',
            //     icon: 'fa-user-plus',
            //     to: { name: 'templates.subscription-forms' },
            //     name: 'templates.subscription-forms'
            // },
        ],
    },

// Forms 
    {
        label: 'Forms',
        icon: 'fa-pencil-alt',
        to: { name: 'forms' },
        name: 'forms',
        children: [
            {
                label: 'Built-in',
                icon: 'fa-user-plus',
                to: { name: 'forms.builtin' },
                name: 'forms.builtin',
            },
            {
                label: 'External',
                icon: 'fa-external-link-alt',
                to: { name: 'forms.external' },
                name: 'forms.external',
            },
        ],
    },


    // { label: 'Templates', icon: 'fa-file-alt', to: { name: 'templates' }, name: 'templates' },

    { group: true, label: 'Communication' },
    { label: 'Email Inbox', icon: 'fa-inbox', to: { name: 'email-inbox' }, name: 'email-inbox' },
    { label: 'Push Notifications', icon: 'fa-bell', to: { name: 'push-notifications' }, name: 'push-notifications' },
    // { label: 'WhatsApp', icon: 'fab fa-whatsapp', to: { name: 'whatsapp' }, name: 'whatsapp' },



    { group: true, label: 'Reporting' },
    { label: 'Reports', icon: 'fa-chart-pie', to: { name: 'reports' }, name: 'reports' },

    { group: true, label: 'Configuration' },
    { label: 'Settings', icon: 'fa-cog', to: { name: 'settings' }, name: 'settings', capability: 'manage_options' },
    {
        label: 'License',
        icon: 'fa-key',
        to: { name: 'license' },
        name: 'license',
        capability: 'manage_options',
    },


    // email activities 
    {
        label: 'Email Activities',
        icon: 'fa-envelope',
        to: { name: 'email-activities' },
        name: 'email-activities',
        children: [
            {
                label: 'Email Activities',
                icon: 'fa-envelope',
                to: { name: 'email-activities' },
                name: 'email-activities',
            },
            {
                label: 'Provider Logs',
                icon: 'fa-server',
                to: { name: 'email-activities.provider-logs' },
                name: 'email-activities.provider-logs',
            },
        ],
    },

    // Standalsone ai writer ui router alone 

    { group: true, label: 'AI' },
    {
        label: 'AI',
        icon: 'fa-brain',
        to: { name: 'ai' },
        name: 'ai',
        children: [
            {
                label: 'AI Writer',
                icon: 'fa-feather-alt',
                to: { name: 'aiwriter' },
                name: 'aiwriter',
                badge: { text: 'New', type: 'new' },
            },
        ],
    },




    // Integration nav menus 
    {
        label: 'Integrations',
        icon: 'fa-plug',
        to: { name: 'integrations' },
        name: 'integrations',
        children: [
            {
                label: 'Outgoing Webhooks',
                icon: 'fa-arrow-alt-circle-up',
                to: { name: 'integrations.outgoing' },
                name: 'integrations.outgoing',
            },
            {
                label: 'Incoming Webhooks',
                icon: 'fa-arrow-alt-circle-down',
                to: { name: 'integrations.incoming' },
                name: 'integrations.incoming',
            },
        ],
    },

    // Projects and tasks 
    {
    group: true,
    label: 'Projects & Tasks',
},
{
    label: 'Projects & Tasks',
    icon: 'fa-tasks',
    to: { name: 'projects-tasks' },
    name: 'projects-tasks',
    capability: 'manage_options',
    children: [
        {
            label: 'All Projects',
            icon: 'fa-project-diagram',
            to: { name: 'projects-tasks.projects' },
            name: 'projects-tasks.projects',
        },
        {
            label: 'All Tasks',
            icon: 'fa-tasks',
            to: { name: 'projects-tasks.tasks' },
            name: 'projects-tasks.tasks',
        },
        {
            label: 'My Tasks',
            icon: 'fa-user-check',
            to: { name: 'projects-tasks.my-tasks' },
            name: 'projects-tasks.my-tasks',
        },
        {
            label: 'Calendar',
            icon: 'fa-calendar-alt',
            to: { name: 'projects-tasks.calendar' },
            name: 'projects-tasks.calendar',
        },
        {
            label: 'Activity Log',
            icon: 'fa-history',
            to: { name: 'projects-tasks.activity-log' },
            name: 'projects-tasks.activity-log',
        },
        {
            label: 'Settings',
            icon: 'fa-cog',
            to: { name: 'projects-tasks.settings' },
            name: 'projects-tasks.settings',
        },
    ],
},





];

function flattenNavigation(items) {
    items = items || navigation;
    const out = [];
    items.forEach(item => {
        if (item.group) return;
        if (item.name) out.push({ name: item.name, label: item.label, icon: item.icon });
        if (Array.isArray(item.children)) {
            item.children.forEach(c => {
                if (c.name) out.push({ name: c.name, label: c.label, icon: c.icon });
            });
        }
    });
    return out;
}

// ============================================================================
// ROUTES
// ============================================================================
// ── TO CONNECT YOUR EXISTING COMPONENTS ──
//
// For DEFAULT export (export default { ... }):
//   component: lazyModule('dashboard', 'default', 'Dashboard'),
//
// For NAMED export (export const ReportsComponent = { ... }):
//   component: lazyModule('reports', 'ReportsComponent', 'Reports'),
//
// For a file in a SUBFOLDER:
//   component: lazyUrl('settings/geo_info/geoinfo', 'default', 'GeoInfo'),
//
const routes = [
    // Each route uses lazyModule(moduleKey) — the export name, component
    // name, JS URL, CSS URL, and localization data all come from the PHP
    // registry (spa/php/class-ccsp-spa.php → get_modules_config()).
    // You only need to add the route here + a matching entry in the
    // navigation array below + a matching entry in the PHP registry.
    { path: '/', name: 'dashboard', component: lazyModule('dashboard'), meta: { title: 'Dashboard', group: 'Overview', icon: 'fa-tachometer-alt' } },
   
//    Campaigns 
   
    // { path: '/campaigns', name: 'campaigns', component: lazyModule('campaigns'), meta: { title: 'Campaigns', group: 'Marketing', icon: 'fa-bullhorn' } },
    // { path: '/campaigns/create', name: 'campaigns.create', component: lazyModule('campaigns'), meta: { title: 'Create Campaign', group: 'Marketing', icon: 'fa-plus-circle' } },
    // ── v7: campaign sub-type routes. They reuse the SAME campaigns module
    //    (lazyModule('campaigns')); the component reads $route.name to
    //    decide which internal sub-view (normal / recurring / sequence) to
    //    render. No new JS files are required.
    // { path: '/campaigns/normal',   name: 'campaigns.normal',   component: lazyModule('campaigns'), meta: { title: 'Normal Campaigns',   group: 'Marketing', icon: 'fa-mail-bulk' } },
    // { path: '/campaigns/recurring', name: 'campaigns.recurring', component: lazyModule('campaigns'), meta: { title: 'Recurring Campaigns', group: 'Marketing', icon: 'fa-sync-alt' } },
    // { path: '/campaigns/sequence',  name: 'campaigns.sequence',  component: lazyModule('campaigns'), meta: { title: 'Sequence Campaigns',  group: 'Marketing', icon: 'fa-stream' } },
    // new campaign tabbed structure similar to list groups 
    {
        path: '/campaigns',
        name: 'campaigns',
        component: lazyModule('campaigns'),
        props: { initialTab: 'all' },
        meta: {
            title: 'Campaigns',
            group: 'Marketing',
            icon: 'fa-bullhorn'
        }
    },
    {
        path: '/campaigns/create',
        name: 'campaigns.create',
        component: lazyModule('campaigns'),
        props: { initialTab: 'all' },
        meta: {
            title: 'Create Campaign',
            group: 'Marketing',
            icon: 'fa-plus-circle'
        }
    },
    {
        path: '/campaigns/normal',
        name: 'campaigns.normal',
        component: lazyModule('campaigns'),
        props: { initialTab: 'normal' },
        meta: {
            title: 'Normal Campaigns',
            group: 'Marketing',
            icon: 'fa-mail-bulk'
        }
    },
    {
        path: '/campaigns/recurring',
        name: 'campaigns.recurring',
        component: lazyModule('campaigns'),
        props: {
            initialTab: 'recurring',
            recurringModule: lazyModule('camprecurring')
        },
        meta: {
            title: 'Recurring Campaigns',
            group: 'Marketing',
            icon: 'fa-sync-alt'
        }
    },
    {
        path: '/campaigns/sequence',
        name: 'campaigns.sequence',
        component: lazyModule('campaigns'),
        props: {
            initialTab: 'sequence',
            sequenceModule: lazyModule('campsequence')
        },
        meta: {
            title: 'Sequence Campaigns',
            group: 'Marketing',
            icon: 'fa-stream'
        }
    },
            

    
    
    // { path: '/contacts/lists', name: 'contacts.lists', component: lazyModule('contacts'), meta: { title: 'Lists', group: 'Audience', icon: 'fa-list-ul' } },
    
    {
        path: '/contacts/lists',
        name: 'contacts.lists',
        component: lazyModule('lists-groups'),
        props: {
            initialTab: 'lists'
        },
        meta: {
            title: 'Lists',
            group: 'Audience',
            icon: 'fa-list-ul'
        }
    },
    {
        path: '/contacts/segments',
        name: 'contacts.segments',
        component: lazyModule('lists-groups'),
        props: {
            initialTab: 'segments',
            segmentModule: lazyModule('segment')
        },
        meta: {
            title: 'Dynamic Segments',
            group: 'Audience',
            icon: 'fa-filter'
        }
    },
    {
        path: '/contacts/tags',
        name: 'contacts.tags',
        component: lazyModule('lists-groups'),
        props: { initialTab: 'tags' },
        meta: {
            title: 'Tags',
            group: 'Audience',
            icon: 'fa-tag'
        }
    },

    {
        path: '/contacts/list-verification',
        name: 'contacts.list-verification',
        component: lazyModule('lists-groups'),
        props: { initialTab: 'verification' },
        meta: {
            title: 'List Verification',
            group: 'Audience',
            icon: 'fa-shield-alt'
        }
    },

    {
        path: '/contacts/companies',
        name: 'contacts.companies',
        component: lazyModule('lists-groups'),
        props: {
            initialTab: 'companies',
            companiesModule: lazyModule('companies')
        },
        meta: {
            title: 'Companies',
            group: 'Audience',
            icon: 'fa-building'
        }
    },
                
    
    // { path: '/contacts/segments', name: 'contacts.segments', component: lazyModule('contacts'), meta: { title: 'Segments', group: 'Audience', icon: 'fa-filter' } },
    // ── v7: subscriber sub-route (reuses the contacts module).
    // { path: '/contacts/subscriber', name: 'contacts.subscriber', component: lazyModule('contacts'), meta: { title: 'Subscribers', group: 'Audience', icon: 'fa-user-tag' } },
    {
        path: '/contacts/subscriber',
        name: 'contacts.subscriber',
        component: lazyModule('subscriber'),
        meta: {
            title: 'Subscribers',
            group: 'Audience',
            icon: 'fa-user-tag'
        }
    },
    
    
    
    { path: '/automations', name: 'automations', component: lazyModule('automations'), meta: { title: 'Automations', group: 'Automation', icon: 'fa-project-diagram' } },
    // templates center with tempaltes and subcription form
    {
        path: '/templates',
        component: lazyModule('template-center'),

        meta: {
            title: 'Templates',
            group: 'Content',
            icon: 'fa-file-alt'
        },
        children: [
            {
                path: '',
                name: 'templates',
                component: lazyModule('templates'),
                meta: {
                    title: 'Email Templates',
                    group: 'Content',
                    icon: 'fa-envelope'
                }
            },

            {
                path: 'mjml-editor',
                name: 'templates.mjml-editor',
                component: lazyModule('tempedit-mjml'),
                meta: {
                    title: 'MJML Email Editor',
                    group: 'Content',
                    icon: 'fa-code'
                }
            },

            // {
            //     path: 'subscription-forms',
            //     name: 'templates.subscription-forms',
            //     component: lazyModule('template-subscribeforms'),
            //     meta: {
            //         title: 'Subscription Forms',
            //         group: 'Content',
            //         icon: 'fa-user-plus'
            //     }
            // },
        ],
    },

    // Forms Integrations with exteral form support 
    {
        path: '/forms',
        component: lazyModule('form-center'),

        meta: {
            title: 'Forms',
            group: 'Content',
            icon: 'fa-pencil-alt',
        },

        children: [
            {
                path: '',
                name: 'forms',
                redirect: { name: 'forms.builtin' },
            },
            {
                path: 'builtin',
                name: 'forms.builtin',
                component: lazyModule('template-subscribeforms'),
                meta: {
                    title: 'Built-in Forms',
                    group: 'Content',
                    icon: 'fa-user-plus',
                },
            },
            {
                path: 'external',
                name: 'forms.external',
                component: lazyModule('external-forms'),
                meta: {
                    title: 'External Forms',
                    group: 'Content',
                    icon: 'fa-external-link-alt',
                },
            },
        ],
    },



    // New integration for webhooks only currently 


    {
        path: '/integrations',
        component: lazyModule('integrations-center'),
        meta: {
            title: 'Integrations',
            group: 'Configuration',
            icon: 'fa-plug',
        },
        children: [
            {
                path: '',
                name: 'integrations',
                redirect: { name: 'integrations.outgoing' },
            },
            {
                path: 'outgoing',
                name: 'integrations.outgoing',
                component: lazyModule('integrations-outgoing'),
                meta: {
                    title: 'Outgoing Webhooks',
                    group: 'Configuration',
                    icon: 'fa-arrow-alt-circle-up',
                },
            },
            {
                path: 'incoming',
                name: 'integrations.incoming',
                component: lazyModule('integrations-incoming'),
                meta: {
                    title: 'Incoming Webhooks',
                    group: 'Configuration',
                    icon: 'fa-arrow-alt-circle-down',
                },
            },
        ],
    },
        
    
    { path: '/email-inbox', name: 'email-inbox', component: lazyModule('email-inbox'), meta: { title: 'Email Inbox', group: 'Communication', icon: 'fa-inbox' } },
    { path: '/push-notifications', name: 'push-notifications', component: lazyModule('push-notifications'), meta: { title: 'Push Notifications', group: 'Communication', icon: 'fa-bell' } },
    
    // whatsapp

    {
        path: '/whatsapp',
        name: 'whatsapp',
        component: lazyModule('whatsapp'),
        meta: {
            title: 'WhatsApp',
            group: 'Communication',
            icon: 'fab fa-whatsapp',
        },
    },

    // whatsapp
    
    
    { path: '/reports', name: 'reports', component: lazyModule('reports'), meta: { title: 'Reports', group: 'Reporting', icon: 'fa-chart-pie' } },
    { path: '/settings', name: 'settings', component: lazyModule('settings'), meta: { title: 'Settings', group: 'Configuration', icon: 'fa-cog', capability: 'manage_options' } },

    {
        path: '/license',
        name: 'license',
        component: lazyModule('license'),
        meta: {
            title: 'License',
            group: 'Configuration',
            icon: 'fa-key',
            capability: 'manage_options',
        },
    },

    // Email activities 
    {
        path: '/email-activities',
        component: lazyModule('email-activity-center'),
        meta: {
            title: 'Email Activities',
            group: 'Communication',
            icon: 'fa-envelope',
        },
        children: [
            {
                path: '',
                name: 'email-activities',
                component: lazyModule('email-activities'),
                meta: {
                    title: 'Email Activities',
                    group: 'Communication',
                    icon: 'fa-envelope',
                },
            },
            {
                path: 'provider-logs',
                name: 'email-activities.provider-logs',
                component: lazyModule('email-provider-logs'),
                meta: {
                    title: 'Provider Logs',
                    group: 'Communication',
                    icon: 'fa-server',
                },
            },
        ],
    },

    // Ai Wrter ui  standalso ui for ai writer 


    {
        path: '/ai',
        component: lazyModule('ai-center'),
        meta: {
            title: 'AI',
            group: 'AI',
            icon: 'fa-brain',
        },
        children: [
            {
                path: '',
                name: 'ai',
                redirect: { name: 'aiwriter' },
            },
            {
                path: 'writer',
                name: 'aiwriter',
                component: lazyModule('aiwriter'),
                props: {
                    apiConfig: window.CCSPAIWriterUI || {},
                    contextKey: 'aiwriter-page',
                    title: 'AI Writer',
                    compact: false,
                    sidebarCollapsed: false,
                },
                meta: {
                    title: 'AI Writer',
                    group: 'AI',
                    icon: 'fa-feather-alt',
                    capability: 'manage_options',
                },
            },
        ],
    },
    // standlaone ui for ai writer alone 


    // smartlink page 
    {
        path: '/smart-links',
        component: lazyModule('smartlink-center'),
        meta: {
            title: 'Smart Links',
            group: 'Marketing',
            icon: 'fa-link',
        },
        children: [
            {
                path: '',
                name: 'smart-links',
                component: lazyModule('smartlinks'),
                meta: {
                    title: 'Smart Links',
                    group: 'Marketing',
                    icon: 'fa-link',
                },
            },
        ],
    },


    // smartlink page 


    // Projects and task page 

{
    path: '/projects-tasks',
    component: lazyModule('projects-tasks'),
    meta: {
        title: 'Projects & Tasks',
        group: 'Projects & Tasks',
        icon: 'fa-tasks',
        capability: 'manage_options',
    },
    props: {
        initialTask: 'projects-prjall',
    },
    children: [
        {
            path: '',
            name: 'projects-tasks',
            component: lazyModule('projects-tasks'),
            props: { initialTask: 'projects-prjall' },
        },
        {
            path: 'projects',
            name: 'projects-tasks.projects',
            component: lazyModule('projects-tasks'),
            props: { initialTask: 'projects-prjall' },
        },
        {
            path: 'tasks',
            name: 'projects-tasks.tasks',
            component: lazyModule('projects-tasks'),
            props: { initialTask: 'task-alltasks' },
        },
        {
            path: 'my-tasks',
            name: 'projects-tasks.my-tasks',
            component: lazyModule('projects-tasks'),
            props: { initialTask: 'task-mytasks' },
        },
        {
            path: 'calendar',
            name: 'projects-tasks.calendar',
            component: lazyModule('projects-tasks'),
            props: { initialTask: 'task-calendar' },
        },
        {
            path: 'activity-log',
            name: 'projects-tasks.activity-log',
            component: lazyModule('projects-tasks'),
            props: { initialTask: 'task-tasksactivitylog' },
        },
        {
            path: 'settings',
            name: 'projects-tasks.settings',
            component: lazyModule('projects-tasks'),
            props: { initialTask: 'projects-prsettings' },
        },
    ],
},

    // projects and task page 





    // Access denied
    {
        path: '/access-denied', name: 'access-denied',
        component: {
            name: 'AccessDenied',
            render() {
                return h('div', { class: 'ccsp-empty-state' }, [
                    h('div', { class: 'ccsp-empty-state__icon' }, [h('i', { class: 'fas fa-lock' })]),
                    h('h3', { class: 'ccsp-empty-state__title' }, 'Access Denied'),
                    h('p', { class: 'ccsp-empty-state__desc' }, 'You do not have permission to view this page.'),
                ]);
            },
        },
        meta: { title: 'Access Denied' },
    },
    // 404
    {
        path: '/:pathMatch(.*)*', name: 'not-found',
        component: {
            name: 'NotFound',
            render() {
                return h('div', { class: 'ccsp-empty-state' }, [
                    h('div', { class: 'ccsp-empty-state__icon' }, [h('i', { class: 'fas fa-compass' })]),
                    h('h3', { class: 'ccsp-empty-state__title' }, 'Page Not Found'),
                    h('p', { class: 'ccsp-empty-state__desc' }, 'The page you are looking for does not exist.'),
                ]);
            },
        },
        meta: { title: 'Page Not Found' },
    },
];

const router = createRouter({
    history: createWebHashHistory(),
    routes,
    scrollBehavior(to, from, saved) { return saved || { top: 0 }; },
});

router.beforeEach((to, from) => {
    const app = useAppStore();
    const { can } = usePermissions();
    if (app.hasUnsavedChanges.value) {
        if (!window.confirm(t('messages.unsavedLeave', 'You have unsaved changes. Leave this page?') +
            '\n\n' + app.state.unsavedChangesMessage)) return false;
        app.clearUnsaved();
    }
    if (to.meta && to.meta.capability) {
        const req = to.meta.capability;
        const ok = Array.isArray(req) ? req.some(c => can(c)) : can(req);
        if (!ok) return { name: 'access-denied', query: { from: to.fullPath } };
    }
    app.setGlobalLoading(true);
    return true;
});

router.afterEach((to) => {
    const app = useAppStore();
    app.setGlobalLoading(false);
    if (to.meta && to.meta.title) app.setPageTitle(to.meta.title);
    const crumbs = [];
    if (to.meta && to.meta.group) crumbs.push({ label: to.meta.group });
    if (to.meta && to.meta.title) crumbs.push({ label: to.meta.title, to: { name: to.name } });
    app.setBreadcrumbs(crumbs);
});

router.onError((err) => {
    const app = useAppStore();
    app.setGlobalLoading(false);
    if (!app.isReady.value) app.setBootError(err);
    console.error('[ccsp-spa] router error:', err);
});

// ============================================================================
// LAYOUT COMPONENTS
// ============================================================================

// --- AppBreadcrumb ---
const AppBreadcrumb = {
    name: 'AppBreadcrumb',
    setup() { const app = useAppStore(); return { app }; },
    render() {
        const crumbs = this.app.breadcrumbs.value || [];
        if (!crumbs.length) return null;
        return h('nav', { class: 'ccsp-breadcrumb', 'aria-label': 'Breadcrumb' }, [
            h('ol', { class: 'ccsp-breadcrumb__list' }, crumbs.map((c, i) => {
                const isLast = i === crumbs.length - 1;
                return h('li', { class: 'ccsp-breadcrumb__item', key: i }, [
                    i > 0 ? h('span', { class: 'ccsp-breadcrumb__sep' }, '/') : null,
                    c.to && !isLast
                        ? h(RouterLink, { to: c.to, class: 'ccsp-breadcrumb__link' }, () => c.label)
                        : h('span', { class: 'ccsp-breadcrumb__current' }, c.label),
                ]);
            })),
        ]);
    },
};

// --- AppHeaderNav (v7 — RECURSIVE NESTED MENU) ---
// Top-header navigation. v7 turns this from a flat pill list + a single
// "More" dropdown into a REAL recursive menu: every top-level item may
// carry a `children` array, and every child may carry its OWN `children`
// array, to any depth. So the header can mirror a proper IA, e.g.:
//
//     Campaigns ▾                Contacts ▾
//       All Campaigns              All Contacts
//       Create Campaign            Lists
//       Normal                     Segments
//       Recurring                  Subscriber
//       Sequence
//
// ── HOW TO ADD / EDIT HEADER MENU ITEMS ─────────────────────────────
//   The tree is NOT defined here — it comes from PHP:
//     spa/php/class-ccsp-spa.php → get_header_nav_config()
//   Each entry supports (all optional except `label`):
//     {
//       label:    'Campaigns',                 // visible text
//       icon:     'fa-bullhorn',               // FontAwesome class (no fa- prefix needed here)
//       to:       { name: 'campaigns' },       // route to navigate to (leaf items)
//       badge:    'hot' | {text,type},         // optional pill badge
//       children: [ { ...same shape... } ],    // optional submenu (recursive)
//     }
//   • Add a menu / submenu / sub-submenu → add one nested array entry in
//     PHP. No JS changes required.
//   • A parent WITH `children` opens its submenu on click (it does NOT
//     navigate, even if `to` is set — `to` is only used for active-state
//     highlighting). If you want the parent itself to be reachable, add it
//     as the first child.
//   • A leaf (no `children`) navigates on click and closes the menu.
//   • Filter from your theme: `add_filter('ccsp_spa_header_nav', ...)`.
//
// ── INTERACTION MODEL ───────────────────────────────────────────────
//   • Click a top-level parent → opens a dropdown panel below it. Only ONE
//     top-level branch is open at a time; clicking another swaps. Clicking
//     the open one again collapses it.
//   • Click a nested parent (inside a panel) → opens a flyout sub-panel to
//     the RIGHT. Again, one open per depth.
//   • Click a leaf → navigates + closes everything.
//   • Outside click / ESC / route change → closes everything.
//   This click-based model works on BOTH mouse and touch (the header nav
//   is shown at ≥ 768px, which includes touch tablets).
//
// ── "MORE" OVERFLOW ─────────────────────────────────────────────────
//   Only the first HEADER_NAV_MAX_VISIBLE top-level items render inline;
//   the rest collapse into a synthetic "More" parent whose `children` are
//   the overflow items. "More" reuses the SAME recursive renderer, so
//   nested submenus work inside it too. Bump the constant below to show
//   more items inline.
//
//   NOTE: every panel is a .ccsp-dropdown positioned absolute. Its
//   visibility depends on NO ancestor having `overflow:hidden` —
//   spa-shell.css keeps .ccsp-header__center and the nav list at
//   `overflow:visible` for exactly this reason. Don't re-add overflow
//   clipping on those elements or the panels will disappear.
//
// ── v7: NAV LIMIT IS CONFIGURABLE ────────────────────────────────────
//   Only the first N primary pills render inline (the rest collapse into
//   "More") so the top header stays clean no matter how many navs exist.
//   N comes from PHP: appConfig.headerNavMaxVisible (default below). Set
//   it from wp-config.php (CCSP_HEADER_NAV_MAX_VISIBLE) or the
//   ccsp_spa_header_nav_max_visible filter. 3–4 is the sweet spot.
const HEADER_NAV_MAX_VISIBLE = 4;


// ── v7: navHref(to) ──────────────────────────────────────────────────
// Resolve a route "to" ({ name: 'campaigns' }, { name: 'campaigns.create' },
// { path: '/reports' }, …) to a FULL URL so header/sidebar nav items can be
// real <a href> links. That makes the browser's native right-click
// "Open in new tab" + middle-click + ctrl/cmd-click work — opening that
// exact route in a new tab — while a plain left-click is intercepted for
// smooth client-side routing (see the onClick handlers in AppHeaderNav and
// AppSidebar).
//
// Hash history → the route lives after the #, so we anchor it to the
// current admin page URL:  admin.php?page=…#/campaigns
function navHref(to) {
    if (!to) return '#';
    try {
        const resolved = router.resolve(to);
        let path = resolved.fullPath || resolved.path || '';
        if (!path) return '#';
        const hash = path.charAt(0) === '#' ? path : '#' + path;
        const loc = window.location;
        return loc.origin + loc.pathname + loc.search + hash;
    } catch (e) {
        // Unknown route name (e.g. a module not yet registered) → safe no-op.
        return '#';
    }
}


// ── v8.1: Menu counts engine ─────────────────────────────────────────
// A small reactive store that surfaces per-menu COUNTS in the header nav
// and the sidebar. PHP injects appConfig.menuCounts as a map of
//   { 'contacts.lists': 42, 'contacts.tags': 7, 'contacts.subscriber': 123, ... }
// keyed by the SAME `to.name` the nav items use. main.js merges those into
// the badge at render time. Only menus whose key appears in the map (and
// whose value is a number > 0) get a count pill — so by default most
// menus show no count, and PHP controls exactly which ones do.
//
// ── HOW IT WORKS (data flow) ─────────────────────────────────────────
//   1. PHP's get_menu_counts_config() (see class-ccsp-spa.php) builds the
//      map by running the queries defined in get_menu_count_sources() —
//      each 'route.name' maps to a table count, a callback, or a
//      post-type count. Results are transient-cached (5 min).
//   2. PHP ships the map as appConfig.menuCounts (via wp_localize_script).
//   3. main.js initMenuCounts() copies it into the reactive
//      menuCountsState.counts store (dropping 0s / non-numbers).
//   4. At render time, resolveBadgeOrCount(item) calls countForItem(item);
//      if a count is found it renders a count pill, OVERRIDING any static
//      badge (hot/new/beta) so a single menu never shows two pills.
//
// ── AGGREGATE PARENTS ────────────────────────────────────────────────
//   A parent with `aggregate: true` (set in PHP's get_header_nav_config)
//   SUMS the counts of all its children that have a resolvable count.
//   So Contacts (aggregate: true) shows the total of Lists + Tags +
//   Subscribers, while each child shows its OWN number. No PHP work
//   needed for the aggregate — main.js does it.
//
// ── RUNTIME UPDATES (no reload) ─────────────────────────────────────
//   A module can push a fresh count at any time:
//       window.ccspSetMenuCount('contacts.lists', 51);
//   The reactive map updates → the nav re-renders with the new count.
//   Pass null/undefined to remove a count:
//       window.ccspSetMenuCount('contacts.lists', null);
//   Read the current count from JS:
//       window.ccspGetMenuCount('contacts.lists'); // → 51 or null
//
// ── HELPERS ─────────────────────────────────────────────────────────
//   countForName(name)   — looks up appConfig.menuCounts[name]
//   countForItem(item)   — item.count > item.to.name > aggregate sum
//   ccspSetMenuCount     — push a live update (above)
//   ccspGetMenuCount     — read a live count (above)
const menuCountsState = reactive({ counts: {} });
(function initMenuCounts() {
    const raw = (appConfig && appConfig.menuCounts) || {};
    const out = {};
    Object.keys(raw).forEach(function (k) {
        const v = raw[k];
        if (typeof v === 'number' && isFinite(v) && v >= 0) out[k] = Math.floor(v);
    });
    menuCountsState.counts = out;
})();

function countForName(name) {
    if (!name) return null;
    const v = menuCountsState.counts[name];
    return (typeof v === 'number' && v > 0) ? v : null;
}

// Resolve a count for a nav item. Priority:
//   1. explicit item.count (number) — overrides everything
//   2. the item's own `to.name` (looked up in menuCounts)
//   3. if the item is a parent (has children, no own to.name) and the PHP
//      config marks it `aggregate: true`, sum the counts of all children
//      that have a resolvable count. This lets a parent like "Contacts"
//      show the SUM of Lists + Tags + Subscribers when configured.
function countForItem(item) {
    if (!item) return null;
    if (typeof item.count === 'number' && item.count > 0) return item.count;
    const own = countForName(item.to && item.to.name);
    if (own != null) return own;
    if (item.aggregate && Array.isArray(item.children) && item.children.length) {
        let sum = 0, any = false;
        item.children.forEach(function (c) {
            const v = countForItem(c);
            if (v != null) { sum += v; any = true; }
        });
        return any ? sum : null;
    }
    return null;
}

// Expose a setter + getter so modules can update / read a count at runtime
// (e.g. after the user creates a new list). The setter is idempotent +
// reactive; the getter returns null when no count is configured.
if (typeof window !== 'undefined') {
    window.ccspSetMenuCount = function (name, value) {
        if (!name) return;
        if (typeof value === 'number' && isFinite(value) && value >= 0) {
            menuCountsState.counts[name] = Math.floor(value);
        } else if (value == null) {
            delete menuCountsState.counts[name];
        }
    };
    window.ccspGetMenuCount = function (name) {
        if (!name) return null;
        const v = menuCountsState.counts[name];
        return (typeof v === 'number' && v > 0) ? v : null;
    };
}

// v8: module-level item-key helper. Used by AppHeaderNav.setup() (which
// runs before methods are bound) AND by the AppHeaderNav.methods.itemKey
// wrapper. Stable per-item key for openPath + Vue :key.
function navItemKey(item, idx) {
    if (item && item.to && item.to.name) return item.to.name;
    if (item && item.label) return String(item.label).toLowerCase().replace(/[^a-z0-9]+/g, '-');
    return 'i' + idx;
}

const AppHeaderNav = {
    name: 'AppHeaderNav',
    setup() {
        const router = useRouter();

        // Normalize the PHP-provided header nav tree ONCE: deep-clone +
        // resolve badges recursively (own badge, else mirrored from the
        // module registry when `to.name` matches a registered module).
        const allItems = (appConfig.headerNav || []).map(normalizeItem);

        // v8: configurable inline-pill limit. PHP sends
        // appConfig.headerNavMaxVisible (default HEADER_NAV_MAX_VISIBLE = 4).
        // Anything beyond it collapses into "More" so the header stays clean.
        const maxVisible = (typeof appConfig.headerNavMaxVisible === 'number'
            && appConfig.headerNavMaxVisible > 0)
            ? appConfig.headerNavMaxVisible
            : HEADER_NAV_MAX_VISIBLE;

        // Top-level pills. The first `maxVisible` render inline; the rest
        // collapse into a synthetic "More" parent whose `children`
        // are the overflow items. "More" is rendered by the SAME recursive
        // renderer, so nested submenus work inside it too.
        const topItems = computed(() => {
            const vis = allItems.slice(0, maxVisible);
            const ov  = allItems.slice(maxVisible);
            if (!ov.length) return vis;
            return vis.concat([{
                label: t('common.more', 'More'),
                icon:  'fa-ellipsis-h',
                children: ov,
                _isMore: true,
            }]);
        });

        // ── v8.1: hover-traverse with intent timers ─────────────────────
        // openPath is a stack of item keys, one per depth:
        //   openPath = ['campaigns']            → Campaigns root dropdown open
        //   openPath = ['campaigns', 'reports'] → … + Reports flyout open
        // Only one item is open per depth. The stack is driven by HOVER:
        // hovering a parent pushes its key at its depth (truncating anything
        // deeper); hovering a leaf does nothing. Clicking a parent PINS it
        // (sets pinnedDepth) so the dropdown stays open even when the pointer
        // leaves the menu — the requested "dropdown should sustain" behavior.
        // Clicking a leaf navigates + collapses everything. Outside click /
        // ESC / route change clear both hover and pin.
        //
        // v8.1: HOVER-TRAVERSE FIX. The old code closed deeper panels on
        // `mouseleave` of a menu row, which broke traversing from a parent
        // pill DOWN into its dropdown (the 6px gap between pill and panel
        // fired mouseleave → closed the panel before the cursor reached it).
        // The new model uses a CLOSING TIMER: when the pointer leaves a row
        // or a panel, we DON'T close immediately — we start a short close
        // timer (~220ms). Any `mouseenter` on ANY still-open row or panel in
        // the current path CANCELS the timer. So:
        //   • Pill → leave → timer starts → cursor enters the dropdown panel
        //     (within 220ms) → timer cancelled → panel stays open. ✓
        //   • Pill → leave → cursor goes elsewhere → timer fires → panel
        //     closes. ✓
        //   • Submenu row → leave → cursor enters its flyout → cancelled. ✓
        // This is the "hover-intent" pattern used by every desktop menu
        // (VS Code, GitHub, etc.) and gives the user a forgiving path from
        // any menu row to any of its submenus.
        const openPath = ref([]);
        const pinnedDepth = ref(-1);   // -1 = nothing pinned; ≥0 = depth pinned
        const pinnedKey   = ref(null); // the item key that's pinned at pinnedDepth
        let _closeTimer = null;        // deferred-hover-out timer (hover intent)
        const CLOSE_DELAY = 220;       // ms grace period for cursor to traverse
        function _clearCloseTimer() {
            if (_closeTimer) { clearTimeout(_closeTimer); _closeTimer = null; }
        }

        function closeAll() {
            _clearCloseTimer();
            openPath.value = [];
            pinnedDepth.value = -1;
            pinnedKey.value = null;
        }

        // Open (hover) a specific item at a specific depth. Truncates any
        // deeper open items so only one branch is open per depth. Cancels
        // any pending close timer (the user is actively hovering an item in
        // the path, so the menu must stay open). Used by both the hover
        // handler and the pin handler.
        function openAt(item, depth, idx) {
            _clearCloseTimer();
            const key = navItemKey(item, idx);
            const next = openPath.value.slice(0, depth);
            next[depth] = key;
            openPath.value = next;
        }

        // Schedule a deferred close of everything DEEPER than `depth`.
        // This is the hover-OUT path: we don't close immediately (the cursor
        // might be traversing INTO the submenu that just opened). Instead,
        // start a CLOSE_DELAY timer. Any `mouseenter` on an open row/panel
        // calls openAt()/cancelHoverClose() and clears the timer.
        //
        // Pinned branches are NEVER closed by hover-out (the pin protects
        // them) — only by a click or an outside click.
        function scheduleCloseDeeperThan(depth) {
            _clearCloseTimer();
            // If a depth ≤ depth is pinned, the pinned branch (and its
            // ancestors) must stay open. Only deeper levels could close,
            // but we still defer so the user can re-enter a pinned row's
            // flyout without it snapping closed.
            _closeTimer = setTimeout(function () {
                _closeTimer = null;
                if (pinnedDepth.value >= 0 && pinnedDepth.value <= depth) {
                    // Keep the pinned branch + its ancestors open; only
                    // truncate deeper than the pin.
                    openPath.value = openPath.value.slice(0, pinnedDepth.value + 1);
                    return;
                }
                openPath.value = openPath.value.slice(0, depth);
                if (pinnedDepth.value >= depth) {
                    pinnedDepth.value = -1;
                    pinnedKey.value = null;
                }
            }, CLOSE_DELAY);
        }

        // Cancel a pending close (called by panel/row mouseenter). Lets the
        // cursor travel from a row into its submenu across the gap without
        // the menu collapsing.
        function cancelHoverClose() { _clearCloseTimer(); }

        // Close the menu on outside click + ESC + route change.
        function onDocClick() { closeAll(); }
        function onKey(e) { if (e.key === 'Escape') closeAll(); }
        onMounted(() => {
            document.addEventListener('click', onDocClick);
            document.addEventListener('keydown', onKey);
        });
        onUnmounted(() => {
            document.removeEventListener('click', onDocClick);
            document.removeEventListener('keydown', onKey);
            _clearCloseTimer();
        });
        watch(() => router.currentRoute.value.fullPath, closeAll);

        // v8: viewport-aware flip. After a flyout panel renders, measure
        // whether its right edge would overflow the viewport. If so, add a
        // `.is-flip-left` class to that panel so the CSS flips it to the
        // LEFT of its parent. Conversely, if a flyout (e.g. one inside an
        // .is-edge top-level pill that's been flipping left) overflows the
        // LEFT edge, add `.is-flip-right` to send it back to the right.
        // This runs on every render (cheap: only the open panels exist).
        function reflowPanels(rootEl) {
            // Guard against non-Element $el. When render() returns null (e.g.
            // on the Free build, where AppHeaderNav renders nothing), Vue 3
            // sets this.$el to a comment-node placeholder (<!---->), which is
            // truthy but has NO querySelectorAll — calling it would throw
            // "rootEl.querySelectorAll is not a function". Only proceed when
            // $el is a real Element with the method.
            if (!rootEl || typeof rootEl.querySelectorAll !== 'function') return;
            const panels = rootEl.querySelectorAll('.ccsp-header-nav__panel--flyout');
            const vw = window.innerWidth;
            for (let i = 0; i < panels.length; i++) {
                const p = panels[i];
                const r = p.getBoundingClientRect();
                const overflowRight = r.right > vw - 8;
                const overflowLeft  = r.left < 8;
                if (overflowRight) {
                    p.classList.add('is-flip-left');
                    p.classList.remove('is-flip-right');
                } else if (overflowLeft) {
                    p.classList.add('is-flip-right');
                    p.classList.remove('is-flip-left');
                } else {
                    // Fits as-is — clear any runtime flip overrides so the
                    // static CSS (is-edge) decides the default direction.
                    p.classList.remove('is-flip-left');
                    p.classList.remove('is-flip-right');
                }
            }
        }

        return { router, topItems, openPath, pinnedDepth, pinnedKey, closeAll, openAt, scheduleCloseDeeperThan, cancelHoverClose, reflowPanels };
    },
    updated() { this.reflowPanels(this.$el); },
    mounted() { this.reflowPanels(this.$el); },
    methods: {
        // Stable per-level key for an item (used for openPath + Vue :key).
        // Delegates to the module-level navItemKey() so setup() can use the
        // same key without waiting for methods to bind.
        itemKey(item, idx) {
            return navItemKey(item, idx);
        },
        hasChildren(item) {
            return !!(item && Array.isArray(item.children) && item.children.length);
        },
        // v8.1: resolve a NON-COUNT static badge for an item. Returns null
        // when the item has no static badge OR when its static badge is a
        // `count`-type (legacy placeholder like the old hardcoded Contacts
        // '12'). The live count engine (resolveCount) is the ONLY source of
        // count pills; a legacy static count badge is ignored so it can't
        // leak the same number onto every child menu.
        resolveBadge(item) {
            const own = normalizeBadge(item && item.badge);
            if (own && own.type !== 'count') return own;
            const reg = badgeForModule(item && item.to && item.to.name);
            if (reg && reg.type !== 'count') return reg;
            return null;
        },
        // v8: resolve a numeric count pill for an item. Returns null when
        // no count is configured (most items), so most menus show no count
        // pill. PHP controls exactly which menus opt in via appConfig.menuCounts.
        resolveCount(item) {
            return countForItem(item);
        },
        // Combined badge: a count pill when a count is configured, else the
        // static badge (hot/new/beta/info). A count overrides the static
        // badge so a single menu doesn't show two pills at once.
        resolveBadgeOrCount(item) {
            const c = this.resolveCount(item);
            if (c != null) {
                return { text: String(c), type: 'count' };
            }
            return this.resolveBadge(item);
        },
        isActiveItem(item) {
            const name = item && item.to && item.to.name;
            if (!name) return false;
            const cur = this.router.currentRoute.value.name;
            if (cur === name) return true;
            // A parent is "active" when any of its sub-routes is current
            // (e.g. Campaigns lights up on /campaigns/normal).
            return typeof cur === 'string' && cur.indexOf(name + '.') === 0;
        },
        // v8.1: hover-IN on a parent → open its panel at this depth (and
        // close anything deeper). Hovering a leaf does nothing (its row
        // just gets a hover state). Cancels any pending close timer (the
        // cursor is back on a path item, so the menu must stay open).
        hoverIn(item, depth, idx) {
            if (!this.hasChildren(item)) return;
            this.openAt(item, depth, idx);
        },
        // v8.1: hover-OUT of a row → SCHEDULE a deferred close of deeper
        // panels (CLOSE_DELAY ms). Any mouseenter on an open row/panel
        // cancels the timer, so the cursor can traverse from a parent pill
        // DOWN into its dropdown, or from a submenu row INTO its flyout,
        // without the menu collapsing. Pinned branches are protected (the
        // timer won't close them — only a click or outside-click can).
        hoverOut(depth) {
            this.scheduleCloseDeeperThan(depth);
        },
        // v8: click handler — PINS the dropdown (or un-pins if already
        // pinned). On a leaf, navigates + closes everything. This is the
        // requested "dropdown should sustain on click" behavior: a click
        // toggles the pin so the menu stays open after the pointer leaves,
        // and a second click collapses it.
        clickItem(item, depth, idx) {
            const hasKids = this.hasChildren(item);
            if (!hasKids) {
                this.navigateItem(item);
                return;
            }
            // Parent: toggle the pin at this depth. Only un-pin if the
            // click is on the SAME item that's currently pinned (so
            // clicking a sibling while a different sibling is pinned
            // re-pins the new sibling instead of collapsing everything).
            const key = this.itemKey(item, idx);
            const isPinned = this.pinnedDepth === depth && this.pinnedKey === key;
            if (isPinned) {
                // Already pinned → unpin + close.
                this.closeAll();
            } else {
                // Pin it (open on hover first if not already, then pin).
                this.openAt(item, depth, idx);
                this.pinnedDepth = depth;
                this.pinnedKey = key;
            }
        },
        navigateItem(item) {
            if (item && item.to) {
                const r = this.router.push(item.to);
                if (r && typeof r.catch === 'function') r.catch(function () { /* ignore dup-nav */ });
            }
            this.closeAll();
        },

        // ── Recursive renderer ───────────────────────────────────────
        // Renders ONE item: a button + (if it has children AND is open) a
        // panel containing its children. Children are rendered by calling
        // this method again at depth+1, so the menu supports unlimited
        // nesting. depth 0 = top-level pill + root dropdown; depth ≥ 1 =
        // menu row + right flyout.
        //
        // v8 INTERACTION MODEL:
        //   • HOVER a parent → opens its panel at that depth (closing any
        //     deeper panels). One open per depth.
        //   • HOVER a leaf → just the row's hover state (no panel).
        //   • CLICK a parent → PINS the panel so it stays open even when
        //     the pointer leaves the menu (the requested "sustain" behavior).
        //     A second click collapses it.
        //   • CLICK a leaf → navigates + collapses everything.
        //   • Outside click / ESC / route change → closes everything.
        //   • Flyouts open to the RIGHT by default; the CSS flips them to
        //     the LEFT when they would overflow the viewport (the JS also
        //     measures + flips via .is-flip-left for the final fallback).
        renderItem(item, depth, idx, isLast) {
            const key      = this.itemKey(item, idx);
            const hasKids  = this.hasChildren(item);
            const isOpen   = this.openPath[depth] === key;
            const active   = this.isActiveItem(item);
            const badge    = this.resolveBadgeOrCount(item);
            const isRoot   = depth === 0;
            const isPinned = isOpen && this.pinnedDepth === depth && this.pinnedKey === key;

            const btnClass = [
                isRoot ? 'ccsp-header-nav__item' : 'ccsp-header-nav__subitem',
                {
                    'is-active':    active,
                    'is-open':      isOpen,
                    'is-pinned':    isPinned,
                    'has-children': hasKids,
                    'is-more':      !!(item && item._isMore),
                },
            ];

            const btnChildren = [];
            if (item.icon) {
                btnChildren.push(h('i', { class: faIconClasses(item.icon, 'ccsp-header-nav__icon') }));
            }
            btnChildren.push(h('span', { class: 'ccsp-header-nav__label' }, item.label));
            if (badge) {
                btnChildren.push(h('span', {
                    class: ['ccsp-badge', 'ccsp-badge--' + badge.type],
                    title: badge.text,
                }, badge.text));
            }
            if (hasKids) {
                // Root: chevron up/down. Flyout: chevron right (left when open).
                const caretIcon = isRoot
                    ? (isOpen ? 'fa-chevron-up' : 'fa-chevron-down')
                    : (isOpen ? 'fa-chevron-left' : 'fa-chevron-right');
                btnChildren.push(h('i', { class: ['fas', caretIcon, 'ccsp-header-nav__caret'] }));
            }

            // v7: render a real <a href> when the item has a destination
            // (item.to) so the browser shows its native right-click "Open in
            // new tab" and supports middle / ctrl / cmd-click to open that
            // route in a new tab. Plain left-click is intercepted for
            // client-side routing / submenu toggling; every other click
            // (middle, ctrl, shift, right) falls through to the browser,
            // which opens the href in a new tab. Items with NO destination
            // (e.g. the synthetic "More" parent) stay <button>.
            const hasTo  = !!(item && item.to);
            const navTag = hasTo ? 'a' : 'button';
            const navProps = {
                class: btnClass,
                onClick: (e) => {
                    // Let the browser handle middle-click, ctrl/cmd-click,
                    // shift-click, alt-click natively (open in new tab /
                    // new window). Right-click fires 'contextmenu', not
                    // 'click', so it's never intercepted — the browser
                    // shows "Open in new tab" because this is an <a href>.
                    if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
                    // Plain left-click → toggle pin (parent) or navigate
                    // (leaf). preventDefault so the <a> doesn't follow its
                    // href; stopPropagation so the document-click handler
                    // (which closes the menu) doesn't fire on the same
                    // click that pinned/toggled it.
                    e.preventDefault();
                    e.stopPropagation();
                    this.clickItem(item, depth, idx);
                },
                // v8: HOVER handlers. Hovering a parent opens its panel at
                // this depth (closing any deeper); hovering a leaf does
                // nothing. Hover-OUT closes deeper panels (unless pinned).
                onMouseenter: (e) => {
                    e.stopPropagation();
                    this.hoverIn(item, depth, idx);
                },
                onMouseleave: () => {
                    this.hoverOut(depth);
                },
                onFocus: (e) => { this.hoverIn(item, depth, idx); },
                onBlur:  () => { this.hoverOut(depth); },
                'aria-haspopup': hasKids ? 'true' : null,
                'aria-expanded': hasKids ? (isOpen ? 'true' : 'false') : null,
                title: item.label,
            };
            if (hasTo) navProps.href = navHref(item.to);
            const btn = h(navTag, navProps, btnChildren);

            const liClass = [
                isRoot ? 'ccsp-header-nav__item-wrap' : 'ccsp-header-nav__subitem-wrap',
                {
                    // Mark the last top-level item so CSS can right-align its
                    // root dropdown and flip its flyouts to the LEFT (so they
                    // don't overflow the viewport's right edge).
                    'is-edge': isLast && isRoot,
                    'is-open': isOpen && hasKids,
                    'is-pinned': isPinned,
                },
            ];

            const liChildren = [btn];
            if (hasKids && isOpen) {
                const panelClass = [
                    'ccsp-dropdown',
                    'ccsp-header-nav__panel',
                    isRoot ? 'ccsp-header-nav__panel--root' : 'ccsp-header-nav__panel--flyout',
                ];
                const list = h('ul', { class: 'ccsp-header-nav__panel-list', role: 'menu' },
                    item.children.map((child, ci) => this.renderItem(
                        child, depth + 1, ci, ci === item.children.length - 1
                    ))
                );
                liChildren.push(h('div', {
                    class: panelClass,
                    role: 'menu',
                    // v8.1: clicks on the panel background (the gaps between
                    // rows) should NOT bubble to the document handler (which
                    // would close the whole menu). Button clicks already call
                    // stopPropagation themselves. Hover events on the panel
                    // background CANCEL any pending close timer so the cursor
                    // can travel from the parent pill DOWN into the dropdown
                    // (across the 6px gap) without the menu collapsing — this
                    // is the hover-traverse fix.
                    onClick: (e) => e.stopPropagation(),
                    onMouseenter: (e) => { e.stopPropagation(); this.cancelHoverClose(); },
                    onMouseleave: () => { this.hoverOut(depth); },
                }, [list]));
            }

            return h('li', { class: liClass, key: key + '-' + depth }, liChildren);
        },
    },
    render() {
        // ── FREE BUILD: render nothing in the top header ────────────────
        // The Free build has no Pro top-header nav (the top-nav pills are a
        // Pro feature), and a Free build can never show a meaningful license
        // banner (it can't activate a Pro license). So bail out immediately
        // — no banner, no nav, just `null`. This keeps the Free header clean
        // and lets the rest of the header (logo, theme toggle, profile) sit
        // where it should.
        if (!isProBuild()) {
            return null;
        }

        // ── v7: LICENSE GATE (Pro builds only) ──────────────────────────
        // On a PRO build with an INVALID license, the whole header nav is
        // replaced by a compact "License Not Activated" + Activate button
        // banner (mirrors the old dashboard.php center fallback). The Pro
        // badge next to the logo is also hidden in this state (see AppHeader).
        //
        // (Free builds already returned null above, so this branch only ever
        // runs on the Pro build.)
        if (appConfig.license && !appConfig.license.isValid) {
            const pageUrl = (appConfig.license && appConfig.license.pageUrl) || '#';
            return h('div', {
                class: 'ccsp-license-banner',
                role: 'alert',
                'aria-label': t('license.notActivated', 'License Not Activated'),
            }, [
                h('span', { class: 'ccsp-license-banner__icon' }, [
                    h('i', { class: 'fas fa-lock' }),
                ]),
                h('span', { class: 'ccsp-license-banner__text' },
                    t('license.notActivated', 'License Not Activated')),
                h('a', {
                    class: 'ccsp-license-banner__btn',
                    href: pageUrl,
                    // It's a wp-admin link in the same tab.
                }, [
                    t('license.activateNow', 'Activate Now'),
                    h('i', { class: 'fas fa-arrow-right ccsp-license-banner__btn-icon' }),
                ]),
            ]);
        }

        // this.topItems is a setup()-returned computed → auto-unwrapped on
        // the instance, so it IS the array here (do NOT use .value).
        const top = this.topItems || [];
        if (!top.length) return null;

        return h('nav', { class: 'ccsp-header-nav', 'aria-label': 'Primary' }, [
            h('ul', { class: 'ccsp-header-nav__list' },
                top.map((item, i) => this.renderItem(item, 0, i, i === top.length - 1))
            ),
        ]);
    },
};

// --- AppHeader ---
const AppHeader = {
    name: 'AppHeader',
    components: { AppHeaderNav },
    setup() {
        const app = useAppStore();
        const nav = useNavigation();
        const theme = useTheme();
        const router = useRouter();
        const user = useUserStore();
        const notif = useNotificationStore();
        const layoutMode = useLayoutMode();
        return { app, nav, theme, router, user, notif, layoutMode };
    },
    data() {
        return {
            themeOpen: false, notifOpen: false,
            profileOpen: false, quickOpen: false,
            // v9: layout-mode switcher dropdown open state (mirrors themeOpen).
            layoutOpen: false,
            // v8.2: avatar upload/delete in-flight flags (drive the spinner
            // + disabled state on the buttons). Kept on data() so the render
            // function can read them reactively.
            avatarUploading: false,
            avatarDeleting: false,
        };
    },
    computed: {
        logoSrc() {
            const light = appConfig.branding.lightLogo;
            const dark = appConfig.branding.darkLogo;
            return this.theme.resolved.value === 'dark' && dark ? dark : light;
        },
        // NEW in v5: read the layout flag so the header knows whether the
        // hamburger button should be shown at all (no sidebar = no hamburger).
        showHamburger() {
            return appConfig.layout.use_leftside_nav;
        },
        // Search-button label (kept short — the button is icon-only on desktop).
        searchLabel() {
            return t('header.search', 'Search or jump to...');
        },
    },
    methods: {
        onDocClick(e) {
            const refs = ['themeSwitcher', 'notifCenter', 'userMenu', 'quickActions', 'layoutSwitcher'];
            const anyInside = refs.some(r => this.$refs[r] && this.$refs[r].contains(e.target));
            if (!anyInside) {
                this.themeOpen = false;
                this.notifOpen = false;
                this.profileOpen = false;
                this.quickOpen = false;
                this.layoutOpen = false;
            }
        },
        setTheme(m, event) {
            this.theme.setMode(m, event);
            this.themeOpen = false;
        },
        // v9: layout mode switcher — fullscreen vs comfortable. Mirrors
        // setTheme(): close the dropdown, then delegate to the layoutMode
        // store (which sets the cookie + reloads so PHP re-renders the body
        // class / admin-bar visibility for the new mode).
        toggleLayout() { this.layoutOpen = !this.layoutOpen; if (this.layoutOpen) { this.notifOpen = false; this.profileOpen = false; this.themeOpen = false; this.quickOpen = false; } },
        setLayout(m) { this.layoutMode.setMode(m); this.layoutOpen = false; },
        goSettings() { this.router.push({ name: 'settings' }); },
        goProfile() { window.location.href = appConfig.wpAdminUrl + 'profile.php'; },
        goWpDashboard() { window.location.href = appConfig.wpAdminUrl; },
        logout() {
            window.location.href = appConfig.user.logoutUrl
                || (appConfig.wpAdminUrl + 'wp-login.php?action=logout');
        },
        onNotifClick(n) { this.notif.markRead(n.id); if (n.url) window.location.href = n.url; },
        markAllRead() { this.notif.markAllRead(); },
        toggleNotif() { this.notifOpen = !this.notifOpen; if (this.notifOpen) { this.profileOpen = false; this.themeOpen = false; this.quickOpen = false; this.layoutOpen = false; } },
        toggleProfile() { this.profileOpen = !this.profileOpen; if (this.profileOpen) { this.notifOpen = false; this.themeOpen = false; this.quickOpen = false; this.layoutOpen = false; } },
        toggleTheme() { this.themeOpen = !this.themeOpen; if (this.themeOpen) { this.notifOpen = false; this.profileOpen = false; this.quickOpen = false; this.layoutOpen = false; } },
        toggleQuick() { this.quickOpen = !this.quickOpen; if (this.quickOpen) { this.notifOpen = false; this.profileOpen = false; this.themeOpen = false; this.layoutOpen = false; } },
        openSearch() { this.app.openCommandPalette(); },

        // ── v8.2: Avatar upload / delete ───────────────────────────────
        // Opens the hidden <input type=file> (rendered in the dropdown).
        // accept is restricted to png/jpg/webp on the element itself AND
        // re-validated server-side. We reset .value first so picking the
        // SAME file twice in a row still fires `change`.
        onUploadAvatarClick() {
            const input = this.$refs.avatarFileInput;
            if (!input) return;
            input.value = '';
            input.click();
        },
        // Fired when the user picks a file. Performs a client-side guard
        // (type + size) then uploads via FormData to the WP admin-ajax
        // endpoint registered in class-ccsp-spa.php. Uses ElNotification
        // directly for the success / error toasts (Element Plus is enqueued
        // by the SPA bootstrap, so it's always available here).
        onAvatarFileChange(e) {
            const input = e && e.target;
            const file = input && input.files && input.files[0];
            if (!file) return;
            // Client-side type guard (server re-checks with finfo).
            const okTypes = ['image/png', 'image/jpeg', 'image/webp'];
            if (okTypes.indexOf(file.type) === -1) {
                elNotify.error({
                    title: t('avatar.invalidTypeTitle', 'Unsupported file'),
                    message: t('avatar.invalidType', 'Only PNG, JPG and WebP images are allowed.'),
                });
                input.value = '';
                return;
            }
            // 2 MB cap (matches the PHP side).
            if (file.size > 2 * 1024 * 1024) {
                elNotify.error({
                    title: t('avatar.tooLargeTitle', 'File too large'),
                    message: t('avatar.tooLarge', 'The image is too large. Maximum size is 2 MB.'),
                });
                input.value = '';
                return;
            }
            const ajaxUrl = appConfig.user.ajaxUrl
                || (appConfig.wpAdminUrl + 'admin-ajax.php');
            const nonce = appConfig.user.avatarUploadNonce || '';
            const fd = new FormData();
            fd.append('action', 'ccsp_avatar_upload');
            fd.append('nonce', nonce);
            fd.append('file', file, file.name);
            this.avatarUploading = true;
            const self = this;
            api.upload(ajaxUrl, fd)
                .then(function (res) {
                    // WP sends { success, data: { avatar, hasCustomAvatar, ... } }
                    const data = (res && res.data) || {};
                    const url = data.avatar || '';
                    if (!url) {
                        throw new Error(t('avatar.updateFailed', 'Avatar update failed. Please try again.'));
                    }
                    self.user.setAvatar(url, data.hasCustomAvatar !== false);
                    window.dispatchEvent(new CustomEvent('ccsp-avatar-updated', {
                        detail: {
                            avatar: url,
                            hasCustomAvatar: data.hasCustomAvatar !== false
                        }
                    }));
                    elNotify.success({
                        title: t('avatar.updatedTitle', 'Avatar updated'),
                        message: t('avatar.updated', 'Your profile photo has been updated.'),
                        position: "bottom-right",
                    });
                })
                .catch(function (err) {
                    const msg = (err && err.body && err.body.data && err.body.data.message)
                        || (err && err.message)
                        || t('avatar.updateFailed', 'Avatar update failed. Please try again.');
                    elNotify.error({
                        title: t('avatar.updateFailedTitle', 'Update failed'),
                        message: msg,
                    });
                })
                .then(function () {
                    self.avatarUploading = false;
                    // Reset so the same file can be re-selected.
                    try { if (input) input.value = ''; } catch (e) {}
                });
        },
        // Deletes the current custom avatar (reverts to Gravatar). Asks for
        // confirmation via ElMessageBox first since the action is irreversible.
        onDeleteAvatarClick() {
            const self = this;
            elConfirm({
                title: t('avatar.deleteTitle', 'Remove avatar'),
                message: t('avatar.deleteConfirm', 'Remove your custom avatar and revert to Gravatar?'),
                confirmText: t('avatar.delete', 'Remove'),
                type: 'danger',
            }).then(function (ok) {
                if (!ok) return;
                const ajaxUrl = appConfig.user.ajaxUrl
                    || (appConfig.wpAdminUrl + 'admin-ajax.php');
                const nonce = appConfig.user.avatarDeleteNonce || '';
                self.avatarDeleting = true;
                api.postForm(ajaxUrl, {
                    action: 'ccsp_avatar_delete',
                    nonce: nonce,
                })
                    .then(function (res) {
                        const data = (res && res.data) || {};
                        const url = data.avatar || '';
                        self.user.setAvatar(url, false);
                        window.dispatchEvent(new CustomEvent('ccsp-avatar-updated', {
                            detail: {
                                avatar: url,
                                hasCustomAvatar: false
                            }
                        }));
                        elNotify.success({
                            title: t('avatar.removedTitle', 'Avatar removed'),
                            message: data.message || t('avatar.removed', 'Your custom avatar was removed and Gravatar is now in use.'),
                            position: "bottom-right",
                        });
                    })
                    .catch(function (err) {
                        const msg = (err && err.body && err.body.data && err.body.data.message)
                            || (err && err.message)
                            || t('avatar.deleteFailed', 'Could not remove the avatar. Please try again.');
                        elNotify.error({
                            title: t('avatar.deleteFailedTitle', 'Remove failed'),
                            message: msg,
                            position: "bottom-right",
                        });
                    })
                    .then(function () { self.avatarDeleting = false; });
            });
        },
    },
    mounted() { document.addEventListener('click', this.onDocClick); },
    unmounted() { document.removeEventListener('click', this.onDocClick); },
    render() {
        const t_ = this.theme;
        const u = this.user;
        const notif = this.notif;
        const count = notif.unreadCount.value;
        const items = notif.items.value || [];
        const quickActions = [
            { label: t('campaigns.createCampaign', 'Create Campaign'), icon: 'fa-bullhorn', to: { name: 'campaigns.create' } },
            {
                label: t('contacts.addContact', 'Add Contact'),
                icon: 'fa-user-plus',
                to: { name: 'contacts.subscriber' },
            }, 
            { label: t('automations.createWorkflow', 'Create Automation'), icon: 'fa-project-diagram', to: { name: 'automations' } },
            { label: t('email_inbox.compose', 'Compose Email'), icon: 'fa-paper-plane', to: { name: 'email-inbox' } },
        ];

        // Build the left cluster. When the sidebar is disabled, we hide the
        // hamburger button entirely (it would have nothing to open).
        const leftChildren = [];
        if (this.showHamburger) {
            leftChildren.push(h('button', {
                class: 'ccsp-header__hamburger',
                onClick: () => this.nav.toggleMobile(),
                'aria-label': 'Toggle navigation',
            }, [h('i', { class: 'fas fa-bars' })]));
        }
        // v7: build the brand button's children. When this is the Pro build
        // AND the license is valid, the "Pro" badge is appended INSIDE the
        // brand button so it hugs the logo (matching the old dashboard.php
        // .ccsp-logo-wrap layout). On a Free build the badge never shows —
        // a Free build can't legitimately show a "Pro" label.
        const brandChildren = this.logoSrc
            ? [h('img', { src: this.logoSrc, alt: appConfig.branding.name, class: 'ccsp-header__brand-logo' })]
            : [
                h('span', { class: 'ccsp-header__brand-mark' }, appConfig.branding.shortName),
                h('span', { class: 'ccsp-header__brand-name' }, appConfig.branding.name),
              ];
        if (isProBuild() && appConfig.license && appConfig.license.isValid) {
            brandChildren.push(h('span', {
                class: 'ccsp-pro-badge',
                title: t('license.proActive', 'Pro version active'),
            }, t('license.pro', 'Pro')));
        }
        leftChildren.push(h('button', {
            class: 'ccsp-header__brand',
            onClick: () => this.router.push({ name: 'dashboard' }),
        }, brandChildren));

        return h('header', { class: 'ccsp-header' }, [
            // LEFT: hamburger (mobile, when sidebar enabled) + brand
            h('div', { class: 'ccsp-header__left' }, leftChildren),

            // CENTER: header navigation pills (NEW in v5)
            h('div', { class: 'ccsp-header__center' }, [
                h(AppHeaderNav),
            ]),

            // RIGHT: actions
            h('div', { class: 'ccsp-header__right' }, [
                // Mobile search icon — visible only on mobile
                h('button', {
                    class: 'ccsp-header__mobile-search',
                    onClick: this.openSearch,
                    'aria-label': 'Search',
                    title: this.searchLabel,
                }, [h('i', { class: 'fas fa-search' })]),

                // ── Quick actions ──
                h('div', { ref: 'quickActions', class: 'ccsp-header-action' }, [
                    h('button', {
                        class: 'ccsp-header-action__btn',
                        onClick: this.toggleQuick,
                        'aria-label': t('header.quickActions', 'Quick actions'),
                        title: t('header.quickActions', 'Quick actions'),
                    }, [h('i', { class: 'fas fa-plus' })]),
                    this.quickOpen ? h('div', { class: 'ccsp-dropdown ccsp-quick-actions__panel', role: 'menu' },
                        quickActions.map(a => h('button', {
                            key: a.label,
                            class: 'ccsp-dropdown__item',
                            onClick: () => { this.quickOpen = false; this.router.push(a.to); },
                        }, [
                            h('i', { class: faIconClasses(a.icon, 'ccsp-dropdown__item-icon') }),
                            h('span', null, a.label),
                        ]))
                    ) : null,
                ]),

                // ── Search button (icon-only, beside quick actions) ──
                // NEW in v5: a small square icon button (no text label on
                // desktop) so the nav pills have room to breathe. The full
                // search bar is replaced by this icon — clicking it opens
                // the command palette (⌘K), same as before.
                h('button', {
                    class: 'ccsp-header-action__btn ccsp-header__search-btn',
                    onClick: this.openSearch,
                    'aria-label': this.searchLabel,
                    title: this.searchLabel + ' (⌘K)',
                }, [
                    h('i', { class: 'fas fa-search' }),
                ]),

                // ── Layout mode switcher (v9) ──
                // Mirror of the theme switcher: a square icon button whose
                // glyph reflects the current mode (expand = fullscreen,
                // compress = comfortable) + a dropdown with the two options.
                // Switching sets the ccsp_spa_layout cookie and reloads so
                // PHP re-renders the body class / admin-bar for the new mode.
                h('div', { ref: 'layoutSwitcher', class: 'ccsp-header-action ccsp-layout-switcher' }, [
                    h('button', {
                        class: 'ccsp-header-action__btn',
                        onClick: this.toggleLayout,
                        'aria-label': t('header.layoutMode', 'Layout mode'),
                        title: t('header.layoutMode', 'Layout mode'),
                        'aria-expanded': this.layoutOpen ? 'true' : 'false',
                    }, [h('i', { class: 'fas ' + (this.layoutMode.mode.value === 'comfortable' ? 'fa-compress-arrows-alt' : 'fa-expand-arrows-alt') })]),
                    this.layoutOpen ? h('div', { class: 'ccsp-dropdown ccsp-layout-switcher__panel', role: 'menu' }, [
                        h('button', {
                            class: ['ccsp-dropdown__item', { 'is-active': this.layoutMode.mode.value !== 'comfortable' }],
                            onClick: () => this.setLayout('fullscreen'),
                        }, [
                            h('i', { class: 'fas fa-expand-arrows-alt ccsp-dropdown__item-icon' }),
                            h('span', null, t('header.layoutFullscreen', 'Full screen')),
                            h('em', { class: 'ccsp-dropdown__item-hint' }, t('header.layoutFullscreenHint', 'App covers the whole screen')),
                        ]),
                        h('button', {
                            class: ['ccsp-dropdown__item', { 'is-active': this.layoutMode.mode.value === 'comfortable' }],
                            onClick: () => this.setLayout('comfortable'),
                        }, [
                            h('i', { class: 'fas fa-compress-arrows-alt ccsp-dropdown__item-icon' }),
                            h('span', null, t('header.layoutComfortable', 'Comfortable')),
                            h('em', { class: 'ccsp-dropdown__item-hint' }, t('header.layoutComfortableHint', 'Show WordPress admin bar & menu')),
                        ]),
                    ]) : null,
                ]),

                // ── Notifications ──
                // The bell ALWAYS shows when notifications are enabled;
                // the red count badge appears only when count > 0.
                // v9.1: the notification ALERTS (the bell's dropdown list) are a
                // PRO-ONLY feature. hasProAccess() = Pro build AND valid license.
                //   • Pro user → bell + count badge + the full list (now with
                //     type-colored icons: green check for "Campaign sent", blue
                //     info for "New subscribers", amber triangle for warnings,
                //     red x-circle for errors).
                //   • Free user → the bell still opens the dropdown, but instead
                //     of the list we render a compact "Upgrade to Pro to receive
                //     notification alerts" upsell card (icon + copy + CTA → the
                //     license/activate page). No count badge for Free (there's
                //     no inbox to count).
                (function () {
                    // Resolve once, outside the render tree, so the markup below
                    // stays readable. `proAccess` gates content; the bell button
                    // itself always renders.
                    const proAccess = hasProAccess();
                    return h('div', { ref: 'notifCenter', class: 'ccsp-header-action' }, [
                        h('button', {
                            class: 'ccsp-header-action__btn',
                            onClick: this.toggleNotif,
                            'aria-label': t('header.notifications', 'Notifications'),
                            title: t('header.notifications', 'Notifications'),
                        }, [
                            h('i', { class: 'fas fa-bell' }),
                            // Count badge is PRO-only: Free users have no inbox.
                            (proAccess && count > 0) ? h('span', { class: 'ccsp-header-action__badge' }, count > 9 ? '9+' : count) : null,
                        ]),
                        this.notifOpen ? h('div', { class: 'ccsp-dropdown ccsp-notifications__panel', role: 'menu' },
                            proAccess
                                ? [
                                    h('div', { class: 'ccsp-notifications__header' }, [
                                        h('span', { class: 'ccsp-notifications__title' }, t('header.notifications', 'Notifications')),
                                        count > 0 ? h('button', { class: 'ccsp-notifications__markall', onClick: this.markAllRead }, t('header.markAllRead', 'Mark all as read')) : null,
                                    ]),
                                    h('div', { class: 'ccsp-notifications__list' },
                                        items.length === 0
                                            ? [h('div', { class: 'ccsp-notifications__empty' }, [
                                                  h('i', { class: 'fas fa-check-circle' }),
                                                  h('span', null, t('header.allCaughtUp', "You're all caught up!")),
                                              ])]
                                            : items.slice(0, NOTIF_PANEL_CAP).map((n, idx) => {
                                                  // v9.2: ICON = activity_type (activityTypeIcon),
                                                  // COLOR = severity (notifTypeIcon → mod). This
                                                  // separates "what happened" (the glyph) from "how
                                                  // urgent" (the color) — a campaign_sent alert with
                                                  // severity=success shows a paper-plane in green, the
                                                  // same action with severity=error shows it in red.
                                                  const ti = notifTypeIcon(n.type);
                                                  const icon = activityTypeIcon(n);
                                                  return h('button', {
                                                      key: n.id,
                                                      // v9.2: is-new drives a subtle staggered entrance
                                                      // animation (see CSS @keyframes ccsp-notif-enter).
                                                      // is-unread keeps the soft primary tint + a gentle
                                                      // icon pulse so unread items catch the eye.
                                                      class: ['ccsp-notifications__item',
                                                              { 'is-unread': !n.read, 'is-new': true }],
                                                      style: { '--notif-enter-i': String(idx) },
                                                      onClick: () => this.onNotifClick(n),
                                                  }, [
                                                      h('div', { class: 'ccsp-notifications__item-body' }, [
                                                          h('i', { class: 'fas ' + icon + ' ccsp-notifications__item-icon ccsp-notifications__item-icon--' + ti.mod }),
                                                          h('div', { class: 'ccsp-notifications__item-text-wrap' }, [
                                                              h('div', { class: 'ccsp-notifications__item-title' }, n.title || n.type),
                                                              n.body ? h('div', { class: 'ccsp-notifications__item-text' }, n.body) : null,
                                                          ]),
                                                      ]),
                                                  ]);
                                              })
                                    ),
                                    // v9.2: footer — when the inbox has MORE items than the
                                    // panel shows, the count hint + a "Show all alerts" link to the
                                    // activity-log report (appConfig.notifications.viewAllUrl, set
                                    // by PHP; editable via the ccsp_spa_notif_view_all_url filter).
                                    // When the inbox fits in the panel, we still show the "Show all"
                                    // link alone so there's always a path to the full report.
                                    items.length > NOTIF_PANEL_CAP
                                        ? h('div', { class: 'ccsp-notifications__footer' }, [
                                              h('span', { class: 'ccsp-notifications__footer-count' },
                                                  t('notif.showingNofM', 'Showing {n} of {m}')
                                                      .replace('{n}', String(NOTIF_PANEL_CAP))
                                                      .replace('{m}', String(items.length))),
                                              h('a', {
                                                  class: 'ccsp-notifications__show-all',
                                                  href: (appConfig.notifications && appConfig.notifications.viewAllUrl) || '#/reports',
                                                  onClick: (e) => {
                                                      // Full admin-page navigation (the view-all URL is
                                                      // an admin.php URL, not a router route), so let the
                                                      // browser handle it. Just close the bell first so
                                                      // it isn't left open behind the new page.
                                                      this.notifOpen = false;
                                                      // Don't preventDefault — we WANT the navigation.
                                                      e.stopPropagation();
                                                  },
                                              }, [
                                                  t('notif.showAll', 'Show all alerts'),
                                                  h('i', { class: 'fas fa-arrow-right ccsp-notifications__show-all-icon' }),
                                              ]),
                                          ])
                                        : (appConfig.notifications && appConfig.notifications.viewAllUrl)
                                            ? h('div', { class: 'ccsp-notifications__footer' }, [
                                                  h('a', {
                                                      class: 'ccsp-notifications__show-all',
                                                      href: appConfig.notifications.viewAllUrl,
                                                      onClick: (e) => { this.notifOpen = false; e.stopPropagation(); },
                                                  }, [
                                                      t('notif.showAll', 'Show all alerts'),
                                                      h('i', { class: 'fas fa-arrow-right ccsp-notifications__show-all-icon' }),
                                                  ]),
                                              ])
                                            : null,
                                ]
                                : [
                                    // v9.1: FREE / non-Pro fallback. A compact
                                    // upsell card (NOT the big page-level
                                    // FreeProFallback — this is a small header
                                    // dropdown, so we render a tailored mini-card
                                    // with the bell's icon + copy + a CTA to the
                                    // license/activate page). Title is kept so the
                                    // panel still has a header row.
                                    h('div', { class: 'ccsp-notifications__header' }, [
                                        h('span', { class: 'ccsp-notifications__title' }, t('header.notifications', 'Notifications')),
                                    ]),
                                    h('div', { class: 'ccsp-notifications__upsell' }, [
                                        h('div', { class: 'ccsp-notifications__upsell-icon' }, [
                                            h('i', { class: 'fas fa-bell-slash' }),
                                        ]),
                                        h('div', { class: 'ccsp-notifications__upsell-body' }, [
                                            h('div', { class: 'ccsp-notifications__upsell-title' },
                                                t('notif.upsellTitle', 'Notification alerts are a Pro feature')),
                                            h('p', { class: 'ccsp-notifications__upsell-desc' },
                                                t('notif.upsellDesc', 'Upgrade to Pro to receive real-time alerts for campaign sends, new subscribers, delivery warnings, and more — right here in the bell.')),
                                        ]),
                                        h('a', {
                                            class: 'ccsp-btn ccsp-btn--primary ccsp-notifications__upsell-cta',
                                            href: (appConfig.freePro && appConfig.freePro.licensePageUrl)
                                                || (appConfig.license && appConfig.license.pageUrl)
                                                || '#/license',
                                        }, [
                                            // Pro build + invalid license → "Activate";
                                            // Free build → "Upgrade to Pro". Mirrors the
                                            // page-level FreeProFallback's upgradeLabel().
                                            h('i', { class: 'fas ' + (isProBuild() && !hasProAccess() ? 'fa-key' : 'fa-crown') }),
                                            h('span', null,
                                                (isProBuild() && !hasProAccess())
                                                    ? t('freepro.activate', 'Activate License')
                                                    : t('freepro.upgrade', 'Upgrade to Pro')),
                                        ]),
                                    ]),
                                ]
                        ) : null,
                    ]);
                }).call(this),

                // ── Theme switcher ──
                h('div', { ref: 'themeSwitcher', class: 'ccsp-header-action' }, [
                    h('button', {
                        class: 'ccsp-header-action__btn',
                        onClick: this.toggleTheme,
                        'aria-label': t('header.themeMode', 'Theme mode'),
                        title: t('header.themeMode', 'Theme mode'),
                    }, [h('i', { class: 'fas ' + (t_.resolved.value === 'dark' ? 'fa-moon' : 'fa-sun') })]),
                    this.themeOpen ? h('div', { class: 'ccsp-dropdown ccsp-theme-switcher__panel', role: 'menu' }, [
                        h('button', { class: ['ccsp-dropdown__item', { 'is-active': t_.mode.value === 'light' }], onClick: () => this.setTheme('light', event) }, [
                            h('i', { class: 'fas fa-sun ccsp-dropdown__item-icon' }), h('span', null, t('header.light', 'Light')),
                        ]),
                        h('button', { class: ['ccsp-dropdown__item', { 'is-active': t_.mode.value === 'dark' }], onClick: () => this.setTheme('dark', event) }, [
                            h('i', { class: 'fas fa-moon ccsp-dropdown__item-icon' }), h('span', null, t('header.dark', 'Dark')),
                        ]),
                        h('button', { class: ['ccsp-dropdown__item', { 'is-active': t_.mode.value === 'system' }], onClick: () => this.setTheme('system', event) }, [
                            h('i', { class: 'fas fa-desktop ccsp-dropdown__item-icon' }),
                            h('span', null, t('header.system', 'System')),
                            h('em', { class: 'ccsp-dropdown__item-hint' }, t('header.recommended', 'Recommended')),
                        ]),
                    ]) : null,
                ]),

                // ── Settings shortcut ──
                h('button', {
                    class: 'ccsp-header-action__btn ccsp-header-action__btn--desktop',
                    onClick: this.goSettings,
                    'aria-label': t('header.settings', 'Settings'),
                    title: t('header.settings', 'Settings'),
                }, [h('i', { class: 'fas fa-cog' })]),

                // ── User menu ──
                h('div', { ref: 'userMenu', class: 'ccsp-header-action' }, [
                    h('button', {
                        class: 'ccsp-user-menu__btn',
                        onClick: this.toggleProfile,
                        'aria-label': t('header.profile', 'User menu'),
                    }, u.avatar.value
                        ? h('img', { src: u.avatar.value, alt: u.displayName.value, class: 'ccsp-user-menu__avatar' })
                        : h('span', { class: 'ccsp-user-menu__initials' }, u.initials.value)
                    ),
                    this.profileOpen ? h('div', { class: 'ccsp-dropdown ccsp-user-menu__panel', role: 'menu' }, [
                        // v8.2: avatar editor header. Shows a LARGER preview of
                        // the current avatar (uploaded or Gravatar), an upload
                        // button (replaces the avatar) and — only when a custom
                        // avatar exists — a small delete icon button. The name
                        // and email sit beside the avatar so the user can
                        // change their picture without leaving the dropdown.
                        h('div', { class: 'ccsp-user-menu__header ccsp-user-menu__header--avatar' }, [
                            h('div', { class: 'ccsp-user-menu__avatar-wrap' }, [
                                u.avatar.value
                                    ? h('img', { src: u.avatar.value, alt: u.displayName.value, class: 'ccsp-user-menu__avatar-lg' })
                                    : h('span', { class: 'ccsp-user-menu__initials ccsp-user-menu__initials--lg' }, u.initials.value),
                                this.avatarUploading
                                    ? h('div', { class: 'ccsp-user-menu__avatar-overlay' }, [
                                          h('i', { class: 'fas fa-circle-notch fa-spin' }),
                                      ])
                                    : null,
                            ]),
                            h('div', { class: 'ccsp-user-menu__id' }, [
                                h('div', { class: 'ccsp-user-menu__name' }, u.displayName.value),
                                h('div', { class: 'ccsp-user-menu__email' }, u.email.value),
                                h('div', { class: 'ccsp-user-menu__avatar-actions' }, [
                                    h('button', {
                                        class: 'ccsp-btn ccsp-btn--primary ccsp-user-menu__avatar-upload',
                                        type: 'button',
                                        disabled: this.avatarUploading || this.avatarDeleting,
                                        onClick: this.onUploadAvatarClick,
                                    }, [
                                        h('i', { class: ['fas', this.avatarUploading ? 'fa-circle-notch fa-spin' : 'fa-upload', 'ccsp-user-menu__avatar-action-icon'] }),
                                        h('span', null, this.avatarUploading
                                            ? t('avatar.uploading', 'Uploading…')
                                            : (u.hasCustomAvatar.value
                                                ? t('avatar.change', 'Change photo')
                                                : t('avatar.upload', 'Upload photo'))),
                                    ]),
                                    // Delete button — only shown when a custom
                                    // avatar exists. Minimal icon button.
                                    u.hasCustomAvatar.value
                                        ? h('button', {
                                              class: 'ccsp-user-menu__avatar-delete',
                                              type: 'button',
                                              disabled: this.avatarUploading || this.avatarDeleting,
                                              onClick: this.onDeleteAvatarClick,
                                              'aria-label': t('avatar.delete', 'Remove avatar'),
                                              title: t('avatar.delete', 'Remove avatar'),
                                          }, [
                                              h('i', { class: ['fas', this.avatarDeleting ? 'fa-circle-notch fa-spin' : 'fa-trash-alt'] }),
                                          ])
                                        : null,
                                ]),
                            ]),
                        ]),
                        // Hidden file input — opened by onUploadAvatarClick.
                        // accept restricts the picker; the server re-validates.
                        h('input', {
                            ref: 'avatarFileInput',
                            type: 'file',
                            accept: 'image/png,image/jpeg,image/webp',
                            class: 'ccsp-user-menu__file-input',
                            onChange: this.onAvatarFileChange,
                            'aria-hidden': 'true',
                            tabindex: '-1',
                        }),
                        h('div', { class: 'ccsp-dropdown__divider' }),
                        h('button', { class: 'ccsp-dropdown__item', onClick: this.goProfile }, [
                            h('i', { class: 'fas fa-user ccsp-dropdown__item-icon' }), h('span', null, t('header.profile', 'Profile')),
                        ]),
                        h('button', { class: 'ccsp-dropdown__item', onClick: this.goSettings }, [
                            h('i', { class: 'fas fa-cog ccsp-dropdown__item-icon' }), h('span', null, t('header.settings', 'Settings')),
                        ]),
                        h('button', { class: 'ccsp-dropdown__item', onClick: this.goWpDashboard }, [
                            h('i', { class: 'fas fa-th-large ccsp-dropdown__item-icon' }), h('span', null, t('header.wordpressDashboard', 'WordPress Dashboard')),
                        ]),
                        h('div', { class: 'ccsp-dropdown__divider' }),
                        h('button', { class: 'ccsp-dropdown__item ccsp-dropdown__item--danger', onClick: this.logout }, [
                            h('i', { class: 'fas fa-sign-out-alt ccsp-dropdown__item-icon' }), h('span', null, t('header.logout', 'Logout')),
                        ]),
                    ]) : null,
                ]),
            ]),
        ]);
    },
};

// --- AppSidebar ---
// NEW in v5: the sidebar is only rendered when appConfig.layout.use_leftside_nav
// is true. The decision happens in AppLayout (it conditionally includes
// AppSidebar in its render tree), so this component itself doesn't need to
// know about the flag.
//
// When the sidebar is in COLLAPSED mode, every nav item receives a `title`
// attribute so the browser shows a tooltip on hover. This is the simplest
// cross-browser way to provide hover tooltips without an extra dependency.
const AppSidebar = {
    name: 'AppSidebar',
    setup() {
        const nav = useNavigation();
        const router = useRouter();
        const perms = usePermissions();
        return { nav, router, perms };
    },
    data() {
        return {
            expandedGroups: {},
            // Tooltip state for collapsed-sidebar hover labels (v6).
            // tooltip.visible toggles a Vue-rendered pill that appears to the
            // right of the sidebar — faster + prettier than the native title.
            tooltip: { visible: false, text: '', icon: '', x: 0, y: 0 },
            // v8: collapsed-sidebar hover FLYOUT state. When the user hovers
            // a parent item in collapsed mode, we show a flyout panel to the
            // RIGHT of the sidebar with the parent's children — so submenus
            // are reachable without expanding the sidebar. Clicking a child
            // navigates; clicking the parent header inside the flyout also
            // navigates to the parent's own `to` (when set) — same model as
            // the header nav. hoveredParent holds the parent's label so only
            // one flyout is open at a time.
            hoveredParent: null,
            // v8: position+dimensions for the collapsed flyout (matches the
            // tooltip so the two never overlap).
            flyout: { visible: false, x: 0, y: 0 },
        };
    },
    // v8: a small hide-timer so moving the pointer from the sidebar item
    // INTO the flyout (a ~6px gap) doesn't snap the flyout closed. The
    // timer is cancelled by onCollapsedHover / by the flyout's own
    // onMouseenter. Kept OFF `data()` so Vue doesn't try to make a timer
    // ID reactive.
    created() { this._flyoutHideTimer = null; },
    computed: {
        sidebarClass() {
            return {
                'ccsp-sidebar': true,
                'is-collapsed': this.nav.collapsed.value && this.nav.isDesktop.value,
                'is-mobile-drawer': !this.nav.isDesktop.value,
                'is-mobile-open': this.nav.mobileOpen.value,
            };
        },
        logoSrc() {
            const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
            const light = appConfig.branding.lightLogo;
            const dark = appConfig.branding.darkLogo;
            return isDark && dark ? dark : light;
        },
    },
    methods: {
        isActive(item) {
            const current = this.router.currentRoute.value.name;
            if (item.name === current) return true;
            if (Array.isArray(item.children)) {
                return item.children.some(c => c.name === current);
            }
            return false;
        },
        toggleGroup(label) { this.expandedGroups[label] = !this.expandedGroups[label]; },
        canSee(item) {
            if (!item.capability) return true;
            const req = item.capability;
            return Array.isArray(req) ? req.some(c => this.perms.can(c)) : this.perms.can(req);
        },
        onNavigate(item) {
            // v6: robust mobile navigation.
            //   • router.push() returns a Promise that REJECTS for duplicate
            //     navigations (same route) — we swallow that so it never
            //     surfaces as an unhandled error.
            //   • We ALWAYS close the mobile drawer afterwards (even when the
            //     target === current route) so a re-tap on the active item
            //     still dismisses the drawer — the most intuitive behavior.
            if (item && item.to) {
                try {
                    const r = this.router.push(item.to);
                    if (r && typeof r.catch === 'function') {
                        r.catch(function () { /* ignore duplicate-nav / aborted */ });
                    }
                } catch (e) { /* ignore duplicate-nav errors */ }
            }
            if (!this.nav.isDesktop.value) this.nav.closeMobile();
        },
        onBackdropClick() { this.nav.closeMobile(); },
        onEscape(e) { if (e.key === 'Escape' && this.nav.mobileOpen.value) this.nav.closeMobile(); },
        goWordPress() { window.location.href = appConfig.wpAdminUrl; },
        // Resolve a sidebar item's badge. Priority:
        //   1. v8.1: numeric count from the menu-counts engine (the SINGLE
        //      source of truth for count pills). This OVERRIDES any static
        //      badge so a single item never shows two pills. Most items have
        //      no count configured (PHP opts in per menu).
        //   2. explicit item.badge — but ONLY if it's a non-count badge
        //      (hot/new/beta/info). A static `count`-type badge is a legacy
        //      placeholder (e.g. the old hardcoded Contacts '12') and is
        //      IGNORED so it can't pollute every child with the same number.
        //   3. mirrored from the module registry (badgeForModule) — same
        //      exclusion: a registry `count`-type badge is legacy and is
        //      NOT shown. Only the live engine produces count pills.
        badgeFor(item) {
            const c = countForItem(item);
            if (c != null) return { text: String(c), type: 'count' };
            const own = normalizeBadge(item.badge);
            if (own && own.type !== 'count') return own;
            const reg = badgeForModule(item.name);
            if (reg && reg.type !== 'count') return reg;
            return null;
        },
        // v8.1: badge for a child row inside an expanded sidebar group /
        // collapsed flyout. Same precedence as badgeFor but for children
        // (children's counts live in menuCounts keyed by child.to.name or
        // child.name). A static `count`-type badge is ignored so a parent's
        // legacy hardcoded number never leaks onto every child.
        childBadgeFor(child) {
            const c = countForItem(child);
            if (c != null) return { text: String(c), type: 'count' };
            const own = normalizeBadge(child.badge);
            if (own && own.type !== 'count') return own;
            const reg = badgeForModule(child.name || (child.to && child.to.name));
            if (reg && reg.type !== 'count') return reg;
            return null;
        },
        // ── Collapsed-sidebar tooltip (v6) ────────────────────────────
        // When the sidebar is collapsed and the user hovers/focuses a LEAF
        // item (no children), we show a Vue-rendered pill to the RIGHT of
        // the sidebar with the item's label + icon. This is faster than the
        // native `title` tooltip and visually consistent with the rest of
        // the UI.
        // v8: for items WITH children, we show a flyout panel instead (see
        // showCollapsedFlyout / hideCollapsedFlyout).
        showTooltip(el, label, icon) {
            if (!el) return;
            // v8: cancel any pending flyout hide so the leaf tooltip shows
            // immediately (the user moved from a parent's flyout to a leaf).
            if (this._flyoutHideTimer) { clearTimeout(this._flyoutHideTimer); this._flyoutHideTimer = null; }
            this.flyout.visible = false;
            this.hoveredParent = null;
            const r = el.getBoundingClientRect();
            // Position the tooltip just to the right of the collapsed
            // sidebar, vertically centered on the hovered item.
            // The tooltip is position:fixed + left:0, so its `x` must be the
            // sidebar's right edge MEASURED FROM THE VIEWPORT LEFT EDGE — i.e.
            // getBoundingClientRect().right, NOT .width.
            //   • Fullscreen mode: SPA root sits at viewport left:0, so
            //     .right === .width and both work.
            //   • Comfortable mode: the SPA root is offset by the WP admin
            //     menu (160px expanded / 36px folded). The sidebar's right
            //     edge is now (menuOffset + width), but .width is still just
            //     width — using it placed the tooltip ~160px too far left,
            //     on top of the SPA sidebar / into the WP admin menu.
            //   .right resolves correctly in EVERY mode (fullscreen,
            //   comfortable-expanded, comfortable-folded) and auto-adapts as
            //   the user folds/unfolds the WP menu, since it's read fresh on
            //   each hover. The `+8` is the gap between sidebar and tooltip.
            const sidebarEl = document.querySelector('.ccsp-sidebar');
            const sidebarRight = sidebarEl ? sidebarEl.getBoundingClientRect().right : 56;
            this.tooltip = {
                visible: true,
                text: label,
                icon: icon,
                x: sidebarRight + 8,
                y: r.top + r.height / 2,
            };
        },
        hideTooltip() {
            // Keep it simple — flipping visible=false triggers the CSS
            // fade-out transition.
            this.tooltip.visible = false;
        },
        // v8: collapsed-sidebar hover FLYOUT for parent items.
        // When the user hovers a parent (has children) in collapsed mode,
        // we open a flyout panel to the RIGHT of the sidebar containing
        // the parent's children. Clicking a child navigates. This is the
        // requested "collapsed mode shows submenus on hover" behavior.
        showCollapsedFlyout(el, item) {
            if (!el || !item) return;
            // Cancel any pending hide so re-hovering the SAME parent keeps
            // the flyout open (the timer from a sibling hover is cleared).
            if (this._flyoutHideTimer) { clearTimeout(this._flyoutHideTimer); this._flyoutHideTimer = null; }
            const r = el.getBoundingClientRect();
            // Same viewport-relative fix as showTooltip() above: the flyout
            // is position:fixed + left:0, so x must be the sidebar's right
            // edge from the VIEWPORT, not its width. In comfortable mode the
            // SPA root is offset by the WP admin menu (160px / 36px folded),
            // so .width placed the flyout on top of the sidebar / WP menu.
            // .right is correct in all modes; the `+6` is the gap.
            const sidebarEl = document.querySelector('.ccsp-sidebar');
            const sidebarRight = sidebarEl ? sidebarEl.getBoundingClientRect().right : 56;
            this.hoveredParent = item.label;
            // v8.2: remember the opener element so clampFlyoutTop() can re-read
            // its top on re-clamp (mouseenter / viewport resize) without a
            // stale value.
            this._flyoutOpenerEl = el;
            this.flyout = { visible: true, x: sidebarRight + 6, y: r.top };
            // Hide the simple tooltip so only one overlay shows at a time.
            this.tooltip.visible = false;
        },
        hideCollapsedFlyout() {
            // Delay the hide so the pointer can travel from the sidebar item
            // into the flyout (across the ~6px gap) without the flyout
            // snapping closed. The timer is cancelled by showCollapsedFlyout
            // or by the flyout's own onMouseenter.
            if (this._flyoutHideTimer) clearTimeout(this._flyoutHideTimer);
            this._flyoutHideTimer = setTimeout(() => {
                this.flyout.visible = false;
                this.hoveredParent = null;
                this._flyoutHideTimer = null;
            }, 180);
        },
        // v8.2: CLAMP THE FLYOUT INSIDE THE VIEWPORT.
        // The flyout's top is set to the hovered item's top (r.top) so the
        // arrow points at that item. For the BOTTOM nav items that top is
        // near the viewport bottom, so the flyout extends past the viewport
        // and its lower portion gets clipped ("cut from the bottom").
        //
        // After the flyout mounts, we measure its real height and clamp `top`
        // so its bottom edge stays 8px inside the viewport:
        //   maxTop = viewportHeight - flyoutHeight - 8
        //   clampedTop = min(preferredTop, maxTop)   (and never below 8px)
        // `preferredTop` is the hovered item's top — re-read from the ref'd
        // element so a re-clamp (on mouseenter / viewport resize) recomputes
        // from the current item, not a stale value.
        //
        // Because we clamp by the MINIMAL amount, the arrow (anchored at
        // top:14px within the panel) stays right next to the hovered item for
        // everything but the very bottom items, and even then the panel just
        // shifts up enough to stay on screen — the arrow still points at the
        // sidebar, just a few px above the item. This keeps the enter/leave
        // transition intact (we only touch `top`, which the transition does
        // NOT animate — it animates opacity + margin-left only).
        clampFlyoutTop() {
            const el = this.$refs && this.$refs.flyoutEl;
            if (!el) return;
            // Re-read the hovered item's current top. We stored the opener
            // element as the `_flyoutOpenerEl` in showCollapsedFlyout().
            const openerEl = this._flyoutOpenerEl;
            const preferredTop = (openerEl && openerEl.getBoundingClientRect)
                ? openerEl.getBoundingClientRect().top
                : this.flyout.y;
            const margin = 8;
            const vh = window.innerHeight;
            const fh = el.offsetHeight;
            const maxTop = vh - fh - margin;
            let top = preferredTop;
            if (top > maxTop) top = maxTop;
            if (top < margin) top = margin;
            // Only write if it actually changed, to avoid needless reactivity.
            if (Math.round(top) !== Math.round(this.flyout.y)) {
                this.flyout.y = top;
            }
        },
        // v8: hover handler for a sidebar item in collapsed mode. Routes
        // to the flyout for parents, the tooltip for leaves.
        onCollapsedHover(el, item) {
            if (item && Array.isArray(item.children) && item.children.length) {
                this.showCollapsedFlyout(el, item);
            } else {
                this.showTooltip(el, item.label, item.icon);
            }
        },
        onCollapsedLeave(item) {
            if (item && Array.isArray(item.children) && item.children.length) {
                this.hideCollapsedFlyout();
            } else {
                this.hideTooltip();
            }
        },
        // v8: render the BODY of the collapsed-sidebar hover flyout for a
        // given parent label. Looks the parent up in the navigation array,
        // renders a header (parent label, clickable when it has its own
        // `to`) + the children list (each clickable, navigates on click).
        // Used by the Teleport'd flyout in render().
        renderCollapsedFlyoutBody(label) {
            const parent = navigation.find(function (n) {
                return n && !n.group && n.label === label;
            });
            if (!parent || !Array.isArray(parent.children) || !parent.children.length) return null;

            const cur = this.router.currentRoute.value.name;
            const self = this;
            const headerChildren = [];
            if (parent.icon) {
                headerChildren.push(h('i', { class: faIconClasses(parent.icon, 'ccsp-sidebar-flyout__header-icon') }));
            }
            headerChildren.push(h('span', { class: 'ccsp-sidebar-flyout__header-text' }, parent.label));
            // v8: count pill on the header when the parent has one
            // configured (e.g. Contacts → 42). Uses the same precedence as
            // the in-flow badge so it stays in sync.
            const parentBadge = this.badgeFor(parent);
            if (parentBadge) {
                headerChildren.push(h('span', {
                    class: ['ccsp-sidebar-flyout__header-badge', 'ccsp-badge', 'ccsp-badge--' + parentBadge.type],
                    title: parentBadge.text,
                }, parentBadge.text));
            }

            const headerTag = parent.to ? 'a' : 'div';
            const headerProps = {};
            if (parent.to) {
                headerProps.href = navHref(parent.to);
                headerProps.onClick = (e) => {
                    if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
                    e.preventDefault();
                    self.onNavigate(parent);
                };
            }

            return [
                h(headerTag, Object.assign({
                    class: ['ccsp-sidebar-flyout__header', { 'is-link': !!parent.to }],
                }, headerProps), headerChildren),
                h('ul', { class: 'ccsp-sidebar-flyout__list' },
                    parent.children.map(function (child) {
                        if (!self.canSee(child)) return null;
                        const cActive = child.name === cur;
                        const cBadge = self.childBadgeFor(child);
                        return h('li', { key: child.label }, [
                            h(!!child.to ? 'a' : 'button', {
                                class: ['ccsp-sidebar-flyout__item', { 'is-active': cActive }],
                                href: child.to ? navHref(child.to) : undefined,
                                onClick: (e) => {
                                    if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
                                    e.preventDefault();
                                    self.onNavigate(child);
                                },
                            }, [
                                h('i', { class: faIconClasses(child.icon, 'ccsp-sidebar-flyout__item-icon') }),
                                h('span', { class: 'ccsp-sidebar-flyout__item-label' }, child.label),
                                cBadge
                                    ? h('span', {
                                        class: ['ccsp-sidebar-flyout__item-badge', 'ccsp-badge', 'ccsp-badge--' + cBadge.type],
                                        title: cBadge.text,
                                      }, cBadge.text)
                                    : null,
                            ]),
                        ]);
                    })
                ),
            ];
        },
    },
    mounted() { document.addEventListener('keydown', this.onEscape); },
    unmounted() {
        document.removeEventListener('keydown', this.onEscape);
        // v8: clear any pending flyout-hide timer so it doesn't fire after
        // the component is gone.
        if (this._flyoutHideTimer) { clearTimeout(this._flyoutHideTimer); this._flyoutHideTimer = null; }
    },
    watch: {
        '$route.fullPath'() {
            if (this.nav.mobileOpen.value) this.nav.closeMobile();
            this.hideTooltip();
            this.hideCollapsedFlyout();
        },
        // Auto-hide the tooltip + flyout if the user expands the sidebar mid-hover.
        'nav.collapsed.value'(nowCollapsed) {
            if (!nowCollapsed) { this.hideTooltip(); this.hideCollapsedFlyout(); }
        },
    },
    render() {
        const isDesktop = this.nav.isDesktop.value;
        const collapsed = this.nav.collapsed.value && isDesktop;
        return h('aside', { class: this.sidebarClass, 'aria-label': 'Main navigation' }, [
            // Header — three states:
            //   Mobile (off-canvas): brand-mark + brand-name + CLOSE (X) button
            //   Desktop expanded:    brand-mark + brand-name + "Collapse" button
            //   Desktop collapsed:   just the expand icon button
            //
            // v6: the mobile drawer now gets an explicit X button so users can
            // dismiss it without tapping the backdrop. The backdrop itself
            // moved OUT of this <aside> (into AppLayout) so it no longer
            // covers the sidebar's own nav buttons — that was the v5 bug
            // that made every menu tap silently close the drawer.
            h('div', { class: 'ccsp-sidebar__header' }, (!isDesktop || !collapsed) ? [
                // Mobile OR desktop-expanded: show brand-mark + brand-name
                h('span', { class: 'ccsp-sidebar__brand-mark' }, appConfig.branding.shortName),
                (!collapsed) && h('span', { class: 'ccsp-sidebar__brand-name' }, appConfig.branding.name),
                // Mobile close (X) button — only in the off-canvas drawer.
                // CSS hides it on desktop (display:none at ≥1024px).
                !isDesktop && h('button', {
                    class: 'ccsp-sidebar__close',
                    onClick: () => this.nav.closeMobile(),
                    'aria-label': t('common.close', 'Close'),
                    title: t('common.close', 'Close'),
                }, [h('i', { class: 'fas fa-times' })]),
                // Collapse toggle — only on desktop (hidden on mobile via CSS)
                isDesktop && h('button', {
                    class: 'ccsp-sidebar__collapse-toggle',
                    onClick: () => this.nav.toggleCollapsed(),
                    title: t('sidebar.collapse', 'Collapse sidebar'),
                    'aria-label': t('sidebar.collapse', 'Collapse sidebar'),
                }, [
                    h('span', { class: 'ccsp-sidebar__collapse-text' }, t('sidebar.collapse', 'Collapse')),
                    h('i', { class: 'fas fa-chevron-left' }),
                ]),
            ] : [
                // Desktop collapsed: just the expand icon button
                h('button', {
                    class: 'ccsp-sidebar__collapse-toggle',
                    onClick: () => this.nav.toggleCollapsed(),
                    title: t('sidebar.expand', 'Expand sidebar'),
                    'aria-label': t('sidebar.expand', 'Expand sidebar'),
                }, [h('i', { class: 'fas fa-chevron-right' })]),
            ]),

            // Nav
            h('nav', { class: 'ccsp-sidebar__nav' }, [
                h('ul', { class: 'ccsp-sidebar__list' }, navigation.map(item => {
                    if (item.group) {
                        // When collapsed, group labels disappear (CSS hides them)
                        // but we keep the node in the DOM for spacing consistency.
                        return h('li', { class: 'ccsp-sidebar__group-label', key: 'group-' + item.label },
                            !collapsed ? item.label : null
                        );
                    }
                    if (!this.canSee(item)) return null;
                    const active = this.isActive(item);
                    const hasChildren = Array.isArray(item.children) && item.children.length > 0;
                    const expanded = hasChildren && (this.expandedGroups[item.label] || this.isActive(item));
                    const badge = this.badgeFor(item);
                    // v8.3: free/pro gate — is this nav item's target route a
                    // gated (Pro-only) module? Used to (a) stamp a CSS class
                    // for the subtle lock affordance and (b) keep the row
                    // clickable (it navigates to the fallback page on click,
                    // same as any other route — we don't hide gated items).
                    const itemRouteName = (item.to && item.to.name) || item.name;
                    const itemGated = itemRouteName ? isRouteGated(itemRouteName) : false;
                    const hasTo   = !!item.to;
                    const itemTag = hasTo ? 'a' : 'button';
                    return h('li', { class: 'ccsp-sidebar__item-wrap', key: item.label }, [
                        h(itemTag, {
                            class: ['ccsp-sidebar__item', {
                                'is-active': active,
                                'has-children': hasChildren,
                                'is-gated': itemGated, // v8.3: lock affordance
                            }],
                            // v7: real <a href> (when hasTo) so the browser's
                            // native right-click "Open in new tab" + middle /
                            // ctrl-click work. Plain left-click is intercepted
                            // for client-side nav / group toggle; every other
                            // click falls through to the browser (new tab).
                            href: hasTo ? navHref(item.to) : undefined,
                            onClick: (e) => {
                                if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
                                e.preventDefault();
                                // v8: in collapsed mode, a parent's left-click
                                // expands the sidebar (so the user can interact
                                // with the in-flow children); a leaf navigates
                                // directly. In expanded mode the parent toggles
                                // its group; a leaf navigates.
                                if (collapsed) {
                                    if (hasChildren) {
                                        // Expand the sidebar so the children are
                                        // tappable in-flow. The user can collapse
                                        // again from the toggle.
                                        this.nav.setCollapsed(false);
                                    } else {
                                        this.onNavigate(item);
                                    }
                                    return;
                                }
                                if (hasChildren) this.toggleGroup(item.label);
                                else this.onNavigate(item);
                            },
                            // Native title tooltip (used as a baseline + accessible
                            // fallback). The custom Vue tooltip below is shown
                            // on top when the sidebar is collapsed (faster +
                            // prettier than the native one).
                            title: collapsed ? item.label : null,
                            // v8: hover handler. In collapsed mode this routes
                            // to the flyout for parents (shows the children to
                            // the right) or the tooltip for leaves.
                            onMouseenter: (e) => { if (collapsed) this.onCollapsedHover(e.currentTarget, item); },
                            onMouseleave: () => { if (collapsed) this.onCollapsedLeave(item); },
                            onFocus:      (e) => { if (collapsed) this.onCollapsedHover(e.currentTarget, item); },
                            onBlur:       () => { if (collapsed) this.onCollapsedLeave(item); },
                        }, [
                            h('i', { class: faIconClasses(item.icon, 'ccsp-sidebar__item-icon') }),
                            !collapsed && h('span', { class: 'ccsp-sidebar__item-label' }, item.label),
                            // v8.2: count badge now renders in BOTH modes.
                            // Expanded → inline badge at the end of the row
                            // (unchanged). Collapsed → a small dot-style pill
                            // absolutely positioned on the icon's corner so
                            // it stays in sync with the count badge engine
                            // (badgeFor → countForItem → menuCountsState).
                            // When the value has 2+ digits the collapsed dot
                            // grows into a tiny pill so the number stays
                            // legible (driven by the data-counted attribute).
                            badge
                                ? (function () {
                                    const isMultiDigit = String(badge.text).length > 1;
                                    const spanProps = {
                                        class: [
                                            'ccsp-sidebar__item-badge',
                                            'ccsp-badge',
                                            'ccsp-badge--' + badge.type,
                                            { 'ccsp-sidebar__item-badge--collapsed': collapsed },
                                        ],
                                        title: badge.text,
                                    };
                                    if (collapsed && isMultiDigit) {
                                        spanProps['data-counted'] = '1';
                                    }
                                    const text = collapsed
                                        ? (isMultiDigit ? badge.text : '')
                                        : badge.text;
                                    return h('span', spanProps, text);
                                })()
                                : null,
                            !collapsed && hasChildren
                                ? h('i', { class: ['fas', expanded ? 'fa-chevron-down' : 'fa-chevron-right', 'ccsp-sidebar__chevron'] })
                                : null,
                            // v8.3: subtle lock indicator for gated (Pro-only)
                            // nav items. Shown only in EXPANDED mode (in collapsed
                            // mode the is-gated class tints the icon + adds a tiny
                            // corner dot via CSS, so the lock doesn't crowd the
                            // 50px rail). Tooltip explains why it's locked.
                            !collapsed && itemGated
                                ? h('i', {
                                    class: 'fas fa-lock ccsp-sidebar__item-lock',
                                    title: t('freepro.lockedItem', 'Pro feature — click to see upgrade options'),
                                    'aria-label': t('freepro.lockedItem', 'Pro feature — click to see upgrade options'),
                                })
                                : null,
                        ]),
                        hasChildren && expanded && !collapsed
                            ? h('ul', { class: 'ccsp-sidebar__sublist' }, item.children.map(child => {
                                if (!this.canSee(child)) return null;
                                const cActive = child.name === this.router.currentRoute.value.name;
                                const cBadge = this.childBadgeFor(child);
                                // v8.3: free/pro gate for child items.
                                const cRouteName = (child.to && child.to.name) || child.name;
                                const cGated = cRouteName ? isRouteGated(cRouteName) : false;
                                return h('li', { key: child.label }, [
                                    h(!!child.to ? 'a' : 'button', {
                                        class: ['ccsp-sidebar__subitem', {
                                            'is-active': cActive,
                                            'is-gated': cGated,
                                        }],
                                        // v7: real <a href> → native "Open in new tab".
                                        href: child.to ? navHref(child.to) : undefined,
                                        onClick: (e) => {
                                            // Let middle/ctrl/cmd/shift/alt + right-click
                                            // fall through to the browser (new tab).
                                            if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
                                            e.preventDefault();
                                            this.onNavigate(child);
                                        },
                                    }, [
                                        h('i', { class: faIconClasses(child.icon, 'ccsp-sidebar__subitem-icon') }),
                                        h('span', null, child.label),
                                        cBadge
                                            ? h('span', {
                                                class: ['ccsp-sidebar__item-badge', 'ccsp-badge', 'ccsp-badge--' + cBadge.type],
                                                title: cBadge.text,
                                              }, cBadge.text)
                                            : null,
                                        // v8.3: lock indicator for gated children.
                                        cGated
                                            ? h('i', {
                                                class: 'fas fa-lock ccsp-sidebar__item-lock',
                                                title: t('freepro.lockedItem', 'Pro feature — click to see upgrade options'),
                                                'aria-label': t('freepro.lockedItem', 'Pro feature — click to see upgrade options'),
                                              })
                                            : null,
                                    ]),
                                ]);
                            }))
                            : null,
                    ]);
                })),
            ]),

            // Footer
            h('div', { class: 'ccsp-sidebar__footer' }, [
                h('button', {
                    class: 'ccsp-sidebar__wp-back',
                    onClick: this.goWordPress,
                    title: collapsed ? t('sidebar.backToWordPress', 'Back to WordPress Dashboard') : null,
                }, [
                    h('i', { class: 'fas fa-arrow-left ccsp-sidebar__wp-back-icon' }),
                    !collapsed && h('span', null, t('sidebar.backToWordPress', 'Back to WordPress')),
                ]),
                !collapsed && h('div', {
                    class: 'ccsp-sidebar__version',
                    title: 'WordPress v' + appConfig.wpVersion,
                }, [
                    h('i', {
                        class: 'fab fa-wordpress',
                        'aria-hidden': 'true',
                    }),
                    h('span', {
                        style: { marginLeft: '6px' }
                    }, 'v' + appConfig.wpVersion),
                ]),         
            ]),

            // ── Mobile backdrop ────────────────────────────────────────
            // v6: REMOVED from inside the <aside>. The backdrop is now
            // rendered by AppLayout as a SIBLING of the sidebar (outside
            // this aside's stacking context). When it lived here, its
            // position:fixed;inset:0 covered the sidebar's own nav buttons
            // (because within the aside's stacking context the backdrop's
            // z-index painted ABOVE the in-flow buttons), so every menu
            // tap hit the backdrop and just closed the drawer instead of
            // navigating. See AppLayout.render() for the new placement.
            //
            // onBackdropClick is kept for back-compat (no-op now).

            // ── v8: Collapsed-sidebar hover FLYOUT ───────────────────────
            // When the sidebar is collapsed and the user hovers a PARENT item
            // (has children), this flyout opens to the RIGHT of the sidebar
            // with the parent's children. Clicking a child navigates. This is
            // rendered as a Teleport to <body> (like the tooltip) so it can
            // overflow the sidebar's overflow:hidden container.
            //
            // The flyout shows the parent's label as a header (so the user
            // knows which menu they're in) + the children as a clickable list.
            // The parent's own `to` (when set) is reachable by clicking the
            // header — that mirrors the header nav's "click the parent goes
            // to the parent page" rule.
            //
            // v8.1: wrapped in <Transition name="ccsp-sidebar-flyout"> so the
            // flyout fades+slides IN and OUT smoothly (not just appear/disappear
            // instantly). The CSS transition classes (ccsp-sidebar-flyout-*
            // -enter-active / -leave-active) drive the animation; the inline
            // `transform` (positioning) is preserved because the transition
            // classes only animate opacity + margin-left (NOT transform).
            collapsed && this.hoveredParent
                ? h(Teleport, { to: 'body' }, [
                      h(Transition, {
                          name: 'ccsp-sidebar-flyout',
                          appear: true,
                          // v8.2: after the flyout has mounted + the enter
                          // transition starts, measure its real height and
                          // clamp top so it never overflows the viewport
                          // bottom (the bottom-nav-items "cut from the bottom"
                          // bug). Runs on first appear AND on every subsequent
                          // open. We use onAfterEnter (fires once appear is
                          // committed) so offsetHeight is the final size.
                          onAfterEnter: () => { this.clampFlyoutTop(); },
                      }, [
                          this.flyout.visible
                              ? h('div', {
                                    key: 'flyout',
                                    ref: 'flyoutEl',
                                    class: 'ccsp-sidebar-flyout',
                                    style: {
                                        transform: 'translate(' + this.flyout.x + 'px, 0)',
                                        top: this.flyout.y + 'px',
                                    },
                                    role: 'menu',
                                    // Stop hover/click from bubbling to the
                                    // document (which would close the menu) and
                                    // from leaving the flyout (which would hide
                                    // it). onMouseenter also cancels the
                                    // hide-timer so the pointer can travel into
                                    // the flyout across the ~6px gap.
                                    onMouseenter: (e) => {
                                        e.stopPropagation();
                                        if (this._flyoutHideTimer) { clearTimeout(this._flyoutHideTimer); this._flyoutHideTimer = null; }
                                        // v8.2: re-clamp on every mouseenter so a
                                        // previously-clamped top stays correct if
                                        // the viewport was resized while the flyout
                                        // was open.
                                        this.clampFlyoutTop();
                                    },
                                    onMouseleave: () => { this.hideCollapsedFlyout(); },
                                    onClick:      (e) => e.stopPropagation(),
                                }, this.renderCollapsedFlyoutBody(this.hoveredParent))
                              : null,
                      ]),
                  ])
                : null,

            // Collapsed-sidebar hover tooltip (v6).
            // Rendered as a Teleport to <body> so it can overflow the
            // sidebar's overflow:hidden container and sit on top of the
            // content area. Only shown when collapsed AND the user is
            // hovering/focusing a LEAF item (parents show the flyout above).
            // v8.1: wrapped in <Transition> for a smooth fade in/out (the
            // tooltip used to vanish instantly when the pointer left).
            collapsed
                ? h(Teleport, { to: 'body' }, [
                      h(Transition, { name: 'ccsp-sidebar-tooltip', appear: true }, [
                          this.tooltip.visible
                              ? h('div', {
                                    key: 'tooltip',
                                    class: 'ccsp-sidebar-tooltip',
                                    style: {
                                        transform: 'translate(' + this.tooltip.x + 'px, -50%)',
                                        top: this.tooltip.y + 'px',
                                    },
                                    role: 'tooltip',
                                }, [
                                    this.tooltip.icon
                                        ? h('i', { class: faIconClasses(this.tooltip.icon, 'ccsp-sidebar-tooltip__icon') })
                                        : null,
                                    h('span', { class: 'ccsp-sidebar-tooltip__text' }, this.tooltip.text),
                                ])
                              : null,
                      ]),
                  ])
                : null,
        ]);
    },
};

// --- ccspDebug (v6.1) ---
// Centralized, prefix-tagged console helper so every log/warn/error from
// the SPA shell is easy to filter in the browser console (search "[ccsp-spa]").
//
//   • ERROR/WARN always print (you want to see those even in production).
//   • LOG/INFO/GROUP only print when debug is ON, so production consoles
//     stay quiet. Toggle debug at runtime with:
//        localStorage.setItem('ccsp-debug','1'); location.reload();
//     …or append #debug to the admin URL, or set appConfig.debug = true.
const CCSP_DEBUG_ON = (function () {
    try {
        if (typeof appConfig !== 'undefined' && appConfig && appConfig.debug) return true;
        if (typeof window !== 'undefined') {
            if (window.location && /(#|&|\?)debug\b/.test(window.location.hash + window.location.search)) return true;
            if (window.localStorage && window.localStorage.getItem('ccsp-debug')) return true;
        }
    } catch (e) { /* ignore */ }
    return false;
})();

const ccspDebug = {
    _prefix: '[ccsp-spa]',
    _tag(label) { return this._prefix + (label ? (' ' + label) : ''); },
    log()  { if (CCSP_DEBUG_ON) console.log.apply(console, [this._tag()].concat([].slice.call(arguments))); },
    info() { if (CCSP_DEBUG_ON) console.info.apply(console, [this._tag()].concat([].slice.call(arguments))); },
    warn() { console.warn.apply(console, [this._tag('WARN')].concat([].slice.call(arguments))); },
    // errors ALWAYS print (even in production) — you need these to debug.
    error() { console.error.apply(console, [this._tag('ERROR')].concat([].slice.call(arguments))); },
    group(label, summaryObj) {
        if (!CCSP_DEBUG_ON) return;
        try {
            console.groupCollapsed(this._tag(label || 'group'));
            if (summaryObj) {
                Object.keys(summaryObj).forEach(function (k) {
                    console.log(k + ':', summaryObj[k]);
                });
            }
        } catch (e) { /* console.group not available */ }
    },
    groupEnd() { if (CCSP_DEBUG_ON) { try { console.groupEnd(); } catch (e) {} } },
    // Expose the flag so module code can opt into verbose logging too.
    enabled: CCSP_DEBUG_ON,
};
if (typeof window !== 'undefined') {
    window.ccspDebug = ccspDebug;   // modules can use window.ccspDebug.*
}

// --- AppPageContainer ---
// v6.1: wraps <RouterView> with onErrorCaptured so a render error inside a
// route component (e.g. an Element Plus slot destructure like
// `Cannot destructure property 'row' of 'undefined'`) is:
//   • logged with the OFFENDING COMPONENT NAME + Vue lifecycle info, and
//   • replaced on-screen with a friendly "this view failed to render"
//     fallback + a Retry button, instead of a blank/white page.
const AppPageContainer = {
    name: 'AppPageContainer',
    components: { AppBreadcrumb },
    setup() {
        const app = useAppStore();
        const routeError = ref(null);   // { message, stack, componentName, info }
        const route = useRoute();        // safe inside setup()
        const router = useRouter();

        onErrorCaptured((err, instance, info) => {
            // Identify the component that threw. `instance` is the innermost
            // component; walk up to find a useful name.
            let name = '(unknown component)';
            let cur = instance;
            while (cur) {
                if (cur.type && (cur.type.name || cur.type.__name)) {
                    name = cur.type.name || cur.type.__name;
                    break;
                }
                cur = cur.parent;
            }
            const payload = {
                message: (err && err.message) ? err.message : String(err),
                stack:    (err && err.stack) ? err.stack : null,
                componentName: name,
                info: info || '(no lifecycle info)',
                routePath: route ? route.fullPath : null,
                at: new Date().toISOString(),
            };
            routeError.value = payload;

            // v7: rich, structured logging stays in the console (always
            // printed — errors are not gated by the debug flag). The UI
            // fallback below shows only a one-line summary + Retry.
            ccspDebug.group('ccsp-spa route render error', payload);
            ccspDebug.error(err);
            ccspDebug.groupEnd();

            // Returning false stops the error from bubbling further (the
            // global errorHandler already ran for logging). We render our
            // own minimal fallback below.
            return false;
        });

        function retryRoute() {
            routeError.value = null;
            // Force a fresh instance of the route component: re-navigate to
            // the same path (the :key on the wrapper is route.fullPath, so
            // an identical path needs a nudge — push to '/' then back, or
            // just push the same path which re-runs the component setup).
            try {
                router.push({ path: route.fullPath }).catch(function () {});
            } catch (e) { /* ignore */ }
        }

        return { app, routeError, retryRoute };
    },

    data() {
        return {
            online: navigator.onLine,
            // v8.3: viewport warning — shown when the editor runs on a
            // screen narrower than 1024px. Dismissible per session.
            viewportTooSmall: false,
            viewportWarningDismissed: false,
        };
    },

    methods: {
        onOnline() { this.online = true; },
        onOffline() { this.online = false; },
        // v8.3: viewport warning. Mirrors the offline-banner pattern.
        // 1024px is the recommended minimum desktop width for this editor.
        checkViewport() {
            const w = typeof window !== 'undefined' ? window.innerWidth : 1280;
            this.viewportTooSmall = w < 1024;
        },
        dismissViewportWarning() {
            this.viewportWarningDismissed = true;
        },
    },
    mounted() {
        window.addEventListener('online', this.onOnline);
        window.addEventListener('offline', this.onOffline);
        // v8.3: viewport warning — check now and on every resize.
        this.checkViewport();
        window.addEventListener('resize', this.checkViewport);
    },

    unmounted() {
        window.removeEventListener('online', this.onOnline);
        window.removeEventListener('offline', this.onOffline);
        window.removeEventListener('resize', this.checkViewport);
    },
    render() {
        return h('main', { class: 'ccsp-page-container' }, [
            this.app.globalLoading.value
                ? h('div', { class: 'ccsp-loading-bar' }, [h('div', { class: 'ccsp-loading-bar__indeterminate' })])
                : null,
                        !this.online
                ? h('div', { class: 'ccsp-offline-banner' }, [
                      h('i', { class: 'fas fa-wifi' }),
                      h('span', null, t('messages.offline', 'You are offline. Some features may be unavailable.')),
                  ])
                : null,

            // v8.3: viewport warning — desktop-first editor. Shown when
            // the viewport is narrower than 1024px and not yet dismissed.
            // Styled via .ccsp-viewport-warning (see spa-shell.css) with a
            // blue --color-info accent on the themed surface so it is
            // readable in BOTH light and dark modes and visually distinct
            // from the amber offline banner.
            (this.viewportTooSmall && !this.viewportWarningDismissed)
                ? h('div', { class: 'ccsp-viewport-warning' }, [
                      h('i', { class: 'fas fa-desktop' }),
                      h('span', null, t('messages.viewportWarning', 'For the best experience, view this app on a desktop screen (1024px or wider).')),
                      h('button', {
                          class: 'ccsp-viewport-warning__dismiss',
                          type: 'button',
                          'aria-label': t('messages.dismiss', 'Dismiss'),
                          onClick: this.dismissViewportWarning,
                      }, [h('i', { class: 'fas fa-times' })]),
                  ])
                : null,

            // v7: minimal on-screen fallback. Shows ONLY:
            //     Something went wrong. Please try again.
            //     (component): <error message>
            //     [ Retry ]
            // The full stack trace + lifecycle info live in the browser
            // console (logged by onErrorCaptured above via ccspDebug).
            this.routeError
                ? h('div', { class: 'ccsp-page-transition' }, [
                      h('div', { class: 'ccsp-empty-state ccsp-page-error' }, [
                          h('div', { class: 'ccsp-empty-state__icon ccsp-empty-state__icon--error' }, [
                              h('i', { class: 'fas fa-exclamation-triangle' }),
                          ]),
                          h('div', { class: 'ccsp-empty-state__title' },
                              t('messages.genericError', 'Something went wrong. Please try again.')),
                          h('div', { class: 'ccsp-page-error__message' },
                              // componentName already carries its own parens
                              // for the unknown case ("(unknown component)"),
                              // so we just join "name: message" — no extra
                              // wrapping. Matches the requested UI:
                              //   (unknown component): <error message>
                              (this.routeError.componentName
                                  ? (this.routeError.componentName + ': ')
                                  : '') + (this.routeError.message || '')),
                          h('div', { class: 'ccsp-page-error__actions' }, [
                              h('button', {
                                  class: 'ccsp-btn ccsp-btn--primary',
                                  onClick: this.retryRoute,
                              }, [
                                  h('i', { class: 'fas fa-redo' }),
                                  t('common.retry', 'Retry'),
                              ]),
                          ]),
                      ]),
                  ])
                : h(RouterView, null, {
                      default: ({ Component }) => {
                          if (!Component) return null;
                          // key by route path so navigating between routes
                          // always creates a fresh instance (clears any
                          // half-rendered state from a previous error).
                          return h('div', { class: 'ccsp-page-transition', key: this.$route ? this.$route.fullPath : undefined }, [h(Component)]);
                      },
                  }),
        ]);
    },
};

// --- AppFooter (NEW in v5) ---
// Thin footer bar. Only rendered when appConfig.layout.use_ccsp_footer
// is true (decided in AppLayout). Edit its content via the PHP filter
// `ccsp_spa_i18n` → 'footer' section.
const AppFooter = {
    name: 'AppFooter',

    setup() {
        const serverTime = ref(new Date());
        let serverTimer = null;

        function parseServerTime(value) {
            const match = String(value || '').match(
                /^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2})(?::(\d{2}))?$/
            );

            if (!match) {
                return new Date();
            }

            return new Date(Date.UTC(
                Number(match[1]),
                Number(match[2]) - 1,
                Number(match[3]),
                Number(match[4]),
                Number(match[5]),
                Number(match[6] || 0)
            ));
        }

        function formatServerTime(date) {
            const months = [
                'January', 'February', 'March', 'April', 'May', 'June',
                'July', 'August', 'September', 'October', 'November', 'December'
            ];

            let hours = date.getUTCHours();
            const minutes = String(date.getUTCMinutes()).padStart(2, '0');
            const suffix = hours >= 12 ? 'pm' : 'am';

            hours = hours % 12;
            if (hours === 0) hours = 12;

            return months[date.getUTCMonth()] + ' ' +
                date.getUTCDate() + ', ' +
                date.getUTCFullYear() + ' ' +
                hours + ':' + minutes + ' ' + suffix;
        }

        serverTime.value = parseServerTime(appConfig.serverTime);

        onMounted(() => {
            serverTimer = window.setInterval(() => {
                serverTime.value = new Date(serverTime.value.getTime() + 1000);
            }, 1000);
        });

        onBeforeUnmount(() => {
            if (serverTimer) {
                window.clearInterval(serverTimer);
            }
        });

        return {
            serverTime,
            formatServerTime,
            site: appConfig.site || { name: '' },
        };
    },

    render() {
        const thanks = t('footer.thanks', 'Thanks for using Mailer');
        const serverLabel = t('footer.serverTime', 'Server Time');
        const versionLabel = t('footer.mailerVersion', 'Mailer Version');
        const docs = t('footer.docs', 'Docs');
        const support = t('footer.support', 'Support');

        return h('footer', {
            class: 'ccsp-footer',
            role: 'contentinfo',
        }, [
            // LEFT
            h('div', { class: 'ccsp-footer__left' }, [
                h('span', { class: 'ccsp-footer__thanks' }, thanks),
            ]),

            // MIDDLE
            h('div', { class: 'ccsp-footer__middle' }, [
                h('span', { class: 'ccsp-footer__server-time' }, [
                    h('strong', null, serverLabel + ': '),
                    this.formatServerTime(this.serverTime),
                ]),
            ]),

            // RIGHT
            h('div', { class: 'ccsp-footer__right' }, [
                h('span', { class: 'ccsp-footer__version' }, [
                    versionLabel + ': ',
                    h('strong', null, 'v' + appConfig.version),
                ]),

                h('a', {
                    class: 'ccsp-footer__link',
                    // href: appConfig.wpAdminUrl,
                    href: 'https://docs.cloudcusp.com/',
                    target: '_blank',
                    rel: 'noopener noreferrer',
                }, [
                    h('i', { class: 'fas fa-book' }),
                    ' ',
                    docs,
                ]),

                h('a', {
                    class: 'ccsp-footer__link',
                    // href: appConfig.wpAdminUrl,
                    href: 'https://cloudcusp.com/contact-us/',
                    target: '_blank',
                    rel: 'noopener noreferrer',
                }, [
                    h('i', { class: 'fas fa-life-ring' }),
                    ' ',
                    support,
                ]),
            ]),
        ]);
    },
};

// --- AppLayout ---
// NEW in v5: decides which chrome pieces to render based on the layout
// flags:
//   • Always renders AppHeader + AppPageContainer.
//   • AppSidebar only when layout.use_leftside_nav === true.
//   • AppFooter  only when layout.use_ccsp_footer  === true.
//
// v6: ALSO renders the mobile drawer backdrop as a SIBLING of the sidebar
// (a direct child of .ccsp-app), NOT inside the <aside>. This is the fix
// for the v5 bug where menu taps on mobile/tablet silently closed the
// drawer instead of navigating. With the backdrop here:
//   • backdrop  z-index = --z-overlay  (200)
//   • sidebar   z-index = --z-drawer  (250)  → paints ABOVE the backdrop
//   → taps on the sidebar's nav buttons reach the buttons;
//   → taps on the dimmed area hit the backdrop and close the drawer.
// The backdrop also starts at top:header-height so the header (and its
// hamburger) stay tappable while the drawer is open.
const AppLayout = {
    name: 'AppLayout',
    components: { AppHeader, AppSidebar, AppPageContainer, AppFooter },
    setup() {
        // v6: the layout needs the nav state (isDesktop / mobileOpen) to
        // decide whether to render the backdrop.
        const nav = useNavigation();
        return { nav };
    },
    render() {
        const useSidebar = appConfig.layout.use_leftside_nav !== false;
        const useFooter  = appConfig.layout.use_ccsp_footer  !== false;

        // v6: show the backdrop only on mobile/tablet (< 1024px) when the
        // drawer is open AND the sidebar is enabled.
        const showBackdrop = useSidebar
            && !this.nav.isDesktop.value
            && this.nav.mobileOpen.value;

        // Compute a layout class so CSS can adjust spacing/padding.
        const layoutClass = [
            'ccsp-app',
            useSidebar ? '' : 'ccsp-app--no-sidebar',
            useFooter  ? '' : 'ccsp-app--no-footer',
        ].filter(Boolean).join(' ');

        const bodyChildren = [];
        if (useSidebar) bodyChildren.push(h(AppSidebar));
        bodyChildren.push(h(AppPageContainer));

        const appChildren = [
            h(AppHeader),
            h('div', { class: 'ccsp-app__body' }, bodyChildren),
        ];

        // v6: backdrop as a sibling of .ccsp-app__body (NOT inside the
        // sidebar). See the component header comment for why.
        if (showBackdrop) {
            appChildren.push(h('div', {
                class: 'ccsp-backdrop is-visible ccsp-backdrop--mobile',
                onClick: () => this.nav.closeMobile(),
                'aria-hidden': 'true',
            }));
        }

        if (useFooter) appChildren.push(h(AppFooter));

        return h('div', { class: layoutClass }, appChildren);
    },
};

// --- CommandPalette (v6 — beautified with suggestions + animations) ---
//
// Anatomy of the palette:
//   • Overlay backdrop (click-to-close, blur backdrop)
//   • Palette card (slides + fades in):
//       ┌─────────────────────────────────────────────┐
//       │ 🔍  Search input...                    ESC  │  ← search row
//       ├─────────────────────────────────────────────┤
//       │ Recent                                       │  ← section header (when no query)
//       │   📊 Dashboard                                 │
//       │   📢 Campaigns                                 │
//       ├─────────────────────────────────────────────┤
//       │ Suggestions                                   │  ← curated quick actions
//       │   ✨ Create Campaign                           │
//       │   👤 Add Contact                               │
//       │   ⚙ Settings                                   │
//       ├─────────────────────────────────────────────┤
//       │   ↑↓ navigate   ↵ select   esc close          │  ← footer hint
//       └─────────────────────────────────────────────┘
//
// When the user types, the "Recent" + "Suggestions" sections collapse and
// matching results take their place (grouped by sidebar group when possible).
const CommandPalette = {
    name: 'CommandPalette',
    setup() {
        const app = useAppStore();
        const router = useRouter();
        const query = ref('');
        const activeIndex = ref(0);
        const inputEl = ref(null);

        // Recent selections — persisted in localStorage (max 5)
        const recent = ref([]);
        try {
            const s = JSON.parse(localStorage.getItem('ccsp-cmd-recent') || '[]');
            if (Array.isArray(s)) recent.value = s.slice(0, 5);
        } catch (e) {}

        const FLAT = flattenNavigation();

        // Curated quick-action suggestions shown when the input is empty.
        // These are the "what would you like to do?" prompts. Edit freely.
        const SUGGESTIONS = [
            { name: 'campaigns.create', label: t('campaigns.createCampaign', 'Create Campaign'), icon: 'fa-plus-circle', group: t('sidebar.marketing', 'Marketing') },
            { name: 'contacts.subscriber', label: t('contacts.addContact', 'Add Contact'), icon: 'fa-user-plus', group: t('sidebar.audience', 'Audience') },
            { name: 'automations',      label: t('automations.createWorkflow', 'Create Automation'), icon: 'fa-project-diagram', group: t('sidebar.automation', 'Automation') },
            { name: 'email-inbox',      label: t('email_inbox.compose', 'Compose Email'),      icon: 'fa-paper-plane',  group: t('sidebar.communication', 'Communication') },
            { name: 'settings',         label: t('header.settings', 'Open Settings'),         icon: 'fa-cog',          group: t('sidebar.configuration', 'Configuration') },
        ];

        // Live search results (filtered when query is non-empty)
        const results = computed(() => {
            const q = (query.value || '').trim().toLowerCase();
            if (!q) return [];   // empty query → show suggestions + recent instead
            return FLAT.filter(item =>
                item.label.toLowerCase().indexOf(q) !== -1 ||
                String(item.name).toLowerCase().indexOf(q) !== -1
            ).slice(0, 12);
        });

        // Items actually shown in the list (used for keyboard navigation).
        // When there's a query: results. When empty: recent + suggestions.
        const listItems = computed(() => {
            if ((query.value || '').trim()) return results.value;
            const recentItems = recent.value
                .map(name => FLAT.find(i => i.name === name))
                .filter(Boolean);
            return recentItems.concat(SUGGESTIONS);
        });

        function saveRecent(name) {
            recent.value = [name, ...recent.value.filter(n => n !== name)].slice(0, 5);
            try { localStorage.setItem('ccsp-cmd-recent', JSON.stringify(recent.value)); } catch (e) {}
        }
        function choose(item) {
            if (!item) return;
            saveRecent(item.name);
            router.push({ name: item.name });
            close();
        }
        function close() {
            app.closeCommandPalette();
            // Defer clearing the query so the close animation doesn't flash
            // an empty-state for a frame.
            setTimeout(() => { query.value = ''; activeIndex.value = 0; }, 200);
        }
        function onKeydown(e) {
            if (!app.commandPaletteOpen.value) {
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                    e.preventDefault();
                    app.openCommandPalette();
                }
                return;
            }
            switch (e.key) {
                case 'Escape': e.preventDefault(); close(); break;
                case 'ArrowDown':
                    e.preventDefault();
                    activeIndex.value = Math.min(activeIndex.value + 1, (listItems.value.length || 0) - 1);
                    break;
                case 'ArrowUp':
                    e.preventDefault();
                    activeIndex.value = Math.max(activeIndex.value - 1, 0);
                    break;
                case 'Enter':
                    e.preventDefault();
                    choose(listItems.value[activeIndex.value]);
                    break;
            }
        }
        onMounted(() => { window.addEventListener('keydown', onKeydown); });
        onUnmounted(() => { window.removeEventListener('keydown', onKeydown); });
        watch(() => app.commandPaletteOpen.value, async (open) => {
            if (open) { await nextTick(); if (inputEl.value) inputEl.value.focus(); }
        });
        watch(query, () => { activeIndex.value = 0; });

        return {
            app, query, results, listItems, activeIndex, inputEl,
            recent, SUGGESTIONS, choose, close,
        };
    },
    render() {
        // this.app.commandPaletteOpen is a NESTED ref (inside the app object)
        // so .value IS needed here.
        if (!this.app.commandPaletteOpen.value) return null;

        const hasQuery = !!(this.query && this.query.trim());
        const list = this.listItems || [];
        const results = hasQuery ? (this.results || []) : [];

        // Build the body: either grouped search results OR (recent + suggestions)
        let bodyNodes;
        if (hasQuery) {
            bodyNodes = [
                h('div', { class: 'ccsp-cmd-palette__section-header' }, [
                    h('span', null,
                        results.length + ' ' + t('common.results', 'result' + (results.length === 1 ? '' : 's'))),
                ]),
                results.length === 0
                    ? h('div', { class: 'ccsp-cmd-palette__empty' }, [
                          h('div', { class: 'ccsp-cmd-palette__empty-icon' }, [h('i', { class: 'fas fa-search' })]),
                          h('div', { class: 'ccsp-cmd-palette__empty-text' }, t('common.noResults', 'No results found')),
                          h('div', { class: 'ccsp-cmd-palette__empty-hint' }, t('messages.tryDifferentKeyword', 'Try a different keyword.')),
                      ])
                    : h('div', { class: 'ccsp-cmd-palette__results' },
                        results.map((item, i) => {
                            const flatIndex = list.indexOf(item);  // align with activeIndex
                            return h('button', {
                                key: item.name + '-' + i,
                                class: ['ccsp-cmd-palette__item', { 'is-active': flatIndex === this.activeIndex }],
                                onClick: () => this.choose(item),
                                onMouseenter: () => { this.activeIndex = flatIndex; },
                            }, [
                                h('span', { class: 'ccsp-cmd-palette__item-icon-wrap' }, [
                                    h('i', { class: faIconClasses(item.icon || 'fa-circle') }),
                                ]),
                                h('span', { class: 'ccsp-cmd-palette__item-label' }, item.label),
                                h('kbd', { class: 'ccsp-cmd-palette__item-hint' }, '↵'),
                            ]);
                        })
                    ),
            ];
        } else {
            // Empty-query view: Recent (if any) + Suggestions
            const recentItems = (this.recent || [])
                .map(name => this.SUGGESTIONS.concat(list).find(i => i && i.name === name))
                .filter(Boolean);
            bodyNodes = [];
            if (recentItems.length) {
                bodyNodes.push(h('div', { class: 'ccsp-cmd-palette__section-header' }, [
                    h('i', { class: 'fas fa-clock-rotate-left' }),
                    h('span', null, t('common.recent', 'Recent')),
                ]));
                bodyNodes.push(h('div', { class: 'ccsp-cmd-palette__results ccsp-cmd-palette__results--recent' },
                    recentItems.map((item, i) => {
                        const flatIndex = list.indexOf(item);
                        return h('button', {
                            key: 'recent-' + item.name,
                            class: ['ccsp-cmd-palette__item', { 'is-active': flatIndex === this.activeIndex }],
                            onClick: () => this.choose(item),
                            onMouseenter: () => { this.activeIndex = flatIndex; },
                        }, [
                            h('span', { class: 'ccsp-cmd-palette__item-icon-wrap ccsp-cmd-palette__item-icon-wrap--recent' }, [
                                h('i', { class: faIconClasses(item.icon || 'fa-circle') }),
                            ]),
                            h('span', { class: 'ccsp-cmd-palette__item-label' }, item.label),
                        ]);
                    })
                ));
            }
            bodyNodes.push(h('div', { class: 'ccsp-cmd-palette__section-header' }, [
                h('i', { class: 'fas fa-wand-magic-sparkles' }),
                h('span', null, t('common.suggestions', 'Suggestions')),
            ]));
            bodyNodes.push(h('div', { class: 'ccsp-cmd-palette__results ccsp-cmd-palette__results--suggestions' },
                this.SUGGESTIONS.map((item, i) => {
                    const flatIndex = list.indexOf(item);
                    return h('button', {
                        key: 'sug-' + item.name,
                        class: ['ccsp-cmd-palette__item', 'ccsp-cmd-palette__item--suggestion', { 'is-active': flatIndex === this.activeIndex }],
                        onClick: () => this.choose(item),
                        onMouseenter: () => { this.activeIndex = flatIndex; },
                    }, [
                        h('span', { class: 'ccsp-cmd-palette__item-icon-wrap ccsp-cmd-palette__item-icon-wrap--suggestion' }, [
                            h('i', { class: faIconClasses(item.icon) }),
                        ]),
                        h('div', { class: 'ccsp-cmd-palette__item-body' }, [
                            h('span', { class: 'ccsp-cmd-palette__item-label' }, item.label),
                            h('span', { class: 'ccsp-cmd-palette__item-group' }, item.group || ''),
                        ]),
                    ]);
                })
            ));
        }

        return h('div', {
            class: ['ccsp-cmd-overlay', { 'is-visible': true }],
            onClick: this.close,
        }, [
            h('div', {
                class: 'ccsp-cmd-palette',
                role: 'dialog',
                'aria-modal': 'true',
                'aria-label': t('header.search', 'Search'),
                onClick: (e) => e.stopPropagation(),
            }, [
                // Search row — large input with leading icon + ESC kbd
                h('div', { class: 'ccsp-cmd-palette__search' }, [
                    h('span', { class: 'ccsp-cmd-palette__search-icon-wrap' }, [
                        h('i', { class: 'fas fa-search' }),
                    ]),
                    h('input', {
                        ref: 'inputEl',
                        class: 'ccsp-cmd-palette__input',
                        type: 'text',
                        placeholder: t('header.search', 'Search or jump to...'),
                        value: this.query,
                        autocomplete: 'off',
                        spellcheck: 'false',
                        onInput: (e) => { this.query = e.target.value; },
                    }),
                    h('kbd', { class: 'ccsp-cmd-palette__kbd' }, 'ESC'),
                ]),
                // Body (results OR recent+suggestions)
                h('div', { class: 'ccsp-cmd-palette__body' }, bodyNodes),
                // Footer hint
                h('div', { class: 'ccsp-cmd-palette__footer' }, [
                    h('span', { class: 'ccsp-cmd-palette__hint' }, [
                        h('kbd', null, '↑'), h('kbd', null, '↓'), ' ', t('common.navigate', 'navigate'),
                    ]),
                    h('span', { class: 'ccsp-cmd-palette__hint' }, [
                        h('kbd', null, '↵'), ' ', t('common.select', 'select'),
                    ]),
                    h('span', { class: 'ccsp-cmd-palette__hint' }, [
                        h('kbd', null, 'esc'), ' ', t('common.close', 'close'),
                    ]),
                ]),
            ]),
        ]);
    },
};

// --- ToastHost (FIXED: removed .value on top-level ref) ---
const ToastHost = {
    name: 'ToastHost',
    setup() {
        // notify.toasts is a computed ref. When returned from setup as a
        // top-level ref, Vue auto-unwraps it. In render, use this.toasts
        // (NOT this.toasts.value).
        return { toasts: notify.toasts };
    },
    methods: {
        dismiss(id) { notify.dismiss(id); },
        iconFor(t) {
            return ({
                success: 'fa-check-circle',
                error: 'fa-times-circle',
                warning: 'fa-exclamation-circle',
                info: 'fa-info-circle',
            })[t] || 'fa-info-circle';
        },
    },
    render() {
        // this.toasts is auto-unwrapped — it's the array, not a ref.
        const list = this.toasts || [];
        return h('div', { class: 'ccsp-toast-host' }, list.map(t => h('div', {
            key: t.id,
            class: ['ccsp-toast', 'ccsp-toast--' + t.type],
            role: 'alert',
        }, [
            h('i', { class: ['fas', this.iconFor(t.type), 'ccsp-toast__icon'] }),
            h('div', { class: 'ccsp-toast__body' }, [
                t.title ? h('div', { class: 'ccsp-toast__title' }, t.title) : null,
                h('div', { class: 'ccsp-toast__message' }, t.message),
            ]),
            t.closable ? h('button', {
                class: 'ccsp-toast__close',
                onClick: () => this.dismiss(t.id),
                'aria-label': 'Dismiss',
            }, [h('i', { class: 'fas fa-times' })]) : null,
        ])));
    },
};

// --- ConfirmDialog ---
const ConfirmDialog = {
    name: 'ConfirmDialog',
    setup() { return { state: notify.confirmState }; },
    computed: {
        iconFor() {
            if (this.state.type === 'danger') return 'fa-exclamation-triangle';
            if (this.state.type === 'warning') return 'fa-exclamation-circle';
            return 'fa-info-circle';
        },
    },
    methods: {
        confirm() { notify.confirmYes(); },
        cancel() { notify.confirmNo(); },
    },
    render() {
        if (!this.state.visible) return null;
        return h('div', { class: 'ccsp-confirm-overlay', onClick: this.cancel }, [
            h('div', {
                class: 'ccsp-confirm-dialog',
                role: 'dialog',
                'aria-modal': 'true',
                onClick: (e) => e.stopPropagation(),
            }, [
                h('div', { class: 'ccsp-confirm-dialog__header' }, [
                    h('i', { class: ['fas', this.iconFor, 'ccsp-confirm-dialog__icon'] }),
                    h('h3', { class: 'ccsp-confirm-dialog__title' }, this.state.title),
                ]),
                h('div', { class: 'ccsp-confirm-dialog__body' }, this.state.message),
                h('div', { class: 'ccsp-confirm-dialog__footer' }, [
                    h('button', {
                        class: 'ccsp-btn ccsp-btn--ghost',
                        onClick: this.cancel,
                        disabled: this.state.loading,
                    }, this.state.cancelText),
                    h('button', {
                        class: ['ccsp-btn', this.state.type === 'danger' ? 'ccsp-btn--danger' : 'ccsp-btn--primary'],
                        onClick: this.confirm,
                        disabled: this.state.loading,
                    }, this.state.loading ? t('common.loading', 'Working...') : this.state.confirmText),
                ]),
            ]),
        ]);
    },
};

// ============================================================================
// APP ROOT
// ============================================================================
const App = {
    name: 'App',
    components: { AppLayout, CommandPalette, ToastHost, ConfirmDialog },
    setup() {
        const app = useAppStore();
        const router = useRouter();
        let bootTimer = null;
        let maxTimer = null;
        const pre = (typeof window !== 'undefined' && window.CCSP_MAILER_SPA && window.CCSP_MAILER_SPA.preloader) || {};

        function hidePreloader() {
            if (bootTimer) clearTimeout(bootTimer);
            if (maxTimer) clearTimeout(maxTimer);
            const el = document.getElementById('ccsp-spa-preloader');
            if (!el) { app.hidePreloader(); return; }
            bootTimer = setTimeout(() => {
                el.classList.add('is-hidden');
                setTimeout(() => {
                    if (el.parentNode) el.parentNode.removeChild(el);
                }, pre.fadeDuration || 350);
                app.hidePreloader();
            }, pre.minDisplayTime || 400);
        }

        function showBootError(err) {
            app.setBootError(err);
            const el = document.getElementById('ccsp-spa-preloader');
            if (el) {
                el.classList.add('has-error');
                const msg = el.querySelector('[data-error-message]');
                if (msg && err && err.message) msg.textContent = err.message;
                const retry = el.querySelector('[data-error-retry]');
                if (retry) retry.onclick = () => window.location.reload();
            }
        }

        maxTimer = setTimeout(() => {
            if (!app.isReady.value) {
                showBootError(new Error(t('messages.bootTimeout', 'Application is taking longer than expected to load.')));
            }
        }, pre.maxWaitTime || 15000);

        onMounted(() => {
            router.isReady().then(() => {
                app.setReady(true);
                hidePreloader();
            }).catch(showBootError);

            const onKey = (e) => {
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                    e.preventDefault();
                    app.toggleCommandPalette();
                }
            };
            const onBeforeUnload = (e) => {
                if (app.hasUnsavedChanges.value) {
                    e.preventDefault();
                    e.returnValue = '';
                    return '';
                }
            };
            window.addEventListener('keydown', onKey);
            window.addEventListener('beforeunload', onBeforeUnload);

            onUnmounted(() => {
                window.removeEventListener('keydown', onKey);
                window.removeEventListener('beforeunload', onBeforeUnload);
                if (bootTimer) clearTimeout(bootTimer);
                if (maxTimer) clearTimeout(maxTimer);
            });
        });
    },
    render() {
        return h('div', { class: 'ccsp-spa-root' }, [
            h(AppLayout),
            h(CommandPalette),
            h(ToastHost),
            h(ConfirmDialog),
        ]);
    },
};

// ============================================================================
// BOOTSTRAP
// ============================================================================
initTheme();

const vueApp = createApp(App);

// if (typeof window !== 'undefined' && window.ElementPlus) {
//     vueApp.use(window.ElementPlus);
// }
// vueApp.use(ElementPlus);

vueApp.use(ElementPlus, {
    zIndex: 100300
});

vueApp.use(router);

vueApp.config.errorHandler = (err, instance, info) => {
    // v6.1: rich, structured logging so any render/lifecycle error is easy
    // to debug. Always prints (errors are not gated by the debug flag).
    let name = '(unknown)';
    let cur = instance;
    while (cur) {
        if (cur.type && (cur.type.name || cur.type.__name)) {
            name = cur.type.name || cur.type.__name;
            break;
        }
        cur = cur.parent;
    }
    const detail = {
        component: name,
        hook: info || '(no info)',
        message: (err && err.message) ? err.message : String(err),
        stack: (err && err.stack) ? err.stack : null,
    };
    ccspDebug.group('unhandled error', detail);
    ccspDebug.error(err);
    ccspDebug.groupEnd();
    notify.error(t('messages.genericError', 'Something went wrong. Please try again.'));
};

const mountEl = document.getElementById('ccsp-spa-app');
if (!mountEl) {
    const el = document.getElementById('ccsp-spa-preloader');
    if (el) {
        el.classList.add('has-error');
        const msg = el.querySelector('[data-error-message]');
        if (msg) msg.textContent = 'Mount point #ccsp-spa-app not found.';
    }
    console.error('[ccsp-spa] Mount point #ccsp-spa-app not found.');
} else {
    vueApp.mount(mountEl);
}

if (typeof window !== 'undefined' && window.matchMedia) {
    const mql = window.matchMedia('(prefers-color-scheme: dark)');
    const onChange = (e) => {
        document.dispatchEvent(new CustomEvent('ccsp-system-theme', { detail: { prefersDark: e.matches } }));
    };
    if (typeof mql.addEventListener === 'function') mql.addEventListener('change', onChange);
    else if (typeof mql.addListener === 'function') mql.addListener(onChange);
}