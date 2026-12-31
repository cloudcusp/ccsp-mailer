<?php

if (!defined('ABSPATH')) {
exit;
}

if (!class_exists('CCSP_Integration_QuillForms')) {

class CCSP_Integration_QuillForms implements CCSP_Integration_Interface
{

const VERSION = '1.0.0';

const REQUIRED_VERSION = '1.0.0';

const INTEGRATION_ID = 'quillforms';

private $hooks_registered = false;

private $status_cache = null;

public function get_id()
{
return self::INTEGRATION_ID;
}

public function get_name()
{
return __('Quill Forms', 'ccsp-mailer');
}

public function get_description()
{
return __('Sync Quill Forms submissions as contacts in CloudCusp Mailer. Discovers every Quill Forms form and maps its blocks per-form.', 'ccsp-mailer');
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
if (defined('QUILLFORMS_VERSION')) {
return true;
}
if (class_exists('\QuillForms\QuillForms') || class_exists('QuillForms')) {
return true;
}
if (function_exists('is_plugin_active') && is_plugin_active('quillforms/quillforms.php')) {
return true;
}
if (function_exists('post_type_exists') && post_type_exists('quill_forms')) {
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
if (defined('QUILLFORMS_VERSION')) {
return (string) QUILLFORMS_VERSION;
}
if (!function_exists('get_plugins')) {
return '';
}
$plugins = get_plugins();
if (isset($plugins['quillforms/quillforms.php']['Version'])) {
return (string) $plugins['quillforms/quillforms.php']['Version'];
}
foreach ($plugins as $file => $data) {
if (strpos($file, 'quillforms') === 0 && isset($data['Version'])) {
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
cpis_log_warning('Quill Forms adapter: register_hooks() called but Quill Forms is not active.', array());
return;
}

add_action('quillforms_after_submission', array($this, 'cpis_on_quillforms_after_submission_cpis'), 10, 2);
add_action('quillforms/submission/created', array($this, 'cpis_on_quillforms_submission_created_cpis'), 10, 2);

$this->hooks_registered = true;
cpis_log_debug('Quill Forms adapter hooks registered.', array());
}

public function unregister_hooks()
{
if (!$this->hooks_registered) {
return;
}
remove_action('quillforms_after_submission', array($this, 'cpis_on_quillforms_after_submission_cpis'), 10);
remove_action('quillforms/submission/created', array($this, 'cpis_on_quillforms_submission_created_cpis'), 10);
$this->hooks_registered = false;
cpis_log_debug('Quill Forms adapter hooks unregistered.', array());
}

public function get_supported_events()
{
return array(
'form.submitted' => array(
'label' => __('Form Submitted', 'ccsp-mailer'),
'source_hooks' => array('quillforms_after_submission', 'quillforms/submission/created'),
),
'form.completed' => array(
'label' => __('Form Completed', 'ccsp-mailer'),
'source_hooks' => array('quillforms_after_submission', 'quillforms/submission/created'),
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
'label' => __('Restrict to specific Quill Forms form IDs (empty = all forms)', 'ccsp-mailer'),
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
cpis_log_debug('Quill Forms adapter: source_data is not an array — event dropped.', array('event_name' => $event_name));
return null;
}
$form_id = isset($source_data['form_id']) ? $source_data['form_id'] : 0;
$form_title = isset($source_data['form_title']) ? (string) $source_data['form_title'] : '';
$fields = isset($source_data['fields']) && is_array($source_data['fields']) ? $source_data['fields'] : array();
$entry_id = isset($source_data['entry_id']) ? (int) $source_data['entry_id'] : 0;

$form_id_str = is_scalar($form_id) ? (string) $form_id : '';
if ($form_id_str === '' || $form_id_str === '0') {
cpis_log_debug('Quill Forms adapter: form id missing — event dropped.', array('event_name' => $event_name));
return null;
}

$settings = $this->cpis_get_settings_cpis();
if (!empty($settings['form_ids']) && is_array($settings['form_ids'])) {
if (!in_array($form_id_str, array_map('strval', $settings['form_ids']), true)) {
return null;
}
}

$block_labels = $this->cpis_block_label_map_cpis((int) $form_id);

$contact = array();
$email = '';
foreach ($fields as $key => $answer) {
$field_id = (string) $key;

if (is_array($answer)) {
$answer = implode(', ', array_filter(array_map('strval', $answer)));
} elseif (is_object($answer)) {
$answer = method_exists($answer, '__toString') ? (string) $answer : json_encode($answer);
}
$value = is_string($answer) ? trim($answer) : (is_scalar($answer) ? (string) $answer : '');

$label_key = isset($block_labels[$field_id]) ? $block_labels[$field_id] : $field_id;
$contact[$label_key] = $value;
$contact[$field_id] = $value;

if ($email === '') {
$lower = strtolower($field_id . ' ' . $label_key);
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
cpis_log_debug('Quill Forms adapter: no email field — event dropped.', array(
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

public function cpis_on_quillforms_after_submission_cpis($arg1, $arg2 = null)
{
try {
$shape = $this->cpis_shape_submission_cpis($arg1, $arg2);
if ($shape === null) {
return;
}
$this->cpis_dispatch_cpis('form.submitted', $shape);
$this->cpis_dispatch_cpis('form.completed', $shape);
} catch (\Throwable $e) {
cpis_log_error('Quill Forms adapter callback threw (suppressed).', array('error' => $e->getMessage()));
}
}

public function cpis_on_quillforms_submission_created_cpis($arg1, $arg2 = null)
{
try {
$shape = $this->cpis_shape_submission_cpis($arg1, $arg2);
if ($shape === null) {
return;
}
$this->cpis_dispatch_cpis('form.submitted', $shape);
$this->cpis_dispatch_cpis('form.completed', $shape);
} catch (\Throwable $e) {
cpis_log_error('Quill Forms adapter callback threw (suppressed).', array('error' => $e->getMessage()));
}
}

private function cpis_shape_submission_cpis($a, $b)
{
$form_id = '';
$answers = array();
$entry_id = 0;

if (is_array($a)) {
$answers = $a;
foreach (array('form_id', 'formId', 'id') as $k) {
if (isset($a[$k]) && is_scalar($a[$k])) {
$form_id = (string) $a[$k];
break;
}
}
if (isset($a['entry_id']) && is_scalar($a['entry_id'])) {
$entry_id = (int) $a['entry_id'];
}

foreach (array('answers', 'data', 'fields') as $k) {
if (isset($a[$k]) && is_array($a[$k])) {
$answers = $a[$k];
break;
}
}
}

if (is_scalar($a)) {
$form_id = (string) $a;
}
if (is_array($b)) {
$answers = $b;
} elseif (is_scalar($b)) {
$entry_id = (int) $b;
}

if ($form_id === '' || $form_id === '0') {
return null;
}

return array(
'form_id' => $form_id,
'form_title' => $this->cpis_form_title_cpis($form_id),
'fields' => $answers,
'entry_id' => $entry_id,
);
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
return 'format-chat';
}

public function get_logo_url()
{
if (defined('CCSP_MAILER_PLUGIN_URL')) {
return CCSP_MAILER_PLUGIN_URL . 'assets/external/images/quillforms.png';
}

return '';
}

public function get_color()
{
return '#7b61ff';
}

public function get_author()
{
return __('Quill Forms', 'ccsp-mailer');
}

public function get_documentation_url()
{
return 'https://quillforms.com/docs/';
}

public function get_eligibility_reason()
{
if (!$this->is_installed()) {
return __('Quill Forms is not installed or not activated.', 'ccsp-mailer');
}
if (!$this->is_compatible()) {
return sprintf(
/* translators: 1: detected version, 2: required version */
__('Quill Forms %1$s detected — adapter requires %2$s or higher.', 'ccsp-mailer'),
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
if (!post_type_exists('quill_forms')) {
return array();
}
try {
$posts = get_posts(array(
'numberposts' => 200,
'post_type' => 'quill_forms',
'post_status' => array('publish'),
'orderby' => 'title',
'order' => 'ASC',
'no_found_rows'=> true,
));
} catch (\Throwable $e) {
cpis_log_error('Quill Forms get_forms() threw.', array('error' => $e->getMessage()));
return array();
}
if (!is_array($posts)) {
return array();
}
$out = array();
foreach ($posts as $p) {
$blocks = $this->cpis_read_blocks_cpis($p->ID);

$out[] = array(
'id' => (int) $p->ID,
'title' => $p->post_title !== ''
? $p->post_title
: sprintf(
/* translators: %d: Form ID */
__('Quill Form #%d', 'ccsp-mailer'),
$p->ID
),
'fields_count' => count($blocks),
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
$blocks = $this->cpis_read_blocks_cpis($form_id);
$out = array();
foreach ($blocks as $b) {
$id = isset($b['id']) ? (string) $b['id'] : '';
if ($id === '') {
continue;
}
$type = isset($b['type']) ? (string) $b['type'] : 'text';

if (in_array($type, array('welcome-screen', 'statement', 'section-break', 'group'), true)) {
continue;
}
$attrs = isset($b['attributes']) && is_array($b['attributes']) ? $b['attributes'] : array();
$label = '';
if (!empty($b['title'])) {
$label = (string) $b['title'];
} elseif (!empty($attrs['label'])) {
$label = (string) $attrs['label'];
} elseif (!empty($attrs['description'])) {
$label = (string) $attrs['description'];
}
if ($label === '') {
$label = $id;
}
$out[] = array(
'id' => $id,
'label' => $label,
'type' => $this->cpis_map_block_type_cpis($type),
'required' => !empty($attrs['required']),
);
}
return $out;
}

private function cpis_read_blocks_cpis($form_id)
{
$raw = null;
foreach (array('blocks', '_blocks', 'quillforms_blocks') as $mk) {
$m = get_post_meta($form_id, $mk, true);
if (is_array($m) && !empty($m)) {
$raw = $m;
break;
}
if (is_string($m) && $m !== '') {
$decoded = json_decode($m, true);
if (is_array($decoded)) {
$raw = $decoded;
break;
}
}
}
if (!is_array($raw)) {

$post = get_post($form_id);
if ($post && is_string($post->post_content) && trim($post->post_content) !== '') {
$decoded = json_decode($post->post_content, true);
if (is_array($decoded) && isset($decoded['blocks']) && is_array($decoded['blocks'])) {
$raw = $decoded['blocks'];
}
}
}
return is_array($raw) ? $raw : array();
}

private function cpis_block_label_map_cpis($form_id)
{
$map = array();
foreach ($this->cpis_read_blocks_cpis($form_id) as $b) {
$id = isset($b['id']) ? (string) $b['id'] : '';
if ($id === '') {
continue;
}
$label = '';
if (!empty($b['title'])) {
$label = (string) $b['title'];
} elseif (isset($b['attributes']['label']) && $b['attributes']['label'] !== '') {
$label = (string) $b['attributes']['label'];
}
if ($label !== '') {
$map[$id] = $label;
}
}
return $map;
}

private function cpis_map_block_type_cpis($type)
{
$map = array(
'email' => 'email',
'short-text' => 'text',
'long-text' => 'textarea',
'phone' => 'phone',
'number' => 'number',
'date' => 'date',
'website' => 'url',
'dropdown' => 'select',
'multiple-choice' => 'select',
'picture-choice' => 'select',
'yes-no' => 'radio',
'rating' => 'number',
'slider' => 'number',
'file-upload' => 'file',
);
return isset($map[$type]) ? $map[$type] : 'text';
}

private function cpis_form_title_cpis($form_id)
{
$form_id = (int) $form_id;
if ($form_id <= 0 || !function_exists('get_the_title')) {
return '';
}
$title = get_the_title($form_id);
return $title ? (string) $title : '';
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
cpis_log_error('Quill Forms adapter dispatch threw (suppressed).', array(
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