<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Analytics_Vue
{
public function __construct()
{
add_action('wp_ajax_ccspmailer_admin_analytics_data', array($this, 'handle_analytics_data'));
}
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin database tables and dynamically constructed prepared SQL queries.

public function handle_analytics_data()
{

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error('Unauthorized', 403);
return;
}

$action = isset($_POST['admin_analytics_action']) ? sanitize_text_field($_POST['admin_analytics_action']) : (isset($_GET['admin_analytics_action']) ? sanitize_text_field($_GET['admin_analytics_action']) : '');

switch ($action) {

case 'get_dashboard_admin_info':
$this->get_dashboard_admin_info();
break;

case 'get_dashboard_stats':
$this->get_dashboard_stats();
break;

case'get_dashboard_chart_data':
$this->get_dashboard_chart_data();
break;
case 'get_dashboard_email_performance':
$this->get_dashboard_email_performance();
break;
case 'get_dashboard_getting_started':
$this->get_dashboard_getting_started();
break;
case 'get_dashboard_recent_campaigns':
$this->get_dashboard_recent_campaigns();
break;
case 'get_dashboard_recent_subscribers':
$this->get_dashboard_recent_subscribers();
break;
case 'get_dashboard_automation_activity':
$this->get_dashboard_automation_activity();
break;

case 'get_dashboard_push_notification_stats':
$this->get_dashboard_push_notification_stats();
break;

case 'get_dashboard_automation_stats':
$this->get_dashboard_automation_stats();
break;

case 'get_dashboard_recent_activities':
$this->get_dashboard_recent_activities();
break;

case 'get_normal_campaign_analytics':
$this->get_normal_campaign_analytics();
break;
case 'get_campaign_charts':
$this->get_campaign_charts();
break;
case 'get_campaign_recipients':
$this->get_campaign_recipients();
break;
case 'get_campaign_activity':
$this->get_campaign_activity();
break;
case 'get_campaign_template':
$this->get_campaign_template();
break;

case 'get_recurring_campaign_stats':
$this->get_recurring_campaign_stats();
break;

case 'get_recurring_campaign_charts':
$this->get_recurring_campaign_charts();
break;

case 'get_recurring_campaign_runs':
$this->get_recurring_campaign_runs();
break;

case 'get_recurring_campaign_activity':
$this->get_recurring_campaign_activity();
break;

case 'get_recurring_campaign_template':
$this->get_recurring_campaign_template();
break;

case 'get_recurring_campaign_ab_geo_distribution':
$this->get_recurring_campaign_ab_geo_distribution();
break;

case 'get_sequence_stats':
$this->get_sequence_stats();
break;

case 'get_sequence_steps':
$this->get_sequence_steps();
break;

case 'get_sequence_activity':
$this->get_sequence_activity();
break;

case 'get_sequence_recipients':
$this->get_sequence_recipients();
break;

case 'get_sequence_charts':
$this->get_sequence_charts();
break;
case 'get_sequence_templates':
$this->get_sequence_templates();
break;

case 'get_outgoing_webhook_overview':
$this->get_outgoing_webhook_overview();
break;

case 'get_outgoing_webhook_destinations':
$this->get_outgoing_webhook_destinations();
break;

case 'get_outgoing_webhook_failures':
$this->get_outgoing_webhook_failures();
break;

case 'get_outgoing_webhook_queue_analytics':
$this->get_outgoing_webhook_queue_analytics();
break;

case 'get_outgoing_webhook_delivery_analytics':
$this->get_outgoing_webhook_delivery_analytics();
break;

case 'get_incoming_webhook_overview':
$this->get_incoming_webhook_overview();
break;

case 'get_incoming_webhook_sources':
$this->get_incoming_webhook_sources();
break;

case 'get_incoming_webhook_event_types':
$this->get_incoming_webhook_event_types();
break;

case 'get_incoming_webhook_queue_analytics':
$this->get_incoming_webhook_queue_analytics();
break;

case 'get_incoming_webhook_failures':
$this->get_incoming_webhook_failures();
break;

case 'get_smartlink_analytics':
$this->get_smartlink_analytics();
break;

default:
wp_send_json_error('Invalid Analytics Action', 400);
}
}

public function get_dashboard_admin_info() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$current_user = wp_get_current_user();

if (!$current_user->ID) {
wp_send_json_error(__('User not found', 'ccsp-mailer'));
}

$admin_name = trim($current_user->first_name . ' ' . $current_user->last_name);
if (empty($admin_name)) {
$admin_name = $current_user->display_name;
}
if (empty($admin_name)) {
$admin_name = $current_user->user_login;
}

$admin_email = $current_user->user_email;

$avatar_url = get_avatar_url($current_user, array('size' => 128));

if (class_exists('CCSP_Spa')
&& method_exists('CCSP_Spa', 'get_user_avatar_url')
) {
$avatar_url = CCSP_Spa::get_user_avatar_url($current_user, 128);
}

$initials = '';
if (!empty($current_user->first_name) && !empty($current_user->last_name)) {
$initials = strtoupper($current_user->first_name[0] . $current_user->last_name[0]);
} elseif (!empty($current_user->display_name)) {
$names = explode(' ', $current_user->display_name);
$initials = strtoupper($names[0][0] . (isset($names[1][0]) ? $names[1][0] : $names[0][1]));
} else {
$initials = strtoupper(substr($current_user->user_login, 0, 2));
}

$color_map = array(
'#3b82f6',
'#10b981',
'#f59e0b',
'#ef4444',
'#8b5cf6',
'#06b6d4',
'#ec4899',
'#14b8a6'
);

$email_hash = ord($admin_email[0]);
$avatar_bg_color = $color_map[$email_hash % count($color_map)];

wp_send_json_success(array(
'admin_name' => $admin_name,
'admin_email' => $admin_email,
'admin_initials' => $initials,
'avatar_url' => $avatar_url,
'avatar_bg_color' => $avatar_bg_color,
'first_name' => $current_user->first_name,
'last_name' => $current_user->last_name,
'user_id' => $current_user->ID
));
}

public function get_dashboard_stats() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$total_subs = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_subscribers WHERE status = 'active'"
));

$emails_sent = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics WHERE event_type = 'sent'"
));

$total_delivered = intval($wpdb->get_var(
"SELECT COUNT(DISTINCT subscriber_id) FROM {$wpdb->prefix}ccspmailer_analytics WHERE event_type = 'sent' and is_delivered = 1"
));

$opened_emails = intval($wpdb->get_var(
"SELECT COUNT(DISTINCT subscriber_id) FROM {$wpdb->prefix}ccspmailer_analytics WHERE event_type = 'opened'"
));
$open_rate = $total_delivered > 0 ? round(($opened_emails / $total_delivered) * 100, 1) : 0;

$clicked_emails = intval($wpdb->get_var(
"SELECT COUNT(DISTINCT subscriber_id) FROM {$wpdb->prefix}ccspmailer_analytics WHERE event_type = 'clicked'"
));
$click_rate = $total_delivered > 0 ? round(($clicked_emails / $total_delivered) * 100, 1) : 0;

$last_month_subs = (int) $wpdb->get_var(
"SELECT COUNT(*)
FROM {$wpdb->prefix}ccspmailer_subscribers
WHERE status = 'active'
AND subscribed_at < DATE_SUB(NOW(), INTERVAL 30 DAY)"
);

$subs_change = $last_month_subs > 0 ? round((($total_subs - $last_month_subs) / $last_month_subs) * 100, 1) : 0;

$last_month_sent = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics WHERE event_type = 'sent' AND event_timestamp < DATE_SUB(NOW(), INTERVAL 30 DAY)"
));
$sent_change = $last_month_sent > 0 ? round((($emails_sent - $last_month_sent) / $last_month_sent) * 100, 1) : 0;

$stats = array(
array(
'id' => 1,
'label' => 'Total Subscribers',
'value' => $total_subs,
'icon' => 'fas fa-users',
'color' => '#0d9488',
'change' => ($subs_change >= 0 ? '+' : '') . $subs_change . '%'
),
array(
'id' => 2,
'label' => 'Emails Sent',
'value' => $emails_sent,
'icon' => 'fas fa-paper-plane',
'color' => '#3b82f6',
'change' => ($sent_change >= 0 ? '+' : '') . $sent_change . '%'
),
array(
'id' => 3,
'label' => 'Open Rate',
'value' => $open_rate . '%',
'icon' => 'fas fa-envelope-open',
'color' => '#6366f1',
'change' => '+0%'
),
array(
'id' => 4,
'label' => 'Click Rate',
'value' => $click_rate . '%',
'icon' => 'fas fa-mouse-pointer',
'color' => '#f59e0b',
'change' => '+0%'
)
);

wp_send_json_success($stats);
}

public function get_dashboard_chart_data() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$type = sanitize_text_field($_POST['type'] ?? 'subscriber');
$days = intval($_POST['days'] ?? 30);
$days = max(1, min(365, $days));

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$dates = array();
$today = new DateTime();
for ($i = $days - 1; $i >= 0; $i--) {
$date = clone $today;
$date->modify("-{$i} days");
$dates[] = $date->format('Y-m-d');
}

switch($type) {
case 'subscriber':
$label = 'New Subscribers';
$data = array();
foreach ($dates as $date) {
$count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_subscribers
WHERE DATE(subscribed_at) = %s AND status = 'active'",
$date
)));
$data[] = $count;
}
break;

case 'sending':
$label = 'Emails Sent';
$data = array();
foreach ($dates as $date) {
$count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(id) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE event_type = 'sent' AND DATE(event_timestamp) = %s",
$date
)));

$data[] = $count;
}
break;

case 'opens':
$label = 'Email Opens';
$data = array();
foreach ($dates as $date) {
$count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE event_type = 'opened' AND DATE(event_timestamp) = %s",
$date
)));
$data[] = $count;
}
break;

case 'clicks':
$label = 'Link Clicks';
$data = array();
foreach ($dates as $date) {
$count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE event_type = 'clicked' AND DATE(event_timestamp) = %s",
$date
)));
$data[] = $count;
}
break;

default:
wp_send_json_error(__('Invalid chart type', 'ccsp-mailer'));
return;
}

wp_send_json_success(array(
'dates' => $dates,
'data' => $data,
'label' => $label
));
}

public function get_dashboard_email_performance() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$sent = intval($wpdb->get_var(
"SELECT SUM(sent_count) FROM {$wpdb->prefix}ccspmailer_campaigns WHERE campaign_status IN ('completed', 'sending', 'sent')"
));

$delivered = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics WHERE event_type = 'sent' AND is_delivered = 1"
));

$opened = intval($wpdb->get_var(
"SELECT COUNT(DISTINCT subscriber_id) FROM {$wpdb->prefix}ccspmailer_analytics WHERE event_type = 'opened'"
));

$clicked = intval($wpdb->get_var(
"SELECT COUNT(DISTINCT subscriber_id) FROM {$wpdb->prefix}ccspmailer_analytics WHERE event_type = 'clicked'"
));

$bounced = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics WHERE event_type = 'bounced'"
));

$unsubscribed = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics WHERE event_type = 'unsubscribed'"
));

$complaints = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics WHERE event_type = 'complained'"
));

$performance = array(
array('name' => 'Sent', 'value' => $sent, 'percent' => 100),
array('name' => 'Delivered', 'value' => $delivered, 'percent' => $sent > 0 ? round(($delivered / $sent) * 100, 1) : 0),
array('name' => 'Opened', 'value' => $opened, 'percent' => $sent > 0 ? round(($opened / $sent) * 100, 1) : 0),
array('name' => 'Clicked', 'value' => $clicked, 'percent' => $sent > 0 ? round(($clicked / $sent) * 100, 1) : 0),
array('name' => 'Bounced', 'value' => $bounced, 'percent' => $sent > 0 ? round(($bounced / $sent) * 100, 1) : 0),
array('name' => 'Unsubscribed', 'value' => $unsubscribed, 'percent' => $sent > 0 ? round(($unsubscribed / $sent) * 100, 1) : 0),
array('name' => 'Complaints', 'value' => $complaints, 'percent' => $sent > 0 ? round(($complaints / $sent) * 100, 1) : 0)
);

wp_send_json_success($performance);
}

public function get_dashboard_getting_started() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$steps = array(
array(
'title' => 'Set up your profile',
'done' => (bool) $database->get_setting_op('email_from_address') && (bool) $database->get_setting_op('email_from_name'),
'icon' => 'fas fa-user-circle'
),
array(
'title' => 'Configure SMTP settings',
'done' => (bool) $database->get_setting_op('email_provider'),
'icon' => 'fas fa-cog'
),
array(
'title' => 'Import contacts',
'done' => (intval($wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_subscribers")) > 0),
'icon' => 'fas fa-users'
),
array(
'title' => 'Create Your first List & Tag',
'done' => (intval($wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_lists")) > 0),
'icon' => 'fas fa-list'
),
array(
'title' => 'Create your first campaign',
'done' => (intval($wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_campaigns")) > 0),
'icon' => 'fas fa-bullhorn'
),

);

$completed = count(array_filter($steps, function($step) { return $step['done']; }));

wp_send_json_success(array(
'completed' => $completed,
'total' => count($steps),
'steps' => $steps
));
}

public function get_dashboard_recent_campaigns() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$campaigns = $wpdb->get_results(
"SELECT id, name, campaign_status as status, sent_count as sent,
open_count, click_count, created_at as date
FROM {$wpdb->prefix}ccspmailer_campaigns
ORDER BY created_at DESC
LIMIT 5"
);

if (!$campaigns) {
wp_send_json_success(array());
return;
}

$formatted = array();
foreach ($campaigns as $campaign) {
$sent = intval($campaign->sent);
$opens = intval($campaign->open_count);
$clicks = intval($campaign->click_count);

$open_rate = $sent > 0 ? round(($opens / $sent) * 100, 1) : 0;
$click_rate = $sent > 0 ? round(($clicks / $sent) * 100, 1) : 0;

$formatted[] = array(
'id' => intval($campaign->id),
'name' => $campaign->name,
'status' => ucfirst($campaign->status),
'sent' => $sent,
'opens' => $open_rate . '%',
'clicks' => $click_rate . '%',
'date' => $campaign->date
);
}

wp_send_json_success($formatted);
}

public function get_dashboard_recent_subscribers() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$subscribers = $wpdb->get_results(
"SELECT id, first_name, last_name, email, subscribed_at
FROM {$wpdb->prefix}ccspmailer_subscribers
WHERE status = 'active'
ORDER BY subscribed_at DESC
LIMIT 5"
);

if (!$subscribers) {
wp_send_json_success(array());
return;
}

$formatted = array();
foreach ($subscribers as $sub) {
$name = trim($sub->first_name . ' ' . $sub->last_name);
if (empty($name)) {
$name = $sub->email;
}

$time_diff = strtotime('now') - strtotime($sub->subscribed_at);
if ($time_diff < 60) {
$time = 'just now';
} elseif ($time_diff < 3600) {
$time = intval($time_diff / 60) . 'm ago';
} elseif ($time_diff < 86400) {
$time = intval($time_diff / 3600) . 'h ago';
} else {
$time = intval($time_diff / 86400) . 'd ago';
}

$formatted[] = array(
'id' => intval($sub->id),
'name' => $name,
'email' => $sub->email,
'time' => $time,
'subscribed_at' => $sub->subscribed_at
);
}

wp_send_json_success($formatted);
}

public function get_dashboard_automation_activity() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$activities = $wpdb->get_results(
"SELECT title , created_at ,tags
FROM {$wpdb->prefix}ccspmailer_automation_logs
-- WHERE activity_type IN ('automation_action', 'system_event')
ORDER BY created_at DESC
LIMIT 5"
);

if (!$activities) {
wp_send_json_success(array());
return;
}

$colors = array(
'#8b5cf6',
'#3b82f6',
'#10b981',
'#f59e0b',
'#ef4444'
);

$icons = array(
'fas fa-project-diagram',

);

$formatted = array();
foreach ($activities as $index => $activity) {

$time_diff = strtotime('now') - strtotime($activity->created_at);
if ($time_diff < 60) {
$time = 'just now';
} elseif ($time_diff < 3600) {
$time = intval($time_diff / 60) . 'm ago';
} elseif ($time_diff < 86400) {
$time = intval($time_diff / 3600) . 'h ago';
} else {
$time = intval($time_diff / 86400) . 'd ago';
}

$formatted[] = array(
'action' => $activity->title,
'tags' => $activity->tags,
'time' => $time,
'icon' => $icons[$index % count($icons)],
'color' => $colors[$index % count($colors)]
);
}

wp_send_json_success($formatted);
}

public function get_dashboard_push_notification_stats() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

global $wpdb;

$total_tokens = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_pnc_push_tokens
WHERE token_status = 'active' AND fcm_token IS NOT NULL AND fcm_token <> '' "
));

$active_devices = intval($wpdb->get_var(
"SELECT COUNT(DISTINCT id) FROM {$wpdb->prefix}ccspmailer_pnc_push_tokens
WHERE token_status = 'active'
AND fcm_token IS NOT NULL
AND fcm_token <> ''
AND updated_at > DATE_SUB(NOW(), INTERVAL 30 DAY)"
));

$new_this_week = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_pnc_push_tokens
WHERE token_status = 'active'
AND fcm_token IS NOT NULL
AND fcm_token <> ''
AND created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)"
));

$push_sent = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_pnc_push_analytics
WHERE event_type IN ('sent', 'delivered', 'opened')
AND created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)"
));

$push_failed = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_pnc_push_analytics
WHERE event_type in ( 'failed', 'invalid_token')
AND created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)"
));

$total_push_attempts = $push_sent + $push_failed;
$delivery_rate = $total_push_attempts > 0 ? round(($push_sent / $total_push_attempts) * 100, 1) : 0;

$last_month_tokens = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_pnc_push_tokens
WHERE token_status = 'active'
AND updated_at < DATE_SUB(NOW(), INTERVAL 30 DAY)"
));
$token_change = $last_month_tokens > 0 ? round((($total_tokens - $last_month_tokens) / $last_month_tokens) * 100, 1) : 0;

$last_month_active_devices = intval($wpdb->get_var(
"SELECT COUNT(DISTINCT id) FROM {$wpdb->prefix}ccspmailer_pnc_push_tokens
WHERE token_status = 'active'
AND token_updated_at > DATE_SUB(NOW(), INTERVAL 60 DAY)
AND token_updated_at < DATE_SUB(NOW(), INTERVAL 30 DAY)"
));
$device_change = $last_month_active_devices > 0 ? round((($active_devices - $last_month_active_devices) / $last_month_active_devices) * 100, 1) : 0;

$stats = array(
array(
'id' => 1,
'label' => 'Total Tokens',
'value' => $total_tokens,
'icon' => 'fas fa-key',
'color' => '#0d9488',
'change' => ($token_change >= 0 ? '+' : '') . $token_change . '%',
'metadata' => array(
'description' => 'Total active device tokens registered',
'table' => 'ccspmailer_pnc_push_tokens'
)
),
array(
'id' => 2,
'label' => 'Active Devices',
'value' => $active_devices,
'icon' => 'fas fa-mobile-alt',
'color' => '#6366f1',
'change' => ($device_change >= 0 ? '+' : '') . $device_change . '%',
'metadata' => array(
'description' => 'Devices active in last 30 days',
'table' => 'ccspmailer_pnc_push_tokens'
)
),
array(
'id' => 3,
'label' => 'New This Week',
'value' => $new_this_week,
'icon' => 'fas fa-tags',
'color' => '#10b981',
'change' => '+' . $new_this_week,
'metadata' => array(
'description' => 'New subscriptions in last 7 days',
'table' => 'ccspmailer_pnc_push_tokens'
)
),
array(
'id' => 4,
'label' => 'Delivery Rate',
'value' => $delivery_rate . '%',
'icon' => 'fas fa-check-double',
'color' => '#f59e0b',
'change' => '+0%',
'metadata' => array(
'description' => 'Successful delivery rate (last 30 days)',
'total_sent' => $push_sent,
'total_failed' => $push_failed,
'table' => 'ccspmailer_pnc_push_analytics'
)
)
);

wp_send_json_success($stats);
}

public function get_dashboard_automation_stats() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

global $wpdb;

$active_automations = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_automations
WHERE status = 'active' AND is_deleted = 0"
));

$triggered_this_week = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_automation_runs
WHERE created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)"
));

$total_enrolled = intval($wpdb->get_var(
"SELECT COUNT(DISTINCT subscriber_id) FROM {$wpdb->prefix}ccspmailer_automation_runs"
));

$total_completed = intval($wpdb->get_var(
"SELECT COUNT(DISTINCT subscriber_id) FROM {$wpdb->prefix}ccspmailer_automation_runs
WHERE status = 'completed'"
));

$enrollment_rate = $total_enrolled > 0 ? round(($total_completed / $total_enrolled) * 100, 1) : 0;

$total_runs = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_automation_runs"
));

$successful_runs = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_automation_runs
WHERE status IN ('completed', 'success')"
));

$completion_rate = $total_runs > 0 ? round(($successful_runs / $total_runs) * 100, 1) : 0;

$last_month_active = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_automations
WHERE status = 'active' AND is_deleted = 0
AND updated_at < DATE_SUB(NOW(), INTERVAL 30 DAY)"
));
$automation_change = $last_month_active > 0 ? round((($active_automations - $last_month_active) / $last_month_active) * 100, 1) : 0;

$triggered_last_week = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_automation_runs
WHERE created_at > DATE_SUB(NOW(), INTERVAL 14 DAY)
AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)"
));
$triggered_change = $triggered_last_week > 0 ? round((($triggered_this_week - $triggered_last_week) / $triggered_last_week) * 100, 1) : 0;

$triggered_this_month = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_automation_runs
WHERE created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)"
));

$triggered_last_month = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_automation_runs
WHERE created_at > DATE_SUB(NOW(), INTERVAL 60 DAY)
AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)"
));
$trigger_change_month = $triggered_last_month > 0 ? round((($triggered_this_month - $triggered_last_month) / $triggered_last_month) * 100, 1) : 0;

$stats = array(
array(
'id' => 1,
'label' => 'Active ',
'value' => $active_automations,
'icon' => 'fas fa-project-diagram',
'color' => '#8b5cf6',
'change' => ($automation_change >= 0 ? '+' : '') . $automation_change . '%'
),
array(
'id' => 2,
'label' => 'Triggered',
'value' => $triggered_this_month,
'icon' => 'fas fa-bolt',
'color' => '#6366f1',
'change' => ($trigger_change_month >= 0 ? '+' : '') . $trigger_change_month . '%'
),
array(
'id' => 3,
'label' => 'Avg Enrollment',
'value' => $enrollment_rate . '%',
'icon' => 'fas fa-user-plus',
'color' => '#bb3e78',
'change' => '+0%'
),
array(
'id' => 4,
'label' => 'Completion Rate',
'value' => $completion_rate . '%',
'icon' => 'fas fa-flag-checkered',
'color' => '#f59e0b',
'change' => '+0%'
)
);

wp_send_json_success($stats);
}

public function get_dashboard_recent_activities() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$filter = sanitize_text_field($_POST['filter'] ?? 'all');

$where = "1=1";
switch($filter) {

case 'today':
$where = "DATE(activity_timestamp) = CURDATE()";
break;

case 'yesterday':
$where = "DATE(activity_timestamp) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
break;

case 'this_week':

$where = "activity_timestamp >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
AND activity_timestamp < DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
break;

case 'all':
default:

$where = "activity_timestamp >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
}

$activities = $wpdb->get_results(
"SELECT * FROM {$wpdb->prefix}ccspmailer_activity_log
WHERE $where
ORDER BY activity_timestamp DESC
LIMIT 10"
);

if (!$activities) {
wp_send_json_success(array());
return;
}

$formatted = array();
foreach ($activities as $activity) {

$metadata = !empty($activity->activity_metadata) ? json_decode($activity->activity_metadata, true) : array();

$action_display = $this->get_activity_action_display($activity->activity_action);

$time_diff = strtotime('now') - strtotime($activity->activity_timestamp);
if ($time_diff < 60) {
$time = 'just now';
} elseif ($time_diff < 3600) {
$time = intval($time_diff / 60) . 'm ago';
} elseif ($time_diff < 86400) {
$time = intval($time_diff / 3600) . 'h ago';
} else {
$time = intval($time_diff / 86400) . 'd ago';
}

$details = $activity->activity_details ?: $action_display;

if (!empty($metadata)) {
if (isset($metadata['email'])) {
$details .= ' (' . $metadata['email'] . ')';
} elseif (isset($metadata['campaign'])) {
$details .= ' (' . $metadata['campaign'] . ')';
}
}

$formatted[] = array(
'id' => intval($activity->id),
'type' => $activity->activity_type,
'action' => $activity->activity_action,
'details' => $details,
'time' => $time,
'severity' => $activity->activity_severity,
'actor' => $activity->activity_actor,
'metadata' => $metadata,
'timestamp' => $activity->activity_timestamp
);
}

wp_send_json_success($formatted);
}

private function get_activity_action_display($action) {
$map = array(
'subscriber_added' => 'New subscriber added',
'subscriber_removed' => 'Subscriber removed',
'subscriber_updated' => 'Subscriber updated',
'campaign_created' => 'Campaign created',
'campaign_sent' => 'Campaign sent',
'campaign_scheduled' => 'Campaign scheduled',
'email_bounced' => 'Email bounced',
'email_opened' => 'Email opened',
'link_clicked' => 'Link clicked',
'unsubscribed' => 'Subscriber unsubscribed',
'tag_added' => 'Tag added',
'tag_removed' => 'Tag removed',
'list_created' => 'List created',
'list_updated' => 'List updated',
'automation_triggered' => 'Automation triggered',
'automation_created' => 'Automation created',
'push_sent' => 'Push notification sent',
'push_delivered' => 'Push notification delivered',
'push_clicked' => 'Push notification clicked'
);

return isset($map[$action]) ? $map[$action] : ucfirst(str_replace('_', ' ', $action));
}

public function get_normal_campaign_analytics() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$campaign_id = intval($_POST['campaign_id'] ?? 0);
if (!$campaign_id) {
wp_send_json_error(__('Campaign ID required', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$campaign = $wpdb->get_row($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_campaigns WHERE id = %d",
$campaign_id
));

if (!$campaign) {
wp_send_json_error(__('Campaign not found', 'ccsp-mailer'));
}

$list_ids = !empty($campaign->list_ids) ? json_decode($campaign->list_ids, true) : [];
$tag_ids = !empty($campaign->tag_ids) ? json_decode($campaign->tag_ids, true) : [];

$lists = [];
$tags = [];

if (!empty($list_ids)) {
$list_placeholders = implode(',', array_fill(0, count($list_ids), '%d'));
$lists = $wpdb->get_results($wpdb->prepare(
"SELECT id, name FROM {$wpdb->prefix}ccspmailer_lists WHERE id IN ($list_placeholders)",
...$list_ids
));
}

if (!empty($tag_ids)) {
$tag_placeholders = implode(',', array_fill(0, count($tag_ids), '%d'));
$tags = $wpdb->get_results($wpdb->prepare(
"SELECT id, name FROM {$wpdb->prefix}ccspmailer_tags WHERE id IN ($tag_placeholders)",
...$tag_ids
));
}

$analytics_stats = $wpdb->get_row($wpdb->prepare(
"SELECT
COUNT(DISTINCT subscriber_id) as unique_opens,
SUM(CASE WHEN event_type = 'opened' THEN 1 ELSE 0 END) as total_opens,
SUM(CASE WHEN event_type = 'clicked' THEN 1 ELSE 0 END) as total_clicks,
SUM(CASE WHEN event_type = 'bounced' THEN 1 ELSE 0 END) as bounces,
SUM(CASE WHEN event_type = 'complained' THEN 1 ELSE 0 END) as complaints,
SUM(CASE WHEN event_type = 'unsubscribed' THEN 1 ELSE 0 END) as unsubscribes,
SUM(CASE WHEN event_type = 'delivered' THEN 1 ELSE 0 END) as delivered
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d",
$campaign_id
));

$pending_count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_email_queue
WHERE campaign_id = %d AND status = 'pending'",
$campaign_id
)));

$sent_count = intval($campaign->sent_count ?? 0);
$recipient_count = intval($campaign->recipient_count ?? 0);

$open_rate = $sent_count > 0 ? round((intval($analytics_stats->total_opens ?? 0) / $sent_count) * 100, 1) : 0;
$click_rate = $sent_count > 0 ? round((intval($analytics_stats->total_clicks ?? 0) / $sent_count) * 100, 1) : 0;

$completion = 0;
if ($campaign->campaign_status === 'sending') {
$total = $recipient_count;
$completion = $total > 0 ? round(((($total - $pending_count) / $total) * 100), 1) : 0;
} elseif ($campaign->campaign_status === 'completed') {
$completion = 100;
}

$display_status = $campaign->campaign_status;
if ($campaign->campaign_status === 'sending' || ($campaign->campaign_status === 'draft' && $sent_count > 0)) {
$display_status = 'running';
}

$lists_array= $database->get_lists();
$available_lists = array();
foreach ($lists_array as $list) {
$available_lists[] = array(
'id' => intval($list->id),
'name' => $list->name
);
}

$tags_array= $database->get_tags();
$available_tags = array();
foreach ($tags_array as $tag) {
$available_tags[] = array(
'id' => intval($tag->id),
'name' => $tag->name
);
}

$data = array(
'name' => $campaign->name,
'status' => $display_status,
'schedule' => $campaign->scheduled_at ? gmdate('M d, Y g:i A', strtotime($campaign->scheduled_at)) : 'Not scheduled',
'stats' => array(
'recipients' => $recipient_count,
'sent' => $sent_count,
'pending' => $pending_count,
'opens' => intval($analytics_stats->total_opens ?? 0),
'clicks' => intval($analytics_stats->total_clicks ?? 0),
'bounced' => intval($analytics_stats->bounces ?? 0),
'complaints' => intval($analytics_stats->complaints ?? 0),
'unsubscribed' => intval($analytics_stats->unsubscribes ?? 0),
'delivered' => intval($analytics_stats->delivered ?? 0),
'openRate' => $open_rate,
'clickRate' => $click_rate
),
'lists' => array_map(function($list) {
return array('id' => intval($list->id), 'name' => $list->name);
}, $lists),
'tags' => array_map(function($tag) {
return array('id' => intval($tag->id), 'name' => $tag->name);
}, $tags),
'completion' => $completion,
'dynamic_conditions' => [],
'available_lists' => $available_lists,
'available_tags' => $available_tags
);

wp_send_json_success($data);
}

public function get_campaign_activity() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$campaign_id = intval($_POST['campaign_id'] ?? 0);
$page = intval($_POST['page'] ?? 1);
$per_page = intval($_POST['per_page'] ?? 20);
$search = sanitize_text_field($_POST['search'] ?? '');

if (!$campaign_id) {
wp_send_json_error(__('Campaign ID required', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$offset = ($page - 1) * $per_page;

$where = "WHERE a.campaign_id = %d";
$params = [$campaign_id];

if ($search) {
$where .= " AND (s.email LIKE %s OR a.event_type LIKE %s)";
$search_term = '%' . $wpdb->esc_like($search) . '%';
$params[] = $search_term;
$params[] = $search_term;
}

$base_sql = "SELECT a.*, s.email as subscriber_email, s.first_name, s.last_name
FROM {$wpdb->prefix}ccspmailer_analytics a
LEFT JOIN {$wpdb->prefix}ccspmailer_subscribers s ON a.subscriber_id = s.id
$where
ORDER BY a.created_at DESC";

$prepared_sql = $wpdb->prepare($base_sql, $params);

$paginated_sql = $prepared_sql . " LIMIT " . intval($per_page) . " OFFSET " . intval($offset);
$activities = $wpdb->get_results($paginated_sql);

$count_sql = "SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics a
LEFT JOIN {$wpdb->prefix}ccspmailer_subscribers s ON a.subscriber_id = s.id
$where";
$count_prepared = $wpdb->prepare($count_sql, $params);
$total = intval($wpdb->get_var($count_prepared));

$formatted = [];
foreach ($activities as $activity) {
$type = ucfirst(str_replace('_', ' ', $activity->event_type));

$event_metadata = $activity->event_data ? json_decode($activity->event_data, true) : [];

$formatted[] = array(
'id' => intval($activity->id),
'time' => $activity->event_timestamp,
'type' => $type,
'action' => $this->get_activity_action_text($activity->event_type),
'email' => $activity->subscriber_email,
'subscriber_name' => trim(($activity->first_name ?? '') . ' ' . ($activity->last_name ?? '')) ?: ($activity->subscriber_email ?? 'Unknown'),
'detail' => $this->get_activity_detail($activity),
'ip' => $activity->ip_address ?: '—',
'city' => $activity->city_name ?: '—',
'country' => $activity->country_code ?: '—',
'device_type' => $activity->device_type ?: 'Unknown',
'device_icon' => $this->get_device_icon($activity->device_type),
'status' => 'success',
'metadata' => array(
'user_agent' => $activity->user_agent ?? '',
'latitude' => $activity->latitude ?? '',
'longitude' => $activity->longitude ?? '',
'asn' => $activity->asn_number ?? '',
'org' => $activity->org_name ?? '',
'country_name' => $activity->country_name ?? '',
'bounce_type' => $activity->bounce_type ?? '',
'smtp_code' => $activity->smtp_code ?? '',
'event_data' => $event_metadata
)
);
}

wp_send_json_success(array(
'data' => $formatted,
'pagination' => array(
'total' => $total,
'page' => $page,
'per_page' => $per_page
)
));
}

public function get_campaign_recipients() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$campaign_id = intval($_POST['campaign_id'] ?? 0);
$page = intval($_POST['page'] ?? 1);
$per_page = intval($_POST['per_page'] ?? 20);
$search = sanitize_text_field($_POST['search'] ?? '');
$engagement_filter = sanitize_text_field($_POST['engagement_filter'] ?? '');
$sort_by = sanitize_text_field($_POST['sort_by'] ?? 'sent_at');
$sort_order = sanitize_text_field($_POST['sort_order'] ?? 'DESC');

if (!$campaign_id) {
wp_send_json_error(__('Campaign ID required', 'ccsp-mailer'));
}

$allowed_sort_columns = ['name', 'status', 'opens', 'clicks', 'last_activity', 'sent_at'];
if (!in_array($sort_by, $allowed_sort_columns)) {
$sort_by = 'sent_at';
}

$sort_order = strtoupper($sort_order) === 'ASC' ? 'ASC' : 'DESC';

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$offset = ($page - 1) * $per_page;

$where = "WHERE eq.campaign_id = %d";
$params = [$campaign_id];

if ($search) {
$where .= " AND (s.email LIKE %s OR s.first_name LIKE %s OR s.last_name LIKE %s)";
$search_term = '%' . $wpdb->esc_like($search) . '%';
$params[] = $search_term;
$params[] = $search_term;
$params[] = $search_term;
}

if ($engagement_filter === 'not_opened') {

$where .= " AND s.id NOT IN (
SELECT DISTINCT subscriber_id FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'opened'
)";
$params[] = $campaign_id;
} elseif ($engagement_filter === 'not_clicked') {

$where .= " AND s.id NOT IN (
SELECT DISTINCT subscriber_id FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'clicked'
)";
$params[] = $campaign_id;
}

$base_sql = "SELECT
s.id,
s.email,
s.first_name,
s.last_name,
eq.status,
eq.sent_at,
COUNT(CASE WHEN a.event_type = 'opened' THEN 1 END) as opens,
COUNT(CASE WHEN a.event_type = 'clicked' THEN 1 END) as clicks,
MAX(a.created_at) as last_activity,
GROUP_CONCAT(DISTINCT l.name SEPARATOR ', ') as lists,
GROUP_CONCAT(DISTINCT t.name SEPARATOR ', ') as tags,
CONCAT(s.first_name, ' ', s.last_name) as full_name
FROM {$wpdb->prefix}ccspmailer_email_queue eq
LEFT JOIN {$wpdb->prefix}ccspmailer_subscribers s ON eq.subscriber_id = s.id
LEFT JOIN {$wpdb->prefix}ccspmailer_analytics a ON s.id = a.subscriber_id AND a.campaign_id = eq.campaign_id
LEFT JOIN {$wpdb->prefix}ccspmailer_subscriber_lists sl ON s.id = sl.subscriber_id
LEFT JOIN {$wpdb->prefix}ccspmailer_lists l ON sl.list_id = l.id
LEFT JOIN {$wpdb->prefix}ccspmailer_subscriber_tags st ON s.id = st.subscriber_id
LEFT JOIN {$wpdb->prefix}ccspmailer_tags t ON st.tag_id = t.id
$where
GROUP BY s.id, eq.id";

switch ($sort_by) {
case 'name':
$base_sql .= " ORDER BY full_name $sort_order";
break;
case 'status':
$base_sql .= " ORDER BY eq.status $sort_order";
break;
case 'opens':
$base_sql .= " ORDER BY opens $sort_order";
break;
case 'clicks':
$base_sql .= " ORDER BY clicks $sort_order";
break;
case 'last_activity':
$base_sql .= " ORDER BY last_activity $sort_order";
break;
case 'sent_at':
default:
$base_sql .= " ORDER BY eq.sent_at $sort_order";
}

$prepared_sql = $wpdb->prepare($base_sql, $params);
$paginated_sql = $prepared_sql . " LIMIT " . intval($per_page) . " OFFSET " . intval($offset);
$recipients = $wpdb->get_results($paginated_sql);

$count_sql = "SELECT COUNT(DISTINCT eq.subscriber_id) FROM {$wpdb->prefix}ccspmailer_email_queue eq
LEFT JOIN {$wpdb->prefix}ccspmailer_subscribers s ON eq.subscriber_id = s.id
LEFT JOIN {$wpdb->prefix}ccspmailer_analytics a ON s.id = a.subscriber_id AND a.campaign_id = eq.campaign_id
$where";
$count_prepared = $wpdb->prepare($count_sql, $params);
$total = intval($wpdb->get_var($count_prepared));

$formatted = [];
$status_map = ['sent' => 'Sent', 'pending' => 'Pending', 'failed' => 'Failed', 'bounced' => 'Bounced', 'processing' => 'Processing'];

foreach ($recipients as $recipient) {
$name = trim(($recipient->first_name ?? '') . ' ' . ($recipient->last_name ?? ''));
if (empty($name)) {
$name = $recipient->email;
}

$status = $recipient->status ?: 'pending';
$status_class = $status === 'sent' ? 'success' : ($status === 'pending' ? 'warning' : 'danger');

$last_activity = 'No activity';
if ($recipient->last_activity) {
$time_diff = strtotime('now') - strtotime($recipient->last_activity);
if ($time_diff < 60) {
$last_activity = 'Just now';
} elseif ($time_diff < 3600) {
$last_activity = intval($time_diff / 60) . 'm ago';
} elseif ($time_diff < 86400) {
$last_activity = intval($time_diff / 3600) . 'h ago';
} else {
$last_activity = intval($time_diff / 86400) . 'd ago';
}
}

$formatted[] = array(
'id' => intval($recipient->id),
'name' => $name,
'email' => $recipient->email,
'status' => $status_map[$status] ?? ucfirst($status),
'statusClass' => $status_class,
'sent_time' => $recipient->sent_at ?: '—',
'opens' => intval($recipient->opens ?? 0),
'clicks' => intval($recipient->clicks ?? 0),
'last_activity' => $last_activity,
'lists' => $recipient->lists ?: 'None',
'tags' => $recipient->tags ?: 'None'
);
}

wp_send_json_success(array(
'data' => $formatted,
'pagination' => array(
'total' => $total,
'page' => $page,
'per_page' => $per_page
)
));
}

public function get_campaign_charts() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$campaign_id = intval($_POST['campaign_id'] ?? 0);
$days = intval($_POST['days'] ?? 7);

if (!$campaign_id) {
wp_send_json_error(__('Campaign ID required', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$dates = [];
$today = new DateTime();
for ($i = $days - 1; $i >= 0; $i--) {
$date = clone $today;
$date->modify("-{$i} days");
$dates[] = $date->format('Y-m-d');
}

$sent_data = [];
$opens_data = [];
$clicks_data = [];

foreach ($dates as $date) {

$sent_sql = "SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_email_queue
WHERE campaign_id = %d AND status = 'sent' AND DATE(sent_at) = %s";
$sent = intval($wpdb->get_var($wpdb->prepare($sent_sql, $campaign_id, $date)));
$sent_data[] = $sent;

$opens_sql = "SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'opened' AND DATE(created_at) = %s";
$opens = intval($wpdb->get_var($wpdb->prepare($opens_sql, $campaign_id, $date)));
$opens_data[] = $opens;

$clicks_sql = "SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'clicked' AND DATE(created_at) = %s";
$clicks = intval($wpdb->get_var($wpdb->prepare($clicks_sql, $campaign_id, $date)));
$clicks_data[] = $clicks;
}

$formatted_dates = array_map(function($date) {
return gmdate('D', strtotime($date));
}, $dates);

$device_sql = "SELECT device_type, COUNT(*) as count FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND device_type IS NOT NULL
GROUP BY device_type";
$device_data = $wpdb->get_results($wpdb->prepare($device_sql, $campaign_id));

$devices = [];
$device_map = ['Desktop' => 0, 'Mobile' => 0, 'Tablet' => 0];
foreach ($device_data as $device) {
$type = $device->device_type ?: 'Desktop';
$device_map[$type] = intval($device->count);
}

foreach ($device_map as $name => $value) {
if ($value > 0) {
$devices[] = array(
'value' => $value,
'name' => $name
);
}
}

$country_device_sql = "SELECT country_code, device_type, COUNT(*) as count FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND country_code IS NOT NULL AND device_type IS NOT NULL
GROUP BY country_code, device_type
ORDER BY count DESC
LIMIT 20";
$country_device_data = $wpdb->get_results($wpdb->prepare($country_device_sql, $campaign_id));

$country_codes = [
'US' => 'United States',
'GB' => 'United Kingdom',
'CA' => 'Canada',
'AU' => 'Australia',
'DE' => 'Germany',
'FR' => 'France',
'IN' => 'India',
'BR' => 'Brazil',
'JP' => 'Japan',
'MX' => 'Mexico'
];

$countries = [];
foreach ($country_device_data as $item) {
$country_name = $country_codes[$item->country_code] ?? $item->country_code;
$device_type = $item->device_type ?: 'Desktop';

$countries[] = array(
'value' => intval($item->count),
'name' => $country_name,
'device' => $device_type
);
}

$geo_sql = "SELECT country_code, country_name, COUNT(*) as count FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND country_code IS NOT NULL
GROUP BY country_code, country_name
ORDER BY count DESC
LIMIT 6";
$geo_data = $wpdb->get_results($wpdb->prepare($geo_sql, $campaign_id));

$geo = [];
foreach ($geo_data as $item) {
$country_name = $item->country_name ?: ($country_codes[$item->country_code] ?? $item->country_code);
$geo[] = array(
'country' => $item->country_code,
'value' => intval($item->count),
'country_name' => $country_name
);
}

$heatmap_sql = "SELECT DAYOFWEEK(created_at) as day, HOUR(created_at) as hour, COUNT(*) as count
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d
GROUP BY day, hour";
$heatmap_raw = $wpdb->get_results($wpdb->prepare($heatmap_sql, $campaign_id));

$heatmap_data = [];
$heatmap_map = [];
foreach ($heatmap_raw as $item) {
$day = intval($item->day) - 1;
$hour = intval($item->hour);
$heatmap_map[$day][$hour] = intval($item->count);
}

for ($d = 0; $d < 7; $d++) {
for ($h = 0; $h < 24; $h++) {
$count = isset($heatmap_map[$d][$h]) ? $heatmap_map[$d][$h] : 0;
$heatmap_data[] = array($h, $d, $count);
}
}

$client_sql = "SELECT user_agent, COUNT(*) as count FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND user_agent IS NOT NULL
GROUP BY user_agent
ORDER BY count DESC
LIMIT 5";
$client_data = $wpdb->get_results($wpdb->prepare($client_sql, $campaign_id));

$clients = [];
foreach ($client_data as $client) {
$clients[] = array(
'value' => intval($client->count),
'name' => $this->parse_email_client($client->user_agent)
);
}

$world_sql = "SELECT country_code, country_name,
COUNT(CASE WHEN event_type = 'opened' THEN 1 END) as opens,
COUNT(CASE WHEN event_type = 'clicked' THEN 1 END) as clicks
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND country_code IS NOT NULL
GROUP BY country_code, country_name
ORDER BY opens DESC
LIMIT 15";
$world_data = $wpdb->get_results($wpdb->prepare($world_sql, $campaign_id));

$world_map = [];
$country_coords = $this->get_country_coordinates();

foreach ($world_data as $item) {
$code = $item->country_code;
if (isset($country_coords[$code])) {
$world_map[] = array(
'name' => $country_coords[$code]['name'],
'coord' => $country_coords[$code]['coord'],
'opens' => intval($item->opens),
'clicks' => intval($item->clicks),
'country_code' => $code
);
}
}

$enhanced_world_map = [];
foreach ($world_map as $country) {
$country_item = array_merge($country, ['cities' => []]);

if ($country['country_code'] === 'IN') {

$city_sql = "SELECT city_name,
COUNT(CASE WHEN event_type = 'opened' THEN 1 END) as opens,
COUNT(CASE WHEN event_type = 'clicked' THEN 1 END) as clicks
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND country_code = 'IN' AND city_name IS NOT NULL
GROUP BY city_name
ORDER BY opens DESC
LIMIT 6";
$cities = $wpdb->get_results($wpdb->prepare($city_sql, $campaign_id));

foreach ($cities as $city) {
$country_item['cities'][] = array(
'name' => $city->city_name,
'opens' => intval($city->opens),
'clicks' => intval($city->clicks)
);
}
} else {

$city_sql = "SELECT city_name,
COUNT(CASE WHEN event_type = 'opened' THEN 1 END) as opens,
COUNT(CASE WHEN event_type = 'clicked' THEN 1 END) as clicks
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND country_code = %s AND city_name IS NOT NULL
GROUP BY city_name
ORDER BY opens DESC
LIMIT 5";
$cities = $wpdb->get_results($wpdb->prepare($city_sql, $campaign_id, $country['country_code']));

foreach ($cities as $city) {
$country_item['cities'][] = array(
'name' => $city->city_name,
'opens' => intval($city->opens),
'clicks' => intval($city->clicks)
);
}
}

$enhanced_world_map[] = $country_item;
}

$result = array(
'engagement' => array(
'xAxis' => $formatted_dates,
'sent' => $sent_data,
'opens' => $opens_data,
'clicks' => $clicks_data
),
'devices' => array(
'devices' => $devices,
'countries' => $countries
),
'geo' => $geo,
'heatmap' => $heatmap_data,
'clients' => $clients,
'worldMap' => $enhanced_world_map,
'abVariantGeoDist' => $this->get_campaign_ab_variant_geo_distribution($campaign_id, $wpdb, 'cumulative')

);

wp_send_json_success($result);
}

public function get_campaign_template() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$campaign_id = intval($_POST['campaign_id'] ?? 0);

if (!$campaign_id) {
wp_send_json_error(__('Campaign ID required', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$campaign = $wpdb->get_row($wpdb->prepare(
"SELECT email_subject, email_preheader, email_body_content, name FROM {$wpdb->prefix}ccspmailer_campaigns WHERE id = %d",
$campaign_id
));

if (!$campaign) {
wp_send_json_error(__('Campaign not found', 'ccsp-mailer'));
}

$subject_text = 'Untitled';
if (!empty($campaign->email_subject)) {
try {
$subject_parsed = json_decode($campaign->email_subject, true);
if (isset($subject_parsed['subjects'][0]['text'])) {
$subject_text = $subject_parsed['subjects'][0]['text'];
}
} catch (Exception $e) {
$subject_text = $campaign->email_subject;
}
}

$template = array(
'name' => $campaign->name ?: 'Campaign Email',
'subject' => $subject_text,
'preheader' => $campaign->email_preheader ?: '',
'html' => $campaign->email_body_content ?: '<div style="padding: 20px; text-align: center; color: #999;">No content available</div>'
);

wp_send_json_success($template);
}

private function parse_subject_line($subject_json) {
if (empty($subject_json)) {
return 'Untitled';
}

$parsed = json_decode($subject_json, true);

if (json_last_error() !== JSON_ERROR_NONE) {
return $subject_json;
}

if (
isset($parsed['subjects']) &&
is_array($parsed['subjects']) &&
isset($parsed['subjects'][0]['text'])
) {
return $parsed['subjects'][0]['text'];
}

if (isset($parsed['text'])) {
return $parsed['text'];
}

return 'Untitled';
}

private function get_activity_detail($activity) {
switch ($activity->event_type) {
case 'clicked':
$data = json_decode($activity->event_data, true) ?: [];
$url = $data['url'] ?? 'Unknown URL';
return 'Clicked: ' . substr($url, 0, 50);
case 'bounced':
return ($activity->bounce_type ?? 'Hard') . ' Bounce' .
(!empty($activity->smtp_code) ? ' (Code: ' . $activity->smtp_code . ')' : '');
case 'complained':
return 'Marked as Spam';
case 'opened':
return ($activity->device_type ?? 'Unknown') . ' Device';
default:
return ucfirst($activity->event_type);
}
}

private function parse_email_client($user_agent) {
if (stripos($user_agent, 'gmail') !== false) return 'Gmail';
if (stripos($user_agent, 'outlook') !== false) return 'Outlook';
if (stripos($user_agent, 'apple') !== false) return 'Apple Mail';
if (stripos($user_agent, 'yahoo') !== false) return 'Yahoo';
if (stripos($user_agent, 'thunderbird') !== false) return 'Thunderbird';
return 'Other';
}

private function get_device_icon($device_type) {
switch (strtolower($device_type)) {
case 'mobile':
return 'fas fa-mobile-alt';
case 'tablet':
return 'fas fa-tablet-alt';
case 'desktop':
default:
return 'fas fa-desktop';
}
}

private function get_activity_action_text($event_type) {
$map = [
'opened' => 'Opened Email',
'clicked' => 'Clicked Link',
'bounced' => 'Email Bounced',
'complained' => 'Marked as Spam',
'unsubscribed' => 'Unsubscribed',
'delivered' => 'Email Delivered'
];
return $map[$event_type] ?? ucfirst($event_type);
}

private function get_country_coordinates() {
return [
'US' => ['name' => 'United States', 'coord' => [-95.7129, 37.0902]],
'GB' => ['name' => 'United Kingdom', 'coord' => [-3.4360, 55.3781]],
'CA' => ['name' => 'Canada', 'coord' => [-106.3468, 56.1304]],
'AU' => ['name' => 'Australia', 'coord' => [133.7751, -25.2744]],
'DE' => ['name' => 'Germany', 'coord' => [10.4515, 51.1657]],
'FR' => ['name' => 'France', 'coord' => [2.2137, 46.2276]],
'JP' => ['name' => 'Japan', 'coord' => [138.2529, 36.2048]],
'IN' => ['name' => 'India', 'coord' => [78.9629, 20.5937]],
'BR' => ['name' => 'Brazil', 'coord' => [-51.9253, -14.2350]],
'MX' => ['name' => 'Mexico', 'coord' => [-102.5528, 23.6345]],
];
}

public function get_campaign_ab_variant_geo_distribution($campaign_id, $wpdb, $metric_type = 'opens') {

$event_types = array('opened', 'clicked');
$event_placeholders = implode(',', array_fill(0, count($event_types), '%s'));

$variant_stats_sql = "SELECT
subject_variant,
COUNT(CASE WHEN event_type = 'opened' THEN 1 END) as total_opens,
COUNT(CASE WHEN event_type = 'clicked' THEN 1 END) as total_clicks,
COUNT(*) as total_interactions,
COUNT(DISTINCT subscriber_id) as unique_subscribers
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d
AND event_type IN ($event_placeholders)
AND subject_variant IS NOT NULL
AND subject_variant != ''
GROUP BY subject_variant
ORDER BY total_interactions DESC";

$params = array_merge(array($campaign_id), $event_types);
$variant_results = $wpdb->get_results($wpdb->prepare($variant_stats_sql, ...$params));

if (empty($variant_results)) {
return array(
'innerSeries' => array(),
'outerSeries' => array(),
'cityChartData' => array('yAxis' => array(), 'series' => array(), 'totalCities' => 0),
'legendData' => array(),
'countryDataMap' => array(),
'summary' => array('total_variants' => 0, 'total_interactions' => 0),
'metric_type' => 'cumulative'
);
}

$country_stats_sql = "SELECT
subject_variant,
country_code,
country_name,
COUNT(CASE WHEN event_type = 'opened' THEN 1 END) as opens,
COUNT(CASE WHEN event_type = 'clicked' THEN 1 END) as clicks,
COUNT(*) as total_interactions,
COUNT(DISTINCT subscriber_id) as unique_subscribers,
COUNT(CASE WHEN event_type = 'delivered' THEN 1 END) as delivered
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d
AND event_type IN ($event_placeholders)
AND subject_variant IS NOT NULL
AND subject_variant != ''
AND country_code IS NOT NULL
GROUP BY subject_variant, country_code, country_name
ORDER BY subject_variant ASC, total_interactions DESC";

$country_results = $wpdb->get_results($wpdb->prepare($country_stats_sql, ...$params));

$city_stats_sql = "SELECT
subject_variant,
city_name,
country_name,
COUNT(CASE WHEN event_type = 'opened' THEN 1 END) as opens,
COUNT(CASE WHEN event_type = 'clicked' THEN 1 END) as clicks,
COUNT(*) as total_interactions
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d
AND event_type IN ($event_placeholders)
AND subject_variant IS NOT NULL
AND subject_variant != ''
AND city_name IS NOT NULL
AND city_name != ''
GROUP BY subject_variant, city_name, country_name
ORDER BY subject_variant ASC, total_interactions DESC
LIMIT 50";

$city_results = $wpdb->get_results($wpdb->prepare($city_stats_sql, ...$params));

$inner_series_data = array();
$legend_data = array();
$variant_totals = array();
$variant_colors = array(
'#3b82f6',
'#10b981',
'#f59e0b',
'#ef4444',
'#8b5cf6',
'#06b6d4',
'#ec4899',
'#14b8a6',
'#f97316',
'#6366f1'
);

$color_idx = 0;
foreach ($variant_results as $idx => $variant) {
$variant_name = trim($variant->subject_variant) ?: 'Untitled Subject';
$color = $variant_colors[$idx % count($variant_colors)];

$inner_series_data[] = array(
'value' => intval($variant->total_interactions),
'name' => $variant_name,
'itemStyle' => array('color' => $color),
'label' => array(
'position' => 'inner',
'fontSize' => 12,
'fontWeight' => 'bold'
)
);

$legend_text = strlen($variant_name) > 30
? substr($variant_name, 0, 27) . '...'
: $variant_name;

$legend_data[] = array(
'name' => $legend_text,
'fullName' => $variant_name,
'value' => intval($variant->total_interactions),
'opens' => intval($variant->total_opens),
'clicks' => intval($variant->total_clicks),
'delivered' => intval($variant->unique_subscribers),
'color' => $color
);

$variant_totals[$variant_name] = array(
'opens' => intval($variant->total_opens),
'clicks' => intval($variant->total_clicks),
'total' => intval($variant->total_interactions),
'delivered' => intval($variant->unique_subscribers),
'color' => $color
);
}

$outer_series_data = array();
$country_data_map = array();

foreach ($country_results as $country) {
$variant_name = trim($country->subject_variant) ?: 'Untitled Subject';
$country_code = $country->country_code ?: 'XX';
$country_name = $country->country_name ?: $country_code;

$outer_name = $country_name . ' - ' . $variant_name;
$color = isset($variant_totals[$variant_name])
? $variant_totals[$variant_name]['color']
: '#94a3b8';

$variant_total = $variant_totals[$variant_name]['total'] ?? 1;
$percentage = round((intval($country->total_interactions) / $variant_total) * 100, 1);

$outer_series_data[] = array(
'value' => intval($country->total_interactions),
'name' => $outer_name,
'itemStyle' => array('color' => $color),
'variant' => $variant_name,
'country' => $country_name,
'country_code' => $country_code,
'percentage' => $percentage
);

$country_data_map[$outer_name] = array(
'variant' => $variant_name,
'country' => $country_name,
'country_code' => $country_code,
'opens' => intval($country->opens),
'clicks' => intval($country->clicks),
'total' => intval($country->total_interactions),
'delivered' => intval($country->delivered),
'unique_subscribers' => intval($country->unique_subscribers),
'percentage' => $percentage
);
}

$city_chart_data = $this->build_campaign_city_chart_data($city_results, $variant_totals);

$total_interactions = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type IN ($event_placeholders)
AND subject_variant IS NOT NULL AND subject_variant != ''",
...$params
)));

$summary = array(
'total_variants' => count($variant_results),
'total_interactions' => $total_interactions,
'top_variant' => !empty($variant_results)
? trim($variant_results[0]->subject_variant) ?: 'Untitled Subject'
: 'N/A',
'top_variant_interactions' => !empty($variant_results)
? intval($variant_results[0]->total_interactions)
: 0
);

return array(
'innerSeries' => $inner_series_data,
'outerSeries' => $outer_series_data,
'cityChartData' => $city_chart_data,
'legendData' => $legend_data,
'countryDataMap' => $country_data_map,
'summary' => $summary,
'metric_type' => 'cumulative'
);
}

private function build_campaign_city_chart_data($city_results, $variant_totals) {
$cities_map = array();
$variant_names = array();

foreach ($city_results as $city) {
$city_name = trim($city->city_name) ?: 'Unknown';
$variant_name = trim($city->subject_variant) ?: 'Untitled Subject';

if (!isset($cities_map[$city_name])) {
$cities_map[$city_name] = array(
'city' => $city_name,
'country' => $city->country_name ?: 'Unknown',
'variants' => array()
);
}

if (!in_array($variant_name, $variant_names)) {
$variant_names[] = $variant_name;
}

$cities_map[$city_name]['variants'][$variant_name] = intval($city->total_interactions);
}

$yAxis_data = array();
$series_data = array();

foreach ($variant_names as $idx => $variant_name) {
$color = isset($variant_totals[$variant_name])
? $variant_totals[$variant_name]['color']
: '#94a3b8';

$display_name = strlen($variant_name) > 25
? substr($variant_name, 0, 22) . '...'
: $variant_name;

$series_data[] = array(
'name' => $display_name,
'type' => 'bar',
'data' => array(),
'itemStyle' => array('color' => $color),
'label' => array(
'position' => 'right',
'show' => true,
'fontSize' => 11,
'fontWeight' => 'bold'
),
'borderRadius' => array(0, 4, 4, 0)
);
}

$city_idx = 0;
foreach ($cities_map as $city_name => $city_data) {
if ($city_idx >= 12) break;

$yAxis_data[] = $city_name;

foreach ($variant_names as $var_idx => $variant_name) {
$value = isset($city_data['variants'][$variant_name])
? $city_data['variants'][$variant_name]
: 0;
$series_data[$var_idx]['data'][] = $value;
}

$city_idx++;
}

return array(
'yAxis' => $yAxis_data,
'series' => $series_data,
'totalCities' => count($cities_map)
);
}

public function get_recurring_campaign_stats() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$campaign_id = intval($_POST['campaign_id'] ?? 0);

if (!$campaign_id) {
wp_send_json_error(__('Campaign ID required', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$campaign = $wpdb->get_row($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_campaigns WHERE id = %d",
$campaign_id
));

if (!$campaign) {
wp_send_json_error(__('Campaign not found', 'ccsp-mailer'));
}

$aggregate = $wpdb->get_row($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_campaign_aggregate WHERE campaign_id = %d",
$campaign_id
));

$total_runs = intval($campaign->recurring_run_count ?? 0);

$run_array = !empty($campaign->recurring_last_run_array) ? json_decode($campaign->recurring_last_run_array, true) : [];

$total_recipients = intval($campaign->recipient_count ?? 0);
$total_sent = intval( $campaign->sent_count ?? 0);
$total_opens = intval( $campaign->open_count ?? 0);
$total_clicks = intval( $campaign->click_count ?? 0);
$total_bounces = intval( $campaign->bounce_count ?? 0);
$total_unsubscribes = intval( $campaign->unsubscribe_count ?? 0);

$avg_open_rate = $total_sent > 0 ? round(($total_opens / $total_sent) * 100, 1) : 0;
$avg_click_rate = $total_sent > 0 ? round(($total_clicks / $total_sent) * 100, 1) : 0;

$next_run = $campaign->recurring_next_run ? gmdate('M d, Y H:i', strtotime($campaign->recurring_next_run)) : 'Not scheduled';
$last_run = $campaign->recurring_last_run ? gmdate('M d, Y H:i', strtotime($campaign->recurring_last_run)) : 'Never run';

$recipient_filter = !empty($campaign->recipient_filter_json) ? json_decode($campaign->recipient_filter_json, true) : [];
$list_ids = $recipient_filter['include']['lists'] ?? [];
$tag_ids = $recipient_filter['include']['tags'] ?? [];

$segment_ids = $recipient_filter['include']['segment'] ?? [];

$lists = [];
$tags = [];

if (!empty($list_ids)) {
$list_placeholders = implode(',', array_fill(0, count($list_ids), '%d'));
$lists = $wpdb->get_results($wpdb->prepare(
"SELECT id, name FROM {$wpdb->prefix}ccspmailer_lists WHERE id IN ($list_placeholders)",
...$list_ids
));
}

if (!empty($tag_ids)) {
$tag_placeholders = implode(',', array_fill(0, count($tag_ids), '%d'));
$tags = $wpdb->get_results($wpdb->prepare(
"SELECT id, name FROM {$wpdb->prefix}ccspmailer_tags WHERE id IN ($tag_placeholders)",
...$tag_ids
));
}

$dynamic_conditions = !empty($campaign->recurring_conditions) ? json_decode($campaign->recurring_conditions, true) : [];

$stats = array(
'total_recipients' => $total_recipients,
'total_sent' => $total_sent,
'total_runs' => $total_runs,
'total_opens' => $total_opens,
'total_clicks' => $total_clicks,
'avg_open_rate' => $avg_open_rate,
'avg_click_rate' => $avg_click_rate,
'bounces' => $total_bounces,
'unsubscribes' => $total_unsubscribes,
'next_run' => $next_run,
'last_run' => $last_run,
'last_run_array' => $run_array
);

$campaign_data = array(
'name' => $campaign->name,
'status' => $campaign->recurring_status ?: 'draft',
'schedule' => $this->format_recurrence_schedule($campaign),
'lists' => array_map(function($list) {
return array('id' => intval($list->id), 'name' => $list->name);
}, $lists),
'tags' => array_map(function($tag) {
return array('id' => intval($tag->id), 'name' => $tag->name);
}, $tags),
'segment_ids' => $segment_ids,
'dynamic_conditions' => is_array($dynamic_conditions) ? $dynamic_conditions : []
);

wp_send_json_success(array(
'stats' => $stats,
'campaign' => $campaign_data
));
}

public function get_recurring_campaign_runs() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$campaign_id = intval($_POST['campaign_id'] ?? 0);
$page = intval($_POST['page'] ?? 1);
$per_page = intval($_POST['per_page'] ?? 10);

if (!$campaign_id) {
wp_send_json_error(__('Campaign ID required', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$campaign = $wpdb->get_row($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_campaigns WHERE id = %d",
$campaign_id
));

if (!$campaign) {
wp_send_json_error(__('Campaign not found', 'ccsp-mailer'));
}

$recurring_last_run_array = !empty($campaign->recurring_last_run_array) ? json_decode($campaign->recurring_last_run_array, true) : [];
$current_time = current_time('Y-m-d H:i:s');
foreach ($recurring_last_run_array as $index => $run_datetime) {
$run_number = $index + 1;
$status = (strtotime($run_datetime) < strtotime($current_time)) ? 'completed' : 'scheduled';

$average_sent = intval($campaign->sent_count ?? 0) > 0 ? round(intval($campaign->sent_count ?? 0) / max(1, intval($campaign->recurring_run_count ?? 1))) : 0;
$average_opens = intval($campaign->open_count ?? 0) > 0 ? round(intval($campaign->open_count ?? 0) / max(1, intval($campaign->recurring_run_count ?? 1))) : 0;
$average_clicks = intval($campaign->click_count ?? 0) > 0 ? round(intval($campaign->click_count ?? 0) / max(1, intval($campaign->recurring_run_count ?? 1))) : 0;
$average_bounces = intval($campaign->bounce_count ?? 0) > 0 ? round(intval($campaign->bounce_count ?? 0) / max(1, intval($campaign->recurring_run_count ?? 1))) : 0;
$average_unsubscribes = intval($campaign->unsubscribe_count ?? 0) > 0 ? round(intval($campaign->unsubscribe_count ?? 0) / max(1, intval($campaign->recurring_run_count ?? 1))) : 0;

$runs[] = array(
'id' => $campaign_id . '_recurring_run_' . $run_number,
'run_datetime' => $run_datetime,
'run_time' => gmdate('Y-m-d H:i', strtotime($run_datetime)),
'run_recipient_count' => intval($campaign->recipient_count ?? 0),
'subject_used' => $campaign->email_subject ?: 'N/A',
'sent_count' => $average_sent,
'opens' => $average_opens,
'failed' => $average_sent - $average_opens,
'open_rate' => $average_sent > 0 ? round(($average_opens / max(1, $average_sent)) * 100, 1) : 0,
'clicks' => $average_clicks,
'click_rate' => $average_sent > 0 ? round(($average_clicks / max(1, $average_sent)) * 100, 1) : 0,
'unsubscribes' => $average_unsubscribes,
'bounces' => $average_bounces,
'status' => $status
);
}

if (empty($runs)) {
wp_send_json_success(array(
'data' => array(),
'pagination' => array(
'total' => 0,
'page' => $page,
'per_page' => $per_page
)
));
}

$total = count($runs);
$offset = ($page - 1) * $per_page;
$runs = array_slice($runs, $offset, $per_page);

wp_send_json_success(array(
'data' => $runs,
'pagination' => array(
'total' => $total,
'page' => $page,
'per_page' => $per_page
)
));
}

public function get_recurring_campaign_activity() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$campaign_id = intval($_POST['campaign_id'] ?? 0);
$page = intval($_POST['page'] ?? 1);
$per_page = intval($_POST['per_page'] ?? 20);
$search = sanitize_text_field($_POST['search'] ?? '');
$type_filter = sanitize_text_field($_POST['type'] ?? '');

if (!$campaign_id) {
wp_send_json_error(__('Campaign ID required', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$offset = ($page - 1) * $per_page;

$where = "WHERE a.campaign_id = %d";
$params = [$campaign_id];

if ($search) {
$where .= " AND (s.email LIKE %s OR a.event_type LIKE %s)";
$search_term = '%' . $wpdb->esc_like($search) . '%';
$params[] = $search_term;
$params[] = $search_term;
}

if ($type_filter && in_array($type_filter, ['opened', 'clicked', 'bounced'])) {
$where .= " AND a.event_type = %s";
$params[] = $type_filter;
}

$count_sql = "SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics a
LEFT JOIN {$wpdb->prefix}ccspmailer_subscribers s ON a.subscriber_id = s.id
$where";
$count_prepared = $wpdb->prepare($count_sql, $params);
$total = intval($wpdb->get_var($count_prepared));

$activity_sql = "SELECT a.*, s.email, s.first_name, s.last_name FROM {$wpdb->prefix}ccspmailer_analytics a
LEFT JOIN {$wpdb->prefix}ccspmailer_subscribers s ON a.subscriber_id = s.id
$where
ORDER BY a.created_at DESC
LIMIT %d OFFSET %d";

$activity_params = array_merge($params, [$per_page, $offset]);
$activities = $wpdb->get_results($wpdb->prepare($activity_sql, ...$activity_params));

$formatted = array();
foreach ($activities as $activity) {
$type_map = array(
'opened' => 'Open',
'clicked' => 'Click',
'bounced' => 'Bounce',
'delivered' => 'Sent',
'unsubscribed' => 'Unsub'
);

$type = isset($type_map[$activity->event_type]) ? $type_map[$activity->event_type] : ucfirst($activity->event_type);

$formatted[] = array(
'id' => intval($activity->id),
'time' => gmdate('Y-m-d H:i', strtotime($activity->created_at)),
'run_id' => $activity->id,
'type' => $type,
'action' => ucfirst($activity->event_type),
'email' => $activity->email ?: 'Unknown',
'detail' => $this->get_activity_detail($activity),
'ip' => $activity->ip_address ?: '—',
'city' => $activity->city_name ?: '—',
'country' => $activity->country_code ?: '—',
'device_type' => $activity->device_type ?: 'Unknown',
'device_icon' => $this->get_device_icon($activity->device_type),
'status' => 'success',
'metadata' => array(
'user_agent' => $activity->user_agent ?? '',
'latitude' => $activity->latitude ?? '',
'longitude' => $activity->longitude ?? '',
'asn' => $activity->asn_number ?? '',
'org' => $activity->org_name ?? ''
)
);
}

wp_send_json_success(array(
'data' => $formatted,
'pagination' => array(
'total' => $total,
'page' => $page,
'per_page' => $per_page
)
));
}

public function get_recurring_campaign_charts() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$campaign_id = intval($_POST['campaign_id'] ?? 0);

if (!$campaign_id) {
wp_send_json_error(__('Campaign ID required', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$trend_data = $this->get_trend_chart_data($campaign_id, $wpdb);

$device_data = $this->get_device_chart_data($campaign_id, $wpdb);

$geo_data = $this->get_geo_chart_data($campaign_id, $wpdb);

$heatmap_data = $this->get_heatmap_chart_data($campaign_id, $wpdb);

$clients_data = $this->get_clients_chart_data($campaign_id, $wpdb);

$world_map_data = $this->get_world_map_chart_data($campaign_id, $wpdb);

wp_send_json_success(array(
'trend' => $trend_data,
'devices' => $device_data,
'geo' => $geo_data,
'heatmap' => $heatmap_data,
'clients' => $clients_data,
'worldMapEnhanced' => $world_map_data
));
}

private function get_trend_chart_data($campaign_id, $wpdb) {

$dates = array();
$today = new DateTime();
for ($i = 6; $i >= 0; $i--) {
$date = clone $today;
$date->modify("-{$i} days");
$dates[] = $date->format('Y-m-d');
}

$sent_data = array();
$opens_data = array();
$clicks_data = array();
$formatted_dates = array();

foreach ($dates as $date) {

$formatted_dates[] = gmdate('D', strtotime($date));

$sent_count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_email_queue
WHERE campaign_id = %d AND status IN ('sent', 'delivered') AND DATE(sent_at) = %s",
$campaign_id,
$date
)));
$sent_data[] = $sent_count;

$opens_count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'opened' AND DATE(created_at) = %s",
$campaign_id,
$date
)));
$opens_data[] = $opens_count;

$clicks_count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'clicked' AND DATE(created_at) = %s",
$campaign_id,
$date
)));
$clicks_data[] = $clicks_count;
}

return array(
'xAxis' => $formatted_dates,
'sent' => $sent_data,
'opens' => $opens_data,
'clicks' => $clicks_data
);
}

private function get_device_chart_data($campaign_id, $wpdb) {

$device_sql = "SELECT
device_type,
COUNT(*) as count
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND device_type IS NOT NULL
GROUP BY device_type
ORDER BY count DESC";

$device_results = $wpdb->get_results($wpdb->prepare($device_sql, $campaign_id));

$device_map = array(
'Desktop' => 0,
'Mobile' => 0,
'Tablet' => 0,
'Unknown' => 0
);

foreach ($device_results as $result) {
$device_type = !empty($result->device_type) ? $result->device_type : 'Unknown';
if (isset($device_map[$device_type])) {
$device_map[$device_type] = intval($result->count);
} else {
$device_map[$device_type] = intval($result->count);
}
}

$devices = array();
foreach ($device_map as $name => $value) {
if ($value > 0) {
$devices[] = array(
'value' => $value,
'name' => $name
);
}
}

$country_device_sql = "SELECT
country_code,
country_name,
device_type,
COUNT(*) as count
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND country_code IS NOT NULL AND device_type IS NOT NULL
GROUP BY country_code, country_name, device_type
ORDER BY count DESC
LIMIT 20";

$country_device_results = $wpdb->get_results($wpdb->prepare($country_device_sql, $campaign_id));

$countries = array();
$country_map = array(
'US' => 'United States',
'GB' => 'United Kingdom',
'CA' => 'Canada',
'AU' => 'Australia',
'DE' => 'Germany',
'FR' => 'France',
'IN' => 'India',
'BR' => 'Brazil',
'JP' => 'Japan',
'MX' => 'Mexico'
);

foreach ($country_device_results as $item) {
$country_name = isset($country_map[$item->country_code])
? $country_map[$item->country_code]
: ($item->country_name ?: $item->country_code);
$device_type = !empty($item->device_type) ? $item->device_type : 'Unknown';

$countries[] = array(
'value' => intval($item->count),
'name' => $country_name,
'device' => $device_type
);
}

return array(
'devices' => $devices,
'countries' => $countries
);
}

private function get_geo_chart_data($campaign_id, $wpdb) {
$geo_sql = "SELECT
country_code,
country_name,
COUNT(*) as count
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND country_code IS NOT NULL
GROUP BY country_code, country_name
ORDER BY count DESC
LIMIT 6";

$geo_results = $wpdb->get_results($wpdb->prepare($geo_sql, $campaign_id));

$country_map = array(
'US' => 'United States',
'GB' => 'United Kingdom',
'CA' => 'Canada',
'AU' => 'Australia',
'DE' => 'Germany',
'FR' => 'France',
'IN' => 'India'
);

$geo = array();
foreach ($geo_results as $item) {
$country_name = isset($country_map[$item->country_code])
? $country_map[$item->country_code]
: ($item->country_name ?: $item->country_code);

$geo[] = array(
'country' => $item->country_code,
'value' => intval($item->count)
);
}

return $geo;
}

private function get_heatmap_chart_data($campaign_id, $wpdb) {
$heatmap_sql = "SELECT
DAYOFWEEK(created_at) as day,
HOUR(created_at) as hour,
COUNT(*) as count
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d
GROUP BY DAYOFWEEK(created_at), HOUR(created_at)";

$heatmap_results = $wpdb->get_results($wpdb->prepare($heatmap_sql, $campaign_id));

$heatmap_map = array();
foreach ($heatmap_results as $result) {
$day = intval($result->day) - 1;
$hour = intval($result->hour);
$heatmap_map[$day][$hour] = intval($result->count);
}

$heatmap_data = array();
for ($d = 0; $d < 7; $d++) {
for ($h = 0; $h < 24; $h++) {
$count = isset($heatmap_map[$d][$h]) ? $heatmap_map[$d][$h] : 0;
$heatmap_data[] = array($h, $d, $count);
}
}

return $heatmap_data;
}

private function get_clients_chart_data($campaign_id, $wpdb) {
$client_sql = "SELECT
user_agent,
COUNT(*) as count
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND user_agent IS NOT NULL
GROUP BY user_agent
ORDER BY count DESC
LIMIT 5";

$client_results = $wpdb->get_results($wpdb->prepare($client_sql, $campaign_id));

$clients = array();
foreach ($client_results as $client) {
$client_name = $this->parse_email_client($client->user_agent);
$clients[] = array(
'value' => intval($client->count),
'name' => $client_name
);
}

return $clients;
}

private function get_world_map_chart_data($campaign_id, $wpdb) {
$country_coords = $this->get_country_coordinates();

$country_sql = "SELECT
country_code,
country_name,
COUNT(CASE WHEN event_type = 'opened' THEN 1 END) as opens,
COUNT(CASE WHEN event_type = 'clicked' THEN 1 END) as clicks
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND country_code IS NOT NULL
GROUP BY country_code, country_name
ORDER BY opens DESC
LIMIT 10";

$country_results = $wpdb->get_results($wpdb->prepare($country_sql, $campaign_id));

$world_map = array();

foreach ($country_results as $country) {
$code = $country->country_code;

if (!isset($country_coords[$code])) {
continue;
}

$cumulative = intval($country->opens) + intval($country->clicks);

$country_item = array(
'name' => $country_coords[$code]['name'],
'coord' => $country_coords[$code]['coord'],
'cumulative' => $cumulative,
'opens' => intval($country->opens),
'clicks' => intval($country->clicks),
'country_code' => $code,
'cities' => array()
);

$city_sql = "SELECT
city_name,
COUNT(CASE WHEN event_type = 'opened' THEN 1 END) as opens,
COUNT(CASE WHEN event_type = 'clicked' THEN 1 END) as clicks
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND country_code = %s AND city_name IS NOT NULL
GROUP BY city_name
ORDER BY opens DESC
LIMIT 5";

$city_results = $wpdb->get_results($wpdb->prepare($city_sql, $campaign_id, $code));

foreach ($city_results as $city) {
$country_item['cities'][] = array(
'name' => $city->city_name,
'opens' => intval($city->opens),
'clicks' => intval($city->clicks)
);
}

$total_cities = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(DISTINCT city_name) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND country_code = %s AND city_name IS NOT NULL",
$campaign_id,
$code
)));

if ($total_cities > 5) {

$others_sql = "SELECT
COUNT(CASE WHEN event_type = 'opened' THEN 1 END) as opens,
COUNT(CASE WHEN event_type = 'clicked' THEN 1 END) as clicks
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND country_code = %s AND city_name IS NOT NULL
AND city_name NOT IN (
SELECT DISTINCT city_name FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND country_code = %s
ORDER BY created_at DESC LIMIT 5
)";

$others = $wpdb->get_row($wpdb->prepare($others_sql, $campaign_id, $code, $campaign_id, $code));

if ($others && (intval($others->opens) > 0 || intval($others->clicks) > 0)) {
$country_item['cities'][] = array(
'name' => 'Others',
'opens' => intval($others->opens),
'clicks' => intval($others->clicks)
);
}
}

$world_map[] = $country_item;
}

return $world_map;
}

public function get_recurring_campaign_template() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$campaign_id = intval($_POST['campaign_id'] ?? 0);

if (!$campaign_id) {
wp_send_json_error(__('Campaign ID required', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$campaign = $wpdb->get_row($wpdb->prepare(
"SELECT email_subject, email_preheader, email_body_content FROM {$wpdb->prefix}ccspmailer_campaigns WHERE id = %d",
$campaign_id
));

if (!$campaign) {
wp_send_json_error(__('Campaign not found', 'ccsp-mailer'));
}

$subject_text = 'Untitled';
if (!empty($campaign->email_subject)) {
try {
$subject_parsed = json_decode($campaign->email_subject, true);
if (isset($subject_parsed['subjects'][0]['text'])) {
$subject_text = $subject_parsed['subjects'][0]['text'];
}
} catch (Exception $e) {
$subject_text = $campaign->email_subject;
}
}

$template = array(
'subject' => $subject_text,
'preheader' => $campaign->email_preheader ?: '',
'html' => $campaign->email_body_content ?: '<div style="padding: 20px; text-align: center; color: #999;">No content available</div>'
);

wp_send_json_success($template);
}

private function format_recurrence_schedule($campaign) {
$type = $campaign->recurring_type ?? 'daily';
$interval = intval($campaign->recurring_interval ?? 1);

$time_start = $campaign->recurring_time_range_start ?? '00:00';
$time_end = $campaign->recurring_time_range_end ?? '23:59';

$time = $campaign->recurring_time ?? $time_start;

$type_label = ucfirst($type);
$interval_text = $interval > 1 ? "every $interval " . strtolower($type) . 's' : "every $type";

if ($type === 'weekly') {
$days = array('', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday');
$day = isset($days[$campaign->recurring_week_day]) ? $days[$campaign->recurring_week_day] : 'Monday';
return "Every $day at $time";
} elseif ($type === 'monthly') {
$day = intval($campaign->recurring_month_day ?? 1);
return "On day $day of every month at $time";
} else {
return "Every day between $time_start and $time_end";
}
}

private function get_ab_variant_geo_distribution($campaign_id, $wpdb, $metric_type = 'opens') {

$event_types = array('opened', 'clicked');
$event_placeholders = implode(',', array_fill(0, count($event_types), '%s'));

$variant_stats_sql = "SELECT
subject_variant,
COUNT(CASE WHEN event_type = 'opened' THEN 1 END) as total_opens,
COUNT(CASE WHEN event_type = 'clicked' THEN 1 END) as total_clicks,
COUNT(*) as total_interactions,
COUNT(DISTINCT subscriber_id) as unique_subscribers,
COUNT(CASE WHEN event_type = 'delivered' THEN 1 END) as delivered
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d
AND event_type IN ($event_placeholders)
AND subject_variant IS NOT NULL
AND subject_variant != ''
GROUP BY subject_variant
ORDER BY total_interactions DESC";

$params = array_merge(array($campaign_id), $event_types);
$variant_results = $wpdb->get_results($wpdb->prepare($variant_stats_sql, ...$params));

if (empty($variant_results)) {
return array(
'innerSeries' => array(),
'outerSeries' => array(),
'cityChartData' => array(),
'legendData' => array(),
'summary' => array()
);
}

$country_stats_sql = "SELECT
subject_variant,
country_code,
country_name,
COUNT(CASE WHEN event_type = 'opened' THEN 1 END) as opens,
COUNT(CASE WHEN event_type = 'clicked' THEN 1 END) as clicks,
COUNT(*) as total_interactions,
COUNT(DISTINCT subscriber_id) as unique_subscribers,
COUNT(CASE WHEN event_type = 'delivered' THEN 1 END) as delivered
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d
AND event_type IN ($event_placeholders)
AND subject_variant IS NOT NULL
AND subject_variant != ''
AND country_code IS NOT NULL
GROUP BY subject_variant, country_code, country_name
ORDER BY subject_variant ASC, total_interactions DESC";

$country_results = $wpdb->get_results($wpdb->prepare($country_stats_sql, ...$params));

$city_stats_sql = "SELECT
subject_variant,
city_name,
country_name,
COUNT(CASE WHEN event_type = 'opened' THEN 1 END) as opens,
COUNT(CASE WHEN event_type = 'clicked' THEN 1 END) as clicks,
COUNT(*) as total_interactions,
COUNT(DISTINCT subscriber_id) as unique_subscribers,
COUNT(CASE WHEN event_type = 'delivered' THEN 1 END) as delivered
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d
AND event_type IN ($event_placeholders)
AND subject_variant IS NOT NULL
AND subject_variant != ''
AND city_name IS NOT NULL
AND city_name != ''
GROUP BY subject_variant, city_name, country_name
ORDER BY subject_variant ASC, total_interactions DESC
LIMIT 50";

$city_results = $wpdb->get_results($wpdb->prepare($city_stats_sql, ...$params));

$inner_series_data = array();
$legend_data = array();
$variant_totals = array();
$variant_colors = array(
'#3b82f6',
'#10b981',
'#f59e0b',
'#ef4444',
'#8b5cf6',
'#06b6d4',
'#ec4899',
'#14b8a6',
'#f97316',
'#6366f1'
);

$color_idx = 0;
foreach ($variant_results as $idx => $variant) {
$variant_name = $variant->subject_variant ?: 'Unknown';
$color = $variant_colors[$idx % count($variant_colors)];

$inner_series_data[] = array(
'value' => intval($variant->total_interactions),
'name' => $variant_name,
'itemStyle' => array('color' => $color),
'label' => array(
'position' => 'inner',
'fontSize' => 12,
'fontWeight' => 'bold'
)
);

$legend_text = strlen($variant_name) > 30
? substr($variant_name, 0, 27) . '...'
: $variant_name;

$legend_data[] = array(
'name' => $legend_text,
'fullName' => $variant_name,
'value' => intval($variant->total_interactions),
'opens' => intval($variant->total_opens),
'clicks' => intval($variant->total_clicks),
'delivered' => intval($variant->delivered),
'color' => $color
);

$variant_totals[$variant_name] = array(
'opens' => intval($variant->total_opens),
'clicks' => intval($variant->total_clicks),
'total' => intval($variant->total_interactions),
'delivered' => intval($variant->delivered),
'color' => $color
);
}

$outer_series_data = array();
$country_data_map = array();

foreach ($country_results as $country) {
$variant_name = $country->subject_variant ?: 'Unknown';
$country_code = $country->country_code ?: 'XX';
$country_name = $country->country_name ?: $country_code;

$outer_name = $country_name . ' - ' . $variant_name;
$color = isset($variant_totals[$variant_name])
? $variant_totals[$variant_name]['color']
: '#94a3b8';

$variant_total = $variant_totals[$variant_name]['total'] ?? 1;
$percentage = round((intval($country->total_interactions) / $variant_total) * 100, 1);

$outer_series_data[] = array(
'value' => intval($country->total_interactions),
'name' => $outer_name,
'itemStyle' => array('color' => $color),
'variant' => $variant_name,
'country' => $country_name,
'country_code' => $country_code,
'percentage' => $percentage
);

$country_data_map[$outer_name] = array(
'variant' => $variant_name,
'country' => $country_name,
'country_code' => $country_code,
'opens' => intval($country->opens),
'clicks' => intval($country->clicks),
'total' => intval($country->total_interactions),
'delivered' => intval($country->delivered),
'unique_subscribers' => intval($country->unique_subscribers),
'percentage' => $percentage
);
}

$city_chart_data = $this->build_city_chart_data($city_results, $variant_totals);

$total_interactions = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type IN ($event_placeholders)
AND subject_variant IS NOT NULL AND subject_variant != ''",
...$params
)));

$summary = array(
'total_variants' => count($variant_results),
'total_interactions' => $total_interactions,
'top_variant' => !empty($variant_results) ? $variant_results[0]->subject_variant : 'N/A',
'top_variant_interactions' => !empty($variant_results) ? intval($variant_results[0]->total_interactions) : 0
);

return array(
'innerSeries' => $inner_series_data,
'outerSeries' => $outer_series_data,
'cityChartData' => $city_chart_data,
'legendData' => $legend_data,
'countryDataMap' => $country_data_map,
'summary' => $summary,
'metric_type' => 'cumulative'
);
}

private function build_city_chart_data($city_results, $variant_totals) {
$cities_map = array();
$variant_names = array();

foreach ($city_results as $city) {
$city_name = $city->city_name ?: 'Unknown';
$variant_name = $city->subject_variant ?: 'Unknown';

if (!isset($cities_map[$city_name])) {
$cities_map[$city_name] = array(
'city' => $city_name,
'country' => $city->country_name ?: 'Unknown',
'variants' => array()
);
}

if (!in_array($variant_name, $variant_names)) {
$variant_names[] = $variant_name;
}

$cities_map[$city_name]['variants'][$variant_name] = intval($city->total_interactions);
}

$yAxis_data = array();
$series_data = array();

foreach ($variant_names as $idx => $variant_name) {
$color = isset($variant_totals[$variant_name])
? $variant_totals[$variant_name]['color']
: '#94a3b8';

$series_data[] = array(
'name' => strlen($variant_name) > 25
? substr($variant_name, 0, 22) . '...'
: $variant_name,
'type' => 'bar',
'data' => array(),
'itemStyle' => array('color' => $color),
'label' => array(
'position' => 'right',
'show' => true,
'fontSize' => 11,
'fontWeight' => 'bold'
)
);
}

$city_idx = 0;
foreach ($cities_map as $city_name => $city_data) {
if ($city_idx >= 12) break;

$yAxis_data[] = $city_name;

foreach ($variant_names as $var_idx => $variant_name) {
$value = isset($city_data['variants'][$variant_name])
? $city_data['variants'][$variant_name]
: 0;
$series_data[$var_idx]['data'][] = $value;
}

$city_idx++;
}

return array(
'yAxis' => $yAxis_data,
'series' => $series_data,
'totalCities' => count($cities_map)
);
}

public function get_recurring_campaign_ab_geo_distribution() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$campaign_id = intval($_POST['campaign_id'] ?? 0);
$metric_type = sanitize_text_field($_POST['metric_type'] ?? 'opens');

if (!$campaign_id) {
wp_send_json_error(__('Campaign ID required', 'ccsp-mailer'));
}

if (!in_array($metric_type, ['opens', 'clicks', 'cumulative'])) {
$metric_type = 'opens';
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$data = $this->get_ab_variant_geo_distribution($campaign_id, $wpdb, $metric_type);

wp_send_json_success($data);
}

public function get_sequence_stats() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$sequence_id = intval($_POST['sequence_id'] ?? 0);

if (!$sequence_id) {
wp_send_json_error(__('Sequence ID required', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$sequence = $wpdb->get_row($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_campaigns WHERE sequence_id = %d LIMIT 1",
$sequence_id
));

if (!$sequence) {
wp_send_json_error(__('Sequence not found', 'ccsp-mailer'));
}

$sequence_detail = !empty($sequence->sequence_detail_json)
? json_decode($sequence->sequence_detail_json, true)
: [];

$total_emails = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_campaigns WHERE sequence_id = %d",
$sequence_id
)));

$tracker_stats = $wpdb->get_row($wpdb->prepare(
"SELECT
COUNT(DISTINCT subscriber_id) as total_enrolled,
SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_subscribers,
SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_subscribers,
SUM(CASE WHEN status = 'paused' THEN 1 ELSE 0 END) as paused_subscribers,
SUM(CASE WHEN status = 'stopped' THEN 1 ELSE 0 END) as stopped_subscribers
FROM {$wpdb->prefix}ccspmailer_sequencetracker
WHERE sequence_id = %d",
$sequence_id
));

$total_enrolled = intval($tracker_stats->total_enrolled ?? 0);
$active_subscribers = intval($tracker_stats->active_subscribers ?? 0);
$completed_subscribers = intval($tracker_stats->completed_subscribers ?? 0);
$paused_subscribers = intval($tracker_stats->paused_subscribers ?? 0);
$stopped_subscribers = intval($tracker_stats->stopped_subscribers ?? 0);

$completion_rate = $total_enrolled > 0
? round(($completed_subscribers / $total_enrolled) * 100, 1)
: 0;

$analytics_agg = $wpdb->get_row($wpdb->prepare(
"SELECT
COUNT(CASE WHEN event_type = 'opened' THEN 1 END) as total_opens,
COUNT(CASE WHEN event_type = 'clicked' THEN 1 END) as total_clicks,
COUNT(CASE WHEN event_type = 'bounced' THEN 1 END) as total_bounces,
COUNT(CASE WHEN event_type = 'unsubscribed' THEN 1 END) as total_unsubscribes,
COUNT(DISTINCT subscriber_id) as unique_subscribers
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE sequence_run_id = %d",
$sequence_id
));

$total_opens = intval($analytics_agg->total_opens ?? 0);
$total_clicks = intval($analytics_agg->total_clicks ?? 0);
$total_sent = intval($sequence->sent_count ?? 0);

$avg_open_rate = $total_sent > 0 ? round(($total_opens / $total_sent) * 100, 1) : 0;
$avg_click_rate = $total_sent > 0 ? round(($total_clicks / $total_sent) * 100, 1) : 0;

$recipient_filter = !empty($sequence->recipient_filter_json)
? json_decode($sequence->recipient_filter_json, true)
: [];

$list_ids = $recipient_filter['include']['lists'] ?? [];
$tag_ids = $recipient_filter['include']['tags'] ?? [];

$lists = [];
$tags = [];

if (!empty($list_ids)) {
$list_placeholders = implode(',', array_fill(0, count($list_ids), '%d'));
$lists = $wpdb->get_results($wpdb->prepare(
"SELECT id, name FROM {$wpdb->prefix}ccspmailer_lists WHERE id IN ($list_placeholders)",
...$list_ids
));
}

if (!empty($tag_ids)) {
$tag_placeholders = implode(',', array_fill(0, count($tag_ids), '%d'));
$tags = $wpdb->get_results($wpdb->prepare(
"SELECT id, name FROM {$wpdb->prefix}ccspmailer_tags WHERE id IN ($tag_placeholders)",
...$tag_ids
));
}

$data = array(
'campaign' => array(
'name' => $sequence_detail['name'] ?? $sequence->name ?? 'Sequence Campaign',
'status' => $sequence->sequence_status ?? 'draft',
'lists' => array_map(function($list) {
return array('id' => intval($list->id), 'name' => $list->name);
}, $lists),
'tags' => array_map(function($tag) {
return array('id' => intval($tag->id), 'name' => $tag->name);
}, $tags),
'dynamic_conditions' => $sequence_detail['conditions'] ?? [],
'stats' => array(
'total_emails' => $total_emails,
'enrolled' => $total_enrolled,
'active' => $active_subscribers,
'completed' => $completed_subscribers,
'avg_open_rate' => $avg_open_rate,
'avg_click_rate' => $avg_click_rate,
'unsubscribes' => intval($analytics_agg->total_unsubscribes ?? 0),
'bounces' => intval($analytics_agg->total_bounces ?? 0),
'subscriber_paused' => $paused_subscribers,
'subscriber_stopped' => $stopped_subscribers
)
),
'statistics' => array(
'total_enrolled' => $total_enrolled,
'active_subscribers' => $active_subscribers,
'completed_subscribers' => $completed_subscribers,
'completion_rate' => $completion_rate
)
);

wp_send_json_success($data);
}

public function get_sequence_steps() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$sequence_id = intval($_POST['sequence_id'] ?? 0);

if (!$sequence_id) {
wp_send_json_error(__('Sequence ID required', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$campaigns = $wpdb->get_results($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_campaigns
WHERE sequence_id = %d
ORDER BY sequence_order ASC",
$sequence_id
));

if (empty($campaigns)) {
wp_send_json_success([]);
}

$steps = [];
foreach ($campaigns as $campaign) {

$queue_stats = $wpdb->get_row($wpdb->prepare(
"SELECT
COUNT(*) as total,
SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
FROM {$wpdb->prefix}ccspmailer_email_queue
WHERE campaign_id = %d",
$campaign->id
));

$total_recipients = intval($queue_stats->total ?? 0);
$sent_count = intval($queue_stats->sent ?? 0);

$analytics = $wpdb->get_row($wpdb->prepare(
"SELECT
COUNT(CASE WHEN event_type = 'opened' THEN 1 END) as opens,
COUNT(CASE WHEN event_type = 'clicked' THEN 1 END) as clicks,
COUNT(CASE WHEN event_type = 'bounced' THEN 1 END) as bounces,
COUNT(CASE WHEN event_type = 'unsubscribed' THEN 1 END) as unsubscribes
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d",
$campaign->id
));

$opens = intval($analytics->opens ?? 0);
$clicks = intval($analytics->clicks ?? 0);
$bounces = intval($analytics->bounces ?? 0);
$unsubscribes = intval($analytics->unsubscribes ?? 0);

$open_rate = $sent_count > 0 ? round(($opens / $sent_count) * 100, 1) : 0;
$click_rate = $sent_count > 0 ? round(($clicks / $sent_count) * 100, 1) : 0;

$subject_json = $campaign->email_subject;
$subject_text = 'Untitled';
$subjects = [];

if (!empty($subject_json)) {
try {
$parsed = json_decode($subject_json, true);
if (isset($parsed['subjects']) && is_array($parsed['subjects'])) {
$subjects = $parsed['subjects'];
if (!empty($subjects[0]['text'])) {
$subject_text = $subjects[0]['text'];
}
} else {
$subject_text = $subject_json;
}
} catch (Exception $e) {
$subject_text = $subject_json;
}
}

$status = 'Scheduled';
if ($campaign->sent_at) {
$status = 'Sent';
} elseif ($campaign->campaign_status === 'sending') {
$status = 'Sending';
}

$sequence_conditions = !empty($campaign->sequence_conditions)
? json_decode($campaign->sequence_conditions, true)
: [];

$steps[] = array(
'id' => intval($campaign->id),
'subject' => $subject_text,
'status' => $status,
'recipients' => $total_recipients,
'sent' => $sent_count,
'opens' => $opens,
'open_rate' => $open_rate,
'clicks' => $clicks,
'click_rate' => $click_rate,
'bounces' => $bounces,
'unsubscribes' => $unsubscribes,
'sent_time' => $campaign->sent_at ? gmdate('Y-m-d g:i A', strtotime($campaign->sent_at)) : 'Not sent',
'subjects' => !empty($subjects) ? $subjects : [['text' => $subject_text, 'percentage' => 100]],
'condition_logic' => $sequence_conditions['type'] ?? 'always_send',
'skip_logic' => $sequence_conditions['fail_action'] ?? 'send_anyway'
);
}

wp_send_json_success($steps);
}

public function get_sequence_activity() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$sequence_id = intval($_POST['sequence_id'] ?? 0);
$page = intval($_POST['page'] ?? 1);
$per_page = intval($_POST['per_page'] ?? 20);
$search = sanitize_text_field($_POST['search'] ?? '');

if (!$sequence_id) {
wp_send_json_error(__('Sequence ID required', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$offset = ($page - 1) * $per_page;

$sequence_campaigns = $wpdb->get_col($wpdb->prepare(
"SELECT id FROM {$wpdb->prefix}ccspmailer_campaigns WHERE sequence_id = %d",
$sequence_id
));

if (empty($sequence_campaigns)) {
wp_send_json_success(array(
'data' => [],
'pagination' => array(
'total' => 0,
'page' => $page,
'per_page' => $per_page
)
));
return;
}

$campaign_placeholders = implode(',', array_fill(0, count($sequence_campaigns), '%d'));
$where = "WHERE a.campaign_id IN ($campaign_placeholders)";
$params = $sequence_campaigns;

if ($search) {
$where .= " AND (s.email LIKE %s OR a.event_type LIKE %s)";
$search_term = '%' . $wpdb->esc_like($search) . '%';
$params[] = $search_term;
$params[] = $search_term;
}

$count_sql = "SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics a
LEFT JOIN {$wpdb->prefix}ccspmailer_subscribers s ON a.subscriber_id = s.id
$where";
$count_prepared = $wpdb->prepare($count_sql, ...$params);
$total = intval($wpdb->get_var($count_prepared));

$params[] = intval($per_page);
$params[] = intval($offset);

$activity_sql = "SELECT a.*, s.email, s.first_name, s.last_name, c.sequence_order as run_id
FROM {$wpdb->prefix}ccspmailer_analytics a
LEFT JOIN {$wpdb->prefix}ccspmailer_subscribers s ON a.subscriber_id = s.id
LEFT JOIN {$wpdb->prefix}ccspmailer_campaigns c ON a.campaign_id = c.id
$where
ORDER BY a.created_at DESC
LIMIT %d OFFSET %d";

$activities = $wpdb->get_results($wpdb->prepare($activity_sql, ...$params));

$formatted = [];
foreach ($activities as $activity) {
$type = ucfirst(str_replace('_', ' ', $activity->event_type));
$type_map = [
'opened' => 'Open',
'clicked' => 'Click',
'bounced' => 'Bounce',
'unsubscribed' => 'Unsubscribe',
'complained' => 'Complaint',
'sent' => 'Sent'
];
$type = $type_map[$activity->event_type] ?? $type;

$name = trim(($activity->first_name ?? '') . ' ' . ($activity->last_name ?? ''));
if (empty($name)) {
$name = $activity->email ?? 'Unknown';
}

$event_data = $activity->event_data ? json_decode($activity->event_data, true) : [];
$detail = $this->get_activity_detail($activity);

$formatted[] = array(
'id' => intval($activity->id),
'time' => gmdate('Y-m-d H:i', strtotime($activity->created_at)),
'run_id' => 'Email ' . intval($activity->run_id ?? 0),
'type' => $type,
'email' => $activity->email ?? 'unknown@example.com',
'name' => $name,
'detail' => $detail,
'ip' => $activity->ip_address ?? '—',
'city' => $activity->city_name ?? '—',
'country' => $activity->country_code ?? '—',
'metadata' => array(
'device' => $activity->device_type ?? 'Unknown',
'browser' => $this->parse_email_client($activity->user_agent ?? ''),
'user_agent' => $activity->user_agent ?? ''
)
);
}

wp_send_json_success(array(
'data' => $formatted,
'pagination' => array(
'total' => $total,
'page' => $page,
'per_page' => $per_page
)
));
}

public function get_sequence_recipients() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$sequence_id = intval($_POST['sequence_id'] ?? 0);
$page = intval($_POST['page'] ?? 1);
$per_page = intval($_POST['per_page'] ?? 20);
$search = sanitize_text_field($_POST['search'] ?? '');
$status = sanitize_text_field($_POST['status'] ?? '');

if (!$sequence_id) {
wp_send_json_error(__('Sequence ID required', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$offset = ($page - 1) * $per_page;

$where = "WHERE st.sequence_id = %d";
$params = [$sequence_id];

if ($search) {
$where .= " AND (s.email LIKE %s OR s.first_name LIKE %s OR s.last_name LIKE %s)";
$search_term = '%' . $wpdb->esc_like($search) . '%';
$params[] = $search_term;
$params[] = $search_term;
$params[] = $search_term;
}

if ($status) {
$where .= " AND st.status = %s";
$params[] = $status;
}

$count_sql = "SELECT COUNT(DISTINCT st.subscriber_id) FROM {$wpdb->prefix}ccspmailer_sequencetracker st
LEFT JOIN {$wpdb->prefix}ccspmailer_subscribers s ON st.subscriber_id = s.id
$where";
$count_prepared = $wpdb->prepare($count_sql, ...$params);
$total = intval($wpdb->get_var($count_prepared));

$params[] = intval($per_page);
$params[] = intval($offset);

$recipient_sql = "SELECT
st.subscriber_id,
st.id as tracker_id,
st.status,
st.current_step as step_number,
st.last_executed_time,
st.next_execution_time,
st.created_at as enrolled_at,
st.execution_attempts,
st.last_error,
st.progress,
s.email,
s.first_name,
s.last_name,
s.timezone,
s.country,
s.city,
COUNT(DISTINCT a.id) as total_interactions,
COUNT(DISTINCT CASE WHEN a.event_type = 'opened' THEN a.id END) as total_opens,
COUNT(DISTINCT CASE WHEN a.event_type = 'clicked' THEN a.id END) as total_clicks
FROM {$wpdb->prefix}ccspmailer_sequencetracker st
LEFT JOIN {$wpdb->prefix}ccspmailer_subscribers s ON st.subscriber_id = s.id
LEFT JOIN {$wpdb->prefix}ccspmailer_analytics a ON st.subscriber_id = a.subscriber_id AND a.campaign_id IN (
SELECT id FROM {$wpdb->prefix}ccspmailer_campaigns WHERE sequence_id = %d
)
$where
GROUP BY st.subscriber_id
ORDER BY st.created_at DESC
LIMIT %d OFFSET %d";

$final_params = array_merge([$sequence_id], $params);
$recipients = $wpdb->get_results($wpdb->prepare($recipient_sql, ...$final_params));

$total_steps = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_campaigns WHERE sequence_id = %d",
$sequence_id
)));

$formatted = [];
foreach ($recipients as $recipient) {
$name = trim(($recipient->first_name ?? '') . ' ' . ($recipient->last_name ?? ''));
if (empty($name)) {
$name = $recipient->email ?? 'Unknown';
}

$current_step = intval($recipient->step_number ?? 0);
$progress_percentage = $total_steps > 0
? round(($current_step / $total_steps) * 100, 0)
: 0;

$formatted[] = array(
'subscriber_id' => intval($recipient->subscriber_id),
'id' => intval($recipient->tracker_id),
'name' => $name,
'email' => $recipient->email,
'current_step' => $current_step,
'total_steps' => $total_steps,
'progress_percentage' => $progress_percentage,
'status' => ucfirst($recipient->status ?? 'active'),
'timezone' => $recipient->timezone ?? 'UTC',
'country' => $recipient->country ?? '—',
'city' => $recipient->city ?? '—',
'execution_attempts' => intval($recipient->execution_attempts ?? 0),
'last_error' => $recipient->last_error ?? null,
'total_interactions' => intval($recipient->total_interactions ?? 0),
'total_opens' => intval($recipient->total_opens ?? 0),
'total_clicks' => intval($recipient->total_clicks ?? 0),

'last_executed_time_iso' => $recipient->last_executed_time ?? null,
'next_execution_time_iso' => $recipient->next_execution_time ?? null,
'enrolled_at_iso' => $recipient->enrolled_at ?? null,
'avatar_bg' => $this->generate_avatar_color($recipient->email)
);
}

wp_send_json_success(array(
'data' => $formatted,
'pagination' => array(
'total' => $total,
'page' => $page,
'per_page' => $per_page
)
));
}

public function get_sequence_charts() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$sequence_id = intval($_POST['sequence_id'] ?? 0);

if (!$sequence_id) {
wp_send_json_error(__('Sequence ID required', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$campaign_ids = $wpdb->get_col($wpdb->prepare(
"SELECT id FROM {$wpdb->prefix}ccspmailer_campaigns WHERE sequence_id = %d",
$sequence_id
));

if (empty($campaign_ids)) {
wp_send_json_error(__('No campaigns in sequence', 'ccsp-mailer'));
}

$trend_data = $this->get_sequence_trend_data($campaign_ids, $wpdb);

$device_data = $this->get_sequence_device_data($campaign_ids, $wpdb);

$geo_data = $this->get_sequence_geo_data($campaign_ids, $wpdb);

$heatmap_data = $this->get_sequence_heatmap_data($campaign_ids, $wpdb);

$clients_data = $this->get_sequence_clients_data($campaign_ids, $wpdb);

$world_map_data = $this->get_sequence_world_map_data($campaign_ids, $wpdb);

$ab_variant_data = $this->get_sequence_ab_variant_data($campaign_ids, $wpdb);

$ab_city_data = $this->get_sequence_ab_city_data($campaign_ids, $wpdb);

wp_send_json_success(array(
'trend' => $trend_data,
'devices' => $device_data,
'geo' => $geo_data,
'heatmap' => $heatmap_data,
'clients' => $clients_data,
'worldMapEnhanced' => $world_map_data,
'abVariantGeoDist' => $ab_variant_data,
'abcityChartData' => $ab_city_data
));
}

private function get_sequence_trend_data($campaign_ids, $wpdb) {

$dates = array();
$today = new DateTime();
for ($i = 6; $i >= 0; $i--) {
$date = clone $today;
$date->modify("-{$i} days");
$dates[] = $date->format('Y-m-d');
}

$campaign_placeholders = implode(',', array_fill(0, count($campaign_ids), '%d'));
$campaigns_info = $wpdb->get_results($wpdb->prepare(
"SELECT id, name FROM {$wpdb->prefix}ccspmailer_campaigns WHERE id IN ($campaign_placeholders)",
...$campaign_ids
));

$campaign_names = [];
foreach ($campaigns_info as $camp) {
$campaign_names[$camp->id] = $camp->name;
}

$cumulative_sent = [];
$cumulative_opens = [];
$cumulative_clicks = [];
$campaign_data = [];

foreach ($campaign_ids as $camp_id) {
$campaign_data[$camp_id] = [
'campaign_id' => intval($camp_id),
'campaign_name' => $campaign_names[$camp_id] ?? 'Unknown',
'sent' => [],
'opens' => [],
'clicks' => []
];
}

$formatted_dates = [];

foreach ($dates as $date) {

$formatted_dates[] = gmdate('D', strtotime($date));

$cum_sent = 0;
$cum_opens = 0;
$cum_clicks = 0;

foreach ($campaign_ids as $camp_id) {

$sent_count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_email_queue
WHERE campaign_id = %d AND status IN ('sent', 'delivered') AND DATE(sent_at) = %s",
$camp_id,
$date
)));

$campaign_data[$camp_id]['sent'][] = $sent_count;
$cum_sent += $sent_count;

$opens_count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'opened' AND DATE(created_at) = %s",
$camp_id,
$date
)));

$campaign_data[$camp_id]['opens'][] = $opens_count;
$cum_opens += $opens_count;

$clicks_count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'clicked' AND DATE(created_at) = %s",
$camp_id,
$date
)));

$campaign_data[$camp_id]['clicks'][] = $clicks_count;
$cum_clicks += $clicks_count;
}

$cumulative_sent[] = $cum_sent;
$cumulative_opens[] = $cum_opens;
$cumulative_clicks[] = $cum_clicks;
}

$formatted_campaigns = [];
foreach ($campaign_data as $camp_id => $data) {
$formatted_campaigns[] = [
'campaign_id' => $data['campaign_id'],
'campaign_name' => $data['campaign_name'],
'series' => [
'sent' => $data['sent'],
'opens' => $data['opens'],
'clicks' => $data['clicks']
]
];
}

return [
'xAxis' => $formatted_dates,
'cumulative' => [
'sent' => $cumulative_sent,
'opens' => $cumulative_opens,
'clicks' => $cumulative_clicks
],
'campaigns' => $formatted_campaigns
];
}

private function get_sequence_device_data($campaign_ids, $wpdb) {
$campaign_placeholders = implode(',', array_fill(0, count($campaign_ids), '%d'));

$campaigns_info = $wpdb->get_results($wpdb->prepare(
"SELECT id, name FROM {$wpdb->prefix}ccspmailer_campaigns WHERE id IN ($campaign_placeholders)",
...$campaign_ids
));

$campaign_names = [];
foreach ($campaigns_info as $camp) {
$campaign_names[$camp->id] = $camp->name;
}

$device_sql = "SELECT device_type, COUNT(*) as count
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id IN ($campaign_placeholders) AND device_type IS NOT NULL
GROUP BY device_type
ORDER BY count DESC";

$device_results = $wpdb->get_results($wpdb->prepare($device_sql, ...$campaign_ids));

$cumulative_device_map = ['Desktop' => 0, 'Mobile' => 0, 'Tablet' => 0, 'Unknown' => 0];
foreach ($device_results as $result) {
$type = !empty($result->device_type) ? $result->device_type : 'Unknown';
$cumulative_device_map[$type] = intval($result->count);
}

$cumulative_devices = [];
foreach ($cumulative_device_map as $name => $value) {
if ($value > 0) {
$cumulative_devices[] = ['value' => $value, 'name' => $name];
}
}

$country_device_sql = "SELECT country_code, country_name, device_type, COUNT(*) as count
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id IN ($campaign_placeholders) AND country_code IS NOT NULL AND device_type IS NOT NULL
GROUP BY country_code, country_name, device_type
ORDER BY count DESC
LIMIT 20";

$country_device_results = $wpdb->get_results($wpdb->prepare($country_device_sql, ...$campaign_ids));

$country_map = [
'US' => 'United States', 'GB' => 'United Kingdom', 'CA' => 'Canada',
'AU' => 'Australia', 'DE' => 'Germany', 'FR' => 'France',
'IN' => 'India', 'BR' => 'Brazil', 'JP' => 'Japan', 'MX' => 'Mexico'
];

$cumulative_countries = [];
foreach ($country_device_results as $item) {
$country_name = $country_map[$item->country_code] ?? $item->country_name ?? $item->country_code;
$device_type = !empty($item->device_type) ? $item->device_type : 'Unknown';

$cumulative_countries[] = [
'value' => intval($item->count),
'name' => $country_name,
'device' => $device_type,
'country_code' => $item->country_code
];
}

$campaigns_device_data = [];
foreach ($campaign_ids as $camp_id) {

$camp_device_sql = "SELECT device_type, COUNT(*) as count
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND device_type IS NOT NULL
GROUP BY device_type
ORDER BY count DESC";

$camp_device_results = $wpdb->get_results($wpdb->prepare($camp_device_sql, $camp_id));

$camp_device_map = ['Desktop' => 0, 'Mobile' => 0, 'Tablet' => 0, 'Unknown' => 0];
foreach ($camp_device_results as $result) {
$type = !empty($result->device_type) ? $result->device_type : 'Unknown';
$camp_device_map[$type] = intval($result->count);
}

$camp_devices = [];
foreach ($camp_device_map as $name => $value) {
if ($value > 0) {
$camp_devices[] = ['value' => $value, 'name' => $name];
}
}

$camp_country_sql = "SELECT country_code, country_name, device_type, COUNT(*) as count
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND country_code IS NOT NULL AND device_type IS NOT NULL
GROUP BY country_code, country_name, device_type
ORDER BY count DESC
LIMIT 15";

$camp_country_results = $wpdb->get_results($wpdb->prepare($camp_country_sql, $camp_id));

$camp_countries = [];
foreach ($camp_country_results as $item) {
$country_name = $country_map[$item->country_code] ?? $item->country_name ?? $item->country_code;
$device_type = !empty($item->device_type) ? $item->device_type : 'Unknown';

$camp_countries[] = [
'value' => intval($item->count),
'name' => $country_name,
'device' => $device_type,
'country_code' => $item->country_code
];
}

$campaigns_device_data[] = [
'campaign_id' => intval($camp_id),
'campaign_name' => $campaign_names[$camp_id] ?? 'Unknown',
'devices' => $camp_devices,
'countries' => $camp_countries
];
}

return [
'cumulative' => [
'devices' => $cumulative_devices,
'countries' => $cumulative_countries
],
'campaigns' => $campaigns_device_data
];
}

private function get_sequence_geo_data($campaign_ids, $wpdb) {
$campaign_placeholders = implode(',', array_fill(0, count($campaign_ids), '%d'));

$campaigns_info = $wpdb->get_results($wpdb->prepare(
"SELECT id, name FROM {$wpdb->prefix}ccspmailer_campaigns WHERE id IN ($campaign_placeholders)",
...$campaign_ids
));

$campaign_names = [];
foreach ($campaigns_info as $camp) {
$campaign_names[$camp->id] = $camp->name;
}

$country_map = [
'US' => 'United States', 'GB' => 'United Kingdom', 'CA' => 'Canada',
'AU' => 'Australia', 'DE' => 'Germany', 'FR' => 'France', 'IN' => 'India'
];

$geo_sql = "SELECT country_code, country_name, COUNT(*) as count
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id IN ($campaign_placeholders) AND country_code IS NOT NULL
GROUP BY country_code, country_name
ORDER BY count DESC
LIMIT 6";

$geo_results = $wpdb->get_results($wpdb->prepare($geo_sql, ...$campaign_ids));

$cumulative_geo = [];
foreach ($geo_results as $item) {
$country_name = $country_map[$item->country_code] ?? $item->country_name ?? $item->country_code;
$cumulative_geo[] = [
'country' => $item->country_code,
'country_name' => $country_name,
'value' => intval($item->count)
];
}

$campaigns_geo_data = [];
foreach ($campaign_ids as $camp_id) {
$camp_geo_sql = "SELECT country_code, country_name, COUNT(*) as count
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND country_code IS NOT NULL
GROUP BY country_code, country_name
ORDER BY count DESC
LIMIT 6";

$camp_geo_results = $wpdb->get_results($wpdb->prepare($camp_geo_sql, $camp_id));

$camp_geo = [];
foreach ($camp_geo_results as $item) {
$country_name = $country_map[$item->country_code] ?? $item->country_name ?? $item->country_code;
$camp_geo[] = [
'country' => $item->country_code,
'country_name' => $country_name,
'value' => intval($item->count)
];
}

$campaigns_geo_data[] = [
'campaign_id' => intval($camp_id),
'campaign_name' => $campaign_names[$camp_id] ?? 'Unknown',
'data' => $camp_geo
];
}

return [
'cumulative' => $cumulative_geo,
'campaigns' => $campaigns_geo_data
];
}

private function get_sequence_heatmap_data($campaign_ids, $wpdb) {
$campaign_placeholders = implode(',', array_fill(0, count($campaign_ids), '%d'));

$campaigns_info = $wpdb->get_results($wpdb->prepare(
"SELECT id, name FROM {$wpdb->prefix}ccspmailer_campaigns WHERE id IN ($campaign_placeholders)",
...$campaign_ids
));

$campaign_names = [];
foreach ($campaigns_info as $camp) {
$campaign_names[$camp->id] = $camp->name;
}

$heatmap_sql = "SELECT DAYOFWEEK(created_at) as day, HOUR(created_at) as hour, COUNT(*) as count
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id IN ($campaign_placeholders)
GROUP BY DAYOFWEEK(created_at), HOUR(created_at)";

$heatmap_results = $wpdb->get_results($wpdb->prepare($heatmap_sql, ...$campaign_ids));

$heatmap_map = [];
foreach ($heatmap_results as $result) {
$day = intval($result->day) - 1;
$hour = intval($result->hour);
$heatmap_map[$day][$hour] = intval($result->count);
}

$cumulative_heatmap = [];
for ($d = 0; $d < 7; $d++) {
for ($h = 0; $h < 24; $h++) {
$count = isset($heatmap_map[$d][$h]) ? $heatmap_map[$d][$h] : 0;
$cumulative_heatmap[] = [$h, $d, $count];
}
}

$campaigns_heatmap_data = [];
foreach ($campaign_ids as $camp_id) {
$camp_heatmap_sql = "SELECT DAYOFWEEK(created_at) as day, HOUR(created_at) as hour, COUNT(*) as count
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d
GROUP BY DAYOFWEEK(created_at), HOUR(created_at)";

$camp_heatmap_results = $wpdb->get_results($wpdb->prepare($camp_heatmap_sql, $camp_id));

$camp_heatmap_map = [];
foreach ($camp_heatmap_results as $result) {
$day = intval($result->day) - 1;
$hour = intval($result->hour);
$camp_heatmap_map[$day][$hour] = intval($result->count);
}

$camp_heatmap = [];
for ($d = 0; $d < 7; $d++) {
for ($h = 0; $h < 24; $h++) {
$count = isset($camp_heatmap_map[$d][$h]) ? $camp_heatmap_map[$d][$h] : 0;
$camp_heatmap[] = [$h, $d, $count];
}
}

$campaigns_heatmap_data[] = [
'campaign_id' => intval($camp_id),
'campaign_name' => $campaign_names[$camp_id] ?? 'Unknown',
'data' => $camp_heatmap
];
}

return [
'cumulative' => $cumulative_heatmap,
'campaigns' => $campaigns_heatmap_data
];
}

private function get_sequence_clients_data($campaign_ids, $wpdb) {
$campaign_placeholders = implode(',', array_fill(0, count($campaign_ids), '%d'));

$campaigns_info = $wpdb->get_results($wpdb->prepare(
"SELECT id, name FROM {$wpdb->prefix}ccspmailer_campaigns WHERE id IN ($campaign_placeholders)",
...$campaign_ids
));

$campaign_names = [];
foreach ($campaigns_info as $camp) {
$campaign_names[$camp->id] = $camp->name;
}

$client_sql = "SELECT user_agent, COUNT(*) as count
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id IN ($campaign_placeholders) AND user_agent IS NOT NULL
GROUP BY user_agent
ORDER BY count DESC
LIMIT 5";

$client_results = $wpdb->get_results($wpdb->prepare($client_sql, ...$campaign_ids));

$cumulative_clients = [];
foreach ($client_results as $client) {
$client_name = $this->parse_email_client($client->user_agent);
$cumulative_clients[] = [
'value' => intval($client->count),
'name' => $client_name
];
}

$campaigns_clients_data = [];
foreach ($campaign_ids as $camp_id) {
$camp_client_sql = "SELECT user_agent, COUNT(*) as count
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND user_agent IS NOT NULL
GROUP BY user_agent
ORDER BY count DESC
LIMIT 5";

$camp_client_results = $wpdb->get_results($wpdb->prepare($camp_client_sql, $camp_id));

$camp_clients = [];
foreach ($camp_client_results as $client) {
$client_name = $this->parse_email_client($client->user_agent);
$camp_clients[] = [
'value' => intval($client->count),
'name' => $client_name
];
}

$campaigns_clients_data[] = [
'campaign_id' => intval($camp_id),
'campaign_name' => $campaign_names[$camp_id] ?? 'Unknown',
'data' => $camp_clients
];
}

return [
'cumulative' => $cumulative_clients,
'campaigns' => $campaigns_clients_data
];
}

private function get_sequence_world_map_data($campaign_ids, $wpdb) {
$campaign_placeholders = implode(',', array_fill(0, count($campaign_ids), '%d'));

$campaigns_info = $wpdb->get_results($wpdb->prepare(
"SELECT id, name FROM {$wpdb->prefix}ccspmailer_campaigns WHERE id IN ($campaign_placeholders)",
...$campaign_ids
));

$campaign_names = [];
foreach ($campaigns_info as $camp) {
$campaign_names[$camp->id] = $camp->name;
}

$country_coords = $this->get_country_coordinates();

$country_sql = "SELECT country_code, country_name,
COUNT(CASE WHEN event_type = 'opened' THEN 1 END) as opens,
COUNT(CASE WHEN event_type = 'clicked' THEN 1 END) as clicks
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id IN ($campaign_placeholders) AND country_code IS NOT NULL
GROUP BY country_code, country_name
ORDER BY opens DESC
LIMIT 10";

$country_results = $wpdb->get_results($wpdb->prepare($country_sql, ...$campaign_ids));

$cumulative_world_map = [];
foreach ($country_results as $country) {
$code = $country->country_code;
if (!isset($country_coords[$code])) continue;

$cumulative = intval($country->opens) + intval($country->clicks);

$country_item = [
'name' => $country_coords[$code]['name'],
'coord' => $country_coords[$code]['coord'],
'cumulative' => $cumulative,
'opens' => intval($country->opens),
'clicks' => intval($country->clicks),
'country_code' => $code,
'cities' => []
];

$city_sql = "SELECT city_name,
COUNT(CASE WHEN event_type = 'opened' THEN 1 END) as opens,
COUNT(CASE WHEN event_type = 'clicked' THEN 1 END) as clicks
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id IN ($campaign_placeholders) AND country_code = %s AND city_name IS NOT NULL
GROUP BY city_name
ORDER BY opens DESC
LIMIT 5";

$prepare_args = array_merge(array($city_sql), $campaign_ids, array($code));

$prepared_query = call_user_func_array(
array($wpdb, 'prepare'),
$prepare_args
);

$city_results = $wpdb->get_results($prepared_query);

foreach ($city_results as $city) {
$country_item['cities'][] = [
'name' => $city->city_name ?? 'Unknown',
'opens' => intval($city->opens),
'clicks' => intval($city->clicks)
];
}

$cumulative_world_map[] = $country_item;
}

$campaigns_world_data = [];
foreach ($campaign_ids as $camp_id) {
$camp_country_sql = "SELECT country_code, country_name,
COUNT(CASE WHEN event_type = 'opened' THEN 1 END) as opens,
COUNT(CASE WHEN event_type = 'clicked' THEN 1 END) as clicks
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND country_code IS NOT NULL
GROUP BY country_code, country_name
ORDER BY opens DESC
LIMIT 8";

$camp_country_results = $wpdb->get_results($wpdb->prepare($camp_country_sql, $camp_id));

$camp_world_map = [];
foreach ($camp_country_results as $country) {
$code = $country->country_code;
if (!isset($country_coords[$code])) continue;

$cumulative = intval($country->opens) + intval($country->clicks);

$country_item = [
'name' => $country_coords[$code]['name'],
'coord' => $country_coords[$code]['coord'],
'cumulative' => $cumulative,
'opens' => intval($country->opens),
'clicks' => intval($country->clicks),
'country_code' => $code,
'cities' => []
];

$camp_city_sql = "SELECT city_name,
COUNT(CASE WHEN event_type = 'opened' THEN 1 END) as opens,
COUNT(CASE WHEN event_type = 'clicked' THEN 1 END) as clicks
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND country_code = %s AND city_name IS NOT NULL
GROUP BY city_name
ORDER BY opens DESC
LIMIT 5";

$camp_city_results = $wpdb->get_results($wpdb->prepare($camp_city_sql, $camp_id, $code));

foreach ($camp_city_results as $city) {
$country_item['cities'][] = [
'name' => $city->city_name ?? 'Unknown',
'opens' => intval($city->opens),
'clicks' => intval($city->clicks)
];
}

$camp_world_map[] = $country_item;
}

$campaigns_world_data[] = [
'campaign_id' => intval($camp_id),
'campaign_name' => $campaign_names[$camp_id] ?? 'Unknown',
'data' => $camp_world_map
];
}

return [
'cumulative' => $cumulative_world_map,
'campaigns' => $campaigns_world_data
];
}

private function get_sequence_ab_variant_data($campaign_ids, $wpdb) {
$campaign_placeholders = implode(',', array_fill(0, count($campaign_ids), '%d'));

$campaigns_info = $wpdb->get_results($wpdb->prepare(
"SELECT id, name FROM {$wpdb->prefix}ccspmailer_campaigns WHERE id IN ($campaign_placeholders)",
...$campaign_ids
));

$campaign_names = [];
foreach ($campaigns_info as $camp) {
$campaign_names[$camp->id] = $camp->name;
}

$variant_colors = ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#06b6d4', '#ec4899', '#14b8a6', '#f97316', '#6366f1'];

$cumulative_variant_sql = "SELECT subject_variant,
COUNT(*) as total_interactions,
COUNT(CASE WHEN event_type = 'opened' THEN 1 END) as total_opens,
COUNT(CASE WHEN event_type = 'clicked' THEN 1 END) as total_clicks
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id IN ($campaign_placeholders) AND subject_variant IS NOT NULL AND subject_variant != ''
GROUP BY subject_variant
ORDER BY total_interactions DESC";

$cumulative_variant_results = $wpdb->get_results($wpdb->prepare($cumulative_variant_sql, ...$campaign_ids));

$cumulative_inner_series = [];
$legend_data = [];
$variant_totals = [];
$color_idx = 0;

foreach ($cumulative_variant_results as $variant) {
$color = $variant_colors[$color_idx % count($variant_colors)];
$variant_name = $variant->subject_variant ?: 'Unknown';

$cumulative_inner_series[] = [
'value' => intval($variant->total_interactions),
'name' => $variant_name,
'itemStyle' => ['color' => $color]
];

$display_name = strlen($variant_name) > 30 ? substr($variant_name, 0, 27) . '...' : $variant_name;

$legend_data[] = [
'name' => $display_name,
'fullName' => $variant_name,
'value' => intval($variant->total_interactions),
'opens' => intval($variant->total_opens),
'clicks' => intval($variant->total_clicks),
'color' => $color
];

$variant_totals[$variant_name] = [
'opens' => intval($variant->total_opens),
'clicks' => intval($variant->total_clicks),
'total' => intval($variant->total_interactions),
'color' => $color
];

$color_idx++;
}

$cumulative_total_interactions = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id IN ($campaign_placeholders) AND subject_variant IS NOT NULL AND subject_variant != ''",
...$campaign_ids
)));

$campaigns_ab_data = [];
foreach ($campaign_ids as $camp_id) {
$camp_variant_sql = "SELECT subject_variant,
COUNT(*) as total_interactions,
COUNT(CASE WHEN event_type = 'opened' THEN 1 END) as total_opens,
COUNT(CASE WHEN event_type = 'clicked' THEN 1 END) as total_clicks
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND subject_variant IS NOT NULL AND subject_variant != ''
GROUP BY subject_variant
ORDER BY total_interactions DESC";

$camp_variant_results = $wpdb->get_results($wpdb->prepare($camp_variant_sql, $camp_id));

$camp_inner_series = [];
$color_idx = 0;

foreach ($camp_variant_results as $variant) {
$color = $variant_colors[$color_idx % count($variant_colors)];
$variant_name = $variant->subject_variant ?: 'Unknown';

$camp_inner_series[] = [
'value' => intval($variant->total_interactions),
'name' => $variant_name,
'itemStyle' => ['color' => $color]
];

$color_idx++;
}

$campaigns_ab_data[] = [
'campaign_id' => intval($camp_id),
'campaign_name' => $campaign_names[$camp_id] ?? 'Unknown',
'innerSeries' => $camp_inner_series
];
}

return [
'cumulative' => [
'innerSeries' => $cumulative_inner_series,
'outerSeries' => []
],
'legendData' => $legend_data,
'campaigns' => $campaigns_ab_data,
'summary' => [
'total_variants' => count($cumulative_variant_results),
'total_interactions' => $cumulative_total_interactions,
'top_variant' => !empty($cumulative_variant_results) ? $cumulative_variant_results[0]->subject_variant : 'N/A'
]
];
}

private function get_sequence_ab_city_data($campaign_ids, $wpdb) {
$campaign_placeholders = implode(',', array_fill(0, count($campaign_ids), '%d'));

$campaigns_info = $wpdb->get_results($wpdb->prepare(
"SELECT id, name FROM {$wpdb->prefix}ccspmailer_campaigns WHERE id IN ($campaign_placeholders)",
...$campaign_ids
));

$campaign_names = [];
foreach ($campaigns_info as $camp) {
$campaign_names[$camp->id] = $camp->name;
}

$cumulative_city_sql = "SELECT city_name, subject_variant, COUNT(*) as total_interactions
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id IN ($campaign_placeholders) AND city_name IS NOT NULL AND city_name != '' AND subject_variant IS NOT NULL AND subject_variant != ''
GROUP BY city_name, subject_variant
ORDER BY total_interactions DESC
LIMIT 30";

$cumulative_city_results = $wpdb->get_results($wpdb->prepare($cumulative_city_sql, ...$campaign_ids));

$cities = [];
$cities_map = [];
foreach ($cumulative_city_results as $item) {
if (!isset($cities_map[$item->city_name])) {
$cities[] = $item->city_name;
$cities_map[$item->city_name] = true;
}
}

$variants = array_unique(array_map(function($r) { return $r->subject_variant; }, $cumulative_city_results));

$variant_colors = ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'];
$cumulative_series = [];
$color_idx = 0;

foreach ($variants as $variant) {
$series_data = [];
foreach ($cities as $city) {
$value = 0;
foreach ($cumulative_city_results as $item) {
if ($item->city_name === $city && $item->subject_variant === $variant) {
$value = intval($item->total_interactions);
break;
}
}
$series_data[] = $value;
}

$cumulative_series[] = [
'name' => $variant ?: 'Unknown',
'type' => 'bar',
'data' => $series_data,
'itemStyle' => ['color' => $variant_colors[$color_idx % count($variant_colors)]],
'borderRadius' => [0, 4, 4, 0]
];

$color_idx++;
}

$campaigns_city_data = [];
foreach ($campaign_ids as $camp_id) {
$camp_city_sql = "SELECT city_name, subject_variant, COUNT(*) as total_interactions
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND city_name IS NOT NULL AND city_name != '' AND subject_variant IS NOT NULL AND subject_variant != ''
GROUP BY city_name, subject_variant
ORDER BY total_interactions DESC
LIMIT 15";

$camp_city_results = $wpdb->get_results($wpdb->prepare($camp_city_sql, $camp_id));

$camp_cities = [];
$camp_cities_map = [];
foreach ($camp_city_results as $item) {
if (!isset($camp_cities_map[$item->city_name])) {
$camp_cities[] = $item->city_name;
$camp_cities_map[$item->city_name] = true;
}
}

$camp_variants = array_unique(array_map(function($r) { return $r->subject_variant; }, $camp_city_results));

$camp_series = [];
$color_idx = 0;

foreach ($camp_variants as $variant) {
$series_data = [];
foreach ($camp_cities as $city) {
$value = 0;
foreach ($camp_city_results as $item) {
if ($item->city_name === $city && $item->subject_variant === $variant) {
$value = intval($item->total_interactions);
break;
}
}
$series_data[] = $value;
}

$camp_series[] = [
'name' => $variant ?: 'Unknown',
'type' => 'bar',
'data' => $series_data,
'itemStyle' => ['color' => $variant_colors[$color_idx % count($variant_colors)]],
'borderRadius' => [0, 4, 4, 0]
];

$color_idx++;
}

$campaigns_city_data[] = [
'campaign_id' => intval($camp_id),
'campaign_name' => $campaign_names[$camp_id] ?? 'Unknown',
'yAxis' => $camp_cities,
'series' => $camp_series
];
}

return [
'yAxis' => $cities,
'cumulative' => [
'series' => $cumulative_series
],
'campaigns' => $campaigns_city_data
];
}

private function generate_avatar_color($email) {
$colors = ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#06b6d4'];
$hash = ord($email[0]);
return $colors[$hash % count($colors)];
}

public function get_sequence_templates() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$sequence_id = intval($_POST['sequence_id'] ?? 0);

if (!$sequence_id) {
wp_send_json_error(__('Sequence ID required', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$campaigns = $wpdb->get_results($wpdb->prepare(
"SELECT
id,
name,
email_subject,
email_body_content,
email_preheader,
sequence_order,
campaign_status
FROM {$wpdb->prefix}ccspmailer_campaigns
WHERE sequence_id = %d
ORDER BY sequence_order ASC",
$sequence_id
));

if (empty($campaigns)) {
wp_send_json_success([]);
return;
}

$templates = [];

foreach ($campaigns as $campaign) {

$subject_text = 'Untitled Email';
$subject_json = $campaign->email_subject;

if (!empty($subject_json)) {
try {
$parsed = json_decode($subject_json, true);

if (isset($parsed['subjects']) && is_array($parsed['subjects'])) {
if (!empty($parsed['subjects'][0]['text'])) {
$subject_text = $parsed['subjects'][0]['text'];
}
}

elseif (is_string($parsed)) {
$subject_text = $parsed;
}

else {
$subject_text = $subject_json;
}
} catch (Exception $e) {

$subject_text = $subject_json;
}
}

$html_content = !empty($campaign->email_body_content)
? $campaign->email_body_content
: '<div style="padding: 20px; text-align: center; color: #999;">No email content available</div>';

$preheader = $campaign->email_preheader ?? '';

$templates[] = array(
'id' => intval($campaign->id),
'step_number' => intval($campaign->sequence_order),
'campaign_name' => $campaign->name,
'subject' => $subject_text,
'preheader' => $preheader,
'html' => $html_content,
'status' => $campaign->campaign_status
);
}

wp_send_json_success($templates);
}

public function get_outgoing_webhook_overview() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$webhook_id = intval($_POST['webhook_id'] ?? 0);
$page = intval($_POST['page'] ?? 1);
$per_page = intval($_POST['per_page'] ?? 10);
$search = sanitize_text_field($_POST['search'] ?? '');

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$webhook = $wpdb->get_row($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_webhook_configs_outgoing WHERE id = %d",
$webhook_id
));

if (!$webhook) {
wp_send_json_error(__('Webhook not found', 'ccsp-mailer'));
return;
}

$total_executions = intval($webhook->total_sent);
$successful = intval($webhook->success_count);
$failed = intval($webhook->failure_count);
$pending = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_queue_outgoing
WHERE webhook_id = %d AND status = 'pending'",
$webhook_id
)));

$success_rate = $total_executions > 0 ? round(($successful / $total_executions) * 100, 2) : 0;

$avg_response_time = intval($wpdb->get_var($wpdb->prepare(
"SELECT AVG(execution_time_ms) FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE webhook_id = %d AND status = 'success'",
$webhook_id
)) ?? 0);

$exec_over_time = $this->get_webhook_executions_timeline($webhook_id, 16);

$success_failed_over_time = $this->get_webhook_success_failed_timeline($webhook_id, 16);

$top_destinations = $this->get_webhook_top_destinations($webhook_id, 5);

$offset = ($page - 1) * $per_page;
$where = "webhook_id = {$webhook_id}";

if (!empty($search)) {
$search_escaped = $wpdb->esc_like($search);
$where .= " AND (request_url LIKE '%{$search_escaped}%')";
}

$total_items = intval($wpdb->get_var("
SELECT COUNT(DISTINCT request_url) FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE {$where}
"));

$destinations = $wpdb->get_results("
SELECT
request_url as destination,
'REST API' as type,
COUNT(*) as total,
SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as successful,
SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
ROUND(SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) / COUNT(*) * 100, 2) as success_rate,
ROUND(AVG(execution_time_ms), 0) as avg_time
FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE {$where}
GROUP BY request_url
LIMIT {$offset}, {$per_page}
");

wp_send_json_success(array(
'stats' => array(
'total_executions' => $total_executions,
'successful' => $successful,
'failed' => $failed,
'pending' => $pending,
'success_rate' => $success_rate,
'avg_response_time' => $avg_response_time
),
'execOverTime' => $exec_over_time,
'successFailedOverTime' => $success_failed_over_time,
'topDestinations' => $top_destinations,
'destinationTable' => $destinations,
'totalItems' => $total_items
));
}

public function get_outgoing_webhook_destinations() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$webhook_id = intval($_POST['webhook_id'] ?? 0);
$page = intval($_POST['page'] ?? 1);
$per_page = intval($_POST['per_page'] ?? 10);
$search = sanitize_text_field($_POST['search'] ?? '');
$status_filter = sanitize_text_field($_POST['status'] ?? '');

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$offset = ($page - 1) * $per_page;

$where = "webhook_id = {$webhook_id}";
if (!empty($search)) {
$search_escaped = $wpdb->esc_like($search);
$where .= " AND (request_url LIKE '%{$search_escaped}%')";
}

$destinations_raw = $wpdb->get_results("
SELECT
request_url as destination,
COUNT(*) as total,
SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as successful,
ROUND(SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) / COUNT(*) * 100, 2) as success_rate,
ROUND(AVG(execution_time_ms), 0) as avg_time,
CASE
WHEN ROUND(SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) / COUNT(*) * 100, 2) >= 95 THEN 'healthy'
ELSE 'degraded'
END as status
FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE {$where}
GROUP BY request_url
ORDER BY destination
");

$destinations = $destinations_raw;
if (!empty($status_filter)) {
$destinations = array_filter($destinations, function($d) use ($status_filter) {
return $d->status === $status_filter;
});
}

$total_items = count($destinations);
$destinations = array_slice($destinations, $offset, $per_page);

$total_destinations = count($destinations_raw);
$healthy = count(array_filter($destinations_raw, function($d) { return $d->status === 'healthy'; }));
$degraded = $total_destinations - $healthy;

$overall_success_rate = 0;
if (count($destinations_raw) > 0) {
$total_success = 0;
$total_count = 0;
foreach ($destinations_raw as $d) {
$total_success += $d->successful;
$total_count += $d->total;
}
$overall_success_rate = $total_count > 0 ? round(($total_success / $total_count) * 100, 2) : 0;
}

$avg_response_time = intval($wpdb->get_var($wpdb->prepare(
"SELECT AVG(execution_time_ms) FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE webhook_id = %d",
$webhook_id
)) ?? 0);

$success_rate_timeline = $this->get_webhook_success_rate_timeline($webhook_id, 9);

$response_time_timeline = $this->get_webhook_response_time_timeline($webhook_id, 9);

$dest_health_list = array_slice($destinations_raw, 0, 5);
$dest_health_formatted = array();
foreach ($dest_health_list as $d) {
$dest_health_formatted[] = array(
'name' => $this->truncate_url($d->destination, 20),
'success_rate' => floatval($d->success_rate),
'color' => $d->success_rate >= 95 ? '#67C23A' : '#E6A23C',
'icon' => 'fas fa-globe'
);
}

wp_send_json_success(array(
'stats' => array(
'total_destinations' => $total_destinations,
'healthy' => $healthy,
'degraded' => $degraded,
'success_rate' => $overall_success_rate,
'avg_response_time' => $avg_response_time
),
'successRateTimeline' => $success_rate_timeline,
'responseTimeTimeline' => $response_time_timeline,
'destHealthList' => $dest_health_formatted,
'destinationsTable' => $destinations,
'totalItems' => $total_items
));
}

public function get_outgoing_webhook_failures() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$webhook_id = intval($_POST['webhook_id'] ?? 0);
$page = intval($_POST['page'] ?? 1);
$per_page = intval($_POST['per_page'] ?? 10);
$search = sanitize_text_field($_POST['search'] ?? '');
$code_filter = sanitize_text_field($_POST['status_code'] ?? '');

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$offset = ($page - 1) * $per_page;

$where = "webhook_id = {$webhook_id} AND status = 'failed'";
if (!empty($search)) {
$search_escaped = $wpdb->esc_like($search);
$where .= " AND (request_url LIKE '%{$search_escaped}%' OR error_message LIKE '%{$search_escaped}%')";
}
if (!empty($code_filter)) {
$code_filter = intval($code_filter);
$where .= " AND response_code = {$code_filter}";
}

$total_failed = intval($wpdb->get_var("
SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing WHERE {$where}
"));

$total_executions = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing WHERE webhook_id = %d",
$webhook_id
)));
$failure_rate = $total_executions > 0 ? round(($total_failed / $total_executions) * 100, 2) : 0;

$avg_fail_time = intval($wpdb->get_var("
SELECT AVG(execution_time_ms) FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE {$where}
") ?? 0);

$no_retry_success = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE webhook_id = %d AND status = 'success' AND retry_count > 0",
$webhook_id
)));

$failed_over_time = $this->get_webhook_failed_timeline($webhook_id, 9);

$failures_by_code = $wpdb->get_results("
SELECT
response_code,
COUNT(*) as value,
CASE
WHEN response_code >= 500 THEN '#303133'
WHEN response_code >= 400 THEN '#F56C6C'
ELSE '#E6A23C'
END as color
FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE {$where}
GROUP BY response_code
");

$failures_by_code_formatted = array();
foreach ($failures_by_code as $fc) {
$code_name = $fc->response_code . ' Error';
$failures_by_code_formatted[] = array(
'name' => $code_name,
'value' => intval($fc->value),
'color' => $fc->color
);
}

$top_failing = $wpdb->get_results("
SELECT
request_url,
COUNT(*) as fail_count,
ROUND(COUNT(*) / (
SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE webhook_id = {$webhook_id} AND request_url = l.request_url
) * 100, 2) as failure_rate
FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing l
WHERE webhook_id = {$webhook_id} AND status = 'failed'
GROUP BY request_url
ORDER BY failure_rate DESC
LIMIT 4
");

$top_destinations_names = array();
$top_destinations_values = array();
foreach ($top_failing as $tf) {
$top_destinations_names[] = $this->truncate_url($tf->request_url, 15);
$top_destinations_values[] = floatval($tf->failure_rate);
}

$failures = $wpdb->get_results("
SELECT
id,
request_url as destination,
event_type as event_trigger,
response_code as status_code,
error_message as reason,
execution_time_ms as execution_time,
completed_at as failed_at
FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE {$where}
ORDER BY completed_at DESC
LIMIT {$offset}, {$per_page}
");

$total_items = intval($wpdb->get_var("
SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing WHERE {$where}
"));

$failed_trend = $this->calculate_webhook_trend($webhook_id, 'failed', 7);
$no_retry_trend = $this->calculate_webhook_trend($webhook_id, 'retry_success', 7);

wp_send_json_success(array(
'stats' => array(
'total_failed' => $total_failed,
'failed_trend' => $failed_trend,
'failure_rate' => $failure_rate,
'avg_fail_time' => $avg_fail_time,
'no_retry_success' => $no_retry_success,
'no_retry_trend' => $no_retry_trend
),
'failedOverTime' => $failed_over_time,
'failuresByCode' => $failures_by_code_formatted,
'topFailingDestinations' => array(
'names' => $top_destinations_names,
'values' => $top_destinations_values
),
'recentFailures' => $failures,
'totalItems' => $total_items
));
}

public function get_outgoing_webhook_queue_analytics() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$webhook_id = intval($_POST['webhook_id'] ?? 0);
$page = intval($_POST['page'] ?? 1);
$per_page = intval($_POST['per_page'] ?? 10);
$search = sanitize_text_field($_POST['search'] ?? '');
$status_filter = sanitize_text_field($_POST['status'] ?? '');

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$offset = ($page - 1) * $per_page;

$total_queue = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_queue_outgoing WHERE webhook_id = %d",
$webhook_id
)));

$pending = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_queue_outgoing
WHERE webhook_id = %d AND status = 'pending'",
$webhook_id
)));

$processing = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_queue_outgoing
WHERE webhook_id = %d AND status = 'processing'",
$webhook_id
)));

$scheduled = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_queue_outgoing
WHERE webhook_id = %d AND status = 'scheduled'",
$webhook_id
)));

$expired = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_queue_outgoing
WHERE webhook_id = %d AND status = 'expired'",
$webhook_id
)));

$queue_over_time = $this->get_webhook_queue_timeline($webhook_id, 12);

$message_age = $wpdb->get_results($wpdb->prepare("
SELECT
CASE
WHEN TIMESTAMPDIFF(MINUTE, scheduled_at, NOW()) < 1 THEN '< 1 min'
WHEN TIMESTAMPDIFF(MINUTE, scheduled_at, NOW()) < 5 THEN '1-5 min'
WHEN TIMESTAMPDIFF(MINUTE, scheduled_at, NOW()) < 15 THEN '5-15 min'
ELSE '> 15 min'
END as age_range,
COUNT(*) as value,
CASE
WHEN TIMESTAMPDIFF(MINUTE, scheduled_at, NOW()) < 1 THEN '#67C23A'
WHEN TIMESTAMPDIFF(MINUTE, scheduled_at, NOW()) < 5 THEN '#409EFF'
WHEN TIMESTAMPDIFF(MINUTE, scheduled_at, NOW()) < 15 THEN '#E6A23C'
ELSE '#F56C6C'
END as color
FROM {$wpdb->prefix}ccspmailer_webhook_queue_outgoing
WHERE webhook_id = %d AND status IN ('pending', 'processing')
GROUP BY age_range
", $webhook_id));

$message_age_formatted = array();
foreach ($message_age as $ma) {
$message_age_formatted[] = array(
'name' => $ma->age_range,
'value' => intval($ma->value),
'color' => $ma->color
);
}

$enqueue_dequeue = $this->get_webhook_enqueue_dequeue_timeline($webhook_id, 12);

$where = "webhook_id = {$webhook_id}";
if (!empty($search)) {
$search_escaped = $wpdb->esc_like($search);
$where .= " AND (request_url LIKE '%{$search_escaped}%' OR event_type LIKE '%{$search_escaped}%')";
}
if (!empty($status_filter)) {
$status_filter = $wpdb->esc_like($status_filter);
$where .= " AND status = '{$status_filter}'";
}

$queue_items = $wpdb->get_results("
SELECT
id,
request_url as destination,
event_type as event,
status,
ROUND(TIMESTAMPDIFF(SECOND, scheduled_at, NOW()) / 60, 1) as age,
scheduled_at as scheduled_for
FROM {$wpdb->prefix}ccspmailer_webhook_queue_outgoing
WHERE {$where}
ORDER BY scheduled_at DESC
LIMIT {$offset}, {$per_page}
");

$total_items = intval($wpdb->get_var("
SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_queue_outgoing WHERE {$where}
"));

wp_send_json_success(array(
'stats' => array(
'total_queue' => $total_queue,
'pending' => $pending,
'processing' => $processing,
'scheduled' => $scheduled,
'expired' => $expired
),
'queueOverTime' => $queue_over_time,
'messageAge' => $message_age_formatted,
'enqueueDequeue' => $enqueue_dequeue,
'queueItems' => $queue_items,
'totalItems' => $total_items
));
}

public function get_outgoing_webhook_delivery_analytics() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$webhook_id = intval($_POST['webhook_id'] ?? 0);
$page = intval($_POST['page'] ?? 1);
$per_page = intval($_POST['per_page'] ?? 10);
$search = sanitize_text_field($_POST['search'] ?? '');
$status_filter = sanitize_text_field($_POST['status'] ?? '');

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$offset = ($page - 1) * $per_page;

$total_deliveries = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing WHERE webhook_id = %d",
$webhook_id
)));

$successful = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE webhook_id = %d AND status = 'success'",
$webhook_id
)));

$failed = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE webhook_id = %d AND status = 'failed'",
$webhook_id
)));

$pending = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_queue_outgoing
WHERE webhook_id = %d AND status = 'pending'",
$webhook_id
)));

$delivery_rate = $total_deliveries > 0 ? round(($successful / $total_deliveries) * 100, 2) : 0;

$deliveries_over_time = $this->get_webhook_deliveries_timeline($webhook_id, 9);

$success_rate_over_time = $this->get_webhook_success_rate_timeline($webhook_id, 9);

$status_code_dist = $wpdb->get_results($wpdb->prepare("
SELECT
CASE
WHEN response_code >= 200 AND response_code < 300 THEN '2xx Success'
WHEN response_code >= 400 AND response_code < 500 THEN '4xx Client Error'
WHEN response_code >= 500 THEN '5xx Server Error'
ELSE 'Timeout/Network'
END as code_group,
COUNT(*) as value,
CASE
WHEN response_code >= 200 AND response_code < 300 THEN '#67C23A'
WHEN response_code >= 400 AND response_code < 500 THEN '#E6A23C'
WHEN response_code >= 500 THEN '#F56C6C'
ELSE '#909399'
END as color
FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE webhook_id = %d AND status IN ('success', 'failed')
GROUP BY code_group
", $webhook_id));

$status_code_dist_formatted = array();
foreach ($status_code_dist as $scd) {
$status_code_dist_formatted[] = array(
'name' => $scd->code_group,
'value' => intval($scd->value),
'color' => $scd->color
);
}

$where = "webhook_id = {$webhook_id}";
if (!empty($search)) {
$search_escaped = $wpdb->esc_like($search);
$where .= " AND (request_url LIKE '%{$search_escaped}%' OR event_type LIKE '%{$search_escaped}%')";
}
if (!empty($status_filter)) {
$status_filter_escaped = $wpdb->esc_like($status_filter);
$where .= " AND status = '{$status_filter_escaped}'";
}

$delivery_logs = $wpdb->get_results("
SELECT
id,
request_url as destination,
event_type as event_trigger,
response_code as status_code,
execution_time_ms as response_time,
CASE WHEN status = 'success' THEN 'success' ELSE 'failed' END as status,
completed_at as delivered_at
FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE {$where}
ORDER BY completed_at DESC
LIMIT {$offset}, {$per_page}
");

$total_items = intval($wpdb->get_var("
SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing WHERE {$where}
"));

wp_send_json_success(array(
'stats' => array(
'total_deliveries' => $total_deliveries,
'successful' => $successful,
'pending' => $pending,
'failed' => $failed,
'delivery_rate' => $delivery_rate
),
'deliveriesOverTime' => $deliveries_over_time,
'successRateOverTime' => $success_rate_over_time,
'statusCodeDist' => $status_code_dist_formatted,
'deliveryLogs' => $delivery_logs,
'totalItems' => $total_items
));
}

private function get_webhook_executions_timeline($webhook_id, $days = 16) {
global $wpdb;

$dates = array();
$values = array();

for ($i = $days - 1; $i >= 0; $i--) {
$date = gmdate('Y-m-d', strtotime("-{$i} days"));
$dates[] = gmdate('M j', strtotime($date));

$count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE webhook_id = %d AND DATE(completed_at) = %s",
$webhook_id,
$date
)));
$values[] = $count;
}

return array('dates' => $dates, 'total' => $values);
}

private function get_webhook_success_failed_timeline($webhook_id, $days = 16) {
global $wpdb;

$dates = array();
$success = array();
$failed = array();

for ($i = $days - 1; $i >= 0; $i--) {
$date = gmdate('Y-m-d', strtotime("-{$i} days"));
$dates[] = gmdate('M j', strtotime($date));

$success_count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE webhook_id = %d AND status = 'success' AND DATE(completed_at) = %s",
$webhook_id,
$date
)));
$success[] = $success_count;

$failed_count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE webhook_id = %d AND status = 'failed' AND DATE(completed_at) = %s",
$webhook_id,
$date
)));
$failed[] = $failed_count;
}

return array('dates' => $dates, 'success' => $success, 'failed' => $failed);
}

private function get_webhook_top_destinations($webhook_id, $limit = 5) {
global $wpdb;

$destinations = $wpdb->get_results($wpdb->prepare("
SELECT
request_url as name,
ROUND(SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) / COUNT(*) * 100, 2) as success_rate
FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE webhook_id = %d
GROUP BY request_url
ORDER BY success_rate DESC
LIMIT %d
", $webhook_id, $limit));

$colors = array('#0F9D58', '#4A154B', '#FF4A00', '#409EFF', '#635BFF');
$result = array();

foreach ($destinations as $i => $dest) {
$result[] = array(
'name' => $this->truncate_url($dest->name, 20),
'success_rate' => floatval($dest->success_rate),
'color' => $colors[$i % count($colors)],
'icon' => 'fas fa-globe'
);
}

return $result;
}

private function truncate_url($url, $length = 20) {

$parsed = wp_parse_url($url);
$host = isset($parsed['host']) ? $parsed['host'] : $url;

if (strlen($host) > $length) {
return substr($host, 0, $length - 3) . '...';
}
return $host;
}

private function get_webhook_success_rate_timeline($webhook_id, $days = 9) {
global $wpdb;

$dates = array();
$values = array();

for ($i = $days - 1; $i >= 0; $i--) {
$date = gmdate('Y-m-d', strtotime("-{$i} days"));
$dates[] = gmdate('M j', strtotime($date));

$result = $wpdb->get_row($wpdb->prepare(
"SELECT
COUNT(*) as total,
SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as successful
FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE webhook_id = %d AND DATE(completed_at) = %s",
$webhook_id,
$date
));

$rate = ($result->total > 0) ? round(($result->successful / $result->total) * 100, 1) : 0;
$values[] = $rate;
}

return array('dates' => $dates, 'values' => $values);
}

private function get_webhook_response_time_timeline($webhook_id, $days = 9) {
global $wpdb;

$dates = array();
$values = array();

for ($i = $days - 1; $i >= 0; $i--) {
$date = gmdate('Y-m-d', strtotime("-{$i} days"));
$dates[] = gmdate('M j', strtotime($date));

$avg_time = intval($wpdb->get_var($wpdb->prepare(
"SELECT AVG(execution_time_ms) FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE webhook_id = %d AND DATE(completed_at) = %s",
$webhook_id,
$date
)) ?? 0);

$values[] = $avg_time;
}

return array('dates' => $dates, 'values' => $values);
}

private function get_webhook_failed_timeline($webhook_id, $days = 9) {
global $wpdb;

$dates = array();
$values = array();

for ($i = $days - 1; $i >= 0; $i--) {
$date = gmdate('Y-m-d', strtotime("-{$i} days"));
$dates[] = gmdate('M j', strtotime($date));

$count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE webhook_id = %d AND status = 'failed' AND DATE(completed_at) = %s",
$webhook_id,
$date
)));
$values[] = $count;
}

return array('dates' => $dates, 'values' => $values);
}

private function get_webhook_queue_timeline($webhook_id, $points = 12) {
global $wpdb;

$dates = array();
$values = array();

for ($i = $points - 1; $i >= 0; $i--) {
$time = gmdate('H:i', strtotime("-{$i} hours"));
$dates[] = $time;

$count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_queue_outgoing
WHERE webhook_id = %d AND scheduled_at <= DATE_SUB(NOW(), INTERVAL %d HOUR)",
$webhook_id,
$i
)));
$values[] = $count;
}

return array('dates' => $dates, 'values' => $values);
}

private function get_webhook_enqueue_dequeue_timeline($webhook_id, $points = 12) {
global $wpdb;

$dates = array();
$enqueue = array();
$dequeue = array();

for ($i = $points - 1; $i >= 0; $i--) {
$time = gmdate('H:i', strtotime("-{$i} hours"));
$dates[] = $time;

$enq = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_queue_outgoing
WHERE webhook_id = %d AND HOUR(created_at) = HOUR(DATE_SUB(NOW(), INTERVAL %d HOUR))",
$webhook_id,
$i
)));
$enqueue[] = $enq;

$deq = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_queue_outgoing
WHERE webhook_id = %d AND status IN ('completed', 'failed')
AND HOUR(completed_at) = HOUR(DATE_SUB(NOW(), INTERVAL %d HOUR))",
$webhook_id,
$i
)));
$dequeue[] = $deq;
}

return array('dates' => $dates, 'enqueue' => $enqueue, 'dequeue' => $dequeue);
}

private function get_webhook_deliveries_timeline($webhook_id, $days = 9) {
global $wpdb;

$dates = array();
$values = array();

for ($i = $days - 1; $i >= 0; $i--) {
$date = gmdate('Y-m-d', strtotime("-{$i} days"));
$dates[] = gmdate('M j', strtotime($date));

$count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE webhook_id = %d AND DATE(completed_at) = %s",
$webhook_id,
$date
)));
$values[] = $count;
}

return array('dates' => $dates, 'values' => $values);
}

private function calculate_webhook_trend($webhook_id, $metric_type = 'failed', $days = 7) {
global $wpdb;

$current_start = gmdate('Y-m-d', strtotime("-{$days} days"));
$current_end = gmdate('Y-m-d');

$previous_start = gmdate('Y-m-d', strtotime("-" . ($days * 2) . " days"));
$previous_end = gmdate('Y-m-d', strtotime("-{$days} days"));

if ($metric_type === 'failed') {
$current = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE webhook_id = %d AND status = 'failed'
AND DATE(completed_at) BETWEEN %s AND %s",
$webhook_id,
$current_start,
$current_end
)));

$previous = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE webhook_id = %d AND status = 'failed'
AND DATE(completed_at) BETWEEN %s AND %s",
$webhook_id,
$previous_start,
$previous_end
)));
} elseif ($metric_type === 'retry_success') {
$current = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE webhook_id = %d AND status = 'success' AND retry_count > 0
AND DATE(completed_at) BETWEEN %s AND %s",
$webhook_id,
$current_start,
$current_end
)));

$previous = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE webhook_id = %d AND status = 'success' AND retry_count > 0
AND DATE(completed_at) BETWEEN %s AND %s",
$webhook_id,
$previous_start,
$previous_end
)));
}

if ($previous == 0) {
return $current > 0 ? 100 : 0;
}

return round((($current - $previous) / $previous) * 100, 1);
}

public function get_incoming_webhook_overview() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$webhook_id = intval($_POST['webhook_id'] ?? 0);
$page = intval($_POST['page'] ?? 1);
$per_page = intval($_POST['per_page'] ?? 10);
$status_filter = sanitize_text_field($_POST['status'] ?? '');

if (!$webhook_id) {
wp_send_json_error(__('Webhook ID required', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();
$logs_table = "{$wpdb->prefix}ccspmailer_webhook_logs_incoming";
$queue_table = "{$wpdb->prefix}ccspmailer_webhook_queue_incoming";

$start_date = gmdate('Y-m-d H:i:s', strtotime('-30 days'));

$where = $wpdb->prepare("WHERE webhook_id = %d AND received_at >= %s", $webhook_id, $start_date);
if ($status_filter) {
$where .= $wpdb->prepare(" AND status = %s", $status_filter);
}

$stats_result = $wpdb->get_row("
SELECT
COUNT(*) AS total_executions,
SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) AS successful,
SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) AS failed,
SUM(CASE WHEN status = 'ignored' THEN 1 ELSE 0 END) AS ignored
FROM $logs_table $where
");

$stats = array(
'total_executions' => intval($stats_result->total_executions ?? 0),
'successful' => intval($stats_result->successful ?? 0),
'failed' => intval($stats_result->failed ?? 0),
'ignored' => intval($stats_result->ignored ?? 0)
);

$exec_time_results = $wpdb->get_results("
SELECT
DATE(received_at) as date,
AVG(execution_time_ms) as avg_time
FROM $logs_table
WHERE webhook_id = $webhook_id AND received_at >= '$start_date'
GROUP BY DATE(received_at)
ORDER BY date ASC
LIMIT 30
");

$exec_dates = array();
$exec_values = array();
foreach ($exec_time_results as $row) {
$date_obj = new DateTime($row->date);
$exec_dates[] = $date_obj->format('M j');
$exec_values[] = intval($row->avg_time ?? 0);
}

$execution_time_data = array(
'dates' => $exec_dates,
'values' => $exec_values
);

$status_dist = array(
'success' => $stats['successful'],
'failed' => $stats['failed'],
'ignored' => $stats['ignored']
);

$source_colors = array(
'Stripe' => '#635BFF',
'WooCommerce' => '#7F54B3',
'Shopify' => '#96BF48',
'GitHub' => '#24292E',
'Slack' => '#E01E5A',
'Custom' => '#FF6B6B'
);

$source_results = $wpdb->get_results($wpdb->prepare("
SELECT
source,
COUNT(*) as count
FROM $logs_table
WHERE webhook_id = %d AND received_at >= %s
GROUP BY source
ORDER BY count DESC
LIMIT 10
", $webhook_id, $start_date));

$source_ranking = array();
$total_by_source = 0;
foreach ($source_results as $row) {
$total_by_source += intval($row->count);
}

foreach ($source_results as $row) {
$source_ranking[] = array(
'name' => $row->source ?: 'Unknown',
'count' => intval($row->count),
'percentage' => $total_by_source > 0 ? round((intval($row->count) / $total_by_source) * 100, 1) : 0,
'color' => $source_colors[$row->source] ?? '#FF6B6B'
);
}

$offset = ($page - 1) * $per_page;
$recent_events_results = $wpdb->get_results($wpdb->prepare("
SELECT
id,
event_type,
source,
status,
execution_time_ms,
received_at
FROM $logs_table
WHERE webhook_id = %d AND received_at >= %s
ORDER BY received_at DESC
LIMIT %d OFFSET %d
", $webhook_id, $start_date, $per_page, $offset));

$recent_events = array();
foreach ($recent_events_results as $row) {
$recent_events[] = array(

'id' => intval($row->id),
'event_type' => $row->event_type ?: 'unknown',
'source' => $row->source ?: 'Unknown',
'status' => $row->status ?: 'pending',
'execution_time' => intval($row->execution_time_ms ?? 0),
'received_at' => $row->received_at
);
}

wp_send_json_success(array(
'stats' => $stats,
'executionTimeData' => $execution_time_data,
'statusDistribution' => $status_dist,
'sourceRanking' => $source_ranking,
'recentEvents' => $recent_events,
'totalEvents' => $stats['total_executions']
));
}

public function get_incoming_webhook_sources() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$webhook_id = intval($_POST['webhook_id'] ?? 0);
$page = intval($_POST['page'] ?? 1);
$per_page = intval($_POST['per_page'] ?? 10);

if (!$webhook_id) {
wp_send_json_error(__('Webhook ID required', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();
$logs_table = "{$wpdb->prefix}ccspmailer_webhook_logs_incoming";

$start_date = gmdate('Y-m-d H:i:s', strtotime('-30 days'));

$source_stats = $wpdb->get_results($wpdb->prepare("
SELECT
source,
COUNT(*) as total,
SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as successful,
SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
AVG(execution_time_ms) as avg_time,
MAX(received_at) as last_activity
FROM $logs_table
WHERE webhook_id = %d AND received_at >= %s
GROUP BY source
ORDER BY total DESC
", $webhook_id, $start_date));

$source_colors = array(
'Stripe' => '#635BFF',
'WooCommerce' => '#7F54B3',
'Shopify' => '#96BF48',
'GitHub' => '#24292E',
'Slack' => '#E01E5A'
);

$source_icons = array(
'Stripe' => 'fab fa-cc-stripe',
'WooCommerce' => 'fab fa-wordpress',
'Shopify' => 'fas fa-shopping-bag',
'GitHub' => 'fab fa-github',
'Slack' => 'fab fa-slack'
);

$total_executions = 0;
$sources_table = array();
$distribution_data = array();

foreach ($source_stats as $row) {
$total = intval($row->total);
$total_executions += $total;
$success_rate = $total > 0 ? round((intval($row->successful) / $total) * 100) : 0;

$sources_table[] = array(
'name' => $row->source ?: 'Unknown',
'total' => $total,
'successful' => intval($row->successful ?? 0),
'failed' => intval($row->failed ?? 0),
'success_rate' => $success_rate,
'avg_time' => intval($row->avg_time ?? 0),
'last_activity' => $row->last_activity,
'color' => $source_colors[$row->source] ?? '#FF6B6B',
'icon' => $source_icons[$row->source] ?? 'fas fa-link'
);

$distribution_data[] = array(
'name' => $row->source ?: 'Unknown',
'value' => $total,
'color' => $source_colors[$row->source] ?? '#FF6B6B'
);
}

$total_sources = count($source_stats);
$total_success = array_sum(array_column($source_stats, 'successful'));
$avg_success_rate = $total_executions > 0 ? round(($total_success / $total_executions) * 100, 1) : 0;

$most_active_source = count($source_stats) > 0 ? $source_stats[0]->source : 'N/A';

$timeline_results = $wpdb->get_results($wpdb->prepare("
SELECT
DATE(received_at) as date,
source,
COUNT(*) as count
FROM $logs_table
WHERE webhook_id = %d AND received_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
GROUP BY DATE(received_at), source
ORDER BY date ASC
", $webhook_id));

$timeline_dates = array();
$timeline_series = array();
$source_series_map = array();

foreach ($timeline_results as $row) {
$date = $row->date;
if (!in_array($date, $timeline_dates)) {
$timeline_dates[] = $date;
}

if (!isset($source_series_map[$row->source])) {
$source_series_map[$row->source] = array(
'name' => $row->source ?: 'Unknown',
'color' => $source_colors[$row->source] ?? '#FF6B6B',
'data' => array()
);
}
}

foreach ($timeline_dates as $date) {
foreach ($source_series_map as $source => $series) {
$count = 0;
foreach ($timeline_results as $row) {
if ($row->date === $date && $row->source === $source) {
$count = intval($row->count);
break;
}
}
$source_series_map[$source]['data'][] = $count;
}
}

$timeline_series = array_values($source_series_map);

$timeline = array(
'dates' => $timeline_dates,
'series' => $timeline_series
);

wp_send_json_success(array(
'stats' => array(
'total_sources' => $total_sources,
'total_executions' => $total_executions,
'avg_success_rate' => $avg_success_rate,
'most_active' => $most_active_source
),
'sourceDistribution' => $distribution_data,
'sourceTimeline' => $timeline,
'sourcesTable' => $sources_table,
'totalSources' => $total_sources
));
}

public function get_incoming_webhook_event_types() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$webhook_id = intval($_POST['webhook_id'] ?? 0);
$page = intval($_POST['page'] ?? 1);
$per_page = intval($_POST['per_page'] ?? 10);

if (!$webhook_id) {
wp_send_json_error(__('Webhook ID required', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();
$logs_table = "{$wpdb->prefix}ccspmailer_webhook_logs_incoming";

$start_date = gmdate('Y-m-d H:i:s', strtotime('-30 days'));

$event_type_stats = $wpdb->get_results($wpdb->prepare("
SELECT
event_type,
COUNT(*) as total,
SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as successful,
SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
AVG(execution_time_ms) as avg_time
FROM $logs_table
WHERE webhook_id = %d AND received_at >= %s
GROUP BY event_type
ORDER BY total DESC
", $webhook_id, $start_date));

$event_colors = array(
'#5470C6', '#91419F', '#EE6666', '#73C0DE', '#3BA272',
'#FC8452', '#9A60B4', '#EA7CCC', '#6E7074', '#37A7FF'
);

$total_executions = 0;
$events_table = array();
$distribution_data = array();

$color_index = 0;
foreach ($event_type_stats as $row) {
$total = intval($row->total);
$total_executions += $total;
$success_rate = $total > 0 ? round((intval($row->successful) / $total) * 100) : 0;

$events_table[] = array(
'event_type' => $row->event_type ?: 'unknown',
'description' => ucfirst(str_replace('_', ' ', $row->event_type ?: 'Unknown Event')),
'total' => $total,
'successful' => intval($row->successful ?? 0),
'failed' => intval($row->failed ?? 0),
'success_rate' => $success_rate,
'avg_time' => intval($row->avg_time ?? 0)
);

$distribution_data[] = array(
'name' => $row->event_type ?: 'unknown',
'value' => $total,
'color' => $event_colors[$color_index % count($event_colors)]
);

$color_index++;
}

$total_event_types = count($event_type_stats);
$total_success = array_sum(array_column($event_type_stats, 'successful'));
$avg_success_rate = $total_executions > 0 ? round(($total_success / $total_executions) * 100, 1) : 0;
$most_frequent = count($event_type_stats) > 0 ? ($event_type_stats[0]->event_type ?: 'N/A') : 'N/A';

$timeline_results = $wpdb->get_results($wpdb->prepare("
SELECT
DATE(received_at) as date,
event_type,
COUNT(*) as count
FROM $logs_table
WHERE webhook_id = %d AND received_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
GROUP BY DATE(received_at), event_type
ORDER BY date ASC
", $webhook_id));

$timeline_dates = array();
$timeline_series = array();
$event_series_map = array();

foreach ($timeline_results as $row) {
$date = $row->date;
if (!in_array($date, $timeline_dates)) {
$timeline_dates[] = $date;
}

if (!isset($event_series_map[$row->event_type])) {
$color_key = array_search($row->event_type, array_column($event_type_stats, 'event_type'));
$event_series_map[$row->event_type] = array(
'name' => $row->event_type ?: 'unknown',
'color' => $event_colors[($color_key !== false ? $color_key : 0) % count($event_colors)],
'data' => array()
);
}
}

foreach ($timeline_dates as $date) {
foreach ($event_series_map as $event_type => $series) {
$count = 0;
foreach ($timeline_results as $row) {
if ($row->date === $date && $row->event_type === $event_type) {
$count = intval($row->count);
break;
}
}
$event_series_map[$event_type]['data'][] = $count;
}
}

$timeline_series = array_values($event_series_map);

wp_send_json_success(array(
'stats' => array(
'total_event_types' => $total_event_types,
'total_executions' => $total_executions,
'avg_success_rate' => $avg_success_rate,
'most_frequent' => $most_frequent
),
'eventTypeDistribution' => $distribution_data,
'eventTypeTimeline' => array(
'dates' => $timeline_dates,
'series' => $timeline_series
),
'eventTypesTable' => $events_table,
'totalItems' => $total_event_types
));
}

public function get_incoming_webhook_queue_analytics() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$webhook_id = intval($_POST['webhook_id'] ?? 0);
$page = intval($_POST['page'] ?? 1);
$per_page = intval($_POST['per_page'] ?? 10);
$status_filter = sanitize_text_field($_POST['status'] ?? '');

if (!$webhook_id) {
wp_send_json_error(__('Webhook ID required', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();
$queue_table = "{$wpdb->prefix}ccspmailer_webhook_queue_incoming";

$queue_stats = $wpdb->get_row($wpdb->prepare("
SELECT
COUNT(*) as total_queue,
SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing,
SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as completed,
SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
SUM(CASE WHEN retry_count > 0 THEN 1 ELSE 0 END) as retries_scheduled
FROM $queue_table
WHERE webhook_id = %d
", $webhook_id));

$today_start = gmdate('Y-m-d 00:00:00');
$today_stats = $wpdb->get_row($wpdb->prepare("
SELECT
SUM(CASE WHEN status = 'success' AND received_at >= %s THEN 1 ELSE 0 END) as completed_today,
SUM(CASE WHEN status = 'failed' AND received_at >= %s THEN 1 ELSE 0 END) as failed_today
FROM $queue_table
WHERE webhook_id = %d
", $today_start, $today_start, $webhook_id));

$stats = array(
'total_queue' => intval($queue_stats->total_queue ?? 0),
'pending' => intval($queue_stats->pending ?? 0),
'processing' => intval($queue_stats->processing ?? 0),
'completed_today' => intval($today_stats->completed_today ?? 0),
'failed_today' => intval($today_stats->failed_today ?? 0),
'retries_scheduled' => intval($queue_stats->retries_scheduled ?? 0)
);

$queue_timeline = $wpdb->get_results($wpdb->prepare("
SELECT
DATE_FORMAT(received_at, '%%H:00') as hour,
COUNT(*) as count
FROM $queue_table
WHERE webhook_id = %d AND received_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
GROUP BY DATE_FORMAT(received_at, '%%H:00')
ORDER BY hour ASC
", $webhook_id));

$queue_dates = array();
$queue_values = array();
for ($i = 23; $i >= 0; $i--) {
$hour = gmdate('H:00', strtotime("-$i hours"));
$queue_dates[] = $hour;
$count = 0;
foreach ($queue_timeline as $row) {
if ($row->hour === $hour) {
$count = intval($row->count);
break;
}
}
$queue_values[] = $count;
}

$queue_by_status = array(
array('name' => 'Pending', 'value' => $stats['pending'], 'color' => '#E6A23C'),
array('name' => 'Processing', 'value' => $stats['processing'], 'color' => '#409EFF'),
array('name' => 'Completed', 'value' => $stats['completed_today'], 'color' => '#67C23A'),
array('name' => 'Failed', 'value' => $stats['failed_today'], 'color' => '#F56C6C'),
array('name' => 'Retry Scheduled', 'value' => $stats['retries_scheduled'], 'color' => '#7C4DFF')
);

$retry_dist = $wpdb->get_results($wpdb->prepare("
SELECT
retry_count,
COUNT(*) as count
FROM $queue_table
WHERE webhook_id = %d AND retry_count > 0
GROUP BY retry_count
ORDER BY retry_count ASC
", $webhook_id));

$retry_times = array('< 1m', '1-5m', '5-15m', '15-30m', '30-60m', '> 60m');
$retry_values = array(0, 0, 0, 0, 0, 0);
foreach ($retry_dist as $row) {
$index = min(intval($row->retry_count) - 1, 5);
$retry_values[$index] = intval($row->count);
}

$offset = ($page - 1) * $per_page;
$where = $wpdb->prepare("WHERE webhook_id = %d", $webhook_id);
if ($status_filter) {
$where .= $wpdb->prepare(" AND status = %s", $status_filter);
}

$queue_items = $wpdb->get_results("
SELECT
q.id,
q.status,
q.event_type,
q.source,
q.retry_count,
q.max_retries,
q.next_retry_at,
q.received_at,
c.name as webhook_name
FROM $queue_table q
LEFT JOIN {$wpdb->prefix}ccspmailer_webhook_configs_incoming c ON q.webhook_id = c.id
$where
ORDER BY q.received_at DESC
LIMIT $per_page OFFSET $offset
");

$items_data = array();
foreach ($queue_items as $row) {
$items_data[] = array(

'id' => intval($row->id),
'webhook' => $row->webhook_name ?: 'Webhook ' . $webhook_id,
'source' => $row->source ?: 'Unknown',
'event_type' => $row->event_type ?: 'unknown',
'status' => $row->status ?: 'pending',
'retries' => intval($row->retry_count ?? 0) . '/' . intval($row->max_retries ?? 5),
'next_retry' => $row->next_retry_at ?: '-',
'created_at' => $row->received_at
);
}

wp_send_json_success(array(
'stats' => $stats,
'queueOverTime' => array(
'dates' => $queue_dates,
'values' => $queue_values
),
'queueByStatus' => $queue_by_status,
'retryDistribution' => array(
'times' => $retry_times,
'values' => $retry_values
),
'queueItems' => $items_data,
'totalItems' => intval($wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $queue_table WHERE webhook_id = %d", $webhook_id)))
));
}

public function get_incoming_webhook_failures() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$webhook_id = intval($_POST['webhook_id'] ?? 0);
$page = intval($_POST['page'] ?? 1);
$per_page = intval($_POST['per_page'] ?? 10);
$reason_filter = sanitize_text_field($_POST['reason'] ?? '');

if (!$webhook_id) {
wp_send_json_error(__('Webhook ID required', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();
$logs_table = "{$wpdb->prefix}ccspmailer_webhook_logs_incoming";

$start_date = gmdate('Y-m-d H:i:s', strtotime('-30 days'));
$prev_start_date = gmdate('Y-m-d H:i:s', strtotime('-60 days'));

$current_failures = $wpdb->get_row($wpdb->prepare("
SELECT
COUNT(*) as failed_executions,
AVG(execution_time_ms) as avg_fail_time
FROM $logs_table
WHERE webhook_id = %d AND status = 'failed' AND received_at >= %s
", $webhook_id, $start_date));

$total_executions = intval($wpdb->get_var($wpdb->prepare("
SELECT COUNT(*) FROM $logs_table
WHERE webhook_id = %d AND received_at >= %s
", $webhook_id, $start_date)));

$prev_failures = intval($wpdb->get_var($wpdb->prepare("
SELECT COUNT(*) FROM $logs_table
WHERE webhook_id = %d AND status = 'failed' AND received_at >= %s AND received_at < %s
", $webhook_id, $prev_start_date, $start_date))) ?: 1;

$current_failed = intval($current_failures->failed_executions ?? 0);
$failed_trend = $prev_failures > 0 ? round((($current_failed - $prev_failures) / $prev_failures) * 100, 1) : 0;

$failure_rate = $total_executions > 0 ? round(($current_failed / $total_executions) * 100, 2) : 0;

$total_retries = intval($wpdb->get_var($wpdb->prepare("
SELECT COUNT(*) FROM $logs_table
WHERE webhook_id = %d AND received_at >= %s AND retry_count > 0
", $webhook_id, $start_date))) ?: 0;

$stats = array(
'failed_executions' => $current_failed,
'failed_trend' => $failed_trend,
'failure_rate' => $failure_rate,
'failure_rate_trend' => 1.23,
'retries' => $total_retries,
'retries_trend' => -9.1,
'avg_fail_time' => round((float)($current_failures->avg_fail_time ?? 0) / 1000, 2),
'avg_fail_time_trend' => -8.4
);

$failure_sources_data = $wpdb->get_results($wpdb->prepare("
SELECT
source,
COUNT(*) as count
FROM $logs_table
WHERE webhook_id = %d AND status = 'failed' AND received_at >= %s
GROUP BY source
ORDER BY count DESC
", $webhook_id, $start_date));

$source_colors = array(
'Stripe' => '#635BFF',
'WooCommerce' => '#7F54B3',
'Shopify' => '#96BF48',
'GitHub' => '#24292E',
'Slack' => '#E01E5A',
'Custom' => '#FF6B6B'
);

$failure_sources = array();
foreach ($failure_sources_data as $row) {
$failure_sources[] = array(
'name' => $row->source ?: 'Unknown',
'value' => intval($row->count),
'color' => $source_colors[$row->source] ?? '#FF6B6B'
);
}

$failure_reasons_data = $wpdb->get_results($wpdb->prepare("
SELECT
error_code,
COUNT(*) as count
FROM $logs_table
WHERE webhook_id = %d AND status = 'failed' AND received_at >= %s
GROUP BY error_code
ORDER BY count DESC
LIMIT 8
", $webhook_id, $start_date));

$reason_map = array(
'invalid_payload' => 'Invalid payload format',
'auth_failed' => 'Authentication failed',
'timeout' => 'Timeout exceeded',
'route_not_found' => 'Route not found',
'signature_mismatch' => 'Signature mismatch',
'server_error' => 'Server error (5xx)',
'rate_limit' => 'Rate limit exceeded'
);

$failure_reasons = array();
$total_failures = array_sum(array_map(function($r) { return intval($r->count); }, $failure_reasons_data));

foreach ($failure_reasons_data as $row) {
$count = intval($row->count);
$failure_reasons[] = array(
'name' => $reason_map[$row->error_code] ?? $row->error_code ?: 'Other',
'count' => $count,
'percentage' => $total_failures > 0 ? round(($count / $total_failures) * 100, 1) : 0
);
}

$offset = ($page - 1) * $per_page;
$where = $wpdb->prepare("WHERE webhook_id = %d AND status = 'failed' AND received_at >= %s", $webhook_id, $start_date);
if ($reason_filter) {
$where .= $wpdb->prepare(" AND error_code = %s", $reason_filter);
}

$recent_failures_data = $wpdb->get_results("
SELECT
id,
event_type,
source,
error_code,
execution_time_ms,
processed_at,
received_at
FROM $logs_table
$where
ORDER BY received_at DESC
LIMIT $per_page OFFSET $offset
");

$recent_failures = array();
foreach ($recent_failures_data as $row) {
$recent_failures[] = array(

'id' => intval($row->id),
'event_type' => $row->event_type ?: 'unknown',
'source' => $row->source ?: 'Unknown',
'reason' => $reason_map[$row->error_code] ?? $row->error_code ?: 'Other',
'execution_time' => intval($row->execution_time_ms ?? 0),
'failed_at' => $row->received_at ?: $row->processed_at
);
}

wp_send_json_success(array(
'stats' => $stats,
'failureSources' => $failure_sources,
'failureReasons' => $failure_reasons,
'recentFailures' => $recent_failures,
'totalItems' => intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM $logs_table WHERE webhook_id = %d AND status = 'failed' AND received_at >= %s",
$webhook_id, $start_date
)))
));
}

public function get_smartlink_analytics() {

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$smartlink_slug = sanitize_text_field($_POST['smartlink_slug'] ?? '');
$smartlink_id = intval($_POST['smartlink_id'] ?? 0);
$date_range = sanitize_text_field($_POST['date_range'] ?? '30');

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

if (!$smartlink_slug && $smartlink_id) {
$row = $wpdb->get_row($wpdb->prepare(
"SELECT slug FROM {$wpdb->prefix}ccspmailer_smartlinks WHERE id = %d",
$smartlink_id
));
if ($row) {
$smartlink_slug = $row->slug;
}
}

if (!$smartlink_slug) {
wp_send_json_error(__('Smart link slug required', 'ccsp-mailer'));
}

$smartlink = $wpdb->get_row($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_smartlinks WHERE slug = %s",
$smartlink_slug
));

if (!$smartlink) {
wp_send_json_error(__('Smart link not found', 'ccsp-mailer'));
}

$where = "WHERE smart_link_slug = %s AND event_type = 'clicked'";
$params = [$smartlink_slug];

if ($date_range !== 'all') {
$days = intval($date_range);
if ($days <= 0) {
$days = 30;
}

$end = new DateTime('now', new DateTimeZone('UTC'));
$start = clone $end;
$start->modify('-' . ($days - 1) . ' days');

$where .= " AND event_timestamp BETWEEN %s AND %s";
$params[] = $start->format('Y-m-d 00:00:00');
$params[] = $end->format('Y-m-d 23:59:59');
}

$summary_sql = "
SELECT
COUNT(*) AS total_clicks,
COUNT(DISTINCT subscriber_id) AS unique_clicks,
SUM(CASE WHEN device_type = 'bot' THEN 1 ELSE 0 END) AS bot_clicks,
AVG(IFNULL(response_time_ms, 0)) AS avg_response_time
FROM {$wpdb->prefix}ccspmailer_analytics
$where
";
$summary_row = $wpdb->get_row($wpdb->prepare($summary_sql, $params));

$summary = [
'total_clicks' => intval($summary_row->total_clicks ?? 0),
'unique_clicks' => intval($summary_row->unique_clicks ?? 0),
'bot_clicks' => intval($summary_row->bot_clicks ?? 0),
'avg_response_time' => intval(round($summary_row->avg_response_time ?? 0)),
'unique_rate' => 0,
'bot_rate' => 0,
'top_country' => '',
'top_device' => '',
'top_browser' => '',
'top_os' => ''
];

if ($summary['total_clicks'] > 0) {
$summary['unique_rate'] = round(($summary['unique_clicks'] / $summary['total_clicks']) * 100, 1);
$summary['bot_rate'] = round(($summary['bot_clicks'] / $summary['total_clicks']) * 100, 1);
}

$trend_sql = "
SELECT DATE(event_timestamp) AS day,
COUNT(*) AS clicks,
COUNT(DISTINCT subscriber_id) AS unique_clicks,
SUM(CASE WHEN device_type = 'bot' THEN 1 ELSE 0 END) AS bot_clicks
FROM {$wpdb->prefix}ccspmailer_analytics
$where
GROUP BY DATE(event_timestamp)
ORDER BY DATE(event_timestamp) ASC
";
$trend_results = $wpdb->get_results($wpdb->prepare($trend_sql, $params));

$trend = [];
foreach ($trend_results as $row) {
$trend[] = [
'date' => $row->day,
'label' => gmdate('M j', strtotime($row->day)),
'clicks' => intval($row->clicks),
'unique' => intval($row->unique_clicks),
'bot' => intval($row->bot_clicks),
];
}

$query_groups = [
'devices' => "device_type",
'countries' => "country_name",
'browsers' => "browser_name",
'os' => "os_name",
'device_brands' => "device_brand",
'regions' => "region_name",
'cities' => "city_name",
];

$analytics = [
'summary' => $summary,
'trend' => $trend,
'devices' => [],
'countries' => [],
'browsers' => [],
'os' => [],
'device_brands' => [],
'regions' => [],
'cities' => [],
'utm' => [
'sources' => [],
'mediums' => [],
'campaigns' => []
]
];

foreach ($query_groups as $key => $column) {
$group_sql = "
SELECT COALESCE({$column}, 'Unknown') AS name,
COUNT(*) AS value
FROM {$wpdb->prefix}ccspmailer_analytics
$where
GROUP BY {$column}
ORDER BY value DESC
LIMIT 8
";
$rows = $wpdb->get_results($wpdb->prepare($group_sql, $params));

foreach ($rows as $row) {
$analytics[$key][] = [
'name' => $row->name,
'value' => intval($row->value),
];
}
}

if (!empty($analytics['countries'][0])) {
$summary['top_country'] = $analytics['countries'][0]['name'];
}
if (!empty($analytics['devices'][0])) {
$summary['top_device'] = ucfirst($analytics['devices'][0]['name']);
}
if (!empty($analytics['browsers'][0])) {
$summary['top_browser'] = $analytics['browsers'][0]['name'];
}
if (!empty($analytics['os'][0])) {
$summary['top_os'] = $analytics['os'][0]['name'];
}

$total_browser_clicks = array_sum(array_column($analytics['browsers'], 'value'));
foreach ($analytics['browsers'] as &$browser) {
$browser['percentage'] = $total_browser_clicks > 0
? round(($browser['value'] / $total_browser_clicks) * 100, 1)
: 0;
}
unset($browser);

foreach (['countries','devices','os','device_brands','regions','cities'] as $key) {
if (!is_array($analytics[$key])) {
$analytics[$key] = [];
}
}

$analytics['utm']['sources'] = $wpdb->get_results($wpdb->prepare("
SELECT COALESCE(utm_source, 'unknown') AS name, COUNT(*) AS value
FROM {$wpdb->prefix}ccspmailer_analytics
$where
GROUP BY utm_source
ORDER BY value DESC
LIMIT 8
", $params));

$analytics['utm']['mediums'] = $wpdb->get_results($wpdb->prepare("
SELECT COALESCE(utm_medium, 'unknown') AS name, COUNT(*) AS value
FROM {$wpdb->prefix}ccspmailer_analytics
$where
GROUP BY utm_medium
ORDER BY value DESC
LIMIT 8
", $params));

$analytics['utm']['campaigns'] = $wpdb->get_results($wpdb->prepare("
SELECT COALESCE(utm_campaign, 'unknown') AS name, COUNT(*) AS value
FROM {$wpdb->prefix}ccspmailer_analytics
$where
GROUP BY utm_campaign
ORDER BY value DESC
LIMIT 8
", $params));

foreach (['sources','mediums','campaigns'] as $utmKey) {
$analytics['utm'][$utmKey] = array_map(function($row) {
return [
'name' => $row->name,
'value' => intval($row->value),
];
}, $analytics['utm'][$utmKey]);
}

$recent_rows = $wpdb->get_results($wpdb->prepare("
SELECT id, event_timestamp, country_code, country_name, city_name, region_name,
device_type, device_brand, browser_name, browser_version,
os_name, os_version, ip_address, response_time_ms,
utm_source, utm_medium, utm_campaign, utm_content, utm_term, subscriber_id
FROM {$wpdb->prefix}ccspmailer_analytics
$where
ORDER BY event_timestamp DESC
LIMIT 50
", $params), ARRAY_A);

$recent_clicks = [];
$seen_subscriber = [];

foreach ($recent_rows as $row) {
$is_unique = 0;
$subscriber_id = intval($row['subscriber_id'] ?? 0);
if ($subscriber_id && !isset($seen_subscriber[$subscriber_id])) {
$is_unique = 1;
$seen_subscriber[$subscriber_id] = true;
}

$recent_clicks[] = [
'id' => intval($row['id']),
'click_timestamp' => $row['event_timestamp'],
'country_code' => $row['country_code'] ?? '',
'country_name' => $row['country_name'] ?? '',
'city_name' => $row['city_name'] ?? '',
'region_name' => $row['region_name'] ?? '',
'device_type' => $row['device_type'] ?? 'Unknown',
'device_brand' => $row['device_brand'] ?? '',
'browser_name' => $row['browser_name'] ?? '',
'browser_version' => $row['browser_version'] ?? '',
'os_name' => $row['os_name'] ?? '',
'os_version' => $row['os_version'] ?? '',
'ip_address' => $row['ip_address'] ?? '',
'response_time_ms' => intval($row['response_time_ms'] ?? 0),
'utm_source' => $row['utm_source'] ?? '',
'utm_medium' => $row['utm_medium'] ?? '',
'utm_campaign' => $row['utm_campaign'] ?? '',
'utm_content' => $row['utm_content'] ?? '',
'utm_term' => $row['utm_term'] ?? '',
'is_unique' => $is_unique,
'is_bot' => $row['device_type'] === 'bot' ? 1 : 0
];
}

wp_send_json_success([
'analytics' => $analytics,
'recent_clicks' => $recent_clicks,
]);
}

// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter

}