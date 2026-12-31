<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Config_Manager {

private $cache = array();

public function get($name, $default = null, array $options = array()) {
$name = $this->normalize_name($name);

if ($name === '') {
return $default;
}

if (isset($this->cache[$name])) {
return $this->cast_value($this->cache[$name], $options);
}

$value = $this->resolve($name);

if ($value === null) {
return $default;
}

$this->cache[$name] = $value;

return $this->cast_value($value, $options);
}

public function getString($name, $default = '', array $options = array()) {
return (string) $this->get($name, $default, array_merge($options, array('type' => 'string')));
}

public function getBoolean($name, $default = false, array $options = array()) {
return (bool) $this->get($name, $default, array_merge($options, array('type' => 'boolean')));
}

public function getInteger($name, $default = 0, array $options = array()) {
return (int) $this->get($name, $default, array_merge($options, array('type' => 'integer')));
}

public function getFloat($name, $default = 0.0, array $options = array()) {
return (float) $this->get($name, $default, array_merge($options, array('type' => 'float')));
}

public function getArray($name, $default = array(), array $options = array()) {
$value = $this->get($name, $default, array_merge($options, array('type' => 'array')));
return is_array($value) ? $value : (array) $value;
}

public function exists($name) {
return $this->resolve($this->normalize_name($name)) !== null;
}

public function hasValue($name) {
$value = $this->resolve($this->normalize_name($name));
return $value !== null && $value !== '';
}

public function isEnabled($name, $default = false) {
return $this->getBoolean($name, $default);
}

public function require($name, array $options = array()) {
$value = $this->get($name, null, $options);

if ( null === $value || '' === $value ) {
throw new RuntimeException(
esc_html(
sprintf(
'Required configuration "%s" is missing or empty.',
$name
)
)
);
}

return $value;
}

public function getOrDefault($name, $default = null, array $options = array()) {
return $this->get($name, $default, $options);
}

public function validate($name, array $options = array()) {
try {
$value = $this->require($name, $options);
return array(
'ok' => true,
'value' => $value,
);
} catch (Exception $e) {
return array(
'ok' => false,
'error' => $e->getMessage(),
);
}
}

public function getAllPluginConstants() {
return array(
'CCSP_ENCRYPTION_KEY' => $this->hasValue('CCSP_ENCRYPTION_KEY') ? 'configured' : 'not-configured',
'CCSP_DEBUG' => $this->getBoolean('CCSP_DEBUG', false),
'CCSP_API_TIMEOUT' => $this->getInteger('CCSP_API_TIMEOUT', 30),
'CCSP_ENABLE_LOGGING' => $this->getBoolean('CCSP_ENABLE_LOGGING', false),
'CCSP_SECRET_STORAGE_MODE' => $this->getString('CCSP_SECRET_STORAGE_MODE', 'db'),
);
}

private function resolve($name) {
$candidates = array();

$candidates[] = $name;
$candidates[] = strtoupper($name);

if (strpos($name, 'CCSP_') !== 0) {
$candidates[] = 'CCSP_' . strtoupper($name);
}

foreach ($candidates as $candidate) {
if ($candidate === '') {
continue;
}

if (defined($candidate)) {
return constant($candidate);
}

if (function_exists('getenv')) {
$envValue = getenv($candidate);
if ($envValue !== false) {
return $envValue;
}
}

if (isset($_ENV[$candidate])) {
return $_ENV[$candidate];
}

if (isset($_SERVER[$candidate])) {
return $_SERVER[$candidate];
}
}

return null;
}

private function normalize_name($name) {
return trim((string) $name);
}

private function cast_value($value, array $options = array()) {
$type = isset($options['type']) ? strtolower($options['type']) : 'string';

if ($value === null) {
return null;
}

switch ($type) {
case 'boolean':
return $this->cast_boolean($value);

case 'integer':
return (int) $value;

case 'float':
return (float) $value;

case 'array':
if (is_array($value)) {
return $value;
}

if (is_string($value)) {
$decoded = json_decode($value, true);
if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
return $decoded;
}

return array_values(array_filter(array_map('trim', explode(',', $value)), function ($item) {
return $item !== '';
}));
}

return (array) $value;

case 'string':
default:
return (string) $value;
}
}

private function cast_boolean($value) {
if (is_bool($value)) {
return $value;
}

if (is_int($value)) {
return $value === 1;
}

if (is_string($value)) {
$normalized = strtolower(trim($value));
$truthy = array('1', 'true', 'yes', 'on');
$falsey = array('0', 'false', 'no', 'off', '');

if (in_array($normalized, $truthy, true)) {
return true;
}

if (in_array($normalized, $falsey, true)) {
return false;
}
}

return (bool) $value;
}
}