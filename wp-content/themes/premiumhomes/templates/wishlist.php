<?php
/**
 * Template Name: Wishlist
 */
defined('ABSPATH') || exit;

get_header();

while (have_posts()) : the_post();
    get_template_part('template-parts/page-hero', null, [
        'eyebrow'  => __('Saved projects', 'premiumhomes'),
        'subtitle' => __('Projects you saved on this device. Compare them and ask us about any of them.', 'premiumhomes'),
    ]);
    ?>
    <section class="section section--tight">
        <div class="container">
            <div class="grid grid--3" data-wishlist-grid aria-live="polite"></div>
            <div class="empty-state" data-wishlist-empty hidden>
                <?php echo ph_icon('heart'); ?>
                <h2><?php esc_html_e('No saved projects yet', 'premiumhomes'); ?></h2>
                <p><?php esc_html_e('Tap the heart on any project to save it here.', 'premiumhomes'); ?></p>
                <a class="btn btn--primary" href="<?php echo esc_url(get_post_type_archive_link('project')); ?>"><?php esc_html_e('Browse projects', 'premiumhomes'); ?></a>
            </div>
        </div>
    </section>
<?php endwhile;

get_footer();
