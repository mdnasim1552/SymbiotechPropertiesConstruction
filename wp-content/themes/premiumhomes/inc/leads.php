<?php
/**
 * Consultation / enquiry leads: form handler, admin screens, CSV export, wishlist cards.
 */

defined('ABSPATH') || exit;

function ph_lead_statuses(): array
{
    return [
        'new'       => __('New', 'premiumhomes'),
        'contacted' => __('Contacted', 'premiumhomes'),
        'visit'     => __('Site visit booked', 'premiumhomes'),
        'won'       => __('Booked / sold', 'premiumhomes'),
        'lost'      => __('Not interested', 'premiumhomes'),
    ];
}

/* ---------- Public form handler (AJAX + no-JS fallback) ---------- */

add_action('wp_ajax_ph_lead', 'ph_handle_lead');
add_action('wp_ajax_nopriv_ph_lead', 'ph_handle_lead');
add_action('admin_post_ph_lead', 'ph_handle_lead');
add_action('admin_post_nopriv_ph_lead', 'ph_handle_lead');

function ph_handle_lead(): void
{
    ph_ajax_locale();
    $is_ajax = wp_doing_ajax();
    $source  = isset($_POST['source']) ? esc_url_raw(wp_unslash($_POST['source'])) : '';
    $back    = wp_validate_redirect($source, home_url('/'));

    $respond = function (bool $ok, string $message, int $code = 200) use ($is_ajax, $back) {
        if ($is_ajax) {
            $ok ? wp_send_json_success(['message' => $message]) : wp_send_json_error(['message' => $message], $code);
        }
        if ($ok) {
            wp_safe_redirect(add_query_arg('enquiry', 'sent', $back) . '#enquiry');
            exit;
        }
        wp_die(esc_html($message), esc_html__('Enquiry not sent', 'premiumhomes'), ['response' => $code, 'back_link' => true]);
    };

    $thanks = __('Thank you! Our team will call you shortly.', 'premiumhomes');

    if (!isset($_POST['ph_nonce']) || !wp_verify_nonce(sanitize_key($_POST['ph_nonce']), 'ph_public')) {
        $respond(false, __('Your session expired. Please reload the page and try again.', 'premiumhomes'), 403);
    }

    // Honeypot: bots fill the hidden field. Pretend success, store nothing.
    if (!empty($_POST['ph_hp'])) {
        $respond(true, $thanks);
    }

    $name    = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
    $phone   = preg_replace('/[^0-9+]/', '', (string) wp_unslash($_POST['phone'] ?? ''));
    $email   = sanitize_email(wp_unslash($_POST['email'] ?? ''));
    $project = absint($_POST['project'] ?? 0);
    $message = sanitize_textarea_field(wp_unslash($_POST['message'] ?? ''));
    $subject = sanitize_text_field(wp_unslash($_POST['subject'] ?? ''));
    $is_contact = isset($_POST['form']) && $_POST['form'] === 'contact';

    if (mb_strlen($name) < 2) {
        $respond(false, __('Please enter your name.', 'premiumhomes'), 422);
    }
    $digits = strlen(preg_replace('/\D/', '', $phone));
    if ($digits < 10 || $digits > 15) {
        $respond(false, __('Please enter a valid phone number.', 'premiumhomes'), 422);
    }
    if ((!empty($_POST['email']) || $is_contact) && !is_email($email)) {
        $respond(false, __('Please enter a valid email address.', 'premiumhomes'), 422);
    }
    if ($is_contact && ($subject === '' || $message === '')) {
        $respond(false, __('Please fill in the subject and your message.', 'premiumhomes'), 422);
    }
    if ($project && get_post_type($project) !== 'project') {
        $project = 0;
    }
    // "Ask about this unit": "projectID:index" into that project's unit list (details come from the project, not the browser).
    $unit = [];
    if (preg_match('/^(\d+):(\d+)$/', sanitize_text_field(wp_unslash($_POST['unit'] ?? '')), $m) && $project && (int) $m[1] === $project) {
        $unit = ph_unit_mix($project)[(int) $m[2]] ?? [];
    }

    // Simple rate limit: 5 enquiries per IP per 10 minutes.
    $ip  = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
    $key = 'ph_lead_' . md5($ip);
    $count = (int) get_transient($key);
    if ($count >= 5) {
        $respond(false, __('Too many requests. Please call us or try again in a few minutes.', 'premiumhomes'), 429);
    }
    set_transient($key, $count + 1, 10 * MINUTE_IN_SECONDS);

    $lead_id = wp_insert_post([
        'post_type'   => 'ph_lead',
        'post_status' => 'publish',
        'post_title'  => sprintf('%s – %s', $name, $phone),
    ], true);

    if (is_wp_error($lead_id)) {
        $respond(false, __('Something went wrong. Please call us instead.', 'premiumhomes'), 500);
    }

    $meta = [
        'ph_name'    => $name,
        'ph_phone'   => $phone,
        'ph_email'   => $email,
        'ph_project' => $project ?: '',
        'ph_unit'    => $unit ? implode("\n", ph_unit_details($unit)) : '',
        'ph_subject' => $subject,
        'ph_message' => $message,
        'ph_source'  => $back,
        'ph_status'  => 'new',
    ];
    foreach ($meta as $k => $v) {
        if ($v !== '') {
            update_post_meta($lead_id, $k, $v);
        }
    }

    $to = ph_opt('ph_lead_email') ?: get_option('admin_email');
    $body = implode("\n", array_filter([
        __('New enquiry from the website', 'premiumhomes'),
        '',
        __('Name', 'premiumhomes') . ': ' . $name,
        __('Phone', 'premiumhomes') . ': ' . $phone,
        $email ? __('Email', 'premiumhomes') . ': ' . $email : '',
        $project ? __('Project', 'premiumhomes') . ': ' . get_the_title($project) : '',
        $unit ? "\n" . __('Unit enquired about', 'premiumhomes') . ":\n  " . implode("\n  ", ph_unit_details($unit)) . "\n" : '',
        $subject ? __('Subject', 'premiumhomes') . ': ' . $subject : '',
        $message ? __('Message', 'premiumhomes') . ":\n" . $message : '',
        '',
        __('Page', 'premiumhomes') . ': ' . $back,
        admin_url('post.php?post=' . $lead_id . '&action=edit'),
    ], fn($line) => $line !== null));
    $headers = $email ? ['Reply-To: ' . $name . ' <' . $email . '>'] : [];
    $mail_subject = sprintf(__('New enquiry: %s', 'premiumhomes'), $name);
    if ($unit) {
        $mail_subject .= ' – ' . get_the_title($project) . ', ' . $unit['name'];
    }
    wp_mail($to, $mail_subject, $body, $headers);

    $respond(true, $thanks);
}

/** One line per known detail of a unit from the project's unit list, e.g. "Size: 1,930 sqft". */
function ph_unit_details(array $u): array
{
    $size = str_replace(',', '', $u['size']);
    $rows = [
        __('Unit', 'premiumhomes')      => $u['name'],
        __('Size', 'premiumhomes')      => $u['size'] !== '' ? (is_numeric($size) ? number_format((float) $size) : $u['size']) . ' ' . __('sqft', 'premiumhomes') : '',
        __('Bedrooms', 'premiumhomes')  => $u['beds'],
        __('Bathrooms', 'premiumhomes') => $u['baths'],
        __('Balconies', 'premiumhomes') => $u['balcony'],
        __('Facing', 'premiumhomes')    => $u['facing'],
        __('Status', 'premiumhomes')    => $u['status'],
    ];
    $lines = [];
    foreach ($rows as $label => $value) {
        if ($value !== '') {
            $lines[] = $label . ': ' . $value;
        }
    }
    return $lines;
}

/* ---------- Newsletter signup (footer) ---------- */

add_action('wp_ajax_ph_subscribe', 'ph_handle_subscribe');
add_action('wp_ajax_nopriv_ph_subscribe', 'ph_handle_subscribe');
add_action('admin_post_ph_subscribe', 'ph_handle_subscribe');
add_action('admin_post_nopriv_ph_subscribe', 'ph_handle_subscribe');

function ph_handle_subscribe(): void
{
    ph_ajax_locale();
    $is_ajax = wp_doing_ajax();
    $done = function (bool $ok, string $msg, int $code = 200) use ($is_ajax) {
        if ($is_ajax) {
            $ok ? wp_send_json_success(['message' => $msg]) : wp_send_json_error(['message' => $msg], $code);
        }
        $ok ? wp_safe_redirect(wp_get_referer() ?: home_url('/')) : wp_die(esc_html($msg), '', ['response' => $code, 'back_link' => true]);
        exit;
    };
    $thanks = __('Thank you for subscribing!', 'premiumhomes');

    if (!isset($_POST['ph_nonce']) || !wp_verify_nonce(sanitize_key($_POST['ph_nonce']), 'ph_public')) {
        $done(false, __('Your session expired. Please reload the page and try again.', 'premiumhomes'), 403);
    }
    if (!empty($_POST['ph_hp'])) {
        $done(true, $thanks);
    }
    $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
    if (!is_email($email)) {
        $done(false, __('Please enter a valid email address.', 'premiumhomes'), 422);
    }
    $exists = get_posts(['post_type' => 'ph_lead', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_query' => [['key' => 'ph_type', 'value' => 'newsletter'], ['key' => 'ph_email', 'value' => $email]]]);
    if (!$exists) {
        $id = wp_insert_post(['post_type' => 'ph_lead', 'post_status' => 'publish', 'post_title' => sprintf('%s – %s', __('Newsletter', 'premiumhomes'), $email)]);
        if ($id && !is_wp_error($id)) {
            update_post_meta($id, 'ph_type', 'newsletter');
            update_post_meta($id, 'ph_email', $email);
            update_post_meta($id, 'ph_status', 'new');
            update_post_meta($id, 'ph_source', esc_url_raw(wp_get_referer() ?: home_url('/')));
        }
    }
    $done(true, $thanks);
}

/* ---------- Wishlist: render saved project cards ---------- */

add_action('wp_ajax_ph_wishlist', 'ph_wishlist_cards');
add_action('wp_ajax_nopriv_ph_wishlist', 'ph_wishlist_cards');

function ph_wishlist_cards(): void
{
    ph_ajax_locale();
    $ids = isset($_POST['ids']) ? array_slice(array_filter(array_map('absint', explode(',', sanitize_text_field(wp_unslash($_POST['ids']))))), 0, 60) : [];
    // Show each saved project in the visitor's current language.
    $ids = array_values(array_unique(array_map('ph_tr_id', $ids)));
    if (!$ids) {
        wp_send_json_success(['html' => '', 'count' => 0]);
    }
    $q = new WP_Query([
        'lang'           => '',
        'post_type'      => 'project',
        'post__in'       => $ids,
        'orderby'        => 'post__in',
        'posts_per_page' => count($ids),
        'no_found_rows'  => true,
    ]);
    ob_start();
    while ($q->have_posts()) {
        $q->the_post();
        get_template_part('template-parts/project-card');
    }
    wp_reset_postdata();
    wp_send_json_success(['html' => ob_get_clean(), 'count' => $q->post_count]);
}

/* ---------- Admin: list columns ---------- */

add_filter('manage_ph_lead_posts_columns', function () {
    return [
        'cb'         => '<input type="checkbox">',
        'title'      => __('Name / phone', 'premiumhomes'),
        'ph_project' => __('Project', 'premiumhomes'),
        'ph_email'   => __('Email', 'premiumhomes'),
        'ph_status'  => __('Status', 'premiumhomes'),
        'date'       => __('Received', 'premiumhomes'),
    ];
});

add_action('manage_ph_lead_posts_custom_column', function (string $col, int $id) {
    switch ($col) {
        case 'ph_project':
            if (get_post_meta($id, 'ph_type', true) === 'newsletter') {
                echo '<em>' . esc_html__('Newsletter subscriber', 'premiumhomes') . '</em>';
                break;
            }
            $pid = (int) get_post_meta($id, 'ph_project', true);
            echo $pid ? esc_html(get_the_title($pid)) : '—';
            break;
        case 'ph_email':
            $email = get_post_meta($id, 'ph_email', true);
            echo $email ? '<a href="mailto:' . esc_attr($email) . '">' . esc_html($email) . '</a>' : '—';
            break;
        case 'ph_status':
            $status = get_post_meta($id, 'ph_status', true) ?: 'new';
            $labels = ph_lead_statuses();
            printf('<span class="ph-status ph-status--%s">%s</span>', esc_attr($status), esc_html($labels[$status] ?? $status));
            break;
    }
}, 10, 2);

/* Filter the lead list by status. */
add_action('restrict_manage_posts', function (string $post_type) {
    if ($post_type !== 'ph_lead') {
        return;
    }
    $current = isset($_GET['ph_status']) ? sanitize_key($_GET['ph_status']) : ''; // phpcs:ignore
    echo '<select name="ph_status"><option value="">' . esc_html__('All statuses', 'premiumhomes') . '</option>';
    foreach (ph_lead_statuses() as $key => $label) {
        printf('<option value="%s"%s>%s</option>', esc_attr($key), selected($current, $key, false), esc_html($label));
    }
    echo '</select>';
});

add_action('pre_get_posts', function (WP_Query $q) {
    if (!is_admin() || !$q->is_main_query() || $q->get('post_type') !== 'ph_lead') {
        return;
    }
    $status = isset($_GET['ph_status']) ? sanitize_key($_GET['ph_status']) : ''; // phpcs:ignore
    if ($status === 'new') {
        $q->set('meta_query', [
            'relation' => 'OR',
            ['key' => 'ph_status', 'value' => 'new'],
            ['key' => 'ph_status', 'compare' => 'NOT EXISTS'],
        ]);
    } elseif ($status !== '' && isset(ph_lead_statuses()[$status])) {
        $q->set('meta_query', [['key' => 'ph_status', 'value' => $status]]);
    }
});

/* Export button above the list. */
add_filter('views_edit-ph_lead', function (array $views) {
    $url = wp_nonce_url(admin_url('admin-post.php?action=ph_export_leads'), 'ph_export_leads');
    $views['ph_export'] = '<a href="' . esc_url($url) . '" class="button" style="margin-left:6px">' . esc_html__('Export CSV', 'premiumhomes') . '</a>';
    return $views;
});

add_action('admin_post_ph_export_leads', function () {
    if (!current_user_can('edit_posts') || !check_admin_referer('ph_export_leads')) {
        wp_die(esc_html__('Not allowed.', 'premiumhomes'), '', ['response' => 403]);
    }
    $leads = get_posts(['post_type' => 'ph_lead', 'posts_per_page' => -1, 'post_status' => 'any']);
    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=leads-' . gmdate('Y-m-d') . '.csv');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Bangla correctly
    fputcsv($out, ['Date', 'Name', 'Phone', 'Email', 'Project', 'Status', 'Message', 'Page']);
    $labels = ph_lead_statuses();
    foreach ($leads as $lead) {
        $pid    = (int) get_post_meta($lead->ID, 'ph_project', true);
        $status = get_post_meta($lead->ID, 'ph_status', true) ?: 'new';
        $row = [
            get_the_date('Y-m-d H:i', $lead),
            get_post_meta($lead->ID, 'ph_name', true),
            get_post_meta($lead->ID, 'ph_phone', true),
            get_post_meta($lead->ID, 'ph_email', true),
            $pid ? get_the_title($pid) : '',
            $labels[$status] ?? $status,
            get_post_meta($lead->ID, 'ph_message', true),
            get_post_meta($lead->ID, 'ph_source', true),
        ];
        // Neutralise spreadsheet formulas.
        $row = array_map(fn($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'" . $v : $v, $row);
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
});

/* ---------- Admin: lead detail screen ---------- */

add_action('add_meta_boxes_ph_lead', function () {
    remove_meta_box('submitdiv', 'ph_lead', 'side');
    add_meta_box('ph_lead_details', __('Enquiry', 'premiumhomes'), 'ph_lead_details_box', 'ph_lead', 'normal', 'high');
    add_meta_box('ph_lead_status', __('Follow-up', 'premiumhomes'), 'ph_lead_status_box', 'ph_lead', 'side', 'high');
});

function ph_lead_details_box(WP_Post $post): void
{
    $pid   = (int) get_post_meta($post->ID, 'ph_project', true);
    $phone = get_post_meta($post->ID, 'ph_phone', true);
    $email = get_post_meta($post->ID, 'ph_email', true);
    $rows  = [
        __('Name', 'premiumhomes')     => esc_html(get_post_meta($post->ID, 'ph_name', true)),
        __('Phone', 'premiumhomes')    => $phone ? '<a href="' . esc_attr(ph_tel($phone)) . '">' . esc_html($phone) . '</a>' : '—',
        __('Email', 'premiumhomes')    => $email ? '<a href="mailto:' . esc_attr($email) . '">' . esc_html($email) . '</a>' : '—',
        __('Project', 'premiumhomes')  => $pid ? '<a href="' . esc_url(get_permalink($pid)) . '" target="_blank">' . esc_html(get_the_title($pid)) . '</a>' : '—',
        __('Unit', 'premiumhomes')     => nl2br(esc_html(get_post_meta($post->ID, 'ph_unit', true))) ?: '—',
        __('Subject', 'premiumhomes')  => esc_html(get_post_meta($post->ID, 'ph_subject', true)) ?: '—',
        __('Message', 'premiumhomes')  => nl2br(esc_html(get_post_meta($post->ID, 'ph_message', true))) ?: '—',
        __('Sent from', 'premiumhomes') => esc_html(get_post_meta($post->ID, 'ph_source', true)) ?: '—',
        __('Received', 'premiumhomes') => esc_html(get_the_date('d M Y, g:i a', $post)),
    ];
    echo '<table class="ph-lead-table">';
    foreach ($rows as $label => $html) {
        echo '<tr><th>' . esc_html($label) . '</th><td>' . $html . '</td></tr>'; // phpcs:ignore -- escaped above
    }
    echo '</table>';
}

function ph_lead_status_box(WP_Post $post): void
{
    wp_nonce_field('ph_lead_status', 'ph_lead_status_nonce');
    $current = get_post_meta($post->ID, 'ph_status', true) ?: 'new';
    echo '<p><label for="ph_status"><strong>' . esc_html__('Status', 'premiumhomes') . '</strong></label><br><select id="ph_status" name="ph_status" style="width:100%">';
    foreach (ph_lead_statuses() as $key => $label) {
        printf('<option value="%s"%s>%s</option>', esc_attr($key), selected($current, $key, false), esc_html($label));
    }
    echo '</select></p>';
    echo '<p><label for="ph_notes"><strong>' . esc_html__('Notes', 'premiumhomes') . '</strong></label><textarea id="ph_notes" name="ph_notes" rows="5" style="width:100%">' . esc_textarea(get_post_meta($post->ID, 'ph_notes', true)) . '</textarea></p>';
    echo '<input type="hidden" name="post_status" value="publish">';
    submit_button(__('Save', 'premiumhomes'), 'primary', 'save', false);
    if (current_user_can('delete_post', $post->ID)) {
        echo ' <a class="submitdelete" style="margin-left:10px;color:#b32d2e" href="' . esc_url(get_delete_post_link($post->ID)) . '">' . esc_html__('Move to Trash', 'premiumhomes') . '</a>';
    }
}

add_action('save_post_ph_lead', function (int $post_id) {
    if (!isset($_POST['ph_lead_status_nonce']) || !wp_verify_nonce(sanitize_key($_POST['ph_lead_status_nonce']), 'ph_lead_status')) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    $status = sanitize_key($_POST['ph_status'] ?? 'new');
    if (isset(ph_lead_statuses()[$status])) {
        update_post_meta($post_id, 'ph_status', $status);
    }
    update_post_meta($post_id, 'ph_notes', sanitize_textarea_field(wp_unslash($_POST['ph_notes'] ?? '')));
});

/* Badge with the number of new leads in the admin menu. */
add_action('admin_menu', function () {
    global $menu;
    $new = (int) (new WP_Query([
        'post_type'      => 'ph_lead',
        'posts_per_page' => 1,
        'fields'         => 'ids',
        'meta_query'     => [
            'relation' => 'OR',
            ['key' => 'ph_status', 'value' => 'new'],
            ['key' => 'ph_status', 'compare' => 'NOT EXISTS'],
        ],
    ]))->found_posts;
    if (!$new || !is_array($menu)) {
        return;
    }
    foreach ($menu as $i => $item) {
        if (($item[2] ?? '') === 'edit.php?post_type=ph_lead') {
            $menu[$i][0] .= ' <span class="awaiting-mod"><span class="pending-count">' . $new . '</span></span>';
            break;
        }
    }
}, 99);
