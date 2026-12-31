<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Mailer_Analytics {

private $database;
private $wpdb;

private $cache_duration = 3600;

public function __construct() {
global $wpdb;
$this->wpdb = $wpdb;
$this->database = new CCSP_Mailer_Database();
$this->init_hooks();
}

private function init_hooks() {

add_action('ccspmailer_subscriber_unsubscribed', array($this, 'track_unsubscribe'), 10, 2);

add_action('ccspmailer_email_bounced', array($this, 'track_bounce'), 10, 3);

add_action('ccspmailer_spam_complaint', array($this, 'track_spam_complaint'), 10, 3);

add_action('wp_ajax_ccsp_get_analytics_data', array($this, 'ajax_get_analytics_data'));
add_action('wp_ajax_ccsp_export_analytics', array($this, 'ajax_export_analytics'));

add_action('ccspmailer_daily_cleanup', array($this, 'cleanup_old_tracking_data'));

add_action('wp_ajax_ccsp_get_realtime_stats', array($this, 'ajax_get_realtime_stats'));
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin database tables and dynamically constructed prepared SQL queries.

public function track_email_open() {
$campaign_id = intval($_GET['c'] ?? 0);
$subscriber_id = intval($_GET['s'] ?? 0);
$tracking_id = sanitize_text_field($_GET['t'] ?? '');

if (!$campaign_id || !$subscriber_id || !$tracking_id) {
$this->output_tracking_pixel();
return;
}

try {

$existing = $this->wpdb->get_var($this->wpdb->prepare(
"SELECT id FROM {$this->wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d
AND subscriber_id = %d
AND event_type = 'opened'
AND event_timestamp >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
LIMIT 1",
$campaign_id,
$subscriber_id
));

if (!$existing) {

$this->record_tracking_event('opened', array(
'campaign_id' => $campaign_id,
'subscriber_id' => $subscriber_id,
'ip_address' => $this->get_client_ip(),
'user_agent' => $this->get_user_agent(),
'event_timestamp' => current_time('mysql'),
'device_type' => $this->detect_device_type(),
'country_code' => $this->get_country_from_ip($this->get_client_ip())
));

$this->database->update_subscriber($subscriber_id, array(
'last_activity_at' => current_time('mysql'),
'last_activity' => 'email_opened'
));

$this->database->log_activity(
$subscriber_id,
$campaign_id,
'System',
'email_opened',
'Email opened by subscriber',
array(
'device_type' => $this->detect_device_type(),
'ip_address' => $this->get_client_ip(),
'user_agent' => $this->get_user_agent()
),
'email_event',
'success'
);

wp_cache_delete("ccsp_campaign_analytics_{$campaign_id}_basic");
wp_cache_delete("ccsp_campaign_analytics_{$campaign_id}_detailed");

do_action('ccspmailer_email_opened', $campaign_id, $subscriber_id);
}

} catch (Throwable $e) {
ccsp_log('Error tracking email open: ' . $e->getMessage());
}

$this->output_tracking_pixel();
}

public function track_email_click() {
$campaign_id = intval($_GET['c'] ?? 0);
$subscriber_id = intval($_GET['s'] ?? 0);
$tracking_id = sanitize_text_field($_GET['t'] ?? '');
$url = sanitize_url($_GET['url'] ?? '');
$link_id = sanitize_text_field($_GET['l'] ?? '');

if (!$campaign_id || !$subscriber_id || !$tracking_id || !$url) {
wp_redirect(home_url());
exit;
}

try {

$this->record_tracking_event('clicked', array(
'campaign_id' => $campaign_id,
'subscriber_id' => $subscriber_id,
'link_id' => $link_id,
'ip_address' => $this->get_client_ip(),
'user_agent' => $this->get_user_agent(),
'event_timestamp' => current_time('mysql'),
'device_type' => $this->detect_device_type(),
'country_code' => $this->get_country_from_ip($this->get_client_ip()),
'url' => $url
));

$this->database->update_subscriber($subscriber_id, array(
'last_activity_at' => current_time('mysql'),
'last_activity' => 'link_clicked'
));

$this->database->log_activity(
$subscriber_id,
$campaign_id,
'System',
'email_link_clicked',
sprintf('Subscriber clicked link: %s', mb_substr($url, 0, 100)),
array(
'url' => $url,
'link_id' => $link_id,
'device_type' => $this->detect_device_type()
),
'email_event',
'success'
);

$this->record_url_metric($campaign_id, $subscriber_id, $url, 'click');

wp_cache_delete("ccsp_campaign_analytics_{$campaign_id}_basic");
wp_cache_delete("ccsp_campaign_analytics_{$campaign_id}_detailed");

do_action('ccspmailer_email_clicked', $campaign_id, $subscriber_id, $url);

} catch (Throwable $e) {
ccsp_log('Error tracking email click: ' . $e->getMessage());
}

wp_redirect($url);
exit;
}

public function track_unsubscribe($subscriber_id, $campaign_id = null) {
try {
$this->record_tracking_event('unsubscribed', array(
'campaign_id' => $campaign_id,
'subscriber_id' => $subscriber_id,
'ip_address' => $this->get_client_ip(),
'user_agent' => $this->get_user_agent(),
'event_timestamp' => current_time('mysql'),
'device_type' => $this->detect_device_type()
));

$this->database->log_activity(
$subscriber_id,
$campaign_id,
'System',
'subscriber_unsubscribed',
'Subscriber unsubscribed from email list',
array(
'unsubscribe_source' => 'email_link',
'timestamp' => current_time('mysql')
),
'subscriber_action',
'info'
);

if ($campaign_id) {
wp_cache_delete("ccsp_campaign_analytics_{$campaign_id}_basic");
wp_cache_delete("ccsp_campaign_analytics_{$campaign_id}_detailed");
}
wp_cache_delete("ccsp_subscriber_analytics_{$subscriber_id}");

} catch (Throwable $e) {
ccsp_log('Error tracking unsubscribe: ' . $e->getMessage());
}
}

public function track_bounce($campaign_id, $subscriber_id, $bounce_type = 'hard') {
try {
$this->record_tracking_event('bounced', array(
'campaign_id' => $campaign_id,
'subscriber_id' => $subscriber_id,
'bounce_type' => $bounce_type,
'event_timestamp' => current_time('mysql')
));

$this->database->log_activity(
$subscriber_id,
$campaign_id,
'System',
'email_bounced',
sprintf('Email bounced (%s bounce)', $bounce_type),
array(
'bounce_type' => $bounce_type,
'bounce_reason' => $_POST['bounce_reason'] ?? 'Unknown'
),
'email_event',
'warning'
);

if ($bounce_type === 'hard') {
$this->database->update_subscriber($subscriber_id, array(
'status' => 'bounced'
));
}

wp_cache_delete("ccsp_campaign_analytics_{$campaign_id}_basic");
wp_cache_delete("ccsp_campaign_analytics_{$campaign_id}_detailed");
wp_cache_delete("ccsp_subscriber_analytics_{$subscriber_id}");

} catch (Throwable $e) {
ccsp_log('Error tracking bounce: ' . $e->getMessage());
}
}

public function track_spam_complaint($campaign_id, $subscriber_id, $complaint_data = array()) {
try {
$this->record_tracking_event('complained', array(
'campaign_id' => $campaign_id,
'subscriber_id' => $subscriber_id,
'event_timestamp' => current_time('mysql'),
'event_data' => $complaint_data
));

$this->database->log_activity(
$subscriber_id,
$campaign_id,
'System',
'spam_complaint_received',
'Subscriber marked email as spam/complaint',
array(
'complaint_source' => $complaint_data['source'] ?? 'unknown',
'complaint_data' => $complaint_data
),
'email_event',
'warning'
);

$this->database->update_subscriber($subscriber_id, array(
'status' => 'complained'
));

wp_cache_delete("ccsp_campaign_analytics_{$campaign_id}_basic");
wp_cache_delete("ccsp_campaign_analytics_{$campaign_id}_detailed");
wp_cache_delete("ccsp_subscriber_analytics_{$subscriber_id}");

} catch (Throwable $e) {
ccsp_log('Error tracking spam complaint: ' . $e->getMessage());
}
}

public function get_campaign_analytics($campaign_id, $detailed = false) {
$cache_key = "ccsp_campaign_analytics_{$campaign_id}_" . ($detailed ? 'detailed' : 'basic');
$cached = wp_cache_get($cache_key);

if ($cached !== false) {
return $cached;
}

$campaign = $this->database->get_campaign_by_id($campaign_id);
if (!$campaign) {
return null;
}

$stats = array(
'campaign_id' => $campaign_id,
'campaign_name' => $campaign->name,
'campaign_type' => $campaign->campaign_type,
'sent_count' => 0,
'delivered_count' => 0,
'opens' => 0,
'unique_opens' => 0,
'clicks' => 0,
'unique_clicks' => 0,
'unsubscribes' => 0,
'bounces' => 0,
'complaints' => 0,
'open_rate' => 0,
'click_rate' => 0,
'unsubscribe_rate' => 0,
'bounce_rate' => 0,
'complaint_rate' => 0,
'sent_date' => $campaign->sent_at,
'created_date' => $campaign->created_at
);

$event_stats = $this->wpdb->get_results($this->wpdb->prepare(
"SELECT
event_type,
COUNT(*) as total_count,
COUNT(DISTINCT subscriber_id) as unique_count
FROM {$this->wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d
GROUP BY event_type",
$campaign_id
), ARRAY_A);

foreach ($event_stats as $event) {
switch ($event['event_type']) {
case 'opened':
$stats['opens'] = intval($event['total_count']);
$stats['unique_opens'] = intval($event['unique_count']);
break;
case 'clicked':
$stats['clicks'] = intval($event['total_count']);
$stats['unique_clicks'] = intval($event['unique_count']);
break;
case 'unsubscribed':
$stats['unsubscribes'] = intval($event['total_count']);
break;
case 'bounced':
$stats['bounces'] = intval($event['total_count']);
break;
case 'complained':
$stats['complaints'] = intval($event['total_count']);
break;
case 'sent':
$stats['sent_count'] = intval($event['total_count']);
break;
case 'delivered':
$stats['delivered_count'] = intval($event['total_count']);
break;
}
}

if ($stats['sent_count'] === 0 && !empty($campaign->sent_count)) {
$stats['sent_count'] = intval($campaign->sent_count);
}

$stats['delivered_count'] = max(0, $stats['sent_count'] - $stats['bounces']);

if ($stats['sent_count'] > 0) {
$stats['open_rate'] = round(($stats['unique_opens'] / $stats['sent_count']) * 100, 2);
$stats['click_rate'] = round(($stats['unique_clicks'] / $stats['sent_count']) * 100, 2);
$stats['unsubscribe_rate'] = round(($stats['unsubscribes'] / $stats['sent_count']) * 100, 2);
$stats['bounce_rate'] = round(($stats['bounces'] / $stats['sent_count']) * 100, 2);
$stats['complaint_rate'] = round(($stats['complaints'] / $stats['sent_count']) * 100, 2);
}

if ($detailed) {
$stats['detailed'] = array(
'hourly_opens' => $this->get_hourly_stats($campaign_id, 'opened'),
'daily_opens' => $this->get_daily_stats($campaign_id, 'opened'),
'hourly_clicks' => $this->get_hourly_stats($campaign_id, 'clicked'),
'daily_clicks' => $this->get_daily_stats($campaign_id, 'clicked'),
'device_breakdown' => $this->get_device_breakdown($campaign_id),
'bounce_breakdown' => $this->get_bounce_breakdown($campaign_id),
'engagement_timeline' => $this->get_engagement_timeline($campaign_id),
'top_devices' => $this->get_top_devices($campaign_id, 5),
'top_countries' => $this->get_top_countries($campaign_id, 5)
);
}

wp_cache_set($cache_key, $stats, '', $this->cache_duration);

return $stats;
}

public function get_subscriber_analytics($subscriber_id) {
$cache_key = "ccsp_subscriber_analytics_{$subscriber_id}";
$cached = wp_cache_get($cache_key);

if ($cached !== false) {
return $cached;
}

$subscriber = $this->database->get_subscriber_by_id($subscriber_id);
if (!$subscriber) {
return null;
}

$engagement_stats = $this->wpdb->get_results($this->wpdb->prepare(
"SELECT
event_type,
COUNT(*) as count,
MAX(event_timestamp) as last_event
FROM {$this->wpdb->prefix}ccspmailer_analytics
WHERE subscriber_id = %d
GROUP BY event_type",
$subscriber_id
), ARRAY_A);

$stats = array(
'subscriber_id' => $subscriber_id,
'email' => $subscriber->email,
'first_name' => $subscriber->first_name,
'status' => $subscriber->status,
'subscribed_at' => $subscriber->subscribed_at,
'total_opens' => 0,
'total_clicks' => 0,
'total_unsubscribes' => 0,
'total_bounces' => 0,
'total_complaints' => 0,
'last_open' => null,
'last_click' => null,
'engagement_score' => 0,
'campaigns_received' => 0,
'campaigns_opened' => 0,
'campaigns_clicked' => 0
);

foreach ($engagement_stats as $event) {
switch ($event['event_type']) {
case 'opened':
$stats['total_opens'] = intval($event['count']);
$stats['last_open'] = $event['last_event'];
break;
case 'clicked':
$stats['total_clicks'] = intval($event['count']);
$stats['last_click'] = $event['last_event'];
break;
case 'unsubscribed':
$stats['total_unsubscribes'] = intval($event['count']);
break;
case 'bounced':
$stats['total_bounces'] = intval($event['count']);
break;
case 'complained':
$stats['total_complaints'] = intval($event['count']);
break;
}
}

$campaign_stats = $this->wpdb->get_row($this->wpdb->prepare(
"SELECT
COUNT(DISTINCT campaign_id) as campaigns_received,
COUNT(DISTINCT CASE WHEN event_type = 'opened' THEN campaign_id END) as campaigns_opened,
COUNT(DISTINCT CASE WHEN event_type = 'clicked' THEN campaign_id END) as campaigns_clicked
FROM {$this->wpdb->prefix}ccspmailer_analytics
WHERE subscriber_id = %d",
$subscriber_id
));

if ($campaign_stats) {
$stats['campaigns_received'] = intval($campaign_stats->campaigns_received);
$stats['campaigns_opened'] = intval($campaign_stats->campaigns_opened);
$stats['campaigns_clicked'] = intval($campaign_stats->campaigns_clicked);
}

$stats['engagement_score'] = $this->calculate_engagement_score($stats);

wp_cache_set($cache_key, $stats, '', $this->cache_duration);

return $stats;
}

public function get_overview_analytics($date_range = '30_days') {
$cache_key = "ccsp_overview_analytics_{$date_range}";
$cached = wp_cache_get($cache_key);

if ($cached !== false) {
return $cached;
}

$date_condition = $this->get_date_condition($date_range);

$subscriber_stats = $this->wpdb->get_row("
SELECT
COUNT(*) as total_subscribers,
COUNT(CASE WHEN status = 'active' THEN 1 END) as active_subscribers,
COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_subscribers,
COUNT(CASE WHEN status = 'unsubscribed' THEN 1 END) as unsubscribed,
COUNT(CASE WHEN status = 'bounced' THEN 1 END) as bounced,
COUNT(CASE WHEN status = 'complained' THEN 1 END) as complained,
COUNT(CASE WHEN subscribed_at >= DATE_SUB(NOW(), INTERVAL " . $this->get_interval($date_range) . " DAY) THEN 1 END) as new_subscribers
FROM {$this->wpdb->prefix}ccspmailer_subscribers
");

$campaign_stats = $this->wpdb->get_row("
SELECT
COUNT(*) as total_campaigns,
COUNT(CASE WHEN campaign_status = 'sent' THEN 1 END) as sent_campaigns,
COUNT(CASE WHEN campaign_status = 'draft' THEN 1 END) as draft_campaigns,
COUNT(CASE WHEN campaign_status = 'scheduled' THEN 1 END) as scheduled_campaigns,
SUM(CAST(sent_count AS UNSIGNED)) as total_emails_sent
FROM {$this->wpdb->prefix}ccspmailer_campaigns
WHERE created_at >= DATE_SUB(NOW(), INTERVAL " . $this->get_interval($date_range) . " DAY)
");

$engagement_stats = $this->wpdb->get_row("
SELECT
COUNT(CASE WHEN event_type = 'opened' THEN 1 END) as total_opens,
COUNT(DISTINCT CASE WHEN event_type = 'opened' THEN subscriber_id END) as unique_opens,
COUNT(CASE WHEN event_type = 'clicked' THEN 1 END) as total_clicks,
COUNT(DISTINCT CASE WHEN event_type = 'clicked' THEN subscriber_id END) as unique_clicks,
COUNT(CASE WHEN event_type = 'unsubscribed' THEN 1 END) as total_unsubscribes,
COUNT(CASE WHEN event_type = 'bounced' THEN 1 END) as total_bounces,
COUNT(CASE WHEN event_type = 'complained' THEN 1 END) as total_complaints
FROM {$this->wpdb->prefix}ccspmailer_analytics
WHERE event_timestamp >= DATE_SUB(NOW(), INTERVAL " . $this->get_interval($date_range) . " DAY)
");

$stats = array(
'date_range' => $date_range,
'subscribers' => array(
'total' => intval($subscriber_stats->total_subscribers ?? 0),
'active' => intval($subscriber_stats->active_subscribers ?? 0),
'pending' => intval($subscriber_stats->pending_subscribers ?? 0),
'unsubscribed' => intval($subscriber_stats->unsubscribed ?? 0),
'bounced' => intval($subscriber_stats->bounced ?? 0),
'complained' => intval($subscriber_stats->complained ?? 0),
'new_this_period' => intval($subscriber_stats->new_subscribers ?? 0)
),
'campaigns' => array(
'total' => intval($campaign_stats->total_campaigns ?? 0),
'sent' => intval($campaign_stats->sent_campaigns ?? 0),
'draft' => intval($campaign_stats->draft_campaigns ?? 0),
'scheduled' => intval($campaign_stats->scheduled_campaigns ?? 0),
'emails_sent' => intval($campaign_stats->total_emails_sent ?? 0)
),
'engagement' => array(
'total_opens' => intval($engagement_stats->total_opens ?? 0),
'unique_opens' => intval($engagement_stats->unique_opens ?? 0),
'total_clicks' => intval($engagement_stats->total_clicks ?? 0),
'unique_clicks' => intval($engagement_stats->unique_clicks ?? 0),
'unsubscribes' => intval($engagement_stats->total_unsubscribes ?? 0),
'bounces' => intval($engagement_stats->total_bounces ?? 0),
'complaints' => intval($engagement_stats->total_complaints ?? 0)
)
);

$emails_sent = $stats['campaigns']['emails_sent'];
if ($emails_sent > 0) {
$stats['rates'] = array(
'open_rate' => round(($stats['engagement']['unique_opens'] / $emails_sent) * 100, 2),
'click_rate' => round(($stats['engagement']['unique_clicks'] / $emails_sent) * 100, 2),
'unsubscribe_rate' => round(($stats['engagement']['unsubscribes'] / $emails_sent) * 100, 2),
'bounce_rate' => round(($stats['engagement']['bounces'] / $emails_sent) * 100, 2),
'complaint_rate' => round(($stats['engagement']['complaints'] / $emails_sent) * 100, 2)
);
} else {
$stats['rates'] = array(
'open_rate' => 0,
'click_rate' => 0,
'unsubscribe_rate' => 0,
'bounce_rate' => 0,
'complaint_rate' => 0
);
}

$stats['trends'] = $this->get_growth_trends($date_range);

$stats['top_campaigns'] = $this->get_top_campaigns(5, $date_range);

wp_cache_set($cache_key, $stats, '', $this->cache_duration);

return $stats;
}

public function get_realtime_stats() {

$stats = $this->wpdb->get_row("
SELECT
COUNT(CASE WHEN event_type = 'opened' AND event_timestamp >= DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN 1 END) as opens_24h,
COUNT(CASE WHEN event_type = 'clicked' AND event_timestamp >= DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN 1 END) as clicks_24h,
COUNT(CASE WHEN event_type = 'opened' AND event_timestamp >= DATE_SUB(NOW(), INTERVAL 1 HOUR) THEN 1 END) as opens_1h,
COUNT(CASE WHEN event_type = 'clicked' AND event_timestamp >= DATE_SUB(NOW(), INTERVAL 1 HOUR) THEN 1 END) as clicks_1h,
COUNT(CASE WHEN event_type = 'unsubscribed' AND event_timestamp >= DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN 1 END) as unsubscribes_24h,
COUNT(CASE WHEN event_type = 'sent' AND event_timestamp >= DATE_SUB(NOW(), INTERVAL 1 HOUR) THEN 1 END) as sent_1h
FROM {$this->wpdb->prefix}ccspmailer_analytics
");

$recent_activity = $this->wpdb->get_results("
SELECT
a.event_type,
a.event_timestamp,
s.email,
c.name as campaign_name
FROM {$this->wpdb->prefix}ccspmailer_analytics a
LEFT JOIN {$this->wpdb->prefix}ccspmailer_subscribers s ON a.subscriber_id = s.id
LEFT JOIN {$this->wpdb->prefix}ccspmailer_campaigns c ON a.campaign_id = c.id
WHERE a.event_timestamp >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
ORDER BY a.event_timestamp DESC
LIMIT 20
");

return array(
'opens_24h' => intval($stats->opens_24h ?? 0),
'clicks_24h' => intval($stats->clicks_24h ?? 0),
'opens_1h' => intval($stats->opens_1h ?? 0),
'clicks_1h' => intval($stats->clicks_1h ?? 0),
'unsubscribes_24h' => intval($stats->unsubscribes_24h ?? 0),
'sent_1h' => intval($stats->sent_1h ?? 0),
'recent_activity' => $recent_activity,
'timestamp' => current_time('mysql')
);
}

public function export_analytics($type, $format = 'csv', $filters = array()) {
switch ($type) {
case 'campaigns':
return $this->export_campaign_analytics($format, $filters);
case 'subscribers':
return $this->export_subscriber_analytics($format, $filters);
case 'engagement':
return $this->export_engagement_analytics($format, $filters);
default:
return false;
}
}

private function export_campaign_analytics($format, $filters) {
$where_conditions = array('1=1');
$where_values = array();

if (!empty($filters['date_from'])) {
$where_conditions[] = 'c.created_at >= %s';
$where_values[] = $filters['date_from'];
}

if (!empty($filters['date_to'])) {
$where_conditions[] = 'c.created_at <= %s';
$where_values[] = $filters['date_to'];
}

if (!empty($filters['status'])) {
$where_conditions[] = 'c.campaign_status = %s';
$where_values[] = $filters['status'];
}

$where_clause = implode(' AND ', $where_conditions);

$query = "
SELECT
c.id,
c.name,
c.campaign_type,
c.campaign_status,
c.created_at,
c.sent_at,
COUNT(DISTINCT CASE WHEN a.event_type = 'sent' THEN a.subscriber_id END) as sent_count,
COUNT(CASE WHEN a.event_type = 'opened' THEN 1 END) as open_count,
COUNT(DISTINCT CASE WHEN a.event_type = 'opened' THEN a.subscriber_id END) as unique_opens,
COUNT(CASE WHEN a.event_type = 'clicked' THEN 1 END) as click_count,
COUNT(DISTINCT CASE WHEN a.event_type = 'clicked' THEN a.subscriber_id END) as unique_clicks,
COUNT(CASE WHEN a.event_type = 'unsubscribed' THEN 1 END) as unsubscribes,
COUNT(CASE WHEN a.event_type = 'bounced' THEN 1 END) as bounces,
COUNT(CASE WHEN a.event_type = 'complained' THEN 1 END) as complaints
FROM {$this->wpdb->prefix}ccspmailer_campaigns c
LEFT JOIN {$this->wpdb->prefix}ccspmailer_analytics a ON c.id = a.campaign_id
WHERE {$where_clause}
GROUP BY c.id
ORDER BY c.created_at DESC
";

if (!empty($where_values)) {
$campaigns = $this->wpdb->get_results($this->wpdb->prepare($query, ...$where_values), ARRAY_A);
} else {
$campaigns = $this->wpdb->get_results($query, ARRAY_A);
}

foreach ($campaigns as &$campaign) {
$sent_count = intval($campaign['sent_count']);
if ($sent_count > 0) {
$campaign['open_rate'] = round((intval($campaign['unique_opens']) / $sent_count) * 100, 2);
$campaign['click_rate'] = round((intval($campaign['unique_clicks']) / $sent_count) * 100, 2);
$campaign['unsubscribe_rate'] = round((intval($campaign['unsubscribes']) / $sent_count) * 100, 2);
$campaign['bounce_rate'] = round((intval($campaign['bounces']) / $sent_count) * 100, 2);
$campaign['complaint_rate'] = round((intval($campaign['complaints']) / $sent_count) * 100, 2);
} else {
$campaign['open_rate'] = 0;
$campaign['click_rate'] = 0;
$campaign['unsubscribe_rate'] = 0;
$campaign['bounce_rate'] = 0;
$campaign['complaint_rate'] = 0;
}
}

return $this->format_export_data($campaigns, $format, 'campaign_analytics');
}

private function record_tracking_event($event_type, $data) {
return $this->wpdb->insert(
$this->wpdb->prefix . 'ccspmailer_analytics',
array(
'campaign_id' => $data['campaign_id'] ?? 0,
'subscriber_id' => $data['subscriber_id'] ?? 0,
'event_type' => $event_type,
'ip_address' => $data['ip_address'] ?? '',
'user_agent' => mb_substr($data['user_agent'] ?? '', 0, 512),
'device_type' => $data['device_type'] ?? '',
'country_code' => $data['country_code'] ?? '',
'bounce_type' => $data['bounce_type'] ?? '',
'event_data' => !empty($data['event_data']) ? wp_json_encode($data['event_data']) : null,
'event_timestamp' => $data['event_timestamp'] ?? current_time('mysql'),
'created_at' => current_time('mysql')
)
);
}

private function record_url_metric($campaign_id, $subscriber_id, $url, $type) {
return $this->wpdb->insert(
$this->wpdb->prefix . 'ccspmailer_campaign_url_metrics',
array(
'campaign_id' => $campaign_id,
'subscriber_id' => $subscriber_id,
'type' => $type,
'ip_address' => $this->get_client_ip(),
'user_agent' => mb_substr($this->get_user_agent(), 0, 512),
'device_type' => $this->detect_device_type(),
'country' => $this->get_country_from_ip($this->get_client_ip()),
'event_timestamp' => current_time('mysql'),
'created_at' => current_time('mysql')
)
);
}

private function get_hourly_stats($campaign_id, $event_type, $hours = 24) {
return $this->wpdb->get_results($this->wpdb->prepare(
"SELECT
HOUR(event_timestamp) as hour,
COUNT(*) as count
FROM {$this->wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d
AND event_type = %s
AND event_timestamp >= DATE_SUB(NOW(), INTERVAL %d HOUR)
GROUP BY HOUR(event_timestamp)
ORDER BY hour",
$campaign_id,
$event_type,
$hours
), ARRAY_A);
}

private function get_daily_stats($campaign_id, $event_type, $days = 30) {
return $this->wpdb->get_results($this->wpdb->prepare(
"SELECT
DATE(event_timestamp) as date,
COUNT(*) as count
FROM {$this->wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d
AND event_type = %s
AND event_timestamp >= DATE_SUB(NOW(), INTERVAL %d DAY)
GROUP BY DATE(event_timestamp)
ORDER BY date",
$campaign_id,
$event_type,
$days
), ARRAY_A);
}

private function get_device_breakdown($campaign_id) {
return $this->wpdb->get_results($this->wpdb->prepare(
"SELECT
device_type,
COUNT(*) as count,
COUNT(DISTINCT subscriber_id) as unique_users
FROM {$this->wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d
AND event_type IN ('opened', 'clicked')
AND device_type IS NOT NULL
GROUP BY device_type
ORDER BY count DESC",
$campaign_id
), ARRAY_A);
}

private function get_bounce_breakdown($campaign_id) {
return $this->wpdb->get_results($this->wpdb->prepare(
"SELECT
bounce_type,
COUNT(*) as count
FROM {$this->wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d
AND event_type = 'bounced'
AND bounce_type IS NOT NULL
GROUP BY bounce_type",
$campaign_id
), ARRAY_A);
}

private function get_top_devices($campaign_id, $limit = 5) {
return $this->wpdb->get_results($this->wpdb->prepare(
"SELECT
device_type,
COUNT(*) as count
FROM {$this->wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d
AND device_type IS NOT NULL
GROUP BY device_type
ORDER BY count DESC
LIMIT %d",
$campaign_id,
$limit
), ARRAY_A);
}

private function get_top_countries($campaign_id, $limit = 5) {
return $this->wpdb->get_results($this->wpdb->prepare(
"SELECT
country_code,
COUNT(*) as count
FROM {$this->wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d
AND country_code IS NOT NULL
GROUP BY country_code
ORDER BY count DESC
LIMIT %d",
$campaign_id,
$limit
), ARRAY_A);
}

private function get_engagement_timeline($campaign_id) {
return $this->wpdb->get_results($this->wpdb->prepare(
"SELECT
event_type,
DATE(event_timestamp) as date,
HOUR(event_timestamp) as hour,
COUNT(*) as count
FROM {$this->wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d
GROUP BY event_type, DATE(event_timestamp), HOUR(event_timestamp)
ORDER BY date, hour",
$campaign_id
), ARRAY_A);
}

private function get_growth_trends($date_range) {
$interval = $this->get_interval($date_range);

return $this->wpdb->get_results("
SELECT
DATE(subscribed_at) as date,
COUNT(*) as new_subscribers
FROM {$this->wpdb->prefix}ccspmailer_subscribers
WHERE subscribed_at >= DATE_SUB(NOW(), INTERVAL {$interval} DAY)
GROUP BY DATE(subscribed_at)
ORDER BY date
", ARRAY_A);
}

private function get_top_campaigns($limit = 5, $date_range = '30_days') {
$interval = $this->get_interval($date_range);

return $this->wpdb->get_results($this->wpdb->prepare(
"SELECT
c.id,
c.name,
COUNT(DISTINCT CASE WHEN a.event_type = 'sent' THEN a.subscriber_id END) as sent_count,
COUNT(CASE WHEN a.event_type = 'opened' THEN 1 END) as opens,
COUNT(CASE WHEN a.event_type = 'clicked' THEN 1 END) as clicks,
ROUND((COUNT(DISTINCT CASE WHEN a.event_type = 'opened' THEN a.subscriber_id END) / COUNT(DISTINCT CASE WHEN a.event_type = 'sent' THEN a.subscriber_id END)) * 100, 2) as open_rate
FROM {$this->wpdb->prefix}ccspmailer_campaigns c
LEFT JOIN {$this->wpdb->prefix}ccspmailer_analytics a ON c.id = a.campaign_id
WHERE c.campaign_status = 'sent' AND c.created_at >= DATE_SUB(NOW(), INTERVAL {$interval} DAY)
GROUP BY c.id
ORDER BY open_rate DESC
LIMIT %d",
$limit
), ARRAY_A);
}

private function calculate_engagement_score($stats) {
$score = 0;

if ($stats['campaigns_received'] > 0) {
$open_rate = ($stats['campaigns_opened'] / $stats['campaigns_received']) * 100;
$score += min(40, $open_rate * 0.4);
}

if ($stats['campaigns_received'] > 0) {
$click_rate = ($stats['campaigns_clicked'] / $stats['campaigns_received']) * 100;
$score += min(30, $click_rate * 0.6);
}

if ($stats['last_open'] || $stats['last_click']) {
$last_activity = max($stats['last_open'], $stats['last_click']);
$days_since = (time() - strtotime($last_activity)) / (24 * 60 * 60);

if ($days_since <= 7) {
$score += 20;
} elseif ($days_since <= 30) {
$score += 15;
} elseif ($days_since <= 90) {
$score += 10;
}
}

$total_interactions = $stats['total_opens'] + $stats['total_clicks'];
if ($total_interactions >= 50) {
$score += 10;
} elseif ($total_interactions >= 20) {
$score += 7;
} elseif ($total_interactions >= 10) {
$score += 5;
}

if ($stats['total_bounces'] > 0) {
$score -= ($stats['total_bounces'] * 5);
}

if ($stats['total_complaints'] > 0) {
$score -= ($stats['total_complaints'] * 10);
}

return max(0, min(100, round($score)));
}

private function output_tracking_pixel() {
header('Content-Type: image/gif');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Static 1x1 transparent tracking pixel binary output.
echo base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
exit;
}

private function get_client_ip() {
if (
!isset($_SERVER['REMOTE_ADDR'])
|| !is_string($_SERVER['REMOTE_ADDR'])
) {
return '';
}

$ip = trim(wp_unslash($_SERVER['REMOTE_ADDR']));

return filter_var($ip, FILTER_VALIDATE_IP) !== false
? $ip
: '';
}

private function get_user_agent() {
if (
!isset($_SERVER['HTTP_USER_AGENT'])
|| !is_string($_SERVER['HTTP_USER_AGENT'])
) {
return '';
}

$user_agent = sanitize_text_field(
wp_unslash($_SERVER['HTTP_USER_AGENT'])
);

return substr($user_agent, 0, 512);
}

private function detect_device_type() {
$user_agent = $this->get_user_agent();

if (preg_match('/mobile|android|iphone|ipod|phone/i', $user_agent)) {
return 'mobile';
} elseif (preg_match('/tablet|ipad|kindle/i', $user_agent)) {
return 'tablet';
} elseif (preg_match('/bot|crawler|spider/i', $user_agent)) {
return 'bot';
} else {
return 'desktop';
}
}

private function get_country_from_ip($ip) {

return '';
}

private function get_date_condition($date_range) {
switch ($date_range) {
case '7_days':
return "event_timestamp >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
case '30_days':
return "event_timestamp >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
case '90_days':
return "event_timestamp >= DATE_SUB(NOW(), INTERVAL 90 DAY)";
case '1_year':
return "event_timestamp >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
default:
return "event_timestamp >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
}
}

private function get_interval($date_range) {
switch ($date_range) {
case '7_days':
return 7;
case '30_days':
return 30;
case '90_days':
return 90;
case '1_year':
return 365;
default:
return 30;
}
}

private function format_export_data($data, $format, $filename) {
switch ($format) {
case 'csv':
return $this->export_to_csv($data, $filename);
case 'json':
return $this->export_to_json($data, $filename);
default:
return false;
}
}

private function export_to_csv($data, $filename) {
if (empty($data)) {
return false;
}

$upload_dir = wp_upload_dir();
$file_path = $upload_dir['path'] . '/' . $filename . '_' . gmdate('Y-m-d_H-i-s') . '.csv';
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming local file for line-by-line parsing.
$file = fopen($file_path, 'w');

fputcsv($file, array_keys($data[0]));

foreach ($data as $row) {
fputcsv($file, $row);
}
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.
fclose($file);

return $file_path;
}

private function export_to_json($data, $filename) {
$upload_dir = wp_upload_dir();
$file_path = $upload_dir['path'] . '/' . $filename . '_' . gmdate('Y-m-d_H-i-s') . '.json';

file_put_contents($file_path, wp_json_encode($data, JSON_PRETTY_PRINT));

return $file_path;
}

private function export_subscriber_analytics($format, $filters) {
$where_conditions = array('1=1');
$where_values = array();

if (!empty($filters['status'])) {
$where_conditions[] = 's.status = %s';
$where_values[] = $filters['status'];
}

if (!empty($filters['min_engagement'])) {
$where_conditions[] = 's.engagement_score >= %d';
$where_values[] = intval($filters['min_engagement']);
}

$where_clause = implode(' AND ', $where_conditions);

$query = "
SELECT
s.id,
s.email,
s.first_name,
s.status,
s.subscribed_at,
COUNT(DISTINCT CASE WHEN a.event_type = 'opened' THEN a.campaign_id END) as campaigns_opened,
COUNT(CASE WHEN a.event_type = 'opened' THEN 1 END) as total_opens,
COUNT(CASE WHEN a.event_type = 'clicked' THEN 1 END) as total_clicks,
MAX(CASE WHEN a.event_type = 'opened' THEN a.event_timestamp END) as last_open
FROM {$this->wpdb->prefix}ccspmailer_subscribers s
LEFT JOIN {$this->wpdb->prefix}ccspmailer_analytics a ON s.id = a.subscriber_id
WHERE {$where_clause}
GROUP BY s.id
ORDER BY last_open DESC
";

if (!empty($where_values)) {
$subscribers = $this->wpdb->get_results($this->wpdb->prepare($query, ...$where_values), ARRAY_A);
} else {
$subscribers = $this->wpdb->get_results($query, ARRAY_A);
}

return $this->format_export_data($subscribers, $format, 'subscriber_analytics');
}

private function export_engagement_analytics($format, $filters) {
$where_conditions = array('1=1');
$where_values = array();

if (!empty($filters['date_from'])) {
$where_conditions[] = 'a.event_timestamp >= %s';
$where_values[] = $filters['date_from'];
}

if (!empty($filters['date_to'])) {
$where_conditions[] = 'a.event_timestamp <= %s';
$where_values[] = $filters['date_to'];
}

if (!empty($filters['event_type'])) {
$where_conditions[] = 'a.event_type = %s';
$where_values[] = $filters['event_type'];
}

$where_clause = implode(' AND ', $where_conditions);

$query = "
SELECT
a.event_type,
a.event_timestamp,
c.name as campaign_name,
s.email as subscriber_email,
a.device_type,
a.country_code
FROM {$this->wpdb->prefix}ccspmailer_analytics a
LEFT JOIN {$this->wpdb->prefix}ccspmailer_campaigns c ON a.campaign_id = c.id
LEFT JOIN {$this->wpdb->prefix}ccspmailer_subscribers s ON a.subscriber_id = s.id
WHERE {$where_clause}
ORDER BY a.event_timestamp DESC
";

if (!empty($where_values)) {
$events = $this->wpdb->get_results($this->wpdb->prepare($query, ...$where_values), ARRAY_A);
} else {
$events = $this->wpdb->get_results($query, ARRAY_A);
}

return $this->format_export_data($events, $format, 'engagement_analytics');
}

public function ajax_get_analytics_data() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_die('Unauthorized');
}

$type = sanitize_text_field($_POST['type']);
$id = intval($_POST['id'] ?? 0);
$date_range = sanitize_text_field($_POST['date_range'] ?? '30_days');

switch ($type) {
case 'campaign':
$data = $this->get_campaign_analytics($id, true);
break;
case 'subscriber':
$data = $this->get_subscriber_analytics($id);
break;
case 'overview':
$data = $this->get_overview_analytics($date_range);
break;
default:
wp_send_json_error('Invalid analytics type');
return;
}

if ($data) {
wp_send_json_success($data);
} else {
wp_send_json_error('No data found');
}
}

public function ajax_get_realtime_stats() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_die('Unauthorized');
}

$stats = $this->get_realtime_stats();
wp_send_json_success($stats);
}

public function ajax_export_analytics() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_die('Unauthorized');
}

$type = sanitize_text_field($_POST['type']);
$format = sanitize_text_field($_POST['format'] ?? 'csv');
$filters = $_POST['filters'] ?? array();

$file_path = $this->export_analytics($type, $format, $filters);

if ($file_path) {
$upload_dir = wp_upload_dir();
$file_url = str_replace($upload_dir['path'], $upload_dir['url'], $file_path);

wp_send_json_success(array(
'download_url' => $file_url,
'filename' => basename($file_path)
));
} else {
wp_send_json_error('Export failed');
}
}

public function cleanup_old_tracking_data() {
$retention_days = intval(get_option('ccspmailer_analytics_retention_days', 365));

if ($retention_days > 0) {
$this->wpdb->query($this->wpdb->prepare(
"DELETE FROM {$this->wpdb->prefix}ccspmailer_analytics
WHERE event_timestamp < DATE_SUB(NOW(), INTERVAL %d DAY)",
$retention_days
));

$this->wpdb->query($this->wpdb->prepare(
"DELETE FROM {$this->wpdb->prefix}ccspmailer_campaign_url_metrics
WHERE event_timestamp < DATE_SUB(NOW(), INTERVAL %d DAY)",
$retention_days
));
}
}

// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter

}