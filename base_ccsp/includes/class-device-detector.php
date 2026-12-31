<?php

if (!defined('ABSPATH')) {
exit;
}

if (!class_exists('CCSP_Mailer_Device_Detector')) {

class CCSP_Mailer_Device_Detector
{

private static $config = array(
'enable_cache' => true,
'cache_duration' => 21600,
'log_prefix' => '[CCSP_DeviceDetector]',
);

private static $cache = array();

private static $library_ready = false;

private static $library_error = null;

private static $helpers_registered = false;

private static $cache_stats = array(
'memory_hits' => 0,
'object_hits' => 0,
'transient_hits' => 0,
'misses' => 0,
);

public static function set_config($custom_config = array())
{

if (!is_array($custom_config)) {
self::log('warning', 'set_config() received a non-array value; ignoring.');
return;
}

self::$config = array_merge(self::$config, $custom_config);

self::log('info', 'Device detector configuration updated', array(
'config' => self::$config,
));
}

public static function get_config()
{
return self::$config;
}

public static function get_cache_stats()
{
return array(
'memory_cache_count' => count(self::$cache),
'memory_hits' => self::$cache_stats['memory_hits'],
'object_hits' => self::$cache_stats['object_hits'],
'transient_hits' => self::$cache_stats['transient_hits'],
'misses' => self::$cache_stats['misses'],
'library_ready' => self::$library_ready,
'library_error' => self::$library_error,
);
}

public static function instance()
{
return new self();
}

public static function resolve_device_data($userAgent = '')
{
try {
return self::get_detection_payload($userAgent);
} catch (Throwable $e) {

self::log('error', 'resolve_device_data() caught unexpected exception', array(
'message' => $e->getMessage(),
));
return self::empty_payload(self::normalize_user_agent($userAgent));
}
}

public static function detect_current() {
$user_agent = isset($_SERVER['HTTP_USER_AGENT'])
&& is_string($_SERVER['HTTP_USER_AGENT'])
? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT']))
: '';

return self::resolve_device_data($user_agent);
}

public static function browser($userAgent = '')
{
$payload = self::get_detection_payload($userAgent);
return isset($payload['browser']) ? $payload['browser'] : array();
}

public static function os($userAgent = '')
{
$payload = self::get_detection_payload($userAgent);
return isset($payload['os']) ? $payload['os'] : array();
}

public static function device($userAgent = '')
{
$payload = self::get_detection_payload($userAgent);
return isset($payload['device']) ? $payload['device'] : array();
}

public static function is_bot($userAgent = '')
{
$payload = self::get_detection_payload($userAgent);
return isset($payload['bot']['is_bot']) ? (bool) $payload['bot']['is_bot'] : false;
}

public static function is_mobile($userAgent = '')
{
$payload = self::get_detection_payload($userAgent);
return isset($payload['flags']['mobile']) ? (bool) $payload['flags']['mobile'] : false;
}

public static function is_tablet($userAgent = '')
{
$payload = self::get_detection_payload($userAgent);
return isset($payload['flags']['tablet']) ? (bool) $payload['flags']['tablet'] : false;
}

public static function is_desktop($userAgent = '')
{
$payload = self::get_detection_payload($userAgent);
return isset($payload['flags']['desktop']) ? (bool) $payload['flags']['desktop'] : false;
}

public static function device_type($userAgent = '')
{
$payload = self::get_detection_payload($userAgent);
return isset($payload['device_type']) ? (string) $payload['device_type'] : 'desktop';
}

public static function brand($userAgent = '')
{
$payload = self::get_detection_payload($userAgent);
return isset($payload['device_brand']) ? (string) $payload['device_brand'] : '';
}

public static function model($userAgent = '')
{
$payload = self::get_detection_payload($userAgent);
return isset($payload['device_model']) ? (string) $payload['device_model'] : '';
}

public static function cached($userAgent = '')
{
$payload = self::get_detection_payload($userAgent);
return is_array($payload) ? $payload : array();
}

public static function clear_cache()
{

self::$cache = array();

self::$cache_stats = array(
'memory_hits' => 0,
'object_hits' => 0,
'transient_hits' => 0,
'misses' => 0,
);

if (function_exists('wp_cache_flush_group')) {
wp_cache_flush_group('ccsp_mailer_device_detector');
}

self::log('info', 'Device detector caches cleared');
}

private static function get_detection_payload($userAgent = '', $force = false)
{

$ua = self::normalize_user_agent($userAgent);

$key = 'ccsp_device_detector_' . md5($ua);

if (!$force && !empty(self::$config['enable_cache'])) {

if (isset(self::$cache[$key])) {
self::$cache_stats['memory_hits']++;
return self::$cache[$key];
}

if (function_exists('wp_cache_get')) {
$cached = wp_cache_get($key, 'ccsp_mailer_device_detector');
if (false !== $cached && is_array($cached) && !empty($cached)) {
self::$cache[$key] = $cached;
self::$cache_stats['object_hits']++;
return $cached;
}
}

if (function_exists('get_transient')) {
$cached = get_transient($key);
if (false !== $cached && is_array($cached) && !empty($cached)) {
self::$cache[$key] = $cached;

if (function_exists('wp_cache_set')) {
wp_cache_set($key, $cached, 'ccsp_mailer_device_detector', self::$config['cache_duration']);
}
self::$cache_stats['transient_hits']++;
return $cached;
}
}
}

self::$cache_stats['misses']++;

self::bootstrap_library();

$payload = self::build_payload($ua);

self::$cache[$key] = $payload;

if (!empty(self::$config['enable_cache'])) {
$duration = (int) self::$config['cache_duration'];
if ($duration <= 0) {
$duration = 21600;
}

if (function_exists('wp_cache_set')) {
wp_cache_set($key, $payload, 'ccsp_mailer_device_detector', $duration);
}

if (function_exists('set_transient')) {
set_transient($key, $payload, $duration);
}
}

return $payload;
}

private static function build_payload($ua)
{
self::log('debug', 'Starting device detection', array(
'user_agent' => self::shorten_ua($ua),
'library_ready' => self::$library_ready,
));

$detector = self::create_detector($ua);

$browser = self::parse_browser($ua, $detector);
$os = self::parse_os($ua, $detector);
$device = self::parse_device($ua, $detector);
$bot = self::parse_bot($ua, $detector);

$is_mobile = self::parse_is_mobile($ua, $detector);
$is_tablet = self::parse_is_tablet($ua, $detector);
$is_desktop = self::parse_is_desktop($ua, $detector, $is_mobile, $is_tablet, $bot);

$device_type = self::parse_device_type($ua, $device, $is_mobile, $is_tablet, $bot);
$brand = self::parse_brand($device);
$model = self::parse_model($device);
$client_type = self::resolve_client_type($ua, $browser, $bot);
$cpu_architecture = self::detect_cpu_architecture($ua);

$payload = array(

'device' => array(
'type' => $device_type,
'brand' => $brand,
'model' => $model,
'name' => isset($device['name']) ? $device['name'] : '',
'brand_name' => isset($device['brand_name']) ? $device['brand_name'] : '',
),
'browser' => array(
'name' => isset($browser['name']) ? $browser['name'] : '',
'version' => isset($browser['version']) ? $browser['version'] : '',
'engine' => isset($browser['engine']) ? $browser['engine'] : '',
'family' => isset($browser['family']) ? $browser['family'] : '',
),
'os' => array(
'name' => isset($os['name']) ? $os['name'] : '',
'family' => isset($os['family']) ? $os['family'] : '',
'version' => isset($os['version']) ? $os['version'] : '',
),
'client' => array(
'type' => $client_type,
),
'bot' => array(
'is_bot' => isset($bot['is_bot']) ? (bool) $bot['is_bot'] : false,
'name' => isset($bot['name']) ? $bot['name'] : '',
'category' => isset($bot['category']) ? $bot['category'] : '',
),
'flags' => array(
'mobile' => $is_mobile,
'tablet' => $is_tablet,
'desktop' => $is_desktop,
),
'cpu' => array(
'architecture' => $cpu_architecture,
),
'user_agent' => $ua,

'device_type' => $device_type,
'device_name' => isset($device['name']) ? $device['name'] : '',
'device_model' => $model,
'device_brand' => $brand,
'device_brand_name' => isset($device['brand_name']) ? $device['brand_name'] : '',
'browser_name' => isset($browser['name']) ? $browser['name'] : '',
'browser_family' => isset($browser['family']) ? $browser['family'] : '',
'browser_version' => isset($browser['version']) ? $browser['version'] : '',
'browser_engine' => isset($browser['engine']) ? $browser['engine'] : '',
'os_name' => isset($os['name']) ? $os['name'] : '',
'os_family' => isset($os['family']) ? $os['family'] : '',
'os_version' => isset($os['version']) ? $os['version'] : '',
'client_type' => $client_type,
'is_mobile' => $is_mobile,
'is_tablet' => $is_tablet,
'is_desktop' => $is_desktop,
'is_bot' => isset($bot['is_bot']) ? (bool) $bot['is_bot'] : false,
'bot_name' => isset($bot['name']) ? $bot['name'] : '',
'bot_category' => isset($bot['category']) ? $bot['category'] : '',
'cpu_architecture' => $cpu_architecture,
'raw_user_agent' => $ua,
'detected_at' => function_exists('current_time') ? current_time('mysql') : gmdate('Y-m-d H:i:s'),
'source' => $detector ? 'library' : 'fallback',
);

self::log('debug', 'Device detection completed', array(
'device_type' => $payload['device_type'],
'browser' => $payload['browser_name'],
'os' => $payload['os_name'],
'source' => $payload['source'],
));

return $payload;
}

private static function bootstrap_library()
{

if (self::$library_ready) {
return;
}

$autoload_path = dirname(__DIR__) . '/package/vendor/autoload.php';

if (defined('CCSP_MAILER_PACKAGE_DIR')) {
$candidate = rtrim((string) CCSP_MAILER_PACKAGE_DIR, '/') . '/vendor/autoload.php';
if (file_exists($candidate)) {
$autoload_path = $candidate;
}
}

if (!file_exists($autoload_path)) {
self::$library_error = 'Autoload not found: ' . $autoload_path;
self::log('error', self::$library_error, array('path' => $autoload_path));
return;
}

try {

require_once $autoload_path;

if (class_exists('DeviceDetector\\DeviceDetector')) {
self::$library_ready = true;
self::$library_error = null;
self::log('info', 'DeviceDetector library loaded', array('path' => $autoload_path));
return;
}

self::$library_error = 'DeviceDetector class not available after autoload';
self::log('error', self::$library_error, array('path' => $autoload_path));
} catch (Throwable $e) {
self::$library_error = $e->getMessage();
self::log('error', 'DeviceDetector bootstrap failed', array(
'message' => $e->getMessage(),
'path' => $autoload_path,
));
}
}

private static function create_detector($ua)
{

if (!self::$library_ready || empty($ua)) {
return null;
}

try {
$detector = new \DeviceDetector\DeviceDetector($ua);
$detector->parse();
return $detector;
} catch (Throwable $e) {
self::log('error', 'DeviceDetector parse failure', array(
'message' => $e->getMessage(),
'user_agent' => self::shorten_ua($ua),
));
return null;
}
}

private static function parse_browser($ua, $detector)
{

if ($detector) {
try {
$browser = array(
'name' => (string) $detector->getClient('name'),
'version' => (string) $detector->getClient('version'),
'engine' => (string) $detector->getClient('engine'),
'family' => (string) $detector->getClient('short_name') ?: self::browser_family((string) $detector->getClient('name')),
);

if (!empty($browser['name'])) {
return $browser;
}
} catch (Throwable $e) {
self::log('warning', 'Library browser parse failed; using fallback', array(
'message' => $e->getMessage(),
));
}
}

return self::fallback_browser($ua);
}

private static function parse_os($ua, $detector)
{
if ($detector) {
try {
$os = array(
'name' => (string) $detector->getOs('name'),
'family' => (string) $detector->getOs('family'),
'version' => (string) $detector->getOs('version'),
);

if (!empty($os['name'])) {
return $os;
}
} catch (Throwable $e) {
self::log('warning', 'Library OS parse failed; using fallback', array(
'message' => $e->getMessage(),
));
}
}

return self::fallback_os($ua);
}

private static function parse_device($ua, $detector)
{
if ($detector) {
try {
$device = array(
'type' => self::normalize_device_type_name($detector->getDeviceName()),
'name' => (string) $detector->getDeviceName(),
'brand' => (string) $detector->getBrand(),
'brand_name' => (string) $detector->getBrandName(),
'model' => (string) $detector->getModel(),
);

if (!empty($device['name']) || !empty($device['brand']) || !empty($device['model'])) {
return $device;
}
} catch (Throwable $e) {
self::log('warning', 'Library device parse failed; using fallback', array(
'message' => $e->getMessage(),
));
}
}

return self::fallback_device($ua);
}

private static function parse_bot($ua, $detector)
{
if ($detector) {
try {
if ($detector->isBot()) {
$raw_bot = $detector->getBot();
return array(
'is_bot' => true,
'name' => is_array($raw_bot) && isset($raw_bot['name']) ? (string) $raw_bot['name'] : '',
'category' => is_array($raw_bot) && isset($raw_bot['category']) ? (string) $raw_bot['category'] : '',
);
}
} catch (Throwable $e) {
self::log('warning', 'Library bot parse failed; using fallback', array(
'message' => $e->getMessage(),
));
}
}

$is_bot = self::contains($ua, array('bot', 'crawl', 'spider', 'slurp', 'bingpreview', 'facebookexternalhit', 'googlebot', 'semrush'));

return array(
'is_bot' => $is_bot,
'name' => $is_bot ? 'Bot' : '',
'category' => '',
);
}

private static function parse_is_mobile($ua, $detector)
{
if ($detector) {
try {
if ($detector->isSmartphone() || $detector->isFeaturePhone()) {
return true;
}
} catch (Throwable $e) {
self::log('warning', 'Library isMobile check failed; using fallback', array(
'message' => $e->getMessage(),
));
}
}

return self::contains($ua, array('mobile', 'android', 'iphone', 'ipod'))
&& !self::contains($ua, array('ipad', 'tablet'));
}

private static function parse_is_tablet($ua, $detector)
{
if ($detector) {
try {
if ($detector->isTablet()) {
return true;
}
} catch (Throwable $e) {
self::log('warning', 'Library isTablet check failed; using fallback', array(
'message' => $e->getMessage(),
));
}
}

return self::contains($ua, array('ipad', 'tablet'));
}

private static function parse_is_desktop($ua, $detector, $is_mobile, $is_tablet, $bot)
{
if ($detector) {
try {
if ($detector->isDesktop()) {
return true;
}
} catch (Throwable $e) {
self::log('warning', 'Library isDesktop check failed; using fallback', array(
'message' => $e->getMessage(),
));
}
}

return !$is_mobile && !$is_tablet && empty($bot['is_bot']);
}

private static function parse_device_type($ua, $device, $is_mobile, $is_tablet, $bot)
{

if (!empty($device['type'])) {
return $device['type'];
}

if ($is_tablet) {
return 'tablet';
}

if ($is_mobile) {
return 'mobile';
}

if (!empty($bot['is_bot'])) {
return 'bot';
}

return 'desktop';
}

private static function parse_brand($device)
{
if (!is_array($device)) {
return '';
}
if (!empty($device['brand_name'])) {
return (string) $device['brand_name'];
}
if (!empty($device['brand'])) {
return (string) $device['brand'];
}
return '';
}

private static function parse_model($device)
{
if (!is_array($device)) {
return '';
}
return isset($device['model']) ? (string) $device['model'] : '';
}

private static function resolve_client_type($ua, $browser, $bot)
{
if (!empty($bot['is_bot'])) {
return 'bot';
}
if (!empty($browser['name'])) {
return 'browser';
}
return 'unknown';
}

private static function detect_cpu_architecture($ua)
{
$value = strtolower((string) $ua);

if (strpos($value, 'x86_64') !== false
|| strpos($value, 'amd64') !== false
|| strpos($value, 'x64') !== false
|| strpos($value, 'win64') !== false
) {
return 'x64';
}

if (strpos($value, 'aarch64') !== false
|| strpos($value, 'arm64') !== false
|| strpos($value, 'armv8') !== false
) {
return 'arm64';
}

if (strpos($value, 'arm') !== false) {
return 'arm';
}

if (strpos($value, 'wow64') !== false || strpos($value, 'i686') !== false || strpos($value, 'i386') !== false) {
return 'x86';
}

return '';
}

private static function normalize_user_agent($userAgent) {
$ua = is_string($userAgent) ? trim($userAgent) : '';

if ($ua === '') {
$server_user_agent = isset($_SERVER['HTTP_USER_AGENT'])
&& is_string($_SERVER['HTTP_USER_AGENT'])
? wp_unslash($_SERVER['HTTP_USER_AGENT'])
: '';

$ua = $server_user_agent;
}

$ua = sanitize_text_field($ua);

if (strlen($ua) > 1000) {
$ua = substr($ua, 0, 1000);
}

return $ua;
}

private static function shorten_ua($userAgent)
{
$userAgent = (string) $userAgent;
if (strlen($userAgent) <= 120) {
return $userAgent;
}
return substr($userAgent, 0, 117) . '...';
}

private static function empty_payload($ua)
{
return array(
'device' => array('type' => 'desktop', 'brand' => '', 'model' => '', 'name' => '', 'brand_name' => ''),
'browser' => array('name' => '', 'version' => '', 'engine' => '', 'family' => ''),
'os' => array('name' => '', 'family' => '', 'version' => ''),
'client' => array('type' => 'unknown'),
'bot' => array('is_bot' => false, 'name' => '', 'category' => ''),
'flags' => array('mobile' => false, 'tablet' => false, 'desktop' => true),
'cpu' => array('architecture' => ''),
'user_agent' => $ua,
'device_type' => 'desktop',
'device_name' => '',
'device_model' => '',
'device_brand' => '',
'device_brand_name' => '',
'browser_name' => '',
'browser_family' => '',
'browser_version' => '',
'browser_engine' => '',
'os_name' => '',
'os_family' => '',
'os_version' => '',
'client_type' => 'unknown',
'is_mobile' => false,
'is_tablet' => false,
'is_desktop' => true,
'is_bot' => false,
'bot_name' => '',
'bot_category' => '',
'cpu_architecture' => '',
'raw_user_agent' => $ua,
'detected_at' => function_exists('current_time') ? current_time('mysql') : gmdate('Y-m-d H:i:s'),
'source' => 'empty',
);
}

private static function log($level, $message, $context = array())
{
$level = strtolower((string) $level);
$prefix = isset(self::$config['log_prefix']) ? self::$config['log_prefix'] : '[CCSP_DeviceDetector]';
$full_message = $prefix . ' [' . strtoupper($level) . '] ' . $message;

$encoded_context = '';
if (!empty($context)) {
$encoded_context = function_exists('wp_json_encode') ? wp_json_encode($context) : json_encode($context);
if ($encoded_context === false) {
$encoded_context = '(unserializable context)';
}
}

if (function_exists('ccsp_log')) {
try {
ccsp_log($full_message, $context, $level);
} catch (\Throwable $e) {

}
}

if (function_exists('error_log')) {
try {
;
} catch (\Throwable $e) {

}
}
}

private static function fallback_browser($ua)
{
$value = strtolower((string) $ua);

$browser = array(
'name' => '',
'version' => '',
'engine' => '',
'family' => '',
);

if (strpos($value, 'edg/') !== false || strpos($value, 'edge/') !== false) {
$browser['name'] = 'Edge';
$browser['family'] = 'Edge';
$browser['engine'] = 'Blink';
} elseif (strpos($value, 'opr/') !== false || strpos($value, 'opera') !== false) {
$browser['name'] = 'Opera';
$browser['family'] = 'Opera';
$browser['engine'] = 'Blink';
} elseif (strpos($value, 'chrome/') !== false || strpos($value, 'crios/') !== false) {
$browser['name'] = 'Chrome';
$browser['family'] = 'Chrome';
$browser['engine'] = 'Blink';
} elseif (strpos($value, 'firefox/') !== false || strpos($value, 'fxios/') !== false) {
$browser['name'] = 'Firefox';
$browser['family'] = 'Firefox';
$browser['engine'] = 'Gecko';
} elseif (strpos($value, 'safari/') !== false) {
$browser['name'] = 'Safari';
$browser['family'] = 'Safari';
$browser['engine'] = 'WebKit';
} elseif (self::contains($ua, array('bot', 'crawl', 'spider', 'slurp'))) {
$browser['name'] = 'Bot';
$browser['family'] = 'Bot';
$browser['engine'] = 'None';
}

if (!empty($browser['name'])) {
$browser['version'] = self::extract_version($value, $browser['name']);
}

return $browser;
}

private static function fallback_os($ua)
{
$value = strtolower((string) $ua);

$os = array(
'name' => '',
'family' => '',
'version' => '',
);

if (strpos($value, 'windows nt 10') !== false || strpos($value, 'windows nt 11') !== false) {
$os['name'] = 'Windows';
$os['family'] = 'Windows';
$os['version'] = '10/11';
} elseif (strpos($value, 'windows') !== false) {
$os['name'] = 'Windows';
$os['family'] = 'Windows';
$os['version'] = '';
} elseif (strpos($value, 'android') !== false) {
$os['name'] = 'Android';
$os['family'] = 'Android';
$os['version'] = self::extract_version($value, 'android');
} elseif (strpos($value, 'iphone') !== false || strpos($value, 'ipad') !== false || strpos($value, 'ipod') !== false) {
$os['name'] = 'iOS';
$os['family'] = 'iOS';
$os['version'] = self::extract_version($value, 'os ');
} elseif (strpos($value, 'mac os') !== false || strpos($value, 'macintosh') !== false) {
$os['name'] = 'macOS';
$os['family'] = 'macOS';
$os['version'] = self::extract_version($value, 'mac os');
} elseif (strpos($value, 'linux') !== false) {
$os['name'] = 'Linux';
$os['family'] = 'Linux';
$os['version'] = '';
} elseif (strpos($value, 'cros') !== false) {
$os['name'] = 'Chrome OS';
$os['family'] = 'Chrome OS';
$os['version'] = '';
}

return $os;
}

private static function fallback_device($ua)
{
$value = strtolower((string) $ua);

$device = array(
'type' => 'desktop',
'name' => 'Desktop',
'brand' => '',
'brand_name' => '',
'model' => '',
);

if (strpos($value, 'ipad') !== false || strpos($value, 'tablet') !== false) {
$device['type'] = 'tablet';
$device['name'] = 'Tablet';
if (strpos($value, 'ipad') !== false) {
$device['brand'] = 'AP';
$device['brand_name'] = 'Apple';
$device['model'] = 'iPad';
}
} elseif (strpos($value, 'iphone') !== false) {
$device['type'] = 'mobile';
$device['name'] = 'Mobile';
$device['brand'] = 'AP';
$device['brand_name'] = 'Apple';
$device['model'] = 'iPhone';
} elseif (strpos($value, 'android') !== false || strpos($value, 'mobile') !== false) {
$device['type'] = 'mobile';
$device['name'] = 'Mobile';
}

return $device;
}

private static function browser_family($browserName)
{
return (string) $browserName;
}

private static function normalize_device_type_name($value)
{
$value = strtolower(trim((string) $value));

if ($value === '' || $value === 'unknown') {
return 'desktop';
}

$map = array(
'smartphone' => 'mobile',
'feature phone' => 'feature phone',
'tablet' => 'tablet',
'phablet' => 'phablet',
'desktop' => 'desktop',
'tv' => 'tv',
'car browser' => 'car browser',
'console' => 'console',
'camera' => 'camera',
'wearable' => 'wearable',
'smart display' => 'smart display',
'smart speaker' => 'smart speaker',
);

return isset($map[$value]) ? $map[$value] : $value;
}

private static function extract_version($ua, $token)
{
$token = trim((string) $token);
if ($token === '') {
return '';
}
preg_match('/' . preg_quote($token, '/') . '\/([^\s;]+)/i', $ua, $matches);
return isset($matches[1]) ? $matches[1] : '';
}

private static function contains($haystack, $tokens)
{
$value = strtolower((string) $haystack);
if ($value === '' || !is_array($tokens)) {
return false;
}
foreach ($tokens as $token) {
$token = strtolower((string) $token);
if ($token !== '' && strpos($value, $token) !== false) {
return true;
}
}
return false;
}

public static function register_helpers()
{
if (self::$helpers_registered) {
return;
}

if (!function_exists('ccsp_detect_device')) {

function ccsp_detect_device($userAgent = '')
{
return CCSP_Mailer_Device_Detector::resolve_device_data($userAgent);
}
}

if (!function_exists('ccsp_get_device_info')) {

function ccsp_get_device_info($userAgent = '')
{
return ccsp_detect_device($userAgent);
}
}

if (!function_exists('ccsp_detect_current_device')) {

function ccsp_detect_current_device()
{
return CCSP_Mailer_Device_Detector::detect_current();
}
}

if (!function_exists('ccsp_is_mobile_device')) {

function ccsp_is_mobile_device($userAgent = '')
{
return CCSP_Mailer_Device_Detector::is_mobile($userAgent);
}
}

if (!function_exists('ccsp_is_tablet_device')) {

function ccsp_is_tablet_device($userAgent = '')
{
return CCSP_Mailer_Device_Detector::is_tablet($userAgent);
}
}

if (!function_exists('ccsp_is_desktop_device')) {

function ccsp_is_desktop_device($userAgent = '')
{
return CCSP_Mailer_Device_Detector::is_desktop($userAgent);
}
}

if (!function_exists('ccsp_is_bot_device')) {

function ccsp_is_bot_device($userAgent = '')
{
return CCSP_Mailer_Device_Detector::is_bot($userAgent);
}
}

if (!function_exists('ccsp_get_browser_info')) {

function ccsp_get_browser_info($userAgent = '')
{
return CCSP_Mailer_Device_Detector::browser($userAgent);
}
}

if (!function_exists('ccsp_get_os_info')) {

function ccsp_get_os_info($userAgent = '')
{
return CCSP_Mailer_Device_Detector::os($userAgent);
}
}

if (!function_exists('ccsp_get_device_type')) {

function ccsp_get_device_type($userAgent = '')
{
return CCSP_Mailer_Device_Detector::device_type($userAgent);
}
}

if (!function_exists('ccsp_clear_device_cache')) {

function ccsp_clear_device_cache()
{
CCSP_Mailer_Device_Detector::clear_cache();
}
}

self::$helpers_registered = true;

}
}
}

if (class_exists('CCSP_Mailer_Device_Detector')) {
CCSP_Mailer_Device_Detector::register_helpers();
}