<?php

if (!defined('ABSPATH')) {
exit;
}

$ccsp_data = isset($GLOBALS['ccspmailer_confirmation_data']) && is_array($GLOBALS['ccspmailer_confirmation_data'])
? $GLOBALS['ccspmailer_confirmation_data']
: array('already_subscribed' => false);

$already = !empty($ccsp_data['already_subscribed']);

get_header();
?>

<div class="ccsp-confirm-container" role="main" aria-labelledby="ccsp-confirm-heading">
<div class="ccsp-confirm-header">
<?php echo esc_html__('CLOUDCUSP', 'ccsp-mailer'); ?>
</div>
<div class="ccsp-confirm-content">
<div class="ccsp-confirm-icon" aria-hidden="true">✓</div>
<?php if ($already): ?>
<h1 id="ccsp-confirm-heading"><?php echo esc_html__('Already Subscribed', 'ccsp-mailer'); ?></h1>
<p><?php echo esc_html__('Your email address is already confirmed and subscribed to our mailing list.', 'ccsp-mailer'); ?></p>
<?php else: ?>
<h1 id="ccsp-confirm-heading"><?php echo esc_html__('Subscription Confirmed!', 'ccsp-mailer'); ?></h1>
<p><?php echo esc_html__('Thank you for confirming your email address. You are now subscribed to our mailing list and will receive our latest updates.', 'ccsp-mailer'); ?></p>
<?php endif; ?>
<a href="<?php echo esc_url(home_url()); ?>" class="ccsp-confirm-btn"><?php echo esc_html__('Return to Website', 'ccsp-mailer'); ?></a>
</div>
<div class="ccsp-confirm-footer" role="contentinfo">
<?php
printf(
/* translators: %s: Copyright symbol and current year (e.g., "© 2026"). */
esc_html__( '%s All rights reserved.', 'ccsp-mailer' ),
'&copy; ' . esc_html( gmdate( 'Y' ) )
);
?>
</div>

</div>

<?php
get_footer();