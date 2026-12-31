<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Event_Config {

public static function get_config() {
return array(

'max_event_depth' => 10,
'max_concurrent_events' => 20,
'max_chain_history' => 50,

'circuit_breaker_enabled' => true,
'circuit_breaker_failure_threshold' => 5,
'circuit_breaker_cooldown_minutes' => 5,

'max_metadata_size' => 50000,
'max_context_size' => 100000,
'max_processed_events_cache' => 1000,

'deduplication_enabled' => true,
'deduplication_cache_ttl_seconds' => 60,

'handler_timeout_seconds' => 30,
'handler_timeout_warning_threshold' => 24,

'log_event_dispatch' => true,
'log_handler_execution' => true,
'log_recursion_attempts' => true,
'log_circuit_breaker_events' => true,
);
}
}