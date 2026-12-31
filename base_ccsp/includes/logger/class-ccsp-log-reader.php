<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Log_Reader {

private static $LOG_FILE_PREFIX = 'ccsp_mailer';

private static $DEFAULT_ENTRIES_LIMIT = 100;

private static $MAX_ENTRIES_PER_STAT_FILE = 500000;

private static $TOP_SOURCES_LIMIT = 10;

private static $FILES_PER_PAGE = 10;

private static $ENTRIES_PER_PAGE = 200;

private static $DATE_FORMAT = 'Y-m-d';

private static $DATETIME_FORMAT = 'Y-m-d H:i:s';

private static $TIME_FORMAT = 'H:i:s';

private static $LEVEL_NAMES = [
'DEBUG' => 'Debug',
'INFO' => 'Info',
'SUCCESS' => 'Success',
'WARNING' => 'Warning',
'ERROR' => 'Error',
'CRITICAL' => 'Critical',
];

private static $LEVEL_COLORS = [
'DEBUG' => '#6b7280',
'INFO' => '#3b82f6',
'SUCCESS' => '#10b981',
'WARNING' => '#f59e0b',
'ERROR' => '#ef4444',
'CRITICAL' => '#7c2d12',
];

private static $LEVEL_NUMERIC = [
'DEBUG' => 1,
'INFO' => 2,
'SUCCESS' => 3,
'WARNING' => 4,
'ERROR' => 5,
'CRITICAL' => 6,
];

private static $LOG_FILE_EXTENSION = '.php';

private static $LOG_FILE_NAME_REGEX = '~\.php(\.\d+|\.gz)?$~';

private static $MAX_READABLE_FILE_SIZE = 100;

private static $FILE_CHARSET = 'UTF-8';

private static $DEBUG_MODE = false;

public static function get_log_files() {
$log_dir = CCSP_Logger::get_log_directory();
$files = [];

if (!is_dir($log_dir)) {
return $files;
}

$pattern = $log_dir . self::$LOG_FILE_PREFIX . '-' . CCSP_Logger::get_log_token() . '*';
foreach ((array) glob($pattern) as $file) {
if (!is_file($file)) {
continue;
}

if (!self::is_valid_log_filename(basename($file))) {
continue;
}

$filename = basename($file);
$date = self::extract_date_from_filename($filename);
$filesize = filesize($file);
$records = self::count_log_records($file);

$files[] = [
'name' => $filename,
'path' => $file,
'date' => $date,
'size' => size_format($filesize, 2),
'sizeBytes' => $filesize,
'records' => $records,
'timestamp' => filemtime($file),
];
}

usort($files, function($a, $b) {
return $b['timestamp'] <=> $a['timestamp'];
});

return $files;
}

public static function get_log_statistics() {
$files = self::get_log_files();

$total_files = count($files);
$total_size = 0;
$total_entries = 0;
$oldest_file = null;
$oldest_timestamp = null;
$newest_file = null;
$newest_timestamp = null;
$current_time = time();

$entries_by_level = array_fill_keys(array_keys(self::$LEVEL_NUMERIC), 0);

$daily_counts = [];

$file_size_over_time = [];

$channel_distribution = [];

foreach ($files as $file) {
$total_size += $file['sizeBytes'];
$total_entries += $file['records'];

if ($oldest_timestamp === null || $file['timestamp'] < $oldest_timestamp) {
$oldest_timestamp = $file['timestamp'];
$oldest_file = $file['date'];
}

if ($newest_timestamp === null || $file['timestamp'] > $newest_timestamp) {
$newest_timestamp = $file['timestamp'];
$newest_file = $file['date'];
}

$date_key = gmdate(self::$DATE_FORMAT, $file['timestamp']);
if (!isset($file_size_over_time[$date_key])) {
$file_size_over_time[$date_key] = 0;
}
$file_size_over_time[$date_key] += $file['sizeBytes'];
}

$file_size_over_time_array = [];
foreach ($file_size_over_time as $date => $size_bytes) {
$file_size_over_time_array[] = [
'date' => $date,
'size' => round($size_bytes / (1024 * 1024), 2),
];
}

foreach ($files as $file) {
$entries = self::read_log_entries($file['path'], self::$MAX_ENTRIES_PER_STAT_FILE);

foreach ($entries as $entry) {
$level = isset($entry['level']) ? strtoupper($entry['level']) : 'INFO';
if (isset($entries_by_level[$level])) {
$entries_by_level[$level]++;
}

if (isset($entry['channel'])) {
$channel = $entry['channel'];
if (!isset($channel_distribution[$channel])) {
$channel_distribution[$channel] = 0;
}
$channel_distribution[$channel]++;
}

if (isset($entry['timestamp'])) {
$date_key = gmdate(self::$DATE_FORMAT, strtotime($entry['timestamp']));
if (!isset($daily_counts[$date_key])) {
$daily_counts[$date_key] = 0;
}
$daily_counts[$date_key]++;
}
}
}

$top_sources = self::get_top_log_sources();

$oldest_days_ago = $oldest_timestamp ? intval(($current_time - $oldest_timestamp) / 86400) : 0;
$newest_days_ago = $newest_timestamp ? intval(($current_time - $newest_timestamp) / 86400) : 0;

$total_size_formatted = size_format($total_size, 2);

$level_labels = [];
$level_values = [];
$level_colors = [];

foreach ($entries_by_level as $level => $count) {
if ($count > 0) {
$level_labels[] = self::$LEVEL_NAMES[$level] ?? $level;
$level_values[] = $count;
$level_colors[] = self::$LEVEL_COLORS[$level] ?? '#6b7280';
}
}

$channel_data = [];
$total_channel_count = array_sum($channel_distribution);
foreach ($channel_distribution as $channel => $count) {
$channel_data[] = [
'name' => $channel,
'count' => $count,
'percentage' => $total_channel_count > 0 ? round(($count / $total_channel_count) * 100, 1) : 0,
];
}

usort($channel_data, function($a, $b) {
return $b['count'] <=> $a['count'];
});

usort($file_size_over_time_array, function($a, $b) {
return strcmp($a['date'], $b['date']);
});

$logs_over_time_dates = array_keys($daily_counts);
sort($logs_over_time_dates);
$logs_over_time_counts = array_map(function($date) use ($daily_counts) {
return $daily_counts[$date] ?? 0;
}, $logs_over_time_dates);

return [
'totalEntries' => $total_entries,
'totalFiles' => $total_files,
'totalSize' => $total_size_formatted,
'oldestFile' => $oldest_file ?? '—',
'newestFile' => $newest_file ?? '—',
'oldestDaysAgo' => $oldest_days_ago,
'newestDaysAgo' => $newest_days_ago,
'logsOverTime' => [
'dates' => $logs_over_time_dates,
'counts' => $logs_over_time_counts,
],
'logsByLevel' => [
'labels' => $level_labels,
'values' => $level_values,
'colors' => $level_colors,
],
'topSources' => $top_sources,
'fileSizeOverTime' => [
'dates' => array_column($file_size_over_time_array, 'date'),
'sizes' => array_column($file_size_over_time_array, 'size'),
],
'logsByChannel' => $channel_data,
];
}

public static function read_log_entries($filepath, $limit = null) {
if ($limit === null) {
$limit = self::$DEFAULT_ENTRIES_LIMIT;
}

$entries = [];

if (!file_exists($filepath)) {
return $entries;
}

try {
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming local file for line-by-line parsing.
$file = fopen($filepath, 'r');
if (!$file) {
return $entries;
}

$lines = [];
while (($line = fgets($file)) !== false) {
$line = trim($line);
if (empty($line)) {
continue;
}

if (0 === strpos($line, '<?php')) {
continue;
}

$decoded = json_decode($line, true);
if (json_last_error() !== JSON_ERROR_NONE) {

$decoded = self::parse_plain_text_log_line($line);
}

if ($decoded) {
$lines[] = $decoded;
}

if (count($lines) >= $limit) {
break;
}
}
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.
fclose($file);

$entries = array_reverse($lines);

} catch (Exception $e) {

if (self::$DEBUG_MODE) {
;
}
}

return $entries;
}

public static function read_all_log_entries($limit = null) {
if ($limit === null) {
$limit = self::$DEFAULT_ENTRIES_LIMIT;
}

$files = self::get_log_files();
$entries = [];
$remaining = $limit;

foreach ($files as $file) {
if ($remaining <= 0) {
break;
}

$file_entries = self::read_log_entries($file['path'], $remaining);
$entries = array_merge($entries, $file_entries);
$remaining -= count($file_entries);
}

if (self::$DEBUG_MODE) {
// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Optional debug diagnostics, disabled by default.
;
// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Optional debug diagnostics, disabled by default.
;
}
return $entries;
}

public static function get_top_log_sources() {
$sources = [];
$files = self::get_log_files();
$total_count = 0;

foreach ($files as $file) {
$entries = self::read_log_entries($file['path'], self::$MAX_ENTRIES_PER_STAT_FILE);

foreach ($entries as $entry) {
if (isset($entry['source'])) {
$source = $entry['source'];
if (!isset($sources[$source])) {
$sources[$source] = 0;
}
$sources[$source]++;
$total_count++;
}
}
}

arsort($sources);

$result = [];
$count = 0;
foreach ($sources as $name => $count_val) {
if ($count >= self::$TOP_SOURCES_LIMIT) {
break;
}

$result[] = [
'name' => $name,
'count' => $count_val,
'percentage' => $total_count > 0 ? round(($count_val / $total_count) * 100, 1) : 0,
];
$count++;
}

return $result;
}

public static function get_frontend_log_data() {
$files = self::get_log_files();
$stats = self::get_log_statistics();
$current_entries = self::read_all_log_entries(self::$ENTRIES_PER_PAGE);

$current_file = !empty($files) ? $files[0]['name'] : '';
$current_file_size = !empty($files) ? $files[0]['size'] : '0 MB';

return [
'files' => $files,
'stats' => $stats,
'current_file' => $current_file,
'current_file_size' => $current_file_size,
'entries' => $current_entries,
];
}

public static function get_current_log_settings() {
if (!class_exists('CCSP_Logger')) {
return [];
}

return CCSP_Logger::get_log_configuration() ?? [];
}

public static function delete_log_file($filename) {
$log_dir = CCSP_Logger::get_log_directory();
$filepath = $log_dir . sanitize_file_name($filename);

if (!self::is_valid_log_filename(sanitize_file_name($filename))) {
return false;
}

$real_filepath = realpath($filepath);
$real_log_dir = realpath($log_dir);

if ($real_filepath === false || $real_log_dir === false) {
return false;
}

if (strpos($real_filepath, $real_log_dir) !== 0) {
return false;
}

if (!file_exists($filepath)) {
return false;
}
// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink, WordPress.PHP.NoSilencedErrors.Discouraged -- Direct temporary file cleanup returning boolean status.
return @unlink( $filepath );

}

public static function download_log_file($filename) {
$log_dir = CCSP_Logger::get_log_directory();
$filepath = $log_dir . sanitize_file_name($filename);

if (!self::is_valid_log_filename(sanitize_file_name($filename))) {
return false;
}

$real_filepath = realpath($filepath);
$real_log_dir = realpath($log_dir);

if ($real_filepath === false || $real_log_dir === false) {
return false;
}

if (strpos($real_filepath, $real_log_dir) !== 0) {
return false;
}

if (!file_exists($filepath)) {
return false;
}

// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading log file content for download to strip the guard line.
$content = file_get_contents($filepath);
if (false === $content) {
return false;
}

$guard = "<?php exit; ?>\n";
if (0 === strpos($content, $guard)) {
$content = substr($content, strlen($guard));
}

$download_name = preg_replace('~\.php(\.\d+|\.gz)?$~', '.log', basename($filepath));

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $download_name . '"');
header('Content-Length: ' . strlen($content));
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// phpcs:ignore WordPress.Security.EscapeOutput -- Streaming raw log file content for download; binary data must not be escaped.
echo $content;

return true;
}

public static function clear_all_logs() {
$files = self::get_log_files();
$success = true;

foreach ($files as $file) {
if (!self::delete_log_file($file['name'])) {
$success = false;
}
}

return $success;
}

public static function clear_log_file($filename) {
$log_dir = CCSP_Logger::get_log_directory();
$filepath = $log_dir . sanitize_file_name($filename);

if (!self::is_valid_log_filename(sanitize_file_name($filename))) {
return false;
}

$real_filepath = realpath($filepath);
$real_log_dir = realpath($log_dir);

if ($real_filepath === false || $real_log_dir === false) {
return false;
}

if (strpos($real_filepath, $real_log_dir) !== 0) {
return false;
}

if (!file_exists($filepath)) {
return false;
}

/**
* __ccsp_comment
* Clear file content
* It clears a log that was already found and validated, changing this line to use random filenames would break log discovery and clearing.
*/

// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Rewriting the already validated log file with the PHP exit guard.
return file_put_contents($filepath, "<?php exit; ?>\n") !== false;
}

private static function is_valid_log_filename($filename) {
$prefix = preg_quote(
self::$LOG_FILE_PREFIX . '-' . CCSP_Logger::get_log_token(),
'~'
);

return (bool) preg_match(
'~\A' . $prefix
. '(?:-\d{4}-\d{2}-\d{2})?'
. '(?:\.rotated-\d{14}(?:-\d+)?)?'
. '\.php\z~',
$filename
);
}

private static function extract_date_from_filename($filename) {

preg_match('/(\d{4}-\d{2}-\d{2})/', $filename, $matches);
return $matches[1] ?? gmdate(self::$DATE_FORMAT);
}

private static function count_log_records($filepath) {
if (!file_exists($filepath)) {
return 0;
}

try {
$count = 0;
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming local file for line-by-line parsing.
$file = fopen($filepath, 'r');

if (!$file) {
return 0;
}

while (($line = fgets($file)) !== false) {
$line = trim($line);

if (!empty($line) && 0 !== strpos($line, '<?php')) {
$count++;
}
}
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.
fclose($file);
return $count;

} catch (Exception $e) {
if (self::$DEBUG_MODE) {
;
}
return 0;
}
}

private static function extract_source($entry) {
if (isset($entry['source'])) {
return $entry['source'];
}

if (isset($entry['file'])) {
return basename($entry['file']);
}

if (isset($entry['context']) && is_array($entry['context'])) {
if (isset($entry['context']['source'])) {
return $entry['context']['source'];
}
}

return 'Unknown';
}

private static function format_entry_for_display($entry) {
return [
'timestamp' => $entry['timestamp'] ?? gmdate(self::$DATETIME_FORMAT),
'level' => strtoupper($entry['level'] ?? 'INFO'),
'message' => $entry['message'] ?? '',
'source' => self::extract_source($entry),
'stack_trace' => $entry['stack_trace'] ?? null,
'context' => $entry['context'] ?? null,
'ip_address' => $entry['ip_address'] ?? null,
'user_id' => $entry['user_id'] ?? null,
'memory_usage' => $entry['memory_usage'] ?? null,
];
}

private static function parse_plain_text_log_line($line) {

if (preg_match('/\[(.*?)\]\s+\[(.*?)\]\s+\[(.*?)\]\s+(.*)/', $line, $matches)) {
return [
'timestamp' => $matches[1],
'level' => $matches[2],
'source' => $matches[3],
'message' => $matches[4],
];
}

return null;
}

private static function get_default_settings() {
return [
'enabled' => true,
'minimum_level' => 'WARNING',
'log_channel' => 'all',
'include_stack_traces' => true,
'include_request_data' => true,
'include_response_data' => true,
'include_user_context' => true,
'include_memory_usage' => true,
'retention_days' => 30,
'max_file_size_mb' => 5,
'max_files' => 10,
'auto_rotate' => true,
];
}
}