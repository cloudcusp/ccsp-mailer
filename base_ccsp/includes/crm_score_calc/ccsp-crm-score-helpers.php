<?php

if (!defined('ABSPATH')) {
exit;
}

if (!function_exists('ccsp_crm_debug')) {

function ccsp_crm_debug($message, $context = array(), $level = 'info') {

if (function_exists('ccsp_log')) {
ccsp_log($message, $context, $level);
return;
}

$context_str = !empty($context) ? ' ' . wp_json_encode($context) : '';
// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
;
}
}

if (!function_exists('ccsp_crm_error')) {

function ccsp_crm_error($message, $context = array()) {

if (function_exists('ccsp_log')) {
ccsp_log($message, $context, 'error');
}

$context_str = !empty($context) ? ' ' . wp_json_encode($context) : '';
// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
;
}
}

if (!function_exists('ccsp_crm_log_activity')) {

if (!defined('CCSP_CRM_ACTIVITY_LOGGER_CLASS')) {
define('CCSP_CRM_ACTIVITY_LOGGER_CLASS', 'CCSP_Mailer_Database');
}
if (!defined('CCSP_CRM_ACTIVITY_LOGGER_METHOD')) {
define('CCSP_CRM_ACTIVITY_LOGGER_METHOD', 'insert_activity_log_new');
}

function ccsp_crm_log_activity($data = array()) {

if (!is_array($data)) {
ccsp_crm_error('ccsp_crm_log_activity called with non-array data', array(
'data_type' => gettype($data),
));
return false;
}

$logger_class = CCSP_CRM_ACTIVITY_LOGGER_CLASS;
$logger_method = CCSP_CRM_ACTIVITY_LOGGER_METHOD;

$logger_instance = null;

if (class_exists($logger_class) && method_exists($logger_class, 'instance')) {
$logger_instance = $logger_class::instance();
}

elseif (class_exists($logger_class) && method_exists($logger_class, $logger_method)) {
$logger_instance = new $logger_class();
}

elseif (isset($GLOBALS['ccspmailer']) && is_object($GLOBALS['ccspmailer'])) {
if (property_exists($GLOBALS['ccspmailer'], 'activity_log')) {
$logger_instance = $GLOBALS['ccspmailer']->activity_log;
} elseif (method_exists($GLOBALS['ccspmailer'], 'activity_log')) {
$logger_instance = $GLOBALS['ccspmailer']->activity_log();
}
}

if (!$logger_instance || !is_object($logger_instance) || !method_exists($logger_instance, $logger_method)) {

ccsp_crm_error('Activity logger not available — falling back to error_log', array(
'expected_class' => $logger_class,
'expected_method' => $logger_method,
'data_action' => $data['activity_action'] ?? 'unknown',
));
// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
;
return false;
}

try {
return call_user_func(array($logger_instance, $logger_method), $data);
} catch (Exception $e) {
ccsp_crm_error('Activity logger threw exception', array(
'error' => $e->getMessage(),
'action' => $data['activity_action'] ?? 'unknown',
));
return false;
}
}
}