<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Bounce_Handler {

private $supported_providers = array(
'sendgrid',
'mailgun',
'aws_ses',
'emailit',
'postmark',
);

private $database;

private $provider_secret_keys = array(
'sendgrid' => array('key' => 'sendgrid_api_key', 'option' => 'ccspmailer_sendgrid_api_key'),
'mailgun' => array('key' => 'mailgun_api_key', 'option' => 'ccspmailer_mailgun_api_key'),
'emailit' => array('key' => 'email_bounce_wh_secret_emailit', 'option' => null),
'postmark' => array('key' => 'email_bounce_wh_secret_postmark', 'option' => null),

);

const REPLAY_TOLERANCE = 300;

const MAILGUN_TIMESTAMP_TOLERANCE = 900;

const MAX_PROCESSING_ATTEMPTS = 3;

const MAX_PAYLOAD_SIZE = 262144;

const REPLAY_TRANSIENT_PREFIX = 'ccsp_wh_replay_';

private $allowed_event_types = array(
'sendgrid' => array(
'processed', 'deferred', 'delivered', 'delivered_jr',
'bounce', 'dropped', 'spamreport', 'open', 'click',
'unsubscribe', 'group_unsubscribe', 'group_resubscribe',
),
'mailgun' => array(
'accepted', 'rejected', 'delivered', 'failed',
'opened', 'clicked', 'unsubscribed', 'complained',
'stored', 'event',
),
'emailit' => array(
'email.sent', 'email.delivered', 'email.failed', 'email.bounced',
'email.complained', 'email.unsubscribed', 'email.opened',
'email.clicked', 'email.attempted', 'email.rejected',
'email.loaded', 'email.suppressed', 'email.accepted',
),
'aws_ses' => array(

'SubscriptionConfirmation', 'UnsubscribeConfirmation', 'Notification',

'Bounce', 'Complaint', 'Delivery', 'Send', 'Reject',
'RenderFailure', 'DeliveryDelay', 'Subscription',
),
'postmark' => array(
'Bounce', 'SpamComplaint', 'Open', 'Click', 'Delivery',
'SubscriptionChange', 'Inbound', 'Ping', 'Transit',
),
);

public function __construct() {
$this->database = new CCSP_Mailer_Database();
$this->register_webhook_routes();
}

public function register_webhook_routes() {
add_action('rest_api_init', array($this, 'register_routes'));
}

public function register_routes() {
foreach ($this->supported_providers as $provider) {
register_rest_route('ccsp-mailer/v1', "/webhook/bounce/{$provider}", array(
'methods' => array('POST'),
'callback' => array($this, 'handle_webhook'),
'permission_callback' => '__return_true',
));
}

register_rest_route('ccsp-mailer/v1', '/webhook/bounce/aws', array(
'methods' => array('POST'),
'callback' => array($this, 'handle_webhook'),
'permission_callback' => '__return_true',
));

ccsp_log('Webhook REST routes registered successfully', array(
'providers' => $this->supported_providers,
), 'info');
}

public function handle_webhook(\WP_REST_Request $request) {
$provider = '';
$source_ip = '';
$raw_body = '';
$headers = array();

try {

$route_params = $request->get_route();
preg_match('/\/bounce\/(\w+)/', $route_params, $matches);
$provider = isset($matches[1]) ? $matches[1] : '';

if ($provider === 'aws') {
$provider = 'aws_ses';
}

if (!in_array($provider, $this->supported_providers, true)) {
ccsp_log('Webhook rejected: unsupported provider', array(
'provider' => $provider,
'route' => $route_params,
), 'warning');

return new \WP_REST_Response(array(
'success' => false,
'message' => 'Unsupported provider',
), 400);
}

$raw_body = $request->get_body();
$headers = $request->get_headers();
$source_ip = $this->get_client_ip($request);

ccsp_log('Webhook received', array(
'provider' => $provider,
'source_ip' => $source_ip,
'body_size' => strlen($raw_body),
'content_type'=> $headers['content_type'][0] ?? '',
), 'info');

if ($request->get_method() !== 'POST') {
ccsp_log('Webhook rejected: invalid HTTP method', array(
'provider' => $provider,
'method' => $request->get_method(),
), 'warning');
return new \WP_REST_Response(array(
'success' => false,
'message' => 'Method not allowed',
), 405);
}

$body_length = strlen($raw_body);
if ($body_length <= 0 || $body_length > self::MAX_PAYLOAD_SIZE) {
ccsp_log('Webhook rejected: invalid payload size', array(
'provider' => $provider,
'body_size' => $body_length,
'max_size' => self::MAX_PAYLOAD_SIZE,
), 'warning');
return new \WP_REST_Response(array(
'success' => false,
'message' => 'Invalid payload size',
), 413);
}

$content_type_check = $this->validate_content_type($provider, $headers);
if (!$content_type_check['valid']) {
ccsp_log('Webhook rejected: invalid Content-Type', array(
'provider' => $provider,
'content_type' => $content_type_check['received'],
'expected' => $content_type_check['expected'],
), 'warning');
return new \WP_REST_Response(array(
'success' => false,
'message' => 'Unsupported Content-Type',
), 415);
}

$ts_meta = $this->extract_timestamp_meta($provider, $headers);
if (!$ts_meta['supported']) {

ccsp_log('Webhook: provider has no timestamp header; skipping step 4/6', array(
'provider' => $provider,
), 'info');
} else {
if (!$ts_meta['valid_format']) {
ccsp_log('Webhook rejected: invalid timestamp format', array(
'provider' => $provider,
'header' => $ts_meta['header_name'],
'received' => $ts_meta['raw'],
), 'warning');
return new \WP_REST_Response(array(
'success' => false,
'message' => 'Invalid timestamp',
), 400);
}
}

$signature_valid = $this->verify_signature($provider, $raw_body, $headers, $request);
if (!$signature_valid) {
ccsp_log('Webhook rejected: signature verification failed', array(
'provider' => $provider,
'source_ip' => $source_ip,
), 'warning');
return new \WP_REST_Response(array(
'success' => false,
'message' => 'Signature verification failed',
), 401);
}

if ($ts_meta['supported'] && $ts_meta['valid_format']) {
$tolerance = ($provider === 'mailgun')
? self::MAILGUN_TIMESTAMP_TOLERANCE
: self::REPLAY_TOLERANCE;

$delta = abs(time() - intval($ts_meta['value']));
if ($delta > $tolerance) {
ccsp_log('Webhook rejected: timestamp outside tolerance', array(
'provider' => $provider,
'delta' => $delta,
'tolerance' => $tolerance,
), 'warning');
return new \WP_REST_Response(array(
'success' => false,
'message' => 'Timestamp out of tolerance',
), 401);
}
}

$replay_token = $this->build_replay_token($provider, $headers, $ts_meta, $raw_body);
if ($replay_token !== null) {
$transient_key = self::REPLAY_TRANSIENT_PREFIX . $provider . '_' . $replay_token;
$existing = get_transient($transient_key);
if (false !== $existing) {
ccsp_log('Webhook rejected: replay attack detected', array(
'provider' => $provider,
'token' => $replay_token,
), 'warning');
return new \WP_REST_Response(array(
'success' => false,
'message' => 'Replay detected',
), 401);
}

$ttl = ($provider === 'mailgun')
? self::MAILGUN_TIMESTAMP_TOLERANCE
: self::REPLAY_TOLERANCE;
set_transient($transient_key, 1, $ttl + 60);
}

$payload = json_decode($raw_body, true);
if (!is_array($payload)) {
ccsp_log('Webhook rejected: invalid JSON payload', array(
'provider' => $provider,
), 'warning');
return new \WP_REST_Response(array(
'success' => false,
'message' => 'Invalid JSON payload',
), 400);
}

$fields_check = $this->validate_required_fields($provider, $payload, $headers);
if (!$fields_check['valid']) {
ccsp_log('Webhook rejected: missing required fields', array(
'provider' => $provider,
'missing' => $fields_check['missing'],
), 'warning');
return new \WP_REST_Response(array(
'success' => false,
'message' => 'Missing required fields',
), 400);
}

$event_info = $this->extract_event_info($provider, $payload);

if (!$this->validate_event_type($provider, $event_info['event_type'])) {
ccsp_log('Webhook rejected: unsupported event type', array(
'provider' => $provider,
'event_type' => $event_info['event_type'],
), 'warning');
return new \WP_REST_Response(array(
'success' => false,
'message' => 'Unsupported event type',
), 400);
}

$event_hash = hash('sha256', $raw_body);
$dup_check = $this->check_duplicate($event_info['provider_event_id'], $event_hash);
if ($dup_check['duplicate']) {
ccsp_log('Duplicate webhook event detected; returning existing id', array(
'provider' => $provider,
'event_hash' => $event_hash,
'existing_id' => $dup_check['existing_id'],
), 'info');
return new \WP_REST_Response(array(
'success' => true,
'message' => 'Duplicate webhook ignored',
'webhook_log_id' => $dup_check['existing_id'],
), 200);
}

if ($provider === 'aws_ses' && ($payload['Type'] ?? '') === 'SubscriptionConfirmation') {
$this->confirm_aws_sns_subscription($payload);
$this->store_webhook_event($provider, $payload, $headers, $source_ip, $raw_body, $event_info, $event_hash);
ccsp_log('AWS SNS subscription confirmed', array(
'topic_arn' => $payload['TopicArn'] ?? '',
'message_id' => $payload['MessageId'] ?? '',
), 'info');
return new \WP_REST_Response(array(
'success' => true,
'message' => 'Subscription confirmed',
), 200);
}

$result = $this->store_webhook_event(
$provider, $payload, $headers, $source_ip, $raw_body, $event_info, $event_hash
);

if (!$result) {
ccsp_log('Failed to store webhook event (database error)', array(
'provider' => $provider,
), 'error');

return new \WP_REST_Response(array(
'success' => true,
'message' => 'Webhook received',
'queued' => false,
), 202);
}

ccsp_log('Webhook event stored for processing', array(
'provider' => $provider,
'webhook_log_id' => $result,
), 'success');

return new \WP_REST_Response(array(
'success' => true,
'message' => 'Webhook received and queued for processing',
'webhook_log_id' => $result,
), 202);

} catch (\Throwable $e) {
ccsp_log('Webhook handler exception', array(
'provider' => $provider,
'error' => $e->getMessage(),
'file' => $e->getFile(),
'line' => $e->getLine(),
), 'error');

return new \WP_REST_Response(array(
'success' => false,
'message' => 'Internal server error',
), 500);
}
}

private function validate_content_type($provider, $headers) {
$received = $headers['content_type'][0] ?? '';
$received = strtolower(trim(explode(';', $received)[0]));

$expected_map = array(
'sendgrid' => array('application/json'),
'mailgun' => array('application/json', 'application/x-www-form-urlencoded', 'multipart/form-data'),
'aws_ses' => array('application/json', 'text/plain'),
'emailit' => array('application/json'),
'postmark' => array('application/json'),
);

$expected = $expected_map[$provider] ?? array();
$valid = in_array($received, $expected, true);

return array(
'valid' => $valid,
'received' => $received,
'expected' => $expected,
);
}

private function extract_timestamp_meta($provider, $headers) {
$map = array(
'sendgrid' => 'x-twilio-email-event-webhook-timestamp',
'mailgun' => null,
'emailit' => 'x_emailit_timestamp',
'postmark' => null,
'aws_ses' => null,
);

$header_name = $map[$provider] ?? null;

if ($header_name === null) {
return array(
'supported' => false,
'valid_format' => false,
'value' => 0,
'raw' => '',
'header_name' => '',
);
}

$raw = $headers[$header_name][0] ?? '';
if ($raw === '') {
return array(
'supported' => true,
'valid_format' => false,
'value' => 0,
'raw' => '',
'header_name' => $header_name,
);
}

$valid = is_string($raw) && ctype_digit(trim($raw));

return array(
'supported' => true,
'valid_format' => $valid,
'value' => $valid ? intval($raw) : 0,
'raw' => $raw,
'header_name' => $header_name,
);
}

private function build_replay_token($provider, $headers, $ts_meta, $raw_body) {
$sig = $this->get_signature_header_value($provider, $headers);
if ($sig === '') {

if ($provider === 'mailgun' || $provider === 'aws_ses') {
return hash('sha256', $provider . '|' . hash('sha256', $raw_body));
}
return null;
}
$ts = $ts_meta['valid_format'] ? (string) $ts_meta['value'] : '';
return hash('sha256', $provider . '|' . $sig . '|' . $ts);
}

private function get_signature_header_value($provider, $headers) {
switch ($provider) {
case 'sendgrid':
return $headers['x-twilio-email-event-webhook-signature'][0] ?? '';
case 'emailit':
return $headers['x_emailit_signature'][0] ?? '';
case 'postmark':
return $headers['x-postmark-hmac-sha256'][0]
?? $headers['x-postmark-hmac'][0]
?? '';
case 'mailgun':
case 'aws_ses':
default:
return '';
}
}

private function validate_required_fields($provider, $payload, $headers) {
$missing = array();

switch ($provider) {
case 'sendgrid':

if (!isset($payload[0]) || !is_array($payload[0])) {
$missing[] = 'events[0]';
break;
}
foreach (array('event') as $field) {
if (!isset($payload[0][$field])) {
$missing[] = "events[0].{$field}";
}
}
break;

case 'mailgun':

$is_json = stripos($headers['content_type'][0] ?? '', 'application/json') !== false;
if ($is_json) {
if (!isset($payload['signature']['signature'])) $missing[] = 'signature.signature';
if (!isset($payload['signature']['timestamp'])) $missing[] = 'signature.timestamp';
if (!isset($payload['signature']['token'])) $missing[] = 'signature.token';
if (!isset($payload['event-data']['event'])) $missing[] = 'event-data.event';
}

break;

case 'emailit':
$event = isset($payload[0]) && is_array($payload[0]) ? $payload[0] : $payload;
foreach (array('type') as $field) {
if (!isset($event[$field])) $missing[] = $field;
}
break;

case 'aws_ses':
foreach (array('Type', 'MessageId') as $field) {
if (!isset($payload[$field])) $missing[] = $field;
}

if (($payload['Type'] ?? '') === 'Notification') {
if (!isset($payload['Message'])) {
$missing[] = 'Message';
} else {
$msg = json_decode($payload['Message'], true);
if (!is_array($msg) || !isset($msg['eventType'])) {
$missing[] = 'Message.eventType';
}
}
}
break;

case 'postmark':
$event = isset($payload[0]) && is_array($payload[0]) ? $payload[0] : $payload;
foreach (array('RecordType') as $field) {
if (!isset($event[$field])) $missing[] = $field;
}
break;
}

return array(
'valid' => empty($missing),
'missing' => $missing,
);
}

private function validate_event_type($provider, $event_type) {
if ($event_type === '') {
return false;
}
$allowed = $this->allowed_event_types[$provider] ?? array();
return in_array($event_type, $allowed, true);
}

private function check_duplicate($provider_event_id, $event_hash) {
try {
$wpdb = $this->database->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_email_provider_webhook_logs';

$row = $wpdb->get_row($wpdb->prepare(
"SELECT id FROM {$table}
WHERE event_hash = %s
AND status <> 'failed'
LIMIT 1",
$event_hash
));

if ($row) {
return array('duplicate' => true, 'existing_id' => (int) $row->id);
}

if (!empty($provider_event_id)) {
$row = $wpdb->get_row($wpdb->prepare(
"SELECT id FROM {$table}
WHERE provider_event_id = %s
AND status <> 'failed'
LIMIT 1",
$provider_event_id
));
if ($row) {
return array('duplicate' => true, 'existing_id' => (int) $row->id);
}
}

return array('duplicate' => false, 'existing_id' => null);

} catch (\Throwable $e) {
ccsp_log('Duplicate check error', array(
'error' => $e->getMessage(),
), 'warning');
return array('duplicate' => false, 'existing_id' => null);
}
}

private function verify_signature($provider, $raw_body, $headers, \WP_REST_Request $request) {
try {
switch ($provider) {
case 'sendgrid':
return $this->verify_sendgrid_signature($raw_body, $headers);
case 'mailgun':
return $this->verify_mailgun_signature($raw_body, $headers, $request);
case 'emailit':
return $this->verify_emailit_signature($raw_body, $headers);
case 'aws_ses':
return $this->verify_aws_sns_signature($raw_body, $headers);
case 'postmark':
return $this->verify_postmark_signature($raw_body, $headers);
default:
ccsp_log('Unknown provider for signature verification', array(
'provider' => $provider,
), 'warning');
return false;
}
} catch (\Throwable $e) {
ccsp_log('Signature verification error', array(
'provider' => $provider,
'error' => $e->getMessage(),
), 'warning');
return false;
}
}

private function get_provider_secret($provider) {
if (!isset($this->provider_secret_keys[$provider])) {
return '';
}
$mapping = $this->provider_secret_keys[$provider];
$key = $mapping['key'];
$option = $mapping['option'];

if ($option !== null) {
return $this->database->get_setting_op($key, $option, '');
}
return $this->database->get_setting_op($key);
}

private function verify_sendgrid_signature($raw_body, $headers) {
try {
$sendgrid_key = $this->get_provider_secret('sendgrid');
if (empty($sendgrid_key)) {
ccsp_log('SendGrid webhook rejected: API key not configured', array(), 'error');
return false;
}

$signature = $headers['x-twilio-email-event-webhook-signature'][0] ?? '';
$timestamp = $headers['x-twilio-email-event-webhook-timestamp'][0] ?? '';

if (empty($signature) || empty($timestamp)) {
ccsp_log('SendGrid webhook rejected: missing signature or timestamp header', array(), 'warning');
return false;
}

$signed_content = $timestamp . $raw_body;

$computed_signature = base64_encode(
hash_hmac('sha256', $signed_content, $sendgrid_key, true)
);

return hash_equals($computed_signature, $signature);

} catch (\Throwable $e) {
ccsp_log('SendGrid signature validation error', array(
'error' => $e->getMessage(),
), 'error');
return false;
}
}

private function verify_mailgun_signature($raw_body, $headers, \WP_REST_Request $request) {
try {
$mailgun_key = $this->get_provider_secret('mailgun');
if (empty($mailgun_key)) {
ccsp_log('Mailgun webhook rejected: API key not configured', array(), 'error');
return false;
}

$timestamp = '';
$token = '';
$signature = '';

$content_type = $headers['content_type'][0] ?? '';

if (stripos($content_type, 'application/json') !== false) {
$payload = json_decode($raw_body, true);
if (!is_array($payload)) {
ccsp_log('Mailgun webhook rejected: invalid JSON payload', array(), 'warning');
return false;
}
$sig_data = $payload['signature'] ?? array();
$timestamp = $sig_data['timestamp'] ?? '';
$token = $sig_data['token'] ?? '';
$signature = $sig_data['signature'] ?? '';
} else {

$post_data = $request->get_body_params();
if (empty($post_data)) {
parse_str($raw_body, $post_data);
}
$timestamp = $post_data['timestamp'] ?? '';
$token = $post_data['token'] ?? '';
$signature = $post_data['signature'] ?? '';
}

if (empty($timestamp) || empty($token) || empty($signature)) {
ccsp_log('Mailgun webhook rejected: missing signature components', array(
'has_timestamp' => !empty($timestamp),
'has_token' => !empty($token),
'has_signature' => !empty($signature),
), 'warning');
return false;
}

$request_time = intval($timestamp);
$current_time = time();
if (abs($current_time - $request_time) > self::MAILGUN_TIMESTAMP_TOLERANCE) {
ccsp_log('Mailgun webhook rejected: timestamp too old', array(
'age_seconds' => abs($current_time - $request_time),
), 'warning');
return false;
}

$signed_content = $timestamp . $token;
$computed_signature = hash_hmac('sha256', $signed_content, $mailgun_key);

return hash_equals($computed_signature, $signature);

} catch (\Throwable $e) {
ccsp_log('Mailgun signature validation error', array(
'error' => $e->getMessage(),
), 'error');
return false;
}
}

private function verify_emailit_signature($raw_body, $headers) {
try {
$signing_secret = $this->database->get_setting_op('email_bounce_wh_secret_by_emailit');
if (empty($signing_secret)) {
ccsp_log('EmailIt webhook rejected: signing secret not configured', array(), 'error');
return false;
}

$signature = $headers['x_emailit_signature'][0] ?? '';
$timestamp = $headers['x_emailit_timestamp'][0] ?? '';

if (empty($signature) || empty($timestamp)) {
ccsp_log('EmailIt webhook rejected: missing signature or timestamp header', array(), 'warning');
return false;
}

$signed_payload = "{$timestamp}.{$raw_body}";
$computed_hash = hash_hmac('sha256', $signed_payload, $signing_secret);

return hash_equals($computed_hash, $signature);

} catch (\Throwable $e) {
ccsp_log('EmailIt signature validation error', array(
'error' => $e->getMessage(),
), 'error');
return false;
}
}

private function verify_aws_sns_signature($raw_body, $headers) {
try {
$message_type = $headers['x-amz-sns-message-type'][0] ?? '';

if (empty($message_type)) {
ccsp_log(
'AWS webhook rejected: missing SNS message-type header',
array(),
'warning'
);
return false;
}

$params = json_decode($raw_body, true);
if (!is_array($params)) {
ccsp_log('AWS SNS webhook rejected: invalid JSON', array(), 'warning');
return false;
}

$signature = $params['Signature'] ?? '';
$cert_url = $params['SigningCertUrl'] ?? '';
$sig_version = $params['SignatureVersion'] ?? '';
$ts_raw = $params['Timestamp'] ?? '';

if (empty($signature) || empty($cert_url)) {
ccsp_log('AWS SNS webhook rejected: missing signature or cert URL', array(), 'warning');
return false;
}

if ($sig_version !== '1' && $sig_version !== '2') {
ccsp_log('AWS SNS webhook rejected: unsupported signature version', array(
'version' => $sig_version,
), 'warning');
return false;
}

$cert_host = wp_parse_url($cert_url, PHP_URL_HOST);
if (!$cert_host || !preg_match('/\.amazonaws\.com$/', $cert_host)) {
ccsp_log('AWS SNS webhook rejected: invalid cert URL host', array(
'host' => $cert_host,
), 'warning');
return false;
}
if (wp_parse_url($cert_url, PHP_URL_SCHEME) !== 'https') {
ccsp_log('AWS SNS webhook rejected: cert URL not HTTPS', array(), 'warning');
return false;
}

$cert_response = wp_remote_get($cert_url, array(
'timeout' => 10,
'sslverify' => true,
));
if (is_wp_error($cert_response)) {
ccsp_log('AWS SNS webhook rejected: failed to download certificate', array(
'error' => $cert_response->get_error_message(),
), 'error');
return false;
}
$cert_pem = wp_remote_retrieve_body($cert_response);
if (empty($cert_pem)) {
ccsp_log('AWS SNS webhook rejected: empty certificate', array(), 'error');
return false;
}

if (!empty($ts_raw)) {
$ts_unix = strtotime($ts_raw);
if ($ts_unix !== false && abs(time() - $ts_unix) > self::REPLAY_TOLERANCE) {
ccsp_log('AWS SNS webhook rejected: Timestamp outside tolerance', array(
'delta' => abs(time() - $ts_unix),
), 'warning');
return false;
}
}

$message_to_verify = $this->build_aws_sns_message_to_verify($params);

$pubkey = openssl_pkey_get_public($cert_pem);
if (!$pubkey) {
ccsp_log('AWS SNS webhook rejected: invalid certificate PEM', array(), 'error');
return false;
}

$algorithm = ($sig_version === '2') ? OPENSSL_ALGO_SHA256 : 'sha256WithRSAEncryption';

$result = openssl_verify(
$message_to_verify,
base64_decode($signature),
$pubkey,
$algorithm
);

if (is_resource($pubkey)) {

unset($pubkey);
}

if ($result !== 1) {
ccsp_log('AWS SNS webhook rejected: signature mismatch', array(), 'warning');
return false;
}

return true;

} catch (\Throwable $e) {
ccsp_log('AWS SNS signature validation error', array(
'error' => $e->getMessage(),
), 'error');
return false;
}
}

private function build_aws_sns_message_to_verify($params) {
$type = $params['Type'] ?? '';

if ($type === 'SubscriptionConfirmation' || $type === 'UnsubscribeConfirmation') {
$fields = array('Message', 'MessageId', 'SubscribeURL', 'Timestamp', 'Token', 'TopicArn', 'Type');
} else {
$fields = array('Message', 'MessageId', 'Subject', 'Timestamp', 'TopicArn', 'Type');
}

$message = '';
foreach ($fields as $field) {
if (isset($params[$field])) {
$message .= $field . "\n" . $params[$field] . "\n";
}
}
return $message;
}

private function confirm_aws_sns_subscription($params) {
try {
$subscribe_url = $params['SubscribeURL'] ?? '';
if (empty($subscribe_url)) {
ccsp_log('AWS SNS subscription confirmation: no SubscribeURL', array(), 'error');
return false;
}

$url_host = wp_parse_url($subscribe_url, PHP_URL_HOST);
if (!$url_host || !preg_match('/\.amazonaws\.com$/', $url_host)) {
ccsp_log('AWS SNS subscription confirmation: invalid SubscribeURL host', array(
'host' => $url_host,
), 'error');
return false;
}

$response = wp_remote_get($subscribe_url, array(
'timeout' => 15,
'sslverify' => true,
));
if (is_wp_error($response)) {
ccsp_log('AWS SNS subscription confirmation failed', array(
'error' => $response->get_error_message(),
), 'error');
return false;
}

ccsp_log('AWS SNS subscription confirmed successfully', array(
'topic_arn' => $params['TopicArn'] ?? '',
'message_id' => $params['MessageId'] ?? '',
), 'info');
return true;

} catch (\Throwable $e) {
ccsp_log('AWS SNS subscription confirmation error', array(
'error' => $e->getMessage(),
), 'error');
return false;
}
}

private function verify_postmark_signature($raw_body, $headers) {
try {
$postmark_secret = $this->get_provider_secret('postmark');
if (empty($postmark_secret)) {
ccsp_log('Postmark webhook rejected: webhook secret not configured', array(), 'error');
return false;
}

$signature = $headers['x-postmark-hmac-sha256'][0]
?? $headers['x-postmark-hmac'][0]
?? '';

if (empty($signature)) {
ccsp_log('Postmark webhook rejected: missing HMAC header', array(), 'warning');
return false;
}

$computed_signature = base64_encode(
hash_hmac('sha256', $raw_body, $postmark_secret, true)
);

return hash_equals($computed_signature, $signature);

} catch (\Throwable $e) {
ccsp_log('Postmark signature validation error', array(
'error' => $e->getMessage(),
), 'error');
return false;
}
}

private function store_webhook_event($provider, $payload, $headers, $source_ip, $raw_body, $event_info = null, $event_hash = null) {
try {
$wpdb = $this->database->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_email_provider_webhook_logs';

if (empty($event_hash)) {
$event_hash = hash('sha256', $raw_body);
}
if (!is_array($event_info)) {
$event_info = $this->extract_event_info($provider, $payload);
}

$event_category = $this->determine_event_category($event_info['event_type'], $provider);
$priority = $this->determine_event_priority($event_category);
$now = current_time('mysql');

$insert_data = array(
'provider' => $provider,
'provider_event_id' => $event_info['provider_event_id'],
'event_hash' => $event_hash,
'event_type' => $event_info['event_type'],
'event_category' => $event_category,
'priority' => $priority,
'status' => 'pending',
'attempts' => 0,
'max_attempts' => self::MAX_PROCESSING_ATTEMPTS,
'payload' => json_encode($payload),
'headers' => json_encode($headers),
'signature' => $event_info['signature'],
'source_ip' => $source_ip,
'received_at' => $now,
'available_at' => $now,
'is_processed' => 0,
);

$format = array(
'%s', '%s', '%s', '%s', '%s',
'%d', '%s', '%d', '%d',
'%s', '%s', '%s', '%s',
'%s', '%s', '%d',
);

$inserted = $wpdb->insert($table, $insert_data, $format);
if (!$inserted) {
ccsp_log('Database insert failed for webhook event', array(
'provider' => $provider,
'db_error' => $wpdb->last_error,
), 'error');
return false;
}

return $wpdb->insert_id;

} catch (\Throwable $e) {
ccsp_log('Error storing webhook event', array(
'error' => $e->getMessage(),
'provider' => $provider,
), 'error');
return false;
}
}

private function extract_event_info($provider, $payload) {
$info = array(
'event_type' => '',
'provider_event_id' => '',
'signature' => '',
);

switch ($provider) {
case 'sendgrid':
if (is_array($payload) && isset($payload[0]) && is_array($payload[0])) {
$info['event_type'] = $payload[0]['event'] ?? '';
$info['provider_event_id'] = $payload[0]['sg_event_id'] ?? '';
}
break;

case 'mailgun':
$event_data = $payload['event-data'] ?? $payload;
$info['event_type'] = $event_data['event'] ?? ($payload['event'] ?? '');
$info['provider_event_id'] = $event_data['id'] ?? ($payload['id'] ?? '');
$sig_data = $payload['signature'] ?? array();
if (!empty($sig_data['signature'])) {
$info['signature'] = substr($sig_data['signature'], 0, 64);
}
break;

case 'emailit':
if (is_array($payload) && isset($payload[0]) && is_array($payload[0])) {
$info['event_type'] = $payload[0]['type'] ?? '';
$info['provider_event_id'] = $payload[0]['event_id'] ?? '';
} else {
$info['event_type'] = $payload['type'] ?? '';
$info['provider_event_id'] = $payload['event_id'] ?? '';
}
break;

case 'aws_ses':
$type = $payload['Type'] ?? '';
if ($type === 'SubscriptionConfirmation' || $type === 'UnsubscribeConfirmation') {
$info['event_type'] = $type;
$info['provider_event_id'] = $payload['MessageId'] ?? '';
} elseif ($type === 'Notification') {
$message = json_decode($payload['Message'] ?? '{}', true);
$info['event_type'] = $message['eventType'] ?? '';
$info['provider_event_id'] = $message['mail']['messageId'] ?? '';
}
break;

case 'postmark':
if (isset($payload[0]) && is_array($payload[0])) {
$info['event_type'] = $payload[0]['RecordType'] ?? '';
$info['provider_event_id'] = $payload[0]['MessageID'] ?? '';
} else {
$info['event_type'] = $payload['RecordType'] ?? '';
$info['provider_event_id'] = $payload['MessageID'] ?? '';
}
break;
}

return $info;
}

private function determine_event_category($event_type, $provider) {
if (empty($event_type)) {
return 'unknown';
}

$event_lower = strtolower($event_type);

$category_map = array(

'bounce' => 'bounce',
'bounced' => 'bounce',
'hardbounce' => 'bounce',
'email.bounced' => 'bounce',
'email.failed' => 'bounce',
'email.rejected' => 'bounce',
'dropped' => 'suppression',
'email.suppressed' => 'suppression',
'suppression.created' => 'suppression',

'softbounce' => 'soft_bounce',
'deferred' => 'soft_bounce',
'temporary_failure' => 'soft_bounce',
'email.attempted' => 'soft_bounce',
'deliverydelay' => 'soft_bounce',

'complaint' => 'complaint',
'complained' => 'complaint',
'spamcomplaint' => 'complaint',
'spamreport' => 'complaint',
'email.complained' => 'complaint',

'unsubscribe' => 'unsubscribe',
'unsubscribed' => 'unsubscribe',
'group_unsubscribe' => 'unsubscribe',
'email.unsubscribed' => 'unsubscribe',
'subscriptionchange' => 'unsubscribe',

'delivered' => 'delivery',
'delivery' => 'delivery',
'email.delivered' => 'delivery',
'email.accepted' => 'delivery',
'accepted' => 'delivery',
'processed' => 'delivery',
'email.sent' => 'delivery',
'send' => 'delivery',

'open' => 'engagement',
'opened' => 'engagement',
'click' => 'engagement',
'clicked' => 'engagement',
'email.opened' => 'engagement',
'email.clicked' => 'engagement',
'email.loaded' => 'engagement',

'subscriptionconfirmation' => 'system',
'unsubscribeconfirmation' => 'system',
);

if (isset($category_map[$event_lower])) {
return $category_map[$event_lower];
}

if (strpos($event_lower, 'domain.') === 0
|| strpos($event_lower, 'template.') === 0
|| strpos($event_lower, 'email_verification.') === 0
) {
return 'system';
}
if (strpos($event_lower, 'audience.') === 0
|| strpos($event_lower, 'contact.') === 0
) {
return 'system';
}
if (strpos($event_lower, 'subscriber.') === 0) {
return 'subscriber_action';
}
if (strpos($event_lower, 'suppression.') === 0) {
return 'suppression';
}

if ($event_type === 'Bounce') return 'bounce';
if ($event_type === 'Complaint') return 'complaint';
if ($event_type === 'Delivery') return 'delivery';
if ($event_type === 'Send') return 'delivery';
if ($event_type === 'Reject') return 'bounce';
if ($event_type === 'Rendering Failure') return 'bounce';
if ($event_type === 'SpamComplaint') return 'complaint';

return 'unknown';
}

private function determine_event_priority($category) {
$priorities = array(
'bounce' => 1,
'complaint' => 2,
'soft_bounce' => 3,
'suppression' => 4,
'unsubscribe' => 5,
'delivery' => 6,
'engagement' => 7,
'subscriber_action' => 8,
'system' => 9,
'unknown' => 10,
);
return isset($priorities[$category]) ? $priorities[$category] : 10;
}

private function get_client_ip(\WP_REST_Request $request) {
$headers = $request->get_headers();

if (!empty($headers['cf-connecting-ip'])) {
return sanitize_text_field($headers['cf-connecting-ip'][0]);
}
if (!empty($headers['x-forwarded-for'])) {
$ips = array_map('trim', explode(',', $headers['x-forwarded-for'][0]));
return sanitize_text_field($ips[0]);
}
if (!empty($headers['x-client-ip'])) {
return sanitize_text_field($headers['x-client-ip'][0]);
}
return sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}
}

if (class_exists('CCSP_Mailer_Database')) {
new CCSP_Bounce_Handler();
}