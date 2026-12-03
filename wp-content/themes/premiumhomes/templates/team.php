<?php
/**
 * Template Name: Team
 */
defined('ABSPATH') || exit;

get_header();

while (have_posts()) : the_post();
    $team = new WP_Query(['post_type' => 'team_member', 'posts_per_page' => -1, 'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC'], 'no_found_rows' => true]);
    ?>
    <section class="section team-page">
        <div class="container">
            <div class="center-head center-head--team">
                <p class="center-head__eyebrow"><?php esc_html_e('Meet our team', 'premiumhomes'); ?></p>
                <h1><?php esc_html_e('Board of', 'premiumhomes'); ?> <span><?php esc_html_e('Leadership', 'premiumhomes'); ?></span></h1>
                <p><?php esc_html_e('Dedicated professionals committed to delivering excellence in every project we undertake.', 'premiumhomes'); ?></p>
                <span class="center-head__bar" aria-hidden="true"></span>
            </div>
            <?php if (get_the_content()) : ?><div class="prose prose--center"><?php the_content(); ?></div><?php endif; ?>
            <?php if ($team->have_posts()) : ?>
                <div class="leaders">
                    <?php while ($team->have_posts()) : $team->the_post();
                        $name = get_the_title(); ?>
                        <article class="leader">
                            <?php if (has_post_thumbnail()) : ?>
                                <?php the_post_thumbnail('large', ['alt' => esc_attr($name), 'loading' => 'lazy']); ?>
                            <?php else : ?>
                                <span class="member__initials" aria-hidden="true"><?php
                                    $parts = preg_split('/\s+/', trim($name));
                                    echo esc_html(mb_strtoupper(mb_substr($parts[0], 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '')));
                                ?></span>
                            <?php endif; ?>
                            <div class="leader__text">
                                <h2><?php echo esc_html($name); ?></h2>
                                <?php if (ph_meta('ph_designation')) : ?><p><?php echo esc_html(ph_meta('ph_designation')); ?></p><?php endif; ?>
                            </div>
                            <?php if (ph_meta('ph_linkedin')) : ?>
                                <a class="leader__link" href="<?php echo esc_url(ph_meta('ph_linkedin')); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr(sprintf(__('%s on LinkedIn', 'premiumhomes'), $name)); ?>"><?php echo ph_icon('linkedin'); ?></a>
                            <?php endif; ?>
                        </article>
                    <?php endwhile;
                    wp_reset_postdata(); ?>
                </div>
            <?php else : ?>
                <p class="empty-state"><?php esc_html_e('Add team members in the dashboard under Team.', 'premiumhomes'); ?></p>
            <?php endif; ?>
        </div>
    </section>
<?php endwhile;

get_footer();
