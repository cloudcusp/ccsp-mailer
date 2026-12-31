<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_Mailer_Database {

private $wpdb;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin database tables and dynamically constructed prepared SQL queries.

public function __construct() {
global $wpdb;
$this->wpdb = $wpdb;
}

public function get_wpdb() {
return $this->wpdb;
}

public function create_tables() {
$charset_collate = $this->wpdb->get_charset_collate();

$sql_subscribers = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_subscribers (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
email varchar(255) NOT NULL COMMENT 'Subscriber email address',
unique_id varchar(100) DEFAULT '' COMMENT 'Unique hash (for double opt-in and tracking)',
contact_owner bigint(20) unsigned NULL COMMENT 'User ID of the contact owner (for CRM features)',
company_id bigint(20) unsigned NULL COMMENT 'Associated company ID (for CRM features)',
prefix varchar(20) DEFAULT NULL COMMENT 'Subscriber name prefix (Mr., Ms., etc.)',
first_name varchar(100) NOT NULL COMMENT 'Subscriber first name',
last_name varchar(100) DEFAULT NULL COMMENT 'Subscriber last name',
timezone varchar(192) DEFAULT NULL COMMENT 'Subscriber timezone (for scheduling)',
address_line_1 varchar(255) DEFAULT NULL COMMENT 'Subscriber address line 1',
address_line_2 varchar(255) DEFAULT NULL COMMENT 'Subscriber address line 2',
postal_code varchar(20) DEFAULT NULL COMMENT 'Subscriber postal code',
city varchar(100) DEFAULT NULL COMMENT 'Subscriber city',
state varchar(100) DEFAULT NULL COMMENT 'Subscriber state',
country varchar(100) DEFAULT NULL COMMENT 'Subscriber country',
country_code varchar(10) DEFAULT NULL COMMENT 'Subscriber country code (ISO2 or ISO3)',
latitude decimal(10,8) DEFAULT NULL COMMENT 'Subscriber latitude (for geolocation)',
longitude decimal(11,8) DEFAULT NULL COMMENT 'Subscriber longitude (for geolocation)',
phone varchar(20) DEFAULT '' COMMENT 'Subscriber phone number',
date_of_birth date DEFAULT NULL COMMENT 'Subscriber date of birth (for segmentation)',
avatar_url varchar(255) DEFAULT '' COMMENT 'URL of subscriber avatar/profile picture',
total_points int(11) DEFAULT 0 COMMENT 'Total points (for gamification or loyalty programs)',
life_time_value decimal(10,2) DEFAULT 0 COMMENT 'Lifetime value of the subscriber (for CRM features)',
contact_type varchar(50) DEFAULT 'subscriber' COMMENT 'Type of contact (for CRM features- lead,customer,subscriber,manager,viewer,editor,accountant etc.)',
status varchar(20) DEFAULT 'pending' COMMENT 'Status of the subscriber - pending, subscribed, unsubscribed, bounced, complained ,admin_unsubscribed',
subscribed_at datetime DEFAULT CURRENT_TIMESTAMP,
confirmed_at datetime NULL,
unsubscribed_at datetime NULL,
last_activity_at datetime NULL COMMENT 'Last activity timestamp (for engagement tracking)',
last_activity varchar(255) DEFAULT '' COMMENT 'Description of last activity (for engagement tracking)',
updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
ip_address varchar(45) DEFAULT '',
referrer varchar(255) DEFAULT '',
user_agent text DEFAULT '',
subscribe_token varchar(255) DEFAULT '',
unsubscribe_token varchar(255) DEFAULT '',
manage_preferences_token varchar(255) DEFAULT '',
custom_fields longtext DEFAULT '' comment 'JSON field for custom subscriber fields',
preferences longtext DEFAULT '' COMMENT 'JSON field for subscriber preferences (e.g., email frequency, content categories, etc.)',
preferred_send_time_range_start time DEFAULT NULL COMMENT 'Preferred send time range start (for send time optimization)',
preferred_send_time_range_end time DEFAULT NULL COMMENT 'Preferred send time range end (for send time optimization)',
PRIMARY KEY (id),
UNIQUE KEY email (email),
KEY status (status),
KEY subscribed_at (subscribed_at)
) $charset_collate;";

$sql_subscriber_meta = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_subscriber_meta (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
subscriber_id bigint(20) unsigned NOT NULL,
created_by bigint(20) unsigned NULL,
object_type varchar(50) DEFAULT NULL COMMENT 'Type of object this meta is associated with (e.g., subscriber, campaign, etc.)',
meta_key varchar(255) NOT NULL,
meta_value longtext DEFAULT '',
meta_json longtext DEFAULT NULL COMMENT 'JSON field for storing structured meta data',
created_at datetime DEFAULT CURRENT_TIMESTAMP,
updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
PRIMARY KEY (id),
KEY subscriber_id (subscriber_id),
KEY meta_key (meta_key)
) $charset_collate;";

$sql_lists = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_lists (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Primary ID of the list or segment',
name varchar(255) NOT NULL COMMENT 'Human readable name of the list',
color varchar(20) DEFAULT NULL COMMENT 'Optional HEX or CSS color used for UI labeling of the list',
description text DEFAULT '' COMMENT 'Optional description for the list',
type varchar(20) DEFAULT 'list' COMMENT 'Defines the category of the list like -list,segment,group,system,suppression,test,bounce,unsubscribed,complained etc.',
conditions longtext DEFAULT '' COMMENT 'JSON conditions used for dynamic segments',
slug varchar(190) DEFAULT NULL COMMENT 'Unique URL friendly identifier for API or internal lookup',
visibility enum('public','private') DEFAULT 'private' COMMENT 'Defines whether list is publicly selectable or internal',
subscriber_count bigint(20) unsigned DEFAULT 0 COMMENT 'Cached count of subscribers in this list for fast dashboard queries',
created_by bigint(20) unsigned DEFAULT NULL COMMENT 'Admin user ID who created the list',
created_at datetime DEFAULT CURRENT_TIMESTAMP COMMENT 'Timestamp when the list was created',
updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Timestamp when the list was last updated',
PRIMARY KEY (id),
UNIQUE KEY slug (slug),
KEY type (type),
KEY visibility (visibility)
) $charset_collate;";

$sql_subscriber_lists = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_subscriber_lists (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Primary ID for subscriber-list relationship',
subscriber_id bigint(20) unsigned NOT NULL COMMENT 'Reference ID of the subscriber',
list_id bigint(20) unsigned NOT NULL COMMENT 'Reference ID of the list',
created_at datetime DEFAULT CURRENT_TIMESTAMP COMMENT 'Timestamp when the subscriberid and list id was associated with the list',
created_by bigint(20) unsigned DEFAULT NULL COMMENT 'Admin user ID if the subscriber was added to the list manually',
updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Timestamp when the association was last updated',
source varchar(100) DEFAULT NULL COMMENT 'Source of association (manual, form, api, import, automation)',
PRIMARY KEY (id),
UNIQUE KEY subscriber_list (subscriber_id, list_id),
KEY subscriber_id (subscriber_id),
KEY list_id (list_id)
) $charset_collate;";

$sql_tags = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_tags (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Primary ID for the tag',
name varchar(190) NOT NULL COMMENT 'Human readable name of the tag',
slug varchar(190) NOT NULL COMMENT 'URL-safe unique identifier for the tag',
description text DEFAULT NULL COMMENT 'Optional description explaining the purpose of the tag',
color varchar(20) DEFAULT NULL COMMENT 'Optional UI color (hex or css variable) for displaying the tag badge',
created_by bigint(20) unsigned DEFAULT NULL COMMENT 'User ID of admin who created the tag',
is_system tinyint(1) DEFAULT 0 COMMENT 'System tag flag (1 = system generated tag, 0 = user created)',
created_at datetime DEFAULT CURRENT_TIMESTAMP COMMENT 'Timestamp when the tag was created',
updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Timestamp when the tag was last updated',
PRIMARY KEY (id),
UNIQUE KEY slug (slug),
KEY name (name),
KEY is_system (is_system)
) $charset_collate;";

$sql_subscriber_tags = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_subscriber_tags (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Primary ID for subscriber-tag relationship',
subscriber_id bigint(20) unsigned NOT NULL COMMENT 'Reference ID of the subscriber',
tag_id bigint(20) unsigned NOT NULL COMMENT 'Reference ID of the assigned tag',
tagged_at datetime DEFAULT CURRENT_TIMESTAMP COMMENT 'Timestamp when the tag was assigned to the subscriber',
source varchar(100) DEFAULT NULL COMMENT 'Source of tagging (manual, automation, api, import, form, etc)',
created_by bigint(20) unsigned DEFAULT NULL COMMENT 'Admin user ID if tag assigned manually',
PRIMARY KEY (id),
UNIQUE KEY subscriber_tag_unique (subscriber_id, tag_id),
KEY subscriber_id (subscriber_id),
KEY tag_id (tag_id),
KEY subscriber_tag_lookup (subscriber_id, tag_id),
KEY tagged_at (tagged_at)
) $charset_collate;";

$sql_campaigns = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_campaigns (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
sequence_id bigint(20) unsigned NULL COMMENT 'Common id for sequence campaigns',
sequence_detail_json longtext DEFAULT NULL COMMENT 'JSON field to store the details of the sequence campaign (e.g., Name, Description )',
sequence_status varchar(255) DEFAULT NULL COMMENT 'Status of the sequence campaign (draft, active, paused, completed, cancelled)',
sequence_order int(11) DEFAULT NULL COMMENT 'Order or step number of the campaign in the sequence',
sequence_delay int(11) DEFAULT NULL COMMENT 'Delay number after the previous campaign in the sequence',
sequence_delay_unit varchar(255) DEFAULT NULL COMMENT 'Delay unit for sequence campaigns',
sequence_time_range_start time DEFAULT NULL COMMENT 'Start time for sending the campaign in the sequence (for daily/weekly sequences)',
sequence_time_range_end time DEFAULT NULL COMMENT 'End time for sending the campaign in the sequence (for daily/weekly sequences)',
sequence_run_count int(11) DEFAULT 0 COMMENT 'Number of times the campaigns in the sequence has run',
sequence_last_run datetime DEFAULT NULL COMMENT 'Last run timestamp for the sequence campaign',
sequence_last_run_array longtext DEFAULT NULL COMMENT 'An array storing last run timestamps for each campaign run in the sequence (for tracking and analytics)',
sequence_next_run datetime DEFAULT NULL COMMENT 'Next scheduled run for the sequence campaign',
sequence_conditions longtext DEFAULT NULL COMMENT 'JSON field for additional conditions for sequence campaigns',
sequence_stats_json longtext DEFAULT NULL COMMENT 'JSON field for storing aggregated stats for sequence campaigns (e.g., total sends, opens, clicks across all runs,data appended after each run)',
recurring_id bigint(20) unsigned NULL COMMENT 'Id For recurring campaigns',
recurring_status varchar(255) DEFAULT NULL COMMENT 'Status of recurring campaign (draft, active, paused, cancelled)',
recurring_type varchar(255) DEFAULT NULL COMMENT 'Frequency for recurring campaigns (daywise, weekwise, monthwise)',
recurring_interval int(11) DEFAULT NULL COMMENT 'Interval for recurring campaigns (e.g., every 2 weeks ,every 2 months)',
recurring_time time DEFAULT NULL COMMENT 'Time of day to send recurring campaigns',
recurring_time_range_start time DEFAULT NULL COMMENT 'Start time for sending recurring campaigns (for daily/weekly recurring)',
recurring_time_range_end time DEFAULT NULL COMMENT 'End time for sending recurring campaigns (for daily/weekly recurring)',
recurring_week_day int(2) DEFAULT NULL COMMENT 'Day of week (1-7) for weekly',
recurring_month_day int(2) DEFAULT NULL COMMENT 'Day of month (1-31) for monthly',
recurring_end_date date DEFAULT NULL COMMENT 'End date for recurring campaigns',
recurring_run_count int(11) DEFAULT 0 COMMENT 'Number of times the recurring campaign has run',
recurring_last_run datetime DEFAULT NULL COMMENT 'Last run timestamp for the recurring campaign',
recurring_last_run_array longtext DEFAULT NULL COMMENT 'An array storing last run timestamps for each campaign run in the series (for tracking and analytics)',
recurring_next_run datetime DEFAULT NULL COMMENT 'Next scheduled run for the recurring campaign',
recurring_conditions longtext DEFAULT NULL COMMENT 'JSON field for additional conditions for recurring campaigns',
recurring_stats_json longtext DEFAULT NULL COMMENT 'JSON field for storing aggregated stats for recurring campaigns (e.g., total sends, opens, clicks across all runs,data appended after each run)',
available_urls text DEFAULT '' COMMENT 'JSON array of URLs in the campaign content for tracking',
slug varchar(255) NOT NULL COMMENT 'Unique slug for campaign name tracking',
name varchar(255) NOT NULL COMMENT 'Campaign name for internal reference for all type',
camp_description text DEFAULT '' COMMENT 'Campaign description short note type for all type',
normal_campaign_id bigint(20) unsigned NULL COMMENT 'Normal campaign id',
campaign_type varchar(255) DEFAULT 'normal_campaign' COMMENT 'Type of campaign (normal_campaign, sequence_campaign, recurring_campaign, trigger_campaign)',
campaign_status varchar(255) DEFAULT 'draft' COMMENT 'Current status of the campaign (draft, scheduled, sending, sent or completed, paused, cancelled)',
email_subject longtext NOT NULL COMMENT 'json field of email subject lines with A/B testing variants for the campaign',
email_types varchar(255) DEFAULT 'newsletter' COMMENT 'Type of emails in campaign (newsletter, promotional, transactional ,drip, etc.)',
email_preheader longtext DEFAULT '' COMMENT 'Email pre-header text',
email_body_content longtext DEFAULT '' COMMENT 'Email Body content (HTML or text)',
from_name varchar(255) DEFAULT '' COMMENT 'Name of the sender',
from_email varchar(255) DEFAULT '' COMMENT 'Email address of the sender',
reply_to_name varchar(255) DEFAULT '' COMMENT 'Reply-to name',
reply_to_email varchar(255) DEFAULT '' COMMENT 'Reply-to email address',
template_id bigint(20) unsigned NULL COMMENT 'Reference to email template id used in the campaign',
recipient_filter_json longtext DEFAULT '' COMMENT 'JSON field for recipient filtering conditions (e.g., only send to subscribers with specific tags, in certain lists, or matching custom field criteria)',
schedule_type varchar(255) DEFAULT NULL COMMENT 'Schedule type for the campaign (immediate, scheduled, trigger, recurring, sequence)',
scheduled_at datetime NULL COMMENT 'Scheduled date and time for sending the campaign',
triggered_at datetime NULL COMMENT 'Date and time when the campaign was triggered (for sequence and recurring campaigns)',
normal_sendrange_start datetime NULL COMMENT 'Start of the send range for campaigns with schedule_type = range',
normal_sendrange_end datetime NULL COMMENT 'End of the send range for campaigns with schedule_type = range',
sent_at datetime NULL COMMENT 'Actual date and time when the campaign was sent',
recipient_count int(11) DEFAULT 0 COMMENT 'Total recipients at send time',
queued_count int(11) DEFAULT 0 COMMENT 'Number of emails queued for sending',
sent_count int(11) DEFAULT 0 COMMENT 'Number of successful sends',
open_count int(11) DEFAULT 0 COMMENT 'Number of email opens',
click_count int(11) DEFAULT 0 COMMENT 'Number of link clicks',
bounce_count int(11) DEFAULT 0 COMMENT 'Number of bounces',
unsubscribe_count int(11) DEFAULT 0 COMMENT 'Number of unsubscribes',
utm_status enum('pending','applied') DEFAULT 'pending' COMMENT 'UTM parameters application status',
utm_data_json longtext DEFAULT NULL COMMENT 'JSON field to store UTM parameters (utm_source, utm_medium, utm_campaign, utm_term, utm_content) for tracking the campaign performance in analytics platforms',
created_by bigint(20) unsigned NULL COMMENT 'Admin user ID who created the campaign',
is_automation tinyint(1) DEFAULT 0 COMMENT 'Whether this campaign is part of an automation workflow',
created_at datetime DEFAULT CURRENT_TIMESTAMP,
updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
settings longtext DEFAULT '' COMMENT 'JSON field for additional campaign settings (e.g., send_time optimization,track_open , track_click, keep_global_footer/header, frequency capping, etc.)',
PRIMARY KEY (id),
KEY status (campaign_status),
KEY campaign_type (campaign_type),
KEY scheduled_at (scheduled_at),
KEY normal_campaign_id (normal_campaign_id),
KEY sequence_id (sequence_id),
KEY recurring_id (recurring_id),
KEY created_at (created_at)
) $charset_collate;";

$sql_templates = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_templates (
-- Primary Identifier
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,

-- Basic Template Information
name varchar(255) NOT NULL COMMENT 'Template name',
slug varchar(255) NOT NULL COMMENT 'Unique slug for the template',
description text DEFAULT '' COMMENT 'Template description',

-- Template Classification
type varchar(30) DEFAULT 'email' COMMENT 'Primary template type/channel (email, form, sms, pushnotification, whatsapp, telegram, slack)',
status varchar(20) DEFAULT 'draft' COMMENT 'Template status - draft, active, archived',
version INT(11) DEFAULT 1 COMMENT 'Version number for template revisions',
category varchar(100) DEFAULT 'newsletter' COMMENT 'Template category (newsletter, promotional, transactional, onboarding, etc)',

-- Existing Email Columns (DO NOT REMOVE - Backward Compatibility)
email_subject varchar(255) DEFAULT '' COMMENT 'Default email subject for email templates can be used in automations and campaigns',
email_preheader varchar(255) DEFAULT '' COMMENT 'Default email pre-header for email templates can be used in automations and campaigns',
content longtext DEFAULT NULL COMMENT 'Legacy/generic content used for sms, pushnotification, form or fallback template content',
email_html longtext DEFAULT '' COMMENT 'Processed HTML from CVA zip or email builder',
email_text longtext DEFAULT '' COMMENT 'Plain text fallback version for email clients',
email_images longtext DEFAULT '' COMMENT 'JSON array of image filenames or asset URLs',
thumbnail varchar(255) DEFAULT '' COMMENT 'Template thumbnail image',
metadata longtext DEFAULT '' COMMENT 'JSON metadata field for additional template configuration and settings',

-- Existing Default/System Controls
is_default tinyint(1) DEFAULT 0 COMMENT 'Whether this is a default system template that cannot be deleted easily',

-- NEW ROBUST TEMPLATE FIELDS
is_system tinyint(1) DEFAULT 0 COMMENT 'Whether this is an internal protected system template',
is_editable tinyint(1) DEFAULT 1 COMMENT 'Whether users are allowed to edit this template',
is_deleted tinyint(1) DEFAULT 0 COMMENT 'Soft delete flag to avoid permanent deletion',

-- Additional Categorization
tags longtext DEFAULT NULL COMMENT 'JSON array of template tags for filtering and search',
labels longtext DEFAULT NULL COMMENT 'JSON labels, badges, or color identifiers for UI grouping',

-- Email Advanced Settings
email_builder_json longtext DEFAULT NULL COMMENT 'Visual email builder JSON schema/layout data',
email_fonts longtext DEFAULT NULL COMMENT 'JSON array of custom fonts used in the template',
email_headers longtext DEFAULT NULL COMMENT 'JSON object containing additional email headers',
email_attachments longtext DEFAULT NULL COMMENT 'JSON array of attachment file metadata',

-- SMS Template Settings
sms_sender_id varchar(50) DEFAULT '' COMMENT 'SMS sender ID or shortcode',
sms_unicode tinyint(1) DEFAULT 0 COMMENT 'Whether SMS supports unicode characters',
sms_encoding varchar(20) DEFAULT 'gsm-7' COMMENT 'SMS encoding type such as gsm-7 or unicode',
sms_max_length INT(11) DEFAULT 160 COMMENT 'Maximum SMS character limit before splitting',

-- Unified Multi-Channel Configuration
channel varchar(50) DEFAULT 'email' COMMENT 'Communication delivery channel such as email, sms, pushnotification, whatsapp, telegram, slack, discord',
channel_config longtext DEFAULT NULL COMMENT 'JSON configuration specific to the selected communication channel',
provider_config longtext DEFAULT NULL COMMENT 'JSON provider-specific settings such as Twilio, Meta, Firebase, Telegram Bot API, Slack Webhooks',
render_config longtext DEFAULT NULL COMMENT 'JSON rendering and formatting configuration such as markdown, html, parse mode, styling',
interactive_config longtext DEFAULT NULL COMMENT 'JSON interactive UI elements such as buttons, cards, quick replies, lists, forms',
media_assets longtext DEFAULT NULL COMMENT 'JSON array of media assets such as images, videos, files, audio, stickers, thumbnails',
variables longtext DEFAULT NULL COMMENT 'JSON array of personalization placeholders, merge tags and variable mappings',
sample_data longtext DEFAULT NULL COMMENT 'JSON sample variable data used for previews, testing and rendering',
delivery_rules longtext DEFAULT NULL COMMENT 'JSON delivery configuration such as throttling, retry rules, quiet hours, fallbacks',
analytics_config longtext DEFAULT NULL COMMENT 'JSON analytics and tracking configuration for opens, clicks and delivery metrics',
approval_config longtext DEFAULT NULL COMMENT 'JSON approval workflow and provider moderation metadata',
webhook_config longtext DEFAULT NULL COMMENT 'JSON webhook callbacks, event subscriptions and integration configuration',
fallback_template_id bigint(20) unsigned NULL COMMENT 'Fallback template ID used if primary channel delivery fails',
parent_template_id bigint(20) unsigned NULL COMMENT 'Parent/base template ID used for cloned or derived templates',
template_source varchar(50) DEFAULT 'custom' COMMENT 'Template source such as custom, imported, marketplace, system, ai-generated',
compatibility longtext DEFAULT NULL COMMENT 'JSON list of compatible channels, providers, editors and automation modules',

-- Rendering / Builder Information
editor_type varchar(50) DEFAULT 'visual' COMMENT 'Template editor type such as visual, code, html, markdown',
template_engine varchar(50) DEFAULT 'twig' COMMENT 'Rendering engine used for variable parsing and personalization',
schema_version varchar(20) DEFAULT '1.0' COMMENT 'Internal schema version for future compatibility handling',

-- Localization & Language
language varchar(20) DEFAULT 'en' COMMENT 'Primary language of the template',
timezone varchar(100) DEFAULT 'UTC' COMMENT 'Default timezone used in template rendering',
country varchar(10) DEFAULT '' COMMENT 'Country targeting code or localization identifier',

-- Approval / Publishing Workflow
approval_status varchar(20) DEFAULT 'approved' COMMENT 'Approval workflow status such as pending, approved, rejected',
published_at datetime DEFAULT NULL COMMENT 'Timestamp when the template was published',
archived_at datetime DEFAULT NULL COMMENT 'Timestamp when the template was archived',

-- Analytics & Usage Tracking
usage_count bigint(20) unsigned DEFAULT 0 COMMENT 'Number of times this template has been used',
last_used_at datetime DEFAULT NULL COMMENT 'Last time this template was used in campaign or automation',

-- Additional Preview Assets
preview_image varchar(255) DEFAULT '' COMMENT 'Large preview image or screenshot of template',
preview_text text DEFAULT NULL COMMENT 'Short preview or summary text shown in template cards',

-- Audit Information
created_at datetime DEFAULT CURRENT_TIMESTAMP COMMENT 'Timestamp when the template was created',
created_by bigint(20) unsigned NULL COMMENT 'Admin user ID who created the template',
updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Timestamp when template was last updated',
updated_by bigint(20) unsigned NULL COMMENT 'User ID who last updated the template',
deleted_at datetime DEFAULT NULL COMMENT 'Timestamp when the template was soft deleted',

-- Primary Key
PRIMARY KEY (id),

-- Indexes for Faster Querying
KEY type (type),
KEY channel (channel),
KEY category (category),
KEY status (status),
KEY created_by (created_by),
KEY language (language),
KEY approval_status (approval_status),
KEY published_at (published_at),
KEY deleted_at (deleted_at),
KEY fallback_template_id (fallback_template_id),
KEY parent_template_id (parent_template_id)
) $charset_collate;";

$table_name = $this->wpdb->prefix . 'ccspmailer_sequencetracker';
$sql_sequence_tracker = "CREATE TABLE IF NOT EXISTS $table_name (
id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Primary ID for sequence tracker',
campaign_id bigint(20) UNSIGNED NULL COMMENT 'Campaign ID this tracker belongs to',
sequence_id bigint(20) UNSIGNED NULL COMMENT 'Sequence ID for grouping related campaigns',
subscriber_id bigint(20) UNSIGNED NULL COMMENT 'Subscriber currently enrolled in the sequence',
last_sequence_id bigint(20) UNSIGNED NULL COMMENT 'Last sequence step executed for the subscriber',
next_sequence_id bigint(20) UNSIGNED NULL COMMENT 'Next sequence step scheduled for execution',
status varchar(50) DEFAULT 'active' COMMENT 'Tracker status: active, paused, completed, cancelled, failed',
type varchar(50) DEFAULT 'email_sequence_tracker' COMMENT 'Tracker type (email_sequence_tracker, automation_tracker etc.)',
last_executed_time timestamp NULL DEFAULT NULL COMMENT 'Last time a sequence step was executed',
next_execution_time timestamp NULL DEFAULT NULL COMMENT 'Next scheduled execution time',
execution_attempts int(10) UNSIGNED DEFAULT 0 COMMENT 'Number of attempts made to execute the next step',
last_error text DEFAULT NULL COMMENT 'Stores last error message if execution fails',
progress int(10) UNSIGNED DEFAULT 0 COMMENT 'Progress percentage of the sequence for this subscriber',
current_step int(10) UNSIGNED DEFAULT 0 COMMENT 'Current step number in the sequence',
last_email_sent_at datetime DEFAULT NULL COMMENT 'Timestamp of the last email sent in the sequence',
notes text DEFAULT NULL COMMENT 'Internal notes about this tracker record',
created_by bigint(20) UNSIGNED NULL COMMENT 'User who created the tracker record',
created_at timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Creation timestamp',
updated_at timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Last update timestamp',
PRIMARY KEY (id),
KEY campaign_id (campaign_id),
KEY subscriber_id (subscriber_id),
KEY last_sequence_id (last_sequence_id),
KEY next_sequence_id (next_sequence_id),
KEY status (status),
KEY type (type),
KEY next_execution_time (next_execution_time),
KEY campaign_subscriber (campaign_id, subscriber_id)
) $charset_collate;";

$sql_automation = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_automations (
id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Primary automation ID',
uuid CHAR(36) NOT NULL COMMENT 'Globally unique workflow UUID for APIs/import-export/sync',
name VARCHAR(255) NOT NULL COMMENT 'Workflow display name shown in admin UI',
slug VARCHAR(200) NULL COMMENT 'Optional machine readable workflow slug',
description TEXT NULL COMMENT 'Workflow purpose, notes, or internal documentation',
category VARCHAR(100) NULL COMMENT 'Marketing,sales,onboarding,nurturing,etc',
trigger_type VARCHAR(50) NOT NULL COMMENT 'subscription,event,schedule,webhook,manual,api',
trigger_config LONGTEXT NULL COMMENT 'JSON trigger configuration including filters/events/settings',
config_json LONGTEXT NOT NULL COMMENT 'app_config',
workflow_json LONGTEXT NULL COMMENT 'Full json definition of the workflow including nodes, connections, and settings',
settings LONGTEXT NULL COMMENT 'JSON workflow settings like timezone,execution rules,tracking',
status VARCHAR(20) NOT NULL DEFAULT 'draft' COMMENT 'draft,active,paused,archived',
version INT(10) UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Workflow version number',
published_version INT(10) UNSIGNED DEFAULT 1 COMMENT 'Currently published workflow version',
execution_mode VARCHAR(30) DEFAULT 'sequential' COMMENT 'synchronous,asynchronous,hybrid,sequential',
max_concurrent_runs INT(10) UNSIGNED DEFAULT 10 COMMENT 'Max simultaneous executions allowed',
total_runs BIGINT(20) UNSIGNED DEFAULT 0 COMMENT 'Cached execution counter',
total_success BIGINT(20) UNSIGNED DEFAULT 0 COMMENT 'Cached successful execution counter',
total_failed BIGINT(20) UNSIGNED DEFAULT 0 COMMENT 'Cached failed execution counter',
last_run_at DATETIME NULL COMMENT 'Last execution timestamp',
last_published_at DATETIME NULL COMMENT 'Last publish timestamp',
created_by BIGINT(20) UNSIGNED NULL COMMENT 'Admin user ID who created workflow',
updated_by BIGINT(20) UNSIGNED NULL COMMENT 'Admin user ID who last updated workflow',
is_template TINYINT(1) DEFAULT 0 COMMENT 'Whether workflow is reusable template',
is_deleted TINYINT(1) DEFAULT 0 COMMENT 'Soft delete flag',
created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT 'Workflow creation timestamp',
updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Workflow update timestamp',
PRIMARY KEY (id),
UNIQUE KEY uniq_uuid (uuid),
KEY idx_status (status),
KEY idx_trigger_type (trigger_type),
KEY idx_created_by (created_by),
KEY idx_execution_mode (execution_mode),
KEY idx_deleted_status (is_deleted,status)
) $charset_collate;";

$sql_automation_steps = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_automation_steps (
id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Primary step ID',
uuid CHAR(36) NOT NULL COMMENT 'Globally unique step UUID',
automation_id BIGINT(20) UNSIGNED NOT NULL COMMENT 'Reference automation ID',
parent_step_id BIGINT(20) UNSIGNED NULL COMMENT 'Parent step for branches/subflows',
step_key VARCHAR(150) NOT NULL COMMENT 'Unique frontend/editor node key',
step_type VARCHAR(50) NOT NULL COMMENT 'trigger,email,delay,condition,webhook,crm_action,goal',
blueprint_type VARCHAR(50) NULL COMMENT 'For UI/editor purposes - action,trigger,condition,delay,goal,branch',
step_category VARCHAR(50) NULL COMMENT 'logic,communication,crm,integration,flow',
step_order VARCHAR(100) NULL COMMENT 'Hierarchical order for execution (e.g., 1, 1.1, 1.2, 2)',
step_name VARCHAR(255) NULL COMMENT 'Human readable step title',
step_description TEXT NULL COMMENT 'Optional admin notes/documentation',
position_x INT(11) DEFAULT 0 COMMENT 'Canvas editor X coordinate',
position_y INT(11) DEFAULT 0 COMMENT 'Canvas editor Y coordinate',
step_config LONGTEXT NOT NULL COMMENT 'JSON configuration/settings for this step',
input_mapping LONGTEXT NULL COMMENT 'JSON variable/input mapping',
output_mapping LONGTEXT NULL COMMENT 'JSON output transformation mapping',
next_step_id BIGINT(20) UNSIGNED NULL COMMENT 'Default next step ID',
success_step_id BIGINT(20) UNSIGNED NULL COMMENT 'Next step when execution succeeds',
failure_step_id BIGINT(20) UNSIGNED NULL COMMENT 'Next step when execution fails',
condition_expression_json LONGTEXT NULL COMMENT 'JSON logic expression',
condition_expression_dsl LONGTEXT NULL COMMENT 'DSL version of the condition expression for easier editing',
execution_order INT(10) UNSIGNED DEFAULT 0 COMMENT 'Execution sorting/order helper',
retry_limit INT(10) UNSIGNED DEFAULT 3 COMMENT 'Maximum retry attempts for failures',
retry_delay_seconds INT(10) UNSIGNED DEFAULT 60 COMMENT 'Delay before retry execution',
timeout_seconds INT(10) UNSIGNED DEFAULT 300 COMMENT 'Maximum execution time allowed',
execution_mode VARCHAR(30) DEFAULT 'async' COMMENT 'sync,async,scheduled',
is_entry_point TINYINT(1) DEFAULT 0 COMMENT 'Marks workflow starting node',
is_exit_point TINYINT(1) DEFAULT 0 COMMENT 'Marks workflow ending node',
is_active TINYINT(1) DEFAULT 1 COMMENT 'Whether step is enabled',
created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT 'Step creation timestamp',
updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Step update timestamp',
PRIMARY KEY (id),
UNIQUE KEY uniq_uuid (uuid),
UNIQUE KEY uniq_step_key (automation_id,step_key),
KEY idx_automation (automation_id),
KEY idx_parent (parent_step_id),
KEY idx_type (step_type),
KEY idx_execution_order (execution_order),
KEY idx_active (is_active)
) $charset_collate;";

$sql_automation_runs = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_automation_runs (
id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Primary execution run ID',
uuid CHAR(36) NOT NULL COMMENT 'Globally unique execution UUID',
automation_id BIGINT(20) UNSIGNED NOT NULL COMMENT 'Related automation ID',
automation_version INT(10) UNSIGNED DEFAULT 1 COMMENT 'Workflow version executed',
subscriber_id BIGINT(20) UNSIGNED NULL COMMENT 'CRM contact/subscriber ID',
trigger_source VARCHAR(100) NULL COMMENT 'webhook,event,schedule,manual,api',
trigger_reference VARCHAR(255) NULL COMMENT 'External event ID/reference',
status VARCHAR(30) DEFAULT 'running' COMMENT 'queued,running,waiting,completed,failed,stopped,cancelled',
current_step_id BIGINT(20) UNSIGNED NULL COMMENT 'Currently executing step ID',
previous_step_id BIGINT(20) UNSIGNED NULL COMMENT 'Previously executed step ID',
completed_steps INT(10) UNSIGNED DEFAULT 0 COMMENT 'Number of completed workflow steps',
failed_steps INT(10) UNSIGNED DEFAULT 0 COMMENT 'Number of failed workflow steps',
total_steps INT(10) UNSIGNED DEFAULT 0 COMMENT 'Cached total workflow steps',
context LONGTEXT NULL COMMENT 'JSON runtime variables/context/session data',
execution_data LONGTEXT NULL COMMENT 'JSON execution metadata/state snapshots',
execution_path LONGTEXT NULL COMMENT 'JSON ordered executed step history',
last_output LONGTEXT NULL COMMENT 'JSON latest step output payload',
error_code VARCHAR(100) NULL COMMENT 'Machine readable error code',
error_message TEXT NULL COMMENT 'Latest execution failure/error message',
started_at DATETIME(6) DEFAULT CURRENT_TIMESTAMP(6) COMMENT 'Execution start timestamp',
finished_at DATETIME(6) NULL COMMENT 'Execution completion timestamp',
last_activity_at DATETIME(6) NULL COMMENT 'Last heartbeat/activity timestamp',
execution_time_ms BIGINT(20) UNSIGNED DEFAULT 0 COMMENT 'Total execution duration in milliseconds',
worker_id VARCHAR(100) NULL COMMENT 'Worker/server handling execution',
server_ip VARCHAR(100) NULL COMMENT 'Execution server identifier/IP',
is_test_run TINYINT(1) DEFAULT 0 COMMENT 'Whether run originated from test/debug mode',
created_at DATETIME(6) DEFAULT CURRENT_TIMESTAMP(6) COMMENT 'Run creation timestamp',
updated_at DATETIME(6) DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) COMMENT 'Run update timestamp',
PRIMARY KEY (id),
UNIQUE KEY uniq_uuid (uuid),
KEY idx_automation (automation_id),
KEY idx_subscriber (subscriber_id),
KEY idx_status (status),
KEY idx_current_step (current_step_id),
KEY idx_started_at (started_at),
KEY idx_trigger_source (trigger_source)
) $charset_collate;";

$sql_automation_queue = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_automation_queue (
id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Primary queue job ID',
uuid CHAR(36) NOT NULL COMMENT 'Globally unique queue job UUID',
run_id BIGINT(20) UNSIGNED NOT NULL COMMENT 'Related automation run ID',
automation_id BIGINT(20) UNSIGNED NOT NULL COMMENT 'Related automation ID',
automation_run_id BIGINT(20) UNSIGNED NOT NULL COMMENT 'Related automation run ID',
step_id BIGINT(20) UNSIGNED NOT NULL COMMENT 'Step scheduled for execution',
queue_name VARCHAR(100) DEFAULT 'default' COMMENT 'Named queue/channel',
job_type VARCHAR(50) DEFAULT 'step_execution' COMMENT 'step_execution,delay,webhook,retry',
status VARCHAR(30) DEFAULT 'pending' COMMENT 'pending,reserved,processing,completed,failed,cancelled',
priority TINYINT(3) UNSIGNED DEFAULT 5 COMMENT '1 highest priority,10 lowest priority',
attempts INT(10) UNSIGNED DEFAULT 0 COMMENT 'Current retry attempt count',
max_attempts INT(10) UNSIGNED DEFAULT 3 COMMENT 'Maximum retry attempts allowed',
scheduled_at DATETIME NOT NULL COMMENT 'Planned execution timestamp',
available_at DATETIME NULL COMMENT 'When job becomes executable',
locked_at DATETIME NULL COMMENT 'Worker lock timestamp',
heartbeat_at DATETIME NULL COMMENT 'Worker heartbeat timestamp',
completed_at DATETIME NULL COMMENT 'Completion timestamp',
worker_id VARCHAR(100) NULL COMMENT 'Assigned worker identifier',
lock_token VARCHAR(255) NULL COMMENT 'Unique lock token for concurrency safety',
payload LONGTEXT NULL COMMENT 'JSON execution payload',
response_data LONGTEXT NULL COMMENT 'JSON execution response/output',
error_code VARCHAR(100) NULL COMMENT 'Machine readable failure code',
last_error TEXT NULL COMMENT 'Latest queue processing error',
retry_strategy VARCHAR(50) DEFAULT 'exponential' COMMENT 'fixed,linear,exponential',
retry_after_seconds INT(10) UNSIGNED DEFAULT 60 COMMENT 'Delay before next retry',
memory_usage_mb DECIMAL(10,2) NULL COMMENT 'Memory usage snapshot when job was processed',
peak_memory_usage_mb DECIMAL(10,2) NULL COMMENT 'Worker peak memory usage during job processing',
avg_memory_usage_mb DECIMAL(10,2) NULL COMMENT 'Average memory usage during job processing',
avg_cpu_percent DECIMAL(5,2) NULL COMMENT 'Average CPU usage percentage during job processing',
max_cpu_percent DECIMAL(5,2) NULL COMMENT 'Maximum CPU usage percentage during job processing',
execution_time_ms BIGINT(20) UNSIGNED DEFAULT 0 COMMENT 'Job execution duration in milliseconds',
created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT 'Queue job creation timestamp',
updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Queue job update timestamp',
processed_at DATETIME NULL COMMENT 'Final processing timestamp',
PRIMARY KEY (id),
UNIQUE KEY uniq_uuid (uuid),
KEY idx_status_schedule (status,scheduled_at),
KEY idx_run (run_id),
KEY idx_step (step_id),
KEY idx_worker (worker_id),
KEY idx_priority (priority),
KEY idx_queue_name (queue_name)
) $charset_collate;";

$sql_automation_logs = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_automation_logs (
id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Primary log entry ID',
uuid CHAR(36) NOT NULL COMMENT 'Globally unique log UUID',
automation_id BIGINT(20) UNSIGNED NOT NULL COMMENT 'Related automation ID',
run_id BIGINT(20) UNSIGNED NOT NULL COMMENT 'Related execution run ID',
queue_id BIGINT(20) UNSIGNED NULL COMMENT 'Related queue job ID if executed asynchronously',
step_id BIGINT(20) UNSIGNED NULL COMMENT 'Related workflow step ID',
parent_log_id BIGINT(20) UNSIGNED NULL COMMENT 'Parent log reference for grouped/nested logs',
log_type VARCHAR(50) NOT NULL COMMENT 'system,step,queue,webhook,email,api,condition,retry,debug',
log_level VARCHAR(20) NOT NULL DEFAULT 'info' COMMENT 'debug,info,notice,warning,error,critical',
event_key VARCHAR(150) NULL COMMENT 'Machine readable event identifier',
event_group VARCHAR(100) NULL COMMENT 'execution,validation,delivery,worker,integration',
title VARCHAR(255) NULL COMMENT 'Short human readable log title',
message TEXT NULL COMMENT 'Detailed log message for debugging/auditing',
status VARCHAR(30) NULL COMMENT 'success,failed,pending,skipped,retrying,processing',
attempt_number INT(10) UNSIGNED DEFAULT 0 COMMENT 'Retry attempt number for this execution',
execution_stage VARCHAR(50) NULL COMMENT 'before_execution,after_execution,on_failure,on_retry',
input_data LONGTEXT NULL COMMENT 'JSON input payload before execution',
output_data LONGTEXT NULL COMMENT 'JSON output/result payload after execution',
context_data LONGTEXT NULL COMMENT 'JSON runtime context snapshot',
request_headers LONGTEXT NULL COMMENT 'JSON API/webhook request headers',
request_body LONGTEXT NULL COMMENT 'JSON/raw API request payload',
response_headers LONGTEXT NULL COMMENT 'JSON response headers',
response_body LONGTEXT NULL COMMENT 'JSON/raw response payload',
error_code VARCHAR(100) NULL COMMENT 'Machine readable error code',
error_level VARCHAR(20) NULL COMMENT 'Error severity level for this log entry- critical,warning,high,medium,low',
error_status VARCHAR(30) NULL COMMENT 'Error status - open,acknowledged,investigating,resolved,ignored',
error_message TEXT NULL COMMENT 'Detailed error message or exception',
stack_trace LONGTEXT NULL COMMENT 'Full exception stack trace for debugging',
memory_usage_mb DECIMAL(10,2) NULL COMMENT 'Memory usage snapshot when job was processed',
peak_memory_usage_mb DECIMAL(10,2) NULL COMMENT 'Worker peak memory usage during job processing',
avg_memory_usage_mb DECIMAL(10,2) NULL COMMENT 'Average memory usage during job processing',
avg_cpu_percent DECIMAL(5,2) NULL COMMENT 'Average CPU usage percentage during job processing',
max_cpu_percent DECIMAL(5,2) NULL COMMENT 'Maximum CPU usage percentage during job processing',
execution_time_ms BIGINT(20) UNSIGNED DEFAULT 0 COMMENT 'Job execution duration in milliseconds',
subscriber_id BIGINT(20) UNSIGNED NULL COMMENT 'Related subscriber/contact ID',
integration_name VARCHAR(100) NULL COMMENT 'External provider/service name',
integration_reference VARCHAR(255) NULL COMMENT 'External API request/event/message ID',
worker_id VARCHAR(100) NULL COMMENT 'Worker/server processing identifier',
server_ip VARCHAR(100) NULL COMMENT 'Execution server IP/hostname',
trace_id VARCHAR(255) NULL COMMENT 'Distributed tracing identifier',
session_id VARCHAR(255) NULL COMMENT 'Execution session identifier',
tags VARCHAR(500) NULL COMMENT 'Comma separated searchable tags',
is_system_log TINYINT(1) DEFAULT 0 COMMENT 'Whether log is internal system generated',
is_visible TINYINT(1) DEFAULT 1 COMMENT 'Whether visible in admin activity UI',
is_processed TINYINT(1) DEFAULT 0 COMMENT 'Whether log has been processed for analytics/monitoring or canbe deleted',
retention_days INT(10) UNSIGNED DEFAULT 30 COMMENT 'Log retention duration before cleanup',
created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT 'Log creation timestamp',
PRIMARY KEY (id),
UNIQUE KEY uniq_uuid (uuid),
KEY idx_automation (automation_id),
KEY idx_run (run_id),
KEY idx_queue (queue_id),
KEY idx_step (step_id),
KEY idx_parent_log (parent_log_id),
KEY idx_log_type (log_type),
KEY idx_log_level (log_level),
KEY idx_status (status),
KEY idx_event_key (event_key),
KEY idx_created_at (created_at),
KEY idx_subscriber (subscriber_id),
KEY idx_trace_id (trace_id),
KEY idx_visibility (is_visible)
) $charset_collate;";

$sql_verification_lists = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_email_verification_lists (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
name varchar(191) NOT NULL,
total_emails int(11) DEFAULT 0,
processed_count int(11) DEFAULT 0,
success_count int(11) DEFAULT 0,
failed_count int(11) DEFAULT 0,
created_at datetime DEFAULT CURRENT_TIMESTAMP,
updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
PRIMARY KEY (id),
KEY name (name),
KEY created_at (created_at)
) $charset_collate;";

$sql_verification = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_email_verification (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
list_id bigint(20) unsigned NOT NULL DEFAULT 0,
email varchar(255) NOT NULL,
domain varchar(255) DEFAULT '',
status varchar(20) DEFAULT 'pending' COMMENT 'Status of the email verification (pending, valid, invalid, failed)',
attributes longtext DEFAULT '', /* JSON encoded attributes (is_syntax_valid, has_mx_record, etc.) */
smtp_status varchar(20) DEFAULT 'unverified' COMMENT 'SMTP status of the email (valid, invalid, timeout, unverified)',
score smallint(3) DEFAULT 0,
error_message text DEFAULT '',
verified_at datetime NULL,
created_at datetime DEFAULT CURRENT_TIMESTAMP,
updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
PRIMARY KEY (id),
KEY list_id (list_id),
KEY email (email(191)),
KEY domain (domain(191)),
KEY status (status),
KEY created_at (created_at)
) $charset_collate;";

$sql_ccspmailer_meta = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_meta (
id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
object_type varchar(50) NOT NULL,
object_id bigint(20) NULL,
`key` varchar(192) NOT NULL,
`value` longtext NULL,
created_at timestamp NULL DEFAULT NULL,
updated_at timestamp NULL DEFAULT NULL,
PRIMARY KEY (id),
KEY object_type (object_type),
KEY object_id (object_id),
KEY `key` (`key`)
) $charset_collate;";

$sql_email_queue = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_email_queue (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
automation_id bigint(20) unsigned NULL COMMENT 'Reference to automation if email is sent as part of an automation workflow',
is_automation tinyint(1) DEFAULT 0 COMMENT 'Flag to indicate if this email is part of an automation',
campaign_id bigint(20) unsigned NOT NULL,
subscriber_id bigint(20) unsigned NOT NULL,
email_hash varchar(255) DEFAULT NULL COMMENT 'Unique hash for the email (for tracking and deduplication)',
from_name varchar(255) DEFAULT '' COMMENT 'Name of the sender for the queued email',
from_email varchar(255) DEFAULT '' COMMENT 'Email address of the sender for the queued email',
email_to varchar(255) NOT NULL COMMENT 'Recipient email address',
email_preheader varchar(255) DEFAULT '' COMMENT 'Email pre-header text for the queued email',
email_body longtext NOT NULL COMMENT 'Email body content (HTML or text) for the queued email',
email_subject varchar(255) NOT NULL comment 'Email subject line for the queued email',
email_reply_to varchar(255) DEFAULT '' COMMENT 'Reply-to email address for the queued email',
email_reply_to_name varchar(255) DEFAULT '' COMMENT 'Reply-to name for the queued email',
status varchar(20) DEFAULT 'pending' COMMENT 'Status of the queued email (pending, sent, failed, bounced, processing, onhold)',
scheduled_at datetime DEFAULT CURRENT_TIMESTAMP,
sent_at datetime NULL COMMENT 'Timestamp when the email was sent',
provider varchar(50) DEFAULT NULL COMMENT 'Email service provider used for sending the email',
provider_delivery_id varchar(255) DEFAULT NULL COMMENT 'Unique identifier returned by the email provider for delivery tracking',
provider_message_id varchar(255) DEFAULT NULL COMMENT 'Unique message ID returned by the email provider',
is_delivered tinyint(1) DEFAULT 0 COMMENT 'Flag to indicate if the email was delivered (based on provider response or webhook)',
delivered_at datetime NULL COMMENT 'Timestamp when the email was delivered by provider(if available)',
error_message text DEFAULT ''Comment 'Error message if sending fails',
error_message_provider text DEFAULT '' COMMENT 'Error message from email provider if email delivery fails after sending',
attempts int(11) DEFAULT 0,
created_at datetime DEFAULT CURRENT_TIMESTAMP,
updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
PRIMARY KEY (id),
KEY campaign_id (campaign_id),
KEY subscriber_id (subscriber_id),
KEY status (status),
KEY scheduled_at (scheduled_at)
) $charset_collate;";

$sql_campaigns_url_facts = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_url_facts (
id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Primary key',
campaign_id BIGINT(20) UNSIGNED DEFAULT NULL COMMENT 'Parent campaign identifier',
campaign_type VARCHAR(50) DEFAULT NULL COMMENT 'Campaign type: normal, recurring, sequence, automation, webhook',
normal_campaign_id BIGINT(20) UNSIGNED DEFAULT NULL COMMENT 'Reference to the normal campaign',
recurring_campaign_id BIGINT(20) UNSIGNED DEFAULT NULL COMMENT 'Reference to the recurring campaign',
recurring_run_id BIGINT(20) UNSIGNED DEFAULT NULL COMMENT 'Reference to the recurring campaign execution run',
sequence_campaign_id BIGINT(20) UNSIGNED DEFAULT NULL COMMENT 'Reference to the sequence campaign',
sequence_order_id BIGINT(20) UNSIGNED DEFAULT NULL COMMENT 'Reference to the sequence campaign step or order',
automation_id BIGINT(20) UNSIGNED DEFAULT NULL COMMENT 'Reference to the automation workflow',
webhook_id BIGINT(20) UNSIGNED DEFAULT NULL COMMENT 'Reference to the webhook that triggered the campaign',
url_hash CHAR(64) NOT NULL COMMENT 'SHA256 hash of the normalized URL used for fast lookups',
url_in VARCHAR(2048) NOT NULL COMMENT 'Original URL detected within the campaign content before processing',
url_out VARCHAR(2048) NOT NULL COMMENT 'Final destination URL after tracking parameters and processing',
url_title VARCHAR(500) DEFAULT NULL COMMENT 'Title, anchor text, or descriptive label associated with the URL',
link_label VARCHAR(255) DEFAULT NULL COMMENT 'Call-to-action label such as Buy Now, Learn More, Download, etc',
link_position SMALLINT(5) UNSIGNED DEFAULT NULL COMMENT 'Approximate position of the link within the email content',
is_system_link TINYINT(1) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Whether the URL is a system-generated link such as view online or manage preferences',
is_unsubscribe_link TINYINT(1) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Whether the URL is an unsubscribe link',
is_active TINYINT(1) UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Whether tracking for this URL is currently active',
total_clicks BIGINT(20) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Cached total click count for this URL',
unique_clicks BIGINT(20) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Cached unique subscriber click count for this URL',
last_clicked_at DATETIME DEFAULT NULL COMMENT 'Date and time when this URL was last clicked',
created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Date and time when the URL record was created',
updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Date and time when the URL record was last updated',
PRIMARY KEY (id),
KEY idx_campaign_id (campaign_id),
KEY idx_campaign_type (campaign_type),
KEY idx_normal_campaign_id (normal_campaign_id),
KEY idx_recurring_campaign_id (recurring_campaign_id),
KEY idx_recurring_run_id (recurring_run_id),
KEY idx_sequence_campaign_id (sequence_campaign_id),
KEY idx_sequence_order_id (sequence_order_id),
KEY idx_automation_id (automation_id),
KEY idx_webhook_id (webhook_id),
KEY idx_url_hash (url_hash),
KEY idx_is_active (is_active),
KEY idx_last_clicked_at (last_clicked_at),
KEY idx_created_at (created_at),
KEY idx_campaign_url_hash (campaign_id, url_hash),
KEY idx_campaign_type_campaign_id (campaign_type, campaign_id)
) $charset_collate;";

$sql_analytics = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_analytics (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Primary unique analytics event ID',
automation_id bigint(20) unsigned DEFAULT NULL COMMENT 'Reference to automation if event is part of an automation workflow',
campaign_id bigint(20) unsigned NOT NULL COMMENT 'Campaign associated with this event',
subscriber_id bigint(20) unsigned NOT NULL COMMENT 'Subscriber associated with the event',
message_id varchar(120) DEFAULT NULL COMMENT 'Unique email send email hash',
subject_variant varchar(255) DEFAULT NULL COMMENT 'Subject line variant for A/B tested campaigns',
recurring_run_id bigint(20) unsigned DEFAULT NULL COMMENT 'Reference to recurring campaign run',
recurring_run_count bigint(20) unsigned DEFAULT NULL COMMENT 'Run count for recurring campaigns',
sequence_run_id bigint(20) unsigned DEFAULT NULL COMMENT 'Reference to sequence campaign run',
sequence_run_order int(11) DEFAULT NULL COMMENT 'Order or step number of the campaign in the sequence for this event',
sequence_run_count bigint(20) unsigned DEFAULT NULL COMMENT 'Run count for sequence campaigns',
automation_run_id bigint(20) unsigned DEFAULT NULL COMMENT 'Reference to automation run',
automation_run_count bigint(20) unsigned DEFAULT NULL COMMENT 'Run count for automation workflows',
event_type varchar(20) NOT NULL COMMENT 'Email event type-sent, delivered, open, click, bounce, unsubscribed, complained, etc.',
link_id bigint(20) unsigned DEFAULT NULL COMMENT 'Tracked link reference when event_type=clicked',
link_url varchar(2048) DEFAULT NULL COMMENT 'The actual URL that was clicked when event_type=clicked',
smart_link_id bigint(20) unsigned DEFAULT NULL COMMENT 'Reference to smart link if the click was on a smart link',
smart_link_slug varchar(255) DEFAULT NULL COMMENT 'Slug for the smart link if the click was on a smart link',
smart_link_url varchar(2048) DEFAULT NULL COMMENT 'The actual smart link URL that was clicked when event_type=clicked',
bounce_type varchar(50) DEFAULT NULL COMMENT 'hard_bounce, soft_bounce',
smtp_code varchar(20) DEFAULT NULL COMMENT 'SMTP response code for bounces',
unsubscribe_source varchar(50) DEFAULT NULL COMMENT 'email_link, admin, api, automation',
event_data json DEFAULT NULL COMMENT 'Additional metadata or webhook payload',
ip_address varchar(45) DEFAULT NULL COMMENT 'IPv4/IPv6 address',
user_agent varchar(512) DEFAULT NULL COMMENT 'Client user agent',
device_type varchar(20) DEFAULT NULL COMMENT 'desktop, mobile, tablet, bot',
device_brand varchar(100) DEFAULT NULL COMMENT 'Device brand',
browser_name varchar(100) DEFAULT NULL COMMENT 'Browser name',
browser_version varchar(100) DEFAULT NULL COMMENT 'Browser version',
os_name varchar(100) DEFAULT NULL COMMENT 'Operating system name',
os_version varchar(100) DEFAULT NULL COMMENT 'Operating system version',
country_code char(2) DEFAULT NULL COMMENT 'ISO country code',
country_name varchar(40) DEFAULT NULL COMMENT 'Country name',
city_name varchar(40) DEFAULT NULL COMMENT 'City name',
region_name varchar(40) DEFAULT NULL COMMENT 'Region or state name',
asn_number varchar(100) DEFAULT NULL COMMENT 'Autonomous System Number and organization',
org_name varchar(255) DEFAULT NULL COMMENT 'Organization name from IP lookup',
latitude decimal(10,7) DEFAULT NULL COMMENT 'Latitude from IP geolocation',
longitude decimal(10,7) DEFAULT NULL COMMENT 'Longitude from IP geolocation',
event_timestamp datetime DEFAULT NULL COMMENT 'Actual event time',
is_delivered tinyint(1) DEFAULT 0 COMMENT 'Whether the email was successfully delivered to the recipient',
delivery_timestamp datetime DEFAULT NULL COMMENT 'Timestamp when the email was delivered to the recipient',
provider_delivery_id varchar(255) DEFAULT NULL COMMENT 'Unique identifier returned by the email provider for delivery tracking',
provider_message_id varchar(255) DEFAULT NULL COMMENT 'Unique message ID returned by the email provider',
utm_source varchar(100) DEFAULT NULL COMMENT 'UTM source parameter',
utm_medium varchar(100) DEFAULT NULL COMMENT 'UTM medium parameter',
utm_campaign varchar(100) DEFAULT NULL COMMENT 'UTM campaign parameter',
utm_term varchar(100) DEFAULT NULL COMMENT 'UTM term parameter',
utm_content varchar(100) DEFAULT NULL COMMENT 'UTM content parameter',
response_time_ms bigint(20) unsigned DEFAULT NULL COMMENT 'Time taken to process the event in milliseconds',
processed tinyint(1) DEFAULT 0 COMMENT 'Used by background aggregation jobs',
created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Record creation time',
PRIMARY KEY (id),
KEY campaign_id (campaign_id),
KEY subscriber_id (subscriber_id),
KEY subject_variant (subject_variant),
KEY event_type (event_type),
KEY campaign_event (campaign_id,event_type),
KEY campaign_subscriber (campaign_id,subscriber_id),
KEY message_id (message_id),
KEY event_timestamp (event_timestamp),
KEY smart_link_id (smart_link_id),
KEY link_id (link_id)
) $charset_collate;";

$sql_campaign_aggregate = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_campaign_aggregate (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Primary row id for aggregate record',
campaign_id bigint(20) unsigned NOT NULL COMMENT 'Unique campaign identifier this aggregate belongs to',
campaign_type varchar(255) DEFAULT 'normal_campaign' COMMENT 'Type of campaign (normal_campaign, sequence_campaign, recurring_campaign, trigger_campaign)',
campaign_slug varchar(255) DEFAULT NULL COMMENT 'Campaign slug for reference',
campaign_run_count int(10) unsigned DEFAULT 0 COMMENT 'Number of times the campaign has been executed (for sequence and recurring campaigns)',
campaign_last_run datetime DEFAULT NULL COMMENT 'Last execution time for the campaign (for sequence and recurring campaigns)',
campaign_history_stats longtext DEFAULT NULL COMMENT 'JSON field to store historical performance data for each run of the campaign (e.g., send, open, click stats for each run)',
sent_count int(10) unsigned DEFAULT 0 COMMENT 'Total emails sent for the campaign',
delivered_count int(10) unsigned DEFAULT 0 COMMENT 'Emails successfully delivered to inbox/server',
open_count int(10) unsigned DEFAULT 0 COMMENT 'Total number of email opens including repeated opens',
unique_open_count int(10) unsigned DEFAULT 0 COMMENT 'Unique subscribers who opened the email at least once',
click_count int(10) unsigned DEFAULT 0 COMMENT 'Total number of link clicks recorded for the campaign',
unique_click_count int(10) unsigned DEFAULT 0 COMMENT 'Unique subscribers who clicked at least one link',
unsubscribe_count int(10) unsigned DEFAULT 0 COMMENT 'Subscribers who unsubscribed after receiving this campaign',
bounce_count int(10) unsigned DEFAULT 0 COMMENT 'Total bounce events recorded for this campaign',
hard_bounce_count int(10) unsigned DEFAULT 0 COMMENT 'Hard bounces caused by invalid or non-existent email addresses',
soft_bounce_count int(10) unsigned DEFAULT 0 COMMENT 'Soft bounces caused by temporary delivery issues',
complaint_count int(10) unsigned DEFAULT 0 COMMENT 'Spam complaints reported by recipients',
devices longtext DEFAULT NULL COMMENT 'JSON summary of device analytics such as desktop, mobile, tablet and bot opens',
locations longtext DEFAULT NULL COMMENT 'JSON summary of geographic analytics by country or region',
top_links longtext DEFAULT NULL COMMENT 'JSON array containing most clicked links with click counts for this campaign',
last_event_at datetime DEFAULT NULL COMMENT 'Timestamp of the most recent analytics event recorded for the campaign',
created_at datetime DEFAULT CURRENT_TIMESTAMP COMMENT 'When the aggregate record was created',
created_by bigint(20) unsigned NULL COMMENT 'Admin user ID who created the aggregate record',
updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Last time aggregate statistics were recalculated',
PRIMARY KEY (id),
UNIQUE KEY campaign_id (campaign_id),
KEY updated_at (updated_at)
) $charset_collate;";

$sql_activity_log = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_activity_log (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Primary unique activity log identifier',
activity_type varchar(50) NOT NULL COMMENT 'High level category of activity (subscriber_action, campaign_action, system_event, email_event, webhook_event, automation_event, integration_event, queue_event, exception_event, etc.)',
activity_action varchar(100) NOT NULL COMMENT 'Specific action performed (subscriber_added, campaign_created, email_sent, webhook_sent, automation_started, queue_processed, exception_occurred, etc.)',
activity_actor varchar(100) DEFAULT NULL COMMENT 'Actor responsible for the activity (admin, user, subscriber, system, automation, api, webhook, integration, cron, worker, etc.)',
activity_subscriber_id bigint(20) unsigned DEFAULT NULL COMMENT 'Reference to subscriber involved in the activity when applicable',
activity_campaign_id bigint(20) unsigned DEFAULT NULL COMMENT 'Reference to campaign involved in the activity when applicable',
activity_details longtext DEFAULT NULL COMMENT 'Human readable description of the activity intended for display, support diagnostics and audit history',
activity_severity varchar(20) DEFAULT 'info' COMMENT 'Severity level of the activity (info, success, warning, error, critical)',
activity_metadata longtext DEFAULT NULL COMMENT 'JSON encoded structured metadata and additional information related to the activity',
activity_timestamp datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Timestamp when the actual activity occurred',
created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Timestamp when this activity log record was inserted',
event_id varchar(100) DEFAULT NULL COMMENT 'Unique identifier of the dispatched event associated with this activity',
correlation_id varchar(100) DEFAULT NULL COMMENT 'Identifier used to correlate related activities generated from the same processing chain or execution flow',
activity_source varchar(100) DEFAULT NULL COMMENT 'Originating source of the activity (internal, automation, incoming_webhook, outgoing_webhook, woocommerce, fluent_forms, api, cron, import, integration, etc.)',
activity_status varchar(20) DEFAULT NULL COMMENT 'Processing lifecycle state of the activity (started, queued, processing, completed, skipped, failed, cancelled)',
entity_type varchar(50) DEFAULT NULL COMMENT 'Primary entity type associated with the activity (subscriber, campaign, order, webhook, automation, form_submission, email, tag, list, integration, queue_job, etc.)',
entity_id bigint(20) unsigned DEFAULT NULL COMMENT 'Primary identifier of the associated entity',
parent_activity_id bigint(20) unsigned DEFAULT NULL COMMENT 'Parent activity log identifier when this activity is part of a larger execution chain or hierarchical activity tree',
activity_context longtext DEFAULT NULL COMMENT 'JSON encoded execution context containing event depth, event chain, suppress flags, worker information, retry information, request details and diagnostic data',
activity_user_id bigint(20) unsigned DEFAULT NULL COMMENT 'WordPress user identifier responsible for the activity when applicable',
request_id varchar(100) DEFAULT NULL COMMENT 'Request, execution or transaction identifier used for tracing API calls, webhook executions and asynchronous processes',
execution_time_ms int(11) unsigned DEFAULT NULL COMMENT 'Execution duration of the activity in milliseconds when measurable',
queue_id bigint(20) unsigned DEFAULT NULL COMMENT 'Associated queue item identifier when the activity originates from asynchronous or background processing',
exception_class varchar(255) DEFAULT NULL COMMENT 'Exception or error class name associated with the activity when a failure or exception occurs',
PRIMARY KEY (id),
KEY activity_subscriber_id (activity_subscriber_id),
KEY activity_campaign_id (activity_campaign_id),
KEY activity_severity (activity_severity),
KEY created_at (created_at),
KEY event_id (event_id),
KEY correlation_id (correlation_id),
KEY activity_source (activity_source),
KEY activity_status (activity_status),
KEY entity_type_id (entity_type, entity_id),
KEY parent_activity_id (parent_activity_id),
KEY activity_user_id (activity_user_id),
KEY request_id (request_id),
KEY queue_id (queue_id),
KEY activity_timestamp (activity_timestamp),
KEY activity_action (activity_action),
KEY activity_type_action (activity_type, activity_action)
) $charset_collate;";

$sql_ccspmailer_smartlink = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_smartlinks (
id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Primary unique identifier of the smart link',
title varchar(255) NOT NULL COMMENT 'Internal CRM name. Example: Pricing CTA, Webinar Signup, AI Ebook Download',
slug varchar(100) NOT NULL COMMENT 'Unique tracking identifier used in generated URLs. Example: pricing-june2026',
link_type varchar(30) NOT NULL DEFAULT 'tracking' COMMENT 'Type of smart link. Examples: tracking, survey, unsubscribe, preference_center, webinar, automation_trigger, custom',
target_url text NOT NULL COMMENT 'Destination URL where visitor is redirected after tracking',
campaign_id bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Associated campaign ID if link belongs to a campaign',
is_automation tinyint(1) DEFAULT 0 COMMENT 'Whether the link is part of an automation workflow',
automation_id bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Reference to the automation workflow if applicable',
status varchar(20) NOT NULL DEFAULT 'active' COMMENT 'Current status. Examples: active, paused, archived, expired',
actions longtext DEFAULT NULL COMMENT 'JSON actions executed after click. Example: add_list, remove_list, add_tag, remove_tag, redirect, trigger_automation, send_email, log_event',
notes text DEFAULT NULL COMMENT 'Internal administrative notes visible only to CRM users',
color varchar(20) DEFAULT NULL COMMENT 'Optional UI color identifier used for badges and labels',
allow_multiple_clicks tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Whether the same contact can repeatedly trigger actions. Example: 1=yes, 0=first click only',
expires_at datetime DEFAULT NULL COMMENT 'Optional expiration timestamp after which the link becomes inactive',
cached_total_clicks bigint(20) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Cached total click count used for dashboard performance',
cached_unique_clicks bigint(20) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Cached unique click count used for dashboard performance',
created_by bigint(20) UNSIGNED DEFAULT NULL COMMENT 'WordPress user ID that created the smart link',
created_at timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Creation timestamp',
updated_at timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Last update timestamp',
PRIMARY KEY (id),
KEY slug (slug),
KEY campaign_id (campaign_id),
KEY link_type (link_type),
KEY status (status),
KEY expires_at (expires_at),
KEY created_by (created_by),
KEY created_at (created_at)
) $charset_collate;";

$sql_ccspmailer_smartlink_tracking = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_smartlink_tracking (
id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Unique click event identifier',
smartlink_id bigint(20) UNSIGNED NOT NULL COMMENT 'Reference to clicked smart link',
campaign_id bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Associated campaign ID',
subscriber_id bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Associated subscriber/contact ID',
is_automation tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Whether click originated from automation email',
automation_id bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Associated automation workflow ID',
message_id varchar(120) DEFAULT NULL COMMENT 'Unique outbound email identifier used for attribution',
is_unique tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Whether this is the first click from this subscriber for this smart link',
is_bot tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Whether click is likely generated by security scanners or bots',
ip_address varchar(45) DEFAULT NULL COMMENT 'IPv4 or IPv6 address of the visitor',
user_agent varchar(512) DEFAULT NULL COMMENT 'Raw browser/device user agent string',
browser_name varchar(50) DEFAULT NULL COMMENT 'Detected browser. Example: Chrome, Firefox, Safari, Edge',
browser_version varchar(30) DEFAULT NULL COMMENT 'Detected browser version',
os_name varchar(50) DEFAULT NULL COMMENT 'Detected operating system. Example: Windows, Android, iOS, Linux',
os_version varchar(30) DEFAULT NULL COMMENT 'Detected operating system version',
device_type varchar(20) DEFAULT NULL COMMENT 'Detected device type. Example: desktop, mobile, tablet, bot',
device_brand varchar(50) DEFAULT NULL COMMENT 'Detected device manufacturer. Example: Apple, Samsung, Xiaomi',
referer_url varchar(512) DEFAULT NULL COMMENT 'HTTP referrer URL if available',
country_name varchar(100) DEFAULT NULL COMMENT 'Country resolved from IP lookup. Example: India',
country_code char(2) DEFAULT NULL COMMENT 'ISO country code. Example: IN, US, GB',
region_name varchar(100) DEFAULT NULL COMMENT 'State or region. Example: Bihar, California',
city_name varchar(100) DEFAULT NULL COMMENT 'City name. Example: Patna, London',
latitude decimal(10,7) DEFAULT NULL COMMENT 'Latitude coordinate from geolocation lookup',
longitude decimal(10,7) DEFAULT NULL COMMENT 'Longitude coordinate from geolocation lookup',
timezone varchar(60) DEFAULT NULL COMMENT 'Timezone resolved from geolocation. Example: Asia/Kolkata',
asn_number varchar(100) DEFAULT NULL COMMENT 'ASN identifier. Example: AS15169',
asn_org_name varchar(255) DEFAULT NULL COMMENT 'ASN organization. Example: Google LLC, Airtel Broadband',
utm_source varchar(100) DEFAULT NULL COMMENT 'Captured UTM source. Example: newsletter, facebook',
utm_medium varchar(100) DEFAULT NULL COMMENT 'Captured UTM medium. Example: email, social, cpc',
utm_campaign varchar(100) DEFAULT NULL COMMENT 'Captured UTM campaign. Example: black-friday-2026',
utm_content varchar(100) DEFAULT NULL COMMENT 'Captured UTM content used for A/B testing',
utm_term varchar(100) DEFAULT NULL COMMENT 'Captured UTM keyword term',
redirect_status smallint(5) UNSIGNED DEFAULT NULL COMMENT 'HTTP redirect response code. Example: 301, 302',
response_time_ms int(10) UNSIGNED DEFAULT NULL COMMENT 'Tracking and redirect execution time in milliseconds',
action_execution_status varchar(20) DEFAULT NULL COMMENT 'Overall smart link action execution result. Example: success, failed, partial, skipped',
action_execution_log longtext DEFAULT NULL COMMENT 'JSON execution details. Example: add_list, remove_list, add_tag, remove_tag, redirect, trigger_automation, send_email, log_event',
click_timestamp datetime NOT NULL COMMENT 'Actual timestamp when the click occurred',
created_at timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Database insertion timestamp',
PRIMARY KEY (id),
KEY sl_smartlink_id (smartlink_id),
KEY sl_campaign_id (campaign_id),
KEY sl_subscriber_id (subscriber_id),
KEY sl_automation_id (automation_id),
KEY sl_message_id (message_id),
KEY sl_is_bot (is_bot),
KEY sl_click_timestamp (click_timestamp),
KEY sl_country_code (country_code),
KEY sl_browser_name (browser_name),
KEY sl_device_type (device_type),
KEY sl_smartlink_time (smartlink_id, click_timestamp),
KEY sl_campaign_time (campaign_id, click_timestamp),
KEY sl_subscriber_time (subscriber_id, click_timestamp),
KEY sl_smartlink_subscriber (smartlink_id, subscriber_id),
KEY sl_bot_time (is_bot, click_timestamp)
) $charset_collate;";

$sql_webhook_configs_outgoing = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_webhook_configs_outgoing (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Internal webhook configuration ID',
webhook_uuid char(36) NOT NULL COMMENT 'Public unique identifier (UUID) for this webhook configuration',
title varchar(255) NOT NULL COMMENT 'Webhook or integration display title',
description text DEFAULT NULL COMMENT 'Optional description of the webhook purpose',
is_automation tinyint(1) DEFAULT 0 COMMENT 'Whether this webhook is triggered by an automation workflow',
event_triggers longtext DEFAULT NULL COMMENT 'JSON encoded list of events that trigger this webhook (subscriber_created, email_opened, etc.)',
request_url varchar(500) NOT NULL COMMENT 'Target endpoint URL where the webhook request will be sent',
request_method varchar(10) DEFAULT 'POST' COMMENT 'HTTP request method (GET, POST, PUT, PATCH, DELETE)',
request_format varchar(50) DEFAULT 'json' COMMENT 'Payload format (json, form_data, url_encoded, multipart)',
query_params longtext DEFAULT NULL COMMENT 'JSON encoded query parameters appended to the request URL',
headers longtext DEFAULT NULL COMMENT 'JSON encoded custom request headers',
body_type varchar(20) DEFAULT 'all_data' COMMENT 'Payload generation mode (all_data, selected_fields, custom_template)',
payload_mappings longtext DEFAULT NULL COMMENT 'JSON encoded mappings between internal fields and outgoing payload fields',
payload_template longtext DEFAULT NULL COMMENT 'Optional JSON template containing placeholders for dynamic payload generation',
auth_type varchar(50) DEFAULT 'none' COMMENT 'Authentication mechanism (none, bearer, basic, api_key, hmac, custom)',
auth_config longtext DEFAULT NULL COMMENT 'JSON encoded authentication configuration and credentials (encrypted where applicable)',
sign_payload tinyint(1) DEFAULT 0 COMMENT 'Whether request payload signing is enabled',
signature_algorithm varchar(20) DEFAULT NULL COMMENT 'Payload signing algorithm (sha256, sha512, etc.)',
signature_secret varchar(500) DEFAULT NULL COMMENT 'Secret used to generate request signatures (encrypted)',
signature_header varchar(100) DEFAULT NULL COMMENT 'Header name containing the generated payload signature',
status varchar(20) DEFAULT 'active' COMMENT 'Webhook status (draft, active, inactive, paused, archived)',
test_mode tinyint(1) DEFAULT 0 COMMENT 'Whether this webhook is operating in test/debug mode',
queue_enabled tinyint(1) DEFAULT 1 COMMENT 'Whether webhook deliveries should be processed through the queue system',
queue_priority tinyint(3) unsigned DEFAULT 5 COMMENT 'Webhook processing priority where lower values indicate higher priority',
retry_count int(11) DEFAULT 3 COMMENT 'Maximum number of retry attempts for failed deliveries',
retry_delay int(11) DEFAULT 300 COMMENT 'Delay in seconds before retrying failed deliveries',
timeout int(11) DEFAULT 30 COMMENT 'Maximum request timeout in seconds',
expected_status_codes varchar(100) DEFAULT '200,201,202' COMMENT 'Comma separated HTTP status codes considered successful',
rate_limit_count int(11) DEFAULT NULL COMMENT 'Maximum number of requests allowed within the configured rate limit window',
rate_limit_window int(11) DEFAULT NULL COMMENT 'Rate limiting window in seconds',
last_triggered_at datetime NULL COMMENT 'Timestamp of the most recent webhook execution',
last_success_at datetime NULL COMMENT 'Timestamp of the most recent successful delivery',
last_failure_at datetime NULL COMMENT 'Timestamp of the most recent failed delivery',
last_error varchar(500) DEFAULT NULL COMMENT 'Last recorded delivery error message',
total_sent bigint(20) unsigned DEFAULT 0 COMMENT 'Total number of webhook execution attempts',
success_count bigint(20) unsigned DEFAULT 0 COMMENT 'Total number of successful deliveries',
failure_count bigint(20) unsigned DEFAULT 0 COMMENT 'Total number of failed deliveries',
webhook_version varchar(20) DEFAULT '1.0' COMMENT 'Webhook payload version for future compatibility and migrations',
created_by bigint(20) unsigned DEFAULT NULL COMMENT 'WordPress user ID that created this webhook configuration',
created_at datetime DEFAULT CURRENT_TIMESTAMP COMMENT 'Timestamp when this webhook configuration was created',
updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Timestamp when this webhook configuration was last updated',
deleted_at datetime NULL COMMENT 'Soft delete timestamp if the webhook configuration has been archived or deleted',
PRIMARY KEY (id),
KEY webhook_uuid (webhook_uuid),
KEY status (status),
KEY created_at (created_at),
KEY created_by (created_by),
KEY last_triggered_at (last_triggered_at)
) $charset_collate;";

$sql_webhook_logs_outgoing = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_webhook_logs_outgoing (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Internal identifier for this webhook execution log',
log_uuid char(36) DEFAULT NULL COMMENT 'Public UUID for this webhook execution log',
queue_id bigint(20) unsigned DEFAULT NULL COMMENT 'Reference ID of the queue item that generated this log entry',
webhook_id bigint(20) unsigned NOT NULL COMMENT 'Reference ID of the outgoing webhook configuration',
automation_id bigint(20) unsigned DEFAULT NULL COMMENT 'Reference ID of the automation workflow that triggered this execution',
correlation_id varchar(100) DEFAULT NULL COMMENT 'Identifier used to correlate executions, retries and related log entries',
event_type varchar(100) DEFAULT NULL COMMENT 'Event type that triggered this webhook execution',
event_id varchar(191) DEFAULT NULL COMMENT 'External event identifier for tracing and deduplication',
source varchar(100) DEFAULT NULL COMMENT 'Source system, provider or integration name',
triggered_by varchar(100) DEFAULT NULL COMMENT 'Identifier of the entity that triggered this execution (campaign, subscriber, automation, etc.)',
request_url varchar(500) NOT NULL COMMENT 'Destination URL where the webhook request was sent',
request_method varchar(10) NOT NULL COMMENT 'HTTP method used for the request',
request_headers longtext DEFAULT NULL COMMENT 'JSON encoded request headers snapshot',
request_body longtext DEFAULT NULL COMMENT 'Request payload snapshot sent to the destination endpoint',
response_code int(11) DEFAULT NULL COMMENT 'HTTP response status code returned by the endpoint',
response_headers longtext DEFAULT NULL COMMENT 'JSON encoded response headers returned by the endpoint',
response_body longtext DEFAULT NULL COMMENT 'Response body returned by the endpoint',
status varchar(20) DEFAULT 'pending' COMMENT 'Execution status (pending, processing, success, failed, timeout, cancelled)',
retry_count int(11) DEFAULT 0 COMMENT 'Number of retry attempts performed before this execution',
execution_time_ms int(11) DEFAULT NULL COMMENT 'Total execution duration in milliseconds',
error_message varchar(500) DEFAULT NULL COMMENT 'Most recent error message encountered during execution',
worker_id varchar(100) DEFAULT NULL COMMENT 'Identifier of the worker that processed this webhook execution',
ip_address varchar(45) DEFAULT NULL COMMENT 'IP address of the server that initiated the request',
user_agent varchar(512) DEFAULT NULL COMMENT 'User agent string sent with the request',
idempotency_key varchar(191) DEFAULT NULL COMMENT 'Optional key used to prevent duplicate processing',
next_retry_at datetime DEFAULT NULL COMMENT 'Scheduled datetime of the next retry attempt if execution failed',
started_at datetime DEFAULT NULL COMMENT 'Timestamp when request execution started',
completed_at datetime DEFAULT NULL COMMENT 'Timestamp when request execution completed',
created_at datetime DEFAULT CURRENT_TIMESTAMP COMMENT 'Timestamp when this log entry was created',
updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Timestamp when this log entry was last updated',
PRIMARY KEY (id),
KEY idx_queue_id (queue_id),
KEY idx_webhook_id (webhook_id),
KEY idx_automation_id (automation_id),
KEY idx_event_type (event_type),
KEY idx_event_id (event_id),
KEY idx_source (source),
KEY idx_status (status),
KEY idx_created_at (created_at),
KEY idx_correlation_id (correlation_id),
KEY idx_idempotency_key (idempotency_key),
KEY idx_log_uuid (log_uuid),
KEY idx_webhook_status_created (webhook_id, status, created_at),
KEY idx_status_created (status, created_at)
) $charset_collate;";

$sql_webhook_queue = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_webhook_queue_outgoing (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Internal queued webhook record ID',
queue_uuid char(36) DEFAULT NULL COMMENT 'Public UUID for this queued webhook execution',
webhook_id bigint(20) unsigned NOT NULL COMMENT 'Reference ID of the outgoing webhook configuration',
automation_id bigint(20) unsigned DEFAULT NULL COMMENT 'Reference ID of the automation workflow that generated this queue item',
correlation_id varchar(100) DEFAULT NULL COMMENT 'Identifier used to correlate executions, logs and retries',
event_type varchar(100) NOT NULL COMMENT 'Event type that triggered this webhook execution',
event_data longtext DEFAULT NULL COMMENT 'JSON encoded event context data used to generate the payload',
payload_snapshot longtext DEFAULT NULL COMMENT 'Final generated payload snapshot stored at queue time',
request_url varchar(500) DEFAULT NULL COMMENT 'Resolved destination URL used for this execution',
request_method varchar(10) DEFAULT 'POST' COMMENT 'HTTP request method used for this execution',
request_headers longtext DEFAULT NULL COMMENT 'JSON encoded request headers snapshot',
request_body longtext DEFAULT NULL COMMENT 'Final request body snapshot sent to the endpoint',
status varchar(20) DEFAULT 'pending' COMMENT 'Queue status (pending, processing, retrying, completed, failed, cancelled, expired)',
priority tinyint(3) unsigned DEFAULT 10 COMMENT 'Execution priority where lower values are processed first',
attempts int(11) DEFAULT 0 COMMENT 'Number of execution attempts already made',
max_attempts int(11) DEFAULT 3 COMMENT 'Maximum execution attempts allowed before marking permanently failed',
scheduled_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Timestamp when this webhook becomes eligible for processing',
next_retry_at datetime DEFAULT NULL COMMENT 'Timestamp when the next retry attempt should be executed',
started_at datetime DEFAULT NULL COMMENT 'Timestamp when processing of this queue item started',
completed_at datetime DEFAULT NULL COMMENT 'Timestamp when processing of this queue item finished',
last_attempt_at datetime DEFAULT NULL COMMENT 'Timestamp of the most recent execution attempt',
execution_time_ms int(11) DEFAULT NULL COMMENT 'Execution duration in milliseconds for the most recent attempt',
locked_at datetime DEFAULT NULL COMMENT 'Timestamp when this queue item was locked by a worker',
lock_expires_at datetime DEFAULT NULL COMMENT 'Timestamp when the worker lock automatically expires',
worker_id varchar(100) DEFAULT NULL COMMENT 'Identifier of the worker currently processing this queue item',
response_code int(11) DEFAULT NULL COMMENT 'HTTP response status code returned by the destination endpoint',
response_headers longtext DEFAULT NULL COMMENT 'JSON encoded response headers returned by the endpoint',
response_body longtext DEFAULT NULL COMMENT 'Response body returned by the destination endpoint',
error_message varchar(500) DEFAULT NULL COMMENT 'Most recent error message encountered during processing',
created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Timestamp when this queue record was created',
updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Timestamp when this queue record was last updated',
PRIMARY KEY (id),
KEY idx_webhook_id (webhook_id),
KEY idx_automation_id (automation_id),
KEY idx_status (status),
KEY idx_priority (priority),
KEY idx_scheduled_at (scheduled_at),
KEY idx_next_retry_at (next_retry_at),
KEY idx_worker_id (worker_id),
KEY idx_lock_expires_at (lock_expires_at),
KEY idx_created_at (created_at),
KEY idx_status_priority_schedule (status, priority, scheduled_at),
KEY idx_status_retry (status, next_retry_at),
KEY idx_correlation_id (correlation_id),
KEY idx_queue_uuid (queue_uuid)
) $charset_collate;";

$sql_webhook_configs_incoming = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_webhook_configs_incoming (
id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Primary identifier for the incoming webhook configuration',

-- Basic Configuration
name VARCHAR(255) NOT NULL COMMENT 'Human-readable name for the webhook (maps to form.title)',
slug VARCHAR(191) NOT NULL COMMENT 'URL-safe slug identifier used in REST endpoint URL (maps to form.slug)',
endpoint_url VARCHAR(555) DEFAULT NULL COMMENT 'Full URL where the webhook will be received (auto-generated from slug)',
description TEXT DEFAULT NULL COMMENT 'Description of the webhook (maps to form.description)',
method VARCHAR(10) DEFAULT 'POST' COMMENT 'Expected HTTP method (maps to form.http_method)',
route VARCHAR(100) DEFAULT 'none' COMMENT 'Internal processing route/action that will be triggered (maps to form.route)',
source VARCHAR(100) DEFAULT 'generic' COMMENT 'Source system identifier like stripe, zapier, custom',
is_automation TINYINT(1) DEFAULT 0 COMMENT 'Whether this webhook is triggered as part of an automation workflow',
automation_id BIGINT UNSIGNED DEFAULT NULL COMMENT 'Reference to automation workflow if triggered as part of automation',

-- Payload Handling
content_type VARCHAR(100) DEFAULT 'auto' COMMENT 'Expected content type or auto-detect (maps to form.content_type)',
sample_payload LONGTEXT DEFAULT NULL COMMENT 'Sample payload JSON used for mapping reference (maps to form.sample_payload)',

-- Security Settings
verify_signature TINYINT(1) DEFAULT 0 COMMENT 'Whether to verify webhook signature (maps to form.verify_signature)',
secret_key VARCHAR(255) DEFAULT NULL COMMENT 'Endpoint verification secret key (maps to form.secret_key)',
signature_algo VARCHAR(50) DEFAULT 'HMAC-SHA256' COMMENT 'Signature validation algorithm (maps to form.signature_method)',
signature_headers LONGTEXT DEFAULT NULL COMMENT 'JSON array of header configs [{name, is_signature, is_timestamp}] (maps to form.signature_headers)',
sender_signing_secret VARCHAR(255) DEFAULT NULL COMMENT 'Sender-provided signing secret for HMAC (maps to form.sender_signing_secret)',
validation_secret_source VARCHAR(50) DEFAULT 'endpoint' COMMENT 'Which secret to use for validation: endpoint, sender, or both (maps to form.validation_secret_source)',
allowed_ips TEXT DEFAULT NULL COMMENT 'Comma-separated or JSON array of allowed IP addresses (maps to form.allowed_ips)',
max_requests_per_minute INT DEFAULT 50 COMMENT 'Maximum requests per minute allowed (maps to form.max_requests_per_minute)',

-- Processing Settings
request_timeout INT DEFAULT 30 COMMENT 'Timeout in seconds for processing the webhook (maps to form.request_timeout)',
payload_size_limit INT DEFAULT 5120 COMMENT 'Max payload size allowed in KB (maps to form.payload_size_limit)',
expected_response_code VARCHAR(10) DEFAULT '200' COMMENT 'HTTP status code to return to sender on success (maps to form.expected_response_code)',
async_processing TINYINT(1) DEFAULT 1 COMMENT 'Process asynchronously via queue (maps to form.async_processing)',
retry_on_failure TINYINT(1) DEFAULT 0 COMMENT 'Whether to retry processing on failure (maps to form.retry_on_failure)',
max_retries INT DEFAULT 3 COMMENT 'Max number of retry attempts (maps to form.max_retries)',
retry_interval INT DEFAULT 60 COMMENT 'Initial retry interval in seconds (maps to form.retry_interval)',
retry_strategy VARCHAR(50) DEFAULT 'exponential' COMMENT 'Retry strategy: fixed, exponential, or custom (maps to form.retry_strategy)',

-- Data Mapping & Extensibility
field_mapping LONGTEXT DEFAULT NULL COMMENT 'JSON array of mapped fields [{source_path, transform, target_field, custom_field_name}] (maps to form.mappings)',
action VARCHAR(100) DEFAULT NULL COMMENT 'Legacy/Secondary action to perform',
action_config LONGTEXT DEFAULT NULL COMMENT 'JSON configuration for the selected action',
settings LONGTEXT DEFAULT NULL COMMENT 'Additional JSON settings for extensibility',

-- Status & Meta
is_active TINYINT(1) DEFAULT 0 COMMENT 'Whether webhook is active (maps to form.status: 1=active, 0=inactive)',
is_deleted TINYINT(1) DEFAULT 0 COMMENT 'Soft delete flag',
version INT DEFAULT 1 COMMENT 'Configuration version',
created_by BIGINT UNSIGNED DEFAULT NULL COMMENT 'User ID who created this configuration',
updated_by BIGINT UNSIGNED DEFAULT NULL COMMENT 'User ID who last updated this configuration',
created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT 'Creation timestamp',
updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Last update timestamp',

PRIMARY KEY (id),
KEY idx_slug (slug),
KEY idx_source (source),
KEY idx_route (route),
KEY idx_active (is_active),
KEY idx_created_at (created_at)
) $charset_collate;";

$sql_webhook_queue_incoming = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_webhook_queue_incoming (
id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Primary identifier for each queued webhook request',
webhook_id BIGINT UNSIGNED DEFAULT NULL COMMENT 'Reference to incoming webhook configuration',
is_automation TINYINT(1) DEFAULT 0 COMMENT 'Whether this webhook is triggered as part of an automation workflow',
automation_id BIGINT UNSIGNED DEFAULT NULL COMMENT 'Reference to automation workflow if triggered as part of automation',
parent_event_id BIGINT UNSIGNED DEFAULT NULL COMMENT 'Reference to parent webhook queue record if generated from another webhook or workflow',
correlation_id VARCHAR(100) DEFAULT NULL COMMENT 'Correlation identifier used to trace related events and actions across workflows',
source VARCHAR(100) DEFAULT NULL COMMENT 'Source system identifier such as stripe, zapier, custom, webhook, api',
source_plugin VARCHAR(150) DEFAULT NULL COMMENT 'Originating WordPress plugin slug if detected such as woocommerce, wpforms, learndash',
route VARCHAR(100) DEFAULT NULL COMMENT 'Internal route used for processing logic',
method VARCHAR(10) DEFAULT NULL COMMENT 'HTTP method used for the request',
content_type VARCHAR(100) DEFAULT NULL COMMENT 'Content type of incoming request',
payload LONGTEXT NOT NULL COMMENT 'Raw request payload received from webhook',
normalized_payload LONGTEXT DEFAULT NULL COMMENT 'Normalized and mapped payload generated after parsing and transformation',
headers LONGTEXT DEFAULT NULL COMMENT 'JSON encoded request headers',
signature VARCHAR(255) DEFAULT NULL COMMENT 'Extracted signature from request header',
is_signature_valid TINYINT(1) DEFAULT NULL COMMENT 'Whether signature validation passed',
event_id VARCHAR(255) DEFAULT NULL COMMENT 'Unique event identifier from the provider for deduplication',
event_type VARCHAR(150) DEFAULT NULL COMMENT 'Webhook event type such as contact.created, order.completed or invoice.paid',
entity_type VARCHAR(100) DEFAULT NULL COMMENT 'Normalized entity type such as contact, user, order, payment or subscription',
entity_id VARCHAR(255) DEFAULT NULL COMMENT 'Normalized entity identifier extracted from the payload',
status VARCHAR(20) DEFAULT 'pending' COMMENT 'Processing status: pending, processing, success, failed, dead, duplicate, cancelled',
retry_count INT DEFAULT 0 COMMENT 'Number of retry attempts made',
max_retries INT DEFAULT 3 COMMENT 'Maximum retry attempts allowed copied from configuration at queue time',
retry_strategy VARCHAR(50) DEFAULT 'exponential' COMMENT 'Retry strategy used for this job such as exponential, fixed or linear',
next_retry_at DATETIME DEFAULT NULL COMMENT 'Next scheduled retry time',
payload_hash VARCHAR(64) DEFAULT NULL COMMENT 'Hash of payload used for deduplication and integrity checks',
lock_token VARCHAR(100) DEFAULT NULL COMMENT 'Unique processing lock identifier used to prevent concurrent workers processing the same webhook',
processing_started_at DATETIME DEFAULT NULL COMMENT 'Timestamp when processing of the webhook started',
response_code INT DEFAULT NULL COMMENT 'Internal processing code or HTTP response code generated after processing',
response_message TEXT DEFAULT NULL COMMENT 'Short success, warning or error message generated during processing',
processing_log LONGTEXT DEFAULT NULL COMMENT 'Detailed processing log, execution trace and debugging information',
received_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT 'Timestamp when webhook was received',
is_processed TINYINT(1) DEFAULT 0 COMMENT 'Flag indicating whether the webhook has completed processing',
processed_at DATETIME DEFAULT NULL COMMENT 'Timestamp when webhook processing completed',
PRIMARY KEY (id),
KEY idx_webhook (webhook_id),
KEY idx_status (status),
KEY idx_retry (next_retry_at),
KEY idx_hash (payload_hash),
KEY idx_event_id (event_id),
KEY idx_event_type (event_type),
KEY idx_source (source),
KEY idx_source_plugin (source_plugin),
KEY idx_entity_type (entity_type),
KEY idx_entity_id (entity_id),
KEY idx_correlation_id (correlation_id),
KEY idx_received_at (received_at)
) $charset_collate;";

$sql_webhook_logs_incoming = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_webhook_logs_incoming (
id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Primary identifier for each incoming webhook execution log',
queue_id BIGINT UNSIGNED DEFAULT NULL COMMENT 'Reference to incoming webhook queue entry',
webhook_id BIGINT UNSIGNED DEFAULT NULL COMMENT 'Reference to incoming webhook configuration',
automation_id BIGINT UNSIGNED DEFAULT NULL COMMENT 'Reference to automation workflow if triggered as part of automation',
parent_event_id BIGINT UNSIGNED DEFAULT NULL COMMENT 'Reference to parent webhook queue record if this execution originated from another event or workflow',
correlation_id VARCHAR(100) DEFAULT NULL COMMENT 'Correlation identifier used to trace related events and actions across workflows',
is_automation TINYINT(1) DEFAULT 0 COMMENT 'Whether this webhook is triggered as part of an automation workflow',
source VARCHAR(100) DEFAULT NULL COMMENT 'Source system identifier like stripe, zapier, github or custom',
source_plugin VARCHAR(150) DEFAULT NULL COMMENT 'Originating WordPress plugin slug if detected such as woocommerce, wpforms or learndash',
route VARCHAR(100) DEFAULT NULL COMMENT 'Internal route or handler used for processing',
event_id VARCHAR(255) DEFAULT NULL COMMENT 'Unique provider event identifier used for replay and deduplication',
event_type VARCHAR(150) DEFAULT NULL COMMENT 'Webhook event type such as contact.created or invoice.paid',
entity_type VARCHAR(100) DEFAULT NULL COMMENT 'Normalized entity type such as contact, user, order, payment or subscription',
entity_id VARCHAR(255) DEFAULT NULL COMMENT 'Normalized entity identifier extracted from the payload',
action VARCHAR(100) DEFAULT NULL COMMENT 'Internal action executed such as create_contact or update_lead',
destination VARCHAR(150) DEFAULT NULL COMMENT 'Target integration, plugin, service or handler that received the processed event',
destination_type VARCHAR(50) DEFAULT NULL COMMENT 'Destination type such as webhook, wordpress_action, callback, api or automation',
method VARCHAR(10) DEFAULT NULL COMMENT 'HTTP request method received from sender',
content_type VARCHAR(100) DEFAULT NULL COMMENT 'Content type of incoming request',
request_headers LONGTEXT DEFAULT NULL COMMENT 'JSON encoded request headers received from sender',
request_payload LONGTEXT DEFAULT NULL COMMENT 'Raw webhook payload processed by the system',
normalized_payload LONGTEXT DEFAULT NULL COMMENT 'Normalized and transformed payload used internally during processing',
signature VARCHAR(255) DEFAULT NULL COMMENT 'Webhook signature extracted from request headers',
signature_status VARCHAR(20) DEFAULT NULL COMMENT 'Signature validation result: valid, invalid or skipped',
payload_hash VARCHAR(64) DEFAULT NULL COMMENT 'Payload hash or fingerprint used for deduplication',
processing_stage VARCHAR(50) DEFAULT NULL COMMENT 'Current processing stage: received, validated, normalized, queued, processing, dispatched, completed or failed',
status VARCHAR(20) DEFAULT NULL COMMENT 'Final execution status: success, failed, ignored, pending, duplicate or cancelled',
retry_count INT DEFAULT 0 COMMENT 'Number of retry attempts made before this log entry',
retry_strategy VARCHAR(50) DEFAULT NULL COMMENT 'Retry strategy used such as exponential or fixed',
is_replayed TINYINT(1) DEFAULT 0 COMMENT 'Whether webhook execution was replayed manually or automatically',
http_status_code SMALLINT DEFAULT NULL COMMENT 'HTTP response status code returned during processing',
response_data LONGTEXT DEFAULT NULL COMMENT 'Response payload or transformed processing result',
response_message TEXT DEFAULT NULL COMMENT 'Short response or execution message',
error_code VARCHAR(100) DEFAULT NULL COMMENT 'Internal error code or exception identifier associated with processing failure',
error_trace LONGTEXT DEFAULT NULL COMMENT 'Detailed exception stack trace or processing error details',
sender_ip VARCHAR(45) DEFAULT NULL COMMENT 'IP address of webhook sender',
user_agent TEXT DEFAULT NULL COMMENT 'User agent string of webhook sender',
execution_time_ms INT DEFAULT NULL COMMENT 'Total webhook processing time in milliseconds',
worker_name VARCHAR(100) DEFAULT NULL COMMENT 'Worker, cron or process name handling execution',
server_node VARCHAR(100) DEFAULT NULL COMMENT 'Server, node or environment identifier that processed the webhook',
received_at DATETIME DEFAULT NULL COMMENT 'Timestamp when webhook request was originally received',
processed_at DATETIME DEFAULT NULL COMMENT 'Timestamp when webhook processing completed',
created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT 'Timestamp when log entry was created',
PRIMARY KEY (id),
KEY idx_queue_id (queue_id),
KEY idx_webhook_id (webhook_id),
KEY idx_source (source),
KEY idx_source_plugin (source_plugin),
KEY idx_route (route),
KEY idx_event_id (event_id),
KEY idx_event_type (event_type),
KEY idx_entity_type (entity_type),
KEY idx_entity_id (entity_id),
KEY idx_action (action),
KEY idx_destination (destination),
KEY idx_destination_type (destination_type),
KEY idx_processing_stage (processing_stage),
KEY idx_status (status),
KEY idx_signature_status (signature_status),
KEY idx_payload_hash (payload_hash),
KEY idx_retry_count (retry_count),
KEY idx_correlation_id (correlation_id),
KEY idx_error_code (error_code),
KEY idx_received_at (received_at),
KEY idx_processed_at (processed_at),
KEY idx_created_at (created_at)
) $charset_collate;";

$sql_email_provider_only_webhooks = "CREATE TABLE IF NOT EXISTS {$this->wpdb->prefix}ccspmailer_email_provider_webhook_logs (
id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Internal event record ID',
provider VARCHAR(50) NOT NULL COMMENT 'emailit, sendgrid, ses, mailgun, postmark, etc',
provider_event_id VARCHAR(255) NULL COMMENT 'Provider unique event identifier if supplied',
event_hash CHAR(64) NOT NULL COMMENT 'SHA256 hash of raw payload used for deduplication',
event_type VARCHAR(100) NOT NULL COMMENT 'Raw provider event type such as email.delivered, bounce, complaint, click',
event_category VARCHAR(50) NOT NULL DEFAULT 'unknown' COMMENT 'Normalized category: email, bounce, complaint, open, click, subscriber, domain, template, etc',
priority TINYINT UNSIGNED NOT NULL DEFAULT 10 COMMENT 'Job priority (0=high, 10=default)',
status VARCHAR(20) NOT NULL DEFAULT 'pending' COMMENT 'pending, reserved, processing, processed, failed, ignored',
attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Number of processing attempts',
max_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 3 COMMENT 'Maximum allowed retry attempts',
available_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Time when the job is available for processing (supports delayed retries)',
reserved_at DATETIME NULL COMMENT 'Time when the job was reserved by a worker',
reserved_key CHAR(64) NULL COMMENT 'Unique token identifying the worker holding the lock',
payload LONGTEXT NOT NULL COMMENT 'Complete raw webhook payload JSON',
headers LONGTEXT NULL COMMENT 'Request headers JSON for debugging and signature verification',
signature VARCHAR(500) NULL COMMENT 'Webhook signature received from provider',
source_ip VARCHAR(45) NULL COMMENT 'Remote IP that submitted webhook',
is_processed TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Flag indicating if the webhook has been processed',
processed_at DATETIME NULL COMMENT 'Time event processing completed',
last_error TEXT NULL COMMENT 'Last processing error message',
received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Time webhook was received',
PRIMARY KEY (id),
UNIQUE KEY event_hash (event_hash),
KEY idx_queue_poll (status, available_at, priority, id),
KEY provider (provider),
KEY provider_event_id (provider_event_id),
KEY received_at (received_at)
) {$charset_collate};";

require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

dbDelta($sql_subscribers);
dbDelta($sql_subscriber_meta);
dbDelta($sql_lists);
dbDelta($sql_subscriber_lists);
dbDelta($sql_subscriber_tags);
dbDelta($sql_tags);
dbDelta($sql_campaigns);

dbDelta($sql_templates);

dbDelta($sql_sequence_tracker);

dbDelta($sql_automation);
dbDelta($sql_automation_steps);
dbDelta($sql_automation_runs);
dbDelta($sql_automation_logs);
dbDelta($sql_automation_queue);

dbDelta($sql_verification_lists);
dbDelta($sql_verification);

dbDelta($sql_ccspmailer_meta);
dbDelta($sql_email_queue);
dbDelta($sql_campaigns_url_facts);
dbDelta($sql_analytics);
dbDelta($sql_campaign_aggregate);
dbDelta($sql_activity_log);
dbDelta($sql_ccspmailer_smartlink);

dbDelta($sql_webhook_configs_outgoing);
dbDelta($sql_webhook_logs_outgoing);
dbDelta($sql_webhook_queue);

dbDelta($sql_webhook_configs_incoming);
dbDelta($sql_webhook_queue_incoming);
dbDelta($sql_webhook_logs_incoming);

dbDelta($sql_email_provider_only_webhooks);

$this->create_default_lists();

$this->create_default_tags();

$this->create_default_templates();

$this->create_default_subscription_form_settings();

$this->create_default_email_sending_limits();

$this->create_default_debug_log_settings();

}

public function create_default_settings() {
$this->create_default_lists();
$this->create_default_tags();
$this->create_default_email_categories_topics_products();
$this->create_default_templates();
$this->create_default_subscription_form_settings();
$this->create_default_email_sending_limits();
$this->create_default_debug_log_settings();
}

private function create_default_lists() {
$default_lists = array(
array(
'name' => __('Newsletter Subscribers', 'ccsp-mailer'),
'description' => __('Main newsletter list for all subscribers', 'ccsp-mailer'),
'type' => 'list',
'visibility' => 'public'
),
array(
'name' => __('VIP Customers', 'ccsp-mailer'),
'description' => __('High-value customers and premium subscribers', 'ccsp-mailer'),
'type' => 'list',
'visibility' => 'public'
),
array(
'name' => __('Product Updates', 'ccsp-mailer'),
'description' => __('Users interested in product announcements', 'ccsp-mailer'),
'type' => 'list',
'visibility' => 'private'
)
);

foreach ($default_lists as $list) {
$existing = $this->wpdb->get_var($this->wpdb->prepare(
"SELECT id FROM {$this->wpdb->prefix}ccspmailer_lists WHERE name = %s",
$list['name']
));

if (!$existing) {
$this->wpdb->insert(
$this->wpdb->prefix . 'ccspmailer_lists',
$list
);
}
}
}

private function create_default_tags(){

$default_tags = array(
array(
'name' => __('New Subscriber', 'ccsp-mailer'),
'slug' => 'new-subscriber',
'color' => '#3498db',
'description' => __('Tag for newly added subscribers', 'ccsp-mailer'),

),
array(
'name' => __('Engaged', 'ccsp-mailer'),
'slug' => 'engaged',
'color' => '#2ecc71',
'description' => __('Subscribers who frequently open or click emails', 'ccsp-mailer'),

),
array(
'name' => __('VIP', 'ccsp-mailer'),
'slug' => 'vip',
'color' => '#e67e22',
'description' => __('High-value customers or subscribers', 'ccsp-mailer'),

)
);

foreach ($default_tags as $tag) {
$existing = $this->wpdb->get_var($this->wpdb->prepare(
"SELECT id FROM {$this->wpdb->prefix}ccspmailer_tags WHERE name = %s",
$tag['name']
));

if (!$existing) {
$this->wpdb->insert(
$this->wpdb->prefix . 'ccspmailer_tags',
$tag
);
}
}
}

private function create_default_email_categories_topics_products() {

$now = current_time('mysql');

$defaults = array(

'userperf_email_categories' => array(
array('slug' => 'product_updates', 'display_name' => 'Product Updates', 'description' => 'Receive updates about new products, features, and improvements.'),
array('slug' => 'newsletter', 'display_name' => 'Newsletter', 'description' => 'Receive regular newsletters with curated content and updates.'),
array('slug' => 'marketing', 'display_name' => 'Marketing', 'description' => 'Receive marketing communications and promotional content.'),
array('slug' => 'announcements', 'display_name' => 'Announcements', 'description' => 'Receive important announcements and company news.'),
array('slug' => 'weekly_reports', 'display_name' => 'Weekly Reports', 'description' => 'Receive weekly summaries, reports, and performance insights.'),
array('slug' => 'offers', 'display_name' => 'Offers', 'description' => 'Receive exclusive offers, discounts, and special deals.'),
array('slug' => 'blog', 'display_name' => 'Blog', 'description' => 'Receive notifications about new blog posts and articles.'),
array('slug' => 'business', 'display_name' => 'Business', 'description' => 'Receive business-related news, insights, and updates.'),
array('slug' => 'premium_reports', 'display_name' => 'Premium Reports', 'description' => 'Receive premium reports, research, and exclusive insights.'),
array('slug' => 'events', 'display_name' => 'Events', 'description' => 'Receive invitations and updates about upcoming events and webinars.'),
array('slug' => 'tutorials', 'display_name' => 'Tutorials', 'description' => 'Receive tutorials, how-to guides, and educational content.')
),

'userperf_topic_interests' => array(
array('slug' => 'ai', 'display_name' => 'AI', 'description' => 'Artificial intelligence news, trends and insights.'),
array('slug' => 'automation', 'display_name' => 'Automation', 'description' => 'Automation tools, workflows and best practices.'),
array('slug' => 'technology', 'display_name' => 'Technology', 'description' => 'Latest technology news and innovations.'),
array('slug' => 'marketing', 'display_name' => 'Marketing', 'description' => 'Digital marketing strategies and tips.'),
array('slug' => 'web_development', 'display_name' => 'Web Development', 'description' => 'Web development tutorials and resources.'),
array('slug' => 'cybersecurity', 'display_name' => 'Cybersecurity', 'description' => 'Cybersecurity updates and best practices.'),
array('slug' => 'startups', 'display_name' => 'Startups', 'description' => 'Startup news, ideas and growth strategies.'),
array('slug' => 'saas', 'display_name' => 'SaaS', 'description' => 'Software as a Service insights and updates.'),
array('slug' => 'design', 'display_name' => 'Design', 'description' => 'UI, UX and graphic design resources.'),
array('slug' => 'finance', 'display_name' => 'Finance', 'description' => 'Finance, investing and business insights.'),
array('slug' => 'data_science', 'display_name' => 'Data Science', 'description' => 'Data science, analytics and machine learning content.'),
array('slug' => 'productivity', 'display_name' => 'Productivity', 'description' => 'Productivity tips and workflow improvements.'),
array('slug' => 'business', 'display_name' => 'Business', 'description' => 'Business growth and management insights.'),
array('slug' => 'ecommerce', 'display_name' => 'eCommerce', 'description' => 'eCommerce trends, tools and strategies.'),
array('slug' => 'blockchain', 'display_name' => 'Blockchain', 'description' => 'Blockchain technology and industry updates.'),
array('slug' => 'cloud', 'display_name' => 'Cloud', 'description' => 'Cloud computing platforms and services.')
),

'userperf_product_interests' => array(
array('slug' => 'core_platform', 'display_name' => 'Core Platform', 'description' => 'Updates and announcements for the core platform.'),
array('slug' => 'integrations', 'display_name' => 'Integrations', 'description' => 'Integration features and compatibility updates.'),
array('slug' => 'api', 'display_name' => 'API', 'description' => 'API features, changes and developer resources.'),
array('slug' => 'analytics', 'display_name' => 'Analytics', 'description' => 'Analytics features and reporting improvements.'),
array('slug' => 'mobile_app', 'display_name' => 'Mobile App', 'description' => 'Mobile application updates and releases.'),
array('slug' => 'enterprise', 'display_name' => 'Enterprise', 'description' => 'Enterprise features and business solutions.'),
array('slug' => 'ai_assistant', 'display_name' => 'AI Assistant', 'description' => 'AI assistant features and enhancements.'),
array('slug' => 'security', 'display_name' => 'Security', 'description' => 'Security improvements and compliance updates.'),
array('slug' => 'collaboration', 'display_name' => 'Collaboration', 'description' => 'Team collaboration features and enhancements.'),
array('slug' => 'automation', 'display_name' => 'Automation', 'description' => 'Automation capabilities and workflow improvements.')
)

);

foreach ($defaults as $setting_key => $items) {

$existing = $this->wpdb->get_var(
$this->wpdb->prepare(
"SELECT id
FROM {$this->wpdb->prefix}ccspmailer_meta
WHERE object_type = %s
AND `key` = %s",
'setting',
$setting_key
)
);

if ($existing) {
continue;
}

$data = array();

foreach ($items as $index => $item) {

$data[] = array(
'id' => $index + 1,
'slug' => $item['slug'],
'display_name' => $item['display_name'],
'description' => $item['description'],
'status' => 'enabled',
'subscribers_count' => 0,
'created_at' => $now,
'updated_at' => $now
);
}

$this->wpdb->insert(
$this->wpdb->prefix . 'ccspmailer_meta',
array(
'object_type' => 'setting',
'key' => $setting_key,
'value' => wp_json_encode($data),
'created_at' => $now,
'updated_at' => $now
)
);
}
}

private function create_default_templates() {
$newsletter_template = file_get_contents(CCSP_MAILER_PLUGIN_DIR . 'templates/email/newsletter.html');
$promotional_template = file_get_contents(CCSP_MAILER_PLUGIN_DIR . 'templates/email/promotional.html');
$welcome_template = file_get_contents(CCSP_MAILER_PLUGIN_DIR . 'templates/email/welcome.html');

$default_templates = array(
array(
'name' => __('Newsletter Template', 'ccsp-mailer'),
'description' => __('Clean and modern newsletter layout', 'ccsp-mailer'),
'type' => 'email',
'category' => 'newsletter',
'content' => $newsletter_template,
'is_default' => 1
),
array(
'name' => __('Promotional Template', 'ccsp-mailer'),
'description' => __('Perfect for sales and special offers', 'ccsp-mailer'),
'type' => 'email',
'category' => 'promotional',
'content' => $promotional_template,
'is_default' => 1
),
array(
'name' => __('Welcome Template', 'ccsp-mailer'),
'description' => __('Warm welcome for new subscribers', 'ccsp-mailer'),
'type' => 'email',
'category' => 'welcome',
'content' => $welcome_template,
'is_default' => 1
)
);

foreach ($default_templates as $template) {
$existing = $this->wpdb->get_var($this->wpdb->prepare(
"SELECT id FROM {$this->wpdb->prefix}ccspmailer_templates WHERE name = %s",
$template['name']
));

if (!$existing) {
$this->wpdb->insert(
$this->wpdb->prefix . 'ccspmailer_templates',
$template
);
}
}
}

private function create_default_subscription_form_settings() {
$default_settings = array(
'subscription_form_enabled' => array(
'enabled' => true,
'description' => 'Enable subscription forms on frontend'
),
'subscription_form_security_enabled' => array(
'enabled' => false,
'provider' => 'none',
'description' => 'Enable form security'
),
'subscription_form_rate_limit_per_ip' => array(
'enabled' => true,
'max_attempts' => 5,
'window_seconds' => 3600,
'description' => 'Rate limit per IP'
),
'subscription_form_rate_limit_per_email_new' => array(
'enabled' => true,
'max_attempts' => 3,
'window_seconds' => 86400,
'description' => 'Rate limit per email (new)'
),
'subscription_form_rate_limit_per_email_pending' => array(
'enabled' => true,
'max_attempts' => 2,
'window_seconds' => 3600,
'description' => 'Rate limit per email (pending)'
),
'subscription_form_rate_limit_per_email_active' => array(
'enabled' => true,
'max_attempts' => 1,
'window_seconds' => 86400,
'description' => 'Rate limit per email (active)'
),
'subscription_form_rate_limit_global_hourly' => array(
'enabled' => true,
'max_requests' => 100,
'description' => 'Global hourly rate limit'
)
);

foreach ($default_settings as $key => $value) {
$existing = $this->wpdb->get_var($this->wpdb->prepare(
"SELECT id FROM {$this->wpdb->prefix}ccspmailer_meta
WHERE object_type = 'setting' AND `key` = %s",
$key
));

if (!$existing) {
$this->wpdb->insert(
$this->wpdb->prefix . 'ccspmailer_meta',
array(
'object_type' => 'setting',
'key' => $key,
'value' => wp_json_encode($value),
'created_at' => current_time('mysql'),
'updated_at' => current_time('mysql')
),
array('%s', '%s', '%s', '%s', '%s')
);
}
}
}

private function create_default_email_sending_limits() {
$default_limits = array(
// __ccsp_comment: the below daily sending limit can be changed by the site admin anytime from the ui this is just the default value to avoid any kind of quota exhaustion.
'email_daily_limit' => 1000,
'email_rate_limit' => 1,
'email_quota_used_today' => 0,
'email_quota_reset_time' => gmdate('Y-m-d') . ' 00:00:00' ,

);

foreach ($default_limits as $key => $value) {
$existing = $this->wpdb->get_var($this->wpdb->prepare(
"SELECT id FROM {$this->wpdb->prefix}ccspmailer_meta
WHERE object_type = 'setting' AND `key` = %s",
$key
));

if (!$existing) {
$this->wpdb->insert(
$this->wpdb->prefix . 'ccspmailer_meta',
array(
'object_type' => 'setting',
'key' => $key,
'value' => wp_json_encode($value),
'created_at' => current_time('mysql'),
'updated_at' => current_time('mysql')
),
array('%s', '%s', '%s', '%s', '%s')
);
}
}
}

private function create_default_debug_log_settings() {
$default_settings = array(
'debug_logs_enabled' => false,
'debug_logs_min_level' => 'info',
'debug_logs_channel' => 'all',
'debug_logs_stack_traces' => true,
'debug_logs_request_data' => true,
'debug_logs_response_data' => true,
'debug_logs_user_context' => true,
'debug_logs_retention_period' => 30,
'debug_logs_max_file_size' => 5,
'debug_logs_max_files' => 10,
'debug_logs_auto_rotate' => true,
'debug_logs_compress_old_logs' => false,
'debug_logs_include_memory_usage' => true,

'debug_logs_log_format' => 'text',
'debug_logs_date_format' => 'Y-m-d H:i:s',
'debug_logs_include_ip_address' => true,
'debug_logs_deduplication' => true,
'debug_logs_rate_limiting' => true,
'debug_logs_sampling_rate' => 50,
);

foreach ($default_settings as $key => $value) {
$existing = $this->wpdb->get_var(
$this->wpdb->prepare(
"SELECT id
FROM {$this->wpdb->prefix}ccspmailer_meta
WHERE object_type = 'setting'
AND `key` = %s",
$key
)
);

if (!$existing) {
$this->wpdb->insert(
$this->wpdb->prefix . 'ccspmailer_meta',
array(
'object_type' => 'setting',
'key' => $key,
'value' => wp_json_encode($value),
'created_at' => current_time('mysql'),
'updated_at' => current_time('mysql')
),
array('%s', '%s', '%s', '%s', '%s')
);
}
}
}

public function get_subscriber_by_email($email) {
return $this->wpdb->get_row($this->wpdb->prepare(
"SELECT * FROM {$this->wpdb->prefix}ccspmailer_subscribers WHERE email = %s",
$email
));
}

public function get_subscriber_by_id($id) {
return $this->wpdb->get_row($this->wpdb->prepare(
"SELECT * FROM {$this->wpdb->prefix}ccspmailer_subscribers WHERE id = %d",
$id
));
}

public function add_subscriber($data) {

$valid_columns = array(
'email' => '%s',
'unique_id' => '%s',
'contact_owner' => '%d',
'company_id' => '%d',
'prefix' => '%s',
'first_name' => '%s',
'last_name' => '%s',
'timezone' => '%s',
'address_line_1' => '%s',
'address_line_2' => '%s',
'postal_code' => '%s',
'city' => '%s',
'state' => '%s',
'country' => '%s',
'country_code' => '%s',
'latitude' => '%f',
'longitude' => '%f',
'phone' => '%s',
'date_of_birth' => '%s',
'avatar_url' => '%s',
'total_points' => '%d',
'life_time_value' => '%f',
'contact_type' => '%s',
'status' => '%s',
'subscribed_at' => '%s',
'confirmed_at' => '%s',
'unsubscribed_at' => '%s',
'last_activity_at' => '%s',
'last_activity' => '%s',
'ip_address' => '%s',
'referrer' => '%s',
'user_agent' => '%s',
'subscribe_token' => '%s',
'unsubscribe_token' => '%s',
'manage_preferences_token' => '%s',
'custom_fields' => '%s',
'preferences' => '%s',
'preferred_send_time_range_start' => '%s',
'preferred_send_time_range_end' => '%s',
);

$insert_data = array();
$formats = array();

foreach ($valid_columns as $column => $format) {
if (isset($data[$column]) && $data[$column] !== '') {
$insert_data[$column] = $data[$column];
$formats[] = $format;
}
}

if (empty($insert_data['unique_id'])) {
$insert_data['unique_id'] = $this->generate_unique_id();
$formats[] = '%s';
}

if (empty($insert_data['email'])) {
ccsp_log('Error: add_subscriber() called without email', 'error');
return 0;
}

if (empty($insert_data['first_name'])) {
$insert_data['first_name'] = '';
}

if (empty($insert_data['status'])) {
$insert_data['status'] = 'pending';
if (!in_array('status', array_keys($insert_data))) {
$formats[] = '%s';
}
}

if (empty($insert_data['contact_type'])) {
$insert_data['contact_type'] = 'subscriber';
if (!in_array('contact_type', array_keys($insert_data))) {
$formats[] = '%s';
}
}

if (empty($insert_data['subscribed_at'])) {
$insert_data['subscribed_at'] = current_time('mysql');
if (!in_array('subscribed_at', array_keys($insert_data))) {
$formats[] = '%s';
}
}

$result = $this->wpdb->insert(
$this->wpdb->prefix . 'ccspmailer_subscribers',
$insert_data,
$formats
);

if ($result === false) {
ccsp_log('Database Error in add_subscriber(): ' . $this->wpdb->last_error, 'error');
ccsp_log('Insert data: ' . json_encode($insert_data), 'debug');
return 0;
}

return intval($this->wpdb->insert_id);
}

public function generate_unique_id() {
return substr(bin2hex(random_bytes(32)), 0, 24);
}

public function update_subscriber($id, $data) {

$id = intval($id);

if ($id <= 0) {
ccsp_log('Error: update_subscriber() called with invalid subscriber ID', 'error');
return false;
}

$valid_columns = array(
'email' => '%s',
'unique_id' => '%s',
'contact_owner' => '%d',
'company_id' => '%d',
'prefix' => '%s',
'first_name' => '%s',
'last_name' => '%s',
'timezone' => '%s',
'address_line_1' => '%s',
'address_line_2' => '%s',
'postal_code' => '%s',
'city' => '%s',
'state' => '%s',
'country' => '%s',
'country_code' => '%s',
'latitude' => '%f',
'longitude' => '%f',
'phone' => '%s',
'date_of_birth' => '%s',
'avatar_url' => '%s',
'total_points' => '%d',
'life_time_value' => '%f',
'contact_type' => '%s',
'status' => '%s',
'subscribed_at' => '%s',
'confirmed_at' => '%s',
'unsubscribed_at' => '%s',
'last_activity_at' => '%s',
'last_activity' => '%s',
'ip_address' => '%s',
'referrer' => '%s',
'user_agent' => '%s',
'subscribe_token' => '%s',
'unsubscribe_token' => '%s',
'manage_preferences_token' => '%s',
'custom_fields' => '%s',
'preferences' => '%s',

'subscriber_preferences' => '%s',
'subscriber_pause_status' => '%d',
'subscriber_pause_reason' => '%s',
'subscriber_resume_datetime' => '%s',
'subscriber_frequency_setting' => '%s',
'subscriber_unsubscribe_action' => '%s',
'subscriber_unsubscribe_reason' => '%s',
'subscriber_unsubscribe_additional_feedback' => '%s',
'subscriber_preference_categories' => '%s',
'subscriber_interest_topics' => '%s',
'subscriber_product_interests' => '%s',
'subscriber_consent_history' => '%s',
'subscriber_preference_history' => '%s',
'subscriber_preferred_sendtime' => '%s',

'preferred_send_time_range_start' => '%s',
'preferred_send_time_range_end' => '%s',
);

$update_data = array();
$formats = array();

foreach ($valid_columns as $column => $format) {
if (array_key_exists($column, $data)) {
$update_data[$column] = $data[$column];
$formats[] = $format;
}
}

if (empty($update_data)) {
ccsp_log(
'Warning: update_subscriber() called with no valid fields. Subscriber ID: ' . $id,
'warning'
);
return false;
}

$result = $this->wpdb->update(
$this->wpdb->prefix . 'ccspmailer_subscribers',
$update_data,
array('id' => $id),
$formats,
array('%d')
);

if ($result === false) {

ccsp_log(
'Subsciber Update',
'Database Error in update_subscriber(): ' . $this->wpdb->last_error,
'error'
);

ccsp_log(
'Subscriber Update',
'Subscriber ID: ' . $id,
'error'
);

ccsp_log(
'Subscriber Update',
'Update data: ' . wp_json_encode($update_data),
'debug'
);

return false;
}

if ($result === 0) {
ccsp_log(
'update_subscriber(): No rows updated for subscriber ID ' . $id .
'. Record may not exist or data was unchanged.',
'debug'
);
}

return $result;
}

public function add_subscriber_to_list($subscriber_id, $list_id) {
$existing = $this->wpdb->get_var($this->wpdb->prepare(
"SELECT id FROM {$this->wpdb->prefix}ccspmailer_subscriber_lists
WHERE subscriber_id = %d AND list_id = %d",
$subscriber_id, $list_id
));

if (!$existing) {
$this->wpdb->insert(
$this->wpdb->prefix . 'ccspmailer_subscriber_lists',
array(
'subscriber_id' => $subscriber_id,
'list_id' => $list_id
)
);
}
}

public function get_subscriber_by_unique_id($unique_id) {
return $this->wpdb->get_row($this->wpdb->prepare(
"SELECT * FROM {$this->wpdb->prefix}ccspmailer_subscribers WHERE unique_id = %s",
$unique_id
));
}

public function store_confirmation_token($unique_id, $token) {
return $this->wpdb->update(
$this->wpdb->prefix . 'ccspmailer_subscribers',
array('subscribe_token' => $token),
array('unique_id' => $unique_id)
);
}

public function verify_confirmation_token($unique_id, $token) {
$subscriber = $this->get_subscriber_by_unique_id($unique_id);
if ($subscriber && hash_equals($subscriber->subscribe_token, $token)) {
return $subscriber;
}
return false;
}

public function confirm_subscriber($unique_id) {
return $this->wpdb->update(
$this->wpdb->prefix . 'ccspmailer_subscribers',
array(
'status' => 'active',
'confirmed_at' => current_time('mysql'),
'subscribe_token' => ''
),
array('unique_id' => $unique_id)
);
}

public function get_pending_emails($limit = 50) {
$current_time = current_time('mysql');
return $this->wpdb->get_results($this->wpdb->prepare(
"SELECT * FROM {$this->wpdb->prefix}ccspmailer_email_queue
WHERE status = 'pending' AND scheduled_at <= %s
ORDER BY scheduled_at ASC LIMIT %d",
$current_time,
$limit
));
}

public function fetch_and_reserve_pending_emails($limit = 50, $max_age_seconds = 0) {

if ($max_age_seconds > 0) {
$this->recover_stuck_processing($max_age_seconds);
}

$now = current_time('mysql');

$rows = $this->wpdb->get_results($this->wpdb->prepare(
"SELECT id FROM {$this->wpdb->prefix}ccspmailer_email_queue
WHERE status = 'pending' AND scheduled_at <= %s
ORDER BY scheduled_at ASC, id ASC
LIMIT %d",
$now,
$limit
));

if (empty($rows)) {
return array();
}

$ids = array_map('intval', wp_list_pluck($rows, 'id'));
$ids_list = implode(',', $ids);

$update_sql = "UPDATE {$this->wpdb->prefix}ccspmailer_email_queue
SET status = 'processing', updated_at = %s
WHERE id IN ($ids_list) AND status = 'pending'";

$update_query = $this->wpdb->prepare($update_sql, $now);
$this->wpdb->query($update_query);

$placeholders = implode(',', array_fill(0, count($ids), '%d'));
$select_sql = "SELECT * FROM {$this->wpdb->prefix}ccspmailer_email_queue
WHERE id IN ($placeholders) AND status = 'processing'
ORDER BY scheduled_at ASC, id ASC";

$prepared = $this->wpdb->prepare($select_sql, $ids);
$reserved = $this->wpdb->get_results($prepared);

return $reserved;
}

public function recover_stuck_processing($max_age_seconds = 1800) {
if ($max_age_seconds <= 0) {
return;
}

$threshold_ts = time() - intval($max_age_seconds);
$threshold_mysql = gmdate('Y-m-d H:i:s', $threshold_ts);

$sql = $this->wpdb->prepare(
"UPDATE {$this->wpdb->prefix}ccspmailer_email_queue
SET status = 'pending', updated_at = %s
WHERE status = 'processing' AND updated_at <= %s",
current_time('mysql'),
$threshold_mysql
);
$this->wpdb->query($sql);
}

public function update_email_status($id, $status, $error_message = '', $provider_delivery_id = '', $provider_message_id = '') {
$data = array(
'status' => $status,
'sent_at' => current_time('mysql')
);

if ($error_message) {
$data['error_message'] = $error_message;
}

if (!empty($provider_delivery_id)) {
$data['provider_delivery_id'] = sanitize_text_field($provider_delivery_id);
ccsp_log('[CCSP Database] Stored provider_delivery_id: ' . $data['provider_delivery_id'] . ' for email_queue id: ' . $id);
}

if (!empty($provider_message_id)) {
$data['provider_message_id'] = sanitize_text_field($provider_message_id);
ccsp_log('[CCSP Database] Stored provider_message_id: ' .
$data['provider_message_id'] . ' for email_queue id: ' . $id);
}

return $this->wpdb->update(
$this->wpdb->prefix . 'ccspmailer_email_queue',
$data,
array('id' => $id)
);
}

public function increment_sentcount_campaigns($campaign_id, $sent_count = 1) {

return $this->wpdb->query(
$this->wpdb->prepare(
"UPDATE {$this->wpdb->prefix}ccspmailer_campaigns
SET sent_count = sent_count + %d,
sent_at = %s
WHERE id = %d",
(int) $sent_count,
current_time('mysql'),
(int) $campaign_id
)
);
}

public function increment_recurring_run_stats($campaign_id, $sent_count = 1, $run_number = null) {

if (empty($run_number)) {
return false;
}

$campaign = $this->wpdb->get_row(
$this->wpdb->prepare(
"SELECT recurring_stat_json
FROM {$this->wpdb->prefix}ccspmailer_campaigns
WHERE id = %d",
(int) $campaign_id
),
ARRAY_A
);

if (!$campaign) {
return false;
}

$stats = !empty($campaign['recurring_stat_json'])
? json_decode($campaign['recurring_stat_json'], true)
: [];

if (!is_array($stats)) {
$stats = [];
}

if (empty($stats['runs']) || !is_array($stats['runs'])) {
$stats['runs'] = [];
}

$run_found = false;

foreach ($stats['runs'] as &$run) {
if (isset($run['run_number']) && (int)$run['run_number'] === (int)$run_number) {
$run['run_sent'] = isset($run['run_sent'])
? (int)$run['run_sent'] + (int)$sent_count
: (int)$sent_count;

$run_found = true;
break;
}
}
unset($run);

if (!$run_found) {
$stats['runs'][] = [
'run_number' => (int) $run_number,
'run_datetime' => current_time('mysql'),
'run_status' => 'processing',
'run_recipients' => 0,
'run_sent' => (int) $sent_count,
'run_failed' => 0,
'run_opens' => 0,
'run_clicks' => 0,
'run_bounces' => 0,
'run_unsubscribes' => 0,
'run_complaints' => 0,
];
}

return $this->wpdb->update(
"{$this->wpdb->prefix}ccspmailer_campaigns",
[
'recurring_stat_json' => wp_json_encode($stats)
],
['campaign_id' => (int) $campaign_id],
['%s'],
['%d']
);
}

public function update_analytics_email_event($args = array()) {

if (!is_array($args)) {
$args = array(
'campaign_id' => func_get_arg(0) ?? null,
'subscriber_id' => func_get_arg(1) ?? null,
'event_type' => func_get_arg(2) ?? '',
'extra' => func_get_arg(3) ?? array(),
);

if (is_array($args['extra'])) {
$args = array_merge($args, $args['extra']);
}
}

$defaults = array(
'campaign_id' => null,
'subscriber_id' => null,
'event_type' => '',
'event_timestamp' => current_time('mysql'),
);

$args = wp_parse_args($args, $defaults);

$data = array(
'campaign_id' => $args['campaign_id'],
'subscriber_id' => $args['subscriber_id'],
'event_type' => $args['event_type'],
'event_timestamp' => $args['event_timestamp'],
'created_at' => current_time('mysql')
);

$optional_fields = [
'message_id',
'subject_variant',
'recurring_run_id',
'recurring_run_count',
'sequence_run_id',
'sequence_run_count',
'automation_run_id',
'automation_run_count',
'link_id',
'link_url',
'smart_link_id',
'smart_link_slug',
'smart_link_url',
'bounce_type',
'smtp_code',
'unsubscribe_source',
'ip_address',
'user_agent',
'device_type',
'device_brand',
'device_name',
'device_model',
'browser_name',
'browser_version',
'os_name',
'os_version',
'browser_engine',
'client_type',
'cpu_architecture',
'bot_name',
'bot_category',
'country_code',
'country_name',
'city_name',
'region_name',
'asn_number',
'org_name',
'latitude',
'longitude'

];

foreach ($optional_fields as $field) {
if (!empty($args[$field])) {
$data[$field] = $args[$field];
}
}

if (!empty($args['event_data'])) {
$data['event_data'] = wp_json_encode($args['event_data']);
}

return $this->wpdb->insert(
$this->wpdb->prefix . 'ccspmailer_analytics',
$data
);
}

public function log_activity($args = array()) {

if (!is_array($args)) {
$args = array(
'subscriber_id' => func_get_arg(0) ?? null,
'campaign_id' => func_get_arg(1) ?? null,
'actor' => func_get_arg(2) ?? null,
'action' => func_get_arg(3) ?? '',
'description' => func_get_arg(4) ?? '',
'metadata' => func_get_arg(5) ?? array(),
'type' => func_get_arg(6) ?? 'system_event',
'severity' => func_get_arg(7) ?? 'info',
);
}

$defaults = array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => null,
'action' => '',
'description' => '',
'metadata' => array(),
'type' => 'system_event',
'severity' => 'info',
);

$args = wp_parse_args($args, $defaults);

return $this->wpdb->insert(
$this->wpdb->prefix . 'ccspmailer_activity_log',
array(
'activity_type' => $args['type'],
'activity_action' => $args['action'],
'activity_actor' => $args['actor'],
'activity_subscriber_id' => $args['subscriber_id'] ? intval($args['subscriber_id']) : null,
'activity_campaign_id' => $args['campaign_id'] ? intval($args['campaign_id']) : null,
'activity_details' => $args['description'],
'activity_severity' => $args['severity'],
'activity_metadata' => !empty($args['metadata']) ? json_encode($args['metadata']) : null,
'activity_timestamp' => current_time('mysql'),
'created_at' => current_time('mysql')
),
array('%s','%s','%s','%d','%d','%s','%s','%s','%s','%s')
);
}

public function insert_activity_log_new($data = array()) {

$defaults = array(
'activity_type' => 'system_event',
'activity_action' => '',
'activity_actor' => null,
'activity_subscriber_id' => null,
'activity_campaign_id' => null,
'activity_details' => '',
'activity_severity' => 'info',
'activity_metadata' => null,
'activity_timestamp' => current_time('mysql'),
'created_at' => current_time('mysql'),
'event_id' => null,
'correlation_id' => null,
'activity_source' => null,
'activity_status' => null,
'entity_type' => null,
'entity_id' => null,
'parent_activity_id' => null,
'activity_context' => null,
'activity_user_id' => null,
'request_id' => null,
'execution_time_ms' => null,
'queue_id' => null,
'exception_class' => null,
);

$data = wp_parse_args($data, $defaults);

$insert_result = $this->wpdb->insert(
$this->wpdb->prefix . 'ccspmailer_activity_log',
array(
'activity_type' => $data['activity_type'],
'activity_action' => $data['activity_action'],
'activity_actor' => $data['activity_actor'],
'activity_subscriber_id' => $data['activity_subscriber_id'] ? intval($data['activity_subscriber_id']) : null,
'activity_campaign_id' => $data['activity_campaign_id'] ? intval($data['activity_campaign_id']) : null,
'activity_details' => $data['activity_details'],
'activity_severity' => $data['activity_severity'],
'activity_metadata' => !empty($data['activity_metadata']) ? sanitize_text_field($data['activity_metadata']) : null,
'activity_timestamp' => $data['activity_timestamp'],
'created_at' => $data['created_at'],
'event_id' => $data['event_id'],
'correlation_id' => $data['correlation_id'],
'activity_source' => $data['activity_source'],
'activity_status' => $data['activity_status'],
'entity_type' => $data['entity_type'],
'entity_id' => $data['entity_id'] ? intval($data['entity_id']) : null,
'parent_activity_id' => $data['parent_activity_id'] ? intval($data['parent_activity_id']) : null,
'activity_context' => !empty($data['activity_context']) ? sanitize_text_field($data['activity_context']) : null,
'activity_user_id' => $data['activity_user_id'] ? intval($data['activity_user_id']) : null,
'request_id' => $data['request_id'],
'execution_time_ms' => $data['execution_time_ms'] ? intval($data['execution_time_ms']) : null,
'queue_id' => $data['queue_id'] ? intval($data['queue_id']) : null,
'exception_class' => $data['exception_class'],
),
array(
'%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s',
'%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%d', '%s',
'%d', '%d', '%s'
)
);

if (!$insert_result) {
ccsp_log('[Activity Log] Database insert failed', array(
'error' => $this->wpdb->last_error,
'data_keys' => array_keys($data),
), 'error');
return false;
}

return $this->wpdb->insert_id;
}

public function get_subscribers($offset = 0, $limit = 50, $search = '', $status = '', $list_id = 0) {
$wpdb = $this->wpdb;
$where_clauses = array();
$params = array();

$where_clauses[] = '1=1';

if ($search) {
$where_clauses[] = "(s.email LIKE %s OR s.first_name LIKE %s OR s.last_name LIKE %s)";
$search_term = '%' . $wpdb->esc_like($search) . '%';
$params[] = $search_term;
$params[] = $search_term;
$params[] = $search_term;
}

if ($status) {
$where_clauses[] = "s.status = %s";
$params[] = $status;
}

$join = '';
if (!empty($list_id)) {
$join = " INNER JOIN {$wpdb->prefix}ccspmailer_subscriber_lists sl ON sl.subscriber_id = s.id ";
$where_clauses[] = "sl.list_id = %d";
$params[] = intval($list_id);
}

$where = implode(' AND ', $where_clauses);

$select = !empty($join) ? "SELECT DISTINCT s.*" : "SELECT s.*";

$params[] = intval($limit);
$params[] = intval($offset);

$sql = "{$select} FROM {$wpdb->prefix}ccspmailer_subscribers s
{$join}
WHERE {$where}
ORDER BY s.subscribed_at DESC
LIMIT %d OFFSET %d";

return $wpdb->get_results($wpdb->prepare($sql, ...$params));
}

public function get_subscriber_count($search = '', $status = '', $list_id = 0) {
$wpdb = $this->wpdb;
$where_clauses = array();
$params = array();

$where_clauses[] = '1=1';

if ($search) {
$where_clauses[] = "(s.email LIKE %s OR s.first_name LIKE %s OR s.last_name LIKE %s)";
$search_term = '%' . $wpdb->esc_like($search) . '%';
$params[] = $search_term;
$params[] = $search_term;
$params[] = $search_term;
}

if ($status) {
$where_clauses[] = "s.status = %s";
$params[] = $status;
}

$join = '';
if (!empty($list_id)) {
$join = " INNER JOIN {$wpdb->prefix}ccspmailer_subscriber_lists sl ON sl.subscriber_id = s.id ";
$where_clauses[] = "sl.list_id = %d";
$params[] = intval($list_id);

$select = "COUNT(DISTINCT s.id)";
} else {
$select = "COUNT(*)";
}

$where = implode(' AND ', $where_clauses);

$sql = "SELECT {$select} FROM {$wpdb->prefix}ccspmailer_subscribers s
{$join}
WHERE {$where}";

return intval($wpdb->get_var($wpdb->prepare($sql, ...$params)));
}

public function get_lists() {
return $this->wpdb->get_results(
"SELECT * FROM {$this->wpdb->prefix}ccspmailer_lists ORDER BY name ASC"
);
}

public function get_tags() {
return $this->wpdb->get_results(
"SELECT * FROM {$this->wpdb->prefix}ccspmailer_tags ORDER BY name ASC"
);
}

public function get_public_lists() {
return $this->wpdb->get_results(
"SELECT * FROM {$this->wpdb->prefix}ccspmailer_lists WHERE visibility = 'public' ORDER BY name ASC"
);
}

public function get_campaigns_for_smartlink() {
return $this->wpdb->get_results(
"SELECT id, name FROM {$this->wpdb->prefix}ccspmailer_campaigns where campaign_type = 'normal_campaign' ORDER BY name ASC"
);
}

public function get_campaigns($offset = 0, $limit = 50, $search = '') {
$where_clause = '1=1';
$where_values = array();

if ($search) {
$where_clause = "name LIKE %s OR subject LIKE %s";
$search_term = '%' . $this->wpdb->esc_like($search) . '%';
$where_values[] = $search_term;
$where_values[] = $search_term;
}

$where_values[] = $limit;
$where_values[] = $offset;

$query = "SELECT * FROM {$this->wpdb->prefix}ccspmailer_campaigns
WHERE {$where_clause}
ORDER BY created_at DESC
LIMIT %d OFFSET %d";

if (!empty($where_values)) {
return $this->wpdb->get_results($this->wpdb->prepare($query, $where_values));
} else {
return $this->wpdb->get_results($query);
}
}

public function cleanup_old_logs($days = 300) {
$this->wpdb->query($this->wpdb->prepare(
"DELETE FROM {$this->wpdb->prefix}ccspmailer_activity_log
WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
$days
));

$this->wpdb->query($this->wpdb->prepare(
"DELETE FROM {$this->wpdb->prefix}ccspmailer_analytics
WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
$days
));

$this->wpdb->query(
$this->wpdb->prepare(
"DELETE FROM {$this->wpdb->prefix}ccspmailer_email_queue
WHERE status = 'sent'
AND sent_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
30
)
);
}

public function get_lists_with_counts() {
$wpdb = $this->get_wpdb();
$lists_table = $wpdb->prefix . 'ccspmailer_lists';
$subscriber_lists_table = $wpdb->prefix . 'ccspmailer_subscriber_lists';

$sql = "SELECT l.*, COUNT(sl.subscriber_id) AS subscriber_count
FROM $lists_table l
LEFT JOIN $subscriber_lists_table sl ON l.id = sl.list_id
GROUP BY l.id
ORDER BY l.name ASC";
return $wpdb->get_results($sql);
}

public function create_list($data) {

if (!isset($data['type'])) {
$data['type'] = 'list';
}
if (!isset($data['conditions'])) {
$data['conditions'] = '';
}
if (!isset($data['created_at'])) {
$data['created_at'] = current_time('mysql');
}
if (!isset($data['updated_at'])) {
$data['updated_at'] = current_time('mysql');
}

$result = $this->wpdb->insert(
$this->wpdb->prefix . 'ccspmailer_lists',
$data
);
if ($result) {
return $this->wpdb->insert_id;
}
return false;
}

public function create_verification_list($name, $total_emails = 0) {
$this->wpdb->insert(
$this->wpdb->prefix . 'ccspmailer_email_verification_lists',
array(
'name' => $name,
'total_emails' => intval($total_emails),
'created_at' => current_time('mysql'),
'updated_at' => current_time('mysql')
)
);
return $this->wpdb->insert_id ? intval($this->wpdb->insert_id) : false;
}

public function fetch_pending_verification_records($list_id, $limit = 50) {
return $this->wpdb->get_results($this->wpdb->prepare(
"SELECT * FROM {$this->wpdb->prefix}ccspmailer_email_verification WHERE list_id = %d AND status = 'pending' ORDER BY id ASC LIMIT %d",
$list_id, $limit
));
}

public function update_verification_record($id, $data = array()) {
if (empty($data) || !$id) return false;
$data['updated_at'] = current_time('mysql');

if (isset($data['attributes']) && is_array($data['attributes'])) {

$data['attributes'] = wp_json_encode($data['attributes']);
}

return $this->wpdb->update($this->wpdb->prefix . 'ccspmailer_email_verification', $data, array('id' => $id));
}

public function get_verification_results($list_id, $offset = 0, $limit = 50, $search = '') {
$where = 'WHERE list_id = %d';
$params = array(intval($list_id));
if ($search) {
$where .= " AND (email LIKE %s OR domain LIKE %s OR status LIKE %s)";
$search_term = '%' . $this->wpdb->esc_like($search) . '%';
$params[] = $search_term;
$params[] = $search_term;
$params[] = $search_term;
}
$params[] = intval($limit);
$params[] = intval($offset);
$sql = "SELECT * FROM {$this->wpdb->prefix}ccspmailer_email_verification $where ORDER BY id DESC LIMIT %d OFFSET %d";
return $this->wpdb->get_results($this->wpdb->prepare($sql, ...$params));
}

public function get_verification_results_count($list_id, $search = '') {
$where = 'WHERE list_id = %d';
$params = array(intval($list_id));
if ($search) {
$where .= " AND (email LIKE %s OR domain LIKE %s OR status LIKE %s)";
$search_term = '%' . $this->wpdb->esc_like($search) . '%';
$params[] = $search_term;
$params[] = $search_term;
$params[] = $search_term;
}
$sql = "SELECT COUNT(*) FROM {$this->wpdb->prefix}ccspmailer_email_verification $where";
return intval($this->wpdb->get_var($this->wpdb->prepare($sql, ...$params)));
}

public function get_verification_list($id) {
return $this->wpdb->get_row($this->wpdb->prepare(
"SELECT * FROM {$this->wpdb->prefix}ccspmailer_email_verification_lists WHERE id = %d",
$id
));
}

public function get_recent_verification_lists($limit = 6) {
return $this->wpdb->get_results($this->wpdb->prepare(
"SELECT * FROM {$this->wpdb->prefix}ccspmailer_email_verification_lists ORDER BY created_at DESC LIMIT %d",
intval($limit)
));
}

public function get_templates() {
$wpdb = $this->get_wpdb();
$templates_table = $wpdb->prefix . 'ccspmailer_templates';
$sql = "SELECT * FROM $templates_table";
return $wpdb->get_results($sql);
}

public function get_template_by_id($id) {
$wpdb = $this->get_wpdb();
$templates_table = $wpdb->prefix . 'ccspmailer_templates';
$sql = $wpdb->prepare("SELECT * FROM $templates_table WHERE id = %d", $id);
$template = $wpdb->get_row($sql);
if ($template) {
$template->content = stripslashes($template->content);
}

return $template;
}

public function create_campaign($campaign_data) {

$defaults = array(
'name' => '',
'subject' => '',
'content' => '',
'type' => 'newsletter',
'status' => 'draft',
'from_name' => get_option('ccspmailer_from_name', get_bloginfo('name')),
'from_email' => get_option('ccspmailer_from_email', get_option('admin_email')),
'reply_to' => get_option('ccspmailer_reply_to', get_option('admin_email')),
'template_id' => null,
'list_ids' => '',
'segment_conditions' => '',
'scheduled_at' => null,
'sent_at' => null,
'created_at' => current_time('mysql'),
'updated_at' => current_time('mysql'),
'settings' => '',
);

$data = array_merge($defaults, $campaign_data);

$allowed_keys = array(
'name', 'subject', 'content', 'type', 'status', 'from_name', 'from_email', 'reply_to',
'template_id', 'list_ids', 'segment_conditions', 'scheduled_at', 'sent_at',
'created_at', 'updated_at', 'settings'
);
$insert_data = array();
foreach ($allowed_keys as $key) {
if (array_key_exists($key, $data)) {
$insert_data[$key] = $data[$key];
}
}

$result = $this->wpdb->insert(
$this->wpdb->prefix . 'ccspmailer_campaigns',
$insert_data
);

if ($result) {

return $this->wpdb->insert_id;
}
ccsp_log('Campaign creation failed. Last error: ' . print_r($this->wpdb->last_error, true));
return false;
}

public function get_campaign_by_id($id) {
$wpdb = $this->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_campaigns';
$sql = $wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id);
return $wpdb->get_row($sql);
}

public function update_campaign($id, $data) {
$wpdb = $this->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_campaigns';
$data['updated_at'] = current_time('mysql');
return $wpdb->update($table, $data, array('id' => $id));
}

public function create_template($data) {
$table = $this->wpdb->prefix . 'ccspmailer_templates';

$defaults = array(
'name' => '',
'description' => '',
'type' => 'email',
'category' => '',
'content' => '',
'email_html' => '',
'email_text' => '',
'email_images' => '',
'thumbnail' => '',
'is_default' => 0,
'created_at' => current_time('mysql'),
'updated_at' => current_time('mysql')
);
$data = array_merge($defaults, $data);

if (isset($data['email_images']) && is_array($data['email_images'])) {
$data['email_images'] = wp_json_encode($data['email_images']);
}

$result = $this->wpdb->insert($table, $data);
if ($result) {
return $this->wpdb->insert_id;
}
return false;
}

public function get_table_size_bytes($table) {
$wpdb = $this->wpdb;
$full_table = $wpdb->prefix . $table;

$row = $wpdb->get_row(
$wpdb->prepare(
"SELECT DATA_LENGTH, INDEX_LENGTH FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s",
DB_NAME,
$full_table
),
ARRAY_A
);

if (empty($row)) {
return 0;
}

return intval($row['DATA_LENGTH']) + intval($row['INDEX_LENGTH']);
}

public function format_bytes($bytes, $decimals = 2) {
if ($bytes <= 0) {
return '0 B';
}
$units = array('B','KB','MB','GB','TB');
$i = (int) floor(log($bytes, 1024));
$i = min($i, count($units) - 1);
$value = $bytes / pow(1024, $i);
return round($value, $decimals) . ' ' . $units[$i];
}

public function insert_verification_records($list_id, $emails = array(), $limit = 100) {
if (empty($emails) || !$list_id) return 0;

$inserted = 0;
$table = $this->wpdb->prefix . 'ccspmailer_email_verification';
$count = 0;

require_once(CCSP_MAILER_INCLUDES_DIR . 'class-ccsp-email-verifier.php');
$verifier = new CCSP_Mailer_Email_Verifier();

foreach ($emails as $raw) {
if ($count >= $limit) break;

$email = trim($raw);
if ($email === '') continue;

$report = $verifier->verify($email);

$display_status = $report['status'];
if ($display_status === 'failed') {
$display_status = 'invalid';
} elseif ($display_status !== 'valid' && $display_status !== 'invalid') {
$display_status = 'risky';
}

$data = array(
'list_id' => $list_id,
'email' => $report['email'],
'domain' => $report['domain'],
'status' => $display_status,
'attributes' => wp_json_encode($report['attributes']),
'score' => $report['score'],
'smtp_status' => $report['smtp_status'],
'error_message' => $report['error_message'],
'verified_at' => $report['verified_at'],
'created_at' => current_time('mysql'),
'updated_at' => current_time('mysql')
);

$this->wpdb->insert($table, $data);
if ($this->wpdb->insert_id) $inserted++;
$count++;
}

$this->recompute_verification_counts($list_id);

return $inserted;
}

public function recompute_verification_counts($list_id) {
$table = $this->wpdb->prefix . 'ccspmailer_email_verification';
$list_table = $this->wpdb->prefix . 'ccspmailer_email_verification_lists';

$total = intval($this->wpdb->get_var($this->wpdb->prepare(
"SELECT COUNT(*) FROM $table WHERE list_id = %d",
$list_id
)));

$processed = intval($this->wpdb->get_var($this->wpdb->prepare(
"SELECT COUNT(*) FROM $table WHERE list_id = %d AND status != 'pending'",
$list_id
)));

$success = intval($this->wpdb->get_var($this->wpdb->prepare(
"SELECT COUNT(*) FROM $table WHERE list_id = %d AND status = 'valid'",
$list_id
)));

$failed = intval($this->wpdb->get_var($this->wpdb->prepare(
"SELECT COUNT(*) FROM $table WHERE list_id = %d AND status IN ('invalid','failed')",
$list_id
)));

$this->wpdb->update(
$list_table,
array(
'total_emails' => $total,
'processed_count' => $processed,
'success_count' => $success,
'failed_count' => $failed,
'updated_at' => current_time('mysql')
),
array('id' => $list_id)
);

return array(
'total' => $total,
'processed' => $processed,
'success' => $success,
'failed' => $failed
);
}

public function get_campaign_stats($campaign_id) {
$stats = $this->wpdb->get_row($this->wpdb->prepare(
"SELECT
COUNT(*) as total,
SUM(CASE WHEN event_type = 'opened' THEN 1 ELSE 0 END) as opens,
SUM(CASE WHEN event_type = 'clicked' THEN 1 ELSE 0 END) as clicks,
SUM(CASE WHEN event_type = 'bounced' THEN 1 ELSE 0 END) as bounces,
SUM(CASE WHEN event_type = 'complained' THEN 1 ELSE 0 END) as complaints,
SUM(CASE WHEN event_type = 'unsubscribed' THEN 1 ELSE 0 END) as unsubscribes,
SUM(CASE WHEN event_type = 'delivered' THEN 1 ELSE 0 END) as delivered,
SUM(CASE WHEN event_type = 'sent' THEN 1 ELSE 0 END) as sent
FROM {$this->wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d",
$campaign_id
));

return array(
'total_events' => intval($stats->total ?? 0),
'opens' => intval($stats->opens ?? 0),
'clicks' => intval($stats->clicks ?? 0),
'bounces' => intval($stats->bounces ?? 0),
'complaints' => intval($stats->complaints ?? 0),
'unsubscribes' => intval($stats->unsubscribes ?? 0),
'delivered' => intval($stats->delivered ?? 0),
'sent' => intval($stats->sent ?? 0)
);
}

public function get_smartlinks() {
$table = $this->wpdb->prefix . 'ccspmailer_smartlinks';
return $this->wpdb->get_results("SELECT * FROM $table ORDER BY created_at DESC");
}

public function get_smartlink_by_code($code) {
$table = $this->wpdb->prefix . 'ccspmailer_smartlinks';
return $this->wpdb->get_row($this->wpdb->prepare(
"SELECT * FROM $table WHERE slug = %s AND status = 'active'",
$code
));
}

public function increment_smartlink_clicks($id) {
$table = $this->wpdb->prefix . 'ccspmailer_smartlinks';
return $this->wpdb->query($this->wpdb->prepare(
"UPDATE $table SET contact_clicks = contact_clicks + 1, all_clicks = all_clicks + 1 WHERE id = %d",
$id
));
}

public function get_smartlink_by_id($id) {
$table = $this->wpdb->prefix . 'ccspmailer_smartlinks';
return $this->wpdb->get_row($this->wpdb->prepare(
"SELECT * FROM $table WHERE id = %d",
$id
));
}

private function ccsp_meta_table_exists() {
$table = $this->wpdb->prefix . 'ccspmailer_meta';

$found = $this->wpdb->get_var(
$this->wpdb->prepare(
'SHOW TABLES LIKE %s',
$this->wpdb->esc_like($table)
)
);

return $found === $table;
}

public function get_setting_op($key, $default = null) {

if (!$this->ccsp_meta_table_exists()) {
return $default;
}

$result = $this->wpdb->get_var($this->wpdb->prepare(
"SELECT value FROM {$this->wpdb->prefix}ccspmailer_meta
WHERE object_type = 'setting' AND `key` = %s
LIMIT 1",
$key
));

if ($result === null) {
return $default;
}

$decoded = json_decode($result, true);
if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
return $decoded;
}

return $result;
}

public function get_settings_op($keys = array()) {

if (!$this->ccsp_meta_table_exists()) {
return array();
}

if (empty($keys)) {

$results = $this->wpdb->get_results(
"SELECT `key`, `value` FROM {$this->wpdb->prefix}ccspmailer_meta
WHERE object_type = 'setting'
ORDER BY `key` ASC"
);
} else {
$placeholders = implode(',', array_fill(0, count($keys), '%s'));
$results = $this->wpdb->get_results($this->wpdb->prepare(
"SELECT `key`, `value` FROM {$this->wpdb->prefix}ccspmailer_meta
WHERE object_type = 'setting' AND `key` IN ($placeholders)",
...$keys
));
}

$settings = array();
foreach ($results as $row) {
$decoded = json_decode($row->value, true);
$settings[$row->key] = (json_last_error() === JSON_ERROR_NONE && is_array($decoded))
? $decoded
: $row->value;
}

return $settings;
}

public function save_setting_op($key, $value) {

if (is_array($value) || is_object($value)) {
$value = wp_json_encode($value);
}

$existing = $this->wpdb->get_var($this->wpdb->prepare(
"SELECT id FROM {$this->wpdb->prefix}ccspmailer_meta
WHERE object_type = 'setting' AND `key` = %s",
$key
));

if ($existing) {

return $this->wpdb->update(
$this->wpdb->prefix . 'ccspmailer_meta',
array(
'value' => $value,
'updated_at' => current_time('mysql')
),
array(
'object_type' => 'setting',
'key' => $key
),
array('%s', '%s'),
array('%s', '%s')
) !== false;
} else {

return $this->wpdb->insert(
$this->wpdb->prefix . 'ccspmailer_meta',
array(
'object_type' => 'setting',
'key' => $key,
'value' => $value,
'created_at' => current_time('mysql'),
'updated_at' => current_time('mysql')
),
array('%s', '%s', '%s', '%s', '%s')
) !== false;
}
}

public function get_setting_or_option($meta_key, $option_key = null, $default = null) {

$meta_value = $this->get_setting_op($meta_key, null);
if ($meta_value !== null) {
return $meta_value;
}

if ($option_key) {
return get_option($option_key, $default);
}

return $default;
}

public function get_setting_meta($key, $default = null) {

if (!$this->ccsp_meta_table_exists()) {
return $default;
}

$row = $this->wpdb->get_row($this->wpdb->prepare(
"SELECT `value`, `object_type`, `created_at`, `updated_at` FROM {$this->wpdb->prefix}ccspmailer_meta WHERE `key` = %s ORDER BY id DESC LIMIT 1",
$key
));

if (!$row) {
return $default;
}

$value = $row->value;
$type = $row->object_type ?? 'string';

switch ($type) {
case 'boolean':

if ($value === '1' || strtolower($value) === 'true') return true;
return false;
case 'integer':
return intval($value);
case 'float':
case 'double':
return floatval($value);
case 'json':
case 'array':
case 'object':
$decoded = json_decode($value, true);
return (json_last_error() === JSON_ERROR_NONE) ? $decoded : $default;
case 'timestamp':
return $value;
default:
return $value;
}
}

public function get_settings_meta($keys = array(), $prefix = 'pn_gen_setting_') {

if (!$this->ccsp_meta_table_exists()) {
return array();
}

$results = array();

if (empty($keys)) {
$rows = $this->wpdb->get_results($this->wpdb->prepare(
"SELECT `key`,`value`,`object_type` FROM {$this->wpdb->prefix}ccspmailer_meta WHERE `key` LIKE %s ORDER BY `key` ASC, id DESC",
$prefix . '%'
));
} else {
$placeholders = implode(',', array_fill(0, count($keys), '%s'));
$rows = $this->wpdb->get_results($this->wpdb->prepare(
"SELECT `key`,`value`,`object_type` FROM {$this->wpdb->prefix}ccspmailer_meta WHERE `key` IN ($placeholders)",
...$keys
));
}

$seen = array();
if (!empty($rows)) {
foreach ($rows as $row) {
if (isset($seen[$row->key])) {
continue;
}
$seen[$row->key] = true;

$value = $row->value;
$type = $row->object_type ?? 'string';
switch ($type) {
case 'boolean':
$results[$row->key] = ($value === '1' || strtolower($value) === 'true');
break;
case 'integer':
$results[$row->key] = intval($value);
break;
case 'float':
case 'double':
$results[$row->key] = floatval($value);
break;
case 'json':
case 'array':
case 'object':
$decoded = json_decode($value, true);
$results[$row->key] = (json_last_error() === JSON_ERROR_NONE) ? $decoded : $value;
break;
default:
$results[$row->key] = $value;
break;
}
}
}

return $results;
}

public function save_setting_meta($key, $value, $data_type = null) {

if ($data_type === null) {
if (is_bool($value)) {
$data_type = 'boolean';
} elseif (is_int($value)) {
$data_type = 'integer';
} elseif (is_float($value)) {
$data_type = 'float';
} elseif (is_array($value) || is_object($value)) {
$data_type = 'json';
} else {
$data_type = 'string';
}
}

if ($data_type === 'boolean') {
$store_value = $value ? '1' : '0';
} elseif ($data_type === 'json') {
$store_value = wp_json_encode($value);
} else {
$store_value = (string) $value;
}

$now = current_time('mysql');

$existing_id = $this->wpdb->get_var($this->wpdb->prepare(
"SELECT id FROM {$this->wpdb->prefix}ccspmailer_meta WHERE `key` = %s LIMIT 1",
$key
));

if ($existing_id) {
$updated = $this->wpdb->update(
$this->wpdb->prefix . 'ccspmailer_meta',
array(
'value' => $store_value,
'object_type' => $data_type,
'updated_at' => $now
),
array('id' => intval($existing_id)),
array('%s', '%s', '%s'),
array('%d')
);
return ($updated !== false);
} else {
return $this->wpdb->insert(
$this->wpdb->prefix . 'ccspmailer_meta',
array(
'object_type' => $data_type,
'object_id' => null,
'key' => $key,
'value' => $store_value,
'created_at' => $now,
'updated_at' => $now
),
array('%s', '%d', '%s', '%s', '%s', '%s')
) !== false;
}
}

public function save_settings_meta($assoc = array(), $types = null) {
$results = array();
if (empty($assoc) || !is_array($assoc)) {
return $results;
}

foreach ($assoc as $k => $v) {
$type = null;
if (is_array($types) && array_key_exists($k, $types)) {
$type = $types[$k];
}
$ok = $this->save_setting_meta($k, $v, $type);
$results[$k] = (bool) $ok;
}

return $results;
}

public function ensure_upload_dir() {
$upload_dir = wp_upload_dir();
$geoinfo_dir = $upload_dir['basedir'] . '/ccsp_mailer-geoinfo';

if (!is_dir($geoinfo_dir)) {
wp_mkdir_p($geoinfo_dir);

$htaccess_content = "Deny from all\n";
file_put_contents($geoinfo_dir . '/.htaccess', $htaccess_content);
}

return $geoinfo_dir;
}

public function get_campaigns_needing_aggregation() {
return $this->wpdb->get_results(
"SELECT c.id, c.name, c.campaign_type, c.email_subject, c.from_email
FROM {$this->wpdb->prefix}ccspmailer_campaigns c
LEFT JOIN {$this->wpdb->prefix}ccspmailer_campaign_aggregate ca ON c.id = ca.campaign_id
WHERE c.campaign_status IN ('sent', 'processing', 'completed')
AND (ca.id IS NULL OR ca.updated_at < DATE_SUB(NOW(), INTERVAL 1 DAY))
ORDER BY c.id DESC
LIMIT 500"
);
}

public function get_campaign_aggregate($campaign_id) {
return $this->wpdb->get_row($this->wpdb->prepare(
"SELECT * FROM {$this->wpdb->prefix}ccspmailer_campaign_aggregate
WHERE campaign_id = %d",
$campaign_id
));
}

public function cleanup_old_analytics($days = 90) {
$deleted = $this->wpdb->query($this->wpdb->prepare(
"DELETE FROM {$this->wpdb->prefix}ccspmailer_analytics
WHERE processed = 1 AND created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
$days
));

return intval($deleted);
}

public function get_device_breakdown_nested($days = 30, $metric_type = 'opens') {
$start_date = gmdate('Y-m-d', strtotime("-$days days"));
$end_date = gmdate('Y-m-d');

$event_types = array();
if ($metric_type === 'opens') {
$event_types = array('opened');
} elseif ($metric_type === 'clicks') {
$event_types = array('clicked');
} else {
$event_types = array('opened', 'clicked');
}

$event_placeholders = implode(',', array_fill(0, count($event_types), '%s'));

$sql = "
SELECT
COALESCE(device_type, 'Unknown') as device_type,
COALESCE(country_name, 'Unknown') as country,
COALESCE(country_code, 'XX') as country_code,
COALESCE(city_name, 'Unknown') as city,
COUNT(*) as total_count,
SUM(CASE WHEN event_type = 'opened' THEN 1 ELSE 0 END) as open_count,
SUM(CASE WHEN event_type = 'clicked' THEN 1 ELSE 0 END) as click_count
FROM {$this->wpdb->prefix}ccspmailer_analytics
WHERE event_type IN ($event_placeholders)
AND DATE(event_timestamp) BETWEEN %s AND %s
GROUP BY device_type, country_name, country_code, city_name
ORDER BY device_type ASC, total_count DESC
";

$params = array_merge($event_types, array($start_date, $end_date));
$results = $this->wpdb->get_results($this->wpdb->prepare($sql, ...$params));

$inner_series = array();
$outer_series = array();
$device_country_matrix = array();
$device_totals = array();
$legend = array();

$device_colors = array(
'Desktop' => '#0d9488',
'Mobile' => '#6366f1',
'Tablet' => '#f59e0b',
'Bot' => '#ef4444'
);

$country_colors = array(
'#14b8a6', '#818cf8', '#fbbf24', '#ef5350', '#66bb6a',
'#29b6f6', '#ab47bc', '#ec407a', '#26a69a', '#42a5f5'
);

if (empty($results)) {
return array(
'inner_series' => array(),
'outer_series' => array(),
'legend' => array(),
'device_country_matrix' => array()
);
}

$device_breakdown = array();
foreach ($results as $row) {
$device = $row->device_type ?: 'Unknown';

if (!isset($device_breakdown[$device])) {
$device_breakdown[$device] = array(
'device' => $device,
'total' => 0,
'opens' => 0,
'clicks' => 0,
'countries' => array()
);
}

$device_breakdown[$device]['total'] += intval($row->total_count);
$device_breakdown[$device]['opens'] += intval($row->open_count);
$device_breakdown[$device]['clicks'] += intval($row->click_count);

$country_key = $row->country . ' (' . $row->country_code . ')';
if (!isset($device_breakdown[$device]['countries'][$country_key])) {
$device_breakdown[$device]['countries'][$country_key] = array(
'country' => $row->country,
'country_code' => $row->country_code,
'total' => 0,
'opens' => 0,
'clicks' => 0,
'cities' => array()
);
}

$device_breakdown[$device]['countries'][$country_key]['total'] += intval($row->total_count);
$device_breakdown[$device]['countries'][$country_key]['opens'] += intval($row->open_count);
$device_breakdown[$device]['countries'][$country_key]['clicks'] += intval($row->click_count);

$city = $row->city ?: 'Unknown';
if (!isset($device_breakdown[$device]['countries'][$country_key]['cities'][$city])) {
$device_breakdown[$device]['countries'][$country_key]['cities'][$city] = array(
'city' => $city,
'total' => 0,
'opens' => 0,
'clicks' => 0
);
}

$device_breakdown[$device]['countries'][$country_key]['cities'][$city]['total'] += intval($row->total_count);
$device_breakdown[$device]['countries'][$country_key]['cities'][$city]['opens'] += intval($row->open_count);
$device_breakdown[$device]['countries'][$country_key]['cities'][$city]['clicks'] += intval($row->click_count);
}

$color_idx = 0;
foreach ($device_breakdown as $device_key => $device_data) {
$device_color = $device_colors[$device_key] ?? '#94a3b8';

$inner_series[] = array(
'value' => intval($device_data['total']),
'name' => $device_key,
'itemStyle' => array('color' => $device_color)
);

$legend[] = $device_key;
$device_totals[$device_key] = intval($device_data['total']);
}

$color_idx = 0;
foreach ($device_breakdown as $device_key => $device_data) {
$device_color = $device_colors[$device_key] ?? '#94a3b8';

foreach ($device_data['countries'] as $country_key => $country_data) {
$country_color = $country_colors[$color_idx % count($country_colors)];

$outer_name = $device_key . ' - ' . $country_key;
$outer_series[] = array(
'value' => intval($country_data['total']),
'name' => $outer_name,
'itemStyle' => array('color' => $country_color),
'device' => $device_key,
'country' => $country_data['country'],
'country_code' => $country_data['country_code']
);

$device_country_matrix[$outer_name] = array(
'device' => $device_key,
'country' => $country_data['country'],
'country_code' => $country_data['country_code'],
'total' => intval($country_data['total']),
'opens' => intval($country_data['opens']),
'clicks' => intval($country_data['clicks']),
'cities' => $country_data['cities']
);

$color_idx++;
}
}

return array(
'inner_series' => $inner_series,
'outer_series' => $outer_series,
'legend' => $legend,
'device_country_matrix' => $device_country_matrix,
'metric_type' => $metric_type
);
}

public function get_geo_location_interaction_data($days = 30, $metric_type = 'opens') {
$start_date = gmdate('Y-m-d', strtotime("-$days days"));
$end_date = gmdate('Y-m-d');

$event_types = array();
if ($metric_type === 'opens') {
$event_types = array('opened');
} elseif ($metric_type === 'clicks') {
$event_types = array('clicked');
} else {
$event_types = array('opened', 'clicked');
}

$event_placeholders = implode(',', array_fill(0, count($event_types), '%s'));

$sql = "
SELECT
COALESCE(country_name, 'Unknown') as country,
COALESCE(country_code, 'XX') as country_code,
COALESCE(latitude, 0) as latitude,
COALESCE(longitude, 0) as longitude,
COALESCE(city_name, 'Unknown') as city,
COUNT(*) as total_count,
SUM(CASE WHEN event_type = 'opened' THEN 1 ELSE 0 END) as open_count,
SUM(CASE WHEN event_type = 'clicked' THEN 1 ELSE 0 END) as click_count
FROM {$this->wpdb->prefix}ccspmailer_analytics
WHERE event_type IN ($event_placeholders)
AND DATE(event_timestamp) BETWEEN %s AND %s
AND latitude IS NOT NULL
AND longitude IS NOT NULL
AND latitude != 0
AND longitude != 0
GROUP BY country_name, country_code, latitude, longitude, city_name
ORDER BY total_count DESC
";

$params = array_merge($event_types, array($start_date, $end_date));
$results = $this->wpdb->get_results($this->wpdb->prepare($sql, ...$params));

$country_breakdown = array();
$scatter_data = array();

if (empty($results)) {
return array(
'country_breakdown' => array(),
'scatter_data' => array(),
'metric_type' => $metric_type
);
}

foreach ($results as $row) {
$country_key = $row->country . ' (' . $row->country_code . ')';

if (!isset($country_breakdown[$country_key])) {
$country_breakdown[$country_key] = array(
'country' => $row->country,
'country_code' => $row->country_code,
'latitude' => floatval($row->latitude),
'longitude' => floatval($row->longitude),
'total' => 0,
'opens' => 0,
'clicks' => 0,
'cities' => array()
);
}

$country_breakdown[$country_key]['total'] += intval($row->total_count);
$country_breakdown[$country_key]['opens'] += intval($row->open_count);
$country_breakdown[$country_key]['clicks'] += intval($row->click_count);

$city = $row->city ?: 'Unknown';
if (!isset($country_breakdown[$country_key]['cities'][$city])) {
$country_breakdown[$country_key]['cities'][$city] = array(
'city' => $city,
'total' => 0,
'opens' => 0,
'clicks' => 0
);
}

$country_breakdown[$country_key]['cities'][$city]['total'] += intval($row->total_count);
$country_breakdown[$country_key]['cities'][$city]['opens'] += intval($row->open_count);
$country_breakdown[$country_key]['cities'][$city]['clicks'] += intval($row->click_count);

$scatter_data[] = array(
floatval($row->longitude),
floatval($row->latitude),
intval($row->total_count),
$row->country,
$row->city
);
}

return array(
'country_breakdown' => array_values($country_breakdown),
'scatter_data' => $scatter_data,
'metric_type' => $metric_type
);
}

public function insert_incoming_webhook_queue($data) {
return $this->wpdb->insert(
$this->wpdb->prefix . 'ccspmailer_webhook_queue_incoming',
$data,
array_fill(0, count($data), '%s')
) ? $this->wpdb->insert_id : false;
}

public function get_incoming_webhook_queue_entry($queue_id) {
return $this->wpdb->get_row(
$this->wpdb->prepare(
"SELECT * FROM {$this->wpdb->prefix}ccspmailer_webhook_queue_incoming WHERE id = %d",
(int)$queue_id
)
);
}

public function update_incoming_webhook_queue($queue_id, $data) {
return $this->wpdb->update(
$this->wpdb->prefix . 'ccspmailer_webhook_queue_incoming',
$data,
array('id' => (int)$queue_id),
array_fill(0, count($data), '%s'),
array('%d')
);
}

public function get_pending_incoming_webhooks($limit = 50) {
return $this->wpdb->get_results(
$this->wpdb->prepare(
"SELECT * FROM {$this->wpdb->prefix}ccspmailer_webhook_queue_incoming
WHERE status IN ('pending', 'failed')
AND (next_retry_at IS NULL OR next_retry_at <= NOW())
AND lock_token IS NULL
ORDER BY received_at ASC LIMIT %d",
(int)$limit
)
);
}

public function get_incoming_webhook_config($webhook_id) {
return $this->wpdb->get_row(
$this->wpdb->prepare(
"SELECT * FROM {$this->wpdb->prefix}ccspmailer_webhook_configs_incoming
WHERE id = %d AND is_deleted = 0",
(int)$webhook_id
)
);
}

public function get_incoming_webhook_by_slug($slug) {
return $this->wpdb->get_row(
$this->wpdb->prepare(
"SELECT * FROM {$this->wpdb->prefix}ccspmailer_webhook_configs_incoming
WHERE slug = %s AND is_deleted = 0",
$slug
)
);
}

public function insert_incoming_webhook_log($data) {
return $this->wpdb->insert(
$this->wpdb->prefix . 'ccspmailer_webhook_logs_incoming',
$data,
array_fill(0, count($data), '%s')
) ? $this->wpdb->insert_id : false;
}

public function get_incoming_webhook_logs($queue_id) {
return $this->wpdb->get_results(
$this->wpdb->prepare(
"SELECT * FROM {$this->wpdb->prefix}ccspmailer_webhook_logs_incoming
WHERE queue_id = %d
ORDER BY created_at DESC",
(int)$queue_id
)
);
}

public function get_incoming_webhook_log($log_id) {
return $this->wpdb->get_row(
$this->wpdb->prepare(
"SELECT * FROM {$this->wpdb->prefix}ccspmailer_webhook_logs_incoming WHERE id = %d",
(int)$log_id
)
);
}

public function create_webhook_config($data) {

;

$defaults = array(
'webhook_uuid' => wp_generate_uuid4(),
'title' => '',
'description' => '',
'is_automation' => 0,
'event_triggers' => null,
'request_url' => '',
'request_method' => 'POST',
'request_format' => 'json',
'query_params' => null,
'headers' => null,
'body_type' => 'all_data',
'payload_mappings' => null,
'payload_template' => '',
'auth_type' => 'none',
'auth_config' => null,
'sign_payload' => 0,
'signature_algorithm' => 'sha256',
'signature_secret' => '',
'signature_header' => 'X-Signature',
'status' => 'draft',
'test_mode' => 0,
'queue_enabled' => 1,
'queue_priority' => 5,
'retry_count' => 3,
'retry_delay' => 300,
'timeout' => 30,
'expected_status_codes' => '200,201,202',
'rate_limit_count' => null,
'rate_limit_window' => null,
'webhook_version' => '1.0',
'created_by' => get_current_user_id(),
'created_at' => current_time('mysql'),
'updated_at' => current_time('mysql')
);

$data = wp_parse_args($data, $defaults);

if (empty($data['webhook_uuid']) || $data['webhook_uuid'] === wp_generate_uuid4()) {
$data['webhook_uuid'] = wp_generate_uuid4();
}

;

$result = $this->wpdb->insert(
$this->wpdb->prefix . 'ccspmailer_webhook_configs_outgoing',
$data
);

if ($result) {
return intval($this->wpdb->insert_id);
}

return false;
}

public function get_webhook_configs($status = null) {
$query = "SELECT * FROM {$this->wpdb->prefix}ccspmailer_webhook_configs_outgoing";

if ($status !== null) {
$query .= $this->wpdb->prepare(" WHERE status = %d", intval($status));
}

$query .= " ORDER BY created_at DESC";

return $this->wpdb->get_results($query);
}

public function get_webhook_config($webhook_id) {
$webhook = $this->wpdb->get_row(
$this->wpdb->prepare(
"SELECT * FROM {$this->wpdb->prefix}ccspmailer_webhook_configs_outgoing WHERE id = %d",
intval($webhook_id)
)
);

if (!$webhook) {
return null;
}

if (!empty($webhook->auth_value)) {
$webhook->auth_value = $this->decrypt_sensitive_data($webhook->auth_value);
}

if (!empty($webhook->headers)) {
$webhook->headers = json_decode($webhook->headers, true);
}

if (!empty($webhook->payload_mappings)) {
$webhook->payload_mappings = json_decode($webhook->payload_mappings, true);
}

return $webhook;
}

public function update_webhook_config($webhook_id, $data) {
$webhook_id = intval($webhook_id);

if (!$webhook_id || empty($data) || !is_array($data)) {
return false;
}

unset($data['webhook_uuid'], $data['created_by'], $data['created_at'], $data['id']);

$allowed_columns = [
'title',
'description',
'is_automation',
'event_triggers',
'request_url',
'request_method',
'request_format',
'query_params',
'headers',
'body_type',
'payload_mappings',
'payload_template',
'auth_type',
'auth_config',
'sign_payload',
'signature_algorithm',
'signature_secret',
'signature_header',
'status',
'test_mode',
'queue_enabled',
'queue_priority',
'retry_count',
'retry_delay',
'timeout',
'expected_status_codes',
'rate_limit_count',
'rate_limit_window',
'webhook_version',
'updated_at'
];

$filtered_data = [];
$formats = [];

foreach ($data as $key => $value) {
if (!in_array($key, $allowed_columns)) {
continue;
}

$filtered_data[$key] = $value;

switch ($key) {
case 'id':
case 'retry_count':
case 'retry_delay':
case 'timeout':
case 'queue_priority':
case 'rate_limit_count':
case 'rate_limit_window':
case 'is_automation':
case 'sign_payload':
case 'test_mode':
case 'queue_enabled':
$formats[] = '%d';
break;

case 'event_triggers':
case 'headers':
case 'payload_mappings':
case 'query_params':
case 'auth_config':
case 'payload_template':
$formats[] = '%s';
break;

default:
$formats[] = '%s';
break;
}
}

$filtered_data['updated_at'] = current_time('mysql');
$formats[] = '%s';

if (empty($filtered_data)) {
return false;
}

return $this->wpdb->update(
$this->wpdb->prefix . 'ccspmailer_webhook_configs_outgoing',
$filtered_data,
['id' => $webhook_id],
$formats,
['%d']
);
}

public function delete_webhook_config($webhook_id) {
$webhook_id = intval($webhook_id);

$this->wpdb->delete(
$this->wpdb->prefix . 'ccspmailer_webhook_logs_outgoing',
array('webhook_id' => $webhook_id)
);

return $this->wpdb->delete(
$this->wpdb->prefix . 'ccspmailer_webhook_configs_outgoing',
array('id' => $webhook_id)
);
}

public function toggle_webhook_status($webhook_id, $status) {

$valid_statuses = ['draft', 'active', 'inactive', 'paused', 'archived'];
if (!in_array($status, $valid_statuses)) {
ccsp_log("Invalid webhook status: $status");
return false;
}

ccsp_log("Toggling webhook ID $webhook_id to status $status");

return $this->wpdb->update(
$this->wpdb->prefix . 'ccspmailer_webhook_configs_outgoing',
array('status' => $status, 'updated_at' => current_time('mysql')),
array('id' => intval($webhook_id)),
array('%s', '%s'),
array('%d')
);
}

public function log_webhook_execution($webhook_id, $log_data) {
return $this->wpdb->insert(
$this->wpdb->prefix . 'ccspmailer_webhook_logs_outgoing',
array(
'webhook_id' => intval($webhook_id),
'event_type' => $log_data['event_type'] ?? null,
'request_url' => $log_data['request_url'] ?? '',
'request_method' => $log_data['request_method'] ?? 'POST',
'request_headers' => isset($log_data['request_headers']) ? wp_json_encode($log_data['request_headers']) : null,
'request_body' => isset($log_data['request_body']) ? wp_json_encode($log_data['request_body']) : null,
'response_code' => $log_data['response_code'] ?? null,
'response_headers' => isset($log_data['response_headers']) ? wp_json_encode($log_data['response_headers']) : null,
'response_body' => $log_data['response_body'] ?? null,
'error_message' => $log_data['error_message'] ?? null,
'execution_time_ms' => intval($log_data['execution_time_ms'] ?? 0),
'status' => $log_data['status'] ?? 'pending',
'triggered_by' => $log_data['triggered_by'] ?? null,
'created_at' => current_time('mysql')
)
);
}

public function get_webhook_queue_entry($queue_id) {
return $this->wpdb->get_row($this->wpdb->prepare(
"SELECT * FROM {$this->wpdb->prefix}ccspmailer_webhook_queue WHERE id = %d",
intval($queue_id)
));
}

public function get_pending_webhook_queue($limit = 50) {
return $this->wpdb->get_results($this->wpdb->prepare(
"SELECT * FROM {$this->wpdb->prefix}ccspmailer_webhook_queue
WHERE status = 'pending' AND scheduled_at <= NOW()
ORDER BY priority ASC, scheduled_at ASC
LIMIT %d",
intval($limit)
));
}

public function update_webhook_queue_entry($queue_id, $data) {
return $this->wpdb->update(
$this->wpdb->prefix . 'ccspmailer_webhook_queue',
$data,
array('id' => intval($queue_id))
) !== false;
}

public function get_webhook_logs($webhook_id, $offset = 0, $limit = 50) {
return $this->wpdb->get_results(
$this->wpdb->prepare(
"SELECT * FROM {$this->wpdb->prefix}ccspmailer_webhook_logs_outgoing
WHERE webhook_id = %d
ORDER BY created_at DESC
LIMIT %d OFFSET %d",
intval($webhook_id),
intval($limit),
intval($offset)
)
);
}

public function get_webhook_logs_count($webhook_id) {
return intval(
$this->wpdb->get_var(
$this->wpdb->prepare(
"SELECT COUNT(*) FROM {$this->wpdb->prefix}ccspmailer_webhook_logs_outgoing WHERE webhook_id = %d",
intval($webhook_id)
)
)
);
}

private function encrypt_sensitive_data($data) {

return base64_encode($data);
}

private function decrypt_sensitive_data($data) {
return base64_decode($data);
}

public function get_available_webhook_triggers() {
return array(
'subscriber_created' => 'Subscriber Created',
'subscriber_updated' => 'Subscriber Updated',
'subscriber_deleted' => 'Subscriber Deleted',
'subscriber_status_changed' => 'Subscriber Status Changed',
'email_sent' => 'Email Sent',
'email_opened' => 'Email Opened',
'email_clicked' => 'Email Clicked',
'email_bounced' => 'Email Bounced',
'email_complained' => 'Email Complained',
'campaign_created' => 'Campaign Created',
'campaign_sent' => 'Campaign Sent',
'campaign_completed' => 'Campaign Completed',
'list_created' => 'List Created',
'list_updated' => 'List Updated',
'tag_added' => 'Tag Added',
'tag_removed' => 'Tag Removed'
);
}

public function get_available_webhook_fields() {
return array(
'Subscriber' => array(
'subscriber.id' => 'Subscriber ID',
'subscriber.email' => 'Email',
'subscriber.first_name' => 'First Name',
'subscriber.last_name' => 'Last Name',
'subscriber.phone' => 'Phone',
'subscriber.status' => 'Status',
'subscriber.country' => 'Country',
'subscriber.city' => 'City',
'subscriber.custom_fields' => 'Custom Fields (JSON)'
),
'Campaign' => array(
'campaign.id' => 'Campaign ID',
'campaign.name' => 'Campaign Name',
'campaign.subject' => 'Email Subject',
'campaign.sent_count' => 'Sent Count',
'campaign.open_count' => 'Open Count',
'campaign.click_count' => 'Click Count'
),
'Email' => array(
'email.id' => 'Email ID',
'email.subject' => 'Subject',
'email.from_email' => 'From Email',
'email.event_type' => 'Event Type',
'email.event_timestamp' => 'Event Timestamp',
'email.device_type' => 'Device Type',
'email.country' => 'Country'
),
'System' => array(
'system.timestamp' => 'Current Timestamp',
'system.event' => 'Event Name',
'system.webhook_id' => 'Webhook ID',
'system.site_url' => 'Site URL'
)
);
}

public function get_webhook_by_id($webhook_id) {
global $wpdb;

$webhook = $wpdb->get_row($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_webhook_configs_outgoing WHERE id = %d",
$webhook_id
));

return $webhook ?: null;
}

public function get_webhooks_by_event($event_type) {
global $wpdb;

$table = $wpdb->prefix . 'ccspmailer_webhook_configs_outgoing';

$results = $wpdb->get_results($wpdb->prepare(
"SELECT * FROM $table
WHERE status = 'active'
AND deleted_at IS NULL
AND JSON_CONTAINS(event_triggers, JSON_QUOTE(%s))
ORDER BY queue_priority ASC",
$event_type
));

return $results ?: array();
}

Public function get_list_by_id($list_id) {
$table = $this->wpdb->prefix . 'ccspmailer_lists';
return $this->wpdb->get_row($this->wpdb->prepare(
"SELECT * FROM $table WHERE id = %d",
$list_id
));
}

public function get_email_provider_webhook_logs_newpl($page = 1, $per_page = 25, $filters = array()) {
$wpdb = $this->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_email_provider_webhook_logs';

$page = max(1, intval($page));
$per_page = max(1, intval($per_page));
$offset = ($page - 1) * $per_page;

$where = array('1=1');
$params = array();

if (!empty($filters['provider'])) {
$where[] = 'provider = %s';
$params[] = sanitize_text_field($filters['provider']);
}

if (!empty($filters['event_category'])) {
$where[] = 'event_category = %s';
$params[] = sanitize_text_field($filters['event_category']);
}

if (!empty($filters['status'])) {
$where[] = 'status = %s';
$params[] = sanitize_text_field($filters['status']);
}

if (!empty($filters['priority'])) {
$priority_filter = trim((string) $filters['priority']);

if (preg_match('/^\d+$/', $priority_filter)) {
$where[] = 'priority = %d';
$params[] = intval($priority_filter);
} elseif (preg_match('/^(\d+)\s*-\s*(\d+)$/', $priority_filter, $matches)) {
$where[] = 'priority BETWEEN %d AND %d';
$params[] = intval($matches[1]);
$params[] = intval($matches[2]);
}
}

if (isset($filters['is_processed']) && $filters['is_processed'] !== '' && $filters['is_processed'] !== null) {
$where[] = 'is_processed = %d';
$params[] = intval($filters['is_processed']);
}

if (!empty($filters['search'])) {
$search_term = '%' . $wpdb->esc_like(sanitize_text_field($filters['search'])) . '%';
$where[] = '(provider LIKE %s OR provider_event_id LIKE %s OR event_hash LIKE %s OR event_type LIKE %s OR source_ip LIKE %s OR payload LIKE %s OR CAST(id AS CHAR) LIKE %s)';
$params[] = $search_term;
$params[] = $search_term;
$params[] = $search_term;
$params[] = $search_term;
$params[] = $search_term;
$params[] = $search_term;
$params[] = $search_term;
}

if (!empty($filters['date_from']) && !empty($filters['date_to'])) {
$where[] = 'DATE(received_at) BETWEEN %s AND %s';
$params[] = sanitize_text_field($filters['date_from']);
$params[] = sanitize_text_field($filters['date_to']);
}

$where_sql = implode(' AND ', $where);

$total_sql = "SELECT COUNT(*) FROM $table WHERE $where_sql";
$total = (int) $wpdb->get_var($wpdb->prepare($total_sql, ...$params));

$sort_by = !empty($filters['sort_by']) ? sanitize_key($filters['sort_by']) : 'received_at';
$allowed_order_by = array(
'id',
'provider',
'provider_event_id',
'event_type',
'event_category',
'priority',
'status',
'attempts',
'max_attempts',
'source_ip',
'received_at',
'available_at',
'reserved_at',
'processed_at'
);

if (!in_array($sort_by, $allowed_order_by, true)) {
$sort_by = 'received_at';
}

$sort_order = !empty($filters['sort_order']) ? strtoupper(sanitize_text_field($filters['sort_order'])) : 'DESC';
if (!in_array($sort_order, array('ASC', 'DESC'), true)) {
$sort_order = 'DESC';
}

$select_sql = "SELECT * FROM $table WHERE $where_sql ORDER BY {$sort_by} {$sort_order} LIMIT %d OFFSET %d";
$query_params = array_merge($params, array($per_page, $offset));

$logs = $wpdb->get_results(
$wpdb->prepare($select_sql, ...$query_params)
);

$stats_sql = "SELECT status, COUNT(*) AS count FROM $table WHERE $where_sql GROUP BY status";
$status_rows = $wpdb->get_results($wpdb->prepare($stats_sql, ...$params));

$stats = array(
'total' => $total,
'processed' => 0,
'pending' => 0,
'failed' => 0,
'ignored' => 0,
'reserved' => 0,
'processing' => 0,
);

foreach ($status_rows as $row) {
$status = strtolower((string) $row->status);
if (isset($stats[$status])) {
$stats[$status] = intval($row->count);
}
}

$options = $this->get_email_provider_options_newpl();

return array(
'logs' => $logs ?: array(),
'total' => $total,
'page' => $page,
'per_page' => $per_page,
'stats' => $stats,
'providers' => $options['providers'] ?: array(),
'categories' => $options['categories'] ?: array(),
);
}

public function get_email_provider_options_newpl() {
$wpdb = $this->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_email_provider_webhook_logs';

$default_providers = array('sendgrid', 'mailgun', 'ses', 'postmark', 'emailit', 'mailtrap', 'brevo');
$default_categories = array('email', 'bounce', 'complaint', 'open', 'click', 'subscriber', 'domain', 'template', 'unknown');

$providers = $wpdb->get_col(
"SELECT DISTINCT provider
FROM $table
WHERE provider IS NOT NULL AND provider <> ''
ORDER BY provider ASC"
);

$categories = $wpdb->get_col(
"SELECT DISTINCT event_category
FROM $table
WHERE event_category IS NOT NULL AND event_category <> ''
ORDER BY event_category ASC"
);

$providers = array_values(array_unique(array_merge((array) $providers, $default_providers)));
$categories = array_values(array_unique(array_merge((array) $categories, $default_categories)));

return array(
'providers' => $providers,
'categories' => $categories,
);
}

public function get_email_provider_webhook_log_by_id_newpl($id) {
$wpdb = $this->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_email_provider_webhook_logs';

return $wpdb->get_row(
$wpdb->prepare(
"SELECT * FROM $table WHERE id = %d",
intval($id)
)
);
}

public function get_email_provider_webhook_logs($page = 1, $per_page = 25, $filters = array()) {
$wpdb = $this->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_email_provider_webhook_logs';

$where_clauses = array('1=1');
$where_params = array();

if (!empty($filters['provider'])) {
$where_clauses[] = 'provider = %s';
$where_params[] = sanitize_text_field($filters['provider']);
}

if (!empty($filters['event_category'])) {
$where_clauses[] = 'event_category = %s';
$where_params[] = sanitize_text_field($filters['event_category']);
}

if (!empty($filters['status'])) {
$where_clauses[] = 'status = %s';
$where_params[] = sanitize_text_field($filters['status']);
}

if (!empty($filters['search'])) {
$search_term = '%' . $wpdb->esc_like($filters['search']) . '%';
$where_clauses[] = '(event_type LIKE %s OR provider_event_id LIKE %s OR event_hash LIKE %s OR id LIKE %s)';
$where_params[] = $search_term;
$where_params[] = $search_term;
$where_params[] = $search_term;
$where_params[] = $search_term;
}

if (!empty($filters['date_from']) && !empty($filters['date_to'])) {
$where_clauses[] = 'DATE(received_at) BETWEEN %s AND %s';
$where_params[] = sanitize_text_field($filters['date_from']);
$where_params[] = sanitize_text_field($filters['date_to']);
}

$where = implode(' AND ', $where_clauses);

$offset = ($page - 1) * $per_page;

$sql = "SELECT * FROM $table WHERE $where ORDER BY received_at DESC LIMIT %d OFFSET %d";
$query_params = array_merge($where_params, array($per_page, $offset));
$logs = $wpdb->get_results($wpdb->prepare($sql, ...$query_params));

$stats = array();
$stat_query = "SELECT status, COUNT(*) as count FROM $table WHERE $where GROUP BY status";
$stat_results = $wpdb->get_results($wpdb->prepare($stat_query, ...$where_params));

$stats['total'] = 0;
$stats['processed'] = 0;
$stats['pending'] = 0;
$stats['failed'] = 0;
$stats['ignored'] = 0;
$stats['reserved'] = 0;
$stats['processing'] = 0;

foreach ($stat_results as $row) {
$stats[$row->status] = intval($row->count);
$stats['total'] += intval($row->count);
}

return array(
'logs' => $logs,
'stats' => $stats,
'page' => $page,
'per_page' => $per_page
);
}

public function get_email_provider_webhook_log_by_id($id) {
$wpdb = $this->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_email_provider_webhook_logs';

return $wpdb->get_row($wpdb->prepare(
"SELECT * FROM $table WHERE id = %d",
intval($id)
));
}

public function get_email_provider_options() {
$wpdb = $this->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_email_provider_webhook_logs';

$providers = $wpdb->get_col("SELECT DISTINCT provider FROM $table ORDER BY provider ASC");
$categories = $wpdb->get_col("SELECT DISTINCT event_category FROM $table ORDER BY event_category ASC");

return array(
'providers' => $providers ?: array(),
'categories' => $categories ?: array()
);
}

public function update_email_provider_webhook_log_status($id, $status, $error_message = '') {
$wpdb = $this->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_email_provider_webhook_logs';

$data = array(
'status' => sanitize_text_field($status),
'attempts' => new \WP_Query(array())
);

if ($status === 'processed') {
$data['processed_at'] = current_time('mysql');
$data['is_processed'] = 1;
} elseif ($status === 'failed' && !empty($error_message)) {
$data['last_error'] = sanitize_text_field($error_message);
}

return $wpdb->update($table, $data, array('id' => intval($id)));
}

public function increment_webhook_log_attempts($id) {
$wpdb = $this->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_email_provider_webhook_logs';

return $wpdb->query($wpdb->prepare(
"UPDATE $table SET attempts = attempts + 1 WHERE id = %d",
intval($id)
));
}

public function delete_email_provider_webhook_log($id) {
$wpdb = $this->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_email_provider_webhook_logs';

return $wpdb->delete($table, array('id' => intval($id)));
}

public function delete_email_provider_webhook_logs_bulk($ids = array()) {
if (empty($ids)) return 0;

$wpdb = $this->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_email_provider_webhook_logs';

$deleted = 0;
foreach ((array)$ids as $id) {
if ($wpdb->delete($table, array('id' => intval($id)))) {
$deleted++;
}
}

return $deleted;
}

public function cleanup_processed_email_provider_webhook_logs() {
$wpdb = $this->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_email_provider_webhook_logs';

return $wpdb->delete($table, array('status' => 'processed'));
}

public function get_failed_email_provider_webhook_logs($limit = 100) {
$wpdb = $this->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_email_provider_webhook_logs';

return $wpdb->get_results($wpdb->prepare(
"SELECT * FROM $table
WHERE status = 'failed' AND attempts < max_attempts
ORDER BY attempts ASC, received_at ASC
LIMIT %d",
intval($limit)
));
}

public function reserve_webhook_logs_for_processing($ids = array(), $reserved_key = '') {
if (empty($ids)) return 0;

$wpdb = $this->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_email_provider_webhook_logs';

$ids_sql = implode(',', array_map('intval', (array)$ids));

return $wpdb->query($wpdb->prepare(
"UPDATE $table
SET status = 'reserved', reserved_at = NOW(), reserved_key = %s
WHERE id IN ($ids_sql)",
sanitize_text_field($reserved_key)
));
}

// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter

}