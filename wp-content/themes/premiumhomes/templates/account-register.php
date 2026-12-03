<?php
/**
 * Template Name: Account – Register
 */
defined('ABSPATH') || exit;

$v = $GLOBALS['ph_auth']['values'] ?? [];
$GLOBALS['ph_auth_panel'] = 'register';
get_header('auth');
?>
<div class="auth__card">
    <h1 class="auth__brand"><a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Symbiotech Properties and Construction BD', 'premiumhomes'); ?></a></h1>
    <p class="auth__sub"><?php esc_html_e('Create your new account', 'premiumhomes'); ?></p>
    <?php get_template_part('template-parts/auth-messages'); ?>
    <form class="auth__form" method="post" novalidate>
        <?php wp_nonce_field('ph_auth_register', '_ph_auth'); ?>
        <div class="hp" aria-hidden="true"><label>Leave this field empty <input type="text" name="ph_hp" value="" tabindex="-1" autocomplete="one-time-code"></label></div>
        <?php get_template_part('template-parts/auth-field', null, ['name' => 'full_name', 'label' => __('Full Name', 'premiumhomes'), 'icon' => 'user', 'placeholder' => __('Enter your full name', 'premiumhomes'), 'value' => $v['name'] ?? '', 'autocomplete' => 'name']); ?>
        <?php get_template_part('template-parts/auth-field', null, ['name' => 'email', 'label' => __('Email Address', 'premiumhomes'), 'type' => 'email', 'icon' => 'mail', 'placeholder' => __('Enter your email', 'premiumhomes'), 'value' => $v['email'] ?? '', 'autocomplete' => 'email']); ?>
        <?php get_template_part('template-parts/auth-field', null, ['name' => 'phone', 'label' => __('Phone Number', 'premiumhomes'), 'type' => 'tel', 'icon' => 'phone', 'placeholder' => __('e.g. +880 1712-345678', 'premiumhomes'), 'value' => $v['phone'] ?? '', 'autocomplete' => 'tel']); ?>
        <?php get_template_part('template-parts/auth-field', null, ['name' => 'password', 'label' => __('Password', 'premiumhomes'), 'type' => 'password', 'icon' => 'lock', 'placeholder' => __('Enter password (min 8 characters)', 'premiumhomes'), 'autocomplete' => 'new-password']); ?>
        <button type="submit" class="auth__submit"><?php esc_html_e('Sign Up', 'premiumhomes'); ?> <?php echo ph_icon('arrow-right'); ?></button>
    </form>
    <p class="auth__alt"><?php esc_html_e('Already have an account?', 'premiumhomes'); ?> <a href="<?php echo esc_url(ph_account_url('login')); ?>"><?php esc_html_e('Login', 'premiumhomes'); ?></a></p>
    <p class="auth__home"><a href="<?php echo esc_url(home_url('/')); ?>"><?php echo ph_icon('arrow-left'); ?> <?php esc_html_e('Back to website', 'premiumhomes'); ?></a></p>
</div>
<?php get_footer('auth');
