<?php
if (!defined('ABSPATH')) {
exit;
}

if (!class_exists('CCSP_Logger')) {
include_once CCSP_MAILER_PLUGIN_DIR . 'includes/logger/class-ccsp-logger.php';
}

if (!class_exists('CCSP_Log_Reader')) {
include_once CCSP_MAILER_PLUGIN_DIR . 'includes/logger/class-ccsp-log-reader.php';
}

class CCSP_Mailer_Admin {

public function __construct() {

add_action('admin_init', array($this, 'remove_default_stylesheets'));
add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
add_action('wp_ajax_ccspmailer_admin_action', array($this, 'handle_admin_ajax'));

add_action('admin_init', array($this, 'maybe_add_tiny_mce_filter'), 20);

}

public function remove_default_stylesheets() {

add_action('admin_print_styles', function () {

$screen = get_current_screen();
if (!$screen || $screen->id !== 'ccsp-mailer') return;

global $wp_styles;

foreach (['forms', 'buttons'] as $style) {
if (($key = array_search($style, $wp_styles->queue)) !== false) {
unset($wp_styles->queue[$key]);
}
}

}, 1);

add_action('wp_before_admin_bar_render', function () {

wp_dequeue_script('fluentcrm_adminbar_search');
wp_deregister_script('fluentcrm_adminbar_search');

}, 99999);

}

public function enqueue_admin_scripts($hook) {
if (strpos($hook, 'ccsp-mailer') === false) {
return;
}

CCSP_Asset_Loader::register_import_maps();

$campaign_tables = array(
array('handle' => 'ccspmailer-admin', 'module' => 'admin/admin', 'type' => 'both'),
);

CCSP_Asset_Loader::enqueue_assets($campaign_tables);

wp_localize_script('ccspmailer-admin', 'ccspmailer_admin', array(
'ajax_url' => admin_url('admin-ajax.php'),
'nonce' => wp_create_nonce('ccspmailer_admin_nonce'),
'plugin_url' => CCSP_MAILER_PLUGIN_URL,
'ccspmailer_map_worldurl' => CCSP_MAILER_PLUGIN_URL . 'assets/maps/world2.json',
'ccspmailer_auto_nodes_url' => CCSP_MAILER_PLUGIN_URL . 'assets/_components/node_type.json',
'ccspmailer_auto_template_url' => CCSP_MAILER_PLUGIN_URL . 'assets/_components/automation_templates',
'ccspmailer_logo_light' => CCSP_MAILER_PLUGIN_URL . 'assets/images/_logo_new/ccsp-mailer-light.png' ,
'ccspmailer_logo_dark' => CCSP_MAILER_PLUGIN_URL . 'assets/images/_logo_new/ccsp-mailer-dark.png',
'messages' => array(
'confirm_delete' => __('Are you sure you want to delete this item?', 'ccsp-mailer'),
'processing' => __('Processing...', 'ccsp-mailer'),
'success' => __('Operation completed successfully!', 'ccsp-mailer'),
'error' => __('An error occurred. Please try again.', 'ccsp-mailer')
)
));

wp_enqueue_style(
'ccsp-mailer-admin-fontawesome',
CCSP_MAILER_PLUGIN_URL . 'assets/css/fontawesome.min.css',
array(),
'5.15.4'
);

$element_css_file = CCSP_MAILER_PLUGIN_DIR . 'assets/css/elementplus.css';
$element_css_version = file_exists($element_css_file) ? filemtime($element_css_file) : CCSP_MAILER_VERSION;

wp_enqueue_style(
'element-plus-css',
CCSP_MAILER_PLUGIN_URL . 'assets/css/elementplus.css',
array(),
$element_css_version
);

$dark_mode_css_file = CCSP_MAILER_PLUGIN_DIR . 'assets/css/elementplus-dark.css';
$dark_mode_css_version = file_exists($dark_mode_css_file) ? filemtime($dark_mode_css_file) : CCSP_MAILER_VERSION;

wp_enqueue_style(
'element-plus-dark-css',
CCSP_MAILER_PLUGIN_URL . 'assets/css/elementplus-dark.css',
array(),
$dark_mode_css_version
);

}

public function handle_admin_ajax() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$action = isset($_POST['admin_action']) ? sanitize_text_field($_POST['admin_action']) : (isset($_GET['admin_action']) ? sanitize_text_field($_GET['admin_action']) : '');

switch ($action) {

case 'get_templates_categorized':
$this->get_templates_categorized();
break;

case 'get_template_html':
$this->get_template_html();
break;

case 'send_test_email_editor':
$this->send_test_email_editor();
break;

case 'glbl_fltr_get_lists_and_tags':
$this->glbl_fltr_get_lists_and_tags();
break;

case 'glbl_fltr_get_segments':
$this->glbl_fltr_get_segments();
break;

case 'glbl_fltr_calculate_recipients':
$this->glbl_fltr_calculate_recipients();
break;

case 'glbl_fltr_get_sequence_filters':
$this->glbl_fltr_get_sequence_filters();
break;

case 'glbl_fltr_save_sequence_filters':
$this->glbl_fltr_save_sequence_filters();
break;

case 'view_subscriber':
$this->view_subscriber();
break;
case 'get_subscriber_for_edit':
$this->get_subscriber_for_edit();
break;
case 'edit_subscriber':
$this->edit_subscriber();
break;
case 'delete_subscriber':
$this->delete_subscriber();
break;
case 'delete_campaign':
$this->delete_campaign();
break;
case 'send_test_email':
$this->send_test_email();
break;
case 'add_subscriber':
$this->add_subscriber();
break;
case 'test_email_delivery':
$this->test_email_delivery();
break;
case 'export_subscribers':
$this->export_subscribers();
break;
case 'import_subscribers':
$this->import_subscribers();
break;
case 'bulk_delete_subscribers':
$this->bulk_delete_subscribers();
break;

case 'export_all_subscribers':
$this->export_all_subscribers();
break;
case 'copy_subscribers_to_list':
$this->copy_subscribers_to_list();
break;

case 'get_tags_for_vue':
$this->get_tags_for_vue();
break;

case 'get_lists_for_vue':
$this->get_lists_for_vue();
break;

case 'import_subscribers_vue':
$this->import_subscribers_vue();
break;

case 'get_subscribers_vue':
$this->get_subscribers_vue();
break;

case 'add_subscriber_vue':
$this->add_subscriber_vue();
break;

case 'edit_subscriber_vue':
$this->edit_subscriber_vue();
break;

case 'get_subscriber_vue':
$this->get_subscriber_vue();
break;

case 'save_subscriber_avatar':
$this->save_subscriber_avatar();
break;

case 'delete_subscriber_vue':
$this->delete_subscriber_vue();
break;

case 'export_subscribers_vue':
$this->export_subscribers_vue();
break;

case 'export_all_subscribers_vue':
$this->export_all_subscribers_vue();
break;

case 'get_subscriber_notes':
$this->get_subscriber_notes();
break;

case 'save_subscriber_note':
$this->save_subscriber_note();
break;

case 'delete_subscriber_note':
$this->delete_subscriber_note();
break;

case 'get_subscriber_activity_logs':
$this->get_subscriber_activity_logs();
break;

case 'get_subscriber_emails':
$this->get_subscriber_emails();
break;

case 'get_subscriber_purchases':
$this->get_subscriber_purchases();
break;

case 'get_subscriber_stats':
$this->get_subscriber_stats();
break;

case 'create_list_add_subscriber_page':
$this->create_list_add_subscriber_page();
break;

case 'add_subscriber_to_lists_page':
$this->add_subscriber_to_lists_page();
break;

case 'remove_subscriber_from_list_page':
$this->remove_subscriber_from_list_page();
break;

case 'create_tag_add_subscriber_page':
$this->create_tag_add_subscriber_page();
break;

case 'add_subscriber_to_tags_page':
$this->add_subscriber_to_tags_page();
break;

case 'remove_subscriber_from_tag_page':
$this->remove_subscriber_from_tag_page();
break;

case 'get_subscribers_stats':
$this->get_subscribers_stats();
break;

case 'get_subscriber_filter_options_subs_maintbl':
$this->get_subscriber_filter_options_subs_maintbl();
break;
case 'get_subscribers_stats_subs_maintbl':
$this->get_subscribers_stats_subs_maintbl();
break;
case 'get_subscribers_subs_maintbl':
$this->get_subscribers_subs_maintbl();
break;

case 'bulk_change_status_vue_bulkaction':
$this->bulk_change_status_vue_bulkaction();
break;

case 'bulk_change_contact_type_vue_bulkaction':
$this->bulk_change_contact_type_vue_bulkaction();
break;

case 'bulk_add_to_list_vue_bulkaction':
$this->bulk_add_to_list_vue_bulkaction();
break;

case 'bulk_add_tag_vue_bulkaction':
$this->bulk_add_tag_vue_bulkaction();
break;

case 'bulk_delete_subscribers_vue_bulkaction':
$this->bulk_delete_subscribers_vue_bulkaction();
break;

case 'update_subscriber_status_subsdetaildrawer':
$this->update_subscriber_status_subsdetaildrawer();
break;

case 'update_subscriber_contact_type_subsdetaildrawer':
$this->update_subscriber_contact_type_subsdetaildrawer();
break;

case 'update_subscriber_personal_info_subsdetaildrawer':
$this->update_subscriber_personal_info_subsdetaildrawer();
break;

case 'update_subscriber_address_info_subsdetaildrawer':
$this->update_subscriber_address_info_subsdetaildrawer();
break;

case 'send_double_optin_confirmation_email':
$this->send_double_optin_confirmation_email();
break;

case 'send_manual_email_to_subscriber':
$this->send_manual_email_to_subscriber();
break;

case 'get_subscriber_crm_data':
$this->get_subscriber_crm_data();
break;

case 'save_subscriber_crm_data':
$this->save_subscriber_crm_data();
break;

case 'get_companies_for_subscriber':
$this->get_companies_for_subscriber();
break;

case 'update_company_media':
$this->save_company_media();
break;

case 'get_company_data':
$this->get_company_data();
break;

case 'save_company_media':
$this->save_company_media();
break;

case 'save_company_data':
$this->save_company_data();
break;

case 'get_subscriber_notes_new':
$this->get_subscriber_notes_new();
break;

case 'save_subscriber_note_new':
$this->save_subscriber_note_new();
break;

case 'delete_subscriber_note_new':
$this->delete_subscriber_note_new();
break;

case 'toggle_subscriber_note_pin':
$this->toggle_subscriber_note_pin();
break;

case 'add_subscriber_note_comment':
$this->add_subscriber_note_comment();
break;

case 'delete_list':
$this->delete_list();
break;
case 'get_list':
$this->get_list();
break;
case 'edit_list':
$this->edit_list();
break;
case 'get_list_subscribers':
$this->get_list_subscribers();
break;
case 'remove_subscriber_from_list':
$this->remove_subscriber_from_list();
break;
case 'get_all_active_subscribers':
$this->get_all_active_subscribers();
break;
case 'add_subscribers_to_list':
$this->add_subscribers_to_list();
break;

case 'create_list':
$this->create_list();
break;
case 'export_lists':
$this->export_lists();
break;
case 'import_lists':
$this->import_lists();
break;

case 'get_lists_vue':
$this->get_lists_vue();
break;
case 'duplicate_list':
$this->duplicate_list();
break;

case 'create_verification_list':
$this->create_verification_list();
break;
case 'process_verification_batch':
$this->process_verification_batch();
break;
case 'get_verification_results':
$this->get_verification_results();
break;
case 'export_verification_results':
$this->export_verification_results();
break;
case 'get_recent_verification_lists':
$this->get_recent_verification_lists();
break;
case 'get_verification_stats':
$this->get_verification_stats();
break;
case 'delete_verification_list':
$this->delete_verification_list();
break;

case 'create_verification_list_vue':
$this->create_verification_list_vue();
break;
case 'get_recent_verification_lists_vue':
$this->get_recent_verification_lists_vue();
break;
case 'get_verification_results_vue':
$this->get_verification_results_vue();
break;
case 'export_verification_results_vue':
$this->export_verification_results_vue();
break;
case 'delete_verification_list_vue':
$this->delete_verification_list_vue();
break;
case 'get_verification_stats_vue':
$this->get_verification_stats_vue();
break;

case 'create_tag':
$this->create_tag();
break;
case 'edit_tag':
$this->edit_tag();
break;

case 'duplicate_tag':
$this->duplicate_tag();
break;
case 'delete_tag':
$this->delete_tag();
break;
case 'delete_multiple_tags':
$this->delete_multiple_tags();
break;
case 'get_tags_vue':
$this->get_tags_vue();
break;
case 'get_tagged_subscribers':
$this->get_tagged_subscribers();
break;
case 'add_subscribers_to_tag':
$this->add_subscribers_to_tag();
break;
case 'remove_subscriber_from_tag':
$this->remove_subscriber_from_tag();
break;

case 'get_all_campaigns_vue':
$this->get_all_campaigns_vue();
break;

case 'get_campaigns_vue':
$this->get_campaigns_vue();
break;

case 'get_single_normal_campaign_for_builder':
$this->get_single_normal_campaign_for_builder();
break;

case 'create_campaign_vue':
$this->create_campaign_vue();
break;
case 'duplicate_campaign_vue':
$this->duplicate_campaign_vue();
break;

case 'edit_campaign_vue':
$this->edit_campaign_vue();
break;

case 'save_campaign_draft_wizard':
$this->save_normal_campaign_draft_wizard();
break;

case 'delete_campaign_vue':
$this->delete_campaign_vue();
break;

case 'export_campaigns_vue':
$this->export_campaigns_vue();
break;

case 'load_template_for_campnorm_builder':
$this->load_template_for_campnorm_builder();
break;
case 'get_estimated_contacts':
$this->get_estimated_contacts();
break;

case 'save_and_send_normal_campaign_wizard':
$this->save_and_send_normal_campaign_wizard();
break;

case 'assign_tags_to_campaign_subscribers':
$this->assign_tags_to_campaign_subscribers();
break;

case 'assign_list_to_campaign_subscribers':
$this->assign_list_to_campaign_subscribers();
break;

case 'get_all_emails_vue':
$this->get_all_emails_vue();
break;

case 'get_email_details_vue':
$this->get_email_details_vue();
break;

case 'resend_email_queue':
$this->resend_email_queue();
break;
case 'delete_email_queue':
$this->delete_email_queue();
break;
case 'bulk_resend_emails':
$this->bulk_resend_emails();
break;
case 'bulk_delete_emails':
$this->bulk_delete_emails();
break;
case 'export_emails_vue':
$this->export_emails_vue();
break;

case 'get_subscriber_details_vue':
$this->get_subscriber_details_vue();
break;
case 'get_campaign_details_vue':
$this->get_campaign_details_vue();
break;

case 'resume_email_queue':
$this->resume_email_queue();
break;
case 'hold_email_queue':
$this->hold_email_queue();
break;
case 'bulk_resume_emails':
$this->bulk_resume_emails();
break;
case 'bulk_hold_emails':
$this->bulk_hold_emails();
break;
case 'bulk_hold_emails':
$this->bulk_hold_emails();
break;

case 'get_email_provider_webhook_logs':
$this->get_email_provider_webhook_logs_vue();
break;

case 'get_email_provider_webhook_log_detail':
$this->get_email_provider_webhook_log_detail_vue();
break;

case 'retry_email_provider_webhook_log':
$this->retry_email_provider_webhook_log_vue();
break;

case 'delete_email_provider_webhook_log':
$this->delete_email_provider_webhook_log_vue();
break;

case 'retry_all_failed_email_provider_webhook_logs':
$this->retry_all_failed_email_provider_webhook_logs_vue();
break;

case 'cleanup_processed_email_provider_webhook_logs':
$this->cleanup_processed_email_provider_webhook_logs_vue();
break;

case 'bulk_retry_email_provider_webhook_logs':
$this->bulk_retry_email_provider_webhook_logs_vue();
break;

case 'bulk_delete_email_provider_webhook_logs':
$this->bulk_delete_email_provider_webhook_logs_vue();
break;

case 'export_email_provider_webhook_logs':
$this->export_email_provider_webhook_logs();
break;

case 'webhook_manager':
$this->handle_webhook_manager();
break;

case 'webhook_manager_incoming':
$this->handle_webhook_manager_incoming();
break;

case 'setup_auto_sync':
$this->setup_auto_sync();
break;
case 'run_auto_sync':
$this->run_auto_sync();
break;

case 'ccsp_system_tool_action':
$this->ccsp_handle_system_tools_ajax();
break;

case 'send_test_email_provider_setting':
$this->ajax_test_email_provider();
break;

case 'generate_bounce_webhook_url':
$this->generate_bounce_webhook_url();
break;

case 'upload_geo_database':
$this->ajax_upload_geo_database();
break;
case 'remove_geo_database':
$this->ajax_remove_geo_database();
break;
case 'get_geo_database_stats':
$this->ajax_get_geo_database_stats();
break;

case 'get_debug_log_settings':
$this->get_debug_log_settings();
break;

case 'get_debug_log_files':
$this->get_debug_log_files();
break;

case 'get_debug_log_statistics':
$this->get_debug_log_statistics();
break;

case 'get_debug_log_viewer':
$this->get_debug_log_viewer();
break;

case 'get_log_file_entries':
$this->get_log_file_entries();
break;

case 'download_log_file':
$this->download_log_file();
break;

case 'delete_log_file':
$this->delete_log_file();
break;

case 'clear_all_logs':
$this->clear_all_logs();
break;

case 'get_templates_vue':
$this->get_templates_vue();
break;
case 'create_template':
$this->create_template();
break;
case 'edit_template':
$this->edit_template();
break;
case 'delete_template':
$this->delete_template();
break;
case 'import_template_file':
$this->import_template_file();
break;
case 'get_prebuilt_templates':
$this->get_prebuilt_templates();
break;

case 'get_email_sections_categories':
$this->get_email_sections_categories();
break;

case 'get_email_section_html':
$this->get_email_section_html();
break;

case 'export_template':
$this->export_template();
break;

case 'preview_template':
$this->preview_template();
break;

case 'import_prebuilt_template':
$this->import_prebuilt_template();
break;

case 'get_template':
$this->get_template();
break;
case 'upload_cva_template':
$this->upload_cva_template();
break;

case 'duplicate_campaign':
$this->ajax_duplicate_campaign();
break;

case 'delete_table_records':
$this->delete_table_records();
break;

case 'analyze_optimize_tables':
$this->analyze_optimize_tables();
break;

case 'export_campaign_recipients':
$this->export_campaign_recipients();
break;

case 'get_cron_info':
$this->get_cron_info();
break;
case 'run_crons':
$this->run_crons();
break;
case 'update_cron_schedule':
$this->update_cron_schedule();
break;

case 'get_activity_logs':
$this->get_activity_logs_ajax();
break;

default:
wp_send_json_error(__('Invalid action', 'ccsp-mailer'));
}
}

private function delete_subscriber() {
$subscriber_id = intval($_POST['subscriber_id']);

if (!$subscriber_id) {
wp_send_json_error(__('Invalid subscriber ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();

global $wpdb;
$wpdb->delete(
$wpdb->prefix . 'ccspmailer_subscriber_lists',
array('subscriber_id' => $subscriber_id)
);

$result = $wpdb->delete(
$wpdb->prefix . 'ccspmailer_subscribers',
array('id' => $subscriber_id)
);

if ($result) {
wp_send_json_success(__('Subscriber deleted successfully', 'ccsp-mailer'));
} else {
wp_send_json_error(__('Failed to delete subscriber', 'ccsp-mailer'));
}
}

private function delete_campaign() {
$campaign_id = intval($_POST['campaign_id']);

if (!$campaign_id) {
wp_send_json_error(__('Invalid campaign ID', 'ccsp-mailer'));
}

global $wpdb;

$wpdb->delete(
$wpdb->prefix . 'ccspmailer_email_queue',
array('campaign_id' => $campaign_id)
);

$result = $wpdb->delete(
$wpdb->prefix . 'ccspmailer_campaigns',
array('id' => $campaign_id)
);

if ($result) {
wp_send_json_success(__('Campaign deleted successfully', 'ccsp-mailer'));
} else {
wp_send_json_error(__('Failed to delete campaign', 'ccsp-mailer'));
}
}

private function send_test_email() {
$email = sanitize_email($_POST['test_email'] ?? '');
$subject = sanitize_text_field($_POST['subject'] ?? __('Test Email', 'ccsp-mailer'));

$content = $this->validate_email_content_or_error(
$_POST['content'] ?? ''
);

if (!is_email($email)) {
wp_send_json_error(__('Invalid email address', 'ccsp-mailer'));
}

$from = get_option('ccspmailer_from_email', get_bloginfo('admin_email'));
$from_name= get_option('ccspmailer_from_name', get_bloginfo('name'));
$reply_to = get_option('ccspmailer_reply_to', '');

$data = array(
'from' => $from,
'from_name' => $from_name,
'to' => array('email' => $email),
'subject' => $subject,
'html' => $content,
'reply_to' => $reply_to
);

$provider = get_option('ccspmailer_email_provider', 'wp_mail');

if (!class_exists('CCSP_Mailer_Email_Sender')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp-email-sender.php';
}
$mailer = new CCSP_Mailer_Email_Sender();

$sent = false;

switch ($provider) {
case 'sendgrid':
$api = get_option('ccspmailer_sendgrid_api_key', '');
if (!empty($api) && method_exists($mailer, 'send_via_sendgrid')) {
$sent = $mailer->send_via_sendgrid($data, array('api_key' => $api));
}
break;

case 'mailgun':
$api = get_option('ccspmailer_mailgun_api_key', '');
$domain = get_option('ccspmailer_mailgun_domain', '');
if (!empty($api) && method_exists($mailer, 'send_via_mailgun')) {
$sent = $mailer->send_via_mailgun($data, array('api_key' => $api, 'domain' => $domain));
}
break;

case 'ses':
$access = get_option('ccspmailer_ses_access_key', '');
$secret = get_option('ccspmailer_ses_secret_key', '');
$region = get_option('ccspmailer_ses_region', 'us-east-1');
if (!empty($access) && method_exists($mailer, 'send_via_ses')) {
$sent = $mailer->send_via_ses($data, array('access_key' => $access, 'secret_key' => $secret, 'region' => $region));
}
break;

case 'emailit_api':
if (method_exists($mailer, 'send_via_emailit_api')) {
$sent = $mailer->send_via_emailit_api($data);
}
break;

case 'emailit_smtp':
case 'smtp':
$smtp_opts = array(
'host' => get_option('ccspmailer_smtp_host', ''),
'port' => get_option('ccspmailer_smtp_port', 587),
'user' => get_option('ccspmailer_smtp_user', ''),
'pass' => get_option('ccspmailer_smtp_pass', ''),
'secure' => get_option('ccspmailer_smtp_secure', 'tls'),
);
if (method_exists($mailer, 'send_via_smtp')) {
$sent = $mailer->send_via_smtp($data, $smtp_opts);
}
break;

case 'wp_mail':
default:

if (method_exists($mailer, 'send_email')) {
$res = $mailer->send_email((object) array(
'email' => $email,
'subject' => $subject,
'content' => $content,
'settings'=> array()
));
$sent = is_array($res) ? (!empty($res['success'])) : (bool) $res;
} else {

$headers = array();
if (!empty($from_name)) {
$headers[] = 'From: ' . wp_strip_all_tags($from_name) . ' <' . $from . '>';
} else {
$headers[] = 'From: ' . $from;
}
if (!empty($reply_to)) {
$headers[] = 'Reply-To: ' . $reply_to;
}
$sent = wp_mail($email, $subject, $content, $headers);
}
break;
}

if ($sent) {
wp_send_json_success(__('Test email sent successfully', 'ccsp-mailer'));
} else {
wp_send_json_error(__('Failed to send test email', 'ccsp-mailer'));
}
}

private function get_templates_categorized() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$templates = $wpdb->get_results(
"SELECT id, name, description, category, thumbnail FROM {$wpdb->prefix}ccspmailer_templates
WHERE status = 'active'
ORDER BY category ASC, name ASC"
);

if (!$templates) {
wp_send_json_error(__('No templates are currently marked as active.', 'ccsp-mailer'));
}

$categories = array();
$category_order = array('welcome', 'newsletter', 'promotional', 'transactional', 'drip', 'other');

foreach ($templates as $template) {
$cat = !empty($template->category) ? $template->category : 'other';

if (!isset($categories[$cat])) {
$categories[$cat] = array(
'label' => ucfirst($cat),
'templates' => array()
);
}

$categories[$cat]['templates'][] = array(
'id' => intval($template->id),
'name' => $template->name,
'description' => $template->description,
'icon' => '📧',
'thumbnail' => $template->thumbnail
);
}

$ordered_categories = array();
foreach ($category_order as $cat) {
if (isset($categories[$cat])) {
$ordered_categories[$cat] = $categories[$cat];
}
}

foreach ($categories as $cat => $data) {
if (!isset($ordered_categories[$cat])) {
$ordered_categories[$cat] = $data;
}
}

wp_send_json_success(array(
'categories' => array_values($ordered_categories)
));
}

private function get_template_html() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$template_id = intval($_POST['template_id'] ?? 0);

if (!$template_id) {
wp_send_json_error(__('Invalid template ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$template = $database->get_template_by_id($template_id);

if (!$template) {
wp_send_json_error(__('Template not found', 'ccsp-mailer'));
}

$html = !empty($template->email_html) ? $template->email_html : $template->content;

if (empty($html)) {
wp_send_json_error(__('Template content is empty', 'ccsp-mailer'));
}

wp_send_json_success(array(
'html' => $html,
'name' => $template->name
));
}

private function send_test_email_editor() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$email_to = sanitize_email($_POST['email'] ?? '');
$email_subject = sanitize_text_field($_POST['subject'] ?? 'Test Email');

$content = $this->validate_email_content_or_error(
$_POST['content'] ?? ''
);

if (!is_email($email_to)) {
wp_send_json_error(__('Invalid email address', 'ccsp-mailer'));
}

if (empty($content)) {
wp_send_json_error(__('Email content is empty', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();

$include_header = isset($_POST['keep_global_header']) ? filter_var($_POST['keep_global_header'], FILTER_VALIDATE_BOOLEAN) : false;
$include_footer = isset($_POST['keep_global_footer']) ? filter_var($_POST['keep_global_footer'], FILTER_VALIDATE_BOOLEAN) : false;

if ($include_header) {
$email_header = $database->get_setting_op('email_global_header');
$content = $email_header . $content;
}

if ($include_footer) {
$email_footer = $database->get_setting_op('email_global_footer');
$content = $content . $email_footer;
}

$email_data = (object) array(
'email_to' => $email_to,
'email_subject' => $email_subject,
'email_body' => $content,

'email_preheader' => ''
);

$email_sender = new CCSP_Mailer_Email_Sender();
$result = $email_sender->send_email($email_data);

ccsp_log('[CCSP Mailer] Test email result: ' . wp_json_encode($result));

if ($result && is_array($result) && !empty($result['success'])) {

$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => wp_get_current_user()->display_name,
'action' => 'send_test_email',
'description' => 'Test email sent to ' . $email_to,
'metadata' => array(
'email_to' => $email_to,
'subject' => $email_subject,
'from' => 'Test email from editor'
),
'type' => 'system_event',
'severity' => 'info'
));

wp_send_json_success(array(

'message' => sprintf(
/* translators: %s: Email address of the recipient. */
__( 'Test email sent successfully to %s', 'ccsp-mailer' ),
$email_to
)
));
} else {
$error_msg = (is_array($result) && !empty($result['error'])) ? $result['error'] : __('Failed to send test email. Check your email settings.', 'ccsp-mailer');
wp_send_json_error($error_msg);
}
}

Public function glbl_fltr_get_lists_and_tags() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$lists = $wpdb->get_results(
"SELECT id, name FROM {$wpdb->prefix}ccspmailer_lists
WHERE type != 'segment'
ORDER BY name ASC"
);

$tags = $wpdb->get_results(
"SELECT id, name, color FROM {$wpdb->prefix}ccspmailer_tags
WHERE is_system = 0
ORDER BY name ASC"
);

wp_send_json_success(array(
'lists' => $lists ?: array(),
'tags' => $tags ?: array()
));
}

Public function glbl_fltr_get_segments() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$segments = $wpdb->get_results(
"SELECT l.id, l.name, COUNT(DISTINCT sl.subscriber_id) as subscriber_count
FROM {$wpdb->prefix}ccspmailer_lists l
LEFT JOIN {$wpdb->prefix}ccspmailer_subscriber_lists sl ON l.id = sl.list_id
WHERE l.type = 'segment'
GROUP BY l.id
ORDER BY l.name ASC"
);

wp_send_json_success(array(
'segments' => $segments ?: array()
));
}

private function glbl_fltr_calculate_recipients() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$include_lists = isset($_POST['include_lists']) ? json_decode(stripslashes($_POST['include_lists']), true) : array();
$include_tags = isset($_POST['include_tags']) ? json_decode(stripslashes($_POST['include_tags']), true) : array();
$exclude_lists = isset($_POST['exclude_lists']) ? json_decode(stripslashes($_POST['exclude_lists']), true) : array();
$exclude_tags = isset($_POST['exclude_tags']) ? json_decode(stripslashes($_POST['exclude_tags']), true) : array();
$segment_id = intval($_POST['segment_id'] ?? 0);
$advanced_filter = isset($_POST['advanced_filter']) ? json_decode(stripslashes($_POST['advanced_filter']), true) : array();

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$total_available = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_subscribers WHERE status = 'active'"
));

$include_count = 0;
if (!empty($include_lists) || !empty($include_tags) || !empty($segment_id)) {
$where_clauses = array('s.status = "active"');
$params = array();

if (!empty($include_lists)) {
$placeholders = implode(',', array_fill(0, count($include_lists), '%d'));
$where_clauses[] = "(sl.list_id IN ($placeholders))";
$params = array_merge($params, array_map('intval', $include_lists));
}

if (!empty($include_tags)) {
$placeholders = implode(',', array_fill(0, count($include_tags), '%d'));
$where_clauses[] = "(st.tag_id IN ($placeholders))";
$params = array_merge($params, array_map('intval', $include_tags));
}

if (!empty($segment_id)) {
$where_clauses[] = "(l.id = %d)";
$params[] = $segment_id;
}

if (!empty($advanced_filter['status']) && is_array($advanced_filter['status'])) {
$placeholders = implode(',', array_fill(0, count($advanced_filter['status']), '%s'));
$where_clauses[] = "(s.status IN ($placeholders))";
$params = array_merge($params, array_map('sanitize_text_field', $advanced_filter['status']));
}

if (!empty($advanced_filter['contact_type']) && is_array($advanced_filter['contact_type'])) {
$placeholders = implode(',', array_fill(0, count($advanced_filter['contact_type']), '%s'));
$where_clauses[] = "(s.contact_type IN ($placeholders))";
$params = array_merge($params, array_map('sanitize_text_field', $advanced_filter['contact_type']));
}

$where = implode(' AND ', $where_clauses);
$sql = "SELECT COUNT(DISTINCT s.id) FROM {$wpdb->prefix}ccspmailer_subscribers s
LEFT JOIN {$wpdb->prefix}ccspmailer_subscriber_lists sl ON s.id = sl.subscriber_id
LEFT JOIN {$wpdb->prefix}ccspmailer_subscriber_tags st ON s.id = st.subscriber_id
LEFT JOIN {$wpdb->prefix}ccspmailer_lists l ON sl.list_id = l.id
WHERE $where";
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$include_count = intval($wpdb->get_var($wpdb->prepare($sql, ...$params)));
} else {
$include_count = $total_available;
}

$excluded_count = 0;
if (!empty($exclude_lists) || !empty($exclude_tags)) {
$exclude_where = array();
$exclude_params = array();

if (!empty($exclude_lists)) {
$placeholders = implode(',', array_fill(0, count($exclude_lists), '%d'));
$exclude_where[] = "(sl.list_id IN ($placeholders))";
$exclude_params = array_merge($exclude_params, array_map('intval', $exclude_lists));
}

if (!empty($exclude_tags)) {
$placeholders = implode(',', array_fill(0, count($exclude_tags), '%d'));
$exclude_where[] = "(st.tag_id IN ($placeholders))";
$exclude_params = array_merge($exclude_params, array_map('intval', $exclude_tags));
}

$exclude_sql = "SELECT COUNT(DISTINCT s.id) FROM {$wpdb->prefix}ccspmailer_subscribers s
LEFT JOIN {$wpdb->prefix}ccspmailer_subscriber_lists sl ON s.id = sl.subscriber_id
LEFT JOIN {$wpdb->prefix}ccspmailer_subscriber_tags st ON s.id = st.subscriber_id
WHERE s.status = 'active' AND (" . implode(' OR ', $exclude_where) . ")";
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$excluded_count = intval($wpdb->get_var($wpdb->prepare($exclude_sql, ...$exclude_params)));
}

$final_count = max(0, $include_count - $excluded_count);
$percentage = $total_available > 0 ? round(($final_count / $total_available) * 100, 1) : 0;

wp_send_json_success(array(
'total_available' => $total_available,
'included' => $include_count,
'excluded' => $excluded_count,
'final_count' => $final_count,
'percentage' => $percentage
));
}

private function glbl_fltr_get_sequence_filters() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$sequence_id = intval($_POST['sequence_id'] ?? 0);
if (!$sequence_id) {
wp_send_json_error(__('Invalid sequence ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$campaign = $wpdb->get_row($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_campaigns
WHERE sequence_id = %d
LIMIT 1",
$sequence_id
));

if (!$campaign) {
wp_send_json_success(array(
'filters' => array(
'include' => array('lists' => array(), 'tags' => array()),
'exclude' => array('lists' => array(), 'tags' => array()),
'segment_id' => null,
'advanced_filter' => array()
)
));
return;
}

$list_ids = json_decode($campaign->list_ids, true) ?: array();
$tag_ids = json_decode($campaign->tag_ids, true) ?: array();
$segment_conditions = json_decode($campaign->segment_conditions, true) ?: array();

$filters = array(
'include' => array(
'lists' => $list_ids['include'] ?? array(),
'tags' => $tag_ids['include'] ?? array()
),
'exclude' => array(
'lists' => $list_ids['exclude'] ?? array(),
'tags' => $tag_ids['exclude'] ?? array()
),
'segment_id' => $segment_conditions['segment_id'] ?? null,
'advanced_filter' => $segment_conditions['advanced_filter'] ?? array()
);

wp_send_json_success(array('filters' => $filters));
}

private function glbl_fltr_save_sequence_filters() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$sequence_id = intval($_POST['sequence_id'] ?? 0);
if (!$sequence_id) {
wp_send_json_error(__('Invalid sequence ID', 'ccsp-mailer'));
}

$filters = isset($_POST['filters']) ? json_decode(stripslashes($_POST['filters']), true) : array();

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$list_ids = array(
'include' => $filters['include']['lists'] ?? array(),
'exclude' => $filters['exclude']['lists'] ?? array()
);

$tag_ids = array(
'include' => $filters['include']['tags'] ?? array(),
'exclude' => $filters['exclude']['tags'] ?? array()
);

$segment_conditions = array(
'segment_id' => $filters['segment_id'] ?? null,
'advanced_filter' => $filters['advanced_filter'] ?? array()
);

$result = $wpdb->update(
$wpdb->prefix . 'ccspmailer_campaigns',
array(
'list_ids' => wp_json_encode($list_ids),
'tag_ids' => wp_json_encode($tag_ids),
'segment_conditions' => wp_json_encode($segment_conditions),
'updated_at' => current_time('mysql')
),
array('sequence_id' => $sequence_id),
array('%s', '%s', '%s', '%s'),
array('%d')
);

if ($result !== false) {
wp_send_json_success(__('Sequence filters updated successfully!', 'ccsp-mailer'));
} else {
wp_send_json_error(__('Failed to save filters', 'ccsp-mailer'));
}
}

private function add_subscriber() {

$email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
$first_name = isset($_POST['first_name']) ? sanitize_text_field($_POST['first_name']) : '';
$last_name = isset($_POST['last_name']) ? sanitize_text_field($_POST['last_name']) : '';
$lists = isset($_POST['lists']) && is_array($_POST['lists']) ? array_map('intval', $_POST['lists']) : array();

if (!is_email($email)) {
wp_send_json_error(__('Invalid email address', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();

$existing = $database->get_subscriber_by_email($email);
if ($existing) {
wp_send_json_error(__('Subscriber already exists with this email.', 'ccsp-mailer'));
}

$subscriber_data = array(
'email' => $email,
'first_name' => $first_name,
'last_name' => $last_name,
'status' => 'active',
'subscribed_at' => current_time('mysql'),

'ip_address' => $this->get_request_ip_address(),
'user_agent' => $this->get_request_user_agent(),

'custom_fields' => '',
'referrer' => 'admin_add',
'confirmed_at' => current_time('mysql'),
'subscribe_token'=> bin2hex(random_bytes(100)),
'unsubscribe_token'=> bin2hex(random_bytes(100)),
'manage_preferences_token'=> bin2hex(random_bytes(100))
);

$subscriber_id = $database->add_subscriber($subscriber_data);

if ($subscriber_id) {

foreach ($lists as $list_id) {
$database->add_subscriber_to_list($subscriber_id, $list_id);
}

$database->log_activity($subscriber_id, 'add_subscriber', 'Subscriber added via admin', array(
'lists' => $lists
));

wp_send_json_success(__('Subscriber added successfully', 'ccsp-mailer'));
} else {
wp_send_json_error(__('Failed to add subscriber', 'ccsp-mailer'));
}
}

private function get_subscriber_for_edit() {
$subscriber_id = intval($_POST['subscriber_id']);
if (!$subscriber_id) {
wp_send_json_error(__('Invalid subscriber ID', 'ccsp-mailer'));
}
$db = new CCSP_Mailer_Database();
$wpdb = $db->get_wpdb();
$subscriber = $wpdb->get_row(
$wpdb->prepare("SELECT * FROM {$wpdb->prefix}ccspmailer_subscribers WHERE id = %d", $subscriber_id)
);
if (!$subscriber) {
wp_send_json_error(__('Subscriber not found', 'ccsp-mailer'));
}

$all_lists = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}ccspmailer_lists ORDER BY name ASC");

$assigned = $wpdb->get_col(
$wpdb->prepare("SELECT list_id FROM {$wpdb->prefix}ccspmailer_subscriber_lists WHERE subscriber_id = %d", $subscriber_id)
);

$lists_html = '';
foreach ($all_lists as $list) {
$checked = in_array($list->id, $assigned) ? 'checked' : '';
$lists_html .= '<label style="display:block;margin-bottom:5px;">';
$lists_html .= '<input type="checkbox" name="lists[]" value="' . esc_attr($list->id) . '" ' . $checked . '> ';
$lists_html .= esc_html($list->name);
$lists_html .= '</label>';
}
wp_send_json_success(array(
'subscriber' => $subscriber,
'lists_html' => $lists_html
));
}

private function edit_subscriber() {
$subscriber_id = intval($_POST['subscriber_id']);
if (!$subscriber_id) {
wp_send_json_error(__('Invalid subscriber ID', 'ccsp-mailer'));
}
$email = sanitize_email($_POST['email']);
$first_name = sanitize_text_field($_POST['first_name']);
$last_name = sanitize_text_field($_POST['last_name']);
$status = sanitize_text_field($_POST['status']);
$lists = isset($_POST['lists']) ? array_map('intval', (array)$_POST['lists']) : array();

if (!is_email($email)) {
wp_send_json_error(__('Invalid email address', 'ccsp-mailer'));
}
$db = new CCSP_Mailer_Database();
$wpdb = $db->get_wpdb();

$wpdb->update(
$wpdb->prefix . 'ccspmailer_subscribers',
array(
'email' => $email,
'first_name' => $first_name,
'last_name' => $last_name,
'status' => $status
),
array('id' => $subscriber_id)
);

$wpdb->delete($wpdb->prefix . 'ccspmailer_subscriber_lists', array('subscriber_id' => $subscriber_id));
foreach ($lists as $list_id) {
$wpdb->insert($wpdb->prefix . 'ccspmailer_subscriber_lists', array(
'subscriber_id' => $subscriber_id,
'list_id' => $list_id
));
}
$db->log_activity($subscriber_id, 'edit_subscriber', 'Subscriber edited via admin', array('lists' => $lists));
wp_send_json_success(__('Subscriber updated successfully', 'ccsp-mailer'));
}

private function export_subscribers() {
ccsp_log('Export subscribers function called');
if (!current_user_can('manage_options')) {
wp_die(esc_html__('Unauthorized', 'ccsp-mailer'));
}
$ids = isset($_GET['subscriber_ids']) ? explode(',', sanitize_text_field($_GET['subscriber_ids'])) : array();
$ids = array_map('intval', $ids);
if (empty($ids)) {
wp_die(esc_html__('No subscribers selected.', 'ccsp-mailer'));
}
$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();
$placeholders = implode(',', array_fill(0, count($ids), '%d'));
$subscribers = $wpdb->get_results($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_subscribers WHERE id IN ($placeholders)", $ids
));

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="subscribers_export_' . gmdate('Ymd_His') . '.csv"');
$out = fopen('php://output', 'w');

fputcsv($out, array('Email', 'First Name', 'Last Name', 'Status', 'Subscribed At', 'Lists'));
foreach ($subscribers as $s) {

$list_names = $wpdb->get_col($wpdb->prepare(
"SELECT l.name FROM {$wpdb->prefix}ccspmailer_lists l
INNER JOIN {$wpdb->prefix}ccspmailer_subscriber_lists sl ON l.id = sl.list_id
WHERE sl.subscriber_id = %d", $s->id
));
fputcsv($out, array(
$s->email,
$s->first_name,
$s->last_name,
$s->status,
$s->subscribed_at,
implode(';', $list_names)
));
}
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.
fclose($out);
exit;
}

private function import_subscribers() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}
if (empty($_FILES['import_file']['tmp_name'])) {
wp_send_json_error(__('No file uploaded.', 'ccsp-mailer'));
}
$list_id = intval($_POST['import_list'] ?? 0);
if (!$list_id) {
wp_send_json_error(__('No list selected.', 'ccsp-mailer'));
}
$file = $_FILES['import_file']['tmp_name'];
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming local file for line-by-line parsing.
$handle = fopen($file, 'r');
if (!$handle) {
wp_send_json_error(__('Failed to open file.', 'ccsp-mailer'));
}
$database = new CCSP_Mailer_Database();
$count = 0; $skipped = 0;
$header = fgetcsv($handle);
while (($row = fgetcsv($handle)) !== false) {
$email = sanitize_email($row[0] ?? '');
$first_name = sanitize_text_field($row[1] ?? '');
$last_name = sanitize_text_field($row[2] ?? '');
$status = in_array(strtolower($row[3] ?? ''), array('active','pending','unsubscribed')) ? strtolower($row[3]) : 'active';
if (!is_email($email)) { $skipped++; continue; }

$existing = $database->get_subscriber_by_email($email);
if ($existing) { $skipped++; continue; }
$subscriber_data = array(
'email' => $email,
'first_name' => $first_name,
'last_name' => $last_name,
'status' => $status,
'subscribed_at' => current_time('mysql'),

'ip_address' => $this->get_request_ip_address(),
'user_agent' => $this->get_request_user_agent(),

'custom_fields' => '',
'referrer' => 'admin_import',
'subscribe_token' => bin2hex(random_bytes(100)),
'unsubscribe_token' => bin2hex(random_bytes(100)),
'manage_preferences_token' => bin2hex(random_bytes(100))
);
$subscriber_id = $database->add_subscriber($subscriber_data);
if ($subscriber_id) {
$database->add_subscriber_to_list($subscriber_id, $list_id);
$count++;
} else {
$skipped++;
}
}
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.
fclose($handle);

/* translators: 1: Number of imported subscribers, 2: Number of skipped subscribers. */
wp_send_json_success( sprintf( __( 'Imported %1$d subscribers. Skipped %2$d.', 'ccsp-mailer' ), $count, $skipped ) );

}

private function bulk_delete_subscribers() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}
$ids = isset($_POST['subscriber_ids']) ? (array) $_POST['subscriber_ids'] : array();
$ids = array_map('intval', $ids);
if (empty($ids)) {
wp_send_json_error(__('No subscribers selected.', 'ccsp-mailer'));
}
global $wpdb;
$placeholders = implode(',', array_fill(0, count($ids), '%d'));

$wpdb->query($wpdb->prepare(
"DELETE FROM {$wpdb->prefix}ccspmailer_subscriber_lists WHERE subscriber_id IN ($placeholders)", $ids
));

$wpdb->query($wpdb->prepare(
"DELETE FROM {$wpdb->prefix}ccspmailer_subscribers WHERE id IN ($placeholders)", $ids
));
wp_send_json_success(__('Selected subscribers deleted successfully.', 'ccsp-mailer'));
}

private function export_all_subscribers() {

if (!current_user_can('manage_options')) {
wp_die(esc_html__('Unauthorized', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$subscribers = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}ccspmailer_subscribers ORDER BY subscribed_at DESC");

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="subscribers_all_export_' . gmdate('Ymd_His') . '.csv"');

$out = fopen('php://output', 'w');

fputcsv($out, array(
'Email',
'First Name',
'Last Name',
'Status',
'Subscribed At',
'Confirmed At',
'Unsubscribed At',
'Referrer',
'Custom Fields',
'Preferences'
));

foreach ($subscribers as $s) {

$custom = $s->custom_fields;
$prefs = $s->preferences ?? '';

if ($custom && is_string($custom)) {
$decoded = json_decode($custom, true);
if (json_last_error() === JSON_ERROR_NONE) {
$custom = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
}
if ($prefs && is_string($prefs)) {
$decoded = json_decode($prefs, true);
if (json_last_error() === JSON_ERROR_NONE) {
$prefs = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
}

fputcsv($out, array(
$s->email,
$s->first_name,
$s->last_name,
$s->status,
$s->subscribed_at,
$s->confirmed_at,
$s->unsubscribed_at,
$s->referrer,
$custom,
$prefs
));
}
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.
fclose($out);
exit;
}

private function copy_subscribers_to_list() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$list_id = intval($_POST['list_id'] ?? 0);
$ids = isset($_POST['subscriber_ids']) ? (array) $_POST['subscriber_ids'] : array();
$ids = array_map('intval', $ids);

if ($list_id <= 0 || empty($ids)) {
wp_send_json_error(__('Invalid input', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$added = 0;
foreach ($ids as $sid) {

if ($sid <= 0) continue;

$exists = $wpdb->get_var($wpdb->prepare(
"SELECT id FROM {$wpdb->prefix}ccspmailer_subscriber_lists WHERE subscriber_id = %d AND list_id = %d",
$sid, $list_id
));
if ($exists) continue;
$inserted = $wpdb->insert(
$wpdb->prefix . 'ccspmailer_subscriber_lists',
array(
'subscriber_id' => $sid,
'list_id' => $list_id,
'subscribed_at' => current_time('mysql')
)
);
if ($inserted) $added++;
}

if ($added > 0) {

/* translators: %d: Number of subscribers copied to the list. */
wp_send_json_success( sprintf( _n( '%d subscriber copied to list.', '%d subscribers copied to list.', $added, 'ccsp-mailer' ), $added ) );

} else {
wp_send_json_error(__('No subscribers were copied (they may already belong to the target list).', 'ccsp-mailer'));
}
}

private function get_tags_for_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$tags = $wpdb->get_results(
"SELECT id, name, color FROM {$wpdb->prefix}ccspmailer_tags ORDER BY name ASC"
);

if (!$tags) {
wp_send_json_success(array());
return;
}

$response = array();
foreach ($tags as $tag) {
$response[] = array(
'id' => intval($tag->id),
'name' => $tag->name,
'color' => $tag->color
);
}

wp_send_json_success($response);
}

private function normalize_csv_headers($headers) {
$normalized_map = array();

foreach ($headers as $index => $header) {

$clean = trim($header);

$clean = preg_replace('/^\xEF\xBB\xBF/', '', $clean);

$normalized = strtolower($clean);

$normalized_map[$index] = array(
'original' => $header,
'clean' => $clean,
'normalized' => $normalized,
);
}

return $normalized_map;
}

private function normalize_mapping($mapping) {
$normalized = array();

foreach ($mapping as $csv_header => $db_field) {

$normalized_key = strtolower(trim($csv_header));
$normalized[$normalized_key] = $db_field;
}

return $normalized;
}

private function find_mapped_field($csv_header, $normalized_mapping) {
$normalized_header = strtolower(trim($csv_header));

if (isset($normalized_mapping[$normalized_header])) {
return $normalized_mapping[$normalized_header];
}

foreach ($normalized_mapping as $map_key => $db_field) {

if (similar_text($normalized_header, $map_key) / strlen($map_key) > 0.85) {
return $db_field;
}
}

return null;
}

private function import_subscribers_vue() {

if ( ! current_user_can( 'manage_options' ) ) {
wp_send_json_error( __( 'Unauthorized', 'ccsp-mailer' ) );
}

if ( empty( $_FILES['csv_file']['tmp_name'] ) ) {
wp_send_json_error( __( 'No file uploaded', 'ccsp-mailer' ) );
}

$mapping_json = sanitize_text_field( $_POST['mapping'] ?? '{}' );
$mapping = json_decode(
wp_unslash( $_POST['mapping'] ?? '{}' ),
true
);

$settings_json = sanitize_text_field( $_POST['settings'] ?? '{}' );
$settings = json_decode(
wp_unslash( $_POST['settings'] ?? '{}' ),
true
);

$request_list_ids = isset( $_POST['lists'] ) && is_array( $_POST['lists'] )
? array_map( 'intval', $_POST['lists'] )
: array();

$request_tag_ids = isset( $_POST['tags'] ) && is_array( $_POST['tags'] )
? array_map( 'intval', $_POST['tags'] )
: array();

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$import_results = array(
'imported' => 0,
'duplicates' => 0,
'invalid_rows' => 0,
'empty' => 0,
'details' => array(),
'errors' => array(),
'error_count' => 0,
'stats' => array(
'lists_created' => 0,
'tags_created' => 0,
'automations_fired' => 0,
)
);

$duplicate_handling = sanitize_text_field( $settings['duplicateHandling'] ?? 'skip' );
$update_existing = boolval( $settings['updateExisting'] ?? false );
$new_subscriber_status = sanitize_text_field( $settings['newSubscriberStatus'] ?? 'active' );
$trigger_automation = boolval( $settings['triggerAutomation'] ?? false );
$create_new_lists_tags = boolval( $settings['createNewListsAndTags'] ?? false );

$current_user_id = get_current_user_id();

$file_path = $_FILES['csv_file']['tmp_name'];
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming local file for line-by-line parsing.
$handle = fopen( $file_path, 'r' );

if ( ! $handle ) {
wp_send_json_error( __( 'Failed to open file', 'ccsp-mailer' ) );
}

$csv_headers = fgetcsv( $handle );
if ( ! $csv_headers ) {
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.
fclose( $handle );
wp_send_json_error( __( 'CSV file is empty or cannot be read', 'ccsp-mailer' ) );
}

$csv_header_index = array();
foreach ( $csv_headers as $index => $header ) {

$clean_header = trim( $header );
$clean_header = preg_replace( '/^\xEF\xBB\xBF/', '', $clean_header );
$csv_header_index[ $clean_header ] = $index;
}

;
;

$all_lists = $database->get_lists();
$lists_by_name = array();
foreach ( $all_lists as $list ) {
$lists_by_name[ strtolower( $list->name ) ] = $list->id;
}

$all_tags = $wpdb->get_results( "SELECT id, name FROM {$wpdb->prefix}ccspmailer_tags" );
$tags_by_name = array();
foreach ( $all_tags as $tag ) {
$tags_by_name[ strtolower( $tag->name ) ] = $tag->id;
}

$csv_emails_seen = array();

$final_list_ids = $this->resolve_list_ids_for_import(
$request_list_ids,
$mapping,
$csv_header_index,
$lists_by_name,
$create_new_lists_tags,
$database,
$import_results,
$current_user_id
);

$final_tag_ids = $this->resolve_tag_ids_for_import(
$request_tag_ids,
$mapping,
$csv_header_index,
$tags_by_name,
$create_new_lists_tags,
$database,
$import_results,
$current_user_id
);

$row_number = 2;
$batch_subscribers = array();
$batch_size = 50;

while ( ( $row = fgetcsv( $handle ) ) !== false ) {

$email = '';
if ( isset( $csv_header_index['Email'] ) || isset( $csv_header_index['email'] ) ) {
$email_key = array_key_exists( 'Email', $csv_header_index )
? 'Email'
: 'email';
$email = sanitize_email( trim( $row[ $csv_header_index[ $email_key ] ] ?? '' ) );
} else {

foreach ( $csv_header_index as $header => $idx ) {
if ( stripos( $header, 'email' ) !== false ) {
$email = sanitize_email( trim( $row[ $idx ] ?? '' ) );
break;
}
}
}

if ( empty( $email ) ) {
$import_results['empty']++;
$import_results['details'][] = array(
'row' => $row_number,
'email' => '—',
'status' => 'Empty',
'message' => 'No email address provided'
);
$row_number++;
continue;
}

if ( ! is_email( $email ) ) {
$import_results['invalid_rows']++;
$import_results['details'][] = array(
'row' => $row_number,
'email' => $email,
'status' => 'Invalid',
'message' => 'Invalid email format'
);
$row_number++;
continue;
}

$email_lower = strtolower( $email );

if ( isset( $csv_emails_seen[ $email_lower ] ) ) {
$import_results['duplicates']++;
$import_results['details'][] = array(
'row' => $row_number,
'email' => $email,
'status' => 'Duplicate',
'message' => 'Duplicate in CSV file (row ' . $csv_emails_seen[ $email_lower ] . ')'
);
$row_number++;
continue;
}

$csv_emails_seen[ $email_lower ] = $row_number;

$subscriber_data = $this->extract_subscriber_data_from_row(
$row,
$csv_header_index,
$mapping,
$email,
$new_subscriber_status
);

$existing_subscriber = $database->get_subscriber_by_email( $email );

if ( $existing_subscriber ) {

$duplicate_result = $this->handle_duplicate_subscriber(
$existing_subscriber,
$subscriber_data,
$duplicate_handling,
$update_existing,
$database,
$final_list_ids,
$final_tag_ids,
$trigger_automation
);

if ( $duplicate_result ) {
$import_results['imported']++;
$import_results['details'][] = array(
'row' => $row_number,
'email' => $email,
'status' => 'Imported',
'message' => 'Subscriber updated/assigned to lists and tags'
);
} else {

$import_results['duplicates']++;
$import_results['details'][] = array(
'row' => $row_number,
'email' => $email,
'status' => 'Duplicate',
'message' => 'Skipped (duplicate handling: ' . $duplicate_handling . ')'
);
}
$row_number++;
continue;
}

try {
$subscriber_id = $this->insert_subscriber_with_tokens( $subscriber_data );
if ( $subscriber_id ) {

foreach ( $final_list_ids as $list_id ) {
$database->add_subscriber_to_list( $subscriber_id, $list_id );
}

foreach ( $final_tag_ids as $tag_id ) {
$wpdb->insert(
$wpdb->prefix . 'ccspmailer_subscriber_tags',
array(
'subscriber_id' => $subscriber_id,
'tag_id' => $tag_id,
'tagged_at' => current_time( 'mysql' ),
'source' => 'csv_import',
'created_by' => $current_user_id
),
array( '%d', '%d', '%s', '%s', '%d' )
);
}

$database->log_activity( array(
'subscriber_id' => $subscriber_id,
'action' => 'subscriber_added',
'description' => "Subscriber imported from CSV (row $row_number)",
'metadata' => array(
'import_row' => $row_number,
'source' => 'csv_import'
),
'type' => 'subscriber_action',
'severity' => 'info'
) );

$import_results['imported']++;
$import_results['details'][] = array(
'row' => $row_number,
'email' => $email,
'status' => 'Imported',
'message' => 'Successfully imported'
);
} else {
throw new Exception( 'Failed to insert subscriber' );
}
} catch ( Exception $e ) {
$import_results['invalid_rows']++;
$import_results['details'][] = array(
'row' => $row_number,
'email' => $email,
'status' => 'Invalid',
'message' => 'Error: ' . $e->getMessage()
);

$database->log_activity( array(
'subscriber_id' => null,
'action' => 'subscriber_import_failed',
'description' => "Failed to import subscriber from CSV (row $row_number): " . $e->getMessage(),
'metadata' => array(
'email' => $email,
'import_row' => $row_number,
'error' => $e->getMessage(),
'source' => 'csv_import'
),
'type' => 'admin_action',
'severity' => 'error'
) );
}

$row_number++;
}
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.
fclose( $handle );

if ( count( $import_results['details'] ) > 100 ) {
$import_results['details'] = array_slice( $import_results['details'], 0, 100 );
$import_results['details_truncated'] = true;
}

$total_rows = $import_results['imported']
+ $import_results['duplicates']
+ $import_results['invalid_rows']
+ $import_results['empty'];

$import_results['success_rate'] = $total_rows > 0
? round( ( $import_results['imported'] / $total_rows ) * 100 )
: 0;

$database->log_activity( array(
'subscriber_id' => null,
'action' => 'bulk_import_completed',
'description' => sprintf(
'CSV import completed: %d imported, %d duplicates, %d invalid, %d empty',
$import_results['imported'],
$import_results['duplicates'],
$import_results['invalid_rows'],
$import_results['empty']
),
'metadata' => array(
'imported_count' => $import_results['imported'],
'duplicate_count' => $import_results['duplicates'],
'invalid_count' => $import_results['invalid_rows'],
'empty_count' => $import_results['empty'],
'success_rate' => $import_results['success_rate'],
'duplicate_handling' => $duplicate_handling,
'lists_assigned' => count( $final_list_ids ),
'tags_assigned' => count( $final_tag_ids ),
),
'type' => 'admin_action',
'severity' => 'info'
) );

wp_send_json_success( $import_results );
}

private function extract_subscriber_data_from_row( $row, $csv_header_index, $mapping, $email, $new_subscriber_status ) {

$subscriber_data = array(
'email' => $email,
'first_name' => '',
'last_name' => '',
'phone' => '',
'prefix' => '',
'status' => $new_subscriber_status,
'contact_type' => 'subscriber',
'life_time_value' => 0,
'address_line_1' => '',
'address_line_2' => '',
'city' => '',
'state' => '',
'postal_code' => '',
'country' => '',
'country_code' => '',
'latitude' => null,
'longitude' => null,
'date_of_birth' => null,
'referrer' => 'csv_import',
'timezone' => '',
'avatar_url' => '',

'ip_address' => $this->get_request_ip_address(),
'user_agent' => $this->get_request_user_agent(),

'subscribed_at' => current_time( 'mysql' ),
'confirmed_at' => $new_subscriber_status === 'active' ? current_time( 'mysql' ) : null,
'unsubscribed_at' => null,
'last_activity_at' => null,
'last_activity' => '',
);

$normalized_mapping = $this->normalize_mapping($mapping);

foreach ( $csv_header_index as $original_header => $column_index ) {

$db_field = $this->find_mapped_field($original_header, $normalized_mapping);

if ( ! $db_field ) {
continue;
}

if ( ! array_key_exists( $db_field, $subscriber_data ) ) {
continue;
}

$value = trim( $row[ $column_index ] ?? '' );

if ( empty( $value ) ) {
continue;
}

switch ( $db_field ) {
case 'first_name':
case 'last_name':
case 'prefix':
case 'city':
case 'state':
case 'country':
case 'timezone':
case 'address_line_1':
case 'address_line_2':
case 'postal_code':
case 'country_code':
$subscriber_data[ $db_field ] = sanitize_text_field( $value );
ccsp_log("Set {$db_field} = " . $subscriber_data[ $db_field ], 'debug');
break;

case 'phone':

$subscriber_data[ $db_field ] = preg_replace( '/[^0-9+\-().\s]/', '', $value );
break;

case 'email':
$subscriber_data[ $db_field ] = sanitize_email( $value );
break;

case 'status':
$status = strtolower( $value );
$valid_statuses = array( 'active', 'pending', 'unsubscribed', 'bounced', 'complained', 'subscribed' );
if ( in_array( $status, $valid_statuses, true ) ) {
$subscriber_data[ $db_field ] = $status;
}
break;

case 'contact_type':
$contact_type = strtolower( $value );
$valid_types = array( 'subscriber', 'customer', 'lead', 'manager', 'viewer', 'editor', 'accountant' );
if ( in_array( $contact_type, $valid_types, true ) ) {
$subscriber_data[ $db_field ] = $contact_type;
}
break;

case 'life_time_value':

$ltv = preg_replace( '/[^0-9.]/', '', $value );
$subscriber_data[ $db_field ] = floatval( $ltv );
break;

case 'latitude':
case 'longitude':
$coord = floatval( str_replace( ',', '.', $value ) );
if ( $coord >= -180 && $coord <= 180 ) {
$subscriber_data[ $db_field ] = $coord;
}
break;

case 'date_of_birth':
$timestamp = strtotime( $value );
if ( $timestamp !== false ) {
$subscriber_data[ $db_field ] = gmdate( 'Y-m-d', $timestamp );
}
break;

case 'subscribed_at':
case 'confirmed_at':
case 'unsubscribed_at':
case 'last_activity_at':
$timestamp = strtotime( $value );
if ( $timestamp !== false ) {

if ( strlen( trim( $value ) ) > 10 ) {
$subscriber_data[ $db_field ] = gmdate( 'Y-m-d H:i:s', $timestamp );
} else {
$subscriber_data[ $db_field ] = gmdate( 'Y-m-d', $timestamp );
}
}
break;

case 'last_activity':
$subscriber_data[ $db_field ] = sanitize_text_field( $value );
break;

case 'referrer':
$subscriber_data[ $db_field ] = sanitize_text_field( $value );
break;

case 'avatar_url':
$subscriber_data[ $db_field ] = esc_url_raw( $value );
break;

case 'ip_address':
$subscriber_data[ $db_field ] = sanitize_text_field( $value );
break;

default:
$subscriber_data[ $db_field ] = sanitize_text_field( $value );
}
}

if ( $subscriber_data['status'] !== 'active' && $subscriber_data['status'] !== 'subscribed' ) {
$subscriber_data['confirmed_at'] = null;
}

;

return $subscriber_data;
}

private function handle_duplicate_subscriber(
$existing,
$new_data,
$strategy,
$update_existing,
$database,
$list_ids,
$tag_ids,
$trigger_automation
) {
global $wpdb;

$current_user_id = get_current_user_id();

switch ( $strategy ) {
case 'skip':

return false;
break;

case 'overwrite':

if ( $update_existing ) {

$update_data = array();
foreach ( $new_data as $key => $value ) {
if ( ! in_array( $key, array( 'email', 'subscribed_at' ), true ) && ! empty( $value ) ) {
$update_data[ $key ] = $value;
}
}

if ( ! empty( $update_data ) ) {
$update_data['updated_at'] = current_time( 'mysql' );
$database->update_subscriber( $existing->id, $update_data );
}
}

foreach ( $list_ids as $list_id ) {
$exists = $wpdb->get_var( $wpdb->prepare(
"SELECT id FROM {$wpdb->prefix}ccspmailer_subscriber_lists
WHERE subscriber_id = %d AND list_id = %d",
$existing->id,
$list_id
) );
if ( ! $exists ) {
$database->add_subscriber_to_list( $existing->id, $list_id );
}
}

foreach ( $tag_ids as $tag_id ) {
$exists = $wpdb->get_var( $wpdb->prepare(
"SELECT id FROM {$wpdb->prefix}ccspmailer_subscriber_tags
WHERE subscriber_id = %d AND tag_id = %d",
$existing->id,
$tag_id
) );
if ( ! $exists ) {
$wpdb->insert(
$wpdb->prefix . 'ccspmailer_subscriber_tags',
array(
'subscriber_id' => $existing->id,
'tag_id' => $tag_id,
'tagged_at' => current_time( 'mysql' ),
'source' => 'csv_import',
'created_by' => $current_user_id
),
array( '%d', '%d', '%s', '%s', '%d' )
);
}
}

$database->log_activity( array(
'subscriber_id' => $existing->id,
'action' => 'subscriber_updated',
'description' => 'Subscriber updated via CSV import (overwrite)',
'metadata' => array(
'source' => 'csv_import_overwrite'
),
'type' => 'subscriber_action',
'severity' => 'info'
) );

return true;
break;

case 'keep_both':

$new_email = $this->generate_unique_subscriber_email( $new_data['email'], $database );
$new_data['email'] = $new_email;

$new_subscriber_id = $database->add_subscriber( $new_data );
if ( $new_subscriber_id ) {
foreach ( $list_ids as $list_id ) {
$database->add_subscriber_to_list( $new_subscriber_id, $list_id );
}

foreach ( $tag_ids as $tag_id ) {
$wpdb->insert(
$wpdb->prefix . 'ccspmailer_subscriber_tags',
array(
'subscriber_id' => $new_subscriber_id,
'tag_id' => $tag_id,
'tagged_at' => current_time( 'mysql' ),
'source' => 'csv_import',
'created_by' => $current_user_id
),
array( '%d', '%d', '%s', '%s', '%d' )
);
}

return true;
}
return false;
break;

default:
return false;
}
}

private function generate_unique_subscriber_email( $base_email, $database ) {
$parts = explode( '@', $base_email );
if ( count( $parts ) !== 2 ) {
return $base_email;
}

$local = $parts[0];
$domain = $parts[1];

for ( $i = 1; $i <= 999; $i++ ) {
$new_email = $local . '+' . $i . '@' . $domain;
if ( ! $database->get_subscriber_by_email( $new_email ) ) {
return $new_email;
}
}

return $base_email;
}

private function resolve_list_ids_for_import(
$request_list_ids,
$mapping,
$csv_header_index,
$lists_by_name,
$create_new,
$database,
&$results,
$current_user_id
) {
$final_ids = $request_list_ids;

$lists_column = null;
foreach ( $csv_header_index as $header => $idx ) {
$lower_header = strtolower( $header );
if ( $lower_header === 'lists' || $lower_header === 'list' ) {
$lists_column = $header;
break;
}
}

return $final_ids;
}

private function resolve_tag_ids_for_import(
$request_tag_ids,
$mapping,
$csv_header_index,
$tags_by_name,
$create_new,
$database,
&$results,
$current_user_id
) {
global $wpdb;

$final_ids = $request_tag_ids;

$tags_column = null;
foreach ( $csv_header_index as $header => $idx ) {
$lower_header = strtolower( $header );
if ( $lower_header === 'tags' || $lower_header === 'tag' ) {
$tags_column = $header;
break;
}
}

return $final_ids;
}

private function insert_subscriber_with_tokens($subscriber_data) {
if (empty($subscriber_data['email'])) {
return 0;
}

$status = $subscriber_data['status'] ?? 'pending';

$tokens = $this->generate_subscriber_tokens($status);

if ($tokens !== null) {
foreach ($tokens as $token_key => $token_value) {
$subscriber_data[$token_key] = $token_value;
}
}

if (empty($subscriber_data['unique_id'])) {
$database = new CCSP_Mailer_Database();
$subscriber_data['unique_id'] = $database->generate_unique_id();
}

if (empty($subscriber_data['email'])) {
ccsp_log('Error: insert_subscriber_with_tokens() - missing email', 'error');
return 0;
}

$database = new CCSP_Mailer_Database();
$subscriber_id = $database->add_subscriber($subscriber_data);

if (!$subscriber_id) {
ccsp_log('Error: Failed to insert subscriber with email: ' . $subscriber_data['email'], 'error');
}

return $subscriber_id;
}

private function get_subscribers_subs_maintbl() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$page = max(1, intval($_POST['page'] ?? 1));
$per_page = max(10, intval($_POST['per_page'] ?? 20));
$search = sanitize_text_field($_POST['search'] ?? '');
$filter_status = sanitize_text_field($_POST['filter_status'] ?? '');
$filter_contact_type = sanitize_text_field($_POST['filter_contact_type'] ?? '');
$filter_list = intval($_POST['filter_list'] ?? 0);
$filter_tag = intval($_POST['filter_tag'] ?? 0);

$filter_date_start = sanitize_text_field($_POST['filter_date_start'] ?? '');
$filter_date_end = sanitize_text_field($_POST['filter_date_end'] ?? '');

$filter_country = sanitize_text_field($_POST['filter_country'] ?? '');

$filter_language = sanitize_text_field($_POST['filter_language'] ?? '');

$filter_engagement_level = sanitize_text_field($_POST['filter_engagement_level'] ?? '');

$filter_company = intval($_POST['filter_company'] ?? 0);

$offset = ($page - 1) * $per_page;

$where_clauses = array('1=1');
$params = array();

if (!empty($filter_date_start) && !empty($filter_date_end)) {
$where_clauses[] = "DATE(s.subscribed_at) BETWEEN %s AND %s";
$params[] = $filter_date_start;
$params[] = $filter_date_end;
}

if (!empty($search)) {
$where_clauses[] = "(s.email LIKE %s OR s.first_name LIKE %s OR s.last_name LIKE %s OR s.phone LIKE %s OR s.city LIKE %s OR s.country LIKE %s)";
$search_param = '%' . $wpdb->esc_like($search) . '%';
$params[] = $search_param;
$params[] = $search_param;
$params[] = $search_param;
$params[] = $search_param;
$params[] = $search_param;
$params[] = $search_param;
}

if (!empty($filter_status)) {
$where_clauses[] = "s.status = %s";
$params[] = $filter_status;
}

if (!empty($filter_contact_type)) {
$where_clauses[] = "s.contact_type = %s";
$params[] = $filter_contact_type;
}

if ($filter_list > 0) {
$where_clauses[] = "s.id IN (SELECT subscriber_id FROM {$wpdb->prefix}ccspmailer_subscriber_lists WHERE list_id = %d)";
$params[] = $filter_list;
}

if ($filter_tag > 0) {
$where_clauses[] = "s.id IN (SELECT subscriber_id FROM {$wpdb->prefix}ccspmailer_subscriber_tags WHERE tag_id = %d)";
$params[] = $filter_tag;
}

if (!empty($filter_country)) {
$where_clauses[] = "s.country_code = %s";
$params[] = $filter_country;
}

if (!empty($filter_language)) {
$where_clauses[] = "s.language_code = %s";
$params[] = $filter_language;
}

if (!empty($filter_engagement_level)) {
$engagement_ranges = array(
'champion' => array(90, 100),
'highly_engaged' => array(70, 89),
'active' => array(50, 69),
'warm' => array(30, 49),
'at_risk' => array(10, 29),
'dormant' => array(0, 9)
);
if (isset($engagement_ranges[$filter_engagement_level])) {
$range = $engagement_ranges[$filter_engagement_level];
$where_clauses[] = "s.engagement_score BETWEEN %d AND %d";
$params[] = $range[0];
$params[] = $range[1];
}
}

if ($filter_company > 0) {
$where_clauses[] = "(s.company_ids IS NOT NULL AND s.company_ids != '' AND (s.company_ids LIKE %s OR s.company_ids = %s))";
$params[] = '%"' . $filter_company . '"%';
$params[] = '[' . $filter_company . ']';
}

$where = implode(' AND ', $where_clauses);

$count_sql = "SELECT COUNT(DISTINCT s.id) FROM {$wpdb->prefix}ccspmailer_subscribers s WHERE $where";

if (!empty($params)) {
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$total_count = intval($wpdb->get_var($wpdb->prepare($count_sql, ...$params)));
} else {
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$total_count = intval($wpdb->get_var($count_sql));
}

$subscribers_sql = "
SELECT DISTINCT
s.id, s.email, s.prefix, s.first_name, s.last_name, s.country, s.country_code, s.city, s.state, s.postal_code,
s.address_line_1, s.address_line_2, s.phone, s.status, s.contact_type, s.language, s.language_code, s.timezone,
s.engagement_score, s.max_engagement_score, s.company_ids, s.position_in_company, s.date_of_birth,
s.life_time_value, s.total_points, s.avatar_url, s.subscribed_at, s.confirmed_at, s.unsubscribed_at,
s.last_activity_at, s.last_activity, s.ip_address, s.referrer,
SUBSTRING_INDEX(SUBSTRING_INDEX(um.meta_value, ':\"', -1), '\";', 1) AS wp_role,
GROUP_CONCAT(DISTINCT CONCAT(l.id, ':', l.name) SEPARATOR '|') as list_data,
GROUP_CONCAT(DISTINCT CONCAT(t.id, ':', t.name, ':', COALESCE(t.color, '')) SEPARATOR '||') as tag_data,
ats.country_code as analytics_country_code,
ats.country_name as analytics_country_name,
ats.city_name as analytics_city,
ats.region_name as analytics_region_name,
n_latest.note_excerpt as latest_note_excerpt,
n_latest.note_type as latest_note_type,
n_latest.note_title as latest_note_title,
n_latest.created_at as latest_note_created_at,
n_latest.note_count as total_notes_count
FROM {$wpdb->prefix}ccspmailer_subscribers s
LEFT JOIN {$wpdb->users} u ON s.email = u.user_email
LEFT JOIN {$wpdb->usermeta} um ON u.ID = um.user_id AND um.meta_key = '{$wpdb->prefix}capabilities'
LEFT JOIN {$wpdb->prefix}ccspmailer_subscriber_lists sl ON s.id = sl.subscriber_id
LEFT JOIN {$wpdb->prefix}ccspmailer_lists l ON sl.list_id = l.id
LEFT JOIN {$wpdb->prefix}ccspmailer_subscriber_tags st ON s.id = st.subscriber_id
LEFT JOIN {$wpdb->prefix}ccspmailer_tags t ON st.tag_id = t.id

LEFT JOIN (
SELECT a1.*
FROM {$wpdb->prefix}ccspmailer_analytics a1
INNER JOIN (
SELECT subscriber_id, MAX(id) AS max_id
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE event_type IN ('clicked', 'opened')
GROUP BY subscriber_id
) a2
ON a1.id = a2.max_id
WHERE a1.event_type IN ('opened', 'clicked')
) ats ON s.id = ats.subscriber_id

LEFT JOIN (
SELECT
n1.entity_id AS subscriber_id,
n1.note_excerpt,
n1.note_type,
n1.note_title,
n1.created_at,
cnt_tbl.note_count
FROM {$wpdb->prefix}ccspmailer_notes n1
INNER JOIN (
SELECT entity_id, MAX(id) AS max_id, COUNT(*) AS note_count
FROM {$wpdb->prefix}ccspmailer_notes
WHERE entity_type = 'subscriber'
AND deleted = 0
GROUP BY entity_id
) cnt_tbl ON n1.entity_id = cnt_tbl.entity_id
WHERE n1.id = cnt_tbl.max_id
AND n1.entity_type = 'subscriber'
) n_latest ON s.id = n_latest.subscriber_id

WHERE $where
GROUP BY s.id
ORDER BY s.subscribed_at DESC
LIMIT %d OFFSET %d
";

$final_params = $params;
$final_params[] = $per_page;
$final_params[] = $offset;

if (!empty($params)) {
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$subscribers = $wpdb->get_results($wpdb->prepare($subscribers_sql, ...$final_params));
} else {
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$subscribers = $wpdb->get_results($wpdb->prepare($subscribers_sql, $per_page, $offset));
}

if (!$subscribers) {
wp_send_json_success(array(
'subscribers' => array(),
'total' => 0,
'page' => $page,
'per_page' => $per_page,
'total_pages' => 0
));
return;
}

$needed_company_ids = array();
foreach ($subscribers as $sub) {
if (!empty($sub->company_ids)) {
$decoded = json_decode($sub->company_ids, true);
if (is_array($decoded)) {
foreach ($decoded as $cid) {
$cid = intval($cid);
if ($cid > 0) $needed_company_ids[$cid] = $cid;
}
}
}
}

$company_map = array();
if (!empty($needed_company_ids)) {
$ids_str = implode(',', array_map('intval', $needed_company_ids));

$companies = $wpdb->get_results(
"SELECT id, company_name, logo_url, industry, company_size, website, city, country
FROM {$wpdb->prefix}ccspmailer_companies
WHERE id IN ($ids_str)"
);
foreach ($companies as $comp) {
$company_map[$comp->id] = array(
'id' => intval($comp->id),
'name' => $comp->company_name,
'logo_url' => $comp->logo_url,
'industry' => $comp->industry,
'company_size' => $comp->company_size,
'website' => $comp->website,
'city' => $comp->city,
'country' => $comp->country
);
}
}

$response = array();
foreach ($subscribers as $sub) {
$lists = array();
if (!empty($sub->list_data)) {
$list_pairs = explode('|', $sub->list_data);
foreach ($list_pairs as $pair) {
if (!empty($pair)) {
$parts = explode(':', $pair);
if (count($parts) === 2) {
$lists[] = array(
'id' => intval($parts[0]),
'name' => $parts[1]
);
}
}
}
}

$tags = array();
if (!empty($sub->tag_data)) {
$tag_pairs = explode('||', $sub->tag_data);
foreach ($tag_pairs as $pair) {
if (!empty($pair)) {
$parts = explode(':', $pair);
if (count($parts) >= 2) {
$tags[] = array(
'id' => intval($parts[0]),
'name' => $parts[1],
'color' => isset($parts[2]) ? $parts[2] : '#e0e7ff'
);
}
}
}
}

$companies_list = array();
if (!empty($sub->company_ids)) {
$decoded = json_decode($sub->company_ids, true);
if (is_array($decoded)) {
$shown = 0;
foreach ($decoded as $cid) {
$cid = intval($cid);
if (isset($company_map[$cid])) {
$companies_list[] = $company_map[$cid];
$shown++;
if ($shown >= 3) break;
}
}
}
}

$latest_note = null;
if (!empty($sub->latest_note_excerpt)) {
$excerpt = trim($sub->latest_note_excerpt);

if (strlen($excerpt) > 200) {
$excerpt = substr($excerpt, 0, 200) . '...';
}
$latest_note = array(
'excerpt' => $excerpt,
'title' => !empty($sub->latest_note_title) ? mb_substr($sub->latest_note_title, 0, 80) : '',
'type' => $sub->latest_note_type ?: 'general',
'created_at' => $sub->latest_note_created_at,
'total_count' => intval($sub->total_notes_count)
);
}

$response[] = array(
'id' => intval($sub->id),
'email' => $sub->email,
'wp_user_role' => $sub->wp_role,
'prefix' => $sub->prefix,
'first_name' => $sub->first_name,
'last_name' => $sub->last_name,
'country' => $sub->country,
'country_code' => $sub->country_code,
'city' => $sub->city,
'state' => $sub->state,
'postal_code' => $sub->postal_code,
'address_line_1' => $sub->address_line_1,
'address_line_2' => $sub->address_line_2,
'language' => $sub->language,
'language_code' => $sub->language_code,
'timezone' => $sub->timezone,
'engagement_score' => intval($sub->engagement_score),
'max_engagement_score' => intval($sub->max_engagement_score),
'position_in_company' => $sub->position_in_company,
'companies' => $companies_list,
'date_of_birth' => $sub->date_of_birth,
'analytics_country_code' => $sub->analytics_country_code,
'analytics_country_name' => $sub->analytics_country_name,
'analytics_city' => $sub->analytics_city,
'analytics_region_name' => $sub->analytics_region_name,
'latest_note' => $latest_note,
'phone' => $sub->phone,
'status' => $sub->status,
'contact_type' => $sub->contact_type,
'life_time_value' => floatval($sub->life_time_value),
'total_points' => intval($sub->total_points),
'avatar_url' => $sub->avatar_url,
'subscribed_at' => $sub->subscribed_at,
'confirmed_at' => $sub->confirmed_at,
'unsubscribed_at' => $sub->unsubscribed_at,
'last_activity_at' => $sub->last_activity_at,
'last_activity' => $sub->last_activity,
'ip_address' => $sub->ip_address,
'referrer' => $sub->referrer,
'lists' => $lists,
'tags' => $tags,
'list_ids' => implode(',', array_map(function($l) { return $l['id']; }, $lists)),
'tag_ids' => implode(',', array_map(function($t) { return $t['id']; }, $tags))
);
}

$total_pages = ceil($total_count / $per_page);

wp_send_json_success(array(
'subscribers' => $response,
'total' => $total_count,
'page' => $page,
'per_page' => $per_page,
'total_pages' => $total_pages
));
}

private function get_subscribers_stats_subs_maintbl() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$total_subscribers = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_subscribers"
));

$active_subscribers = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_subscribers WHERE status = 'active'"
));

$pending_confirmation = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_subscribers WHERE status = 'pending'"
));

$unsubscribed = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_subscribers WHERE status = 'unsubscribed'"
));

$bounced = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_subscribers WHERE status = 'bounced'"
));

$complained = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_subscribers WHERE status = 'complained'"
));

$countries_count = intval($wpdb->get_var(
"SELECT COUNT(DISTINCT country_code) FROM {$wpdb->prefix}ccspmailer_subscribers WHERE country_code IS NOT NULL AND country_code != ''"
));

$avg_engagement = floatval($wpdb->get_var(
"SELECT COALESCE(AVG(engagement_score), 0) FROM {$wpdb->prefix}ccspmailer_subscribers"
));

wp_send_json_success(array(
'total_subscribers' => $total_subscribers,
'active_subscribers' => $active_subscribers,
'pending_confirmation' => $pending_confirmation,
'unsubscribed' => $unsubscribed,
'bounced' => $bounced,
'complained' => $complained,
'countries_count' => $countries_count,
'avg_engagement' => round($avg_engagement, 1)
));
}

private function get_subscriber_filter_options_subs_maintbl() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$countries = $wpdb->get_results(
"SELECT DISTINCT s.country_code, s.country
FROM {$wpdb->prefix}ccspmailer_subscribers s
WHERE s.country_code IS NOT NULL AND s.country_code != ''
ORDER BY s.country ASC"
);

$country_options = array();
foreach ($countries as $c) {
$country_options[] = array(
'code' => $c->country_code,
'name' => $c->country ?: $c->country_code
);
}

$languages = $wpdb->get_results(
"SELECT DISTINCT s.language_code, s.language
FROM {$wpdb->prefix}ccspmailer_subscribers s
WHERE s.language_code IS NOT NULL AND s.language_code != ''
ORDER BY s.language ASC"
);

$language_options = array();
foreach ($languages as $l) {
$language_options[] = array(
'code' => $l->language_code,
'name' => $l->language ?: $l->language_code
);
}

$companies = $wpdb->get_results(
"SELECT c.id, c.company_name
FROM {$wpdb->prefix}ccspmailer_companies c
WHERE c.id IN (
SELECT DISTINCT CAST(JSON_EXTRACT(s.company_ids, '$[0]') AS UNSIGNED)
FROM {$wpdb->prefix}ccspmailer_subscribers s
WHERE s.company_ids IS NOT NULL AND s.company_ids != ''
)
ORDER BY c.company_name ASC
LIMIT 500"
);

$company_options = array();
foreach ($companies as $comp) {
$company_options[] = array(
'id' => intval($comp->id),
'name' => $comp->company_name
);
}

$engagement_levels = array(
array('value' => 'champion', 'label' => 'Champion (90-100)'),
array('value' => 'highly_engaged', 'label' => 'Highly Engaged (70-89)'),
array('value' => 'active', 'label' => 'Active (50-69)'),
array('value' => 'warm', 'label' => 'Warm (30-49)'),
array('value' => 'at_risk', 'label' => 'At Risk (10-29)'),
array('value' => 'dormant', 'label' => 'Dormant (0-9)')
);

wp_send_json_success(array(
'countries' => $country_options,
'languages' => $language_options,
'companies' => $company_options,
'engagement_levels' => $engagement_levels
));
}

private function add_subscriber_vue() {

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$email = sanitize_email($_POST['email'] ?? '');
$prefix = sanitize_text_field($_POST['prefix'] ?? '');
$first_name = sanitize_text_field($_POST['first_name'] ?? '');
$last_name = sanitize_text_field($_POST['last_name'] ?? '');
$phone = sanitize_text_field($_POST['phone'] ?? '');
$status = sanitize_text_field($_POST['status'] ?? 'active');
$contact_type = sanitize_text_field($_POST['contact_type'] ?? 'subscriber');
$life_time_value = floatval($_POST['life_time_value'] ?? 0);

$country = sanitize_text_field($_POST['country'] ?? '');
$country_code = sanitize_text_field($_POST['country_code'] ?? '');
$city = sanitize_text_field($_POST['city'] ?? '');
$state = sanitize_text_field($_POST['state'] ?? '');
$postal_code = sanitize_text_field($_POST['postal_code'] ?? '');
$language = sanitize_text_field($_POST['language'] ?? '');
$language_code = sanitize_text_field($_POST['language_code'] ?? '');
$timezone = sanitize_text_field($_POST['timezone'] ?? '');

$lists = isset($_POST['lists']) && is_array($_POST['lists'])
? array_map('intval', $_POST['lists'])
: array();

$tags = isset($_POST['tags']) && is_array($_POST['tags'])
? array_map('intval', $_POST['tags'])
: array();

if (!is_email($email)) {
wp_send_json_error(__('Invalid email address', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();

$existing = $database->get_subscriber_by_email($email);

if ($existing) {
wp_send_json_error(__('Subscriber already exists with this email', 'ccsp-mailer'));
}

$subscriber_data = array(
'email' => $email,
'prefix' => $prefix,
'first_name' => $first_name,
'last_name' => $last_name,
'phone' => $phone,
'status' => $status,
'contact_type' => $contact_type,
'life_time_value' => $life_time_value,
'country' => $country,
'country_code' => $country_code,
'city' => $city,
'state' => $state,
'postal_code' => $postal_code,
'language' => $language,
'language_code' => $language_code,
'timezone' => $timezone,
'subscribed_at' => current_time('mysql'),
'confirmed_at' => ($status === 'active') ? current_time('mysql') : null,

'ip_address' => $this->get_request_ip_address(),
'user_agent' => $this->get_request_user_agent(),

);

$subscriber_id = $database->add_subscriber($subscriber_data);

if ($subscriber_id) {

do_action(
'ccspmailer_automation_subscriber_created',
intval($subscriber_id),
$subscriber_data
);

do_action(
'ccspmailer_automation_subscriber_updated',
intval($subscriber_id),
$subscriber_data
);

foreach ($lists as $list_id) {
$database->add_subscriber_to_list($subscriber_id, $list_id);
do_action(
'ccspmailer_automation_subscriber_added_to_list',
intval($subscriber_id),
intval($list_id)
);
}

$wpdb = $database->get_wpdb();

foreach ($tags as $tag_id) {
$wpdb->insert(
$wpdb->prefix . 'ccspmailer_subscriber_tags',
array(
'subscriber_id' => $subscriber_id,
'tag_id' => $tag_id
)
);
do_action(
'ccspmailer_automation_tag_added',
intval($subscriber_id),
intval($tag_id)
);
}

$database->log_activity(
$subscriber_id,
null,
'Admin',
'add_subscriber',
'Subscriber added via admin',
array(
'lists' => $lists,
'tags' => $tags
),
'subscriber_action',
'info'
);

wp_send_json_success(__('Subscriber added successfully', 'ccsp-mailer'));

} else {

wp_send_json_error(__('Failed to add subscriber', 'ccsp-mailer'));
}
}

private function edit_subscriber_vue() {

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$subscriber_id = intval($_POST['subscriber_id'] ?? 0);

if (!$subscriber_id) {
wp_send_json_error(__('Invalid subscriber ID', 'ccsp-mailer'));
}

$email = sanitize_email($_POST['email'] ?? '');
$prefix = sanitize_text_field($_POST['prefix'] ?? '');
$first_name = sanitize_text_field($_POST['first_name'] ?? '');
$last_name = sanitize_text_field($_POST['last_name'] ?? '');
$phone = sanitize_text_field($_POST['phone'] ?? '');
$status = sanitize_text_field($_POST['status'] ?? 'active');
$contact_type = sanitize_text_field($_POST['contact_type'] ?? 'subscriber');
$life_time_value = floatval($_POST['life_time_value'] ?? 0);

$country = sanitize_text_field($_POST['country'] ?? '');
$country_code = sanitize_text_field($_POST['country_code'] ?? '');
$city = sanitize_text_field($_POST['city'] ?? '');
$state = sanitize_text_field($_POST['state'] ?? '');
$postal_code = sanitize_text_field($_POST['postal_code'] ?? '');
$language = sanitize_text_field($_POST['language'] ?? '');
$language_code = sanitize_text_field($_POST['language_code'] ?? '');
$timezone = sanitize_text_field($_POST['timezone'] ?? '');

$lists = isset($_POST['lists']) && is_array($_POST['lists'])
? array_map('intval', $_POST['lists'])
: array();

$tags = isset($_POST['tags']) && is_array($_POST['tags'])
? array_map('intval', $_POST['tags'])
: array();

if (!is_email($email)) {
wp_send_json_error(__('Invalid email address', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$existing_subscriber = $wpdb->get_row(
$wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_subscribers WHERE id = %d",
$subscriber_id
),
ARRAY_A
);

if (!$existing_subscriber) {
wp_send_json_error(__('Subscriber not found', 'ccsp-mailer'));
}

$old_lists = $wpdb->get_col(
$wpdb->prepare(
"SELECT list_id
FROM {$wpdb->prefix}ccspmailer_subscriber_lists
WHERE subscriber_id = %d",
$subscriber_id
)
);

$old_lists = array_map('intval', $old_lists);

$old_tags = $wpdb->get_col(
$wpdb->prepare(
"SELECT tag_id
FROM {$wpdb->prefix}ccspmailer_subscriber_tags
WHERE subscriber_id = %d",
$subscriber_id
)
);

$old_tags = array_map('intval', $old_tags);

$old_status = sanitize_text_field($existing_subscriber['status']);

$data = array(
'email' => $email,
'prefix' => $prefix,
'first_name' => $first_name,
'last_name' => $last_name,
'phone' => $phone,
'status' => $status,
'contact_type' => $contact_type,
'life_time_value' => $life_time_value,
'country' => $country,
'country_code' => $country_code,
'city' => $city,
'state' => $state,
'postal_code' => $postal_code,
'language' => $language,
'language_code' => $language_code,
'timezone' => $timezone
);

if ($old_status !== $status && $status === 'unsubscribed') {
$data['unsubscribed_at'] = current_time('mysql');
}

$result = $wpdb->update(
$wpdb->prefix . 'ccspmailer_subscribers',
$data,
array('id' => $subscriber_id)
);

if ($result !== false) {

CCSP_Event_Manager::get_instance()->trigger_subscriber_updated(
$subscriber_id,
$data
);

if ($old_status !== $status) {
CCSP_Event_Manager::get_instance()->trigger_subscriber_status_changed(
$subscriber_id,
$old_status,
$status
);
}

$wpdb->delete(
$wpdb->prefix . 'ccspmailer_subscriber_lists',
array(
'subscriber_id' => $subscriber_id
)
);

foreach ($lists as $list_id) {
$database->add_subscriber_to_list($subscriber_id, $list_id);
}

$added_lists = array_diff($lists, $old_lists);
foreach ($added_lists as $list_id) {
CCSP_Event_Manager::get_instance()->trigger_subscriber_added_to_list(
$subscriber_id,
$list_id
);
}

$removed_lists = array_diff($old_lists, $lists);
foreach ($removed_lists as $list_id) {
CCSP_Event_Manager::get_instance()->trigger_subscriber_removed_from_list(
$subscriber_id,
$list_id
);
}

$wpdb->delete(
$wpdb->prefix . 'ccspmailer_subscriber_tags',
array(
'subscriber_id' => $subscriber_id
)
);

foreach ($tags as $tag_id) {
$wpdb->insert(
$wpdb->prefix . 'ccspmailer_subscriber_tags',
array(
'subscriber_id' => $subscriber_id,
'tag_id' => $tag_id
)
);
}

$added_tags = array_diff($tags, $old_tags);
foreach ($added_tags as $tag_id) {
CCSP_Event_Manager::get_instance()->trigger_tag_added(
$subscriber_id,
$tag_id
);
}

$removed_tags = array_diff($old_tags, $tags);
foreach ($removed_tags as $tag_id) {
CCSP_Event_Manager::get_instance()->trigger_tag_removed(
$subscriber_id,
$tag_id
);
}

$database->log_activity(array(
'subscriber_id' => $subscriber_id,
'campaign_id' => null,
'actor' => wp_get_current_user()->display_name,
'action' => 'edit_subscriber',
'description' => 'Subscriber edited via admin',
'metadata' => array(
'lists' => $lists,
'tags' => $tags
),
'type' => 'system_event',
'severity' => 'info',
));

wp_send_json_success(__('Subscriber updated successfully', 'ccsp-mailer'));

} else {

wp_send_json_error(__('Failed to update subscriber', 'ccsp-mailer'));
}
}

private function get_subscribers_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$page = max(1, intval($_POST['page'] ?? 1));
$per_page = max(10, intval($_POST['per_page'] ?? 20));
$search = sanitize_text_field($_POST['search'] ?? '');
$filter_status = sanitize_text_field($_POST['filter_status'] ?? '');
$filter_contact_type = sanitize_text_field($_POST['filter_contact_type'] ?? '');
$filter_list = intval($_POST['filter_list'] ?? 0);
$filter_tag = intval($_POST['filter_tag'] ?? 0);

$filter_date_start = sanitize_text_field($_POST['filter_date_start'] ?? '');
$filter_date_end = sanitize_text_field($_POST['filter_date_end'] ?? '');

if (!empty($filter_date_start) && !empty($filter_date_end)) {
$where_clauses[] = "DATE(s.subscribed_at) BETWEEN %s AND %s";
$params[] = $filter_date_start;
$params[] = $filter_date_end;
}

$offset = ($page - 1) * $per_page;

$where_clauses = array('1=1');
$params = array();

if (!empty($search)) {
$where_clauses[] = "(s.email LIKE %s OR s.first_name LIKE %s OR s.last_name LIKE %s OR s.phone LIKE %s)";
$search_param = '%' . $wpdb->esc_like($search) . '%';
$params[] = $search_param;
$params[] = $search_param;
$params[] = $search_param;
$params[] = $search_param;
}

if (!empty($filter_status)) {
$where_clauses[] = "s.status = %s";
$params[] = $filter_status;
}

if (!empty($filter_contact_type)) {
$where_clauses[] = "s.contact_type = %s";
$params[] = $filter_contact_type;
}

if ($filter_list > 0) {
$where_clauses[] = "s.id IN (SELECT subscriber_id FROM {$wpdb->prefix}ccspmailer_subscriber_lists WHERE list_id = %d)";
$params[] = $filter_list;
}

if ($filter_tag > 0) {
$where_clauses[] = "s.id IN (SELECT subscriber_id FROM {$wpdb->prefix}ccspmailer_subscriber_tags WHERE tag_id = %d)";
$params[] = $filter_tag;
}

$where = implode(' AND ', $where_clauses);

$count_sql = "SELECT COUNT(DISTINCT s.id) FROM {$wpdb->prefix}ccspmailer_subscribers s WHERE $where";

if (!empty($params)) {
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$total_count = intval($wpdb->get_var($wpdb->prepare($count_sql, ...$params)));
} else {
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$total_count = intval($wpdb->get_var($count_sql));
}

$subscribers_sql = "
SELECT DISTINCT
s.id, s.email,s.prefix, s.first_name, s.last_name, s.country, s.city, s.phone, s.status, s.contact_type,
s.life_time_value,s.total_points,s.avatar_url, s.subscribed_at, s.confirmed_at, s.last_activity_at, s.last_activity,
s.ip_address, s.referrer,
SUBSTRING_INDEX(SUBSTRING_INDEX(um.meta_value, ':\"', -1), '\";', 1) AS wp_role,
GROUP_CONCAT(DISTINCT CONCAT(l.id, ':', l.name) SEPARATOR '|') as list_data,
GROUP_CONCAT(DISTINCT CONCAT(t.id, ':', t.name, ':', COALESCE(t.color, '')) SEPARATOR '||') as tag_data,
ats.country_code as analytics_country_code,
ats.country_name as analytics_country_name,
ats.city_name as analytics_city,
ats.region_name as analytics_region_name
FROM {$wpdb->prefix}ccspmailer_subscribers s
LEFT JOIN {$wpdb->users} u ON s.email = u.user_email
LEFT JOIN {$wpdb->usermeta} um ON u.ID = um.user_id AND um.meta_key = '{$wpdb->prefix}capabilities'
LEFT JOIN {$wpdb->prefix}ccspmailer_subscriber_lists sl ON s.id = sl.subscriber_id
LEFT JOIN {$wpdb->prefix}ccspmailer_lists l ON sl.list_id = l.id
LEFT JOIN {$wpdb->prefix}ccspmailer_subscriber_tags st ON s.id = st.subscriber_id
LEFT JOIN {$wpdb->prefix}ccspmailer_tags t ON st.tag_id = t.id

LEFT JOIN (
SELECT a1.*
FROM {$wpdb->prefix}ccspmailer_analytics a1
INNER JOIN (
SELECT subscriber_id, MAX(id) AS max_id
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE event_type IN ('clicked', 'opened')
GROUP BY subscriber_id
) a2
ON a1.id = a2.max_id
WHERE a1.event_type IN ('opened', 'clicked')
) ats ON s.id = ats.subscriber_id

WHERE $where
GROUP BY s.id
ORDER BY s.subscribed_at DESC
LIMIT %d OFFSET %d
";

$final_params = $params;
$final_params[] = $per_page;
$final_params[] = $offset;

if (!empty($params)) {
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$subscribers = $wpdb->get_results($wpdb->prepare($subscribers_sql, ...$final_params));
} else {
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$subscribers = $wpdb->get_results($wpdb->prepare($subscribers_sql, $per_page, $offset));
}

if (!$subscribers) {
wp_send_json_success(array(
'subscribers' => array(),
'total' => 0,
'page' => $page,
'per_page' => $per_page,
'total_pages' => 0
));
return;
}

$response = array();
foreach ($subscribers as $sub) {
$lists = array();
if (!empty($sub->list_data)) {
$list_pairs = explode('|', $sub->list_data);
foreach ($list_pairs as $pair) {
if (!empty($pair)) {
$parts = explode(':', $pair);
if (count($parts) === 2) {
$lists[] = array(
'id' => intval($parts[0]),
'name' => $parts[1]
);
}
}
}
}

$tags = array();
if (!empty($sub->tag_data)) {
$tag_pairs = explode('||', $sub->tag_data);
foreach ($tag_pairs as $pair) {
if (!empty($pair)) {
$parts = explode(':', $pair);
if (count($parts) >= 2) {
$tags[] = array(
'id' => intval($parts[0]),
'name' => $parts[1],
'color' => isset($parts[2]) ? $parts[2] : '#e0e7ff'
);
}
}
}
}

$response[] = array(
'id' => intval($sub->id),
'email' => $sub->email,
'wp_user_role' => $sub->wp_role,
'prefix' => $sub->prefix,
'first_name' => $sub->first_name,
'last_name' => $sub->last_name,
'country' => $sub->country,
'city' => $sub->city,
'analytics_country_code' => $sub->analytics_country_code,
'analytics_country_name' => $sub->analytics_country_name,
'analytics_city' => $sub->analytics_city,
'analytics_region_name' => $sub->analytics_region_name,
'phone' => $sub->phone,
'status' => $sub->status,
'contact_type' => $sub->contact_type,
'life_time_value' => floatval($sub->life_time_value),
'total_points' => intval($sub->total_points),
'avatar_url' => $sub->avatar_url,
'subscribed_at' => $sub->subscribed_at,
'confirmed_at' => $sub->confirmed_at,
'last_activity_at' => $sub->last_activity_at,
'last_activity' => $sub->last_activity,
'ip_address' => $sub->ip_address,
'referrer' => $sub->referrer,
'lists' => $lists,
'tags' => $tags,
'list_ids' => implode(',', array_map(function($l) { return $l['id']; }, $lists)),
'tag_ids' => implode(',', array_map(function($t) { return $t['id']; }, $tags))
);
}

$total_pages = ceil($total_count / $per_page);

wp_send_json_success(array(
'subscribers' => $response,
'total' => $total_count,
'page' => $page,
'per_page' => $per_page,
'total_pages' => $total_pages
));
}

private function get_subscriber_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$subscriber_id = intval($_POST['subscriber_id'] ?? 0);
if (!$subscriber_id) {
wp_send_json_error(__('Invalid subscriber ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$subscriber = $wpdb->get_row(
$wpdb->prepare(
"SELECT s.*,
u.ID AS wp_user_id,
SUBSTRING_INDEX(SUBSTRING_INDEX(um.meta_value, ':\"', -1), '\";', 1) AS wp_role,
GROUP_CONCAT(l.id, ':', l.name SEPARATOR '|') as list_data,
GROUP_CONCAT(t.id, ':', t.name, ':', COALESCE(t.color, '') SEPARATOR '||') as tag_data
FROM {$wpdb->prefix}ccspmailer_subscribers s
LEFT JOIN {$wpdb->users} u ON s.email = u.user_email
LEFT JOIN {$wpdb->usermeta} um ON u.ID = um.user_id AND um.meta_key = '{$wpdb->prefix}capabilities'
LEFT JOIN {$wpdb->prefix}ccspmailer_subscriber_lists sl ON s.id = sl.subscriber_id
LEFT JOIN {$wpdb->prefix}ccspmailer_lists l ON sl.list_id = l.id
LEFT JOIN {$wpdb->prefix}ccspmailer_subscriber_tags st ON s.id = st.subscriber_id
LEFT JOIN {$wpdb->prefix}ccspmailer_tags t ON st.tag_id = t.id
WHERE s.id = %d
GROUP BY s.id",
$subscriber_id
)
);

if (!$subscriber) {
wp_send_json_error(__('Subscriber not found', 'ccsp-mailer'));
}

$lists = array();
$list_ids_seen = array();
if (!empty($subscriber->list_data)) {
$list_pairs = explode('|', $subscriber->list_data);
foreach ($list_pairs as $pair) {
if (empty($pair)) continue;
$parts = explode(':', $pair);
if (count($parts) >= 2) {
$list_id = intval($parts[0]);
$list_name = $parts[1];
$list_slug = isset($parts[2]) ? $parts[2] : '';

if (!in_array($list_id, $list_ids_seen)) {
$lists[] = array(
'id' => $list_id,
'name' => $list_name,
'slug' => $list_slug
);
$list_ids_seen[] = $list_id;
}
}
}
}

$tags = array();
$tag_ids_seen = array();
if (!empty($subscriber->tag_data)) {
$tag_pairs = explode('||', $subscriber->tag_data);
foreach ($tag_pairs as $pair) {
if (empty($pair)) continue;
$parts = explode(':', $pair);
if (count($parts) >= 2) {
$tag_id = intval($parts[0]);
$tag_name = $parts[1];
$tag_color = isset($parts[2]) ? $parts[2] : '#0ea5e9';

if (!in_array($tag_id, $tag_ids_seen)) {
$tags[] = array(
'id' => $tag_id,
'name' => $tag_name,
'color' => $tag_color
);
$tag_ids_seen[] = $tag_id;
}
}
}
}

$all_lists = $wpdb->get_results(
"SELECT DISTINCT id, name, slug FROM {$wpdb->prefix}ccspmailer_lists WHERE type = 'list' ORDER BY name ASC"
);

$available_lists = array();
$list_ids_added = array();
foreach ($all_lists as $list) {
if (!in_array($list->id, $list_ids_added)) {
$available_lists[] = array(
'id' => intval($list->id),
'name' => $list->name,
'slug' => $list->slug
);
$list_ids_added[] = $list->id;
}
}

$all_tags = $wpdb->get_results(
"SELECT DISTINCT id, name, color FROM {$wpdb->prefix}ccspmailer_tags ORDER BY name ASC"
);

$available_tags = array();
$tag_ids_added = array();
foreach ($all_tags as $tag) {
if (!in_array($tag->id, $tag_ids_added)) {
$available_tags[] = array(
'id' => intval($tag->id),
'name' => $tag->name,
'color' => $tag->color ?? '#0ea5e9'
);
$tag_ids_added[] = $tag->id;
}
}

$stats = $wpdb->get_row($wpdb->prepare(
"SELECT
COUNT(CASE WHEN event_type = 'sent' THEN 1 END) as emails_sent,
COUNT(CASE WHEN event_type = 'opened' THEN 1 END) as opens,
COUNT(CASE WHEN event_type = 'clicked' THEN 1 END) as clicks
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE subscriber_id = %d",
$subscriber_id
));

$full_name = trim($subscriber->first_name . ' ' . $subscriber->last_name);
if (empty($full_name)) {
$full_name = $subscriber->email;
}

$custom_fields = array();
if (!empty($subscriber->custom_fields)) {
$decoded = json_decode($subscriber->custom_fields, true);
if (is_array($decoded)) {
$custom_fields = $decoded;
}
}

$preferences = array();
if (!empty($subscriber->preferences)) {
$decoded = json_decode($subscriber->preferences, true);
if (is_array($decoded)) {
$preferences = $decoded;
}
}

if (!empty($subscriber->preferred_send_time_range_start) && !empty($subscriber->preferred_send_time_range_end)) {
$preferences['send_time_range'] = array(
'start' => $subscriber->preferred_send_time_range_start,
'end' => $subscriber->preferred_send_time_range_end
);
}

$subscriber_preferences_data = json_decode($subscriber->subscriber_preferences ?: '', true);

if (!is_array($subscriber_preferences_data)) {
$subscriber_preferences_data = json_decode($subscriber->preferences ?: '', true);
}

if (!is_array($subscriber_preferences_data)) {
$subscriber_preferences_data = [];
}

$subscriber_preferences = [

'communication' => [
'channels' => $subscriber_preferences_data['communication_channels'] ?? [],
'email_frequency' => $subscriber_preferences_data['email_frequency'] ?? null,
'frequency_setting' => $subscriber->subscriber_frequency_setting,
'email_time' => $subscriber_preferences_data['email_time'] ?? null,
'custom_email_time' => $subscriber_preferences_data['custom_email_time'] ?? null,
],

'content_preferences' => [
'categories' => json_decode($subscriber->subscriber_preference_categories ?: '[]', true),
'topics' => json_decode($subscriber->subscriber_interest_topics ?: '[]', true),
'product_interests' => json_decode($subscriber->subscriber_product_interests ?: '[]', true),
],

'send_time' => [

'subscriber' => [
'preferred_time' => $subscriber->subscriber_preferred_sendtime,
'preferred_time_range' => [
'start' => $subscriber->preferred_send_time_range_start,
'end' => $subscriber->preferred_send_time_range_end,
],
],

'system_optimized' => [
'enabled' => false,
'recommended_time' => null,
'confidence' => null,
'last_calculated_at' => null,
],
],

'pause' => [
'is_paused' => ((int) $subscriber->subscriber_pause_status > 0),
'status' => (int) $subscriber->subscriber_pause_status,
'reason' => $subscriber->subscriber_pause_reason,
'resume_datetime' => (
empty($subscriber->subscriber_resume_datetime) ||
$subscriber->subscriber_resume_datetime === '0000-00-00 00:00:00'
) ? null : $subscriber->subscriber_resume_datetime,
],

'unsubscribe' => [
'is_unsubscribed' => !empty($subscriber->unsubscribed_at),
'unsubscribed_at' => $subscriber->unsubscribed_at,
'action' => $subscriber->subscriber_unsubscribe_action,
'reason' => $subscriber->subscriber_unsubscribe_reason,
'additional_feedback' => $subscriber->subscriber_unsubscribe_additional_feedback,
],

'consent' => [
'history' => json_decode($subscriber->subscriber_consent_history ?: '[]', true),
],

'history' => [
'preference_changes' => json_decode($subscriber->subscriber_preference_history ?: '[]', true),
],
];

$crm_row = $wpdb->get_row(
$wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_subscriber_crm WHERE subscriber_id = %d LIMIT 1",
$subscriber_id
),
ARRAY_A
);

$response['crm_data'] = array(
'lifecycle_stage' => $crm_row['lifecycle_stage'] ?? ($crm_row['lead_status'] ?? 'lead'),
'lead_status' => $crm_row['lead_status'] ?? 'new',
'potential_revenue' => isset($crm_row['potential_revenue']) ? floatval($crm_row['potential_revenue']) : 0.0,
'next_action' => $crm_row['next_action'] ?? null,
'next_action_due_at' => $crm_row['next_action_due_at'] ?? null,
'custom_status' => $crm_row['custom_status'] ?? ($crm_row['crm_status'] ?? null),
'crm_status' => $crm_row['crm_status'] ?? 'active',
);

$latest_notes = $wpdb->get_results(
$wpdb->prepare(
"SELECT id, note_title, note_content, note_excerpt, note_type, priority, is_pinned, author_user_id, created_at
FROM {$wpdb->prefix}ccspmailer_notes
WHERE entity_type = %s
AND entity_id = %d
AND deleted = 0
ORDER BY is_pinned DESC, created_at DESC
LIMIT 20",
'subscriber',
$subscriber_id
),
ARRAY_A
);

$formatted_latest_notes = array();
foreach ($latest_notes as $note) {
$author_user = !empty($note['author_user_id']) ? get_user_by('id', (int) $note['author_user_id']) : false;

$formatted_latest_notes[] = array(
'id' => intval($note['id']),
'note_title' => stripslashes($note['note_title'] ?? ''),
'note_content' => stripslashes($note['note_content'] ?? ''),
'note_excerpt' => stripslashes($note['note_excerpt'] ?? ''),
'note_type' => $note['note_type'] ?? 'general',
'priority' => $note['priority'] ?? 'normal',
'is_pinned' => intval($note['is_pinned'] ?? 0),
'author' => $author_user ? $author_user->display_name : 'System',
'created_at' => $note['created_at'] ?? current_time('mysql'),
);
}

$response['latest_notes'] = $formatted_latest_notes;

$response = array(
'id' => intval($subscriber->id),
'full_name' => $full_name,
'first_name' => $subscriber->first_name,
'last_name' => $subscriber->last_name,
'email' => $subscriber->email,
'prefix' => $subscriber->prefix ?? '',
'phone' => $subscriber->phone ?? '',
'dob' => $subscriber->date_of_birth ?? '',
'wp_user_id' => $subscriber->wp_user_id ?? 0,
'wp_role' => $subscriber->wp_role ?? '',
'status' => $subscriber->status,
'contact_type' => $subscriber->contact_type ?? 'subscriber',
'life_time_value' => floatval($subscriber->life_time_value ?? 0),
'avatar_url' => $subscriber->avatar_url ?? '',
'timezone' => $subscriber->timezone ?? '',
'stats' => array(
'emails_sent' => intval($stats->emails_sent ?? 0),
'opens' => intval($stats->opens ?? 0),
'clicks' => intval($stats->clicks ?? 0)
),
'lists' => $lists,
'tags' => $tags,
'availableLists' => $available_lists,
'availableTags' => $available_tags,

'address' => array(
'line1' => $subscriber->address_line_1 ?? '',
'line2' => $subscriber->address_line_2 ?? '',
'city' => $subscriber->city ?? '',
'state' => $subscriber->state ?? '',
'zip' => $subscriber->postal_code ?? '',
'country' => $subscriber->country ?? ''
),
'location' => array(
'latitude' => floatval($subscriber->latitude ?? 0),
'longitude' => floatval($subscriber->longitude ?? 0)
),
'subscribed_at' => $subscriber->subscribed_at,
'confirmed_at' => $subscriber->confirmed_at,
'unsubscribed_at' => $subscriber->unsubscribed_at,
'last_activity_at' => $subscriber->last_activity_at,
'last_activity' => $subscriber->last_activity ?? '',
'ip_address' => $subscriber->ip_address ?? '',
'referrer' => $subscriber->referrer ?? '',
'custom_fields' => $custom_fields,

'preferences' => array(
'email_frequency' => $preferences['email_frequency'] ?? 'weekly',
'communication_type' => $preferences['communication_type'] ?? 'email',
'topics_of_interest' => $preferences['topics_of_interest'] ?? array(),
'email_type' => $preferences['email_type'] ?? array(),
'send_time_range' => $preferences['send_time_range'] ?? array(
'start' => '08:00',
'end' => '20:00'
)
),
'subscriber_preferences' => $subscriber_preferences,
'crm_data' => $response['crm_data'],
'latest_notes' => $formatted_latest_notes
);

wp_send_json_success($response);
}

private function save_subscriber_avatar() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$subscriber_id = absint($_POST['subscriber_id'] ?? 0);
$avatar_url = esc_url_raw(trim((string) ($_POST['avatar_url'] ?? '')));

if (!$subscriber_id) {
wp_send_json_error(__('Invalid subscriber ID', 'ccsp-mailer'));
}

if (empty($avatar_url)) {
wp_send_json_error(__('Empty avatar URL', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();
$prefix = $wpdb->prefix;

$updated = $wpdb->update(
"{$prefix}ccspmailer_subscribers",
array('avatar_url' => $avatar_url, 'updated_at' => current_time('mysql')),
array('id' => $subscriber_id),
null,
null
);

if ($updated === false) {
wp_send_json_error(__('Failed to update avatar', 'ccsp-mailer'));
}

wp_send_json_success(array('avatar_url' => $avatar_url));
}

private function delete_subscriber_vue() {

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$subscriber_id = intval($_POST['subscriber_id'] ?? 0);

if (!$subscriber_id) {
wp_send_json_error(__('Invalid subscriber ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$existing_lists = $wpdb->get_col(
$wpdb->prepare(
"SELECT list_id
FROM {$wpdb->prefix}ccspmailer_subscriber_lists
WHERE subscriber_id = %d",
$subscriber_id
)
);

$existing_lists = array_map('intval', $existing_lists);

$existing_tags = $wpdb->get_col(
$wpdb->prepare(
"SELECT tag_id
FROM {$wpdb->prefix}ccspmailer_subscriber_tags
WHERE subscriber_id = %d",
$subscriber_id
)
);

$existing_tags = array_map('intval', $existing_tags);

foreach ($existing_lists as $list_id) {

CCSP_Event_Manager::get_instance()->trigger_subscriber_removed_from_list(
$subscriber_id,
$list_id
);

}

foreach ($existing_tags as $tag_id) {

CCSP_Event_Manager::get_instance()->trigger_tag_removed(
$subscriber_id,
$tag_id
);

}

$wpdb->delete(
$wpdb->prefix . 'ccspmailer_subscriber_lists',
array(
'subscriber_id' => $subscriber_id
)
);

$wpdb->delete(
$wpdb->prefix . 'ccspmailer_subscriber_tags',
array(
'subscriber_id' => $subscriber_id
)
);

$existing_subscriber_data = array(
'id' => $subscriber_id,
'lists' => $existing_lists,
'tags' => $existing_tags
);

$result = $wpdb->delete(
$wpdb->prefix . 'ccspmailer_subscribers',
array(
'id' => $subscriber_id
)
);

if ($result) {

CCSP_Event_Manager::get_instance()->trigger_subscriber_deleted(
$subscriber_id,
$existing_subscriber_data
);

wp_send_json_success(
__('Subscriber deleted successfully', 'ccsp-mailer')
);

} else {

wp_send_json_error(
__('Failed to delete subscriber', 'ccsp-mailer')
);
}
}

private function export_subscribers_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$subscriber_ids_raw = isset($_GET['subscriber_ids']) ? sanitize_text_field($_GET['subscriber_ids']) : '';

if (empty($subscriber_ids_raw)) {
wp_send_json_error(__('No subscribers selected for export', 'ccsp-mailer'));
}

$subscriber_ids = array_map('intval', explode(',', $subscriber_ids_raw));
$subscriber_ids = array_filter($subscriber_ids);

if (empty($subscriber_ids)) {
wp_send_json_error(__('Invalid subscriber IDs', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$placeholders = implode(',', array_fill(0, count($subscriber_ids), '%d'));

$subscribers = $wpdb->get_results(
$wpdb->prepare(
"SELECT s.*,
GROUP_CONCAT(l.name SEPARATOR '; ') as lists_str,
GROUP_CONCAT(t.name SEPARATOR '; ') as tags_str
FROM {$wpdb->prefix}ccspmailer_subscribers s
LEFT JOIN {$wpdb->prefix}ccspmailer_subscriber_lists sl ON s.id = sl.subscriber_id
LEFT JOIN {$wpdb->prefix}ccspmailer_lists l ON sl.list_id = l.id
LEFT JOIN {$wpdb->prefix}ccspmailer_subscriber_tags st ON s.id = st.subscriber_id
LEFT JOIN {$wpdb->prefix}ccspmailer_tags t ON st.tag_id = t.id
WHERE s.id IN ($placeholders)
GROUP BY s.id",
...$subscriber_ids
)
);

if (!$subscribers) {
wp_send_json_error(__('No subscribers found', 'ccsp-mailer'));
}

$filename = 'subscribers_' . gmdate('Y-m-d_H-i-s') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'w');

fputcsv($output, array(
'ID',
'Email',
'First Name',
'Last Name',
'Phone',
'Status',
'Contact Type',
'Lifetime Value',
'Subscribed Date',
'Confirmed Date',
'Unsubscribed Date',
'Last Activity',
'IP Address',
'Referrer',
'Lists',
'Tags'
));

foreach ($subscribers as $sub) {
fputcsv($output, array(
$sub->id,
$sub->email,
$sub->first_name,
$sub->last_name,
$sub->phone,
$sub->status,
$sub->contact_type,
$sub->life_time_value,
$sub->subscribed_at,
$sub->confirmed_at,
$sub->unsubscribed_at,
$sub->last_activity,
$sub->ip_address,
$sub->referrer,
$sub->lists_str ?? '',
$sub->tags_str ?? ''
));
}
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.
fclose($output);
exit;
}

private function get_lists_for_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$lists = $wpdb->get_results(
"SELECT id, name FROM {$wpdb->prefix}ccspmailer_lists where type = 'list' ORDER BY name ASC"
);

if (!$lists) {
wp_send_json_success(array());
return;
}

$response = array();
foreach ($lists as $list) {
$response[] = array(
'id' => intval($list->id),
'name' => $list->name
);
}

wp_send_json_success($response);
}

private function export_all_subscribers_vue() {
if (!current_user_can('manage_options')) {
wp_die(esc_html__('Unauthorized', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$subscribers = $wpdb->get_results("
SELECT DISTINCT
s.id,
s.email,
s.prefix,
s.first_name,
s.last_name,
s.phone,
s.status,
s.contact_type,
s.life_time_value,
s.address_line_1,
s.address_line_2,
s.city,
s.state,
s.postal_code,
s.country,
s.country_code,
s.latitude,
s.longitude,
s.date_of_birth,
s.timezone,
s.avatar_url,
s.referrer,
s.ip_address,
s.subscribed_at,
s.confirmed_at,
s.unsubscribed_at,
s.last_activity_at,
s.last_activity,
s.custom_fields,
s.preferences,
GROUP_CONCAT(DISTINCT l.name SEPARATOR '|') as list_names,
GROUP_CONCAT(DISTINCT t.name SEPARATOR '|') as tag_names
FROM {$wpdb->prefix}ccspmailer_subscribers s
LEFT JOIN {$wpdb->prefix}ccspmailer_subscriber_lists sl ON s.id = sl.subscriber_id
LEFT JOIN {$wpdb->prefix}ccspmailer_lists l ON sl.list_id = l.id
LEFT JOIN {$wpdb->prefix}ccspmailer_subscriber_tags st ON s.id = st.subscriber_id
LEFT JOIN {$wpdb->prefix}ccspmailer_tags t ON st.tag_id = t.id
GROUP BY s.id
ORDER BY s.subscribed_at DESC
");

if (empty($subscribers)) {
wp_die(esc_html__('No subscribers to export', 'ccsp-mailer'));
}

if (ob_get_length()) {
ob_end_clean();
}

$filename = 'subscribers_all_' . gmdate('Y-m-d_H-i-s') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

$csv_header = array(
'ID',
'Email',
'Prefix',
'First Name',
'Last Name',
'Phone',
'Status',
'Contact Type',
'Lifetime Value',
'Address Line 1',
'Address Line 2',
'City',
'State',
'Postal Code',
'Country',
'Country Code',
'Latitude',
'Longitude',
'Date of Birth',
'Timezone',
'Avatar URL',
'Referrer',
'IP Address',
'Subscribed At',
'Confirmed At',
'Unsubscribed At',
'Last Activity At',
'Last Activity',
'Lists',
'Tags',
'Custom Fields',
'Preferences'
);

fputcsv($output, $csv_header);

foreach ($subscribers as $sub) {

$custom_fields = '';
if (!empty($sub->custom_fields)) {
$decoded = json_decode($sub->custom_fields, true);
if (is_array($decoded)) {

$custom_fields = implode('; ', array_map(
function($k, $v) { return "$k: $v"; },
array_keys($decoded),
array_values($decoded)
));
} else {
$custom_fields = $sub->custom_fields;
}
}

$preferences = '';
if (!empty($sub->preferences)) {
$decoded = json_decode($sub->preferences, true);
if (is_array($decoded)) {
$preferences = implode('; ', array_map(
function($k, $v) { return "$k: " . ($v ? 'Yes' : 'No'); },
array_keys($decoded),
array_values($decoded)
));
} else {
$preferences = $sub->preferences;
}
}

$row_data = array(
$sub->id,
$sub->email,
$sub->prefix ?? '',
$sub->first_name ?? '',
$sub->last_name ?? '',
$sub->phone ?? '',
$sub->status ?? 'active',
$sub->contact_type ?? 'subscriber',
floatval($sub->life_time_value ?? 0),
$sub->address_line_1 ?? '',
$sub->address_line_2 ?? '',
$sub->city ?? '',
$sub->state ?? '',
$sub->postal_code ?? '',
$sub->country ?? '',
$sub->country_code ?? '',
floatval($sub->latitude ?? 0),
floatval($sub->longitude ?? 0),
$sub->date_of_birth ?? '',
$sub->timezone ?? '',
$sub->avatar_url ?? '',
$sub->referrer ?? '',
$sub->ip_address ?? '',
$sub->subscribed_at ?? '',
$sub->confirmed_at ?? '',
$sub->unsubscribed_at ?? '',
$sub->last_activity_at ?? '',
$sub->last_activity ?? '',
$sub->list_names ?? '',
$sub->tag_names ?? '',
$custom_fields,
$preferences
);

fputcsv($output, $row_data);
}
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.
fclose($output);

$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => wp_get_current_user()->user_login,
'action' => 'export_all_subscribers',
'description' => 'Exported ' . count($subscribers) . ' subscribers to CSV',
'metadata' => array(
'total_exported' => count($subscribers),
'export_time' => current_time('mysql')
),
'type' => 'system_event',
'severity' => 'info'
));

exit;
}

private function get_subscriber_notes() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$subscriber_id = intval($_POST['subscriber_id'] ?? 0);
if (!$subscriber_id) {
wp_send_json_error(__('Invalid subscriber ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$meta_row = $wpdb->get_row($wpdb->prepare(
"SELECT meta_value FROM {$wpdb->prefix}ccspmailer_subscriber_meta
WHERE subscriber_id = %d AND meta_key = 'notes'
LIMIT 1",
$subscriber_id
));

if (!$meta_row) {
wp_send_json_success(array('notes' => array()));
return;
}

$notes_json = stripslashes($meta_row->meta_value);
$notes = json_decode($notes_json, true);

if (json_last_error() !== JSON_ERROR_NONE || !is_array($notes)) {
wp_send_json_success(array('notes' => array()));
return;
}

$formatted_notes = array();
foreach ($notes as $note) {
if (!is_array($note)) continue;

$user_id = intval($note['created_by'] ?? 0);
$user = $user_id > 0 ? get_user_by('id', $user_id) : null;
$author = $user ? $user->display_name : 'System';

$formatted_notes[] = array(
'id' => intval($note['id'] ?? 0),
'content' => stripslashes($note['content'] ?? ''),
'author' => $author,
'date' => gmdate('Y-m-d H:i', strtotime($note['created_at'] ?? 'now')),
'created_at' => $note['created_at'] ?? current_time('mysql'),
'created_by' => intval($note['created_by'] ?? 0)
);
}

$formatted_notes = array_reverse($formatted_notes);

wp_send_json_success(array('notes' => $formatted_notes));
}

private function save_subscriber_note() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$subscriber_id = intval($_POST['subscriber_id'] ?? 0);
$note_content = wp_kses_post($_POST['note_content'] ?? '');

if (!$subscriber_id) {
wp_send_json_error(__('Invalid subscriber ID', 'ccsp-mailer'));
}

if (empty($note_content)) {
wp_send_json_error(__('Note content cannot be empty', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();
$current_user = wp_get_current_user();

$existing_meta = $wpdb->get_row($wpdb->prepare(
"SELECT id, meta_value FROM {$wpdb->prefix}ccspmailer_subscriber_meta
WHERE subscriber_id = %d AND meta_key = 'notes'
LIMIT 1",
$subscriber_id
));

$notes = array();
if ($existing_meta) {
$notes_json = stripslashes($existing_meta->meta_value);
$notes = json_decode($notes_json, true);
if (json_last_error() !== JSON_ERROR_NONE || !is_array($notes)) {
$notes = array();
}
}

$note_id = !empty($notes) ? max(array_column($notes, 'id')) + 1 : 1;

$new_note = array(
'id' => $note_id,
'content' => $note_content,
'created_by' => $current_user->ID,
'created_at' => current_time('mysql')
);

$notes[] = $new_note;

$notes_json = wp_json_encode($notes);

if ($existing_meta) {

$result = $wpdb->update(
$wpdb->prefix . 'ccspmailer_subscriber_meta',
array('meta_value' => $notes_json, 'updated_at' => current_time('mysql')),
array('id' => $existing_meta->id),
array('%s', '%s'),
array('%d')
);
} else {

$result = $wpdb->insert(
$wpdb->prefix . 'ccspmailer_subscriber_meta',
array(
'subscriber_id' => $subscriber_id,
'created_by' => $current_user->ID,
'meta_key' => 'notes',
'meta_value' => $notes_json,
'created_at' => current_time('mysql'),
'updated_at' => current_time('mysql')
),
array('%d', '%d', '%s', '%s', '%s', '%s')
);
}

if ($result === false) {
wp_send_json_error(__('Failed to save note', 'ccsp-mailer'));
}

$database->log_activity(array(
'subscriber_id' => $subscriber_id,
'type' => 'subscriber_action',
'action' => 'note_added',
'description' => 'Note added to subscriber',
'severity' => 'info',
'metadata' => array(
'note_id' => $note_id,

'Created BY' => $current_user->display_name
)
));

wp_send_json_success(array(
'message' => __('Note saved successfully', 'ccsp-mailer'),
'note_id' => $note_id
));
}

private function delete_subscriber_note() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

ccsp_log(
'Delete subscriber note request',
array(
'subscriber_id' => 0,
'note_id' => 0,
),
'debug'
);

$subscriber_id = intval($_POST['subscriber_id'] ?? 0);
$note_id = intval($_POST['note_id'] ?? 0);

ccsp_log("Subscriber ID: $subscriber_id, Note ID: $note_id");

if (!$subscriber_id || !$note_id) {
wp_send_json_error(__('Invalid parameters - subscriber_id and note_id required', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$meta_row = $wpdb->get_row($wpdb->prepare(
"SELECT id, meta_value FROM {$wpdb->prefix}ccspmailer_subscriber_meta
WHERE subscriber_id = %d AND meta_key = 'notes'
LIMIT 1",
$subscriber_id
));

if (!$meta_row) {
wp_send_json_error(__('No notes found for this subscriber', 'ccsp-mailer'));
}

$notes_json = stripslashes($meta_row->meta_value);
$notes = json_decode($notes_json, true);

if (json_last_error() !== JSON_ERROR_NONE || !is_array($notes)) {
wp_send_json_error(__('Failed to parse notes', 'ccsp-mailer'));
}

$note_found = false;
$filtered_notes = array();

foreach ($notes as $note) {
if (intval($note['id'] ?? 0) !== $note_id) {
$filtered_notes[] = $note;
} else {
$note_found = true;
ccsp_log("Found note to delete: " . print_r($note, true));
}
}

if (!$note_found) {

wp_send_json_error(
sprintf(
/* translators: %d: Note ID */
__( 'Note with ID %d not found', 'ccsp-mailer' ),
$note_id
)
);

}

if (empty($filtered_notes)) {
ccsp_log("No notes left, deleting meta row");
$result = $wpdb->delete(
$wpdb->prefix . 'ccspmailer_subscriber_meta',
array('id' => $meta_row->id),
array('%d')
);
} else {

$notes_json = wp_json_encode($filtered_notes);
ccsp_log("Remaining notes: " . $notes_json);
$result = $wpdb->update(
$wpdb->prefix . 'ccspmailer_subscriber_meta',
array(
'meta_value' => $notes_json,
'updated_at' => current_time('mysql')
),
array('id' => $meta_row->id),
array('%s', '%s'),
array('%d')
);
}

if ($result === false) {
wp_send_json_error(__('Failed to delete note from database', 'ccsp-mailer'));
}

$database->log_activity(array(
'subscriber_id' => $subscriber_id,
'type' => 'subscriber_action',
'action' => 'note_deleted',
'description' => 'Note deleted from subscriber',
'severity' => 'info'
));

wp_send_json_success(__('Note deleted successfully', 'ccsp-mailer'));
}

private function get_subscriber_activity_logs() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$subscriber_id = intval($_POST['subscriber_id'] ?? 0);
$page = intval($_POST['page'] ?? 1);
$per_page = intval($_POST['per_page'] ?? 20);

if (!$subscriber_id) {
wp_send_json_error(__('Invalid subscriber ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$offset = ($page - 1) * $per_page;

$logs = $wpdb->get_results($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_activity_log
WHERE activity_subscriber_id = %d
ORDER BY activity_timestamp DESC
LIMIT %d OFFSET %d",
$subscriber_id,
$per_page,
$offset
));

if (!$logs) {
wp_send_json_success(array('logs' => array(), 'total' => 0));
return;
}

$total = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_activity_log
WHERE activity_subscriber_id = %d",
$subscriber_id
)));

$formatted_logs = array();
foreach ($logs as $log) {
$icon_map = array(
'email_sent' => array('icon' => 'fas fa-paper-plane', 'color' => '#0ea5e9', 'bg' => 'bg-primary-light'),
'email_opened' => array('icon' => 'fas fa-envelope-open', 'color' => '#10b981', 'bg' => 'bg-success-light'),
'email_clicked' => array('icon' => 'fas fa-mouse-pointer', 'color' => '#f59e0b', 'bg' => 'bg-warning-light'),
'tag_added' => array('icon' => 'fas fa-tag', 'color' => '#8b5cf6', 'bg' => 'bg-purple-light'),
'list_added' => array('icon' => 'fas fa-layer-group', 'color' => '#06b6d4', 'bg' => 'bg-cyan-light'),
'note_added' => array('icon' => 'fas fa-sticky-note', 'color' => '#ec4899', 'bg' => 'bg-pink-light'),
'status_changed' => array('icon' => 'fas fa-sync', 'color' => '#6366f1', 'bg' => 'bg-indigo-light'),
'subscriber_action' => array('icon' => 'fas fa-user-check', 'color' => '#14b8a6', 'bg' => 'bg-teal-light'),
);

$action_key = $log->activity_action;
$icon_data = $icon_map[$action_key] ?? array('icon' => 'fas fa-info-circle', 'color' => '#64748b', 'bg' => 'bg-slate-light');

$metadata = array();
if (!empty($log->activity_metadata)) {
$parsed_meta = json_decode($log->activity_metadata, true);
if (is_array($parsed_meta)) {
$metadata = $parsed_meta;
}
}

$formatted_logs[] = array(
'id' => intval($log->id),
'title' => ucwords(str_replace('_', ' ', $log->activity_action)),
'desc' => $log->activity_details ?? '',
'date' => gmdate('Y-m-d H:i', strtotime($log->activity_timestamp)),
'actor' => $log->activity_actor ?? 'System',
'severity' => $log->activity_severity ?? 'info',
'icon' => $icon_data['icon'],
'color' => $icon_data['color'],
'bg_class' => $icon_data['bg'],
'metadata' => $metadata
);
}

wp_send_json_success(array(
'logs' => $formatted_logs,
'total' => $total,
'page' => $page,
'per_page' => $per_page
));
}

private function get_subscriber_emails() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$subscriber_id = intval($_POST['subscriber_id'] ?? 0);
$page = intval($_POST['page'] ?? 1);
$per_page = intval($_POST['per_page'] ?? 10);

if (!$subscriber_id) {
wp_send_json_error(__('Invalid subscriber ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();
$offset = ($page - 1) * $per_page;

$emails = $wpdb->get_results($wpdb->prepare(
"SELECT
eq.id,
eq.email_subject as subject,
eq.status,
eq.sent_at,
c.name as campaign_name,
c.id as campaign_id
FROM {$wpdb->prefix}ccspmailer_email_queue eq
LEFT JOIN {$wpdb->prefix}ccspmailer_campaigns c ON eq.campaign_id = c.id
WHERE eq.subscriber_id = %d
ORDER BY eq.sent_at DESC
LIMIT %d OFFSET %d",
$subscriber_id,
$per_page,
$offset
));

$total_emails = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_email_queue
WHERE subscriber_id = %d",
$subscriber_id
)));

$formatted_emails = array();
foreach ($emails as $email) {
$analytics = $wpdb->get_row($wpdb->prepare(
"SELECT
SUM(CASE WHEN event_type = 'opened' THEN 1 ELSE 0 END) as opens,
SUM(CASE WHEN event_type = 'clicked' THEN 1 ELSE 0 END) as clicks
FROM {$wpdb->prefix}ccspmailer_analytics
WHERE subscriber_id = %d AND message_id = %s",
$subscriber_id,
md5($email->id)
));

$formatted_emails[] = array(
'id' => intval($email->id),
'subject' => $email->subject ?? 'No Subject',
'campaign' => $email->campaign_name ?? 'Unknown',
'campaign_id' => intval($email->campaign_id ?? 0),
'status' => $email->status ?? 'pending',
'opens' => intval($analytics->opens ?? 0),
'clicks' => intval($analytics->clicks ?? 0),
'sent_at' => !empty($email->sent_at) ? gmdate('M d, Y H:i', strtotime($email->sent_at)) : 'Not Sent'
);
}

$sequences = $wpdb->get_results($wpdb->prepare(
"SELECT
st.id,
st.campaign_id,
c.name as sequence_name,
st.status,
st.current_step,
st.progress,
st.next_execution_time,
st.created_at as enrolled_at,
st.last_email_sent_at,
(SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_campaigns WHERE id = st.campaign_id) as total_steps
FROM {$wpdb->prefix}ccspmailer_sequencetracker st
LEFT JOIN {$wpdb->prefix}ccspmailer_campaigns c ON st.campaign_id = c.id
WHERE st.subscriber_id = %d
AND st.type = 'email_sequence_tracker'
AND st.status IN ('active', 'paused')
ORDER BY st.next_execution_time ASC",
$subscriber_id
));

$total_sequences = count($sequences);

$formatted_sequences = array();
foreach ($sequences as $seq) {

$next_step = $wpdb->get_row($wpdb->prepare(
"SELECT name FROM {$wpdb->prefix}ccspmailer_campaigns WHERE id = %d",
$seq->campaign_id
));

$formatted_sequences[] = array(
'id' => intval($seq->id),
'campaign_id' => intval($seq->campaign_id),
'name' => $seq->sequence_name ?? 'Unnamed Sequence',
'status' => ucfirst($seq->status ?? 'active'),
'current_step' => intval($seq->current_step ?? 0),
'progress' => intval($seq->progress ?? 0) . '%',
'next_step' => $next_step->name ?? 'Unknown',
'next_execution' => !empty($seq->next_execution_time)
? gmdate('M d, Y H:i', strtotime($seq->next_execution_time))
: 'Not Scheduled',
'enrolled_at' => !empty($seq->enrolled_at)
? gmdate('M d, Y', strtotime($seq->enrolled_at))
: '-',
'last_sent' => !empty($seq->last_email_sent_at)
? gmdate('M d, Y H:i', strtotime($seq->last_email_sent_at))
: 'Never'
);
}

$automations = $wpdb->get_results($wpdb->prepare(
"SELECT
ar.id,
ar.automation_id,
a.name as automation_name,
a.trigger_type,
a.status as automation_status,
ar.status as run_status,
ar.current_step_id,
ar.started_at,
ar.completed_steps,
ar.total_steps
FROM {$wpdb->prefix}ccspmailer_automation_runs ar
LEFT JOIN {$wpdb->prefix}ccspmailer_automations a ON ar.automation_id = a.id
WHERE ar.subscriber_id = %d
AND ar.status IN ('running', 'waiting', 'completed', 'failed')
ORDER BY ar.started_at DESC
LIMIT 20",
$subscriber_id
));

$total_automations = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_automation_runs
WHERE subscriber_id = %d",
$subscriber_id
)));

$formatted_automations = array();
foreach ($automations as $auto) {
$trigger_labels = array(
'subscription' => 'Subscribe',
'event' => 'Event',
'schedule' => 'Scheduled',
'webhook' => 'Webhook',
'manual' => 'Manual',
'api' => 'API'
);

$formatted_automations[] = array(
'id' => intval($auto->id),
'automation_id' => intval($auto->automation_id),
'name' => $auto->automation_name ?? 'Unknown',
'trigger' => $trigger_labels[$auto->trigger_type ?? 'event'] ?? 'Event',
'status' => ucfirst($auto->run_status ?? 'pending'),
'automation_status' => $auto->automation_status ?? 'active',
'progress' => intval($auto->completed_steps ?? 0) . ' / ' . intval($auto->total_steps ?? 0),
'added_at' => !empty($auto->started_at)
? gmdate('M d, Y H:i', strtotime($auto->started_at))
: '-'
);
}

wp_send_json_success(array(
'emails' => $formatted_emails,
'sequences' => $formatted_sequences,
'automations' => $formatted_automations,
'pagination' => array(
'emails' => array(
'total' => $total_emails,
'page' => $page,
'per_page' => $per_page,
'pages' => ceil($total_emails / $per_page)
)
),
'counts' => array(
'total_emails' => $total_emails,
'total_sequences' => $total_sequences,
'total_automations' => $total_automations
)
));
}

private function get_subscriber_purchases() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$subscriber_id = intval($_POST['subscriber_id'] ?? 0);
$page = intval($_POST['page'] ?? 1);
$per_page = intval($_POST['per_page'] ?? 10);

if (!$subscriber_id) {
wp_send_json_success(array('purchases' => array(), 'total' => 0, 'total_revenue' => 0));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$use_woocommerce = get_option('ccspmailer_enable_woocommerce', false);

if ($use_woocommerce && function_exists('wc_get_orders')) {

$subscriber = $wpdb->get_row($wpdb->prepare(
"SELECT email FROM {$wpdb->prefix}ccspmailer_subscribers WHERE id = %d",
$subscriber_id
));

if (!$subscriber) {
wp_send_json_success(array('purchases' => array(), 'total' => 0, 'total_revenue' => 0));
}

$wc_user = get_user_by('email', $subscriber->email);
if (!$wc_user) {
wp_send_json_success(array('purchases' => array(), 'total' => 0, 'total_revenue' => 0));
}

$orders = wc_get_orders(array(
'customer_id' => $wc_user->ID,
'limit' => $per_page,
'offset' => ($page - 1) * $per_page,
'return' => 'objects'
));

$total_orders = wc_get_orders(array(
'customer_id' => $wc_user->ID,
'return' => 'ids'
));

$total_revenue = 0;
$formatted_purchases = array();

foreach ($orders as $order) {
$total_revenue += floatval($order->get_total());

$formatted_purchases[] = array(
'order_id' => '#' . $order->get_id(),
'product' => implode(', ', array_map(function($item) {
return $item->get_name();
}, $order->get_items())),
'amount' => floatval($order->get_total()),
'status' => $order->get_status(),
'date' => $order->get_date_created()->date('M d, Y')
);
}

wp_send_json_success(array(
'purchases' => $formatted_purchases,
'total' => count($total_orders),
'total_revenue' => floatval($total_revenue),
'page' => $page,
'per_page' => $per_page
));
} else {

wp_send_json_success(array(
'purchases' => array(),
'total' => 0,
'total_revenue' => 0,
'message' => __('WooCommerce integration not enabled', 'ccsp-mailer')
));
}
}

private function get_subscriber_stats() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$subscriber_id = intval($_POST['subscriber_id'] ?? 0);
if (!$subscriber_id) {
wp_send_json_error(__('Invalid subscriber ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$stats = $wpdb->get_row($wpdb->prepare(
"SELECT
COUNT(DISTINCT CASE WHEN eq.status IN ('sent', 'delivered') THEN eq.id END) as emails_sent,
COALESCE((SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE subscriber_id = %d AND event_type = 'opened'), 0) as opens,
COALESCE((SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_analytics
WHERE subscriber_id = %d AND event_type = 'clicked'), 0) as clicks
FROM {$wpdb->prefix}ccspmailer_email_queue eq
WHERE eq.subscriber_id = %d",
$subscriber_id,
$subscriber_id,
$subscriber_id
));

wp_send_json_success(array(
'emails_sent' => intval($stats->emails_sent ?? 0),
'opens' => intval($stats->opens ?? 0),
'clicks' => intval($stats->clicks ?? 0)
));
}

private function create_list_add_subscriber_page() {

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$list_name = sanitize_text_field($_POST['list_name'] ?? '');
$subscriber_id = intval($_POST['subscriber_id'] ?? 0);

if (empty($list_name)) {
wp_send_json_error(__('List name is required', 'ccsp-mailer'));
}

if (!$subscriber_id) {
wp_send_json_error(__('Invalid subscriber ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$existing = $wpdb->get_var($wpdb->prepare(
"SELECT id
FROM {$wpdb->prefix}ccspmailer_lists
WHERE name = %s
AND type = 'list'",
$list_name
));

if ($existing) {

wp_send_json_error(
__('List with this name already exists', 'ccsp-mailer')
);
}

$list_data = array(
'name' => $list_name,
'slug' => sanitize_title($list_name) . '-' . time(),
'type' => 'list',
'visibility' => 'private',
'created_at' => current_time('mysql'),
'updated_at' => current_time('mysql')
);

$result = $wpdb->insert(
$wpdb->prefix . 'ccspmailer_lists',
$list_data,
array('%s', '%s', '%s', '%s', '%s', '%s')
);

if ($result === false) {

wp_send_json_error(
__('Failed to create list', 'ccsp-mailer')
);
}

$new_list_id = intval($wpdb->insert_id);

$wpdb->insert(
$wpdb->prefix . 'ccspmailer_subscriber_lists',
array(
'subscriber_id' => $subscriber_id,
'list_id' => $new_list_id,
'created_at' => current_time('mysql'),
'created_by' => get_current_user_id()
),
array('%d', '%d', '%s', '%d')
);

CCSP_Event_Manager::get_instance()->trigger_subscriber_added_to_list(
$subscriber_id,
$new_list_id
);

$database->log_activity(array(
'subscriber_id' => $subscriber_id,
'type' => 'subscriber_action',
'action' => 'list_created_and_added',
'description' => 'New list created and subscriber added from subscriber drawer',
'metadata' => array(
'list_name' => $list_name,
'list_id' => $new_list_id
),
'severity' => 'success'
));

wp_send_json_success(array(
'message' => __('List created and subscriber added successfully', 'ccsp-mailer'),
'list_id' => intval($new_list_id),
'list_name' => $list_name
));
}

private function add_subscriber_to_lists_page() {

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$subscriber_id = intval($_POST['subscriber_id'] ?? 0);

$list_ids = isset($_POST['list_ids']) && is_array($_POST['list_ids'])
? array_map('intval', $_POST['list_ids'])
: array();

if (!$subscriber_id) {
wp_send_json_error(__('Invalid subscriber ID', 'ccsp-mailer'));
}

if (empty($list_ids)) {
wp_send_json_error(__('No lists selected', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$added_count = 0;

foreach ($list_ids as $list_id) {

$exists = $wpdb->get_var($wpdb->prepare(
"SELECT id
FROM {$wpdb->prefix}ccspmailer_subscriber_lists
WHERE subscriber_id = %d
AND list_id = %d",
$subscriber_id,
$list_id
));

if (!$exists) {

$result = $wpdb->insert(
$wpdb->prefix . 'ccspmailer_subscriber_lists',
array(
'subscriber_id' => $subscriber_id,
'list_id' => $list_id,
'created_at' => current_time('mysql'),
'created_by' => get_current_user_id()
),
array('%d', '%d', '%s', '%d')
);

if ($result) {

$added_count++;

CCSP_Event_Manager::get_instance()->trigger_subscriber_added_to_list(
$subscriber_id,
$list_id
);
}
}
}

$database->log_activity(array(
'subscriber_id' => $subscriber_id,
'type' => 'subscriber_action',
'action' => 'added_to_lists',
'description' => sprintf(
'Subscriber added to %d list(s) from subscriber drawer',
$added_count
),
'severity' => 'info'
));

wp_send_json_success(
array(
'message' => sprintf(
/* translators: %d: Number of lists added */
_n(
'%d list added successfully',
'%d lists added successfully',
$added_count,
'ccsp-mailer'
),
$added_count
),
'added_count' => $added_count,
)
);

}

private function remove_subscriber_from_list_page() {

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$subscriber_id = intval($_POST['subscriber_id'] ?? 0);
$list_id = intval($_POST['list_id'] ?? 0);

if (!$subscriber_id || !$list_id) {

wp_send_json_error(
__('Invalid parameters', 'ccsp-mailer')
);
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$result = $wpdb->delete(
$wpdb->prefix . 'ccspmailer_subscriber_lists',
array(
'subscriber_id' => $subscriber_id,
'list_id' => $list_id
),
array('%d', '%d')
);

if ($result === false) {

wp_send_json_error(
__('Failed to remove subscriber from list', 'ccsp-mailer')
);
}

$database->log_activity(array(
'subscriber_id' => $subscriber_id,
'type' => 'subscriber_action',
'action' => 'removed_from_list',
'description' => 'Subscriber removed from list from subscriber drawer',
'severity' => 'info'
));

wp_send_json_success(
__('Subscriber removed from list', 'ccsp-mailer')
);
}

private function create_tag_add_subscriber_page() {

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$tag_name = sanitize_text_field($_POST['tag_name'] ?? '');
$subscriber_id = intval($_POST['subscriber_id'] ?? 0);
$tag_color = sanitize_hex_color($_POST['tag_color'] ?? '#0ea5e9');

if (empty($tag_name)) {

wp_send_json_error(
__('Tag name is required', 'ccsp-mailer')
);
}

if (!$subscriber_id) {

wp_send_json_error(
__('Invalid subscriber ID', 'ccsp-mailer')
);
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$existing = $wpdb->get_var($wpdb->prepare(
"SELECT id
FROM {$wpdb->prefix}ccspmailer_tags
WHERE name = %s",
$tag_name
));

if ($existing) {

wp_send_json_error(
__('Tag with this name already exists', 'ccsp-mailer')
);
}

$tag_data = array(
'name' => $tag_name,
'slug' => sanitize_title($tag_name) . '-' . time(),
'color' => $tag_color,
'created_by' => get_current_user_id(),
'is_system' => 0,
'created_at' => current_time('mysql'),
'updated_at' => current_time('mysql')
);

$result = $wpdb->insert(
$wpdb->prefix . 'ccspmailer_tags',
$tag_data,
array('%s', '%s', '%s', '%d', '%d', '%s', '%s')
);

if ($result === false) {

wp_send_json_error(
__('Failed to create tag', 'ccsp-mailer')
);
}

$new_tag_id = intval($wpdb->insert_id);

$wpdb->insert(
$wpdb->prefix . 'ccspmailer_subscriber_tags',
array(
'subscriber_id' => $subscriber_id,
'tag_id' => $new_tag_id,
'tagged_at' => current_time('mysql')
),
array('%d', '%d', '%s')
);

$database->log_activity(array(
'subscriber_id' => $subscriber_id,
'type' => 'subscriber_action',
'action' => 'tag_created_and_added',
'description' => 'New tag created and subscriber tagged from subscriber drawer',
'metadata' => array(
'tag_name' => $tag_name,
'tag_id' => $new_tag_id
),
'severity' => 'success'
));

wp_send_json_success(array(
'message' => __('Tag created and subscriber tagged successfully', 'ccsp-mailer'),
'tag_id' => intval($new_tag_id),
'tag_name' => $tag_name,
'tag_color' => $tag_color
));
}

private function add_subscriber_to_tags_page() {

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$subscriber_id = intval($_POST['subscriber_id'] ?? 0);

$tag_ids = isset($_POST['tag_ids']) && is_array($_POST['tag_ids'])
? array_map('intval', $_POST['tag_ids'])
: array();

if (!$subscriber_id) {

wp_send_json_error(
__('Invalid subscriber ID', 'ccsp-mailer')
);
}

if (empty($tag_ids)) {

wp_send_json_error(
__('No tags selected', 'ccsp-mailer')
);
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$added_count = 0;

foreach ($tag_ids as $tag_id) {

$exists = $wpdb->get_var($wpdb->prepare(
"SELECT id
FROM {$wpdb->prefix}ccspmailer_subscriber_tags
WHERE subscriber_id = %d
AND tag_id = %d",
$subscriber_id,
$tag_id
));

if (!$exists) {

$result = $wpdb->insert(
$wpdb->prefix . 'ccspmailer_subscriber_tags',
array(
'subscriber_id' => $subscriber_id,
'tag_id' => $tag_id,
'tagged_at' => current_time('mysql')
),
array('%d', '%d', '%s')
);

if ($result) {

$added_count++;

}
}
}

$database->log_activity(array(
'subscriber_id' => $subscriber_id,
'type' => 'subscriber_action',
'action' => 'added_to_tags',
'description' => sprintf(
'Subscriber tagged with %d tag(s) from subscriber drawer',
$added_count
),
'severity' => 'info'
));

wp_send_json_success(array(
'message' => sprintf(
/* translators: %d: Number of tags added */
_n(
'%d tag added successfully',
'%d tags added successfully',
$added_count,
'ccsp-mailer'
),
$added_count
),
'added_count' => $added_count
));

}

private function remove_subscriber_from_tag_page() {

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$subscriber_id = intval($_POST['subscriber_id'] ?? 0);
$tag_id = intval($_POST['tag_id'] ?? 0);

if (!$subscriber_id || !$tag_id) {

wp_send_json_error(
__('Invalid parameters', 'ccsp-mailer')
);
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$result = $wpdb->delete(
$wpdb->prefix . 'ccspmailer_subscriber_tags',
array(
'subscriber_id' => $subscriber_id,
'tag_id' => $tag_id
),
array('%d', '%d')
);

if ($result === false) {

wp_send_json_error(
__('Failed to remove tag from subscriber', 'ccsp-mailer')
);
}

$database->log_activity(array(
'subscriber_id' => $subscriber_id,
'type' => 'subscriber_action',
'action' => 'removed_from_tag',
'description' => 'Subscriber untagged from subscriber drawer',
'severity' => 'info'
));

wp_send_json_success(
__('Tag removed from subscriber', 'ccsp-mailer')
);
}

private function get_subscribers_stats() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$total_subscribers = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_subscribers"
));

$active_subscribers = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_subscribers WHERE status = 'active'"
));

$pending_confirmation = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_subscribers WHERE status = 'pending'"
));

$unsubscribed = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_subscribers WHERE status = 'unsubscribed'"
));

$bounced = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_subscribers WHERE status = 'bounced'"
));

$complained = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_subscribers WHERE status = 'complained'"
));

wp_send_json_success(array(
'total_subscribers' => $total_subscribers,
'active_subscribers' => $active_subscribers,
'pending_confirmation' => $pending_confirmation,
'unsubscribed' => $unsubscribed,
'bounced' => $bounced,
'complained' => $complained
));
}

private function bulk_change_status_vue_bulkaction() {

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$subscriber_ids_json = isset($_POST['subscriber_ids'])
? stripslashes($_POST['subscriber_ids'])
: '[]';

$subscriber_ids = json_decode($subscriber_ids_json, true);

$status = sanitize_text_field($_POST['status'] ?? '');

if (!is_array($subscriber_ids) || empty($subscriber_ids)) {

wp_send_json_error(
__('No subscribers selected', 'ccsp-mailer')
);
}

$allowed_statuses = array(
'active',
'pending',
'unsubscribed',
'bounced',
'complained'
);

if (!in_array($status, $allowed_statuses, true)) {

wp_send_json_error(
__('Invalid status value', 'ccsp-mailer')
);
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$subscriber_ids = array_map('intval', $subscriber_ids);
$subscriber_ids = array_filter($subscriber_ids);

if (empty($subscriber_ids)) {

wp_send_json_error(
__('No valid subscriber IDs provided', 'ccsp-mailer')
);
}

$placeholders = implode(',', array_fill(0, count($subscriber_ids), '%d'));

$existing_subscribers = $wpdb->get_results(
$wpdb->prepare(
"SELECT id, status
FROM {$wpdb->prefix}ccspmailer_subscribers
WHERE id IN ($placeholders)",
$subscriber_ids
),
ARRAY_A
);

$old_status_map = array();

foreach ($existing_subscribers as $subscriber) {

$old_status_map[intval($subscriber['id'])] = sanitize_text_field(
$subscriber['status']
);
}

$result = $wpdb->query($wpdb->prepare(
"UPDATE {$wpdb->prefix}ccspmailer_subscribers
SET status = %s,
updated_at = %s
WHERE id IN ($placeholders)",
array_merge(
array(
$status,
current_time('mysql')
),
$subscriber_ids
)
));

if ($result === false) {

wp_send_json_error(
__('Failed to update subscriber status', 'ccsp-mailer')
);
}

foreach ($subscriber_ids as $subscriber_id) {

$old_status = $old_status_map[$subscriber_id] ?? '';

if ($old_status !== $status) {

}
}

$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'type' => 'subscriber_action',
'action' => 'bulk_status_change',
'actor' => 'admin',
'description' => sprintf(
'Changed status to "%s" for %d subscriber(s)',
$status,
count($subscriber_ids)
),
'severity' => 'info',
'metadata' => array(
'subscriber_count' => count($subscriber_ids),
'new_status' => $status,
'subscriber_ids' => $subscriber_ids
)
));

$updated_count = count($subscriber_ids);

wp_send_json_success(array(
'message' => sprintf(
/* translators: %d: Number of subscribers */
__('Status updated for %d subscriber(s)', 'ccsp-mailer'),
$updated_count
),
'updated_count' => $updated_count
));

}

private function bulk_change_contact_type_vue_bulkaction() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$subscriber_ids_json = isset($_POST['subscriber_ids']) ? stripslashes($_POST['subscriber_ids']) : '[]';
$subscriber_ids = json_decode($subscriber_ids_json, true);
$contact_type = sanitize_text_field($_POST['contact_type'] ?? '');

if (!is_array($subscriber_ids) || empty($subscriber_ids)) {
wp_send_json_error(__('No subscribers selected', 'ccsp-mailer'));
}

$allowed_types = array('subscriber', 'customer', 'lead');
if (!in_array($contact_type, $allowed_types)) {
wp_send_json_error(__('Invalid contact type value', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$subscriber_ids = array_map('intval', $subscriber_ids);
$subscriber_ids = array_filter($subscriber_ids);

if (empty($subscriber_ids)) {
wp_send_json_error(__('No valid subscriber IDs provided', 'ccsp-mailer'));
}

$placeholders = implode(',', array_fill(0, count($subscriber_ids), '%d'));

$result = $wpdb->query($wpdb->prepare(
"UPDATE {$wpdb->prefix}ccspmailer_subscribers
SET contact_type = %s, updated_at = %s
WHERE id IN ($placeholders)",
array_merge(array($contact_type, current_time('mysql')), $subscriber_ids)
));

if ($result === false) {
wp_send_json_error(__('Failed to update subscriber contact type', 'ccsp-mailer'));
}

$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'type' => 'subscriber_action',
'action' => 'bulk_contact_type_change',
'actor' => 'admin',
'description' => sprintf(
'Changed contact type to "%s" for %d subscriber(s)',
$contact_type,
count($subscriber_ids)
),
'severity' => 'info',
'metadata' => array(
'subscriber_count' => count($subscriber_ids),
'new_contact_type' => $contact_type,
'subscriber_ids' => $subscriber_ids
)
));

$updated_count = count($subscriber_ids);

wp_send_json_success(array(
'message' => sprintf(
/* translators: %d: Number of subscribers */
__('Contact type updated for %d subscriber(s)', 'ccsp-mailer'),
$updated_count
),
'updated_count' => $updated_count
));

}

private function bulk_add_to_list_vue_bulkaction() {

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$subscriber_ids_json = isset($_POST['subscriber_ids'])
? stripslashes($_POST['subscriber_ids'])
: '[]';

$subscriber_ids = json_decode($subscriber_ids_json, true);

$list_id = intval($_POST['list_id'] ?? 0);

if (!is_array($subscriber_ids) || empty($subscriber_ids)) {

wp_send_json_error(
__('No subscribers selected', 'ccsp-mailer')
);
}

if ($list_id <= 0) {

wp_send_json_error(
__('Invalid list ID', 'ccsp-mailer')
);
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$subscriber_ids = array_map('intval', $subscriber_ids);
$subscriber_ids = array_filter($subscriber_ids);

if (empty($subscriber_ids)) {

wp_send_json_error(
__('No valid subscriber IDs provided', 'ccsp-mailer')
);
}

$list = $wpdb->get_row($wpdb->prepare(
"SELECT id, name
FROM {$wpdb->prefix}ccspmailer_lists
WHERE id = %d",
$list_id
));

if (!$list) {

wp_send_json_error(
__('List not found', 'ccsp-mailer')
);
}

$added_count = 0;

foreach ($subscriber_ids as $subscriber_id) {

$existing = $wpdb->get_var($wpdb->prepare(
"SELECT id
FROM {$wpdb->prefix}ccspmailer_subscriber_lists
WHERE subscriber_id = %d
AND list_id = %d",
$subscriber_id,
$list_id
));

if (!$existing) {

$result = $wpdb->insert(
$wpdb->prefix . 'ccspmailer_subscriber_lists',
array(
'subscriber_id' => $subscriber_id,
'list_id' => $list_id,
'created_at' => current_time('mysql')
),
array('%d', '%d', '%s')
);

if ($result) {

$added_count++;

}
}
}

$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'type' => 'subscriber_action',
'action' => 'bulk_add_to_list',
'actor' => 'admin',
'description' => sprintf(
'Added %d subscriber(s) to list "%s"',
$added_count,
$list->name
),
'severity' => 'info',
'metadata' => array(
'subscriber_count' => $added_count,
'list_id' => $list_id,
'list_name' => $list->name,
'subscriber_ids' => $subscriber_ids
)
));

wp_send_json_success(array(
'message' => sprintf(
/* translators: 1: Number of subscribers added, 2: Name of the list */
__('Added %1$d subscriber(s) to list "%2$s"', 'ccsp-mailer'),
$added_count,
$list->name
),
'added_count' => $added_count
));

}

private function bulk_add_tag_vue_bulkaction() {

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$subscriber_ids_json = isset($_POST['subscriber_ids'])
? stripslashes($_POST['subscriber_ids'])
: '[]';

$subscriber_ids = json_decode($subscriber_ids_json, true);

$tag_id = intval($_POST['tag_id'] ?? 0);

if (!is_array($subscriber_ids) || empty($subscriber_ids)) {

wp_send_json_error(
__('No subscribers selected', 'ccsp-mailer')
);
}

if ($tag_id <= 0) {

wp_send_json_error(
__('Invalid tag ID', 'ccsp-mailer')
);
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$subscriber_ids = array_map('intval', $subscriber_ids);
$subscriber_ids = array_filter($subscriber_ids);

if (empty($subscriber_ids)) {

wp_send_json_error(
__('No valid subscriber IDs provided', 'ccsp-mailer')
);
}

$tag = $wpdb->get_row($wpdb->prepare(
"SELECT id, name
FROM {$wpdb->prefix}ccspmailer_tags
WHERE id = %d",
$tag_id
));

if (!$tag) {

wp_send_json_error(
__('Tag not found', 'ccsp-mailer')
);
}

$added_count = 0;

foreach ($subscriber_ids as $subscriber_id) {

$existing = $wpdb->get_var($wpdb->prepare(
"SELECT id
FROM {$wpdb->prefix}ccspmailer_subscriber_tags
WHERE subscriber_id = %d
AND tag_id = %d",
$subscriber_id,
$tag_id
));

if (!$existing) {

$result = $wpdb->insert(
$wpdb->prefix . 'ccspmailer_subscriber_tags',
array(
'subscriber_id' => $subscriber_id,
'tag_id' => $tag_id,
'tagged_at' => current_time('mysql')
),
array('%d', '%d', '%s')
);

if ($result) {

$added_count++;

}
}
}

$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'type' => 'subscriber_action',
'action' => 'bulk_add_tag',
'actor' => 'admin',
'description' => sprintf(
'Added tag "%s" to %d subscriber(s)',
$tag->name,
$added_count
),
'severity' => 'info',
'metadata' => array(
'subscriber_count' => $added_count,
'tag_id' => $tag_id,
'tag_name' => $tag->name,
'subscriber_ids' => $subscriber_ids
)
));

wp_send_json_success(array(
'message' => sprintf(
/* translators: 1: Name of the tag, 2: Number of subscribers */
__('Added tag "%1$s" to %2$d subscriber(s)', 'ccsp-mailer'),
$tag->name,
$added_count
),
'added_count' => $added_count
));

}

private function bulk_delete_subscribers_vue_bulkaction() {

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$subscriber_ids_array = isset($_POST['subscribers_ids'])
? stripslashes($_POST['subscribers_ids'])
: '[]';

$subscriber_ids = json_decode($subscriber_ids_array, true);

if (!is_array($subscriber_ids) || empty($subscriber_ids)) {

wp_send_json_error(
__('No subscribers selected', 'ccsp-mailer')
);
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$subscriber_ids = array_map('intval', $subscriber_ids);
$subscriber_ids = array_filter($subscriber_ids);

if (empty($subscriber_ids)) {

wp_send_json_error(
__('No valid subscriber IDs provided', 'ccsp-mailer')
);
}

$placeholders = implode(',', array_fill(0, count($subscriber_ids), '%d'));

$subscribers_to_delete = $wpdb->get_results(
$wpdb->prepare(
"SELECT id, email
FROM {$wpdb->prefix}ccspmailer_subscribers
WHERE id IN ($placeholders)",
$subscriber_ids
),
ARRAY_A
);

$result = $wpdb->query($wpdb->prepare(
"DELETE FROM {$wpdb->prefix}ccspmailer_subscribers
WHERE id IN ($placeholders)",
$subscriber_ids
));

if ($result === false) {

wp_send_json_error(
__('Failed to delete subscribers', 'ccsp-mailer')
);

$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'type' => 'subscriber_action',
'action' => 'bulk_delete_failed',
'actor' => 'admin',
'description' => sprintf(
'Failed to delete %d subscriber(s) in bulk action',
count($subscriber_ids)
),
'severity' => 'error',
'metadata' => array(
'subscriber_count' => count($subscriber_ids),
'subscriber_ids' => $subscriber_ids,
'subscribers' => $subscribers_to_delete,
)
));

ccsp_log(
'Failed to delete subscribers in bulk action',
array(
'subscriber_count' => count($subscriber_ids),
'subscriber_ids' => $subscriber_ids,
'subscribers' => $subscribers_to_delete,
),
'error'
);

}

$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'type' => 'subscriber_action',
'action' => 'bulk_delete',
'actor' => 'admin',
'description' => sprintf(
'Deleted %d subscriber(s) in bulk action',
count($subscriber_ids)
),
'severity' => 'warning',
'metadata' => array(
'subscriber_count' => count($subscriber_ids),
'subscriber_ids' => $subscriber_ids,
'subscribers' => $subscribers_to_delete,
)
));

ccsp_log(
'Deleted subscribers in bulk action',
array(
'subscriber_count' => count($subscriber_ids),
'subscriber_ids' => $subscriber_ids,
'subscribers' => $subscribers_to_delete,
),
'warning'
);

$deleted_count = count($subscriber_ids);

wp_send_json_success(array(
'message' => sprintf(
/* translators: %d: Number of subscribers deleted */
__('Deleted %d subscriber(s)', 'ccsp-mailer'),
$deleted_count
),
'deleted_count' => $deleted_count
));

}

private function update_subscriber_status_subsdetaildrawer() {

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$subscriber_id = intval($_POST['subscriber_id'] ?? 0);
$new_status = sanitize_text_field($_POST['status'] ?? '');

if (!$subscriber_id) {

wp_send_json_error(
__('Invalid subscriber ID', 'ccsp-mailer')
);
}

$allowed_statuses = array(
'active',
'pending',
'unsubscribed',
'bounced',
'complained',
'admin_unsubscribed'
);

if (!in_array($new_status, $allowed_statuses, true)) {

wp_send_json_error(
__('Invalid status', 'ccsp-mailer')
);
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$subscriber = $wpdb->get_row($wpdb->prepare(
"SELECT *
FROM {$wpdb->prefix}ccspmailer_subscribers
WHERE id = %d",
$subscriber_id
));

if (!$subscriber) {

wp_send_json_error(
__('Subscriber not found', 'ccsp-mailer')
);
}

$old_status = sanitize_text_field($subscriber->status);

$tokens = $this->generate_subscriber_tokens($new_status);

$update_data = array(
'status' => $new_status,
'subscribe_token' => $tokens['subscribe_token'],
'unsubscribe_token' => $tokens['unsubscribe_token'],
'manage_preferences_token' => $tokens['manage_preferences_token'],
'updated_at' => current_time('mysql')
);

if ($new_status === 'active') {

$update_data['confirmed_at'] = current_time('mysql');
$update_data['referrer'] = 'admin_activated';
$update_data['unsubscribed_at'] = null;
}

if (
in_array(
$new_status,
array('unsubscribed', 'admin_unsubscribed'),
true
)
&& empty($subscriber->unsubscribed_at)
) {

$update_data['unsubscribed_at'] = current_time('mysql');
$update_data['referrer'] = 'admin_unsubscribed';
}

$result = $wpdb->update(
$wpdb->prefix . 'ccspmailer_subscribers',
$update_data,
array(
'id' => $subscriber_id
)
);

if ($result === false) {

wp_send_json_error(
__('Failed to update subscriber status', 'ccsp-mailer')
);
}

if ($old_status !== $new_status) {

}

$database->log_activity(array(
'subscriber_id' => $subscriber_id,
'actor' => wp_get_current_user()->user_login,
'action' => 'update_subscriber_status',
'description' => sprintf(
'Subscriber status changed from %s to %s',
$old_status,
$new_status
),
'type' => 'subscriber_action',
'severity' => 'info',
'metadata' => array(
'old_status' => $old_status,
'new_status' => $new_status
)
));

wp_send_json_success(array(
'message' => __('Status updated successfully', 'ccsp-mailer'),
'tokens' => $tokens
));
}

private function update_subscriber_contact_type_subsdetaildrawer() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$subscriber_id = intval($_POST['subscriber_id'] ?? 0);
$new_contact_type = sanitize_text_field($_POST['contact_type'] ?? '');

if (!$subscriber_id) {
wp_send_json_error(__('Invalid subscriber ID', 'ccsp-mailer'));
}

$allowed_types = array('subscriber', 'customer', 'lead', 'vip' , 'manager', 'accountant', );
if (!in_array($new_contact_type, $allowed_types)) {
wp_send_json_error(__('Invalid contact type', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$subscriber = $wpdb->get_row($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_subscribers WHERE id = %d",
$subscriber_id
));

if (!$subscriber) {
wp_send_json_error(__('Subscriber not found', 'ccsp-mailer'));
}

$result = $wpdb->update(
$wpdb->prefix . 'ccspmailer_subscribers',
array(
'contact_type' => $new_contact_type,
'updated_at' => current_time('mysql')
),
array('id' => $subscriber_id)
);

if ($result === false) {
wp_send_json_error(__('Failed to update contact type', 'ccsp-mailer'));
}

$database->log_activity(array(
'subscriber_id' => $subscriber_id,
'actor' => wp_get_current_user()->user_login,
'action' => 'update_subscriber_contact_type',
'description' => sprintf('Subscriber contact type changed from %s to %s', $subscriber->contact_type, $new_contact_type),
'type' => 'subscriber_action',
'severity' => 'info',
'metadata' => array(
'old_contact_type' => $subscriber->contact_type,
'new_contact_type' => $new_contact_type
)
));

wp_send_json_success(array(
'message' => __('Contact type updated successfully', 'ccsp-mailer')
));
}

private function generate_subscriber_tokens($status) {
$tokens = array(
'subscribe_token' => '',
'unsubscribe_token' => '',
'manage_preferences_token' => ''
);

switch ($status) {
case 'pending':

$tokens['subscribe_token'] = bin2hex(random_bytes(32));
$tokens['unsubscribe_token'] = bin2hex(random_bytes(32));
$tokens['manage_preferences_token'] = bin2hex(random_bytes(32));
break;

case 'active':
case 'subscribed':

$tokens['subscribe_token'] = '';
$tokens['unsubscribe_token'] = bin2hex(random_bytes(32));
$tokens['manage_preferences_token'] = bin2hex(random_bytes(32));
break;

case 'unsubscribed':
case 'admin_unsubscribed':

$tokens['subscribe_token'] = '';
$tokens['unsubscribe_token'] = '';
$tokens['manage_preferences_token'] = '';
break;

case 'bounced':
case 'complained':

return null;
}

return $tokens;
}

private function update_subscriber_personal_info_subsdetaildrawer() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$subscriber_id = intval($_POST['subscriber_id'] ?? 0);
if (!$subscriber_id) {
wp_send_json_error(__('Invalid subscriber ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$subscriber = $wpdb->get_row($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_subscribers WHERE id = %d",
$subscriber_id
));

if (!$subscriber) {
wp_send_json_error(__('Subscriber not found', 'ccsp-mailer'));
}

$update_data = array(
'prefix' => sanitize_text_field($_POST['prefix'] ?? ''),
'first_name' => sanitize_text_field($_POST['first_name'] ?? ''),
'last_name' => sanitize_text_field($_POST['last_name'] ?? ''),
'phone' => sanitize_text_field($_POST['phone'] ?? ''),
'date_of_birth' => !empty($_POST['dob']) ? sanitize_text_field($_POST['dob']) : null,
'updated_at' => current_time('mysql')
);

$result = $wpdb->update(
$wpdb->prefix . 'ccspmailer_subscribers',
$update_data,
array('id' => $subscriber_id)
);

if ($result === false) {
wp_send_json_error(__('Failed to update personal information', 'ccsp-mailer'));
}

$database->log_activity(array(
'subscriber_id' => $subscriber_id,
'actor' => wp_get_current_user()->user_login,
'action' => 'update_subscriber_personal_info',
'description' => sprintf(
'Subscriber personal information updated: %s %s → %s %s',
$subscriber->first_name,
$subscriber->last_name,
$update_data['first_name'],
$update_data['last_name']
),
'type' => 'subscriber_action',
'severity' => 'info',
'metadata' => array(
'field_changes' => array(
'prefix' => array('old' => $subscriber->prefix, 'new' => $update_data['prefix']),
'first_name' => array('old' => $subscriber->first_name, 'new' => $update_data['first_name']),
'last_name' => array('old' => $subscriber->last_name, 'new' => $update_data['last_name']),
'phone' => array('old' => $subscriber->phone, 'new' => $update_data['phone']),
'dob' => array('old' => $subscriber->dob, 'new' => $update_data['dob'])
)
)
));

wp_send_json_success(array(
'message' => __('Personal information updated successfully', 'ccsp-mailer'),
'subscriber' => $update_data
));
}

private function update_subscriber_address_info_subsdetaildrawer() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$subscriber_id = intval($_POST['subscriber_id'] ?? 0);
if (!$subscriber_id) {
wp_send_json_error(__('Invalid subscriber ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$subscriber = $wpdb->get_row($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_subscribers WHERE id = %d",
$subscriber_id
));

if (!$subscriber) {
wp_send_json_error(__('Subscriber not found', 'ccsp-mailer'));
}

$update_data = array(
'address_line_1' => sanitize_text_field($_POST['address_line_1'] ?? ''),
'address_line_2' => sanitize_text_field($_POST['address_line_2'] ?? ''),
'city' => sanitize_text_field($_POST['city'] ?? ''),
'state' => sanitize_text_field($_POST['state'] ?? ''),
'postal_code' => sanitize_text_field($_POST['postal_code'] ?? ''),
'country' => sanitize_text_field($_POST['country'] ?? ''),
'updated_at' => current_time('mysql')
);

$result = $wpdb->update(
$wpdb->prefix . 'ccspmailer_subscribers',
$update_data,
array('id' => $subscriber_id)
);

if ($result === false) {
wp_send_json_error(__('Failed to update address information', 'ccsp-mailer'));
}

$database->log_activity(array(
'subscriber_id' => $subscriber_id,
'actor' => wp_get_current_user()->user_login,
'action' => 'update_subscriber_address_info',
'description' => sprintf(
'Subscriber address updated: %s → %s',
$subscriber->city,
$update_data['city']
),
'type' => 'subscriber_action',
'severity' => 'info',
'metadata' => array(

'address_line_1' => array('old' => $subscriber->address_line_1, 'new' => $update_data['address_line_1']),
'address_line_2' => array('old' => $subscriber->address_line_2, 'new' => $update_data['address_line_2']),
'city' => array('old' => $subscriber->city, 'new' => $update_data['city']),
'state' => array('old' => $subscriber->state, 'new' => $update_data['state']),
'postal_code' => array('old' => $subscriber->postal_code, 'new' => $update_data['postal_code']),
'country' => array('old' => $subscriber->country, 'new' => $update_data['country'])

)
));

wp_send_json_success(array(
'message' => __('Address information updated successfully', 'ccsp-mailer'),
'address' => array(
'line1' => $update_data['address_line_1'],
'line2' => $update_data['address_line_2'],
'city' => $update_data['city'],
'state' => $update_data['state'],
'zip' => $update_data['postal_code'],
'country' => $update_data['country']
)
));
}

private function send_double_optin_confirmation_email() {
$subscriber_id = isset($_POST['subscriber_id']) ? intval($_POST['subscriber_id']) : 0;
if (!$subscriber_id) {
wp_send_json_error(__('Invalid subscriber.', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$subscriber = $database->get_subscriber_by_id($subscriber_id);

if (!$subscriber) {
wp_send_json_error(__('Subscriber not found.', 'ccsp-mailer'));
}

if ($subscriber->status !== 'pending') {
wp_send_json_error(__('Subscriber is not pending confirmation.', 'ccsp-mailer'));
}

$email_to = $subscriber->email;
$email_subject = $database->get_setting_op('double_optin_subject', __('Please confirm your Email!', 'ccsp-mailer'));
$email_preheader = $database->get_setting_op('double_optin_preheader', '');
$email_body = $database->get_setting_op('double_optin_body', __('Please confirm your subscription by clicking the link in the email.', 'ccsp-mailer'));

$publicClass = new CCSP_Mailer_Public();

$publicClass->send_confirmation_email_with_settings_meta(
$subscriber_id,
$email_to,
$email_subject,
$email_preheader,
$email_body
);

;

wp_send_json_success(__('Confirmation email resent to subscriber.', 'ccsp-mailer'));
}

private function send_manual_email_to_subscriber() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$subscriber_id = absint($_POST['subscriber_id'] ?? 0);
$email_to = sanitize_email($_POST['email_to'] ?? '');
$email_subject = wp_unslash($_POST['subject'] ?? '');
$email_preheader = wp_unslash($_POST['preheader'] ?? '');
$email_body = wp_unslash($_POST['email_body'] ?? '');
$reply_to_email = sanitize_email($_POST['reply_to_email'] ?? '');

$cc_emails = array_filter(array_map('sanitize_email', preg_split('/[,\n]+/', (string) ($_POST['cc_emails'] ?? ''))));
$bcc_emails = array_filter(array_map('sanitize_email', preg_split('/[,\n]+/', (string) ($_POST['bcc_emails'] ?? ''))));

if (!is_email($email_to)) {
wp_send_json_error(__('Invalid recipient email address.', 'ccsp-mailer'));
}

if (empty($email_subject)) {
wp_send_json_error(__('Please enter a subject line.', 'ccsp-mailer'));
}

if (empty($email_body)) {
wp_send_json_error(__('Please enter email content.', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();

$subscriber = null;
if ($subscriber_id) {
$subscriber = $database->get_subscriber_by_id($subscriber_id);
if ($subscriber && !empty($subscriber->email)) {
$email_to = sanitize_email($subscriber->email);
}
}

$email_hash = md5(uniqid($subscriber_id . '_' . $email_to . '_' . microtime(true), true));

if (!class_exists('CCSP_Mailer')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp-mailer.php';
}
$ccsp_mailer = new CCSP_Mailer();

$email_subject = $ccsp_mailer->replace_merge_tags($email_subject, $subscriber_id, $email_hash);
$email_preheader = $ccsp_mailer->replace_merge_tags($email_preheader, $subscriber_id, $email_hash);
$email_body = $ccsp_mailer->replace_merge_tags($email_body, $subscriber_id, $email_hash);

$email_subject_clean = wp_strip_all_tags($email_subject);
$email_preheader_clean = wp_strip_all_tags($email_preheader);

$daily_limit = intval($database->get_setting_op('email_daily_limit', 0));
$used_today = intval($database->get_setting_op('email_quota_used_today', 0));
if ($daily_limit > 0 && $used_today >= $daily_limit) {
$database->log_activity(array(
'subscriber_id' => $subscriber_id ?: null,
'actor' => 'Admin',
'action' => 'manual_email_quota_exhausted',
'description' => 'Attempt to send manual email but daily quota exhausted.',
'metadata' => array(
'to' => $email_to,
'daily_limit' => $daily_limit,
'used_today' => $used_today
),
'type' => 'system_event',
'severity' => 'warning'
));
wp_send_json_error(__('Email quota exhausted for today.', 'ccsp-mailer'));
}

$email_data = (object) array(
'email_to' => $email_to,
'email_subject' => $email_subject_clean,
'email_body' => $email_body,
'email_preheader' => $email_preheader_clean,
'email_cc' => $cc_emails,
'email_bcc' => $bcc_emails,
'email_reply_to' => $reply_to_email,
'metadata' => array(
'manual_send' => true,
'admin_user' => get_current_user_id(),
'email_hash' => $email_hash
)
);

$email_sender = new CCSP_Mailer_Email_Sender();
$result = $email_sender->send_email($email_data);

if ($result && is_array($result) && !empty($result['success'])) {

try {
$database->save_setting_op('email_quota_used_today', $used_today + 1);
} catch (Exception $e) {

$database->log_activity(array(
'subscriber_id' => $subscriber_id ?: null,
'actor' => 'System',
'action' => 'manual_email_quota_update_failed',
'description' => 'Failed to increment email_quota_used_today after manual send: ' . $e->getMessage(),
'metadata' => array('to' => $email_to),
'type' => 'system_event',
'severity' => 'warning'
));
}

$display_name = wp_get_current_user()->display_name;

$database->log_activity(array(
'subscriber_id' => $subscriber_id ?: null,
'actor' => $display_name,
'action' => 'manual_email_sent',
'description' => 'Manual email sent by admin.',
'metadata' => array(
'to' => $email_to,
'subject' => $email_subject_clean,
'preheader' => $email_preheader_clean,
'result' => $result
),
'type' => 'manual_send',
'severity' => 'info'
));

wp_send_json_success(array('message' => __('Email sent successfully.', 'ccsp-mailer')));
}

$error_msg = (is_array($result) && !empty($result['error'])) ? $result['error'] : __('Failed to send email. Check your email settings.', 'ccsp-mailer');

$database->log_activity(array(
'subscriber_id' => $subscriber_id ?: null,
'actor' => $display_name,
'action' => 'manual_email_failed',
'description' => 'Manual email send failed.',
'metadata' => array(
'to' => $email_to,
'subject' => wp_strip_all_tags($email_subject),
'error' => $error_msg,
'result' => $result
),
'type' => 'manual_send',
'severity' => 'error'
));

wp_send_json_error($error_msg);
}

private function get_subscriber_crm_data() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$subscriber_id = absint($_POST['subscriber_id'] ?? 0);
if (!$subscriber_id) {
wp_send_json_error(__('Invalid subscriber ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();
$prefix = $wpdb->prefix;

$subscriber = $wpdb->get_row(
$wpdb->prepare(
"SELECT id, email, prefix, first_name, last_name, company_ids, contact_owner, status
FROM {$prefix}ccspmailer_subscribers WHERE id = %d LIMIT 1",
$subscriber_id
),
ARRAY_A
);

$crm = $wpdb->get_row(
$wpdb->prepare("SELECT * FROM {$prefix}ccspmailer_subscriber_crm WHERE subscriber_id = %d LIMIT 1", $subscriber_id),
ARRAY_A
);

$company = null;
if (!empty($subscriber['company_id'])) {
$company = $wpdb->get_row(
$wpdb->prepare("SELECT id, company_name, website, email, phone, industry, company_status FROM {$prefix}ccspmailer_companies WHERE id = %d LIMIT 1", $subscriber['company_id']),
ARRAY_A
);
}

$notes = $wpdb->get_results(
$wpdb->prepare(
"SELECT id, author_user_id, note_title, note_content, note_type, source, created_at
FROM {$prefix}ccspmailer_notes
WHERE entity_type = 'subscriber' AND entity_id = %d
ORDER BY created_at DESC
LIMIT 10",
$subscriber_id
),
ARRAY_A
);

$data = array(

'subscriber_id' => $subscriber['id'] ?? 0,
'email' => $subscriber['email'] ?? '',
'first_name' => $subscriber['first_name'] ?? '',
'last_name' => $subscriber['last_name'] ?? '',
'company' => $company,

'lifecycle_stage' => $crm['lifecycle_stage'] ?? ($crm['lead_status'] ?? 'lead'),
'lead_status' => $crm['lead_status'] ?? 'new',
'lead_score' => isset($crm['lead_score']) ? (int)$crm['lead_score'] : 0,
'lead_priority' => $crm['lead_priority'] ?? 'medium',
'lead_temperature' => $crm['lead_temperature'] ?? 'cold',
'lead_source' => $crm['lead_source'] ?? null,
'potential_revenue' => isset($crm['potential_revenue']) ? floatval($crm['potential_revenue']) : 0.0,
'probability' => isset($crm['probability']) ? (int)$crm['probability'] : 0,
'expected_close_date' => !empty($crm['expected_close_date']) ? $crm['expected_close_date'] : null,

'company_position' => $crm['company_position'] ?? null,
'department' => $crm['department'] ?? null,
'decision_role' => $crm['decision_role'] ?? 'unknown',
'preferred_contact_channel' => $crm['preferred_contact_channel'] ?? 'email',
'preferred_contact_time' => $crm['preferred_contact_time'] ?? null,
'communication_status' => $crm['communication_status'] ?? 'active',

'next_followup_at' => $crm['next_followup_at'] ?? null,
'last_followup_at' => $crm['last_followup_at'] ?? null,
'next_action' => $crm['next_action'] ?? null,
'next_action_due_at' => $crm['next_action_due_at'] ?? null,

'health_score' => isset($crm['health_score']) ? (int)$crm['health_score'] : 100,
'satisfaction_score' => isset($crm['satisfaction_score']) ? (int)$crm['satisfaction_score'] : null,
'churn_risk' => $crm['churn_risk'] ?? 'low',
'is_vip' => !empty($crm['is_vip']) ? 1 : 0,
'is_blacklisted' => !empty($crm['is_blacklisted']) ? 1 : 0,

'ai_sentiment' => $crm['ai_sentiment'] ?? 'unknown',
'ai_next_best_action' => $crm['ai_next_best_action'] ?? null,
'ai_summary' => $crm['ai_summary'] ?? null,

'custom_status' => $crm['custom_status'] ?? ($crm['crm_status'] ?? null),

'raw_crm' => $crm,
'notes' => $notes,
);

wp_send_json_success($data);
}

private function save_subscriber_crm_data() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$subscriber_id = absint($_POST['subscriber_id'] ?? 0);
$crm_json = wp_unslash($_POST['crm_data'] ?? '');

if (!$subscriber_id || empty($crm_json)) {
wp_send_json_error(__('Invalid input', 'ccsp-mailer'));
}

$crm_array = json_decode($crm_json, true);
if (json_last_error() !== JSON_ERROR_NONE || !is_array($crm_array)) {
wp_send_json_error(__('Invalid CRM payload', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();
$prefix = $wpdb->prefix;

$allowed = array(
'lifecycle_stage','lead_status','lead_score','lead_priority','lead_temperature','lead_source',
'potential_revenue','probability','expected_close_date','company_position','department',
'decision_role','preferred_contact_channel','preferred_contact_time','communication_status',
'next_followup_at','last_followup_at','next_action','next_action_due_at','health_score',
'satisfaction_score','churn_risk','is_vip','is_blacklisted','ai_sentiment','ai_next_best_action',
'ai_summary','custom_status','crm_status','internal_reference'
);

$to_save = array();
foreach ($allowed as $k) {
if (array_key_exists($k, $crm_array)) {
$to_save[$k] = $crm_array[$k];
}
}
$to_save['updated_at'] = current_time('mysql');

$exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$prefix}ccspmailer_subscriber_crm WHERE subscriber_id = %d LIMIT 1", $subscriber_id));

if ($exists) {

$updated = $wpdb->update(
"{$prefix}ccspmailer_subscriber_crm",
$to_save,
array('subscriber_id' => $subscriber_id),
null,
null
);
if ($updated === false) {
wp_send_json_error(__('Failed to update CRM data', 'ccsp-mailer'));
}
} else {

$to_save['subscriber_id'] = $subscriber_id;
$to_save['created_at'] = current_time('mysql');
$inserted = $wpdb->insert("{$prefix}ccspmailer_subscriber_crm", $to_save);
if ($inserted === false) {
wp_send_json_error(__('Failed to save CRM data', 'ccsp-mailer'));
}
}

wp_send_json_success(__('CRM data saved successfully', 'ccsp-mailer'));
}

private function get_companies_for_subscriber() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$subscriber_id = absint($_POST['subscriber_id'] ?? 0);
if (!$subscriber_id) {
wp_send_json_error(__('Invalid subscriber ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();
$prefix = $wpdb->prefix;

$sub = $wpdb->get_row(
$wpdb->prepare("SELECT company_ids FROM {$prefix}ccspmailer_subscribers WHERE id = %d LIMIT 1", $subscriber_id),
ARRAY_A
);

$company_ids = array();
if (!empty($sub['company_ids'])) {
$decoded = json_decode($sub['company_ids'], true);
if (is_array($decoded)) {
foreach ($decoded as $v) $company_ids[] = (int)$v;
}
}
if (!empty($sub['company_id']) && (int)$sub['company_id'] > 0) {
$company_ids[] = (int)$sub['company_id'];
}
$company_ids = array_values(array_unique(array_filter($company_ids)));

if (empty($company_ids)) {
wp_send_json_success(array('companies' => array()));
}

$in = implode(',', array_map('intval', $company_ids));
$companies = $wpdb->get_results("SELECT id, company_name, legal_name, logo_url, icon_url, company_status, lifecycle_stage, annual_revenue, employee_count, founded_year, website, email, phone, industry, business_type, tax_id, registration_number, internal_reference, health_score, ai_summary, ai_sentiment, description, social_profiles FROM {$prefix}ccspmailer_companies WHERE id IN ($in)", ARRAY_A);

foreach ($companies as &$comp) {
$cid = (int)$comp['id'];
$related = $wpdb->get_results(
$wpdb->prepare(
"SELECT id, CONCAT(prefix, ' ', first_name, ' ', last_name) AS name, email
FROM {$prefix}ccspmailer_subscribers
WHERE company_ids = %d OR (company_ids IS NOT NULL AND JSON_CONTAINS(company_ids, %s))
ORDER BY subscribed_at DESC
LIMIT 20",
$cid,
json_encode($cid)
),
ARRAY_A
);
$comp['related_subscribers'] = $related ?: array();

if (!empty($comp['social_profiles'])) {
$decoded = json_decode($comp['social_profiles'], true);
$comp['social_profiles'] = $decoded === null ? $comp['social_profiles'] : $decoded;
}
}

wp_send_json_success(array('companies' => $companies));
}

private function get_company_data() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$company_id = absint($_POST['company_id'] ?? 0);
if (!$company_id) {
wp_send_json_error(__('Invalid company ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();
$prefix = $wpdb->prefix;

$comp = $wpdb->get_row(
$wpdb->prepare("SELECT * FROM {$prefix}ccspmailer_companies WHERE id = %d LIMIT 1", $company_id),
ARRAY_A
);

if (!$comp) {
wp_send_json_error(__('Company not found', 'ccsp-mailer'));
}

if (!empty($comp['social_profiles'])) {
$decoded = json_decode($comp['social_profiles'], true);
$comp['social_profiles'] = $decoded === null ? $comp['social_profiles'] : $decoded;
}

wp_send_json_success($comp);
}

private function save_company_media() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$company_id = absint($_POST['company_id'] ?? 0);
$field = sanitize_text_field($_POST['field'] ?? '');
$url = esc_url_raw($_POST['url'] ?? '');

if (!$company_id || empty($field) || empty($url)) {
wp_send_json_error(__('Invalid input', 'ccsp-mailer'));
}

$allowed = array('logo_url', 'icon_url');
if (!in_array($field, $allowed, true)) {
wp_send_json_error(__('Invalid media field', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();
$prefix = $wpdb->prefix;

$updated = $wpdb->update(
"{$prefix}ccspmailer_companies",
array($field => $url, 'updated_at' => current_time('mysql')),
array('id' => $company_id),
null,
null
);

if ($updated === false) {
wp_send_json_error(__('Failed to update company media', 'ccsp-mailer'));
}

wp_send_json_success(__('Company media updated', 'ccsp-mailer'));
}

private function save_company_data() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$company_id = absint($_POST['company_id'] ?? 0);
$company_json = wp_unslash($_POST['company_data'] ?? '');

if (!$company_id || empty($company_json)) {
wp_send_json_error(__('Invalid input', 'ccsp-mailer'));
}

$company = json_decode($company_json, true);
if (json_last_error() !== JSON_ERROR_NONE || !is_array($company)) {
wp_send_json_error(__('Invalid company payload', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();
$prefix = $wpdb->prefix;

$allowed = array(
'company_name','legal_name','website','email','phone','industry','business_type','company_size',
'annual_revenue','employee_count','tax_id','registration_number','founded_year','description',
'logo_url','icon_url','owner_user_id','account_manager_user_id','parent_company_id',
'company_status','lifecycle_stage','lead_source','internal_reference',
'lead_score','health_score','is_customer','is_partner','is_vendor','is_blacklisted',
'street_address_1','street_address_2','city','state','postal_code','country','country_code',
'timezone','preferred_currency','ai_summary','ai_sentiment','social_profiles'
);

$to_save = array();
foreach ($allowed as $k) {
if (array_key_exists($k, $company)) {

if ($k === 'social_profiles' && is_array($company[$k])) {
$to_save[$k] = wp_json_encode($company[$k]);
} else {
$to_save[$k] = $company[$k];
}
}
}
if (empty($to_save)) {
wp_send_json_error(__('Nothing to update', 'ccsp-mailer'));
}
$to_save['updated_at'] = current_time('mysql');

$updated = $wpdb->update("{$prefix}ccspmailer_companies", $to_save, array('id' => $company_id), null, null);
if ($updated === false) {
wp_send_json_error(__('Failed to update company', 'ccsp-mailer'));
}

wp_send_json_success(__('Company updated successfully', 'ccsp-mailer'));
}

private function get_subscriber_notes_new() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$subscriber_id = intval($_POST['subscriber_id'] ?? 0);
if (!$subscriber_id) {
wp_send_json_error(__('Invalid subscriber ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$notes = $wpdb->get_results($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_notes
WHERE entity_type = %s
AND entity_id = %d
AND deleted = 0
ORDER BY is_pinned DESC, created_at DESC",
'subscriber',
$subscriber_id
), ARRAY_A);

$formatted = array();
foreach ($notes as $note) {
$comments = json_decode($note['comments'] ?? '[]', true);
if (!is_array($comments)) {
$comments = array();
}

$author_user_id = intval($note['author_user_id'] ?? 0);
$author = $author_user_id > 0 ? get_user_by('id', $author_user_id) : null;
$author_name = $author ? $author->display_name : 'System';

$formatted[] = array(
'id' => intval($note['id']),
'note_title' => stripslashes($note['note_title'] ?? ''),
'note_content' => stripslashes($note['note_content'] ?? ''),
'note_excerpt' => stripslashes($note['note_excerpt'] ?? ''),
'note_type' => $note['note_type'] ?? 'general',
'priority' => $note['priority'] ?? 'normal',
'is_pinned' => intval($note['is_pinned']),
'author' => $author_name,
'created_at' => $note['created_at'] ?? current_time('mysql'),
'updated_at' => $note['updated_at'] ?? current_time('mysql'),
'comments' => $comments
);
}

wp_send_json_success(array('notes' => $formatted));
}

private function save_subscriber_note_new() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$subscriber_id = intval($_POST['subscriber_id'] ?? 0);
$note_title = sanitize_text_field($_POST['note_title'] ?? '');
$note_content = wp_kses_post($_POST['note_content'] ?? '');
$note_type = sanitize_text_field($_POST['note_type'] ?? 'general');
$priority = sanitize_text_field($_POST['note_priority'] ?? 'normal');
$is_pinned = intval($_POST['is_pinned'] ?? 0);

if (!$subscriber_id) {
wp_send_json_error(__('Invalid subscriber ID', 'ccsp-mailer'));
}

if (empty($note_content)) {
wp_send_json_error(__('Note content cannot be empty', 'ccsp-mailer'));
}

$current_user = wp_get_current_user();
$comment_json = wp_json_encode(array());
$note_excerpt = wp_trim_words(wp_strip_all_tags($note_content), 25, '...');

global $wpdb;

$result = $wpdb->insert(
$wpdb->prefix . 'ccspmailer_notes',
array(
'entity_type' => 'subscriber',
'entity_id' => $subscriber_id,
'author_user_id' => intval($current_user->ID),
'note_title' => $note_title,
'note_content' => $note_content,
'note_excerpt' => $note_excerpt,
'note_type' => $note_type,
'source' => 'manual',
'visibility' => 'private',
'priority' => $priority,
'comments' => $comment_json,
'is_pinned' => $is_pinned,
'deleted' => 0,
'created_at' => current_time('mysql'),
'updated_at' => current_time('mysql')
),
array(
'%s','%d','%d','%s','%s','%s','%s','%s','%s','%s','%d','%d','%s','%s'
)
);

if ($result === false) {
wp_send_json_error(__('Failed to save note', 'ccsp-mailer'));
}

wp_send_json_success(array(
'message' => __('Note saved successfully', 'ccsp-mailer'),
'note_id' => intval($wpdb->insert_id)
));
}

private function delete_subscriber_note_new() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$subscriber_id = intval($_POST['subscriber_id'] ?? 0);
$note_id = intval($_POST['note_id'] ?? 0);

if (!$subscriber_id || !$note_id) {
wp_send_json_error(__('Invalid parameters', 'ccsp-mailer'));
}

global $wpdb;

$result = $wpdb->update(
$wpdb->prefix . 'ccspmailer_notes',
array(
'deleted' => 1,
'updated_at' => current_time('mysql')
),
array(
'id' => $note_id,
'entity_type' => 'subscriber',
'entity_id' => $subscriber_id
),
array('%d', '%s', '%d'),
array('%d', '%s', '%d')
);

if ($result === false) {
wp_send_json_error(__('Failed to delete note', 'ccsp-mailer'));
}

wp_send_json_success(array('message' => __('Note deleted successfully', 'ccsp-mailer')));
}

private function toggle_subscriber_note_pin() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$subscriber_id = intval($_POST['subscriber_id'] ?? 0);
$note_id = intval($_POST['note_id'] ?? 0);
$is_pinned = intval($_POST['is_pinned'] ?? 0);

if (!$subscriber_id || !$note_id) {
wp_send_json_error(__('Invalid parameters', 'ccsp-mailer'));
}

global $wpdb;
$result = $wpdb->update(
$wpdb->prefix . 'ccspmailer_notes',
array(
'is_pinned' => $is_pinned,
'updated_at' => current_time('mysql')
),
array(
'id' => $note_id,
'entity_type' => 'subscriber',
'entity_id' => $subscriber_id,
'deleted' => 0
),
array('%d', '%s', '%d', '%d'),
array('%d', '%s', '%d', '%d')
);

if ($result === false) {
wp_send_json_error(__('Failed to update note pin status', 'ccsp-mailer'));
}

wp_send_json_success(array('is_pinned' => $is_pinned));
}

private function add_subscriber_note_comment() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$subscriber_id = intval($_POST['subscriber_id'] ?? 0);
$note_id = intval($_POST['note_id'] ?? 0);
$comment_content = sanitize_textarea_field($_POST['comment_content'] ?? '');

if (!$subscriber_id || !$note_id || empty($comment_content)) {
wp_send_json_error(__('Invalid parameters', 'ccsp-mailer'));
}

global $wpdb;
$note = $wpdb->get_row($wpdb->prepare(
"SELECT comments FROM {$wpdb->prefix}ccspmailer_notes
WHERE id = %d
AND entity_type = %s
AND entity_id = %d
AND deleted = 0
LIMIT 1",
$note_id,
'subscriber',
$subscriber_id
), ARRAY_A);

if (!$note) {
wp_send_json_error(__('Note not found', 'ccsp-mailer'));
}

$comments = json_decode($note['comments'] ?? '[]', true);
if (!is_array($comments)) {
$comments = array();
}

$current_user = wp_get_current_user();
$comments[] = array(
'author' => $current_user->display_name ?: 'Admin',
'author_user_id' => intval($current_user->ID),
'content' => $comment_content,
'date' => current_time('mysql')
);

global $wpdb;

$result = $wpdb->update(
$wpdb->prefix . 'ccspmailer_notes',
array(
'comments' => wp_json_encode($comments),
'updated_at' => current_time('mysql')
),
array(
'id' => $note_id,
'entity_type' => 'subscriber',
'entity_id' => $subscriber_id
),
array('%s', '%s'),
array('%d', '%s', '%d')
);

if ($result === false) {
wp_send_json_error(__('Failed to save comment', 'ccsp-mailer'));
}

wp_send_json_success(array('comments' => $comments));
}

private function delete_list() {
$list_id = intval($_POST['list_id']);
if (!$list_id) {
wp_send_json_error(__('Invalid list ID', 'ccsp-mailer'));
}
global $wpdb;

$wpdb->delete($wpdb->prefix . 'ccspmailer_subscriber_lists', array('list_id' => $list_id));

$result = $wpdb->delete($wpdb->prefix . 'ccspmailer_lists', array('id' => $list_id));
if ($result) {
wp_send_json_success(__('List deleted successfully', 'ccsp-mailer'));
} else {
wp_send_json_error(__('Failed to delete list', 'ccsp-mailer'));
}
}

private function get_list() {
$list_id = intval($_POST['list_id']);
if (!$list_id) {
wp_send_json_error(__('Invalid list ID', 'ccsp-mailer'));
}
$database = new CCSP_Mailer_Database();
$list = $database->get_wpdb()->get_row(
$database->get_wpdb()->prepare(
"SELECT * FROM {$database->get_wpdb()->prefix}ccspmailer_lists WHERE id = %d",
$list_id
)
);
if ($list) {
wp_send_json_success($list);
} else {
wp_send_json_error(__('List not found', 'ccsp-mailer'));
}
}

private function get_list_subscribers() {
$list_id = intval($_POST['list_id']);
if (!$list_id) {
wp_send_json_error(__('Invalid list ID', 'ccsp-mailer'));
}
$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();
$subs = $wpdb->get_results(
$wpdb->prepare(
"SELECT s.id, s.first_name, s.last_name, s.email, sl.list_id, s.status, s.subscribed_at
FROM {$wpdb->prefix}ccspmailer_subscribers s
INNER JOIN {$wpdb->prefix}ccspmailer_subscriber_lists sl ON s.id = sl.subscriber_id
WHERE sl.list_id = %d
ORDER BY s.first_name, s.last_name",
$list_id
)
);
wp_send_json_success($subs);
}

private function remove_subscriber_from_list() {

$subscriber_id = intval($_POST['subscriber_id']);
$list_id = intval($_POST['list_id']);

if (!$subscriber_id || !$list_id) {

wp_send_json_error(
__('Invalid data', 'ccsp-mailer')
);
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$result = $wpdb->delete(
$wpdb->prefix . 'ccspmailer_subscriber_lists',
array(
'subscriber_id' => $subscriber_id,
'list_id' => $list_id
)
);

if ($result) {

wp_send_json_success(
__('Subscriber removed from list', 'ccsp-mailer')
);

} else {

wp_send_json_error(
__('Failed to remove subscriber', 'ccsp-mailer')
);
}
}

private function get_all_active_subscribers() {
$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();
$subs = $wpdb->get_results(
"SELECT id, first_name, last_name, email FROM {$wpdb->prefix}ccspmailer_subscribers WHERE status = 'active' ORDER BY first_name, last_name"
);
wp_send_json_success($subs);
}

private function add_subscribers_to_list() {

$list_id = intval($_POST['list_id']);

$subscriber_ids = isset($_POST['subscriber_ids'])
? (array) $_POST['subscriber_ids']
: array();

$subscriber_ids = array_map('intval', $subscriber_ids);

if (!$list_id || empty($subscriber_ids)) {

wp_send_json_error(
__('Invalid data', 'ccsp-mailer')
);
}

$database = new CCSP_Mailer_Database();

foreach ($subscriber_ids as $sid) {

$result = $database->add_subscriber_to_list(
$sid,
$list_id
);

if ($result) {

}
}

wp_send_json_success(
__('Subscribers added to list', 'ccsp-mailer')
);
}

private function create_list() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$name = sanitize_text_field($_POST['list_name']);
$description = sanitize_textarea_field($_POST['list_description'] ?? '');
$type = sanitize_text_field($_POST['type'] ?? 'list');
$visibility = sanitize_text_field($_POST['visibility'] ?? 'private');
$color = sanitize_hex_color($_POST['color'] ?? '');
$slug = sanitize_title($_POST['slug'] ?? '');
$conditions = sanitize_textarea_field($_POST['conditions'] ?? '');

if (empty($name)) {
wp_send_json_error(__('List name is required', 'ccsp-mailer'));
}

if (empty($slug)) {
$slug = sanitize_title($name).'-'.time();
}

$database = new CCSP_Mailer_Database();
$existing = $database->get_wpdb()->get_var($database->get_wpdb()->prepare(
"SELECT id FROM {$database->get_wpdb()->prefix}ccspmailer_lists WHERE slug = %s",
$slug
));

if ($existing) {
wp_send_json_error(__('This slug already exists. Please choose a different one.', 'ccsp-mailer'));
}

$data = array(
'name' => $name,
'description' => $description,
'type' => 'list',
'visibility' => $visibility,
'color' => $color,
'slug' => $slug,
'conditions' => $conditions,
'created_at' => current_time('mysql'),
'updated_at' => current_time('mysql')
);

$list_id = $database->create_list($data);

if ($list_id) {

$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'Admin',
'action' => 'create_list',
'description' => 'List created via admin',
'metadata' => array(
'list_id' => $list_id,
'name' => $name,
'type' => $type,
'visibility' => $visibility
),
'type' => 'list_action',
'severity' => 'success'
));

wp_send_json_success(array(
'id' => intval($list_id),
'message' => __('List created successfully!', 'ccsp-mailer')
));
} else {

$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'Admin',
'action' => 'create_list_failed',
'description' => 'List creation failed via admin',
'metadata' => array(
'name' => $name,
'type' => $type,
'visibility' => $visibility
),
'type' => 'list_action',
'severity' => 'error'
));
wp_send_json_error(__('Failed to create list', 'ccsp-mailer'));
}
}

private function edit_list() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$list_id = intval($_POST['list_id'] ?? 0);
$name = sanitize_text_field($_POST['list_name'] ?? '');
$description = sanitize_textarea_field($_POST['list_description'] ?? '');
$type = sanitize_text_field($_POST['type'] ?? 'list');
$visibility = sanitize_text_field($_POST['visibility'] ?? 'private');
$color = sanitize_hex_color($_POST['color'] ?? '');
$slug = sanitize_title($_POST['slug'] ?? '');
$conditions = sanitize_textarea_field($_POST['conditions'] ?? '');

if (!$list_id || empty($name)) {
wp_send_json_error(__('Invalid data', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

if (!empty($slug)) {
$existing = $wpdb->get_var($wpdb->prepare(
"SELECT id FROM {$wpdb->prefix}ccspmailer_lists WHERE slug = %s AND id != %d",
$slug, $list_id
));

if ($existing) {
wp_send_json_error(__('This slug already exists. Please choose a different one.', 'ccsp-mailer'));
}
}

$data = array(
'name' => $name,
'description' => $description,
'type' => $type,
'visibility' => $visibility,
'color' => $color,
'slug' => $slug,
'conditions' => $conditions,
'updated_at' => current_time('mysql')
);

$result = $wpdb->update(
$wpdb->prefix . 'ccspmailer_lists',
$data,
array('id' => $list_id)
);

if ($result !== false) {

$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'Admin',
'action' => 'edit_list',
'description' => 'List edited via admin',
'metadata' => array(
'list_id' => $list_id,
'name' => $name,
'type' => $type,
'visibility' => $visibility
),
'type' => 'list_action',
'severity' => 'info'
));
wp_send_json_success(__('List updated successfully!', 'ccsp-mailer'));
} else {

$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'Admin',
'action' => 'edit_list_failed',
'description' => 'List update failed via admin',
'metadata' => array(
'list_id' => $list_id,
'name' => $name,
'type' => $type,
'visibility' => $visibility
),
'type' => 'list_action',
'severity' => 'error'
));
wp_send_json_error(__('Failed to update list', 'ccsp-mailer'));
}
}

private function export_lists() {
if (!current_user_can('manage_options')) {
wp_die(esc_html__('Unauthorized', 'ccsp-mailer'));
}

try {

$list_ids = isset($_GET['list_ids']) ? array_map('intval', explode(',', sanitize_text_field($_GET['list_ids']))) : array();

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

if (!empty($list_ids)) {
$placeholders = implode(',', array_fill(0, count($list_ids), '%d'));
$lists = $wpdb->get_results($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_lists WHERE id IN ($placeholders) ORDER BY name ASC",
$list_ids
));
} else {
$lists = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}ccspmailer_lists ORDER BY name ASC");
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="lists_export_' . gmdate('Ymd_His') . '.csv"');

$out = fopen('php://output', 'w');

fputcsv($out, array('Name', 'Slug', 'Description', 'Type', 'Visibility', 'Color', 'Subscribers'));

foreach ($lists as $list) {
$count = intval($wpdb->get_var($wpdb->prepare(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_subscriber_lists WHERE list_id = %d",
$list->id
)));

fputcsv($out, array(
$list->name,
$list->slug,
$list->description,
$list->type,
$list->visibility,
$list->color,
$count
));
}

// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.
fclose($out);
exit;

$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'Admin',
'action' => 'export_lists',
'description' => 'Lists exported via admin',
'metadata' => array(
'exported_list_ids' => $list_ids
),
'type' => 'list_action',
'severity' => 'info'
));

wp_send_json_success(__('Lists exported successfully', 'ccsp-mailer'));

} catch (Exception $e) {

$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'Admin',
'action' => 'export_lists_failed',
'description' => 'List export failed with error: ' . $e->getMessage(),
'metadata' => array(
'error_message' => $e->getMessage()
),
'type' => 'list_action',
'severity' => 'error'
));

wp_send_json_error(
sprintf(
/* translators: %s: Error message */
__('An error occurred during export: %s', 'ccsp-mailer'),
$e->getMessage()
)
);

}

}

private function import_lists() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

if (empty($_FILES['csv_file']['tmp_name'])) {
wp_send_json_error(__('No file uploaded', 'ccsp-mailer'));
}

try{
$database = new CCSP_Mailer_Database();
$file = $_FILES['csv_file']['tmp_name'];

// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming local file for line-by-line parsing.
$handle = fopen( $file, 'r' );

if (!$handle) {
wp_send_json_error(__('Failed to open file', 'ccsp-mailer'));
}

$imported = 0;
$skipped = 0;
$header = fgetcsv($handle);

while (($row = fgetcsv($handle)) !== false) {
$name = sanitize_text_field($row[0] ?? '');
$slug = sanitize_title($row[1] ?? '');
$description = sanitize_textarea_field($row[2] ?? '');
$type = sanitize_text_field($row[3] ?? 'list');
$visibility = sanitize_text_field($row[4] ?? 'private');
$color = sanitize_hex_color($row[5] ?? '');

if (empty($name)) {
$skipped++;
continue;
}

if (empty($slug)) {
$slug = sanitize_title($name) . '-' . time();
}

$existing = $database->get_wpdb()->get_var($database->get_wpdb()->prepare(
"SELECT id FROM {$database->get_wpdb()->prefix}ccspmailer_lists WHERE name = %s OR slug = %s",
$name, $slug
));

if ($existing) {
$skipped++;
continue;
}

$data = array(
'name' => $name,
'slug' => $slug,
'description' => $description,
'type' => $type,
'visibility' => $visibility,
'color' => $color,
'created_at' => current_time('mysql'),
'updated_at' => current_time('mysql')
);

$list_id = $database->create_list($data);
if ($list_id) {
$imported++;
} else {
$skipped++;
}
}
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.
fclose($handle);

wp_send_json_success(array(
'imported' => $imported,
'skipped' => $skipped,
'message' => sprintf(
/* translators: 1: Number of imported lists, 2: Number of skipped lists */
__('Imported %1$d lists. Skipped %2$d.', 'ccsp-mailer'),
$imported,
$skipped
),
));

$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'Admin',
'action' => 'import_lists',
'description' => sprintf('Imported %d lists, skipped %d due to duplicates or errors', $imported, $skipped),
'metadata' => array(
'imported_count' => $imported,
'skipped_count' => $skipped
),
'type' => 'list_action',
'severity' => 'info'
));

} catch (Exception $e) {

$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'Admin',
'action' => 'import_lists_failed',
'description' => 'List import failed with error: ' . $e->getMessage(),
'metadata' => array(
'error_message' => $e->getMessage()
),
'type' => 'list_action',
'severity' => 'error'
));

wp_send_json_error(
sprintf(
/* translators: %s: Error message */
__('An error occurred during import: %s', 'ccsp-mailer'),
$e->getMessage()
)
);

}

}

private function get_lists_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$lists = $wpdb->get_results(
"SELECT
l.*,
COUNT(DISTINCT sl.subscriber_id) as subscriber_count
FROM {$wpdb->prefix}ccspmailer_lists l
LEFT JOIN {$wpdb->prefix}ccspmailer_subscriber_lists sl ON l.id = sl.list_id
where l.type != 'segment'
GROUP BY l.id
ORDER BY l.created_at DESC"
);

if (!$lists) {
$lists = array();
}

$response = array();
foreach ($lists as $list) {
$response[] = array(
'id' => intval($list->id),
'name' => $list->name,
'description' => $list->description,
'color' => $list->color,
'slug' => $list->slug,
'type' => $list->type,
'visibility' => isset($list->visibility) ? $list->visibility : 'private',
'subscriber_count' => intval($list->subscriber_count),
'created_at' => $list->created_at,
'updated_at' => $list->updated_at
);
}

wp_send_json_success($response);
}

private function duplicate_list() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$list_id = intval($_POST['list_id']);
if (!$list_id) {
wp_send_json_error(__('Invalid list ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$original = $wpdb->get_row(
$wpdb->prepare("SELECT * FROM {$wpdb->prefix}ccspmailer_lists WHERE id = %d", $list_id)
);

if (!$original) {
wp_send_json_error(__('List not found', 'ccsp-mailer'));
}

$new_data = array(
'name' => $original->name . ' (Copy)',
'slug' => $original->slug . '-copy-' . time(),
'description' => $original->description,
'type' => $original->type,
'conditions' => $original->conditions,
'created_at' => current_time('mysql'),
'updated_at' => current_time('mysql')
);

$new_id = $database->create_list($new_data);

if ($new_id) {

$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'Admin',
'action' => 'duplicate_list',
'description' => 'List duplicated by admin',
'metadata' => array(
'original_list_id' => $list_id,
'new_list_id' => $new_id,
'name' => $new_data['name']
),
'type' => 'list_action',
'severity' => 'success'
));

wp_send_json_success(array('message' => __('List duplicated successfully', 'ccsp-mailer'), 'id' => $new_id));
} else {

$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'Admin',
'action' => 'duplicate_list_failed',
'description' => 'Failed to duplicate list',
'metadata' => array(
'original_list_id' => $list_id,
'name' => $original->name
),
'type' => 'list_action',
'severity' => 'error'
));
wp_send_json_error(__('Failed to duplicate list', 'ccsp-mailer'));
}
}

private function create_tag() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$name = isset($_POST['name']) ? sanitize_text_field($_POST['name']) : '';
$slug = isset($_POST['slug']) ? sanitize_text_field($_POST['slug']) : '';
$description = isset($_POST['description']) ? sanitize_textarea_field($_POST['description']) : '';
$color = isset($_POST['color']) ? sanitize_text_field($_POST['color']) : '#0ea5e9';

if (empty($name)) {
wp_send_json_error(__('Tag name is required', 'ccsp-mailer'));
}

if (empty($slug)) {
$slug = sanitize_title($name);
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$existing = $wpdb->get_row($wpdb->prepare(
"SELECT id FROM {$wpdb->prefix}ccspmailer_tags WHERE slug = %s",
$slug
));

if ($existing) {
wp_send_json_error(__('Tag with this slug already exists', 'ccsp-mailer'));
}

$result = $wpdb->insert(
$wpdb->prefix . 'ccspmailer_tags',
array(
'name' => $name,
'slug' => $slug,
'description' => $description,
'color' => $color,

'is_system' => 0,
'created_at' => current_time('mysql'),
'updated_at' => current_time('mysql')
),
array('%s', '%s', '%s', '%s', '%d', '%s', '%s')
);

if ($result) {
wp_send_json_success(array('message' => __('Tag created successfully', 'ccsp-mailer')));
} else {
wp_send_json_error(__('Failed to create tag', 'ccsp-mailer'));
}
}

private function edit_tag() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$tag_id = isset($_POST['tag_id']) ? intval($_POST['tag_id']) : 0;
$name = isset($_POST['name']) ? sanitize_text_field($_POST['name']) : '';
$slug = isset($_POST['slug']) ? sanitize_text_field($_POST['slug']) : '';
$description = isset($_POST['description']) ? sanitize_textarea_field($_POST['description']) : '';
$color = isset($_POST['color']) ? sanitize_text_field($_POST['color']) : '#0ea5e9';
$type = isset($_POST['type']) ? sanitize_text_field($_POST['type']) : 'user';

if (!$tag_id || empty($name)) {
wp_send_json_error(__('Invalid data', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$tag = $wpdb->get_row($wpdb->prepare(
"SELECT is_system FROM {$wpdb->prefix}ccspmailer_tags WHERE id = %d",
$tag_id
));

if ($tag && $tag->is_system) {
wp_send_json_error(__('System tags cannot be modified', 'ccsp-mailer'));
}

$existing = $wpdb->get_row($wpdb->prepare(
"SELECT id FROM {$wpdb->prefix}ccspmailer_tags WHERE slug = %s AND id != %d",
$slug,
$tag_id
));

if ($existing) {
wp_send_json_error(__('Tag with this slug already exists', 'ccsp-mailer'));
}

$result = $wpdb->update(
$wpdb->prefix . 'ccspmailer_tags',
array(
'name' => $name,
'slug' => $slug,
'description' => $description,
'color' => $color,

'updated_at' => current_time('mysql')
),
array('id' => $tag_id),
array('%s', '%s', '%s', '%s', '%s', '%s')
);

if ($result !== false) {
wp_send_json_success(array('message' => __('Tag updated successfully', 'ccsp-mailer')));
} else {
wp_send_json_error(__('Failed to update tag', 'ccsp-mailer'));
}
}

private function duplicate_tag() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$tag_id = intval($_POST['tag_id'] ?? 0);
if (!$tag_id) {
wp_send_json_error(__('Invalid tag ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$original_tag = $wpdb->get_row($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_tags WHERE id = %d",
$tag_id
));

if (!$original_tag) {
wp_send_json_error(__('Tag not found', 'ccsp-mailer'));
}

$new_tag_data = array(
'name' => $original_tag->name . ' (Copy)',
'slug' => sanitize_title($original_tag->name . ' copy') . '-' . time(),
'description' => $original_tag->description,
'color' => $original_tag->color,
'is_system' => 0,
'created_by' => get_current_user_id(),
'created_at' => current_time('mysql'),
'updated_at' => current_time('mysql')
);

$existing = $wpdb->get_var($wpdb->prepare(
"SELECT id FROM {$wpdb->prefix}ccspmailer_tags WHERE slug = %s",
$new_tag_data['slug']
));

if ($existing) {
wp_send_json_error(__('Tag slug already exists', 'ccsp-mailer'));
}

$result = $wpdb->insert(
$wpdb->prefix . 'ccspmailer_tags',
$new_tag_data
);

if ($result) {
$new_tag_id = $wpdb->insert_id;

$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'Admin',
'action' => 'duplicate_tag',
'description' => 'Tag duplicated by admin',
'metadata' => array(
'original_tag_id' => $tag_id,
'new_tag_id' => $new_tag_id,
'name' => $new_tag_data['name']
),
'type' => 'tag_action',
'severity' => 'success'
));

wp_send_json_success(array(
'message' => __('Tag duplicated successfully', 'ccsp-mailer'),
'new_tag_id' => $new_tag_id
));
} else {

$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'actor' => 'Admin',
'action' => 'duplicate_tag_failed',
'description' => 'Failed to duplicate tag',
'metadata' => array(
'original_tag_id' => $tag_id,
'name' => $original_tag->name
),
'type' => 'tag_action',
'severity' => 'error'
));
wp_send_json_error(__('Failed to duplicate tag', 'ccsp-mailer'));
}
}

private function delete_tag() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$tag_id = isset($_POST['tag_id']) ? intval($_POST['tag_id']) : 0;

if (!$tag_id) {
wp_send_json_error(__('Invalid tag ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$tag = $wpdb->get_row($wpdb->prepare(
"SELECT is_system FROM {$wpdb->prefix}ccspmailer_tags WHERE id = %d",
$tag_id
));

if ($tag && $tag->is_system) {
wp_send_json_error(__('System tags cannot be deleted', 'ccsp-mailer'));
}

$wpdb->delete($wpdb->prefix . 'ccspmailer_subscriber_tags', array('tag_id' => $tag_id), array('%d'));
$result = $wpdb->delete($wpdb->prefix . 'ccspmailer_tags', array('id' => $tag_id), array('%d'));

if ($result) {
wp_send_json_success(array('message' => __('Tag deleted successfully', 'ccsp-mailer')));
} else {
wp_send_json_error(__('Failed to delete tag', 'ccsp-mailer'));
}
}

private function delete_multiple_tags() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$tag_ids = isset($_POST['tag_ids']) && is_array($_POST['tag_ids']) ? array_map('intval', $_POST['tag_ids']) : array();

if (empty($tag_ids)) {
wp_send_json_error(__('No tags selected', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$deleted_count = 0;

foreach ($tag_ids as $tag_id) {

$tag = $wpdb->get_row($wpdb->prepare(
"SELECT is_system FROM {$wpdb->prefix}ccspmailer_tags WHERE id = %d",
$tag_id
));

if ($tag && !$tag->is_system) {

$wpdb->delete($wpdb->prefix . 'ccspmailer_subscriber_tags', array('tag_id' => $tag_id), array('%d'));

if ($wpdb->delete($wpdb->prefix . 'ccspmailer_tags', array('id' => $tag_id), array('%d'))) {
$deleted_count++;
}
}
}

wp_send_json_success(array('message' => $deleted_count . ' tag(s) deleted successfully'));
}

private function get_tags_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$tags = $wpdb->get_results(
"SELECT t.*, COUNT(st.id) as subscriber_count
FROM {$wpdb->prefix}ccspmailer_tags t
LEFT JOIN {$wpdb->prefix}ccspmailer_subscriber_tags st ON t.id = st.tag_id
GROUP BY t.id
ORDER BY t.name ASC"
);

wp_send_json_success($tags);
}

private function get_tagged_subscribers() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$tag_id = isset($_POST['tag_id']) ? intval($_POST['tag_id']) : 0;

if (!$tag_id) {
wp_send_json_error(__('Invalid tag ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$subscribers = $wpdb->get_results($wpdb->prepare(
"SELECT s.id, s.email, s.first_name, s.last_name, s.status, st.tagged_at as tagged_at
FROM {$wpdb->prefix}ccspmailer_subscribers s
INNER JOIN {$wpdb->prefix}ccspmailer_subscriber_tags st ON s.id = st.subscriber_id
WHERE st.tag_id = %d
ORDER BY st.tagged_at DESC",
$tag_id
));

wp_send_json_success($subscribers);
}

private function add_subscribers_to_tag() {

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$tag_id = isset($_POST['tag_id'])
? intval($_POST['tag_id'])
: 0;

$subscriber_ids = isset($_POST['subscriber_ids'])
&& is_array($_POST['subscriber_ids'])
? array_map('intval', $_POST['subscriber_ids'])
: array();

if (!$tag_id || empty($subscriber_ids)) {

wp_send_json_error(
__('Invalid data', 'ccsp-mailer')
);
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$added_count = 0;

foreach ($subscriber_ids as $subscriber_id) {

$existing = $wpdb->get_row($wpdb->prepare(
"SELECT id
FROM {$wpdb->prefix}ccspmailer_subscriber_tags
WHERE subscriber_id = %d
AND tag_id = %d",
$subscriber_id,
$tag_id
));

if (!$existing) {

$result = $wpdb->insert(
$wpdb->prefix . 'ccspmailer_subscriber_tags',
array(
'subscriber_id' => $subscriber_id,
'tag_id' => $tag_id,
'tagged_at' => current_time('mysql')
),
array('%d', '%d', '%s')
);

if ($result) {

$added_count++;

CCSP_Event_Manager::get_instance()->trigger_tag_added(
$subscriber_id,
$tag_id
);

}
}
}

wp_send_json_success(array(
'message' => $added_count . ' subscriber(s) added to tag'
));
}

private function remove_subscriber_from_tag() {

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$tag_id = isset($_POST['tag_id'])
? intval($_POST['tag_id'])
: 0;

$subscriber_id = isset($_POST['subscriber_id'])
? intval($_POST['subscriber_id'])
: 0;

if (!$tag_id || !$subscriber_id) {

wp_send_json_error(
__('Invalid data', 'ccsp-mailer')
);
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$result = $wpdb->delete(
$wpdb->prefix . 'ccspmailer_subscriber_tags',
array(
'subscriber_id' => $subscriber_id,
'tag_id' => $tag_id
),
array('%d', '%d')
);

if ($result) {

wp_send_json_success(array(
'message' => __('Subscriber removed from tag', 'ccsp-mailer')
));

} else {

wp_send_json_error(
__('Failed to remove subscriber from tag', 'ccsp-mailer')
);
}
}

private function get_segment_preview_data($conditions) {
$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$where_clauses = array('1=1');
$params = array();

if (!empty($conditions['subscriber_status'])) {
$statuses = array_map('sanitize_text_field', (array)$conditions['subscriber_status']);
$placeholders = implode(',', array_fill(0, count($statuses), '%s'));
$where_clauses[] = "s.status IN ($placeholders)";
$params = array_merge($params, $statuses);
}

if (!empty($conditions['contact_type'])) {
$types = array_map('sanitize_text_field', (array)$conditions['contact_type']);
$placeholders = implode(',', array_fill(0, count($types), '%s'));
$where_clauses[] = "s.contact_type IN ($placeholders)";
$params = array_merge($params, $types);
}

if (!empty($conditions['subscription_date_range']) && is_array($conditions['subscription_date_range']) && count($conditions['subscription_date_range']) === 2) {
$start = sanitize_text_field($conditions['subscription_date_range'][0]);
$end = sanitize_text_field($conditions['subscription_date_range'][1]);
$where_clauses[] = "DATE(s.subscribed_at) BETWEEN %s AND %s";
$params[] = $start;
$params[] = $end;
}

if (!empty($conditions['activity_date_range']) && is_array($conditions['activity_date_range']) && count($conditions['activity_date_range']) === 2) {
$start = sanitize_text_field($conditions['activity_date_range'][0]);
$end = sanitize_text_field($conditions['activity_date_range'][1]);
$where_clauses[] = "DATE(s.last_activity_at) BETWEEN %s AND %s";
$params[] = $start;
$params[] = $end;
}

if (isset($conditions['lifetime_value_min']) && $conditions['lifetime_value_min'] !== '') {
$where_clauses[] = "s.life_time_value >= %f";
$params[] = floatval($conditions['lifetime_value_min']);
}

if (isset($conditions['lifetime_value_max']) && $conditions['lifetime_value_max'] !== '') {
$where_clauses[] = "s.life_time_value <= %f";
$params[] = floatval($conditions['lifetime_value_max']);
}

if (!empty($conditions['lists_include'])) {
$list_ids = array_map('intval', (array)$conditions['lists_include']);
$placeholders = implode(',', array_fill(0, count($list_ids), '%d'));
$where_clauses[] = "s.id IN (SELECT subscriber_id FROM {$wpdb->prefix}ccspmailer_subscriber_lists WHERE list_id IN ($placeholders))";
$params = array_merge($params, $list_ids);
}

if (!empty($conditions['lists_exclude'])) {
$list_ids = array_map('intval', (array)$conditions['lists_exclude']);
$placeholders = implode(',', array_fill(0, count($list_ids), '%d'));
$where_clauses[] = "s.id NOT IN (SELECT subscriber_id FROM {$wpdb->prefix}ccspmailer_subscriber_lists WHERE list_id IN ($placeholders))";
$params = array_merge($params, $list_ids);
}

if (!empty($conditions['tags_include'])) {
$tag_ids = array_map('intval', (array)$conditions['tags_include']);
$placeholders = implode(',', array_fill(0, count($tag_ids), '%d'));
$where_clauses[] = "s.id IN (SELECT subscriber_id FROM {$wpdb->prefix}ccspmailer_subscriber_tags WHERE tag_id IN ($placeholders))";
$params = array_merge($params, $tag_ids);
}

if (!empty($conditions['tags_exclude'])) {
$tag_ids = array_map('intval', (array)$conditions['tags_exclude']);
$placeholders = implode(',', array_fill(0, count($tag_ids), '%d'));
$where_clauses[] = "s.id NOT IN (SELECT subscriber_id FROM {$wpdb->prefix}ccspmailer_subscriber_tags WHERE tag_id IN ($placeholders))";
$params = array_merge($params, $tag_ids);
}

$where = implode(' AND ', $where_clauses);

$sql = "SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_subscribers s WHERE $where";

if (!empty($params)) {
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$count = intval($wpdb->get_var($wpdb->prepare($sql, ...$params)));

} else {
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$count = intval($wpdb->get_var($sql));
}

$total = intval($wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_subscribers"));
$subscribers_id = $wpdb->get_col($wpdb->prepare("SELECT s.id FROM {$wpdb->prefix}ccspmailer_subscribers s WHERE $where", ...$params));

$percentage = $total > 0 ? round(($count / $total) * 100, 2) : 0;

return array(
'total_subscribers' => $count,
'percentage' => $percentage,
'subscriber_ids' => $subscribers_id,
'last_updated' => current_time('mysql')
);
}

private function get_lists_and_tags() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$lists = $wpdb->get_results(
"SELECT id, name FROM {$wpdb->prefix}ccspmailer_lists WHERE type = 'list' ORDER BY name ASC"
);

$tags = $wpdb->get_results(
"SELECT id, name, color FROM {$wpdb->prefix}ccspmailer_tags ORDER BY name ASC"
);

wp_send_json_success(array(
'lists' => $lists ?: array(),
'tags' => $tags ?: array()
));
}

private function create_verification_list() {

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$name = sanitize_text_field($_POST['list_name'] ?? '');
$limit = intval($_POST['limit'] ?? 100);
$limit = max(1, $limit);
if (empty($name)) {
wp_send_json_error(__('List name is required', 'ccsp-mailer'));
}

$emails = array();

if (!empty($_FILES['csv_file']['tmp_name'])) {
$tmp = $_FILES['csv_file']['tmp_name'];
$contents = file_get_contents($tmp);

$lines = preg_split('/\r\n|\r|\n/', $contents);
foreach ($lines as $line) {

$parts = array_map('trim', explode(',', $line));
foreach ($parts as $p) {
if ($p !== '') $emails[] = $p;
}
}
} else {

$raw = sanitize_textarea_field($_POST['manual_emails'] ?? '');
if ($raw !== '') {
$lines = preg_split('/\r\n|\r|\n|,/', $raw);
foreach ($lines as $l) { $e = trim($l); if ($e !== '') $emails[] = $e; }
}
}

if (empty($emails)) {
wp_send_json_error(__('No emails provided', 'ccsp-mailer'));
}

$emails = array_values(array_filter($emails));
$emails = array_slice($emails, 0, $limit);

$database = new CCSP_Mailer_Database();
$list_id = $database->create_verification_list($name, count($emails));
if (!$list_id) wp_send_json_error(__('Failed to create verification list', 'ccsp-mailer'));

$inserted = $database->insert_verification_records($list_id, $emails, $limit);

wp_send_json_success(array('list_id' => $list_id, 'inserted' => $inserted));
}

private function process_verification_batch() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}
$list_id = intval($_POST['list_id'] ?? 0);
$batch = intval($_POST['batch_size'] ?? 25);
$batch = max(1, min(500, $batch));

if (!$list_id) wp_send_json_error(__('Invalid list id', 'ccsp-mailer'));

$db = new CCSP_Mailer_Database();
$rows = $db->fetch_pending_verification_records($list_id, $batch);
if (empty($rows)) {

$db->recompute_verification_counts($list_id);
wp_send_json_success(array('done' => true, 'processed' => 0));
}

require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp-email-verifier.php';
$verifier = new CCSP_Mailer_Email_Verifier();

$processed = array();
foreach ($rows as $r) {
$id = intval($r->id);
$email = trim($r->email);

$result = $verifier->verify($email);

$update = array(
'domain' => $result['domain'],
'attributes' => $result['attributes'],
'smtp_status' => $result['smtp_status'],
'score' => intval($result['score']),
'status' => $result['status'],
'error_message' => $result['error_message'],
'verified_at' => $result['verified_at']
);

$db->update_verification_record($id, $update);

$processed[] = array(
'id' => $id,
'email' => $email,
'status' => $result['status'],
'score' => intval($result['score']),
'attributes' => $result['attributes'],
'smtp_status' => $result['smtp_status'],
'error_message' => $result['error_message']
);
}

$db->recompute_verification_counts($list_id);

wp_send_json_success(array('done' => false, 'processed' => count($processed), 'rows' => $processed));
}

private function get_verification_results() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}
$list_id = intval($_REQUEST['list_id'] ?? 0);
$page = max(1, intval($_REQUEST['page'] ?? 1));

$per = intval($_REQUEST['per'] ?? 50);

if ($per === 0) {
$per = 50000;
} else {

$per = max(10, $per);
}

ccsp_log('Per page value received from request: ' . $per);
ccsp_log('Getting verification results for list_id='.$list_id.', page='.$page.', per='.$per);
$search = sanitize_text_field($_REQUEST['search'] ?? '');
if (!$list_id) wp_send_json_error(__('Invalid list id', 'ccsp-mailer'));

$db = new CCSP_Mailer_Database();
$offset = ($page - 1) * $per;
$rows = $db->get_verification_results($list_id, $offset, $per, $search);
foreach ($rows as $k => $row) {
if (!empty($row->attributes)) {
$decoded = json_decode($row->attributes, true);
$rows[$k]->attributes = is_array($decoded) ? $decoded : array();
} else {
$rows[$k]->attributes = array();
}
}

$total = $db->get_verification_results_count($list_id, $search);

wp_send_json_success(array('rows' => $rows, 'total' => $total, 'page' => $page, 'per' => $per));
}

private function export_verification_results() {
if (!current_user_can('manage_options')) {
wp_die(esc_html__('Unauthorized', 'ccsp-mailer'));
}
$list_id = intval($_GET['list_id'] ?? 0);
if (!$list_id) wp_die(esc_html__('Invalid list id', 'ccsp-mailer'));
$db = new CCSP_Mailer_Database();
$wpdb = $db->get_wpdb();

$rows = $wpdb->get_results($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_email_verification WHERE list_id = %d ORDER BY id ASC",
$list_id
));

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="verification_list_' . $list_id . '_' . gmdate('Ymd_His') . '.csv"');

$out = fopen('php://output', 'w');

$header = array(
'id',
'email',
'domain',
'status',
'attributes_json',
'has_is_syntax_valid',
'has_mx_record',
'has_a_record',
'has_aaaa_record',
'is_disposable',
'is_role_based',
'is_free_provider',
'smtp_status',
'score',
'error_message',
'verified_at',
'created_at'
);
fputcsv($out, $header);

foreach ($rows as $r) {
$attrs = array();
if (!empty($r->attributes)) {
$decoded = json_decode($r->attributes, true);
if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
$attrs = $decoded;
}
}

$is_syntax = isset($attrs['is_syntax_valid']) ? intval($attrs['is_syntax_valid']) : 0;
$has_mx = isset($attrs['has_mx_record']) ? intval($attrs['has_mx_record']) : 0;
$has_a = isset($attrs['has_a_record']) ? intval($attrs['has_a_record']) : 0;
$has_aaaa = isset($attrs['has_aaaa_record']) ? intval($attrs['has_aaaa_record']) : 0;
$is_disposable = isset($attrs['is_disposable']) ? intval($attrs['is_disposable']) : 0;
$is_role = isset($attrs['is_role_based']) ? intval($attrs['is_role_based']) : 0;
$is_free = isset($attrs['is_free_provider']) ? intval($attrs['is_free_provider']) : 0;

$line = array(
intval($r->id),
$r->email,
$r->domain,
$r->status,
json_encode($attrs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
$is_syntax,
$has_mx,
$has_a,
$has_aaaa,
$is_disposable,
$is_role,
$is_free,
$r->smtp_status,
intval($r->score),
$r->error_message,
$r->verified_at,
$r->created_at
);

fputcsv($out, $line);
}
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.
fclose($out);
exit;
}

private function get_recent_verification_lists() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}
$db = new CCSP_Mailer_Database();
$rows = $db->get_recent_verification_lists(6);
wp_send_json_success($rows);
}

private function get_verification_stats() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}
$list_id = intval($_REQUEST['list_id'] ?? 0);
if (!$list_id) wp_send_json_error(__('Invalid list id', 'ccsp-mailer'));
$db = new CCSP_Mailer_Database();
$list = $db->get_verification_list($list_id);
if (!$list) wp_send_json_error(__('List not found', 'ccsp-mailer'));
$counts = $db->recompute_verification_counts($list_id);
wp_send_json_success(array('list' => $list, 'counts' => $counts));
}

private function delete_verification_list() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}
$list_id = intval($_POST['list_id'] ?? 0);
if (!$list_id) {
wp_send_json_error(__('Invalid list id', 'ccsp-mailer'));
}
$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$wpdb->delete($wpdb->prefix . 'ccspmailer_email_verification', array('list_id' => $list_id));

$result = $wpdb->delete($wpdb->prefix . 'ccspmailer_email_verification_lists', array('id' => $list_id));

if ($result !== false) {
wp_send_json_success(__('Verification list deleted', 'ccsp-mailer'));
} else {
wp_send_json_error(__('Failed to delete verification list', 'ccsp-mailer'));
}
}

private function create_verification_list_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$list_name = sanitize_text_field($_POST['list_name'] ?? '');
$emails_json = isset($_POST['emails']) ? stripslashes($_POST['emails']) : '[]';
$limit = intval($_POST['limit'] ?? 0);

if (empty($list_name)) {
wp_send_json_error(__('List name is required', 'ccsp-mailer'));
}

$emails = json_decode($emails_json, true);
if (!is_array($emails) || empty($emails)) {
wp_send_json_error(__('No valid emails provided', 'ccsp-mailer'));
}

if ($limit > 0) {
$emails = array_slice($emails, 0, $limit);
}

$database = new CCSP_Mailer_Database();

try {

$list_id = $database->create_verification_list($list_name, count($emails));

if (!$list_id) {
wp_send_json_error(__('Failed to create verification list', 'ccsp-mailer'));
}

$inserted = $this->insert_and_verify_emails($list_id, $emails);

$database->log_activity(array(
'type' => 'verification_action',
'action' => 'list_created',
'description' => "Created verification list: $list_name with " . count($emails) . " emails",
'severity' => 'success'
));

wp_send_json_success(array(
'list_id' => $list_id,
'inserted' => $inserted,
'message' => sprintf(
/* translators: %d: Number of emails added */
_n(
'%d email added for verification',
'%d emails added for verification',
$inserted,
'ccsp-mailer'
),
$inserted
),
));

} catch (Exception $e) {
ccsp_log('Error creating verification list: ' . $e->getMessage());
wp_send_json_error(__('Error creating verification list', 'ccsp-mailer'));
}
}

private function insert_and_verify_emails($list_id, $emails) {
$database = new CCSP_Mailer_Database();

require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp-email-verifier.php';
$verifier = new CCSP_Mailer_Email_Verifier();

$inserted = 0;

foreach ($emails as $email) {
$email = trim($email);

if (empty($email)) {
continue;
}

$report = $verifier->verify($email);

$data = array(
'list_id' => $list_id,
'email' => $report['email'],
'domain' => $report['domain'],
'status' => $report['status'],
'attributes' => wp_json_encode($report['attributes']),
'score' => $report['score'],
'smtp_status' => $report['smtp_status'],
'error_message' => $report['error_message'],
'verified_at' => $report['verified_at']
);

$result = $database->insert_verification_records($list_id, array($email), 1);

if ($result > 0) {

$record_id = $database->$wpdb->insert_id;
$database->update_verification_record($record_id, $data);
$inserted++;
}
}

return $inserted;
}

private function get_recent_verification_lists_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$limit = intval($_POST['limit'] ?? 10);

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$lists = $wpdb->get_results($wpdb->prepare("
SELECT
vl.id,
vl.name,
vl.total_emails,
vl.processed_count,
vl.success_count,
vl.failed_count,
vl.created_at,
COALESCE(vl.success_count, 0) as valid_count,
COALESCE(vl.failed_count, 0) as invalid_count,
(
SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_email_verification
WHERE list_id = vl.id AND status = 'risky'
) as risky_count
FROM {$wpdb->prefix}ccspmailer_email_verification_lists vl
ORDER BY vl.created_at DESC
LIMIT %d
", $limit));

if (empty($lists)) {
wp_send_json_success(array());
return;
}

$response = array();
foreach ($lists as $list) {
$response[] = array(
'id' => intval($list->id),
'name' => $list->name,
'total_emails' => intval($list->total_emails),
'valid_count' => intval($list->valid_count),
'invalid_count' => intval($list->invalid_count),
'risky_count' => intval($list->risky_count),
'processed_count' => intval($list->processed_count),
'created_at' => $list->created_at
);
}

wp_send_json_success($response);
}

private function get_verification_results_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$list_id = intval($_POST['list_id'] ?? 0);
$page = intval($_POST['page'] ?? 1);
$per_page = intval($_POST['per_page'] ?? 10);
$search = sanitize_text_field($_POST['search'] ?? '');
$status = sanitize_text_field($_POST['status'] ?? '');

if (!$list_id) {
wp_send_json_error(__('List ID is required', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$where_clauses = array('ev.list_id = %d');
$params = array($list_id);

if (!empty($search)) {
$where_clauses[] = "(ev.email LIKE %s OR ev.domain LIKE %s)";
$search_term = '%' . $wpdb->esc_like($search) . '%';
$params[] = $search_term;
$params[] = $search_term;
}

if (!empty($status)) {
$where_clauses[] = "ev.status = %s";
$params[] = $status;
}

$where = implode(' AND ', $where_clauses);

$count_sql = "SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_email_verification ev WHERE $where";
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$total = intval($wpdb->get_var($wpdb->prepare($count_sql, ...$params)));

$offset = ($page - 1) * $per_page;
$params[] = $per_page;
$params[] = $offset;

$results_sql = "
SELECT
ev.id,
ev.email,
ev.domain,
ev.status,
ev.score,
ev.attributes,
ev.created_at
FROM {$wpdb->prefix}ccspmailer_email_verification ev
WHERE $where
ORDER BY ev.id DESC
LIMIT %d OFFSET %d
";
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$results = $wpdb->get_results($wpdb->prepare($results_sql, ...$params));

if (empty($results)) {
wp_send_json_success(array(
'emails' => array(),
'total' => 0
));
return;
}

$formatted = array();
foreach ($results as $row) {
$attributes = json_decode($row->attributes, true);

if ($row->status === 'valid') {
$display_status = 'valid';
} elseif ($row->status === 'invalid') {
$display_status = 'invalid';
} else {
$display_status = 'risky';
}

$formatted[] = array(
'id' => intval($row->id),
'email' => $row->email,
'domain' => $row->domain,
'status' => $display_status,
'score' => intval($row->score),
'attributes' => is_array($attributes) ? $attributes : array(
'is_syntax_valid' => 0,
'has_mx_record' => 0,
'has_a_record' => 0,
'has_aaaa_record' => 0,
'is_disposable' => 0,
'is_role_based' => 0,
'is_free_provider' => 0
),
'created_at' => $row->created_at
);
}

wp_send_json_success(array(
'emails' => $formatted,
'total' => $total
));
}

private function export_verification_results_vue() {

$list_id = intval($_POST['list_id'] ?? 0);
$search = sanitize_text_field($_POST['search'] ?? '');
$status = sanitize_text_field($_POST['status'] ?? '');

if (!$list_id) {
wp_die(esc_html__('Invalid list ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$list = $wpdb->get_row($wpdb->prepare(
"SELECT name FROM {$wpdb->prefix}ccspmailer_email_verification_lists WHERE id = %d",
$list_id
));

if (!$list) {
wp_die(esc_html__('List not found', 'ccsp-mailer'));
}

$where = "WHERE list_id = %d";
$params = [$list_id];

if (!empty($search)) {
$where .= " AND (email LIKE %s OR domain LIKE %s)";
$search_like = '%' . $wpdb->esc_like($search) . '%';
$params[] = $search_like;
$params[] = $search_like;
}

if (!empty($status)) {
$where .= " AND status = %s";
$params[] = $status;
}

$query = "SELECT * FROM {$wpdb->prefix}ccspmailer_email_verification
$where
ORDER BY id ASC";
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$results = $wpdb->get_results($wpdb->prepare($query, ...$params));

if (ob_get_length()) {
ob_end_clean();
}

$filename = 'verification_list_' . $list_id . '_' . gmdate('Y-m-d_H-i-s') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

fputcsv($output, [
'Email','Domain','Status','Score','Syntax Valid','MX Record','A Record','AAAA Record',
'Disposable','Role Based','Free Provider','Error Message','Verified At'
]);

foreach ($results as $row) {
$attributes = json_decode($row->attributes, true);
if (!is_array($attributes)) {
$attributes = [];
}

fputcsv($output, [
$row->email,
$row->domain,
$row->status,
$row->score,
$attributes['is_syntax_valid'] ?? 0,
$attributes['has_mx_record'] ?? 0,
$attributes['has_a_record'] ?? 0,
$attributes['has_aaaa_record'] ?? 0,
$attributes['is_disposable'] ?? 0,
$attributes['is_role_based'] ?? 0,
$attributes['is_free_provider'] ?? 0,
$row->error_message,
$row->verified_at
]);
}
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.
fclose($output);
exit;
}

private function delete_verification_list_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$list_id = intval($_POST['list_id'] ?? 0);
if (!$list_id) {
wp_send_json_error(__('List ID is required', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

try {

$wpdb->delete(
$wpdb->prefix . 'ccspmailer_email_verification',
array('list_id' => $list_id),
array('%d')
);

$result = $wpdb->delete(
$wpdb->prefix . 'ccspmailer_email_verification_lists',
array('id' => $list_id),
array('%d')
);

if ($result) {
wp_send_json_success(__('List deleted successfully', 'ccsp-mailer'));
} else {
wp_send_json_error(__('Failed to delete list', 'ccsp-mailer'));
}
} catch (Exception $e) {
ccsp_log('Error deleting verification list: ' . $e->getMessage());
wp_send_json_error(__('Error deleting list', 'ccsp-mailer'));
}
}

private function get_verification_stats_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$list_id = intval($_POST['list_id'] ?? 0);
if (!$list_id) {
wp_send_json_error(__('List ID is required', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$stats = $wpdb->get_row($wpdb->prepare("
SELECT
COUNT(*) as total,
SUM(CASE WHEN status = 'valid' THEN 1 ELSE 0 END) as valid_count,
SUM(CASE WHEN status = 'invalid' THEN 1 ELSE 0 END) as invalid_count,
SUM(CASE WHEN status = 'risky' THEN 1 ELSE 0 END) as risky_count,
AVG(score) as avg_score,
MAX(score) as max_score,
MIN(score) as min_score
FROM {$wpdb->prefix}ccspmailer_email_verification
WHERE list_id = %d
", $list_id));

if (!$stats) {
wp_send_json_error(__('List not found', 'ccsp-mailer'));
}

wp_send_json_success(array(
'total' => intval($stats->total),
'valid_count' => intval($stats->valid_count),
'invalid_count' => intval($stats->invalid_count),
'risky_count' => intval($stats->risky_count),
'avg_score' => round(floatval($stats->avg_score), 2),
'max_score' => intval($stats->max_score),
'min_score' => intval($stats->min_score)
));
}

private function get_all_campaigns_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$campaigns = $wpdb->get_results(
"SELECT
c.*,
u.user_login AS created_by_name,
u.user_email AS created_by_email
FROM {$wpdb->prefix}ccspmailer_campaigns c
LEFT JOIN {$wpdb->users} u ON c.created_by = u.ID
ORDER BY c.created_at DESC"
);

if (!$campaigns) {
wp_send_json_success(array(
'campaigns' => array()
));
return;
}

$response = array();
foreach ($campaigns as $campaign) {
$stats = $database->get_campaign_stats($campaign->id);

$list_ids = array();
if (!empty($campaign->list_ids)) {
try {
$list_ids = json_decode($campaign->list_ids, true);
if (!is_array($list_ids)) $list_ids = array();
} catch (Exception $e) {
$list_ids = array();
}
}

$tag_ids = array();
if (!empty($campaign->tag_ids)) {
try {
$tag_ids = json_decode($campaign->tag_ids, true);
if (!is_array($tag_ids)) $tag_ids = array();
} catch (Exception $e) {
$tag_ids = array();
}
}

$settings = json_decode($campaign->settings, true);

$settings = (json_last_error() === JSON_ERROR_NONE && is_array($settings))
? $settings
: array();

$settings = wp_parse_args($settings, array(
'track_opens' => false,
'track_clicks' => false,
'unsubscribe_link' => true,
'send_time_optimization' => false,
'a_b_test' => false,
'keep_global_header' => true,
'keep_global_footer' => true
));

$icon_map = array(
'track_opens' => array('icon' => 'fa-envelope-open', 'label' => 'Open Tracking'),
'track_clicks' => array('icon' => 'fa-mouse-pointer', 'label' => 'Click Tracking'),
'unsubscribe_link' => array('icon' => 'fa-unlink', 'label' => 'Unsubscribe Link'),
'send_time_optimization' => array('icon' => 'fa-clock', 'label' => 'Send Time Optimization'),
'a_b_test' => array('icon' => 'fa-random', 'label' => 'A/B Testing'),
'keep_global_header' => array('icon' => 'fa-heading', 'label' => 'Global Header'),
'keep_global_footer' => array('icon' => 'fa-window-minimize', 'label' => 'Global Footer'),
);

$settings['icons'] = array();

foreach ($icon_map as $key => $meta) {
$settings['icons'][] = array(
'key' => $key,
'icon' => $meta['icon'],
'label' => $meta['label'],
'active' => !empty($settings[$key])
);
}

$utm_status = $campaign->utm_status ?? 'pending';

if (!empty($campaign->utm_data_json)) {
$utm_data = json_decode($campaign->utm_data_json, true);
if (json_last_error() === JSON_ERROR_NONE && is_array($utm_data)) {

$utm_source = $utm_data['source'] ?? '';
$utm_medium = $utm_data['medium'] ?? '';
$utm_campaign = $utm_data['campaign'] ?? '';
$utm_term = $utm_data['term'] ?? '';
$utm_content = $utm_data['content'] ?? '';
}
}

$response[] = array(
'id' => intval($campaign->id),
'name' => $campaign->name,
'subject' => $campaign->email_subject,
'camp_description' => $campaign->camp_description,
'pre_header' => $campaign->email_preheader,
'content' => $campaign->email_body_content,
'from_name' => $campaign->from_name,
'from_email' => $campaign->from_email,
'reply_to' => $campaign->reply_to_email,
'campaign_type' => $campaign->campaign_type,
'email_types' => $campaign->email_types,
'status' => $campaign->campaign_status,
'template_id' => intval($campaign->template_id ?? 0),
'list_ids' => $list_ids,
'tag_ids' => $tag_ids,
'sent_count' => intval($campaign->sent_count ?? 0),
'open_count' => intval($campaign->open_count ?? 0),
'click_count' => intval($campaign->click_count ?? 0),
'recipient_count' => intval($campaign->recipient_count ?? 0),
'sent_at' => $campaign->sent_at,
'scheduled_at' => $campaign->scheduled_at,
'created_at' => $campaign->created_at,
'updated_at' => $campaign->updated_at,
'created_by' => intval($campaign->created_by ?? 0),
'created_by_name' => $campaign->created_by_name ?? __('System', 'ccsp-mailer'),
'created_by_email' => $campaign->created_by_email ?? '',
'sequence_id' => intval($campaign->sequence_id ?? 0),
'recurring_id' => intval($campaign->recurring_id ?? 0),
'delay_seconds' => intval($campaign->delay_seconds ?? 0),
'utm_status' => $utm_status,
'utm_source' => $utm_source,
'utm_medium' => $utm_medium,
'utm_campaign' => $utm_campaign,
'utm_term' => $utm_term,
'utm_content' => $utm_content,
'stats' => $stats,
'settings' => $settings
);
}

wp_send_json_success(array(
'campaigns' => $response
));
}

private function get_campaigns_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$campaigns = $wpdb->get_results(
"SELECT * FROM {$wpdb->prefix}ccspmailer_campaigns WHERE campaign_type = 'normal_campaign' ORDER BY created_at DESC"
);

if (!$campaigns) {
$campaigns = array();
}

$response = array();
foreach ($campaigns as $campaign) {
$stats = $database->get_campaign_stats($campaign->id);

$response[] = array(
'id' => intval($campaign->id),
'name' => $campaign->name,
'description' => $campaign->camp_description,
'is_automation' => $campaign->is_automation,
'subject' => $campaign->email_subject,
'from_name' => $campaign->from_name,
'from_email' => $campaign->from_email,
'reply_to' => $campaign->reply_to_email,
'pre_header' => $campaign->email_preheader,
'campaign_type' => $campaign->campaign_type,
'email_types' => $campaign->email_types,
'status' => $campaign->campaign_status,

'template_id' => intval($campaign->template_id ?? 0),
'recipient_count' => intval($campaign->recipient_count ?? 0),
'sent_count' => intval($campaign->sent_count ?? 0),
'open_count' => intval($campaign->open_count ?? 0),
'click_count' => intval($campaign->click_count ?? 0),
'sent_at' => $campaign->sent_at,
'scheduled_at' => $campaign->scheduled_at,
'created_at' => $campaign->created_at,
'updated_at' => $campaign->updated_at,
'stats' => $stats
);
}

$lists = $database->get_lists();
$lists_array = array();
foreach ($lists as $list) {
$lists_array[] = array(
'id' => intval($list->id),
'name' => $list->name
);
}

$tags = $database->get_tags();
$tags_array = array();
foreach ($tags as $tag) {
$tags_array[] = array(
'id' => intval($tag->id),
'name' => $tag->name
);
}

$templates = $database->get_templates();
$templates_array = array();
foreach ($templates as $template) {
$templates_array[] = array(
'id' => intval($template->id),
'name' => $template->name
);
}

wp_send_json_success(array(
'campaigns' => $response,
'lists' => $lists_array,
'tags' => $tags_array,
'templates' => $templates_array
));
}

private function create_campaign_vue() {

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$name = sanitize_text_field($_POST['name'] ?? '');
$description = sanitize_textarea_field($_POST['description'] ?? '');

$is_automation = isset( $_POST['is_automation'] ) ? rest_sanitize_boolean( $_POST['is_automation'] ) : false;

if (empty($name)) {
wp_send_json_error(__('Campaign name is required', 'ccsp-mailer'));
}

global $wpdb;
$table = $wpdb->prefix . 'ccspmailer_campaigns';

$default_settings = array(
"track_opens" => true,
"track_clicks" => true,
"unsubscribe_link" => true,
"send_time_optimization" => false,
"view_in_browser" => false,
"keep_global_header" => true,
"keep_global_footer" => true,
"followuserpreferences" => true,

);

$default_subjects = array(
"ab_test" => true,
"subjects" => array(
array(
"text" => "subject 1",
"percentage" => 100
)
)
);

$default_utm_data = array(
"source" => "",
"medium" => "",
"campaign" => "",
"term" => "",
"content" => ""
);

$inserted = $wpdb->insert(
$table,
array(
'name' => $name,
'camp_description' => $description,
'is_automation' => $is_automation,
'campaign_type' => 'normal_campaign',
'campaign_status' => 'draft',
'settings' => json_encode($default_settings),
'email_subject' => json_encode($default_subjects),
'utm_data_json' => json_encode($default_utm_data),
'created_by' => get_current_user_id(),
'created_at' => current_time('mysql'),
'updated_at' => current_time('mysql')
),
array(
'%s',
'%s',
'%d',
'%s',
'%s',
'%s',
'%s',
'%s',
'%d',
'%s',
'%s'
)
);

if ($inserted) {
$campaign_id = $wpdb->insert_id;

$database = new CCSP_Mailer_Database();
$database->log_activity(
null,
$campaign_id,
'Admin',
'campaign_created',
'Campaign created: ' . $name,
array(
'campaign_name' => $name,
'source' => 'System',
'settings' => $default_settings,
'subjects' => $default_subjects
),
'campaign_action',
'info'
);

wp_send_json_success(array(
'message' => __('Campaign created successfully! Click "Build Campaign" to configure email details.', 'ccsp-mailer'),
'campaign_id' => $campaign_id
));

} else {
wp_send_json_error(__('Failed to create campaign', 'ccsp-mailer'));
}
}

private function edit_campaign_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$campaign_id = intval($_POST['campaign_id'] ?? 0);
if (!$campaign_id) {
wp_send_json_error(__('Invalid campaign ID', 'ccsp-mailer'));
}

$name = sanitize_text_field($_POST['name'] ?? '');
$description = sanitize_textarea_field($_POST['description'] ?? '');

if (empty($name)) {
wp_send_json_error(__('Campaign name is required', 'ccsp-mailer'));
}

$is_automation = isset($_POST['is_automation']) ? filter_var($_POST['is_automation'], FILTER_VALIDATE_BOOLEAN) : false;

$database = new CCSP_Mailer_Database();

$update_data = array(
'name' => $name,
'camp_description' => $description,
'is_automation' => $is_automation,
'updated_at' => current_time('mysql')
);

$result = $database->update_campaign($campaign_id, $update_data);

if ($result !== false) {
wp_send_json_success(__('Campaign updated successfully!', 'ccsp-mailer'));
} else {
wp_send_json_error(__('Failed to update campaign', 'ccsp-mailer'));
}
}

private function duplicate_campaign_vue() {

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$campaign_id = intval($_POST['campaign_id'] ?? 0);

if (!$campaign_id) {
wp_send_json_error(__('Invalid campaign ID', 'ccsp-mailer'));
}

global $wpdb;
$table = $wpdb->prefix . 'ccspmailer_campaigns';

$campaign = $wpdb->get_row(
$wpdb->prepare("SELECT * FROM $table WHERE id = %d", $campaign_id),
ARRAY_A
);

if (!$campaign) {
wp_send_json_error(__('Campaign not found', 'ccsp-mailer'));
}

unset($campaign['id']);

$campaign['name'] = $campaign['name'] . ' (Copy)';
$campaign['slug'] = 'campaign-' . wp_generate_password(8, false);

$campaign['campaign_status'] = 'draft';
$campaign['scheduled_at'] = null;
$campaign['sent_at'] = null;

$campaign['recipient_count'] = 0;
$campaign['sent_count'] = 0;
$campaign['open_count'] = 0;
$campaign['click_count'] = 0;

$campaign['created_at'] = current_time('mysql');
$campaign['updated_at'] = current_time('mysql');

$inserted = $wpdb->insert($table, $campaign);

if ($inserted) {

$new_campaign_id = $wpdb->insert_id;

$database = new CCSP_Mailer_Database();
$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => $campaign_id,
'actor' => get_current_user_id(),
'action' => 'campaign_duplicated',
'description' => 'Campaign duplicated: ' . $campaign['name'],
'metadata' => array(
'original_campaign_id' => $campaign_id,
'new_campaign_id' => $new_campaign_id,
'campaign_name' => $campaign['name']
),
'type' => 'campaign_action',
'severity' => 'info'
));

wp_send_json_success(array(
'campaign_id' => $new_campaign_id,
'message' => __('Campaign duplicated successfully!', 'ccsp-mailer')
));

} else {

wp_send_json_error(__('Failed to duplicate campaign', 'ccsp-mailer'));

}
}

private function delete_campaign_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$campaign_id = intval($_POST['campaign_id'] ?? 0);
if (!$campaign_id) {
wp_send_json_error(__('Invalid campaign ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$wpdb->delete(
$wpdb->prefix . 'ccspmailer_email_queue',
array('campaign_id' => $campaign_id)
);

$wpdb->delete(
$wpdb->prefix . 'ccspmailer_analytics',
array('campaign_id' => $campaign_id)
);

$result = $wpdb->delete(
$wpdb->prefix . 'ccspmailer_campaigns',
array('id' => $campaign_id)
);

if ($result) {
wp_send_json_success(__('Campaign deleted successfully!', 'ccsp-mailer'));
} else {
wp_send_json_error(__('Failed to delete campaign', 'ccsp-mailer'));
}
}

private function export_campaigns_vue() {
if (!current_user_can('manage_options')) {
wp_die(esc_html__('Unauthorized', 'ccsp-mailer'));
}

$campaign_ids_raw = isset($_GET['campaign_ids']) ? sanitize_text_field($_GET['campaign_ids']) : '';

if (empty($campaign_ids_raw)) {
wp_die(esc_html__('No campaigns selected for export', 'ccsp-mailer'));
}

$campaign_ids = array_map('intval', explode(',', $campaign_ids_raw));
$campaign_ids = array_filter($campaign_ids);

if (empty($campaign_ids)) {
wp_die(esc_html__('Invalid campaign IDs', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$placeholders = implode(',', array_fill(0, count($campaign_ids), '%d'));

$campaigns = $wpdb->get_results(
$wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_campaigns WHERE id IN ($placeholders) ORDER BY created_at DESC",
...$campaign_ids
)
);

if (!$campaigns) {
wp_die(esc_html__('No campaigns found', 'ccsp-mailer'));
}

$filename = 'campaigns_' . gmdate('Y-m-d_H-i-s') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'w');

fputcsv($output, array(
'ID',
'Name',
'Subject',
'Status',
'Type',
'Email Type',
'From Name',
'From Email',
'Reply To',
'Sent Count',
'Open Count',
'Click Count',
'Created At',
'Scheduled At',
'Sent At'
));

foreach ($campaigns as $campaign) {
fputcsv($output, array(
$campaign->id,
$campaign->name,
$campaign->email_subject,
$campaign->campaign_status,
$campaign->campaign_type,
$campaign->email_types,
$campaign->from_name,
$campaign->from_email,
$campaign->reply_to_email,
$campaign->sent_count,
$campaign->open_count,
$campaign->click_count,
$campaign->created_at,
$campaign->scheduled_at,
$campaign->sent_at
));
}
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.
fclose($output);
exit;
}

private function load_template_for_campnorm_builder() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$template_id = intval($_POST['template_id'] ?? 0);

if (!$template_id || $template_id === 0) {

wp_send_json_success(array(
'id' => 0,
'name' => 'Blank Template',
'content' => '',
'subject' => '',
'preheader' => ''
));
}

$database = new CCSP_Mailer_Database();
$template = $database->get_template_by_id($template_id);

if (!$template) {
wp_send_json_error(__('Template not found', 'ccsp-mailer'));
}

wp_send_json_success(array(
'id' => intval($template->id),
'name' => $template->name,
'content' => stripslashes($template->content),
'email_html' => stripslashes($template->email_html ?? ''),
'email_text' => stripslashes($template->email_text ?? ''),
'subject' => $template->email_subject ?? '',
'preheader' => $template->email_preheader ?? '',
'thumbnail' => $template->thumbnail ?? ''
));
}

private function get_estimated_contacts() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$list_ids = isset($_POST['list_ids']) && is_array($_POST['list_ids'])
? array_map('intval', $_POST['list_ids'])
: array();

$tag_ids = isset($_POST['tag_ids']) && is_array($_POST['tag_ids'])
? array_map('intval', $_POST['tag_ids'])
: array();

$segment_ids = isset($_POST['segment_ids']) && is_array($_POST['segment_ids'])
? array_map('intval', $_POST['segment_ids'])
: array();

$exclude_list_ids = isset($_POST['exclude_list_ids']) && is_array($_POST['exclude_list_ids'])
? array_map('intval', $_POST['exclude_list_ids'])
: array();

$exclude_tag_ids = isset($_POST['exclude_tag_ids']) && is_array($_POST['exclude_tag_ids'])
? array_map('intval', $_POST['exclude_tag_ids'])
: array();

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$where_clauses = array('1=1');
$params = array();

if (!empty($list_ids)) {
$list_placeholders = implode(',', array_fill(0, count($list_ids), '%d'));
$where_clauses[] = "s.id IN (
SELECT DISTINCT subscriber_id
FROM {$wpdb->prefix}ccspmailer_subscriber_lists
WHERE list_id IN ($list_placeholders)
)";
$params = array_merge($params, $list_ids);
}

if (!empty($tag_ids)) {
$tag_placeholders = implode(',', array_fill(0, count($tag_ids), '%d'));
$where_clauses[] = "s.id IN (
SELECT DISTINCT subscriber_id
FROM {$wpdb->prefix}ccspmailer_subscriber_tags
WHERE tag_id IN ($tag_placeholders)
)";
$params = array_merge($params, $tag_ids);
}

if (!empty($segment_ids)) {
$segment_placeholders = implode(',', array_fill(0, count($segment_ids), '%d'));
$where_clauses[] = "s.id IN (
SELECT DISTINCT subscriber_id
FROM {$wpdb->prefix}ccspmailer_subscriber_lists
WHERE list_id IN ($segment_placeholders)
)";
$params = array_merge($params, $segment_ids);
}

$where_clauses[] = "s.status = 'active'";

$where = implode(' AND ', $where_clauses);

$sql = "SELECT COUNT(DISTINCT s.id) FROM {$wpdb->prefix}ccspmailer_subscribers s WHERE $where";

if (!empty($params)) {
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$included_count = intval($wpdb->get_var($wpdb->prepare($sql, ...$params)));
} else {
$included_count = 0;
}

$excluded_count = 0;
if (!empty($exclude_list_ids) || !empty($exclude_tag_ids)) {
$exclude_where_clauses = array('1=1');
$exclude_params = array();

if (!empty($exclude_list_ids)) {
$exclude_list_placeholders = implode(',', array_fill(0, count($exclude_list_ids), '%d'));
$exclude_where_clauses[] = "s.id IN (
SELECT DISTINCT subscriber_id
FROM {$wpdb->prefix}ccspmailer_subscriber_lists
WHERE list_id IN ($exclude_list_placeholders)
)";
$exclude_params = array_merge($exclude_params, $exclude_list_ids);
}

if (!empty($exclude_tag_ids)) {
$exclude_tag_placeholders = implode(',', array_fill(0, count($exclude_tag_ids), '%d'));
$exclude_where_clauses[] = "s.id IN (
SELECT DISTINCT subscriber_id
FROM {$wpdb->prefix}ccspmailer_subscriber_tags
WHERE tag_id IN ($exclude_tag_placeholders)
)";
$exclude_params = array_merge($exclude_params, $exclude_tag_ids);
}

$exclude_where_clauses[] = "s.status = 'active'";
$exclude_where = implode(' AND ', $exclude_where_clauses);

$exclude_sql = "SELECT COUNT(DISTINCT s.id) FROM {$wpdb->prefix}ccspmailer_subscribers s WHERE $exclude_where";

if (!empty($exclude_params)) {
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$excluded_count = intval($wpdb->get_var($wpdb->prepare($exclude_sql, ...$exclude_params)));
}
}

$estimated_contacts = max(0, $included_count - $excluded_count);

$total_active_subscribers = intval($wpdb->get_var(
"SELECT COUNT(*) FROM {$wpdb->prefix}ccspmailer_subscribers WHERE status = 'active'"
));

$percentage = $total_active_subscribers > 0
? round(($estimated_contacts / $total_active_subscribers) * 100, 2)
: 0;

wp_send_json_success(array(
'estimated_contacts' => $estimated_contacts,
'total_active' => $total_active_subscribers,
'percentage' => $percentage,
'included_count' => $included_count,
'excluded_count' => $excluded_count
));
}

private function get_single_normal_campaign_for_builder() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$campaign_id = intval($_POST['campaign_id'] ?? 0);
if (!$campaign_id) {
wp_send_json_error(__('Invalid campaign ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$campaign = $wpdb->get_row($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_campaigns WHERE id = %d AND campaign_type = 'normal_campaign'",
$campaign_id
));

if (!$campaign) {
wp_send_json_error(__('Campaign not found', 'ccsp-mailer'));
}

$subjects = array(
'ab_test' => false,
'subjects' => array()
);

if (!empty($campaign->email_subject)) {
$decoded = json_decode($campaign->email_subject, true);

if (
json_last_error() === JSON_ERROR_NONE &&
is_array($decoded) &&
isset($decoded['ab_test']) &&
isset($decoded['subjects']) &&
is_array($decoded['subjects'])
) {
$subjects['ab_test'] = (bool) $decoded['ab_test'];
$subjects['subjects'] = $decoded['subjects'];
}
}

$list_ids_data = json_decode($campaign->list_ids ?? '{}', true) ?? [];
$tag_ids_data = json_decode($campaign->tag_ids ?? '{}', true) ?? [];

if (json_last_error() !== JSON_ERROR_NONE) {
$list_ids_data = [];
$tag_ids_data = [];
}

$lists_included = array_map('intval', $list_ids_data['include']['lists'] ?? []);
$lists_excluded = array_map('intval', $list_ids_data['exclude']['lists'] ?? []);

$tags_included = array_map('intval', $tag_ids_data['include']['tags'] ?? []);
$tags_excluded = array_map('intval', $tag_ids_data['exclude']['tags'] ?? []);

$segment_id = intval($list_ids_data['include']['segment'] ?? 0);

$get_entities = function($table, $ids) use ($wpdb) {
if (empty($ids)) return [];

$placeholders = implode(',', array_fill(0, count($ids), '%d'));
$query = $wpdb->prepare(
"SELECT id, name FROM {$table} WHERE id IN ($placeholders)",
...$ids
);
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
return $wpdb->get_results($query);
};

$lists_included_data = $get_entities(
$wpdb->prefix . 'ccspmailer_lists',
$lists_included
);

$lists_excluded_data = $get_entities(
$wpdb->prefix . 'ccspmailer_lists',
$lists_excluded
);

$tags_included_data = $get_entities(
$wpdb->prefix . 'ccspmailer_tags',
$tags_included
);

$tags_excluded_data = $get_entities(
$wpdb->prefix . 'ccspmailer_tags',
$tags_excluded
);

$utm = json_decode($campaign->utm_data_json, true) ?? array();

$add_utm = !empty($campaign->utm_status) && $campaign->utm_status !== 'pending';

$segment_conditions = array();
if (!empty($campaign->segment_conditions)) {
$decoded = json_decode($campaign->segment_conditions, true);
if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
$segment_conditions = $decoded;
}
}

$advanced_filter_conditions = array();
if (!empty($campaign->advanced_filter)) {
$decoded = json_decode($campaign->advanced_filter, true);
if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
$advanced_filter_conditions = $decoded;
}
}

$settings = json_decode($campaign->settings ?? '{}', true);
$settings = (json_last_error() === JSON_ERROR_NONE && is_array($settings))
? $settings
: array();

$settings = wp_parse_args($settings, array(
'track_opens' => false,
'track_clicks' => false,
'unsubscribe_link' => true,
'send_time_optimization' => false,
'a_b_test' => false,
'keep_global_header' => true,
'keep_global_footer' => true,
'view_in_browser' => false,
"followuserpreferences" => true,
));

$schedule_type = $campaign->schedule_type ?? 'immediate';
$schedule_range = null;

if ($schedule_type === 'range' && !empty($campaign->normal_sendrange_start) && !empty($campaign->normal_sendrange_end)) {
$schedule_range = array(
$campaign->normal_sendrange_start,
$campaign->normal_sendrange_end
);
}

$response = array(

'campaign' => array(
'id' => intval($campaign->id),
'name' => $campaign->name,
'description' => $campaign->camp_description,
'email_type' => $campaign->email_types,
'status' => $campaign->campaign_status,
'created_at' => $campaign->created_at,
'updated_at' => $campaign->updated_at
),

'email' => array(
'content' => stripslashes($campaign->email_body_content),
'template_id' => intval($campaign->template_id ?? 0),
'from' => array(
'use_global' => false,
'name' => $campaign->from_name,
'email' => $campaign->from_email
),
'reply_to_email' => $campaign->reply_to_email,
'reply_to_name' => $campaign->reply_to_name,
'preheader' => $campaign->email_preheader ?? ''
),

'subjects' => $subjects,

'recipients' => json_decode($campaign->recipient_filter_json ?? '{}', true) ?? array(),

'utm' => array(
'enabled' => $add_utm,
'parameters' => $utm
),

'settings' => $settings,

'schedule' => array(
'type' => $schedule_type,
'scheduled_at' => $campaign->scheduled_at,
'range' => $schedule_range,
'sent_at' =>$campaign->sent_at,
'sending_started_at' => $campaign->sending_started_at,
'sending_completed_at' => $campaign->sending_completed_at,
),

'stats' => array(
'recipient_count' => intval($campaign->recipient_count ?? 0),
'sent_count' => intval($campaign->sent_count ?? 0),
'open_count' => intval($campaign->open_count ?? 0),
'click_count' => intval($campaign->click_count ?? 0)
)
);

wp_send_json_success($response);
}

private function save_normal_campaign_draft_wizard() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$campaign_id = intval($_POST['campaign_id'] ?? 0);
$data_json = isset($_POST['data']) ? stripslashes($_POST['data']) : '{}';
$payload = json_decode($data_json, true);

if (json_last_error() !== JSON_ERROR_NONE) {
wp_send_json_error(__('Invalid campaign data', 'ccsp-mailer'));
}
if (!$campaign_id) {
wp_send_json_error(__('Invalid campaign ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_campaigns';

$campaign_meta = $payload['campaign'] ?? array();
$email = $payload['email'] ?? array();

$email['content'] = $this->validate_email_content_or_error(
$email['content'] ?? ''
);

$subjects = $payload['subjects'] ?? array();
$recipients = $payload['recipients'] ?? array();
$utm = $payload['utm'] ?? array();
$settings = $payload['settings'] ?? array();
$schedule = $payload['schedule'] ?? array();

$subjects_json = wp_json_encode($subjects ?: array('ab_test' => false, 'subjects' => array(array('text' => '', 'percentage' => 100))));

$include_lists = !empty($recipients['include']['lists']) ? array_map('intval', (array)$recipients['include']['lists']) : array();
$include_tags = !empty($recipients['include']['tags']) ? array_map('intval', (array)$recipients['include']['tags']) : array();
$exclude_lists = !empty($recipients['exclude']['lists']) ? array_map('intval', (array)$recipients['exclude']['lists']) : array();
$exclude_tags = !empty($recipients['exclude']['tags']) ? array_map('intval', (array)$recipients['exclude']['tags']) : array();
$segment_id = intval($recipients['include']['segment_id'] ?? $recipients['segment_id'] ?? 0);

$recipient_filter = array(
'include' => array(
'lists' => array_values($include_lists),
'tags' => array_values($include_tags),
'segment' => $segment_id
),
'exclude' => array(
'lists' => array_values($exclude_lists),
'tags' => array_values($exclude_tags)
),
'segment_conditions' => isset($recipients['segment_conditions']) ? $recipients['segment_conditions'] : null,
'advanced_filter' => isset($recipients['advanced_filter']) ? $recipients['advanced_filter'] : null,
'coverage' => isset($recipients['coverage']) ? floatval($recipients['coverage']) : null
);

if (!empty($recipients) && is_array($recipients) && (
isset($recipients['active_tab']) || isset($recipients['primary_filter']) || isset($recipients['segment_ids'])
)) {
$recipient_filter_to_save = $recipients;
} else {
$recipient_filter_to_save = $recipient_filter;
}

$recipient_filter_json = wp_json_encode($recipient_filter_to_save);
if ($recipient_filter_json === false) {
$recipient_filter_json = wp_json_encode(array());
}

if (!empty($email['from']['use_global'])) {
$from_name = $database->get_setting_op('email_from_name', '');
$from_email = $database->get_setting_op('email_from_address', '');
$reply_to_email = $database->get_setting_op('email_reply_to', '');
$reply_to_name = $database->get_setting_op('email_reply_to_name', '');

} else {
$from_name = sanitize_text_field($email['from']['name'] ?? '');
$from_email = sanitize_email($email['from']['email'] ?? '');
$reply_to_email = sanitize_email($email['reply_to_email'] ?? '');
$reply_to_name = sanitize_text_field($email['reply_to_name'] ?? '');
}

$utm_enabled = !empty($utm['enabled']);
$utm_params = $utm['parameters'] ?? array();
$utm_status = $utm_enabled && !empty($utm_params) ? 'applied' : 'pending';
$utm_data_json = wp_json_encode(array(
'source' => sanitize_text_field($utm_params['source'] ?? ''),
'medium' => sanitize_text_field($utm_params['medium'] ?? ''),
'campaign'=> sanitize_text_field($utm_params['name'] ?? $utm_params['campaign'] ?? ''),
'term' => sanitize_text_field($utm_params['term'] ?? ''),
'content' => sanitize_text_field($utm_params['content'] ?? '')
));

$schedule_type = sanitize_text_field($schedule['type'] ?? 'immediate');
$scheduled_at = null;
$normal_start = null;
$normal_end = null;
if ($schedule_type === 'schedule' && !empty($schedule['scheduled_at'])) {
$scheduled_at = sanitize_text_field($schedule['scheduled_at']);
} elseif ($schedule_type === 'range' && !empty($schedule['range']) && is_array($schedule['range']) && count($schedule['range']) === 2) {
$normal_start = sanitize_text_field($schedule['range'][0]);
$normal_end = sanitize_text_field($schedule['range'][1]);
}

$settings_json = wp_json_encode($settings);

$update_data = array(
'name' => sanitize_text_field($campaign_meta['name'] ?? ''),
'camp_description' => sanitize_textarea_field($campaign_meta['description'] ?? ''),
'email_subject' => $subjects_json,
'email_body_content' =>$email['content'] ?? '',
'email_types' => sanitize_text_field($campaign_meta['email_type'] ?? $campaign_meta['email_types'] ?? 'newsletter'),
'from_name' => $from_name,
'from_email' => $from_email,
'reply_to_email' => $reply_to_email,
'reply_to_name' => $reply_to_name,
'email_preheader' => sanitize_text_field($email['preheader'] ?? ''),
'recipient_filter_json' => $recipient_filter_json,
'schedule_type' => $schedule_type,
'scheduled_at' => $scheduled_at,
'normal_sendrange_start' => $normal_start,
'normal_sendrange_end' => $normal_end,
'utm_status' => $utm_status,
'utm_data_json' => $utm_data_json,
'settings' => $settings_json,
'updated_at' => current_time('mysql'),
'campaign_status' => 'draft'
);

foreach ($update_data as $k => $v) {
if ($v === null) unset($update_data[$k]);
}

$res = $wpdb->update($table, $update_data, array('id' => $campaign_id));
if ($res === false) {
wp_send_json_error(__('Failed to save draft', 'ccsp-mailer'));
}

$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => $campaign_id,
'actor' => get_current_user_id(),
'action' => 'campaign_draft_saved',
'description' => 'Normal campaign draft saved via builder wizard',
'metadata' => array('campaign_name' => $update_data['name']),
'type' => 'campaign_action',
'severity' => 'info'
));

wp_send_json_success(array('message' => __('Draft saved successfully!', 'ccsp-mailer'), 'campaign_id' => $campaign_id));
}

private function save_and_send_normal_campaign_wizard() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$campaign_id = intval($_POST['campaign_id'] ?? 0);
$data_json = isset($_POST['data']) ? stripslashes($_POST['data']) : '{}';
$payload = json_decode($data_json, true);

if (json_last_error() !== JSON_ERROR_NONE) {
wp_send_json_error(__('Invalid campaign data', 'ccsp-mailer'));
}
if (!$campaign_id) {
wp_send_json_error(__('Invalid campaign ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();
$table = $wpdb->prefix . 'ccspmailer_campaigns';

$campaign_meta = $payload['campaign'] ?? array();
$email = $payload['email'] ?? array();

$email['content'] = $this->validate_email_content_or_error(
$email['content'] ?? ''
);

$subjects = $payload['subjects'] ?? array();
$recipients = $payload['recipients'] ?? array();
$utm = $payload['utm'] ?? array();
$settings = $payload['settings'] ?? array();
$schedule = $payload['schedule'] ?? array();

if (empty($campaign_meta['name'])) {
wp_send_json_error(__('Campaign name is required', 'ccsp-mailer'));
}
if (empty($email['content'])) {
wp_send_json_error(__('Email content is required', 'ccsp-mailer'));
}
if (empty($subjects) || !is_array($subjects)) {
wp_send_json_error(__('At least one subject is required', 'ccsp-mailer'));
}
if (isset($subjects['subjects']) && is_array($subjects['subjects']) && count($subjects['subjects']) > 1) {
$total = 0;
foreach ($subjects['subjects'] as $s) {
$total += intval($s['percentage'] ?? 0);
}
if ($total !== 100) {
wp_send_json_error(__('Subject percentages must sum to 100%', 'ccsp-mailer'));
}
}

$subjects_json = wp_json_encode($subjects ?: array('ab_test' => false, 'subjects' => array(array('text' => '', 'percentage' => 100))));

$include_lists = !empty($recipients['include']['lists']) ? array_map('intval', (array)$recipients['include']['lists']) : array();
$include_tags = !empty($recipients['include']['tags']) ? array_map('intval', (array)$recipients['include']['tags']) : array();
$exclude_lists = !empty($recipients['exclude']['lists']) ? array_map('intval', (array)$recipients['exclude']['lists']) : array();
$exclude_tags = !empty($recipients['exclude']['tags']) ? array_map('intval', (array)$recipients['exclude']['tags']) : array();
$segment_id = intval($recipients['include']['segment_id'] ?? $recipients['segment_id'] ?? 0);

$recipient_filter = array(
'include' => array(
'lists' => array_values($include_lists),
'tags' => array_values($include_tags),
'segment' => $segment_id
),
'exclude' => array(
'lists' => array_values($exclude_lists),
'tags' => array_values($exclude_tags),
'segment' => null
),
'segment_conditions' => isset($recipients['segment_conditions']) ? $recipients['segment_conditions'] : null,
'advanced_filter' => isset($recipients['advanced_filter']) ? $recipients['advanced_filter'] : null,
'coverage' => isset($recipients['coverage']) ? floatval($recipients['coverage']) : null
);

if (!empty($recipients) && is_array($recipients) && (
isset($recipients['active_tab']) || isset($recipients['primary_filter']) || isset($recipients['segment_ids'])
)) {
$recipient_filter_to_save = $recipients;
} else {
$recipient_filter_to_save = $recipient_filter;
}

$recipient_filter_json = wp_json_encode($recipient_filter_to_save);
if ($recipient_filter_json === false) {
$recipient_filter_json = wp_json_encode(array());
}

if (!empty($email['from']['use_global'])) {
$from_name = $database->get_setting_op('email_from_name', '');
$from_email = $database->get_setting_op('email_from_address', '');
$reply_to_email = $database->get_setting_op('email_reply_to', '');
$reply_to_name = $database->get_setting_op('email_reply_to_name', '');

} else {
$from_name = sanitize_text_field($email['from']['name'] ?? '');
$from_email = sanitize_email($email['from']['email'] ?? '');
$reply_to_email = sanitize_email($email['reply_to_email'] ?? '');
$reply_to_name = sanitize_text_field($email['reply_to_name'] ?? '');
}

$utm_enabled = !empty($utm['enabled']);
$utm_params = $utm['parameters'] ?? array();
$utm_status = $utm_enabled && !empty($utm_params) ? 'applied' : 'pending';
$utm_data_json = wp_json_encode(array(
'source' => sanitize_text_field($utm_params['source'] ?? ''),
'medium' => sanitize_text_field($utm_params['medium'] ?? ''),
'campaign'=> sanitize_text_field($utm_params['name'] ?? $utm_params['campaign'] ?? ''),
'term' => sanitize_text_field($utm_params['term'] ?? ''),
'content' => sanitize_text_field($utm_params['content'] ?? '')
));

$schedule_type = sanitize_text_field($schedule['type'] ?? 'immediate');
$scheduled_at = null;
$normal_start = null;
$normal_end = null;
if ($schedule_type === 'schedule' && !empty($schedule['scheduled_at'])) {
$scheduled_at = sanitize_text_field($schedule['scheduled_at']);
} elseif ($schedule_type === 'range' && !empty($schedule['range']) && is_array($schedule['range']) && count($schedule['range']) === 2) {
$normal_start = sanitize_text_field($schedule['range'][0]);
$normal_end = sanitize_text_field($schedule['range'][1]);
$scheduled_at = $normal_start;
} elseif ($schedule_type === 'immediate') {
$scheduled_at = current_time('mysql');
}

$settings_json = wp_json_encode($settings);

$update_data = array(
'name' => sanitize_text_field($campaign_meta['name'] ?? ''),
'camp_description' => sanitize_textarea_field($campaign_meta['description'] ?? ''),
'email_subject' => $subjects_json,
'email_body_content' => $email['content'] ?? '',
'email_types' => sanitize_text_field($campaign_meta['email_type'] ?? $campaign_meta['email_types'] ?? 'newsletter'),
'from_name' => $from_name,
'from_email' => $from_email,
'reply_to_email' => $reply_to_email,
'reply_to_name' => $reply_to_name,
'email_preheader' => sanitize_text_field($email['preheader'] ?? ''),
'recipient_filter_json' => $recipient_filter_json,
'schedule_type' => $schedule_type,
'scheduled_at' => $scheduled_at,
'normal_sendrange_start' => $normal_start,
'normal_sendrange_end' => $normal_end,
'utm_status' => $utm_status,
'utm_data_json' => $utm_data_json,
'settings' => $settings_json,
'updated_at' => current_time('mysql'),
'campaign_status' => 'scheduled'
);

foreach ($update_data as $k => $v) {
if ($v === null) unset($update_data[$k]);
}

$res = $wpdb->update($table, $update_data, array('id' => $campaign_id));
if ($res === false) {
wp_send_json_error(__('Failed to save campaign', 'ccsp-mailer'));
}

$current_user = wp_get_current_user();
$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => $campaign_id,
'actor' => $current_user->display_name,
'action' => 'campaign_saved_and_scheduled',
'description' => sprintf('Normal campaign saved and scheduled for %s sending via builder wizard', $schedule_type),
'metadata' => array(
'campaign_name' => $update_data['name'],
'schedule_type' => $schedule_type,
'scheduled_at' => $scheduled_at
),
'type' => 'campaign_action',
'severity' => 'success'
));

if ($schedule_type === 'immediate') {
ccsp_log('save_and_send_normal_campaign_wizard: Schedule type is IMMEDIATE - triggering ccspmailer_process_normal_campaigns_handler');

if (!class_exists('CCSP_Mailer')) {
require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp-mailer.php';
}

$mailer = new CCSP_Mailer();

try {

$mailer->ccspmailer_process_normal_campaigns_handler();

ccsp_log('save_and_send_normal_campaign_wizard: Normal campaign handler executed successfully for immediate campaign');

$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => $campaign_id,
'actor' => 'System',
'action' => 'immediate_campaign_handler_executed',
'description' => 'Normal campaign handler executed immediately for instant send campaign',
'metadata' => array(
'campaign_id' => $campaign_id,
'campaign_name' => $update_data['name'],
'execution_time' => current_time('mysql')
),
'type' => 'campaign_action',
'severity' => 'success'
));

} catch (Throwable $e) {
ccsp_log('save_and_send_normal_campaign_wizard: Exception while executing normal campaign handler: ' . $e->getMessage());

$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => $campaign_id,
'actor' => 'System',
'action' => 'immediate_campaign_handler_error',
'description' => 'Exception occurred while executing normal campaign handler for immediate send: ' . $e->getMessage(),
'metadata' => array(
'campaign_id' => $campaign_id,
'campaign_name' => $update_data['name'],
'error' => $e->getMessage(),
'file' => $e->getFile(),
'line' => $e->getLine()
),
'type' => 'campaign_action',
'severity' => 'warning'
));
}
}

wp_send_json_success(array(
'message' => $schedule_type === 'immediate'
? __('Campaign saved and processing started immediately!', 'ccsp-mailer')
: sprintf(
/* translators: %s: Schedule type */
__('Campaign saved and scheduled for %s sending!', 'ccsp-mailer'),
$schedule_type
),
'campaign_id' => $campaign_id,
'scheduled_at' => $scheduled_at,
'schedule_type' => $schedule_type,
));

}

private function assign_tags_to_campaign_subscribers() {
$campaign_id = intval($_POST['campaign_id']);
$tag_ids = array_filter(array_map('intval', explode(',', sanitize_text_field($_POST['tag_ids'] ?? ''))));
$audience = sanitize_text_field($_POST['audience'] ?? '');

if (!$campaign_id || empty($tag_ids) || !in_array($audience, ['opened', 'clicked', 'not_opened', 'not_clicked'])) {
wp_send_json_error('Invalid parameters');
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$subscriber_ids = $this->get_campaign_subscribers_by_engagement($campaign_id, $audience);

if (empty($subscriber_ids)) {
wp_send_json_error('No subscribers found for this audience');
}

$assigned_count = 0;
$current_user_id = get_current_user_id();

foreach ($subscriber_ids as $subscriber_id) {
foreach ($tag_ids as $tag_id) {
$result = $wpdb->query($wpdb->prepare(
"INSERT INTO {$wpdb->prefix}ccspmailer_subscriber_tags
(subscriber_id, tag_id, source, created_by, tagged_at)
VALUES (%d, %d, %s, %d, NOW())
ON DUPLICATE KEY UPDATE tagged_at = NOW()",
$subscriber_id,
$tag_id,
'campaign_engagement',
$current_user_id
));

if ($result) {
$assigned_count++;
}
}
}

wp_send_json_success([
'message' => sprintf('Tags assigned to %d subscriber records', $assigned_count),
'count' => $assigned_count
]);
}

private function assign_list_to_campaign_subscribers() {
$campaign_id = intval($_POST['campaign_id']);
$list_id = intval($_POST['list_id']);
$audience = sanitize_text_field($_POST['audience'] ?? '');

if (!$campaign_id || !$list_id || !in_array($audience, ['opened', 'clicked', 'not_opened', 'not_clicked'])) {
wp_send_json_error('Invalid parameters');
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$subscriber_ids = $this->get_campaign_subscribers_by_engagement($campaign_id, $audience);

if (empty($subscriber_ids)) {
wp_send_json_error('No subscribers found for this audience');
}

$assigned_count = 0;
$current_user_id = get_current_user_id();

foreach ($subscriber_ids as $subscriber_id) {
$result = $wpdb->query($wpdb->prepare(
"INSERT INTO {$wpdb->prefix}ccspmailer_subscriber_lists
(subscriber_id, list_id, source, created_by, created_at)
VALUES (%d, %d, %s, %d, NOW())
ON DUPLICATE KEY UPDATE created_at = NOW()",
$subscriber_id,
$list_id,
'campaign_engagement',
$current_user_id
));

if ($result) {
$assigned_count++;
}
}

wp_send_json_success([
'message' => sprintf('List assigned to %d subscribers', $assigned_count),
'count' => $assigned_count
]);
}

private function get_campaign_subscribers_by_engagement($campaign_id, $audience) {
global $wpdb;

switch ($audience) {
case 'opened':

$sql = $wpdb->prepare(
"SELECT DISTINCT subscriber_id FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'opened'",
$campaign_id
);
break;

case 'clicked':

$sql = $wpdb->prepare(
"SELECT DISTINCT subscriber_id FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'clicked'",
$campaign_id
);
break;

case 'not_opened':

$sql = $wpdb->prepare(
"SELECT DISTINCT a.subscriber_id
FROM {$wpdb->prefix}ccspmailer_analytics a
WHERE a.campaign_id = %d AND a.event_type = 'sent'
AND a.subscriber_id NOT IN (
SELECT DISTINCT subscriber_id FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'opened'
)",
$campaign_id,
$campaign_id
);
break;

case 'not_clicked':

$sql = $wpdb->prepare(
"SELECT DISTINCT a.subscriber_id
FROM {$wpdb->prefix}ccspmailer_analytics a
WHERE a.campaign_id = %d AND a.event_type = 'sent'
AND a.subscriber_id NOT IN (
SELECT DISTINCT subscriber_id FROM {$wpdb->prefix}ccspmailer_analytics
WHERE campaign_id = %d AND event_type = 'clicked'
)",
$campaign_id,
$campaign_id
);
break;

default:
return [];
}
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$results = $wpdb->get_col($sql);
return array_filter(array_map('intval', $results));
}

private function get_all_emails_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$page = max(1, intval($_POST['page'] ?? 1));
$per_page = max(1, min(1000000000, intval($_POST['per_page'] ?? 20)));

$search = isset($_POST['search']) ? sanitize_text_field(wp_unslash($_POST['search'])) : '';
$status = isset($_POST['status']) ? sanitize_text_field(wp_unslash($_POST['status'])) : '';
$campaign_id = isset($_POST['campaign_id']) ? intval($_POST['campaign_id']) : 0;
$date_from = isset($_POST['date_from']) ? sanitize_text_field(wp_unslash($_POST['date_from'])) : '';
$date_to = isset($_POST['date_to']) ? sanitize_text_field(wp_unslash($_POST['date_to'])) : '';

$date_from_value = $date_from ? gmdate('Y-m-d 00:00:00', strtotime($date_from)) : '';
$date_to_value = $date_to ? gmdate('Y-m-d 23:59:59', strtotime($date_to)) : '';

$where = array('1=1');
$params = array();

if ($search !== '') {
$where[] = "(eq.email_to LIKE %s OR eq.email_subject LIKE %s OR c.name LIKE %s OR CONCAT(COALESCE(s.first_name, ''), ' ', COALESCE(s.last_name, '')) LIKE %s)";
$like = '%' . $wpdb->esc_like($search) . '%';
$params[] = $like;
$params[] = $like;
$params[] = $like;
$params[] = $like;
}

if ($status !== '') {
$where[] = 'eq.status = %s';
$params[] = $status;
}

if ($campaign_id) {
$where[] = 'eq.campaign_id = %d';
$params[] = $campaign_id;
}

if ($date_from_value !== '') {
$where[] = 'eq.created_at >= %s';
$params[] = $date_from_value;
}

if ($date_to_value !== '') {
$where[] = 'eq.created_at <= %s';
$params[] = $date_to_value;
}

$where_sql = implode(' AND ', $where);

$base_from = "FROM {$wpdb->prefix}ccspmailer_email_queue eq
LEFT JOIN {$wpdb->prefix}ccspmailer_campaigns c ON eq.campaign_id = c.id
LEFT JOIN {$wpdb->prefix}ccspmailer_subscribers s ON eq.subscriber_id = s.id
WHERE {$where_sql}";

$count_sql = "SELECT COUNT(*) AS total_count {$base_from}";
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$count_query = $wpdb->prepare($count_sql, $params);
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$count_row = $wpdb->get_row($count_query);
$total = intval($count_row->total_count ?? 0);

$stats_sql = "SELECT
SUM(CASE WHEN eq.status = 'sent' THEN 1 ELSE 0 END) AS sent_count,
SUM(CASE WHEN eq.status = 'processing' THEN 1 ELSE 0 END) AS processing_count,
SUM(CASE WHEN eq.status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
SUM(CASE WHEN eq.status = 'failed' THEN 1 ELSE 0 END) AS failed_count,
SUM(CASE WHEN eq.status = 'bounced' THEN 1 ELSE 0 END) AS bounced_count,
COUNT(DISTINCT CASE WHEN eq.campaign_id IS NOT NULL AND eq.campaign_id <> 0 THEN eq.campaign_id END) AS campaign_count
{$base_from}";
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$stats_query = $wpdb->prepare($stats_sql, $params);
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$stats_row = $wpdb->get_row($stats_query);

$campaigns_sql = "SELECT DISTINCT eq.campaign_id, c.name AS campaign_name {$base_from} AND eq.campaign_id IS NOT NULL GROUP BY eq.campaign_id, c.name ORDER BY c.name ASC";
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$campaigns_query = $wpdb->prepare($campaigns_sql, $params);
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$campaigns = $wpdb->get_results($campaigns_query);

$offset = ($page - 1) * $per_page;

$data_sql = "SELECT
eq.id,
eq.from_email,
eq.from_name,
eq.email_to,
eq.email_subject,
eq.email_preheader,
eq.email_reply_to,
eq.status,
eq.error_message,
eq.attempts,
eq.scheduled_at,
eq.sent_at,
eq.delivered_at,
eq.created_at,
eq.campaign_id,
eq.subscriber_id,
c.name AS campaign_name,
s.first_name,
s.last_name,
CONCAT(s.first_name, ' ', s.last_name) AS subscriber_name,
eq.email_body AS email_content
{$base_from}
ORDER BY eq.created_at DESC
LIMIT %d OFFSET %d";
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$data_query = $wpdb->prepare($data_sql, array_merge($params, array($per_page, $offset)));
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$emails = $wpdb->get_results($data_query);

$response = array();
foreach ($emails as $email) {
$response[] = array(
'id' => intval($email->id),
'from_email' => $email->from_email,
'from_name' => $email->from_name,
'email_to' => $email->email_to,
'email_subject' => $email->email_subject,
'email_preheader' => $email->email_preheader,
'email_reply_to' => $email->email_reply_to,
'status' => $email->status,
'error_message' => $email->error_message,
'attempts' => intval($email->attempts),
'scheduled_at' => $email->scheduled_at,
'sent_at' => $email->sent_at,
'delivered_at' => $email->delivered_at,
'created_at' => $email->created_at,
'campaign_id' => intval($email->campaign_id),
'campaign_name' => $email->campaign_name,
'subscriber_id' => intval($email->subscriber_id),
'first_name' => $email->first_name,
'last_name' => $email->last_name,
'subscriber_name' => trim(($email->first_name ?: '') . ' ' . ($email->last_name ?: '')),
'email_content' => $email->email_content
);
}

$stats = array(
'total_emails' => $total,
'sent_count' => intval($stats_row->sent_count ?? 0),
'processing_count' => intval($stats_row->processing_count ?? 0),
'pending_count' => intval($stats_row->pending_count ?? 0),
'failed_count' => intval($stats_row->failed_count ?? 0),
'bounced_count' => intval($stats_row->bounced_count ?? 0),
'campaign_count' => intval($stats_row->campaign_count ?? 0),
);

$campaign_list = array();
foreach ($campaigns as $campaign) {
$campaign_list[] = array(
'id' => intval($campaign->campaign_id),
'name' => $campaign->campaign_name
);
}

wp_send_json_success(array(
'emails' => $response,
'stats' => $stats,
'campaigns' => $campaign_list,
'pagination' => array(
'total' => $total,
'current_page' => $page,
'per_page' => $per_page,
),
));
}

private function get_email_details_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$email_id = intval($_POST['email_id'] ?? 0);

if (!$email_id) {
wp_send_json_error(__('Invalid email ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$email = $wpdb->get_row($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_email_queue WHERE id = %d",
$email_id
));

if (!$email) {
wp_send_json_error(__('Email not found', 'ccsp-mailer'));
}

$subscriber_name = null;
if (!empty($email->subscriber_id)) {
$subscriber = $wpdb->get_row($wpdb->prepare(
"SELECT first_name, last_name FROM {$wpdb->prefix}ccspmailer_subscribers WHERE id = %d",
$email->subscriber_id
));

if ($subscriber) {
$subscriber_name = trim($subscriber->first_name . ' ' . $subscriber->last_name);
if (empty($subscriber_name)) {
$subscriber_name = null;
}
}
}

$response = array(
'id' => intval($email->id),
'campaign_id' => intval($email->campaign_id),
'subscriber_id' => intval($email->subscriber_id),
'email_to' => $email->email_to,
'email_subject' => $email->email_subject,
'email_preheader' => $email->email_preheader,
'email_body' => $email->email_body,
'from_name' => $email->from_name,
'from_email' => $email->from_email,
'email_reply_to_name' => $email->email_reply_to_name,
'email_reply_to' => $email->email_reply_to,
'status' => $email->status,
'scheduled_at' => $email->scheduled_at,
'sent_at' => $email->sent_at,
'created_at' => $email->created_at,
'attempts' => intval($email->attempts),
'error_message' => $email->error_message,
'subscriber_name' => $subscriber_name
);

wp_send_json_success($response);
}

private function resend_email_queue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$email_id = intval($_POST['email_id'] ?? 0);
if (!$email_id) {
wp_send_json_error(__('Invalid email ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$email = $wpdb->get_row($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_email_queue WHERE id = %d",
$email_id
));

if (!$email) {
wp_send_json_error(__('Email not found', 'ccsp-mailer'));
}

$result = $wpdb->update(
$wpdb->prefix . 'ccspmailer_email_queue',
array(
'status' => 'pending',
'attempts' => intval($email->attempts) + 1,
'error_message' => '',
'updated_at' => current_time('mysql'),
'scheduled_at' => current_time('mysql')
),
array('id' => $email_id)
);

if ($result !== false) {
wp_send_json_success(__('Email queued for resending', 'ccsp-mailer'));
} else {
wp_send_json_error(__('Failed to resend email', 'ccsp-mailer'));
}
}

private function delete_email_queue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$email_id = intval($_POST['email_id'] ?? 0);
if (!$email_id) {
wp_send_json_error(__('Invalid email ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$result = $wpdb->delete(
$wpdb->prefix . 'ccspmailer_email_queue',
array('id' => $email_id),
array('%d')
);

if ($result) {
wp_send_json_success(__('Email deleted successfully', 'ccsp-mailer'));
} else {
wp_send_json_error(__('Failed to delete email', 'ccsp-mailer'));
}
}

private function bulk_resend_emails() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$email_ids_raw = isset($_POST['email_ids']) ? sanitize_text_field($_POST['email_ids']) : '';
if (empty($email_ids_raw)) {
wp_send_json_error(__('No emails selected', 'ccsp-mailer'));
}

$email_ids = array_map('intval', explode(',', $email_ids_raw));
$email_ids = array_filter($email_ids);

if (empty($email_ids)) {
wp_send_json_error(__('Invalid email IDs', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$placeholders = implode(',', array_fill(0, count($email_ids), '%d'));

$result = $wpdb->query($wpdb->prepare(
"UPDATE {$wpdb->prefix}ccspmailer_email_queue
SET status = 'pending',
attempts = attempts + 1,
error_message = '',
updated_at = %s,
scheduled_at = %s
WHERE id IN ($placeholders)",
array_merge(array(current_time('mysql'), current_time('mysql')), $email_ids)
));

if ($result !== false) {

wp_send_json_success(array(
'message' => sprintf(
/* translators: %d: Number of emails queued */
__('%d email(s) queued for resending', 'ccsp-mailer'),
count($email_ids)
),
));

} else {
wp_send_json_error(__('Failed to resend emails', 'ccsp-mailer'));
}
}

private function bulk_delete_emails() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$email_ids_raw = isset($_POST['email_ids']) ? sanitize_text_field($_POST['email_ids']) : '';
if (empty($email_ids_raw)) {
wp_send_json_error(__('No emails selected', 'ccsp-mailer'));
}

$email_ids = array_map('intval', explode(',', $email_ids_raw));
$email_ids = array_filter($email_ids);

if (empty($email_ids)) {
wp_send_json_error(__('Invalid email IDs', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$placeholders = implode(',', array_fill(0, count($email_ids), '%d'));

$result = $wpdb->query($wpdb->prepare(
"DELETE FROM {$wpdb->prefix}ccspmailer_email_queue WHERE id IN ($placeholders)",
$email_ids
));

if ($result !== false) {

wp_send_json_success(array(
'message' => sprintf(
/* translators: %d: Number of emails deleted */
__('%d email(s) deleted successfully', 'ccsp-mailer'),
$result
),
));

} else {
wp_send_json_error(__('Failed to delete emails', 'ccsp-mailer'));
}
}

private function export_emails_vue() {
if (!current_user_can('manage_options')) {
wp_die(esc_html__('Unauthorized', 'ccsp-mailer'));
}

$email_ids_raw = isset($_GET['email_ids']) ? sanitize_text_field($_GET['email_ids']) : '';

if (empty($email_ids_raw)) {
wp_die(esc_html__('No emails to export', 'ccsp-mailer'));
}

$email_ids = array_map('intval', explode(',', $email_ids_raw));
$email_ids = array_filter($email_ids);

if (empty($email_ids)) {
wp_die(esc_html__('Invalid email IDs', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$placeholders = implode(',', array_fill(0, count($email_ids), '%d'));

$emails = $wpdb->get_results($wpdb->prepare(
"SELECT
eq.id,
eq.email,
eq.subject,
eq.status,
eq.error_message,
eq.attempts,
eq.scheduled_at,
eq.sent_at,
eq.created_at,
c.name as campaign_name,
CONCAT(s.first_name, ' ', s.last_name) as subscriber_name
FROM {$wpdb->prefix}ccspmailer_email_queue eq
LEFT JOIN {$wpdb->prefix}ccspmailer_campaigns c ON eq.campaign_id = c.id
LEFT JOIN {$wpdb->prefix}ccspmailer_subscribers s ON eq.subscriber_id = s.id
WHERE eq.id IN ($placeholders)
ORDER BY eq.created_at DESC",
$email_ids
));

if (!$emails) {

wp_die( esc_html__( 'No emails found', 'ccsp-mailer' ) );

}

$filename = 'emails_' . gmdate('Y-m-d_H-i-s') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'w');

fputcsv($output, array(
'Email ID',
'Recipient Email',
'Subject',
'Status',
'Campaign',
'Subscriber',
'Attempts',
'Error Message',
'Scheduled At',
'Sent At',
'Created At'
));

foreach ($emails as $email) {
fputcsv($output, array(
$email->id,
$email->email,
$email->subject,
$email->status,
$email->campaign_name ?: 'N/A',
$email->subscriber_name ?: 'N/A',
$email->attempts,
$email->error_message,
$email->scheduled_at,
$email->sent_at ?: 'Not sent',
$email->created_at
));
}
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.
fclose($output);
exit;
}

private function get_subscriber_details_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$subscriber_id = intval($_POST['subscriber_id'] ?? 0);
if (!$subscriber_id) {
wp_send_json_error(__('Invalid subscriber ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$subscriber = $wpdb->get_row($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_subscribers WHERE id = %d",
$subscriber_id
));

if (!$subscriber) {
wp_send_json_error(__('Subscriber not found', 'ccsp-mailer'));
}

$lists = $wpdb->get_results($wpdb->prepare(
"SELECT l.* FROM {$wpdb->prefix}ccspmailer_lists l
INNER JOIN {$wpdb->prefix}ccspmailer_subscriber_lists sl ON l.id = sl.list_id
WHERE sl.subscriber_id = %d",
$subscriber_id
));

$tags = $wpdb->get_results($wpdb->prepare(
"SELECT t.* FROM {$wpdb->prefix}ccspmailer_tags t
INNER JOIN {$wpdb->prefix}ccspmailer_subscriber_tags st ON t.id = st.tag_id
WHERE st.subscriber_id = %d",
$subscriber_id
));

$response = array(
'id' => intval($subscriber->id),
'email' => $subscriber->email,
'first_name' => $subscriber->first_name,
'last_name' => $subscriber->last_name,
'phone' => $subscriber->phone,
'country' => $subscriber->country,
'city' => $subscriber->city,
'company' => $subscriber->company,
'status' => $subscriber->status,
'created_at' => $subscriber->created_at,
'lists' => array_map(function($list) {
return array(
'id' => intval($list->id),
'name' => $list->name
);
}, $lists ?: array()),
'tags' => array_map(function($tag) {
return array(
'id' => intval($tag->id),
'name' => $tag->name
);
}, $tags ?: array())
);

wp_send_json_success($response);
}

private function get_campaign_details_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$campaign_id = intval($_POST['campaign_id'] ?? 0);
if (!$campaign_id) {
wp_send_json_error(__('Invalid campaign ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$campaign = $wpdb->get_row($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_campaigns WHERE id = %d",
$campaign_id
));

if (!$campaign) {
wp_send_json_error(__('Campaign not found', 'ccsp-mailer'));
}

$stats = $wpdb->get_row($wpdb->prepare(
"SELECT
COUNT(CASE WHEN status = 'sent' THEN 1 END) as sent_count,
COUNT(CASE WHEN status = 'failed' THEN 1 END) as failed_count,
COUNT(CASE WHEN status = 'bounced' THEN 1 END) as bounce_count
FROM {$wpdb->prefix}ccspmailer_email_queue
WHERE campaign_id = %d",
$campaign_id
));

$response = array(
'id' => intval($campaign->id),
'name' => $campaign->name,
'subject' => $campaign->subject,
'campaign_type' => $campaign->campaign_type,
'status' => $campaign->status,
'scheduled_at' => $campaign->scheduled_at,
'created_at' => $campaign->created_at,
'utm_campaign' => $campaign->utm_campaign,
'utm_term' => $campaign->utm_term,
'utm_content' => $campaign->utm_content,
'sent_count' => intval($stats->sent_count),
'failed_count' => intval($stats->failed_count),
'bounce_count' => intval($stats->bounce_count),
'recipient_count' => intval($stats->sent_count + $stats->failed_count + $stats->bounce_count)
);

wp_send_json_success($response);
}

private function hold_email_queue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$email_id = intval($_POST['email_id'] ?? 0);
if (!$email_id) {
wp_send_json_error(__('Invalid email ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$result = $wpdb->update(
$wpdb->prefix . 'ccspmailer_email_queue',
array(
'status' => 'onhold',
'updated_at' => current_time('mysql')
),
array('id' => $email_id),
array('%s', '%s'),
array('%d')
);

if ($result !== false) {

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => null,
'actor' => wp_get_current_user()->display_name,
'action' => 'hold_email',
'description' => sprintf('Email ID %d placed on hold', $email_id),
'metadata' => array('email_id' => $email_id),
'type' => 'email_action',
'severity' => 'warning'
]);

wp_send_json_success(array(
'message' => __('Email placed on hold successfully', 'ccsp-mailer'),
'new_status' => 'onhold'
));
} else {
wp_send_json_error(__('Failed to hold email', 'ccsp-mailer'));
}
}

private function resume_email_queue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$email_id = intval($_POST['email_id'] ?? 0);
if (!$email_id) {
wp_send_json_error(__('Invalid email ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$result = $wpdb->update(
$wpdb->prefix . 'ccspmailer_email_queue',
array(
'status' => 'pending',
'updated_at' => current_time('mysql')
),
array('id' => $email_id),
array('%s', '%s'),
array('%d')
);

if ($result !== false) {

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => null,
'actor' => wp_get_current_user()->display_name,
'action' => 'resume_email',
'description' => sprintf('Email ID %d resumed for sending', $email_id),
'metadata' => array('email_id' => $email_id),
'type' => 'email_action',
'severity' => 'info'
]);

wp_send_json_success(array(
'message' => __('Email resumed successfully', 'ccsp-mailer'),
'new_status' => 'pending'
));
} else {
wp_send_json_error(__('Failed to resume email', 'ccsp-mailer'));
}
}

private function bulk_hold_emails() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$email_ids_raw = isset($_POST['email_ids']) ? sanitize_text_field($_POST['email_ids']) : '';
if (empty($email_ids_raw)) {
wp_send_json_error(__('No emails selected', 'ccsp-mailer'));
}

$email_ids = array_map('intval', explode(',', $email_ids_raw));
$email_ids = array_filter($email_ids);

if (empty($email_ids)) {
wp_send_json_error(__('Invalid email IDs', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$placeholders = implode(',', array_fill(0, count($email_ids), '%d'));

$result = $wpdb->query($wpdb->prepare(
"UPDATE {$wpdb->prefix}ccspmailer_email_queue
SET status = 'onhold',
updated_at = %s
WHERE id IN ($placeholders)",
array_merge(array(current_time('mysql')), $email_ids)
));

if ($result !== false) {

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => null,
'actor' => wp_get_current_user()->display_name,
'action' => 'bulk_hold_emails',
'description' => sprintf('Placed %d email(s) on hold', count($email_ids)),
'metadata' => array('email_count' => count($email_ids)),
'type' => 'email_action',
'severity' => 'warning'
]);

wp_send_json_success(array(

'message' => sprintf(
/* translators: %d: Number of emails placed on hold */
__('%d email(s) placed on hold', 'ccsp-mailer'),
count($email_ids)
),

));
} else {
wp_send_json_error(__('Failed to hold emails', 'ccsp-mailer'));
}
}

private function bulk_resume_emails() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$email_ids_raw = isset($_POST['email_ids']) ? sanitize_text_field($_POST['email_ids']) : '';
if (empty($email_ids_raw)) {
wp_send_json_error(__('No emails selected', 'ccsp-mailer'));
}

$email_ids = array_map('intval', explode(',', $email_ids_raw));
$email_ids = array_filter($email_ids);

if (empty($email_ids)) {
wp_send_json_error(__('Invalid email IDs', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$placeholders = implode(',', array_fill(0, count($email_ids), '%d'));

$result = $wpdb->query($wpdb->prepare(
"UPDATE {$wpdb->prefix}ccspmailer_email_queue
SET status = 'pending',
updated_at = %s
WHERE id IN ($placeholders) AND status = 'onhold'",
array_merge(array(current_time('mysql')), $email_ids)
));

if ($result !== false) {

$database->log_activity([
'subscriber_id' => null,
'campaign_id' => null,
'actor' => wp_get_current_user()->display_name,
'action' => 'bulk_resume_emails',
'description' => sprintf('Resumed %d email(s) for sending', $result),
'metadata' => array('email_count' => $result),
'type' => 'email_action',
'severity' => 'info'
]);

wp_send_json_success(array(

'message' => sprintf(
/* translators: %d: Number of emails resumed */
__('%d email(s) resumed for sending', 'ccsp-mailer'),
$result
),

));
} else {
wp_send_json_error(__('Failed to resume emails', 'ccsp-mailer'));
}
}

private function get_email_provider_webhook_logs_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$database = new CCSP_Mailer_Database();

$page = max(1, intval($_POST['page'] ?? 1));
$per_page = max(1, intval($_POST['per_page'] ?? 25));

$filters = array();

$filters['sort_by'] = !empty($_POST['sort_by']) ? sanitize_key($_POST['sort_by']) : 'received_at';
$filters['sort_order'] = !empty($_POST['sort_order']) ? strtoupper(sanitize_text_field($_POST['sort_order'])) : 'DESC';

if (!empty($_POST['provider'])) {
$filters['provider'] = sanitize_text_field($_POST['provider']);
}

if (!empty($_POST['event_category'])) {
$filters['event_category'] = sanitize_text_field($_POST['event_category']);
}

if (!empty($_POST['status'])) {
$filters['status'] = sanitize_text_field($_POST['status']);
}

if (!empty($_POST['priority'])) {
$filters['priority'] = sanitize_text_field($_POST['priority']);
}

if (isset($_POST['is_processed']) && $_POST['is_processed'] !== '') {
$filters['is_processed'] = intval($_POST['is_processed']);
}

if (!empty($_POST['search'])) {
$filters['search'] = sanitize_text_field($_POST['search']);
}

if (!empty($_POST['date_from']) || !empty($_POST['date_to'])) {
$filters['date_from'] = !empty($_POST['date_from']) ? sanitize_text_field($_POST['date_from']) : '';
$filters['date_to'] = !empty($_POST['date_to']) ? sanitize_text_field($_POST['date_to']) : '';
}

$result = $database->get_email_provider_webhook_logs_newpl($page, $per_page, $filters);
$options = $database->get_email_provider_options_newpl();

wp_send_json_success(array(
'logs' => $result['logs'] ?? array(),
'total' => (int) ($result['total'] ?? 0),
'page' => (int) ($result['page'] ?? $page),
'per_page' => (int) ($result['per_page'] ?? $per_page),
'stats' => $result['stats'] ?? array(
'total' => 0,
'processed' => 0,
'pending' => 0,
'failed' => 0,
'ignored' => 0,
'reserved' => 0,
'processing' => 0,
),
'providers' => $options['providers'] ?? array(),
'categories' => $options['categories'] ?? array(),
));
}

private function get_email_provider_webhook_log_detail_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$id = intval($_POST['id'] ?? 0);
if (!$id) {
wp_send_json_error(__('Invalid log ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$log = $database->get_email_provider_webhook_log_by_id_newpl($id);

if (!$log) {
wp_send_json_error(__('Log not found', 'ccsp-mailer'));
}

wp_send_json_success(array(
'log' => $log,
));
}

private function delete_email_provider_webhook_log_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$id = intval($_POST['id'] ?? 0);
if (!$id) {
wp_send_json_error(__('Invalid log ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();

if ($database->delete_email_provider_webhook_log($id)) {

wp_send_json_success(array(
'message' => sprintf(
/* translators: %d: Event ID */
__('Event #%d has been deleted', 'ccsp-mailer'),
$id
),
'id' => $id,
));

}

wp_send_json_error(__('Failed to delete event', 'ccsp-mailer'));
}

private function retry_email_provider_webhook_log_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$id = intval($_POST['id'] ?? 0);
if (!$id) {
wp_send_json_error(__('Invalid log ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$log = $database->get_email_provider_webhook_log_by_id_newpl($id);

if (!$log) {
wp_send_json_error(__('Log not found', 'ccsp-mailer'));
}

if ($log->attempts >= $log->max_attempts) {
wp_send_json_error(__('Maximum retry attempts exceeded', 'ccsp-mailer'));
}

$database->update_email_provider_webhook_log_status($id, 'pending', '');
$database->increment_webhook_log_attempts($id);

wp_send_json_success(array(
'message' => sprintf(
/* translators: %d: Event ID */
__('Event #%d has been queued for retry', 'ccsp-mailer'),
$id
),
'id' => $id,
));

}

private function retry_all_failed_email_provider_webhook_logs_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$database = new CCSP_Mailer_Database();
$failed_logs = $database->get_failed_email_provider_webhook_logs(1000);

$retried = 0;
foreach ($failed_logs as $log) {
$database->update_email_provider_webhook_log_status($log->id, 'pending', '');
$database->increment_webhook_log_attempts($log->id);
$retried++;
}

wp_send_json_success(array(
'message' => sprintf(
/* translators: %d: Number of failed events queued */
__('%d failed events have been queued for retry', 'ccsp-mailer'),
$retried
),
'retried' => $retried,
));

}

private function cleanup_processed_email_provider_webhook_logs_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$database = new CCSP_Mailer_Database();
$deleted = $database->cleanup_processed_email_provider_webhook_logs();

wp_send_json_success(array(
'message' => sprintf(
/* translators: %d: Number of processed logs deleted */
__('%d processed logs have been cleaned up', 'ccsp-mailer'),
$deleted
),
'deleted' => $deleted,
));

}

private function bulk_retry_email_provider_webhook_logs_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$ids = isset($_POST['ids']) ? array_map('intval', (array) $_POST['ids']) : array();
if (empty($ids)) {
wp_send_json_error(__('No events selected', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$retried = 0;

foreach ($ids as $id) {
$log = $database->get_email_provider_webhook_log_by_id_newpl($id);
if ($log && $log->attempts < $log->max_attempts) {
$database->update_email_provider_webhook_log_status($id, 'pending', '');
$database->increment_webhook_log_attempts($id);
$retried++;
}
}

wp_send_json_success(array(
'message' => sprintf(
/* translators: %d: Number of selected events queued */
__('%d selected events have been queued for retry', 'ccsp-mailer'),
$retried
),
'retried' => $retried,
));

}

private function bulk_delete_email_provider_webhook_logs_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$ids = isset($_POST['ids']) ? array_map('intval', (array) $_POST['ids']) : array();
if (empty($ids)) {
wp_send_json_error(__('No events selected', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$deleted = $database->delete_email_provider_webhook_logs_bulk($ids);

wp_send_json_success(array(
'message' => sprintf(
/* translators: %d: Number of selected events deleted */
__('%d selected events have been deleted', 'ccsp-mailer'),
$deleted
),
'deleted' => $deleted,
));

}

private function export_email_provider_webhook_logs() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$database = new CCSP_Mailer_Database();

$filters = array();

if (!empty($_POST['provider'])) {
$filters['provider'] = sanitize_text_field($_POST['provider']);
}

if (!empty($_POST['event_category'])) {
$filters['event_category'] = sanitize_text_field($_POST['event_category']);
}

if (!empty($_POST['status'])) {
$filters['status'] = sanitize_text_field($_POST['status']);
}

if (!empty($_POST['priority'])) {
$filters['priority'] = sanitize_text_field($_POST['priority']);
}

if (isset($_POST['is_processed']) && $_POST['is_processed'] !== '') {
$filters['is_processed'] = intval($_POST['is_processed']);
}

if (!empty($_POST['search'])) {
$filters['search'] = sanitize_text_field($_POST['search']);
}

if (!empty($_POST['date_from']) || !empty($_POST['date_to'])) {
$filters['date_from'] = !empty($_POST['date_from']) ? sanitize_text_field($_POST['date_from']) : '';
$filters['date_to'] = !empty($_POST['date_to']) ? sanitize_text_field($_POST['date_to']) : '';
}

$filters['sort_by'] = !empty($_POST['sort_by']) ? sanitize_key($_POST['sort_by']) : 'received_at';
$filters['sort_order'] = !empty($_POST['sort_order']) ? strtoupper(sanitize_text_field($_POST['sort_order'])) : 'DESC';

$result = $database->get_email_provider_webhook_logs_newpl(1, 50000, $filters);
$logs = $result['logs'] ?? array();

$filename = 'webhook_logs_' . gmdate('Y-m-d_H-i-s') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

$columns = array(
'id',
'provider',
'provider_event_id',
'event_hash',
'event_type',
'event_category',
'priority',
'status',
'attempts',
'max_attempts',
'available_at',
'reserved_at',
'reserved_key',
'payload',
'headers',
'signature',
'source_ip',
'is_processed',
'processed_at',
'last_error',
'received_at'
);

fputcsv($output, $columns);

foreach ($logs as $log) {
$row = array();

foreach ($columns as $column) {
$value = isset($log->{$column}) ? $log->{$column} : '';
if (is_array($value) || is_object($value)) {
$value = wp_json_encode($value, JSON_UNESCAPED_SLASHES);
}
$row[] = $value;
}

fputcsv($output, $row);
}
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.
fclose($output);
exit;
}

private function handle_archive_table_data() {
global $wpdb;

// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in parent AJAX handler.
$table_name = isset( $_POST['table_name'] ) ? sanitize_text_field( wp_unslash( $_POST['table_name'] ) ) : '';
// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in parent AJAX handler.
$archive_type = isset( $_POST['archive_type'] ) ? sanitize_text_field( wp_unslash( $_POST['archive_type'] ) ) : 'all';

$allowed_tables = array(
$wpdb->prefix . 'ccspmailer_subscribers',
$wpdb->prefix . 'ccspmailer_subscriber_meta',
$wpdb->prefix . 'ccspmailer_lists',
$wpdb->prefix . 'ccspmailer_subscriber_lists',
$wpdb->prefix . 'ccspmailer_tags',
$wpdb->prefix . 'ccspmailer_subscriber_tags',
$wpdb->prefix . 'ccspmailer_campaigns',
$wpdb->prefix . 'ccspmailer_email_queue',
$wpdb->prefix . 'ccspmailer_templates',
$wpdb->prefix . 'ccspmailer_analytics',
$wpdb->prefix . 'ccspmailer_activity_log',
$wpdb->prefix . 'ccspmailer_smartlinks',
$wpdb->prefix . 'ccspmailer_email_verification',
$wpdb->prefix . 'ccspmailer_email_verification_lists',
);

if ( ! in_array( $table_name, $allowed_tables, true ) ) {
wp_send_json_error( esc_html__( 'Invalid table name', 'ccsp-mailer' ) );
}

$full_table_name = $table_name;

$where = '';
if ( 'date_range' === $archive_type ) {
// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in parent AJAX handler.
$date_start = isset( $_POST['date_start'] ) ? sanitize_text_field( wp_unslash( $_POST['date_start'] ) ) : '';
// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in parent AJAX handler.
$date_end = isset( $_POST['date_end'] ) ? sanitize_text_field( wp_unslash( $_POST['date_end'] ) ) : '';

if ( ! empty( $date_start ) && ! empty( $date_end ) ) {

$date_column = 'created_at';
if ( 'ccspmailer_email_queue' === $table_name ) {
$date_column = 'created_at';
} elseif ( 'ccspmailer_campaigns' === $table_name ) {
$date_column = 'created_at';
}

$where = $wpdb->prepare(
// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $date_column is hardcoded to 'created_at'.
" WHERE DATE({$date_column}) BETWEEN %s AND %s",
$date_start,
$date_end
);
}
} elseif ( 'all' === $archive_type ) {

} else {
wp_send_json_error( esc_html__( 'Invalid archive type', 'ccsp-mailer' ) );
}

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$rows = $wpdb->get_results( "SELECT * FROM `{$full_table_name}`" . $where . ' ORDER BY id DESC' );

if ( empty( $rows ) ) {
wp_send_json_error( esc_html__( 'No data found for archiving', 'ccsp-mailer' ) );
}

$filename = $table_name . '_archive_' . gmdate( 'Y-m-d_H-i-s' ) . '.csv';

header( 'Content-Type: text/csv; charset=utf-8' );
header( 'Content-Disposition: attachment; filename="' . rawurlencode( $filename ) . '"' );

// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming CSV directly to php://output.
$output = fopen( 'php://output', 'w' );

$first_row = (array) $rows[0];
fputcsv( $output, array_keys( $first_row ) );

foreach ( $rows as $row ) {
$row_array = (array) $row;

foreach ( $row_array as $key => $value ) {
if ( is_object( $value ) ) {
$row_array[ $key ] = wp_json_encode( $value );
} elseif ( is_array( $value ) ) {
$row_array[ $key ] = implode( '|', $value );
}
}

fputcsv( $output, $row_array );
}

// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.
fclose( $output );
exit;
}

private function check_api_status() {
$response = wp_remote_get(rest_url('wp/v2/posts'), array('timeout' => 5));
if (is_wp_error($response)) {
return false;
}
$http_code = wp_remote_retrieve_response_code($response);
return $http_code === 200 || $http_code === 400;
}

private function get_table_size_bytes($table) {
global $wpdb;
$full_table = $wpdb->prefix . $table;

$size = $wpdb->get_var($wpdb->prepare(
"SELECT COALESCE(DATA_LENGTH + INDEX_LENGTH, 0)
FROM information_schema.tables
WHERE table_schema = %s AND table_name = %s",
DB_NAME,
$full_table
));

return intval($size);
}

private function format_bytes($bytes, $decimals = 2) {
$size = array('B', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB');
$factor = floor((strlen($bytes) - 1) / 3);
return sprintf("%.{$decimals}f", $bytes / pow(1024, $factor)) . ' ' . @$size[$factor];
}

public function ccsp_handle_system_tools_ajax() {

check_ajax_referer( 'ccspmailer_admin_nonce', 'nonce' );

if ( ! current_user_can( 'manage_options' ) ) {
wp_send_json_error( array(
'message' => __( 'Permission denied', 'ccsp-mailer' ),
) );
}

$action_type = isset( $_POST['actiontype'] )
? sanitize_text_field( $_POST['actiontype'] )
: '';

switch ( $action_type ) {

case 'get_system_info_new':
$data = $this->ccsp_get_system_info_data_new();
wp_send_json_success( $data );
break;

case 'validate_table_new':
$this->handle_validate_table_new();
break;

case 'manage_table_new':
$this->handle_manage_table_new();
break;

case 'update_statistics_new':
$this->handle_update_statistics_new();
break;

case 'delete_table_data_new':
$this->handle_delete_table_data_new();
break;

case 'archive_table_data_new':
$this->handle_archive_table_data_new();
break;

case 'truncate_table_new':
$this->handle_truncate_table_new();
break;

case 'get_system_info':
$data = $this->ccsp_get_system_info_data();
wp_send_json_success( $data );
break;

case 'update_cron':
$this->handle_update_cron();
break;

case 'run_cron_now':
$this->handle_run_cron_now();
break;

case 'delete_table_data':
$this->handle_delete_table_data();
break;

case 'validate_table':
$this->handle_validate_table();
break;

case 'manage_table':
$this->handle_manage_table();
break;

case 'update_statistics':
$this->handle_update_statistics();
break;

case 'optimize_database':
$this->handle_optimize_database();
break;

case 'clear_cache':
$this->handle_clear_cache();
break;

case 'export_system_info':
$this->handle_export_system_info();
break;

case 'archive_table_data':
$this->handle_archive_table_data();
break;

default:
wp_send_json_error( array(
'message' => __( 'Invalid action type', 'ccsp-mailer' ),
) );
}

wp_die();
}

private function ccsp_get_table_config_new() {
return array(
'ccspmailer_subscribers' => array(
'name' => 'Subscribers',
'subtitle' => 'Main subscriber database',
'description' => 'Stores all email subscribers and contact information',
'icon' => 'fas fa-users',

'permissions' => array( 'analyze', 'optimize', 'reindex', 'archive' ),
),
'ccspmailer_subscriber_meta' => array(
'name' => 'Subscriber Meta',
'subtitle' => 'Subscriber custom fields',
'description' => 'Stores custom metadata for subscribers',
'icon' => 'fas fa-id-card',
'permissions' => array( 'analyze', 'optimize', 'reindex', 'delete', 'archive' ),
),
'ccspmailer_lists' => array(
'name' => 'Lists & Segments',
'subtitle' => 'Distribution lists and dynamic segments',
'description' => 'Manages subscriber lists, groups, and dynamic segments',
'icon' => 'fas fa-list-ul',
'permissions' => array( 'analyze', 'optimize', 'reindex', 'delete', 'archive' ),
),
'ccspmailer_subscriber_lists' => array(
'name' => 'Subscriber-List Relationships',
'subtitle' => 'Subscriber list memberships',
'description' => 'Links subscribers to their lists',
'icon' => 'fas fa-link',
'permissions' => array( 'analyze', 'optimize', 'reindex', 'delete', 'archive' ),
),
'ccspmailer_tags' => array(
'name' => 'Tags',
'subtitle' => 'Subscriber tags and labels',
'description' => 'Stores tags for categorizing subscribers',
'icon' => 'fas fa-tags',
'permissions' => array( 'analyze', 'optimize', 'reindex', 'delete', 'archive' ),
),
'ccspmailer_subscriber_tags' => array(
'name' => 'Subscriber-Tag Relationships',
'subtitle' => 'Subscriber tag assignments',
'description' => 'Links subscribers to assigned tags',
'icon' => 'fas fa-tag',
'permissions' => array( 'analyze', 'optimize', 'reindex', 'delete', 'archive' ),
),
'ccspmailer_campaigns' => array(
'name' => 'Campaigns',
'subtitle' => 'Email campaigns and sequences',
'description' => 'Stores all campaign data including normal, recurring, and sequence campaigns',
'icon' => 'fas fa-bullhorn',
'permissions' => array( 'analyze', 'optimize', 'reindex', 'delete', 'archive' ),
),
'ccspmailer_email_queue' => array(
'name' => 'Email Queue',
'subtitle' => 'Pending and sent emails',
'description' => 'Queue of emails waiting to be sent or already processed',
'icon' => 'fas fa-mail-bulk',

'permissions' => array( 'analyze', 'optimize', 'reindex', 'delete', 'archive', 'truncate' ),
),
'ccspmailer_templates' => array(
'name' => 'Email Templates',
'subtitle' => 'Reusable email templates',
'description' => 'Stores email, SMS, and form templates',
'icon' => 'fas fa-file-alt',
'permissions' => array( 'analyze', 'optimize', 'reindex', 'delete', 'archive' ),
),
'ccspmailer_analytics' => array(
'name' => 'Analytics Events',
'subtitle' => 'Email engagement tracking',
'description' => 'Records sent, opened, clicked, bounced, and other events',
'icon' => 'fas fa-chart-bar',
'permissions' => array( 'analyze', 'optimize', 'reindex', 'delete', 'archive' ),
),

'ccspmailer_activity_log' => array(
'name' => 'Activity Log',
'subtitle' => 'System activity history',
'description' => 'Records all system activities and user actions',
'icon' => 'fas fa-history',
'permissions' => array( 'analyze', 'optimize', 'reindex', 'delete', 'archive', 'truncate' ),
),
'ccspmailer_email_verification_lists' => array(
'name' => 'Email Verification Lists',
'subtitle' => 'Email verification campaigns',
'description' => 'Stores email verification list metadata',
'icon' => 'fas fa-check-double',
'permissions' => array( 'analyze', 'optimize', 'reindex', 'delete', 'archive', 'truncate' ),
),
'ccspmailer_email_verification' => array(
'name' => 'Email Verification Records',
'subtitle' => 'Individual email verification results',
'description' => 'Stores verification results for each email tested',
'icon' => 'fas fa-check-circle',
'permissions' => array( 'analyze', 'optimize', 'reindex', 'delete', 'archive', 'truncate' ),
),

'ccspmailer_inbox_emails' => array(
'name' => 'Email Inbox',
'subtitle' => 'Received emails for processing',
'description' => 'Stores emails received via the plugin\'s email inbox feature',
'icon' => 'fas fa-inbox',
'permissions' => array( 'analyze', 'optimize', 'reindex', 'delete', 'archive','truncate' ),
)

);
}

private function ccsp_validate_table_operation_new( $table_id, $operation ) {

$allowed_operations = array( 'analyze', 'optimize', 'reindex', 'delete', 'archive', 'truncate' );

if ( ! in_array( $operation, $allowed_operations, true ) ) {

return new WP_Error(
'invalid_operation',
sprintf(
/* translators: %s: Operation name */
__( 'Invalid operation: %s', 'ccsp-mailer' ),
sanitize_text_field( $operation )
)
);

}

$config = $this->ccsp_get_table_config_new();

if ( ! isset( $config[ $table_id ] ) ) {

return new WP_Error(
'invalid_table',
sprintf(
/* translators: %s: Table ID or name */
__( 'Operation not allowed on table: %s', 'ccsp-mailer' ),
sanitize_text_field( $table_id )
)
);

}

$permissions = isset( $config[ $table_id ]['permissions'] )
? $config[ $table_id ]['permissions']
: array();

if ( ! in_array( $operation, $permissions, true ) ) {

return new WP_Error(
'operation_not_allowed',
sprintf(
/* translators: %s: Table ID or name */
__( 'Operation not allowed on table: %s', 'ccsp-mailer' ),
sanitize_text_field( $table_id )
)
);

}

return true;
}

private function ccsp_get_system_info_data_new() {
global $wpdb;

$status = array(
'api_status' => $this->check_api_status(),
'memory_limit' => ini_get( 'memory_limit' ),
'memory_usage' => size_format( memory_get_usage( true ) ),
'memory_peak' => size_format( memory_get_peak_usage( true ) ),
'max_execution_time' => ini_get( 'max_execution_time' ) . 's',
'upload_max_filesize' => ini_get( 'upload_max_filesize' ),
'post_max_size' => ini_get( 'post_max_size' ),
'current_time' => current_time( 'mysql' ),
'server_time' => gmdate( 'Y-m-d H:i:s' ),
'timezone' => get_option( 'timezone_string' ),
'wp_version' => get_bloginfo( 'version' ),
'php_version' => phpversion(),
'mysql_version' => $wpdb->db_version(),
'plugin_version' => CCSP_MAILER_VERSION,
'db_version' => get_option( 'ccsp_mailer_db_version', 'Unknown' ),
);

$tables = array();
$table_config = $this->ccsp_get_table_config_new();

foreach ( $table_config as $tbl_id => $meta ) {
$full_table_name = $wpdb->prefix . $tbl_id;

$table_exists = $wpdb->get_var(
$wpdb->prepare( "SHOW TABLES LIKE %s", $full_table_name )
);

if ( ! $table_exists ) {
$tables[] = array(
'id' => $tbl_id,
'name' => $meta['name'],
'actual_name' => $full_table_name,
'subtitle' => $meta['subtitle'],
'description' => $meta['description'],
'icon' => isset( $meta['icon'] ) ? $meta['icon'] : 'fas fa-table',
'permissions' => $meta['permissions'],
'records' => 0,
'size' => '0 B',
'size_bytes' => 0,
'engine' => 'N/A',
'collation' => 'N/A',
'column_count' => 0,
'index_count' => 0,
'auto_increment' => 'N/A',
'data_length' => '0 B',
'index_length' => '0 B',
'avg_row_length' => '0 B',
'create_time' => 'N/A',
'update_time' => 'N/A',
'table_comment' => '',
'last_activity' => 'N/A',
'status' => 'missing',
);
continue;
}

$ts = $wpdb->get_row(
$wpdb->prepare( "SHOW TABLE STATUS LIKE %s", $full_table_name ),
ARRAY_A
);

$records = isset( $ts['Rows'] ) ? intval( $ts['Rows'] ) : 0;

$data_length_bytes = isset( $ts['Data_length'] ) ? intval( $ts['Data_length'] ) : 0;
$index_length_bytes = isset( $ts['Index_length'] ) ? intval( $ts['Index_length'] ) : 0;
$total_size_bytes = $data_length_bytes + $index_length_bytes;
$avg_row_length = isset( $ts['Avg_row_length'] ) ? intval( $ts['Avg_row_length'] ) : 0;

$column_count = intval( $wpdb->get_var(
$wpdb->prepare(
"SELECT COUNT(*) FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s",
$full_table_name
)
) );

$index_count = intval( $wpdb->get_var(
$wpdb->prepare(
"SELECT COUNT(DISTINCT INDEX_NAME) FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s",
$full_table_name
)
) );

$has_created_at = $wpdb->get_var(
$wpdb->prepare( "SHOW COLUMNS FROM `$full_table_name` LIKE %s", 'created_at' )
);
$last_activity = 'N/A';
if ( $has_created_at ) {
$last_activity_ts = $wpdb->get_var( "SELECT MAX(created_at) FROM `$full_table_name`" );
if ( $last_activity_ts ) {
$last_activity = human_time_diff( strtotime( $last_activity_ts ), current_time( 'timestamp' ) ) . ' ago';
}
}

$tables[] = array(
'id' => $tbl_id,
'name' => $meta['name'],
'actual_name' => $full_table_name,
'subtitle' => $meta['subtitle'],
'description' => $meta['description'],
'icon' => isset( $meta['icon'] ) ? $meta['icon'] : 'fas fa-table',
'permissions' => $meta['permissions'],
'records' => $records,
'size' => $this->format_bytes( $total_size_bytes ),
'size_bytes' => $total_size_bytes,
'engine' => isset( $ts['Engine'] ) ? $ts['Engine'] : 'N/A',
'collation' => isset( $ts['Collation'] ) ? $ts['Collation'] : 'N/A',
'column_count' => $column_count,
'index_count' => $index_count,
'auto_increment' => isset( $ts['Auto_increment'] ) ? $ts['Auto_increment'] : 'N/A',
'data_length' => $this->format_bytes( $data_length_bytes ),
'index_length' => $this->format_bytes( $index_length_bytes ),
'avg_row_length' => $this->format_bytes( $avg_row_length ),
'create_time' => isset( $ts['Create_time'] ) ? $ts['Create_time'] : 'N/A',
'update_time' => isset( $ts['Update_time'] ) ? $ts['Update_time'] : 'N/A',
'table_comment' => isset( $ts['Comment'] ) ? $ts['Comment'] : '',
'last_activity' => $last_activity,
'status' => ( $records > 0 ) ? 'active' : 'empty',
);
}

return array(
'status' => $status,
'tables' => $tables,
);
}

private function handle_validate_table_new() {
global $wpdb;

$table_id = sanitize_text_field( $_POST['table_id'] ?? '' );

if ( empty( $table_id ) ) {
wp_send_json_error( __( 'Table ID is required', 'ccsp-mailer' ) );
}

$check = $this->ccsp_validate_table_operation_new( $table_id, 'optimize' );
if ( is_wp_error( $check ) ) {
wp_send_json_error( $check->get_error_message() );
}

$full_table_name = $wpdb->prefix . $table_id;

$table_exists = $wpdb->get_var(
$wpdb->prepare(
"SELECT COUNT(*) FROM information_schema.TABLES
WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s",
DB_NAME,
$full_table_name
)
);

if ( ! $table_exists ) {
wp_send_json_error( __( 'Table does not exist', 'ccsp-mailer' ) );
}

wp_send_json_success( array(
'table_id' => $table_id,
'status' => 'valid',
'message' => __( 'Table validated successfully', 'ccsp-mailer' ),
) );
}

private function handle_manage_table_new() {
global $wpdb;

$table_id = sanitize_text_field( $_POST['table_id'] ?? '' );
$operation = sanitize_text_field( $_POST['operation'] ?? '' );

if ( empty( $table_id ) || empty( $operation ) ) {
wp_send_json_error( __( 'Missing required parameters', 'ccsp-mailer' ) );
}

$check = $this->ccsp_validate_table_operation_new( $table_id, $operation );
if ( is_wp_error( $check ) ) {
wp_send_json_error( $check->get_error_message() );
}

$full_table_name = $wpdb->prefix . $table_id;

$query = '';
$operation_label = '';

switch ( strtolower( $operation ) ) {

case 'optimize':
$query = "OPTIMIZE TABLE " . $full_table_name;
$operation_label = 'Optimize';
break;

case 'analyze':
$query = "ANALYZE TABLE " . $full_table_name;
$operation_label = 'Analyze';
break;

case 'reindex':

$table_engine = $wpdb->get_var(
$wpdb->prepare(
"SELECT ENGINE FROM information_schema.TABLES
WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s",
DB_NAME,
$full_table_name
)
);

if ( $table_engine === 'MyISAM' ) {
$query = "REPAIR TABLE " . $full_table_name;
} else {

$query = "OPTIMIZE TABLE " . $full_table_name;
}
$operation_label = 'Reindex';
break;
}

if ( empty( $query ) ) {
wp_send_json_error( __( 'Failed to build query', 'ccsp-mailer' ) );
}

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$result = $wpdb->query( $query );

if ( $result === false ) {
wp_send_json_error( __( 'Operation failed: ', 'ccsp-mailer' ) . $wpdb->last_error );
}

if ( function_exists( 'ccsp_log' ) ) {
ccsp_log( "[CCSP Mailer] $operation_label operation completed on table: $full_table_name" );
}

wp_send_json_success( array(
'operation' => $operation,
'table_id' => $table_id,
'table_name' => $full_table_name,

'message' => sprintf(
/* translators: 1: Operation label, 2: Table ID or name */
__( '%1$s operation completed successfully on %2$s', 'ccsp-mailer' ),
$operation_label,
$table_id
),

'status' => 'completed',
) );
}

private function handle_update_statistics_new() {
global $wpdb;

$table_id = sanitize_text_field( $_POST['table_id'] ?? '' );

if ( empty( $table_id ) ) {
wp_send_json_error( __( 'Table ID is required', 'ccsp-mailer' ) );
}

$check = $this->ccsp_validate_table_operation_new( $table_id, 'analyze' );
if ( is_wp_error( $check ) ) {
wp_send_json_error( $check->get_error_message() );
}

$full_table_name = $wpdb->prefix . $table_id;

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$result = $wpdb->query( "ANALYZE TABLE " . $full_table_name );

if ( $result === false ) {

if ( function_exists( 'ccsp_log' ) ) {
ccsp_log( 'Failed to update statistics for ' . $full_table_name );
}
}

wp_send_json_success( array(
'table_id' => $table_id,
'table_name' => $full_table_name,
'message' => __( 'Statistics updated successfully', 'ccsp-mailer' ),
'status' => 'completed',
) );
}

private function handle_delete_table_data_new() {
global $wpdb;

$payload = json_decode( stripslashes( $_POST['payload'] ?? '{}' ), true );

if ( empty( $payload ) || empty( $payload['table_id'] ) ) {
wp_send_json_error( array( 'message' => __( 'Invalid payload', 'ccsp-mailer' ) ) );
}

$table_id = sanitize_text_field( $payload['table_id'] );
$delete_type = sanitize_text_field( $payload['type'] ?? '' );

if ( $delete_type === 'all' ) {
$check = $this->ccsp_validate_table_operation_new( $table_id, 'truncate' );
} else {
$check = $this->ccsp_validate_table_operation_new( $table_id, 'delete' );
}
if ( is_wp_error( $check ) ) {
wp_send_json_error( array( 'message' => $check->get_error_message() ) );
}

$full_table_name = $wpdb->prefix . $table_id;
$deleted_count = 0;

if ( $delete_type === 'last_n' ) {
$n_count = intval( $payload['n_count'] ?? 100 );
if ( $n_count <= 0 ) {
wp_send_json_error( array( 'message' => __( 'Invalid record count', 'ccsp-mailer' ) ) );
}

$deleted_count = $wpdb->query(
$wpdb->prepare(
"DELETE FROM `$full_table_name` ORDER BY id ASC LIMIT %d",
$n_count
)
);

} elseif ( $delete_type === 'before_date' ) {
$before_date = sanitize_text_field( $payload['before_date'] ?? '' );
if ( ! $before_date || ! strtotime( $before_date ) ) {
wp_send_json_error( array( 'message' => __( 'Invalid date format', 'ccsp-mailer' ) ) );
}

$deleted_count = $wpdb->query(
$wpdb->prepare(
"DELETE FROM `$full_table_name` WHERE created_at < %s",
$before_date
)
);

} elseif ( $delete_type === 'all' ) {

$deleted_count = $wpdb->query( "TRUNCATE TABLE `$full_table_name`" );

$pre_count = intval( $wpdb->get_var( "SELECT COUNT(*) FROM `$full_table_name`" ) );
$deleted_count = $pre_count;

} else {
wp_send_json_error( array( 'message' => __( 'Invalid delete type', 'ccsp-mailer' ) ) );
}

wp_send_json_success( array(
'message' => sprintf(
/* translators: 1: Number of records deleted, 2: Table ID or name */
__( '%1$d record(s) deleted from %2$s', 'ccsp-mailer' ),
$deleted_count,
$table_id
),
'deleted_count' => $deleted_count,
) );

}

private function handle_archive_table_data_new() {
global $wpdb;

// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in parent AJAX handler.
$table_id = isset( $_POST['table_id'] ) ? sanitize_text_field( wp_unslash( $_POST['table_id'] ) ) : '';
if ( empty( $table_id ) ) {
wp_send_json_error( array( 'message' => esc_html__( 'Table ID is required', 'ccsp-mailer' ) ) );
}

$check = $this->ccsp_validate_table_operation_new( $table_id, 'archive' );
if ( is_wp_error( $check ) ) {
wp_send_json_error( array( 'message' => $check->get_error_message() ) );
}

$full_table_name = $wpdb->prefix . $table_id;
// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in parent AJAX handler.
$archive_type = isset( $_POST['archive_type'] ) ? sanitize_text_field( wp_unslash( $_POST['archive_type'] ) ) : 'all';

// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name validated via ccsp_validate_table_operation_new().
$sql = "SELECT * FROM `{$full_table_name}`";

if ( 'date_range' === $archive_type ) {
// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in parent AJAX handler.
$start = isset( $_POST['date_start'] ) ? sanitize_text_field( wp_unslash( $_POST['date_start'] ) ) : '';
// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in parent AJAX handler.
$end = isset( $_POST['date_end'] ) ? sanitize_text_field( wp_unslash( $_POST['date_end'] ) ) : '';
if ( ! empty( $start ) && ! empty( $end ) ) {
$sql = $wpdb->prepare(
// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name validated via ccsp_validate_table_operation_new().
"SELECT * FROM `{$full_table_name}` WHERE created_at BETWEEN %s AND %s",
$start,
$end
);
}
}

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$rows = $wpdb->get_results( $sql, ARRAY_A );

$filename = 'archive_' . $table_id . '_' . current_time( 'Y-m-d_His' ) . '.csv';

header( 'Content-Type: text/csv; charset=utf-8' );
header( 'Content-Disposition: attachment; filename="' . rawurlencode( $filename ) . '"' );
header( 'Pragma: no-cache' );
header( 'Cache-Control: no-cache, no-store, must-revalidate' );

// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming CSV directly to php://output.
$out = fopen( 'php://output', 'w' );
if ( ! empty( $rows ) ) {
fputcsv( $out, array_keys( $rows[0] ) );
foreach ( $rows as $row ) {
fputcsv( $out, array_map( array( $this, 'ccsp_flatten_csv_cell' ), $row ) );
}
}
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.
fclose( $out );
exit;
}

private function ccsp_flatten_csv_cell( $v ) {
if ( is_array( $v ) || is_object( $v ) ) {
return wp_json_encode( $v );
}
return $v;
}

private function handle_truncate_table_new() {
global $wpdb;

$table_id = sanitize_text_field( $_POST['table_id'] ?? '' );
if ( empty( $table_id ) ) {
wp_send_json_error( array( 'message' => __( 'Table ID is required', 'ccsp-mailer' ) ) );
}

$check = $this->ccsp_validate_table_operation_new( $table_id, 'truncate' );
if ( is_wp_error( $check ) ) {
wp_send_json_error( array( 'message' => $check->get_error_message() ) );
}

$full_table_name = $wpdb->prefix . $table_id;

$before_count = intval( $wpdb->get_var( "SELECT COUNT(*) FROM `$full_table_name`" ) );

$wpdb->query( "TRUNCATE TABLE `$full_table_name`" );

$after_count = intval( $wpdb->get_var( "SELECT COUNT(*) FROM `$full_table_name`" ) );

if ( function_exists( 'ccsp_log' ) ) {
ccsp_log( sprintf(
'[CCSP Mailer] Truncate operation on table %s — %d rows removed',
$full_table_name,
$before_count
) );
}

wp_send_json_success( array(
'table_id' => $table_id,
'table_name' => $full_table_name,
'before_count' => $before_count,
'after_count' => $after_count,
'operation' => 'truncate',

'message' => sprintf(
/* translators: 1: Table ID or name, 2: Number of rows removed */
__( 'Table %1$s truncated successfully (%2$d rows removed)', 'ccsp-mailer' ),
$table_id,
$before_count
),

) );
}

public function ajax_test_email_provider() {

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(array('message' => 'Unauthorized access'));
}

$provider = sanitize_text_field($_POST['provider'] ?? '');
$recipient = sanitize_email($_POST['recipient'] ?? '');
$config_json = isset($_POST['config']) ? stripslashes($_POST['config']) : '{}';

$config = json_decode($config_json, true);
if (!is_array($config)) {
$config = array();
}

if (empty($provider)) {
wp_send_json_error(array('message' => 'Email provider not specified'));
}

if (!is_email($recipient)) {
wp_send_json_error(array('message' => 'Invalid email address provided'));
}

$database = new CCSP_Mailer_Database();
$from_email = $database->get_setting_op('global_email', 'from_email');
$from_name = $database->get_setting_op('global_email', 'from_name');

if (empty($from_email)) {
$from_email = get_option('admin_email');
}
if (empty($from_name)) {
$from_name = get_bloginfo('name');
}

try {

$result = $this->send_test_email_by_provider(
$provider,
$recipient,
$config,
$from_email,
$from_name
);

if ($result && !empty($result['success'])) {
wp_send_json_success(array(
'message' => $result['message'] ?? 'Test email sent successfully'
));
} else {
wp_send_json_error(array(
'message' => $result['message'] ?? 'Failed to send test email'
));
}

} catch (Exception $e) {
ccsp_log('[CCSP Mailer] Test email error: ' . $e->getMessage());
wp_send_json_error(array(
'message' => 'Error: ' . $e->getMessage()
));
}
}

private function send_test_email_by_provider($provider, $recipient, $config, $from_email, $from_name) {
ccsp_log("[CCSP Mailer] Testing provider: $provider for recipient: $recipient");

switch ($provider) {

case 'wp_mail':
return $this->test_wp_mail_provider($recipient, $from_email, $from_name);

case 'smtp':
return $this->test_smtp_provider($recipient, $config, $from_email, $from_name);

case 'sendgrid':
return $this->test_sendgrid_provider($recipient, $config, $from_email, $from_name);

case 'mailgun':
return $this->test_mailgun_provider($recipient, $config, $from_email, $from_name);

case 'emailit':
return $this->test_emailit_provider($recipient, $config, $from_email, $from_name);

case 'ses':
return array(
'success' => false,
'message' => 'Amazon SES testing coming soon'
);

default:
return array(
'success' => false,
'message' => 'Unknown email provider: ' . $provider
);
}
}

private function test_wp_mail_provider($recipient, $from_email, $from_name) {
try {
$subject = 'Test Email from CCSP Mailer';
$message = '<h2>Test Email</h2>';
$message .= '<p>This is a test email from CCSP Mailer Plugin.</p>';
$message .= '<p>If you received this, your email configuration is working correctly!</p>';

$headers = array(
'Content-Type: text/html; charset=UTF-8',
'From: ' . $from_name . ' <' . $from_email . '>'
);

$result = wp_mail($recipient, $subject, $message, $headers);

if ($result) {
return array(
'success' => true,
'message' => 'Test email sent successfully via WordPress default mail'
);
} else {
return array(
'success' => false,
'message' => 'WordPress wp_mail() function failed. Check server mail configuration.'
);
}

} catch (Exception $e) {
return array(
'success' => false,
'message' => 'WordPress Mail Error: ' . $e->getMessage()
);
}
}

private function test_smtp_provider($recipient, $config, $from_email, $from_name) {
try {

if (empty($config['host']) || empty($config['port']) ||
empty($config['username']) || empty($config['password'])) {
return array(
'success' => false,
'message' => 'Missing required SMTP configuration (host, port, username, password)'
);
}

$smtp_config = array(
'host' => $config['host'],
'port' => intval($config['port']),
'secure' => $config['secure'] ?? 'tls',
'username' => $config['username'],
'password' => $config['password'],
'from_email' => $from_email,
'from_name' => $from_name,
'debug' => false
);

$mailer = ccsp_mailer_smtp_init($smtp_config);

if (!$mailer) {
return array(
'success' => false,
'message' => 'Failed to initialize SMTP mailer'
);
}

$result = $mailer->send_test_email(array('to' => $recipient));

return $result;

} catch (Exception $e) {
ccsp_log('[CCSP Mailer] SMTP test error: ' . $e->getMessage());
return array(
'success' => false,
'message' => 'SMTP Error: ' . $e->getMessage()
);
}
}

private function test_sendgrid_provider($recipient, $config, $from_email, $from_name) {
try {
if (empty($config['api_key'])) {
return array(
'success' => false,
'message' => 'Missing SendGrid API key'
);
}

$url = 'https://api.sendgrid.com/v3/mail/send';

$email_data = array(
'personalizations' => array(
array(
'to' => array(
array(
'email' => $recipient,
'name' => ''
)
)
)
),
'from' => array(
'email' => $from_email,
'name' => $from_name
),
'subject' => 'Test Email from CCSP Mailer',
'content' => array(
array(
'type' => 'text/html',
'value' => '<h2>Test Email</h2><p>This is a test email from CCSP Mailer Plugin. If you received this, SendGrid is configured correctly!</p>'
)
)
);

$response = wp_remote_post($url, array(
'headers' => array(
'Authorization' => 'Bearer ' . $config['api_key'],
'Content-Type' => 'application/json'
),
'body' => wp_json_encode($email_data),
'timeout' => 30
));

if (is_wp_error($response)) {
return array(
'success' => false,
'message' => 'SendGrid API Error: ' . $response->get_error_message()
);
}

$status = wp_remote_retrieve_response_code($response);

if ($status === 202) {
return array(
'success' => true,
'message' => 'Test email sent successfully via SendGrid'
);
} else {
$body = wp_remote_retrieve_body($response);
$decoded = json_decode($body, true);
$error_msg = isset($decoded['errors'][0]['message'])
? $decoded['errors'][0]['message']
: 'SendGrid API error: ' . $status;

return array(
'success' => false,
'message' => $error_msg
);
}

} catch (Exception $e) {
ccsp_log('[CCSP Mailer] SendGrid test error: ' . $e->getMessage());
return array(
'success' => false,
'message' => 'SendGrid Error: ' . $e->getMessage()
);
}
}

private function test_mailgun_provider($recipient, $config, $from_email, $from_name) {
try {
if (empty($config['api_key']) || empty($config['domain'])) {
return array(
'success' => false,
'message' => 'Missing required Mailgun configuration (API key, domain)'
);
}

$url = 'https://api.mailgun.net/v3/' . $config['domain'] . '/messages';

$args = array(
'headers' => array(
'Authorization' => 'Basic ' . base64_encode('api:' . $config['api_key'])
),
'body' => array(
'from' => $from_name . ' <' . $from_email . '>',
'to' => $recipient,
'subject' => 'Test Email from CCSP Mailer',
'html' => '<h2>Test Email</h2><p>This is a test email from CCSP Mailer Plugin. If you received this, Mailgun is configured correctly!</p>'
),
'timeout' => 30
);

$response = wp_remote_post($url, $args);

if (is_wp_error($response)) {
return array(
'success' => false,
'message' => 'Mailgun API Error: ' . $response->get_error_message()
);
}

$status = wp_remote_retrieve_response_code($response);

if ($status === 200) {
return array(
'success' => true,
'message' => 'Test email sent successfully via Mailgun'
);
} else {
$body = wp_remote_retrieve_body($response);
$decoded = json_decode($body, true);
$error_msg = isset($decoded['message'])
? $decoded['message']
: 'Mailgun API error: ' . $status;

return array(
'success' => false,
'message' => $error_msg
);
}

} catch (Exception $e) {
ccsp_log('[CCSP Mailer] Mailgun test error: ' . $e->getMessage());
return array(
'success' => false,
'message' => 'Mailgun Error: ' . $e->getMessage()
);
}
}

private function test_emailit_provider($recipient, $config, $from_email, $from_name) {
try {
if (empty($config['api_key'])) {
return array(
'success' => false,
'message' => 'Missing Emailit API key'
);
}

$emailit_config = array(
'api_key' => $config['api_key'],
'from_email' => $from_email,
'from_name' => $from_name,
'debug' => false
);

if (!function_exists('ccsp_mailer_emailit_init')) {
include_once CCSP_MAILER_INCLUDES_DIR . 'email_sender/emailit.php';
}

$emailit = ccsp_mailer_emailit_init($emailit_config);

if (!$emailit) {
return array(
'success' => false,
'message' => 'Failed to initialize Emailit mailer'
);
}

$result = $emailit->send_test_email(array('to' => $recipient));

return $result;

} catch (Exception $e) {
ccsp_log('[CCSP Mailer] Emailit test error: ' . $e->getMessage());
return array(
'success' => false,
'message' => 'Emailit Error: ' . $e->getMessage()
);
}
}

private function generate_bounce_webhook_url() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$provider = sanitize_text_field($_POST['provider'] ?? '');

if (empty($provider)) {
wp_send_json_error(__('Provider is required', 'ccsp-mailer'));
}

$allowed_providers = array('sendgrid', 'mailgun', 'emailit');
if (!in_array($provider, $allowed_providers)) {
wp_send_json_error(__('Invalid provider', 'ccsp-mailer'));
}

$secret_key = bin2hex(random_bytes(32));

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$meta_key = 'email_bounce_wh_secret_' . $provider;

$database->save_setting_op($meta_key, $secret_key);

$webhook_url = $this->build_bounce_webhook_url($provider, $secret_key);

if ($webhook_url) {
$database->save_setting_op('email_bounce_handling_provider' , $provider);
$database->save_setting_op('email_bounce_wh_url_' . $provider, $webhook_url);
}

if (!$webhook_url) {
wp_send_json_error(__('Failed to generate webhook URL', 'ccsp-mailer'));
}

$database->log_activity(array(
'subscriber_id' => null,
'campaign_id' => null,
'type' => 'webhook_event',
'action' => 'generate_bounce_url',
'actor' => wp_get_current_user()->display_name,
'description' => "Generated bounce webhook URL for provider: $provider",
'metadata' => array(
'provider' => $provider,
'webhook_url' => $webhook_url
),
'severity' => 'info'
));

wp_send_json_success(array(
'url' => $webhook_url,
'secret' => $secret_key,
'provider' => $provider
));
}

private function build_bounce_webhook_url($provider, $secret_key) {
$base_url = rest_url('ccsp-mailer/v1/webhook/bounce');

switch ($provider) {
case 'sendgrid':

return $base_url . '/sendgrid?secret=' . urlencode($secret_key);

case 'mailgun':

return $base_url . '/mailgun?secret=' . urlencode($secret_key);

case 'emailit':

return $base_url . '/emailit?secret=' . urlencode($secret_key);

default:
return null;
}
}

public function ajax_upload_geo_database() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(array('message' => __('Unauthorized', 'ccsp-mailer')));
}

$db_type = sanitize_key(wp_unslash($_POST['db_type'] ?? ''));
if (!in_array($db_type, array('city', 'country', 'asn'), true)) {
wp_send_json_error(array('message' => __('Invalid database type', 'ccsp-mailer')));
}

$valid_types = array('city', 'country', 'asn');

if (!in_array($db_type, $valid_types)) {
wp_send_json_error(array('message' => __('Invalid database type', 'ccsp-mailer')));
}

if (empty($_FILES['file'])) {
wp_send_json_error(array('message' => __('No file provided', 'ccsp-mailer')));
}

$file = $_FILES['file'] ?? array();

if (
!is_array($file)
|| !isset($file['name'], $file['tmp_name'], $file['error'], $file['size'])
|| !is_string($file['name'])
|| !is_string($file['tmp_name'])
) {
wp_send_json_error(array('message' => __('Invalid upload data.', 'ccsp-mailer')));
}

$original_name = sanitize_file_name($file['name']);
$tmp_name = $file['tmp_name'];
$upload_error = absint($file['error']);
$file_size = absint($file['size']);
$extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

if (
$upload_error !== UPLOAD_ERR_OK
|| !is_uploaded_file($tmp_name)
|| $file_size < 1
|| $file_size > 100 * 1024 * 1024
) {
wp_send_json_error(array('message' => __('Invalid upload or file size.', 'ccsp-mailer')));
}

if (!in_array($extension, array('mmdb', 'gz', 'gzip'), true)) {
wp_send_json_error(array('message' => __('Only .mmdb, .gz, or .gzip files are allowed.', 'ccsp-mailer')));
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$detected_mime = $finfo->file($tmp_name);

if ($extension === 'mmdb') {

if (!in_array($detected_mime, array('application/octet-stream', 'application/x-maxmind-db'), true)) {
wp_send_json_error(array('message' => __('The uploaded file is not a recognized MMDB binary.', 'ccsp-mailer')));
}
} else {
$header = file_get_contents($tmp_name, false, null, 0, 2);

if ($header !== "\x1f\x8b") {
wp_send_json_error(array('message' => __('The uploaded file is not a valid gzip file.', 'ccsp-mailer')));
}
}

$safe_extension = $extension === 'gzip' ? 'gz' : $extension;

$upload_dir = wp_upload_dir();
$geoinfo_dir = $upload_dir['basedir'] . '/ccsp_mailer-geoinfo';

if (!is_dir($geoinfo_dir)) {
if (!wp_mkdir_p($geoinfo_dir)) {
wp_send_json_error(array('message' => __('Failed to create upload directory', 'ccsp-mailer')));
}

file_put_contents($geoinfo_dir . '/.htaccess', "Deny from all\n");
}

$filename = wp_unique_filename(
$geoinfo_dir,
sanitize_file_name($db_type . '_' . time() . '.' . $safe_extension)
);
$filepath = trailingslashit($geoinfo_dir) . $filename;

global $wp_filesystem;
if ( empty( $wp_filesystem ) ) {
require_once ABSPATH . 'wp-admin/includes/file.php';
WP_Filesystem();
}

if ( ! $wp_filesystem || ! $wp_filesystem->move( $file['tmp_name'], $filepath, true ) ) {
wp_send_json_error( array( 'message' => esc_html__( 'Failed to upload file', 'ccsp-mailer' ) ) );
}

$file_size = filesize($filepath);
$formatted_size = $this->format_bytes($file_size);
$current_time = current_time('mysql');

$database = new CCSP_Mailer_Database();
$db_data = array(
'file_path' => $filepath,
'file_size' => $file_size,
'uploaded_at' => $current_time,
'last_updated' => $current_time,
'enabled' => true,
'status' => 'up_to_date',
'version' => '1.0',
'name' => $db_type === 'city' ? 'GeoLite2 City' : ($db_type === 'country' ? 'GeoLite2 Country' : 'GeoLite2 ASN'),
'description' => $db_type === 'city' ? 'Provides city-level geolocation data for IP addresses' : ($db_type === 'country' ? 'Provides country-level geolocation data for IP addresses' : 'Provides ASN and ISP data for IP addresses')
);

$database->save_setting_op('geo_database_' . $db_type, $db_data);

$database->save_setting_op('geo_database_' . $db_type . '_file_name', $filename);

ccsp_log('[GEO Upload] Saved ' . $db_type . ' database to: ' . $filepath);

wp_send_json_success(array(
'file_path' => $filepath,
'file_size' => $file_size,
'formatted_size' => $formatted_size,
'record_count' => 0,
'status' => 'up_to_date',
'last_updated' => $current_time,
'uploaded_at' => $current_time,
'enabled' => true,
'name' => $db_type === 'city' ? 'GeoLite2 City' : ($db_type === 'country' ? 'GeoLite2 Country' : 'GeoLite2 ASN'),
'description' => $db_type === 'city' ? 'Provides city-level geolocation data for IP addresses' : ($db_type === 'country' ? 'Provides country-level geolocation data for IP addresses' : 'Provides ASN and ISP data for IP addresses')

));
}

public function ajax_remove_geo_database() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(array('message' => __('Unauthorized', 'ccsp-mailer')));
}

$db_type = sanitize_text_field($_POST['db_type'] ?? '');
$valid_types = array('city', 'country', 'asn');

if (!in_array($db_type, $valid_types)) {
wp_send_json_error(array('message' => __('Invalid database type', 'ccsp-mailer')));
}

$database = new CCSP_Mailer_Database();
$db_setting = $database->get_setting_op('geo_database_' . $db_type);

if ( $db_setting && ! empty( $db_setting['file_path'] ) && file_exists( $db_setting['file_path'] ) ) {
wp_delete_file( $db_setting['file_path'] );
}

$database->save_setting_op('geo_database_' . $db_type, array(
'file_path' => '',
'file_size' => 0,
'uploaded_at' => null,
'last_updated' => null,
'enabled' => false,
'status' => 'not_uploaded',
'version' => ''
));

$database->save_setting_op('geo_database_' . $db_type . '_file_name', '');

wp_send_json_success(
array(
'success' => true,
'message' => ucfirst($db_type) . ' GeoDatabase removed successfully')
);
}

public function ajax_get_geo_database_stats() {
check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

if (!current_user_can('manage_options')) {
wp_send_json_error(array('message' => __('Unauthorized', 'ccsp-mailer')));
}

$database = new CCSP_Mailer_Database();
$db_types = array('city', 'country', 'asn');

$stats = array();
$total_size = 0;
$active_count = 0;

foreach ($db_types as $type) {
$db_setting = $database->get_setting_op('geo_database_' . $type);

$size = 0;
$formatted_size = '0 MB';
$status = 'not_uploaded';
$file_path = '';
$uploaded_at = null;
$last_updated = null;
$version = '';
$enabled = false;

if ($db_setting && is_array($db_setting)) {

$file_path = $db_setting['file_path'] ?? '';
$status = $db_setting['status'] ?? 'not_uploaded';
$enabled = $db_setting['enabled'] ?? false;
$uploaded_at = $db_setting['uploaded_at'] ?? null;
$last_updated = $db_setting['last_updated'] ?? null;
$version = $db_setting['version'] ?? '';

if (!empty($file_path) && file_exists($file_path)) {
$size = filesize($file_path);
$formatted_size = $this->format_bytes($size);
$total_size += $size;

if ($enabled) {
$active_count++;
}
}
}

$stats[$type] = array(
'size' => $formatted_size,
'bytes' => $size,
'status' => $status,
'file_path' => $file_path,
'uploaded_at' => $uploaded_at,
'last_updated' => $last_updated,
'enabled' => $enabled,
'version' => $version,
'dbType' => $type,
'name' => $type === 'city' ? 'GeoLite2 City' : ($type === 'country' ? 'GeoLite2 Country' : 'GeoLite2 ASN'),
'description' => $type === 'city' ? 'Provides city-level geolocation data for IP addresses' : ($type === 'country' ? 'Provides country-level geolocation data for IP addresses' : 'Provides ASN and ISP data for IP addresses')

);
}

wp_send_json_success(array(
'databases' => $stats,
'total_size' => $this->format_bytes($total_size),
'total_bytes' => $total_size,
'active_databases' => $active_count,
'last_sync' => current_time('mysql')
));
}

private function require_debug_log_capability() {

$capability = apply_filters( 'ccsp_mailer_debug_log_capability', 'manage_options' );

if ( ! current_user_can( $capability ) ) {
wp_send_json_error(
array(
/* translators: Error message for admin AJAX requests without sufficient permission. */
'message' => __( 'You do not have permission to manage debug logs.', 'ccsp-mailer' ),
)
);
}
}

private function get_debug_log_settings() {

check_ajax_referer( 'ccspmailer_nonce', 'nonce', false );

$this->require_debug_log_capability();

if ( ! class_exists( 'CCSP_Log_Reader' ) ) {
include_once CCSP_MAILER_PLUGIN_DIR . 'includes/logger/class-ccsp-log-reader.php';
}

$settings = CCSP_Log_Reader::get_current_log_settings();

wp_send_json_success( $settings );
}

private function get_debug_log_files() {

check_ajax_referer( 'ccspmailer_nonce', 'nonce', false );

$this->require_debug_log_capability();

if ( ! class_exists( 'CCSP_Log_Reader' ) ) {
include_once CCSP_MAILER_PLUGIN_DIR . 'includes/logger/class-ccsp-log-reader.php';
}

$files = CCSP_Log_Reader::get_log_files();

$total_files = count( $files );
$total_size = 0;
$oldest_file = '—';
$oldest_days_ago = 0;
$newest_file = '—';
$newest_days_ago = 0;
$current_time = time();

foreach ( $files as $file ) {
$total_size += $file['sizeBytes'];

if ( '—' === $oldest_file ) {
$oldest_file = $file['date'];
$oldest_days_ago = intval( ( $current_time - $file['timestamp'] ) / 86400 );
}

if ( '—' === $newest_file || $file['timestamp'] > strtotime( $newest_file ) ) {
$newest_file = $file['date'];
$newest_days_ago = intval( ( $current_time - $file['timestamp'] ) / 86400 );
}
}

$total_size_formatted = size_format( $total_size, 2 );

$response = array(
'stats' => array(
'totalFiles' => $total_files,
'totalSize' => $total_size_formatted,
'oldestFile' => $oldest_file,
'oldestDaysAgo' => $oldest_days_ago,
'newestFile' => $newest_file,
'newestDaysAgo' => $newest_days_ago,
),
'files' => $files,
);

wp_send_json_success( $response );
}

private function get_debug_log_statistics() {

check_ajax_referer( 'ccspmailer_nonce', 'nonce', false );

$this->require_debug_log_capability();

if ( ! class_exists( 'CCSP_Log_Reader' ) ) {
include_once CCSP_MAILER_PLUGIN_DIR . 'includes/logger/class-ccsp-log-reader.php';
}

$stats = CCSP_Log_Reader::get_log_statistics();

wp_send_json_success( $stats );
}

private function get_debug_log_viewer() {

check_ajax_referer( 'ccspmailer_nonce', 'nonce', false );

$this->require_debug_log_capability();

if ( ! class_exists( 'CCSP_Log_Reader' ) ) {
include_once CCSP_MAILER_PLUGIN_DIR . 'includes/logger/class-ccsp-log-reader.php';
}

$entries = CCSP_Log_Reader::read_all_log_entries( 1200 );

$files = CCSP_Log_Reader::get_log_files();
$current_file = ! empty( $files ) ? $files[0]['name'] : '';
$current_file_size = ! empty( $files ) ? $files[0]['size'] : '0 B';

$response = array(
'currentFile' => $current_file,
'currentFileSize' => $current_file_size,
'entries' => $entries,
);

wp_send_json_success( $response );
}

private function get_log_file_entries() {

check_ajax_referer( 'ccspmailer_nonce', 'nonce', false );

$this->require_debug_log_capability();

if ( ! class_exists( 'CCSP_Log_Reader' ) ) {
include_once CCSP_MAILER_PLUGIN_DIR . 'includes/logger/class-ccsp-log-reader.php';
}

if ( ! class_exists( 'CCSP_Logger' ) ) {
include_once CCSP_MAILER_PLUGIN_DIR . 'includes/logger/class-ccsp-logger.php';
}

$file_name = isset( $_POST['file_name'] ) ? sanitize_file_name( wp_unslash( $_POST['file_name'] ) ) : '';

if ( empty( $file_name ) ) {
wp_send_json_error(
array(
/* translators: Error message shown when no valid log file name is supplied. */
'message' => __( 'Invalid file name.', 'ccsp-mailer' ),
)
);
return;
}

$log_dir = CCSP_Logger::get_log_directory();
$filepath = $log_dir . $file_name;

$real_filepath = realpath( $filepath );
$real_log_dir = realpath( $log_dir );

if (
false === $real_filepath ||
false === $real_log_dir ||
0 !== strpos( $real_filepath, $real_log_dir . DIRECTORY_SEPARATOR )
) {
wp_send_json_error(
array(
/* translators: Error message shown when a log file path resolves outside the log directory. */
'message' => __( 'Invalid file path.', 'ccsp-mailer' ),
)
);
return;
}

if ( ! file_exists( $filepath ) ) {
wp_send_json_error(
array(
/* translators: Error message shown when the requested log file does not exist. */
'message' => __( 'File not found.', 'ccsp-mailer' ),
)
);
return;
}

$entries = CCSP_Log_Reader::read_log_entries( $filepath, 200000 );
$filesize = filesize( $filepath );

$response = array(
'currentFile' => $file_name,
'currentFileSize' => size_format( $filesize, 2 ),
'entries' => $entries,
);

wp_send_json_success( $response );
}

private function download_log_file() {

check_ajax_referer( 'ccspmailer_nonce', 'nonce', false );

$this->require_debug_log_capability();

if ( ! class_exists( 'CCSP_Log_Reader' ) ) {
include_once CCSP_MAILER_PLUGIN_DIR . 'includes/logger/class-ccsp-log-reader.php';
}

$file_name = isset( $_POST['file_name'] ) ? sanitize_file_name( wp_unslash( $_POST['file_name'] ) ) : '';

if ( empty( $file_name ) ) {
wp_send_json_error(
array(
/* translators: Error message shown when no valid log file name is supplied. */
'message' => __( 'Invalid file name.', 'ccsp-mailer' ),
)
);
return;
}

$success = CCSP_Log_Reader::download_log_file( $file_name );

if ( ! $success ) {
wp_send_json_error(
array(
/* translators: Error message shown when a log file download fails. */
'message' => __( 'Failed to download file.', 'ccsp-mailer' ),
)
);
}

exit;
}

private function delete_log_file() {

check_ajax_referer( 'ccspmailer_nonce', 'nonce', false );

$this->require_debug_log_capability();

if ( ! class_exists( 'CCSP_Log_Reader' ) ) {
include_once CCSP_MAILER_PLUGIN_DIR . 'includes/logger/class-ccsp-log-reader.php';
}

$file_name = isset( $_POST['file_name'] ) ? sanitize_file_name( wp_unslash( $_POST['file_name'] ) ) : '';

if ( empty( $file_name ) ) {
wp_send_json_error(
array(
/* translators: Error message shown when no valid log file name is supplied. */
'message' => __( 'Invalid file name.', 'ccsp-mailer' ),
)
);
return;
}

$deleted = CCSP_Log_Reader::delete_log_file( $file_name );

if ( $deleted ) {
wp_send_json_success(
array(
/* translators: Success message shown after a log file is deleted. */
'message' => __( 'File deleted successfully.', 'ccsp-mailer' ),
)
);
} else {
wp_send_json_error(
array(
/* translators: Error message shown when a log file could not be deleted. */
'message' => __( 'Failed to delete file.', 'ccsp-mailer' ),
)
);
}
}

private function clear_all_logs() {

check_ajax_referer( 'ccspmailer_nonce', 'nonce', false );

$this->require_debug_log_capability();

if ( ! class_exists( 'CCSP_Log_Reader' ) ) {
include_once CCSP_MAILER_PLUGIN_DIR . 'includes/logger/class-ccsp-log-reader.php';
}

$success = CCSP_Log_Reader::clear_all_logs();

if ( $success ) {
wp_send_json_success(
array(
/* translators: Success message shown after all log files are cleared. */
'message' => __( 'All logs cleared successfully.', 'ccsp-mailer' ),
)
);
} else {
wp_send_json_error(
array(
/* translators: Error message shown when the log files could not be cleared. */
'message' => __( 'Failed to clear logs.', 'ccsp-mailer' ),
)
);
}
}

private function preview_template() {
$template_id = intval($_POST['template_id']);
if (!$template_id) {
wp_send_json_error(__('Invalid template ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$template = $database->get_template_by_id($template_id);
if (!$template) {
wp_send_json_error(__('Template not found', 'ccsp-mailer'));
}

wp_send_json_success(array(
'html' => $template->content
));
}

private function get_template() {
$template_id = intval($_POST['template_id']);
if (!$template_id) {
wp_send_json_error(__('Invalid template ID', 'ccsp-mailer'));
}
$database = new CCSP_Mailer_Database();
$template = $database->get_template_by_id($template_id);
if (!$template) {
wp_send_json_error(__('Template not found', 'ccsp-mailer'));
}

$content = stripslashes($template->content);

$decoded = json_decode($content, true);
if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {

$content = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
}
$template_arr = (array) $template;
$template_arr['content'] = $content;
wp_send_json_success($template_arr);
}

private function upload_cva_template() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

if (empty($_FILES['cva_zip']) || $_FILES['cva_zip']['error'] !== UPLOAD_ERR_OK) {
wp_send_json_error(__('No zip uploaded or upload error', 'ccsp-mailer'));
}

$name = sanitize_text_field($_POST['template_name'] ?? '');
$type = sanitize_text_field($_POST['template_type'] ?? 'email');
$category = sanitize_text_field($_POST['template_category'] ?? '');
$description = sanitize_textarea_field($_POST['template_description'] ?? '');
$thumbnail = esc_url_raw($_POST['template_thumbnail'] ?? '');

require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp-cva-template-handler.php';
$handler = new CCSP_Mailer_CVA_Handler();
$result = $handler->process_zip_upload($_FILES['cva_zip'], array(
'name' => $name,
'type' => $type,
'category' => $category,
'description' => $description,
'thumbnail' => $thumbnail
));

if (!$result['success']) {
wp_send_json_error($result['message']);
}

$db = new CCSP_Mailer_Database();
$insert_data = array(

'name' => $name ?: $result['data']['name'],
'slug' => $result['data']['name'],
'description' => $description ?: $result['data']['description'],
'type' => $result['data']['type'],
'category' => $result['data']['category'],
'content' => $result['data']['email_html'],
'email_html' => $result['data']['email_html'],
'email_text' => $result['data']['email_text'],
'email_images' => $result['data']['email_images'],
'thumbnail' => $result['data']['thumbnail'],
'created_at' => current_time('mysql'),
'updated_at' => current_time('mysql'),
'is_default' => 0
);

$new_id = $db->create_template($insert_data);

if ($new_id) {
wp_send_json_success(array('message' => __('Template uploaded and created', 'ccsp-mailer'), 'id' => intval($new_id)));
} else {
wp_send_json_error(__('Failed to save template to database', 'ccsp-mailer'));
}
}

private function get_templates_vue() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$templates = $wpdb->get_results(
"SELECT * FROM {$wpdb->prefix}ccspmailer_templates
WHERE deleted_at IS NULL
ORDER BY created_at DESC"
);

if (empty($templates)) {
wp_send_json_success(array());
}

$formatted_templates = array();

foreach ($templates as $template) {

$content = stripslashes((string) ($template->content ?? ''));

$formatted_templates[] = array(
'id' => intval($template->id),
'name' => $template->name,
'slug' => $template->slug,
'description' => $template->description,
'type' => $template->type,
'status' => $template->status,
'category' => $template->category,
'version' => intval($template->version),
'content' => $content,
'email_html' => stripslashes((string) ($template->email_html ?? '')),
'email_text' => stripslashes((string) ($template->email_text ?? '')),
'email_images' => $template->email_images,
'thumbnail' => $template->thumbnail,
'created_at' => $template->created_at,
'updated_at' => $template->updated_at,
'is_default' => intval($template->is_default)
);
}

wp_send_json_success($formatted_templates);
}

private function create_template() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$name = sanitize_text_field($_POST['template_name'] ?? '');
$slug = sanitize_text_field($_POST['template_slug'] ?? '');
$description = sanitize_textarea_field($_POST['template_description'] ?? '');
$category = sanitize_text_field($_POST['template_category'] ?? 'general');
$type = sanitize_text_field($_POST['template_type'] ?? 'email');
$status = sanitize_text_field($_POST['template_status'] ?? 'draft');
$content = '';

if (isset($_POST['template_content'])) {
if (current_user_can('unfiltered_html')) {
$content = wp_unslash($_POST['template_content']);
} else {
$content = wp_unslash($_POST['template_content']);
}
}

$content = $this->validate_email_content_or_error($content);

if (!$name) {
wp_send_json_error(__('Template name is required', 'ccsp-mailer'));
}

if (!$slug) {
$slug = sanitize_title($name);
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$existing = $wpdb->get_var($wpdb->prepare(
"SELECT id FROM {$wpdb->prefix}ccspmailer_templates WHERE slug = %s AND deleted_at IS NULL",
$slug
));

if ($existing) {
wp_send_json_error(__('A template with this slug already exists', 'ccsp-mailer'));
}

$template_data = array(
'name' => $name,
'slug' => $slug,
'description' => $description,
'category' => $category,
'type' => $type,
'status' => $status,
'content' => $content,
'email_html' => $content,
'updated_at' => current_time('mysql'),
'created_by' => get_current_user_id()
);

$result = $wpdb->insert(
$wpdb->prefix . 'ccspmailer_templates',
array_merge($template_data, array(
'created_at' => current_time('mysql')
))
);

if ($result) {

wp_send_json_success(array(
'message' => __('Template created successfully', 'ccsp-mailer'),
'template_id' => $wpdb->insert_id
));
} else {
wp_send_json_error(__('Failed to create template', 'ccsp-mailer'));
}
}

private function edit_template() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$template_id = intval($_POST['template_id'] ?? 0);
$name = sanitize_text_field($_POST['template_name'] ?? '');
$description = sanitize_textarea_field($_POST['template_description'] ?? '');
$category = sanitize_text_field($_POST['template_category'] ?? 'general');
$status = sanitize_text_field($_POST['template_status'] ?? 'draft');
$content = '';
$preheader = sanitize_text_field($_POST['template_email_preheader'] ?? '');
$subject = sanitize_text_field($_POST['template_email_subject'] ?? '');
$thumbnail = esc_url_raw($_POST['template_email_thumbnail'] ?? '');
$version = intval($_POST['template_email_version'] ?? 1);

if (isset($_POST['template_content'])) {
if (current_user_can('unfiltered_html')) {
$content = wp_unslash($_POST['template_content']);
} else {
$content = wp_unslash($_POST['template_content']);
}
}

$content = $this->validate_email_content_or_error($content);

if (!$template_id || !$name) {
wp_send_json_error(__('Invalid data', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$template = $wpdb->get_row($wpdb->prepare(
"SELECT * FROM {$wpdb->prefix}ccspmailer_templates WHERE id = %d",
$template_id
));

if (!$template) {
wp_send_json_error(__('Template not found', 'ccsp-mailer'));
}

$update_data = array(
'name' => $name,
'description' => $description,
'category' => $category,
'status' => $status,
'updated_at' => current_time('mysql')
);

if ($content) {
$update_data['content'] = $content;
$update_data['email_html'] = $content;
}

$result = $wpdb->update(
$wpdb->prefix . 'ccspmailer_templates',
$update_data,
array('id' => $template_id)
);

if ($result !== false) {

wp_send_json_success(array(
'message' => __('Template updated successfully', 'ccsp-mailer')
));
} else {
wp_send_json_error(__('Failed to update template', 'ccsp-mailer'));
}
}

private function delete_template() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$template_id = intval($_POST['template_id'] ?? 0);

if (!$template_id) {
wp_send_json_error(__('Invalid template ID', 'ccsp-mailer'));
}

$database = new CCSP_Mailer_Database();
$wpdb = $database->get_wpdb();

$template = $wpdb->get_row($wpdb->prepare(
"SELECT is_default FROM {$wpdb->prefix}ccspmailer_templates WHERE id = %d",
$template_id
));

if (!$template) {
wp_send_json_error(__('Template not found', 'ccsp-mailer'));
}

if ($template->is_default) {
wp_send_json_error(__('System default templates cannot be deleted', 'ccsp-mailer'));
}

$result = $wpdb->update(
$wpdb->prefix . 'ccspmailer_templates',
array('deleted_at' => current_time('mysql')),
array('id' => $template_id)
);

if ($result !== false) {

wp_send_json_success(array(
'message' => __('Template deleted successfully', 'ccsp-mailer')
));
} else {
wp_send_json_error(__('Failed to delete template', 'ccsp-mailer'));
}
}

private function import_template_file() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

if (empty($_FILES['template_file'])) {
wp_send_json_error(__('No file provided', 'ccsp-mailer'));
}

$import_type = sanitize_text_field($_POST['import_type'] ?? 'json');
$file = $_FILES['template_file'];

if ($import_type === 'json') {

if (!file_exists($file['tmp_name'])) {
wp_send_json_error(__('File upload failed', 'ccsp-mailer'));
}

$content = file_get_contents($file['tmp_name']);
$data = json_decode($content, true);

if (json_last_error() !== JSON_ERROR_NONE) {
wp_send_json_error(__('Invalid JSON file', 'ccsp-mailer'));
}

if (empty($data['name'])) {
wp_send_json_error(__('JSON must contain a "name" field', 'ccsp-mailer'));
}

wp_send_json_success(array(
'id' => 0,
'name' => sanitize_text_field($data['name']),
'slug' => sanitize_title($data['name']),
'description' => isset($data['description']) ? sanitize_textarea_field($data['description']) : '',
'category' => sanitize_text_field($data['category'] ?? 'general'),
'status' => 'draft',
'content' => isset($data['content']) ? $data['content'] : '',
'email_html' => isset($data['email_html']) ? $data['email_html'] : ''
));

} elseif ($import_type === 'canva') {

$upload_dir = wp_upload_dir();
$extract_dir = $upload_dir['basedir'] . '/ccsp-templates-' . time();

if (!wp_mkdir_p($extract_dir)) {
wp_send_json_error(__('Failed to create temporary directory', 'ccsp-mailer'));
}

$zip = new ZipArchive();
if ($zip->open($file['tmp_name']) !== true) {
wp_send_json_error(__('Failed to open ZIP file', 'ccsp-mailer'));
}

$zip->extractTo($extract_dir);
$zip->close();

$html_file = $extract_dir . '/index.html';
if (!file_exists($html_file)) {

$files = glob($extract_dir . '/*.html');
if (empty($files)) {
wp_send_json_error(__('No HTML file found in ZIP', 'ccsp-mailer'));
}
$html_file = $files[0];
}

$html_content = file_get_contents($html_file);

$this->remove_directory_recursive($extract_dir);

wp_send_json_success(array(
'id' => 0,
'name' => 'Canva Template',
'slug' => 'canva-template-' . time(),
'description' => 'Imported from Canva',
'category' => 'general',
'status' => 'draft',
'content' => $html_content,
'email_html' => $html_content
));
} else {
wp_send_json_error(__('Invalid import type', 'ccsp-mailer'));
}
}

private function get_prebuilt_templates() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$prebuilt = array(
array(
'id' => 1,
'name' => 'Welcome Series',
'description' => 'Perfect for welcoming new subscribers',
'category' => 'welcome',
'content' => '<h1 style="color: #333; margin-bottom: 20px;">Welcome to our newsletter!</h1>' .
'<p style="font-size: 16px; line-height: 1.6; color: #666;">Thank you for subscribing. We\'re excited to have you on board. ' .
'You\'ll receive updates about our latest news, products, and special offers.</p>' .
'<p style="margin-top: 20px;"><a href="#" style="background-color: #0ea5e9; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">Get Started</a></p>'
),
array(
'id' => 2,
'name' => 'Product Update',
'description' => 'Great for announcing new features',
'category' => 'announcement',
'content' => '<h1 style="color: #333; margin-bottom: 20px;">🎉 New Feature Release!</h1>' .
'<p style="font-size: 16px; line-height: 1.6; color: #666;">We\'re thrilled to announce our latest feature updates that will revolutionize your workflow.</p>' .
'<h2 style="color: #333; margin-top: 20px; margin-bottom: 10px;">What\'s New:</h2>' .
'<ul style="color: #666; line-height: 1.8;"><li>Feature 1</li><li>Feature 2</li><li>Feature 3</li></ul>'
),
array(
'id' => 3,
'name' => 'Sales Promotion',
'description' => 'Designed for promotional campaigns',
'category' => 'promotional',
'content' => '<h1 style="color: #e74c3c; margin-bottom: 20px;">🏷️ Special Offer - Limited Time Only!</h1>' .
'<p style="font-size: 18px; font-weight: bold; color: #e74c3c;">Get 50% OFF on all products</p>' .
'<p style="font-size: 16px; line-height: 1.6; color: #666; margin: 20px 0;">This exclusive offer is available for a limited time. Don\'t miss out!</p>' .
'<p style="text-align: center; margin-top: 30px;"><a href="#" style="background-color: #e74c3c; color: white; padding: 15px 40px; font-size: 18px; text-decoration: none; border-radius: 5px; display: inline-block;">Claim Your Discount</a></p>'
),
array(
'id' => 4,
'name' => 'Monthly Newsletter',
'description' => 'Standard newsletter template',
'category' => 'newsletter',
'content' => '<h1 style="color: #333; border-bottom: 3px solid #0ea5e9; padding-bottom: 15px; margin-bottom: 30px;">Monthly Digest - [Month Year]</h1>' .
'<h2 style="color: #333; margin-top: 20px;">Top Stories This Month</h2>' .
'<p style="font-size: 16px; line-height: 1.6; color: #666;">Here\'s a roundup of the most important updates and news from the past month...</p>' .
'<h2 style="color: #333; margin-top: 30px;">Featured Content</h2>' .
'<p style="font-size: 16px; line-height: 1.6; color: #666;">Check out our handpicked content for you.</p>'
),
array(
'id' => 5,
'name' => 'Event Invitation',
'description' => 'Invite subscribers to your events',
'category' => 'event',
'content' => '<h1 style="color: #333; margin-bottom: 20px;">📅 You\'re Invited to Our Upcoming Event!</h1>' .
'<div style="background-color: #f0f9ff; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #0ea5e9;">' .
'<p><strong>Event:</strong> [Event Name]</p>' .
'<p><strong>Date:</strong> [Date]</p>' .
'<p><strong>Time:</strong> [Time]</p>' .
'<p><strong>Location:</strong> [Location]</p>' .
'</div>' .
'<p style="font-size: 16px; line-height: 1.6; color: #666;">Join us for an amazing experience filled with insights and networking opportunities.</p>'
),
array(
'id' => 6,
'name' => 'Transaction Confirmation',
'description' => 'For order confirmations and receipts',
'category' => 'transactional',
'content' => '<h1 style="color: #333; margin-bottom: 20px;">✅ Order Confirmed!</h1>' .
'<p style="font-size: 16px; color: #666;">Thank you for your order. Here are your order details:</p>' .
'<table style="width: 100%; margin: 20px 0; border-collapse: collapse; color: #666;">' .
'<tr style="border-bottom: 1px solid #eee;"><td style="padding: 10px;"><strong>Order ID:</strong></td><td style="padding: 10px;">[ORDER_ID]</td></tr>' .
'<tr style="border-bottom: 1px solid #eee;"><td style="padding: 10px;"><strong>Order Date:</strong></td><td style="padding: 10px;">[DATE]</td></tr>' .
'<tr style="border-bottom: 1px solid #eee;"><td style="padding: 10px;"><strong>Total:</strong></td><td style="padding: 10px;"><strong>[AMOUNT]</strong></td></tr>' .
'</table>' .
'<p style="font-size: 16px; color: #666;">Your order will be shipped shortly. Track your package using the link below.</p>'
)
);

wp_send_json_success($prebuilt);
}

private function remove_directory_recursive( $dir ) {
if ( ! is_dir( $dir ) ) {
return;
}

global $wp_filesystem;
if ( empty( $wp_filesystem ) ) {
require_once ABSPATH . 'wp-admin/includes/file.php';
WP_Filesystem();
}

if ( $wp_filesystem ) {
$wp_filesystem->rmdir( $dir, true );
}
}

private function get_email_sections_categories() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$json_file = CCSP_MAILER_PLUGIN_DIR . 'assets/_components/allkeys.json';

if (!file_exists($json_file)) {
wp_send_json_error(__('Configuration file not found', 'ccsp-mailer'));
}

$json_content = file_get_contents($json_file);
$all_keys_data = json_decode($json_content, true);

if (!isset($all_keys_data['sections']) || !is_array($all_keys_data['sections'])) {
wp_send_json_error(__('Invalid configuration format', 'ccsp-mailer'));
}

$categories = array();
$category_map = array(
'starting' => 'Welcome Sections',
'lastly' => 'Closing Sections',
'welcome' => 'Welcome Sections',
'end' => 'Closing Sections',
'endsection' => 'Closing Sections',
'paragraph' => 'Content',
'blog' => 'Content',
'new_software' => 'Products',
'available_software' => 'Products',
'feature_highlight' => 'Features',
'case_study' => 'Social Proof',
'testimonial' => 'Social Proof',
'tips' => 'Education',
'faq' => 'Education',
'promo' => 'Promotional',
'vote_feature' => 'Engagement',
'poll_survey' => 'Engagement',
'upcoming_event' => 'Events',
'team_update' => 'Company',
'industry_news' => 'News',
'resource' => 'Resources',
'quote' => 'Inspiration',
'job' => 'Careers',
'community' => 'Community',
'comparison' => 'Comparison',
'milestone' => 'Achievements',
'youtube_video' => 'Media',
'linkedin_publish' => 'Media',
'marketplace_highlights' => 'Marketplace',
'integration' => 'Integrations',
);

foreach ($all_keys_data['sections'] as $section) {
$type = isset($section['type']) ? $section['type'] : '';
if (empty($type)) continue;

$category_name = isset($category_map[$type]) ? $category_map[$type] : 'Other';

if (!isset($categories[$category_name])) {
$categories[$category_name] = array(
'label' => $category_name,
'sections' => array()
);
}

$categories[$category_name]['sections'][] = array(
'name' => $section['type'] ?? 'Section',
'value' => $type,
'icon' => $this->getSectionIcon($type)
);
}

wp_send_json_success(array('categories' => array_values($categories)));
}

private function getSectionIcon($type) {
$icons = array(
'starting' => '👋',
'welcome' => '🎉',
'lastly' => '👏',
'end' => '👏',
'paragraph' => '📝',
'blog' => '📚',
'new_software' => '🚀',
'available_software' => '⚙️',
'feature_highlight' => '⭐',
'case_study' => '📊',
'tips' => '💡',
'faq' => '❓',
'promo' => '🎁',
'vote_feature' => '🗳️',
'poll_survey' => '📋',
'upcoming_event' => '📅',
'team_update' => '👥',
'industry_news' => '📰',
'resource' => '📥',
'quote' => '💬',
'job' => '💼',
'community' => '🤝',
'comparison' => '⚖️',
'milestone' => '🏆',
'youtube_video' => '🎥',
'linkedin_publish' => '🔗',
'marketplace_highlights' => '🛍️',
'integration' => '🔌',
);

return isset($icons[$type]) ? $icons[$type] : '📦';
}

private function get_email_section_html() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in parent AJAX handler.
$method_name = isset( $_POST['method'] ) ? sanitize_text_field( wp_unslash( $_POST['method'] ) ) : '';
// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified in parent AJAX handler; JSON payload decoded for template rendering.
$section_data = isset( $_POST['section_data'] ) ? json_decode( wp_unslash( $_POST['section_data'] ), true ) : array();
// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified in parent AJAX handler; JSON payload decoded for subscriber context.
$subscriber_data = isset( $_POST['subscriber_data'] ) ? json_decode( wp_unslash( $_POST['subscriber_data'] ), true ) : array();

if (empty($method_name)) {
wp_send_json_error(__('Method name required', 'ccsp-mailer'));
}

require_once CCSP_MAILER_INCLUDES_DIR . 'class-ccsp_email_sections.php';
$generator = new CCSP_Mailer_EmailSectionGenerator();

$method_map = array(
'starting' => 'generateStartingSection',
'lastly' => 'generatelastlySection',
'welcome' => 'generateWelcomeSection',
'endsection' => 'generateEndSection',
'end' => 'generateEndSection',
'blog' => 'generateBlogSection',
'paragraph' => 'generateParagraphSection',
'new_software' => 'generateNewSoftwareSection',
'vote_feature' => 'generateVoteFeatureSection',
'poll_survey' => 'generatePollSurveySection',
'marketplace_highlights' => 'generateMarketplaceHighlightsSection',
'youtube_video' => 'generateYouTubeVideoSection',
'linkedin_publish' => 'generateLinkedInPublishSection',
'upcoming_event' => 'generateUpcomingEventSection',
'available_software' => 'generateAvailableSoftwareSection',
'feature_highlight' => 'generateFeatureHighlightSection',
'case_study' => 'generateCaseStudySection',
'tips' => 'generateTipsSection',
'promo' => 'generatePromoSection',
'team_update' => 'generateTeamUpdateSection',
'industry_news' => 'generateIndustryNewsSection',
'faq' => 'generateFAQSection',
'integration' => 'generateIntegrationSection',
'resource' => 'generateResourceSection',
'quote' => 'generateQuoteSection',
'job' => 'generateJobSection',
'community' => 'generateCommunitySection',
'comparison' => 'generateComparisonSection',
'milestone' => 'generateMilestoneSection',
);

$actual_method = isset($method_map[$method_name]) ? $method_map[$method_name] : $method_name;

$allowed_methods = array_values($method_map);

if (!in_array($actual_method, $allowed_methods)) {
wp_send_json_error(__('Invalid section method', 'ccsp-mailer'));
}

if (!method_exists($generator, $actual_method)) {

wp_send_json_error(
sprintf(
/* translators: %s: Method name */
__('Section method "%s" not found', 'ccsp-mailer'),
$actual_method
)
);

}

try {

if (!isset($section_data['type'])) {
$section_data['type'] = $method_name;
}

$html = call_user_func(array($generator, $actual_method), $section_data, $subscriber_data);

if (empty($html)) {
wp_send_json_error(__('Failed to generate section HTML', 'ccsp-mailer'));
}

wp_send_json_success(array('html' => $html));
} catch (Exception $e) {
ccsp_log('Section generation error: ' . $e->getMessage());
wp_send_json_error($e->getMessage());
}
}

private function export_template() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

$template_id = intval($_POST['template_id'] ?? 0);

if (!$template_id) {
wp_send_json_error(__('Invalid template ID', 'ccsp-mailer'));
}

$exporter = new CCSP_Template_Export();
$result = $exporter->export_template($template_id);

if (empty($result['success'])) {
wp_send_json_error($result['message'] ?? __('Failed to export template', 'ccsp-mailer'));
}

$zip_path = $result['path'] ?? '';
$filename = $result['filename'] ?? 'template-export.zip';

if (!is_readable($zip_path)) {
wp_send_json_error(__('Export file not found', 'ccsp-mailer'));
}

nocache_headers();
header( 'Content-Type: application/zip' );
header( 'Content-Disposition: attachment; filename="' . rawurlencode( $filename ) . '"' );
header( 'Content-Length: ' . filesize( $zip_path ) );
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- Streaming binary ZIP archive directly to avoid memory exhaustion.
readfile( $zip_path );
wp_delete_file( $zip_path );
exit;

}

private function delete_alert() {

// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in parent AJAX handler.
$alert_id = isset( $_POST['alert_id'] ) ? intval( wp_unslash( $_POST['alert_id'] ) ) : 0;

$database = new CCSP_Mailer_Database();
$result = $database->delete_alert($alert_id);
if ($result) {
wp_send_json_success(__('Alert deleted', 'ccsp-mailer'));
} else {
wp_send_json_error(__('Failed to delete alert', 'ccsp-mailer'));
}
}

private function test_email_delivery() {

// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in parent AJAX handler.
$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';

if (!is_email($email)) {
wp_send_json_error(__('Invalid email address', 'ccsp-mailer'));
}

$subject = __('Test Email from CCSP Mailer', 'ccsp-mailer');
$message = __('This is a test email to verify the email delivery settings of CCSP Mailer.', 'ccsp-mailer');

$mailer = new CCSP_Mailer_Email_Sender();
$data = array(
'from' => get_option('ccspmailer_from_email', get_bloginfo('admin_email')),
'from_name'=> get_option('ccspmailer_from_name', get_bloginfo('name')),
'to' => array('email' => $email),
'subject' => $subject,
'html' => $message,
'reply_to' => get_option('ccspmailer_reply_to', '')
);
$result = $mailer->send_via_emailit_api($data);

if ($result) {
wp_send_json_success(__('Test email sent successfully', 'ccsp-mailer'));
} else {
wp_send_json_error(__('Failed to send test email', 'ccsp-mailer'));
}

}

private function import_prebuilt_template() {

// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in parent AJAX handler.
$template_type = isset( $_POST['template_type'] ) ? sanitize_text_field( wp_unslash( $_POST['template_type'] ) ) : '';

$database = new CCSP_Mailer_Database();

$prebuilt_map = array(
'newsletter' => array(
'file' => CCSP_MAILER_PLUGIN_DIR . 'templates/email/newsletter.html',
'name' => __('Modern Newsletter', 'ccsp-mailer'),
'description' => __('Clean and modern newsletter template with header, content sections, and footer.', 'ccsp-mailer'),
'category' => 'newsletter'
),
'welcome' => array(
'file' => CCSP_MAILER_PLUGIN_DIR . 'templates/email/welcome.html',
'name' => __('Welcome Email', 'ccsp-mailer'),
'description' => __('Warm welcome email template for new subscribers with call-to-action buttons.', 'ccsp-mailer'),
'category' => 'welcome'
),
'promotional' => array(
'file' => CCSP_MAILER_PLUGIN_DIR . 'templates/email/promotional.html',
'name' => __('Promotional Offer', 'ccsp-mailer'),
'description' => __('Eye-catching promotional template perfect for sales and special offers.', 'ccsp-mailer'),
'category' => 'promotional'
),
);

if (!isset($prebuilt_map[$template_type])) {
wp_send_json_error(__('Invalid template type', 'ccsp-mailer'));
}

$details = $prebuilt_map[$template_type];
$content = file_exists($details['file']) ? file_get_contents($details['file']) : '';
if (empty($content)) {
wp_send_json_error(__('Template file not found or empty', 'ccsp-mailer'));
}

$data = array(
'name' => $details['name'],
'description' => $details['description'],
'type' => 'email',
'category' => $details['category'],
'content' => $content,
'created_at' => current_time('mysql'),
'updated_at' => current_time('mysql'),
'is_default' => 0
);

$result = $database->wpdb->insert(
$database->wpdb->prefix . 'ccspmailer_templates',
$data
);

if ($result) {
wp_send_json_success(__('Template imported successfully', 'ccsp-mailer'));
} else {
wp_send_json_error(__('Failed to import template', 'ccsp-mailer'));
}
}

public function ajax_duplicate_campaign() {

check_ajax_referer('ccspmailer_admin_nonce', 'nonce');

// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in parent AJAX handler.
$campaign_id = isset( $_POST['campaign_id'] ) ? intval( wp_unslash( $_POST['campaign_id'] ) ) : 0;

$database = new CCSP_Mailer_Database();
$campaign = $database->get_campaign_by_id($campaign_id);

if (!$campaign) {
wp_send_json_error('Campaign not found');
}

$new_data = array(
'name' => $campaign->name . ' (Copy)',
'subject' => $campaign->subject,
'content' => $campaign->content,
'template_id' => $campaign->template_id,
'status' => 'draft',
'created_at' => current_time('mysql')
);
$new_id = $database->create_campaign($new_data);

if ($new_id) {
wp_send_json_success(array('campaign_id' => $new_id));
} else {
wp_send_json_error('Failed to duplicate campaign');
}
}

public function maybe_add_tiny_mce_filter() {
if (!is_admin()) {
return;
}

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading admin page slug for routing/display only.
$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';

if ($page && strpos($page, 'ccsp-mailer') !== false) {
add_filter('tiny_mce_before_init', array($this, 'filter_tinymce_for_ccsp'), 99, 1);
}
}

public function filter_tinymce_for_ccsp($init) {

$init['wpautop'] = false;
$init['forced_root_block'] = false;

$init['cleanup'] = false;
$init['verify_html'] = false;

$init['extended_valid_elements'] = isset($init['extended_valid_elements']) ? $init['extended_valid_elements'] . ',*[*]' : '*[*]';
return $init;
}

private function delete_table_records() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in parent AJAX handler.
$table = isset( $_POST['table'] ) ? sanitize_text_field( wp_unslash( $_POST['table'] ) ) : '';
// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in parent AJAX handler.
$limit = isset( $_POST['limit'] ) ? intval( wp_unslash( $_POST['limit'] ) ) : 0;
// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in parent AJAX handler.
$before_date = isset( $_POST['before_date'] ) ? sanitize_text_field( wp_unslash( $_POST['before_date'] ) ) : '';

$allowed_tables = array(
'ccspmailer_subscribers',
'ccspmailer_lists',
'ccspmailer_subscriber_lists',
'ccspmailer_campaigns',
'ccspmailer_email_queue',
'ccspmailer_templates',
'ccspmailer_analytics',
'ccspmailer_automations',
'ccspmailer_automation_queue',
'ccspmailer_activity_log',
'ccspmailer_automation_steps'
);
if (!in_array($table, $allowed_tables)) {
wp_send_json_error(__('Invalid table', 'ccsp-mailer'));
}
global $wpdb;
$full_table = $wpdb->prefix . $table;
$where = '';
$params = array();

$tables_with_date = array(
'ccspmailer_subscribers',
'ccspmailer_campaigns',
'ccspmailer_email_queue',
'ccspmailer_analytics',
'ccspmailer_activity_log',
'ccspmailer_automation_queue',
'ccspmailer_automation_steps'
);
if ($before_date && in_array($table, $tables_with_date)) {
$where = "WHERE created_at < %s";
$params[] = $before_date;
$sql = "DELETE FROM $full_table $where";
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$result = $wpdb->query($wpdb->prepare($sql, $params));
} elseif ($limit > 0) {

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$ids = $wpdb->get_col("SELECT id FROM $full_table ORDER BY id DESC LIMIT $limit");
if (!empty($ids)) {
$in = implode(',', array_map('intval', $ids));
$sql = "DELETE FROM $full_table WHERE id IN ($in)";
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$result = $wpdb->query($sql);
} else {
$result = 0;
}
} else {
wp_send_json_error(__('Specify limit or date.', 'ccsp-mailer'));
}

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$new_count = $wpdb->get_var("SELECT COUNT(*) FROM $full_table");

$database = new CCSP_Mailer_Database();
if (method_exists($database, 'get_table_size_bytes')) {
$bytes = (int) $database->get_table_size_bytes($table);
} else {
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$bytes = (int) $wpdb->get_var($wpdb->prepare(
"SELECT COALESCE(DATA_LENGTH + INDEX_LENGTH, 0) FROM information_schema.tables WHERE table_schema = %s AND table_name = %s",
DB_NAME,
$full_table
));
}

if (method_exists($database, 'format_bytes')) {
$new_size = $database->format_bytes($bytes);
} else {
$new_size = function_exists('size_format') ? size_format($bytes, 2) : ($bytes . ' B');
}

if ($result !== false) {
wp_send_json_success(array(
'message' => __('Records deleted successfully.', 'ccsp-mailer'),
'new_count' => intval($new_count),
'new_size' => $new_size
));
} else {
wp_send_json_error(__('Failed to delete records.', 'ccsp-mailer'));
}
}

private function analyze_optimize_tables() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in parent AJAX handler.
$operation = isset( $_POST['operation'] ) ? sanitize_text_field( wp_unslash( $_POST['operation'] ) ) : 'refresh';
// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in parent AJAX handler.
$tables = isset( $_POST['tables'] ) ? map_deep( wp_unslash( (array) $_POST['tables'] ), 'sanitize_text_field' ) : array();

$tables = array_map('sanitize_text_field', $tables);
if (empty($tables)) {
wp_send_json_error(__('No tables specified', 'ccsp-mailer'));
}

global $wpdb;
$database = new CCSP_Mailer_Database();

$allowed_tables = array(
'ccspmailer_subscribers',
'ccspmailer_lists',
'ccspmailer_subscriber_lists',
'ccspmailer_campaigns',
'ccspmailer_email_queue',
'ccspmailer_templates',
'ccspmailer_analytics',
'ccspmailer_automations',
'ccspmailer_automation_queue',
'ccspmailer_activity_log',
'ccspmailer_automation_steps'
);

$results = array();

foreach ($tables as $t) {
if (!in_array($t, $allowed_tables, true)) {
$results[$t] = array('status' => 'error', 'message' => __('Not allowed', 'ccsp-mailer'));
continue;
}

$full_table = $wpdb->prefix . $t;
$ok = false;
$message = '';

if ($operation === 'analyze') {

try {
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$res = $wpdb->get_results("ANALYZE TABLE `{$full_table}`", ARRAY_A);
$ok = ($res !== null);
$message = $ok ? __('Analyzed', 'ccsp-mailer') : __('Analyze failed', 'ccsp-mailer');
} catch (Exception $e) {
$ok = false;
$message = $e->getMessage();
}
} elseif ($operation === 'optimize') {
try {
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$res = $wpdb->get_results("OPTIMIZE TABLE `{$full_table}`", ARRAY_A);
$ok = ($res !== null);
$message = $ok ? __('Optimized', 'ccsp-mailer') : __('Optimize failed', 'ccsp-mailer');
} catch (Exception $e) {
$ok = false;
$message = $e->getMessage();
}
} else {

$ok = true;
$message = __('Refreshed info', 'ccsp-mailer');
}

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$new_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$full_table}`" );

if (method_exists($database, 'get_table_size_bytes')) {
$bytes = (int) $database->get_table_size_bytes($t);
} else {
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$bytes = (int) $wpdb->get_var($wpdb->prepare(
"SELECT COALESCE(DATA_LENGTH + INDEX_LENGTH, 0) FROM information_schema.tables WHERE table_schema = %s AND table_name = %s",
DB_NAME,
$full_table
));
}

if (method_exists($database, 'format_bytes')) {
$new_size = $database->format_bytes($bytes);
} else {
$new_size = function_exists('size_format') ? size_format($bytes, 2) : ($bytes . ' B');
}

$results[$t] = array(
'status' => $ok ? 'ok' : 'error',
'message' => $message,
'new_count' => $new_count,
'new_size' => $new_size
);
}

wp_send_json_success($results);
}

private function detect_device($user_agent) {
$ua = strtolower(trim($user_agent ?? ''));

if ($ua === '') {
return 'Other';
}

if (preg_match('/ipad|tablet|kindle|silk|playbook|nexus\s*(7|9|10)|sm-t\d+/i', $ua)) {
return 'Tablet';
}

if (preg_match('/mobile|iphone|ipod|android(?!.*tablet)|blackberry|opera mini|iemobile|windows phone|palm/i', $ua)) {
return 'Mobile';
}

if (preg_match('/windows|macintosh|linux|cros|x11|ubuntu|fedora|bsd|smart[- ]?tv|bravia|appletv|googletv|playstation|xbox|nintendo/i', $ua)) {
return 'Desktop';
}

return 'Other';
}

private function get_activity_logs_ajax() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}
// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in parent AJAX handler.
$days = intval($_POST['days'] ?? 7);
// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in parent AJAX handler.
$limit = intval($_POST['limit'] ?? 10);

$database = new CCSP_Mailer_Database();
$rows = $database->get_activity_logs($days, $limit);

if ($rows === null) {
wp_send_json_error(__('Failed to fetch logs', 'ccsp-mailer'));
}

global $wpdb;
$all_list_ids = array();
$all_campaign_ids = array();
$prepared = array();

foreach ($rows as $r) {
$meta = array();
$raw = $r->metadata ?? '';

if (!empty($raw)) {

$decoded = json_decode($raw, true);
if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
$meta = $decoded;
} else {

parse_str($raw, $parsed);
if (is_array($parsed) && !empty($parsed)) {
$meta = $parsed;
} else {

$un = @unserialize($raw);
if ($un !== false && is_array($un)) {
$meta = $un;
} else {

$meta = array('raw' => $raw);
}
}
}
}

$r->__meta_parsed = $meta;

if (!empty($meta['list_id'])) {
$all_list_ids[] = intval($meta['list_id']);
}
if (!empty($meta['list_ids']) && is_array($meta['list_ids'])) {
foreach ($meta['list_ids'] as $lid) {
if (is_numeric($lid)) $all_list_ids[] = intval($lid);
}
}
if (!empty($meta['lists']) && is_array($meta['lists'])) {
foreach ($meta['lists'] as $l) {
if (is_array($l) && isset($l['id']) && is_numeric($l['id'])) {
$all_list_ids[] = intval($l['id']);
} elseif (is_numeric($l)) {
$all_list_ids[] = intval($l);
}
}
}

if (!empty($r->campaign_id)) {
$all_campaign_ids[] = intval($r->campaign_id);
} elseif (!empty($meta['campaign_id']) && is_numeric($meta['campaign_id'])) {
$all_campaign_ids[] = intval($meta['campaign_id']);
}
}

$all_list_ids = array_values(array_filter(array_unique($all_list_ids)));
$all_campaign_ids = array_values(array_filter(array_unique($all_campaign_ids)));

$list_map = array();
if (!empty($all_list_ids)) {
$placeholders = implode(',', array_fill(0, count($all_list_ids), '%d'));
$sql = "SELECT id, name FROM {$wpdb->prefix}ccspmailer_lists WHERE id IN ($placeholders)";
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$list_rows = $wpdb->get_results($wpdb->prepare($sql, ...$all_list_ids));
if ($list_rows) {
foreach ($list_rows as $lr) {
$list_map[intval($lr->id)] = $lr->name;
}
}
}

$campaign_map = array();
if (!empty($all_campaign_ids)) {
$placeholders = implode(',', array_fill(0, count($all_campaign_ids), '%d'));
$sql = "SELECT id, name FROM {$wpdb->prefix}ccspmailer_campaigns WHERE id IN ($placeholders)";
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$campaign_rows = $wpdb->get_results($wpdb->prepare($sql, ...$all_campaign_ids));
if ($campaign_rows) {
foreach ($campaign_rows as $cr) {
$campaign_map[intval($cr->id)] = $cr->name;
}
}
}

foreach ($rows as $r) {
$meta = $r->__meta_parsed ?? array();

$resolved_lists = array();
$seen_lids = array();

$add_list_by_id = function($lid) use (&$resolved_lists, &$seen_lids, $list_map) {
$lid = intval($lid);
if ($lid <= 0) return;
if (in_array($lid, $seen_lids, true)) return;
$seen_lids[] = $lid;
$name = isset($list_map[$lid]) ? $list_map[$lid] : '';
$resolved_lists[] = array('id' => $lid, 'name' => $name);
};

if (!empty($meta['list_id'])) {
$add_list_by_id($meta['list_id']);
}
if (!empty($meta['list_ids']) && is_array($meta['list_ids'])) {
foreach ($meta['list_ids'] as $lid) {
if (is_numeric($lid)) $add_list_by_id($lid);
}
}
if (!empty($meta['lists']) && is_array($meta['lists'])) {
foreach ($meta['lists'] as $l) {
if (is_array($l) && isset($l['id']) && is_numeric($l['id'])) {
$add_list_by_id($l['id']);
} elseif (is_numeric($l)) {
$add_list_by_id($l);
}
}
}

$campaign_id = 0;
$campaign_name = '';

if (!empty($r->campaign_id) && is_numeric($r->campaign_id)) {
$campaign_id = intval($r->campaign_id);

if (!empty($r->campaign_name)) {
$campaign_name = $r->campaign_name;
} elseif (isset($campaign_map[$campaign_id])) {
$campaign_name = $campaign_map[$campaign_id];
}
} elseif (!empty($meta['campaign_id']) && is_numeric($meta['campaign_id'])) {
$campaign_id = intval($meta['campaign_id']);
if (isset($campaign_map[$campaign_id])) {
$campaign_name = $campaign_map[$campaign_id];
} else {

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
$campaign_name = $wpdb->get_var($wpdb->prepare("SELECT name FROM {$wpdb->prefix}ccspmailer_campaigns WHERE id = %d", $campaign_id)) ?: '';
}
}

$subscriber = array(
'id' => intval($r->subscriber_id),
'email' => $r->subscriber_email ?? '',
'first_name' => $r->first_name ?? '',
'last_name' => $r->last_name ?? ''
);

$campaign = array(
'id' => intval($campaign_id),
'name' => $campaign_name ?? ''
);

$prepared[] = array(
'id' => intval($r->id),
'created_at' => $r->created_at,
'action' => $r->action,
'description' => $r->description,

'metadata' => $meta,
'resolved_lists' => $resolved_lists,
'subscriber' => $subscriber,
'campaign' => $campaign,
'ip_address' => $r->ip_address ?? ''
);
}

wp_send_json_success($prepared);
}

private function format_site_datetime($ts) {
if (empty($ts)) return '';
$tz = function_exists('wp_timezone') ? wp_timezone() : new DateTimeZone(get_option('timezone_string') ?: 'UTC');
try {
$dt = new DateTime('@' . intval($ts));
$dt->setTimezone($tz);
$fmt = get_option('date_format') . ' H:i:s';
$abbr = $dt->format('T');
$offset = $dt->format('P');
return $dt->format($fmt) . ($abbr ? ' ' . $abbr : '') . ' (' . $offset . ')';
} catch (Exception $e) {
return gmdate(get_option('date_format') . ' H:i:s', intval($ts));
}
}

private function get_cron_info() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

$known = array(
'ccspmailer_process_queue' => array('label' => __('Process Email Queue', 'ccsp-mailer')),
'ccspmailer_cleanup_logs' => array('label' => __('Cleanup Logs', 'ccsp-mailer')),
'ccspmailer_process_automation_queue' => array('label' => __('Process Automation Queue', 'ccsp-mailer')),

'ccsp_process_email_provider_webhooks' => array('label' => __('Process Email Provider Webhooks', 'ccsp-mailer'))
);

$cron_array = _get_cron_array();
$result = array();

foreach ($known as $hook => $meta) {
$next = wp_next_scheduled($hook);
$recurrence = '';
if (!empty($cron_array) && is_array($cron_array)) {
foreach ($cron_array as $ts => $tasks) {
if (!empty($tasks[$hook]) && is_array($tasks[$hook])) {
foreach ($tasks[$hook] as $task) {
if (!empty($task['schedule'])) {
$recurrence = $task['schedule'];
break 2;
} elseif (!empty($task['interval'])) {
$recurrence = $task['interval'];
break 2;
}
}
}
}
}
$last_run = get_option('ccspmailer_cron_last_run_' . $hook, 0);

$result[$hook] = array(
'label' => $meta['label'],
'scheduled' => (bool)$next,
'next_run' => $next ? $this->format_site_datetime($next) : __('Not scheduled', 'ccsp-mailer'),
'next_ts' => $next ? (int)$next : 0,
'recurrence' => $recurrence ?: get_option('ccspmailer_cron_recurrence_' . $hook, ''),
'last_run' => $last_run ? $this->format_site_datetime($last_run) : '',
);
}

wp_send_json_success($result);
}

private function run_crons() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in parent AJAX handler.
$crons = isset( $_POST['crons'] ) ? map_deep( wp_unslash( (array) $_POST['crons'] ), 'sanitize_text_field' ) : array();

$crons = array_map('sanitize_text_field', $crons);
if (empty($crons)) {
wp_send_json_error(__('No cron hooks specified', 'ccsp-mailer'));
}

$executed = array();
$errors = array();

foreach ($crons as $hook) {
if (! $hook ) continue;
try {
do_action('ccsp_mailer_before_force_run_cron', $hook);

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Triggering dynamic scheduled cron hook.
do_action($hook);

update_option('ccspmailer_cron_last_run_' . $hook, time());

do_action('ccsp_mailer_after_force_run_cron', $hook);

$executed[] = $hook;
} catch (Throwable $t) {
$errors[] = sprintf('%s: %s', $hook, $t->getMessage());
} catch (Exception $e) {
$errors[] = sprintf('%s: %s', $hook, $e->getMessage());
}
}

$executed_count = count($executed);
$msg = sprintf(
/* translators: %d: Number of cron hooks executed */
_n(
'%d cron hook executed',
'%d cron hooks executed',
$executed_count,
'ccsp-mailer'
),
$executed_count
);

if (!empty($errors)) {
wp_send_json_error(array('message' => $msg, 'errors' => $errors));
} else {
wp_send_json_success(array('message' => $msg, 'executed' => $executed));
}
}

private function update_cron_schedule() {
if (!current_user_can('manage_options')) {
wp_send_json_error(__('Unauthorized', 'ccsp-mailer'));
}

// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in parent AJAX handler.
$hook = isset( $_POST['hook'] ) ? sanitize_text_field( wp_unslash( $_POST['hook'] ) ) : '';
// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in parent AJAX handler.
$schedule = isset( $_POST['schedule'] ) ? sanitize_text_field( wp_unslash( $_POST['schedule'] ) ) : '';

if (!$hook) {
wp_send_json_error(__('Invalid hook', 'ccsp-mailer'));
}

wp_clear_scheduled_hook($hook);

if (empty($schedule)) {
update_option('ccspmailer_cron_recurrence_' . $hook, '');
$last_run = get_option('ccspmailer_cron_last_run_' . $hook, 0);
wp_send_json_success(array(
'scheduled' => false,
'next_run' => __('Not scheduled', 'ccsp-mailer'),
'last_run' => $last_run ? $this->format_site_datetime($last_run) : ''
));
}

$allowed = array(
'every_minute', 'every_2_minutes', 'every_5_minutes', 'every_30_minutes',
'hourly', 'every_2_hours', 'every_5_hours', 'every_12_hours',
'daily', 'every_2_days', 'every_5_days', 'weekly', 'monthly'
);
if (!in_array($schedule, $allowed, true)) {
wp_send_json_error(__('Invalid schedule selected', 'ccsp-mailer'));
}

$ts = time() + 5;
wp_schedule_event($ts, $schedule, $hook);

update_option('ccspmailer_cron_recurrence_' . $hook, $schedule);

$next = wp_next_scheduled($hook);
$last_run = get_option('ccspmailer_cron_last_run_' . $hook, 0);

wp_send_json_success(array(
'scheduled' => (bool)$next,
'next_run' => $next ? $this->format_site_datetime($next) : __('Not scheduled', 'ccsp-mailer'),
'last_run' => $last_run ? $this->format_site_datetime($last_run) : ''
));
}

private function validate_email_content_or_error($raw_content) {
$raw_content = is_string($raw_content) ? wp_unslash($raw_content) : '';

if ('' === trim($raw_content)) {
return '';
}

$result = CCSPMailer_Email_Content_Validator::validate(
$raw_content,
array(
'mode' => 'normal',
'sanitize' => true,
)
);

if (empty($result['valid']) || empty($result['sanitized'])) {
wp_send_json_error(
array(
'message' => __('Email content contains unsupported markup or styling. Please fix the reported issues.', 'ccsp-mailer'),
'issues' => isset($result['issues']) ? $result['issues'] : array(),
)
);
}

return $result['content'];
}

private function get_request_ip_address() {
if (!isset($_SERVER['REMOTE_ADDR']) || !is_string($_SERVER['REMOTE_ADDR'])) {
return '';
}

$raw_ip = wp_unslash($_SERVER['REMOTE_ADDR']);
$valid_ip = filter_var($raw_ip, FILTER_VALIDATE_IP);

return $valid_ip !== false ? $valid_ip : '';
}

private function get_request_user_agent() {
if ( ! isset( $_SERVER['HTTP_USER_AGENT'] ) || ! is_string( $_SERVER['HTTP_USER_AGENT'] ) ) {
return '';
}

$user_agent = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );

if ( '' === $user_agent ) {
return '';
}

return function_exists( 'mb_substr' )
? mb_substr( $user_agent, 0, 255, 'UTF-8' )
: substr( $user_agent, 0, 255 );
}

private function decode_json_array_input($raw, $max_bytes = 65536, $from_request = true) {
if (is_array($raw)) {
return $raw;
}

if (!is_string($raw)) {
return null;
}

if ($from_request) {
$raw = wp_unslash($raw);
}

if (strlen($raw) > $max_bytes) {
return null;
}

// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON is decoded as structured data; callers validate and sanitize accepted fields before use or storage.
$decoded = json_decode($raw, true, 32);

if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
return null;
}

return $decoded;
}

}