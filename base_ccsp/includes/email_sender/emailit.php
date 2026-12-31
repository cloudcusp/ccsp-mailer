<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Mailer_Emailit {

private $config;

private $database;

private $last_error = '';

public function __construct($config = array()) {
try {

if (empty($config['api_key'])) {
throw new Exception(__('Emailit API key not configured', 'ccsp-mailer'));
}

if (empty($config['from_email'])) {
throw new Exception(__('Emailit from_email not configured', 'ccsp-mailer'));
}

$this->config = wp_parse_args($config, array(
'api_key' => '',
'from_email' => '',
'from_name' => get_bloginfo('name', 'display'),
'send_plain_text' => true,
'api_base_url' => 'https://api.emailit.com/v2',
));

$this->database = new CCSP_Mailer_Database();

ccsp_log('[CCSP Mailer Emailit] Configuration initialized successfully');

} catch ( Exception $e ) {
ccsp_log( '[CCSP Mailer Emailit] Constructor Error: ' . $e->getMessage() );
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
: $this->config['send_plain_text'];

$text = '';
if ($send_plain_text) {
if (!empty($email_data['email_text'])) {
$text = $email_data['email_text'];
} else {

$html_no_css = preg_replace('#<(style|script|noscript)[^>]*>.*?</\1>#is', '', $html);

$html_no_css = preg_replace('/<!--.*?-->/s', '', $html_no_css);

$text = wp_strip_all_tags($html_no_css);
}
}

$from_name = $email_data['from_name'] ?? $this->config['from_name'] ?? '';
$from_email = $email_data['from_email'] ?? $this->config['from_email'] ?? '';

$from_formatted = '';
if (!empty($from_name) && !empty($from_email)) {
$from_formatted = "{$from_name} <{$from_email}>";
} else {
$from_formatted = $from_email ?: $from_name;
}

$data = array(
'from' => $from_formatted,
'to' => implode(',', $to_list),
'subject' => $subject,
'html' => $html,
);

if ($send_plain_text && !empty($text)) {
$data['text'] = $text;
}

if (!empty($email_data['email_preheader'])) {
$data['preheader'] = $email_data['email_preheader'];
}

if (!empty($email_data['email_reply_to'])) {
$data['reply_to'] = $email_data['email_reply_to'];
}

if (!empty($email_data['email_cc'])) {
$cc_list = is_array($email_data['email_cc']) ? $email_data['email_cc'] : array($email_data['email_cc']);
if (!empty($cc_list)) {
$data['cc'] = implode(',', $cc_list);
}
}

if (!empty($email_data['email_bcc'])) {
$bcc_list = is_array($email_data['email_bcc']) ? $email_data['email_bcc'] : array($email_data['email_bcc']);
if (!empty($bcc_list)) {
$data['bcc'] = implode(',', $bcc_list);
}
}

if (!empty($email_data['headers']) && is_array($email_data['headers'])) {
$data['headers'] = $email_data['headers'];
}

$data['track_opens'] = isset($email_data['track_opens']) ? boolval($email_data['track_opens']) : true;
$data['track_clicks'] = isset($email_data['track_clicks']) ? boolval($email_data['track_clicks']) : true;

if (!empty($email_data['attachments'])) {
$attachment_result = $this->process_attachments($email_data['attachments']);
$attachments_payload = $attachment_result['attachments'];
$attachments_skipped = $attachment_result['skipped'];

if (!empty($attachments_payload)) {
$data['attachments'] = $attachments_payload;
ccsp_log('[CCSP Mailer Emailit] Attachments prepared: ' . count($attachments_payload));
}
}

$filenames = array_map(function($a) { return $a['filename']; }, $attachments_payload);
$log_summary = array(
'to_count' => count($to_list),
'subject' => $subject,
'attachments_count' => count($attachments_payload),
'attachment_names' => $filenames,
'attachments_skipped' => $attachments_skipped,
'send_plain_text' => $send_plain_text ? 'true' : 'false',
);
ccsp_log('[CCSP Mailer Emailit] Sending email: ' . wp_json_encode($log_summary));

$url = $this->config['api_base_url'] . '/emails';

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
ccsp_log('[CCSP Mailer Emailit] WP Error: ' . $err_msg);
throw new Exception($err_msg);
}

$response_code = wp_remote_retrieve_response_code($response);
$body = wp_remote_retrieve_body($response);

ccsp_log("[CCSP Mailer Emailit] API Response Code: $response_code");

if ($response_code >= 200 && $response_code < 300) {
ccsp_log('[CCSP Mailer Emailit] Email sent successfully');

$provider_delivery_id = '';
$provider_message_id = '';

$response_data = json_decode($body, true);

if (!empty($response_data['id'])) {
$provider_delivery_id = sanitize_text_field($response_data['id']);

ccsp_log(
'[CCSP Mailer Emailit] Provider delivery ID captured: ' .
$provider_delivery_id
);
}

if (!empty($response_data['message_id'])) {

$provider_message_id = trim($response_data['message_id']);
$provider_message_id = trim($provider_message_id, '<>');

ccsp_log(
'[CCSP Mailer Emailit] Provider message ID captured: ' .
$provider_message_id
);
}

$this->database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'Emailit_API',
'action' => 'email_sent',
'description' => 'Email sent successfully to ' . implode(',', $to_list),
'metadata' => array(
'provider_delivery_id' => $provider_delivery_id,
'provider_message_id' => $provider_message_id,
'email_to' => implode(',', $to_list),
'subject' => $subject,
'from' => $from_formatted,
'attachments_sent' => count($attachments_payload),
'attachments_skipped' => $attachments_skipped,
'response_code' => $response_code,
'email_log_timestamp' => current_time('Y-m-d H:i:s'),
),
'type' => 'api_event',
'severity' => 'info',
));

return array(
'success' => true,
'error' => '',
'response_code' => $response_code,
'response_body' => $body,
'provider_delivery_id' => $provider_delivery_id,
'provider_message_id' => $provider_message_id,
'attachments_sent' => count($attachments_payload),
'attachments_skipped' => $attachments_skipped,
);
}

$error_data = json_decode($body, true);
$api_error_msg = $error_data['message'] ?? $error_data['error'] ?? 'Emailit API error: HTTP ' . $response_code;

ccsp_log('[CCSP Mailer Emailit] API Error: ' . $api_error_msg);

$this->database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'Emailit_API',
'action' => 'email_send_failed',
'description' => 'Email sending to ' . implode(',', $to_list) . ' failed: ' . $api_error_msg,
'metadata' => array(
'email_to' => implode(',', $to_list),
'subject' => $subject,
'from' => $from_formatted,
'response_code' => $response_code,
'response_body' => $body,
'attachments_sent' => count($attachments_payload),
'attachments_skipped' => $attachments_skipped,
'email_log_timestamp' => current_time('Y-m-d H:i:s'),
),
'type' => 'api_event',
'severity' => 'error',
));

throw new Exception('Emailit API error: ' . $api_error_msg);

} catch (Exception $e) {
ccsp_log('[CCSP Mailer Emailit] Exception: ' . $e->getMessage());

$this->database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'Emailit_API',
'action' => 'email_send_exception',
'description' => 'Email sending failed with exception: ' . $e->getMessage(),
'metadata' => array(
'email_to' => isset($to_list) ? implode(',', $to_list) : 'unknown',
'subject' => isset($subject) ? $subject : 'unknown',
'from' => isset($from_formatted) ? $from_formatted : 'unknown',
'response_code' => isset($response_code) ? $response_code : 0,
'response_body' => isset($body) ? $body : '',
'attachments_sent' => isset($attachments_payload) ? count($attachments_payload) : 0,
'attachments_skipped' => isset($attachments_skipped) ? $attachments_skipped : array(),
'email_log_timestamp' => current_time('Y-m-d H:i:s'),
),
'type' => 'api_event',
'severity' => 'error',
));

$this->last_error = $e->getMessage();

return array(
'success' => false,
'error' => $e->getMessage(),
'response_code' => isset($response_code) ? $response_code : 0,
'response_body' => isset($body) ? $body : '',
'attachments_sent' => isset($attachments_payload) ? count($attachments_payload) : 0,
'attachments_skipped' => isset($attachments_skipped) ? $attachments_skipped : array(),
);
}
}

private function process_attachments($attachments_input) {
$attachments_payload = array();
$attachments_skipped = array();

if (!is_array($attachments_input)) {
$attachments_input = array($attachments_input);
}

$max_attachment_size = apply_filters('ccsp_mailer_max_attachment_size', 10 * 1024 * 1024);

$is_base64 = function($s) {
if (!is_string($s) || $s === '') {
return false;
}
$s_clean = preg_replace('/\s+/', '', $s);
$decoded = base64_decode($s_clean, true);
return $decoded !== false && base64_encode($decoded) === $s_clean;
};

foreach ($attachments_input as $idx => $att) {
try {
if (!is_array($att)) {
$attachments_skipped[] = "attachment_index_{$idx}: invalid format";
continue;
}

$filename = $att['filename'] ?? $att['name'] ?? '';
$content_type = $att['content_type'] ?? $att['type'] ?? '';
$content_b64 = null;

if (!empty($att['content'])) {
$raw_content = $att['content'];
if ($is_base64($raw_content)) {
$content_b64 = preg_replace('/\s+/', '', $raw_content);
} else {
$content_b64 = base64_encode($raw_content);
}
if (!$filename) {
$filename = 'attachment_' . $idx;
}
}

elseif (!empty($att['path']) && file_exists($att['path']) && is_readable($att['path'])) {
$path = $att['path'];
$filesize = filesize($path);
if ($filesize !== false && $filesize > $max_attachment_size) {
$attachments_skipped[] = basename($path) . ' (too large)';
continue;
}
$raw = @file_get_contents($path);
if ($raw === false) {
$attachments_skipped[] = basename($path) . ' (unreadable)';
continue;
}
$content_b64 = base64_encode($raw);
if (!$filename) {
$filename = basename($path);
}
if (!$content_type) {
$det = @mime_content_type($path);
$content_type = $det ?: '';
}
}

elseif (!empty($att['attachment_id'])) {
$aid = intval($att['attachment_id']);
$file_path = get_attached_file($aid);
if ($file_path && file_exists($file_path) && is_readable($file_path)) {
$filesize = filesize($file_path);
if ($filesize !== false && $filesize > $max_attachment_size) {
$attachments_skipped[] = basename($file_path) . ' (too large)';
continue;
}
$raw = @file_get_contents($file_path);
if ($raw === false) {
$attachments_skipped[] = 'attachment_id_' . $aid . ' (unreadable)';
continue;
}
$content_b64 = base64_encode($raw);
if (!$filename) {
$filename = basename($file_path);
}
if (!$content_type) {
$det = @mime_content_type($file_path);
$content_type = $det ?: '';
}
} else {
$attachments_skipped[] = 'attachment_id_' . $aid . ' (not found)';
continue;
}
}

elseif (!empty($att['tmp_name']) && file_exists($att['tmp_name']) && is_readable($att['tmp_name'])) {
$tmp = $att['tmp_name'];
$filesize = filesize($tmp);
if ($filesize !== false && $filesize > $max_attachment_size) {
$attachments_skipped[] = ($att['name'] ?? basename($tmp)) . ' (too large)';
continue;
}
$raw = @file_get_contents($tmp);
if ($raw === false) {
$attachments_skipped[] = ($att['name'] ?? basename($tmp)) . ' (unreadable)';
continue;
}
$content_b64 = base64_encode($raw);
if (!$filename) {
$filename = $att['name'] ?? basename($tmp);
}
if (!$content_type) {
$det = @mime_content_type($tmp);
$content_type = $det ?: '';
}
} else {
$attachments_skipped[] = $filename ?: "attachment_index_{$idx} (no source)";
continue;
}

if ($content_b64) {
$filename = sanitize_file_name($filename);
if ($filename === '') {
$filename = 'attachment_' . $idx;
}

if (empty($content_type)) {
$ft = wp_check_filetype($filename);
$content_type = $ft['type'] ?? 'application/octet-stream';
}

$approx_size = (int) (strlen($content_b64) * 3 / 4);
if ($approx_size > $max_attachment_size) {
$attachments_skipped[] = $filename . ' (too large after encode)';
continue;
}

$attachments_payload[] = array(
'filename' => $filename,
'content' => $content_b64,
'content_type' => $content_type,
);
}

} catch (Exception $e) {
ccsp_log('[CCSP Mailer Emailit] Attachment handling error index ' . $idx . ': ' . $e->getMessage());
$attachments_skipped[] = 'attachment_index_' . $idx . ' (error)';
continue;
}
}

return array(
'attachments' => $attachments_payload,
'skipped' => $attachments_skipped,
);
}

public function get_last_error() {
return $this->last_error;
}

public function test_connection() {
try {
$url = $this->config['api_base_url'] . '/emails/test';

$response = wp_remote_get($url, array(
'headers' => array(
'Authorization' => 'Bearer ' . $this->config['api_key'],
),
'timeout' => 10,
));

if (is_wp_error($response)) {
return array(
'success' => false,
'error' => $response->get_error_message(),
);
}

$response_code = wp_remote_retrieve_response_code($response);

if ($response_code === 200 || $response_code === 204) {
return array(
'success' => true,
'message' => __('Connection successful', 'ccsp-mailer'),
);
}

return array(
'success' => false,

'error' => sprintf(
/* translators: %d: HTTP status code */
__('Connection failed with status code: %d', 'ccsp-mailer'),
$response_code
),

);

} catch (Exception $e) {
return array(
'success' => false,
'error' => $e->getMessage(),
);
}
}
}