<?php
/**
 * Enquiry / consultation form.
 * Args: id (unique suffix), project (preselected ID), button (label), variant ('lead' | 'contact').
 */
defined('ABSPATH') || exit;

$a = wp_parse_args($args ?? [], [
    'id'      => 'lead',
    'project' => 0,
    'button'  => __('Request a call back', 'premiumhomes'),
    'variant' => 'lead',
]);
$uid     = 'lf-' . sanitize_html_class($a['id']);
$contact = $a['variant'] === 'contact';
$scheme  = is_ssl() ? 'https://' : 'http://';
$host    = isset($_SERVER['HTTP_HOST']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])) : '';
$uri     = isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '/';
$current = $scheme . $host . strtok($uri, '#');
$sent    = isset($_GET['enquiry']) && $_GET['enquiry'] === 'sent'; // phpcs:ignore
// Signed-in customers: fill in what we already know.
$pre = ['name' => '', 'email' => '', 'phone' => ''];
if (is_user_logged_in() && !current_user_can('edit_posts')) {
    $u = wp_get_current_user();
    $pre = ['name' => $u->display_name, 'email' => $u->user_email, 'phone' => (string) get_user_meta($u->ID, 'ph_phone', true)];
}
?>
<form class="lead-form<?php echo $contact ? ' lead-form--contact' : ''; ?>" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-lead-form novalidate>
    <input type="hidden" name="action" value="ph_lead">
    <input type="hidden" name="lang" value="<?php echo esc_attr(ph_current_lang()); ?>">
    <input type="hidden" name="ph_nonce" value="<?php echo esc_attr(wp_create_nonce('ph_public')); ?>">
    <input type="hidden" name="source" value="<?php echo esc_url(remove_query_arg('enquiry', $current)); ?>">
    <?php if ($contact) : ?><input type="hidden" name="form" value="contact"><?php endif; ?>
    <?php if (!$contact) : ?>
        <input type="hidden" name="unit" value="" data-lead-unit-input>
        <p class="lead-form__unit" data-lead-unit hidden></p>
    <?php endif; ?>

    <div class="hp" aria-hidden="true">
        <label>Leave this field empty <input type="text" name="ph_hp" value="" tabindex="-1" autocomplete="one-time-code"></label>
    </div>

    <?php if ($contact) : ?>
        <div class="field-row">
            <div class="field">
                <label for="<?php echo esc_attr($uid); ?>-name"><?php esc_html_e('Your Name', 'premiumhomes'); ?> <span aria-hidden="true">*</span></label>
                <input id="<?php echo esc_attr($uid); ?>-name" name="name" type="text" value="<?php echo esc_attr($pre['name']); ?>" autocomplete="name" required minlength="2" placeholder="<?php esc_attr_e('John Doe', 'premiumhomes'); ?>">
            </div>
            <div class="field">
                <label for="<?php echo esc_attr($uid); ?>-email"><?php esc_html_e('Email Address', 'premiumhomes'); ?> <span aria-hidden="true">*</span></label>
                <input id="<?php echo esc_attr($uid); ?>-email" name="email" type="email" value="<?php echo esc_attr($pre['email']); ?>" autocomplete="email" required placeholder="john@example.com">
            </div>
        </div>
        <div class="field-row">
            <div class="field">
                <label for="<?php echo esc_attr($uid); ?>-phone"><?php esc_html_e('Phone Number', 'premiumhomes'); ?> <span aria-hidden="true">*</span></label>
                <input id="<?php echo esc_attr($uid); ?>-phone" name="phone" type="tel" value="<?php echo esc_attr($pre['phone']); ?>" inputmode="tel" autocomplete="tel" required placeholder="+880 1XXX-XXXXXX">
            </div>
            <div class="field">
                <label for="<?php echo esc_attr($uid); ?>-subject"><?php esc_html_e('Subject', 'premiumhomes'); ?> <span aria-hidden="true">*</span></label>
                <input id="<?php echo esc_attr($uid); ?>-subject" name="subject" type="text" required placeholder="<?php esc_attr_e('Property inquiry', 'premiumhomes'); ?>">
            </div>
        </div>
        <div class="field">
            <label for="<?php echo esc_attr($uid); ?>-message"><?php esc_html_e('Message', 'premiumhomes'); ?> <span aria-hidden="true">*</span></label>
            <textarea id="<?php echo esc_attr($uid); ?>-message" name="message" rows="5" required placeholder="<?php esc_attr_e('Tell us about your requirements...', 'premiumhomes'); ?>"></textarea>
        </div>
    <?php else : ?>
        <div class="field">
            <label for="<?php echo esc_attr($uid); ?>-name"><?php esc_html_e('Your name', 'premiumhomes'); ?> <span aria-hidden="true">*</span></label>
            <input id="<?php echo esc_attr($uid); ?>-name" name="name" type="text" value="<?php echo esc_attr($pre['name']); ?>" autocomplete="name" required minlength="2">
        </div>
        <div class="field-row">
            <div class="field">
                <label for="<?php echo esc_attr($uid); ?>-phone"><?php esc_html_e('Phone', 'premiumhomes'); ?> <span aria-hidden="true">*</span></label>
                <input id="<?php echo esc_attr($uid); ?>-phone" name="phone" type="tel" value="<?php echo esc_attr($pre['phone']); ?>" inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX" required>
            </div>
            <div class="field">
                <label for="<?php echo esc_attr($uid); ?>-email"><?php esc_html_e('Email (optional)', 'premiumhomes'); ?></label>
                <input id="<?php echo esc_attr($uid); ?>-email" name="email" type="email" value="<?php echo esc_attr($pre['email']); ?>" autocomplete="email">
            </div>
        </div>
        <div class="field">
            <label for="<?php echo esc_attr($uid); ?>-project"><?php esc_html_e('Interested in', 'premiumhomes'); ?></label>
            <select id="<?php echo esc_attr($uid); ?>-project" name="project">
                <option value=""><?php esc_html_e('Any project / not sure yet', 'premiumhomes'); ?></option>
                <?php foreach (ph_project_options() as $pid => $title) : ?>
                    <option value="<?php echo esc_attr($pid); ?>" <?php selected((int) $a['project'], $pid); ?>><?php echo esc_html($title); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="<?php echo esc_attr($uid); ?>-message"><?php esc_html_e('Message (optional)', 'premiumhomes'); ?></label>
            <textarea id="<?php echo esc_attr($uid); ?>-message" name="message" rows="3" placeholder="<?php esc_attr_e('Preferred size, budget or a good time to call', 'premiumhomes'); ?>"></textarea>
        </div>
    <?php endif; ?>

    <button type="submit" class="btn btn--primary btn--block"><?php if ($contact) {
        echo ph_icon('arrow-right') . ' ';
    } ?><?php echo esc_html($a['button']); ?></button>
    <p class="lead-form__status<?php echo $sent ? ' is-success' : ''; ?>" role="status" aria-live="polite" data-lead-status><?php
        if ($sent) {
            esc_html_e('Thank you! Our team will call you shortly.', 'premiumhomes');
        }
    ?></p>
    <?php if (!$contact) : ?>
        <p class="lead-form__note"><?php esc_html_e('We only use your details to reply to this enquiry.', 'premiumhomes'); ?></p>
    <?php endif; ?>
</form>
