<?php
/**
 * Import the dpremiumhomes.com homepage content: logos, favicon, slider, progress cards,
 * feedback QR, blog posts, video reviews, footer menu and the Company Policies page.
 *
 *   wp eval-file wp-content/themes/premiumhomes/tools/import-dpremiumhomes-home.php
 *
 * Safe to run again (images are reused, posts/reviews matched by source ID).
 */

if (!defined('ABSPATH') || !defined('WP_CLI')) {
    exit;
}
ini_set('memory_limit', '1024M');
set_time_limit(0);

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

const PHH_SITE = 'https://www.dpremiumhomes.com';
const PHH_API  = 'https://api.dpremiumhomes.com/api';
$has_pll = function_exists('pll_set_post_language') && PLL()->model->get_language('bn');

// The feedback QR code is an SVG; allow that one upload type for this run only.
add_filter('upload_mimes', fn($m) => $m + ['svg' => 'image/svg+xml']);
add_filter('wp_check_filetype_and_ext', function ($data, $file, $filename) {
    if (str_ends_with(strtolower($filename), '.svg')) {
        return ['ext' => 'svg', 'type' => 'image/svg+xml', 'proper_filename' => $filename];
    }
    return $data;
}, 10, 3);

function phh_get(string $url): string
{
    $r = wp_remote_get($url, ['timeout' => 60, 'headers' => ['Origin' => PHH_SITE, 'Referer' => PHH_SITE . '/']]);
    if (is_wp_error($r) || wp_remote_retrieve_response_code($r) !== 200) {
        WP_CLI::warning('Fetch failed: ' . $url);
        return '';
    }
    return wp_remote_retrieve_body($r);
}

function phh_image(string $url, string $title): int
{
    $url = trim($url);
    if ($url === '') {
        return 0;
    }
    $found = get_posts(['post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_ph_source_url', 'meta_value' => $url, 'fields' => 'ids', 'posts_per_page' => 1, 'lang' => '']);
    if ($found) {
        return (int) $found[0];
    }
    $tmp = download_url($url, 90);
    if (is_wp_error($tmp)) {
        WP_CLI::warning("Download failed ($url): " . $tmp->get_error_message());
        return 0;
    }
    $name = sanitize_file_name(urldecode(basename(parse_url($url, PHP_URL_PATH))));
    $id = media_handle_sideload(['name' => $name, 'tmp_name' => $tmp], 0, $title);
    if (is_wp_error($id)) {
        @unlink($tmp);
        WP_CLI::warning("Import failed ($url): " . $id->get_error_message());
        return 0;
    }
    update_post_meta($id, '_ph_source_url', $url);
    update_post_meta($id, '_wp_attachment_image_alt', $title);
    return (int) $id;
}

/** Repair text that was saved twice as UTF-8 (e.g. "â€“" instead of "–"). */
function phh_fix(string $s): string
{
    return trim(strtr($s, ['â€“' => '–', 'â€”' => '—', 'â€™' => '’', 'â€˜' => '‘', 'â€œ' => '“', 'â€' => '”', 'Â ' => ' ']));
}

/* ---------- 1. Logos, favicon, QR and section images from their site bundle ---------- */

WP_CLI::log('Reading their site assets…');
$html = phh_get(PHH_SITE . '/');
preg_match('#/assets/index-[^"]+\.js#', $html, $m);
$js = $m ? phh_get(PHH_SITE . $m[0]) : '';
$asset = function (string $pattern) use ($js) {
    return preg_match('#assets/(' . $pattern . ')#', $js, $mm) ? PHH_SITE . '/assets/' . $mm[1] : '';
};
$logo_green = $asset('LOGO%20GREEN-[A-Za-z0-9_-]+\.png') ?: $asset('LOGO GREEN-[A-Za-z0-9_-]+\.png');
$logo_white = $asset('LOGO%20WHITE-[A-Za-z0-9_-]+\.png') ?: $asset('LOGO WHITE-[A-Za-z0-9_-]+\.png');
$qr         = $asset('feedback-qr-[A-Za-z0-9_-]+\.svg');
$prog       = [1 => $asset('1-[A-Za-z0-9_-]+\.webp'), 2 => $asset('3-[A-Za-z0-9_-]+\.webp'), 3 => $asset('2-[A-Za-z0-9_-]+\.webp')];

$id = phh_image(str_replace(' ', '%20', $logo_green), 'The Premium Homes Ltd logo');
if ($id) {
    set_theme_mod('custom_logo', $id);
}
$id = phh_image(str_replace(' ', '%20', $logo_white), 'The Premium Homes Ltd logo (white)');
if ($id) {
    set_theme_mod('ph_logo_light', $id);
}
$id = phh_image($qr, 'Feedback QR code');
if ($id) {
    set_theme_mod('ph_feedback_qr', $id);
}
foreach ($prog as $n => $url) {
    $id = phh_image($url, 'Progress card ' . $n);
    if ($id) {
        set_theme_mod("ph_progress{$n}_img", $id);
    }
}
$id = phh_image(PHH_SITE . '/favicon.jpeg', 'Site icon');
if ($id) {
    update_option('site_icon', $id);
}

/* ---------- 2. Hero slider ---------- */

$slides = json_decode(phh_get(PHH_API . '/sliders'), true)['slides'] ?? [];
$n = 0;
foreach ($slides as $s) {
    if (($s['type'] ?? 'image') !== 'image' || empty($s['image'])) {
        continue;
    }
    $id = phh_image($s['image'], 'Homepage slide ' . ($n + 1));
    if ($id && $n < 6) {
        set_theme_mod('ph_slide_' . (++$n), $id);
    }
}
for ($i = $n + 1; $i <= 6; $i++) {
    remove_theme_mod("ph_slide_$i");
}
WP_CLI::log("Slides: $n");

/* ---------- 3. Contact details, links and texts (store their values) ---------- */

foreach (ph_defaults() as $key => $value) {
    if ($value !== '' && !in_array($key, ['ph_login_url', 'ph_feedback_url', 'ph_hours', 'ph_lead_email'], true)) {
        set_theme_mod($key, $value);
    }
}
set_theme_mod('ph_hours', '');

/* ---------- 4. Blog posts ---------- */

$blogs = json_decode(phh_get(PHH_API . '/blogs'), true)['blogs'] ?? [];
if ($blogs) {
    // Remove the theme's sample posts (those not imported from their site).
    foreach (get_posts(['post_type' => 'post', 'posts_per_page' => -1, 'post_status' => 'any', 'fields' => 'ids', 'lang' => '', 'meta_query' => [['key' => '_ph_source_id', 'compare' => 'NOT EXISTS']]]) as $old) {
        wp_delete_post($old, true);
    }
}
foreach ($blogs as $b) {
    $title = phh_fix((string) $b['title']);
    $is_bn = (bool) preg_match('/\p{Bengali}/u', $title);
    $html_body = '';
    if (!empty($b['excerpt'])) {
        $html_body .= '<p>' . esc_html(phh_fix($b['excerpt'])) . "</p>\n";
    }
    for ($i = 2; $i <= 10; $i++) {
        $h = phh_fix((string) ($b["title$i"] ?? ''));
        $p = phh_fix((string) ($b["excerpt$i"] ?? ''));
        if ($h !== '') {
            $html_body .= '<h2>' . esc_html($h) . "</h2>\n";
        }
        if ($p !== '') {
            $html_body .= '<p>' . esc_html($p) . "</p>\n";
        }
    }
    if (!empty($b['content'])) {
        $html_body .= wp_kses_post($b['content']);
    }
    $existing = get_posts(['post_type' => 'post', 'posts_per_page' => 1, 'post_status' => 'any', 'fields' => 'ids', 'lang' => '', 'meta_key' => '_ph_source_id', 'meta_value' => (string) $b['id']]);
    $arr = [
        'post_type'    => 'post',
        'post_status'  => 'publish',
        'post_title'   => $title,
        'post_name'    => urldecode((string) $b['slug']),
        'post_content' => $html_body,
        'post_excerpt' => phh_fix((string) ($b['metaDescription'] ?: $b['excerpt'])),
        'post_date'    => ($b['date'] ?: '2025-10-19') . ' 10:00:00',
    ];
    if ($existing) {
        $arr['ID'] = $existing[0];
    }
    $pid = wp_insert_post($arr, true);
    if (is_wp_error($pid)) {
        WP_CLI::warning('Blog failed: ' . $title);
        continue;
    }
    if ($has_pll) {
        pll_set_post_language($pid, $is_bn ? 'bn' : 'en');
    }
    update_post_meta($pid, '_ph_source_id', (string) $b['id']);
    update_post_meta($pid, 'ph_read_time', (string) ($b['readTime'] ?? ''));
    update_post_meta($pid, 'ph_author', (string) ($b['author'] ?? 'Admin'));
    update_post_meta($pid, '_yoast_wpseo_title', phh_fix((string) ($b['metaTitle'] ?? '')));
    update_post_meta($pid, '_yoast_wpseo_metadesc', phh_fix((string) ($b['metaDescription'] ?? '')));
    $img = phh_image(str_replace('http://', 'https://', (string) $b['image']), $title) ?: phh_image((string) $b['image'], $title);
    if ($img) {
        set_post_thumbnail($pid, $img);
    }
}
WP_CLI::log('Blog posts: ' . count($blogs));

/* ---------- 5. Video reviews ---------- */

$reviews = json_decode(phh_get(PHH_API . '/reviews'), true)['reviews'] ?? [];
if ($reviews) {
    foreach (get_posts(['post_type' => 'testimonial', 'posts_per_page' => -1, 'post_status' => 'any', 'fields' => 'ids', 'lang' => '', 'meta_query' => [['key' => '_ph_source_id', 'compare' => 'NOT EXISTS']]]) as $old) {
        wp_delete_post($old, true);
    }
}
$role_bn = ['Business Owner' => 'ব্যবসায়ী', 'Property Investor' => 'প্রপার্টি বিনিয়োগকারী', 'Investor' => 'বিনিয়োগকারী', 'Flat Owner' => 'ফ্ল্যাট মালিক'];
foreach ($reviews as $order => $r) {
    $data = [
        'post_type'    => 'testimonial',
        'post_status'  => 'publish',
        'post_title'   => trim((string) $r['name']) ?: '-',
        'post_content' => trim((string) $r['review']),
        'menu_order'   => $order,
    ];
    $meta = [
        '_ph_source_id'     => (string) $r['id'],
        'ph_designation'    => trim((string) $r['role']),
        'ph_rating'         => (string) (int) ($r['rating'] ?: 5),
        'ph_video'          => (string) $r['videoUrl'],
        'ph_review_project' => (string) ($r['project'] ?? ''),
        'ph_review_date'    => (string) ($r['date'] ?? ''),
    ];
    $ids = [];
    foreach ($has_pll ? ['en', 'bn'] : ['en'] as $lang) {
        $found = get_posts(['post_type' => 'testimonial', 'posts_per_page' => 1, 'fields' => 'ids', 'post_status' => 'any', 'lang' => '', 'meta_query' => [['key' => '_ph_source_id', 'value' => $meta['_ph_source_id']], ['key' => '_ph_lang', 'value' => $lang]]]);
        $arr = $data + ($found ? ['ID' => $found[0]] : []);
        $id = wp_insert_post($arr);
        if (!$id || is_wp_error($id)) {
            continue;
        }
        if ($has_pll) {
            pll_set_post_language($id, $lang);
        }
        $m = $meta + ['_ph_lang' => $lang];
        if ($lang === 'bn') {
            $m['ph_designation'] = $role_bn[$meta['ph_designation']] ?? $meta['ph_designation'];
        }
        foreach ($m as $k => $v) {
            update_post_meta($id, $k, $v);
        }
        $ids[$lang] = $id;
    }
    if ($has_pll && count($ids) === 2) {
        pll_save_post_translations($ids);
    }
}
WP_CLI::log('Reviews: ' . count($reviews));

/* ---------- 6. Company Policies page + menus ---------- */

$policies_en = '<p>Browse all official policies of The Premium Homes Ltd. Select any policy below to view its full terms and conditions.</p>
<h2>All Policies</h2>
<p>The following is a complete index of policies issued by The Premium Homes Ltd. Please read all relevant policies carefully before proceeding with any booking or registration.</p>
<h3>Booking Policies</h3><ul><li>Shop Booking Policy</li><li>Flat Booking Policy</li></ul>
<h3>Refund Policies</h3><ul><li>Refund Policy – After Booking</li><li>Refund Policy – After Registration</li></ul>
<h3>Legal &amp; Privacy</h3><ul><li>Privacy Policy</li><li>Terms &amp; Conditions</li></ul>
<h3>Service Policies</h3><ul><li>Services Covered Under Service Charge</li></ul>
<p>All policies and provisions outlined herein may be reviewed and revised periodically to ensure alignment with the broader interests of stakeholders.</p>
<h2>Contact Us</h2>
<p>If you have any questions about our policies, you can contact us:</p>
<ul><li>Company Name: The Premium Homes Ltd</li><li>App Name: TPHL</li><li>Contact email: info@dpremiumhomes.com</li><li>Country: Bangladesh</li></ul>';
$policies_bn = '<p>দি প্রিমিয়াম হোমস লিঃ-এর সকল আনুষ্ঠানিক নীতিমালা এখানে দেখুন।</p>
<h2>সকল নীতিমালা</h2>
<h3>বুকিং নীতিমালা</h3><ul><li>দোকান বুকিং নীতিমালা</li><li>ফ্ল্যাট বুকিং নীতিমালা</li></ul>
<h3>রিফান্ড নীতিমালা</h3><ul><li>রিফান্ড নীতিমালা – বুকিংয়ের পরে</li><li>রিফান্ড নীতিমালা – রেজিস্ট্রেশনের পরে</li></ul>
<h3>আইনি ও গোপনীয়তা</h3><ul><li>গোপনীয়তা নীতি</li><li>শর্তাবলী</li></ul>
<h3>সেবা নীতিমালা</h3><ul><li>সার্ভিস চার্জের আওতাভুক্ত সেবাসমূহ</li></ul>
<p>উপরে উল্লিখিত সমস্ত নীতিমালা দি প্রিমিয়াম হোমস লিঃ কর্তৃক আনুষ্ঠানিকভাবে প্রণীত এবং কার্যকর। যেকোনো বুকিং বা রেজিস্ট্রেশনের পূর্বে প্রযোজ্য নীতিমালাটি মনোযোগসহকারে পড়ার অনুরোধ করা হচ্ছে।</p>
<h2>যোগাযোগ</h2>
<p>নীতিমালা নিয়ে কোনো প্রশ্ন থাকলে info@dpremiumhomes.com ঠিকানায় যোগাযোগ করুন।</p>';

$pol = get_page_by_path('company-policies');
$pol_id = wp_insert_post(['ID' => $pol ? $pol->ID : 0, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Policies & Guidelines', 'post_name' => 'company-policies', 'post_content' => $policies_en]);
$pages = [];
foreach (['home', 'about', 'wishlist', 'contact', 'privacy-policy'] as $slug) {
    $p = get_page_by_path($slug);
    $pages[$slug] = $p ? $p->ID : 0;
}
$pages['company-policies'] = $pol_id;
$bn_pages = [];
if ($has_pll) {
    pll_set_post_language($pol_id, 'en');
    $pol_bn = (int) pll_get_post($pol_id, 'bn');
    $pol_bn = wp_insert_post(['ID' => $pol_bn, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'নীতিমালা ও নির্দেশিকা', 'post_name' => 'company-policies-bn', 'post_content' => $policies_bn]);
    pll_set_post_language($pol_bn, 'bn');
    pll_save_post_translations(['en' => $pol_id, 'bn' => $pol_bn]);
    foreach ($pages as $slug => $id) {
        $bn_pages[$slug] = $id ? (int) pll_get_post($id, 'bn') : 0;
    }
}

/** Replace all items of a menu. */
function phh_menu(string $name, array $items): int
{
    $menu = wp_get_nav_menu_object($name);
    $menu_id = $menu ? $menu->term_id : wp_create_nav_menu($name);
    foreach (wp_get_nav_menu_items($menu_id) ?: [] as $it) {
        wp_delete_post($it->ID, true);
    }
    foreach ($items as $pos => [$label, $target]) {
        $args = ['menu-item-title' => $label, 'menu-item-status' => 'publish', 'menu-item-position' => $pos + 1];
        $args += is_int($target)
            ? ['menu-item-object' => 'page', 'menu-item-object-id' => $target, 'menu-item-type' => 'post_type']
            : ['menu-item-url' => $target, 'menu-item-type' => 'custom'];
        wp_update_nav_menu_item($menu_id, 0, $args);
    }
    return (int) $menu_id;
}

$footer_en = phh_menu('Footer', [
    ['Home', home_url('/')],
    ['About Us', $pages['about']],
    ['Projects', home_url('/projects/')],
    ['Wishlist', $pages['wishlist']],
    ['Contact', $pages['contact']],
    ['Company Policies', $pages['company-policies']],
    ['App Privacy Policy', $pages['privacy-policy']],
]);
$primary = wp_get_nav_menu_object('Primary');
if ($primary) {
    foreach (wp_get_nav_menu_items($primary->term_id) ?: [] as $it) {
        if ($it->title === 'Blog') {
            wp_update_post(['ID' => $it->ID, 'post_title' => 'Blogs']);
        }
    }
}
if ($has_pll) {
    $footer_bn = phh_menu('Footer বাংলা', [
        ['হোম', home_url('/bn/')],
        ['আমাদের সম্পর্কে', $bn_pages['about']],
        ['প্রকল্প', home_url('/bn/projects/')],
        ['পছন্দের তালিকা', $bn_pages['wishlist']],
        ['যোগাযোগ', $bn_pages['contact']],
        ['নীতিমালা', $bn_pages['company-policies']],
        ['গোপনীয়তা নীতি', $bn_pages['privacy-policy']],
    ]);
    $o = PLL()->options;
    $nav = $o['nav_menus'];
    $nav[get_stylesheet()]['footer'] = ['en' => $footer_en, 'bn' => $footer_bn];
    $o['nav_menus'] = $nav;
    $o->save();

    /* Bangla versions of the Customizer texts */
    $bn = [
        'YOUR DREAM HOME AWAITS' => 'আপনার স্বপ্নের বাড়ি অপেক্ষা করছে',
        ph_defaults()['ph_intro_text'] => 'দ্য প্রিমিয়াম হোমস লিমিটেড একটি দূরদর্শী রিয়েল এস্টেট প্রতিষ্ঠান, যা আধুনিক ও কমিউনিটি-কেন্দ্রিক আবাসন তৈরিতে নিবেদিত। সাশ্রয়ী মূল্য, স্বচ্ছতা ও স্মার্ট উদ্ভাবনের প্রতিশ্রুতি নিয়ে আমরা এমন বাড়ি নকশা করি, যেখানে পরিবারগুলো নিরাপদ, সংযুক্ত ও গর্বিত বোধ করে।',
        'FIND WHERE YOU WANT TO LIVE' => 'যেখানে থাকতে চান, খুঁজে নিন',
        ph_defaults()['ph_find_text'] => 'প্রিমিয়ামের বিস্তৃত প্রকল্পগুলো চলমান। আপনার বাড়ি এমন একটি জায়গা যা আপনাকে প্রাণবন্ত রাখে। ঢাকার সব সুযোগ-সুবিধার মাঝে আপনার জীবনধারার সাথে মানানসই কমিউনিটি বেছে নিন।',
        '1200+' => '১২০০+', 'Happy Clients' => 'সন্তুষ্ট গ্রাহক',
        '4.9/5' => '৪.৯/৫', 'Average Rating' => 'গড় রেটিং',
        '98%' => '৯৮%', 'Satisfaction Rate' => 'সন্তুষ্টির হার',
        '52+' => '৫২+', 'Ongoing Projects' => 'চলমান প্রকল্প',
        'PROGRESS OF OUR PROJECTS' => 'আমাদের প্রকল্পের অগ্রগতি',
        'Rest Assured, check everything in live to make yourself comfortable' => 'নিশ্চিন্ত থাকুন — সরাসরি সবকিছু দেখে নিন',
        'Virtual Tour' => 'ভার্চুয়াল ট্যুর', 'Live Now Checkout Now!' => 'এখন লাইভ, দেখে নিন!',
        'See Our Progress' => 'আমাদের অগ্রগতি দেখুন', 'Project Map' => 'প্রকল্প মানচিত্র', 'Coming Soon' => 'শীঘ্রই আসছে',
        'Ready to Find Your Dream Home?' => 'আপনার স্বপ্নের বাড়ি খুঁজতে প্রস্তুত?',
        'Let our experienced team guide you through every step of your real estate journey.' => 'আপনার রিয়েল এস্টেট যাত্রার প্রতিটি ধাপে আমাদের অভিজ্ঞ টিম আপনাকে পথ দেখাবে।',
        'Schedule a Consultation' => 'পরামর্শের সময় নির্ধারণ করুন',
        ph_defaults()['ph_footer_text'] => 'সহমর্মিতা ও নিষ্ঠার মাধ্যমে কমিউনিটিকে শক্তিশালী করা এবং ইতিবাচক পরিবর্তন আনাই আমাদের লক্ষ্য।',
        'Stay updated with our latest news and promotions.' => 'আমাদের সর্বশেষ খবর ও অফার সম্পর্কে জানতে থাকুন।',
        'Mobile App' => 'মোবাইল অ্যাপ', 'Get Your Own Home Through Us' => 'আমাদের মাধ্যমে নিজের বাড়ি পান',
        'Get It On App Stores Now!' => 'এখনই অ্যাপ স্টোর থেকে ডাউনলোড করুন!',
        'The Nature' => 'দ্য নেচার', 'Property Price Predictor Ai' => 'প্রপার্টি প্রাইস প্রেডিক্টর এআই', 'Login' => 'লগইন',
        ph_defaults()['ph_address'] => 'ল্যান্ড ভিউ কমার্শিয়াল সেন্টার, ৯ম তলা, ২৮ গুলশান নর্থ সি/এ, গুলশান সার্কেল-২, ঢাকা',
    ];
    $lang = PLL()->model->get_language('bn');
    $mo = new PLL_MO();
    $mo->import_from_db($lang);
    foreach ($bn as $orig => $tr) {
        $mo->add_entry($mo->make_entry($orig, $tr));
    }
    // Keep the Bangla site name.
    $mo->add_entry($mo->make_entry(get_option('blogname'), 'দ্য প্রিমিয়াম হোমস লিমিটেড'));
    $mo->export_to_db($lang);
}

WP_CLI::success('Homepage content imported.');
