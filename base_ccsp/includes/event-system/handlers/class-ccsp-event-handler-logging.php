<?php
if (!defined('ABSPATH')) { exit; }

class CCSP_Event_Handler_Logging extends CCSP_Event_Handler {
protected function init() {
$this->subscribed_events = array('*');
$this->priority = 100;
}

public function handle(CCSP_Event $event) {
ccsp_log('Event occurred: ' . $event->name, array(
'entity' => $event->entity_type . ':' . $event->entity_id,
'source' => $event->source,
'correlation_id' => $event->correlation_id,
), 'debug');
return true;
}
}