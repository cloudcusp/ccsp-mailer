<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Activity_Logger {

public static function log_activity($activity_action, $entity_id = 0, $options = array()) {
try {
$defaults = array(
'entity_type' => self::infer_entity_type($activity_action),
'actor' => null,
'description' => '',
'metadata' => array(),
'severity' => null,
'status' => null,
'correlation_id' => null,
'parent_activity_id' => null,
'context' => array(),
'subscriber_id' => null,
'campaign_id' => null,
'source' => null,
);

$options = wp_parse_args($options, $defaults);

if (class_exists('CCSP_Event_Manager')) {
return self::log_via_event_bus($activity_action, $entity_id, $options);
}

return self::log_directly_to_db($activity_action, $entity_id, $options);

} catch (Exception $e) {
ccsp_log('[Activity Logger Error] ' . $e->getMessage(), array(), 'error');
return false;
}
}

private static function log_via_event_bus($activity_action, $entity_id, $options) {
try {
$event = new CCSP_Event($activity_action, $entity_id);

if (!empty($options['entity_type'])) {
$event->set_entity($options['entity_type'], $entity_id);
}

$event->context = array_merge($event->context, $options['context']);
$event->context['description'] = $options['description'];
$event->context['actor'] = $options['actor'];
$event->context['severity'] = $options['severity'];
$event->context['status'] = $options['status'];

if ($options['subscriber_id']) {
$event->context['subscriber_id'] = $options['subscriber_id'];
}
if ($options['campaign_id']) {
$event->context['campaign_id'] = $options['campaign_id'];
}

if ($options['correlation_id']) {
$event->correlation_id = $options['correlation_id'];
}

$manager = CCSP_Event_Manager::get_instance();
$result = $manager->dispatch($event);

return isset($result['activity_id']) ? $result['activity_id'] : true;

} catch (Exception $e) {
ccsp_log('[Activity Logger Event Bus Error] ' . $e->getMessage(), array(), 'error');
return false;
}
}

private static function log_directly_to_db($activity_action, $entity_id, $options) {
try {
$db = new CCSP_Mailer_Database();

$data = array(
'activity_type' => self::infer_activity_type($activity_action),
'activity_action' => $activity_action,
'activity_actor' => $options['actor'] ?: self::get_current_actor(),
'entity_type' => $options['entity_type'],
'entity_id' => $entity_id,
'activity_subscriber_id' => $options['subscriber_id'] ?: null,
'activity_campaign_id' => $options['campaign_id'] ?: null,
'activity_details' => $options['description'],
'activity_severity' => $options['severity'] ?: self::infer_severity($activity_action),
'activity_metadata' => !empty($options['metadata']) ? json_encode($options['metadata']) : null,
'activity_timestamp' => current_time('mysql'),
'created_at' => current_time('mysql'),
'correlation_id' => $options['correlation_id'],
'parent_activity_id' => $options['parent_activity_id'],
'activity_source' => $options['source'] ?: self::detect_source(),
'activity_status' => $options['status'] ?: self::infer_status($activity_action),
'activity_context' => !empty($options['context']) ? json_encode($options['context']) : null,
'activity_user_id' => get_current_user_id() ?: null,
);

return $db->insert_activity_log_new($data);

} catch (Exception $e) {
ccsp_log('[Activity Logger DB Error] ' . $e->getMessage(), array(), 'error');
return false;
}
}

public static function get_activities_by_correlation($correlation_id, $limit = 100) {
try {
$db = new CCSP_Mailer_Database();
$wpdb = $db->get_wpdb();

return $wpdb->get_results($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_activity_log
WHERE correlation_id = %s
ORDER BY created_at ASC
LIMIT %d",
$correlation_id,
$limit
));
} catch (Exception $e) {
ccsp_log('[Get Activities Error] ' . $e->getMessage(), array(), 'error');
return array();
}
}

public static function get_child_activities($parent_activity_id) {
try {
$db = new CCSP_Mailer_Database();
$wpdb = $db->get_wpdb();

return $wpdb->get_results($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_activity_log
WHERE parent_activity_id = %d
ORDER BY created_at ASC",
$parent_activity_id
));
} catch (Exception $e) {
ccsp_log('[Get Child Activities Error] ' . $e->getMessage(), array(), 'error');
return array();
}
}

public static function get_activities_by_entity($entity_type, $entity_id, $limit = 50) {
try {
$db = new CCSP_Mailer_Database();
$wpdb = $db->get_wpdb();

return $wpdb->get_results($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_activity_log
WHERE entity_type = %s AND entity_id = %d
ORDER BY created_at DESC
LIMIT %d",
$entity_type,
$entity_id,
$limit
));
} catch (Exception $e) {
ccsp_log('[Get Entity Activities Error] ' . $e->getMessage(), array(), 'error');
return array();
}
}

private static function infer_entity_type($action) {
if (strpos($action, 'subscriber') !== false) return 'subscriber';
if (strpos($action, 'campaign') !== false) return 'campaign';
if (strpos($action, 'email') !== false) return 'email';
if (strpos($action, 'automation') !== false) return 'automation';
if (strpos($action, 'webhook') !== false) return 'webhook';
if (strpos($action, 'queue') !== false) return 'queue_job';
if (strpos($action, 'integration') !== false) return 'integration';
return 'unknown';
}

private static function infer_activity_type($action) {
if (strpos($action, 'subscriber') !== false) return 'subscriber_action';
if (strpos($action, 'campaign') !== false) return 'campaign_action';
if (strpos($action, 'email') !== false) return 'email_event';
if (strpos($action, 'webhook') !== false) return 'webhook_event';
if (strpos($action, 'automation') !== false) return 'automation_event';
if (strpos($action, 'queue') !== false) return 'queue_event';
return 'system_event';
}

private static function infer_severity($action) {
if (strpos($action, 'error') !== false || strpos($action, 'failed') !== false) return 'error';
if (strpos($action, 'warning') !== false) return 'warning';
if (strpos($action, 'created') !== false || strpos($action, 'completed') !== false) return 'success';
return 'info';
}

private static function infer_status($action) {
if (strpos($action, 'failed') !== false || strpos($action, 'error') !== false) return 'failed';
if (strpos($action, 'queued') !== false) return 'queued';
if (strpos($action, 'processing') !== false || strpos($action, 'started') !== false) return 'processing';
return 'completed';
}

private static function get_current_actor() {
$user_id = get_current_user_id();
if ($user_id) {
$user = get_user_by('ID', $user_id);
return 'user:' . ($user ? $user->user_login : 'unknown');
}
return 'system';
}

private static function detect_source() {
if (defined('DOING_CRON') && DOING_CRON) return 'cron';
if (defined('REST_REQUEST') && REST_REQUEST) return 'api';
if (is_admin()) return 'admin';
if (defined('DOING_AJAX') && DOING_AJAX) return 'ajax';
return 'frontend';
}
}

if (!function_exists('ccsp_log_activity')) {
function ccsp_log_activity() {
$args = func_get_args();

if (count($args) >= 3 && is_numeric($args[0]) && is_numeric($args[1])) {

return CCSP_Activity_Logger::log_activity(
$args[3] ?? 'unknown_action',
$args[1] ?? 0,
array(
'subscriber_id' => $args[0] ?? null,
'campaign_id' => $args[1] ?? null,
'actor' => $args[2] ?? null,
'description' => $args[4] ?? '',
'metadata' => $args[5] ?? array(),
'activity_type' => $args[6] ?? 'system_event',
'severity' => $args[7] ?? 'info',
)
);
} else if (count($args) >= 2 && is_string($args[0])) {

return CCSP_Activity_Logger::log_activity(
$args[0],
$args[1] ?? 0,
$args[2] ?? array()
);
} else {

$data = $args[0] ?? array();
if (is_array($data)) {
return CCSP_Activity_Logger::log_activity(
$data['action'] ?? 'unknown_action',
$data['entity_id'] ?? ($data['campaign_id'] ?? 0),
$data
);
}
}

return false;
}
}