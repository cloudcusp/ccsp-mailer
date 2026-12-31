<?php

if (!defined('ABSPATH')) {
exit;
}
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin database tables and dynamically constructed prepared SQL queries.

if (!class_exists('CCSP_Integration_Processor')) {

class CCSP_Integration_Processor
{

const VERSION = '1.0.0';

const ACTIVITY_SOURCE = 'ccsp_integration_processor';

const ACTIVITY_ACTOR = 'ccsp_integration_processor';

const ACTIVITY_ENTITY_TYPE = 'integration_event';

const MAX_RETRIES = 5;

const BACKOFF_BASE_SECONDS = 30;

const DEDUP_TTL = DAY_IN_SECONDS;

const RECURSION_TTL = 300;

const DEDUP_PREFIX = 'cpis_dedup_';

const RECURSION_PREFIX = 'cpis_recursion_';

const ORIGIN_MARKER = 'cpis';

private $wpdb;

private $correlation_id;

private $started_at;

private $in_flight = array();

private static $activity_logger = null;

private static $contact_handler = null;

private static $automation_dispatcher = null;

private static $background_dispatcher = null;

private static $instance = null;

private function __construct()
{
global $wpdb;
$this->wpdb = $wpdb;
$this->correlation_id = $this->cpis_generate_correlation_id_cpis();
$this->started_at = microtime(true);
}

public static function instance()
{
if (null === self::$instance) {
self::$instance = new self();
}
return self::$instance;
}

public static function set_contact_handler($callback)
{
if (is_callable($callback)) {
self::$contact_handler = $callback;
}
}

public static function set_automation_dispatcher($callback)
{
if (is_callable($callback)) {
self::$automation_dispatcher = $callback;
}
}

public static function set_background_dispatcher($callback)
{
if (is_callable($callback)) {
self::$background_dispatcher = $callback;
}
}

public static function set_activity_logger($callback)
{
if (is_callable($callback)) {
self::$activity_logger = $callback;
}
}

public static function get_standard_event_schema()
{
return array(
'event_id' => 'string (uuid, unique)',
'source' => 'string (integration id)',
'event_name' => 'string (standard event name)',
'timestamp' => 'int (unix)',
'contact' => 'array (email minimum)',
'data' => 'array (event-specific)',
'source_record_id' => 'string',
'source_record_type'=> 'string',
'metadata' => 'array',
);
}

public function cpis_get_standard_events_cpis()
{
$events = array(

'contact.created' => 'Contact Created',
'contact.updated' => 'Contact Updated',
'contact.deleted' => 'Contact Deleted',

'form.submitted' => 'Form Submitted',
'form.completed' => 'Form Completed',

'order.created' => 'Order Created',
'order.paid' => 'Order Paid',
'order.completed' => 'Order Completed',
'order.cancelled' => 'Order Cancelled',
'order.refunded' => 'Order Refunded',

'subscription.created' => 'Subscription Created',
'subscription.renewed' => 'Subscription Renewed',
'subscription.cancelled'=> 'Subscription Cancelled',

'membership.granted'=> 'Membership Granted',
'membership.revoked'=> 'Membership Revoked',

'product.purchased' => 'Product Purchased',
);
if (function_exists('apply_filters')) {
$events = apply_filters('ccspmailer_integration_standard_events', $events);
}
return $events;
}

public function receive(array $event)
{

cpis_log_debug('Bit Forms event reached processor', array(
'event_id' => isset($event['event_id']) ? $event['event_id'] : '',
'source' => isset($event['source']) ? $event['source'] : '',
'event_name' => isset($event['event_name']) ? $event['event_name'] : '',
'contact' => isset($event['contact']) ? $event['contact'] : array(),
));

$valid = $this->cpis_validate_event_structure_cpis($event);
if (is_wp_error($valid)) {
$this->cpis_log_event_rejected_cpis($event, $valid->get_error_message());
return array(
'accepted' => false,
'reason' => $valid->get_error_message(),
'event_id' => isset($event['event_id']) ? $event['event_id'] : '',
);
}

if ($this->cpis_is_recursion_detected_cpis($event)) {
$this->cpis_log_event_rejected_cpis($event, 'Recursion detected — event dropped to prevent integration loop.');
return array(
'accepted' => false,
'reason' => 'recursion_detected',
'event_id' => $event['event_id'],
);
}

if ($this->cpis_is_duplicate_event_cpis($event['event_id'])) {
cpis_log_debug('Duplicate event dropped (idempotent).', array(
'event_id' => $event['event_id'],
'source' => $event['source'],
'event' => $event['event_name'],
));
return array(
'accepted' => false,
'reason' => 'duplicate',
'event_id' => $event['event_id'],
);
}

$dispatched = $this->cpis_dispatch_background_job_cpis($event);

$this->ccsp_cpis_log_activity_cpis(array(
'activity_type' => 'integration',
'activity_action' => 'integration_event_received',
'activity_details' => sprintf('Event received: %s from %s', $event['event_name'], $event['source']),
'activity_severity' => 'info',
'activity_status' => 'received',
'entity_type' => 'integration_event',
'entity_id' => $event['event_id'],
'event_id' => $event['event_id'],
'activity_metadata' => wp_json_encode(array(
'source' => $event['source'],
'event_name' => $event['event_name'],
'source_record_id' => $event['source_record_id'],
'source_record_type'=> $event['source_record_type'],
'dispatched_async' => $dispatched,
'correlation_id' => $this->correlation_id,
)),
));

return array(
'accepted' => true,
'reason' => 'dispatched',
'event_id' => $event['event_id'],
);
}

public function process(array $event)
{
$event_id = isset($event['event_id']) ? $event['event_id'] : '';

$valid = $this->cpis_validate_event_structure_cpis($event);
if (is_wp_error($valid)) {
$this->cpis_record_processing_failure_cpis($event, $valid->get_error_message(), true);
return array('processed' => false, 'subscriber_id' => null, 'reason' => $valid->get_error_message());
}

$this->in_flight[$event_id] = true;
$this->cpis_lock_recursion_cpis($event_id);

try {

if ($this->cpis_is_event_processed_cpis($event_id)) {
cpis_log_debug('Event already processed — idempotent short-circuit.', array('event_id' => $event_id));
return array('processed' => true, 'subscriber_id' => null, 'reason' => 'already_processed');
}

$config = $this->cpis_get_integration_config_cpis($event['source']);

$form_id_for_lookup = '';
if (isset($event['data']['form_id']) && is_scalar($event['data']['form_id'])) {
$form_id_for_lookup = (string) $event['data']['form_id'];
} elseif (isset($event['metadata']['form_id']) && is_scalar($event['metadata']['form_id'])) {
$form_id_for_lookup = (string) $event['metadata']['form_id'];
}

$saved_instance = $this->cpis_resolve_saved_instance_cpis($event['source'], $form_id_for_lookup);
if (is_array($saved_instance)) {

if (isset($saved_instance['enabled']) && !$saved_instance['enabled']) {
$this->cpis_mark_event_processed_cpis($event_id);
cpis_log_debug('Saved integration instance is disabled — event dropped.', array(
'source' => $event['source'],
'form_id' => $form_id_for_lookup,
'instance_id' => isset($saved_instance['id']) ? $saved_instance['id'] : 0,
'instance_name' => isset($saved_instance['name']) ? $saved_instance['name'] : '',
));
return array('processed' => true, 'subscriber_id' => null, 'reason' => 'instance_disabled');
}
$config = $this->cpis_merge_saved_instance_config_cpis($config, $saved_instance);
$event['metadata']['_saved_instance_id'] = isset($saved_instance['id']) ? $saved_instance['id'] : 0;

$this->cpis_record_instance_outcome_cpis(isset($saved_instance['id']) ? (int) $saved_instance['id'] : 0, 'received');
cpis_log_debug('Resolved saved integration instance for event.', array(
'source' => $event['source'],
'form_id' => $form_id_for_lookup,
'instance_id' => isset($saved_instance['id']) ? $saved_instance['id'] : 0,
'instance_name' => isset($saved_instance['name']) ? $saved_instance['name'] : '',
'lists' => isset($config['default_lists']) ? $config['default_lists'] : array(),
'tags' => isset($config['default_tags']) ? $config['default_tags'] : array(),
'task_enabled' => !empty($config['task_enabled']),
));
} else {
cpis_log_debug('No saved integration instance matched this event — using generic adapter config.', array(
'source' => $event['source'],
'form_id' => $form_id_for_lookup,
));
}

$contact = $this->cpis_apply_field_mappings_cpis(
isset($event['contact']) ? $event['contact'] : array(),
isset($config['field_mappings']) ? $config['field_mappings'] : array()
);
$event['contact'] = $contact;

$contact_valid = $this->cpis_validate_contact_cpis($contact);
if (is_wp_error($contact_valid)) {
$this->cpis_record_processing_failure_cpis($event, $contact_valid->get_error_message(), true);
return array('processed' => false, 'subscriber_id' => null, 'reason' => $contact_valid->get_error_message());
}

$contact_result = $this->cpis_handle_contact_cpis($contact, $config, $event['source']);

if (!empty($contact_result['subscriber_id'])) {
$this->cpis_apply_lists_tags_cpis(
$contact_result['subscriber_id'],
$config,
$event
);

if (
!empty($config['task_enabled'])
&& defined('CCSP_MAILER_ISPRO')
&& CCSP_MAILER_ISPRO
) {
$this->cpis_create_task_cpis($contact_result['subscriber_id'], $config, $event);
}
}

$this->cpis_dispatch_automation_event_cpis($event, isset($contact_result['subscriber_id']) ? $contact_result['subscriber_id'] : null);

$this->cpis_mark_event_processed_cpis($event_id);

$this->ccsp_cpis_log_activity_cpis(array(
'activity_type' => 'integration',
'activity_action' => 'integration_event_processed',
'activity_details' => sprintf('Event processed: %s from %s', $event['event_name'], $event['source']),
'activity_severity' => 'info',
'activity_status' => 'completed',
'entity_type' => 'integration_event',
'entity_id' => $event_id,
'event_id' => $event_id,
'activity_subscriber_id' => isset($contact_result['subscriber_id']) ? $contact_result['subscriber_id'] : null,
'activity_metadata' => wp_json_encode(array(
'source' => $event['source'],
'event_name' => $event['event_name'],
'contact_action' => isset($contact_result['action']) ? $contact_result['action'] : 'unknown',
'correlation_id' => $this->correlation_id,
)),
));

cpis_log_success('Integration event processed.', array(
'event_id' => $event_id,
'source' => $event['source'],
'event_name' => $event['event_name'],
'subscriber_id' => isset($contact_result['subscriber_id']) ? $contact_result['subscriber_id'] : null,
));

$this->cpis_record_instance_outcome_cpis(
isset($event['metadata']['_saved_instance_id']) ? (int) $event['metadata']['_saved_instance_id'] : 0,
'processed'
);

return array(
'processed' => true,
'subscriber_id' => isset($contact_result['subscriber_id']) ? $contact_result['subscriber_id'] : null,
'reason' => 'processed',
);

} catch (\Throwable $e) {

$this->cpis_record_processing_failure_cpis($event, $e->getMessage(), false, get_class($e));
return array('processed' => false, 'subscriber_id' => null, 'reason' => 'exception: ' . $e->getMessage());
} finally {

unset($this->in_flight[$event_id]);
$this->cpis_unlock_recursion_cpis($event_id);
}
}

public function retry_job(array $event)
{
$attempts = isset($event['metadata']['_attempts']) ? (int) $event['metadata']['_attempts'] : 0;
if ($attempts >= self::MAX_RETRIES) {
$this->cpis_record_processing_failure_cpis($event, sprintf('Max retries (%d) exceeded — permanently failed.', self::MAX_RETRIES), true);
return array('scheduled' => false, 'reason' => 'max_retries_exceeded');
}

$event['metadata']['_attempts'] = $attempts + 1;
$delay = self::BACKOFF_BASE_SECONDS * pow(2, $attempts);

$scheduled = $this->cpis_schedule_retry_cpis($event, $delay);

$this->ccsp_cpis_log_activity_cpis(array(
'activity_type' => 'integration',
'activity_action' => 'integration_event_retry_scheduled',
'activity_details' => sprintf('Retry #%d scheduled in %ds for event %s', $attempts + 1, $delay, $event['event_id']),
'activity_severity' => 'warning',
'activity_status' => 'retry_scheduled',
'entity_type' => 'integration_event',
'entity_id' => $event['event_id'],
'event_id' => $event['event_id'],
'activity_metadata' => wp_json_encode(array(
'attempt' => $attempts + 1,
'delay' => $delay,
'max' => self::MAX_RETRIES,
)),
));

return array('scheduled' => $scheduled, 'reason' => 'scheduled');
}

private function cpis_validate_event_structure_cpis(array $event)
{
if (empty($event['event_id']) || !is_string($event['event_id'])) {
return new \WP_Error('cpis_missing_event_id', 'Event is missing a valid event_id.');
}
if (empty($event['source']) || !is_string($event['source'])) {
return new \WP_Error('cpis_missing_source', 'Event is missing a valid source integration id.');
}
if (empty($event['event_name']) || !is_string($event['event_name'])) {
return new \WP_Error('cpis_missing_event_name', 'Event is missing a valid event_name.');
}

$standard = $this->cpis_get_standard_events_cpis();
if (!isset($standard[$event['event_name']])) {
return new \WP_Error('cpis_unknown_event_name', sprintf('Event name "%s" is not in the standard catalog.', $event['event_name']));
}
if (!isset($event['timestamp']) || !is_numeric($event['timestamp'])) {
$event['timestamp'] = time();
}
if (!isset($event['contact']) || !is_array($event['contact'])) {
return new \WP_Error('cpis_missing_contact', 'Event is missing a contact array.');
}
if (!isset($event['data']) || !is_array($event['data'])) {
$event['data'] = array();
}
if (!isset($event['metadata']) || !is_array($event['metadata'])) {
$event['metadata'] = array();
}
if (!isset($event['source_record_id']) || !is_scalar($event['source_record_id'])) {
$event['source_record_id'] = '';
}
if (!isset($event['source_record_type']) || !is_string($event['source_record_type'])) {
$event['source_record_type'] = '';
}
return true;
}

private function cpis_validate_contact_cpis(array $contact)
{
$email = isset($contact['email']) ? trim((string) $contact['email']) : '';
if ($email === '') {
return new \WP_Error('cpis_missing_email', 'Contact is missing an email address — cannot identify subscriber.');
}
if (!is_email($email)) {
return new \WP_Error('cpis_invalid_email', sprintf('Contact email "%s" is invalid.', $email));
}
return true;
}

private function cpis_apply_field_mappings_cpis(array $contact, array $mappings)
{
if (empty($mappings) || !is_array($mappings)) {
return $contact;
}
$mapped = array();
foreach ($contact as $field => $value) {
if (isset($mappings[$field])) {
$target = $mappings[$field];

if (!isset($mapped[$target])) {
$mapped[$target] = $value;
}
} else {

$key = 'custom_' . sanitize_key($field);
if (!isset($mapped[$key])) {
$mapped[$key] = $value;
}
}
}
return $mapped;
}

private function cpis_handle_contact_cpis(array $contact, array $config, $integration_id)
{
$email = isset($contact['email']) ? trim((string) $contact['email']) : '';
if ($email === '') {
return array('subscriber_id' => null, 'action' => 'skipped');
}

if (self::$contact_handler !== null && is_callable(self::$contact_handler)) {
try {
$result = call_user_func(self::$contact_handler, $contact, $config, $integration_id);
if (is_array($result) && isset($result['subscriber_id'])) {
return $result;
}
} catch (\Throwable $e) {
cpis_log_error('Registered contact handler threw.', array('error' => $e->getMessage()));
}
}

if (function_exists('apply_filters')) {
$result = apply_filters('ccspmailer_integration_handle_contact', null, $contact, $config, $integration_id);
if (is_array($result) && isset($result['subscriber_id'])) {
return $result;
}
}

if (class_exists('CCSP_Mailer_Database')) {
try {
$db = new \CCSP_Mailer_Database();

if (method_exists($db, 'get_subscriber_by_email')) {
$existing = $db->get_subscriber_by_email($email);
if ($existing && !empty($existing->id)) {
if (!empty($config['update_contact']) && method_exists($db, 'update_subscriber')) {
$db->update_subscriber($existing->id, $contact);
return array('subscriber_id' => (int) $existing->id, 'action' => 'updated');
}
return array('subscriber_id' => (int) $existing->id, 'action' => 'unchanged');
}
}
if (!empty($config['create_contact']) && method_exists($db, 'create_subscriber')) {
$new_id = $db->create_subscriber($contact);
if ($new_id) {
return array('subscriber_id' => (int) $new_id, 'action' => 'created');
}
}
} catch (\Throwable $e) {
cpis_log_error('CCSP_Mailer_Database contact path threw.', array('error' => $e->getMessage()));
}
}

if ($this->wpdb instanceof \wpdb) {
$table = $this->wpdb->prefix . 'ccspmailer_subscribers';
$columns = $this->cpis_get_subscriber_columns_cpis($table);

if (!empty($columns)) {
$create = !empty($config['create_contact']) || !empty($config['settings']['create_contact_on_submit']) || !isset($config['create_contact']);
$update = !empty($config['update_contact']) || !empty($config['settings']['update_contact_on_submit']);

$existing_id = $this->wpdb->get_var($this->wpdb->prepare(
"SELECT id FROM {$table} WHERE email = %s LIMIT 1",
$email
));

if ($existing_id) {
if ($update) {
$row = $this->cpis_build_subscriber_row_cpis($contact, $columns, false);
unset($row['email']);
if (!empty($row)) {
$ok = $this->wpdb->update(
$table,
$row,
array('id' => (int) $existing_id),
$this->cpis_row_formats_cpis($row, $columns),
array('%d')
);
if (false === $ok) {
cpis_log_error('Subscriber update failed.', array(
'subscriber_id' => (int) $existing_id,
'error' => $this->wpdb->last_error,
));
} else {
cpis_log_success('Subscriber updated from integration.', array(
'subscriber_id' => (int) $existing_id,
'integration' => $integration_id,
'fields' => array_keys($row),
));
$this->ccsp_cpis_log_activity_cpis(array(
'activity_type' => 'subscriber',
'activity_action' => 'subscriber_updated',
'activity_details' => sprintf('Subscriber #%d updated from %s.', (int) $existing_id, $integration_id),
'activity_severity' => 'info',
'activity_status' => 'completed',
'entity_type' => 'subscriber',
'entity_id' => (int) $existing_id,
'activity_subscriber_id' => (int) $existing_id,
'activity_metadata' => wp_json_encode(array(
'integration' => $integration_id,
'fields' => array_keys($row),
)),
));
}
}
return array('subscriber_id' => (int) $existing_id, 'action' => 'updated');
}
return array('subscriber_id' => (int) $existing_id, 'action' => 'unchanged');
}

if ($create) {
$row = $this->cpis_build_subscriber_row_cpis($contact, $columns, true);
$row['email'] = $email;
if (isset($columns['first_name']) && empty($row['first_name'])) {
$first_name = '';

if (!empty($contact['first_name'])) {
$first_name = (string) $contact['first_name'];
} elseif (!empty($contact['name'])) {
$first_name = trim((string) $contact['name']);
} else {
$first_name = ucfirst(strtok($email, '@'));
}

$row['first_name'] = sanitize_text_field($first_name);
}
if (isset($columns['created_at']) && !isset($row['created_at'])) {
$row['created_at'] = current_time('mysql');
}
if (isset($columns['updated_at']) && !isset($row['updated_at'])) {
$row['updated_at'] = current_time('mysql');
}
if (isset($columns['status']) && !isset($row['status'])) {
$row['status'] = 'active';
}
if (isset($columns['source']) && !isset($row['source'])) {
$row['source'] = $integration_id;
}

$ok = $this->wpdb->insert($table, $row, $this->cpis_row_formats_cpis($row, $columns));
if ($ok) {
$new_id = (int) $this->wpdb->insert_id;
cpis_log_success('Subscriber created from integration.', array(
'subscriber_id' => $new_id,
'integration' => $integration_id,
'email' => $email,
'fields' => array_keys($row),
));
$this->ccsp_cpis_log_activity_cpis(array(
'activity_type' => 'subscriber',
'activity_action' => 'subscriber_created',
'activity_details' => sprintf('Subscriber #%d created from %s (%s).', $new_id, $integration_id, $email),
'activity_severity' => 'info',
'activity_status' => 'completed',
'entity_type' => 'subscriber',
'entity_id' => $new_id,
'activity_subscriber_id' => $new_id,
'activity_metadata' => wp_json_encode(array(
'integration' => $integration_id,
'email' => $email,
'source' => $integration_id,
)),
));
return array('subscriber_id' => $new_id, 'action' => 'created');
}
cpis_log_error('Subscriber insert failed.', array(
'integration' => $integration_id,
'email' => $email,
'error' => $this->wpdb->last_error,
));
}
}
}

cpis_log_warning('No contact handler registered and subscribers table unavailable — subscriber not persisted.', array(
'integration' => $integration_id,
'email' => $email,
));
return array('subscriber_id' => null, 'action' => 'no_handler');
}

private function cpis_apply_lists_tags_cpis($subscriber_id, array $config, array $event)
{
$lists = isset($config['default_lists']) ? (array) $config['default_lists'] : array();
$tags = isset($config['default_tags']) ? (array) $config['default_tags'] : array();

if (empty($lists) && empty($tags)) {
return;
}

if (function_exists('apply_filters')) {
do_action('ccspmailer_integration_apply_lists_tags', $subscriber_id, $lists, $tags, $config, $event);
}

$this->cpis_attach_lists_tags_direct_cpis($subscriber_id, $lists, $tags, $event);

cpis_log_debug('Lists/tags applied to subscriber.', array(
'subscriber_id' => $subscriber_id,
'lists' => $lists,
'tags' => $tags,
'consent_required' => !empty($config['consent_required']),
));
}

private function cpis_dispatch_automation_event_cpis(array $event, $subscriber_id)
{

if (self::$automation_dispatcher !== null && is_callable(self::$automation_dispatcher)) {
try {
call_user_func(self::$automation_dispatcher, $event['event_name'], $event, $subscriber_id);
return;
} catch (\Throwable $e) {
cpis_log_error('Registered automation dispatcher threw.', array(
'event_name' => $event['event_name'],
'error' => $e->getMessage(),
));
}
}

if (function_exists('do_action')) {
do_action('ccspmailer_integration_dispatch_automation', $event['event_name'], $event, $subscriber_id);
return;
}

cpis_log_debug('No automation dispatcher registered — automation trigger skipped.', array(
'event_name' => $event['event_name'],
));
}

private function cpis_dispatch_background_job_cpis(array $event)
{
$job = array(
'hook' => 'ccspmailer_integration_process_job',
'event' => $event,
'args' => array($event),
);

if (self::$background_dispatcher !== null && is_callable(self::$background_dispatcher)) {
try {
$handled = call_user_func(self::$background_dispatcher, $job);
if ($handled) {
return true;
}
} catch (\Throwable $e) {
cpis_log_error('Registered background dispatcher threw.', array('error' => $e->getMessage()));
}
}

if (function_exists('apply_filters')) {
$handled = apply_filters('ccspmailer_integration_dispatch_background_job', false, $job);
if ($handled) {
return true;
}
}

$this->cpis_register_shutdown_handler_cpis();
self::$shutdown_events[] = $event;
cpis_log_debug('Event queued for shutdown-fallback processing (no background dispatcher registered).', array(
'event_id' => $event['event_id'],
));
return false;
}

private static $shutdown_events = array();

private static $shutdown_registered = false;

private function cpis_register_shutdown_handler_cpis()
{
if (self::$shutdown_registered) {
return;
}
self::$shutdown_registered = true;
register_shutdown_function(array(__CLASS__, 'cpis_drain_shutdown_queue_cpis'));
}

public static function cpis_drain_shutdown_queue_cpis()
{
$events = self::$shutdown_events;
self::$shutdown_events = array();
if (empty($events)) {
return;
}
$proc = self::instance();
foreach ($events as $event) {
try {
$proc->process($event);
} catch (\Throwable $e) {
cpis_log_error('Shutdown-fallback processing threw.', array(
'event_id' => isset($event['event_id']) ? $event['event_id'] : '',
'error' => $e->getMessage(),
));
}
}
}

private function cpis_is_duplicate_event_cpis($event_id)
{
if (isset($this->in_flight[$event_id])) {
return true;
}
if (!function_exists('get_transient')) {
return false;
}
$val = get_transient(self::DEDUP_PREFIX . $event_id);
return $val !== false;
}

private function cpis_is_event_processed_cpis($event_id)
{
if (!function_exists('get_transient')) {
return false;
}
$val = get_transient(self::DEDUP_PREFIX . $event_id);
return $val === 'processed';
}

private function cpis_mark_event_processed_cpis($event_id)
{
if (function_exists('set_transient')) {
set_transient(self::DEDUP_PREFIX . $event_id, 'processed', self::DEDUP_TTL);
}
}

private function cpis_is_recursion_detected_cpis(array $event)
{
$event_id = isset($event['event_id']) ? $event['event_id'] : '';
if ($event_id !== '' && isset($this->in_flight[$event_id])) {
return true;
}
if ($event_id !== '' && function_exists('get_transient')) {
$lock = get_transient(self::RECURSION_PREFIX . $event_id);
if ($lock !== false) {
return true;
}
}

return false;
}

private function cpis_lock_recursion_cpis($event_id)
{
if ($event_id === '') {
return;
}
if (function_exists('set_transient')) {
set_transient(self::RECURSION_PREFIX . $event_id, 1, self::RECURSION_TTL);
}
}

private function cpis_unlock_recursion_cpis($event_id)
{
if ($event_id === '') {
return;
}
if (function_exists('delete_transient')) {
delete_transient(self::RECURSION_PREFIX . $event_id);
}
}

private function cpis_schedule_retry_cpis(array $event, $delay)
{
$hook = 'ccspmailer_integration_retry_job';

if (function_exists('wp_schedule_single_event')) {
$ts = time() + (int) $delay;
try {
$scheduled = wp_schedule_single_event($ts, $hook, array($event));
if ($scheduled) {

$this->cpis_register_retry_hook_cpis($hook);
return true;
}
} catch (\Throwable $e) {
cpis_log_debug('wp_schedule_single_event failed.', array('error' => $e->getMessage()));
}
}

if (function_exists('apply_filters')) {
$handled = apply_filters('ccspmailer_integration_schedule_retry', false, $event, $delay);
if ($handled) {
return true;
}
}

$this->cpis_dispatch_background_job_cpis($event);
return false;
}

private function cpis_register_retry_hook_cpis($hook)
{
static $registered = false;
if ($registered) {
return;
}
$registered = true;
add_action($hook, array(__CLASS__, 'cpis_handle_cron_retry_cpis'));
}

public static function cpis_handle_cron_retry_cpis(array $event)
{
$proc = self::instance();
$result = $proc->process($event);
if (!$result['processed']) {

$proc->retry_job($event);
}
}

private function cpis_record_processing_failure_cpis(array $event, $message, $permanent = false, $exception_class = '')
{
$event_id = isset($event['event_id']) ? $event['event_id'] : '';

$fail_instance_id = isset($event['metadata']['_saved_instance_id']) ? (int) $event['metadata']['_saved_instance_id'] : 0;
if (!$fail_instance_id) {
$fid = '';
if (isset($event['data']['form_id']) && is_scalar($event['data']['form_id'])) {
$fid = (string) $event['data']['form_id'];
} elseif (isset($event['metadata']['form_id']) && is_scalar($event['metadata']['form_id'])) {
$fid = (string) $event['metadata']['form_id'];
}
$inst = $this->cpis_resolve_saved_instance_cpis(isset($event['source']) ? $event['source'] : '', $fid);
if (is_array($inst) && isset($inst['id'])) {
$fail_instance_id = (int) $inst['id'];
}
}
$this->cpis_record_instance_outcome_cpis($fail_instance_id, 'failed', $message, $permanent);

$this->ccsp_cpis_log_activity_cpis(array(
'activity_type' => 'integration',
'activity_action' => 'integration_event_failed',
'activity_details' => sprintf('Event failed: %s — %s', isset($event['event_name']) ? $event['event_name'] : '?', $message),
'activity_severity' => $permanent ? 'error' : 'warning',
'activity_status' => $permanent ? 'failed' : 'retry_pending',
'entity_type' => 'integration_event',
'entity_id' => $event_id,
'event_id' => $event_id,
'exception_class' => $exception_class ?: null,
'activity_metadata' => wp_json_encode(array(
'source' => isset($event['source']) ? $event['source'] : '',
'event_name' => isset($event['event_name']) ? $event['event_name'] : '',
'error' => $message,
'permanent' => $permanent,
'correlation_id' => $this->correlation_id,
)),
));

cpis_log_error('Integration event processing failed.', array(
'event_id' => $event_id,
'source' => isset($event['source']) ? $event['source'] : '',
'event_name' => isset($event['event_name']) ? $event['event_name'] : '',
'error' => $message,
'permanent' => $permanent,
));

if (!$permanent) {
$this->retry_job($event);
}
}

private function cpis_log_event_rejected_cpis(array $event, $reason)
{
$event_id = isset($event['event_id']) ? $event['event_id'] : '';
$this->ccsp_cpis_log_activity_cpis(array(
'activity_type' => 'integration',
'activity_action' => 'integration_event_rejected',
'activity_details' => sprintf('Event rejected: %s', $reason),
'activity_severity' => 'warning',
'activity_status' => 'rejected',
'entity_type' => 'integration_event',
'entity_id' => $event_id,
'event_id' => $event_id,
'activity_metadata' => wp_json_encode(array(
'source' => isset($event['source']) ? $event['source'] : '',
'event_name' => isset($event['event_name']) ? $event['event_name'] : '',
'reason' => $reason,
'correlation_id' => $this->correlation_id,
)),
));
cpis_log_warning('Integration event rejected.', array(
'event_id' => $event_id,
'reason' => $reason,
));
}

public function cpis_get_integration_stats_cpis($integration_id)
{
$stats = array(
'received' => 0,
'processed' => 0,
'failed' => 0,
'retry_scheduled' => 0,
'last_received' => null,
);
if (!($this->wpdb instanceof \wpdb)) {
return $stats;
}
$integration_id = is_scalar($integration_id) ? sanitize_key((string) $integration_id) : '';
if ($integration_id === '') {
return $stats;
}

$inst_table = $this->wpdb->prefix . 'ccspmailer_integrations';
try {
$inst_exists = $this->wpdb->get_var($this->wpdb->prepare("SHOW TABLES LIKE %s", $inst_table));
} catch (\Throwable $e) {
$inst_exists = null;
}
if ($inst_exists === $inst_table) {
$row = $this->wpdb->get_row($this->wpdb->prepare(
"SELECT
COALESCE(SUM(submissions_count), 0) AS received,
COALESCE(SUM(processed_events_count), 0) AS processed,
COALESCE(SUM(failed_events_count), 0) AS failed,
MAX(last_event_at) AS last_received
FROM {$inst_table}
WHERE integration_key = %s",
$integration_id
), ARRAY_A);
if (is_array($row)) {
$stats['received'] = (int) $row['received'];
$stats['processed'] = (int) $row['processed'];
$stats['failed'] = (int) $row['failed'];
$stats['last_received'] = (!empty($row['last_received'])) ? (string) $row['last_received'] : null;
}
}

$log_table = $this->wpdb->prefix . 'ccspmailer_activity_log';
try {
$log_exists = $this->wpdb->get_var($this->wpdb->prepare("SHOW TABLES LIKE %s", $log_table));
} catch (\Throwable $e) {
$log_exists = null;
}
if ($log_exists === $log_table) {

$like = '%"source":"' . $this->wpdb->esc_like($integration_id) . '"%';

$stats['retry_scheduled'] = (int) $this->wpdb->get_var($this->wpdb->prepare(
"SELECT COUNT(*) FROM {$log_table} WHERE activity_source = %s AND activity_action = %s AND activity_metadata LIKE %s",
self::ACTIVITY_SOURCE,
'integration_event_retry_scheduled',
$like
));

if (empty($stats['last_received'])) {
$last = $this->wpdb->get_var($this->wpdb->prepare(
"SELECT activity_timestamp FROM {$log_table} WHERE activity_source = %s AND activity_action = %s AND activity_metadata LIKE %s ORDER BY activity_timestamp DESC LIMIT 1",
self::ACTIVITY_SOURCE,
'integration_event_received',
$like
));
$stats['last_received'] = $last ? (string) $last : null;
}

if ($inst_exists !== $inst_table) {
$stats['received'] = (int) $this->wpdb->get_var($this->wpdb->prepare(
"SELECT COUNT(*) FROM {$log_table} WHERE activity_source = %s AND activity_action = %s AND activity_metadata LIKE %s",
self::ACTIVITY_SOURCE,
'integration_event_received',
$like
));
$stats['processed'] = (int) $this->wpdb->get_var($this->wpdb->prepare(
"SELECT COUNT(*) FROM {$log_table} WHERE activity_source = %s AND activity_action = %s AND activity_metadata LIKE %s",
self::ACTIVITY_SOURCE,
'integration_event_processed',
$like
));
$stats['failed'] = (int) $this->wpdb->get_var($this->wpdb->prepare(
"SELECT COUNT(*) FROM {$log_table} WHERE activity_source = %s AND activity_action = %s AND activity_metadata LIKE %s",
self::ACTIVITY_SOURCE,
'integration_event_failed',
$like
));
}
}

return $stats;
}

private function cpis_record_instance_outcome_cpis($instance_id, $stage, $error = null, $permanent = false)
{
$instance_id = (int) $instance_id;
if (!$instance_id || !class_exists('CCSP_Integration_Manager')) {
return;
}
try {
$mgr = CCSP_Integration_Manager::instance();
if (method_exists($mgr, 'cpis_record_integration_outcome_cpis')) {
$mgr->cpis_record_integration_outcome_cpis($instance_id, $stage, $error, $permanent);
}
} catch (\Throwable $e) {
cpis_log_debug('record_instance_outcome threw.', array('stage' => $stage, 'error' => $e->getMessage()));
}
}

private function cpis_get_integration_config_cpis($integration_id)
{
if (class_exists('CCSP_Integration_Manager')) {
try {
return CCSP_Integration_Manager::instance()->get_config($integration_id);
} catch (\Throwable $e) {
cpis_log_debug('Manager get_config() threw.', array('error' => $e->getMessage()));
}
}
return array();
}

private function cpis_generate_correlation_id_cpis()
{
try {
if (function_exists('wp_generate_uuid4')) {
return wp_generate_uuid4();
}
} catch (\Throwable $e) {}
return 'cpis-' . bin2hex(random_bytes(8));
}

private function cpis_elapsed_ms_cpis()
{
return (int) round((microtime(true) - $this->started_at) * 1000);
}

private static $subscriber_schema_cache = array();

private function cpis_resolve_saved_instance_cpis($integration_id, $form_id)
{
if (class_exists('CCSP_Integration_Manager')) {
try {
$mgr = CCSP_Integration_Manager::instance();
if (method_exists($mgr, 'cpis_find_saved_integration_for_event_cpis')) {
return $mgr->cpis_find_saved_integration_for_event_cpis($integration_id, $form_id);
}
} catch (\Throwable $e) {
cpis_log_error('Saved integration instance resolution threw.', array('error' => $e->getMessage()));
}
}
return null;
}

private function cpis_merge_saved_instance_config_cpis(array $config, array $saved)
{
if (isset($saved['field_mappings']) && is_array($saved['field_mappings'])) {
$config['field_mappings'] = $saved['field_mappings'];
}
if (isset($saved['default_lists'])) {
$config['default_lists'] = is_array($saved['default_lists']) ? $saved['default_lists'] : array();
}
if (isset($saved['default_tags'])) {
$config['default_tags'] = is_array($saved['default_tags']) ? $saved['default_tags'] : array();
}
if (isset($saved['task_enabled'])) {
$config['task_enabled'] = (bool) $saved['task_enabled'];
}
if (isset($saved['task_config'])) {
$config['task_config'] = is_array($saved['task_config']) ? $saved['task_config'] : array();
}

if (isset($saved['settings']) && is_array($saved['settings'])) {
$config['settings'] = array_merge(
isset($config['settings']) ? $config['settings'] : array(),
$saved['settings']
);
if (isset($saved['settings']['create_contact_on_submit'])) {
$config['create_contact'] = (bool) $saved['settings']['create_contact_on_submit'];
}
if (isset($saved['settings']['update_contact_on_submit'])) {
$config['update_contact'] = (bool) $saved['settings']['update_contact_on_submit'];
}
}
$config['_saved_instance_id'] = isset($saved['id']) ? (int) $saved['id'] : 0;
$config['_saved_instance_name'] = isset($saved['name']) ? $saved['name'] : '';
return $config;
}

private function cpis_get_subscriber_columns_cpis($table)
{
if (isset(self::$subscriber_schema_cache[$table])) {
return self::$subscriber_schema_cache[$table];
}
$schema = array();
if ($this->wpdb instanceof \wpdb && $table !== '') {
$exists = $this->wpdb->get_var($this->wpdb->prepare("SHOW TABLES LIKE %s", $table));
if ($exists === $table) {
$rows = $this->wpdb->get_results("DESCRIBE {$table}", ARRAY_A);
if (is_array($rows)) {
foreach ($rows as $r) {
if (isset($r['Field'])) {
$schema[(string) $r['Field']] = isset($r['Type']) ? (string) $r['Type'] : 'text';
}
}
}
}
}
self::$subscriber_schema_cache[$table] = $schema;
return $schema;
}

private function cpis_build_subscriber_row_cpis(array $contact, array $schema, $is_create)
{

$norm = array();
foreach ($contact as $k => $v) {
if (!is_string($k)) {
continue;
}
$norm[strtolower(str_replace('_', '', $k))] = $v;
}

$row = array();
foreach (array_keys($schema) as $col) {
if ($col === 'id' || $col === '') {
continue;
}
$value = null;
if (array_key_exists($col, $contact)) {
$value = $contact[$col];
} elseif (isset($norm[strtolower(str_replace('_', '', $col))])) {
$value = $norm[strtolower(str_replace('_', '', $col))];
}
if (null === $value) {
continue;
}
if (is_array($value)) {
$value = implode(', ', array_filter(array_map('strval', $value)));
}
$value = is_scalar($value) ? (string) $value : '';
$value = trim($value);
if ($value === '') {
continue;
}
$row[$col] = $value;
}
return $row;
}

private function cpis_row_formats_cpis(array $row, array $schema)
{
$fmt = array();
foreach ($row as $col => $v) {
$type = isset($schema[$col]) ? strtolower((string) $schema[$col]) : '';
if (strpos($type, 'int') !== false || strpos($type, 'bool') !== false) {
$fmt[] = '%d';
} elseif (strpos($type, 'decimal') !== false || strpos($type, 'float') !== false || strpos($type, 'double') !== false || strpos($type, 'numeric') !== false) {
$fmt[] = '%f';
} else {
$fmt[] = '%s';
}
}
return $fmt;
}

private function cpis_detect_table_cpis(array $candidates)
{
if (!($this->wpdb instanceof \wpdb)) {
return '';
}
foreach ($candidates as $table) {
if ($table === '') {
continue;
}
try {
$found = $this->wpdb->get_var($this->wpdb->prepare("SHOW TABLES LIKE %s", $table));
} catch (\Throwable $e) {
$found = null;
}
if ($found === $table) {
return $table;
}
}
return '';
}

private function cpis_table_columns_cpis($table)
{
$schema = array();
if (!($this->wpdb instanceof \wpdb) || $table === '') {
return $schema;
}
try {
$rows = $this->wpdb->get_results("DESCRIBE {$table}", ARRAY_A);
} catch (\Throwable $e) {
$rows = array();
}
if (is_array($rows)) {
foreach ($rows as $r) {
if (isset($r['Field'])) {
$schema[(string) $r['Field']] = isset($r['Type']) ? (string) $r['Type'] : 'text';
}
}
}
return $schema;
}

private function cpis_find_column_cpis(array $schema, array $preferred)
{
foreach ($preferred as $name) {
if (isset($schema[$name])) {
return $name;
}
}
$lower_pref = array_map('strtolower', $preferred);
foreach (array_keys($schema) as $col) {
if (in_array(strtolower((string) $col), $lower_pref, true)) {
return (string) $col;
}
}
return '';
}

private function cpis_attach_lists_tags_direct_cpis($subscriber_id, array $lists, array $tags, array $event)
{
$subscriber_id = (int) $subscriber_id;
if ($subscriber_id <= 0 || !($this->wpdb instanceof \wpdb)) {
return;
}
if (empty($lists) && empty($tags)) {
return;
}
$p = $this->wpdb->prefix;

if (!empty($lists)) {
$list_table = $this->cpis_detect_table_cpis(array(
$p . 'ccspmailer_subscriber_lists',
$p . 'ccspmailer_subscriber_list',
$p . 'ccspmailer_list_subscribers',
$p . 'ccspmailer_subscriptions',
$p . 'ccspmailer_subscription',
));
if ($list_table !== '') {
$cols = $this->cpis_table_columns_cpis($list_table);
$sub_col = $this->cpis_find_column_cpis($cols, array('subscriber_id', 'sub_id', 'contact_id', 'subscriber'));
$list_col = $this->cpis_find_column_cpis($cols, array('list_id', 'mailinglist_id', 'list'));
if ($sub_col !== '' && $list_col !== '') {
$attached = 0;
foreach ($lists as $list_id) {
$list_id = (int) $list_id;
if ($list_id <= 0) {
continue;
}
$exists = $this->wpdb->get_var($this->wpdb->prepare(
"SELECT 1 FROM {$list_table} WHERE {$sub_col} = %d AND {$list_col} = %d LIMIT 1",
$subscriber_id,
$list_id
));
if ($exists) {
continue;
}
$row = array($sub_col => $subscriber_id, $list_col => $list_id);
$fmt = array('%d', '%d');
if (isset($cols['created_at'])) { $row['created_at'] = current_time('mysql'); $fmt[] = '%s'; }
if (isset($cols['status'])) { $row['status'] = 'subscribed'; $fmt[] = '%s'; }
$ok = $this->wpdb->insert($list_table, $row, $fmt);
if (false === $ok) {
cpis_log_error('List attach failed.', array(
'subscriber_id' => $subscriber_id,
'list_id' => $list_id,
'error' => $this->wpdb->last_error,
));
} else {
$attached++;
}
}
if ($attached > 0) {
cpis_log_success('Lists attached to subscriber.', array(
'subscriber_id' => $subscriber_id,
'attached' => $attached,
'lists' => $lists,
));
$this->ccsp_cpis_log_activity_cpis(array(
'activity_type' => 'subscriber',
'activity_action' => 'subscriber_lists_attached',
'activity_details' => sprintf('Subscriber #%d attached to %d list(s).', $subscriber_id, $attached),
'activity_severity' => 'info',
'activity_status' => 'completed',
'entity_type' => 'subscriber',
'entity_id' => $subscriber_id,
'activity_subscriber_id' => $subscriber_id,
'activity_metadata' => wp_json_encode(array('lists' => $lists)),
));
}
} else {
cpis_log_debug('List junction table found but subscriber/list columns not identified.', array(
'table' => $list_table,
'columns' => array_keys($cols),
));
}
} else {
cpis_log_debug('No list junction table detected — lists not attached directly.', array(
'subscriber_id' => $subscriber_id,
'lists' => $lists,
));
}
}

if (!empty($tags)) {
$tag_table = $this->cpis_detect_table_cpis(array(
$p . 'ccspmailer_subscriber_tags',
$p . 'ccspmailer_subscriber_tag',
$p . 'ccspmailer_tag_subscribers',
$p . 'ccspmailer_subscriber_tag_map',
));
if ($tag_table !== '') {
$cols = $this->cpis_table_columns_cpis($tag_table);
$sub_col = $this->cpis_find_column_cpis($cols, array('subscriber_id', 'sub_id', 'contact_id', 'subscriber'));
$tag_col = $this->cpis_find_column_cpis($cols, array('tag_id', 'tag'));
if ($sub_col !== '' && $tag_col !== '') {
$attached = 0;
foreach ($tags as $tag_id) {
$tag_id = (int) $tag_id;
if ($tag_id <= 0) {
continue;
}
$exists = $this->wpdb->get_var($this->wpdb->prepare(
"SELECT 1 FROM {$tag_table} WHERE {$sub_col} = %d AND {$tag_col} = %d LIMIT 1",
$subscriber_id,
$tag_id
));
if ($exists) {
continue;
}
$row = array($sub_col => $subscriber_id, $tag_col => $tag_id);
$fmt = array('%d', '%d');
if (isset($cols['created_at'])) { $row['created_at'] = current_time('mysql'); $fmt[] = '%s'; }
$ok = $this->wpdb->insert($tag_table, $row, $fmt);
if (false === $ok) {
cpis_log_error('Tag attach failed.', array(
'subscriber_id' => $subscriber_id,
'tag_id' => $tag_id,
'error' => $this->wpdb->last_error,
));
} else {
$attached++;
}
}
if ($attached > 0) {
cpis_log_success('Tags attached to subscriber.', array(
'subscriber_id' => $subscriber_id,
'attached' => $attached,
'tags' => $tags,
));
$this->ccsp_cpis_log_activity_cpis(array(
'activity_type' => 'subscriber',
'activity_action' => 'subscriber_tags_attached',
'activity_details' => sprintf('Subscriber #%d tagged with %d tag(s).', $subscriber_id, $attached),
'activity_severity' => 'info',
'activity_status' => 'completed',
'entity_type' => 'subscriber',
'entity_id' => $subscriber_id,
'activity_subscriber_id' => $subscriber_id,
'activity_metadata' => wp_json_encode(array('tags' => $tags)),
));
}
} else {
cpis_log_debug('Tag junction table found but subscriber/tag columns not identified.', array(
'table' => $tag_table,
'columns' => array_keys($cols),
));
}
} else {
cpis_log_debug('No tag junction table detected — tags not attached directly.', array(
'subscriber_id' => $subscriber_id,
'tags' => $tags,
));
}
}
}

private function cpis_create_task_cpis($subscriber_id, array $config, array $event)
{
$subscriber_id = (int) $subscriber_id;
if ($subscriber_id <= 0 || !($this->wpdb instanceof \wpdb)) {
return;
}
$tc = isset($config['task_config']) && is_array($config['task_config']) ? $config['task_config'] : array();
$p = $this->wpdb->prefix;

$task_table = $this->cpis_detect_table_cpis(array(
$p . 'ccspmailer_tasks',
$p . 'ccspmailer_task',
$p . 'ccspmailer_tasks_main',
));
if ($task_table === '') {
cpis_log_debug('Task creation skipped — no tasks table detected.', array(
'subscriber_id' => $subscriber_id,
));
return;
}
$cols = $this->cpis_table_columns_cpis($task_table);
if (empty($cols)) {
return;
}

$title = isset($tc['title']) ? (string) $tc['title'] : '';
if ($title === '') {
$title = 'Follow up with new subscriber';
}
$description = isset($tc['description']) ? (string) $tc['description'] : '';
$assignee = isset($tc['assignee_id']) ? (int) $tc['assignee_id'] : 0;
$label_id = isset($tc['label_id']) ? (int) $tc['label_id'] : 0;
$priority = isset($tc['priority']) ? sanitize_key($tc['priority']) : 'normal';
if ($priority === '') {
$priority = 'normal';
}

$contact = isset($event['contact']) && is_array($event['contact']) ? $event['contact'] : array();
$sub_lines = array();
foreach ($contact as $k => $v) {
if (is_scalar($v) && $v !== '') {
$sub_lines[] = $k . ': ' . $v;
}
}
$full_desc = $description;
if (!empty($sub_lines)) {
$full_desc .= ($full_desc !== '' ? "\n\n" : '') . "Subscriber details:\n" . implode("\n", $sub_lines);
}

$row = array();
$fmt = array();
$add = function ($col, $value, $is_int) use (&$row, &$fmt, $cols) {
if ($col !== '' && isset($cols[$col])) {
$row[$col] = $value;
$fmt[] = $is_int ? '%d' : '%s';
}
};

$add($this->cpis_find_column_cpis($cols, array('title', 'subject', 'name', 'task_title', 'summary')), $title, false);
$add($this->cpis_find_column_cpis($cols, array('description', 'notes', 'body', 'content', 'details', 'task_description')), $full_desc, false);
$add($this->cpis_find_column_cpis($cols, array('priority')), $priority, false);
$add($this->cpis_find_column_cpis($cols, array('status', 'state')), 'pending', false);
$add($this->cpis_find_column_cpis($cols, array('assignee_id', 'assigned_to', 'user_id', 'owner_id', 'assigned_user_id')), $assignee, true);
$add($this->cpis_find_column_cpis($cols, array('label_id', 'task_label_id')), $label_id, true);
$add($this->cpis_find_column_cpis($cols, array('subscriber_id', 'contact_id', 'related_id', 'related_subscriber_id', 'subscriber')), $subscriber_id, true);
if (isset($cols['created_at'])) { $row['created_at'] = current_time('mysql'); $fmt[] = '%s'; }
if (isset($cols['updated_at'])) { $row['updated_at'] = current_time('mysql'); $fmt[] = '%s'; }
if (isset($cols['source'])) { $row['source'] = isset($event['source']) ? (string) $event['source'] : 'integration'; $fmt[] = '%s'; }

if (empty($row)) {
cpis_log_debug('Task table has no usable columns — task not created.', array('table' => $task_table));
return;
}

$ok = $this->wpdb->insert($task_table, $row, $fmt);
if ($ok) {
$task_id = (int) $this->wpdb->insert_id;
cpis_log_success('Task created from integration.', array(
'task_id' => $task_id,
'subscriber_id' => $subscriber_id,
'title' => $title,
));
$this->ccsp_cpis_log_activity_cpis(array(
'activity_type' => 'task',
'activity_action' => 'task_created',
'activity_details' => sprintf('Task #%d created for subscriber #%d from %s.', $task_id, $subscriber_id, isset($event['source']) ? $event['source'] : 'integration'),
'activity_severity' => 'info',
'activity_status' => 'completed',
'entity_type' => 'task',
'entity_id' => $task_id,
'activity_subscriber_id' => $subscriber_id,
'activity_metadata' => wp_json_encode(array(
'title' => $title,
'assignee' => $assignee,
'priority' => $priority,
'label_id' => $label_id,
)),
));
} else {
cpis_log_error('Task creation failed.', array(
'subscriber_id' => $subscriber_id,
'error' => $this->wpdb->last_error,
'table' => $task_table,
));
}
}

private function ccsp_cpis_log_debug_cpis($message, $context = array(), $level = 'info')
{
cpis_log($message, $context, $level);
}

private function ccsp_cpis_log_activity_cpis($data = array())
{
if (!is_array($data)) {
$data = array();
}
$defaults = array(
'activity_actor' => self::ACTIVITY_ACTOR,
'activity_source' => self::ACTIVITY_SOURCE,
'entity_type' => self::ACTIVITY_ENTITY_TYPE,
'correlation_id' => $this->correlation_id,
'request_id' => $this->correlation_id,
'execution_time_ms' => $this->cpis_elapsed_ms_cpis(),
);
$data = wp_parse_args($data, $defaults);

try {

if (self::$activity_logger !== null && is_callable(self::$activity_logger)) {
return call_user_func(self::$activity_logger, $data);
}

if (function_exists('apply_filters')) {
$callback = apply_filters('ccsp_integration_activity_logger', null);
if (is_callable($callback)) {
return call_user_func($callback, $data);
}
}

return cpis_log_activity($data);
} catch (\Throwable $e) {
cpis_log_error('Activity log call failed: ' . $e->getMessage(), array('exception' => get_class($e)));
return false;
}
}

private function cpis_error_log_cpis($level, $message, array $context = array())
{
cpis_log($message, $context, $level);
return true;
}
}
}
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter