<?php
/**
 * Uninstall script for CCSP Mailer
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Delete database tables
global $wpdb;

// $tables = array(
//     $wpdb->prefix . 'ccspmailer_subscribers',
//     $wpdb->prefix . 'ccspmailer_lists',
//     $wpdb->prefix . 'ccspmailer_subscriber_lists',
//     $wpdb->prefix . 'ccspmailer_campaigns',
//     $wpdb->prefix . 'ccspmailer_email_queue',
//     $wpdb->prefix . 'ccspmailer_templates',
//     $wpdb->prefix . 'ccspmailer_analytics',
//     $wpdb->prefix . 'ccspmailer_automations',
//     $wpdb->prefix . 'ccspmailer_activity_log'
// );

// foreach ($tables as $table) {
//     $wpdb->query("DROP TABLE IF EXISTS {$table}");
// }

// do not delete the table on uninstall or deltig plugin as it will be used in free to pro migration
// and must delete the ccsp_mailer_db_version  so any missing table gets created from free to pro migration


// Delete options
$options = array(
    'ccspmailer_version',
    'ccsp_mailer_db_version', //
    'ccspmailer_company_name',
    'ccspmailer_from_name',
    'ccspmailer_from_email',
    'ccspmailer_reply_to',
    'ccspmailer_timezone',
    'ccspmailer_email_provider',
    'ccspmailer_api_key',
    'ccspmailer_rate_limit',
    'ccspmailer_batch_size',
    'ccspmailer_bounce_handling',
    'ccspmailer_double_optin',
    'ccspmailer_gdpr_compliance',
    'ccspmailer_unsubscribe_link',
    'ccspmailer_company_address',
    'ccspmailer_privacy_policy_url'
);

foreach ($options as $option) {
    delete_option($option);
}

// Clear scheduled events
wp_clear_scheduled_hook('ccspmailer_process_queue');
wp_clear_scheduled_hook('ccspmailer_cleanup_logs');

// Delete uploaded files (if any)
$upload_dir = wp_upload_dir();
$plugin_upload_dir = $upload_dir['basedir'] . '/ccsp-mailer/';

// if (is_dir($plugin_upload_dir)) {
//     $files = glob($plugin_upload_dir . '*');
//     foreach ($files as $file) {
//         if (is_file($file)) {
//             unlink($file);
//         }
//     }
//     rmdir($plugin_upload_dir);
// }


if ( is_dir( $plugin_upload_dir ) ) {
    global $wp_filesystem;

    if ( empty( $wp_filesystem ) ) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        WP_Filesystem();
    }

    if ( $wp_filesystem ) {
        $wp_filesystem->delete( $plugin_upload_dir, true );
    }
}
