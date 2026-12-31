<?php

if (!defined('ABSPATH')) {
exit;
}

if (!class_exists('CCSP_Integration_Registry')) {

class CCSP_Integration_Registry
{

const VERSION = '1.0.0';

const ACTIVITY_SOURCE = 'ccsp_integration_registry';

const ACTIVITY_ACTOR = 'ccsp_integration_registry';

const ACTIVITY_ENTITY_TYPE = 'integration_registry';

const CATEGORY_LABELS = array(
'ecommerce' => 'E-Commerce',
'forms' => 'Forms',
'membership' => 'Membership',
'lms' => 'LMS',
'booking' => 'Booking',
'other' => 'Other',
);

private $catalog_cache;

private $categories_cache;

private $form_integrations_cache;

private static $instance = null;

private function __construct()
{

}

public static function instance()
{
if (null === self::$instance) {
self::$instance = new self();
}
return self::$instance;
}

public function cpis_flush_cache_cpis()
{
$this->catalog_cache = null;
$this->categories_cache = null;
$this->form_integrations_cache = null;
}

public function get_catalog()
{
if ($this->catalog_cache !== null) {
return $this->catalog_cache;
}

$manager = $this->cpis_get_manager_cpis();
$adapters = $manager ? $manager->get_all() : array();

$catalog = array();
foreach ($adapters as $id => $adapter) {
$card = $this->cpis_build_card_cpis($id, $adapter);
if ($card !== null) {
$catalog[$id] = $card;
}
}

uasort($catalog, function ($a, $b) {
$cat = strcmp($a['category'], $b['category']);
if ($cat !== 0) {
return $cat;
}
return strcasecmp($a['name'], $b['name']);
});

$this->catalog_cache = $catalog;
return $catalog;
}

public function get_integration_card($id)
{
$catalog = $this->get_catalog();
return isset($catalog[$id]) ? $catalog[$id] : null;
}

public function get_by_category($category_slug)
{
$catalog = $this->get_catalog();
$out = array();
foreach ($catalog as $id => $card) {
if ($card['category'] === $category_slug) {
$out[$id] = $card;
}
}
return $out;
}

public function get_form_integrations()
{
if ($this->form_integrations_cache !== null) {
return $this->form_integrations_cache;
}
$catalog = $this->get_catalog();
$out = array();
foreach ($catalog as $id => $card) {
if (!empty($card['supports_form_discovery'])) {
$out[$id] = $card;
}
}
$this->form_integrations_cache = $out;
return $out;
}

public function get_categories()
{
if ($this->categories_cache !== null) {
return $this->categories_cache;
}
$catalog = $this->get_catalog();
$counts = array();
foreach ($catalog as $card) {
$slug = $card['category'];
if (!isset($counts[$slug])) {
$counts[$slug] = 0;
}
$counts[$slug]++;
}
$out = array();
foreach ($counts as $slug => $count) {
$out[] = array(
'slug' => $slug,
'label' => isset(self::CATEGORY_LABELS[$slug]) ? self::CATEGORY_LABELS[$slug] : ucfirst($slug),
'count' => $count,
);
}
usort($out, function ($a, $b) {
return strcasecmp($a['label'], $b['label']);
});
$this->categories_cache = $out;
return $out;
}

public function search($query)
{
$q = $this->cpis_normalize_search_cpis($query);
if ($q === '') {
return array_values($this->get_catalog());
}
$catalog = $this->get_catalog();
$matches = array();
foreach ($catalog as $card) {
$haystack = $this->cpis_card_search_haystack_cpis($card);
if (mb_stripos($haystack, $q) !== false) {
$matches[] = $card;
}
}
return $matches;
}

public function get_subscription_form_picker()
{
$form_integrations = $this->get_form_integrations();

$external_integrations = array();
foreach ($form_integrations as $id => $card) {

$forms = array();
if (!empty($card['eligible'])) {
$forms = $this->get_forms_for_integration($id);
}
$forms_count = is_array($forms) ? count($forms) : 0;
$external_integrations[] = array_merge($card, array(
'forms' => $forms,
'forms_count' => $forms_count,

'selectable' => !empty($card['eligible']) && $forms_count > 0,
));
}

usort($external_integrations, function ($a, $b) {
if ($a['selectable'] !== $b['selectable']) {
return $a['selectable'] ? -1 : 1;
}
return strcasecmp($a['name'], $b['name']);
});

return array(
'native' => array(
'id' => 'native',
'label' => __('Native', 'ccsp-mailer'),
'description' => __('Use the built-in CloudCusp Mailer subscription form.', 'ccsp-mailer'),
'icon' => 'dashicons-email-alt',
'color' => '#2271b1',
'available' => true,
'selectable' => true,
),
'external' => array(
'id' => 'external',
'label' => __('External', 'ccsp-mailer'),
'description' => __('Connect a third-party form plugin and map its fields.', 'ccsp-mailer'),
'icon' => 'dashicons-share-alt',
'color' => '#00a32a',
'integrations' => $external_integrations,
'count' => count($external_integrations),
'eligible_count' => count(array_filter($external_integrations, function ($c) {
return !empty($c['eligible']);
})),
'selectable_count' => count(array_filter($external_integrations, function ($c) {
return !empty($c['selectable']);
})),
),
);
}

public function get_forms_for_integration($id)
{
$adapter = $this->cpis_get_adapter_cpis($id);
if (!$adapter) {
return array();
}
try {
if (!($adapter->supports_form_discovery())) {
return array();
}
$forms = $adapter->get_forms();
return is_array($forms) ? array_values($forms) : array();
} catch (\Throwable $e) {
cpis_log_error('get_forms() threw.', array('id' => $id, 'error' => $e->getMessage()));
return array();
}
}

public function get_form_fields_for_integration($id, $form_id)
{
$adapter = $this->cpis_get_adapter_cpis($id);
if (!$adapter) {
return array();
}
try {
if (!($adapter->supports_form_discovery())) {
return array();
}
$fields = $adapter->get_form_fields($form_id);
return is_array($fields) ? array_values($fields) : array();
} catch (\Throwable $e) {
cpis_log_error('get_form_fields() threw.', array(
'id' => $id,
'form_id' => $form_id,
'error' => $e->getMessage(),
));
return array();
}
}

public function get_logo_or_placeholder($id)
{
$card = $this->get_integration_card($id);
if ($card === null) {
return '';
}
if (!empty($card['logo_url'])) {
return $card['logo_url'];
}
return $this->cpis_make_svg_placeholder_cpis(
isset($card['name']) ? $card['name'] : $id,
isset($card['color']) ? $card['color'] : '#666666'
);
}

private function cpis_build_card_cpis($id, $adapter)
{

$name = $this->cpis_safe_cpis($adapter, 'get_name', $id);
$description = $this->cpis_safe_cpis($adapter, 'get_description', '');
$category = $this->cpis_safe_cpis($adapter, 'get_category', 'other');
$adapter_version= $this->cpis_safe_cpis($adapter, 'get_version', '1.0.0');

$icon = $this->cpis_safe_cpis($adapter, 'get_icon', 'plugins');
$logo_url = $this->cpis_safe_cpis($adapter, 'get_logo_url', '');
$color = $this->cpis_safe_cpis($adapter, 'get_color', '#666666');
$author = $this->cpis_safe_cpis($adapter, 'get_author', '');
$docs_url = $this->cpis_safe_cpis($adapter, 'get_documentation_url', '');

$installed = (bool) $this->cpis_safe_cpis($adapter, 'is_installed', false);
$compatible = (bool) $this->cpis_safe_cpis($adapter, 'is_compatible', false);
$plugin_version = (string) $this->cpis_safe_cpis($adapter, 'get_plugin_version', '');
$required_ver = (string) $this->cpis_safe_cpis($adapter, 'get_required_version', '');
$eligible = $installed && $compatible;
$eligibility = $eligible ? '' : (string) $this->cpis_safe_cpis($adapter, 'get_eligibility_reason', '');

$manager = $this->cpis_get_manager_cpis();
$enabled = $manager ? $manager->is_enabled($id) : false;
$active = $enabled && $eligible;

$supported = $this->cpis_safe_cpis($adapter, 'get_supported_events', array());
$supported_keys = is_array($supported) ? array_keys($supported) : array();

$supports_forms = (bool) $this->cpis_safe_cpis($adapter, 'supports_form_discovery', false);

$features = array('background_processing', 'field_mapping', 'custom_fields', 'retries', 'dedup');
if ($supports_forms) {
$features[] = 'form_discovery';
}
if (in_array('order.paid', $supported_keys, true) || in_array('order.created', $supported_keys, true)) {
$features[] = 'order_sync';
}
if (in_array('subscription.created', $supported_keys, true)) {
$features[] = 'subscription_sync';
}

$card = array(
'id' => $id,
'name' => $name,
'description' => $description,
'category' => $category,
'category_label' => isset(self::CATEGORY_LABELS[$category]) ? self::CATEGORY_LABELS[$category] : ucfirst($category),
'icon' => $icon,
'icon_class' => $this->cpis_icon_class_cpis($icon),
'logo_url' => $logo_url,
'logo_or_placeholder' => $this->cpis_make_svg_placeholder_cpis($name, $color, $logo_url),
'color' => $color,
'author' => $author,
'documentation_url' => $docs_url,
'adapter_version' => $adapter_version,
'plugin_version' => $plugin_version,
'required_version' => $required_ver,
'installed' => $installed,
'compatible' => $compatible,
'enabled' => $enabled,
'active' => $active,
'eligible' => $eligible,
'eligibility_reason' => $eligibility,
'supports_form_discovery' => $supports_forms,
'supported_events' => $supported_keys,
'supported_events_count' => count($supported_keys),
'features' => $features,
);

return $card;
}

private function cpis_get_manager_cpis()
{
if (class_exists('CCSP_Integration_Manager')) {
try {
return CCSP_Integration_Manager::instance();
} catch (\Throwable $e) {
cpis_log_error('Manager instance() threw.', array('error' => $e->getMessage()));
}
}
return null;
}

private function cpis_get_adapter_cpis($id)
{
$manager = $this->cpis_get_manager_cpis();
if (!$manager) {
return null;
}
return $manager->get($id);
}

private function cpis_safe_cpis($adapter, $method, $default = null)
{
try {
$r = call_user_func(array($adapter, $method));
return $r === null ? $default : $r;
} catch (\Throwable $e) {
cpis_log_error('Adapter method threw.', array(
'method' => $method,
'error' => $e->getMessage(),
));
return $default;
}
}

private function cpis_icon_class_cpis($icon)
{
if (!is_string($icon) || $icon === '') {
return 'dashicons-plugins';
}
if (strpos($icon, 'dashicons-') === 0 || strpos($icon, ' ') !== false) {
return $icon;
}
return 'dashicons-' . $icon;
}

private function cpis_make_svg_placeholder_cpis($name, $color, $logo_url = '')
{
if (!empty($logo_url) && is_string($logo_url)) {
return $logo_url;
}
$initial = $this->cpis_initial_cpis($name);
$safe_color = $this->cpis_safe_hex_cpis($color);
$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 64 64">'
. '<rect width="64" height="64" rx="12" ry="12" fill="' . $safe_color . '"/>'
. '<text x="32" y="42" font-family="Helvetica,Arial,sans-serif" font-size="32" font-weight="700" fill="#ffffff" text-anchor="middle">' . htmlspecialchars($initial, ENT_QUOTES | ENT_XML1) . '</text>'
. '</svg>';
return 'data:image/svg+xml,' . rawurlencode($svg);
}

private function cpis_initial_cpis($name)
{
$name = is_string($name) ? trim($name) : '';
if ($name === '') {
return '?';
}
for ($i = 0, $n = strlen($name); $i < $n; $i++) {
$ch = substr($name, $i, 1);
if (ctype_alpha($ch)) {
return strtoupper($ch);
}
}
return '?';
}

private function cpis_safe_hex_cpis($color)
{
if (!is_string($color)) {
return '#666666';
}
if (preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $color)) {
return $color;
}
return '#666666';
}

private function cpis_card_search_haystack_cpis(array $card)
{
$parts = array(
isset($card['name']) ? $card['name'] : '',
isset($card['description']) ? $card['description'] : '',
isset($card['category_label']) ? $card['category_label'] : '',
isset($card['category']) ? $card['category'] : '',
isset($card['author']) ? $card['author'] : '',
);

if (!empty($card['supported_events']) && is_array($card['supported_events'])) {
$parts = array_merge($parts, $card['supported_events']);
}
return $this->cpis_normalize_search_cpis(implode(' ', array_filter($parts)));
}

private function cpis_normalize_search_cpis($q)
{
if (!is_string($q)) {
return '';
}
$q = trim($q);
if ($q === '') {
return '';
}
return function_exists('mb_strtolower') ? mb_strtolower($q) : strtolower($q);
}
}
}