<?php
/**
 * Custom post types and taxonomies.
 */

defined('ABSPATH') || exit;

function ph_register_content_types(): void
{
    register_post_type('project', [
        'labels' => [
            'name'          => __('Projects', 'premiumhomes'),
            'singular_name' => __('Project', 'premiumhomes'),
            'add_new_item'  => __('Add new project', 'premiumhomes'),
            'edit_item'     => __('Edit project', 'premiumhomes'),
            'all_items'     => __('All projects', 'premiumhomes'),
            'search_items'  => __('Search projects', 'premiumhomes'),
        ],
        'public'        => true,
        'has_archive'   => 'projects',
        'rewrite'       => ['slug' => 'projects', 'with_front' => false],
        'menu_icon'     => 'dashicons-building',
        'menu_position' => 5,
        'supports'      => ['title', 'editor', 'thumbnail', 'excerpt', 'page-attributes', 'revisions'],
        'show_in_rest'  => true,
    ]);

    $taxonomies = [
        'project_status'   => [__('Project status', 'premiumhomes'), __('Status', 'premiumhomes'), 'project-status', false],
        'project_location' => [__('Locations', 'premiumhomes'), __('Location', 'premiumhomes'), 'location', true],
        'project_type'     => [__('Project types', 'premiumhomes'), __('Type', 'premiumhomes'), 'project-type', false],
    ];
    foreach ($taxonomies as $taxonomy => [$plural, $singular, $slug, $hierarchical]) {
        register_taxonomy($taxonomy, 'project', [
            'labels'            => ['name' => $plural, 'singular_name' => $singular],
            'hierarchical'      => $hierarchical,
            'public'            => true,
            'show_admin_column' => true,
            'show_in_rest'      => true,
            'meta_box_cb'       => $hierarchical ? null : 'post_categories_meta_box',
            'rewrite'           => ['slug' => $slug, 'with_front' => false],
        ]);
    }

    register_post_type('team_member', [
        'labels' => [
            'name'          => __('Team', 'premiumhomes'),
            'singular_name' => __('Team member', 'premiumhomes'),
            'add_new_item'  => __('Add team member', 'premiumhomes'),
            'edit_item'     => __('Edit team member', 'premiumhomes'),
        ],
        'public'             => false,
        'show_ui'            => true,
        'menu_icon'          => 'dashicons-groups',
        'menu_position'      => 6,
        'supports'           => ['title', 'editor', 'thumbnail', 'page-attributes'],
        'enter_title_here'   => __('Full name', 'premiumhomes'),
    ]);

    register_post_type('testimonial', [
        'labels' => [
            'name'          => __('Reviews', 'premiumhomes'),
            'singular_name' => __('Review', 'premiumhomes'),
            'add_new_item'  => __('Add review', 'premiumhomes'),
            'edit_item'     => __('Edit review', 'premiumhomes'),
        ],
        'public'        => false,
        'show_ui'       => true,
        'menu_icon'     => 'dashicons-format-quote',
        'menu_position' => 7,
        'supports'      => ['title', 'editor', 'thumbnail', 'page-attributes'],
    ]);

    register_post_type('faq', [
        'labels' => [
            'name'          => __('FAQs', 'premiumhomes'),
            'singular_name' => __('FAQ', 'premiumhomes'),
            'add_new_item'  => __('Add question', 'premiumhomes'),
            'edit_item'     => __('Edit question', 'premiumhomes'),
        ],
        'public'        => false,
        'show_ui'       => true,
        'menu_icon'     => 'dashicons-editor-help',
        'menu_position' => 8,
        'supports'      => ['title', 'editor', 'page-attributes'],
    ]);

    register_taxonomy('faq_group', 'faq', [
        'labels'            => ['name' => __('FAQ categories', 'premiumhomes'), 'singular_name' => __('FAQ category', 'premiumhomes')],
        'public'            => false,
        'show_ui'           => true,
        'show_admin_column' => true,
        'hierarchical'      => true,
        'show_in_rest'      => true,
    ]);

    register_post_type('ph_lead', [
        'labels' => [
            'name'          => __('Leads', 'premiumhomes'),
            'singular_name' => __('Lead', 'premiumhomes'),
            'edit_item'     => __('Lead details', 'premiumhomes'),
            'search_items'  => __('Search leads', 'premiumhomes'),
            'not_found'     => __('No leads yet.', 'premiumhomes'),
        ],
        'public'          => false,
        'show_ui'         => true,
        'menu_icon'       => 'dashicons-phone',
        'menu_position'   => 4,
        'supports'        => ['title'],
        'capability_type' => 'post',
        'capabilities'    => ['create_posts' => 'do_not_allow'],
        'map_meta_cap'    => true,
    ]);
}
add_action('init', 'ph_register_content_types');

/* Placeholder text for title fields. */
add_filter('enter_title_here', function (string $text, WP_Post $post) {
    return match ($post->post_type) {
        'team_member' => __('Full name', 'premiumhomes'),
        'testimonial' => __('Client name', 'premiumhomes'),
        'faq'         => __('Question', 'premiumhomes'),
        'project'     => __('Project name', 'premiumhomes'),
        default       => $text,
    };
}, 10, 2);

/* Default project statuses and types. */
add_action('init', function () {
    if (get_option('ph_terms_seeded')) {
        return;
    }
    foreach (['Ongoing', 'Upcoming', 'Ready', 'Completed'] as $name) {
        if (!term_exists($name, 'project_status')) {
            wp_insert_term($name, 'project_status');
        }
    }
    foreach (['Residential', 'Commercial'] as $name) {
        if (!term_exists($name, 'project_type')) {
            wp_insert_term($name, 'project_type');
        }
    }
    update_option('ph_terms_seeded', 1);
}, 20);
