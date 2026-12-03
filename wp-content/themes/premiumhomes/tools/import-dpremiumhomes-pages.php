<?php
/**
 * Import the About, Team and FAQ pages from dpremiumhomes.com (English + Bangla).
 *
 *   wp eval-file wp-content/themes/premiumhomes/tools/import-dpremiumhomes-pages.php
 *
 * Safe to run again: images are reused, team members and FAQs are matched by source key.
 */

if (!defined('ABSPATH') || !defined('WP_CLI')) {
    exit;
}
ini_set('memory_limit', '1024M');
set_time_limit(0);
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

const PHP_SITE = 'https://www.dpremiumhomes.com';
const PHP_API  = 'https://api.dpremiumhomes.com/api';
$has_pll = function_exists('pll_set_post_language') && PLL()->model->get_language('bn');

function php_get(string $url): string
{
    $r = wp_remote_get($url, ['timeout' => 60, 'headers' => ['Origin' => PHP_SITE, 'Referer' => PHP_SITE . '/']]);
    return (is_wp_error($r) || wp_remote_retrieve_response_code($r) !== 200) ? '' : wp_remote_retrieve_body($r);
}

function php_image(string $url, string $title): int
{
    if ($url === '') {
        return 0;
    }
    $found = get_posts(['post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_ph_source_url', 'meta_value' => $url, 'fields' => 'ids', 'posts_per_page' => 1, 'lang' => '']);
    if ($found) {
        return (int) $found[0];
    }
    $tmp = download_url($url, 90);
    if (is_wp_error($tmp)) {
        WP_CLI::warning("Download failed ($url)");
        return 0;
    }
    $name = sanitize_file_name(urldecode(basename(parse_url($url, PHP_URL_PATH))));
    if (str_ends_with(strtolower($name), '.jfif')) {
        $name = substr($name, 0, -5) . '.jpg';
    }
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

/** Create/update a post in English and its Bangla translation. $key identifies it across runs. */
function php_pair(string $type, string $key, array $en, array $bn, array $meta_en, array $meta_bn, bool $has_pll): array
{
    $ids = [];
    foreach (['en' => [$en, $meta_en], 'bn' => [$bn, $meta_bn]] as $lang => [$data, $meta]) {
        if ($lang === 'bn' && !$has_pll) {
            break;
        }
        $found = get_posts(['post_type' => $type, 'posts_per_page' => 1, 'fields' => 'ids', 'post_status' => 'any', 'lang' => '', 'meta_query' => [['key' => '_ph_source_id', 'value' => $key], ['key' => '_ph_lang', 'value' => $lang]]]);
        $id = wp_insert_post(array_merge(['post_type' => $type, 'post_status' => 'publish'], $data, $found ? ['ID' => $found[0]] : []));
        if (!$id || is_wp_error($id)) {
            continue;
        }
        if ($has_pll) {
            pll_set_post_language($id, $lang);
        }
        foreach (array_merge($meta, ['_ph_source_id' => $key, '_ph_lang' => $lang]) as $k => $v) {
            $v === '' ? delete_post_meta($id, $k) : update_post_meta($id, $k, $v);
        }
        $ids[$lang] = $id;
    }
    if ($has_pll && count($ids) === 2) {
        pll_save_post_translations($ids);
    }
    return $ids;
}

function php_bn_digits(string $s): string
{
    return strtr($s, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
}

// Their site bundle (for hard-coded images: team photos, About image).
$html = php_get(PHP_SITE . '/');
preg_match('#/assets/index-[^"]+\.js#', $html, $m);
$js = $m ? php_get(PHP_SITE . $m[0]) : '';
$asset = function (string $prefix) use ($js): string {
    $p = preg_quote($prefix, '#');
    $p = str_replace('\\ ', '(?: |%20)', $p);
    $p = str_replace(' ', '(?: |%20)', $p);
    if (preg_match('#assets/(' . $p . '-[A-Za-z0-9_-]+\.(?:png|jpe?g|webp))#', $js, $mm)) {
        return PHP_SITE . '/assets/' . str_replace(' ', '%20', $mm[1]);
    }
    // These images live in page-specific code chunks; known addresses as of the import.
    $known = [
        'Md Mainult Hassan Dulon' => 'Md%20Mainult%20Hassan%20Dulon-CwIT4Qui.png',
        'MD. Ejaj-Ur-Rahman'      => 'MD.%20Ejaj-Ur-Rahman-BCOFlD8D.png',
        'MD Rayhan Bhuiyan'       => 'MD%20Rayhan%20Bhuiyan-D7eM8_Wz.png',
        'Mahbuba Reza'            => 'Mahbuba%20Reza-KMfZMpOD.png',
        'Monsur Alam Munna'       => 'Monsur%20Alam%20Munna-ofxtTQtz.png',
        'Mahfuza Shikdar Tanha'   => 'Mahfuza%20Shikdar%20Tanha-BMr_qbXd.png',
        'Muniruzzaman'            => 'Muniruzzaman-DkKkEhhV.jpeg',
        'mehedi'                  => 'mehedi-Dqa4YGAy.png',
        'Alfesani Shuvo'          => 'Alfesani%20Shuvo-CxlAfTNK.png',
        'M Tawhidur Rahman'       => 'M%20Tawhidur%20Rahman-DUWCg9b5.jpeg',
        'MdGolamImran'            => 'MdGolamImran-CGG269Zi.jpeg',
        'bannerFive'              => 'bannerFive-DM-rZQll.png',
    ];
    return isset($known[$prefix]) ? PHP_SITE . '/assets/' . $known[$prefix] : '';
};

/* ================= TEAM ================= */

$team = [
    ['Md Mainult Hassan Dulon', 'Md. Mainul Hasan Dulon', 'Managing Director & CEO', 'ব্যবস্থাপনা পরিচালক ও সিইও'],
    ['MD. Ejaj-Ur-Rahman', 'Md. Ejaj-Ur-Rahman', 'Deputy CEO & Director', 'ডেপুটি সিইও ও পরিচালক'],
    ['MD Rayhan Bhuiyan', 'Md. Rayhan Bhuiyan', 'COO & Director', 'সিওও ও পরিচালক'],
    ['Mahbuba Reza', 'Mahbuba Reza, CPA', 'Director', 'পরিচালক'],
    ['Monsur Alam Munna', 'Monsur Alam Munna', 'Director, P&D', 'পরিচালক, পিঅ্যান্ডডি'],
    ['Mahfuza Shikdar Tanha', 'Mahfuza Shikder Tanha', 'Director', 'পরিচালক'],
    ['Muniruzzaman', 'Brigadier General Md. Muniruzzaman, ndc, psc (Retd)', 'Project Director', 'প্রকল্প পরিচালক'],
    ['mehedi', 'Mehedi H. Jony', 'Head of IT & Digital Marketing', 'আইটি ও ডিজিটাল মার্কেটিং প্রধান'],
    ['Alfesani Shuvo', 'Alfesani Shuvo', 'Head of Operations & Control', 'অপারেশনস ও কন্ট্রোল প্রধান'],
    ['M Tawhidur Rahman', 'M Tawhidur Rahman', 'Head of Human Resources', 'মানবসম্পদ প্রধান'],
    ['MdGolamImran', 'Md. Golam Imran', 'Head of Client Experience', 'ক্লায়েন্ট এক্সপেরিয়েন্স প্রধান'],
];
foreach (get_posts(['post_type' => 'team_member', 'posts_per_page' => -1, 'post_status' => 'any', 'fields' => 'ids', 'lang' => '', 'meta_query' => [['key' => '_ph_source_id', 'compare' => 'NOT EXISTS']]]) as $old) {
    wp_delete_post($old, true);
}
foreach ($team as $i => [$file, $name, $role, $role_bn]) {
    $photo = php_image($asset($file), $name);
    $ids = php_pair('team_member', 'team-' . sanitize_title($name),
        ['post_title' => $name, 'post_content' => '', 'menu_order' => $i],
        ['post_title' => $name, 'post_content' => '', 'menu_order' => $i],
        ['ph_designation' => $role], ['ph_designation' => $role_bn], $has_pll);
    foreach ($ids as $id) {
        $photo ? set_post_thumbnail($id, $photo) : delete_post_thumbnail($id);
    }
}
WP_CLI::log('Team members: ' . count($team));

/* ================= FAQ ================= */

$faq_json = json_decode(php_get(PHP_API . '/faqs'), true)['faqs'] ?? [];
$group_bn = ['General' => 'সাধারণ', 'Booking & Payment' => 'বুকিং ও পেমেন্ট', 'Legal & Documentation' => 'আইনি ও নথিপত্র'];
$faq_bn = [
    1 => ['প্রিমিয়াম হোমস লিমিটেড কী ধরনের প্রপার্টি তৈরি করে?', 'আমরা আবাসিক অ্যাপার্টমেন্ট এবং জমিভিত্তিক প্রকল্প তৈরি করি।'],
    2 => ['আপনাদের বর্তমান প্রকল্পগুলো কোথায়?', 'আমাদের বর্তমান প্রকল্পগুলো ঢাকার প্রাইম লোকেশনে — আশুলিয়া, বসুন্ধরা, গুলশান ও উত্তরা এলাকায় অবস্থিত।'],
    3 => ['প্রিমিয়াম হোমস কত বছর ধরে ব্যবসা করছে?', 'প্রিমিয়াম হোমস লিমিটেড ১৫ বছরেরও বেশি সময় ধরে গ্রাহকদের মানসম্মত রিয়েল এস্টেট সেবা দিয়ে আসছে।'],
    4 => ['বুকিং প্রক্রিয়া কেমন?', 'পছন্দের প্রপার্টি নির্বাচন, প্রয়োজনীয় কাগজপত্র জমা এবং প্রাথমিক পেমেন্টের মাধ্যমে বুকিং সম্পন্ন হয়।'],
    5 => ['কোন কোন পদ্ধতিতে পেমেন্ট করা যায়?', 'আমরা ব্যাংক ট্রান্সফার, চেক এবং আপনার প্রয়োজন অনুযায়ী সহজ কিস্তি সুবিধা গ্রহণ করি।'],
    6 => ['আমার বাজেট অনুযায়ী কি পেমেন্ট প্ল্যান করা যাবে?', 'অবশ্যই! আপনার আর্থিক সামর্থ্য ও সময়সীমা অনুযায়ী আমরা নমনীয় পেমেন্ট প্ল্যান সাজিয়ে দিই।'],
    7 => ['বুকিংয়ের জন্য কী কী কাগজপত্র লাগবে?', 'বৈধ জাতীয় পরিচয়পত্র, পাসপোর্ট সাইজের ছবি এবং ঠিকানার প্রমাণপত্র লাগবে।'],
    8 => ['জমি কি আইনগতভাবে নিবন্ধিত?', 'হ্যাঁ, আমাদের সব প্রপার্টি যথাযথ কাগজপত্র ও নিষ্কণ্টক মালিকানাসহ আইনগতভাবে নিবন্ধিত।'],
    9 => ['কাগজপত্রের প্রক্রিয়া শেষ হতে কত সময় লাগে?', 'যাচাই-বাছাইয়ের ওপর নির্ভর করে সাধারণত ৭-১০ কর্মদিবস সময় লাগে।'],
];
if ($faq_json) {
    foreach (get_posts(['post_type' => 'faq', 'posts_per_page' => -1, 'post_status' => 'any', 'fields' => 'ids', 'lang' => '', 'meta_query' => [['key' => '_ph_source_id', 'compare' => 'NOT EXISTS']]]) as $old) {
        wp_delete_post($old, true);
    }
}
$order = 0;
$g_order = 0;
foreach ($faq_json as $group => $items) {
    // Category in both languages
    $slug = sanitize_title($group);
    $en_t = get_term_by('slug', $slug, 'faq_group') ?: get_term((wp_insert_term($group, 'faq_group', ['slug' => $slug])['term_id'] ?? 0), 'faq_group');
    $bn_t = null;
    if ($has_pll && $en_t) {
        pll_set_term_language($en_t->term_id, 'en');
        $bn_id = (int) pll_get_term($en_t->term_id, 'bn');
        if (!$bn_id) {
            $existing = get_term_by('slug', $slug . '-bn', 'faq_group');
            $bn_id = $existing ? $existing->term_id : (int) (wp_insert_term($group_bn[$group] ?? $group, 'faq_group', ['slug' => $slug . '-bn'])['term_id'] ?? 0);
            if ($bn_id) {
                pll_set_term_language($bn_id, 'bn');
                pll_save_term_translations(['en' => $en_t->term_id, 'bn' => $bn_id]);
            }
        }
        $bn_t = $bn_id ? get_term($bn_id, 'faq_group') : null;
    }
    foreach (array_filter([$en_t, $bn_t]) as $t) {
        update_term_meta($t->term_id, 'ph_order', $g_order);
    }
    $g_order++;

    foreach ($items as $f) {
        $bn = $faq_bn[(int) $f['id']] ?? [$f['question'], $f['answer']];
        $ids = php_pair('faq', 'faq-' . $f['id'],
            ['post_title' => trim($f['question']), 'post_content' => trim($f['answer']), 'menu_order' => $order],
            ['post_title' => $bn[0], 'post_content' => $bn[1], 'menu_order' => $order],
            [], [], $has_pll);
        if (!empty($ids['en']) && $en_t) {
            wp_set_object_terms($ids['en'], [$en_t->term_id], 'faq_group');
        }
        if (!empty($ids['bn']) && $bn_t) {
            wp_set_object_terms($ids['bn'], [$bn_t->term_id], 'faq_group');
        }
        $order++;
    }
}
WP_CLI::log('FAQs: ' . $order);

/* ================= ABOUT ================= */

$about = json_decode(php_get(PHP_API . '/about-settings'), true) ?: [];
$s = $about['settings'] ?? [];
$hero = php_image((string) ($s['hero_image'] ?? ''), 'The Premium Homes Ltd team');
$why_img = php_image($asset('bannerFive'), 'The Premium Homes Ltd projects');
$partners = [];
foreach (($about['partners'] ?? []) as $p) {
    $id = php_image((string) $p['image_path'], 'Partner logo ' . $p['id']);
    if ($id) {
        $partners[] = $id;
    }
}

$en = [
    'ph_about_hero'       => (string) $hero,
    'ph_about_stats'      => implode("\n", [
        ($s['stats_clients'] ?? '2,500+') . ' | Happy Clients',
        ($s['stats_rating'] ?? '4.9/5') . ' | Average Rating',
        ($s['stats_satisfaction'] ?? '99%') . ' | Satisfaction Rate',
        ($s['stats_projects'] ?? '45+') . ' | Ongoing Projects',
    ]),
    'ph_why_title'        => 'Why Choose The Premium Homes Ltd?',
    'ph_why_text'         => "We're not just another real estate agency — we're your trusted advisors. With deep market insight and an unwavering commitment to integrity, our team ensures a seamless and rewarding experience.",
    'ph_why_points'       => implode("\n", [
        'Country’s First Real Estate Technology Driven Client Portal for Transparency',
        'Trusted by 1200+ happy homeowners',
        'Tailored solutions for buyers and sellers',
        'Dedicated post-sale support',
        'Virtual tours & 24/7 support',
        'Transparent pricing with no hidden fees',
    ]),
    'ph_why_image'        => (string) $why_img,
    'ph_values_title'     => 'Our Core Values',
    'ph_values_text'      => 'The principles that guide every decision we make and every project we undertake.',
    'ph_values'           => implode("\n", [
        'Trust & Transparency | We build lasting relationships through honest communication and transparent dealings with every client.',
        'Quality Excellence | Our commitment to superior construction quality and premium materials ensures enduring value.',
        "Customer First | Your dreams and satisfaction drive everything we do. We're here to make your vision a reality.",
        'Innovation & Growth | We continuously evolve, embracing new technologies and sustainable practices for better living.',
    ]),
    'ph_journey_title'    => 'Our Journey',
    'ph_journey'          => implode("\n", [
        '2023 | Foundation | Started with a vision to transform urban living',
        '2024 | Smart City Initiative | Introduced The Premium Smart City in Ashulia Model Town',
        '2025 | 40+ Ongoing Projects | Reached milestone of 40+ ongoing projects',
        '2026 | 52+ Ongoing Projects | Reached milestone of 52+ ongoing projects',
    ]),
    'ph_partners_title'   => 'Our Partners/Suppliers',
    'ph_partners'         => implode(',', $partners),
    'ph_about_cta_title'  => 'Ready to Build Your Dream?',
    'ph_about_cta_text'   => 'Join thousands of satisfied homeowners who trusted us with their dreams.',
    'ph_about_cta_button' => 'Explore Projects',
];
$bn = array_merge($en, [
    'ph_about_stats'      => implode("\n", [
        php_bn_digits($s['stats_clients'] ?? '2,500+') . ' | সন্তুষ্ট গ্রাহক',
        php_bn_digits($s['stats_rating'] ?? '4.9/5') . ' | গড় রেটিং',
        php_bn_digits($s['stats_satisfaction'] ?? '99%') . ' | সন্তুষ্টির হার',
        php_bn_digits($s['stats_projects'] ?? '45+') . ' | চলমান প্রকল্প',
    ]),
    'ph_why_title'        => 'কেন দ্য প্রিমিয়াম হোমস লিমিটেড?',
    'ph_why_text'         => 'আমরা শুধু আরেকটি রিয়েল এস্টেট প্রতিষ্ঠান নই — আমরা আপনার বিশ্বস্ত পরামর্শদাতা। বাজার সম্পর্কে গভীর জ্ঞান এবং সততার প্রতি অবিচল প্রতিশ্রুতি নিয়ে আমাদের টিম আপনার অভিজ্ঞতাকে সহজ ও ফলপ্রসূ করে তোলে।',
    'ph_why_points'       => implode("\n", [
        'স্বচ্ছতার জন্য দেশের প্রথম প্রযুক্তিনির্ভর রিয়েল এস্টেট ক্লায়েন্ট পোর্টাল',
        '১২০০+ সন্তুষ্ট বাড়ির মালিকের আস্থা',
        'ক্রেতা ও বিক্রেতার জন্য উপযোগী সমাধান',
        'বিক্রয়-পরবর্তী নিবেদিত সহায়তা',
        'ভার্চুয়াল ট্যুর ও ২৪/৭ সহায়তা',
        'কোনো লুকানো চার্জ ছাড়া স্বচ্ছ মূল্য',
    ]),
    'ph_values_title'     => 'আমাদের মূল মূল্যবোধ',
    'ph_values_text'      => 'যে নীতিগুলো আমাদের প্রতিটি সিদ্ধান্ত ও প্রতিটি প্রকল্পকে পরিচালিত করে।',
    'ph_values'           => implode("\n", [
        'আস্থা ও স্বচ্ছতা | প্রতিটি গ্রাহকের সাথে সৎ যোগাযোগ ও স্বচ্ছ লেনদেনের মাধ্যমে আমরা দীর্ঘস্থায়ী সম্পর্ক গড়ে তুলি।',
        'মানের উৎকর্ষ | উন্নত নির্মাণমান ও প্রিমিয়াম উপকরণের প্রতি আমাদের অঙ্গীকার দীর্ঘস্থায়ী মূল্য নিশ্চিত করে।',
        'গ্রাহকই প্রথম | আপনার স্বপ্ন ও সন্তুষ্টিই আমাদের সব কাজের চালিকাশক্তি। আপনার স্বপ্নকে বাস্তবে রূপ দিতে আমরা পাশে আছি।',
        'উদ্ভাবন ও প্রবৃদ্ধি | উন্নত জীবনের জন্য আমরা নতুন প্রযুক্তি ও টেকসই পদ্ধতি গ্রহণ করে প্রতিনিয়ত এগিয়ে চলি।',
    ]),
    'ph_journey_title'    => 'আমাদের পথচলা',
    'ph_journey'          => implode("\n", [
        '2023 | প্রতিষ্ঠা | নগর জীবনকে বদলে দেওয়ার স্বপ্ন নিয়ে যাত্রা শুরু',
        '2024 | স্মার্ট সিটি উদ্যোগ | আশুলিয়া মডেল টাউনে দ্য প্রিমিয়াম স্মার্ট সিটির সূচনা',
        '2025 | ৪০+ চলমান প্রকল্প | ৪০টিরও বেশি চলমান প্রকল্পের মাইলফলক অর্জন',
        '2026 | ৫২+ চলমান প্রকল্প | ৫২টিরও বেশি চলমান প্রকল্পের মাইলফলক অর্জন',
    ]),
    'ph_partners_title'   => 'আমাদের পার্টনার/সরবরাহকারী',
    'ph_about_cta_title'  => 'আপনার স্বপ্ন গড়তে প্রস্তুত?',
    'ph_about_cta_text'   => 'হাজারো সন্তুষ্ট বাড়ির মালিকের মতো আপনিও আপনার স্বপ্ন আমাদের হাতে তুলে দিন।',
    'ph_about_cta_button' => 'প্রকল্প দেখুন',
]);

$pages = [
    'about' => [['About Us', ''], ['আমাদের সম্পর্কে', ''], $en, $bn],
    'team'  => [['Our Team', ''], ['আমাদের টিম', ''], [], []],
    'faq'   => [['Frequently Asked Questions', 'Find answers to common questions about Premium Homes Ltd.'], ['সাধারণ জিজ্ঞাসা', 'প্রিমিয়াম হোমস লিমিটেড সম্পর্কে সাধারণ প্রশ্নের উত্তর খুঁজুন।'], [], []],
];
foreach ($pages as $slug => [[$t_en, $x_en], [$t_bn, $x_bn], $m_en, $m_bn]) {
    $p = get_page_by_path($slug);
    if (!$p) {
        continue;
    }
    wp_update_post(['ID' => $p->ID, 'post_title' => $t_en, 'post_content' => '', 'post_excerpt' => $x_en]);
    foreach ($m_en as $k => $v) {
        update_post_meta($p->ID, $k, $v);
    }
    delete_post_thumbnail($p->ID);
    $bn_id = $has_pll ? (int) pll_get_post($p->ID, 'bn') : 0;
    if ($bn_id) {
        wp_update_post(['ID' => $bn_id, 'post_title' => $t_bn, 'post_content' => '', 'post_excerpt' => $x_bn]);
        foreach ($m_bn as $k => $v) {
            update_post_meta($bn_id, $k, $v);
        }
        delete_post_thumbnail($bn_id);
    }
}

WP_CLI::success('About, Team and FAQ imported (' . count($partners) . ' partner logos).');
