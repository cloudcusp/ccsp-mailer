<?php

if (!defined('ABSPATH')) {
exit;
}

if (!class_exists('CCSP_Integration_MetForm')) {

class CCSP_Integration_MetForm implements CCSP_Integration_Interface
{

const VERSION = '1.0.0';

const REQUIRED_VERSION = '1.0.0';

const INTEGRATION_ID = 'metform';

private $hooks_registered = false;

private $status_cache = null;

public function get_id()
{
return self::INTEGRATION_ID;
}

public function get_name()
{
return __('MetForm', 'ccsp-mailer');
}

public function get_description()
{
return __('Sync MetForm submissions as contacts in CloudCusp Mailer. Discovers every MetForm form and maps its input fields per-form.', 'ccsp-mailer');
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
if (defined('METFORM_VERSION')) {
return true;
}
if (class_exists('\MetForm\Plugin') || class_exists('MetForm_Plugin')) {
return true;
}
if (function_exists('is_plugin_active') && is_plugin_active('metform/metform.php')) {
return true;
}
if (function_exists('post_type_exists') && (post_type_exists('metform-form') || post_type_exists('metform_form'))) {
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
if (defined('METFORM_VERSION')) {
return (string) METFORM_VERSION;
}
if (!function_exists('get_plugins')) {
return '';
}
$plugins = get_plugins();
if (isset($plugins['metform/metform.php']['Version'])) {
return (string) $plugins['metform/metform.php']['Version'];
}
foreach ($plugins as $file => $data) {
if (strpos($file, 'metform') === 0 && isset($data['Version'])) {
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
cpis_log_warning('MetForm adapter: register_hooks() called but MetForm is not active.', array());
return;
}

add_action('metform/entries/after_insert', array($this, 'cpis_on_metform_entries_after_insert_cpis'), 10, 4);
add_action('metform/entries/submit/integrations', array($this, 'cpis_on_metform_submit_integrations_cpis'), 10, 2);

$this->hooks_registered = true;
cpis_log_debug('MetForm adapter hooks registered.', array(
'hooks' => array('metform/entries/after_insert', 'metform/entries/submit/integrations'),
));
}

public function unregister_hooks()
{
if (!$this->hooks_registered) {
return;
}
remove_action('metform/entries/after_insert', array($this, 'cpis_on_metform_entries_after_insert_cpis'), 10);
remove_action('metform/entries/submit/integrations', array($this, 'cpis_on_metform_submit_integrations_cpis'), 10);
$this->hooks_registered = false;
cpis_log_debug('MetForm adapter hooks unregistered.', array());
}

public function get_supported_events()
{
return array(
'form.submitted' => array(
'label' => __('Form Submitted', 'ccsp-mailer'),
'source_hooks' => array('metform/entries/after_insert', 'metform/entries/submit/integrations'),
),
'form.completed' => array(
'label' => __('Form Completed', 'ccsp-mailer'),
'source_hooks' => array('metform/entries/after_insert', 'metform/entries/submit/integrations'),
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
'label' => __('Restrict to specific MetForm form IDs (empty = all forms)', 'ccsp-mailer'),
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
cpis_log_debug('MetForm adapter: source_data is not an array — event dropped.', array('event_name' => $event_name));
return null;
}
$form_id = isset($source_data['form_id']) ? $source_data['form_id'] : 0;
$form_title = isset($source_data['form_title']) ? (string) $source_data['form_title'] : '';
$fields = isset($source_data['fields']) && is_array($source_data['fields']) ? $source_data['fields'] : array();
$entry_id = isset($source_data['entry_id']) ? (int) $source_data['entry_id'] : 0;

$form_id_str = is_scalar($form_id) ? (string) $form_id : '';
if ($form_id_str === '' || $form_id_str === '0') {
cpis_log_debug('MetForm adapter: form id missing — event dropped.', array('event_name' => $event_name));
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
if (in_array($field_id, array('form_id', 'entry_id', 'form_title', 'form_data', 'fields', 'data'), true)) {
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
cpis_log_debug('MetForm adapter: no email field — event dropped.', array(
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

public function cpis_on_metform_entries_after_insert_cpis($entry_id, $form_id, $form_data = null, $form_settings = null)
{
try {
cpis_log_debug('MetForm after_insert hook reached adapter.', array(
'entry_id' => $entry_id,
'form_id' => $form_id,
));
if (!is_scalar($form_id) || (int) $form_id <= 0) {
cpis_log_debug('MetForm after_insert callback missing form_id.', array());
return;
}
if (!is_array($form_data)) {
cpis_log_debug('MetForm after_insert callback has no form_data.', array());
return;
}
$shape = array(
'form_id' => (string) $form_id,
'form_title' => $this->cpis_form_title_cpis($form_id),
'fields' => $form_data,
'entry_id' => (int) $entry_id,
);
$this->cpis_dispatch_cpis('form.submitted', $shape);
$this->cpis_dispatch_cpis('form.completed', $shape);
} catch (\Throwable $e) {
cpis_log_error('MetForm after_insert callback threw.', array('error' => $e->getMessage()));
}
}

public function cpis_on_metform_submit_integrations_cpis($response, $context = null)
{
try {
if (!is_array($context)) {
return;
}
if (!isset($context['form_id']) || !is_scalar($context['form_id'])) {
return;
}
$form_id = (int) $context['form_id'];
if ($form_id <= 0) {
return;
}
$form_settings = isset($context['form_settings']) && is_array($context['form_settings'])
? $context['form_settings']
: array();

if (isset($form_settings['store_entries']) && (int) $form_settings['store_entries'] === 1) {
return;
}
$form_data = isset($context['form_data']) && is_array($context['form_data'])
? $context['form_data']
: (isset($context['fields']) && is_array($context['fields']) ? $context['fields'] : array());
cpis_log_debug('MetForm submit/integrations hook reached adapter without stored entry.', array(
'form_id' => $form_id,
));
$shape = array(
'form_id' => (string) $form_id,
'form_title' => $this->cpis_form_title_cpis($form_id),
'fields' => $form_data,
'entry_id' => 0,
);
$this->cpis_dispatch_cpis('form.submitted', $shape);
$this->cpis_dispatch_cpis('form.completed', $shape);
} catch (\Throwable $e) {
cpis_log_error('MetForm submit/integrations callback threw.', array('error' => $e->getMessage()));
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
return '#f02b7f';
}

public function get_author()
{
return __('MetForm / Wpmet', 'ccsp-mailer');
}

public function get_documentation_url()
{
return 'https://wpmet.com/doc/getting-started-with-metform/';
}

public function get_eligibility_reason()
{
if (!$this->is_installed()) {
return __('MetForm is not installed or not activated.', 'ccsp-mailer');
}
if (!$this->is_compatible()) {
return sprintf(
/* translators: 1: detected version, 2: required version */
__('MetForm %1$s detected — adapter requires %2$s or higher.', 'ccsp-mailer'),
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
$cpt = $this->cpis_form_cpt_cpis();
if ($cpt === '' || !post_type_exists($cpt)) {
return array();
}
try {
$posts = get_posts(array(
'numberposts' => 200,
'post_type' => $cpt,
'post_status' => array('publish'),
'orderby' => 'title',
'order' => 'ASC',
'no_found_rows'=> true,
));
} catch (\Throwable $e) {
cpis_log_error('MetForm get_forms() threw.', array('error' => $e->getMessage()));
return array();
}
if (!is_array($posts)) {
return array();
}
$out = array();
foreach ($posts as $p) {
$fields = $this->get_form_fields($p->ID);

$out[] = array(
'id' => (int) $p->ID,
'title' => $p->post_title !== ''
? $p->post_title
: sprintf(
/* translators: %d: Form ID */
__('MetForm #%d', 'ccsp-mailer'),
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

$elementor_data = get_post_meta($form_id, '_elementor_data', true);
if (is_string($elementor_data) && $elementor_data !== '') {
$decoded = json_decode($elementor_data, true);
if (is_array($decoded)) {
$fields = $this->cpis_extract_mf_fields_cpis($decoded);
if (!empty($fields)) {
return $fields;
}
}
}

if (class_exists('\\MetForm\\Core\\FormBuilder\\Document\\Repository')) {
$repository_fields = \MetForm\Core\FormBuilder\Document\Repository::get_fields($form_id);
if (is_array($repository_fields)) {
$fields = $this->cpis_extract_repository_fields_cpis($repository_fields);
if (!empty($fields)) {
return $fields;
}
}
}

$document = get_post_meta($form_id, '_metform_builder_document', true);
if (is_array($document) && isset($document['elements']) && is_array($document['elements'])) {
$fields = $this->cpis_extract_block_fields_cpis($document['elements']);
if (!empty($fields)) {
return $fields;
}
}
return array();
}

private function cpis_form_cpt_cpis()
{
foreach (array('metform-form', 'metform_form') as $cpt) {
if (post_type_exists($cpt)) {
return $cpt;
}
}
return 'metform-form';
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

private function cpis_extract_mf_fields_cpis(array $elements)
{
$out = array();
foreach ($elements as $el) {
if (!is_array($el)) {
continue;
}
$wt = isset($el['widgetType']) ? (string) $el['widgetType'] : '';
$el_id = isset($el['id']) ? (string) $el['id'] : '';

if ($wt !== '' && strpos($wt, 'mf-') === 0) {
$control = substr($wt, 3);

if (in_array($control, array(
'btn', 'button', 'submit',
'recaptcha', 'simple-captcha', 'hcaptcha', 'turnstile',
'html', 'hidden', 'shortcode',
'section-break', 'section_break', 'divider',
'action-hook', 'action_hook', 'progress-bar', 'progress_bar',
'form-info', 'form_info', 'summary', 'simple-message', 'simple_message',
'calculation', 'payment-method', 'payment_method',
'next-step', 'next_step', 'prev-step', 'prev_step',
), true)) {
continue;
}
$settings = isset($el['settings']) && is_array($el['settings']) ? $el['settings'] : array();
$label = '';
foreach (array('mf_input_label', '_label', 'label', 'mf_input_placeholder') as $lk) {
if (!empty($settings[$lk])) {
$label = (string) $settings[$lk];
break;
}
}
$field_name = '';
foreach (array('mf_input_name', 'name', 'mf_input_id') as $nk) {
if (!empty($settings[$nk])) {
$field_name = (string) $settings[$nk];
break;
}
}
$id = $field_name !== '' ? $field_name : $el_id;
if ($id === '') {
continue;
}
if ($label === '') {
$label = $id;
}
$out[] = array(
'id' => $id,
'label' => $label,
'type' => $this->cpis_map_mf_type_cpis($control),
'required' => !empty($settings['mf_input_required']) || !empty($settings['required']),
);
}
if (isset($el['elements']) && is_array($el['elements'])) {
$out = array_merge($out, $this->cpis_extract_mf_fields_cpis($el['elements']));
}
}
return $out;
}

private function cpis_extract_repository_fields_cpis(array $repository_fields)
{
$out = array();
foreach ($repository_fields as $field_id => $field) {
if (!is_array($field) && !is_object($field)) {
continue;
}
$get = function ($key, $default = '') use ($field) {
if (is_object($field)) {
return isset($field->{$key}) ? $field->{$key} : $default;
}
return isset($field[$key]) ? $field[$key] : $default;
};
$id = (string) $field_id;
if ($id === '' || is_numeric($id)) {

$id = '';
}
foreach (array('name', 'mf_input_name', 'mf_input_id') as $nk) {
$val = $get($nk);
if (!empty($val)) {
$id = (string) $val;
break;
}
}
if ($id === '') {
continue;
}
$widget_type = (string) $get('widgetType', '');
if (!$widget_type) {
$widget_type = (string) $get('type', '');
}
$control = $this->cpis_normalize_block_type_cpis($widget_type);
if (in_array($control, array(
'button', 'submit', 'title', 'subtitle', 'paragraph',
'container', 'multistep', 'multi-step', 'summary',
'simplecaptcha', 'simple-captcha', 'recaptcha', 'captcha',
'hcaptcha', 'turnstile', 'html', 'hidden', 'divider',
'section-break', 'shortcode', 'action-hook', 'progress-bar',
'form-info', 'message', 'message-display',
), true)) {
continue;
}
$label = '';
foreach (array('label', 'mf_input_label', '_label', 'placeholder', 'mf_input_placeholder') as $lk) {
$val = $get($lk);
if (!empty($val)) {
$label = (string) $val;
break;
}
}
if ($label === '') {
$label = $id;
}
$req = $get('mf_input_required', null);
$required = ($req === 'yes' || $req === true)
|| !empty($get('required', false));
$out[] = array(
'id' => $id,
'label' => $label,
'type' => $this->cpis_map_mf_type_cpis($control),
'required' => (bool) $required,
);
}
return $out;
}

private function cpis_extract_block_fields_cpis(array $elements)
{
$out = array();
foreach ($elements as $el) {
if (!is_array($el)) {
continue;
}

foreach (array('elements', 'children') as $container_key) {
if (!empty($el[$container_key]) && is_array($el[$container_key])) {
$out = array_merge($out, $this->cpis_extract_block_fields_cpis($el[$container_key]));
}
}
$raw_type = isset($el['type']) ? (string) $el['type'] : '';
if ($raw_type === '') {
continue;
}
$type = $this->cpis_normalize_block_type_cpis($raw_type);

if (in_array($type, array(
'button', 'submit', 'title', 'subtitle', 'paragraph',
'container', 'multistep', 'multi-step', 'summary',
'simplecaptcha', 'simple-captcha', 'recaptcha', 'captcha',
'hcaptcha', 'turnstile', 'html', 'hidden', 'divider',
'section-break', 'shortcode', 'action-hook', 'progress-bar',
'form-info', 'message', 'message-display',
), true)) {
continue;
}

$settings = array();
if (isset($el['props']) && is_array($el['props'])) {
$settings = $el['props'];
} else {
foreach (array('attributes', 'settings', 'attrs') as $sk) {
if (isset($el[$sk]) && is_array($el[$sk])) {
$settings = $el[$sk];
break;
}
}
}
if (empty($settings)) {
$settings = $el;
}

$field_name = '';
foreach (array('name', 'mf_input_name', 'mf_input_id') as $nk) {
if (!empty($settings[$nk])) {
$field_name = (string) $settings[$nk];
break;
}
}
if ($field_name === '') {
continue;
}
$label = '';
foreach (array('label', 'mf_input_label', '_label', 'placeholder', 'mf_input_placeholder') as $lk) {
if (!empty($settings[$lk])) {
$label = (string) $settings[$lk];
break;
}
}
if ($label === '') {
$label = $field_name;
}
$required = false;
if (!empty($settings['required'])) {
$required = true;
}
if (!empty($settings['mf_input_required'])) {
$required = $settings['mf_input_required'] === true
|| $settings['mf_input_required'] === 'yes';
}
$out[] = array(
'id' => $field_name,
'label' => $label,
'type' => $this->cpis_map_mf_type_cpis($type),
'required' => $required,
);
}
return $out;
}

private function cpis_normalize_block_type_cpis($type)
{
$t = strtolower((string) $type);
foreach (array('metform/', 'metform-', 'mf-', 'mf_') as $pfx) {
if (strpos($t, $pfx) === 0) {
$t = substr($t, strlen($pfx));
break;
}
}
return $t;
}

private function cpis_map_mf_type_cpis($control)
{
$map = array(
'email' => 'email',
'text' => 'text',
'input' => 'text',
'number' => 'number',
'tel' => 'phone',
'telephone' => 'phone',
'phone' => 'phone',
'textarea' => 'textarea',
'message' => 'textarea',
'url' => 'url',
'urlinput' => 'url',
'url-input' => 'url',
'url_input' => 'url',
'date' => 'date',
'time' => 'time',
'select' => 'select',
'radio' => 'radio',
'checkbox' => 'checkbox',
'switch' => 'checkbox',
'switchfield' => 'checkbox',
'switch-field' => 'checkbox',
'switch_field' => 'checkbox',
'optin' => 'checkbox',
'gdprconsent' => 'checkbox',
'gdpr-consent' => 'checkbox',
'gdpr_consent' => 'checkbox',
'gdrpconsent' => 'checkbox',
'gdrp-consent' => 'checkbox',
'listing-optin' => 'checkbox',
'listing_optin' => 'checkbox',
'listingoptin' => 'checkbox',
'multiselect' => 'multiselect',
'multi-select' => 'multiselect',
'range' => 'number',
'rangeslider' => 'number',
'range-slider' => 'number',
'range_slider' => 'number',
'rating' => 'number',
'password' => 'text',
'file-upload' => 'file',
'file_upload' => 'file',
'fileupload' => 'file',
'file' => 'file',
'listing-fname' => 'text',
'listing_fname' => 'text',
'firstnamelisting' => 'text',
'firstname-listing' => 'text',
'listing-lname' => 'text',
'listing_lname' => 'text',
'lastnamelisting' => 'text',
'lastname-listing' => 'text',
);
return isset($map[$control]) ? $map[$control] : 'text';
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
cpis_log_error('MetForm adapter dispatch threw (suppressed).', array(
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