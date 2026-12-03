<?php
/**
 * Create the customer account pages (English + Bangla). Safe to run again.
 *
 *   wp eval-file wp-content/themes/premiumhomes/tools/setup-accounts.php
 */
if (!defined('ABSPATH') || !defined('WP_CLI')) {
    exit;
}
$has_pll = function_exists('pll_set_post_language') && PLL()->model->get_language('bn');

$pages = [
    'account'         => ['Login', 'লগইন', 'templates/account-login.php'],
    'register'        => ['Register', 'নিবন্ধন', 'templates/account-register.php'],
    'forgot-password' => ['Forgot password', 'পাসওয়ার্ড ভুলে গেছেন', 'templates/account-forgot.php'],
    'my-account'      => ['My Account', 'আমার অ্যাকাউন্ট', 'templates/account-dashboard.php'],
];

foreach ($pages as $slug => [$title_en, $title_bn, $tpl]) {
    $en = get_page_by_path($slug);
    $en_id = $en ? $en->ID : wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title_en, 'post_name' => $slug]);
    update_post_meta($en_id, '_wp_page_template', $tpl);
    update_post_meta($en_id, '_yoast_wpseo_meta-robots-noindex', '1');
    if (!$has_pll) {
        continue;
    }
    pll_set_post_language($en_id, 'en');
    $bn_id = (int) pll_get_post($en_id, 'bn');
    if (!$bn_id) {
        $bn_id = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title_bn, 'post_name' => $slug . '-bn']);
    }
    pll_set_post_language($bn_id, 'bn');
    update_post_meta($bn_id, '_wp_page_template', $tpl);
    update_post_meta($bn_id, '_yoast_wpseo_meta-robots-noindex', '1');
    pll_save_post_translations(['en' => $en_id, 'bn' => $bn_id]);
    WP_CLI::log("$title_en → " . get_permalink($en_id));
}

// The Customizer "Login button link" overrides the built-in account page; clear it so Login opens /account/.
remove_theme_mod('ph_login_url');

flush_rewrite_rules();
WP_CLI::success('Account pages ready.');
