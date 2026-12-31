<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Event {

const MAX_EVENT_DEPTH = 10;

const MAX_METADATA_SIZE = 50000;

const MAX_CONTEXT_SIZE = 100000;

const MAX_CHAIN_HISTORY = 50;

public $event_id = '';

public $name = '';

public $timestamp = '';

public $source = '';

public $source_event_name = null;

public $entity_type = '';

public $entity_id = 0;

public $secondary_entity_type = null;

public $secondary_entity_id = null;

public $context = array();

public $metadata = array();

public $correlation_id = '';

public $parent_event_id = null;

public $parent_correlation_id = null;

public $event_depth = 0;

public $event_chain = array();

public $triggered_by_user_id = 0;

public $automation_id = null;

public $priority = 10;

public $async = true;

public $version = '2.1.0';

public $event_type = 'domain';

public $suppress_handlers = array(
'outgoing_webhooks' => false,
'automation' => false,
'activity_log' => false,
'analytics' => false,
'notifications' => false,
'logging' => false,
);

public $retry_count = 0;

public $max_retries = 3;

public $processing_mode = 'sync';

public $deduplication_key = null;

public function __construct($name, $entity_id = 0, $context = array(), $parent_event_id = null) {
$this->name = sanitize_key($name);
$this->entity_id = intval($entity_id);
$this->context = $context;
$this->timestamp = current_time('c');
$this->source = $this->detect_source();
$this->correlation_id = $this->generate_correlation_id();
$this->event_id = $this->generate_event_id();
$this->triggered_by_user_id = get_current_user_id();
$this->parent_event_id = $parent_event_id;

$this->deduplication_key = $this->generate_deduplication_key();
}

private function detect_source() {
if (defined('DOING_CRON') && DOING_CRON) {
return 'cron';
}

if (defined('REST_REQUEST') && REST_REQUEST) {
return 'api';
}

if (defined('DOING_AJAX') && DOING_AJAX) {
return 'ajax';
}

if (is_admin()) {
return 'admin';
}

return 'frontend';
}

private function generate_event_id() {
return $this->name . ':' . wp_generate_uuid4();
}

private function generate_correlation_id() {
if (!isset($GLOBALS['ccsp_event_correlation_id'])) {
$GLOBALS['ccsp_event_correlation_id'] = wp_generate_uuid4();
}
return $GLOBALS['ccsp_event_correlation_id'];
}

private function generate_deduplication_key() {
return md5($this->name . ':' . $this->entity_type . ':' . $this->entity_id . ':' . $this->source);
}

public function set_entity($type, $id) {
$this->entity_type = sanitize_key($type);
$this->entity_id = intval($id);
return $this;
}

public function set_secondary_entity($type, $id) {
$this->secondary_entity_type = sanitize_key($type);
$this->secondary_entity_id = intval($id);
return $this;
}

public function add_context($key, $value) {
$this->context[$key] = $value;

$size = strlen(json_encode($this->context));
if ($size > self::MAX_CONTEXT_SIZE) {

$this->context = array_slice($this->context, 0, 5);
ccsp_log('Event context size exceeded, truncating', array('size' => $size, 'event' => $this->name), 'warning');
}

return $this;
}

public function set_context($context) {
$this->context = wp_parse_args($context, $this->context);
return $this;
}

public function add_metadata($key, $value) {
$this->metadata[$key] = $value;

$size = strlen(json_encode($this->metadata));
if ($size > self::MAX_METADATA_SIZE) {

$this->metadata = array_slice($this->metadata, 0, 3);
ccsp_log('Event metadata size exceeded, truncating', array('size' => $size, 'event' => $this->name), 'warning');
}

return $this;
}

public function set_automation($automation_id) {
$this->automation_id = intval($automation_id);
return $this;
}

public function set_priority($priority) {
$this->priority = intval($priority);
return $this;
}

public function set_async($async) {
$this->async = boolval($async);
return $this;
}

public function set_event_depth($depth) {
$this->event_depth = intval($depth);
return $this->event_depth < self::MAX_EVENT_DEPTH;
}

public function add_to_event_chain($event_info) {

if (count($this->event_chain) >= self::MAX_CHAIN_HISTORY) {
array_shift($this->event_chain);
}

$this->event_chain[] = $event_info;

return !$this->has_cyclic_pattern();
}

private function has_cyclic_pattern() {
if (count($this->event_chain) < 3) {
return false;
}

$recent_chain = array_slice($this->event_chain, -10);
$event_counts = array_count_values($recent_chain);

foreach ($event_counts as $count) {
if ($count > 3) {
return true;
}
}

return false;
}

public function suppress_handler($handler_id) {
if (isset($this->suppress_handlers[$handler_id])) {
$this->suppress_handlers[$handler_id] = true;
}
return $this;
}

public function suppress_handlers($handler_ids) {
foreach ((array)$handler_ids as $id) {
$this->suppress_handler($id);
}
return $this;
}

public function is_handler_suppressed($handler_id) {
return isset($this->suppress_handlers[$handler_id]) && $this->suppress_handlers[$handler_id];
}

public function mark_as_infrastructure() {
$this->event_type = 'infrastructure';

$this->suppress_handlers(array('automation', 'outgoing_webhooks'));
return $this;
}

public function validate() {
if (empty($this->name)) {
return new WP_Error('invalid_event_name', 'Event name is required');
}

if (!preg_match('/^[a-z0-9_]+$/', $this->name)) {
return new WP_Error('invalid_event_name', 'Event name contains invalid characters');
}

if (empty($this->entity_type)) {
return new WP_Error('invalid_entity_type', 'Entity type is required');
}

if ($this->event_depth >= self::MAX_EVENT_DEPTH) {
return new WP_Error('max_depth_exceeded', 'Event depth exceeded maximum allowed');
}

if ($this->has_cyclic_pattern()) {
return new WP_Error('cyclic_pattern_detected', 'Event chain contains cyclic pattern');
}

return true;
}

public function to_array() {
return array(
'event_id' => $this->event_id,
'name' => $this->name,
'timestamp' => $this->timestamp,
'source' => $this->source,
'source_event_name' => $this->source_event_name,
'entity_type' => $this->entity_type,
'entity_id' => $this->entity_id,
'secondary_entity_type' => $this->secondary_entity_type,
'secondary_entity_id' => $this->secondary_entity_id,
'correlation_id' => $this->correlation_id,
'parent_event_id' => $this->parent_event_id,
'event_depth' => $this->event_depth,
'event_chain' => $this->event_chain,
'triggered_by_user_id' => $this->triggered_by_user_id,
'automation_id' => $this->automation_id,
'priority' => $this->priority,
'version' => $this->version,
'event_type' => $this->event_type,
'retry_count' => $this->retry_count,
'processing_mode' => $this->processing_mode,
'deduplication_key' => $this->deduplication_key,
);
}
}