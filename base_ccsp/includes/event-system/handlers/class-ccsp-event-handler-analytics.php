<?php
if (!defined('ABSPATH')) { exit; }

class CCSP_Event_Handler_Analytics extends CCSP_Event_Handler {
protected function init() {
$this->subscribed_events = array('email_opened', 'email_clicked', 'email_bounced', 'campaign_completed');
$this->priority = 50;
}

public function handle(CCSP_Event $event) {

return true;
}
}