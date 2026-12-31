<?php

if (!defined('ABSPATH')) {
exit;
}

if (class_exists('CCSP_Mailer_Plugin')) {
return;
}

class CCSP_Mailer_Plugin {

private static $instance = null;

public static function get_instance() {
if (null === self::$instance) {
self::$instance = new self();
}
return self::$instance;
}

private static function module_tiers() {
return array(

'core.logger' => 'core',
'core.device-detector' => 'core',
'core.event-system' => 'core',
'core.database' => 'core',
'core.integrity' => 'core',
'core.asset-loader' => 'core',

'core.email-sender' => 'core',

'core.cron-manager' => 'core',
'core.email-send-wrap' => 'core',
'core.spa' => 'core',
'core.bounce' => 'core',
'core.public' => 'core',
'core.validate_email' => 'core',

'free.mailer-core' => 'free',
'free.analytics' => 'free',
'free.auto-setting' => 'free',
'free.template-builder' => 'free',

'free.integration-system' => 'free',

'free.crm-score' => 'free',
'free.admin' => 'free',
'free.recipient-pane' => 'free',
'free.settings' => 'free',
'free.analytics-vue' => 'free',
'free.central-report' => 'free',

'pro.push-notify' => 'pro',
'pro.whatsapp' => 'pro',
'pro.digest' => 'pro',

'pro.segmentbuilder' => 'pro',

'pro.geoip' => 'pro',

'pro.email-inbox' => 'pro',
'pro.single-reports' => 'pro',
'pro.webhook-provider' => 'pro',
'pro.incoming-webhooks' => 'pro',
'pro.outgoing-webhooks' => 'pro',
'pro.roles-permissions' => 'pro',
'pro.aiwriter' => 'pro',
'pro.tasks' => 'pro',
'pro.projects' => 'pro',
'pro.automation' => 'pro',
'pro.licensing' => 'pro',
);
}

private function module_loads($key) {

if (defined('CCSP_MAILER_ISPRO') && CCSP_MAILER_ISPRO) {
return true;
}

$tiers = self::module_tiers();
$tier = isset($tiers[$key]) ? $tiers[$key] : 'free';
return $tier !== 'pro';
}

private function __construct() {
$this->init_hooks();

if (class_exists('CCSP_Logger')) {
CCSP_Logger::init();
}
$this->load_dependencies();

add_action('init', array($this, 'register_webhook_cron'));
}

private function init_hooks() {

add_action('init', array($this, 'load_textdomain'), 0);

add_action('init', array($this, 'init'), 10);
add_action('init', array($this, 'init_event_manager'), 10);

add_action('admin_notices', array($this, 'show_activation_warning'));

}

private function load_dependencies() {

require_once CCSP_MAILER_INCLUDES_DIR . 'spa/php/class-ccsp-spa.php';

if ($this->module_loads('core.logger')) {

require_once CCSP_MAILER_INCLUDES_DIR . 'logger/class-ccsp-logger.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'logger/class-ccsp-log-reader.php';
}

if ($this->module_loads('core.device-detector')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'class-device-detector.php';
}

if ($this->module_loads('core.event-system')) {

require_once CCSP_MAILER_INCLUDES_DIR . 'event-system/class-ccsp-event-config.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'event-system/class-ccsp-event.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'event-system/class-ccsp-event-handler.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'event-system/class-ccsp-event-manager.php';

require_once CCSP_MAILER_INCLUDES_DIR . 'logger/class-ccsp-activity-logger.php';
}

if ($this->module_loads('free.mailer-core')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp-mailer.php';
}

if ($this->module_loads('core.database')) {

require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp-database.php';

require_once CCSP_MAILER_INCLUDES_DIR . 'db_migrator/class-db-helper.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'db_migrator/class-db-migration.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'db_migrator/class-db-migrator.php';

require_once CCSP_MAILER_INCLUDES_DIR . 'db_migrator/free/class-db-schema-free.php';
}

if ($this->module_loads('core.integrity')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'integrity/class-ccsp-config.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'integrity/class-ccsp-encryption.php';
}

if ($this->module_loads('core.asset-loader')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp-asset-loader.php';
}

if ($this->module_loads('core.email-sender')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp-email-sender.php';
}
if ($this->module_loads('free.analytics')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp-analytics.php';
}

if ($this->module_loads('core.cron-manager')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'settings/cronmanager.php';
}

if ($this->module_loads('core.email-send-wrap')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'email_sender/aaemail_send_wrapper.php';
}

if ($this->module_loads('free.crm-score')) {

require_once CCSP_MAILER_INCLUDES_DIR . 'crm_score_calc/ccsp-crm-score-helpers.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'crm_score_calc/class-ccsp-mailer-crm-score.php';

require_once CCSP_MAILER_INCLUDES_DIR . 'crm_score_calc/ccsp-crm-cron.php';
}

if ($this->module_loads('pro.geoip')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'geo_info/class-ccsp-geoip-resolver.php';
}

if ($this->module_loads('pro.push-notify')) {

require_once CCSP_MAILER_INCLUDES_DIR . 'pushnotify/configs/class-pnconfig-general.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'pushnotify/configs/class-pnconfig-subs.php';

require_once CCSP_MAILER_INCLUDES_DIR . 'pushnotify/audience/class-devices.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'pushnotify/audience/class-tags.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'pushnotify/audience/class-topics.php';

require_once CCSP_MAILER_INCLUDES_DIR . 'pushnotify/delivery/class-pn-campaign.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'pushnotify/delivery/class-pn-createcampaign.php';

require_once CCSP_MAILER_INCLUDES_DIR . 'pushnotify/analytics/ccsp-push-analytics.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'pushnotify/analytics/ccsp-push-singleanalytics.php';

require_once CCSP_MAILER_INCLUDES_DIR . 'pushnotify/ccsp-push-adapter.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'pushnotify/ccsp-push-cron.php';

require_once CCSP_MAILER_INCLUDES_DIR . 'pushnotify/ccsp-push-front.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'pushnotify/ccsp-push-database.php';

require_once CCSP_MAILER_INCLUDES_DIR . 'pushnotify/public/ccsp-push-public.php';
}

if ($this->module_loads('pro.email-inbox')) {

require_once CCSP_MAILER_INCLUDES_DIR . 'emailinbox/settings/settings.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'emailinbox/inbox/emailinbox.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'emailinbox/settings/emailsimapfetch.php';
}

if ($this->module_loads('free.integration-system')) {
require_once CCSP_MAILER_INCLUDES_DIR
. 'integration/class-integration-loader.php';
}

if ($this->module_loads('free.template-builder')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp_email_temp_build.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp_email_sections.php';

require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp-template-export.php';

require_once CCSP_MAILER_INCLUDES_DIR . 'component/class-email-tempbuild.php';

}

if ($this->module_loads('free.analytics')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp-analytics-vue.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp-analytics-report.php';
}
if ($this->module_loads('free.auto-setting')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp-wp_auto_setting.php';
}

if ($this->module_loads('pro.single-reports')) {

require_once CCSP_MAILER_INCLUDES_DIR . 'reports/single/class-normal.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'reports/single/class-recurring.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'reports/single/class-sequence.php';

require_once CCSP_MAILER_INCLUDES_DIR . 'reports/single/class-normal-actions.php';

require_once CCSP_MAILER_INCLUDES_DIR . 'reports/single/class-recurring-actions.php';

require_once CCSP_MAILER_INCLUDES_DIR . 'reports/single/class-sequence-actions.php';
}

if ($this->module_loads('core.bounce')) {
require_once CCSP_MAILER_PUBLIC_DIR . 'class-ccsp-bounce_handler.php';
}

if ($this->module_loads('pro.webhook-provider')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'email_provider_webhook/webhook-loader-whprnew.php';
}

if ($this->module_loads('core.validate_email')) {
require_once CCSP_MAILER_INCLUDES_DIR .'component/class-emailcontent-validate.php';
}

if ($this->module_loads('pro.roles-permissions')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'roles/class-ccsp-mailer-permission-engine.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'roles/class-ccsp-mailer-permission-api.php';
}

if ($this->module_loads('pro.aiwriter')) {

require_once CCSP_MAILER_INCLUDES_DIR . 'aiwriter/class-ccsp-mailer-ai.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'aiwriter/class-ccsp-mailer-aiwriter-settings-api.php';

require_once CCSP_MAILER_INCLUDES_DIR . 'aiwriter/class-ccsp-mailer-aiwriter-ui.php';
}

if ($this->module_loads('pro.tasks')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'tasks/CCSP_Mailer_AllTasks.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'tasks/CCSP_Mailer_TaskDetail.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'tasks/CCSP_Mailer_TaskForm.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'tasks/CCSP_Mailer_CalendarTask.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'tasks/CCSP_Mailer_MyTasks.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'tasks/CCSP_Mailer_Task_Setting.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'tasks/CCSP_Mailer_Task_ActivityLog.php';
}

if ($this->module_loads('pro.projects')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'tasks/projects/CCSP_Mailer_AllProjects.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'tasks/projects/CCSP_Mailer_ProjectDetails.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'tasks/projects/CCSP_Mailer_CreateEditProject.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'tasks/projects/CCSP_Mailer_ProjectSettings.php';
}

if ($this->module_loads('pro.incoming-webhooks')) {

require_once(CCSP_MAILER_INCLUDES_DIR . 'webhooks/incoming/class-ccsp-incoming-webhook-handler.php');
require_once(CCSP_MAILER_INCLUDES_DIR . 'webhooks/incoming/class-ccsp-incoming-webhook-processor.php');
require_once(CCSP_MAILER_INCLUDES_DIR . 'webhooks/incoming/class-ccsp-incoming-webhook-actions.php');
require_once(CCSP_MAILER_INCLUDES_DIR . 'webhooks/incoming/class-ccsp-incoming-webhook-queue-manager.php');
require_once(CCSP_MAILER_INCLUDES_DIR . 'webhooks/incoming/class-ccsp-incoming-webhook-logger.php');
}

if (is_admin()) {
if ($this->module_loads('free.admin')) {
require_once CCSP_MAILER_ADMIN_DIR . 'class-ccsp-admin.php';
}
if ($this->module_loads('free.settings')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp-settings.php';
}
if ($this->module_loads('free.analytics')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp-analytics-report.php';
}
if ($this->module_loads('free.recipient-pane')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'component/class-recipient-pane.php';
}
if ($this->module_loads('pro.segmentbuilder')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'component/class-segmentbuilder.php';
}
if ($this->module_loads('pro.automation')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'automation/class-automation-admin.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'automation/class-automation-bootstrap.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'automation/analytics/class-ccsp-automation-analytics.php';
}
}

if ($this->module_loads('core.public')) {
require_once CCSP_MAILER_PUBLIC_DIR . 'class-ccsp-public.php';

}

if ($this->module_loads('pro.digest')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp-digest.php';
require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp-digest-sender.php';
}

if ($this->module_loads('pro.licensing')) {
require_once CCSP_MAILER_UPDATER_DIR . 'ccsp-mailer-licensing.php';
}
}

public function init() {

new CCSP_Spa();

if ($this->module_loads('free.mailer-core')) {
new CCSP_Mailer();
}

if (is_admin()) {
if ($this->module_loads('free.admin')) {
new CCSP_Mailer_Admin();
}
if ($this->module_loads('free.settings')) {
new ccsp_central_settings();
}
if ($this->module_loads('free.analytics-vue')) {
new CCSP_Analytics_Vue();
}
if ($this->module_loads('free.central-report')) {
new ccsp_central_report();
}
if ($this->module_loads('free.recipient-pane')) {
new CCSP_Email_Recipient_Pane();
}
if ($this->module_loads('pro.segmentbuilder')) {
new CCSP_Segment_Builder();
}
if ($this->module_loads('pro.automation')) {
new cloudcusp_mailer_automation_admin();
new CCSP_Automation_Analytics();
}

if ($this->module_loads('core.cron-manager')) {
new CCSP_Cron_Manager();
}

if ($this->module_loads('pro.single-reports')) {

new ccsp_singlereport_normal();
new ccsp_singlereport_recurring();
new ccsp_singlereport_sequence();

new ccsp_singlereport_normal_filters();

new ccsp_singlereport_recurring_filters();

new ccsp_singlereport_sequence_filters();
}

if ($this->module_loads('pro.digest')) {
new CCSP_CRM_Digest_Manager();
}

if ($this->module_loads('pro.push-notify')) {

new CCSP_PNConfig_General();
new CCSP_PNConfig_subsprmpt();
new CCSP_PNConfig_analytics();
new CCSP_PNConfig_single_analytics();

new CCSP_PNConfig_devices();
new CCSP_PNConfig_tags();
new CCSP_PNConfig_topics();

new CCSP_PNConfig_campaigns();
new CCSP_PNConfig_campaign_create();
}

if ($this->module_loads('pro.email-inbox')) {

new CCSP_EmailInbox_Settings();
new CCSP_EmailInbox();
new CCSP_EmailInbox_IMAPFetch();
}

}

if ($this->module_loads('core.public')) {
new CCSP_Mailer_Public();
}

if ($this->module_loads('pro.webhook-provider')) {
if (class_exists('CCSP_Email_Provider_Webhook_Process_WhprNew')) {
$GLOBALS['ccsp_webhook_processor_whprnew'] =
new CCSP_Email_Provider_Webhook_Process_WhprNew();
}

}

if ($this->module_loads('pro.roles-permissions')) {
if (class_exists('CCSP_Mailer_Permission_Engine')) {
CCSP_Mailer_Permission_Engine::instance()->init();
}
if (class_exists('CCSP_Mailer_Permission_API')) {
CCSP_Mailer_Permission_API::instance();
}
}

if ($this->module_loads('pro.aiwriter')) {
if (class_exists('CCSP_Mailer_AIWriter_Settings_API')) {
CCSP_Mailer_AIWriter_Settings_API::instance();
}

if (class_exists('CCSP_Mailer_AIWriter_UI_API')) {
CCSP_Mailer_AIWriter_UI_API::instance();
}
}

if ($this->module_loads('pro.tasks')) {
if (class_exists('CCSP_Mailer_AllTasks')) {
CCSP_Mailer_AllTasks::instance()->init();
}

if (class_exists('CCSP_Mailer_TaskDetail')) {
CCSP_Mailer_TaskDetail::instance()->init();
}

if (class_exists('CCSP_Mailer_TaskForm')) {
CCSP_Mailer_TaskForm::instance()->init();
}

if (class_exists('CCSP_Mailer_CalendarTask')) {
CCSP_Mailer_CalendarTask::instance()->init();
}

if (class_exists('CCSP_Mailer_MyTasks')) {
CCSP_Mailer_MyTasks::instance()->init();
}

if (class_exists('CCSP_Mailer_Task_Setting')) {
CCSP_Mailer_Task_Setting::instance()->init();
}

if(class_exists('CCSP_Mailer_Task_ActivityLog')){
CCSP_Mailer_Task_ActivityLog::instance()->init();
}
}

if ($this->module_loads('pro.projects')) {

if(class_exists('CCSP_Mailer_AllProjects')){
CCSP_Mailer_AllProjects::instance()->init();
}

if(class_exists('CCSP_Mailer_ProjectDetails')){
CCSP_Mailer_ProjectDetails::instance()->init();
}

if(class_exists('CCSP_Mailer_CreateEditProject')){
CCSP_Mailer_CreateEditProject::instance()->init();
}

if(class_exists('CCSP_Mailer_ProjectSettings')){
CCSP_Mailer_ProjectSettings::instance()->init();
}
}

if (
$this->module_loads('free.integration-system')
&& class_exists('CCSP_Integration_Loader')
) {
CCSP_Integration_Loader::instance()->init();
}

if ($this->module_loads('free.template-builder')) {
if (class_exists('CCSP_Mailer_MjmlTemplates')) {
CCSP_Mailer_MjmlTemplates::instance()->init();
}
}

if ($this->module_loads('pro.push-notify')) {

if (class_exists('CCSPMailer_Push_front')) {
new CCSPmailer_Push_front();
}
if (class_exists('CCSPMailer_Push_Database')) {
new CCSPmailer_Push_Database();
}

if (class_exists('CCSP_PN_Cron')) {
new CCSP_PN_Cron();
}
if (class_exists('CCSP_Mailer_Push_Adapter')) {
new CCSP_Mailer_Push_Adapter();
}

if (class_exists('CCSP_Mailer_Push_Public')) {
new CCSP_Mailer_Push_Public();
}
}

$this->maybe_upgrade_db();

$this->ensure_core_crons();

if ($this->module_loads('pro.licensing')) {
if (is_admin() || (defined('WP_CLI') && WP_CLI)) {
CCSP_Mailer_Licensing::init();
}
}
}

public function ensure_core_crons() {
if (!apply_filters('ccsp_mailer_selfheal_crons', true)) {
return;
}

$core_crons = array(

'ccspmailer_process_queue' => 'every_2_minutes',
'ccspmailer_cleanup_logs' => 'daily',
'ccspmailer_process_normal_campaigns' => 'every_5_minutes',
'ccspmailer_campaign_aggregator' => 'daily',
);

foreach ($core_crons as $hook => $schedule) {
if (!wp_next_scheduled($hook)) {
wp_schedule_event(time(), $schedule, $hook);
}
}
}

public function load_textdomain() {
// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Required for Loco Translate, WPML, and self-hosted language packs in languages/.
load_plugin_textdomain('ccsp-mailer', false, dirname(CCSP_MAILER_PLUGIN_BASENAME) . '/languages/');
}

public function activate() {

if (class_exists('CCSP_DB_Migrator')) {
$migrator = new CCSP_DB_Migrator();
$migrator->run_pending_migrations();
}

if (class_exists('CCSP_Logger')) {
CCSP_Logger::init();
CCSP_Logger::get_instance();
}

if (!wp_next_scheduled('ccspmailer_process_queue')) {
wp_schedule_event(time(), 'every_2_minutes', 'ccspmailer_process_queue');
}

if (!wp_next_scheduled('ccspmailer_cleanup_logs')) {
wp_schedule_event(time(), 'daily', 'ccspmailer_cleanup_logs');
}

if (!wp_next_scheduled('ccspmailer_process_normal_campaigns')) {
wp_schedule_event(time(), 'every_5_minutes', 'ccspmailer_process_normal_campaigns');
}

$is_pro_build = defined('CCSP_MAILER_ISPRO') && CCSP_MAILER_ISPRO;

if ($is_pro_build) {

if (!wp_next_scheduled('ccspmailer_process_recurring_campaigns')) {
wp_schedule_event(time(), 'hourly', 'ccspmailer_process_recurring_campaigns');
}

if (!wp_next_scheduled('ccspmailer_process_sequences')) {
wp_schedule_event(time(), 'every_5_minutes', 'ccspmailer_process_sequences');
}
}

if (!wp_next_scheduled('ccspmailer_campaign_aggregator')) {
wp_schedule_event(time(), 'daily', 'ccspmailer_campaign_aggregator');
}

if ($this->module_loads('pro.webhook-provider')) {
if (!wp_next_scheduled('ccsp_process_email_provider_webhooks')) {
wp_schedule_event(time(), 'daily', 'ccsp_process_email_provider_webhooks');
ccsp_log('[Bounce Webhook Processor] Scheduled ccsp_process_email_provider_webhooks event');
}
}

if ($this->module_loads('pro.incoming-webhooks')) {
if (!wp_next_scheduled('ccsp_process_incoming_webhooks')) {
wp_schedule_event(time(), 'hourly', 'ccsp_process_incoming_webhooks');
ccsp_log('[Webhook Processor] Scheduled ccsp_process_incoming_webhooks event');
}
}

if ($this->module_loads('pro.automation') && class_exists('CCSPMAILER_Automation_Bootstrap')) {
CCSPMAILER_Automation_Bootstrap::schedule_queue_processor();
}

if ($this->module_loads('pro.roles-permissions') && class_exists('CCSP_Mailer_Permission_Engine')) {
CCSP_Mailer_Permission_Engine::instance()->maybe_sync_capabilities();
}

$upload_dir = wp_upload_dir();
$activation_warning = '';

if (!empty($upload_dir['error']) || empty($upload_dir['basedir'])) {
$activation_warning = __(
'CloudCusp Mailer could not access the WordPress uploads directory. Private-file setup was skipped; please check directory permissions.',
'ccsp-mailer'
);
} else {
$private_dir = trailingslashit($upload_dir['basedir']) . 'ccsp_mailer/_apn/_private/';

if (!wp_mkdir_p($private_dir) && !is_dir($private_dir)) {
$activation_warning = __(
'CloudCusp Mailer could not create its private files directory. Please check uploads-directory permissions.',
'ccsp-mailer'
);
} else {
$htaccess = trailingslashit($private_dir) . '.htaccess';

if (!file_exists($htaccess)) {
file_put_contents($htaccess, "Order deny,allow\nDeny from all\n"); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- one-time activation write to the private uploads dir.
}
}
}

if ($activation_warning !== '') {
update_option('ccsp_mailer_activation_warning', $activation_warning, false);
}

$logs_dir = trailingslashit($upload_dir['basedir']) . 'ccsp_mailer_logs/';
if (!file_exists($logs_dir)) {
wp_mkdir_p($logs_dir);
}

$logs_htaccess = $logs_dir . '.htaccess';
if (!file_exists($logs_htaccess)) {
file_put_contents($logs_htaccess, "Order deny,allow\nDeny from all\n"); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- one-time activation write to the logs dir.
}

flush_rewrite_rules();
}

public function deactivate() {

$ccsp_cron_hooks = array(

'ccspmailer_process_queue',
'ccspmailer_cleanup_logs',
'ccspmailer_process_normal_campaigns',
'ccspmailer_campaign_aggregator',
'ccsp_outgoing_webhook_process_queue',
'ccsp_outgoing_webhook_cleanup_logs',
'ccspmailer_process_auto_settings',
'ccsp_crm_process_engagement_events',

'ccspmailer_process_recurring_campaigns',
'ccspmailer_process_sequences',
'ccsp_process_email_provider_webhooks',
'ccsp_process_incoming_webhooks',
'ccspmailer_process_automation_queue',
'ccsp_pn_process_campaign_audience',
'ccsp_pn_process_queue',
'ccsp_pn_sync_topics',
'ccsp_pn_cleanup_queue',
'ccspmailer_inbox_imapfetch_sync_all',
'ccspmailer_inbox_imapfetch_sync_mailbox',

'ccsp_mailer_db_migration_resume',
'ccspmailer_integration_retry_job',
'ccsp_crm_digest_scheduled_send',
);

foreach ($ccsp_cron_hooks as $cron_hook) {
wp_unschedule_hook($cron_hook);
}

if (class_exists('CCSPMAILER_Automation_Bootstrap')) {
CCSPMAILER_Automation_Bootstrap::unschedule_queue_processor();
}

if (defined('CCSP_MAILER_FREE_ACTIVE') && !$this->is_free_build()) {
if (!wp_next_scheduled('ccspmailer_process_queue')) {
wp_schedule_event(time(), 'every_2_minutes', 'ccspmailer_process_queue');
}
if (!wp_next_scheduled('ccspmailer_cleanup_logs')) {
wp_schedule_event(time(), 'daily', 'ccspmailer_cleanup_logs');
}
if (!wp_next_scheduled('ccspmailer_process_normal_campaigns')) {
wp_schedule_event(time(), 'every_5_minutes', 'ccspmailer_process_normal_campaigns');
}
if (!wp_next_scheduled('ccspmailer_campaign_aggregator')) {
wp_schedule_event(time(), 'daily', 'ccspmailer_campaign_aggregator');
}
}

flush_rewrite_rules();
}

private function is_free_build() {
return !(defined('CCSP_MAILER_ISPRO') && CCSP_MAILER_ISPRO);
}

public function maybe_upgrade_db() {
if (!class_exists('CCSP_DB_Migrator')) {
return;
}

$migrator = new CCSP_DB_Migrator();

if ($migrator->has_pending_work()) {
$migrator->run_pending_migrations();
}
}

public function run_database_migrations(): bool {
$migrator = new CCSP_DB_Migrator();
return $migrator->run_pending_migrations();
}

public function register_webhook_cron() {

if ($this->module_loads('pro.outgoing-webhooks')) {

if (!wp_next_scheduled('ccsp_outgoing_webhook_process_queue')) {
wp_schedule_event(time(), 'every_five_minutes', 'ccsp_outgoing_webhook_process_queue');
ccsp_log('[OUTGOING Webhook Processor] Scheduled ccsp_outgoing_webhook_process_queue event');
; // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- cron scheduling diagnostics.
}

add_action('ccsp_outgoing_webhook_process_queue', array($this, 'process_outgoing_webhook_queue_cron'));

if (!wp_next_scheduled('ccsp_outgoing_webhook_cleanup_logs')) {
wp_schedule_event(time(), 'daily', 'ccsp_outgoing_webhook_cleanup_logs');
ccsp_log('[OUTGOING Webhook Log Cleanup] Scheduled ccsp_outgoing_webhook_cleanup_logs event');
; // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- cron scheduling diagnostics.
}
add_action('ccsp_outgoing_webhook_cleanup_logs', array($this, 'cleanup_outgoing_webhook_logs_cron'));
}

if ($this->module_loads('pro.incoming-webhooks')) {
if (!wp_next_scheduled('ccsp_process_incoming_webhooks')) {
wp_schedule_event(time(), 'hourly', 'ccsp_process_incoming_webhooks');
ccsp_log('[INCOMING Webhook Processor] Scheduled ccsp_process_incoming_webhooks event');
; // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- cron scheduling diagnostics.
}
add_action('ccsp_process_incoming_webhooks', array($this, 'process_incoming_webhook_cron'));
}

}

public function process_outgoing_webhook_queue_cron() {

if (!$this->module_loads('pro.outgoing-webhooks')) {
return;
}

if (!class_exists('CCSP_Webhook_Processor')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'webhooks/outgoing/class-ccsp-webhook-processor.php';
}

$processor = new CCSP_Webhook_Processor();
ccsp_log("[OUTGOING Webhook Processor] Starting queue processing");
; // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- cron diagnostics.
$processor->outgoing_process_queue();
ccsp_log("[OUTGOING Webhook Processor] Queue processing completed");
; // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- cron diagnostics.
}

public function cleanup_outgoing_webhook_logs_cron() {

if (!$this->module_loads('pro.outgoing-webhooks')) {
return;
}

if (!class_exists('CCSP_Webhook_Log_Manager')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'webhooks/outgoing/class-ccsp-webhook-log-manager.php';
}

$log_manager = new CCSP_Webhook_Log_Manager();
ccsp_log("[OUTGOING Webhook Log Cleanup] Starting log cleanup");
; // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- cron diagnostics.
$log_manager->outgoing_cleanup_old_logs(90);
ccsp_log("[OUTGOING Webhook Log Cleanup] Log cleanup completed");
; // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- cron diagnostics.
}

public function process_incoming_webhook_cron() {

if (!class_exists('CCSP_Incoming_Webhook_Processor')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'webhooks/incoming/class-ccsp-incoming-webhook-processor.php';
}

ccsp_log("[INCOMING WEBHOOK CRON] Starting incoming webhook processing");
; // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- cron diagnostics.
CCSP_Incoming_Webhook_Processor::process_pending_queue(50);
ccsp_log("[INCOMING WEBHOOK CRON] Incoming webhook processing completed");
; // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- cron diagnostics.

}

public function init_event_manager() {
if (class_exists('CCSP_Event_Manager')) {
CCSP_Event_Manager::get_instance();
}
}

public function show_activation_warning() {
if (!current_user_can('manage_options')) {
return;
}

$message = get_option('ccsp_mailer_activation_warning', '');

if (!is_string($message) || $message === '') {
return;
}

echo '<div class="notice notice-warning is-dismissible"><p>'
. esc_html($message)
. '</p></div>';

delete_option('ccsp_mailer_activation_warning');
}

}

function ccsp_mailer_is_plugin_admin_screen() {
if (!function_exists('get_current_screen')) {
return false;
}

$screen = get_current_screen();

return $screen
&& isset($screen->id)
&& strpos($screen->id, 'ccsp-mailer') !== false;
}

function ccsp_mailer_filter_admin_footer_text($text) {
return ccsp_mailer_is_plugin_admin_screen() ? '' : $text;
}

add_filter('admin_footer_text', 'ccsp_mailer_filter_admin_footer_text', 999);
add_filter('update_footer', 'ccsp_mailer_filter_admin_footer_text', 999);

function ccsp_mailer_hide_admin_footer_on_plugin_screen() {
if (!ccsp_mailer_is_plugin_admin_screen()) {
return;
}

echo '<style id="ccsp-mailer-admin-footer">
#wpfooter,
#wpfooter * {
display: none !important;
}

#wpbody-content {
padding-bottom: 0 !important;
}
</style>';
}

add_action('admin_head', 'ccsp_mailer_hide_admin_footer_on_plugin_screen');

function ccsp_custom_footer_text_conditional($text) {
$screen = get_current_screen();

if (!$screen || strpos($screen->id, 'ccsp-mailer') === false) {
return $text;
}

$server_time = current_time('F j, Y h:i a');

$left = __('Thank You for using', 'ccsp-mailer') . ' <strong style="color: var(--cprtdb-text-primary);">CloudCusp Mailer</strong>!';
$center = '<span style="color: var(--cprtdb-text-primary); font-size: 12px;">' . __('Server Time', 'ccsp-mailer') . ': <strong>' . esc_html($server_time) . '</strong></span>';
$right = '<span style="color: var(--cprtdb-text-primary); font-size: 12px;">' . __('Mailer Version', 'ccsp-mailer') . ': <strong>' . esc_html(CCSP_MAILER_VERSION) . '</strong></span>';

return '<div style="display: flex; justify-content: space-between; align-items: center; width: 100%;">'
. '<div style="flex: 1; text-align: left; color: var(--cprtdb-text-primary);">' . $left . '</div>'
. '<div style="flex: 1; text-align: center;">' . $center . '</div>'
. '<div style="flex: 1; text-align: right;">' . $right . '</div>'
. '</div>';
}

function ccsp_custom_footer_version_conditional($text) {
$screen = get_current_screen();

if ($screen && strpos($screen->id, 'ccsp-mailer') !== false) {
return '';
}

return $text;
}

add_filter('cron_schedules', function($schedules) {

$custom_schedules = array(
'every_minute' => array(
'interval' => 60,
'display' => did_action('init') ? __('Every 1 minute', 'ccsp-mailer') : 'Every 1 minute',
),
'every_2_minutes' => array(
'interval' => 120,
'display' => did_action('init') ? __('Every 2 minutes', 'ccsp-mailer') : 'Every 2 minutes',
),
'every_5_minutes' => array(
'interval' => 300,
'display' => did_action('init') ? __('Every 5 minutes', 'ccsp-mailer') : 'Every 5 minutes',
),
'every_10_minutes' => array(
'interval' => 600,
'display' => did_action('init') ? __('Every 10 minutes', 'ccsp-mailer') : 'Every 10 minutes',
),
'every_30_minutes' => array(
'interval' => 1800,
'display' => did_action('init') ? __('Every 30 minutes', 'ccsp-mailer') : 'Every 30 minutes',
),
'hourly' => array(
'interval' => 3600,
'display' => did_action('init') ? __('Hourly', 'ccsp-mailer') : 'Hourly',
),
'every_2_hours' => array(
'interval' => 3600 * 2,
'display' => did_action('init') ? __('Every 2 hours', 'ccsp-mailer') : 'Every 2 hours',
),
'every_5_hours' => array(
'interval' => 3600 * 5,
'display' => did_action('init') ? __('Every 5 hours', 'ccsp-mailer') : 'Every 5 hours',
),
'every_12_hours' => array(
'interval' => 3600 * 12,
'display' => did_action('init') ? __('Every 12 hours', 'ccsp-mailer') : 'Every 12 hours',
),
'daily' => array(
'interval' => 3600 * 24,
'display' => did_action('init') ? __('Daily', 'ccsp-mailer') : 'Daily',
),
'every_2_days' => array(
'interval' => 3600 * 24 * 2,
'display' => did_action('init') ? __('Every 2 days', 'ccsp-mailer') : 'Every 2 days',
),
'every_5_days' => array(
'interval' => 3600 * 24 * 5,
'display' => did_action('init') ? __('Every 5 days', 'ccsp-mailer') : 'Every 5 days',
),
'weekly' => array(
'interval' => 3600 * 24 * 7,
'display' => did_action('init') ? __('Weekly', 'ccsp-mailer') : 'Weekly',
),
'every_2_weeks' => array(
'interval' => 3600 * 24 * 14,
'display' => did_action('init') ? __('Every 2 weeks', 'ccsp-mailer') : 'Every 2 weeks',
),
'every_3_weeks' => array(
'interval' => 3600 * 24 * 21,
'display' => did_action('init') ? __('Every 3 weeks', 'ccsp-mailer') : 'Every 3 weeks',
),
'every_4_weeks' => array(
'interval' => 3600 * 24 * 28,
'display' => did_action('init') ? __('Every 4 weeks', 'ccsp-mailer') : 'Every 4 weeks',
),
'monthly' => array(
'interval' => 3600 * 24 * 30,
'display' => did_action('init') ? __('Monthly', 'ccsp-mailer') : 'Monthly',
),
'every_2_months' => array(
'interval' => 3600 * 24 * 60,
'display' => did_action('init') ? __('Every 2 months', 'ccsp-mailer') : 'Every 2 months',
),
'every_3_months' => array(
'interval' => 3600 * 24 * 90,
'display' => did_action('init') ? __('Every 3 months', 'ccsp-mailer') : 'Every 3 months',
),
'every_6_months' => array(
'interval' => 3600 * 24 * 180,
'display' => did_action('init') ? __('Every 6 months', 'ccsp-mailer') : 'Every 6 months',
),
'yearly' => array(
'interval' => 3600 * 24 * 365,
'display' => did_action('init') ? __('Yearly', 'ccsp-mailer') : 'Yearly',
),
);

return array_merge($schedules, $custom_schedules);
});