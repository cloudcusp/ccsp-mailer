<?php
if (!defined('ABSPATH')) {
exit;
}

$data = isset($GLOBALS['ccspmailer_unsubscribe_data']) && is_array($GLOBALS['ccspmailer_unsubscribe_data'])
? $GLOBALS['ccspmailer_unsubscribe_data']
: array(
'masked_email' => '',
'uid' => '',
'token' => '',
'already_unsubscribed' => false,
'pref_nonce' => '',
'manage_preferences_link' => home_url('/'),
'privacy_policy_link' => home_url('/privacy-policy'),
'contact_support_link' => home_url('/contact-support'),
'selected_action' => 'pause',
'pause_duration' => 1,
'reduce_frequency' => 'weekly',
'reason' => '',
'other_reason' => '',
'feedback' => '',
);

$masked_email = $data['masked_email'];
$uid = $data['uid'];
$token = $data['token'];
$already_unsubscribed = !empty($data['already_unsubscribed']);
$pref_nonce = !empty($data['pref_nonce']) ? $data['pref_nonce'] : wp_create_nonce('ccspmailer_unsub_action');
$resub_nonce = wp_create_nonce('ccspmailer_resub_action');

$ccspmailer_icons = array(
'check' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>',
'arrow-right' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>',
'spinner' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="2" x2="12" y2="6"></line><line x1="12" y1="18" x2="12" y2="22"></line><line x1="4.93" y1="4.93" x2="7.76" y2="7.76"></line><line x1="16.24" y1="16.24" x2="19.07" y2="19.07"></line><line x1="2" y1="12" x2="6" y2="12"></line><line x1="18" y1="12" x2="22" y2="12"></line><line x1="4.93" y1="19.07" x2="7.76" y2="16.24"></line><line x1="16.24" y1="7.76" x2="19.07" y2="4.93"></line></svg>',
'times' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>',

'emoji-sad' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M16 16s-1.5-2-4-2-4 2-4 2"></path><line x1="9" y1="9" x2="9.01" y2="9"></line><line x1="15" y1="9" x2="15.01" y2="9"></line></svg>',
'check-circle' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>',
'exclamation-circle'=> '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>',
'info-circle' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>',
'clock' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>',

'sun' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>',
'moon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>',

'cursor-click' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="6" x2="20" y2="6"></line><circle cx="9" cy="6" r="2"></circle><line x1="4" y1="12" x2="20" y2="12"></line><circle cx="15" cy="12" r="2"></circle><line x1="4" y1="18" x2="20" y2="18"></line><circle cx="7" cy="18" r="2"></circle></svg>',

'clipboard-list' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path><rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect><path d="M12 11h4"></path><path d="M12 16h4"></path><path d="M8 11h.01"></path><path d="M8 16h.01"></path></svg>',
'chat-alt' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>',
'lock-closed' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>',

'pause' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="4" width="4" height="16"></rect><rect x="14" y="4" width="4" height="16"></rect></svg>',
'adjustments' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="21" x2="4" y2="14"></line><line x1="4" y1="10" x2="4" y2="3"></line><line x1="12" y1="21" x2="12" y2="12"></line><line x1="12" y1="8" x2="12" y2="3"></line><line x1="20" y1="21" x2="20" y2="16"></line><line x1="20" y1="12" x2="20" y2="3"></line><line x1="1" y1="14" x2="7" y2="14"></line><line x1="9" y1="8" x2="15" y2="8"></line><line x1="17" y1="16" x2="23" y2="16"></line></svg>',
'tag' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>',
'sign-out' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>',

'heart' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>',
'ban' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line></svg>',
'shield-check' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><polyline points="9 12 11 14 15 10"></polyline></svg>',
'home' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>',
'check-shield' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><polyline points="9 12 11 14 15 10"></polyline></svg>',
'help-circle' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>'
);
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.Security.EscapeOutput.UnsafePrintingFunction -- Escaping handled internally or static template output.

get_header();

wp_localize_script(
'ccspmailer-unsubscribe_page_detailed',
'ccspmailerUnsubscribeDetailed',
array(
'ajaxUrl' => admin_url('admin-ajax.php'),
'icons' => array(
'check-circle' => $ccspmailer_icons['check-circle'] ?? '',
'exclamation-circle' => $ccspmailer_icons['exclamation-circle'] ?? '',
),
)
);

?>

<?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- Standalone unsubscribe template rendered outside wp_head(). ?>

<div class="ccspmailer-unsub-page" data-ccspmailer-theme="auto">

<!-- Toast Notification -->
<div id="ccspmailer-toast" role="status" aria-live="polite">
<span class="ccspmailer-toast-icon"><?php echo $ccspmailer_icons['check-circle'] ?? ''; ?></span>
<span class="ccspmailer-toast-msg"></span>
</div>

<div class="ccspmailer-unsub-container">

<!-- ===== HEADER ===== -->
<div class="ccspmailer-unsub-header">
<div class="ccspmailer-unsub-header-info">
<div class="ccspmailer-unsub-header-icon">
<?php echo $ccspmailer_icons['emoji-sad'] ?? ''; ?>
</div>
<div class="ccspmailer-unsub-header-text">
<h1><?php esc_html_e("We're Sorry to See You Go", 'ccsp-mailer'); ?></h1>
<p><?php esc_html_e('You are unsubscribing the email address', 'ccsp-mailer'); ?></p>
<div class="ccspmailer-unsub-email-row">
<strong><?php echo esc_html($masked_email); ?></strong>
<span class="ccspmailer-unsub-verified-badge">
<?php echo $ccspmailer_icons['check-circle'] ?? ''; ?> <?php esc_html_e('Verified', 'ccsp-mailer'); ?>
</span>
</div>
</div>
</div>
<button type="button" class="ccspmailer-unsub-theme-toggle" id="ccspmailer-theme-toggle" aria-label="Toggle theme">
<span class="theme-icon-light"><?php echo $ccspmailer_icons['sun'] ?? ''; ?></span>
<span class="theme-icon-dark" style="display:none;"><?php echo $ccspmailer_icons['moon'] ?? ''; ?></span>
</button>
</div>

<!-- ===== TWO-COLUMN LAYOUT ===== -->
<div class="ccspmailer-unsub-layout <?php echo $already_unsubscribed ? 'no-sidebar' : ''; ?>">

<!-- ===== MAIN COLUMN ===== -->
<div class="ccspmailer-unsub-main">

<?php if ($already_unsubscribed): ?>
<!-- Graceful Already Unsubscribed State -->
<div class="ccspmailer-unsub-section ccspmailer-unsub-already" id="ccspmailer-already-unsubscribed">
<div class="ccspmailer-unsub-already-icon" id="ccspmailer-already-icon-default">
<?php echo $ccspmailer_icons['check-circle'] ?? ''; ?>
</div>
<h2 id="ccspmailer-already-title"><?php esc_html_e('You Are Already Unsubscribed', 'ccsp-mailer'); ?></h2>
<p id="ccspmailer-already-desc"><?php esc_html_e("You won't receive any non-essential emails from us. If you change your mind, you can manage your preferences or resubscribe at any time.", 'ccsp-mailer'); ?></p>

<!-- Security Hidden Fields for Resubscribe -->
<input type="hidden" id="ccspmailer-resub-uid" value="<?php echo esc_attr($uid); ?>">
<input type="hidden" id="ccspmailer-resub-token" value="<?php echo esc_attr($token); ?>">
<input type="hidden" id="ccspmailer-resub-nonce" value="<?php echo esc_attr($resub_nonce); ?>">
<input type="text" id="ccspmailer-resub-hp" class="ccspmailer-hp" name="ccspmailer_resub_hp_website" tabindex="-1" autocomplete="off" aria-hidden="true">
<input type="hidden" id="ccspmailer-resub-loaded-at" value="<?php echo esc_attr(time()); ?>">

<div class="ccspmailer-unsub-already-actions" id="ccspmailer-already-actions">
<a href="<?php echo esc_url(home_url()); ?>" class="ccspmailer-unsub-btn ccspmailer-unsub-btn-secondary">
<?php echo $ccspmailer_icons['home'] ?? ''; ?>
<span><?php esc_html_e('Return to Website', 'ccsp-mailer'); ?></span>
</a>
<button type="button" class="ccspmailer-unsub-btn ccspmailer-unsub-btn-danger" id="ccspmailer-resubscribe-btn">
<span class="ccspmailer-unsub-btn-spinner"><?php echo $ccspmailer_icons['spinner'] ?? ''; ?></span>
<?php echo $ccspmailer_icons['check-circle'] ?? ''; ?>
<span class="ccspmailer-unsub-btn-label"><?php esc_html_e('Resubscribe', 'ccsp-mailer'); ?></span>
</button>
</div>

<!-- Resubscribe Success State (hidden by default) -->
<div class="ccspmailer-unsub-resub-success" id="ccspmailer-resub-success" style="display:none;">
<div class="ccspmailer-unsub-resub-success-icon">
<?php echo $ccspmailer_icons['check-circle'] ?? ''; ?>
</div>
<h3><?php esc_html_e('You Are Now Subscribed!', 'ccsp-mailer'); ?></h3>
<p><?php esc_html_e('You will now receive emails from us again. You can manage your preferences at any time.', 'ccsp-mailer'); ?></p>
<div style="display: flex; gap: 0.75rem; justify-content: center; flex-wrap: wrap;">
<a href="<?php echo esc_url($data['manage_preferences_link']); ?>" class="ccspmailer-unsub-btn ccspmailer-unsub-btn-danger">
<?php echo $ccspmailer_icons['adjustments'] ?? ''; ?>
<span><?php esc_html_e('Manage Preferences', 'ccsp-mailer'); ?></span>
</a>
<a href="<?php echo esc_url(home_url()); ?>" class="ccspmailer-unsub-btn ccspmailer-unsub-btn-secondary">
<?php echo $ccspmailer_icons['home'] ?? ''; ?>
<span><?php esc_html_e('Return to Website', 'ccsp-mailer'); ?></span>
</a>
</div>
</div>
</div>
<?php else: ?>

<form id="ccspmailer-unsub-form" novalidate>

<!-- Security Hidden Fields -->
<input type="hidden" name="ccspmailer_uid" value="<?php echo esc_attr($uid); ?>">
<input type="hidden" name="ccspmailer_token" value="<?php echo esc_attr($token); ?>">
<input type="hidden" name="ccspmailer_nonce" value="<?php echo esc_attr($pref_nonce); ?>">
<input type="text" name="ccspmailer_hp_website" class="ccspmailer-hp" tabindex="-1" autocomplete="off" aria-hidden="true">
<input type="hidden" name="ccspmailer_form_loaded_at" id="ccspmailer-form-loaded-at" value="<?php echo esc_attr(time()); ?>">

<!-- Step 1: Choose Action -->
<div class="ccspmailer-unsub-section">
<div class="ccspmailer-unsub-section-head">
<div class="ccspmailer-unsub-section-icon"><?php echo $ccspmailer_icons['cursor-click'] ?? ''; ?></div>
<h2 class="ccspmailer-unsub-section-title"><?php esc_html_e('Choose Action', 'ccsp-mailer'); ?></h2>
<span class="ccspmailer-unsub-step-badge"><?php esc_html_e('Step 1', 'ccsp-mailer'); ?></span>
</div>

<div class="ccspmailer-unsub-actions">
<label class="ccspmailer-unsub-card" style="--c: var(--ccspmailer-c-orange); --c-light: var(--ccspmailer-c-orange-light);">
<input type="radio" name="ccspmailer_unsub_action" value="pause" <?php checked($data['selected_action'], 'pause'); ?>>

<div class="ccspmailer-unsub-icon"><?php echo $ccspmailer_icons['pause'] ?? ''; ?></div>
<div class="ccspmailer-unsub-info">
<span class="ccspmailer-unsub-label"><?php esc_html_e('Pause Emails', 'ccsp-mailer'); ?></span>
<span class="ccspmailer-unsub-desc"><?php esc_html_e('Temporarily stop receiving emails for a while.', 'ccsp-mailer'); ?></span>
</div>
<select class="ccspmailer-unsub-select" name="ccspmailer_pause_duration" id="ccspmailer_pause_duration">
<option value="1" <?php selected($data['pause_duration'], 1); ?>><?php esc_html_e('1 Month', 'ccsp-mailer'); ?></option>
<option value="3" <?php selected($data['pause_duration'], 3); ?>><?php esc_html_e('3 Months', 'ccsp-mailer'); ?></option>
<option value="6" <?php selected($data['pause_duration'], 6); ?>><?php esc_html_e('6 Months', 'ccsp-mailer'); ?></option>
</select>
</label>

<label class="ccspmailer-unsub-card" style="--c: var(--ccspmailer-c-blue); --c-light: var(--ccspmailer-c-blue-light);">
<input type="radio" name="ccspmailer_unsub_action" value="reduce" <?php checked($data['selected_action'], 'reduce'); ?>>

<div class="ccspmailer-unsub-icon"><?php echo $ccspmailer_icons['adjustments'] ?? ''; ?></div>
<div class="ccspmailer-unsub-info">
<span class="ccspmailer-unsub-label"><?php esc_html_e('Reduce Frequency', 'ccsp-mailer'); ?></span>
<span class="ccspmailer-unsub-desc"><?php esc_html_e('Get fewer emails by switching to a weekly or monthly digest.', 'ccsp-mailer'); ?></span>
</div>

<select class="ccspmailer-unsub-select" name="ccspmailer_reduce_frequency" id="ccspmailer_reduce_frequency" <?php echo $data['selected_action'] !== 'reduce' ? 'disabled' : ''; ?>>
<option value="weekly" <?php selected($data['reduce_frequency'], 'weekly'); ?>><?php esc_html_e('Weekly Digest', 'ccsp-mailer'); ?></option>
<option value="biweekly" <?php selected($data['reduce_frequency'], 'biweekly'); ?>><?php esc_html_e('Bi-Weekly Digest', 'ccsp-mailer'); ?></option>
<option value="monthly" <?php selected($data['reduce_frequency'], 'monthly'); ?>><?php esc_html_e('Monthly Digest', 'ccsp-mailer'); ?></option>
</select>
</label>

<label class="ccspmailer-unsub-card" style="--c: var(--ccspmailer-c-purple); --c-light: var(--ccspmailer-c-purple-light);">
<input type="radio" name="ccspmailer_unsub_action" value="marketing" <?php checked($data['selected_action'], 'marketing'); ?>>
<div class="ccspmailer-unsub-icon"><?php echo $ccspmailer_icons['tag'] ?? ''; ?></div>
<div class="ccspmailer-unsub-info">
<span class="ccspmailer-unsub-label"><?php esc_html_e('Unsubscribe from Marketing Emails', 'ccsp-mailer'); ?></span>
<span class="ccspmailer-unsub-desc"><?php esc_html_e('Stop receiving promotional and marketing content, but keep educational and other essential emails.', 'ccsp-mailer'); ?></span>
</div>
</label>

<label class="ccspmailer-unsub-card" style="--c: var(--ccspmailer-c-red); --c-light: var(--ccspmailer-c-red-light);">
<input type="radio" name="ccspmailer_unsub_action" value="everything" <?php checked($data['selected_action'], 'everything'); ?>>
<div class="ccspmailer-unsub-icon"><?php echo $ccspmailer_icons['sign-out'] ?? ''; ?></div>
<div class="ccspmailer-unsub-info">
<span class="ccspmailer-unsub-label"><?php esc_html_e('Unsubscribe from Everything', 'ccsp-mailer'); ?></span>
<span class="ccspmailer-unsub-desc"><?php esc_html_e('Stop receiving all non-essential emails, including marketing and notifications.', 'ccsp-mailer'); ?></span>
</div>
</label>
</div>
</div>

<!-- Step 2: Help Us Improve -->
<div class="ccspmailer-unsub-section">
<div class="ccspmailer-unsub-section-head">
<div class="ccspmailer-unsub-section-icon"><?php echo $ccspmailer_icons['clipboard-list'] ?? ''; ?></div>
<h2 class="ccspmailer-unsub-section-title"><?php esc_html_e('Help Us Improve (Optional)', 'ccsp-mailer'); ?></h2>
<span class="ccspmailer-unsub-step-badge"><?php esc_html_e('Step 2', 'ccsp-mailer'); ?></span>
</div>

<div class="ccspmailer-unsub-cat-list">
<label class="ccspmailer-unsub-cat-item">
<input type="radio" name="ccspmailer_reason" value="too_many">
<div class="ccspmailer-unsub-cat-radio"></div>
<span class="ccspmailer-unsub-cat-label"><?php esc_html_e("I'm receiving too many emails", 'ccsp-mailer'); ?></span>
</label>
<label class="ccspmailer-unsub-cat-item">
<input type="radio" name="ccspmailer_reason" value="another_product">
<div class="ccspmailer-unsub-cat-radio"></div>
<span class="ccspmailer-unsub-cat-label"><?php esc_html_e('I use another product', 'ccsp-mailer'); ?></span>
</label>
<label class="ccspmailer-unsub-cat-item">
<input type="radio" name="ccspmailer_reason" value="not_relevant">
<div class="ccspmailer-unsub-cat-radio"></div>
<span class="ccspmailer-unsub-cat-label"><?php esc_html_e('Content is not relevant', 'ccsp-mailer'); ?></span>
</label>
<label class="ccspmailer-unsub-cat-item">
<input type="radio" name="ccspmailer_reason" value="taking_break">
<div class="ccspmailer-unsub-cat-radio"></div>
<span class="ccspmailer-unsub-cat-label"><?php esc_html_e('I am taking a break', 'ccsp-mailer'); ?></span>
</label>
<label class="ccspmailer-unsub-cat-item">
<input type="radio" name="ccspmailer_reason" value="already_purchased">
<div class="ccspmailer-unsub-cat-radio"></div>
<span class="ccspmailer-unsub-cat-label"><?php esc_html_e('I already purchased', 'ccsp-mailer'); ?></span>
</label>
<label class="ccspmailer-unsub-cat-item">
<input type="radio" name="ccspmailer_reason" value="privacy_concerns">
<div class="ccspmailer-unsub-cat-radio"></div>
<span class="ccspmailer-unsub-cat-label"><?php esc_html_e('Privacy concerns', 'ccsp-mailer'); ?></span>
</label>
<label class="ccspmailer-unsub-cat-item">
<input type="radio" name="ccspmailer_reason" value="signed_accidentally">
<div class="ccspmailer-unsub-cat-radio"></div>
<span class="ccspmailer-unsub-cat-label"><?php esc_html_e('I signed up accidentally', 'ccsp-mailer'); ?></span>
</label>
<label class="ccspmailer-unsub-cat-item">
<input type="radio" name="ccspmailer_reason" value="other" id="ccspmailer_reason_other" <?php checked($data['reason'], 'other'); ?>>
<div class="ccspmailer-unsub-cat-radio"></div>
<span class="ccspmailer-unsub-cat-label"><?php esc_html_e('Other', 'ccsp-mailer'); ?></span>
</label>
</div>

<div class="ccspmailer-unsub-form-group" id="ccspmailer-other-wrapper" style="display:none;">
<label class="ccspmailer-unsub-label"><?php esc_html_e('Please tell us more', 'ccsp-mailer'); ?></label>
<textarea name="ccspmailer_other_reason" id="ccspmailer-other-text" class="ccspmailer-unsub-textarea" maxlength="1500" placeholder="Please specify your reason..."><?php echo esc_textarea($data['other_reason']); ?></textarea>

<div class="ccspmailer-unsub-char-count"><span id="other-char-left">1500</span> <?php esc_html_e('characters remaining', 'ccsp-mailer'); ?></div>
</div>
</div>

<!-- Step 3: Additional Feedback -->
<div class="ccspmailer-unsub-section">
<div class="ccspmailer-unsub-section-head">
<div class="ccspmailer-unsub-section-icon"><?php echo $ccspmailer_icons['chat-alt'] ?? ''; ?></div>
<h2 class="ccspmailer-unsub-section-title"><?php esc_html_e('Additional Feedback', 'ccsp-mailer'); ?></h2>
<span class="ccspmailer-unsub-step-badge"><?php esc_html_e('Step 3', 'ccsp-mailer'); ?></span>
</div>

<div class="ccspmailer-unsub-form-group" style="margin-top:0;">
<textarea name="ccspmailer_feedback" id="ccspmailer-feedback-text" class="ccspmailer-unsub-textarea" maxlength="2500" placeholder="Tell us more about your experience..."><?php echo esc_textarea($data['feedback']); ?></textarea>
<div class="ccspmailer-unsub-char-count"><span id="feedback-char-left">2500</span> <?php esc_html_e('characters remaining', 'ccsp-mailer'); ?></div>
</div>
</div>

<!-- Step 4: Confirm Selection -->
<div class="ccspmailer-unsub-section">
<div class="ccspmailer-unsub-section-head">
<div class="ccspmailer-unsub-section-icon"><?php echo $ccspmailer_icons['lock-closed'] ?? ''; ?></div>
<h2 class="ccspmailer-unsub-section-title"><?php esc_html_e('Confirm Selection', 'ccsp-mailer'); ?></h2>
<span class="ccspmailer-unsub-step-badge"><?php esc_html_e('Step 4', 'ccsp-mailer'); ?></span>
</div>

<div class="ccspmailer-unsub-confirm-box">
<!-- Dynamic Summary Text -->
<div class="ccspmailer-unsub-summary-text" id="ccspmailer-unsub-summary">
<!-- JS will inject text here -->
</div>

<!-- Checkbox for confirmation -->
<label class="ccspmailer-unsub-cat-item" style="cursor: pointer;">
<input type="checkbox" name="ccspmailer_confirm_check" id="ccspmailer_confirm_check" value="1">
<div class="ccspmailer-unsub-cat-checkbox"><?php echo $ccspmailer_icons['check'] ?? ''; ?></div>
<span class="ccspmailer-unsub-cat-label" id="ccspmailer-unsub-confirm-label">
<!-- JS will inject text here -->
</span>
</label>

<div class="ccspmailer-unsub-confirm-actions">
<a href="<?php echo esc_url(home_url()); ?>" class="ccspmailer-unsub-btn ccspmailer-unsub-btn-secondary">
<?php echo $ccspmailer_icons['times'] ?? ''; ?>
<span><?php esc_html_e('Cancel', 'ccsp-mailer'); ?></span>
</a>
<button type="submit" class="ccspmailer-unsub-btn ccspmailer-unsub-btn-danger" id="ccspmailer-submit-btn" disabled>
<span class="ccspmailer-unsub-btn-spinner"><?php echo $ccspmailer_icons['spinner'] ?? ''; ?></span>
<?php echo $ccspmailer_icons['arrow-right'] ?? ''; ?>
<span class="ccspmailer-unsub-btn-label" id="ccspmailer-unsub-btn-label">
<!-- JS will inject text here -->
</span>
</button>
</div>
</div>

<!-- Processing Info Card -->
<div class="ccspmailer-unsub-info-card">
<div class="ccspmailer-unsub-info-card-icon">
<?php echo $ccspmailer_icons['clock'] ?? ''; ?>
</div>
<div class="ccspmailer-unsub-info-card-text">
<h4><?php esc_html_e('Processing Time', 'ccsp-mailer'); ?></h4>
<p><?php esc_html_e('It may take a minute to process your request as we receive many requests during high traffic. Thank you for your patience!', 'ccsp-mailer'); ?></p>
</div>
</div>
</div>

</form>

<?php endif; ?>

</div>

<!-- ===== SIDEBAR (Hidden when already unsubscribed) ===== -->
<?php if (!$already_unsubscribed): ?>
<aside class="ccspmailer-unsub-sidebar">

<!-- Before you go... -->
<div class="ccspmailer-unsub-sidebar-card highlight">
<h3 class="ccspmailer-unsub-sidebar-title" style="color: var(--ccspmailer-primary);">
<?php echo $ccspmailer_icons['heart'] ?? ''; ?> <?php esc_html_e('Before you go...', 'ccsp-mailer'); ?>
</h3>
<p class="ccspmailer-unsub-help-text">
<?php esc_html_e('We would love to keep you in the loop. Consider reducing the frequency or taking a break instead of unsubscribing completely.', 'ccsp-mailer'); ?>
</p>
<ul class="ccspmailer-unsub-bullet-list">
<li><i><?php echo $ccspmailer_icons['check-circle'] ?? ''; ?></i> <span><?php esc_html_e('Stay updated with critical product news and updates.', 'ccsp-mailer'); ?></span></li>
<li><i><?php echo $ccspmailer_icons['check-circle'] ?? ''; ?></i> <span><?php esc_html_e('Receive exclusive offers and discounts tailored for you.', 'ccsp-mailer'); ?></span></li>
<li><i><?php echo $ccspmailer_icons['check-circle'] ?? ''; ?></i> <span><?php esc_html_e('Get invited to beta features and early access programs.', 'ccsp-mailer'); ?></span></li>
</ul>

<a href="<?php echo esc_url($data['manage_preferences_link']); ?>" class="ccspmailer-unsub-btn ccspmailer-unsub-btn-danger" style="width: 100%; justify-content: center;">
<?php esc_html_e('Manage Preferences', 'ccsp-mailer'); ?>
</a>
</div>

<!-- What you'll stop receiving -->
<div class="ccspmailer-unsub-sidebar-card">
<h3 class="ccspmailer-unsub-sidebar-title" style="color: var(--ccspmailer-danger);">
<?php echo $ccspmailer_icons['ban'] ?? ''; ?> <?php esc_html_e("What you'll stop receiving:", 'ccsp-mailer'); ?>
</h3>
<ul class="ccspmailer-unsub-stop-list">
<li><i><?php echo $ccspmailer_icons['times'] ?? ''; ?></i> <?php esc_html_e('Promotional Emails', 'ccsp-mailer'); ?></li>
<li><i><?php echo $ccspmailer_icons['times'] ?? ''; ?></i> <?php esc_html_e('Newsletters', 'ccsp-mailer'); ?></li>
<li><i><?php echo $ccspmailer_icons['times'] ?? ''; ?></i> <?php esc_html_e('Product Updates', 'ccsp-mailer'); ?></li>
<li><i><?php echo $ccspmailer_icons['times'] ?? ''; ?></i> <?php esc_html_e('Offers and Discounts', 'ccsp-mailer'); ?></li>
<li><i><?php echo $ccspmailer_icons['times'] ?? ''; ?></i> <?php esc_html_e('Event Information', 'ccsp-mailer'); ?></li>
</ul>
</div>

<!-- You will still receive -->
<div class="ccspmailer-unsub-sidebar-card">
<h3 class="ccspmailer-unsub-sidebar-title" style="color: var(--ccspmailer-success);">
<?php echo $ccspmailer_icons['check-shield'] ?? ''; ?> <?php esc_html_e('You may receive the following emails for any purchases made on this site:', 'ccsp-mailer'); ?>
</h3>
<ul class="ccspmailer-unsub-stop-list ccspmailer-unsub-keep-list">
<li><i><?php echo $ccspmailer_icons['check'] ?? ''; ?></i> <?php esc_html_e('Transactional Emails', 'ccsp-mailer'); ?></li>
<li><i><?php echo $ccspmailer_icons['check'] ?? ''; ?></i> <?php esc_html_e('Security Alerts', 'ccsp-mailer'); ?></li>
<li><i><?php echo $ccspmailer_icons['check'] ?? ''; ?></i> <?php esc_html_e('Billing-related Emails', 'ccsp-mailer'); ?></li>
</ul>
</div>

<!-- Privacy & Security -->
<div class="ccspmailer-unsub-sidebar-card">
<h3 class="ccspmailer-unsub-sidebar-title" style="color: var(--ccspmailer-text);">
<?php echo $ccspmailer_icons['shield-check'] ?? ''; ?> <?php esc_html_e('Privacy & Security', 'ccsp-mailer'); ?>
</h3>
<p class="ccspmailer-unsub-help-text">
<?php esc_html_e('Your data is safe with us. We will never sell your information. Read our', 'ccsp-mailer'); ?>
<a href="<?php echo esc_url($data['privacy_policy_link']); ?>" style="color: var(--ccspmailer-primary); font-weight: 500;"><?php esc_html_e('Privacy Policy', 'ccsp-mailer'); ?></a>.
</p>
</div>

<!-- Need Help? -->
<div class="ccspmailer-unsub-sidebar-card">
<h3 class="ccspmailer-unsub-sidebar-title" style="color: var(--ccspmailer-text);">
<?php echo $ccspmailer_icons['help-circle'] ?? ''; ?> <?php esc_html_e('Need Help?', 'ccsp-mailer'); ?>
</h3>
<p class="ccspmailer-unsub-help-text">
<?php esc_html_e('If you are having trouble with the unsubscribe process or have questions, our support team is here for you.', 'ccsp-mailer'); ?>
</p>
<a href="<?php echo esc_url($data['contact_support_link']); ?>" class="ccspmailer-unsub-btn ccspmailer-unsub-btn-secondary" style="width: 100%; justify-content: center;">
<?php esc_html_e('Contact Support', 'ccsp-mailer'); ?>
</a>
</div>

</aside>
<?php endif; ?>

</div>
</div>
</div>

<?php
// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.Security.EscapeOutput.UnsafePrintingFunction

get_footer();