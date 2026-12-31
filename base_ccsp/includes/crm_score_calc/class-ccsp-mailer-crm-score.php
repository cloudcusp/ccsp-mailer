<?php

if (!defined('ABSPATH')) {
exit;
}
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin database tables and dynamically constructed prepared SQL queries.

class CCSP_Mailer_CRM_Score {

protected $wpdb;

protected $config = [];

protected $metrics_registry_cache = null;

protected $context_cache = [];

protected $lock_key = 'ccsp_crm_score_bulk_lock';

public function __construct($config = []) {
global $wpdb;
$this->wpdb = $wpdb;
$this->config = $this->merge_config($config);
}

public static function get_default_config() {
global $wpdb;

return array(

'tables' => array(
'subscribers' => $wpdb->prefix . 'ccspmailer_subscribers',
'analytics' => $wpdb->prefix . 'ccspmailer_analytics',
'campaigns' => $wpdb->prefix . 'ccspmailer_campaigns',
'email_queue' => $wpdb->prefix . 'ccspmailer_email_queue',
'lists' => $wpdb->prefix . 'ccspmailer_lists',
'subscriber_lists' => $wpdb->prefix . 'ccspmailer_subscriber_lists',
'tags' => $wpdb->prefix . 'ccspmailer_tags',
'subscriber_tags' => $wpdb->prefix . 'ccspmailer_subscriber_tags',
'activity_log' => $wpdb->prefix . 'ccspmailer_activity_log',
'sequence_tracker' => $wpdb->prefix . 'ccspmailer_sequencetracker',
),

'general' => array(
'score_min' => 0,
'score_max' => 100,
'normalization_strategy' => 'dynamic',
'save_scores' => true,
'score_version' => '1.0',
'log_level' => 'debug',
),

'bulk' => array(
'default_batch_size' => 500,
'max_batch_size' => 2000,
'lock_timeout' => 3600,
'log_per_batch' => true,
'log_per_subscriber' => false,
'continue_on_error' => true,
),

'metrics' => self::get_default_metrics_config(),
);
}

public static function get_default_metrics_config() {
return array(

'email_open_rate' => array(
'name' => 'Email Open Rate',
'description' => 'Subscriber open rate over delivered emails in the time window.',
'enabled' => true,
'max_score' => 15,
'contributes_to_denominator' => false,
'callback' => 'calculate_metric_email_open_rate',
'config' => array(
'time_window_days' => 90,
'min_delivered_for_calc' => 1,
'rate_full_score_threshold' => 0.70,
),
),

'email_click_rate' => array(
'name' => 'Email Click Rate',
'description' => 'Click-through rate relative to opens in the time window.',
'enabled' => true,
'max_score' => 15,
'contributes_to_denominator' => false,
'callback' => 'calculate_metric_email_click_rate',
'config' => array(
'time_window_days' => 90,
'min_opens_for_calc' => 1,
'rate_full_score_threshold' => 0.40,
),
),

'engagement_recency' => array(
'name' => 'Engagement Recency',
'description' => 'Higher score for more recent engagement activity.',
'enabled' => true,
'max_score' => 20,
'contributes_to_denominator' => false,
'callback' => 'calculate_metric_engagement_recency',
'config' => array(
'recent_days_full_score' => 7,
'recent_days_75pct' => 30,
'recent_days_50pct' => 90,
'recent_days_25pct' => 180,
),
),

'engagement_frequency' => array(
'name' => 'Engagement Frequency',
'description' => 'Number of engagement events in the time window.',
'enabled' => true,
'max_score' => 15,
'contributes_to_denominator' => false,
'callback' => 'calculate_metric_engagement_frequency',
'config' => array(
'time_window_days' => 90,
'full_score_event_count' => 20,
'event_types' => array('opened', 'clicked'),
),
),

'subscriber_age' => array(
'name' => 'Subscriber Age',
'description' => 'Loyalty score based on subscription duration.',
'enabled' => true,
'max_score' => 10,
'contributes_to_denominator' => false,
'callback' => 'calculate_metric_subscriber_age',
'config' => array(
'full_score_days' => 365,
),
),

'list_membership' => array(
'name' => 'List Membership',
'description' => 'Number of lists the subscriber belongs to.',
'enabled' => false,
'max_score' => 5,
'contributes_to_denominator' => false,
'callback' => 'calculate_metric_list_membership',
'config' => array(
'full_score_list_count' => 3,
),
),

'tag_engagement' => array(
'name' => 'Tag Engagement',
'description' => 'Number of tags assigned to the subscriber.',
'enabled' => false,
'max_score' => 5,
'contributes_to_denominator' => false,
'callback' => 'calculate_metric_tag_engagement',
'config' => array(
'full_score_tag_count' => 3,
),
),

'profile_completeness' => array(
'name' => 'Profile Completeness',
'description' => 'How complete the subscriber profile is.',
'enabled' => false,
'max_score' => 5,
'contributes_to_denominator' => false,
'callback' => 'calculate_metric_profile_completeness',
'config' => array(
'fields' => array(
'first_name', 'last_name', 'phone', 'city', 'state',
'country', 'address_line_1', 'postal_code', 'date_of_birth',
'timezone', 'language',
),
),
),

'bounce_penalty' => array(
'name' => 'Bounce Penalty',
'description' => 'Reduces score for hard bounces.',
'enabled' => true,
'max_score' => 10,
'contributes_to_denominator' => false,
'callback' => 'calculate_metric_bounce_penalty',
'config' => array(
'time_window_days' => 90,
'penalty_per_bounce' => 5,
),
),

'sequence_progress' => array(
'name' => 'Sequence Progress',
'description' => 'Average progress across active sequence trackers.',
'enabled' => false,
'max_score' => 10,
'contributes_to_denominator' => false,
'callback' => 'calculate_metric_sequence_progress',
'config' => array(
'full_score_progress' => 100,
),
),
);
}

protected function merge_config($overrides = array()) {
$defaults = self::get_default_config();
if (empty($overrides) || !is_array($overrides)) {
return $defaults;
}

foreach ($defaults as $section => $values) {
if (isset($overrides[$section]) && is_array($overrides[$section])) {
$defaults[$section] = array_merge($values, $overrides[$section]);
}
}
return $defaults;
}

public function get_configuration() {
return $this->config;
}

public function get_metrics($enabled_only = false) {
$metrics = $this->config['metrics'];
if ($enabled_only) {
$metrics = array_filter($metrics, function ($m) {
return !empty($m['enabled']);
});
}
return $metrics;
}

public function calculate_subscriber_score($subscriber_identifier) {
$start_time = microtime(true);

try {

$validation = $this->validate_subscriber_identifier($subscriber_identifier);
if (!$validation['valid']) {
return $this->build_failure_result(
$subscriber_identifier,
$validation['error'],
$start_time
);
}

$subscriber = $this->get_subscriber_by_identifier($subscriber_identifier);
if (empty($subscriber)) {
return $this->build_failure_result(
$subscriber_identifier,
'Subscriber not found.',
$start_time
);
}

$result = $this->execute_subscriber_scoring($subscriber);

$this->log_activity_for_single_subscriber($result, $start_time);

return $result;

} catch (Exception $e) {

ccsp_crm_error('Uncaught exception in calculate_subscriber_score', array(
'identifier' => $subscriber_identifier,
'error' => $e->getMessage(),
'trace' => $e->getTraceAsString(),
));
return $this->build_failure_result(
$subscriber_identifier,
'Uncaught exception: ' . $e->getMessage(),
$start_time
);
}
}

public function calculate_bulk_scores($subscribers, $options = array()) {
$start_time = microtime(true);
$batch_size = $this->resolve_batch_size(isset($options['batch_size']) ? $options['batch_size'] : 0);
$continue_on_error = isset($options['continue_on_error']) ? (bool) $options['continue_on_error'] : $this->config['bulk']['continue_on_error'];
$save_score = isset($options['save_score']) ? (bool) $options['save_score'] : $this->config['general']['save_scores'];
$dry_run = !empty($options['dry_run']);
$return_details = !empty($options['return_details']);
$max_subscribers = isset($options['max_subscribers']) ? (int) $options['max_subscribers'] : 0;
$starting_after_id = isset($options['starting_after_id']) ? (int) $options['starting_after_id'] : 0;

$mode = $this->determine_bulk_mode($subscribers);

if ($mode === 'ALL' && !$this->acquire_lock()) {
ccsp_crm_debug('Bulk ALL processing already in progress — aborting duplicate run.', array(), 'warning');
return $this->build_bulk_result(array(
'success' => false,
'mode' => $mode,
'error' => 'Another bulk ALL process is already running.',
'started_at' => $start_time,
'completed_at' => microtime(true),
));
}

$stats = array(
'success' => true,
'mode' => $mode,
'total_found' => 0,
'processed' => 0,
'successful' => 0,
'failed' => 0,
'skipped' => 0,
'batches_processed' => 0,
'batch_size' => $batch_size,
'metric_failures' => 0,
'db_errors' => 0,
'details' => $return_details ? array() : null,
'failed_subscribers' => array(),
'started_at' => $start_time,
'completed_at' => null,
'execution_time' => 0,
'average_time_per_subscriber' => 0,
);

try {
if ($mode === 'ALL') {
$this->process_all_subscribers($stats, $batch_size, $continue_on_error, $save_score, $dry_run, $max_subscribers, $starting_after_id, $return_details);
} else {
$this->process_email_or_id_list($stats, $subscribers, $mode, $batch_size, $continue_on_error, $save_score, $dry_run, $max_subscribers, $return_details);
}
} catch (Exception $e) {
ccsp_crm_error('Uncaught exception during bulk processing', array(
'mode' => $mode,
'error' => $e->getMessage(),
));
$stats['success'] = false;
$stats['error'] = $e->getMessage();
}

if ($mode === 'ALL') {
$this->release_lock();
}

$stats['completed_at'] = microtime(true);
$stats['execution_time'] = round($stats['completed_at'] - $start_time, 4);
if ($stats['processed'] > 0) {
$stats['average_time_per_subscriber'] = round($stats['execution_time'] / $stats['processed'], 5);
}

if ($mode !== 'ALL') {
$this->log_activity_for_bulk_run($stats, $start_time);
}

return $stats;
}

protected function execute_subscriber_scoring($subscriber) {
$start_time = microtime(true);
$subscriber = (array) $subscriber;

$this->context_cache = array();

$subscriber_id = (int) $subscriber['id'];
$subscriber_email = isset($subscriber['email']) ? $subscriber['email'] : '';

$previous_score = isset($subscriber['engagement_score']) ? (int) $subscriber['engagement_score'] : 0;

$metric_breakdown = array();
$metrics_processed = 0;
$metrics_skipped = 0;
$metrics_failed = 0;
$metrics_disabled = 0;
$sum_calculated = 0;
$sum_max_calculated = 0;
$sum_max_static = 0;
$errors = array();
$warnings = array();

foreach ($this->config['metrics'] as $key => $metric_cfg) {

if (empty($metric_cfg['enabled'])) {
$metrics_disabled++;
$metric_breakdown[$key] = array(
'metric_key' => $key,
'metric_name' => $metric_cfg['name'],
'status' => 'disabled',
'score' => 0,
'max_score' => (int) $metric_cfg['max_score'],
'reason' => 'Metric disabled by configuration.',
'details' => array(),
'execution_time' => 0,
'error' => null,
);
continue;
}

$sum_max_static += (int) $metric_cfg['max_score'];

$metric_start = microtime(true);
$metric_result = null;
try {
if (!isset($metric_cfg['callback']) || !method_exists($this, $metric_cfg['callback'])) {

throw new Exception("Metric callback not found: " . $metric_cfg['callback']);
}

$raw = call_user_func(array($this, $metric_cfg['callback']), $subscriber, $metric_cfg);

$metric_result = $this->normalize_metric_result($raw, $key, $metric_cfg);

} catch (Exception $e) {
ccsp_crm_error('Metric execution failed', array(
'subscriber_id' => $subscriber_id,
'metric_key' => $key,
'error' => $e->getMessage(),
));
$metric_result = array(
'status' => 'failed',
'score' => 0,
'max_score' => (int) $metric_cfg['max_score'],
'metric_key' => $key,
'metric_name'=> $metric_cfg['name'],
'reason' => 'Exception during calculation.',
'details' => array(),
'execution_time' => round(microtime(true) - $metric_start, 5),
'error' => $e->getMessage(),
);
}

$metric_result['execution_time'] = round(microtime(true) - $metric_start, 5);
$metric_breakdown[$key] = $metric_result;

switch ($metric_result['status']) {
case 'calculated':
$metrics_processed++;
$sum_calculated += (float) $metric_result['score'];
$sum_max_calculated += (float) $metric_cfg['max_score'];
break;

case 'skipped':
$metrics_skipped++;

if (!empty($metric_cfg['contributes_to_denominator'])) {

} else {

$sum_max_static -= (int) $metric_cfg['max_score'];
}
$warnings[] = $metric_result['metric_name'] . ': ' . $metric_result['reason'];
break;

case 'failed':
$metrics_failed++;
$errors[] = $metric_result['metric_name'] . ': ' . $metric_result['reason'];

if (empty($metric_cfg['contributes_to_denominator'])) {
$sum_max_static -= (int) $metric_cfg['max_score'];
}
break;

case 'disabled':
$metrics_disabled++;
if (empty($metric_cfg['contributes_to_denominator'])) {
$sum_max_static -= (int) $metric_cfg['max_score'];
}
break;
}
}

$final_score = $this->normalize_final_score($sum_calculated, $sum_max_calculated, $sum_max_static);
$final_score = $this->clamp_score($final_score);

$score_changed = ($final_score !== $previous_score);

$persisted = false;
$persist_error = null;
if ($this->config['general']['save_scores']) {
$persist_result = $this->persist_score($subscriber_id, $final_score, $metric_breakdown);
$persisted = !empty($persist_result['updated']);
$persist_error = $persist_result['error'];
}

$this->context_cache = array();

return array(
'success' => true,
'subscriber_id' => $subscriber_id,
'subscriber_email' => $subscriber_email,
'score' => $final_score,
'previous_score' => $previous_score,
'score_changed' => $score_changed,
'calculated_at' => current_time('mysql'),
'metrics_processed' => $metrics_processed,
'metrics_skipped' => $metrics_skipped,
'metrics_failed' => $metrics_failed,
'metrics_disabled' => $metrics_disabled,
'metric_breakdown' => $metric_breakdown,
'total_possible_score'=> $this->get_total_possible_score(),
'total_calculated_score' => $sum_calculated,
'execution_time' => round(microtime(true) - $start_time, 5),
'score_version' => $this->config['general']['score_version'],
'normalization_strategy' => $this->config['general']['normalization_strategy'],
'persisted' => $persisted,
'persist_error' => $persist_error,
'warnings' => $warnings,
'errors' => $errors,
);
}

protected function normalize_final_score($sum_calculated, $sum_max_calculated, $sum_max_static) {
$strategy = $this->config['general']['normalization_strategy'];

if ($strategy === 'dynamic') {
$denominator = $sum_max_calculated;
} else {
$denominator = $sum_max_static;
}

if ($denominator <= 0) {
return 0;
}

$score_max = $this->config['general']['score_max'];
$score_min = $this->config['general']['score_min'];
$normalized = ($sum_calculated / $denominator) * ($score_max - $score_min) + $score_min;
return $normalized;
}

protected function clamp_score($score) {
if (!is_numeric($score)) {
return 0;
}
$score = (float) $score;
$min = $this->config['general']['score_min'];
$max = $this->config['general']['score_max'];
if ($score < $min) $score = $min;
if ($score > $max) $score = $max;
return (int) round($score);
}

protected function get_total_possible_score() {
$total = 0;
foreach ($this->config['metrics'] as $cfg) {
if (!empty($cfg['enabled'])) {
$total += (int) $cfg['max_score'];
}
}
return $total;
}

protected function normalize_metric_result($raw, $key, $cfg) {

$safe = array(
'status' => 'failed',
'score' => 0,
'max_score' => (int) $cfg['max_score'],
'metric_key' => $key,
'metric_name' => $cfg['name'],
'reason' => 'Metric returned invalid structure.',
'details' => array(),
'execution_time'=> 0,
'error' => null,
);

if (!is_array($raw)) {
return $safe;
}

$raw = wp_parse_args($raw, $safe);

$valid_statuses = array('calculated', 'skipped', 'failed', 'disabled');
if (!in_array($raw['status'], $valid_statuses, true)) {
$raw['status'] = 'failed';
}

if (!is_numeric($raw['score'])) {
$raw['score'] = 0;
}
$raw['score'] = max(0, min((float) $raw['score'], (float) $cfg['max_score']));

return $raw;
}

protected function determine_bulk_mode($subscribers) {
if (is_string($subscribers) && strtoupper(trim($subscribers)) === 'ALL') {
return 'ALL';
}
if (is_string($subscribers) && !empty($subscribers)) {
return 'single_email';
}
if (is_array($subscribers)) {
return 'multiple_emails';
}
return 'multiple_emails';
}

protected function resolve_batch_size($size = 0) {
$size = (int) $size;
if ($size <= 0) {
$size = (int) $this->config['bulk']['default_batch_size'];
}
$max = (int) $this->config['bulk']['max_batch_size'];
if ($size > $max) $size = $max;
if ($size < 1) $size = 1;
return $size;
}

protected function process_all_subscribers(&$stats, $batch_size, $continue_on_error, $save_score, $dry_run, $max_subscribers, $starting_after_id, $return_details) {
$last_id = max(0, $starting_after_id);

$original_save = $this->config['general']['save_scores'];
if ($dry_run) {
$this->config['general']['save_scores'] = false;
}

$subscribers_table = $this->config['tables']['subscribers'];

while (true) {

if ($max_subscribers > 0 && $stats['processed'] >= $max_subscribers) {
break;
}

$sql = $this->wpdb->prepare(
"SELECT * FROM {$subscribers_table} WHERE id > %d ORDER BY id ASC LIMIT %d",
$last_id,
$batch_size
);

$rows = $this->wpdb->get_results($sql, ARRAY_A);

if ($this->wpdb->last_error) {
$stats['db_errors']++;
ccsp_crm_error('Database error fetching subscriber batch', array(
'last_id' => $last_id,
'batch' => $stats['batches_processed'] + 1,
'error' => $this->wpdb->last_error,
));
if (!$continue_on_error) {
$stats['success'] = false;
$stats['error'] = 'Database error: ' . $this->wpdb->last_error;
break;
}

$last_id += $batch_size;
continue;
}

if (empty($rows)) {

break;
}

$batch_start_time = microtime(true);
$batch_success = 0;
$batch_failed = 0;
$batch_skipped = 0;

$stats['total_found'] += count($rows);
$stats['batches_processed']++;

foreach ($rows as $subscriber_row) {

if ($max_subscribers > 0 && $stats['processed'] >= $max_subscribers) {
break 2;
}

try {
$result = $this->execute_subscriber_scoring($subscriber_row);

if ($result['success']) {
$stats['successful']++;
} else {
$stats['failed']++;
$stats['failed_subscribers'][] = array(
'subscriber_id' => $result['subscriber_id'] ?? null,
'email' => $result['subscriber_email'] ?? null,
'error' => $result['errors'] ?? 'Unknown',
);
}
$stats['processed']++;

if (!empty($result['metrics_failed'])) {
$stats['metric_failures'] += $result['metrics_failed'];
}

if ($return_details) {
$stats['details'][] = $result;
}
} catch (Exception $e) {
$stats['failed']++;
$stats['processed']++;
ccsp_crm_error('Subscriber failure during ALL bulk processing', array(
'subscriber_id' => $subscriber_row['id'] ?? null,
'error' => $e->getMessage(),
));
if (!$continue_on_error) {
$stats['success'] = false;
$stats['error'] = $e->getMessage();
break 2;
}
}

$last_id = (int) $subscriber_row['id'];
}

$batch_execution_time = round(microtime(true) - $batch_start_time, 4);

if (!empty($this->config['bulk']['log_per_batch'])) {
$this->log_activity_for_batch($stats, $batch_execution_time, count($rows));
}

ccsp_crm_debug('CRM bulk batch completed', array(
'batch' => $stats['batches_processed'],
'size' => count($rows),
'success' => $batch_success,
'failed' => $batch_failed,
'skipped' => $batch_skipped,
'time' => $batch_execution_time,
), 'info');

unset($rows);
$this->context_cache = array();

}

$this->config['general']['save_scores'] = $original_save;
}

protected function process_email_or_id_list(&$stats, $subscribers, $mode, $batch_size, $continue_on_error, $save_score, $dry_run, $max_subscribers, $return_details) {

$list = is_array($subscribers) ? $subscribers : array($subscribers);

$list = $this->deduplicate_identifiers($list);
$stats['total_found'] = count($list);

$original_save = $this->config['general']['save_scores'];
if ($dry_run) {
$this->config['general']['save_scores'] = false;
}

$chunks = array_chunk($list, $batch_size);

foreach ($chunks as $batch_index => $chunk) {
$stats['batches_processed']++;
$batch_start_time = microtime(true);

foreach ($chunk as $identifier) {

if ($max_subscribers > 0 && $stats['processed'] >= $max_subscribers) {
break 2;
}

try {
$result = $this->calculate_subscriber_score_silent($identifier);

if ($result['success']) {
$stats['successful']++;
} else {
$stats['failed']++;
$stats['failed_subscribers'][] = array(
'identifier' => $identifier,
'error' => $result['errors'] ?? $result['error'] ?? 'Unknown',
);
}
$stats['processed']++;

if (!empty($result['metrics_failed'])) {
$stats['metric_failures'] += $result['metrics_failed'];
}
if (!empty($result['errors']) && $this->is_db_error($result['errors'])) {
$stats['db_errors']++;
}

if ($return_details) {
$stats['details'][] = $result;
}
} catch (Exception $e) {
$stats['failed']++;
$stats['processed']++;
ccsp_crm_error('Subscriber failure during email list bulk processing', array(
'identifier' => $identifier,
'error' => $e->getMessage(),
));
if (!$continue_on_error) {
$stats['success'] = false;
$stats['error'] = $e->getMessage();
break 2;
}
}
}

unset($chunk);
$this->context_cache = array();
}

$this->config['general']['save_scores'] = $original_save;
}

protected function calculate_subscriber_score_silent($identifier) {
$validation = $this->validate_subscriber_identifier($identifier);
if (!$validation['valid']) {
return $this->build_failure_result($identifier, $validation['error'], microtime(true));
}
$subscriber = $this->get_subscriber_by_identifier($identifier);
if (empty($subscriber)) {
return $this->build_failure_result($identifier, 'Subscriber not found.', microtime(true));
}
return $this->execute_subscriber_scoring($subscriber);
}

protected function is_db_error($errors) {
if (is_array($errors)) {
$errors = implode(' ', $errors);
}
$errors = strtolower((string) $errors);
return (bool) preg_match('/(database|wpdb|mysql|sql|connection|query)/i', $errors);
}

protected function deduplicate_identifiers($list) {
$seen = array();
$out = array();
foreach ($list as $item) {
if (is_string($item)) {
$key = strtolower(trim($item));
} else {
$key = (string) $item;
}
if ($key === '') {
continue;
}
if (isset($seen[$key])) {
continue;
}
$seen[$key] = true;
$out[] = $item;
}
return $out;
}

protected function persist_score($subscriber_id, $score, $metric_breakdown = array()) {
$subscriber_id = (int) $subscriber_id;
if ($subscriber_id <= 0) {
return array('updated' => false, 'error' => 'Invalid subscriber ID.');
}

$table = $this->config['tables']['subscribers'];

$current = $this->wpdb->get_var($this->wpdb->prepare(
"SELECT engagement_score FROM {$table} WHERE id = %d",
$subscriber_id
));

if ($this->wpdb->last_error) {
ccsp_crm_error('Failed to read current engagement score for persistence', array(
'subscriber_id' => $subscriber_id,
'error' => $this->wpdb->last_error,
));
return array('updated' => false, 'error' => $this->wpdb->last_error);
}

if ((int) $current === (int) $score) {

return array('updated' => false, 'error' => null);
}

$max_update = '';
$max_placeholder = '';
if ((int) $score > (int) $current) {
$max_update = ', max_engagement_score = %d';
$max_placeholder = ', ' . (int) $score;
}

$updated_at = current_time('mysql');

$sql = "UPDATE {$table} SET engagement_score = %d, updated_at = %s {$max_update} WHERE id = %d";

$params = array($score, $updated_at);
if ($max_update !== '') {
$params[] = (int) $score;
}
$params[] = $subscriber_id;

$prepared = $this->wpdb->prepare($sql, $params);
$this->wpdb->query($prepared);

if ($this->wpdb->last_error) {
ccsp_crm_error('Failed to persist engagement score', array(
'subscriber_id' => $subscriber_id,
'score' => $score,
'error' => $this->wpdb->last_error,
));
return array('updated' => false, 'error' => $this->wpdb->last_error);
}

return array('updated' => true, 'error' => null);
}

protected function validate_subscriber_identifier($identifier) {
if (empty($identifier) && $identifier !== 0 && $identifier !== '0') {
return array('valid' => false, 'error' => 'Empty subscriber identifier.');
}
if (is_int($identifier) || (is_string($identifier) && ctype_digit((string) $identifier))) {
if ((int) $identifier <= 0) {
return array('valid' => false, 'error' => 'Invalid subscriber ID.');
}
return array('valid' => true, 'error' => null);
}
if (is_string($identifier)) {
if (!is_email($identifier)) {
return array('valid' => false, 'error' => 'Invalid email format.');
}
return array('valid' => true, 'error' => null);
}
return array('valid' => false, 'error' => 'Unsupported identifier type.');
}

protected function get_subscriber_by_identifier($identifier) {
$table = $this->config['tables']['subscribers'];

if (is_int($identifier) || (is_string($identifier) && ctype_digit((string) $identifier))) {
$sql = $this->wpdb->prepare(
"SELECT * FROM {$table} WHERE id = %d LIMIT 1",
(int) $identifier
);
} else {

$sql = $this->wpdb->prepare(
"SELECT * FROM {$table} WHERE email = %s LIMIT 1",
(string) $identifier
);
}

$row = $this->wpdb->get_row($sql, ARRAY_A);

if ($this->wpdb->last_error) {
ccsp_crm_error('Database error resolving subscriber', array(
'identifier' => $identifier,
'error' => $this->wpdb->last_error,
));
return null;
}
return $row ? (array) $row : null;
}

protected function cache_set($key, $value) {
$this->context_cache[$key] = $value;
}

protected function cache_get_or_compute($key, $callback) {
if (array_key_exists($key, $this->context_cache)) {
return $this->context_cache[$key];
}
$value = call_user_func($callback);
$this->context_cache[$key] = $value;
return $value;
}

protected function calculate_metric_email_open_rate($subscriber, $cfg) {
$time_window = (int) $cfg['config']['time_window_days'];
$min_delivered = (int) $cfg['config']['min_delivered_for_calc'];
$rate_threshold = (float) $cfg['config']['rate_full_score_threshold'];
$max_score = (int) $cfg['max_score'];

$data = $this->cache_get_or_compute('analytics_open_delivery_counts', function () use ($subscriber, $time_window) {
return $this->fetch_open_delivery_counts($subscriber['id'], $time_window);
});

if (empty($data) || $data === false) {
return $this->build_metric_result($cfg, 'failed', 0, 'Database query failed.', array());
}

$delivered = (int) ($data['delivered'] ?? 0);
$opened = (int) ($data['opened'] ?? 0);

if ($delivered < $min_delivered) {
return $this->build_metric_result($cfg, 'skipped', 0,
'Not enough delivered emails to calculate open rate.',
array('delivered' => $delivered, 'opened' => $opened));
}

$rate = $delivered > 0 ? ($opened / $delivered) : 0;
$ratio = $rate_threshold > 0 ? min(1, $rate / $rate_threshold) : 0;
$score = $ratio * $max_score;

return $this->build_metric_result($cfg, 'calculated', $score,
"Open rate: " . round($rate * 100, 2) . "%",
array('delivered' => $delivered, 'opened' => $opened, 'rate' => round($rate, 4)));
}

protected function fetch_open_delivery_counts($subscriber_id, $time_window_days) {
$table = $this->config['tables']['analytics'];
$since = gmdate('Y-m-d H:i:s', time() - ($time_window_days * DAY_IN_SECONDS));

$sql = $this->wpdb->prepare(
"SELECT
SUM(CASE WHEN event_type = 'delivered' THEN 1 ELSE 0 END) AS delivered,
SUM(CASE WHEN event_type = 'opened' THEN 1 ELSE 0 END) AS opened
FROM {$table}
WHERE subscriber_id = %d
AND event_timestamp >= %s",
(int) $subscriber_id,
$since
);

$row = $this->wpdb->get_row($sql, ARRAY_A);
if ($this->wpdb->last_error) {
return false;
}
return $row ? $row : array('delivered' => 0, 'opened' => 0);
}

protected function calculate_metric_email_click_rate($subscriber, $cfg) {
$time_window = (int) $cfg['config']['time_window_days'];
$min_opens = (int) $cfg['config']['min_opens_for_calc'];
$rate_threshold = (float) $cfg['config']['rate_full_score_threshold'];
$max_score = (int) $cfg['max_score'];

$data = $this->cache_get_or_compute('analytics_click_counts', function () use ($subscriber, $time_window) {
return $this->fetch_click_counts($subscriber['id'], $time_window);
});

if (empty($data) || $data === false) {
return $this->build_metric_result($cfg, 'failed', 0, 'Database query failed.', array());
}

$opens = (int) ($data['opened'] ?? 0);
$clicks = (int) ($data['clicked'] ?? 0);

if ($opens < $min_opens) {
return $this->build_metric_result($cfg, 'skipped', 0,
'Not enough opens to calculate click rate.',
array('opens' => $opens, 'clicks' => $clicks));
}

$rate = $opens > 0 ? ($clicks / $opens) : 0;
$ratio = $rate_threshold > 0 ? min(1, $rate / $rate_threshold) : 0;
$score = $ratio * $max_score;

return $this->build_metric_result($cfg, 'calculated', $score,
"Click rate: " . round($rate * 100, 2) . "%",
array('opens' => $opens, 'clicks' => $clicks, 'rate' => round($rate, 4)));
}

protected function fetch_click_counts($subscriber_id, $time_window_days) {
$table = $this->config['tables']['analytics'];
$since = gmdate('Y-m-d H:i:s', time() - ($time_window_days * DAY_IN_SECONDS));

$sql = $this->wpdb->prepare(
"SELECT
SUM(CASE WHEN event_type = 'opened' THEN 1 ELSE 0 END) AS opened,
SUM(CASE WHEN event_type = 'clicked' THEN 1 ELSE 0 END) AS clicked
FROM {$table}
WHERE subscriber_id = %d
AND event_timestamp >= %s",
(int) $subscriber_id,
$since
);

$row = $this->wpdb->get_row($sql, ARRAY_A);
if ($this->wpdb->last_error) {
return false;
}
return $row ? $row : array('opened' => 0, 'clicked' => 0);
}

protected function calculate_metric_engagement_recency($subscriber, $cfg) {
$max_score = (int) $cfg['max_score'];
$d7 = (int) $cfg['config']['recent_days_full_score'];
$d30 = (int) $cfg['config']['recent_days_75pct'];
$d90 = (int) $cfg['config']['recent_days_50pct'];
$d180 = (int) $cfg['config']['recent_days_25pct'];

$last_activity = !empty($subscriber['last_activity_at']) ? $subscriber['last_activity_at'] : null;

if (empty($last_activity) || $last_activity === '0000-00-00 00:00:00') {
return $this->build_metric_result($cfg, 'calculated', 0,
'No activity recorded.',
array('last_activity_at' => null, 'days_since' => null));
}

$ts = strtotime($last_activity . ' UTC');
if ($ts === false) {
return $this->build_metric_result($cfg, 'skipped', 0,
'Invalid last_activity_at timestamp.',
array('last_activity_at' => $last_activity));
}

$days_since = (time() - $ts) / DAY_IN_SECONDS;

if ($days_since < 0) {

$days_since = 0;
}

if ($days_since <= $d7) $pct = 1.0;
elseif ($days_since <= $d30) $pct = 0.75;
elseif ($days_since <= $d90) $pct = 0.50;
elseif ($days_since <= $d180) $pct = 0.25;
else $pct = 0.0;

$score = $pct * $max_score;

return $this->build_metric_result($cfg, 'calculated', $score,
"Last active " . round($days_since, 1) . " days ago.",
array('last_activity_at' => $last_activity, 'days_since' => round($days_since, 2)));
}

protected function calculate_metric_engagement_frequency($subscriber, $cfg) {
$time_window = (int) $cfg['config']['time_window_days'];
$full_count = (int) $cfg['config']['full_score_event_count'];
$event_types = $cfg['config']['event_types'];
$max_score = (int) $cfg['max_score'];

if (!is_array($event_types) || empty($event_types)) {
$event_types = array('opened', 'clicked');
}

$count = $this->cache_get_or_compute('analytics_event_count', function () use ($subscriber, $time_window, $event_types) {
return $this->fetch_event_count($subscriber['id'], $time_window, $event_types);
});

if ($count === false) {
return $this->build_metric_result($cfg, 'failed', 0, 'Database query failed.', array());
}

$ratio = $full_count > 0 ? min(1, $count / $full_count) : 0;
$score = $ratio * $max_score;

return $this->build_metric_result($cfg, 'calculated', $score,
"{$count} engagement events in {$time_window} days.",
array('event_count' => $count, 'full_score_threshold' => $full_count));
}

protected function fetch_event_count($subscriber_id, $time_window_days, $event_types) {
$table = $this->config['tables']['analytics'];
$since = gmdate('Y-m-d H:i:s', time() - ($time_window_days * DAY_IN_SECONDS));

$placeholders = implode(',', array_fill(0, count($event_types), '%s'));
$params = array_merge(array((int) $subscriber_id, $since), array_map('strval', $event_types));

$sql = $this->wpdb->prepare(
"SELECT COUNT(*) FROM {$table}
WHERE subscriber_id = %d
AND event_timestamp >= %s
AND event_type IN ({$placeholders})",
$params
);

$count = (int) $this->wpdb->get_var($sql);
if ($this->wpdb->last_error) {
return false;
}
return $count;
}

protected function calculate_metric_subscriber_age($subscriber, $cfg) {
$max_score = (int) $cfg['max_score'];
$full_days = (int) $cfg['config']['full_score_days'];

$subscribed_at = !empty($subscriber['subscribed_at']) ? $subscriber['subscribed_at'] : null;

if (empty($subscribed_at) || $subscribed_at === '0000-00-00 00:00:00') {
return $this->build_metric_result($cfg, 'skipped', 0,
'No subscribed_at timestamp.',
array('subscribed_at' => null));
}

$ts = strtotime($subscribed_at . ' UTC');
if ($ts === false) {
return $this->build_metric_result($cfg, 'skipped', 0, 'Invalid subscribed_at.', array());
}

$age_days = (time() - $ts) / DAY_IN_SECONDS;
if ($age_days < 0) {

$age_days = 0;
}

$ratio = $full_days > 0 ? min(1, $age_days / $full_days) : 0;
$score = $ratio * $max_score;

return $this->build_metric_result($cfg, 'calculated', $score,
"Subscribed " . round($age_days, 1) . " days ago.",
array('subscribed_at' => $subscribed_at, 'age_days' => round($age_days, 2)));
}

protected function calculate_metric_list_membership($subscriber, $cfg) {
$max_score = (int) $cfg['max_score'];
$full_count = (int) $cfg['config']['full_score_list_count'];

$table = $this->config['tables']['subscriber_lists'];

$count = (int) $this->wpdb->get_var($this->wpdb->prepare(
"SELECT COUNT(*) FROM {$table} WHERE subscriber_id = %d",
(int) $subscriber['id']
));

if ($this->wpdb->last_error) {
return $this->build_metric_result($cfg, 'failed', 0, 'Database query failed.', array());
}

$ratio = $full_count > 0 ? min(1, $count / $full_count) : 0;
$score = $ratio * $max_score;

return $this->build_metric_result($cfg, 'calculated', $score,
"{$count} list memberships.",
array('list_count' => $count));
}

protected function calculate_metric_tag_engagement($subscriber, $cfg) {
$max_score = (int) $cfg['max_score'];
$full_count = (int) $cfg['config']['full_score_tag_count'];

$table = $this->config['tables']['subscriber_tags'];

$count = (int) $this->wpdb->get_var($this->wpdb->prepare(
"SELECT COUNT(*) FROM {$table} WHERE subscriber_id = %d",
(int) $subscriber['id']
));

if ($this->wpdb->last_error) {
return $this->build_metric_result($cfg, 'failed', 0, 'Database query failed.', array());
}

$ratio = $full_count > 0 ? min(1, $count / $full_count) : 0;
$score = $ratio * $max_score;

return $this->build_metric_result($cfg, 'calculated', $score,
"{$count} tags assigned.",
array('tag_count' => $count));
}

protected function calculate_metric_profile_completeness($subscriber, $cfg) {
$max_score = (int) $cfg['max_score'];
$fields = $cfg['config']['fields'];

if (!is_array($fields) || empty($fields)) {
return $this->build_metric_result($cfg, 'skipped', 0, 'No fields configured.', array());
}

$filled = 0;
foreach ($fields as $field) {
$value = isset($subscriber[$field]) ? $subscriber[$field] : null;
if ($value !== null && $value !== '' && $value !== '0') {
$filled++;
}
}

$ratio = count($fields) > 0 ? ($filled / count($fields)) : 0;
$score = $ratio * $max_score;

return $this->build_metric_result($cfg, 'calculated', $score,
"{$filled}/" . count($fields) . " profile fields filled.",
array('filled' => $filled, 'total' => count($fields)));
}

protected function calculate_metric_bounce_penalty($subscriber, $cfg) {
$max_score = (int) $cfg['max_score'];
$penalty = (int) $cfg['config']['penalty_per_bounce'];
$time_window = (int) $cfg['config']['time_window_days'];

$table = $this->config['tables']['analytics'];
$since = gmdate('Y-m-d H:i:s', time() - ($time_window * DAY_IN_SECONDS));

$count = (int) $this->wpdb->get_var($this->wpdb->prepare(
"SELECT COUNT(*) FROM {$table}
WHERE subscriber_id = %d
AND event_timestamp >= %s
AND event_type = %s
AND bounce_type = %s",
(int) $subscriber['id'],
$since,
'bounced',
'hard_bounce'
));

if ($this->wpdb->last_error) {
return $this->build_metric_result($cfg, 'failed', 0, 'Database query failed.', array());
}

$score = max(0, $max_score - ($count * $penalty));

return $this->build_metric_result($cfg, 'calculated', $score,
"{$count} hard bounces in {$time_window} days.",
array('hard_bounces' => $count, 'penalty_per_bounce' => $penalty));
}

protected function calculate_metric_sequence_progress($subscriber, $cfg) {
$max_score = (int) $cfg['max_score'];

$table = $this->config['tables']['sequence_tracker'];

$avg = $this->wpdb->get_var($this->wpdb->prepare(
"SELECT AVG(progress) FROM {$table}
WHERE subscriber_id = %d
AND status = %s",
(int) $subscriber['id'],
'active'
));

if ($this->wpdb->last_error) {
return $this->build_metric_result($cfg, 'failed', 0, 'Database query failed.', array());
}

if ($avg === null) {
return $this->build_metric_result($cfg, 'skipped', 0,
'No active sequences for subscriber.',
array('avg_progress' => null));
}

$avg = (float) $avg;
$score = ($avg / 100) * $max_score;

return $this->build_metric_result($cfg, 'calculated', $score,
"Average sequence progress: " . round($avg, 2) . "%",
array('avg_progress' => round($avg, 2)));
}

protected function build_metric_result($cfg, $status, $score, $reason = '', $details = array()) {
return array(
'status' => $status,
'score' => (float) $score,
'max_score' => (int) $cfg['max_score'],
'metric_key' => '',
'metric_name' => $cfg['name'],
'reason' => $reason,
'details' => is_array($details) ? $details : array(),
'execution_time' => 0,
'error' => null,
);
}

protected function build_failure_result($identifier, $error_message, $start_time) {
return array(
'success' => false,
'subscriber_id' => is_numeric($identifier) ? (int) $identifier : null,
'subscriber_email' => is_string($identifier) ? $identifier : null,
'identifier' => $identifier,
'score' => 0,
'previous_score' => 0,
'score_changed' => false,
'calculated_at' => current_time('mysql'),
'metrics_processed' => 0,
'metrics_skipped' => 0,
'metrics_failed' => 0,
'metrics_disabled' => 0,
'metric_breakdown' => array(),
'total_possible_score' => $this->get_total_possible_score(),
'total_calculated_score' => 0,
'execution_time' => round(microtime(true) - $start_time, 5),
'score_version' => $this->config['general']['score_version'],
'persisted' => false,
'persist_error' => null,
'warnings' => array(),
'errors' => array($error_message),
);
}

protected function build_bulk_result($overrides = array()) {
$defaults = array(
'success' => true,
'mode' => 'unknown',
'total_found' => 0,
'processed' => 0,
'successful' => 0,
'failed' => 0,
'skipped' => 0,
'batches_processed' => 0,
'batch_size' => 0,
'metric_failures' => 0,
'db_errors' => 0,
'details' => null,
'failed_subscribers' => array(),
'started_at' => 0,
'completed_at' => 0,
'execution_time' => 0,
'average_time_per_subscriber' => 0,
);
return array_merge($defaults, $overrides);
}

protected function log_activity_for_single_subscriber($result, $start_time) {
$data = array(
'activity_type' => 'system_event',
'activity_action' => 'crm_score_calculated',
'activity_actor' => 'system',
'activity_subscriber_id' => !empty($result['subscriber_id']) ? (int) $result['subscriber_id'] : null,
'activity_campaign_id' => null,
'activity_details' => sprintf(
'CRM score calculated: %d (previous: %d, changed: %s)',
$result['score'],
$result['previous_score'],
$result['score_changed'] ? 'yes' : 'no'
),
'activity_severity' => $result['success'] ? 'info' : 'warning',
'activity_metadata' => wp_json_encode(array(
'score' => $result['score'],
'previous_score' => $result['previous_score'],
'score_changed' => $result['score_changed'],
'metrics_processed' => $result['metrics_processed'],
'metrics_skipped' => $result['metrics_skipped'],
'metrics_failed' => $result['metrics_failed'],
'metrics_disabled' => $result['metrics_disabled'],
'execution_time' => $result['execution_time'],
'score_version' => $result['score_version'],
'persisted' => !empty($result['persisted']),
)),
'activity_timestamp' => current_time('mysql'),
'created_at' => current_time('mysql'),
'event_id' => null,
'correlation_id' => $this->generate_correlation_id(),
'activity_source' => 'internal',
'activity_status' => $result['success'] ? 'completed' : 'failed',
'entity_type' => 'subscriber',
'entity_id' => !empty($result['subscriber_id']) ? (int) $result['subscriber_id'] : null,
'parent_activity_id' => null,
'activity_context' => wp_json_encode(array(
'engine' => 'CCSP_Mailer_CRM_Score',
'score_version' => $result['score_version'],
)),
'activity_user_id' => null,
'request_id' => $this->generate_request_id(),
'execution_time_ms' => (int) round((microtime(true) - $start_time) * 1000),
'queue_id' => null,
'exception_class' => null,
);

ccsp_crm_log_activity($data);
}

protected function log_activity_for_bulk_run($stats, $start_time) {
$data = array(
'activity_type' => 'system_event',
'activity_action' => 'crm_score_bulk_run',
'activity_actor' => 'system',
'activity_subscriber_id' => null,
'activity_campaign_id' => null,
'activity_details' => sprintf(
'CRM bulk run (%s): %d processed, %d successful, %d failed, %d skipped.',
$stats['mode'],
$stats['processed'],
$stats['successful'],
$stats['failed'],
$stats['skipped']
),
'activity_severity' => $stats['success'] ? 'success' : 'warning',
'activity_metadata' => wp_json_encode(array(
'mode' => $stats['mode'],
'total_found' => $stats['total_found'],
'processed' => $stats['processed'],
'successful' => $stats['successful'],
'failed' => $stats['failed'],
'skipped' => $stats['skipped'],
'batches_processed' => $stats['batches_processed'],
'batch_size' => $stats['batch_size'],
'metric_failures' => $stats['metric_failures'],
'db_errors' => $stats['db_errors'],
'execution_time' => $stats['execution_time'],
'average_time_per_subscriber'=> $stats['average_time_per_subscriber'],
)),
'activity_timestamp' => current_time('mysql'),
'created_at' => current_time('mysql'),
'event_id' => null,
'correlation_id' => $this->generate_correlation_id(),
'activity_source' => 'internal',
'activity_status' => $stats['success'] ? 'completed' : 'failed',
'entity_type' => 'subscriber',
'entity_id' => null,
'parent_activity_id' => null,
'activity_context' => wp_json_encode(array(
'engine' => 'CCSP_Mailer_CRM_Score',
'bulk' => true,
)),
'activity_user_id' => null,
'request_id' => $this->generate_request_id(),
'execution_time_ms' => (int) round((microtime(true) - $start_time) * 1000),
'queue_id' => null,
'exception_class' => null,
);

ccsp_crm_log_activity($data);
}

protected function log_activity_for_batch($stats, $batch_execution_time, $batch_size) {
$data = array(
'activity_type' => 'system_event',
'activity_action' => 'crm_score_bulk_batch',
'activity_actor' => 'system',
'activity_subscriber_id' => null,
'activity_campaign_id' => null,
'activity_details' => sprintf(
'CRM batch %d: %d subscribers, cumulative processed %d, successful %d, failed %d.',
$stats['batches_processed'],
$batch_size,
$stats['processed'],
$stats['successful'],
$stats['failed']
),
'activity_severity' => 'info',
'activity_metadata' => wp_json_encode(array(
'batch_number' => $stats['batches_processed'],
'batch_size' => $batch_size,
'batch_time' => $batch_execution_time,
'cumulative_processed' => $stats['processed'],
'cumulative_successful' => $stats['successful'],
'cumulative_failed' => $stats['failed'],
'metric_failures' => $stats['metric_failures'],
'db_errors' => $stats['db_errors'],
)),
'activity_timestamp' => current_time('mysql'),
'created_at' => current_time('mysql'),
'event_id' => null,
'correlation_id' => $this->generate_correlation_id(),
'activity_source' => 'internal',
'activity_status' => 'completed',
'entity_type' => 'subscriber',
'entity_id' => null,
'parent_activity_id' => null,
'activity_context' => wp_json_encode(array(
'engine' => 'CCSP_Mailer_CRM_Score',
'bulk_batch' => true,
'batch_index' => $stats['batches_processed'],
)),
'activity_user_id' => null,
'request_id' => $this->generate_request_id(),
'execution_time_ms' => (int) round($batch_execution_time * 1000),
'queue_id' => null,
'exception_class' => null,
);

ccsp_crm_log_activity($data);
}

protected function generate_correlation_id() {
return 'ccsp_crm_' . wp_generate_password(16, false);
}

protected function generate_request_id() {
return 'req_' . wp_generate_password(12, false);
}

protected function acquire_lock() {
$existing = get_transient($this->lock_key);
if (!empty($existing)) {
return false;
}
$token = time() . '_' . wp_generate_password(8, false);
set_transient($this->lock_key, $token, (int) $this->config['bulk']['lock_timeout']);
return true;
}

protected function release_lock() {
delete_transient($this->lock_key);
}
}
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter