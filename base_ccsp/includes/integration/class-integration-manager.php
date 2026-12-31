<?php

if (!defined('ABSPATH')) {
exit;
}

if (!class_exists('CCSP_Integration_Manager')) {

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin database tables and dynamically constructed prepared SQL queries.

class CCSP_Integration_Manager
{

const META_KEY_PREFIX = 'integration_';

const VERSION = '1.0.0';

const ACTIVITY_SOURCE = 'ccsp_integration_manager';

const ACTIVITY_ACTOR = 'ccsp_integration_manager';

const ACTIVITY_ENTITY_TYPE = 'integration_manager';

private $registry = array();

private $hooks_registered = array();

private $config_cache = array();

private $wpdb;

private $correlation_id;

private $started_at;

private static $activity_logger = null;

private static $activity_logger_warned = false;

private static $instance = null;

private function __construct()
{
global $wpdb;
$this->wpdb = $wpdb;
$this->correlation_id = $this->cpis_generate_correlation_id_cpis();
$this->started_at = microtime(true);
}

public static function instance()
{
if (null === self::$instance) {
self::$instance = new self();
}
return self::$instance;
}

public static function set_activity_logger($callback)
{
if (is_callable($callback)) {
self::$activity_logger = $callback;
}
}

public function register(CCSP_Integration_Interface $adapter)
{
try {
$id = $adapter->get_id();
} catch (\Throwable $e) {
cpis_log_error('Adapter get_id() threw — registration refused.', array(
'class' => get_class($adapter),
'error' => $e->getMessage(),
));
return false;
}
if ($id === '' || !is_string($id)) {
cpis_log_warning('Adapter returned empty/non-string id — refused.', array('class' => get_class($adapter)));
return false;
}
if (isset($this->registry[$id])) {

return true;
}
$this->registry[$id] = $adapter;
$this->hooks_registered[$id] = false;

cpis_log_debug('Integration registered.', array(
'id' => $id,
'name' => $this->cpis_safe_call_cpis($adapter, 'get_name'),
'class' => get_class($adapter),
));
return true;
}

public function get($id)
{
return isset($this->registry[$id]) ? $this->registry[$id] : null;
}

public function get_all()
{
return $this->registry;
}

public function has($id)
{
return isset($this->registry[$id]);
}

public function is_available($id)
{
$adapter = $this->get($id);
if (!$adapter) {
return false;
}
return $this->cpis_safe_call_cpis($adapter, 'is_installed') === true
&& $this->cpis_safe_call_cpis($adapter, 'is_compatible') === true;
}

public function is_enabled($id)
{
$config = $this->get_config($id);
return !empty($config['enabled']);
}

public function is_active($id)
{
return $this->is_enabled($id) && $this->is_available($id);
}

public function get_config($id)
{
if (isset($this->config_cache[$id])) {
return $this->config_cache[$id];
}

$adapter = $this->get($id);
if (!$adapter) {
return $this->config_cache[$id] = $this->cpis_default_config_shape_cpis();
}

$defaults = $this->cpis_default_config_shape_cpis();
$defaults['settings'] = $this->cpis_safe_call_cpis($adapter, 'get_default_settings') ?: array();
$defaults['field_mappings'] = $this->cpis_safe_call_cpis($adapter, 'get_default_field_mappings') ?: array();
$defaults['events'] = $this->cpis_events_default_state_cpis($adapter);

$saved = $this->cpis_load_meta_json_cpis($id);
if (!is_array($saved)) {
$saved = array();
}

$merged = $this->cpis_merge_config_cpis($defaults, $saved);
$this->config_cache[$id] = $merged;
return $merged;
}

public function save_config($id, array $config)
{
$adapter = $this->get($id);
if (!$adapter) {
cpis_log_warning('save_config(): unknown integration id.', array('id' => $id));
return false;
}

$clean = $this->cpis_sanitize_config_cpis($config);

$json = wp_json_encode($clean);
if (false === $json) {
cpis_log_error('save_config(): JSON encode failed.', array('id' => $id));
return false;
}

$meta_key = self::META_KEY_PREFIX . $id;
$saved = $this->cpis_save_meta_cpis($meta_key, $json, 'json');

unset($this->config_cache[$id]);

if (class_exists('CCSP_Integration_Registry')) {
try {
CCSP_Integration_Registry::instance()->cpis_flush_cache_cpis();
} catch (\Throwable $e) {
cpis_log_debug('Registry cache flush skipped.', array('error' => $e->getMessage()));
}
}

if (!$saved) {
cpis_log_error('save_config(): meta save failed.', array('id' => $id, 'meta_key' => $meta_key));
return false;
}

cpis_log_success('Integration config saved.', array('id' => $id, 'enabled' => !empty($clean['enabled'])));
cpis_log_activity(array(
'activity_type' => 'integration',
'activity_action' => 'integration_config_saved',
'activity_details' => sprintf('Integration "%s" configuration saved.', $id),
'activity_severity' => 'info',
'activity_status' => 'completed',
'entity_type' => 'integration',
'entity_id' => $id,
'activity_user_id' => get_current_user_id(),
'activity_metadata' => wp_json_encode(array(
'enabled' => !empty($clean['enabled']),
'events_count' => is_array($clean['events'] ?? null) ? count($clean['events']) : 0,
'correlation_id' => $this->correlation_id,
)),
));

return true;
}

public function enable($id)
{
if (!$this->has($id)) {
return false;
}
$config = $this->get_config($id);
$config['enabled'] = true;
$config['last_enabled_at'] = current_time('mysql');
$ok = $this->save_config($id, $config);
if ($ok) {
$this->cpis_activate_one_cpis($id);
cpis_log_activity(array(
'activity_type' => 'integration',
'activity_action' => 'integration_enabled',
'activity_details' => sprintf('Integration "%s" enabled.', $id),
'activity_severity' => 'info',
'activity_status' => 'completed',
'entity_type' => 'integration',
'entity_id' => $id,
'activity_user_id' => get_current_user_id(),
));
}
return $ok;
}

public function disable($id)
{
if (!$this->has($id)) {
return false;
}
$config = $this->get_config($id);
$config['enabled'] = false;
$config['last_disabled_at'] = current_time('mysql');
$ok = $this->save_config($id, $config);
$this->cpis_deactivate_one_cpis($id);
cpis_log_activity(array(
'activity_type' => 'integration',
'activity_action' => 'integration_disabled',
'activity_details' => sprintf('Integration "%s" disabled.', $id),
'activity_severity' => 'info',
'activity_status' => 'completed',
'entity_type' => 'integration',
'entity_id' => $id,
'activity_user_id' => get_current_user_id(),
));
return $ok;
}

public function reconnect($id)
{
$adapter = $this->get($id);
if (!$adapter) {
return false;
}
$this->cpis_deactivate_one_cpis($id);

$status = $this->cpis_safe_call_cpis($adapter, 'get_status') ?: array();

$reactivated = false;
if ($this->is_active($id)) {
$this->cpis_activate_one_cpis($id);
$reactivated = true;
}

cpis_log_activity(array(
'activity_type' => 'integration',
'activity_action' => 'integration_reconnected',
'activity_details' => sprintf('Integration "%s" reconnected (%s).', $id, $reactivated ? 'reactivated' : 'left inactive'),
'activity_severity' => 'info',
'activity_status' => 'completed',
'entity_type' => 'integration',
'entity_id' => $id,
'activity_user_id' => get_current_user_id(),
'activity_metadata' => wp_json_encode($status),
));
return true;
}

public function cpis_activate_enabled_cpis()
{
foreach (array_keys($this->registry) as $id) {
$active = $this->is_active($id);

if (!$active && $this->wpdb instanceof \wpdb) {
$table = $this->cpis_integrations_table_cpis();

$exists = $this->wpdb->get_var(
$this->wpdb->prepare("SHOW TABLES LIKE %s", $table)
);

if ($exists === $table) {
$saved_count = (int) $this->wpdb->get_var(
$this->wpdb->prepare(
"SELECT COUNT(*) FROM {$table}
WHERE integration_key = %s
AND enabled = %d",
$id,
1
)
);

$active = $saved_count > 0;
}
}

if ($active) {
$this->cpis_activate_one_cpis($id);
}
}
}

private function cpis_activate_one_cpis($id)
{
$adapter = $this->get($id);
if (!$adapter || !empty($this->hooks_registered[$id])) {
return;
}
if (!$this->is_available($id)) {
cpis_log_debug('Skipping hook activation — integration not available.', array(
'id' => $id,
'installed' => $this->cpis_safe_call_cpis($adapter, 'is_installed'),
'compatible' => $this->cpis_safe_call_cpis($adapter, 'is_compatible'),
));
return;
}
try {
$adapter->register_hooks();
$this->hooks_registered[$id] = true;
cpis_log_success('Integration hooks activated.', array('id' => $id));
} catch (\Throwable $e) {
cpis_log_error('Adapter register_hooks() threw.', array('id' => $id, 'error' => $e->getMessage()));
cpis_log_activity(array(
'activity_type' => 'integration',
'activity_action' => 'integration_hooks_failed',
'activity_details' => sprintf('Adapter "%s" register_hooks() failed: %s', $id, $e->getMessage()),
'activity_severity' => 'error',
'activity_status' => 'failed',
'entity_type' => 'integration',
'entity_id' => $id,
'exception_class' => get_class($e),
'activity_metadata' => wp_json_encode(array('error' => $e->getMessage())),
));
}
}

private function cpis_deactivate_one_cpis($id)
{
$adapter = $this->get($id);
if (!$adapter || empty($this->hooks_registered[$id])) {
return;
}
try {
$adapter->unregister_hooks();
cpis_log_debug('Integration hooks deactivated.', array('id' => $id));
} catch (\Throwable $e) {
cpis_log_error('Adapter unregister_hooks() threw.', array('id' => $id, 'error' => $e->getMessage()));
}
$this->hooks_registered[$id] = false;
}

public function cpis_get_list_payload_cpis()
{
$out = array();
foreach ($this->registry as $id => $adapter) {
$out[] = $this->cpis_get_summary_payload_cpis($id);
}
return $out;
}

public function cpis_get_summary_payload_cpis($id)
{
$adapter = $this->get($id);
if (!$adapter) {
return array('id' => $id, 'registered' => false);
}

$installed = (bool) $this->cpis_safe_call_cpis($adapter, 'is_installed');
$compatible = (bool) $this->cpis_safe_call_cpis($adapter, 'is_compatible');
$enabled = $this->is_enabled($id);
$available = $installed && $compatible;

return array(
'id' => $id,
'name' => $this->cpis_safe_call_cpis($adapter, 'get_name'),
'description' => $this->cpis_safe_call_cpis($adapter, 'get_description'),
'category' => $this->cpis_safe_call_cpis($adapter, 'get_category'),
'adapter_version' => $this->cpis_safe_call_cpis($adapter, 'get_version'),
'plugin_version' => $this->cpis_safe_call_cpis($adapter, 'get_plugin_version'),
'required_version'=> $this->cpis_safe_call_cpis($adapter, 'get_required_version'),
'installed' => $installed,
'compatible' => $compatible,
'available' => $available,
'enabled' => $enabled,
'active' => $available && $enabled,
'supported_events'=> array_keys($this->cpis_safe_call_cpis($adapter, 'get_supported_events') ?: array()),
);
}

public function cpis_get_detail_payload_cpis($id)
{
$adapter = $this->get($id);
if (!$adapter) {
return array('id' => $id, 'registered' => false);
}

$summary = $this->cpis_get_summary_payload_cpis($id);
$config = $this->get_config($id);
$status = $this->cpis_safe_call_cpis($adapter, 'get_status') ?: array();

$stats = array();
if (class_exists('CCSP_Integration_Processor')) {
$stats = CCSP_Integration_Processor::instance()->cpis_get_integration_stats_cpis($id);
}

return array_merge($summary, array(
'settings_schema' => $this->cpis_safe_call_cpis($adapter, 'get_settings_schema'),
'source_fields' => $this->cpis_safe_call_cpis($adapter, 'get_source_fields'),
'supported_events' => $this->cpis_safe_call_cpis($adapter, 'get_supported_events'),
'default_mappings' => $this->cpis_safe_call_cpis($adapter, 'get_default_field_mappings'),
'config' => $config,
'status' => $status,
'stats' => $stats,
));
}

public function cpis_get_registry_cpis()
{
if (!class_exists('CCSP_Integration_Registry')) {
return null;
}
try {
return CCSP_Integration_Registry::instance();
} catch (\Throwable $e) {
cpis_log_error('Registry instance() threw.', array('error' => $e->getMessage()));
return null;
}
}

public function cpis_get_catalog_payload_cpis()
{
$reg = $this->cpis_get_registry_cpis();
return $reg ? $reg->get_catalog() : array();
}

public function cpis_get_categories_payload_cpis()
{
$reg = $this->cpis_get_registry_cpis();
return $reg ? $reg->get_categories() : array();
}

public function cpis_get_by_category_payload_cpis($category_slug)
{
$reg = $this->cpis_get_registry_cpis();
return $reg ? $reg->get_by_category($category_slug) : array();
}

public function cpis_get_form_integrations_payload_cpis()
{
$reg = $this->cpis_get_registry_cpis();
return $reg ? $reg->get_form_integrations() : array();
}

public function cpis_search_payload_cpis($query)
{
$reg = $this->cpis_get_registry_cpis();
return $reg ? $reg->search($query) : array();
}

public function cpis_get_subscription_form_picker_payload_cpis()
{
$reg = $this->cpis_get_registry_cpis();
return $reg ? $reg->get_subscription_form_picker() : array();
}

public function cpis_get_card_payload_cpis($id)
{
$reg = $this->cpis_get_registry_cpis();
return $reg ? $reg->get_integration_card($id) : null;
}

public function cpis_get_forms_payload_cpis($id)
{
$reg = $this->cpis_get_registry_cpis();
return $reg ? $reg->get_forms_for_integration($id) : array();
}

public function cpis_get_form_fields_payload_cpis($id, $form_id)
{
$reg = $this->cpis_get_registry_cpis();
return $reg ? $reg->get_form_fields_for_integration($id, $form_id) : array();
}

public function cpis_get_logo_payload_cpis($id)
{
$reg = $this->cpis_get_registry_cpis();
return $reg ? $reg->get_logo_or_placeholder($id) : '';
}

private function cpis_default_config_shape_cpis()
{
return array(
'enabled' => false,
'events' => array(),
'settings' => array(),
'field_mappings' => array(),
'default_lists' => array(),
'default_tags' => array(),
'create_contact' => true,
'update_contact' => true,
'consent_required' => true,
'double_optin' => false,
'last_enabled_at' => null,
'last_disabled_at' => null,
'updated_at' => null,
);
}

private function cpis_events_default_state_cpis($adapter)
{
$events = $this->cpis_safe_call_cpis($adapter, 'get_supported_events') ?: array();
$out = array();
foreach (array_keys($events) as $event_name) {
$out[$event_name] = true;
}
return $out;
}

private function cpis_merge_config_cpis(array $defaults, array $saved)
{
$merged = $defaults;
foreach ($saved as $k => $v) {

if (!array_key_exists($k, $defaults)) {
continue;
}
if (is_array($v) && is_array($defaults[$k])) {

if ($k === 'events') {
$merged_events = $defaults[$k];
foreach ($v as $ev => $on) {
$merged_events[$ev] = (bool) $on;
}
$merged[$k] = $merged_events;
} else {
$merged[$k] = $v;
}
} else {
$merged[$k] = $v;
}
}
$merged['updated_at'] = current_time('mysql');
return $merged;
}

private function cpis_sanitize_config_cpis(array $config)
{
$shape = $this->cpis_default_config_shape_cpis();
$clean = array();
foreach ($shape as $k => $_) {
if (!array_key_exists($k, $config)) {
continue;
}
$v = $config[$k];
switch ($k) {
case 'enabled':
case 'create_contact':
case 'update_contact':
case 'consent_required':
case 'double_optin':
$clean[$k] = (bool) $v;
break;
case 'events':
$ev = array();
if (is_array($v)) {
foreach ($v as $name => $on) {
if (!is_string($name)) {
continue;
}
$ev[sanitize_key($name)] = (bool) $on;
}
}
$clean[$k] = $ev;
break;
case 'default_lists':
case 'default_tags':
$arr = array();
if (is_array($v)) {
foreach ($v as $item) {
$iv = is_numeric($item) ? absint($item) : 0;
if ($iv > 0) {
$arr[] = $iv;
}
}
}
$clean[$k] = array_values(array_unique($arr));
break;
case 'field_mappings':
$map = array();
if (is_array($v)) {
foreach ($v as $src => $dst) {
if (!is_string($src) || !is_string($dst)) {
continue;
}
$map[sanitize_key($src)] = sanitize_key($dst);
}
}
$clean[$k] = $map;
break;
case 'settings':
$clean[$k] = is_array($v) ? $v : array();
break;
default:
$clean[$k] = is_scalar($v) ? $v : null;
}
}
return $clean;
}

private function cpis_load_meta_json_cpis($id)
{
$meta_key = self::META_KEY_PREFIX . $id;

global $wpdb;
$table = $wpdb->prefix . 'ccspmailer_meta';

$table_exists = $wpdb->get_var(
$wpdb->prepare(
'SHOW TABLES LIKE %s',
$wpdb->esc_like($table)
)
);

if ($table_exists !== $table) {
return null;
}

if (class_exists('CCSP_Mailer_Database')) {
try {
$db = new \CCSP_Mailer_Database();
if (method_exists($db, 'get_setting_meta')) {
$raw = $db->get_setting_meta($meta_key, null);
if (null !== $raw) {
return $this->cpis_decode_json_cpis($raw);
}
}
} catch (\Throwable $e) {
cpis_log_debug('CCSP_Mailer_Database get_setting_meta failed — falling back to wpdb.', array(
'id' => $id,
'error' => $e->getMessage(),
));
}
}

if (!($this->wpdb instanceof \wpdb)) {
return null;
}
$table = $this->wpdb->prefix . 'ccspmailer_meta';
$row = $this->wpdb->get_var(
$this->wpdb->prepare(
"SELECT `value`
FROM {$table}
WHERE `key` = %s
ORDER BY id DESC
LIMIT 1",
$meta_key
)
);
if (null === $row) {
return null;
}
return $this->cpis_decode_json_cpis($row);
}

private function cpis_save_meta_cpis($meta_key, $value, $type = 'json')
{
if (class_exists('CCSP_Mailer_Database')) {
try {
$db = new \CCSP_Mailer_Database();
if (method_exists($db, 'save_setting_meta')) {
$r = $db->save_setting_meta($meta_key, $value, $type);
if (false !== $r) {
return true;
}
}
} catch (\Throwable $e) {
cpis_log_debug('CCSP_Mailer_Database save_setting_meta failed — falling back to wpdb.', array(
'error' => $e->getMessage(),
));
}
}

if (!($this->wpdb instanceof \wpdb)) {
return false;
}
$table = $this->wpdb->prefix . 'ccspmailer_meta';

$now = current_time('mysql');

$existing = $this->wpdb->get_var(
$this->wpdb->prepare(
"SELECT id
FROM {$table}
WHERE `key` = %s
ORDER BY id DESC
LIMIT 1",
$meta_key
)
);

if ($existing) {
$ok = $this->wpdb->update(
$table,
array(
'value' => $value,
'object_type' => $type,
'updated_at' => $now,
),
array('id' => (int) $existing),
array('%s', '%s', '%s'),
array('%d')
);
} else {
$ok = $this->wpdb->insert(
$table,
array(
'object_type' => $type,
'object_id' => null,
'key' => $meta_key,
'value' => $value,
'created_at' => $now,
'updated_at' => $now,
),
array('%s', '%s', '%s', '%s', '%s', '%s')
);
}

return false !== $ok;
}

private function cpis_decode_json_cpis($raw)
{
if (is_array($raw)) {
return $raw;
}
if (!is_string($raw)) {
return null;
}
$decoded = json_decode($raw, true);
if (!is_array($decoded)) {
return null;
}
return $decoded;
}

private function cpis_safe_call_cpis($adapter, $method)
{
try {
return call_user_func(array($adapter, $method));
} catch (\Throwable $e) {
cpis_log_error('Adapter method threw.', array(
'method' => $method,
'class' => get_class($adapter),
'error' => $e->getMessage(),
));
return null;
}
}

private function cpis_generate_correlation_id_cpis()
{
try {
if (function_exists('wp_generate_uuid4')) {
return wp_generate_uuid4();
}
} catch (\Throwable $e) {}
return 'cpis-' . bin2hex(random_bytes(8));
}

private function cpis_integrations_table_cpis()
{
return $this->wpdb->prefix . 'ccspmailer_integrations';
}

public function cpis_get_lists_options_cpis()
{
if (!($this->wpdb instanceof \wpdb)) {
return array();
}
$table = $this->wpdb->prefix . 'ccspmailer_lists';
if ($this->wpdb->get_var($this->wpdb->prepare("SHOW TABLES LIKE %s", $table)) !== $table) {
return array();
}
$rows = $this->wpdb->get_results(
"SELECT id, name, color, type, subscriber_count
FROM {$table}
ORDER BY name ASC",
ARRAY_A
);
$out = array();
if (is_array($rows)) {
foreach ($rows as $r) {
$out[] = array(
'id' => (int) $r['id'],
'name' => (string) $r['name'],
'color' => isset($r['color']) ? $r['color'] : null,
'type' => isset($r['type']) ? (string) $r['type'] : 'list',
'subscriber_count' => isset($r['subscriber_count']) ? (int) $r['subscriber_count'] : 0,
);
}
}
return $out;
}

public function cpis_get_tags_options_cpis()
{
if (!($this->wpdb instanceof \wpdb)) {
return array();
}
$table = $this->wpdb->prefix . 'ccspmailer_tags';
if ($this->wpdb->get_var($this->wpdb->prepare("SHOW TABLES LIKE %s", $table)) !== $table) {
return array();
}
$rows = $this->wpdb->get_results(
"SELECT id, name, slug, color
FROM {$table}
ORDER BY name ASC",
ARRAY_A
);
$out = array();
if (is_array($rows)) {
foreach ($rows as $r) {
$out[] = array(
'id' => (int) $r['id'],
'name' => (string) $r['name'],
'slug' => isset($r['slug']) ? (string) $r['slug'] : '',
'color' => isset($r['color']) ? $r['color'] : null,
);
}
}
return $out;
}

public function cpis_get_task_assignees_cpis()
{
if (!function_exists('get_users')) {
return array();
}
$users = get_users(array(
'capability' => array('manage_options'),
'fields' => array('ID', 'display_name', 'user_email'),
));
if (!is_array($users) || empty($users)) {
$users = get_users(array('fields' => array('ID', 'display_name', 'user_email')));
}
$out = array();
if (is_array($users)) {
foreach ($users as $u) {
$out[] = array(
'id' => (int) $u->ID,
'name' => (string) $u->display_name,
'email' => (string) $u->user_email,
);
}
}
return $out;
}

public function cpis_get_task_labels_options_cpis()
{
if (!($this->wpdb instanceof \wpdb)) {
return array();
}
$table = $this->wpdb->prefix . 'ccspmailer_task_labels';
if ($this->wpdb->get_var($this->wpdb->prepare("SHOW TABLES LIKE %s", $table)) !== $table) {
return array();
}
$rows = $this->wpdb->get_results(
"SELECT id, name, color
FROM {$table}
WHERE record_type = 'label' AND is_active = 1
ORDER BY sort_order ASC, name ASC",
ARRAY_A
);
$out = array();
if (is_array($rows)) {
foreach ($rows as $r) {
$out[] = array(
'id' => (int) $r['id'],
'name' => (string) $r['name'],
'color' => isset($r['color']) ? $r['color'] : null,
);
}
}
return $out;
}

public function cpis_get_subscriber_fields_options_cpis()
{
if (!($this->wpdb instanceof \wpdb)) {
return array();
}
$table = $this->wpdb->prefix . 'ccspmailer_subscribers';
if ($this->wpdb->get_var($this->wpdb->prepare("SHOW TABLES LIKE %s", $table)) !== $table) {
return array();
}

$rows = $this->wpdb->get_results("DESCRIBE {$table}", ARRAY_A);
if (!is_array($rows)) {
return array();
}

$exclude = array(
'id', 'identifier', 'uuid', 'integration_uuid', 'subscriber_uuid',
'hash', 'unsubscribe_hash', 'verification_hash', 'confirmation_hash',
'password', 'secret', 'token', 'salt', 'remember_token',
'ip_address', 'ip', 'user_id', 'wp_user_id', 'created_by', 'updated_by',
'created_at', 'updated_at', 'deleted_at', 'last_activity_at',
'last_seen_at', 'subscribed_at', 'unsubscribed_at', 'confirmed_at',
'bounced_at', 'complained_at', 'last_sent_at', 'last_opened_at',
'last_clicked_at', 'source', 'source_id', 'source_form_id',
'status', 'subscription_status', 'confirm_status', 'engagement_score',
'bounce_count', 'complaint_count', 'click_count', 'open_count',
'sent_count', 'total_sent', 'is_active', 'is_confirmed', 'is_bounced',
'is_unsubscribed', 'is_verified', 'opt_in', 'consent', 'metadata',
'extra', 'tags', 'lists',
);

$out = array();
foreach ($rows as $r) {
$field = isset($r['Field']) ? (string) $r['Field'] : '';
if ($field === '' || in_array($field, $exclude, true)) {
continue;
}
$sql_type = isset($r['Type']) ? (string) $r['Type'] : 'text';
$out[] = array(
'value' => $field,
'label' => ucwords(str_replace('_', ' ', $field)),
'type' => $this->cpis_guess_field_type_cpis($field, $sql_type),
);
}

$has_email = false;
foreach ($out as $f) {
if ($f['value'] === 'email') {
$has_email = true;
break;
}
}
if (!$has_email) {
array_unshift($out, array('value' => 'email', 'label' => 'Email', 'type' => 'email'));
}

return $out;
}

private function cpis_guess_field_type_cpis($field, $sql_type)
{
$f = strtolower($field);
$t = strtolower($sql_type);
if (strpos($f, 'email') !== false) {
return 'email';
}
if (strpos($f, 'phone') !== false || strpos($f, 'mobile') !== false || strpos($f, 'tel') !== false) {
return 'phone';
}
if (strpos($f, 'url') !== false || strpos($f, 'website') !== false) {
return 'url';
}
if (strpos($f, 'date') !== false || strpos($f, 'time') !== false) {
return 'date';
}
if (strpos($f, 'number') !== false || strpos($f, 'count') !== false || strpos($f, 'age') !== false) {
return 'number';
}
if (strpos($t, 'longtext') !== false || strpos($t, 'text') !== false || strpos($t, 'blob') !== false || strpos($t, 'json') !== false) {
return 'textarea';
}
if (strpos($t, 'int') !== false || strpos($t, 'decimal') !== false || strpos($t, 'float') !== false || strpos($t, 'double') !== false) {
return 'number';
}
return 'text';
}

public function cpis_get_saved_integrations_cpis()
{
if (!($this->wpdb instanceof \wpdb)) {
return array();
}
$table = $this->cpis_integrations_table_cpis();
$rows = $this->wpdb->get_results("SELECT * FROM {$table} ORDER BY created_at DESC", ARRAY_A);
return is_array($rows) ? array_map(array($this, 'cpis_decode_saved_row_cpis'), $rows) : array();
}

public function cpis_get_saved_integration_cpis($id)
{
$id = absint($id);
if (!$id || !($this->wpdb instanceof \wpdb)) {
return null;
}
$row = $this->wpdb->get_row(
$this->wpdb->prepare("SELECT * FROM {$this->cpis_integrations_table_cpis()} WHERE id = %d", $id),
ARRAY_A
);
return $row ? $this->cpis_decode_saved_row_cpis($row) : null;
}

public function cpis_find_saved_integration_for_event_cpis($integration_id, $form_id)
{
if (!($this->wpdb instanceof \wpdb)) {
return null;
}
$integration_id = is_scalar($integration_id) ? sanitize_key((string) $integration_id) : '';
$form_id = is_scalar($form_id) ? (string) $form_id : '';
if ($integration_id === '') {
return null;
}

$table = $this->cpis_integrations_table_cpis();
if ($this->wpdb->get_var($this->wpdb->prepare("SHOW TABLES LIKE %s", $table)) !== $table) {
return null;
}

if ($form_id !== '') {
$row = $this->wpdb->get_row(
$this->wpdb->prepare(
"SELECT * FROM {$table}
WHERE integration_key = %s AND source_form_id = %s
ORDER BY id DESC LIMIT 1",
$integration_id,
$form_id
),
ARRAY_A
);
} else {
$row = $this->wpdb->get_row(
$this->wpdb->prepare(
"SELECT * FROM {$table}
WHERE integration_key = %s
ORDER BY id DESC LIMIT 1",
$integration_id
),
ARRAY_A
);
}

return $row ? $this->cpis_decode_saved_row_cpis($row) : null;
}

public function cpis_create_saved_integration_cpis(array $data)
{
if (!($this->wpdb instanceof \wpdb)) {
return false;
}
$prepared = $this->cpis_prepare_saved_row_cpis($data, true);
if (!$prepared) {
return false;
}
$ok = $this->wpdb->insert($this->cpis_integrations_table_cpis(), $prepared['values'], $prepared['formats']);
if (!$ok) {
cpis_log_error('create_saved_integration: insert failed.', array('error' => $this->wpdb->last_error));
return false;
}
$new_id = (int) $this->wpdb->insert_id;

$integration_key = isset($prepared['values']['integration_key'])
? (string) $prepared['values']['integration_key']
: '';

if (
$integration_key !== ''
&& !empty($prepared['values']['enabled'])
&& $this->has($integration_key)
) {
$this->enable($integration_key);
}

cpis_log_activity(array(
'activity_type' => 'integration',
'activity_action' => 'integration_instance_created',
'activity_details' => sprintf('Integration instance #%d (%s) created.', $new_id, isset($prepared['values']['name']) ? $prepared['values']['name'] : ''),
'activity_severity' => 'info',
'activity_status' => 'completed',
'entity_type' => 'integration_instance',
'entity_id' => $new_id,
'activity_user_id' => get_current_user_id(),
));
return $new_id;
}

public function cpis_update_saved_integration_cpis($id, array $data)
{
$id = absint($id);
if (!$id || !($this->wpdb instanceof \wpdb)) {
return false;
}
$prepared = $this->cpis_prepare_saved_row_cpis($data, false);
if (!$prepared) {
return false;
}
$ok = $this->wpdb->update(
$this->cpis_integrations_table_cpis(),
$prepared['values'],
array('id' => $id),
$prepared['formats'],
array('%d')
);
if (false === $ok) {
cpis_log_error('update_saved_integration: update failed.', array('id' => $id, 'error' => $this->wpdb->last_error));
}
return false !== $ok;
}

public function cpis_delete_saved_integration_cpis($id)
{
$id = absint($id);
if (!$id || !($this->wpdb instanceof \wpdb)) {
return false;
}
$ok = $this->wpdb->delete($this->cpis_integrations_table_cpis(), array('id' => $id), array('%d'));
if ($ok) {
cpis_log_activity(array(
'activity_type' => 'integration',
'activity_action' => 'integration_instance_deleted',
'activity_details' => sprintf('Integration instance #%d deleted.', $id),
'activity_severity' => 'info',
'activity_status' => 'completed',
'entity_type' => 'integration_instance',
'entity_id' => $id,
'activity_user_id' => get_current_user_id(),
));
}
return (bool) $ok;
}

public function cpis_set_saved_integration_status_cpis($id, $active)
{
$id = absint($id);
if (!$id || !($this->wpdb instanceof \wpdb)) {
return false;
}
$active = (bool) $active;
$ok = $this->wpdb->update(
$this->cpis_integrations_table_cpis(),
array(
'status' => $active ? 'active' : 'inactive',
'enabled' => $active ? 1 : 0,
),
array('id' => $id),
array('%s', '%d'),
array('%d')
);
if (false !== $ok) {
cpis_log_activity(array(
'activity_type' => 'integration',
'activity_action' => $active ? 'integration_instance_activated' : 'integration_instance_deactivated',
'activity_details' => sprintf('Integration instance #%d %s.', $id, $active ? 'activated' : 'deactivated'),
'activity_severity' => 'info',
'activity_status' => 'completed',
'entity_type' => 'integration_instance',
'entity_id' => $id,
'activity_user_id' => get_current_user_id(),
));
}
return false !== $ok;
}

private function cpis_integration_stat_columns_cpis()
{
return array(
'submissions_count' => '%d',
'processed_events_count' => '%d',
'failed_events_count' => '%d',
'last_event_at' => '%s',
'last_submission_at' => '%s',
'last_success_at' => '%s',
'last_error_at' => '%s',
'last_error' => '%s',
'health_status' => '%s',
);
}

public function cpis_increment_integration_stat_cpis($instance_id, $column, $amount = 1)
{
$instance_id = absint($instance_id);
if (!$instance_id || !($this->wpdb instanceof \wpdb)) {
return false;
}
$allowed = $this->cpis_integration_stat_columns_cpis();
$column = is_string($column) ? $column : '';
if (!isset($allowed[$column]) || $allowed[$column] !== '%d') {
cpis_log_warning('increment_integration_stat: rejected non-counter column.', array('column' => $column));
return false;
}
$amount = (int) $amount;
$table = $this->cpis_integrations_table_cpis();
try {
$ok = $this->wpdb->query($this->wpdb->prepare(
"UPDATE {$table} SET {$column} = {$column} + %d WHERE id = %d",
$amount,
$instance_id
));
} catch (\Throwable $e) {
cpis_log_error('increment_integration_stat threw.', array('column' => $column, 'error' => $e->getMessage()));
return false;
}
return false !== $ok;
}

public function cpis_touch_integration_stats_cpis($instance_id, array $fields)
{
$instance_id = absint($instance_id);
if (!$instance_id || !($this->wpdb instanceof \wpdb) || empty($fields)) {
return false;
}
$allowed = $this->cpis_integration_stat_columns_cpis();
$values = array();
$formats = array();
foreach ($fields as $col => $val) {
if (!is_string($col) || !isset($allowed[$col])) {
continue;
}
$values[$col] = is_scalar($val) ? (string) $val : '';
$formats[] = $allowed[$col];
}
if (empty($values)) {
return false;
}
$table = $this->cpis_integrations_table_cpis();
try {
$ok = $this->wpdb->update($table, $values, array('id' => $instance_id), $formats, array('%d'));
} catch (\Throwable $e) {
cpis_log_error('touch_integration_stats threw.', array('error' => $e->getMessage()));
return false;
}
return false !== $ok;
}

public function cpis_record_integration_outcome_cpis($instance_id, $stage, $error = null, $permanent = false)
{
$instance_id = absint($instance_id);
if (!$instance_id || !($this->wpdb instanceof \wpdb)) {
return false;
}
$table = $this->cpis_integrations_table_cpis();
try {
if ($this->wpdb->get_var($this->wpdb->prepare("SHOW TABLES LIKE %s", $table)) !== $table) {
return false;
}
} catch (\Throwable $e) {
cpis_log_debug('record_integration_outcome: table check threw.', array('error' => $e->getMessage()));
return false;
}

$now = current_time('mysql');

switch ($stage) {
case 'received':
$this->cpis_increment_integration_stat_cpis($instance_id, 'submissions_count', 1);
$this->cpis_touch_integration_stats_cpis($instance_id, array(
'last_event_at' => $now,
'last_submission_at' => $now,
));
break;

case 'processed':
$this->cpis_increment_integration_stat_cpis($instance_id, 'processed_events_count', 1);
$this->cpis_touch_integration_stats_cpis($instance_id, array(
'last_success_at' => $now,
'health_status' => 'healthy',
'last_error' => '',
));
break;

case 'failed':
$this->cpis_increment_integration_stat_cpis($instance_id, 'failed_events_count', 1);
$this->cpis_touch_integration_stats_cpis($instance_id, array(
'last_error_at' => $now,
'last_error' => is_string($error) ? substr($error, 0, 500) : '',
'health_status' => $permanent ? 'unhealthy' : 'degraded',
));
break;

default:
cpis_log_warning('record_integration_outcome: unknown stage.', array('stage' => $stage));
return false;
}
return true;
}

private function cpis_prepare_saved_row_cpis(array $data, $is_create)
{
$integration_key = isset($data['integration_key']) ? sanitize_key($data['integration_key']) : '';
if ($integration_key === '') {
cpis_log_warning('prepare_saved_row: missing integration_key — refused.');
return null;
}
$name = isset($data['name']) ? sanitize_text_field($data['name']) : '';
if ($name === '') {
$name = $integration_key;
}
$type = isset($data['type']) ? sanitize_key($data['type']) : 'forms';
if ($type === '') {
$type = 'forms';
}
$source_plugin = isset($data['source_plugin']) ? sanitize_text_field($data['source_plugin']) : null;
$source_form_id = isset($data['source_form_id']) ? sanitize_text_field((string) $data['source_form_id']) : null;
$source_form_title = isset($data['source_form_title']) ? sanitize_text_field($data['source_form_title']) : null;

$description = isset($data['description']) ? sanitize_textarea_field($data['description']) : null;
$source_object_type = isset($data['source_object_type']) ? sanitize_key($data['source_object_type']) : null;
$source_plugin_version = isset($data['source_plugin_version']) ? sanitize_text_field($data['source_plugin_version']) : null;
$event_types = isset($data['event_types']) && is_array($data['event_types'])
? array_values(array_filter(array_map('sanitize_key', $data['event_types'])))
: array();
$event_conditions = isset($data['event_conditions']) ? $data['event_conditions'] : array();

$field_mappings = isset($data['field_mappings']) ? $data['field_mappings'] : array();
$default_lists = $this->cpis_int_array_cpis(isset($data['default_lists']) ? $data['default_lists'] : array());
$default_tags = $this->cpis_int_array_cpis(isset($data['default_tags']) ? $data['default_tags'] : array());
$settings = isset($data['settings']) ? $data['settings'] : array();
$task_config = isset($data['task_config']) ? $data['task_config'] : array();
$task_enabled = !empty($data['task_enabled']) ? 1 : 0;

$enabled = 1;
$status = 'active';
if (isset($data['enabled'])) {
$enabled = !empty($data['enabled']) ? 1 : 0;
$status = $enabled ? 'active' : 'inactive';
} elseif (isset($data['status']) && $data['status'] === 'inactive') {
$enabled = 0;
$status = 'inactive';
}

$values = array();
$formats = array();

if ($is_create) {
$uuid = function_exists('wp_generate_uuid4') ? wp_generate_uuid4() : $this->cpis_generate_correlation_id_cpis();
$values['integration_uuid'] = $uuid;
$values['created_by'] = get_current_user_id();
$values['adapter_version'] = self::VERSION;
$values['config_version'] = 1;
$formats[] = '%s';
$formats[] = '%d';
$formats[] = '%s';
$formats[] = '%d';
}

$values['integration_key'] = $integration_key; $formats[] = '%s';
$values['name'] = $name; $formats[] = '%s';
$values['description'] = $description; $formats[] = '%s';
$values['type'] = $type; $formats[] = '%s';
$values['source_plugin'] = $source_plugin; $formats[] = '%s';
$values['source_object_type'] = $source_object_type; $formats[] = '%s';
$values['source_form_id'] = $source_form_id; $formats[] = '%s';
$values['source_form_title'] = $source_form_title; $formats[] = '%s';
$values['source_plugin_version']= $source_plugin_version; $formats[] = '%s';
$values['event_types'] = wp_json_encode($event_types); $formats[] = '%s';
$values['event_conditions'] = wp_json_encode(is_array($event_conditions) ? $event_conditions : array()); $formats[] = '%s';
$values['field_mappings'] = wp_json_encode($field_mappings); $formats[] = '%s';
$values['default_lists'] = wp_json_encode($default_lists); $formats[] = '%s';
$values['default_tags'] = wp_json_encode($default_tags); $formats[] = '%s';
$values['task_enabled'] = $task_enabled; $formats[] = '%d';
$values['task_config'] = wp_json_encode(is_array($task_config) ? $task_config : array()); $formats[] = '%s';
$values['settings'] = wp_json_encode(is_array($settings) ? $settings : array()); $formats[] = '%s';
$values['status'] = $status; $formats[] = '%s';
$values['enabled'] = $enabled; $formats[] = '%d';

return array('values' => $values, 'formats' => $formats);
}

private function cpis_decode_saved_row_cpis(array $row)
{
return array(
'id' => (int) $row['id'],
'integration_uuid' => isset($row['integration_uuid']) ? (string) $row['integration_uuid'] : '',
'integration_key' => isset($row['integration_key']) ? (string) $row['integration_key'] : '',
'name' => isset($row['name']) ? (string) $row['name'] : '',
'description' => isset($row['description']) ? (string) $row['description'] : null,
'type' => isset($row['type']) ? (string) $row['type'] : 'forms',
'source_plugin' => isset($row['source_plugin']) ? (string) $row['source_plugin'] : null,
'source_object_type' => isset($row['source_object_type']) ? (string) $row['source_object_type'] : null,
'source_form_id' => isset($row['source_form_id']) ? (string) $row['source_form_id'] : null,
'source_form_title' => isset($row['source_form_title']) ? (string) $row['source_form_title'] : null,
'source_plugin_version' => isset($row['source_plugin_version']) ? (string) $row['source_plugin_version'] : null,
'adapter_version' => isset($row['adapter_version']) ? (string) $row['adapter_version'] : null,
'config_version' => isset($row['config_version']) ? (int) $row['config_version'] : 1,
'field_mappings' => $this->cpis_decode_json_cpis(isset($row['field_mappings']) ? $row['field_mappings'] : null) ?: array(),
'event_types' => $this->cpis_decode_json_cpis(isset($row['event_types']) ? $row['event_types'] : null) ?: array(),
'event_conditions' => $this->cpis_decode_json_cpis(isset($row['event_conditions']) ? $row['event_conditions'] : null) ?: array(),
'default_lists' => $this->cpis_decode_json_cpis(isset($row['default_lists']) ? $row['default_lists'] : null) ?: array(),
'default_tags' => $this->cpis_decode_json_cpis(isset($row['default_tags']) ? $row['default_tags'] : null) ?: array(),
'task_enabled' => !empty($row['task_enabled']),
'task_config' => $this->cpis_decode_json_cpis(isset($row['task_config']) ? $row['task_config'] : null) ?: array(),
'settings' => $this->cpis_decode_json_cpis(isset($row['settings']) ? $row['settings'] : null) ?: array(),
'status' => isset($row['status']) ? (string) $row['status'] : 'active',
'enabled' => !empty($row['enabled']),
'health_status' => isset($row['health_status']) ? (string) $row['health_status'] : 'unknown',
'last_event_at' => isset($row['last_event_at']) ? (string) $row['last_event_at'] : null,
'last_submission_at' => isset($row['last_submission_at']) ? (string) $row['last_submission_at'] : null,
'last_success_at' => isset($row['last_success_at']) ? (string) $row['last_success_at'] : null,
'last_error_at' => isset($row['last_error_at']) ? (string) $row['last_error_at'] : null,
'last_error' => isset($row['last_error']) ? (string) $row['last_error'] : null,
'submissions_count' => isset($row['submissions_count']) ? (int) $row['submissions_count'] : 0,
'processed_events_count'=> isset($row['processed_events_count']) ? (int) $row['processed_events_count'] : 0,
'failed_events_count' => isset($row['failed_events_count']) ? (int) $row['failed_events_count'] : 0,
'created_by' => isset($row['created_by']) && $row['created_by'] ? (int) $row['created_by'] : null,
'created_at' => isset($row['created_at']) ? (string) $row['created_at'] : null,
'updated_at' => isset($row['updated_at']) ? (string) $row['updated_at'] : null,
);
}

private function cpis_int_array_cpis($v)
{
$out = array();
if (is_array($v)) {
foreach ($v as $item) {
$iv = is_numeric($item) ? absint($item) : 0;
if ($iv > 0) {
$out[] = $iv;
}
}
}
return array_values(array_unique($out));
}
}
}
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter