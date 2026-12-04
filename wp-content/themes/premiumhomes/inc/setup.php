<?php
/**
 * Theme supports, assets, query tweaks, structured data.
 */

defined('ABSPATH') || exit;

add_action('after_setup_theme', function () {
    load_theme_textdomain('premiumhomes', PH_DIR . '/languages');

    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('responsive-embeds');
    add_theme_support('custom-logo', [
        'height'      => 80,
        'width'       => 260,
        'flex-width'  => true,
        'flex-height' => true,
    ]);
    add_theme_support('html5', ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script']);

    add_image_size('ph-card', 720, 540, true);
    add_image_size('ph-hero', 1920, 1000, true);

    register_nav_menus([
        'primary' => __('Primary menu', 'premiumhomes'),
        'footer'  => __('Footer menu', 'premiumhomes'),
    ]);
});

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style(
        'ph-fonts',
        'https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Rubik:wght@400;500;600;700&display=swap',
        [],
        null
    );
    wp_enqueue_style('ph-main', PH_URI . '/assets/css/main.css', [], ph_asset_ver('assets/css/main.css'));

    wp_enqueue_script('ph-main', PH_URI . '/assets/js/main.js', [], ph_asset_ver('assets/js/main.js'), [
        'in_footer' => true,
        'strategy'  => 'defer',
    ]);
    wp_localize_script('ph-main', 'PH', [
        'ajax'  => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('ph_public'),
        'i18n'  => [
            'sending'       => __('Sending…', 'premiumhomes'),
            'error'         => __('Something went wrong. Please call us instead.', 'premiumhomes'),
            'emptyWishlist' => __('Your wishlist is empty. Tap the heart on any project to save it here.', 'premiumhomes'),
            'aboutUnit'     => __('Enquiring about:', 'premiumhomes'),
            'saved'         => __('Saved to wishlist', 'premiumhomes'),
            'save'          => __('Save to wishlist', 'premiumhomes'),
            'nameRequired'  => __('Please enter your name.', 'premiumhomes'),
            'phoneInvalid'  => __('Please enter a valid phone number.', 'premiumhomes'),
            'emailInvalid'  => __('Please enter a valid email address.', 'premiumhomes'),
            'slide'         => __('Slide', 'premiumhomes'),
        ],
        'lang'  => ph_current_lang(),
        'loggedIn' => is_user_logged_in() && !current_user_can('edit_posts'),
    ]);
});

add_action('wp_head', function () {
    echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
}, 1);

add_action('admin_enqueue_scripts', function (string $hook) {
    $screen = get_current_screen();
    if (!$screen || !in_array($hook, ['post.php', 'post-new.php'], true)) {
        return;
    }
    if (!in_array($screen->post_type, ['project', 'team_member', 'testimonial', 'ph_lead', 'page'], true)) {
        return;
    }
    wp_enqueue_media();
    wp_enqueue_script('ph-admin', PH_URI . '/assets/js/admin.js', ['jquery'], ph_asset_ver('assets/js/admin.js'), true);
    wp_enqueue_style('ph-admin', PH_URI . '/assets/css/admin.css', [], ph_asset_ver('assets/css/admin.css'));
});

/* Use the projects archive template for project taxonomy pages too. */
add_filter('template_include', function (string $template) {
    if (is_tax(['project_status', 'project_location', 'project_type'])) {
        $archive = locate_template('archive-project.php');
        if ($archive) {
            return $archive;
        }
    }
    return $template;
});

/* Project archive: filters from the query string + sorting. */
add_action('pre_get_posts', function (WP_Query $q) {
    if (is_admin() || !$q->is_main_query()) {
        return;
    }
    if (!$q->is_post_type_archive('project') && !$q->is_tax(['project_status', 'project_location', 'project_type'])) {
        return;
    }

    $q->set('posts_per_page', 12);

    $tax_query = [];
    foreach (['location' => 'project_location', 'status' => 'project_status', 'type' => 'project_type'] as $param => $taxonomy) {
        $value = isset($_GET[$param]) ? sanitize_title(wp_unslash($_GET[$param])) : ''; // phpcs:ignore WordPress.Security.NonceVerification
        if ($value !== '') {
            $tax_query[] = ['taxonomy' => $taxonomy, 'field' => 'slug', 'terms' => $value];
        }
    }
    if ($tax_query) {
        $q->set('tax_query', array_merge((array) $q->get('tax_query'), $tax_query));
    }

    $keyword = isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification
    if ($keyword !== '') {
        $q->set('s', $keyword);
    }

    $sort = isset($_GET['sort']) ? sanitize_key($_GET['sort']) : ''; // phpcs:ignore WordPress.Security.NonceVerification
    if (in_array($sort, ['price_asc', 'price_desc'], true)) {
        // Keep projects without a price (sorted last via the NOT EXISTS clause).
        $q->set('meta_query', [
            'relation' => 'OR',
            'price'    => ['key' => 'ph_price_from', 'type' => 'NUMERIC', 'compare' => 'EXISTS'],
            'noprice'  => ['key' => 'ph_price_from', 'compare' => 'NOT EXISTS'],
        ]);
        $q->set('orderby', ['price' => $sort === 'price_asc' ? 'ASC' : 'DESC', 'title' => 'ASC']);
    } elseif ($sort === 'name') {
        $q->set('orderby', 'title');
        $q->set('order', 'ASC');
    } else {
        $q->set('orderby', ['menu_order' => 'ASC', 'date' => 'DESC']);
    }
});

add_filter('excerpt_length', fn() => 24);
add_filter('excerpt_more', fn() => '…');

/* Add a class for Bangla so the font stack can switch. */
add_filter('body_class', function (array $classes) {
    if (str_starts_with(get_locale(), 'bn')) {
        $classes[] = 'lang-bn';
    }
    return $classes;
});

/* Organization structured data on the home page (Yoast SEO outputs it instead when active). */
add_action('wp_head', function () {
    if (!is_front_page() || defined('WPSEO_VERSION')) {
        return;
    }
    $data = [
        '@context'  => 'https://schema.org',
        '@type'     => 'RealEstateAgent',
        'name'      => get_bloginfo('name'),
        'url'       => home_url('/'),
        'telephone' => ph_opt('ph_phone'),
        'email'     => ph_opt('ph_email'),
        'address'   => ph_opt('ph_address'),
        'sameAs'    => array_values(array_filter([ph_opt('ph_facebook'), ph_opt('ph_linkedin'), ph_opt('ph_youtube'), ph_opt('ph_instagram')])),
    ];
    $logo_id = get_theme_mod('custom_logo');
    if ($logo_id) {
        $data['logo'] = wp_get_attachment_image_url($logo_id, 'full');
    }
    echo '<script type="application/ld+json">' . wp_json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
});

/* The .htaccess in git works in any folder; keep WordPress from replacing it with a folder-specific copy. */
add_filter('flush_rewrite_rules_hard', '__return_false');

/* Theme activation: register types, then flush permalinks. */
add_action('after_switch_theme', function () {
    ph_register_content_types();
    flush_rewrite_rules();
});
