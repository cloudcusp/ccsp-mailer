<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Mailer_Tracking {

private $database;

private $tracking_secret;

public function __construct() {
$this->database = new CCSP_Mailer_Database();

if (defined('CCSP_TRACKING_SECRET')) {
$this->tracking_secret = CCSP_TRACKING_SECRET;
} else {

$this->tracking_secret = hash('sha256', get_site_url() . 'ccsp_mail_pro_tracking');
}
}

public function encode_tracking_params($params = array()) {
try {

if (empty($params['cid']) || empty($params['sid'])) {
ccsp_log('Tracking encode failed: Missing required cid or sid parameters');
return '';
}

$tracking_params = array(
'cid' => intval($params['cid']),
'sid' => intval($params['sid']),
'ts' => time(),
'v' => 1
);

$optional_fields = array(
'goto',
'variant',
'rid',
'rcount',
'jid',
'jcount',
'emid',
'eid',
'lid',
'tid',

'seq_email_uid',
'seq_id',
'seq_order',

'utm_source',
'utm_medium',
'utm_campaign',
'utm_term',
'utm_content',

'smart_link_id',
'smart_link_slug',

'custom1', 'custom2', 'custom3', 'custom4', 'custom5',
);

foreach ($optional_fields as $field) {
;
if (isset($params[$field]) && !empty($params[$field])) {
$tracking_params[$field] = $params[$field];
}
}

$json_params = wp_json_encode($tracking_params);

if (json_last_error() !== JSON_ERROR_NONE) {
ccsp_log('Tracking encode failed: JSON encoding error - ' . json_last_error_msg());
return '';
}

;

$b64_params = base64_encode($json_params);

$b64_url_safe = rtrim(strtr($b64_params, '+/', '-_'), '=');

$signature = hash_hmac('sha256', $b64_url_safe, $this->tracking_secret);

$encoded_mid = $b64_url_safe . '.' . substr($signature, 0, 12);

ccsp_log(sprintf(
'Tracking encoded: cid=%d, sid=%d, timestamp=%d,emid=%s, encoded_length=%d, smart_link_slug=%s',
$tracking_params['cid'],
$tracking_params['sid'],
$tracking_params['ts'],
$tracking_params['emid'] ?? '',
$tracking_params['smart_link_slug'] ?? '',
strlen($encoded_mid)
));
;

return $encoded_mid;

} catch (Throwable $e) {
ccsp_log('Tracking encode exception: ' . $e->getMessage());
return '';
}
}

public function decode_tracking_params($encoded_mid = '', $max_age_seconds = 86400) {
try {
if (empty($encoded_mid)) {
ccsp_log('Tracking decode failed: Empty tracking ID');
return array();
}

$parts = explode('.', $encoded_mid);
if (count($parts) !== 2) {
ccsp_log('Tracking decode failed: Invalid format - expected data.signature');
return array();
}

list($b64_url_safe, $provided_signature) = $parts;

$expected_signature = hash_hmac('sha256', $b64_url_safe, $this->tracking_secret);
$expected_signature_short = substr($expected_signature, 0, 12);

if (!hash_equals($expected_signature_short, $provided_signature)) {
ccsp_log('Tracking decode failed: HMAC signature verification failed');
return array();
}

$b64_params = strtr($b64_url_safe, '-_', '+/');

$padding = strlen($b64_params) % 4;
if ($padding) {
$b64_params .= str_repeat('=', 4 - $padding);
}

$json_params = base64_decode($b64_params, true);

if ($json_params === false) {
ccsp_log('Tracking decode failed: Base64 decoding failed');
return array();
}

$decoded_params = json_decode($json_params, true);

if (!is_array($decoded_params)) {
ccsp_log('Tracking decode failed: JSON decoding failed');
return array();
}

if (empty($decoded_params['cid']) || empty($decoded_params['sid'])) {
ccsp_log('Tracking decode failed: Missing required cid or sid after decoding');
return array();
}

$param_timestamp = intval($decoded_params['ts'] ?? 0);
$current_timestamp = time();
$age = $current_timestamp - $param_timestamp;

$format_version = intval($decoded_params['v'] ?? 1);
if ($format_version > 1) {
ccsp_log('Tracking decode warning: Unknown format version - ' . $format_version);

}

ccsp_log(sprintf(
'Tracking decoded successfully: cid=%d, sid=%d, age=%d seconds, has_goto=%s, variant=%s',
$decoded_params['cid'],
$decoded_params['sid'],
$age,
!empty($decoded_params['goto']) ? 'yes' : 'no',
$decoded_params['variant'] ?? 'none'
));

return $decoded_params;

} catch (Throwable $e) {
ccsp_log('Tracking decode exception: ' . $e->getMessage());
return array();
}
}

public function wrap_links_for_tracking($content, $campaign_id, $subscriber_id, $tracking_meta = array()) {

ccsp_log(sprintf(
'wrap_links_for_tracking: Starting - campaign_id=%d, subscriber_id=%d, meta_fields=%s',
$campaign_id,
$subscriber_id,
implode(',', array_keys($tracking_meta))
));

if (empty($content) || empty($campaign_id) || empty($subscriber_id)) {
ccsp_log('wrap_links_for_tracking: Skipping - missing required parameters');
return $content;
}

$campaign_id = intval($campaign_id);
$subscriber_id = intval($subscriber_id);

$links_wrapped = 0;
$links_skipped = 0;

$modified_content = preg_replace_callback(
'/<a\s+[^>]*href=(["\'])([^"\']+)\1[^>]*>/i',
function ($matches) use ($campaign_id, $subscriber_id, $tracking_meta, &$links_wrapped, &$links_skipped) {

$full_tag = $matches[0];
$url = trim($matches[2]);
$reason = '';
$smartlinkurl = '';

if (empty($url)) {
$links_skipped++;
$reason = 'empty_url';
ccsp_log('wrap_links_for_tracking: Skipping empty URL in link');
return $full_tag;
}

if (strpos($url, 'ccspmk=1') !== false || strpos($url, 'cid=') !== false) {
$links_skipped++;
$reason = 'already_tracked';
ccsp_log('wrap_links_for_tracking: Skipping already tracked URL');
return $full_tag;
}

if (
strpos($url, '#') === 0 ||
stripos($url, 'javascript:') === 0 ||
stripos($url, 'mailto:') === 0 ||
stripos($url, 'tel:') === 0
) {
$links_skipped++;
$reason = 'non_http_protocol';
ccsp_log('wrap_links_for_tracking: Skipping non-HTTP URL: ' . $url);
return $full_tag;
}

if (
strpos($url, 'ccspmailer_unsubscribe') !== false ||
strpos($url, 'ccspmailer_preferences') !== false ||
strpos($url, 'ccspmailer_manage_preferences') !== false ||
strpos($url, 'ccspmailer_confirm') !== false ||
strpos($url, 'ccspmailer_view_email') !== false
) {
$links_skipped++;
$reason = 'system_link';
ccsp_log('wrap_links_for_tracking: Skipping system link');
return $full_tag;
}

if (strpos($url, 'ccspsl=') !== false && strpos($url, 'dest=') !== false) {
$smart_link_data = $this->extract_smart_link_destination($url);
$smartlinkurl = $url;
if (!empty($smart_link_data['destination_url'])) {

$url = $smart_link_data['destination_url'];
$tracking_meta['smart_link_slug'] = $smart_link_data['smart_link_slug'];
ccsp_log('wrap_links_for_tracking: Detected smart link - extracted destination URL and smart_link_slug');
;
} else {
$links_skipped++;
$reason = 'invalid_smart_link';
ccsp_log('wrap_links_for_tracking: Invalid smart link - could not extract destination');
;
return $full_tag;
}
}

if (!filter_var($url, FILTER_VALIDATE_URL)) {
$links_skipped++;
$reason = 'invalid_url_format';
ccsp_log('wrap_links_for_tracking: Invalid URL format: ' . $url);
;
return $full_tag;
}

$scheme = wp_parse_url($url, PHP_URL_SCHEME);
if (!in_array($scheme, ['http', 'https'], true)) {
$links_skipped++;
$reason = 'unsupported_scheme';
ccsp_log('wrap_links_for_tracking: Unsupported URL scheme: ' . $scheme);
;
return $full_tag;
}

$tracking_params = array(
'cid' => $campaign_id,
'sid' => $subscriber_id,
'goto' => $url,
'ccspmk' => 1
);

if (!empty($tracking_meta['variant'])) {
$tracking_params['variant'] = sanitize_text_field($tracking_meta['variant']);
}
if (!empty($tracking_meta['rid'])) {
$tracking_params['rid'] = sanitize_text_field($tracking_meta['rid']);
}
if (!empty($tracking_meta['rcount'])) {
$tracking_params['rcount'] = intval($tracking_meta['rcount']);
}
if (!empty($tracking_meta['emid'])) {
$tracking_params['emid'] = sanitize_text_field($tracking_meta['emid']);
}
if (!empty($tracking_meta['jid'])) {
$tracking_params['jid'] = sanitize_text_field($tracking_meta['jid']);
}
if (!empty($tracking_meta['jcount'])) {
$tracking_params['jcount'] = intval($tracking_meta['jcount']);
}
if (!empty($tracking_meta['utm_source'])) {
$tracking_params['utm_source'] = sanitize_text_field($tracking_meta['utm_source']);
}
if (!empty($tracking_meta['utm_medium'])) {
$tracking_params['utm_medium'] = sanitize_text_field($tracking_meta['utm_medium']);
}
if (!empty($tracking_meta['utm_campaign'])) {
$tracking_params['utm_campaign'] = sanitize_text_field($tracking_meta['utm_campaign']);
}
if (!empty($tracking_meta['utm_term'])) {
$tracking_params['utm_term'] = sanitize_text_field($tracking_meta['utm_term']);
}
if (!empty($tracking_meta['utm_content'])) {
$tracking_params['utm_content'] = sanitize_text_field($tracking_meta['utm_content']);
}
if (!empty($tracking_meta['eid'])) {
$tracking_params['eid'] = sanitize_text_field($tracking_meta['eid']);
}

if (!empty($tracking_meta['seq_email_uid'])) {
$tracking_params['seq_email_uid'] = intval($tracking_meta['seq_email_uid']);
}
if (!empty($tracking_meta['seq_id'])) {
$tracking_params['seq_id'] = intval($tracking_meta['seq_id']);
}
if (!empty($tracking_meta['seq_order'])) {
$tracking_params['seq_order'] = intval($tracking_meta['seq_order']);
}

if (!empty($tracking_meta['smart_link_slug'])) {
$tracking_params['smart_link_slug'] = $tracking_meta['smart_link_slug'];
}

$encoded_mid = $this->encode_tracking_params($tracking_params);

if (empty($encoded_mid)) {
$links_skipped++;
$reason = 'encoding_failed';
ccsp_log('wrap_links_for_tracking: Failed to encode tracking parameters');
;
return $full_tag;
}

$track_url = add_query_arg(
array(
'ccspmk' => 1,
'mid' => $encoded_mid
),
home_url('/')
);

$track_url = esc_url_raw($track_url);

ccsp_log(sprintf(
'wrap_links_for_tracking: URL wrapped - original=%s, tracking_url_length=%d , trackeing url=%s',
substr($url, 0, 80),
strlen($track_url),
$track_url
));
;

$links_wrapped++;

if (!empty($tracking_meta['smart_link_slug'])) {

;
return str_replace($smartlinkurl, esc_url($track_url), $full_tag);
} else {

return str_replace($url, esc_url($track_url), $full_tag);
}

},
$content
);

ccsp_log(sprintf(
'wrap_links_for_tracking: Complete - wrapped=%d, skipped=%d',
$links_wrapped,
$links_skipped
));

return $modified_content;
}

public function generate_tracking_pixel_url($campaign_id, $subscriber_id, $tracking_meta = array()) {

if (empty($campaign_id) || empty($subscriber_id)) {
ccsp_log('generate_tracking_pixel_url: Missing required parameters');
return '';
}

$campaign_id = intval($campaign_id);
$subscriber_id = intval($subscriber_id);

try {

$tracking_params = array(
'cid' => $campaign_id,
'sid' => $subscriber_id,
'ccspmn' => 1
);

if (!empty($tracking_meta['variant'])) {
$tracking_params['variant'] = sanitize_text_field($tracking_meta['variant']);
}
if (!empty($tracking_meta['rid'])) {
$tracking_params['rid'] = sanitize_text_field($tracking_meta['rid']);
}
if (!empty($tracking_meta['rcount'])) {
$tracking_params['rcount'] = intval($tracking_meta['rcount']);
}
if (!empty($tracking_meta['emid'])) {
$tracking_params['emid'] = sanitize_text_field($tracking_meta['emid']);
}
if (!empty($tracking_meta['jid'])) {
$tracking_params['jid'] = sanitize_text_field($tracking_meta['jid']);
}
if (!empty($tracking_meta['utm_source'])) {
$tracking_params['utm_source'] = sanitize_text_field($tracking_meta['utm_source']);
}
if (!empty($tracking_meta['eid'])) {
$tracking_params['eid'] = sanitize_text_field($tracking_meta['eid']);
}
if (!empty($tracking_meta['lid'])) {
$tracking_params['lid'] = intval($tracking_meta['lid']);
}
if (!empty($tracking_meta['step'])) {
$tracking_params['step'] = intval($tracking_meta['step']);
}

if (!empty($tracking_meta['seq_email_uid'])) {
$tracking_params['seq_email_uid'] = intval($tracking_meta['seq_email_uid']);
}
if (!empty($tracking_meta['seq_id'])) {
$tracking_params['seq_id'] = intval($tracking_meta['seq_id']);
}
if (!empty($tracking_meta['seq_order'])) {
$tracking_params['seq_order'] = intval($tracking_meta['seq_order']);
}

$encoded_mid = $this->encode_tracking_params($tracking_params);

if (empty($encoded_mid)) {
ccsp_log('generate_tracking_pixel_url: Failed to encode tracking parameters');
return '';
}

$pixel_url = add_query_arg(
array(
'ccspmn' => 1,
'mid' => $encoded_mid
),
home_url('/')
);

$pixel_url = esc_url_raw($pixel_url);

ccsp_log(sprintf(
'generate_tracking_pixel_url: Generated - cid=%d, sid=%d, url_length=%d',
$campaign_id,
$subscriber_id,
strlen($pixel_url)
));

return $pixel_url;

} catch (Throwable $e) {
ccsp_log('generate_tracking_pixel_url exception: ' . $e->getMessage());
return '';
}
}

public function generate_unsubscribe_link($subscriber) {
if (empty($subscriber) || empty($subscriber->unique_id) || empty($subscriber->unsubscribe_token)) {
ccsp_log('Cannot generate unsubscribe link: missing subscriber data');
return '';
}

$unsubscribe_url = add_query_arg(array(
'action' => 'ccspmailer_unsubscribe',
'uid' => $subscriber->unique_id,
'token' => $subscriber->unsubscribe_token
), home_url('/'));

return $unsubscribe_url;
}

public function generate_manage_preferences_link($subscriber) {
if (empty($subscriber) || empty($subscriber->unique_id) || empty($subscriber->manage_preferences_token)) {
ccsp_log('Cannot generate manage preferences link: missing subscriber data');
return '';
}

$preferences_url = add_query_arg(array(
'action' => 'ccspmailer_manage_preferences',
'uid' => $subscriber->unique_id,
'token' => $subscriber->manage_preferences_token
), home_url('/'));

return $preferences_url;
}

public function generate_confirmation_link($subscriber) {
if (empty($subscriber) || empty($subscriber->unique_id) || empty($subscriber->subscribe_token)) {
ccsp_log('Cannot generate confirmation link: missing subscriber data');
return '';
}

$confirmation_url = add_query_arg(array(
'action' => 'ccspmailer_confirm',
'verify' => $subscriber->unique_id,
'code' => $subscriber->subscribe_token
), home_url('/'));

return $confirmation_url;
}

public function inject_tracking_into_email($email_body, $campaign_id, $subscriber_id, $tracking_meta = array()) {
if (empty($email_body) || empty($campaign_id) || empty($subscriber_id)) {
return $email_body;
}

try {

$email_body = $this->wrap_links_for_tracking($email_body, $campaign_id, $subscriber_id, $tracking_meta);

$pixel_url = $this->generate_tracking_pixel_url($campaign_id, $subscriber_id, $tracking_meta);

if (!empty($pixel_url)) {
$tracking_pixel = '<img src="' . esc_url($pixel_url) . '" alt="" width="1" height="1" style="display:none;border:none;margin:0;padding:0;" />';

if (strpos($email_body, '</body>') !== false) {
$email_body = str_replace('</body>', $tracking_pixel . '</body>', $email_body);
} elseif (strpos($email_body, '</html>') !== false) {
$email_body = str_replace('</html>', $tracking_pixel . '</html>', $email_body);
} else {

$email_body .= $tracking_pixel;
}

ccsp_log('inject_tracking_into_email: Tracking pixel injected successfully');
}

} catch (Throwable $e) {
ccsp_log('inject_tracking_into_email exception: ' . $e->getMessage());
}

return $email_body;
}

public function inject_subscriber_links_into_email($email_body, $subscriber, $campaign_id = 0) {
if (empty($email_body) || empty($subscriber)) {
return $email_body;
}

try {

$unsubscribe_link = $this->generate_unsubscribe_link($subscriber);
$preferences_link = $this->generate_manage_preferences_link($subscriber);
$confirmation_link = $this->generate_confirmation_link($subscriber);

$email_body = str_replace('{{UNSUBSCRIBE_LINK}}', esc_url($unsubscribe_link), $email_body);
$email_body = str_replace('{{MANAGE_PREFERENCES_LINK}}', esc_url($preferences_link), $email_body);
$email_body = str_replace('{{CONFIRMATION_LINK}}', esc_url($confirmation_link), $email_body);

$email_body = str_replace('{{UNSUBSCRIBE_URL}}', esc_url($unsubscribe_link), $email_body);
$email_body = str_replace('{{PREFERENCES_URL}}', esc_url($preferences_link), $email_body);
$email_body = str_replace('{{CONFIRMATION_URL}}', esc_url($confirmation_link), $email_body);

} catch (Throwable $e) {
ccsp_log('inject_subscriber_links_into_email exception: ' . $e->getMessage());
}

return $email_body;
}

private function extract_smart_link_destination($url) {
$result = [

'smart_link_slug' => '',
'destination_url' => '',
];

if (stripos($url, 'ccspsl=') === false) {
return $result;
}

$parsed = wp_parse_url($url);
if (empty($parsed['query'])) {
return $result;
}

parse_str($parsed['query'], $query_args);

if (empty($query_args['ccspsl']) || empty($query_args['dest'])) {
return $result;
}

$smart_link = $query_args['ccspsl'];
$destination = rawurldecode($query_args['dest']);

if (!preg_match('#^https?://#i', $destination)) {
$destination = 'https://' . ltrim($destination, '/');
}

if (!filter_var($destination, FILTER_VALIDATE_URL)) {
return $result;
}

;

$result['smart_link_slug'] = $smart_link;
$result['destination_url'] = $destination;

return $result;
}

}