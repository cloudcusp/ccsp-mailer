<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Merge_Tags {

public function process_tags($content, $subscriber, $email_hash = '') {
if (empty($content) || empty($subscriber)) {
return $content;
}

global $wpdb;

if($subscriber) {
$subscriber_obj = $wpdb->get_row($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_subscribers WHERE id = %d",
$subscriber
));
} else {
return $content;
}

$content = $this->replace_subscriber_tags($content, $subscriber_obj, $email_hash);

$content = $this->replace_site_tags($content);

$content = $this->replace_dynamic_tags($content, $subscriber_obj);

$content = $this->replace_audience_tags($content, $subscriber_obj);

$content = $this->prepare_tracking_tags($content, $subscriber_obj, $email_hash);

$content = $this->cleanup_remaining_tags($content);

return $content;
}

private function replace_subscriber_tags($content, $subscriber_obj, $email_hash = '') {
$replacements = array(

'{{subscriber_email}}' => $this->safe_value($subscriber_obj->email ?? ''),
'{{subscriber_first_name}}' => $this->safe_value($subscriber_obj->first_name ?? 'there'),
'{{subscriber_last_name}}' => $this->safe_value($subscriber_obj->last_name ?? ''),
'{{subscriber_full_name}}' => $this->safe_value(trim(($subscriber_obj->first_name ?? '') . ' ' . ($subscriber_obj->last_name ?? ''))),
'{{subscriber_name}}' => $this->safe_value($subscriber_obj->first_name ?? $subscriber_obj->email ?? 'Subscriber'),
'{{subscriber_phone}}' => $this->safe_value($subscriber_obj->phone ?? ''),
'{{subscriber_prefix}}' => $this->safe_value($subscriber_obj->prefix ?? ''),

'{{subscriber_status}}' => $this->safe_value($subscriber_obj->status ?? 'unknown'),
'{{subscriber_contact_type}}' => $this->safe_value($subscriber_obj->contact_type ?? ''),
'{{subscriber_life_time_value}}' => $this->format_currency($subscriber_obj->life_time_value ?? 0),
'{{subscriber_total_points}}' => intval($subscriber_obj->total_points ?? 0),

'{{subscriber_address_line_1}}' => $this->safe_value($subscriber_obj->address_line_1 ?? ''),
'{{subscriber_address_line_2}}' => $this->safe_value($subscriber_obj->address_line_2 ?? ''),
'{{subscriber_postal_code}}' => $this->safe_value($subscriber_obj->postal_code ?? ''),
'{{subscriber_city}}' => $this->safe_value($subscriber_obj->city ?? ''),
'{{subscriber_state}}' => $this->safe_value($subscriber_obj->state ?? ''),
'{{subscriber_country}}' => $this->safe_value($subscriber_obj->country ?? ''),
'{{subscriber_timezone}}' => $this->safe_value($subscriber_obj->timezone ?? ''),
'{{subscriber_latitude}}' => $this->safe_value($subscriber_obj->latitude ?? ''),
'{{subscriber_longitude}}' => $this->safe_value($subscriber_obj->longitude ?? ''),

'{{subscriber_full_address}}' => $this->format_full_address($subscriber_obj),

'{{subscriber_date_of_birth}}' => $this->format_date($subscriber_obj->date_of_birth ?? ''),
'{{subscriber_avatar_url}}' => esc_url($subscriber_obj->avatar_url ?? ''),
'{{subscriber_avatar_img}}' => !empty($subscriber_obj->avatar_url) ? '<img src="' . esc_url($subscriber_obj->avatar_url) . '" alt="Avatar" style="width:100px; height:100px; border-radius:50%;" />' : '',

'{{subscriber_subscribed_date}}' => $this->format_date($subscriber_obj->subscribed_at ?? ''),
'{{subscriber_subscribed_time}}' => $this->format_time($subscriber_obj->subscribed_at ?? ''),
'{{subscriber_subscribed_datetime}}' => $this->format_datetime($subscriber_obj->subscribed_at ?? ''),
'{{subscriber_confirmed_date}}' => $this->format_date($subscriber_obj->confirmed_at ?? ''),
'{{subscriber_confirmed_time}}' => $this->format_time($subscriber_obj->confirmed_at ?? ''),
'{{subscriber_unsubscribed_date}}' => $this->format_date($subscriber_obj->unsubscribed_at ?? ''),
'{{subscriber_last_activity_date}}' => $this->format_date($subscriber_obj->last_activity_at ?? ''),
'{{subscriber_last_activity_time}}' => $this->format_time($subscriber_obj->last_activity_at ?? ''),
'{{subscriber_last_activity}}' => $this->safe_value($subscriber_obj->last_activity ?? ''),
'{{subscriber_days_subscribed}}' => $this->calculate_days_since($subscriber_obj->subscribed_at ?? ''),
'{{subscriber_days_since_activity}}' => $this->calculate_days_since($subscriber_obj->last_activity_at ?? ''),

'{{subscriber_ip_address}}' => $this->safe_value($subscriber_obj->ip_address ?? ''),
'{{subscriber_referrer}}' => $this->safe_value($subscriber_obj->referrer ?? ''),
'{{subscriber_referrer_domain}}' => $this->extract_domain($subscriber_obj->referrer ?? ''),
'{{subscriber_user_agent}}' => $this->safe_value($subscriber_obj->user_agent ?? ''),

'{{subscriber_id}}' => intval($subscriber_obj->id ?? 0),
'{{subscriber_unique_id}}' => $this->safe_value($subscriber_obj->unique_id ?? ''),
'{{subscriber_contact_owner}}' => intval($subscriber_obj->contact_owner ?? 0),
'{{subscriber_company_id}}' => intval($subscriber_obj->company_id ?? 0),

'{{is_active}}' => ($subscriber_obj->status === 'active') ? 'yes' : 'no',
'{{is_pending}}' => ($subscriber_obj->status === 'pending') ? 'yes' : 'no',
'{{is_unsubscribed}}' => ($subscriber_obj->status === 'unsubscribed') ? 'yes' : 'no',
'{{is_bounced}}' => ($subscriber_obj->status === 'bounced') ? 'yes' : 'no',
'{{is_complained}}' => ($subscriber_obj->status === 'complained') ? 'yes' : 'no',

'{{subscriber_engagement_level}}' => $this->calculate_engagement_level($subscriber_obj),
'{{subscriber_age_group}}' => $this->get_age_group($subscriber_obj->date_of_birth ?? ''),
'{{subscriber_subscription_duration}}' => $this->get_subscription_duration($subscriber_obj->subscribed_at ?? ''),

'{{unsubscribe_link}}' => $this->get_unsubscribe_link($subscriber_obj),
'{{manage_preferences_link}}' => $this->get_manage_preferences_link($subscriber_obj),
'{{view_in_browser}}' => $this->get_view_in_browser_link($subscriber_obj, $email_hash),
'{{double_optin_emailconfirmation_link}}' => $this->get_double_optin_emailconfirmation_link($subscriber_obj),

);

return $this->replace_tags($content, $replacements);
}

private function replace_site_tags($content) {
$site_name = get_bloginfo('name');
$site_url = home_url();
$site_description = get_bloginfo('description');
$admin_email = get_option('admin_email');
$site_language = get_bloginfo('language');

$replacements = array(

'{{site_name}}' => $this->safe_value($site_name),
'{{site_title}}' => $this->safe_value($site_name),
'{{site_url}}' => esc_url($site_url),
'{{site_home}}' => esc_url($site_url),
'{{site_description}}' => $this->safe_value($site_description),
'{{site_tagline}}' => $this->safe_value($site_description),
'{{site_language}}' => $this->safe_value($site_language),
'{{admin_email}}' => $this->safe_value($admin_email),

'{{company_name}}' => $this->safe_value(get_option('ccspmailer_company_name', $site_name)),
'{{company_address}}' => $this->safe_value(get_option('ccspmailer_company_address', '')),
'{{company_phone}}' => $this->safe_value(get_option('ccspmailer_company_phone', '')),
'{{company_website}}' => esc_url(get_option('ccspmailer_company_website', $site_url)),
'{{company_email}}' => $this->safe_value(get_option('ccspmailer_company_email', $admin_email)),
'{{company_tax_id}}' => $this->safe_value(get_option('ccspmailer_tax_id', '')),

'{{wordpress_version}}' => get_bloginfo('version'),
'{{wordpress_charset}}' => get_bloginfo('charset'),
);

return $this->replace_tags($content, $replacements);
}

private function replace_dynamic_tags($content, $subscriber) {
$current_time = current_time('mysql');
$timestamp = strtotime($current_time);

$replacements = array(

'{{current_date}}' => date_i18n(get_option('date_format'), $timestamp),
'{{current_time}}' => date_i18n(get_option('time_format'), $timestamp),
'{{current_datetime}}' => date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $timestamp),
'{{current_year}}' => gmdate('Y', $timestamp),
'{{current_month}}' => gmdate('m', $timestamp),
'{{current_month_name}}' => date_i18n('F', $timestamp),
'{{current_month_short}}' => date_i18n('M', $timestamp),
'{{current_day}}' => gmdate('d', $timestamp),
'{{current_day_name}}' => date_i18n('l', $timestamp),
'{{current_day_short}}' => date_i18n('D', $timestamp),
'{{current_week}}' => gmdate('W', $timestamp),
'{{current_quarter}}' => ceil(gmdate('n', $timestamp) / 3),

'{{date_plus_1}}' => date_i18n(get_option('date_format'), strtotime('+1 day', $timestamp)),
'{{date_plus_2}}' => date_i18n(get_option('date_format'), strtotime('+2 days', $timestamp)),
'{{date_plus_3}}' => date_i18n(get_option('date_format'), strtotime('+3 days', $timestamp)),
'{{date_plus_5}}' => date_i18n(get_option('date_format'), strtotime('+5 days', $timestamp)),
'{{date_plus_7}}' => date_i18n(get_option('date_format'), strtotime('+7 days', $timestamp)),
'{{date_plus_14}}' => date_i18n(get_option('date_format'), strtotime('+14 days', $timestamp)),
'{{date_plus_30}}' => date_i18n(get_option('date_format'), strtotime('+30 days', $timestamp)),
'{{date_plus_60}}' => date_i18n(get_option('date_format'), strtotime('+60 days', $timestamp)),
'{{date_plus_90}}' => date_i18n(get_option('date_format'), strtotime('+90 days', $timestamp)),
'{{date_plus_6m}}' => date_i18n(get_option('date_format'), strtotime('+6 months', $timestamp)),
'{{date_plus_1y}}' => date_i18n(get_option('date_format'), strtotime('+1 year', $timestamp)),

'{{date_minus_1}}' => date_i18n(get_option('date_format'), strtotime('-1 day', $timestamp)),
'{{date_minus_7}}' => date_i18n(get_option('date_format'), strtotime('-7 days', $timestamp)),
'{{date_minus_30}}' => date_i18n(get_option('date_format'), strtotime('-30 days', $timestamp)),
'{{date_minus_90}}' => date_i18n(get_option('date_format'), strtotime('-90 days', $timestamp)),

'{{time_plus_1h}}' => date_i18n(get_option('time_format'), strtotime('+1 hour', $timestamp)),
'{{time_plus_2h}}' => date_i18n(get_option('time_format'), strtotime('+2 hours', $timestamp)),
'{{time_plus_24h}}' => date_i18n(get_option('time_format'), strtotime('+24 hours', $timestamp)),

'{{tomorrow}}' => date_i18n(get_option('date_format'), strtotime('+1 day', $timestamp)),
'{{next_week}}' => date_i18n(get_option('date_format'), strtotime('+1 week', $timestamp)),
'{{next_month}}' => date_i18n(get_option('date_format'), strtotime('+1 month', $timestamp)),
'{{next_year}}' => date_i18n(get_option('date_format'), strtotime('+1 year', $timestamp)),
'{{last_week}}' => date_i18n(get_option('date_format'), strtotime('-1 week', $timestamp)),
'{{last_month}}' => date_i18n(get_option('date_format'), strtotime('-1 month', $timestamp)),
'{{month_end}}' => date_i18n(get_option('date_format'), strtotime('last day of this month', $timestamp)),
'{{next_month_start}}' => date_i18n(get_option('date_format'), strtotime('first day of next month', $timestamp)),

'{{christmas}}' => date_i18n(get_option('date_format'), strtotime('December 25, ' . gmdate('Y', $timestamp))),
'{{new_year}}' => date_i18n(get_option('date_format'), strtotime('January 1, ' . (gmdate('Y', $timestamp) + 1))),
'{{easter}}' => $this->get_easter_date($timestamp),
'{{thanksgiving}}' => $this->get_thanksgiving_date($timestamp),

'{{days_until_month_end}}' => $this->days_until('last day of this month', $timestamp),
'{{days_until_year_end}}' => $this->days_until('December 31', $timestamp),
'{{days_until_next_month}}' => $this->days_until('first day of next month', $timestamp),

'{{random_number}}' => wp_rand( 1, 999 ),

'{{random_code}}' => $this->generate_random_code(6),
'{{random_code_12}}' => $this->generate_random_code(12),
);

return $this->replace_tags($content, $replacements);
}

private function replace_audience_tags($content, $subscriber) {
global $wpdb;

$lists = array();
$tags = array();
$segments = array();

if (!empty($subscriber->id)) {

$subscriber_lists = $wpdb->get_results($wpdb->prepare(
"SELECT l.id, l.name FROM {$wpdb->prefix}ccspmailer_subscriber_lists sl
JOIN {$wpdb->prefix}ccspmailer_lists l ON sl.list_id = l.id
WHERE sl.subscriber_id = %d",
$subscriber->id
));

if (!empty($subscriber_lists)) {
$lists = wp_list_pluck($subscriber_lists, 'name');
}

$subscriber_tags = $wpdb->get_results($wpdb->prepare(
"SELECT t.id, t.name FROM {$wpdb->prefix}ccspmailer_subscriber_tags st
JOIN {$wpdb->prefix}ccspmailer_tags t ON st.tag_id = t.id
WHERE st.subscriber_id = %d",
$subscriber->id
));

if (!empty($subscriber_tags)) {
$tags = wp_list_pluck($subscriber_tags, 'name');
}
}

$replacements = array(

'{{subscriber_lists}}' => implode(', ', $lists),
'{{subscriber_list_count}}' => count($lists),
'{{subscriber_tags}}' => implode(', ', $tags),
'{{subscriber_tag_count}}' => count($tags),
'{{subscriber_segments}}' => implode(', ', $segments),
'{{subscriber_segment_count}}' => count($segments),

'{{first_list}}' => !empty($lists) ? $lists[0] : 'N/A',
'{{first_tag}}' => !empty($tags) ? $tags[0] : 'N/A',
'{{last_list}}' => !empty($lists) ? end($lists) : 'N/A',
'{{last_tag}}' => !empty($tags) ? end($tags) : 'N/A',
);

return $this->replace_tags($content, $replacements);
}

private function prepare_tracking_tags($content, $subscriber ,$email_hash = '') {

return $content;
}

private function cleanup_remaining_tags($content) {
$content = preg_replace('/\{\{[a-z_0-9]+\}\}/i', '', $content);
return $content;
}

private function replace_tags($content, $replacements = array()) {
if (empty($replacements) || !is_array($replacements)) {
return $content;
}

foreach ($replacements as $tag => $value) {
if (is_string($tag) && strpos($content, $tag) !== false) {
$content = str_replace($tag, (string)$value, $content);
}
}

return $content;
}

private function safe_value($value, $default = '') {
if (empty($value)) {
return $default;
}

return esc_html(wp_strip_all_tags($value));
}

private function format_date($date) {
if (empty($date) || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') {
return '';
}

$timestamp = strtotime($date);
if ($timestamp === false) {
return '';
}

return date_i18n(get_option('date_format'), $timestamp);
}

private function format_time($datetime) {
if (empty($datetime) || $datetime === '0000-00-00 00:00:00') {
return '';
}

$timestamp = strtotime($datetime);
if ($timestamp === false) {
return '';
}

return date_i18n(get_option('time_format'), $timestamp);
}

private function format_datetime($datetime) {
$date = $this->format_date($datetime);
$time = $this->format_time($datetime);
return !empty($date) && !empty($time) ? $date . ' ' . $time : '';
}

private function format_full_address($subscriber) {
$parts = array();

if (!empty($subscriber->address_line_1)) $parts[] = $subscriber->address_line_1;
if (!empty($subscriber->address_line_2)) $parts[] = $subscriber->address_line_2;
if (!empty($subscriber->city)) $parts[] = $subscriber->city;
if (!empty($subscriber->state)) $parts[] = $subscriber->state;
if (!empty($subscriber->postal_code)) $parts[] = $subscriber->postal_code;
if (!empty($subscriber->country)) $parts[] = $subscriber->country;

return implode(', ', array_filter($parts));
}

private function extract_domain($referrer) {
if (empty($referrer)) return '';

$parsed = wp_parse_url($referrer);
return isset($parsed['host']) ? $parsed['host'] : '';
}

private function calculate_days_since($date) {
if (empty($date) || $date === '0000-00-00 00:00:00') {
return 0;
}

$timestamp = strtotime($date);
if ($timestamp === false) {
return 0;
}

$now = time();
$days = round(($now - $timestamp) / (60 * 60 * 24));

return max(0, $days);
}

private function days_until($until, $from = null) {
if ($from === null) {
$from = time();
}

$until_timestamp = strtotime($until, $from);
if ($until_timestamp === false) {
return 0;
}

$days = round(($until_timestamp - $from) / (60 * 60 * 24));
return max(0, $days);
}

private function calculate_engagement_level($subscriber) {
if ($subscriber->status !== 'active') {
return 'None';
}

$days_since_activity = $this->calculate_days_since($subscriber->last_activity_at ?? '');

if ($days_since_activity <= 7) {
return 'High';
} elseif ($days_since_activity <= 30) {
return 'Medium';
} elseif ($days_since_activity <= 90) {
return 'Low';
} else {
return 'Inactive';
}
}

private function get_age_group($dob) {
if (empty($dob) || $dob === '0000-00-00') {
return 'Unknown';
}

$age = gmdate('Y') - gmdate('Y', strtotime($dob));

if ($age < 18) return 'Under 18';
if ($age < 25) return '18-24';
if ($age < 35) return '25-34';
if ($age < 45) return '35-44';
if ($age < 55) return '45-54';
if ($age < 65) return '55-64';
return '65+';
}

private function get_subscription_duration($subscribed_date) {
$days = $this->calculate_days_since($subscribed_date);

if ($days < 1) return 'Just subscribed';
if ($days < 7) return $days . ' day' . ($days > 1 ? 's' : '');

$weeks = floor($days / 7);
if ($weeks < 4) return $weeks . ' week' . ($weeks > 1 ? 's' : '');

$months = floor($days / 30);
if ($months < 12) return $months . ' month' . ($months > 1 ? 's' : '');

$years = floor($days / 365);
return $years . ' year' . ($years > 1 ? 's' : '');
}

private function format_currency($amount, $currency = 'USD') {
if (empty($amount) || !is_numeric($amount)) {
return '$0.00';
}

$amount = floatval($amount);

$symbols = array(
'USD' => '$',
'EUR' => '€',
'GBP' => '£',
'JPY' => '¥',
'INR' => '₹',
'AUD' => 'A$',
'CAD' => 'C$',
'CHF' => 'CHF',
'CNY' => '¥',
'SEK' => 'kr',
'NZD' => 'NZ$',
);

$symbol = isset($symbols[$currency]) ? $symbols[$currency] : $currency . ' ';
return $symbol . number_format($amount, 2, '.', ',');
}

private function generate_random_code($length = 6) {
$characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
$code = '';

$max_index = strlen( $characters ) - 1;

for ( $i = 0; $i < $length; ++$i ) {
$code .= $characters[ wp_rand( 0, $max_index ) ];
}

return $code;
}

private function get_easter_date($timestamp) {
$year = gmdate('Y', $timestamp);
$date = easter_date($year);
return date_i18n(get_option('date_format'), $date);
}

private function get_thanksgiving_date($timestamp) {
$year = gmdate('Y', $timestamp);
$nov_first = strtotime("November 1, $year");
$first_day = gmdate('w', $nov_first);

$thursday = 4;
$days_until_thursday = ($thursday - $first_day + 7) % 7;
if ($days_until_thursday === 0) $days_until_thursday = 7;

$date = strtotime("+" . (21 + $days_until_thursday) . " days", $nov_first);
return date_i18n(get_option('date_format'), $date);
}

private function get_unsubscribe_link($subscriber) {

if (empty($subscriber) || empty($subscriber->unique_id) || empty($subscriber->unsubscribe_token)) {
ccsp_log('Cannot generate unsubscribe link: missing subscriber data');
return '#';
}

$unsubscribe_url = add_query_arg(array(
'action' => 'ccspmailer_unsubscribe',
'uid' => $subscriber->unique_id,
'token' => $subscriber->unsubscribe_token,
'utm_source' => 'email',
'utm_medium' => 'unsubscribe-link'

), home_url('/'));

return $unsubscribe_url;

}

private function get_manage_preferences_link($subscriber) {
if (empty($subscriber) || empty($subscriber->unique_id) || empty($subscriber->manage_preferences_token)) {
ccsp_log('Cannot generate manage preferences link: missing subscriber data');
return '#';
}

$preferences_url = add_query_arg(array(
'action' => 'ccspmailer_manage_preferences',
'uid' => $subscriber->unique_id,
'token' => $subscriber->manage_preferences_token
), home_url('/'));

return $preferences_url;
}

private function get_view_in_browser_link($subscriber, $email_hash = '') {

if (empty($email_hash) && !empty($subscriber->email_hash)) {
$email_hash = $subscriber->email_hash;
}

if (empty($email_hash)) {
ccsp_log('Cannot generate view in browser link: missing email_hash/message ID');
return '#';
}

$link = add_query_arg(array(
'action' => 'ccspmailer_view_email',
'mid' => $email_hash
), home_url('/'));

return esc_url($link);
}

private function get_double_optin_emailconfirmation_link($subscriber) {
if (empty($subscriber) ) {
ccsp_log('Cannot generate double opt-in confirmation link: missing subscriber data');
return '#';
}

$confirmation_url = add_query_arg(array(
'action' => 'ccspmailer_confirm',
'verify' => $subscriber->unique_id,
'code' => $subscriber->subscribe_token
), home_url('/'));

return esc_url($confirmation_url);
}

public function get_custom_field($subscriber, $field_name) {
if (empty($subscriber->id) || empty($field_name)) {
return '';
}

global $wpdb;

$value = $wpdb->get_var($wpdb->prepare(
"SELECT meta_value FROM {$wpdb->prefix}ccspmailer_subscriber_meta
WHERE subscriber_id = %d AND meta_key = %s LIMIT 1",
$subscriber->id,
$field_name
));

return $this->safe_value($value ?? '');
}

public function add_custom_tag($tag, $value, $subscriber = null) {
if (empty($tag) || empty($value)) {
return false;
}

do_action('ccspmailer_add_custom_tag', $tag, $value, $subscriber);
return true;
}

}