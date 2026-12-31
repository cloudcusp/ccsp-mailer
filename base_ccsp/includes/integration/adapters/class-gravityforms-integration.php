<?php

if (!defined('ABSPATH')) {
exit;
}

if (!class_exists('CCSP_Integration_GravityForms')) {

class CCSP_Integration_GravityForms implements CCSP_Integration_Interface
{

const VERSION = '1.0.0';

const REQUIRED_VERSION = '2.5.0';

const INTEGRATION_ID = 'gravityforms';

private $hooks_registered = false;

private $status_cache = null;

public function get_id()
{
return self::INTEGRATION_ID;
}

public function get_name()
{
return __('Gravity Forms', 'ccsp-mailer');
}

public function get_description()
{
return __('Sync Gravity Forms submissions as contacts in CloudCusp Mailer. Discoverable forms + per-form field mapping via GFAPI.', 'ccsp-mailer');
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
if (class_exists('GFAPI')) {
return true;
}
if (class_exists('GFCommon')) {
return true;
}
if (class_exists('RGFormsModel')) {
return true;
}
if (function_exists('is_plugin_active')) {
return is_plugin_active('gravityforms/gravityforms.php') || is_plugin_active('gravity-forms/gravity-forms.php');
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
if (defined('GF_COMMON_VERSION')) {
return (string) GF_COMMON_VERSION;
}
if (defined('GF_PLUGIN_VERSION')) {
return (string) GF_PLUGIN_VERSION;
}
if (class_exists('GFCommon') && isset(\GFCommon::$version)) {
return (string) \GFCommon::$version;
}
if (!function_exists('get_plugins')) {
return '';
}
$plugins = get_plugins();
foreach (array('gravityforms/gravityforms.php', 'gravity-forms/gravity-forms.php') as $slug) {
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
cpis_log_warning('Gravity Forms adapter: register_hooks() called but Gravity Forms is not active.', array());
return;
}

add_action('gform_after_submission', array($this, 'cpis_on_form_submitted_cpis'), 20, 2);

$this->hooks_registered = true;
cpis_log_debug('Gravity Forms adapter hooks registered.', array());
}

public function unregister_hooks()
{
if (!$this->hooks_registered) {
return;
}
remove_action('gform_after_submission', array($this, 'cpis_on_form_submitted_cpis'), 20);
$this->hooks_registered = false;
cpis_log_debug('Gravity Forms adapter hooks unregistered.', array());
}

public function get_supported_events()
{
return array(
'form.submitted' => array(
'label' => __('Form Submitted', 'ccsp-mailer'),
'source_hooks' => array('gform_after_submission'),
),
'form.completed' => array(
'label' => __('Form Completed', 'ccsp-mailer'),
'source_hooks' => array('gform_after_submission'),
),
);
}

public function get_default_field_mappings()
{

return array(
'email' => 'email',
'name' => 'first_name',
'text' => 'notes',
'phone' => 'phone',
'website' => 'website',
);
}

public function get_source_fields()
{
return array(
'email' => array('label' => __('Email Field', 'ccsp-mailer'), 'type' => 'email'),
'name' => array('label' => __('Name Field', 'ccsp-mailer'), 'type' => 'text'),
'phone' => array('label' => __('Phone Field', 'ccsp-mailer'), 'type' => 'text'),
'text' => array('label' => __('Text Field', 'ccsp-mailer'), 'type' => 'text'),
'textarea'=> array('label' => __('Textarea Field', 'ccsp-mailer'),'type' => 'text'),
'website' => array('label' => __('Website Field', 'ccsp-mailer'), 'type' => 'url'),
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
cpis_log_debug('Gravity Forms adapter: source_data is not an array — event dropped.', array('event_name' => $event_name));
return null;
}
$entry = isset($source_data['entry']) ? (array) $source_data['entry'] : array();
$form = isset($source_data['form']) ? (array) $source_data['form'] : array();
$form_id = isset($form['id']) ? (int) $form['id'] : (isset($entry['form_id']) ? (int) $entry['form_id'] : 0);
$entry_id = isset($entry['id']) ? (int) $entry['id'] : 0;

$settings = $this->cpis_get_settings_cpis();
if (!empty($settings['form_ids']) && is_array($settings['form_ids'])) {
if (!in_array($form_id, array_map('intval', $settings['form_ids']), true)) {
return null;
}
}

$fields = isset($form['fields']) && is_array($form['fields']) ? $form['fields'] : array();
$contact = array();
$email = '';

foreach ($fields as $field) {

$f = is_object($field) ? get_object_vars($field) : (array) $field;
$fid = isset($f['id']) ? (int) $f['id'] : 0;
$type = isset($f['type']) ? (string) $f['type'] : '';
$label = isset($f['label']) ? (string) $f['label'] : '';
if ($fid <= 0) {
continue;
}

$raw = isset($entry[$fid]) ? $entry[$fid] : '';
if (is_array($raw)) {
$raw = implode(' ', array_filter(array_map('strval', $raw)));
}
$value = is_string($raw) ? trim($raw) : (is_scalar($raw) ? (string) $raw : '');

$contact['field_' . $fid] = $value;
if ($type !== '' && !isset($contact[$type])) {
$contact[$type] = $value;
}
if ($label !== '' && !isset($contact[$label])) {
$contact[$label] = $value;
}

if ($email === '' && $type === 'email' && is_email($value)) {
$email = $value;
}
}

if ($email === '') {
foreach ($entry as $v) {
if (is_string($v) && is_email($v)) {
$email = $v;
break;
}
}
}
if ($email !== '') {
$contact['email'] = $email;
}

$require_email = isset($settings['require_email']) ? (bool) $settings['require_email'] : true;
if ($email === '') {
if ($require_email) {
cpis_log_debug('Gravity Forms adapter: no email field — event dropped.', array(
'event_name' => $event_name,
'form_id' => $form_id,
));
return null;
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
'form_title'=> isset($form['title']) ? (string) $form['title'] : '',
),
'source_record_id' => $entry_id > 0 ? (string) $entry_id : (string) $form_id . ':' . time(),
'source_record_type'=> 'form_entry',
'metadata' => array(
'form_id' => $form_id,
),
);
}

public function cpis_on_form_submitted_cpis($entry, $form)
{
$source = array(
'entry' => is_array($entry) ? $entry : array(),
'form' => is_array($form) ? $form : array(),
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
return 'format-status';
}

public function get_logo_url()
{
if (defined('CCSP_MAILER_PLUGIN_URL')) {
return CCSP_MAILER_PLUGIN_URL . 'assets/external/images/gravityforms.png';
}

return '';
}

public function get_color()
{
return '#1a7fb8';
}

public function get_author()
{
return __('Gravity Forms / GravityWP', 'ccsp-mailer');
}

public function get_documentation_url()
{
return 'https://docs.gravityforms.com/';
}

public function get_eligibility_reason()
{
if (!$this->is_installed()) {
return __('Gravity Forms is not installed or not activated.', 'ccsp-mailer');
}
if (!$this->is_compatible()) {
return sprintf(
/* translators: 1: detected version, 2: required version */
__('Gravity Forms %1$s detected — adapter requires %2$s or higher.', 'ccsp-mailer'),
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
if (!$this->is_installed() || !class_exists('GFAPI') || !method_exists('GFAPI', 'get_forms')) {
return array();
}
try {
$forms = GFAPI::get_forms();
} catch (\Throwable $e) {
cpis_log_error('Gravity Forms get_forms() threw.', array('error' => $e->getMessage()));
return array();
}
if (!is_array($forms)) {
return array();
}
$out = array();
foreach ($forms as $form) {
$form = is_array($form) ? $form : array();
$id = isset($form['id']) ? (int) $form['id'] : 0;
$title = isset($form['title']) ? (string) $form['title'] : '';
if ($id <= 0) {
continue;
}
$fields_count = isset($form['fields']) && is_array($form['fields']) ? count($form['fields']) : 0;

$out[] = array(
'id' => $id,
'title' => $title !== ''
? $title
: sprintf(
/* translators: %d: Form ID */
__('Gravity Form #%d', 'ccsp-mailer'),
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
if ($form_id <= 0 || !class_exists('GFAPI') || !method_exists('GFAPI', 'get_form')) {
return array();
}
try {
$form = GFAPI::get_form($form_id);
} catch (\Throwable $e) {
cpis_log_error('Gravity Forms get_form_fields() threw.', array('form_id' => $form_id, 'error' => $e->getMessage()));
return array();
}
if (!$form || !isset($form['fields']) || !is_array($form['fields'])) {
return array();
}
$out = array();
foreach ($form['fields'] as $field) {
$f = is_object($field) ? get_object_vars($field) : (array) $field;
$type = isset($f['type']) ? (string) $f['type'] : '';

if (in_array($type, array('section', 'page', 'html', 'captcha', 'product', 'shipping', 'option', 'quantity', 'total'), true)) {
continue;
}
$out[] = array(
'id' => isset($f['id']) ? (int) $f['id'] : 0,
'label' => isset($f['label']) ? (string) $f['label'] : '',
'type' => $type !== '' ? $type : 'text',
'required' => !empty($f['isRequired']),
);
}
return $out;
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
cpis_log_error('Gravity Forms adapter dispatch threw (suppressed).', array(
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