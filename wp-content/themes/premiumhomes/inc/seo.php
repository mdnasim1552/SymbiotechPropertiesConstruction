<?php
/**
 * SEO additions on top of Yoast SEO: project descriptions, structured data, index rules.
 */

defined('ABSPATH') || exit;

/** Meta description for a project, built from its details (used when none is written in Yoast). */
function ph_project_description(int $id): string
{
    $tagline = ph_meta('ph_tagline', $id);
    $loc     = ph_first_term('project_location', $id);
    $type    = ph_first_term('project_type', $id);
    $size    = ph_meta('ph_apt_size', $id);
    $price   = ph_price_text($id);
    $hand    = ph_meta('ph_handover', $id);
    $is_com  = $type && ph_term_key($type) === 'commercial';

    $parts = [];
    if ($size && $loc) {
        $parts[] = $is_com
            /* translators: 1: tagline, 2: size range, 3: area name */
            ? sprintf(__('%1$s. Commercial spaces of %2$s in %3$s, Dhaka.', 'premiumhomes'), $tagline ?: get_the_title($id), $size, $loc->name)
            /* translators: 1: tagline, 2: size range, 3: area name */
            : sprintf(__('%1$s. %2$s apartments in %3$s, Dhaka.', 'premiumhomes'), $tagline ?: get_the_title($id), $size, $loc->name);
    } elseif ($tagline) {
        $parts[] = $tagline . (ph_is_bn() ? '।' : '.');
    }
    if ($price) {
        /* translators: %s: price or price range */
        $parts[] = sprintf(__('Price: %s.', 'premiumhomes'), $price);
    }
    if ($hand) {
        /* translators: %s: handover date */
        $parts[] = sprintf(__('Handover %s.', 'premiumhomes'), $hand);
    }
    $parts[] = __('Book a free site visit.', 'premiumhomes');

    $text = implode(' ', $parts);
    return mb_strlen($text) > 300 ? mb_substr($text, 0, 297) . '…' : $text;
}

/** Plain-text excerpt for posts/pages without a written description. */
function ph_auto_description(): string
{
    if (is_singular('project')) {
        return ph_project_description(get_queried_object_id());
    }
    return '';
}

if (defined('WPSEO_VERSION')) {

    /* Fill empty descriptions on project pages (search result snippet + social shares). */
    foreach (['wpseo_metadesc', 'wpseo_opengraph_desc', 'wpseo_twitter_description'] as $hook) {
        add_filter($hook, function ($desc) {
            return (is_string($desc) && trim($desc) !== '') ? $desc : (ph_auto_description() ?: $desc);
        });
    }

    /*
     * Yoast caches the site name the first time it is used, before Polylang has switched language,
     * so Bangla titles would end in the English name. Swap in the translated name.
     */
    $ph_translate_sitename = function ($text) {
        if (!is_string($text) || !ph_is_bn()) {
            return $text;
        }
        static $raw = null;
        if ($raw === null) {
            global $wpdb;
            $raw = (string) $wpdb->get_var("SELECT option_value FROM {$wpdb->options} WHERE option_name = 'blogname'");
        }
        $translated = (string) get_option('blogname'); // Polylang filters this option per language.
        return ($raw !== '' && $translated !== $raw) ? str_replace($raw, $translated, $text) : $text;
    };
    foreach (['wpseo_title', 'wpseo_opengraph_title', 'wpseo_twitter_title', 'wpseo_opengraph_site_name'] as $hook) {
        add_filter($hook, $ph_translate_sitename, 20);
    }

    /* Filtered, sorted or keyword views of the project list: keep crawlers on the clean URLs. */
    add_filter('wpseo_robots', function ($robots) {
        if (is_post_type_archive('project') || is_tax(['project_status', 'project_location', 'project_type'])) {
            foreach (['q', 'sort', 'location', 'status', 'type'] as $param) {
                if (!empty($_GET[$param])) { // phpcs:ignore WordPress.Security.NonceVerification
                    return 'noindex, follow';
                }
            }
        }
        return $robots;
    });

    /* Organisation = real estate agent, with contact details from the Customizer. */
    add_filter('wpseo_schema_organization', function (array $data) {
        $data['@type'] = ['Organization', 'RealEstateAgent'];
        $data['telephone'] = ph_opt('ph_phone');
        $data['email'] = ph_opt('ph_email');
        $data['address'] = [
            '@type'           => 'PostalAddress',
            'streetAddress'   => ph_opt('ph_address'),
            'addressLocality' => 'Dhaka',
            'addressCountry'  => 'BD',
        ];
        $data['areaServed'] = 'Dhaka';
        $data['contactPoint'] = [
            '@type'             => 'ContactPoint',
            'telephone'         => ph_opt('ph_phone'),
            'contactType'       => 'sales',
            'areaServed'        => 'BD',
            'availableLanguage' => ['English', 'Bengali'],
        ];
        return $data;
    });

    /* Each project as an ApartmentComplex (or Place for commercial) in Yoast's schema graph. */
    add_filter('wpseo_schema_graph', function (array $graph) {
        if (!is_singular('project')) {
            return $graph;
        }
        $id   = get_queried_object_id();
        $url  = get_permalink($id);
        $type = ph_first_term('project_type', $id);
        $loc  = ph_first_term('project_location', $id);
        $node = [
            '@type'       => ($type && ph_term_key($type) === 'commercial') ? 'Place' : 'ApartmentComplex',
            '@id'         => $url . '#project',
            'name'        => get_the_title($id),
            'url'         => $url,
            'description' => ph_project_description($id),
            'address'     => [
                '@type'           => 'PostalAddress',
                'streetAddress'   => ph_meta('ph_address', $id),
                'addressLocality' => $loc ? $loc->name : 'Dhaka',
                'addressRegion'   => 'Dhaka',
                'addressCountry'  => 'BD',
            ],
            'mainEntityOfPage' => ['@id' => $url],
        ];
        $images = array_filter(array_map(fn($a) => wp_get_attachment_image_url($a, 'large'), array_merge([get_post_thumbnail_id($id)], ph_ids('ph_gallery', $id))));
        if ($images) {
            $node['image'] = array_values(array_unique($images));
        }
        $units = (int) preg_replace('/\D/', '', strtr(ph_meta('ph_units', $id), array_flip(['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'])));
        if ($units > 0 && $node['@type'] === 'ApartmentComplex') {
            $node['numberOfAccommodationUnits'] = $units;
        }
        if (preg_match('/^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*$/', ph_meta('ph_map', $id), $m)) {
            $node['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float) $m[1], 'longitude' => (float) $m[2]];
        }
        $amen = ph_lines('ph_amenities', $id);
        if ($amen) {
            $node['amenityFeature'] = array_map(fn($a) => ['@type' => 'LocationFeatureSpecification', 'name' => $a, 'value' => true], $amen);
        }
        $graph[] = $node;
        return $graph;
    });
}
