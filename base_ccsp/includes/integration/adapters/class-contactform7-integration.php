<?php

if (!defined('ABSPATH')) {
exit;
}

if (!class_exists('CCSP_Integration_ContactForm7')) {

class CCSP_Integration_ContactForm7 implements CCSP_Integration_Interface
{

const VERSION = '1.0.0';

const REQUIRED_VERSION = '5.5.0';

const INTEGRATION_ID = 'contactform7';

private $hooks_registered = false;

private $status_cache = null;

public function get_id()
{
return self::INTEGRATION_ID;
}

public function get_name()
{
return __('Contact Form 7', 'ccsp-mailer');
}

public function get_description()
{
return __('Sync Contact Form 7 submissions as contacts in CloudCusp Mailer. Discoverable forms + per-form field mapping via the CF7 API.', 'ccsp-mailer');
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
if (class_exists('WPCF7_ContactForm')) {
return true;
}
if (function_exists('wpcf7')) {
return true;
}
if (defined('WPCF7_VERSION')) {
return true;
}
if (function_exists('is_plugin_active')) {
return is_plugin_active('contact-form-7/wp-contact-form-7.php');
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
if (defined('WPCF7_VERSION')) {
return (string) WPCF7_VERSION;
}
if (!function_exists('get_plugins')) {
return '';
}
$plugins = get_plugins();
if (isset($plugins['contact-form-7/wp-contact-form-7.php']['Version'])) {
return (string) $plugins['contact-form-7/wp-contact-form-7.php']['Version'];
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
cpis_log_warning('Contact Form 7 adapter: register_hooks() called but Contact Form 7 is not active.', array());
return;
}

add_action('wpcf7_submit', array($this, 'cpis_on_wpcf7_submit_cpis'), 20, 2);

$this->hooks_registered = true;
cpis_log_debug('Contact Form 7 adapter hooks registered.', array());
}

public function unregister_hooks()
{
if (!$this->hooks_registered) {
return;
}
remove_action('wpcf7_submit', array($this, 'cpis_on_wpcf7_submit_cpis'), 20);
$this->hooks_registered = false;
cpis_log_debug('Contact Form 7 adapter hooks unregistered.', array());
}

public function get_supported_events()
{
return array(
'form.submitted' => array(
'label' => __('Form Submitted', 'ccsp-mailer'),
'source_hooks' => array('wpcf7_submit'),
),
'form.completed' => array(
'label' => __('Form Completed', 'ccsp-mailer'),
'source_hooks' => array('wpcf7_submit'),
),
);
}

public function get_default_field_mappings()
{

return array(
'your-email' => 'email',
'your-name' => 'first_name',
'your-first-name' => 'first_name',
'your-last-name' => 'last_name',
'your-phone' => 'phone',
'your-subject' => 'notes',
'your-message' => 'notes',
);
}

public function get_source_fields()
{
return array(
'your-email' => array('label' => __('Email', 'ccsp-mailer'), 'type' => 'email'),
'your-name' => array('label' => __('Name', 'ccsp-mailer'), 'type' => 'text'),
'your-first-name' => array('label' => __('First Name', 'ccsp-mailer'), 'type' => 'text'),
'your-last-name' => array('label' => __('Last Name', 'ccsp-mailer'), 'type' => 'text'),
'your-phone' => array('label' => __('Phone', 'ccsp-mailer'), 'type' => 'text'),
'your-subject' => array('label' => __('Subject', 'ccsp-mailer'), 'type' => 'text'),
'your-message' => array('label' => __('Message', 'ccsp-mailer'), 'type' => 'textarea'),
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
cpis_log_debug('Contact Form 7 adapter: source_data is not an array — event dropped.', array('event_name' => $event_name));
return null;
}
$form_obj = isset($source_data['form']) ? $source_data['form'] : null;
$posted = isset($source_data['posted_data']) && is_array($source_data['posted_data']) ? $source_data['posted_data'] : array();
$submission_id = isset($source_data['submission_id']) ? (int) $source_data['submission_id'] : 0;

$form_id = 0;
$form_title = '';
if (is_object($form_obj) && method_exists($form_obj, 'id')) {
try {
$form_id = (int) $form_obj->id();
$form_title = method_exists($form_obj, 'title') ? (string) $form_obj->title() : '';
} catch (\Throwable $e) {}
}
if ($form_id <= 0) {
cpis_log_debug('Contact Form 7 adapter: form id missing — event dropped.', array('event_name' => $event_name));
return null;
}

$settings = $this->cpis_get_settings_cpis();
if (!empty($settings['form_ids']) && is_array($settings['form_ids'])) {
if (!in_array($form_id, array_map('intval', $settings['form_ids']), true)) {
return null;
}
}

$contact = array();
$email = '';
foreach ($posted as $name => $value) {
if (is_array($value)) {
$value = implode(', ', array_filter(array_map('strval', $value)));
}
$value = is_string($value) ? trim($value) : (is_scalar($value) ? (string) $value : '');
$contact[$name] = $value;

if ($email === '') {
$lower = strtolower((string) $name);
if ((strpos($lower, 'email') !== false) && is_email($value)) {
$email = $value;
}
}
}

if ($email === '') {
foreach ($posted as $v) {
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
if ($email === '') {
if ($require_email) {
cpis_log_debug('Contact Form 7 adapter: no email field — event dropped.', array(
'event_name' => $event_name,
'form_id' => $form_id,
));
return null;
}
}

return array(
'event_id' => $this->cpis_make_event_id_cpis($form_id, $submission_id, $event_name),
'source' => self::INTEGRATION_ID,
'event_name' => $event_name,
'timestamp' => time(),
'contact' => $contact,
'data' => array(
'form_id' => $form_id,
'form_title' => $form_title,
'submission_id' => $submission_id,
),
'source_record_id' => $submission_id > 0 ? (string) $submission_id : (string) $form_id . ':' . time(),
'source_record_type'=> 'form_entry',
'metadata' => array(
'form_id' => $form_id,
'form_title'=> $form_title,
),
);
}

public function cpis_on_wpcf7_submit_cpis($contact_form, $result)
{
try {
$status = isset($result['status']) ? (string) $result['status'] : '';
if ($status !== 'mail_sent') {
return;
}

$posted = array();
$submission_id = 0;
if (class_exists('WPCF7_Submission') && method_exists('WPCF7_Submission', 'get_instance')) {
$submission = WPCF7_Submission::get_instance();
if ($submission) {
if (method_exists($submission, 'get_posted_data')) {
$posted = (array) $submission->get_posted_data();
}

if (method_exists($submission, 'posted_data_id')) {
$submission_id = (int) $submission->posted_data_id();
}
}
}

$source = array(
'form' => $contact_form,
'posted_data' => $posted,
'submission_id' => $submission_id,
);
$this->cpis_dispatch_cpis('form.submitted', $source);
$this->cpis_dispatch_cpis('form.completed', $source);
} catch (\Throwable $e) {
cpis_log_error('Contact Form 7 adapter callback threw (suppressed).', array('error' => $e->getMessage()));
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
return 'email';
}

public function get_logo_url()
{
if (defined('CCSP_MAILER_PLUGIN_URL')) {
return CCSP_MAILER_PLUGIN_URL . 'assets/external/images/contact.png';
}

return '';
}

public function get_color()
{
return '#2e3b4e';
}

public function get_author()
{
return __('Contact Form 7 / Takayuki Miyoshi', 'ccsp-mailer');
}

public function get_documentation_url()
{
return 'https://contactform7.com/docs/';
}

public function get_eligibility_reason()
{
if (!$this->is_installed()) {
return __('Contact Form 7 is not installed or not activated.', 'ccsp-mailer');
}
if (!$this->is_compatible()) {
return sprintf(
/* translators: 1: detected version, 2: required version */
__('Contact Form 7 %1$s detected — adapter requires %2$s or higher.', 'ccsp-mailer'),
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
if (!$this->is_installed() || !class_exists('WPCF7_ContactForm') || !method_exists('WPCF7_ContactForm', 'find')) {
return array();
}
try {
$forms = WPCF7_ContactForm::find();
} catch (\Throwable $e) {
cpis_log_error('Contact Form 7 get_forms() threw.', array('error' => $e->getMessage()));
return array();
}
if (!is_array($forms)) {
return array();
}
$out = array();
foreach ($forms as $cf) {
if (!is_object($cf) || !method_exists($cf, 'id') || !method_exists($cf, 'title')) {
continue;
}
try {
$id = (int) $cf->id();
$title = (string) $cf->title();
} catch (\Throwable $e) {
continue;
}
if ($id <= 0) {
continue;
}
$fields_count = 0;
if (method_exists($cf, 'scan_form_tags')) {
try {
$tags = $cf->scan_form_tags();
if (is_array($tags)) {
$fields_count = count($tags);
}
} catch (\Throwable $e) {}
}

$out[] = array(
'id' => $id,
'title' => $title !== ''
? $title
: sprintf(
/* translators: %d: Form ID */
__('Contact Form 7 #%d', 'ccsp-mailer'),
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
if ($form_id <= 0 || !class_exists('WPCF7_ContactForm') || !method_exists('WPCF7_ContactForm', 'get_instance')) {
return array();
}
try {
$cf = WPCF7_ContactForm::get_instance($form_id);
} catch (\Throwable $e) {
cpis_log_error('Contact Form 7 get_form_fields() threw.', array('form_id' => $form_id, 'error' => $e->getMessage()));
return array();
}
if (!$cf || !method_exists($cf, 'scan_form_tags')) {
return array();
}
try {
$tags = $cf->scan_form_tags();
} catch (\Throwable $e) {
return array();
}
if (!is_array($tags)) {
return array();
}
$out = array();
foreach ($tags as $tag) {

$f = is_object($tag) ? get_object_vars($tag) : (array) $tag;
$name = isset($f['name']) ? (string) $f['name'] : '';
$type = isset($f['type']) ? (string) $f['type'] : '';
$basetype = isset($f['basetype']) ? (string) $f['basetype'] : '';
if ($name === '') {
continue;
}

if (in_array($basetype, array('submit', 'acceptance'), true)) {
continue;
}

$required = substr($type, -1) === '*';

$label = '';
if (isset($f['labels']) && is_array($f['labels'])) {
foreach ($f['labels'] as $l) {
if (is_string($l) && trim($l) !== '') {
$label = trim($l);
break;
}
}
}
if ($label === '') {
$label = $name;
}
$out[] = array(
'id' => $name,
'label' => $label,
'type' => $basetype !== '' ? $basetype : ($required ? substr($type, 0, -1) : $type),
'required' => $required,
);
}
return $out;
}

private function cpis_make_event_id_cpis($form_id, $submission_id, $event_name)
{
$rec = $submission_id > 0 ? 's' . (int) $submission_id : 'f' . (int) $form_id . ':' . time();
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
cpis_log_error('Contact Form 7 adapter dispatch threw (suppressed).', array(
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