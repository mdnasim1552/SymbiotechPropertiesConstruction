<?php
/**
 * Show / hide whole site sections (Blog, Reviews, FAQ).
 * Switch them in Appearance → Customize → Premium Homes settings → Show / hide pages.
 * A hidden section disappears from the menus, the homepage and the sitemap, and its pages return "not found".
 * Nothing is deleted: tick the box again and everything comes back.
 */

defined('ABSPATH') || exit;

/** Sections that can be switched off: key => label. */
function ph_sections(): array
{
    return [
        'blog'    => __('Blog', 'premiumhomes'),
        'reviews' => __('Reviews', 'premiumhomes'),
        'faq'     => __('FAQ', 'premiumhomes'),
    ];
}

/** Is this section switched on? */
function ph_section_on(string $key): bool
{
    return (bool) get_theme_mod("ph_show_{$key}", true);
}

/** Homepage blocks that can be hidden (Customize → Show / hide pages). */
function ph_home_sections(): array
{
    return [
        'find'     => __('the "Find where you want to live" block', 'premiumhomes'),
        'featured' => __('the "Featured Properties" block', 'premiumhomes'),
        'reviews'  => __('the "Client Reviews" block', 'premiumhomes'),
        'stats'    => __('the numbers row (happy clients, projects…)', 'premiumhomes'),
        'progress' => __('the "Progress of our projects" block', 'premiumhomes'),
        'cta'      => __('the "Ready to find your dream home?" box', 'premiumhomes'),
    ];
}

/** Is this homepage block switched on? */
function ph_home_section_on(string $key): bool
{
    return (bool) get_theme_mod("ph_home_{$key}", true);
}

/** Is the header's Login / My Account button switched on? */
function ph_account_button_on(): bool
{
    return (bool) get_theme_mod('ph_show_account_btn', true);
}

/** Is the footer's Quick Menu column switched on? */
function ph_footer_menu_on(): bool
{
    return (bool) get_theme_mod('ph_show_footer_menu', true);
}

/** Is the footer's Mobile App block (store buttons) switched on? Off unless ticked. */
function ph_app_band_on(): bool
{
    return (bool) get_theme_mod('ph_show_app_band', false);
}

/** Is the language switcher (English / বাংলা) shown in the header and mobile menu? */
function ph_language_switcher_on(): bool
{
    return (bool) get_theme_mod('ph_show_lang_switch', true);
}

/** Which switchable section a page belongs to (English or Bangla copy), or ''. */
function ph_section_of_page(int $page_id): string
{
    if (!$page_id) {
        return '';
    }
    $blog = (int) get_option('page_for_posts');
    $ids  = function_exists('pll_get_post_translations') ? array_map('intval', pll_get_post_translations($page_id)) : [];
    $ids[] = $page_id;
    if ($blog && in_array($blog, $ids, true)) {
        return 'blog';
    }
    return match (get_page_template_slug($page_id)) {
        'templates/reviews.php' => 'reviews',
        'templates/faq.php'     => 'faq',
        default                 => '',
    };
}

/** Page IDs (all languages) that belong to hidden sections. */
function ph_hidden_page_ids(): array
{
    $hidden = array_filter(array_keys(ph_sections()), fn($k) => !ph_section_on($k));
    if (!$hidden) {
        return [];
    }
    $ids = [];
    $pages = get_posts(['post_type' => 'page', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'lang' => '']);
    foreach ($pages as $id) {
        if (in_array(ph_section_of_page((int) $id), $hidden, true)) {
            $ids[] = (int) $id;
        }
    }
    return $ids;
}

/* Menus: drop links to hidden sections. */
add_filter('wp_nav_menu_objects', function (array $items): array {
    $hidden = ph_hidden_page_ids();
    if (!$hidden) {
        return $items;
    }
    return array_values(array_filter($items, fn($i) => !($i->object === 'page' && in_array((int) $i->object_id, $hidden, true))));
});

/* Pages of a hidden section answer "not found". */
add_action('template_redirect', function () {
    $off = fn($k) => !ph_section_on($k);
    $hide =
        (is_page() && in_array((int) get_queried_object_id(), ph_hidden_page_ids(), true))
        || ($off('blog') && (is_home() || is_singular('post') || is_category() || is_tag() || is_author() || is_date()))
        || ($off('reviews') && is_singular('testimonial'))
        || ($off('faq') && is_singular('faq'));
    if ($hide) {
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
        nocache_headers();
    }
}, 1);

/* Keep hidden sections out of the Yoast sitemap. */
add_filter('wpseo_sitemap_exclude_post_type', function ($exclude, $type) {
    return $exclude
        || ($type === 'post' && !ph_section_on('blog'))
        || ($type === 'testimonial' && !ph_section_on('reviews'))
        || ($type === 'faq' && !ph_section_on('faq'));
}, 10, 2);
add_filter('wpseo_exclude_from_sitemap_by_post_ids', fn($ids) => array_merge((array) $ids, ph_hidden_page_ids()));
add_filter('wpseo_sitemap_exclude_taxonomy', fn($exclude, $tax) => $exclude || (in_array($tax, ['category', 'post_tag'], true) && !ph_section_on('blog')), 10, 2);

/* Customizer switches. */
add_action('customize_register', function (WP_Customize_Manager $wp) {
    $wp->add_section('ph_sections', [
        'title'       => __('Show / hide pages', 'premiumhomes'),
        'description' => __('Untick a section to hide it from the menus, the homepage and search engines. Nothing is deleted; tick it again to bring it back.', 'premiumhomes'),
        'panel'       => 'ph_panel',
        'priority'    => 2,
    ]);
    foreach (ph_sections() as $key => $label) {
        $wp->add_setting("ph_show_{$key}", ['default' => true, 'sanitize_callback' => fn($v) => (bool) $v]);
        $wp->add_control("ph_show_{$key}", [
            /* translators: %s: section name, e.g. Blog */
            'label'   => sprintf(__('Show %s', 'premiumhomes'), $label),
            'section' => 'ph_sections',
            'type'    => 'checkbox',
        ]);
    }
    foreach (ph_home_sections() as $key => $label) {
        $wp->add_setting("ph_home_{$key}", ['default' => true, 'sanitize_callback' => fn($v) => (bool) $v]);
        $wp->add_control("ph_home_{$key}", [
            /* translators: %s: homepage block, e.g. the "Featured Properties" block */
            'label'   => sprintf(__('Show %s on the homepage', 'premiumhomes'), $label),
            'section' => 'ph_sections',
            'type'    => 'checkbox',
        ]);
    }
    $wp->add_setting('ph_show_account_btn', ['default' => true, 'sanitize_callback' => fn($v) => (bool) $v]);
    $wp->add_control('ph_show_account_btn', [
        'label'       => __('Show the Login / My Account button in the header', 'premiumhomes'),
        'description' => __('The account pages keep working at their links; only the header button is hidden.', 'premiumhomes'),
        'section'     => 'ph_sections',
        'type'        => 'checkbox',
    ]);
    $wp->add_setting('ph_show_lang_switch', ['default' => true, 'sanitize_callback' => fn($v) => (bool) $v]);
    $wp->add_control('ph_show_lang_switch', [
        'label'       => __('Show the language switcher (English / বাংলা)', 'premiumhomes'),
        'description' => __('Hides the switcher in the header and the mobile menu. The Bangla pages keep working at their /bn/ links.', 'premiumhomes'),
        'section'     => 'ph_sections',
        'type'        => 'checkbox',
    ]);
    $wp->add_setting('ph_show_footer_menu', ['default' => true, 'sanitize_callback' => fn($v) => (bool) $v]);
    $wp->add_control('ph_show_footer_menu', [
        'label'       => __('Show the Quick Menu in the footer', 'premiumhomes'),
        'description' => __('Its links are edited in Appearance → Menus (Footer menu).', 'premiumhomes'),
        'section'     => 'ph_sections',
        'type'        => 'checkbox',
    ]);
    $wp->add_setting('ph_show_app_band', ['default' => false, 'sanitize_callback' => fn($v) => (bool) $v]);
    $wp->add_control('ph_show_app_band', [
        'label'       => __('Show the Mobile App block in the footer', 'premiumhomes'),
        'description' => __('Its heading, text and store links are set under Premium Homes settings → Footer.', 'premiumhomes'),
        'section'     => 'ph_sections',
        'type'        => 'checkbox',
    ]);
    $wp->add_setting('ph_show_feedback', ['default' => true, 'sanitize_callback' => fn($v) => (bool) $v]);
    $wp->add_control('ph_show_feedback', [
        'label'   => __('Show the "Share your feedback" block in the footer', 'premiumhomes'),
        'section' => 'ph_sections',
        'type'    => 'checkbox',
    ]);
}, 20);
