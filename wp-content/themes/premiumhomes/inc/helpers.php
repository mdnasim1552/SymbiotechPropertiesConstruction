<?php
/**
 * Small helpers used across templates.
 */

defined('ABSPATH') || exit;

/** Cache-busting version for theme assets (file modified time). */
function ph_asset_ver(string $rel): string
{
    $file = PH_DIR . '/' . $rel;
    return file_exists($file) ? (string) filemtime($file) : PH_VER;
}

/** Default values for Customizer settings. */
function ph_defaults(): array
{
    return [
        'ph_phone'        => '+880 1333-321333',
        'ph_whatsapp'     => '+8801333321333',
        'ph_email'        => 'info@symbiotechgroup.com',
        'ph_address'      => '1052/1 Shopno Bilash Tower (A1), Nayagaon, Ghatarchar, Keraniganj, Dhaka-1312',
        'ph_hours'        => '',
        'ph_lead_email'   => '',
        'ph_facebook'     => 'https://www.facebook.com/symbiotech.spc',
        'ph_linkedin'     => '',
        'ph_youtube'      => '',
        'ph_instagram'    => '',

        // Member Portal → Support & Inquiries
        'ph_support_phone'  => '+880 1725-414373',
        'ph_support_hours'  => '',
        'ph_support_office' => 'Ghatarchar, Keraniganj, Dhaka-1312',

        // Header buttons
        'ph_nature_label'    => '',
        'ph_nature_url'      => '',   // empty = button hidden
        'ph_predictor_label' => 'Property Price Predictor Ai',
        'ph_predictor_url'   => '',   // empty = button hidden
        'ph_login_label'     => 'Login',
        'ph_login_url'       => '',

        // Homepage
        'ph_intro_title'  => 'YOUR DREAM HOME AWAITS',
        'ph_marquee_rows' => '2',
        'ph_intro_text'   => 'Symbiotech Properties and Construction BD is a visionary real estate company dedicated to creating modern, community-focused living spaces. With a commitment to affordability, transparency, and smart innovation, we design homes where families feel secure, connected, and proud to belong.',
        'ph_find_title'   => 'FIND WHERE YOU WANT TO LIVE',
        'ph_find_text'    => "Symbiotech's vast range of developments are ongoing. Your home is a place that enlivens you. With all that Dhaka has to offer, choose a community that fits your lifestyle.",
        'ph_stat1_num'    => '6',
        'ph_stat1_label'  => 'Projects',
        'ph_stat2_num'    => '4',
        'ph_stat2_label'  => 'Ongoing projects',
        'ph_stat3_num'    => '1',
        'ph_stat3_label'  => 'Completed project',
        'ph_stat4_num'    => '10K+',
        'ph_stat4_label'  => 'Facebook followers',
        'ph_progress_title' => 'PROGRESS OF OUR PROJECTS',
        'ph_progress_text'  => 'Rest Assured, check everything in live to make yourself comfortable',
        'ph_progress1_title' => 'Virtual Tour',
        'ph_progress1_sub'   => 'Live Now Checkout Now!',
        'ph_progress1_url'   => '/project-progress/',
        'ph_progress2_title' => 'See Our Progress',
        'ph_progress2_sub'   => 'See Our Progress',
        'ph_progress2_url'   => 'https://www.facebook.com/symbiotech.spc',
        'ph_progress3_title' => 'Project Map',
        'ph_progress3_sub'   => 'Coming Soon',
        'ph_progress3_url'   => '',
        'ph_cta_title'    => 'Ready to Find Your Dream Home?',
        'ph_cta_text'     => 'Let our experienced team guide you through every step of your real estate journey.',
        'ph_cta_button'   => 'Schedule a Consultation',

        // Footer
        'ph_footer_text'  => 'Building Stronger Communities Through Care, Commitment and Purpose.',
        'ph_quickmenu_title'  => 'Quick Menu',
        'ph_phone_label'      => 'Mobile:',
        'ph_newsletter_title' => 'Stay Connected',
        'ph_newsletter_placeholder' => 'Enter Your Email Address',
        'ph_newsletter_button' => 'Join Us',
        'ph_feedback_url' => '',
        'ph_newsletter_text' => 'Stay Connected with Our Latest News, Updates and Developments.',
        'ph_copyright'       => '',
        'ph_app_title'    => 'Mobile App',
        'ph_app_text'     => 'Get Your Own Home Through Us',
        'ph_app_cta'      => 'Get It On App Stores Now!',
        'ph_play_store'   => '',
        'ph_app_store'    => '',
    ];
}

/** Customizer settings whose text differs per language (translated in Languages → Translations). */
function ph_translatable_opts(): array
{
    return [
        'ph_address', 'ph_hours', 'ph_intro_title', 'ph_intro_text', 'ph_community_title', 'ph_blog_title', 'ph_blog_text',
        'ph_stat1_num', 'ph_stat1_label', 'ph_stat2_num', 'ph_stat2_label',
        'ph_stat3_num', 'ph_stat3_label', 'ph_stat4_num', 'ph_stat4_label',
        'ph_nature_label', 'ph_predictor_label', 'ph_login_label',
        'ph_find_title', 'ph_find_text', 'ph_progress_title', 'ph_progress_text',
        'ph_progress1_title', 'ph_progress1_sub', 'ph_progress2_title', 'ph_progress2_sub', 'ph_progress3_title', 'ph_progress3_sub',
        'ph_cta_title', 'ph_cta_text', 'ph_cta_button',
        'ph_footer_text', 'ph_newsletter_text', 'ph_quickmenu_title', 'ph_phone_label', 'ph_newsletter_title', 'ph_newsletter_placeholder', 'ph_newsletter_button', 'ph_copyright', 'ph_app_title', 'ph_app_text', 'ph_app_cta',
        'ph_support_hours', 'ph_support_office',
    ];
}

/** Read a Customizer setting with its default (translated when Polylang is active). */
function ph_opt(string $key): string
{
    $defaults = ph_defaults();
    $value = (string) get_theme_mod($key, $defaults[$key] ?? '');
    if ($value !== '' && function_exists('pll__') && in_array($key, ph_translatable_opts(), true)) {
        $value = pll__($value);
    }
    return $value;
}

/** Image attachment ID stored in a Customizer setting. */
function ph_opt_image(string $key): int
{
    return (int) get_theme_mod($key, 0);
}

/** A Customizer link: "/path/" is made relative to the site (and current language), full URLs stay as they are. */
function ph_opt_url(string $key): string
{
    $url = trim(ph_opt($key));
    if ($url === '') {
        return '';
    }
    if (str_starts_with($url, '/')) {
        $page = get_page_by_path(trim($url, '/'));
        return $page ? get_permalink(ph_tr_id($page->ID)) : home_url($url);
    }
    return $url;
}

/** Hero slides (attachment IDs) set in the Customizer. */
function ph_hero_slides(): array
{
    $ids = [];
    for ($i = 1; $i <= 6; $i++) {
        $id = ph_opt_image("ph_slide_$i");
        if ($id && wp_attachment_is_image($id)) {
            $ids[] = $id;
        }
    }
    return $ids;
}

/** YouTube video ID of a review. */
function ph_review_video(?int $id = null): string
{
    return ph_youtube_id(ph_meta('ph_video', $id));
}

/** True when the current page is in Bangla. */
function ph_is_bn(): bool
{
    return str_starts_with(determine_locale(), 'bn');
}

/** Convert 0-9 to Bangla digits on Bangla pages. */
function ph_num($text): string
{
    $text = (string) $text;
    return ph_is_bn() ? strtr($text, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']) : $text;
}

/** Translation of a post into the current language (Polylang), or the post itself. */
function ph_tr_id(int $id): int
{
    if ($id && function_exists('pll_get_post')) {
        $tr = pll_get_post($id);
        if ($tr) {
            return (int) $tr;
        }
    }
    return $id;
}

/** EN | বাংলা switcher. */
function ph_language_switcher(string $class = 'lang-switch', bool $compact = false): void
{
    if (!function_exists('pll_the_languages') || !ph_language_switcher_on()) {
        return;
    }
    $langs = pll_the_languages(['raw' => 1, 'hide_if_empty' => 0, 'hide_if_no_translation' => 0]);
    if (!is_array($langs) || count($langs) < 2) {
        return;
    }
    $labels = ['en' => 'EN', 'bn' => 'বাংলা'];
    echo '<ul class="' . esc_attr($class) . '" aria-label="' . esc_attr__('Language', 'premiumhomes') . '">';
    foreach ($langs as $lang) {
        $label = $labels[$lang['slug']] ?? strtoupper($lang['slug']);
        if (!empty($lang['current_lang'])) {
            if ($compact) {
                continue; // compact: only offer the other language
            }
            printf('<li><span aria-current="true" lang="%s">%s</span></li>', esc_attr($lang['locale']), esc_html($label));
        } else {
            printf('<li><a href="%s" lang="%s" hreflang="%s">%s</a></li>', esc_url($lang['url']), esc_attr($lang['locale']), esc_attr($lang['slug']), esc_html($label));
        }
    }
    echo '</ul>';
}

function ph_meta(string $key, ?int $id = null): string
{
    return (string) get_post_meta($id ?: get_the_ID(), $key, true);
}

/** Attachment IDs stored as a comma list (gallery fields). */
function ph_ids(string $key, ?int $id = null): array
{
    return array_values(array_filter(array_map('absint', explode(',', ph_meta($key, $id)))));
}

/** Non-empty lines of a textarea field. */
function ph_lines(string $key, ?int $id = null): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', ph_meta($key, $id)))));
}

/** Bangladeshi price format: Cr / Lac. */
function ph_price($amount): string
{
    $amount = (float) $amount;
    if ($amount <= 0) {
        return '';
    }
    if ($amount >= 10000000) {
        $value = rtrim(rtrim(number_format($amount / 10000000, 2), '0'), '.');
        return '৳ ' . ph_num($value) . ' ' . __('Cr', 'premiumhomes');
    }
    if ($amount >= 100000) {
        $value = rtrim(rtrim(number_format($amount / 100000, 2), '0'), '.');
        return '৳ ' . ph_num($value) . ' ' . __('Lac', 'premiumhomes');
    }
    return '৳ ' . ph_num(number_format($amount));
}

/**
 * Price shown to visitors: the "price range" text if set (e.g. "1 Crore - 2 Crore BDT"),
 * otherwise the starting price. Bangla pages get Bangla words and digits.
 */
function ph_price_text(?int $id = null): string
{
    $range = trim(ph_meta('ph_price_range', $id));
    if ($range === '') {
        $from = ph_price(ph_meta('ph_price_from', $id));
        /* translators: %s: price */
        return $from ? sprintf(__('From %s', 'premiumhomes'), $from) : '';
    }
    if (!ph_is_bn()) {
        return $range;
    }
    $t = preg_replace('/\s*BDT\s*$/i', '', $range);
    $t = str_ireplace(['Crore', 'Lakh', 'Lac'], ['কোটি', 'লাখ', 'লাখ'], $t);
    if (preg_match('/^Under\s+(.+)$/i', $t, $m)) {
        $t = $m[1] . ' টাকার কম';
    } elseif (preg_match('/^Above\s+(.+)$/i', $t, $m)) {
        $t = $m[1] . ' টাকার বেশি';
    } else {
        $t = str_replace(' - ', ' – ', $t) . ' টাকা';
    }
    return ph_num($t);
}

/** Unit list from the "Available units" field: name | sqft | beds | baths | balconies | facing | status. */
function ph_unit_mix(?int $id = null): array
{
    $units = [];
    foreach (ph_lines('ph_unit_mix', $id) as $line) {
        $p = array_map('trim', explode('|', $line));
        if ($p[0] === '') {
            continue;
        }
        $units[] = [
            'name'    => $p[0],
            'size'    => $p[1] ?? '',
            'beds'    => $p[2] ?? '',
            'baths'   => $p[3] ?? '',
            'balcony' => $p[4] ?? '',
            'facing'  => $p[5] ?? '',
            'status'  => $p[6] ?? '',
        ];
    }
    return $units;
}

/** Short label for a unit, e.g. "Unit A · 1,930 sqft". */
function ph_unit_label(array $u): string
{
    $size = str_replace(',', '', $u['size']);
    $parts = [$u['name']];
    if ($u['size'] !== '') {
        $parts[] = ph_num(is_numeric($size) ? number_format((float) $size) : $u['size']) . ' ' . __('sqft', 'premiumhomes');
    }
    return implode(' · ', $parts);
}

function ph_first_term(string $taxonomy, ?int $id = null): ?WP_Term
{
    $terms = get_the_terms($id ?: get_the_ID(), $taxonomy);
    return (is_array($terms) && $terms) ? $terms[0] : null;
}

/** Language-neutral key of a term, e.g. "ongoing" for both "ongoing" and "ongoing-bn" (used for badge colours). */
function ph_term_key(WP_Term $term): string
{
    return (string) preg_replace('/-(bn|en)$/', '', $term->slug);
}

/** Project statuses in a logical order (Ongoing, Upcoming, Ready, Completed, then any others). */
function ph_status_terms(bool $hide_empty = true): array
{
    $terms = get_terms(['taxonomy' => 'project_status', 'hide_empty' => $hide_empty]);
    if (is_wp_error($terms)) {
        return [];
    }
    $order = ['ongoing', 'upcoming', 'ready', 'sold-out', 'completed'];
    usort($terms, function ($a, $b) use ($order) {
        $ia = array_search(ph_term_key($a), $order, true);
        $ib = array_search(ph_term_key($b), $order, true);
        return ($ia === false ? 99 : $ia) <=> ($ib === false ? 99 : $ib) ?: strcmp($a->name, $b->name);
    });
    return $terms;
}

function ph_tel(string $phone): string
{
    return 'tel:' . preg_replace('/[^0-9+]/', '', $phone);
}

function ph_whatsapp_url(string $text = ''): string
{
    $url = 'https://wa.me/' . preg_replace('/\D/', '', ph_opt('ph_whatsapp'));
    return $text !== '' ? $url . '?text=' . rawurlencode($text) : $url;
}

function ph_youtube_id(string $url): string
{
    if (preg_match('~(?:youtu\.be/|v=|embed/|shorts/)([A-Za-z0-9_-]{11})~', $url, $m)) {
        return $m[1];
    }
    return '';
}

function ph_map_src(string $query): string
{
    return 'https://www.google.com/maps?q=' . rawurlencode($query) . '&output=embed';
}

/** URL of a page by its slug, or home if missing. */
function ph_page_url(string $slug): string
{
    $page = get_page_by_path($slug);
    return $page ? get_permalink(ph_tr_id($page->ID)) : home_url('/');
}

/** Featured image, or a branded placeholder when the post has none. */
function ph_thumb(int $id, string $size = 'ph-card', array $attr = []): string
{
    if (has_post_thumbnail($id)) {
        return get_the_post_thumbnail($id, $size, $attr + ['loading' => 'lazy']);
    }
    return '<div class="ph-placeholder" aria-hidden="true">' . ph_icon('building') . '</div>';
}

/** id => title list of published projects (for the enquiry form). */
function ph_project_options(): array
{
    static $options = null;
    if ($options === null) {
        $options = [];
        $ids = get_posts([
            'post_type'      => 'project',
            'posts_per_page' => 200,
            'orderby'        => 'title',
            'order'          => 'ASC',
            'fields'         => 'ids',
            'no_found_rows'  => true,
        ]);
        foreach ($ids as $pid) {
            $options[$pid] = get_the_title($pid);
        }
    }
    return $options;
}

/** Social links from the Customizer. */
function ph_social_links(string $class = 'social'): void
{
    $links = [
        'facebook'  => ph_opt('ph_facebook'),
        'linkedin'  => ph_opt('ph_linkedin'),
        'youtube'   => ph_opt('ph_youtube'),
        'instagram' => ph_opt('ph_instagram'),
    ];
    $links = array_filter($links);
    if (!$links) {
        return;
    }
    echo '<ul class="' . esc_attr($class) . '">';
    foreach ($links as $network => $url) {
        printf(
            '<li><a href="%s" target="_blank" rel="noopener" aria-label="%s">%s</a></li>',
            esc_url($url),
            esc_attr(ucfirst($network)),
            ph_icon($network) // phpcs:ignore -- trusted SVG
        );
    }
    echo '</ul>';
}

/** Menu fallback used until a menu is assigned in Appearance → Menus. */
function ph_menu_fallback(array $args = []): void
{
    $items = [
        [__('Home', 'premiumhomes'), home_url('/')],
        [__('Projects', 'premiumhomes'), get_post_type_archive_link('project') ?: home_url('/projects/')],
        [__('About', 'premiumhomes'), ph_page_url('about')],
        [__('Team', 'premiumhomes'), ph_page_url('team')],
        ph_section_on('blog') ? [__('Blog', 'premiumhomes'), ph_page_url('blog')] : null,
        ph_section_on('reviews') ? [__('Reviews', 'premiumhomes'), ph_page_url('reviews')] : null,
        ph_section_on('faq') ? [__('FAQ', 'premiumhomes'), ph_page_url('faq')] : null,
        [__('Contact', 'premiumhomes'), ph_page_url('contact')],
    ];
    echo '<ul class="' . esc_attr($args['menu_class'] ?? 'menu') . '">';
    foreach (array_filter($items) as [$label, $url]) {
        printf('<li class="menu-item"><a href="%s">%s</a></li>', esc_url($url), esc_html($label));
    }
    echo '</ul>';
}

/** Minimal breadcrumb trail. */
function ph_breadcrumbs(array $trail): void
{
    echo '<nav class="breadcrumbs" aria-label="' . esc_attr__('Breadcrumb', 'premiumhomes') . '"><ol>';
    printf('<li><a href="%s">%s</a></li>', esc_url(home_url('/')), esc_html__('Home', 'premiumhomes'));
    foreach ($trail as $label => $url) {
        if ($url) {
            printf('<li><a href="%s">%s</a></li>', esc_url($url), esc_html($label));
        } else {
            printf('<li aria-current="page">%s</li>', esc_html($label));
        }
    }
    echo '</ol></nav>';
}

/** Approximate reading time in minutes. */
function ph_reading_time(?int $id = null): int
{
    $words = str_word_count(wp_strip_all_tags(get_post_field('post_content', $id ?: get_the_ID())));
    return max(1, (int) ceil($words / 220));
}

/** Inline SVG icon set (stroke icons, inherit currentColor). */
function ph_icon(string $name, string $class = ''): string
{
    static $paths = [
        'phone'       => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/>',
        'mail'        => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 6-10 7L2 6"/>',
        'pin'         => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>',
        'heart'       => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>',
        'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'arrow-left'  => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'building'    => '<path d="M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16M16 9h2a2 2 0 0 1 2 2v10M2 21h20M8 7h4M8 11h4M8 15h4"/>',
        'bed'         => '<path d="M2 18V6M2 12h18a2 2 0 0 1 2 2v4M2 18h20M6 12V9h5v3"/>',
        'area'        => '<path d="M3 9V3h6M21 9V3h-6M3 15v6h6M21 15v6h-6"/>',
        'layers'      => '<path d="m12 2 10 5-10 5L2 7z"/><path d="m2 17 10 5 10-5M2 12l10 5 10-5"/>',
        'calendar'    => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'check'       => '<path d="M20 6 9 17l-5-5"/>',
        'play'        => '<path d="M8 5v14l11-7z" fill="currentColor"/>',
        'menu'        => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'close'       => '<path d="M18 6 6 18M6 6l12 12"/>',
        'search'      => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'star'        => '<path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/>',
        'clock'       => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'shield'      => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
        'tag'         => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8z"/><circle cx="7" cy="7" r="1.5"/>',
        'users'       => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
        'key'         => '<circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6M15.5 7.5l3 3L22 7l-3-3"/>',
        'lock'        => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'eye'         => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'user'        => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'logout'      => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'quote'       => '<path d="M3 21c3 0 7-1 7-8V5H3v8h4c0 4-2 5-4 5zM14 21c3 0 7-1 7-8V5h-7v8h4c0 4-2 5-4 5z"/>',
        'whatsapp'    => '<path d="M21 11.5a8.4 8.4 0 0 1-12.4 7.4L3 21l2.1-5.4A8.4 8.4 0 1 1 21 11.5z"/><path d="M8.5 8.8c.2 2.8 3.5 6.2 6.7 6.6l1.3-1.5-2-1.1-.9.8c-1.1-.5-2.2-1.6-2.7-2.7l.8-.9-1.1-2z"/>',
        'facebook'    => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
        'linkedin'    => '<path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-4 0v7h-4v-7a6 6 0 0 1 6-6zM2 9h4v12H2z"/><circle cx="4" cy="4" r="2"/>',
        'youtube'     => '<path d="M22.5 6.4a2.8 2.8 0 0 0-2-2C18.9 4 12 4 12 4s-6.9 0-8.5.4a2.8 2.8 0 0 0-2 2A29 29 0 0 0 1 12a29 29 0 0 0 .5 5.6 2.8 2.8 0 0 0 2 2C5.1 20 12 20 12 20s6.9 0 8.5-.4a2.8 2.8 0 0 0 2-2A29 29 0 0 0 23 12a29 29 0 0 0-.5-5.6z"/><path d="m9.8 15.5 5.7-3.5-5.7-3.5z"/>',
        'instagram'   => '<rect x="2" y="2" width="20" height="20" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".5"/>',
    ];
    if (!isset($paths[$name])) {
        return '';
    }
    return '<svg class="icon icon-' . esc_attr($name) . ($class ? ' ' . esc_attr($class) : '') . '" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[$name] . '</svg>';
}

/* ---------- Colour palettes ---------- */

/** Palettes visitors can pick in the header: slug => [label, main colour, accent colour]. CSS lives in main.css. */
function ph_palettes(): array
{
    return [
        'symbiotech' => [__('Symbiotech Blue', 'premiumhomes'), '#0b3d91', '#f28c1b'],
        'green'      => [__('Classic Green', 'premiumhomes'), '#065e33', '#16a34a'],
        'teal'       => [__('Ocean Teal', 'premiumhomes'), '#0f766e', '#f59e0b'],
        'purple'     => [__('Royal Purple', 'premiumhomes'), '#5b21b6', '#db2777'],
        'maroon'     => [__('Maroon & Gold', 'premiumhomes'), '#8b1e1e', '#c99712'],
        'charcoal'   => [__('Charcoal', 'premiumhomes'), '#262b33', '#f97316'],
    ];
}

/** The site's default palette (Appearance → Customize → Colours). */
function ph_palette(): string
{
    $p = (string) get_theme_mod('ph_palette', 'symbiotech');
    return isset(ph_palettes()[$p]) ? $p : 'symbiotech';
}

/** Is the colour button shown in the header? (Appearance → Customize → Theme colours) */
function ph_palette_picker_on(): bool
{
    return (bool) get_theme_mod('ph_palette_picker', true);
}

/** <meta theme-color> plus a tiny script that applies the visitor's saved palette before the page paints. */
function ph_palette_head(): void
{
    $palettes = ph_palettes();
    $colors   = array_map(fn($p) => $p[1], $palettes);
    printf('<meta name="theme-color" content="%s">' . "\n", esc_attr($colors[ph_palette()]));
    if (!ph_palette_picker_on()) {
        return; // no colour button: everyone sees the default palette, earlier choices are ignored
    }
    echo '<script>(function(){try{var c=' . wp_json_encode($colors) . ',p=localStorage.getItem("ph_palette");'
        . 'if(p&&c[p]){document.documentElement.setAttribute("data-palette",p);document.querySelector(\'meta[name="theme-color"]\').content=c[p];}}catch(e){}})();</script>' . "\n";
}

/** The colour picker button shown in the header. */
function ph_palette_picker(string $class = ''): void
{
    if (!ph_palette_picker_on()) {
        return;
    }
    $current = ph_palette();
    ?>
    <div class="palette-picker <?php echo esc_attr($class); ?>" data-palette-picker>
        <button type="button" class="palette-picker__toggle" aria-expanded="false" aria-haspopup="true" aria-label="<?php esc_attr_e('Theme colour', 'premiumhomes'); ?>" title="<?php esc_attr_e('Theme colour', 'premiumhomes'); ?>">
            <span class="palette-picker__dot" aria-hidden="true"></span>
        </button>
        <div class="palette-picker__menu" role="menu" hidden>
            <p class="palette-picker__title"><?php esc_html_e('Theme colour', 'premiumhomes'); ?></p>
            <?php foreach (ph_palettes() as $slug => [$label, $main, $accent]) : ?>
                <button type="button" class="palette-picker__item" role="menuitemradio" aria-checked="<?php echo $slug === $current ? 'true' : 'false'; ?>" data-palette-set="<?php echo esc_attr($slug); ?>" data-color="<?php echo esc_attr($main); ?>">
                    <span class="palette-picker__swatch" style="--sw-a:<?php echo esc_attr($main); ?>;--sw-b:<?php echo esc_attr($accent); ?>" aria-hidden="true"></span>
                    <span><?php echo esc_html($label); ?></span>
                </button>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
}
