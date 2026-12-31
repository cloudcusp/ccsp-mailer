<?php

if (!defined('ABSPATH')) {
exit;
}

if (!class_exists('CCSP_Integration_BitForms')) {
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin database tables and dynamically constructed prepared SQL queries.

class CCSP_Integration_BitForms implements CCSP_Integration_Interface
{

const VERSION = '1.1.0';

const REQUIRED_VERSION = '1.0.0';

const INTEGRATION_ID = 'bitforms';

const STATUS_TRASHED = 2;

private $hooks_registered = false;

private $status_cache = null;

public function get_id()
{
return self::INTEGRATION_ID;
}

public function get_name()
{
return __('Bit Forms', 'ccsp-mailer');
}

public function get_description()
{
return __('Sync Bit Form submissions as contacts in CloudCusp Mailer. Discovers Bit Forms forms and maps fields per-form via the bitform_submit_success hook.', 'ccsp-mailer');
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
if (defined('BITFORMS_VERSION') || defined('BIT_FORM_VERSION')) {
return true;
}
if (class_exists('\BitCode\BitForm\Core\Form\FormManager')) {
return true;
}
if (function_exists('is_plugin_active') && is_plugin_active('bit-form/bit-form.php')) {
return true;
}

if ($this->cpis_table_exists_cpis($this->cpis_forms_table_cpis())) {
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
if (defined('BITFORMS_VERSION')) {
return (string) BITFORMS_VERSION;
}
if (defined('BIT_FORM_VERSION')) {
return (string) BIT_FORM_VERSION;
}
if (!function_exists('get_plugins')) {
return '';
}
$plugins = get_plugins();
if (isset($plugins['bit-form/bit-form.php']['Version'])) {
return (string) $plugins['bit-form/bit-form.php']['Version'];
}
foreach ($plugins as $file => $data) {
if (strpos($file, 'bit-form') === 0 && isset($data['Version'])) {
return (string) $data['Version'];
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
cpis_log_warning('Bit Forms adapter: register_hooks() called but Bit Form is not active.', array());
return;
}

add_action('bitform_submit_success', array($this, 'cpis_on_bitform_submit_success_cpis'), 10, 4);

$this->hooks_registered = true;
cpis_log_debug('Bit Forms adapter hooks registered.', array());
}

public function unregister_hooks()
{
if (!$this->hooks_registered) {
return;
}
remove_action('bitform_submit_success', array($this, 'cpis_on_bitform_submit_success_cpis'), 10);
$this->hooks_registered = false;
cpis_log_debug('Bit Forms adapter hooks unregistered.', array());
}

public function get_supported_events()
{
return array(
'form.submitted' => array(
'label' => __('Form Submitted', 'ccsp-mailer'),
'source_hooks' => array('bitform_submit_success'),
),
'form.completed' => array(
'label' => __('Form Completed', 'ccsp-mailer'),
'source_hooks' => array('bitform_submit_success'),
),
);
}

public function get_default_field_mappings()
{
return array(
'email' => 'email',
'your-email' => 'email',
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
'label' => __('Restrict to specific Bit Forms form IDs (empty = all forms)', 'ccsp-mailer'),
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
cpis_log_debug('Bit Forms adapter: source_data is not an array — event dropped.', array('event_name' => $event_name));
return null;
}
$form_id = isset($source_data['form_id']) ? $source_data['form_id'] : 0;
$form_title = isset($source_data['form_title']) ? (string) $source_data['form_title'] : '';
$fields = isset($source_data['fields']) && is_array($source_data['fields']) ? $source_data['fields'] : array();
$entry_id = isset($source_data['entry_id']) ? (int) $source_data['entry_id'] : 0;

$form_id_str = is_scalar($form_id) ? (string) $form_id : '';
if ($form_id_str === '' || $form_id_str === '0') {
cpis_log_debug('Bit Forms adapter: form id missing — event dropped.', array('event_name' => $event_name));
return null;
}

$settings = $this->cpis_get_settings_cpis();
if (!empty($settings['form_ids']) && is_array($settings['form_ids'])) {
if (!in_array($form_id_str, array_map('strval', $settings['form_ids']), true)) {
return null;
}
}

$contact = array();
$email = '';
foreach ($fields as $key => $field) {
$value = '';
$field_id = '';
if (is_array($field)) {
$value = isset($field['value']) ? $field['value'] : '';
$field_id = isset($field['id']) ? (string) $field['id'] : (isset($field['name']) ? (string) $field['name'] : (string) $key);
} elseif (is_object($field)) {
$value = isset($field->value) ? $field->value : '';
$field_id = isset($field->id) ? (string) $field->id : (isset($field->name) ? (string) $field->name : (string) $key);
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

if (in_array($field_id, array('form_id', 'entry_id', 'form_title', 'form_data', 'fields', 'data', 'files'), true)) {
continue;
}
$contact[$field_id] = $value;

if ($email === '') {
$lower = strtolower($field_id);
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
cpis_log_debug('Bit Forms adapter: no email field — event dropped.', array(
'event_name' => $event_name,
'form_id' => $form_id_str,
));
return null;
}

return array(
'event_id' => $this->cpis_make_event_id_cpis($form_id_str, $entry_id, $event_name),
'source' => self::INTEGRATION_ID,
'event_name' => $event_name,
'timestamp' => time(),
'contact' => $contact,
'data' => array(
'form_id' => $form_id_str,
'form_title' => $form_title,
'entry_id' => $entry_id,
),
'source_record_id' => $entry_id > 0 ? (string) $entry_id : (string) $form_id_str . ':' . time(),
'source_record_type'=> 'form_entry',
'metadata' => array(
'form_id' => $form_id_str,
'form_title'=> $form_title,
),
);
}

public function cpis_on_bitform_submit_success_cpis($form_id, $entry_id = null, $form_data = array(), $files = array())
{
try {
$form_id = (int) $form_id;

if ($form_id <= 0 || !is_array($form_data)) {
return;
}

$source = array(
'form_id' => $form_id,
'entry_id' => (int) $entry_id,
'form_title' => $this->cpis_form_title_cpis($form_id),
'fields' => $form_data,
'files' => is_array($files) ? $files : array(),
);

$this->cpis_dispatch_cpis('form.submitted', $source);

} catch (\Throwable $e) {
cpis_log_error('Bit Forms adapter callback threw (suppressed).', array('error' => $e->getMessage()));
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
return 'forms';
}

public function get_logo_url()
{
return '';
}

public function get_color()
{
return '#1e88e5';
}

public function get_author()
{
return __('Bit Form / Bit Apps', 'ccsp-mailer');
}

public function get_documentation_url()
{
return 'https://bit-form.com/wp-docs/developer-docs/php-action-hooks/';
}

public function get_eligibility_reason()
{
if (!$this->is_installed()) {
return __('Bit Form is not installed or not activated.', 'ccsp-mailer');
}
if (!$this->is_compatible()) {
return sprintf(
/* translators: 1: detected version, 2: required version */
__('Bit Form %1$s detected — adapter requires %2$s or higher.', 'ccsp-mailer'),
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
global $wpdb;

if (!$this->is_installed() || !($wpdb instanceof \wpdb)) {
return array();
}

$table = $this->cpis_forms_table_cpis();

if ($table === '' || !$this->cpis_table_exists_cpis($table)) {
return array();
}

try {

$rows = $wpdb->get_results(
"SELECT id, form_name
FROM {$table}
WHERE status != " . (int) self::STATUS_TRASHED . "
ORDER BY id ASC",
ARRAY_A
);
} catch (\Throwable $e) {
cpis_log_error(
'Bit Forms get_forms() query threw.',
array('error' => $e->getMessage())
);
return array();
}

if (!is_array($rows)) {
return array();
}

$out = array();

foreach ($rows as $row) {
$id = isset($row['id']) ? (int) $row['id'] : 0;

if ($id <= 0) {
continue;
}

$title = !empty($row['form_name'])
? (string) $row['form_name']
: sprintf(
/* translators: %d: Form ID */
__('Bit Form #%d', 'ccsp-mailer'),
$id
);

$out[] = array(
'id' => $id,
'title' => $title,
'fields_count' => count($this->get_form_fields($id)),
);
}

return $out;
}

public function get_form_fields($form_id)
{
$form_id = (int) $form_id;

if ($form_id <= 0) {
return array();
}

if (class_exists('BitCode\\BitForm\\Core\\Form\\FormManager')) {
try {
$manager = \BitCode\BitForm\Core\Form\FormManager::getInstance($form_id);

if (method_exists($manager, 'isExist') && !$manager->isExist()) {
return array();
}

if (method_exists($manager, 'getFields')) {
$fields = $manager->getFields();

if (is_array($fields)) {
$out = array();

foreach ($fields as $field_key => $field) {
if (!is_array($field)) {
continue;
}

$id = !empty($field['key'])
? (string) $field['key']
: (string) $field_key;

$label = '';
if (!empty($field['label'])) {
$label = (string) $field['label'];
} elseif (!empty($field['adminLbl'])) {
$label = (string) $field['adminLbl'];
} elseif (!empty($field['name'])) {
$label = (string) $field['name'];
} else {
$label = $id;
}

$type = !empty($field['type'])
? (string) $field['type']
: 'text';

if ($this->cpis_is_skip_type_cpis($type)) {
continue;
}

$required = false;
if (isset($field['valid']['req'])) {
$required = filter_var($field['valid']['req'], FILTER_VALIDATE_BOOLEAN);
}

$out[] = array(
'id' => $id,
'label' => $label,
'type' => $this->cpis_map_type_cpis($type),
'required' => $required,
);
}

if (!empty($out)) {
return $out;
}
}
}
} catch (\Throwable $e) {
cpis_log_error(
'Bit Forms get_form_fields() FormManager path threw.',
array(
'form_id' => $form_id,
'error' => $e->getMessage(),
)
);

}
}

global $wpdb;

$table = $this->cpis_forms_table_cpis();

if (
$table === ''
|| !($wpdb instanceof \wpdb)
|| !$this->cpis_table_exists_cpis($table)
) {
return array();
}

try {
$raw = $wpdb->get_var(
$wpdb->prepare(
"SELECT form_content
FROM {$table}
WHERE id = %d
LIMIT 1",
$form_id
)
);
} catch (\Throwable $e) {
cpis_log_error(
'Bit Forms get_form_fields() form_content query threw.',
array('form_id' => $form_id, 'error' => $e->getMessage())
);
return array();
}

if (!is_string($raw) || $raw === '') {
return array();
}

$decoded = json_decode($raw, true);

if (!is_array($decoded) || empty($decoded['fields']) || !is_array($decoded['fields'])) {
return array();
}

$out = array();

foreach ($decoded['fields'] as $field_key => $field) {
if (!is_array($field)) {
continue;
}

$type = isset($field['typ']) ? (string) $field['typ'] : 'text';

if ($this->cpis_is_skip_type_cpis($type)) {
continue;
}

$id = isset($field['fieldName']) && $field['fieldName'] !== ''
? (string) $field['fieldName']
: (string) $field_key;

$label = '';
if (!empty($field['lbl'])) {
$label = (string) $field['lbl'];
} elseif (!empty($field['adminLbl'])) {
$label = (string) $field['adminLbl'];
} else {
$label = $id;
}

$required = false;
if (isset($field['valid']['req'])) {
$required = filter_var($field['valid']['req'], FILTER_VALIDATE_BOOLEAN);
}

$out[] = array(
'id' => $id,
'label' => $label,
'type' => $this->cpis_map_type_cpis($type),
'required' => $required,
);
}

return $out;
}

private function cpis_forms_table_cpis()
{
global $wpdb;

if (!($wpdb instanceof \wpdb)) {
return '';
}

return $wpdb->prefix . 'bitforms_form';
}

private function cpis_table_exists_cpis($table)
{
global $wpdb;
if ($table === '' || !($wpdb instanceof \wpdb)) {
return false;
}
try {
$found = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table));
} catch (\Throwable $e) {
return false;
}
return ($found === $table);
}

private function cpis_form_title_cpis($form_id)
{
global $wpdb;
$form_id = (int) $form_id;
if ($form_id <= 0 || !($wpdb instanceof \wpdb)) {
return '';
}
$table = $this->cpis_forms_table_cpis();
if (!$this->cpis_table_exists_cpis($table)) {
return '';
}
try {
$title = $wpdb->get_var($wpdb->prepare("SELECT form_name FROM {$table} WHERE id = %d LIMIT 1", $form_id));
} catch (\Throwable $e) {
$title = null;
}
return $title ? (string) $title : '';
}

private function cpis_is_skip_type_cpis($type)
{
return in_array(
$type,
array('recaptcha', 'hcaptcha', 'turnstile', 'html', 'button', 'submit', 'page-break', 'section', 'divider', 'heading'),
true
);
}

private function cpis_map_type_cpis($type)
{
$map = array(
'email' => 'email',
'text' => 'text',
'textarea' => 'textarea',
'number' => 'number',
'phone' => 'phone',
'tel' => 'phone',
'url' => 'url',
'website' => 'url',
'date' => 'date',
'select' => 'select',
'dropdown' => 'select',
'radio' => 'radio',
'checkbox' => 'checkbox',
'multiselect' => 'multiselect',
'file' => 'file',
'file-upload' => 'file',
'upload' => 'file',
);
return isset($map[$type]) ? $map[$type] : 'text';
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
cpis_log_error('Bit Forms adapter dispatch threw (suppressed).', array(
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

// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter

}