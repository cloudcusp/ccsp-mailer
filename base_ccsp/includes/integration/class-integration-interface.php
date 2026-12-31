<?php

if (!defined('ABSPATH')) {
exit;
}

if (!function_exists('cpis_log')) {

function cpis_log($message, $context = array(), $level = 'info') {
$safe_message = is_string($message) ? $message : '[cpis_log] non-string';
$safe_context = is_array($context) ? $context : array();
$line = '[CCSP_INTEGRATION][' . strtoupper($level) . '] ' . $safe_message;
if (!empty($safe_context)) {
$json = function_exists('wp_json_encode') ? wp_json_encode($safe_context) : json_encode($safe_context);
if (false !== $json) {
if (strlen($json) > 2000) {
$json = substr($json, 0, 2000) . '...[truncated]';
}
$line .= ' | context: ' . $json;
}
}

if (function_exists('error_log')) {
;
}

if (function_exists('ccsp_log')) {
try {
call_user_func('ccsp_log', $safe_message, $safe_context, $level);
} catch (\Throwable $e) {
if (function_exists('error_log')) {
;
}
}
}
}
}

if (!function_exists('cpis_log_success')) {

function cpis_log_success($message, $context = array()) {
cpis_log($message, $context, 'success');
}
}

if (!function_exists('cpis_log_error')) {

function cpis_log_error($message, $context = array()) {
cpis_log($message, $context, 'error');
}
}

if (!function_exists('cpis_log_warning')) {

function cpis_log_warning($message, $context = array()) {
cpis_log($message, $context, 'warning');
}
}

if (!function_exists('cpis_log_debug')) {

function cpis_log_debug($message, $context = array()) {
cpis_log($message, $context, 'debug');
}
}

if (!function_exists('cpis_log_activity')) {

function cpis_log_activity($data = array()) {
global $wpdb;

if (!is_array($data)) {
$data = array();
}

$defaults = array(
'activity_type' => 'integration',
'activity_action' => '',
'activity_actor' => 'ccsp_integration_handler',
'activity_subscriber_id' => null,
'activity_campaign_id' => null,
'activity_details' => '',
'activity_severity' => 'info',
'activity_metadata' => null,
'activity_timestamp' => current_time('mysql'),
'created_at' => current_time('mysql'),
'event_id' => null,
'correlation_id' => '',
'activity_source' => 'ccsp_integration',
'activity_status' => null,
'entity_type' => 'integration',
'entity_id' => null,
'parent_activity_id' => null,
'activity_context' => null,
'activity_user_id' => function_exists('get_current_user_id') ? get_current_user_id() : 0,
'request_id' => '',
'execution_time_ms' => 0,
'queue_id' => null,
'exception_class' => null,
);

$data = wp_parse_args($data, $defaults);

try {

if (function_exists('ccsp_insert_activity_log_new')) {
$result = call_user_func('ccsp_insert_activity_log_new', $data);
if (false !== $result) {
return $result;
}
}

if (class_exists('CCSP_Mailer_Database')) {
if (method_exists('CCSP_Mailer_Database', 'instance')) {
$inst = call_user_func(array('CCSP_Mailer_Database', 'instance'));
$result = call_user_func(array($inst, 'insert_activity_log_new'), $data);
} else {
$db = new \CCSP_Mailer_Database();
if (method_exists($db, 'insert_activity_log_new')) {
$result = $db->insert_activity_log_new($data);
} else {
$result = false;
}
}
if (false !== $result) {
return $result;
}
}

if (!($wpdb instanceof \wpdb)) {
return false;
}
$table = $wpdb->prefix . 'ccspmailer_activity_log';

static $table_missing_warned = false;
$table_exists = $wpdb->get_var(
$wpdb->prepare("SHOW TABLES LIKE %s", $table)
);
if ($table_exists !== $table) {
if (!$table_missing_warned) {
$table_missing_warned = true;
cpis_log_warning('Activity log table not found — integration activity entries are being skipped. Ensure the table exists or map a logger.', array('table' => $table));
}
return false;
}

$result = $wpdb->insert(
$table,
array(
'activity_type' => $data['activity_type'],
'activity_action' => $data['activity_action'],
'activity_actor' => $data['activity_actor'],
'activity_subscriber_id' => $data['activity_subscriber_id'] ? intval($data['activity_subscriber_id']) : null,
'activity_campaign_id' => $data['activity_campaign_id'] ? intval($data['activity_campaign_id']) : null,
'activity_details' => $data['activity_details'],
'activity_severity' => $data['activity_severity'],
'activity_metadata' => !empty($data['activity_metadata']) ? sanitize_text_field($data['activity_metadata']) : null,
'activity_timestamp' => $data['activity_timestamp'],
'created_at' => $data['created_at'],
'event_id' => $data['event_id'],
'correlation_id' => $data['correlation_id'],
'activity_source' => $data['activity_source'],
'activity_status' => $data['activity_status'],
'entity_type' => $data['entity_type'],
'entity_id' => $data['entity_id'] ? intval($data['entity_id']) : null,
'parent_activity_id' => $data['parent_activity_id'] ? intval($data['parent_activity_id']) : null,
'activity_context' => !empty($data['activity_context']) ? sanitize_text_field($data['activity_context']) : null,
'activity_user_id' => $data['activity_user_id'] ? intval($data['activity_user_id']) : null,
'request_id' => $data['request_id'],
'execution_time_ms' => $data['execution_time_ms'] ? intval($data['execution_time_ms']) : null,
'queue_id' => $data['queue_id'] ? intval($data['queue_id']) : null,
'exception_class' => $data['exception_class'],
),
array(
'%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s',
'%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%d', '%s',
'%d', '%d', '%s',
)
);

if (!$result) {
cpis_log_error('Integration activity log DB insert failed: ' . $wpdb->last_error, array('activity_action' => $data['activity_action']));
return false;
}

return (int) $wpdb->insert_id;

} catch (\Throwable $e) {
cpis_log_error('Integration activity log call failed: ' . $e->getMessage(), array('exception' => get_class($e)));
return false;
}
}
}

if (!interface_exists('CCSP_Integration_Interface')) {

interface CCSP_Integration_Interface
{

public function get_id();

public function get_name();

public function get_description();

public function get_version();

public function get_category();

public function is_installed();

public function is_compatible();

public function get_plugin_version();

public function get_required_version();

public function register_hooks();

public function unregister_hooks();

public function get_supported_events();

public function get_default_field_mappings();

public function get_source_fields();

public function get_settings_schema();

public function get_default_settings();

public function normalize_event($event_name, $source_data);

public function get_icon();

public function get_logo_url();

public function get_color();

public function get_author();

public function get_documentation_url();

public function get_eligibility_reason();

public function supports_form_discovery();

public function get_forms();

public function get_form_fields($form_id);

public function get_status();
}
}