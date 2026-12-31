<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Mailer_Mailgun {

private $config;

private $database;

private $last_error = '';

public function __construct($config = array()) {
try {

if (empty($config['api_key'])) {
throw new Exception(__('Mailgun API key not configured', 'ccsp-mailer'));
}

if (empty($config['domain'])) {
throw new Exception(__('Mailgun domain not configured', 'ccsp-mailer'));
}

if (empty($config['from_email'])) {
throw new Exception(__('Mailgun from_email not configured', 'ccsp-mailer'));
}

if (empty($config['from_name'])) {
$config['from_name'] = '';
}

$region = $config['region'] ?? 'us';
$api_base_url = ($region === 'eu')
? 'https://api.eu.mailgun.net/v3'
: 'https://api.mailgun.net/v3';

$this->config = wp_parse_args($config, array(
'api_key' => '',
'domain' => '',
'from_email' => '',
'from_name' => '',
'region' => 'us',
'api_base_url' => $api_base_url,
));

$this->database = new CCSP_Mailer_Database();

ccsp_log('[CCSP Mailer Mailgun] Configuration initialized for domain: ' . $this->config['domain']);

} catch (Exception $e) {
ccsp_log('[CCSP Mailer Mailgun] Constructor Error: ' . $e->getMessage());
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

$from_formatted = !empty($from_name)
? "{$from_name} <{$from_email}>"
: $from_email;

$data = array(
'from' => $from_formatted,
'to' => implode(',', $to_list),
'subject' => $subject,
'html' => $html,
);

if ($send_plain_text && !empty($text)) {
$data['text'] = $text;
}

if (!empty($email_data['email_reply_to'])) {
$data['h:Reply-To'] = $email_data['email_reply_to'];
}

if (!empty($email_data['email_cc'])) {
$cc_list = is_array($email_data['email_cc'])
? $email_data['email_cc']
: array($email_data['email_cc']);
if (!empty($cc_list)) {
$data['cc'] = implode(',', $cc_list);
}
}

if (!empty($email_data['email_bcc'])) {
$bcc_list = is_array($email_data['email_bcc'])
? $email_data['email_bcc']
: array($email_data['email_bcc']);
if (!empty($bcc_list)) {
$data['bcc'] = implode(',', $bcc_list);
}
}

if (!empty($email_data['headers']) && is_array($email_data['headers'])) {
foreach ($email_data['headers'] as $key => $value) {
$data['h:' . $key] = $value;
}
}

$data['o:tracking'] = isset($email_data['track_opens']) && boolval($email_data['track_opens']) ? 'yes' : 'no';
$data['o:tracking-clicks'] = isset($email_data['track_clicks']) && boolval($email_data['track_clicks']) ? 'yes' : 'no';

$attachment_files = array();
if (!empty($email_data['attachments'])) {
$attachment_result = $this->process_attachments($email_data['attachments']);
$attachment_files = $attachment_result['attachments'];
$attachments_skipped = $attachment_result['skipped'];
}

ccsp_log('[CCSP Mailer Mailgun] Sending email to: ' . implode(', ', $to_list) .
', Subject: ' . $subject .
', Attachments: ' . count($attachment_files));

$url = $this->config['api_base_url'] . '/' . $this->config['domain'] . '/messages';
$auth = base64_encode('api:' . $this->config['api_key']);

$body_args = array(
'headers' => array(
'Authorization' => 'Basic ' . $auth,
),
'body' => $data,
'timeout' => 60,
);

if (!empty($attachment_files)) {
$body_args['attachments'] = $attachment_files;
}

$response = wp_remote_post($url, $body_args);

if (is_wp_error($response)) {
$err_msg = $response->get_error_message();
ccsp_log('[CCSP Mailer Mailgun] WP Error: ' . $err_msg);
throw new Exception($err_msg);
}

$response_code = wp_remote_retrieve_response_code($response);
$body = wp_remote_retrieve_body($response);

ccsp_log("[CCSP Mailer Mailgun] API Response Code: $response_code");

if ($response_code === 200) {
ccsp_log('[CCSP Mailer Mailgun] Email sent successfully');

$response_data = json_decode($body, true);
$message_id = $response_data['id'] ?? '';

$this->database->log_activity(array(
'event_type' => 'email_sent',
'provider' => 'mailgun',
'recipient' => implode(', ', $to_list),
'subject' => $subject,
'message_id' => $message_id,
'attachments_count' => count($attachment_files),
'status' => 'success',
'severity' => 'info',
));

return array(
'success' => true,
'message_id' => $message_id,
'sent_to' => $to_list,
'attachments_sent' => count($attachment_files),
'attachments_skipped' => $attachments_skipped,
'response_code' => $response_code,
);
}

$error_data = json_decode($body, true);
$api_error_msg = $error_data['message'] ?? 'Mailgun API error: HTTP ' . $response_code;

ccsp_log('[CCSP Mailer Mailgun] API Error: ' . $api_error_msg);

$this->database->log_activity(array(
'event_type' => 'email_failed',
'provider' => 'mailgun',
'recipient' => implode(', ', $to_list),
'subject' => $subject,
'error_message' => $api_error_msg,
'status' => 'failed',
'severity' => 'error',
));

throw new Exception($api_error_msg);

} catch (Exception $e) {
ccsp_log('[CCSP Mailer Mailgun] Exception: ' . $e->getMessage());

$this->last_error = $e->getMessage();

$this->database->log_activity(array(
'event_type' => 'email_error',
'provider' => 'mailgun',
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

private function process_attachments($attachments_input) {
$attachments_payload = array();
$attachments_skipped = array();

if (!is_array($attachments_input)) {
return array('attachments' => array(), 'skipped' => array());
}

$max_attachment_size = apply_filters('ccsp_mailer_max_attachment_size', 25 * 1024 * 1024);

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
$url = $this->config['api_base_url'] . '/' . $this->config['domain'] . '/messages';
$auth = base64_encode('api:' . $this->config['api_key']);

$response = wp_remote_head($url, array(
'headers' => array('Authorization' => 'Basic ' . $auth),
'timeout' => 10,
));

if (is_wp_error($response)) {
return array(
'success' => false,
'error' => $response->get_error_message(),
);
}

$code = wp_remote_retrieve_response_code($response);
if ($code === 200 || $code === 400) {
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