<?php

if (!defined('ABSPATH')) { exit; }

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin database tables and dynamically constructed prepared SQL queries.

if (!function_exists('mjml_log')) {
function mjml_log($message, $context = array(), $level = 'info') {
$safe_message = is_string($message) ? $message : '[mjml_log] non-string';
$safe_context = is_array($context) ? $context : array();
$line = '[MJML][' . strtoupper($level) . '] ' . $safe_message;
if (!empty($safe_context)) {
$json = function_exists('wp_json_encode') ? wp_json_encode($safe_context) : json_encode($safe_context);
if (false !== $json) $line .= ' | ' . $json;
}
;
if (function_exists('ccsp_log')) {
try { call_user_func('ccsp_log', $safe_message, $safe_context, $level); }
catch (Throwable $e) { ; }
}
}
}
if (!function_exists('mjml_log_success')) {
function mjml_log_success($m, $c = array()) { mjml_log($m, $c, 'success'); }
}
if (!function_exists('mjml_log_error')) {
function mjml_log_error($m, $c = array()) { mjml_log($m, $c, 'error'); }
}
if (!function_exists('mjml_log_warning')) {
function mjml_log_warning($m, $c = array()) { mjml_log($m, $c, 'warning'); }
}

class CCSP_Mailer_MjmlTemplates
{
const VERSION = '1.0.0';
const LOG_CHANNEL = 'mjml_templates';

const EDITOR_TYPE = 'mjml';

const TEMPLATE_TYPE = 'email';

private $config = array(
'rest_namespace' => 'ccsp-mailer/v1',
'rest_route' => '/templates/mjml',
'database_class' => 'CCSP_Mailer_Database',
'meta_key_prefix' => 'mjml_',
'default_per_page' => 24,
'max_per_page' => 100,
'max_search_length' => 200,
'max_name_length' => 191,
'max_description_length'=> 5000,
'max_mjml_length' => 16777215,
'default_category' => 'newsletter',
'default_status' => 'draft',
'allowed_categories' => array('newsletter', 'promotional', 'welcome', 'announcement', 'event', 'transactional'),
'allowed_statuses' => array('draft', 'active', 'archived'),
'default_version' => 1,
);

private static $instance = null;

private $wpdb = null;

private function __construct() {
global $wpdb;
$this->wpdb = $wpdb;
$this->config = apply_filters('ccspmailer_mjml_templates_config', $this->config);
}
public static function instance() {
if (null === self::$instance) self::$instance = new self();
return self::$instance;
}
public function init() {
add_action('rest_api_init', array($this, 'register_routes_mjml'));

mjml_log_success('MJML Templates API initialized', array(
'namespace' => $this->config['rest_namespace'],
'route' => $this->config['rest_route'],
));
}

public function register_routes_mjml() {
register_rest_route($this->config['rest_namespace'], $this->config['rest_route'], array(
array(
'methods' => array('GET', 'POST'),
'callback' => array($this, 'handle_request_mjml'),
'permission_callback' => array($this, 'check_permission_mjml'),
'args' => array(
'action' => array(
'required' => true,
'sanitize_callback' => 'sanitize_key',
'validate_callback' => function ($v) { return is_string($v) && '' !== $v; },
),
),
),
));

mjml_log_success('REST route registered', array(
'namespace' => $this->config['rest_namespace'],
'route' => $this->config['rest_route'],
));
}

public function check_permission_mjml($request) {

$user = wp_get_current_user();
if ($user && $user->ID > 0 && in_array('administrator', (array) $user->roles, true)) {
return true;
}
if (!class_exists('CCSP_Mailer_Permission_Engine')) {
mjml_log_error('Permission engine not loaded', array());
return new WP_Error('ccspmailer_engine_missing',
__('Permission engine is not available.', 'ccsp-mailer'), array('status' => 500));
}
if (!CCSP_Mailer_Permission_Engine::current_user_can('ccspmailer_view_templates')) {
mjml_log_error('REST denied — no view_templates cap', array(
'actor' => get_current_user_id(),
'action' => $request->get_param('action'),
));
return new WP_Error('ccspmailer_forbidden',
__('You do not have permission to view MJML templates.', 'ccsp-mailer'), array('status' => 403));
}
return true;
}

public function handle_request_mjml($request) {
$action = $request->get_param('action');
mjml_log('REST request', array(
'action' => $action,
'method' => $request->get_method(),
'actor' => get_current_user_id(),
), 'info');

switch ($action) {

case 'get_mjml_template': return $this->op_get_mjml_template_mjml($request);
case 'list_mjml_templates': return $this->op_list_mjml_templates_mjml($request);

case 'create_mjml_template': return $this->op_create_mjml_template_mjml($request);
case 'edit_mjml_template': return $this->op_edit_mjml_template_mjml($request);
case 'delete_mjml_template': return $this->op_delete_mjml_template_mjml($request);
case 'duplicate_mjml_template':return $this->op_duplicate_mjml_template_mjml($request);

default:
mjml_log_error('Unknown action', array('action' => $action));
return $this->respond_mjml(false, null, 'Unknown action: ' . $action, 400);
}
}

private function op_get_mjml_template_mjml($request) {
$template_id = (int) $request->get_param('template_id');
if ($template_id <= 0) {
$template_id = (int) $request->get_param('id');
}
if ($template_id <= 0) {
return $this->respond_mjml(false, null, 'template_id is required.', 400);
}

try {
$row = $this->fetch_template_mjml($template_id);
if (!$row) {
mjml_log_error('get_mjml_template — not found', array('template_id' => $template_id));
return $this->respond_mjml(false, null, 'Template not found.', 404);
}

$payload = $this->row_to_response_mjml($row);

mjml_log_success('op_get_mjml_template served', array(
'template_id' => $template_id,
'name' => $payload['name'],
));
return $this->respond_mjml(true, $payload, 'Template loaded.', 200);
} catch (Throwable $e) {
mjml_log_error('op_get_mjml_template failed', array(
'template_id' => $template_id,
'error' => $e->getMessage(),
));
$this->log_activity_mjml('get_mjml_template_failed', $template_id, null,
array('error' => $e->getMessage()), 'error');
return $this->respond_mjml(false, null, 'Failed to load template.', 500);
}
}

private function op_list_mjml_templates_mjml($request) {
try {
$params = $this->extract_list_params_mjml($request);
$table = $this->wpdb->prefix . 'ccspmailer_templates';

$where = array(
"editor_type = %s",
"type = %s",
"is_deleted = 0",
);
$binds = array(self::EDITOR_TYPE, self::TEMPLATE_TYPE);

if ('' !== $params['search']) {
$where[] = "(name LIKE %s OR description LIKE %s OR slug LIKE %s)";
$like = '%' . $this->wpdb->esc_like($params['search']) . '%';
$binds[] = $like; $binds[] = $like; $binds[] = $like;
}
if ('' !== $params['category']) {
$where[] = "category = %s";
$binds[] = $params['category'];
}
if ('' !== $params['status']) {
$where[] = "status = %s";
$binds[] = $params['status'];
}

$where_clause = implode(' AND ', $where);

$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_clause}";
$total = (int) $this->wpdb->get_var($this->wpdb->prepare($count_sql, $binds));

$offset = ($params['page'] - 1) * $params['per_page'];
$list_sql = "SELECT * FROM {$table} WHERE {$where_clause} ORDER BY updated_at DESC, id DESC LIMIT %d OFFSET %d";
$list_binds = array_merge($binds, array($params['per_page'], $offset));
$rows = $this->wpdb->get_results($this->wpdb->prepare($list_sql, $list_binds), ARRAY_A);

$items = array();
if (is_array($rows)) {
foreach ($rows as $r) {
$items[] = $this->row_to_response_mjml($r, false);
}
}

mjml_log_success('op_list_mjml_templates served', array(
'total' => $total,
'returned' => count($items),
'page' => $params['page'],
));
return $this->respond_mjml(true, array(
'items' => $items,
'total' => $total,
'page' => $params['page'],
'per_page' => $params['per_page'],
'pages' => $total > 0 ? (int) ceil($total / $params['per_page']) : 1,
), 'Templates loaded.', 200);
} catch (Throwable $e) {
mjml_log_error('op_list_mjml_templates failed', array('error' => $e->getMessage()));
$this->log_activity_mjml('list_mjml_templates_failed', 0, null,
array('error' => $e->getMessage()), 'error');
return $this->respond_mjml(false, null, 'Failed to load templates.', 500);
}
}

private function op_create_mjml_template_mjml($request) {
$cap = $this->require_manage_templates_mjml();
if (is_wp_error($cap)) return $cap;

$payload = $this->extract_payload_mjml($request);
$valid = $this->validate_payload_mjml($payload, true);
if (is_wp_error($valid)) {
return $this->respond_mjml(false, null, $valid->get_error_message(), 400);
}

try {
$table = $this->wpdb->prefix . 'ccspmailer_templates';
$now = current_time('mysql');
$user_id= get_current_user_id();
$slug = $this->generate_unique_slug_mjml($payload['slug'] ?: $payload['name'], 0);

$insert = $this->build_insert_data_mjml($payload, $slug, $now, $user_id, true);
$format = $this->build_insert_format_mjml($insert);

if (count($insert) !== count($format)) {
mjml_log_error('create_mjml_template: data/format count mismatch', array(
'data_count' => count($insert),
'format_count' => count($format),
));
$this->log_activity_mjml('create_mjml_template_failed', 0, null,
array('reason' => 'data_format_mismatch'), 'error');
return $this->respond_mjml(false, null, 'Create failed: internal data error.', 500);
}

$result = $this->wpdb->insert($table, $insert, $format);
if (false === $result) {
mjml_log_error('create_mjml_template: insert failed', array(
'error' => $this->wpdb->last_error,
'columns' => implode(',', array_keys($insert)),
));
$this->log_activity_mjml('create_mjml_template_failed', 0, null,
array('error' => $this->wpdb->last_error, 'name' => $payload['name']), 'error');
return $this->respond_mjml(false, null, 'Failed to create template.', 500);
}

$new_id = (int) $this->wpdb->insert_id;
$row = $this->fetch_template_mjml($new_id);
$response = $this->row_to_response_mjml($row);

mjml_log_success('Template created', array(
'template_id' => $new_id,
'name' => $payload['name'],
'slug' => $slug,
'actor' => $user_id,
));
return $this->respond_mjml(true, $response, 'Template created.', 201);
} catch (Throwable $e) {
mjml_log_error('op_create_mjml_template failed', array(
'error' => $e->getMessage(),
'name' => $payload['name'] ?? '',
));
$this->log_activity_mjml('create_mjml_template_failed', 0, null,
array('error' => $e->getMessage(), 'name' => $payload['name'] ?? ''), 'error');
return $this->respond_mjml(false, null, 'Failed to create template.', 500);
}
}

private function op_edit_mjml_template_mjml($request) {
$cap = $this->require_manage_templates_mjml();
if (is_wp_error($cap)) return $cap;

$template_id = (int) $request->get_param('template_id');
if ($template_id <= 0) {
$template_id = (int) $request->get_param('id');
}
if ($template_id <= 0) {
return $this->respond_mjml(false, null, 'template_id is required.', 400);
}

$payload = $this->extract_payload_mjml($request);
$valid = $this->validate_payload_mjml($payload, false);
if (is_wp_error($valid)) {
return $this->respond_mjml(false, null, $valid->get_error_message(), 400);
}

try {
$existing = $this->fetch_template_mjml($template_id);
if (!$existing) {
mjml_log_error('edit_mjml_template — not found', array('template_id' => $template_id));
return $this->respond_mjml(false, null, 'Template not found.', 404);
}

$table = $this->wpdb->prefix . 'ccspmailer_templates';
$now = current_time('mysql');
$user_id = get_current_user_id();

$new_slug = $existing['slug'];
if ('' !== $payload['slug']) {
$new_slug = $this->generate_unique_slug_mjml($payload['slug'], $template_id);
} elseif ('' !== $payload['name'] && $payload['name'] !== $existing['name']) {
$new_slug = $this->generate_unique_slug_mjml($payload['name'], $template_id);
}

$update = $this->build_update_data_mjml($payload, $existing, $new_slug, $now, $user_id);
$format = $this->build_update_format_mjml($update);

if (count($update) !== count($format)) {
mjml_log_error('edit_mjml_template: data/format count mismatch', array(
'template_id' => $template_id,
'data_count' => count($update),
'format_count' => count($format),
));
$this->log_activity_mjml('edit_mjml_template_failed', $template_id, null,
array('reason' => 'data_format_mismatch'), 'error');
return $this->respond_mjml(false, null, 'Update failed: internal data error.', 500);
}

$result = $this->wpdb->update($table, $update, array('id' => $template_id), $format, array('%d'));
if (false === $result) {
mjml_log_error('edit_mjml_template: update failed', array(
'template_id' => $template_id,
'error' => $this->wpdb->last_error,
'columns' => implode(',', array_keys($update)),
));
$this->log_activity_mjml('edit_mjml_template_failed', $template_id, null,
array('error' => $this->wpdb->last_error), 'error');
return $this->respond_mjml(false, null, 'Failed to update template.', 500);
}

$row = $this->fetch_template_mjml($template_id);
$response = $this->row_to_response_mjml($row);

mjml_log_success('Template updated', array(
'template_id' => $template_id,
'name' => $response['name'],
'slug' => $new_slug,
'actor' => $user_id,
));
return $this->respond_mjml(true, $response, 'Template updated.', 200);
} catch (Throwable $e) {
mjml_log_error('op_edit_mjml_template failed', array(
'template_id' => $template_id,
'error' => $e->getMessage(),
));
$this->log_activity_mjml('edit_mjml_template_failed', $template_id, null,
array('error' => $e->getMessage()), 'error');
return $this->respond_mjml(false, null, 'Failed to update template.', 500);
}
}

private function op_delete_mjml_template_mjml($request) {
$cap = $this->require_delete_templates_mjml();
if (is_wp_error($cap)) return $cap;

$template_id = (int) $request->get_param('template_id');
if ($template_id <= 0) {
$template_id = (int) $request->get_param('id');
}
if ($template_id <= 0) {
return $this->respond_mjml(false, null, 'template_id is required.', 400);
}

try {
$existing = $this->fetch_template_mjml($template_id);
if (!$existing) {
mjml_log_error('delete_mjml_template — not found', array('template_id' => $template_id));
return $this->respond_mjml(false, null, 'Template not found.', 404);
}

$table = $this->wpdb->prefix . 'ccspmailer_templates';
$now = current_time('mysql');
$result = $this->wpdb->update($table, array(
'is_deleted' => 1,
'deleted_at' => $now,
'updated_at' => $now,
'updated_by' => get_current_user_id(),
'status' => 'archived',
), array('id' => $template_id),
array('%d', '%s', '%s', '%d', '%s'), array('%d'));

if (false === $result) {
mjml_log_error('delete_mjml_template: update failed', array(
'template_id' => $template_id,
'error' => $this->wpdb->last_error,
));
$this->log_activity_mjml('delete_mjml_template_failed', $template_id, null,
array('error' => $this->wpdb->last_error), 'error');
return $this->respond_mjml(false, null, 'Failed to delete template.', 500);
}

mjml_log_success('Template deleted (soft)', array(
'template_id' => $template_id,
'name' => $existing['name'],
'actor' => get_current_user_id(),
));
return $this->respond_mjml(true, array(
'id' => $template_id,
'deleted' => true,
'deleted_at' => $now,
), 'Template deleted.', 200);
} catch (Throwable $e) {
mjml_log_error('op_delete_mjml_template failed', array(
'template_id' => $template_id,
'error' => $e->getMessage(),
));
$this->log_activity_mjml('delete_mjml_template_failed', $template_id, null,
array('error' => $e->getMessage()), 'error');
return $this->respond_mjml(false, null, 'Failed to delete template.', 500);
}
}

private function op_duplicate_mjml_template_mjml($request) {
$cap = $this->require_manage_templates_mjml();
if (is_wp_error($cap)) return $cap;

$template_id = (int) $request->get_param('template_id');
if ($template_id <= 0) {
$template_id = (int) $request->get_param('id');
}
if ($template_id <= 0) {
return $this->respond_mjml(false, null, 'template_id is required.', 400);
}

try {
$original = $this->fetch_template_mjml($template_id);
if (!$original) {
mjml_log_error('duplicate_mjml_template — not found', array('template_id' => $template_id));
return $this->respond_mjml(false, null, 'Template not found.', 404);
}

$table = $this->wpdb->prefix . 'ccspmailer_templates';
$now = current_time('mysql');
$user_id= get_current_user_id();
$new_name = $original['name'] . ' (Copy)';
$new_slug = $this->generate_unique_slug_mjml($new_name, 0);

$insert = array(
'name' => $new_name,
'slug' => $new_slug,
'description' => $original['description'] ?? '',
'type' => self::TEMPLATE_TYPE,
'status' => 'draft',
'version' => 1,
'category' => $original['category'] ?? $this->config['default_category'],

'content' => $original['content'] ?? ($original['email_html'] ?? ''),
'email_html' => $original['email_html'] ?? '',
'email_builder_json'=> $original['email_builder_json'] ?? null,
'metadata' => $original['metadata'] ?? null,
'editor_type' => self::EDITOR_TYPE,
'template_engine' => $original['template_engine'] ?? 'twig',
'is_default' => 0,
'is_system' => 0,
'is_editable' => 1,
'is_deleted' => 0,
'created_by' => $user_id,
'updated_by' => $user_id,
'created_at' => $now,
'updated_at' => $now,
);
$format = array(
'%s', '%s', '%s', '%s', '%s', '%d', '%s',
'%s', '%s', '%s', '%s', '%s',
'%d', '%d', '%d', '%d',
'%d', '%d', '%s', '%s',
);

if (count($insert) !== count($format)) {
mjml_log_error('duplicate_mjml_template: data/format count mismatch', array(
'data_count' => count($insert),
'format_count' => count($format),
));
$this->log_activity_mjml('duplicate_mjml_template_failed', $template_id, null,
array('reason' => 'data_format_mismatch'), 'error');
return $this->respond_mjml(false, null, 'Duplicate failed: internal data error.', 500);
}

$result = $this->wpdb->insert($table, $insert, $format);
if (false === $result) {
mjml_log_error('duplicate_mjml_template: insert failed', array(
'source_id' => $template_id,
'error' => $this->wpdb->last_error,
));
$this->log_activity_mjml('duplicate_mjml_template_failed', $template_id, null,
array('error' => $this->wpdb->last_error), 'error');
return $this->respond_mjml(false, null, 'Failed to duplicate template.', 500);
}

$new_id = (int) $this->wpdb->insert_id;
$row = $this->fetch_template_mjml($new_id);
$response = $this->row_to_response_mjml($row);

mjml_log_success('Template duplicated', array(
'source_id' => $template_id,
'new_id' => $new_id,
'new_name' => $new_name,
'actor' => $user_id,
));
return $this->respond_mjml(true, $response, 'Template duplicated.', 201);
} catch (Throwable $e) {
mjml_log_error('op_duplicate_mjml_template failed', array(
'template_id' => $template_id,
'error' => $e->getMessage(),
));
$this->log_activity_mjml('duplicate_mjml_template_failed', $template_id, null,
array('error' => $e->getMessage()), 'error');
return $this->respond_mjml(false, null, 'Failed to duplicate template.', 500);
}
}

private function extract_payload_mjml($request) {
$raw = $request->get_param('data');
$p = is_array($raw) ? $raw : $request->get_params();

$name = isset($p['name']) ? sanitize_text_field((string) $p['name']) : '';
$slug = isset($p['slug']) ? sanitize_title((string) $p['slug']) : '';
$description = isset($p['description']) ? sanitize_textarea_field((string) $p['description']) : '';
$category = isset($p['category']) ? sanitize_key((string) $p['category']) : '';
$status = isset($p['status']) ? sanitize_key((string) $p['status']) : '';
$version = isset($p['version']) ? (int) $p['version'] : 0;

$mjml = isset($p['mjml']) ? (string) $p['mjml'] : '';

$html = isset($p['html']) ? (string) $p['html'] : '';

$design = isset($p['design_json']) ? $p['design_json'] : null;

$name = mb_substr($name, 0, $this->config['max_name_length']);
$description = mb_substr($description, 0, $this->config['max_description_length']);
$mjml = mb_substr($mjml, 0, $this->config['max_mjml_length']);
$html = mb_substr($html, 0, $this->config['max_mjml_length']);

return array(
'name' => $name,
'slug' => $slug,
'description' => $description,
'category' => $category,
'status' => $status,
'version' => $version,
'mjml' => $mjml,
'html' => $html,
'design_json' => $design,
);
}

private function validate_payload_mjml($payload, $is_create) {

if ('' === $payload['name']) {
return new WP_Error('ccspmailer_missing_name',
__('Template name is required.', 'ccsp-mailer'));
}

if ('' === $payload['mjml'] && '' === $payload['html']) {
return new WP_Error('ccspmailer_empty_content',
__('Build some MJML before saving.', 'ccsp-mailer'));
}

if ('' !== $payload['category'] && !in_array($payload['category'], $this->config['allowed_categories'], true)) {
return new WP_Error('ccspmailer_bad_category',
__('Invalid category.', 'ccsp-mailer'));
}
if ('' !== $payload['status'] && !in_array($payload['status'], $this->config['allowed_statuses'], true)) {
return new WP_Error('ccspmailer_bad_status',
__('Invalid status.', 'ccsp-mailer'));
}
if ($payload['version'] < 0) {
return new WP_Error('ccspmailer_bad_version',
__('Version must be a positive integer.', 'ccsp-mailer'));
}
return true;
}

private function build_insert_data_mjml($payload, $slug, $now, $user_id, $is_create) {
$category = '' !== $payload['category'] ? $payload['category'] : $this->config['default_category'];
$status = '' !== $payload['status'] ? $payload['status'] : $this->config['default_status'];
$version = $payload['version'] > 0 ? $payload['version'] : $this->config['default_version'];

$metadata = $this->build_metadata_mjml($payload['mjml'], null);

$data = array(
'name' => $payload['name'],
'slug' => $slug,
'description' => $payload['description'],
'type' => self::TEMPLATE_TYPE,
'status' => $status,
'version' => $version,
'category' => $category,

'content' => $payload['html'],
'email_html' => $payload['html'],
'email_builder_json' => $this->encode_json_mjml($payload['design_json']),
'metadata' => $metadata,
'editor_type' => self::EDITOR_TYPE,
'template_engine' => 'twig',
'is_default' => 0,
'is_system' => 0,
'is_editable' => 1,
'is_deleted' => 0,
'created_by' => $user_id,
'updated_by' => $user_id,
'created_at' => $now,
'updated_at' => $now,
);
return $data;
}

private function build_update_data_mjml($payload, $existing, $slug, $now, $user_id) {

$category = ('' !== $payload['category'])
? $payload['category']
: ($existing['category'] ?? $this->config['default_category']);
$status = ('' !== $payload['status'])
? $payload['status']
: ($existing['status'] ?? $this->config['default_status']);
$version = ($payload['version'] > 0)
? $payload['version']
: (isset($existing['version']) ? (int) $existing['version'] : $this->config['default_version']);

$name = ('' !== $payload['name']) ? $payload['name'] : ($existing['name'] ?? '');

$update = array(
'name' => $name,
'slug' => $slug,
'description' => $payload['description'],
'category' => $category,
'status' => $status,
'version' => $version,

'content' => $payload['html'],
'email_html' => $payload['html'],
'email_builder_json' => $this->encode_json_mjml($payload['design_json']),
'metadata' => $this->build_metadata_mjml($payload['mjml'], $existing['metadata'] ?? null),

'editor_type' => self::EDITOR_TYPE,
'type' => self::TEMPLATE_TYPE,
'updated_at' => $now,
'updated_by' => $user_id,
);

return $update;
}

private function build_metadata_mjml($mjml_source, $existing_metadata) {
$meta = array();
if (!empty($existing_metadata)) {
$decoded = is_array($existing_metadata) ? $existing_metadata : json_decode($existing_metadata, true);
if (is_array($decoded)) $meta = $decoded;
}
$meta['mjml_source'] = (string) $mjml_source;
$meta['editor'] = self::EDITOR_TYPE;
return wp_json_encode($meta);
}

private function build_insert_format_mjml($data) {
$f = array();
foreach ($data as $k => $v) {
if (in_array($k, array('version', 'is_default', 'is_system', 'is_editable', 'is_deleted', 'created_by', 'updated_by'), true)) {
$f[] = '%d';
} else {
$f[] = '%s';
}
}
return $f;
}

private function build_update_format_mjml($data) {
$f = array();
foreach ($data as $k => $v) {
if (in_array($k, array('version', 'is_default', 'is_system', 'is_editable', 'is_deleted', 'created_by', 'updated_by'), true)) {
$f[] = '%d';
} else {
$f[] = '%s';
}
}
return $f;
}

private function encode_json_mjml($design) {
if (null === $design || '' === $design) return null;
if (is_string($design)) {
$decoded = json_decode($design, true);
if (json_last_error() === JSON_ERROR_NONE && (is_array($decoded) || is_object($decoded))) {
return wp_json_encode($decoded);
}

mjml_log_warning('design_json was not valid JSON, storing raw', array());
return wp_json_encode(array('raw' => $design));
}
return wp_json_encode($design);
}

private function fetch_template_mjml($template_id) {
$table = $this->wpdb->prefix . 'ccspmailer_templates';
return $this->wpdb->get_row(
$this->wpdb->prepare(
"SELECT * FROM {$table} WHERE id = %d AND editor_type = %s AND type = %s AND is_deleted = 0 LIMIT 1",
$template_id, self::EDITOR_TYPE, self::TEMPLATE_TYPE
),
ARRAY_A
);
}

private function generate_unique_slug_mjml($base, $exclude_id) {
$table = $this->wpdb->prefix . 'ccspmailer_templates';
$base = sanitize_title($base);
if ('' === $base) $base = 'mjml-template';
$slug = $base;
$i = 1;
while (true) {
if ($exclude_id > 0) {
$exists = $this->wpdb->get_var($this->wpdb->prepare(
"SELECT id FROM {$table} WHERE slug = %s AND id != %d AND is_deleted = 0 LIMIT 1",
$slug, $exclude_id
));
} else {
$exists = $this->wpdb->get_var($this->wpdb->prepare(
"SELECT id FROM {$table} WHERE slug = %s AND is_deleted = 0 LIMIT 1",
$slug
));
}
if (!$exists) return $slug;
$i++;
$slug = $base . '-' . $i;
if ($i > 999) {

$slug = $base . '-' . substr(md5(uniqid('', true)), 0, 6);
mjml_log_warning('slug dedup hit safety limit', array('base' => $base, 'final' => $slug));
return $slug;
}
}
}

private function row_to_response_mjml($row, $full = true) {
if (!$row) return null;

$metadata = array();
if (!empty($row['metadata'])) {
$decoded = json_decode($row['metadata'], true);
if (is_array($decoded)) $metadata = $decoded;
}
$mjml_source = isset($metadata['mjml_source']) ? (string) $metadata['mjml_source'] : '';

$design_json = null;
if (!empty($row['email_builder_json'])) {
$decoded = json_decode($row['email_builder_json'], true);
$design_json = (json_last_error() === JSON_ERROR_NONE) ? $decoded : $row['email_builder_json'];
}

$base = array(
'id' => (int) $row['id'],
'name' => (string) ($row['name'] ?? ''),
'slug' => (string) ($row['slug'] ?? ''),
'description' => (string) ($row['description'] ?? ''),
'category' => (string) ($row['category'] ?? $this->config['default_category']),
'status' => (string) ($row['status'] ?? $this->config['default_status']),
'type' => (string) ($row['type'] ?? self::TEMPLATE_TYPE),
'version' => (int) ($row['version'] ?? $this->config['default_version']),
'editorType' => (string) ($row['editor_type'] ?? self::EDITOR_TYPE),
'thumbnail' => (string) ($row['thumbnail'] ?? ''),
'created_at' => (string) ($row['created_at'] ?? ''),
'updated_at' => (string) ($row['updated_at'] ?? ''),
'created_by' => (int) ($row['created_by'] ?? 0),
'updated_by' => (int) ($row['updated_by'] ?? 0),
);

$html = '';
if (isset($row['content']) && '' !== (string) $row['content']) {
$html = (string) $row['content'];
} elseif (isset($row['email_html'])) {
$html = (string) $row['email_html'];
}

if ($full) {
$base['mjml'] = $mjml_source;
$base['html'] = $html;
$base['design_json']= $design_json;
} else {

$base['html'] = $html;
}
return $base;
}

private function extract_list_params_mjml($request) {
$page = (int) $request->get_param('page');
if ($page < 1) $page = 1;
$per_page = (int) $request->get_param('per_page');
if ($per_page < 1) $per_page = $this->config['default_per_page'];
if ($per_page > $this->config['max_per_page']) $per_page = $this->config['max_per_page'];

return array(
'page' => $page,
'per_page' => $per_page,
'search' => substr(sanitize_text_field((string) $request->get_param('search')), 0, $this->config['max_search_length']),
'category' => sanitize_key((string) $request->get_param('category')),
'status' => sanitize_key((string) $request->get_param('status')),
);
}

private function log_activity_mjml($action, $template_id, $new_value = null, $context = null, $severity = 'error') {
if (!function_exists('tsk_log_activity')) {

mjml_log_error('activity_log_failed (no tsk_log_activity)', array(
'action' => $action,
'template_id' => $template_id,
'context' => $context,
));
return;
}
try {
tsk_log_activity(array(
'action' => $action,
'user_id' => get_current_user_id(),
'entity_type' => 'mjml_template',
'entity_id' => $template_id,
'old_value' => null,
'new_value' => $new_value,
'severity' => $severity,
'source' => 'mjml_templates',
'task_id' => null,
'context' => $context,
));
} catch (Throwable $e) {
mjml_log_error('log_activity_mjml threw', array('error' => $e->getMessage()));
}
}

private function get_meta_key_mjml($section) {
return $this->config['meta_key_prefix'] . $section;
}

private function get_db_mjml() {
$class = $this->config['database_class'];
if (empty($class) || !class_exists($class)) return null;
if (method_exists($class, 'instance')) return call_user_func(array($class, 'instance'));
return new $class();
}

private function get_setting_mjml($key, $default = null) {
$db = $this->get_db_mjml();
if ($db && method_exists($db, 'get_setting_meta')) {
return $db->get_setting_meta($key, $default);
}
$table = $this->wpdb->prefix . 'ccspmailer_meta';
$row = $this->wpdb->get_row($this->wpdb->prepare("SELECT `value`, `object_type` FROM {$table} WHERE `key` = %s ORDER BY id DESC LIMIT 1", $key), ARRAY_A);
if (!$row || !isset($row['value']) || $row['value'] === '') return $default;
$value = $row['value']; $type = $row['object_type'] ?? 'string';
switch ($type) {
case 'boolean': return ($value === '1' || strtolower($value) === 'true');
case 'integer': return intval($value);
case 'json': case 'array': case 'object':
$decoded = json_decode($value, true);
return (json_last_error() === JSON_ERROR_NONE) ? $decoded : $default;
default: return $value;
}
}

private function save_setting_mjml($key, $value) {
$db = $this->get_db_mjml();
if ($db && method_exists($db, 'save_setting_meta')) {
return (bool) $db->save_setting_meta($key, $value);
}
$table = $this->wpdb->prefix . 'ccspmailer_meta';
$data_type = is_bool($value) ? 'boolean' : (is_int($value) ? 'integer' : (is_array($value) || is_object($value) ? 'json' : 'string'));
$store_value = $data_type === 'boolean' ? ($value ? '1' : '0') : ($data_type === 'json' ? wp_json_encode($value) : (string) $value);
$now = current_time('mysql');
$existing_id = $this->wpdb->get_var($this->wpdb->prepare("SELECT id FROM {$table} WHERE `key` = %s LIMIT 1", $key));
if ($existing_id) {
$result = $this->wpdb->update($table, array('value' => $store_value, 'object_type' => $data_type, 'updated_at' => $now), array('id' => intval($existing_id)), array('%s', '%s', '%s'), array('%d'));
} else {
$result = $this->wpdb->insert($table, array('object_type' => $data_type, 'object_id' => null, 'key' => $key, 'value' => $store_value, 'created_at' => $now, 'updated_at' => $now), array('%s', '%d', '%s', '%s', '%s', '%s'));
}
return false !== $result;
}

private function require_manage_templates_mjml() {

$user = wp_get_current_user();
if ($user && $user->ID > 0 && in_array('administrator', (array) $user->roles, true)) {
return true;
}
if (!class_exists('CCSP_Mailer_Permission_Engine')) {
return new WP_Error('ccspmailer_engine_missing', __('Permission engine is not available.', 'ccsp-mailer'), array('status' => 500));
}
if (!CCSP_Mailer_Permission_Engine::current_user_can('ccspmailer_manage_templates')) {
mjml_log_error('Permission denied — manage_templates required', array('actor' => get_current_user_id()));
return new WP_Error('ccspmailer_forbidden', __('You do not have permission to manage MJML templates.', 'ccsp-mailer'), array('status' => 403));
}
return true;
}

private function require_delete_templates_mjml() {

$user = wp_get_current_user();
if ($user && $user->ID > 0 && in_array('administrator', (array) $user->roles, true)) {
return true;
}
if (!class_exists('CCSP_Mailer_Permission_Engine')) {
return new WP_Error('ccspmailer_engine_missing', __('Permission engine is not available.', 'ccsp-mailer'), array('status' => 500));
}
if (!CCSP_Mailer_Permission_Engine::current_user_can('ccspmailer_delete_templates')) {
mjml_log_error('Permission denied — delete_templates required', array('actor' => get_current_user_id()));
return new WP_Error('ccspmailer_forbidden', __('You do not have permission to delete MJML templates.', 'ccsp-mailer'), array('status' => 403));
}
return true;
}

public function localize_settings_mjml() {
$capabilities = array(
'ccspmailer_view_templates' => false,
'ccspmailer_manage_templates' => false,
'ccspmailer_delete_templates' => false,
);
if (class_exists('CCSP_Mailer_Permission_Engine')) {
foreach ($capabilities as $cap => $v) {
$capabilities[$cap] = CCSP_Mailer_Permission_Engine::current_user_can($cap);
}
}

$user = wp_get_current_user();
if ($user && $user->ID > 0 && in_array('administrator', (array) $user->roles, true)) {
$capabilities['ccspmailer_view_templates'] = true;
$capabilities['ccspmailer_manage_templates'] = true;
$capabilities['ccspmailer_delete_templates'] = true;
}
$current_user_info = array(
'id' => (int) $user->ID,
'name' => $user->display_name ?: ($user->user_login ?: ''),
'email' => $user->user_email ?: '',
'role' => !empty($user->roles) ? ucfirst($user->roles[0]) : '',
'avatar'=> get_avatar_url((int) $user->ID, array('size' => 64)),
);

return array(
'restUrl' => esc_url_raw(rest_url($this->config['rest_namespace'] . $this->config['rest_route'])),
'nonce' => wp_create_nonce('wp_rest'),
'currentUser' => (int) get_current_user_id(),
'siteTimezone' => get_option('timezone_string') ?: 'UTC',
'currentUserInfo' => $current_user_info,
'capabilities' => $capabilities,
'allowedCategories' => $this->config['allowed_categories'],
'allowedStatuses' => $this->config['allowed_statuses'],
'i18n' => array(
'loading' => __('Loading MJML templates…', 'ccsp-mailer'),
'loadFailed' => __('Failed to load MJML templates.', 'ccsp-mailer'),
'permissionDenied' => __('You do not have permission to perform this action.', 'ccsp-mailer'),
'createSuccess' => __('Template created.', 'ccsp-mailer'),
'updateSuccess' => __('Template updated.', 'ccsp-mailer'),
'deleteSuccess' => __('Template deleted.', 'ccsp-mailer'),
'duplicateSuccess' => __('Template duplicated.', 'ccsp-mailer'),
'saveFailed' => __('Failed to save template.', 'ccsp-mailer'),
'notFound' => __('Template not found.', 'ccsp-mailer'),
),
);
}

private function respond_mjml($success, $data, $message = '', $status = 200) {
return new WP_REST_Response(array(
'success' => (bool) $success,
'data' => $data,
'message' => $message,
), $status);
}

public function get_config_mjml($key, $default = null) {
return isset($this->config[$key]) ? $this->config[$key] : $default;
}

// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter

}