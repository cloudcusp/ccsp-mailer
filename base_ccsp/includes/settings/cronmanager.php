<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Cron_Manager
{

const META_KEY_CRON_CONFIG = 'cron_config';

const META_KEY_LAST_CHECK = 'cron_last_check';

protected $wpdb;

protected $db_manager = null;

protected $config_cache = null;

protected $activity_log = null;

protected $valid_execution_methods = array('wp', 'server');

protected $allowed_manual_hooks = null;

public function __construct()
{
add_action('wp_ajax_ccspmailer_admin_cron_management_action', array($this, 'handle_cron_data'));

global $wpdb;
$this->wpdb = $wpdb;

if (class_exists('CCSP_Activity_Log')) {
$this->activity_log = new CCSP_Activity_Log();
}

if (class_exists('CCSP_Mailer_Database')) {
$this->db_manager = new CCSP_Mailer_Database();
} elseif (isset($GLOBALS['ccspmailer_db'])) {
$this->db_manager = $GLOBALS['ccspmailer_db'];
}
}

protected function get_cron_config()
{

if ($this->config_cache !== null) {
return $this->config_cache;
}

$this->config_cache = array(
'default_schedule_interval' => 'every_15_minutes',
'default_execution_method' => 'wp',
'default_cron_enabled' => true,
'events_per_page' => 20,
'logs_per_page' => 20,
'recent_errors_limit' => 5,
'default_memory_limit' => '256M',
'default_max_execution_time' => 30,
'activity_log_cron_source' => 'cron_manager',
'empty_response_value' => null,

'custom_schedules' => array(
'every_minute' => array('interval' => 60, 'display' => __('Every 1 minute', 'ccsp-mailer')),
'every_2_minutes' => array('interval' => 120, 'display' => __('Every 2 minutes', 'ccsp-mailer')),
'every_5_minutes' => array('interval' => 300, 'display' => __('Every 5 minutes', 'ccsp-mailer')),
'every_10_minutes' => array('interval' => 600, 'display' => __('Every 10 minutes', 'ccsp-mailer')),
'every_15_minutes' => array('interval' => 900, 'display' => __('Every 15 minutes', 'ccsp-mailer')),
'every_30_minutes' => array('interval' => 1800, 'display' => __('Every 30 minutes', 'ccsp-mailer')),
'hourly' => array('interval' => 3600, 'display' => __('Hourly', 'ccsp-mailer')),
'every_2_hours' => array('interval' => 3600 * 2, 'display' => __('Every 2 hours', 'ccsp-mailer')),
'every_5_hours' => array('interval' => 3600 * 5, 'display' => __('Every 5 hours', 'ccsp-mailer')),
'every_12_hours' => array('interval' => 3600 * 12, 'display' => __('Every 12 hours', 'ccsp-mailer')),
'daily' => array('interval' => 3600 * 24, 'display' => __('Daily', 'ccsp-mailer')),
'every_2_days' => array('interval' => 3600 * 24 * 2, 'display' => __('Every 2 days', 'ccsp-mailer')),
'every_5_days' => array('interval' => 3600 * 24 * 5, 'display' => __('Every 5 days', 'ccsp-mailer')),
'weekly' => array('interval' => 3600 * 24 * 7, 'display' => __('Weekly', 'ccsp-mailer')),
'every_2_weeks' => array('interval' => 3600 * 24 * 14, 'display' => __('Every 2 weeks', 'ccsp-mailer')),
'every_3_weeks' => array('interval' => 3600 * 24 * 21, 'display' => __('Every 3 weeks', 'ccsp-mailer')),
'every_4_weeks' => array('interval' => 3600 * 24 * 28, 'display' => __('Every 4 weeks', 'ccsp-mailer')),
'monthly' => array('interval' => 3600 * 24 * 30, 'display' => __('Monthly', 'ccsp-mailer')),
'every_2_months' => array('interval' => 3600 * 24 * 60, 'display' => __('Every 2 months', 'ccsp-mailer')),
'every_3_months' => array('interval' => 3600 * 24 * 90, 'display' => __('Every 3 months', 'ccsp-mailer')),
'every_6_months' => array('interval' => 3600 * 24 * 180, 'display' => __('Every 6 months', 'ccsp-mailer')),
'yearly' => array('interval' => 3600 * 24 * 365, 'display' => __('Yearly', 'ccsp-mailer')),
),

'mailer_crons' => array(
'ccspmailer_process_queue' => array(
'name' => 'Email Queue Processor',
'subtitle' => 'Processes pending emails from queue',
'description' => 'Sends queued emails at scheduled intervals',
'icon' => 'fas fa-mail-bulk',
'color' => '#6366f1'
),
'ccspmailer_cleanup_logs' => array(
'name' => 'Cleanup Old Logs',
'subtitle' => 'Removes old activity and analytics logs',
'description' => 'Deletes logs older than 30 days to maintain database health',
'icon' => 'fas fa-broom',
'color' => '#f59e0b'
),

'ccspmailer_process_normal_campaigns' => array(
'name' => 'Normal Campaigns Processor',
'subtitle' => 'Processes normal/scheduled campaigns',
'description' => 'Sends campaigns that are scheduled to be sent at the current time',
'icon' => 'fas fa-paper-plane',
'color' => '#f97316'
),
'ccspmailer_process_recurring_campaigns' => array(
'name' => 'Recurring Campaigns Processor',
'subtitle' => 'Processes recurring/scheduled campaigns',
'description' => 'Sends campaigns on their scheduled recurring schedule',
'icon' => 'fas fa-sync-alt',
'color' => '#22c55e'
),
'ccspmailer_process_sequences' => array(
'name' => 'Sequence Email Processor',
'subtitle' => 'Processes sequence campaign steps',
'description' => 'Sends automated sequence emails based on delays and conditions',
'icon' => 'fas fa-stream',
'color' => '#06b6d4'
),
'ccspmailer_campaign_aggregator' => array(
'name' => 'Campaign Metrics Aggregator',
'subtitle' => 'Aggregates campaign analytics data',
'description' => 'Processes raw analytics events into aggregated metrics for reporting',
'icon' => 'fas fa-chart-line',
'color' => '#f43f5e'
),
'ccspmailer_process_automation_queue' => array(
'name' => 'Automation Queue Processor',
'subtitle' => 'Processes pending automation tasks',
'description' => 'Executes pending automation tasks based on triggers and schedules',
'icon' => 'fas fa-robot',
'color' => '#a855f7'
),
'ccsp_process_incoming_webhooks' => array(
'name' => 'Incoming Webhooks Processor',
'subtitle' => 'Processes incoming webhook requests',
'description' => 'Handles incoming webhooks and triggers corresponding actions',
'icon' => 'fas fa-inbox',
'color' => '#ec4899'
),
'ccsp_outgoing_webhook_process_queue' => array(
'name' => 'Outgoing Webhooks Processor',
'subtitle' => 'Processes outgoing webhook queue',
'description' => 'Sends outgoing webhooks to third-party services based on events',
'icon' => 'fas fa-paper-plane',
'color' => '#94a3b8'
),

'ccsp_process_email_provider_webhooks_whprnew' => array(
'name' => 'Email Provider Webhook Processor',
'subtitle' => 'Processes incoming webhooks from email providers only',
'description' => 'Handles incoming webhook events like bounce, complaints etc from email service providers',
'icon' => 'fas fa-shield-alt',
'color' => '#6366f1'
),

'ccsp_pn_process_campaign_audience' => array(
'name' => 'Push Notification Campaign Audience Processor',
'subtitle' => 'Processes audience for push notification campaigns',
'description' => 'Determines the target audience for scheduled push notification campaigns',
'icon' => 'fas fa-users',
'color' => '#f59e0b'
),
'ccsp_pn_process_queue' => array(
'name' => 'Push Notification Queue Processor',
'subtitle' => 'Processes the push notification sending queue',
'description' => 'Sends push notifications to users based on the queue and schedule',
'icon' => 'fas fa-bell',
'color' => '#22c55e'
),
'ccsp_pn_sync_topics' => array(
'name' => 'Push Notification Topics Synchronizer',
'subtitle' => 'Synchronizes push notification topics with external services',
'description' => 'Keeps the list of push notification topics up to date with external services',
'icon' => 'fas fa-sync',
'color' => '#06b6d4'
),
'ccsp_pn_cleanup_queue' => array(
'name' => 'Push Notification Queue Cleanup',
'subtitle' => 'Cleans up old entries in the push notification queue',
'description' => 'Removes old or failed push notification entries from the queue to maintain performance',
'icon' => 'fas fa-trash-restore',
'color' => '#f43f5e'
),

'ccspmailer_inbox_imapfetch_sync_all' => array(
'name' => 'Inbox Mailbox Sync',
'subtitle' => 'Fetches new inbound emails from all active mailboxes',
'description' => 'Runs the global IMAP sync to pull new email messages from configured inboxes',
'icon' => 'fas fa-inbox',
'color' => '#10b981'
),

'ccsp_crm_process_engagement_events' => array(
'name' => 'Engagement Score Calculation',
'subtitle' => 'Calculates engagement scores for subscribers',
'description' => 'Processes subscriber activity and calculates engagement scores based on defined metrics',
'icon' => 'fas fa-calculator',
'color' => '#f97316'
),
)
);

return $this->config_cache;
}

protected function get_meta_setting($key, $default = null)
{
if ($this->db_manager && method_exists($this->db_manager, 'get_setting_meta')) {
return $this->db_manager->get_setting_meta($key, $default);
}
return $default;
}

protected function save_meta_setting($key, $value, $data_type = null)
{
if ($this->db_manager && method_exists($this->db_manager, 'save_setting_meta')) {
return $this->db_manager->save_setting_meta($key, $value, $data_type);
}
return false;
}

protected function get_allowed_manual_hooks()
{
if ($this->allowed_manual_hooks === null) {
$config = $this->get_cron_config();
$this->allowed_manual_hooks = array_keys($config['mailer_crons']);
}
return $this->allowed_manual_hooks;
}

public function handle_cron_data()
{
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json(array('success' => false, 'data' => null, 'message' => 'Unauthorized'), 403);
return;
}

$action = isset($_POST['admin_action']) ? sanitize_text_field(wp_unslash($_POST['admin_action'])) : '';

switch ($action) {
case 'rpt_get_cron_settings':
$this->rpt_get_cron_settings();
break;
case 'rpt_save_cron_settings':
$this->rpt_save_cron_settings();
break;
case 'rpt_get_scheduled_events':
$this->rpt_get_scheduled_events();
break;
case 'rpt_get_mailer_specific_crons':
$this->rpt_get_mailer_specific_crons();
break;
case 'rpt_get_cron_logs':
$this->rpt_get_cron_logs();
break;
case 'rpt_run_cron_event':
$this->rpt_run_cron_event();
break;
case 'rpt_delete_cron_event':
$this->rpt_delete_cron_event();
break;
case 'rpt_update_cron_schedule':
$this->rpt_update_cron_schedule();
break;
case 'rpt_clear_cron_logs':
$this->rpt_clear_cron_logs();
break;
default:
wp_send_json(array('success' => false, 'data' => null, 'message' => 'Invalid action'), 400);
break;
}
}

protected function log_cron_debug($message, $context = array(), $level = 'info')
{
if (function_exists('ccsp_log')) {
$context['source'] = 'cron_manager';
ccsp_log($message, $context, $level);
} else {
;
}
}

protected function insert_activity_log($data = array())
{
if ($this->activity_log && method_exists($this->activity_log, 'insert_activity_log_new')) {
$config = $this->get_cron_config();
$data['activity_source'] = $config['activity_log_cron_source'];
$data['activity_user_id'] = get_current_user_id();
$data['activity_actor'] = $data['activity_actor'] ?? ('User #' . get_current_user_id());
$data['activity_type'] = $data['activity_type'] ?? 'cron_action';
return $this->activity_log->insert_activity_log_new($data);
}
return false;
}

protected function log_cron_execution($hook, $event_type, $status, $execution_time_ms = 0.0, $message = null)
{
$this->insert_activity_log(array(
'activity_action' => 'cron_execution_log',
'activity_details' => sprintf('Cron %s executed (%s). Duration: %.2fms', $hook, $status, $execution_time_ms),
'activity_severity' => ($status === 'success') ? 'info' : 'error',
'entity_type' => 'cron_event',
'activity_metadata' => wp_json_encode(array(
'hook' => $hook,
'event_type' => $event_type,
'status' => $status,
'execution_time_ms' => $execution_time_ms,
'message' => $message,
)),
));
}

public function rpt_get_cron_settings()
{
try {
$config = $this->get_cron_config();

$saved_config = $this->get_meta_setting(self::META_KEY_CRON_CONFIG, array());
if (!is_array($saved_config)) {
$saved_config = array();
}

$settings_config = wp_parse_args($saved_config, array(
'enabled' => $config['default_cron_enabled'],
'execution_method' => $config['default_execution_method'],
'default_interval' => $config['default_schedule_interval'],
));

$is_disabled = defined('DISABLE_WP_CRON') && DISABLE_WP_CRON;
$next_scheduled = wp_next_scheduled('ccspmailer_process_queue');
$total_events = count(_get_cron_array());

$status = array(
'is_working' => !$is_disabled && $settings_config['enabled'],
'constants_disabled' => $is_disabled,
'last_check' => $this->get_meta_setting(self::META_KEY_LAST_CHECK, null),
'next_run' => $next_scheduled ? gmdate('Y-m-d\TH:i:s\Z', $next_scheduled) : null,
'total_events' => $total_events,
'max_execution_time' => ini_get('max_execution_time') ?: $config['default_max_execution_time'],
'memory_limit' => ini_get('memory_limit') ?: $config['default_memory_limit'],
'php_version' => PHP_VERSION,
);

$this->log_cron_debug('Cron settings fetched successfully.', array('status' => $status), 'info');

wp_send_json(array(
'success' => true,
'data' => array(
'config' => $settings_config,
'status' => $status,
),
));
} catch (Exception $e) {
$this->log_cron_debug('Error fetching cron settings.', array('error' => $e->getMessage()), 'error');
wp_send_json(array('success' => false, 'data' => null, 'message' => 'Server Error fetching settings'), 500);
}
}

public function rpt_save_cron_settings()
{
$enabled = filter_input(INPUT_POST, 'enabled', FILTER_VALIDATE_BOOLEAN);
$execution_method = sanitize_text_field(filter_input(INPUT_POST, 'execution_method', FILTER_DEFAULT));
$default_interval = sanitize_text_field(filter_input(INPUT_POST, 'default_interval', FILTER_DEFAULT));

if (!in_array($execution_method, $this->valid_execution_methods, true)) {
wp_send_json(array('success' => false, 'data' => null, 'message' => 'Invalid execution method'), 400);
return;
}

$config = $this->get_cron_config();
if (!array_key_exists($default_interval, $config['custom_schedules'])) {
wp_send_json(array('success' => false, 'data' => null, 'message' => 'Invalid default interval'), 400);
return;
}

$new_config = array(
'enabled' => (bool) $enabled,
'execution_method' => $execution_method,
'default_interval' => $default_interval,
);

try {

$saved = $this->save_meta_setting(self::META_KEY_CRON_CONFIG, $new_config, 'json');

if (!$saved) {
throw new RuntimeException('Failed to save settings to meta table.');
}

$this->insert_activity_log(array(
'activity_action' => 'cron_settings_saved',
'activity_details' => sprintf('Cron settings saved. Enabled: %s, Method: %s, Interval: %s', $enabled ? 'Yes' : 'No', $execution_method, $default_interval),
'activity_severity' => 'info',
'activity_context' => wp_json_encode($new_config),
'entity_type' => 'cron_config',
));

$this->log_cron_debug('Cron settings saved successfully.', $new_config, 'success');

wp_send_json(array(
'success' => true,
'data' => array('message' => 'Settings saved'),
));
} catch (Exception $e) {
$this->log_cron_debug('Error saving cron settings.', array('error' => $e->getMessage()), 'error');
wp_send_json(array('success' => false, 'data' => null, 'message' => 'Server Error saving settings'), 500);
}
}

public function rpt_get_scheduled_events()
{
$config = $this->get_cron_config();

$page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
$per_page = isset($_POST['per_page']) ? max(1, min(200, intval($_POST['per_page']))) : $config['events_per_page'];
$search = isset($_POST['search']) ? sanitize_text_field(wp_unslash($_POST['search'])) : '';
$status_filter = isset($_POST['status']) ? sanitize_text_field(wp_unslash($_POST['status'])) : '';

try {
$crons = _get_cron_array();
$schedules = wp_get_schedules();
$events_list = array();

foreach ($crons as $timestamp => $cron_events) {
foreach ($cron_events as $hook => $keys) {
if (!empty($search) && stripos($hook, $search) === false) {
continue;
}

$group = 'Core';
if (strpos($hook, 'ccspmailer_') === 0 || strpos($hook, 'ccsp_') === 0) {
$group = 'Mailer';
} elseif (strpos($hook, 'action_scheduler') === 0) {
$group = 'ActionScheduler';
}

foreach ($keys as $key => $details) {
$schedule_name = isset($details['schedule']) ? $details['schedule'] : '_transient';
$interval = isset($schedules[$schedule_name]) ? $schedules[$schedule_name]['interval'] : 0;

$is_active = $interval > 0;

if (!empty($status_filter)) {
if ($status_filter === 'active' && !$is_active) continue;
if ($status_filter === 'inactive' && $is_active) continue;
}

$events_list[] = array(
'id' => md5($timestamp . $hook . $key),
'hook' => $hook,
'group' => $group,
'args' => $details['args'],
'schedule' => $schedule_name,
'interval' => $interval,
'recurrence' => $schedule_name !== '_transient' ? $schedules[$schedule_name]['display'] : __('One-time', 'ccsp-mailer'),
'next_run' => gmdate('Y-m-d\TH:i:s\Z', $timestamp),
'last_run' => null,
'is_active' => $is_active,
'key' => $key
);
}
}
}

usort($events_list, function ($a, $b) {
return strtotime($a['next_run']) <=> strtotime($b['next_run']);
});

$total = count($events_list);
$offset = ($page - 1) * $per_page;
$paginated_events = array_slice($events_list, $offset, $per_page);

wp_send_json(array(
'success' => true,
'data' => array(
'events' => $paginated_events,
'total' => $total,
),
));
} catch (Exception $e) {
$this->log_cron_debug('Error fetching scheduled events.', array('error' => $e->getMessage()), 'error');
wp_send_json(array('success' => false, 'data' => null, 'message' => 'Server Error fetching events'), 500);
}
}

public function rpt_get_mailer_specific_crons()
{
$config = $this->get_cron_config();
$crons_data = array();
$crons = _get_cron_array();

$id_counter = 1;
foreach ($config['mailer_crons'] as $hook => $meta) {
$is_scheduled = false;
$next_run = null;
$last_run = null;
$selected_schedule = 'unschedule';
$args = array();

foreach ($crons as $timestamp => $cron_events) {
if (isset($cron_events[$hook])) {
$is_scheduled = true;
$next_run = gmdate('Y-m-d\TH:i:s\Z', $timestamp);
$keys = array_keys($cron_events[$hook]);
$details = $cron_events[$hook][$keys[0]];
$selected_schedule = $details['schedule'] ?? 'unschedule';
$args = $details['args'] ?? array();
break;
}
}

$crons_data[] = array(
'id' => $id_counter++,
'hook' => $hook,
'name' => $meta['name'],
'subtitle' => $meta['subtitle'],
'description' => $meta['description'],
'icon' => $meta['icon'] ?? 'fas fa-cog',
'color' => $meta['color'] ?? '#6366f1',
'selected_schedule' => $selected_schedule,
'args' => $args,
'last_run' => $last_run,
'next_run' => $next_run,
'is_scheduled' => $is_scheduled
);
}

wp_send_json(array(
'success' => true,
'data' => array('crons' => $crons_data),
));
}

public function rpt_get_cron_logs()
{

wp_send_json(array(
'success' => true,
'data' => array(
'logs' => array(),
'total' => 0,
'recent_errors' => array(),
),
));
}

public function rpt_run_cron_event()
{
$hook = sanitize_text_field(filter_input(INPUT_POST, 'hook', FILTER_DEFAULT));

if (empty($hook)) {
wp_send_json(array('success' => false, 'data' => null, 'message' => 'Hook name is required'), 400);
return;
}

if (!in_array($hook, $this->get_allowed_manual_hooks(), true)) {
$this->log_cron_debug('Attempted to run non-whitelisted hook.', array('hook' => $hook), 'warning');
wp_send_json(array('success' => false, 'data' => null, 'message' => 'Hook is not allowed to be run manually'), 403);
return;
}

try {
if (!has_action($hook)) {
$this->log_cron_debug('Whitelisted hook has no attached action.', array('hook' => $hook), 'warning');
}

$start_time = microtime(true);
do_action($hook);
$execution_time_ms = (microtime(true) - $start_time) * 1000;

$this->log_cron_execution($hook, 'manual', 'success', $execution_time_ms);

$this->insert_activity_log(array(
'activity_action' => 'cron_manual_run',
'activity_details' => sprintf('Manually executed cron event: %s', $hook),
'activity_severity' => 'info',
'entity_type' => 'cron_event',
'entity_id' => 0,
'activity_metadata' => wp_json_encode(array(
'hook' => $hook,
'execution_time_ms' => $execution_time_ms,
)),
));

$this->log_cron_debug('Cron event triggered manually.', array('hook' => $hook, 'exec_ms' => $execution_time_ms), 'success');

wp_send_json(array(
'success' => true,
'data' => array('message' => 'Event triggered successfully'),
));
} catch (Exception $e) {
$this->log_cron_execution($hook, 'manual', 'failed', 0, $e->getMessage());

$this->log_cron_debug('Error running cron event.', array('hook' => $hook, 'error' => $e->getMessage()), 'error');
wp_send_json(array('success' => false, 'data' => null, 'message' => 'Failed to trigger event'), 500);
}
}

public function rpt_delete_cron_event()
{
$hook = sanitize_text_field(filter_input(INPUT_POST, 'hook', FILTER_DEFAULT));
$id = sanitize_text_field(filter_input(INPUT_POST, 'id', FILTER_DEFAULT));

if (empty($hook) || empty($id)) {
wp_send_json(array('success' => false, 'data' => null, 'message' => 'Hook and ID are required'), 400);
return;
}

try {
$crons = _get_cron_array();
$deleted = false;
$args_deleted = array();

foreach ($crons as $timestamp => $cron_events) {
if (isset($cron_events[$hook])) {
foreach ($cron_events[$hook] as $key => $details) {
$event_id = md5($timestamp . $hook . $key);
if (hash_equals($event_id, $id)) {
$args_deleted = $details['args'];
wp_unschedule_event($timestamp, $hook, $details['args']);
$deleted = true;
break 2;
}
}
}
}

if (!$deleted) {
wp_send_json(array('success' => false, 'data' => null, 'message' => 'Event not found'), 404);
return;
}

$this->insert_activity_log(array(
'activity_action' => 'cron_event_deleted',
'activity_details' => sprintf('Unscheduled cron event: %s', $hook),
'activity_severity' => 'warning',
'entity_type' => 'cron_event',
'entity_id' => 0,
'activity_metadata' => wp_json_encode(array('hook' => $hook, 'args' => $args_deleted)),
));

$this->log_cron_debug('Cron event unscheduled.', array('hook' => $hook, 'id' => $id), 'warning');

wp_send_json(array(
'success' => true,
'data' => array('message' => 'Event deleted successfully'),
));
} catch (Exception $e) {
$this->log_cron_debug('Error deleting cron event.', array('hook' => $hook, 'error' => $e->getMessage()), 'error');
wp_send_json(array('success' => false, 'data' => null, 'message' => 'Server Error deleting event'), 500);
}
}

public function rpt_update_cron_schedule()
{
$hook = sanitize_text_field(filter_input(INPUT_POST, 'hook', FILTER_DEFAULT));
$schedule_key = sanitize_text_field(filter_input(INPUT_POST, 'schedule_key', FILTER_DEFAULT));

if (empty($hook)) {
wp_send_json(array('success' => false, 'data' => null, 'message' => 'Hook is required'), 400);
return;
}

$config = $this->get_cron_config();

try {
wp_clear_scheduled_hook($hook);

if ($schedule_key === 'unschedule') {
$this->insert_activity_log(array(
'activity_action' => 'cron_schedule_updated',
'activity_details' => sprintf('Unscheduled mailer cron: %s', $hook),
'activity_severity' => 'warning',
'entity_type' => 'cron_event',
'activity_metadata' => wp_json_encode(array('hook' => $hook, 'new_schedule' => 'unschedule')),
));
$this->log_cron_debug('Mailer cron unscheduled.', array('hook' => $hook), 'warning');
} else {
if (!array_key_exists($schedule_key, $config['custom_schedules'])) {
wp_send_json(array('success' => false, 'data' => null, 'message' => 'Invalid schedule key'), 400);
return;
}

wp_schedule_event(time(), $schedule_key, $hook);

$this->insert_activity_log(array(
'activity_action' => 'cron_schedule_updated',
'activity_details' => sprintf('Updated mailer cron %s to schedule %s', $hook, $schedule_key),
'activity_severity' => 'info',
'entity_type' => 'cron_event',
'activity_metadata' => wp_json_encode(array('hook' => $hook, 'new_schedule' => $schedule_key)),
));
$this->log_cron_debug('Mailer cron schedule updated.', array('hook' => $hook, 'schedule' => $schedule_key), 'info');
}

wp_send_json(array(
'success' => true,
'data' => array('message' => 'Schedule updated successfully'),
));
} catch (Exception $e) {
$this->log_cron_debug('Error updating cron schedule.', array('hook' => $hook, 'error' => $e->getMessage()), 'error');
wp_send_json(array('success' => false, 'data' => null, 'message' => 'Server Error updating schedule'), 500);
}
}

public function rpt_clear_cron_logs()
{
$this->log_cron_debug('Clear cron logs requested. Native WP cron does not maintain a dedicated log table.', array(), 'info');

wp_send_json(array(
'success' => true,
'data' => array('message' => 'All logs cleared')
));
}
}