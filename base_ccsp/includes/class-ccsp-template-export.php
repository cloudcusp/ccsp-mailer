<?php
if (!defined('ABSPATH')) {
exit;
}

class CCSP_Template_Export {

private $template_id = 0;

private $template = null;

private $html = '';

private $text_content = '';

private $export_dir = '';

private $images_dir = '';

private $zip_path = '';

private $downloaded_images = array();

private $errors = array();

private $config = array(
'image_download_timeout' => 30,
'image_download_redirection' => 5,
'export_base_dir' => 'ccsp_mailer_exports/template-exports/',
'images_subdir' => 'images',
'html_filename' => 'index.html',
'text_filename' => 'template-export.txt',
'json_filename' => 'template.json',
'user_agent' => 'CCSP-Mailer-Template-Exporter/1.0',
'allowed_image_extensions' => array('jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp', 'ico', 'tiff', 'tif'),
'max_image_size_bytes' => 10485760,
'max_images_per_export' => 100,
'cleanup_temp_files' => true,
'json_pretty_print' => true,
);

public function __construct($config = array()) {
if (!empty($config) && is_array($config)) {
$this->config = wp_parse_args($config, $this->config);
ccsp_log("Template Export initialized with custom config: " . count($config) . " overrides", 'debug');
} else {
ccsp_log("Template Export initialized with default config", 'debug');
}
}

public function export_template($template_id) {
$start_time = microtime(true);
ccsp_log("========== STARTING TEMPLATE EXPORT ==========", 'debug');
ccsp_log("Template ID received: " . var_export($template_id, true), 'debug');

if (!$this->validate_template_id($template_id)) {
return $this->get_error_response('Invalid template ID provided');
}

if (!$this->check_system_requirements()) {
return $this->get_error_response('System requirements not met - check logs for details');
}

if (!$this->load_template_data()) {
return $this->get_error_response('Failed to load template data from database');
}

if (!$this->parse_and_validate_html()) {
return $this->get_error_response('Failed to parse or validate HTML content');
}

if (!$this->prepare_export_directories()) {
return $this->get_error_response('Failed to create export directories');
}

$this->process_all_images();

$this->build_text_content();

$metadata = $this->build_metadata_json();

if (!$this->write_export_files($metadata)) {
return $this->get_error_response('Failed to write export files to disk');
}

if (!$this->create_zip_archive()) {
return $this->get_error_response('Failed to create zip archive');
}

if ($this->config['cleanup_temp_files']) {
$this->cleanup_temporary_files();
}

$elapsed = round(microtime(true) - $start_time, 3);
ccsp_log("========== EXPORT COMPLETED SUCCESSFULLY ==========", 'debug');
ccsp_log("Export took {$elapsed} seconds", 'debug');
ccsp_log("Images downloaded: " . count($this->downloaded_images), 'debug');
ccsp_log("Non-fatal errors: " . count($this->errors), 'debug');
ccsp_log("Zip path: {$this->zip_path}", 'debug');

return array(
'success' => true,
'path' => $this->zip_path,
'filename' => $this->build_zip_filename(),
'images_count' => count($this->downloaded_images),
'images_list' => $this->downloaded_images,
'elapsed_time' => $elapsed,
'warnings' => $this->errors,
);
}

private function validate_template_id($template_id) {
ccsp_log("Validating template ID", 'debug');

if (empty($template_id)) {
ccsp_log("Template ID is empty", 'error');
;
return false;
}

$this->template_id = intval($template_id);

if ($this->template_id <= 0) {
ccsp_log("Template ID is not a positive integer: " . var_export($template_id, true), 'error');
;
return false;
}

ccsp_log("Template ID validated successfully: {$this->template_id}", 'debug');
return true;
}

private function check_system_requirements() {
ccsp_log("Checking system requirements", 'debug');

if (!class_exists('ZipArchive')) {
ccsp_log("CRITICAL: ZipArchive class is not available - PHP zip extension may not be installed", 'error');
;
return false;
}

ccsp_log("ZipArchive class is available", 'debug');

$upload_dir = wp_upload_dir();

if (isset($upload_dir['error']) && $upload_dir['error'] !== false) {
ccsp_log("WordPress uploads directory has error: {$upload_dir['error']}", 'error');
;
return false;
}

if (!wp_is_writable($upload_dir['basedir'])) {
ccsp_log("Uploads directory is not writable: {$upload_dir['basedir']}", 'error');
;
return false;
}

ccsp_log("Uploads directory is writable: {$upload_dir['basedir']}", 'debug');

$disk_free = @disk_free_space($upload_dir['basedir']);
if ($disk_free !== false && $disk_free < 52428800) {
ccsp_log("Low disk space warning: " . round($disk_free / 1048576, 2) . " MB free", 'warning');

} else {
ccsp_log("Disk space check passed: " . round($disk_free / 1048576, 2) . " MB free", 'debug');
}

ccsp_log("All system requirements met", 'debug');
return true;
}

private function load_template_data() {
ccsp_log("Loading template data for ID: {$this->template_id}", 'debug');

try {
$database = new CCSP_Mailer_Database();
$this->template = $database->get_template_by_id($this->template_id);

if (!$this->template) {
ccsp_log("Template not found in database for ID: {$this->template_id}", 'error');
;
return false;
}

ccsp_log("Template record retrieved from database", 'debug');

$this->html = '';

if (is_object($this->template)) {
if (!empty($this->template->email_html)) {
$this->html = $this->template->email_html;
ccsp_log("Using 'email_html' field for HTML content (length: " . strlen($this->html) . ")", 'debug');
} elseif (!empty($this->template->content)) {
$this->html = $this->template->content;
ccsp_log("Using 'content' field for HTML content (length: " . strlen($this->html) . ")", 'debug');
} elseif (!empty($this->template->html)) {
$this->html = $this->template->html;
ccsp_log("Using 'html' field for HTML content (length: " . strlen($this->html) . ")", 'debug');
}
} elseif (is_array($this->template)) {
if (!empty($this->template['email_html'])) {
$this->html = $this->template['email_html'];
ccsp_log("Using 'email_html' array key for HTML content (length: " . strlen($this->html) . ")", 'debug');
} elseif (!empty($this->template['content'])) {
$this->html = $this->template['content'];
ccsp_log("Using 'content' array key for HTML content (length: " . strlen($this->html) . ")", 'debug');
}
}

if (empty($this->html)) {
ccsp_log("Template HTML content is empty for ID: {$this->template_id}", 'error');
;
return false;
}

$name = is_object($this->template) ? ($this->template->name ?? 'N/A') : ($this->template['name'] ?? 'N/A');
ccsp_log("Template name: {$name}", 'debug');

return true;

} catch (Exception $e) {
ccsp_log("Exception while loading template: " . $e->getMessage(), 'error');
ccsp_log("Exception trace: " . $e->getTraceAsString(), 'error');
;
return false;
}
}

private function parse_and_validate_html() {
ccsp_log("Parsing and validating HTML content", 'debug');

if (stripos($this->html, '<') === false) {
ccsp_log("HTML content appears invalid - no HTML tags found", 'error');
return false;
}

$has_doctype = stripos($this->html, '<!doctype') !== false;
$has_html_tag = preg_match('/<html[\s>]/i', $this->html);
$has_body_tag = preg_match('/<body[\s>]/i', $this->html);

ccsp_log("HTML structure - DOCTYPE: " . ($has_doctype ? 'yes' : 'no') .
", HTML tag: " . ($has_html_tag ? 'yes' : 'no') .
", BODY tag: " . ($has_body_tag ? 'yes' : 'no'), 'debug');

if (!mb_check_encoding($this->html, 'UTF-8')) {
$detected_encoding = mb_detect_encoding($this->html, 'UTF-8, ISO-8859-1, Windows-1252', true);
ccsp_log("Converting HTML encoding from {$detected_encoding} to UTF-8", 'debug');
$this->html = mb_convert_encoding($this->html, 'UTF-8', $detected_encoding ?: 'UTF-8');
}

$this->html = str_replace("\0", '', $this->html);

ccsp_log("HTML content validated successfully, final length: " . strlen($this->html), 'debug');
return true;
}

private function prepare_export_directories() {
ccsp_log("Preparing export directory structure", 'debug');

$upload_dir = wp_upload_dir();
$base_dir = trailingslashit($upload_dir['basedir']) . $this->config['export_base_dir'];

if (!file_exists($base_dir)) {
ccsp_log("Creating base export directory: {$base_dir}", 'debug');
if (!wp_mkdir_p($base_dir)) {
ccsp_log("Failed to create base export directory: {$base_dir}", 'error');
;
return false;
}
}

global $wp_filesystem;

if (empty($wp_filesystem)) {
require_once ABSPATH . 'wp-admin/includes/file.php';
WP_Filesystem();
}

if (!$wp_filesystem) {
return false;
}

$deny_all = implode("\n", array(
'<IfModule mod_authz_core.c>',
' Require all denied',
'</IfModule>',
'<IfModule !mod_authz_core.c>',
' Order deny,allow',
' Deny from all',
'</IfModule>',
'Options -Indexes',
)) . "\n";

if (!$wp_filesystem->put_contents(
trailingslashit($base_dir) . '.htaccess',
$deny_all,
FS_CHMOD_FILE
)) {
return false;
}

try {
$unique_id = bin2hex(random_bytes(16));
} catch (Throwable $e) {
return false;
}

$template_slug = is_object($this->template) ? ($this->template->slug ?? '') : ($this->template['slug'] ?? '');
$safe_slug = !empty($template_slug) ? sanitize_file_name($template_slug) . '-' : '';

$this->export_dir = trailingslashit($base_dir) . $safe_slug . $unique_id . '/';

ccsp_log("Creating export directory: {$this->export_dir}", 'debug');

if (!wp_mkdir_p($this->export_dir)) {
ccsp_log("Failed to create export directory: {$this->export_dir}", 'error');
;
return false;
}

$this->images_dir = trailingslashit($this->export_dir) . $this->config['images_subdir'];

ccsp_log("Creating images directory: {$this->images_dir}", 'debug');

if (!wp_mkdir_p($this->images_dir)) {
ccsp_log("Failed to create images directory: {$this->images_dir}", 'error');
;
return false;
}

if (!wp_is_writable($this->export_dir) || !wp_is_writable($this->images_dir)) {
ccsp_log("Export directories are not writable", 'error');
;
return false;
}

ccsp_log("Export directories created and verified", 'debug');
return true;
}

private function process_all_images() {
ccsp_log("Starting image processing", 'debug');

$image_urls = $this->extract_all_image_urls();

ccsp_log("Found " . count($image_urls) . " unique image URL(s) in HTML", 'debug');

if (empty($image_urls)) {
ccsp_log("No images to process", 'debug');
return;
}

if (count($image_urls) > $this->config['max_images_per_export']) {
ccsp_log("Image count ({$image_urls}) exceeds max limit ({$this->config['max_images_per_export']}), truncating", 'warning');
$this->errors[] = sprintf(
'Only first %d images processed (found %d total)',
$this->config['max_images_per_export'],
count($image_urls)
);
$image_urls = array_slice($image_urls, 0, $this->config['max_images_per_export']);
}

$stats = array(
'downloaded' => 0,
'failed' => 0,
'skipped' => 0,
'local' => 0,
);

foreach ($image_urls as $original_url) {
$result = $this->download_and_replace_image($original_url);

switch ($result) {
case 'success':
$stats['downloaded']++;
break;
case 'local':
$stats['local']++;
break;
case 'skipped':
$stats['skipped']++;
break;
default:
$stats['failed']++;
break;
}
}

ccsp_log("Image processing complete - Downloaded: {$stats['downloaded']}, Local copies: {$stats['local']}, Skipped: {$stats['skipped']}, Failed: {$stats['failed']}", 'debug');
}

private function extract_all_image_urls() {
$urls = array();
$seen = array();

$img_patterns = array(
'/<img[^>]+src\s*=\s*["\']([^"\']+)["\']/i',
'/<img[^>]+src\s*=\s*([^\s"\'>]+)/i',
);

foreach ($img_patterns as $pattern) {
if (preg_match_all($pattern, $this->html, $matches, PREG_SET_ORDER)) {
foreach ($matches as $match) {
$url = $this->normalize_image_url($match[1]);
if (!empty($url) && !isset($seen[$url])) {
$urls[] = $url;
$seen[$url] = true;
}
}
}
}

$bg_pattern = '/background-image\s*:\s*url\(\s*["\']?([^"\')\s]+)["\']?\s*\)/i';
if (preg_match_all($bg_pattern, $this->html, $bg_matches, PREG_SET_ORDER)) {
foreach ($bg_matches as $match) {
$url = $this->normalize_image_url($match[1]);
if (!empty($url) && !isset($seen[$url])) {
$urls[] = $url;
$seen[$url] = true;
}
}
}

$srcset_pattern = '/srcset\s*=\s*["\']([^"\']+)["\']/i';
if (preg_match_all($srcset_pattern, $this->html, $srcset_matches, PREG_SET_ORDER)) {
foreach ($srcset_matches as $match) {
$srcset_entries = explode(',', $match[1]);
foreach ($srcset_entries as $entry) {
$parts = preg_split('/\s+/', trim($entry));
if (!empty($parts[0])) {
$url = $this->normalize_image_url($parts[0]);
if (!empty($url) && !isset($seen[$url])) {
$urls[] = $url;
$seen[$url] = true;
}
}
}
}
}

ccsp_log("Extracted " . count($urls) . " unique image URLs", 'debug');
return $urls;
}

private function normalize_image_url($url) {
if (empty($url)) {
return '';
}

$url = trim($url);

if (preg_match('/^(data:|javascript:|mailto:|tel:|#:|about:|blob:)/i', $url)) {
return '';
}

if (strpos($url, '//') === 0) {
$url = 'https:' . $url;
}

elseif (strpos($url, '/') === 0 && strpos($url, '//') !== 0) {
$url = site_url($url);
}

elseif (!preg_match('/^https?:\/\//i', $url)) {
$url = site_url('/' . ltrim($url, '/'));
}

$parsed = wp_parse_url($url);
if (empty($parsed['host']) || empty($parsed['path'])) {
return '';
}

return $url;
}

private function download_and_replace_image($original_url) {
ccsp_log("Processing image: {$original_url}", 'debug');

$parsed_url = wp_parse_url($original_url);

if (empty($parsed_url['path'])) {
ccsp_log("Image URL has no valid path, skipping: {$original_url}", 'warning');
$this->errors[] = "Skipped (no path): " . basename($original_url);
return 'skipped';
}

$extension = $this->get_image_extension($parsed_url['path']);

if ($extension === false) {
ccsp_log("Image has invalid extension, skipping: {$original_url}", 'warning');
$this->errors[] = "Skipped (invalid extension): " . basename($original_url);
return 'skipped';
}

$image_data = null;
$source_type = 'remote';

$local_path = $this->get_local_file_path($original_url);

if ($local_path !== null && file_exists($local_path)) {
ccsp_log("Image found locally: {$local_path}", 'debug');
$image_data = @file_get_contents($local_path);
$source_type = 'local';

if ($image_data === false) {
ccsp_log("Failed to read local file, will try remote download: {$local_path}", 'warning');
$image_data = null;
$source_type = 'remote';
}
}

if ($image_data === null) {
$image_data = $this->download_remote_image($original_url);
}

if ($image_data === null) {
ccsp_log("Failed to obtain image data: {$original_url}", 'warning');
$this->errors[] = "Download failed: " . basename($original_url);
return 'failed';
}

$data_size = strlen($image_data);
if ($data_size > $this->config['max_image_size_bytes']) {
ccsp_log("Image exceeds max size ({$data_size} bytes): {$original_url}", 'warning');
$this->errors[] = sprintf("Too large (%s): %s", size_format($data_size), basename($original_url));
return 'skipped';
}

if (!$this->validate_image_data($image_data, $extension)) {
ccsp_log("Image data validation failed: {$original_url}", 'warning');
$this->errors[] = "Invalid image data: " . basename($original_url);
return 'failed';
}

$filename = $this->generate_unique_filename($parsed_url['path'], $extension);
$target_path = trailingslashit($this->images_dir) . $filename;

$bytes_written = @file_put_contents($target_path, $image_data);

if ($bytes_written === false) {
ccsp_log("Failed to write image file: {$target_path}", 'error');
;
return 'failed';
}

ccsp_log("Image saved: {$filename} ({$bytes_written} bytes, source: {$source_type})", 'debug');

$new_relative_path = $this->config['images_subdir'] . '/' . $filename;
$this->replace_image_url_in_html($original_url, $new_relative_path);

$this->downloaded_images[$original_url] = array(
'filename' => $filename,
'size' => $bytes_written,
'source' => $source_type,
'extension' => $extension,
);

return $source_type === 'local' ? 'local' : 'success';
}

private function get_local_file_path($url) {
$url_parts = wp_parse_url($url);

if (
!is_array($url_parts)
|| empty($url_parts['host'])
|| empty($url_parts['path'])
|| empty($url_parts['scheme'])
|| !in_array(strtolower($url_parts['scheme']), array('http', 'https'), true)
) {
return null;
}

$map_url_to_directory = static function ($base_url, $base_dir) use ($url_parts) {
if (empty($base_url) || empty($base_dir) || !is_dir($base_dir)) {
return null;
}

$base_parts = wp_parse_url($base_url);

if (
!is_array($base_parts)
|| empty($base_parts['host'])
|| empty($base_parts['path'])
|| empty($base_parts['scheme'])
|| !in_array(strtolower($base_parts['scheme']), array('http', 'https'), true)
) {
return null;
}

$url_host = strtolower($url_parts['host']);
$base_host = strtolower($base_parts['host']);

$url_scheme = strtolower($url_parts['scheme']);
$base_scheme = strtolower($base_parts['scheme']);

$url_port = isset($url_parts['port'])
? (int) $url_parts['port']
: ('https' === $url_scheme ? 443 : 80);

$base_port = isset($base_parts['port'])
? (int) $base_parts['port']
: ('https' === $base_scheme ? 443 : 80);

if ($url_host !== $base_host || $url_port !== $base_port) {
return null;
}

$url_path = rawurldecode($url_parts['path']);
$base_path = rtrim(rawurldecode($base_parts['path']), '/');

if (
'' === $base_path
|| 0 !== strpos($url_path, $base_path . '/')
) {
return null;
}

$relative_path = substr($url_path, strlen($base_path) + 1);

if (
'' === $relative_path
|| false !== strpos($relative_path, "\0")
|| false !== strpos($relative_path, '\\')
) {
return null;
}

$path_segments = explode('/', $relative_path);

foreach ($path_segments as $segment) {
if ('' === $segment || '.' === $segment || '..' === $segment) {
return null;
}
}

$candidate_path = trailingslashit($base_dir)
. implode(DIRECTORY_SEPARATOR, $path_segments);

$real_base = realpath($base_dir);
$real_file = realpath($candidate_path);

if (false === $real_base || false === $real_file || !is_file($real_file)) {
return null;
}

$normalized_base = trailingslashit(wp_normalize_path($real_base));
$normalized_file = wp_normalize_path($real_file);

$is_inside_base = DIRECTORY_SEPARATOR === '\\'
? 0 === strncasecmp($normalized_file, $normalized_base, strlen($normalized_base))
: 0 === strpos($normalized_file, $normalized_base);

return $is_inside_base ? $real_file : null;
};

$uploads = wp_upload_dir();

if (
empty($uploads['error'])
&& !empty($uploads['baseurl'])
&& !empty($uploads['basedir'])
) {
$local_path = $map_url_to_directory($uploads['baseurl'], $uploads['basedir']);

if (null !== $local_path) {
return $local_path;
}
}

if (defined('WP_CONTENT_DIR') && function_exists('content_url')) {
$local_path = $map_url_to_directory(content_url(), WP_CONTENT_DIR);

if (null !== $local_path) {
return $local_path;
}
}

return null;
}

private function download_remote_image($url) {
ccsp_log("Downloading remote image: {$url}", 'debug');

$url_parts = wp_parse_url($url);

if (
!is_array($url_parts)
|| empty($url_parts['host'])
|| empty($url_parts['path'])
|| empty($url_parts['scheme'])
|| !in_array(strtolower($url_parts['scheme']), array('http', 'https'), true)
|| isset($url_parts['user'])
|| isset($url_parts['pass'])
) {
ccsp_log("Rejected invalid image URL: {$url}", 'warning');
return null;
}

$safe_url = wp_http_validate_url($url);

if (false === $safe_url) {
ccsp_log("Rejected unsafe image URL: {$url}", 'warning');
return null;
}

$max_size = max(1, (int) $this->config['max_image_size_bytes']);

$response = wp_safe_remote_get($safe_url, array(
'timeout' => (int) $this->config['image_download_timeout'],
'redirection' => (int) $this->config['image_download_redirection'],
'httpversion' => '1.1',
'limit_response_size' => $max_size + 1,
'headers' => array(
'User-Agent' => $this->config['user_agent'],
'Accept' => 'image/*,*/*;q=0.8',
'Cache-Control' => 'no-cache',
),
'sslverify' => true,
));

if (is_wp_error($response)) {
ccsp_log(
"Safe HTTP request failed for {$safe_url}: " . $response->get_error_message(),
'warning'
);
return null;
}

$response_code = wp_remote_retrieve_response_code($response);

if (200 !== $response_code) {
ccsp_log("HTTP error {$response_code} downloading: {$safe_url}", 'warning');
return null;
}

$body = wp_remote_retrieve_body($response);

if (empty($body)) {
ccsp_log("Empty response body for: {$safe_url}", 'warning');
return null;
}

if (strlen($body) > $max_size) {
ccsp_log("Image response exceeds maximum size: {$safe_url}", 'warning');
return null;
}

return $body;
}

private function get_image_extension($path) {

$path = strtok($path, '?');
$path = strtok($path, '#');

$extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

if (empty($extension)) {
ccsp_log("No extension found, defaulting to jpg", 'debug');
return 'jpg';
}

$extension = preg_replace('/[^a-z0-9]/', '', $extension);

if (!in_array($extension, $this->config['allowed_image_extensions'])) {
ccsp_log("Extension '{$extension}' not in allowed list", 'warning');
return false;
}

return $extension;
}

private function validate_image_data($data, $expected_extension) {
if (!function_exists('getimagesizefromstring')) {
return false;
}

$image = @getimagesizefromstring($data);

if (false === $image || empty($image['mime'])) {
return false;
}

$mime_extensions = array(
'image/jpeg' => array('jpg', 'jpeg'),
'image/png' => array('png'),
'image/gif' => array('gif'),
'image/webp' => array('webp'),
'image/bmp' => array('bmp'),
);

return isset($mime_extensions[$image['mime']])
&& in_array($expected_extension, $mime_extensions[$image['mime']], true);
}

private function generate_unique_filename($original_path, $extension) {

$original_filename = basename(strtok($original_path, '?'));
$base_name = pathinfo($original_filename, PATHINFO_FILENAME);

$base_name = sanitize_file_name($base_name);
$base_name = preg_replace('/[^a-zA-Z0-9_-]/', '-', $base_name);
$base_name = preg_replace('/-+/', '-', $base_name);
$base_name = trim($base_name, '-');

if (empty($base_name)) {
$base_name = 'image';
}

$max_base_length = 40;
if (strlen($base_name) > $max_base_length) {
$base_name = substr($base_name, 0, $max_base_length);
}

$unique_id = wp_unique_id();
$timestamp = current_time('timestamp');

return strtolower($base_name . '-' . $timestamp . '-' . $unique_id . '.' . $extension);
}

private function replace_image_url_in_html($original_url, $new_path) {

$this->html = str_replace($original_url, $new_path, $this->html);

$encoded_url = rawurlencode($original_url);
if ($encoded_url !== $original_url) {
$this->html = str_replace($encoded_url, $new_path, $this->html);
}

$no_protocol = preg_replace('#^https?:#', '', $original_url);
if ($no_protocol !== $original_url) {
$this->html = str_replace($no_protocol, $new_path, $this->html);
}

$entity_url = htmlspecialchars($original_url, ENT_QUOTES, 'UTF-8');
if ($entity_url !== $original_url) {
$this->html = str_replace($entity_url, $new_path, $this->html);
}
}

private function build_text_content() {
ccsp_log("Building text content from HTML", 'debug');

$text = wp_strip_all_tags($this->html);

$text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

$text = preg_replace('/[ \t]+/', ' ', $text);
$text = preg_replace('/\n\s*\n\s*\n/', "\n\n", $text);
$text = preg_replace('/[ \t]*\n[ \t]*/', "\n", $text);
$text = trim($text);

$header = "========================================\n";
$header .= " TEMPLATE EXPORT - TEXT CONTENT\n";
$header .= "========================================\n\n";

$meta = $this->get_template_metadata_string();

$footer = "\n\n----------------------------------------\n";
$footer .= "Exported: " . current_time('mysql') . "\n";
$footer .= "Images: " . count($this->downloaded_images) . " downloaded\n";
$footer .= "----------------------------------------\n";

$this->text_content = $header . $meta . "\n" . $text . $footer;

ccsp_log("Text content built, length: " . strlen($this->text_content) . " bytes", 'debug');
}

private function get_template_metadata_string() {
$meta = '';
$fields = array(
'name' => 'Template Name',
'slug' => 'Template Slug',
'category' => 'Category',
'status' => 'Status',
'subject' => 'Subject',
'description' => 'Description',
'type' => 'Type',
);

$template_data = is_object($this->template) ? get_object_vars($this->template) : $this->template;

foreach ($fields as $key => $label) {
$value = isset($template_data[$key]) ? $template_data[$key] : '';
if (!empty($value)) {
$meta .= $label . ": " . $value . "\n";
}
}

return $meta;
}

private function build_metadata_json() {
ccsp_log("Building metadata JSON", 'debug');

$template_data = is_object($this->template) ? get_object_vars($this->template) : (array) $this->template;

$metadata = array(
'version' => '1.0',
'generator' => 'CCSP Mailer Template Export',
'export_date' => current_time('mysql'),
'export_timestamp' => current_time('timestamp'),
'wordpress_version' => get_bloginfo('version'),
'site_url' => site_url(),
'template' => array(
'id' => $this->template_id,
'name' => isset($template_data['name']) ? $template_data['name'] : '',
'slug' => isset($template_data['slug']) ? $template_data['slug'] : '',
'category' => isset($template_data['category']) ? $template_data['category'] : '',
'status' => isset($template_data['status']) ? $template_data['status'] : '',
'created_at' => isset($template_data['created_at']) ? $template_data['created_at'] : '',
'updated_at' => isset($template_data['updated_at']) ? $template_data['updated_at'] : '',
),
'statistics' => array(
'images_found' => count($this->extract_all_image_urls()),
'images_downloaded' => count($this->downloaded_images),
'images_failed' => count($this->errors),
'html_size_bytes' => strlen($this->html),
'text_size_bytes' => strlen($this->text_content),
),
'files' => array(
'html' => $this->config['html_filename'],
'text' => $this->config['text_filename'],
'metadata' => $this->config['json_filename'],
'images' => $this->config['images_subdir'] . '/',
),
'images' => $this->downloaded_images,
);

$additional_fields = array(
'subject', 'preheader', 'description', 'type',
'author', 'thumbnail', 'tags', 'options'
);

foreach ($additional_fields as $field) {
if (isset($template_data[$field]) && !empty($template_data[$field])) {
$metadata['template'][$field] = $template_data[$field];
}
}

ccsp_log("Metadata JSON built with " . count($metadata) . " top-level sections", 'debug');

return $metadata;
}

private function write_export_files($metadata) {
ccsp_log("Writing export files to: {$this->export_dir}", 'debug');

$files = array(
$this->config['html_filename'] => $this->html,
$this->config['text_filename'] => $this->text_content,
);

$json_flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
if ($this->config['json_pretty_print']) {
$json_flags |= JSON_PRETTY_PRINT;
}

$json_content = wp_json_encode($metadata, $json_flags);

if ($json_content === false) {
ccsp_log("Failed to encode metadata JSON", 'error');
;
return false;
}

$files[$this->config['json_filename']] = $json_content;

$written_count = 0;

foreach ($files as $filename => $content) {
$filepath = $this->export_dir . $filename;

$result = @file_put_contents($filepath, $content);

if ($result === false) {
ccsp_log("Failed to write file: {$filename}", 'error');
;
return false;
}

$written_count++;
ccsp_log("Written: {$filename} ({$result} bytes)", 'debug');
}

ccsp_log("All {$written_count} export files written successfully", 'debug');
return true;
}

private function create_zip_archive() {
ccsp_log("Creating zip archive", 'debug');

if (!class_exists('ZipArchive')) {
ccsp_log("ZipArchive class not available (should have been caught earlier)", 'error');
;
return false;
}

try {
$zip_disk_name = bin2hex(random_bytes(16)) . '.zip';
} catch (Throwable $e) {
return false;
}

$this->zip_path = trailingslashit(dirname($this->export_dir)) . $zip_disk_name;

ccsp_log("Target zip path: {$this->zip_path}", 'debug');

$zip = new ZipArchive();

$open_result = $zip->open($this->zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

if ($open_result !== true) {
$error_messages = array(
ZipArchive::ER_EXISTS => 'File already exists',
ZipArchive::ER_INCONS => 'Zip archive inconsistent',
ZipArchive::ER_INVAL => 'Invalid argument',
ZipArchive::ER_MEMORY => 'Malloc failure',
ZipArchive::ER_NOENT => 'No such file',
ZipArchive::ER_NOZIP => 'Not a zip archive',
ZipArchive::ER_OPEN => 'Can\'t open file',
ZipArchive::ER_READ => 'Read error',
ZipArchive::ER_SEEK => 'Seek error',
);
$error_msg = isset($error_messages[$open_result]) ? $error_messages[$open_result] : "Unknown error code: {$open_result}";

ccsp_log("Failed to open zip archive: {$error_msg}", 'error');
;
return false;
}

try {
$file_count = 0;
$directory_iterator = new RecursiveDirectoryIterator(
$this->export_dir,
RecursiveDirectoryIterator::SKIP_DOTS
);
$iterator = new RecursiveIteratorIterator(
$directory_iterator,
RecursiveIteratorIterator::SELF_FIRST
);

foreach ($iterator as $file) {
if ($file->isDir()) {

$relative_path = substr($file->getPathname(), strlen($this->export_dir));
$relative_path = ltrim($relative_path, '/\\');
if (!empty($relative_path)) {
$zip->addEmptyDir($relative_path);
}
continue;
}

$filepath = $file->getPathname();
$relative_path = substr($filepath, strlen($this->export_dir));
$relative_path = ltrim($relative_path, '/\\');

if ($zip->addFile($filepath, $relative_path)) {
$file_count++;
ccsp_log("Added to zip: {$relative_path}", 'debug');
} else {
ccsp_log("Failed to add to zip: {$relative_path}", 'warning');
$this->errors[] = "Failed to add to zip: {$relative_path}";
}
}

if (!$zip->close()) {
ccsp_log("Failed to close zip archive", 'error');
;
return false;
}

if (!file_exists($this->zip_path)) {
ccsp_log("Zip file does not exist after close: {$this->zip_path}", 'error');
;
return false;
}

$zip_size = filesize($this->zip_path);
ccsp_log("Zip archive created successfully: {$file_count} files, size: " . size_format($zip_size), 'debug');

return true;

} catch (Exception $e) {

@$zip->close();

ccsp_log("Exception during zip creation: " . $e->getMessage(), 'error');
ccsp_log("Exception trace: " . $e->getTraceAsString(), 'error');
;
return false;
}
}

private function build_zip_filename() {
$template_name = '';

if (is_object($this->template) && !empty($this->template->name)) {
$template_name = $this->template->name;
} elseif (is_array($this->template) && !empty($this->template['name'])) {
$template_name = $this->template['name'];
}

$safe_name = sanitize_file_name($template_name);

$safe_name = preg_replace('/[^a-zA-Z0-9_-]/', '-', $safe_name);
$safe_name = preg_replace('/-+/', '-', $safe_name);
$safe_name = trim($safe_name, '-');

if (strlen($safe_name) > 50) {
$safe_name = substr($safe_name, 0, 50);
}

if (empty($safe_name)) {
$safe_name = 'template-' . $this->template_id;
}

return strtolower($safe_name . '-' . current_time('Ymd-His') . '.zip');
}

private function cleanup_temporary_files() {
if (empty($this->export_dir) || !is_dir($this->export_dir)) {
return;
}

ccsp_log("Cleaning up temporary directory: {$this->export_dir}", 'debug');

try {
$this->recursive_delete_directory($this->export_dir);
ccsp_log("Temporary directory cleaned up", 'debug');
} catch (Exception $e) {

ccsp_log("Cleanup error (non-fatal): " . $e->getMessage(), 'warning');
;
}
}

private function recursive_delete_directory( $dir ) {
if ( empty( $dir ) || ! is_dir( $dir ) ) {
return false;
}

global $wp_filesystem;

if ( empty( $wp_filesystem ) ) {
require_once ABSPATH . 'wp-admin/includes/file.php';
WP_Filesystem();
}

if ( $wp_filesystem ) {
return $wp_filesystem->delete( $dir, true );
}

return false;
}

private function get_error_response($message) {
ccsp_log("EXPORT ABORTED: {$message}", 'error');
;

if (!empty($this->export_dir)) {
$this->cleanup_temporary_files();
}

return array(
'success' => false,
'message' => $message,
'errors' => $this->errors,
);

}

public function get_config() {
return $this->config;
}

public function set_config($key, $value) {
if (array_key_exists($key, $this->config)) {
$old_value = $this->config[$key];
$this->config[$key] = $value;
ccsp_log("Config updated: {$key} = " . var_export($value, true) . " (was: " . var_export($old_value, true) . ")", 'debug');
return true;
}
ccsp_log("Attempted to set unknown config key: {$key}", 'warning');
return false;
}

public function get_errors() {
return $this->errors;
}

public function get_downloaded_images() {
return $this->downloaded_images;
}

public function check_export_capabilities() {
$checks = array(
'ziparchive_available' => class_exists('ZipArchive'),
'uploads_writable' => wp_is_writable(wp_upload_dir()['basedir']),
'database_available' => class_exists('CCSP_Mailer_Database'),
);

$checks['all_ok'] = !in_array(false, $checks, true);

return $checks;
}
}