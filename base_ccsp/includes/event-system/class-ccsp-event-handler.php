<?php

if (!defined('ABSPATH')) {
exit;
}

abstract class CCSP_Event_Handler {

protected $handler_id = '';

protected $priority = 10;

protected $subscribed_events = array();

protected $fail_safe = true;

public function __construct() {
$this->handler_id = strtolower(str_replace('CCSP_Event_Handler_', '', get_class($this)));
$this->init();
}

protected function init() {

}

public function get_id() {
return $this->handler_id;
}

public function get_subscribed_events() {
return $this->subscribed_events;
}

public function get_priority() {
return $this->priority;
}

public function is_fail_safe() {
return $this->fail_safe;
}

public function subscribes_to($event_name) {
return in_array($event_name, $this->subscribed_events) ||
in_array('*', $this->subscribed_events);
}

abstract public function handle(CCSP_Event $event);

protected function log($message, $context = array(), $level = 'debug') {
$context['handler'] = $this->handler_id;
ccsp_log('[Event Handler] ' . $message, $context, $level);
}

protected function get_database() {
static $db = null;
if ($db === null) {
$db = new CCSP_Mailer_Database();
}
return $db;
}
}