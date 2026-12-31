<?php

if (!defined('ABSPATH')) {
exit;
}

class CCSP_WP_Auto_Setting {

private $database;
private $wpdb;
private $logger_enabled = true;

public function __construct() {
global $wpdb;
$this->wpdb = $wpdb;
$this->database = new CCSP_Mailer_Database();

$this->setup_hooks();
}

private function setup_hooks() {

add_action('user_register', array($this, 'handle_user_registration'), 10, 1);

add_action('set_user_role', array($this, 'handle_user_role_change'), 10, 3);
add_action('add_user_role', array($this, 'handle_user_role_change'), 10, 3);
add_action('remove_user_role', array($this, 'handle_user_role_change'), 10, 3);

add_action('comment_post', array($this, 'handle_user_comment'), 10, 3);

add_action('delete_user', array($this, 'handle_user_deletion'), 10, 1);

add_action('ccspmailer_process_auto_settings', array($this, 'process_queue'));

}

public function handle_user_registration($user_id) {
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_registration() called for user_id: {$user_id}");

if (!$user_id) {
ccsp_log('[CCSP_WP_Auto_Setting] handle_user_registration() - Invalid user_id provided');
return false;
}

try {

$general_settings = $this->get_general_settings();

if (empty($general_settings['signup']['enabled'])) {
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_registration() - Signup auto-subscription is DISABLED for user_id: {$user_id}");
return false;
}

ccsp_log("[CCSP_WP_Auto_Setting] handle_user_registration() - Signup auto-subscription is ENABLED for user_id: {$user_id}");

$user = get_user_by('id', $user_id);
if (!$user) {
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_registration() - User not found for user_id: {$user_id}");
return false;
}

ccsp_log("[CCSP_WP_Auto_Setting] handle_user_registration() - User retrieved: {$user->user_email}");

$existing_subscriber = $this->database->get_subscriber_by_email($user->user_email);
if ($existing_subscriber) {
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_registration() - Subscriber already exists with email: {$user->user_email} (ID: {$existing_subscriber->id})");

return $this->update_subscriber_from_user($existing_subscriber->id, $user, 'signup');
}

ccsp_log("[CCSP_WP_Auto_Setting] handle_user_registration() - Creating new subscriber for email: {$user->user_email}");

return $this->create_subscriber_from_user($user, 'signup');

} catch (Exception $e) {
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_registration() - Exception caught: " . $e->getMessage());
return false;
}
}

public function handle_user_role_change($user_id, $role = '', $old_roles = array()) {
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_role_change() called for user_id: {$user_id}, role: {$role}");

if (!$user_id) {
ccsp_log('[CCSP_WP_Auto_Setting] handle_user_role_change() - Invalid user_id provided');
return false;
}

try {

$general_settings = $this->get_general_settings();

if (empty($general_settings['role_mapping']['enabled'])) {
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_role_change() - Role mapping is DISABLED for user_id: {$user_id}");
return false;
}

$role_maps = $general_settings['role_mapping']['maps'] ?? array();
if (empty($role_maps)) {
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_role_change() - No role maps configured");
return false;
}

ccsp_log("[CCSP_WP_Auto_Setting] handle_user_role_change() - Role mapping is ENABLED with " . count($role_maps) . " maps");

$user = get_user_by('id', $user_id);
if (!$user) {
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_role_change() - User not found for user_id: {$user_id}");
return false;
}

ccsp_log("[CCSP_WP_Auto_Setting] handle_user_role_change() - User retrieved: {$user->user_email}");

$user_roles = $user->roles ?? array();
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_role_change() - User roles: " . implode(', ', $user_roles));

$subscriber = $this->database->get_subscriber_by_email($user->user_email);
if (!$subscriber) {
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_role_change() - Subscriber not found, creating new one");
$subscriber = $this->create_subscriber_from_user($user, 'role_mapping');
if (!$subscriber) {
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_role_change() - Failed to create subscriber");
return false;
}
$subscriber_id = $subscriber;
} else {
$subscriber_id = $subscriber->id;
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_role_change() - Existing subscriber found: ID {$subscriber_id}");
}

$tags_to_add = array();

foreach ($role_maps as $map) {
$mapped_role = strtolower($map['role'] ?? '');

foreach ($user_roles as $user_role) {
if (strtolower($user_role) === $mapped_role) {

$map_tags = $map['tags'] ?? array();
if (!empty($map_tags) && is_array($map_tags)) {
$tags_to_add = array_merge($tags_to_add, $map_tags);
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_role_change() - Role '{$user_role}' matched, adding " . count($map_tags) . " tag(s)");
}
break;
}
}
}

$tags_to_add = array_unique(array_map('intval', $tags_to_add));
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_role_change() - Total unique tags to add: " . count($tags_to_add));

if (!empty($tags_to_add)) {
$tags_added = $this->add_tags_to_subscriber($subscriber_id, $tags_to_add, 'role_mapping');
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_role_change() - Tags added: {$tags_added}");
}

$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'type' => 'wp_user_action',
'action' => 'role_mapping_applied',
'description' => sprintf('Tags applied due to role change: %s', implode(', ', $user_roles)),
'severity' => 'info',
'metadata' => array(
'user_id' => $user_id,
'email' => $user->user_email,
'roles' => $user_roles,
'tags_added' => $tags_to_add,
'old_roles' => $old_roles
)
));

ccsp_log("[CCSP_WP_Auto_Setting] handle_user_role_change() - Activity logged successfully");

return true;

} catch (Exception $e) {
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_role_change() - Exception caught: " . $e->getMessage());
return false;
}
}

public function handle_user_comment($comment_id, $comment_approved, $commentdata) {
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_comment() called for comment_id: {$comment_id}");

if (!$comment_id || empty($commentdata['user_id'])) {
ccsp_log('[CCSP_WP_Auto_Setting] handle_user_comment() - Invalid comment_id or no user_id in comment data');
return false;
}

try {

$general_settings = $this->get_general_settings();

if (empty($general_settings['comment']['enabled'])) {
ccsp_log('[CCSP_WP_Auto_Setting] handle_user_comment() - Comment subscription is DISABLED');
return false;
}

ccsp_log('[CCSP_WP_Auto_Setting] handle_user_comment() - Comment subscription is ENABLED');

$user_id = intval($commentdata['user_id']);
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_comment() - Processing comment from user_id: {$user_id}");

$user = get_user_by('id', $user_id);
if (!$user) {
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_comment() - User not found for user_id: {$user_id}");
return false;
}

ccsp_log("[CCSP_WP_Auto_Setting] handle_user_comment() - User retrieved: {$user->user_email}");

$subscriber = $this->database->get_subscriber_by_email($user->user_email);
if (!$subscriber) {
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_comment() - Subscriber not found, creating new one");
$subscriber = $this->create_subscriber_from_user($user, 'comment');
if (!$subscriber) {
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_comment() - Failed to create subscriber");
return false;
}
$subscriber_id = $subscriber;
} else {
$subscriber_id = $subscriber->id;
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_comment() - Existing subscriber found: ID {$subscriber_id}");
}

$lists_to_add = $general_settings['comment']['lists'] ?? array();
$tags_to_add = $general_settings['comment']['tags'] ?? array();

ccsp_log("[CCSP_WP_Auto_Setting] handle_user_comment() - Lists to add: " . count($lists_to_add) . ", Tags to add: " . count($tags_to_add));

$lists_added = 0;
if (!empty($lists_to_add) && is_array($lists_to_add)) {
$lists_to_add = array_unique(array_map('intval', $lists_to_add));
foreach ($lists_to_add as $list_id) {
$this->database->add_subscriber_to_list($subscriber_id, $list_id);
$lists_added++;
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_comment() - Added subscriber {$subscriber_id} to list {$list_id}");
}
}

$tags_added = 0;
if (!empty($tags_to_add) && is_array($tags_to_add)) {
$tags_to_add = array_unique(array_map('intval', $tags_to_add));
$tags_added = $this->add_tags_to_subscriber($subscriber_id, $tags_to_add, 'comment');
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_comment() - Added {$tags_added} tag(s) to subscriber");
}

$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'type' => 'wp_user_action',
'action' => 'comment_posted',
'description' => sprintf('Subscriber added/updated from comment on post %d', $commentdata['comment_post_ID']),
'severity' => 'info',
'metadata' => array(
'user_id' => $user_id,
'email' => $user->user_email,
'comment_id' => $comment_id,
'post_id' => $commentdata['comment_post_ID'],
'comment_status' => $comment_approved,
'lists_added' => $lists_added,
'tags_added' => $tags_added
)
));

ccsp_log("[CCSP_WP_Auto_Setting] handle_user_comment() - Activity logged successfully");

return true;

} catch (Exception $e) {
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_comment() - Exception caught: " . $e->getMessage());

$this->database->log_activity(array(
'subscriber_id' => null,
'type' => 'wp_user_action',
'action' => 'comment_processing_exception',
'description' => sprintf('Exception occurred during comment processing: %s', $e->getMessage()),
'severity' => 'error',
'metadata' => array(
'comment_id' => $comment_id,
'user_id' => $commentdata['user_id'],
'error_message' => $e->getMessage(),
'error_code' => $e->getCode()
)
));

return false;
}
}

public function handle_user_deletion($user_id) {
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_deletion() called for user_id: {$user_id}");

if (!$user_id) {
ccsp_log('[CCSP_WP_Auto_Setting] handle_user_deletion() - Invalid user_id provided');
return false;
}

try {

$general_settings = $this->get_general_settings();

$delete_contact_enabled = !empty($general_settings['compliance']['delete_contact_on_user_delete']);

ccsp_log("[CCSP_WP_Auto_Setting] handle_user_deletion() - Delete contact on user delete setting: " . ($delete_contact_enabled ? 'ENABLED' : 'DISABLED'));

if (!$delete_contact_enabled) {
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_deletion() - Contact deletion is DISABLED, skipping deletion for user_id: {$user_id}");

$this->database->log_activity(array(
'subscriber_id' => null,
'type' => 'wp_user_action',
'action' => 'user_deletion_skipped',
'description' => sprintf('WordPress user deletion detected but contact deletion is disabled'),
'severity' => 'info',
'metadata' => array(
'user_id' => $user_id,
'reason' => 'delete_contact_on_user_delete setting is disabled'
)
));

return false;
}

$user = get_user_by('id', $user_id);
if (!$user) {
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_deletion() - User not found for user_id: {$user_id}");
return false;
}

$user_email = $user->user_email;
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_deletion() - User email retrieved: {$user_email}");

$subscriber = $this->database->get_subscriber_by_email($user_email);
if (!$subscriber) {
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_deletion() - No subscriber found for email: {$user_email}");

$this->database->log_activity(array(
'subscriber_id' => null,
'type' => 'wp_user_action',
'action' => 'user_deletion_no_subscriber_found',
'description' => sprintf('WordPress user deleted but no matching subscriber found'),
'severity' => 'warning',
'metadata' => array(
'user_id' => $user_id,
'email' => $user_email
)
));

return false;
}

$subscriber_id = $subscriber->id;
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_deletion() - Subscriber found: ID {$subscriber_id}");

$deletion_result = $this->delete_subscriber($subscriber_id);

if ($deletion_result) {
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_deletion() - Subscriber deleted successfully: ID {$subscriber_id}");

$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'type' => 'wp_user_action',
'action' => 'subscriber_deleted_on_user_deletion',
'description' => sprintf('Subscriber deleted automatically when WordPress user was deleted'),
'severity' => 'info',
'metadata' => array(
'user_id' => $user_id,
'email' => $user_email,
'subscriber_id' => $subscriber_id,
'reason' => 'WordPress user was permanently deleted'
)
));

return true;
} else {
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_deletion() - Failed to delete subscriber: ID {$subscriber_id}");

$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'type' => 'wp_user_action',
'action' => 'subscriber_deletion_failed',
'description' => sprintf('Failed to delete subscriber when WordPress user was deleted'),
'severity' => 'error',
'metadata' => array(
'user_id' => $user_id,
'email' => $user_email,
'subscriber_id' => $subscriber_id,
'error' => 'Database deletion failed'
)
));

return false;
}

} catch (Exception $e) {
ccsp_log("[CCSP_WP_Auto_Setting] handle_user_deletion() - Exception caught: " . $e->getMessage());

$this->database->log_activity(array(
'subscriber_id' => null,
'type' => 'wp_user_action',
'action' => 'user_deletion_exception',
'description' => sprintf('Exception occurred during user deletion handler'),
'severity' => 'error',
'metadata' => array(
'user_id' => $user_id,
'error_message' => $e->getMessage(),
'error_code' => $e->getCode()
)
));

return false;
}
}

private function create_subscriber_from_user($user, $source = 'manual') {
ccsp_log("[CCSP_WP_Auto_Setting] create_subscriber_from_user() called for email: {$user->user_email}, source: {$source}");

try {

$unique_id = $this->database->generate_unique_id();
ccsp_log("[CCSP_WP_Auto_Setting] create_subscriber_from_user() - Generated unique_id: {$unique_id}");

$subscriber_data = array(
'email' => $user->user_email,
'unique_id' => $unique_id,
'first_name' => $user->first_name ?: '',
'last_name' => $user->last_name ?: '',
'status' => 'active',
'contact_type' => $this->get_contact_type_from_user_roles($user->roles),
'contact_owner' => $user->ID,
'subscribed_at' => current_time('mysql'),
'confirmed_at' => current_time('mysql'),
'ip_address' => $this->get_user_ip(),
'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field($_SERVER['HTTP_USER_AGENT']) : '',
'subscribe_token' => bin2hex(random_bytes(100)),
'unsubscribe_token' => bin2hex(random_bytes(100)),
'manage_preferences_token' => bin2hex(random_bytes(100)),
'created_at' => current_time('mysql'),
'updated_at' => current_time('mysql')
);

ccsp_log("[CCSP_WP_Auto_Setting] create_subscriber_from_user() - Subscriber data prepared");

$subscriber_id = $this->database->add_subscriber($subscriber_data);

if (!$subscriber_id) {
ccsp_log("[CCSP_WP_Auto_Setting] create_subscriber_from_user() - Failed to create subscriber for email: {$user->user_email}");
return false;
}

ccsp_log("[CCSP_WP_Auto_Setting] create_subscriber_from_user() - Subscriber created with ID: {$subscriber_id}");

$general_settings = $this->get_general_settings();

if ($source === 'signup' && !empty($general_settings['signup']['lists'])) {
$lists = $general_settings['signup']['lists'];
if (is_array($lists)) {
$lists = array_unique(array_map('intval', $lists));
$lists_added = 0;
foreach ($lists as $list_id) {
if ($list_id > 0) {
$this->database->add_subscriber_to_list($subscriber_id, $list_id);
$lists_added++;
ccsp_log("[CCSP_WP_Auto_Setting] create_subscriber_from_user() - Added subscriber {$subscriber_id} to list {$list_id}");
}
}
ccsp_log("[CCSP_WP_Auto_Setting] create_subscriber_from_user() - Total lists added: {$lists_added}");
}
}

if ($source === 'signup' && !empty($general_settings['signup']['tags'])) {
$tags = $general_settings['signup']['tags'];
if (is_array($tags)) {
$tags_added = $this->add_tags_to_subscriber($subscriber_id, $tags, 'signup');
ccsp_log("[CCSP_WP_Auto_Setting] create_subscriber_from_user() - Tags added: {$tags_added}");
}
}

$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'type' => 'subscriber_action',
'action' => 'subscriber_created',
'description' => sprintf('Subscriber created automatically from %s', $source),
'severity' => 'success',
'metadata' => array(
'user_id' => $user->ID,
'source' => $source,
'email' => $user->user_email,
'first_name' => $user->first_name,
'last_name' => $user->last_name,
'contact_type' => $subscriber_data['contact_type'],
'subscriber_id' => $subscriber_id
)
));

ccsp_log("[CCSP_WP_Auto_Setting] create_subscriber_from_user() - Activity logged successfully");

return $subscriber_id;

} catch (Exception $e) {
ccsp_log("[CCSP_WP_Auto_Setting] create_subscriber_from_user() - Exception caught: " . $e->getMessage());

$this->database->log_activity(array(
'subscriber_id' => null,
'type' => 'subscriber_action',
'action' => 'subscriber_creation_exception',
'description' => sprintf('Exception occurred during subscriber creation from %s: %s', $source, $e->getMessage()),
'severity' => 'error',
'metadata' => array(
'user_id' => $user->ID,
'email' => $user->user_email,
'source' => $source,
'error_message' => $e->getMessage(),
'error_code' => $e->getCode()
)
));

return false;
}
}

private function update_subscriber_from_user($subscriber_id, $user, $source = 'manual') {
ccsp_log("[CCSP_WP_Auto_Setting] update_subscriber_from_user() called for subscriber_id: {$subscriber_id}, source: {$source}");

try {

$update_data = array(
'first_name' => $user->first_name ?: '',
'last_name' => $user->last_name ?: '',
'contact_type' => $this->get_contact_type_from_user_roles($user->roles),
'contact_owner' => $user->ID,
'updated_at' => current_time('mysql')
);

ccsp_log("[CCSP_WP_Auto_Setting] update_subscriber_from_user() - Update data prepared");

$result = $this->database->update_subscriber($subscriber_id, $update_data);

if (!$result) {
ccsp_log("[CCSP_WP_Auto_Setting] update_subscriber_from_user() - Failed to update subscriber: {$subscriber_id}");
return false;
}

ccsp_log("[CCSP_WP_Auto_Setting] update_subscriber_from_user() - Subscriber updated successfully");

$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'type' => 'subscriber_action',
'action' => 'subscriber_updated',
'description' => sprintf('Subscriber updated from %s', $source),
'severity' => 'info',
'metadata' => array(
'user_id' => $user->ID,
'email' => $user->user_email,
'source' => $source,
'subscriber_id' => $subscriber_id
)
));

ccsp_log("[CCSP_WP_Auto_Setting] update_subscriber_from_user() - Activity logged successfully");

return true;

} catch (Exception $e) {
ccsp_log("[CCSP_WP_Auto_Setting] update_subscriber_from_user() - Exception caught: " . $e->getMessage());

$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'type' => 'subscriber_action',
'action' => 'subscriber_update_exception',
'description' => sprintf('Exception occurred during subscriber update from %s: %s', $source, $e->getMessage()),
'severity' => 'error',
'metadata' => array(
'user_id' => $user->ID,
'email' => $user->user_email,
'source' => $source,
'subscriber_id' => $subscriber_id,
'error_message' => $e->getMessage(),
'error_code' => $e->getCode()
)
));
return false;
}
}

private function delete_subscriber($subscriber_id) {
ccsp_log("[CCSP_WP_Auto_Setting] delete_subscriber() called for subscriber_id: {$subscriber_id}");

try {
if (!$subscriber_id || !is_numeric($subscriber_id)) {
ccsp_log("[CCSP_WP_Auto_Setting] delete_subscriber() - Invalid subscriber_id provided");
return false;
}

$subscriber = $this->database->get_subscriber_by_id($subscriber_id);
if (!$subscriber) {
ccsp_log("[CCSP_WP_Auto_Setting] delete_subscriber() - Subscriber not found for ID: {$subscriber_id}");
return false;
}

ccsp_log("[CCSP_WP_Auto_Setting] delete_subscriber() - Subscriber found: {$subscriber->email}");

ccsp_log("[CCSP_WP_Auto_Setting] delete_subscriber() - Deleting subscriber tags");
$tags_deleted = $this->wpdb->delete(
$this->wpdb->prefix . 'ccspmailer_subscriber_tags',
array('subscriber_id' => intval($subscriber_id))
);
ccsp_log("[CCSP_WP_Auto_Setting] delete_subscriber() - Tags deleted: {$tags_deleted}");

ccsp_log("[CCSP_WP_Auto_Setting] delete_subscriber() - Deleting subscriber from lists");
$lists_deleted = $this->wpdb->delete(
$this->wpdb->prefix . 'ccspmailer_subscriber_lists',
array('subscriber_id' => intval($subscriber_id))
);
ccsp_log("[CCSP_WP_Auto_Setting] delete_subscriber() - List associations deleted: {$lists_deleted}");

ccsp_log("[CCSP_WP_Auto_Setting] delete_subscriber() - Deleting subscriber meta");
$meta_deleted = $this->wpdb->delete(
$this->wpdb->prefix . 'ccspmailer_subscriber_meta',
array('subscriber_id' => intval($subscriber_id))
);
ccsp_log("[CCSP_WP_Auto_Setting] delete_subscriber() - Meta records deleted: {$meta_deleted}");

ccsp_log("[CCSP_WP_Auto_Setting] delete_subscriber() - Deleting from email queue");
$queue_deleted = $this->wpdb->delete(
$this->wpdb->prefix . 'ccspmailer_email_queue',
array('subscriber_id' => intval($subscriber_id))
);
ccsp_log("[CCSP_WP_Auto_Setting] delete_subscriber() - Queue records deleted: {$queue_deleted}");

ccsp_log("[CCSP_WP_Auto_Setting] delete_subscriber() - Deleting subscriber record");
$subscriber_deleted = $this->wpdb->delete(
$this->wpdb->prefix . 'ccspmailer_subscribers',
array('id' => intval($subscriber_id))
);

if (!$subscriber_deleted) {
ccsp_log("[CCSP_WP_Auto_Setting] delete_subscriber() - Failed to delete subscriber record");
return false;
}

ccsp_log("[CCSP_WP_Auto_Setting] delete_subscriber() - Subscriber deleted successfully (ID: {$subscriber_id})");

return true;

} catch (Exception $e) {
ccsp_log("[CCSP_WP_Auto_Setting] delete_subscriber() - Exception caught: " . $e->getMessage());

$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'type' => 'subscriber_action',
'action' => 'subscriber_deletion_exception',
'description' => sprintf('Exception occurred during subscriber deletion: %s', $e->getMessage()),
'severity' => 'error',
'metadata' => array(
'subscriber_id' => $subscriber_id,
'error_message' => $e->getMessage(),
'error_code' => $e->getCode()
)
));

return false;
}
}

private function add_tags_to_subscriber($subscriber_id, $tag_ids = array(), $source = 'manual') {
ccsp_log("[CCSP_WP_Auto_Setting] add_tags_to_subscriber() called for subscriber_id: {$subscriber_id}, source: {$source}");

if (empty($tag_ids) || !is_array($tag_ids)) {
ccsp_log("[CCSP_WP_Auto_Setting] add_tags_to_subscriber() - No tags provided or invalid tag_ids");
return false;
}

try {
$added_count = 0;
$tag_ids = array_unique(array_map('intval', $tag_ids));
ccsp_log("[CCSP_WP_Auto_Setting] add_tags_to_subscriber() - Processing " . count($tag_ids) . " unique tag(s)");

foreach ($tag_ids as $tag_id) {
if ($tag_id <= 0) {
ccsp_log("[CCSP_WP_Auto_Setting] add_tags_to_subscriber() - Skipping invalid tag_id: {$tag_id}");
continue;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin database tables and dynamically constructed prepared SQL queries.
$existing = $this->wpdb->get_var($this->wpdb->prepare(
"SELECT id FROM {$this->wpdb->prefix}ccspmailer_subscriber_tags
WHERE subscriber_id = %d AND tag_id = %d",
$subscriber_id,
$tag_id
));

if ($existing) {
ccsp_log("[CCSP_WP_Auto_Setting] add_tags_to_subscriber() - Tag {$tag_id} already associated with subscriber {$subscriber_id}");
continue;
}
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnsupportedPlaceholder, WordPress.DB.PreparedSQLPlaceholders.UnescapedLiteral, PluginCheck.Security.DirectDB.UnescapedDBParameter

$result = $this->wpdb->insert(
$this->wpdb->prefix . 'ccspmailer_subscriber_tags',
array(
'subscriber_id' => $subscriber_id,
'tag_id' => $tag_id,
'source' => $source,
'tagged_at' => current_time('mysql')
),
array('%d', '%d', '%s', '%s')
);

if ($result) {
$added_count++;
ccsp_log("[CCSP_WP_Auto_Setting] add_tags_to_subscriber() - Tag {$tag_id} added to subscriber {$subscriber_id}");
} else {
ccsp_log("[CCSP_WP_Auto_Setting] add_tags_to_subscriber() - Failed to add tag {$tag_id} to subscriber {$subscriber_id}");
}
}

ccsp_log("[CCSP_WP_Auto_Setting] add_tags_to_subscriber() - Total tags added: {$added_count}");

return $added_count;

} catch (Exception $e) {
ccsp_log("[CCSP_WP_Auto_Setting] add_tags_to_subscriber() - Exception caught: " . $e->getMessage());

$this->database->log_activity(array(
'subscriber_id' => $subscriber_id,
'type' => 'subscriber_action',
'action' => 'add_tags_exception',
'description' => sprintf('Exception occurred while adding tags to subscriber: %s', $e->getMessage()),
'severity' => 'error',
'metadata' => array(
'subscriber_id' => $subscriber_id,
'tag_ids' => $tag_ids,
'source' => $source,
'error_message' => $e->getMessage(),
'error_code' => $e->getCode()
)
));
return false;
}
}

private function get_general_settings() {
ccsp_log('[CCSP_WP_Auto_Setting] get_general_settings() called');

try {
$settings_to_fetch = array(
'general_signup_enabled',
'general_signup_lists',
'general_signup_tags',
'general_role_mapping_enabled',
'general_role_mapping_maps',
'general_comment_sub_enabled',
'general_comment_sub_lists',
'general_comment_sub_tags',
'general_signup_double_optin',
'compliance_delete_contact_delete'
);

ccsp_log('[CCSP_WP_Auto_Setting] get_general_settings() - Fetching ' . count($settings_to_fetch) . ' settings');

$settings = $this->database->get_settings_op($settings_to_fetch);

if ($settings) {
ccsp_log('[CCSP_WP_Auto_Setting] get_general_settings() - Settings retrieved successfully');

return array(
'signup' => array(
'enabled' => !empty($settings['general_signup_enabled']),
'lists' => $settings['general_signup_lists'] ?? array(),
'tags' => $settings['general_signup_tags'] ?? array(),
'double_optin' => !empty($settings['general_signup_double_optin'])
),
'role_mapping' => array(
'enabled' => !empty($settings['general_role_mapping_enabled']),
'maps' => $settings['general_role_mapping_maps'] ?? array()
),
'comment' => array(
'enabled' => !empty($settings['general_comment_sub_enabled']),
'lists' => $settings['general_comment_sub_lists'] ?? array(),
'tags' => $settings['general_comment_sub_tags'] ?? array()
),
'compliance' => array(
'delete_contact_on_user_delete' => !empty($settings['compliance_delete_contact_delete'])
)
);
}

ccsp_log('[CCSP_WP_Auto_Setting] get_general_settings() - No settings found, returning defaults');

return array(
'signup' => array(
'enabled' => false,
'lists' => array(),
'tags' => array(),
'double_optin' => false
),
'role_mapping' => array(
'enabled' => false,
'maps' => array()
),
'comment' => array(
'enabled' => false,
'lists' => array(),
'tags' => array()
),
'compliance' => array(
'delete_contact_on_user_delete' => false
)
);

} catch (Exception $e) {
ccsp_log('[CCSP_WP_Auto_Setting] get_general_settings() - Exception caught: ' . $e->getMessage());

$this->database->log_activity(array(
'subscriber_id' => null,
'type' => 'system_error',
'action' => 'settings_retrieval_failed',
'description' => 'Failed to retrieve general settings for auto-setting handlers',
'severity' => 'error',
'metadata' => array(
'error_message' => $e->getMessage(),
'error_code' => $e->getCode()
)
));

return array(
'signup' => array('enabled' => false, 'lists' => array(), 'tags' => array(), 'double_optin' => false),
'role_mapping' => array('enabled' => false, 'maps' => array()),
'comment' => array('enabled' => false, 'lists' => array(), 'tags' => array()),
'compliance' => array('delete_contact_on_user_delete' => false)
);
}
}

private function get_contact_type_from_user_roles($roles = array()) {
ccsp_log("[CCSP_WP_Auto_Setting] get_contact_type_from_user_roles() called with roles: " . implode(', ', $roles));

if (empty($roles) || !is_array($roles)) {
ccsp_log('[CCSP_WP_Auto_Setting] get_contact_type_from_user_roles() - No roles provided, returning default');
return 'subscriber';
}

$role_to_type = array(
'administrator' => 'manager',
'editor' => 'manager',
'author' => 'manager',
'subscriber' => 'subscriber',
'customer' => 'customer',
'shop_manager' => 'manager',
'shop_accountant' => 'accountant',
'shop_worker' => 'manager'
);

$priority_roles = array('administrator', 'editor', 'shop_manager', 'customer', 'subscriber');

foreach ($priority_roles as $check_role) {
if (in_array($check_role, $roles)) {
$contact_type = $role_to_type[$check_role] ?? 'subscriber';
ccsp_log("[CCSP_WP_Auto_Setting] get_contact_type_from_user_roles() - Mapped role '{$check_role}' to contact type '{$contact_type}'");
return $contact_type;
}
}

ccsp_log('[CCSP_WP_Auto_Setting] get_contact_type_from_user_roles() - No matching role found, returning default');
return 'subscriber';
}

private function get_user_ip() {
ccsp_log('[CCSP_WP_Auto_Setting] get_user_ip() called');

if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
$ip = $_SERVER['HTTP_CLIENT_IP'];
} elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
$ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
} elseif (!empty($_SERVER['REMOTE_ADDR'])) {
$ip = $_SERVER['REMOTE_ADDR'];
} else {
$ip = '';
}

$ip = sanitize_text_field($ip);
ccsp_log("[CCSP_WP_Auto_Setting] get_user_ip() - IP address: {$ip}");

return $ip;
}

public function queue_action($action, $data = array()) {
ccsp_log("[CCSP_WP_Auto_Setting] queue_action() called for action: {$action}");

try {

$this->wpdb->insert(
$this->wpdb->prefix . 'ccspmailer_meta',
array(
'object_type' => 'auto_setting_queue',
'key' => $action,
'value' => wp_json_encode($data),
'created_at' => current_time('mysql'),
'updated_at' => current_time('mysql')
),
array('%s', '%s', '%s', '%s', '%s')
);

ccsp_log("[CCSP_WP_Auto_Setting] queue_action() - Action queued successfully");

if (!wp_next_scheduled('ccspmailer_process_auto_settings')) {
wp_schedule_single_event(time(), 'ccspmailer_process_auto_settings');
ccsp_log("[CCSP_WP_Auto_Setting] queue_action() - Scheduled processing action");
}

} catch (Exception $e) {

$this->database->log_activity(array(
'subscriber_id' => null,
'type' => 'system_error',
'action' => 'queue_action_exception',
'description' => sprintf('Exception occurred while queuing auto-setting action: %s', $e->getMessage()),
'severity' => 'error',
'metadata' => array(
'action' => $action,
'data' => $data,
'error_message' => $e->getMessage(),
'error_code' => $e->getCode()
)
));

ccsp_log("[CCSP_WP_Auto_Setting] queue_action() - Exception caught: " . $e->getMessage());
}
}

public function process_queue() {
ccsp_log('[CCSP_WP_Auto_Setting] process_queue() called');

try {
$queued_actions = $this->wpdb->get_results(
"SELECT * FROM {$this->wpdb->prefix}ccspmailer_meta
WHERE object_type = 'auto_setting_queue'
ORDER BY created_at ASC
LIMIT 100"
);

ccsp_log("[CCSP_WP_Auto_Setting] process_queue() - Processing " . count($queued_actions) . " queued action(s)");

foreach ($queued_actions as $action) {
$data = json_decode($action->value, true);
ccsp_log("[CCSP_WP_Auto_Setting] process_queue() - Processing action: {$action->key}");

switch ($action->key) {
case 'process_bulk_users':
ccsp_log("[CCSP_WP_Auto_Setting] process_queue() - Processing bulk user import");
$this->process_bulk_user_import($data);
break;

case 'update_user_roles':
ccsp_log("[CCSP_WP_Auto_Setting] process_queue() - Processing user role update");
$this->handle_user_role_change(
$data['user_id'],
$data['role'] ?? '',
$data['old_roles'] ?? array()
);
break;

default:
ccsp_log("[CCSP_WP_Auto_Setting] process_queue() - Unknown action: {$action->key}");
}

$this->wpdb->delete(
$this->wpdb->prefix . 'ccspmailer_meta',
array('id' => $action->id)
);

ccsp_log("[CCSP_WP_Auto_Setting] process_queue() - Action processed and deleted");
}

} catch (Exception $e) {

$this->database->log_activity(array(
'subscriber_id' => null,
'type' => 'system_error',
'action' => 'queue_processing_exception',
'description' => sprintf('Exception occurred while processing auto-setting queue: %s', $e->getMessage()),
'severity' => 'error',
'metadata' => array(
'error_message' => $e->getMessage(),
'error_code' => $e->getCode()
)
));

ccsp_log('[CCSP_WP_Auto_Setting] process_queue() - Exception caught: ' . $e->getMessage());
}
}

private function process_bulk_user_import($data = array()) {
ccsp_log('[CCSP_WP_Auto_Setting] process_bulk_user_import() called');

try {
$user_ids = $data['user_ids'] ?? array();
$source = $data['source'] ?? 'bulk_import';

ccsp_log("[CCSP_WP_Auto_Setting] process_bulk_user_import() - Processing " . count($user_ids) . " user(s)");

$processed = 0;
foreach ($user_ids as $user_id) {
$user = get_user_by('id', $user_id);
if ($user) {
$result = $this->create_subscriber_from_user($user, $source);
if ($result) {
$processed++;
}
}
}

ccsp_log("[CCSP_WP_Auto_Setting] process_bulk_user_import() - Processed {$processed} user(s) successfully");

} catch (Exception $e) {

$this->database->log_activity(array(
'subscriber_id' => null,
'type' => 'system_error',
'action' => 'bulk_import_exception',
'description' => sprintf('Exception occurred during bulk user import: %s', $e->getMessage()),
'severity' => 'error',
'metadata' => array(
'data' => $data,
'error_message' => $e->getMessage(),
'error_code' => $e->getCode()
)
));

ccsp_log('[CCSP_WP_Auto_Setting] process_bulk_user_import() - Exception caught: ' . $e->getMessage());
}
}

public function sync_user_to_subscriber($user_id, $source = 'manual_sync') {
ccsp_log("[CCSP_WP_Auto_Setting] sync_user_to_subscriber() called for user_id: {$user_id}");

try {
$user = get_user_by('id', $user_id);
if (!$user) {
ccsp_log("[CCSP_WP_Auto_Setting] sync_user_to_subscriber() - User not found for user_id: {$user_id}");
return false;
}

$subscriber = $this->database->get_subscriber_by_email($user->user_email);

if ($subscriber) {
ccsp_log("[CCSP_WP_Auto_Setting] sync_user_to_subscriber() - Updating existing subscriber");
return $this->update_subscriber_from_user($subscriber->id, $user, $source);
} else {
ccsp_log("[CCSP_WP_Auto_Setting] sync_user_to_subscriber() - Creating new subscriber");
return $this->create_subscriber_from_user($user, $source);
}

} catch (Exception $e) {
ccsp_log('[CCSP_WP_Auto_Setting] sync_user_to_subscriber() - Exception caught: ' . $e->getMessage());

$this->database->log_activity(array(
'subscriber_id' => null,
'type' => 'system_error',
'action' => 'sync_user_exception',
'description' => sprintf('Exception occurred while syncing user to subscriber: %s', $e->getMessage()),
'severity' => 'error',
'metadata' => array(
'user_id' => $user_id,
'source' => $source,
'error_message' => $e->getMessage(),
'error_code' => $e->getCode()
)
));

return false;
}
}

public function sync_all_users($args = array()) {
ccsp_log('[CCSP_WP_Auto_Setting] sync_all_users() called');

try {
$defaults = array(
'role' => '',
'limit' => 100,
'batch' => 1
);

$args = wp_parse_args($args, $defaults);

ccsp_log("[CCSP_WP_Auto_Setting] sync_all_users() - Batch {$args['batch']} with limit {$args['limit']}");

$user_query_args = array(
'role' => $args['role'],
'number' => $args['limit'],
'offset' => ($args['batch'] - 1) * $args['limit']
);

$user_query = new WP_User_Query($user_query_args);
$users = $user_query->get_results();

if (empty($users)) {
ccsp_log('[CCSP_WP_Auto_Setting] sync_all_users() - No users found');
return 0;
}

ccsp_log("[CCSP_WP_Auto_Setting] sync_all_users() - Found " . count($users) . " user(s)");

$synced_count = 0;
foreach ($users as $user) {
if ($this->sync_user_to_subscriber($user->ID, 'bulk_sync')) {
$synced_count++;
}
}

ccsp_log("[CCSP_WP_Auto_Setting] sync_all_users() - Synced {$synced_count} user(s)");

return $synced_count;

} catch (Exception $e) {
ccsp_log('[CCSP_WP_Auto_Setting] sync_all_users() - Exception caught: ' . $e->getMessage());

$this->database->log_activity(array(
'subscriber_id' => null,
'type' => 'system_error',
'action' => 'bulk_sync_exception',
'description' => sprintf('Exception occurred during bulk user sync: %s', $e->getMessage()),
'severity' => 'error',
'metadata' => array(
'args' => $args,
'error_message' => $e->getMessage(),
'error_code' => $e->getCode()
)
));

return 0;
}
}

public function verify_configuration() {
ccsp_log('[CCSP_WP_Auto_Setting] verify_configuration() called');

try {
$general_settings = $this->get_general_settings();

$config_status = array(
'signup_enabled' => !empty($general_settings['signup']['enabled']),
'signup_lists_count' => count($general_settings['signup']['lists'] ?? array()),
'signup_tags_count' => count($general_settings['signup']['tags'] ?? array()),
'role_mapping_enabled' => !empty($general_settings['role_mapping']['enabled']),
'role_mappings_count' => count($general_settings['role_mapping']['maps'] ?? array()),
'comment_enabled' => !empty($general_settings['comment']['enabled']),
'comment_lists_count' => count($general_settings['comment']['lists'] ?? array()),
'comment_tags_count' => count($general_settings['comment']['tags'] ?? array()),
'user_deletion_enabled' => !empty($general_settings['compliance']['delete_contact_on_user_delete']),
'is_configured' => (
!empty($general_settings['signup']['enabled']) ||
!empty($general_settings['role_mapping']['enabled']) ||
!empty($general_settings['comment']['enabled']) ||
!empty($general_settings['compliance']['delete_contact_on_user_delete'])
)
);

ccsp_log('[CCSP_WP_Auto_Setting] verify_configuration() - Configuration status: ' . wp_json_encode($config_status));

return $config_status;

} catch (Exception $e) {
ccsp_log('[CCSP_WP_Auto_Setting] verify_configuration() - Exception caught: ' . $e->getMessage());

return array(
'signup_enabled' => false,
'role_mapping_enabled' => false,
'comment_enabled' => false,
'user_deletion_enabled' => false,
'is_configured' => false,
'error' => $e->getMessage()
);
}
}
}

function ccspmailer_init_auto_settings() {

new CCSP_WP_Auto_Setting();
}

add_action('plugins_loaded', 'ccspmailer_init_auto_settings', 20);