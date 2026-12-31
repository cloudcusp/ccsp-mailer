<?php
defined('ABSPATH') || exit;

class CCSP_DB_Migration_Free_0001_Initial_Schema extends CCSP_DB_Migration {

public function version(): int {
return 1;
}

public function description(): string {
return 'Create the initial CloudCusp Mailer FREE database schema (subscribers, CRM, lists, tags, campaigns, templates, queue, analytics, outgoing webhooks, integrations).';
}

public function track(): string {
return 'free';
}

private function table_definitions(): array {
return array(

CCSP_DB_Schema_Free::get_subscribers_table_sql(),
CCSP_DB_Schema_Free::get_subscriber_meta_table_sql(),
CCSP_DB_Schema_Free::get_subscriber_crm_table_sql(),
CCSP_DB_Schema_Free::get_notes_table_sql(),
CCSP_DB_Schema_Free::get_subscriber_companies_table_sql(),

CCSP_DB_Schema_Free::get_lists_table_sql(),
CCSP_DB_Schema_Free::get_subscriber_lists_table_sql(),
CCSP_DB_Schema_Free::get_tags_table_sql(),
CCSP_DB_Schema_Free::get_subscriber_tags_table_sql(),

CCSP_DB_Schema_Free::get_campaigns_table_sql(),
CCSP_DB_Schema_Free::get_templates_table_sql(),

CCSP_DB_Schema_Free::get_email_verification_lists_table_sql(),
CCSP_DB_Schema_Free::get_email_verification_table_sql(),

CCSP_DB_Schema_Free::get_meta_table_sql(),
CCSP_DB_Schema_Free::get_email_queue_table_sql(),
CCSP_DB_Schema_Free::get_url_facts_table_sql(),
CCSP_DB_Schema_Free::get_analytics_table_sql(),
CCSP_DB_Schema_Free::get_campaign_aggregate_table_sql(),
CCSP_DB_Schema_Free::get_activity_log_table_sql(),

CCSP_DB_Schema_Free::get_integrations_table_sql(),

CCSP_DB_Schema_Free::get_email_provider_webhook_logs_table_sql(),

);
}

public function up(): bool {
$helper = $this->get_helper();

foreach ($this->table_definitions() as $sql) {

$this->migrator->check_time_budget();

$helper->create_table($sql);
}

$this->migrator->check_time_budget();

if (!class_exists('CCSP_Mailer_Database')) {
$database_file = CCSP_MAILER_INCLUDES_DIR . 'class-ccsp-database.php';
if (is_file($database_file)) {
require_once $database_file;
}
}

if (class_exists('CCSP_Mailer_Database')) {
$database = new CCSP_Mailer_Database();
$database->create_default_settings();
}

return true;
}

public function canRollback(): bool {
return false;
}
}