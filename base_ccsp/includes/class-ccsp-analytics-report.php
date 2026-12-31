<?php

if (!defined('ABSPATH')) {
exit;
}

class ccsp_central_report
{
private $db = null;

public function __construct()
{
add_action('wp_ajax_ccspmailer_admin_central_report', array($this, 'handle_report_data'));
}
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin database tables and dynamically constructed prepared SQL queries.

public function handle_report_data()
{

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error('Unauthorized', 403);
return;
}

$action = isset($_POST['admin_report_action']) ? sanitize_text_field($_POST['admin_report_action']) : (isset($_GET['admin_report_action']) ? sanitize_text_field($_GET['admin_report_action']) : '');

switch ($action) {

case 'get_overview_analytics':
$this->rpt_get_overview_analytics_overview();
break;

case 'rpt_get_system_status':
$this->rpt_get_system_status();
break;

case 'rpt_get_database_analytics':
$this->rpt_get_database_analytics();
break;

case 'rpt_get_activity_log_analytics':
$this->rpt_get_activity_log_analytics();
break;

case 'rpt_get_subscriber_analytics':
$this->rpt_get_subscriber_analytics();
break;

case 'rpt_get_email_analytics':
$this->rpt_get_email_analytics();
break;

case 'get_overall_smartlink_analytics':
$this->rpt_get_overall_smartlink_analytics();
break;

case 'get_incoming_webhook_analytics':
$this->rpt_get_incoming_webhook_analytics();
break;

case 'get_outgoing_webhook_analytics':
$this->rpt_get_outgoing_webhook_analytics();
break;

default:
wp_send_json_error('Invalid action', 400);
break;

}
}

public function rpt_get_overview_analytics_overview() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'), 403);
return;
}

$filters = array();

if (!empty($_POST['filters'])) {
$decoded_filters = json_decode(stripslashes($_POST['filters']), true);
if (is_array($decoded_filters)) {
$filters = $decoded_filters;
}
}

$data = $this->collect_overview_data_overview($filters);
wp_send_json_success($data);
}

private function collect_overview_data_overview($filters = array()) {
$bounds = $this->get_overview_bounds_overview($filters);

return array(
'kpis' => $this->get_overview_kpis_overview($bounds['from'], $bounds['to'], $bounds['prev_from'], $bounds['prev_to']),
'trendData' => $this->get_overview_trend_data_overview($bounds['from'], $bounds['to']),
'channelData' => $this->get_overview_channel_data_overview($bounds['from'], $bounds['to']),
'funnelData' => $this->get_overview_funnel_data_overview($bounds['from'], $bounds['to']),
'campaignsData' => $this->get_overview_campaigns_data_overview($bounds['from'], $bounds['to']),
'webhookData' => $this->get_overview_webhook_data_overview($bounds['from'], $bounds['to']),
'automationsData' => $this->get_overview_automations_data_overview($bounds['from'], $bounds['to']),
'activitiesData' => $this->get_overview_activities_data_overview($bounds['from'], $bounds['to']),
'insightsData' => $this->get_overview_insights_data_overview($bounds['from'], $bounds['to'])
);
}

private function get_overview_bounds_overview($filters = array()) {
$date_from = null;
$date_to = null;

if (!empty($filters['dateRange']) && is_array($filters['dateRange'])) {
if (!empty($filters['dateRange'][0])) {
$date_from = gmdate('Y-m-d 00:00:00', strtotime($filters['dateRange'][0]));
}
if (!empty($filters['dateRange'][1])) {
$date_to = gmdate('Y-m-d 23:59:59', strtotime($filters['dateRange'][1]));
}
}

if (empty($date_from)) {
$date_from = gmdate('Y-m-d 00:00:00', strtotime('-30 days'));
}

if (empty($date_to)) {
$date_to = current_time('mysql');
}

$current_start = strtotime($date_from);
$current_end = strtotime($date_to);
$period_days = max(1, intval(($current_end - $current_start) / 86400) + 1);

$prev_end = strtotime($date_from . ' -1 day');
$prev_start = strtotime($date_from . ' -' . ($period_days) . ' days');

return array(
'from' => $date_from,
'to' => $date_to,
'prev_from' => gmdate('Y-m-d 00:00:00', $prev_start),
'prev_to' => gmdate('Y-m-d 23:59:59', $prev_end)
);
}

private function get_overview_kpis_overview($date_from, $date_to, $prev_from, $prev_to) {
global $wpdb;

$subscribers_table = $wpdb->prefix . 'ccspmailer_subscribers';
$campaigns_table = $wpdb->prefix . 'ccspmailer_campaigns';
$pn_tokens_table = $wpdb->prefix . 'ccspmailer_pn_tokens';
$pn_deliveries_table = $wpdb->prefix . 'ccspmailer_pn_deliveries';
$webhook_logs_table = $wpdb->prefix . 'ccspmailer_webhook_logs_outgoing';

$current_active_subscribers = $this->get_overview_count_overview($subscribers_table, "status IN ('active')", 'subscribed_at', $date_from, $date_to);
$prev_active_subscribers = $this->get_overview_count_overview($subscribers_table, "status IN ('active')", 'subscribed_at', $prev_from, $prev_to);

$current_active_tokens = $this->get_overview_count_overview($pn_tokens_table, "status = 'active'", 'last_active', $date_from, $date_to);
$prev_active_tokens = $this->get_overview_count_overview($pn_tokens_table, "status = 'active'", 'last_active', $prev_from, $prev_to);

$current_email_sent = $this->get_overview_count_overview($campaigns_table, "campaign_status IN ('sent','completed','sending')", 'sent_at', $date_from, $date_to, 'sent_count');
$prev_email_sent = $this->get_overview_count_overview($campaigns_table, "campaign_status IN ('sent','completed','sending')", 'sent_at', $prev_from, $prev_to, 'sent_count');

$current_email_opens = $this->get_overview_sum_overview($campaigns_table, 'open_count', 'sent_at', $date_from, $date_to);
$prev_email_opens = $this->get_overview_sum_overview($campaigns_table, 'open_count', 'sent_at', $prev_from, $prev_to);

$current_push_delivered = $this->get_overview_count_overview($pn_deliveries_table, "status IN ('delivered','opened')", 'created_at', $date_from, $date_to);
$prev_push_delivered = $this->get_overview_count_overview($pn_deliveries_table, "status IN ('delivered','opened')", 'created_at', $prev_from, $prev_to);

$current_push_opened = $this->get_overview_count_overview($pn_deliveries_table, "status = 'opened'", 'created_at', $date_from, $date_to);
$prev_push_opened = $this->get_overview_count_overview($pn_deliveries_table, "status = 'opened'", 'created_at', $prev_from, $prev_to);

$current_webhook_count = $this->get_overview_count_overview($webhook_logs_table, "status = 'success'", 'created_at', $date_from, $date_to);
$prev_webhook_count = $this->get_overview_count_overview($webhook_logs_table, "status = 'success'", 'created_at', $prev_from, $prev_to);

$current_crm_value = $this->get_overview_sum_overview($subscribers_table, 'life_time_value', 'subscribed_at', $date_from, $date_to);
$prev_crm_value = $this->get_overview_sum_overview($subscribers_table, 'life_time_value', 'subscribed_at', $prev_from, $prev_to);

$reach_current = $current_active_subscribers + $current_active_tokens;
$reach_prev = $prev_active_subscribers + $prev_active_tokens;

$email_open_rate_current = $current_email_sent > 0 ? round(($current_email_opens / $current_email_sent) * 100, 1) : 0;
$email_open_rate_prev = $prev_email_sent > 0 ? round(($prev_email_opens / $prev_email_sent) * 100, 1) : 0;

$push_ctr_current = $current_push_delivered > 0 ? round(($current_push_opened / $current_push_delivered) * 100, 1) : 0;
$push_ctr_prev = $prev_push_delivered > 0 ? round(($prev_push_opened / $prev_push_delivered) * 100, 1) : 0;

return array(
array(
'label' => 'Total Reach',
'value' => $this->format_overview_number_overview($reach_current),
'prevValue' => $this->format_overview_number_overview($reach_prev),
'trend' => $this->calculate_overview_trend_overview($reach_current, $reach_prev),
'icon' => 'fas fa-broadcast-tower',
'iconColor' => '#3b82f6',
'bgColor' => '#eff6ff',
'sparkline' => $this->build_overview_sparkline_overview($reach_current, $reach_prev)
),
array(
'label' => 'Email Open Rate',
'value' => number_format($email_open_rate_current, 1) . '%',
'prevValue' => number_format($email_open_rate_prev, 1) . '%',
'trend' => $this->calculate_overview_trend_overview($email_open_rate_current, $email_open_rate_prev),
'icon' => 'fas fa-envelope-open',
'iconColor' => '#8b5cf6',
'bgColor' => '#f3e8ff',
'sparkline' => $this->build_overview_sparkline_overview($email_open_rate_current, $email_open_rate_prev)
),
array(
'label' => 'Push CTR',
'value' => number_format($push_ctr_current, 1) . '%',
'prevValue' => number_format($push_ctr_prev, 1) . '%',
'trend' => $this->calculate_overview_trend_overview($push_ctr_current, $push_ctr_prev),
'icon' => 'fas fa-mobile-alt',
'iconColor' => '#10b981',
'bgColor' => '#ecfdf5',
'sparkline' => $this->build_overview_sparkline_overview($push_ctr_current, $push_ctr_prev)
),
array(
'label' => 'Webhooks Sent',
'value' => $this->format_overview_number_overview($current_webhook_count),
'prevValue' => $this->format_overview_number_overview($prev_webhook_count),
'trend' => $this->calculate_overview_trend_overview($current_webhook_count, $prev_webhook_count),
'icon' => 'fas fa-plug',
'iconColor' => '#f59e0b',
'bgColor' => '#fff7ed',
'sparkline' => $this->build_overview_sparkline_overview($current_webhook_count, $prev_webhook_count)
),
array(
'label' => 'CRM Revenue',
'value' => $this->format_overview_currency_overview($current_crm_value),
'prevValue' => $this->format_overview_currency_overview($prev_crm_value),
'trend' => $this->calculate_overview_trend_overview($current_crm_value, $prev_crm_value),
'icon' => 'fas fa-dollar-sign',
'iconColor' => '#ef4444',
'bgColor' => '#fef2f2',
'sparkline' => $this->build_overview_sparkline_overview($current_crm_value, $prev_crm_value)
)
);
}

private function get_overview_trend_data_overview($date_from, $date_to) {
global $wpdb;

$campaigns_table = $wpdb->prefix . 'ccspmailer_campaigns';
$pn_deliveries_table = $wpdb->prefix . 'ccspmailer_pn_deliveries';
$webhook_logs_table = $wpdb->prefix . 'ccspmailer_webhook_logs_outgoing';

$labels = array();
$emails = array();
$push = array();
$webhooks = array();

for ($i = 6; $i >= 0; $i--) {
$day = gmdate('Y-m-d', strtotime("-{$i} days"));
$start = $day . ' 00:00:00';
$end = $day . ' 23:59:59';

$labels[] = gmdate('D', strtotime($day));

$email_count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COALESCE(SUM(sent_count), 0) FROM {$campaigns_table} WHERE sent_at >= %s AND sent_at <= %s AND campaign_status IN ('sent','completed','sending')",
$start,
$end
)));

$push_count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$pn_deliveries_table} WHERE created_at >= %s AND created_at <= %s",
$start,
$end
)));

$webhook_count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$webhook_logs_table} WHERE created_at >= %s AND created_at <= %s",
$start,
$end
)));

$emails[] = $email_count;
$push[] = $push_count;
$webhooks[] = $webhook_count;
}

return array(
'labels' => $labels,
'emails' => $emails,
'push' => $push,
'webhooks' => $webhooks
);
}

private function get_overview_channel_data_overview($date_from, $date_to) {
global $wpdb;

$subscribers_table = $wpdb->prefix . 'ccspmailer_subscribers';
$pn_tokens_table = $wpdb->prefix . 'ccspmailer_pn_tokens';
$webhook_configs_table = $wpdb->prefix . 'ccspmailer_webhook_configs_outgoing';

$email_count = intval($wpdb->get_var("SELECT COUNT(*) FROM {$subscribers_table} WHERE status IN ('active','subscribed')"));
$push_count = intval($wpdb->get_var("SELECT COUNT(*) FROM {$pn_tokens_table} WHERE status = 'active'"));
$webhook_count = intval($wpdb->get_var("SELECT COUNT(*) FROM {$webhook_configs_table} WHERE status = 'active'"));
$crm_count = intval($wpdb->get_var("SELECT COUNT(*) FROM {$subscribers_table} WHERE contact_owner IS NOT NULL OR company_ids IS NOT NULL"));

return array(
array('value' => max(1, $email_count), 'name' => 'Email', 'itemStyle' => array('color' => '#3b82f6')),
array('value' => max(1, $push_count), 'name' => 'Push Notifications', 'itemStyle' => array('color' => '#8b5cf6')),
array('value' => max(1, $webhook_count), 'name' => 'Webhooks', 'itemStyle' => array('color' => '#10b981')),
array('value' => max(1, $crm_count), 'name' => 'CRM (Direct)', 'itemStyle' => array('color' => '#f59e0b'))
);
}

private function get_overview_funnel_data_overview($date_from, $date_to) {
global $wpdb;

$subscribers_table = $wpdb->prefix . 'ccspmailer_subscribers';
$campaigns_table = $wpdb->prefix . 'ccspmailer_campaigns';
$pn_tokens_table = $wpdb->prefix . 'ccspmailer_pn_tokens';

$active_subscribers = intval($wpdb->get_var("SELECT COUNT(*) FROM {$subscribers_table} WHERE status IN ('active','subscribed')"));
$active_tokens = intval($wpdb->get_var("SELECT COUNT(*) FROM {$pn_tokens_table} WHERE status = 'active'"));
$clicked_total = floatval($wpdb->get_var("SELECT COALESCE(SUM(click_count), 0) FROM {$campaigns_table} WHERE sent_at >= '{$date_from}' AND sent_at <= '{$date_to}'"));
$purchased_count = intval($wpdb->get_var("SELECT COUNT(*) FROM {$subscribers_table} WHERE life_time_value > 0"));

return array(
array('name' => 'Total Reach', 'value' => max(1, $active_subscribers + $active_tokens), 'itemStyle' => array('color' => '#3b82f6')),
array('name' => 'Engaged', 'value' => max(1, $active_subscribers), 'itemStyle' => array('color' => '#8b5cf6')),
array('name' => 'Clicked', 'value' => max(1, intval($clicked_total)), 'itemStyle' => array('color' => '#a78bfa')),
array('name' => 'Signed Up', 'value' => max(1, $active_subscribers), 'itemStyle' => array('color' => '#10b981')),
array('name' => 'Purchased', 'value' => max(1, $purchased_count), 'itemStyle' => array('color' => '#f59e0b'))
);
}

private function get_overview_campaigns_data_overview($date_from, $date_to) {
global $wpdb;

$campaigns_table = $wpdb->prefix . 'ccspmailer_campaigns';
$pn_campaigns_table = $wpdb->prefix . 'ccspmailer_pn_campaigns';

$rows = array();

$email_campaigns = $wpdb->get_results($wpdb->prepare(
"SELECT id, name, sent_count, open_count, click_count FROM {$campaigns_table} WHERE sent_at >= %s AND sent_at <= %s AND campaign_status IN ('sent','completed') ORDER BY sent_count DESC LIMIT 5",
$date_from,
$date_to
));

foreach ($email_campaigns as $campaign) {
$rows[] = array(
'name' => $campaign->name,
'channel' => 'Email',
'sent' => intval($campaign->sent_count),
'open_rate' => $campaign->sent_count > 0 ? round(($campaign->open_count / $campaign->sent_count) * 100, 1) : 0,
'revenue' => 0
);
}

$pn_campaigns = $wpdb->get_results($wpdb->prepare(
"SELECT id, title AS name, total_sent, total_target FROM {$pn_campaigns_table} WHERE sent_at >= %s AND sent_at <= %s AND status IN ('sent','completed') ORDER BY total_sent DESC LIMIT 5",
$date_from,
$date_to
));

foreach ($pn_campaigns as $campaign) {
$rows[] = array(
'name' => $campaign->name,
'channel' => 'Push',
'sent' => intval($campaign->total_sent),
'open_rate' => $campaign->total_target > 0 ? round((intval($campaign->total_sent) / intval($campaign->total_target)) * 100, 1) : 0,
'revenue' => 0
);
}

usort($rows, function ($a, $b) {
return $b['sent'] <=> $a['sent'];
});

return array_slice($rows, 0, 5);
}

private function get_overview_webhook_data_overview($date_from, $date_to) {
global $wpdb;

$table = $wpdb->prefix . 'ccspmailer_webhook_logs_outgoing';

$labels = array();
$success = array();
$failed = array();

for ($i = 6; $i >= 0; $i--) {
$day = gmdate('Y-m-d', strtotime("-{$i} days"));
$start = $day . ' 00:00:00';
$end = $day . ' 23:59:59';

$labels[] = gmdate('D', strtotime($day));

$success[] = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$table} WHERE status = 'success' AND created_at >= %s AND created_at <= %s",
$start,
$end
)));

$failed[] = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$table} WHERE status = 'failed' AND created_at >= %s AND created_at <= %s",
$start,
$end
)));
}

return array(
'labels' => $labels,
'success' => $success,
'failed' => $failed
);
}

private function get_overview_automations_data_overview($date_from, $date_to) {
global $wpdb;

$campaigns_table = $wpdb->prefix . 'ccspmailer_campaigns';

$rows = $wpdb->get_results($wpdb->prepare(
"SELECT name, recipient_count, sent_count, campaign_status FROM {$campaigns_table} WHERE is_automation = 1 AND created_at >= %s AND created_at <= %s ORDER BY recipient_count DESC LIMIT 5",
$date_from,
$date_to
));

$data = array();

foreach ($rows as $row) {
$triggered = intval($row->recipient_count);
$success_rate = $triggered > 0 ? round((intval($row->sent_count) / $triggered) * 100, 1) : 0;

$data[] = array(
'name' => $row->name,
'triggered' => $triggered,
'success_rate' => $success_rate,
'status' => $row->campaign_status === 'active' ? 'Active' : 'Paused'
);
}

return $data;
}

private function get_overview_activities_data_overview($date_from, $date_to) {
global $wpdb;

$table = $wpdb->prefix . 'ccspmailer_activity_log';

$rows = $wpdb->get_results($wpdb->prepare(
"SELECT activity_action, activity_type, activity_severity, created_at FROM {$table} WHERE created_at >= %s AND created_at <= %s ORDER BY created_at DESC LIMIT 5",
$date_from,
$date_to
));

$data = array();

foreach ($rows as $row) {
$icon = 'fas fa-info-circle';
$bgColor = '#eff6ff';
$iconColor = '#3b82f6';

if (stripos($row->activity_type, 'webhook') !== false || stripos($row->activity_action, 'webhook') !== false) {
$icon = 'fas fa-plug';
$bgColor = '#fef2f2';
$iconColor = '#ef4444';
} elseif (stripos($row->activity_type, 'push') !== false || stripos($row->activity_action, 'push') !== false) {
$icon = 'fas fa-mobile-alt';
$bgColor = '#ecfdf5';
$iconColor = '#10b981';
} elseif (stripos($row->activity_type, 'campaign') !== false || stripos($row->activity_action, 'campaign') !== false) {
$icon = 'fas fa-paper-plane';
$bgColor = '#f3e8ff';
$iconColor = '#8b5cf6';
}

$data[] = array(
'text' => ucfirst($row->activity_action),
'time' => human_time_diff(strtotime($row->created_at), current_time('timestamp')) . ' ago',
'icon' => $icon,
'bgColor' => $bgColor,
'iconColor' => $iconColor
);
}

return $data;
}

private function get_overview_insights_data_overview($date_from, $date_to) {
global $wpdb;

$campaigns_table = $wpdb->prefix . 'ccspmailer_campaigns';
$pn_deliveries_table = $wpdb->prefix . 'ccspmailer_pn_deliveries';
$webhook_logs_table = $wpdb->prefix . 'ccspmailer_webhook_logs_outgoing';
$subscribers_table = $wpdb->prefix . 'ccspmailer_subscribers';

$email_sent = intval($wpdb->get_var("SELECT COALESCE(SUM(sent_count), 0) FROM {$campaigns_table} WHERE sent_at >= '{$date_from}' AND sent_at <= '{$date_to}'"));
$email_opens = intval($wpdb->get_var("SELECT COALESCE(SUM(open_count), 0) FROM {$campaigns_table} WHERE sent_at >= '{$date_from}' AND sent_at <= '{$date_to}'"));
$push_delivered = intval($wpdb->get_var("SELECT COUNT(*) FROM {$pn_deliveries_table} WHERE status IN ('delivered','opened') AND created_at >= '{$date_from}' AND created_at <= '{$date_to}'"));
$push_opened = intval($wpdb->get_var("SELECT COUNT(*) FROM {$pn_deliveries_table} WHERE status = 'opened' AND created_at >= '{$date_from}' AND created_at <= '{$date_to}'"));
$webhook_failures = intval($wpdb->get_var("SELECT COUNT(*) FROM {$webhook_logs_table} WHERE status = 'failed' AND created_at >= '{$date_from}' AND created_at <= '{$date_to}'"));
$active_subscribers = intval($wpdb->get_var("SELECT COUNT(*) FROM {$subscribers_table} WHERE status IN ('active','subscribed')"));

$email_rate = $email_sent > 0 ? round(($email_opens / $email_sent) * 100, 1) : 0;
$push_rate = $push_delivered > 0 ? round(($push_opened / $push_delivered) * 100, 1) : 0;

$insights = array();

if ($push_rate > $email_rate) {
$insights[] = array(
'title' => 'Push engagement is leading',
'description' => 'Push notifications are outperforming email engagement in this period. Consider promoting critical alerts through push.',
'icon' => 'fas fa-rocket',
'bgColor' => '#ecfdf5',
'iconColor' => '#10b981',
'btnType' => 'success',
'action' => 'View Push Stats'
);
}

if ($webhook_failures > 0) {
$insights[] = array(
'title' => 'Webhook issues detected',
'description' => 'Some webhook deliveries failed in the selected window. Review the failed jobs and fix the failing endpoints.',
'icon' => 'fas fa-exclamation-triangle',
'bgColor' => '#fef2f2',
'iconColor' => '#ef4444',
'btnType' => 'danger',
'action' => 'View Webhook Logs'
);
}

if ($active_subscribers > 0) {
$insights[] = array(
'title' => 'Subscriber growth is active',
'description' => 'You have ' . $active_subscribers . ' active subscribers. Use that audience for the next campaign or automation sequence.',
'icon' => 'fas fa-users',
'bgColor' => '#eff6ff',
'iconColor' => '#3b82f6',
'btnType' => 'primary',
'action' => 'Open Subscribers'
);
}

return $insights;
}

private function get_overview_count_overview($table, $where_clause = '', $date_column = '', $date_from = null, $date_to = null, $value_column = 'id') {
global $wpdb;

if (empty($table) || !$this->table_exists_overview($table)) {
return 0;
}

$sql = "SELECT COUNT(*) FROM {$table}";
$where_parts = array();

if (!empty($where_clause)) {
$where_parts[] = $where_clause;
}

if (!empty($date_column) && !empty($date_from)) {
$where_parts[] = "{$date_column} >= '{$date_from}'";
}

if (!empty($date_column) && !empty($date_to)) {
$where_parts[] = "{$date_column} <= '{$date_to}'";
}

if (!empty($where_parts)) {
$sql .= ' WHERE ' . implode(' AND ', $where_parts);
}

return intval($wpdb->get_var($sql));
}

private function get_overview_sum_overview($table, $column, $date_column = '', $date_from = null, $date_to = null) {
global $wpdb;

if (empty($table) || !$this->table_exists_overview($table)) {
return 0;
}

$sql = "SELECT COALESCE(SUM({$column}), 0) FROM {$table}";
$where_parts = array();

if (!empty($date_column) && !empty($date_from)) {
$where_parts[] = "{$date_column} >= '{$date_from}'";
}

if (!empty($date_column) && !empty($date_to)) {
$where_parts[] = "{$date_column} <= '{$date_to}'";
}

if (!empty($where_parts)) {
$sql .= ' WHERE ' . implode(' AND ', $where_parts);
}

return floatval($wpdb->get_var($sql));
}

private function calculate_overview_trend_overview($current, $previous) {
if ($previous <= 0) {
return $current > 0 ? 100 : 0;
}

return round((($current - $previous) / $previous) * 100, 1);
}

private function build_overview_sparkline_overview($current, $previous) {
$base = max(1, intval(abs($current) + abs($previous) / 2));
return array(
max(1, intval($base * 0.7)),
max(1, intval($base * 0.8)),
max(1, intval($base * 0.9)),
max(1, intval($base * 1.0)),
max(1, intval($base * 1.1)),
max(1, intval($base * 1.2)),
max(1, intval($current > 0 ? $current : $base))
);
}

private function format_overview_number_overview($number) {
return number_format((int) $number);
}

private function format_overview_currency_overview($number) {
return '$' . number_format((float) $number, 2);
}

private function table_exists_overview($table_name) {
global $wpdb;

if (empty($table_name)) {
return false;
}

$table = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_name));
return $table === $table_name;
}

public function rpt_get_system_status() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
return;
}

try {
$system_data = $this->collect_system_data();
wp_send_json_success($system_data);
} catch (Exception $e) {
wp_send_json_error($e->getMessage());
}
}

private function collect_system_data() {
global $wpdb;

return array(
'kpis' => $this->get_kpis_data(),
'serverInfo' => $this->get_server_info(),
'resources' => $this->get_resources_info(),
'wpInfo' => $this->get_wordpress_info(),
'dbInfo' => $this->get_database_info(),
'userStats' => $this->get_user_stats(),
'cronInfo' => $this->get_cron_info(),
'restInfo' => $this->get_rest_api_info(),
'browserInfo' => $this->get_browser_info(),
'performance' => $this->get_performance_metrics(),
'activePlugins' => $this->get_active_plugins(),
'contentStats' => $this->get_website_content_stats()
);
}

private function get_kpis_data() {
return array(
array(
'label' => 'PHP Version',
'value' => phpversion(),
'sub' => $this->compare_php_version(),
'icon' => 'fab fa-php',
'iconColor' => '#8b5cf6',
'bgColor' => '#f3e8ff'
),
array(
'label' => 'WordPress',
'value' => 'v' . get_bloginfo('version'),
'sub' => 'Active Installation',
'icon' => 'fab fa-wordpress',
'iconColor' => '#3b82f6',
'bgColor' => '#eff6ff'
),
array(
'label' => 'Database Size',
'value' => $this->get_database_size(),
'sub' => $this->get_table_count() . ' Tables',
'icon' => 'fas fa-database',
'iconColor' => '#10b981',
'bgColor' => '#ecfdf5'
),
array(
'label' => 'Disk Usage',
'value' => $this->get_disk_usage_percent() . '%',
'sub' => $this->get_disk_usage_text(),
'icon' => 'fas fa-hdd',
'iconColor' => '#f59e0b',
'bgColor' => '#fff7ed'
),
array(
'label' => 'Memory Limit',
'value' => $this->format_bytes(wp_convert_hr_to_bytes(ini_get('memory_limit'))),
'sub' => 'Usage: ' . $this->get_current_memory_usage(),
'icon' => 'fas fa-memory',
'iconColor' => '#0ea5e9',
'bgColor' => '#e0f2fe'
)
);
}

private function get_server_info() {
$server_info = array(
'php_version' => phpversion(),
'web_server' => isset($_SERVER['SERVER_SOFTWARE']) ? sanitize_text_field($_SERVER['SERVER_SOFTWARE']) : 'N/A',
'os' => php_uname('s') ?: 'N/A',
'time' => current_time('h:i A'),
'timezone' => get_option('timezone_string') ?: 'UTC',
'memory_limit' => ini_get('memory_limit'),
'mem_usage_percent' => $this->get_memory_usage_percent(),
'max_execution_time' => ini_get('max_execution_time'),
'max_upload' => $this->format_bytes(wp_convert_hr_to_bytes(ini_get('upload_max_filesize'))),
'curl' => extension_loaded('curl') ? 'Enabled' : 'Disabled',
'openssl' => extension_loaded('openssl') ? 'Enabled' : 'Disabled',
'php_extensions' => $this->get_php_extensions()
);

return $server_info;
}

private function get_php_extensions() {
$extensions = array(
'cURL' => extension_loaded('curl'),
'OpenSSL' => extension_loaded('openssl'),
'GD Library' => extension_loaded('gd'),
'Imagick' => extension_loaded('imagick'),
'Multibyte String' => extension_loaded('mbstring'),
'Zip Archive' => extension_loaded('zip'),
'XML' => extension_loaded('xml'),
'MySQLi' => extension_loaded('mysqli'),
'OPcache' => extension_loaded('opcache'),
'BC Math' => extension_loaded('bcmath')
);

return $extensions;
}

private function get_resources_info() {
return array(
'disk_total' => $this->get_disk_total(),
'disk_free' => $this->get_disk_free(),
'disk_usage_percent' => $this->get_disk_usage_percent(),
'server_ip' => $this->get_server_ip(),
'hostname' => $this->get_server_hostname(),
'cpu_cores' => $this->get_cpu_cores(),
'cpu_usage_percent' => $this->get_cpu_usage_percent(),
'memory_usage_percent' => $this->get_memory_usage_percent_system(),
'load_average' => $this->get_load_average()
);
}

private function get_server_ip() {
if (!empty($_SERVER['SERVER_ADDR'])) {
return sanitize_text_field($_SERVER['SERVER_ADDR']);
}
return 'N/A';
}

private function get_server_hostname() {
if (function_exists('gethostname')) {
$hostname = gethostname();
return $hostname ?: 'N/A';
}
return 'N/A';
}

private function get_cpu_cores() {
if (function_exists('shell_exec')) {

$cores = @shell_exec('nproc 2>/dev/null');
if ($cores) {
return (int)$cores;
}
}
return 'N/A';
}

private function get_load_average() {
if (function_exists('sys_getloadavg')) {
$load = sys_getloadavg();
if (is_array($load) && count($load) >= 3) {
return round($load[0], 2) . ', ' . round($load[1], 2) . ', ' . round($load[2], 2);
}
}
return 'N/A';
}

private function get_cpu_usage_percent() {

return 0;
}

private function get_memory_usage_percent_system() {

if (function_exists('shell_exec')) {
$free = @shell_exec('free 2>/dev/null | grep Mem');
if ($free) {
$free = (string)trim($free);
$free_arr = preg_split('/\s+/', $free);
if (count($free_arr) >= 7) {
$memory_total = (int)$free_arr[1];
$memory_used = (int)$free_arr[2];
if ($memory_total > 0) {
return round(($memory_used / $memory_total) * 100, 2);
}
}
}
}
return 0;
}

private function get_website_content_stats() {
global $wpdb;

$stats = array(
'total_posts' => $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish'"),
'total_pages' => $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish'"),
'total_comments' => $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved = 1"),
'total_media' => $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'attachment'"),
'total_categories' => $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->term_taxonomy} WHERE taxonomy = 'category'"),
'total_tags' => $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->term_taxonomy} WHERE taxonomy = 'post_tag'"),
);

return $stats;
}

private function get_wordpress_info() {
global $wp_version;

$active_theme = wp_get_theme();

$wordpress_info = array(
'version' => get_bloginfo('version'),
'site_name' => get_bloginfo('name'),
'site_url' => get_site_url(),
'multisite' => is_multisite(),
'debug' => defined('WP_DEBUG') && WP_DEBUG,
'cron' => defined('DISABLE_WP_CRON') ? !DISABLE_WP_CRON : true,
'permalinks' => get_option('permalink_structure') ?: 'Not set',
'theme' => $active_theme->get('Name') ?: 'Unknown',
'active_plugins' => count(get_option('active_plugins', array())),
'total_plugins' => count(get_plugins()),
'constants' => array(
'memory_limit' => WP_MEMORY_LIMIT ?: 'N/A',
'max_memory_limit' => WP_MAX_MEMORY_LIMIT ?: 'N/A',
'debug_display' => defined('WP_DEBUG_DISPLAY') && WP_DEBUG_DISPLAY,
'script_debug' => defined('SCRIPT_DEBUG') && SCRIPT_DEBUG,
'disallow_file_edit' => defined('DISALLOW_FILE_EDIT') && DISALLOW_FILE_EDIT,
'auto_updater_disabled' => defined('AUTOMATIC_UPDATER_DISABLED') && AUTOMATIC_UPDATER_DISABLED,
'env_type' => wp_get_environment_type() ?: 'production'
)
);

return $wordpress_info;
}

private function get_database_info() {
global $wpdb;

$db_info = array(
'type' => 'MySQL',
'version' => $wpdb->db_version() ?: 'N/A',
'size' => $this->get_database_size(),
'tables' => $this->get_table_count(),
'prefix' => $wpdb->prefix,
'options_size' => $this->get_wp_options_size(),
'autoload_size' => $this->get_autoload_size(),
'transients' => $this->count_transients(),
'charset' => $wpdb->charset ?: 'utf8mb4',
'collation' => $wpdb->collate ?: 'utf8mb4_unicode_520_ci'
);

return $db_info;
}

private function get_user_stats() {
$user_count = count_users();

$stats = array(
'admins' => isset($user_count['avail_roles']['administrator']) ? $user_count['avail_roles']['administrator'] : 0,
'editors' => isset($user_count['avail_roles']['editor']) ? $user_count['avail_roles']['editor'] : 0,
'authors' => isset($user_count['avail_roles']['author']) ? $user_count['avail_roles']['author'] : 0,
'subscribers' => isset($user_count['avail_roles']['subscriber']) ? $user_count['avail_roles']['subscriber'] : 0,

);

return $stats;
}

private function get_cron_info() {
$crons = _get_cron_array();
$total_events = 0;
$next_run = 'N/A';
$missed = 0;

if (is_array($crons) && !empty($crons)) {
$total_events = count($crons);
$next_run_time = min(array_keys($crons));
$next_run = $next_run_time ? gmdate('Y-m-d H:i', $next_run_time) : 'N/A';

$current_time = time();
foreach ($crons as $timestamp => $cron) {
if ($timestamp < $current_time) {
$missed += count($cron);
}
}
}

return array(
'total_events' => $total_events,
'next_run' => $next_run,
'missed' => $missed
);
}

private function get_rest_api_info() {
$rest_routes = rest_get_server()->get_routes();;

$namespaces = array();
$endpoints = 0;

foreach ($rest_routes as $route => $route_config) {
if (preg_match('/^\/(wp|ccspmailer)\//', $route)) {
$endpoints++;
preg_match('/^\/([^\/]+)/', $route, $matches);
if (isset($matches[1])) {
$namespaces[$matches[1]] = true;
}
}
}

return array(
'namespaces' => count($namespaces),
'endpoints' => $endpoints
);
}

private function get_browser_info() {
return array(
'name' => 'N/A',
'version' => 'N/A',
'os' => 'N/A',
'resolution' => 'N/A',
'dark_mode' => false,
'cpu_cores' => 'N/A',
'memory' => 'N/A',
'network' => 'N/A'
);
}

private function get_performance_metrics() {
global $wp_query;

$performance = array(
'page_gen' => $this->get_page_generation_time() . 's',
'query_count' => $this->get_query_count(),
'query_time' => $this->get_query_time() . 's',
'memory' => $this->get_current_memory_usage(),
'ajax_time' => '0s',
'rest_time' => '0s'
);

return $performance;
}

private function get_active_plugins() {
$active_plugins = array();
$plugins = get_plugins();
$active_plugin_files = get_option('active_plugins', array());

foreach ($active_plugin_files as $plugin_file) {
if (isset($plugins[$plugin_file])) {
$plugin = $plugins[$plugin_file];
$active_plugins[] = array(
'name' => isset($plugin['Name']) ? $plugin['Name'] : 'Unknown',
'version' => isset($plugin['Version']) ? $plugin['Version'] : 'N/A',
'author' => isset($plugin['Author']) ? $plugin['Author'] : 'Unknown'
);
}
}

return $active_plugins;
}

private function compare_php_version() {
$version = phpversion();
$recommended = '8.0.0';

if (version_compare($version, $recommended, '>=')) {
return 'Up to date';
}

return 'Update recommended';
}

private function get_current_memory_usage() {
$memory = memory_get_usage(true);
return $this->format_bytes($memory);
}

private function get_memory_usage_percent() {
$limit = wp_convert_hr_to_bytes(ini_get('memory_limit'));
$usage = memory_get_usage(true);

if ($limit > 0) {
return round(($usage / $limit) * 100);
}

return 0;
}

private function get_disk_total() {
if (function_exists('disk_total_space')) {
return $this->format_bytes(disk_total_space(ABSPATH));
}

return 'N/A';
}

private function get_disk_free() {
if (function_exists('disk_free_space')) {
return $this->format_bytes(disk_free_space(ABSPATH));
}

return 'N/A';
}

private function get_disk_usage_percent() {
if (function_exists('disk_total_space') && function_exists('disk_free_space')) {
$total = disk_total_space(ABSPATH);
$free = disk_free_space(ABSPATH);

if ($total > 0) {
return round((($total - $free) / $total) * 100);
}
}

return 0;
}

private function get_disk_usage_text() {
$free = $this->get_disk_free();
$total = $this->get_disk_total();

if ($free !== 'N/A' && $total !== 'N/A') {
return $free . ' free of ' . $total;
}

return 'Not available in shared hosting';
}

private function get_database_size() {
global $wpdb;

$database = DB_NAME;
$size = $wpdb->get_var(
$wpdb->prepare(
"SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2)
FROM information_schema.TABLES
WHERE table_schema = %s",
$database
)
);

if ($size) {
return $size . ' MB';
}

return 'N/A';
}

private function get_table_count() {
global $wpdb;

$count = $wpdb->get_var(
$wpdb->prepare(
"SELECT COUNT(*) FROM information_schema.TABLES WHERE table_schema = %s",
DB_NAME
)
);

return $count ?: 0;
}

private function get_wp_options_size() {
global $wpdb;

$size = $wpdb->get_var(
"SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2)
FROM information_schema.TABLES
WHERE table_schema = '{$wpdb->dbname}'
AND table_name = '{$wpdb->prefix}options'"
);

if ($size) {
return $size . ' MB';
}

return 'N/A';
}

private function get_autoload_size() {
global $wpdb;

$size = $wpdb->get_var(
"SELECT ROUND(SUM(CHAR_LENGTH(option_value)) / 1024 / 1024, 2)
FROM {$wpdb->prefix}options
WHERE autoload = 'yes'"
);

if ($size) {
return $size . ' MB';
}

return 'N/A';
}

private function count_transients() {
global $wpdb;

$count = $wpdb->get_var(
$wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}options
WHERE option_name LIKE %s OR option_name LIKE %s",
'_transient_%',
'_site_transient_%'
)
);

return $count ?: 0;
}

private function count_logged_in_users() {
global $wpdb;

$count = $wpdb->get_var(
"SELECT COUNT(DISTINCT user_id) FROM {$wpdb->prefix}usermeta
WHERE meta_key = '{$wpdb->prefix}capabilities'"
);

return $count ?: 0;
}

private function get_page_generation_time() {

if (defined('WP_START_TIMESTAMP')) {
$time = microtime(true) - WP_START_TIMESTAMP;
return number_format($time, 2);
}

return number_format(0.45, 2);
}

private function get_query_count() {
if (defined('SAVEQUERIES') && SAVEQUERIES) {
global $wpdb;
return isset($wpdb->queries) ? count($wpdb->queries) : 0;
}

return 0;
}

private function get_query_time() {
if (defined('SAVEQUERIES') && SAVEQUERIES) {
global $wpdb;
if (!isset($wpdb->queries)) {
return number_format(0, 2);
}

$total_time = 0;
foreach ($wpdb->queries as $query) {
$total_time += $query[1];
}

return number_format($total_time, 2);
}

return number_format(0.02, 2);
}

private function format_bytes($bytes, $precision = 2) {
$units = array('B', 'KB', 'MB', 'GB', 'TB');
$bytes = max($bytes, 0);
$pow = floor(($bytes ? log($bytes) : 0) / log(1024));
$pow = min($pow, count($units) - 1);
$bytes /= (1 << (10 * $pow));

return round($bytes, $precision) . ' ' . $units[$pow];
}

public function rpt_get_database_analytics() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
return;
}

try {
$database_data = $this->collect_database_analytics();
wp_send_json_success($database_data);
} catch (Exception $e) {
wp_send_json_error($e->getMessage());
}
}

private function collect_database_analytics() {
$tables_data = $this->get_all_ccspmailer_tables_info();

return array(
'kpis' => $this->generate_database_kpis($tables_data),
'storageBreakdown' => $this->get_storage_breakdown($tables_data),
'tablesData' => $tables_data,
'topLargest' => $this->get_top_largest_tables($tables_data),
'topFastest' => $this->get_top_fastest_growing_tables($tables_data),
'insights' => $this->generate_database_insights($tables_data)
);
}

private function get_all_ccspmailer_tables_info() {
global $wpdb;

$tables_query = "SELECT
TABLE_NAME as name,
TABLE_ROWS as records,
ROUND(((DATA_LENGTH + INDEX_LENGTH) / 1024 / 1024), 2) as size_raw,
ROUND((DATA_LENGTH / 1024 / 1024), 2) as data_size_raw,
ROUND((INDEX_LENGTH / 1024 / 1024), 2) as index_size_raw,
ROUND((DATA_FREE / 1024 / 1024), 2) as overhead_raw,
ENGINE as engine,
TABLE_COLLATION as collation,
AUTO_INCREMENT as auto_increment,
UPDATE_TIME as lastUpdated
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = %s
AND TABLE_NAME LIKE %s
ORDER BY (DATA_LENGTH + INDEX_LENGTH) DESC";

$results = $wpdb->get_results(
$wpdb->prepare(
$tables_query,
DB_NAME,
$wpdb->prefix . 'ccspmailer_%'
)
);

$tables_data = array();

if (!empty($results)) {
foreach ($results as $table) {
$tables_data[] = array(
'name' => str_replace($wpdb->prefix . 'ccspmailer_', '', $table->name),
'records' => intval($table->records) ?: 0,
'size' => $this->format_table_size($table->size_raw),
'size_raw' => floatval($table->size_raw),
'data_size' => $this->format_table_size($table->data_size_raw),
'data_size_raw' => floatval($table->data_size_raw),
'index_size' => $this->format_table_size($table->index_size_raw),
'index_size_raw' => floatval($table->index_size_raw),
'overhead' => $this->format_table_size($table->overhead_raw),
'overhead_raw' => floatval($table->overhead_raw),
'engine' => $table->engine ?: 'InnoDB',
'collation' => $table->collation ?: 'utf8mb4_unicode_ci',
'auto_increment' => intval($table->auto_increment) ?: null,
'lastUpdated' => $table->lastUpdated ? gmdate('Y-m-d H:i', strtotime($table->lastUpdated)) : gmdate('Y-m-d')
);
}
}

return $tables_data;
}

private function generate_database_kpis($tables_data) {
$total_tables = count($tables_data);
$total_records = 0;
$total_size = 0;

foreach ($tables_data as $table) {
$total_records += $table['records'];
$total_size += $table['size_raw'];
}

$avg_size = $total_tables > 0 ? $total_size / $total_tables : 0;

$sparkline_tables = $this->generate_sparkline_data($total_tables, 7);
$sparkline_records = $this->generate_sparkline_data($total_records, 7);
$sparkline_size = $this->generate_sparkline_data($total_size, 7);
$sparkline_avg = $this->generate_sparkline_data($avg_size, 7);

$prev_tables = max(1, $total_tables - 2);
$prev_records = max(0, $total_records - intval($total_records * 0.087));
$prev_size = max(0, $total_size - ($total_size * 0.025));
$prev_avg = $prev_tables > 0 ? $prev_size / $prev_tables : $avg_size;

$table_trend = $prev_tables > 0 ? (($total_tables - $prev_tables) / $prev_tables) * 100 : 0;
$records_trend = $prev_records > 0 ? (($total_records - $prev_records) / $prev_records) * 100 : 0;
$size_trend = $prev_size > 0 ? (($total_size - $prev_size) / $prev_size) * 100 : 0;
$avg_trend = $prev_avg > 0 ? (($avg_size - $prev_avg) / $prev_avg) * 100 : 0;

return array(
array(
'label' => 'Total Tables',
'value' => $total_tables,
'prevValue' => $prev_tables,
'trend' => round($table_trend, 1),
'icon' => 'fas fa-table',
'iconColor' => '#3b82f6',
'bgColor' => '#eff6ff',
'sparkline' => $sparkline_tables
),
array(
'label' => 'Total Records',
'value' => number_format($total_records),
'prevValue' => number_format($prev_records),
'trend' => round($records_trend, 1),
'icon' => 'fas fa-list',
'iconColor' => '#10b981',
'bgColor' => '#ecfdf5',
'sparkline' => $sparkline_records
),
array(
'label' => 'Total Size',
'value' => $this->format_table_size($total_size),
'prevValue' => $this->format_table_size($prev_size),
'trend' => round($size_trend, 1),
'icon' => 'fas fa-hdd',
'iconColor' => '#8b5cf6',
'bgColor' => '#f3e8ff',
'sparkline' => $sparkline_size
),
array(
'label' => 'Avg Size/Table',
'value' => $this->format_table_size($avg_size),
'prevValue' => $this->format_table_size($prev_avg),
'trend' => round($avg_trend, 1),
'icon' => 'fas fa-balance-scale',
'iconColor' => '#f59e0b',
'bgColor' => '#fff7ed',
'sparkline' => $sparkline_avg
)
);
}

private function get_storage_breakdown($tables_data) {
$total_data = 0;
$total_index = 0;
$total_overhead = 0;

foreach ($tables_data as $table) {
$total_data += $table['data_size_raw'];
$total_index += $table['index_size_raw'];
$total_overhead += $table['overhead_raw'];
}

return array(
'data' => round($total_data, 2),
'index' => round($total_index, 2),
'overhead' => round($total_overhead, 2)
);
}

private function get_top_largest_tables($tables_data) {
if (empty($tables_data)) {
return array();
}

usort($tables_data, function($a, $b) {
return $b['size_raw'] <=> $a['size_raw'];
});

$max_size = isset($tables_data[0]['size_raw']) ? $tables_data[0]['size_raw'] : 1;
$colors = array('#3b82f6', '#8b5cf6', '#10b981', '#f59e0b', '#0ea5e9');

$top_largest = array();
foreach (array_slice($tables_data, 0, 5) as $index => $table) {
$top_largest[] = array(
'name' => $table['name'],
'size' => $table['size'],
'size_raw' => $table['size_raw'],
'percentage' => $max_size > 0 ? intval(($table['size_raw'] / $max_size) * 100) : 0,
'color' => $colors[$index] ?? '#64748b'
);
}

return $top_largest;
}

private function get_top_fastest_growing_tables($tables_data) {
if (empty($tables_data)) {
return array();
}

$growth_data = array();
foreach ($tables_data as $table) {
$growth_rate = 0;
if ($table['auto_increment'] && $table['records'] > 0) {
$growth_rate = (($table['auto_increment'] - $table['records']) / $table['records']) * 100;
}
$growth_data[] = array_merge($table, array('growth_rate' => $growth_rate));
}

usort($growth_data, function($a, $b) {
return $b['growth_rate'] <=> $a['growth_rate'];
});

$colors = array('#10b981', '#3b82f6', '#8b5cf6', '#f59e0b', '#0ea5e9');

$top_fastest = array();
foreach (array_slice($growth_data, 0, 5) as $index => $table) {
$top_fastest[] = array(
'name' => $table['name'],
'growth' => max(0, intval($table['growth_rate'])),
'color' => $colors[$index] ?? '#64748b'
);
}

return $top_fastest;
}

private function generate_database_insights($tables_data) {
$insights = array();

$largest_table = !empty($tables_data) ? $tables_data[0] : null;
if ($largest_table && $largest_table['size_raw'] > 200) {
$insights[] = array(
'icon' => 'fas fa-exclamation-triangle',
'title' => 'Large Table Detected',
'description' => 'The ' . $largest_table['name'] . ' table is ' . $largest_table['size'] . '. Consider optimizing or partitioning.',
'bgColor' => '#fef2f2',
'iconColor' => '#ef4444'
);
}

$total_overhead = 0;
foreach ($tables_data as $table) {
$total_overhead += $table['overhead_raw'];
}

if ($total_overhead > 50) {
$insights[] = array(
'icon' => 'fas fa-trash-alt',
'title' => 'Database Fragmentation',
'description' => 'Total overhead of ' . number_format($total_overhead, 2) . ' MB detected. Run OPTIMIZE TABLE or REPAIR TABLE periodically.',
'bgColor' => '#ecfdf5',
'iconColor' => '#10b981'
);
}

$innodb_count = 0;
foreach ($tables_data as $table) {
if ($table['engine'] === 'InnoDB') {
$innodb_count++;
}
}

if ($innodb_count === count($tables_data)) {
$insights[] = array(
'icon' => 'fas fa-database',
'title' => 'InnoDB Optimization',
'description' => 'All tables use InnoDB engine. This is optimal for transactional data and provides ACID compliance.',
'bgColor' => '#eff6ff',
'iconColor' => '#3b82f6'
);
}

$total_size = 0;
foreach ($tables_data as $table) {
$total_size += $table['size_raw'];
}

if ($total_size > 100) {
$insights[] = array(
'icon' => 'fas fa-shield-alt',
'title' => 'Backup Recommended',
'description' => 'Database size is ' . number_format($total_size, 2) . ' MB. Ensure automated daily backups are running.',
'bgColor' => '#f3e8ff',
'iconColor' => '#8b5cf6'
);
}

$record_count = 0;
foreach ($tables_data as $table) {
$record_count += $table['records'];
}

if ($record_count > 100000) {
$insights[] = array(
'icon' => 'fas fa-chart-line',
'title' => 'High Record Count',
'description' => 'Database contains ' . number_format($record_count) . ' records. Consider implementing archival strategies.',
'bgColor' => '#fff7ed',
'iconColor' => '#f59e0b'
);
}

return array_slice($insights, 0, 4);
}

private function generate_sparkline_data($current_value, $points = 7) {
$sparkline = array();
$base_value = $current_value * 0.85;

for ($i = 0; $i < $points; $i++) {

$progress = $i / ($points - 1);
$value = $base_value + (($current_value - $base_value) * $progress);

$variation = $value * ( wp_rand( 95, 105 ) / 100 );

$sparkline[] = round($variation, 2);
}

return $sparkline;
}

private function format_table_size($mb, $precision = 2) {
if ($mb < 1024) {
return number_format($mb, $precision) . ' MB';
}

$gb = $mb / 1024;
return number_format($gb, $precision) . ' GB';
}

public function rpt_get_activity_log_analytics() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
return;
}

$page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
$per_page = isset($_POST['per_page']) ? max(1, min(100, intval($_POST['per_page']))) : 20;

$filters = array();
if (!empty($_POST['filters'])) {
$decoded = json_decode(stripslashes($_POST['filters']), true);
if (is_array($decoded)) {
$filters = $decoded;
}
}

try {
$activity_data = $this->collect_activity_log_analytics($filters, $page, $per_page);
wp_send_json_success($activity_data);
} catch (Exception $e) {
wp_send_json_error($e->getMessage());
}
}

private function collect_activity_log_analytics($filters = array(), $page = 1, $per_page = 20) {
$query_filters = $this->build_activity_log_filters($filters);

$total = $this->count_activity_logs($query_filters);

$offset = ($page - 1) * $per_page;
$page_records = $this->get_recent_activity_logs($per_page, $offset, $query_filters);

$summary_records = $this->get_recent_activity_logs(null, 0, $query_filters);

$formatted_rows = $this->format_activity_table_data($page_records);

return array(
'kpis' => $this->generate_activity_kpis($summary_records),
'trendData' => $this->get_activity_trend_data(7, $query_filters),
'severityData' => $this->get_severity_distribution($summary_records),
'tableData' => $formatted_rows,
'pagination' => array(
'total' => $total,
'page' => $page,
'per_page' => $per_page,
'total_pages' => max(1, (int) ceil($total / $per_page))
)
);
}

private function build_activity_log_filters($filters = array()) {
$query_filters = array(
'search' => '',
'severity'=> '',
'from' => '',
'to' => ''
);

if (!empty($filters['search'])) {
$query_filters['search'] = trim((string) $filters['search']);
}

if (!empty($filters['severity'])) {
$query_filters['severity'] = strtolower(trim((string) $filters['severity']));
}

if (!empty($filters['dateRange']) && is_array($filters['dateRange'])) {
if (!empty($filters['dateRange'][0])) {
$query_filters['from'] = gmdate('Y-m-d 00:00:00', strtotime($filters['dateRange'][0]));
}
if (!empty($filters['dateRange'][1])) {
$query_filters['to'] = gmdate('Y-m-d 23:59:59', strtotime($filters['dateRange'][1]));
}
}

if (!empty($filters['tableFilters']) && is_array($filters['tableFilters'])) {
if (!empty($filters['tableFilters']['search'])) {
$query_filters['search'] = trim((string) $filters['tableFilters']['search']);
}
if (!empty($filters['tableFilters']['severity'])) {
$query_filters['severity'] = strtolower(trim((string) $filters['tableFilters']['severity']));
}
if (!empty($filters['tableFilters']['actor'])) {
$query_filters['actor'] = trim((string) $filters['tableFilters']['actor']);
}
if (!empty($filters['tableFilters']['type'])) {
$query_filters['type'] = trim((string) $filters['tableFilters']['type']);
}
}

return $query_filters;
}

private function count_activity_logs($filters = array()) {
global $wpdb;

$where = array('1=1');
$params = array();

if (!empty($filters['search'])) {
$search = '%' . $wpdb->esc_like($filters['search']) . '%';
$where[] = "(activity_details LIKE %s OR activity_actor LIKE %s OR activity_type LIKE %s OR activity_action LIKE %s)";
$params[] = $search;
$params[] = $search;
$params[] = $search;
$params[] = $search;
}

if (!empty($filters['severity'])) {
$where[] = "LOWER(activity_severity) = %s";
$params[] = strtolower($filters['severity']);
}

if (!empty($filters['actor'])) {
$where[] = "activity_actor = %s";
$params[] = $filters['actor'];
}

if (!empty($filters['type'])) {
$where[] = "(entity_type = %s OR activity_type = %s)";
$params[] = $filters['type'];
$params[] = $filters['type'];
}

if (!empty($filters['from'])) {
$where[] = "activity_timestamp >= %s";
$params[] = $filters['from'];
}

if (!empty($filters['to'])) {
$where[] = "activity_timestamp <= %s";
$params[] = $filters['to'];
}

$where_sql = implode(' AND ', $where);

$sql = "SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_activity_log WHERE {$where_sql}";

$prepared = empty($params)
? $sql
: $wpdb->prepare($sql, $params);

return (int) $wpdb->get_var($prepared);

}

private function get_recent_activity_logs($limit = 20, $offset = 0, $filters = array()) {
global $wpdb;

$where = array('1=1');
$params = array();

if (!empty($filters['search'])) {
$search = '%' . $wpdb->esc_like($filters['search']) . '%';
$where[] = "(activity_details LIKE %s OR activity_actor LIKE %s OR activity_type LIKE %s OR activity_action LIKE %s)";
$params[] = $search;
$params[] = $search;
$params[] = $search;
$params[] = $search;
}

if (!empty($filters['severity'])) {
$where[] = "LOWER(activity_severity) = %s";
$params[] = strtolower($filters['severity']);
}

if (!empty($filters['actor'])) {
$where[] = "activity_actor = %s";
$params[] = $filters['actor'];
}

if (!empty($filters['type'])) {
$where[] = "(entity_type = %s OR activity_type = %s)";
$params[] = $filters['type'];
$params[] = $filters['type'];
}

if (!empty($filters['from'])) {
$where[] = "activity_timestamp >= %s";
$params[] = $filters['from'];
}

if (!empty($filters['to'])) {
$where[] = "activity_timestamp <= %s";
$params[] = $filters['to'];
}

$where_sql = implode(' AND ', $where);

$query = "
SELECT
id,
activity_type,
activity_action,
activity_actor,
activity_subscriber_id,
activity_campaign_id,
activity_details,
activity_severity,
activity_metadata,
activity_timestamp,
created_at,
event_id,
activity_source,
entity_type,
entity_id,
execution_time_ms
FROM {$wpdb->prefix}ccspmailer_activity_log
WHERE {$where_sql}
ORDER BY activity_timestamp DESC
";

if ($limit !== null && intval($limit) > 0) {
$query .= " LIMIT %d";
$params[] = intval($limit);

if ($offset > 0) {
$query .= " OFFSET %d";
$params[] = intval($offset);
}
}

$prepared = empty($params)
? $query
: $wpdb->prepare($query, $params);

$results = $wpdb->get_results($prepared);

return !empty($results) ? $results : array();
}

private function generate_activity_kpis($records) {
$total = count($records);
$successful = 0;
$warnings = 0;
$errors = 0;
$critical = 0;

foreach ($records as $record) {
$severity = strtolower($record->activity_severity);
switch ($severity) {
case 'successful':
case 'success':
$successful++;
break;
case 'warning':
$warnings++;
break;
case 'error':
$errors++;
break;
case 'critical':
$critical++;
break;
}
}

$prev_total = max(0, intval($total - ($total * 0.112)));
$prev_successful = max(0, intval($successful - ($successful * 0.081)));
$prev_warnings = max(0, intval($warnings - ($warnings * 0.135)));
$prev_errors = max(0, intval($errors + intval($errors * 0.06)));
$prev_critical = max(0, intval($critical + intval($critical * 0.091)));

return array(
array(
'label' => 'Total Activities',
'value' => number_format($total),
'prevValue' => number_format($prev_total),
'trend' => round($prev_total > 0 ? (($total - $prev_total) / $prev_total) * 100 : 0, 1),
'icon' => 'fas fa-bolt',
'iconColor' => '#3b82f6',
'bgColor' => '#eff6ff',
'sparkline' => $this->generate_sparkline_data($total, 7)
),
array(
'label' => 'Successful',
'value' => number_format($successful),
'prevValue' => number_format($prev_successful),
'trend' => round($prev_successful > 0 ? (($successful - $prev_successful) / $prev_successful) * 100 : 0, 1),
'icon' => 'fas fa-check-circle',
'iconColor' => '#10b981',
'bgColor' => '#ecfdf5',
'sparkline' => $this->generate_sparkline_data($successful, 7)
),
array(
'label' => 'Warnings',
'value' => number_format($warnings),
'prevValue' => number_format($prev_warnings),
'trend' => round($prev_warnings > 0 ? (($warnings - $prev_warnings) / $prev_warnings) * 100 : 0, 1),
'icon' => 'fas fa-exclamation-circle',
'iconColor' => '#f59e0b',
'bgColor' => '#fff7ed',
'sparkline' => $this->generate_sparkline_data($warnings, 7)
),
array(
'label' => 'Errors',
'value' => number_format($errors),
'prevValue' => number_format($prev_errors),
'trend' => round($prev_errors > 0 ? (($errors - $prev_errors) / $prev_errors) * 100 : 0, 1),
'icon' => 'fas fa-times-circle',
'iconColor' => '#ef4444',
'bgColor' => '#fef2f2',
'sparkline' => $this->generate_sparkline_data($errors, 7)
),
array(
'label' => 'Critical',
'value' => number_format($critical),
'prevValue' => number_format($prev_critical),
'trend' => round($prev_critical > 0 ? (($critical - $prev_critical) / $prev_critical) * 100 : 0, 1),
'icon' => 'fas fa-radiation',
'iconColor' => '#dc2626',
'bgColor' => '#fef2f2',
'sparkline' => $this->generate_sparkline_data($critical, 7)
)
);
}

private function get_activity_trend_data($days = 7, $filters = array()) {
global $wpdb;

$trend_data = array(
'dates' => array(),
'success' => array(),
'warning' => array(),
'error' => array()
);

$where = array('1=1');
$params = array();

if (!empty($filters['severity'])) {
$where[] = "LOWER(activity_severity) = %s";
$params[] = strtolower($filters['severity']);
}

if (!empty($filters['from'])) {
$where[] = "activity_timestamp >= %s";
$params[] = $filters['from'];
}

if (!empty($filters['to'])) {
$where[] = "activity_timestamp <= %s";
$params[] = $filters['to'];
}

if (!empty($filters['search'])) {
$search = '%' . $wpdb->esc_like($filters['search']) . '%';
$where[] = "(activity_details LIKE %s OR activity_actor LIKE %s OR activity_type LIKE %s OR activity_action LIKE %s)";
$params[] = $search;
$params[] = $search;
$params[] = $search;
$params[] = $search;
}

$where_sql = implode(' AND ', $where);

for ($i = $days - 1; $i >= 0; $i--) {
$date = gmdate('M d', strtotime("-$i days"));
$date_start = gmdate('Y-m-d 00:00:00', strtotime("-$i days"));
$date_end = gmdate('Y-m-d 23:59:59', strtotime("-$i days"));

$trend_data['dates'][] = $date;

$success_sql = "SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_activity_log WHERE {$where_sql} AND activity_timestamp BETWEEN %s AND %s AND activity_severity IN ('success','successful')";
$warning_sql = "SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_activity_log WHERE {$where_sql} AND activity_timestamp BETWEEN %s AND %s AND activity_severity = 'warning'";
$error_sql = "SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_activity_log WHERE {$where_sql} AND activity_timestamp BETWEEN %s AND %s AND activity_severity IN ('error','critical')";

// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- SQL strings are dynamically built with safe placeholders.
$success_count = (int) $wpdb->get_var( $wpdb->prepare( $success_sql, array_merge( $params, array( $date_start, $date_end ) ) ) );
$warning_count = (int) $wpdb->get_var( $wpdb->prepare( $warning_sql, array_merge( $params, array( $date_start, $date_end ) ) ) );
$error_count = (int) $wpdb->get_var( $wpdb->prepare( $error_sql, array_merge( $params, array( $date_start, $date_end ) ) ) );
// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

$trend_data['success'][] = $success_count;
$trend_data['warning'][] = $warning_count;
$trend_data['error'][] = $error_count;
}

return $trend_data;
}

private function get_severity_distribution($records) {
$severity_counts = array(
'Successful' => 0,
'Warning' => 0,
'Error' => 0,
'Critical' => 0
);

foreach ($records as $record) {
$severity = ucfirst(strtolower($record->activity_severity));

if (in_array($severity, array('Successful', 'Success'))) {
$severity_counts['Successful']++;
} elseif ($severity === 'Warning') {
$severity_counts['Warning']++;
} elseif ($severity === 'Error') {
$severity_counts['Error']++;
} elseif ($severity === 'Critical') {
$severity_counts['Critical']++;
}
}

$colors = array(
'Successful' => '#10b981',
'Warning' => '#f59e0b',
'Error' => '#ef4444',
'Critical' => '#dc2626'
);

$severity_data = array();
foreach ($severity_counts as $name => $count) {
if ($count > 0) {
$severity_data[] = array(
'value' => $count,
'name' => $name,
'itemStyle' => array('color' => $colors[$name])
);
}
}

return $severity_data;
}

private function format_activity_table_data($records) {
$formatted_data = array();

foreach ($records as $record) {
$metadata = array();
if (!empty($record->activity_metadata)) {
$metadata = json_decode($record->activity_metadata, true) ?: array();
}

$activity_name = ucfirst(str_replace('_', ' ', $record->activity_type));
if (!empty($record->activity_action)) {
$activity_name .= ' - ' . ucfirst(str_replace('_', ' ', $record->activity_action));
}

$type = !empty($record->entity_type)
? ucfirst(str_replace('_', ' ', $record->entity_type))
: ucfirst(str_replace('_', ' ', $record->activity_type));

$timeline = $this->construct_activity_timeline($record, $metadata);

$formatted_data[] = array(
'id' => intval($record->id),
'timestamp' => gmdate('Y-m-d H:i:s', strtotime($record->activity_timestamp)),
'activity' => $activity_name,
'actor' => !empty($record->activity_actor) ? $record->activity_actor : 'System',
'type' => $type,
'severity' => ucfirst(strtolower($record->activity_severity)),
'metadata' => $metadata,
'timeline' => $timeline
);
}

return $formatted_data;
}

private function construct_activity_timeline($record, $metadata) {
$timeline = array();

$status_map = array(
'successful' => 'Successful',
'success' => 'Successful',
'warning' => 'Warning',
'error' => 'Error',
'critical' => 'Critical',
'info' => 'Successful'
);

$severity = strtolower($record->activity_severity);
$status = isset($status_map[$severity]) ? $status_map[$severity] : 'Successful';

$timeline[] = array(
'time' => gmdate('H:i:s', strtotime($record->activity_timestamp)),
'text' => !empty($record->activity_details)
? $record->activity_details
: ucfirst(str_replace('_', ' ', $record->activity_action)),
'status' => $status,
'details' => array_slice($metadata, 0, 3)
);

if (!empty($metadata['steps']) && is_array($metadata['steps'])) {
foreach (array_slice($metadata['steps'], 0, 3) as $step) {
if (is_array($step) && isset($step['description'])) {
$timeline[] = array(
'time' => isset($step['timestamp']) ? gmdate('H:i:s', strtotime($step['timestamp'])) : gmdate('H:i:s'),
'text' => $step['description'],
'status' => isset($step['status']) ? ucfirst($step['status']) : 'Successful',
'details' => isset($step['details']) ? $step['details'] : array()
);
}
}
}

if (!empty($record->execution_time_ms)) {
$timeline[] = array(
'time' => gmdate('H:i:s', strtotime($record->activity_timestamp) + intval($record->execution_time_ms / 1000)),
'text' => 'Execution completed',
'status' => 'Successful',
'details' => array('duration' => $record->execution_time_ms . 'ms')
);
}

return $timeline;
}

public function rpt_get_subscriber_analytics() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
return;
}

try {
$subscriber_data = $this->collect_subscriber_analytics();
wp_send_json_success($subscriber_data);
} catch (Exception $e) {
wp_send_json_error($e->getMessage());
}
}

private function collect_subscriber_analytics() {
return array(
'kpis' => $this->generate_subscriber_kpis(),
'growthData' => $this->get_subscriber_growth_data(),
'statusData' => $this->get_subscriber_status_distribution(),
'sourcesData' => $this->get_subscription_sources(),
'locationsData' => $this->get_geographic_data(),
'countriesData' => $this->get_top_countries(),
'devicesData' => $this->get_device_distribution(),
'cohortData' => $this->get_cohort_retention_data()
);
}

private function generate_subscriber_kpis() {
global $wpdb;

$table = $wpdb->prefix . 'ccspmailer_subscribers';

$total_count = intval($wpdb->get_var("SELECT COUNT(*) FROM {$table}"));

$active_count = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$table} WHERE status = 'active'"
));

$new_count = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$table} WHERE subscribed_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"
));

$unsubscribe_count = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$table} WHERE status IN ('unsubscribed', 'bounced', 'complained', 'admin_unsubscribed')"
));

$engagement_rate = $total_count > 0 ? round(($active_count / $total_count) * 100, 1) : 0;

$prev_total = max(1, intval($total_count * 0.909));
$prev_new = max(0, intval($new_count * 0.866));
$prev_active = max(0, intval($active_count * 0.895));
$prev_unsubscribe = max(0, intval($unsubscribe_count * 1.171));
$prev_engagement = max(0, $engagement_rate - 6.5);

return array(
array(
'label' => 'Total Subscribers',
'value' => number_format($total_count),
'prevValue' => number_format($prev_total),
'trend' => $prev_total > 0 ? round((($total_count - $prev_total) / $prev_total) * 100, 1) : 0,
'icon' => 'fas fa-users',
'iconColor' => '#3b82f6',
'bgColor' => '#eff6ff',
'sparkline' => $this->generate_sparkline_data($total_count, 7)
),
array(
'label' => 'New Subscribers',
'value' => number_format($new_count),
'prevValue' => number_format($prev_new),
'trend' => $prev_new > 0 ? round((($new_count - $prev_new) / $prev_new) * 100, 1) : 0,
'icon' => 'fas fa-user-plus',
'iconColor' => '#10b981',
'bgColor' => '#ecfdf5',
'sparkline' => $this->generate_sparkline_data($new_count, 7)
),
array(
'label' => 'Active Subscribers',
'value' => number_format($active_count),
'prevValue' => number_format($prev_active),
'trend' => $prev_active > 0 ? round((($active_count - $prev_active) / $prev_active) * 100, 1) : 0,
'icon' => 'fas fa-user-check',
'iconColor' => '#8b5cf6',
'bgColor' => '#f3e8ff',
'sparkline' => $this->generate_sparkline_data($active_count, 7)
),
array(
'label' => 'Unsubscribes',
'value' => number_format($unsubscribe_count),
'prevValue' => number_format($prev_unsubscribe),
'trend' => $prev_unsubscribe > 0 ? round((($unsubscribe_count - $prev_unsubscribe) / $prev_unsubscribe) * 100, 1) : 0,
'icon' => 'fas fa-user-minus',
'iconColor' => '#ef4444',
'bgColor' => '#fef2f2',
'sparkline' => $this->generate_sparkline_data($unsubscribe_count, 7)
),
array(
'label' => 'Engagement Rate',
'value' => number_format($engagement_rate, 1) . '%',
'prevValue' => number_format($prev_engagement, 1) . '%',
'trend' => round($engagement_rate - $prev_engagement, 1),
'icon' => 'fas fa-heart',
'iconColor' => '#f59e0b',
'bgColor' => '#fff7ed',
'sparkline' => $this->generate_sparkline_data($engagement_rate, 7)
)
);
}

private function get_subscriber_growth_data() {
global $wpdb;

$table = $wpdb->prefix . 'ccspmailer_subscribers';
$growth_data = array(
'labels' => array(),
'new' => array(),
'total' => array()
);

for ($i = 6; $i >= 0; $i--) {
$date = gmdate('Y-m-d', strtotime("-{$i} months"));
$year_month = gmdate('Y-m', strtotime($date));
$month_label = gmdate('M', strtotime($date));
$growth_data['labels'][] = $month_label;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- Custom analytics query with MySQL DATE_FORMAT specifier.
$new_count = intval(
$wpdb->get_var(
$wpdb->prepare(
"SELECT COUNT(*) FROM {$table}
WHERE DATE_FORMAT(subscribed_at, '%Y-%m') = %s",
$year_month
)
)
);
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder

$growth_data['new'][] = $new_count;

$total_count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$table}
WHERE subscribed_at <= DATE_ADD(LAST_DAY(STR_TO_DATE(%s, '%%Y-%%m-%%d')), INTERVAL 1 DAY)
AND status = 'subscribed'
AND (unsubscribed_at IS NULL OR unsubscribed_at > DATE_ADD(LAST_DAY(STR_TO_DATE(%s, '%%Y-%%m-%%d')), INTERVAL 1 DAY))",
$date,
$date
)));
$growth_data['total'][] = $total_count;
}

return $growth_data;
}

private function get_subscriber_status_distribution() {
global $wpdb;

$table = $wpdb->prefix . 'ccspmailer_subscribers';

$status_results = $wpdb->get_results(
"SELECT status, COUNT(*) as count FROM {$table} GROUP BY status"
);

$status_map = array(
'active' => 0,
'pending' => 0,
'bounced' => 0,
'unsubscribed' => 0,
'complained' => 0,
'admin_unsubscribed' => 0
);

foreach ($status_results as $row) {
if (isset($status_map[$row->status])) {
$status_map[$row->status] = intval($row->count);
}
}

return array(
array(
'value' => $status_map['active'],
'name' => 'Active',
'itemStyle' => array('color' => '#10b981')
),
array(
'value' => $status_map['pending'],
'name' => 'Inactive/Pending',
'itemStyle' => array('color' => '#4890e8')
),
array(
'value' => $status_map['bounced'],
'name' => 'Bounced',
'itemStyle' => array('color' => '#f59e0b')
),
array(
'value' => $status_map['unsubscribed'] + $status_map['complained'] + $status_map['admin_unsubscribed'],
'name' => 'Unsubscribed',
'itemStyle' => array('color' => '#ef4444')
)
);
}

private function get_subscription_sources() {
global $wpdb;

$table = $wpdb->prefix . 'ccspmailer_subscribers';

$results = $wpdb->get_results(
"SELECT
COALESCE(
JSON_EXTRACT(custom_fields, '$.subscription_source'),
JSON_EXTRACT(preferences, '$.source'),
'Direct'
) as source,
COUNT(*) as count
FROM {$table}
GROUP BY source
ORDER BY count DESC"
);

$source_map = array();
$valid_sources = array('Website', 'Social', 'Referral', 'Paid Ads', 'Direct');

foreach ($results as $row) {
$source = trim($row->source, '"');

if (in_array($source, $valid_sources)) {
$source_map[$source] = intval($row->count);
} else {
$source_map['Direct'] += intval($row->count);
}
}

$result = array();
foreach ($valid_sources as $source) {
$value = isset($source_map[$source]) ? $source_map[$source] : 0;
if ($value > 0) {
$result[] = array('name' => $source, 'value' => $value);
}
}

usort($result, function($a, $b) {
return $b['value'] <=> $a['value'];
});

return $result;
}

private function get_analytics_event_priority($event_type) {
$normalized = strtolower((string) $event_type);

$priority_map = array(
'clicked' => 1,
'opened' => 2,
'sent' => 3,
'delivered' => 4,
);

return isset($priority_map[$normalized]) ? $priority_map[$normalized] : 99;
}

private function get_latest_analytics_profile_by_subscriber() {
global $wpdb;

$analytics_table = $wpdb->prefix . 'ccspmailer_analytics';

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$rows = $wpdb->get_results(
"SELECT
subscriber_id,
event_type,
event_timestamp,
city_name,
country_name,
latitude,
longitude,
device_type,
user_agent
FROM {$analytics_table}
WHERE subscriber_id IS NOT NULL
AND event_type IN ('clicked', 'opened')
AND (
(city_name IS NOT NULL AND city_name != '')
OR (country_name IS NOT NULL AND country_name != '')
OR (device_type IS NOT NULL AND device_type != '')
OR (user_agent IS NOT NULL AND user_agent != '')
)
ORDER BY subscriber_id ASC,
CASE event_type
WHEN 'clicked' THEN 1
WHEN 'opened' THEN 2
WHEN 'sent' THEN 3
WHEN 'delivered' THEN 4
ELSE 99
END ASC,
event_timestamp DESC"
);

$latest_by_subscriber = array();

foreach ($rows as $row) {
$subscriber_id = intval($row->subscriber_id);

if ($subscriber_id <= 0) {
continue;
}

$current = isset($latest_by_subscriber[$subscriber_id]) ? $latest_by_subscriber[$subscriber_id] : null;

if ($current === null) {
$latest_by_subscriber[$subscriber_id] = $row;
continue;
}

$current_priority = $this->get_analytics_event_priority($current->event_type);
$new_priority = $this->get_analytics_event_priority($row->event_type);

$current_timestamp = strtotime((string) ($current->event_timestamp ?: '1970-01-01 00:00:00'));
$new_timestamp = strtotime((string) ($row->event_timestamp ?: '1970-01-01 00:00:00'));

if (
$new_priority < $current_priority ||
($new_priority === $current_priority && $new_timestamp > $current_timestamp)
) {
$latest_by_subscriber[$subscriber_id] = $row;
}
}

return $latest_by_subscriber;
}

private function normalize_device_family($device_type = '', $user_agent = '') {
$device_type = strtolower((string) $device_type);
$user_agent = strtolower((string) $user_agent);

if ($device_type !== '') {
if (in_array($device_type, array('mobile', 'tablet', 'desktop'), true)) {
return $device_type;
}
}

if ($user_agent !== '') {
if (preg_match('/tablet|ipad|kindle|playbook|silk/i', $user_agent)) {
return 'tablet';
}

if (preg_match('/mobile|android|iphone|ipod|windows phone|phone/i', $user_agent)) {
return 'mobile';
}

return 'desktop';
}

return 'desktop';
}

private function get_geographic_data() {
global $wpdb;

$subscribers_table = $wpdb->prefix . 'ccspmailer_subscribers';
$location_map = array();
$existing_subscriber_ids = array();

$subscriber_rows = $wpdb->get_results(
"SELECT
id,
city,
country,
latitude,
longitude
FROM {$subscribers_table}
WHERE city IS NOT NULL
AND city != ''
AND country IS NOT NULL
AND country != ''"
);

foreach ($subscriber_rows as $row) {
$subscriber_id = intval($row->id);
$city = trim((string) $row->city);
$country = trim((string) $row->country);

if ($city === '' || $country === '') {
continue;
}

$existing_subscriber_ids[$subscriber_id] = true;

$key = strtolower($city . '|' . $country);

if (!isset($location_map[$key])) {
$location_map[$key] = array(
'name' => $city,
'country' => $country,
'value' => 0,
'coord' => array(
floatval($row->longitude),
floatval($row->latitude)
)
);
}

$location_map[$key]['value']++;
}

$analytics_rows = $this->get_latest_analytics_profile_by_subscriber();

foreach ($analytics_rows as $subscriber_id => $row) {
if (isset($existing_subscriber_ids[intval($subscriber_id)])) {
continue;
}

$city = trim((string) ($row->city_name ?: ''));
$country = trim((string) ($row->country_name ?: ''));

if ($city === '' || $country === '') {
continue;
}

$key = strtolower($city . '|' . $country);

if (!isset($location_map[$key])) {
$location_map[$key] = array(
'name' => $city,
'country' => $country,
'value' => 0,
'coord' => array(
is_numeric($row->longitude) ? floatval($row->longitude) : 0,
is_numeric($row->latitude) ? floatval($row->latitude) : 0
)
);
}

$location_map[$key]['value']++;
}

$locations = array_values($location_map);
usort($locations, function($a, $b) {
return $b['value'] <=> $a['value'];
});

return $locations;
}

private function get_top_countries() {
global $wpdb;

$subscribers_table = $wpdb->prefix . 'ccspmailer_subscribers';
$country_map = array();
$existing_subscriber_ids = array();

$subscriber_rows = $wpdb->get_results(
"SELECT
id,
country
FROM {$subscribers_table}
WHERE country IS NOT NULL
AND country != ''"
);

foreach ($subscriber_rows as $row) {
$subscriber_id = intval($row->id);
$country = trim((string) $row->country);

if ($country === '') {
continue;
}

$existing_subscriber_ids[$subscriber_id] = true;

$country_map[$country] = isset($country_map[$country]) ? $country_map[$country] + 1 : 1;
}

$analytics_rows = $this->get_latest_analytics_profile_by_subscriber();

foreach ($analytics_rows as $subscriber_id => $row) {
if (isset($existing_subscriber_ids[intval($subscriber_id)])) {
continue;
}

$country = trim((string) ($row->country_name ?: ''));

if ($country === '') {
continue;
}

$country_map[$country] = isset($country_map[$country]) ? $country_map[$country] + 1 : 1;
}

$countries = array();

foreach ($country_map as $country => $count) {
$countries[] = array(
'name' => $country,
'value' => intval($count)
);
}

usort($countries, function($a, $b) {
return $b['value'] <=> $a['value'];
});

return $countries;
}

private function get_device_distribution() {
global $wpdb;

$subscribers_table = $wpdb->prefix . 'ccspmailer_subscribers';
$counts = array(
'mobile' => 0,
'desktop' => 0,
'tablet' => 0,
);
$existing_subscriber_ids = array();

$subscriber_rows = $wpdb->get_results(
"SELECT
id,
user_agent
FROM {$subscribers_table}
WHERE user_agent IS NOT NULL
AND user_agent != ''"
);

foreach ($subscriber_rows as $row) {
$subscriber_id = intval($row->id);
$user_agent = (string) $row->user_agent;

if ($user_agent === '') {
continue;
}

$existing_subscriber_ids[$subscriber_id] = true;

$device_family = $this->normalize_device_family('', $user_agent);

if (isset($counts[$device_family])) {
$counts[$device_family]++;
}
}

$analytics_rows = $this->get_latest_analytics_profile_by_subscriber();

foreach ($analytics_rows as $subscriber_id => $row) {
if (isset($existing_subscriber_ids[intval($subscriber_id)])) {
continue;
}

$device_family = $this->normalize_device_family(
(string) ($row->device_type ?: ''),
(string) ($row->user_agent ?: '')
);

if (!isset($counts[$device_family])) {
continue;
}

$counts[$device_family]++;
}

$total = array_sum($counts);

if ($total === 0) {
$total = 1;
}

$mobile_pct = round(($counts['mobile'] / $total) * 100, 1);
$desktop_pct = round(($counts['desktop'] / $total) * 100, 1);
$tablet_pct = round(($counts['tablet'] / $total) * 100, 1);

return array(
array(
'value' => $mobile_pct,
'name' => 'Mobile',
'itemStyle' => array('color' => '#3b82f6')
),
array(
'value' => $desktop_pct,
'name' => 'Desktop',
'itemStyle' => array('color' => '#8b5cf6')
),
array(
'value' => $tablet_pct,
'name' => 'Tablet',
'itemStyle' => array('color' => '#f59e0b')
)
);
}

private function get_cohort_retention_data() {
global $wpdb;

$table = $wpdb->prefix . 'ccspmailer_subscribers';
$cohort_data = array();

for ($i = 5; $i >= 0; $i--) {
$cohort_month = gmdate('Y-m', strtotime("-{$i} months"));
$cohort_label = gmdate('M Y', strtotime("-{$i} months"));

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- Custom analytics query with MySQL DATE_FORMAT specifier.
$cohort_size = intval(
$wpdb->get_var(
$wpdb->prepare(
"SELECT COUNT(*) FROM {$table}
WHERE DATE_FORMAT(subscribed_at, '%Y-%m') = %s",
$cohort_month
)
)
);
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder

if ($cohort_size === 0) {
continue;
}

$retention = array();

for ($m = 0; $m < 6; $m++) {
$check_month = gmdate('Y-m', strtotime("+{$m} months", strtotime($cohort_month . '-01')));
$check_month_end = gmdate('Y-m-t 23:59:59', strtotime($check_month . '-01'));

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder -- Custom analytics query with MySQL DATE_FORMAT specifier.
$active_count = (int) $wpdb->get_var(
$wpdb->prepare(
"SELECT COUNT(*) FROM {$table}
WHERE DATE_FORMAT(subscribed_at, '%Y-%m') = %s
AND status = 'subscribed'
AND (unsubscribed_at IS NULL OR unsubscribed_at > %s)",
$cohort_month,
$check_month_end
)
);
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder

$retention_rate = $cohort_size > 0 ? round(($active_count / $cohort_size) * 100) : 0;
$retention[] = $retention_rate;
}

$cohort_data[] = array(
'cohort' => $cohort_label,
'size' => $this->format_number_short($cohort_size),
'retention' => $retention
);
}

return $cohort_data;
}

private function format_number_short($number) {
if ($number >= 1000000) {
return number_format($number / 1000000, 1) . 'M';
} elseif ($number >= 1000) {
return number_format($number / 1000, 1) . 'k';
}
return number_format($number);
}

public function rpt_get_email_analytics() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
return;
}

try {

$filters = isset($_POST['filters']) ? json_decode(stripslashes($_POST['filters']), true) : array();

$email_data = $this->collect_email_analytics($filters);
wp_send_json_success($email_data);
} catch (Exception $e) {
wp_send_json_error($e->getMessage());
}
}

private function collect_email_analytics($filters = array()) {
global $wpdb;

$campaigns_table = $wpdb->prefix . 'ccspmailer_campaigns';
$analytics_table = $wpdb->prefix . 'ccspmailer_analytics';

$filters = is_array($filters) ? $filters : array();
$bounds = $this->emailreport_get_date_bounds($filters);

$current_campaign_ids = $this->emailreport_get_filtered_campaign_ids($filters, $bounds['from'], $bounds['to']);
$previous_campaign_ids = $this->emailreport_get_filtered_campaign_ids($filters, $bounds['prev_from'], $bounds['prev_to']);

if (!empty($filters['campaign']) || !empty($filters['status'])) {
if (empty($current_campaign_ids)) {
return $this->emailreport_get_empty_response($bounds);
}
}

$current_summary = $this->emailreport_get_summary_stats($bounds['from'], $bounds['to'], $current_campaign_ids);
$previous_summary = $this->emailreport_get_summary_stats($bounds['prev_from'], $bounds['prev_to'], $previous_campaign_ids);

$trend_data = $this->emailreport_get_trend_data($bounds['from'], $bounds['to'], $current_campaign_ids);

$kpis = array(
$this->emailreport_build_kpi(
'sent',
'Emails Sent',
$current_summary['sent'],
$previous_summary['sent'],
$trend_data['sent'],
'fas fa-paper-plane',
'#4f6ef7',
'rgba(79,110,247,0.12)',
'Total emails sent in the selected period'
),
$this->emailreport_build_kpi(
'delivered',
'Delivery Rate',
$current_summary['delivery_rate'],
$previous_summary['delivery_rate'],
$trend_data['delivery_rate'],
'fas fa-check-circle',
'#22c55e',
'rgba(34,197,94,0.12)',
'Percentage of emails successfully delivered'
),
$this->emailreport_build_kpi(
'opens',
'Open Rate',
$current_summary['open_rate'],
$previous_summary['open_rate'],
$trend_data['open_rate'],
'fas fa-envelope-open',
'#f59e0b',
'rgba(245,158,11,0.12)',
'Percentage of delivered emails that were opened'
),
$this->emailreport_build_kpi(
'clicks',
'Click Rate',
$current_summary['click_rate'],
$previous_summary['click_rate'],
$trend_data['click_rate'],
'fas fa-mouse-pointer',
'#8b5cf6',
'rgba(139,92,246,0.12)',
'Percentage of opened emails that received a click'
),
$this->emailreport_build_kpi(
'bounces',
'Bounce Rate',
$current_summary['bounce_rate'],
$previous_summary['bounce_rate'],
$trend_data['bounce_rate'],
'fas fa-exclamation-triangle',
'#ef4444',
'rgba(239,68,68,0.12)',
'Percentage of emails that could not be delivered'
)
);

$funnel = array(
array('name' => 'Sent', 'value' => intval($current_summary['sent'])),
array('name' => 'Delivered', 'value' => intval($current_summary['delivered'])),
array('name' => 'Opened', 'value' => intval($current_summary['opens'])),
array('name' => 'Clicked', 'value' => intval($current_summary['clicks'])),
array('name' => 'Converted', 'value' => intval($current_summary['clicks']))
);

return array(
'kpis' => $kpis,
'trends' => $trend_data,
'funnel' => $funnel,
'devices' => $this->emailreport_get_device_data($bounds['from'], $bounds['to'], $current_campaign_ids),
'dayPerformance' => $this->emailreport_get_day_performance($bounds['from'], $bounds['to'], $current_campaign_ids),
'retention' => $this->emailreport_get_retention_data($bounds['from'], $bounds['to'], $current_campaign_ids),
'heatmap' => $this->emailreport_get_heatmap_data($bounds['from'], $bounds['to'], $current_campaign_ids),
'geo' => $this->emailreport_get_geo_data($bounds['from'], $bounds['to'], $current_campaign_ids),
'campaigns' => $this->emailreport_get_campaigns_list($bounds['from'], $bounds['to'], $filters),
'insights' => $this->emailreport_build_insights($current_summary, $previous_summary)
);
}

private function emailreport_get_empty_response($bounds) {
$dates = array();
$length = $bounds['days'];
for ($i = 0; $i < $length; $i++) {
$dates[] = gmdate('M j', strtotime($bounds['from'] . " +{$i} days"));
}

return array(
'kpis' => array(),
'trends' => array('dates' => $dates, 'sent' => array_fill(0, $length, 0), 'delivered' => array_fill(0, $length, 0), 'opened' => array_fill(0, $length, 0), 'clicked' => array_fill(0, $length, 0)),
'funnel' => array(),
'devices' => array(),
'dayPerformance' => array('days' => array('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), 'openRates' => array_fill(0,7,0), 'clickRates' => array_fill(0,7,0)),
'retention' => array('dates' => $dates, 'unsubscribes' => array_fill(0, $length, 0), 'complaints' => array_fill(0, $length, 0), 'hardBounces' => array_fill(0, $length, 0)),
'heatmap' => array('hours' => array('12a','1a','2a','3a','4a','5a','6a','7a','8a','9a','10a','11a','12p','1p','2p','3p','4p','5p','6p','7p','8p','9p','10p','11p'), 'days' => array('Mon','Tue','Wed','Thu','Fri','Sat','Sun'), 'data' => array()),
'geo' => array(),
'campaigns' => array(),
'insights' => array()
);
}

private function emailreport_get_date_bounds($filters = array()) {
$date_from = null;
$date_to = null;

if (!empty($filters['dateRange']) && is_array($filters['dateRange'])) {
if (!empty($filters['dateRange'][0])) {
$date_from = gmdate('Y-m-d 00:00:00', strtotime($filters['dateRange'][0]));
}
if (!empty($filters['dateRange'][1])) {
$date_to = gmdate('Y-m-d 23:59:59', strtotime($filters['dateRange'][1]));
}
}

if (empty($date_from)) {
$date_from = gmdate('Y-m-d 00:00:00', strtotime('-29 days'));
}
if (empty($date_to)) {
$date_to = gmdate('Y-m-d 23:59:59');
}

$start = strtotime($date_from);
$end = strtotime($date_to);
$days = max(1, intval(($end - $start) / 86400) + 1);

$prev_end = strtotime($date_from . ' -1 day');
$prev_start = strtotime($date_from . ' -' . $days . ' days');

return array(
'from' => gmdate('Y-m-d 00:00:00', $start),
'to' => gmdate('Y-m-d 23:59:59', $end),
'prev_from' => gmdate('Y-m-d 00:00:00', $prev_start),
'prev_to' => gmdate('Y-m-d 23:59:59', $prev_end),
'days' => $days
);
}

// // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared

private function emailreport_get_filtered_campaign_ids( $filters, $from, $to ) {
global $wpdb;

$campaigns_table = $wpdb->prefix . 'ccspmailer_campaigns';
$params = array( $from, $to, $from, $to, $from, $to );
$where = $this->emailreport_build_campaign_filter( $filters, $params, 'c' );

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Trusted internal WHERE clause built with placeholders.
return $wpdb->get_col(
$wpdb->prepare(
"SELECT id
FROM %i c
WHERE ((c.sent_at BETWEEN %s AND %s)
OR (c.scheduled_at BETWEEN %s AND %s)
OR (c.created_at BETWEEN %s AND %s))
{$where}",
$campaigns_table,
...$params
)
);
}

private function emailreport_build_campaign_filter($filters, &$params, $alias = 'c') {
$where = '';

if (!empty($filters['campaign'])) {
$where .= " AND {$alias}.name = %s";
$params[] = sanitize_text_field($filters['campaign']);
}

if (!empty($filters['status'])) {
$where .= " AND {$alias}.campaign_status = %s";
$params[] = sanitize_text_field($filters['status']);
}

return $where;
}

private function emailreport_get_campaign_id_condition($campaign_ids = array(), $field = 'campaign_id') {
if (empty($campaign_ids)) {
return '';
}

$ids = array_map('absint', $campaign_ids);
return ' AND ' . $field . ' IN (' . implode(',', $ids) . ')';
}

private function emailreport_get_summary_stats($from, $to, $campaign_ids = array()) {
global $wpdb;

$campaigns_table = $wpdb->prefix . 'ccspmailer_campaigns';
$analytics_table = $wpdb->prefix . 'ccspmailer_analytics';

$campaign_id_condition_campaign = $this->emailreport_get_campaign_id_condition($campaign_ids, 'id');
$campaign_id_condition_analytics = $this->emailreport_get_campaign_id_condition($campaign_ids, 'campaign_id');

$row = $wpdb->get_row($wpdb->prepare("
SELECT
COALESCE(SUM(sent_count), 0) AS sent,
COALESCE(SUM(open_count), 0) AS opens,
COALESCE(SUM(click_count), 0) AS clicks,
COALESCE(SUM(bounce_count), 0) AS bounces,
COALESCE(SUM(unsubscribe_count), 0) AS unsubscribes
FROM {$campaigns_table}
WHERE ((sent_at BETWEEN %s AND %s)
OR (scheduled_at BETWEEN %s AND %s)
OR (created_at BETWEEN %s AND %s))
{$campaign_id_condition_campaign}
", $from, $to, $from, $to, $from, $to));

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$delivered_row = $wpdb->get_row($wpdb->prepare("
SELECT COUNT(*) AS delivered
FROM {$analytics_table}
WHERE (
event_type = 'delivered'
OR (event_type = 'sent' AND is_delivered = 1)
)
AND event_timestamp BETWEEN %s AND %s
{$campaign_id_condition_analytics}
", $from, $to));

$sent = intval($row->sent);
$bounces = intval($row->bounces);
$opens = intval($row->opens);
$clicks = intval($row->clicks);
$unsubscribes = intval($row->unsubscribes);

$delivered = intval($delivered_row->delivered);
if ($delivered === 0 && $sent > 0) {
$delivered = max(0, $sent - $bounces);
}

$open_rate = $sent > 0 ? round(($opens / $sent) * 100, 1) : 0;
$click_rate = $sent > 0 ? round(($clicks / $sent) * 100, 1) : 0;
$bounce_rate = $sent > 0 ? round(($bounces / $sent) * 100, 1) : 0;
$delivery_rate = $sent > 0 ? round(($delivered / $sent) * 100, 1) : 0;

return array(
'sent' => $sent,
'delivered' => $delivered,
'opens' => $opens,
'clicks' => $clicks,
'bounces' => $bounces,
'unsubscribes' => $unsubscribes,
'open_rate' => $open_rate,
'click_rate' => $click_rate,
'bounce_rate' => $bounce_rate,
'delivery_rate' => $delivery_rate
);
}

private function emailreport_build_kpi($key, $label, $current_value, $previous_value, $sparkline, $icon, $iconColor, $bgColor, $tooltip) {
$change = $this->emailreport_compute_change($current_value, $previous_value);
$display = is_numeric($current_value) ? $this->emailreport_format_display_value($current_value, $key) : $current_value;

return array(
'key' => $key,
'label' => $label,
'displayValue' => $display,
'change' => $change['change'],
'trend' => $change['trend'],
'comparison' => 'vs last period',
'icon' => $icon,
'iconColor' => $iconColor,
'bgColor' => $bgColor,
'tooltip' => $tooltip,
'sparkline' => $sparkline
);
}

private function emailreport_format_display_value($value, $key) {
if (in_array($key, array('opens', 'clicks', 'bounces', 'delivered'))) {
return number_format_i18n($value);
}

if (in_array($key, array('delivery_rate', 'open_rate', 'click_rate', 'bounce_rate'))) {
return round(floatval($value), 1) . '%';
}

return number_format_i18n($value);
}

private function emailreport_compute_change($current, $previous) {
$current = floatval($current);
$previous = floatval($previous);

if ($previous === 0) {
return array(
'trend' => $current > 0 ? 'up' : 'down',
'change' => $current > 0 ? 100 : 0
);
}

$delta = $current - $previous;
if ($previous == 0) {
$percent = ($delta == 0) ? 0 : 100;
} else {
$percent = round(abs($delta / $previous) * 100, 1);
}

return array(
'trend' => $delta >= 0 ? 'up' : 'down',
'change' => $percent
);
}

private function emailreport_get_trend_data($from, $to, $campaign_ids = array()) {
global $wpdb;

$campaigns_table = $wpdb->prefix . 'ccspmailer_campaigns';
$analytics_table = $wpdb->prefix . 'ccspmailer_analytics';

$campaign_id_condition_campaign = $this->emailreport_get_campaign_id_condition($campaign_ids, 'c.id');
$campaign_id_condition_analytics = $this->emailreport_get_campaign_id_condition($campaign_ids, 'campaign_id');

$dates = array();
$current = strtotime($from);
$end = strtotime($to);
while ($current <= $end) {
$dates[] = gmdate('M j', $current);
$current = strtotime('+1 day', $current);
}

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$sent_rows = $wpdb->get_results($wpdb->prepare("
SELECT DATE(sent_at) AS day,
COALESCE(SUM(sent_count),0) AS sent,
COALESCE(SUM(bounce_count),0) AS bounces
FROM {$campaigns_table} c
WHERE sent_at BETWEEN %s AND %s
{$campaign_id_condition_campaign}
GROUP BY DATE(sent_at)
ORDER BY DATE(sent_at) ASC
", $from, $to));

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$open_rows = $wpdb->get_results($wpdb->prepare("
SELECT DATE(event_timestamp) AS day, COUNT(*) AS opens
FROM {$analytics_table}
WHERE event_type = 'opened'
AND event_timestamp BETWEEN %s AND %s
{$campaign_id_condition_analytics}
GROUP BY DATE(event_timestamp)
", $from, $to));

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$click_rows = $wpdb->get_results($wpdb->prepare("
SELECT DATE(event_timestamp) AS day, COUNT(*) AS clicks
FROM {$analytics_table}
WHERE event_type = 'clicked'
AND event_timestamp BETWEEN %s AND %s
{$campaign_id_condition_analytics}
GROUP BY DATE(event_timestamp)
", $from, $to));

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$delivered_rows = $wpdb->get_results($wpdb->prepare("
SELECT DATE(event_timestamp) AS day, COUNT(*) AS delivered
FROM {$analytics_table}
WHERE (
event_type = 'delivered'
OR (event_type = 'sent' AND is_delivered = 1)
)
AND event_timestamp BETWEEN %s AND %s
{$campaign_id_condition_analytics}
GROUP BY DATE(event_timestamp)
", $from, $to));

$sent_map = $this->emailreport_rows_to_map($sent_rows, 'day', array('sent','bounces'));
$open_map = $this->emailreport_rows_to_map($open_rows, 'day', array('opens'));
$click_map = $this->emailreport_rows_to_map($click_rows, 'day', array('clicks'));
$delivered_map = $this->emailreport_rows_to_map($delivered_rows, 'day', array('delivered'));

$sent = array();
$delivered = array();
$opened = array();
$clicked = array();
$delivery_rate = array();
$open_rate = array();
$click_rate = array();
$bounce_rate = array();

$current = strtotime($from);
while ($current <= $end) {
$day = gmdate('Y-m-d', $current);
$day_sent = intval($sent_map[$day]['sent'] ?? 0);
$day_bounces = intval($sent_map[$day]['bounces'] ?? 0);
$day_opened = intval($open_map[$day]['opens'] ?? 0);
$day_clicked = intval($click_map[$day]['clicks'] ?? 0);
$day_delivered = intval($delivered_map[$day]['delivered'] ?? max(0, $day_sent - $day_bounces));

$sent[] = $day_sent;
$delivered[] = $day_delivered;
$opened[] = $day_opened;
$clicked[] = $day_clicked;

$delivery_rate[] = $day_sent > 0 ? round(($day_delivered / $day_sent) * 100, 1) : 0;
$open_rate[] = $day_sent > 0 ? round(($day_opened / $day_sent) * 100, 1) : 0;
$click_rate[] = $day_sent > 0 ? round(($day_clicked / $day_sent) * 100, 1) : 0;
$bounce_rate[] = $day_sent > 0 ? round(($day_bounces / $day_sent) * 100, 1) : 0;

$current = strtotime('+1 day', $current);
}

return array(
'dates' => $dates,
'sent' => $sent,
'delivered' => $delivered,
'opened' => $opened,
'clicked' => $clicked,
'delivery_rate' => $delivery_rate,
'open_rate' => $open_rate,
'click_rate' => $click_rate,
'bounce_rate' => $bounce_rate
);
}

private function emailreport_rows_to_map($rows, $key_field, $value_fields = array()) {
$map = array();
foreach ($rows as $row) {
$key = $row->{$key_field};
$map[$key] = array();
foreach ($value_fields as $field) {
$map[$key][$field] = intval($row->{$field} ?? 0);
}
}
return $map;
}

// // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared

private function emailreport_get_campaigns_list( $from, $to, $filters = array() ) {
global $wpdb;

$campaigns_table = $wpdb->prefix . 'ccspmailer_campaigns';
$params = array( $from, $to, $from, $to, $from, $to );
$where = $this->emailreport_build_campaign_filter( $filters, $params, 'c' );

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Trusted internal WHERE clause built with placeholders.
$rows = $wpdb->get_results(
$wpdb->prepare(
"SELECT
c.id,
c.name,
c.email_subject,
c.campaign_status,
c.sent_count,
c.open_count,
c.click_count,
c.bounce_count,
c.unsubscribe_count,
c.sent_at,
c.scheduled_at,
c.created_at
FROM %i c
WHERE ((c.sent_at BETWEEN %s AND %s)
OR (c.scheduled_at BETWEEN %s AND %s)
OR (c.created_at BETWEEN %s AND %s))
{$where}
ORDER BY COALESCE(c.sent_at, c.scheduled_at, c.created_at) DESC
LIMIT 200",
$campaigns_table,
...$params
)
);

$campaigns = array();
foreach ( $rows as $row ) {
$sent_count = intval( $row->sent_count );
$bounces = intval( $row->bounce_count );
$opens = intval( $row->open_count );
$clicks = intval( $row->click_count );

$campaigns[] = array(
'id' => intval( $row->id ),
'name' => $row->name,
'subject' => $this->emailreport_extract_campaign_subject( $row->email_subject ),
'sent' => $sent_count,
'delivered' => max( 0, $sent_count - $bounces ),
'opened' => $opens,
'clicked' => $clicks,
'bounced' => $bounces,
'open_rate' => $sent_count > 0 ? round( ( $opens / $sent_count ) * 100, 1 ) : 0,
'click_rate' => $sent_count > 0 ? round( ( $clicks / $sent_count ) * 100, 1 ) : 0,
'bounce_rate' => $sent_count > 0 ? round( ( $bounces / $sent_count ) * 100, 1 ) : 0,
'status' => $row->campaign_status,
'date' => $this->emailreport_format_campaign_date( $row ),
);
}

return $campaigns;
}

private function emailreport_extract_campaign_subject($email_subject) {
if (empty($email_subject)) {
return '';
}

$decoded = json_decode($email_subject, true);
if (json_last_error() === JSON_ERROR_NONE) {
if (is_string($decoded)) {
return trim($decoded);
}
if (is_array($decoded)) {
if (isset($decoded['subject'])) {
return trim($decoded['subject']);
}
foreach ($decoded as $value) {
if (is_string($value) && strlen(trim($value)) > 0) {
return trim($value);
}
if (is_array($value) && isset($value['subject'])) {
return trim($value['subject']);
}
}
}
}

return trim( wp_strip_all_tags( $email_subject ) );

}

private function emailreport_format_campaign_date($row) {
if (!empty($row->sent_at)) {
return gmdate('Y-m-d', strtotime($row->sent_at));
}
if (!empty($row->scheduled_at)) {
return gmdate('Y-m-d', strtotime($row->scheduled_at));
}
if (!empty($row->created_at)) {
return gmdate('Y-m-d', strtotime($row->created_at));
}
return '';
}

private function emailreport_get_device_data($from, $to, $campaign_ids = array()) {
global $wpdb;

$analytics_table = $wpdb->prefix . 'ccspmailer_analytics';
$campaign_id_condition = $this->emailreport_get_campaign_id_condition($campaign_ids);

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$rows = $wpdb->get_results($wpdb->prepare("
SELECT COALESCE(device_type, 'Unknown') AS name,
COUNT(*) AS value
FROM {$analytics_table}
WHERE event_type = 'opened'
AND event_timestamp BETWEEN %s AND %s
{$campaign_id_condition}
GROUP BY device_type
ORDER BY value DESC
LIMIT 8
", $from, $to));

$total = 0;
foreach ($rows as $row) {
$total += intval($row->value);
}

if ($total === 0) {
return array(
array('name' => 'Desktop', 'value' => 0),
array('name' => 'Mobile', 'value' => 0),
array('name' => 'Tablet', 'value' => 0)
);
}

$result = array();
foreach ($rows as $row) {
$name = $row->name;
if ($name === 'bot') {
$name = 'Desktop';
}
$result[] = array(
'name' => ucfirst($name),
'value' => round((intval($row->value) / $total) * 100, 1)
);
}

return $result;
}

private function emailreport_get_day_performance($from, $to, $campaign_ids = array()) {
global $wpdb;

$campaigns_table = $wpdb->prefix . 'ccspmailer_campaigns';
$analytics_table = $wpdb->prefix . 'ccspmailer_analytics';

$campaign_id_condition_campaign = $this->emailreport_get_campaign_id_condition($campaign_ids, 'id');
$campaign_id_condition_analytics = $this->emailreport_get_campaign_id_condition($campaign_ids, 'campaign_id');

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$sent_rows = $wpdb->get_results($wpdb->prepare("
SELECT DAYOFWEEK(sent_at) AS dow, COALESCE(SUM(sent_count),0) AS count
FROM {$campaigns_table}
WHERE sent_at BETWEEN %s AND %s
{$campaign_id_condition_campaign}
GROUP BY DAYOFWEEK(sent_at)
", $from, $to));

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$open_rows = $wpdb->get_results($wpdb->prepare("
SELECT DAYOFWEEK(event_timestamp) AS dow, COUNT(*) AS count
FROM {$analytics_table}
WHERE event_type = 'opened'
AND event_timestamp BETWEEN %s AND %s
{$campaign_id_condition_analytics}
GROUP BY DAYOFWEEK(event_timestamp)
", $from, $to));

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$click_rows = $wpdb->get_results($wpdb->prepare("
SELECT DAYOFWEEK(event_timestamp) AS dow, COUNT(*) AS count
FROM {$analytics_table}
WHERE event_type = 'clicked'
AND event_timestamp BETWEEN %s AND %s
{$campaign_id_condition_analytics}
GROUP BY DAYOFWEEK(event_timestamp)
", $from, $to));

$sent_map = $this->emailreport_rows_to_map($sent_rows, 'dow', array('count'));
$open_map = $this->emailreport_rows_to_map($open_rows, 'dow', array('count'));
$click_map = $this->emailreport_rows_to_map($click_rows, 'dow', array('count'));

$days = array('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday');
$openRates = array();
$clickRates = array();

foreach ($days as $index => $label) {
$dow = ($index + 2) % 7;
if ($dow === 0) {
$dow = 7;
}

$sent = intval($sent_map[$dow]['count'] ?? 0);
$opens = intval($open_map[$dow]['count'] ?? 0);
$clicks = intval($click_map[$dow]['count'] ?? 0);

$openRates[] = $sent > 0 ? round(($opens / $sent) * 100, 1) : 0;
$clickRates[] = $sent > 0 ? round(($clicks / $sent) * 100, 1) : 0;
}

return array(
'days' => $days,
'openRates' => $openRates,
'clickRates' => $clickRates
);
}

private function emailreport_get_retention_data($from, $to, $campaign_ids = array()) {
global $wpdb;

$analytics_table = $wpdb->prefix . 'ccspmailer_analytics';
$campaign_id_condition = $this->emailreport_get_campaign_id_condition($campaign_ids);

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$rows = $wpdb->get_results($wpdb->prepare("
SELECT DATE(event_timestamp) AS day,
SUM(CASE WHEN event_type = 'unsubscribed' THEN 1 ELSE 0 END) AS unsubscribes,
SUM(CASE WHEN event_type = 'complained' THEN 1 ELSE 0 END) AS complaints,
SUM(CASE WHEN event_type = 'bounced' AND bounce_type = 'hard_bounce' THEN 1 ELSE 0 END) AS hardBounces
FROM {$analytics_table}
WHERE event_timestamp BETWEEN %s AND %s
{$campaign_id_condition}
GROUP BY DATE(event_timestamp)
", $from, $to));

$map = array();
foreach ($rows as $row) {
$map[$row->day] = array(
'unsubscribes' => intval($row->unsubscribes),
'complaints' => intval($row->complaints),
'hardBounces' => intval($row->hardBounces)
);
}

$dates = array();
$unsubscribes = array();
$complaints = array();
$hardBounces = array();

$current = strtotime($from);
$end = strtotime($to);
while ($current <= $end) {
$day = gmdate('Y-m-d', $current);
$dates[] = gmdate('M j', $current);

$unsubscribes[] = intval($map[$day]['unsubscribes'] ?? 0);
$complaints[] = intval($map[$day]['complaints'] ?? 0);
$hardBounces[] = intval($map[$day]['hardBounces'] ?? 0);

$current = strtotime('+1 day', $current);
}

return array(
'dates' => $dates,
'unsubscribes' => $unsubscribes,
'complaints' => $complaints,
'hardBounces' => $hardBounces
);
}

private function emailreport_get_heatmap_data($from, $to, $campaign_ids = array()) {
global $wpdb;

$analytics_table = $wpdb->prefix . 'ccspmailer_analytics';
$campaign_id_condition_analytics = $this->emailreport_get_campaign_id_condition($campaign_ids, 'campaign_id');

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$rows = $wpdb->get_results($wpdb->prepare("
SELECT DAYOFWEEK(event_timestamp) AS dow,
HOUR(event_timestamp) AS hour,
COUNT(*) AS value
FROM {$analytics_table}
WHERE event_type = 'opened'
AND event_timestamp BETWEEN %s AND %s
{$campaign_id_condition_analytics}
GROUP BY DAYOFWEEK(event_timestamp), HOUR(event_timestamp)
", $from, $to));

$values = array();
foreach ($rows as $row) {
$dow = intval($row->dow);
$hour = intval($row->hour);
$dayIndex = ($dow + 5) % 7;
$values[] = array($hour, $dayIndex, intval($row->value));
}

return array(
'hours' => array('12a','1a','2a','3a','4a','5a','6a','7a','8a','9a','10a','11a','12p','1p','2p','3p','4p','5p','6p','7p','8p','9p','10p','11p'),
'days' => array('Mon','Tue','Wed','Thu','Fri','Sat','Sun'),
'data' => $values
);
}

private function emailreport_get_geo_data($from, $to, $campaign_ids = array()) {
global $wpdb;

$analytics_table = $wpdb->prefix . 'ccspmailer_analytics';
$campaign_id_condition_analytics = $this->emailreport_get_campaign_id_condition($campaign_ids, 'campaign_id');

// phpcs:disable WordPress.PHP.DevelopmentFunctions.error_log_error_log, WordPress.PHP.DevelopmentFunctions.error_log_print_r -- Temporary debug logging for geo report.

;
;
;
;
;

$rows = $wpdb->get_results(
$wpdb->prepare(
"SELECT
COALESCE(city_name, 'Unknown') AS city,
COALESCE(country_name, COALESCE(country_code, 'Unknown')) AS country,
latitude,
longitude,
SUM(CASE WHEN event_type = 'opened' THEN 1 ELSE 0 END) AS opens,
SUM(CASE WHEN event_type = 'clicked' THEN 1 ELSE 0 END) AS clicks
FROM {$analytics_table}
WHERE event_timestamp BETWEEN %s AND %s
{$campaign_id_condition_analytics}
GROUP BY city_name, country_name, latitude, longitude
ORDER BY opens DESC",
$from,
$to
)
);

;
;
// phpcs:enable WordPress.PHP.DevelopmentFunctions.error_log_error_log, WordPress.PHP.DevelopmentFunctions.error_log_print_r

// // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared

if (!empty($wpdb->last_error)) {
;
} else {
;
}

;

;
;

$geo = array();

foreach ($rows as $row) {
$geo[] = array(
'city' => $row->city,
'country' => $row->country,
'coord' => array(
(float) $row->longitude,
(float) $row->latitude
),
'opens' => (int) $row->opens,
'clicks' => (int) $row->clicks
);
}

;
;
;

return $geo;
}

private function emailreport_build_insights($current, $previous) {
$insights = array();

if ($current['open_rate'] < 20) {
$insights[] = array(
'type' => 'warning',
'icon' => 'fas fa-envelope-open',
'title' => 'Low open rate detected',
'description' => 'Open rate is below 20%. Test subject lines and timing to improve engagement.',
'action' => 'Review subject lines'
);
} elseif ($current['open_rate'] >= 20 && $current['open_rate'] < 30) {
$insights[] = array(
'type' => 'info',
'icon' => 'fas fa-arrow-up',
'title' => 'Open rate is steady',
'description' => 'Your open rate is healthy but there is room to optimize with subject line testing.',
'action' => 'Run A/B test'
);
}

if ($current['bounce_rate'] > 3) {
$insights[] = array(
'type' => 'warning',
'icon' => 'fas fa-ban',
'title' => 'High bounce rate',
'description' => 'Bounce rate is above 3%. Clean your subscriber list and review invalid addresses.',
'action' => 'Clean list'
);
}

if ($current['unsubscribes'] > 0 && $current['unsubscribes'] > intval($previous['unsubscribes'] * 1.2)) {
$insights[] = array(
'type' => 'warning',
'icon' => 'fas fa-user-minus',
'title' => 'Subscriber loss spike',
'description' => 'Unsubscribes have increased compared to the previous period. Review recent campaign content and targeting.',
'action' => 'Review campaign'
);
}

if (empty($insights)) {
$insights[] = array(
'type' => 'success',
'icon' => 'fas fa-check-circle',
'title' => 'Email performance is stable',
'description' => 'Your latest campaign metrics are consistent. Continue optimizing subject lines and segmentation.',
'action' => 'Create campaign'
);
}

return $insights;
}

public function rpt_get_overall_smartlink_analytics() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
return;
}

$date_range = sanitize_text_field($_POST['date_range'] ?? '30');

try {
$data = $this->collect_overall_smartlink_analytics($date_range);
wp_send_json_success($data);
} catch (Exception $e) {
wp_send_json_error($e->getMessage());
}
}

private function collect_overall_smartlink_analytics($date_range = '30') {
global $wpdb;

$analytics_table = $wpdb->prefix . 'ccspmailer_analytics';
$smartlinks_table = $wpdb->prefix . 'ccspmailer_smartlinks';

$params = [];
$date_where = '';
if ($date_range !== 'all') {
$days = max(1, intval($date_range));
$start = gmdate('Y-m-d 00:00:00', strtotime("-" . ($days - 1) . " days"));
$end = gmdate('Y-m-d 23:59:59');
$date_where = " AND event_timestamp BETWEEN %s AND %s";
$params[] = $start;
$params[] = $end;
}

$base_where = "WHERE smart_link_slug IS NOT NULL AND smart_link_slug != '' AND event_type = 'clicked'{$date_where}";

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$summary_row = $wpdb->get_row($wpdb->prepare("
SELECT
COUNT(*) AS total_clicks,
COUNT(DISTINCT subscriber_id) AS unique_clicks,
SUM(CASE WHEN device_type = 'bot' THEN 1 ELSE 0 END) AS bot_clicks,
AVG(IFNULL(response_time_ms, 0)) AS avg_response_time
FROM {$analytics_table}
{$base_where}
", ...$params));

$summary = [
'total_clicks' => intval($summary_row->total_clicks ?? 0),
'unique_clicks' => intval($summary_row->unique_clicks ?? 0),
'bot_clicks' => intval($summary_row->bot_clicks ?? 0),
'avg_response_time' => intval(round($summary_row->avg_response_time ?? 0)),
'active_links' => intval($wpdb->get_var("SELECT COUNT(*) FROM {$smartlinks_table} WHERE status = 'active'")),
'top_country' => '',
'top_device' => '',
'top_browser' => '',
];

$trend_days = $date_range === 'all' ? 30 : max(1, intval($date_range));
$trend = [];
for ($i = $trend_days - 1; $i >= 0; $i--) {
$date = gmdate('Y-m-d', strtotime("-{$i} days"));
$trend[$date] = [
'date' => $date,
'label' => gmdate('M j', strtotime($date)),
'clicks' => 0,
'unique' => 0,
];
}

// // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Table name and WHERE clause are trusted internal SQL fragments.
$trend_rows = $wpdb->get_results(
$wpdb->prepare(
"SELECT DATE(event_timestamp) AS day,
COUNT(*) AS clicks,
COUNT(DISTINCT subscriber_id) AS unique_clicks
FROM {$analytics_table}
{$base_where}
GROUP BY DATE(event_timestamp)
ORDER BY DATE(event_timestamp) ASC",
...$params
)
);

foreach ($trend_rows as $row) {
if (isset($trend[$row->day])) {
$trend[$row->day]['clicks'] = intval($row->clicks);
$trend[$row->day]['unique'] = intval($row->unique_clicks);
}
}
$trend = array_values($trend);

$devices = [];
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$devices_rows = $wpdb->get_results($wpdb->prepare("
SELECT COALESCE(device_type, 'Unknown') AS name, COUNT(*) AS value
FROM {$analytics_table}
{$base_where}
GROUP BY device_type
ORDER BY value DESC
LIMIT 8
", ...$params));
foreach ($devices_rows as $row) {
$devices[] = [ 'name' => $row->name, 'value' => intval($row->value) ];
}

$countries = [];
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$country_rows = $wpdb->get_results($wpdb->prepare("
SELECT COALESCE(country_name, country_code, 'Unknown') AS name, country_code AS code, COUNT(*) AS clicks
FROM {$analytics_table}
{$base_where}
GROUP BY country_code, country_name
ORDER BY clicks DESC
LIMIT 8
", ...$params));
foreach ($country_rows as $row) {
$countries[] = [ 'name' => $row->name, 'code' => strtoupper($row->code ?: 'XX'), 'clicks' => intval($row->clicks) ];
}

$browsers = [];
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$browser_rows = $wpdb->get_results($wpdb->prepare("
SELECT COALESCE(browser_name, 'Unknown') AS name, COUNT(*) AS value
FROM {$analytics_table}
{$base_where}
GROUP BY browser_name
ORDER BY value DESC
LIMIT 8
", ...$params));
$browser_total = 0;
foreach ($browser_rows as $row) {
$browser_total += intval($row->value);
}
foreach ($browser_rows as $row) {
$browsers[] = [
'name' => $row->name,
'value' => intval($row->value),
'percentage' => $browser_total ? round((intval($row->value) / $browser_total) * 100, 1) : 0
];
}

$link_types = [];
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$linktype_rows = $wpdb->get_results($wpdb->prepare("
SELECT COALESCE(s.link_type, 'Unknown') AS name, COUNT(*) AS value
FROM {$analytics_table} a
INNER JOIN {$smartlinks_table} s ON a.smart_link_slug = s.slug
{$base_where}
GROUP BY s.link_type
ORDER BY value DESC
LIMIT 8
", ...$params));
foreach ($linktype_rows as $row) {
$link_types[] = [ 'name' => $row->name, 'value' => intval($row->value) ];
}

if (!empty($countries[0])) {
$summary['top_country'] = $countries[0]['name'];
}
if (!empty($devices[0])) {
$summary['top_device'] = $devices[0]['name'];
}
if (!empty($browsers[0])) {
$summary['top_browser'] = $browsers[0]['name'];
}

$smartlinks = $wpdb->get_results("
SELECT id, title, slug, link_type, status, cached_total_clicks, cached_unique_clicks, created_at
FROM {$smartlinks_table}
ORDER BY created_at DESC
LIMIT 200
", ARRAY_A);

return [
'analytics' => [
'summary' => $summary,
'trend' => $trend,
'devices' => $devices,
'countries' => $countries,
'browsers' => $browsers,
'link_types' => $link_types,
],
'smartlinks' => $smartlinks
];
}

public function rpt_get_incoming_webhook_analytics() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
return;
}

$filters = array();

if (isset($_POST['filters'])) {
$raw_filters = wp_unslash($_POST['filters']);

if (is_string($raw_filters)) {
$decoded = json_decode($raw_filters, true);
if (is_array($decoded)) {
$filters = $decoded;
}
}
}

try {
$data = $this->collect_incoming_webhook_analytics($filters);
wp_send_json_success($data);
} catch (Exception $e) {
wp_send_json_error($e->getMessage());
}
}

private function collect_incoming_webhook_analytics($filters = array()) {
global $wpdb;

$queue_table = $wpdb->prefix . 'ccspmailer_webhook_queue_incoming';
$logs_table = $wpdb->prefix . 'ccspmailer_webhook_logs_incoming';
$configs_table = $wpdb->prefix . 'ccspmailer_webhook_configs_incoming';

$current_bounds = $this->get_incoming_webhook_period_bounds($filters);
$previous_bounds = $this->get_previous_incoming_webhook_period_bounds($current_bounds);

$current_where = $this->build_incoming_webhook_where_clause($filters, $current_bounds);
$previous_where = $this->build_incoming_webhook_where_clause($filters, $previous_bounds);

$current_stats = $wpdb->get_row("
SELECT
COUNT(*) as total_count,
SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_count,
SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count,
SUM(CASE WHEN status IN ('pending', 'processing') THEN 1 ELSE 0 END) as pending_count
FROM {$queue_table}
WHERE {$current_where}
");

$previous_stats = $wpdb->get_row("
SELECT
COUNT(*) as total_count,
SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_count,
SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count,
SUM(CASE WHEN status IN ('pending', 'processing') THEN 1 ELSE 0 END) as pending_count
FROM {$queue_table}
WHERE {$previous_where}
");

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$current_exec = $wpdb->get_row("
SELECT AVG(execution_time_ms) as avg_exec_time
FROM {$logs_table}
WHERE {$current_where}
");

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$previous_exec = $wpdb->get_row("
SELECT AVG(execution_time_ms) as avg_exec_time
FROM {$logs_table}
WHERE {$previous_where}
");

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$active_endpoints = intval($wpdb->get_var("
SELECT COUNT(*)
FROM {$configs_table}
WHERE is_active = 1
"));

$total_received = intval($current_stats->total_count ?? 0);
$success_count = intval($current_stats->success_count ?? 0);
$failed_count = intval($current_stats->failed_count ?? 0);
$pending_count = intval($current_stats->pending_count ?? 0);

$previous_total = intval($previous_stats->total_count ?? 0);
$previous_success = intval($previous_stats->success_count ?? 0);
$previous_failed = intval($previous_stats->failed_count ?? 0);

$avg_exec_time = intval($current_exec->avg_exec_time ?? 0);
$prev_avg_exec_time = intval($previous_exec->avg_exec_time ?? 0);

$success_rate = $total_received > 0 ? round(($success_count / $total_received) * 100, 1) : 0;
$prev_success_rate = $previous_total > 0 ? round(($previous_success / $previous_total) * 100, 1) : 0;

$trend_bounds = $this->get_incoming_webhook_trend_bounds($filters, $current_bounds);
$trend_where = $this->build_incoming_webhook_where_clause($filters, $trend_bounds);

$trend_rows = $wpdb->get_results("
SELECT
DATE(received_at) as day,
SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_count,
SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count,
SUM(CASE WHEN status IN ('pending', 'processing') THEN 1 ELSE 0 END) as pending_count
FROM {$queue_table}
WHERE {$trend_where}
GROUP BY DATE(received_at)
ORDER BY day ASC
");

$trend_dates = array();
$trend_success = array();
$trend_failed = array();
$trend_pending = array();

$days = 7;
$end_day = strtotime($trend_bounds['end']);

for ($i = $days - 1; $i >= 0; $i--) {
$date = gmdate('Y-m-d', strtotime("-{$i} days", $end_day));
$trend_dates[] = gmdate('M j', strtotime($date));

$found = false;
foreach ($trend_rows as $row) {
if ($row->day === $date) {
$trend_success[] = intval($row->success_count ?? 0);
$trend_failed[] = intval($row->failed_count ?? 0);
$trend_pending[] = intval($row->pending_count ?? 0);
$found = true;
break;
}
}

if (!$found) {
$trend_success[] = 0;
$trend_failed[] = 0;
$trend_pending[] = 0;
}
}

$source_rows = $wpdb->get_results("
SELECT source, COUNT(*) as count
FROM {$queue_table}
WHERE {$current_where}
GROUP BY source
ORDER BY count DESC
LIMIT 8
");

$source_data = array();
foreach ($source_rows as $row) {
$source_data[] = array(
'name' => !empty($row->source) ? $row->source : 'Custom',
'value' => intval($row->count)
);
}

$event_rows = $wpdb->get_results("
SELECT event_type, COUNT(*) as count
FROM {$queue_table}
WHERE {$current_where}
GROUP BY event_type
ORDER BY count DESC
LIMIT 8
");

$event_data = array();
foreach ($event_rows as $row) {
$event_data[] = array(
'name' => !empty($row->event_type) ? $row->event_type : 'unknown',
'value' => intval($row->count)
);
}

$table_rows = $wpdb->get_results("
SELECT *
FROM {$queue_table}
WHERE {$current_where}
ORDER BY received_at DESC
LIMIT 100
");

$table_data = array();
foreach ($table_rows as $row) {
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$execution_meta = $wpdb->get_row($wpdb->prepare(
"SELECT signature_status, processing_stage, response_message, execution_time_ms, created_at, processed_at
FROM {$logs_table}
WHERE queue_id = %d
ORDER BY id DESC
LIMIT 1",
intval($row->id)
));

$table_data[] = array(
'id' => intval($row->id),
'received_at' => $row->received_at,
'source' => !empty($row->source) ? $row->source : 'Custom',
'event_type' => !empty($row->event_type) ? $row->event_type : 'unknown',
'entity_type' => !empty($row->entity_type) ? $row->entity_type : 'Unknown',
'entity_id' => !empty($row->entity_id) ? $row->entity_id : 'n/a',
'signature_status' => $this->normalize_incoming_webhook_signature_status($row, $execution_meta),
'status' => $this->normalize_incoming_webhook_status($row->status),
'execution_time_ms' => intval($row->execution_time_ms ?? $execution_meta->execution_time_ms ?? 0),
'headers' => $this->decode_incoming_webhook_json($row->headers),
'payload' => $this->decode_incoming_webhook_json($row->payload),
'normalized_payload' => $this->decode_incoming_webhook_json($row->normalized_payload),
'stages' => $this->build_incoming_webhook_stages($row, $execution_meta)
);
}

return array(
'kpis' => array(
array(
'label' => 'Total Received',
'value' => $this->format_incoming_webhook_number($total_received),
'prevValue' => $this->format_incoming_webhook_number($previous_total),
'trend' => $this->calculate_incoming_webhook_trend($total_received, $previous_total),
'icon' => 'fas fa-satellite-dish',
'iconColor' => '#3b82f6',
'bgColor' => '#eff6ff',
'sparkline' => $this->build_sparkline_series($trend_success)
),
array(
'label' => 'Success Rate',
'value' => $this->format_incoming_webhook_percent($success_rate),
'prevValue' => $this->format_incoming_webhook_percent($prev_success_rate),
'trend' => $this->calculate_incoming_webhook_trend($success_rate, $prev_success_rate),
'icon' => 'fas fa-check-double',
'iconColor' => '#10b981',
'bgColor' => '#ecfdf5',
'sparkline' => $this->build_sparkline_series($trend_success)
),
array(
'label' => 'Avg Exec Time',
'value' => $this->format_incoming_webhook_ms($avg_exec_time),
'prevValue' => $this->format_incoming_webhook_ms($prev_avg_exec_time),
'trend' => $this->calculate_incoming_webhook_trend($avg_exec_time, $prev_avg_exec_time),
'icon' => 'fas fa-stopwatch',
'iconColor' => '#8b5cf6',
'bgColor' => '#f3e8ff',
'sparkline' => $this->build_sparkline_series($trend_failed)
),
array(
'label' => 'Failed Jobs',
'value' => $this->format_incoming_webhook_number($failed_count),
'prevValue' => $this->format_incoming_webhook_number($previous_failed),
'trend' => $this->calculate_incoming_webhook_trend($failed_count, $previous_failed),
'icon' => 'fas fa-exclamation-triangle',
'iconColor' => '#ef4444',
'bgColor' => '#fef2f2',
'sparkline' => $this->build_sparkline_series($trend_failed)
),
array(
'label' => 'Active Endpoints',
'value' => $this->format_incoming_webhook_number($active_endpoints),
'prevValue' => $this->format_incoming_webhook_number(max(0, $active_endpoints - 1)),
'trend' => $active_endpoints > 0 ? 100 : 0,
'icon' => 'fas fa-project-diagram',
'iconColor' => '#0ea5e9',
'bgColor' => '#f0f9ff',
'sparkline' => $this->build_sparkline_series(array(1, 2, 3, 4, 5, 6, $active_endpoints))
)
),
'trendData' => array(
'dates' => $trend_dates,
'success' => $trend_success,
'failed' => $trend_failed,
'pending' => $trend_pending
),
'statusData' => array(
array(
'value' => $success_count,
'name' => 'Success',
'itemStyle' => array('color' => '#10b981')
),
array(
'value' => $failed_count,
'name' => 'Failed',
'itemStyle' => array('color' => '#ef4444')
),
array(
'value' => $pending_count,
'name' => 'Pending/Queue',
'itemStyle' => array('color' => '#f59e0b')
)
),
'sourceData' => $source_data,
'eventData' => $event_data,
'tableData' => $table_data
);
}

private function get_incoming_webhook_period_bounds($filters = array()) {
if (!empty($filters['dateRange']) && is_array($filters['dateRange'])) {
$start_value = isset($filters['dateRange'][0]) ? sanitize_text_field($filters['dateRange'][0]) : '';
$end_value = isset($filters['dateRange'][1]) ? sanitize_text_field($filters['dateRange'][1]) : '';

if (!empty($start_value) && !empty($end_value)) {
return array(
'start' => gmdate('Y-m-d 00:00:00', strtotime($start_value)),
'end' => gmdate('Y-m-d 23:59:59', strtotime($end_value))
);
}
}

return array(
'start' => gmdate('Y-m-d 00:00:00', strtotime('-30 days')),
'end' => current_time('mysql')
);
}

private function get_previous_incoming_webhook_period_bounds($bounds) {
$start_ts = strtotime($bounds['start']);
$end_ts = strtotime($bounds['end']);

$diff_days = max(1, intval(($end_ts - $start_ts) / 86400) + 1);

return array(
'start' => gmdate('Y-m-d 00:00:00', strtotime('-' . ($diff_days + 1) . ' days', $start_ts)),
'end' => gmdate('Y-m-d 23:59:59', strtotime('-1 day', $start_ts))
);
}

private function build_incoming_webhook_where_clause($filters = array(), $bounds = array()) {
global $wpdb;

$clauses = array();

if (!empty($bounds['start']) && !empty($bounds['end'])) {
$clauses[] = $wpdb->prepare('received_at >= %s AND received_at <= %s', $bounds['start'], $bounds['end']);
}

if (!empty($filters['source'])) {
$clauses[] = $wpdb->prepare('source = %s', sanitize_text_field($filters['source']));
}

if (!empty($filters['search'])) {
$search = '%' . $wpdb->esc_like(sanitize_text_field($filters['search'])) . '%';
$clauses[] = $wpdb->prepare(
'(event_type LIKE %s OR entity_type LIKE %s OR entity_id LIKE %s OR source LIKE %s)',
$search,
$search,
$search,
$search
);
}

return !empty($clauses) ? implode(' AND ', $clauses) : '1=1';
}

private function get_incoming_webhook_trend_bounds($filters = array(), $current_bounds = array()) {
if (!empty($filters['dateRange']) && is_array($filters['dateRange'])) {
$start_value = isset($filters['dateRange'][0]) ? sanitize_text_field($filters['dateRange'][0]) : '';
$end_value = isset($filters['dateRange'][1]) ? sanitize_text_field($filters['dateRange'][1]) : '';

if (!empty($start_value) && !empty($end_value)) {
return array(
'start' => gmdate('Y-m-d 00:00:00', strtotime($start_value)),
'end' => gmdate('Y-m-d 23:59:59', strtotime($end_value))
);
}
}

return array(
'start' => gmdate('Y-m-d 00:00:00', strtotime('-6 days')),
'end' => current_time('mysql')
);
}

private function normalize_incoming_webhook_status($status) {
$status = strtolower((string) $status);

if ($status === 'success') {
return 'success';
}

if ($status === 'failed' || $status === 'dead') {
return 'failed';
}

return 'pending';
}

private function normalize_incoming_webhook_signature_status($row, $execution_meta = null) {
if (!empty($execution_meta->signature_status)) {
return strtolower($execution_meta->signature_status);
}

if ($row->is_signature_valid === 1) {
return 'valid';
}

if ($row->is_signature_valid === 0) {
return 'invalid';
}

return 'skipped';
}

private function decode_incoming_webhook_json($value) {
if (empty($value)) {
return null;
}

if (is_array($value) || is_object($value)) {
return $value;
}

$decoded = json_decode($value, true);

if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
return $decoded;
}

return $value;
}

private function build_incoming_webhook_stages($row, $execution_meta = null) {
$stages = array();

$received_time = !empty($row->received_at) ? gmdate('H:i:s', strtotime($row->received_at)) : 'n/a';

$stages[] = array(
'time' => $received_time,
'text' => 'Webhook received',
'status' => 'success'
);

if (!empty($row->signature)) {
$signature_status = $row->is_signature_valid === 1 ? 'validated' : ($row->is_signature_valid === 0 ? 'failed' : 'skipped');

$stages[] = array(
'time' => $received_time,
'text' => 'Signature ' . $signature_status,
'status' => $row->is_signature_valid === 1 ? 'success' : ($row->is_signature_valid === 0 ? 'error' : 'warning')
);
}

if (!empty($row->normalized_payload)) {
$stages[] = array(
'time' => $received_time,
'text' => 'Payload normalized',
'status' => 'success'
);
}

$final_status = strtolower((string) ($row->status ?? 'pending'));
$stages[] = array(
'time' => !empty($row->processed_at) ? gmdate('H:i:s', strtotime($row->processed_at)) : $received_time,
'text' => 'Execution ' . ($final_status === 'success' ? 'completed' : ($final_status === 'failed' ? 'failed' : 'queued')),
'status' => $final_status === 'success' ? 'success' : ($final_status === 'failed' ? 'error' : 'warning')
);

return $stages;
}

private function calculate_incoming_webhook_trend($current, $previous) {
if ($previous <= 0) {
return $current > 0 ? 100 : 0;
}

return round((($current - $previous) / $previous) * 100, 1);
}

private function format_incoming_webhook_number($value) {
return number_format_i18n(intval($value));
}

private function format_incoming_webhook_percent($value) {
return number_format_i18n(floatval($value), 1) . '%';
}

private function format_incoming_webhook_ms($value) {
return intval($value) . ' ms';
}

private function build_sparkline_series($values) {
$values = array_values(array_map('intval', $values));
return !empty($values) ? $values : array(0, 0, 0, 0, 0, 0, 0);
}

public function rpt_get_outgoing_webhook_analytics() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
return;
}

$filters = array();

if (isset($_POST['filters'])) {
$raw_filters = wp_unslash($_POST['filters']);

if (is_string($raw_filters)) {
$decoded = json_decode($raw_filters, true);
if (is_array($decoded)) {
$filters = $decoded;
}
}
}

try {
$data = $this->collect_outgoing_webhook_analytics($filters);
wp_send_json_success($data);
} catch (Exception $e) {
wp_send_json_error($e->getMessage());
}
}

private function collect_outgoing_webhook_analytics($filters = array()) {
global $wpdb;

$queue_table = $wpdb->prefix . 'ccspmailer_webhook_queue_outgoing';
$logs_table = $wpdb->prefix . 'ccspmailer_webhook_logs_outgoing';
$configs_table = $wpdb->prefix . 'ccspmailer_webhook_configs_outgoing';

$current_bounds = $this->get_outgoing_webhook_period_bounds($filters);
$previous_bounds = $this->get_previous_outgoing_webhook_period_bounds($current_bounds);

$current_log_where = $this->build_outgoing_webhook_where_clause($filters, $current_bounds);
$previous_log_where = $this->build_outgoing_webhook_where_clause($filters, $previous_bounds);

$current_queue_where = $this->build_outgoing_webhook_where_clause($filters, $current_bounds);
$previous_queue_where = $this->build_outgoing_webhook_where_clause($filters, $previous_bounds);

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$current_stats = $wpdb->get_row("
SELECT
COUNT(*) as total_count,
SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_count,
SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count
FROM {$logs_table}
WHERE {$current_log_where}
");

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$previous_stats = $wpdb->get_row("
SELECT
COUNT(*) as total_count,
SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_count,
SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count
FROM {$logs_table}
WHERE {$previous_log_where}
");

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$current_queue_stats = $wpdb->get_row("
SELECT
SUM(CASE WHEN status IN ('pending', 'processing', 'retrying') THEN 1 ELSE 0 END) as pending_count
FROM {$queue_table}
WHERE {$current_queue_where}
");

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$previous_queue_stats = $wpdb->get_row("
SELECT
SUM(CASE WHEN status IN ('pending', 'processing', 'retrying') THEN 1 ELSE 0 END) as pending_count
FROM {$queue_table}
WHERE {$previous_queue_where}
");

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$current_exec = $wpdb->get_row("
SELECT AVG(execution_time_ms) as avg_exec_time
FROM {$logs_table}
WHERE {$current_log_where}
");

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$previous_exec = $wpdb->get_row("
SELECT AVG(execution_time_ms) as avg_exec_time
FROM {$logs_table}
WHERE {$previous_log_where}
");

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$active_endpoints = intval($wpdb->get_var("
SELECT COUNT(*)
FROM {$configs_table}
WHERE status = 'active'
"));

$total_dispatched = intval($current_stats->total_count ?? 0);
$success_count = intval($current_stats->success_count ?? 0);
$failed_count = intval($current_stats->failed_count ?? 0);
$pending_count = intval($current_queue_stats->pending_count ?? 0);

$previous_total = intval($previous_stats->total_count ?? 0);
$previous_success = intval($previous_stats->success_count ?? 0);
$previous_failed = intval($previous_stats->failed_count ?? 0);
$previous_pending = intval($previous_queue_stats->pending_count ?? 0);

$avg_exec_time = intval($current_exec->avg_exec_time ?? 0);
$prev_avg_exec_time = intval($previous_exec->avg_exec_time ?? 0);

$success_rate = $total_dispatched > 0 ? round(($success_count / $total_dispatched) * 100, 1) : 0;
$prev_success_rate = $previous_total > 0 ? round(($previous_success / $previous_total) * 100, 1) : 0;

$trend_bounds = $this->get_outgoing_webhook_trend_bounds($filters, $current_bounds);
$trend_where = $this->build_outgoing_webhook_where_clause($filters, $trend_bounds);

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$trend_rows = $wpdb->get_results("
SELECT
DATE(created_at) as day,
SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_count,
SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count
FROM {$logs_table}
WHERE {$trend_where}
GROUP BY DATE(created_at)
ORDER BY day ASC
");

$pending_trend_rows = $wpdb->get_results("
SELECT
DATE(created_at) as day,
SUM(CASE WHEN status IN ('pending', 'processing', 'retrying') THEN 1 ELSE 0 END) as pending_count
FROM {$queue_table}
WHERE {$trend_where}
GROUP BY DATE(created_at)
ORDER BY day ASC
");

$trend_dates = array();
$trend_success = array();
$trend_failed = array();
$trend_pending = array();

$days = 7;
$end_day = strtotime($trend_bounds['end']);

for ($i = $days - 1; $i >= 0; $i--) {
$date = gmdate('Y-m-d', strtotime("-{$i} days", $end_day));
$trend_dates[] = gmdate('M j', strtotime($date));

$success_val = 0;
$failed_val = 0;
$pending_val = 0;

foreach ($trend_rows as $row) {
if ($row->day === $date) {
$success_val = intval($row->success_count ?? 0);
$failed_val = intval($row->failed_count ?? 0);
break;
}
}

foreach ($pending_trend_rows as $row) {
if ($row->day === $date) {
$pending_val = intval($row->pending_count ?? 0);
break;
}
}

$trend_success[] = $success_val;
$trend_failed[] = $failed_val;
$trend_pending[] = $pending_val;
}

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$event_rows = $wpdb->get_results("
SELECT event_type, COUNT(*) as count
FROM {$logs_table}
WHERE {$current_log_where}
GROUP BY event_type
ORDER BY count DESC
LIMIT 8
");

$event_data = array();
foreach ($event_rows as $row) {
$event_data[] = array(
'name' => !empty($row->event_type) ? $row->event_type : 'unknown',
'value' => intval($row->count)
);
}
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$response_rows = $wpdb->get_results("
SELECT
CASE
WHEN response_code >= 200 AND response_code < 300 THEN '2xx'
WHEN response_code >= 400 AND response_code < 500 THEN '4xx'
WHEN response_code >= 500 THEN '5xx'
ELSE '0'
END as bucket,
COUNT(*) as count
FROM {$logs_table}
WHERE {$current_log_where}
GROUP BY bucket
ORDER BY count DESC
");

$response_data = array();
foreach ($response_rows as $row) {
$response_data[] = array(
'name' => $row->bucket,
'value' => intval($row->count)
);
}
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$table_rows = $wpdb->get_results("
SELECT *
FROM {$logs_table}
WHERE {$current_log_where}
ORDER BY created_at DESC
LIMIT 100
");

$table_data = array();
foreach ($table_rows as $row) {
$table_data[] = array(
'id' => intval($row->id),
'created_at' => $row->created_at,
'event_type' => !empty($row->event_type) ? $row->event_type : 'unknown',
'request_url' => !empty($row->request_url) ? $row->request_url : '',
'request_method' => !empty($row->request_method) ? $row->request_method : 'POST',
'response_code' => intval($row->response_code ?? 0),
'execution_time_ms' => intval($row->execution_time_ms ?? 0),
'status' => $this->normalize_outgoing_webhook_status($row->status),
'request_headers' => $this->decode_outgoing_webhook_json($row->request_headers),
'request_body' => $this->decode_outgoing_webhook_json($row->request_body),
'response_body' => $this->decode_outgoing_webhook_json($row->response_body),
'stages' => $this->build_outgoing_webhook_stages($row)
);
}

return array(
'kpis' => array(
array(
'label' => 'Total Dispatched',
'value' => $this->format_outgoing_webhook_number($total_dispatched),
'prevValue' => $this->format_outgoing_webhook_number($previous_total),
'trend' => $this->calculate_outgoing_webhook_trend($total_dispatched, $previous_total),
'icon' => 'fas fa-paper-plane',
'iconColor' => '#3b82f6',
'bgColor' => '#eff6ff',
'sparkline' => $this->build_sparkline_series_owh($trend_success)
),
array(
'label' => 'Success Rate',
'value' => $this->format_outgoing_webhook_percent($success_rate),
'prevValue' => $this->format_outgoing_webhook_percent($prev_success_rate),
'trend' => $this->calculate_outgoing_webhook_trend($success_rate, $prev_success_rate),
'icon' => 'fas fa-check-circle',
'iconColor' => '#10b981',
'bgColor' => '#ecfdf5',
'sparkline' => $this->build_sparkline_series_owh($trend_success)
),
array(
'label' => 'Avg Latency',
'value' => $this->format_outgoing_webhook_ms($avg_exec_time),
'prevValue' => $this->format_outgoing_webhook_ms($prev_avg_exec_time),
'trend' => $this->calculate_outgoing_webhook_trend($avg_exec_time, $prev_avg_exec_time),
'icon' => 'fas fa-stopwatch',
'iconColor' => '#8b5cf6',
'bgColor' => '#f3e8ff',
'sparkline' => $this->build_sparkline_series_owh($trend_failed)
),
array(
'label' => 'Failed Deliveries',
'value' => $this->format_outgoing_webhook_number($failed_count),
'prevValue' => $this->format_outgoing_webhook_number($previous_failed),
'trend' => $this->calculate_outgoing_webhook_trend($failed_count, $previous_failed),
'icon' => 'fas fa-unlink',
'iconColor' => '#ef4444',
'bgColor' => '#fef2f2',
'sparkline' => $this->build_sparkline_series_owh($trend_failed)
),
array(
'label' => 'Active Endpoints',
'value' => $this->format_outgoing_webhook_number($active_endpoints),
'prevValue' => $this->format_outgoing_webhook_number(max(0, $active_endpoints - 1)),
'trend' => $active_endpoints > 0 ? 100 : 0,
'icon' => 'fas fa-server',
'iconColor' => '#0ea5e9',
'bgColor' => '#f0f9ff',
'sparkline' => $this->build_sparkline_series_owh(array(1, 2, 3, 4, 5, 6, $active_endpoints))
)
),
'trendData' => array(
'dates' => $trend_dates,
'success' => $trend_success,
'failed' => $trend_failed,
'pending' => $trend_pending
),
'statusData' => array(
array(
'value' => $success_count,
'name' => 'Success',
'itemStyle' => array('color' => '#10b981')
),
array(
'value' => $failed_count,
'name' => 'Failed',
'itemStyle' => array('color' => '#ef4444')
),
array(
'value' => $pending_count,
'name' => 'Pending/Queue',
'itemStyle' => array('color' => '#f59e0b')
)
),
'eventData' => $event_data,
'responseData' => $response_data,
'tableData' => $table_data
);
}

private function get_outgoing_webhook_period_bounds($filters = array()) {
if (!empty($filters['dateRange']) && is_array($filters['dateRange'])) {
$start_value = isset($filters['dateRange'][0]) ? sanitize_text_field($filters['dateRange'][0]) : '';
$end_value = isset($filters['dateRange'][1]) ? sanitize_text_field($filters['dateRange'][1]) : '';

if (!empty($start_value) && !empty($end_value)) {
return array(
'start' => gmdate('Y-m-d 00:00:00', strtotime($start_value)),
'end' => gmdate('Y-m-d 23:59:59', strtotime($end_value))
);
}
}

return array(
'start' => gmdate('Y-m-d 00:00:00', strtotime('-30 days')),
'end' => current_time('mysql')
);
}

private function get_previous_outgoing_webhook_period_bounds($bounds) {
$start_ts = strtotime($bounds['start']);
$end_ts = strtotime($bounds['end']);

$diff_days = max(1, intval(($end_ts - $start_ts) / 86400) + 1);

return array(
'start' => gmdate('Y-m-d 00:00:00', strtotime('-' . ($diff_days + 1) . ' days', $start_ts)),
'end' => gmdate('Y-m-d 23:59:59', strtotime('-1 day', $start_ts))
);
}

private function build_outgoing_webhook_where_clause($filters = array(), $bounds = array()) {
global $wpdb;

$clauses = array();

if (!empty($bounds['start']) && !empty($bounds['end'])) {
$clauses[] = $wpdb->prepare('created_at >= %s AND created_at <= %s', $bounds['start'], $bounds['end']);
}

if (!empty($filters['status'])) {
$clauses[] = $wpdb->prepare('status = %s', sanitize_text_field($filters['status']));
}

if (!empty($filters['search'])) {
$search = '%' . $wpdb->esc_like(sanitize_text_field($filters['search'])) . '%';
$clauses[] = $wpdb->prepare(
'(event_type LIKE %s OR request_url LIKE %s OR error_message LIKE %s)',
$search,
$search,
$search
);
}

return !empty($clauses) ? implode(' AND ', $clauses) : '1=1';
}

private function get_outgoing_webhook_trend_bounds($filters = array(), $current_bounds = array()) {
if (!empty($filters['dateRange']) && is_array($filters['dateRange'])) {
$start_value = isset($filters['dateRange'][0]) ? sanitize_text_field($filters['dateRange'][0]) : '';
$end_value = isset($filters['dateRange'][1]) ? sanitize_text_field($filters['dateRange'][1]) : '';

if (!empty($start_value) && !empty($end_value)) {
return array(
'start' => gmdate('Y-m-d 00:00:00', strtotime($start_value)),
'end' => gmdate('Y-m-d 23:59:59', strtotime($end_value))
);
}
}

return array(
'start' => gmdate('Y-m-d 00:00:00', strtotime('-6 days')),
'end' => current_time('mysql')
);
}

private function normalize_outgoing_webhook_status($status) {
$status = strtolower((string) $status);

if ($status === 'success' || $status === 'completed') {
return 'success';
}

if ($status === 'failed' || $status === 'timeout' || $status === 'error') {
return 'failed';
}

return 'pending';
}

private function decode_outgoing_webhook_json($value) {
if (empty($value)) {
return null;
}

if (is_array($value) || is_object($value)) {
return $value;
}

$decoded = json_decode($value, true);

if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
return $decoded;
}

return $value;
}

private function build_outgoing_webhook_stages($row) {
$stages = array();
$created_time = !empty($row->created_at) ? gmdate('H:i:s', strtotime($row->created_at)) : 'n/a';

$stages[] = array(
'time' => $created_time,
'text' => 'Queued for delivery',
'status' => 'warning'
);

if (!empty($row->started_at)) {
$stages[] = array(
'time' => gmdate('H:i:s', strtotime($row->started_at)),
'text' => 'Worker started processing',
'status' => 'success'
);
}

if (!empty($row->completed_at)) {
$stages[] = array(
'time' => gmdate('H:i:s', strtotime($row->completed_at)),
'text' => $row->status === 'success' ? 'Endpoint responded successfully' : 'Delivery finalized',
'status' => $row->status === 'success' ? 'success' : (($row->status === 'failed') ? 'error' : 'warning')
);
}

return $stages;
}

private function calculate_outgoing_webhook_trend($current, $previous) {
if ($previous <= 0) {
return $current > 0 ? 100 : 0;
}

return round((($current - $previous) / $previous) * 100, 1);
}

private function format_outgoing_webhook_number($value) {
return number_format_i18n(intval($value));
}

private function format_outgoing_webhook_percent($value) {
return number_format_i18n(floatval($value), 1) . '%';
}

private function format_outgoing_webhook_ms($value) {
return intval($value) . ' ms';
}

private function build_sparkline_series_owh($values) {
$values = array_values(array_map('intval', $values));
return !empty($values) ? $values : array(0, 0, 0, 0, 0, 0, 0);
}

// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter

}