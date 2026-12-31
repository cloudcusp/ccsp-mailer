<?php
if (!defined('ABSPATH')) {
exit;
}

class CCSP_Mailer {

public function __construct() {
$this->init_hooks();

}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin database tables and dynamically constructed prepared SQL queries.

private function init_hooks() {

add_action('ccspmailer_process_queue', array($this, 'process_email_queue'));
add_action('ccspmailer_cleanup_logs', array($this, 'cleanup_old_logs'));

add_action('ccspmailer_process_normal_campaigns', array($this, 'ccspmailer_process_normal_campaigns_handler'));

add_action('ccspmailer_campaign_aggregator', array($this, 'ccspmailer_campaign_aggregator_handler'));

}

public function ccspmailer_campaign_aggregator_handler(){
global $wpdb;

$database = new CCSP_Mailer_Database();
$now = current_time('mysql');
$now_timestamp = time();

;

try {

$campaigns = $wpdb->get_results(
"SELECT DISTINCT c.id, c.name, c.campaign_type, c.email_subject, c.from_email
FROM {$wpdb->prefix}ccspmailer_campaigns c
INNER JOIN {$wpdb->prefix}ccspmailer_analytics a ON c.id = a.campaign_id
WHERE c.campaign_status IN ('sent', 'processing', 'completed')
GROUP BY c.id
ORDER BY c.id ASC"
);

if (empty($campaigns)) {
;

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'System',
'action' => 'campaign_aggregation_no_campaigns',
'description' => 'No campaigns with analytics data found for aggregation',
'metadata' => [
'timestamp' => $now,
'campaign_count' => 0
],
'type' => 'system_event',
'severity' => 'info'
]);

return;
}

;

$processed_count = 0;
$created_count = 0;
$updated_count = 0;
$error_count = 0;
$total_emails_aggregated = 0;

foreach ($campaigns as $campaign) {
try {

$aggregated_stats = $this->calculate_campaign_aggregate_stats($campaign->id, $database);

if (empty($aggregated_stats)) {
;
continue;
}

$existing_aggregate = $wpdb->get_var($wpdb->prepare(
"SELECT id FROM {$wpdb->prefix}ccspmailer_campaign_aggregate WHERE campaign_id = %d",
$campaign->id
));

$aggregate_data = array(
'campaign_id' => $campaign->id,
'sent_count' => intval($aggregated_stats['sent_count']),
'delivered_count' => intval($aggregated_stats['delivered_count']),
'open_count' => intval($aggregated_stats['open_count']),
'unique_open_count' => intval($aggregated_stats['unique_open_count']),
'click_count' => intval($aggregated_stats['click_count']),
'unique_click_count' => intval($aggregated_stats['unique_click_count']),
'unsubscribe_count' => intval($aggregated_stats['unsubscribe_count']),
'bounce_count' => intval($aggregated_stats['bounce_count']),
'hard_bounce_count' => intval($aggregated_stats['hard_bounce_count']),
'soft_bounce_count' => intval($aggregated_stats['soft_bounce_count']),
'complaint_count' => intval($aggregated_stats['complaint_count']),
'devices' => !empty($aggregated_stats['devices']) ? $aggregated_stats['devices'] : null,
'locations' => !empty($aggregated_stats['locations']) ? $aggregated_stats['locations'] : null,
'top_links' => !empty($aggregated_stats['top_links']) ? $aggregated_stats['top_links'] : null,
'last_event_at' => !empty($aggregated_stats['last_event_at']) ? $aggregated_stats['last_event_at'] : $now,
'updated_at' => $now
);

if ($existing_aggregate) {

$result = $wpdb->update(
$wpdb->prefix . 'ccspmailer_campaign_aggregate',
$aggregate_data,
array('campaign_id' => $campaign->id)
);

if ($result !== false) {
$updated_count++;
;

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => $campaign->id,
'actor' => 'System',
'action' => 'campaign_aggregate_updated',
'description' => sprintf('Campaign aggregate statistics updated - Sent: %d, Opens: %d, Clicks: %d, Bounces: %d, Unsubscribes: %d',
$aggregated_stats['sent_count'],
$aggregated_stats['unique_open_count'],
$aggregated_stats['unique_click_count'],
$aggregated_stats['bounce_count'],
$aggregated_stats['unsubscribe_count']
),
'metadata' => [
'campaign_id' => $campaign->id,
'campaign_name' => $campaign->name,
'campaign_type' => $campaign->campaign_type,
'sent_count' => $aggregated_stats['sent_count'],
'delivered_count' => $aggregated_stats['delivered_count'],
'open_count' => $aggregated_stats['open_count'],
'unique_open_count' => $aggregated_stats['unique_open_count'],
'click_count' => $aggregated_stats['click_count'],
'unique_click_count' => $aggregated_stats['unique_click_count'],
'bounce_count' => $aggregated_stats['bounce_count'],
'hard_bounce_count' => $aggregated_stats['hard_bounce_count'],
'soft_bounce_count' => $aggregated_stats['soft_bounce_count'],
'complaint_count' => $aggregated_stats['complaint_count'],
'unsubscribe_count' => $aggregated_stats['unsubscribe_count'],
'action' => 'updated',
'timestamp' => $now
],
'type' => 'campaign_action',
'severity' => 'success'
]);

$total_emails_aggregated += $aggregated_stats['sent_count'];
} else {
;

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => $campaign->id,
'actor' => 'System',
'action' => 'campaign_aggregate_update_failed',
'description' => 'Failed to update campaign aggregate - Database error',
'metadata' => [
'campaign_id' => $campaign->id,
'campaign_name' => $campaign->name,
'error' => mb_substr($wpdb->last_error, 0, 200),
'action' => 'update_failed'
],
'type' => 'campaign_action',
'severity' => 'error'
]);

$error_count++;
}
} else {

$aggregate_data['created_at'] = $now;
$aggregate_data['created_by'] = null;

$result = $wpdb->insert(
$wpdb->prefix . 'ccspmailer_campaign_aggregate',
$aggregate_data
);

if ($result !== false) {
$created_count++;
;

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => $campaign->id,
'actor' => 'System',
'action' => 'campaign_aggregate_created',
'description' => sprintf('Campaign aggregate statistics created - Sent: %d, Opens: %d, Clicks: %d, Bounces: %d, Unsubscribes: %d',
$aggregated_stats['sent_count'],
$aggregated_stats['unique_open_count'],
$aggregated_stats['unique_click_count'],
$aggregated_stats['bounce_count'],
$aggregated_stats['unsubscribe_count']
),
'metadata' => [
'campaign_id' => $campaign->id,
'campaign_name' => $campaign->name,
'campaign_type' => $campaign->campaign_type,
'sent_count' => $aggregated_stats['sent_count'],
'delivered_count' => $aggregated_stats['delivered_count'],
'open_count' => $aggregated_stats['open_count'],
'unique_open_count' => $aggregated_stats['unique_open_count'],
'click_count' => $aggregated_stats['click_count'],
'unique_click_count' => $aggregated_stats['unique_click_count'],
'bounce_count' => $aggregated_stats['bounce_count'],
'hard_bounce_count' => $aggregated_stats['hard_bounce_count'],
'soft_bounce_count' => $aggregated_stats['soft_bounce_count'],
'complaint_count' => $aggregated_stats['complaint_count'],
'unsubscribe_count' => $aggregated_stats['unsubscribe_count'],
'action' => 'created',
'timestamp' => $now
],
'type' => 'campaign_action',
'severity' => 'success'
]);

$total_emails_aggregated += $aggregated_stats['sent_count'];
} else {
;

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => $campaign->id,
'actor' => 'System',
'action' => 'campaign_aggregate_insert_failed',
'description' => 'Failed to insert campaign aggregate - Database error',
'metadata' => [
'campaign_id' => $campaign->id,
'campaign_name' => $campaign->name,
'error' => mb_substr($wpdb->last_error, 0, 200),
'action' => 'insert_failed'
],
'type' => 'campaign_action',
'severity' => 'error'
]);

$error_count++;
}
}

$processed_count++;

} catch (Throwable $e) {
;

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => $campaign->id,
'actor' => 'System',
'action' => 'campaign_aggregation_exception',
'description' => 'Exception occurred during campaign aggregation: ' . $e->getMessage(),
'metadata' => [
'campaign_id' => $campaign->id,
'campaign_name' => $campaign->name,
'error' => $e->getMessage(),
'file' => $e->getFile(),
'line' => $e->getLine(),
'trace' => mb_substr($e->getTraceAsString(), 0, 500)
],
'type' => 'campaign_action',
'severity' => 'critical'
]);

$error_count++;
}
}

;

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'System',
'action' => 'campaign_aggregation_completed',
'description' => sprintf('Campaign aggregation completed - %d processed, %d created, %d updated, %d errors, %d total emails aggregated',
$processed_count, $created_count, $updated_count, $error_count, $total_emails_aggregated),
'metadata' => [
'total_processed' => $processed_count,
'created' => $created_count,
'updated' => $updated_count,
'errors' => $error_count,
'total_emails_aggregated' => $total_emails_aggregated,
'timestamp' => $now,
'success_rate' => $processed_count > 0 ? round((($processed_count - $error_count) / $processed_count) * 100, 2) : 0
],
'type' => 'system_event',
'severity' => $error_count > 0 ? 'warning' : 'success'
]);

} catch (Throwable $e) {
;

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'System',
'action' => 'campaign_aggregation_fatal_error',
'description' => 'Fatal exception occurred during campaign aggregation: ' . $e->getMessage(),
'metadata' => [
'error' => $e->getMessage(),
'file' => $e->getFile(),
'line' => $e->getLine(),
'trace' => mb_substr($e->getTraceAsString(), 0, 500),
'timestamp' => $now
],
'type' => 'system_event',
'severity' => 'critical'
]);
}
}

private function calculate_campaign_aggregate_stats($campaign_id, $database) {
global $wpdb;

$campaign_id = intval($campaign_id);

try {

$sent_count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'sent'",
$campaign_id
)));

$delivered_count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'delivered'",
$campaign_id
)));

$open_count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'opened'",
$campaign_id
)));

$unique_open_count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(DISTINCT subscriber_id) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'opened'",
$campaign_id
)));

$click_count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'clicked'",
$campaign_id
)));

$unique_click_count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(DISTINCT subscriber_id) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'clicked'",
$campaign_id
)));

$bounce_count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'bounced'",
$campaign_id
)));

$hard_bounce_count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'bounced' AND bounce_type = 'hard_bounce'",
$campaign_id
)));

$soft_bounce_count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'bounced' AND bounce_type = 'soft_bounce'",
$campaign_id
)));

$complaint_count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'complained'",
$campaign_id
)));

$unsubscribe_count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'unsubscribed'",
$campaign_id
)));

$last_event_at = $wpdb->get_var($wpdb->prepare(
"SELECT MAX(event_timestamp) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_timestamp IS NOT NULL",
$campaign_id
));

$devices = $this->aggregate_device_stats($campaign_id);

$locations = $this->aggregate_location_stats($campaign_id);

$top_links = $this->aggregate_top_links($campaign_id);

return array(
'sent_count' => $sent_count,
'delivered_count' => $delivered_count,
'open_count' => $open_count,
'unique_open_count' => $unique_open_count,
'click_count' => $click_count,
'unique_click_count' => $unique_click_count,
'bounce_count' => $bounce_count,
'hard_bounce_count' => $hard_bounce_count,
'soft_bounce_count' => $soft_bounce_count,
'complaint_count' => $complaint_count,
'unsubscribe_count' => $unsubscribe_count,
'devices' => $devices,
'locations' => $locations,
'top_links' => $top_links,
'last_event_at' => $last_event_at
);

} catch (Throwable $e) {
;
return array();
}
}

private function aggregate_device_stats($campaign_id) {
global $wpdb;

$campaign_id = intval($campaign_id);

$device_results = $wpdb->get_results($wpdb->prepare(
"SELECT
CASE
WHEN device_type IS NOT NULL AND device_type != '' THEN device_type
ELSE 'unknown'
END as device,
COUNT(*) as count
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'opened'
GROUP BY device",
$campaign_id
));

if (empty($device_results)) {

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom analytics table query.
$device_results = $wpdb->get_results(
$wpdb->prepare(
"SELECT
CASE
WHEN user_agent LIKE %s OR user_agent LIKE %s THEN 'mobile'
WHEN user_agent LIKE %s OR user_agent LIKE %s THEN 'tablet'
WHEN user_agent LIKE %s OR user_agent LIKE %s THEN 'bot'
ELSE 'desktop'
END as device,
COUNT(*) as count
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'opened' AND user_agent IS NOT NULL
GROUP BY device",
'%' . $wpdb->esc_like( 'Mobile' ) . '%',
'%' . $wpdb->esc_like( 'iPhone' ) . '%',
'%' . $wpdb->esc_like( 'Tablet' ) . '%',
'%' . $wpdb->esc_like( 'iPad' ) . '%',
'%' . $wpdb->esc_like( 'bot' ) . '%',
'%' . $wpdb->esc_like( 'crawler' ) . '%',
$campaign_id
)
);

}

$devices = array(
'desktop' => 0,
'mobile' => 0,
'tablet' => 0,
'bot' => 0
);

if (!empty($device_results)) {
foreach ($device_results as $row) {
$device_key = strtolower($row->device);
if (isset($devices[$device_key])) {
$devices[$device_key] = intval($row->count);
}
}
}

return wp_json_encode($devices);
}

private function aggregate_location_stats($campaign_id) {
global $wpdb;

$campaign_id = intval($campaign_id);

$location_results = $wpdb->get_results($wpdb->prepare(
"SELECT
COALESCE(country_code, 'unknown') as country_code,
COUNT(*) as count,
COUNT(DISTINCT subscriber_id) as unique_subscribers
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'opened'
GROUP BY country_code
ORDER BY count DESC
LIMIT 20",
$campaign_id
));

$locations = array();

if (!empty($location_results)) {
foreach ($location_results as $row) {
$locations[] = array(
'country_code' => !empty($row->country_code) ? $row->country_code : 'unknown',
'opens' => intval($row->count),
'unique_users' => intval($row->unique_subscribers)
);
}
}

return wp_json_encode($locations);
}

private function aggregate_top_links($campaign_id) {
global $wpdb;
$campaign_id = intval($campaign_id);

$link_results = $wpdb->get_results($wpdb->prepare(
"SELECT
COALESCE(link_id, 0) AS link_id,
COALESCE(
NULLIF(link_url, ''),
NULLIF(smart_link_url, ''),
'Unknown URL'
) AS link_url,
COUNT(*) AS click_count,
COUNT(DISTINCT subscriber_id) AS unique_clicks
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d
AND event_type = 'clicked'
GROUP BY COALESCE(link_id, 0),
COALESCE(
NULLIF(link_url, ''),
NULLIF(smart_link_url, ''),
'Unknown URL'
)
ORDER BY click_count DESC
LIMIT 10",
$campaign_id
));
$top_links = array();
if (!empty($link_results)) {
foreach ($link_results as $row) {

$top_links[] = array(
'link_id' => intval($row->link_id),
'url' => !empty($row->link_url) ? $row->link_url : 'Unknown URL',
'clicks' => intval($row->click_count),
'unique_clicks' => intval($row->unique_clicks)
);
}
}
return wp_json_encode($top_links);
}

public function process_email_queue() {

if (defined('CCSP_MAILER_ISPRO') && CCSP_MAILER_ISPRO) {
if (!class_exists('CCSP_Email_Queue_Processor')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'processor/class-email-queue-process.php';
}

$processor = new CCSP_Email_Queue_Processor();
$processor->process_email_queue();
return;
}

$this->process_email_queue_core();
}

public function process_email_queue_core() {
;
global $wpdb;

$database = new CCSP_Mailer_Database();

$email_sender = new CCSP_Mailer_Email_Sender_wrapper();

$now = current_time('mysql');
$now_timestamp = time();

$settings = $database->get_settings_op([
'advanced_batch_size',
'email_daily_limit' ,
'email_quota_used_today'
]);

$batch_size_setting = intval($settings['advanced_batch_size'] ?? 50);

$email_daily_limit = intval($settings['email_daily_limit'] ?? 0);
$email_quota_used_today = intval($settings['email_quota_used_today'] ?? 0);
$email_remaining_quota = $email_daily_limit > 0 ? max(0, $email_daily_limit - $email_quota_used_today) : -1;
$batch_size = max(20, intval($batch_size_setting));

$max_attempts = apply_filters('ccspmailer_max_email_attempts', 5);
$stuck_timeout = apply_filters('ccspmailer_processing_timeout_seconds', 20 * 60);

$overall_stats = array(
'total_campaigns_processed' => 0,
'total_emails_processed' => 0,
'total_sent' => 0,
'total_failed' => 0,
'total_retried' => 0,
'campaigns_completed' => array(),
'campaigns_failed' => array(),
'start_time' => $now,
'end_time' => null,
'duration_seconds' => 0,
'quota_exhausted' => false,
'quota_warning' => false
);

try {

;

;

if ($email_remaining_quota >= 0 && $email_remaining_quota <= 0) {
;

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'System',
'action' => 'email_queue_quota_exhausted',
'description' => 'Email queue processing halted - provider quota exhausted. Processing will resume tomorrow when quota is reset.',
'metadata' => [
'remaining_quota' => $email_remaining_quota,
'daily_limit' => $email_daily_limit,
'timestamp' => $now
],
'type' => 'system_event',
'severity' => 'critical'
]);

$overall_stats['quota_exhausted'] = true;
return;
}

if ($email_remaining_quota >= 0 && $email_daily_limit > 0) {
$quota_warning_threshold = max(100, intval($email_daily_limit * 0.1));
if ($email_remaining_quota <= $quota_warning_threshold) {
;
$overall_stats['quota_warning'] = true;

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'System',
'action' => 'email_queue_quota_warning',
'description' => sprintf('Email queue quota running low - %d emails remaining (threshold: %d)', $email_remaining_quota, $quota_warning_threshold),
'metadata' => [
'remaining_quota' => $email_remaining_quota,
'daily_limit' => $email_daily_limit,
'warning_threshold' => $quota_warning_threshold,
'timestamp' => $now
],
'type' => 'system_event',
'severity' => 'warning'
]);
}
}

;
$recovered_count = $this->recover_stuck_emails($stuck_timeout, $database, $now);
;

;
$retry_stats = $this->process_retry_queue($batch_size, $max_attempts, $email_sender, $database, $now);

$overall_stats['total_emails_processed'] += $retry_stats['processed'];
$overall_stats['total_sent'] += $retry_stats['sent'];
$overall_stats['total_failed'] += $retry_stats['failed'];
$overall_stats['total_retried'] = $retry_stats['processed'];

;

;
$campaigns = $this->get_campaigns_with_pending_emails($database);

if (empty($campaigns)) {
;

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'System',
'action' => 'email_queue_check_no_campaigns',
'description' => 'Email queue check completed - no campaigns with pending emails',
'metadata' => [
'retry_emails_processed' => $retry_stats['processed'],
'retry_emails_sent' => $retry_stats['sent'],
'retry_emails_failed' => $retry_stats['failed'],
'remaining_quota' => $email_remaining_quota,
'timestamp' => $now
],
'type' => 'system_event',
'severity' => 'info'
]);

return;
}

;

foreach ($campaigns as $campaign) {
try {

$current_quota = intval($database->get_setting_op('email_quota_used_today', -1));

;

if ($email_remaining_quota <= 0 ) {
;

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => $campaign->id,
'actor' => 'System',
'action' => 'email_queue_stopped_quota_exhausted',
'description' => sprintf('Campaign %d processing stopped - provider quota exhausted. Remaining campaigns will be processed tomorrow.', $campaign->id),
'metadata' => [
'campaign_id' => $campaign->id,
'campaign_name' => $campaign->name,
'current_quota' => $current_quota,
'campaigns_processed' => $overall_stats['total_campaigns_processed'],
'campaigns_remaining' => count($campaigns) - $overall_stats['total_campaigns_processed'],
'timestamp' => $now
],
'type' => 'system_event',
'severity' => 'warning'
]);

$overall_stats['quota_exhausted'] = true;
break;
}

;

$campaign_stats = $this->process_campaign_emails(
$campaign,
$batch_size,
$max_attempts,
$email_sender,
$database,
$now
);

$overall_stats['total_emails_processed'] += $campaign_stats['total_processed'];
$overall_stats['total_sent'] += $campaign_stats['sent'];
$overall_stats['total_failed'] += $campaign_stats['failed'];
$overall_stats['total_campaigns_processed']++;

if ($campaign_stats['success']) {
$overall_stats['campaigns_completed'][] = array(
'id' => $campaign->id,
'name' => $campaign->name,
'processed' => $campaign_stats['total_processed'],
'sent' => $campaign_stats['sent'],
'failed' => $campaign_stats['failed']
);
} else {
$overall_stats['campaigns_failed'][] = array(
'id' => $campaign->id,
'name' => $campaign->name,
'error' => $campaign_stats['error'],
'processed' => $campaign_stats['total_processed']
);
}

;

} catch (Throwable $e) {
;

$overall_stats['total_campaigns_processed']++;
$overall_stats['campaigns_failed'][] = array(
'id' => $campaign->id,
'name' => $campaign->name,
'error' => $e->getMessage(),
'processed' => 0
);

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => $campaign->id,
'actor' => 'System',
'action' => 'email_queue_campaign_exception',
'description' => 'Exception occurred while processing campaign emails: ' . $e->getMessage(),
'metadata' => [
'campaign_id' => $campaign->id,
'campaign_name' => $campaign->name,
'error' => $e->getMessage(),
'file' => $e->getFile(),
'line' => $e->getLine()
],
'type' => 'email_event',
'severity' => 'critical'
]);

continue;
}
}

$overall_stats['end_time'] = $now;
$overall_stats['duration_seconds'] = intval($now_timestamp - strtotime($overall_stats['start_time']));

;

$this->log_email_queue_batch_summary($overall_stats, $database, $email_daily_limit);

} catch (Throwable $e) {
;

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'System',
'action' => 'email_queue_fatal_error',
'description' => 'Fatal exception in email queue processor: ' . $e->getMessage(),
'metadata' => [
'error' => $e->getMessage(),
'file' => $e->getFile(),
'line' => $e->getLine(),
'timestamp' => $now,
'emails_processed' => $overall_stats['total_sent']
],
'type' => 'system_event',
'severity' => 'critical'
]);
}
}

private function recover_stuck_emails($max_age_seconds, $database, $now) {
global $wpdb;

if ($max_age_seconds <= 0) {
;
return 0;
}

$threshold_mysql = gmdate('Y-m-d H:i:s', current_time('timestamp') - intval($max_age_seconds));

;

$stale_check = $wpdb->get_var(
$wpdb->prepare(
"SELECT COUNT(*)
FROM {$wpdb->prefix}ccspmailer_email_queue
WHERE status = 'processing'
AND updated_at IS NOT NULL
AND updated_at <= %s",
$threshold_mysql
)
);

;

$recovered = $wpdb->query(
$wpdb->prepare(
"UPDATE {$wpdb->prefix}ccspmailer_email_queue
SET status = 'pending',
updated_at = %s
WHERE status = 'processing'
AND updated_at IS NOT NULL
AND updated_at <= %s",
$now,
$threshold_mysql
)
);

if ($recovered === false) {
;
return 0;
}

;

$sample_rows = $wpdb->get_results(
"SELECT id, status, updated_at
FROM {$wpdb->prefix}ccspmailer_email_queue
WHERE status = 'processing'
ORDER BY updated_at ASC
LIMIT 5"
);

if (!empty($sample_rows)) {
foreach ($sample_rows as $row) {
;
}
} else {
;
}

if ((int) $recovered > 0) {
;

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'System',
'action' => 'email_queue_recovery',
'description' => 'Recovered ' . intval($recovered) . ' stuck processing emails and reset to pending status',
'metadata' => [
'recovered_count' => intval($recovered),
'stuck_timeout_sec' => intval($max_age_seconds),
'threshold_time' => $threshold_mysql
],
'type' => 'system_event',
'severity' => 'warning'
]);
} else {
;
}

return intval($recovered);
}

private function process_retry_queue($batch_size, $max_attempts, $email_sender, $database, $now) {
global $wpdb;

$stats = array(
'processed' => 0,
'sent' => 0,
'failed' => 0,
'attempts_exceeded' => 0
);

$now_timestamp = strtotime($now);

$failed_emails = $wpdb->get_results($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_email_queue
WHERE status = 'pending' AND attempts > 0 AND attempts < %d
AND scheduled_at <= %s
ORDER BY scheduled_at ASC, attempts ASC
LIMIT %d",
$max_attempts,
$now,
$batch_size
));

if (empty($failed_emails)) {
;
return $stats;
}

;

foreach ($failed_emails as $email) {
try {

$wpdb->update(
$wpdb->prefix . 'ccspmailer_email_queue',
array('status' => 'processing', 'updated_at' => $now),
array('id' => $email->id)
);

$result = $email_sender->send_email($email);

if (!is_array($result)) {
$result = array(
'success' => (bool) $result,
'error' => (bool) $result ? '' : 'Unknown error'
);
}

if (!empty($result['success'])) {

$provider_message_id = $result['provider_message_id'] ?? '';
$provider_delivery_id = $result['provider_delivery_id'] ?? '';
$database->update_email_status($email->id, 'sent', '', $provider_delivery_id, $provider_message_id);

$database->update_analytics_email_event([
'campaign_id' => $email->campaign_id,
'subscriber_id' => $email->subscriber_id,
'recurring_run_count' => $email->recurring_run_number,
'subject_variant' => $email->subject_variant_used,
'event_type' => 'sent',
'message_id' => $email->email_hash,
'event_timestamp' => $now
]);

$database->increment_sentcount_campaigns($email->campaign_id);

$database->log_activity([
'subscriber_id' => $email->subscriber_id,
'campaign_id' => $email->campaign_id,
'actor' => 'System',
'action' => 'email_retry_sent',
'description' => sprintf('Retry email sent successfully (attempt %d/%d)', $email->attempts, $max_attempts),
'metadata' => [
'queue_id' => $email->id,
'email_hash' => $email->email_hash,
'recipient' => $email->email_to,
'attempt' => $email->attempts,
'max_attempts' => $max_attempts,
'subject' => mb_substr($email->email_subject, 0, 100)
],
'type' => 'email_event',
'severity' => 'success'
]);

$stats['sent']++;

} else {

$error_msg = is_string($result['error']) ? $result['error'] : json_encode($result['error']);
$new_attempts = intval($email->attempts) + 1;

if ($new_attempts >= $max_attempts) {

$database->update_email_status($email->id, 'failed', $error_msg);

$database->update_analytics_email_event([
'campaign_id' => $email->campaign_id,
'subscriber_id' => $email->subscriber_id,
'subject_variant' => $email->subject_variant_used,
'event_type' => 'failed',
'message_id' => $email->email_hash,
'event_data' => [
'error' => $error_msg,
'attempts' => $new_attempts,
'reason' => 'max_attempts_exceeded'
],
'event_timestamp' => $now
]);

$database->log_activity([
'subscriber_id' => $email->subscriber_id,
'campaign_id' => $email->campaign_id,
'actor' => 'System',
'action' => 'email_failed_max_attempts_retry',
'description' => sprintf('Retry email failed after %d attempts - max retries exceeded', $new_attempts),
'metadata' => [
'queue_id' => $email->id,
'email_hash' => $email->email_hash,
'recipient' => $email->email_to,
'attempts' => $new_attempts,
'error' => $error_msg
],
'type' => 'email_event',
'severity' => 'error'
]);

$stats['attempts_exceeded']++;

} else {

$retry_delay = 30 * $new_attempts;
$next_retry_time = gmdate('Y-m-d H:i:s', strtotime("+{$retry_delay} minutes", $now_timestamp));

$wpdb->update(
$wpdb->prefix . 'ccspmailer_email_queue',
array(
'status' => 'pending',
'attempts' => $new_attempts,
'error_message' => $error_msg,
'scheduled_at' => $next_retry_time,
'updated_at' => $now
),
array('id' => $email->id)
);

$database->log_activity([
'subscriber_id' => $email->subscriber_id,
'campaign_id' => $email->campaign_id,
'actor' => 'System',
'action' => 'email_retry_scheduled',
'description' => sprintf('Retry email rescheduled (attempt %d/%d, next try: %s)', $new_attempts, $max_attempts, $next_retry_time),
'metadata' => [
'queue_id' => $email->id,
'email_hash' => $email->email_hash,
'recipient' => $email->email_to,
'current_attempt' => intval($email->attempts),
'new_attempt' => $new_attempts,
'retry_delay_min' => $retry_delay,
'next_retry_time' => $next_retry_time,
'error' => $error_msg
],
'type' => 'email_event',
'severity' => 'warning'
]);
}

$stats['failed']++;
}

} catch (Throwable $e) {
;

$database->update_email_status($email->id, 'failed', $e->getMessage());

$database->log_activity([
'subscriber_id' => $email->subscriber_id,
'campaign_id' => $email->campaign_id,
'actor' => 'System',
'action' => 'email_retry_exception',
'description' => 'Exception during retry email send: ' . $e->getMessage(),
'metadata' => [
'queue_id' => $email->id,
'email_hash' => $email->email_hash,
'recipient' => $email->email_to,
'error' => $e->getMessage(),
'file' => $e->getFile(),
'line' => $e->getLine()
],
'type' => 'email_event',
'severity' => 'error'
]);

$stats['failed']++;
}

$stats['processed']++;
}

;

return $stats;
}

private function get_campaigns_with_pending_emails($database) {
global $wpdb;

$current_time = current_time('mysql');

return $wpdb->get_results(
$wpdb->prepare(
"SELECT DISTINCT
c.id, c.name, c.campaign_type, c.email_subject,
c.from_email, c.from_name, c.settings, c.scheduled_at
FROM {$wpdb->prefix}ccspmailer_campaigns c
INNER JOIN {$wpdb->prefix}ccspmailer_email_queue eq
ON c.id = eq.campaign_id
WHERE LOWER(eq.status) = %s
AND (
eq.scheduled_at IS NULL
OR eq.scheduled_at <= %s
)
ORDER BY c.scheduled_at ASC, c.id ASC
LIMIT 100",
'pending',
$current_time
)
);
}

private function process_campaign_emails($campaign, $batch_size, $max_attempts, $email_sender, $database, $now) {
global $wpdb;

$campaign_id = intval($campaign->id);
$campaign_type = $campaign->campaign_type;
$campaign_stats = array(
'total_processed' => 0,
'sent' => 0,
'failed' => 0,
'duplicate_prevented' => 0,
'error' => null,
'success' => true,
'batch_count' => 0
);

try {
;

$pending_count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_email_queue
WHERE campaign_id = %d AND status = 'pending' AND scheduled_at <= %s",
$campaign_id,
$now
)));

if ($pending_count === 0) {
;
return $campaign_stats;
}

;

$wpdb->update(
$wpdb->prefix . 'ccspmailer_campaigns',
array('campaign_status' => 'sending'),
array('id' => $campaign_id)
);

$total_batches = ceil($pending_count / $batch_size);
;

for ($batch_num = 1; $batch_num <= $total_batches; $batch_num++) {
try {
;

$reserved_emails = $this->fetch_and_reserve_campaign_emails($campaign_id, $batch_size, $now);

if (empty($reserved_emails)) {
;
break;
}

;

$batch_stats = array(
'processed' => 0,
'sent' => 0,
'failed' => 0,
'duplicates' => 0
);

foreach ($reserved_emails as $email) {
try {

$existing = $wpdb->get_var($wpdb->prepare(
"SELECT id FROM {$wpdb->prefix}ccspmailer_email_queue
WHERE email_hash = %s AND status IN ('sent', 'processing') AND id != %d",
$email->email_hash,
$email->id
));

if ($existing) {
;

$wpdb->update(
$wpdb->prefix . 'ccspmailer_email_queue',
array('status' => 'failed', 'error_message' => 'Duplicate email detected', 'updated_at' => $now),
array('id' => $email->id)
);

$database->log_activity([
'subscriber_id' => $email->subscriber_id,
'campaign_id' => $campaign_id,
'actor' => 'System',
'action' => 'email_duplicate_detected',
'description' => 'Duplicate email detected and skipped',
'metadata' => [
'queue_id' => $email->id,
'email_hash' => $email->email_hash,
'existing_id' => $existing,
'campaign_id' => $campaign_id
],
'type' => 'email_event',
'severity' => 'warning'
]);

$batch_stats['duplicates']++;
continue;
}

$result = $email_sender->send_email($email);

if (!is_array($result)) {
$result = array(
'success' => (bool) $result,
'error' => (bool) $result ? '' : 'Unknown error'
);
}

if (!empty($result['success'])) {

$provider_message_id = $result['provider_message_id'] ?? '';
$provider_delivery_id = $result['provider_delivery_id'] ?? '';
$database->update_email_status($email->id, 'sent', '', $provider_delivery_id, $provider_message_id);

$database->update_analytics_email_event([
'campaign_id' => $email->campaign_id,
'subscriber_id' => $email->subscriber_id,
'recurring_run_count' => $email->recurring_run_number,
'subject_variant' => $email->subject_variant_used,
'event_type' => 'sent',
'message_id' => $email->email_hash,
'event_timestamp' => $now
]);

$batch_stats['sent']++;

} else {

$error_msg = is_string($result['error']) ? $result['error'] : json_encode($result['error']);
$attempts = intval($email->attempts) + 1;

if ($attempts >= $max_attempts) {

$database->update_email_status($email->id, 'failed', $error_msg);

$database->update_analytics_email_event([
'campaign_id' => $email->campaign_id,
'subscriber_id' => $email->subscriber_id,
'event_type' => 'failed',
'message_id' => $email->email_hash,
'subject_variant' => $email->subject_variant_used,

'event_data' => [
'error' => $error_msg,
'attempts' => $attempts,
'subject_variant' => $email->subject_variant_used
],
'event_timestamp' => $now
]);

$database->log_activity([
'subscriber_id' => $email->subscriber_id,
'campaign_id' => $campaign_id,
'actor' => 'System',
'action' => 'email_failed_max_attempts',
'description' => sprintf('Email failed after %d attempts: %s', $attempts, $error_msg),
'metadata' => [
'queue_id' => $email->id,
'email_hash' => $email->email_hash,
'recipient' => $email->email_to,
'attempts' => $attempts,
'error' => $error_msg
],
'type' => 'email_event',
'severity' => 'error'
]);

} else {

$retry_delay = 30 * $attempts;
$retry_time = gmdate('Y-m-d H:i:s', strtotime("+{$retry_delay} minutes", strtotime($now)));

$wpdb->update(
$wpdb->prefix . 'ccspmailer_email_queue',
array(
'status' => 'pending',
'attempts' => $attempts,
'error_message' => $error_msg,
'scheduled_at' => $retry_time,
'updated_at' => $now
),
array('id' => $email->id)
);

$database->log_activity([
'subscriber_id' => $email->subscriber_id,
'campaign_id' => $campaign_id,
'actor' => 'System',
'action' => 'email_retry_scheduled',
'description' => sprintf('Email send failed, retry scheduled for %s (attempt %d/%d)', $retry_time, $attempts, $max_attempts),
'metadata' => [
'queue_id' => $email->id,
'email_hash' => $email->email_hash,
'recipient' => $email->email_to,
'attempt' => $attempts,
'retry_time' => $retry_time,
'error' => $error_msg
],
'type' => 'email_event',
'severity' => 'warning'
]);
}

$batch_stats['failed']++;
}

} catch (Throwable $e) {
;

$database->update_email_status($email->id, 'failed', $e->getMessage());

$database->update_analytics_email_event([
'campaign_id' => $email->campaign_id,
'subscriber_id' => $email->subscriber_id,
'event_type' => 'failed',
'message_id' => $email->email_hash,
'subject_variant' => $email->subject_variant_used,

'event_data' => [
'exception' => $e->getMessage(),
'file' => $e->getFile(),
'line' => $e->getLine()
],
'event_timestamp' => $now
]);

$database->log_activity([
'subscriber_id' => $email->subscriber_id,
'campaign_id' => $campaign_id,
'actor' => 'System',
'action' => 'email_exception',
'description' => 'Exception occurred while sending email: ' . $e->getMessage(),
'metadata' => [
'queue_id' => $email->id,
'email_hash' => $email->email_hash,
'recipient' => $email->email_to,
'error' => $e->getMessage(),
'file' => $e->getFile(),
'line' => $e->getLine()
],
'type' => 'email_event',
'severity' => 'critical'
]);

$batch_stats['failed']++;
}

$batch_stats['processed']++;
}

;

$database->increment_sentcount_campaigns($campaign_id, $batch_stats['sent']);

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => $campaign_id,
'actor' => 'System',
'action' => 'email_queue_batch_processed',
'description' => sprintf('Batch %d/%d processed for campaign %d - %d sent, %d failed, %d duplicates',
$batch_num, $total_batches, $campaign_id,
$batch_stats['sent'], $batch_stats['failed'], $batch_stats['duplicates']
),
'metadata' => [
'campaign_id' => $campaign_id,
'campaign_type' => $campaign_type,
'batch_num' => $batch_num,
'total_batches' => $total_batches,
'processed' => $batch_stats['processed'],
'sent' => $batch_stats['sent'],
'failed' => $batch_stats['failed'],
'duplicates' => $batch_stats['duplicates']
],
'type' => 'email_event',
'severity' => $batch_stats['failed'] > 0 ? 'warning' : 'success'
]);

$campaign_stats['total_processed'] += $batch_stats['processed'];
$campaign_stats['sent'] += $batch_stats['sent'];
$campaign_stats['failed'] += $batch_stats['failed'];
$campaign_stats['duplicate_prevented'] += $batch_stats['duplicates'];
$campaign_stats['batch_count']++;

} catch (Throwable $e) {
;

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => $campaign_id,
'actor' => 'System',
'action' => 'email_queue_batch_exception',
'description' => 'Exception occurred during batch processing: ' . $e->getMessage(),
'metadata' => [
'campaign_id' => $campaign_id,
'batch_num' => $batch_num,
'error' => $e->getMessage(),
'file' => $e->getFile(),
'line' => $e->getLine()
],
'type' => 'email_event',
'severity' => 'error'
]);

continue;
}
}

;

$wpdb->query($wpdb->prepare(
"UPDATE {$wpdb->prefix}ccspmailer_campaigns
SET campaign_status = CASE
WHEN campaign_type = 'normal_campaign' THEN 'completed'
WHEN campaign_type IN ('sequence_campaign') THEN 'active'
ELSE campaign_status
END
WHERE id = %d",
$campaign_id
));

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => $campaign_id,
'actor' => 'System',
'action' => 'email_queue_campaign_completed',
'description' => sprintf('Campaign %d (%s) email queue processing completed - %d processed, %d sent, %d failed in %d batches',
$campaign_id, $campaign->name,
$campaign_stats['total_processed'],
$campaign_stats['sent'],
$campaign_stats['failed'],
$campaign_stats['batch_count']
),
'metadata' => [
'campaign_id' => $campaign_id,
'campaign_name' => $campaign->name,
'campaign_type' => $campaign->campaign_type,
'total_processed' => $campaign_stats['total_processed'],
'sent' => $campaign_stats['sent'],
'failed' => $campaign_stats['failed'],
'duplicate_prevented' => $campaign_stats['duplicate_prevented'],
'batch_count' => $campaign_stats['batch_count'],
'success_rate' => $campaign_stats['total_processed'] > 0 ?
round(($campaign_stats['sent'] / $campaign_stats['total_processed']) * 100, 2) : 0
],
'type' => 'email_event',
'severity' => $campaign_stats['failed'] > 0 ? 'warning' : 'success'
]);

} catch (Throwable $e) {
;

$campaign_stats['success'] = false;
$campaign_stats['error'] = $e->getMessage();

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => $campaign_id,
'actor' => 'System',
'action' => 'email_queue_campaign_error',
'description' => 'Fatal error processing campaign emails: ' . $e->getMessage(),
'metadata' => [
'campaign_id' => $campaign_id,
'campaign_name' => $campaign->name,
'error' => $e->getMessage(),
'file' => $e->getFile(),
'line' => $e->getLine(),
'trace' => mb_substr($e->getTraceAsString(), 0, 500)
],
'type' => 'email_event',
'severity' => 'critical'
]);
}

return $campaign_stats;
}

private function fetch_and_reserve_campaign_emails($campaign_id, $limit, $now) {
global $wpdb;

$campaign_id = intval($campaign_id);

$rows = $wpdb->get_results($wpdb->prepare(
"SELECT id FROM {$wpdb->prefix}ccspmailer_email_queue
WHERE campaign_id = %d AND status = 'pending' AND scheduled_at <= %s
ORDER BY scheduled_at ASC, id ASC
LIMIT %d",
$campaign_id,
$now,
$limit
));

if (empty($rows)) {
return array();
}

$ids = array_map('intval', wp_list_pluck($rows, 'id'));
$ids_list = implode(',', $ids);

$update_sql = "UPDATE {$wpdb->prefix}ccspmailer_email_queue
SET status = 'processing', updated_at = %s
WHERE id IN ($ids_list) AND status = 'pending' AND campaign_id = %d";

$update_query = $wpdb->prepare($update_sql, $now, $campaign_id);
$wpdb->query($update_query);

$placeholders = implode(',', array_fill(0, count($ids), '%d'));
$select_sql = "SELECT * FROM {$wpdb->prefix}ccspmailer_email_queue
WHERE id IN ($placeholders) AND status = 'processing'
ORDER BY scheduled_at ASC, id ASC";

$prepared = $wpdb->prepare($select_sql, ...$ids);
$reserved = $wpdb->get_results($prepared);

return $reserved;
}

private function log_email_queue_batch_summary($stats, $database, $daily_limit = 0) {
$database->log_activity([
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'System',
'action' => 'email_queue_batch_completed',
'description' => sprintf(
'Email queue processing completed - %d campaigns processed, %d total emails processed (%d sent, %d failed, %d retried), Duration: %ds',
$stats['total_campaigns_processed'],
$stats['total_emails_processed'],
$stats['total_sent'],
$stats['total_failed'],
$stats['total_retried'],
$stats['duration_seconds']
),
'metadata' => [
'total_campaigns_processed' => $stats['total_campaigns_processed'],
'total_emails_processed' => $stats['total_emails_processed'],
'total_sent' => $stats['total_sent'],
'total_failed' => $stats['total_failed'],
'total_retried' => $stats['total_retried'],
'campaigns_completed_count' => count($stats['campaigns_completed']),
'campaigns_failed_count' => count($stats['campaigns_failed']),
'campaigns_completed' => $stats['campaigns_completed'],
'campaigns_failed' => $stats['campaigns_failed'],
'duration_seconds' => $stats['duration_seconds'],
'start_time' => $stats['start_time'],
'end_time' => $stats['end_time'],
'success_rate' => $stats['total_emails_processed'] > 0 ?
round(($stats['total_sent'] / $stats['total_emails_processed']) * 100, 2) : 0,
'quota_exhausted' => $stats['quota_exhausted'],
'quota_warning' => $stats['quota_warning'],
'daily_limit' => $daily_limit
],
'type' => 'system_event',
'severity' => $stats['quota_exhausted'] ? 'critical' : ($stats['total_failed'] > 0 ? 'warning' : 'success')
]);
}

public function replace_merge_tags($content, $subscriber ,$email_hash = '') {
if (!class_exists('CCSP_Merge_Tags')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp-merge-tags.php';
}

$merge_tags = new CCSP_Merge_Tags();
return $merge_tags->process_tags($content, $subscriber, $email_hash);
}

private function get_unsubscribe_link($subscriber) {
if (empty($subscriber) || empty($subscriber->unique_id) || empty($subscriber->unsubscribe_token)) {
;
return '';
}

$unsubscribe_url = add_query_arg(array(
'action' => 'ccspmailer_unsubscribe',
'uid' => $subscriber->unique_id,
'token' => $subscriber->unsubscribe_token
), home_url('/'));

return $unsubscribe_url;
}

private function get_manage_preferences_link($subscriber) {
if (empty($subscriber) || empty($subscriber->unique_id) || empty($subscriber->manage_preferences_token)) {
;
return '';
}

$preferences_url = add_query_arg(array(
'action' => 'ccspmailer_manage_preferences',
'uid' => $subscriber->unique_id,
'token' => $subscriber->manage_preferences_token
), home_url('/'));

return $preferences_url;
}

private function build_segment_query($segment_conditions) {
if (empty($segment_conditions)) {
return '';
}

$conditions = json_decode($segment_conditions, true);
if (!is_array($conditions)) {
return '';
}

return '';
}

private function generate_email_hash($campaign_id, $subscriber_id, $email, $context = []) {

$parts = [
'campaign_id' => (int) $campaign_id,
'subscriber_id' => (int) $subscriber_id,
'email' => strtolower(trim($email)),
];

if (!empty($context['recurring_run_count'])) {
$parts['recurring_run_count'] = (int) $context['recurring_run_count'];
}

if (!empty($context['sequence_run_count'])) {
$parts['sequence_run_count'] = (int) $context['sequence_run_count'];
}

ksort($parts);

$hash_input = implode('|', $parts);

return hash('sha256', $hash_input);
}

public function ccspmailer_process_normal_campaigns_handler() {
global $wpdb;

$database = new CCSP_Mailer_Database();
$now = current_time('mysql');
$now_timestamp = time();

;

$campaign_batch_limit = intval($database->get_setting_op('advanced_campaign_batch_size', 50));

$campaign_batch_limit = max(10, min(200000, $campaign_batch_limit));
;

$query = $wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_campaigns
WHERE campaign_type = 'normal_campaign'
AND campaign_status = 'scheduled'
AND scheduled_at IS NOT NULL
AND scheduled_at <= %s
ORDER BY scheduled_at ASC LIMIT %d
",
$now,
$campaign_batch_limit
);

$campaigns = $wpdb->get_results($query);

if (empty($campaigns)) {
;
return;
}

;

$batch_stats = array(
'total_processed' => 0,
'successful' => 0,
'failed' => 0,
'total_recipients' => 0,
'total_queued' => 0
);

foreach ($campaigns as $campaign) {
try {

if (empty($campaign->id) || empty($campaign->name)) {
;

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => $campaign->id,
'actor' => 'System',
'action' => 'normal_campaign_skipped',
'description' => 'Invalid campaign data - missing required fields',
'metadata' => ['campaign_id' => $campaign->id],
'type' => 'campaign_action',
'severity' => 'error'
]);

$batch_stats['failed']++;
continue;
}

if (empty($campaign->email_subject) || empty($campaign->email_body_content)) {
;

$database->update_campaign($campaign->id, array(
'campaign_status' => 'failed',
'updated_at' => $now
));

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => $campaign->id,
'actor' => 'System',
'action' => 'normal_campaign_invalid_content',
'description' => 'Campaign missing email subject or body content',
'metadata' => [
'campaign_id' => $campaign->id,
'name' => $campaign->name,
'has_subject' => !empty($campaign->email_subject),
'has_body' => !empty($campaign->email_body_content)
],
'type' => 'campaign_action',
'severity' => 'error'
]);

$batch_stats['failed']++;
continue;
}

$already_sent_count = $wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_email_queue
WHERE campaign_id = %d AND status IN ('pending', 'sent', 'processing')",
$campaign->id
));

if ($already_sent_count > 0) {
;

if ($campaign->campaign_status !== 'sent') {
$database->update_campaign($campaign->id, array(
'campaign_status' => 'processing',
'updated_at' => $now
));

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => $campaign->id,
'actor' => 'System',
'action' => 'normal_campaign_already_processing',
'description' => 'Campaign already has emails in queue - skipping duplicate send',
'metadata' => [
'campaign_id' => $campaign->id,
'queued_count' => $already_sent_count,
'name' => $campaign->name
],
'type' => 'campaign_action',
'severity' => 'warning'
]);
}
$batch_stats['failed']++;
continue;
}

$recipients = $this->get_campaign_recipients_normalCampaign($campaign, $database);

if (empty($recipients)) {
;

$database->update_campaign($campaign->id, array(
'campaign_status' => 'completed',
'recipient_count' => 0,
'queued_count' => 0,
'updated_at' => $now
));

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => $campaign->id,
'actor' => 'System',
'action' => 'normal_campaign_no_recipients',
'description' => 'No matching recipients found for campaign - campaign marked completed',
'metadata' => [
'campaign_id' => $campaign->id,
'name' => $campaign->name,
'recipient_filter' => $campaign->recipient_filter_json
],
'type' => 'campaign_action',
'severity' => 'warning'
]);

$batch_stats['failed']++;
continue;
}

$recipient_count = count($recipients);
$batch_stats['total_recipients'] += $recipient_count;
;

$queued_count = $this->queue_normal_campaign_emails_normalCampaign($campaign, $recipients, $database, $now);
$batch_stats['total_queued'] += $queued_count;

if ($queued_count > 0) {

$database->update_campaign($campaign->id, array(
'campaign_status' => 'processing',
'recipient_count' => $recipient_count,
'queued_count' => $queued_count,
'sent_count' => 0,
'open_count' => 0,
'click_count' => 0,
'bounce_count' => 0,
'unsubscribe_count' => 0,
'sent_at' => $now,
'updated_at' => $now
));

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => $campaign->id,
'actor' => 'System',
'action' => 'normal_campaign_queued',
'description' => sprintf('Normal campaign queued for %d recipients', $queued_count),
'metadata' => [
'campaign_id' => $campaign->id,
'name' => $campaign->name,
'type' => $campaign->campaign_type,
'recipient_count' => $recipient_count,
'queued_count' => $queued_count,
'from_email' => $campaign->from_email,
'from_name' => $campaign->from_name,
'subject' => mb_substr($campaign->email_subject, 0, 100),
'scheduled_send_time'=> $campaign->scheduled_at,
'settings' => $campaign->settings
],
'type' => 'campaign_action',
'severity' => 'success'
]);

;
$batch_stats['successful']++;
} else {
;

$database->update_campaign($campaign->id, array(
'campaign_status' => 'failed',
'recipient_count' => $recipient_count,
'updated_at' => $now
));

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => $campaign->id,
'actor' => 'System',
'action' => 'normal_campaign_queue_failed',
'description' => 'Failed to queue any emails for normal campaign despite having recipients',
'metadata' => [
'campaign_id' => $campaign->id,
'name' => $campaign->name,
'recipient_count' => $recipient_count,
'queued_count' => 0
],
'type' => 'campaign_action',
'severity' => 'error'
]);

$batch_stats['failed']++;
}

$batch_stats['total_processed']++;

} catch (Throwable $e) {
;

$database->update_campaign($campaign->id, array(
'campaign_status' => 'failed',
'updated_at' => $now
));

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => $campaign->id,
'actor' => 'System',
'action' => 'normal_campaign_error',
'description' => 'Exception occurred during campaign processing: ' . $e->getMessage(),
'metadata' => [
'campaign_id' => $campaign->id,
'name' => $campaign->name ?? 'Unknown',
'error' => $e->getMessage(),
'file' => $e->getFile(),
'line' => $e->getLine(),
'trace' => mb_substr($e->getTraceAsString(), 0, 500)
],
'type' => 'campaign_action',
'severity' => 'critical'
]);

$batch_stats['failed']++;
$batch_stats['total_processed']++;
}
}

;

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'System',
'action' => 'normal_campaigns_batch_completed',
'description' => sprintf('Normal campaigns batch completed - %d processed, %d successful, %d failed, %d total recipients, %d total queued',
$batch_stats['total_processed'],
$batch_stats['successful'],
$batch_stats['failed'],
$batch_stats['total_recipients'],
$batch_stats['total_queued']
),
'metadata' => [
'total_processed' => $batch_stats['total_processed'],
'successful' => $batch_stats['successful'],
'failed' => $batch_stats['failed'],
'total_recipients' => $batch_stats['total_recipients'],
'total_queued' => $batch_stats['total_queued'],
'timestamp' => $now,
'success_rate' => $batch_stats['total_processed'] > 0 ? round(($batch_stats['successful'] / $batch_stats['total_processed']) * 100, 2) : 0
],
'type' => 'system_event',
'severity' => $batch_stats['failed'] > 0 ? 'warning' : 'success'
]);
}

private function get_campaign_recipients_normalCampaign($campaign, $database) {

if (!class_exists('CCSP_Email_Recipient_Pane')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'component/class-recipient-pane.php';
}

$recipient_pane = new CCSP_Email_Recipient_Pane();

$result = $recipient_pane->resolve_recipient_filter_from_db($campaign->id, array());

if (empty($result) || empty($result['recipients']) || !is_array($result['recipients'])) {
;

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => $campaign->id,
'actor' => 'System',
'action' => 'normal_campaign_no_recipients',
'description' => 'No matching recipients found for campaign - campaign marked completed',
'metadata' => [
'campaign_id' => $campaign->id,
'name' => $campaign->name,
'recipient_filter' => $campaign->recipient_filter_json
],
'type' => 'campaign_action',
'severity' => 'warning'
]);

return array();
}

$recipients = $result['recipients'];

foreach ($recipients as &$recipient) {
if (is_array($recipient)) {
$recipient = (object) $recipient;
}
}
unset($recipient);

;

return $recipients;
}

private function queue_normal_campaign_emails_normalCampaign($campaign, $recipients, $database, $now) {
global $wpdb;

$queued_count = 0;
$duplicate_count = 0;
$error_count = 0;
$batch_size = 100;
$batches = array_chunk($recipients, $batch_size);

if (!class_exists('CCSP_Mailer_Tracking')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp-tracking.php';
}
$tracking = new CCSP_Mailer_Tracking();

$subjects = $this->parse_ab_test_subjects_normalCampaign($campaign->email_subject);

$subject_distribution = $this->build_ab_distribution_normalCampaign($subjects, count($recipients));

;

$campaign_settings = array();
if (!empty($campaign->settings)) {
$campaign_settings = json_decode($campaign->settings, true) ?: array();
}
$track_opens = $campaign_settings['track_opens'] ?? true;
$track_clicks = $campaign_settings['track_clicks'] ?? true;
$unsubscribe_link = $campaign_settings['unsubscribe_link'] ?? true;

foreach ($batches as $batch_index => $batch) {
$insert_rows = array();
$recipient_index = $batch_index * $batch_size;

foreach ($batch as $subscriber) {
try {

$email_hash = $this->generate_email_hash($campaign->id, $subscriber->id, $subscriber->email);

$existing_email = $wpdb->get_var($wpdb->prepare(
"SELECT id FROM {$wpdb->prefix}ccspmailer_email_queue
WHERE email_hash = %s AND status IN ('pending', 'processing', 'sent')",
$email_hash
));

if ($existing_email) {
;

$database->log_activity([
'subscriber_id' => $subscriber->id,
'campaign_id' => $campaign->id,
'actor' => 'System',
'action' => 'email_duplicate_prevented',
'description' => 'Email duplicate prevented via hash check during queue',
'metadata' => [
'campaign_id' => $campaign->id,
'subscriber_id' => $subscriber->id,
'email_hash' => $email_hash,
'existing_queue_id' => $existing_email
],
'type' => 'campaign_action',
'severity' => 'warning'
]);

$duplicate_count++;
$recipient_index++;
continue;
}

$email_body = $campaign->email_body_content;

if (!empty($campaign->settings)) {
$settings = json_decode($campaign->settings, true);

if (isset($settings['keep_global_header']) && $settings['keep_global_header']) {
$global_header = $database->get_setting_op('email_global_header', 'ccspmailer_global_header');
if (!empty($global_header)) {
$email_body = $global_header . $email_body;
}
}

if (isset($settings['keep_global_footer']) && $settings['keep_global_footer']) {
$global_footer = $database->get_setting_op('email_global_footer', 'ccspmailer_global_footer');
if (!empty($global_footer)) {
$email_body .= $global_footer;
}
}
}

$ab_subject_before = isset($subject_distribution[$recipient_index])
? $subject_distribution[$recipient_index]
: (isset($subjects[0]['text']) ? $subjects[0]['text'] : '');

;

$email_body = $this->replace_merge_tags($email_body, $subscriber->id, $email_hash);
$ab_subject = $this->replace_merge_tags($ab_subject_before, $subscriber->id, $email_hash);

$tracking_meta = array(
'variant' => $ab_subject_before,
'emid' => $email_hash,

);

;
if ($track_opens || $track_clicks) {

if ($unsubscribe_link) {
$email_body = $tracking->inject_subscriber_links_into_email($email_body, $subscriber, $campaign->id);
}

if ($track_clicks || $track_opens) {

$email_body = $tracking->inject_tracking_into_email(
$email_body,
$campaign->id,
$subscriber->id,
$tracking_meta
);
}
}

$global_from_name = $database->get_setting_op('email_from_name', 'ccspmailer_from_name');
$global_from_email = $database->get_setting_op('email_from_address', 'ccspmailer_from_email');
$global_replyto_name = $database->get_setting_op('email_reply_to_name', 'ccspmailer_reply_to_name');
$global_replyto_email = $database->get_setting_op('email_reply_to', 'ccspmailer_reply_to');

$camp_from_name = !empty($campaign->from_name) ? $campaign->from_name : $global_from_name;
$camp_from_email = !empty($campaign->from_email) ? $campaign->from_email : $global_from_email;
$camp_replyto_name = !empty($campaign->reply_to_name) ? $campaign->reply_to_name : $global_replyto_name;
$camp_replyto_email = !empty($campaign->reply_to_email) ? $campaign->reply_to_email : $global_replyto_email;

$insert_rows[] = array(
'campaign_id' => $campaign->id,
'subscriber_id' => $subscriber->id,
'email_hash' => $email_hash,
'subject_variant_used' => $ab_subject_before,
'from_name' => mb_substr($camp_from_name, 0, 255),
'from_email' => mb_substr($camp_from_email, 0, 255),
'email_to' => $subscriber->email,
'email_preheader' => !empty($campaign->email_preheader) ? mb_substr($campaign->email_preheader, 0, 255) : '',
'email_body' => $email_body,
'email_subject' => mb_substr($ab_subject, 0, 255),
'email_reply_to' => mb_substr($camp_replyto_email, 0, 255),
'email_reply_to_name' => mb_substr($camp_replyto_name, 0, 255),
'status' => 'pending',
'scheduled_at' => !empty($campaign->scheduled_at) ? $campaign->scheduled_at : $now,
'created_at' => $now,
'updated_at' => $now
);

;

$recipient_index++;

} catch (Throwable $e) {
;

$database->log_activity([
'subscriber_id' => $subscriber->id,
'campaign_id' => $campaign->id,
'actor' => 'System',
'action' => 'email_preparation_error',
'description' => 'Error preparing email for queue: ' . $e->getMessage(),
'metadata' => [
'campaign_id' => $campaign->id,
'subscriber_id' => $subscriber->id,
'subscriber_email' => $subscriber->email,
'error' => $e->getMessage(),
'file' => $e->getFile(),
'line' => $e->getLine(),
'tracking_enabled' => $track_opens || $track_clicks,
'ab_testing' => count($subjects) > 1
],
'type' => 'campaign_action',
'severity' => 'error'
]);

$error_count++;
$recipient_index++;
continue;
}
}

if (!empty($insert_rows)) {
$rows_queued = $this->batch_insert_campaign_emails_normalCampaign($insert_rows, $campaign->id, $database);
$queued_count += $rows_queued;
}
}

if ($duplicate_count > 0 || $error_count > 0) {
;

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => $campaign->id,
'actor' => 'System',
'action' => 'email_queue_batch_summary',
'description' => sprintf('Email queue batch processing completed - %d queued, %d duplicates prevented, %d errors - Tracking: %s, A/B Testing: %s',
$queued_count,
$duplicate_count,
$error_count,
($track_opens || $track_clicks) ? 'ENABLED' : 'DISABLED',
count($subjects) > 1 ? 'ACTIVE' : 'DISABLED'
),
'metadata' => [
'campaign_id' => $campaign->id,
'queued_count' => $queued_count,
'duplicate_count' => $duplicate_count,
'error_count' => $error_count,
'total_recipients' => count($recipients),
'duplicate_rate' => $duplicate_count > 0 ? round(($duplicate_count / count($recipients)) * 100, 2) : 0,
'error_rate' => $error_count > 0 ? round(($error_count / count($recipients)) * 100, 2) : 0,
'tracking_enabled' => $track_opens || $track_clicks,
'track_opens' => $track_opens,
'track_clicks' => $track_clicks,
'ab_testing_enabled' => count($subjects) > 1,
'ab_variants_count' => count($subjects),
'tracking_features' => [
'click_tracking' => $track_clicks,
'open_tracking' => $track_opens,
'link_wrapping' => $track_clicks,
'subscriber_links_injection' => $unsubscribe_link,
'ab_subject_distribution' => count($subjects) > 1
]
],
'type' => 'campaign_action',
'severity' => $error_count > 0 ? 'warning' : 'success'
]);
} else {

;

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => $campaign->id,
'actor' => 'System',
'action' => 'email_queue_batch_completed_success',
'description' => sprintf('Email queue batch completed successfully - %d emails queued with tracking and A/B testing (%d variants)',
$queued_count,
count($subjects)
),
'metadata' => [
'campaign_id' => $campaign->id,
'queued_count' => $queued_count,
'total_recipients' => count($recipients),
'tracking_enabled' => $track_opens || $track_clicks,
'track_opens' => $track_opens,
'track_clicks' => $track_clicks,
'ab_testing_enabled' => count($subjects) > 1,
'ab_variants_count' => count($subjects),
'ab_variant_details' => $this->get_ab_variant_details($subjects)
],
'type' => 'campaign_action',
'severity' => 'success'
]);
}

return $queued_count;
}

private function parse_ab_test_subjects_normalCampaign($email_subject) {
if (empty($email_subject)) {
return array();
}

try {
$subject_data = json_decode($email_subject, true);

if (is_array($subject_data) && !empty($subject_data['subjects'])) {
$subjects = $subject_data['subjects'];
if (is_array($subjects) && count($subjects) > 0) {
return $subjects;
}
}

if (is_array($subject_data) && isset($subject_data[0]['text'])) {
return $subject_data;
}

if (is_string($subject_data)) {
return array(array('text' => $subject_data, 'percentage' => 100));
}
} catch (Throwable $e) {
;
}

return array(array('text' => $email_subject, 'percentage' => 100));
}

private function get_ab_variant_details($subjects) {
$details = array();

foreach ($subjects as $idx => $subject) {
$details[] = array(
'variant' => chr(65 + $idx),
'subject' => mb_substr($subject['text'] ?? '', 0, 100),
'percentage' => floatval($subject['percentage'] ?? 0)
);
}

return $details;
}

private function build_ab_distribution_normalCampaign($subjects, $total_recipients) {
$distribution = array();

if (empty($subjects) || $total_recipients === 0) {
return $distribution;
}

if (count($subjects) === 1) {
$single_subject = sanitize_text_field($subjects[0]['text'] ?? '');
return array_fill(0, $total_recipients, $single_subject);
}

$subject_counts = array();
$assigned = 0;

foreach ($subjects as $idx => $subject) {
$percentage = floatval($subject['percentage'] ?? 0);

if ($idx === count($subjects) - 1) {

$count = $total_recipients - $assigned;
} else {

$count = intval(round(($percentage / 100) * $total_recipients));
}

$subject_text = sanitize_text_field($subject['text'] ?? '');
if (!empty($subject_text)) {

$count = max(1, $count);
$subject_counts[$subject_text] = $count;
$assigned += $count;
}
}

foreach ($subject_counts as $text => $count) {
for ($i = 0; $i < $count; $i++) {
$distribution[] = $text;
}
}

while (count($distribution) < $total_recipients) {
$distribution[] = $subjects[0]['text'] ?? '';
}

$distribution = array_slice($distribution, 0, $total_recipients);

shuffle($distribution);

;

return $distribution;
}

private function batch_insert_campaign_emails_normalCampaign($rows, $campaign_id, $database) {
global $wpdb;

if (empty($rows)) {
return 0;
}

$table = $wpdb->prefix . 'ccspmailer_email_queue';
$inserted = 0;
$failed = 0;
$failed_emails = array();

foreach ($rows as $row) {
$result = $wpdb->insert($table, $row);
if ($result) {
$inserted++;
} else {
$failed++;
$failed_emails[] = array(
'email' => $row['email_to'],
'error' => $wpdb->last_error
);
;
}
}

if ($failed > 0) {
;

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => $campaign_id,
'actor' => 'System',
'action' => 'email_queue_insert_failed',
'description' => sprintf('Batch insert: %d inserted, %d failed', $inserted, $failed),
'metadata' => [
'campaign_id' => $campaign_id,
'inserted' => $inserted,
'failed' => $failed,
'total_attempted' => $inserted + $failed,
'failed_samples' => array_slice($failed_emails, 0, 5)
],
'type' => 'campaign_action',
'severity' => 'error'
]);
}

return $inserted;
}

public function cleanup_old_logs() {
$database = new CCSP_Mailer_Database();
$database->cleanup_old_logs(300);

if (class_exists('error_logger')) {
$deleted = error_logger::cleanup_old_logs();

error_logger::info('Log cleanup completed', ['files_deleted' => $deleted]);
}

}

// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter

}