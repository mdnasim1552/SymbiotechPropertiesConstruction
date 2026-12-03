<?php
/**
 * Customer accounts: Login, Register, Forgot password and My Account pages.
 *
 * Customers are WordPress users with the limited "Customer" role (no admin access).
 * Each page uses its own template; forms are handled here before the page renders.
 */

defined('ABSPATH') || exit;

const PH_AUTH_TEMPLATES = [
    'login'     => 'templates/account-login.php',
    'register'  => 'templates/account-register.php',
    'forgot'    => 'templates/account-forgot.php',
    'dashboard' => 'templates/account-dashboard.php',
];

/* ---------- Role ---------- */

add_action('init', function () {
    if (!get_role('ph_customer')) {
        add_role('ph_customer', __('Customer', 'premiumhomes'), ['read' => true]);
    }
});

/** URL of an account page in the current language (falls back to the WordPress login). */
function ph_account_url(string $view = 'login'): string
{
    static $cache = [];
    if (isset($cache[$view])) {
        return $cache[$view];
    }
    $tpl = PH_AUTH_TEMPLATES[$view] ?? '';
    $ids = $tpl ? get_posts(['post_type' => 'page', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_key' => '_wp_page_template', 'meta_value' => $tpl]) : [];
    return $cache[$view] = $ids ? get_permalink($ids[0]) : wp_login_url();
}

/** Which account view the current page is ('' when it is not an account page). */
function ph_auth_view(): string
{
    if (!is_page()) {
        return '';
    }
    $view = array_search(get_page_template_slug(get_queried_object_id()), PH_AUTH_TEMPLATES, true);
    return $view === false ? '' : $view;
}

function ph_client_ip(): string
{
    return isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
}

/** Simple per-IP limiter. Returns false when the limit is reached. */
function ph_rate_ok(string $bucket, int $max, int $seconds, bool $hit = true): bool
{
    $key = 'ph_rl_' . $bucket . '_' . md5(ph_client_ip());
    $n = (int) get_transient($key);
    if ($n >= $max) {
        return false;
    }
    if ($hit) {
        set_transient($key, $n + 1, $seconds);
    }
    return true;
}

/* ---------- Keep customers out of the admin ---------- */

add_action('admin_init', function () {
    if (wp_doing_ajax() || !is_user_logged_in() || ($GLOBALS['pagenow'] ?? '') === 'admin-post.php') {
        return;
    }
    if (!current_user_can('edit_posts')) {
        wp_safe_redirect(ph_account_url('dashboard'));
        exit;
    }
});
add_filter('show_admin_bar', fn($show) => current_user_can('edit_posts') ? $show : false);
add_filter('login_redirect', function ($to, $requested, $user) {
    return ($user instanceof WP_User && !$user->has_cap('edit_posts')) ? ph_account_url('dashboard') : $to;
}, 10, 3);

/* ---------- Page access + form handling ---------- */

$GLOBALS['ph_auth'] = ['errors' => [], 'notice' => '', 'values' => []];

add_action('template_redirect', function () {
    $view = ph_auth_view();
    if ($view === '') {
        return;
    }
    nocache_headers();

    if ($view === 'dashboard' && !is_user_logged_in()) {
        wp_safe_redirect(add_query_arg('redirect_to', rawurlencode(get_permalink()), ph_account_url('login')));
        exit;
    }
    if (in_array($view, ['login', 'register'], true) && is_user_logged_in()) {
        wp_safe_redirect(ph_account_url('dashboard'));
        exit;
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }
    $handler = 'ph_auth_' . $view;
    if (function_exists($handler)) {
        $GLOBALS['ph_auth'] = $handler();
    }
});

function ph_auth_result(array $errors = [], string $notice = '', array $values = []): array
{
    return ['errors' => $errors, 'notice' => $notice, 'values' => $values];
}

function ph_post(string $key): string
{
    return isset($_POST[$key]) ? (string) wp_unslash($_POST[$key]) : ''; // phpcs:ignore -- sanitised by callers
}

function ph_nonce_ok(string $action): bool
{
    return isset($_POST['_ph_auth']) && wp_verify_nonce(sanitize_key($_POST['_ph_auth']), $action);
}

/* Login */
function ph_auth_login(): array
{
    $email = sanitize_email(ph_post('email'));
    $values = ['email' => $email];
    if (!ph_nonce_ok('ph_auth_login')) {
        return ph_auth_result([__('Your session expired. Please reload the page and try again.', 'premiumhomes')], '', $values);
    }
    if (!ph_rate_ok('login', 5, 15 * MINUTE_IN_SECONDS, false)) {
        return ph_auth_result([__('Too many failed attempts. Please wait 15 minutes and try again.', 'premiumhomes')], '', $values);
    }
    $user = $email ? get_user_by('email', $email) : false;
    $result = wp_signon([
        'user_login'    => $user ? $user->user_login : $email,
        'user_password' => ph_post('password'),
        'remember'      => !empty($_POST['remember']),
    ], is_ssl());

    if (is_wp_error($result)) {
        ph_rate_ok('login', 5, 15 * MINUTE_IN_SECONDS);
        return ph_auth_result([__('Incorrect email or password.', 'premiumhomes')], '', $values);
    }
    delete_transient('ph_rl_login_' . md5(ph_client_ip()));
    $fallback = $result->has_cap('edit_posts') ? admin_url() : ph_account_url('dashboard');
    $to = isset($_GET['redirect_to']) ? wp_validate_redirect(esc_url_raw(wp_unslash($_GET['redirect_to'])), $fallback) : $fallback; // phpcs:ignore
    wp_safe_redirect($to);
    exit;
}

/* Register */
function ph_auth_register(): array
{
    $name  = sanitize_text_field(ph_post('full_name'));
    $email = sanitize_email(ph_post('email'));
    $phone = preg_replace('/[^0-9+\- ]/', '', ph_post('phone'));
    $pass  = ph_post('password');
    $values = compact('name', 'email', 'phone');

    if (!ph_nonce_ok('ph_auth_register')) {
        return ph_auth_result([__('Your session expired. Please reload the page and try again.', 'premiumhomes')], '', $values);
    }
    if (ph_post('ph_hp') !== '') { // honeypot (hidden field browsers don't autofill)
        return ph_auth_result([], '', $values);
    }
    $errors = [];
    if (mb_strlen($name) < 2) {
        $errors[] = __('Please enter your full name.', 'premiumhomes');
    }
    if (!is_email($email)) {
        $errors[] = __('Please enter a valid email address.', 'premiumhomes');
    } elseif (email_exists($email)) {
        $errors[] = __('An account with this email already exists. Please log in instead.', 'premiumhomes');
    }
    $digits = strlen(preg_replace('/\D/', '', $phone));
    if ($digits < 10 || $digits > 15) {
        $errors[] = __('Please enter a valid phone number.', 'premiumhomes');
    }
    if (strlen($pass) < 8) {
        $errors[] = __('Password must be at least 8 characters.', 'premiumhomes');
    }
    if ($errors) {
        return ph_auth_result($errors, '', $values);
    }
    if (!ph_rate_ok('register', 3, HOUR_IN_SECONDS)) {
        return ph_auth_result([__('Too many requests. Please call us or try again in a few minutes.', 'premiumhomes')], '', $values);
    }

    $user_id = wp_insert_user([
        'user_login'   => $email,
        'user_email'   => $email,
        'user_pass'    => $pass,
        'display_name' => $name,
        'first_name'   => $name,
        'role'         => 'ph_customer',
    ]);
    if (is_wp_error($user_id)) {
        return ph_auth_result([__('Something went wrong. Please call us instead.', 'premiumhomes')], '', $values);
    }
    update_user_meta($user_id, 'ph_phone', $phone);
    wp_new_user_notification($user_id, null, 'admin');

    wp_set_current_user($user_id);
    wp_set_auth_cookie($user_id, false, is_ssl());
    wp_safe_redirect(add_query_arg('welcome', '1', ph_account_url('dashboard')));
    exit;
}

/* Forgot password (request a link) and reset (choose a new password) */
function ph_auth_forgot(): array
{
    // Step 2: new password from the emailed link.
    if (isset($_GET['key'], $_GET['login'])) {
        if (!ph_nonce_ok('ph_auth_reset')) {
            return ph_auth_result([__('Your session expired. Please reload the page and try again.', 'premiumhomes')]);
        }
        $user = check_password_reset_key(sanitize_text_field(wp_unslash($_GET['key'])), sanitize_text_field(wp_unslash($_GET['login'])));
        if (is_wp_error($user)) {
            return ph_auth_result([__('This reset link is invalid or has expired. Please request a new one.', 'premiumhomes')]);
        }
        $pass = ph_post('password');
        if (strlen($pass) < 8) {
            return ph_auth_result([__('Password must be at least 8 characters.', 'premiumhomes')]);
        }
        if ($pass !== ph_post('password2')) {
            return ph_auth_result([__('The two passwords do not match.', 'premiumhomes')]);
        }
        reset_password($user, $pass);
        wp_safe_redirect(add_query_arg('reset', '1', ph_account_url('login')));
        exit;
    }

    // Step 1: email a reset link. Always show the same message (do not reveal which emails exist).
    $email = sanitize_email(ph_post('email'));
    if (!ph_nonce_ok('ph_auth_forgot')) {
        return ph_auth_result([__('Your session expired. Please reload the page and try again.', 'premiumhomes')], '', ['email' => $email]);
    }
    $notice = __('If an account exists for this email, we have sent a link to reset your password.', 'premiumhomes');
    if (!ph_rate_ok('forgot', 3, 15 * MINUTE_IN_SECONDS)) {
        return ph_auth_result([], $notice);
    }
    $user = is_email($email) ? get_user_by('email', $email) : false;
    if ($user && !$user->has_cap('edit_posts')) {
        $key = get_password_reset_key($user);
        if (!is_wp_error($key)) {
            $link = add_query_arg(['key' => $key, 'login' => rawurlencode($user->user_login)], ph_account_url('forgot'));
            $body = sprintf(
                /* translators: 1: name, 2: site name, 3: link */
                __("Hello %1\$s,\n\nWe received a request to reset the password for your %2\$s account.\n\nChoose a new password here:\n%3\$s\n\nIf you did not ask for this, you can ignore this email.", 'premiumhomes'),
                $user->display_name,
                get_bloginfo('name'),
                $link
            );
            wp_mail($user->user_email, sprintf(__('Reset your %s password', 'premiumhomes'), get_bloginfo('name')), $body);
        }
    }
    return ph_auth_result([], $notice);
}

/* My Account: update profile or password */
function ph_auth_dashboard(): array
{
    $user = wp_get_current_user();
    $action = sanitize_key(ph_post('ph_action'));

    if ($action === 'profile') {
        if (!ph_nonce_ok('ph_auth_profile')) {
            return ph_auth_result([__('Your session expired. Please reload the page and try again.', 'premiumhomes')]);
        }
        $name  = sanitize_text_field(ph_post('full_name'));
        $phone = preg_replace('/[^0-9+\- ]/', '', ph_post('phone'));
        $errors = [];
        if (mb_strlen($name) < 2) {
            $errors[] = __('Please enter your full name.', 'premiumhomes');
        }
        $digits = strlen(preg_replace('/\D/', '', $phone));
        if ($digits < 10 || $digits > 15) {
            $errors[] = __('Please enter a valid phone number.', 'premiumhomes');
        }
        if ($errors) {
            return ph_auth_result($errors);
        }
        wp_update_user(['ID' => $user->ID, 'display_name' => $name, 'first_name' => $name]);
        update_user_meta($user->ID, 'ph_phone', $phone);
        return ph_auth_result([], __('Your profile has been updated.', 'premiumhomes'));
    }

    if ($action === 'password') {
        if (!ph_nonce_ok('ph_auth_password')) {
            return ph_auth_result([__('Your session expired. Please reload the page and try again.', 'premiumhomes')]);
        }
        if (!wp_check_password(ph_post('current'), $user->user_pass, $user->ID)) {
            return ph_auth_result([__('Your current password is incorrect.', 'premiumhomes')]);
        }
        $pass = ph_post('password');
        if (strlen($pass) < 8) {
            return ph_auth_result([__('Password must be at least 8 characters.', 'premiumhomes')]);
        }
        wp_set_password($pass, $user->ID);
        wp_set_current_user($user->ID);
        wp_set_auth_cookie($user->ID, false, is_ssl());
        return ph_auth_result([], __('Your password has been changed.', 'premiumhomes'));
    }
    return ph_auth_result();
}

/* ---------- Wishlist saved to the account ---------- */

add_action('wp_ajax_ph_wishlist_sync', function () {
    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_key($_POST['nonce']), 'ph_public')) {
        wp_send_json_error([], 403);
    }
    $user_id = get_current_user_id();
    $incoming = array_filter(array_map('absint', explode(',', sanitize_text_field(wp_unslash($_POST['ids'] ?? '')))));
    $saved = array_map('absint', (array) get_user_meta($user_id, 'ph_wishlist', true));
    $list = !empty($_POST['replace']) ? $incoming : array_merge($incoming, $saved);
    $list = array_slice(array_values(array_unique(array_filter($list, fn($id) => get_post_type($id) === 'project'))), 0, 60);
    update_user_meta($user_id, 'ph_wishlist', $list);
    wp_send_json_success(['ids' => $list]);
});

/* ---------- Leads: link to the logged-in customer ---------- */

add_action('save_post_ph_lead', function (int $post_id, WP_Post $post, bool $update) {
    if (!$update && is_user_logged_in() && !current_user_can('edit_posts')) {
        update_post_meta($post_id, 'ph_user_id', get_current_user_id());
    }
}, 5, 3);

/** Enquiries sent by a customer (linked by account or by email). */
function ph_customer_leads(WP_User $user): array
{
    return get_posts([
        'post_type'      => 'ph_lead',
        'posts_per_page' => 50,
        'meta_query'     => [
            'relation' => 'OR',
            ['key' => 'ph_user_id', 'value' => $user->ID],
            ['key' => 'ph_email', 'value' => $user->user_email],
        ],
    ]);
}

/* Their address for the dashboard (/user/dashboard) leads to My Account. */
add_action('template_redirect', function () {
    if (!is_404()) {
        return;
    }
    $path = trim((string) parse_url(isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '', PHP_URL_PATH), '/');
    if (preg_match('#(^|/)user/dashboard$#', $path)) {
        wp_safe_redirect(ph_account_url('dashboard'), 301);
        exit;
    }
}, 1);

/* Account pages stay out of search engines. */
add_filter('wpseo_robots', fn($robots) => ph_auth_view() !== '' ? 'noindex, nofollow' : $robots, 20);
