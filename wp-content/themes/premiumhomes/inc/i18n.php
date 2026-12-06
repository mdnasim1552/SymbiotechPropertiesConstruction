<?php
/**
 * Bangla / English support (Polylang integration).
 */

defined('ABSPATH') || exit;

/* Translatable content types (leads stay language-neutral). */
add_filter('pll_get_post_types', function (array $types, bool $is_settings) {
    foreach (['project', 'team_member', 'testimonial', 'faq'] as $t) {
        $types[$t] = $t;
    }
    unset($types['ph_lead']);
    return $types;
}, 10, 2);

add_filter('pll_get_taxonomies', function (array $taxonomies, bool $is_settings) {
    foreach (['project_status', 'project_location', 'project_type', 'faq_group'] as $t) {
        $taxonomies[$t] = $t;
    }
    return $taxonomies;
}, 10, 2);

/*
 * When Polylang syncs custom fields between translations, keep only language-neutral
 * values in sync (price, progress, media, map). Text fields stay separate per language.
 */
add_filter('pll_copy_post_metas', function (array $keys, bool $sync) {
    if (!$sync) {
        return $keys; // Creating a new translation: copy everything as a starting point.
    }
    $per_language = [
        'ph_tagline', 'ph_address', 'ph_land_size', 'ph_floors', 'ph_units', 'ph_apt_size', 'ph_bedrooms', 'ph_parking', 'ph_handover',
        'ph_amenities', 'ph_designation', 'ph_unit_per_floor', 'ph_access', 'ph_passenger_lift', 'ph_cargo_lift', 'ph_power_backup',
        'ph_price_range', 'ph_unit_mix', 'ph_nearby', 'ph_type_label', 'ph_sale_status',
        'ph_about_stats', 'ph_why_title', 'ph_why_text', 'ph_why_points', 'ph_values_title', 'ph_values_text', 'ph_values',
        'ph_journey_title', 'ph_journey', 'ph_partners_title', 'ph_about_cta_title', 'ph_about_cta_text', 'ph_about_cta_button',
        'ph_contact_title', 'ph_contact_title_hl', 'ph_contact_text', 'ph_offices', 'ph_departments', 'ph_subject',
        'ph_dept_eyebrow', 'ph_dept_title', 'ph_dept_title_hl', 'ph_dept_text',
    ];
    return array_values(array_diff($keys, $per_language));
}, 10, 2);

/* Customizer texts appear in Languages → Translations. */
add_action('admin_init', function () {
    if (!function_exists('pll_register_string')) {
        return;
    }
    $defaults = ph_defaults();
    foreach (ph_translatable_opts() as $key) {
        $value = (string) get_theme_mod($key, $defaults[$key] ?? '');
        if ($value !== '') {
            pll_register_string($key, $value, 'Premium Homes', in_array($key, ['ph_intro_text', 'ph_address'], true));
        }
    }
});

/* AJAX requests (lead form, wishlist) answer in the visitor's language. */
function ph_ajax_locale(): void
{
    $lang = isset($_POST['lang']) ? sanitize_key(wp_unslash($_POST['lang'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification
    if ($lang === '' || !function_exists('pll_languages_list')) {
        return;
    }
    $slugs   = pll_languages_list(['fields' => 'slug']);
    $locales = pll_languages_list(['fields' => 'locale']);
    $i = array_search($lang, $slugs, true);
    if ($i !== false && !empty($locales[$i])) {
        switch_to_locale($locales[$i]);
        if (function_exists('PLL') && PLL()->model) {
            $language = PLL()->model->get_language($lang);
            if ($language) {
                PLL()->curlang = $language;
            }
        }
    }
}

/* Current language slug for forms and scripts. */
function ph_current_lang(): string
{
    return function_exists('pll_current_language') ? (string) pll_current_language('slug') : '';
}
