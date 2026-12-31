<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Mailer_Public {

private $database;

public function __construct() {
$this->database = new CCSP_Mailer_Database();

add_action('init', array($this, 'handle_public_actions'));

add_action('rest_api_init', function() {

});

add_action('wp_ajax_ccspmailer_unsubscribe', array($this, 'handle_unsubscription'));
add_action('wp_ajax_nopriv_ccspmailer_unsubscribe', array($this, 'handle_unsubscription'));
add_action('wp_ajax_ccspmailer_managepreferences', array($this, 'handle_manage_preferences'));
add_action('wp_ajax_nopriv_ccspmailer_managepreferences', array($this, 'handle_manage_preferences'));

add_action('wp_ajax_ccsp_mailer_update_preferences', array($this, 'ajax_update_preferences'));
add_action('wp_ajax_nopriv_ccsp_mailer_update_preferences', array($this, 'ajax_update_preferences'));

add_action('wp_ajax_ccsp_mailer_unsubscribe_all', array($this, 'ajax_unsubscribe_all'));
add_action('wp_ajax_nopriv_ccsp_mailer_unsubscribe_all', array($this, 'ajax_unsubscribe_all'));

add_action('wp_ajax_ccspmailer_subscribe', array($this, 'handle_subscription'));
add_action('wp_ajax_nopriv_ccspmailer_subscribe', array($this, 'handle_subscription'));

add_shortcode('ccspmailer_form', array($this, 'subscription_form_shortcode'));
add_action('wp_enqueue_scripts', array($this, 'enqueue_public_scripts'));

add_action('wp_ajax_ccsp_mailer_process_unsubscribe', array($this, 'ajax_process_unsubscribe_new'));
add_action('wp_ajax_nopriv_ccsp_mailer_process_unsubscribe', array($this, 'ajax_process_unsubscribe_new'));

add_action('wp_ajax_ccsp_mailer_process_resubscribe', array($this, 'ajax_process_resubscribe'));
add_action('wp_ajax_nopriv_ccsp_mailer_process_resubscribe', array($this, 'ajax_process_resubscribe'));

}

public function handle_public_actions() {
if (isset($_GET['action'])) {
switch ($_GET['action']) {
case 'ccspmailer_unsubscribe':
$this->handle_unsubscription();

return;
case 'ccspmailer_manage_preferences':
$this->handle_manage_preferences();

return;
case 'ccspmailer_confirm':
$this->handle_email_confirmation();
break;

case 'ccspmailer_view_email':
$this->handle_view_in_browser();
break;

}
}

if (isset($_GET['ccspmn'])) {
$this->handle_email_open_tracking();
exit;
}

if (isset($_GET['ccspmk'])) {
$this->handle_click_tracking();
exit;
}

if(isset($_GET['ccspsl'])) {
$this->handle_smart_link_tracking();
exit;
}

}

private function handle_email_confirmation() {
$unique_id = isset($_GET['verify']) ? sanitize_text_field($_GET['verify']) : '';
$token = isset($_GET['code']) ? sanitize_text_field($_GET['code']) : '';

if (!$unique_id || !$token) {
;
wp_die(esc_html__('Invalid confirmation link.', 'ccsp-mailer'));
}

$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$transient_key = 'ccspmailer_confirm_' . md5($ip);
if (get_transient($transient_key)) {
;
wp_die(esc_html__('Too many requests. Please wait a few minutes and try again.', 'ccsp-mailer'));
}
set_transient($transient_key, 1, 20);

$database = new CCSP_Mailer_Database();
$subscriber = $database->verify_confirmation_token($unique_id, $token);

if (!$subscriber) {
;
wp_die(esc_html__('Invalid or expired confirmation token.', 'ccsp-mailer'));
}

if ($subscriber->status === 'active') {
$this->show_confirmation_page(true);
return;
}

$database->confirm_subscriber($unique_id);

$database -> log_activity([
'subscriber_id' => $subscriber->id,
'campaign_id' => null,
'actor' => 'Subscriber',
'action' => 'email_confirmed',
'description' => 'Subscriber confirmed their email address',
'metadata' => [
'email' => esc_attr($subscriber->email),
'unique_id' => $unique_id
],
'type' => 'confirmation',
'severity' => 'info'
]);

$email_to = $subscriber->email;
$email_subject =$database-> get_setting_op('double_optin_after_confirmation_email_subject', 'Welcome to our Newsletter!');
$email_preheader = $database->get_setting_op('double_optin_after_confirmation_email_preheader', '');
$email_body = $database->get_setting_op('double_optin_after_confirmation_email_body', 'Thank you for confirming your subscription. We are excited to have you with us!');

$this->send_welcome_email_with_settings_meta($subscriber->id, $email_to, $email_subject, $email_preheader, $email_body);

$database -> log_activity([
'subscriber_id' => $subscriber->id,
'actor' => 'System',
'action' => 'welcome_email_sent',
'description' => 'Welcome email sent to new subscriber',
'metadata' => [
'email' => $subscriber->email,
'subscriber_id' => $subscriber->id,
'timestamp' => current_time('mysql')
],
'type' => 'email',
'severity' => 'info'
]);

$this->show_confirmation_page(false);
}

private function show_confirmation_page($already_subscribed = false) {

$GLOBALS['ccspmailer_confirmation_data'] = array(
'already_subscribed' => (bool) $already_subscribed,
);

$GLOBALS['ccspmailer_use_confirmation_template'] = true;

$GLOBALS['ccspmailer_public_template_type'] = 'confirmation_page';

$template_file = CCSP_MAILER_PUBLIC_DIR . 'temp/confirmation_page.php';

if (!file_exists($template_file) || !is_readable($template_file)) {

get_header();
?>
<div style="max-width:650px;margin:40px auto;text-align:center;">
<h1>
<?php
if ( $already_subscribed ) {
esc_html_e( 'Already Subscribed', 'ccsp-mailer' );
} else {
esc_html_e( 'Subscription Confirmed!', 'ccsp-mailer' );
}
?>
</h1>
<p>
<?php
if ( $already_subscribed ) {
esc_html_e( 'Your email address is already confirmed and subscribed to our mailing list.', 'ccsp-mailer' );
} else {
esc_html_e( 'Thank you for confirming your email address. You are now subscribed to our mailing list and will receive our latest updates.', 'ccsp-mailer' );
}
?>
</p>
<p><a href="<?php echo esc_url( home_url() ); ?>"><?php esc_html_e( 'Return to Website', 'ccsp-mailer' ); ?></a></p>

</div>
<?php
get_footer();
exit;
}

add_filter('template_include', function($template) use ($template_file) {

if (empty($GLOBALS['ccspmailer_use_confirmation_template'])) {
return $template;
}
if (is_admin()) {
return $template;
}

if (file_exists($template_file) && is_readable($template_file)) {
return $template_file;
}
return $template;
}, 99);

return;
}

private function handle_email_open_tracking() {

if (empty($_GET['ccspmn']) || empty($_GET['mid'])) {
;
$this->return_tracking_pixel();
return;
}

try {
$now = current_time('mysql');
$now_timestamp = time();
$ip_address = sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
$user_agent = sanitize_text_field($_SERVER['HTTP_USER_AGENT'] ?? '');

if (!class_exists('CCSP_Mailer_Tracking')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp-tracking.php';
}
$tracking = new CCSP_Mailer_Tracking();

$encoded_mid = sanitize_text_field($_GET['mid']);
$decoded_params = $tracking->decode_tracking_params($encoded_mid);

if (empty($decoded_params)) {
;
$this->return_tracking_pixel();
return;
}

$campaign_id = intval($decoded_params['cid']);
$subscriber_id = intval($decoded_params['sid']);
$variant = $decoded_params['variant'] ?? null;
$rid = $decoded_params['rid'] ?? null;
$rcount = $decoded_params['rcount'] ?? null;
$jid = $decoded_params['jid'] ?? null;
$eid = $decoded_params['eid'] ?? null;
$emid = $decoded_params['emid'] ?? null;
$lid = $decoded_params['lid'] ?? null;

$seq_email_uid = $decoded_params['seq_email_uid'] ?? null;
$seq_id = $decoded_params['seq_id'] ?? null;
$seq_order = $decoded_params['seq_order'] ?? null;

;

$subscriber = $this->database->get_subscriber_by_id($subscriber_id);
if (!$subscriber) {
;

$this->database->log_activity(array(
'campaign_id' => $campaign_id,
'subscriber_id' => $subscriber_id,
'actor' => 'System',
'action' => 'email_open_tracking_failed',
'description' => 'Email open tracked but subscriber not found',
'metadata' => array(
'tracking_type' => 'open',
'event_source' => 'pixel_tracking',
'message_id' => $emid,
'variant' => $variant,
'rid' => $rid,
'rcount' => $rcount,
'jid' => $jid,
'ip_address' => $ip_address,
'reason' => 'subscriber_not_found'
),
'type' => 'email_event',
'severity' => 'warning'
));

$this->return_tracking_pixel();
return;
}

$campaign = $this->database->get_campaign_by_id($campaign_id);
if (!$campaign) {
;

$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'campaign_id' => $campaign_id,
'actor' => 'System',
'action' => 'email_open_tracking_failed',
'description' => 'Email open tracked but campaign not found',
'metadata' => array(
'tracking_type' => 'open',
'variant' => $variant,
'rid' => $rid,
'jid' => $jid,
'ip_address' => $ip_address,
'reason' => 'campaign_not_found'
),
'type' => 'email_event',
'severity' => 'warning'
));

$this->return_tracking_pixel();
return;
}

$cache_key = 'ccspmailer_open_' . md5($campaign_id . '_' . $subscriber_id . '_' . gmdate('Y-m-d'));

if (get_transient($cache_key)) {
;

$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'campaign_id' => $campaign_id,
'actor' => 'System',
'action' => 'email_open_deduplicated',
'description' => 'Email open event deduplicated (already tracked today)',
'metadata' => array(
'tracking_type' => 'open',
'subscriber_email' => esc_attr($subscriber->email),
'variant' => $variant,
'rid' => $rid,
'jid' => $jid,
'ip_address' => $ip_address,
'deduplication_reason' => 'same_day_same_subscriber_same_campaign'
),
'type' => 'email_event',
'severity' => 'info'
));

$this->return_tracking_pixel();
return;
}

$device_context = $this->resolve_device_context($user_agent);
$device_type = $device_context['device_type'];

$geodata = $this->get_geo_details($ip_address);

$this->database->update_analytics_email_event(array(
'campaign_id' => $campaign_id,
'subscriber_id' => $subscriber_id,
'message_id' => $emid ?? null,
'subject_variant' => $variant,
'recurring_run_id' => $rid,
'recurring_run_count' => $rcount ?? null,
'sequence_run_id' => $seq_id ?? null,
'sequence_run_order' => $seq_order ?? null,
'automation_run_id' => $jid,
'event_type' => 'opened',
'event_timestamp' => $now,
'ip_address' => $ip_address,
'user_agent' => $user_agent,

'device_type' => $device_context['device_type'],
'device_brand' => $device_context['device_brand'],
'device_name' => $device_context['device_name'],
'device_model' => $device_context['device_model'],
'browser_name' => $device_context['browser_name'],
'browser_version' => $device_context['browser_version'],
'os_name' => $device_context['os_name'],
'os_version' => $device_context['os_version'],
'device_name' => $device_context['device_name'],
'device_model' => $device_context['device_model'],
'browser_engine' => $device_context['browser_engine'],
'client_type' => $device_context['client_type'],
'cpu_architecture' => $device_context['cpu_architecture'],
'bot_name' => $device_context['bot_name'],
'bot_category' => $device_context['bot_category'],

'country_code' => $geodata['country_code'] ?? null,
'country_name' => $geodata['country_name'] ?? null,
'region_name' => $geodata['region_name'] ?? null,
'city_name' => $geodata['city_name'] ?? null,
'asn_number' => $geodata['asn_number'] ?? null,
'org_name' => $geodata['org_name'] ?? null,
'latitude' => $geodata['latitude'] ?? null,
'longitude' => $geodata['longitude'] ?? null,
'event_data' => wp_json_encode(array(
'tracking_type' => 'pixel_open',
'variant' => $variant,
'recurring_id' => $rid,
'recurring_run_count' => $rcount,
'automation_journey' => $jid,
'email_event_id' => $eid,
'list_id' => $lid,
'sequence_id' => $seq_id,
'sequence_order' => $seq_order,
'http_referer' => sanitize_url($_SERVER['HTTP_REFERER'] ?? ''),
'accept_language' => sanitize_text_field($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '')
))
));

$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'campaign_id' => $campaign_id,
'actor' => 'Subscriber',
'action' => 'email_opened',
'description' => sprintf(
'Email opened from campaign "%s" (ID: %d)%s%s%s',
esc_html($campaign->name ?? 'Unknown'),
$campaign_id,
$variant ? ' [Variant: ' . $variant . ']' : '',
$rid ? ' [Recurring: ' . $rid . ']' : '',
$jid ? ' [Journey: ' . $jid . ']' : '',
$seq_id ? ' [Sequence: ' . $seq_id . ']' : '',
$seq_order ? ' [Sequence Order: ' . $seq_order . ']' : ''
),
'metadata' => array(
'event_source' => 'pixel_tracking',
'tracking_type' => 'open',
'campaign_type' => $campaign->campaign_type ?? 'unknown',
'message_id' => $emid,
'variant' => $variant,
'recurring_id' => $rid,
'recurring_run_count' => $rcount,
'automation_journey' => $jid,
'email_event_id' => $eid,
'list_id' => $lid,
'sequence_id' => $seq_id,
'sequence_order' => $seq_order,
'ip_address' => $ip_address,
'user_agent' => mb_substr($user_agent, 0, 255),
'device_type' => $device_context['device_type'],
'country_code' => $geodata['country_code'] ?? '',
'country_name' => $geodata['country_name'] ?? '',
'city_name' => $geodata['city_name'] ?? '',
'region_name' => $geodata['region_name'] ?? '',
'org_name' => $geodata['org_name'] ?? '',
'http_referer' => sanitize_url($_SERVER['HTTP_REFERER'] ?? ''),
'accept_language' => sanitize_text_field($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''),
'subscriber_email' => esc_attr($subscriber->email),
'subscriber_name' => esc_attr($subscriber->first_name . ' ' . $subscriber->last_name),
'campaign_name' => $campaign->name ?? 'Unknown'
),
'type' => 'email_event',
'severity' => 'info'
));

set_transient($cache_key, 1, 86400);

$this->database->get_wpdb()->query($this->database->get_wpdb()->prepare(
"UPDATE {$this->database->get_wpdb()->prefix}ccspmailer_campaigns
SET open_count = open_count + 1, updated_at = %s
WHERE id = %d",
$now,
$campaign_id
));

$this->database->update_subscriber($subscriber_id, array(
'last_activity_at' => $now,
'last_activity' => 'opened_email_campaign_' . $campaign_id
));

;

} catch (Throwable $e) {
;

$this->database->log_activity(array(
'campaign_id' => $campaign_id ?? null,
'subscriber_id' => $subscriber_id ?? null,
'actor' => 'System',
'action' => 'email_open_tracking_error',
'description' => 'Error occurred while tracking email open',
'metadata' => array(
'error_message' => mb_substr($e->getMessage(), 0, 500),
'error_file' => $e->getFile(),
'error_line' => $e->getLine(),
'ip_address' => sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? ''),
'campaign_id' => $campaign_id ?? null,
'campaign_type' => $campaign->campaign_type ?? 'unknown',
'message_id' => $emid ?? null,
'variant' => $variant ?? null,
'recurring_id' => $rid ?? null,
'recurring_run_count' => $rcount ?? null,
'automation_journey' => $jid ?? null,
'sequence_id' => $seq_id ?? null,
'sequence_order' => $seq_order ?? null,
'subscriber_id' => $subscriber_id ?? null
),
'type' => 'email_event',
'severity' => 'error'
));
}

$this->return_tracking_pixel();
}

private function handle_click_tracking() {

if (empty($_GET['ccspmk']) || empty($_GET['mid'])) {
;
wp_redirect(home_url());
exit;
}

try {
$now = current_time('mysql');
$now_timestamp = time();
$ip_address = sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
$user_agent = sanitize_text_field($_SERVER['HTTP_USER_AGENT'] ?? '');

if (!class_exists('CCSP_Mailer_Tracking')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp-tracking.php';
}
$tracking = new CCSP_Mailer_Tracking();

$encoded_mid = sanitize_text_field($_GET['mid']);
$decoded_params = $tracking->decode_tracking_params($encoded_mid);

if (empty($decoded_params)) {
;
wp_redirect(home_url());
exit;
}

$campaign_id = intval($decoded_params['cid']);
$subscriber_id = intval($decoded_params['sid']);
$target_url = $decoded_params['goto'] ?? '';
$variant = $decoded_params['variant'] ?? null;
$rid = $decoded_params['rid'] ?? null;
$rcount = $decoded_params['rcount'] ?? null;
$jid = $decoded_params['jid'] ?? null;
$eid = $decoded_params['eid'] ?? null;
$emid = $decoded_params['emid'] ?? null;
$lid = $decoded_params['lid'] ?? null;

$seq_id = isset($decoded_params['seq_id']) ? intval($decoded_params['seq_id']) : null;
$seq_order = isset($decoded_params['seq_order']) ? intval($decoded_params['seq_order']) : null;

$smart_link_id = isset($decoded_params['smart_link_id']) ? intval($decoded_params['smart_link_id']) : null;

;
$smart_link_slug = isset($decoded_params['smart_link_slug']) ? sanitize_text_field($decoded_params['smart_link_slug']) : null;
;

;

$subscriber = $this->database->get_subscriber_by_id($subscriber_id);
if (!$subscriber) {
;
wp_redirect(home_url());
exit;
}

$campaign = $this->database->get_campaign_by_id($campaign_id);
if (!$campaign) {
;
wp_redirect(home_url());
exit;
}

if (!empty($smart_link_id) || !empty($smart_link_slug)) {
$this->handle_smartlink_action(
$smart_link_id,
$smart_link_slug,
$subscriber_id,
$campaign_id
);
}

if (empty($target_url) || !filter_var($target_url, FILTER_VALIDATE_URL)) {
;

$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'campaign_id' => $campaign_id,
'actor' => 'System',
'action' => 'link_click_invalid_url',
'description' => 'Link click tracked but URL decoding/validation failed',
'metadata' => array(
'event_source' => 'click_tracking',
'tracking_type' => 'click',
'variant' => $variant,
'target_url' => substr($target_url, 0, 200),
'smart_link_id' => $smart_link_id,
'smart_link_slug' => $smart_link_slug,
'rid' => $rid,
'rcount' => $rcount,
'seq_id' => $seq_id,
'seq_order' => $seq_order,
'jid' => $jid,
'ip_address' => $ip_address,
'user_agent' => mb_substr($user_agent, 0, 255),
'reason' => 'url_validation_failed'
),
'type' => 'email_event',
'severity' => 'warning'
));

wp_redirect(home_url());
exit;
}

$click_cache_key = 'ccspmailer_click_' . md5($campaign_id . '_' . $subscriber_id . '_' . md5($target_url));

if (get_transient($click_cache_key)) {
;

$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'campaign_id' => $campaign_id,
'actor' => 'System',
'action' => 'link_click_deduplicated',
'description' => 'Link click event deduplicated (double-click protection)',
'metadata' => array(
'tracking_type' => 'click',
'variant' => $variant,
'smart_link_id' => $smart_link_id,
'smart_link_slug' => $smart_link_slug,
'rid' => $rid,
'rcount' => $rcount,
'seq_id' => $seq_id,
'seq_order' => $seq_order,
'jid' => $jid,
'target_url' => substr($target_url, 0, 200),
'ip_address' => $ip_address,
'deduplication_reason' => 'double_click_protection'
),
'type' => 'email_event',
'severity' => 'info'
));

wp_redirect(esc_url_raw($target_url));
exit;
}

$device_context = $this->resolve_device_context($user_agent);
$device_type = $device_context['device_type'];

$geodata = $this->get_geo_details($ip_address);

$url_parts = wp_parse_url($target_url);
$clicked_domain = $url_parts['host'] ?? 'unknown';

$this->database->update_analytics_email_event(array(
'campaign_id' => $campaign_id,
'subscriber_id' => $subscriber_id,
'message_id' => $emid,
'subject_variant' => $variant,
'recurring_run_id' => $rid,
'recurring_run_count' => $rcount,
'sequence_run_id' => $seq_id,
'sequence_step' => $seq_order,
'automation_run_id' => $jid,
'event_type' => 'clicked',
'link_url' => esc_url_raw($target_url),
'smart_link_id' => $smart_link_id,
'smart_link_slug' => $smart_link_slug,
'event_timestamp' => $now,
'ip_address' => $ip_address,
'user_agent' => $user_agent,

'device_type' => $device_context['device_type'],
'device_brand' => $device_context['device_brand'],
'device_name' => $device_context['device_name'],
'device_model' => $device_context['device_model'],
'browser_name' => $device_context['browser_name'],
'browser_version' => $device_context['browser_version'],
'os_name' => $device_context['os_name'],
'os_version' => $device_context['os_version'],
'device_name' => $device_context['device_name'],
'device_model' => $device_context['device_model'],
'browser_engine' => $device_context['browser_engine'],
'client_type' => $device_context['client_type'],
'cpu_architecture' => $device_context['cpu_architecture'],
'bot_name' => $device_context['bot_name'],
'bot_category' => $device_context['bot_category'],

'country_code' => $geodata['country_code'] ?? null,
'country_name' => $geodata['country_name'] ?? null,
'region_name' => $geodata['region_name'] ?? null,
'city_name' => $geodata['city_name'] ?? null,
'asn_number' => $geodata['asn_number'] ?? null,
'org_name' => $geodata['org_name'] ?? null,
'latitude' => $geodata['latitude'] ?? null,
'longitude' => $geodata['longitude'] ?? null,
'event_data' => wp_json_encode(array(
'tracking_type' => 'link_click',
'url' => esc_url_raw($target_url),
'url_domain' => $clicked_domain,
'url_path' => $url_parts['path'] ?? '/',
'variant' => $variant,
'recurring_id' => $rid,
'recurring_run_count' => $rcount,
'automation_journey' => $jid,
'sequence_id' => $seq_id,
'sequence_order' => $seq_order,
'email_event_id' => $eid,
'list_id' => $lid,
'smart_link_id' => $smart_link_id,
'http_referer' => sanitize_url($_SERVER['HTTP_REFERER'] ?? ''),
'accept_language' => sanitize_text_field($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '')
))
));

$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'campaign_id' => $campaign_id,
'actor' => 'Subscriber',
'action' => 'link_clicked',
'description' => sprintf(
'Link clicked in campaign "%s" - Domain: %s%s%s%s',
esc_html($campaign->name ?? 'Unknown'),
$clicked_domain,
$variant ? ' [Variant: ' . $variant . ']' : '',
$rid ? ' [Recurring: ' . $rid . ']' : '',
$jid ? ' [Journey: ' . $jid . ']' : ''
),
'metadata' => array(
'event_source' => 'click_tracking',
'tracking_type' => 'click',
'link_url' => esc_url_raw($target_url),
'smart_link_id' => $smart_link_id,
'smart_link_slug' => $smart_link_slug,

'url' => substr($target_url, 0, 255),
'url_domain' => $clicked_domain,
'url_path' => $url_parts['path'] ?? '/',
'url_query' => $url_parts['query'] ?? '',
'campaign_type' => $campaign->campaign_type ?? 'unknown',
'variant' => $variant,
'recurring_id' => $rid,
'recurring_run_count' => $rcount,
'automation_journey' => $jid,
'email_event_id' => $eid,
'message_id' => $emid,
'list_id' => $lid,
'sequence_id' => $seq_id,
'sequence_order' => $seq_order,
'ip_address' => $ip_address,
'user_agent' => mb_substr($user_agent, 0, 255),
'device_type' => $device_context['device_type'],
'device_brand' => $device_context['device_brand'],
'device_name' => $device_context['device_name'],
'device_model' => $device_context['device_model'],
'browser_name' => $device_context['browser_name'],
'browser_version' => $device_context['browser_version'],
'os_name' => $device_context['os_name'],
'os_version' => $device_context['os_version'],
'browser_engine' => $device_context['browser_engine'],
'client_type' => $device_context['client_type'],
'cpu_architecture' => $device_context['cpu_architecture'],
'bot_name' => $device_context['bot_name'],
'bot_category' => $device_context['bot_category'],
'country_code' => $geodata['country_code'] ?? '',
'country_name' => $geodata['country_name'] ?? '',
'city_name' => $geodata['city_name'] ?? '',
'region_name' => $geodata['region_name'] ?? '',
'org_name' => $geodata['org_name'] ?? '',
'http_referer' => sanitize_url($_SERVER['HTTP_REFERER'] ?? ''),
'accept_language' => sanitize_text_field($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''),
'subscriber_email' => esc_attr($subscriber->email),
'subscriber_name' => esc_attr($subscriber->first_name . ' ' . $subscriber->last_name),
'campaign_name' => $campaign->name ?? 'Unknown'
),
'type' => 'email_event',
'severity' => 'info'
));

set_transient($click_cache_key, 1, 5);

$this->database->get_wpdb()->query($this->database->get_wpdb()->prepare(
"UPDATE {$this->database->get_wpdb()->prefix}ccspmailer_campaigns
SET click_count = click_count + 1, updated_at = %s
WHERE id = %d",
$now,
$campaign_id
));

$this->database->update_subscriber($subscriber_id, array(
'last_activity_at' => $now,
'last_activity' => 'clicked_link_campaign_' . $campaign_id
));

;

wp_redirect(
esc_url_raw(
html_entity_decode($target_url, ENT_QUOTES, 'UTF-8')
)
);
exit;

} catch (Throwable $e) {
;

$this->database->log_activity(array(
'campaign_id' => $campaign_id ?? null,
'subscriber_id' => $subscriber_id ?? null,
'actor' => 'System',
'action' => 'link_click_tracking_error',
'description' => 'Error occurred while tracking link click',
'metadata' => array(
'error_message' => mb_substr($e->getMessage(), 0, 500),
'error_file' => $e->getFile(),
'error_line' => $e->getLine(),
'ip_address' => sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? ''),
'campaign_id' => $campaign_id ?? null,
'subscriber_id' => $subscriber_id ?? null
),
'type' => 'email_event',
'severity' => 'error'
));

wp_redirect(home_url());
exit;
}
}

private function handle_smart_link_tracking() {

$smart_link_code = isset($_GET['ccspsl']) ? sanitize_text_field($_GET['ccspsl']) : '';
$campaign_id = isset($_GET['cid']) ? intval($_GET['cid']) : 0;
$subscriber_id = isset($_GET['sid']) ? intval($_GET['sid']) : 0;

if (empty($smart_link_code)) {
;
wp_redirect(home_url());
exit;
}

try {
$now = current_time('mysql');
$ip_address = sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
$user_agent = sanitize_text_field($_SERVER['HTTP_USER_AGENT'] ?? '');

$smart_link = $this->database->get_smartlink_by_code($smart_link_code);

if (!$smart_link) {
;
wp_redirect(home_url());
exit;
}

if (empty($smart_link->target_url) || !filter_var($smart_link->target_url, FILTER_VALIDATE_URL)) {
;

$this->database->log_activity(array(
'subscriber_id' => $subscriber_id ?: null,
'campaign_id' => $campaign_id ?: null,
'actor' => 'System',
'action' => 'smart_link_tracking_invalid_url',
'description' => 'Smart link clicked but target URL is invalid',
'metadata' => array(
'event_source' => 'smart_link_tracking',
'tracking_type' => 'smart_link',
'smart_link_code' => $smart_link_code,
'smart_link_id' => $smart_link->id,
'ip_address' => $ip_address,
'user_agent' => $user_agent
),
'type' => 'email_event',
'severity' => 'warning'
));

wp_redirect(home_url());
exit;
}

if ($subscriber_id > 0) {
$subscriber = $this->database->get_subscriber_by_id($subscriber_id);
if (!$subscriber) {
;
$subscriber = null;
}
} else {
$subscriber = null;
}

if ($campaign_id > 0) {
$campaign = $this->database->get_campaign_by_id($campaign_id);
if (!$campaign) {
;
$campaign = null;
}
} else {
$campaign = null;
}

$device_context = $this->resolve_device_context($user_agent);
$device_type = $device_context['device_type'];

$geodata = $this->get_geo_details($ip_address);

$url_parts = wp_parse_url($smart_link->target_url);
$target_domain = $url_parts['host'] ?? 'unknown';

$this->database->increment_smartlink_clicks($smart_link->id);

if ($subscriber_id > 0 && $campaign_id > 0) {
$this->database->update_analytics_email_event(array(
'campaign_id' => $campaign_id,
'subscriber_id' => $subscriber_id,
'event_type' => 'clicked',
'event_timestamp' => $now,
'ip_address' => $ip_address,
'user_agent' => $user_agent,

'device_type' => $device_context['device_type'],
'device_brand' => $device_context['device_brand'],
'device_name' => $device_context['device_name'],
'device_model' => $device_context['device_model'],
'browser_name' => $device_context['browser_name'],
'browser_version' => $device_context['browser_version'],
'os_name' => $device_context['os_name'],
'os_version' => $device_context['os_version'],
'device_name' => $device_context['device_name'],
'device_model' => $device_context['device_model'],
'browser_engine' => $device_context['browser_engine'],
'client_type' => $device_context['client_type'],
'cpu_architecture' => $device_context['cpu_architecture'],
'bot_name' => $device_context['bot_name'],
'bot_category' => $device_context['bot_category'],

'country_code' => $geodata['country_code'] ?? null,
'country_name' => $geodata['country_name'] ?? null,
'region_name' => $geodata['region_name'] ?? null,
'city_name' => $geodata['city_name'] ?? null,
'asn_number' => $geodata['asn_number'] ?? null,
'org_name' => $geodata['org_name'] ?? null,
'latitude' => $geodata['latitude'] ?? null,
'longitude' => $geodata['longitude'] ?? null,
'event_data' => wp_json_encode(array(
'tracking_type' => 'smart_link_click',
'smart_link_code' => $smart_link_code,
'smart_link_id' => $smart_link->id,
'smart_link_title' => esc_attr($smart_link->title ?? ''),
'url' => esc_url_raw($smart_link->target_url),
'url_domain' => $target_domain,
'url_path' => $url_parts['path'] ?? '/',
'http_referer' => sanitize_url($_SERVER['HTTP_REFERER'] ?? ''),
'accept_language' => sanitize_text_field($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '')
))
));
}

$this->database->log_activity(array(
'subscriber_id' => $subscriber_id ?: null,
'campaign_id' => $campaign_id ?: null,
'actor' => 'Subscriber',
'action' => 'smart_link_clicked',
'description' => sprintf(
'Smart link "%s" clicked - Target: %s',
esc_html($smart_link->title ?? 'Unnamed'),
substr($smart_link->target_url, 0, 100)
),
'metadata' => array(
'event_source' => 'smart_link_tracking',
'tracking_type' => 'smart_link',
'smart_link_id' => $smart_link->id,
'smart_link_code' => $smart_link_code,
'smart_link_title' => esc_attr($smart_link->title ?? ''),
'target_url' => esc_url_raw($smart_link->target_url),
'target_domain' => $target_domain,
'target_path' => $url_parts['path'] ?? '/',
'target_query' => $url_parts['query'] ?? '',
'ip_address' => $ip_address,
'user_agent' => $user_agent,
'device_type' => $device_context['device_type'],
'device_brand' => $device_context['device_brand'],
'device_name' => $device_context['device_name'],
'device_model' => $device_context['device_model'],
'browser_name' => $device_context['browser_name'],
'browser_version' => $device_context['browser_version'],
'os_name' => $device_context['os_name'],
'os_version' => $device_context['os_version'],
'browser_engine' => $device_context['browser_engine'],
'client_type' => $device_context['client_type'],
'cpu_architecture' => $device_context['cpu_architecture'],
'bot_name' => $device_context['bot_name'],
'bot_category' => $device_context['bot_category'],
'country_code' => $geodata['country_code'] ?? '',
'country_name' => $geodata['country_name'] ?? '',
'city_name' => $geodata['city_name'] ?? '',
'region_name' => $geodata['region_name'] ?? '',
'org_name' => $geodata['org_name'] ?? '',
'http_referer' => sanitize_url($_SERVER['HTTP_REFERER'] ?? ''),
'accept_language' => sanitize_text_field($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''),
'subscriber_email' => $subscriber ? esc_attr($subscriber->email) : 'unknown',
'campaign_name' => $campaign ? $campaign->name ?? 'Unknown' : 'direct',
'campaign_type' => $campaign ? $campaign->campaign_type ?? 'unknown' : 'direct'
),
'type' => 'email_event',
'severity' => 'info'
));

$this->update_smartlink_url_metadata($smart_link->id, array(
'device_type' => $device_context['device_type'],
'country_code' => $geodata['country_code'] ?? '',
'city_name' => $geodata['city_name'] ?? '',
'ip_address' => $ip_address,
'timestamp' => $now
));

;

wp_redirect(esc_url_raw($smart_link->target_url));
exit;

} catch (Throwable $e) {
;

$this->database->log_activity(array(
'campaign_id' => $campaign_id ?? null,
'subscriber_id' => $subscriber_id ?? null,
'actor' => 'System',
'action' => 'smart_link_tracking_error',
'description' => 'Error occurred while tracking smart link click',
'metadata' => array(
'error_message' => $e->getMessage(),
'error_file' => $e->getFile(),
'error_line' => $e->getLine(),
'error_trace' => substr($e->getTraceAsString(), 0, 500),
'ip_address' => sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? ''),
'smart_link_code' => $smart_link_code ?? '',
'campaign_id' => $campaign_id,
'subscriber_id' => $subscriber_id
),
'type' => 'email_event',
'severity' => 'error'
));

wp_redirect(home_url());
exit;
}
}

private function update_smartlink_url_metadata($smart_link_id, $click_data = array()) {
if (!$smart_link_id || empty($click_data)) {
return false;
}

try {
$smart_link = $this->database->get_smartlink_by_id($smart_link_id);
if (!$smart_link) {
return false;
}

$url_meta = !empty($smart_link->url_meta) ? json_decode($smart_link->url_meta, true) : array();
if (!is_array($url_meta)) {
$url_meta = array();
}

if (!isset($url_meta['devices'])) {
$url_meta['devices'] = array();
}
if (!isset($url_meta['locations'])) {
$url_meta['locations'] = array();
}
if (!isset($url_meta['total_clicks'])) {
$url_meta['total_clicks'] = 0;
}

$device = $click_data['device_type'] ?? 'unknown';
if (!isset($url_meta['devices'][$device])) {
$url_meta['devices'][$device] = 0;
}
$url_meta['devices'][$device]++;

if (!empty($click_data['country_code']) || !empty($click_data['city_name'])) {
$location_key = ($click_data['country_code'] ?? 'unknown') . '_' . ($click_data['city_name'] ?? 'unknown');
if (!isset($url_meta['locations'][$location_key])) {
$url_meta['locations'][$location_key] = array(
'country_code' => $click_data['country_code'] ?? '',
'city_name' => $click_data['city_name'] ?? '',
'count' => 0
);
}
$url_meta['locations'][$location_key]['count']++;
}

$url_meta['total_clicks']++;

$url_meta['last_click_at'] = $click_data['timestamp'] ?? current_time('mysql');

$this->database->get_wpdb()->update(
$this->database->get_wpdb()->prefix . 'ccspmailer_smartlinks',
array('url_meta' => wp_json_encode($url_meta)),
array('id' => $smart_link_id),
array('%s'),
array('%d')
);

return true;

} catch (Throwable $e) {
;
return false;
}
}

private function resolve_device_context($user_agent) {
$context = array(
'device_type' => 'unknown',
'device_brand' => '',
'device_name' => '',
'device_model' => '',
'browser_name' => '',
'browser_version' => '',
'browser_engine' => '',
'os_name' => '',
'os_version' => '',
'client_type' => '',
'cpu_architecture' => '',
'bot_name' => '',
'bot_category' => '',
);

if (empty($user_agent)) {
return $context;
}

$fallback_type = $this->detect_device_type_fallback($user_agent);
$context['device_type'] = $fallback_type;

if (!class_exists('CCSP_Mailer_Device_Detector')) {
return $context;
}

try {
$payload = CCSP_Mailer_Device_Detector::resolve_device_data($user_agent);

if (!is_array($payload)) {
return $context;
}

$device_type = isset($payload['device_type']) ? strtolower((string) $payload['device_type']) : '';
if (in_array($device_type, array('desktop', 'mobile', 'tablet', 'bot', 'unknown'), true)) {
$context['device_type'] = $device_type;
}

$context['device_brand'] = isset($payload['device_brand']) ? sanitize_text_field((string) $payload['device_brand']) : '';
$context['device_name'] = isset($payload['device_name']) ? sanitize_text_field((string) $payload['device_name']) : '';
$context['device_model'] = isset($payload['device_model']) ? sanitize_text_field((string) $payload['device_model']) : '';
$context['browser_name'] = isset($payload['browser_name']) ? sanitize_text_field((string) $payload['browser_name']) : '';
$context['browser_version'] = isset($payload['browser_version']) ? sanitize_text_field((string) $payload['browser_version']) : '';
$context['browser_engine'] = isset($payload['browser_engine']) ? sanitize_text_field((string) $payload['browser_engine']) : '';
$context['os_name'] = isset($payload['os_name']) ? sanitize_text_field((string) $payload['os_name']) : '';
$context['os_version'] = isset($payload['os_version']) ? sanitize_text_field((string) $payload['os_version']) : '';
$context['client_type'] = isset($payload['client_type']) ? sanitize_text_field((string) $payload['client_type']) : '';
$context['cpu_architecture'] = isset($payload['cpu_architecture']) ? sanitize_text_field((string) $payload['cpu_architecture']) : '';
$context['bot_name'] = isset($payload['bot_name']) ? sanitize_text_field((string) $payload['bot_name']) : '';
$context['bot_category'] = isset($payload['bot_category']) ? sanitize_text_field((string) $payload['bot_category']) : '';

return $context;
} catch (Throwable $e) {
;
return $context;
}
}

private function detect_device_type($user_agent) {
$device_context = $this->resolve_device_context($user_agent);
return isset($device_context['device_type']) ? $device_context['device_type'] : 'unknown';
}

private function detect_device_type_fallback($user_agent) {
if (empty($user_agent)) {
return 'unknown';
}

$user_agent = strtolower($user_agent);

if (preg_match('/(bot|crawler|spider|crawling|googlebot|bingbot|yandex|yahoo|ua-parse)/i', $user_agent)) {
return 'bot';
}

if (preg_match('/(mobile|android|iphone|ipod|blackberry|iemobile|opera mini|windows phone)/i', $user_agent)) {
return 'mobile';
}

if (preg_match('/(ipad|tablet|kindle|playbook)/i', $user_agent)) {
return 'tablet';
}

return 'desktop';
}

public function get_geo_details($ip_address) {

static $cache = [];

$default = array(
'ip' => $ip_address,
'country_code' => '',
'country_name' => '',
'city_name' => '',
'region_name' => '',
'asn_number' => '',
'org_name' => '',
'latitude' => null,
'longitude' => null,
);

$ip_address = trim($ip_address ?? '');

if (
empty($ip_address) ||
!filter_var($ip_address, FILTER_VALIDATE_IP) ||
filter_var($ip_address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false
) {

if (!empty($ip_address)) {
;
}
return $default;
}

if (isset($cache[$ip_address])) {
;
return $cache[$ip_address];
}

try {

if (class_exists('CCSP_Mailer_GeoIP_Resolver')) {

try {

$geo_data = CCSP_Mailer_GeoIP_Resolver::resolve_geoip_data($ip_address);

if (is_array($geo_data) && !empty($geo_data['country'])) {

$result = array(
'ip' => $ip_address,
'country_code' => $geo_data['country'] ?? '',
'country_name' => $geo_data['country_name'] ?? '',
'city_name' => $geo_data['city'] ?? '',
'region_name' => $geo_data['region'] ?? '',
'asn_number' => $geo_data['asn'] ?? '',
'org_name' => $geo_data['org'] ?? '',
'latitude' => $geo_data['latitude'] ?? null,
'longitude' => $geo_data['longitude'] ?? null,
);

;

return $cache[$ip_address] = $result;
}

} catch (Throwable $e) {
;

}
}

if (
class_exists('CCSP_COCI_Database') &&
method_exists('CCSP_COCI_Database', 'ccsp_coci_resolve_geoip_data')
) {

try {

$external_geo = CCSP_COCI_Database::ccsp_coci_resolve_geoip_data($ip_address);

if (is_array($external_geo)) {

$result = array(
'ip' => $ip_address,
'country_code' => $external_geo['country'] ?? '',
'country_name' => $external_geo['country_name'] ?? '',
'city_name' => $external_geo['city'] ?? '',
'region_name' => $external_geo['region'] ?? '',
'asn_number' => $external_geo['asn'] ?? '',
'org_name' => $external_geo['org'] ?? '',
'latitude' => $external_geo['latitude'] ?? null,
'longitude' => $external_geo['longitude'] ?? null,
);

;

return $cache[$ip_address] = $result;
}

} catch (Throwable $e) {
;

}
}

;

} catch (Throwable $e) {

;
}

;
return $cache[$ip_address] = $default;
}

private function return_tracking_pixel() {
header('Content-Type: image/gif');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
header('Content-Length: 35');

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
echo base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
exit;
}

public function add_tracking_pixel() {

}

public function handle_unsubscription() {
$uid = isset($_GET['uid']) ? sanitize_text_field($_GET['uid']) : '';
$token = isset($_GET['token']) ? sanitize_text_field($_GET['token']) : '';

if (!$uid || !$token) {
wp_die(esc_html__('Invalid unsubscribe link.', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$subscriber = $database->get_subscriber_by_unique_id($uid);

if (!$subscriber) {
wp_die(esc_html__('Subscriber not found.', 'ccsp-mailer'));
}

if (empty($subscriber->unsubscribe_token) || !hash_equals($subscriber->unsubscribe_token, $token)) {
wp_die(esc_html__('Invalid unsubscribe token.', 'ccsp-mailer'));
}

$unsubscribe_type = 'detailed';
if (isset($_GET['type']) && sanitize_text_field($_GET['type']) === 'instant') {
$unsubscribe_type = 'instant';
}

$this->show_unsubscribe_page_new($subscriber, $unsubscribe_type);
}

private function show_unsubscribe_page($already_unsubscribed = false) {

$GLOBALS['ccspmailer_unsubscribe_data'] = array(
'already_unsubscribed' => (bool) $already_unsubscribed,
);

$GLOBALS['ccspmailer_use_unsubscribe_template'] = true;

$GLOBALS['ccspmailer_public_template_type'] = 'unsubscribe_page';

$template_file = CCSP_MAILER_PUBLIC_DIR . 'temp/unsubscribe_page.php';

if (!file_exists($template_file) || !is_readable($template_file)) {

get_header();
?>
<div style="max-width:600px;margin:80px auto;padding:30px;border-radius:12px;text-align:center;background-color:rgba(220,53,69,0.1);border:1px solid rgba(220,53,69,0.3);">
<?php if ( $already_unsubscribed ) : ?>
<h1><?php esc_html_e( 'Already Unsubscribed', 'ccsp-mailer' ); ?></h1>
<p><?php esc_html_e( 'You have already been unsubscribed from our mailing list.', 'ccsp-mailer' ); ?></p>
<?php else : ?>
<h1><?php esc_html_e( 'Successfully Unsubscribed', 'ccsp-mailer' ); ?></h1>
<p><?php esc_html_e( 'You have been successfully unsubscribed from our mailing list.', 'ccsp-mailer' ); ?></p>
<?php endif; ?>
<p><a href="<?php echo esc_url( home_url() ); ?>"><?php esc_html_e( 'Return to website', 'ccsp-mailer' ); ?></a></p>
</div>

<?php
get_footer();
exit;
}

add_filter('template_include', function($template) use ($template_file) {
if (empty($GLOBALS['ccspmailer_use_unsubscribe_template'])) {
return $template;
}
if (is_admin()) {
return $template;
}
if (file_exists($template_file) && is_readable($template_file)) {
return $template_file;
}
return $template;
}, 99);

return;
}

private function show_unsubscribe_page_new($subscriber, $unsubscribe_type = 'detailed') {
$unsubscribe_type = sanitize_text_field($unsubscribe_type);
if ($unsubscribe_type !== 'instant') {
$unsubscribe_type = 'detailed';
}

if ($unsubscribe_type === 'instant') {
if ($subscriber->status === 'unsubscribed') {
$this->show_unsubscribe_page(true);
return;
}

$this->perform_instant_unsubscribe_new(
$subscriber,
'unsubscribe_link_click',
__('Unsubscribed via instant link', 'ccsp-mailer')
);

$this->show_unsubscribe_page(false);
return;
}

$masked_email = $this->mask_email_for_display($subscriber->email);

$support_links = $this->get_support_and_privacy_links();

$GLOBALS['ccspmailer_unsubscribe_data'] = array(
'masked_email' => $masked_email,
'uid' => $subscriber->unique_id,
'token' => $subscriber->unsubscribe_token,
'already_unsubscribed' => $this->get_already_unsubscribed_status($subscriber),
'pref_nonce' => wp_create_nonce('ccspmailer_unsub_action'),
'manage_preferences_link' => esc_url_raw(
add_query_arg(
array(
'action' => 'ccspmailer_manage_preferences',
'uid' => $subscriber->unique_id,
'token' => $subscriber->manage_preferences_token,
),
home_url('/')
)
),
'privacy_policy_link' => $support_links['privacy_policy_link'] ,
'contact_support_link' => $support_links['contact_support_link'] ,
'selected_action' => $this->get_saved_unsubscribe_action_new($subscriber),
'pause_duration' => $this->get_saved_pause_duration_new($subscriber),
'reduce_frequency' => $this->get_saved_reduce_frequency_new($subscriber),
'reason' => sanitize_text_field($subscriber->subscriber_unsubscribe_reason ?? ''),
'other_reason' => sanitize_textarea_field($subscriber->subscriber_unsubscribe_additional_feedback ?? ''),
'feedback' => sanitize_textarea_field($subscriber->subscriber_unsubscribe_additional_feedback ?? ''),
);

$GLOBALS['ccspmailer_use_unsubscribe_template'] = true;

$GLOBALS['ccspmailer_public_template_type'] = 'unsubscribe_page_detailed';

$template_file = CCSP_MAILER_PUBLIC_DIR . 'temp/unsubscribe_page_detailed.php';

add_filter('template_include', function($template) use ($template_file) {
if (empty($GLOBALS['ccspmailer_use_unsubscribe_template'])) {
return $template;
}
if (is_admin()) {
return $template;
}
if (file_exists($template_file) && is_readable($template_file)) {
return $template_file;
}
return $template;
}, 99);
}

private function mask_email_for_display($email) {
$email = sanitize_email($email);
if (!is_email($email)) {
return '';
}
list($local, $domain) = explode('@', $email);
$local_length = strlen($local);
if ($local_length <= 2) {
$masked_local = str_repeat('*', $local_length);
} else {
$masked_local = substr($local, 0, 1) . str_repeat('*', $local_length - 2) . substr($local, -1);
}
return $masked_local . '@' . $domain;
}

private function get_already_unsubscribed_status($subscriber) {
$status = isset($subscriber->status)
? strtolower(trim((string) $subscriber->status))
: '';

return in_array($status, array('unsubscribed', 'admin_unsubscribed'), true);
}

private function get_support_and_privacy_links() {
$database = $this->database ?? new CCSP_Mailer_Database();
$settings = $database->get_settings_op(array('business_privacy_policy_url', 'business_support_contact_url'));

$privacy = '';
if (!empty($settings['business_privacy_policy_url'])) {
$privacy = esc_url_raw($settings['business_privacy_policy_url']);
} else {
$privacy = esc_url_raw(home_url('/privacy-policy'));
}

$support = '';
if (!empty($settings['business_support_contact_url'])) {
$support = esc_url_raw($settings['business_support_contact_url']);
} else {
$support = esc_url_raw(home_url('/#'));
}

return array(
'privacy_policy_link' => $privacy,
'contact_support_link' => $support,
);
}

private function perform_instant_unsubscribe_new($subscriber, $source, $description = '') {
$database = new CCSP_Mailer_Database();

$update_data = array(
'status' => 'unsubscribed',
'unsubscribed_at' => current_time('mysql'),
'subscriber_pause_status' => 0,
'subscriber_pause_reason' => '',
'subscriber_resume_datetime' => '',
'subscriber_frequency_setting' => 'never',
'subscriber_unsubscribe_action' => 'everything',
'subscriber_unsubscribe_reason' => $source,
'subscriber_unsubscribe_additional_feedback' => $description,
);

$database->update_subscriber($subscriber->id, $update_data);

$database->log_activity(array(
'subscriber_id' => $subscriber->id,
'actor' => 'Subscriber',
'action' => 'unsubscribed',
'description' => $description,
'metadata' => array(
'source' => $source,
'subscriber_email' => esc_attr($subscriber->email),
'ip_address' => sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? ''),
'user_agent' => sanitize_text_field($_SERVER['HTTP_USER_AGENT'] ?? ''),
),
'type' => 'subscription_change',
'severity' => 'info',
));
}

private function get_saved_unsubscribe_action_new($subscriber) {

if (!empty($subscriber->subscriber_unsubscribe_action)
&& in_array($subscriber->subscriber_unsubscribe_action, array('pause','reduce','marketing','everything'), true)
) {
return $subscriber->subscriber_unsubscribe_action;
}

if (!empty($subscriber->subscriber_pause_status) && intval($subscriber->subscriber_pause_status) === 1) {
return 'pause';
}
if (!empty($subscriber->subscriber_frequency_setting)
&& in_array($subscriber->subscriber_frequency_setting, array('weekly','biweekly','monthly'), true)
) {
return 'reduce';
}
if (!empty($subscriber->subscriber_frequency_setting)
&& $subscriber->subscriber_frequency_setting === 'marketing'
) {
return 'marketing';
}
return 'pause';

}

private function get_saved_pause_duration_new($subscriber) {
if (!empty($subscriber->subscriber_resume_datetime)) {
try {
$resume = new DateTime($subscriber->subscriber_resume_datetime, wp_timezone());
$now = new DateTime('now', wp_timezone());
$months = max(1, (int) round((($resume->format('Y') - $now->format('Y')) * 12 + ($resume->format('n') - $now->format('n')))));
return in_array($months, array(1,3,6), true) ? $months : 1;
} catch (Exception $e) {
return 1;
}
}
return 1;
}

private function get_saved_reduce_frequency_new($subscriber) {
if (!empty($subscriber->subscriber_frequency_setting)
&& in_array($subscriber->subscriber_frequency_setting, array('weekly','biweekly','monthly'), true)
) {
return $subscriber->subscriber_frequency_setting;
}
return 'weekly';
}

public function ajax_process_unsubscribe_new() {
$uid = isset($_POST['ccspmailer_uid']) ? sanitize_text_field($_POST['ccspmailer_uid']) : '';
$token = isset($_POST['ccspmailer_token']) ? sanitize_text_field($_POST['ccspmailer_token']) : '';

$nonce = isset($_POST['ccspmailer_nonce']) && is_string($_POST['ccspmailer_nonce'])
? sanitize_text_field(wp_unslash($_POST['ccspmailer_nonce']))
: '';

$honeypot = isset($_POST['ccspmailer_hp_website']) ? sanitize_text_field($_POST['ccspmailer_hp_website']) : '';
$loaded_at = isset($_POST['ccspmailer_form_loaded_at']) ? intval($_POST['ccspmailer_form_loaded_at']) : 0;

if (!$uid || !$token) {
wp_send_json_error(array('message' => __('Invalid request.', 'ccsp-mailer')), 400);
return;
}

if ($honeypot) {
wp_send_json_error(array('message' => __('Spam detected.', 'ccsp-mailer')), 400);
return;
}

if ($loaded_at && (time() - $loaded_at) < 3) {
wp_send_json_error(array('message' => __('Please take a moment to review your selection.', 'ccsp-mailer')), 400);
return;
}

if (empty($nonce) || !wp_verify_nonce($nonce, 'ccspmailer_unsub_action')) {
wp_send_json_error(array('message' => __('Invalid request token.', 'ccsp-mailer')), 403);
return;
}

$database = new CCSP_Mailer_Database();
$subscriber = $database->get_wpdb()->get_row(
$database->get_wpdb()->prepare(
"SELECT * FROM {$database->get_wpdb()->prefix}ccspmailer_subscribers WHERE unique_id = %s",
$uid
)
);

if (!$subscriber) {
wp_send_json_error(array('message' => __('Subscriber not found.', 'ccsp-mailer')), 404);
return;
}

if (empty($subscriber->unsubscribe_token) || !hash_equals($subscriber->unsubscribe_token, $token)) {
wp_send_json_error(array('message' => __('Invalid token.', 'ccsp-mailer')), 403);
return;
}

if ($this->get_already_unsubscribed_status($subscriber)) {
wp_send_json_error(
array('message' => __('You are already unsubscribed.', 'ccsp-mailer')),
409
);
return;
}

$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$transient_key = 'ccspmailer_unsub_ajax_' . md5($ip . $uid);
if (get_transient($transient_key)) {
wp_send_json_error(array('message' => __('Too many requests. Please wait a few seconds and try again.', 'ccsp-mailer')), 429);
return;
}
set_transient($transient_key, 1, 15);

$action = isset($_POST['ccspmailer_unsub_action']) ? sanitize_text_field($_POST['ccspmailer_unsub_action']) : '';
$allowed_actions = array('pause', 'reduce', 'marketing', 'everything');
if (!in_array($action, $allowed_actions, true)) {
wp_send_json_error(array('message' => __('Invalid unsubscribe action.', 'ccsp-mailer')), 400);
return;
}

$reason = isset($_POST['ccspmailer_reason']) ? sanitize_text_field($_POST['ccspmailer_reason']) : '';
$allowed_reasons = array(
'too_many', 'another_product', 'not_relevant',
'taking_break', 'already_purchased', 'privacy_concerns',
'signed_accidentally', 'other'
);
if (!in_array($reason, $allowed_reasons, true)) {
$reason = '';
}

$other_reason = '';
if ($reason === 'other' && !empty($_POST['ccspmailer_other_reason'])) {
$other_reason = sanitize_textarea_field($_POST['ccspmailer_other_reason']);
}

$feedback = isset($_POST['ccspmailer_feedback']) ? sanitize_textarea_field($_POST['ccspmailer_feedback']) : '';
$confirm_check = isset($_POST['ccspmailer_confirm_check']) && sanitize_text_field($_POST['ccspmailer_confirm_check']) === '1';
if (!$confirm_check) {
wp_send_json_error(array('message' => __('Please confirm your selection before submitting.', 'ccsp-mailer')), 400);
return;
}

$reason_to_save = $reason;
if ($reason === 'other' && !empty($other_reason)) {
$reason_to_save = $other_reason;
}

$input = array(
'reason' => $reason_to_save,
'other_reason' => $other_reason,
'feedback' => $feedback,
'pause_duration' => isset($_POST['ccspmailer_pause_duration']) ? intval($_POST['ccspmailer_pause_duration']) : 0,
'reduce_frequency' => isset($_POST['ccspmailer_reduce_frequency']) ? sanitize_text_field($_POST['ccspmailer_reduce_frequency']) : '',
'source' => 'unsubscribe_detailed_page',
);

$result = $this->process_unsubscribe_action_new($subscriber, $action, $input);

if ($result === false) {
wp_send_json_error(array('message' => __('Unable to process your request at this time.', 'ccsp-mailer')), 500);
return;
}

wp_send_json_success(array('message' => __('Your request has been processed successfully.', 'ccsp-mailer')));
}

private function process_unsubscribe_action_new($subscriber, $action, $input = array()) {
switch ($action) {
case 'pause':
return $this->apply_unsubscribe_pause_new($subscriber, $input);
case 'reduce':
return $this->apply_unsubscribe_reduce_new($subscriber, $input);
case 'marketing':
return $this->apply_unsubscribe_marketing_new($subscriber, $input);
case 'everything':
return $this->apply_unsubscribe_everything_new($subscriber, $input);
}
return false;
}

private function apply_unsubscribe_pause_new($subscriber, $input) {
$allowed_durations = array(1, 3, 6);
$duration = in_array(intval($input['pause_duration'] ?? 0), $allowed_durations, true)
? intval($input['pause_duration'])
: 1;

$resume_datetime = $this->build_unsubscribe_resume_datetime_new($duration);

$update_data = array(
'status' => 'paused',
'subscriber_pause_status' => 1,
'subscriber_pause_reason' => $input['reason'] ?: 'pause_emails',
'subscriber_resume_datetime' => $resume_datetime,
'subscriber_frequency_setting' => 'paused',
'subscriber_unsubscribe_action' => 'pause',
'subscriber_unsubscribe_reason' => $input['reason'] ?: 'pause_emails',
'subscriber_unsubscribe_additional_feedback' => $input['other_reason'] ? $input['other_reason'] : $input['feedback'],
);

return $this->save_unsubscribe_action_new($subscriber, $update_data, $input);
}

private function apply_unsubscribe_reduce_new($subscriber, $input) {
$allowed_frequencies = array('weekly', 'biweekly', 'monthly');
$frequency = in_array($input['reduce_frequency'], $allowed_frequencies, true)
? $input['reduce_frequency']
: 'weekly';

$update_data = array(
'status' => 'active',
'subscriber_pause_status' => 0,
'subscriber_pause_reason' => '',
'subscriber_resume_datetime' => '',
'subscriber_frequency_setting' => $frequency,
'subscriber_unsubscribe_action' => 'reduce',
'subscriber_unsubscribe_reason' => $input['reason'] ?: 'reduce_frequency',
'subscriber_unsubscribe_additional_feedback' => $input['other_reason'] ? $input['other_reason'] : $input['feedback'],
);

return $this->save_unsubscribe_action_new($subscriber, $update_data, $input);
}

private function apply_unsubscribe_marketing_new($subscriber, $input) {
$allowed_frequencies = array('weekly', 'biweekly', 'monthly');
$frequency = in_array($input['reduce_frequency'], $allowed_frequencies, true)
? $input['reduce_frequency']
: 'weekly';

;
;

$current_preferences_categories = json_decode($subscriber->subscriber_preference_categories, true);
$current_preferences_topics = json_decode($subscriber->subscriber_interest_topics, true);

if (is_array($current_preferences_categories)) {
$current_preferences_categories = array_values(array_filter(
$current_preferences_categories,
static function ($category) {
return strtolower(trim($category)) !== 'marketing';
}
));
}

if (is_array($current_preferences_topics)) {
$current_preferences_topics = array_values(array_filter(
$current_preferences_topics,
static function ($topic) {
return strtolower(trim($topic)) !== 'marketing';
}
));
}

$current_product_categories = json_decode($subscriber->subscriber_product_categories, true);

$preferences = json_decode($subscriber->preferences, true);

if (is_array($preferences)) {

if (!empty($preferences['ccspmailer_email_categories']) && is_array($preferences['ccspmailer_email_categories'])) {
$preferences['ccspmailer_email_categories'] = array_values(array_filter(
$preferences['ccspmailer_email_categories'],
static function ($category) {
return strtolower(trim($category)) !== 'marketing';
}
));
}

if (!empty($preferences['ccspmailer_topics_of_interest']) && is_array($preferences['ccspmailer_topics_of_interest'])) {
$preferences['ccspmailer_topics_of_interest'] = array_values(array_filter(
$preferences['ccspmailer_topics_of_interest'],
static function ($topic) {
return strtolower(trim($topic)) !== 'marketing';
}
));
}

$preferences['ccspmailer_product_interests'] = [];

$preferences = wp_json_encode($preferences);
}

$update_data = array(
'status' => 'active',
'subscriber_pause_status' => 0,
'subscriber_pause_reason' => '',
'subscriber_resume_datetime' => '',
'subscriber_frequency_setting' => $frequency,
'preferences' => $preferences,
'subscriber_preference_categories' => json_encode($current_preferences_categories),
'subscriber_interest_topics' => json_encode($current_preferences_topics),
'subscriber_product_interests' => json_encode([]),
'subscriber_unsubscribe_action' => 'marketing',
'subscriber_unsubscribe_reason' => $input['reason'] ?: 'marketing_unsubscribed',
'subscriber_unsubscribe_additional_feedback' => $input['other_reason'] ? $input['other_reason'] : $input['feedback'],
);

return $this->save_unsubscribe_action_new($subscriber, $update_data, $input);
}

private function apply_unsubscribe_everything_new($subscriber, $input) {
$update_data = array(
'status' => 'unsubscribed',
'ubsubscribed_at' => current_time('mysql'),
'subscriber_pause_status' => 0,
'subscriber_pause_reason' => $input['reason'] ?: 'unsubscribe_everything',
'subscriber_resume_datetime' => '',
'subscriber_frequency_setting' => 'never',
'subscriber_unsubscribe_action' => 'everything',
'subscriber_unsubscribe_reason' => $input['reason'] ?: 'unsubscribe_everything',
'subscriber_unsubscribe_additional_feedback' => $input['other_reason'] ? $input['other_reason'] : $input['feedback'],
);

return $this->save_unsubscribe_action_new($subscriber, $update_data, $input);
}

private function build_unsubscribe_resume_datetime_new($months) {
$tz = function_exists('wp_timezone') ? wp_timezone() : new DateTimeZone(date_default_timezone_get());
$dt = new DateTime('now', $tz);
$dt->modify('+' . intval($months) . ' months');
return $dt->format('Y-m-d H:i:s');
}

private function save_unsubscribe_action_new($subscriber, $update_data, $input = array()) {
$database = new CCSP_Mailer_Database();
$updated = $database->update_subscriber($subscriber->id, $update_data);

if ($updated === false) {
return false;
}

$database->log_activity(array(
'subscriber_id' => $subscriber->id,
'actor' => 'Subscriber',
'action' => 'unsubscribe_action',
'description' => sprintf('Unsubscribe action: %s', $input['source'] ?? 'detailed_unsubscribe'),
'metadata' => array(
'action' => $input['source'] ?? 'detailed_unsubscribe',
'unsubscribe_type' => $input['reason'] ?? '',
'pause_duration' => $input['pause_duration'] ?? '',
'reduce_frequency' => $input['reduce_frequency'] ?? '',
'reason' => $input['reason'] ?? '',
'other_reason' => $input['other_reason'] ?? '',
'feedback' => $input['feedback'] ?? '',
'ip_address' => sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? ''),
'user_agent' => sanitize_text_field($_SERVER['HTTP_USER_AGENT'] ?? ''),
),
'type' => 'subscription_change',
'severity' => 'info',
));

$this->log_unsubscribe_analytics_new($subscriber, $update_data, $input);

return true;
}

private function log_unsubscribe_analytics_new($subscriber, $update_data, $input = array()) {
try {
if (empty($subscriber) || empty($subscriber->id)) {
return;
}
global $wpdb;
if (empty($wpdb) || empty($wpdb->prefix)) {
return;
}
$analytics_table = $wpdb->prefix . 'ccspmailer_analytics';
$action = !empty($update_data['subscriber_unsubscribe_action'])
? sanitize_text_field($update_data['subscriber_unsubscribe_action'])
: (!empty($input['action']) ? sanitize_text_field($input['action']) : 'everything');

$event_type = ($action === 'everything') ? 'unsubscribed' : 'subscription_updated';

$campaign_id = 0;
if (!empty($input['campaign_id'])) {
$campaign_id = (int) $input['campaign_id'];
} elseif (!empty($update_data['campaign_id'])) {
$campaign_id = (int) $update_data['campaign_id'];
} else {

$latest_campaign = $wpdb->get_var(
$wpdb->prepare(
'SELECT campaign_id
FROM %i
WHERE subscriber_id = %d
AND campaign_id > 0
ORDER BY created_at DESC, id DESC
LIMIT 1',
$analytics_table,
(int) $subscriber->id
)
);

if (!empty($latest_campaign)) {
$campaign_id = (int) $latest_campaign;
}
}
if ($campaign_id <= 0) {
$campaign_id = 0;
}
$event_data = array(
'source' => $input['source'] ?? 'unsubscriber_page',
'action' => $action,
'reason' => $input['reason'] ?? '',
'other_reason' => $input['other_reason'] ?? '',
'feedback' => $input['feedback'] ?? '',
'pause_duration' => !empty($input['pause_duration']) ? (int) $input['pause_duration'] : null,
'reduce_frequency' => $input['reduce_frequency'] ?? '',
'subscriber_status' => !empty($update_data['status']) ? sanitize_text_field($update_data['status']) : '',
'unsubscribe_action' => !empty($update_data['subscriber_unsubscribe_action'])
? sanitize_text_field($update_data['subscriber_unsubscribe_action'])
: '',
);
$insert_data = array(
'campaign_id' => $campaign_id,
'subscriber_id' => (int) $subscriber->id,
'event_type' => $event_type,
'unsubscribe_source'=> sanitize_text_field($input['source'] ?? 'detailed_unsubscribe'),
'event_data' => wp_json_encode($event_data),
'ip_address' => sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? ''),
'user_agent' => sanitize_text_field($_SERVER['HTTP_USER_AGENT'] ?? ''),
'event_timestamp' => current_time('mysql'),
'created_at' => current_time('mysql'),
);
$wpdb->insert(
$analytics_table,
$insert_data
);
} catch (Throwable $e) {
;
$database = new CCSP_Mailer_Database();
$database->log_activity(array(
'subscriber_id' => $subscriber->id,
'actor' => 'Subscriber',
'action' => 'unsubscribe_action',
'description' => sprintf('Failed to record unsubscribe analytics for action: %s', $input['source'] ?? 'detailed_unsubscribe'),
'metadata' => array(
'action' => $input['source'] ?? 'detailed_unsubscribe',
'unsubscribe_type' => $input['reason'] ?? '',
'pause_duration' => $input['pause_duration'] ?? '',
'reduce_frequency' => $input['reduce_frequency'] ?? '',
'reason' => $input['reason'] ?? '',
'other_reason' => $input['other_reason'] ?? '',
'feedback' => $input['feedback'] ?? '',
'error' => $e->getMessage(),
'ip_address' => sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? ''),
'user_agent' => sanitize_text_field($_SERVER['HTTP_USER_AGENT'] ?? ''),
),
'type' => 'subscription_change',
'severity' => 'error',
));
}
}

public function ajax_process_resubscribe() {

if ( ! check_ajax_referer('ccspmailer_resub_action', 'ccspmailer_nonce', false) ) {
wp_send_json_error(array('message' => __('Security verification failed. Please refresh the page.', 'ccsp-mailer')), 403);
}

$honeypot = isset($_POST['ccspmailer_hp_website']) ? sanitize_text_field(wp_unslash($_POST['ccspmailer_hp_website'])) : '';
if (!empty($honeypot)) {
wp_send_json_error(array('message' => __('Spam detected.', 'ccsp-mailer')), 400);
}

$loaded_at = isset($_POST['ccspmailer_form_loaded_at']) ? intval($_POST['ccspmailer_form_loaded_at']) : 0;
if ($loaded_at && (time() - $loaded_at) < 3) {
wp_send_json_error(array('message' => __('Please take a moment before submitting.', 'ccsp-mailer')), 400);
}

$uid = isset($_POST['ccspmailer_uid']) ? sanitize_text_field(wp_unslash($_POST['ccspmailer_uid'])) : '';
$token = isset($_POST['ccspmailer_token']) ? sanitize_text_field(wp_unslash($_POST['ccspmailer_token'])) : '';

if (empty($uid) || empty($token)) {
wp_send_json_error(array('message' => __('Invalid request parameters.', 'ccsp-mailer')), 400);
}

$subscriber = $this->database->get_subscriber_by_unique_id($uid);
if (!$subscriber) {
wp_send_json_error(array('message' => __('Subscriber not found.', 'ccsp-mailer')), 404);
}

if (empty($subscriber->unsubscribe_token) || !hash_equals($subscriber->unsubscribe_token, $token)) {
wp_send_json_error(array('message' => __('Invalid or expired link.', 'ccsp-mailer')), 403);
}

$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$transient_key = 'ccspmailer_resub_ajax_' . md5($ip . $uid);
if (get_transient($transient_key)) {
wp_send_json_error(array('message' => __('Too many requests. Please wait a few seconds and try again.', 'ccsp-mailer')), 429);
}
set_transient($transient_key, 1, 15);

$update_data = array(
'status' => 'active',
'subscriber_pause_status' => 0,
'subscriber_pause_reason' => '',
'subscriber_resume_datetime' => '',
'subscriber_frequency_setting' => $subscriber->subscriber_frequency_setting ?: 'weekly',
'subscriber_unsubscribe_reason' => '',
'subscriber_unsubscribe_additional_feedback' => '',

);

$updated = $this->database->update_subscriber($subscriber->id, $update_data);

if ($updated === false) {

$this->database->log_activity(array(
'subscriber_id' => $subscriber->id,
'actor' => 'Subscriber',
'action' => 'resubscribe_failed',
'description' => __('Failed resubscribe attempt via resubscribe link', 'ccsp-mailer'),
'metadata' => array(
'subscriber_email' => esc_attr($subscriber->email),
'ip_address' => sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? ''),
'user_agent' => sanitize_text_field($_SERVER['HTTP_USER_AGENT'] ?? ''),
),
'type' => 'subscription_change',
'severity' => 'error',
));
wp_send_json_error(array('message' => __('Could not process your request. Please try again.', 'ccsp-mailer')), 500);
}

$this->database->log_activity(array(
'subscriber_id' => $subscriber->id,
'actor' => 'Subscriber',
'action' => 'resubscribed',
'description' => __('Resubscribed via resubscribe link', 'ccsp-mailer'),
'metadata' => array(
'subscriber_email' => esc_attr($subscriber->email),
'ip_address' => sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? ''),
'user_agent' => sanitize_text_field($_SERVER['HTTP_USER_AGENT'] ?? ''),
),
'type' => 'subscription_change',
'severity' => 'info',
));

wp_send_json_success(array('message' => __('You have been resubscribed successfully!', 'ccsp-mailer')));
}

public function handle_manage_preferences_old() {
$uid = isset($_GET['uid']) ? sanitize_text_field($_GET['uid']) : '';
$token = isset($_GET['token']) ? sanitize_text_field($_GET['token']) : '';

if (!$uid || !$token) {
wp_die(esc_html__('Invalid manage preferences link.', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$subscriber = $database->get_wpdb()->get_row(
$database->get_wpdb()->prepare(
"SELECT * FROM {$database->get_wpdb()->prefix}ccspmailer_subscribers WHERE unique_id = %s",
$uid
)
);

if (!$subscriber) {
wp_die(esc_html__('Subscriber not found.', 'ccsp-mailer'));
}

if (empty($subscriber->manage_preferences_token) || !hash_equals($subscriber->manage_preferences_token, $token)) {
wp_die(esc_html__('Invalid token.', 'ccsp-mailer'));
}

$success_message = '';
$rate_limit_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$transient_key = 'ccspmailer_manageprefs_' . md5($ip . $uid);
if (get_transient($transient_key)) {
$rate_limit_message = __('Too many requests. Please wait a few seconds and try again.', 'ccsp-mailer');
} else {
set_transient($transient_key, 1, 15);

if (isset($_POST['preferences']) && is_array($_POST['preferences']) && in_array('unsubscribe_all', $_POST['preferences'], true)) {
$database->update_subscriber($subscriber->id, array('status' => 'unsubscribed'));

$database->log_activity(array(
'subscriber_id' => $subscriber->id,
'actor' => 'Subscriber',
'action' => 'unsubscribed',
'description' => 'Unsubscribed via preferences page',
'metadata' => array(
'source' => 'manage_preferences',
'ip_address' => sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? ''),
),
'type' => 'subscription_change',
'severity' => 'info'
));

$this->show_unsubscribe_page();
exit;
}

$user_preferences = array();

if (isset($_POST['email_frequency'])) {
$freq = sanitize_text_field($_POST['email_frequency']);
$allowed_freq = array('daily', 'weekly', 'monthly');
if (in_array($freq, $allowed_freq, true)) {
$user_preferences['email_frequency'] = $freq;
}
}

if (isset($_POST['communication_type']) && is_array($_POST['communication_type'])) {
$allowed_channels = array('email', 'sms', 'push_notification');
$channels = array_map('sanitize_text_field', $_POST['communication_type']);
$channels = array_intersect($channels, $allowed_channels);
if (!empty($channels)) {
$user_preferences['communication_type'] = array_values($channels);
}
}

if (isset($_POST['email_type']) && is_array($_POST['email_type'])) {
$allowed_types = array(
'marketing', 'product_updates', 'newsletter', 'announcements',
'weekly_reports', 'offers', 'blog', 'business', 'premium_reports'
);
$types = array_map('sanitize_text_field', $_POST['email_type']);
$types = array_intersect($types, $allowed_types);
if (!empty($types)) {
$user_preferences['email_type'] = array_values($types);
}
}

if (isset($_POST['topics_of_interest']) && is_array($_POST['topics_of_interest'])) {
$allowed_topics = array(
'technology', 'marketing', 'automation', 'ai', 'web_development',
'cybersecurity', 'startups', 'saas'
);
$topics = array_map('sanitize_text_field', $_POST['topics_of_interest']);
$topics = array_intersect($topics, $allowed_topics);
if (!empty($topics)) {
$user_preferences['topics_of_interest'] = array_values($topics);
}
}

if (!empty($user_preferences)) {
$database->update_subscriber($subscriber->id, array(
'preferences' => wp_json_encode($user_preferences)
));

$database->log_activity(array(
'subscriber_id' => $subscriber->id,
'actor' => 'Subscriber',
'action' => 'updated_preferences',
'description' => 'Updated email preferences via manage preferences page',
'metadata' => array(
'source' => 'manage_preferences',
'updated_preferences' => $user_preferences,
'ip_address' => sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? ''),
'user_agent' => sanitize_text_field($_SERVER['HTTP_USER_AGENT'] ?? '')
),
'type' => 'preference_update',
'severity' => 'info'
));

$success_message = __('Preferences updated successfully!', 'ccsp-mailer');
} else {

$database->update_subscriber($subscriber->id, array(
'preferences' => wp_json_encode(array())
));

$database->log_activity(array(
'subscriber_id' => $subscriber->id,
'actor' => 'Subscriber',
'action' => 'updated_preferences',
'description' => 'Cleared all email preferences via manage preferences page',
'metadata' => array(
'source' => 'manage_preferences',
'updated_preferences' => array(),
'ip_address' => sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? '')
),
'type' => 'preference_update',
'severity' => 'info'
));

$success_message = __('Preferences updated!', 'ccsp-mailer');
}
}
}

$email_parts = explode('@', $subscriber->email);
$name = $email_parts[0];
$domain = $email_parts[1] ?? '';
if (strlen($name) > 4) {
$masked_name = substr($name, 0, 2) . str_repeat('*', strlen($name) - 4) . substr($name, -2);
} else {
$masked_name = substr($name, 0, 1) . str_repeat('*', max(strlen($name) - 2, 1)) . substr($name, -1);
}
$masked_email = $masked_name . '@' . $domain;

$all_prefs = array(
'weekly_reports' => __('Weekly Progress Reports', 'ccsp-mailer'),
'product_updates' => __('Product Updates', 'ccsp-mailer'),
'offers' => __('Special Offers', 'ccsp-mailer'),
'blog' => __('Newsletter & Blog', 'ccsp-mailer'),
'business' => __('Business Updates', 'ccsp-mailer'),
'premium_reports' => __('Premium Reports', 'ccsp-mailer'),
);

$user_prefs = array();
if (!empty($subscriber->preferences)) {
$decoded_prefs = json_decode($subscriber->preferences, true);
if (is_array($decoded_prefs)) {
$user_prefs = $decoded_prefs;
}
}

$this->render_manage_preferences_page($masked_email, $all_prefs, $user_prefs, $success_message, $rate_limit_message, $uid, $token);
}

public function handle_manage_preferences() {
$uid = isset($_GET['uid']) ? sanitize_text_field($_GET['uid']) : '';
$token = isset($_GET['token']) ? sanitize_text_field($_GET['token']) : '';

if (!$uid || !$token) {
wp_die(esc_html__('Invalid manage preferences link.', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$subscriber = $wpdb->get_row(
$wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_subscribers WHERE unique_id = %s",
$uid
)
);

if (!$subscriber) {
wp_die(esc_html__('Subscriber not found.', 'ccsp-mailer'));
}

if (empty($subscriber->manage_preferences_token) || !hash_equals($subscriber->manage_preferences_token, $token)) {
wp_die(esc_html__('Invalid token.', 'ccsp-mailer'));
}

if ($this->get_already_unsubscribed_status($subscriber)) {
$this->show_unsubscribe_page_new($subscriber, 'detailed');
return;
}

$success_message = '';
$rate_limit_message = '';
$user_prefs = array();
$activity_history = array();

$sendtime_map = array(
'morning' => '08:00',
'afternoon' => '12:00',
'evening' => '18:00',
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$transient_key = 'ccspmailer_manageprefs_' . md5($ip . $uid);

if (get_transient($transient_key)) {
$rate_limit_message = __('Too many requests. Please wait a few seconds and try again.', 'ccsp-mailer');
} else {
set_transient($transient_key, 1, 15);

$submitted_preferences = array();

if (isset($_POST['preferences'])) {
if (is_string($_POST['preferences'])) {
$submitted_preferences = json_decode(wp_unslash($_POST['preferences']), true);
if (!is_array($submitted_preferences)) {
$submitted_preferences = array();
}
} elseif (is_array($_POST['preferences'])) {
$submitted_preferences = $_POST['preferences'];
}
}

if (empty($submitted_preferences)) {
if (!empty($_POST['ccspmailer_communication_channels'])) {
$submitted_preferences['communication_channels'] = is_array($_POST['ccspmailer_communication_channels'])
? $_POST['ccspmailer_communication_channels']
: array(sanitize_text_field($_POST['ccspmailer_communication_channels']));
}

if (!empty($_POST['ccspmailer_email_frequency'])) {
$submitted_preferences['email_frequency'] = sanitize_text_field($_POST['ccspmailer_email_frequency']);
}

if (!empty($_POST['ccspmailer_email_time'])) {
$submitted_preferences['email_time'] = sanitize_text_field($_POST['ccspmailer_email_time']);
}

if (!empty($_POST['ccspmailer_custom_email_time'])) {
$submitted_preferences['custom_email_time'] = sanitize_text_field($_POST['ccspmailer_custom_email_time']);
}

if (!empty($_POST['ccspmailer_email_categories'])) {
$submitted_preferences['email_categories'] = is_array($_POST['ccspmailer_email_categories'])
? $_POST['ccspmailer_email_categories']
: array(sanitize_text_field($_POST['ccspmailer_email_categories']));
}

if (!empty($_POST['ccspmailer_topics_of_interest'])) {
$submitted_preferences['topics_of_interest'] = is_array($_POST['ccspmailer_topics_of_interest'])
? $_POST['ccspmailer_topics_of_interest']
: array(sanitize_text_field($_POST['ccspmailer_topics_of_interest']));
}

if (!empty($_POST['ccspmailer_product_interests'])) {
$submitted_preferences['product_interests'] = is_array($_POST['ccspmailer_product_interests'])
? $_POST['ccspmailer_product_interests']
: array(sanitize_text_field($_POST['ccspmailer_product_interests']));
}
}

if (
is_array($submitted_preferences)
&& (
in_array('unsubscribe_all', $submitted_preferences, true)
|| isset($submitted_preferences['unsubscribe_all'])
)
) {
$database->update_subscriber($subscriber->id, array('status' => 'unsubscribed'));

$database->log_activity(array(
'subscriber_id' => $subscriber->id,
'actor' => 'Subscriber',
'action' => 'unsubscribed',
'description' => 'Unsubscribed via preferences page',
'metadata' => array(
'source' => 'manage_preferences',
'ip_address' => sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? ''),
),
'type' => 'subscription_change',
'severity' => 'info',
));

$this->show_unsubscribe_page();
exit;
}

$allowed_channels = array('email', 'sms', 'push', 'whatsapp');
$allowed_frequencies = array('immediate', 'daily', 'weekly', 'biweekly', 'monthly', 'quarterly', 'major', 'never');
$allowed_times = array('morning', 'afternoon', 'evening', 'custom');
$allowed_categories = array(
'security_alerts', 'billing', 'account', 'product_updates', 'newsletter',
'marketing', 'announcements', 'weekly_reports', 'offers', 'blog',
'business', 'premium_reports', 'events', 'tutorials'
);
$allowed_topics = array(
'ai', 'automation', 'technology', 'marketing', 'web_development',
'cybersecurity', 'startups', 'saas', 'design', 'finance',
'data_science', 'productivity', 'business', 'ecommerce',
'blockchain', 'cloud'
);
$allowed_products = array(
'core_platform', 'integrations', 'api', 'analytics', 'mobile_app',
'enterprise', 'ai_assistant', 'security', 'collaboration', 'automation'
);

$ui_preferences = array();
$subscriber_preferences = array();
$subscriber_preference_categories = array();
$subscriber_interest_topics = array();
$subscriber_product_interests = array();
$subscriber_preferred_sendtime = '';

if (!empty($submitted_preferences['communication_channels'])) {
$channels = is_array($submitted_preferences['communication_channels'])
? $submitted_preferences['communication_channels']
: array($submitted_preferences['communication_channels']);
$channels = array_map('sanitize_text_field', $channels);
$channels = array_values(array_intersect($channels, $allowed_channels));
if (!empty($channels)) {
$ui_preferences['ccspmailer_communication_channels'] = $channels;
$subscriber_preferences['communication_channels'] = $channels;
}
}

if (!empty($submitted_preferences['email_frequency'])) {
$frequency = sanitize_text_field($submitted_preferences['email_frequency']);
if (in_array($frequency, $allowed_frequencies, true)) {
$ui_preferences['ccspmailer_email_frequency'] = $frequency;
$subscriber_preferences['email_frequency'] = $frequency;
}
}

if (!empty($submitted_preferences['email_time'])) {
$email_time = sanitize_text_field($submitted_preferences['email_time']);
if (in_array($email_time, $allowed_times, true)) {
$ui_preferences['ccspmailer_email_time'] = $email_time;
$subscriber_preferences['email_time'] = $email_time;

if ($email_time !== 'custom' && isset($sendtime_map[$email_time])) {
$subscriber_preferred_sendtime = $sendtime_map[$email_time];
}
}
}

if (!empty($submitted_preferences['custom_email_time'])) {
$custom_time = sanitize_text_field($submitted_preferences['custom_email_time']);
$custom_time = gmdate('H:i', strtotime($custom_time));
if ($custom_time && preg_match('/^\d{2}:\d{2}$/', $custom_time)) {
$ui_preferences['ccspmailer_custom_email_time'] = $custom_time;
$subscriber_preferences['custom_email_time'] = $custom_time;
$subscriber_preferred_sendtime = $custom_time;
}
}

if (!empty($submitted_preferences['email_categories'])) {
$categories = is_array($submitted_preferences['email_categories'])
? $submitted_preferences['email_categories']
: array($submitted_preferences['email_categories']);
$categories = array_map('sanitize_text_field', $categories);
$categories = array_values(array_intersect($categories, $allowed_categories));
if (!empty($categories)) {
$ui_preferences['ccspmailer_email_categories'] = $categories;
$subscriber_preference_categories = $categories;
}
}

if (!empty($submitted_preferences['topics_of_interest'])) {
$topics = is_array($submitted_preferences['topics_of_interest'])
? $submitted_preferences['topics_of_interest']
: array($submitted_preferences['topics_of_interest']);
$topics = array_map('sanitize_text_field', $topics);
$topics = array_values(array_intersect($topics, $allowed_topics));
if (!empty($topics)) {
$ui_preferences['ccspmailer_topics_of_interest'] = $topics;
$subscriber_interest_topics = $topics;
}
}

if (!empty($submitted_preferences['product_interests'])) {
$products = is_array($submitted_preferences['product_interests'])
? $submitted_preferences['product_interests']
: array($submitted_preferences['product_interests']);
$products = array_map('sanitize_text_field', $products);
$products = array_values(array_intersect($products, $allowed_products));
if (!empty($products)) {
$ui_preferences['ccspmailer_product_interests'] = $products;
$subscriber_product_interests = $products;
}
}

$history_limit = 5;

$history_entries = array();
if (!empty($subscriber->subscriber_preference_history)) {
$history_entries = json_decode($subscriber->subscriber_preference_history, true);
if (!is_array($history_entries)) {
$history_entries = array();
}
}

$history_entries[] = array(
'action' => 'Preferences updated',
'details' => $subscriber_preferences,
'time' => current_time('mysql'),
);

if ($history_limit > 0 && count($history_entries) > $history_limit) {
$history_entries = array_slice($history_entries, -$history_limit);
}

$update_data = array(
'preferences' => wp_json_encode($ui_preferences),
'subscriber_preferences' => wp_json_encode($subscriber_preferences),
'subscriber_frequency_setting' => !empty($subscriber_preferences['email_frequency']) ? $subscriber_preferences['email_frequency'] : '',
'subscriber_preference_categories' => wp_json_encode($subscriber_preference_categories),
'subscriber_interest_topics' => wp_json_encode($subscriber_interest_topics),
'subscriber_product_interests' => wp_json_encode($subscriber_product_interests),
'subscriber_preferred_sendtime' => $subscriber_preferred_sendtime ?: '',
'subscriber_preference_history' => wp_json_encode($history_entries),
);

$updated = $database->update_subscriber($subscriber->id, $update_data);

if ($updated === false) {
$rate_limit_message = __('Unable to save preferences at this time.', 'ccsp-mailer');
} else {
$success_message = __('Preferences updated successfully!', 'ccsp-mailer');
$user_prefs = $ui_preferences;
}

$database->log_activity(array(
'subscriber_id' => $subscriber->id,
'actor' => 'Subscriber',
'action' => 'updated_preferences',
'description' => 'Updated email preferences via manage preferences page',
'metadata' => array(
'source' => 'manage_preferences',
'updated_preferences' => $subscriber_preferences,
'ip_address' => sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? ''),
'user_agent' => sanitize_text_field($_SERVER['HTTP_USER_AGENT'] ?? ''),
),
'type' => 'preference_update',
'severity' => 'info',
));
}
}

if (empty($user_prefs) && !empty($subscriber->preferences)) {
$decoded_prefs = json_decode($subscriber->preferences, true);
if (is_array($decoded_prefs)) {
if (isset($decoded_prefs['ccspmailer_email_frequency'])) {
$user_prefs = $decoded_prefs;
} else {
$user_prefs = array(
'ccspmailer_communication_channels' => $decoded_prefs['communication_channels'] ?? array(),
'ccspmailer_email_frequency' => $decoded_prefs['email_frequency'] ?? '',
'ccspmailer_email_time' => $decoded_prefs['email_time'] ?? '',
'ccspmailer_custom_email_time' => $decoded_prefs['custom_email_time'] ?? '',
'ccspmailer_email_categories' => $decoded_prefs['email_categories'] ?? array(),
'ccspmailer_topics_of_interest' => $decoded_prefs['topics_of_interest'] ?? array(),
'ccspmailer_product_interests' => $decoded_prefs['product_interests'] ?? array(),
);
}
}
}

if (!empty($subscriber->subscriber_preference_history)) {
$history_entries = json_decode($subscriber->subscriber_preference_history, true);
if (is_array($history_entries)) {
foreach ($history_entries as $entry) {
if (!is_array($entry)) {
continue;
}
$activity_history[] = array(
'action' => sanitize_text_field($entry['action'] ?? $entry['details'] ?? __('Preferences updated', 'ccsp-mailer')),
'time' => !empty($entry['time'])
? sanitize_text_field($entry['time'])
: (!empty($entry['timestamp']) ? sanitize_text_field($entry['timestamp']) : ''),
);
}
}
}

$email_parts = explode('@', $subscriber->email);
$name = $email_parts[0];
$domain = $email_parts[1] ?? '';
if (strlen($name) > 4) {
$masked_name = substr($name, 0, 2) . str_repeat('*', strlen($name) - 4) . substr($name, -2);
} else {
$masked_name = substr($name, 0, 1) . str_repeat('*', max(strlen($name) - 2, 1)) . substr($name, -1);
}
$masked_email = $masked_name . '@' . $domain;

$all_prefs = array(
'ccspmailer_communication_channels' => __('Communication Channels', 'ccsp-mailer'),
'ccspmailer_email_frequency' => __('Email Frequency', 'ccsp-mailer'),
'ccspmailer_email_time' => __('Email Delivery Time', 'ccsp-mailer'),
'ccspmailer_custom_email_time' => __('Custom Email Time', 'ccsp-mailer'),
'ccspmailer_email_categories' => __('Email Categories', 'ccsp-mailer'),
'ccspmailer_topics_of_interest' => __('Topics of Interest', 'ccsp-mailer'),
'ccspmailer_product_interests' => __('Product Interests', 'ccsp-mailer'),
);

$this->render_manage_preferences_page(
$masked_email,
$all_prefs,
$user_prefs,
$success_message,
$rate_limit_message,
$uid,
$token,
$activity_history
);
}

private function get_allowed_pref_values_from_db($database, $meta_keys, $fallback = array()) {
$meta_keys = (array) $meta_keys;

foreach ($meta_keys as $meta_key) {
$values = $database->get_setting_op($meta_key, null);

if (!is_array($values) || empty($values)) {
continue;
}

$allowed = array();

foreach ($values as $item) {
if (is_array($item) && isset($item['slug'])) {
$slug = sanitize_key(sanitize_text_field($item['slug']));
} elseif (is_string($item)) {
$slug = sanitize_key(sanitize_text_field($item));
} else {
continue;
}

if ($slug !== '') {
$allowed[] = $slug;
}
}

if (!empty($allowed)) {
return array_values(array_unique($allowed));
}
}

$fallback_allowed = array();
foreach ((array) $fallback as $value) {
if (is_array($value) && isset($value['slug'])) {
$slug = sanitize_key(sanitize_text_field($value['slug']));
} elseif (is_string($value)) {
$slug = sanitize_key(sanitize_text_field($value));
} else {
continue;
}

if ($slug !== '') {
$fallback_allowed[] = $slug;
}
}

return array_values(array_unique($fallback_allowed));
}

public function ajax_update_preferences() {
$uid = isset($_POST['ccspmailer_uid']) ? sanitize_text_field($_POST['ccspmailer_uid']) : (isset($_POST['uid']) ? sanitize_text_field($_POST['uid']) : '');
$token = isset($_POST['ccspmailer_token']) ? sanitize_text_field($_POST['ccspmailer_token']) : (isset($_POST['token']) ? sanitize_text_field($_POST['token']) : '');

$nonce = isset($_POST['ccspmailer_nonce']) && is_string($_POST['ccspmailer_nonce'])
? sanitize_text_field(wp_unslash($_POST['ccspmailer_nonce']))
: '';

$honeypot = isset($_POST['ccspmailer_hp_website']) ? sanitize_text_field($_POST['ccspmailer_hp_website']) : '';
$loaded_at = isset($_POST['ccspmailer_form_loaded_at']) ? intval($_POST['ccspmailer_form_loaded_at']) : 0;

if (!$uid || !$token) {
wp_send_json_error(array('message' => __('Invalid request.', 'ccsp-mailer')), 400);
return;
}

if ($honeypot) {
wp_send_json_error(array('message' => __('Spam detected.', 'ccsp-mailer')), 400);
return;
}

if ($loaded_at && (time() - $loaded_at) < 3) {
wp_send_json_error(array('message' => __('Please take a moment to review your preferences.', 'ccsp-mailer')), 400);
return;
}

if (empty($nonce) || !wp_verify_nonce($nonce, 'ccspmailer_pref_action')) {
wp_send_json_error(array('message' => __('Invalid request token.', 'ccsp-mailer')), 403);
return;
}

$database = new CCSP_Mailer_Database();
$subscriber = $database->get_wpdb()->get_row(
$database->get_wpdb()->prepare(
"SELECT * FROM {$database->get_wpdb()->prefix}ccspmailer_subscribers WHERE unique_id = %s",
$uid
)
);

if (!$subscriber) {
wp_send_json_error(array('message' => __('Subscriber not found.', 'ccsp-mailer')), 404);
return;
}

if (empty($subscriber->manage_preferences_token) || !hash_equals($subscriber->manage_preferences_token, $token)) {
wp_send_json_error(array('message' => __('Invalid token.', 'ccsp-mailer')), 403);
return;
}

$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$transient_key = 'ccspmailer_manageprefs_ajax_' . md5($ip . $uid);
if (get_transient($transient_key)) {
wp_send_json_error(array('message' => __('Too many requests. Please wait a few seconds and try again.', 'ccsp-mailer')), 429);
return;
}
set_transient($transient_key, 1, 15);

$submitted_preferences = array();
if (isset($_POST['preferences'])) {
$submitted_preferences = json_decode(wp_unslash($_POST['preferences']), true);
if (!is_array($submitted_preferences)) {
$submitted_preferences = array();
}
}

if (empty($submitted_preferences)) {
if (!empty($_POST['ccspmailer_communication_channels'])) {
$submitted_preferences['communication_channels'] = $_POST['ccspmailer_communication_channels'];
}
if (!empty($_POST['ccspmailer_email_frequency'])) {
$submitted_preferences['email_frequency'] = sanitize_text_field($_POST['ccspmailer_email_frequency']);
}
if (!empty($_POST['ccspmailer_email_time'])) {
$submitted_preferences['email_time'] = sanitize_text_field($_POST['ccspmailer_email_time']);
}
if (!empty($_POST['ccspmailer_custom_email_time'])) {
$submitted_preferences['custom_email_time'] = sanitize_text_field($_POST['ccspmailer_custom_email_time']);
}
if (!empty($_POST['ccspmailer_email_categories'])) {
$submitted_preferences['email_categories'] = $_POST['ccspmailer_email_categories'];
}
if (!empty($_POST['ccspmailer_topics_of_interest'])) {
$submitted_preferences['topics_of_interest'] = $_POST['ccspmailer_topics_of_interest'];
}
if (!empty($_POST['ccspmailer_product_interests'])) {
$submitted_preferences['product_interests'] = $_POST['ccspmailer_product_interests'];
}
}

if (
is_array($submitted_preferences)
&& (
in_array('unsubscribe_all', $submitted_preferences, true)
|| isset($submitted_preferences['unsubscribe_all'])
)
) {
wp_send_json_error(array('message' => __('Invalid preference update.', 'ccsp-mailer')), 400);
return;
}

$allowed_channels = array('email', 'sms', 'push', 'whatsapp');
$allowed_frequencies = array('immediate', 'daily', 'weekly', 'biweekly', 'monthly', 'quarterly', 'major', 'never');
$allowed_times = array('morning', 'afternoon', 'evening', 'custom');

$default_categories = array(
'security_alerts', 'billing', 'account', 'product_updates', 'newsletter',
'marketing', 'announcements', 'weekly_reports', 'offers', 'blog',
'business', 'premium_reports', 'events', 'tutorials'
);

$default_topics = array(
'ai', 'automation', 'technology', 'marketing', 'web_development',
'cybersecurity', 'startups', 'saas', 'design', 'finance',
'data_science', 'productivity', 'business', 'ecommerce',
'blockchain', 'cloud'
);

$default_products = array(
'core_platform', 'integrations', 'api', 'analytics', 'mobile_app',
'enterprise', 'ai_assistant', 'security', 'collaboration', 'automation'
);

$allowed_categories = $this->get_allowed_pref_values_from_db(
$database,
array('userperf_email_categories'),
$default_categories
);

$allowed_topics = $this->get_allowed_pref_values_from_db(
$database,
array('userperf_topic_interests'),
$default_topics
);

$allowed_products = $this->get_allowed_pref_values_from_db(
$database,
array('userperf_product_interests'),
$default_products
);

$sendtime_map = array(
'morning' => '08:00',
'afternoon' => '12:00',
'evening' => '18:00',
);

$ui_preferences = array();
$subscriber_preferences = array();
$subscriber_preference_categories = array();
$subscriber_interest_topics = array();
$subscriber_product_interests = array();
$subscriber_preferred_sendtime = '';

if (!empty($submitted_preferences['communication_channels'])) {
$channels = is_array($submitted_preferences['communication_channels'])
? $submitted_preferences['communication_channels']
: array($submitted_preferences['communication_channels']);
$channels = array_map('sanitize_text_field', $channels);
$channels = array_values(array_intersect($channels, $allowed_channels));
if (!empty($channels)) {
$ui_preferences['ccspmailer_communication_channels'] = $channels;
$subscriber_preferences['communication_channels'] = $channels;
}
}

if (!empty($submitted_preferences['email_frequency'])) {
$frequency = sanitize_text_field($submitted_preferences['email_frequency']);
if (in_array($frequency, $allowed_frequencies, true)) {
$ui_preferences['ccspmailer_email_frequency'] = $frequency;
$subscriber_preferences['email_frequency'] = $frequency;
}
}

if (!empty($submitted_preferences['email_time'])) {
$email_time = sanitize_text_field($submitted_preferences['email_time']);
if (in_array($email_time, $allowed_times, true)) {
$ui_preferences['ccspmailer_email_time'] = $email_time;
$subscriber_preferences['email_time'] = $email_time;

if ($email_time !== 'custom' && isset($sendtime_map[$email_time])) {
$subscriber_preferred_sendtime = $sendtime_map[$email_time];
}
}
}

if (!empty($submitted_preferences['custom_email_time'])) {
$custom_time = sanitize_text_field($submitted_preferences['custom_email_time']);
$custom_time = gmdate('H:i', strtotime($custom_time));
if ($custom_time && preg_match('/^\d{2}:\d{2}$/', $custom_time)) {
$ui_preferences['ccspmailer_custom_email_time'] = $custom_time;
$subscriber_preferences['custom_email_time'] = $custom_time;
$subscriber_preferred_sendtime = $custom_time;
}
}

if (!empty($submitted_preferences['email_categories'])) {
$categories = is_array($submitted_preferences['email_categories'])
? $submitted_preferences['email_categories']
: array($submitted_preferences['email_categories']);
$categories = array_map('sanitize_text_field', $categories);
$categories = array_values(array_intersect($categories, $allowed_categories));
if (!empty($categories)) {
$ui_preferences['ccspmailer_email_categories'] = $categories;
$subscriber_preference_categories = $categories;
}
}

if (!empty($submitted_preferences['topics_of_interest'])) {
$topics = is_array($submitted_preferences['topics_of_interest'])
? $submitted_preferences['topics_of_interest']
: array($submitted_preferences['topics_of_interest']);
$topics = array_map('sanitize_text_field', $topics);
$topics = array_values(array_intersect($topics, $allowed_topics));
if (!empty($topics)) {
$ui_preferences['ccspmailer_topics_of_interest'] = $topics;
$subscriber_interest_topics = $topics;
}
}

if (!empty($submitted_preferences['product_interests'])) {
$products = is_array($submitted_preferences['product_interests'])
? $submitted_preferences['product_interests']
: array($submitted_preferences['product_interests']);
$products = array_map('sanitize_text_field', $products);
$products = array_values(array_intersect($products, $allowed_products));
if (!empty($products)) {
$ui_preferences['ccspmailer_product_interests'] = $products;
$subscriber_product_interests = $products;
}
}

$history_limit = (int) apply_filters('ccsp_mailer_pref_history_limit', 5);

$history_entries = array();
if (!empty($subscriber->subscriber_preference_history)) {
$history_entries = json_decode($subscriber->subscriber_preference_history, true);
if (!is_array($history_entries)) {
$history_entries = array();
}
}

$history_entries[] = array(
'action' => 'Preferences updated',
'details' => $subscriber_preferences,
'time' => current_time('mysql'),
);

if ($history_limit > 0 && count($history_entries) > $history_limit) {
$history_entries = array_slice($history_entries, -$history_limit);
}

$update_data = array(
'preferences' => wp_json_encode($ui_preferences),
'subscriber_preferences' => wp_json_encode($subscriber_preferences),
'subscriber_frequency_setting' => !empty($subscriber_preferences['email_frequency']) ? $subscriber_preferences['email_frequency'] : '',
'subscriber_preference_categories' => wp_json_encode($subscriber_preference_categories),
'subscriber_interest_topics' => wp_json_encode($subscriber_interest_topics),
'subscriber_product_interests' => wp_json_encode($subscriber_product_interests),
'subscriber_preferred_sendtime' => $subscriber_preferred_sendtime ?: '',
'subscriber_preference_history' => wp_json_encode($history_entries),
);

$updated = $database->update_subscriber($subscriber->id, $update_data);

if ($updated === false) {
wp_send_json_error(array('message' => __('Unable to save preferences at this time.', 'ccsp-mailer')), 500);
return;
}

$database->log_activity(array(
'subscriber_id' => $subscriber->id,
'actor' => 'Subscriber',
'action' => 'updated_preferences',
'description' => 'Updated email preferences via manage preferences page',
'metadata' => array(
'source' => 'manage_preferences_ajax',
'subscriber_email' => esc_attr($subscriber->email),
'subscriber_name' => esc_attr($subscriber->first_name),
'updated_preferences' => $subscriber_preferences,
'ip_address' => sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? ''),
'user_agent' => sanitize_text_field($_SERVER['HTTP_USER_AGENT'] ?? ''),
),
'type' => 'preference_update',
'severity' => 'info',
));

wp_send_json_success(array('message' => __('Preferences updated successfully!', 'ccsp-mailer')));
}

public function ajax_unsubscribe_all() {
$uid = isset($_POST['uid']) ? sanitize_text_field($_POST['uid']) : '';
$token = isset($_POST['token']) ? sanitize_text_field($_POST['token']) : '';

if (!$uid || !$token) {
wp_send_json_error(array('message' => __('Invalid request.', 'ccsp-mailer')), 400);
return;
}

$database = new CCSP_Mailer_Database();
$subscriber = $database->get_wpdb()->get_row(
$database->get_wpdb()->prepare(
"SELECT * FROM {$database->get_wpdb()->prefix}ccspmailer_subscribers WHERE unique_id = %s",
$uid
)
);

if (!$subscriber) {
wp_send_json_error(array('message' => __('Subscriber not found.', 'ccsp-mailer')), 404);
return;
}

if (empty($subscriber->manage_preferences_token) || !hash_equals($subscriber->manage_preferences_token, $token)) {
wp_send_json_error(array('message' => __('Invalid token.', 'ccsp-mailer')), 403);
return;
}

$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$transient_key = 'ccspmailer_unsub_ajax_' . md5($ip . $uid);
if (get_transient($transient_key)) {
wp_send_json_error(array('message' => __('Too many requests. Please wait a few seconds and try again.', 'ccsp-mailer')), 429);
return;
}
set_transient($transient_key, 1, 15);

$database->update_subscriber($subscriber->id, array('status' => 'unsubscribed'));

$database->log_activity(array(
'subscriber_id' => $subscriber->id,
'actor' => 'Subscriber',
'action' => 'unsubscribed',
'description' => 'Unsubscribed via preferences page',
'metadata' => array(
'source' => 'manage_preferences_ajax',
'ip_address' => sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? ''),
'user_agent' => sanitize_text_field($_SERVER['HTTP_USER_AGENT'] ?? '')
),
'type' => 'subscription_change',
'severity' => 'info'
));

wp_send_json_success(array('message' => __('Successfully unsubscribed from all lists.', 'ccsp-mailer')));
}

private function handle_view_in_browser() {
$mid = isset($_GET['mid']) ? sanitize_text_field($_GET['mid']) : '';

if (!$mid) {
$this->render_view_in_browser_page(
array(
'error' => true,
'error_message' => __('Invalid email link.', 'ccsp-mailer'),
)
);
return;
}

try {
$database = new CCSP_Mailer_Database();

$email_record = $database->get_wpdb()->get_row(
$database->get_wpdb()->prepare(
"SELECT eq.*, c.name as campaign_name, c.id as campaign_id
FROM {$database->get_wpdb()->prefix}ccspmailer_email_queue eq
LEFT JOIN {$database->get_wpdb()->prefix}ccspmailer_campaigns c ON eq.campaign_id = c.id
WHERE eq.email_hash = %s AND eq.status IN ('sent', 'delivered')
LIMIT 1",
$mid
)
);

if (!$email_record) {
;
$this->render_view_in_browser_page(
array(
'error' => true,
'error_message' => __('Email not found.', 'ccsp-mailer'),
)
);
return;
}

$campaign = $database->get_campaign_by_id($email_record->campaign_id);
if (!$campaign) {
;
$this->render_view_in_browser_page(
array(
'error' => true,
'error_message' => __('Campaign not found.', 'ccsp-mailer'),
)
);
return;
}

$email_subject = $email_record->email_subject;
$email_preheader = $email_record->email_preheader;
$email_body = $email_record->email_body;

$sent_at = '';
if (!empty($email_record->sent_at)) {
$timestamp = strtotime($email_record->sent_at);
$sent_at = date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $timestamp);
}

$database->log_activity(array(
'subscriber_id' => $email_record->subscriber_id,
'campaign_id' => $campaign->id,
'actor' => 'Subscriber',
'action' => 'viewed_email_browser',
'description' => sprintf(
'Subscriber viewed campaign "%s" in browser via message ID',
esc_html($campaign->name ?? 'Unknown')
),
'metadata' => array(
'event_source' => 'view_in_browser',
'email_id' => $email_record->id,
'email_hash' => $mid,
'campaign_name' => $campaign->name ?? 'Unknown',
'campaign_id' => $campaign->id,
'ip_address' => sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? ''),
'user_agent' => sanitize_text_field($_SERVER['HTTP_USER_AGENT'] ?? '')
),
'type' => 'email_event',
'severity' => 'info'
));

$this->render_view_in_browser_page(
array(
'email_subject' => $email_subject,
'email_preheader' => $email_preheader,
'email_body' => $email_body,
'email_to' => $email_record->email_to,
'campaign_name' => $campaign->name ?? 'Unknown Campaign',
'sent_at' => $sent_at,
'error' => false,
'error_message' => '',
)
);

} catch (Throwable $e) {
;

$this->render_view_in_browser_page(
array(
'error' => true,
'error_message' => __('An error occurred while retrieving the email. Please try again later.', 'ccsp-mailer'),
)
);
}
}

private function render_view_in_browser_page($data = array()) {

$GLOBALS['ccspmailer_viewinbrowser_data'] = array_merge(
array(
'email_subject' => '',
'email_preheader' => '',
'email_body' => '',
'email_to' => '',
'campaign_name' => '',
'sent_at' => '',
'error' => false,
'error_message' => '',
),
$data
);

$GLOBALS['ccspmailer_use_viewinbrowser_template'] = true;

$GLOBALS['ccspmailer_public_template_type'] = 'viewinbrowser';

$template_file = CCSP_MAILER_PUBLIC_DIR . 'temp/viewinbrowser.php';

if (!file_exists($template_file) || !is_readable($template_file)) {
;

get_header();
?>
<div style="max-width:800px;margin:40px auto;padding:20px;text-align:center;">
<h1><?php esc_html_e( 'Error', 'ccsp-mailer' ); ?></h1>
<p><?php echo isset( $data['error_message'] ) ? esc_html( $data['error_message'] ) : esc_html__( 'Unable to load email template.', 'ccsp-mailer' ); ?></p>
<p><a href="<?php echo esc_url( home_url() ); ?>"><?php esc_html_e( 'Return to Website', 'ccsp-mailer' ); ?></a></p>

</div>
<?php
get_footer();
exit;
}

add_filter('template_include', function($template) use ($template_file) {
if (empty($GLOBALS['ccspmailer_use_viewinbrowser_template'])) {
return $template;
}
if (is_admin()) {
return $template;
}
if (file_exists($template_file) && is_readable($template_file)) {
return $template_file;
}
return $template;
}, 99);

return;
}

private function render_manage_preferences_page_old($masked_email, $all_prefs, $user_prefs, $success_message, $rate_limit_message = '', $uid = '', $token = '') {

$GLOBALS['ccspmailer_manageprefs_data'] = array(
'masked_email' => $masked_email,
'all_prefs' => $all_prefs,
'user_prefs' => $user_prefs,
'success_message' => $success_message,
'rate_limit_message' => $rate_limit_message,
'uid' => $uid,
'token' => $token,
);

$GLOBALS['ccspmailer_use_manageprefs_template'] = true;

$template_file = CCSP_MAILER_PUBLIC_DIR . 'temp/managepreference_page.php';

if (!file_exists($template_file) || !is_readable($template_file)) {
;

get_header(); ?>
<!-- <style>
/* ...existing styles... keep minimal fallback styling ... */
.ccsp-mailer-preferences { max-width:800px;width:95%;margin:2rem auto;padding:2rem;border-radius:12px;}
</style> -->
<div class="ccsp-mailer-preferences" style="max-width:800px;width:95%;margin:2rem auto;padding:2rem;border-radius:12px;">

<h1><?php esc_html_e( 'Manage Your Preferences', 'ccsp-mailer' ); ?></h1>
<p><?php esc_html_e( 'Help us improve your experience through better communication. Adjust your email preferences below.', 'ccsp-mailer' ); ?></p>
<p><strong><?php
/* translators: %s: Masked subscriber email address */
echo esc_html( sprintf( __( 'Preferences for %s', 'ccsp-mailer' ), $masked_email ) );
?></strong></p>

<?php if ($rate_limit_message): ?>
<div class="rate-limit-message"><?php echo esc_html($rate_limit_message); ?></div>
<?php endif; ?>

<?php if ($success_message): ?>
<div class="success-message"><?php echo esc_html($success_message); ?></div>
<?php endif; ?>

<form method="post">
<?php foreach ($all_prefs as $key => $label): ?>
<label>
<input type="checkbox" name="preferences[]" value="<?php echo esc_attr($key); ?>" <?php checked(in_array($key, $user_prefs)); ?>>
<?php echo esc_html($label); ?>
</label>
<?php endforeach; ?>
<input type="hidden" name="uid" value="<?php echo esc_attr($uid); ?>">
<input type="hidden" name="token" value="<?php echo esc_attr($token); ?>">
<input type="submit" value="<?php esc_attr_e('Update Preferences', 'ccsp-mailer'); ?>">
</form>

<form method="post">
<input type="hidden" name="preferences[]" value="unsubscribe_all">
<input type="hidden" name="uid" value="<?php echo esc_attr($uid); ?>">
<input type="hidden" name="token" value="<?php echo esc_attr($token); ?>">
<input type="submit" value="<?php esc_attr_e('Unsubscribe From All Email Lists', 'ccsp-mailer'); ?>">
</form>
</div>
<?php get_footer();
exit;
}

add_filter('template_include', function($template) use ($template_file) {

if (empty($GLOBALS['ccspmailer_use_manageprefs_template'])) {
return $template;
}
if (is_admin()) {
return $template;
}
if (file_exists($template_file) && is_readable($template_file)) {
return $template_file;
}
return $template;
}, 99);

return;
}

private function render_manage_preferences_page($masked_email, $all_prefs, $user_prefs, $success_message, $rate_limit_message = '', $uid = '', $token = '', $activity_history = array()) {

$support_links = $this->get_support_and_privacy_links();

$GLOBALS['ccspmailer_manageprefs_data'] = array(
'masked_email' => $masked_email,
'all_prefs' => $all_prefs,
'user_prefs' => $user_prefs,
'success_message' => $success_message,
'rate_limit_message' => $rate_limit_message,
'uid' => $uid,
'token' => $token,
'is_verified' => true,
'activity_history' => $activity_history,
'pref_nonce' => wp_create_nonce('ccspmailer_pref_action'),
'contact_support_url' => $support_links['contact_support_link'],
'privacy_policy_url' => $support_links['privacy_policy_link'],
);

$GLOBALS['ccspmailer_use_manageprefs_template'] = true;

$GLOBALS['ccspmailer_public_template_type'] = 'managepreference_page';

$template_file = CCSP_MAILER_PUBLIC_DIR . 'temp/managepreference_page.php';

if (!file_exists($template_file) || !is_readable($template_file)) {
;

get_header(); ?>
<!-- <style>
.ccsp-mailer-preferences { max-width:800px;width:95%;margin:2rem auto;padding:2rem;border-radius:12px;}
</style> -->
<!-- <div class="ccsp-mailer-preferences"> -->
<div class="ccsp-mailer-preferences" style="max-width:800px;width:95%;margin:2rem auto;padding:2rem;border-radius:12px;">
<h1><?php esc_html_e( 'Manage Your Preferences', 'ccsp-mailer' ); ?></h1>
<p><?php esc_html_e( 'Help us improve your experience through better communication. Adjust your email preferences below.', 'ccsp-mailer' ); ?></p>
<p><strong><?php
/* translators: %s: Masked subscriber email address */
echo esc_html( sprintf( __( 'Preferences for %s', 'ccsp-mailer' ), $masked_email ) );
?></strong></p>

<?php if ($rate_limit_message): ?>
<div class="rate-limit-message"><?php echo esc_html($rate_limit_message); ?></div>
<?php endif; ?>

<?php if ($success_message): ?>
<div class="success-message"><?php echo esc_html($success_message); ?></div>
<?php endif; ?>

<form method="post">
<?php foreach ($all_prefs as $key => $label): ?>
<label>
<input type="checkbox" name="preferences[]" value="<?php echo esc_attr($key); ?>" <?php checked(in_array($key, $user_prefs, true)); ?>>
<?php echo esc_html($label); ?>
</label>
<?php endforeach; ?>
<input type="hidden" name="uid" value="<?php echo esc_attr($uid); ?>">
<input type="hidden" name="token" value="<?php echo esc_attr($token); ?>">
<input type="submit" value="<?php esc_attr_e( 'Update Preferences', 'ccsp-mailer' ); ?>">
</form>

<form method="post">
<input type="hidden" name="preferences[]" value="unsubscribe_all">
<input type="hidden" name="uid" value="<?php echo esc_attr($uid); ?>">
<input type="hidden" name="token" value="<?php echo esc_attr($token); ?>">
<input type="submit" value="<?php esc_attr_e( 'Unsubscribe From All Email Lists', 'ccsp-mailer' ); ?>">
</form>
</div>
<?php
get_footer();
exit;
}

add_filter('template_include', function($template) use ($template_file) {
if (empty($GLOBALS['ccspmailer_use_manageprefs_template'])) {
return $template;
}
if (is_admin()) {
return $template;
}
if (file_exists($template_file) && is_readable($template_file)) {
return $template_file;
}
return $template;
}, 99);

return;
}

public function enqueue_public_scripts() {

$post_id = get_queried_object_id();
$form_types = array();

if (is_singular() && $post_id) {
$post = get_post($post_id);

if ($post instanceof WP_Post) {
$shortcode_pattern = '/' . get_shortcode_regex(array('ccspmailer_form')) . '/';

if (preg_match_all($shortcode_pattern, $post->post_content, $matches, PREG_SET_ORDER)) {
foreach ($matches as $match) {
$attributes = shortcode_parse_atts($match[3]);
$requested_form = is_array($attributes)
? ($attributes['form'] ?? 'form1')
: 'form1';

$form_name = sanitize_file_name($requested_form);

if (!preg_match('/^form[1-6]$/', $form_name)) {
$form_name = 'form1';
}

$form_types[] = $form_name;
}
}
}
}

$form_types = array_values(array_unique($form_types));
$has_subscription_form = !empty($form_types);

$has_subscription_form = (bool) apply_filters(
'ccsp_mailer_page_has_subscription_form',
$has_subscription_form,
(int) $post_id
);

$form_types = apply_filters(
'ccsp_mailer_page_subscription_form_types',
$form_types,
(int) $post_id
);

$form_types = is_array($form_types)
? array_values(array_intersect(
array_unique($form_types),
array('form1', 'form2', 'form3', 'form4', 'form5', 'form6')
))
: array();

$this->enqueue_email_template_assets();

if (!$has_subscription_form) {
return;
}

if (empty($form_types)) {
$form_types = array('form1', 'form2', 'form3', 'form4', 'form5', 'form6');
}

$asset_base_url = CCSP_MAILER_PLUGIN_URL;

$public_css = CCSP_MAILER_PROD
? 'assets/dist/public/public.min.css'
: 'assets/src/public/public.css';

$public_js = CCSP_MAILER_PROD
? 'assets/dist/public/public.min.js'
: 'assets/src/public/public.js';

wp_enqueue_style(
'ccspmailer-public',
esc_url($asset_base_url . $public_css),
array(),
CCSP_MAILER_VERSION
);

wp_enqueue_script(
'ccspmailer-public',
esc_url($asset_base_url . $public_js),
array('jquery'),
CCSP_MAILER_VERSION,
true
);

foreach ($form_types as $form_name) {
$css_relative_path = 'forms/css/' . $form_name . '.css';
$js_relative_path = 'forms/js/' . $form_name . '.js';

if (CCSP_MAILER_PROD) {
$css_relative_path = 'forms/css/' . $form_name . '.min.css';
$js_relative_path = 'forms/js/' . $form_name . '.min.js';

$css_url = CCSP_MAILER_PLUGIN_URL . 'assets/dist/public/' . $css_relative_path;
$js_url = CCSP_MAILER_PLUGIN_URL . 'assets/dist/public/' . $js_relative_path;
$css_file = CCSP_MAILER_PLUGIN_DIR . 'assets/dist/public/' . $css_relative_path;
$js_file = CCSP_MAILER_PLUGIN_DIR . 'assets/dist/public/' . $js_relative_path;
} else {
$css_url = CCSP_MAILER_PLUGIN_URL . 'assets/src/public/' . $css_relative_path;
$js_url = CCSP_MAILER_PLUGIN_URL . 'assets/src/public/' . $js_relative_path;
$css_file = CCSP_MAILER_PLUGIN_DIR . 'assets/src/public/' . $css_relative_path;
$js_file = CCSP_MAILER_PLUGIN_DIR . 'assets/src/public/' . $js_relative_path;
}

wp_enqueue_style(
'ccspmailer-' . $form_name,
$css_url,
array('ccspmailer-public'),
file_exists($css_file) ? (string) filemtime($css_file) : CCSP_MAILER_VERSION
);

wp_enqueue_script(
'ccspmailer-' . $form_name,
$js_url,
array('jquery', 'ccspmailer-public'),
file_exists($js_file) ? (string) filemtime($js_file) : CCSP_MAILER_VERSION,
true
);
}

$database = new CCSP_Mailer_Database();

$security_setting = $database->get_setting_op(
'subscription_form_security_enabled',
false
);

$embedded_provider = '';

if (is_array($security_setting)) {
$embedded_provider = isset($security_setting['provider'])
? sanitize_key((string) $security_setting['provider'])
: '';

$security_setting = $security_setting['enabled'] ?? false;
}

$form_security_enabled = filter_var(
$security_setting,
FILTER_VALIDATE_BOOLEAN
);

$provider_setting = $database->get_setting_op(
'subscription_form_security_provider',
''
);

if (is_array($provider_setting)) {
$provider_setting = $provider_setting['provider'] ?? '';
}

$recaptcha_provider = sanitize_key(
(string) ($provider_setting ?: $embedded_provider)
);

$recaptcha_site_key = sanitize_text_field(
(string) $database->get_setting_op(
'subscription_form_google_recaptcha_site_key',
''
)
);

$recaptcha_enabled = (
$form_security_enabled
&& 'google_recaptcha' === $recaptcha_provider
&& '' !== $recaptcha_site_key
);

wp_localize_script(
'ccspmailer-public',
'ccspmailer_ajax',
array(
'ajax_url' => admin_url('admin-ajax.php'),
'nonce' => wp_create_nonce('ccspmailer_nonce'),
'recaptcha_enabled' => $recaptcha_enabled,
'recaptcha_site_key' => $recaptcha_enabled
? $recaptcha_site_key
: '',
'messages' => array(
'success' => __('Thank you for subscribing!', 'ccsp-mailer'),
'error' => __('An error occurred. Please try again.', 'ccsp-mailer'),
'invalid_email' => __('Please enter a valid email address.', 'ccsp-mailer'),
'already_subscribed' => __('This email is already subscribed.', 'ccsp-mailer'),
),
)
);

if ($recaptcha_enabled) {
$recaptcha_url = add_query_arg(
'render',
rawurlencode($recaptcha_site_key),
'https://www.google.com/recaptcha/api.js'
);

wp_enqueue_script(
'ccspMailer-recaptcha',
esc_url($recaptcha_url),
array(),
null,
true
);
}
}

private function enqueue_email_template_assets() {
$type = isset($GLOBALS['ccspmailer_public_template_type'])
? $GLOBALS['ccspmailer_public_template_type']
: '';

$assets = array(
'confirmation_page' => array('confirmation_page', false),
'managepreference_page' => array('managepreference_page', true),
'unsubscribe_page' => array('unsubscribe_page', false),
'unsubscribe_page_detailed' => array('unsubscribe_page_detailed', true),
'viewinbrowser' => array('viewinbrowser', true),
);

if (!isset($assets[$type])) {
return;
}

$asset_name = $assets[$type][0];
$has_script = $assets[$type][1];

$css_relative = 'email_temp/css/' . $asset_name . '.css';
$css_file = CCSP_MAILER_PROD
? CCSP_MAILER_PLUGIN_DIR . 'assets/dist/public/email_temp/css/' . $asset_name . '.min.css'
: CCSP_MAILER_PLUGIN_DIR . 'assets/src/public/' . $css_relative;

$css_url = CCSP_MAILER_PROD
? CCSP_MAILER_PLUGIN_URL . 'assets/dist/public/email_temp/css/' . $asset_name . '.min.css'
: CCSP_MAILER_PLUGIN_URL . 'assets/src/public/' . $css_relative;

wp_enqueue_style(
'ccspmailer-' . $asset_name,
$css_url,
array(),
file_exists($css_file) ? (string) filemtime($css_file) : CCSP_MAILER_VERSION
);

if ($has_script) {
$js_relative = 'email_temp/js/' . $asset_name . '.js';
$js_file = CCSP_MAILER_PROD
? CCSP_MAILER_PLUGIN_DIR . 'assets/dist/public/email_temp/js/' . $asset_name . '.min.js'
: CCSP_MAILER_PLUGIN_DIR . 'assets/src/public/' . $js_relative;

$js_url = CCSP_MAILER_PROD
? CCSP_MAILER_PLUGIN_URL . 'assets/dist/public/email_temp/js/' . $asset_name . '.min.js'
: CCSP_MAILER_PLUGIN_URL . 'assets/src/public/' . $js_relative;

wp_enqueue_script(
'ccspmailer-' . $asset_name,
$js_url,
array(),
file_exists($js_file) ? (string) filemtime($js_file) : CCSP_MAILER_VERSION,
true
);
}

if ('unsubscribe_page_detailed' === $type) {

}

if ('managepreference_page' === $type && $has_script) {
$data = isset($GLOBALS['ccspmailer_manageprefs_data'])
? $GLOBALS['ccspmailer_manageprefs_data']
: array();

}

}

public function handle_subscription() {

if (!defined('DOING_AJAX') || !DOING_AJAX) {
wp_die(esc_html__('Invalid request.', 'ccsp-mailer'));
}

$nonce = isset( $_POST['ccspmailer_nonce'] ) && is_string( $_POST['ccspmailer_nonce'] )
? sanitize_text_field( wp_unslash( $_POST['ccspmailer_nonce'] ) )
: '';

if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'ccspmailer_subscribe' ) ) {
wp_send_json_error( __( 'Invalid request.', 'ccsp-mailer' ), 403 );
}

$database = new CCSP_Mailer_Database();

$form_security_enabled = $database->get_setting_op('subscription_form_security_enabled', 0) ? true : false;

if ($form_security_enabled) {
$form_security_provider = $database->get_setting_op('subscription_form_security_provider');

if($form_security_provider === 'google_recaptcha') {
$recaptcha_token = sanitize_text_field($_POST['g-recaptcha-response'] ?? '');
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$recaptcha_check = $this->verify_recaptcha($recaptcha_token, $ip);
if (is_wp_error($recaptcha_check)) {

;
wp_send_json_error(__('Invalid request.', 'ccsp-mailer'));
}
}
}

$email = sanitize_email($_POST['email'] ?? '');
if (empty($email) || !is_email($email) || strlen($email) > 60) {
wp_send_json_error(__('Please enter a valid email address (max 60 chars).', 'ccsp-mailer'));
}

$ip = $this->get_client_ip();

$rate_check = $this->check_rate_limits($email, $ip);
if (is_wp_error($rate_check)) {
;

wp_send_json_error(__('Too many requests. Please wait a few minutes and try again.', 'ccsp-mailer'));

}

$domain = strtolower(substr(strrchr($email, '@'), 1) ?: '');
if (empty($domain)) {
wp_send_json_error(__('Email domain appears invalid.', 'ccsp-mailer'));
}

$has_valid_dns = $this->email_domain_has_mx_or_a($domain);
if (! $has_valid_dns) {
;
wp_send_json_error(__('Email domain appears invalid.', 'ccsp-mailer'));
}

$first_name = sanitize_text_field($_POST['first_name'] ?? '');
$first_name = mb_substr($first_name, 0, 50);
if (strlen($first_name) > 50) {
wp_send_json_error(__('Name too long (max 50 chars).', 'ccsp-mailer'));
}
if(strlen($first_name) < 3) {
wp_send_json_error(__('Name too short (min 3 chars).', 'ccsp-mailer'));
}

$last_name = sanitize_text_field($_POST['last_name'] ?? '');
$last_name = mb_substr($last_name, 0, 50);
if (strlen($last_name) > 50) {
wp_send_json_error(__('Last name too long (max 50 chars).', 'ccsp-mailer'));
}

$lists = $_POST['lists'] ?? array();
if (!is_array($lists)) {
$lists = array();
}

if (empty($lists)) {
wp_send_json_error(__('NO List Selected', 'ccsp-mailer'));
}

$valid_list_ids = $this->validate_list_ids($lists);
if (is_wp_error($valid_list_ids)) {
wp_send_json_error(__('Invalid Not Allowed.', 'ccsp-mailer'));
}

$valid_list_ids = array_slice($valid_list_ids, 0, 10);

$subscriber = $database->get_subscriber_by_email($email);

if ($subscriber && $subscriber->status === 'active') {
wp_send_json_error(__('This email is already subscribed.', 'ccsp-mailer'));
}

if ($subscriber && $subscriber->status === 'pending') {

wp_send_json_error(__('This email is pending confirmation. Please check your inbox and confirm your subscription.', 'ccsp-mailer'));
}

$geo_details = $this->get_geo_details($ip);

$subscriber_data = array(
'email' => mb_substr($email, 0, 200),
'first_name' => mb_substr($first_name, 0, 50),
'last_name' => mb_substr($last_name, 0, 50),
'status' => $database->get_setting_op('double_optin_enabled') ? 'pending' : 'active',
'subscribed_at'=> current_time('mysql'),
'ip_address' => mb_substr($ip, 0, 45),
'country' => mb_substr($geo_details['country_name'] ?? '', 0, 100),
'country_code' => mb_substr($geo_details['country_code'] ?? '', 0, 10),
'city' => mb_substr($geo_details['city'] ?? '', 0, 100),
'state' => mb_substr($geo_details['region'] ?? '', 0, 100),
'latitude' => mb_substr($geo_details['latitude'] ?? '', 0, 20),
'longitude' => mb_substr($geo_details['longitude'] ?? '', 0, 20),
'user_agent' => mb_substr(sanitize_text_field($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
'referrer' => mb_substr(sanitize_text_field($_SERVER['HTTP_REFERER'] ?? ''), 0, 255),
'subscribe_token' => bin2hex(random_bytes(100)),
'unsubscribe_token' => bin2hex(random_bytes(100)),
'manage_preferences_token' => bin2hex(random_bytes(100)),
);

if ($subscriber) {
$subscriber_id = $subscriber->id;
$database->update_subscriber($subscriber_id, $subscriber_data);
} else {
$subscriber_id = $database->add_subscriber($subscriber_data);
}

foreach ($lists as $list_id) {
$database->add_subscriber_to_list($subscriber_id, $list_id);
}

$double_verify = $database->get_setting_op('double_optin_enabled') ? 'true' : 'false';

$double_verify = filter_var($double_verify, FILTER_VALIDATE_BOOLEAN);
if ($double_verify) {

$email_to = $email;
$email_subject =$database-> get_setting_op('double_optin_subject', 'Please confirm your Email!');
$email_preheader = $database->get_setting_op('double_optin_preheader', '');
$email_body = $database->get_setting_op('double_optin_body', 'Thank you for confirming your subscription. We are excited to have you with us!');

$this->send_confirmation_email_with_settings_meta($subscriber_id,$email_to,$email_subject, $email_preheader, $email_body);

wp_send_json_success(__('Please check your email to confirm your subscription.', 'ccsp-mailer'));
} else {

$email_to = $email;
$email_subject =$database-> get_setting_op('double_optin_after_confirmation_email_subject', 'Welcome to our Newsletter!');
$email_preheader = $database->get_setting_op('double_optin_after_confirmation_email_preheader', '');
$email_body = $database->get_setting_op('double_optin_after_confirmation_email_body', 'Thank you for confirming your subscription. We are excited to have you with us!');

$this->send_welcome_email_with_settings_meta($subscriber_id,$email_to,$email_subject, $email_preheader, $email_body);

wp_send_json_success(__('Thank you for subscribing!', 'ccsp-mailer'));

}
}

public function subscription_form_shortcode($atts) {

$defaults = array(
'form' => 'form1',
'lists' => '',
'title' => __('Subscribe to our newsletter', 'ccsp-mailer'),
'button_text' => __('Subscribe', 'ccsp-mailer'),
'show_name_fields' => 'true',
'redirect_url' => '',
'description' => '',
);

$atts = shortcode_atts($defaults, $atts, 'ccspmailer_form');

$form_name = sanitize_file_name($atts['form']);
if (empty($form_name) || !preg_match('/^form\d+$/', $form_name)) {
$form_name = 'form1';
}

$lists = array_filter(array_map('intval', explode(',', $atts['lists'])));

$form_file = CCSP_MAILER_PLUGIN_DIR . 'templates/forms/frontend/' . $form_name . '.php';

if (!file_exists($form_file) || !is_readable($form_file)) {
;
return '<div class="ccspmailer-error">' .
esc_html__('Form not found. Please check your shortcode parameters.', 'ccsp-mailer') .
'</div>';
}

ob_start();

try {

include $form_file;
} catch (Throwable $e) {
;
ob_end_clean();
return '<div class="ccspmailer-error">' .
esc_html__('Error loading form. Please try again later.', 'ccsp-mailer') .
'</div>';
}

return ob_get_clean();
}

private function email_domain_has_mx_or_a($domain) {
$domain = trim(strtolower($domain));
if ($domain === '') {
return false;
}

if (function_exists('checkdnsrr')) {
if (checkdnsrr($domain, 'MX')) {
return true;
}
} elseif (function_exists('dns_get_record')) {
$mx = dns_get_record($domain, DNS_MX);
if (!empty($mx)) {
return true;
}
}

if (function_exists('checkdnsrr')) {
if (checkdnsrr($domain, 'A') || checkdnsrr($domain, 'AAAA')) {
return true;
}
} elseif (function_exists('dns_get_record')) {
$a = dns_get_record($domain, DNS_A + DNS_AAAA);
if (!empty($a)) {
return true;
}
}

if (function_exists('gethostbyname')) {
$resolved = gethostbyname($domain);
if ($resolved !== $domain && filter_var($resolved, FILTER_VALIDATE_IP)) {
return true;
}
}

return false;
}

private function check_rate_limits($email, $ip) {

$database = new CCSP_Mailer_Database();

$db_settings_keys = array(
'subscription_form_rate_limit_per_ip_enabled',
'subscription_form_rate_limit_per_ip_max_attempts',
'subscription_form_rate_limit_per_ip_window_seconds',
'subscription_form_rate_limit_per_email_new_enabled',
'subscription_form_rate_limit_per_email_new_max_attempts',
'subscription_form_rate_limit_per_email_new_window_seconds',
'subscription_form_rate_limit_per_email_pending_enabled',
'subscription_form_rate_limit_per_email_pending_max_attempts',
'subscription_form_rate_limit_per_email_pending_window_seconds',
'subscription_form_rate_limit_per_email_active_enabled',
'subscription_form_rate_limit_per_email_active_max_attempts',
'subscription_form_rate_limit_per_email_active_window_seconds',
'subscription_form_rate_limit_global_hourly_enabled',
'subscription_form_rate_limit_global_hourly_max_requests'
);

$db_settings = $database->get_settings_op($db_settings_keys);

$RATE_LIMITS = array(

'per_ip' => array(
'enabled' => isset($db_settings['subscription_form_rate_limit_per_ip_enabled'])
? (bool) $db_settings['subscription_form_rate_limit_per_ip_enabled']
: true,
'window_seconds' => isset($db_settings['subscription_form_rate_limit_per_ip_window_seconds'])
? intval($db_settings['subscription_form_rate_limit_per_ip_window_seconds'])
: 60,
'max_attempts' => isset($db_settings['subscription_form_rate_limit_per_ip_max_attempts'])
? intval($db_settings['subscription_form_rate_limit_per_ip_max_attempts'])
: 5,
'description' => 'IP-based rate limit (prevents single IP flooding)'
),

'per_email_new' => array(
'enabled' => isset($db_settings['subscription_form_rate_limit_per_email_new_enabled'])
? (bool) $db_settings['subscription_form_rate_limit_per_email_new_enabled']
: true,
'window_seconds' => isset($db_settings['subscription_form_rate_limit_per_email_new_window_seconds'])
? intval($db_settings['subscription_form_rate_limit_per_email_new_window_seconds'])
: 86400,
'max_attempts' => isset($db_settings['subscription_form_rate_limit_per_email_new_max_attempts'])
? intval($db_settings['subscription_form_rate_limit_per_email_new_max_attempts'])
: 5,
'description' => 'Email-based rate limit for new subscribers'
),

'per_email_pending' => array(
'enabled' => isset($db_settings['subscription_form_rate_limit_per_email_pending_enabled'])
? (bool) $db_settings['subscription_form_rate_limit_per_email_pending_enabled']
: true,
'window_seconds' => isset($db_settings['subscription_form_rate_limit_per_email_pending_window_seconds'])
? intval($db_settings['subscription_form_rate_limit_per_email_pending_window_seconds'])
: 600,
'max_attempts' => isset($db_settings['subscription_form_rate_limit_per_email_pending_max_attempts'])
? intval($db_settings['subscription_form_rate_limit_per_email_pending_max_attempts'])
: 5,
'description' => 'Email-based rate limit for pending confirmations'
),

'per_email_active' => array(
'enabled' => isset($db_settings['subscription_form_rate_limit_per_email_active_enabled'])
? (bool) $db_settings['subscription_form_rate_limit_per_email_active_enabled']
: true,
'window_seconds' => isset($db_settings['subscription_form_rate_limit_per_email_active_window_seconds'])
? intval($db_settings['subscription_form_rate_limit_per_email_active_window_seconds'])
: 300,
'max_attempts' => isset($db_settings['subscription_form_rate_limit_per_email_active_max_attempts'])
? intval($db_settings['subscription_form_rate_limit_per_email_active_max_attempts'])
: 5,
'description' => 'Email-based rate limit for active subscribers'
),

'global_hourly' => array(
'enabled' => isset($db_settings['subscription_form_rate_limit_global_hourly_enabled'])
? (bool) $db_settings['subscription_form_rate_limit_global_hourly_enabled']
: true,
'window_seconds' => 3600,
'max_requests' => isset($db_settings['subscription_form_rate_limit_global_hourly_max_requests'])
? intval($db_settings['subscription_form_rate_limit_global_hourly_max_requests'])
: 500,
'description' => 'Global hourly limit (prevents overall system abuse)'
),

'burst_protection' => array(
'enabled' => true,
'burst_window_seconds' => 10,
'burst_max_requests' => 5,
'description' => 'Burst protection (detects rapid-fire submissions)'
)
);

$email = strtolower(trim($email ?? ''));
$ip = trim($ip ?? '');

if (empty($ip)) {
$ip = $this->get_client_ip();
}

if (!filter_var($ip, FILTER_VALIDATE_IP)) {
;
$ip = '0.0.0.0';
}

if (empty($email) || !is_email($email)) {
return new WP_Error(
'rate_limit_invalid_email',
__('Invalid email address provided.', 'ccsp-mailer')
);
}

$now_timestamp = time();
$subscriber = null;

try {
if (class_exists('CCSP_Mailer_Database')) {
$subscriber = $database->get_subscriber_by_email($email);

if ($subscriber) {
;
}
}
} catch (Throwable $e) {
;
$subscriber = null;
}

if ($RATE_LIMITS['burst_protection']['enabled']) {
$burst_key = 'ccspmailer_burst_' . md5($ip);
$burst_count = get_transient($burst_key) ?: 0;

if ($burst_count >= $RATE_LIMITS['burst_protection']['burst_max_requests']) {
;

return new WP_Error(
'rate_limit_burst',
__('Too many rapid requests detected. Please slow down and try again.', 'ccsp-mailer')
);
}

set_transient(
$burst_key,
$burst_count + 1,
$RATE_LIMITS['burst_protection']['burst_window_seconds']
);
}

if ($RATE_LIMITS['per_ip']['enabled']) {
$ip_key = 'ccspmailer_rate_ip_' . md5($ip);
$ip_data = get_transient($ip_key);
$ip_count = 0;
$ip_start_time = $now_timestamp;

if ($ip_data !== false) {
if (is_array($ip_data) && isset($ip_data['count'])) {
$ip_count = intval($ip_data['count']);
$ip_start_time = intval($ip_data['start_time'] ?? $now_timestamp);
} else {
$ip_count = intval($ip_data);
$ip_start_time = $now_timestamp - ($RATE_LIMITS['per_ip']['window_seconds'] - 30);
}
}

if ($ip_count >= $RATE_LIMITS['per_ip']['max_attempts']) {
$window_end = $ip_start_time + $RATE_LIMITS['per_ip']['window_seconds'];
$remaining_seconds = max(1, $window_end - $now_timestamp);

;

return new WP_Error(
'rate_limit_ip',
esc_html(
sprintf(
/* translators: %d: Number of seconds remaining before retry. */
__( 'Too many requests from your IP address. Please wait %d seconds before trying again.', 'ccsp-mailer' ),
$remaining_seconds
)
)
);

}

$ip_count++;
set_transient(
$ip_key,
array(
'count' => $ip_count,
'start_time' => $ip_start_time,
'last_attempt' => $now_timestamp
),
$RATE_LIMITS['per_ip']['window_seconds']
);

;
}

if ($RATE_LIMITS['per_email_new']['enabled'] ||
$RATE_LIMITS['per_email_pending']['enabled'] ||
$RATE_LIMITS['per_email_active']['enabled']) {

$email_key = 'ccspmailer_rate_email_' . md5($email);
$email_data = get_transient($email_key);
$email_count = 0;
$email_window = $RATE_LIMITS['per_email_new']['window_seconds'];
$email_max_attempts = $RATE_LIMITS['per_email_new']['max_attempts'];
$rate_limit_reason = 'new_subscriber';
$email_start_time = $now_timestamp;

if ($email_data !== false) {
if (is_array($email_data)) {
$email_count = intval($email_data['count'] ?? 0);
$email_start_time = intval($email_data['start_time'] ?? $now_timestamp);
} else {
$email_count = intval($email_data);
$email_start_time = $now_timestamp - ($RATE_LIMITS['per_email_new']['window_seconds'] - 30);
}
}

if ($subscriber) {
if ($subscriber->status === 'pending' && $RATE_LIMITS['per_email_pending']['enabled']) {
$email_window = $RATE_LIMITS['per_email_pending']['window_seconds'];
$email_max_attempts = $RATE_LIMITS['per_email_pending']['max_attempts'];
$rate_limit_reason = 'pending_subscriber';

;

} elseif ($subscriber->status === 'active' && $RATE_LIMITS['per_email_active']['enabled']) {
$email_window = $RATE_LIMITS['per_email_active']['window_seconds'];
$email_max_attempts = $RATE_LIMITS['per_email_active']['max_attempts'];
$rate_limit_reason = 'active_subscriber';

;
} else {

$email_window = $RATE_LIMITS['per_email_new']['window_seconds'];
$email_max_attempts = $RATE_LIMITS['per_email_new']['max_attempts'];
$rate_limit_reason = 'other_status_' . $subscriber->status;
}
}

if ($email_count >= $email_max_attempts) {
$window_end = $email_start_time + $email_window;
$remaining_seconds = max(1, $window_end - $now_timestamp);
$remaining_hours = intval($remaining_seconds / 3600);
$remaining_minutes = intval(($remaining_seconds % 3600) / 60);

$time_format = '';

if ( $remaining_hours > 0 ) {
$time_format = sprintf(
/* translators: %d: Number of hours remaining. */
_n( '%d hour', '%d hours', $remaining_hours, 'ccsp-mailer' ),
$remaining_hours
);
if ( $remaining_minutes > 0 ) {
$time_format .= ' ' . sprintf(
/* translators: %d: Number of minutes remaining. */
_n( 'and %d minute', 'and %d minutes', $remaining_minutes, 'ccsp-mailer' ),
$remaining_minutes
);
}
} else {
$time_format = sprintf(
/* translators: %d: Number of minutes remaining. */
_n( '%d minute', '%d minutes', $remaining_minutes, 'ccsp-mailer' ),
max( 1, $remaining_minutes )
);
}

;

if ($subscriber && $subscriber->status === 'active') {
return new WP_Error(
'rate_limit_email_active',
__('This email is already subscribed. Please check your inbox or manage your subscription preferences.', 'ccsp-mailer')
);
} elseif ($subscriber && $subscriber->status === 'pending') {
return new WP_Error(
'rate_limit_email_pending',
sprintf(
/* translators: %s: Formatted time remaining before the user can try again (e.g., "5 minutes"). */
__( 'A confirmation email has already been sent to this address. Please check your inbox and spam folder. Try again in %s.', 'ccsp-mailer' ),
$time_format
)

);
} else {
return new WP_Error(
'rate_limit_email_new',
sprintf(
/* translators: %s: Formatted time remaining before the user can try again (e.g., "5 minutes"). */
__( 'This email has been used to subscribe recently. Please try again in %s.', 'ccsp-mailer' ),
$time_format
)
);

}
}

$email_count++;
set_transient(
$email_key,
array(
'count' => $email_count,
'start_time' => $email_start_time,
'last_attempt' => $now_timestamp,
'status' => $subscriber ? $subscriber->status : 'unknown'
),
$email_window
);

;
}

if ($RATE_LIMITS['global_hourly']['enabled']) {
$global_key = 'ccspmailer_rate_global_' . gmdate('YmdH');
$global_data = get_transient($global_key);
$global_count = 0;

if ($global_data !== false) {
if (is_array($global_data)) {
$global_count = intval($global_data['count'] ?? 0);
} else {
$global_count = intval($global_data);
}
}

if ($global_count >= $RATE_LIMITS['global_hourly']['max_requests']) {
;

return new WP_Error(
'rate_limit_global',
__('Our server is experiencing high traffic. Please try again in a few moments.', 'ccsp-mailer')
);
}

$global_count++;
set_transient(
$global_key,
array(
'count' => $global_count,
'hour' => gmdate('YmdH'),
'requests' => array()
),
$RATE_LIMITS['global_hourly']['window_seconds']
);

;
}

;

return true;
}

private function verify_recaptcha($token, $remote_ip = '') {
if (empty($token)) {
return new WP_Error('recaptcha_missing', __('reCAPTCHA token missing. Please try again.', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();

$secret = $database->get_setting_op('subscription_form_google_recaptcha_secret_key');

if (empty($secret)) {
return new WP_Error('recaptcha_not_configured', __('reCAPTCHA not configured on site.', 'ccsp-mailer'));
}

$response = wp_remote_post('https://www.google.com/recaptcha/api/siteverify', array(
'body' => array(
'secret' => $secret,
'response' => $token,
'remoteip' => $remote_ip
),
'timeout' => 10,
));

if (is_wp_error($response)) {
return new WP_Error('recaptcha_request_failed', __('Failed to validate reCAPTCHA.', 'ccsp-mailer'));
}

$body = wp_remote_retrieve_body($response);
$data = json_decode($body, true);
if (!is_array($data)) {
return new WP_Error('recaptcha_invalid_response', __('Invalid response from reCAPTCHA server.', 'ccsp-mailer'));
}

if (empty($data['success']) || $data['success'] !== true) {

$codes = isset($data['error-codes']) ? implode(', ', (array)$data['error-codes']) : '';
;
return new WP_Error('recaptcha_failed', __('reCAPTCHA verification failed. Please try again.', 'ccsp-mailer') );
}

$score_threshold = 0.5;
$score = isset($data['score']) ? floatval($data['score']) : 0.0;
if ($score < $score_threshold) {
;
return new WP_Error('recaptcha_failed', __('reCAPTCHA score too low. Please try again.', 'ccsp-mailer'));
}

if (!empty($data['action']) && $data['action'] !== 'subscribe') {

;
}

return true;
}

private function get_client_ip() {
$ip_keys = array('HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR');

foreach ($ip_keys as $key) {
if (array_key_exists($key, $_SERVER) === true) {
foreach (explode(',', $_SERVER[$key]) as $ip) {
$ip = trim($ip);
if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
return $ip;
}
}
}
}

return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

private function send_confirmation_email($subscriber_id, $email) {
$database = new CCSP_Mailer_Database();
$subscriber = $database->get_subscriber_by_id($subscriber_id);
if (!$subscriber) {
;
return;
}

$unique_id = $subscriber->unique_id;
$token = $subscriber->subscribe_token;

$confirmation_link = add_query_arg(array(
'action' => 'ccspmailer_confirm',
'verify' => $unique_id,
'code' => $token
), home_url('/'));

$content_body = '
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background-color:#f4f5f7;padding:40px 0;font-family:Arial,sans-serif;">
<tr>
<td align="center">
<table width="600" cellpadding="0" cellspacing="0" role="presentation" style="background-color:#ffffff;border-radius:12px;box-shadow:0 6px 18px rgba(0,0,0,0.08);overflow:hidden;">
<tr>
<td style="padding:40px 40px 20px 40px;text-align:center;">
<h1 style="font-size:24px;margin:0;color:#333333;">Confirm Your Subscription</h1>
</td>
</tr>
<tr>
<td style="padding:0 40px 20px 40px;text-align:center;">
<p style="font-size:16px;line-height:1.6;color:#555555;margin:0;">
Hi ' . esc_html($subscriber->first_name ?: 'there') . ',<br><br>
We are excited to have you join our mailing list! Please confirm your subscription by clicking the button below.
</p>
</td>
</tr>
<tr>
<td style="padding:30px 40px;text-align:center;">
<a href="' . esc_url($confirmation_link) . '"
style="background-color:#4F46E5;color:#ffffff;text-decoration:none;
padding:14px 32px;border-radius:8px;font-size:16px;
display:inline-block;font-weight:bold;">
Confirm Subscription
</a>
</td>
</tr>
<tr>
<td style="padding:0 40px 40px 40px;text-align:center;">
<p style="font-size:14px;line-height:1.5;color:#888888;margin:0;">
If the button above does not work, copy and paste this link into your browser:<br>
<a href="' . esc_url($confirmation_link) . '" style="color:#4F46E5;word-break:break-all;text-decoration:none;">' . esc_html($confirmation_link) . '</a>
</p>
</td>
</tr>
<tr>
<td style="background-color:#f9fafb;padding:15px;text-align:center;border-top:1px solid #eee;">
<p style="font-size:12px;color:#999999;margin:0;">
You are receiving this email because you requested to subscribe. If this was not you, please ignore this mail.
</p>
</td>
</tr>
</table>
</td>
</tr>
</table>';

$recipient_data = array(
'to_email' => $email,
);
$email_data = array(
'recipient_name' => ! empty( $subscriber['first_name'] ) ? sanitize_text_field( $subscriber['first_name'] ) : __( 'Subscriber', 'ccsp-mailer' ),
'subject' => __( 'Please confirm your subscription', 'ccsp-mailer' ),
'preheader' => '',
'title' => __( 'Confirm Your Subscription', 'ccsp-mailer' ),
'content' => $content_body,
);

send_universal_email('confirmation', $recipient_data, $email_data);
}

public function send_confirmation_email_with_settings_meta($subscriber_id,$email_to, $email_subject, $email_preheader, $email_body) {
$email_sender = new CCSP_Mailer_Email_Sender();

$ccsp_mailer = new CCSP_Mailer();

$email_subject = $ccsp_mailer->replace_merge_tags($email_subject, $subscriber_id);

$email_body = $ccsp_mailer->replace_merge_tags($email_body, $subscriber_id);

$email = array(
'email_to' => $email_to,
'recipient_name' => '',
'email_subject' => $email_subject,
'email_preheader' => $email_preheader,
'email_body' => $email_body,
'reply_to_email' => '',
'reply_to_name' => ''
);

$result = $email_sender->send_email($email);
if (is_wp_error($result)) {
;
} else {
;

$database = new CCSP_Mailer_Database();
$database->log_activity([
'subscriber_id' => $subscriber_id,
'campaign_id' => null,
'actor' => 'System',
'action' => 'confirmation_email_sent',
'description' => 'Confirmation email sent to subscriber',
'metadata' => [
'email_to' => $email_to,
'subject' => $email_subject
],
'type' => 'email',
'severity' => 'info'
]);
}

}

public function send_welcome_email_with_settings_meta($subscriber_id,$email_to, $email_subject, $email_preheader, $email_body) {
$email_sender = new CCSP_Mailer_Email_Sender();

$ccsp_mailer = new CCSP_Mailer();

$email_subject = $ccsp_mailer->replace_merge_tags($email_subject, $subscriber_id);

$email_body = $ccsp_mailer->replace_merge_tags($email_body, $subscriber_id);

$email = array(
'email_to' => $email_to,
'recipient_name' => '',
'email_subject' => $email_subject,
'email_preheader' => $email_preheader,
'email_body' => $email_body,
'reply_to_email' => '',
'reply_to_name' => ''
);

$result = $email_sender->send_email($email);
if (is_wp_error($result)) {
;
} else {
;

$database = new CCSP_Mailer_Database();
$database->log_activity([
'subscriber_id' => $subscriber_id,
'campaign_id' => null,
'actor' => 'System',
'action' => 'welcome_email_sent',
'description' => 'Welcome email sent to subscriber',
'metadata' => [
'email_to' => $email_to,
'subject' => $email_subject
],
'type' => 'email',
'severity' => 'info'
]);
}

}

private function validate_list_ids($list_ids) {
if (empty($list_ids) || !is_array($list_ids)) {
return new WP_Error('invalid_list_ids', __('List IDs are required and must be an array.', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$valid_list_ids = array();

foreach ($list_ids as $list_id) {
$list = $database->get_list_by_id($list_id);
if ($list && $list->visibility === 'public') {
$valid_list_ids[] = $list_id;
} else {
;
}
}

if (empty($valid_list_ids)) {
return new WP_Error('no_valid_lists', __('No valid public lists found for the provided IDs.', 'ccsp-mailer'));
}

return $valid_list_ids;
}

public function handle_smartlink_action($smart_link_id, $smart_link_slug, $subscriber_id, $campaign_id = null) {
if (empty($subscriber_id) || empty($smart_link_slug)) {
return;
}

$smart_link = null;

if (!$smart_link && !empty($smart_link_slug)) {
$smart_link = $this->database->get_smartlink_by_code($smart_link_slug);
}

if (!$smart_link) {
;
return;
}

$actions = !empty($smart_link->actions) ? json_decode($smart_link->actions, true) : array();
if (!is_array($actions)) {
$actions = array();
}

$context = array(

'smart_link_slug' => $smart_link->slug,
'smart_link_title' => $smart_link->title ?? '',
'campaign_id' => $campaign_id ?: null,
);

$execution_results = array();

try {
if (!empty($actions['add_tags']['enabled'])) {
$execution_results['add_tags'] = $this->smartlink_add_tags(
$subscriber_id,
$actions['add_tags']['tag_ids'] ?? array(),
$context
);
}

if (!empty($actions['remove_tags']['enabled'])) {
$execution_results['remove_tags'] = $this->smartlink_remove_tags(
$subscriber_id,
$actions['remove_tags']['tag_ids'] ?? array(),
$context
);
}

if (!empty($actions['add_lists']['enabled'])) {
$execution_results['add_lists'] = $this->smartlink_add_lists(
$subscriber_id,
$actions['add_lists']['list_ids'] ?? array(),
$context
);
}

if (!empty($actions['remove_lists']['enabled'])) {
$execution_results['remove_lists'] = $this->smartlink_remove_lists(
$subscriber_id,
$actions['remove_lists']['list_ids'] ?? array(),
$context
);
}

if (!empty($actions['engagement_score']['enabled'])) {
$execution_results['engagement_score'] = $this->smartlink_add_engagement_score(
$subscriber_id,
intval($actions['engagement_score']['points'] ?? 0),
$context
);
}

$log_severity = in_array('failed', wp_list_pluck($execution_results, 'status'), true)
? 'warning'
: 'info';

$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'campaign_id' => $campaign_id ?: null,
'actor' => 'System',
'action' => 'smartlink_actions_executed',
'description' => sprintf(
'Executed smartlink actions for smartlink "%s" (%s)',
esc_html($smart_link->title ?? ''),
esc_html($smart_link->slug ?? '')
),
'metadata' => array(

'smart_link_slug' => $smart_link->slug,
'smart_link_title' => $smart_link->title ?? '',
'action_payload' => $actions,
'execution_results' => $execution_results,
),
'type' => 'email_event',
'severity' => $log_severity,
));
} catch (Throwable $e) {
;
$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'campaign_id' => $campaign_id ?: null,
'actor' => 'System',
'action' => 'smartlink_actions_failed',
'description' => 'Exception while executing smartlink actions',
'metadata' => array(

'smart_link_slug' => $smart_link->slug,
'error' => $e->getMessage(),
'stack' => $e->getTraceAsString(),
),
'type' => 'email_event',
'severity' => 'error',
));
}
}

private function smartlink_add_tags($subscriber_id, $tag_ids = array(), $context = array()) {
$wpdb = $this->database->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_subscriber_tags';

$tag_ids = array_filter(array_map('intval', (array) $tag_ids), function($id) { return $id > 0; });

if (empty($tag_ids)) {
return array('status' => 'skipped', 'reason' => 'no_valid_tag_ids');
}

$added = 0;
$existing = 0;
$errors = array();

foreach ($tag_ids as $tag_id) {
try {
$exists = $wpdb->get_var($wpdb->prepare(
"SELECT id FROM {$table} WHERE subscriber_id = %d AND tag_id = %d",
$subscriber_id,
$tag_id
));

if ($exists) {
$existing++;
$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'campaign_id' => $context['campaign_id'] ?? null,
'actor' => 'System',
'action' => 'smartlink_tag_already_assigned',
'description' => sprintf('Subscriber already has tag ID %d, skipping add.', $tag_id),
'metadata' => array_merge($context, array('tag_id' => $tag_id)),
'type' => 'email_event',
'severity' => 'info',
));
continue;
}

$result = $wpdb->insert(
$table,
array(
'subscriber_id' => $subscriber_id,
'tag_id' => $tag_id
),
array('%d', '%d')
);

if ($result === false) {
$errors[] = $wpdb->last_error;
$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'campaign_id' => $context['campaign_id'] ?? null,
'actor' => 'System',
'action' => 'smartlink_tag_add_failed',
'description' => sprintf('Failed to add tag ID %d to subscriber.', $tag_id),
'metadata' => array_merge($context, array(
'tag_id' => $tag_id,
'error' => $wpdb->last_error,
)),
'type' => 'email_event',
'severity' => 'error',
));
} else {
$added++;
$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'campaign_id' => $context['campaign_id'] ?? null,
'actor' => 'System',
'action' => 'smartlink_tag_added',
'description' => sprintf('Added tag ID %d to subscriber.', $tag_id),
'metadata' => array_merge($context, array('tag_id' => $tag_id)),
'type' => 'email_event',
'severity' => 'info',
));
}
} catch (Throwable $e) {
$errors[] = $e->getMessage();
$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'campaign_id' => $context['campaign_id'] ?? null,
'actor' => 'System',
'action' => 'smartlink_tag_add_exception',
'description' => sprintf('Exception while adding tag ID %d.', $tag_id),
'metadata' => array_merge($context, array(
'tag_id' => $tag_id,
'error' => $e->getMessage(),
)),
'type' => 'email_event',
'severity' => 'error',
));
}
}

return array(
'status' => empty($errors) ? 'success' : 'failed',
'added' => $added,
'existing' => $existing,
'errors' => $errors,
);
}

private function smartlink_remove_tags($subscriber_id, $tag_ids = array(), $context = array()) {
$wpdb = $this->database->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_subscriber_tags';

$tag_ids = array_filter(array_map('intval', (array) $tag_ids), function($id) { return $id > 0; });

if (empty($tag_ids)) {
return array('status' => 'skipped', 'reason' => 'no_valid_tag_ids');
}

$removed = 0;
$missing = 0;
$errors = array();

foreach ($tag_ids as $tag_id) {
try {
$exists = $wpdb->get_var($wpdb->prepare(
"SELECT id FROM {$table} WHERE subscriber_id = %d AND tag_id = %d",
$subscriber_id,
$tag_id
));

if (!$exists) {
$missing++;
$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'campaign_id' => $context['campaign_id'] ?? null,
'actor' => 'System',
'action' => 'smartlink_tag_not_assigned',
'description' => sprintf('Subscriber does not have tag ID %d, nothing to remove.', $tag_id),
'metadata' => array_merge($context, array('tag_id' => $tag_id)),
'type' => 'email_event',
'severity' => 'info',
));
continue;
}

$result = $wpdb->delete(
$table,
array(
'subscriber_id' => $subscriber_id,
'tag_id' => $tag_id
),
array('%d', '%d')
);

if ($result === false) {
$errors[] = $wpdb->last_error;
$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'campaign_id' => $context['campaign_id'] ?? null,
'actor' => 'System',
'action' => 'smartlink_tag_remove_failed',
'description' => sprintf('Failed to remove tag ID %d from subscriber.', $tag_id),
'metadata' => array_merge($context, array(
'tag_id' => $tag_id,
'error' => $wpdb->last_error,
)),
'type' => 'email_event',
'severity' => 'error',
));
} else {
$removed++;
$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'campaign_id' => $context['campaign_id'] ?? null,
'actor' => 'System',
'action' => 'smartlink_tag_removed',
'description' => sprintf('Removed tag ID %d from subscriber.', $tag_id),
'metadata' => array_merge($context, array('tag_id' => $tag_id)),
'type' => 'email_event',
'severity' => 'info',
));
}
} catch (Throwable $e) {
$errors[] = $e->getMessage();
$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'campaign_id' => $context['campaign_id'] ?? null,
'actor' => 'System',
'action' => 'smartlink_tag_remove_exception',
'description' => sprintf('Exception while removing tag ID %d.', $tag_id),
'metadata' => array_merge($context, array(
'tag_id' => $tag_id,
'error' => $e->getMessage(),
)),
'type' => 'email_event',
'severity' => 'error',
));
}
}

return array(
'status' => empty($errors) ? 'success' : 'failed',
'removed' => $removed,
'missing' => $missing,
'errors' => $errors,
);
}

private function smartlink_add_lists($subscriber_id, $list_ids = array(), $context = array()) {
$wpdb = $this->database->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_subscriber_lists';

$list_ids = array_filter(array_map('intval', (array) $list_ids), function($id) { return $id > 0; });

if (empty($list_ids)) {
return array('status' => 'skipped', 'reason' => 'no_valid_list_ids');
}

$added = 0;
$existing = 0;
$errors = array();

foreach ($list_ids as $list_id) {
try {
$exists = $wpdb->get_var($wpdb->prepare(
"SELECT id FROM {$table} WHERE subscriber_id = %d AND list_id = %d",
$subscriber_id,
$list_id
));

if ($exists) {
$existing++;
$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'campaign_id' => $context['campaign_id'] ?? null,
'actor' => 'System',
'action' => 'smartlink_list_already_assigned',
'description' => sprintf('Subscriber already belongs to list ID %d, skipping add.', $list_id),
'metadata' => array_merge($context, array('list_id' => $list_id)),
'type' => 'email_event',
'severity' => 'info',
));
continue;
}

$result = $wpdb->insert(
$table,
array(
'subscriber_id' => $subscriber_id,
'list_id' => $list_id
),
array('%d', '%d')
);

if ($result === false) {
$errors[] = $wpdb->last_error;
$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'campaign_id' => $context['campaign_id'] ?? null,
'actor' => 'System',
'action' => 'smartlink_list_add_failed',
'description' => sprintf('Failed to add subscriber to list ID %d.', $list_id),
'metadata' => array_merge($context, array(
'list_id' => $list_id,
'error' => $wpdb->last_error,
)),
'type' => 'email_event',
'severity' => 'error',
));
} else {
$added++;
$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'campaign_id' => $context['campaign_id'] ?? null,
'actor' => 'System',
'action' => 'smartlink_list_added',
'description' => sprintf('Added subscriber to list ID %d.', $list_id),
'metadata' => array_merge($context, array('list_id' => $list_id)),
'type' => 'email_event',
'severity' => 'info',
));
}
} catch (Throwable $e) {
$errors[] = $e->getMessage();
$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'campaign_id' => $context['campaign_id'] ?? null,
'actor' => 'System',
'action' => 'smartlink_list_add_exception',
'description' => sprintf('Exception while adding subscriber to list ID %d.', $list_id),
'metadata' => array_merge($context, array(
'list_id' => $list_id,
'error' => $e->getMessage(),
)),
'type' => 'email_event',
'severity' => 'error',
));
}
}

return array(
'status' => empty($errors) ? 'success' : 'failed',
'added' => $added,
'existing' => $existing,
'errors' => $errors,
);
}

private function smartlink_remove_lists($subscriber_id, $list_ids = array(), $context = array()) {
$wpdb = $this->database->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_subscriber_lists';

$list_ids = array_filter(array_map('intval', (array) $list_ids), function($id) { return $id > 0; });

if (empty($list_ids)) {
return array('status' => 'skipped', 'reason' => 'no_valid_list_ids');
}

$removed = 0;
$missing = 0;
$errors = array();

foreach ($list_ids as $list_id) {
try {
$exists = $wpdb->get_var($wpdb->prepare(
"SELECT id FROM {$table} WHERE subscriber_id = %d AND list_id = %d",
$subscriber_id,
$list_id
));

if (!$exists) {
$missing++;
$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'campaign_id' => $context['campaign_id'] ?? null,
'actor' => 'System',
'action' => 'smartlink_list_not_assigned',
'description' => sprintf('Subscriber does not belong to list ID %d, nothing to remove.', $list_id),
'metadata' => array_merge($context, array('list_id' => $list_id)),
'type' => 'email_event',
'severity' => 'info',
));
continue;
}

$result = $wpdb->delete(
$table,
array(
'subscriber_id' => $subscriber_id,
'list_id' => $list_id
),
array('%d', '%d')
);

if ($result === false) {
$errors[] = $wpdb->last_error;
$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'campaign_id' => $context['campaign_id'] ?? null,
'actor' => 'System',
'action' => 'smartlink_list_remove_failed',
'description' => sprintf('Failed to remove subscriber from list ID %d.', $list_id),
'metadata' => array_merge($context, array(
'list_id' => $list_id,
'error' => $wpdb->last_error,
)),
'type' => 'email_event',
'severity' => 'error',
));
} else {
$removed++;
$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'campaign_id' => $context['campaign_id'] ?? null,
'actor' => 'System',
'action' => 'smartlink_list_removed',
'description' => sprintf('Removed subscriber from list ID %d.', $list_id),
'metadata' => array_merge($context, array('list_id' => $list_id)),
'type' => 'email_event',
'severity' => 'info',
));
}
} catch (Throwable $e) {
$errors[] = $e->getMessage();
$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'campaign_id' => $context['campaign_id'] ?? null,
'actor' => 'System',
'action' => 'smartlink_list_remove_exception',
'description' => sprintf('Exception while removing subscriber from list ID %d.', $list_id),
'metadata' => array_merge($context, array(
'list_id' => $list_id,
'error' => $e->getMessage(),
)),
'type' => 'email_event',
'severity' => 'error',
));
}
}

return array(
'status' => empty($errors) ? 'success' : 'failed',
'removed' => $removed,
'missing' => $missing,
'errors' => $errors,
);
}
private function smartlink_add_engagement_score($subscriber_id, $points = 0) {
$points = intval($points);

if ($points <= 0) {
return array('status' => 'skipped', 'reason' => 'zero_points');
}

$wpdb = $this->database->get_wpdb();
$result = $wpdb->query($wpdb->prepare(
"UPDATE {$wpdb->prefix}ccspmailer_subscribers
SET total_points = total_points + %d
WHERE id = %d",
$points,
$subscriber_id
));

if ($result === false) {
return array(
'status' => 'failed',
'points' => $points,
'error' => $wpdb->last_error,
);
}

return array(
'status' => 'success',
'points' => $points,
'rows' => $result,
);
}

}