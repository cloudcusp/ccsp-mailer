<?php

if (!defined('ABSPATH')) {
exit;
}

if (!class_exists('CCSP_Integration_Loader')) {

class CCSP_Integration_Loader
{

const VERSION = '1.0.0';

const ACTIVITY_SOURCE = 'ccsp_integration_loader';

const ACTIVITY_ACTOR = 'ccsp_integration_loader';

const ACTIVITY_ENTITY_TYPE = 'integration_loader';

const BUILTIN_ADAPTERS = array(

'woocommerce' => 'CCSP_Integration_WooCommerce',
'fluentcart' => 'CCSP_Integration_FluentCart',

'wpforms' => 'CCSP_Integration_WPForms',
'fluentforms' => 'CCSP_Integration_FluentForms',
'gravityforms' => 'CCSP_Integration_GravityForms',
'contactform7' => 'CCSP_Integration_ContactForm7',

'sureforms' => 'CCSP_Integration_SureForms',

'bitforms' => 'CCSP_Integration_BitForms',
'metform' => 'CCSP_Integration_MetForm',
'quillforms' => 'CCSP_Integration_QuillForms',
'forminator' => 'CCSP_Integration_Forminator',
'formidable' => 'CCSP_Integration_Formidable',
);

private $base_dir;

private $base_url;

private $initialized = false;

private $core_loaded = false;

private $adapters_loaded = false;

private static $instance = null;

private function __construct()
{
$this->base_dir = untrailingslashit(dirname(__FILE__));

if (function_exists('plugin_dir_url')) {

if (defined('CCSP_MAILER_PLUGIN_FILE') && file_exists(CCSP_MAILER_PLUGIN_FILE)) {
$plugin_url = untrailingslashit(plugin_dir_url(CCSP_MAILER_PLUGIN_FILE));
$includes = defined('CCSP_MAILER_INCLUDES_DIR')
? untrailingslashit(CCSP_MAILER_INCLUDES_DIR)
: '';
if ($includes !== '' && strpos($this->base_dir, $includes) === 0) {
$rel = ltrim(substr($this->base_dir, strlen($includes)), DIRECTORY_SEPARATOR);
$this->base_url = $plugin_url . '/includes/' . str_replace(DIRECTORY_SEPARATOR, '/', $rel);
} else {
$this->base_url = $plugin_url . '/includes/integration';
}
} else {
$this->base_url = '';
}
} else {
$this->base_url = '';
}
}

public static function instance()
{
if (null === self::$instance) {
self::$instance = new self();
}
return self::$instance;
}

public function init()
{
if ($this->initialized) {
cpis_log_debug('CCSP_Integration_Loader::init() called again — skipping (already initialized).');
return;
}
$this->initialized = true;

$this->cpis_load_core_cpis();

$this->cpis_load_adapters_cpis();

add_action(
'init',
array($this, 'cpis_register_integrations_cpis'),
20
);

add_action(
'rest_api_init',
array($this, 'cpis_register_rest_routes_cpis'),
10
);

}

public function cpis_register_rest_routes_cpis()
{

$this->cpis_load_core_cpis();
$this->cpis_load_adapters_cpis();

if (class_exists('CCSP_Integration_REST_Routes')) {
CCSP_Integration_REST_Routes::instance()->register_routes();
}
}

public function cpis_register_integrations_cpis()
{
if (!class_exists('CCSP_Integration_Manager')) {
cpis_log_error('CCSP_Integration_Manager not loaded — cannot register integrations.');
return;
}

$manager = CCSP_Integration_Manager::instance();

foreach (self::BUILTIN_ADAPTERS as $id => $class_name) {
if (!class_exists($class_name)) {
cpis_log_warning('Built-in adapter class missing — skipping.', array(
'id' => $id,
'class' => $class_name,
));
continue;
}
try {
$adapter = new $class_name();
$manager->register($adapter);
} catch (\Throwable $e) {
cpis_log_error('Failed to instantiate built-in adapter.', array(
'id' => $id,
'class' => $class_name,
'error' => $e->getMessage(),
));
cpis_log_activity(array(
'activity_type' => 'integration',
'activity_action' => 'integration_register_failed',
'activity_details' => sprintf('Failed to register adapter "%s": %s', $id, $e->getMessage()),
'activity_severity' => 'error',
'activity_status' => 'failed',
'entity_type' => 'integration',
'entity_id' => $id,
'activity_metadata' => wp_json_encode(array(
'class' => $class_name,
'error' => $e->getMessage(),
)),
'exception_class' => get_class($e),
));
}
}

$external = array();
if (function_exists('apply_filters')) {
$external = apply_filters('ccspmailer_register_integrations', $external);
}
if (!is_array($external)) {
$external = array();
}

foreach ($external as $entry) {
$adapter = $this->cpis_normalize_external_entry_cpis($entry);
if ($adapter === null) {
continue;
}
try {
$registered = $manager->register($adapter);
if ($registered) {
cpis_log_success('Third-party integration registered.', array(
'id' => $adapter->get_id(),
'class' => get_class($adapter),
));
}
} catch (\Throwable $e) {
cpis_log_error('Third-party integration registration threw.', array(
'error' => $e->getMessage(),
));
}
}

$manager->cpis_activate_enabled_cpis();

cpis_log_debug('Integration registration complete.', array(
'registered' => array_keys($manager->get_all()),
'external' => count($external),
));
}

public function get_base_dir()
{
return $this->base_dir;
}

public function get_adapters_dir()
{
return $this->base_dir . '/adapters';
}

public function get_base_url()
{
return $this->base_url;
}

private function cpis_load_core_cpis()
{
if ($this->core_loaded) {
return;
}
$files = array(
'class-integration-interface.php',
'class-integration-manager.php',
'class-integration-processor.php',
'class-integration-registry.php',
);
foreach ($files as $f) {
$path = $this->base_dir . '/' . $f;
if (file_exists($path)) {
require_once $path;
} else {
cpis_log_error('Core integration file missing.', array('file' => $path));
}
}
$this->core_loaded = true;
cpis_log_debug('Core integration classes loaded.', array('files' => $files));
}

private function cpis_load_adapters_cpis()
{
if ($this->adapters_loaded) {
return;
}
$dir = $this->get_adapters_dir();
if (!is_dir($dir)) {
cpis_log_warning('Adapters directory not found.', array('dir' => $dir));
$this->adapters_loaded = true;
return;
}

$found = (array) glob($dir . '/class-*-integration.php');
$loaded = array();
foreach ($found as $path) {
if (is_readable($path)) {
require_once $path;
$loaded[] = basename($path);
}
}
$this->adapters_loaded = true;
cpis_log_debug('Adapter files discovered and loaded.', array('count' => count($loaded), 'files' => $loaded));
}

private function cpis_normalize_external_entry_cpis($entry)
{

if (is_object($entry) && $entry instanceof CCSP_Integration_Interface) {
return $entry;
}

$class_name = '';
if (is_array($entry) && !empty($entry['class']) && is_string($entry['class'])) {
$class_name = $entry['class'];
} elseif (is_string($entry)) {
$class_name = $entry;
}

if ($class_name === '' || !class_exists($class_name)) {
cpis_log_warning('Third-party integration entry skipped — class not found or invalid.', array(
'entry' => is_scalar($entry) ? $entry : '(array)',
));
return null;
}

try {
$adapter = new $class_name();
} catch (\Throwable $e) {
cpis_log_error('Third-party adapter instantiation failed.', array(
'class' => $class_name,
'error' => $e->getMessage(),
));
return null;
}

if (!($adapter instanceof CCSP_Integration_Interface)) {
cpis_log_warning('Third-party adapter does not implement CCSP_Integration_Interface — skipped.', array(
'class' => $class_name,
));
return null;
}
return $adapter;
}
}
}

if (!class_exists('CCSP_Integration_REST_Routes')) {

class CCSP_Integration_REST_Routes
{

const NAMESPACE = 'ccspmailer/v1';

private static $instance = null;

private static $registered = false;

private function __construct() {}

public static function instance()
{
if (null === self::$instance) {
self::$instance = new self();
}
return self::$instance;
}

public function init()
{
$this->register_routes();
}

public function register_routes()
{
if (self::$registered) {
return;
}
if (apply_filters('ccspmailer_disable_integration_rest_routes', false)) {
return;
}

$ns = self::NAMESPACE;
$id_re = '(?P<id>[a-z0-9_-]+)';
$fid_re = '(?P<form_id>[0-9A-Za-z_-]+)';
$rec_re = '(?P<record_id>[0-9]+)';

register_rest_route($ns, '/integrations/saved', array(
array(
'methods' => 'GET',
'callback' => array($this, 'cpis_route_get_saved_cpis'),

'permission_callback' => array($this, 'cpis_can_view_cpis'),
),
array(
'methods' => 'POST',
'callback' => array($this, 'cpis_route_create_saved_cpis'),
'permission_callback' => array($this, 'cpis_can_manage_cpis'),
),
));
register_rest_route($ns, '/integrations/saved/' . $rec_re, array(
array(
'methods' => 'GET',
'callback' => array($this, 'cpis_route_get_one_saved_cpis'),
'permission_callback' => array($this, 'cpis_can_view_cpis'),
),
array(
'methods' => 'PUT',
'callback' => array($this, 'cpis_route_update_saved_cpis'),
'permission_callback' => array($this, 'cpis_can_manage_cpis'),
),
array(
'methods' => 'DELETE',
'callback' => array($this, 'cpis_route_delete_saved_cpis'),
'permission_callback' => array($this, 'cpis_can_manage_cpis'),
),
));
register_rest_route($ns, '/integrations/saved/' . $rec_re . '/activate', array(
'methods' => 'POST',
'callback' => array($this, 'cpis_route_activate_saved_cpis'),
'permission_callback' => array($this, 'cpis_can_manage_cpis'),
));
register_rest_route($ns, '/integrations/saved/' . $rec_re . '/deactivate', array(
'methods' => 'POST',
'callback' => array($this, 'cpis_route_deactivate_saved_cpis'),
'permission_callback' => array($this, 'cpis_can_manage_cpis'),
));

register_rest_route($ns, '/lists', array(
'methods' => 'GET',
'callback' => array($this, 'cpis_route_get_lists_cpis'),
'permission_callback' => array($this, 'cpis_can_view_cpis'),
));
register_rest_route($ns, '/tags', array(
'methods' => 'GET',
'callback' => array($this, 'cpis_route_get_tags_cpis'),
'permission_callback' => array($this, 'cpis_can_view_cpis'),
));
register_rest_route($ns, '/task-assignees', array(
'methods' => 'GET',
'callback' => array($this, 'cpis_route_get_task_assignees_cpis'),

'permission_callback' => array($this, 'cpis_can_view_task_assignees_cpis'),
));
register_rest_route($ns, '/task-labels', array(
'methods' => 'GET',
'callback' => array($this, 'cpis_route_get_task_labels_cpis'),
'permission_callback' => array($this, 'cpis_can_view_cpis'),
));
register_rest_route($ns, '/subscriber-fields', array(
'methods' => 'GET',
'callback' => array($this, 'cpis_route_get_subscriber_fields_cpis'),
'permission_callback' => array($this, 'cpis_can_view_cpis'),
));

register_rest_route($ns, '/integrations/picker', array(
'methods' => 'GET',
'callback' => array($this, 'cpis_route_get_picker_cpis'),
'permission_callback' => array($this, 'cpis_can_view_cpis'),
));
register_rest_route($ns, '/integrations/catalog', array(
'methods' => 'GET',
'callback' => array($this, 'cpis_route_get_catalog_cpis'),
'permission_callback' => array($this, 'cpis_can_view_cpis'),
));
register_rest_route($ns, '/integrations/categories', array(
'methods' => 'GET',
'callback' => array($this, 'cpis_route_get_categories_cpis'),
'permission_callback' => array($this, 'cpis_can_view_cpis'),
));
register_rest_route($ns, '/integrations/category/(?P<slug>[a-z0-9_-]+)', array(
'methods' => 'GET',
'callback' => array($this, 'cpis_route_get_by_category_cpis'),
'permission_callback' => array($this, 'cpis_can_view_cpis'),
));
register_rest_route($ns, '/integrations/form-types', array(
'methods' => 'GET',
'callback' => array($this, 'cpis_route_get_form_types_cpis'),
'permission_callback' => array($this, 'cpis_can_view_cpis'),
));
register_rest_route($ns, '/integrations/search', array(
'methods' => 'GET',
'callback' => array($this, 'cpis_route_search_cpis'),
'permission_callback' => array($this, 'cpis_can_view_cpis'),
));
register_rest_route($ns, '/integrations/' . $id_re . '/card', array(
'methods' => 'GET',
'callback' => array($this, 'cpis_route_get_card_cpis'),
'permission_callback' => array($this, 'cpis_can_view_cpis'),
));
register_rest_route($ns, '/integrations/' . $id_re . '/logo', array(
'methods' => 'GET',
'callback' => array($this, 'cpis_route_get_logo_cpis'),
'permission_callback' => array($this, 'cpis_can_view_cpis'),
));
register_rest_route($ns, '/integrations/' . $id_re . '/forms', array(
'methods' => 'GET',
'callback' => array($this, 'cpis_route_get_forms_cpis'),
'permission_callback' => array($this, 'cpis_can_view_cpis'),
));
register_rest_route($ns, '/integrations/' . $id_re . '/forms/' . $fid_re . '/fields', array(
'methods' => 'GET',
'callback' => array($this, 'cpis_route_get_form_fields_cpis'),
'permission_callback' => array($this, 'cpis_can_view_cpis'),
));
register_rest_route($ns, '/integrations', array(
'methods' => 'GET',
'callback' => array($this, 'cpis_route_get_list_cpis'),
'permission_callback' => array($this, 'cpis_can_view_cpis'),
));
register_rest_route($ns, '/integrations/' . $id_re, array(
'methods' => 'GET',
'callback' => array($this, 'cpis_route_get_detail_cpis'),
'permission_callback' => array($this, 'cpis_can_view_cpis'),
));

register_rest_route($ns, '/integrations/' . $id_re . '/enable', array(
'methods' => 'POST',
'callback' => array($this, 'cpis_route_enable_cpis'),
'permission_callback' => array($this, 'cpis_can_manage_cpis'),
));
register_rest_route($ns, '/integrations/' . $id_re . '/disable', array(
'methods' => 'POST',
'callback' => array($this, 'cpis_route_disable_cpis'),
'permission_callback' => array($this, 'cpis_can_manage_cpis'),
));
register_rest_route($ns, '/integrations/' . $id_re . '/reconnect', array(
'methods' => 'POST',
'callback' => array($this, 'cpis_route_reconnect_cpis'),
'permission_callback' => array($this, 'cpis_can_manage_cpis'),
));
register_rest_route($ns, '/integrations/' . $id_re . '/config', array(
'methods' => 'PUT',
'callback' => array($this, 'cpis_route_save_config_cpis'),
'permission_callback' => array($this, 'cpis_can_manage_cpis'),
));

self::$registered = true;

if (function_exists('cpis_log_debug')) {
cpis_log_debug('Integration REST routes registered.', array('namespace' => $ns));
}
}

public function cpis_can_view_cpis()
{
$cap = apply_filters('ccspmailer_integration_view_cap', 'ccspmailer_view_integrations');
if ($cap && current_user_can($cap)) {
return true;
}
return current_user_can('manage_options');
}

public function cpis_can_manage_cpis()
{
$cap = apply_filters('ccspmailer_integration_manage_cap', 'ccspmailer_manage_integrations');
if ($cap && current_user_can($cap)) {
return true;
}
return current_user_can('manage_options');
}

public function cpis_can_view_task_assignees_cpis()
{
return current_user_can('list_users')
&& $this->cpis_can_view_cpis();
}

public function cpis_route_get_picker_cpis(\WP_REST_Request $req)
{
return rest_ensure_response(
$this->cpis_manager_cpis()->cpis_get_subscription_form_picker_payload_cpis()
);
}

public function cpis_route_get_catalog_cpis(\WP_REST_Request $req)
{
return rest_ensure_response(
array_values($this->cpis_manager_cpis()->cpis_get_catalog_payload_cpis())
);
}

public function cpis_route_get_categories_cpis(\WP_REST_Request $req)
{
return rest_ensure_response(
$this->cpis_manager_cpis()->cpis_get_categories_payload_cpis()
);
}

public function cpis_route_get_by_category_cpis(\WP_REST_Request $req)
{
$slug = (string) $req->get_param('slug');
return rest_ensure_response(
array_values($this->cpis_manager_cpis()->cpis_get_by_category_payload_cpis($slug))
);
}

public function cpis_route_get_form_types_cpis(\WP_REST_Request $req)
{
return rest_ensure_response(
array_values($this->cpis_manager_cpis()->cpis_get_form_integrations_payload_cpis())
);
}

public function cpis_route_search_cpis(\WP_REST_Request $req)
{
$q = (string) $req->get_param('q');
return rest_ensure_response(
$this->cpis_manager_cpis()->cpis_search_payload_cpis($q)
);
}

public function cpis_route_get_card_cpis(\WP_REST_Request $req)
{
$id = (string) $req->get_param('id');
$card = $this->cpis_manager_cpis()->cpis_get_card_payload_cpis($id);
if ($card === null) {
return new \WP_Error('ccsp_integration_not_found', 'Integration not found.', array('status' => 404));
}
return rest_ensure_response($card);
}

public function cpis_route_get_logo_cpis(\WP_REST_Request $req)
{
$id = (string) $req->get_param('id');
return rest_ensure_response(array(
'id' => $id,
'logo' => $this->cpis_manager_cpis()->cpis_get_logo_payload_cpis($id),
));
}

public function cpis_route_get_forms_cpis(\WP_REST_Request $req)
{
$id = (string) $req->get_param('id');
return rest_ensure_response(
$this->cpis_manager_cpis()->cpis_get_forms_payload_cpis($id)
);
}

public function cpis_route_get_form_fields_cpis(\WP_REST_Request $req)
{
$id = (string) $req->get_param('id');
$form_id = $req->get_param('form_id');
return rest_ensure_response(
$this->cpis_manager_cpis()->cpis_get_form_fields_payload_cpis($id, $form_id)
);
}

public function cpis_route_get_list_cpis(\WP_REST_Request $req)
{
return rest_ensure_response(
array_values($this->cpis_manager_cpis()->cpis_get_list_payload_cpis())
);
}

public function cpis_route_get_detail_cpis(\WP_REST_Request $req)
{
$id = (string) $req->get_param('id');
return rest_ensure_response(
$this->cpis_manager_cpis()->cpis_get_detail_payload_cpis($id)
);
}

public function cpis_route_enable_cpis(\WP_REST_Request $req)
{
$id = (string) $req->get_param('id');
$ok = $this->cpis_manager_cpis()->enable($id);
return rest_ensure_response(array('id' => $id, 'enabled' => (bool) $ok));
}

public function cpis_route_disable_cpis(\WP_REST_Request $req)
{
$id = (string) $req->get_param('id');
$ok = $this->cpis_manager_cpis()->disable($id);
return rest_ensure_response(array('id' => $id, 'enabled' => !$ok));
}

public function cpis_route_reconnect_cpis(\WP_REST_Request $req)
{
$id = (string) $req->get_param('id');
$ok = $this->cpis_manager_cpis()->reconnect($id);
return rest_ensure_response(array('id' => $id, 'reconnected' => (bool) $ok));
}

public function cpis_route_save_config_cpis(\WP_REST_Request $req)
{
$id = (string) $req->get_param('id');
$body = $req->get_json_params();
if (!is_array($body)) {
$body = array();
}
$ok = $this->cpis_manager_cpis()->save_config($id, $body);
if (!$ok) {
return new \WP_Error('ccsp_integration_save_failed', 'Could not save integration config.', array('status' => 500));
}
return rest_ensure_response(array(
'id' => $id,
'saved' => true,
'config' => $this->cpis_manager_cpis()->get_config($id),
));
}

public function cpis_route_get_saved_cpis(\WP_REST_Request $req)
{
return rest_ensure_response(
$this->cpis_manager_cpis()->cpis_get_saved_integrations_cpis()
);
}

public function cpis_route_get_one_saved_cpis(\WP_REST_Request $req)
{
$id = (int) $req->get_param('record_id');
$row = $this->cpis_manager_cpis()->cpis_get_saved_integration_cpis($id);
if (!$row) {
return new \WP_Error('ccsp_integration_not_found', 'Integration instance not found.', array('status' => 404));
}
return rest_ensure_response($row);
}

public function cpis_route_create_saved_cpis(\WP_REST_Request $req)
{
$body = $req->get_json_params();
if (!is_array($body)) {
$body = array();
}
$id = $this->cpis_manager_cpis()->cpis_create_saved_integration_cpis($body);
if (!$id) {
return new \WP_Error('ccsp_integration_create_failed', 'Could not create integration instance.', array('status' => 500));
}
return rest_ensure_response($this->cpis_manager_cpis()->cpis_get_saved_integration_cpis($id));
}

public function cpis_route_update_saved_cpis(\WP_REST_Request $req)
{
$id = (int) $req->get_param('record_id');
$body = $req->get_json_params();
if (!is_array($body)) {
$body = array();
}
$ok = $this->cpis_manager_cpis()->cpis_update_saved_integration_cpis($id, $body);
if (!$ok) {
return new \WP_Error('ccsp_integration_update_failed', 'Could not update integration instance.', array('status' => 500));
}
return rest_ensure_response($this->cpis_manager_cpis()->cpis_get_saved_integration_cpis($id));
}

public function cpis_route_delete_saved_cpis(\WP_REST_Request $req)
{
$id = (int) $req->get_param('record_id');
$ok = $this->cpis_manager_cpis()->cpis_delete_saved_integration_cpis($id);
return rest_ensure_response(array('id' => $id, 'deleted' => (bool) $ok));
}

public function cpis_route_activate_saved_cpis(\WP_REST_Request $req)
{
$id = (int) $req->get_param('record_id');
$ok = $this->cpis_manager_cpis()->cpis_set_saved_integration_status_cpis($id, true);
return rest_ensure_response(array('id' => $id, 'active' => (bool) $ok, 'ok' => (bool) $ok));
}

public function cpis_route_deactivate_saved_cpis(\WP_REST_Request $req)
{
$id = (int) $req->get_param('record_id');
$ok = $this->cpis_manager_cpis()->cpis_set_saved_integration_status_cpis($id, false);
return rest_ensure_response(array('id' => $id, 'active' => !$ok, 'ok' => (bool) $ok));
}

public function cpis_route_get_lists_cpis(\WP_REST_Request $req)
{
return rest_ensure_response(
$this->cpis_manager_cpis()->cpis_get_lists_options_cpis()
);
}

public function cpis_route_get_tags_cpis(\WP_REST_Request $req)
{
return rest_ensure_response(
$this->cpis_manager_cpis()->cpis_get_tags_options_cpis()
);
}

public function cpis_route_get_task_assignees_cpis(\WP_REST_Request $req)
{
return rest_ensure_response(
$this->cpis_manager_cpis()->cpis_get_task_assignees_cpis()
);
}

public function cpis_route_get_task_labels_cpis(\WP_REST_Request $req)
{
return rest_ensure_response(
$this->cpis_manager_cpis()->cpis_get_task_labels_options_cpis()
);
}

public function cpis_route_get_subscriber_fields_cpis(\WP_REST_Request $req)
{
return rest_ensure_response(
$this->cpis_manager_cpis()->cpis_get_subscriber_fields_options_cpis()
);
}

private function cpis_manager_cpis()
{
return CCSP_Integration_Manager::instance();
}
}
}

if (function_exists('add_action') && !function_exists('ccsp_integration_register_rest_routes_cpis')) {
function ccsp_integration_register_rest_routes_cpis()
{
if (apply_filters('ccspmailer_disable_integration_rest_routes', false)) {
return;
}
if (class_exists('CCSP_Integration_REST_Routes')) {
CCSP_Integration_REST_Routes::instance()->register_routes();
}
}

add_action(
'rest_api_init',
'ccsp_integration_register_rest_routes_cpis'
);
}