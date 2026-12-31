<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Encryption_Service {

private static $instance = null;

private $config_manager;

private $table_name;

private $key_column = 'key';
private $value_column = 'value';
private $object_type_column = 'object_type';
private $object_id_column = 'object_id';

private $logging_enabled = false;

private $fallback_internal_key = '0123456789abcdef0123456789abcdef';

public static function get_instance(?CCSP_Config_Manager $config_manager = null) {
if (null === self::$instance) {
self::$instance = new self($config_manager);
}

return self::$instance;
}

public function __construct(?CCSP_Config_Manager $config_manager = null) {
global $wpdb;

$this->config_manager = $config_manager ?: new CCSP_Config_Manager();
$this->table_name = $wpdb->prefix . 'ccspmailer_meta';
$this->logging_enabled = $this->config_manager->getBoolean('CCSP_ENABLE_LOGGING', false);
}

public function is_ready() {
try {
$this->get_derived_key();
return true;
} catch (Exception $e) {
$this->log_action('encryption service is not ready', array('reason' => $e->getMessage()));
return false;
}
}

public function get_storage_config() {
return array(
'table' => $this->table_name,
'key_column' => $this->key_column,
'value_column' => $this->value_column,
'object_type_column' => $this->object_type_column,
'object_id_column' => $this->object_id_column,
);
}

public function encrypt($plainText) {
if ($plainText === null) {
return '';
}

if ($plainText === '') {
return '';
}

if (!is_string($plainText)) {
$plainText = (string) $plainText;
}

if (!function_exists('openssl_encrypt')) {
throw new RuntimeException('OpenSSL is not available for encryption.');
}

$key = $this->get_derived_key();
$iv = $this->generateIV();
$cipherText = openssl_encrypt($plainText, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);

if ($cipherText === false) {
throw new RuntimeException('Encryption failed.');
}

$mac = hash_hmac('sha256', $iv . $cipherText, $key, true);

$payload = array(
'version' => 1,
'algorithm' => 'aes-256-cbc',
'iv' => base64_encode($iv),
'ciphertext' => base64_encode($cipherText),
'mac' => base64_encode($mac),
);

return 'ccsp:v1:' . base64_encode(wp_json_encode($payload));
}

public function decrypt($encryptedValue) {
if (empty($encryptedValue)) {
return '';
}

if (!$this->isEncrypted($encryptedValue)) {
return (string) $encryptedValue;
}

try {
if (!function_exists('openssl_decrypt')) {
throw new RuntimeException('OpenSSL is not available for decryption.');
}

$payload = $this->decode_payload($encryptedValue);
$key = $this->get_derived_key();

$iv = base64_decode($payload['iv'], true);
$cipherText = base64_decode($payload['ciphertext'], true);
$mac = base64_decode($payload['mac'], true);

if ($iv === false || $cipherText === false || $mac === false) {
throw new RuntimeException('Invalid encrypted payload.');
}

$expectedMac = hash_hmac('sha256', $iv . $cipherText, $key, true);
if (!hash_equals($expectedMac, $mac)) {
throw new RuntimeException('Integrity check failed.');
}

$plainText = openssl_decrypt($cipherText, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
if ($plainText === false) {
throw new RuntimeException('Decryption failed.');
}

return $plainText;
} catch (Exception $e) {
$this->log_action('secret decryption failed', array('reason' => $e->getMessage()));
return '';
}
}

public function isEncrypted($value) {
return is_string($value) && strpos($value, 'ccsp:v1:') === 0;
}

public function generateIV() {
return random_bytes(16);
}

public function generateKey() {
return bin2hex(random_bytes(32));
}

public function encryptArray(array $data) {
$encrypted = array();

foreach ($data as $key => $value) {
if (is_array($value)) {
$encrypted[$key] = $this->encryptArray($value);
} else {
$encrypted[$key] = $this->encryptIfNeeded($value);
}
}

return $encrypted;
}

public function decryptArray(array $data) {
$decrypted = array();

foreach ($data as $key => $value) {
if (is_array($value)) {
$decrypted[$key] = $this->decryptArray($value);
} else {
$decrypted[$key] = $this->decryptIfNeeded($value);
}
}

return $decrypted;
}

public function encryptIfNeeded($value) {
if ($value === null) {
return null;
}

if ($value === '') {
return '';
}

if (is_array($value)) {
return $this->encryptArray($value);
}

if ($this->isEncrypted($value)) {
return $value;
}

return $this->encrypt((string) $value);
}

public function decryptIfNeeded($value) {
if ($value === null) {
return null;
}

if ($value === '') {
return '';
}

if (is_array($value)) {
return $this->decryptArray($value);
}

if ($this->isEncrypted($value)) {
return $this->decrypt($value);
}

return $value;
}

public function store_secret($key, $value, $object_type = 'setting', $object_id = 0, array $options = array()) {
global $wpdb;

if (empty($key)) {
$this->log_action('secret storage skipped because the key was empty');
return false;
}

if ($value === null) {
$this->log_action('secret storage skipped because the value was null');
return false;
}

if ($value === '') {
$this->log_action('secret storage skipped because the value was empty');
return false;
}

if (!empty($options['source']) && $options['source'] === 'config') {
$this->log_action('secret storage requested for config source; no automatic write to wp-config.php is performed');
return false;
}

$encrypted_value = $this->encryptIfNeeded($value);
if ($encrypted_value === null || $encrypted_value === false) {
$this->log_action('secret storage failed during encryption');
return false;
}

$table = $this->table_name;

if ($object_id > 0) {
$existing = $wpdb->get_var($wpdb->prepare(
"SELECT id FROM {$table} WHERE object_type = %s AND `key` = %s AND object_id = %d LIMIT 1",
$object_type,
$key,
$object_id
));
} else {
$existing = $wpdb->get_var($wpdb->prepare(
"SELECT id FROM {$table} WHERE object_type = %s AND `key` = %s LIMIT 1",
$object_type,
$key
));
}

$data = array(
'object_type' => $object_type,
'key' => $key,
'value' => $encrypted_value,
'updated_at' => current_time('mysql'),
);

if ($existing) {
$updated = $wpdb->update(
$table,
$data,
array('id' => $existing),
array('%s', '%s', '%s', '%s'),
array('%d')
);

$this->log_action('secret updated in database');
return $updated !== false;
}

$data['created_at'] = current_time('mysql');
$inserted = $wpdb->insert(
$table,
$data,
array('%s', '%s', '%s', '%s', '%s')
);

$this->log_action('secret stored in database');
return $inserted !== false;
}

public function get_secret($key, $default = null, $object_type = 'setting', $object_id = 0, array $options = array()) {
global $wpdb;

if (empty($key)) {
return $default;
}

$config_value = $this->get_config_value($key, $options);
if ($config_value !== null) {
$this->log_action('secret resolved from configuration source');
return $config_value;
}

$table = $this->table_name;

if ($object_id > 0) {
$stored_value = $wpdb->get_var($wpdb->prepare(
"SELECT value FROM {$table} WHERE object_type = %s AND `key` = %s AND object_id = %d ORDER BY id DESC LIMIT 1",
$object_type,
$key,
$object_id
));
} else {
$stored_value = $wpdb->get_var($wpdb->prepare(
"SELECT value FROM {$table} WHERE object_type = %s AND `key` = %s ORDER BY id DESC LIMIT 1",
$object_type,
$key
));
}

if ($stored_value === null || $stored_value === '') {
return $default;
}

$decrypted_value = $this->decryptIfNeeded($stored_value);
if ($decrypted_value === '' && $stored_value !== '') {
$this->log_action('secret could not be decrypted');
return $default;
}

$this->log_action('secret retrieved from database');
return $decrypted_value;
}

public function delete_secret($key, $object_type = 'setting', $object_id = 0) {
global $wpdb;

if (empty($key)) {
return false;
}

$table = $this->table_name;

if ($object_id > 0) {
return $wpdb->delete(
$table,
array(
'object_type' => $object_type,
'key' => $key,
'object_id' => $object_id,
),
array('%s', '%s', '%d')
) !== false;
}

return $wpdb->delete(
$table,
array(
'object_type' => $object_type,
'key' => $key,
),
array('%s', '%s')
) !== false;
}

private function get_derived_key() {
$configured_secret = $this->config_manager->getString('CCSP_ENCRYPTION_KEY', '');
if (empty($configured_secret)) {
$configured_secret = $this->config_manager->getString('CCSP_LICENSE_KEY', '');
}

if (empty($configured_secret)) {
$configured_secret = $this->fallback_internal_key;
}

if (empty($configured_secret)) {
throw new RuntimeException('No encryption key is available.');
}

$seed = $configured_secret . '|ccsp-mailer|v1';
return hash('sha256', $seed, true);
}

private function get_config_value($key, array $options = array()) {
$candidates = array($key);

if (!empty($options['constant_name'])) {
$candidates[] = $options['constant_name'];
}

if (strpos($key, 'CCSP_') !== 0) {
$candidates[] = 'CCSP_' . strtoupper($key);
}

foreach ($candidates as $candidate) {
if ($candidate === '') {
continue;
}

if (defined($candidate)) {
$value = constant($candidate);

if ($this->isEncrypted($value)) {
return $this->decrypt($value);
}

return $value;
}
}

return null;
}

private function log_action($message, array $context = array()) {
if (!$this->logging_enabled) {
return;
}

$safe_context = array();
foreach ($context as $key => $value) {
if (is_string($value)) {
$safe_context[$key] = '***redacted***';
} else {
$safe_context[$key] = $value;
}
}

;
}

private function decode_payload($encryptedValue) {
$payload_string = substr($encryptedValue, strlen('ccsp:v1:'));
$decoded = base64_decode($payload_string, true);

if ($decoded === false) {
throw new RuntimeException('Encrypted payload is invalid.');
}

$payload = json_decode($decoded, true);
if (!is_array($payload)) {
throw new RuntimeException('Encrypted payload could not be decoded.');
}

if (empty($payload['iv']) || empty($payload['ciphertext']) || empty($payload['mac'])) {
throw new RuntimeException('Encrypted payload is missing required fields.');
}

return $payload;
}
}

function ccsp_security_service() {
static $service = null;

if ($service === null) {
$service = CCSP_Encryption_Service::get_instance();
}

return $service;
}

function ccsp_security_store_secret($key, $value, $object_type = 'setting', $object_id = 0, array $options = array()) {
return ccsp_security_service()->store_secret($key, $value, $object_type, $object_id, $options);
}

function ccsp_security_get_secret($key, $default = null, $object_type = 'setting', $object_id = 0, array $options = array()) {
return ccsp_security_service()->get_secret($key, $default, $object_type, $object_id, $options);
}