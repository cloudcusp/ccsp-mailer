<?php
if (!defined('ABSPATH')) {
    exit;
}

// $atts contains: form, lists, title, button_text, show_name_fields, redirect_url, description
// $lists contains parsed list IDs array

$database = new CCSP_Mailer_Database();
$gdpr_compliance = !empty($database->get_setting_op('business_privacy_policy_url')) ? true : false;
$mailer_privacy_policy_url = $database->get_setting_op('business_privacy_policy_url');

?>

<div class="ccsp_form2_wrapper">
    <div class="ccsp_form2_container">
        <div class="ccsp_form2_form_section">
            <div class="ccsp_form2_subscription_form" id="<?php echo esc_attr( wp_unique_id( 'ccsp_form2_' ) ); ?>">
                <div class="ccsp_form2_form_header">
                    <h3 class="ccsp_form2_form_title">
                        <?php echo ! empty( $atts['title'] ) ? esc_html( $atts['title'] ) : esc_html__( 'Subscribe', 'ccsp-mailer' ); ?>
                    </h3>
                    <?php if (!empty($atts['description'])): ?>
                    <p class="ccsp_form2_form_subtitle">
                        <?php echo esc_html($atts['description']); ?>
                    </p>
                    <?php endif; ?>
                </div>

                <form class="ccsp_form2_form" method="post" action="">
                    <div class="ccsp_form2_form_messages"></div>
                    
                    <?php if ($atts['show_name_fields'] === 'true'): ?>
                    <div class="ccsp_form2_form_row">
                        <div class="ccsp_form2_form_group">
                            <label class="ccsp_form2_form_label"><?php esc_html_e( 'First Name', 'ccsp-mailer' ); ?></label>
                            <input type="text" name="first_name" class="ccsp_form2_form_input" required placeholder="<?php esc_attr_e( 'First Name', 'ccsp-mailer' ); ?>" maxlength="40" minlength="3">
                        </div>
                        <div class="ccsp_form2_form_group">
                            <label class="ccsp_form2_form_label"><?php esc_html_e( 'Last Name', 'ccsp-mailer' ); ?></label>
                            <input type="text" name="last_name" class="ccsp_form2_form_input" required placeholder="<?php esc_attr_e( 'Last Name', 'ccsp-mailer' ); ?>" maxlength="40" minlength="3">
                        </div>
                    </div>

                    <?php endif; ?>
                    
                    <div class="ccsp_form2_form_group">
                        <label class="ccsp_form2_form_label"><?php esc_html_e( 'Email Address', 'ccsp-mailer' ); ?></label>
                        <input type="email" name="email" class="ccsp_form2_form_input" required placeholder="<?php esc_attr_e( 'Enter your email', 'ccsp-mailer' ); ?>" maxlength="60">
                    </div>

                    
                    <?php if (!empty($lists)): ?>
                    <?php foreach ($lists as $list_id): ?>
                    <input type="hidden" name="lists[]" value="<?php echo intval($list_id); ?>">
                    <?php endforeach; ?>
                    <?php endif; ?>
                    
                    <?php if ($gdpr_compliance): ?>
                    <div class="ccsp_form2_form_group">
                        <label class="ccsp_form2_form_checkbox">
                            <input type="checkbox" name="gdpr_consent" required>
                            <span class="ccsp_form2_checkbox_text">
                               <?php
                                printf(
                                    /* translators: %s: Link to the Privacy Policy page. */
                                    esc_html__( 'I agree to receive emails and accept the %s', 'ccsp-mailer' ),
                                    '<a href="' . esc_url( $mailer_privacy_policy_url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Privacy Policy', 'ccsp-mailer' ) . '</a>'
                                );
                                ?>

                            </span>
                        </label>
                    </div>
                    <?php endif; ?>

                    <div class="ccsp_form2_form_group">
                        <button type="submit" class="ccsp_form2_btn ccsp_form2_btn_primary ccsp_form2_btn_block">
                            <span class="ccsp_form2_btn_text"><?php echo esc_html($atts['button_text']); ?></span>
                            <span class="ccsp_form2_btn_loading" style="display: none;">
                                <span class="ccsp_form2_loading"></span> <?php esc_html_e( 'Subscribing...', 'ccsp-mailer' ); ?>
                            </span>
                        </button>
                    </div>
                    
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

