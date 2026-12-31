<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Logger {

private static $default_log_dir = 'ccsp_mailer_logs/';

private static $log_file_prefix = 'ccsp_mailer';

private static $log_file_extension = '.php';

private static $log_token_option = 'ccsp_mailer_log_suffix';

private static $log_token_cache = null;

private static $log_guard_line = "<?php exit; ?>\n";

private static $legacy_purged_option = 'ccsp_mailer_legacy_logs_purged';

private static $cache_validity = 3600;

private static $graceful_failure = true;

private static $use_wp_cache = true;

private static $cache_group = 'ccsp_mailer';

private static $cache_key = 'ccsp_logger_settings';

private static $sensitive_fields = [
'password',
'pwd',
'passwd',
'secret',
'token',
'api_key',
'api_secret',
'key',
'access_token',
'refresh_token',
'auth_header',
'authorization',
'x-api-key',
'x_api_key',
'stripe_key',
'sendgrid_key',
'mailgun_key',
'ses_secret',
'oauth_token',
'bearer_token',
'smtp_password',
'service_account_json',
'private_key',
'client_secret',
];

private static $log_levels = [
'DEBUG' => 0,
'INFO' => 1,
'SUCCESS' => 2,
'WARNING' => 3,
'ERROR' => 4,
'CRITICAL' => 5,
];

private static $level_names = [
'DEBUG' => 'Debug',
'INFO' => 'Info',
'SUCCESS' => 'Success',
'WARNING' => 'Warning',
'ERROR' => 'Error',
'CRITICAL' => 'Critical',
];

private static $enabled = false;

private static $minimum_level = 3;

private static $log_channel = 'all';

private static $include_stack_traces = true;

private static $include_request_data = true;

private static $include_response_data = true;

private static $include_user_context = true;

private static $retention_days = 30;

private static $max_file_size_mb = 5;

private static $max_files = 10;

private static $auto_rotate = true;

private static $include_memory_usage = true;

private static $compress_old_logs = false;

private static $log_format = 'json';

private static $date_format = 'Y-m-d H:i:s';

private static $include_ip_address = true;

private static $deduplication = false;

private static $rate_limiting = false;

private static $sampling_rate = 100;

private static $log_dir = '';

private static $instance = null;

private static $cached_settings = null;

private static $cache_timestamp = 0;

private static $open_files = [];

private static $settings_loaded = false;

private static $initialized = false;

private static $last_entry_hashes = [];

private static $rate_counters = [];

public static function get_instance() {
if (self::$instance === null) {
self::$instance = new self();
}
return self::$instance;
}

public static function init() {
if (self::$initialized) {
return true;
}

if (!defined('ABSPATH')) {
return false;
}

try {

self::load_settings();

self::purge_legacy_log_files();

if (!self::is_enabled()) {
self::$initialized = true;
return true;
}

if (!self::setup_directory()) {
return false;
}

set_error_handler(['CCSP_Logger', 'handle_php_error']);
register_shutdown_function(['CCSP_Logger', 'handle_fatal_error']);

self::$initialized = true;
return true;

} catch (Exception $e) {
if (!self::$graceful_failure) {
throw $e;
}
return false;
}
}

public static function debuglevel($message, $context = [], $include_trace = false) {
self::log('DEBUG', $message, $context, $include_trace);
}

public static function info($message, $context = []) {
self::log('INFO', $message, $context);
}

public static function success($message, $context = []) {
self::log('SUCCESS', $message, $context);
}

public static function warning($message, $context = []) {
self::log('WARNING', $message, $context);
}

public static function error($message, $context = [], $include_trace = true) {
self::log('ERROR', $message, $context, $include_trace);
}

public static function critical($message, $context = [], $include_trace = true) {
self::log('CRITICAL', $message, $context, $include_trace);
}

public static function exception($exception, $context_message = '', $context_data = []) {
if (!self::is_enabled()) {
return;
}

$context = array_merge([
'exception_type' => get_class($exception),
'exception_code' => $exception->getCode(),
'exception_message' => $exception->getMessage(),
], $context_data);

self::log('CRITICAL', $context_message ?: $exception->getMessage(), $context, true);
}

public static function log_compat($message, $context = [], $level = 'info') {
$level = strtoupper($level);
if (!isset(self::$log_levels[$level])) {
$level = 'INFO';
}
self::log($level, $message, $context);
}

public static function cleanup_old_logs() {
if (!self::is_enabled()) {
return 0;
}

try {
$log_dir = self::get_log_directory();
if (!is_dir($log_dir)) {
return 0;
}

$retention_days = self::$retention_days ?? 30;
$cutoff_time = time() - ($retention_days * 86400);
$deleted = 0;

foreach ((array) glob(self::get_log_files_glob()) as $file) {
if (filemtime($file) < $cutoff_time) {

if (self::$compress_old_logs && extension_loaded('zlib')) {
self::compress_log_file($file);
}
// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink, WordPress.PHP.NoSilencedErrors.Discouraged -- Direct temporary file cleanup returning boolean status.
if (@unlink($file)) {
$deleted++;
}
}
}

return $deleted;

} catch (Exception $e) {
if (!self::$graceful_failure) {
throw $e;
}
return 0;
}
}

public static function clear_all_logs() {
if (!self::is_enabled()) {
return 0;
}

try {
$log_dir = self::get_log_directory();
if (!is_dir($log_dir)) {
return 0;
}

$deleted = 0;

foreach ((array) glob(self::get_log_files_glob()) as $file) {
// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink, WordPress.PHP.NoSilencedErrors.Discouraged -- Direct log file cleanup returning boolean status.
if (@unlink($file)) {
$deleted++;
}
}

return $deleted;

} catch (Exception $e) {
if (!self::$graceful_failure) {
throw $e;
}
return 0;
}
}

public static function get_log_directory() {
if (empty(self::$log_dir)) {
$upload_dir = wp_upload_dir();
self::$log_dir = trailingslashit($upload_dir['basedir']) . self::$default_log_dir;
}
return self::$log_dir;
}

public static function get_log_token() {

if (null !== self::$log_token_cache) {
return self::$log_token_cache;
}

$token = get_option(self::$log_token_option, '');

if (
is_string($token)
&& preg_match('/\A[A-Za-z0-9]{24}\z/', $token)
) {
self::$log_token_cache = $token;
return $token;
}

$generated = wp_generate_password(24, false, false);

if (add_option(self::$log_token_option, $generated, '', false)) {
self::$log_token_cache = $generated;
return $generated;
}

$token = get_option(self::$log_token_option, '');

if (
is_string($token)
&& preg_match('/\A[A-Za-z0-9]{24}\z/', $token)
) {
self::$log_token_cache = $token;
return $token;
}

update_option(self::$log_token_option, $generated, false);
self::$log_token_cache = $generated;

return $generated;
}

public static function get_log_files_glob() {
return self::get_log_directory() . self::$log_file_prefix . '-' . self::get_log_token() . '*';
}

public static function get_log_configuration() {
return self::get_settings();
}

private static function purge_legacy_log_files() {

if (get_option(self::$legacy_purged_option)) {
return;
}

$log_dir = self::get_log_directory();

if (!is_dir($log_dir)) {
update_option(self::$legacy_purged_option, 1, false);
return;
}

$legacy_files = array_merge(
(array) glob($log_dir . self::$log_file_prefix . '-*.log*'),
(array) glob($log_dir . self::$log_file_prefix . '.log*')
);

$purge_succeeded = true;

foreach ($legacy_files as $file) {
if (!is_file($file)) {
continue;
}

// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink, WordPress.PHP.NoSilencedErrors.Discouraged -- Removing legacy predictable-name logs during migration.
if (!@unlink($file) && file_exists($file)) {
$purge_succeeded = false;
}
}

if ($purge_succeeded) {
update_option(self::$legacy_purged_option, 1, false);
}

}

// // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink, WordPress.PHP.NoSilencedErrors.Discouraged -- One-time removal of legacy predictable-name log files.

public static function is_enabled() {

if (!self::$settings_loaded) {
self::load_settings();
}

return (bool) self::$enabled;
}

public static function reload_settings() {
self::load_settings(true);
}

public static function get_settings() {
if (!self::$settings_loaded) {
self::load_settings();
}

return [
'enabled' => self::$enabled,
'minimum_level' => self::$minimum_level,
'log_channel' => self::$log_channel,
'include_stack_traces' => self::$include_stack_traces,
'include_request_data' => self::$include_request_data,
'include_response_data' => self::$include_response_data,
'include_user_context' => self::$include_user_context,
'retention_days' => self::$retention_days,
'max_file_size_mb' => self::$max_file_size_mb,
'max_files' => self::$max_files,
'auto_rotate' => self::$auto_rotate,
'include_memory_usage' => self::$include_memory_usage,
'compress_old_logs' => self::$compress_old_logs,
'log_format' => self::$log_format,
'date_format' => self::$date_format,
'include_ip_address' => self::$include_ip_address,
'deduplication' => self::$deduplication,
'rate_limiting' => self::$rate_limiting,
'sampling_rate' => self::$sampling_rate,
'log_directory' => self::get_log_directory(),
];
}

public static function handle_php_error($errno, $errstr, $errfile, $errline) {
if (!self::is_enabled()) {
return false;
}

$level = 'WARNING';
switch ($errno) {
case E_ERROR:
case E_CORE_ERROR:
case E_COMPILE_ERROR:
$level = 'CRITICAL';
break;
case E_WARNING:
case E_CORE_WARNING:
case E_COMPILE_WARNING:
$level = 'WARNING';
break;
case E_NOTICE:
case E_DEPRECATED:
$level = 'INFO';
break;
}

self::log($level, "PHP Error: {$errstr}", [
'error_file' => $errfile,
'error_line' => $errline,
'error_code' => $errno,
], true);

return false;
}

public static function handle_fatal_error() {
if (!self::is_enabled()) {
return;
}

$error = error_get_last();
if ($error && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR])) {
self::log('CRITICAL', "Fatal PHP Error: {$error['message']}", [
'error_file' => $error['file'],
'error_line' => $error['line'],
'error_type' => $error['type'],
], true);
}
}

private static function log($level, $message, $context = [], $include_trace = false) {

if (!self::is_enabled()) {
return;
}

try {

$level = strtoupper($level);
if (!isset(self::$log_levels[$level])) {
$level = 'INFO';
}

$level_value = self::$log_levels[$level];
if ($level_value < self::$minimum_level) {
return;
}

if (!self::should_log_channel()) {
return;
}

if (self::$rate_limiting && !self::should_sample_log()) {
return;
}

$timestamp = current_time('mysql');
$wp_timezone = wp_timezone_string();
$caller_info = self::get_caller_info(3);

$context = self::mask_sensitive_data($context);

$log_entry = [
'timestamp' => self::format_timestamp($timestamp),
'timezone' => $wp_timezone,
'level' => $level,
'level_value' => $level_value,
'message' => (string) $message,
'context' => (array) $context,
'caller' => $caller_info,
'memory' => self::$include_memory_usage ? self::get_memory_usage() : [],
];

if (self::$include_request_data) {
$log_entry['request'] = self::get_request_context();
}

if ($include_trace && (self::$log_levels[$level] >= self::$log_levels['ERROR'])) {
if (self::$include_stack_traces) {
$log_entry['stack_trace'] = self::get_stack_trace(3);
}
}

if (self::$deduplication && self::is_duplicate_entry($log_entry)) {
return;
}

$formatted = self::format_entry($log_entry);
self::write_to_file($formatted, $level);

} catch (Exception $e) {
if (!self::$graceful_failure) {
throw $e;
}

}
}

private static function should_log_channel() {
if (self::$log_channel === 'all') {
return true;
}

$channels = explode(',', self::$log_channel);
$current_context = self::get_current_context();

return in_array($current_context, array_map('trim', $channels));
}

private static function get_current_context() {
if (defined('DOING_CRON') && DOING_CRON) {
return 'cron';
}
if (defined('DOING_AJAX') && DOING_AJAX) {
return 'api';
}
if (defined('WP_CLI') && WP_CLI) {
return 'cli';
}
return 'default';
}

private static function should_sample_log() {
if (self::$sampling_rate >= 100) {
return true;
}

return ( wp_rand( 0, 100 ) <= self::$sampling_rate );

}

private static function is_duplicate_entry($entry) {
$hash = md5(json_encode([
$entry['message'],
$entry['level'],
$entry['caller']['file'],
$entry['caller']['line'],
]));

if (isset(self::$last_entry_hashes[$hash])) {
$time_diff = time() - self::$last_entry_hashes[$hash];
if ($time_diff < 60) {
return true;
}
}

self::$last_entry_hashes[$hash] = time();

if (count(self::$last_entry_hashes) > 100) {
self::$last_entry_hashes = array_slice(self::$last_entry_hashes, -50, 50, true);
}

return false;
}

private static function format_timestamp($timestamp) {
if (self::$date_format === 'iso8601') {
return gmdate('c', strtotime($timestamp));
} elseif (self::$date_format === 'unix') {
return strtotime($timestamp);
} else {

return gmdate(self::$date_format, strtotime($timestamp));
}
}

private static function load_settings($force_refresh = false) {

if (!$force_refresh && self::$cached_settings !== null) {
$now = time();
$cache_age = $now - self::$cache_timestamp;

if ($cache_age < self::$cache_validity) {
return;
}
}

if (self::$use_wp_cache && !$force_refresh) {
$cached = wp_cache_get(self::$cache_key, self::$cache_group);
if ($cached !== false) {
self::apply_settings($cached);
self::$cached_settings = $cached;
self::$cache_timestamp = time();
return;
}
}

try {
if (!class_exists('CCSP_Mailer_Database')) {
self::$settings_loaded = false;
return;
}

$database = new CCSP_Mailer_Database();

$wpdb = $GLOBALS['wpdb'];
$settings_table = $wpdb->prefix . 'ccspmailer_meta';

$table_exists = $wpdb->get_var(
$wpdb->prepare(
'SHOW TABLES LIKE %s',
$wpdb->esc_like($settings_table)
)
) === $settings_table;

$raw = $table_exists
? $database->get_settings_op([

'debug_logs_enabled',
'debug_logs_min_level',
'debug_logs_channel',
'debug_logs_stack_traces',
'debug_logs_request_data',
'debug_logs_response_data',
'debug_logs_user_context',
'debug_logs_retention_period',
'debug_logs_max_file_size',
'debug_logs_max_files',
'debug_logs_auto_rotate',
'debug_logs_compress_old_logs',
'debug_logs_include_memory_usage',
'debug_logs_log_format',
'debug_logs_date_format',
'debug_logs_include_ip_address',
'debug_logs_deduplication',
'debug_logs_rate_limiting',
'debug_logs_sampling_rate',
])
: [];

$settings = [
'enabled' => (bool) ($raw['debug_logs_enabled'] ?? false),
'minimum_level' => self::normalize_log_level($raw['debug_logs_min_level'] ?? 'warning'),
'log_channel' => (string) ($raw['debug_logs_channel'] ?? 'all'),
'include_stack_traces' => (bool) ($raw['debug_logs_stack_traces'] ?? true),
'include_request_data' => (bool) ($raw['debug_logs_request_data'] ?? true),
'include_response_data' => (bool) ($raw['debug_logs_response_data'] ?? true),
'include_user_context' => (bool) ($raw['debug_logs_user_context'] ?? true),
'retention_days' => (int) ($raw['debug_logs_retention_period'] ?? 30),
'max_file_size_mb' => (int) ($raw['debug_logs_max_file_size'] ?? 5),
'max_files' => (int) ($raw['debug_logs_max_files'] ?? 10),
'auto_rotate' => (bool) ($raw['debug_logs_auto_rotate'] ?? true),
'include_memory_usage' => (bool) ($raw['debug_logs_include_memory_usage'] ?? true),
'compress_old_logs' => (bool) ($raw['debug_logs_compress_old_logs'] ?? false),
'log_format' => (string) ($raw['debug_logs_log_format'] ?? 'json'),
'date_format' => (string) ($raw['debug_logs_date_format'] ?? 'Y-m-d H:i:s'),
'include_ip_address' => (bool) ($raw['debug_logs_include_ip_address'] ?? true),
'deduplication' => (bool) ($raw['debug_logs_deduplication'] ?? false),
'rate_limiting' => (bool) ($raw['debug_logs_rate_limiting'] ?? false),
'sampling_rate' => (int) ($raw['debug_logs_sampling_rate'] ?? 100),
];

self::apply_settings($settings);

if (self::$use_wp_cache) {
wp_cache_set(self::$cache_key, $settings, self::$cache_group, self::$cache_validity);
}

self::$cached_settings = $settings;
self::$cache_timestamp = time();
self::$settings_loaded = true;

} catch (Exception $e) {
if (!self::$graceful_failure) {
throw $e;
}
self::$settings_loaded = false;
}
}

private static function apply_settings($settings) {
self::$enabled = (bool) ($settings['enabled'] ?? false);
self::$minimum_level = (int) ($settings['minimum_level'] ?? 3);
self::$log_channel = (string) ($settings['log_channel'] ?? 'all');
self::$include_stack_traces = (bool) ($settings['include_stack_traces'] ?? true);
self::$include_request_data = (bool) ($settings['include_request_data'] ?? true);
self::$include_response_data = (bool) ($settings['include_response_data'] ?? true);
self::$include_user_context = (bool) ($settings['include_user_context'] ?? true);
self::$retention_days = (int) ($settings['retention_days'] ?? 30);
self::$max_file_size_mb = (int) ($settings['max_file_size_mb'] ?? 5);
self::$max_files = (int) ($settings['max_files'] ?? 10);
self::$auto_rotate = (bool) ($settings['auto_rotate'] ?? true);
self::$include_memory_usage = (bool) ($settings['include_memory_usage'] ?? true);
self::$compress_old_logs = (bool) ($settings['compress_old_logs'] ?? false);
self::$log_format = (string) ($settings['log_format'] ?? 'json');
self::$date_format = (string) ($settings['date_format'] ?? 'Y-m-d H:i:s');
self::$include_ip_address = (bool) ($settings['include_ip_address'] ?? true);
self::$deduplication = (bool) ($settings['deduplication'] ?? false);
self::$rate_limiting = (bool) ($settings['rate_limiting'] ?? false);
self::$sampling_rate = (int) ($settings['sampling_rate'] ?? 100);
}

private static function normalize_log_level($level) {
if (is_numeric($level)) {
return (int) $level;
}

$level = strtoupper($level);
return self::$log_levels[$level] ?? 3;
}

private static function get_filesystem() {
global $wp_filesystem;

if (empty($wp_filesystem)) {
require_once ABSPATH . 'wp-admin/includes/file.php';
WP_Filesystem();
}

return $wp_filesystem ?: false;
}

private static function setup_directory() {
try {
$log_dir = self::get_log_directory();

if (!is_dir($log_dir)) {
wp_mkdir_p($log_dir);
}

if ( ! is_dir( $log_dir ) || ! wp_is_writable( $log_dir ) ) {
return false;
}

$filesystem = self::get_filesystem();

if (!$filesystem) {
return false;
}

$htaccess_content = implode(
"\n",
array(
'<IfModule mod_authz_core.c>',
' Require all denied',
'</IfModule>',
'<IfModule !mod_authz_core.c>',
' Order deny,allow',
' Deny from all',
'</IfModule>',
'Options -Indexes',
)
) . "\n";

if (!$filesystem->put_contents(
$log_dir . '.htaccess',
$htaccess_content,
FS_CHMOD_FILE
)) {
return false;
}

$index_file = $log_dir . 'index.php';
if (!file_exists($index_file)) {
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, WordPress.PHP.NoSilencedErrors.Discouraged -- Creating the blank index.php directory-listing guard.
@file_put_contents($index_file, "<?php // Silence is golden\n");
}

return true;

} catch (Exception $e) {
if (!self::$graceful_failure) {
throw $e;
}
return false;
}
}

private static function write_to_file($formatted, $level) {
try {
$log_dir = self::get_log_directory();
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable -- Direct log directory writability check.
if (!is_dir($log_dir) || !is_writable($log_dir)) {
return false;
}

$token = self::get_log_token();
if (self::$auto_rotate) {
$filename = $log_dir . self::$log_file_prefix . '-' . $token . '-' . gmdate('Y-m-d') . self::$log_file_extension;
} else {
$filename = $log_dir . self::$log_file_prefix . '-' . $token . self::$log_file_extension;
}

$needs_guard = !file_exists($filename) || 0 === filesize($filename);

if (file_exists($filename)) {
$file_size_mb = filesize($filename) / (1024 * 1024);
if ($file_size_mb >= self::$max_file_size_mb) {
self::rotate_log_file($filename);
}
}

// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming local file for line-by-line parsing.
$file_handle = fopen($filename, 'a');
if (!$file_handle) {
return false;
}

// // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Writing the PHP exit guard header to the log file.

// // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Writing log entry to open file handle.

if (!flock($file_handle, LOCK_EX)) {
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.
fclose($file_handle);
return false;
}

$file_stat = fstat($file_handle);

if (false === $file_stat) {
flock($file_handle, LOCK_UN);
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.
fclose($file_handle);
return false;
}

if (0 === (int) $file_stat['size']) {
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Writing the PHP exit guard to a new log file.
$guard_written = fwrite($file_handle, self::$log_guard_line);

if (strlen(self::$log_guard_line) !== $guard_written) {
flock($file_handle, LOCK_UN);
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.
fclose($file_handle);
return false;
}
}

$line = (string) $formatted . "\n";

// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Writing a log entry to the locked log file.
$line_written = fwrite($file_handle, $line);

flock($file_handle, LOCK_UN);
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.
fclose($file_handle);

return strlen($line) === $line_written;

// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.

} catch (Exception $e) {
if (!self::$graceful_failure) {
throw $e;
}
return false;
}
}

private static function rotate_log_file($filename) {
try {
$timestamp = gmdate('YmdHis');

$rotated_basename = preg_replace(
'~\.php$~',
'.rotated-' . $timestamp . '.php',
basename($filename)
);

if (!$rotated_basename || $rotated_basename === basename($filename)) {
return false;
}

$rotated_file = trailingslashit(dirname($filename))
. wp_unique_filename(dirname($filename), $rotated_basename);
// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename, WordPress.PHP.NoSilencedErrors.Discouraged -- Log file rotation returning boolean status.
if (@rename($filename, $rotated_file)) {

self::cleanup_old_log_files();
return true;
}
return false;

} catch (Exception $e) {
return false;
}
}

private static function cleanup_old_log_files() {
try {

$files = (array) glob(self::get_log_files_glob());

if (count($files) <= self::$max_files) {
return 0;
}

usort($files, function($a, $b) {
return filemtime($a) - filemtime($b);
});

$deleted = 0;
$to_delete = count($files) - self::$max_files;

for ($i = 0; $i < $to_delete; $i++) {
// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink, WordPress.PHP.NoSilencedErrors.Discouraged -- Direct temporary file cleanup returning boolean status.
if (@unlink($files[$i])) {
$deleted++;
}
}

return $deleted;

} catch (Exception $e) {
return 0;
}
}

private static function compress_log_file($filename) {
try {
if (!extension_loaded('zlib')) {
return false;
}

$compressed_file = $filename . '.gz';

// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading a log file for gzip compression.
$file_contents = file_get_contents($filename);
if ($file_contents === false) {
return false;
}

$compressed = gzencode($file_contents, 9);
if ($compressed === false) {
return false;
}

// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Writing the compressed log archive.
$result = file_put_contents($compressed_file, $compressed);

return $result !== false;

} catch (Exception $e) {
return false;
}
}

private static function format_entry($entry) {
if (self::$log_format === 'text') {
return self::format_text($entry);
} elseif (self::$log_format === 'structured') {
return self::format_structured($entry);
} else {

return self::format_json($entry);
}
}

private static function format_text($entry) {
$output = sprintf(
"[%s] [%s] %s\n",
$entry['timestamp'],
$entry['level'],
$entry['message']
);

if (!empty($entry['caller'])) {
$output .= sprintf(
" File: %s:%d in %s()\n",
$entry['caller']['file'],
$entry['caller']['line'],
$entry['caller']['function']
);
}

if (!empty($entry['context'])) {
$output .= " Context: " . json_encode($entry['context'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
}

if (!empty($entry['request'])) {
$output .= " Request: " . json_encode($entry['request'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
}

if (!empty($entry['memory'])) {
$output .= " Memory: " . json_encode($entry['memory'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
}

if (!empty($entry['stack_trace'])) {
$output .= " Stack Trace:\n";
foreach (explode("\n", $entry['stack_trace']) as $line) {
$output .= " " . $line . "\n";
}
}

return rtrim($output);
}

private static function format_structured($entry) {
$parts = [
'timestamp' => $entry['timestamp'],
'level' => $entry['level'],
'message' => $entry['message'],
'file' => $entry['caller']['file'] ?? 'unknown',
'line' => $entry['caller']['line'] ?? 0,
'function' => $entry['caller']['function'] ?? 'unknown',
];

if (!empty($entry['context'])) {
$parts['context'] = $entry['context'];
}

if (!empty($entry['request'])) {
$parts['request'] = $entry['request'];
}

if (!empty($entry['memory'])) {
$parts['memory'] = $entry['memory'];
}

if (!empty($entry['stack_trace'])) {
$parts['stack_trace'] = $entry['stack_trace'];
}

$output = '';
foreach ($parts as $key => $value) {
if (is_array($value)) {
$output .= sprintf("%s=%s | ", $key, json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
} else {
$output .= sprintf("%s=%s | ", $key, (string) $value);
}
}

return rtrim($output, ' | ');
}

private static function format_json($entry) {
$flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
return json_encode($entry, $flags);
}

private static function get_caller_info($depth = 3) {
$trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, $depth + 1);
$call = $trace[$depth] ?? [];

return [
'file' => basename($call['file'] ?? 'unknown'),
'line' => $call['line'] ?? 0,
'function' => $call['function'] ?? 'unknown',
'class' => $call['class'] ?? '',
'type' => $call['type'] ?? '',
];
}

private static function get_stack_trace($skip = 3) {
$trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);
$frames = [];

for ($i = $skip; $i < count($trace); $i++) {
$frame = $trace[$i];
$frames[] = sprintf(
'#%d %s:%d in %s()',
$i - $skip,
basename($frame['file'] ?? 'unknown'),
$frame['line'] ?? 0,
$frame['function'] ?? 'unknown'
);
}

return implode("\n", $frames);
}

private static function get_memory_usage() {
return [
'current' => size_format(memory_get_usage(true), 2),
'current_bytes' => memory_get_usage(true),
'peak' => size_format(memory_get_peak_usage(true), 2),
'peak_bytes' => memory_get_peak_usage(true),
'limit' => ini_get('memory_limit'),
];
}

private static function get_request_context() {
$context = [];

if (!self::$include_request_data) {
return $context;
}

$context['method'] = $_SERVER['REQUEST_METHOD'] ?? 'CLI';
$context['uri'] = $_SERVER['REQUEST_URI'] ?? '';

if (self::$include_ip_address) {
$context['ip'] = self::get_client_ip();
}

if (
self::$include_user_context &&
did_action('plugins_loaded') &&
function_exists('wp_get_current_user')
) {
$current_user = wp_get_current_user();

if ($current_user instanceof WP_User && $current_user->ID) {
$context['user_id'] = $current_user->ID;
$context['user_email'] = $current_user->user_email;
$context['user_roles'] = $current_user->roles;
}
}

if (defined('DOING_AJAX') && DOING_AJAX) {
$context['ajax_action'] = $_REQUEST['action'] ?? 'unknown';
}

if (defined('DOING_CRON') && DOING_CRON) {
$context['cron'] = true;
}

if (defined('WP_CLI') && WP_CLI) {
$context['cli'] = true;
}

return $context;
}

private static function get_client_ip() {
$ip = '';

if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
$ip = $_SERVER['HTTP_CF_CONNECTING_IP'];
} elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
$ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
} elseif (!empty($_SERVER['HTTP_X_FORWARDED'])) {
$ip = $_SERVER['HTTP_X_FORWARDED'];
} elseif (!empty($_SERVER['HTTP_X_REAL_IP'])) {
$ip = $_SERVER['HTTP_X_REAL_IP'];
} elseif (!empty($_SERVER['REMOTE_ADDR'])) {
$ip = $_SERVER['REMOTE_ADDR'];
}

return sanitize_text_field(trim($ip));
}

private static function mask_sensitive_data($data) {
if (!is_array($data)) {
return $data;
}

$masked = [];

foreach ($data as $key => $value) {
$key_lower = strtolower($key);

if (self::is_sensitive_field($key_lower)) {
$masked[$key] = '***REDACTED***';
} elseif (is_array($value)) {

$masked[$key] = self::mask_sensitive_data($value);
} else {
$masked[$key] = $value;
}
}

return $masked;
}

private static function is_sensitive_field($key) {
foreach (self::$sensitive_fields as $sensitive) {
if (strpos($key, strtolower($sensitive)) !== false) {
return true;
}
}
return false;
}
}

if (!function_exists('ccsp_log')) {
function ccsp_log($message, $context = [], $level = 'info') {
CCSP_Logger::log_compat($message, $context, $level);
}
}

if (!function_exists('ccsp_log_return')) {
function ccsp_log_return($value, $message = '', $context = []) {
if (!empty($message)) {
CCSP_Logger::info($message, array_merge(['value_type' => gettype($value)], $context));
}
return $value;
}
}