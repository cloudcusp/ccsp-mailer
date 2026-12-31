<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Mailer_WP_Default {

private $config;

private $database;

private $last_error = '';

public function __construct($config = array()) {
try {

$this->config = wp_parse_args($config, array(
'from_email' => get_option('admin_email', 'noreply@example.com'),
'from_name' => get_bloginfo('name', 'display'),
'return_path' => '',
'reply_to' => '',
'content_type' => 'text/html',
'charset' => 'UTF-8',
'send_as_plain_text' => false,
));

$this->database = new CCSP_Mailer_Database();

ccsp_log('[CCSP Mailer WP Default] Configuration initialized successfully');

} catch (Exception $e) {
ccsp_log('[CCSP Mailer WP Default] Constructor Error: ' . $e->getMessage());
throw $e;
}
}

public function send_email($email_data) {
$sent_to = array();
$attachments_sent = 0;
$attachments_skipped = array();

try {

if (!is_array($email_data)) {
throw new Exception(__('Email data must be array', 'ccsp-mailer'));
}

$to_list = $email_data['email_to'] ?? array();
$subject = $email_data['email_subject'] ?? '';
$html_body = $email_data['email_body'] ?? '';

if (is_string($to_list)) {
$to_list = array($to_list);
}

if (empty($to_list) || empty($subject) || empty($html_body)) {
throw new Exception(__('Email data missing required fields', 'ccsp-mailer'));
}

if ($this->config['send_as_plain_text']) {

$body = !empty($email_data['email_text']) ? $email_data['email_text'] : wp_strip_all_tags($html_body);
} else {

$body = $html_body;
}

$headers = $this->prepare_headers($email_data);

$attachments = array();
if (!empty($email_data['attachments'])) {
$attachment_result = $this->process_attachments($email_data['attachments']);
$attachments = $attachment_result['attachments'];
$attachments_skipped = $attachment_result['skipped'];
$attachments_sent = count($attachments);
}

ccsp_log('[CCSP Mailer WP Default] Sending email via wp_mail to: ' . implode(', ', $to_list));

add_filter('wp_mail_content_type', array($this, 'set_content_type'));

$result = wp_mail(
$to_list,
$subject,
$body,
$headers,
$attachments
);

remove_filter('wp_mail_content_type', array($this, 'set_content_type'));

if (!$result) {
throw new Exception(__('wp_mail() returned false', 'ccsp-mailer'));
}

ccsp_log('[CCSP Mailer WP Default] Email sent successfully');

$this->database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'WP_Default_Mail',
'action' => 'email_sent',
'description' => 'Email sent successfully to ' . implode(',', $to_list),
'metadata' => array(
'email_to' => implode(',', $to_list),
'subject' => $subject,
'from' => ($email_data['from_name'] ?? '') . ' <' . ($email_data['from_email'] ?? '') . '>',
'attachments_sent' => $attachments_sent,
'attachments_skipped' => $attachments_skipped,
'email_log_timestamp' => current_time('Y-m-d H:i:s'),
),
'type' => 'api_event',
'severity' => 'info',
));

return array(
'success' => true,
'error' => '',
'sent_to' => $to_list,
'attachments_sent' => $attachments_sent,
'attachments_skipped' => $attachments_skipped,
);

} catch (Exception $e) {
ccsp_log('[CCSP Mailer WP Default] Exception: ' . $e->getMessage());

$this->database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'WP_Default_Mail',
'action' => 'email_send_exception',
'description' => 'Email sending failed with exception: ' . $e->getMessage(),
'metadata' => array(
'email_to' => isset($to_list) ? implode(',', $to_list) : 'unknown',
'subject' => isset($subject) ? $subject : 'unknown',
'attachments_sent' => $attachments_sent,
'attachments_skipped' => $attachments_skipped,
'email_log_timestamp' => current_time('Y-m-d H:i:s'),
),
'type' => 'api_event',
'severity' => 'error',
));

$this->last_error = $e->getMessage();

return array(
'success' => false,
'error' => $e->getMessage(),
'sent_to' => array(),
'attachments_sent' => 0,
'attachments_skipped' => isset($attachments_skipped) ? $attachments_skipped : array(),
);
}
}

private function prepare_headers($email_data) {
$headers = array();

if (!$this->config['send_as_plain_text']) {
$headers[] = 'Content-Type: ' . $this->config['content_type'] . '; charset=' . $this->config['charset'];
} else {
$headers[] = 'Content-Type: text/plain; charset=' . $this->config['charset'];
}

$from_email = $email_data['from_email'] ?? $this->config['from_email'];
$from_name = $email_data['from_name'] ?? $this->config['from_name'];

if ($from_name) {
$headers[] = sprintf('From: %s <%s>', $from_name, $from_email);
} else {
$headers[] = 'From: ' . $from_email;
}

$reply_to = $email_data['email_reply_to'] ?? $this->config['reply_to'];
if ($reply_to) {
$reply_to_name = $email_data['email_reply_to_name'] ?? '';
if ($reply_to_name) {
$headers[] = sprintf('Reply-To: %s <%s>', $reply_to_name, $reply_to);
} else {
$headers[] = 'Reply-To: ' . $reply_to;
}
}

$return_path = $email_data['return_path'] ?? $this->config['return_path'];
if ($return_path) {
$headers[] = 'Return-Path: ' . $return_path;
}

if (!empty($email_data['headers']) && is_array($email_data['headers'])) {
foreach ($email_data['headers'] as $name => $value) {
$headers[] = $name . ': ' . $value;
}
}

$headers[] = 'X-Mailer: CCSP Mailer WP Default';

return $headers;
}

public function set_content_type() {
return $this->config['content_type'];
}

private function process_attachments($attachments) {
$attachment_paths = array();
$skipped = array();

if (!is_array($attachments)) {
$attachments = array($attachments);
}

$max_size = apply_filters('ccsp_mailer_max_attachment_size', 10 * 1024 * 1024);

foreach ($attachments as $idx => $attachment) {
try {
$file_path = null;

if (is_string($attachment)) {
$file_path = $attachment;
}

elseif (is_array($attachment) && !empty($attachment['path'])) {
$file_path = $attachment['path'];
}

elseif (is_array($attachment) && !empty($attachment['attachment_id'])) {
$aid = intval($attachment['attachment_id']);
$file_path = get_attached_file($aid);
if (!$file_path) {
$skipped[] = 'attachment_id_' . $aid . ' (not found)';
continue;
}
}

if (!$file_path) {
$skipped[] = 'attachment_index_' . $idx . ' (no valid source)';
continue;
}

if (!file_exists($file_path) || !is_readable($file_path)) {
$skipped[] = basename($file_path) . ' (not found or unreadable)';
continue;
}

$filesize = filesize($file_path);
if ($filesize !== false && $filesize > $max_size) {
$skipped[] = basename($file_path) . ' (too large)';
continue;
}

$attachment_paths[] = $file_path;

} catch (Exception $e) {
ccsp_log('[CCSP Mailer WP Default] Attachment processing error: ' . $e->getMessage());
$skipped[] = 'attachment_index_' . $idx . ' (error)';
continue;
}
}

return array(
'attachments' => $attachment_paths,
'skipped' => $skipped,
);
}

public function get_last_error() {
return $this->last_error;
}

public function test_connection() {
try {

$admin_email = get_option('admin_email', 'noreply@example.com');

return array(
'success' => true,
'message' => __('WordPress default mail is available', 'ccsp-mailer'),
'admin_email' => $admin_email,
);
} catch (Exception $e) {
return array(
'success' => false,
'error' => $e->getMessage(),
);
}
}
}