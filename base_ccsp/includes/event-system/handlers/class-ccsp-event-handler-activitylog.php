<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Event_Handler_Activity_Log extends CCSP_Event_Handler {

private $db = null;

private $activity_stack = array();

private $execution_context = array();

private $event_mappings = array();

protected function init() {
$this->subscribed_events = array('*');
$this->priority = 100;
$this->fail_safe = true;
$this->init_event_mappings();
}

private function init_event_mappings() {
$this->event_mappings = array(

'subscriber_created' => array(
'activity_type' => 'subscriber_action',
'activity_action' => 'subscriber_created',
'entity_type' => 'subscriber',
'activity_source' => 'system',
'activity_status' => 'completed',
'severity' => 'success',
),
'subscriber_updated' => array(
'activity_type' => 'subscriber_action',
'activity_action' => 'subscriber_updated',
'entity_type' => 'subscriber',
'activity_source' => 'system',
'activity_status' => 'completed',
'severity' => 'info',
),
'subscriber_deleted' => array(
'activity_type' => 'subscriber_action',
'activity_action' => 'subscriber_deleted',
'entity_type' => 'subscriber',
'activity_source' => 'system',
'activity_status' => 'completed',
'severity' => 'warning',
),
'subscriber_subscribed' => array(
'activity_type' => 'subscriber_action',
'activity_action' => 'subscriber_subscribed',
'entity_type' => 'subscriber',
'activity_source' => 'frontend',
'activity_status' => 'completed',
'severity' => 'success',
),
'subscriber_unsubscribed' => array(
'activity_type' => 'subscriber_action',
'activity_action' => 'subscriber_unsubscribed',
'entity_type' => 'subscriber',
'activity_source' => 'frontend',
'activity_status' => 'completed',
'severity' => 'info',
),
'subscriber_confirmed' => array(
'activity_type' => 'subscriber_action',
'activity_action' => 'subscriber_confirmed',
'entity_type' => 'subscriber',
'activity_source' => 'frontend',
'activity_status' => 'completed',
'severity' => 'success',
),

'campaign_created' => array(
'activity_type' => 'campaign_action',
'activity_action' => 'campaign_created',
'entity_type' => 'campaign',
'activity_source' => 'admin',
'activity_status' => 'completed',
'severity' => 'success',
),
'campaign_started' => array(
'activity_type' => 'campaign_action',
'activity_action' => 'campaign_started',
'entity_type' => 'campaign',
'activity_source' => 'admin',
'activity_status' => 'processing',
'severity' => 'info',
),
'campaign_paused' => array(
'activity_type' => 'campaign_action',
'activity_action' => 'campaign_paused',
'entity_type' => 'campaign',
'activity_source' => 'admin',
'activity_status' => 'completed',
'severity' => 'info',
),
'campaign_completed' => array(
'activity_type' => 'campaign_action',
'activity_action' => 'campaign_completed',
'entity_type' => 'campaign',
'activity_source' => 'cron',
'activity_status' => 'completed',
'severity' => 'success',
),

'email_sent' => array(
'activity_type' => 'email_event',
'activity_action' => 'email_sent',
'entity_type' => 'email',
'activity_source' => 'cron',
'activity_status' => 'completed',
'severity' => 'success',
),
'email_opened' => array(
'activity_type' => 'email_event',
'activity_action' => 'email_opened',
'entity_type' => 'email',
'activity_source' => 'tracking',
'activity_status' => 'completed',
'severity' => 'info',
),
'email_clicked' => array(
'activity_type' => 'email_event',
'activity_action' => 'email_clicked',
'entity_type' => 'email',
'activity_source' => 'tracking',
'activity_status' => 'completed',
'severity' => 'info',
),
'email_bounced' => array(
'activity_type' => 'email_event',
'activity_action' => 'email_bounced',
'entity_type' => 'email',
'activity_source' => 'webhook',
'activity_status' => 'completed',
'severity' => 'warning',
),
'email_complained' => array(
'activity_type' => 'email_event',
'activity_action' => 'email_complained',
'entity_type' => 'email',
'activity_source' => 'webhook',
'activity_status' => 'completed',
'severity' => 'error',
),
'email_failed' => array(
'activity_type' => 'email_event',
'activity_action' => 'email_failed',
'entity_type' => 'email',
'activity_source' => 'system',
'activity_status' => 'failed',
'severity' => 'error',
),

'automation_started' => array(
'activity_type' => 'automation_event',
'activity_action' => 'automation_started',
'entity_type' => 'automation',
'activity_source' => 'trigger',
'activity_status' => 'processing',
'severity' => 'info',
),
'automation_completed' => array(
'activity_type' => 'automation_event',
'activity_action' => 'automation_completed',
'entity_type' => 'automation',
'activity_source' => 'system',
'activity_status' => 'completed',
'severity' => 'success',
),
'automation_failed' => array(
'activity_type' => 'automation_event',
'activity_action' => 'automation_failed',
'entity_type' => 'automation',
'activity_source' => 'system',
'activity_status' => 'failed',
'severity' => 'error',
),

'incoming_webhook_received' => array(
'activity_type' => 'webhook_event',
'activity_action' => 'incoming_webhook_received',
'entity_type' => 'webhook',
'activity_source' => 'incoming_webhook',
'activity_status' => 'queued',
'severity' => 'info',
),
'incoming_webhook_processed' => array(
'activity_type' => 'webhook_event',
'activity_action' => 'incoming_webhook_processed',
'entity_type' => 'webhook',
'activity_source' => 'incoming_webhook',
'activity_status' => 'completed',
'severity' => 'success',
),
'outgoing_webhook_sent' => array(
'activity_type' => 'webhook_event',
'activity_action' => 'outgoing_webhook_sent',
'entity_type' => 'webhook',
'activity_source' => 'outgoing_webhook',
'activity_status' => 'completed',
'severity' => 'success',
),
'webhook_failed' => array(
'activity_type' => 'webhook_event',
'activity_action' => 'webhook_failed',
'entity_type' => 'webhook',
'activity_source' => 'webhook',
'activity_status' => 'failed',
'severity' => 'error',
),

'queue_job_queued' => array(
'activity_type' => 'queue_event',
'activity_action' => 'queue_job_queued',
'entity_type' => 'queue_job',
'activity_source' => 'system',
'activity_status' => 'queued',
'severity' => 'info',
),
'queue_job_processing' => array(
'activity_type' => 'queue_event',
'activity_action' => 'queue_job_processing',
'entity_type' => 'queue_job',
'activity_source' => 'cron',
'activity_status' => 'processing',
'severity' => 'info',
),
'queue_job_completed' => array(
'activity_type' => 'queue_event',
'activity_action' => 'queue_job_completed',
'entity_type' => 'queue_job',
'activity_source' => 'cron',
'activity_status' => 'completed',
'severity' => 'success',
),
'queue_job_failed' => array(
'activity_type' => 'queue_event',
'activity_action' => 'queue_job_failed',
'entity_type' => 'queue_job',
'activity_source' => 'cron',
'activity_status' => 'failed',
'severity' => 'error',
),

'integration_connected' => array(
'activity_type' => 'integration_event',
'activity_action' => 'integration_connected',
'entity_type' => 'integration',
'activity_source' => 'admin',
'activity_status' => 'completed',
'severity' => 'success',
),
'integration_disconnected' => array(
'activity_type' => 'integration_event',
'activity_action' => 'integration_disconnected',
'entity_type' => 'integration',
'activity_source' => 'admin',
'activity_status' => 'completed',
'severity' => 'info',
),
'integration_sync' => array(
'activity_type' => 'integration_event',
'activity_action' => 'integration_sync',
'entity_type' => 'integration',
'activity_source' => 'cron',
'activity_status' => 'processing',
'severity' => 'info',
),
'integration_error' => array(
'activity_type' => 'integration_event',
'activity_action' => 'integration_error',
'entity_type' => 'integration',
'activity_source' => 'system',
'activity_status' => 'failed',
'severity' => 'error',
),

'exception_occurred' => array(
'activity_type' => 'exception_event',
'activity_action' => 'exception_occurred',
'entity_type' => 'exception',
'activity_source' => 'system',
'activity_status' => 'failed',
'severity' => 'error',
),
'validation_failed' => array(
'activity_type' => 'exception_event',
'activity_action' => 'validation_failed',
'entity_type' => 'validation',
'activity_source' => 'system',
'activity_status' => 'failed',
'severity' => 'warning',
),
'retry_scheduled' => array(
'activity_type' => 'exception_event',
'activity_action' => 'retry_scheduled',
'entity_type' => 'queue_job',
'activity_source' => 'system',
'activity_status' => 'queued',
'severity' => 'warning',
),
);
}

public function handle(CCSP_Event $event) {
try {

if ($event->event_type === 'infrastructure') {
$this->log('Infrastructure event - skipping activity logging to prevent recursion', array(
'event' => $event->name,
), 'debug');
return true;
}

if ($event->is_handler_suppressed('activity_log')) {
$this->log('Activity logging suppressed for this event', array(
'event' => $event->name,
), 'debug');
return true;
}

$start_time = microtime(true);

$this->log('[Activity Log] Processing event: ' . $event->name, array(
'correlation_id' => $event->correlation_id,
'entity' => $event->entity_type . ':' . $event->entity_id,
), 'debug');

$activity_data = $this->event_to_activity($event);

$activity_id = $this->log_activity_to_db($activity_data);

if (!$activity_id) {
$this->log('[Activity Log] Failed to insert activity for event: ' . $event->name, array(
'correlation_id' => $event->correlation_id,
), 'error');
return false;
}

$this->update_activity_stack($activity_id, $activity_data);

$execution_time = round((microtime(true) - $start_time) * 1000, 2);

$this->log('[Activity Log] Activity logged successfully', array(
'activity_id' => $activity_id,
'event_name' => $event->name,
'execution_time_ms' => $execution_time,
'correlation_id' => $event->correlation_id,
), 'debug');

return true;

} catch (Exception $e) {

$this->log('[Activity Log] Exception caught', array(
'error' => $e->getMessage(),
'event' => $event->name,
'trace' => $e->getTraceAsString(),
), 'error');

return false;
}
}

private function event_to_activity(CCSP_Event $event) {

$mapping = $this->event_mappings[$event->name] ?? $this->get_default_mapping($event);

$entity_data = $this->extract_entity_data($event);

$activity_data = array(

'activity_type' => $mapping['activity_type'] ?? 'system_event',
'activity_action' => $mapping['activity_action'] ?? $event->name,
'activity_actor' => $this->get_actor_name($event),
'activity_details' => $this->build_human_readable_description($event, $mapping),
'activity_severity' => $mapping['severity'] ?? $this->infer_severity($event),
'activity_timestamp' => $event->timestamp,
'created_at' => current_time('mysql'),

'event_id' => $event->name . ':' . uniqid(),
'correlation_id' => $event->correlation_id,
'parent_activity_id' => $this->get_current_parent_activity_id(),
'request_id' => $this->get_request_id($event),

'entity_type' => $entity_data['entity_type'],
'entity_id' => $entity_data['entity_id'],
'activity_subscriber_id' => $entity_data['subscriber_id'] ?? null,
'activity_campaign_id' => $entity_data['campaign_id'] ?? null,

'activity_source' => $mapping['activity_source'] ?? $event->source,
'activity_status' => $mapping['activity_status'] ?? $this->infer_status($event),

'activity_metadata' => $this->build_metadata($event),
'activity_context' => $this->build_execution_context($event),

'activity_user_id' => $event->triggered_by_user_id,

'queue_id' => $this->extract_queue_id($event),
'execution_time_ms' => $this->extract_execution_time($event),
'exception_class' => $this->extract_exception_class($event),
);

return $activity_data;
}

private function extract_entity_data(CCSP_Event $event) {
$entity_data = array(
'entity_type' => $event->entity_type ?: 'unknown',
'entity_id' => $event->entity_id ?: 0,
);

if (isset($event->context['subscriber_id'])) {
$entity_data['subscriber_id'] = intval($event->context['subscriber_id']);
}
if (isset($event->context['campaign_id'])) {
$entity_data['campaign_id'] = intval($event->context['campaign_id']);
}

return $entity_data;
}

private function get_actor_name(CCSP_Event $event) {

if (isset($event->context['actor'])) {
return strval($event->context['actor']);
}

if ($event->triggered_by_user_id > 0) {
$user = get_user_by('ID', $event->triggered_by_user_id);
if ($user) {
return 'user:' . $user->user_login . '(' . $event->triggered_by_user_id . ')';
}
return 'user_id:' . $event->triggered_by_user_id;
}

return $event->source . ':system';
}

private function build_human_readable_description(CCSP_Event $event, $mapping) {
$parts = array();

$action = str_replace('_', ' ', $mapping['activity_action'] ?? $event->name);
$parts[] = ucfirst($action);

if ($event->entity_type && $event->entity_id) {
$parts[] = 'for ' . $event->entity_type . '#' . $event->entity_id;
}

if (isset($event->context['description'])) {
$parts[] = '- ' . $event->context['description'];
}

if (isset($event->context['email'])) {
$parts[] = '(' . $event->context['email'] . ')';
}

if (isset($event->context['old_status']) && isset($event->context['new_status'])) {
$parts[] = '(from ' . $event->context['old_status'] . ' to ' . $event->context['new_status'] . ')';
}

return implode(' ', $parts);
}

private function build_metadata(CCSP_Event $event) {
$metadata = array(
'event_name' => $event->name,
'source' => $event->source,
'timestamp' => $event->timestamp,
'event_metadata' => $event->metadata,
);

foreach ($event->context as $key => $value) {

if (is_array($value) && count($value) > 50) {
$metadata['context_' . $key] = '(large data set - ' . count($value) . ' items)';
} elseif (strlen(json_encode($value)) > 5000) {
$metadata['context_' . $key] = '(large payload)';
} else {
$metadata['context_' . $key] = $value;
}
}

return json_encode($metadata);
}

private function build_execution_context(CCSP_Event $event) {
$context = array(
'event_depth' => count($this->activity_stack) + 1,
'is_nested' => !empty($this->activity_stack),
'event_chain' => $this->get_event_chain($event),

'request_uri' => $this->get_sanitized_request_path(),
'server_time' => current_time('mysql'),
);

if ($event->automation_id) {
$context['automation_id'] = $event->automation_id;
}

if ($event->secondary_entity_type && $event->secondary_entity_id) {
$context['secondary_entity'] = array(
'type' => $event->secondary_entity_type,
'id' => $event->secondary_entity_id,
);
}

$context['memory_usage_mb'] = round(memory_get_usage(true) / 1024 / 1024, 2);

return json_encode($context);
}

private function get_event_chain(CCSP_Event $event) {
$chain = array();

if (!empty($this->activity_stack)) {
$chain['parent_activities'] = array_slice($this->activity_stack, -5);
}

$chain['current_event'] = $event->name;

return $chain;
}

private function infer_severity(CCSP_Event $event) {

if (isset($event->context['exception']) || isset($event->context['error'])) {
return 'error';
}

if (strpos($event->name, 'failed') !== false ||
strpos($event->name, 'error') !== false ||
strpos($event->name, 'bounced') !== false) {
return 'error';
}

if (strpos($event->name, 'warning') !== false ||
strpos($event->name, 'retry') !== false ||
strpos($event->name, 'bounced') !== false ||
strpos($event->name, 'complained') !== false) {
return 'warning';
}

if (strpos($event->name, 'created') !== false ||
strpos($event->name, 'completed') !== false ||
strpos($event->name, 'sent') !== false ||
strpos($event->name, 'confirmed') !== false) {
return 'success';
}

return 'info';
}

private function infer_status(CCSP_Event $event) {
if (isset($event->context['status'])) {
return strval($event->context['status']);
}

if (strpos($event->name, 'started') !== false) {
return 'processing';
}

if (strpos($event->name, 'queued') !== false) {
return 'queued';
}

if (strpos($event->name, 'processing') !== false) {
return 'processing';
}

if (strpos($event->name, 'failed') !== false ||
strpos($event->name, 'error') !== false) {
return 'failed';
}

if (strpos($event->name, 'skipped') !== false) {
return 'skipped';
}

if (strpos($event->name, 'cancelled') !== false) {
return 'cancelled';
}

return 'completed';
}

private function get_request_id(CCSP_Event $event) {

if (
isset($event->context['request_id'])
&& is_scalar($event->context['request_id'])
) {
$request_id = sanitize_text_field(
(string) $event->context['request_id']
);

if ($request_id !== '') {
return substr($request_id, 0, 128);
}
}

if (isset($_SERVER['UNIQUE_ID']) && is_string($_SERVER['UNIQUE_ID'])) {
$request_id = sanitize_text_field(wp_unslash($_SERVER['UNIQUE_ID']));

if ($request_id !== '') {
return substr($request_id, 0, 128);
}
}

if (!isset($GLOBALS['ccsp_request_id'])) {
$GLOBALS['ccsp_request_id'] = wp_generate_uuid4();
}

return $GLOBALS['ccsp_request_id'];
}

private function get_current_parent_activity_id() {
if (empty($this->activity_stack)) {
return null;
}

$last_item = end($this->activity_stack);
return $last_item['id'] ?? null;
}

private function update_activity_stack($activity_id, $activity_data) {

$this->activity_stack[] = array(
'id' => $activity_id,
'event' => $activity_data['activity_action'] ?? 'unknown',
'timestamp' => microtime(true),
);

if (count($this->activity_stack) > 50) {
array_shift($this->activity_stack);
}
}

private function extract_queue_id(CCSP_Event $event) {
return isset($event->context['queue_id']) ? intval($event->context['queue_id']) : null;
}

private function extract_execution_time(CCSP_Event $event) {
if (isset($event->context['execution_time_ms'])) {
return intval($event->context['execution_time_ms']);
}

if (isset($event->context['start_time']) && is_numeric($event->context['start_time'])) {
return round((microtime(true) - $event->context['start_time']) * 1000);
}

return null;
}

private function extract_exception_class(CCSP_Event $event) {
if (isset($event->context['exception_class'])) {
return strval($event->context['exception_class']);
}

if (isset($event->context['exception']) && is_object($event->context['exception'])) {
return get_class($event->context['exception']);
}

return null;
}

private function get_default_mapping(CCSP_Event $event) {
return array(
'activity_type' => 'system_event',
'activity_action' => $event->name,
'entity_type' => $event->entity_type ?: 'unknown',
'activity_source' => $event->source,
'activity_status' => 'completed',
'severity' => 'info',
);
}

private function log_activity_to_db($data) {
try {
$db = $this->get_database();

return $db->insert_activity_log_new($data);

} catch (Exception $e) {
$this->log('[Activity Log DB Error] ' . $e->getMessage(), array(), 'error');
return false;
}
}

private function get_sanitized_request_path() {
if (
!isset($_SERVER['REQUEST_URI'])
|| !is_string($_SERVER['REQUEST_URI'])
) {
return 'n/a';
}

$request_uri = wp_unslash($_SERVER['REQUEST_URI']);
$path = wp_parse_url($request_uri, PHP_URL_PATH);

if (!is_string($path) || $path === '') {
return 'n/a';
}

return substr(sanitize_text_field($path), 0, 512);
}

}