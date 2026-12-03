<?php
/**
 * Template Name: About
 *
 * Sections are edited in the "About page sections" box on this page.
 */
defined('ABSPATH') || exit;

get_header();

while (have_posts()) : the_post();
    $id      = get_the_ID();
    $hero    = ph_ids('ph_about_hero')[0] ?? (int) get_post_thumbnail_id();
    $why_img = ph_ids('ph_why_image')[0] ?? 0;
    $split   = fn(string $line) => array_map('trim', explode('|', $line));
    $stats   = array_map($split, ph_lines('ph_about_stats'));
    $values  = array_map($split, ph_lines('ph_values'));
    $journey = array_map($split, ph_lines('ph_journey'));
    $points  = ph_lines('ph_why_points');
    $partners = ph_ids('ph_partners');
    $icons   = ['shield', 'star', 'heart', 'layers'];
    ?>
    <h1 class="screen-reader-text"><?php the_title(); ?></h1>

    <?php if ($hero) : ?>
        <div class="about-hero"><?php echo wp_get_attachment_image($hero, 'full', false, ['alt' => esc_attr(get_the_title()), 'fetchpriority' => 'high', 'sizes' => '100vw']); ?></div>
    <?php endif; ?>

    <?php if ($stats) : ?>
        <section class="section section--tight">
            <div class="container">
                <ul class="hstats hstats--flush">
                    <?php foreach ($stats as $n => $s) :
                        $num = $s[0] ?? '';
                        preg_match('/^([^+%\/]*)(.*)$/u', $num, $m);
                        $icon = ['users', 'star', 'check', 'building'][$n % 4]; ?>
                        <li class="hstats__item hstats__item--<?php echo (int) ($n % 4 + 1); ?>">
                            <span class="hstats__icon"><?php echo ph_icon($icon); ?></span>
                            <strong class="hstats__num"><?php echo esc_html($m[1] ?? $num); ?><span><?php echo esc_html($m[2] ?? ''); ?></span></strong>
                            <span class="hstats__label"><?php echo esc_html($s[1] ?? ''); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
    <?php endif; ?>

    <?php if (ph_meta('ph_why_title')) : ?>
        <section class="why">
            <div class="container why__inner">
                <div class="why__text">
                    <h2><?php echo esc_html(ph_meta('ph_why_title')); ?></h2>
                    <?php if (ph_meta('ph_why_text')) : ?><p><?php echo esc_html(ph_meta('ph_why_text')); ?></p><?php endif; ?>
                    <?php if ($points) : ?>
                        <ul class="why__list">
                            <?php foreach ($points as $pt) : ?>
                                <li><?php echo ph_icon('check'); ?> <?php echo esc_html($pt); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
                <?php if ($why_img) : ?>
                    <div class="why__media"><?php echo wp_get_attachment_image($why_img, 'large', false, ['alt' => '', 'loading' => 'lazy']); ?></div>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($values) : ?>
        <section class="section">
            <div class="container">
                <div class="center-head">
                    <h2><?php echo esc_html(ph_meta('ph_values_title')); ?></h2>
                    <?php if (ph_meta('ph_values_text')) : ?><p><?php echo esc_html(ph_meta('ph_values_text')); ?></p><?php endif; ?>
                </div>
                <div class="values">
                    <?php foreach ($values as $n => $v) : ?>
                        <div class="value">
                            <span class="value__icon"><?php echo ph_icon($icons[$n % 4]); ?></span>
                            <h3><?php echo esc_html($v[0] ?? ''); ?></h3>
                            <p><?php echo esc_html($v[1] ?? ''); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($journey) : ?>
        <section class="journey">
            <div class="container">
                <h2><?php echo esc_html(ph_meta('ph_journey_title')); ?></h2>
                <ol class="journey__list">
                    <?php foreach ($journey as $j) : ?>
                        <li class="journey__item">
                            <span class="journey__year"><?php echo esc_html(ph_num($j[0] ?? '')); ?></span>
                            <span class="journey__dot" aria-hidden="true"></span>
                            <div>
                                <h3><?php echo esc_html($j[1] ?? ''); ?></h3>
                                <p><?php echo esc_html($j[2] ?? ''); ?></p>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($partners) : ?>
        <section class="section">
            <div class="container">
                <div class="center-head"><h2><?php echo esc_html(ph_meta('ph_partners_title')); ?></h2></div>
                <ul class="partners">
                    <?php foreach ($partners as $pid) : ?>
                        <li><?php echo wp_get_attachment_image($pid, 'medium', false, ['alt' => esc_attr(get_the_title($pid)), 'loading' => 'lazy']); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
    <?php endif; ?>

    <?php if (get_the_content()) : ?>
        <section class="section section--tight"><div class="container container--narrow prose"><?php the_content(); ?></div></section>
    <?php endif; ?>

    <?php if (ph_meta('ph_about_cta_title')) : ?>
        <section class="cta-box-wrap">
            <div class="container">
                <div class="cta-box">
                    <h2><?php echo esc_html(ph_meta('ph_about_cta_title')); ?></h2>
                    <p><?php echo esc_html(ph_meta('ph_about_cta_text')); ?></p>
                    <a class="btn btn--yellow" href="<?php echo esc_url(get_post_type_archive_link('project')); ?>"><?php echo esc_html(ph_meta('ph_about_cta_button')); ?></a>
                </div>
            </div>
        </section>
    <?php endif; ?>
<?php endwhile;

get_footer();
