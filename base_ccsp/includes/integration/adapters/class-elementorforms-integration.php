<?php

if (!defined('ABSPATH')) {
exit;
}

if (!class_exists('CCSP_Integration_ElementorForms')) {

class CCSP_Integration_ElementorForms implements CCSP_Integration_Interface
{

const VERSION = '1.0.0';

const REQUIRED_VERSION = '3.5.0';

const INTEGRATION_ID = 'elementorforms';

const DISCOVERY_POST_LIMIT = 300;

private $hooks_registered = false;

private $status_cache = null;

public function get_id()
{
return self::INTEGRATION_ID;
}

public function get_name()
{
return __('Elementor Pro Forms', 'ccsp-mailer');
}

public function get_description()
{
return __('Sync Elementor Pro form submissions as contacts in CloudCusp Mailer. Auto-discovers every form widget across your Elementor documents with per-form field mapping.', 'ccsp-mailer');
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
if (defined('ELEMENTOR_PRO_VERSION')) {
return true;
}
if (class_exists('\ElementorPro\Plugin')) {
return true;
}
if (function_exists('is_plugin_active') && is_plugin_active('elementor-pro/elementor-pro.php')) {
return true;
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
if (defined('ELEMENTOR_PRO_VERSION')) {
return (string) ELEMENTOR_PRO_VERSION;
}
if (!function_exists('get_plugins')) {
return '';
}
$plugins = get_plugins();
if (isset($plugins['elementor-pro/elementor-pro.php']['Version'])) {
return (string) $plugins['elementor-pro/elementor-pro.php']['Version'];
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
cpis_log_warning('Elementor Pro Forms adapter: register_hooks() called but Elementor Pro is not active.', array());
return;
}

add_action('elementor_pro/forms/new_record', array($this, 'cpis_on_elementor_new_record_cpis'), 20, 2);

$this->hooks_registered = true;
cpis_log_debug('Elementor Pro Forms adapter hooks registered.', array());
}

public function unregister_hooks()
{
if (!$this->hooks_registered) {
return;
}
remove_action('elementor_pro/forms/new_record', array($this, 'cpis_on_elementor_new_record_cpis'), 20);
$this->hooks_registered = false;
cpis_log_debug('Elementor Pro Forms adapter hooks unregistered.', array());
}

public function get_supported_events()
{
return array(
'form.submitted' => array(
'label' => __('Form Submitted', 'ccsp-mailer'),
'source_hooks' => array('elementor_pro/forms/new_record'),
),
'form.completed' => array(
'label' => __('Form Completed', 'ccsp-mailer'),
'source_hooks' => array('elementor_pro/forms/new_record'),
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
'label' => __('Restrict to specific form widget IDs (empty = all forms)', 'ccsp-mailer'),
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
cpis_log_debug('Elementor Pro Forms adapter: source_data is not an array — event dropped.', array('event_name' => $event_name));
return null;
}
$form_id = isset($source_data['form_id']) ? (string) $source_data['form_id'] : '';
$form_title = isset($source_data['form_title']) ? (string) $source_data['form_title'] : '';
$fields = isset($source_data['fields']) && is_array($source_data['fields']) ? $source_data['fields'] : array();
$entry_id = isset($source_data['entry_id']) ? (int) $source_data['entry_id'] : 0;

if ($form_id === '') {
cpis_log_debug('Elementor Pro Forms adapter: form id missing — event dropped.', array('event_name' => $event_name));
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
foreach ($fields as $key => $field) {
$value = '';
$field_id = '';
$field_type = '';
if (is_array($field)) {
$value = isset($field['value']) ? $field['value'] : (isset($field['id']) ? '' : '');
$field_id = isset($field['id']) ? (string) $field['id'] : (string) $key;
$field_type = isset($field['type']) ? (string) $field['type'] : '';
} elseif (is_object($field)) {
$value = isset($field->value) ? $field->value : '';
$field_id = isset($field->id) ? (string) $field->id : (string) $key;
$field_type = isset($field->type) ? (string) $field->type : '';
} else {

$value = $field;
$field_id = (string) $key;
}
if (is_array($value)) {
$value = implode(', ', array_filter(array_map('strval', $value)));
}
$value = is_string($value) ? trim($value) : (is_scalar($value) ? (string) $value : '');
if ($field_id === '') {
$field_id = (string) $key;
}
$contact[$field_id] = $value;

if ($email === '') {
$lower_key = strtolower($field_id);
if ($field_type === 'email' || (strpos($lower_key, 'email') !== false)) {
if (is_email($value)) {
$email = $value;
}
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
cpis_log_debug('Elementor Pro Forms adapter: no email field — event dropped.', array(
'event_name' => $event_name,
'form_id' => $form_id,
));
return null;
}

return array(
'event_id' => $this->cpis_make_event_id_cpis($form_id, $entry_id, $event_name),
'source' => self::INTEGRATION_ID,
'event_name' => $event_name,
'timestamp' => time(),
'contact' => $contact,
'data' => array(
'form_id' => $form_id,
'form_title' => $form_title,
'entry_id' => $entry_id,
),
'source_record_id' => $entry_id > 0 ? (string) $entry_id : (string) $form_id . ':' . time(),
'source_record_type'=> 'form_entry',
'metadata' => array(
'form_id' => $form_id,
'form_title'=> $form_title,
),
);
}

public function cpis_on_elementor_new_record_cpis($record, $handler = null)
{
try {
if (!is_object($record)) {
return;
}

$form_id = '';
$form_title = '';
if (method_exists($record, 'get_form_settings')) {
$settings = $record->get_form_settings();
if (is_array($settings)) {
$form_id = isset($settings['id']) ? (string) $settings['id'] : '';
$form_title = isset($settings['form_name']) ? (string) $settings['form_name'] : '';
}
if ($form_id === '') {
$form_id = (string) $record->get_form_settings('id');
}
}
if ($form_id === '') {
return;
}

$fields = array();
if (method_exists($record, 'get')) {
$got = $record->get('fields');
if (is_array($got)) {
$fields = $got;
}
}

$source = array(
'form_id' => $form_id,
'form_title' => $form_title,
'fields' => $fields,
'entry_id' => 0,
);
$this->cpis_dispatch_cpis('form.submitted', $source);
$this->cpis_dispatch_cpis('form.completed', $source);
} catch (\Throwable $e) {
cpis_log_error('Elementor Pro Forms adapter callback threw (suppressed).', array('error' => $e->getMessage()));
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
return 'editor';
}

public function get_logo_url()
{
if (defined('CCSP_MAILER_PLUGIN_URL')) {
return CCSP_MAILER_PLUGIN_URL . 'assets/external/images/elementor.png';
}

return '';
}

public function get_color()
{
return '#92003b';
}

public function get_author()
{
return __('Elementor / Elementor Pro', 'ccsp-mailer');
}

public function get_documentation_url()
{
return 'https://developers.elementor.com/docs/hooks/forms/';
}

public function get_eligibility_reason()
{
if (!$this->is_installed()) {
return __('Elementor Pro is not installed or not activated (the Form widget is a Pro feature).', 'ccsp-mailer');
}
if (!$this->is_compatible()) {
return sprintf(
/* translators: 1: detected version, 2: required version */
__('Elementor Pro %1$s detected — adapter requires %2$s or higher.', 'ccsp-mailer'),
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
'meta_key' => '_elementor_data',
'fields' => 'ids',
'no_found_rows'=> true,
));
} catch (\Throwable $e) {
cpis_log_error('Elementor Pro Forms get_forms() query threw.', array('error' => $e->getMessage()));
return array();
}
if (!is_array($posts)) {
return array();
}

$out = array();
$seen = array();
foreach ($posts as $post_id) {
$data = get_post_meta($post_id, '_elementor_data', true);
if (!is_string($data) || $data === '') {
continue;
}
$decoded = json_decode($data, true);
if (!is_array($decoded)) {
continue;
}
$post_title = get_the_title($post_id);
$forms = $this->cpis_extract_form_widgets_cpis($decoded);
foreach ($forms as $form) {
$fid = isset($form['id']) ? (string) $form['id'] : '';
if ($fid === '' || isset($seen[$fid])) {
continue;
}
$seen[$fid] = true;
$form_name = isset($form['form_name']) && $form['form_name'] !== ''
? $form['form_name']
: __('Elementor Form', 'ccsp-mailer');
$title = $post_title !== '' ? ($post_title . ' — ' . $form_name) : $form_name;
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
'meta_key' => '_elementor_data',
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
$data = get_post_meta($post_id, '_elementor_data', true);
if (!is_string($data) || $data === '') {
continue;
}
$decoded = json_decode($data, true);
if (!is_array($decoded)) {
continue;
}
$form = $this->cpis_find_form_widget_cpis($decoded, $form_id);
if ($form !== null) {
return $this->cpis_form_widget_fields_cpis($form);
}
}
return array();
}

private function cpis_extract_form_widgets_cpis(array $elements)
{
$out = array();
foreach ($elements as $el) {
if (!is_array($el)) {
continue;
}
$widget_type = isset($el['widgetType']) ? (string) $el['widgetType'] : '';
$el_id = isset($el['id']) ? (string) $el['id'] : '';
if ($widget_type === 'form' || strpos($widget_type, 'form') === 0) {
$settings = isset($el['settings']) && is_array($el['settings']) ? $el['settings'] : array();
$form_fields = isset($settings['form_fields']) && is_array($settings['form_fields']) ? $settings['form_fields'] : array();
$out[] = array(
'id' => $el_id,
'form_name' => isset($settings['form_name']) ? (string) $settings['form_name'] : '',
'fields' => $form_fields,
);
}
if (isset($el['elements']) && is_array($el['elements'])) {
$out = array_merge($out, $this->cpis_extract_form_widgets_cpis($el['elements']));
}
}
return $out;
}

private function cpis_find_form_widget_cpis(array $elements, $form_id)
{
foreach ($elements as $el) {
if (!is_array($el)) {
continue;
}
$widget_type = isset($el['widgetType']) ? (string) $el['widgetType'] : '';
$el_id = isset($el['id']) ? (string) $el['id'] : '';
if ($el_id === $form_id && ($widget_type === 'form' || strpos($widget_type, 'form') === 0)) {
return $el;
}
if (isset($el['elements']) && is_array($el['elements'])) {
$found = $this->cpis_find_form_widget_cpis($el['elements'], $form_id);
if ($found !== null) {
return $found;
}
}
}
return null;
}

private function cpis_form_widget_fields_cpis(array $widget)
{
$settings = isset($widget['settings']) && is_array($widget['settings']) ? $widget['settings'] : array();
$form_fields = isset($settings['form_fields']) && is_array($settings['form_fields']) ? $settings['form_fields'] : array();
$out = array();
foreach ($form_fields as $f) {
if (!is_array($f)) {
continue;
}
$id = isset($f['custom_id']) ? (string) $f['custom_id'] : '';
if ($id === '') {
continue;
}
$type = isset($f['field_type']) ? (string) $f['field_type'] : 'text';

if (in_array($type, array('html', 'heading', 'step', 'button', 'recaptcha', 'recaptcha_v3', 'honeypot'), true)) {
continue;
}
$label = isset($f['field_label']) && $f['field_label'] !== '' ? (string) $f['field_label'] : $id;
$out[] = array(
'id' => $id,
'label' => $label,
'type' => $type,
'required' => !empty($f['required']),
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
cpis_log_error('Elementor Pro Forms adapter dispatch threw (suppressed).', array(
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