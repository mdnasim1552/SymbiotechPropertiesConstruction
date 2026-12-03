<?php
/**
 * Template Name: Construction progress
 */
defined('ABSPATH') || exit;

get_header();

while (have_posts()) : the_post();
    get_template_part('template-parts/page-hero', null, [
        'eyebrow'  => __('Transparency', 'premiumhomes'),
        'subtitle' => has_excerpt() ? get_the_excerpt() : __('Track how construction is going on each of our ongoing projects. Updated every month.', 'premiumhomes'),
    ]);
    $projects = new WP_Query([
        'post_type'      => 'project',
        'posts_per_page' => -1,
        'meta_key'       => 'ph_progress',
        'orderby'        => 'meta_value_num',
        'order'          => 'DESC',
        'no_found_rows'  => true,
    ]);
    ?>
    <section class="section section--tight">
        <div class="container">
            <?php if (get_the_content()) : ?><div class="prose prose--center"><?php the_content(); ?></div><?php endif; ?>
            <?php if ($projects->have_posts()) : ?>
                <ul class="progress-list">
                    <?php while ($projects->have_posts()) : $projects->the_post();
                        $p = (int) ph_meta('ph_progress');
                        $loc = ph_first_term('project_location'); ?>
                        <li class="progress-item">
                            <a class="progress-item__thumb" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php echo ph_thumb(get_the_ID(), 'thumbnail', ['alt' => '']); ?></a>
                            <div class="progress-item__body">
                                <div class="progress-item__head">
                                    <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                                    <strong><?php echo esc_html(ph_num($p)); ?>%</strong>
                                </div>
                                <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr($p); ?>" aria-label="<?php echo esc_attr(get_the_title()); ?>">
                                    <div class="progress__bar" style="width: <?php echo esc_attr($p); ?>%"></div>
                                </div>
                                <p class="progress-item__meta">
                                    <?php if ($loc) : ?><span><?php echo ph_icon('pin'); ?> <?php echo esc_html($loc->name); ?></span><?php endif; ?>
                                    <?php if (ph_meta('ph_handover')) : ?><span><?php echo ph_icon('calendar'); ?> <?php echo esc_html(sprintf(__('Handover: %s', 'premiumhomes'), ph_meta('ph_handover'))); ?></span><?php endif; ?>
                                </p>
                            </div>
                        </li>
                    <?php endwhile;
                    wp_reset_postdata(); ?>
                </ul>
            <?php else : ?>
                <p class="empty-state"><?php esc_html_e('Set "Construction progress (%)" on a project to show it here.', 'premiumhomes'); ?></p>
            <?php endif; ?>
        </div>
    </section>
<?php endwhile;

get_footer();
