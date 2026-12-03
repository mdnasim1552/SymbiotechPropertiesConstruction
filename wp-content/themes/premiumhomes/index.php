<?php
/**
 * Blog listing, search results and generic archives.
 */
defined('ABSPATH') || exit;

get_header();

if (is_search()) {
    $title = sprintf(__('Search results for “%s”', 'premiumhomes'), get_search_query());
} elseif (is_archive()) {
    $title = wp_strip_all_tags(get_the_archive_title());
} else {
    $blog  = get_option('page_for_posts');
    $title = $blog ? get_the_title($blog) : __('Blog', 'premiumhomes');
}

get_template_part('template-parts/page-hero', null, [
    'title'    => $title,
    'subtitle' => is_home() ? __('Guides, market insights and news for home buyers in Bangladesh.', 'premiumhomes') : '',
]);
?>
<section class="section section--tight">
    <div class="container">
        <?php if (have_posts()) : ?>
            <div class="grid grid--3">
                <?php while (have_posts()) : the_post();
                    get_template_part('template-parts/post-card');
                endwhile; ?>
            </div>
            <?php the_posts_pagination(['mid_size' => 1, 'prev_text' => ph_icon('arrow-left'), 'next_text' => ph_icon('arrow-right')]); ?>
        <?php else : ?>
            <div class="empty-state">
                <?php echo ph_icon('search'); ?>
                <h2><?php esc_html_e('Nothing found', 'premiumhomes'); ?></h2>
                <p><?php esc_html_e('Try a different search.', 'premiumhomes'); ?></p>
                <?php get_search_form(); ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php get_footer(); ?>
