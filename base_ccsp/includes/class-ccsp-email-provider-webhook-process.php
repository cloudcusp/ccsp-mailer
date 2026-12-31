<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Email_Provider_Webhook_Process {

private $database;

private $event_normalization_map = array(

'sendgrid' => array(
'processed' => 'delivery',
'delivered' => 'delivery',
'bounce' => 'bounce',
'dropped' => 'suppression',
'deferred' => 'soft_bounce',
'open' => 'engagement',
'click' => 'engagement',
'unsubscribe' => 'unsubscribe',
'group_unsubscribe' => 'unsubscribe',
'group_resubscribe' => 'delivery',
'spamreport' => 'complaint',
),

'mailgun' => array(
'accepted' => 'delivery',
'rejected' => 'bounce',
'delivered' => 'delivery',
'failed' => 'bounce',
'opened' => 'engagement',
'clicked' => 'engagement',
'unsubscribed' => 'unsubscribe',
'complained' => 'complaint',
'stored' => 'delivery',
'bounced' => 'bounce',
'dropped' => 'suppression',
),

'emailit' => array(

'email.accepted' => 'delivery',
'email.scheduled' => 'delivery',
'email.delivered' => 'delivery',
'email.bounced' => 'bounce',
'email.attempted' => 'soft_bounce',
'email.failed' => 'bounce',
'email.rejected' => 'bounce',
'email.suppressed' => 'suppression',
'email.received' => 'delivery',
'email.complained' => 'complaint',
'email.unsubscribed'=> 'unsubscribe',
'email.clicked' => 'engagement',
'email.opened' => 'engagement',
'email.loaded' => 'engagement',
'email.sent' => 'delivery',

'domain.created' => 'system',
'domain.updated' => 'system',
'domain.deleted' => 'system',

'audience.created' => 'system',
'audience.updated' => 'system',
'audience.deleted' => 'system',

'subscriber.created' => 'subscriber_action',
'subscriber.updated' => 'subscriber_action',
'subscriber.deleted' => 'subscriber_action',

'contact.created' => 'system',
'contact.updated' => 'system',
'contact.deleted' => 'system',

'template.created' => 'system',
'template.updated' => 'system',
'template.deleted' => 'system',

'suppression.created' => 'suppression',
'suppression.updated' => 'suppression',
'suppression.deleted' => 'suppression',

'email_verification.created' => 'system',
'email_verification.updated' => 'system',
'email_verification.deleted' => 'system',
),

'aws_ses' => array(
'Send' => 'delivery',
'Delivery' => 'delivery',
'Open' => 'engagement',
'Click' => 'engagement',
'Bounce' => 'bounce',
'Complaint' => 'complaint',
'Reject' => 'bounce',
'Rendering Failure' => 'bounce',
'DeliveryDelay' => 'soft_bounce',
'SubscriptionConfirmation' => 'system',
'UnsubscribeConfirmation' => 'system',
),

'postmark' => array(
'Delivery' => 'delivery',
'Bounce' => 'bounce',
'HardBounce' => 'bounce',
'SoftBounce' => 'soft_bounce',
'Open' => 'engagement',
'OpenEvent' => 'engagement',
'Click' => 'engagement',
'ClickEvent' => 'engagement',
'SpamComplaint' => 'complaint',
'SubscriptionChange' => 'unsubscribe',
'Unsubscribe' => 'unsubscribe',
'SubscriptionConfirmation' => 'system',
),
);

private $status_hierarchy = array(
'bounced' => 1,
'complained' => 2,
'unsubscribed' => 3,
'suppressed' => 4,
'pending' => 5,
'active' => 6,
'subscribed' => 6,
'verified' => 6,
);

const DEFAULT_BATCH_SIZE = 500;

const MAX_BACKOFF_MINUTES = 60;

const CLEANUP_RETENTION_DAYS = 300;

public function __construct() {
$this->database = new CCSP_Mailer_Database();

add_action('ccsp_process_email_provider_webhooks', 'ccsp_cron_process_email_provider_webhooks');
}

public function process_pending_webhooks($limit = self::DEFAULT_BATCH_SIZE) {
$stats = array(
'total' => 0,
'processed' => 0,
'failed' => 0,
'skipped' => 0,
'events_total' => 0,
'events_ok' => 0,
'events_fail' => 0,
'provider_breakdown' => array(),
);

try {
$wpdb = $this->database->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_email_provider_webhook_logs';

$current_time = current_time('mysql');
$records = $wpdb->get_results($wpdb->prepare(
"SELECT * FROM {$table}
WHERE status IN ('pending', 'failed')
AND available_at <= %s
AND attempts < max_attempts
ORDER BY priority ASC, received_at ASC
LIMIT %d",
$current_time,
$limit
));

if (empty($records)) {
ccsp_log('Email Provider Webhook processor: no pending events', array(), 'info');
return array_merge($stats, array('success' => true, 'message' => 'No pending events'));
}

ccsp_log('Email Provider Webhook processor: fetched pending records', array(
'count' => count($records),
), 'info');

$stats['total'] = count($records);

foreach ($records as $record) {
$result = $this->process_webhook_record($record);

if ($result['success']) {
$stats['processed']++;
} elseif ($result['skipped']) {
$stats['skipped']++;
} else {
$stats['failed']++;
}

$stats['events_total'] += $result['events_total'];
$stats['events_ok'] += $result['events_ok'];
$stats['events_fail'] += $result['events_fail'];

$provider = $record->provider;
if (!isset($stats['provider_breakdown'][$provider])) {
$stats['provider_breakdown'][$provider] = array(
'total' => 0, 'ok' => 0, 'fail' => 0,
);
}
$stats['provider_breakdown'][$provider]['total']++;
if ($result['success']) {
$stats['provider_breakdown'][$provider]['ok']++;
} else {
$stats['provider_breakdown'][$provider]['fail']++;
}
}

ccsp_log('Email Provider Webhook processing batch completed', $stats, 'info');

return array_merge($stats, array('success' => true));

} catch (\Throwable $e) {
ccsp_log('Email Provider Webhook processing batch error', array(
'error' => $e->getMessage(),
'stats' => $stats,
), 'error');

return array_merge($stats, array(
'success' => false,
'error' => $e->getMessage(),
));
}
}

public function process_single_record($record_id) {
try {
$wpdb = $this->database->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_email_provider_webhook_logs';

$record = $wpdb->get_row($wpdb->prepare(
"SELECT * FROM {$table} WHERE id = %d",
$record_id
));

if (!$record) {
return array(
'success' => false,
'message' => 'Record not found',
);
}

return $this->process_webhook_record($record);

} catch (\Throwable $e) {
ccsp_log('Error processing single Email Provider Webhook record', array(
'record_id' => $record_id,
'error' => $e->getMessage(),
), 'error');

return array(
'success' => false,
'error' => $e->getMessage(),
);
}
}

private function process_webhook_record($record) {
$result = array(
'success' => false,
'skipped' => false,
'events_total' => 0,
'events_ok' => 0,
'events_fail' => 0,
'message' => '',
);

try {

$locked = $this->acquire_record_lock($record);

if (!$locked) {
$result['skipped'] = true;
$result['message'] = 'Could not acquire lock (another process may be handling this)';
return $result;
}

$payload = json_decode($record->payload, true);

if (!is_array($payload)) {
$this->mark_record_status($record->id, 'failed', 'Invalid JSON payload after decode');
$result['message'] = 'Invalid JSON payload';
return $result;
}

$record->event_type = $payload['type'] ?? null;

$record_category = $this->normalize_event_type($record->provider, $record->event_type);

if ($record_category === 'system') {
$this->mark_record_status($record->id, 'processed', 'System event - no subscriber action needed');
$result['success'] = true;
$result['message'] = 'System event processed';
return $result;
}

$extracted_events = $this->extract_events_from_payload($record->provider, $payload);

if (empty($extracted_events)) {
$this->mark_record_status($record->id, 'processed', 'No actionable events found in payload');
$result['success'] = true;
$result['message'] = 'No actionable events';
return $result;
}

$result['events_total'] = count($extracted_events);

;

foreach ($extracted_events as $event) {
$event_result = $this->process_single_event($record, $event);

if ($event_result) {
$result['events_ok']++;
} else {
$result['events_fail']++;
}
}

$summary = sprintf(
'Processed %d/%d events successfully',
$result['events_ok'],
$result['events_total']
);

$this->mark_record_status($record->id, 'processed', $summary);

$result['success'] = true;
$result['message'] = $summary;

return $result;

} catch (\Throwable $e) {
ccsp_log('Error processing Email Provider Webhook record', array(
'record_id' => $record->id ?? null,
'provider' => $record->provider ?? null,
'error' => $e->getMessage(),
), 'error');

if (isset($record->id)) {
$this->schedule_retry($record, $e->getMessage());
}

$result['message'] = $e->getMessage();
return $result;
}
}

private function process_single_event($record, $event) {
try {
$email = $event['email'];
$event_type = $event['event_type'];
$event_data = $event['event_data'];

if (empty($email)) {
;
ccsp_log('Email Provider Webhook event skipped: no email address', array(
'record_id' => $record->id,
'provider' => $record->provider,
'event_type' => $event_type,
), 'info');
return true;
}

$normalized = $this->normalize_event($record->provider, $event_type, $event_data);

if (!$normalized) {
;
ccsp_log('Email Provider Webhook event skipped: unknown event type', array(
'provider' => $record->provider,
'event_type' => $event_type,
'email' => $email,
), 'info');
return true;
}

$subscriber = $this->database->get_subscriber_by_email($email);

if (!$subscriber) {
;
ccsp_log('Email Provider Webhook event: subscriber not found', array(
'email' => $email,
'provider' => $record->provider,
'event_type' => $event_type,
'category' => $normalized['category'],
), 'info');

$this->log_unmatched_event($record, $event, $normalized);
return true;
}

$this->log_webhook_activity($subscriber, $normalized, $record, $event);

$this->update_subscriber_stats($subscriber, $normalized, $email, $event_data);

$this->update_email_queue_from_webhook(
$event_data,
$record->provider,
$normalized['category'],
$email
);

;

$this->update_analytics_from_webhook(
$subscriber,
$normalized,
$email,
$event_data,
$record->provider
);

} catch (\Throwable $e) {

;

ccsp_log('Error processing single Email Provider Webhook event', array(
'record_id' => $record->id ?? null,
'email' => $event['email'] ?? '',
'error' => $e->getMessage(),
), 'error');
return false;
}
}

private function extract_events_from_payload($provider, $payload) {
$events = array();

switch ($provider) {
case 'sendgrid':
$events = $this->extract_sendgrid_events($payload);
break;

case 'mailgun':
$events = $this->extract_mailgun_events($payload);
break;

case 'emailit':
$events = $this->extract_emailit_events($payload);
break;

case 'aws_ses':
$events = $this->extract_aws_ses_events($payload);
break;

case 'postmark':
$events = $this->extract_postmark_events($payload);
break;
}

return $events;
}

private function extract_sendgrid_events($payload) {
$events = array();

if (!is_array($payload)) {
return $events;
}

$event_list = isset($payload[0]) ? $payload : array($payload);

foreach ($event_list as $sg_event) {
if (!is_array($sg_event)) {
continue;
}

$email = sanitize_email($sg_event['email'] ?? '');
$event_type = sanitize_text_field($sg_event['event'] ?? '');

$events[] = array(
'email' => $email,
'event_type' => $event_type,
'event_data' => array(
'reason' => $sg_event['reason'] ?? '',
'status' => $sg_event['status'] ?? '',
'sg_event_id' => $sg_event['sg_event_id'] ?? '',
'sg_message_id'=> $sg_event['sg_message_id'] ?? '',
'category' => $sg_event['category'] ?? '',
'campaign' => $sg_event['campaign'] ?? '',
'template_id' => $sg_event['template_id'] ?? '',
'timestamp' => $sg_event['timestamp'] ?? '',
'ip' => $sg_event['ip'] ?? '',
'useragent' => $sg_event['useragent'] ?? '',
'response' => $sg_event['response'] ?? '',
'type' => $sg_event['type'] ?? '',
),
'raw_event' => $sg_event,
);
}

return $events;
}

private function extract_mailgun_events($payload) {
$events = array();

$event_data = $payload['event-data'] ?? $payload;

$email = sanitize_email($event_data['recipient'] ?? ($payload['recipient'] ?? ''));
$event_type = sanitize_text_field($event_data['event'] ?? ($payload['event'] ?? ''));

if (empty($email)) {
return $events;
}

$events[] = array(
'email' => $email,
'event_type' => $event_type,
'event_data' => array(
'reason' => $event_data['reason'] ?? '',
'code' => $event_data['delivery-status']['code'] ?? ($event_data['code'] ?? ''),
'description' => $event_data['delivery-status']['description'] ?? ($event_data['description'] ?? ''),
'message' => $event_data['delivery-status']['message'] ?? '',
'severity' => $event_data['severity'] ?? '',
'tags' => $event_data['tags'] ?? array(),
'campaigns' => $event_data['campaigns'] ?? array(),
'message_id' => $event_data['message']['headers']['message-id'] ?? '',
'timestamp' => $event_data['timestamp'] ?? '',
'id' => $event_data['id'] ?? '',
),
'raw_event' => $event_data,
);

return $events;
}

private function extract_emailit_events($payload) {
$events = array();

if (isset($payload['type'])) {
$payload = array($payload);
}

foreach ($payload as $event) {
if (!is_array($event)) {
continue;
}

$event_type = sanitize_text_field($event['type'] ?? '');
$event_id = sanitize_text_field($event['event_id'] ?? '');

$object = $event['object'] ?? array();

if (empty($object) && !empty($event['data']['object'])) {
$object = $event['data']['object'];
}

$email = sanitize_email($object['to'] ?? '');
if (empty($email)) {
$email = sanitize_email($object['email'] ?? '');
}
if (empty($email)) {
$email = sanitize_email($object['recipient'] ?? '');
}
if (empty($email)) {
$email = sanitize_email($event['data']['email'] ?? '');
}

$created_at_utc = sanitize_text_field($object['created_at'] ?? '');
$updated_at_utc = sanitize_text_field($object['updated_at'] ?? '');

$created_at = $created_at_utc ? get_date_from_gmt($created_at_utc, 'Y-m-d H:i:s') : '';
$updated_at = $updated_at_utc ? get_date_from_gmt($updated_at_utc, 'Y-m-d H:i:s') : '';

$events[] = array(
'email' => $email,
'event_type' => $event_type,
'event_data' => array(

'id' => sanitize_text_field($object['id'] ?? ''),
'to' => $email,

'created_at_utc' => $created_at_utc,
'updated_at_utc' => $updated_at_utc,

'created_at_local' => $created_at,
'updated_at_local' => $updated_at,

'timestamp' => sanitize_text_field(
$object['timestamp']
?? $object['updated_at']
?? $object['created_at']
?? ''
),

'event_id' => $event_id,
'object_id' => sanitize_text_field($object['id'] ?? ''),
'object_type' => sanitize_text_field($object['object'] ?? ''),
'from' => sanitize_text_field($object['from'] ?? ''),
'subject' => sanitize_text_field($object['subject'] ?? ''),
'reason' => sanitize_text_field(
$object['reason']
?? $event['data']['reason']
?? ''
),
'status' => sanitize_text_field($object['status'] ?? ''),
),
'raw_event' => $event,
);
}

return $events;
}

private function extract_aws_ses_events($payload) {
$events = array();

$type = $payload['Type'] ?? '';

if ($type === 'SubscriptionConfirmation' || $type === 'UnsubscribeConfirmation') {
$events[] = array(
'email' => '',
'event_type' => $type,
'event_data' => array(
'topic_arn' => $payload['TopicArn'] ?? '',
'message_id' => $payload['MessageId'] ?? '',
),
'raw_event' => $payload,
);
return $events;
}

if ($type !== 'Notification') {
return $events;
}

$message = json_decode($payload['Message'] ?? '{}', true);

if (!is_array($message)) {
return $events;
}

$event_type = $message['eventType'] ?? '';
$mail = $message['mail'] ?? array();

switch ($event_type) {
case 'Bounce':
$bounce_data = $message['bounce'] ?? array();
$bounce_type = $bounce_data['bounceType'] ?? '';
$bounce_sub = $bounce_data['bounceSubType'] ?? '';

foreach ($bounce_data['bouncedRecipients'] ?? array() as $recipient) {
$email = sanitize_email($recipient['emailAddress'] ?? '');
$events[] = array(
'email' => $email,
'event_type' => 'Bounce',
'event_data' => array(
'bounce_type' => $bounce_type,
'bounce_sub_type' => $bounce_sub,
'diagnostic_code' => $recipient['diagnosticCode'] ?? '',
'action' => $recipient['action'] ?? '',
'status' => $recipient['status'] ?? '',
'feedback_id' => $bounce_data['feedbackId'] ?? '',
'reporting_mta' => $bounce_data['reportingMTA'] ?? '',
'timestamp' => $bounce_data['timestamp'] ?? '',
'message_id' => $mail['messageId'] ?? '',
'source' => $mail['source'] ?? '',
),
'raw_event' => $message,
);
}
break;

case 'Complaint':
$complaint_data = $message['complaint'] ?? array();

foreach ($complaint_data['complainedRecipients'] ?? array() as $recipient) {
$email = sanitize_email($recipient['emailAddress'] ?? '');
$events[] = array(
'email' => $email,
'event_type' => 'Complaint',
'event_data' => array(
'complaint_type' => $complaint_data['complaintFeedbackType'] ?? '',
'arrival_date' => $complaint_data['arrivalDate'] ?? '',
'user_agent' => $complaint_data['userAgent'] ?? '',
'feedback_id' => $complaint_data['feedbackId'] ?? '',
'timestamp' => $complaint_data['timestamp'] ?? '',
'message_id' => $mail['messageId'] ?? '',
'source' => $mail['source'] ?? '',
),
'raw_event' => $message,
);
}
break;

case 'Delivery':
$delivery_data = $message['delivery'] ?? array();

foreach ($delivery_data['recipients'] ?? array() as $email) {
$email = sanitize_email($email);
$events[] = array(
'email' => $email,
'event_type' => 'Delivery',
'event_data' => array(
'timestamp' => $delivery_data['timestamp'] ?? '',
'processing_time_millis' => $delivery_data['processingTimeMillis'] ?? '',
'message_id' => $mail['messageId'] ?? '',
'source' => $mail['source'] ?? '',
),
'raw_event' => $message,
);
}
break;

case 'Send':
case 'Reject':
case 'Rendering Failure':
case 'DeliveryDelay':

$destinations = $mail['destination'] ?? array();
$email = sanitize_email($destinations[0] ?? '');

$events[] = array(
'email' => $email,
'event_type' => $event_type,
'event_data' => array(
'message_id' => $mail['messageId'] ?? '',
'source' => $mail['source'] ?? '',
'timestamp' => $mail['timestamp'] ?? '',
),
'raw_event' => $message,
);
break;

default:

$destinations = $mail['destination'] ?? array();
$email = sanitize_email($destinations[0] ?? '');

$events[] = array(
'email' => $email,
'event_type' => $event_type,
'event_data' => array(
'message_id' => $mail['messageId'] ?? '',
),
'raw_event' => $message,
);
break;
}

return $events;
}

private function extract_postmark_events($payload) {
$events = array();

if (isset($payload[0]) && is_array($payload[0])) {
$records = $payload;
} else {
$records = array($payload);
}

foreach ($records as $pm_event) {
if (!is_array($pm_event)) {
continue;
}

$email = sanitize_email($pm_event['Email'] ?? '');
$record_type = sanitize_text_field($pm_event['RecordType'] ?? '');
$bounce_type = sanitize_text_field($pm_event['Type'] ?? '');

$event_data = array(
'record_type' => $record_type,
'message_id' => $pm_event['MessageID'] ?? '',
'bounce_type' => $bounce_type,
'description' => $pm_event['Description'] ?? '',
'details' => $pm_event['Details'] ?? '',
'tag' => $pm_event['Tag'] ?? '',
'metadata' => $pm_event['Metadata'] ?? array(),
'server_id' => $pm_event['ServerID'] ?? '',
'delivered_at' => $pm_event['DeliveredAt'] ?? '',
'bounced_at' => $pm_event['BouncedAt'] ?? '',
'subject' => $pm_event['Subject'] ?? '',
'origin' => $pm_event['Origin'] ?? '',
);

$events[] = array(
'email' => $email,
'event_type' => $bounce_type ?: $record_type,
'event_data' => $event_data,
'raw_event' => $pm_event,
);
}

return $events;
}

private function normalize_event_type($provider, $event_type) {
$map = $this->event_normalization_map[$provider] ?? array();
;
return $map[$event_type] ?? false;
}

private function normalize_event($provider, $event_type, $event_data = array()) {
$category = $this->normalize_event_type($provider, $event_type);

if (!$category) {
ccsp_log('Unknown event type in webhook normalization', array(
'provider' => $provider,
'event_type' => $event_type,
), 'debug');
return false;
}

$status_changing_categories = array('bounce', 'soft_bounce', 'complaint', 'unsubscribe', 'suppression');
$subscriber_action = in_array($category, $status_changing_categories, true);

return array(
'provider' => $provider,
'raw_type' => $event_type,
'category' => $category,
'severity' => $this->get_event_severity($category),
'subscriber_action' => $subscriber_action,
);
}

private function update_email_queue_from_webhook($event_data, $provider, $normalized_category, $email) {
try {
$wpdb = $this->database->get_wpdb();
$queue_table = $wpdb->prefix . 'ccspmailer_email_queue';
$now = current_time('mysql');

$provider_delivery_id = '';

switch ($provider) {
case 'emailit':

$provider_delivery_id = $event_data['id'] ?? $event_data['provider_id'] ?? '';
break;
case 'sendgrid':

$provider_delivery_id = $event_data['sg_event_id'] ?? '';
break;
case 'mailgun':

$provider_delivery_id = $event_data['id'] ?? '';
break;
case 'aws_ses':

$provider_delivery_id = $event_data['mail']['messageId'] ?? '';
break;
case 'postmark':

$provider_delivery_id = $event_data['MessageID'] ?? '';
break;
}

if (empty($provider_delivery_id)) {
;
ccsp_log('Could not extract provider_delivery_id from webhook event', array(
'provider' => $provider,
'category' => $normalized_category,
'email' => $email,
), 'info');
return false;
}

;

$update_data = array();

switch ($normalized_category) {
case 'delivery':

$update_data = array(
'is_delivered' => 1,
'delivered_at' => $event_data['updated_at_local'] ?? $now,
'updated_at' => $now,
);
break;

case 'bounce':

$update_data = array(
'status' => 'failed',
'is_delivered' => 0,
'error_message' => 'Hard bounce detected by ' . $provider,
'updated_at' => $now,
'error_message_provider' => $provider
);
break;

case 'soft_bounce':

$update_data = array(
'error_message' => 'Soft bounce detected by ' . $provider,
'is_delivered' => 0,
'updated_at' => $now,
'error_message_provider' => $provider
);
break;

case 'complaint':

$update_data = array(
'status' => 'failed',
'error_message' => 'Spam complaint reported to ' . $provider,
'is_delivered' => 0,
'updated_at' => $now,
'error_message_provider' => $provider
);
break;

case 'suppression':

$update_data = array(
'status' => 'failed',
'error_message' => 'Email suppressed by ' . $provider,
'is_delivered' => 0,
'updated_at' => $now,
'error_message_provider' => $provider
);
break;

case 'unsubscribe':

$update_data = array(
'error_message' => 'Unsubscribe event from ' . $provider,
'is_delivered' => 0,
'updated_at' => $now,
'error_message_provider' => $provider
);
break;

case 'engagement':

$update_data = array(
'is_delivered' => 1,
'delivered_at' => $event_data['updated_at_local'] ?? $now,
'updated_at' => $now,
);
break;
}

if (empty($update_data)) {
return false;
}

$email_queue = $wpdb->get_row($wpdb->prepare(
"SELECT id, campaign_id, subscriber_id FROM {$queue_table}
WHERE provider_delivery_id = %s LIMIT 1",
$provider_delivery_id
));

if (!$email_queue) {
ccsp_log('Email queue record not found for provider_delivery_id', array(
'provider_delivery_id' => $provider_delivery_id,
'provider' => $provider,
'category' => $normalized_category,
'email' => $email,
), 'info');
return false;
}

$wpdb->update(
$queue_table,
$update_data,
array('id' => $email_queue->id)
);

ccsp_log('Email queue updated from webhook event', array(
'queue_id' => $email_queue->id,
'provider_delivery_id' => $provider_delivery_id,
'provider' => $provider,
'category' => $normalized_category,
'email' => $email,
'updated_fields' => array_keys($update_data),
), 'info');

return true;

} catch (\Throwable $e) {
ccsp_log('Error updating email queue from webhook', array(
'email' => $email,
'provider' => $provider,
'error' => $e->getMessage(),
), 'error');
return false;
}
}

private function update_subscriber_stats($subscriber, $normalized_event, $email, $event_data) {
try {
$category = $normalized_event['category'];
$update_data = array();
$now = current_time('mysql');
$status_changed = false;

$new_status = $this->get_status_for_category($category, $event_data);

if ($new_status && $this->should_update_status($subscriber->status ?? 'active', $new_status)) {
$update_data['status'] = $new_status;
$status_changed = true;
}

$activity_categories = array(
'bounce', 'complaint', 'unsubscribe',
'suppression', 'soft_bounce',

);

if (in_array($category, $activity_categories, true)) {
$update_data['last_activity_at'] = $now;
$update_data['last_activity'] = $this->get_activity_description($category, $event_data);
}

if ($category === 'unsubscribe') {
$update_data['unsubscribed_at'] = $now;
}

if (empty($update_data)) {
return false;
}

;

$this->database->update_subscriber($subscriber->id, $update_data);

ccsp_log('Subscriber updated from webhook event', array(
'subscriber_id' => $subscriber->id,
'email' => $email,
'event_category' => $category,
'old_status' => $subscriber->status ?? 'unknown',
'new_status' => $update_data['status'] ?? 'unchanged',
'status_changed' => $status_changed,
), $status_changed ? 'warning' : 'info');

return true;

} catch (\Throwable $e) {
ccsp_log('Error updating subscriber stats', array(
'subscriber_id' => $subscriber->id ?? null,
'email' => $email,
'error' => $e->getMessage(),
), 'error');
return false;
}
}

private function update_analytics_from_webhook($subscriber, $normalized_event, $email, $event_data, $provider) {
try {
;

if (empty($this->database) || !method_exists($this->database, 'get_wpdb')) {
;
if (function_exists('ccsp_log')) {
ccsp_log('Analytics Error: database dependency missing in webhook update.', array(
'provider' => $provider ?? '',
'email' => $email ?? '',
), 'error');
}
return false;
}

$wpdb = $this->database->get_wpdb();
$analytics_table = $wpdb->prefix . 'ccspmailer_analytics';
$queue_table = $wpdb->prefix . 'ccspmailer_email_queue';

$category = strtolower((string) ($normalized_event['category'] ?? ''));
$raw_type = strtolower((string) ($normalized_event['raw_type'] ?? ''));

if (empty($category)) {
;
return false;
}

if (!is_array($event_data)) {
$event_data = $event_data ? (array) $event_data : array();
}

$provider_delivery_id = '';
$provider_message_id = '';

switch ($provider) {
case 'emailit':
$provider_delivery_id = $event_data['id'] ?? $event_data['provider_id'] ?? '';
$provider_message_id = $event_data['message_id'] ?? $event_data['message-id'] ?? '';
break;

case 'sendgrid':
$provider_delivery_id = $event_data['sg_event_id'] ?? '';
$provider_message_id = $event_data['sg_message_id'] ?? $event_data['message_id'] ?? '';
break;

case 'mailgun':
$provider_delivery_id = $event_data['id'] ?? '';
$provider_message_id = $event_data['message-id'] ?? $event_data['message_id'] ?? '';
break;

case 'aws_ses':
$provider_delivery_id = $event_data['mail']['messageId'] ?? '';
$provider_message_id = $event_data['mail']['messageId'] ?? '';
break;

case 'postmark':
$provider_delivery_id = $event_data['MessageID'] ?? '';
$provider_message_id = $event_data['MessageID'] ?? '';
break;
}

$queue_row = null;

if (!empty($provider_delivery_id)) {
$queue_sql = $wpdb->prepare(
"SELECT id, campaign_id, subscriber_id, email_hash, provider_delivery_id, provider_message_id
FROM {$queue_table}
WHERE provider_delivery_id = %s
LIMIT 1",
$provider_delivery_id
);

;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$queue_row = $wpdb->get_row($queue_sql);
}

$campaign_id = $queue_row ? intval($queue_row->campaign_id) : 0;

$subscriber_id = 0;
if (!empty($subscriber) && !empty($subscriber->id)) {
$subscriber_id = intval($subscriber->id);
} elseif ($queue_row && !empty($queue_row->subscriber_id)) {
$subscriber_id = intval($queue_row->subscriber_id);
}

$message_id = '';
if ($queue_row && !empty($queue_row->email_hash)) {
$message_id = $queue_row->email_hash;
} else {
$message_id = $event_data['message_id'] ?? $event_data['id'] ?? '';
}

if (empty($provider_message_id) && $queue_row && !empty($queue_row->provider_message_id)) {
$provider_message_id = $queue_row->provider_message_id;
}

if (empty($provider_delivery_id) && $queue_row && !empty($queue_row->provider_delivery_id)) {
$provider_delivery_id = $queue_row->provider_delivery_id;
}

$event_type = 'delivered';

switch ($category) {
case 'delivery':
$event_type = 'delivered';
break;

case 'engagement':
if (in_array($raw_type, array('open', 'opened', 'email.opened'), true)) {
$event_type = 'opened';
} elseif (in_array($raw_type, array('click', 'clicked', 'email.clicked'), true)) {
$event_type = 'clicked';
} else {
$event_type = 'opened';
}
break;

case 'bounce':
case 'soft_bounce':
$event_type = 'bounced';
break;

case 'complaint':
$event_type = 'complained';
break;

case 'suppression':
$event_type = 'bounced';
break;

case 'unsubscribe':
$event_type = 'unsubscribed';
break;

default:
$event_type = 'delivered';
break;
}

$delivery_successful = in_array($category, array('delivery', 'engagement'), true);
$is_delivered = $delivery_successful ? 1 : 0;
$delivery_timestamp = $delivery_successful ? current_time('mysql') : null;

$raw_timestamp = $event_data['timestamp']
?? $event_data['updated_at_local']
?? $event_data['event_timestamp']
?? null;

$event_timestamp = current_time('mysql');

if (!empty($raw_timestamp)) {
if (is_numeric($raw_timestamp)) {
$epoch = (int) $raw_timestamp;
if ($epoch > 9999999999) {
$epoch = (int) ($epoch / 1000);
}
$event_timestamp = gmdate('Y-m-d H:i:s', $epoch);
} elseif (strtotime($raw_timestamp)) {
$event_timestamp = gmdate('Y-m-d H:i:s', strtotime($raw_timestamp));
}
}

if ($delivery_successful) {
$delivery_timestamp = $event_timestamp;
} else {
$delivery_timestamp = null;
}

$json_event_data = null;
if (!empty($event_data)) {
$payload = array_merge($event_data, array(
'provider' => $provider,
'normalized_category' => $category,
'recipient_email' => $email,
));

$json_event_data = wp_json_encode($payload);

if ($json_event_data === false) {
;
if (function_exists('ccsp_log')) {
ccsp_log('Analytics Error: JSON encoding failed while updating analytics.', array(
'provider' => $provider,
'category' => $category,
'email' => $email,
'error' => function_exists('json_last_error_msg') ? json_last_error_msg() : 'unknown',
), 'error');
}
$json_event_data = null;
}
}

$analytics_data = array(
'campaign_id' => $campaign_id,
'subscriber_id' => $subscriber_id,
'message_id' => $message_id,
'event_type' => $event_type,
'bounce_type' => in_array($category, array('bounce', 'soft_bounce', 'suppression'), true) ? 'hard_bounce' : '',
'event_data' => $json_event_data,
'event_timestamp' => $event_timestamp,
'is_delivered' => $is_delivered,
'delivery_timestamp' => $delivery_timestamp,
'provider_delivery_id' => $provider_delivery_id,
'provider_message_id' => $provider_message_id,
'created_at' => current_time('mysql'),
);

;

if ($delivery_successful && !empty($message_id)) {
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$existing_row = $wpdb->get_row($wpdb->prepare(
"SELECT id
FROM {$analytics_table}
WHERE message_id = %s
AND event_type IN ('sent', 'delivered')
ORDER BY event_timestamp DESC, created_at DESC
LIMIT 1",
$message_id
));

if ($existing_row) {
$update_result = $wpdb->update(
$analytics_table,
array(

'is_delivered' => 1,
'delivery_timestamp' => $event_timestamp,
'provider_delivery_id' => $provider_delivery_id,
'provider_message_id' => $provider_message_id,
'event_data' => $json_event_data,
),
array('id' => $existing_row->id)
);

if ($update_result === false) {
;
if (function_exists('ccsp_log')) {
ccsp_log('Analytics Error: failed to update delivery row.', array(
'message_id' => $message_id,
'provider' => $provider,
'email' => $email,
'sql_error' => $wpdb->last_error,
), 'error');
}
return false;
}

return true;
}
}

$insert_result = $wpdb->insert($analytics_table, $analytics_data);

if ($insert_result === false) {
;
if (function_exists('ccsp_log')) {
ccsp_log('Analytics Error: failed to insert webhook result.', array(
'message_id' => $message_id,
'provider' => $provider,
'category' => $category,
'email' => $email,
'payload' => $analytics_data,
'sql_error' => $wpdb->last_error,
), 'error');
}
return false;
}

return true;

} catch (\Throwable $e) {
;

if (function_exists('ccsp_log')) {
try {
ccsp_log('Analytics Exception: webhook analytics update failed.', array(
'provider' => $provider ?? '',
'category' => $normalized_event['category'] ?? '',
'email' => $email ?? '',
'error_msg' => $e->getMessage(),
'file' => $e->getFile(),
'line' => $e->getLine(),
'trace' => $e->getTraceAsString(),
), 'error');
} catch (\Throwable $log_error) {
;
}
}

return false;
}
}

private function get_status_for_category($category, $event_data = array()) {
switch ($category) {
case 'bounce':
return 'bounced';

case 'complaint':
return 'complained';

case 'unsubscribe':
return 'unsubscribed';

case 'suppression':
return 'bounced';

case 'soft_bounce':

$bounce_type = $event_data['bounce_type'] ?? '';
if ($bounce_type === 'Permanent') {
return 'bounced';
}
return null;

case 'delivery':
case 'engagement':
case 'system':
case 'subscriber_action':
default:
return null;
}
}

private function should_update_status($current_status, $new_status) {

if ($current_status === $new_status) {
return false;
}

$current_priority = $this->status_hierarchy[$current_status] ?? 99;
$new_priority = $this->status_hierarchy[$new_status] ?? 99;

return $new_priority < $current_priority;
}

private function get_activity_description($category, $event_data) {
switch ($category) {
case 'bounce':
$reason = $event_data['reason'] ?? $event_data['description'] ?? '';
$bounce_type = $event_data['bounce_type'] ?? '';
if ($bounce_type) {
return "Hard bounce ({$bounce_type}): " . trim($reason);
}
return 'Hard bounce detected: ' . trim($reason);

case 'soft_bounce':
$reason = $event_data['reason'] ?? $event_data['diagnostic_code'] ?? '';
return 'Soft bounce: ' . trim($reason);

case 'complaint':
$complaint_type = $event_data['complaint_type'] ?? '';
return 'Spam complaint received' . ($complaint_type ? " ({$complaint_type})" : '');

case 'unsubscribe':
return 'Unsubscribed via email provider';

case 'suppression':
return 'Added to suppression list';

case 'delivery':
return 'Email delivered successfully';

case 'engagement':
$type = !empty($event_data['event_type']) ? strtolower($event_data['event_type']) : '';
if (strpos($type, 'click') !== false) {
return 'Link clicked in email';
}
return 'Email opened';

default:
return ucfirst(str_replace('_', ' ', $category));
}
}

private function log_webhook_activity($subscriber, $normalized_event, $record, $event) {
try {
$metadata = array(
'provider' => $normalized_event['provider'],
'event_type' => $normalized_event['raw_type'],
'event_category' => $normalized_event['category'],
'webhook_log_id' => $record->id,
'webhook_received' => $record->received_at,
'provider_event_id' => $record->provider_event_id,
'source_ip' => $record->source_ip,
);

$this->enrich_metadata_provider_specific($metadata, $normalized_event['provider'], $event['event_data']);

$this->database->log_activity(array(
'subscriber_id' => $subscriber->id,
'action' => 'email_event_' . $normalized_event['category'],
'actor' => 'system',
'type' => 'email_event',
'severity' => $normalized_event['severity'],
'description' => sprintf(
'Webhook event from %s: %s for %s',
ucfirst($normalized_event['provider']),
ucfirst(str_replace('_', ' ', $normalized_event['category'])),
$subscriber->email ?? $event['email']
),
'metadata' => $metadata,
));

ccsp_log('Email provider webhook event processed', array(
'subscriber_id' => $subscriber->id,
'email' => $subscriber->email ?? $event['email'],
'provider' => $normalized_event['provider'],
'event_category' => $normalized_event['category'],
'event_type' => $normalized_event['raw_type'],
'webhook_log_id' => $record->id,
), 'info');

} catch (\Throwable $e) {
ccsp_log('Error logging webhook activity', array(
'error' => $e->getMessage(),
'subscriber_id' => $subscriber->id ?? null,
), 'warning');
}
}

private function enrich_metadata_provider_specific(&$metadata, $provider, $event_data) {
switch ($provider) {
case 'sendgrid':
$metadata['reason'] = $event_data['reason'] ?? '';
$metadata['status'] = $event_data['status'] ?? '';
$metadata['sg_event_id'] = $event_data['sg_event_id'] ?? '';
$metadata['bounce_type'] = $event_data['type'] ?? '';
$metadata['response'] = $event_data['response'] ?? '';
break;

case 'mailgun':
$metadata['reason'] = $event_data['reason'] ?? '';
$metadata['code'] = $event_data['code'] ?? '';
$metadata['description'] = $event_data['description'] ?? '';
$metadata['severity'] = $event_data['severity'] ?? '';
break;

case 'emailit':
$metadata['reason'] = $event_data['reason'] ?? '';
$metadata['event_id'] = $event_data['event_id'] ?? '';
$metadata['object_id'] = $event_data['object_id'] ?? '';
break;

case 'aws_ses':
$metadata['aws_event_type'] = $event_data['bounce_type'] ?? $event_data['complaint_type'] ?? '';
$metadata['bounce_sub_type'] = $event_data['bounce_sub_type'] ?? '';
$metadata['diagnostic_code'] = $event_data['diagnostic_code'] ?? '';
$metadata['feedback_id'] = $event_data['feedback_id'] ?? '';
break;

case 'postmark':
$metadata['bounce_type'] = $event_data['bounce_type'] ?? '';
$metadata['description'] = $event_data['description'] ?? '';
$metadata['details'] = $event_data['details'] ?? '';
$metadata['tag'] = $event_data['tag'] ?? '';
break;
}
}

private function log_unmatched_event($record, $event, $normalized_event) {
try {
$this->database->log_activity(array(
'subscriber_id' => null,
'action' => 'email_event_unmatched',
'actor' => 'system',
'type' => 'email_event',
'severity' => 'info',
'description' => sprintf(
'Unmatched webhook from %s: %s for %s',
ucfirst($normalized_event['provider']),
ucfirst(str_replace('_', ' ', $normalized_event['category'])),
$event['email']
),
'metadata' => array(
'provider' => $normalized_event['provider'],
'event_type' => $normalized_event['raw_type'],
'event_category' => $normalized_event['category'],
'email' => $event['email'],
'webhook_log_id' => $record->id,
'source_ip' => $record->source_ip,
),
));

} catch (\Throwable $e) {
ccsp_log('Error logging unmatched event', array(
'error' => $e->getMessage(),
), 'warning');
}
}

private function acquire_record_lock($record) {
try {
$wpdb = $this->database->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_email_provider_webhook_logs';

$reserved_key = wp_generate_password(64, false);
$now = current_time('mysql');

$locked = $wpdb->update(
$table,
array(
'status' => 'reserved',
'reserved_at' => $now,
'reserved_key' => $reserved_key,
),
array(
'id' => $record->id,
'status' => $record->status,
),
array('%s', '%s', '%s'),
array('%d', '%s')
);

if (!$locked) {
ccsp_log('Could not acquire lock on webhook record', array(
'record_id' => $record->id,
'current_status' => $record->status,
), 'warning');
return false;
}

$owner = $wpdb->get_var($wpdb->prepare(
"SELECT reserved_key FROM {$table} WHERE id = %d",
$record->id
));

if ($owner !== $reserved_key) {
ccsp_log('Lock acquisition race condition detected', array(
'record_id' => $record->id,
), 'warning');
return false;
}

return true;

} catch (\Throwable $e) {
ccsp_log('Error acquiring record lock', array(
'record_id' => $record->id ?? null,
'error' => $e->getMessage(),
), 'error');
return false;
}
}

private function mark_record_status($record_id, $status, $message = '') {
try {
$wpdb = $this->database->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_email_provider_webhook_logs';

$update_data = array(
'status' => $status,
'is_processed' => 1,
'processed_at' => current_time('mysql'),
);

if (!empty($message)) {
$update_data['last_error'] = substr($message, 0, 500);
}

$wpdb->update(
$table,
$update_data,
array('id' => $record_id),
array('%s', '%d', '%s', '%s'),
array('%d')
);

} catch (\Throwable $e) {
ccsp_log('Error marking webhook record status', array(
'record_id' => $record_id,
'error' => $e->getMessage(),
), 'error');
}
}

private function schedule_retry($record, $error = '') {
try {
$wpdb = $this->database->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_email_provider_webhook_logs';

$new_attempts = intval($record->attempts) + 1;
$max_attempts = intval($record->max_attempts);

if ($new_attempts >= $max_attempts) {

$wpdb->update(
$table,
array(
'status' => 'failed',
'attempts' => $new_attempts,
'is_processed' => 1,
'processed_at' => current_time('mysql'),
'last_error' => substr($error, 0, 500),
),
array('id' => $record->id),
array('%s', '%d', '%d', '%s', '%s'),
array('%d')
);

ccsp_log('Webhook processing permanently failed after max attempts', array(
'record_id' => $record->id,
'attempts' => $new_attempts,
'error' => $error,
), 'error');

} else {

$delay_minutes = min(pow(2, $new_attempts), self::MAX_BACKOFF_MINUTES);
$retry_time = gmdate('Y-m-d H:i:s', strtotime("+{$delay_minutes} minutes"));

$wpdb->update(
$table,
array(
'status' => 'pending',
'attempts' => $new_attempts,
'available_at' => $retry_time,
'reserved_key' => null,
'reserved_at' => null,
'last_error' => substr($error, 0, 500),
),
array('id' => $record->id),
array('%s', '%d', '%s', '%s', '%s', '%s'),
array('%d')
);

ccsp_log('Webhook processing retry scheduled', array(
'record_id' => $record->id,
'attempt' => $new_attempts,
'max_attempts' => $max_attempts,
'retry_at' => $retry_time,
'delay_minutes' => $delay_minutes,
'error' => $error,
), 'info');
}

} catch (\Throwable $e) {
ccsp_log('Error scheduling webhook retry', array(
'record_id' => $record->id ?? null,
'error' => $e->getMessage(),
), 'error');
}
}

public function cleanup_old_records($days_old = self::CLEANUP_RETENTION_DAYS, $batch_size = 500) {
try {
$wpdb = $this->database->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_email_provider_webhook_logs';

$cutoff_date = gmdate('Y-m-d H:i:s', strtotime("-{$days_old} days"));

$total_deleted = 0;

do {
$deleted = $wpdb->query($wpdb->prepare(
"DELETE FROM {$table}
WHERE status IN ('processed', 'ignored', 'failed')
AND processed_at < %s
LIMIT %d",
$cutoff_date,
$batch_size
));

$total_deleted += intval($deleted);

} while ($deleted >= $batch_size);

if ($total_deleted > 0) {
ccsp_log('Webhook records cleanup completed', array(
'deleted' => $total_deleted,
'days_old' => $days_old,
'cutoff' => $cutoff_date,
), 'info');
}

return $total_deleted;

} catch (\Throwable $e) {
ccsp_log('Error cleaning up old webhook records', array(
'error' => $e->getMessage(),
), 'error');
return 0;
}
}

public function reset_stuck_records($minutes_stuck = 10) {
try {
$wpdb = $this->database->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_email_provider_webhook_logs';

$cutoff = gmdate('Y-m-d H:i:s', strtotime("-{$minutes_stuck} minutes"));

$reset = $wpdb->query($wpdb->prepare(
"UPDATE {$table}
SET status = 'pending',
reserved_key = NULL,
reserved_at = NULL
WHERE status = 'reserved'
AND reserved_at < %s",
$cutoff
));

if ($reset > 0) {
ccsp_log('Stuck reserved webhook records reset', array(
'reset_count' => $reset,
'minutes_stuck' => $minutes_stuck,
), 'warning');
}

return intval($reset);

} catch (\Throwable $e) {
ccsp_log('Error resetting stuck webhook records', array(
'error' => $e->getMessage(),
), 'error');
return 0;
}
}

public function get_processing_stats() {
try {
$wpdb = $this->database->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_email_provider_webhook_logs';

$status_counts = $wpdb->get_results(
"SELECT status, COUNT(*) as count FROM {$table} GROUP BY status"
);

$provider_counts = $wpdb->get_results(
"SELECT provider, COUNT(*) as count FROM {$table}
WHERE status IN ('pending', 'failed') GROUP BY provider"
);

$category_counts = $wpdb->get_results(
"SELECT event_category, COUNT(*) as count FROM {$table}
WHERE status IN ('pending', 'failed') GROUP BY event_category"
);

$failed_count = $wpdb->get_var(
"SELECT COUNT(*) FROM {$table} WHERE status = 'failed' AND is_processed = 0"
);

$stuck_cutoff = gmdate('Y-m-d H:i:s', strtotime('-10 minutes'));
$stuck_count = $wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$table} WHERE status = 'reserved' AND reserved_at < %s",
$stuck_cutoff
));

return array(
'by_status' => $this->result_to_assoc($status_counts, 'status', 'count'),
'by_provider' => $this->result_to_assoc($provider_counts, 'provider', 'count'),
'by_category' => $this->result_to_assoc($category_counts, 'event_category', 'count'),
'failed_needing_attention' => intval($failed_count),
'stuck_reserved' => intval($stuck_count),
);

} catch (\Throwable $e) {
ccsp_log('Error getting processing stats', array(
'error' => $e->getMessage(),
), 'error');
return array();
}
}

private function result_to_assoc($results, $key_col, $val_col) {
$assoc = array();
foreach ($results as $row) {
$assoc[$row->$key_col] = intval($row->$val_col);
}
return $assoc;
}

private function get_event_severity($category) {
$error_categories = array('bounce', 'complaint', 'suppression');
$warning_categories = array('soft_bounce', 'unsubscribe');

if (in_array($category, $error_categories, true)) {
return 'error';
}

if (in_array($category, $warning_categories, true)) {
return 'warning';
}

return 'info';
}

public static function cron_process_webhooks() {
;
$processor = new self();

$processor->reset_stuck_records(10);

$processor->process_pending_webhooks(self::DEFAULT_BATCH_SIZE);
;
}
}

if (!function_exists('ccsp_cron_process_email_provider_webhooks')) {
function ccsp_cron_process_email_provider_webhooks() {
if (class_exists('CCSP_Email_Provider_Webhook_Process')) {
CCSP_Email_Provider_Webhook_Process::cron_process_webhooks();
}
}
}