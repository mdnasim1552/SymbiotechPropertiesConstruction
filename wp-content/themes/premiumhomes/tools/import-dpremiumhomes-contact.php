<?php
/**
 * Import the Contact page and the policy documents from dpremiumhomes.com (English + Bangla).
 *
 *   wp eval-file wp-content/themes/premiumhomes/tools/import-dpremiumhomes-contact.php
 *
 * Policy texts come from tools/data/dpremiumhomes-policies.json (taken from their rendered pages).
 * Safe to run again: pages are found by slug and updated.
 */

if (!defined('ABSPATH') || !defined('WP_CLI')) {
    exit;
}
$has_pll = function_exists('pll_set_post_language') && PLL()->model->get_language('bn');

/** Create or update a page (by slug + parent) and return its ID. */
function phc_page(string $slug, array $data, int $parent = 0): int
{
    $existing = get_posts(['post_type' => 'page', 'name' => $slug, 'post_parent' => $parent, 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids', 'lang' => '']);
    $id = wp_insert_post(array_merge(['post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_parent' => $parent], $data, $existing ? ['ID' => $existing[0]] : []));
    return is_wp_error($id) ? 0 : (int) $id;
}

/* ================= CONTACT ================= */

$contact_en = [
    'ph_contact_title'    => 'Get In',
    'ph_contact_title_hl' => 'Touch',
    'ph_contact_text'     => "We're here to help you find your dream home. Reach out to us anytime!",
    'ph_offices'          => implode("\n", [
        'Corporate Office | Land View Commercial Center, 9th Floor 28 Gulshan North C/A, Gulshan Circle-2, Dhaka | +8801958253300 | info@dpremiumhomes.com | Saturday - Thursday: 9:30 AM - 6:30 PM; Friday: Closed',
        'Site Office | 1st & 2nd Floor, Tokyo Plaza, Ashulia Model Town Khagan Bazar, Dhaka | +8801958253301 | info@dpremiumhomes.com | Saturday - Thursday: 9:30 AM - 6:30 PM; Friday: Closed',
        'Ati Society (Site Office 2) | House 04 (Upazila Settlement Office Building), 2nd floor, Avenue Road-1, Ati Model Society, Dhaka | +8801958253302 | info@dpremiumhomes.com | Saturday - Thursday: 9:30 AM - 6:30 PM; Friday: Closed',
        'Zonal Office | 23/2, SEL HUQ Skypark 4th floor, Opposite of Wonderland (Shishumela), Dhaka | +8801799673358 | info@dpremiumhomes.com | Saturday - Thursday: 9:30 AM - 6:30 PM; Friday: Closed',
    ]),
    'ph_departments'      => implode("\n", [
        'Client Experience Department | experience@dpremiumhomes.com | +880 1958-253342',
        'Human Resources Department | career@dpremiumhomes.com | +880 1335-258340',
        'Land & Legal Affairs Department | legal.affairs@dpremiumhomes.com | +8801958253301',
    ]),
];
$hours_bn = 'শনিবার - বৃহস্পতিবার: সকাল ৯:৩০ - সন্ধ্যা ৬:৩০; শুক্রবার: বন্ধ';
$contact_bn = [
    'ph_contact_title'    => 'আমাদের সাথে',
    'ph_contact_title_hl' => 'যোগাযোগ করুন',
    'ph_contact_text'     => 'আপনার স্বপ্নের বাড়ি খুঁজে পেতে আমরা পাশে আছি। যেকোনো সময় যোগাযোগ করুন!',
    'ph_offices'          => implode("\n", [
        "কর্পোরেট অফিস | Land View Commercial Center, 9th Floor 28 Gulshan North C/A, Gulshan Circle-2, Dhaka | +8801958253300 | info@dpremiumhomes.com | $hours_bn",
        "সাইট অফিস | 1st & 2nd Floor, Tokyo Plaza, Ashulia Model Town Khagan Bazar, Dhaka | +8801958253301 | info@dpremiumhomes.com | $hours_bn",
        "এটিআই সোসাইটি (সাইট অফিস ২) | House 04 (Upazila Settlement Office Building), 2nd floor, Avenue Road-1, Ati Model Society, Dhaka | +8801958253302 | info@dpremiumhomes.com | $hours_bn",
        "জোনাল অফিস | 23/2, SEL HUQ Skypark 4th floor, Opposite of Wonderland (Shishumela), Dhaka | +8801799673358 | info@dpremiumhomes.com | $hours_bn",
    ]),
    'ph_departments'      => implode("\n", [
        'ক্লায়েন্ট এক্সপেরিয়েন্স বিভাগ | experience@dpremiumhomes.com | +880 1958-253342',
        'মানবসম্পদ বিভাগ | career@dpremiumhomes.com | +880 1335-258340',
        'ভূমি ও আইন বিষয়ক বিভাগ | legal.affairs@dpremiumhomes.com | +8801958253301',
    ]),
];
$contact = get_page_by_path('contact');
if ($contact) {
    wp_update_post(['ID' => $contact->ID, 'post_title' => 'Contact Us', 'post_content' => '', 'post_excerpt' => '']);
    update_post_meta($contact->ID, '_wp_page_template', 'templates/contact.php');
    foreach ($contact_en as $k => $v) {
        update_post_meta($contact->ID, $k, $v);
    }
    $bn = $has_pll ? (int) pll_get_post($contact->ID, 'bn') : 0;
    if ($bn) {
        wp_update_post(['ID' => $bn, 'post_title' => 'যোগাযোগ', 'post_content' => '', 'post_excerpt' => '']);
        update_post_meta($bn, '_wp_page_template', 'templates/contact.php');
        foreach ($contact_bn as $k => $v) {
            update_post_meta($bn, $k, $v);
        }
    }
    WP_CLI::log('Contact page updated.');
}

/* ================= POLICIES ================= */

$file = __DIR__ . '/data/dpremiumhomes-policies.json';
$docs = json_decode((string) file_get_contents($file), true) ?: [];
if (!$docs) {
    WP_CLI::error('Missing policy data: ' . $file);
}

// Index page
$index_en = get_page_by_path('company-policies');
$index_after_en = '<h2>বাংলা সংস্করণ</h2>
<p>উপরে উল্লিখিত সমস্ত নীতিমালা দি প্রিমিয়াম হোমস লিঃ কর্তৃক আনুষ্ঠানিকভাবে প্রণীত এবং কার্যকর। যেকোনো বুকিং বা রেজিস্ট্রেশনের পূর্বে প্রযোজ্য নীতিমালাটি মনোযোগসহকারে পড়ার অনুরোধ করা হচ্ছে।</p>
<p>All policies and provisions outlined herein may be reviewed and revised periodically to ensure alignment with the broader interests of stakeholders.</p>
<h2>Contact Us</h2>
<p>If you have any questions about our policies, you can contact us:</p>
<ul><li><strong>Company Name:</strong> The Premium Homes Ltd</li><li><strong>App Name:</strong> TPHL</li><li><strong>Contact email:</strong> <a href="mailto:info@dpremiumhomes.com">info@dpremiumhomes.com</a></li><li><strong>Country:</strong> Bangladesh</li></ul>';
$index_after_bn = '<p>উপরে উল্লিখিত সমস্ত নীতিমালা দি প্রিমিয়াম হোমস লিঃ কর্তৃক আনুষ্ঠানিকভাবে প্রণীত এবং কার্যকর। যেকোনো বুকিং বা রেজিস্ট্রেশনের পূর্বে প্রযোজ্য নীতিমালাটি মনোযোগসহকারে পড়ার অনুরোধ করা হচ্ছে।</p>
<h2>যোগাযোগ</h2>
<p>নীতিমালা নিয়ে কোনো প্রশ্ন থাকলে <a href="mailto:info@dpremiumhomes.com">info@dpremiumhomes.com</a> ঠিকানায় যোগাযোগ করুন।</p>';
$index_id = $index_en ? $index_en->ID : phc_page('company-policies', ['post_title' => 'Policies & Guidelines']);
wp_update_post(['ID' => $index_id, 'post_title' => 'Policies & Guidelines – The Premium Homes Ltd', 'post_excerpt' => 'Browse all official policies of The Premium Homes Ltd. Select any policy below to view its full terms and conditions.', 'post_content' => $index_after_en]);
update_post_meta($index_id, '_wp_page_template', 'templates/policies.php');
$index_bn = 0;
if ($has_pll) {
    pll_set_post_language($index_id, 'en');
    $index_bn = (int) pll_get_post($index_id, 'bn');
    if ($index_bn) {
        wp_update_post(['ID' => $index_bn, 'post_title' => 'নীতিমালা ও নির্দেশিকা', 'post_excerpt' => 'দি প্রিমিয়াম হোমস লিঃ-এর সকল আনুষ্ঠানিক নীতিমালা দেখুন। পূর্ণাঙ্গ শর্তাবলী দেখতে যেকোনো নীতিমালা নির্বাচন করুন।', 'post_content' => $index_after_bn]);
        update_post_meta($index_bn, '_wp_page_template', 'templates/policies.php');
    }
}

$contact_url_en = $contact ? get_permalink($contact) : home_url('/contact/');
$meta = [
    'shop-booking'              => ['shop-booking', 'Booking', 'দোকান বুকিং নীতিমালা', 0],
    'flat-booking'              => ['flat-booking', 'Booking', 'ফ্ল্যাট বুকিং নীতিমালা', 1],
    'refund-after-booking'      => ['refund-policy-after-booking', 'Refund', 'রিফান্ড নীতিমালা – বুকিংয়ের পরে', 2],
    'refund-after-registration' => ['refund-policy-after-registration', 'Refund', 'রিফান্ড নীতিমালা – রেজিস্ট্রেশনের পরে', 3],
    'app-privacy'               => ['privacy-policy', 'Legal', 'গোপনীয়তা নীতি', 4],
    'service-charge'            => ['service-charge-services', 'Service', 'সার্ভিস চার্জের আওতাভুক্ত সেবাসমূহ', 5],
];
foreach ($docs as $key => $doc) {
    if (!isset($meta[$key])) {
        continue;
    }
    [$slug, $group, $title_bn, $order] = $meta[$key];
    $html = (string) $doc['html'];
    // The first paragraph is their intro line: show it under the title instead.
    $excerpt = '';
    if (preg_match('#^\s*<p>(.*?)</p>\s*#s', $html, $m)) {
        $excerpt = wp_strip_all_tags($m[1]);
        $html = substr($html, strlen($m[0]));
    }
    $html = str_replace(['https://www.dpremiumhomes.com/contact', 'https://dpremiumhomes.com/contact'], $contact_url_en, $html);
    $html = wp_kses_post($html);

    // The privacy policy keeps its own address (/privacy-policy/) because WordPress and the footer use it.
    $is_privacy = $slug === 'privacy-policy';
    $en_id = $is_privacy ? (int) (get_page_by_path('privacy-policy')->ID ?? 0) : 0;
    $data_en = ['post_title' => $doc['title'], 'post_content' => $html, 'post_excerpt' => $excerpt, 'menu_order' => $order];
    if ($en_id) {
        wp_update_post(['ID' => $en_id] + $data_en);
    } else {
        $en_id = phc_page($slug, $data_en, $is_privacy ? 0 : $index_id);
    }
    if (!$en_id) {
        WP_CLI::warning('Could not save ' . $key);
        continue;
    }
    update_post_meta($en_id, '_wp_page_template', 'templates/policy.php');
    update_post_meta($en_id, 'ph_policy_group', $group);
    update_post_meta($en_id, 'ph_policy_title_bn', $title_bn);

    if ($has_pll) {
        pll_set_post_language($en_id, 'en');
        $bn_id = (int) pll_get_post($en_id, 'bn');
        $data_bn = ['post_title' => $title_bn, 'post_content' => $html, 'post_excerpt' => $excerpt, 'menu_order' => $order];
        if ($bn_id) {
            wp_update_post(['ID' => $bn_id, 'post_parent' => $is_privacy ? 0 : $index_bn] + $data_bn);
        } else {
            $bn_id = phc_page($slug . '-bn', $data_bn, $is_privacy ? 0 : $index_bn);
        }
        if ($bn_id) {
            pll_set_post_language($bn_id, 'bn');
            update_post_meta($bn_id, '_wp_page_template', 'templates/policy.php');
            update_post_meta($bn_id, 'ph_policy_group', $group);
            update_post_meta($bn_id, 'ph_policy_title_bn', $title_bn);
            pll_save_post_translations(['en' => $en_id, 'bn' => $bn_id]);
        }
    }
    WP_CLI::log("Policy: {$doc['title']}");
}

// Titles that already name the company should not get the site name appended again in search results.
foreach (get_posts(['post_type' => 'page', 'posts_per_page' => -1, 'lang' => '', 'meta_key' => '_wp_page_template', 'meta_value' => ['templates/policy.php', 'templates/policies.php'], 'meta_compare' => 'IN']) as $p) {
    if (stripos($p->post_title, 'Premium Homes') !== false) {
        update_post_meta($p->ID, '_yoast_wpseo_title', '%%title%%');
    }
}

flush_rewrite_rules();
WP_CLI::success('Contact page and ' . count($docs) . ' policy documents imported.');
