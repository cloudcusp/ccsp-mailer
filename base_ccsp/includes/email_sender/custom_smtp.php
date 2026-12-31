<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Mailer_SMTP {

private $mailer;

private $config;

private $database;

private $last_error = '';

public function __construct($config = array()) {
try {

$required_fields = array('host', 'port', 'secure', 'username', 'password', 'from_email');
foreach ($required_fields as $field) {
if (empty($config[$field])) {

throw new Exception(
sprintf(
/* translators: %s: Missing configuration field name */
__('SMTP config missing required field: %s', 'ccsp-mailer'),
$field
)
);

}
}

$this->config = wp_parse_args($config, array(
'host' => '',
'port' => 587,
'secure' => 'tls',
'username' => '',
'password' => '',
'from_email' => '',
'from_name' => get_bloginfo('name', 'display'),
'timeout' => 30,
'verify_ssl' => true,
));

if (!is_numeric($this->config['port']) || $this->config['port'] < 1 || $this->config['port'] > 65535) {
throw new Exception(__('SMTP port must be between 1 and 65535', 'ccsp-mailer'));
}

if (!in_array($this->config['secure'], array('tls', 'ssl', ''))) {
throw new Exception(__('SMTP secure must be "tls", "ssl", or empty', 'ccsp-mailer'));
}

if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {

require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php';
}

$this->database = new CCSP_Mailer_Database();

ccsp_log('[CCSP Mailer SMTP] Configuration initialized successfully for host: ' . $this->config['host']);

} catch ( Exception $e ) {
ccsp_log( '[CCSP Mailer SMTP] Constructor Error: ' . $e->getMessage() );
throw $e;
}

}

public function send_email($email_data) {
$sent_to = array();
$attachments_sent = 0;
$attachments_skipped = array();
$message_id = '';

try {

if (!is_array($email_data)) {
throw new Exception(__('Email data must be array', 'ccsp-mailer'));
}

$to_list = $email_data['email_to'] ?? array();
$subject = $email_data['email_subject'] ?? '';
$html_body = $email_data['email_body'] ?? '';
$text_body = $email_data['email_text'] ?? '';

if (is_string($to_list)) {
$to_list = array($to_list);
}

if (empty($to_list) || empty($subject) || empty($html_body)) {
throw new Exception(__('Email data missing required fields', 'ccsp-mailer'));
}

$this->mailer = new \PHPMailer\PHPMailer\PHPMailer(true);

$this->mailer->isSMTP();
$this->mailer->Host = $this->config['host'];
$this->mailer->Port = intval($this->config['port']);
$this->mailer->SMTPAuth = true;
$this->mailer->Username = $this->config['username'];
$this->mailer->Password = $this->config['password'];
$this->mailer->SMTPSecure = $this->config['secure'] ?: \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
$this->mailer->Timeout = intval($this->config['timeout']);
$this->mailer->SMTPOptions = array(
'ssl' => array(
'verify_peer' => boolval($this->config['verify_ssl']),
'verify_peer_name' => boolval($this->config['verify_ssl']),
'allow_self_signed' => !boolval($this->config['verify_ssl']),
),
);

$from_email = $email_data['from_email'] ?? $this->config['from_email'];
$from_name = $email_data['from_name'] ?? $this->config['from_name'];
$this->mailer->setFrom($from_email, $from_name);

foreach ($to_list as $to) {
$this->mailer->addAddress($to);
}

if (!empty($email_data['email_cc'])) {
$cc_list = is_array($email_data['email_cc']) ? $email_data['email_cc'] : array($email_data['email_cc']);
foreach ($cc_list as $cc) {
$this->mailer->addCC($cc);
}
}

if (!empty($email_data['email_bcc'])) {
$bcc_list = is_array($email_data['email_bcc']) ? $email_data['email_bcc'] : array($email_data['email_bcc']);
foreach ($bcc_list as $bcc) {
$this->mailer->addBCC($bcc);
}
}

if (!empty($email_data['email_reply_to'])) {
$reply_to_name = $email_data['email_reply_to_name'] ?? '';
$this->mailer->addReplyTo($email_data['email_reply_to'], $reply_to_name);
}

$this->mailer->Subject = $subject;
$this->mailer->isHTML(true);
$this->mailer->Body = $html_body;

if (!empty($text_body)) {
$this->mailer->AltBody = $text_body;
}

if (!empty($email_data['headers']) && is_array($email_data['headers'])) {
foreach ($email_data['headers'] as $name => $value) {
$this->mailer->addCustomHeader($name, $value);
}
}

if (!empty($email_data['attachments'])) {
$attachment_result = $this->process_attachments($email_data['attachments']);
foreach ($attachment_result['attachments'] as $file_path) {
$this->mailer->addAttachment($file_path);
}
$attachments_skipped = $attachment_result['skipped'];
$attachments_sent = count($attachment_result['attachments']);
}

ccsp_log('[CCSP Mailer SMTP] Sending email via SMTP to: ' . implode(', ', $to_list));

$result = $this->mailer->send();

if (!$result) {
throw new Exception(__('PHPMailer send failed', 'ccsp-mailer'));
}

$message_id = $this->mailer->getLastMessageID();
$sent_to = $to_list;

ccsp_log('[CCSP Mailer SMTP] Email sent successfully');

$this->database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'SMTP_Mailer',
'action' => 'email_sent',
'description' => 'Email sent successfully via SMTP to ' . implode(',', $to_list),
'metadata' => array(
'email_to' => implode(',', $to_list),
'subject' => $subject,
'from' => $from_name . ' <' . $from_email . '>',
'smtp_host' => $this->config['host'],
'message_id' => $message_id,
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
'message_id' => $message_id,
'sent_to' => $sent_to,
'attachments_sent' => $attachments_sent,
'attachments_skipped' => $attachments_skipped,
);

} catch (\PHPMailer\PHPMailer\Exception $e) {
ccsp_log('[CCSP Mailer SMTP] PHPMailer Exception: ' . $e->getMessage());

$this->database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'SMTP_Mailer',
'action' => 'email_send_exception',
'description' => 'Email sending failed: ' . $e->getMessage(),
'metadata' => array(
'email_to' => isset($to_list) ? implode(',', $to_list) : 'unknown',
'subject' => isset($subject) ? $subject : 'unknown',
'smtp_host' => $this->config['host'],
'error_message' => $e->getMessage(),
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

} catch (Exception $e) {
ccsp_log('[CCSP Mailer SMTP] Exception: ' . $e->getMessage());

$this->database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'SMTP_Mailer',
'action' => 'email_send_exception',
'description' => 'Email sending failed: ' . $e->getMessage(),
'metadata' => array(
'email_to' => isset($to_list) ? implode(',', $to_list) : 'unknown',
'subject' => isset($subject) ? $subject : 'unknown',
'smtp_host' => $this->config['host'],
'error_message' => $e->getMessage(),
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
ccsp_log('[CCSP Mailer SMTP] Attachment processing error: ' . $e->getMessage());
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

$mailer = new \PHPMailer\PHPMailer\PHPMailer(true);
$mailer->isSMTP();
$mailer->Host = $this->config['host'];
$mailer->Port = intval($this->config['port']);
$mailer->SMTPAuth = true;
$mailer->Username = $this->config['username'];
$mailer->Password = $this->config['password'];
$mailer->SMTPSecure = $this->config['secure'] ?: \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
$mailer->Timeout = intval($this->config['timeout']);

$mailer->smtpConnect();

if (!$mailer->smtpConnect()) {
throw new Exception(__('SMTP connection failed', 'ccsp-mailer'));
}

if (!$mailer->smtp->authenticate($this->config['username'], $this->config['password'])) {
throw new Exception(__('SMTP authentication failed', 'ccsp-mailer'));
}

$mailer->smtpClose();

return array(
'success' => true,
'message' => __('SMTP connection successful', 'ccsp-mailer'),
'host' => $this->config['host'],
'port' => $this->config['port'],
);

} catch (\PHPMailer\PHPMailer\Exception $e) {
return array(
'success' => false,
'error' => $e->getMessage(),
);
} catch (Exception $e) {
return array(
'success' => false,
'error' => $e->getMessage(),
);
}
}
}