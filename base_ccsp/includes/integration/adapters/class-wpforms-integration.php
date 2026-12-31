<?php

if (!defined('ABSPATH')) {
exit;
}

if (!class_exists('CCSP_Integration_WPForms')) {

class CCSP_Integration_WPForms implements CCSP_Integration_Interface
{

const VERSION = '1.0.0';

const REQUIRED_VERSION = '1.7.0';

const INTEGRATION_ID = 'wpforms';

private $hooks_registered = false;

private $status_cache = null;

public function get_id()
{
return self::INTEGRATION_ID;
}

public function get_name()
{
return __('WPForms', 'ccsp-mailer');
}

public function get_description()
{
return __('Sync WPForms submissions as contacts in CloudCusp Mailer. Configurable field mapping for every form.', 'ccsp-mailer');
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
if (class_exists('WPForms')) {
return true;
}
if (function_exists('wpforms')) {
return true;
}
if (function_exists('is_plugin_active')) {
return is_plugin_active('wpforms/wpforms.php') || is_plugin_active('wpforms-lite/wpforms.php');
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
if (defined('WPFORMS_VERSION')) {
return (string) WPFORMS_VERSION;
}
if (defined('WPFORMS_PLUGIN_VERSION')) {
return (string) WPFORMS_PLUGIN_VERSION;
}
if (!function_exists('get_plugins')) {
return '';
}
$plugins = get_plugins();
foreach (array('wpforms/wpforms.php', 'wpforms-lite/wpforms.php') as $slug) {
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
cpis_log_warning('WPForms adapter: register_hooks() called but WPForms is not active.', array());
return;
}

add_action('wpforms_process_complete', array($this, 'cpis_on_form_submitted_cpis'), 20, 4);

$this->hooks_registered = true;
cpis_log_debug('WPForms adapter hooks registered.', array());
}

public function unregister_hooks()
{
if (!$this->hooks_registered) {
return;
}
remove_action('wpforms_process_complete', array($this, 'cpis_on_form_submitted_cpis'), 20);
$this->hooks_registered = false;
cpis_log_debug('WPForms adapter hooks unregistered.', array());
}

public function get_supported_events()
{
return array(
'form.submitted' => array(
'label' => __('Form Submitted', 'ccsp-mailer'),
'source_hooks' => array('wpforms_process_complete'),
),
'form.completed' => array(
'label' => __('Form Completed', 'ccsp-mailer'),
'source_hooks' => array('wpforms_process_complete'),
),
);
}

public function get_default_field_mappings()
{
return array(

'email' => 'email',
'first_name' => 'first_name',
'last_name' => 'last_name',
'name' => 'first_name',
'phone' => 'phone',
'textarea' => 'notes',
);
}

public function get_source_fields()
{
return array(
'email' => array('label' => __('Email Field', 'ccsp-mailer'), 'type' => 'email'),
'first_name' => array('label' => __('First Name Field', 'ccsp-mailer'), 'type' => 'text'),
'last_name' => array('label' => __('Last Name Field', 'ccsp-mailer'), 'type' => 'text'),
'name' => array('label' => __('Name Field', 'ccsp-mailer'), 'type' => 'text'),
'phone' => array('label' => __('Phone Field', 'ccsp-mailer'), 'type' => 'text'),
'textarea' => array('label' => __('Textarea Field', 'ccsp-mailer'), 'type' => 'text'),
'text' => array('label' => __('Text Field', 'ccsp-mailer'), 'type' => 'text'),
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
cpis_log_debug('WPForms adapter: source_data is not an array — event dropped.', array('event_name' => $event_name));
return null;
}
$fields = isset($source_data['fields']) ? (array) $source_data['fields'] : array();
$form_data = isset($source_data['form_data']) ? (array) $source_data['form_data'] : array();
$entry_id = isset($source_data['entry_id']) ? (int) $source_data['entry_id'] : 0;
$form_id = isset($form_data['id']) ? (int) $form_data['id'] : 0;

$settings = $this->cpis_get_settings_cpis();
if (!empty($settings['form_ids']) && is_array($settings['form_ids'])) {
if (!in_array($form_id, array_map('intval', $settings['form_ids']), true)) {
return null;
}
}

$contact = array();
$raw_by_type = array();
$email = '';

foreach ($fields as $field) {
if (!is_array($field)) {
continue;
}
$type = isset($field['type']) ? (string) $field['type'] : '';
$value = isset($field['value']) ? $field['value'] : '';
$name = isset($field['name']) ? (string) $field['name'] : '';

if (is_array($value)) {
$value = implode(', ', array_filter(array_map('strval', $value)));
}
$value = is_string($value) ? trim($value) : (is_scalar($value) ? (string) $value : '');

if ($type !== '' && !isset($raw_by_type[$type])) {
$raw_by_type[$type] = $value;
}
$fid = isset($field['id']) ? 'field_' . (int) $field['id'] : '';
if ($fid !== '') {
$raw_by_type[$fid] = $value;
}
if (isset($field['id'])) {
$numeric_id = (string) (int) $field['id'];
if ($numeric_id !== '' && $numeric_id !== '0') {
$raw_by_type[$numeric_id] = $value;
}
}
if ($name !== '') {
$contact[$name] = $value;
}

if ($email === '' && $type === 'email' && is_email($value)) {
$email = $value;
}
}

foreach ($raw_by_type as $k => $v) {
if (!isset($contact[$k])) {
$contact[$k] = $v;
}
}

if ($email === '') {
foreach ($raw_by_type as $v) {
if (is_string($v) && is_email($v)) {
$email = $v;

if (!isset($contact['email'])) {
$contact['email'] = $v;
}
break;
}
}
}

$require_email = isset($settings['require_email']) ? (bool) $settings['require_email'] : true;
if ($email === '') {
if ($require_email) {
cpis_log_debug('WPForms adapter: no email field — event dropped.', array(
'event_name' => $event_name,
'form_id' => $form_id,
));
return null;
}
} else {

$contact['email'] = $email;
}

$data = array(
'form_id' => $form_id,
'form_name' => isset($form_data['settings']['form_title']) ? (string) $form_data['settings']['form_title'] : '',
'form_id_str'=> (string) $form_id,
'entry_id' => $entry_id,
);

return array(
'event_id' => $this->cpis_make_event_id_cpis($form_id, $entry_id, $event_name),
'source' => self::INTEGRATION_ID,
'event_name' => $event_name,
'timestamp' => time(),
'contact' => $contact,
'data' => $data,
'source_record_id' => $entry_id > 0 ? (string) $entry_id : (string) $form_id . ':' . time(),
'source_record_type'=> 'form_entry',
'metadata' => array(
'form_id' => $form_id,
'form_name' => $data['form_name'],
),
);
}

public function cpis_on_form_submitted_cpis($fields, $entry, $form_data, $entry_id)
{
$source = array(
'fields' => $fields,
'entry' => $entry,
'form_data' => $form_data,
'entry_id' => $entry_id,
);

$this->cpis_dispatch_cpis('form.submitted', $source);
$this->cpis_dispatch_cpis('form.completed', $source);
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
return 'feedback';
}

public function get_logo_url()
{
return '';
}

public function get_color()
{
return '#e27300';
}

public function get_author()
{
return __('WPForms / Awesome Motive', 'ccsp-mailer');
}

public function get_documentation_url()
{
return 'https://wpforms.com/docs/';
}

public function get_eligibility_reason()
{
if (!$this->is_installed()) {
return __('WPForms is not installed or not activated.', 'ccsp-mailer');
}
if (!$this->is_compatible()) {
return sprintf(
/* translators: 1: detected version, 2: required version */
__('WPForms %1$s detected — adapter requires %2$s or higher.', 'ccsp-mailer'),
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
$form_obj = $this->cpis_form_handler_cpis();
if ($form_obj === null) {
return array();
}
try {
$forms = $form_obj->get('', array(
'post_status' => 'publish',
'post_type' => 'wpforms',
'posts_per_page' => -1,
'nopaging' => true,
'orderby' => 'ID',
'order' => 'ASC',

'cap' => false,
));
} catch (\Throwable $e) {
cpis_log_error('WPForms get_forms() threw.', array('error' => $e->getMessage()));
return array();
}
if (!is_array($forms)) {
return array();
}
$out = array();
foreach ($forms as $post) {
if (!$post instanceof \WP_Post) {
continue;
}
$id = (int) $post->ID;
$title = isset($post->post_title) ? trim((string) $post->post_title) : '';
if ($id <= 0) {
continue;
}

$fields_count = 0;
$data = $this->cpis_decode_form_data_cpis(isset($post->post_content) ? $post->post_content : '');
if (isset($data['fields']) && is_array($data['fields'])) {
$fields_count = count($data['fields']);
}

$out[] = array(
'id' => $id,
'title' => $title !== ''
? $title
: sprintf(
/* translators: %d: Form ID */
__('WPForms #%d', 'ccsp-mailer'),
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
$form_obj = $this->cpis_form_handler_cpis();
if ($form_obj === null) {
return array();
}
try {
$post = $form_obj->get($form_id, array('cap' => false));
} catch (\Throwable $e) {
cpis_log_error('WPForms get_form_fields() threw.', array('form_id' => $form_id, 'error' => $e->getMessage()));
return array();
}
if (!$post instanceof \WP_Post || !isset($post->post_content)) {
return array();
}
$data = $this->cpis_decode_form_data_cpis($post->post_content);
if (!isset($data['fields']) || !is_array($data['fields'])) {
return array();
}
$out = array();
foreach ($data['fields'] as $field) {
if (!is_array($field)) {
continue;
}

$type = isset($field['type']) ? (string) $field['type'] : '';
if (in_array($type, array('divider', 'pagebreak', 'html', 'captcha', 'layout', 'content'), true)) {
continue;
}
$out[] = array(
'id' => isset($field['id']) ? (int) $field['id'] : 0,
'label' => isset($field['label']) ? (string) $field['label'] : '',
'type' => $type !== '' ? $type : 'text',
'required' => !empty($field['required']),
);
}
return $out;
}

private function cpis_form_handler_cpis()
{
if (!function_exists('wpforms')) {
return null;
}
$wpforms = wpforms();
$handler = null;
if (is_object($wpforms) && method_exists($wpforms, 'obj')) {
$handler = $wpforms->obj('form');
}
if (!$handler && isset($wpforms->form)) {
$handler = $wpforms->form;
}
if (!is_object($handler) || !method_exists($handler, 'get')) {
return null;
}
return $handler;
}

private function cpis_decode_form_data_cpis($post_content)
{
if (!is_string($post_content) || $post_content === '') {
return array();
}
$decoded = json_decode($post_content, true);
if (!is_array($decoded)) {

$maybe = @unserialize($post_content);
$decoded = is_array($maybe) ? $maybe : array();
}
return $decoded;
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
cpis_log_error('WPForms adapter dispatch threw (suppressed).', array(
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