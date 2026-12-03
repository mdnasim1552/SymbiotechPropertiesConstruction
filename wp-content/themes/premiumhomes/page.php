<?php
/**
 * Default page.
 */
defined('ABSPATH') || exit;

get_header();

while (have_posts()) : the_post();
    get_template_part('template-parts/page-hero', null, ['subtitle' => has_excerpt() ? get_the_excerpt() : '']);
    ?>
    <section class="section section--tight">
        <div class="container container--narrow prose">
            <?php the_content(); ?>
        </div>
    </section>
<?php endwhile;

get_footer();
