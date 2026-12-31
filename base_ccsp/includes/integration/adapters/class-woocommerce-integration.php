<?php

if (!defined('ABSPATH')) {
exit;
}

if (!class_exists('CCSP_Integration_WooCommerce')) {

class CCSP_Integration_WooCommerce implements CCSP_Integration_Interface
{

const VERSION = '1.0.0';

const REQUIRED_WC_VERSION = '6.0.0';

const INTEGRATION_ID = 'woocommerce';

private $hooks_registered = false;

private $status_cache = null;

public function get_id()
{
return self::INTEGRATION_ID;
}

public function get_name()
{
return __('WooCommerce', 'ccsp-mailer');
}

public function get_description()
{
return __('Sync WooCommerce customers, orders, payments and refunds with CloudCusp Mailer. Uses official WooCommerce CRUD APIs (HPOS-compatible).', 'ccsp-mailer');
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

if (function_exists('WC') && WC() instanceof \WooCommerce) {
return true;
}

if (class_exists('WooCommerce')) {
return true;
}

if (function_exists('is_plugin_active')) {
return is_plugin_active('woocommerce/woocommerce.php');
}
return false;
}

public function is_compatible()
{
$version = $this->get_plugin_version();
if ($version === '') {
return false;
}
return version_compare($version, self::REQUIRED_WC_VERSION, '>=');
}

public function get_plugin_version()
{
if (defined('WC_VERSION')) {
return (string) WC_VERSION;
}

if (!function_exists('get_plugins')) {
return '';
}
$plugins = get_plugins();
if (isset($plugins['woocommerce/woocommerce.php']['Version'])) {
return (string) $plugins['woocommerce/woocommerce.php']['Version'];
}
return '';
}

public function get_required_version()
{
return self::REQUIRED_WC_VERSION;
}

public function register_hooks()
{
if ($this->hooks_registered) {
return;
}
if (!$this->is_installed()) {
cpis_log_warning('WooCommerce adapter: register_hooks() called but WooCommerce is not active.', array());
return;
}

add_action('woocommerce_checkout_order_created', array($this, 'cpis_on_order_created_cpis'), 20, 1);
add_action('woocommerce_payment_complete', array($this, 'cpis_on_payment_complete_cpis'), 20, 1);
add_action('woocommerce_order_status_completed', array($this, 'cpis_on_order_completed_cpis'), 20, 1);
add_action('woocommerce_order_status_cancelled', array($this, 'cpis_on_order_cancelled_cpis'), 20, 1);
add_action('woocommerce_order_fully_refunded', array($this, 'cpis_on_order_refunded_cpis'), 20, 2);

if (class_exists('WC_Subscriptions')) {
add_action('woocommerce_scheduled_subscription_trial_end', array($this, 'cpis_on_subscription_created_cpis'), 20, 1);
add_action('woocommerce_scheduled_subscription_payment', array($this, 'cpis_on_subscription_renewed_cpis'), 20, 1);
add_action('woocommerce_subscription_status_cancelled', array($this, 'cpis_on_subscription_cancelled_cpis'), 20, 1);
}

$this->hooks_registered = true;
cpis_log_debug('WooCommerce adapter hooks registered.', array());
}

public function unregister_hooks()
{
if (!$this->hooks_registered) {
return;
}
remove_action('woocommerce_checkout_order_created', array($this, 'cpis_on_order_created_cpis'), 20);
remove_action('woocommerce_payment_complete', array($this, 'cpis_on_payment_complete_cpis'), 20);
remove_action('woocommerce_order_status_completed', array($this, 'cpis_on_order_completed_cpis'), 20);
remove_action('woocommerce_order_status_cancelled', array($this, 'cpis_on_order_cancelled_cpis'), 20);
remove_action('woocommerce_order_fully_refunded', array($this, 'cpis_on_order_refunded_cpis'), 20);

if (class_exists('WC_Subscriptions')) {
remove_action('woocommerce_scheduled_subscription_trial_end', array($this, 'cpis_on_subscription_created_cpis'), 20);
remove_action('woocommerce_scheduled_subscription_payment', array($this, 'cpis_on_subscription_renewed_cpis'), 20);
remove_action('woocommerce_subscription_status_cancelled', array($this, 'cpis_on_subscription_cancelled_cpis'), 20);
}

$this->hooks_registered = false;
cpis_log_debug('WooCommerce adapter hooks unregistered.', array());
}

public function get_supported_events()
{
$events = array(
'order.created' => array(
'label' => __('Order Created', 'ccsp-mailer'),
'source_hooks' => array('woocommerce_checkout_order_created'),
),
'order.paid' => array(
'label' => __('Order Paid', 'ccsp-mailer'),
'source_hooks' => array('woocommerce_payment_complete'),
),
'order.completed' => array(
'label' => __('Order Completed', 'ccsp-mailer'),
'source_hooks' => array('woocommerce_order_status_completed'),
),
'order.cancelled' => array(
'label' => __('Order Cancelled', 'ccsp-mailer'),
'source_hooks' => array('woocommerce_order_status_cancelled'),
),
'order.refunded' => array(
'label' => __('Order Refunded', 'ccsp-mailer'),
'source_hooks' => array('woocommerce_order_fully_refunded'),
),
'product.purchased' => array(
'label' => __('Product Purchased', 'ccsp-mailer'),
'source_hooks' => array('woocommerce_payment_complete'),
),
'subscription.created' => array(
'label' => __('Subscription Created', 'ccsp-mailer'),
'source_hooks' => array('woocommerce_scheduled_subscription_trial_end'),
),
'subscription.renewed' => array(
'label' => __('Subscription Renewed', 'ccsp-mailer'),
'source_hooks' => array('woocommerce_scheduled_subscription_payment'),
),
'subscription.cancelled'=> array(
'label' => __('Subscription Cancelled', 'ccsp-mailer'),
'source_hooks' => array('woocommerce_subscription_status_cancelled'),
),
);

if (!class_exists('WC_Subscriptions')) {
unset($events['subscription.created']);
unset($events['subscription.renewed']);
unset($events['subscription.cancelled']);
}
return $events;
}

public function get_default_field_mappings()
{
return array(
'billing_email' => 'email',
'billing_first_name' => 'first_name',
'billing_last_name' => 'last_name',
'billing_phone' => 'phone',
'billing_company' => 'company',
'billing_address_1' => 'address_1',
'billing_address_2' => 'address_2',
'billing_city' => 'city',
'billing_state' => 'state',
'billing_postcode' => 'postcode',
'billing_country' => 'country',
);
}

public function get_source_fields()
{
return array(
'billing_email' => array('label' => __('Billing Email', 'ccsp-mailer'), 'type' => 'email'),
'billing_first_name' => array('label' => __('Billing First Name', 'ccsp-mailer'), 'type' => 'text'),
'billing_last_name' => array('label' => __('Billing Last Name', 'ccsp-mailer'), 'type' => 'text'),
'billing_phone' => array('label' => __('Billing Phone', 'ccsp-mailer'), 'type' => 'text'),
'billing_company' => array('label' => __('Billing Company', 'ccsp-mailer'), 'type' => 'text'),
'billing_address_1' => array('label' => __('Billing Address 1', 'ccsp-mailer'), 'type' => 'text'),
'billing_address_2' => array('label' => __('Billing Address 2', 'ccsp-mailer'), 'type' => 'text'),
'billing_city' => array('label' => __('Billing City', 'ccsp-mailer'), 'type' => 'text'),
'billing_state' => array('label' => __('Billing State', 'ccsp-mailer'), 'type' => 'text'),
'billing_postcode' => array('label' => __('Billing Postcode', 'ccsp-mailer'), 'type' => 'text'),
'billing_country' => array('label' => __('Billing Country', 'ccsp-mailer'), 'type' => 'text'),
'shipping_first_name'=> array('label' => __('Shipping First Name', 'ccsp-mailer'), 'type' => 'text'),
'shipping_last_name' => array('label' => __('Shipping Last Name', 'ccsp-mailer'), 'type' => 'text'),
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
cpis_log_debug('WooCommerce adapter: order could not be resolved — event dropped.', array(
'event_name' => $event_name,
));
return null;
}

$email = $this->cpis_clean_cpis($order->get_billing_email());
if ($email === '') {

cpis_log_debug('WooCommerce adapter: order has no billing email — event dropped.', array(
'event_name' => $event_name,
'order_id' => $order->get_id(),
));
return null;
}

$contact = array(
'billing_email' => $email,
'billing_first_name' => $this->cpis_clean_cpis($order->get_billing_first_name()),
'billing_last_name' => $this->cpis_clean_cpis($order->get_billing_last_name()),
'billing_phone' => $this->cpis_clean_cpis($order->get_billing_phone()),
'billing_company' => $this->cpis_clean_cpis($order->get_billing_company()),
'billing_address_1' => $this->cpis_clean_cpis($order->get_billing_address_1()),
'billing_address_2' => $this->cpis_clean_cpis($order->get_billing_address_2()),
'billing_city' => $this->cpis_clean_cpis($order->get_billing_city()),
'billing_state' => $this->cpis_clean_cpis($order->get_billing_state()),
'billing_postcode' => $this->cpis_clean_cpis($order->get_billing_postcode()),
'billing_country' => $this->cpis_clean_cpis($order->get_billing_country()),
);

$data = array(
'order_id' => (int) $order->get_id(),
'order_key' => $this->cpis_clean_cpis($order->get_order_key()),
'order_total' => (float) $order->get_total(),
'currency' => $this->cpis_clean_cpis($order->get_currency()),
'status' => $this->cpis_clean_cpis($order->get_status()),
'payment_method'=> $this->cpis_clean_cpis($order->get_payment_method()),
'customer_id' => (int) $order->get_customer_id(),
'is_guest' => $order->get_customer_id() === 0,
);

if ($event_name === 'product.purchased') {
$items = array();
foreach ($order->get_items() as $item) {
$product = method_exists($item, 'get_product') ? $item->get_product() : null;
$items[] = array(
'product_id' => $product ? (int) $product->get_id() : 0,
'product_name' => $this->cpis_clean_cpis($item->get_name()),
'quantity' => (int) $item->get_quantity(),
'subtotal' => (float) method_exists($item, 'get_subtotal') ? $item->get_subtotal() : 0,
);
}
$data['items'] = $items;
}

return array(
'event_id' => $this->cpis_make_event_id_cpis($order->get_id(), $event_name),
'source' => self::INTEGRATION_ID,
'event_name' => $event_name,
'timestamp' => time(),
'contact' => $contact,
'data' => $data,
'source_record_id' => (string) $order->get_id(),
'source_record_type'=> 'order',
'metadata' => array(
'order_status' => $data['status'],
'is_guest' => $data['is_guest'],
),
);
}

public function cpis_on_order_created_cpis($order_id)
{
$this->cpis_dispatch_cpis('order.created', $order_id);
}

public function cpis_on_payment_complete_cpis($order_id)
{
$this->cpis_dispatch_cpis('order.paid', $order_id);

$settings = $this->cpis_get_settings_cpis();
if (!empty($settings['product_purchased_per_item']) || !isset($settings['product_purchased_per_item'])) {
$this->cpis_dispatch_cpis('product.purchased', $order_id);
}
}

public function cpis_on_order_completed_cpis($order_id)
{
$this->cpis_dispatch_cpis('order.completed', $order_id);
}

public function cpis_on_order_cancelled_cpis($order_id)
{
$this->cpis_dispatch_cpis('order.cancelled', $order_id);
}

public function cpis_on_order_refunded_cpis($order_id, $refund = null)
{
$this->cpis_dispatch_cpis('order.refunded', $order_id);
}

public function cpis_on_subscription_created_cpis($subscription_id)
{
$this->cpis_dispatch_cpis('subscription.created', $subscription_id);
}

public function cpis_on_subscription_renewed_cpis($subscription_id)
{
$this->cpis_dispatch_cpis('subscription.renewed', $subscription_id);
}

public function cpis_on_subscription_cancelled_cpis($subscription)
{
$id = is_object($subscription) && method_exists($subscription, 'get_id') ? $subscription->get_id() : 0;
if ($id) {
$this->cpis_dispatch_cpis('subscription.cancelled', $id);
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
'hpos_enabled' => $this->cpis_is_hpos_enabled_cpis(),
'hooks_registered'=> $this->hooks_registered,
);
}

public function get_icon()
{
return 'cart';
}

public function get_logo_url()
{

return '';
}

public function get_color()
{
return '#7f54b3';
}

public function get_author()
{
return __('WooCommerce / Automattic', 'ccsp-mailer');
}

public function get_documentation_url()
{
return 'https://woocommerce.com/documentation/';
}

public function get_eligibility_reason()
{
if (!$this->is_installed()) {
return __('WooCommerce is not installed or not activated.', 'ccsp-mailer');
}
if (!$this->is_compatible()) {
return sprintf(
/* translators: 1: detected version, 2: required version */
__('WooCommerce %1$s detected — adapter requires %2$s or higher.', 'ccsp-mailer'),
$this->get_plugin_version(),
self::REQUIRED_WC_VERSION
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
if ($source instanceof \WC_Order) {
return $source;
}
$id = 0;
if (is_int($source) || (is_string($source) && ctype_digit($source))) {
$id = (int) $source;
} elseif (is_object($source) && method_exists($source, 'get_id')) {
$id = (int) $source->get_id();
}
if ($id <= 0 || !function_exists('wc_get_order')) {
return null;
}
try {
$order = wc_get_order($id);
return ($order instanceof \WC_Order) ? $order : null;
} catch (\Throwable $e) {
cpis_log_debug('wc_get_order() threw.', array('order_id' => $id, 'error' => $e->getMessage()));
return null;
}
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

$settings = $this->cpis_get_settings_cpis();
$order = $this->cpis_resolve_order_cpis($source);
if ($order && $order->get_customer_id() === 0 && empty($settings['capture_guest_checkout']) && isset($settings['capture_guest_checkout'])) {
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
cpis_log_error('WooCommerce adapter dispatch threw (suppressed).', array(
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

private function cpis_is_hpos_enabled_cpis()
{
if (class_exists('\Automattic\WooCommerce\Utilities\OrderUtil') && method_exists('\Automattic\WooCommerce\Utilities\OrderUtil', 'custom_orders_table_enabled')) {
try {
return (bool) \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_enabled();
} catch (\Throwable $e) {
return null;
}
}
return null;
}

private function cpis_clean_cpis($v)
{
return is_string($v) ? trim($v) : (is_scalar($v) ? (string) $v : '');
}
}
}