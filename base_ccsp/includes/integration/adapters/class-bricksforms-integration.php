<?php

if (!defined('ABSPATH')) {
exit;
}

if (!class_exists('CCSP_Integration_BricksForms')) {

class CCSP_Integration_BricksForms implements CCSP_Integration_Interface
{

const VERSION = '1.0.0';

const REQUIRED_VERSION = '1.7.0';

const INTEGRATION_ID = 'bricksforms';

const DISCOVERY_POST_LIMIT = 300;

private $hooks_registered = false;

private $status_cache = null;

public function get_id()
{
return self::INTEGRATION_ID;
}

public function get_name()
{
return __('Bricks Forms', 'ccsp-mailer');
}

public function get_description()
{
return __('Sync Bricks Builder form submissions as contacts in CloudCusp Mailer. Discovers every Bricks form element across your templates and maps fields per-form via the bricks/form/custom_action hook.', 'ccsp-mailer');
}

public function get_version()
{
return self::VERSION;
}

public function get_category()
{
return 'forms';
}

public function is_installed()
{
if (defined('BRICKS_VERSION')) {
return true;
}
if (class_exists('\Bricks\Database')) {
return true;
}
if (function_exists('wp_get_theme')) {
$theme = wp_get_theme();
if ($theme && ($theme->get_template() === 'bricks' || $theme->get('Name') === 'Bricks')) {
return true;
}
}
return false;
}

public function is_compatible()
{
$version = $this->get_plugin_version();
if ($version === '') {
return false;
}
return version_compare($version, self::REQUIRED_VERSION, '>=');
}

public function get_plugin_version()
{
if (defined('BRICKS_VERSION')) {
return (string) BRICKS_VERSION;
}
if (function_exists('wp_get_theme')) {
$theme = wp_get_theme();
if ($theme && ($theme->get_template() === 'bricks' || $theme->get('Name') === 'Bricks')) {
$v = $theme->get('Version');
if ($v) {
return (string) $v;
}
}
}
return '';
}

public function get_required_version()
{
return self::REQUIRED_VERSION;
}

public function register_hooks()
{
if ($this->hooks_registered) {
return;
}
if (!$this->is_installed()) {
cpis_log_warning('Bricks Forms adapter: register_hooks() called but Bricks is not active.', array());
return;
}

add_action('bricks/form/custom_action', array($this, 'cpis_on_bricks_custom_action_cpis'), 10, 1);

$this->hooks_registered = true;
cpis_log_debug('Bricks Forms adapter hooks registered.', array());
}

public function unregister_hooks()
{
if (!$this->hooks_registered) {
return;
}
remove_action('bricks/form/custom_action', array($this, 'cpis_on_bricks_custom_action_cpis'), 10);
$this->hooks_registered = false;
cpis_log_debug('Bricks Forms adapter hooks unregistered.', array());
}

public function get_supported_events()
{
return array(
'form.submitted' => array(
'label' => __('Form Submitted', 'ccsp-mailer'),
'source_hooks' => array('bricks/form/custom_action'),
),
'form.completed' => array(
'label' => __('Form Completed', 'ccsp-mailer'),
'source_hooks' => array('bricks/form/custom_action'),
),
);
}

public function get_default_field_mappings()
{

return array(
'email' => 'email',
'your_email' => 'email',
'email_field'=> 'email',
'name' => 'first_name',
'full_name' => 'first_name',
'first_name' => 'first_name',
'last_name' => 'last_name',
'phone' => 'phone',
'message' => 'notes',
'comments' => 'notes',
);
}

public function get_source_fields()
{
return array(
'email' => array('label' => __('Email', 'ccsp-mailer'), 'type' => 'email'),
'name' => array('label' => __('Name', 'ccsp-mailer'), 'type' => 'text'),
'first_name' => array('label' => __('First Name', 'ccsp-mailer'), 'type' => 'text'),
'last_name' => array('label' => __('Last Name', 'ccsp-mailer'), 'type' => 'text'),
'phone' => array('label' => __('Phone', 'ccsp-mailer'), 'type' => 'phone'),
'message' => array('label' => __('Message', 'ccsp-mailer'), 'type' => 'textarea'),
);
}

public function get_settings_schema()
{
return array(
'create_contact_on_submit' => array(
'type' => 'boolean',
'label' => __('Create contact when a form is submitted', 'ccsp-mailer'),
'default' => true,
),
'update_contact_on_submit' => array(
'type' => 'boolean',
'label' => __('Update existing contact on new submissions', 'ccsp-mailer'),
'default' => true,
),
'require_email' => array(
'type' => 'boolean',
'label' => __('Drop submissions without an email field', 'ccsp-mailer'),
'default' => true,
),
'form_ids' => array(
'type' => 'array',
'label' => __('Restrict to specific Bricks form IDs (empty = all forms)', 'ccsp-mailer'),
'default' => array(),
),
);
}

public function get_default_settings()
{
$defaults = array();
foreach ($this->get_settings_schema() as $k => $schema) {
$defaults[$k] = isset($schema['default']) ? $schema['default'] : null;
}
return $defaults;
}

public function normalize_event($event_name, $source_data)
{
if (!is_array($source_data)) {
cpis_log_debug('Bricks Forms adapter: source_data is not an array — event dropped.', array('event_name' => $event_name));
return null;
}
$form_id = isset($source_data['form_id']) ? (string) $source_data['form_id'] : '';
$form_title = isset($source_data['form_title']) ? (string) $source_data['form_title'] : '';
$fields = isset($source_data['fields']) && is_array($source_data['fields']) ? $source_data['fields'] : array();

if ($form_id === '') {
cpis_log_debug('Bricks Forms adapter: form id missing — event dropped.', array('event_name' => $event_name));
return null;
}

$settings = $this->cpis_get_settings_cpis();
if (!empty($settings['form_ids']) && is_array($settings['form_ids'])) {
if (!in_array($form_id, array_map('strval', $settings['form_ids']), true)) {
return null;
}
}

$contact = array();
$email = '';
foreach ($fields as $key => $value) {
$key = (string) $key;
if (is_array($value)) {
$value = implode(', ', array_filter(array_map('strval', $value)));
}
$value = is_string($value) ? trim($value) : (is_scalar($value) ? (string) $value : '');
$contact[$key] = $value;

if ($email === '') {
$lower = strtolower($key);
if (strpos($lower, 'email') !== false && is_email($value)) {
$email = $value;
}
}
}

if ($email === '') {
foreach ($contact as $v) {
if (is_string($v) && is_email($v)) {
$email = $v;
if (!isset($contact['email'])) {
$contact['email'] = $v;
}
break;
}
}
} elseif (!isset($contact['email'])) {
$contact['email'] = $email;
}

$require_email = isset($settings['require_email']) ? (bool) $settings['require_email'] : true;
if ($email === '' && $require_email) {
cpis_log_debug('Bricks Forms adapter: no email field — event dropped.', array(
'event_name' => $event_name,
'form_id' => $form_id,
));
return null;
}

return array(
'event_id' => $this->cpis_make_event_id_cpis($form_id, 0, $event_name),
'source' => self::INTEGRATION_ID,
'event_name' => $event_name,
'timestamp' => time(),
'contact' => $contact,
'data' => array(
'form_id' => $form_id,
'form_title' => $form_title,
),
'source_record_id' => (string) $form_id . ':' . time(),
'source_record_type'=> 'form_entry',
'metadata' => array(
'form_id' => $form_id,
'form_title'=> $form_title,
),
);
}

public function cpis_on_bricks_custom_action_cpis($form)
{
try {
if (!is_object($form)) {
return;
}
$fields = array();
if (method_exists($form, 'get_fields')) {
$got = $form->get_fields();
if (is_array($got)) {
$fields = $got;
}
}

$form_id = '';
if (isset($fields['formId'])) {
$form_id = (string) $fields['formId'];
unset($fields['formId']);
} elseif (isset($fields['form_id'])) {
$form_id = (string) $fields['form_id'];
unset($fields['form_id']);
}

if ($form_id === '') {
return;
}

$form_title = '';
if (method_exists($form, 'get_field') || method_exists($form, 'get_settings')) {

$form_title = '';
}

$source = array(
'form_id' => $form_id,
'form_title' => $form_title,
'fields' => $fields,
);
$this->cpis_dispatch_cpis('form.submitted', $source);
$this->cpis_dispatch_cpis('form.completed', $source);
} catch (\Throwable $e) {
cpis_log_error('Bricks Forms adapter callback threw (suppressed).', array('error' => $e->getMessage()));
}
}

public function get_status()
{
if ($this->status_cache !== null) {
return $this->status_cache;
}
return $this->status_cache = array(
'installed' => $this->is_installed(),
'compatible' => $this->is_compatible(),
'plugin_version' => $this->get_plugin_version(),
'adapter_version' => self::VERSION,
'hooks_registered'=> $this->hooks_registered,
);
}

public function get_icon()
{
return 'layout';
}

public function get_logo_url()
{
if (defined('CCSP_MAILER_PLUGIN_URL')) {
return CCSP_MAILER_PLUGIN_URL . 'assets/external/images/bricks.svg';
}

return '';
}

public function get_color()
{
return '#ff5e3a';
}

public function get_author()
{
return __('Bricks / Bricks Builder', 'ccsp-mailer');
}

public function get_documentation_url()
{
return 'https://academy.bricksbuilder.io/builder/elements/general/form';
}

public function get_eligibility_reason()
{
if (!$this->is_installed()) {
return __('Bricks theme is not installed or not activated.', 'ccsp-mailer');
}
if (!$this->is_compatible()) {
return sprintf(
/* translators: 1: detected version, 2: required version */
__('Bricks %1$s detected — adapter requires %2$s or higher.', 'ccsp-mailer'),
$this->get_plugin_version(),
self::REQUIRED_VERSION
);
}
return '';
}

public function supports_form_discovery()
{
return true;
}

public function get_forms()
{
if (!$this->is_installed() || !function_exists('get_posts')) {
return array();
}
try {
$posts = get_posts(array(
'numberposts' => self::DISCOVERY_POST_LIMIT,
'post_type' => 'any',
'post_status' => array('publish'),
'meta_key' => '_bricks_data',
'fields' => 'ids',
'no_found_rows'=> true,
));
} catch (\Throwable $e) {
cpis_log_error('Bricks Forms get_forms() query threw.', array('error' => $e->getMessage()));
return array();
}
if (!is_array($posts)) {
return array();
}

$out = array();
$seen = array();
foreach ($posts as $post_id) {
$data = get_post_meta($post_id, '_bricks_data', true);
if (!is_string($data) || $data === '') {
continue;
}
$decoded = json_decode($data, true);
if (!is_array($decoded)) {
continue;
}
$post_title = get_the_title($post_id);
$forms = $this->cpis_extract_bricks_forms_cpis($decoded);
foreach ($forms as $form) {
$fid = isset($form['id']) ? (string) $form['id'] : '';
if ($fid === '' || isset($seen[$fid])) {
continue;
}
$seen[$fid] = true;

$title = $post_title !== ''
? ($post_title . ' — ' . __('Bricks Form', 'ccsp-mailer'))
: sprintf(
/* translators: %s: Form ID */
__('Bricks Form #%s', 'ccsp-mailer'),
$fid
);

$out[] = array(
'id' => $fid,
'title' => $title,
'fields_count' => isset($form['fields']) && is_array($form['fields']) ? count($form['fields']) : 0,
);
}
}
return $out;
}

public function get_form_fields($form_id)
{
$form_id = (string) $form_id;
if ($form_id === '' || !function_exists('get_posts')) {
return array();
}
try {
$posts = get_posts(array(
'numberposts' => self::DISCOVERY_POST_LIMIT,
'post_type' => 'any',
'post_status' => array('publish'),
'meta_key' => '_bricks_data',
'fields' => 'ids',
'no_found_rows'=> true,
));
} catch (\Throwable $e) {
return array();
}
if (!is_array($posts)) {
return array();
}
foreach ($posts as $post_id) {
$data = get_post_meta($post_id, '_bricks_data', true);
if (!is_string($data) || $data === '') {
continue;
}
$decoded = json_decode($data, true);
if (!is_array($decoded)) {
continue;
}
$form = $this->cpis_find_bricks_form_cpis($decoded, $form_id);
if ($form !== null) {
return $this->cpis_bricks_form_fields_cpis($form);
}
}
return array();
}

private function cpis_extract_bricks_forms_cpis(array $elements)
{
$out = array();
foreach ($elements as $el) {
if (!is_array($el)) {
continue;
}
$name = isset($el['name']) ? (string) $el['name'] : '';
$el_id = isset($el['id']) ? (string) $el['id'] : '';
if ($name === 'form') {
$settings = isset($el['settings']) && is_array($el['settings']) ? $el['settings'] : array();
$fields = isset($settings['fields']) && is_array($settings['fields']) ? $settings['fields'] : array();
$out[] = array(
'id' => $el_id,
'fields' => $fields,
);
}
if (isset($el['children']) && is_array($el['children'])) {
$out = array_merge($out, $this->cpis_extract_bricks_forms_cpis($el['children']));
} elseif (isset($el['elements']) && is_array($el['elements'])) {
$out = array_merge($out, $this->cpis_extract_bricks_forms_cpis($el['elements']));
}
}
return $out;
}

private function cpis_find_bricks_form_cpis(array $elements, $form_id)
{
foreach ($elements as $el) {
if (!is_array($el)) {
continue;
}
$name = isset($el['name']) ? (string) $el['name'] : '';
$el_id = isset($el['id']) ? (string) $el['id'] : '';
if ($el_id === $form_id && $name === 'form') {
return $el;
}
if (isset($el['children']) && is_array($el['children'])) {
$found = $this->cpis_find_bricks_form_cpis($el['children'], $form_id);
if ($found !== null) {
return $found;
}
} elseif (isset($el['elements']) && is_array($el['elements'])) {
$found = $this->cpis_find_bricks_form_cpis($el['elements'], $form_id);
if ($found !== null) {
return $found;
}
}
}
return null;
}

private function cpis_bricks_form_fields_cpis(array $widget)
{
$settings = isset($widget['settings']) && is_array($widget['settings']) ? $widget['settings'] : array();
$form_fields = isset($settings['fields']) && is_array($settings['fields']) ? $settings['fields'] : array();
$out = array();
foreach ($form_fields as $f) {
if (!is_array($f)) {
continue;
}
$id = '';
foreach (array('id', 'key', 'field_id', 'name') as $ik) {
if (!empty($f[$ik])) {
$id = (string) $f[$ik];
break;
}
}
if ($id === '') {
continue;
}
$label = '';
foreach (array('label', 'fieldLabel', 'placeholder', 'name') as $lk) {
if (!empty($f[$lk])) {
$label = (string) $f[$lk];
break;
}
}
if ($label === '') {
$label = $id;
}
$type = '';
foreach (array('fieldType', 'type', 'inputType') as $tk) {
if (!empty($f[$tk])) {
$type = (string) $f[$tk];
break;
}
}
if ($type === '') {
$type = 'text';
}
if (in_array($type, array('html', 'heading', 'divider', 'button', 'submit', 'captcha', 'recaptcha', 'page-break'), true)) {
continue;
}
$out[] = array(
'id' => $id,
'label' => $label,
'type' => $type,
'required' => !empty($f['required']) || !empty($f['isRequired']),
);
}
return $out;
}

private function cpis_make_event_id_cpis($form_id, $entry_id, $event_name)
{
$rec = $entry_id > 0 ? 's' . (int) $entry_id : 'f' . (string) $form_id . ':' . time();
return self::INTEGRATION_ID . ':' . $event_name . ':' . $rec . ':' . substr(md5(self::INTEGRATION_ID . '|' . $event_name . '|' . $rec), 0, 8);
}

private function cpis_dispatch_cpis($event_name, $source)
{
try {
if (!$this->cpis_event_enabled_cpis($event_name)) {
return;
}
$event = $this->normalize_event($event_name, $source);
if ($event === null) {
return;
}
if (class_exists('CCSP_Integration_Processor')) {
CCSP_Integration_Processor::instance()->receive($event);
}
} catch (\Throwable $e) {
cpis_log_error('Bricks Forms adapter dispatch threw (suppressed).', array(
'event_name' => $event_name,
'error' => $e->getMessage(),
));
}
}

private function cpis_event_enabled_cpis($event_name)
{
if (!class_exists('CCSP_Integration_Manager')) {
return true;
}
$config = CCSP_Integration_Manager::instance()->get_config(self::INTEGRATION_ID);
if (!isset($config['events'][$event_name])) {
return true;
}
return (bool) $config['events'][$event_name];
}

private function cpis_get_settings_cpis()
{
if (!class_exists('CCSP_Integration_Manager')) {
return $this->get_default_settings();
}
$config = CCSP_Integration_Manager::instance()->get_config(self::INTEGRATION_ID);
return isset($config['settings']) ? $config['settings'] : $this->get_default_settings();
}
}
}