<?php
/**
 * Template Name: Reviews
 *
 * Client video reviews (Dashboard → Reviews), laid out like dpremiumhomes.com/reviews.
 */
defined('ABSPATH') || exit;

get_header();

while (have_posts()) : the_post();
    $reviews = get_posts(['post_type' => 'testimonial', 'posts_per_page' => -1, 'orderby' => ['menu_order' => 'ASC', 'date' => 'DESC']]);
    ?>
    <section class="reviews-page">
        <div class="container">
            <div class="reviews-page__head">
                <h1><?php esc_html_e('Client', 'premiumhomes'); ?> <span><?php esc_html_e('Reviews', 'premiumhomes'); ?></span></h1>
                <p><?php echo esc_html(has_excerpt() ? get_the_excerpt() : __('Hear what our valued clients have to say about their experience with The Premium Homes', 'premiumhomes')); ?></p>
            </div>

            <?php if ($reviews) : ?>
                <div class="rv-grid">
                    <?php foreach ($reviews as $r) :
                        $vid    = ph_review_video($r->ID);
                        $rating = max(1, min(5, (int) (get_post_meta($r->ID, 'ph_rating', true) ?: 5)));
                        $name   = trim($r->post_title) ?: '-';
                        $role   = (string) get_post_meta($r->ID, 'ph_designation', true);
                        $date   = trim((string) get_post_meta($r->ID, 'ph_review_date', true));
                        if ($date !== '' && ($ts = strtotime('1 ' . $date))) {
                            $date = ph_num(wp_date('F Y', $ts)); // month names follow the page language
                        } ?>
                        <article class="rv-card">
                            <?php if ($vid) : ?>
                                <div class="rv-card__video video" data-yt="<?php echo esc_attr($vid); ?>">
                                    <img src="<?php echo esc_url('https://img.youtube.com/vi/' . $vid . '/hqdefault.jpg'); ?>" alt="" loading="lazy">
                                    <button type="button" class="video__play" aria-label="<?php echo esc_attr(sprintf(__('Play review by %s', 'premiumhomes'), $name)); ?>"><?php echo ph_icon('play'); ?></button>
                                </div>
                            <?php endif; ?>
                            <div class="rv-card__body">
                                <div class="rv-card__stars" aria-label="<?php echo esc_attr(ph_num(sprintf(__('%d out of 5 stars', 'premiumhomes'), $rating))); ?>">
                                    <?php for ($i = 1; $i <= 5; $i++) : ?><span class="<?php echo $i <= $rating ? 'is-on' : ''; ?>"><?php echo ph_icon('star'); ?></span><?php endfor; ?>
                                </div>
                                <blockquote class="rv-card__quote">“<?php echo esc_html(wp_strip_all_tags($r->post_content)); ?>”</blockquote>
                                <footer class="rv-card__author">
                                    <span class="rv-card__avatar" aria-hidden="true"><?php echo ph_icon('user'); ?></span>
                                    <span>
                                        <strong><?php echo esc_html($name); ?></strong>
                                        <?php if ($role) : ?><em><?php echo esc_html($role); ?></em><?php endif; ?>
                                        <?php if ($date) : ?><small><?php echo esc_html($date); ?></small><?php endif; ?>
                                    </span>
                                </footer>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else : ?>
                <p class="reviews-page__empty"><?php esc_html_e('Add reviews in the dashboard under Reviews.', 'premiumhomes'); ?></p>
            <?php endif; ?>

            <?php if (get_the_content()) : ?><div class="prose reviews-page__extra"><?php the_content(); ?></div><?php endif; ?>
        </div>
    </section>
<?php endwhile;

get_footer();
