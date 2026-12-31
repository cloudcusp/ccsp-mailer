<?php
if (!defined('ABSPATH')) {
exit;
}

class CCSP_DB_Schema_Free {

public static function get_subscribers_table_sql(): string
{
global $wpdb;
$charset_collate = $wpdb->get_charset_collate();

return "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ccspmailer_subscribers (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
email varchar(255) NOT NULL COMMENT 'Subscriber email address',
unique_id varchar(100) DEFAULT '' COMMENT 'Unique hash (for double opt-in and tracking)',
contact_owner bigint(20) unsigned NULL COMMENT 'User ID of the contact owner (for CRM features)',
company_ids text NULL COMMENT 'Associated company IDs in json array (for tagging or CRM features)',
position_in_company varchar(150) DEFAULT NULL COMMENT 'Position or title of the subscriber within the company (for CRM features)',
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
language varchar(10) DEFAULT NULL COMMENT 'Subscriber preferred language (for localization)',
language_code varchar(10) DEFAULT NULL COMMENT 'Subscriber preferred language code (ISO2 or ISO3)',
latitude decimal(10,8) DEFAULT NULL COMMENT 'Subscriber latitude (for geolocation)',
longitude decimal(11,8) DEFAULT NULL COMMENT 'Subscriber longitude (for geolocation)',
phone varchar(20) DEFAULT '' COMMENT 'Subscriber phone number',
whatsapp_phone varchar(50) DEFAULT NULL COMMENT 'Normalized WhatsApp phone number used for WhatsApp messaging',
whatsapp_phone_hash char(64) DEFAULT NULL COMMENT 'SHA-256 hash of the normalized WhatsApp phone number for privacy-safe WhatsApp recipient lookup',
whatsapp_status varchar(50) DEFAULT 'unknown' COMMENT 'WhatsApp recipient status: unknown, active, opted_in, opted_out, blocked, invalid or unavailable',
whatsapp_opt_in tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Whether the subscriber has explicitly opted in to receive WhatsApp messages',
whatsapp_opt_in_at datetime DEFAULT NULL COMMENT 'Timestamp when WhatsApp opt-in was recorded',
whatsapp_opt_in_source varchar(100) DEFAULT NULL COMMENT 'Source of WhatsApp opt-in such as form, checkout, import, api, manual, keyword or automation',
whatsapp_opt_out_at datetime DEFAULT NULL COMMENT 'Timestamp when the subscriber most recently opted out of WhatsApp messaging',
whatsapp_last_message_at datetime DEFAULT NULL COMMENT 'Timestamp when the most recent WhatsApp message was sent or received for the subscriber',
whatsapp_last_inbound_at datetime DEFAULT NULL COMMENT 'Timestamp when the most recent inbound WhatsApp message was received',
whatsapp_last_outbound_at datetime DEFAULT NULL COMMENT 'Timestamp when the most recent outbound WhatsApp message was sent',
whatsapp_conversation_expires_at datetime DEFAULT NULL COMMENT 'Timestamp when the current WhatsApp customer-service conversation window expires',
whatsapp_metadata longtext DEFAULT NULL COMMENT 'JSON object containing additional WhatsApp subscriber metadata',
date_of_birth date DEFAULT NULL COMMENT 'Subscriber date of birth (for segmentation)',
avatar_url varchar(255) DEFAULT '' COMMENT 'URL of subscriber avatar/profile picture',
total_points int(11) DEFAULT 0 COMMENT 'Total points (for gamification or loyalty programs)-Sum(All Event Points)can go upto infinite',
engagement_score int(11) DEFAULT 0 COMMENT 'Engagement score (for CRM features)-(0–100) → Dynamic score recalculated daily or after every significant event using the last 30–90 days of activity and time decay',
max_engagement_score int(11) DEFAULT 0 COMMENT 'Maximum engagement score achieved → Historical peak score for reference',
life_time_value decimal(10,2) DEFAULT 0 COMMENT 'Lifetime monetary value of the subscriber (for CRM features)',
contact_type varchar(50) DEFAULT 'subscriber' COMMENT 'Type of contact (for CRM features- lead,customer,subscriber,manager,viewer,editor,accountant etc.)',
status varchar(20) DEFAULT 'pending' COMMENT 'Status of the subscriber - pending, subscribed, unsubscribed, bounced, complained ,admin_unsubscribed',
subscribed_at datetime DEFAULT CURRENT_TIMESTAMP COMMENT 'Timestamp when the subscriber was added to the system',
confirmed_at datetime NULL COMMENT 'Timestamp when the subscriber confirmed their subscription',
unsubscribed_at datetime NULL COMMENT 'Timestamp when the subscriber unsubscribed',
last_activity_at datetime NULL COMMENT 'Last activity timestamp (for engagement tracking)',
last_activity varchar(255) DEFAULT '' COMMENT 'Description of last activity (for engagement tracking)',
updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
ip_address varchar(45) DEFAULT '' COMMENT 'IP address of the subscriber (for geolocation and tracking)',
referrer varchar(255) DEFAULT '' COMMENT 'Referrer URL when the subscriber signed up',
user_agent text DEFAULT '' COMMENT 'User agent string of the subscriber (for device/browser tracking)',
subscribe_token varchar(255) DEFAULT '' COMMENT 'Token for double opt-in confirmation',
unsubscribe_token varchar(255) DEFAULT '' COMMENT 'Token for unsubscribe link',
manage_preferences_token varchar(255) DEFAULT '' COMMENT 'Token for managing preferences',
custom_fields longtext COMMENT 'JSON field for custom subscriber fields',
preferences longtext COMMENT 'JSON field for subscriber preferences (e.g., email frequency, content categories, etc.)',
subscriber_preferences longtext COMMENT 'JSON field for subscriber preferences (e.g., email frequency, channels, language, timezone, preferred send time, pause status etc.)',
subscriber_pause_status int DEFAULT 0 COMMENT 'Pause status of the subscriber (0 = active, 1 = paused, 2 = permanently paused)',
subscriber_pause_reason varchar(255) DEFAULT NULL COMMENT 'Reason for pausing the subscriber (if applicable)',
subscriber_resume_datetime datetime DEFAULT NULL COMMENT 'Datetime when the subscriber will be resumed (if applicable)',
subscriber_frequency_setting varchar(50) DEFAULT NULL COMMENT 'Subscriber frequency setting (e.g., daily, weekly, monthly, major events, never)',
subscriber_unsubscribe_action varchar(50) DEFAULT NULL COMMENT 'Action taken by the subscriber during unsubscription (e.g., unsubscribe, pause, marketing_unsubscriber, everything, etc.)',
subscriber_unsubscribe_reason varchar(255) DEFAULT NULL COMMENT 'Reason for unsubscribing (if provided)',
subscriber_unsubscribe_additional_feedback longtext COMMENT 'Additional feedback provided by the subscriber during unsubscription',
subscriber_preference_categories longtext COMMENT 'JSON array field for subscriber preference categories (e.g., newsletters, product updates, promotions, etc.)',
subscriber_interest_topics longtext COMMENT 'JSON array field for subscriber interest topics (e.g., technology, health, finance, etc.)',
subscriber_product_interests longtext COMMENT 'JSON array field for subscriber product interests (e.g., product A, product B, service X, etc.)',
subscriber_consent_history longtext COMMENT 'JSON field for subscriber consent history (e.g., GDPR, CCPA, etc.)',
subscriber_preference_history longtext COMMENT 'JSON field for subscriber preference change history timeline (for tracking and analytics)',
subscriber_preferred_sendtime time DEFAULT NULL COMMENT 'subscriber preferred send time (for send time optimization given by subscriber)',
preferred_send_time_range_start time DEFAULT NULL COMMENT 'Preferred send time range start (for send time optimization calculated by system)',
preferred_send_time_range_end time DEFAULT NULL COMMENT 'Preferred send time range end (for send time optimization calculated by system)',
PRIMARY KEY (id),
UNIQUE KEY email (email),
KEY status (status),
KEY subscribed_at (subscribed_at),
KEY whatsapp_phone (whatsapp_phone),
KEY whatsapp_phone_hash (whatsapp_phone_hash),
KEY whatsapp_status (whatsapp_status),
KEY whatsapp_opt_in (whatsapp_opt_in),
KEY whatsapp_conversation_expires_at (whatsapp_conversation_expires_at)
) ENGINE=InnoDB {$charset_collate};";
}

public static function get_subscriber_meta_table_sql(): string {
global $wpdb;
$charset_collate = $wpdb->get_charset_collate();

return "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ccspmailer_subscriber_meta (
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
) ENGINE=InnoDB {$charset_collate};";
}

public static function get_subscriber_crm_table_sql(): string {
global $wpdb;
$charset_collate = $wpdb->get_charset_collate();

return "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ccspmailer_subscriber_crm (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Primary CRM record ID',
subscriber_id bigint(20) unsigned NOT NULL COMMENT 'Associated subscriber ID',
owner_user_id bigint(20) unsigned DEFAULT NULL COMMENT 'Primary CRM owner (WordPress user ID)',
assigned_team_id bigint(20) unsigned DEFAULT NULL COMMENT 'Assigned sales or support team ID',
assigned_pipeline_id bigint(20) unsigned DEFAULT NULL COMMENT 'Current CRM pipeline ID',
assigned_stage_id bigint(20) unsigned DEFAULT NULL COMMENT 'Current pipeline stage ID',
owner_changed_at datetime DEFAULT NULL COMMENT 'Last ownership change',
stage_entered_at datetime DEFAULT NULL COMMENT 'Date entered current stage',
last_stage_changed_at datetime DEFAULT NULL COMMENT 'Last pipeline stage change',
lead_status varchar(50) DEFAULT 'new' COMMENT 'Lead status',
lead_source varchar(100) DEFAULT NULL COMMENT 'Lead acquisition source',
lead_temperature varchar(50) DEFAULT 'cold' COMMENT 'Lead temperature',
lead_score int(11) DEFAULT 0 COMMENT 'Calculated lead score',
lead_priority varchar(50) DEFAULT 'medium' COMMENT 'Lead priority',
lifecycle_stage varchar(50) DEFAULT 'lead' COMMENT 'CRM lifecycle stage',
engagement_score tinyint unsigned DEFAULT 0 COMMENT 'Current engagement score (0-100)',
engagement_level varchar(30) DEFAULT 'dormant' COMMENT 'Champion, Highly Engaged, Active, Warm, At Risk, Dormant',
total_points int unsigned DEFAULT 0 COMMENT 'Lifetime accumulated engagement points',
max_engagement_score tinyint unsigned DEFAULT 0 COMMENT 'Highest engagement score achieved',
last_engagement_at datetime DEFAULT NULL COMMENT 'Last engagement event or last activity timestamp',
last_score_calculated_at datetime DEFAULT NULL COMMENT 'Last engagement calculation time',
custom_status varchar(100) DEFAULT NULL COMMENT 'Custom business status',
potential_revenue decimal(14,2) DEFAULT 0.00 COMMENT 'Potential revenue',
probability tinyint unsigned DEFAULT 0 COMMENT 'Win probability percentage',
expected_close_date date DEFAULT NULL COMMENT 'Expected close date',
company_position varchar(150) DEFAULT NULL COMMENT 'Job title or designation',
department varchar(150) DEFAULT NULL COMMENT 'Department',
decision_role varchar(50) DEFAULT 'unknown' COMMENT 'Decision maker role',
preferred_contact_channel varchar(50) DEFAULT 'email' COMMENT 'Preferred communication channel',
preferred_contact_time varchar(100) DEFAULT NULL COMMENT 'Preferred contact time',
communication_status varchar(50) DEFAULT 'active' COMMENT 'Communication status',
next_followup_at datetime DEFAULT NULL COMMENT 'Next scheduled follow-up',
last_followup_at datetime DEFAULT NULL COMMENT 'Last follow-up completed',
followup_owner bigint(20) unsigned DEFAULT NULL COMMENT 'Assigned follow-up owner',
followup_status varchar(50) DEFAULT 'pending' COMMENT 'Follow-up status',
next_action varchar(255) DEFAULT NULL COMMENT 'Next planned action',
next_action_due_at datetime DEFAULT NULL COMMENT 'Due date for next action',
last_meeting_at datetime DEFAULT NULL COMMENT 'Last completed meeting',
next_meeting_at datetime DEFAULT NULL COMMENT 'Next scheduled meeting',
last_contact_method varchar(50) DEFAULT NULL COMMENT 'Last communication method',
last_interaction_type varchar(50) DEFAULT NULL COMMENT 'Last CRM interaction type',
health_score tinyint unsigned DEFAULT 100 COMMENT 'Overall customer health score',
satisfaction_score tinyint unsigned DEFAULT NULL COMMENT 'Latest satisfaction score',
churn_risk varchar(50) DEFAULT 'low' COMMENT 'Predicted churn risk',
is_vip tinyint(1) DEFAULT 0 COMMENT 'VIP contact',
is_blacklisted tinyint(1) DEFAULT 0 COMMENT 'Blacklisted contact',
requires_manual_review tinyint(1) DEFAULT 0 COMMENT 'Requires manual review',
ai_sentiment varchar(50) DEFAULT 'unknown' COMMENT 'Latest AI sentiment',
ai_next_best_action varchar(255) DEFAULT NULL COMMENT 'AI suggested next action',
ai_summary longtext DEFAULT NULL COMMENT 'AI generated CRM summary',
first_contacted_at datetime DEFAULT NULL COMMENT 'First sales contact',
last_contacted_at datetime DEFAULT NULL COMMENT 'Most recent sales interaction',
converted_at datetime DEFAULT NULL COMMENT 'Converted into customer',
won_reason text DEFAULT NULL COMMENT 'Reason the opportunity was won',
lost_reason text DEFAULT NULL COMMENT 'Reason the opportunity was lost',
lost_at datetime DEFAULT NULL COMMENT 'Marked as lost',
reopened_at datetime DEFAULT NULL COMMENT 'Lead reopened',
crm_status varchar(50) DEFAULT 'active' COMMENT 'CRM record status',
internal_reference varchar(100) DEFAULT NULL COMMENT 'Internal CRM reference',
created_at datetime DEFAULT CURRENT_TIMESTAMP COMMENT 'Record creation time',
updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Last update time',
PRIMARY KEY (id),
KEY subscriber_id (subscriber_id),
KEY owner_user_id (owner_user_id),
KEY assigned_team_id (assigned_team_id),
KEY assigned_pipeline_id (assigned_pipeline_id),
KEY assigned_stage_id (assigned_stage_id),
KEY lead_status (lead_status),
KEY lifecycle_stage (lifecycle_stage),
KEY lead_temperature (lead_temperature),
KEY lead_priority (lead_priority),
KEY lead_source (lead_source),
KEY lead_score (lead_score),
KEY health_score (health_score),
KEY next_followup_at (next_followup_at),
KEY next_action_due_at (next_action_due_at),
KEY expected_close_date (expected_close_date),
KEY company_position (company_position),
KEY department (department),
KEY communication_status (communication_status),
KEY followup_status (followup_status),
KEY crm_status (crm_status),
KEY is_vip (is_vip),
KEY is_blacklisted (is_blacklisted),
KEY created_at (created_at),
KEY updated_at (updated_at)
) ENGINE=InnoDB {$charset_collate};";
}

public static function get_notes_table_sql(): string {
global $wpdb;
$charset_collate = $wpdb->get_charset_collate();

return "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ccspmailer_notes (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Primary note ID',
entity_type varchar(50) NOT NULL COMMENT 'Type of entity the note is associated with (subscriber, campaign, task, deal, automation etc.)',
entity_id bigint(20) unsigned NOT NULL COMMENT 'ID of the associated entity',
author_user_id bigint(20) unsigned DEFAULT NULL COMMENT 'WordPress user who created the note',
note_title varchar(255) DEFAULT NULL COMMENT 'Optional note title',
note_content longtext NOT NULL COMMENT 'Main note content (supports Markdown or HTML)',
note_excerpt text DEFAULT NULL COMMENT 'Short excerpt used in listings and search results',
note_type varchar(50) DEFAULT 'general' COMMENT 'Type of note (general, call, meeting, email, reminder, support, sales, ai_summary, system)',
source varchar(50) DEFAULT 'manual' COMMENT 'Source of the note (manual, automation, api, webhook, ai, import)',
visibility varchar(30) DEFAULT 'private' COMMENT 'Visibility level (private, team, public)',
priority varchar(20) DEFAULT 'normal' COMMENT 'Priority (low, normal, high, urgent)',
labels longtext DEFAULT NULL COMMENT 'JSON array of labels assigned to the note',
mentions longtext DEFAULT NULL COMMENT 'JSON array of mentioned WordPress user IDs',
attachments longtext DEFAULT NULL COMMENT 'JSON array containing attachment metadata (file name, URL, MIME type, size)',
comments longtext DEFAULT NULL COMMENT 'JSON array containing discussion comments for the note',
revision_count int(11) DEFAULT 0 COMMENT 'Number of saved revisions',
current_revision int(11) DEFAULT 1 COMMENT 'Current revision number',
previous_versions longtext DEFAULT NULL COMMENT 'Optional JSON snapshot of previous revisions',
related_object_type varchar(50) DEFAULT NULL COMMENT 'Related CRM object type (deal, task, ticket, campaign, workflow, webhook, meeting)',
related_object_id bigint(20) unsigned DEFAULT NULL COMMENT 'Related CRM object ID',
reminder_at datetime DEFAULT NULL COMMENT 'Reminder date and time',
due_at datetime DEFAULT NULL COMMENT 'Optional due date',
completed_at datetime DEFAULT NULL COMMENT 'Completion timestamp if applicable',
ai_summary longtext DEFAULT NULL COMMENT 'AI generated summary',
ai_sentiment varchar(30) DEFAULT NULL COMMENT 'AI detected sentiment',
ai_keywords text DEFAULT NULL COMMENT 'Comma separated AI extracted keywords',
is_pinned tinyint(1) DEFAULT 0 COMMENT 'Pinned note',
is_favorite tinyint(1) DEFAULT 0 COMMENT 'Favorite note',
is_locked tinyint(1) DEFAULT 0 COMMENT 'Locked from editing',
is_resolved tinyint(1) DEFAULT 0 COMMENT 'Resolution status',
archived tinyint(1) DEFAULT 0 COMMENT 'Archive flag',
deleted tinyint(1) DEFAULT 0 COMMENT 'Soft delete flag',
created_at datetime DEFAULT CURRENT_TIMESTAMP COMMENT 'Creation timestamp',
updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Last update timestamp',
PRIMARY KEY (id),
KEY entity_type (entity_type),
KEY entity_id (entity_id),
KEY author_user_id (author_user_id),
KEY note_type (note_type),
KEY source (source),
KEY visibility (visibility),
KEY priority (priority),
KEY related_object_type (related_object_type),
KEY related_object_id (related_object_id),
KEY reminder_at (reminder_at),
KEY due_at (due_at),
KEY is_pinned (is_pinned),
KEY is_favorite (is_favorite),
KEY is_locked (is_locked),
KEY is_resolved (is_resolved),
KEY archived (archived),
KEY deleted (deleted),
KEY created_at (created_at),
KEY updated_at (updated_at)
) ENGINE=InnoDB {$charset_collate};";
}

public static function get_subscriber_companies_table_sql(): string {
global $wpdb;
$charset_collate = $wpdb->get_charset_collate();

return "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ccspmailer_companies (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Primary company ID',
company_name varchar(255) NOT NULL COMMENT 'Company or organization name',
legal_name varchar(255) DEFAULT NULL COMMENT 'Registered legal business name',
company_code varchar(100) DEFAULT NULL COMMENT 'Internal company reference code',
website varchar(255) DEFAULT NULL COMMENT 'Company website',
email varchar(255) DEFAULT NULL COMMENT 'Primary company email',
phone varchar(50) DEFAULT NULL COMMENT 'Primary company phone number',
industry varchar(150) DEFAULT NULL COMMENT 'Industry or business sector',
business_type varchar(100) DEFAULT NULL COMMENT 'Business type (Private, Public, NGO, Startup, Government, etc.)',
company_size varchar(100) DEFAULT NULL COMMENT 'Company size (1-10, 11-50, 51-200, Enterprise, etc.)',
annual_revenue decimal(18,2) DEFAULT NULL COMMENT 'Estimated annual revenue',
employee_count int(11) DEFAULT NULL COMMENT 'Approximate employee count',
tax_id varchar(150) DEFAULT NULL COMMENT 'Tax registration number (GST, VAT, EIN, etc.)',
registration_number varchar(150) DEFAULT NULL COMMENT 'Business registration number',
founded_year smallint unsigned DEFAULT NULL COMMENT 'Year company was founded',
description longtext DEFAULT NULL COMMENT 'Company description',
logo_url varchar(500) DEFAULT NULL COMMENT 'Company logo URL',
icon_url varchar(500) DEFAULT NULL COMMENT 'Company icon URL',
logo_text varchar(255) DEFAULT NULL COMMENT 'Text representation of the company logo',
logo_color varchar(20) DEFAULT NULL COMMENT 'Primary color used in the company logo',
owner_user_id bigint(20) unsigned DEFAULT NULL COMMENT 'Primary account owner or primary contact user ID',
owner_position varchar(150) DEFAULT NULL COMMENT 'Position or title of the primary account owner',
account_manager_user_id bigint(20) unsigned DEFAULT NULL COMMENT 'Assigned account manager user ID',
account_manager_position varchar(150) DEFAULT NULL COMMENT 'Position or title of the account manager',
parent_company_id bigint(20) unsigned DEFAULT NULL COMMENT 'Parent company ID for subsidiaries',
company_status varchar(50) DEFAULT 'active' COMMENT 'Company status',
lifecycle_stage varchar(50) DEFAULT 'prospect' COMMENT 'Company lifecycle stage',
lead_source varchar(100) DEFAULT NULL COMMENT 'Original acquisition source',
lead_score int(11) DEFAULT 0 COMMENT 'Company lead score',
health_score tinyint unsigned DEFAULT 100 COMMENT 'Overall company health score',
active_deals_count int(11) DEFAULT 0 COMMENT 'Count of active deals associated with the company',
total_deals_count int(11) DEFAULT 0 COMMENT 'Total deals associated with the company',
growth_rate_json longtext DEFAULT NULL COMMENT 'JSON field for storing growth rate metrics (e.g., revenue growth, user growth)',
deal_pipeline_json longtext DEFAULT NULL COMMENT 'JSON field for storing deal pipeline metrics (e.g., stages, values, conversion rates)',
tags longtext DEFAULT NULL COMMENT 'JSON array of tags associated with the company',
is_customer tinyint(1) DEFAULT 0 COMMENT 'Company is an active customer',
is_partner tinyint(1) DEFAULT 0 COMMENT 'Company is a business partner',
is_vendor tinyint(1) DEFAULT 0 COMMENT 'Company is a vendor',
is_blacklisted tinyint(1) DEFAULT 0 COMMENT 'Blacklisted company',
street_address_1 varchar(255) DEFAULT NULL COMMENT 'Street address line 1',
street_address_2 varchar(255) DEFAULT NULL COMMENT 'Street address line 2',
city varchar(100) DEFAULT NULL COMMENT 'City',
state varchar(100) DEFAULT NULL COMMENT 'State or province or region',
postal_code varchar(30) DEFAULT NULL COMMENT 'Postal code',
country varchar(100) DEFAULT NULL COMMENT 'Country',
country_code varchar(10) DEFAULT NULL COMMENT 'ISO country code',
latitude decimal(10,8) DEFAULT NULL COMMENT 'Latitude',
longitude decimal(11,8) DEFAULT NULL COMMENT 'Longitude',
timezone varchar(100) DEFAULT NULL COMMENT 'Company timezone',
preferred_currency varchar(10) DEFAULT NULL COMMENT 'Preferred currency code',
social_profiles longtext DEFAULT NULL COMMENT 'JSON object containing social media profiles (LinkedIn, Facebook, X, Instagram, YouTube, GitHub, Threads, Bluesky, TikTok, Discord, Crunchbase, etc.)',
ai_summary longtext DEFAULT NULL COMMENT 'AI-generated company summary',
ai_sentiment varchar(50) DEFAULT NULL COMMENT 'Latest AI sentiment',
internal_reference varchar(100) DEFAULT NULL COMMENT 'Internal CRM reference',
created_at datetime DEFAULT CURRENT_TIMESTAMP COMMENT 'Creation timestamp',
updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Last update timestamp',
PRIMARY KEY (id),
KEY company_name (company_name),
KEY owner_user_id (owner_user_id),
KEY owner_position (owner_position),
KEY account_manager_position (account_manager_position),
KEY account_manager_user_id (account_manager_user_id),
KEY parent_company_id (parent_company_id),
KEY industry (industry),
KEY business_type (business_type),
KEY company_size (company_size),
KEY company_status (company_status),
KEY lifecycle_stage (lifecycle_stage),
KEY lead_source (lead_source),
KEY lead_score (lead_score),
KEY health_score (health_score),
KEY is_customer (is_customer),
KEY is_partner (is_partner),
KEY is_vendor (is_vendor),
KEY is_blacklisted (is_blacklisted),
KEY country (country),
KEY city (city),
KEY created_at (created_at),
KEY updated_at (updated_at)
) ENGINE=InnoDB {$charset_collate};";
}

public static function get_lists_table_sql(): string {
global $wpdb;
$charset_collate = $wpdb->get_charset_collate();

return "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ccspmailer_lists (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Primary ID of the list or segment',
name varchar(255) NOT NULL COMMENT 'Human readable name of the list',
color varchar(20) DEFAULT NULL COMMENT 'Optional HEX or CSS color used for UI labeling of the list',
description text NULL COMMENT 'Optional description for the list',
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
) ENGINE=InnoDB {$charset_collate};";
}

public static function get_subscriber_lists_table_sql(): string {
global $wpdb;
$charset_collate = $wpdb->get_charset_collate();

return "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ccspmailer_subscriber_lists (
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
) ENGINE=InnoDB {$charset_collate};";
}

public static function get_tags_table_sql(): string {
global $wpdb;
$charset_collate = $wpdb->get_charset_collate();

return "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ccspmailer_tags (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Primary ID for the tag',
name varchar(190) NOT NULL COMMENT 'Human readable name of the tag',
slug varchar(190) NOT NULL COMMENT 'URL-safe unique identifier for the tag',
description text NULL COMMENT 'Optional description explaining the purpose of the tag',
color varchar(20) NULL COMMENT 'Optional UI color (hex or css variable) for displaying the tag badge',
created_by bigint(20) unsigned DEFAULT NULL COMMENT 'User ID of admin who created the tag',
is_system tinyint(1) DEFAULT 0 COMMENT 'System tag flag (1 = system generated tag, 0 = user created)',
created_at datetime DEFAULT CURRENT_TIMESTAMP COMMENT 'Timestamp when the tag was created',
updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Timestamp when the tag was last updated',
PRIMARY KEY (id),
UNIQUE KEY slug (slug),
KEY name (name),
KEY is_system (is_system)
) ENGINE=InnoDB {$charset_collate};";
}

public static function get_subscriber_tags_table_sql(): string {
global $wpdb;
$charset_collate = $wpdb->get_charset_collate();

return "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ccspmailer_subscriber_tags (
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
) ENGINE=InnoDB {$charset_collate};";
}

public static function get_campaigns_table_sql(): string {
global $wpdb;
$charset_collate = $wpdb->get_charset_collate();

return "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ccspmailer_campaigns (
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
camp_description text NULL COMMENT 'Campaign description short note type for all type',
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
sending_started_at datetime NULL COMMENT 'Timestamp when the sending process started',
sending_completed_at datetime NULL COMMENT 'Timestamp when the sending process completed',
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
) ENGINE=InnoDB {$charset_collate};";
}

public static function get_templates_table_sql(): string {
global $wpdb;
$charset_collate = $wpdb->get_charset_collate();

return "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ccspmailer_templates (
-- Primary Identifier
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,

-- Basic Template Information
name varchar(255) NOT NULL COMMENT 'Template name',
slug varchar(255) NOT NULL COMMENT 'Unique slug for the template',
description text NULL COMMENT 'Template description',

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
) ENGINE=InnoDB {$charset_collate};";
}

public static function get_email_verification_lists_table_sql(): string {
global $wpdb;
$charset_collate = $wpdb->get_charset_collate();

return "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ccspmailer_email_verification_lists (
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
) ENGINE=InnoDB {$charset_collate};";
}

public static function get_email_verification_table_sql(): string {
global $wpdb;
$charset_collate = $wpdb->get_charset_collate();

return "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ccspmailer_email_verification (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
list_id bigint(20) unsigned NOT NULL DEFAULT 0,
email varchar(255) NOT NULL,
domain varchar(255) DEFAULT '',
status varchar(20) DEFAULT 'pending' COMMENT 'Status of the email verification (pending, valid, invalid, failed)',
attributes longtext DEFAULT '',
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
) ENGINE=InnoDB {$charset_collate};";
}

public static function get_meta_table_sql(): string {
global $wpdb;
$charset_collate = $wpdb->get_charset_collate();

return "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ccspmailer_meta (
id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
object_type varchar(50) NOT NULL COMMENT 'Data type of key like boolean, string, integer, array, json, object',
object_id bigint(20) NULL,
`key` varchar(192) NOT NULL,
`value` longtext NULL,
created_at timestamp NULL DEFAULT NULL,
updated_at timestamp NULL DEFAULT NULL,
PRIMARY KEY (id),
KEY object_type (object_type),
KEY object_id (object_id),
KEY `key` (`key`)
) ENGINE=InnoDB {$charset_collate};";
}

public static function get_email_queue_table_sql(): string {
global $wpdb;
$charset_collate = $wpdb->get_charset_collate();
return "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ccspmailer_email_queue (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
automation_id bigint(20) unsigned NULL COMMENT 'Reference to automation if email is sent as part of an automation workflow',
is_automation tinyint(1) DEFAULT 0 COMMENT 'Flag to indicate if this email is part of an automation',
campaign_id bigint(20) unsigned NOT NULL,
subscriber_id bigint(20) unsigned NOT NULL,
recurring_run_number int(11) DEFAULT 0 COMMENT 'Recurring run number for recurring campaigns',
subject_variant_used varchar(255) DEFAULT NULL COMMENT 'Subject variant used for A/B testing or personalization',
email_hash varchar(255) DEFAULT NULL COMMENT 'Unique hash for the email (for tracking and deduplication)',
from_name varchar(255) DEFAULT '' COMMENT 'Name of the sender for the queued email',
from_email varchar(255) DEFAULT '' COMMENT 'Email address of the sender for the queued email',
email_to varchar(255) NOT NULL COMMENT 'Recipient email address',
email_preheader varchar(255) DEFAULT '' COMMENT 'Email pre-header text for the queued email',
email_body longtext NOT NULL COMMENT 'Email body content (HTML or text) for the queued email',
email_subject varchar(255) NOT NULL COMMENT 'Email subject line for the queued email',
email_reply_to varchar(255) DEFAULT '' COMMENT 'Reply-to email address for the queued email',
email_reply_to_name varchar(255) DEFAULT '' COMMENT 'Reply-to name for the queued email',
status varchar(20) DEFAULT 'pending' COMMENT 'Status of the queued email (pending, sent, failed, bounced, processing, onhold)',
scheduled_at datetime DEFAULT CURRENT_TIMESTAMP,
sent_at datetime NULL COMMENT 'Timestamp when the email was sent',
provider varchar(50) DEFAULT NULL COMMENT 'Email service provider used for sending the email',
provider_delivery_id varchar(255) DEFAULT NULL COMMENT 'Unique identifier returned by the email provider for delivery tracking',
provider_message_id varchar(255) DEFAULT NULL COMMENT 'Unique message ID returned by the email provider',
is_delivered tinyint(1) DEFAULT 0 COMMENT 'Flag indicating whether the email was delivered',
delivered_at datetime NULL COMMENT 'Timestamp when email delivery was confirmed',
error_message text DEFAULT '' COMMENT 'Error message if sending fails',
error_message_provider text DEFAULT '' COMMENT 'Error message from email provider if email delivery fails after sending',
attempts int(11) DEFAULT 0,
created_at datetime DEFAULT CURRENT_TIMESTAMP,
updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

-- New columns: email attachments and metadata
email_attachments longtext NULL COMMENT 'JSON encoded array of attachment file paths or metadata',
email_headers longtext NULL COMMENT 'JSON encoded array of additional email headers',
meta_data longtext NULL COMMENT 'JSON encoded data for additional queue metadata or tracking',

-- New columns: priority and retry management
priority int(11) NOT NULL DEFAULT 10 COMMENT 'Lower number means higher priority',
next_attempt_at datetime DEFAULT NULL COMMENT 'Next eligible processing or retry time',
max_attempts int(11) unsigned NOT NULL DEFAULT 5 COMMENT 'Maximum permitted sending attempts',
last_attempt_at datetime NULL COMMENT 'Timestamp of the most recent sending attempt',
completed_at datetime NULL COMMENT 'Timestamp when queue processing reached a terminal state',
failure_type varchar(30) DEFAULT NULL COMMENT 'Failure classification: transient, permanent, rate_limit, unknown',
retryable tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Whether another attempt is permitted',

-- New columns: multiworker ownership and recovery
worker_id varchar(100) DEFAULT NULL COMMENT 'ID of the worker currently holding the job lease',
worker_reserved_at datetime NULL COMMENT 'Timestamp when a worker claimed the job',
worker_heartbeat_at datetime NULL COMMENT 'Last heartbeat received from the processing worker',
lock_expires_at datetime NULL COMMENT 'Lease expiration time for recovering abandoned jobs',
claim_token varchar(64) DEFAULT NULL COMMENT 'Unique claim token used to validate worker ownership',

PRIMARY KEY (id),
KEY campaign_id (campaign_id),
KEY subscriber_id (subscriber_id),
KEY status (status),
KEY scheduled_at (scheduled_at),

-- New indexes: scalable queue processing
KEY automation_id (automation_id),
KEY status_scheduled_id (status, scheduled_at, id),
KEY status_priority_schedule (status, priority, scheduled_at, id),
KEY status_retry_time (status, next_attempt_at),
KEY worker_status (worker_id, status),
KEY lease_recovery (status, lock_expires_at),
KEY campaign_subscriber_status (campaign_id, subscriber_id, status),
KEY provider_message_id (provider_message_id),
KEY email_hash (email_hash(191))
) ENGINE=InnoDB {$charset_collate};";
}

public static function get_url_facts_table_sql(): string {
global $wpdb;
$charset_collate = $wpdb->get_charset_collate();

return "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ccspmailer_url_facts (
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
) ENGINE=InnoDB {$charset_collate};";
}

public static function get_analytics_table_sql(): string {
global $wpdb;
$charset_collate = $wpdb->get_charset_collate();

return "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ccspmailer_analytics (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Primary unique analytics event ID',
is_duplicate tinyint(1) DEFAULT 0 COMMENT 'Whether the event is a duplicate of a previously recorded event like multiple clicks , opens , events from same subscriber',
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
event_type varchar(20) NOT NULL COMMENT 'Email event type-sent, delivered, opened, clicked, bounced, unsubscribed, complained, etc.',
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
device_name varchar(150) DEFAULT NULL COMMENT 'Detected device name',
device_model varchar(150) DEFAULT NULL COMMENT 'Device model',
browser_engine varchar(100) DEFAULT NULL COMMENT 'Browser rendering engine (e.g. Blink, Gecko, WebKit)',
client_type varchar(50) DEFAULT NULL COMMENT 'Client type (browser, app, library, bot, etc.)',
cpu_architecture varchar(50) DEFAULT NULL COMMENT 'CPU architecture (e.g. x86, x64, ARM)',
bot_name varchar(150) DEFAULT NULL COMMENT 'Detected bot or crawler name',
bot_category varchar(100) DEFAULT NULL COMMENT 'Bot category (e.g. Search Engine, Monitoring, Social)',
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
is_engmnt_processed tinyint(1) DEFAULT 0 COMMENT 'Whether the event has been processed for engagement score calculation',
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
) ENGINE=InnoDB {$charset_collate};";
}

public static function get_campaign_aggregate_table_sql(): string {
global $wpdb;
$charset_collate = $wpdb->get_charset_collate();

return "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ccspmailer_campaign_aggregate (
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
) ENGINE=InnoDB {$charset_collate};";
}

public static function get_email_provider_webhook_logs_table_sql(): string {
global $wpdb;
$charset_collate = $wpdb->get_charset_collate();

return "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ccspmailer_email_provider_webhook_logs (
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
) ENGINE=InnoDB {$charset_collate};";
}

public static function get_activity_log_table_sql(): string {
global $wpdb;
$charset_collate = $wpdb->get_charset_collate();

return "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ccspmailer_activity_log (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Primary unique activity log identifier',

is_alert tinyint(1) DEFAULT 0 COMMENT 'Whether the activity is an alert or notification',
is_alert_read tinyint(1) DEFAULT 0 COMMENT 'Whether the alert has been read by the user',

activity_type varchar(50) NOT NULL COMMENT 'High level category of activity (subscriber_action, campaign_action, system_event, email_event, webhook_event, automation_event, integration_event, queue_event, exception_event, task_activity, task_time_entry, project_activity, etc.)',
activity_action varchar(100) NOT NULL COMMENT 'Specific action performed (subscriber_added, campaign_created, email_sent, webhook_sent, automation_started, task_created, task_updated, task_assigned, task_status_changed, project_created, project_updated, milestone_created, etc.)',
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
activity_source varchar(100) DEFAULT NULL COMMENT 'Originating source of the activity (internal, automation, incoming_webhook, outgoing_webhook, woocommerce, fluent_forms, api, cron, import, integration, manual, etc.)',
activity_status varchar(20) DEFAULT NULL COMMENT 'Processing lifecycle state of the activity (started, queued, processing, completed, skipped, failed, cancelled)',
entity_type varchar(50) DEFAULT NULL COMMENT 'Primary entity type associated with the activity (subscriber, campaign, order, webhook, automation, form_submission, email, tag, list, integration, queue_job, task, subtask, project, milestone, etc.)',
entity_id bigint(20) unsigned DEFAULT NULL COMMENT 'Primary identifier of the associated entity',
parent_activity_id bigint(20) unsigned DEFAULT NULL COMMENT 'Parent activity log identifier when this activity is part of a larger execution chain or hierarchical activity tree',
activity_context longtext DEFAULT NULL COMMENT 'JSON encoded execution context containing event depth, event chain, suppress flags, worker information, retry information, request details and diagnostic data',
activity_user_id bigint(20) unsigned DEFAULT NULL COMMENT 'WordPress user identifier responsible for the activity when applicable',
request_id varchar(100) DEFAULT NULL COMMENT 'Request, execution or transaction identifier used for tracing API calls, webhook executions and asynchronous processes',
execution_time_ms int(11) unsigned DEFAULT NULL COMMENT 'Execution duration of the activity in milliseconds when measurable',
queue_id bigint(20) unsigned DEFAULT NULL COMMENT 'Associated queue item identifier when the activity originates from asynchronous or background processing',
exception_class varchar(255) DEFAULT NULL COMMENT 'Exception or error class name associated with the activity when a failure or exception occurs',

tsk_record_type varchar(20) DEFAULT NULL COMMENT 'Task record type like activity or time_entry and NULL for non-task activities',
tsk_task_id bigint(20) unsigned DEFAULT NULL COMMENT 'Associated task identifier for task-related activities and time entries',
tsk_subtask_id bigint(20) unsigned DEFAULT NULL COMMENT 'Associated subtask identifier when the task activity or time entry belongs to a subtask',
tsk_comment_id bigint(20) unsigned DEFAULT NULL COMMENT 'Associated task comment identifier when the activity relates to a comment',
tsk_event_uuid char(36) DEFAULT NULL COMMENT 'Unique UUID identifying a task activity or time-entry record',
tsk_field_name varchar(100) DEFAULT NULL COMMENT 'Name of the task or subtask field changed when recording an update event',
tsk_old_value longtext DEFAULT NULL COMMENT 'Previous value of the changed task or subtask field stored as text or JSON',
tsk_new_value longtext DEFAULT NULL COMMENT 'New value of the changed task or subtask field stored as text or JSON',
tsk_started_at datetime DEFAULT NULL COMMENT 'Start timestamp of a task time-tracking session',
tsk_ended_at datetime DEFAULT NULL COMMENT 'End timestamp of a task time-tracking session',
tsk_duration_seconds bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT 'Recorded task work duration in seconds',
tsk_time_entry_status varchar(20) DEFAULT NULL COMMENT 'Task time-entry state: running, completed, or cancelled',

prjct_record_type varchar(30) DEFAULT NULL COMMENT 'Project record type: activity, milestone_activity, member_activity, budget_activity, etc.',
prjct_project_id bigint(20) unsigned DEFAULT NULL COMMENT 'Associated project identifier for project-related activities',
prjct_milestone_id bigint(20) unsigned DEFAULT NULL COMMENT 'Associated project milestone identifier when the activity relates to a milestone',
prjct_member_user_id bigint(20) unsigned DEFAULT NULL COMMENT 'WordPress user ID of the project member affected by the activity, such as a member addition, removal, or role change',
prjct_event_uuid char(36) DEFAULT NULL COMMENT 'Unique UUID identifying a project-specific activity event',
prjct_field_name varchar(100) DEFAULT NULL COMMENT 'Name of the project, milestone, or project-related field changed',
prjct_old_value longtext DEFAULT NULL COMMENT 'Previous value of the changed project or milestone field stored as text or JSON',
prjct_new_value longtext DEFAULT NULL COMMENT 'New value of the changed project or milestone field stored as text or JSON',
prjct_custom_field_key varchar(100) DEFAULT NULL COMMENT 'Custom project field key when the activity relates to a custom field change',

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
KEY activity_type_action (activity_type, activity_action),

KEY tsk_task_timestamp (tsk_task_id, activity_timestamp),
KEY tsk_subtask_timestamp (tsk_subtask_id, activity_timestamp),
KEY tsk_comment (tsk_comment_id),
KEY tsk_event_uuid (tsk_event_uuid),
KEY tsk_record_action (tsk_record_type, activity_action),
KEY tsk_time_status (tsk_time_entry_status),
KEY tsk_user_timestamp (activity_user_id, activity_timestamp),

KEY prjct_project_timestamp (prjct_project_id, activity_timestamp),
KEY prjct_milestone_timestamp (prjct_milestone_id, activity_timestamp),
KEY prjct_member_timestamp (prjct_member_user_id, activity_timestamp),
KEY prjct_event_uuid (prjct_event_uuid),
KEY prjct_record_action (prjct_record_type, activity_action),
KEY prjct_custom_field (prjct_custom_field_key)

) ENGINE=InnoDB {$charset_collate};";
}

public static function get_integrations_table_sql()
{
global $wpdb;
$charset_collate = $wpdb->get_charset_collate();
return "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}ccspmailer_integrations (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Primary ID of the integration instance',
integration_uuid char(36) NOT NULL COMMENT 'Globally unique integration identifier for APIs and external references',
integration_key varchar(80) NOT NULL COMMENT 'Stable adapter key identifying the source plugin or integration provider (wpforms, fluentforms, woocommerce, etc.)',
name varchar(190) NOT NULL COMMENT 'Human-readable name given to this integration instance by the administrator',
description text NULL COMMENT 'Optional administrator-defined description explaining the purpose of this integration instance',
type varchar(40) NOT NULL DEFAULT 'forms' COMMENT 'Integration category such as forms, ecommerce, crm, marketing, payment, booking, membership, wordpress, webhook or custom',
source_plugin varchar(190) DEFAULT NULL COMMENT 'Display name of the third-party plugin, service or application connected through this integration',
source_object_type varchar(60) DEFAULT NULL COMMENT 'Type of connected source object such as form, checkout, product, order, event, registration, subscription or webhook',
source_form_id varchar(190) DEFAULT NULL COMMENT 'Identifier of the connected source object, such as a form ID, checkout ID, product ID or provider-specific object ID',
source_form_title varchar(255) DEFAULT NULL COMMENT 'Human-readable title or name of the connected source object',
source_plugin_version varchar(40) DEFAULT NULL COMMENT 'Installed version of the source plugin or application when the integration was configured',
adapter_version varchar(40) DEFAULT NULL COMMENT 'Version of the CloudCusp integration adapter used to configure and process this integration',
config_version int(10) unsigned NOT NULL DEFAULT 1 COMMENT 'Version of the integration configuration structure for future configuration migrations',
field_mappings longtext DEFAULT NULL COMMENT 'JSON configuration mapping source fields and values to CloudCusp Mailer subscriber fields or custom fields',
event_types longtext DEFAULT NULL COMMENT 'JSON array of source events enabled for this integration, such as form submission, order created, payment completed or user registered',
event_conditions longtext DEFAULT NULL COMMENT 'JSON conditions and filtering rules determining which source events should be processed by this integration',
default_lists longtext DEFAULT NULL COMMENT 'JSON array of CloudCusp Mailer list IDs assigned when a supported event creates or updates a subscriber',
default_tags longtext DEFAULT NULL COMMENT 'JSON array of CloudCusp Mailer tag IDs assigned when a supported event creates or updates a subscriber',
task_enabled tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Whether this integration should automatically create tasks when configured events occur',
task_config longtext DEFAULT NULL COMMENT 'JSON configuration for automatic task creation, including title, description, assignee, label, priority and other task settings',
settings longtext DEFAULT NULL COMMENT 'JSON configuration for adapter-specific and integration-wide settings, including consent, subscription behaviour, duplicate handling and provider options',
status varchar(20) NOT NULL DEFAULT 'active' COMMENT 'Administrative lifecycle status of this integration instance, such as active, inactive, paused or archived',
enabled tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Whether event processing is enabled for this integration instance (1 = enabled, 0 = disabled)',
health_status varchar(20) NOT NULL DEFAULT 'unknown' COMMENT 'Operational health state of the integration, such as unknown, healthy, warning or error',
last_event_at datetime DEFAULT NULL COMMENT 'Timestamp when the most recent source event was received by this integration',
last_submission_at datetime DEFAULT NULL COMMENT 'Timestamp of the most recent form submission received or processed by this integration',
last_success_at datetime DEFAULT NULL COMMENT 'Timestamp when this integration most recently completed an event successfully',
last_error_at datetime DEFAULT NULL COMMENT 'Timestamp when this integration most recently encountered a processing error',
last_error text DEFAULT NULL COMMENT 'Most recent integration processing error message, excluding sensitive source payloads and credentials',
submissions_count bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT 'Cached count of form submissions received by this integration instance',
processed_events_count bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT 'Cached count of source events successfully processed by this integration instance',
failed_events_count bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT 'Cached count of source events that failed processing',
created_by bigint(20) unsigned DEFAULT NULL COMMENT 'WordPress user ID of the administrator who created this integration instance',
created_at datetime DEFAULT CURRENT_TIMESTAMP COMMENT 'Timestamp when this integration instance was created',
updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Timestamp when this integration instance was last updated',
PRIMARY KEY (id),
UNIQUE KEY ccspi_uuid (integration_uuid),
KEY ccspi_key_form (integration_key, source_form_id),
KEY ccspi_type (type),
KEY ccspi_status (status),
KEY ccspi_enabled (enabled),
KEY ccspi_health (health_status),
KEY ccspi_source_plugin (source_plugin),
KEY ccspi_source_object (source_object_type, source_form_id),
KEY ccspi_created_by (created_by),
KEY ccspi_updated_at (updated_at)
) ENGINE=InnoDB {$charset_collate};";
}

}