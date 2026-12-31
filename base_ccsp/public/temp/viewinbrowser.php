<?php
if (!defined('ABSPATH')) {
exit;
}

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.Security.EscapeOutput.UnsafePrintingFunction -- Escaping handled internally or static template output.

$data = isset($GLOBALS['ccspmailer_viewinbrowser_data']) && is_array($GLOBALS['ccspmailer_viewinbrowser_data'])
? $GLOBALS['ccspmailer_viewinbrowser_data']
: array(
'email_subject' => '',
'email_preheader' => '',
'email_body' => '',
'email_to' => '',
'campaign_name' => '',
'sent_at' => '',
'error' => false,
'error_message' => '',
);

$email_subject = $data['email_subject'];
$email_preheader = $data['email_preheader'];

$email_body = html_entity_decode(
(string) ($data['email_body'] ?? ''),
ENT_QUOTES | ENT_HTML5,
'UTF-8'
);

$email_content_error = false;

if (class_exists('CCSPMailer_Email_Content_Validator')) {
$email_validation = CCSPMailer_Email_Content_Validator::validate(
$email_body,
array(
'mode' => 'normal',
'sanitize' => true,
)
);

if (empty($email_validation['valid']) || empty($email_validation['sanitized'])) {
$email_body = '';
$email_content_error = true;
} else {
$email_body = $email_validation['content'];
}
} else {

$email_body = '';
$email_content_error = true;
}

$email_to = $data['email_to'];

$sent_at = $data['sent_at'];
$error = $data['error'];
$error_message = $data['error_message'];

get_header();
?>

<div class="ccsp-viewinbrowser">

<a href="javascript:history.back();" class="ccsp-back-button">
<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
<path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
</svg>
Back to Previous Page
</a>

<?php if ($error): ?>
<div class="ccsp-error-state">
<svg class="ccsp-error-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
</svg>
<h2 style="margin:0 0 0.5rem 0;">Unable to Display Email</h2>
<p style="margin:0; opacity: 0.8;"><?php echo esc_html($error_message); ?></p>
</div>
<?php else: ?>

<!-- Meta Information Card -->
<div class="ccsp-meta-card">
<div class="ccsp-meta-header">
<div class="ccsp-subject-wrapper">
<h1 class="ccsp-email-subject"><?php echo esc_html($email_subject); ?></h1>
<?php if (!empty($email_preheader)): ?>
<p class="ccsp-preheader"><?php echo esc_html($email_preheader); ?></p>
<?php endif; ?>
</div>
</div>

<div class="ccsp-meta-grid">
<!-- <div class="ccsp-meta-item">
<span class="ccsp-meta-label">Campaign</span>
<span class="ccsp-meta-value"><?php echo esc_html($campaign_name); ?></span>
</div> -->
<div class="ccsp-meta-item">
<span class="ccsp-meta-label">Sent At</span>
<span class="ccsp-meta-value"><?php echo esc_html($sent_at); ?></span>
</div>
<?php if (!empty($email_to)): ?>
<div class="ccsp-meta-item">
<span class="ccsp-meta-label">Recipient</span>
<span class="ccsp-meta-value"><?php echo esc_html($email_to); ?></span>
</div>
<?php endif; ?>
</div>
</div>

<!-- Email Rendering Window -->
<div class="ccsp-email-window">
<div class="ccsp-window-header">
<div class="ccsp-window-dots">
<span class="ccsp-window-dot"></span>
<span class="ccsp-window-dot"></span>
<span class="ccsp-window-dot"></span>
</div>
<div class="ccsp-window-url-bar">
<?php

?>

<?php
$request_uri = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI'])
? wp_unslash($_SERVER['REQUEST_URI'])
: '/';

$request_path = wp_parse_url($request_uri, PHP_URL_PATH);
$request_query = wp_parse_url($request_uri, PHP_URL_QUERY);

if (!is_string($request_path) || $request_path === '' || $request_path[0] !== '/') {
$request_path = '/';
}

$safe_request_uri = sanitize_text_field($request_path);

if (is_string($request_query) && $request_query !== '') {
$safe_request_uri .= '?' . sanitize_text_field($request_query);
}
?>
<?php echo esc_url(home_url($safe_request_uri)); ?>

</div>
</div>

<div class="ccsp-iframe-container">
<?php if ($email_content_error): ?>
<p role="alert">
<?php
esc_html_e(
'This email cannot be displayed because its content did not pass validation.',
'ccsp-mailer'
);
?>
</p>
<?php else: ?>
<?php

$email_content = $email_body;

$iframe_src = '<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body { margin: 0; padding: 20px; background-color: #ffffff; }
img { max-width: 100%; height: auto; }
</style>
</head>
<body>' . $email_content . '</body>
</html>';
?>

<iframe
id="ccsp-email-render-frame"
srcdoc="<?php echo htmlspecialchars($iframe_src, ENT_QUOTES | ENT_HTML5, 'UTF-8', false); ?>"
sandbox=""
loading="eager"
title="<?php esc_attr_e('Email content preview', 'ccsp-mailer'); ?>"
></iframe>
<?php endif; ?>
</div>
</div>

<?php endif; ?>

<div class="ccsp-footer">
<p>This email was sent from <a href="<?php echo esc_url(home_url()); ?>"><?php echo esc_html(get_bloginfo('name')); ?></a> via CloudCusp Mailer</p>
</div>

</div>

<?php
// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.Security.EscapeOutput.UnsafePrintingFunction

get_footer();