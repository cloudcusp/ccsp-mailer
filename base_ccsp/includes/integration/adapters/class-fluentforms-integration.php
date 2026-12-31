<?php

if (!defined('ABSPATH')) {
exit;
}

if (!class_exists('CCSP_Integration_FluentForms')) {

class CCSP_Integration_FluentForms implements CCSP_Integration_Interface
{

const VERSION = '1.0.0';

const REQUIRED_VERSION = '4.0.0';

const INTEGRATION_ID = 'fluentforms';

private $hooks_registered = false;

private $status_cache = null;

public function get_id()
{
return self::INTEGRATION_ID;
}

public function get_name()
{
return __('Fluent Forms', 'ccsp-mailer');
}

public function get_description()
{
return __('Sync Fluent Forms submissions as contacts in CloudCusp Mailer. Configurable field mapping for every form.', 'ccsp-mailer');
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
if (function_exists('wpFluent')) {
return true;
}
if (class_exists('FluentForm\\App\\App')) {
return true;
}
if (defined('FLUENTFORM')) {
return true;
}
if (function_exists('is_plugin_active')) {
return is_plugin_active('fluentform/fluentform.php') || is_plugin_active('fluentformpro/fluentformpro.php');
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
if (defined('FLUENTFORM_VERSION')) {
return (string) FLUENTFORM_VERSION;
}
if (!function_exists('get_plugins')) {
return '';
}
$plugins = get_plugins();
foreach (array('fluentform/fluentform.php', 'fluentformpro/fluentformpro.php') as $slug) {
if (isset($plugins[$slug]['Version'])) {
return (string) $plugins[$slug]['Version'];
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
cpis_log_warning('Fluent Forms adapter: register_hooks() called but Fluent Forms is not active.', array());
return;
}

add_action('fluentform/submission_inserted', array($this, 'cpis_on_form_submitted_cpis'), 20, 3);

$this->hooks_registered = true;
cpis_log_debug('Fluent Forms adapter hooks registered.', array());
}

public function unregister_hooks()
{
if (!$this->hooks_registered) {
return;
}
remove_action('fluentform/submission_inserted', array($this, 'cpis_on_form_submitted_cpis'), 20);
$this->hooks_registered = false;
cpis_log_debug('Fluent Forms adapter hooks unregistered.', array());
}

public function get_supported_events()
{
return array(
'form.submitted' => array(
'label' => __('Form Submitted', 'ccsp-mailer'),
'source_hooks' => array('fluentform/submission_inserted'),
),
'form.completed' => array(
'label' => __('Form Completed', 'ccsp-mailer'),
'source_hooks' => array('fluentform/submission_inserted'),
),
);
}

public function get_default_field_mappings()
{
return array(
'email' => 'email',
'names_first_name' => 'first_name',
'names_last_name' => 'last_name',
'first_name' => 'first_name',
'last_name' => 'last_name',
'name' => 'first_name',
'phone' => 'phone',
'address_line_1' => 'address_1',
'address_line_2' => 'address_2',
'address_city' => 'city',
'address_state' => 'state',
'address_zip_code' => 'postcode',
'address_country' => 'country',
);
}

public function get_source_fields()
{
return array(
'email' => array('label' => __('Email', 'ccsp-mailer'), 'type' => 'email'),
'names_first_name' => array('label' => __('First Name', 'ccsp-mailer'), 'type' => 'text'),
'names_last_name' => array('label' => __('Last Name', 'ccsp-mailer'), 'type' => 'text'),
'first_name' => array('label' => __('First Name (alt)', 'ccsp-mailer'), 'type' => 'text'),
'last_name' => array('label' => __('Last Name (alt)', 'ccsp-mailer'), 'type' => 'text'),
'name' => array('label' => __('Name', 'ccsp-mailer'), 'type' => 'text'),
'phone' => array('label' => __('Phone', 'ccsp-mailer'), 'type' => 'text'),
'address_line_1' => array('label' => __('Address 1', 'ccsp-mailer'), 'type' => 'text'),
'address_line_2' => array('label' => __('Address 2', 'ccsp-mailer'), 'type' => 'text'),
'address_city' => array('label' => __('City', 'ccsp-mailer'), 'type' => 'text'),
'address_state' => array('label' => __('State', 'ccsp-mailer'), 'type' => 'text'),
'address_zip_code' => array('label' => __('Postcode', 'ccsp-mailer'), 'type' => 'text'),
'address_country' => array('label' => __('Country', 'ccsp-mailer'), 'type' => 'text'),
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
'label' => __('Restrict to specific form IDs (empty = all forms)', 'ccsp-mailer'),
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
cpis_log_debug('Fluent Forms adapter: source_data is not an array — event dropped.', array('event_name' => $event_name));
return null;
}
$entry_id = isset($source_data['entry_id']) ? (int) $source_data['entry_id'] : 0;
$form_id = isset($source_data['form_id']) ? (int) $source_data['form_id'] : 0;
$data = isset($source_data['data']) && is_array($source_data['data']) ? $source_data['data'] : array();

$settings = $this->cpis_get_settings_cpis();
if (!empty($settings['form_ids']) && is_array($settings['form_ids'])) {
if (!in_array($form_id, array_map('intval', $settings['form_ids']), true)) {
return null;
}
}

$contact = array();
$email = '';

foreach ($data as $key => $value) {
$str_key = (string) $key;

if ($str_key !== '' && $str_key[0] === '_') {
continue;
}
$value = $this->cpis_flatten_value_cpis($value);
if ($value === '' || $value === null) {
continue;
}

$flat_key = str_replace('.', '_', $str_key);
$contact[$flat_key] = $value;

if ($email === '') {
if (in_array($flat_key, array('email', 'email_address', 'user_email'), true) && is_email($value)) {
$email = $value;
} elseif (is_string($value) && is_email($value) && $email === '') {

$email_candidate = $value;
if (!isset($contact['_email_candidate'])) {
$contact['_email_candidate'] = $email_candidate;
}
}
}
}

if ($email === '' && isset($contact['_email_candidate'])) {
$email = $contact['_email_candidate'];
$contact['email'] = $email;
unset($contact['_email_candidate']);
} elseif ($email !== '') {
$contact['email'] = $email;
}

$require_email = isset($settings['require_email']) ? (bool) $settings['require_email'] : true;
if ($email === '') {
if ($require_email) {
cpis_log_debug('Fluent Forms adapter: no email field — event dropped.', array(
'event_name' => $event_name,
'form_id' => $form_id,
));
return null;
}
}

$aliases = $this->cpis_build_field_aliases_cpis($form_id);
if (!empty($aliases)) {
foreach ($contact as $ck => $cv) {
if (isset($aliases[$ck]) && !isset($contact[$aliases[$ck]])) {
$contact[$aliases[$ck]] = $cv;
}
}
}

return array(
'event_id' => $this->cpis_make_event_id_cpis($form_id, $entry_id, $event_name),
'source' => self::INTEGRATION_ID,
'event_name' => $event_name,
'timestamp' => time(),
'contact' => $contact,
'data' => array(
'form_id' => $form_id,
'entry_id' => $entry_id,
),
'source_record_id' => $entry_id > 0 ? (string) $entry_id : (string) $form_id . ':' . time(),
'source_record_type'=> 'form_entry',
'metadata' => array(
'form_id' => $form_id,
'field_count' => count($contact),
),
);
}

public function cpis_on_form_submitted_cpis($entry_id, $arg2, $arg3)
{
$entry_id = (int) $entry_id;
$form_id = 0;
$data = array();

if (is_array($arg2)) {

$data = $arg2;
$form_id = $this->cpis_extract_form_id_cpis($arg3);
} elseif (is_array($arg3)) {

$data = $arg3;
$form_id = is_numeric($arg2) ? (int) $arg2 : $this->cpis_extract_form_id_cpis($arg2);
} else {

$form_id = $this->cpis_extract_form_id_cpis($arg2)
?: $this->cpis_extract_form_id_cpis($arg3);
}

$source = array(
'entry_id' => $entry_id,
'form_id' => $form_id,
'data' => $data,
);

$this->cpis_dispatch_cpis('form.submitted', $source);
$this->cpis_dispatch_cpis('form.completed', $source);
}

private function cpis_extract_form_id_cpis($form)
{
if (is_object($form)) {
if (isset($form->id)) {
return (int) $form->id;
}
if (isset($form->ID)) {
return (int) $form->ID;
}
} elseif (is_array($form)) {
if (isset($form['id'])) {
return (int) $form['id'];
}
if (isset($form['ID'])) {
return (int) $form['ID'];
}
} elseif (is_numeric($form)) {
return (int) $form;
}
return 0;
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
return 'forms';
}

public function get_logo_url()
{
return '';
}

public function get_color()
{
return '#ff5722';
}

public function get_author()
{
return __('Fluent Forms / WPManageNinja', 'ccsp-mailer');
}

public function get_documentation_url()
{
return 'https://fluentforms.com/docs/';
}

public function get_eligibility_reason()
{
if (!$this->is_installed()) {
return __('Fluent Forms is not installed or not activated.', 'ccsp-mailer');
}
if (!$this->is_compatible()) {
return sprintf(
/* translators: 1: detected version, 2: required version */
__('Fluent Forms %1$s detected — adapter requires %2$s or higher.', 'ccsp-mailer'),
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
if (!$this->is_installed()) {
return array();
}
$rows = $this->cpis_query_forms_cpis();
if (!is_array($rows)) {
return array();
}
$out = array();
foreach ($rows as $row) {
$id = isset($row->id) ? (int) $row->id : 0;
$title = isset($row->title) ? (string) $row->title : '';
if ($id <= 0) {
continue;
}
$fields_count = 0;
$fields = $this->cpis_decode_fields_cpis(isset($row->form_fields) ? $row->form_fields : '');
if (is_array($fields)) {
$fields_count = count($fields);
}

$out[] = array(
'id' => $id,
'title' => $title !== ''
? $title
: sprintf(
/* translators: %d: Form ID */
__('Fluent Form #%d', 'ccsp-mailer'),
$id
),
'fields_count' => $fields_count,
);

}
return $out;
}

public function get_form_fields($form_id)
{
$form_id = (int) $form_id;
if ($form_id <= 0 || !$this->is_installed()) {
return array();
}
$row = $this->cpis_get_form_cpis($form_id);
if (!$row || !isset($row->form_fields)) {
return array();
}
$fields = $this->cpis_decode_fields_cpis($row->form_fields);
if (!is_array($fields)) {
return array();
}
$out = array();
foreach ($fields as $field) {
if (!is_object($field) && !is_array($field)) {
continue;
}
$f = (array) $field;
$element = isset($f['element']) ? (string) $f['element'] : '';

if (in_array($element, array(
'container', 'col', 'section_break', 'custom_html',
'recaptcha', 'hcaptcha', 'turnstile',
'custom_submit', 'input_submit', 'button', 'submit_button',
'action_hook', 'tabular_grid',
), true)) {
continue;
}
$attrs = isset($f['attributes']) ? (array) $f['attributes'] : array();
$settings= isset($f['settings']) ? (array) $f['settings'] : array();

$field_id = '';
if (isset($attrs['name']) && (string) $attrs['name'] !== '') {
$field_id = (string) $attrs['name'];
} elseif (isset($f['uniqElKey'])) {
$field_id = (string) $f['uniqElKey'];
}
$out[] = array(
'id' => $field_id,
'label' => isset($settings['label']) ? (string) $settings['label'] : '',
'type' => $this->cpis_normalize_element_type_cpis($element, isset($attrs['type']) ? $attrs['type'] : ''),
'required' => !empty($settings['required']),
);
}
return $out;
}

private function cpis_build_field_aliases_cpis($form_id)
{
$form_id = (int) $form_id;
if ($form_id <= 0) {
return array();
}
$row = $this->cpis_get_form_cpis($form_id);
if (!$row || !isset($row->form_fields)) {
return array();
}
$fields = $this->cpis_decode_fields_cpis($row->form_fields);
if (!is_array($fields)) {
return array();
}
$aliases = array();
foreach ($fields as $field) {
if (!is_array($field)) {
continue;
}
$attrs = isset($field['attributes']) && is_array($field['attributes']) ? $field['attributes'] : array();
$name = isset($attrs['name']) ? (string) $attrs['name'] : '';
$uniq = isset($field['uniqElKey']) ? (string) $field['uniqElKey'] : '';
if ($name !== '' && $uniq !== '' && $name !== $uniq) {
$aliases[$name] = $uniq;
}
}
return $aliases;
}

private function cpis_query_forms_cpis()
{

if (function_exists('wpFluent')) {
try {
$rows = wpFluent()->table('fluentform_forms')->orderBy('id', 'DESC')->get();
if (is_array($rows)) {
return $rows;
}
} catch (\Throwable $e) {
cpis_log_debug('wpFluent() forms query failed — falling back to $wpdb.', array('error' => $e->getMessage()));
}
}

global $wpdb;
if (!($wpdb instanceof \wpdb)) {
return null;
}
$table = $wpdb->prefix . 'fluentform_forms';
$exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table));
if ($exists !== $table) {
return null;
}
return $wpdb->get_results("SELECT id, title, form_fields FROM {$table} ORDER BY id DESC");
}

private function cpis_get_form_cpis($form_id)
{
if (function_exists('wpFluent')) {
try {
$row = wpFluent()->table('fluentform_forms')->where('id', (int) $form_id)->first();
if ($row) {
return $row;
}
} catch (\Throwable $e) {
cpis_log_debug('wpFluent() single form query failed — falling back to $wpdb.', array('error' => $e->getMessage()));
}
}
global $wpdb;
if (!($wpdb instanceof \wpdb)) {
return null;
}
$table = $wpdb->prefix . 'fluentform_forms';
return $wpdb->get_row($wpdb->prepare("SELECT id, title, form_fields FROM {$table} WHERE id = %d LIMIT 1", (int) $form_id));
}

private function cpis_decode_fields_cpis($raw)
{
$decoded = null;

if (is_string($raw)) {
$raw = trim($raw);
if ($raw === '') {
return null;
}
$decoded = json_decode($raw, true);

if (is_string($decoded)) {
$inner = json_decode($decoded, true);
if (is_array($inner)) {
$decoded = $inner;
}
}

if (!is_array($decoded)) {
$uns = @unserialize($raw);
if (is_array($uns)) {
$decoded = $uns;
}
}
} elseif (is_array($raw)) {
$decoded = $raw;
} elseif (is_object($raw)) {

$decoded = (array) $raw;
} else {
return null;
}

if (is_array($decoded)) {
foreach (array('fields', 'formFields', 'form_fields', 'elements', 'formElements') as $wrap) {
if (isset($decoded[$wrap]) && is_array($decoded[$wrap])) {
$decoded = $decoded[$wrap];
break;
}
}
}

if (!is_array($decoded)) {
cpis_log_debug('Fluent Forms: form_fields could not be decoded into a field array.', array(
'raw_type' => gettype($raw),
'raw_len' => is_string($raw) ? strlen($raw) : 0,
'raw_preview' => is_string($raw) ? substr($raw, 0, 120) : '',
'json_error' => function_exists('json_last_error_msg') ? json_last_error_msg() : '',
));
return null;
}

return array_values($decoded);
}

private function cpis_normalize_element_type_cpis($element, $html_type)
{
$element = strtolower((string) $element);
$map = array(
'input_email' => 'email',
'input_text' => 'text',
'input_textarea' => 'textarea',
'input_phone' => 'phone',
'input_number' => 'number',
'input_url' => 'url',
'input_date' => 'date',
'input_name' => 'name',
'names_fields' => 'name',
'address_field' => 'address',
'select' => 'select',
'input_checkbox' => 'checkbox',
'input_radio' => 'radio',
'terms_and_condition' => 'checkbox',
'custom_submit' => 'submit',
);
if (isset($map[$element])) {
return $map[$element];
}
if ($html_type !== '') {
return strtolower($html_type);
}
return $element !== '' ? $element : 'text';
}

private function cpis_flatten_value_cpis($value)
{
if (is_array($value)) {

$parts = array();
foreach ($value as $k => $v) {
$flat = $this->cpis_flatten_value_cpis($v);
if ($flat !== '') {
$parts[$k] = $flat;
}
}
return implode(' ', $parts);
}
if (is_string($value)) {
return trim($value);
}
if (is_scalar($value)) {
return (string) $value;
}
return '';
}

private function cpis_make_event_id_cpis($form_id, $entry_id, $event_name)
{
$rec = $entry_id > 0 ? 'e' . (int) $entry_id : 'f' . (int) $form_id . ':' . time();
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
cpis_log_error('Fluent Forms adapter dispatch threw (suppressed).', array(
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