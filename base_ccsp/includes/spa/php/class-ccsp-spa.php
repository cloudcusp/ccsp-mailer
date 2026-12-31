<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Spa
{

private $page_slug = 'ccsp-mailer-app';

private $version;

private $plugin_url;

private $plugin_dir;

private $is_prod;

private $config_cache = null;

public function __construct()
{
$this->version = defined('CCSP_MAILER_VERSION') ? CCSP_MAILER_VERSION : '1.0.0';
$this->plugin_url = defined('CCSP_MAILER_PLUGIN_URL') ? rtrim(CCSP_MAILER_PLUGIN_URL, '/') : plugin_dir_url(dirname(__FILE__, 2) . '/ccsp-mailer.php');
$this->plugin_dir = defined('CCSP_MAILER_PLUGIN_DIR') ? rtrim(CCSP_MAILER_PLUGIN_DIR, '/') : plugin_dir_path(dirname(__FILE__, 2) . '/ccsp-mailer.php');
$this->is_prod = defined('CCSP_MAILER_PROD') && CCSP_MAILER_PROD;

add_action('admin_menu', array($this, 'register_menu'));
add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));

add_filter('admin_body_class', array($this, 'add_body_class'));
add_filter('show_admin_bar', array($this, 'hide_admin_bar'));
add_filter('script_loader_tag', array($this, 'make_module_script'), 10, 3);

add_action('admin_enqueue_scripts', array($this, 'prepare_spa_styles'), 999);
add_filter('print_styles_array', array($this, 'filter_spa_styles'), 999, 1);

add_action('wp_ajax_ccsp_avatar_upload', array($this, 'ajax_avatar_upload'));
add_action('wp_ajax_ccsp_avatar_delete', array($this, 'ajax_avatar_delete'));

add_action('wp_ajax_ccsp_alert_mark_read', array($this, 'ajax_alert_mark_read'));
add_action('wp_ajax_ccsp_alert_mark_all_read', array($this, 'ajax_alert_mark_all_read'));
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin database tables and dynamically constructed prepared SQL queries.

public function register_menu()
{
$icon = 'data:image/svg+xml;base64,' . base64_encode(
'<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
fill="none" stroke="#9ea3b8" stroke-width="2" stroke-linecap="round"
stroke-linejoin="round">
<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
<polyline points="22,6 12,13 2,6"/>
</svg>'
);

add_menu_page(
__('CloudCusp Mailer', 'ccsp-mailer'),
__('CloudCusp Mailer', 'ccsp-mailer'),
'manage_options',
$this->page_slug,
array($this, 'render_page'),
$icon,
26
);

add_submenu_page(
$this->page_slug,
__('Dashboard', 'ccsp-mailer'),
__('Dashboard', 'ccsp-mailer'),
'manage_options',
'ccsp-mailer-app',
array($this, 'render_page')
);

add_submenu_page(
$this->page_slug,
__('Campaigns', 'ccsp-mailer'),
__('Campaigns', 'ccsp-mailer'),
'manage_options',
'ccsp-mailer-app#/campaigns',
array($this, 'render_page')
);

add_submenu_page(
$this->page_slug,
__('Subscribers', 'ccsp-mailer'),
__('Subscribers', 'ccsp-mailer'),
'manage_options',
'ccsp-mailer-app#/contacts/subscriber',
array($this, 'render_page')
);

add_submenu_page(
$this->page_slug,
__('Lists & Groups', 'ccsp-mailer'),
__('Lists & Groups', 'ccsp-mailer'),
'manage_options',
'ccsp-mailer-app#/contacts/lists',
array($this, 'render_page')
);

add_submenu_page(
$this->page_slug,
__('Templates', 'ccsp-mailer'),
__('Templates', 'ccsp-mailer'),
'manage_options',
'ccsp-mailer-app#/templates',
array($this, 'render_page')
);

if ($this->is_pro_build()) {
add_submenu_page(
$this->page_slug,
__('Automations', 'ccsp-mailer'),
__('Automations', 'ccsp-mailer'),
'manage_options',
'ccsp-mailer-app#/automations',
array($this, 'render_page')
);}

add_submenu_page(
$this->page_slug,
__('Reports', 'ccsp-mailer'),
__('Reports', 'ccsp-mailer'),
'manage_options',
'ccsp-mailer-app#/reports',
array($this, 'render_page')
);

if ($this->is_pro_build()) {
add_submenu_page(
$this->page_slug,
__('Push Notifications', 'ccsp-mailer'),
__('Push Notifications', 'ccsp-mailer'),
'manage_options',
'ccsp-mailer-app#/push-notifications',
array($this, 'render_page')
);}

if ($this->is_pro_build()) {
add_submenu_page(
$this->page_slug,
__('Projects & Tasks', 'ccsp-mailer'),
__('Projects & Tasks', 'ccsp-mailer'),
'manage_options',
'ccsp-mailer-app#/projects-tasks',
array($this, 'render_page')
);}

add_submenu_page(
$this->page_slug,
__('Settings', 'ccsp-mailer'),
__('Settings', 'ccsp-mailer'),
'manage_options',
'ccsp-mailer-app#/settings',
array($this, 'render_page')
);

if ($this->is_pro_build()) {
add_submenu_page(
$this->page_slug,
__('License', 'ccsp-mailer'),
__('License', 'ccsp-mailer'),
'manage_options',
'ccsp-mailer-app#/license',
array($this, 'render_page')
);}

if ($this->is_pro_build()) {

}

}

public function render_page()
{
$pre = $this->get_preloader_config();
$logo_light = $pre['logoUrl'];
$logo_dark = $pre['logoUrlDark'] ? $pre['logoUrlDark'] : $pre['logoUrl'];
?>
<!-- ===== Anti-flicker theme script (runs BEFORE first paint) ===== -->
<!-- script block removed form here and bootstraped in teh js -->

<div id="ccsp-spa-app" class="ccsp-spa-root">

<!-- ============================================================
PRELOADER — paints immediately on first load.
Edit colors / logo / text from get_preloader_config() below
and the matching CSS rules in spa-shell.css (section 9).
============================================================ -->
<div id="ccsp-spa-preloader" class="ccsp-preloader"
data-light-logo="<?php echo esc_url($logo_light); ?>"
data-dark-logo="<?php echo esc_url($logo_dark); ?>">

<!-- Decorative animated background layers (purely cosmetic) -->
<div class="ccsp-preloader__bg" aria-hidden="true">
<span class="ccsp-preloader__orb ccsp-preloader__orb--1"></span>
<span class="ccsp-preloader__orb ccsp-preloader__orb--2"></span>
<span class="ccsp-preloader__orb ccsp-preloader__orb--3"></span>
</div>

<!-- Brand: logo image OR fallback brand mark ("CC") -->
<div class="ccsp-preloader__brand">
<?php if ($pre['showLogo'] && $logo_light): ?>
<img class="ccsp-preloader__logo"
src="<?php echo esc_url($logo_light); ?>"
onerror="this.style.display='none';var m=this.parentNode.querySelector('.ccsp-preloader__mark');if(m){m.style.display='inline-flex';}"
alt="<?php echo esc_attr($pre['brandText']); ?>">
<?php endif; ?>
<span class="ccsp-preloader__mark" style="<?php echo ($pre['showLogo'] && $logo_light) ? 'display:none;' : ''; ?>"><?php echo esc_html($pre['brandMark']); ?></span>
</div>

<!-- Spinner: dual-ring animated loader -->
<div class="ccsp-preloader__icon">
<div class="ccsp-preloader__spinner">
<span class="ccsp-preloader__spinner-ring"></span>
<span class="ccsp-preloader__spinner-ring"></span>
</div>
</div>

<!-- Loading text + animated progress dots -->
<div class="ccsp-preloader__text">
<div class="ccsp-preloader__primary"><?php echo esc_html($pre['primaryText']); ?></div>
<div class="ccsp-preloader__secondary"><?php echo esc_html($pre['secondaryText']); ?></div>
<div class="ccsp-preloader__dots" aria-hidden="true">
<span></span><span></span><span></span>
</div>
</div>

<!-- Error state (shown when JS sets .has-error on the preloader) -->
<div class="ccsp-preloader__error">
<div class="ccsp-preloader__error-icon"><i class="fas fa-exclamation"></i></div>
<div class="ccsp-preloader__error-title"><?php esc_html_e('Failed to load', 'ccsp-mailer'); ?></div>
<div class="ccsp-preloader__error-message" data-error-message>
<?php esc_html_e('The application could not be started. Please try again.', 'ccsp-mailer'); ?>
</div>
<button class="ccsp-preloader__error-retry" data-error-retry type="button">
<i class="fas fa-redo"></i>
<?php esc_html_e('Retry', 'ccsp-mailer'); ?>
</button>
</div>
</div>

</div>
<?php
}

public function enqueue_assets($hook)
{
if (!$this->is_spa_page($hook)) {
return;
}

$theme_script_file = trailingslashit(CCSP_MAILER_INCLUDES_DIR) . 'spa/theme-bootstrap.js';
$theme_script_url = trailingslashit(CCSP_MAILER_INCLUDES_URL) . 'spa/theme-bootstrap.js';

if (CCSP_MAILER_PROD) {
$theme_script_file = trailingslashit(CCSP_MAILER_INCLUDES_DIR) . 'spa/theme-bootstrap.min.js';
$theme_script_url = trailingslashit(CCSP_MAILER_INCLUDES_URL) . 'spa/theme-bootstrap.min.js';
}

wp_enqueue_script(
'ccsp-spa-theme-bootstrap',
$theme_script_url,
array(),
file_exists($theme_script_file) ? filemtime($theme_script_file) : $this->version,
false
);

if (class_exists('CCSP_Asset_Loader')) {
CCSP_Asset_Loader::register_import_maps();
}

wp_enqueue_editor();
wp_enqueue_media();

wp_enqueue_style(
'vue-flow-core-style',
$this->plugin_url . '/assets/esm/vue_flow/esm/style.css',
array(),
file_exists($this->plugin_dir . '/assets/esm/vue_flow/esm/style.css')
? filemtime($this->plugin_dir . '/assets/esm/vue_flow/esm/style.css')
: $this->version
);

wp_enqueue_style(
'vue-flow-theme-default-style',
$this->plugin_url . '/assets/esm/vue_flow/esm/theme-default.css',
array(),
file_exists($this->plugin_dir . '/assets/esm/vue_flow/esm/theme-default.css')
? filemtime($this->plugin_dir . '/assets/esm/vue_flow/esm/theme-default.css')
: $this->version
);

wp_enqueue_style(
'vue-flow-controls-css',
$this->plugin_url . '/assets/esm/vue_flow/esm/vue-flow-controls.css',
array(),
file_exists($this->plugin_dir . '/assets/esm/vue_flow/esm/vue-flow-controls.css')
? filemtime($this->plugin_dir . '/assets/esm/vue_flow/esm/vue-flow-controls.css')
: $this->version
);

wp_enqueue_style(
'vue-flow-minimap-css',
$this->plugin_url . '/assets/esm/vue_flow/esm/vue-flow-minimap.css',
array(),
file_exists($this->plugin_dir . '/assets/esm/vue_flow/esm/vue-flow-minimap.css')
? filemtime($this->plugin_dir . '/assets/esm/vue_flow/esm/vue-flow-minimap.css')
: $this->version
);

wp_enqueue_script('jquery');

wp_enqueue_style(
'ccsp-spa-element-plus',
$this->plugin_url . '/assets/css/elementplus.css',
array('ccsp-spa-shell'),
file_exists($this->plugin_dir . '/assets/css/elementplus.css')
? filemtime($this->plugin_dir . '/assets/css/elementplus.css')
: $this->version
);

$spa_dir = trailingslashit(CCSP_MAILER_INCLUDES_DIR) . 'spa/';
$spa_url = trailingslashit(CCSP_MAILER_INCLUDES_URL) . 'spa/';

if (CCSP_MAILER_PROD) {

$css_file = $spa_dir . 'spa-shell.min.css';
$css_url = $spa_url . 'spa-shell.min.css';

$js_file = $spa_dir . 'main.min.js';
$js_url = $spa_url . 'main.min.js';
} else {

$css_file = $spa_dir . 'spa-shell.css';
$css_url = $spa_url . 'spa-shell.css';

$js_file = $spa_dir . 'main.js';
$js_url = $spa_url . 'main.js';
}

wp_enqueue_style(
'ccsp-spa-shell',
$css_url,
array(),
file_exists($css_file) ? filemtime($css_file) : $this->version
);

wp_enqueue_script(
'ccsp-spa-main',
$js_url,
array(),
file_exists($js_file) ? filemtime($js_file) : $this->version,
true
);

wp_enqueue_style(
'ccsp-mailer-mjml-email-editor',
$this->plugin_url . '/assets/esm/mjml/dist/email-editor.css',
array('ccsp-spa-shell'),
file_exists(
$this->plugin_dir . '/assets/esm/mjml/dist/email-editor.css'
)
? filemtime($this->plugin_dir . '/assets/esm/mjml/dist/email-editor.css')
: $this->version
);

$config = $this->get_config();
wp_localize_script('ccsp-spa-main', 'CCSP_MAILER_SPA', $config);

$this->enqueue_module_assets();
}

private function get_spa_kept_style_handles()
{
return apply_filters(
'ccsp_spa_kept_style_handles',
array(

'dashicons',
'admin-bar',

'admin-menu',

'list-tables',
'media',
'wp-components',
'wp-commands',
'wp-color-picker',

'media-views',
'mediaelement',
'wp-mediaelement',
'imgareaselector',
'thickbox',
'editor-buttons',

'ccsp',
'ccspmailer',
'ccsp-spa',
'ccsp-spa-shell',
'vue-flow',
)
);
}

public function prepare_spa_styles($hook)
{
if (!$this->is_spa_page($hook)) {
return;
}

wp_enqueue_media();
wp_enqueue_editor();

wp_enqueue_style('dashicons');
wp_enqueue_style('admin-bar');
wp_enqueue_style('common');
wp_enqueue_style('forms');
wp_enqueue_style('admin-menu');
wp_enqueue_style('dashboard');
wp_enqueue_style('list-tables');
wp_enqueue_style('media');
wp_enqueue_style('media-views');
wp_enqueue_style('wp-components');
wp_enqueue_style('wp-commands');
wp_enqueue_style('wp-color-picker');
wp_enqueue_style('imgareaselector');
wp_enqueue_style('thickbox');

wp_enqueue_script('wp-color-picker');
wp_enqueue_script('wp-mediaelement');
wp_enqueue_script('media-views');

global $wp_styles;

if ($wp_styles instanceof WP_Styles) {
$wp_styles->do_concat = false;
}
}

public function filter_spa_styles($todo)
{
if (!$this->is_spa_page()) {
return $todo;
}

$allowed = $this->get_spa_kept_style_handles();
$filtered = array();

foreach ((array) $todo as $handle) {
if (in_array($handle, $allowed, true)) {
$filtered[] = $handle;
continue;
}

if (
strpos($handle, 'ccsp') === 0 ||
strpos($handle, 'ccspmailer') === 0 ||
strpos($handle, 'vue-flow') === 0
) {
$filtered[] = $handle;
}
}

return array_values(array_unique($filtered));
}

public function make_module_script( $tag, $handle, $src ) {
if ( 'ccsp-spa-main' !== $handle ) {
return $tag;
}
// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Adding type="module" attribute via script_loader_tag filter.
return '<script type="module" src="' . esc_url( $src ) . '"></script>' . "\n";
}

private function get_component_asset_groups()
{
return apply_filters('ccsp_spa_component_asset_groups', array(

'settings_components' => array(
array('handle' => 'ccspmailer-settings-businessinfo', 'module' => 'settings/core/businessinfo', 'type' => 'css'),
array('handle' => 'ccspmailer-settings-emailservice', 'module' => 'settings/core/emailservice', 'type' => 'css'),
array('handle' => 'ccspmailer-settings-senderidentity', 'module' => 'settings/core/senderidentity', 'type' => 'css'),
array('handle' => 'ccspmailer-settings-crmdigest', 'module' => 'settings/core/crmdigest', 'type' => 'css'),

array('handle' => 'ccspmailer-settings-general', 'module' => 'settings/management/general', 'type' => 'css'),
array('handle' => 'ccspmailer-settings-doubleoptin', 'module' => 'settings/management/doubleoptin', 'type' => 'css'),
array('handle' => 'ccspmailer-settings-compliance', 'module' => 'settings/management/compliance', 'type' => 'css'),
array('handle' => 'ccspmailer-settings-cronmanager', 'module' => 'settings/management/cronmanager', 'type' => 'css'),
array('handle' => 'ccspmailer-settings-cronflowbuilder', 'module' => 'settings/management/cronflowbuilder', 'type' => 'css'),
array('handle' => 'ccspmailer-settings-roles', 'module' => 'settings/management/roles', 'type' => 'css'),
array('handle' => 'ccspmailer-settings-userpreferences', 'module' => 'settings/management/user_preference', 'type' => 'css'),

array('handle' => 'ccspmailer-settings-systemtools', 'module' => 'settings/system/systemtools', 'type' => 'css'),
array('handle' => 'ccspmailer-settings-advanced', 'module' => 'settings/system/advancedsetting', 'type' => 'css'),
array('handle' => 'ccspmailer-settings-debug', 'module' => 'settings/system/debugview', 'type' => 'css'),

array('handle' => 'ccspmailer-settings-aiwriter', 'module' => 'settings/ai/aiwriter', 'type' => 'css'),
array('handle' => 'ccspmailer-settings-aiwriterui', 'module' => 'settings/ai/aiwriterui', 'type' => 'css'),

array('handle' => 'ccspmailer-settings-emailinbox', 'module' => 'inbox/email/inboxsettings', 'type' => 'css'),

array('handle' => 'ccspmailer-settings-email-editor', 'module' => 'components/emaileditorpane', 'type' => 'css'),
),

'campaign_components' => array(

array('handle' => 'ccspmailer-campaigns-page', 'module' => 'campaigns', 'type' => 'css'),
array('handle' => 'ccspmailer-campaign-all', 'module' => 'campall', 'type' => 'css'),
array('handle' => 'ccspmailer-campaign-normal', 'module' => 'campnorm', 'type' => 'css'),
array('handle' => 'ccspmailer-campaign-recurring', 'module' => 'camprecurring', 'type' => 'css'),
array('handle' => 'ccspmailer-campaign-sequence', 'module' => 'campsequence', 'type' => 'css'),

array('handle' => 'ccspmailer-campaign-email-editor', 'module' => 'components/emaileditorpane', 'type' => 'css'),
array('handle' => 'ccspmailer-campaign-email-recipient','module' => 'components/emailrecipientpane','type' => 'css'),
array('handle' => 'ccspmailer-campaign-email-subject', 'module' => 'components/emailsubjectpane', 'type' => 'css'),
array('handle' => 'ccspmailer-campaign-aiwriter', 'module' => 'settings/ai/aiwriterui', 'type' => 'css'),
),

'campaign_reports_normal' => array(
array('handle' => 'ccspmailer-normal-campaign-report-center', 'module' => 'campsinglereport/normal/normcampcenter', 'type' => 'css'),
array('handle' => 'ccspmailer-normal-campaign-report-dummy', 'module' => 'campsinglereport/normal/dummynorm', 'type' => 'css'),
array('handle' => 'ccspmailer-normal-campaign-report-overview', 'module' => 'campsinglereport/normal/overview/overview', 'type' => 'css'),
array('handle' => 'ccspmailer-normal-campaign-report-activity', 'module' => 'campsinglereport/normal/activity/activity', 'type' => 'css'),
array('handle' => 'ccspmailer-normal-campaign-report-recipients', 'module' => 'campsinglereport/normal/recipients/recipients', 'type' => 'css'),
array('handle' => 'ccspmailer-normal-campaign-report-abtest', 'module' => 'campsinglereport/normal/abtest/abtest', 'type' => 'css'),
array('handle' => 'ccspmailer-normal-campaign-report-templates', 'module' => 'campsinglereport/normal/templates/templates', 'type' => 'css'),
array('handle' => 'ccspmailer-normal-campaign-report-filters', 'module' => 'campsinglereport/normal/actions/filters', 'type' => 'css'),
),

'campaign_reports_recurring' => array(
array('handle' => 'ccspmailer-recurring-campaign-report-center', 'module' => 'campsinglereport/recurring/recurcampcenter', 'type' => 'css'),
array('handle' => 'ccspmailer-recurring-campaign-report-dummy', 'module' => 'campsinglereport/recurring/dummyrecur', 'type' => 'css'),
array('handle' => 'ccspmailer-recurring-campaign-report-overview', 'module' => 'campsinglereport/recurring/overview/overview', 'type' => 'css'),
array('handle' => 'ccspmailer-recurring-campaign-report-activity', 'module' => 'campsinglereport/recurring/activity/activity', 'type' => 'css'),
array('handle' => 'ccspmailer-recurring-campaign-report-recipients', 'module' => 'campsinglereport/recurring/recipients/recipients', 'type' => 'css'),
array('handle' => 'ccspmailer-recurring-campaign-report-abtest', 'module' => 'campsinglereport/recurring/abtest/abtest', 'type' => 'css'),
array('handle' => 'ccspmailer-recurring-campaign-report-templates', 'module' => 'campsinglereport/recurring/templates/templates', 'type' => 'css'),
array('handle' => 'ccspmailer-recurring-campaign-report-filters', 'module' => 'campsinglereport/recurring/actions/filters', 'type' => 'css'),
),

'campaign_reports_sequence' => array(
array('handle' => 'ccspmailer-sequence-campaign-report-center', 'module' => 'campsinglereport/sequence/seqcampcenter', 'type' => 'css'),
array('handle' => 'ccspmailer-sequence-campaign-report-dummy', 'module' => 'campsinglereport/sequence/dummyseq', 'type' => 'css'),
array('handle' => 'ccspmailer-sequence-campaign-report-overview', 'module' => 'campsinglereport/sequence/overview/overview', 'type' => 'css'),
array('handle' => 'ccspmailer-sequence-campaign-report-activity', 'module' => 'campsinglereport/sequence/activity/activity', 'type' => 'css'),
array('handle' => 'ccspmailer-sequence-campaign-report-recipients', 'module' => 'campsinglereport/sequence/recipients/recipients', 'type' => 'css'),
array('handle' => 'ccspmailer-sequence-campaign-report-opens', 'module' => 'campsinglereport/sequence/opens/opens', 'type' => 'css'),
array('handle' => 'ccspmailer-sequence-campaign-report-clicks', 'module' => 'campsinglereport/sequence/clicks/clicks', 'type' => 'css'),
array('handle' => 'ccspmailer-sequence-campaign-report-abtest', 'module' => 'campsinglereport/sequence/abtest/abtest', 'type' => 'css'),
array('handle' => 'ccspmailer-sequence-campaign-report-templates', 'module' => 'campsinglereport/sequence/templates/templates', 'type' => 'css'),
array('handle' => 'ccspmailer-sequence-campaign-report-filters', 'module' => 'campsinglereport/sequence/actions/filters', 'type' => 'css'),
),

'subscriber_components' => array(
array(
'handle' => 'ccspmailer-subscriber-table',
'module' => 'subscriber',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-subscriber-email-editor',
'module' => 'components/emaileditorpane',
'type' => 'css',
),
),

'audience_components' => array(
array(
'handle' => 'ccspmailer-lists-groups',
'module' => 'lists-groups',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-lists',
'module' => 'lists',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-tags',
'module' => 'tags',
'type' => 'css',
),

array(
'handle' => 'ccspmailer-list-verification',
'module' => 'listverification',
'type' => 'css',
),

),

'segment_builder_components' => array(
array(
'handle' => 'ccspmailer-segment-builder',
'module' => 'components/segmentbuilder',
'type' => 'css',
),
),
'list_builder_components' => array(
array(
'handle' => 'ccspmailer-list-builder',
'module' => 'listbuild',
'type' => 'css',
),
),

'automation_components' => array(
array(
'handle' => 'ccspmailer-automation-editor',
'module' => 'automation/automationeditor',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-automation-overall-analytics',
'module' => 'automation/analytics/overall',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-automation-email-recipient',
'module' => 'components/emailrecipientpane',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-automation-email-subject',
'module' => 'components/emailsubjectpane',
'type' => 'css',
),
),

'reports_components' => array(
array(
'handle' => 'ccspmailer-centralreport',
'module' => 'centralreport/reportcenter',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-overview-report',
'module' => 'centralreport/overview/overviewreport',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-subscriber-report',
'module' => 'centralreport/subscriber/subscriberreport',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-email-report',
'module' => 'centralreport/email/emailreport',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-database-report',
'module' => 'centralreport/database/dbreport',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-system-report',
'module' => 'centralreport/database/systemreport',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-activitylog-report',
'module' => 'centralreport/activitylog/activitylogreport',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-smartlink-analytics-report',
'module' => 'centralreport/smartlink/smartlinkanalytics',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-incoming-webhook-report',
'module' => 'centralreport/webhooks/incomingwh',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-outgoing-webhook-report',
'module' => 'centralreport/webhooks/outgoingwh',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-push-devices',
'module' => 'pushnotify/devices/devices',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-push-analytics',
'module' => 'pushnotify/analytics/analytics',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-automation-overall-analytics',
'module' => 'automation/analytics/overall',
'type' => 'css',
),
),

'template_components' => array(

array(
'handle' => 'ccspmailer-template-center',
'module' => 'templatecenter',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-template',
'module' => 'template',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-template-subscribeforms',
'module' => 'template_subscribeform',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-email-editor',
'module' => 'components/emaileditorpane',
'type' => 'css',
),

array(
'handle' => 'ccspmailer-settings-aiwriterui',
'module' => 'settings/ai/aiwriterui',
'type' => 'css',
),
),

'inbox_components' => array(
array(
'handle' => 'ccspmailer-inbox-center',
'module' => 'inbox/inboxcenter',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-email-inbox',
'module' => 'inbox/email/emailinbox',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-inbox-settings',
'module' => 'inbox/email/inboxsettings',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-inbox-email-editor',
'module' => 'components/emaileditorpane',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-inbox-aiwriter',
'module' => 'settings/ai/aiwriterui',
'type' => 'css',
),
),

'push_notification_components' => array(
array(
'handle' => 'ccspmailer-pn-center',
'module' => 'pushnotify/pushnotifycenter',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-pn-dummy',
'module' => 'pushnotify/dummypn',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-pn-general',
'module' => 'pushnotify/general/general',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-pn-fcm',
'module' => 'pushnotify/firebaseconfig/fcmconfig',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-pn-subscription-prompt',
'module' => 'pushnotify/subsprompt/subscriptionprompt',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-pn-topics',
'module' => 'pushnotify/topics/topics',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-pn-tags',
'module' => 'pushnotify/tags/tags',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-pn-advanced',
'module' => 'pushnotify/advanced/advanced',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-pn-devices',
'module' => 'pushnotify/devices/devices',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-pn-analytics',
'module' => 'pushnotify/analytics/analytics',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-pn-single-analytics',
'module' => 'pushnotify/analytics/singleanalytics',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-pn-campaign',
'module' => 'pushnotify/campaign/campaign',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-pn-campaign-wizard',
'module' => 'pushnotify/campaign/PushNotificationCampaignWizard',
'type' => 'css',
),
),

'Integration_page_components' => array(
array(
'handle' => 'ccspmailer-integrations-center',
'module' => 'integration/integration',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-outgoing-webhooks',
'module' => 'integration/webhook/outgoing-webhook',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-incoming-webhooks',
'module' => 'integration/webhook/incoming-webhook',
'type' => 'css',
),
),

'aicenter_components' => array(
array(
'handle' => 'ccspmailer-ai-center',
'module' => 'aicenter',
'type' => 'css',
),
),

'smartlink_components' => array(
array(
'handle' => 'ccspmailer-smartlink-center',
'module' => 'smartlinkcenter',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-smartlink',
'module' => 'smartlink',
'type' => 'css',
),
),

'tasks_components' => array(
array(
'handle' => 'ccspmailer-task-center',
'module' => 'tasks/taskcenter',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-all-tasks',
'module' => 'tasks/taskmodule/alltask',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-my-tasks',
'module' => 'tasks/taskmodule/mytask',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-task-calendar',
'module' => 'tasks/taskmodule/calendar',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-task-detail',
'module' => 'tasks/taskmodule/taskdetail',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-task-form',
'module' => 'tasks/taskmodule/taskform',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-task-settings',
'module' => 'tasks/taskmodule/tasksetting',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-task-activity-log',
'module' => 'tasks/taskmodule/taskactivitylog',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-all-projects',
'module' => 'tasks/projects/allprojects',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-project-details',
'module' => 'tasks/projects/projectdetails',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-project-form',
'module' => 'tasks/projects/createeditprojects',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-project-settings',
'module' => 'tasks/projects/projectsettings',
'type' => 'css',
),
),

'whatsapp_components' => array(
array(
'handle' => 'ccspmailer-whatsapp-general',
'module' => 'whatsapp/general/general',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-whatsapp-api',
'module' => 'whatsapp/api/api',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-whatsapp-webhook',
'module' => 'whatsapp/webhook/webhook',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-whatsapp-senders',
'module' => 'whatsapp/senders/senders',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-whatsapp-templates',
'module' => 'whatsapp/templates/template',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-whatsapp-campaigns',
'module' => 'whatsapp/campaigns/campaign',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-whatsapp-campaign-create',
'module' => 'whatsapp/campaigns/campaigncreate',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-whatsapp-campaign-analytics',
'module' => 'whatsapp/campaigns/campaignanalytics',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-whatsapp-analytics',
'module' => 'whatsapp/analytics/analytics',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-whatsapp-conversations',
'module' => 'whatsapp/conversation/conversation',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-whatsapp-autoresponders',
'module' => 'whatsapp/conversation/autoresponder',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-whatsapp-suggested-replies',
'module' => 'whatsapp/conversation/suggestedreplies',
'type' => 'css',
),
array(
'handle' => 'ccspmailer-whatsapp-activity-log',
'module' => 'whatsapp/activitylog/activitylog',
'type' => 'css',
),
),

));
}

private function get_extra_localizations()
{
$extras = array();

$extras[] = array(
'handle' => 'ccspmailer-spa-campaigns',
'var' => 'ccspmailerSequenceData',
'data' => array(
'nonce' => wp_create_nonce('ccspmailer_sequence_nonce'),
'pluginUrl' => CCSP_MAILER_PLUGIN_URL,
'adminUrl' => admin_url('admin-ajax.php'),
),
'used_by' => 'campsequence.js, components/emaileditorpane.js, settings/ai/aiwriterui.js',
);

if (class_exists('CCSP_Mailer_AIWriter_Settings_API')) {
$aiwriter_settings_api = CCSP_Mailer_AIWriter_Settings_API::instance();
$extras[] = array(
'handle' => 'ccspmailer-spa-campaigns',
'var' => 'CCSPAIWriterSettings',
'data' => $aiwriter_settings_api->localize_settings(),
'used_by' => 'settings/ai/aiwriterui.js, settings/ai/aiwriter.js',
);
}

if (class_exists('CCSP_Mailer_AIWriter_UI_API')) {
$aiwriter_ui_api = CCSP_Mailer_AIWriter_UI_API::instance();

$extras[] = array(
'handle' => 'ccspmailer-spa-aiwriter',
'var' => 'CCSPAIWriterUI',
'data' => $aiwriter_ui_api->localize_settings(),
'used_by' => 'settings/ai/aiwriterui.js',
);
}

if (class_exists('CCSP_Mailer_Permission_API')) {
$permission_api = CCSP_Mailer_Permission_API::instance();

$extras[] = array(
'handle' => 'ccsp-spa-main',
'var' => 'CCSPMailerPermissions',
'data' => $permission_api->localize_settings(),
'used_by' => 'settings/management/roles.js',
);
}

if (class_exists('CCSP_Mailer_AllTasks')) {
$extras[] = array(
'handle' => 'ccspmailer-spa-projects-tasks',
'var' => 'ATK_AllTasksConfig',
'data' => CCSP_Mailer_AllTasks::instance()->localize_settings_alltasks(),
'used_by' => 'alltask.js',
);
}

if (class_exists('CCSP_Mailer_MyTasks')) {
$extras[] = array(
'handle' => 'ccspmailer-spa-projects-tasks',
'var' => 'ATK_MyTasksConfig',
'data' => CCSP_Mailer_MyTasks::instance()->localize_settings_mytask(),
'used_by' => 'mytask.js',
);
}

if (class_exists('CCSP_Mailer_CalendarTask')) {
$extras[] = array(
'handle' => 'ccspmailer-spa-projects-tasks',
'var' => 'ATK_CalendarConfig',
'data' => CCSP_Mailer_CalendarTask::instance()->localize_settings_calendartask(),
'used_by' => 'calendar.js',
);
}

if (class_exists('CCSP_Mailer_TaskDetail')) {
$extras[] = array(
'handle' => 'ccspmailer-spa-projects-tasks',
'var' => 'ATK_TaskDetailsConfig',
'data' => CCSP_Mailer_TaskDetail::instance()->localize_settings_taskdetail(),
'used_by' => 'taskdetail.js',
);
}

if (class_exists('CCSP_Mailer_TaskForm')) {
$extras[] = array(
'handle' => 'ccspmailer-spa-projects-tasks',
'var' => 'ATK_TaskFormConfig',
'data' => CCSP_Mailer_TaskForm::instance()->localize_settings_taskform(),
'used_by' => 'taskform.js',
);
}

if (class_exists('CCSP_Mailer_Task_Setting')) {
$extras[] = array(
'handle' => 'ccspmailer-spa-projects-tasks',
'var' => 'ATK_TaskSettingsConfig',
'data' => CCSP_Mailer_Task_Setting::instance()->localize_settings(),
'used_by' => 'tasksetting.js',
);
}

if (class_exists('CCSP_Mailer_Task_ActivityLog')) {
$extras[] = array(
'handle' => 'ccspmailer-spa-projects-tasks',
'var' => 'ATK_TaskActivityLogConfig',
'data' => CCSP_Mailer_Task_ActivityLog::instance()->localize_activity_log(),
'used_by' => 'taskactivitylog.js',
);
}

if (class_exists('CCSP_Mailer_AllProjects')) {
$extras[] = array(
'handle' => 'ccspmailer-spa-projects-tasks',
'var' => 'ATK_AllProjectsConfig',
'data' => CCSP_Mailer_AllProjects::instance()->localize_all_projects(),
'used_by' => 'allprojects.js',
);
}

if (class_exists('CCSP_Mailer_ProjectDetails')) {
$extras[] = array(
'handle' => 'ccspmailer-spa-projects-tasks',
'var' => 'ATK_ProjectDetailsConfig',
'data' => CCSP_Mailer_ProjectDetails::instance()->localize_project_details(),
'used_by' => 'projectdetails.js',
);
}

if (class_exists('CCSP_Mailer_CreateEditProject')) {
$extras[] = array(
'handle' => 'ccspmailer-spa-projects-tasks',
'var' => 'ATK_CreateEditProjectConfig',
'data' => CCSP_Mailer_CreateEditProject::instance()->localize_create_edit_project(),
'used_by' => 'createeditprojects.js',
);
}

if (class_exists('CCSP_Mailer_ProjectSettings')) {
$extras[] = array(
'handle' => 'ccspmailer-spa-projects-tasks',
'var' => 'ATK_ProjectSettingsConfig',
'data' => CCSP_Mailer_ProjectSettings::instance()->localize_project_settings(),
'used_by' => 'projectsettings.js',
);
}

return apply_filters('ccsp_spa_extra_localizations', $extras);
}

private function enqueue_module_assets()
{
$modules = $this->get_modules_config();
if (empty($modules)) {
return;
}

$by_group = array();
foreach ($modules as $key => $mod) {

if (!empty($mod['gated'])) {
continue;
}
$group = isset($mod['group']) ? $mod['group'] : 'Other';
if (!isset($by_group[$group])) {
$by_group[$group] = array();
}
$by_group[$group][] = array(
'handle' => 'ccspmailer-spa-' . $key,
'module' => isset($mod['path']) ? $mod['path'] : $key,
'type' => 'both',
);
}
foreach ($by_group as $group_assets) {
$this->enqueue_asset_group($group_assets);
}

foreach ($this->get_component_asset_groups() as $group_assets) {
$this->enqueue_asset_group($group_assets);
}

foreach ($modules as $key => $mod) {

if (!empty($mod['gated'])) {
continue;
}
if (empty($mod['localize']) || empty($mod['localize']['var']) || !isset($mod['localize']['data'])) {
continue;
}
$this->localize_with_fallback(
'ccspmailer-spa-' . $key,
$mod['localize']['var'],
$mod['localize']['data']
);
}
foreach ($this->get_extra_localizations() as $extra) {
if (!isset($extra['data'])) {
continue;
}
$this->localize_with_fallback($extra['handle'], $extra['var'], $extra['data']);
}
}

private function enqueue_asset_group($assets)
{
if (empty($assets)) {
return;
}
if (class_exists('CCSP_Asset_Loader')) {
CCSP_Asset_Loader::enqueue_assets($assets);
} else {
$this->fallback_enqueue_assets($assets);
}
}

private function localize_with_fallback( $handle, $var, $data ) {
if ( empty( $var ) || ! isset( $data ) ) {
return;
}
$safe_var = preg_replace( '/[^a-zA-Z0-9_$]/', '', (string) $var );
if ( '' === $safe_var ) {
return;
}
wp_localize_script( $handle, $safe_var, $data );
wp_print_inline_script_tag( 'window.' . $safe_var . ' = ' . wp_json_encode( $data ) . ';' );
}

private function fallback_enqueue_assets($assets = array())
{
if (empty($assets)) {
return;
}
foreach ($assets as $asset) {
$handle = isset($asset['handle']) ? $asset['handle'] : '';
$module = isset($asset['module']) ? $asset['module'] : '';
$type = isset($asset['type']) ? $asset['type'] : 'both';
if (empty($handle) || empty($module)) {
continue;
}

if ($type === 'css' || $type === 'both') {
list($css_url, $css_ver, $css_exists) = $this->resolve_direct_asset($module, 'css');
if ($css_exists) {
wp_enqueue_style($handle . '-css', $css_url, array(), $css_ver);
}
}

if ($type === 'js' || $type === 'both') {
list($js_url, $js_ver, $js_exists) = $this->resolve_direct_asset($module, 'js');
if ($js_exists) {
wp_enqueue_script($handle, $js_url, array(), $js_ver, true);
add_filter('script_loader_tag', function ($tag, $h) use ($handle) {
if ($h === $handle) {
$tag = str_replace('<script ', '<script type="module" ', $tag);
}
return $tag;
}, 10, 2);
}
}
}
}

private function resolve_direct_asset($module, $type = 'js')
{
if ($this->is_prod) {
$ext = $type === 'js' ? '.min.js' : '.min.css';
$file = $this->plugin_dir . '/assets/dist/' . $module . $ext;
$url = $this->plugin_url . '/assets/dist/' . $module . $ext;
} else {
$ext = $type === 'js' ? '.js' : '.css';
$file = $this->plugin_dir . '/assets/src/tables/' . $module . $ext;
$url = $this->plugin_url . '/assets/src/tables/' . $module . $ext;
}
$exists = file_exists($file);
$ver = $exists ? filemtime($file) : $this->version;
return array($url, $ver, $exists);
}

public function add_body_class($classes)
{
if (!$this->is_spa_page()) {
return $classes;
}
$classes .= ' ccsp-spa-page';

if ($this->is_comfortable_layout()) {
$classes .= ' ccsp-comfortable';
} else {
$classes .= ' ccsp-fullscreen';
}

$flags = $this->get_layout_flags();
if (!$flags['use_leftside_nav']) {
$classes .= ' ccsp-no-sidebar';
}
if (!$flags['use_ccsp_footer']) {
$classes .= ' ccsp-no-footer';
}
return $classes;
}

public function hide_admin_bar($show)
{
if (!$this->is_spa_page()) {
return $show;
}

if ($this->is_comfortable_layout()) {
return $show;
}
return false;
}

private function get_layout_flags()
{
$use_nav = defined('CCSP_USE_LEFTSIDE_NAV') ? (bool) CCSP_USE_LEFTSIDE_NAV : true;
$use_ft = defined('CCSP_USE_CCSP_FOOTER') ? (bool) CCSP_USE_CCSP_FOOTER : true;

$flags = array(
'use_leftside_nav' => $use_nav,
'use_ccsp_footer' => $use_ft,
);

return apply_filters('ccsp_spa_layout_flags', $flags);
}

private function get_layout_mode() {
$mode = 'fullscreen';

if (isset($_COOKIE['ccsp_spa_layout']) && is_string($_COOKIE['ccsp_spa_layout'])) {
$raw = sanitize_key(wp_unslash($_COOKIE['ccsp_spa_layout']));

if (in_array($raw, array('fullscreen', 'comfortable'), true)) {
$mode = $raw;
}
}

return apply_filters('ccsp_spa_layout_mode', $mode);
}

// // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

private function get_sanitized_request_nonce($key) {
if (!isset($_REQUEST[$key]) || !is_string($_REQUEST[$key])) {
return '';
}

return sanitize_text_field(wp_unslash($_REQUEST[$key]));
}

private function is_comfortable_layout()
{
return $this->get_layout_mode() === 'comfortable';
}

private function get_header_nav_config()
{
$nav = array(

array(
'label' => __('Dashboard', 'ccsp-mailer'),
'icon' => 'fa-tachometer-alt',
'to' => array('name' => 'dashboard'),
),

array(
'label' => __('Campaigns', 'ccsp-mailer'),
'icon' => 'fa-bullhorn',
'to' => array('name' => 'campaigns'),

'children' => array(
array('label' => __('All Campaigns', 'ccsp-mailer'), 'icon' => 'fa-list', 'to' => array('name' => 'campaigns')),
array('label' => __('Create Campaign', 'ccsp-mailer'), 'icon' => 'fa-plus-circle', 'to' => array('name' => 'campaigns.create')),
array('label' => __('Normal', 'ccsp-mailer'), 'icon' => 'fa-mail-bulk', 'to' => array('name' => 'campaigns.normal')),
array('label' => __('Recurring', 'ccsp-mailer'), 'icon' => 'fa-sync-alt', 'to' => array('name' => 'campaigns.recurring')),
array('label' => __('Sequence', 'ccsp-mailer'), 'icon' => 'fa-stream', 'to' => array('name' => 'campaigns.sequence')),
),
),

array(
'label' => __('Smart Links', 'ccsp-mailer'),
'icon' => 'fa-link',
'to' => array('name' => 'smart-links'),
),

array(
'label' => __('Contacts', 'ccsp-mailer'),
'icon' => 'fa-users',

'aggregate' => false,
'children' => array(
array(
'label' => __('Subscriber', 'ccsp-mailer'),
'icon' => 'fa-user-tag',
'to' => array('name' => 'contacts.subscriber'),
),

array(
'label' => __('Lists', 'ccsp-mailer'),
'icon' => 'fa-list-ul',
'to' => array('name' => 'contacts.lists'),
),
array(
'label' => __('Tags', 'ccsp-mailer'),
'icon' => 'fa-tag',
'to' => array('name' => 'contacts.tags'),
),
array(
'label' => __('List Verification', 'ccsp-mailer'),
'icon' => 'fa-shield-alt',
'to' => array('name' => 'contacts.list-verification'),
),
array(
'label' => __('Dynamic Segments', 'ccsp-mailer'),
'icon' => 'fa-filter',
'to' => array('name' => 'contacts.segments'),
),

array(
'label' => __('Companies', 'ccsp-mailer'),
'icon' => 'fa-building',
'to' => array('name' => 'contacts.companies'),
),

),
),

array(
'label' => __('Automations', 'ccsp-mailer'),
'icon' => 'fa-project-diagram',
'to' => array('name' => 'automations'),
'badge' => array('text' => __('Beta', 'ccsp-mailer'), 'type' => 'beta'),
),

array(
'label' => __('Reports', 'ccsp-mailer'),
'icon' => 'fa-chart-pie',
'to' => array('name' => 'reports'),
'badge' => array('text' => 'New', 'type' => 'new'),
),

array(
'label' => __('Templates', 'ccsp-mailer'),
'icon' => 'fa-file-alt',
'to' => array('name' => 'templates'),
'children' => array(
array(
'label' => __('Email Templates', 'ccsp-mailer'),
'icon' => 'fa-envelope',
'to' => array('name' => 'templates'),
),

),
),

array(
'label' => __('Forms', 'ccsp-mailer'),
'icon' => 'fa-pencil-alt',
'to' => array('name' => 'forms'),
'children' => array(
array(
'label' => __('Built-in', 'ccsp-mailer'),
'icon' => 'fa-user-plus',
'to' => array('name' => 'forms.builtin'),
),
array(
'label' => __('External', 'ccsp-mailer'),
'icon' => 'fa-external-link-alt',
'to' => array('name' => 'forms.external'),
),
),
),

array(
'label' => __('Email Inbox', 'ccsp-mailer'),
'icon' => 'fa-inbox',
'to' => array('name' => 'email-inbox'),
),

array(
'label' => __('Push Notifications', 'ccsp-mailer'),
'icon' => 'fa-bell',
'to' => array('name' => 'push-notifications'),
),

array(
'label' => __('Integrations', 'ccsp-mailer'),
'icon' => 'fa-plug',
'to' => array('name' => 'integrations'),
'children' => array(
array(
'label' => __('Outgoing Webhooks', 'ccsp-mailer'),
'icon' => 'fa-arrow-alt-circle-up',
'to' => array('name' => 'integrations.outgoing'),
),
array(
'label' => __('Incoming Webhooks', 'ccsp-mailer'),
'icon' => 'fa-arrow-alt-circle-down',
'to' => array('name' => 'integrations.incoming'),
),
),
),

array(
'label' => __('Email Activities', 'ccsp-mailer'),
'icon' => 'fa-envelope',
'to' => array('name' => 'email-activities'),
'children' => array(
array(
'label' => __('Email Activities', 'ccsp-mailer'),
'icon' => 'fa-envelope',
'to' => array('name' => 'email-activities'),
),
array(
'label' => __('Provider Logs', 'ccsp-mailer'),
'icon' => 'fa-server',
'to' => array('name' => 'email-activities.provider-logs'),
),
),
),

array(
'label' => __('AI', 'ccsp-mailer'),
'icon' => 'fa-brain',
'to' => array('name' => 'ai'),
'children' => array(
array(
'label' => __('AI Writer', 'ccsp-mailer'),
'icon' => 'fa-feather-alt',
'to' => array('name' => 'aiwriter'),
'badge' => array(
'text' => __('New', 'ccsp-mailer'),
'type' => 'new',
),
),
),
),

array(
'label' => __('Projects & Tasks', 'ccsp-mailer'),
'icon' => 'fa-tasks',
'to' => array('name' => 'projects-tasks'),
'children' => array(
array(
'label' => __('All Projects', 'ccsp-mailer'),
'icon' => 'fa-project-diagram',
'to' => array('name' => 'projects-tasks.projects'),
),
array(
'label' => __('All Tasks', 'ccsp-mailer'),
'icon' => 'fa-tasks',
'to' => array('name' => 'projects-tasks.tasks'),
),
array(
'label' => __('My Tasks', 'ccsp-mailer'),
'icon' => 'fa-user-check',
'to' => array('name' => 'projects-tasks.my-tasks'),
),
array(
'label' => __('Calendar', 'ccsp-mailer'),
'icon' => 'fa-calendar-alt',
'to' => array('name' => 'projects-tasks.calendar'),
),
array(
'label' => __('Activity Log', 'ccsp-mailer'),
'icon' => 'fa-history',
'to' => array('name' => 'projects-tasks.activity-log'),
),
array(
'label' => __('Settings', 'ccsp-mailer'),
'icon' => 'fa-cog',
'to' => array('name' => 'projects-tasks.settings'),
),
),
),

);

return apply_filters('ccsp_spa_header_nav', $nav);
}

private function get_header_nav_max_visible()
{
$max = 4;
if (defined('CCSP_HEADER_NAV_MAX_VISIBLE')
&& is_int(CCSP_HEADER_NAV_MAX_VISIBLE)
&& CCSP_HEADER_NAV_MAX_VISIBLE > 0) {
$max = (int) CCSP_HEADER_NAV_MAX_VISIBLE;
}
return (int) apply_filters('ccsp_spa_header_nav_max_visible', $max);
}

private function get_menu_counts_config()
{

$ttl = (int) apply_filters('ccsp_spa_menu_counts_ttl', 5 * MINUTE_IN_SECONDS);
$cache_key = 'ccsp_spa_menu_counts_' . get_current_user_id();

$cached = get_transient($cache_key);
if (is_array($cached)) {

return apply_filters('ccsp_spa_menu_counts', $cached);
}

$sources = $this->get_menu_count_sources();
$sources = apply_filters('ccsp_spa_menu_count_sources', $sources);

$counts = array();
foreach ($sources as $key => $source) {
$counts[$key] = $this->resolve_menu_count($key, $source);
}

$out = array();
foreach ($counts as $key => $value) {
if (is_numeric($value) && (int) $value > 0) {
$out[$key] = (int) $value;
}
}

set_transient($cache_key, $out, $ttl);
return apply_filters('ccsp_spa_menu_counts', $out);
}

private function get_menu_count_sources()
{
global $wpdb;

return array(

'contacts.lists' => array(

'table' => $wpdb->prefix . 'ccspmailer_lists',
'column' => 'id',

'where' => 'created_at IS NOT NULL',
),
'contacts.tags' => array(
'table' => $wpdb->prefix . 'ccspmailer_tags',
'column' => 'id',
),
'contacts.segments' => array(
'table' => $wpdb->prefix . 'ccspmailer_segments',
'column' => 'id',
'where' => 'deleted_at IS NULL',
),
'contacts.companies' => array(
'table' => $wpdb->prefix . 'ccspmailer_companies',
'column' => 'id',
),
'contacts.subscriber' => array(
'table' => $wpdb->prefix . 'ccspmailer_subscribers',
'column' => 'id',
'where' => 'status = "active"',
),

'templates' => array(

'post_type' => 'ccsp_email_template',
'status' => 'publish',
),

);
}

private function resolve_menu_count($key, $source)
{
if (!is_array($source) || empty($source)) {
return 0;
}
try {

if (!empty($source['table'])) {
return $this->count_table($source);
}

if (!empty($source['callback'])) {
return $this->count_callback($source);
}

if (!empty($source['post_type'])) {
return $this->count_post_type($source);
}
} catch (Exception $e) {

if (function_exists('error_log')) {
;
}
return 0;
}
return 0;
}

private function count_table($source)
{
global $wpdb;
$table = isset($source['table']) ? sanitize_text_field($source['table']) : '';
$column = isset($source['column']) ? sanitize_text_field($source['column']) : '*';
$where = isset($source['where']) ? trim($source['where']) : '';

if ($table === '' || !$this->table_exists($table)) {
return 0;
}

if ($column !== '*' && !$this->column_exists($table, $column)) {
$column = '*';
}

$sql = 'SELECT COUNT(' . $column . ') FROM `' . $table . '`';

if ($where !== '') {
$sql .= ' WHERE ' . $where;
}

// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared — table/column

$n = $wpdb->get_var($sql);
return (int) $n;
}

private function count_callback($source)
{
$cb = $source['callback'];
$args = isset($source['args']) ? $source['args'] : array();
if (is_string($cb) && function_exists($cb)) {
return (int) call_user_func_array($cb, $args);
}
if (is_array($cb) && count($cb) === 2) {
$class = $cb[0];
$method = $cb[1];

if (is_string($class) && method_exists($class, $method)) {
return (int) call_user_func_array($cb, $args);
}

if (is_string($class) && method_exists($class, 'instance') && method_exists($class, $method)) {
$inst = call_user_func(array($class, 'instance'));
return (int) call_user_func_array(array($inst, $method), $args);
}
}
return 0;
}

private function count_post_type($source)
{
$pt = isset($source['post_type']) ? sanitize_key($source['post_type']) : '';
$status = isset($source['status']) ? sanitize_key($source['status']) : 'publish';
if ($pt === '' || !post_type_exists($pt)) {
return 0;
}
$counts = wp_count_posts($pt);
if (!isset($counts->$status)) {

$sum = 0;
foreach ($counts as $s => $n) { if ($s !== 'trash') $sum += (int) $n; }
return $sum;
}
return (int) $counts->$status;
}

private function table_exists($table)
{
global $wpdb;

static $cache = array();
if (isset($cache[$table])) return $cache[$table];
// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
$r = $wpdb->get_var($wpdb->prepare(
'SHOW TABLES LIKE %s',
$table
));
$cache[$table] = ($r === $table);
return $cache[$table];
}

private function column_exists($table, $column)
{
global $wpdb;
static $cache = array();
$ck = $table . '.' . $column;
if (isset($cache[$ck])) return $cache[$ck];
// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
$r = $wpdb->get_var($wpdb->prepare(
'SHOW COLUMNS FROM `' . $table . '` LIKE %s',
$column
));
$cache[$ck] = ($r === $column);
return $cache[$ck];
}

public function invalidate_menu_counts()
{
$cache_key = 'ccsp_spa_menu_counts_' . get_current_user_id();
delete_transient($cache_key);
}

private function get_license_is_valid()
{
if (!defined('CCSP_MAILER_ISPRO') || CCSP_MAILER_ISPRO !== true) {
return false;
}

$admin_class = 'CCSP_Mailer_Admin';

if (
!class_exists($admin_class)
|| !method_exists($admin_class, 'get_license_status')
) {
return false;
}

try {
$admin = new $admin_class();
$status = $admin->get_license_status();

return is_array($status) && !empty($status['is_valid']);
} catch (\Throwable $e) {
return false;
}
}

private function get_license_localization_data()
{
$status_local = array(
'status' => 'unregistered',
'license_key' => '',
'expires' => '',
);

$status_remote = null;

if (defined('CCSP_MAILER_UPDATER_NAMESPACE')) {
$ns = trim(
CCSP_MAILER_UPDATER_NAMESPACE,
"\\ \t\n\r\0\x0B"
);

$fluent_class = '\\' . $ns . '\\FluentLicensing';

if (class_exists($fluent_class)) {
try {
$lic = $fluent_class::getInstance();
$saved_status = $lic->getStatus(false);

if (is_array($saved_status)) {
$status_local = array_merge($status_local, $saved_status);
}
} catch (Throwable $e) {
$status_local['status'] = 'error';
}
}
}

$license_key = isset($status_local['license_key'])
? (string) $status_local['license_key']
: '';

if ($license_key !== '') {
$length = strlen($license_key);

if ($length > 8) {
$masked_key =
substr($license_key, 0, 4)
. str_repeat('*', $length - 8)
. substr($license_key, -4);
} else {
$masked_key = str_repeat('*', $length);
}
} else {
$masked_key = '';
}

$latest_version = '';
$update_transient = get_site_transient('update_plugins');

$plugin_dir = defined('CCSP_MAILER_PLUGIN_DIR')
? rtrim(CCSP_MAILER_PLUGIN_DIR, '/\\') . '/ccsp-mailer.php'
: '';

if ($plugin_dir !== '') {
$plugin_basename = plugin_basename($plugin_dir);

if (
$update_transient
&& !empty($update_transient->response[$plugin_basename])
&& !empty($update_transient->response[$plugin_basename]->new_version)
) {
$latest_version = (string) $update_transient
->response[$plugin_basename]
->new_version;
}
}

$current_version = defined('CCSP_MAILER_VERSION')
? CCSP_MAILER_VERSION
: '1.0.0';

$update_available =
$latest_version !== ''
&& version_compare($current_version, $latest_version, '<');

$status_label = !empty($status_local['status'])
? (string) $status_local['status']
: 'unregistered';

return array(
'licenseStatus' => strtolower($status_label),
'maskedKey' => $masked_key,
'expiresOn' => isset($status_local['expires'])
? (string) $status_local['expires']
: '',
'latestVersion' => $latest_version,
'updateAvailable' => (bool) $update_available,
'remoteInfo' => $status_remote,
);
}

private function notif_use_real_data()
{
$use = true;

return (bool) $use;
}

private function get_activity_log_alerts($limit = 50)
{
global $wpdb;
$table = $wpdb->prefix . 'ccspmailer_activity_log';

if (!$this->table_exists($table)) {
return array();
}

$limit = max(1, (int) $limit);

// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared — the table name

$sql = 'SELECT id, activity_type, activity_action, activity_details,
activity_severity, activity_timestamp, is_alert_read,
activity_subscriber_id, activity_campaign_id,
entity_type, entity_id
FROM `' . $table . '`
WHERE is_alert = 1
ORDER BY activity_timestamp DESC, id DESC
LIMIT ' . $limit;

$rows = $wpdb->get_results($sql, ARRAY_A); // phpcs:ignore WordPress.DB
if (!is_array($rows)) {
return array();
}

$items = array();
foreach ($rows as $row) {
$items[] = $this->map_activity_row_to_notif_item($row);
}
return $items;

}

private function map_activity_row_to_notif_item($row)
{
$id = isset($row['id']) ? (int) $row['id'] : 0;
$atype = isset($row['activity_type']) ? (string) $row['activity_type'] : '';
$aaction = isset($row['activity_action']) ? (string) $row['activity_action'] : '';
$details = isset($row['activity_details']) ? (string) $row['activity_details'] : '';
$sev = isset($row['activity_severity']) ? strtolower((string) $row['activity_severity']) : 'info';
$ts = isset($row['activity_timestamp']) ? (string) $row['activity_timestamp'] : '';
$read = !empty($row['is_alert_read']);
$ent_type = isset($row['entity_type']) ? (string) $row['entity_type'] : '';
$ent_id = isset($row['entity_id']) ? (int) $row['entity_id'] : 0;

$type = $sev;
if ($type !== 'info' && $type !== 'success' && $type !== 'warning'
&& $type !== 'error' && $type !== 'critical') {
$type = 'info';
}

$title = $aaction !== ''
? ucwords(str_replace(array('_', '-'), ' ', $aaction))
: ucwords(str_replace(array('_', '-'), ' ', $atype ?: 'activity'));

$ts_ms = $ts !== '' ? strtotime($ts) : 0;
$created_at = ($ts_ms > 0) ? $ts_ms * 1000 : 0;

return array(
'id' => 'alert-' . $id,
'alertId' => $id,
'activityType' => $atype,
'type' => $type,
'title' => $title,
'body' => $details,
'read' => $read,
'createdAt' => $created_at,
'url' => $this->activity_alert_url($ent_type, $ent_id),
);
}

private function activity_alert_url($entity_type, $entity_id)
{

$base = admin_url('admin.php?page=ccsp-mailer-app#/reports/activity-log');
$ent_type = $entity_type !== '' ? sanitize_key($entity_type) : '';
if ($ent_type !== '' && (int) $entity_id > 0) {
return $base . '?entity=' . $ent_type . '&id=' . (int) $entity_id;
}
return $base;
}

private function get_dummy_notifications()
{
$now = current_time('timestamp');
return array(
array(
'id' => 'dummy-1',
'alertId' => 0,
'activityType' => 'campaign_action',
'type' => 'success',
'title' => 'Campaign Sent',
'body' => __('Your campaign “Monthly Newsletter” was sent successfully.', 'ccsp-mailer'),
'read' => false,
'createdAt' => ($now - 5 * 60) * 1000,
'url' => '#/campaigns',
),
array(
'id' => 'dummy-2',
'alertId' => 0,
'activityType' => 'subscriber_action',
'type' => 'info',
'title' => 'New Subscribers',
'body' => __('125 new subscribers were added today.', 'ccsp-mailer'),
'read' => false,
'createdAt' => ($now - 30 * 60) * 1000,
'url' => '#/contacts/subscriber',
),
array(
'id' => 'dummy-3',
'alertId' => 0,
'activityType' => 'email_event',
'type' => 'warning',
'title' => 'Email Delivery Warning',
'body' => __('12 emails bounced in the latest campaign.', 'ccsp-mailer'),
'read' => true,
'createdAt' => ($now - 2 * 60 * 60) * 1000,
'url' => '#/reports',
),
array(
'id' => 'dummy-4',
'alertId' => 0,
'activityType' => 'sequence_action',
'type' => 'success',
'title' => 'Automation Completed',
'body' => __('Welcome Series automation finished for 48 subscribers.', 'ccsp-mailer'),
'read' => true,
'createdAt' => ($now - 6 * 60 * 60) * 1000,
'url' => '#/automations',
),
);
}

private function get_notifications_config()
{

$store_cap = (int) apply_filters('ccsp_spa_notif_cap', 50);
if ($store_cap < 1) {
$store_cap = 50;
}

$panel_cap = (int) apply_filters('ccsp_spa_notif_panel_cap', 15);
if ($panel_cap < 5) {
$panel_cap = 5;
}
if ($panel_cap > 20) {
$panel_cap = 20;
}

$use_real = $this->notif_use_real_data();

$items = array();

if ($use_real) {

$items = $this->get_activity_log_alerts($store_cap);
} else {

$items = $this->get_dummy_notifications();
}

return array(
'cap' => $store_cap,
'storeCap' => $store_cap,
'panelCap' => $panel_cap,
'useRealData' => $use_real,

'viewAllUrl' => (string) apply_filters(
'ccsp_spa_notif_view_all_url',
admin_url('admin.php?page=ccsp-mailer-app#/reports')
),
'items' => $items,

'ajaxUrl' => admin_url('admin-ajax.php'),
'nonce' => wp_create_nonce('ccspmailer_alert_nonce'),
'markReadAction' => 'ccsp_alert_mark_read',
'markAllAction' => 'ccsp_alert_mark_all_read',
);
}

public function ajax_alert_mark_read()
{

$nonce = $this->get_sanitized_request_nonce('nonce');

if (!wp_verify_nonce($nonce, 'ccspmailer_alert_nonce')) {
wp_send_json_error(array('message' => __('Security check failed. Please refresh the page and try again.', 'ccsp-mailer')), 403);
}
if (!is_user_logged_in() || !current_user_can('read')) {
wp_send_json_error(array('message' => __('You must be logged in to update alerts.', 'ccsp-mailer')), 401);
}

$id = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : 0;
if ($id <= 0) {
wp_send_json_error(array('message' => __('Invalid alert id.', 'ccsp-mailer')), 400);
}

$updated = $this->set_alert_read_state($id, true);
if ($updated === false) {

wp_send_json_success(array('persisted' => false, 'id' => $id));
}
wp_send_json_success(array('persisted' => true, 'id' => $id));
}

public function ajax_alert_mark_all_read()
{

$nonce = $this->get_sanitized_request_nonce('nonce');

if (!wp_verify_nonce($nonce, 'ccspmailer_alert_nonce')) {
wp_send_json_error(array('message' => __('Security check failed. Please refresh the page and try again.', 'ccsp-mailer')), 403);
}
if (!is_user_logged_in() || !current_user_can('read')) {
wp_send_json_error(array('message' => __('You must be logged in to update alerts.', 'ccsp-mailer')), 401);
}

$count = $this->set_alert_read_state(0, true, true);
wp_send_json_success(array('persisted' => $count !== false, 'updated' => (int) ($count ?: 0)));
}

private function set_alert_read_state($id, $read, $all = false)
{
global $wpdb;
$table = $wpdb->prefix . 'ccspmailer_activity_log';
if (!$this->table_exists($table)) {
return false;
}
$val = $read ? 1 : 0;

if ($all) {
$r = $wpdb->query(
'UPDATE `' . $table . '` SET is_alert_read = ' . $val
. ' WHERE is_alert = 1 AND is_alert_read <> ' . $val
);
} else {
$id = (int) $id;
$r = $wpdb->query(
$wpdb->prepare(
'UPDATE `' . $table . '` SET is_alert_read = %d WHERE id = %d AND is_alert = 1',
$val,
$id
)
);
}
return (false === $r) ? false : (int) $r;
}
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared

private function is_pro_build()
{
return defined('CCSP_MAILER_ISPRO') && CCSP_MAILER_ISPRO;
}

private function has_pro_access()
{
if (!$this->is_pro_build()) {
return false;
}
return $this->get_license_is_valid();
}

private function is_module_free($key, $mod)
{
return !empty($mod['is_free']);
}

private function is_module_gated($key, $mod)
{

if ($this->is_pro_build()) {
return false;
}

return !$this->is_module_free($key, $mod);
}

public function get_freepro_fallbacks()
{
$license_url = admin_url('admin.php?page=ccsp-mailer-manage-license');
$cta_upgrade = array(
'text' => __('Upgrade to Pro', 'ccsp-mailer'),
'href' => $license_url,
);

$default = array(
'key' => 'default',
'icon' => 'fa-lock',
'accent' => 'pro',
'title' => __('Pro Feature', 'ccsp-mailer'),
'headline' => __('This module is part of CloudCusp Mailer Pro', 'ccsp-mailer'),
'description' => __('You are running the free version of CloudCusp Mailer. This module is available in the Pro build — upgrade to unlock it along with advanced automation, reporting, and integrations.', 'ccsp-mailer'),
'bullets' => array(
__('Full access to every module', 'ccsp-mailer'),
__('Priority support and updates', 'ccsp-mailer'),
__('Advanced reporting and automation', 'ccsp-mailer'),
),
'cta' => $cta_upgrade,
);

$specific = array(

'whatsapp' => array(
'icon' => 'fab fa-whatsapp',
'accent' => 'pro',
'title' => __('WhatsApp — Pro', 'ccsp-mailer'),
'headline' => __('WhatsApp messaging is available in Pro', 'ccsp-mailer'),
'description' => __('Unlock WhatsApp campaigns, conversations, templates, sender management, analytics and automation inside CloudCusp Mailer.', 'ccsp-mailer'),
'bullets' => array(
__('WhatsApp campaigns and templates', 'ccsp-mailer'),
__('Conversations and autoresponders', 'ccsp-mailer'),
__('Sender and webhook management', 'ccsp-mailer'),
__('Delivery and engagement analytics', 'ccsp-mailer'),
),
'cta' => $cta_upgrade,
),

'segment' => array(
'icon' => 'fa-filter',
'title' => __('Dynamic Segments — Pro', 'ccsp-mailer'),
'headline' => __('Dynamic Segments are a Pro feature', 'ccsp-mailer'),
'description' => __('Create advanced dynamic audience segments and keep subscribers automatically grouped using rules and conditions.', 'ccsp-mailer'),
),

'companies' => array(
'icon' => 'fa-building',
'title' => __('Companies — Pro', 'ccsp-mailer'),
'headline' => __('Companies are a Pro feature', 'ccsp-mailer'),
'description' => __('Organize subscribers by company, manage account records, and track B2B audience relationships.', 'ccsp-mailer'),
),

'camprecurring' => array(
'icon' => 'fa-sync-alt',
'title' => __('Recurring Campaigns', 'ccsp-mailer'),
'headline' => __('Recurring campaigns are a Pro feature', 'ccsp-mailer'),
'description' => __('Create and manage recurring automated campaigns with the Pro version.', 'ccsp-mailer'),
),

'campsequence' => array(
'icon' => 'fa-stream',
'title' => __('Sequence Campaigns', 'ccsp-mailer'),
'headline' => __('Sequence campaigns are a Pro feature', 'ccsp-mailer'),
'description' => __('Create and manage multi-step email sequences with the Pro version.', 'ccsp-mailer'),
),

'push-notifications' => array(
'icon' => 'fa-bell',
'accent' => 'pro',
'title' => __('Push Notifications — Pro', 'ccsp-mailer'),
'headline' => __('Reach your audience instantly with Push Notifications', 'ccsp-mailer'),
'description' => __('Send web push notifications to subscribers across desktop and mobile. Schedule campaigns, segment recipients, and track delivery + click rates in real time — all from the Push Notifications center.', 'ccsp-mailer'),
'bullets' => array(
__('Web + mobile push delivery', 'ccsp-mailer'),
__('Scheduling and segmentation', 'ccsp-mailer'),
__('Delivery and click analytics', 'ccsp-mailer'),
__('Reusable notification templates', 'ccsp-mailer'),
),
'cta' => $cta_upgrade,
),
'integrations-outgoing' => array(
'icon' => 'fa-arrow-alt-circle-up',
'accent' => 'pro',
'title' => __('Outgoing Webhooks — Pro', 'ccsp-mailer'),
'headline' => __('Automate with Outgoing Webhooks', 'ccsp-mailer'),
'description' => __('Fire HTTP webhooks to external services when events happen in CloudCusp Mailer — new subscribers, campaign sends, bounces, and more. Configure endpoints, sign payloads, and replay failed deliveries.', 'ccsp-mailer'),
'bullets' => array(
__('Event-driven HTTP webhooks', 'ccsp-mailer'),
__('HMAC payload signing', 'ccsp-mailer'),
__('Retry + replay failed deliveries', 'ccsp-mailer'),
__('Per-event endpoint routing', 'ccsp-mailer'),
),
'cta' => $cta_upgrade,
),
'integrations-incoming' => array(
'icon' => 'fa-arrow-alt-circle-down',
'accent' => 'pro',
'title' => __('Incoming Webhooks — Pro', 'ccsp-mailer'),
'headline' => __('Receive data with Incoming Webhooks', 'ccsp-mailer'),
'description' => __('Expose inbound webhook URLs that external systems can POST to. CloudCusp Mailer validates the signature, parses the payload, and triggers automations or stores the data for later use.', 'ccsp-mailer'),
'bullets' => array(
__('Inbound webhook endpoints', 'ccsp-mailer'),
__('Signature verification', 'ccsp-mailer'),
__('Payload → automation triggers', 'ccsp-mailer'),
__('Per-endpoint rate limiting', 'ccsp-mailer'),
),
'cta' => $cta_upgrade,
),
'automations' => array(
'icon' => 'fa-project-diagram',
'accent' => 'pro',
'title' => __('Automations — Pro', 'ccsp-mailer'),
'headline' => __('Build powerful email + workflow automations', 'ccsp-mailer'),
'description' => __('Design visual automation workflows with triggers, conditions, and actions. Welcome series, abandoned cart, date-based drip campaigns — all automated and tracked end-to-end.', 'ccsp-mailer'),
'bullets' => array(
__('Visual workflow builder', 'ccsp-mailer'),
__('Triggers, conditions, and delays', 'ccsp-mailer'),
__('Pre-built automation templates', 'ccsp-mailer'),
__('Per-step conversion analytics', 'ccsp-mailer'),
),
'cta' => $cta_upgrade,
),
'reports' => array(
'icon' => 'fa-chart-pie',
'accent' => 'pro',
'title' => __('Reports — Pro', 'ccsp-mailer'),
'headline' => __('Deep analytics and reporting', 'ccsp-mailer'),
'description' => __('Track opens, clicks, bounces, conversions, and revenue across campaigns and automations. Export detailed reports, compare periods, and share insights with your team.', 'ccsp-mailer'),
'bullets' => array(
__('Campaign + automation analytics', 'ccsp-mailer'),
__('Conversion and revenue tracking', 'ccsp-mailer'),
__('Period-over-period comparison', 'ccsp-mailer'),
__('CSV / PDF exports', 'ccsp-mailer'),
),
'cta' => $cta_upgrade,
),
'ai-center' => array(
'icon' => 'fa-brain',
'accent' => 'pro',
'title' => __('AI Center — Pro', 'ccsp-mailer'),
'headline' => __('AI-powered marketing assistant', 'ccsp-mailer'),
'description' => __('Generate subject lines, email copy, and campaign ideas with the AI Center. Trained on your audience and past campaigns for on-brand, high-converting content.', 'ccsp-mailer'),
'bullets' => array(
__('AI subject-line + copy generation', 'ccsp-mailer'),
__('Audience-aware suggestions', 'ccsp-mailer'),
__('A/B variant suggestions', 'ccsp-mailer'),
__('Tone and brand-voice tuning', 'ccsp-mailer'),
),
'cta' => $cta_upgrade,
),
'aiwriter' => array(
'icon' => 'fa-feather-alt',
'accent' => 'pro',
'title' => __('AI Writer — Pro', 'ccsp-mailer'),
'headline' => __('Write entire campaigns with AI Writer', 'ccsp-mailer'),
'description' => __('From a one-line brief, AI Writer drafts full email sequences — subject, preview, body, and call-to-action — ready to review and send. Iterate with chat-style refinements.', 'ccsp-mailer'),
'bullets' => array(
__('Full-sequence draft generation', 'ccsp-mailer'),
__('Chat-style refinement', 'ccsp-mailer'),
__('Brand-voice memory', 'ccsp-mailer'),
__('Direct publish to campaigns', 'ccsp-mailer'),
),
'cta' => $cta_upgrade,
),
'smartlinks' => array(
'icon' => 'fa-link',
'accent' => 'pro',
'title' => __('Smart Links — Pro', 'ccsp-mailer'),
'headline' => __('Track every click with Smart Links', 'ccsp-mailer'),
'description' => __('Create branded, trackable short links with click analytics, UTM tagging, and retargeting pixels. Rotate destinations, A/B test landing pages, and attribute conversions.', 'ccsp-mailer'),
'bullets' => array(
__('Branded short links', 'ccsp-mailer'),
__('Click + conversion analytics', 'ccsp-mailer'),
__('UTM + retargeting pixel injection', 'ccsp-mailer'),
__('Destination rotation + A/B tests', 'ccsp-mailer'),
),
'cta' => $cta_upgrade,
),
'email-activity-center' => array(
'icon' => 'fa-envelope',
'accent' => 'pro',
'title' => __('Email Activity Center — Pro', 'ccsp-mailer'),
'headline' => __('Monitor every email event in real time', 'ccsp-mailer'),
'description' => __('A live feed of sends, deliveries, opens, clicks, bounces, and complaints across all campaigns and automations. Filter, search, and drill into individual messages.', 'ccsp-mailer'),
'bullets' => array(
__('Real-time event stream', 'ccsp-mailer'),
__('Per-message drill-down', 'ccsp-mailer'),
__('Advanced filtering + search', 'ccsp-mailer'),
__('Export for SIEM / auditing', 'ccsp-mailer'),
),
'cta' => $cta_upgrade,
),
'email-activities' => array(
'icon' => 'fa-envelope',
'accent' => 'pro',
'title' => __('Email Activities — Pro', 'ccsp-mailer'),
'headline' => __('Track email activity across campaigns', 'ccsp-mailer'),
'description' => __('A unified view of every email event — sends, opens, clicks, bounces, and unsubscribes — with timeline and per-recipient history.', 'ccsp-mailer'),
'bullets' => array(
__('Unified event timeline', 'ccsp-mailer'),
__('Per-recipient history', 'ccsp-mailer'),
__('Campaign-level rollups', 'ccsp-mailer'),
__('CSV export', 'ccsp-mailer'),
),
'cta' => $cta_upgrade,
),
'email-provider-logs' => array(
'icon' => 'fa-server',
'accent' => 'pro',
'title' => __('Provider Logs — Pro', 'ccsp-mailer'),
'headline' => __('Debug delivery with Provider Logs', 'ccsp-mailer'),
'description' => __('Raw provider API request/response logs for every send — SES, SendGrid, Mailgun, Postmark and more. Searchable, filterable, and exportable for troubleshooting.', 'ccsp-mailer'),
'bullets' => array(
__('Raw API request/response logs', 'ccsp-mailer'),
__('Multi-provider support', 'ccsp-mailer'),
__('Search + filter by status', 'ccsp-mailer'),
__('Export for support tickets', 'ccsp-mailer'),
),
'cta' => $cta_upgrade,
),
'email-inbox' => array(
'icon' => 'fa-inbox',
'accent' => 'pro',
'title' => __('Email Inbox — Pro', 'ccsp-mailer'),
'headline' => __('Manage replies from the Email Inbox', 'ccsp-mailer'),
'description' => __('A shared inbox for replies to your campaigns and automations. Assign conversations, tag, and reply directly — keeping your team in sync without leaving CloudCusp Mailer.', 'ccsp-mailer'),
'bullets' => array(
__('Shared team inbox', 'ccsp-mailer'),
__('Conversation assignment + tags', 'ccsp-mailer'),
__('Inline reply drafting', 'ccsp-mailer'),
__('Auto-reply rules', 'ccsp-mailer'),
),
'cta' => $cta_upgrade,
),
'template-center' => array(
'icon' => 'fa-th-large',
'accent' => 'pro',
'title' => __('Template Center — Pro', 'ccsp-mailer'),
'headline' => __('200+ premium email templates', 'ccsp-mailer'),
'description' => __('Browse a curated library of responsive, on-brand email templates — newsletters, promotions, transactional, and more. One-click import and customize in the visual editor.', 'ccsp-mailer'),
'bullets' => array(
__('200+ responsive templates', 'ccsp-mailer'),
__('One-click import', 'ccsp-mailer'),
__('Category + industry filters', 'ccsp-mailer'),
__('Regular additions', 'ccsp-mailer'),
),
'cta' => $cta_upgrade,
),
'template-subscribeforms' => array(
'icon' => 'fa-user-plus',
'accent' => 'pro',
'title' => __('Subscription Forms — Pro', 'ccsp-mailer'),
'headline' => __('Grow your list with Subscription Forms', 'ccsp-mailer'),
'description' => __('Drag-and-drop subscription form builder with fields, consent checkboxes, double-opt-in, and embed snippets. Place forms anywhere with a shortcode or block.', 'ccsp-mailer'),
'bullets' => array(
__('Drag-and-drop form builder', 'ccsp-mailer'),
__('Double-opt-in + consent fields', 'ccsp-mailer'),
__('Shortcode + block embed', 'ccsp-mailer'),
__('Per-form analytics', 'ccsp-mailer'),
),
'cta' => $cta_upgrade,
),
'integrations-center' => array(
'icon' => 'fa-plug',
'accent' => 'pro',
'title' => __('Integrations — Pro', 'ccsp-mailer'),
'headline' => __('Connect CloudCusp Mailer to everything', 'ccsp-mailer'),
'description' => __('Native integrations with CRMs, e-commerce, analytics, and marketing platforms. Sync subscribers, attribute revenue, and trigger automations from external events.', 'ccsp-mailer'),
'bullets' => array(
__('CRM + e-commerce integrations', 'ccsp-mailer'),
__('Two-way subscriber sync', 'ccsp-mailer'),
__('Event-triggered automations', 'ccsp-mailer'),
__('OAuth + API key auth', 'ccsp-mailer'),
),
'cta' => $cta_upgrade,
),
'smartlink-center' => array(
'icon' => 'fa-link',
'accent' => 'pro',
'title' => __('Smart Links Center — Pro', 'ccsp-mailer'),
'headline' => __('Manage all your Smart Links in one place', 'ccsp-mailer'),
'description' => __('A dashboard for every branded short link — creation, rotation, analytics, and bulk management. Organize by campaign, tag, or team.', 'ccsp-mailer'),
'bullets' => array(
__('Bulk link management', 'ccsp-mailer'),
__('Campaign + tag organization', 'ccsp-mailer'),
__('Aggregate analytics', 'ccsp-mailer'),
__('Team permissions', 'ccsp-mailer'),
),
'cta' => $cta_upgrade,
),

'license' => array(
'icon' => 'fa-key',
'accent' => 'pro',
'title' => __('License — Pro', 'ccsp-mailer'),
'headline' => __('Unlock CloudCusp Mailer Pro', 'ccsp-mailer'),
'description' => __('Activate your Pro license to unlock advanced modules, updates, integrations, automation, reports, and support.', 'ccsp-mailer'),
'bullets' => array(
__('Activate an existing Pro license', 'ccsp-mailer'),
__('Unlock all Pro modules', 'ccsp-mailer'),
__('Receive plugin updates and support', 'ccsp-mailer'),
),
'cta' => array(
'text' => __('Upgrade to Pro', 'ccsp-mailer'),
'href' => defined('CCSP_MAILER_PURCHASE_URL')
? CCSP_MAILER_PURCHASE_URL
: admin_url('plugins.php'),
),
),

);

$all = array('default' => $default);
foreach ($specific as $k => $v) {

$all[$k] = array_merge($default, $v, array('key' => $k));
}

return apply_filters('ccsp_spa_freepro_fallbacks', $all, $default);
}

private function get_localization_config()
{
$i18n = array(

'common' => array(
'save' => __('Save', 'ccsp-mailer'),
'saveChanges' => __('Save Changes', 'ccsp-mailer'),
'cancel' => __('Cancel', 'ccsp-mailer'),
'delete' => __('Delete', 'ccsp-mailer'),
'edit' => __('Edit', 'ccsp-mailer'),
'create' => __('Create', 'ccsp-mailer'),
'close' => __('Close', 'ccsp-mailer'),
'confirm' => __('Confirm', 'ccsp-mailer'),
'search' => __('Search', 'ccsp-mailer'),
'filter' => __('Filter', 'ccsp-mailer'),
'loading' => __('Loading...', 'ccsp-mailer'),
'noResults' => __('No results found', 'ccsp-mailer'),
'actions' => __('Actions', 'ccsp-mailer'),
'status' => __('Status', 'ccsp-mailer'),
'name' => __('Name', 'ccsp-mailer'),
'date' => __('Date', 'ccsp-mailer'),
'enabled' => __('Enabled', 'ccsp-mailer'),
'disabled' => __('Disabled', 'ccsp-mailer'),
'all' => __('All', 'ccsp-mailer'),
'yes' => __('Yes', 'ccsp-mailer'),
'no' => __('No', 'ccsp-mailer'),
'more' => __('More', 'ccsp-mailer'),
'results' => __('results', 'ccsp-mailer'),
'recent' => __('Recent', 'ccsp-mailer'),
'suggestions' => __('Suggestions', 'ccsp-mailer'),
'navigate' => __('navigate', 'ccsp-mailer'),
'select' => __('select', 'ccsp-mailer'),
),

'header' => array(
'search' => __('Search or jump to...', 'ccsp-mailer'),
'quickActions' => __('Quick actions', 'ccsp-mailer'),
'notifications' => __('Notifications', 'ccsp-mailer'),
'themeMode' => __('Theme mode', 'ccsp-mailer'),
'settings' => __('Settings', 'ccsp-mailer'),
'profile' => __('Profile', 'ccsp-mailer'),
'wordpressDashboard' => __('WordPress Dashboard', 'ccsp-mailer'),
'logout' => __('Logout', 'ccsp-mailer'),
'markAllRead' => __('Mark all as read', 'ccsp-mailer'),
'allCaughtUp' => __("You're all caught up!", 'ccsp-mailer'),
'light' => __('Light', 'ccsp-mailer'),
'dark' => __('Dark', 'ccsp-mailer'),
'system' => __('System', 'ccsp-mailer'),
'recommended' => __('Recommended', 'ccsp-mailer'),

'showingNofM' => __('Showing {n} of {m}', 'ccsp-mailer'),

'layoutMode' => __('Layout mode', 'ccsp-mailer'),
'layoutFullscreen' => __('Full screen', 'ccsp-mailer'),
'layoutFullscreenHint' => __('App covers the whole screen', 'ccsp-mailer'),
'layoutComfortable' => __('Comfortable', 'ccsp-mailer'),
'layoutComfortableHint' => __('Show WordPress admin bar & menu', 'ccsp-mailer'),
),

'sidebar' => array(
'collapse' => __('Collapse sidebar', 'ccsp-mailer'),
'expand' => __('Expand sidebar', 'ccsp-mailer'),
'backToWordPress' => __('Back to WordPress', 'ccsp-mailer'),
'overview' => __('Overview', 'ccsp-mailer'),
'marketing' => __('Marketing', 'ccsp-mailer'),
'audience' => __('Audience', 'ccsp-mailer'),
'automation' => __('Automation', 'ccsp-mailer'),
'content' => __('Content', 'ccsp-mailer'),
'communication' => __('Communication', 'ccsp-mailer'),
'reporting' => __('Reporting', 'ccsp-mailer'),
'configuration' => __('Configuration', 'ccsp-mailer'),
),

// /* translators: 1: current year, 2: site name */

'footer' => array(
'thanks' => __('Thanks for using CloudCusp Mailer', 'ccsp-mailer'),
'serverTime' => __('Server Time', 'ccsp-mailer'),
'mailerVersion' => __('Mailer Version', 'ccsp-mailer'),
'docs' => __('Docs', 'ccsp-mailer'),
'support' => __('Support', 'ccsp-mailer'),
),

'dashboard' => array(
'welcome' => __('Welcome back', 'ccsp-mailer'),
'totalSent' => __('Total Sent', 'ccsp-mailer'),
'delivered' => __('Delivered', 'ccsp-mailer'),
'opens' => __('Opens', 'ccsp-mailer'),
'clicks' => __('Clicks', 'ccsp-mailer'),
'bounces' => __('Bounces', 'ccsp-mailer'),
'unsubscribes' => __('Unsubscribes', 'ccsp-mailer'),
),

'campaigns' => array(
'createCampaign' => __('Create Campaign', 'ccsp-mailer'),
'campaignName' => __('Campaign Name', 'ccsp-mailer'),
'subject' => __('Subject', 'ccsp-mailer'),
'recipients' => __('Recipients', 'ccsp-mailer'),
'schedule' => __('Schedule', 'ccsp-mailer'),
'allCampaigns' => __('All Campaigns', 'ccsp-mailer'),
),

'contacts' => array(
'addContact' => __('Add Contact', 'ccsp-mailer'),
'importContacts' => __('Import Contacts', 'ccsp-mailer'),
'email' => __('Email', 'ccsp-mailer'),
'firstName' => __('First Name', 'ccsp-mailer'),
'lastName' => __('Last Name', 'ccsp-mailer'),
'lists' => __('Lists', 'ccsp-mailer'),
'segments' => __('Segments', 'ccsp-mailer'),
),

'reports' => array(
'overview' => __('Overview', 'ccsp-mailer'),
'campaignReports' => __('Campaign Reports', 'ccsp-mailer'),
'openRate' => __('Open Rate', 'ccsp-mailer'),
'clickRate' => __('Click Rate', 'ccsp-mailer'),
'unsubRate' => __('Unsubscribe Rate', 'ccsp-mailer'),
),

'automations' => array(
'createWorkflow' => __('Create Workflow', 'ccsp-mailer'),
'triggers' => __('Triggers', 'ccsp-mailer'),
'actions' => __('Actions', 'ccsp-mailer'),
),

'templates' => array(
'createTemplate' => __('Create Template', 'ccsp-mailer'),
'templateName' => __('Template Name', 'ccsp-mailer'),
'preview' => __('Preview', 'ccsp-mailer'),
),

'email_inbox' => array(
'inbox' => __('Inbox', 'ccsp-mailer'),
'sent' => __('Sent', 'ccsp-mailer'),
'drafts' => __('Drafts', 'ccsp-mailer'),
'compose' => __('Compose', 'ccsp-mailer'),
),

'push_notifications' => array(
'sendPush' => __('Send Push', 'ccsp-mailer'),
'subscribers' => __('Subscribers', 'ccsp-mailer'),
'analytics' => __('Analytics', 'ccsp-mailer'),
),

'settings' => array(
'general' => __('General', 'ccsp-mailer'),
'emailConfig' => __('Email Configuration', 'ccsp-mailer'),
'apiKeys' => __('API Keys', 'ccsp-mailer'),
'save' => __('Save Changes', 'ccsp-mailer'),
),

'messages' => array(
'saved' => __('Saved successfully.', 'ccsp-mailer'),
'saveFailed' => __('Save failed. Please try again.', 'ccsp-mailer'),
'deleted' => __('Deleted successfully.', 'ccsp-mailer'),
'deleteFailed' => __('Delete failed. Please try again.', 'ccsp-mailer'),
'unsavedLeave' => __('You have unsaved changes. Leave this page?', 'ccsp-mailer'),
'offline' => __('You are offline. Some features may be unavailable.', 'ccsp-mailer'),
'bootTimeout' => __('Application is taking longer than expected to load.', 'ccsp-mailer'),
'genericError' => __('Something went wrong. Please try again.', 'ccsp-mailer'),
'confirmTitle' => __('Please confirm', 'ccsp-mailer'),
'tryDifferentKeyword' => __('Try a different keyword.', 'ccsp-mailer'),
),

'ai' => array(
'title' => __('AI', 'ccsp-mailer'),
'aiWriter' => __('AI Writer', 'ccsp-mailer'),
),

'license' => array(
'pro' => __('Pro', 'ccsp-mailer'),
'proActive' => __('Pro version active', 'ccsp-mailer'),
'notActivated' => __('License Not Activated', 'ccsp-mailer'),
'activateNow' => __('Activate Now', 'ccsp-mailer'),
'lockedNav' => __('Activate your license to unlock the navigation menu.', 'ccsp-mailer'),
),

'notif' => array(
'upsellTitle' => __('Notification alerts are a Pro feature', 'ccsp-mailer'),
'upsellDesc' => __('Upgrade to Pro to receive real-time alerts for campaign sends, new subscribers, delivery warnings, and more — right here in the bell.', 'ccsp-mailer'),
'showAll' => __('Show all alerts', 'ccsp-mailer'),
'showingNofM' => __('Showing {n} of {m}', 'ccsp-mailer'),
),
);

return apply_filters('ccsp_spa_i18n', $i18n);
}

private function get_module_groups()
{
$license_data = $this->get_license_localization_data();

$overview = array(

'dashboard' => array(
'title' => __('Dashboard', 'ccsp-mailer'),
'icon' => 'fa-tachometer-alt',
'group' => 'Overview',
'capability' => null,
'path' => 'dashboard',
'export' => 'default',
'name' => 'Dashboard',
'css' => true,

'is_free' => true,
'localize' => array(
'var' => 'ccspmailer_dashboard',
'data' => array(
'nonce' => wp_create_nonce('ccsp_dashboard_nonce'),
'ajaxurl' => admin_url('admin-ajax.php'),
'restUrl' => esc_url_raw(rest_url('ccsp/v1')),
'restNonce' => wp_create_nonce('wp_rest'),
'pluginUrl' => $this->plugin_url,
'i18n' => array(
'welcome' => __('Welcome back', 'ccsp-mailer'),
'totalSent' => __('Total Sent', 'ccsp-mailer'),
'delivered' => __('Delivered', 'ccsp-mailer'),
'opens' => __('Opens', 'ccsp-mailer'),
'clicks' => __('Clicks', 'ccsp-mailer'),
'bounces' => __('Bounces', 'ccsp-mailer'),
'unsubscribes' => __('Unsubscribes', 'ccsp-mailer'),
),
),
),
'deps' => array('echarts', 'element-plus'),
),
);

$marketing = array(

'campaigns' => array(
'title' => __('Campaigns', 'ccsp-mailer'),
'icon' => 'fa-bullhorn',
'group' => 'Marketing',
'capability' => null,
'path' => 'campaigns',
'export' => 'default',
'name' => 'Campaigns',
'css' => 'campaigns',

'is_free' => true,
'localize' => array(
'var' => 'ccspmailer_admin',
'data' => array(
'ajax_url' => admin_url('admin-ajax.php'),
'ajaxurl' => admin_url('admin-ajax.php'),
'nonce' => wp_create_nonce('ccspmailer_admin_nonce'),
'plugin_url'=> CCSP_MAILER_PLUGIN_URL,

'ccspmailer_logo_light' =>
CCSP_MAILER_PLUGIN_URL . 'assets/images/_logo_new/ccsp-mailer-light.png',

'ccspmailer_logo_dark' =>
CCSP_MAILER_PLUGIN_URL . 'assets/images/_logo_new/ccsp-mailer-dark.png',

'wp_editor_settings' => array(
'tinymce' => true,
'quicktags' => true,
'textarea_rows' => 20,
'media_buttons' => true,
),

'is_prod' => CCSP_MAILER_PROD ? 'true' : 'false',

'i18n' => array(
'createCampaign' => __('Create Campaign', 'ccsp-mailer'),
'campaignName' => __('Campaign Name', 'ccsp-mailer'),
'subject' => __('Subject', 'ccsp-mailer'),
'recipients' => __('Recipients', 'ccsp-mailer'),
'schedule' => __('Schedule', 'ccsp-mailer'),
),
),
),
'deps' => array(
'echarts',
'element-plus',
),
),

'camprecurring' => array(
'title' => __('Recurring Campaigns', 'ccsp-mailer'),
'icon' => 'fa-sync-alt',
'group' => 'Marketing',
'capability' => null,
'path' => 'camprecurring',
'export' => 'default',
'name' => 'RecurringCampaignsManager',
'css' => true,
'is_free' => false,
'localize' => array(
'var' => 'ccspmailer_admin',
'data' => array(
'ajax_url' => admin_url('admin-ajax.php'),
'ajaxurl' => admin_url('admin-ajax.php'),
'nonce' => wp_create_nonce('ccspmailer_admin_nonce'),
'plugin_url' => CCSP_MAILER_PLUGIN_URL,
'is_prod' => CCSP_MAILER_PROD ? 'true' : 'false',
),
),
'deps' => array(
'echarts',
'element-plus',
),
),

'campsequence' => array(
'title' => __('Sequence Campaigns', 'ccsp-mailer'),
'icon' => 'fa-stream',
'group' => 'Marketing',
'capability' => null,
'path' => 'campsequence',
'export' => 'default',
'name' => 'SequenceCampaignsManager',
'css' => true,
'is_free' => false,
'localize' => array(
'var' => 'ccspmailer_admin',
'data' => array(
'ajax_url' => admin_url('admin-ajax.php'),
'ajaxurl' => admin_url('admin-ajax.php'),
'nonce' => wp_create_nonce('ccspmailer_admin_nonce'),
'plugin_url' => CCSP_MAILER_PLUGIN_URL,
'is_prod' => CCSP_MAILER_PROD ? 'true' : 'false',
),
),
'deps' => array(
'echarts',
'element-plus',
),
),

);

$audience = array(

'subscriber' => array(
'title' => __('Subscribers', 'ccsp-mailer'),
'icon' => 'fa-user-tag',
'group' => 'Audience',
'capability' => null,

'path' => 'subscriber',
'export' => 'default',
'name' => 'SubscribersManager',
'css' => true,
'is_free' => true,

'localize' => array(
'var' => 'ccspmailer_admin',
'data' => array(
'nonce' => wp_create_nonce('ccspmailer_admin_nonce'),
'ajax_url' => admin_url('admin-ajax.php'),
'ajaxurl' => admin_url('admin-ajax.php'),
'plugin_url' => CCSP_MAILER_PLUGIN_URL,
'pluginUrl' => CCSP_MAILER_PLUGIN_URL,
'is_prod' => CCSP_MAILER_PROD ? 'true' : 'false',
),
),

'deps' => array(
'vue',
'element-plus',
'echarts',
'papaparse',
),
),

'lists-groups' => array(
'title' => __('Lists & Groups', 'ccsp-mailer'),
'icon' => 'fa-list',
'group' => 'Audience',
'capability' => null,

'path' => 'lists-groups',
'export' => 'default',
'name' => 'ListsGroups',

'css' => 'lists-groups',
'is_free' => true,

'localize' => array(
'var' => 'ccspmailer_admin',
'data' => array(
'nonce' => wp_create_nonce('ccspmailer_admin_nonce'),
'ajax_url' => admin_url('admin-ajax.php'),
'ajaxurl' => admin_url('admin-ajax.php'),

'plugin_url' => CCSP_MAILER_PLUGIN_URL,
'pluginUrl' => CCSP_MAILER_PLUGIN_URL,

'wp_editor_settings' => array(
'tinymce' => true,
'quicktags' => true,
'textarea_rows' => 20,
'media_buttons' => true,
),

'is_prod' => CCSP_MAILER_PROD ? 'true' : 'false',

'i18n' => array(
'lists' => __('Lists', 'ccsp-mailer'),
'tags' => __('Tags', 'ccsp-mailer'),
'segments' => __('Dynamic Segments', 'ccsp-mailer'),
'verification' => __('List Verification', 'ccsp-mailer'),
'companies' => __('Companies', 'ccsp-mailer'),
),
),
),

'deps' => array(
'vue',
'element-plus',
'echarts',
'papaparse',
),
),

'segment' => array(
'title' => __('Dynamic Segments', 'ccsp-mailer'),
'icon' => 'fa-filter',
'group' => 'Audience',
'capability' => null,
'path' => 'segment',
'export' => 'default',
'name' => 'SegmentsManager',
'css' => true,
'is_free' => false,
'localize' => array(
'var' => 'ccspmailer_admin',
'data' => array(
'nonce' => wp_create_nonce('ccspmailer_admin_nonce'),
'ajax_url' => admin_url('admin-ajax.php'),
'ajaxurl' => admin_url('admin-ajax.php'),
'plugin_url' => CCSP_MAILER_PLUGIN_URL,
'pluginUrl' => CCSP_MAILER_PLUGIN_URL,
'is_prod' => CCSP_MAILER_PROD ? 'true' : 'false',
),
),
'deps' => array(
'vue',
'element-plus',
'echarts',
),
),

'companies' => array(
'title' => __('Companies', 'ccsp-mailer'),
'icon' => 'fa-building',
'group' => 'Audience',
'capability' => null,
'path' => 'companies',
'export' => 'default',
'name' => 'CompaniesManager',
'css' => true,
'is_free' => false,
'localize' => array(
'var' => 'ccspmailer_admin',
'data' => array(
'nonce' => wp_create_nonce('ccspmailer_admin_nonce'),
'ajax_url' => admin_url('admin-ajax.php'),
'ajaxurl' => admin_url('admin-ajax.php'),
'plugin_url' => CCSP_MAILER_PLUGIN_URL,
'pluginUrl' => CCSP_MAILER_PLUGIN_URL,
'is_prod' => CCSP_MAILER_PROD ? 'true' : 'false',
),
),
'deps' => array(
'vue',
'element-plus',
'echarts',
),
),

);

$automation = array(

'automations' => array(
'title' => __('Automations', 'ccsp-mailer'),
'icon' => 'fa-project-diagram',
'group' => 'Automation',
'capability' => null,

'path' => 'automation',
'export' => 'default',
'name' => 'AutomationEngine',
'css' => 'automation',

'badge' => array(
'text' => __('New', 'ccsp-mailer'),
'type' => 'new',
),

'localize' => array(
'var' => 'ccspmailer_admin',
'data' => array(
'ajax_url' => admin_url('admin-ajax.php'),
'ajaxurl' => admin_url('admin-ajax.php'),
'nonce' => wp_create_nonce('ccspmailer_admin_nonce'),

'plugin_url' => CCSP_MAILER_PLUGIN_URL,

'ccspmailer_auto_nodes_url' =>
CCSP_MAILER_PLUGIN_URL . 'assets/_components/node_type.json',

'ccspmailer_auto_template_url' =>
CCSP_MAILER_PLUGIN_URL . 'assets/_components/automation_templates',

'wp_editor_settings' => array(
'tinymce' => true,
'quicktags' => true,
'textarea_rows' => 20,
'media_buttons' => true,
),

'i18n' => array(
'createWorkflow' => __('Create Workflow', 'ccsp-mailer'),
'triggers' => __('Triggers', 'ccsp-mailer'),
'actions' => __('Actions', 'ccsp-mailer'),
),
),
),

'deps' => array(
'@vue-flow/core',
'vue-flow-controls',
'vue-flow-background',
'vue-flow-minimap',
'echarts',
'element-plus',
),
),
);

$content = array(

'templates' => array(
'title' => __('Templates', 'ccsp-mailer'),
'icon' => 'fa-file-alt',
'group' => 'Content',
'capability' => null,
'path' => 'template',
'export' => 'default',
'name' => 'TemplatesApp',
'css' => 'template',
'badge' => null,
'is_free' => true,

'localize' => array(
'var' => 'ccspmailer_admin',
'data' => array(
'nonce' => wp_create_nonce('ccspmailer_admin_nonce'),
'ajax_url' => admin_url('admin-ajax.php'),
'ajaxurl' => admin_url('admin-ajax.php'),
'plugin_url' => CCSP_MAILER_PLUGIN_URL,
'pluginUrl' => CCSP_MAILER_PLUGIN_URL,

'wp_editor_settings' => array(
'tinymce' => true,
'quicktags' => true,
'textarea_rows' => 20,
'media_buttons' => true,
),

'is_prod' => CCSP_MAILER_PROD ? 'true' : 'false',

'i18n' => array(
'createTemplate' => __('Create Template', 'ccsp-mailer'),
'templateName' => __('Template Name', 'ccsp-mailer'),
'preview' => __('Preview', 'ccsp-mailer'),
),
),
),

'deps' => array(
'vue',
'element-plus',
'jszip',
'echarts',
),
),

'tempedit-mjml' => array(
'title' => __('MJML Email Editor', 'ccsp-mailer'),
'icon' => 'fa-code',
'group' => 'Content',
'capability' => null,
'path' => 'tempeditmjml',
'export' => 'default',
'name' => 'MjmlTemplateEditor',
'css' => 'tempeditmjml',
'badge' => null,
'is_free' => true,
'localize' => array(
'var' => 'ccspmailer_admin',
'data' => array(
'nonce' => wp_create_nonce('ccspmailer_admin_nonce'),
'wp_rest_nonce' => wp_create_nonce('wp_rest'),
'rest_url' => rest_url('ccsp-mailer/v1/templates/mjml'),
'ajax_url' => admin_url('admin-ajax.php'),
'ajaxurl' => admin_url('admin-ajax.php'),
'plugin_url' => CCSP_MAILER_PLUGIN_URL,
),
),
'deps' => array(
'vue',
'element-plus',
),
),

'template-subscribeforms' => array(
'title' => __('Subscription Forms', 'ccsp-mailer'),
'icon' => 'fa-user-plus',
'group' => 'Content',
'capability' => null,
'path' => 'template_subscribeform',
'export' => 'default',
'name' => 'TemplateSubscribeFormsApp',
'css' => 'template_subscribeform',
'badge' => null,

'is_free' => true,

'localize' => array(
'var' => 'ccspmailer_admin',
'data' => array(
'nonce' => wp_create_nonce('ccspmailer_admin_nonce'),
'ajax_url' => admin_url('admin-ajax.php'),
'ajaxurl' => admin_url('admin-ajax.php'),
'plugin_url' => CCSP_MAILER_PLUGIN_URL,
'pluginUrl' => CCSP_MAILER_PLUGIN_URL,
'is_prod' => CCSP_MAILER_PROD ? 'true' : 'false',
),
),

'deps' => array(
'vue',
'element-plus',
),
),

'template-center' => array(
'title' => __('Templates Center', 'ccsp-mailer'),
'icon' => 'fa-file-alt',
'group' => 'Content',
'capability' => null,
'path' => 'templatecenter',
'export' => 'default',
'name' => 'TemplatesCenter',
'css' => 'templatecenter',
'badge' => null,

'is_free' => true,

'localize' => null,
'deps' => array(
'vue',
'vue-router',
'element-plus',
),
),

'form-center' => array(
'title' => __('Forms Center', 'ccsp-mailer'),
'icon' => 'fa-pencil-alt',
'group' => 'Content',
'capability' => null,
'path' => 'forms/formcenter',
'export' => 'default',
'name' => 'FormsCenter',
'css' => 'forms/formcenter',
'badge' => null,
'is_free' => true,
'localize' => null,
'deps' => array(
'vue',
'vue-router',
),
),

'external-forms' => array(
'title' => __('External Forms', 'ccsp-mailer'),
'icon' => 'fa-external-link-alt',
'group' => 'Content',
'capability' => null,
'path' => 'forms/external/externalforms',
'export' => 'default',
'name' => 'ExternalFormsApp',
'css' => 'forms/external/externalforms',
'badge' => null,
'is_free' => true,
'localize' => array(
'var' => 'cpisIntegrationSettings',
'data' => array(
'restUrl' => esc_url_raw(rest_url('ccspmailer/v1/')),
'restNonce' => wp_create_nonce('wp_rest'),
'subscriberFields' => array(),
'defaultLists' => array(),
'defaultTags' => array(),
),
),
'deps' => array(
'vue',
'element-plus',
),
),

);

$communication = array(

'email-inbox' => array(
'title' => __('Email Inbox', 'ccsp-mailer'),
'icon' => 'fa-inbox',
'group' => 'Communication',
'capability' => null,
'is_free' => false,
'path' => 'inbox/inboxcenter',
'export' => 'default',
'name' => 'InboxCenter',
'css' => 'inbox/inboxcenter',
'badge' => null,

'localize' => array(
'var' => 'ccspmailer_admin',
'data' => array(
'nonce' => wp_create_nonce('ccspmailer_admin_nonce'),
'ajax_url' => admin_url('admin-ajax.php'),
'ajaxurl' => admin_url('admin-ajax.php'),
'plugin_url' => CCSP_MAILER_PLUGIN_URL,
'pluginUrl' => CCSP_MAILER_PLUGIN_URL,

'ccspmailer_logo_light' =>
CCSP_MAILER_PLUGIN_URL . 'assets/images/_logo_new/ccsp-mailer-light.png',

'ccspmailer_logo_dark' =>
CCSP_MAILER_PLUGIN_URL . 'assets/images/_logo_new/ccsp-mailer-dark.png',

'wp_editor_settings' => array(
'tinymce' => true,
'quicktags' => true,
'textarea_rows' => 20,
'media_buttons' => true,
'tinymce_settings' => array(
'wpautop' => false,
'forced_root_block' => false,
'cleanup' => false,
'verify_html' => false,
'extended_valid_elements' => '*[*]',
),
),

'is_prod' => CCSP_MAILER_PROD ? 'true' : 'false',
),
),

'deps' => array(
'vue',
'element-plus',
),
),

'whatsapp' => array(
'title' => __('WhatsApp', 'ccsp-mailer'),
'icon' => 'fab fa-whatsapp',
'group' => 'Communication',
'capability' => null,
'path' => 'whatsapp/whatsappcenter',
'export' => 'default',
'name' => 'WhatsappCenter',
'css' => 'whatsapp/whatsappcenter',
'badge' => null,

'is_free' => false,

'localize' => array(
'var' => 'ccspmailer_admin',
'data' => array(
'nonce' => wp_create_nonce('ccspmailer_admin_nonce'),
'ajax_url' => admin_url('admin-ajax.php'),
'ajaxurl' => admin_url('admin-ajax.php'),
'plugin_url' => CCSP_MAILER_PLUGIN_URL,
'pluginUrl' => CCSP_MAILER_PLUGIN_URL,
'is_prod' => CCSP_MAILER_PROD ? 'true' : 'false',
),
),

'deps' => array(
'vue',
'element-plus',
),
),

'push-notifications' => array(
'title' => __('Push Notify', 'ccsp-mailer'),
'icon' => 'fa-bell',
'group' => 'Communication',
'capability' => null,
'is_free' => false,

'path' => 'pushnotify/pushnotifycenter',
'export' => 'default',
'name' => 'PushNotifyCenter',
'css' => 'pushnotify/pushnotifycenter',

'localize' => array(
'var' => 'ccspmailer_admin',
'data' => array(
'nonce' => wp_create_nonce('ccspmailer_admin_nonce'),
'ajax_url' => admin_url('admin-ajax.php'),
'ajaxurl' => admin_url('admin-ajax.php'),
'plugin_url' => CCSP_MAILER_PLUGIN_URL,
'pluginUrl' => CCSP_MAILER_PLUGIN_URL,

'wp_editor_settings' => array(
'tinymce' => true,
'quicktags' => true,
'textarea_rows' => 20,
'media_buttons' => true,
),

'is_prod' => CCSP_MAILER_PROD ? 'true' : 'false',
),
),

'deps' => array(
'vue',
'echarts',
'element-plus',
),
),

'email-activity-center' => array(
'title' => __('Email Activities', 'ccsp-mailer'),
'icon' => 'fa-envelope',
'group' => 'Communication',
'is_free' => true,
'capability' => null,
'path' => 'activityemail',
'export' => 'default',
'name' => 'ActivityEmailCenter',
'css' => 'activityemail',
'badge' => null,
'localize' => null,
'deps' => array(
'vue',
'vue-router',
),
),

'email-activities' => array(
'title' => __('Email Activities', 'ccsp-mailer'),
'icon' => 'fa-envelope',
'group' => 'Communication',
'is_free' => true,
'capability' => null,
'path' => 'allemails',
'export' => 'default',
'name' => 'AllEmailsManager',
'css' => 'allemails',
'badge' => null,
'localize' => array(
'var' => 'ccspmailer_admin',
'data' => array(
'nonce' => wp_create_nonce('ccspmailer_admin_nonce'),
'ajax_url' => admin_url('admin-ajax.php'),
'ajaxurl' => admin_url('admin-ajax.php'),
'plugin_url' => CCSP_MAILER_PLUGIN_URL,
'pluginUrl' => CCSP_MAILER_PLUGIN_URL,
'is_prod' => CCSP_MAILER_PROD ? 'true' : 'false',
),
),
'deps' => array(
'vue',
'element-plus',
'echarts',
),
),

'email-provider-logs' => array(
'title' => __('Provider Logs', 'ccsp-mailer'),
'icon' => 'fa-server',
'group' => 'Communication',
'is_free' => true,
'capability' => null,
'path' => 'allprovider',
'export' => 'default',
'name' => 'EmailProviderWebhookLogs',
'css' => 'allprovider',
'badge' => null,
'localize' => array(
'var' => 'ccspmailer_admin',
'data' => array(
'nonce' => wp_create_nonce('ccspmailer_admin_nonce'),
'ajax_url' => admin_url('admin-ajax.php'),
'ajaxurl' => admin_url('admin-ajax.php'),
'plugin_url' => CCSP_MAILER_PLUGIN_URL,
'pluginUrl' => CCSP_MAILER_PLUGIN_URL,
'is_prod' => CCSP_MAILER_PROD ? 'true' : 'false',
),
),
'deps' => array(
'vue',
'element-plus',
),
),

);

$reporting = array(

'reports' => array(
'title' => __('Reports', 'ccsp-mailer'),
'icon' => 'fa-chart-pie',
'group' => 'Reporting',
'capability' => null,
'is_free' => true,
'path' => 'centralreport/reportcenter',
'export' => 'default',
'name' => 'ReportsCenter',

'css' => 'centralreport/reportcenter',
'badge' => array('text' => 'New', 'type' => 'new'),

'localize' => array(
'var' => 'ccspmailer_admin',
'data' => array(
'nonce' => wp_create_nonce('ccspmailer_admin_nonce'),
'ajax_url' => admin_url('admin-ajax.php'),
'ajaxurl' => admin_url('admin-ajax.php'),
'plugin_url' => CCSP_MAILER_PLUGIN_URL,
'pluginUrl' => CCSP_MAILER_PLUGIN_URL,

'ccspmailer_map_worldurl' =>
CCSP_MAILER_PLUGIN_URL . 'assets/maps/world2.json',

'ccspmailer_logo_light' =>
CCSP_MAILER_PLUGIN_URL . 'assets/images/_logo_new/ccsp-mailer-light.png',

'ccspmailer_logo_dark' =>
CCSP_MAILER_PLUGIN_URL . 'assets/images/_logo_new/ccsp-mailer-dark.png',

'is_prod' => CCSP_MAILER_PROD ? 'true' : 'false',

'i18n' => array(
'overview' => __('Overview', 'ccsp-mailer'),
'activityLog' => __('Activity Log', 'ccsp-mailer'),
'subscribers' => __('Subscribers', 'ccsp-mailer'),
'emails' => __('Emails', 'ccsp-mailer'),
'database' => __('Database', 'ccsp-mailer'),
'system' => __('System', 'ccsp-mailer'),
'incomingWebhook' => __('Incoming Webhook', 'ccsp-mailer'),
'outgoingWebhook' => __('Outgoing Webhook', 'ccsp-mailer'),
),
),
),
'deps' => array('echarts', 'element-plus'),
),
);

$integrations = array(

'integrations-center' => array(
'title' => __('Integrations', 'ccsp-mailer'),
'icon' => 'fa-plug',
'group' => 'Configuration',
'capability' => null,
'path' => 'integration/integration',
'export' => 'default',
'name' => 'IntegrationsCenter',
'css' => 'integration/integration',
'badge' => null,
'localize' => null,
'deps' => array(
'vue',
'vue-router',
),
),

'integrations-outgoing' => array(
'title' => __('Outgoing Webhooks', 'ccsp-mailer'),
'icon' => 'fa-arrow-alt-circle-up',
'group' => 'Configuration',
'capability' => null,
'path' => 'integration/webhook/outgoing-webhook',
'export' => 'default',
'name' => 'OutgoingWebhooksManager',
'css' => 'integration/webhook/outgoing-webhook',
'badge' => null,
'localize' => array(
'var' => 'ccspmailer_admin',
'data' => array(
'nonce' => wp_create_nonce('ccspmailer_admin_nonce'),
'ajax_url' => admin_url('admin-ajax.php'),
'ajaxurl' => admin_url('admin-ajax.php'),
'plugin_url' => CCSP_MAILER_PLUGIN_URL,
'pluginUrl' => CCSP_MAILER_PLUGIN_URL,
'is_prod' => CCSP_MAILER_PROD ? 'true' : 'false',
),
),
'deps' => array(
'vue',
'element-plus',
'echarts',
),
),

'integrations-incoming' => array(
'title' => __('Incoming Webhooks', 'ccsp-mailer'),
'icon' => 'fa-arrow-alt-circle-down',
'group' => 'Configuration',
'capability' => null,
'path' => 'integration/webhook/incoming-webhook',
'export' => 'default',
'name' => 'IncomingWebhooksManager',
'css' => 'integration/webhook/incoming-webhook',
'badge' => null,
'localize' => array(
'var' => 'ccspmailer_admin',
'data' => array(
'nonce' => wp_create_nonce('ccspmailer_admin_nonce'),
'ajax_url' => admin_url('admin-ajax.php'),
'ajaxurl' => admin_url('admin-ajax.php'),
'plugin_url' => CCSP_MAILER_PLUGIN_URL,
'pluginUrl' => CCSP_MAILER_PLUGIN_URL,
'is_prod' => CCSP_MAILER_PROD ? 'true' : 'false',
),
),
'deps' => array(
'vue',
'element-plus',
'echarts',
),
),

);

$aiwriter = array(
'ai-center' => array(
'title' => __('AI', 'ccsp-mailer'),
'icon' => 'fa-brain',
'group' => 'AI',
'capability' => 'manage_options',
'path' => 'aicenter',
'export' => 'default',
'name' => 'AICenter',
'css' => 'aicenter',
'badge' => null,
'localize' => null,
'deps' => array(
'vue',
'vue-router',
),
),

'aiwriter' => array(
'title' => __('AI Writer', 'ccsp-mailer'),
'icon' => 'fa-feather-alt',
'group' => 'AI',
'capability' => 'manage_options',
'path' => 'settings/ai/aiwriterui',
'export' => 'default',
'name' => 'AIWriter',
'css' => 'settings/ai/aiwriterui',
'badge' => array(
'text' => __('New', 'ccsp-mailer'),
'type' => 'new',
),
'localize' => null,
'deps' => array(
'vue',
'element-plus',
'aiwriterparser',
'dompurifier',
),
),
);

$smartlinks = array(
'smartlink-center' => array(
'title' => __('Smart Links', 'ccsp-mailer'),
'icon' => 'fa-link',
'group' => 'Marketing',
'capability' => null,
'path' => 'smartlinkcenter',
'export' => 'default',
'name' => 'SmartLinkCenter',
'css' => 'smartlinkcenter',
'badge' => null,
'localize' => null,
'deps' => array(
'vue',
'vue-router',
),
),

'smartlinks' => array(
'title' => __('Smart Links', 'ccsp-mailer'),
'icon' => 'fa-link',
'group' => 'Marketing',
'capability' => null,
'path' => 'smartlink',
'export' => 'default',
'name' => 'SmartLinksManager',
'css' => 'smartlink',
'badge' => null,
'localize' => array(
'var' => 'ccspmailer_admin',
'data' => array(
'nonce' => wp_create_nonce('ccspmailer_admin_nonce'),
'ajax_url' => admin_url('admin-ajax.php'),
'ajaxurl' => admin_url('admin-ajax.php'),
'plugin_url' => CCSP_MAILER_PLUGIN_URL,
'pluginUrl' => CCSP_MAILER_PLUGIN_URL,
'is_prod' => CCSP_MAILER_PROD ? 'true' : 'false',
),
),
'deps' => array(
'vue',
'element-plus',
'echarts',
),
),
);

$configuration = array(

'settings' => array(
'title' => __('Settings', 'ccsp-mailer'),
'icon' => 'fa-cog',
'group' => 'Configuration',
'capability' => 'manage_options',
'path' => 'settings/settingcenter',
'export' => 'default',
'name' => 'SettingsCenter',
'css' => true,
'is_free' => true,
'localize' => array(
'var' => 'ccspmailer_settings',
'data' => array(
'nonce' => wp_create_nonce('ccsp_settings_nonce'),
'ajaxurl' => admin_url('admin-ajax.php'),
'restUrl' => esc_url_raw(rest_url('ccsp/v1')),
'pluginUrl' => $this->plugin_url,
'i18n' => array(
'general' => __('General', 'ccsp-mailer'),
'emailConfig' => __('Email Configuration', 'ccsp-mailer'),
'apiKeys' => __('API Keys', 'ccsp-mailer'),
'save' => __('Save Changes', 'ccsp-mailer'),
),
),
),
'deps' => array('element-plus'),
),

'license' => array(
'title' => __('License', 'ccsp-mailer'),
'icon' => 'fa-key',
'group' => 'Configuration',
'capability' => 'manage_options',
'path' => 'licensecenter',
'export' => 'default',
'name' => 'LicenseCenter',
'css' => 'licensecenter',
'badge' => null,

'localize' => array(
'var' => 'ccspmailer_license',
'data' => array(
'ajaxurl' => admin_url('admin-ajax.php'),
'nonce' => wp_create_nonce('fct_license_nonce'),
'latestNonce' => wp_create_nonce('ccsp_mailer_check_latest_version'),
'slug' => 'ccsp-mailer',
'pluginName' => 'CloudCusp Mailer',
'pluginVersion' => defined('CCSP_MAILER_VERSION') ? CCSP_MAILER_VERSION : '1.0.0',
'purchaseUrl' => defined('CCSP_MAILER_PURCHASE_URL') ? CCSP_MAILER_PURCHASE_URL : '',
'pluginUrl' => CCSP_MAILER_PLUGIN_URL,

'pluginsUrl' => admin_url('plugins.php'),
'licenseStatus' => $license_data['licenseStatus'],
'maskedKey' => $license_data['maskedKey'],
'expiresOn' => $license_data['expiresOn'],
'latestVersion' => $license_data['latestVersion'],
'updateAvailable' => $license_data['updateAvailable'],
'remoteInfo' => $license_data['remoteInfo'],
),
),

'deps' => array(
'vue',
'element-plus',
),
),

);

$projects_tasks = array(

'projects-tasks' => array(
'title' => __('Projects & Tasks', 'ccsp-mailer'),
'icon' => 'fa-tasks',
'group' => 'Projects & Tasks',
'capability' => 'manage_options',
'path' => 'tasks/taskcenter',
'export' => 'default',
'name' => 'TaskCenter',
'css' => 'tasks/taskcenter',
'is_free' => false,
'localize' => array(
'var' => 'ccspmailer_admin',
'data' => array(
'ajax_url' => admin_url('admin-ajax.php'),
'ajaxurl' => admin_url('admin-ajax.php'),
'nonce' => wp_create_nonce('ccspmailer_admin_nonce'),
'plugin_url' => CCSP_MAILER_PLUGIN_URL,
'is_prod' => CCSP_MAILER_PROD ? 'true' : 'false',
),
),
'deps' => array(
'element-plus',
),
),
);

$modules = array_merge(
$overview,
$marketing,
$audience,
$automation,
$content,
$communication,
$reporting,
$integrations,
$aiwriter,
$configuration,
$smartlinks,
$projects_tasks,
);

return apply_filters('ccsp_spa_module_groups', $modules, array(
'overview' => $overview,
'marketing' => $marketing,
'audience' => $audience,
'projects_tasks' => $projects_tasks,

'automation' => $automation,
'content' => $content,
'communication' => $communication,
'reporting' => $reporting,
'integrations' => $integrations,
'aiwriter' => $aiwriter,
'configuration' => $configuration,
'smartlinks' => $smartlinks,

));
}

private function get_modules_config()
{
$modules = $this->get_module_groups();
$modules = apply_filters('ccsp_spa_modules', $modules);

$use_pro_paths = $this->is_pro_build()
&& defined('CCSP_MAILER_PRO_URL');

foreach ($modules as $key => &$mod) {
$path = isset($mod['path']) ? $mod['path'] : $key;

if ($use_pro_paths && !empty($mod['is_pro'])) {

$mod = $this->resolve_module_urls($key, $mod, $path, true);
} else {
$mod = $this->resolve_module_urls($key, $mod, $path, false);
}

if (!isset($mod['badge'])) {
$mod['badge'] = null;
} elseif (is_string($mod['badge'])) {
$type = strtolower($mod['badge']);
$mod['badge'] = array('text' => ucfirst($type), 'type' => $type);
} elseif (is_array($mod['badge'])) {
if (!isset($mod['badge']['type'])) {
$mod['badge']['type'] = 'info';
}
if (!isset($mod['badge']['text'])) {
$mod['badge']['text'] = ucfirst($mod['badge']['type']);
}
} else {
$mod['badge'] = null;
}

$mod['is_free'] = $this->is_module_free($key, $mod);
$mod['gated'] = $this->is_module_gated($key, $mod);

if (!empty($mod['gated'])) {
$mod['jsUrl'] = null;
$mod['cssUrl'] = null;
$mod['jsExists'] = false;
$mod['cssExists'] = false;
$mod['jsVersion'] = null;
}
}
unset($mod);

return $modules;
}

private function resolve_module_urls($key, $mod, $path, $from_pro = false)
{
$use_loader = class_exists('CCSP_Asset_Loader');

if ($use_loader) {
$js_exists = CCSP_Asset_Loader::asset_exists($path, 'js');
$css_exists = CCSP_Asset_Loader::asset_exists($path, 'css');
$js_url = CCSP_Asset_Loader::get_asset_path($path, 'js');
$js_ver = CCSP_Asset_Loader::get_asset_mtime($path, 'js');
$css_url = CCSP_Asset_Loader::get_asset_path($path, 'css');
$css_ver = CCSP_Asset_Loader::get_asset_mtime($path, 'css');
} else {
list($js_url, $js_ver, $js_exists) = $this->resolve_direct_asset($path, 'js');
list($css_url, $css_ver, $css_exists) = $this->resolve_direct_asset($path, 'css');
}

$load_css = isset($mod['css']) ? $mod['css'] : true;
if ($load_css === false) {
$mod['cssUrl'] = null;
$mod['cssExists'] = false;
} elseif (is_string($load_css)) {

if ($use_loader) {
$c_exists = CCSP_Asset_Loader::asset_exists($load_css, 'css');
$c_url = CCSP_Asset_Loader::get_asset_path($load_css, 'css');
$c_ver = CCSP_Asset_Loader::get_asset_mtime($load_css, 'css');
} else {
list($c_url, $c_ver, $c_exists) = $this->resolve_direct_asset($load_css, 'css');
}
$mod['cssUrl'] = $c_exists ? ($c_url . '?ver=' . $c_ver) : null;
$mod['cssExists'] = $c_exists;
} else {
$mod['cssUrl'] = $css_exists ? ($css_url . '?ver=' . $css_ver) : null;
$mod['cssExists'] = $css_exists;
}

$mod['jsUrl'] = $js_url . '?ver=' . $js_ver;
$mod['jsExists'] = $js_exists;
$mod['jsVersion'] = $js_ver;

return $mod;
}

private function get_config()
{
if ($this->config_cache !== null) {
return $this->config_cache;
}

$current_user = wp_get_current_user();

$capabilities = array();
if ($current_user && $current_user->exists()) {
foreach (array(
'manage_options', 'edit_posts', 'edit_pages', 'read',
'ccsp_mailer_manage_campaigns', 'ccsp_mailer_manage_contacts',
'ccsp_mailer_view_reports', 'ccsp_mailer_manage_settings',
) as $cap) {
$capabilities[$cap] = current_user_can($cap);
}
}

$logo_light = $this->plugin_url . '/assets/images/_logo_new/ccsp-mailer-light.png';
$logo_dark = $this->plugin_url . '/assets/images/_logo_new/ccsp-mailer-dark.png';

$flags = $this->get_layout_flags();

$config = array(
'pageSlug' => $this->page_slug,
'version' => $this->version,
'wpVersion' => get_bloginfo('version'),

'serverTime' => current_time('mysql'),

'pluginUrl' => $this->plugin_url,
'wpAdminUrl' => admin_url(),

'restBase' => esc_url_raw(rest_url('ccsp/v1')),
'restNonce' => wp_create_nonce('wp_rest'),

'modules' => $this->get_modules_config(),

'headerNav' => $this->get_header_nav_config(),

'headerNavMaxVisible' => $this->get_header_nav_max_visible(),

'menuCounts' => $this->get_menu_counts_config(),

'notifications' => $this->get_notifications_config(),

'license' => array(
'isValid' => $this->get_license_is_valid(),
'pageUrl' => admin_url('admin.php?page=ccsp-mailer-app#/license'),
),

'freePro' => array(
'isProBuild' => $this->is_pro_build(),
'hasProAccess' => $this->has_pro_access(),
'licensePageUrl' => admin_url('admin.php?page=ccsp-mailer-app#/license'),
'fallbacks' => $this->get_freepro_fallbacks(),
),

'i18n' => $this->get_localization_config(),

'layout' => array(
'use_leftside_nav' => (bool) $flags['use_leftside_nav'],
'use_ccsp_footer' => (bool) $flags['use_ccsp_footer'],

'mode' => $this->get_layout_mode(),
),

'branding' => array(
'name' => __('CloudCusp Mailer', 'ccsp-mailer'),
'shortName' => __('CloudCusp', 'ccsp-mailer'),
'tagline' => __('Email marketing, automated.', 'ccsp-mailer'),
'lightLogo' => $logo_light,
'darkLogo' => $logo_dark,
),

'user' => array(
'id' => $current_user ? $current_user->ID : 0,
'displayName' => $current_user ? $current_user->display_name : '',
'email' => $current_user ? $current_user->user_email : '',

'avatar' => $this->get_user_avatar_url($current_user, 64),
'hasCustomAvatar' => $this->user_has_custom_avatar($current_user),
'capabilities'=> $capabilities,
'logoutUrl' => wp_logout_url(admin_url()),

'ajaxUrl' => admin_url('admin-ajax.php'),
'avatarUploadNonce' => wp_create_nonce('ccspmailer_avatar_nonce'),
'avatarDeleteNonce' => wp_create_nonce('ccspmailer_avatar_nonce'),
),

'site' => array(
'name' => get_bloginfo('name'),
'url' => home_url(),
),

'preloader' => $this->get_preloader_config(),

'features' => array(
'commandPalette' => true,
'notifications' => true,
'quickActions' => true,
'themeSystem' => true,
'connectivityIndicator' => true,
),

'endpoints' => array(
'dashboard' => '/dashboard',
'campaigns' => '/campaigns',
'contacts' => '/contacts',
'reports' => '/reports',
'notifications' => '/notifications',
'search' => '/search',
),
);

$this->config_cache = apply_filters('ccsp_spa_config', $config);
return $this->config_cache;
}

private function get_preloader_config()
{
$logo_light = $this->plugin_url . '/assets/images/_logo_new/ccsp-mailer-light.png';
$logo_dark = $this->plugin_url . '/assets/images/_logo_new/ccsp-mailer-dark.png';

return apply_filters('ccsp_spa_preloader_config', array(
'showLogo' => true,
'logoUrl' => $logo_light,
'logoUrlDark' => $logo_dark,
'brandText' => __('CloudCusp Mailer', 'ccsp-mailer'),
'brandMark' => 'CC',
'primaryText' => __('CloudCusp Mailer', 'ccsp-mailer'),
'secondaryText' => __('Preparing your workspace...', 'ccsp-mailer'),
'lightBackground' => '#f4f5fb',
'darkBackground' => '#0b0e1a',
'accentColor' => '#6366f1',
'minDisplayTime' => 400,
'maxWaitTime' => 15000,
'fadeDuration' => 350,
));
}

private function is_spa_page($hook = null)
{
if ($hook !== null) {
return strpos($hook, $this->page_slug) !== false;
}
if (isset($GLOBALS['hook_suffix']) && strpos($GLOBALS['hook_suffix'], $this->page_slug) !== false) {
return true;
}
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
if (is_admin() && isset($_GET['page']) && $_GET['page'] === $this->page_slug) {
return true;
}
return false;
}

private static function get_avatar_dir()
{
$uploads = wp_upload_dir();
$base_dir = trailingslashit($uploads['basedir']) . 'ccsp_mailer_avatar';
$base_url = trailingslashit($uploads['baseurl']) . 'ccsp_mailer_avatar';

if (!file_exists($base_dir)) {
wp_mkdir_p($base_dir);

@file_put_contents(trailingslashit($base_dir) . 'index.php', "<?php\n// Silence is golden.\n");
}

return array(
'dir' => $base_dir,
'url' => $base_url,
'error' => !empty($uploads['error']),
);
}

private static function sanitize_avatar_name_part($raw)
{
$s = strtolower((string) $raw);

$s = preg_replace('/[^a-z0-9_\-]+/', '-', $s);
$s = preg_replace('/-{2,}/', '-', $s);
$s = trim($s, '-');
if ($s === '') {
$s = 'user';
}
return $s;
}

private static function find_user_avatar_file($user)
{
if (!$user || !$user->ID) {
return null;
}
$dir = self::get_avatar_dir();
if (!is_dir($dir['dir'])) {
return null;
}
$prefix = self::sanitize_avatar_name_part($user->user_login) . '-' . (int) $user->ID . '-';
$allowed = array('png', 'jpg', 'jpeg', 'webp');
$best = null;
$best_mtime = 0;
try {
$it = new DirectoryIterator($dir['dir']);
} catch (Exception $e) {
return null;
}
foreach ($it as $f) {
if ($f->isDot() || !$f->isFile()) {
continue;
}
$name = $f->getFilename();
if (strpos($name, $prefix) !== 0) {
continue;
}
$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
if (!in_array($ext, $allowed, true)) {
continue;
}
$mtime = $f->getMtime();
if ($mtime > $best_mtime) {
$best_mtime = $mtime;
$best = $f->getPathname();
}
}
return $best;
}

public static function get_user_avatar_url($user, $size = 64)
{
$file = self::find_user_avatar_file($user);
if (!$file) {

return get_avatar_url($user, array('size' => (int) $size));
}
$dir = self::get_avatar_dir();
$name = basename($file);
$url = trailingslashit($dir['url']) . $name;

$mtime = @filemtime($file);
if ($mtime) {
$url .= '?v=' . $mtime;
}
return $url;
}

private function user_has_custom_avatar($user)
{
return (bool) $this->find_user_avatar_file($user);
}

private function delete_user_avatar_files($user, $exclude_path = '')
{
$file = $this->find_user_avatar_file($user);
if (!$file) {
return 0;
}

$dir = $this->get_avatar_dir();
if (!is_dir($dir['dir'])) {
return 0;
}
$prefix = $this->sanitize_avatar_name_part($user->user_login) . '-' . (int) $user->ID . '-';
$allowed = array('png', 'jpg', 'jpeg', 'webp');
$removed = 0;
try {
$it = new DirectoryIterator($dir['dir']);
} catch (Exception $e) {
return 0;
}
foreach ($it as $f) {
if ($f->isDot() || !$f->isFile()) {
continue;
}
$name = $f->getFilename();
if (strpos($name, $prefix) !== 0) {
continue;
}
$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
if (!in_array($ext, $allowed, true)) {
continue;
}

$pathname = $f->getPathname();

if (
'' !== $exclude_path
&& wp_normalize_path($pathname) === wp_normalize_path($exclude_path)
) {
continue;
}

wp_delete_file($pathname);

if (!file_exists($pathname)) {
++$removed;
}

}
return $removed;
}

public function ajax_avatar_upload()
{

$nonce = $this->get_sanitized_request_nonce('nonce');

if (!wp_verify_nonce($nonce, 'ccspmailer_avatar_nonce')) {
wp_send_json_error(array('message' => __('Security check failed. Please refresh the page and try again.', 'ccsp-mailer')), 403);
}
if (!is_user_logged_in() || !current_user_can('read')) {
wp_send_json_error(array('message' => __('You must be logged in to update your avatar.', 'ccsp-mailer')), 401);
}

$user = wp_get_current_user();
if (!$user || !$user->ID) {
wp_send_json_error(array('message' => __('No user found for this request.', 'ccsp-mailer')), 401);
}

if (empty($_FILES['file'])) {
wp_send_json_error(array('message' => __('No file was received. Please choose an image to upload.', 'ccsp-mailer')), 400);
}

$file = $_FILES['file'];

if (isset($file['error']) && $file['error'] !== UPLOAD_ERR_OK) {
wp_send_json_error(array('message' => $this->file_upload_error_message($file['error'])), 400);
}
if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
wp_send_json_error(array('message' => __('The uploaded file is missing or invalid.', 'ccsp-mailer')), 400);
}

$allowed_mimes = array(
'image/png' => 'png',
'image/jpeg' => 'jpg',
'image/webp' => 'webp',
);
$finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
$real_mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
if ($finfo) {
finfo_close($finfo);
}

if (!$real_mime) {
$checked = function_exists('wp_check_filetype_and_ext')
? wp_check_filetype_and_ext($file['tmp_name'], $file['name'])
: array('type' => null);
$real_mime = isset($checked['type']) ? $checked['type'] : null;
}
if (!$real_mime || !isset($allowed_mimes[$real_mime])) {
wp_send_json_error(array(
'message' => __('Only PNG, JPG and WebP images are allowed. SVG and other formats are not supported.', 'ccsp-mailer'),
), 415);
}
$ext = $allowed_mimes[$real_mime];

$max_bytes = (int) apply_filters('ccsp_spa_avatar_max_bytes', 2 * 1024 * 1024);
if (isset($file['size']) && (int) $file['size'] > $max_bytes) {

wp_send_json_error(
array(
'message' => sprintf(
/* translators: %s: Maximum image size in megabytes */
__( 'The image is too large. Maximum size is %s MB.', 'ccsp-mailer' ),
'2'
),
),
413
);

}

$probe = false;
if ($real_mime === 'image/png' && function_exists('imagecreatefrompng')) {
$probe = @imagecreatefrompng($file['tmp_name']);
} elseif ($real_mime === 'image/jpeg' && function_exists('imagecreatefromjpeg')) {
$probe = @imagecreatefromjpeg($file['tmp_name']);
} elseif ($real_mime === 'image/webp' && function_exists('imagecreatefromwebp')) {
$probe = @imagecreatefromwebp($file['tmp_name']);
}
if ($probe !== false) {

if (function_exists('imagedestroy')) {
@imagedestroy($probe);
}
} elseif (function_exists('imagecreatefrompng')
|| function_exists('imagecreatefromjpeg')
|| function_exists('imagecreatefromwebp')) {

wp_send_json_error(array('message' => __('The image file appears to be corrupted. Please try a different image.', 'ccsp-mailer')), 422);
}

$dir = self::get_avatar_dir();

if (
!empty($dir['error'])
|| !is_dir($dir['dir'])
|| !wp_is_writable($dir['dir'])
) {
wp_send_json_error(
array('message' => __('Could not create the avatar storage directory.', 'ccsp-mailer')),
500
);
}

$slug = $this->sanitize_avatar_name_part($user->user_login);
$timestamp = current_time('YmdHis');
$preferred_filename = $slug . '-' . (int) $user->ID . '-' . $timestamp . '.' . $ext;

require_once ABSPATH . 'wp-admin/includes/file.php';

$avatar_upload_dir_filter = static function ($uploads) use ($dir) {
$uploads['path'] = $dir['dir'];
$uploads['url'] = $dir['url'];
$uploads['subdir'] = '';
$uploads['basedir'] = $dir['dir'];
$uploads['baseurl'] = $dir['url'];
$uploads['error'] = false;

return $uploads;
};

$file['name'] = $preferred_filename;

add_filter('upload_dir', $avatar_upload_dir_filter);

try {
$uploaded = wp_handle_upload(
$file,
array(
'test_form' => false,
'mimes' => array(
'jpg|jpeg' => 'image/jpeg',
'png' => 'image/png',
'webp' => 'image/webp',
),
)
);
} finally {
remove_filter('upload_dir', $avatar_upload_dir_filter);
}

if (!is_array($uploaded) || !empty($uploaded['error']) || empty($uploaded['file'])) {
wp_send_json_error(
array('message' => __('Could not save the uploaded image. Please try again.', 'ccsp-mailer')),
500
);
}

$destination = $uploaded['file'];

$this->delete_user_avatar_files($user, $destination);

// // phpcs:ignore Generic.PHP.ForbiddenFunctions.Found -- Moving validated upload directly to custom plugin upload directory.

$filename = wp_basename($destination);

if ('' === $filename || !file_exists($destination)) {
wp_send_json_error(
array('message' => __('Could not save the uploaded image. Please try again.', 'ccsp-mailer')),
500
);
}

$file_mtime = filemtime($destination);

$url = trailingslashit($dir['url'])
. rawurlencode($filename)
. '?v=' . (false !== $file_mtime ? (int) $file_mtime : time());

wp_send_json_success(array(
'message' => __('Avatar updated.', 'ccsp-mailer'),
'avatar' => $url,
'hasCustomAvatar' => true,
));
}

public function ajax_avatar_delete()
{

$nonce = $this->get_sanitized_request_nonce('nonce');

if (!wp_verify_nonce($nonce, 'ccspmailer_avatar_nonce')) {
wp_send_json_error(array('message' => __('Security check failed. Please refresh the page and try again.', 'ccsp-mailer')), 403);
}
if (!is_user_logged_in() || !current_user_can('read')) {
wp_send_json_error(array('message' => __('You must be logged in to remove your avatar.', 'ccsp-mailer')), 401);
}
$user = wp_get_current_user();
if (!$user || !$user->ID) {
wp_send_json_error(array('message' => __('No user found for this request.', 'ccsp-mailer')), 401);
}

$removed = $this->delete_user_avatar_files($user);

$fallback = get_avatar_url($user, array('size' => 64));

wp_send_json_success(array(
'message' => $removed
? __('Avatar removed. Reverted to Gravatar.', 'ccsp-mailer')
: __('No custom avatar was found to remove.', 'ccsp-mailer'),
'avatar' => $fallback,
'hasCustomAvatar' => false,
'removed' => $removed,
));
}

private function file_upload_error_message($code)
{
switch ((int) $code) {
case UPLOAD_ERR_INI_SIZE:
case UPLOAD_ERR_FORM_SIZE:
return __('The uploaded file is too large.', 'ccsp-mailer');
case UPLOAD_ERR_PARTIAL:
return __('The file was only partially uploaded. Please try again.', 'ccsp-mailer');
case UPLOAD_ERR_NO_FILE:
return __('No file was selected. Please choose an image to upload.', 'ccsp-mailer');
case UPLOAD_ERR_NO_TMP_DIR:
return __('Server is missing a temporary folder. Contact an administrator.', 'ccsp-mailer');
case UPLOAD_ERR_CANT_WRITE:
return __('Failed to write the file to disk. Contact an administrator.', 'ccsp-mailer');
case UPLOAD_ERR_EXTENSION:
return __('A PHP extension blocked the upload. Contact an administrator.', 'ccsp-mailer');
default:
return __('An unknown upload error occurred. Please try again.', 'ccsp-mailer');
}
}

// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter

}