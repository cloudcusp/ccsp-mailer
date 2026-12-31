<?php

if (!defined('ABSPATH')) {
exit;
}

if (!class_exists('CCSP_Integration_FluentCart')) {

class CCSP_Integration_FluentCart implements CCSP_Integration_Interface
{

const VERSION = '1.0.0';

const REQUIRED_VERSION = '1.0.0';

const INTEGRATION_ID = 'fluentcart';

const ORDER_MODEL_CLASS = 'FluentCart\\Models\\Order';

private $hooks_registered = false;

private $status_cache = null;

public function get_id()
{
return self::INTEGRATION_ID;
}

public function get_name()
{
return __('FluentCart', 'ccsp-mailer');
}

public function get_description()
{
return __('Sync FluentCart customers, orders, payments and refunds with CloudCusp Mailer. Uses FluentCart documented hooks and model APIs.', 'ccsp-mailer');
}

public function get_version()
{
return self::VERSION;
}

public function get_category()
{
return 'ecommerce';
}

public function is_installed()
{

if (class_exists('FluentCart\\App\\App')) {
return true;
}
if (class_exists(self::ORDER_MODEL_CLASS)) {
return true;
}
if (function_exists('is_plugin_active')) {
return is_plugin_active('fluentcart/fluentcart.php');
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
if (defined('FLUENTCART_VERSION')) {
return (string) FLUENTCART_VERSION;
}
if (!function_exists('get_plugins')) {
return '';
}
$plugins = get_plugins();

foreach (array('fluentcart/fluentcart.php', 'fluentcart-pro/fluentcart-pro.php') as $slug) {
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
cpis_log_warning('FluentCart adapter: register_hooks() called but FluentCart is not active.', array());
return;
}

add_action('fluentcart/checkout/order_created', array($this, 'cpis_on_order_created_cpis'), 20, 1);
add_action('fluentcart/order/payment_completed', array($this, 'cpis_on_payment_complete_cpis'), 20, 1);
add_action('fluentcart/order/status_changed', array($this, 'cpis_on_order_status_changed_cpis'), 20, 3);
add_action('fluentcart/order/refunded', array($this, 'cpis_on_order_refunded_cpis'), 20, 2);

$this->hooks_registered = true;
cpis_log_debug('FluentCart adapter hooks registered.', array());
}

public function unregister_hooks()
{
if (!$this->hooks_registered) {
return;
}
remove_action('fluentcart/checkout/order_created', array($this, 'cpis_on_order_created_cpis'), 20);
remove_action('fluentcart/order/payment_completed', array($this, 'cpis_on_payment_complete_cpis'), 20);
remove_action('fluentcart/order/status_changed', array($this, 'cpis_on_order_status_changed_cpis'), 20);
remove_action('fluentcart/order/refunded', array($this, 'cpis_on_order_refunded_cpis'), 20);

$this->hooks_registered = false;
cpis_log_debug('FluentCart adapter hooks unregistered.', array());
}

public function get_supported_events()
{
return array(
'order.created' => array(
'label' => __('Order Created', 'ccsp-mailer'),
'source_hooks' => array('fluentcart/checkout/order_created'),
),
'order.paid' => array(
'label' => __('Order Paid', 'ccsp-mailer'),
'source_hooks' => array('fluentcart/order/payment_completed'),
),
'order.completed' => array(
'label' => __('Order Completed', 'ccsp-mailer'),
'source_hooks' => array('fluentcart/order/status_changed'),
),
'order.cancelled' => array(
'label' => __('Order Cancelled', 'ccsp-mailer'),
'source_hooks' => array('fluentcart/order/status_changed'),
),
'order.refunded' => array(
'label' => __('Order Refunded', 'ccsp-mailer'),
'source_hooks' => array('fluentcart/order/refunded'),
),
'product.purchased' => array(
'label' => __('Product Purchased', 'ccsp-mailer'),
'source_hooks' => array('fluentcart/order/payment_completed'),
),
);
}

public function get_default_field_mappings()
{
return array(
'email' => 'email',
'first_name' => 'first_name',
'last_name' => 'last_name',
'phone' => 'phone',
'company' => 'company',
'address_1' => 'address_1',
'address_2' => 'address_2',
'city' => 'city',
'state' => 'state',
'postcode' => 'postcode',
'country' => 'country',
);
}

public function get_source_fields()
{
return array(
'email' => array('label' => __('Email', 'ccsp-mailer'), 'type' => 'email'),
'first_name' => array('label' => __('First Name', 'ccsp-mailer'), 'type' => 'text'),
'last_name' => array('label' => __('Last Name', 'ccsp-mailer'), 'type' => 'text'),
'phone' => array('label' => __('Phone', 'ccsp-mailer'), 'type' => 'text'),
'company' => array('label' => __('Company', 'ccsp-mailer'), 'type' => 'text'),
'address_1' => array('label' => __('Address 1', 'ccsp-mailer'), 'type' => 'text'),
'address_2' => array('label' => __('Address 2', 'ccsp-mailer'), 'type' => 'text'),
'city' => array('label' => __('City', 'ccsp-mailer'), 'type' => 'text'),
'state' => array('label' => __('State', 'ccsp-mailer'), 'type' => 'text'),
'postcode' => array('label' => __('Postcode', 'ccsp-mailer'), 'type' => 'text'),
'country' => array('label' => __('Country', 'ccsp-mailer'), 'type' => 'text'),
);
}

public function get_settings_schema()
{
return array(
'create_contact_on_order' => array(
'type' => 'boolean',
'label' => __('Create contact when an order is placed', 'ccsp-mailer'),
'default' => true,
),
'update_contact_on_order' => array(
'type' => 'boolean',
'label' => __('Update existing contact on new orders', 'ccsp-mailer'),
'default' => true,
),
'capture_guest_checkout' => array(
'type' => 'boolean',
'label' => __('Capture guest checkout customers', 'ccsp-mailer'),
'default' => true,
),
'product_purchased_per_item' => array(
'type' => 'boolean',
'label' => __('Emit a product.purchased event for each line item', 'ccsp-mailer'),
'default' => true,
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
$order = $this->cpis_resolve_order_cpis($source_data);
if (!$order) {
cpis_log_debug('FluentCart adapter: order could not be resolved — event dropped.', array(
'event_name' => $event_name,
));
return null;
}

$order_id = $this->cpis_get_order_attr_cpis($order, 'id');
$email = $this->cpis_clean_cpis($this->cpis_get_order_attr_cpis($order, 'billing_email'));
if ($email === '') {

$email = $this->cpis_clean_cpis($this->cpis_get_order_attr_cpis($order, 'customer_email'));
}
if ($email === '') {
cpis_log_debug('FluentCart adapter: order has no email — event dropped.', array(
'event_name' => $event_name,
'order_id' => $order_id,
));
return null;
}

$contact = array(
'email' => $email,
'first_name' => $this->cpis_clean_cpis($this->cpis_get_order_attr_cpis($order, 'billing_first_name')),
'last_name' => $this->cpis_clean_cpis($this->cpis_get_order_attr_cpis($order, 'billing_last_name')),
'phone' => $this->cpis_clean_cpis($this->cpis_get_order_attr_cpis($order, 'billing_phone')),
'company' => $this->cpis_clean_cpis($this->cpis_get_order_attr_cpis($order, 'billing_company')),
'address_1' => $this->cpis_clean_cpis($this->cpis_get_order_attr_cpis($order, 'billing_address_1')),
'address_2' => $this->cpis_clean_cpis($this->cpis_get_order_attr_cpis($order, 'billing_address_2')),
'city' => $this->cpis_clean_cpis($this->cpis_get_order_attr_cpis($order, 'billing_city')),
'state' => $this->cpis_clean_cpis($this->cpis_get_order_attr_cpis($order, 'billing_state')),
'postcode' => $this->cpis_clean_cpis($this->cpis_get_order_attr_cpis($order, 'billing_postcode')),
'country' => $this->cpis_clean_cpis($this->cpis_get_order_attr_cpis($order, 'billing_country')),
);

$data = array(
'order_id' => (int) $order_id,
'order_key' => $this->cpis_clean_cpis($this->cpis_get_order_attr_cpis($order, 'order_key')),
'order_total' => (float) $this->cpis_get_order_attr_cpis($order, 'total'),
'currency' => $this->cpis_clean_cpis($this->cpis_get_order_attr_cpis($order, 'currency')),
'status' => $this->cpis_clean_cpis($this->cpis_get_order_attr_cpis($order, 'status')),
'payment_method'=> $this->cpis_clean_cpis($this->cpis_get_order_attr_cpis($order, 'payment_method')),
'customer_id' => (int) $this->cpis_get_order_attr_cpis($order, 'customer_id'),
);

if ($event_name === 'product.purchased') {
$items = $this->cpis_get_order_items_cpis($order);
$data['items'] = $items;
}

return array(
'event_id' => $this->cpis_make_event_id_cpis($order_id, $event_name),
'source' => self::INTEGRATION_ID,
'event_name' => $event_name,
'timestamp' => time(),
'contact' => $contact,
'data' => $data,
'source_record_id' => (string) $order_id,
'source_record_type'=> 'order',
'metadata' => array(
'order_status' => $data['status'],
),
);
}

public function cpis_on_order_created_cpis($order)
{
$this->cpis_dispatch_cpis('order.created', $order);
}

public function cpis_on_payment_complete_cpis($order)
{
$this->cpis_dispatch_cpis('order.paid', $order);
$settings = $this->cpis_get_settings_cpis();
if (!empty($settings['product_purchased_per_item']) || !isset($settings['product_purchased_per_item'])) {
$this->cpis_dispatch_cpis('product.purchased', $order);
}
}

public function cpis_on_order_status_changed_cpis($order, $old_status, $new_status)
{
if ($new_status === 'completed') {
$this->cpis_dispatch_cpis('order.completed', $order);
} elseif ($new_status === 'cancelled') {
$this->cpis_dispatch_cpis('order.cancelled', $order);
}
}

public function cpis_on_order_refunded_cpis($order, $refund = null)
{
$this->cpis_dispatch_cpis('order.refunded', $order);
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
return 'shopping-cart';
}

public function get_logo_url()
{

return '';
}

public function get_color()
{
return '#ff6b35';
}

public function get_author()
{
return __('FluentCart / WPManageNinja', 'ccsp-mailer');
}

public function get_documentation_url()
{
return 'https://fluentcart.com/docs/';
}

public function get_eligibility_reason()
{
if (!$this->is_installed()) {
return __('FluentCart is not installed or not activated.', 'ccsp-mailer');
}
if (!$this->is_compatible()) {
return sprintf(
/* translators: 1: detected version, 2: required version */
__('FluentCart %1$s detected — adapter requires %2$s or higher.', 'ccsp-mailer'),
$this->get_plugin_version(),
self::REQUIRED_VERSION
);
}
return '';
}

public function supports_form_discovery()
{
return false;
}

public function get_forms()
{
return array();
}

public function get_form_fields($form_id)
{
return array();
}

private function cpis_resolve_order_cpis($source)
{

if (is_object($source) && (is_a($source, self::ORDER_MODEL_CLASS) || method_exists($source, 'getAttribute'))) {
return $source;
}

$id = 0;
if (is_int($source) || (is_string($source) && ctype_digit($source))) {
$id = (int) $source;
} elseif (is_array($source) && !empty($source['id'])) {
$id = (int) $source['id'];
}
if ($id <= 0) {
return null;
}
if (!class_exists(self::ORDER_MODEL_CLASS)) {
return null;
}
try {
$cls = self::ORDER_MODEL_CLASS;

if (function_exists('fluentcart_get_order')) {
$order = fluentcart_get_order($id);
if ($order) {
return $order;
}
}
if (method_exists($cls, 'find')) {
return call_user_func(array($cls, 'find'), $id);
}
} catch (\Throwable $e) {
cpis_log_debug('FluentCart order resolution threw.', array('order_id' => $id, 'error' => $e->getMessage()));
}
return null;
}

private function cpis_get_order_attr_cpis($order, $key)
{
if (!is_object($order)) {
return '';
}

if (isset($order->$key)) {
return $order->$key;
}

if (method_exists($order, 'getAttribute')) {
try {
$v = $order->getAttribute($key);
if (null !== $v) {
return $v;
}
} catch (\Throwable $e) {}
}

$accessor = 'get' . str_replace(' ', '', ucwords(str_replace('_', ' ', $key)));
if (method_exists($order, $accessor)) {
try {
return call_user_func(array($order, $accessor));
} catch (\Throwable $e) {}
}

if ($order instanceof \ArrayAccess && isset($order[$key])) {
return $order[$key];
}
return '';
}

private function cpis_get_order_items_cpis($order)
{
$items = array();

if (method_exists($order, 'getItems')) {
try {
$raw = $order->getItems();
} catch (\Throwable $e) {
$raw = array();
}
} elseif (method_exists($order, 'items')) {
try {
$raw = $order->items();
} catch (\Throwable $e) {
$raw = array();
}
} else {
$raw = $this->cpis_get_order_attr_cpis($order, 'items');
if (!is_array($raw)) {
$raw = array();
}
}
foreach ($raw as $item) {
$items[] = array(
'product_id' => (int) $this->cpis_get_order_attr_cpis($item, 'product_id'),
'product_name' => $this->cpis_clean_cpis($this->cpis_get_order_attr_cpis($item, 'title')),
'quantity' => (int) $this->cpis_get_order_attr_cpis($item, 'quantity'),
'subtotal' => (float) $this->cpis_get_order_attr_cpis($item, 'subtotal'),
);
}
return $items;
}

private function cpis_make_event_id_cpis($order_id, $event_name)
{
return self::INTEGRATION_ID . ':' . $event_name . ':' . (int) $order_id . ':' . substr(md5(self::INTEGRATION_ID . '|' . $event_name . '|' . (int) $order_id), 0, 8);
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
cpis_log_error('FluentCart adapter dispatch threw (suppressed).', array(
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

private function cpis_clean_cpis($v)
{
return is_string($v) ? trim($v) : (is_scalar($v) ? (string) $v : '');
}
}
}