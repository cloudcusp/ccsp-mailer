<?php

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin database tables and dynamically constructed prepared SQL queries.

if (!defined('ABSPATH')) {
exit;
}

if (!class_exists('CCSP_CRM_Engagement_Cron')) {

class CCSP_CRM_Engagement_Cron {

protected $wpdb;
protected $analytics_table;
protected $batch_size = 500;
protected $hook = 'ccsp_crm_process_engagement_events';
protected $eligible_event_types = array('opened', 'clicked', 'bounced', 'unsubscribed');

public function __construct() {
global $wpdb;

$this->wpdb = $wpdb;
$this->analytics_table = $wpdb->prefix . 'ccspmailer_analytics';

add_action('init', array($this, 'schedule_cron_events'));
add_action($this->hook, array($this, 'process_engagement_events_cron'));
}

public function schedule_cron_events() {
if (!wp_next_scheduled($this->hook)) {
wp_schedule_event(time() + 300, 'daily', $this->hook);
}
}

public function process_engagement_events_cron() {
$start_time = microtime(true);

ccsp_crm_debug('Starting CRM engagement score cron batch', array(
'hook' => $this->hook,
'eligible_event_types' => $this->eligible_event_types,
'batch_size' => $this->batch_size,
), 'info');

try {
$subscriber_ids = $this->wpdb->get_col(
$this->wpdb->prepare(
"
SELECT DISTINCT subscriber_id
FROM {$this->analytics_table}
WHERE is_engmnt_processed = %d
AND subscriber_id > 0
AND event_type IN ('opened', 'clicked', 'bounced', 'unsubscribed')
ORDER BY subscriber_id ASC
LIMIT %d
",
0,
$this->batch_size
)
);

$subscriber_ids = array_values(array_filter(array_map('intval', (array) $subscriber_ids)));

if (empty($subscriber_ids)) {
$execution_time_ms = round((microtime(true) - $start_time) * 1000, 2);

$activity_data = array(
'activity_type' => 'system_event',
'activity_action' => 'crm_engagement_batch_skipped',
'activity_actor' => null,
'activity_subscriber_id' => null,
'activity_campaign_id' => null,
'activity_details' => 'No eligible analytics rows found for CRM engagement processing.',
'activity_severity' => 'info',
'activity_metadata' => wp_json_encode(array(
'hook' => $this->hook,
'eligible_event_types' => $this->eligible_event_types,
'batch_size' => $this->batch_size,
'execution_time_ms' => $execution_time_ms,
)),
'activity_timestamp' => current_time('mysql'),
'created_at' => current_time('mysql'),
'event_id' => null,
'correlation_id' => function_exists('wp_generate_uuid4') ? wp_generate_uuid4() : '',
'activity_source' => 'crm_cron',
'activity_status' => 'skipped',
'entity_type' => 'crm_engagement_batch',
'entity_id' => null,
'parent_activity_id' => null,
'activity_context' => 'crm_score_engagement_processor',
'activity_user_id' => null,
'request_id' => function_exists('wp_generate_uuid4') ? wp_generate_uuid4() : '',
'execution_time_ms' => (int) $execution_time_ms,
'queue_id' => null,
'exception_class' => null,
);

$activity_log_id = ccsp_crm_log_activity($activity_data);

ccsp_crm_debug('No unprocessed engagement events found for CRM score cron.', array(
'hook' => $this->hook,
'activity_log_id' => $activity_log_id,
), 'info');

return array(
'processed_subscribers' => 0,
'candidate_rows' => 0,
'updated_rows' => 0,
'failed' => 0,
'activity_log_id' => $activity_log_id,
);
}

if (!class_exists('CCSP_Mailer_CRM_Score')) {
throw new RuntimeException('CCSP_Mailer_CRM_Score class is not available.');
}

$crm = new CCSP_Mailer_CRM_Score();

$bulk_result = $crm->calculate_bulk_scores($subscriber_ids, array(
'batch_size' => 50,
'save_score' => true,
'continue_on_error' => true,
'return_details' => false,
'dry_run' => false,
));

$placeholders = implode(',', array_fill(0, count($subscriber_ids), '%d'));
$event_ids = $this->wpdb->get_col(
$this->wpdb->prepare(
"
SELECT id
FROM {$this->analytics_table}
WHERE is_engmnt_processed = %d
AND subscriber_id IN ($placeholders)
AND event_type IN ('opened', 'clicked', 'bounced', 'unsubscribed')
ORDER BY id ASC
",
array_merge(array(0), $subscriber_ids)
)
);

$updated_rows = 0;

if (!empty($event_ids)) {
$event_placeholders = implode(',', array_fill(0, count($event_ids), '%d'));

$updated = $this->wpdb->query(
$this->wpdb->prepare(
"
UPDATE {$this->analytics_table}
SET is_engmnt_processed = %d
WHERE id IN ($event_placeholders)
",
array_merge(array(1), $event_ids)
)
);

$updated_rows = (int) $updated;
}

$execution_time_ms = round((microtime(true) - $start_time) * 1000, 2);

$activity_data = array(
'activity_type' => 'system_event',
'activity_action' => 'crm_engagement_batch_processed',
'activity_actor' => null,
'activity_subscriber_id' => null,
'activity_campaign_id' => null,
'activity_details' => sprintf(
'CRM engagement cron processed %d subscriber(s); %d analytics rows marked as processed.',
count($subscriber_ids),
$updated_rows
),
'activity_severity' => 'info',
'activity_metadata' => wp_json_encode(array(
'hook' => $this->hook,
'subscriber_count' => count($subscriber_ids),
'row_count' => count($event_ids),
'updated_rows' => $updated_rows,
'execution_time_ms' => $execution_time_ms,
'bulk_result' => $bulk_result,
)),
'activity_timestamp' => current_time('mysql'),
'created_at' => current_time('mysql'),
'event_id' => null,
'correlation_id' => wp_generate_uuid4(),
'activity_source' => 'crm_cron',
'activity_status' => 'success',
'entity_type' => 'crm_engagement_batch',
'entity_id' => null,
'parent_activity_id' => null,
'activity_context' => 'crm_score_engagement_processor',
'activity_user_id' => null,
'request_id' => wp_generate_uuid4(),
'execution_time_ms' => (int) $execution_time_ms,
'queue_id' => null,
'exception_class' => null,
);

$activity_id = ccsp_crm_log_activity($activity_data);

ccsp_crm_debug('Completed CRM engagement score cron batch', array(
'hook' => $this->hook,
'processed_subscribers' => count($subscriber_ids),
'candidate_rows' => count($event_ids),
'updated_rows' => $updated_rows,
'failed' => !empty($bulk_result['failed']) ? (int) $bulk_result['failed'] : 0,
'execution_time_ms' => $execution_time_ms,
'activity_log_id' => $activity_id,
), 'success');

return array(
'processed_subscribers' => count($subscriber_ids),
'candidate_rows' => count($event_ids),
'updated_rows' => $updated_rows,
'failed' => !empty($bulk_result['failed']) ? (int) $bulk_result['failed'] : 0,
'activity_log_id' => $activity_id,
'bulk_result' => $bulk_result,
);
} catch (Exception $e) {
$execution_time_ms = round((microtime(true) - $start_time) * 1000, 2);

ccsp_crm_error('CRM engagement score cron batch failed', array(
'hook' => $this->hook,
'error' => $e->getMessage(),
'execution_time_ms' => $execution_time_ms,
));

$failed_activity = array(
'activity_type' => 'system_event',
'activity_action' => 'crm_engagement_batch_failed',
'activity_details' => 'CRM engagement cron failed: ' . $e->getMessage(),
'activity_severity' => 'error',
'activity_metadata' => wp_json_encode(array(
'hook' => $this->hook,
'error' => $e->getMessage(),
'execution_time_ms' => $execution_time_ms,
)),
'activity_timestamp' => current_time('mysql'),
'created_at' => current_time('mysql'),
'correlation_id' => wp_generate_uuid4(),
'activity_source' => 'crm_cron',
'activity_status' => 'failed',
'entity_type' => 'crm_engagement_batch',
'activity_context' => 'crm_score_engagement_processor',
'execution_time_ms' => (int) $execution_time_ms,
);

ccsp_crm_log_activity($failed_activity);

return array(
'processed_subscribers' => 0,
'candidate_rows' => 0,
'updated_rows' => 0,
'failed' => 1,
'activity_log_id' => false,
'error' => $e->getMessage(),
);
}
}
}

new CCSP_CRM_Engagement_Cron();
}
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter