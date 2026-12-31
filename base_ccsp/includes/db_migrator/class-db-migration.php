<?php
if (!defined('ABSPATH')) {
exit;
}

abstract class CCSP_DB_Migration {

protected $wpdb;

protected $helper;

protected $migrator;

public function __construct(CCSP_DB_Migrator $migrator) {
global $wpdb;
$this->wpdb = $wpdb;
$this->helper = new CCSP_DB_Helper();
$this->migrator = $migrator;
}

abstract public function version(): int;

abstract public function description(): string;

abstract public function up(): bool;

public function track(): string {
return 'free';
}

public function down(): bool {
return false;
}

public function canRollback(): bool {
return false;
}

public function get_helper(): CCSP_DB_Helper {
return $this->helper;
}
}