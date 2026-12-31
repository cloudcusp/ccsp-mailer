<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Event_Manager {

const MAX_CONCURRENT_EVENTS = 20;

const HANDLER_FAILURE_THRESHOLD = 5;

const CIRCUIT_BREAKER_COOLDOWN = 5;

private static $instance = null;

private $handlers = array();

private $handler_registry = array();

private $event_history = array();

private $max_history = 100;

private $active_events = array();

private $processed_events = array();

private $handler_failures = array();

private $circuit_breaker_status = array();

public static function get_instance() {
if (self::$instance === null) {
self::$instance = new self();
}
return self::$instance;
}

private function __construct() {
$this->init_handlers();
$this->init_circuit_breaker();
}

private function init_circuit_breaker() {
$breaker_data = get_transient('ccsp_event_circuit_breaker');
if ($breaker_data) {
$this->circuit_breaker_status = $breaker_data;
}
}

private function init_handlers() {

$handler_dir = CCSP_MAILER_INCLUDES_DIR . 'event-system/handlers/';

$handler_files = array(
'class-ccsp-event-handler-outgoing-webhooks.php',
'class-ccsp-event-handler-automation.php',
'class-ccsp-event-handler-logging.php',
'class-ccsp-event-handler-analytics.php',
'class-ccsp-event-handler-notifications.php',
'class-ccsp-event-handler-activitylog.php',
);

foreach ($handler_files as $file) {
$path = $handler_dir . $file;
if (file_exists($path)) {
require_once $path;
}
}

$this->register_handler('CCSP_Event_Handler_Outgoing_Webhooks');
$this->register_handler('CCSP_Event_Handler_Automation');
$this->register_handler('CCSP_Event_Handler_Logging');
$this->register_handler('CCSP_Event_Handler_Analytics');
$this->register_handler('CCSP_Event_Handler_Notifications');
$this->register_handler('CCSP_Event_Handler_Activity_Log');
}

public function register_handler($handler_class) {
if (!class_exists($handler_class)) {
ccsp_log('Handler class not found: ' . $handler_class, array(), 'warning');
return false;
}

$handler = new $handler_class();

if (!$handler instanceof CCSP_Event_Handler) {
ccsp_log('Handler must extend CCSP_Event_Handler: ' . $handler_class, array(), 'warning');
return false;
}

$handler_id = $handler->get_id();
if (isset($this->handlers[$handler_id])) {
ccsp_log('Handler already registered: ' . $handler_id, array(), 'warning');
return false;
}

$this->handlers[$handler_id] = $handler;

foreach ($handler->get_subscribed_events() as $event_name) {
if (!isset($this->handler_registry[$event_name])) {
$this->handler_registry[$event_name] = array();
}

$this->handler_registry[$event_name][] = array(
'handler_id' => $handler_id,
'priority' => $handler->get_priority(),
);
}

foreach ($this->handler_registry as &$handlers) {
usort($handlers, function($a, $b) {
return $a['priority'] - $b['priority'];
});
}

ccsp_log('Handler registered: ' . $handler_id, array(
'events' => $handler->get_subscribed_events(),
), 'debug');

return true;
}

public function get_handlers() {
return $this->handlers;
}

private function get_handlers_for_event($event_name) {
$handler_ids = $this->handler_registry[$event_name] ?? array();

$wildcard_handlers = $this->handler_registry['*'] ?? array();
$handler_ids = array_merge($handler_ids, $wildcard_handlers);

$handlers = array();
foreach ($handler_ids as $entry) {
if (isset($this->handlers[$entry['handler_id']])) {
$handlers[] = $this->handlers[$entry['handler_id']];
}
}

return $handlers;
}

public function dispatch(CCSP_Event $event) {
$result = array(
'event_id' => $event->event_id,
'event_name' => $event->name,
'correlation_id' => $event->correlation_id,
'handlers_executed' => 0,
'handlers_successful' => 0,
'handlers_failed' => 0,
'handlers_skipped' => 0,
'handlers_results' => array(),
'timestamp' => current_time('mysql'),
'error' => null,
);

try {

$validation = $event->validate();
if (is_wp_error($validation)) {
$result['error'] = $validation->get_error_message();
ccsp_log('Event validation failed', array(
'event' => $event->name,
'error' => $validation->get_error_message(),
), 'warning');
return $result;
}

if (!$this->check_active_event_guard($event)) {
$result['error'] = 'Event recursion detected or max concurrent events exceeded';
ccsp_log('Event dispatch blocked - recursion or concurrency limit', array(
'event' => $event->name,
'active_events' => count($this->active_events),
), 'warning');
return $result;
}

$this->add_active_event($event);

if ($this->is_event_already_processed($event)) {
$result['error'] = 'Event already processed - skipping duplicate';
ccsp_log('Event dispatch skipped - duplicate detected', array(
'event' => $event->name,
'dedup_key' => $event->deduplication_key,
), 'debug');
$this->remove_active_event($event);
return $result;
}

$this->mark_event_processed($event);

$this->add_to_history($event);

$handlers = $this->get_handlers_for_event($event->name);

if (empty($handlers)) {
ccsp_log('No handlers registered for event: ' . $event->name, array(
'event' => $event->name,
'correlation_id' => $event->correlation_id,
), 'debug');

$this->remove_active_event($event);
return $result;
}

foreach ($handlers as $handler) {
$handler_id = $handler->get_id();

if ($event->is_handler_suppressed($handler_id)) {
$result['handlers_skipped']++;
ccsp_log('Handler skipped - suppressed', array(
'handler' => $handler_id,
'event' => $event->name,
), 'debug');
continue;
}

if ($this->is_circuit_breaker_open($handler_id)) {
$result['handlers_skipped']++;
ccsp_log('Handler skipped - circuit breaker open', array(
'handler' => $handler_id,
'event' => $event->name,
), 'warning');
continue;
}

$result['handlers_executed']++;

try {

$handler_result = $this->execute_handler_with_timeout($handler, $event, 30);

$result['handlers_results'][$handler_id] = array(
'success' => $handler_result,
'timestamp' => current_time('mysql'),
);

if ($handler_result) {
$result['handlers_successful']++;

$this->reset_handler_failures($handler_id);
} else {
$result['handlers_failed']++;
$this->increment_handler_failures($handler_id);
}

ccsp_log('Handler executed: ' . $handler_id, array(
'event' => $event->name,
'success' => $handler_result,
'correlation_id' => $event->correlation_id,
), 'debug');

} catch (Exception $e) {
$result['handlers_failed']++;
$result['handlers_results'][$handler_id] = array(
'success' => false,
'error' => $e->getMessage(),
'timestamp' => current_time('mysql'),
);

$this->increment_handler_failures($handler_id);

if ($this->get_handler_failure_count($handler_id) >= self::HANDLER_FAILURE_THRESHOLD) {
$this->open_circuit_breaker($handler_id);
ccsp_log('Circuit breaker opened for handler', array(
'handler' => $handler_id,
'failures' => $this->get_handler_failure_count($handler_id),
), 'error');
}

if (!$handler->is_fail_safe()) {
throw $e;
}

ccsp_log('Handler error (fail-safe): ' . $handler_id, array(
'event' => $event->name,
'error' => $e->getMessage(),
'correlation_id' => $event->correlation_id,
), 'error');
}
}

do_action('ccsp_event_dispatched', $event, $result);
do_action('ccsp_event_' . $event->name, $event, $result);

} catch (Exception $e) {
$result['error'] = $e->getMessage();

ccsp_log('Event dispatch failed: ' . $event->name, array(
'error' => $e->getMessage(),
'correlation_id' => $event->correlation_id,
'trace' => $e->getTraceAsString(),
), 'error');
} finally {

$this->remove_active_event($event);
}

;

return $result;
}

private function check_active_event_guard($event) {

if (count($this->active_events) >= self::MAX_CONCURRENT_EVENTS) {
return false;
}

$event_key = $event->event_id;
if (isset($this->active_events[$event_key])) {
return false;
}

return true;
}

private function add_active_event($event) {
$this->active_events[$event->event_id] = array(
'name' => $event->name,
'entity_type' => $event->entity_type,
'entity_id' => $event->entity_id,
'start_time' => microtime(true),
);
}

private function remove_active_event($event) {
unset($this->active_events[$event->event_id]);
}

private function is_event_already_processed($event) {
$dedup_key = $event->deduplication_key;

if (isset($this->processed_events[$dedup_key])) {
$age = microtime(true) - $this->processed_events[$dedup_key];
if ($age < 60) {
return true;
}

unset($this->processed_events[$dedup_key]);
}

return false;
}

private function mark_event_processed($event) {
$this->processed_events[$event->deduplication_key] = microtime(true);

if (count($this->processed_events) > 1000) {

$this->processed_events = array_slice($this->processed_events, -500, null, true);
}
}

private function execute_handler_with_timeout($handler, $event, $timeout = 30) {
$start_time = microtime(true);

$result = $handler->handle($event);

$duration = microtime(true) - $start_time;

if ($duration > ($timeout * 0.8)) {
ccsp_log('Handler took excessive time', array(
'handler' => $handler->get_id(),
'duration' => $duration,
'timeout' => $timeout,
), 'warning');
}

return boolval($result);
}

private function increment_handler_failures($handler_id) {
if (!isset($this->handler_failures[$handler_id])) {
$this->handler_failures[$handler_id] = 0;
}
$this->handler_failures[$handler_id]++;
}

private function get_handler_failure_count($handler_id) {
return $this->handler_failures[$handler_id] ?? 0;
}

private function reset_handler_failures($handler_id) {
$this->handler_failures[$handler_id] = 0;
}

private function is_circuit_breaker_open($handler_id) {
if (!isset($this->circuit_breaker_status[$handler_id])) {
return false;
}

$status = $this->circuit_breaker_status[$handler_id];

if (isset($status['opened_at'])) {
$cooldown_seconds = self::CIRCUIT_BREAKER_COOLDOWN * 60;
$age = time() - $status['opened_at'];

if ($age >= $cooldown_seconds) {

unset($this->circuit_breaker_status[$handler_id]);
set_transient('ccsp_event_circuit_breaker', $this->circuit_breaker_status, HOUR_IN_SECONDS);
return false;
}
}

return $status['is_open'] ?? false;
}

private function open_circuit_breaker($handler_id) {
$this->circuit_breaker_status[$handler_id] = array(
'is_open' => true,
'opened_at' => time(),
'failure_count' => $this->get_handler_failure_count($handler_id),
);

set_transient('ccsp_event_circuit_breaker', $this->circuit_breaker_status, HOUR_IN_SECONDS);
}

private function add_to_history(CCSP_Event $event) {
$this->event_history[] = array(
'event_id' => $event->event_id,
'name' => $event->name,
'correlation_id' => $event->correlation_id,
'entity_type' => $event->entity_type,
'entity_id' => $event->entity_id,
'timestamp' => $event->timestamp,
'source' => $event->source,
'depth' => $event->event_depth,
);

if (count($this->event_history) > $this->max_history) {
$this->event_history = array_slice($this->event_history, -$this->max_history);
}
}

public function get_event_history($limit = 20) {
return array_slice($this->event_history, -$limit);
}

public function clear_history() {
$this->event_history = array();
}

public function get_circuit_breaker_status() {
return $this->circuit_breaker_status;
}

public function reset_circuit_breaker($handler_id) {
unset($this->circuit_breaker_status[$handler_id]);
set_transient('ccsp_event_circuit_breaker', $this->circuit_breaker_status, HOUR_IN_SECONDS);
}

public function trigger_subscriber_created($subscriber_id, $subscriber_data = array(), $automation_id = null) {
$event = new CCSP_Event('subscriber_created', $subscriber_id);
$event->set_entity('subscriber', $subscriber_id)
->set_context('subscriber_data', $subscriber_data)
->add_metadata('email', $subscriber_data['email'] ?? '')
->add_metadata('status', $subscriber_data['status'] ?? 'active');

if ($automation_id) {
$event->set_automation($automation_id);
}

return $this->dispatch($event);
}

public function trigger_subscriber_updated($subscriber_id, $changes = array(), $automation_id = null) {
$event = new CCSP_Event('subscriber_updated', $subscriber_id);
$event->set_entity('subscriber', $subscriber_id)
->set_context('changes', $changes);

if ($automation_id) {
$event->set_automation($automation_id);
}

return $this->dispatch($event);
}

public function trigger_subscriber_status_changed($subscriber_id, $old_status, $new_status, $automation_id = null) {
$event = new CCSP_Event('subscriber_status_changed', $subscriber_id);
$event->set_entity('subscriber', $subscriber_id)
->set_context('old_status', $old_status)
->set_context('new_status', $new_status)
->add_metadata('old_status', $old_status)
->add_metadata('new_status', $new_status);

if ($automation_id) {
$event->set_automation($automation_id);
}

return $this->dispatch($event);
}

public function trigger_subscriber_deleted($subscriber_id, $subscriber_data = array(), $automation_id = null) {
$event = new CCSP_Event('subscriber_deleted', $subscriber_id);
$event->set_entity('subscriber', $subscriber_id)
->set_context('subscriber_data', $subscriber_data);

if ($automation_id) {
$event->set_automation($automation_id);
}

return $this->dispatch($event);
}

public function trigger_tag_added($subscriber_id, $tag_id, $tag_data = array(), $automation_id = null) {
$event = new CCSP_Event('tag_added', $subscriber_id);
$event->set_entity('subscriber', $subscriber_id)
->set_secondary_entity('tag', $tag_id)
->set_context('tag_data', $tag_data);

if ($automation_id) {
$event->set_automation($automation_id);
}

return $this->dispatch($event);
}

public function trigger_tag_removed($subscriber_id, $tag_id, $automation_id = null) {
$event = new CCSP_Event('tag_removed', $subscriber_id);
$event->set_entity('subscriber', $subscriber_id)
->set_secondary_entity('tag', $tag_id);

if ($automation_id) {
$event->set_automation($automation_id);
}

return $this->dispatch($event);
}

public function trigger_subscriber_added_to_list($subscriber_id, $list_id, $automation_id = null) {
$event = new CCSP_Event('subscriber_added_to_list', $subscriber_id);
$event->set_entity('subscriber', $subscriber_id)
->set_secondary_entity('list', $list_id)
->set_context('list_id', $list_id)
->set_context('secondary_entity_type', 'list')
->set_context('secondary_entity_id', $list_id);

if ($automation_id) {
$event->set_automation($automation_id);
}

return $this->dispatch($event);
}

public function trigger_subscriber_removed_from_list($subscriber_id, $list_id, $automation_id = null) {
$event = new CCSP_Event('subscriber_removed_from_list', $subscriber_id);
$event->set_entity('subscriber', $subscriber_id)
->set_secondary_entity('list', $list_id);

if ($automation_id) {
$event->set_automation($automation_id);
}

return $this->dispatch($event);
}

public function trigger_email_sent($campaign_id, $subscriber_id, $email_data = array(), $automation_id = null) {
$event = new CCSP_Event('email_sent', $subscriber_id);
$event->set_entity('subscriber', $subscriber_id)
->set_secondary_entity('campaign', $campaign_id)
->set_context('email_data', $email_data);

if ($automation_id) {
$event->set_automation($automation_id);
}

return $this->dispatch($event);
}

public function trigger_email_opened($campaign_id, $subscriber_id, $event_data = array(), $automation_id = null) {
$event = new CCSP_Event('email_opened', $subscriber_id);
$event->set_entity('subscriber', $subscriber_id)
->set_secondary_entity('campaign', $campaign_id)
->set_context('event_data', $event_data);

if ($automation_id) {
$event->set_automation($automation_id);
}

return $this->dispatch($event);
}

public function trigger_email_clicked($campaign_id, $subscriber_id, $url, $event_data = array(), $automation_id = null) {
$event = new CCSP_Event('email_clicked', $subscriber_id);
$event->set_entity('subscriber', $subscriber_id)
->set_secondary_entity('campaign', $campaign_id)
->set_context('url', $url)
->set_context('event_data', $event_data);

if ($automation_id) {
$event->set_automation($automation_id);
}

return $this->dispatch($event);
}

public function trigger_email_bounced($campaign_id, $subscriber_id, $bounce_type, $reason, $automation_id = null) {
$event = new CCSP_Event('email_bounced', $subscriber_id);
$event->set_entity('subscriber', $subscriber_id)
->set_secondary_entity('campaign', $campaign_id)
->set_context('bounce_type', $bounce_type)
->set_context('reason', $reason)
->add_metadata('bounce_type', $bounce_type);

if ($automation_id) {
$event->set_automation($automation_id);
}

return $this->dispatch($event);
}

public function trigger_campaign_created($campaign_id, $campaign_data = array(), $automation_id = null) {
$event = new CCSP_Event('campaign_created', $campaign_id);
$event->set_entity('campaign', $campaign_id)
->set_context('campaign_data', $campaign_data);

if ($automation_id) {
$event->set_automation($automation_id);
}

return $this->dispatch($event);
}

public function trigger_campaign_sent($campaign_id, $recipient_count, $automation_id = null) {
$event = new CCSP_Event('campaign_sent', $campaign_id);
$event->set_entity('campaign', $campaign_id)
->set_context('recipient_count', $recipient_count)
->add_metadata('recipient_count', $recipient_count);

if ($automation_id) {
$event->set_automation($automation_id);
}

return $this->dispatch($event);
}

public function trigger_campaign_completed($campaign_id, $stats = array(), $automation_id = null) {
$event = new CCSP_Event('campaign_completed', $campaign_id);
$event->set_entity('campaign', $campaign_id)
->set_context('stats', $stats);

if ($automation_id) {
$event->set_automation($automation_id);
}

return $this->dispatch($event);
}

public function trigger_custom($event_name, $entity_id = 0, $context = array(), $automation_id = null) {
$event = new CCSP_Event($event_name, $entity_id);
$event->set_context($context);

if ($automation_id) {
$event->set_automation($automation_id);
}

return $this->dispatch($event);
}
}