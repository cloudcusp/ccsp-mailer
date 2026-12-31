<?php
if (!defined('ABSPATH')) {
exit;
}

if (!function_exists('dbDelta')) {
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin database tables and dynamically constructed prepared SQL queries.

class CCSP_DB_Helper {

private $wpdb;

public function __construct() {
global $wpdb;
$this->wpdb = $wpdb;
}

public function table_exists(string $table): bool {
$sql = $this->wpdb->prepare("SHOW TABLES LIKE %s", $table);
return (bool) $this->wpdb->get_var($sql);
}

public function column_exists(string $table, string $column): bool {
$sql = $this->wpdb->prepare("SHOW COLUMNS FROM {$table} LIKE %s", $column);
return (bool) $this->wpdb->get_row($sql);
}

public function index_exists(string $table, string $index): bool {
$sql = $this->wpdb->prepare("SHOW INDEX FROM {$table} WHERE Key_name = %s", $index);
return (bool) $this->wpdb->get_row($sql);
}

public function execute_query(string $sql): bool {
$result = $this->wpdb->query($sql);
if ($result === false && !empty($this->wpdb->last_error)) {
;
}
return $result !== false;
}

public function create_table(string $sql): bool {
$sql = trim($sql);
if ($sql === '') {
return true;
}
dbDelta($sql);
return true;
}

public function add_column_if_not_exists(string $table, string $column, string $definition): bool {
if ($this->column_exists($table, $column)) {
return true;
}
$sql = "ALTER TABLE {$table} ADD COLUMN `{$column}` {$definition}";
return $this->execute_query($sql);
}

public function rename_column(string $table, string $old_column, string $new_column, string $definition): bool {
if (!$this->column_exists($table, $old_column) || $this->column_exists($table, $new_column)) {
return false;
}
$sql = "ALTER TABLE {$table} CHANGE `{$old_column}` `{$new_column}` {$definition}";
return $this->execute_query($sql);
}

public function create_index_if_not_exists(string $table, string $index_name, string $columns, bool $unique = false): bool {
if ($this->index_exists($table, $index_name)) {
return true;
}
$type = $unique ? 'UNIQUE' : 'INDEX';
$sql = "ALTER TABLE {$table} ADD {$type} `{$index_name}` ({$columns})";
return $this->execute_query($sql);
}

public function drop_column_if_exists(string $table, string $column): bool {
if (!$this->column_exists($table, $column)) {
return true;
}
$sql = "ALTER TABLE {$table} DROP COLUMN `{$column}`";
return $this->execute_query($sql);
}
}

// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter