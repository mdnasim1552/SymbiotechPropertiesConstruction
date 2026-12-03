<?php
/**
 * Template Name: Policy
 *
 * One policy document. The page excerpt is shown under the title.
 */
defined('ABSPATH') || exit;

get_header();

while (have_posts()) : the_post();
    $parent = wp_get_post_parent_id(get_the_ID());
    ?>
    <section class="policy-hero">
        <div class="container">
            <span class="policy-hero__icon"><?php echo ph_icon('tag'); ?></span>
            <h1><?php the_title(); ?></h1>
            <?php if (has_excerpt()) : ?><p><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>
        </div>
    </section>
    <section class="section section--tight">
        <div class="container container--narrow">
            <?php if ($parent) : ?>
                <p class="policy-back"><a href="<?php echo esc_url(get_permalink($parent)); ?>"><?php echo ph_icon('arrow-left'); ?> <?php echo esc_html(get_the_title($parent)); ?></a></p>
            <?php endif; ?>
            <div class="prose policy-body"><?php the_content(); ?></div>
        </div>
    </section>
<?php endwhile;

get_footer();
