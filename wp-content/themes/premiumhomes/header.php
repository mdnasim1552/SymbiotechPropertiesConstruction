<?php defined('ABSPATH') || exit;
if (is_user_logged_in()) {
    $login_url   = current_user_can('edit_posts') ? admin_url() : ph_account_url('dashboard');
    $login_label = __('My Account', 'premiumhomes');
} else {
    $login_url   = ph_opt_url('ph_login_url') ?: ph_account_url('login');
    $login_label = ph_opt('ph_login_label');
}
?>
<!doctype html>
<html <?php language_attributes(); ?> data-palette="<?php echo esc_attr(ph_palette()); ?>">
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php ph_palette_head(); ?>
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e('Skip to content', 'premiumhomes'); ?></a>

<header class="site-header" data-header>
    <div class="container site-header__inner">
        <a class="brand" href="<?php echo esc_url(home_url('/')); ?>" rel="home">
            <?php if (has_custom_logo()) : ?>
                <?php echo wp_get_attachment_image(get_theme_mod('custom_logo'), 'full', false, ['class' => 'brand__logo', 'alt' => get_bloginfo('name'), 'fetchpriority' => 'high']); ?>
            <?php else : ?>
                <span class="brand__mark" aria-hidden="true"><?php echo ph_icon('building'); ?></span>
                <span class="brand__text"><strong><?php bloginfo('name'); ?></strong></span>
            <?php endif; ?>
        </a>

        <nav class="main-nav" id="main-nav" aria-label="<?php esc_attr_e('Main', 'premiumhomes'); ?>">
            <?php
            wp_nav_menu([
                'theme_location' => 'primary',
                'container'      => false,
                'menu_class'     => 'menu',
                'depth'          => 2,
                'fallback_cb'    => 'ph_menu_fallback',
            ]);
            ?>
            <div class="main-nav__extra">
                <?php if (ph_opt('ph_nature_url')) : ?>
                    <a class="pill-nature" href="<?php echo esc_url(ph_opt('ph_nature_url')); ?>" target="_blank" rel="noopener">🌿 <?php echo esc_html(ph_opt('ph_nature_label')); ?> — <?php esc_html_e('Eco Living', 'premiumhomes'); ?> <span aria-hidden="true">↗</span></a>
                <?php endif; ?>
                <?php if (ph_opt('ph_predictor_url')) : ?>
                    <a class="btn btn--dark btn--block" href="<?php echo esc_url(ph_opt('ph_predictor_url')); ?>" target="_blank" rel="noopener"><?php echo esc_html(ph_opt('ph_predictor_label')); ?></a>
                <?php endif; ?>
                <button type="button" class="btn btn--primary btn--block" data-open-modal="consult"><?php esc_html_e('Book a Consultation', 'premiumhomes'); ?></button>
                <?php if (ph_account_button_on()) : ?>
                    <a class="btn btn--outline btn--block" href="<?php echo esc_url($login_url); ?>"><?php echo esc_html($login_label); ?></a>
                <?php endif; ?>
                <a class="main-nav__hotline" href="<?php echo esc_attr(ph_tel(ph_opt('ph_phone'))); ?>">
                    <span class="feature__icon"><?php echo ph_icon('phone'); ?></span>
                    <span><small><?php esc_html_e('Hotline', 'premiumhomes'); ?></small><strong><?php echo esc_html(ph_opt('ph_phone')); ?></strong></span>
                </a>
                <?php ph_language_switcher('lang-switch lang-switch--block'); ?>
            </div>
        </nav>

        <div class="site-header__actions">
            <?php if (ph_opt('ph_nature_url')) : ?>
                <a class="pill-nature hide-lg" href="<?php echo esc_url(ph_opt('ph_nature_url')); ?>" target="_blank" rel="noopener"><?php echo esc_html(ph_opt('ph_nature_label')); ?> <span aria-hidden="true">↗</span></a>
            <?php endif; ?>
            <?php if (ph_opt('ph_predictor_url')) : ?>
                <a class="btn-predictor hide-lg" href="<?php echo esc_url(ph_opt('ph_predictor_url')); ?>" target="_blank" rel="noopener"><?php echo esc_html(ph_opt('ph_predictor_label')); ?></a>
            <?php endif; ?>
            <?php if (ph_account_button_on()) : ?>
                <a class="btn-login hide-lg" href="<?php echo esc_url($login_url); ?>"><?php echo esc_html($login_label); ?></a>
            <?php endif; ?>
            <?php ph_language_switcher('lang-switch lang-switch--header hide-lg', true); ?>
            <?php ph_palette_picker(); ?>
            <button type="button" class="icon-btn nav-toggle" aria-controls="main-nav" aria-expanded="false" aria-label="<?php esc_attr_e('Open menu', 'premiumhomes'); ?>" data-nav-toggle>
                <span class="nav-toggle__open"><?php echo ph_icon('menu'); ?></span>
                <span class="nav-toggle__close"><?php echo ph_icon('close'); ?></span>
            </button>
        </div>
    </div>
</header>

<main id="main" class="site-main">
