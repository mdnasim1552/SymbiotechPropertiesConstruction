<?php
/**
 * Custom fields for projects, team members and reviews (no plugin needed).
 */

defined('ABSPATH') || exit;

function ph_field_sets(): array
{
    return [
        'project' => [
            'title'  => __('Project details', 'premiumhomes'),
            'fields' => [
                'ph_tagline'     => ['label' => __('Tagline', 'premiumhomes'), 'type' => 'text', 'wide' => true, 'placeholder' => 'Where the lake becomes your everyday view'],
                'ph_address'     => ['label' => __('Full address', 'premiumhomes'), 'type' => 'text', 'wide' => true, 'placeholder' => 'Plot 12, Road 5, Block C, Bashundhara R/A, Dhaka'],
                'ph_land_size'   => ['label' => __('Land size', 'premiumhomes'), 'type' => 'text', 'placeholder' => '10 Katha'],
                'ph_floors'      => ['label' => __('Building type', 'premiumhomes'), 'type' => 'text', 'placeholder' => 'B+G+M+18'],
                'ph_units'       => ['label' => __('Total units', 'premiumhomes'), 'type' => 'text', 'placeholder' => '108'],
                'ph_unit_per_floor' => ['label' => __('Units per floor', 'premiumhomes'), 'type' => 'text', 'placeholder' => '6'],
                'ph_apt_size'    => ['label' => __('Apartment size', 'premiumhomes'), 'type' => 'text', 'placeholder' => '1250 – 1650 sft'],
                'ph_bedrooms'    => ['label' => __('Bedrooms', 'premiumhomes'), 'type' => 'text', 'placeholder' => '3 – 4'],
                'ph_access'      => ['label' => __('Road access', 'premiumhomes'), 'type' => 'text', 'placeholder' => '40 Feet & 25 Feet'],
                'ph_passenger_lift' => ['label' => __('Passenger lifts', 'premiumhomes'), 'type' => 'text', 'placeholder' => '2'],
                'ph_cargo_lift'  => ['label' => __('Cargo lifts', 'premiumhomes'), 'type' => 'text', 'placeholder' => '1'],
                'ph_power_backup' => ['label' => __('Electricity backup', 'premiumhomes'), 'type' => 'text', 'placeholder' => 'Yes'],
                'ph_parking'     => ['label' => __('Parking', 'premiumhomes'), 'type' => 'text', 'placeholder' => '1 per unit'],
                'ph_price_range' => ['label' => __('Price range (shown on site)', 'premiumhomes'), 'type' => 'text', 'placeholder' => '1 Crore - 2 Crore BDT', 'help' => __('Shown instead of "Starting from" when filled.', 'premiumhomes')],
                'ph_price_from'  => ['label' => __('Starting price (BDT, for sorting)', 'premiumhomes'), 'type' => 'number', 'placeholder' => '8500000', 'help' => __('Leave both price fields empty to show "Price on request".', 'premiumhomes')],
                'ph_brochure'    => ['label' => __('Brochure link', 'premiumhomes'), 'type' => 'url', 'placeholder' => 'https://drive.google.com/…'],
                'ph_handover'    => ['label' => __('Handover', 'premiumhomes'), 'type' => 'text', 'placeholder' => 'December 2027'],
                'ph_progress'    => ['label' => __('Construction progress (%)', 'premiumhomes'), 'type' => 'number', 'min' => 0, 'max' => 100, 'placeholder' => '45'],
                'ph_featured'    => ['label' => __('Show in homepage slider', 'premiumhomes'), 'type' => 'checkbox'],
                'ph_video'       => ['label' => __('YouTube video URL', 'premiumhomes'), 'type' => 'url', 'wide' => true, 'placeholder' => 'https://www.youtube.com/watch?v=…'],
                'ph_map'         => ['label' => __('Map location', 'premiumhomes'), 'type' => 'text', 'wide' => true, 'placeholder' => '23.8151, 90.4255  or  Bashundhara R/A Block C, Dhaka', 'help' => __('Coordinates or a search text for Google Maps.', 'premiumhomes')],
                'ph_amenities'   => ['label' => __('Amenities (one per line)', 'premiumhomes'), 'type' => 'textarea', 'wide' => true, 'placeholder' => "Rooftop garden\nGym\nGenerator back-up\nCCTV & 24/7 security"],
                'ph_unit_mix'    => ['label' => __('Available units (one per line)', 'premiumhomes'), 'type' => 'textarea', 'wide' => true, 'placeholder' => "Unit A | 1930 | 3 | 3 | 3 | South-East | Available\nUnit B | 2605 | 4 | 4 | 4 | South-East | Sold", 'help' => __('Format: name | size (sqft) | bedrooms | bathrooms | balconies | facing | status', 'premiumhomes')],
                'ph_nearby'      => ['label' => __('Nearby places (one per line)', 'premiumhomes'), 'type' => 'textarea', 'wide' => true, 'placeholder' => "Jamuna Future Park\nBashundhara City Shopping Mall"],
                'ph_nearby_images' => ['label' => __('Nearby place photos (same order as above)', 'premiumhomes'), 'type' => 'gallery', 'wide' => true],
                'ph_gallery'     => ['label' => __('Photo gallery', 'premiumhomes'), 'type' => 'gallery', 'wide' => true],
                'ph_floor_plans' => ['label' => __('Floor plans', 'premiumhomes'), 'type' => 'gallery', 'wide' => true],
            ],
        ],
        'team_member' => [
            'title'  => __('Team member details', 'premiumhomes'),
            'fields' => [
                'ph_designation' => ['label' => __('Designation', 'premiumhomes'), 'type' => 'text', 'placeholder' => 'Managing Director'],
                'ph_linkedin'    => ['label' => __('LinkedIn URL', 'premiumhomes'), 'type' => 'url'],
            ],
        ],
        'page' => [
            'title'    => __('About page sections', 'premiumhomes'),
            'template' => 'templates/about.php',
            'fields'   => [
                'ph_about_hero'       => ['label' => __('Banner photo', 'premiumhomes'), 'type' => 'gallery', 'wide' => true, 'help' => __('Pick one image.', 'premiumhomes')],
                'ph_about_stats'      => ['label' => __('Stats (one per line: number | label)', 'premiumhomes'), 'type' => 'textarea', 'wide' => true, 'placeholder' => "2,500+ | Happy Clients\n4.9/5 | Average Rating"],
                'ph_why_title'        => ['label' => __('"Why choose us" heading', 'premiumhomes'), 'type' => 'text', 'wide' => true],
                'ph_why_text'         => ['label' => __('"Why choose us" text', 'premiumhomes'), 'type' => 'textarea', 'wide' => true],
                'ph_why_points'       => ['label' => __('"Why choose us" checklist (one per line)', 'premiumhomes'), 'type' => 'textarea', 'wide' => true],
                'ph_why_image'        => ['label' => __('"Why choose us" image', 'premiumhomes'), 'type' => 'gallery', 'wide' => true, 'help' => __('Pick one image.', 'premiumhomes')],
                'ph_values_title'     => ['label' => __('Values heading', 'premiumhomes'), 'type' => 'text'],
                'ph_values_text'      => ['label' => __('Values intro', 'premiumhomes'), 'type' => 'text', 'wide' => true],
                'ph_values'           => ['label' => __('Values (one per line: title | text)', 'premiumhomes'), 'type' => 'textarea', 'wide' => true],
                'ph_journey_title'    => ['label' => __('Timeline heading', 'premiumhomes'), 'type' => 'text'],
                'ph_journey'          => ['label' => __('Timeline (one per line: year | title | text)', 'premiumhomes'), 'type' => 'textarea', 'wide' => true],
                'ph_partners_title'   => ['label' => __('Partners heading', 'premiumhomes'), 'type' => 'text'],
                'ph_partners'         => ['label' => __('Partner / supplier logos', 'premiumhomes'), 'type' => 'gallery', 'wide' => true],
                'ph_about_cta_title'  => ['label' => __('Bottom box heading', 'premiumhomes'), 'type' => 'text'],
                'ph_about_cta_text'   => ['label' => __('Bottom box text', 'premiumhomes'), 'type' => 'text', 'wide' => true],
                'ph_about_cta_button' => ['label' => __('Bottom box button', 'premiumhomes'), 'type' => 'text'],
            ],
        ],
        'page:contact' => [
            'title'    => __('Contact page sections', 'premiumhomes'),
            'template' => 'templates/contact.php',
            'fields'   => [
                'ph_contact_title'    => ['label' => __('Heading (first part)', 'premiumhomes'), 'type' => 'text', 'placeholder' => 'Get In'],
                'ph_contact_title_hl' => ['label' => __('Heading (green part)', 'premiumhomes'), 'type' => 'text', 'placeholder' => 'Touch'],
                'ph_contact_text'     => ['label' => __('Text under heading', 'premiumhomes'), 'type' => 'text', 'wide' => true],
                'ph_offices'          => ['label' => __('Offices (one per line: name | address | phone | email | hours — separate hour lines with ;)', 'premiumhomes'), 'type' => 'textarea', 'wide' => true, 'placeholder' => 'Corporate Office | 1052/1 Shopno Bilash Tower (A1), Ghatarchar… | +880 1333-321333 | symbiotech.spc@gmail.com | Saturday - Thursday: 9:30 AM - 6:30 PM; Friday: Closed'],
                'ph_departments'      => ['label' => __('Departments (one per line: name | email | phone)', 'premiumhomes'), 'type' => 'textarea', 'wide' => true],
                'ph_dept_eyebrow'     => ['label' => __('Departments: small label above the heading (empty = default)', 'premiumhomes'), 'type' => 'text', 'placeholder' => 'Departments'],
                'ph_dept_title'       => ['label' => __('Departments: heading, first part (empty = default)', 'premiumhomes'), 'type' => 'text', 'placeholder' => 'Reach the Right'],
                'ph_dept_title_hl'    => ['label' => __('Departments: heading, green part (empty = default)', 'premiumhomes'), 'type' => 'text', 'placeholder' => 'Department'],
                'ph_dept_text'        => ['label' => __('Departments: text under the heading (empty = default)', 'premiumhomes'), 'type' => 'text', 'wide' => true, 'placeholder' => 'Contact the relevant team directly for faster and more personalised assistance.'],
            ],
        ],
        'page:policy' => [
            'title'    => __('Policy details', 'premiumhomes'),
            'template' => 'templates/policy.php',
            'fields'   => [
                'ph_policy_group'    => ['label' => __('Group (Booking, Refund, Legal or Service)', 'premiumhomes'), 'type' => 'text', 'placeholder' => 'Booking'],
                'ph_policy_title_bn' => ['label' => __('Bangla title (shown under the English one in the list)', 'premiumhomes'), 'type' => 'text', 'wide' => true],
            ],
        ],
        'testimonial' => [
            'title'  => __('Review details', 'premiumhomes'),
            'fields' => [
                'ph_designation' => ['label' => __('Client info', 'premiumhomes'), 'type' => 'text', 'placeholder' => 'Apartment owner, Green Valley Residence'],
                'ph_rating'      => ['label' => __('Rating (1–5)', 'premiumhomes'), 'type' => 'number', 'min' => 1, 'max' => 5, 'placeholder' => '5'],
                'ph_video'       => ['label' => __('YouTube video URL', 'premiumhomes'), 'type' => 'url', 'wide' => true, 'placeholder' => 'https://www.youtube.com/watch?v=…'],
                'ph_review_project' => ['label' => __('Project', 'premiumhomes'), 'type' => 'text', 'placeholder' => 'The Premium Green Valley'],
                'ph_review_date'    => ['label' => __('Date (e.g. December 2023)', 'premiumhomes'), 'type' => 'text', 'placeholder' => 'December 2023'],
            ],
        ],
    ];
}

/**
 * The field set for a post: matched by post type, and for pages also by page template
 * (sets are keyed "post_type" or "post_type:anything" with a 'template').
 */
function ph_field_set_for(WP_Post $post): ?array
{
    foreach (ph_field_sets() as $key => $set) {
        $type = explode(':', $key)[0];
        if ($type !== $post->post_type) {
            continue;
        }
        if (!empty($set['template']) && get_page_template_slug($post) !== $set['template']) {
            continue;
        }
        return $set;
    }
    return null;
}

add_action('add_meta_boxes', function (string $post_type, $post = null) {
    if ($post instanceof WP_Post && ($set = ph_field_set_for($post))) {
        add_meta_box('ph_fields', $set['title'], 'ph_render_fields', $post_type, 'normal', 'high');
    }
}, 10, 2);

function ph_render_fields(WP_Post $post): void
{
    $set = ph_field_set_for($post);
    if (!$set) {
        return;
    }
    wp_nonce_field('ph_save_fields', 'ph_fields_nonce');
    echo '<div class="ph-fields">';
    foreach ($set['fields'] as $key => $f) {
        $value = get_post_meta($post->ID, $key, true);
        $id    = 'ph-field-' . $key;
        $class = 'ph-field' . (!empty($f['wide']) ? ' ph-field--wide' : '');
        echo '<div class="' . esc_attr($class) . '">';

        if ($f['type'] === 'checkbox') {
            printf(
                '<label class="ph-check"><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s> %4$s</label>',
                esc_attr($id),
                esc_attr($key),
                checked($value, '1', false),
                esc_html($f['label'])
            );
        } else {
            printf('<label for="%s">%s</label>', esc_attr($id), esc_html($f['label']));
        }

        switch ($f['type']) {
            case 'textarea':
                printf(
                    '<textarea id="%s" name="%s" rows="5" placeholder="%s">%s</textarea>',
                    esc_attr($id),
                    esc_attr($key),
                    esc_attr($f['placeholder'] ?? ''),
                    esc_textarea($value)
                );
                break;
            case 'gallery':
                $ids = array_filter(array_map('absint', explode(',', (string) $value)));
                echo '<div class="ph-gallery-field" data-ph-gallery>';
                printf('<input type="hidden" name="%s" value="%s" data-ph-gallery-input>', esc_attr($key), esc_attr(implode(',', $ids)));
                echo '<ul class="ph-gallery-preview" data-ph-gallery-preview>';
                foreach ($ids as $aid) {
                    $src = wp_get_attachment_image_url($aid, 'thumbnail');
                    if ($src) {
                        printf('<li><img src="%s" alt=""></li>', esc_url($src));
                    }
                }
                echo '</ul>';
                printf(
                    '<button type="button" class="button" data-ph-gallery-select>%s</button> <button type="button" class="button-link-delete" data-ph-gallery-clear>%s</button>',
                    esc_html__('Select images', 'premiumhomes'),
                    esc_html__('Clear', 'premiumhomes')
                );
                echo '</div>';
                break;
            case 'checkbox':
                break;
            default:
                printf(
                    '<input type="%s" id="%s" name="%s" value="%s" placeholder="%s"%s%s>',
                    esc_attr($f['type']),
                    esc_attr($id),
                    esc_attr($key),
                    esc_attr($value),
                    esc_attr($f['placeholder'] ?? ''),
                    isset($f['min']) ? ' min="' . (int) $f['min'] . '"' : '',
                    isset($f['max']) ? ' max="' . (int) $f['max'] . '"' : ''
                );
        }

        if (!empty($f['help'])) {
            printf('<p class="description">%s</p>', esc_html($f['help']));
        }
        echo '</div>';
    }
    echo '</div>';
}

add_action('save_post', function (int $post_id, WP_Post $post) {
    $set = ph_field_set_for($post);
    if (!$set) {
        return;
    }
    if (!isset($_POST['ph_fields_nonce']) || !wp_verify_nonce(sanitize_key($_POST['ph_fields_nonce']), 'ph_save_fields')) {
        return;
    }
    if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($post_id) || !current_user_can('edit_post', $post_id)) {
        return;
    }

    foreach ($set['fields'] as $key => $f) {
        $raw = isset($_POST[$key]) ? wp_unslash($_POST[$key]) : ''; // phpcs:ignore -- sanitised per type below

        switch ($f['type']) {
            case 'checkbox':
                $value = $raw === '1' ? '1' : '';
                break;
            case 'number':
                if ($raw === '' || !is_numeric($raw)) {
                    $value = '';
                    break;
                }
                $num = (float) $raw;
                if (isset($f['min'])) {
                    $num = max((float) $f['min'], $num);
                }
                if (isset($f['max'])) {
                    $num = min((float) $f['max'], $num);
                }
                $value = (string) (floor($num) == $num ? (int) $num : $num);
                break;
            case 'url':
                $value = esc_url_raw(trim($raw));
                break;
            case 'textarea':
                $value = sanitize_textarea_field($raw);
                break;
            case 'gallery':
                $value = implode(',', array_filter(array_map('absint', explode(',', $raw))));
                break;
            default:
                $value = sanitize_text_field($raw);
        }

        if ($value === '') {
            delete_post_meta($post_id, $key);
        } else {
            update_post_meta($post_id, $key, $value);
        }
    }
}, 10, 2);

/* Admin list columns for projects. */
add_filter('manage_project_posts_columns', function (array $cols) {
    $new = [];
    foreach ($cols as $key => $label) {
        if ($key === 'title') {
            $new['ph_thumb'] = '';
        }
        $new[$key] = $label;
        if ($key === 'title') {
            $new['ph_price']    = __('From', 'premiumhomes');
            $new['ph_progress'] = __('Progress', 'premiumhomes');
        }
    }
    return $new;
});

add_action('manage_project_posts_custom_column', function (string $col, int $post_id) {
    if ($col === 'ph_thumb') {
        echo get_the_post_thumbnail($post_id, [56, 56]) ?: '—';
    } elseif ($col === 'ph_price') {
        echo esc_html(ph_price(get_post_meta($post_id, 'ph_price_from', true)) ?: '—');
    } elseif ($col === 'ph_progress') {
        $p = get_post_meta($post_id, 'ph_progress', true);
        echo $p !== '' ? esc_html($p . '%') : '—';
    }
}, 10, 2);
