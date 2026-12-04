<?php
/**
 * Show / hide single menu items.
 *
 * Every item in Appearance → Menus gets a "Hide this item from visitors" checkbox. A hidden item
 * stays in the menu, ready to be switched back on, but is not shown on the site (nor are its
 * sub-items). Items with the CSS class "menu-hidden" count as hidden too.
 */

defined('ABSPATH') || exit;

function ph_menu_item_hidden(int $item_id, ?array $classes = null): bool
{
    if (get_post_meta($item_id, '_ph_hidden', true)) {
        return true;
    }
    $classes ??= (array) get_post_meta($item_id, '_menu_item_classes', true);
    return in_array('menu-hidden', $classes, true);
}

/* Checkbox on each item in Appearance → Menus. */
add_action('wp_nav_menu_item_custom_fields', function ($item_id) {
    $item_id = (int) $item_id;
    ?>
    <p class="field-ph-hidden description description-wide">
        <label for="ph-hidden-<?php echo esc_attr($item_id); ?>">
            <input type="checkbox" id="ph-hidden-<?php echo esc_attr($item_id); ?>" name="ph_menu_hidden[<?php echo esc_attr($item_id); ?>]" value="1" <?php checked(ph_menu_item_hidden($item_id)); ?>>
            <?php esc_html_e('Hide this item from visitors', 'premiumhomes'); ?>
        </label>
    </p>
    <?php
});

/* Save it. Only from the Menus screen, whose form WordPress has already nonce-checked. */
add_action('wp_update_nav_menu_item', function ($menu_id, $item_id) {
    if (!did_action('load-nav-menus.php') || !current_user_can('edit_theme_options') || !isset($_POST['menu-item-db-id'])) { // phpcs:ignore WordPress.Security.NonceVerification
        return;
    }
    $item_id = (int) $item_id;
    $hidden  = !empty($_POST['ph_menu_hidden'][$item_id]); // phpcs:ignore WordPress.Security.NonceVerification
    if ($hidden) {
        update_post_meta($item_id, '_ph_hidden', 1);
        return;
    }
    delete_post_meta($item_id, '_ph_hidden');
    // Unticked: also drop an old "menu-hidden" CSS class so the item really shows.
    $classes = (array) get_post_meta($item_id, '_menu_item_classes', true);
    if (in_array('menu-hidden', $classes, true)) {
        $classes = array_values(array_diff($classes, ['menu-hidden']));
        update_post_meta($item_id, '_menu_item_classes', $classes ?: ['']);
    }
}, 10, 2);

/* Leave hidden items (and their sub-items) out of the menus on the site. */
add_filter('wp_nav_menu_objects', function ($items) {
    $hidden = [];
    foreach ($items as $key => $item) {
        if (ph_menu_item_hidden((int) $item->ID, (array) $item->classes) || in_array((int) $item->menu_item_parent, $hidden, true)) {
            $hidden[] = (int) $item->ID;
            unset($items[$key]);
        }
    }
    return $items;
});
