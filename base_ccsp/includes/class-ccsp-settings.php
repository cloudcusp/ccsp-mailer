<?php

if (!defined('ABSPATH')) {
exit;
}

class ccsp_central_settings
{
private $db = null;

public function __construct()
{
add_action('wp_ajax_ccspmailer_central_settings', array($this, 'handle_settings_data'));
$this->db = new CCSP_Mailer_Database();
}

public function handle_settings_data()
{

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error('Unauthorized', 403);
return;
}

$action = isset($_POST['admin_settings_action']) ? sanitize_text_field($_POST['admin_settings_action']) : (isset($_GET['admin_settings_action']) ? sanitize_text_field($_GET['admin_settings_action']) : '');

switch ($action) {

case 'core_get_business_info':
$this->core_get_business_info_central();
break;
case 'core_save_business_info':
$this->core_save_business_info_central();
break;

case 'core_get_email_service_info':
$this->core_get_email_service_info_central();
break;

case 'core_save_email_service_info':
$this->core_save_email_service_info_central();
break;

case 'core_get_sender_identity_info':
$this->core_get_sender_identity_info_central();
break;

case 'core_save_sender_identity_info':
$this->core_save_sender_identity_info_central();
break;

case 'core_get_crm_digest_info':
$this->core_get_crm_digest_info_central();
break;

case 'core_save_crm_digest_info':
$this->core_save_crm_digest_info_central();
break;

case 'core_send_test_crm_digest_email':
$this->core_send_test_crm_digest_email_central();
break;

case 'management_get_general_info':
$this->management_get_general_info_central();
break;

case 'management_save_general_info':
$this->management_save_general_info_central();
break;

case 'management_get_doubleoptin_info':
$this->management_get_doubleoptin_info_central();
break;

case 'management_save_doubleoptin_info':
$this->management_save_doubleoptin_info_central();
break;

case 'management_get_compliance_info':
$this->management_get_compliance_info_central();
break;

case 'management_save_compliance_info':
$this->management_save_compliance_info_central();
break;

case 'preferences_get_all':
$this->management_get_preferences_info_central();
break;

case 'preferences_save_all':
$this->management_save_preferences_info_central();
break;

case 'system_get_tools_info':
$this->system_get_tools_info_central();
break;

case 'system_save_tools_info':
$this->system_save_tools_info_central();
break;

case 'system_get_advanced_info':
$this->system_get_advanced_info_central();
break;

case 'system_save_advanced_info':
$this->system_save_advanced_info_central();
break;

case 'system_get_debug_info':
$this->system_get_debug_info_central();
break;

case 'system_save_debug_info':
$this->system_save_debug_info_central();
break;

default:
wp_send_json_error('Invalid action', 400);
}
}

private function get_meta_central($key, $default = null)
{
global $wpdb;
$meta_table = $wpdb->prefix . 'ccspmailer_meta';

$value = $wpdb->get_var($wpdb->prepare(
"SELECT `value` FROM $meta_table WHERE `key` = %s ORDER BY id DESC LIMIT 1",
$key
));

if ($value === null) {
return $default;
}

$decoded = json_decode($value, true);
return (json_last_error() === JSON_ERROR_NONE) ? $decoded : $value;
}

private function get_bool_central($key, $default = false)
{
$value = $this->get_meta_central($key, $default);
return !empty($value) && $value !== '0' && $value !== 'false';
}

private function get_int_central($key, $default = 0)
{
$value = $this->get_meta_central($key, $default);
return intval($value);
}

private function save_meta_central($key, $value, $object_type = 'setting')
{
global $wpdb;
$meta_table = $wpdb->prefix . 'ccspmailer_meta';

if (is_array($value) || is_object($value)) {
$value = wp_json_encode($value);
}

$exists = $wpdb->get_var($wpdb->prepare(
"SELECT id FROM $meta_table WHERE `key` = %s LIMIT 1",
$key
));

if ($exists) {
return $wpdb->update(
$meta_table,
array(
'value' => $value,
'object_type' => $object_type,
'updated_at' => current_time('mysql', 1)
),
array('key' => $key),
array('%s', '%s', '%s'),
array('%s')
) !== false;
} else {
return $wpdb->insert(
$meta_table,
array(
'key' => $key,
'value' => $value,
'object_type' => $object_type,
'updated_at' => current_time('mysql', 1)
),
array('%s', '%s', '%s', '%s')
) !== false;
}
}

private function get_available_list_tag_etc(){

global $wpdb;

$lists = $wpdb->get_results("SELECT id, name FROM {$wpdb->prefix}ccspmailer_lists WHERE type = 'list' ORDER BY name ASC");
$tags = $wpdb->get_results("SELECT id, name FROM {$wpdb->prefix}ccspmailer_tags ORDER BY name ASC");

$available_lists = array();
foreach ($lists as $list) {
$available_lists[] = array(
'id' => intval($list->id),
'name' => $list->name
);
}

$available_tags = array();
foreach ($tags as $tag) {
$available_tags[] = array(
'id' => intval($tag->id),
'name' => $tag->name
);
}

$available_roles = wp_roles()->get_names();

$formatted_roles = array();
foreach ($available_roles as $role_key => $role_name) {
$formatted_roles[$role_key] = $role_name;
}

return array(
'available_lists' => $available_lists,
'available_tags' => $available_tags,
'available_roles' => $formatted_roles
);

}

private function sanitize_email_html($value) {
if (!is_string($value)) {
return '';
}

if (!class_exists('CCSPMailer_Email_Content_Validator')) {
return '';
}

try {
$result = CCSPMailer_Email_Content_Validator::validate(
$value,
array(
'mode' => 'normal',
'sanitize' => true,
)
);

if (
!is_array($result)
|| empty($result['sanitized'])
|| !isset($result['content'])
|| !is_string($result['content'])
) {
return '';
}

return $result['content'];
} catch (Throwable $e) {

return '';
}
}

public function core_get_business_info_central()
{
try {
$data = array(
'name' => $this->get_meta_central('business_name', get_bloginfo('name')),
'legal_name' => $this->get_meta_central('business_legal_name', ''),
'address' => $this->get_meta_central('business_address', ''),
'logo' => $this->get_meta_central('business_logo', ''),
'favicon' => $this->get_meta_central('business_favicon', ''),
'country' => $this->get_meta_central('business_country', ''),
'timezone' => $this->get_meta_central('business_timezone', get_option('timezone_string', 'UTC')),
'date_format' => $this->get_meta_central('business_date_format', 'Y-m-d'),
'admin_email' => $this->get_meta_central('business_admin_email', get_option('admin_email')),
'privacy_policy_url' => $this->get_meta_central('business_privacy_policy_url', ''),
'terms_conditions_url' => $this->get_meta_central('business_terms_conditions_url', ''),
'cookie_policy_url' => $this->get_meta_central('business_cookie_policy_url', ''),
'support_contact_url' => $this->get_meta_central('business_support_contact_url', ''),
'cancellation_policy_url' => $this->get_meta_central('business_cancellation_policy_url', ''),
'refund_policy_url' => $this->get_meta_central('business_refund_policy_url', ''),
'social_media_links' => $this->get_meta_central('business_social_media_links', array())
);

wp_send_json_success($data);
} catch (Exception $e) {
wp_send_json_error(
array(
'message' => __('Unable to save settings. Please try again.', 'ccsp-mailer'),
),
500
);
}
}

public function core_save_business_info_central()
{
try {
$business_data = isset($_POST['business_info']) ? $_POST['business_info'] : array();

if (empty($business_data)) {
wp_send_json_error(__('No business info data provided', 'ccsp-mailer'), 400);
return;
}

$business_data = $this->decode_request_json_array($business_data);

if (!is_array($business_data)) {
wp_send_json_error(__('Invalid data format', 'ccsp-mailer'), 400);
return;
}

$this->save_meta_central('business_name', sanitize_text_field($business_data['name'] ?? ''));
$this->save_meta_central('business_legal_name', sanitize_text_field($business_data['legal_name'] ?? ''));
$this->save_meta_central('business_address', sanitize_textarea_field($business_data['address'] ?? ''));
$this->save_meta_central('business_logo', esc_url_raw($business_data['logo'] ?? ''));
$this->save_meta_central('business_favicon', esc_url_raw($business_data['favicon'] ?? ''));
$this->save_meta_central('business_country', sanitize_text_field($business_data['country'] ?? ''));
$this->save_meta_central('business_timezone', sanitize_text_field($business_data['timezone'] ?? 'UTC'));
$this->save_meta_central('business_date_format', sanitize_text_field($business_data['date_format'] ?? 'Y-m-d'));
$this->save_meta_central('business_admin_email', sanitize_email($business_data['admin_email'] ?? ''));
$this->save_meta_central('business_privacy_policy_url', esc_url_raw($business_data['privacy_policy_url'] ?? ''));
$this->save_meta_central('business_terms_conditions_url', esc_url_raw($business_data['terms_conditions_url'] ?? ''));
$this->save_meta_central('business_cookie_policy_url', esc_url_raw($business_data['cookie_policy_url'] ?? ''));
$this->save_meta_central('business_support_contact_url', esc_url_raw($business_data['support_contact_url'] ?? ''));
$this->save_meta_central('business_cancellation_policy_url', esc_url_raw($business_data['cancellation_policy_url'] ?? ''));
$this->save_meta_central('business_refund_policy_url', esc_url_raw($business_data['refund_policy_url'] ?? ''));

$social_links = array();
if (!empty($business_data['social_media_links']) && is_array($business_data['social_media_links'])) {
foreach ($business_data['social_media_links'] as $link) {
if (!empty($link['name']) && !empty($link['url'])) {
$social_links[] = array(
'name' => sanitize_text_field($link['name']),

'url' => esc_url_raw($link['url'])
);
}
}
}
$this->save_meta_central('business_social_media_links', $social_links);

$this->log_settings_activity('Business Info Updated');
wp_send_json_success(array('message' => __('Business information saved successfully', 'ccsp-mailer')));
} catch (Exception $e) {
$this->log_settings_activity('Error saving Business Info', $e->getMessage());

wp_send_json_error(
array(
'message' => __('Unable to save business settings. Please try again.', 'ccsp-mailer'),
),
500
);
}
}

public function core_get_sender_identity_info_central()
{
try {
$data = array(
'from_name' => $this->get_meta_central('email_from_name', get_bloginfo('name')),
'from_email' => $this->get_meta_central('email_from_address', get_option('admin_email')),
'reply_to' => $this->get_meta_central('email_reply_to', ''),
'reply_to_name' => $this->get_meta_central('email_reply_to_name', ''),
'unsubscribe_redirect' => $this->get_meta_central('email_unsubscribe_redirect', ''),
'header' => $this->get_meta_central('email_global_header', ''),
'footer' => $this->get_meta_central('email_global_footer', ''),
'pref_edit_enabled' => $this->get_bool_central('email_pref_edit_enabled', false)
);

wp_send_json_success($data);
} catch (Exception $e) {

wp_send_json_error(
array(
'message' => __('Unable to retrieve sender identitiy info, Please try again.', 'ccsp-mailer'),
),
500
);
}
}

public function core_save_sender_identity_info_central()
{
try {
$email_data = isset($_POST['sender_identity_info']) ? $_POST['sender_identity_info'] : array();

if (empty($email_data)) {
wp_send_json_error(__('No sender identity data provided', 'ccsp-mailer'), 400);
return;
}

$email_data = $this->decode_request_json_array($email_data);

if (!is_array($email_data)) {
wp_send_json_error(__('Invalid data format', 'ccsp-mailer'), 400);
return;
}

$this->save_meta_central('email_from_name', sanitize_text_field($email_data['from_name'] ?? ''));
$this->save_meta_central('email_from_address', sanitize_email($email_data['from_email'] ?? ''));
$this->save_meta_central('email_reply_to', sanitize_email($email_data['reply_to'] ?? ''));
$this->save_meta_central('email_reply_to_name', sanitize_text_field($email_data['reply_to_name'] ?? ''));
$this->save_meta_central('email_unsubscribe_redirect', esc_url_raw($email_data['unsubscribe_redirect'] ?? ''));

$this->save_meta_central(
'email_global_header',
$this->sanitize_email_html($email_data['header'] ?? '')
);
$this->save_meta_central(
'email_global_footer',
$this->sanitize_email_html($email_data['footer'] ?? '')
);

$this->save_meta_central('email_pref_edit_enabled', !empty($email_data['pref_edit_enabled']) ? 1 : 0);

$this->log_settings_activity('Sender Identity Updated');
wp_send_json_success(array('message' => __('Sender identity saved successfully', 'ccsp-mailer')));
} catch (Exception $e) {
$this->log_settings_activity('Error saving Sender Identity', $e->getMessage());

wp_send_json_error(
array('message' => __('Unable to save sender identity info, Please try again.', 'ccsp-mailer'), ), 500); }
}

public function core_get_email_service_info_central()
{
try {
$bounce_provider = $this->get_meta_central('email_bounce_handling_provider', 'none');

$bounce_urls = array(
'sendgrid' => $this->get_meta_central('email_bounce_wh_url_sendgrid', ''),
'mailgun' => $this->get_meta_central('email_bounce_wh_url_mailgun', ''),
'emailit' => $this->get_meta_central('email_bounce_wh_url_emailit', '')
);

$bounce_secrets = array(
'sendgrid' => $this->get_meta_central('email_bounce_wh_secret_by_sendgrid', ''),
'mailgun' => $this->get_meta_central('email_bounce_wh_secret_by_mailgun', ''),
'emailit' => $this->get_meta_central('email_bounce_wh_secret_by_emailit', '')
);

$data = array(

'rate_limit' => $this->get_int_central('email_rate_limit', 14),
'daily_limit' => $this->get_int_central('email_daily_limit', 500),
'email_quota_used_today' => $this->get_int_central('email_quota_used_today', 0),
'email_quota_reset_time' => $this->get_meta_central('email_quota_reset_time', null),
'provider' => $this->get_meta_central('email_provider', 'wp_mail'),
'smtp_host' => $this->get_meta_central('email_smtp_host', ''),
'smtp_port' => $this->get_int_central('email_smtp_port', 587),
'smtp_user' => $this->get_meta_central('email_smtp_user', ''),
'smtp_pass' => $this->get_meta_central('email_smtp_password', ''),
'smtp_secure' => $this->get_meta_central('email_smtp_secure', 'tls'),
'sendgrid_key' => $this->get_meta_central('email_sendgrid_api_key', ''),
'mailgun_key' => $this->get_meta_central('email_mailgun_api_key', ''),
'mailgun_domain' => $this->get_meta_central('email_mailgun_domain', ''),
'emailit_api_key' => $this->get_meta_central('emailit_api_key', ''),
'emailit_rate_limit_per_second' => $this->get_int_central('emailit_rate_limit_per_second', 1),
'emailit_rate_limit_per_day' => $this->get_int_central('emailit_rate_limit_per_day', 1000),

'bounce_handler' => array(
'provider' => $bounce_provider,
'webhook_urls' => array(
'sendgrid' => $bounce_urls['sendgrid'],
'mailgun' => $bounce_urls['mailgun'],
'emailit' => $bounce_urls['emailit']
),
'provider_wh_secret' => array(
'sendgrid' => array(
'secret' => $bounce_secrets['sendgrid'],
'showSecret' => false
),
'mailgun' => array(
'secret' => $bounce_secrets['mailgun'],
'showSecret' => false
),
'emailit' => array(
'secret' => $bounce_secrets['emailit'],
'showSecret' => false
)
)
)
);

wp_send_json_success($data);
} catch (Exception $e) {

wp_send_json_error(
array('message' => __('Unable to retrieve emailservice info, Please try again.', 'ccsp-mailer'), ), 500);

}

}

public function core_save_email_service_info_central()
{
try {
$service_data = array();

if (isset($_POST['email_service_info']) && $_POST['email_service_info'] !== '') {
$service_data = $_POST['email_service_info'];
} elseif (isset($_POST['settings']) && $_POST['settings'] !== '') {
$service_data = $_POST['settings'];
}

if (empty($service_data)) {
wp_send_json_error(__('No email service data provided', 'ccsp-mailer'), 400);
return;
}

$service_data = $this->decode_request_json_array($service_data);

if (!is_array($service_data)) {
wp_send_json_error(__('Invalid data format', 'ccsp-mailer'), 400);
return;
}

$bounce_handler = array();
if (isset($service_data['bounce_handler']) && is_array($service_data['bounce_handler'])) {
$bounce_handler = $service_data['bounce_handler'];
}

$bounce_urls = array();
if (isset($bounce_handler['webhook_urls']) && is_array($bounce_handler['webhook_urls'])) {
$bounce_urls = $bounce_handler['webhook_urls'];
}

$bounce_secrets = array();
if (isset($bounce_handler['provider_wh_secret']) && is_array($bounce_handler['provider_wh_secret'])) {
$bounce_secrets = $bounce_handler['provider_wh_secret'];
}

$s = $service_data;

$this->save_meta_central('email_rate_limit', intval($s['rate_limit'] ?? $s['email_rate_limit'] ?? 14));
$this->save_meta_central('email_daily_limit', intval($s['daily_limit'] ?? $s['email_daily_limit'] ?? 500));

$provider = $s['provider'] ?? $s['email_provider'] ?? 'wp_mail';
$this->save_meta_central('email_provider', sanitize_text_field($provider));

$this->save_meta_central('email_smtp_host', sanitize_text_field($s['smtp_host'] ?? ''));
$this->save_meta_central('email_smtp_port', intval($s['smtp_port'] ?? 587));
$this->save_meta_central('email_smtp_user', sanitize_text_field($s['smtp_user'] ?? ''));
$this->save_meta_central('email_smtp_password', sanitize_text_field($s['smtp_pass'] ?? ''));
$this->save_meta_central('email_smtp_secure', sanitize_text_field($s['smtp_secure'] ?? 'tls'));

$this->save_meta_central('email_sendgrid_api_key', sanitize_text_field($s['sendgrid_key'] ?? ''));
$this->save_meta_central('email_mailgun_api_key', sanitize_text_field($s['mailgun_key'] ?? ''));
$this->save_meta_central('email_mailgun_domain', sanitize_text_field($s['mailgun_domain'] ?? ''));
$this->save_meta_central('emailit_api_key', sanitize_text_field($s['emailit_api_key'] ?? ''));
$this->save_meta_central('emailit_rate_limit_per_second', intval($s['emailit_rate_limit_per_second'] ?? 1));
$this->save_meta_central('emailit_rate_limit_per_day', intval($s['emailit_rate_limit_per_day'] ?? 1000));

$bounce_provider = $s['email_bounce_handling_provider'] ?? $bounce_handler['provider'] ?? 'none';
$this->save_meta_central('email_bounce_handling_provider', sanitize_text_field($bounce_provider));

$this->save_meta_central(
'email_bounce_wh_url_emailit',
esc_url_raw($s['email_bounce_wh_url_emailit'] ?? $bounce_urls['emailit'] ?? '')
);
$this->save_meta_central(
'email_bounce_wh_url_mailgun',
esc_url_raw($s['email_bounce_wh_url_mailgun'] ?? $bounce_urls['mailgun'] ?? '')
);
$this->save_meta_central(
'email_bounce_wh_url_sendgrid',
esc_url_raw($s['email_bounce_wh_url_sendgrid'] ?? $bounce_urls['sendgrid'] ?? '')
);

$this->save_meta_central(
'email_bounce_wh_secret_by_sendgrid',
sanitize_text_field($s['email_bounce_wh_secret_by_sendgrid'] ?? ($bounce_secrets['sendgrid']['secret'] ?? ''))
);
$this->save_meta_central(
'email_bounce_wh_secret_by_mailgun',
sanitize_text_field($s['email_bounce_wh_secret_by_mailgun'] ?? ($bounce_secrets['mailgun']['secret'] ?? ''))
);
$this->save_meta_central(
'email_bounce_wh_secret_by_emailit',
sanitize_text_field($s['email_bounce_wh_secret_by_emailit'] ?? ($bounce_secrets['emailit']['secret'] ?? ''))
);

$this->log_settings_activity('Email Service Settings Updated');
wp_send_json_success(array('message' => __('Email service settings saved successfully', 'ccsp-mailer')));
} catch (Exception $e) {
$this->log_settings_activity('Error saving Email Service Settings', $e->getMessage());

wp_send_json_error(
array('message' => __('Unable to save email service info settings. Please try again.', 'ccsp-mailer'), ), 500
);

}
}

private function get_crm_digest_default_settings()
{
return array(
'enabled' => false,
'schedule' => array(
'frequency' => 'weekly',
'time' => '08:00',
'timezone' => 'site_default',
'days' => array('monday'),
'day_of_month' => 1,
),
'recipients' => array(
'emails' => array(),
),
'content_sections' => array(
'executive_summary' => true,
'system_health' => true,
'email_queue' => true,
'email_marketing' => true,
'push_notifications' => true,
'automations' => true,
'incoming_webhooks' => true,
'outgoing_webhooks' => true,
'webhooks_combined' => false,
),
'additional_options' => array(
'include_charts' => true,
'include_quick_links' => true,
'hide_empty' => false,
),
'delivery' => array(
'retry_attempts' => 3,
'retry_delay' => 5,
),
'overview' => array(
'next_send' => '—',
'status' => 'Paused',
'recipient_count' => 0,
),
'activity' => array(),
);
}

public function core_get_crm_digest_info_central()
{
try {
$defaults = $this->get_crm_digest_default_settings();

$data = array(
'enabled' => $this->get_bool_central('crm_digest_enabled', $defaults['enabled']),

'schedule' => array(
'frequency' => $this->get_meta_central('crm_digest_schedule_frequency', $defaults['schedule']['frequency']),
'time' => $this->get_meta_central('crm_digest_schedule_time', $defaults['schedule']['time']),
'timezone' => $this->get_meta_central('crm_digest_schedule_timezone', $defaults['schedule']['timezone']),
'days' => $this->get_meta_central('crm_digest_schedule_days', $defaults['schedule']['days']),
'day_of_month' => $this->get_int_central('crm_digest_schedule_day_of_month', $defaults['schedule']['day_of_month']),
),

'recipients' => array(
'emails' => $this->get_meta_central('crm_digest_recipients_emails', $defaults['recipients']['emails']),
),

'content_sections' => array(
'executive_summary' => $this->get_bool_central('crm_digest_content_sections_executive_summary', $defaults['content_sections']['executive_summary']),
'system_health' => $this->get_bool_central('crm_digest_content_sections_system_health', $defaults['content_sections']['system_health']),
'email_queue' => $this->get_bool_central('crm_digest_content_sections_email_queue', $defaults['content_sections']['email_queue']),
'email_marketing' => $this->get_bool_central('crm_digest_content_sections_email_marketing', $defaults['content_sections']['email_marketing']),
'push_notifications' => $this->get_bool_central('crm_digest_content_sections_push_notifications', $defaults['content_sections']['push_notifications']),
'automations' => $this->get_bool_central('crm_digest_content_sections_automations', $defaults['content_sections']['automations']),
'incoming_webhooks' => $this->get_bool_central('crm_digest_content_sections_incoming_webhooks', $defaults['content_sections']['incoming_webhooks']),
'outgoing_webhooks' => $this->get_bool_central('crm_digest_content_sections_outgoing_webhooks', $defaults['content_sections']['outgoing_webhooks']),
'webhooks_combined' => $this->get_bool_central('crm_digest_content_sections_webhooks_combined', $defaults['content_sections']['webhooks_combined']),
),

'additional_options' => array(
'include_charts' => $this->get_bool_central('crm_digest_additional_options_include_charts', $defaults['additional_options']['include_charts']),
'include_quick_links' => $this->get_bool_central('crm_digest_additional_options_include_quick_links', $defaults['additional_options']['include_quick_links']),
'hide_empty' => $this->get_bool_central('crm_digest_additional_options_hide_empty', $defaults['additional_options']['hide_empty']),
),

'delivery' => array(
'retry_attempts' => $this->get_int_central('crm_digest_delivery_retry_attempts', $defaults['delivery']['retry_attempts']),
'retry_delay' => $this->get_int_central('crm_digest_delivery_retry_delay', $defaults['delivery']['retry_delay']),
),

'overview' => array(
'next_send' => $this->get_meta_central('crm_digest_overview_next_send', $defaults['overview']['next_send']),
'status' => $this->get_meta_central('crm_digest_overview_status', $defaults['overview']['status']),
'recipient_count' => $this->get_int_central('crm_digest_overview_recipient_count', $defaults['overview']['recipient_count']),
),

'activity' => $this->get_meta_central('crm_digest_activity', $defaults['activity']),
);

wp_send_json_success($data);
} catch (Exception $e) {

wp_send_json_error(
array('message' => __('Unable to retrieve crm digest settings. Please try again.', 'ccsp-mailer'), ), 500
);
}
}

public function core_save_crm_digest_info_central()
{
try {
$settings_raw = isset($_POST['settings']) ? $_POST['settings'] : array();

if (is_string($settings_raw)) {
$settings = json_decode(wp_unslash($settings_raw), true);
} else {
$settings = $settings_raw;
}

if (!is_array($settings)) {
$settings = array();
}

$defaults = $this->get_crm_digest_default_settings();
$s = $settings;

$this->save_meta_central('crm_digest_enabled', !empty($s['enabled']) ? 1 : 0);

$schedule = isset($s['schedule']) && is_array($s['schedule']) ? $s['schedule'] : array();
$recipients = isset($s['recipients']) && is_array($s['recipients']) ? $s['recipients'] : array();
$content_sections = isset($s['content_sections']) && is_array($s['content_sections']) ? $s['content_sections'] : array();
$additional_options = isset($s['additional_options']) && is_array($s['additional_options']) ? $s['additional_options'] : array();
$delivery = isset($s['delivery']) && is_array($s['delivery']) ? $s['delivery'] : array();
$overview = isset($s['overview']) && is_array($s['overview']) ? $s['overview'] : array();

$schedule_days = array();
if (!empty($schedule['days']) && is_array($schedule['days'])) {
foreach ($schedule['days'] as $day) {
$schedule_days[] = sanitize_key($day);
}
}

$emails = array();

if (!empty($recipients['emails']) && is_array($recipients['emails'])) {
foreach ($recipients['emails'] as $email) {
if (!is_string($email)) {
continue;
}

$email = sanitize_email($email);

if (is_email($email)) {
$emails[] = $email;
}
}
}

$this->save_meta_central('crm_digest_schedule_frequency', sanitize_text_field($schedule['frequency'] ?? $defaults['schedule']['frequency']));
$this->save_meta_central('crm_digest_schedule_time', sanitize_text_field($schedule['time'] ?? $defaults['schedule']['time']));
$this->save_meta_central('crm_digest_schedule_timezone', sanitize_text_field($schedule['timezone'] ?? $defaults['schedule']['timezone']));
$this->save_meta_central('crm_digest_schedule_days', $schedule_days);
$this->save_meta_central('crm_digest_schedule_day_of_month', intval($schedule['day_of_month'] ?? $defaults['schedule']['day_of_month']));

$this->save_meta_central('crm_digest_recipients_emails', $emails);

$this->save_meta_central('crm_digest_content_sections_executive_summary', !empty($content_sections['executive_summary']) ? 1 : 0);
$this->save_meta_central('crm_digest_content_sections_system_health', !empty($content_sections['system_health']) ? 1 : 0);
$this->save_meta_central('crm_digest_content_sections_email_queue', !empty($content_sections['email_queue']) ? 1 : 0);
$this->save_meta_central('crm_digest_content_sections_email_marketing', !empty($content_sections['email_marketing']) ? 1 : 0);
$this->save_meta_central('crm_digest_content_sections_push_notifications', !empty($content_sections['push_notifications']) ? 1 : 0);
$this->save_meta_central('crm_digest_content_sections_automations', !empty($content_sections['automations']) ? 1 : 0);
$this->save_meta_central('crm_digest_content_sections_incoming_webhooks', !empty($content_sections['incoming_webhooks']) ? 1 : 0);
$this->save_meta_central('crm_digest_content_sections_outgoing_webhooks', !empty($content_sections['outgoing_webhooks']) ? 1 : 0);
$this->save_meta_central('crm_digest_content_sections_webhooks_combined', !empty($content_sections['webhooks_combined']) ? 1 : 0);

$this->save_meta_central('crm_digest_additional_options_include_charts', !empty($additional_options['include_charts']) ? 1 : 0);
$this->save_meta_central('crm_digest_additional_options_include_quick_links', !empty($additional_options['include_quick_links']) ? 1 : 0);
$this->save_meta_central('crm_digest_additional_options_hide_empty', !empty($additional_options['hide_empty']) ? 1 : 0);

$this->save_meta_central('crm_digest_delivery_retry_attempts', intval($delivery['retry_attempts'] ?? $defaults['delivery']['retry_attempts']));
$this->save_meta_central('crm_digest_delivery_retry_delay', intval($delivery['retry_delay'] ?? $defaults['delivery']['retry_delay']));

$this->save_meta_central('crm_digest_overview_next_send', sanitize_text_field($overview['next_send'] ?? $defaults['overview']['next_send']));
$this->save_meta_central('crm_digest_overview_status', sanitize_text_field($overview['status'] ?? $defaults['overview']['status']));
$this->save_meta_central('crm_digest_overview_recipient_count', intval($overview['recipient_count'] ?? $defaults['overview']['recipient_count']));

$this->save_meta_central('crm_digest_activity', !empty($s['activity']) && is_array($s['activity']) ? $s['activity'] : $defaults['activity']);

$this->log_settings_activity('CRM Digest Settings Updated');
wp_send_json_success(array('message' => __('CRM digest settings saved successfully', 'ccsp-mailer')));
} catch (Exception $e) {
$this->log_settings_activity('Error saving CRM Digest Settings', $e->getMessage());

wp_send_json_error(
array('message' => __('Unable to save crm digest settings. Please try again.', 'ccsp-mailer'), ), 500
);
}
}

private function core_send_test_crm_digest_email_central()
{
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$emails_raw = isset($_POST['emails'])
? $this->decode_request_json_array($_POST['emails'])
: array();

$emails = array();

foreach (is_array($emails_raw) ? $emails_raw : array() as $email) {
if (is_string($email)) {
$email = sanitize_email($email);

if (is_email($email)) {
$emails[] = $email;
}
}
}

$manager = new CCSP_CRM_Digest_Manager();
$result = $manager->send_test_digest($emails);

if (!empty($result['success'])) {
wp_send_json_success($result);
}

wp_send_json_error($result['message'] ?? __('Failed to send test digest.', 'ccsp-mailer'));
}

public function management_get_general_info_central()
{
try {
$data = array(
'auto_sync_enabled' => $this->get_bool_central('general_auto_sync_enabled', false),
'subscriptionform' => array(
'subscription_form_enabled' => $this->get_bool_central('subscription_form_enabled', false),
'subscription_form_security_enabled' => $this->get_bool_central('subscription_form_security_enabled', false),
'subscription_form_security_provider' => $this->get_meta_central('subscription_form_security_provider', 'none'),
'subscription_form_google_recaptcha_site_key' => $this->get_meta_central('subscription_form_google_recaptcha_site_key', ''),
'subscription_form_google_recaptcha_secret_key' => $this->get_meta_central('subscription_form_google_recaptcha_secret_key', ''),
'subscription_form_rate_limit_per_ip_enabled' => $this->get_bool_central('subscription_form_rate_limit_per_ip_enabled', false),
'subscription_form_rate_limit_per_ip_max_attempts' => $this->get_int_central('subscription_form_rate_limit_per_ip_max_attempts', 5),
'subscription_form_rate_limit_per_ip_window_seconds' => $this->get_int_central('subscription_form_rate_limit_per_ip_window_seconds', 3600),
'subscription_form_rate_limit_per_email_new_enabled' => $this->get_bool_central('subscription_form_rate_limit_per_email_new_enabled', false),
'subscription_form_rate_limit_per_email_new_max_attempts' => $this->get_int_central('subscription_form_rate_limit_per_email_new_max_attempts', 3),
'subscription_form_rate_limit_per_email_new_window_seconds' => $this->get_int_central('subscription_form_rate_limit_per_email_new_window_seconds', 86400),
'subscription_form_rate_limit_per_email_pending_enabled' => $this->get_bool_central('subscription_form_rate_limit_per_email_pending_enabled', false),
'subscription_form_rate_limit_per_email_pending_max_attempts' => $this->get_int_central('subscription_form_rate_limit_per_email_pending_max_attempts', 2),
'subscription_form_rate_limit_per_email_pending_window_seconds' => $this->get_int_central('subscription_form_rate_limit_per_email_pending_window_seconds', 3600),
'subscription_form_rate_limit_per_email_active_enabled' => $this->get_bool_central('subscription_form_rate_limit_per_email_active_enabled', false),
'subscription_form_rate_limit_per_email_active_max_attempts' => $this->get_int_central('subscription_form_rate_limit_per_email_active_max_attempts', 1),
'subscription_form_rate_limit_per_email_active_window_seconds' => $this->get_int_central('subscription_form_rate_limit_per_email_active_window_seconds', 86400),
'subscription_form_rate_limit_global_hourly_enabled' => $this->get_bool_central('subscription_form_rate_limit_global_hourly_enabled', false),
'subscription_form_rate_limit_global_hourly_max_requests' => $this->get_int_central('subscription_form_rate_limit_global_hourly_max_requests', 100)
),
'signup' => array(
'enabled' => $this->get_bool_central('general_signup_enabled', false),
'lists' => $this->get_meta_central('general_signup_lists', array()),
'tags' => $this->get_meta_central('general_signup_tags', array()),
'double_optin' => $this->get_bool_central('general_signup_double_optin', false)
),
'role_mapping' => array(
'enabled' => $this->get_bool_central('general_role_mapping_enabled', false),
'maps' => $this->get_meta_central('general_role_mapping_maps', array())
),
'comment_sub' => array(
'enabled' => $this->get_bool_central('general_comment_sub_enabled', false),
'lists' => $this->get_meta_central('general_comment_sub_lists', array()),
'tags' => $this->get_meta_central('general_comment_sub_tags', array())
)
);

$available_data = $this->get_available_list_tag_etc();
$data = array_merge($data, $available_data);

wp_send_json_success($data);
} catch (Exception $e) {

wp_send_json_error(
array('message' => __('Unable to retrieve management info. Please try again.', 'ccsp-mailer'), ), 500
);
}
}

public function management_save_general_info_central()
{
try {
$management_data = isset($_POST['management_general_info']) ? $_POST['management_general_info'] : array();

if (empty($management_data)) {
wp_send_json_error(__('No management info data provided', 'ccsp-mailer'), 400);
return;
}

$management_data = $this->decode_request_json_array($management_data);

if (!is_array($management_data)) {
wp_send_json_error(__('Invalid data format', 'ccsp-mailer'), 400);
return;
}

$g = $management_data;
$this->save_meta_central('general_auto_sync_enabled', !empty($g['auto_sync_enabled']) ? 1 : 0);

if (isset($g['subscriptionform']) && is_array($g['subscriptionform'])) {
$sf = $g['subscriptionform'];
$this->save_meta_central('subscription_form_enabled', !empty($sf['subscription_form_enabled']) ? 1 : 0);
$this->save_meta_central('subscription_form_security_enabled', !empty($sf['subscription_form_security_enabled']) ? 1 : 0);
$this->save_meta_central('subscription_form_security_provider', sanitize_text_field($sf['subscription_form_security_provider'] ?? 'none'));
$this->save_meta_central('subscription_form_google_recaptcha_site_key', sanitize_text_field($sf['subscription_form_google_recaptcha_site_key'] ?? ''));
$this->save_meta_central('subscription_form_google_recaptcha_secret_key', sanitize_text_field($sf['subscription_form_google_recaptcha_secret_key'] ?? ''));

$this->save_meta_central('subscription_form_rate_limit_per_ip_enabled', !empty($sf['subscription_form_rate_limit_per_ip_enabled']) ? 1 : 0);
$this->save_meta_central('subscription_form_rate_limit_per_ip_max_attempts', intval($sf['subscription_form_rate_limit_per_ip_max_attempts'] ?? 5));
$this->save_meta_central('subscription_form_rate_limit_per_ip_window_seconds', intval($sf['subscription_form_rate_limit_per_ip_window_seconds'] ?? 3600));

$this->save_meta_central('subscription_form_rate_limit_per_email_new_enabled', !empty($sf['subscription_form_rate_limit_per_email_new_enabled']) ? 1 : 0);
$this->save_meta_central('subscription_form_rate_limit_per_email_new_max_attempts', intval($sf['subscription_form_rate_limit_per_email_new_max_attempts'] ?? 3));
$this->save_meta_central('subscription_form_rate_limit_per_email_new_window_seconds', intval($sf['subscription_form_rate_limit_per_email_new_window_seconds'] ?? 86400));

$this->save_meta_central('subscription_form_rate_limit_per_email_pending_enabled', !empty($sf['subscription_form_rate_limit_per_email_pending_enabled']) ? 1 : 0);
$this->save_meta_central('subscription_form_rate_limit_per_email_pending_max_attempts', intval($sf['subscription_form_rate_limit_per_email_pending_max_attempts'] ?? 2));
$this->save_meta_central('subscription_form_rate_limit_per_email_pending_window_seconds', intval($sf['subscription_form_rate_limit_per_email_pending_window_seconds'] ?? 3600));

$this->save_meta_central('subscription_form_rate_limit_per_email_active_enabled', !empty($sf['subscription_form_rate_limit_per_email_active_enabled']) ? 1 : 0);
$this->save_meta_central('subscription_form_rate_limit_per_email_active_max_attempts', intval($sf['subscription_form_rate_limit_per_email_active_max_attempts'] ?? 1));
$this->save_meta_central('subscription_form_rate_limit_per_email_active_window_seconds', intval($sf['subscription_form_rate_limit_per_email_active_window_seconds'] ?? 86400));

$this->save_meta_central('subscription_form_rate_limit_global_hourly_enabled', !empty($sf['subscription_form_rate_limit_global_hourly_enabled']) ? 1 : 0);
$this->save_meta_central('subscription_form_rate_limit_global_hourly_max_requests', intval($sf['subscription_form_rate_limit_global_hourly_max_requests'] ?? 100));
}

if (isset($g['signup']) && is_array($g['signup'])) {
$this->save_meta_central('general_signup_enabled', !empty($g['signup']['enabled']) ? 1 : 0);
$this->save_meta_central('general_signup_double_optin', !empty($g['signup']['double_optin']) ? 1 : 0);

if (isset($g['signup']['lists'])) {
$lists = array_map('intval', (array)$g['signup']['lists']);
$this->save_meta_central('general_signup_lists', $lists);
}
if (isset($g['signup']['tags'])) {
$tags = array_map('intval', (array)$g['signup']['tags']);
$this->save_meta_central('general_signup_tags', $tags);
}
}

if (isset($g['role_mapping']) && is_array($g['role_mapping'])) {
$this->save_meta_central(
'general_role_mapping_enabled',
!empty($g['role_mapping']['enabled']) ? 1 : 0
);

if (isset($g['role_mapping']['maps']) && is_array($g['role_mapping']['maps'])) {
$available_roles = wp_roles()->roles;
$maps = array();

foreach ($g['role_mapping']['maps'] as $map) {
if (!is_array($map)) {
continue;
}

$role = isset($map['role']) && is_string($map['role'])
? sanitize_key($map['role'])
: '';

if ('' === $role || !isset($available_roles[$role])) {
continue;
}

$raw_tags = isset($map['tags']) && is_array($map['tags'])
? $map['tags']
: array();

$maps[] = array(
'role' => $role,
'tags' => array_values(array_filter(array_map('absint', $raw_tags))),
);
}

$this->save_meta_central('general_role_mapping_maps', $maps);
}
}

if (isset($g['comment_sub']) && is_array($g['comment_sub'])) {
$this->save_meta_central('general_comment_sub_enabled', !empty($g['comment_sub']['enabled']) ? 1 : 0);
if (isset($g['comment_sub']['lists'])) {
$lists = array_map('intval', (array)$g['comment_sub']['lists']);
$this->save_meta_central('general_comment_sub_lists', $lists);
}
if (isset($g['comment_sub']['tags'])) {
$tags = array_map('intval', (array)$g['comment_sub']['tags']);
$this->save_meta_central('general_comment_sub_tags', $tags);
}
}

$this->log_settings_activity('Management Settings Updated');
wp_send_json_success(array('message' => __('Management settings saved successfully', 'ccsp-mailer')));
} catch (Exception $e) {
$this->log_settings_activity('Error saving Management Settings', $e->getMessage());

wp_send_json_error(
array('message' => __('Unable to save management info. Please try again.', 'ccsp-mailer'), ), 500
);
}
}

public function management_get_doubleoptin_info_central()
{

try {

$tag_redirect_rules = $this->get_meta_central('double_optin_tag_redirects', array());
$available_tags_data = $this->get_available_list_tag_etc();
$available_tags = $available_tags_data['available_tags'] ?? array();

if (!is_array($tag_redirect_rules)) {
$tag_redirect_rules = array();
}

$normalized_tag_redirect_rules = array();
foreach ($tag_redirect_rules as $rule) {
if (!is_array($rule)) {
continue;
}

$tag_name = isset($rule['tag_name']) ? sanitize_text_field($rule['tag_name']) : '';
$tag_value = isset($rule['tag']) ? sanitize_text_field($rule['tag']) : $tag_name;

$tag_id = isset($rule['tag_id']) && is_scalar($rule['tag_id'])
? absint($rule['tag_id'])
: 0;

if (empty($tag_name) && !empty($tag_value)) {
$tag_name = $tag_value;
}

if ($tag_id === null && !empty($tag_name)) {
foreach ($available_tags as $available_tag) {
if (!is_array($available_tag)) {
continue;
}
$candidate_name = isset($available_tag['name']) ? sanitize_text_field($available_tag['name']) : '';
if ($candidate_name === $tag_name) {
$tag_id = isset($available_tag['id']) ? intval($available_tag['id']) : null;
break;
}
}
}

$normalized_tag_redirect_rules[] = array(
'tag' => $tag_value,
'tag_name' => $tag_name,
'tag_id' => $tag_id,
'url' => isset($rule['url']) ? esc_url_raw($rule['url']) : ''
);
}

$data = array(
'enable_double_optin' => $this->get_bool_central('double_optin_enabled', false),
'email_subject' => $this->get_meta_central('double_optin_subject', ''),
'email_preheader' => $this->get_meta_central('double_optin_preheader', ''),
'email_body' => $this->get_meta_central('double_optin_body', ''),

'tag_based_redirection_enabled' => $this->get_bool_central('double_optin_tag_redirect_enabled', false),
'tag_redirect_rules' => $normalized_tag_redirect_rules,

'redirect_enabled' => $this->get_bool_central('double_optin_after_confirmation_redirect_enabled', false),
'redirect_url' => $this->get_meta_central('double_optin_after_confirmation_redirect_url', ''),

'send_confirmation_receipt' => $this->get_bool_central('double_optin_after_confirmation_confirmation_email_enabled', false),
'receipt_email_subject' => $this->get_meta_central('double_optin_after_confirmation_email_subject', ''),
'receipt_email_preheader' => $this->get_meta_central('double_optin_after_confirmation_email_preheader', ''),
'receipt_email_body' => $this->get_meta_central('double_optin_after_confirmation_email_body', ''),

);

$available_data = $this->get_available_list_tag_etc();
$data = array_merge($data, $available_data);

wp_send_json_success($data);
} catch (Exception $e) {

wp_send_json_error(
array('message' => __('Unable to retrieve double optin info. Please try again.', 'ccsp-mailer'), ), 500
);
}
}

public function management_save_doubleoptin_info_central()
{
try {
$doubleoptin_data = isset($_POST['doubleoptin_info']) ? $_POST['doubleoptin_info'] : array();

if (empty($doubleoptin_data)) {
wp_send_json_error(__('No double optin data provided', 'ccsp-mailer'), 400);
return;
}

$doubleoptin_data = $this->decode_request_json_array($doubleoptin_data);

if (!is_array($doubleoptin_data)) {
wp_send_json_error(__('Invalid data format', 'ccsp-mailer'), 400);
return;
}

$d = $doubleoptin_data;
$this->save_meta_central('double_optin_enabled', !empty($d['enable_double_optin']) ? 1 : 0);
$this->save_meta_central('double_optin_subject', sanitize_text_field($d['email_subject'] ?? ''));
$this->save_meta_central('double_optin_preheader', sanitize_text_field($d['email_preheader'] ?? ''));

$this->save_meta_central(
'double_optin_body',
$this->sanitize_email_html($d['email_body'] ?? '')
);

$this->save_meta_central('double_optin_after_confirmation_redirect_enabled', !empty($d['redirect_enabled']) ? 1 : 0);
$this->save_meta_central('double_optin_after_confirmation_redirect_url', esc_url_raw($d['redirect_url'] ?? ''));

$this->save_meta_central('double_optin_tag_redirect_enabled', !empty($d['tag_based_redirection_enabled']) ? 1 : 0);

$tag_redirect_rules = array();
if (!empty($d['tag_redirect_rules']) && is_array($d['tag_redirect_rules'])) {
foreach ($d['tag_redirect_rules'] as $rule) {
if (!is_array($rule)) {
continue;
}

$tag_id = isset($rule['tag_id']) && is_scalar($rule['tag_id'])
? absint($rule['tag_id'])
: 0;
$tag_name = isset($rule['tag_name']) ? sanitize_text_field($rule['tag_name']) : '';
$tag_value = isset($rule['tag']) ? sanitize_text_field($rule['tag']) : $tag_name;
$url_value = isset($rule['url']) ? esc_url_raw($rule['url']) : '';

$tag_redirect_rules[] = array(
'tag' => $tag_value,
'tag_name' => $tag_name,
'tag_id' => $tag_id,
'url' => $url_value
);
}
} elseif (!empty($d['tag_redirects']) && is_array($d['tag_redirects'])) {
foreach ($d['tag_redirects'] as $rule) {
if (!is_array($rule)) {
continue;
}

$tag_id = isset($rule['tag_id']) && is_scalar($rule['tag_id'])
? absint($rule['tag_id'])
: 0;
$tag_name = isset($rule['tag_name']) ? sanitize_text_field($rule['tag_name']) : '';
$tag_value = isset($rule['tag']) ? sanitize_text_field($rule['tag']) : $tag_name;
$url_value = isset($rule['url']) ? esc_url_raw($rule['url']) : '';

$tag_redirect_rules[] = array(
'tag' => $tag_value,
'tag_name' => $tag_name,
'tag_id' => $tag_id,
'url' => $url_value
);
}
}

$this->save_meta_central('double_optin_tag_redirects', $tag_redirect_rules);

$this->save_meta_central('double_optin_after_confirmation_confirmation_email_enabled', !empty($d['send_confirmation_receipt']) ? 1 : 0);

$this->save_meta_central('double_optin_after_confirmation_email_subject', sanitize_text_field($d['receipt_email_subject'] ?? ''));
$this->save_meta_central('double_optin_after_confirmation_email_preheader', sanitize_text_field($d['receipt_email_preheader'] ?? ''));

$this->save_meta_central(
'double_optin_after_confirmation_email_body',
$this->sanitize_email_html($d['receipt_email_body'] ?? '')
);

$this->log_settings_activity('Double Optin Settings Updated');
wp_send_json_success(array('message' => __('Double optin settings saved successfully', 'ccsp-mailer')));
} catch (Exception $e) {
$this->log_settings_activity('Error saving Double Optin Settings', $e->getMessage());

wp_send_json_error(
array('message' => __('Unable to save double optin settings. Please try again.', 'ccsp-mailer'), ), 500
);
}
}

public function management_get_compliance_info_central()
{
try {
$data = array(
'anonymize_ip' => $this->get_bool_central('compliance_anonymize_ip', true),
'delete_contact_on_user_delete' => $this->get_bool_central('compliance_delete_contact_delete', true),
'gravatar' => $this->get_bool_central('compliance_gravatar_enabled', true),
'gravatar_fallback' => $this->get_bool_central('compliance_gravatar_fallback', true),
'open_tracking' => $this->get_bool_central('compliance_open_tracking', true),
'click_tracking' => $this->get_bool_central('compliance_click_tracking', true),
'anonymize_open_tracking' => $this->get_bool_central('compliance_anonymize_open_tracking', false),
'anonymize_click_tracking' => $this->get_bool_central('compliance_anonymize_click_tracking', false),
'geo_tracking' => array(
'enabled' => $this->get_bool_central('geo_tracking_enabled', false),
'databases' => array(
'city' => array_merge(
array(
'enabled' => false,
'file_path' => '',
'file_size' => 0,
'uploaded_at' => null,
'last_updated' => null,
'version' => '',
'status' => 'not_uploaded',
'name' => 'GeoLite2 City',
'description' => 'Provides city-level geolocation data for IP addresses'
),
(array) $this->db->get_setting_op('geo_database_city', array())
),
'country' => array_merge(
array(
'enabled' => false,
'file_path' => '',
'file_size' => 0,
'uploaded_at' => null,
'last_updated' => null,
'version' => '',
'status' => 'not_uploaded',
'name' => 'GeoLite2 Country',
'description' => 'Provides country-level geolocation data for IP addresses'
),
(array) $this->db->get_setting_op('geo_database_country', array())
),
'asn' => array_merge(
array(
'enabled' => false,
'file_path' => '',
'file_size' => 0,
'uploaded_at' => null,
'last_updated' => null,
'version' => '',
'status' => 'not_uploaded',
'name' => 'GeoLite2 ASN',
'description' => 'Provides ASN and ISP data for IP addresses'
),
(array) $this->db->get_setting_op('geo_database_asn', array())
)
),
'tracking_scope' => $this->db->get_setting_op('geo_tracking_scope', array(
'open_tracking' => false,
'click_tracking' => false
)),
'storage' => $this->db->get_setting_op('geo_storage_settings', array(
'store_location_data' => true,
'show_location_in_crm' => true,
'anonymise_ip_address' => false
))
)
);

wp_send_json_success($data);
} catch (Exception $e) {

wp_send_json_error(
array('message' => __('Unable to retrieve compliance settings. Please try again.', 'ccsp-mailer'), ), 500
);
}
}

public function management_save_compliance_info_central()
{
try {
$compliance_data = isset($_POST['compliance_info']) ? $_POST['compliance_info'] : array();

if (empty($compliance_data)) {
wp_send_json_error(__('No compliance info data provided', 'ccsp-mailer'), 400);
return;
}

$compliance_data = $this->decode_request_json_array($compliance_data);

if (!is_array($compliance_data)) {
wp_send_json_error(__('Invalid data format', 'ccsp-mailer'), 400);
return;
}

$c = $compliance_data;
$this->save_meta_central('compliance_anonymize_ip', !empty($c['anonymize_ip']) ? 1 : 0);
$this->save_meta_central('compliance_delete_contact_delete', !empty($c['delete_contact_on_user_delete']) ? 1 : 0);
$this->save_meta_central('compliance_gravatar_enabled', !empty($c['gravatar']) ? 1 : 0);
$this->save_meta_central('compliance_gravatar_fallback', !empty($c['gravatar_fallback']) ? 1 : 0);
$this->save_meta_central('compliance_open_tracking', !empty($c['open_tracking']) ? 1 : 0);
$this->save_meta_central('compliance_click_tracking', !empty($c['click_tracking']) ? 1 : 0);
$this->save_meta_central('compliance_anonymize_open_tracking', !empty($c['anonymize_open_tracking']) ? 1 : 0);
$this->save_meta_central('compliance_anonymize_click_tracking', !empty($c['anonymize_click_tracking']) ? 1 : 0);

if (isset($c['geo_tracking']) && is_array($c['geo_tracking'])) {
$geo = $c['geo_tracking'];

$this->save_meta_central('geo_tracking_enabled', isset($geo['enabled']) ? (bool)$geo['enabled'] : false);

if (isset($geo['tracking_scope']) && is_array($geo['tracking_scope'])) {
$this->db->save_setting_op('geo_tracking_scope', array(
'open_tracking' => (bool)($geo['tracking_scope']['open_tracking'] ?? false),
'click_tracking' => (bool)($geo['tracking_scope']['click_tracking'] ?? false)
));
}

if (isset($geo['storage']) && is_array($geo['storage'])) {
$this->db->save_setting_op('geo_storage_settings', array(
'store_location_data' => (bool)($geo['storage']['store_location_data'] ?? true),
'show_location_in_crm' => (bool)($geo['storage']['show_location_in_crm'] ?? true),
'anonymise_ip_address' => (bool)($geo['storage']['anonymise_ip_address'] ?? false)
));
}
}

$this->log_settings_activity('Compliance Settings Updated');
wp_send_json_success(array('message' => __('Compliance settings saved successfully', 'ccsp-mailer')));
} catch (Exception $e) {
$this->log_settings_activity('Error saving Compliance Settings', $e->getMessage());

wp_send_json_error(
array('message' => __('Unable to save compliance settings. Please try again.', 'ccsp-mailer'), ), 500
);
}
}

private function sanitize_preference_slug($value)
{
$slug = strtolower(trim((string) $value));
$slug = preg_replace('/[^a-z0-9]+/', '_', $slug);
$slug = trim($slug, '_');

return $slug;
}

private function normalize_preference_collection($items, $collection_key = '')
{
if (!is_array($items)) {
return array();
}

$normalized = array();
$timestamp = current_time('mysql');

foreach ($items as $item) {
if (!is_array($item)) {
continue;
}

$display_name = isset($item['display_name']) ? sanitize_text_field($item['display_name']) : '';
$slug = isset($item['slug']) ? $this->sanitize_preference_slug($item['slug']) : '';

if (empty($slug) && !empty($display_name)) {
$slug = $this->sanitize_preference_slug($display_name);
}

if (empty($display_name) && !empty($slug)) {
$display_name = ucwords(str_replace('_', ' ', $slug));
}

if (empty($slug) || empty($display_name)) {
continue;
}

$status = isset($item['status']) && in_array($item['status'], array('enabled', 'disabled'), true)
? sanitize_text_field($item['status'])
: 'enabled';

$created_at = isset($item['created_at']) && !empty($item['created_at'])
? sanitize_text_field($item['created_at'])
: $timestamp;

$updated_at = isset($item['updated_at']) && !empty($item['updated_at'])
? sanitize_text_field($item['updated_at'])
: $timestamp;

$raw_id = isset($item['id']) ? $item['id'] : null;

if (is_string($raw_id) && strpos($raw_id, 'new_') === 0) {
$raw_id = null;
}

if ($raw_id !== null && !is_numeric($raw_id)) {
$raw_id = null;
}

$normalized[] = array(
'id' => $raw_id !== null ? intval($raw_id) : 0,
'slug' => $slug,
'display_name' => $display_name,
'description' => isset($item['description']) ? sanitize_textarea_field($item['description']) : '',
'status' => $status,
'subscribers_count' => intval($item['subscribers_count'] ?? 0),
'created_at' => $created_at,
'updated_at' => $updated_at,
);
}

return $normalized;
}

private function get_preference_collection_from_meta($meta_key, $default = array())
{
$value = $this->db->get_setting_op($meta_key, $default);

if (!is_array($value)) {
$value = array();
}

return $this->normalize_preference_collection($value, $meta_key);
}

private function normalize_preference_payload($preferences)
{
$result = array(
'email_categories' => array(),
'topic_interests' => array(),
'product_interests' => array(),
);

foreach ($result as $key => $default) {
$incoming = isset($preferences[$key]) && is_array($preferences[$key]) ? $preferences[$key] : array();
$normalized = $this->normalize_preference_collection($incoming, $key);

$existing_ids = array();

foreach ($normalized as &$item) {
if (!empty($item['id']) && intval($item['id']) > 0) {
$existing_ids[] = intval($item['id']);
continue;
}

$next_id = 1;
if (!empty($existing_ids)) {
$next_id = max($existing_ids) + 1;
}

$item['id'] = $next_id;
$existing_ids[] = $next_id;
}
unset($item);

$result[$key] = $normalized;
}

return $result;
}

public function management_get_preferences_info_central()
{
try {
$data = array(
'last_saved' => $this->db->get_setting_op('userpref_last_saved', null),
'email_categories' => $this->get_preference_collection_from_meta('userperf_email_categories', array()),
'topic_interests' => $this->get_preference_collection_from_meta('userperf_topic_interests', array()),
'product_interests' => $this->get_preference_collection_from_meta('userperf_product_interests', array()),
);

wp_send_json_success($data);
} catch (Exception $e) {

wp_send_json_error(
array('message' => __('Unable to retrieve user preference settings. Please try again.', 'ccsp-mailer'), ), 500
);
}
}

public function management_save_preferences_info_central()
{
try {
$preferences_data = isset($_POST['preferences']) ? $_POST['preferences'] : array();

$preferences_data = $this->decode_request_json_array($preferences_data);

if (!is_array($preferences_data)) {
wp_send_json_error(__('Invalid data format', 'ccsp-mailer'), 400);
return;
}

$normalized_preferences = $this->normalize_preference_payload($preferences_data);

foreach ($normalized_preferences as $key => $items) {
$slug_map = array();

foreach ($items as $item) {
$slug = isset($item['slug']) ? $item['slug'] : '';

if (empty($slug)) {
continue;
}

if (isset($slug_map[$slug])) {
wp_send_json_error(
array(

'message' => sprintf(
/* translators: 1: Duplicate slug name, 2: Section or configuration key */
__('Duplicate slug detected: \'%1$s\' in %2$s.', 'ccsp-mailer'),
$slug,
$key
)

),
400
);
return;
}

$slug_map[$slug] = true;
}
}

$timestamp = current_time('mysql');

$this->db->save_setting_op('userperf_email_categories', $normalized_preferences['email_categories']);
$this->db->save_setting_op('userperf_topic_interests', $normalized_preferences['topic_interests']);
$this->db->save_setting_op('userperf_product_interests', $normalized_preferences['product_interests']);
$this->db->save_setting_op('userpref_last_saved', $timestamp);

wp_send_json_success(array(
'message' => __('Preferences saved successfully.', 'ccsp-mailer'),
'last_saved' => $timestamp,
'preferences' => $normalized_preferences,
));
} catch (Exception $e) {

wp_send_json_error(
array('message' => __('Unable to save user preference info. Please try again.', 'ccsp-mailer'), ), 500
);
}
}

public function system_get_tools_info_central()
{
try {

$data = array(
'crm_digest' => array(
'enabled' => $this->get_bool_central('crm_digest_enabled', true),
'frequency' => $this->get_meta_central('crm_digest_frequency', 'weekly'),
'sendTime' => $this->get_meta_central('crm_digest_send_time', null),
'timezone' => $this->get_meta_central('crm_digest_timezone', 'UTC'),
'dayOfWeek' => $this->get_meta_central('crm_digest_day_of_week', 'monday'),
'dayOfMonth' => $this->get_int_central('crm_digest_day_of_month', 1),
'recipientType' => $this->get_meta_central('crm_digest_recipient_type', 'all_admins'),
'recipients' => $this->get_meta_central('crm_digest_recipients', array()),
'roles' => $this->get_meta_central('crm_digest_roles', array()),
'ccAddresses' => $this->get_meta_central('crm_digest_cc_addresses', ''),
'includeCharts' => $this->get_bool_central('crm_digest_include_charts', true),
'includeRawData' => $this->get_bool_central('crm_digest_include_raw_data', false),
'compactView' => $this->get_bool_central('crm_digest_compact_view', false),
'emailBranding' => $this->get_bool_central('crm_digest_email_branding', true),
'retryOnFailure' => $this->get_bool_central('crm_digest_retry_on_failure', true),
'failureNotification' => $this->get_bool_central('crm_digest_failure_notification', true),
'skipIfNoData' => $this->get_bool_central('crm_digest_skip_if_no_data', false),
'maxSendAttempts' => $this->get_int_central('crm_digest_max_send_attempts', 3),
'sections' => $this->get_meta_central('crm_digest_sections', array())
),
'webhooks' => array(
'global_enabled' => $this->get_bool_central('webhook_global_enabled', false),
'incoming' => array(
'enabled' => $this->get_bool_central('webhook_incoming_enabled', false),
'secret' => $this->get_meta_central('webhook_incoming_secret', ''),
'logs_enabled' => $this->get_bool_central('webhook_incoming_logs', false)
),
'outgoing' => array(
'enabled' => $this->get_bool_central('webhook_outgoing_enabled', false),
'hooks' => $this->get_meta_central('webhook_outgoing_hooks', array())
)
)
);

wp_send_json_success($data);
} catch (Exception $e) {

wp_send_json_error(
array('message' => __('Unable to retrieve system tools info. Please try again.', 'ccsp-mailer'), ), 500
);
}
}

public function system_save_tools_info_central()
{
try {
$tools_data = isset($_POST['tools_info']) ? $_POST['tools_info'] : array();

if (empty($tools_data)) {
wp_send_json_error(__('No system tools info data provided', 'ccsp-mailer'), 400);
return;
}

$tools_data = $this->decode_request_json_array($tools_data);

if (!is_array($tools_data)) {
wp_send_json_error(__('Invalid data format', 'ccsp-mailer'), 400);
return;
}

if (isset($tools_data['crm_digest']) && is_array($tools_data['crm_digest'])) {
$cd = $tools_data['crm_digest'];
$this->save_meta_central('crm_digest_enabled', !empty($cd['enabled']) ? 1 : 0);
$this->save_meta_central('crm_digest_frequency', sanitize_text_field($cd['frequency'] ?? 'weekly'));
$this->save_meta_central('crm_digest_send_time', sanitize_text_field($cd['sendTime'] ?? ''));
$this->save_meta_central('crm_digest_timezone', sanitize_text_field($cd['timezone'] ?? 'UTC'));
$this->save_meta_central('crm_digest_day_of_week', sanitize_text_field($cd['dayOfWeek'] ?? 'monday'));
$this->save_meta_central('crm_digest_day_of_month', intval($cd['dayOfMonth'] ?? 1));
$this->save_meta_central('crm_digest_recipient_type', sanitize_text_field($cd['recipientType'] ?? 'all_admins'));
$this->save_meta_central('crm_digest_recipients', $cd['recipients'] ?? array());
$this->save_meta_central('crm_digest_roles', $cd['roles'] ?? array());
$this->save_meta_central('crm_digest_cc_addresses', sanitize_text_field($cd['ccAddresses'] ?? ''));
$this->save_meta_central('crm_digest_include_charts', !empty($cd['includeCharts']) ? 1 : 0);
$this->save_meta_central('crm_digest_include_raw_data', !empty($cd['includeRawData']) ? 1 : 0);
$this->save_meta_central('crm_digest_compact_view', !empty($cd['compactView']) ? 1 : 0);
$this->save_meta_central('crm_digest_email_branding', !empty($cd['emailBranding']) ? 1 : 0);
$this->save_meta_central('crm_digest_retry_on_failure', !empty($cd['retryOnFailure']) ? 1 : 0);
$this->save_meta_central('crm_digest_failure_notification', !empty($cd['failureNotification']) ? 1 : 0);
$this->save_meta_central('crm_digest_skip_if_no_data', !empty($cd['skipIfNoData']) ? 1 : 0);
$this->save_meta_central('crm_digest_max_send_attempts', intval($cd['maxSendAttempts'] ?? 3));
$this->save_meta_central('crm_digest_sections', $cd['sections'] ?? array());
}

if (isset($tools_data['webhooks']) && is_array($tools_data['webhooks'])) {
$w = $tools_data['webhooks'];
$this->save_meta_central('webhook_global_enabled', !empty($w['global_enabled']) ? 1 : 0);

if (isset($w['incoming']) && is_array($w['incoming'])) {
$this->save_meta_central('webhook_incoming_enabled', !empty($w['incoming']['enabled']) ? 1 : 0);
$this->save_meta_central('webhook_incoming_secret', sanitize_text_field($w['incoming']['secret'] ?? ''));
$this->save_meta_central('webhook_incoming_logs', !empty($w['incoming']['logs_enabled']) ? 1 : 0);
}

if (isset($w['outgoing']) && is_array($w['outgoing'])) {
$this->save_meta_central(
'webhook_outgoing_enabled',
!empty($w['outgoing']['enabled']) ? 1 : 0
);

$hooks = isset($w['outgoing']['hooks']) && is_array($w['outgoing']['hooks'])
? $w['outgoing']['hooks']
: array();

$this->save_meta_central('webhook_outgoing_hooks', $hooks);
}
}

$this->log_settings_activity('System Tools Settings Updated');
wp_send_json_success(array('message' => __('System tools settings saved successfully', 'ccsp-mailer')));
} catch (Exception $e) {
$this->log_settings_activity('Error saving System Tools Settings', $e->getMessage());

wp_send_json_error(
array('message' => __('Unable to save system tools info settings. Please try again.', 'ccsp-mailer'), ), 500
);
}
}

public function system_get_advanced_info_central()
{
try {
$data = array(
'multi_thread' => $this->get_bool_central('advanced_multi_thread', false),

'batch_size' => $this->get_int_central('advanced_batch_size', 100),
'max_attempts' => $this->get_int_central('advanced_max_attempts', 5),
'stuck_timeout_seconds' => $this->get_int_central('advanced_stuck_timeout_seconds', 1200),
'retry_base_delay_minutes' => $this->get_int_central('advanced_retry_base_delay_minutes', 30),
'max_campaigns_per_run' => $this->get_int_central('advanced_max_campaigns_per_run', 100),
'max_execution_seconds' => $this->get_int_central('advanced_max_execution_seconds', 240),
'memory_limit_percent' => $this->get_int_central('advanced_memory_limit_percent', 45),

'email_rate_limit' => $this->get_int_central('advanced_email_rate_limit', 14),
'email_daily_limit' => $this->get_int_central('advanced_email_daily_limit', 500),
'throttle_between_emails_ms' => $this->get_int_central('advanced_throttle_between_emails_ms', 0),
'throttle_between_batches_ms' => $this->get_int_central('advanced_throttle_between_batches_ms', 0),

'enable_multithreaded_sending' => $this->get_bool_central('advanced_enable_multithreaded_sending', true),
'multithreaded_worker_count' => $this->get_int_central('advanced_multithreaded_worker_count', 4),
'multithreaded_wave_delay_seconds' => $this->get_int_central('advanced_multithreaded_wave_delay_seconds', 2),
'multithreaded_max_waves' => $this->get_int_central('advanced_multithreaded_max_waves', 0),
'thread_lease_seconds' => $this->get_int_central('advanced_thread_lease_seconds', 600),
'thread_heartbeat_seconds' => $this->get_int_central('advanced_thread_heartbeat_seconds', 60),

'campaign_batch_size' => $this->get_int_central('advanced_campaign_batch_size', 50),
);

wp_send_json_success($data);
} catch (Exception $e) {

wp_send_json_error(
array('message' => __('Unable to retrieve advanced settings. Please try again.', 'ccsp-mailer'), ), 500
);
}
}

public function system_save_advanced_info_central()
{
try {
$advanced_data = isset($_POST['advanced_info']) ? $_POST['advanced_info'] : array();

if (empty($advanced_data)) {
wp_send_json_error(__('No advanced info data provided', 'ccsp-mailer'), 400);
return;
}

$advanced_data = $this->decode_request_json_array($advanced_data);

if (!is_array($advanced_data)) {
wp_send_json_error(__('Invalid data format', 'ccsp-mailer'), 400);
return;
}

$this->save_meta_central('advanced_multi_thread', !empty($advanced_data['multi_thread']) ? 1 : 0);

$this->save_meta_central('advanced_batch_size', max(1, intval($advanced_data['batch_size'] ?? 100)));
$this->save_meta_central('advanced_max_attempts', max(1, intval($advanced_data['max_attempts'] ?? 5)));
$this->save_meta_central('advanced_stuck_timeout_seconds', max(60, intval($advanced_data['stuck_timeout_seconds'] ?? 1200)));
$this->save_meta_central('advanced_retry_base_delay_minutes', max(1, intval($advanced_data['retry_base_delay_minutes'] ?? 30)));
$this->save_meta_central('advanced_max_campaigns_per_run', max(1, intval($advanced_data['max_campaigns_per_run'] ?? 100)));
$this->save_meta_central('advanced_max_execution_seconds', max(0, intval($advanced_data['max_execution_seconds'] ?? 240)));
$this->save_meta_central('advanced_memory_limit_percent', max(0, min(100, intval($advanced_data['memory_limit_percent'] ?? 45))));

$this->save_meta_central('advanced_email_rate_limit', max(1, intval($advanced_data['email_rate_limit'] ?? 14)));
$this->save_meta_central('advanced_email_daily_limit', max(0, intval($advanced_data['email_daily_limit'] ?? 500)));
$this->save_meta_central('advanced_throttle_between_emails_ms', max(0, intval($advanced_data['throttle_between_emails_ms'] ?? 0)));
$this->save_meta_central('advanced_throttle_between_batches_ms', max(0, intval($advanced_data['throttle_between_batches_ms'] ?? 0)));

$this->save_meta_central('advanced_enable_multithreaded_sending', !empty($advanced_data['enable_multithreaded_sending']) ? 1 : 0);
$this->save_meta_central('advanced_multithreaded_worker_count', max(1, min(32, intval($advanced_data['multithreaded_worker_count'] ?? 4))));
$this->save_meta_central('advanced_multithreaded_wave_delay_seconds', max(0, intval($advanced_data['multithreaded_wave_delay_seconds'] ?? 2)));
$this->save_meta_central('advanced_multithreaded_max_waves', max(0, intval($advanced_data['multithreaded_max_waves'] ?? 0)));
$this->save_meta_central('advanced_thread_lease_seconds', max(60, intval($advanced_data['thread_lease_seconds'] ?? 600)));
$this->save_meta_central('advanced_thread_heartbeat_seconds', max(5, intval($advanced_data['thread_heartbeat_seconds'] ?? 60)));

$this->save_meta_central('advanced_campaign_batch_size', max(10, intval($advanced_data['campaign_batch_size'] ?? 50)));

$this->log_settings_activity('Advanced Settings Updated');

wp_send_json_success(array(
'message' => __('Advanced settings saved successfully', 'ccsp-mailer')
));
} catch (Exception $e) {
$this->log_settings_activity('Error saving Advanced Settings', $e->getMessage());

wp_send_json_error(
array('message' => __('Unable to save advanced settings. Please try again.', 'ccsp-mailer'), ), 500
);
}
}

public function system_get_debug_info_central()
{
try {
$debug_settings = array(
'enabled' => $this->get_bool_central('debug_logs_enabled', false),
'min_log_level' => $this->get_meta_central('debug_logs_min_level', 'info'),
'log_channel' => $this->get_meta_central('debug_logs_channel', 'all'),
'stack_traces' => $this->get_bool_central('debug_logs_stack_traces', true),
'request_data' => $this->get_bool_central('debug_logs_request_data', true),
'response_data' => $this->get_bool_central('debug_logs_response_data', true),
'user_context' => $this->get_bool_central('debug_logs_user_context', true),
'retention_period' => $this->get_int_central('debug_logs_retention_period', 30),
'max_file_size' => $this->get_int_central('debug_logs_max_file_size', 5),
'max_files' => $this->get_int_central('debug_logs_max_files', 10),
'auto_rotate' => $this->get_bool_central('debug_logs_auto_rotate', true),
'compress_old_logs' => $this->get_bool_central('debug_logs_compress_old_logs', false),
'include_memory_usage' => $this->get_bool_central('debug_logs_include_memory_usage', true),
'log_format' => $this->get_meta_central('debug_logs_log_format', 'text'),
'date_format' => $this->get_meta_central('debug_logs_date_format', 'Y-m-d H:i:s'),
'include_ip_address' => $this->get_bool_central('debug_logs_include_ip_address', true),
'deduplication' => $this->get_bool_central('debug_logs_deduplication', false),
'rate_limiting' => $this->get_bool_central('debug_logs_rate_limiting', false),
'sampling_rate' => $this->get_int_central('debug_logs_sampling_rate', 100)
);

wp_send_json_success(array(
'logSettings' => $debug_settings
));
} catch (Exception $e) {

wp_send_json_error(
array('message' => __('Unable to retrieve debug settings. Please try again.', 'ccsp-mailer'), ), 500
);
}
}

public function system_save_debug_info_central()
{
try {
$debug_data = isset($_POST['settings']) ? $_POST['settings'] : (isset($_POST['debug_info']) ? $_POST['debug_info'] : array());

if (empty($debug_data)) {
wp_send_json_error(__('No debug info data provided', 'ccsp-mailer'), 400);
return;
}

$debug_data = $this->decode_request_json_array($debug_data);

if (!is_array($debug_data)) {
wp_send_json_error(__('Invalid data format', 'ccsp-mailer'), 400);
return;
}

$this->save_meta_central('debug_logs_enabled', !empty($debug_data['enabled']) ? 1 : 0);
$this->save_meta_central('debug_logs_min_level', sanitize_text_field($debug_data['min_log_level'] ?? 'info'));
$this->save_meta_central('debug_logs_channel', sanitize_text_field($debug_data['log_channel'] ?? 'all'));
$this->save_meta_central('debug_logs_stack_traces', !empty($debug_data['stack_traces']) ? 1 : 0);
$this->save_meta_central('debug_logs_request_data', !empty($debug_data['request_data']) ? 1 : 0);
$this->save_meta_central('debug_logs_response_data', !empty($debug_data['response_data']) ? 1 : 0);
$this->save_meta_central('debug_logs_user_context', !empty($debug_data['user_context']) ? 1 : 0);
$this->save_meta_central('debug_logs_retention_period', intval($debug_data['retention_period'] ?? 30));
$this->save_meta_central('debug_logs_max_file_size', intval($debug_data['max_file_size'] ?? 5));
$this->save_meta_central('debug_logs_max_files', intval($debug_data['max_files'] ?? 10));
$this->save_meta_central('debug_logs_auto_rotate', !empty($debug_data['auto_rotate']) ? 1 : 0);
$this->save_meta_central('debug_logs_compress_old_logs', !empty($debug_data['compress_old_logs']) ? 1 : 0);
$this->save_meta_central('debug_logs_include_memory_usage', !empty($debug_data['include_memory_usage']) ? 1 : 0);
$this->save_meta_central('debug_logs_log_format', sanitize_text_field($debug_data['log_format'] ?? 'text'));
$this->save_meta_central('debug_logs_date_format', sanitize_text_field($debug_data['date_format'] ?? 'Y-m-d H:i:s'));
$this->save_meta_central('debug_logs_include_ip_address', !empty($debug_data['include_ip_address']) ? 1 : 0);
$this->save_meta_central('debug_logs_deduplication', !empty($debug_data['deduplication']) ? 1 : 0);
$this->save_meta_central('debug_logs_rate_limiting', !empty($debug_data['rate_limiting']) ? 1 : 0);
$this->save_meta_central('debug_logs_sampling_rate', intval($debug_data['sampling_rate'] ?? 100));

$this->log_settings_activity('Debug Settings Updated');
wp_send_json_success(array('message' => __('Debug settings saved successfully', 'ccsp-mailer')));
} catch (Exception $e) {
$this->log_settings_activity('Error saving Debug Settings', $e->getMessage());

wp_send_json_error(
array('message' => __('Unable to save debug settings. Please try again.', 'ccsp-mailer'), ), 500
);
}
}

private function log_settings_activity($action, $error = null)
{
try {
if ($this->db && method_exists($this->db, 'log_activity')) {
$this->db->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => wp_get_current_user()->display_name,
'action' => $action,
'description' => $error ?? $action . ' successfully',
'metadata' => array(
'setting_name' => $action,
'error' => $error
),
'type' => $error ? 'settings_error' : 'settings_action',
'severity' => $error ? 'error' : 'info'
));
}
} catch (Exception $e) {

}
}

private function decode_request_json_array($raw, $max_bytes = 65536) {
if (!is_string($raw)) {
return null;
}

$raw = wp_unslash($raw);

if (strlen($raw) > $max_bytes) {
return null;
}

// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON is structured input; callers validate and sanitize each accepted field before use or storage.
$decoded = json_decode($raw, true, 32);

if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
return null;
}

return $decoded;
}

}