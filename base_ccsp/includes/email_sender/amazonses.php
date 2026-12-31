<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Mailer_SES {

private $config;

private $database;

private $last_error = '';

public function __construct($config = array()) {
try {
if (empty($config['access_key_id'])) {
throw new Exception(__('AWS Access Key ID not configured', 'ccsp-mailer'));
}

if (empty($config['secret_access_key'])) {
throw new Exception(__('AWS Secret Access Key not configured', 'ccsp-mailer'));
}

if (empty($config['region'])) {
throw new Exception(__('AWS region not configured', 'ccsp-mailer'));
}

if (empty($config['from_email'])) {
throw new Exception(__('SES from_email not configured', 'ccsp-mailer'));
}

if (empty($config['from_name'])) {
$config['from_name'] = get_bloginfo('name');
}

$region = isset( $config['region'] ) ? $config['region'] : 'us-east-1';

$this->config = wp_parse_args(
$config,
array(
'access_key_id' => '',
'secret_access_key' => '',
'region' => 'us-east-1',
'from_email' => '',
'from_name' => '',
// phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- AWS SES API endpoint URL, not an offloaded static asset.
'api_base_url' => 'https://email.' . $region . '.amazonaws.com',
)
);

$this->database = new CCSP_Mailer_Database();

ccsp_log('[CCSP Mailer SES] Configuration initialized for region: ' . $this->config['region']);

} catch ( Exception $e ) {
ccsp_log( '[CCSP Mailer SES] Constructor Error: ' . $e->getMessage() );
// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception code is cast to int and previous exception is an Exception instance.
throw new Exception( esc_html( $e->getMessage() ), (int) $e->getCode(), $e );
}

}

public function send_email($email_data) {
$response_code = 0;
$body = '';
$attachments_payload = array();
$attachments_skipped = array();

try {
if (!is_array($email_data)) {
throw new Exception(__('Email data must be array', 'ccsp-mailer'));
}

$to_list = $email_data['email_to'] ?? array();
$subject = $email_data['email_subject'] ?? '';
$html = $email_data['email_body'] ?? '';

if (is_string($to_list)) {
$to_list = array($to_list);
}

if (empty($to_list) || empty($subject) || empty($html)) {
throw new Exception(__('Email data missing required fields', 'ccsp-mailer'));
}

$send_plain_text = isset($email_data['send_plain_text'])
? boolval($email_data['send_plain_text'])
: true;

$text = '';
if ($send_plain_text && !empty($email_data['email_text'])) {
$text = $email_data['email_text'];
}

$from_name = $email_data['from_name'] ?? $this->config['from_name'] ?? '';
$from_email = $email_data['from_email'] ?? $this->config['from_email'] ?? '';

$from_formatted = !empty($from_name)
? "{$from_name} <{$from_email}>"
: $from_email;

$data = array(
'Source' => $from_formatted,
'Destination' => array(
'ToAddresses' => $to_list,
),
'Message' => array(
'Subject' => array(
'Data' => $subject,
'Charset' => 'UTF-8',
),
'Body' => array(
'Html' => array(
'Data' => $html,
'Charset' => 'UTF-8',
),
),
),
);

if ($send_plain_text && !empty($text)) {
$data['Message']['Body']['Text'] = array(
'Data' => $text,
'Charset' => 'UTF-8',
);
}

if (!empty($email_data['email_reply_to'])) {
$data['ReplyToAddresses'] = array($email_data['email_reply_to']);
}

if (!empty($email_data['email_cc'])) {
$cc_list = is_array($email_data['email_cc'])
? $email_data['email_cc']
: array($email_data['email_cc']);
if (!empty($cc_list)) {
$data['Destination']['CcAddresses'] = $cc_list;
}
}

if (!empty($email_data['email_bcc'])) {
$bcc_list = is_array($email_data['email_bcc'])
? $email_data['email_bcc']
: array($email_data['email_bcc']);
if (!empty($bcc_list)) {
$data['Destination']['BccAddresses'] = $bcc_list;
}
}

if (!empty($email_data['headers']) && is_array($email_data['headers'])) {
foreach ($email_data['headers'] as $key => $value) {
$data['Message']['Headers'][] = array(
'Name' => $key,
'Value' => $value,
);
}
}

if (!empty($email_data['attachments'])) {
$attachment_result = $this->process_attachments($email_data['attachments']);
$attachments_payload = $attachment_result['attachments'];
$attachments_skipped = $attachment_result['skipped'];

if (!empty($attachments_payload)) {

}
}

ccsp_log('[CCSP Mailer SES] Sending email to: ' . implode(', ', $to_list) .
', Subject: ' . $subject .
', Attachments: ' . count($attachments_payload));

$timestamp = gmdate('Ymd\THis\Z');
$date_stamp = gmdate('Ymd');
$canonical_request = $this->build_canonical_request('SendEmail', $data, $timestamp, $date_stamp);
$signature = $this->sign_request($canonical_request, $date_stamp);

$url = $this->config['api_base_url'] . '/';

$response = wp_remote_post($url, array(
'headers' => array(
'Content-Type' => 'application/x-www-form-urlencoded',
'Authorization' => $this->build_auth_header($timestamp, $date_stamp, $signature),
),
'body' => http_build_query($this->flatten_array('', $data)),
'timeout' => 60,
));

if (is_wp_error($response)) {
$err_msg = $response->get_error_message();
ccsp_log('[CCSP Mailer SES] WP Error: ' . $err_msg);
throw new Exception($err_msg);
}

$response_code = wp_remote_retrieve_response_code($response);
$body = wp_remote_retrieve_body($response);

ccsp_log("[CCSP Mailer SES] API Response Code: $response_code");

if ($response_code === 200) {
ccsp_log('[CCSP Mailer SES] Email sent successfully');

preg_match('/<MessageId>([^<]+)<\/MessageId>/', $body, $matches);
$message_id = $matches[1] ?? '';

$this->database->log_activity(array(
'event_type' => 'email_sent',
'provider' => 'ses',
'recipient' => implode(', ', $to_list),
'subject' => $subject,
'message_id' => $message_id,
'attachments_count' => count($attachments_payload),
'status' => 'success',
'severity' => 'info',
));

return array(
'success' => true,
'message_id' => $message_id,
'sent_to' => $to_list,
'attachments_sent' => count($attachments_payload),
'attachments_skipped' => $attachments_skipped,
'response_code' => $response_code,
);
}

preg_match('/<Message>([^<]+)<\/Message>/', $body, $matches);
$api_error_msg = $matches[1] ?? ('AWS SES error: HTTP ' . $response_code);

ccsp_log('[CCSP Mailer SES] API Error: ' . $api_error_msg);

$this->database->log_activity(array(
'event_type' => 'email_failed',
'provider' => 'ses',
'recipient' => implode(', ', $to_list),
'subject' => $subject,
'error_message' => $api_error_msg,
'status' => 'failed',
'severity' => 'error',
));

throw new Exception($api_error_msg);

} catch (Exception $e) {
ccsp_log('[CCSP Mailer SES] Exception: ' . $e->getMessage());

$this->last_error = $e->getMessage();

$this->database->log_activity(array(
'event_type' => 'email_error',
'provider' => 'ses',
'error_message' => $e->getMessage(),
'status' => 'error',
'severity' => 'error',
));

return array(
'success' => false,
'error' => $e->getMessage(),
'attachments_sent' => count($attachments_payload),
'attachments_skipped' => $attachments_skipped,
'response_code' => $response_code,
);
}
}

private function build_canonical_request( $action, $data, $timestamp, $date_stamp ) {
unset( $action, $date_stamp );

$canonical_uri = '/';
$canonical_querystring = '';
// phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- AWS SES API host header for Signature v4, not an offloaded static asset.
$canonical_headers = 'host:email.' . $this->config['region'] . '.amazonaws.com' . "\n";
$canonical_headers .= 'x-amz-date:' . $timestamp . "\n";
$signed_headers = 'host;x-amz-date';

$payload = http_build_query( $this->flatten_array( '', $data ), '', '&', PHP_QUERY_RFC3986 );
$payload_hash = hash( 'sha256', $payload );

return 'POST' . "\n"
. $canonical_uri . "\n"
. $canonical_querystring . "\n"
. $canonical_headers . "\n"
. $signed_headers . "\n"
. $payload_hash;
}

private function sign_request($canonical_request, $date_stamp) {
$canonical_request_hash = hash('sha256', $canonical_request);
$string_to_sign = "AWS4-HMAC-SHA256\n" . gmdate('Ymd\THis\Z') . "\n" . $date_stamp . '/' . $this->config['region'] . "/ses/aws4_request\n" . $canonical_request_hash;

$k_date = hash_hmac('sha256', $date_stamp, 'AWS4' . $this->config['secret_access_key'], true);
$k_region = hash_hmac('sha256', $this->config['region'], $k_date, true);
$k_service = hash_hmac('sha256', 'ses', $k_region, true);
$k_signing = hash_hmac('sha256', 'aws4_request', $k_service, true);

return hash_hmac('sha256', $string_to_sign, $k_signing);
}

private function build_auth_header($timestamp, $date_stamp, $signature) {
$credential = $this->config['access_key_id'] . '/' . $date_stamp . '/' . $this->config['region'] . '/ses/aws4_request';
$signed_headers = 'host;x-amz-date';

return 'AWS4-HMAC-SHA256 Credential=' . $credential .
', SignedHeaders=' . $signed_headers .
', Signature=' . $signature;
}

private function flatten_array($prefix, $data) {
$result = array();

foreach ($data as $key => $value) {
$new_key = empty($prefix) ? $key : $prefix . '.' . $key;

if (is_array($value)) {
$result = array_merge($result, $this->flatten_array($new_key, $value));
} else {
$result[$new_key] = $value;
}
}

return $result;
}

private function process_attachments($attachments_input) {
$attachments_payload = array();
$attachments_skipped = array();

if (!is_array($attachments_input)) {
return array('attachments' => array(), 'skipped' => array());
}

$max_attachment_size = apply_filters('ccsp_mailer_max_attachment_size', 40 * 1024 * 1024);

foreach ($attachments_input as $idx => $att) {
try {
$file_content = '';
$filename = '';

if (isset($att['path']) && file_exists($att['path'])) {
$file_content = file_get_contents($att['path']);
$filename = basename($att['path']);

} elseif (isset($att['content']) && isset($att['filename'])) {
if (base64_encode(base64_decode($att['content'], true)) === $att['content']) {
$file_content = base64_decode($att['content']);
} else {
$file_content = $att['content'];
}
$filename = $att['filename'];

} elseif (isset($att['tmp_name']) && file_exists($att['tmp_name']) && isset($att['name'])) {
$file_content = file_get_contents($att['tmp_name']);
$filename = $att['name'];

} else {
throw new Exception('Invalid attachment format');
}

if (empty($file_content) || empty($filename)) {
throw new Exception('Attachment missing content or filename');
}

if (strlen($file_content) > $max_attachment_size) {
throw new Exception('Attachment exceeds maximum size');
}

$attachments_payload[] = array(
'filename' => $filename,
'content' => $file_content,
);

} catch (Exception $e) {
$attachments_skipped[] = array(
'index' => $idx,
'reason' => $e->getMessage(),
);
}
}

return array(
'attachments' => $attachments_payload,
'skipped' => $attachments_skipped,
);
}

public function test_connection() {
try {
$data = array(
'Action' => 'GetAccountSendingEnabled',
);

$timestamp = gmdate('Ymd\THis\Z');
$date_stamp = gmdate('Ymd');
$canonical_request = $this->build_canonical_request('GetAccountSendingEnabled', $data, $timestamp, $date_stamp);
$signature = $this->sign_request($canonical_request, $date_stamp);

$url = $this->config['api_base_url'] . '/';

$response = wp_remote_get($url, array(
'headers' => array(
'Authorization' => $this->build_auth_header($timestamp, $date_stamp, $signature),
),
'timeout' => 10,
));

if (is_wp_error($response)) {
return array(
'success' => false,
'error' => $response->get_error_message(),
);
}

$code = wp_remote_retrieve_response_code($response);
if ($code === 200) {
return array(
'success' => true,
'message' => 'Connection successful',
);
}

return array(
'success' => false,
'error' => 'HTTP ' . $code,
);

} catch (Exception $e) {
return array(
'success' => false,
'error' => $e->getMessage(),
);
}
}

public function get_last_error() {
return $this->last_error;
}
}