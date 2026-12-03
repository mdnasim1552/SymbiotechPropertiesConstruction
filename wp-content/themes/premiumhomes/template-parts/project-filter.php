<?php
/**
 * Project search / filter form. Args: variant ('hero' | 'bar'), with_sort (bool).
 */
defined('ABSPATH') || exit;

$a = wp_parse_args($args ?? [], ['variant' => 'bar', 'with_sort' => false]);

// Current selections: query string first, then the term of a taxonomy page.
$current = [];
foreach (['location' => 'project_location', 'status' => 'project_status', 'type' => 'project_type'] as $param => $taxonomy) {
    $current[$param] = isset($_GET[$param]) ? sanitize_title(wp_unslash($_GET[$param])) : ''; // phpcs:ignore
    if ($current[$param] === '' && is_tax($taxonomy)) {
        $current[$param] = get_queried_object()->slug;
    }
}
$keyword = isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : ''; // phpcs:ignore
$sort    = isset($_GET['sort']) ? sanitize_key($_GET['sort']) : ''; // phpcs:ignore

$selects = [
    'location' => ['project_location', __('All locations', 'premiumhomes'), __('Location', 'premiumhomes')],
    'status'   => ['project_status', __('Any status', 'premiumhomes'), __('Status', 'premiumhomes')],
    'type'     => ['project_type', __('Any type', 'premiumhomes'), __('Type', 'premiumhomes')],
];
?>
<form class="filter filter--<?php echo esc_attr($a['variant']); ?>" method="get" action="<?php echo esc_url(get_post_type_archive_link('project')); ?>" role="search" <?php echo $a['with_sort'] ? 'data-autosubmit' : ''; ?>>
    <div class="filter__field filter__field--search">
        <label for="f-q-<?php echo esc_attr($a['variant']); ?>"><?php esc_html_e('Search', 'premiumhomes'); ?></label>
        <span class="filter__icon"><?php echo ph_icon('search'); ?></span>
        <input id="f-q-<?php echo esc_attr($a['variant']); ?>" type="search" name="q" value="<?php echo esc_attr($keyword); ?>" placeholder="<?php esc_attr_e('Project name or area…', 'premiumhomes'); ?>">
    </div>
    <?php foreach ($selects as $param => [$taxonomy, $any, $label]) :
        $terms = $taxonomy === 'project_status' ? ph_status_terms() : get_terms(['taxonomy' => $taxonomy, 'hide_empty' => true]);
        if (is_wp_error($terms) || !$terms) {
            continue;
        } ?>
        <div class="filter__field">
            <label for="f-<?php echo esc_attr($param . '-' . $a['variant']); ?>"><?php echo esc_html($label); ?></label>
            <select id="f-<?php echo esc_attr($param . '-' . $a['variant']); ?>" name="<?php echo esc_attr($param); ?>">
                <option value=""><?php echo esc_html($any); ?></option>
                <?php foreach ($terms as $term) : ?>
                    <option value="<?php echo esc_attr($term->slug); ?>" <?php selected($current[$param], $term->slug); ?>><?php echo esc_html($term->name); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endforeach; ?>
    <?php if ($a['with_sort']) : ?>
        <div class="filter__field">
            <label for="f-sort"><?php esc_html_e('Sort by', 'premiumhomes'); ?></label>
            <select id="f-sort" name="sort">
                <option value=""><?php esc_html_e('Featured', 'premiumhomes'); ?></option>
                <option value="price_asc" <?php selected($sort, 'price_asc'); ?>><?php esc_html_e('Price: low to high', 'premiumhomes'); ?></option>
                <option value="price_desc" <?php selected($sort, 'price_desc'); ?>><?php esc_html_e('Price: high to low', 'premiumhomes'); ?></option>
                <option value="name" <?php selected($sort, 'name'); ?>><?php esc_html_e('Name A–Z', 'premiumhomes'); ?></option>
            </select>
        </div>
    <?php endif; ?>
    <button type="submit" class="btn btn--primary filter__submit"><?php echo ph_icon('search'); ?> <span><?php esc_html_e('Find projects', 'premiumhomes'); ?></span></button>
</form>
