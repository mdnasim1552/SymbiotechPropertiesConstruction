<?php
/**
 * Projects listing (also used for location / status / type pages).
 */
defined('ABSPATH') || exit;

get_header();

global $wp_query;
$archive_url = get_post_type_archive_link('project');
if (is_tax()) {
    $term  = get_queried_object();
    $title = $term->name . ' ' . __('projects', 'premiumhomes');
    $trail = [__('Projects', 'premiumhomes') => $archive_url, $term->name => ''];
} else {
    $title = __('Our projects', 'premiumhomes');
    $trail = [__('Projects', 'premiumhomes') => ''];
}

get_template_part('template-parts/page-hero', null, [
    'title'    => $title,
    'subtitle' => __('Residential and commercial projects across Dhaka — filter by location, status or type.', 'premiumhomes'),
    'trail'    => $trail,
]);
?>
<section class="section section--tight">
    <div class="container">
        <?php get_template_part('template-parts/project-filter', null, ['variant' => 'bar', 'with_sort' => true]); ?>

        <p class="results-count">
            <?php
            $total = (int) $wp_query->found_posts;
            /* translators: %d: number of projects */
            echo esc_html(ph_num(sprintf(_n('%d project found', '%d projects found', $total, 'premiumhomes'), $total)));
            if (!empty($_GET)) : // phpcs:ignore ?>
                · <a href="<?php echo esc_url(is_tax() ? get_term_link(get_queried_object()) : $archive_url); ?>"><?php esc_html_e('Clear filters', 'premiumhomes'); ?></a>
            <?php endif; ?>
        </p>

        <?php if (have_posts()) : ?>
            <div class="grid grid--3">
                <?php while (have_posts()) : the_post();
                    get_template_part('template-parts/project-card');
                endwhile; ?>
            </div>
            <?php the_posts_pagination(['mid_size' => 1, 'prev_text' => ph_icon('arrow-left'), 'next_text' => ph_icon('arrow-right')]); ?>
        <?php else : ?>
            <div class="empty-state">
                <?php echo ph_icon('search'); ?>
                <h2><?php esc_html_e('No projects match your search', 'premiumhomes'); ?></h2>
                <p><?php esc_html_e('Try another location or status — or ask us and we will tell you about upcoming projects first.', 'premiumhomes'); ?></p>
                <button type="button" class="btn btn--primary" data-open-modal="consult"><?php esc_html_e('Ask an advisor', 'premiumhomes'); ?></button>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php get_footer(); ?>
