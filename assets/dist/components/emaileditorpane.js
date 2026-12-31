import { ref, computed, watch, onMounted, onBeforeUnmount, nextTick, defineAsyncComponent } from 'vue';
import ElementPlus, { ElNotification, ElLoading, ElMessage, ElMessageBox } from 'element-plus';


/* ================================================================
 * (0) EMAIL VALIDATION LEVEL — THE ONE SETTING TO CHANGE.
 * ----------------------------------------------------------------
 * v8.6: the Normal / Strict buttons that used to sit in the editor
 * toolbar were REMOVED — a per-email switch could contradict the
 * intended compatibility level. The level now lives HERE, as a
 * single fixed value for the whole pane. Change it, reload, and
 * everything follows: the allowlist every keystroke / paste / save /
 * preview / test email is validated against, the exact issue texts
 * in the error banner + notifications, and the Save button state.
 *
 *   'normal' — practical, email-client-compatible HTML + CSS.
 *              The default; what Gmail / Outlook actually render.
 *   'strict' — the tightest Gmail / Outlook core subset.
 *              Maximum compatibility, the smallest allowlist.
 *
 * Any other value falls back to 'normal' (normalized once in
 * setup() — see activeValidationMode).
 *
 * Tuning the individual TAG / ATTRIBUTE / SCHEME / CSS allowlists
 * still works exactly as before: see the "HOW TO TUNE" comments in
 * the v8.4 SECURITY section further below.
 * ================================================================ */
const CCSPEML_VALIDATION_MODE = 'normal'; // ← change to 'strict' for the tightest Gmail/Outlook core set


/* ================================================================
 * v8.3 FREE/PRO GATING (Email Editor Pane — AI Writer)
 * ----------------------------------------------------------------
 * Mirrors the Reports Center's ccsprpt* gating engine (which itself
 * mirrors the SPA's free/pro segregation: main.js::isModuleGated /
 * lazyModule / FreeProFallback and class-ccsp-spa.php). All symbols
 * use the `ccspeml` / `Ccspeml` prefix so they never collide with the
 * Reports Center's `ccsprpt` symbols, the Settings Center's `cpset`
 * symbols or the SPA's `ccsp` symbols.
 *
 * The SPA exposes its load state on window.CCSP_MAILER_SPA. We read
 * that single global here so the Email Editor Pane's AI Writer button
 * behaves identically to the SPA nav, the Reports Center and the
 * Settings Center:
 *
 *   • Pro build + valid license (freePro.hasProAccess === true)
 *       → NOTHING is gated. The AI Writer button works normally; the
 *         AIWriter component is loaded lazily on first click via
 *         dynamic import().
 *   • Pro build + invalid/unactivated license (hasProAccess === false)
 *       → The AI Writer button is shown but GATED. Clicking it opens
 *         the modal with the CcspemlAiWriterFallback card whose CTA
 *         says "Activate License" and opens the in-app license page.
 *         The real AIWriter JS is NEVER imported while access is
 *         missing.
 *   • Free build (freePro.isProBuild === false)
 *       → The AI Writer JS is ABSENT from the free Vite build, so we
 *         MUST NOT import it. We still show the AI Writer button
 *         (marked "Pro") and render the CcspemlAiWriterFallback
 *         upgrade card (whose CTA says "Upgrade to Pro") when it is
 *         clicked. The import() is never attempted.
 *
 * The static AIWriter import that used to live here has been removed;
 * the component is now fetched on demand via the loader below. The
 * loader is ONLY ever invoked when the AI Writer is NOT gated, so the
 * missing pro file on the Free build (or on a Pro build without a
 * valid license) cannot throw.
 * ================================================================ */

const CCSPEML_RAW =
  typeof window !== "undefined" && window.CCSP_MAILER_SPA
    ? window.CCSP_MAILER_SPA
    : {};

// Pro build = true on the Pro Vite build (CCSP_MAILER_ISPRO).
function ccspemlIsProBuild() {
  return !!(CCSPEML_RAW.freePro && CCSPEML_RAW.freePro.isProBuild);
}

// "Active Pro" = Pro build AND a valid license. Drives whether the
// AI Writer is gated (false here → gated) and whether the fallback CTA
// says "Upgrade to Pro" (free build) or "Activate License" (pro build
// + invalid license).
function ccspemlHasProAccess() {
  return !!(CCSPEML_RAW.freePro && CCSPEML_RAW.freePro.hasProAccess);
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
const CCSPEML_UPGRADE_URL = "#"; // ← replace with your upgrade/pricing URL

// "Upgrade to Pro" link — used on the FREE build. Honors the manual
// CCSPEML_UPGRADE_URL first, then falls back to the SPA license page.
function ccspemlGetUpgradeUrl() {
  if (CCSPEML_UPGRADE_URL && CCSPEML_UPGRADE_URL !== "#") {
    return CCSPEML_UPGRADE_URL;
  }
  const fp = CCSPEML_RAW.freePro || {};
  if (fp.licensePageUrl) return fp.licensePageUrl;
  const lic = CCSPEML_RAW.license || {};
  if (lic.pageUrl) return lic.pageUrl;
  return "#";
}

// "Activate License" link — used on a PRO build with an invalid /
// unactivated license. Always prefers the in-app license page, then
// falls back to the manual upgrade URL.
function ccspemlGetActivateUrl() {
  const fp = CCSPEML_RAW.freePro || {};
  if (fp.licensePageUrl) return fp.licensePageUrl;
  const lic = CCSPEML_RAW.license || {};
  if (lic.pageUrl) return lic.pageUrl;
  if (CCSPEML_UPGRADE_URL && CCSPEML_UPGRADE_URL !== "#") {
    return CCSPEML_UPGRADE_URL;
  }
  return "#";
}

// The single gating decision for the AI Writer.
//   • hasProAccess() → not gated (loads normally via dynamic import)
//   • no Pro access  → GATED (render fallback, never import)
//     (Free build, OR Pro build with an invalid/unactivated license)
function ccspemlIsAiWriterGated() {
  return !ccspemlHasProAccess();
}

// Lazily-loaded AIWriter component. Only ever resolved when the AI
// Writer is NOT gated, so the pro-only aiwriterui.js file is only
// fetched on a Pro build with a valid license. The dynamic import()
// below means aiwriterui.js is split into its own chunk and never
// shipped in the free bundle's initial payload.
let ccspemlAiWriterComponentCache = null;
function ccspemlGetAiWriterComponent() {
  if (ccspemlAiWriterComponentCache) return ccspemlAiWriterComponentCache;
  ccspemlAiWriterComponentCache = defineAsyncComponent({
    loader: () => import('../settings/ai/aiwriterui.js').then((m) => m.default),
    loadingComponent: {
      template:
        '<div class="ccspeml_aiwriter-loading"><i class="fas fa-spinner fa-spin"></i><span>Loading AI Writer...</span></div>',
    },
    errorComponent: {
      template:
        '<div class="ccspeml_aiwriter-error"><i class="fas fa-exclamation-triangle"></i><span>Failed to load AI Writer.</span></div>',
    },
    delay: 200,
    timeout: 30000,
  });
  return ccspemlAiWriterComponentCache;
}

// The fallback component — a beautiful upgrade card rendered in place
// of the real AIWriter when the AI Writer is gated. Mirrors the Reports
// Center's CcsprptFreeProFallback (and the SPA's FreeProFallback) but
// as a single prop-driven component with the `ccspeml` prefix.
const CcspemlAiWriterFallback = {
  name: "CcspemlAiWriterFallback",
  props: {
    title: { type: String, default: "AI Writer" },
  },
  computed: {
    headline() {
      return "AI Writer — a Pro feature";
    },
    description() {
      return "Generate, rewrite and polish email content with AI. Upgrade to Pro to unlock the built-in AI Writer and ship campaigns faster.";
    },
    bullets() {
      return [
        "One-click subject lines & body copy generation",
        "Rewrite, expand or shorten existing content",
        "Context-aware tone, length and language controls",
        "Priority support and regular updates",
      ];
    },
    upgradeHref() {
      // Pro build + invalid license → in-app license page (Activate).
      // Free build → manual upgrade link (Upgrade to Pro).
      if (ccspemlIsProBuild() && !ccspemlHasProAccess()) {
        return ccspemlGetActivateUrl();
      }
      return ccspemlGetUpgradeUrl();
    },
    upgradeLabel() {
      // Pro build + invalid license → "Activate". Free build → "Upgrade".
      if (ccspemlIsProBuild() && !ccspemlHasProAccess()) {
        return "Activate License";
      }
      return "Upgrade to Pro";
    },
    badgeLabel() {
      return "Pro";
    },
    footnote() {
      return ccspemlIsProBuild() && !ccspemlHasProAccess()
        ? "Activate your license to unlock the AI Writer."
        : "The free build does not include the AI Writer. Upgrade to Pro to access it.";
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
    // Otherwise do nothing — the upgrade link is the primary CTA.
    goDashboard() {
      try {
        if (this.$router && typeof this.$router.push === "function") {
          this.$router.push({ name: "dashboard" }).catch(function () {
            /* swallow duplicate-nav rejection */
          });
        }
      } catch (e) {
        /* swallow */
      }
    },
  },
  template: `
    <div class="ccspeml-aiwriter-fallback">
      <div class="ccspeml-aiwriter-fallback__glow"></div>
      <div class="ccspeml-aiwriter-fallback__card">
        <div class="ccspeml-aiwriter-fallback__header">
          <div class="ccspeml-aiwriter-fallback__icon">
            <i class="fas fa-robot"></i>
          </div>
          <span class="ccspeml-aiwriter-fallback__badge">{{ badgeLabel }}</span>
        </div>
        <div class="ccspeml-aiwriter-fallback__module">{{ title }}</div>
        <h2 class="ccspeml-aiwriter-fallback__headline">{{ headline }}</h2>
        <p class="ccspeml-aiwriter-fallback__desc">{{ description }}</p>
        <ul v-if="bullets.length" class="ccspeml-aiwriter-fallback__bullets">
          <li
            v-for="(b, i) in bullets"
            :key="i"
            class="ccspeml-aiwriter-fallback__bullet"
          >
            <span class="ccspeml-aiwriter-fallback__bullet-icon">
              <i class="fas fa-check"></i>
            </span>
            <span class="ccspeml-aiwriter-fallback__bullet-text">{{ b }}</span>
          </li>
        </ul>
        <div class="ccspeml-aiwriter-fallback__actions">
          <button class="ccspeml-aiwriter-fallback__cta" @click="goUpgrade">
            <i class="fas fa-crown"></i>
            <span>{{ upgradeLabel }}</span>
          </button>
          <button class="ccspeml-aiwriter-fallback__back" @click="goDashboard">
            <i class="fas fa-arrow-left"></i>
            <span>Back to Dashboard</span>
          </button>
        </div>
        <p class="ccspeml-aiwriter-fallback__footnote">{{ footnote }}</p>
      </div>
    </div>
  `,
};


/* ================================================================
 * v8.4 SECURITY — EMAIL HTML ALLOWLIST VALIDATOR + SANITIZER
 * ----------------------------------------------------------------
 * WHY THIS EXISTS — the WordPress.org review flag on this plugin:
 *
 *   "Sequence email content accepts unrestricted HTML, including
 *    arbitrary CSS, which is rendered in the view-in-browser iframe.
 *    … You should never be asking users to paste in arbitrary
 *    JavaScript. … PHP is even more complex. … Please, remove
 *    arbitrary code insertion from your plugin."
 *
 * HOW THE FLAG IS RESOLVED HERE:
 *   1. The editor no longer accepts unrestricted HTML. EVERY piece of
 *      content — typed, pasted, inserted from Blocks / Templates /
 *      AI Writer / Media, or pushed in programmatically — is validated
 *      against the EMAIL ALLOWLIST below BEFORE it is allowed into
 *      the `modelValue` prop, the data attribute, the preview popup,
 *      the test email or the Save button. Arbitrary PHP / JavaScript /
 *      server-side code is hard-blocked with a clear
 *      "Arbitrary code is not allowed" error.
 *   2. Validation runs at TWO LEVELS — chosen ONCE, in code, by the
 *      CCSPEML_VALIDATION_MODE constant at the top of this file
 *      (v8.6: the Normal / Strict toolbar buttons were removed
 *      because a per-email switch could contradict the intended
 *      level; there is now exactly ONE source of truth):
 *        • "normal" — practical email-client HTML (the default).
 *          Like Gmail / Outlook: plain email HTML + CSS in.
 *        • "strict" — the tightest Gmail/Outlook core subset.
 *   3. The WordPress (TinyMCE) editor instance is initialized with
 *      `verify_html` + a SAFE `extended_valid_elements` list + a hard
 *      `invalid_elements` list, instead of the old
 *      `extended_valid_elements: '*[*]'` + `verify_html: false`
 *      "allow absolutely everything" configuration that let
 *      <script>/<iframe>/on* handlers straight into email content.
 *   4. The preview popup renders only the SANITIZED, allowlisted
 *      markup under a strict CSP (`script-src 'none'`), so nothing
 *      that slipped past validation can ever execute there.
 *   5. When validation FAILS: an error notification is shown, the
 *      status banner under the toolbar lists the exact issues, the
 *      Save button stays DISABLED and the content is NOT emitted
 *      through the `modelValue` prop (the parent keeps the last
 *      VALID content).
 *
 * ALIGNED WITH THE REVIEWER'S ADVICE: this pane keeps using the
 * WordPress core editor (wp.editor.initialize) and the WordPress
 * core media uploader (wp.media) — no core functionality is
 * replicated — and the block/config UI is a form, not a "paste code"
 * field. The only "paste code" surface left is the email body itself,
 * which is exactly what this allowlist now locks down.
 *
 * v8.5 NOTE: the separate raw-HTML editor tab (and its free-form code
 * textarea) has been REMOVED entirely. The WordPress editor is now
 * the ONLY editing surface, and this validator runs on its output in
 * both the Visual and the Text/code mode — there is no longer any
 * "paste arbitrary code" input in this pane at all.
 *
 * v8.7 NOTE: the WordPress editor's own Text tab (its raw code view)
 * has now been REMOVED as well. The editor runs in Visual (TinyMCE)
 * mode ONLY: the Visual / Text tab switcher is gone, quicktags are
 * never initialized and the backing textarea is readonly + hidden, so
 * the user can no longer enter arbitrary CSS / JS / markup through a
 * code view. TinyMCE's own hardening from point 3 below still applies
 * on top of the allowlist gate.
 *
 * NOTE FOR THE SERVER SIDE: this is the UI gate. The PHP side MUST
 * mirror these same rules (wp_kses with an equivalent allowlist) in
 * every AJAX handler that stores or renders email content, including
 * the view-in-browser renderer. Client validation is UX; the server
 * is the real security boundary.
 * ================================================================ */

/* ----------------------------------------------------------------
 * (1) ARBITRARY-CODE SIGNATURES — checked on the RAW source string
 *     BEFORE parsing, so obfuscation tricks a parser would normalize
 *     away (e.g. nested "<scr<script>ipt>") are still caught.
 *
 *     These are NOT part of the normal/strict levels — they are
 *     rejected in BOTH modes. PHP, ASP/JSP and <script> are simply
 *     never email content.
 *       • ADD a pattern here    → BOTH levels become STRICTER
 *       • REMOVE a pattern here → BOTH levels become LOOSER
 * ---------------------------------------------------------------- */
const CCSPEML_BLOCKED_CODE_PATTERNS = [
    // "<?php … ?>", "<?= …", "<? echo …", "<?xml …" (PHP + short tags)
    { pattern: /<\?(?:php\b|[a-zA-Z=]|\s*[a-zA-Z=])/i, label: 'PHP / server-side code (<?php … ?>)' },
    // "<%= … %>", "<%@ … %>", "<% … %>", "<%-- … --%>" (ASP / JSP / ERB)
    { pattern: /<%(?:[@=!#-]|[a-zA-Z]|\s*[a-zA-Z])/i, label: 'ASP / JSP server-side code (<% … %>)' },
    // "<script …>", "</script>", "< script …", also "<scr<script>ipt>"
    { pattern: /<\s*\/?\s*script\b/i, label: 'JavaScript <script> tag' },
];

/* ----------------------------------------------------------------
 * (2) TAG ALLOWLIST — the heart of the validator.
 *
 *     CCSPEML_TAGS_STRICT       = the "strict" level (tightest set)
 *     CCSPEML_TAGS_NORMAL_EXTRA = the extra tags "normal" allows
 *
 *     HOW TO TUNE:
 *       • REMOVE an entry from a list → that tag gets REJECTED
 *         (the level becomes STRICTER)
 *       • ADD an entry to a list     → that tag gets ACCEPTED
 *         (the level becomes more LENIENT)
 *       • MOVE an entry from _NORMAL_EXTRA into _STRICT → strict
 *         mode starts accepting it as well (strict becomes looser)
 *
 *     Anything NOT listed is rejected automatically — the default
 *     answer is always "no" (this is an ALLOWLIST, not a denylist).
 * ---------------------------------------------------------------- */

// ---- "STRICT" — the tight Gmail/Outlook email core -----------------
const CCSPEML_TAGS_STRICT = [
    // Document skeleton — full HTML email templates are accepted
    'html', 'head', 'body', 'title', 'style',
    // Table layout — the backbone of email HTML
    'table', 'thead', 'tbody', 'tfoot', 'tr', 'td', 'th', 'caption', 'colgroup', 'col',
    // Lists
    'ul', 'ol', 'li', 'dl', 'dt', 'dd',
    // Headings & block containers
    'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'span', 'blockquote', 'center',
    // Inline text & media
    'a', 'img', 'br', 'hr',
    'b', 'strong', 'i', 'em', 'u', 's', 'strike', 'sub', 'sup', 'small', 'big', 'nobr',
    // Legacy email font styling (still used by every major ESP)
    'font',
    // Preformatted text — REMOVE these two lines for an even tighter set
    'pre', 'code',
];

// ---- Extra tags allowed ONLY in "normal" mode ----------------------
// (move an entry up into CCSPEML_TAGS_STRICT to also allow it in
//  strict mode; delete an entry to reject it even in normal mode)
const CCSPEML_TAGS_NORMAL_EXTRA = [
    // <meta> is accepted ONLY as charset / viewport / Content-Type /
    // X-UA-Compatible — every other form (refresh …) is rejected by
    // the extra meta check inside ccspemlValidateEmailHtml below.
    'meta',
    // HTML5 semantic containers (email clients strip them; harmless)
    'header', 'footer', 'section', 'article', 'aside', 'nav', 'main',
    // Media markup (email clients ignore most of it — remove to be stricter)
    'figure', 'figcaption', 'picture', 'source',
    // Client-side image maps (rarely work in email — remove to be stricter)
    'map', 'area',
    // Additional inline text semantics
    'del', 'ins', 'abbr', 'cite', 'q', 'dfn', 'kbd', 'samp', 'var', 'tt', 'mark', 'wbr',
    // Microsoft Office paste artifacts (<o:p>…</o:p> is what Word/Outlook
    // emit when users paste from Word). Remove this line to reject
    // Office paste remnants.
    'o:p',
];

/* ---- Tags that are ALWAYS rejected, in BOTH modes ----------------
 * These carry their own, clearer error messages so the user is told
 * WHY. The list is informational — anything not in the allowlists
 * above is rejected anyway; these entries just produce a better
 * error. Adding an entry here only improves the message.          */
const CCSPEML_TAGS_NEVER_ALLOWED = {
    script:   '<script> tags are arbitrary JavaScript and are never allowed in email content',
    iframe:   '<iframe> is arbitrary embedded content and is never allowed in email content (email clients strip it)',
    object:   '<object> is arbitrary embedded content and is never allowed in email content',
    embed:    '<embed> is arbitrary embedded content and is never allowed in email content',
    applet:   '<applet> (Java) is arbitrary code and is never allowed in email content',
    form:     '<form> does not work in email clients (Gmail/Outlook strip it) and is not allowed',
    input:    '<input> form controls do not work in email clients and are not allowed',
    select:   '<select> form controls do not work in email clients and are not allowed',
    option:   '<option> form controls do not work in email clients and are not allowed',
    optgroup: '<optgroup> form controls do not work in email clients and are not allowed',
    textarea: '<textarea> form controls do not work in email clients and are not allowed',
    button:   '<button> form controls do not work in email clients and are not allowed',
    label:    '<label> form controls do not work in email clients and are not allowed',
    link:     '<link> (external stylesheets) is not allowed — email clients strip it and it can hijack rendering',
    base:     '<base> can silently hijack every relative URL in the email and is not allowed',
    svg:      'inline <svg> is stripped by Gmail/Outlook and is a known script carrier — not allowed',
    math:     'inline <math> (MathML) is a known XSS vector and is never allowed in email content',
    video:    '<video> does not work in email clients and is not allowed',
    audio:    '<audio> does not work in email clients and is not allowed',
    frame:    '<frame> is not allowed in email content',
    frameset: '<frameset> is not allowed in email content',
    noframes: '<noframes> is not allowed in email content',
    noscript: '<noscript> is not allowed in email content',
    template: '<template> is not allowed in email content',
};

// Precomputed lookup sets (built once, used by every validation run)
const CCSPEML_TAGS_STRICT_SET = new Set(CCSPEML_TAGS_STRICT);
const CCSPEML_TAGS_NORMAL_SET = new Set([...CCSPEML_TAGS_STRICT, ...CCSPEML_TAGS_NORMAL_EXTRA]);

/* ----------------------------------------------------------------
 * (3) ATTRIBUTE ALLOWLIST — same tuning rule as the tags:
 *       • REMOVE an entry → that attribute gets REJECTED (STRICTER)
 *       • ADD an entry    → that attribute gets ACCEPTED (more lenient)
 *
 *     Event handlers (onclick, onerror, onload, any "on*") are NOT
 *     listed anywhere and are explicitly rejected in BOTH modes —
 *     they are arbitrary JavaScript.
 * ---------------------------------------------------------------- */

// Global attributes allowed on every allowed tag, in BOTH modes
const CCSPEML_ATTRS_GLOBAL = [
    // core
    'style', 'class', 'id', 'title', 'dir', 'lang',
    // legacy email/table presentation attributes
    'align', 'valign', 'width', 'height', 'bgcolor', 'background',
    'border', 'cellpadding', 'cellspacing', 'colspan', 'rowspan',
    'nowrap', 'color', 'face', 'size', 'char', 'charoff', 'noshade',
    // table/list semantics
    'scope', 'headers', 'abbr', 'start', 'type', 'value', 'name',
    'span', 'cite', 'datetime',
    // links & images (URL values are scheme-checked separately — see (4))
    'href', 'target', 'rel', 'alt', 'src', 'usemap', 'hspace', 'vspace',
];

// Tag-specific extras (both modes). Keep this map small on purpose.
const CCSPEML_ATTRS_PER_TAG = {
    // <style type="text/css" media="…"> in full email templates
    style: ['type', 'media'],
    // only the safe meta forms — see the meta check in the validator
    meta: ['charset', 'name', 'content', 'http-equiv'],
    // full-document email templates (Outlook needs the mso namespaces)
    html: ['xmlns', 'xmlns:v', 'xmlns:o', 'xml:lang'],
    map: ['name'],
    area: ['shape', 'coords'],
    source: ['srcset', 'media', 'sizes'],
    table: ['rules', 'frame', 'summary'],
    ol: ['reversed'],
};

// Attributes allowed ONLY in "normal" mode — REMOVE entries to make
// normal mode stricter, ADD entries to make it more lenient.
const CCSPEML_ATTRS_NORMAL_EXTRA = [
    'role', 'tabindex', 'loading',
];

// Attribute NAME patterns (not exact names) — normal mode only.
// data-* / aria-* are inert in email clients but common in pasted
// markup. Remove a pattern to reject those attributes in normal mode
// as well (stricter); keep them to avoid false positives on paste.
const CCSPEML_ATTR_PATTERNS_NORMAL = [
    /^data-/i,
    /^aria-/i,
    /^xmlns/i,
];

/* ----------------------------------------------------------------
 * (4) URL RULES — schemes inside URL-carrying attributes.
 *     These attributes are scheme-checked no matter which allowlist
 *     allowed the attribute itself. Merge tags ({{unsubscribe_link}})
 *     and relative URLs are always fine.
 *
 *     • REMOVE a scheme  → that link type gets REJECTED (STRICTER)
 *     • ADD a scheme     → that link type gets ACCEPTED (more lenient)
 *
 *     data: URIs are special-cased: images only (png/jpeg/gif/webp/
 *     bmp) and ONLY in normal mode. data:text/html is ALWAYS rejected.
 * ---------------------------------------------------------------- */
const CCSPEML_URL_ATTRS = [
    'href', 'src', 'background', 'poster', 'longdesc', 'usemap',
    'cite', 'action', 'formaction', 'data', 'srcset',
];

// normal: also allows tel: (click-to-call) and cid: (inline mail attachments)
const CCSPEML_URL_SCHEMES_NORMAL = ['http', 'https', 'mailto', 'tel', 'cid'];

// strict: only the absolute minimum an email link needs
const CCSPEML_URL_SCHEMES_STRICT = ['http', 'https', 'mailto'];

// data:image/… mime types permitted in normal mode (svg is NOT on the
// list on purpose — SVG can carry script). ADD a mime type to make
// normal more lenient; REMOVE one to make it stricter.
const CCSPEML_DATA_URI_IMAGES = /^data:image\/(?:png|jpe?g|gif|webp|bmp)/i;

/* ----------------------------------------------------------------
 * (5) CSS RULES — for both inline style="" attributes and
 *     <style> blocks.
 *
 *     CCSPEML_CSS_BLOCKED        → constructs rejected in BOTH modes
 *     CCSPEML_CSS_BLOCKED_VALUES → property VALUES rejected in both
 *     CCSPEML_CSS_PROPS_STRICT   → property allowlist for strict
 *     CCSPEML_CSS_PROPS_NORMAL_EXTRA → extra properties for normal
 *
 *     • REMOVE a property → that CSS gets REJECTED (STRICTER)
 *     • ADD a property    → that CSS gets ACCEPTED (more lenient)
 *     flexbox/grid properties are deliberately absent from BOTH
 *     lists — email clients do not support them. Add them at your
 *     own risk if you need to loosen normal mode.
 * ---------------------------------------------------------------- */

// Script-capable / external-loading CSS constructs — never allowed
const CCSPEML_CSS_BLOCKED = [
    { pattern: /expression\s*\(/i, label: 'IE CSS expression() — script execution' },
    { pattern: /behaviou?r\s*:/i, label: 'IE behavior: — script attachment' },
    { pattern: /-moz-binding/i, label: '-moz-binding — script attachment' },
    { pattern: /@import/i, label: '@import — external stylesheet loading' },
    { pattern: /(?:javascript|vbscript|livescript|mocha)\s*:/i, label: 'script URL scheme (javascript:/vbscript:/…) inside CSS' },
];

// Dangerous property VALUES — blocked in both modes (property allow-
// lists never even see these, they are matched on the raw CSS text)
const CCSPEML_CSS_BLOCKED_VALUES = [
    { pattern: /position\s*:\s*(?:absolute|fixed|sticky)/i, label: 'position:absolute/fixed/sticky — phishing-overlay risk, not supported by email clients' },
];

// "STRICT" property allowlist — the Gmail/Outlook email-safe set.
// REMOVE entries to make strict mode stricter; ADD to loosen it.
const CCSPEML_CSS_PROPS_STRICT = [
    // colors & backgrounds
    'background', 'background-color', 'background-image', 'background-position',
    'background-repeat', 'background-size',
    // typography
    'color', 'font-family', 'font-size', 'font-style', 'font-variant', 'font-weight',
    'line-height', 'letter-spacing', 'word-spacing', 'word-break', 'word-wrap',
    'overflow-wrap', 'white-space', 'text-align', 'text-decoration', 'text-indent',
    'text-transform', 'text-shadow', 'direction',
    // box model
    'margin', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
    'padding', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left',
    'border', 'border-top', 'border-right', 'border-bottom', 'border-left',
    'border-width', 'border-style', 'border-color', 'border-radius',
    'border-collapse', 'border-spacing',
    'width', 'min-width', 'max-width', 'height', 'min-height', 'max-height',
    // tables
    'table-layout', 'empty-cells', 'caption-side',
    // lists
    'list-style', 'list-style-type', 'list-style-position',
    // basic layout email clients honour
    'display', 'visibility', 'float', 'clear', 'vertical-align',
];

// Extra CSS properties allowed ONLY in "normal" mode — visual-only
// effects that cannot execute anything. REMOVE entries to make normal
// mode stricter; ADD entries to make it more lenient.
const CCSPEML_CSS_PROPS_NORMAL_EXTRA = [
    'opacity', 'filter', 'box-shadow', 'text-overflow', 'cursor', 'box-sizing',
    'overflow', 'overflow-x', 'overflow-y',
    // outline (+ its long-hand parts) — decorative only, cannot execute
    // anything. Allowed at the NORMAL level by design (v8.5); REMOVE
    // these lines to make normal mode stricter again — strict mode
    // already rejects them.
    'outline', 'outline-width', 'outline-style', 'outline-color', 'outline-offset',
    'position', 'top', 'right', 'bottom', 'left', 'z-index', // values still restricted (no absolute/fixed/sticky — see CCSPEML_CSS_BLOCKED_VALUES)
    'transform', 'transition',
    'animation',
    'background-clip', 'background-origin', 'background-attachment',
    'font-stretch', 'hyphens',
    'src', // @font-face src — normal mode only

    // Properties used by generated email sections.
    'object-fit',
    'align-items',
    'justify-content',
];

const CCSPEML_CSS_PROPS_STRICT_SET = new Set(CCSPEML_CSS_PROPS_STRICT);
const CCSPEML_CSS_PROPS_NORMAL_SET = new Set([...CCSPEML_CSS_PROPS_STRICT, ...CCSPEML_CSS_PROPS_NORMAL_EXTRA]);

// Never report more issues than this — keeps the banner readable.
const CCSPEML_MAX_ISSUES = 10;

/* ----------------------------------------------------------------
 * Validator internals
 * ---------------------------------------------------------------- */

// Locate the first occurrence of a blocked pattern so the error can
// tell the user roughly WHERE the arbitrary code sits.
function ccspemlFirstIndexOf(source, pattern) {
    try {
        const m = pattern.exec(source);
        return m ? m.index : 0;
    } catch (e) {
        return 0;
    }
}

// Is an attribute allowed on this tag at this validation level?
function ccspemlIsAttrAllowed(name, tag, mode) {
    const n = String(name || '').toLowerCase();
    const t = String(tag || '').toLowerCase();
    if (CCSPEML_ATTRS_GLOBAL.indexOf(n) !== -1) return true;
    const perTag = CCSPEML_ATTRS_PER_TAG[t];
    if (perTag && perTag.indexOf(n) !== -1) return true;
    if (mode === 'normal') {
        if (CCSPEML_ATTRS_NORMAL_EXTRA.indexOf(n) !== -1) return true;
        for (let i = 0; i < CCSPEML_ATTR_PATTERNS_NORMAL.length; i++) {
            if (CCSPEML_ATTR_PATTERNS_NORMAL[i].test(n)) return true;
        }
    }
    return false;
}

// Is a URL value allowed at this validation level?
function ccspemlIsUrlAllowed(value, mode) {
    const raw = String(value || '').trim();
    if (!raw) return true;                  // empty URL — nothing to check
    if (raw.charAt(0) === '#') return true; // in-page anchor
    // Browsers ignore control characters/whitespace inside URL schemes
    // ("java\nscript:" still runs) — normalize the same way before the
    // scheme test so the trick cannot slip past.
    const probe = raw.replace(/[\u0000-\u0020]+/g, '');
    const schemeMatch = probe.match(/^([a-zA-Z][a-zA-Z0-9+.\-]*):/);
    if (!schemeMatch) {
        // No scheme: relative URL ("/img/x.png"), protocol-relative
        // ("//cdn.site/x.png") or a merge tag ("{{unsubscribe_link}}").
        return true;
    }
    const scheme = schemeMatch[1].toLowerCase();
    if (scheme === 'data') {
        // data: URIs — images only, and only at the normal level
        return mode === 'normal' && CCSPEML_DATA_URI_IMAGES.test(probe);
    }
    const allowed = mode === 'strict' ? CCSPEML_URL_SCHEMES_STRICT : CCSPEML_URL_SCHEMES_NORMAL;
    return allowed.indexOf(scheme) !== -1;
}

// Human-readable scheme list for error messages.
function ccspemlSchemeList(mode) {
    return (mode === 'strict' ? CCSPEML_URL_SCHEMES_STRICT : CCSPEML_URL_SCHEMES_NORMAL).join('/');
}

// Extract ONLY the declaration parts of a CSS string:
//   • inline styles ("color:red;font-size:12px") have no braces
//   • <style> blocks only contain declarations inside the INNERMOST
//     { … } rule bodies — selectors ("a:hover") must NOT be mistaken
//     for declarations, so nested blocks (@media { .x { … } }) are
//     processed from the inside out.
// Heuristic by design — it is a checker, not a full CSS engine.
function ccspemlExtractCssDeclarations(css) {
    const text = String(css || '');
    if (text.indexOf('{') === -1) return text; // inline style string
    const collected = [];
    let current = text;
    let changed = true;
    let guard = 0;
    while (changed && guard < 50) {
        changed = false;
        current = current.replace(/\{([^{}]*)\}/g, function (full, body) {
            if (body) { collected.push(body); changed = true; }
            return '{}'; // sentinel keeps the outer brace structure for the next pass
        });
    }
    return collected.join('; ');
}

// Check a single CSS property name against the level's allowlist.
function ccspemlCheckCssProperty(prop, mode, where, issues) {
    const p = String(prop || '').toLowerCase();
    if (mode === 'strict') {
        if (CCSPEML_CSS_PROPS_STRICT_SET.has(p)) return;
        // Microsoft Outlook-only properties (mso-table-lspace, mso-line-
        // height-rule, …) are required for Outlook rendering — allowed at
        // BOTH levels. Remove this line to reject them in strict mode.
        if (/^mso-/.test(p)) return;
    } else {
        if (CCSPEML_CSS_PROPS_NORMAL_SET.has(p)) return;
        if (/^mso-/.test(p)) return;           // Outlook-only properties
        if (/^--/.test(p)) return;              // CSS custom properties — REMOVE to be stricter
        if (/^-(?:webkit|moz|ms|o)-/.test(p)) return; // vendor prefixes — REMOVE to be stricter
    }
    /* v8.5 WORDING: user-facing issue text talks ONLY about what email
     * clients like Gmail / Outlook accept and how the email will look —
     * it never mentions the internal allowlist or the active
     * validation level. */
    issues.push(where + ': the CSS property "' + prop + '" is not accepted by email clients like Gmail and Outlook — it can be dropped and make the email look dull. Please remove or replace it.');
}

// data: URIs inside CSS (background:url(data:…)) — images only, normal mode only.
function ccspemlCheckCssDataUris(css, mode, where) {
    const issues = [];
    const re = /data:[^\s;'")]*/gi;
    let m;
    while ((m = re.exec(css))) {
        if (mode !== 'normal' || !CCSPEML_DATA_URI_IMAGES.test(m[0])) {
            issues.push(where + ': data: URLs in CSS are not accepted by email clients like Gmail and Outlook — please use the image\'s normal https:// address instead.');
            break;
        }
    }
    return issues;
}

// Validate a chunk of CSS (inline style attribute or <style> block).
function ccspemlValidateCss(css, mode, where) {
    const issues = [];
    const text = String(css || '');
    if (!text.trim()) return issues;

    // 1) always-blocked constructs (both modes)
    for (let i = 0; i < CCSPEML_CSS_BLOCKED.length; i++) {
        if (CCSPEML_CSS_BLOCKED[i].pattern.test(text)) {
            issues.push(where + ': ' + CCSPEML_CSS_BLOCKED[i].label + ' — arbitrary code is not allowed');
        }
    }
    // 2) always-blocked property VALUES (both modes)
    for (let i = 0; i < CCSPEML_CSS_BLOCKED_VALUES.length; i++) {
        if (CCSPEML_CSS_BLOCKED_VALUES[i].pattern.test(text)) {
            issues.push(where + ': ' + CCSPEML_CSS_BLOCKED_VALUES[i].label);
        }
    }
    // 3) data: URIs
    ccspemlCheckCssDataUris(text, mode, where).forEach(function (i) { issues.push(i); });
    // 4) property allowlist
    const declarations = ccspemlExtractCssDeclarations(text);
    const parts = declarations.split(';');
    for (let i = 0; i < parts.length; i++) {
        const m = parts[i].match(/^\s*(-{0,2}[a-zA-Z][a-zA-Z-]*)\s*:/);
        if (!m) continue; // selector fragments / base64 payloads / comments — not declarations
        ccspemlCheckCssProperty(m[1], mode, where, issues);
    }
    return issues;
}

// <meta> is only allowed in a few safe forms (normal mode only).
function ccspemlValidateMetaElement(el) {
    const httpEquiv = String(el.getAttribute('http-equiv') || '').toLowerCase();
    const name = String(el.getAttribute('name') || '').toLowerCase();
    if (el.hasAttribute('charset')) return null;                       // <meta charset="utf-8">
    if (name === 'viewport') return null;                              // <meta name="viewport" …>
    if (httpEquiv === 'content-type' || httpEquiv === 'x-ua-compatible') return null;
    if (httpEquiv === 'refresh') return '<meta http-equiv="refresh"> (auto-redirect) is not allowed in email content';
    return '<meta> is only allowed with charset / viewport / Content-Type in email content';
}

/* ----------------------------------------------------------------
 * THE VALIDATOR
 *
 * ccspemlValidateEmailHtml(html, mode)
 *   mode: 'normal' (default) or 'strict'
 *   returns { ok, empty, mode, issues:[…], total }
 *
 *   ok === true  → content is email-safe: the caller may emit it,
 *                  save it, preview it, send it.
 *   ok === false → arbitrary code / unsafe markup found: nothing may
 *                  be emitted, saved, previewed or sent; show the
 *                  issues to the user instead.
 * ---------------------------------------------------------------- */
function ccspemlValidateEmailHtml(html, mode) {
    const m = (mode === 'strict') ? 'strict' : 'normal';
    const issues = [];
    const source = String(html == null ? '' : html);
    if (!source.trim()) return { ok: true, empty: true, mode: m, issues: [], total: 0 };

    // (1) RAW SIGNATURE SCAN — catches arbitrary code even when it is
    // obfuscated in a way the HTML parser would normalize away.
    for (let i = 0; i < CCSPEML_BLOCKED_CODE_PATTERNS.length; i++) {
        const rule = CCSPEML_BLOCKED_CODE_PATTERNS[i];
        if (rule.pattern.test(source)) {
            issues.push('Arbitrary code is not allowed — ' + rule.label + ' detected (near character ' + ccspemlFirstIndexOf(source, rule.pattern) + '). Only email-safe HTML & CSS can be used, like Gmail / Outlook permit.');
        }
    }

    // (2) PARSE + WALK — every element and attribute must be inside the
    // allowlist for the active level.
    let doc;
    try {
        doc = new DOMParser().parseFromString(source, 'text/html');
    } catch (e) {
        return { ok: false, empty: false, mode: m, issues: ['Content could not be parsed as HTML.'], total: 1 };
    }

    const allowed = (m === 'strict') ? CCSPEML_TAGS_STRICT_SET : CCSPEML_TAGS_NORMAL_SET;
    const seen = Object.create(null); // dedupe identical messages
    const push = function (msg) {
        if (!seen[msg]) { seen[msg] = true; issues.push(msg); }
    };

    Array.from(doc.querySelectorAll('*')).forEach(function (el) {
        const tag = el.tagName.toLowerCase();

        // -- tag check ------------------------------------------------
        if (Object.prototype.hasOwnProperty.call(CCSPEML_TAGS_NEVER_ALLOWED, tag)) {
            push('Arbitrary code is not allowed — ' + CCSPEML_TAGS_NEVER_ALLOWED[tag] + '.');
            return; // no point checking attributes on a rejected element
        }
        if (!allowed.has(tag)) {
            push('<' + tag + '> is not accepted by email clients like Gmail and Outlook — it can be stripped out and make the email look broken. Please replace it with the table-based HTML that email templates use.');
            return;
        }

        // -- attribute checks ------------------------------------------
        Array.from(el.attributes).forEach(function (attr) {
            const name = attr.name.toLowerCase();
            const value = attr.value || '';

            // event handlers (onclick, onerror, onload, …) = JavaScript
            if (/^on/i.test(name)) {
                push('Arbitrary code is not allowed — the event handler attribute "' + attr.name + '=" is JavaScript and is never allowed in email content.');
                return;
            }
            if (!ccspemlIsAttrAllowed(name, tag, m)) {
                push('The "' + attr.name + '" attribute on <' + tag + '> is not accepted by email clients like Gmail and Outlook — please remove it.');
                return;
            }
            // URL scheme check on every URL-carrying attribute
            if (CCSPEML_URL_ATTRS.indexOf(name) !== -1) {
                if (name === 'srcset') {
                    // srcset holds a comma-separated URL list
                    const urls = String(value).split(',').map(function (s) { return s.trim().split(/\s+/)[0]; }).filter(Boolean);
                    for (let u = 0; u < urls.length; u++) {
                        if (!ccspemlIsUrlAllowed(urls[u], m)) {
                            push('The image link in "srcset" is not accepted by email clients like Gmail and Outlook — only ' + ccspemlSchemeList(m) + ' links work in email.');
                            break;
                        }
                    }
                } else if (!ccspemlIsUrlAllowed(value, m)) {
                    push('The link in "' + attr.name + '" is not accepted by email clients like Gmail and Outlook — javascript:, vbscript: and similar links are blocked for safety. Only ' + ccspemlSchemeList(m) + ' links work in email.');
                }
            }
            // inline style CSS check
            if (name === 'style') {
                ccspemlValidateCss(value, m, 'Inline style on <' + tag + '>').forEach(push);
            }
        });

        // -- element-specific checks ------------------------------------
        if (tag === 'style') {
            ccspemlValidateCss(el.textContent, m, '<style> block').forEach(push);
        }
        if (tag === 'meta') {
            const metaIssue = ccspemlValidateMetaElement(el);
            if (metaIssue) push(metaIssue);
        }
    });

    // (3) COMMENT SCAN — conditional comments can execute in old
    // clients, so script/PHP inside comments is rejected as well.
    try {
        const walker = doc.createTreeWalker(doc, NodeFilter.SHOW_COMMENT, null);
        const commentRe = /<\s*script\b|<\?php|<%[@=]/i;
        while (walker.nextNode()) {
            if (commentRe.test(walker.currentNode.nodeValue || '')) {
                push('Arbitrary code is not allowed — script / PHP found inside an HTML comment (conditional comments can execute in old clients).');
                break;
            }
        }
    } catch (e) { /* comment walking is best-effort */ }

    const capped = issues.slice(0, CCSPEML_MAX_ISSUES);
    return { ok: capped.length === 0, empty: false, mode: m, issues: capped, total: issues.length };
}

/* ----------------------------------------------------------------
 * THE SANITIZER (defense in depth — used by the preview popup)
 *
 * Rebuilds the markup through the SAME allowlists, so the preview
 * renders ONLY allowlisted tags/attributes/schemes even if some edge
 * case ever slipped past ccspemlValidateEmailHtml. Comments and
 * disallowed nodes are dropped, event handlers are never copied.
 * ---------------------------------------------------------------- */
function ccspemlSanitizeEmailHtml(html, mode) {
    const m = (mode === 'strict') ? 'strict' : 'normal';
    let doc;
    try {
        doc = new DOMParser().parseFromString(String(html == null ? '' : html), 'text/html');
    } catch (e) {
        return '';
    }

    const allowed = (m === 'strict') ? CCSPEML_TAGS_STRICT_SET : CCSPEML_TAGS_NORMAL_SET;
    const cssIsSafe = function (css) {
        for (let i = 0; i < CCSPEML_CSS_BLOCKED.length; i++) {
            if (CCSPEML_CSS_BLOCKED[i].pattern.test(css)) return false;
        }
        for (let i = 0; i < CCSPEML_CSS_BLOCKED_VALUES.length; i++) {
            if (CCSPEML_CSS_BLOCKED_VALUES[i].pattern.test(css)) return false;
        }
        return true;
    };

    const out = document.implementation.createHTMLDocument('ccspeml-sanitize');
    const wrap = out.createElement('div');

    const walk = function (srcNode, target) {
        Array.from(srcNode.childNodes).forEach(function (child) {
            if (child.nodeType === 3) { // text node — always safe, serialized escaped
                target.appendChild(out.createTextNode(child.nodeValue));
                return;
            }
            if (child.nodeType !== 1) return; // comments / processing instructions → dropped

            const tag = child.tagName.toLowerCase();

            // <style> blocks: kept only when their CSS passes the checks
            if (tag === 'style') {
                if (cssIsSafe(child.textContent || '')) {
                    const s = out.createElement('style');
                    s.textContent = child.textContent || '';
                    target.appendChild(s);
                }
                return;
            }

            if (Object.prototype.hasOwnProperty.call(CCSPEML_TAGS_NEVER_ALLOWED, tag)) return; // dropped
            if (!allowed.has(tag)) return; // dropped

            let el;
            try { el = out.createElement(tag); } catch (e) { return; }

            Array.from(child.attributes).forEach(function (attr) {
                const name = attr.name.toLowerCase();
                if (/^on/i.test(name)) return; // never copy event handlers
                if (!ccspemlIsAttrAllowed(name, tag, m)) return;
                if (CCSPEML_URL_ATTRS.indexOf(name) !== -1 && !ccspemlIsUrlAllowed(attr.value, m)) return;
                if (name === 'style' && !cssIsSafe(attr.value)) return;
                try { el.setAttribute(attr.name, attr.value); } catch (e) { /* skip bad attr */ }
            });

            target.appendChild(el);
            walk(child, el);
        });
    };

    walk(doc.body, wrap);

    // <style> blocks that live in <head> (full-document templates)
    let headStyles = '';
    Array.from(doc.head.querySelectorAll('style')).forEach(function (s) {
        if (cssIsSafe(s.textContent || '')) {
            headStyles += '<style>' + s.textContent + '</style>';
        }
    });

    return headStyles + wrap.innerHTML;
}


export default ({
    name: 'EmailEditorPane',
    components: {},
    template: `
        <div class="editor-right-column">
            <!-- Editor Top Toolbar -->
            <div class="editor-toolbar-bar">
                <div class="toolbar-tabs">
                    <!-- v8.5: the editor tab switcher (WordPress / HTML) and the
                         raw HTML input have been REMOVED entirely — the WordPress
                         editor below is the only editing surface. That is exactly
                         what the WordPress.org review asked for: "remove arbitrary
                         code insertion from your plugin". Its content (v8.7:
                         Visual mode ONLY — the WordPress Text tab is gone too)
                         still runs through the email validation gate on every
                         keystroke, save and preview. -->

                    <!-- v8.6: the Normal / Strict validation-level buttons that
                         used to sit here were REMOVED — a per-email switch
                         could contradict the intended compatibility level.
                         The level is now fixed exactly once, in code: see the
                         CCSPEML_VALIDATION_MODE constant at the very top of
                         this file. The banner below still shows which level
                         is active ("Compatibility: Normal / Strict"), and the
                         Save button only enables while the content passes
                         THAT fixed level. -->
                </div>

                <div class="toolbar-inserts">
                    <!-- AI Writer Button -->
                    <!-- v8.3: AI Writer is a Pro feature. The button is always
                         shown beside the Shortcodes button so users can
                         discover it; on the Free build (or Pro build without a
                         valid license) it is marked "Pro" and clicking it
                         opens the modal with the CcspemlAiWriterFallback
                         upgrade card instead of the real AIWriter (whose JS is
                         never imported while access is missing). On an active
                         Pro build the button works normally and the AIWriter
                         component is fetched on demand via dynamic import(). -->
                    <el-button size="small" plain class="ccspeml_aiwriter-btn" :class="{ 'is-gated': aiWriterIsGated }" @click="openAiWriter">
                        <i class="fas fa-robot"></i> AI Writer
                        <span v-if="aiWriterIsGated" class="ccspeml_aiwriter-pro-badge">Pro</span>
                    </el-button>

                    <!-- Shortcodes Popover -->
                    <el-popover placement="bottom" :width="500" trigger="click">
                        <template #reference>
                            <el-button size="small" plain>
                                <i class="fas fa-code"></i> Shortcodes
                            </el-button>
                        </template>

                        <div class="ccspemledit_shortcode_popover">
                            <div class="ccspemledit_shortcode_groups">
                                <div
                                    v-for="(group, gIndex) in shortcodes"
                                    :key="gIndex"
                                    class="ccspemledit_group_label"
                                    :class="{ 'ccspemledit_active': activeGroup === gIndex }"
                                    @click="activeGroup = gIndex"
                                >
                                    {{ group.label }}
                                </div>
                                <div class="ccspemledit_learn_more">
                                    <el-button type="primary" link size="small">Learn More</el-button>
                                </div>
                            </div>
                            <div class="ccspemledit_shortcode_items">
                                <el-input v-model="shortcodeSearch" size="small" placeholder="Search shortcodes..." clearable class="ccspemledit_shortcode_search">
                                    <template #prefix><i class="fas fa-search"></i></template>
                                </el-input>
                                <div class="ccspemledit_items_list">
                                    <div v-for="(item, index) in filteredShortcodes" :key="index" class="ccspemledit_shortcode_item">
                                        <div class="ccspemledit_shortcode_content">
                                            <div class="ccspemledit_shortcode_key">{{ item.key }}</div>
                                            <div class="ccspemledit_shortcode_value">{{ item.value }}</div>
                                        </div>
                                        <el-button type="primary" circle size="small" @click="copyToClipboard(item.value, item.key)" class="ccspemledit_copy_btn" title="Copy shortcode to clipboard">
                                            <i class="fas fa-copy"></i>
                                        </el-button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </el-popover>

                    <!-- Blocks Popover -->
                    <el-popover placement="bottom" :width="600" trigger="click" v-model:visible="blocksPopoverVisible">
                        <template #reference>
                            <el-button size="small" plain><i class="fas fa-cubes"></i> Blocks</el-button>
                        </template>
                        <div style="display: flex; height: 400px; gap: 0;">
                            <div style="width: 40%;  overflow-y: auto; padding: 12px 0; scrollbar-width: none;">
                                <div v-if="loadingBlocksCategories" style="text-align: center; padding: 20px;"><i class="fas fa-spinner fa-spin"></i> Loading...</div>
                                <div v-for="(category, cIdx) in blockCategories" :key="cIdx" style="padding: 0;">
                                    <div class="blocks-category-header" :class="{ active: activeBlockCategory === cIdx }" @click="activeBlockCategory = cIdx"
                                        style="padding: 10px 15px; cursor: pointer; font-weight: 500; font-size: 13px; background-color: #f8f9fa; border-left: 3px solid transparent; transition: all 0.2s;"
                                        :style="{ 'border-left-color': activeBlockCategory === cIdx ? '#409EFF' : 'transparent', 'background-color': activeBlockCategory === cIdx ? '#f0f6ff' : '#f8f9fa' }">
                                        {{ category.label }}
                                    </div>
                                </div>
                            </div>
                            <div style="width: 60%; overflow-y: auto; padding: 12px 15px;">
                                <div v-if="blockCategories.length === 0" style="text-align: center; padding: 20px; color: #999;">No categories available</div>
                                    <div v-else-if="blockCategories[activeBlockCategory]">
                                        <div style="margin-bottom:10px;font-size:12px;color:var(--cprtdb-text-muted);font-weight:500">SELECT SECTION</div>
                                        <div v-for="(section,sIdx) in blockCategories[activeBlockCategory].sections" :key="sIdx"
                                            @click="insertBlockSection(section)"
                                            style="padding:12px;background:transparent;border:1px solid var(--cprtdb-border);border-radius:var(--cprtdb-radius-sm);margin-bottom:8px;cursor:pointer;transition:var(--cprtdb-transition);display:flex;align-items:center;gap:10px"
                                            :style="{background: hoveredSection===sIdx ? 'var(--cprtdb-surface-hover)' : 'var(--cprtdb-surface)'}"
                                            @mouseenter="hoveredSection=sIdx" @mouseleave="hoveredSection=null">
                                            <span style="font-size:18px">{{section.icon}}</span>
                                            <span style="font-size:13px;font-weight:500;flex:1;color:var(--cprtdb-text-primary)">{{section.name}}</span>
                                            <i v-if="loadingBlockSection===section.value" class="fas fa-spinner fa-spin" style="color:var(--cprtdb-primary);font-size:12px"></i>
                                            <i v-else class="fas fa-arrow-right" style="color:var(--cprtdb-text-muted);font-size:12px"></i>
                                        </div>
                                    </div>
                            </div>
                        </div>
                    </el-popover>

                    <!-- Templates Popover -->
                    <el-popover placement="bottom" :width="600" trigger="click" v-model:visible="templatesPopoverVisible">
                        <template #reference>
                            <el-button size="small" plain><i class="fas fa-layer-group"></i> Templates</el-button>
                        </template>
                        <div style="display: flex; height: 400px; gap: 0;">
                            <div style="width: 40%;  overflow-y: auto; padding: 12px 0;">
                                <div v-if="loadingTemplatesCategories" style="text-align: center; padding: 20px;"><i class="fas fa-spinner fa-spin"></i> Loading...</div>
                                <div v-for="(category, cIdx) in templateCategories" :key="cIdx" style="padding: 0;">
                                    <div class="templates-category-header" :class="{ active: activeTemplateCategory === cIdx }" @click="activeTemplateCategory = cIdx"
                                        style="padding: 10px 15px; cursor: pointer; font-weight: 500; font-size: 13px; background-color: #f8f9fa; border-left: 3px solid transparent; transition: all 0.2s;"
                                        :style="{ 'border-left-color': activeTemplateCategory === cIdx ? '#409EFF' : 'transparent', 'background-color': activeTemplateCategory === cIdx ? '#f0f6ff' : '#f8f9fa' }">
                                        {{ category.label }}
                                    </div>
                                </div>
                            </div>
                            <div style="width: 60%; overflow-y: auto; padding: 12px 15px;">
                                <div v-if="templateCategories.length === 0" style="text-align: center; padding: 20px; color: #999;">No templates available</div>
                                <div v-else-if="templateCategories[activeTemplateCategory]">
                                    <div style="margin-bottom: 10px; font-size: 12px; color: #999; font-weight: 500;">SELECT TEMPLATE</div>
                                    <div v-for="(template, tIdx) in templateCategories[activeTemplateCategory].templates" :key="tIdx"
                                        @click="insertTemplate(template)"
                                        style="padding: 12px; background: var(--cprtdb-surface)!important; border: 1px solid var(--cprtdb-border); border-radius: 6px; margin-bottom: 8px; cursor: pointer; transition: all 0.2s; display: flex; align-items: center; gap: 10px;"
                                        @mouseenter="$event.target.style.borderColor = 'var(--cprtdb-primary)'; $event.target.style.boxShadow = '0 2px 8px var(--cprtdb-primary-light)'"
                                        @mouseleave="$event.target.style.borderColor = 'var(--cprtdb-border)'; $event.target.style.boxShadow = 'none'">

                                        <!-- Thumbnail Image -->
                                        <img
                                            v-if="template.thumbnail"
                                            :src="template.thumbnail"
                                            style="width: 28px; height: 28px; object-fit: cover; border-radius: 4px; flex-shrink: 0;"
                                            alt=""
                                        />
                                        <span v-else style="font-size: 18px;">📄</span>

                                        <div style="flex: 1;">
                                            <div style="font-size: 13px; font-weight: 500; color: var(--cprtdb-text-primary);"> {{ template.name }}</div>
                                            <div style="font-size: 11px; color: var(--cprtdb-text-muted); margin-top: 2px;">{{ template.description }}</div>
                                        </div>

                                        <i v-if="loadingTemplate === template.id" class="fas fa-spinner fa-spin" style="color: var(--cprtdb-primary); font-size: 12px;"></i>
                                        <i v-else class="fas fa-arrow-right" style="color: var(--cprtdb-text-muted); font-size: 12px;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </el-popover>

                    <!-- Block Configuration Modal -->
                    <el-dialog v-model="blockConfigModal" width="100%" :close-on-click-modal="false" :show-close="false" class="embedblock_modal" align-center style=" top: 5vh;">
                        <template #header="{ close }">
                            <div class="embedblock_header">
                                <div class="embedblock_header_left">
                                    <span class="embedblock_header_title">Configure: {{ selectedBlockType ? selectedBlockType.charAt(0).toUpperCase() + selectedBlockType.slice(1).replace(/_/g, ' ') : 'Block' }}</span>
                                </div>
                                <div class="embedblock_header_right">
                                    <span v-if="blockConfigData?.block_modal_config?.category" class="embedblock_badge">
                                        <i :class="blockConfigData.block_modal_config.category_fonta_icon" class="embedblock_badge_icon"></i>
                                        {{ blockConfigData.block_modal_config.category }}
                                    </span>
                                    <el-tooltip v-if="blockConfigData?.block_modal_config?.info" :content="blockConfigData.block_modal_config.info" placement="bottom" :show-after="300" effect="dark" popper-class="embedblock_info_tooltip">
                                        <i class="fas fa-info-circle embedblock_info_icon"></i>
                                    </el-tooltip>
                                    <button class="embedblock_close_btn" @click="close"><i class="fas fa-times"></i></button>
                                </div>
                            </div>
                        </template>
                        <div class="embedblock_body_wrapper">
                            <div class="embedblock_body_left">
                                <div v-if="loadingBlockConfig" class="embedblock_loader"><i class="fas fa-circle-notch fa-spin"></i><span>Loading configuration...</span></div>
                                <div v-else class="embedblock_body">
                                    <div class="embedblock_grid">
                                        <template v-for="(value, key) in blockConfigData" :key="key">
                                            <template v-if="!['type', 'block_modal_config'].includes(key)">
                                                <div :class="['embedblock_field', (isWideField(key, value) ? 'embedblock_field--full' : '')]">
                                                    <label class="embedblock_label">{{ key.replace(/_/g, ' ').replace(/\\b\\w/g, l => l.toUpperCase()) }}</label>
                                                    <div v-if="key.includes('color')" class="embedblock_color_wrapper">
                                                        <el-color-picker v-model="blockConfigData[key]" color-format="hex" show-alpha />
                                                        <el-input v-model="blockConfigData[key]" placeholder="#000000" class="embedblock_color_hex" />
                                                    </div>
                                                    <div v-else-if="isConfigurable(key) && Array.isArray(value) && (value.length === 0 || typeof value[0] !== 'object')" class="embedblock_array_list">
                                                        <div v-for="(item, idx) in value" :key="idx" class="embedblock_array_row">
                                                            <el-input v-model="blockConfigData[key][idx]" placeholder="Enter value" size="small" />
                                                            <el-button type="danger" circle size="small" @click="blockConfigData[key].splice(idx, 1)"><i class="fas fa-trash"></i></el-button>
                                                        </div>
                                                        <el-button type="primary" link size="small" class="embedblock_add_btn" @click="blockConfigData[key].push('')"><i class="fas fa-plus"></i> Add {{ key.replace(/_/g, ' ') }}</el-button>
                                                    </div>
                                                    <div v-else-if="isConfigurable(key) && Array.isArray(value)" class="embedblock_obj_list">
                                                        <div v-for="(item, idx) in value" :key="idx" class="embedblock_obj_card">
                                                            <div class="embedblock_obj_header">
                                                                <span class="embedblock_obj_index">#{{ idx + 1 }}</span>
                                                                <el-button type="danger" circle size="small" @click="blockConfigData[key].splice(idx, 1)"><i class="fas fa-trash"></i></el-button>
                                                            </div>
                                                            <div class="embedblock_obj_fields">
                                                                <div v-for="(subValue, subKey) in item" :key="subKey" class="embedblock_sub_field">
                                                                    <template v-if="Array.isArray(subValue)">
                                                                        <label class="embedblock_sub_label"><i class="fas fa-list"></i> {{ subKey.replace(/_/g, ' ') }}</label>
                                                                        <div class="embedblock_nested_array">
                                                                            <div v-for="(nestedItem, nIdx) in subValue" :key="nIdx" class="embedblock_nested_item">
                                                                                <div v-if="typeof nestedItem === 'object'" class="embedblock_nested_fields">
                                                                                    <div class="embedblock_nested_header">
                                                                                        <span class="embedblock_nested_index">Item {{ nIdx + 1 }}</span>
                                                                                        <el-button type="danger" circle size="small" @click="blockConfigData[key][idx][subKey].splice(nIdx, 1)"><i class="fas fa-trash"></i></el-button>
                                                                                    </div>
                                                                                    <div class="embedblock_nested_fields_grid">
                                                                                        <div v-for="(nestedSubValue, nestedSubKey) in nestedItem" :key="nestedSubKey" class="embedblock_nested_sub_field">
                                                                                            <label class="embedblock_nested_label">{{ nestedSubKey.replace(/_/g, ' ') }}</label>
                                                                                            <el-checkbox v-if="typeof nestedSubValue === 'boolean'" v-model="blockConfigData[key][idx][subKey][nIdx][nestedSubKey]" />
                                                                                            <el-input v-else v-model="blockConfigData[key][idx][subKey][nIdx][nestedSubKey]" size="small" :type="nestedSubKey.includes('description') ? 'textarea' : 'text'" :autosize="{ minRows: 1, maxRows: 2 }" />
                                                                                        </div>
                                                                                    </div>
                                                                                </div>
                                                                                <div v-else class="embedblock_nested_simple">
                                                                                    <el-input v-model="blockConfigData[key][idx][subKey][nIdx]" size="small" />
                                                                                    <el-button type="danger" circle size="small" @click="blockConfigData[key][idx][subKey].splice(nIdx, 1)"><i class="fas fa-trash"></i></el-button>
                                                                                </div>
                                                                            </div>
                                                                            <el-button type="primary" link size="small" class="embedblock_add_nested_btn" @click="addNestedArrayItem(key, idx, subKey, subValue)"><i class="fas fa-plus"></i> Add {{ subKey.replace(/_/g, ' ').slice(0, -1) }}</el-button>
                                                                        </div>
                                                                    </template>
                                                                    <template v-else>
                                                                        <label class="embedblock_sub_label">{{ subKey.replace(/_/g, ' ') }}</label>
                                                                        <el-input v-if="!subKey.includes('color') && typeof subValue !== 'boolean'" v-model="blockConfigData[key][idx][subKey]" size="small" :type="subKey.includes('description') ? 'textarea' : 'text'" :autosize="{ minRows: 1, maxRows: 2 }" />
                                                                        <el-checkbox v-else-if="typeof subValue === 'boolean'" v-model="blockConfigData[key][idx][subKey]" />
                                                                        <el-color-picker v-else v-model="blockConfigData[key][idx][subKey]" size="small" />
                                                                    </template>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <el-button type="primary" link size="small" class="embedblock_add_btn" @click="addConfigObject(key, value)"><i class="fas fa-plus"></i> Add {{ key.replace(/_/g, ' ').slice(0, -1) }}</el-button>
                                                    </div>
                                                    <div v-else-if="Array.isArray(value) && value.length > 0 && typeof value[0] === 'object'" class="embedblock_obj_list">
                                                        <div v-for="(item, idx) in value" :key="idx" class="embedblock_obj_card">
                                                            <div class="embedblock_obj_fields">
                                                                <div v-for="(subValue, subKey) in item" :key="subKey" class="embedblock_sub_field">
                                                                    <label class="embedblock_sub_label">{{ subKey.replace(/_/g, ' ') }}</label>
                                                                    <el-input v-if="!subKey.includes('color')" v-model="blockConfigData[key][idx][subKey]" size="small" :type="subKey.includes('description') ? 'textarea' : 'text'" :autosize="{ minRows: 1, maxRows: 2 }" />
                                                                    <el-color-picker v-else v-model="blockConfigData[key][idx][subKey]" size="small" />
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div v-else-if="Array.isArray(value)" class="embedblock_array_list">
                                                        <div v-for="(item, idx) in value" :key="idx" class="embedblock_array_row"><el-input v-model="blockConfigData[key][idx]" size="small" /></div>
                                                    </div>
                                                    <el-input-number v-else-if="key.includes('percentage') || key === 'price'" v-model="blockConfigData[key]" :min="0" controls-position="right" size="small" />
                                                    <el-input v-else-if="key.includes('description') || key.includes('content') || key.includes('message') || key === 'quote_text'" v-model="blockConfigData[key]" type="textarea" :autosize="{ minRows: 2, maxRows: 4 }" size="small" />
                                                    <el-input v-else v-model="blockConfigData[key]" size="small" clearable />
                                                </div>
                                            </template>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            <div class="embedblock_body_right">
                                <div class="embedblock_preview_header">
                                    <span class="embedblock_preview_title">Preview</span>
                                    <el-button link :loading="loadingPreview" @click="refreshBlockPreview" title="Refresh preview" class="embedblock_refresh_btn"><i class="fas fa-sync-alt"></i> Refresh</el-button>
                                </div>
                                <div class="embedblock_preview_container">
                                    <div v-if="loadingPreview" class="embedblock_preview_loading"><i class="fas fa-spinner fa-spin"></i><span>Generating preview...</span></div>
                                    <iframe v-else :key="previewUpdateKey" class="embedblock_preview_frame" :srcdoc="blockPreviewHtml" title="Block Preview" sandbox=""></iframe>
                                </div>
                            </div>
                        </div>
                        <template #footer>
                            <div class="embedblock_footer">
                                <el-button size="default" @click="blockConfigModal = false">Cancel</el-button>
                                <el-button type="primary" size="default" @click="confirmBlockInsert" :loading="loadingBlockSection"><i class="fas fa-check" style="margin-right: 0.5em;"></i> Insert Block</el-button>
                            </div>
                        </template>
                    </el-dialog>

                    <!-- Send Test Email Popover -->
                    <el-popover placement="bottom" :width="350" trigger="click" v-model:visible="testEmailPopoverVisible">
                        <template #reference>
                            <el-button size="small" plain><i class="fas fa-envelope"></i> Test Email</el-button>
                        </template>
                        <div style="padding: 15px;">
                            <div style="margin-bottom: 15px;">
                                <label style="display: block; margin-bottom: 8px; font-size: 13px; font-weight: 500;">Send test email to:</label>
                                <el-input v-model="testEmailAddress" placeholder="Enter email address" type="email" size="small" clearable />
                            </div>
                            <div style="display: flex; gap: 8px; justify-content: flex-end;">
                                <el-button size="small" @click="testEmailPopoverVisible = false">Cancel</el-button>
                                <el-button type="primary" size="small" @click="sendTestEmail" :loading="sendingTestEmail" :disabled="!testEmailAddress || sendingTestEmail">{{ sendingTestEmail ? 'Sending...' : 'Send Test' }}</el-button>
                            </div>
                        </div>
                    </el-popover>

                    <!-- Preview Button -->
                    <el-button size="small" plain @click="previewEditorContent"><i class="fas fa-eye"></i> Preview</el-button>

                    <!-- v8.4 SECURITY: Save Button (beside the Preview button).
                         The button is DISABLED while the content fails the email
                         HTML allowlist validation ("arbitrary code is not
                         allowed") or while the content is empty. It only enables
                         (and only passes the email content into the parent
                         prop / 'save' emit) once validation PASSES. -->
                    <el-button size="small" type="primary" class="ccspemledit_save-btn" :disabled="!canSave" :title="saveButtonTitle" @click="handleSaveClick">
                        <i class="fas fa-save"></i> Save
                    </el-button>
                </div>
            </div>

            <!-- v8.4 SECURITY: live validation status banner.
                 • invalid  → red banner with the exact issues; Save stays disabled
                 • valid    → green "email-safe" strip
                 • empty    → hidden (nothing to validate yet) -->
            <div v-if="validationBannerVisible" class="ccspemledit_validation_banner" :class="'ccspemledit_validation_banner--' + validationBanner.kind" role="status">
                <i class="fas" :class="validationBanner.icon"></i>
                <div class="ccspemledit_validation_banner_body">
                    <div class="ccspemledit_validation_banner_title">{{ validationBanner.title }}</div>
                    <ul v-if="validationIssues.length" class="ccspemledit_validation_banner_list">
                        <li v-for="(issue, vIdx) in validationIssues.slice(0, 4)" :key="vIdx">{{ issue }}</li>
                    </ul>
                    <div v-if="validationIssues.length > 4" class="ccspemledit_validation_banner_more">+ {{ validationIssues.length - 4 }} more issue(s)…</div>
                </div>
                <span class="ccspemledit_validation_banner_mode">{{ activeValidationMode === 'strict' ? 'Compatibility: Strict' : 'Compatibility: Normal' }}</span>
            </div>

            <!-- ========== WordPress Classic Editor (v8.5: the ONLY editor — the raw HTML tab was removed; v8.7: Visual mode ONLY — the Text tab was removed) ========== -->
            <div class="editor-content-wrapper wordpress-mode">
                <div :id="wpWrapId" class="wp-core-ui wp-editor-wrap tmce-active">
                    <!-- Editor Tools: Media Buttons only -->
                    <!-- v8.7 SECURITY: the Visual / Text editor TABS were
                         REMOVED. The Text tab was a raw-code surface where a
                         user could enter arbitrary CSS / JS / markup directly.
                         The editor now runs in Visual (TinyMCE) mode ONLY:
                         the wrap below is hard-coded to tmce-active, quicktags
                         are never initialized, and the backing textarea is
                         readonly + hidden. -->
                    <div :id="wpEditorToolsId" class="wp-editor-tools hide-if-no-js">
                        <div :id="wpMediaButtonsId" class="wp-media-buttons">
                            <button type="button" class="button insert-media add_media" :data-editor="editorId" @click="openMediaUploader">
                                <span class="wp-media-buttons-icon"></span> Add Media
                            </button>
                        </div>
                    </div>
                    <!-- Editor Container -->
                    <!-- v8.7: the quicktags-toolbar div is GONE (quicktags are
                         never initialized — see the wp.editor.initialize
                         config below) and the raw textarea is readonly.
                         TinyMCE still boots from its value and writes back via
                         editor.save(), but it can never be typed into
                         directly — there is no user-facing code view. -->
                    <div :id="wpEditorContainerId" class="wp-editor-container">
                        <textarea :id="editorId" class="wp-editor-area" :name="editorId" rows="15" readonly></textarea>
                    </div>
                </div>
                <!-- Fallback if WP editor scripts are missing -->
                <div v-if="wpEditorMissing" style="padding: 15px; background: #fff3cd; border: 1px solid #ffc107; border-radius: 4px; margin-top: 10px;">
                    <p style="margin: 0 0 8px; font-weight: 600; color: #856404;"><i class="fas fa-exclamation-triangle"></i> WordPress editor scripts not loaded</p>
                    <p style="margin: 0; font-size: 13px; color: #856404;">Please ensure <code>wp_enqueue_editor()</code> and <code>wp_enqueue_media()</code> are called on this page.</p>
                </div>
            </div>

            <!-- v8.5: the raw HTML editor tab (a free-form "paste any code"
                 textarea) used to live here. It has been REMOVED entirely —
                 the WordPress editor above is the only way to edit the email,
                 and everything typed, pasted or inserted there runs through
                 the email validation gate (v8.7: Visual mode ONLY — the
                 WordPress Text tab and quicktags are gone too) before it can
                 reach the modelValue prop or the Save button. -->


                <!-- AI Writer modal -->
                <!-- v8.3: The dialog is reused for both the real AIWriter
                     (active Pro build — dynamically imported on first open)
                     and the CcspemlAiWriterFallback upgrade card (gated on
                     the Free build OR a Pro build without a valid license).
                     When gated, the AIWriter JS is never imported; the
                     fallback card renders in its place inside the same modal. -->
                <el-dialog
                    v-model="aiWriterDialogVisible"
                    title="AI Writer"
                    width="92vw"
                    top="4vh"
                    destroy-on-close
                    :class="aiWriterIsGated ? 'ccsp_aiwriter_modal ccsp_aiwriter_modal--gated' : 'ccsp_aiwriter_modal'"
                >
                    <component
                        :is="aiWriterComponent"
                        v-if="aiWriterComponent"
                        :contextKey="'campaign-email-editor-' + editorId"
                        :title="'AI Writer'"
                        :selectedText="getEditorSelectionText()"
                        :initialContent="contentModel"
                        :apiConfig="aiWriterApiConfig"
                    />
                </el-dialog>



        </div>
    `,

    props: {
        modelValue: {
            type: String,
            default: ''
        },
        editorId: {
            type: String,
            default: 'ccsp_email_editor'
        },
        editorHeight: {
            type: Number,
            default: 520
        },
        dataAttributeName: {
            type: String,
            default: 'editor-content'
        },
        instanceId: {
            type: String,
            default: () => 'editor-' + Math.random().toString(36).substr(2, 9)
        },
        // (v8.6: the `validationMode` prop is GONE together with the
        // Normal / Strict toolbar buttons. The level is fixed in code —
        // the CCSPEML_VALIDATION_MODE constant at the top of this file —
        // so there is exactly ONE source of truth and nothing a parent
        // component or a user can contradict mid-edit. If a parent still
        // binds :validation-mode, Vue simply ignores it.)
        keepGlobalHeader: {
            type: Boolean,
            default: false
        },
        keepGlobalFooter: {
            type: Boolean,
            default: false
        },
        shortcodes: {
            type: Array,
            default: () => [
                { label: 'Subscriber Info', items: [
                    { key: 'Email', value: '{{subscriber_email}}' },{ key: 'First Name', value: '{{subscriber_first_name}}' },
                    { key: 'Last Name', value: '{{subscriber_last_name}}' },{ key: 'Full Name', value: '{{subscriber_full_name}}' },
                    { key: 'Name', value: '{{subscriber_name}}' },{ key: 'Phone', value: '{{subscriber_phone}}' },
                    { key: 'Prefix (Mr./Ms.)', value: '{{subscriber_prefix}}' },{ key: 'Status', value: '{{subscriber_status}}' },
                    { key: 'Contact Type', value: '{{subscriber_contact_type}}' },{ key: 'Subscriber ID', value: '{{subscriber_id}}' },
                    { key: 'Unique ID', value: '{{subscriber_unique_id}}' }
                ]},
                { label: 'Address Info', items: [
                    { key: 'Address Line 1', value: '{{subscriber_address_line_1}}' },{ key: 'Address Line 2', value: '{{subscriber_address_line_2}}' },
                    { key: 'City', value: '{{subscriber_city}}' },{ key: 'State/Province', value: '{{subscriber_state}}' },
                    { key: 'Postal Code', value: '{{subscriber_postal_code}}' },{ key: 'Country', value: '{{subscriber_country}}' },
                    { key: 'Timezone', value: '{{subscriber_timezone}}' },{ key: 'Latitude', value: '{{subscriber_latitude}}' },
                    { key: 'Longitude', value: '{{subscriber_longitude}}' },{ key: 'Full Address', value: '{{subscriber_full_address}}' }
                ]},
                { label: 'Personal Details', items: [
                    { key: 'Date of Birth', value: '{{subscriber_date_of_birth}}' },{ key: 'Age Group', value: '{{subscriber_age_group}}' },
                    { key: 'Avatar URL', value: '{{subscriber_avatar_url}}' },{ key: 'Avatar Image HTML', value: '{{subscriber_avatar_img}}' },
                    { key: 'Life Time Value', value: '{{subscriber_life_time_value}}' },{ key: 'Total Points', value: '{{subscriber_total_points}}' }
                ]},
                { label: 'Subscription Dates', items: [
                    { key: 'Subscribed Date', value: '{{subscriber_subscribed_date}}' },{ key: 'Subscribed Time', value: '{{subscriber_subscribed_time}}' },
                    { key: 'Subscribed DateTime', value: '{{subscriber_subscribed_datetime}}' },{ key: 'Confirmed Date', value: '{{subscriber_confirmed_date}}' },
                    { key: 'Confirmed Time', value: '{{subscriber_confirmed_time}}' },{ key: 'Unsubscribed Date', value: '{{subscriber_unsubscribed_date}}' },
                    { key: 'Days Subscribed', value: '{{subscriber_days_subscribed}}' },{ key: 'Subscription Duration', value: '{{subscriber_subscription_duration}}' }
                ]},
                { label: 'Activity Tracking', items: [
                    { key: 'Last Activity Date', value: '{{subscriber_last_activity_date}}' },{ key: 'Last Activity Time', value: '{{subscriber_last_activity_time}}' },
                    { key: 'Last Activity Type', value: '{{subscriber_last_activity}}' },{ key: 'Days Since Activity', value: '{{subscriber_days_since_activity}}' },
                    { key: 'Engagement Level', value: '{{subscriber_engagement_level}}' }
                ]},
                { label: 'Source Information', items: [
                    { key: 'IP Address', value: '{{subscriber_ip_address}}' },{ key: 'Referrer URL', value: '{{subscriber_referrer}}' },
                    { key: 'Referrer Domain', value: '{{subscriber_referrer_domain}}' },{ key: 'User Agent', value: '{{subscriber_user_agent}}' }
                ]},
                { label: 'Engagement Status', items: [
                    { key: 'Is Active (yes/no)', value: '{{is_active}}' },{ key: 'Is Pending (yes/no)', value: '{{is_pending}}' },
                    { key: 'Is Unsubscribed (yes/no)', value: '{{is_unsubscribed}}' },{ key: 'Is Bounced (yes/no)', value: '{{is_bounced}}' },
                    { key: 'Is Complained (yes/no)', value: '{{is_complained}}' }
                ]},
                { label: 'Lists & Tags', items: [
                    { key: 'All Lists', value: '{{subscriber_lists}}' },{ key: 'List Count', value: '{{subscriber_list_count}}' },
                    { key: 'First List', value: '{{first_list}}' },{ key: 'Last List', value: '{{last_list}}' },
                    { key: 'All Tags', value: '{{subscriber_tags}}' },{ key: 'Tag Count', value: '{{subscriber_tag_count}}' },
                    { key: 'First Tag', value: '{{first_tag}}' },{ key: 'Last Tag', value: '{{last_tag}}' },
                    { key: 'All Segments', value: '{{subscriber_segments}}' },{ key: 'Segment Count', value: '{{subscriber_segment_count}}' }
                ]},
                { label: 'Current Date & Time', items: [
                    { key: 'Current Date', value: '{{current_date}}' },{ key: 'Current Time', value: '{{current_time}}' },
                    { key: 'Current DateTime', value: '{{current_datetime}}' },{ key: 'Current Year', value: '{{current_year}}' },
                    { key: 'Current Month (number)', value: '{{current_month}}' },{ key: 'Current Month (name)', value: '{{current_month_name}}' },
                    { key: 'Current Month (short)', value: '{{current_month_short}}' },{ key: 'Current Day (date)', value: '{{current_day}}' },
                    { key: 'Current Day (name)', value: '{{current_day_name}}' },{ key: 'Current Day (short)', value: '{{current_day_short}}' },
                    { key: 'Current Week Number', value: '{{current_week}}' },{ key: 'Current Quarter', value: '{{current_quarter}}' }
                ]},
                { label: 'Future Dates (+ days)', items: [
                    { key: 'Tomorrow (+1 day)', value: '{{tomorrow}}' },{ key: '+1 Day', value: '{{date_plus_1}}' },
                    { key: '+2 Days', value: '{{date_plus_2}}' },{ key: '+3 Days', value: '{{date_plus_3}}' },
                    { key: '+5 Days', value: '{{date_plus_5}}' },{ key: '+7 Days (1 week)', value: '{{date_plus_7}}' },
                    { key: '+14 Days (2 weeks)', value: '{{date_plus_14}}' },{ key: '+30 Days (1 month)', value: '{{date_plus_30}}' },
                    { key: '+60 Days (2 months)', value: '{{date_plus_60}}' },{ key: '+90 Days (3 months)', value: '{{date_plus_90}}' },
                    { key: '+6 Months', value: '{{date_plus_6m}}' },{ key: '+1 Year', value: '{{date_plus_1y}}' }
                ]},
                { label: 'Past Dates (- days)', items: [
                    { key: '-1 Day', value: '{{date_minus_1}}' },{ key: '-7 Days (1 week ago)', value: '{{date_minus_7}}' },
                    { key: '-30 Days (1 month ago)', value: '{{date_minus_30}}' },{ key: '-90 Days (3 months ago)', value: '{{date_minus_90}}' }
                ]},
                { label: 'Future Times (+ hours)', items: [
                    { key: '+1 Hour', value: '{{time_plus_1h}}' },{ key: '+2 Hours', value: '{{time_plus_2h}}' },
                    { key: '+24 Hours (1 day)', value: '{{time_plus_24h}}' }
                ]},
                { label: 'Special Dates', items: [
                    { key: 'Next Week', value: '{{next_week}}' },{ key: 'Next Month', value: '{{next_month}}' },
                    { key: 'Next Year', value: '{{next_year}}' },{ key: 'Last Week', value: '{{last_week}}' },
                    { key: 'Last Month', value: '{{last_month}}' },{ key: 'End of Month', value: '{{month_end}}' },
                    { key: 'Start of Next Month', value: '{{next_month_start}}' }
                ]},
                { label: 'Holidays & Seasons', items: [
                    { key: 'Christmas (Dec 25)', value: '{{christmas}}' },{ key: 'New Year (Jan 1)', value: '{{new_year}}' },
                    { key: 'Easter Sunday', value: '{{easter}}' },{ key: 'Thanksgiving (US)', value: '{{thanksgiving}}' }
                ]},
                { label: 'Countdown Timers', items: [
                    { key: 'Days until Month End', value: '{{days_until_month_end}}' },{ key: 'Days until Year End', value: '{{days_until_year_end}}' },
                    { key: 'Days until Next Month', value: '{{days_until_next_month}}' }
                ]},
                { label: 'Site & Company', items: [
                    { key: 'Site Name', value: '{{site_name}}' },{ key: 'Site Title', value: '{{site_title}}' },
                    { key: 'Site URL', value: '{{site_url}}' },{ key: 'Site Home URL', value: '{{site_home}}' },
                    { key: 'Site Description', value: '{{site_description}}' },{ key: 'Site Tagline', value: '{{site_tagline}}' },
                    { key: 'Site Language', value: '{{site_language}}' },{ key: 'Admin Email', value: '{{admin_email}}' },
                    { key: 'WordPress Version', value: '{{wordpress_version}}' },{ key: 'WordPress Charset', value: '{{wordpress_charset}}' }
                ]},
                { label: 'Company Details', items: [
                    { key: 'Company Name', value: '{{company_name}}' },{ key: 'Company Address', value: '{{company_address}}' },
                    { key: 'Company Phone', value: '{{company_phone}}' },{ key: 'Company Website', value: '{{company_website}}' },
                    { key: 'Company Email', value: '{{company_email}}' },{ key: 'Company Tax ID', value: '{{company_tax_id}}' }
                ]},
                { label: 'Action Links', items: [
                    { key: 'Unsubscribe Link', value: '{{unsubscribe_link}}' },{ key: 'Manage Preferences Link', value: '{{manage_preferences_link}}' },
                    { key: 'View in Browser Link', value: '{{view_in_browser}}' },{ key: 'Double Opt-in Email Confirmation Link', value: '{{double_optin_emailconfirmation_link}}' }
                ]},
                { label: 'Random Values', items: [
                    { key: 'Random Number (1-999)', value: '{{random_number}}' },{ key: 'Random Code (6 chars)', value: '{{random_code}}' },
                    { key: 'Random Code (12 chars)', value: '{{random_code_12}}' }
                ]}
            ]
        }
    },

    // v8.4 SECURITY: new emits added on top of the original v-model emit:
    //   'save'             → fired by the Save button with the VALIDATED
    //                        content (parent: @save="onEmailContentSaved")
    //   'validation-change'→ live validation state for the parent
    //                        ({ valid, mode, issues })
    // 'update:modelValue' keeps working exactly as before — it just only
    // ever carries content that PASSED the allowlist validation.
    emits: ['update:modelValue', 'save', 'validation-change'],

    setup(props, { emit }) {
        // ===== STATE =====
        // v8.5: activeEditorTab ('wordpress' | 'raw') is GONE together with
        // the raw HTML tab — the WordPress editor is the only editing surface.
        // v8.7: wpEditorMode ('tmce' | 'html') is GONE too — the Text tab was
        // removed, so the editor is permanently in Visual (TinyMCE) mode and
        // there is no mode state left to track.
        const editorInitialized = ref(false);
        const wpEditorMissing = ref(false);
        const activeGroup = ref(0);
        const shortcodeSearch = ref('');
        const blockCategories = ref([]);
        const activeBlockCategory = ref(0);
        const loadingBlocksCategories = ref(false);
        const blocksPopoverVisible = ref(false);
        const loadingBlockSection = ref(null);
        const blockConfigModal = ref(false);
        const selectedBlockType = ref(null);
        const blockConfigData = ref({});
        const loadingBlockConfig = ref(false);
        const blockPreviewHtml = ref('');
        const loadingPreview = ref(false);
        const previewUpdateKey = ref(0);
        const templateCategories = ref([]);
        const activeTemplateCategory = ref(0);
        const loadingTemplatesCategories = ref(false);
        const templatesPopoverVisible = ref(false);
        const loadingTemplate = ref(null);
        const testEmailAddress = ref('');
        const testEmailPopoverVisible = ref(false);
        const sendingTestEmail = ref(false);
        // small fix: referenced by the Blocks popover template but never
        // declared before — declares the hover state properly
        const hoveredSection = ref(null);

        // ===== v8.4 SECURITY VALIDATION STATE =====
        // activeValidationMode : 'normal' | 'strict' — initialized ONCE
        //                        from the CCSPEML_VALIDATION_MODE constant
        //                        at the top of this file (v8.6: the toolbar
        //                        switch and the validationMode prop are
        //                        gone, so this can no longer change at
        //                        runtime). It stays a ref only so the
        //                        banner and every validation call below
        //                        read it uniformly.
        // validationStatus     : 'valid' | 'invalid' (state of the CURRENT draft)
        // validationIssues     : human-readable issue list for the banner
        // lastValidatedContent : the content the last validation ran against
        // (v8.5: rawDraft — the old raw-HTML tab draft — is GONE together
        //  with the tab; there is no raw editing surface any more)
        const activeValidationMode = ref(CCSPEML_VALIDATION_MODE === 'strict' ? 'strict' : 'normal');
        const validationStatus = ref('valid');
        const validationIssues = ref([]);
        const lastValidatedContent = ref('');
        let validationTimer = null;
        let lastValidationSignal = '';

        // ===== INTERNAL TRACKING =====
        let wpEditorInstance = null;
        let lastEmittedContent = '';
        let editorSyncTimeout = null;

        /* ============================================================
         * v8.5 — WORDPRESS MEDIA PICKER ("Add Media") UI REPAIR
         * ------------------------------------------------------------
         * WHY: wp.media() appends its modal to <body>, OUTSIDE this
         * component's DOM, so every global stylesheet of the plugin
         * admin SPA (Element Plus resets, dark-mode overrides, admin
         * button/input rules, global box-sizing resets…) leaks into
         * the picker and breaks its UI. The repair styles live at the
         * bottom of this pane's stylesheet, keyed to the marker class
         * managed here.
         *
         * HOW IT STAYS SCOPED (never touches other pickers):
         *   • the marker class is added ONLY to a media modal that
         *     THIS pane just opened — via the Add Media button,
         *     TinyMCE's own Insert → Add Media command, or any media
         *     button inside this pane's editor toolbar
         *   • modals that were ALREADY open (WordPress core, other
         *     plugins) are snapshotted first and are never touched
         *   • when OUR picker closes, the marker is removed again, so
         *     the repair styles can never apply anywhere else
         * ============================================================ */
        const CCSPEML_MEDIA_MODAL_MARKER = 'ccspemledit_media_modal';
        let mediaFrame = null;            // our wp.media frame (closed on unmount)
        let mediaTagTimers = [];          // pending "tag the new modal" sweeps
        let mediaToolsEl = null;          // this pane's editor toolbar (delegated clicks)
        let mediaToolsClickHandler = null;

        const ccspemlMarkMediaModalEl = (el) => {
            if (!el || el.nodeType !== 1) return;
            try { el.classList.add(CCSPEML_MEDIA_MODAL_MARKER); } catch (e) { /* ignore */ }
        };

        // Remove the marker from every modal we tagged — called when OUR
        // picker closes and when the pane unmounts, so the repair styles
        // can never outlive this pane.
        const ccspemlUnmarkMediaModals = () => {
            try {
                const marked = document.querySelectorAll('.' + CCSPEML_MEDIA_MODAL_MARKER);
                for (let i = 0; i < marked.length; i++) {
                    marked[i].classList.remove(CCSPEML_MEDIA_MODAL_MARKER);
                }
            } catch (e) { /* ignore */ }
            for (let i = 0; i < mediaTagTimers.length; i++) clearTimeout(mediaTagTimers[i]);
            mediaTagTimers = [];
        };

        // Mark the media modal THIS pane just opened as "ours".
        // `rootEl` is the wp.media modal view element when we have it (our
        // own Add Media button) — it wraps BOTH the .media-modal box and
        // the .media-modal-backdrop, so tagging it covers everything. The
        // DOM-diff sweep is the fallback for pickers opened through
        // TinyMCE's Insert → Add Media command.
        const ccspemlTagOpenedMediaModal = (rootEl) => {
            const known = new Set(); // modals already open → NOT ours
            try {
                document.querySelectorAll('.media-modal').forEach((el) => {
                    known.add(el);
                    if (el.parentElement) known.add(el.parentElement);
                });
            } catch (e) { /* ignore */ }

            if (rootEl && rootEl.nodeType === 1) {
                ccspemlMarkMediaModalEl(rootEl);
                try {
                    rootEl.querySelectorAll('.media-modal').forEach(ccspemlMarkMediaModalEl);
                } catch (e) { /* ignore */ }
                return; // direct hit — the modal is tagged synchronously
            }

            const sweep = () => {
                try {
                    const modals = document.querySelectorAll('.media-modal');
                    for (let i = 0; i < modals.length; i++) {
                        const box = modals[i];
                        if (known.has(box)) continue; // pre-existing modal — never touch
                        ccspemlMarkMediaModalEl(box);
                        if (box.parentElement && box.parentElement !== document.body) {
                            // the wp.media modal view root (wraps box + backdrop)
                            ccspemlMarkMediaModalEl(box.parentElement);
                        }
                    }
                } catch (e) { /* ignore */ }
            };
            // wp.media attaches its modal synchronously, but TinyMCE's
            // Insert → Add Media opens it a tick later — sweep a few times.
            mediaTagTimers.push(setTimeout(sweep, 0));
            mediaTagTimers.push(setTimeout(sweep, 100));
            mediaTagTimers.push(setTimeout(sweep, 300));
        };

        // added on 21-dec-2026 to fix the http:// insertion in th mergetags
        // Get merge-tag tokens from the editor's shortcode groups.
        // The generic pattern also catches valid {{tag_name}} tokens that
        // haven't been added to the Shortcodes picker yet.
        const getMergeTagPattern = () => {
            const tags = (props.shortcodes || [])
                .flatMap((group) => Array.isArray(group.items) ? group.items : [])
                .flatMap((item) =>
                    String(item?.value || '').match(/\{\{\s*[a-z0-9_]+\s*\}\}/gi) || []
                );

            const escapeRegex = (value) =>
                value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

            const listedTags = [...new Set(tags.map((tag) => tag.toLowerCase()))]
                .map(escapeRegex);

            const genericTag = '\\{\\{\\s*[a-z0-9_]+\\s*\\}\\}';

            return listedTags.length
                ? `(?:${listedTags.join('|')}|${genericTag})`
                : genericTag;
        };

        const normalizeMergeTagHref = (href) => {
            const tagPattern = getMergeTagPattern();
            const schemePrefix = new RegExp(
                `^(?:https?:\\/\\/)+(?=${tagPattern}$)`,
                'i'
            );

            return String(href || '').replace(schemePrefix, '');
        };

        const normalizeMergeTagLinkSchemes = (html) => {
            const tagPattern = getMergeTagPattern();
            const hrefPattern = new RegExp(
                `(<a\\b[^>]*\\bhref\\s*=\\s*["'])` +
                `((?:https?:\\/\\/)+)` +
                `(${tagPattern})` +
                `(["'])`,
                'gi'
            );

            return String(html || '').replace(hrefPattern, '$1$3$4');
        };

        const normalizeMergeTagLinksInEditor = (editor) => {
            if (!editor || editor.destroyed) return false;

            let changed = false;

            editor.dom.select('a[href]').forEach((anchor) => {
                const href = editor.dom.getAttrib(anchor, 'href');
                const normalizedHref = normalizeMergeTagHref(href);

                if (href !== normalizedHref) {
                    editor.dom.setAttrib(anchor, 'href', normalizedHref);
                    changed = true;
                }
            });

            return changed;
        };

        // added on 21-dec-2026 to fix the http:// insertion in th mergetags

        // ===== COMPUTED: WordPress Editor IDs (matching wp_editor() convention) =====
        const wpWrapId = computed(() => 'wp-' + props.editorId + '-wrap');
        const wpEditorToolsId = computed(() => 'wp-' + props.editorId + '-editor-tools');
        const wpMediaButtonsId = computed(() => 'wp-' + props.editorId + '-media-buttons');
        const wpEditorContainerId = computed(() => 'wp-' + props.editorId + '-editor-container');

        // ===== COMPUTED: v-model =====
        // Read-side bridge for the AI Writer and external prop reads.
        // (v8.4/v8.5: nothing writes through here unvalidated — the raw
        // HTML tab is gone and every write path runs through the gate in
        // applyValidationResult.)
        const contentModel = computed({
            get: () => props.modelValue,
            set: (value) => {
                // kept for compatibility — nothing binds here any more, but
                // if any code path ever uses it, run it through the gate too
                const result = ccspemlValidateEmailHtml(value, activeValidationMode.value);
                applyValidationResult(value, result);
            }
        });

        const filteredShortcodes = computed(() => {
            const group = props.shortcodes?.[activeGroup.value];
            if (!group) return [];
            const search = shortcodeSearch.value.toLowerCase();
            return group.items.filter(item =>
                item.key.toLowerCase().includes(search) || item.value.toLowerCase().includes(search)
            );
        });

        // ===== HELPER: Get TinyMCE instance reliably =====
        const getTinymceInstance = () => {
            if (wpEditorInstance && !wpEditorInstance.destroyed) return wpEditorInstance;
            if (typeof tinymce !== 'undefined') {
                const ed = tinymce.get(props.editorId);
                if (ed) {
                    wpEditorInstance = ed;
                    return ed;
                }
            }
            return null;
        };

        // ===== HELPER: Update data attribute =====
        const updateDataAttribute = (content) => {
            if (!props.dataAttributeName) return;
            const parentElement = document.querySelector(`[data-${props.dataAttributeName}]`);
            if (parentElement) {
                parentElement.setAttribute(`data-${props.dataAttributeName}`, content);
            }
        };

        /* ============================================================
         * v8.4 SECURITY VALIDATION METHODS
         * ------------------------------------------------------------
         * Everything the editor produces flows through here:
         *
         *   applyValidationResult(content, result)
         *       • result.ok === true
         *           → the content is email-safe: it is emitted through
         *             update:modelValue, written to the data attribute and
         *             the Save button stays enabled.
         *       • result.ok === false (arbitrary code / unsafe markup)
         *           → NOTHING is emitted, the data attribute keeps the last
         *             valid content, the Save button stays disabled and the
         *             user gets the "Arbitrary code is not allowed" error
         *             notification + issue banner.
         *
         *   scheduleValidation(content, delay)
         *       debounced wrapper used by the editor's change events.
         *
         *   runValidationNow()
         *       immediate re-validation (Save, Preview, external
         *       setContent / validateNow calls, …)
         * ============================================================ */

        // Escape issue text before it goes into an HTML notification so
        // rejected markup can never inject into our own admin UI.
        const ccspemlEscapeHtmlText = (s) =>
            String(s == null ? '' : s)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');

        // The error notification shown whenever validation fails.
        // v8.5: the user-facing copy never mentions the internal allowlist
        // or the validation machinery — it talks only about what email
        // clients like Gmail / Outlook accept, and what that means for how
        // the email will look ("dull"/"broken").
        const showValidationFailedNotification = (issues) => {
            const list = (issues || []).slice(0, 3).map((s) => '• ' + ccspemlEscapeHtmlText(s)).join('<br>');
            // Real arbitrary code (PHP / JS / event handlers) keeps the hard
            // "not allowed" error; everything else is an email-client
            // compatibility problem.
            const hasArbitraryCode = (issues || []).some((s) => String(s).indexOf('Arbitrary code is not allowed') === 0);
            ElNotification({
                title: hasArbitraryCode ? 'Arbitrary Code Is Not Allowed' : 'Not Accepted by Gmail / Outlook',
                message: (hasArbitraryCode
                    ? 'Only email-safe HTML &amp; CSS (like Gmail / Outlook permit) can be used in email content.'
                    : 'The parts listed below are not accepted by email clients like Gmail and Outlook — they can be dropped and make the email look dull. Please remove or replace them.')
                    + ' Fix the issues to enable saving.' + (list ? '<br>' + list : ''),
                dangerouslyUseHTMLString: true,
                type: 'error',
                duration: 6000,
                position: 'bottom-right'
            });
        };

        // Single gate: apply a validation result to the component state.
        const applyValidationResult = (content, result) => {
            const wasValid = validationStatus.value === 'valid';
            lastValidatedContent.value = String(content == null ? '' : content);

            if (result.ok) {
                validationIssues.value = [];
                validationStatus.value = 'valid';
                // PASS → the content may be passed into the parent prop
                if (content !== lastEmittedContent) {
                    lastEmittedContent = content;
                    emit('update:modelValue', content);
                    updateDataAttribute(content);
                }
            } else {
                validationStatus.value = 'invalid';
                validationIssues.value = result.issues || [];
                // FAIL → the content is intentionally NOT emitted: the parent
                // prop and the data attribute keep the last VALID content, so
                // arbitrary code can never reach the saved email.
                if (wasValid) {
                    showValidationFailedNotification(result.issues);
                }
            }

            // let the parent react to validation state changes (optional)
            const signal = (result.ok ? 'valid:' : 'invalid:') + (result.issues || []).join('|');
            if (signal !== lastValidationSignal) {
                lastValidationSignal = signal;
                emit('validation-change', {
                    valid: !!result.ok,
                    mode: activeValidationMode.value,
                    issues: (result.issues || []).slice()
                });
            }
        };

        const validateAndApply = (content) => {
            const result = ccspemlValidateEmailHtml(content, activeValidationMode.value);
            applyValidationResult(content, result);
            return result;
        };

        // Debounced validation used by the editor change events (the raw
        // textarea / TinyMCE fire on every keystroke).
        const scheduleValidation = (content, delay = 350) => {
            clearTimeout(validationTimer);
            validationTimer = setTimeout(() => {
                validateAndApply(content);
            }, typeof delay === 'number' ? delay : 350);
        };

        // Immediate re-validation of whatever is currently in the editor.
        const runValidationNow = () => {
            const content = getActiveTabContent();
            return validateAndApply(content);
        };

        /* ----- derived UI state for the template ----- */
        // v8.5: banner copy explains the problem in terms of email clients
        // (what Gmail / Outlook accept, how the email will look) — never in
        // terms of the internal validation machinery.
        const validationBanner = computed(() => {
            if (validationStatus.value === 'invalid') {
                const arbitrary = (validationIssues.value || []).some((s) => String(s).indexOf('Arbitrary code is not allowed') === 0);
                return arbitrary
                    ? { kind: 'error', icon: 'fas fa-exclamation-triangle', title: 'Arbitrary code is not allowed — fix these issues to enable saving:' }
                    : { kind: 'error', icon: 'fas fa-envelope', title: 'These are not accepted by Gmail / Outlook — they can be dropped and make the email look dull. Fix them to enable saving:' };
            }
            if (!String(lastValidatedContent.value || '').trim()) return null; // nothing typed yet
            return { kind: 'success', icon: 'fas fa-shield-alt', title: 'Content works in Gmail / Outlook — safe to save.' };
        });
        const validationBannerVisible = computed(() => validationBanner.value !== null);

        // The Save button only enables when the current content is
        // non-empty AND passed the allowlist validation.
        const canSave = computed(() =>
            validationStatus.value === 'valid' &&
            String(lastValidatedContent.value || '').trim() !== ''
        );
        const saveButtonTitle = computed(() => {
            if (validationStatus.value === 'invalid') return 'Parts of this email are not accepted by Gmail / Outlook — fix the issues shown below the toolbar to enable saving.';
            if (!String(lastValidatedContent.value || '').trim()) return 'Add email content first';
            return 'Validate & save the email content';
        });

        // ===== SAVE (v8.4) =====
        // Fires only for content that passes the email allowlist, and
        // passes the validated content to the parent via BOTH the v-model
        // prop (update:modelValue) and the new 'save' event.
        const handleSaveClick = () => {
            const content = getActiveTabContent();
            if (!content || !content.trim()) {
                ElNotification({ title: 'Warning', message: 'Email content is empty. Add some content before saving.', type: 'warning', duration: 3000, position: 'bottom-right' });
                return;
            }
            // belt & braces: re-validate synchronously on click
            const result = validateAndApply(content);
            if (!result.ok) {
                showValidationFailedNotification(result.issues);
                return;
            }
            // content already emitted through the prop by validateAndApply
            emit('save', content);
            ElNotification({ title: 'Success', message: 'Email content is compatible with Gmail / Outlook and was saved.', type: 'success', duration: 3000, position: 'bottom-right' });
        };

        // ===== WORDPRESS EDITOR: Initialize =====
        const initWordPressEditor = async () => {
            await nextTick();

            const tid = props.editorId;
            const textarea = document.getElementById(tid);
            if (!textarea) {
                console.warn('⚠️ Textarea element not found:', tid);
                return;
            }

            if (typeof wp === 'undefined' || !wp.editor) {
                console.warn('⚠️ WordPress editor API not available');
                wpEditorMissing.value = true;
                return;
            }

            // Set initial content on the raw textarea before TinyMCE takes over
            textarea.value = contentModel.value || '';
            lastEmittedContent = contentModel.value || '';

            // Remove any stale editor for this ID
            try { wp.editor.remove(tid); } catch (e) { /* ignore */ }
            wpEditorInstance = null;
            editorInitialized.value = false;

            // Ensure tinyMCEPreInit exists (required by wp.editor.initialize)
            if (typeof window.tinyMCEPreInit === 'undefined') {
                window.tinyMCEPreInit = { mceInit: {}, qtInit: {} };
            }


            try {
                wp.editor.initialize(tid, {
                    tinymce: {
                        // Match PHP wp_editor() settings
                        wpautop: false,
                        forced_root_block: false,

                        /* ============================================================
                         * v8.4 SECURITY (review flag: "remove arbitrary code insertion")
                         * ------------------------------------------------------------
                         * The OLD config allowed EVERYTHING:
                         *     verify_html: false
                         *     extended_valid_elements: '*[*]'
                         *     cleanup: false
                         * which let <script>/<iframe>/on* handlers straight into
                         * the email content. Now the WordPress editor itself
                         * filters markup with a SAFE configuration that mirrors
                         * the JS allowlist (ccspemlValidateEmailHtml above):
                         *   1. verify_html stays at its default (true) so the
                         *      TinyMCE schema IS enforced
                         *   2. extended_valid_elements only re-enables the legacy,
                         *      email-safe presentational attributes email HTML
                         *      needs (bgcolor, valign, cellpadding, …)
                         *   3. invalid_elements hard-blocks every code-bearing /
                         *      embedded-content element (script, iframe, object,
                         *      embed, applet, form controls, link, base, svg, …)
                         * Anything TinyMCE still lets through is caught by the
                         * second gate (ccspemlValidateEmailHtml) before it is
                         * emitted/saved.
                         * ============================================================ */
                        verify_html: true,
                        extended_valid_elements:
                            '@[id|class|style|title|dir|lang|align],' +
                            'table[width|border|cellpadding|cellspacing|align|bgcolor|background|style],' +
                            'tr[align|valign|bgcolor|style],' +
                            'td[colspan|rowspan|width|height|align|valign|bgcolor|background|nowrap|scope|headers|style],' +
                            'th[colspan|rowspan|width|height|align|valign|bgcolor|background|nowrap|scope|headers|style],' +
                            'img[src|alt|width|height|border|hspace|vspace|align|usemap|style],' +
                            'a[href|target|rel|name|title|style],' +
                            'font[color|face|size|style],' +
                            'hr[width|size|noshade|style],' +
                            'ol[start|type|style],ul[type|style],li[value|style],' +
                            'colgroup[span|style],col[span|width|style],' +
                            'blockquote[cite|style],' +
                            'style[type|media],' +
                            'span[style],div[style|align],p[style|align],h1[style],h2[style],h3[style],h4[style],h5[style],h6[style]',
                        invalid_elements: 'script,iframe,object,embed,applet,form,input,button,select,option,optgroup,textarea,label,link,base,svg,math,video,audio,frame,frameset,noframes,noscript,template,isindex',


                        // Full classic editor plugins (non-teeny) NOTE:NOt foundthese - table,advlist,searchreplace
                        plugins: 'charmap,colorpicker,compat3x,directionality,fullscreen,hr,image,lists,link,media,paste,tabfocus,textcolor,wordpress,wpautoresize,wpeditimage,wpemoji,wpgallery,wplink,wpdialogs,wptextpattern,wpview,',


                        // toolbar: 'table',
                        // table_toolbar: 'tableprops tabledelete | tableinsertrowbefore tableinsertrowafter tabledeleterow | tableinsertcolbefore tableinsertcolafter tabledeletecol',

                        // Full toolbar rows
                        toolbar1: 'formatselect,bold,italic,underline,strikethrough,blockquote,bullist,numlist,alignleft,aligncenter,alignright,alignjustify,link,unlink,wp_more,fullscreen,wp_adv',
                        toolbar2: 'fontselect,fontsizeselect,strikethrough,hr,forecolor,backcolor,pastetext,removeformat,searchreplace, charmap,outdent,indent,undo,redo,table,wp_help',

                        relative_urls: false,
                        remove_script_host: false,
                        convert_urls: false,
                        document_base_url: window.location.origin + '/',

                        resize: 'vertical',
                        menubar: true,
                        statusbar: true,
                        branding: false,
                        elementpath: false,

                        // setup callback: capture instance + bidirectional sync
                        setup: function(editor) {
                            wpEditorInstance = editor;

                            editor.on("init", function () {
                            console.log("✅ TinyMCE initialized:", editor.id);

                            editorInitialized.value = true;

                            if (contentModel.value) {
                                editor.setContent(contentModel.value);
                            }

                            // Inject email styles into TinyMCE iframe
                            try {
                                const parser = new DOMParser();
                                const doc = parser.parseFromString(contentModel.value, "text/html");

                                const styles = [...doc.querySelectorAll("style")]
                                .map((style) => style.textContent)
                                .join("\n");

                                if (styles) {
                                const styleEl = editor.getDoc().createElement("style");

                                styleEl.type = "text/css";
                                styleEl.innerHTML = styles;

                                editor.getDoc().head.appendChild(styleEl);

                                console.log(
                                    "✅ Email styles injected:",
                                    doc.querySelectorAll("style").length,
                                );
                                }
                            } catch (e) {
                                console.error("Style injection failed", e);
                            }

                            // lastEmittedContent = editor.getContent();
                                    // added on 21-dec-2026 to fix the http:// insertion in th mergetags

                            const initialContent = normalizeMergeTagLinkSchemes(editor.getContent());

                            if (initialContent !== editor.getContent()) {
                                editor.setContent(initialContent);
                            }

                            /* v8.4 SECURITY: the initial content is validated
                             * before it is emitted. If it contains arbitrary
                             * code (e.g. legacy content from an older
                             * campaign), nothing is emitted, the Save button
                             * stays disabled and the user is told exactly
                             * what to fix. */
                            applyValidationResult(initialContent, ccspemlValidateEmailHtml(initialContent, activeValidationMode.value));

                                    // added on 21-dec-2026 to fix the http:// insertion in th mergetags


                            // Ensure wrap shows Visual mode
                            const wrap = document.getElementById(wpWrapId.value);
                            if (wrap) {
                                wrap.classList.add("tmce-active");
                                wrap.classList.remove("html-active");
                            }
                            });


                            // WordPress's link dialog adds http:// to scheme-less merge tags.
                            // Fix the live TinyMCE link immediately after the dialog applies it.
                            editor.on('ExecCommand', function (event) {
                                if (String(event.command || '').toLowerCase() !== 'mceinsertlink') {
                                    return;
                                }

                                window.setTimeout(function () {
                                    if (!normalizeMergeTagLinksInEditor(editor)) {
                                        return;
                                    }

                                    editor.save();

                                    const content = normalizeMergeTagLinkSchemes(editor.getContent());
                                    // v8.4 SECURITY: validated before it is emitted
                                    scheduleValidation(content, 0);
                                }, 0);
                            });

                            /* v8.5 MEDIA PICKER REPAIR: TinyMCE's own
                             * "Insert → Add Media" command (and its wp_add_media
                             * toolbar button) opens the wp.media.editor picker
                             * instead of our openMediaUploader(). Tag that modal
                             * too, so the picker is repaired on EVERY path it can
                             * be opened from inside this pane. */
                            editor.on('BeforeExecCommand', function (event) {
                                if (String(event.command || '') === 'WP_Medialib') {
                                    ccspemlTagOpenedMediaModal(null);
                                }
                            });


                            // Sync content back to Vue on every change
                            editor.on('change keyup NodeChange', function() {
                                clearTimeout(editorSyncTimeout);
                                editorSyncTimeout = setTimeout(function() {
                                    if (!wpEditorInstance || wpEditorInstance.isHidden()) return;
                                    // const content = wpEditorInstance.getContent();
                                    // if (content !== lastEmittedContent) {
                                    //     lastEmittedContent = content;
                                    //     emit('update:modelValue', content);
                                    //     updateDataAttribute(content);
                                    // }
                                        // added on 21-dec-2026 to fix the http:// insertion in th mergetags

                                normalizeMergeTagLinksInEditor(wpEditorInstance);

                                const content = normalizeMergeTagLinkSchemes(
                                    wpEditorInstance.getContent()
                                );

                                if (content !== lastEmittedContent) {
                                    /* v8.4 SECURITY: validate BEFORE the content reaches
                                     * the modelValue prop. If validation fails, nothing
                                     * is emitted, the Save button stays disabled and the
                                     * issue banner shows what to fix (see
                                     * applyValidationResult). */
                                    scheduleValidation(content);
                                }
                                        // added on 21-dec-2026 to fix the http:// insertion in th mergetags



                                }, 250);
                            });


                            // new fix going on start



                            // new fix going on end


                        }



                    },
                    // v8.7 SECURITY: quicktags REMOVED — initializing them is
                    // what created the WordPress Text (code) mode in the first
                    // place. wp.editor.initialize() only calls quicktags()
                    // when this setting exists, so omitting it entirely means
                    // no Text-mode toolbar / textarea editing is ever created;
                    // only the Visual (TinyMCE) editor boots.
                    mediaButtons: true
                });

                console.log('✅ wp.editor.initialize() called for:', tid);

                /* v8.7: the Text (code) mode live-validation listener is GONE
                 * together with the Text tab and quicktags — the readonly,
                 * always-hidden textarea can no longer be typed into. The
                 * content TinyMCE boots from (the textarea's value) is still
                 * validated once in the init handler above
                 * (applyValidationResult on initialContent), and every change
                 * made afterwards is covered by the TinyMCE change/key/
                 * NodeChange handlers above. */

            } catch (error) {
                console.error('❌ Error initializing WordPress editor:', error);
                wpEditorMissing.value = true;
            }
        };

        // (v8.7: switchToVisual / switchToText are GONE together with the
        // Visual / Text editor tabs and quicktags — the editor is
        // permanently in Visual (TinyMCE) mode, so there is no mode to
        // switch. The wrap keeps its hard-coded tmce-active class from the
        // template, and WordPress's own switchEditors global is never
        // called by this pane any more.)

        // ===== WORDPRESS EDITOR: Media Uploader =====
        const openMediaUploader = () => {
            if (typeof wp !== 'undefined' && wp.media) {
                const frame = wp.media({
                    title: 'Select or Upload Media',
                    button: { text: 'Insert into Editor' },
                    multiple: false
                });
                mediaFrame = frame; // closed + untagged on unmount (v8.5)

                /* v8.5 MEDIA PICKER REPAIR: wp.media() renders its modal in
                 * <body>, outside this component — which is exactly why the
                 * picker looks broken (every global SPA stylesheet leaks into
                 * it). Tag the modal with the marker class the repair styles
                 * in the pane stylesheet are keyed to — and ONLY while OUR
                 * picker is open: the class is added on 'open' and removed
                 * again on 'close', so it can never apply to a media picker
                 * opened by WordPress core or by another plugin. */
                frame.on('open', function () {
                    let rootEl = null;
                    try {
                        rootEl = (frame.modal && frame.modal.$el) ? frame.modal.$el[0] : null;
                    } catch (e) { rootEl = null; }
                    ccspemlTagOpenedMediaModal(rootEl);
                });
                frame.on('close', function () {
                    ccspemlUnmarkMediaModals();
                });
                frame.on('select', function() {
                    const attachment = frame.state().get('selection').first().toJSON();
                    let html = '';
                    if (attachment.type === 'image') {
                        const size = attachment.sizes.large || attachment.sizes.full || attachment.sizes.medium;
                        html = '<img src="' + size.url + '" alt="' + (attachment.alt || '') + '" width="' + size.width + '" height="' + size.height + '" class="alignnone size-full wp-image-' + attachment.id + '" />';
                    } else {
                        html = '<a href="' + attachment.url + '">' + (attachment.title || attachment.filename) + '</a>';
                    }
                    insertContentAtCursor(html);
                });
                frame.open();
            } else {
                ElNotification({ title: 'Error', message: 'WordPress Media Library is not available. Ensure wp_enqueue_media() is called.', type: 'error', duration: 3000, position: 'bottom-right' });
            }
        };

        // ===== CONTENT: Insert at cursor (into the ONLY editor — the WP one) =====
        const insertContentAtCursor = (html) => {
            /* v8.4 SECURITY: zero-trust insertion. EVERYTHING that lands in
             * the editor — Blocks, Templates, AI Writer output, Media
             * Library markup, programmatic insertContent() calls — is
             * validated against the same email allowlist first. If it
             * fails, the insertion is rejected with the same
             * "arbitrary code is not allowed" error. */
            const check = ccspemlValidateEmailHtml(html, activeValidationMode.value);
            if (!check.ok) {
                showValidationFailedNotification(check.issues);
                return;
            }
            // v8.7: the WordPress editor is the only editing surface and it
            // is Visual-only. Insert into TinyMCE; only if it has not booted
            // yet does the pre-boot textarea fallback below run — both paths
            // end in the validation gate.
            const editor = getTinymceInstance();
            if (editor && !editor.isHidden()) {
                editor.insertContent(html);
                const content = editor.getContent();
                validateAndApply(content); // validated emit (see applyValidationResult)
                return;
            }
            // Pre-boot fallback: TinyMCE is not ready yet (or failed to
            // load) — place the already-validated HTML into the hidden,
            // readonly textarea so TinyMCE picks it up as initial content
            // on boot. This is NOT a user-facing Text mode: the textarea
            // can never be typed into directly.
            const textarea = document.getElementById(props.editorId);
            if (textarea) {
                const start = textarea.selectionStart;
                const end = textarea.selectionEnd;
                textarea.value = textarea.value.substring(0, start) + html + textarea.value.substring(end);
                textarea.selectionStart = textarea.selectionEnd = start + html.length;
                validateAndApply(textarea.value); // validated emit
            }
        };

        // ===== CONTENT: Get current content from the (only) WordPress editor =====
        const getActiveTabContent = () => {
            const editor = getTinymceInstance();

            // added on 21-dec-2026 to fix the http:// insertion in th mergetags

            if (editor && !editor.isHidden()) {
                return normalizeMergeTagLinkSchemes(editor.getContent());
            }

            /* v8.4 SECURITY: before the editor has booted, the prop is the
             * source of truth — reading the still-empty textarea here
             * would return "" and could wipe the parent's content. */
            if (editorInitialized.value) {
                const textarea = document.getElementById(props.editorId);
                return normalizeMergeTagLinkSchemes(
                    textarea ? textarea.value : contentModel.value
                );
            }
            return normalizeMergeTagLinkSchemes(contentModel.value);

            // added on 21-dec-2026 to fix the http:// insertion in th mergetags
        };

        // ===== CONTENT: Sync from TinyMCE to Vue =====
        // v8.4 SECURITY: every sync path now goes through the validation
        // gate — invalid content is never emitted into the prop.
        const syncEditorContent = () => {
            const editor = getTinymceInstance();
            if (editor && !editor.isHidden()) {
                editor.save();
                const content = editor.getContent();
                scheduleValidation(content, 0);
                return;
            }
            const textarea = document.getElementById(props.editorId);
            if (textarea) {
                scheduleValidation(textarea.value, 0);
                return;
            }
            scheduleValidation(getActiveTabContent(), 0);
        };

        // ===== WATCH: Sync Vue → TinyMCE (external changes only) =====
        watch(() => props.modelValue, (newVal) => {
            // Skip if this is a circular update we just emitted
            if (newVal === lastEmittedContent) return;

            // Update TinyMCE when it is ready (v8.5: the WordPress editor is
            // the only editing surface, so there is no other draft to sync)
            if (editorInitialized.value) {
                const editor = getTinymceInstance();
                if (editor && !editor.isHidden()) {
                    const currentContent = editor.getContent();
                    if (currentContent !== newVal) {
                        editor.setContent(newVal || '');
                        lastEmittedContent = editor.getContent();
                    }
                }
            }

            /* v8.4 SECURITY: content pushed in from the OUTSIDE (parent,
             * template loader, …) is validated too. If it fails the
             * allowlist, nothing is re-emitted, the Save button stays
             * disabled and the banner explains what to fix. */
            scheduleValidation(newVal || '', 0);
        });

        // (v8.5: the raw-tab draft watcher and the editor-tab switch watcher
        // that used to live here are GONE together with the raw HTML tab —
        // there is only one editing surface now, and every change on it
        // already flows through the validation gate above.)

        // (v8.6: the Normal ↔ Strict level watchers are GONE together
        // with the toolbar buttons and the validationMode prop — the
        // level is fixed at CCSPEML_VALIDATION_MODE (top of this file),
        // so it can no longer change at runtime and there is nothing
        // to re-validate reactively. Every keystroke / paste / save /
        // preview already runs the validation gate with that fixed
        // level; switch the constant and reload to change it.)

        // ===== BLOCKS: Categories =====
        const loadBlockCategories = async () => {
            loadingBlocksCategories.value = true;
            try {
                const formData = new FormData();
                formData.append('action', 'ccspmailer_admin_action');
                formData.append('admin_action', 'get_email_sections_categories');
                formData.append('nonce', ccspmailer_admin.nonce);
                const response = await fetch(ccspmailer_admin.ajax_url, { method: 'POST', body: formData });
                const data = await response.json();
                if (data.success) {
                    blockCategories.value = data.data.categories || [];
                    activeBlockCategory.value = 0;
                } else {
                    ElNotification({ title: 'Error', message: data.data || 'Failed to load block categories', type: 'error', duration: 3000, position: 'bottom-right' });
                }
            } catch (error) {
                console.error('❌ Error loading block categories:', error);
                ElNotification({ title: 'Error', message: 'Failed to load block categories', type: 'error', duration: 3000, position: 'bottom-right' });
            } finally {
                loadingBlocksCategories.value = false;
            }
        };

        watch(blocksPopoverVisible, (newVal) => {
            if (newVal && blockCategories.value.length === 0) loadBlockCategories();
        });

        // ===== BLOCKS: Config =====
        const loadBlockConfigFromJson = async () => {
            loadingBlockConfig.value = true;
            blockConfigData.value = {};
            try {
                const response = await fetch(ccspmailer_admin.plugin_url + 'assets/_components/allkeys.json');
                const allKeysData = await response.json();
                if (allKeysData.sections && Array.isArray(allKeysData.sections)) {
                    for (let section of allKeysData.sections) {
                        if (section.type === selectedBlockType.value) {
                            blockConfigData.value = JSON.parse(JSON.stringify(section));
                            break;
                        }
                    }
                    if (Object.keys(blockConfigData.value).length === 0) {
                        ElNotification({ title: 'Warning', message: 'No configuration found for this block type', type: 'warning', duration: 3000, position: 'bottom-right' });
                    }
                }
            } catch (error) {
                console.error('❌ Error loading block config:', error);
                ElNotification({ title: 'Error', message: 'Failed to load block configuration: ' + error.message, type: 'error', duration: 3000, position: 'bottom-right' });
            } finally {
                loadingBlockConfig.value = false;
            }
        };

        const insertBlockSection = (section) => {
            selectedBlockType.value = section.value;
            blockConfigData.value = {};
            blocksPopoverVisible.value = false;
            nextTick(() => { blockConfigModal.value = true; });
        };

        const confirmBlockInsert = async () => {
            loadingBlockSection.value = selectedBlockType.value;
            try {
                const formData = new FormData();
                formData.append('action', 'ccspmailer_admin_action');
                formData.append('admin_action', 'get_email_section_html');
                formData.append('nonce', ccspmailer_admin.nonce);
                formData.append('method', selectedBlockType.value);
                formData.append('section_data', JSON.stringify(blockConfigData.value));
                formData.append('subscriber_data', JSON.stringify({ first_name: 'Friend', email: 'subscriber@example.com' }));
                const response = await fetch(ccspmailer_admin.ajax_url, { method: 'POST', body: formData });
                const data = await response.json();
                if (data.success) {
                    // insertContentAtCursor validates the server markup
                    // against the email allowlist before inserting (v8.4)
                    insertContentAtCursor(data.data.html);
                    blockConfigModal.value = false;
                    nextTick(() => { selectedBlockType.value = null; blockConfigData.value = {}; blocksPopoverVisible.value = false; });
                    ElNotification({ title: 'Success', message: 'Block inserted successfully', type: 'success', duration: 3000, position: 'bottom-right' });
                } else {
                    ElNotification({ title: 'Error', message: data.data || 'Failed to generate section', type: 'error', duration: 3000, position: 'bottom-right' });
                }
            } catch (error) {
                console.error('❌ Error inserting block section:', error);
                ElNotification({ title: 'Error', message: 'Failed to insert section: ' + error.message, type: 'error', duration: 3000, position: 'bottom-right' });
            } finally {
                loadingBlockSection.value = null;
            }
        };

        watch(blockConfigModal, (newVal) => {
            if (newVal && selectedBlockType.value) {
                loadBlockConfigFromJson();
                nextTick(() => { setTimeout(() => { refreshBlockPreview(); }, 300); });
            }
        });

        // ===== BLOCKS: Preview =====
        const refreshBlockPreview = async () => {
            if (!selectedBlockType.value || Object.keys(blockConfigData.value).length === 0) {
                blockPreviewHtml.value = '<div style="padding: 20px; text-align: center; color: #999;">No preview available</div>';
                return;
            }
            loadingPreview.value = true;
            try {
                const formData = new FormData();
                formData.append('action', 'ccspmailer_admin_action');
                formData.append('admin_action', 'get_email_section_html');
                formData.append('nonce', ccspmailer_admin.nonce);
                formData.append('method', selectedBlockType.value);
                formData.append('section_data', JSON.stringify(blockConfigData.value));
                formData.append('subscriber_data', JSON.stringify({ first_name: 'Preview', email: 'preview@example.com' }));
                const response = await fetch(ccspmailer_admin.ajax_url, { method: 'POST', body: formData });
                const data = await response.json();
                if (data.success) { blockPreviewHtml.value = data.data.html; previewUpdateKey.value++; }
                else { blockPreviewHtml.value = '<div style="padding: 20px; color: #dc3545;">Error: ' + (data.data || 'Failed to generate preview') + '</div>'; }
            } catch (error) {
                console.error('❌ Error refreshing preview:', error);
                blockPreviewHtml.value = '<div style="padding: 20px; color: #dc3545;">Error loading preview</div>';
            } finally {
                loadingPreview.value = false;
            }
        };

        watch(blockConfigData, () => {
            if (blockConfigModal.value) {
                clearTimeout(window.blockPreviewTimeout);
                window.blockPreviewTimeout = setTimeout(() => { /* refreshBlockPreview(); */ }, 500);
            }
        }, { deep: true });

        // ===== TEMPLATES =====
        watch(templatesPopoverVisible, (newVal) => {
            if (newVal && templateCategories.value.length === 0) loadTemplateCategories();
        });

        const loadTemplateCategories = async () => {
            loadingTemplatesCategories.value = true;
            try {
                const formData = new FormData();
                formData.append('action', 'ccspmailer_admin_action');
                formData.append('admin_action', 'get_templates_categorized');
                formData.append('nonce', ccspmailer_admin.nonce);
                const response = await fetch(ccspmailer_admin.ajax_url, { method: 'POST', body: formData });
                const data = await response.json();
                if (data.success) { templateCategories.value = data.data.categories || []; activeTemplateCategory.value = 0; }
                else { ElNotification({ title: 'Error', message: data.data || 'Failed to load templates', type: 'error', duration: 3000, position: 'bottom-right' }); }
            } catch (error) {
                console.error('❌ Error loading templates:', error);
                ElNotification({ title: 'Error', message: 'Failed to load templates', type: 'error', duration: 3000, position: 'bottom-right' });
            } finally {
                loadingTemplatesCategories.value = false;
            }
        };

        const insertTemplate = async (template) => {
            loadingTemplate.value = template.id;
            try {
                const formData = new FormData();
                formData.append('action', 'ccspmailer_admin_action');
                formData.append('admin_action', 'get_template_html');
                formData.append('nonce', ccspmailer_admin.nonce);
                formData.append('template_id', template.id);
                const response = await fetch(ccspmailer_admin.ajax_url, { method: 'POST', body: formData });
                const data = await response.json();
                if (data.success) {
                    // insertContentAtCursor validates the server markup
                    // against the email allowlist before inserting (v8.4)
                    insertContentAtCursor(data.data.html);
                    templatesPopoverVisible.value = false;
                    ElNotification({ title: 'Success', message: 'Template inserted successfully', type: 'success', duration: 3000, position: 'bottom-right' });
                } else {
                    ElNotification({ title: 'Error', message: data.data || 'Failed to load template', type: 'error', duration: 3000, position: 'bottom-right' });
                }
            } catch (error) {
                console.error('❌ Error inserting template:', error);
                ElNotification({ title: 'Error', message: 'Failed to insert template', type: 'error', duration: 3000, position: 'bottom-right' });
            } finally {
                loadingTemplate.value = null;
            }
        };

        // ===== TEST EMAIL =====
        const sendTestEmail = async () => {
            if (!testEmailAddress.value || !testEmailAddress.value.includes('@')) {
                ElNotification({ title: 'Warning', message: 'Please enter a valid email address', type: 'warning', duration: 3000, position: 'bottom-right' });
                return;
            }
            /* v8.4 SECURITY: never send content that fails the allowlist —
             * a test email must not carry arbitrary code either. */
            const emailContent = getActiveTabContent();
            const preCheck = ccspemlValidateEmailHtml(emailContent, activeValidationMode.value);
            if (!preCheck.ok) {
                applyValidationResult(emailContent, preCheck);
                showValidationFailedNotification(preCheck.issues);
                return;
            }
            sendingTestEmail.value = true;
            try {
                const formData = new FormData();
                formData.append('action', 'ccspmailer_admin_action');
                formData.append('admin_action', 'send_test_email_editor');
                formData.append('nonce', ccspmailer_admin.nonce);
                formData.append('email', testEmailAddress.value);
                formData.append('subject', 'Test Email from Email Editor');
                formData.append('content', emailContent);
                formData.append('keep_global_header', props.keepGlobalHeader ? '1' : '0');
                formData.append('keep_global_footer', props.keepGlobalFooter ? '1' : '0');
                const response = await fetch(ccspmailer_admin.ajax_url, { method: 'POST', body: formData });
                const data = await response.json();
                if (data.success) {
                    ElNotification({ title: 'Success', message: 'Test email sent successfully to ' + testEmailAddress.value, type: 'success', duration: 3000, position: 'bottom-right' });
                    testEmailPopoverVisible.value = false;
                    testEmailAddress.value = '';
                } else {
                    ElNotification({ title: 'Error', message: data.data || 'Failed to send test email', type: 'error', duration: 3000, position: 'bottom-right' });
                }
            } catch (error) {
                console.error('❌ Error sending test email:', error);
                ElNotification({ title: 'Error', message: 'Failed to send test email', type: 'error', duration: 3000, position: 'bottom-right' });
            } finally {
                sendingTestEmail.value = false;
            }
        };

        // ===== PREVIEW =====
        /* v8.4 SECURITY (review flag: "…rendered in the view-in-browser
         * iframe"): the preview no longer renders unrestricted HTML.
         *   1. content is validated against the email allowlist FIRST —
         *      invalid content never opens a preview at all
         *   2. the popup renders only the SANITIZED allowlisted markup
         *      (ccspemlSanitizeEmailHtml) — defense in depth
         *   3. the preview document is served with a strict CSP
         *      (script-src 'none') and our Print/Close buttons use
         *      addEventListener instead of inline onclick, so even a
         *      validation bug could never execute anything there. */
        const previewEditorContent = () => {
            const emailContent = getActiveTabContent();
            if (!emailContent || emailContent.trim() === '') {
                ElNotification({ title: 'Warning', message: 'Email content is empty. Add some content to preview.', type: 'warning', duration: 3000, position: 'bottom-right' });
                return;
            }
            // (1) validate BEFORE rendering anything
            const result = ccspemlValidateEmailHtml(emailContent, activeValidationMode.value);
            if (!result.ok) {
                applyValidationResult(emailContent, result);
                showValidationFailedNotification(result.issues);
                return;
            }
            // (2) render only the sanitized, allowlisted version
            const safeContent = ccspemlSanitizeEmailHtml(emailContent, activeValidationMode.value);

            const previewWindow = window.open('', 'preview', 'width=900,height=700,scrollbars=yes,resizable=yes');
            if (!previewWindow) {
                ElNotification({ title: 'Error', message: 'Preview popup was blocked by the browser. Please allow popups for this page.', type: 'error', duration: 4000, position: 'bottom-right' });
                return;
            }

            // (3) strict CSP — no scripts/objects/frames can ever run in
            // the preview document, whatever the content contains
            previewWindow.document.write(
                '<!DOCTYPE html><html><head>' +
                '<meta charset="UTF-8">' +
                '<meta http-equiv="Content-Security-Policy" content="script-src \'none\'; object-src \'none\'; frame-src \'none\'">' +
                '<meta name="viewport" content="width=device-width, initial-scale=1.0">' +
                '<title>Email Preview</title>' +
                '<style>body{font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',\'Roboto\',sans-serif;margin:0;padding:20px;background-color:#f5f5f5}.preview-container{max-width:600px;margin:0 auto;background:#fff;padding:20px;border-radius:6px;box-shadow:0 2px 12px rgba(0,0,0,0.1)}.preview-header{border-bottom:2px solid #e9ecef;padding-bottom:15px;margin-bottom:20px;display:flex;justify-content:space-between;align-items:center}.preview-title{font-size:18px;font-weight:600;color:#1e293b}.action-btn{padding:8px 12px;border:1px solid #e9ecef;background:#fff;color:#606266;border-radius:4px;cursor:pointer;font-size:12px}.action-btn:hover{border-color:#409EFF;color:#409EFF}.preview-content{color:#2c3e50;line-height:1.6}.preview-content img{max-width:100%;height:auto;display:block}.preview-footer{border-top:1px solid #e9ecef;margin-top:20px;padding-top:15px;font-size:12px;color:#999;text-align:center}</style>' +
                '</head><body><div class="preview-container"><div class="preview-header"><div class="preview-title">Email Preview</div><div style="display:flex;gap:10px"><button type="button" id="ccspeml_preview_print" class="action-btn">Print</button><button type="button" id="ccspeml_preview_close" class="action-btn">Close</button></div></div>' +
                '<div class="preview-content">' + safeContent + '</div>' +
                '<div class="preview-footer"><p>This is a preview of your email content. It may display differently in various email clients.</p></div></div></body></html>'
            );
            previewWindow.document.close();

            // wire the Print/Close buttons WITHOUT inline handlers (the
            // CSP above blocks all inline script)
            try {
                const pDoc = previewWindow.document;
                const printBtn = pDoc.getElementById('ccspeml_preview_print');
                const closeBtn = pDoc.getElementById('ccspeml_preview_close');
                if (printBtn) printBtn.addEventListener('click', function () { previewWindow.print(); });
                if (closeBtn) closeBtn.addEventListener('click', function () { previewWindow.close(); });
            } catch (e) { /* non-fatal */ }

            previewWindow.focus();
        };

        // ===== SHORTCODES =====
        const copyToClipboard = async (text, label) => {
            try {
                await navigator.clipboard.writeText(text);
                ElNotification({ title: 'Copied!', message: `Shortcode "<strong>${text}</strong>" for "<strong>${label}</strong>" copied to clipboard`, dangerouslyUseHTMLString: true, type: 'success', duration: 2000, position: 'bottom-right' });
            } catch (error) {
                console.error('Failed to copy:', error);
                ElNotification({ title: 'Error', message: 'Failed to copy to clipboard', type: 'error', duration: 2000, position: 'bottom-right' });
            }
        };

        // ===== BLOCK CONFIG HELPERS =====
        const isConfigurable = (key) => {
            return blockConfigData.value?.block_modal_config?.configurable_items?.includes(key) || false;
        };

        const isWideField = (key, value) => {
            if (key.includes('description') || key.includes('content') || key.includes('message') || key === 'quote_text') return true;
            if (Array.isArray(value)) return true;
            return false;
        };

        const addConfigObject = (key, existingArray) => {
            if (!existingArray || existingArray.length === 0) { blockConfigData.value[key].push({}); return; }
            const template = JSON.parse(JSON.stringify(existingArray[0]));
            for (let k in template) {
                if (Array.isArray(template[k])) {
                    if (template[k].length > 0 && typeof template[k][0] === 'object') {
                        template[k] = [JSON.parse(JSON.stringify(template[k][0]))];
                        for (let nk in template[k][0]) { template[k][0][nk] = typeof template[k][0][nk] === 'boolean' ? false : ''; }
                    } else { template[k] = ['']; }
                } else if (typeof template[k] === 'object' && template[k] !== null) { template[k] = {}; }
                else if (typeof template[k] === 'boolean') { template[k] = false; }
                else { template[k] = ''; }
            }
            blockConfigData.value[key].push(template);
        };

        const addNestedArrayItem = (key, idx, subKey, nestedArray) => {
            if (!nestedArray || nestedArray.length === 0) { blockConfigData.value[key][idx][subKey].push({}); return; }
            const template = JSON.parse(JSON.stringify(nestedArray[0]));
            for (let k in template) { template[k] = typeof template[k] === 'boolean' ? false : ''; }
            blockConfigData.value[key][idx][subKey].push(template);
        };

        // ===== INIT & CLEANUP =====
        const initEditor = async () => {
            await nextTick();
            if (typeof wp !== 'undefined' && wp.editor) {
                initWordPressEditor();
            } else {
                wpEditorMissing.value = true;
                console.warn('⚠️ WordPress editor API not found on this page.');
            }
        };

        const cleanup = () => {
            /* v8.4 SECURITY: flush pending content synchronously through the
             * validation gate so a final VALID edit is not lost on unmount —
             * and an INVALID one is still never emitted. */
            try {
                const editor = getTinymceInstance();
                if (editor && !editor.isHidden()) {
                    editor.save();
                    validateAndApply(editor.getContent());
                } else {
                    const ta = document.getElementById(props.editorId);
                    if (ta) validateAndApply(ta.value);
                }
            } catch (e) { /* ignore */ }
            // cancel any pending debounced validation
            clearTimeout(validationTimer);

            /* v8.5: close our media picker if it is still open, drop the
             * marker class and detach the toolbar click listener — the
             * picker repair styles can never outlive this pane or leak
             * into a picker opened elsewhere afterwards. */
            try { if (mediaFrame) mediaFrame.close(); } catch (e) { /* ignore */ }
            mediaFrame = null;
            ccspemlUnmarkMediaModals();
            if (mediaToolsEl && mediaToolsClickHandler) {
                try { mediaToolsEl.removeEventListener('click', mediaToolsClickHandler, true); } catch (e) { /* ignore */ }
                mediaToolsEl = null;
                mediaToolsClickHandler = null;
            }

            if (typeof wp !== 'undefined' && wp.editor) {
                try { wp.editor.remove(props.editorId); } catch (e) { /* ignore */ }
            }
            wpEditorInstance = null;
            editorInitialized.value = false;
        };

        onMounted(() => {
            console.log('✅ EmailEditorPane mounted');
            console.log('  - Editor ID:', props.editorId);
            console.log('  - Instance ID:', props.instanceId);
            console.log('  - Data Attribute:', props.dataAttributeName);

            if (!window.ccspEmailEditorInstances) { window.ccspEmailEditorInstances = {}; }
            window.ccspEmailEditorInstances[props.instanceId] = {
                /* v8.4 SECURITY: getContent() only ever returns content that
                 * PASSED the email allowlist. If the current draft is invalid,
                 * the last VALID content is returned instead — arbitrary code
                 * can never be collected & saved through the outside API
                 * either. Use getRawContent() for debugging only. */
                getContent: () => {
                    const raw = getActiveTabContent();
                    const result = ccspemlValidateEmailHtml(raw, activeValidationMode.value);
                    if (!result.ok) {
                        console.warn('[EmailEditorPane] getContent() blocked — content failed the email HTML allowlist validation.');
                        return lastEmittedContent;
                    }
                    return raw;
                },
                // ungated read (debugging only — never use for saving)
                getRawContent: () => getActiveTabContent(),
                // live validation state for outside consumers
                getValidationState: () => ({
                    valid: validationStatus.value === 'valid',
                    mode: activeValidationMode.value,
                    issues: validationIssues.value.slice()
                }),
                // force an immediate re-validation of the current draft
                validateNow: () => runValidationNow().ok,
                /* v8.4 SECURITY: programmatic setContent is validated before
                 * it enters the editor — arbitrary code is rejected here too. */
                setContent: (html) => {
                    const result = ccspemlValidateEmailHtml(html, activeValidationMode.value);
                    if (!result.ok) {
                        showValidationFailedNotification(result.issues);
                        return;
                    }
                    // v8.5: the WordPress editor is the only editing surface
                    const editor = getTinymceInstance();
                    if (editor && !editor.isHidden()) {
                        editor.setContent(html);
                        validateAndApply(editor.getContent());
                    } else {
                        const textarea = document.getElementById(props.editorId);
                        if (textarea) { textarea.value = html; validateAndApply(html); }
                    }
                },
                insertContent: insertContentAtCursor,
                syncContent: syncEditorContent,
                editorId: props.editorId,
                dataAttribute: props.dataAttributeName,
                getActiveTab: () => 'wordpress' // v8.5: the only editor surface left
            };

            /* v8.5 MEDIA PICKER REPAIR: any "Add Media" button inside THIS
             * pane's editor toolbar (ours, or one WordPress injects into the
             * tools area) opens a wp.media picker — tag that modal as ours
             * too, so the repair styles apply to it. The listener sits on
             * OUR toolbar container only, so media buttons anywhere else on
             * the page (other plugins' pages included) are unaffected. */
            mediaToolsEl = document.getElementById(wpEditorToolsId.value);
            if (mediaToolsEl) {
                mediaToolsClickHandler = function (e) {
                    const target = e && e.target;
                    if (!target || !target.closest) return;
                    if (!target.closest('.add_media')) return;
                    ccspemlTagOpenedMediaModal(null);
                };
                mediaToolsEl.addEventListener('click', mediaToolsClickHandler, true);
            }

            /* v8.4 SECURITY: validate the content that arrived through the
             * prop BEFORE anything else — the editor may still be booting,
             * so the prop is the source of truth at mount time. Legacy
             * content containing arbitrary code is flagged immediately
             * (Save disabled) until the user fixes it. */
            applyValidationResult(
                props.modelValue || '',
                ccspemlValidateEmailHtml(props.modelValue || '', activeValidationMode.value)
            );

            setTimeout(() => { initEditor(); }, 300);
        });

        onBeforeUnmount(() => {
            console.log('🧹 EmailEditorPane unmounting:', props.instanceId);
            if (window.ccspEmailEditorInstances && window.ccspEmailEditorInstances[props.instanceId]) {
                delete window.ccspEmailEditorInstances[props.instanceId];
            }
            cleanup();
        });


        // AI AWRITER EMBEDDING START


        const aiWriterDialogVisible = ref(false);

        // v8.3: AI Writer is a Pro feature. On the Free build (or a Pro
        // build without a valid license) the AIWriter JS is never
        // imported — instead we render the CcspemlAiWriterFallback
        // upgrade card inside the same modal. On an active Pro build the
        // real AIWriter is resolved lazily via dynamic import() so its
        // chunk is only fetched the first time the user opens the modal.
        const aiWriterIsGated = computed(() => ccspemlIsAiWriterGated());

        const aiWriterComponent = computed(() => {
            if (aiWriterIsGated.value) {
                return CcspemlAiWriterFallback;
            }
            return ccspemlGetAiWriterComponent();
        });

        // The single entry point for the AI Writer button. Always opens
        // the modal; what renders inside it depends on aiWriterComponent
        // (real AIWriter when active Pro, fallback card when gated).
        const openAiWriter = () => {
            aiWriterDialogVisible.value = true;
        };

        const aiWriterApiConfig = computed(() => {
            return (typeof window !== 'undefined' && window.CCSPAIWriterUI) || {};
        });

        function getEditorSelectionText() {
            // When the AI Writer is gated the real AIWriter component is
            // never mounted, so there's no need to read the selection.
            if (aiWriterIsGated.value) return '';
            try {
                if (typeof tinymce !== 'undefined' && tinymce.get(props.editorId)) {
                    const sel = tinymce.get(props.editorId).selection.getContent({ format: 'text' });
                    return sel || '';
                }
                if (window.wp && window.wp.editor && window.wp.editor.getDefaultEditor) {
                    const editor = window.wp.editor.getDefaultEditor();
                    if (editor && editor.getContent) {
                        return editor.selection.getContent({ format: 'text' }) || '';
                    }
                }
            } catch (e) {
                console.warn('[Email Editor] AI Writer selection read failed', e);
            }
            return '';
        }


        // AI WRITER EMBEDDING END



        // ============================================================
        // RETURN EVERYTHING NEEDED BY TEMPLATE
        // ============================================================
        return {
            // State
            contentModel,
            // (v8.5: activeEditorTab is gone with the raw HTML tab)
            activeGroup,
            shortcodeSearch,
            blockCategories,
            activeBlockCategory,
            loadingBlocksCategories,
            blocksPopoverVisible,
            loadingBlockSection,
            wpEditorMissing,
            hoveredSection,

            // Computed IDs
            wpWrapId,
            wpEditorToolsId,
            wpMediaButtonsId,
            wpEditorContainerId,

            // Block Config
            blockConfigModal,
            selectedBlockType,
            blockConfigData,
            loadingBlockConfig,
            blockPreviewHtml,
            loadingPreview,
            previewUpdateKey,

            // Templates
            templateCategories,
            activeTemplateCategory,
            loadingTemplatesCategories,
            templatesPopoverVisible,
            loadingTemplate,

            // Test Email
            testEmailAddress,
            testEmailPopoverVisible,
            sendingTestEmail,

            // Computed
            filteredShortcodes,

            // v8.4 SECURITY VALIDATION (state + UI bindings)
            activeValidationMode,          // 'normal' | 'strict' — fixed by CCSPEML_VALIDATION_MODE (v8.6)
            validationIssues,             // issue list for the banner
            validationBanner,              // banner {kind, icon, title} | null
            validationBannerVisible,      // banner visibility
            canSave,                      // Save button enabled state
            saveButtonTitle,              // Save button tooltip

            // Methods
            // (v8.7: switchToVisual / switchToText are gone together with
            // the Visual / Text editor tabs — the editor is Visual-only)
            openMediaUploader,
            syncEditorContent,
            loadBlockCategories,
            insertBlockSection,
            loadBlockConfigFromJson,
            confirmBlockInsert,
            refreshBlockPreview,
            isConfigurable,
            isWideField,
            addConfigObject,
            addNestedArrayItem,
            loadTemplateCategories,
            insertTemplate,
            sendTestEmail,
            previewEditorContent,
            copyToClipboard,
            getActiveTabContent,
            updateDataAttribute,
            insertContentAtCursor,

            // v8.4 SECURITY: Save button handler (validated emit + 'save' event)
            handleSaveClick,



            // AI Writer
            aiWriterDialogVisible,
            aiWriterApiConfig,
            getEditorSelectionText,
            aiWriterIsGated,
            aiWriterComponent,
            openAiWriter,


        };
    }
});

/* ----------------------------------------------------------------
 * v8.4: export the validator + sanitizer so other modules (e.g. the
 * view-in-browser renderer or the sequence campaign screens) can reuse
 * the exact same email allowlist instead of re-implementing it. The
 * PHP side should mirror these rules with wp_kses for every endpoint
 * that stores or renders email content.
 * ---------------------------------------------------------------- */
export { ccspemlValidateEmailHtml, ccspemlSanitizeEmailHtml };