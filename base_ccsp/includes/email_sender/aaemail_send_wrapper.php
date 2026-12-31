<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Mailer_Email_Sender_wrapper {

private $database;

private $provider;

private $provider_type;

private $global_settings;

private $rate_limit_config;

private $last_error = '';

private $rate_tracker = array(
'emails_sent_this_second' => 0,
'last_send_time' => 0
);

private $quota_tracker = array(
'quota_used_today' => 0,
'quota_daily_limit' => 0,
'quota_reset_time' => '',
'last_db_sync_time' => 0,
'sends_since_last_sync' => 0,
'db_sync_interval_seconds' => 600,
'db_sync_threshold_sends' => 100
);

public function __construct() {
try {
$this->database = new CCSP_Mailer_Database();

$this->provider_type = $this->database->get_setting_op('email_provider', 'ccspmailer_email_provider', 'wp_mail');

if (empty($this->provider_type)) {
throw new Exception(__('Email provider type not configured', 'ccsp-mailer'));
}

$this->global_settings = $this->get_global_settings();

$this->rate_limit_config = array(
'email_rate_limit' => intval($this->database->get_setting_op('email_rate_limit', 0)),
'email_daily_limit' => intval($this->database->get_setting_op('email_daily_limit', 0))
);

$this->rate_tracker['last_send_time'] = time();
$this->rate_tracker['emails_sent_this_second'] = 0;

$this->initialize_quota_tracking();

$this->initialize_provider();

ccsp_log('[CCSP Mailer Wrapper] Initialized with provider: ' . $this->provider_type);

} catch ( Exception $e ) {
ccsp_log( '[CCSP Mailer Wrapper] Constructor Error: ' . $e->getMessage() );
throw $e;
}

}

private function get_global_settings() {
return array(

'from_name' => $this->database->get_setting_op('email_from_name', 'ccspmailer_from_name', get_bloginfo('name')),
'from_email' => $this->database->get_setting_op('email_from_address'),
'reply_to' => $this->database->get_setting_op('email_reply_to'),
'reply_to_name' => $this->database->get_setting_op('email_reply_to_name'),

'rate_limit' => intval($this->database->get_setting_op('email_rate_limit', 'ccspmailer_rate_limit', 1000)),
'batch_size' => intval($this->database->get_setting_op('advanced_batch_size', 'ccspmailer_batch_size', 50)),
'max_retries' => intval($this->database->get_setting_op('max_retries', 'ccspmailer_max_retries', 3)),
);
}

private function get_provider_settings() {
$settings = array();

switch ($this->provider_type) {
case 'emailit':
$settings = array(
'api_key' => $this->database->get_setting_op('emailit_api_key', 'ccspmailer_emailit_api_key', ''),
'from_name' => $this->database->get_setting_op('emailit_from_name', 'ccspmailer_emailit_from_name', $this->global_settings['from_name']),
'from_email' => $this->database->get_setting_op('emailit_from_email', 'ccspmailer_emailit_from_email', $this->global_settings['from_email']),
'rate_limit_per_second' => intval($this->database->get_setting_op('emailit_rate_limit_per_second', 'ccspmailer_emailit_rate_limit_per_second', 10)),
'rate_limit_per_day' => intval($this->database->get_setting_op('emailit_rate_limit_per_day')),
'send_plain_text' => boolval($this->database->get_setting_op('emailit_send_plain_text', 'ccspmailer_emailit_send_plain_text', true)),
);
break;

case 'sendgrid':
$settings = array(
'api_key' => $this->database->get_setting_op('email_sendgrid_api_key', 'ccspmailer_sendgrid_api_key', ''),
'from_name' => $this->global_settings['from_name'],
'from_email' => $this->global_settings['from_email'],
);
break;

case 'mailgun':
$settings = array(
'api_key' => $this->database->get_setting_op('email_mailgun_api_key', 'ccspmailer_mailgun_api_key', ''),
'domain' => $this->database->get_setting_op('email_mailgun_domain', 'ccspmailer_mailgun_domain', ''),
'from_name' => $this->global_settings['from_name'],
'from_email' => $this->global_settings['from_email'],
);
break;

case 'ses':
case 'amazonses':
$settings = array(
'access_key_id' => $this->database->get_setting_op('email_ses_access_key', 'ccspmailer_ses_access_key', ''),
'secret_access_key' => $this->database->get_setting_op('email_ses_secret_key', 'ccspmailer_ses_secret_key', ''),
'region' => $this->database->get_setting_op('email_ses_region', 'ccspmailer_ses_region', 'us-east-1'),
'from_name' => $this->global_settings['from_name'],
'from_email' => $this->global_settings['from_email'],
);
break;

case 'smtp':
case 'custom_smtp':
$settings = array(
'host' => $this->database->get_setting_op('email_smtp_host', 'ccspmailer_custom_smtp_host', ''),
'port' => intval($this->database->get_setting_op('email_smtp_port', 'ccspmailer_custom_smtp_port', 587)),
'username' => $this->database->get_setting_op('email_smtp_user', 'ccspmailer_custom_smtp_user', ''),
'password' => $this->database->get_setting_op('email_smtp_password', 'ccspmailer_custom_smtp_password', ''),
'secure' => $this->database->get_setting_op('email_smtp_secure', 'ccspmailer_custom_smtp_secure', 'tls'),
'from_name' => $this->global_settings['from_name'],
'from_email' => $this->global_settings['from_email'],
);
break;

case 'wp_mail':
default:
$settings = array(
'from_name' => $this->global_settings['from_name'],
'from_email' => $this->global_settings['from_email'],
);
break;
}

return $settings;
}

private function initialize_quota_tracking() {
$now = current_time('mysql');
$now_timestamp = time();
$today_date = gmdate('Y-m-d', $now_timestamp);

$quota_used_today = intval($this->database->get_setting_op('email_quota_used_today', 0));
$quota_reset_time = $this->database->get_setting_op('email_quota_reset_time', $today_date . ' 00:00:00');
$daily_limit = intval($this->database->get_setting_op('email_daily_limit', 0));

$reset_date = substr($quota_reset_time, 0, 10);

if ($reset_date !== $today_date) {
ccsp_log('[CCSP Mailer Wrapper] New day detected - resetting quota');
$quota_used_today = 0;
$quota_reset_time = $today_date . ' 00:00:00';
$this->database->save_setting_op('email_quota_used_today', 0);
$this->database->save_setting_op('email_quota_reset_time', $quota_reset_time);
} else {
ccsp_log('[CCSP Mailer Wrapper] Same day - verifying quota from email queue table');
$verified_count = $this->get_todays_sent_count_from_queue();

if ($verified_count !== $quota_used_today) {
ccsp_log('[CCSP Mailer Wrapper] Quota mismatch detected - Database: ' . $quota_used_today . ', Queue: ' . $verified_count);
$quota_used_today = $verified_count;
$this->database->save_setting_op('email_quota_used_today', $quota_used_today);
}
}

$this->quota_tracker = array(
'quota_used_today' => $quota_used_today,
'quota_daily_limit' => $daily_limit,
'quota_reset_time' => $quota_reset_time,
'last_db_sync_time' => $now_timestamp,
'sends_since_last_sync' => 0,
'db_sync_interval_seconds' => 600,
'db_sync_threshold_sends' => 100
);
}

private function get_todays_sent_count_from_queue() {
global $wpdb;
$now = current_time('mysql');

try {
$count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_email_queue
WHERE status = 'sent' AND DATE(updated_at) = DATE(%s)",
$now
)));

ccsp_log('[CCSP Mailer Wrapper] Queue verification - Sent emails today: ' . $count);
return $count;
} catch (Exception $e) {
ccsp_log('[CCSP Mailer Wrapper] Error fetching queue count: ' . $e->getMessage());
return 0;
}
}

private function initialize_provider() {
$provider_settings = $this->get_provider_settings();

if ( empty( $provider_settings ) ) {
throw new Exception( esc_html__( 'Email provider settings not found', 'ccsp-mailer' ) );
}

switch ($this->provider_type) {
case 'emailit':
require_once dirname(__FILE__) . '/emailit.php';
$this->provider = new CCSP_Mailer_Emailit($provider_settings);
break;

case 'sendgrid':

break;

case 'mailgun':

break;

case 'ses':
case 'amazonses':

break;

case 'smtp':
case 'custom_smtp':

require_once dirname(__FILE__) . '/custom_smtp.php';
$this->provider = new CCSP_Mailer_SMTP($provider_settings);
break;

case 'wp_mail':
default:

require_once dirname(__FILE__) . '/wp_default.php';
$this->provider = new CCSP_Mailer_WP_Default($provider_settings);
break;
}
}

private function normalize_input_format($email_data) {

if (is_object($email_data)) {
$email_data = (array) $email_data;
}

if ( ! is_array( $email_data ) ) {
throw new Exception( esc_html__( 'Email data must be array or object', 'ccsp-mailer' ) );
}

$key_mappings = array(
'email_to' => array('to', 'recipient', 'email_to', 'recipients'),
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

$normalized = array();

foreach ($key_mappings as $standard_key => $possible_keys) {
foreach ($possible_keys as $key) {
if (isset($email_data[$key]) && !isset($normalized[$standard_key])) {
$normalized[$standard_key] = $email_data[$key];
break;
}
}
}

foreach ($email_data as $key => $value) {
if (!isset($normalized[$key]) && !in_array($key, array_merge(...array_values(array_map(function($keys) { return $keys; }, $key_mappings))))) {
$normalized[$key] = $value;
}
}

return $normalized;
}

private function validate_required_fields($email_data) {

$has_recipient = !empty($email_data['email_to']);

$has_subject = !empty($email_data['email_subject']);

$has_body = !empty($email_data['email_body']) || !empty($email_data['email_text']);

return $has_recipient && $has_subject && $has_body;
}

private function sanitize_email_data($email_data) {

if (!empty($email_data['email_subject'])) {
$email_data['email_subject'] = wp_strip_all_tags($email_data['email_subject']);
}
if (!empty($email_data['from_name'])) {
$email_data['from_name'] = sanitize_text_field($email_data['from_name']);
}
if (!empty($email_data['email_reply_to_name'])) {
$email_data['email_reply_to_name'] = sanitize_text_field($email_data['email_reply_to_name']);
}

if (!empty($email_data['from_email'])) {
$email_data['from_email'] = sanitize_email($email_data['from_email']);
}
if (!empty($email_data['email_reply_to'])) {
$email_data['email_reply_to'] = sanitize_email($email_data['email_reply_to']);
}

if (!empty($email_data['email_to'])) {
if (is_string($email_data['email_to'])) {
$email_data['email_to'] = array_map('sanitize_email', array_filter(array_map('trim', explode(',', $email_data['email_to']))));
} elseif (is_array($email_data['email_to'])) {
$email_data['email_to'] = array_map('sanitize_email', array_filter(array_map('trim', $email_data['email_to'])));
}
}

if (!empty($email_data['email_cc'])) {
if (is_string($email_data['email_cc'])) {
$email_data['email_cc'] = array_map('sanitize_email', array_filter(array_map('trim', explode(',', $email_data['email_cc']))));
} elseif (is_array($email_data['email_cc'])) {
$email_data['email_cc'] = array_map('sanitize_email', array_filter(array_map('trim', $email_data['email_cc'])));
}
}

if (!empty($email_data['email_bcc'])) {
if (is_string($email_data['email_bcc'])) {
$email_data['email_bcc'] = array_map('sanitize_email', array_filter(array_map('trim', explode(',', $email_data['email_bcc']))));
} elseif (is_array($email_data['email_bcc'])) {
$email_data['email_bcc'] = array_map('sanitize_email', array_filter(array_map('trim', $email_data['email_bcc'])));
}
}

if (!empty($email_data['email_preheader'])) {
$email_data['email_preheader'] = wp_strip_all_tags($email_data['email_preheader']);
}

if (!empty($email_data['headers']) && is_array($email_data['headers'])) {
$safe_headers = array();
foreach ($email_data['headers'] as $hk => $hv) {
$hk = wp_strip_all_tags((string) $hk);
$hv = wp_strip_all_tags((string) $hv);
if ($hk !== '') {
$safe_headers[$hk] = $hv;
}
}
$email_data['headers'] = $safe_headers;
}

return $email_data;
}

private function fill_in_defaults($email_data) {

if (empty($email_data['from_name'])) {
$email_data['from_name'] = $this->global_settings['from_name'];
}

if (empty($email_data['from_email'])) {
$email_data['from_email'] = $this->global_settings['from_email'];
}

if (empty($email_data['email_reply_to']) && !empty($this->global_settings['reply_to'])) {
$email_data['email_reply_to'] = $this->global_settings['reply_to'];
}

if (empty($email_data['email_reply_to_name']) && !empty($this->global_settings['reply_to_name'])) {
$email_data['email_reply_to_name'] = $this->global_settings['reply_to_name'];
}

return $email_data;
}

public function send_email($email_data) {
try {

ccsp_log('[CCSP Mailer Wrapper] Normalizing email input');
$email_data = $this->normalize_input_format($email_data);

if (!$this->validate_required_fields($email_data)) {
throw new Exception(__('Email data missing required fields (to/subject/body)', 'ccsp-mailer'));
}

ccsp_log('[CCSP Mailer Wrapper] Sanitizing email data');
$email_data = $this->sanitize_email_data($email_data);

ccsp_log('[CCSP Mailer Wrapper] Filling in default settings');
$email_data = $this->fill_in_defaults($email_data);

$current_timestamp = time();
$this->check_rate_limits($current_timestamp);

$this->check_daily_quota();

$this->apply_rate_limit($current_timestamp);

ccsp_log('[CCSP Mailer Wrapper] Routing to provider: ' . $this->provider_type);

if (empty($this->provider)) {
throw new Exception(__('Email provider not initialized', 'ccsp-mailer'));
}

$response = $this->provider->send_email($email_data);

if ($response['success'] ?? false) {
$this->quota_tracker['quota_used_today']++;
$this->quota_tracker['sends_since_last_sync']++;

if ($this->should_persist_quota_to_db($current_timestamp)) {
$this->persist_quota_to_db();
}
}

$this->log_send_activity($response, $email_data);

return $response;

} catch (Exception $e) {
ccsp_log('[CCSP Mailer Wrapper] Exception: ' . $e->getMessage());

$this->database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'Email_Wrapper',
'action' => 'email_send_failed',
'description' => 'Email sending failed: ' . $e->getMessage(),
'metadata' => array(
'provider' => $this->provider_type,
'email_log_timestamp' => current_time('Y-m-d H:i:s'),
),
'type' => 'api_event',
'severity' => 'error',
));

return array(
'success' => false,
'error' => $e->getMessage(),
);
}
}

private function check_rate_limits($current_timestamp) {
if ($this->rate_limit_config['email_rate_limit'] <= 0) {
return;
}

$time_since_last = $current_timestamp - $this->rate_tracker['last_send_time'];

if ($time_since_last >= 1) {

$this->rate_tracker['emails_sent_this_second'] = 0;
$this->rate_tracker['last_send_time'] = $current_timestamp;
}

if ($this->rate_tracker['emails_sent_this_second'] >= $this->rate_limit_config['email_rate_limit']) {

throw new Exception(
esc_html(
sprintf(
/* translators: %d: Maximum number of emails allowed per second. */
__( 'Rate limit exceeded: %d emails per second', 'ccsp-mailer' ),
$this->rate_limit_config['email_rate_limit']
)
)
);

}
}

private function check_daily_quota() {
if ($this->quota_tracker['quota_daily_limit'] <= 0) {
return;
}

if ($this->quota_tracker['quota_used_today'] >= $this->quota_tracker['quota_daily_limit']) {

throw new Exception(
esc_html(
sprintf(
/* translators: 1: Number of emails sent today, 2: Daily email limit. */
__( 'Daily quota exceeded: %1$d/%2$d emails', 'ccsp-mailer' ),
$this->quota_tracker['quota_used_today'],
$this->quota_tracker['quota_daily_limit']
)
)
);

}
}

private function apply_rate_limit($current_timestamp) {
if ($this->rate_limit_config['email_rate_limit'] <= 0) {
return;
}

$this->rate_tracker['emails_sent_this_second']++;
}

private function should_persist_quota_to_db($current_timestamp) {
$time_since_last_sync = $current_timestamp - $this->quota_tracker['last_db_sync_time'];

return $time_since_last_sync >= $this->quota_tracker['db_sync_interval_seconds'] ||
$this->quota_tracker['sends_since_last_sync'] >= $this->quota_tracker['db_sync_threshold_sends'];
}

private function persist_quota_to_db() {
try {
$this->database->save_setting_op('email_quota_used_today', $this->quota_tracker['quota_used_today']);
$this->quota_tracker['last_db_sync_time'] = time();
$this->quota_tracker['sends_since_last_sync'] = 0;

ccsp_log('[CCSP Mailer Wrapper] Quota persisted to database: ' . $this->quota_tracker['quota_used_today']);
} catch (Exception $e) {
ccsp_log('[CCSP Mailer Wrapper] Error persisting quota: ' . $e->getMessage());
}
}

public function flush_quota_to_db() {
$this->persist_quota_to_db();
}

private function log_send_activity($response, $email_data) {
if (!($response['success'] ?? false)) {
return;
}

try {
$this->database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'Email_Wrapper',
'action' => 'email_sent',
'description' => 'Email sent via ' . $this->provider_type,
'metadata' => array(
'email_to' => is_array($email_data['email_to']) ? implode(',', $email_data['email_to']) : $email_data['email_to'],
'subject' => $email_data['email_subject'] ?? '',
'from' => ($email_data['from_name'] ?? '') . ' <' . ($email_data['from_email'] ?? '') . '>',
'provider' => $this->provider_type,
'email_log_timestamp' => current_time('Y-m-d H:i:s'),
),
'type' => 'api_event',
'severity' => 'info',
));
} catch (Exception $e) {
ccsp_log('[CCSP Mailer Wrapper] Error logging activity: ' . $e->getMessage());
}
}

public function test_connection() {
try {
if (empty($this->provider) || !method_exists($this->provider, 'test_connection')) {
return array(
'success' => false,
'error' => __('Provider does not support connection testing', 'ccsp-mailer'),
);
}

return $this->provider->test_connection();
} catch (Exception $e) {
return array(
'success' => false,
'error' => $e->getMessage(),
);
}
}

public function get_rate_limit_status() {
return array(
'rate_limit_per_second' => $this->rate_limit_config['email_rate_limit'],
'emails_sent_this_second' => $this->rate_tracker['emails_sent_this_second'],
'daily_limit' => $this->quota_tracker['quota_daily_limit'],
'daily_used' => $this->quota_tracker['quota_used_today'],
'daily_reset_time' => $this->quota_tracker['quota_reset_time'],
);
}

public function __destruct() {
if ($this->quota_tracker['sends_since_last_sync'] > 0) {
$this->flush_quota_to_db();
}
}
}

function ccsp_mailer_get_email_sender() {
return new CCSP_Mailer_Email_Sender();
}

function ccsp_mailer_send($email_data) {
try {
$sender = new CCSP_Mailer_Email_Sender();
return $sender->send_email($email_data);
} catch (Exception $e) {
return array(
'success' => false,
'error' => $e->getMessage(),
);
}
}

function ccsp_mailer_test_connection() {
try {
$sender = new CCSP_Mailer_Email_Sender();
return $sender->test_connection();
} catch (Exception $e) {
return array(
'success' => false,
'error' => $e->getMessage(),
);
}
}

function ccsp_mailer_get_rate_limit_status() {
try {
$sender = new CCSP_Mailer_Email_Sender();
return $sender->get_rate_limit_status();
} catch (Exception $e) {
return array(
'error' => $e->getMessage(),
);
}
}