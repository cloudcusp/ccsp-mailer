<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Mailer_SendGrid {

private $config;

private $database;

private $last_error = '';

public function __construct($config = array()) {
try {
if (empty($config['api_key'])) {
throw new Exception(__('SendGrid API key not configured', 'ccsp-mailer'));
}

if (empty($config['from_email'])) {
throw new Exception(__('SendGrid from_email not configured', 'ccsp-mailer'));
}

if (empty($config['from_name'])) {
$config['from_name'] = get_bloginfo('name');
}

$this->config = wp_parse_args($config, array(
'api_key' => '',
'from_email' => '',
'from_name' => '',
'api_base_url' => 'https://api.sendgrid.com/v3',
));

$this->database = new CCSP_Mailer_Database();

ccsp_log('[CCSP Mailer SendGrid] Configuration initialized successfully');

} catch (Exception $e) {
ccsp_log('[CCSP Mailer SendGrid] Constructor Error: ' . $e->getMessage());
throw $e;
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

$data = array(
'personalizations' => array(
array(
'to' => $this->format_email_objects($to_list),
)
),
'from' => array(
'email' => $from_email,
'name' => $from_name,
),
'subject' => $subject,
'content' => array(
array(
'type' => 'text/html',
'value' => $html,
)
),
);

if ($send_plain_text && !empty($text)) {
array_unshift($data['content'], array(
'type' => 'text/plain',
'value' => $text,
));
}

if (!empty($email_data['email_reply_to'])) {
$reply_to_name = $email_data['email_reply_to_name'] ?? '';
$data['reply_to'] = array(
'email' => $email_data['email_reply_to'],
'name' => $reply_to_name,
);
}

if (!empty($email_data['email_cc'])) {
$cc_list = is_array($email_data['email_cc'])
? $email_data['email_cc']
: array($email_data['email_cc']);
if (!empty($cc_list)) {
$data['personalizations'][0]['cc'] = $this->format_email_objects($cc_list);
}
}

if (!empty($email_data['email_bcc'])) {
$bcc_list = is_array($email_data['email_bcc'])
? $email_data['email_bcc']
: array($email_data['email_bcc']);
if (!empty($bcc_list)) {
$data['personalizations'][0]['bcc'] = $this->format_email_objects($bcc_list);
}
}

if (!empty($email_data['headers']) && is_array($email_data['headers'])) {
$data['headers'] = $email_data['headers'];
}

if (!empty($email_data['attachments'])) {
$attachment_result = $this->process_attachments($email_data['attachments']);
$attachments_payload = $attachment_result['attachments'];
$attachments_skipped = $attachment_result['skipped'];

if (!empty($attachments_payload)) {
$data['attachments'] = $attachments_payload;
}
}

$data['tracking_settings'] = array(
'open_tracking' => array(
'enable' => isset($email_data['track_opens']) ? boolval($email_data['track_opens']) : true,
),
'click_tracking' => array(
'enable' => isset($email_data['track_clicks']) ? boolval($email_data['track_clicks']) : true,
),
);

ccsp_log('[CCSP Mailer SendGrid] Sending email to: ' . implode(', ', $to_list) .
', Subject: ' . $subject .
', Attachments: ' . count($attachments_payload));

$url = $this->config['api_base_url'] . '/mail/send';

$response = wp_remote_post($url, array(
'headers' => array(
'Authorization' => 'Bearer ' . $this->config['api_key'],
'Content-Type' => 'application/json',
),
'body' => wp_json_encode($data),
'timeout' => 60,
));

if (is_wp_error($response)) {
$err_msg = $response->get_error_message();
ccsp_log('[CCSP Mailer SendGrid] WP Error: ' . $err_msg);
throw new Exception($err_msg);
}

$response_code = wp_remote_retrieve_response_code($response);
$body = wp_remote_retrieve_body($response);

ccsp_log("[CCSP Mailer SendGrid] API Response Code: $response_code");

if ($response_code === 202) {
ccsp_log('[CCSP Mailer SendGrid] Email sent successfully');

$response_headers = wp_remote_retrieve_headers($response);
$message_id = $response_headers['x-message-id'] ?? '';

$this->database->log_activity(array(
'event_type' => 'email_sent',
'provider' => 'sendgrid',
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

$error_data = json_decode($body, true);
$api_error_msg = '';

if (isset($error_data['errors']) && is_array($error_data['errors'])) {
foreach ($error_data['errors'] as $error) {
$api_error_msg .= ($error['message'] ?? 'Unknown error') . '; ';
}
} elseif (isset($error_data['error'])) {
$api_error_msg = $error_data['error'];
} else {
$api_error_msg = 'SendGrid API error: HTTP ' . $response_code;
}

ccsp_log('[CCSP Mailer SendGrid] API Error: ' . $api_error_msg);

$this->database->log_activity(array(
'event_type' => 'email_failed',
'provider' => 'sendgrid',
'recipient' => implode(', ', $to_list),
'subject' => $subject,
'error_message' => $api_error_msg,
'status' => 'failed',
'severity' => 'error',
));

throw new Exception($api_error_msg);

} catch (Exception $e) {
ccsp_log('[CCSP Mailer SendGrid] Exception: ' . $e->getMessage());

$this->last_error = $e->getMessage();

$this->database->log_activity(array(
'event_type' => 'email_error',
'provider' => 'sendgrid',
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

private function format_email_objects($emails) {
$formatted = array();

if (is_array($emails)) {
foreach ($emails as $email) {
$formatted[] = array('email' => $email);
}
}

return $formatted;
}

private function process_attachments($attachments_input) {
$attachments_payload = array();
$attachments_skipped = array();

if (!is_array($attachments_input)) {
return array('attachments' => array(), 'skipped' => array());
}

$max_attachment_size = apply_filters('ccsp_mailer_max_attachment_size', 10 * 1024 * 1024);

foreach ($attachments_input as $idx => $att) {
try {
$file_content = '';
$filename = '';
$mime_type = 'application/octet-stream';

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

if (function_exists('mime_content_type')) {
$mime_type = mime_content_type($att['path'] ?? '');
}

$attachments_payload[] = array(
'filename' => $filename,
'content' => base64_encode($file_content),
'type' => $mime_type,
'disposition' => 'attachment',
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
$url = $this->config['api_base_url'] . '/mail/send';

$test_data = array(
'personalizations' => array(
array(
'to' => array(array('email' => 'test@example.com')),
)
),
'from' => array(
'email' => $this->config['from_email'],
),
'subject' => 'Test',
'content' => array(
array(
'type' => 'text/plain',
'value' => 'test',
)
),
);

$response = wp_remote_post($url, array(
'headers' => array(
'Authorization' => 'Bearer ' . $this->config['api_key'],
'Content-Type' => 'application/json',
),
'body' => wp_json_encode($test_data),
'timeout' => 10,
));

if (is_wp_error($response)) {
return array(
'success' => false,
'error' => $response->get_error_message(),
);
}

$code = wp_remote_retrieve_response_code($response);
if ($code === 202) {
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