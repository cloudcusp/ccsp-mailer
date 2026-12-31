<?php

if (!defined('ABSPATH')) {
    exit;
}

 $database = new CCSP_Mailer_Database();
 $gdpr_compliance = !empty($database->get_setting_op('business_privacy_policy_url')) ? true : false;
 $mailer_privacy_policy_url = $database->get_setting_op('business_privacy_policy_url');

?>

<div class="ccsp_form6_wrapper">
    <div class="ccsp_form6_container">
        <div class="ccsp_form6_form_section">
            <div class="ccsp_form6_subscription_form" id="<?php echo esc_attr( wp_unique_id( 'ccsp_form6_' ) ); ?>">
                <div class="ccsp_form6_form_header">
                    <h3 class="ccsp_form6_form_title"><?php echo ! empty( $atts['title'] ) ? esc_html( $atts['title'] ) : esc_html__( 'Subscribe', 'ccsp-mailer' ); ?></h3>
                    <?php if (!empty($atts['description'])): ?>
                    <p class="ccsp_form6_form_subtitle"><?php echo esc_html($atts['description']); ?></p>
                    <?php endif; ?>
                </div>

                <form class="ccsp_form6_form" method="post" action="">
                    <div class="ccsp_form6_form_messages"></div>

                    <div class="ccsp_form6_fields_row">
                        <?php if ($atts['show_name_fields'] === 'true'): ?>
                        <div class="ccsp_form6_field_group ccsp_form6_field_name">
                            <input type="text" name="first_name" class="ccsp_form6_form_input" required placeholder="<?php esc_attr_e( 'First Name', 'ccsp-mailer' ); ?>" maxlength="40" minlength="3" autocomplete="given-name">
                        </div>
                        <div class="ccsp_form6_field_group ccsp_form6_field_name">
                            <input type="text" name="last_name" class="ccsp_form6_form_input" required placeholder="<?php esc_attr_e( 'Last Name', 'ccsp-mailer' ); ?>" maxlength="40" minlength="3" autocomplete="family-name">
                        </div>
                        <?php endif; ?>

                        <div class="ccsp_form6_field_group ccsp_form6_field_email">
                            <input type="email" name="email" class="ccsp_form6_form_input" required placeholder="<?php esc_attr_e( 'Enter your email', 'ccsp-mailer' ); ?>" maxlength="60" autocomplete="email">
                        </div>

                        <div class="ccsp_form6_field_group ccsp_form6_field_btn">
                            <button type="submit" class="ccsp_form6_btn ccsp_form6_btn_primary">
                                <span class="ccsp_form6_btn_text"><span><?php echo esc_html($atts['button_text']); ?></span></span>
                                <span class="ccsp_form6_btn_loading ccsp_form6_hidden">
                                    <span class="ccsp_form6_loading"></span> <?php esc_html_e( 'Subscribing...', 'ccsp-mailer' ); ?>
                                </span>
                            </button>
                        </div>
                    </div>
                    
                    <?php if (!empty($lists)): ?>
                    <?php foreach ($lists as $list_id): ?>
                    <input type="hidden" name="lists[]" value="<?php echo intval($list_id); ?>">
                    <?php endforeach; ?>
                    <?php endif; ?>
                    
                    <?php if ($gdpr_compliance): ?>
                    <div class="ccsp_form6_form_group ccsp_form6_gdpr_group">
                        <label class="ccsp_form6_form_checkbox">
                            <input type="checkbox" name="gdpr_consent" required>
                            <span class="ccsp_form6_checkbox_text">
                                <?php
                                    echo sprintf(
                                        /* translators: 1: Opening link tag to Privacy Policy, 2: Closing link tag. */
                                        esc_html__( 'I agree to receive emails and accept the %1$sPrivacy Policy%2$s', 'ccsp-mailer' ),
                                        '<a href="' . esc_url( $mailer_privacy_policy_url ) . '" target="_blank" class="ccsp_form6_privacy_link">',
                                        '</a>'
                                    );
                                    ?>

                            </span>
                        </label>
                    </div>
                    <?php endif; ?>
                    
                    <?php wp_nonce_field('ccspmailer_subscribe', 'ccspmailer_nonce'); ?>
                    <input type="hidden" name="action" value="ccspmailer_subscribe">
                    <?php if (!empty($atts['redirect_url'])): ?>
                    <input type="hidden" name="redirect_url" value="<?php echo esc_url($atts['redirect_url']); ?>">
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</div>

