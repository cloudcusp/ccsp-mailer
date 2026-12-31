<?php

if (!defined('ABSPATH')) {
exit;
}

if (!class_exists('CCSP_Integration_SureForms')) {

class CCSP_Integration_SureForms implements CCSP_Integration_Interface
{

const VERSION = '1.1.0';

const REQUIRED_VERSION = '1.0.0';

const INTEGRATION_ID = 'sureforms';

const BLOCK_PREFIX = 'srfm/';

const HELPER_CLASS = 'SRFM\Inc\Helper';

private $hooks_registered = false;

private $status_cache = null;

private $field_map_cache = array();

public function get_id()
{
return self::INTEGRATION_ID;
}

public function get_name()
{
return __('SureForms', 'ccsp-mailer');
}

public function get_description()
{
return __('Sync SureForms submissions as contacts in CloudCusp Mailer. Discovers every SureForms form via its Gutenberg block fields and maps them per-form through the canonical srfm_submission_accepted hook.', 'ccsp-mailer');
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
if (defined('SUREFORMS_VERSION')) {
return true;
}
if (defined('SRFM_FORMS_POST_TYPE') && post_type_exists(SRFM_FORMS_POST_TYPE)) {
return true;
}
if (class_exists('SRFM\Inc\Helper') || class_exists('SRFM\Inc\Admin_Ajax')) {
return true;
}
if (class_exists('SureForms') || class_exists('SRFM_Bootstrap')) {
return true;
}
if (function_exists('is_plugin_active') && is_plugin_active('sureforms/sureforms.php')) {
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
if (defined('SUREFORMS_VERSION')) {
return (string) SUREFORMS_VERSION;
}
if (!function_exists('get_plugins')) {
return '';
}
$plugins = get_plugins();
if (isset($plugins['sureforms/sureforms.php']['Version'])) {
return (string) $plugins['sureforms/sureforms.php']['Version'];
}

foreach ($plugins as $file => $data) {
if (strpos($file, 'sureforms') === 0 && isset($data['Version'])) {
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
cpis_log_warning('SureForms adapter: register_hooks() called but SureForms is not active.', array());
return;
}
add_action('srfm_submission_accepted', array($this, 'cpis_on_srfm_submission_accepted_cpis'), 10, 3);
$this->hooks_registered = true;
cpis_log_debug('SureForms adapter hooks registered.', array(
'hooks' => array('srfm_submission_accepted'),
));
}

public function unregister_hooks()
{
if (!$this->hooks_registered) {
return;
}
remove_action('srfm_submission_accepted', array($this, 'cpis_on_srfm_submission_accepted_cpis'), 10);
$this->hooks_registered = false;
cpis_log_debug('SureForms adapter hooks unregistered.', array());
}

public function get_supported_events()
{
return array(
'form.submitted' => array(
'label' => __('Form Submitted', 'ccsp-mailer'),
'source_hooks' => array('srfm_submission_accepted'),
),
'form.completed' => array(
'label' => __('Form Completed', 'ccsp-mailer'),
'source_hooks' => array('srfm_submission_accepted'),
),
);
}

public function get_default_field_mappings()
{
return array(

'email' => 'email',
'phone' => 'phone',
'input' => 'first_name',
'textarea' => 'notes',
'url' => 'website',

'name' => 'first_name',
'full_name' => 'first_name',
'first_name' => 'first_name',
'last_name' => 'last_name',
'message' => 'notes',
'comments' => 'notes',
);
}

public function get_source_fields()
{
return array(
'email' => array('label' => __('Email', 'ccsp-mailer'), 'type' => 'email'),
'input' => array('label' => __('Text / Name', 'ccsp-mailer'), 'type' => 'text'),
'phone' => array('label' => __('Phone', 'ccsp-mailer'), 'type' => 'phone'),
'textarea' => array('label' => __('Textarea', 'ccsp-mailer'), 'type' => 'textarea'),
'url' => array('label' => __('URL', 'ccsp-mailer'), 'type' => 'text'),
'number' => array('label' => __('Number', 'ccsp-mailer'), 'type' => 'text'),
'dropdown' => array('label' => __('Dropdown', 'ccsp-mailer'), 'type' => 'text'),
'multi-choice' => array('label' => __('Multi Choice', 'ccsp-mailer'), 'type' => 'text'),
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
'label' => __('Restrict to specific SureForms form IDs (empty = all forms)', 'ccsp-mailer'),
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
cpis_log_debug('SureForms adapter: source_data is not an array — event dropped.', array('event_name' => $event_name));
return null;
}
$form_id = isset($source_data['form_id']) ? $source_data['form_id'] : 0;
$entry_id = isset($source_data['entry_id']) ? (int) $source_data['entry_id'] : 0;
$form_title = isset($source_data['form_title']) ? (string) $source_data['form_title'] : '';
$fields = isset($source_data['fields']) && is_array($source_data['fields']) ? $source_data['fields'] : array();

$form_id_str = is_scalar($form_id) ? (string) $form_id : '';
if ($form_id_str === '' || $form_id_str === '0') {
cpis_log_debug('SureForms adapter: form id missing — event dropped.', array('event_name' => $event_name));
return null;
}

$settings = $this->cpis_get_settings_cpis();
if (!empty($settings['form_ids']) && is_array($settings['form_ids'])) {
if (!in_array($form_id_str, array_map('strval', $settings['form_ids']), true)) {
return null;
}
}

$field_map = $this->cpis_get_form_field_map_cpis((int) $form_id_str);

$contact = array();
$raw_by_slug = array();
$email = '';

foreach ($fields as $key => $value) {

$skey = is_scalar($key) ? (string) $key : '';
if ($skey === '' || in_array($skey, array('form_id', 'form-id', 'entry_id', 'form_title', 'form_name', 'data', 'fields', 'success', 'message', 'to_emails', 'srfm-honeypot-field'), true)) {
continue;
}

$flat = $this->cpis_flatten_value_cpis($value);
if ($flat === '' && !is_array($value)) {

}

$resolved = $this->cpis_resolve_block_id_cpis($skey, $field_map);
$field_meta = $resolved !== '' && isset($field_map[$resolved]) ? $field_map[$resolved] : null;
$slug = $field_meta ? $field_meta['slug'] : '';
$label = $field_meta ? $field_meta['label'] : '';

if ($resolved !== '') {
if (!isset($contact[$resolved]) || $flat !== '') {
$contact[$resolved] = $flat;
}
}

if ($slug !== '' && !isset($raw_by_slug[$slug])) {
$raw_by_slug[$slug] = $flat;
}

if ($label !== '' && $label !== $resolved && !isset($contact[$label])) {
$contact[$label] = $flat;
}

if (!isset($contact[$skey])) {
$contact[$skey] = $flat;
}

if ($email === '' && is_string($flat) && is_email($flat)) {
if ($slug === 'email' || strpos(strtolower($skey), 'email') !== false || stripos($label, 'email') !== false) {
$email = $flat;
}
}
}

foreach ($raw_by_slug as $k => $v) {
if (!isset($contact[$k])) {
$contact[$k] = $v;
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
} else {
if (!isset($contact['email'])) {
$contact['email'] = $email;
}
}

$require_email = isset($settings['require_email']) ? (bool) $settings['require_email'] : true;
if ($email === '' && $require_email) {
cpis_log_debug('SureForms adapter: no email field — event dropped.', array(
'event_name' => $event_name,
'form_id' => $form_id_str,
));
return null;
}

if ($form_title === '' && function_exists('get_the_title') && is_numeric($form_id_str)) {
$form_title = (string) get_the_title((int) $form_id_str);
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

public function cpis_on_srfm_submission_accepted_cpis($entry_id, $form_id, $form_data)
{
try {
$entry_id = (int) $entry_id;
$form_id = (int) $form_id;

cpis_log_debug('SureForms srfm_submission_accepted hook reached adapter.', array(
'form_id' => $form_id,
'entry_id' => $entry_id,
'has_data' => is_array($form_data),
));

if ($form_id <= 0) {
cpis_log_debug('SureForms srfm_submission_accepted callback missing form_id.', array());
return;
}

$form_title = '';
if (function_exists('get_the_title')) {
$form_title = (string) get_the_title($form_id);
}

$source = array(
'form_id' => $form_id,
'entry_id' => $entry_id,
'form_title' => $form_title,
'fields' => is_array($form_data) ? $form_data : array(),
);

$this->cpis_dispatch_cpis('form.submitted', $source);
$this->cpis_dispatch_cpis('form.completed', $source);

} catch (\Throwable $e) {
cpis_log_error('SureForms srfm_submission_accepted callback threw.', array('error' => $e->getMessage()));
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
return 'feedback';
}

public function get_logo_url()
{
return '';
}

public function get_color()
{
return '#6a4dff';
}

public function get_author()
{
return __('SureForms / Sure Feedback', 'ccsp-mailer');
}

public function get_documentation_url()
{
return 'https://sureforms.com/docs-category/developer-docs/action-hooks/';
}

public function get_eligibility_reason()
{
if (!$this->is_installed()) {
return __('SureForms is not installed or not activated.', 'ccsp-mailer');
}
if (!$this->is_compatible()) {
return sprintf(
/* translators: 1: detected version, 2: required version */
__('SureForms %1$s detected — adapter requires %2$s or higher.', 'ccsp-mailer'),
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
$cpt = defined('SRFM_FORMS_POST_TYPE') ? SRFM_FORMS_POST_TYPE : 'sureforms_form';
if (!post_type_exists($cpt)) {
return array();
}
try {
$posts = get_posts(array(
'numberposts' => 200,
'post_type' => $cpt,
'post_status' => array('publish', 'draft', 'private'),
'orderby' => 'title',
'order' => 'ASC',
'no_found_rows'=> true,
));
} catch (\Throwable $e) {
cpis_log_error('SureForms get_forms() threw.', array('error' => $e->getMessage()));
return array();
}
if (!is_array($posts)) {
return array();
}
$out = array();
foreach ($posts as $p) {
$fields = $this->cpis_read_form_fields_cpis($p->ID);

$out[] = array(
'id' => (int) $p->ID,
'title' => $p->post_title !== ''
? $p->post_title
: sprintf(
/* translators: %d: Form ID */
__('SureForms #%d', 'ccsp-mailer'),
$p->ID
),
'fields_count' => count($fields),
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
return $this->cpis_read_form_fields_cpis($form_id);
}

private function cpis_read_form_fields_cpis($form_id)
{
$form_id = (int) $form_id;
if ($form_id <= 0 || !function_exists('parse_blocks')) {

return array();
}
$post = get_post($form_id);
if (!($post instanceof WP_Post) || !is_string($post->post_content) || trim($post->post_content) === '') {
return array();
}

try {
$blocks = parse_blocks($post->post_content);
} catch (\Throwable $e) {
cpis_log_error('SureForms parse_blocks() threw.', array('form_id' => $form_id, 'error' => $e->getMessage()));
return array();
}
if (!is_array($blocks)) {
return array();
}

return $this->cpis_collect_fields_from_blocks_cpis($blocks);
}

private function cpis_collect_fields_from_blocks_cpis(array $blocks)
{
$out = array();
foreach ($blocks as $block) {
if (!is_array($block) || empty($block['blockName'])) {

if (is_array($block) && !empty($block['innerBlocks']) && is_array($block['innerBlocks'])) {
$out = array_merge($out, $this->cpis_collect_fields_from_blocks_cpis($block['innerBlocks']));
}
continue;
}

$name = (string) $block['blockName'];

if (strpos($name, self::BLOCK_PREFIX) !== 0) {

if (!empty($block['innerBlocks']) && is_array($block['innerBlocks'])) {
$out = array_merge($out, $this->cpis_collect_fields_from_blocks_cpis($block['innerBlocks']));
}
continue;
}

$attrs = isset($block['attrs']) && is_array($block['attrs']) ? $block['attrs'] : array();

if (in_array($name, array('srfm/sform', 'srfm/html', 'srfm/inlinebutton', 'srfm/gdpr', 'srfm/payment', 'srfm/payment-history'), true)) {
if (!empty($block['innerBlocks']) && is_array($block['innerBlocks'])) {
$out = array_merge($out, $this->cpis_collect_fields_from_blocks_cpis($block['innerBlocks']));
}
continue;
}

$block_id = $this->cpis_attr_cpis($attrs, array('block_id', 'blockId', 'id'));
if ($block_id === '') {

if (!empty($block['innerBlocks']) && is_array($block['innerBlocks'])) {
$out = array_merge($out, $this->cpis_collect_fields_from_blocks_cpis($block['innerBlocks']));
}
continue;
}

$slug = $this->cpis_attr_cpis($attrs, array('slug', 'fieldSlug'));
$label = $this->cpis_attr_cpis($attrs, array('label', 'field_label', 'fieldLabel'));
$req = $this->cpis_attr_cpis($attrs, array('required', 'isRequired'));

if ($slug === '') {
$slug = substr($name, strlen(self::BLOCK_PREFIX));
}
if ($label === '') {
$label = $slug;
}

$out[] = array(
'id' => (string) $block_id,
'label' => (string) $label,
'type' => $this->cpis_map_field_type_cpis($slug),
'required' => (bool) $req,
);

if (!empty($block['innerBlocks']) && is_array($block['innerBlocks'])) {
$out = array_merge($out, $this->cpis_collect_fields_from_blocks_cpis($block['innerBlocks']));
}
}
return $out;
}

private function cpis_attr_cpis(array $attrs, array $keys)
{
foreach ($keys as $k) {
if (isset($attrs[$k])) {
if (is_scalar($attrs[$k])) {
$v = (string) $attrs[$k];
if ($v !== '') {
return $v;
}
}
}
}
return '';
}

private function cpis_map_field_type_cpis($slug)
{
$map = array(
'email' => 'email',
'phone' => 'phone',
'textarea' => 'textarea',
'input' => 'text',
'url' => 'text',
'website' => 'text',
'number' => 'text',
'dropdown' => 'text',
'multi-choice' => 'text',
'checkbox' => 'text',
'radio' => 'text',
'address' => 'text',
'date' => 'text',
'time' => 'text',
'hidden' => 'text',
'rating' => 'text',
'scale' => 'text',
);
$slug = (string) $slug;
return isset($map[$slug]) ? $map[$slug] : 'text';
}

private function cpis_resolve_block_id_cpis($key, array $field_map)
{
$key = is_scalar($key) ? (string) $key : '';
if ($key === '' || empty($field_map)) {
return '';
}

if (isset($field_map[$key])) {
return $key;
}

if (class_exists(self::HELPER_CLASS) && method_exists(self::HELPER_CLASS, 'get_block_id_from_key')) {
try {
$bid = call_user_func(array(self::HELPER_CLASS, 'get_block_id_from_key'), $key);
if (is_string($bid) && $bid !== '' && isset($field_map[$bid])) {
return $bid;
}
} catch (\Throwable $e) {

}
}

$best = '';
foreach ($field_map as $bid => $meta) {
if ($bid === '' || strpos($key, $bid) === false) {
continue;
}
$slug = isset($meta['slug']) ? $meta['slug'] : '';
if ($slug !== '' && strpos($key, $slug) !== false) {
return $bid;
}
if ($best === '') {
$best = $bid;
}
}
return $best;
}

private function cpis_get_form_field_map_cpis($form_id)
{
$form_id = (int) $form_id;
if ($form_id <= 0) {
return array();
}
if (isset($this->field_map_cache[$form_id])) {
return $this->field_map_cache[$form_id];
}
$map = array();

$fields = $this->cpis_read_form_fields_raw_cpis($form_id);
foreach ($fields as $f) {
$map[(string) $f['id']] = array(
'type' => $f['type'],
'label' => $f['label'],
'slug' => isset($f['slug']) ? $f['slug'] : $f['type'],
);
}
return $this->field_map_cache[$form_id] = $map;
}

private function cpis_read_form_fields_raw_cpis($form_id)
{
$form_id = (int) $form_id;
if ($form_id <= 0 || !function_exists('parse_blocks')) {
return array();
}
$post = get_post($form_id);
if (!($post instanceof WP_Post) || !is_string($post->post_content) || trim($post->post_content) === '') {
return array();
}
try {
$blocks = parse_blocks($post->post_content);
} catch (\Throwable $e) {
return array();
}
if (!is_array($blocks)) {
return array();
}
return $this->cpis_collect_fields_from_blocks_raw_cpis($blocks);
}

private function cpis_collect_fields_from_blocks_raw_cpis(array $blocks)
{
$out = array();
foreach ($blocks as $block) {
if (!is_array($block) || empty($block['blockName'])) {
if (is_array($block) && !empty($block['innerBlocks']) && is_array($block['innerBlocks'])) {
$out = array_merge($out, $this->cpis_collect_fields_from_blocks_raw_cpis($block['innerBlocks']));
}
continue;
}
$name = (string) $block['blockName'];
if (strpos($name, self::BLOCK_PREFIX) !== 0) {
if (!empty($block['innerBlocks']) && is_array($block['innerBlocks'])) {
$out = array_merge($out, $this->cpis_collect_fields_from_blocks_raw_cpis($block['innerBlocks']));
}
continue;
}
$attrs = isset($block['attrs']) && is_array($block['attrs']) ? $block['attrs'] : array();
if (in_array($name, array('srfm/sform', 'srfm/html', 'srfm/inlinebutton', 'srfm/gdpr', 'srfm/payment', 'srfm/payment-history'), true)) {
if (!empty($block['innerBlocks']) && is_array($block['innerBlocks'])) {
$out = array_merge($out, $this->cpis_collect_fields_from_blocks_raw_cpis($block['innerBlocks']));
}
continue;
}
$block_id = $this->cpis_attr_cpis($attrs, array('block_id', 'blockId', 'id'));
if ($block_id === '') {
if (!empty($block['innerBlocks']) && is_array($block['innerBlocks'])) {
$out = array_merge($out, $this->cpis_collect_fields_from_blocks_raw_cpis($block['innerBlocks']));
}
continue;
}
$slug = $this->cpis_attr_cpis($attrs, array('slug', 'fieldSlug'));
$label = $this->cpis_attr_cpis($attrs, array('label', 'field_label', 'fieldLabel'));
$req = $this->cpis_attr_cpis($attrs, array('required', 'isRequired'));
if ($slug === '') {
$slug = substr($name, strlen(self::BLOCK_PREFIX));
}
if ($label === '') {
$label = $slug;
}
$out[] = array(
'id' => (string) $block_id,
'label' => (string) $label,
'type' => $this->cpis_map_field_type_cpis($slug),
'slug' => (string) $slug,
'required' => (bool) $req,
);
if (!empty($block['innerBlocks']) && is_array($block['innerBlocks'])) {
$out = array_merge($out, $this->cpis_collect_fields_from_blocks_raw_cpis($block['innerBlocks']));
}
}
return $out;
}

private function cpis_flatten_value_cpis($value)
{
if (is_string($value) || is_int($value) || is_float($value)) {
return trim((string) $value);
}
if (!is_array($value)) {
return '';
}
$flat = array();
$this->cpis_collect_values_cpis($value, $flat);
return implode(', ', array_filter($flat));
}

private function cpis_collect_values_cpis(array $arr, array &$out)
{
foreach ($arr as $v) {
if (is_array($v)) {
$this->cpis_collect_values_cpis($v, $out);
} elseif (is_scalar($v) && (string) $v !== '') {
$out[] = (string) $v;
}
}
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
cpis_log_error('SureForms adapter dispatch threw (suppressed).', array(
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