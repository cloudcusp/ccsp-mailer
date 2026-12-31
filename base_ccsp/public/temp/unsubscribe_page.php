<?php
if (!defined('ABSPATH')) {
exit;
}

$data = isset($GLOBALS['ccspmailer_unsubscribe_data']) && is_array($GLOBALS['ccspmailer_unsubscribe_data'])
? $GLOBALS['ccspmailer_unsubscribe_data']
: array('already_unsubscribed' => false);

$already = !empty($data['already_unsubscribed']);

get_header();
?>

<div class="ccsp-mailer-unsubscribe" role="main" aria-labelledby="ccsp-unsub-heading">
<?php if ($already): ?>
<h1 id="ccsp-unsub-heading"><?php esc_html_e('Already Unsubscribed', 'ccsp-mailer'); ?></h1>
<p><?php esc_html_e('You have already been unsubscribed from our mailing list.', 'ccsp-mailer'); ?></p>
<?php else: ?>
<h1 id="ccsp-unsub-heading"><?php esc_html_e('Successfully Unsubscribed', 'ccsp-mailer'); ?></h1>
<p><?php esc_html_e('You have been successfully unsubscribed from our mailing list.', 'ccsp-mailer'); ?></p>
<?php endif; ?>
<p><a href="<?php echo esc_url(home_url()); ?>"><?php esc_html_e('Return to website', 'ccsp-mailer'); ?></a></p>

</div>

<?php

get_footer();