<?php
/**
 * Template Name: Account – Forgot password
 */
defined('ABSPATH') || exit;

$key   = isset($_GET['key']) ? sanitize_text_field(wp_unslash($_GET['key'])) : ''; // phpcs:ignore
$login = isset($_GET['login']) ? sanitize_text_field(wp_unslash($_GET['login'])) : ''; // phpcs:ignore
$reset_mode = $key !== '' && $login !== '';
$valid = $reset_mode && !is_wp_error(check_password_reset_key($key, $login));
$v = $GLOBALS['ph_auth']['values'] ?? [];
get_header('auth');
?>
<div class="auth__card">
    <h1 class="auth__brand"><a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Symbiotech Properties and Construction BD', 'premiumhomes'); ?></a></h1>
    <?php if ($reset_mode) : ?>
        <p class="auth__sub"><?php esc_html_e('Choose a new password', 'premiumhomes'); ?></p>
        <?php get_template_part('template-parts/auth-messages'); ?>
        <?php if ($valid) : ?>
            <form class="auth__form" method="post" novalidate>
                <?php wp_nonce_field('ph_auth_reset', '_ph_auth'); ?>
                <?php get_template_part('template-parts/auth-field', null, ['name' => 'password', 'label' => __('New password', 'premiumhomes'), 'type' => 'password', 'icon' => 'lock', 'placeholder' => __('At least 8 characters', 'premiumhomes'), 'autocomplete' => 'new-password']); ?>
                <?php get_template_part('template-parts/auth-field', null, ['name' => 'password2', 'label' => __('Repeat new password', 'premiumhomes'), 'type' => 'password', 'icon' => 'lock', 'autocomplete' => 'new-password']); ?>
                <button type="submit" class="auth__submit"><?php esc_html_e('Save new password', 'premiumhomes'); ?> <?php echo ph_icon('arrow-right'); ?></button>
            </form>
        <?php else : ?>
            <div class="auth-msg auth-msg--error" role="alert"><p><?php esc_html_e('This reset link is invalid or has expired. Please request a new one.', 'premiumhomes'); ?></p></div>
            <a class="auth__submit" href="<?php echo esc_url(ph_account_url('forgot')); ?>"><?php esc_html_e('Request a new link', 'premiumhomes'); ?></a>
        <?php endif; ?>
    <?php else : ?>
        <p class="auth__sub"><?php esc_html_e('Enter your email and we will send you a link to reset your password.', 'premiumhomes'); ?></p>
        <?php get_template_part('template-parts/auth-messages'); ?>
        <form class="auth__form" method="post" novalidate>
            <?php wp_nonce_field('ph_auth_forgot', '_ph_auth'); ?>
            <?php get_template_part('template-parts/auth-field', null, ['name' => 'email', 'label' => __('Email Address', 'premiumhomes'), 'type' => 'email', 'icon' => 'mail', 'placeholder' => __('user email', 'premiumhomes'), 'value' => $v['email'] ?? '', 'autocomplete' => 'email']); ?>
            <button type="submit" class="auth__submit"><?php esc_html_e('Send reset link', 'premiumhomes'); ?> <?php echo ph_icon('arrow-right'); ?></button>
        </form>
    <?php endif; ?>
    <p class="auth__alt"><a href="<?php echo esc_url(ph_account_url('login')); ?>"><?php esc_html_e('Back to login', 'premiumhomes'); ?></a></p>
</div>
<?php get_footer('auth');
