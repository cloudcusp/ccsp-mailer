<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Mailer_Email_Sender {

private $provider;
private $settings;
private $database;

public function __construct() {
$this->database = new CCSP_Mailer_Database();
$this->provider = $this->database->get_setting_op('email_provider', 'ccspmailer_email_provider', 'wp_mail');
$this->settings = $this->get_email_settings();

}

private function get_email_settings() {
return array(

'email_provider' => $this->database->get_setting_op('email_provider', 'ccspmailer_email_provider', 'wp_mail'),

'from_name' => $this->database->get_setting_op('email_from_name', 'ccspmailer_from_name', get_bloginfo('name')),
'from_email' => $this->database->get_setting_op('email_from_address'),
'reply_to' => $this->database->get_setting_op('email_reply_to'),
'reply_to_name' => $this->database->get_setting_op('email_reply_to_name'),

'rate_limit' => intval($this->database->get_setting_op('rate_limit', 'ccspmailer_rate_limit', 1000)),
'batch_size' => intval($this->database->get_setting_op('batch_size', 'ccspmailer_batch_size', 50)),
'max_retries' => intval($this->database->get_setting_op('max_retries', 'ccspmailer_max_retries', 3)),

'sendgrid_api_key' => $this->database->get_setting_op('sendgrid_api_key', 'ccspmailer_sendgrid_api_key', ''),

'mailgun_api_key' => $this->database->get_setting_op('mailgun_api_key', 'ccspmailer_mailgun_api_key', ''),
'mailgun_domain' => $this->database->get_setting_op('mailgun_domain', 'ccspmailer_mailgun_domain', ''),

'ses_access_key' => $this->database->get_setting_op('ses_access_key', 'ccspmailer_ses_access_key', ''),
'ses_secret_key' => $this->database->get_setting_op('ses_secret_key', 'ccspmailer_ses_secret_key', ''),
'ses_region' => $this->database->get_setting_op('ses_region', 'ccspmailer_ses_region', 'us-east-1'),

'emailit_api_key' => $this->database->get_setting_op('emailit_api_key', 'ccspmailer_emailit_api_key', ''),
'emailit_rate_limit_per_second' => intval($this->database->get_setting_op('emailit_rate_limit_per_second', 'ccspmailer_emailit_rate_limit_per_second', 100)),
'emailit_rate_limit_per_day' => intval($this->database->get_setting_op('emailit_rate_limit_per_day', 'ccspmailer_emailit_rate_limit_per_day', 10000)),

'double_optin_form_security_provider' => $this->database->get_setting_op('double_optin_form_security_provider', 'ccspmailer_double_optin_form_security_provider', 'none'),
'double_optin_google_recaptcha_site_key' => $this->database->get_setting_op('double_optin_google_recaptcha_site_key', 'ccspmailer_double_optin_google_recaptcha_site_key', ''),
'double_optin_google_recaptcha_secret_key' => $this->database->get_setting_op('double_optin_google_recaptcha_secret_key', 'ccspmailer_double_optin_google_recaptcha_secret_key', ''),
'double_optin_hcaptcha_site_key' => $this->database->get_setting_op('double_optin_hcaptcha_site_key', 'ccspmailer_double_optin_hcaptcha_site_key', ''),
'double_optin_hcaptcha_secret_key' => $this->database->get_setting_op('double_optin_hcaptcha_secret_key', 'ccspmailer_double_optin_hcaptcha_secret_key', ''),
'double_optin_turnstile_site_key' => $this->database->get_setting_op('double_optin_turnstile_site_key', 'ccspmailer_double_optin_turnstile_site_key', ''),
'double_optin_turnstile_secret_key' => $this->database->get_setting_op('double_optin_turnstile_secret_key', 'ccspmailer_double_optin_turnstile_secret_key', ''),

'custom_smtp_host' => $this->database->get_setting_op('custom_smtp_host', 'ccspmailer_custom_smtp_host', ''),
'custom_smtp_port' => intval($this->database->get_setting_op('custom_smtp_port', 'ccspmailer_custom_smtp_port', 587)),
'custom_smtp_user' => $this->database->get_setting_op('custom_smtp_user', 'ccspmailer_custom_smtp_user', ''),
'custom_smtp_pass' => $this->database->get_setting_op('custom_smtp_pass', 'ccspmailer_custom_smtp_pass', ''),
'custom_smtp_secure' => $this->database->get_setting_op('custom_smtp_secure', 'ccspmailer_custom_smtp_secure', 'tls'),
'custom_smtp_from_email' => $this->database->get_setting_op('custom_smtp_from_email', 'ccspmailer_custom_smtp_from_email', ''),
'custom_smtp_from_name' => $this->database->get_setting_op('custom_smtp_from_name', 'ccspmailer_custom_smtp_from_name', ''),

);
}

public function send_email($email_data) {
try {

if (!is_object($email_data) && !is_array($email_data)) {
throw new Exception(__('Invalid email_data format', 'ccsp-mailer'));
}

$email_data = $this->normalize_input_format($email_data);

if (!$this->validate_required_fields($email_data)) {
throw new Exception(__('Email data missing required fields (to/subject/body)', 'ccsp-mailer'));
}

$email_data = $this->normalize_email_data($email_data);

$email_data = $this->sanitize_email_data($email_data);

switch ($this->provider) {
case 'sendgrid':
return $this->send_via_sendgrid($email_data);
case 'mailgun':
return $this->send_via_mailgun($email_data);
case 'ses':
return $this->send_via_ses($email_data);
case 'emailit':
case 'emailit_api':
return $this->send_via_emailit_api($email_data);
case 'emailit_smtp':
return $this->send_via_emailit_smtp($email_data);
case 'custom_smtp':
return $this->send_via_custom_smtp($email_data);
case 'wp_mail':
default:
return $this->send_via_wp_mail($email_data);
}

} catch (Exception $e) {

$this->database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'System',
'action' => 'Email Sending Failed',
'description' => 'Email sending failed In the bridge with error: ' . $e->getMessage(),
'metadata' => array(
'email_provider' => $this->provider,
'email_data' => is_array($email_data) ? $email_data : (is_object($email_data) ? get_object_vars($email_data) : $email_data),

),
'type' => 'system_event',
'severity' => 'Critical',
));

ccsp_log('[CCSP Mailer] send_email: Exception - ' . $e->getMessage());
return array(
'success' => false,
'error' => $e->getMessage(),
'provider' => $this->provider
);
}
}

private function normalize_input_format($email_data) {

if (is_object($email_data)) {
$email_data = (array) $email_data;
}

if (!is_array($email_data)) {
throw new Exception( esc_html__( 'Email data must be array or object', 'ccsp-mailer' ) );

}

$normalized = new stdClass();

$key_mappings = array(

'email_to' => array('to', 'recipient', 'email_to'),
'email_cc' => array('cc', 'email_cc'),
'email_bcc' => array('bcc', 'email_bcc'),

'email_subject' => array('subject', 'email_subject', 'title'),

'email_body' => array('body', 'html', 'email_body', 'content', 'message'),
'email_text' => array('text', 'email_text', 'plain_text', 'text_body'),
'email_preheader' => array('preheader', 'email_preheader', 'preview_text', 'summary'),

'from_email' => array('from', 'from_email', 'sender', 'sender_email'),
'from_name' => array('from_name', 'sender_name'),

'email_reply_to' => array('reply_to', 'email_reply_to', 'replyto'),
'email_reply_to_name' => array('reply_to_name', 'email_reply_to_name'),

'attachments' => array('attachments', 'files', 'attachments_list'),

'headers' => array('headers', 'custom_headers', 'email_headers'),

'send_plain_text' => array('send_plain_text', 'include_text', 'plain_text_enabled'),
);

foreach ($key_mappings as $standard_key => $possible_keys) {
foreach ($possible_keys as $key) {
if (isset($email_data[$key]) && !isset($normalized->{$standard_key})) {
$normalized->{$standard_key} = $email_data[$key];
break;
}
}
}

foreach ($email_data as $key => $value) {
if (!in_array($key, array_merge(...array_values($key_mappings)))) {
$normalized->{$key} = $value;
}
}

return $normalized;
}

private function validate_required_fields($email_data) {

$has_recipient = !empty($email_data->email_to) ||
!empty($email_data->email_cc) ||
!empty($email_data->email_bcc);

$has_subject = !empty($email_data->email_subject);

$has_body = !empty($email_data->email_body) || !empty($email_data->email_text);

return $has_recipient && $has_subject && $has_body;
}

private function sanitize_email_data($email_data) {

$email_data->email_subject = wp_strip_all_tags($email_data->email_subject ?? '');
$email_data->from_name = sanitize_text_field($email_data->from_name ?? '');
$email_data->email_reply_to_name = sanitize_text_field($email_data->email_reply_to_name ?? '');

if (!empty($email_data->from_email)) {
$email_data->from_email = sanitize_email($email_data->from_email);
}
if (!empty($email_data->email_reply_to)) {
$email_data->email_reply_to = sanitize_email($email_data->email_reply_to);
}

if (!empty($email_data->email_to)) {
if (is_array($email_data->email_to)) {
$email_data->email_to = array_map('sanitize_email', $email_data->email_to);
$email_data->email_to = array_filter($email_data->email_to);
} else {
$email_data->email_to = sanitize_email($email_data->email_to);
}
}

if (!empty($email_data->email_preheader)) {
$email_data->email_preheader = sanitize_text_field($email_data->email_preheader);
}

return $email_data;
}

private function normalize_email_data($email_data) {

if (!isset($email_data->from_name) || empty($email_data->from_name)) {
$email_data->from_name = $this->settings['from_name'] ?? get_bloginfo('name');
}

if (!isset($email_data->from_email) || empty($email_data->from_email)) {
$email_data->from_email = $this->settings['from_email'] ?? '';
}

if (!isset($email_data->email_reply_to) || empty($email_data->email_reply_to)) {
$email_data->email_reply_to = $this->settings['reply_to'] ?? $email_data->from_email;
}

if (!isset($email_data->email_reply_to_name) || empty($email_data->email_reply_to_name)) {
$email_data->email_reply_to_name = $this->settings['reply_to_name'] ?? $email_data->from_name;
}

if (empty($email_data->email_body) && !empty($email_data->email_text)) {
$email_data->email_body = $email_data->email_text;
}

if (!isset($email_data->send_plain_text)) {
$email_data->send_plain_text = true;
}

return $email_data;
}

private function send_via_wp_mail($email_data) {
try {
ccsp_log('send_via_wp_mail: Sending email to ' . $email_data->email_to);

$headers = array();

if (!empty($email_data->from_email)) {
$from_name = !empty($email_data->from_name) ? $email_data->from_name : '';
$headers[] = 'From: ' . $from_name . ' <' . $email_data->from_email . '>';
}

if (!empty($email_data->email_reply_to)) {
$reply_to_name = !empty($email_data->email_reply_to_name) ? $email_data->email_reply_to_name : '';
$headers[] = 'Reply-To: ' . $reply_to_name . ' <' . $email_data->email_reply_to . '>';
}

$headers[] = 'Content-Type: text/html; charset=UTF-8';

$content = !empty($email_data->email_body) ? $email_data->email_body : '';

if (!empty($email_data->email_preheader)) {
$preheader = '<span style="display:none!important;color:transparent;max-height:0;max-width:0;opacity:0;overflow:hidden;visibility:hidden;">'
. esc_html($email_data->email_preheader) .
'</span>';
$content = $preheader . $content;
}

$result = wp_mail(
$email_data->email_to,
$email_data->email_subject,
$content,
$headers
);

if ($result) {
ccsp_log('send_via_wp_mail: Email sent successfully to ' . $email_data->email_to);
return array('success' => true, 'error' => '');
} else {
$error = __('Failed to send email via wp_mail', 'ccsp-mailer');
ccsp_log('send_via_wp_mail: ' . $error);
return array('success' => false, 'error' => $error);
}

} catch (Exception $e) {
ccsp_log('send_via_wp_mail: Exception - ' . $e->getMessage());
return array('success' => false, 'error' => $e->getMessage());
}
}

private function send_via_sendgrid($email_data) {
try {
if (empty($this->settings['api_key'])) {
throw new Exception(__('SendGrid API key not configured', 'ccsp-mailer'));
}

$url = 'https://api.sendgrid.com/v3/mail/send';

$data = array(
'personalizations' => array(
array(
'to' => array(array('email' => $email_data->email_to)),
'subject' => $email_data->email_subject
)
),
'from' => array(
'email' => $email_data->from_email,
'name' => $email_data->from_name
),
'reply_to' => array(
'email' => $email_data->email_reply_to
),
'content' => array(
array(
'type' => 'text/html',
'value' => $email_data->email_body
)
)
);

$response = wp_remote_post($url, array(
'headers' => array(
'Authorization' => 'Bearer ' . $this->settings['api_key'],
'Content-Type' => 'application/json'
),
'body' => json_encode($data),
'timeout' => 30
));

if (is_wp_error($response)) {
throw new Exception($response->get_error_message());
}

$response_code = wp_remote_retrieve_response_code($response);

if ($response_code === 202) {
ccsp_log('send_via_sendgrid: Email sent successfully');
return array('success' => true, 'error' => '');
} else {
$body = wp_remote_retrieve_body($response);
$error_data = json_decode($body, true);
$error_msg = $error_data['errors'][0]['message'] ?? 'SendGrid API error';
throw new Exception($error_msg);
}

} catch (Exception $e) {
ccsp_log('send_via_sendgrid: ' . $e->getMessage());
return array('success' => false, 'error' => $e->getMessage());
}
}

private function send_via_mailgun($email_data) {
try {
if (empty($this->settings['api_key'])) {
throw new Exception(__('Mailgun API key not configured', 'ccsp-mailer'));
}

$domain = get_option('ccspmailer_mailgun_domain', '');
if (empty($domain)) {
throw new Exception(__('Mailgun domain not configured', 'ccsp-mailer'));
}

$url = "https://api.mailgun.net/v3/{$domain}/messages";

$data = array(
'from' => $email_data->from_name . ' <' . $email_data->from_email . '>',
'to' => $email_data->email_to,
'subject' => $email_data->email_subject,
'html' => $email_data->email_body,
'h:Reply-To' => $email_data->email_reply_to
);

$response = wp_remote_post($url, array(
'headers' => array(
'Authorization' => 'Basic ' . base64_encode('api:' . $this->settings['api_key'])
),
'body' => $data,
'timeout' => 30
));

if (is_wp_error($response)) {
throw new Exception($response->get_error_message());
}

$response_code = wp_remote_retrieve_response_code($response);

if ($response_code === 200) {
ccsp_log('send_via_mailgun: Email sent successfully');
return array('success' => true, 'error' => '');
} else {
$body = wp_remote_retrieve_body($response);
$error_data = json_decode($body, true);
$error_msg = $error_data['message'] ?? 'Mailgun API error';
throw new Exception($error_msg);
}

} catch (Exception $e) {
ccsp_log('send_via_mailgun: ' . $e->getMessage());
return array('success' => false, 'error' => $e->getMessage());
}
}

public function send_via_emailit_api($email_data) {

$response_code = 0;
$body = '';
$attachments_payload = array();
$attachments_skipped = array();

try {
$api_key = $this->settings['emailit_api_key'] ?? '';
if (empty($api_key)) {
ccsp_log('[CCSP Mailer] Missing Emailit API key.');
throw new Exception(__('Emailit API key not configured', 'ccsp-mailer'));
}

$url = 'https://api.emailit.com/v2/emails';

if (!is_array($email_data)) {
ccsp_log('[CCSP Mailer] Normalizing non-array $email_data input.');
$email_data = (array) $email_data;
}

$send_plain_text = isset($email_data['send_plain_text'])
? boolval($email_data['send_plain_text'])
: ( isset($this->settings['ccsp_emailit_send_plain_text'])
? boolval($this->settings['ccsp_emailit_send_plain_text'])
: true );

$normalize_recipients = function($to) {
$valid = array();
if (is_array($to)) {
foreach ($to as $t) {
$s = sanitize_email($t);
if (!empty($s)) $valid[] = $s;
}
return $valid;
}
$single = sanitize_email($to ?? '');
return $single ? array($single) : array();
};

$raw_to = $email_data['to'] ?? $email_data['email_to'] ?? ($email_data['to']['email'] ?? '');
$to_list = $normalize_recipients($raw_to);

$subject = sanitize_text_field($email_data['email_subject'] ?? ($email_data['to']['email_subject'] ?? ''));
$html_raw = $email_data['html'] ?? $email_data['email_body'] ?? ($email_data['to']['email_body'] ?? '');

$html_raw = wp_unslash(
$email_data['html']
?? $email_data['email_body']
?? ($email_data['to']['email_body'] ?? '')
);

$allowed_html = wp_kses_allowed_html('post');

$allowed_html['style'] = array();

$allowed_html['a'] = array(
'href' => true,
'title' => true,
'rel' => true,
'target' => true,
'class' => true,
'id' => true,
'style' => true,
);

$html = $html_raw;

$text = '';
if ($send_plain_text) {
if (!empty($html)) {

$html_no_css = preg_replace('#<(style|script|noscript)[^>]*>.*?</\1>#is', '', $html);

$html_no_css = preg_replace('/<!--.*?-->/s', '', $html_no_css);

$text = wp_strip_all_tags($html_no_css);
} else {

$text = wp_strip_all_tags($email_data['text'] ?? '');
}
}

$from_name = sanitize_text_field($email_data['from_name'] ?? $this->settings['ccsp_emailit_from_name'] ?? '');
$from_email = sanitize_email($email_data['from_email'] ?? $this->settings['ccsp_emailit_from_email'] ?? '');

if (empty($to_list) || empty($subject) || empty($html)) {
ccsp_log('[CCSP Mailer] Missing required email fields. Recipients: ' . count($to_list) . ', Subject present: ' . (!empty($subject) ? 'yes' : 'no') . ', HTML present: ' . (!empty($html) ? 'yes' : 'no'));
throw new Exception(__('Required email fields are missing (to/subject/html).', 'ccsp-mailer'));
}

$from_formatted = '';
if (!empty($from_name) && !empty($from_email)) {
$from_formatted = "{$from_name} <{$from_email}>";
} else {
$from_formatted = $from_email ?: $from_name;
}

$data = array(
'from' => $from_formatted,
'to' => implode(',', $to_list),
'reply_to' => sanitize_email($email_data['email_reply_to'] ?? ($this->settings['reply_to'] ?? '')),
'subject' => $subject,
'html' => $html,
);

if ($send_plain_text && !empty($text)) {

$data['text'] = $text;
}

if (!empty($email_data['headers']) && is_array($email_data['headers'])) {
$safe_headers = array();
foreach ($email_data['headers'] as $hk => $hv) {
$hk = wp_strip_all_tags((string)$hk);
$hv = wp_strip_all_tags((string)$hv);
if ($hk !== '') $safe_headers[$hk] = $hv;
}
if (!empty($safe_headers)) {

$data['headers'] = $safe_headers;
}
}

$attachments_input = $email_data['attachments'] ?? $email_data['files'] ?? array();
ccsp_log('attachments input received is :' . print_r($attachments_input, true));
if (!is_array($attachments_input)) {
$attachments_input = array($attachments_input);
}

$max_attachment_size = apply_filters('ccsp_mailer_max_attachment_size', 10 * 1024 * 1024);

$is_base64 = function($s) {
if (!is_string($s) || $s === '') return false;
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

if (!empty($att['content'])) {
$raw_content = $att['content'];
if ($is_base64($raw_content)) {
$content_b64 = preg_replace('/\s+/', '', $raw_content);
} else {
$content_b64 = base64_encode($raw_content);
}
if (!$filename) $filename = 'attachment_' . $idx;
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
if (!$filename) $filename = basename($path);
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
if (!$filename) $filename = basename($file_path);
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
if (!$filename) $filename = $att['name'] ?? basename($tmp);
if (!$content_type) {
$det = @mime_content_type($tmp);
$content_type = $det ?: '';
}
} else {
$attachments_skipped[] = $filename ?: "attachment_index_{$idx} (no source)";
continue;
}

$filename = sanitize_file_name($filename);
if ($filename === '') $filename = 'attachment_' . $idx;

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

} catch (Exception $e) {
ccsp_log('[CCSP Mailer] Attachment handling error index ' . $idx . ': ' . $e->getMessage());
$attachments_skipped[] = 'attachment_index_' . $idx . ' (error)';
continue;
}
}

if (!empty($attachments_payload)) {
$data['attachments'] = $attachments_payload;
ccsp_log('[CCSP Mailer] Attachments prepared: ' . count($attachments_payload) . ' (skipped: ' . count($attachments_skipped) . ')');
} elseif (!empty($attachments_input)) {
ccsp_log('[CCSP Mailer] Attachments provided but none could be prepared. Skipped: ' . json_encode($attachments_skipped));
}

$filenames = array_map(function($a){ return $a['filename']; }, $attachments_payload);
$log_summary = array(
'to_count' => count($to_list),
'subject' => $subject,
'attachments_count' => count($attachments_payload),
'attachment_names' => $filenames,
'attachments_skipped' => $attachments_skipped,
'send_plain_text' => $send_plain_text ? 'true' : 'false',
);
ccsp_log('[CCSP Mailer] Sending email via Emailit API: ' . wp_json_encode($log_summary));

$response = wp_remote_post($url, array(
'headers' => array(
'Authorization' => 'Bearer ' . $api_key,
'Content-Type' => 'application/json',
),
'body' => wp_json_encode($data),
'timeout' => 60,
));

if (is_wp_error($response)) {
$err_msg = $response->get_error_message();
ccsp_log('[CCSP Mailer] WP Error: ' . $err_msg);
throw new Exception($err_msg);
}

$response_code = wp_remote_retrieve_response_code($response);
$body = wp_remote_retrieve_body($response);

ccsp_log("[CCSP Mailer] API Response Code: $response_code | Body size: " . strlen($body));

if ($response_code >= 200 && $response_code < 300) {
return array(
'success' => true,
'error' => '',
'response_code' => $response_code,
'response_body' => $body,
'attachments_sent' => count($attachments_payload),
'attachments_skipped' => $attachments_skipped,
);
}

$error_data = json_decode($body, true);
if (json_last_error() !== JSON_ERROR_NONE) {
ccsp_log('[CCSP Mailer] Non-JSON error response: ' . $body);
throw new Exception('Emailit API error: ' . $body);
}

$api_error_msg = $error_data['message'] ?? var_export($error_data, true);
ccsp_log('[CCSP Mailer] API Error: ' . $api_error_msg);

$error_log_data = array(
'error_message' => $api_error_msg,
'response_code' => $response_code,
'response_body' => $body,
'attachments_sent' => count($attachments_payload),
'attachments_skipped' => $attachments_skipped,
);

$this->database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'Emailit_api',
'action' => 'send_email_bridge_error',
'description' => 'Email sending to ' . $to_list . ' failed with error: ' . $api_error_msg,
'metadata' => array(

'email_to' => $to_list,
'subject' => $subject,
'from' => 'Real Emailit API',
'response_code' => $response_code,
'response_body' => $body,
'attachments_sent' => count($attachments_payload),
'attachments_skipped' => $attachments_skipped,
'email_raw_input_params' => $log_summary,
'email_log_timestamp' => current_time('Y-m-d H:i:s'),

),
'type' => 'api_event',
'severity' => 'error',
));

throw new Exception('Emailit API error: ' . $api_error_msg);

} catch (Exception $e) {
ccsp_log('[CCSP Mailer] Exception: ' . $e->getMessage());

$this->database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'Emailit_api',
'action' => 'send_email_bridge_exception',
'description' => 'Email sending to ' . (isset($to_list) ? implode(',', $to_list) : 'unknown') . ' failed with exception: ' . $e->getMessage(),
'metadata' => array(

'email_to' => isset($to_list) ? implode(',', $to_list) : 'unknown',
'subject' => isset($subject) ? $subject : 'unknown',
'from' => isset($from_formatted) ? $from_formatted : 'unknown',
'response_code' => isset($response_code) ? $response_code : 0,
'response_body' => isset($body) ? $body : '',
'attachments_sent' => isset($attachments_payload) ? count($attachments_payload) : 0,
'attachments_skipped' => isset($attachments_skipped) ? $attachments_skipped : array(),
'email_raw_input_params' => isset($log_summary) ? $log_summary : array(),
'email_log_timestamp' => current_time('Y-m-d H:i:s'),
),
'type' => 'api_event',
'severity' => 'error',
));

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

private function send_via_emailit_smtp($email_data) {
try {
$smtp_host = $this->settings['ccsp_emailit_smtp_host'];
$smtp_port = $this->settings['ccsp_emailit_smtp_port'] ?: 587;
$smtp_user = $this->settings['ccsp_emailit_smtp_user'];
$smtp_pass = $this->settings['ccsp_emailit_smtp_pass'];
$smtp_secure = $this->settings['ccsp_emailit_smtp_secure'] ?: 'tls';

if (empty($smtp_host) || empty($smtp_user) || empty($smtp_pass)) {
throw new Exception(__('Emailit SMTP settings not configured', 'ccsp-mailer'));
}

if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php';
require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';
}

$mail = new PHPMailer\PHPMailer\PHPMailer(true);

$mail->isSMTP();
$mail->Host = $smtp_host;
$mail->Port = intval($smtp_port);
$mail->SMTPAuth = true;
$mail->Username = $smtp_user;
$mail->Password = $smtp_pass;
$mail->SMTPSecure = $smtp_secure;
$mail->CharSet = 'UTF-8';

$mail->setFrom($email_data->from_email, $email_data->from_name);
$mail->addAddress($email_data->email_to);

if (!empty($email_data->email_reply_to)) {
$mail->addReplyTo($email_data->email_reply_to, $email_data->email_reply_to_name);
}

$mail->Subject = $email_data->email_subject;
$mail->Body = $email_data->email_body;
$mail->isHTML(true);

if (!empty($email_data->email_preheader)) {
$preheader = '<span style="display:none!important;color:transparent;max-height:0;max-width:0;opacity:0;overflow:hidden;visibility:hidden;">'
. esc_html($email_data->email_preheader) .
'</span>';
$mail->Body = $preheader . $mail->Body;
}

$mail->send();

ccsp_log('send_via_emailit_smtp: Email sent successfully to ' . $email_data->email_to);
return array('success' => true, 'error' => '');

} catch (Exception $e) {
ccsp_log('send_via_emailit_smtp: ' . $e->getMessage());
return array('success' => false, 'error' => $e->getMessage());
}
}

private function send_via_custom_smtp($email_data) {
try {
$smtp_host = $this->settings['custom_smtp_host'];
$smtp_port = $this->settings['custom_smtp_port'] ?: 587;
$smtp_user = $this->settings['custom_smtp_user'];
$smtp_pass = $this->settings['custom_smtp_pass'];
$smtp_secure = $this->settings['custom_smtp_secure'] ?: 'tls';

if (empty($smtp_host) || empty($smtp_user) || empty($smtp_pass)) {
throw new Exception(__('Custom SMTP settings not configured', 'ccsp-mailer'));
}

if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php';
require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';
}

$mail = new PHPMailer\PHPMailer\PHPMailer(true);

$mail->isSMTP();
$mail->Host = sanitize_text_field($smtp_host);
$mail->Port = intval($smtp_port);
$mail->SMTPAuth = true;
$mail->Username = sanitize_text_field($smtp_user);
$mail->Password = $smtp_pass;
$mail->SMTPSecure = sanitize_text_field($smtp_secure);
$mail->CharSet = 'UTF-8';
$mail->Timeout = 30;

if (defined('WP_DEBUG') && WP_DEBUG) {
$mail->SMTPDebug = 2;
}

$from_email = !empty($email_data->from_email) ? $email_data->from_email : $this->settings['custom_smtp_from_email'];
if (empty($from_email)) {
$from_email = get_option('admin_email');
}

$from_name = !empty($email_data->from_name) ? $email_data->from_name : $this->settings['custom_smtp_from_name'];
if (empty($from_name)) {
$from_name = get_bloginfo('name');
}

$mail->setFrom($from_email, $from_name);
$mail->addAddress($email_data->email_to);

if (!empty($email_data->email_reply_to)) {
$reply_to_name = !empty($email_data->email_reply_to_name) ? $email_data->email_reply_to_name : '';
$mail->addReplyTo($email_data->email_reply_to, $reply_to_name);
}

$mail->Subject = $email_data->email_subject;
$mail->Body = $email_data->email_body;
$mail->isHTML(true);

if (!empty($email_data->email_preheader)) {
$preheader = '<span style="display:none!important;color:transparent;max-height:0;max-width:0;opacity:0;overflow:hidden;visibility:hidden;">'
. esc_html($email_data->email_preheader) .
'</span>';
$mail->Body = $preheader . $mail->Body;
}

$mail->send();

ccsp_log('send_via_custom_smtp: Email sent successfully to ' . $email_data->email_to . ' via ' . $smtp_host);

return array('success' => true, 'error' => '');

} catch (PHPMailer\PHPMailer\Exception $e) {
$error = 'PHPMailer Error: ' . $e->errorMessage();
ccsp_log('send_via_custom_smtp: ' . $error);
return array('success' => false, 'error' => $error);

} catch (Exception $e) {
ccsp_log('send_via_custom_smtp: ' . $e->getMessage());
return array('success' => false, 'error' => $e->getMessage());
}
}

private function send_via_ses($email_data) {
ccsp_log('send_via_ses: SES not implemented yet');
throw new Exception( esc_html__( 'Amazon SES integration not implemented yet', 'ccsp-mailer' ) );

}

public function test_configuration($test_email) {
$test_data = (object) array(
'email_to' => $test_email,
'email_subject' => __('CCSP Mailer Test Email', 'ccsp-mailer'),
'email_body' => '<h2>' . __('Test Email', 'ccsp-mailer') . '</h2><p>' . __('This is a test email from CCSP Mailer plugin. If you received this, your email configuration is working correctly!', 'ccsp-mailer') . '</p>',
'from_name' => $this->settings['from_name'],
'from_email' => $this->settings['from_email'],
'email_reply_to' => $this->settings['reply_to']
);

return $this->send_email($test_data);
}

public function get_social_links() {
$links = array(
'facebook' => get_option('ccspmailer_facebook', '#'),
'twitter' => get_option('ccspmailer_twitter', '#'),
'linkedin' => get_option('ccspmailer_linkedin', '#'),
'instagram' => get_option('ccspmailer_instagram', '#'),
'pinterest' => get_option('ccspmailer_pinterest', '#'),
'youtube' => get_option('ccspmailer_youtube', '#'),
'whatsapp' => get_option('ccspmailer_whatsapp', '#'),
);

$locations = get_nav_menu_locations();
if (isset($locations['social-menu'])) {
$menu = wp_get_nav_menu_object($locations['social-menu']);
$menu_items = wp_get_nav_menu_items($menu->term_id);

if ($menu_items) {
foreach ($menu_items as $item) {
$url = $item->url;
$title = strtolower($item->title);

foreach ($links as $network => $default_url) {
if (
strpos($title, $network) !== false ||
strpos($url, $network . '.com') !== false
) {
$links[$network] = $url;
}
}
}
}
}
ccsp_log('Social links fetched from theme: ' . print_r($links, true));
return $links;
}

public static function personalize_email_content($content, $subscriber, $campaign, $campaign_settings) {

$social_links = ccspmailer_get_social_links();

$template_builder = new ccspmailer_TemplateBuilder();

$processed_content = $template_builder->processEmailContent($content, $subscriber, $campaign, $campaign_settings, $social_links);

if ($processed_content === $content) {
$tags = array(
'{{first_name}}' => $subscriber->first_name ?? '',
'{{last_name}}' => $subscriber->last_name ?? '',
'{{email}}' => $subscriber->email ?? '',
'{{company_name}}' => get_option('ccspmailer_company_name', get_bloginfo('name')),
'{{website_url}}' => home_url(),
'{{unsubscribe_url}}' => self::generate_unsubscribe_link($subscriber),
'{{manage_preferences_url}}' => self::generate_manage_preferences_link($subscriber)
);
$processed_content = str_replace(array_keys($tags), array_values($tags), $content);
}

if (!empty($campaign_settings['preheader'])) {
$preheader_html = '<span style="display:none;visibility:hidden;mso-hide:all;">' . esc_html($campaign_settings['preheader']) . '</span>';
$processed_content = str_replace('<body', $preheader_html . '<body', $processed_content);
}

$tracking_pixel_url = self::generate_tracking_pixel_url($campaign->id, $subscriber->id);
$tracking_pixel = '<img src="' . esc_url($tracking_pixel_url) . '" width="1" height="1" alt="" style="display:none;border:0;" />';

if (strpos($processed_content, '</body>') !== false) {
$processed_content = str_replace('</body>', $tracking_pixel . '</body>', $processed_content);
} else {
$processed_content .= $tracking_pixel;
}

if (!empty($campaign_settings['track_clicks'])) {
$processed_content = self::wrap_links_for_tracking($processed_content, $campaign->id, $subscriber->id);
}

return $processed_content;
}

public static function generate_tracking_pixel_url($campaign_id, $subscriber_id) {
$tracking_params = array(
'ccspmopn' => 1,
'cid' => intval($campaign_id),
'sid' => intval($subscriber_id)
);

return add_query_arg($tracking_params, home_url('/'));
}

public static function generate_unsubscribe_link($subscriber) {
$unique_id = $subscriber->unique_id;

$token = $subscriber->unsubscribe_token;
return add_query_arg(array(
'action' => 'ccspmailer_unsubscribe',
'uid' => $unique_id,
'token' => $token,
'utm_source' => 'email',
'utm_medium' => 'unsubscribe',
'utm_campaign' => 'mailer'
), home_url('/'));
}

public static function generate_manage_preferences_link($subscriber) {
$unique_id = $subscriber->unique_id;

$token = $subscriber->manage_preferences_token;
return add_query_arg(array(
'action' => 'ccspmailer_manage_preferences',
'uid' => $unique_id,
'token' => $token,
'utm_source' => 'email',
'utm_medium' => 'preferences',
'utm_campaign' => 'mailer'
), home_url('/'));
}

public static function wrap_links_for_tracking($content, $campaign_id, $subscriber_id) {
return preg_replace_callback(
'/<a\s+[^>]*href=["\']([^"\']+)["\'][^>]*>/i',
function ($matches) use ($campaign_id, $subscriber_id) {
$url = $matches[1];

if (
strpos($url, 'ccspmailer_unsubscribe') !== false ||
strpos($url, 'ccspmailer_manage_preferences') !== false
) {
return $matches[0];
}

if (!filter_var($url, FILTER_VALIDATE_URL)) {
return $matches[0];
}
$scheme = wp_parse_url($url, PHP_URL_SCHEME);
if ($scheme !== 'http' && $scheme !== 'https') {
return $matches[0];
}

$b64 = base64_encode($url);

$b64_url = rtrim(strtr($b64, '+/', '-_'), '=');

$track_args = array(
'ccspmk' => 1,
'cid' => $campaign_id,
'sid' => $subscriber_id,
'goto' => $b64_url
);

$track_url = add_query_arg($track_args, home_url('/'));

$track_url = esc_url_raw($track_url);

return str_replace($url, esc_url($track_url), $matches[0]);
},
$content
);
}

}