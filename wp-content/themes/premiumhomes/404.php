<?php
defined('ABSPATH') || exit;

get_header(); ?>
<section class="section">
    <div class="container empty-state empty-state--page">
        <p class="eyebrow">404</p>
        <h1><?php esc_html_e('This page could not be found', 'premiumhomes'); ?></h1>
        <p><?php esc_html_e('The page may have moved. Browse our projects or go back to the homepage.', 'premiumhomes'); ?></p>
        <div class="btn-row">
            <a class="btn btn--primary" href="<?php echo esc_url(get_post_type_archive_link('project')); ?>"><?php esc_html_e('View projects', 'premiumhomes'); ?></a>
            <a class="btn btn--outline" href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Homepage', 'premiumhomes'); ?></a>
        </div>
    </div>
</section>
<?php get_footer();
