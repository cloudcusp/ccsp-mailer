<?php

if (!defined('ABSPATH')) {
exit;
}
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin database tables and dynamically constructed prepared SQL queries.

class CCSP_Email_Recipient_Pane
{
public function __construct()
{
add_action('wp_ajax_ccspmailer_admin_recipient_pane', array($this, 'handle_email_recipient_pane'));
}

public function handle_email_recipient_pane()
{

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

ccsp_log('[Recipient Pane] Handling AJAX request: ' . print_r($_REQUEST, true));

if (!current_user_can('manage_options')) {
wp_send_json_error('Unauthorized', 403);
return;
}

$action = '';

if (isset($_POST['admin_emailrecipient_action'])) {
$action = sanitize_text_field(wp_unslash($_POST['admin_emailrecipient_action']));
} elseif (isset($_GET['admin_emailrecipient_action'])) {
$action = sanitize_text_field(wp_unslash($_GET['admin_emailrecipient_action']));
}

switch ($action) {
case 'glbl_fltr_get_audience_meta':
$this->glbl_fltr_get_audience_meta();
break;

case 'glbl_fltr_calculate_recipients':
$this->glbl_fltr_calculate_recipients();
break;

case 'glbl_fltr_get_preview_recipients':
$this->glbl_fltr_get_preview_recipients();
break;

default:
wp_send_json_error('Invalid Email Recipient Action', 400);
break;
}
}

public function glbl_fltr_get_audience_meta() {
if (!current_user_can('manage_options')) {
wp_send_json_error('Unauthorized', 403);
return;
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$total_available = intval($wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_subscribers"));
$active = intval($wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_subscribers WHERE status = 'active'"));

$lists = $wpdb->get_results(
"SELECT l.id, l.name, COUNT(DISTINCT sl.subscriber_id) AS subscriber_count
FROM {$wpdb->prefix}ccspmailer_lists l
LEFT JOIN {$wpdb->prefix}ccspmailer_subscriber_lists sl ON sl.list_id = l.id
WHERE l.type = 'list'
GROUP BY l.id, l.name
ORDER BY l.name ASC",
ARRAY_A
);

$tags = $wpdb->get_results("
SELECT id, name
FROM {$wpdb->prefix}ccspmailer_tags
WHERE is_system = 0
ORDER BY name ASC
", ARRAY_A);

foreach ($tags as &$tag) {
$tag['subscriber_count'] = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(DISTINCT subscriber_id) FROM {$wpdb->prefix}ccspmailer_subscriber_tags WHERE tag_id = %d",
$tag['id']
)));
}
unset($tag);

$companies = $wpdb->get_results("
SELECT id, company_name AS name
FROM {$wpdb->prefix}ccspmailer_companies
ORDER BY company_name ASC
", ARRAY_A);

$segments = $wpdb->get_results("
SELECT id, name, description,
COALESCE(subscriber_count, 0) AS subscriber_count,
DATE(updated_at) AS last_updated
FROM {$wpdb->prefix}ccspmailer_lists
WHERE type = 'segment'
ORDER BY name ASC
", ARRAY_A);

$status_rows = $wpdb->get_results("
SELECT status, COUNT(*) AS count
FROM {$wpdb->prefix}ccspmailer_subscribers
GROUP BY status
", ARRAY_A);

$status_map = array(
'active' => array('name' => 'Active', 'icon' => 'fa-check-circle', 'color' => '#10b981'),
'subscribed' => array('name' => 'Subscribed', 'icon' => 'fa-check-circle', 'color' => '#3b82f6'),
'bounced' => array('name' => 'Bounced', 'icon' => 'fa-exclamation-triangle', 'color' => '#f59e0b'),
'complained' => array('name' => 'Complained', 'icon' => 'fa-ban', 'color' => '#ef4444'),
'unsubscribed' => array('name' => 'Unsubscribed', 'icon' => 'fa-user-slash', 'color' => '#6b7280'),
'admin_unsubscribed' => array('name' => 'Admin Unsubscribed', 'icon' => 'fa-user-slash', 'color' => '#6b7280'),
'pending' => array('name' => 'Pending', 'icon' => 'fa-clock', 'color' => '#3b82f6')
);

$subscription_statuses = array();

foreach ($status_rows as $row) {
if (!isset($status_map[$row['status']])) {
continue;
}

$subscription_statuses[] = $status_map[$row['status']] + array(
'id' => $row['status'],
'count' => (int) $row['count']
);
}

$contact_types = $wpdb->get_results("
SELECT DISTINCT contact_type
FROM {$wpdb->prefix}ccspmailer_subscribers
WHERE contact_type <> ''
ORDER BY contact_type ASC
", ARRAY_A);

$contact_types = array_map(function ($row) {
return array('label' => ucfirst($row['contact_type']), 'value' => $row['contact_type']);
}, $contact_types);

$countries = $wpdb->get_results("
SELECT DISTINCT COALESCE(country_code, country) AS value,
COALESCE(country, country_code) AS label
FROM {$wpdb->prefix}ccspmailer_subscribers
WHERE COALESCE(country_code, country) <> ''
ORDER BY value ASC
LIMIT 50000
", ARRAY_A);

$countries = array_map(function ($row) {
return array('label' => $row['label'], 'value' => $row['value']);
}, $countries);

$languages = $wpdb->get_results("
SELECT DISTINCT language AS label, language_code AS value
FROM {$wpdb->prefix}ccspmailer_subscribers
WHERE language <> ''
ORDER BY language ASC
LIMIT 50000
", ARRAY_A);

$languages = array_map(function ($row) {
return array('label' => $row['label'], 'value' => $row['value']);
}, $languages);

$sources = $wpdb->get_results("
SELECT DISTINCT referrer AS value
FROM {$wpdb->prefix}ccspmailer_subscribers
WHERE referrer <> ''
ORDER BY value ASC
LIMIT 50000
", ARRAY_A);

$sources = array_map(function ($row) {
return array('label' => $row['value'], 'value' => $row['value']);
}, $sources);

$domains = $wpdb->get_results("
SELECT DISTINCT LOWER(SUBSTRING_INDEX(email, '@', -1)) AS domain
FROM {$wpdb->prefix}ccspmailer_subscribers
WHERE email LIKE '%@%'
GROUP BY domain
ORDER BY COUNT(*) DESC
LIMIT 50000
", ARRAY_A);

$domains = array_map(function ($row) {
return $row['domain'];
}, $domains);

$ccspmailer_db = class_exists('CCSP_Mailer_Database') ? new CCSP_Mailer_Database() : null;

$ccspmailer_dynamic_pref_options = array(
'email_categories' => array(),
'topics_interests' => array(),
'product_interests' => array(),
);

if ($ccspmailer_db) {
$ccspmailer_dynamic_pref_options['email_categories'] =
$ccspmailer_db->get_setting_op('userperf_email_categories');

$ccspmailer_dynamic_pref_options['topics_interests'] =
$ccspmailer_db->get_setting_op('userperf_topic_interests');

$ccspmailer_dynamic_pref_options['product_interests'] =
$ccspmailer_db->get_setting_op('userperf_product_interests');

}
else{
$ccspmailer_dynamic_pref_options['email_categories'] = array(
array('label' => 'Newsletters', 'value' => 'newsletters'),
array('label' => 'Promotions', 'value' => 'promotions')
);

$ccspmailer_dynamic_pref_options['topics_interests'] = array(
array('label' => 'Technology', 'value' => 'technology'),
array('label' => 'Health', 'value' => 'health')
);

$ccspmailer_dynamic_pref_options['product_interests'] = array(
array('label' => 'Product A', 'value' => 'product_a'),
array('label' => 'Product B', 'value' => 'product_b')
);
}

$email_categories = (
is_array($ccspmailer_dynamic_pref_options)
&& isset($ccspmailer_dynamic_pref_options['email_categories'])
&& is_array($ccspmailer_dynamic_pref_options['email_categories'])
)
? $ccspmailer_dynamic_pref_options['email_categories']
: [];

$topics_interests = (
is_array($ccspmailer_dynamic_pref_options)
&& isset($ccspmailer_dynamic_pref_options['topics_interests'])
&& is_array($ccspmailer_dynamic_pref_options['topics_interests'])
)
? $ccspmailer_dynamic_pref_options['topics_interests']
: [];

$product_interests = (
is_array($ccspmailer_dynamic_pref_options)
&& isset($ccspmailer_dynamic_pref_options['product_interests'])
&& is_array($ccspmailer_dynamic_pref_options['product_interests'])
)
? $ccspmailer_dynamic_pref_options['product_interests']
: [];

$active_email_categories = array_filter($email_categories, function ($item) {
return is_array($item) && (($item['status'] ?? '') === 'enabled');
});

$active_topics_interests = array_filter($topics_interests, function ($item) {
return is_array($item) && (($item['status'] ?? '') === 'enabled');
});

$active_product_interests = array_filter($product_interests, function ($item) {
return is_array($item) && (($item['status'] ?? '') === 'enabled');
});

wp_send_json_success(array(
'total_available' => $total_available,
'active' => $active,
'lists' => $lists ?: array(),
'tags' => $tags ?: array(),
'companies' => $companies ?: array(),
'segments' => $segments ?: array(),
'subscription_statuses' => $subscription_statuses,
'advanced_options' => array(
'contact_types' => !empty($contact_types) ? $contact_types : array(
array('label' => 'Lead', 'value' => 'lead'),
array('label' => 'Customer', 'value' => 'customer')
),
'countries' => !empty($countries) ? $countries : array(
array('label' => 'United States', 'value' => 'US'),
array('label' => 'United Kingdom', 'value' => 'UK')
),
'languages' => !empty($languages) ? $languages : array(
array('label' => 'English', 'value' => 'en'),
array('label' => 'Spanish', 'value' => 'es')
),
'sources' => !empty($sources) ? $sources : array(
array('label' => 'Website Form', 'value' => 'website'),
array('label' => 'Admin Import', 'value' => 'admin_import')
),
'email_domains' => !empty($domains) ? $domains : array('gmail.com', 'yahoo.com', 'company.com'),
'user_preferences' => array(
'email_categories' => array_values($active_email_categories),
'topics_interests' => array_values($active_topics_interests),
'product_interests' => array_values($active_product_interests)
)

)
));
}

private function normalize_recipient_pane_payload_af() {

$raw_payload = isset($_POST['payload']) && is_string($_POST['payload'])
? wp_unslash($_POST['payload'])
: '';

if (strlen($raw_payload) > 65536) {
return array();
}

// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON is decoded as structured data; this method allowlists fields, validates types, and sanitizes/coerces each accepted value below.
$payload = json_decode($raw_payload, true, 32);

if (json_last_error() !== JSON_ERROR_NONE || !is_array($payload)) {
$payload = array();
}

if (!is_array($payload)) {
$payload = array();
}

$primary = $payload['primary_filter'] ?? array();
$secondary = $payload['secondary_filter'] ?? array();

$active_tab = sanitize_text_field($payload['active_tab'] ?? $primary['active_tab'] ?? 'lists_tags');
$active_tab = in_array($active_tab, array('lists_tags', 'segments', 'subscription', 'engagement', 'advanced'), true) ? $active_tab : 'lists_tags';

$normalized = array(
'active_tab' => $active_tab,
'primary_filter' => array(
'lists_tags' => array(
'enabled' => false,
'lists' => array(
'include' => array('operator' => 'any', 'items' => array()),
'exclude' => array('operator' => 'any', 'items' => array())
),
'tags' => array(
'include' => array('operator' => 'any', 'items' => array()),
'exclude' => array('operator' => 'any', 'items' => array())
),
'companies' => array(
'include' => array('operator' => 'any', 'items' => array()),
'exclude' => array('operator' => 'any', 'items' => array())
)
),
'segments' => array(
'enabled' => false,
'segment_ids' => array(),
'logic' => 'or',
'exclude' => false
),
'subscription' => array(
'enabled' => false,
'statuses' => array()
),
'engagement' => array(
'enabled' => false,
'opens' => array('enabled' => false, 'value' => 30, 'unit' => 'days'),
'clicks' => array('enabled' => false, 'value' => 60, 'unit' => 'days'),
'no_engagement' => array('enabled' => false, 'value' => 90, 'unit' => 'days'),
'last_active' => array('enabled' => false, 'value' => 30, 'unit' => 'days'),
'score_min' => array('enabled' => false, 'value' => 0)
),
'advanced' => array(
'enabled' => false,
'contact_type' => array(),
'country' => array(),
'language' => array(),
'source' => array(),
'date_added_range' => null,
'email_domain' => array()
)
),
'secondary_filter' => array(
'enabled' => false,
'preferences' => array(
'email_categories' => array(),
'topics_of_interest' => array(),
'product_interests' => array(),
'match_mode' => 'any',
'missing_handling' => 'include'
)
)
);

if (!empty($primary['lists_tags']) && is_array($primary['lists_tags'])) {
$lists_tags = $primary['lists_tags'];
$normalized['primary_filter']['lists_tags']['enabled'] = !empty($lists_tags['enabled']);

foreach (array('lists', 'tags', 'companies') as $category) {
if (empty($lists_tags[$category]) || !is_array($lists_tags[$category])) {
continue;
}

foreach (array('include', 'exclude') as $direction) {
$values = $lists_tags[$category][$direction] ?? array();

if (!is_array($values)) {
continue;
}

$items = array();
if (!empty($values['items']) && is_array($values['items'])) {
$items = array_values(array_filter(array_map('absint', $values['items'])));
}

$normalized['primary_filter']['lists_tags'][$category][$direction] = array(
'operator' => sanitize_text_field($values['operator'] ?? 'any'),
'items' => $items
);
}
}
}

if (!empty($primary['segments']) && is_array($primary['segments'])) {
$segments = $primary['segments'];
$normalized['primary_filter']['segments']['enabled'] = !empty($segments['enabled']);
$normalized['primary_filter']['segments']['segment_ids'] = is_array($segments['segment_ids']) ? array_values(array_filter(array_map('absint', $segments['segment_ids']))) : array();
$normalized['primary_filter']['segments']['logic'] = sanitize_text_field($segments['logic'] ?? 'or');
$normalized['primary_filter']['segments']['exclude'] = !empty($segments['exclude']);
}

if (!empty($primary['subscription']) && is_array($primary['subscription'])) {
$subscription = $primary['subscription'];
$normalized['primary_filter']['subscription']['enabled'] = !empty($subscription['enabled']);
$normalized['primary_filter']['subscription']['statuses'] = is_array($subscription['statuses']) ? array_values(array_filter(array_map('sanitize_text_field', $subscription['statuses']))) : array();
}

if (!empty($primary['engagement']) && is_array($primary['engagement'])) {
$engagement = $primary['engagement'];
$normalized['primary_filter']['engagement']['enabled'] = !empty($engagement['enabled']);

foreach (array('opens', 'clicks', 'no_engagement', 'last_active', 'score_min') as $key) {
if (!empty($engagement[$key]) && is_array($engagement[$key])) {
$normalized['primary_filter']['engagement'][$key] = array(
'enabled' => !empty($engagement[$key]['enabled']),
'value' => isset($engagement[$key]['value']) ? intval($engagement[$key]['value']) : 0,
'unit' => sanitize_text_field($engagement[$key]['unit'] ?? 'days')
);
}
}
}

if (!empty($primary['advanced']) && is_array($primary['advanced'])) {
$advanced = $primary['advanced'];
$normalized['primary_filter']['advanced']['enabled'] = !empty($advanced['enabled']);
$normalized['primary_filter']['advanced']['contact_type'] = is_array($advanced['contact_type']) ? array_values(array_filter(array_map('sanitize_text_field', $advanced['contact_type']))) : array();
$normalized['primary_filter']['advanced']['country'] = is_array($advanced['country']) ? array_values(array_filter(array_map('sanitize_text_field', $advanced['country']))) : array();
$normalized['primary_filter']['advanced']['language'] = is_array($advanced['language']) ? array_values(array_filter(array_map('sanitize_text_field', $advanced['language']))) : array();
$normalized['primary_filter']['advanced']['source'] = is_array($advanced['source']) ? array_values(array_filter(array_map('sanitize_text_field', $advanced['source']))) : array();
$normalized['primary_filter']['advanced']['email_domain'] = is_array($advanced['email_domain']) ? array_values(array_filter(array_map('sanitize_text_field', $advanced['email_domain']))) : array();

if (!empty($advanced['date_added_range']) && is_array($advanced['date_added_range'])) {
$normalized['primary_filter']['advanced']['date_added_range'] = array_map('sanitize_text_field', array_slice($advanced['date_added_range'], 0, 2));
}
}

if (isset($secondary['enabled'])) {
$normalized['secondary_filter']['enabled'] = !empty($secondary['enabled']);
}

if (!empty($secondary['preferences']) && is_array($secondary['preferences'])) {
$preferences = $secondary['preferences'];
$normalized['secondary_filter']['preferences']['email_categories'] = is_array($preferences['email_categories']) ? array_values(array_filter(array_map('sanitize_text_field', $preferences['email_categories']))) : array();
$normalized['secondary_filter']['preferences']['topics_of_interest'] = is_array($preferences['topics_of_interest']) ? array_values(array_filter(array_map('sanitize_text_field', $preferences['topics_of_interest']))) : array();
$normalized['secondary_filter']['preferences']['product_interests'] = is_array($preferences['product_interests']) ? array_values(array_filter(array_map('sanitize_text_field', $preferences['product_interests']))) : array();
$normalized['secondary_filter']['preferences']['match_mode'] = sanitize_text_field($preferences['match_mode'] ?? 'any');
$normalized['secondary_filter']['preferences']['missing_handling'] = sanitize_text_field($preferences['missing_handling'] ?? 'include');
}

return $normalized;
}

private function resolve_subscriber_membership_ids_af($wpdb, $table, $column, $items, $operator = 'any', $exclude = false, $subscriber_ids = array()) {

$items = array_values(array_filter(array_map('absint', (array) $items)));
if (empty($items)) {
return array();
}

$item_sql = implode(',', $items);
$base_ids = array_values(array_unique(array_map('intval', (array) $subscriber_ids)));

if ($exclude) {
$query = "
SELECT DISTINCT subscriber_id
FROM {$wpdb->prefix}{$table}
WHERE {$column} IN ({$item_sql})
";
} else {
$query = "
SELECT DISTINCT subscriber_id
FROM {$wpdb->prefix}{$table}
WHERE {$column} IN ({$item_sql})
";
}

$matched_ids = array_map('intval', $wpdb->get_col($query));

if (!empty($base_ids)) {
$matched_ids = array_values(array_intersect($base_ids, $matched_ids));
}

return $matched_ids;
}

private function resolve_company_membership_ids_af($wpdb, $company_ids, $operator = 'any', $exclude = false, $subscriber_ids = array()) {

$company_ids = array_values(array_filter(array_map('absint', (array) $company_ids)));
if (empty($company_ids)) {
return array();
}

$base_ids = array_values(array_unique(array_map('intval', (array) $subscriber_ids)));
$clauses = array();
$params = array();

foreach ($company_ids as $company_id) {
$clauses[] = 'JSON_CONTAINS(s.company_ids, %s)';
$params[] = wp_json_encode((int) $company_id);
}

if ($exclude) {
$where_sql = 'NOT (' . implode(' OR ', $clauses) . ')';
} else {
$where_sql = '(' . implode(' OR ', $clauses) . ')';
}

$query = "
SELECT DISTINCT s.id
FROM {$wpdb->prefix}ccspmailer_subscribers s
WHERE s.status = 'active'
AND {$where_sql}
";

$query = $wpdb->prepare($query, ...$params);

$matched_ids = array_map('intval', $wpdb->get_col($query));

if (!empty($base_ids)) {
$matched_ids = array_values(array_intersect($base_ids, $matched_ids));
}

return $matched_ids;
}

private function resolve_secondary_preferences_ids_af($wpdb, $preferences, $subscriber_ids = array()) {

$base_ids = array_values(array_unique(array_map('intval', (array) $subscriber_ids)));
if (empty($base_ids)) {
return array();
}

$column_map = array(
'email_categories' => 'subscriber_preference_categories',
'topics_of_interest' => 'subscriber_interest_topics',
'product_interests' => 'subscriber_product_interests'
);

$match_mode = sanitize_text_field($preferences['match_mode'] ?? 'any');
$missing_handling = sanitize_text_field($preferences['missing_handling'] ?? 'include');

$groups = array();
$params = array();

foreach ($column_map as $key => $column_name) {
$values = is_array($preferences[$key] ?? array()) ? array_values(array_filter(array_map('sanitize_text_field', $preferences[$key]))) : array();
if (empty($values)) {
continue;
}

$sub_clauses = array();
foreach ($values as $value) {
if ($value === '') {
continue;
}

$sub_clauses[] = "COALESCE(s.{$column_name}, '') LIKE %s";
$params[] = '%' . $wpdb->esc_like($value) . '%';
}

if (!empty($sub_clauses)) {
$groups[] = '(' . implode(' OR ', $sub_clauses) . ')';
}
}

if (empty($groups)) {
return $missing_handling === 'exclude' ? array() : $base_ids;
}

$where_sql = '(' . implode($match_mode === 'all' ? ' AND ' : ' OR ', $groups) . ')';
$query = "
SELECT DISTINCT s.id
FROM {$wpdb->prefix}ccspmailer_subscribers s
WHERE s.status = 'active'
AND {$where_sql}
";

$query = $wpdb->prepare($query, ...$params);
$matched_ids = array_map('intval', $wpdb->get_col($query));

if ($missing_handling === 'exclude') {
$matched_ids = array_values(array_intersect($base_ids, $matched_ids));
} else {
$matched_ids = array_values(array_intersect($base_ids, $matched_ids));
}

return $matched_ids;
}

private function resolve_lists_tags_filter_af($wpdb, $payload, $subscriber_ids = array()) {

$result = array(
'matched_ids' => array(),
'excluded_ids' => array(),
'final_ids' => array(),
'matched_count' => 0,
'excluded_count' => 0,
'breakdown' => array(
'matched_by_lists' => 0,
'excluded_by_lists' => 0,
'matched_by_tags' => 0,
'excluded_by_tags' => 0,
'matched_by_companies' => 0,
'excluded_by_companies' => 0
)
);

$lists_tags = $payload['primary_filter']['lists_tags'] ?? array();
if (empty($lists_tags['enabled'])) {
$result['final_ids'] = array_values(array_unique(array_map('intval', (array) $subscriber_ids)));
return $result;
}

$current_ids = array_values(array_unique(array_map('intval', (array) $subscriber_ids)));
if (empty($current_ids)) {
return $result;
}

$include_ids = $current_ids;
$exclude_ids = array();

if (!empty($lists_tags['lists']['include']['items'])) {
$matched = $this->resolve_subscriber_membership_ids_af($wpdb, 'ccspmailer_subscriber_lists', 'list_id', $lists_tags['lists']['include']['items'], $lists_tags['lists']['include']['operator'], false, $current_ids);
$include_ids = array_values(array_intersect($include_ids, $matched));
$result['breakdown']['matched_by_lists'] = count($matched);
}

if (!empty($lists_tags['tags']['include']['items'])) {
$matched = $this->resolve_subscriber_membership_ids_af($wpdb, 'ccspmailer_subscriber_tags', 'tag_id', $lists_tags['tags']['include']['items'], $lists_tags['tags']['include']['operator'], false, $current_ids);
$include_ids = array_values(array_intersect($include_ids, $matched));
$result['breakdown']['matched_by_tags'] = count($matched);
}

if (!empty($lists_tags['companies']['include']['items'])) {
$matched = $this->resolve_company_membership_ids_af($wpdb, $lists_tags['companies']['include']['items'], $lists_tags['companies']['include']['operator'], false, $current_ids);
$include_ids = array_values(array_intersect($include_ids, $matched));
$result['breakdown']['matched_by_companies'] = count($matched);
}

if (!empty($lists_tags['lists']['exclude']['items'])) {
$excluded = $this->resolve_subscriber_membership_ids_af($wpdb, 'ccspmailer_subscriber_lists', 'list_id', $lists_tags['lists']['exclude']['items'], 'any', true, $current_ids);
$exclude_ids = array_values(array_unique(array_merge($exclude_ids, $excluded)));
$result['breakdown']['excluded_by_lists'] = count($excluded);
}

if (!empty($lists_tags['tags']['exclude']['items'])) {
$excluded = $this->resolve_subscriber_membership_ids_af($wpdb, 'ccspmailer_subscriber_tags', 'tag_id', $lists_tags['tags']['exclude']['items'], 'any', true, $current_ids);
$exclude_ids = array_values(array_unique(array_merge($exclude_ids, $excluded)));
$result['breakdown']['excluded_by_tags'] = count($excluded);
}

if (!empty($lists_tags['companies']['exclude']['items'])) {
$excluded = $this->resolve_company_membership_ids_af($wpdb, $lists_tags['companies']['exclude']['items'], 'any', true, $current_ids);
$exclude_ids = array_values(array_unique(array_merge($exclude_ids, $excluded)));
$result['breakdown']['excluded_by_companies'] = count($excluded);
}

$result['matched_ids'] = array_values(array_unique($include_ids));
$result['excluded_ids'] = array_values(array_unique($exclude_ids));
$result['matched_count'] = count($result['matched_ids']);
$result['excluded_count'] = count($result['excluded_ids']);
$result['final_ids'] = array_values(array_diff($result['matched_ids'], $result['excluded_ids']));

return $result;
}

private function resolve_segments_filter_af($wpdb, $payload, $subscriber_ids = array()) {

$result = array(
'matched_ids' => array(),
'excluded_ids' => array(),
'final_ids' => array(),
'matched_count' => 0,
'excluded_count' => 0,
'breakdown' => array(
'matched_by_segments' => 0,
'excluded_by_segments' => 0
)
);

$segments = $payload['primary_filter']['segments'] ?? array();
if (empty($segments['enabled'])) {
$result['final_ids'] = array_values(array_unique(array_map('intval', (array) $subscriber_ids)));
return $result;
}

$current_ids = array_values(array_unique(array_map('intval', (array) $subscriber_ids)));
if (empty($current_ids)) {
return $result;
}

$segment_ids = array_values(array_filter(array_map('absint', (array) $segments['segment_ids'])));
if (!empty($segment_ids)) {
$segment_ids_sql = implode(',', $segment_ids);
$query = "
SELECT DISTINCT sl.subscriber_id
FROM {$wpdb->prefix}ccspmailer_subscriber_lists sl
INNER JOIN {$wpdb->prefix}ccspmailer_lists l ON l.id = sl.list_id
WHERE l.type = 'segment'
AND l.id IN ({$segment_ids_sql})
";
$matched_ids = array_map('intval', $wpdb->get_col($query));
$matched_ids = array_values(array_intersect($current_ids, $matched_ids));
$result['matched_ids'] = $matched_ids;
$result['breakdown']['matched_by_segments'] = count($matched_ids);
} else {
$result['matched_ids'] = $current_ids;
}

$excluded_ids = array();
if (!empty($segments['exclude']) && !empty($segment_ids)) {
$query = "
SELECT DISTINCT sl.subscriber_id
FROM {$wpdb->prefix}ccspmailer_subscriber_lists sl
INNER JOIN {$wpdb->prefix}ccspmailer_lists l ON l.id = sl.list_id
WHERE l.type = 'segment'
AND l.id IN ({$segment_ids_sql})
";
$excluded_ids = array_map('intval', $wpdb->get_col($query));
$excluded_ids = array_values(array_intersect($current_ids, $excluded_ids));
$result['breakdown']['excluded_by_segments'] = count($excluded_ids);
}

$result['excluded_ids'] = $excluded_ids;
$result['matched_count'] = count($result['matched_ids']);
$result['excluded_count'] = count($result['excluded_ids']);
$result['final_ids'] = array_values(array_diff($result['matched_ids'], $result['excluded_ids']));

return $result;
}

private function resolve_subscription_filter_af($wpdb, $payload, $subscriber_ids = array()) {

$result = array(
'matched_ids' => array(),
'excluded_ids' => array(),
'final_ids' => array(),
'matched_count' => 0,
'excluded_count' => 0,
'breakdown' => array(
'matched_by_sub_status' => 0,
'excluded_by_sub_status' => 0
)
);

$subscription = $payload['primary_filter']['subscription'] ?? array();
if (empty($subscription['enabled'])) {
$result['final_ids'] = array_values(array_unique(array_map('intval', (array) $subscriber_ids)));
return $result;
}

$current_ids = array_values(array_unique(array_map('intval', (array) $subscriber_ids)));
if (empty($current_ids)) {
return $result;
}

$statuses = array_values(array_filter(array_map('sanitize_text_field', (array) $subscription['statuses'])));
if (!empty($statuses)) {
$statuses_sql = implode("','", array_map('esc_sql', $statuses));
$query = "
SELECT DISTINCT id
FROM {$wpdb->prefix}ccspmailer_subscribers
WHERE status IN ('{$statuses_sql}')
AND id IN (" . implode(',', $current_ids) . ")
";
$matched_ids = array_map('intval', $wpdb->get_col($query));
$result['matched_ids'] = $matched_ids;
$result['breakdown']['matched_by_sub_status'] = count($matched_ids);
} else {
$result['matched_ids'] = $current_ids;
}

$result['excluded_ids'] = array_values(array_diff($current_ids, $result['matched_ids']));
$result['excluded_count'] = count($result['excluded_ids']);
$result['matched_count'] = count($result['matched_ids']);
$result['final_ids'] = $result['matched_ids'];

return $result;
}

private function resolve_engagement_filter_af($wpdb, $payload, $subscriber_ids = array()) {

$result = array(
'matched_ids' => array(),
'excluded_ids' => array(),
'final_ids' => array(),
'matched_count' => 0,
'excluded_count' => 0,
'breakdown' => array(
'matched_by_engagement' => 0,
'excluded_by_engagement' => 0
)
);

$engagement = $payload['primary_filter']['engagement'] ?? array();
if (empty($engagement['enabled'])) {
$result['final_ids'] = array_values(array_unique(array_map('intval', (array) $subscriber_ids)));
return $result;
}

$current_ids = array_values(array_unique(array_map('intval', (array) $subscriber_ids)));
if (empty($current_ids)) {
return $result;
}

$matched_ids = $current_ids;

if (!empty($engagement['opens']['enabled']) && !empty($engagement['opens']['value'])) {
$days = intval($engagement['opens']['value']);
$query = "
SELECT DISTINCT subscriber_id
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE event_type = 'opened'
AND event_timestamp >= DATE_SUB(NOW(), INTERVAL {$days} DAY)
";
$active_ids = array_map('intval', $wpdb->get_col($query));
$matched_ids = array_values(array_intersect($matched_ids, $active_ids));
}

if (!empty($engagement['clicks']['enabled']) && !empty($engagement['clicks']['value'])) {
$days = intval($engagement['clicks']['value']);
$query = "
SELECT DISTINCT subscriber_id
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE event_type = 'clicked'
AND event_timestamp >= DATE_SUB(NOW(), INTERVAL {$days} DAY)
";
$active_ids = array_map('intval', $wpdb->get_col($query));
$matched_ids = array_values(array_intersect($matched_ids, $active_ids));
}

if (!empty($engagement['no_engagement']['enabled']) && !empty($engagement['no_engagement']['value'])) {
$days = intval($engagement['no_engagement']['value']);
$query = "
SELECT DISTINCT subscriber_id
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE event_type IN ('opened', 'clicked')
AND event_timestamp >= DATE_SUB(NOW(), INTERVAL {$days} DAY)
";
$active_ids = array_map('intval', $wpdb->get_col($query));
$matched_ids = array_values(array_diff($matched_ids, $active_ids));
}

if (!empty($engagement['last_active']['enabled']) && !empty($engagement['last_active']['value'])) {
$days = intval($engagement['last_active']['value']);
$query = "
SELECT DISTINCT subscriber_id
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE event_timestamp >= DATE_SUB(NOW(), INTERVAL {$days} DAY)
";
$active_ids = array_map('intval', $wpdb->get_col($query));
$matched_ids = array_values(array_intersect($matched_ids, $active_ids));
}

if (!empty($engagement['score_min']['enabled']) && isset($engagement['score_min']['value'])) {
$score = intval($engagement['score_min']['value']);
$query = "
SELECT id
FROM {$wpdb->prefix}ccspmailer_subscribers
WHERE engagement_score >= {$score}
AND id IN (" . implode(',', $current_ids) . ")
";
$active_ids = array_map('intval', $wpdb->get_col($query));
$matched_ids = array_values(array_intersect($matched_ids, $active_ids));
}

$result['matched_ids'] = array_values(array_unique($matched_ids));
$result['excluded_ids'] = array_values(array_diff($current_ids, $result['matched_ids']));
$result['matched_count'] = count($result['matched_ids']);
$result['excluded_count'] = count($result['excluded_ids']);
$result['breakdown']['matched_by_engagement'] = $result['matched_count'];
$result['breakdown']['excluded_by_engagement'] = $result['excluded_count'];
$result['final_ids'] = $result['matched_ids'];

return $result;
}

private function resolve_advanced_filter_af($wpdb, $payload, $subscriber_ids = array()) {

$result = array(
'matched_ids' => array(),
'excluded_ids' => array(),
'final_ids' => array(),
'matched_count' => 0,
'excluded_count' => 0,
'breakdown' => array(
'matched_by_advanced' => 0,
'excluded_by_advanced' => 0
)
);

$advanced = $payload['primary_filter']['advanced'] ?? array();
if (empty($advanced['enabled'])) {
$result['final_ids'] = array_values(array_unique(array_map('intval', (array) $subscriber_ids)));
return $result;
}

$current_ids = array_values(array_unique(array_map('intval', (array) $subscriber_ids)));
if (empty($current_ids)) {
return $result;
}

$clauses = array();
$params = array();

if (!empty($advanced['contact_type'])) {
$types = array_values(array_filter(array_map('sanitize_text_field', $advanced['contact_type'])));
if (!empty($types)) {
$placeholders = implode(',', array_fill(0, count($types), '%s'));
$clauses[] = "s.contact_type IN ({$placeholders})";
$params = array_merge($params, $types);
}
}

if (!empty($advanced['country'])) {
$countries = array_values(array_filter(array_map('sanitize_text_field', $advanced['country'])));
if (!empty($countries)) {
$placeholders = implode(',', array_fill(0, count($countries), '%s'));
$clauses[] = "(s.country_code IN ({$placeholders}) OR s.country IN ({$placeholders}))";
$params = array_merge($params, $countries, $countries);
}
}

if (!empty($advanced['language'])) {
$languages = array_values(array_filter(array_map('sanitize_text_field', $advanced['language'])));
if (!empty($languages)) {
$placeholders = implode(',', array_fill(0, count($languages), '%s'));
$clauses[] = "(s.language IN ({$placeholders}) OR s.language_code IN ({$placeholders}))";
$params = array_merge($params, $languages, $languages);
}
}

if (!empty($advanced['source'])) {
$sources = array_values(array_filter(array_map('sanitize_text_field', $advanced['source'])));
if (!empty($sources)) {
$placeholders = implode(',', array_fill(0, count($sources), '%s'));
$clauses[] = "s.referrer IN ({$placeholders})";
$params = array_merge($params, $sources);
}
}

if (!empty($advanced['email_domain'])) {
$domains = array_values(array_filter(array_map('sanitize_text_field', $advanced['email_domain'])));
if (!empty($domains)) {
$domain_clauses = array();
foreach ($domains as $domain) {
$domain_clauses[] = "LOWER(SUBSTRING_INDEX(s.email, '@', -1)) = %s";
$params[] = strtolower($domain);
}
$clauses[] = '(' . implode(' OR ', $domain_clauses) . ')';
}
}

if (!empty($advanced['date_added_range']) && is_array($advanced['date_added_range']) && count($advanced['date_added_range']) >= 2) {
$start = sanitize_text_field($advanced['date_added_range'][0]);
$end = sanitize_text_field($advanced['date_added_range'][1]);

if ($start !== '' && $end !== '') {
$clauses[] = 's.subscribed_at BETWEEN %s AND %s';
$params[] = $start . ' 00:00:00';
$params[] = $end . ' 23:59:59';
}
}

if (empty($clauses)) {
$result['matched_ids'] = $current_ids;
} else {
$where_sql = implode(' AND ', $clauses);
$query = "
SELECT DISTINCT s.id
FROM {$wpdb->prefix}ccspmailer_subscribers s
WHERE s.status = 'active'
AND {$where_sql}
AND s.id IN (" . implode(',', $current_ids) . ")
";
$query = $wpdb->prepare($query, ...$params);
$matched_ids = array_map('intval', $wpdb->get_col($query));
$result['matched_ids'] = array_values(array_intersect($current_ids, $matched_ids));
}

$result['excluded_ids'] = array_values(array_diff($current_ids, $result['matched_ids']));
$result['matched_count'] = count($result['matched_ids']);
$result['excluded_count'] = count($result['excluded_ids']);
$result['breakdown']['matched_by_advanced'] = $result['matched_count'];
$result['breakdown']['excluded_by_advanced'] = $result['excluded_count'];
$result['final_ids'] = $result['matched_ids'];

return $result;
}

private function resolve_secondary_filter_af($wpdb, $payload, $subscriber_ids = array()) {

$result = array(
'matched_ids' => array(),
'excluded_ids' => array(),
'final_ids' => array(),
'matched_count' => 0,
'excluded_count' => 0,
'breakdown' => array(
'matched_by_preferences' => 0,
'excluded_by_preferences' => 0
)
);

$secondary = $payload['secondary_filter'] ?? array();
if (empty($secondary['enabled'])) {
$result['final_ids'] = array_values(array_unique(array_map('intval', (array) $subscriber_ids)));
return $result;
}

$current_ids = array_values(array_unique(array_map('intval', (array) $subscriber_ids)));
if (empty($current_ids)) {
return $result;
}

$matched_ids = $this->resolve_secondary_preferences_ids_af($wpdb, $secondary['preferences'] ?? array(), $current_ids);

$result['matched_ids'] = array_values(array_unique($matched_ids));
$result['excluded_ids'] = array_values(array_diff($current_ids, $result['matched_ids']));
$result['matched_count'] = count($result['matched_ids']);
$result['excluded_count'] = count($result['excluded_ids']);
$result['breakdown']['matched_by_preferences'] = $result['matched_count'];
$result['breakdown']['excluded_by_preferences'] = $result['excluded_count'];
$result['final_ids'] = $result['matched_ids'];

return $result;
}

private function build_recipients_result_af($wpdb, $payload, $limit = 10) {

$active_ids = $wpdb->get_col("SELECT id FROM {$wpdb->prefix}ccspmailer_subscribers WHERE status = 'active'");
$active_ids = array_values(array_unique(array_map('intval', (array) $active_ids)));

$current_ids = $active_ids;
$breakdown = array(
'matched_by_lists' => 0,
'excluded_by_lists' => 0,
'matched_by_tags' => 0,
'excluded_by_tags' => 0,
'matched_by_companies' => 0,
'excluded_by_companies' => 0,
'matched_by_segments' => 0,
'excluded_by_segments' => 0,
'matched_by_sub_status' => 0,
'excluded_by_sub_status' => 0,
'matched_by_engagement' => 0,
'excluded_by_engagement' => 0,
'matched_by_advanced' => 0,
'excluded_by_advanced' => 0,
'matched_by_preferences' => 0,
'excluded_by_preferences' => 0
);

if (!empty($payload['primary_filter']['lists_tags']['enabled'])) {
$lists_result = $this->resolve_lists_tags_filter_af($wpdb, $payload, $current_ids);
$current_ids = $lists_result['final_ids'];
$breakdown = array_merge($breakdown, $lists_result['breakdown']);
}

if (!empty($payload['primary_filter']['segments']['enabled'])) {
$segments_result = $this->resolve_segments_filter_af($wpdb, $payload, $current_ids);
$current_ids = $segments_result['final_ids'];
$breakdown = array_merge($breakdown, $segments_result['breakdown']);
}

if (!empty($payload['primary_filter']['subscription']['enabled'])) {
$subscription_result = $this->resolve_subscription_filter_af($wpdb, $payload, $current_ids);
$current_ids = $subscription_result['final_ids'];
$breakdown = array_merge($breakdown, $subscription_result['breakdown']);
}

if (!empty($payload['primary_filter']['engagement']['enabled'])) {
$engagement_result = $this->resolve_engagement_filter_af($wpdb, $payload, $current_ids);
$current_ids = $engagement_result['final_ids'];
$breakdown = array_merge($breakdown, $engagement_result['breakdown']);
}

if (!empty($payload['primary_filter']['advanced']['enabled'])) {
$advanced_result = $this->resolve_advanced_filter_af($wpdb, $payload, $current_ids);
$current_ids = $advanced_result['final_ids'];
$breakdown = array_merge($breakdown, $advanced_result['breakdown']);
}

if (!empty($payload['secondary_filter']['enabled'])) {
$secondary_result = $this->resolve_secondary_filter_af($wpdb, $payload, $current_ids);
$current_ids = $secondary_result['final_ids'];
$breakdown = array_merge($breakdown, $secondary_result['breakdown']);
}

$limit = intval($limit);
if ($limit <= 0) {
$limit = 10;
}

$recipient_rows = array();

if (!empty($current_ids)) {
$ids_sql = implode(',', array_map('intval', $current_ids));
$query = "
SELECT s.id AS subscriber_id,
s.email,
TRIM(CONCAT(COALESCE(s.first_name, ''), ' ', COALESCE(s.last_name, ''))) AS name,
s.first_name,
s.last_name,
s.avatar_url AS avatar
FROM {$wpdb->prefix}ccspmailer_subscribers s
WHERE s.id IN ({$ids_sql})
ORDER BY s.subscribed_at DESC
LIMIT {$limit}
";

$recipient_rows = $wpdb->get_results($query, ARRAY_A);
}

foreach ($recipient_rows as &$recipient) {
if (empty($recipient['name'])) {
$recipient['name'] = $recipient['email'];
}
if (empty($recipient['avatar'])) {
$recipient['avatar'] = '';
}
}
unset($recipient);

return array(
'total_available' => count($active_ids),
'active' => count($active_ids),
'included' => count($current_ids),
'excluded' => max(0, count($active_ids) - count($current_ids)),
'final_count' => count($current_ids),
'percentage' => count($active_ids) > 0 ? round((count($current_ids) / count($active_ids)) * 100, 1) : 0,
'breakdown' => $breakdown,
'recipient_email' => $recipient_rows ?: array()
);
}

public function glbl_fltr_calculate_recipients() {

if (!current_user_can('manage_options')) {
wp_send_json_error('Unauthorized', 403);
return;
}

$payload = $this->normalize_recipient_pane_payload_af();
$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$result = $this->build_recipients_result_af($wpdb, $payload, intval($_POST['limit'] ?? 10));

wp_send_json_success(array(
'total_available' => $result['total_available'],
'active' => $result['active'],
'included' => $result['included'],
'excluded' => $result['excluded'],
'final_count' => $result['final_count'],
'percentage' => $result['percentage'],
'pref_filtered' => 0,
'suppressed' => 0,
'breakdown' => $result['breakdown'],
'recipient_email' => $result['recipient_email']
));
}

public function glbl_fltr_get_preview_recipients() {

if (!current_user_can('manage_options')) {
wp_send_json_error('Unauthorized', 403);
return;
}

$payload = $this->normalize_recipient_pane_payload_af();
$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$result = $this->build_recipients_result_af($wpdb, $payload, intval($_POST['limit'] ?? 10));

wp_send_json_success(array(
'recipient_email' => $result['recipient_email'],
'recipients' => $result['recipient_email']
));
}

public function resolve_recipient_filter_from_db($campaign_id, $fields = array())
{
$campaign_id = absint($campaign_id);

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();
if (!$wpdb || !$campaign_id) {
return array(
'campaign_id' => $campaign_id,
'campaign_name' => '',
'recipient_filter' => array(),
'final_count' => 0,
'included' => 0,
'excluded' => 0,
'breakdown' => array(),
'recipients' => array(),
'fields' => $fields,
);
}

$campaign = $wpdb->get_row($wpdb->prepare(
"SELECT id, name, recipient_filter_json
FROM {$wpdb->prefix}ccspmailer_campaigns
WHERE id = %d
LIMIT 1",
$campaign_id
));

if (!$campaign) {
return array(
'campaign_id' => $campaign_id,
'campaign_name' => '',
'recipient_filter' => array(),
'final_count' => 0,
'included' => 0,
'excluded' => 0,
'breakdown' => array(),
'recipients' => array(),
'fields' => $fields,
);
}

$payload = json_decode($campaign->recipient_filter_json, true);
if (!is_array($payload)) {
$payload = array();
}

$active_ids = $wpdb->get_col("SELECT id FROM {$wpdb->prefix}ccspmailer_subscribers WHERE status = 'active'");
$active_ids = array_values(array_unique(array_map('intval', (array) $active_ids)));

$current_ids = $active_ids;
$breakdown = array(
'matched_by_lists' => 0,
'excluded_by_lists' => 0,
'matched_by_tags' => 0,
'excluded_by_tags' => 0,
'matched_by_companies' => 0,
'excluded_by_companies' => 0,
'matched_by_segments' => 0,
'excluded_by_segments' => 0,
'matched_by_sub_status' => 0,
'excluded_by_sub_status' => 0,
'matched_by_engagement' => 0,
'excluded_by_engagement' => 0,
'matched_by_advanced' => 0,
'excluded_by_advanced' => 0,
'matched_by_preferences' => 0,
'excluded_by_preferences' => 0,
);

if (!empty($payload['primary_filter']['lists_tags']['enabled'])) {
$lists_result = $this->resolve_lists_tags_filter_af($wpdb, $payload, $current_ids);
$current_ids = $lists_result['final_ids'];
$breakdown = array_merge($breakdown, $lists_result['breakdown']);
}

if (!empty($payload['primary_filter']['segments']['enabled'])) {
$segments_result = $this->resolve_segments_filter_af($wpdb, $payload, $current_ids);
$current_ids = $segments_result['final_ids'];
$breakdown = array_merge($breakdown, $segments_result['breakdown']);
}

if (!empty($payload['primary_filter']['subscription']['enabled'])) {
$subscription_result = $this->resolve_subscription_filter_af($wpdb, $payload, $current_ids);
$current_ids = $subscription_result['final_ids'];
$breakdown = array_merge($breakdown, $subscription_result['breakdown']);
}

if (!empty($payload['primary_filter']['engagement']['enabled'])) {
$engagement_result = $this->resolve_engagement_filter_af($wpdb, $payload, $current_ids);
$current_ids = $engagement_result['final_ids'];
$breakdown = array_merge($breakdown, $engagement_result['breakdown']);
}

if (!empty($payload['primary_filter']['advanced']['enabled'])) {
$advanced_result = $this->resolve_advanced_filter_af($wpdb, $payload, $current_ids);
$current_ids = $advanced_result['final_ids'];
$breakdown = array_merge($breakdown, $advanced_result['breakdown']);
}

if (!empty($payload['secondary_filter']['enabled'])) {
$secondary_result = $this->resolve_secondary_filter_af($wpdb, $payload, $current_ids);
$current_ids = $secondary_result['final_ids'];
$breakdown = array_merge($breakdown, $secondary_result['breakdown']);
}

$recipients = array();
if (!empty($current_ids)) {
$ids_sql = implode(',', array_map('intval', $current_ids));
$sql = "
SELECT s.*
FROM {$wpdb->prefix}ccspmailer_subscribers s
WHERE s.id IN ({$ids_sql})
ORDER BY s.subscribed_at DESC
";
$recipients = $wpdb->get_results($sql, ARRAY_A);
}

return array(
'campaign_id' => $campaign->id,
'campaign_name' => $campaign->name,
'recipient_filter' => $payload,
'final_count' => count($current_ids),
'included' => count($current_ids),
'excluded' => max(0, count($active_ids) - count($current_ids)),
'breakdown' => $breakdown,
'recipients' => $recipients,
'fields_requested' => $fields,
);
}

// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter

}