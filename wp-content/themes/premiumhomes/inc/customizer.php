<?php
/**
 * Appearance → Customize → Premium Homes settings.
 * Texts marked translatable get a Bangla version under Languages → Translations.
 */

defined('ABSPATH') || exit;

add_action('customize_register', function (WP_Customize_Manager $wp) {
    $defaults = ph_defaults();

    $wp->add_panel('ph_panel', [
        'title'    => __('Premium Homes settings', 'premiumhomes'),
        'priority' => 30,
    ]);

    $sections = [
        'ph_contact' => [__('Contact details', 'premiumhomes'), [
            'ph_phone'      => [__('Hotline', 'premiumhomes'), 'text'],
            'ph_whatsapp'   => [__('WhatsApp number (with country code)', 'premiumhomes'), 'text'],
            'ph_email'      => [__('Email', 'premiumhomes'), 'email'],
            'ph_address'    => [__('Office address', 'premiumhomes'), 'textarea'],
            'ph_hours'      => [__('Office hours (optional)', 'premiumhomes'), 'text'],
            'ph_lead_email' => [__('Send new leads to (email)', 'premiumhomes'), 'email'],
        ]],
        'ph_portal' => [__('Member Portal (My Account)', 'premiumhomes'), [
            'ph_support_phone'  => [__('Support phone', 'premiumhomes'), 'text'],
            'ph_support_hours'  => [__('Support hours', 'premiumhomes'), 'text'],
            'ph_support_office' => [__('Head office (short)', 'premiumhomes'), 'text'],
        ]],
        'ph_social' => [__('Social links', 'premiumhomes'), [
            'ph_facebook'  => ['Facebook', 'url'],
            'ph_linkedin'  => ['LinkedIn', 'url'],
            'ph_youtube'   => ['YouTube', 'url'],
            'ph_instagram' => ['Instagram', 'url'],
        ]],
        'ph_header' => [__('Header buttons', 'premiumhomes'), [
            'ph_nature_label'    => [__('Green button label', 'premiumhomes'), 'text'],
            'ph_nature_url'      => [__('Green button link (leave empty to hide the button)', 'premiumhomes'), 'url'],
            'ph_predictor_label' => [__('Dark button label', 'premiumhomes'), 'text'],
            'ph_predictor_url'   => [__('Dark button link (leave empty to hide the button)', 'premiumhomes'), 'url'],
            'ph_login_label'     => [__('Login button label', 'premiumhomes'), 'text'],
            'ph_login_url'       => [__('Login button link (empty = WordPress login)', 'premiumhomes'), 'url'],
        ]],
        'ph_hero' => [__('Homepage slider', 'premiumhomes'), [
            'ph_slide_1' => [__('Slide 1', 'premiumhomes'), 'image'],
            'ph_slide_2' => [__('Slide 2', 'premiumhomes'), 'image'],
            'ph_slide_3' => [__('Slide 3', 'premiumhomes'), 'image'],
            'ph_slide_4' => [__('Slide 4', 'premiumhomes'), 'image'],
            'ph_slide_5' => [__('Slide 5', 'premiumhomes'), 'image'],
            'ph_slide_6' => [__('Slide 6', 'premiumhomes'), 'image'],
        ]],
        'ph_home' => [__('Homepage texts', 'premiumhomes'), [
            'ph_intro_title' => [__('Intro heading', 'premiumhomes'), 'text'],
            'ph_intro_text'  => [__('Intro text', 'premiumhomes'), 'textarea'],
            'ph_marquee_rows' => [__('Scrolling project rows below the intro (0 = hide)', 'premiumhomes'), 'number'],
            'ph_community_title' => [__('"Projects by Community" heading (empty = default)', 'premiumhomes'), 'text'],
            'ph_blog_title'      => [__('"Latest Blog Posts" heading (empty = default)', 'premiumhomes'), 'text'],
            'ph_blog_text'       => [__('"Latest Blog Posts" text (empty = default, - = no text)', 'premiumhomes'), 'textarea'],
            'ph_find_title'  => [__('"Find where you want to live" heading', 'premiumhomes'), 'text'],
            'ph_find_text'   => [__('"Find where you want to live" text', 'premiumhomes'), 'textarea'],
            'ph_stat1_num'   => [__('Stat 1 number', 'premiumhomes'), 'text'],
            'ph_stat1_label' => [__('Stat 1 label', 'premiumhomes'), 'text'],
            'ph_stat2_num'   => [__('Stat 2 number', 'premiumhomes'), 'text'],
            'ph_stat2_label' => [__('Stat 2 label', 'premiumhomes'), 'text'],
            'ph_stat3_num'   => [__('Stat 3 number', 'premiumhomes'), 'text'],
            'ph_stat3_label' => [__('Stat 3 label', 'premiumhomes'), 'text'],
            'ph_stat4_num'   => [__('Stat 4 number', 'premiumhomes'), 'text'],
            'ph_stat4_label' => [__('Stat 4 label', 'premiumhomes'), 'text'],
            'ph_cta_title'   => [__('Call-to-action heading', 'premiumhomes'), 'text'],
            'ph_cta_text'    => [__('Call-to-action text', 'premiumhomes'), 'textarea'],
            'ph_cta_button'  => [__('Call-to-action button', 'premiumhomes'), 'text'],
        ]],
        'ph_progress' => [__('Homepage progress cards', 'premiumhomes'), [
            'ph_progress_title'  => [__('Section heading', 'premiumhomes'), 'text'],
            'ph_progress_text'   => [__('Section text', 'premiumhomes'), 'text'],
            'ph_progress1_title' => [__('Card 1 title', 'premiumhomes'), 'text'],
            'ph_progress1_sub'   => [__('Card 1 subtitle', 'premiumhomes'), 'text'],
            'ph_progress1_url'   => [__('Card 1 link', 'premiumhomes'), 'text'],
            'ph_progress1_img'   => [__('Card 1 image', 'premiumhomes'), 'image'],
            'ph_progress2_title' => [__('Card 2 title', 'premiumhomes'), 'text'],
            'ph_progress2_sub'   => [__('Card 2 subtitle', 'premiumhomes'), 'text'],
            'ph_progress2_url'   => [__('Card 2 link', 'premiumhomes'), 'text'],
            'ph_progress2_img'   => [__('Card 2 image', 'premiumhomes'), 'image'],
            'ph_progress3_title' => [__('Card 3 title', 'premiumhomes'), 'text'],
            'ph_progress3_sub'   => [__('Card 3 subtitle', 'premiumhomes'), 'text'],
            'ph_progress3_url'   => [__('Card 3 link', 'premiumhomes'), 'text'],
            'ph_progress3_img'   => [__('Card 3 image', 'premiumhomes'), 'image'],
        ]],
        'ph_footer' => [__('Footer', 'premiumhomes'), [
            'ph_logo_light'      => [__('Footer logo (white)', 'premiumhomes'), 'image'],
            'ph_footer_text'     => [__('Footer text', 'premiumhomes'), 'textarea'],
            'ph_quickmenu_title' => [__('Quick Menu heading', 'premiumhomes'), 'text'],
            'ph_phone_label'     => [__('Phone label in Contact Us (e.g. Mobile:)', 'premiumhomes'), 'text'],
            'ph_newsletter_title' => [__('Newsletter heading', 'premiumhomes'), 'text'],
            'ph_feedback_qr'     => [__('Feedback QR code image', 'premiumhomes'), 'image'],
            'ph_feedback_url'    => [__('"Give Feedback" link (empty = contact page)', 'premiumhomes'), 'url'],
            'ph_newsletter_text' => [__('Newsletter text', 'premiumhomes'), 'text'],
            'ph_newsletter_placeholder' => [__('Newsletter email box placeholder', 'premiumhomes'), 'text'],
            'ph_newsletter_button' => [__('Newsletter button text', 'premiumhomes'), 'text'],
            'ph_copyright'       => [__('Copyright text, shown after "© year" (empty = Site Title. All rights reserved.)', 'premiumhomes'), 'text'],
            'ph_app_title'       => [__('App block heading', 'premiumhomes'), 'text'],
            'ph_app_text'        => [__('App block text', 'premiumhomes'), 'text'],
            'ph_app_cta'         => [__('App block small text', 'premiumhomes'), 'text'],
            'ph_play_store'      => [__('Google Play link', 'premiumhomes'), 'url'],
            'ph_app_store'       => [__('App Store link', 'premiumhomes'), 'url'],
        ]],
    ];

    foreach ($sections as $section => [$title, $fields]) {
        $wp->add_section($section, ['title' => $title, 'panel' => 'ph_panel']);
        foreach ($fields as $key => [$label, $type]) {
            $sanitize = match ($type) {
                'url'      => 'esc_url_raw',
                'email'    => 'sanitize_email',
                'textarea' => 'sanitize_textarea_field',
                'image'    => 'absint',
                'number'   => fn($v) => min(10, absint($v)),
                default    => 'sanitize_text_field',
            };
            $wp->add_setting($key, [
                'default'           => $type === 'image' ? 0 : ($defaults[$key] ?? ''),
                'sanitize_callback' => $sanitize,
            ]);
            if ($type === 'image') {
                $wp->add_control(new WP_Customize_Media_Control($wp, $key, ['label' => $label, 'section' => $section, 'mime_type' => 'image']));
            } else {
                $wp->add_control($key, ['label' => $label, 'section' => $section, 'type' => $type]
                    + ($type === 'number' ? ['input_attrs' => ['min' => 0, 'max' => 10, 'step' => 1]] : []));
            }
        }
    }

    // Site colours: the default palette (visitors can still pick another in the header)
    $wp->add_section('ph_colors', ['title' => __('Theme colours', 'premiumhomes'), 'panel' => 'ph_panel', 'priority' => 1]);
    $wp->add_setting('ph_palette', [
        'default'           => 'symbiotech',
        'sanitize_callback' => fn($v) => isset(ph_palettes()[$v]) ? $v : 'symbiotech',
    ]);
    $wp->add_control('ph_palette', [
        'label'       => __('Default colour palette', 'premiumhomes'),
        'description' => __('Visitors can choose another palette with the colour button in the header; their choice is remembered on their device.', 'premiumhomes'),
        'section'     => 'ph_colors',
        'type'        => 'radio',
        'choices'     => array_map(fn($p) => $p[0], ph_palettes()),
    ]);
    $wp->add_setting('ph_palette_picker', [
        'default'           => true,
        'sanitize_callback' => fn($v) => (bool) $v,
    ]);
    $wp->add_control('ph_palette_picker', [
        'label'       => __('Show the colour button in the header', 'premiumhomes'),
        'description' => __('When hidden, every visitor sees the default colour palette above.', 'premiumhomes'),
        'section'     => 'ph_colors',
        'type'        => 'checkbox',
    ]);
});
