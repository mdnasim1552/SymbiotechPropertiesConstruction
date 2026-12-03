<?php
/**
 * Template Name: Account – Login
 */
defined('ABSPATH') || exit;

$v = $GLOBALS['ph_auth']['values'] ?? [];
$notice = isset($_GET['reset']) ? __('Your password has been reset. Please log in.', 'premiumhomes') : ''; // phpcs:ignore
get_header('auth');
?>
<div class="auth__card">
    <h1 class="auth__brand"><a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Symbiotech Properties and Construction BD', 'premiumhomes'); ?></a></h1>
    <p class="auth__sub"><?php esc_html_e('Login to your account', 'premiumhomes'); ?></p>
    <?php get_template_part('template-parts/auth-messages', null, ['notice' => $notice]); ?>
    <form class="auth__form" method="post" novalidate>
        <?php wp_nonce_field('ph_auth_login', '_ph_auth'); ?>
        <?php get_template_part('template-parts/auth-field', null, ['name' => 'email', 'label' => __('Email Address', 'premiumhomes'), 'type' => 'email', 'icon' => 'mail', 'placeholder' => __('user email', 'premiumhomes'), 'value' => $v['email'] ?? '', 'autocomplete' => 'email']); ?>
        <?php get_template_part('template-parts/auth-field', null, ['name' => 'password', 'label' => __('Password', 'premiumhomes'), 'type' => 'password', 'icon' => 'lock', 'placeholder' => __('Enter your password', 'premiumhomes'), 'autocomplete' => 'current-password']); ?>
        <div class="auth__row">
            <label class="auth__check"><input type="checkbox" name="remember" value="1"> <?php esc_html_e('Remember me', 'premiumhomes'); ?></label>
            <a href="<?php echo esc_url(ph_account_url('forgot')); ?>"><?php esc_html_e('Forgot password?', 'premiumhomes'); ?></a>
        </div>
        <button type="submit" class="auth__submit"><?php esc_html_e('Login', 'premiumhomes'); ?> <?php echo ph_icon('arrow-right'); ?></button>
    </form>
    <p class="auth__alt"><?php esc_html_e('Don\'t have an account?', 'premiumhomes'); ?> <a href="<?php echo esc_url(ph_account_url('register')); ?>"><?php esc_html_e('Register', 'premiumhomes'); ?></a></p>
    <p class="auth__home"><a href="<?php echo esc_url(home_url('/')); ?>"><?php echo ph_icon('arrow-left'); ?> <?php esc_html_e('Back to website', 'premiumhomes'); ?></a></p>
</div>
<?php get_footer('auth');
