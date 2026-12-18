<?php
/**
 * Homepage.
 */
defined('ABSPATH') || exit;

get_header();

$all_projects = get_posts([
    'post_type'      => 'project',
    'posts_per_page' => -1,
    'orderby'        => ['menu_order' => 'ASC', 'date' => 'DESC'],
]);
$with_image = array_values(array_filter($all_projects, fn($p) => has_post_thumbnail($p)));
$slides = ph_hero_slides();
?>

<?php /* 1. Hero slider */ ?>
<section class="hs" data-slider data-transition="slide" data-autoplay="2800" aria-roledescription="carousel" aria-label="<?php esc_attr_e('Featured projects', 'premiumhomes'); ?>">
    <div class="hs__slides">
        <?php if ($slides) :
            foreach ($slides as $i => $aid) : ?>
                <div class="hs__slide<?php echo $i === 0 ? ' is-active' : ''; ?>" data-slide role="group" aria-roledescription="slide" aria-label="<?php echo esc_attr(($i + 1) . ' / ' . count($slides)); ?>">
                    <?php echo wp_get_attachment_image($aid, 'full', false, ['alt' => esc_attr(get_bloginfo('name')), 'loading' => $i ? 'lazy' : 'eager', 'fetchpriority' => $i ? 'auto' : 'high', 'sizes' => '100vw']); ?>
                </div>
            <?php endforeach;
        elseif ($with_image) :
            foreach (array_slice($with_image, 0, 5) as $i => $p) : ?>
                <div class="hs__slide<?php echo $i === 0 ? ' is-active' : ''; ?>" data-slide>
                    <?php echo get_the_post_thumbnail($p, 'full', ['alt' => esc_attr(get_the_title($p)), 'loading' => $i ? 'lazy' : 'eager']); ?>
                </div>
            <?php endforeach;
        endif; ?>
    </div>
    <?php if (count($slides) > 1 || (!$slides && count($with_image) > 1)) : ?>
        <div class="hs__dots" data-slider-dots></div>
    <?php endif; ?>
</section>

<?php /* 2. Intro + scrolling project strips */ ?>
<section class="intro-band">
    <div class="container intro-band__text">
        <h2><?php echo esc_html(ph_opt('ph_intro_title')); ?></h2>
        <p><?php echo esc_html(ph_opt('ph_intro_text')); ?></p>
    </div>
    <?php
    // Split the projects evenly over the number of rows set in Customize → Homepage texts
    $row_count = min(max(0, (int) ph_opt('ph_marquee_rows')), count($with_image));
    $rows = [];
    for ($r = 0, $start = 0; $r < $row_count; $r++) {
        $size = intdiv(count($with_image), $row_count) + ($r < count($with_image) % $row_count ? 1 : 0);
        $rows[] = array_slice($with_image, $start, $size);
        $start += $size;
    }
    foreach ($rows as $r => $row) :
        // Repeat a short row so the strip always fills the screen while it scrolls
        for ($base = $row; count($row) < 8;) {
            $row = array_merge($row, $base);
        } ?>
        <div class="marquee<?php echo $r % 2 ? ' marquee--reverse' : ''; ?>" aria-hidden="<?php echo $r ? 'true' : 'false'; ?>">
            <div class="marquee__track">
                <?php for ($copy = 0; $copy < 2; $copy++) :
                    foreach ($row as $p) : ?>
                        <a class="mcard" href="<?php echo esc_url(get_permalink($p)); ?>" <?php echo ($copy || $r) ? 'tabindex="-1"' : ''; ?>>
                            <?php echo get_the_post_thumbnail($p, 'ph-card', ['alt' => '', 'loading' => 'lazy']); ?>
                            <span><?php echo esc_html(get_the_title($p)); ?></span>
                        </a>
                    <?php endforeach;
                endfor; ?>
            </div>
        </div>
    <?php endforeach; ?>
</section>

<?php /* 3. Projects by community */
$communities = get_terms(['taxonomy' => 'project_location', 'hide_empty' => true]);
?>
<section class="section hsec">
    <div class="container">
        <div class="hsec__head">
            <div>
                <h2 class="hsec__title"><?php echo esc_html(ph_opt('ph_community_title') ?: __('Projects by Community', 'premiumhomes')); ?></h2>
            </div>
        </div>
        <?php if (!is_wp_error($communities) && $communities) : ?>
            <div class="ctabs" data-community-tabs="community">
                <button type="button" class="ctabs__btn is-active" data-community=""><?php esc_html_e('All', 'premiumhomes'); ?></button>
                <?php foreach ($communities as $c) : ?>
                    <button type="button" class="ctabs__btn" data-community="<?php echo esc_attr($c->slug); ?>"><?php echo esc_html($c->name); ?></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="hsec__nav">
            <button type="button" class="sq-btn" data-carousel-prev="community" aria-label="<?php esc_attr_e('Previous', 'premiumhomes'); ?>"><?php echo ph_icon('arrow-left'); ?></button>
            <button type="button" class="sq-btn" data-carousel-next="community" aria-label="<?php esc_attr_e('Next', 'premiumhomes'); ?>"><?php echo ph_icon('arrow-right'); ?></button>
        </div>
        <div class="carousel carousel--4" data-carousel="community">
            <?php foreach ($all_projects as $p) :
                $loc  = ph_first_term('project_location', $p->ID);
                $sale = ph_meta('ph_sale_status', $p->ID) ?: (($s = ph_first_term('project_status', $p->ID)) ? $s->name : '');
                $sold = (bool) preg_match('/sold|বিক্রি/i', $sale);
                $label = ph_meta('ph_type_label', $p->ID) ?: '-'; ?>
                <div class="carousel__item" data-community-item="<?php echo esc_attr($loc ? $loc->slug : ''); ?>">
                    <a class="pcard" href="<?php echo esc_url(get_permalink($p)); ?>">
                        <span class="pcard__media">
                            <?php echo ph_thumb($p->ID, 'ph-card', ['alt' => '']); ?>
                            <?php if ($sale) : ?><span class="pcard__badge<?php echo $sold ? ' is-sold' : ''; ?>"><?php echo esc_html($sale); ?></span><?php endif; ?>
                        </span>
                        <span class="pcard__body">
                            <strong class="pcard__title"><?php echo esc_html(get_the_title($p)); ?></strong>
                            <span class="pcard__type"><?php echo esc_html($label); ?></span>
                        </span>
                        <span class="pcard__foot">
                            <span><?php echo esc_html($loc ? $loc->name : ''); ?></span>
                            <?php echo ph_icon('arrow-right'); ?>
                        </span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php /* 4. Find where you want to live */
if (ph_home_section_on('find')) : ?>
<section class="find-where">
    <div class="container">
        <h2><?php echo esc_html(ph_opt('ph_find_title')); ?></h2>
        <p><?php echo esc_html(ph_opt('ph_find_text')); ?></p>
    </div>
</section>
<?php endif; ?>

<?php /* 5. Featured properties */
if (ph_home_section_on('featured')) :
$featured = array_values(array_filter($with_image, function ($p) {
    $s = ph_first_term('project_status', $p->ID);
    return !$s || ph_term_key($s) !== 'sold-out';
}));
?>
<section class="section section--tight hsec">
    <div class="container">
        <div class="hsec__head">
            <div>
                <h2 class="hsec__title"><?php esc_html_e('Featured Properties', 'premiumhomes'); ?></h2>
                <p class="hsec__sub"><?php esc_html_e('Find the place you want to live in', 'premiumhomes'); ?></p>
            </div>
            <div class="hsec__actions">
                <a class="btn-outline-sq" href="<?php echo esc_url(get_post_type_archive_link('project')); ?>"><?php esc_html_e('See all', 'premiumhomes'); ?></a>
                <div class="hsec__nav hsec__nav--inline">
                    <button type="button" class="sq-btn" data-carousel-prev="featured" aria-label="<?php esc_attr_e('Previous', 'premiumhomes'); ?>"><?php echo ph_icon('arrow-left'); ?></button>
                    <button type="button" class="sq-btn" data-carousel-next="featured" aria-label="<?php esc_attr_e('Next', 'premiumhomes'); ?>"><?php echo ph_icon('arrow-right'); ?></button>
                </div>
            </div>
        </div>
        <div class="carousel carousel--4" data-carousel="featured">
            <?php foreach ($featured as $p) :
                $desc = wp_trim_words(wp_strip_all_tags($p->post_excerpt ?: $p->post_content), 40, '…'); ?>
                <div class="carousel__item">
                    <a class="fcard" href="<?php echo esc_url(get_permalink($p)); ?>">
                        <?php echo get_the_post_thumbnail($p, 'large', ['alt' => '', 'loading' => 'lazy']); ?>
                        <span class="fcard__overlay">
                            <strong><?php echo esc_html(get_the_title($p)); ?></strong>
                            <?php if ($desc) : ?><span class="fcard__desc"><?php echo esc_html($desc); ?></span><?php endif; ?>
                            <span class="fcard__more"><?php esc_html_e('Learn more', 'premiumhomes'); ?></span>
                        </span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php /* 6. Client reviews (videos) + stats */
$reviews = !ph_section_on('reviews') || !ph_home_section_on('reviews') ? [] : get_posts(['post_type' => 'testimonial', 'posts_per_page' => 12, 'orderby' => ['menu_order' => 'ASC', 'date' => 'DESC']]);
$show_stats = ph_home_section_on('stats');
if ($reviews || $show_stats) : ?>
<section class="section section--tight hsec hsec--soft">
    <div class="container">
        <?php if ($reviews) : ?>
            <div class="hsec__head">
                <div>
                    <h2 class="hsec__title"><?php esc_html_e('Client Reviews', 'premiumhomes'); ?></h2>
                    <p class="hsec__sub"><?php esc_html_e('Hear from our satisfied clients about their experiences with us. Your trust is our greatest achievement.', 'premiumhomes'); ?></p>
                </div>
                <div class="hsec__actions">
                    <a class="btn-outline-sq" href="<?php echo esc_url(ph_page_url('reviews')); ?>"><?php esc_html_e('View all', 'premiumhomes'); ?></a>
                    <div class="hsec__nav hsec__nav--inline">
                        <button type="button" class="sq-btn" data-carousel-prev="reviews" aria-label="<?php esc_attr_e('Previous', 'premiumhomes'); ?>"><?php echo ph_icon('arrow-left'); ?></button>
                        <button type="button" class="sq-btn" data-carousel-next="reviews" aria-label="<?php esc_attr_e('Next', 'premiumhomes'); ?>"><?php echo ph_icon('arrow-right'); ?></button>
                    </div>
                </div>
            </div>
            <div class="carousel carousel--4" data-carousel="reviews">
                <?php foreach ($reviews as $r) :
                    $vid = ph_review_video($r->ID);
                    $quote = wp_strip_all_tags($r->post_content);
                    $name = trim($r->post_title); ?>
                    <div class="carousel__item">
                        <figure class="vcard">
                            <?php if ($vid) : ?>
                                <button type="button" class="vcard__media" data-video="<?php echo esc_attr($vid); ?>" aria-label="<?php echo esc_attr(sprintf(__('Play review by %s', 'premiumhomes'), $name)); ?>">
                                    <img src="<?php echo esc_url('https://img.youtube.com/vi/' . $vid . '/hqdefault.jpg'); ?>" alt="" loading="lazy">
                                    <span class="vcard__play"><?php echo ph_icon('play'); ?></span>
                                </button>
                            <?php else : ?>
                                <span class="vcard__media"><?php echo ph_thumb($r->ID, 'ph-card'); ?></span>
                            <?php endif; ?>
                            <figcaption class="vcard__text">
                                <strong class="vcard__quote"><?php echo esc_html($quote); ?></strong>
                                <span class="vcard__name"><?php echo esc_html($name); ?></span>
                                <span class="vcard__role"><?php echo esc_html(ph_meta('ph_designation', $r->ID)); ?></span>
                            </figcaption>
                        </figure>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($show_stats) : ?>
        <ul class="hstats">
            <?php
            $stat_icons = ['users', 'star', 'check', 'building'];
            for ($i = 1; $i <= 4; $i++) :
                $num = ph_opt("ph_stat{$i}_num");
                if ($num === '') {
                    continue;
                }
                preg_match('/^([^+%\/]*)(.*)$/u', $num, $m); ?>
                <li class="hstats__item hstats__item--<?php echo (int) $i; ?>">
                    <span class="hstats__icon"><?php echo ph_icon($stat_icons[$i - 1]); ?></span>
                    <strong class="hstats__num"><?php echo esc_html($m[1] ?? $num); ?><span><?php echo esc_html($m[2] ?? ''); ?></span></strong>
                    <span class="hstats__label"><?php echo esc_html(ph_opt("ph_stat{$i}_label")); ?></span>
                </li>
            <?php endfor; ?>
        </ul>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php /* 7. Progress of our projects */
if (ph_home_section_on('progress')) : ?>
<section class="section section--tight hsec">
    <div class="container">
        <div class="find-where find-where--inline">
            <h2><?php echo esc_html(ph_opt('ph_progress_title')); ?></h2>
            <p><?php echo esc_html(ph_opt('ph_progress_text')); ?></p>
        </div>
        <div class="progress-cards">
            <?php for ($i = 1; $i <= 3; $i++) :
                $title = ph_opt("ph_progress{$i}_title");
                if ($title === '') {
                    continue;
                }
                $url = ph_opt_url("ph_progress{$i}_url");
                $img = ph_opt_image("ph_progress{$i}_img");
                $tag = $url ? 'a' : 'div';
                $ext = $url && !str_starts_with($url, home_url()); ?>
                <<?php echo $tag; ?> class="prog-card"<?php if ($url) : ?> href="<?php echo esc_url($url); ?>"<?php echo $ext ? ' target="_blank" rel="noopener"' : ''; ?><?php endif; ?>>
                    <?php echo $img ? wp_get_attachment_image($img, 'large', false, ['alt' => '', 'loading' => 'lazy']) : ''; ?>
                    <span class="prog-card__text">
                        <strong><?php echo esc_html($title); ?></strong>
                        <span><?php echo esc_html(ph_opt("ph_progress{$i}_sub")); ?></span>
                    </span>
                </<?php echo $tag; ?>>
            <?php endfor; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php /* 8. Latest blog posts */
$posts = ph_section_on('blog') ? get_posts(['post_type' => 'post', 'posts_per_page' => 12, 'ignore_sticky_posts' => true]) : [];
if ($posts) : ?>
<section class="section section--tight hsec hsec--soft">
    <div class="container">
        <div class="hsec__head">
            <div>
                <h2 class="hsec__title"><?php echo esc_html(ph_opt('ph_blog_title') ?: __('Latest Blog Posts', 'premiumhomes')); ?></h2>
                <?php $blog_sub = ph_opt('ph_blog_text') ?: __('Rest Assured, check everything in live to make yourself comfortable', 'premiumhomes');
                if (trim($blog_sub) !== '-') : ?>
                    <p class="hsec__sub"><?php echo esc_html($blog_sub); ?></p>
                <?php endif; ?>
            </div>
            <div class="hsec__nav hsec__nav--inline">
                <button type="button" class="sq-btn" data-carousel-prev="blog" aria-label="<?php esc_attr_e('Previous', 'premiumhomes'); ?>"><?php echo ph_icon('arrow-left'); ?></button>
                <button type="button" class="sq-btn" data-carousel-next="blog" aria-label="<?php esc_attr_e('Next', 'premiumhomes'); ?>"><?php echo ph_icon('arrow-right'); ?></button>
            </div>
        </div>
        <div class="carousel carousel--4" data-carousel="blog">
            <?php global $post;
            foreach ($posts as $post) : setup_postdata($post); ?>
                <div class="carousel__item"><?php get_template_part('template-parts/post-card'); ?></div>
            <?php endforeach;
            wp_reset_postdata(); ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php get_footer(); ?>
