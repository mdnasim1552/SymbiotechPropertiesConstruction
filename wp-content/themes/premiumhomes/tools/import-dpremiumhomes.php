<?php
/**
 * Import all projects from the existing dpremiumhomes.com API into this site.
 *
 *   wp eval-file wp-content/themes/premiumhomes/tools/import-dpremiumhomes.php
 *
 * Safe to run again: projects are matched by their source ID and updated, images are reused.
 * Creates an English project plus a linked Bangla version (same text, Bangla labels and numbers).
 * Removes the theme's sample projects (those without a source ID).
 */

if (!defined('ABSPATH') || !defined('WP_CLI')) {
    exit;
}

ini_set('memory_limit', '1024M');
set_time_limit(0);

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

const PH_API      = 'https://api.dpremiumhomes.com/api';
const PH_IMG_BASE = 'https://thepremiumhomesltd.com/TPHL-ERP/public/uploads/projects/';

$has_pll = function_exists('pll_set_post_language') && function_exists('PLL') && PLL()->model->get_language('bn');

/* ---------- helpers ---------- */

function phi_get_json(string $url): ?array
{
    $res = wp_remote_get($url, [
        'timeout' => 45,
        'headers' => ['Origin' => 'https://www.dpremiumhomes.com', 'Referer' => 'https://www.dpremiumhomes.com/', 'Accept' => 'application/json'],
    ]);
    if (is_wp_error($res) || wp_remote_retrieve_response_code($res) !== 200) {
        WP_CLI::warning('Fetch failed: ' . $url . ' ' . (is_wp_error($res) ? $res->get_error_message() : wp_remote_retrieve_response_code($res)));
        return null;
    }
    return json_decode(wp_remote_retrieve_body($res), true);
}

/** Download an image once (cached by source URL) and return the attachment ID. */
function phi_image(string $url, string $title, int $parent = 0): int
{
    $url = trim($url);
    if ($url === '') {
        return 0;
    }
    if (!preg_match('#^https?://#', $url)) {
        $url = PH_IMG_BASE . ltrim($url, '/');
    }
    $existing = get_posts(['post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_ph_source_url', 'meta_value' => $url, 'fields' => 'ids', 'posts_per_page' => 1, 'lang' => '']);
    if ($existing) {
        return (int) $existing[0];
    }
    $tmp = download_url($url, 90);
    if (is_wp_error($tmp)) {
        WP_CLI::warning("Image download failed ($url): " . $tmp->get_error_message());
        return 0;
    }
    $name = basename(parse_url($url, PHP_URL_PATH));
    $id = media_handle_sideload(['name' => $name, 'tmp_name' => $tmp], $parent, $title);
    if (is_wp_error($id)) {
        @unlink($tmp);
        WP_CLI::warning("Image import failed ($url): " . $id->get_error_message());
        return 0;
    }
    update_post_meta($id, '_ph_source_url', $url);
    update_post_meta($id, '_wp_attachment_image_alt', $title);
    return (int) $id;
}

function phi_bn_digits(string $s): string
{
    return strtr($s, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
}

/** Get or create a term in English (+ linked Bangla translation). Returns [en_id, bn_id]. */
function phi_term(string $tax, string $en_name, string $bn_name, bool $has_pll): array
{
    $slug = sanitize_title($en_name);
    $en = get_term_by('slug', $slug, $tax);
    if (!$en) {
        $r = wp_insert_term($en_name, $tax, ['slug' => $slug]);
        $en = is_wp_error($r) ? null : get_term($r['term_id'], $tax);
    }
    if (!$en) {
        return [0, 0];
    }
    if (!$has_pll) {
        return [$en->term_id, 0];
    }
    pll_set_term_language($en->term_id, 'en');
    $bn_id = (int) pll_get_term($en->term_id, 'bn');
    if (!$bn_id) {
        $bn = get_term_by('slug', $slug . '-bn', $tax);
        if (!$bn) {
            $r = wp_insert_term($bn_name, $tax, ['slug' => $slug . '-bn']);
            $bn_id = is_wp_error($r) ? 0 : (int) $r['term_id'];
        } else {
            $bn_id = (int) $bn->term_id;
        }
        if ($bn_id) {
            pll_set_term_language($bn_id, 'bn');
            pll_save_term_translations(['en' => $en->term_id, 'bn' => $bn_id]);
        }
    }
    return [$en->term_id, $bn_id];
}

/** Lower bound of "1 Crore - 2 Crore BDT" in taka, for sorting. */
function phi_price_from(string $range): string
{
    if (preg_match('/^\s*under/i', $range)) {
        return '1';
    }
    if (preg_match('/([\d.]+)\s*(crore|lac|lakh)/i', $range, $m)) {
        $mult = stripos($m[2], 'crore') !== false ? 10000000 : 100000;
        return (string) (int) round((float) $m[1] * $mult);
    }
    return '';
}

/* ---------- 1. source data ---------- */

WP_CLI::log('Fetching project list…');
$list = phi_get_json(PH_API . '/projects');
if (!$list || empty($list['projects'])) {
    WP_CLI::error('Could not read the project list from the API.');
}
$projects = $list['projects'];
WP_CLI::log(count($projects) . ' projects found.');

/* ---------- 2. terms ---------- */

$status_bn   = ['Ongoing' => 'চলমান', 'Sold Out' => 'বিক্রি শেষ', 'Upcoming' => 'আসন্ন', 'Ready' => 'রেডি', 'Completed' => 'সম্পন্ন'];
$type_bn     = ['Residential' => 'আবাসিক', 'Commercial' => 'বাণিজ্যিক', 'Studio' => 'স্টুডিও', 'Resort' => 'রিসোর্ট'];
$location_bn = [
    'Bashundhara Residential Area' => 'বসুন্ধরা আবাসিক এলাকা',
    'ATI Model Society'            => 'এটিআই মডেল সোসাইটি',
    'The Premium Smart City'       => 'দ্য প্রিমিয়াম স্মার্ট সিটি',
    "Cox's Bazar"                  => 'কক্সবাজার',
    'Jolshiri Abashon'             => 'জলসিঁড়ি আবাসন',
    'Ashulia Model Town'           => 'আশুলিয়া মডেল টাউন',
];
$facing_bn = ['North' => 'উত্তর', 'South' => 'দক্ষিণ', 'East' => 'পূর্ব', 'West' => 'পশ্চিম'];
$unit_status_bn = ['available' => 'খালি', 'sold' => 'বিক্রি হয়েছে', 'sold out' => 'বিক্রি হয়েছে', 'booked' => 'বুকড', 'reserved' => 'সংরক্ষিত'];

/* ---------- 3. remove sample projects ---------- */

$samples = get_posts(['post_type' => 'project', 'posts_per_page' => -1, 'post_status' => 'any', 'fields' => 'ids', 'lang' => '', 'meta_query' => [['key' => '_ph_source_id', 'compare' => 'NOT EXISTS']]]);
foreach ($samples as $sid) {
    wp_delete_post($sid, true);
}
WP_CLI::log('Removed ' . count($samples) . ' sample projects.');

/* ---------- 4. import ---------- */

$featured_left = 5;
$done = 0;
foreach ($projects as $order => $p) {
    $sid = (int) $p['id'];
    $name = trim($p['name']);
    WP_CLI::log(sprintf('[%d/%d] %s', $order + 1, count($projects), $name));

    $detail = phi_get_json(PH_API . '/projects/get-property-by-id/?id=' . $sid);
    $d = $detail['property'] ?? [];
    usleep(250000); // be gentle with their server

    // Type
    $types = strtolower((string) ($p['types'] ?? ''));
    $lname = strtolower($name);
    $type = str_contains($lname, 'commercial') || $types === 'commercial' ? 'Commercial'
        : (str_contains($types, 'studio') || str_contains($lname, 'studio') ? 'Studio'
        : ($lname === 'the nature' ? 'Resort' : 'Residential'));

    $loc_name    = trim($d['location']['name'] ?? $p['location'] ?? '');
    $status_name = trim($p['status'] ?? 'Ongoing') ?: 'Ongoing';
    [$loc_en, $loc_bnid]       = $loc_name ? phi_term('project_location', $loc_name, $location_bn[$loc_name] ?? $loc_name, $has_pll) : [0, 0];
    [$status_en, $status_bnid] = phi_term('project_status', $status_name, $status_bn[$status_name] ?? $status_name, $has_pll);
    [$type_en, $type_bnid]     = phi_term('project_type', $type, $type_bn[$type] ?? $type, $has_pll);

    // Text
    $desc    = trim((string) ($d['description'] ?? $p['description'] ?? ''));
    $hover   = trim((string) ($p['hover_text'] ?? ''));
    $content = $desc !== '' ? wpautop(wp_kses_post($desc)) : ($hover !== '' ? wpautop(esc_html($hover)) : '');
    $excerpt = $hover !== '' ? $hover : wp_trim_words(wp_strip_all_tags($desc), 30, '…');

    // Units
    $units_src = $d['floor_wise_unit_meta'] ?? $d['units'] ?? ($p['floor_wise_unit_meta']['typical_floor'] ?? []);
    $unit_lines = [];
    $unit_lines_bn = [];
    $sizes = [];
    $beds = [];
    $plan_urls = [];
    foreach ((array) $units_src as $u) {
        $uname = trim((string) ($u['unit_name'] ?? $u['name'] ?? ''));
        if ($uname === '') {
            continue;
        }
        $sqft = (int) ($u['sqft'] ?? preg_replace('/\D/', '', (string) ($u['size'] ?? '')));
        $bed = trim((string) ($u['bedrooms'] ?? ''));
        $bath = trim((string) ($u['bathrooms'] ?? ''));
        $bal = trim((string) ($u['balcony'] ?? ''));
        $facing = trim((string) ($u['facing'] ?? ''));
        $ustatus = trim((string) ($u['status'] ?? ''));
        if ($sqft) {
            $sizes[] = $sqft;
        }
        if (is_numeric($bed)) {
            $beds[] = (int) $bed;
        }
        $unit_lines[] = implode(' | ', [$uname, $sqft ?: '', $bed, $bath, $bal, $facing, $ustatus]);
        $unit_lines_bn[] = implode(' | ', [
            $uname, $sqft ?: '', $bed, $bath, $bal,
            strtr($facing, $facing_bn),
            $unit_status_bn[strtolower($ustatus)] ?? $ustatus,
        ]);
        if (!empty($u['floor_plan_image'])) {
            $plan_urls[] = $u['floor_plan_image'];
        }
    }
    $apt_size = $sizes ? (min($sizes) === max($sizes) ? number_format(min($sizes)) : number_format(min($sizes)) . ' – ' . number_format(max($sizes))) . ' sft' : trim((string) ($p['suite_sizes'] ?? ''));
    $bed_txt  = $beds ? (min($beds) === max($beds) ? (string) min($beds) : min($beds) . ' – ' . max($beds)) : '';

    // Existing post (re-run) or new
    $existing = get_posts(['post_type' => 'project', 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids', 'lang' => '', 'meta_query' => [['key' => '_ph_source_id', 'value' => $sid], ['key' => '_ph_lang', 'value' => 'en']]]);
    $postarr = [
        'post_type'    => 'project',
        'post_status'  => 'publish',
        'post_title'   => $name,
        'post_name'    => $p['slug'] ?: sanitize_title($name),
        'post_content' => $content,
        'post_excerpt' => $excerpt,
        'menu_order'   => $order,
    ];
    if ($existing) {
        $postarr['ID'] = $existing[0];
    }
    $pid = wp_insert_post($postarr, true);
    if (is_wp_error($pid)) {
        WP_CLI::warning('Could not save ' . $name . ': ' . $pid->get_error_message());
        continue;
    }
    if ($has_pll) {
        pll_set_post_language($pid, 'en');
    }

    // Images: detail gallery first, then list images
    $img_urls = array_values(array_unique(array_filter(array_map('trim', array_merge(
        (array) ($d['images'] ?? []),
        [$p['image'] ?? '', $p['image2'] ?? '', $p['image3'] ?? '']
    )))));
    $img_urls = array_map(fn($u) => preg_match('#^https?://#', $u) ? $u : PH_IMG_BASE . $u, $img_urls);
    $gallery = [];
    foreach ($img_urls as $i => $u) {
        $aid = phi_image($u, $name . ' – ' . ($i + 1), $pid);
        if ($aid) {
            $gallery[] = $aid;
        }
    }
    $plans = [];
    foreach (array_unique($plan_urls) as $u) {
        if (in_array($u, $img_urls, true)) {
            continue; // their unit plans often just repeat the cover image
        }
        $aid = phi_image($u, $name . ' – floor plan', $pid);
        if ($aid) {
            $plans[] = $aid;
        }
    }

    // Nearby places with photos
    $nearby = [];
    $nearby_imgs = [];
    foreach ((array) ($d['amenities'] ?? []) as $a) {
        $an = trim((string) ($a['name'] ?? ''));
        if ($an === '') {
            continue;
        }
        $nearby[] = $an;
        $nearby_imgs[] = !empty($a['image']) ? phi_image($a['image'], $an) : 0;
    }

    // Amenities from the yes/no flags
    $flags = [
        'Passenger lift'      => (int) ($p['passenger_lift'] ?? 0) > 0,
        'Cargo lift'          => (int) ($p['cargo_lift'] ?? 0) > 0,
        'Electricity backup'  => !empty($p['electricity_backup']),
        'Car parking'         => !empty($p['car_parking']),
        'Rooftop gardening'   => !empty($p['rooftop_gardening']),
        'Swimming pool'       => !empty($p['swimming_pool']),
        'Convention hall'     => !empty($p['convention']),
    ];
    $flags_bn = ['Passenger lift' => 'প্যাসেঞ্জার লিফট', 'Cargo lift' => 'কার্গো লিফট', 'Electricity backup' => 'বিদ্যুৎ ব্যাকআপ', 'Car parking' => 'কার পার্কিং', 'Rooftop gardening' => 'রুফটপ গার্ডেন', 'Swimming pool' => 'সুইমিং পুল', 'Convention hall' => 'কনভেনশন হল'];
    $amen = array_keys(array_filter($flags));
    $amen_bn = array_map(fn($a) => $flags_bn[$a], $amen);

    // Location for the map
    $lat = $d['latitude'] ?? null;
    $lng = $d['longitude'] ?? null;
    $map = ($lat && $lng) ? $lat . ', ' . $lng : trim((string) ($p['project_map_location'] ?: $loc_name));
    $address = implode(', ', array_filter([
        !empty($p['plot_no']) ? 'Plot ' . trim($p['plot_no']) : '',
        !empty($p['block_no']) ? 'Block ' . trim($p['block_no']) : '',
        trim((string) ($p['project_map_location'] ?: $loc_name)),
    ]));

    $featured = $featured_left > 0 && $status_name === 'Ongoing' && $gallery;
    if ($featured) {
        $featured_left--;
    }
    $price_range = trim((string) ($p['price_range'] ?? $p['price'] ?? ''));

    $meta = [
        '_ph_source_id'     => (string) $sid,
        '_ph_lang'          => 'en',
        'ph_tagline'        => '',
        'ph_address'        => $address,
        'ph_floors'         => trim((string) ($p['building_type'] ?? '')),
        'ph_units'          => (string) ($p['total_share'] ?? ''),
        'ph_unit_per_floor' => (string) ($p['unit_per_floor'] ?? ''),
        'ph_apt_size'       => $apt_size,
        'ph_bedrooms'       => $bed_txt,
        'ph_access'         => trim((string) ($p['front_road'] ?? '')),
        'ph_passenger_lift' => (int) ($p['passenger_lift'] ?? 0) > 0 ? (string) (int) $p['passenger_lift'] : '',
        'ph_cargo_lift'     => (int) ($p['cargo_lift'] ?? 0) > 0 ? (string) (int) $p['cargo_lift'] : '',
        'ph_power_backup'   => !empty($p['electricity_backup']) ? 'Yes' : '',
        'ph_parking'        => !empty($p['car_parking']) ? 'Yes' : '',
        'ph_handover'       => trim((string) ($p['handover'] ?? '')),
        'ph_price_range'    => $price_range,
        'ph_price_from'     => phi_price_from($price_range),
        'ph_map'            => $map,
        'ph_video'          => trim((string) ($d['video_tour_url'] ?? '')),
        'ph_brochure'       => trim((string) ($d['brochure_link'] ?? $p['brochure_link'] ?? '')),
        'ph_unit_mix'       => implode("\n", $unit_lines),
        'ph_nearby'         => implode("\n", $nearby),
        'ph_nearby_images'  => implode(',', $nearby_imgs),
        'ph_amenities'      => implode("\n", $amen),
        'ph_gallery'        => implode(',', $gallery),
        'ph_floor_plans'    => implode(',', $plans),
        'ph_featured'       => $featured ? '1' : '',
        'ph_progress'       => '',
        'ph_type_label'     => trim((string) ($p['types'] ?? '')) ?: '-',
        'ph_sale_status'    => trim((string) ($p['project_sale_status'] ?? '')),
    ];
    foreach ($meta as $k => $v) {
        $v === '' ? delete_post_meta($pid, $k) : update_post_meta($pid, $k, $v);
    }
    $gallery ? set_post_thumbnail($pid, $gallery[0]) : delete_post_thumbnail($pid);
    wp_set_object_terms($pid, array_filter([$loc_en]), 'project_location');
    wp_set_object_terms($pid, array_filter([$status_en]), 'project_status');
    wp_set_object_terms($pid, array_filter([$type_en]), 'project_type');

    /* Bangla version */
    if ($has_pll) {
        $bn_id = (int) pll_get_post($pid, 'bn');
        $bnarr = $postarr;
        unset($bnarr['ID']);
        $bnarr['post_name'] = $postarr['post_name'] . '-bn';
        if ($bn_id) {
            $bnarr['ID'] = $bn_id;
        }
        $bn_id = wp_insert_post($bnarr, true);
        if (!is_wp_error($bn_id)) {
            pll_set_post_language($bn_id, 'bn');
            $bn_meta = array_merge($meta, [
                '_ph_lang'          => 'bn',
                'ph_address'        => strtr(phi_bn_digits(str_replace(['Plot ', 'Block '], ['প্লট ', 'ব্লক '], $address)), [$loc_name => $location_bn[$loc_name] ?? $loc_name]),
                'ph_units'          => phi_bn_digits($meta['ph_units']),
                'ph_unit_per_floor' => phi_bn_digits($meta['ph_unit_per_floor']),
                'ph_apt_size'       => phi_bn_digits(str_replace('sft', 'বর্গফুট', $apt_size)),
                'ph_bedrooms'       => phi_bn_digits($bed_txt),
                'ph_access'         => phi_bn_digits(str_ireplace(['Feet', '&'], ['ফুট', 'ও'], $meta['ph_access'])),
                'ph_passenger_lift' => phi_bn_digits($meta['ph_passenger_lift']),
                'ph_cargo_lift'     => phi_bn_digits($meta['ph_cargo_lift']),
                'ph_power_backup'   => $meta['ph_power_backup'] ? 'হ্যাঁ' : '',
                'ph_parking'        => $meta['ph_parking'] ? 'হ্যাঁ' : '',
                'ph_unit_mix'       => implode("\n", $unit_lines_bn),
                'ph_amenities'      => implode("\n", $amen_bn),
                'ph_type_label'     => phi_bn_digits(str_ireplace(
                    ['Single Project', 'Studio Project', 'Residential', 'Commercial', 'Condominium', 'BED ROOM', 'Bedroom'],
                    ['একক প্রকল্প', 'স্টুডিও প্রকল্প', 'আবাসিক', 'বাণিজ্যিক', 'কন্ডোমিনিয়াম', 'বেডরুম', 'বেডরুম'],
                    $meta['ph_type_label']
                )),
                'ph_sale_status'    => strtr($meta['ph_sale_status'], ['On Sale' => 'বিক্রয় চলছে', 'Sold Out' => 'বিক্রি শেষ']),
            ]);
            foreach ($bn_meta as $k => $v) {
                $v === '' ? delete_post_meta($bn_id, $k) : update_post_meta($bn_id, $k, $v);
            }
            $gallery ? set_post_thumbnail($bn_id, $gallery[0]) : delete_post_thumbnail($bn_id);
            wp_set_object_terms($bn_id, array_filter([$loc_bnid]), 'project_location');
            wp_set_object_terms($bn_id, array_filter([$status_bnid]), 'project_status');
            wp_set_object_terms($bn_id, array_filter([$type_bnid]), 'project_type');
            pll_save_post_translations(['en' => $pid, 'bn' => $bn_id]);
        }
    }
    $done++;
}

/* ---------- 5. tidy up empty sample locations ---------- */

$removed = 0;
foreach (get_terms(['taxonomy' => 'project_location', 'hide_empty' => false, 'lang' => '']) as $t) {
    if ((int) $t->count === 0) {
        wp_delete_term($t->term_id, 'project_location');
        $removed++;
    }
}

delete_transient('ph_project_options');
flush_rewrite_rules();
WP_CLI::success("Imported $done projects (English + Bangla). Removed $removed empty sample locations.");
