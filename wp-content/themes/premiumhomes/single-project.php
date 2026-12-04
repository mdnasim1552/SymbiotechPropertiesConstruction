<?php
/**
 * Single project page.
 */
defined('ABSPATH') || exit;

get_header();

while (have_posts()) : the_post();
    $pid      = get_the_ID();
    $status   = ph_first_term('project_status');
    $type     = ph_first_term('project_type');
    $loc      = ph_first_term('project_location');
    $range    = trim(ph_meta('ph_price_range'));
    $price    = $range !== '' ? ph_price_text() : ph_price(ph_meta('ph_price_from'));
    $units    = ph_unit_mix();
    $nearby   = ph_lines('ph_nearby');
    $near_img = ph_ids('ph_nearby_images');
    $brochure = ph_meta('ph_brochure');
    $gallery  = ph_ids('ph_gallery');
    $plans    = ph_ids('ph_floor_plans');
    $amen     = ph_lines('ph_amenities');
    $video    = ph_youtube_id(ph_meta('ph_video'));
    $progress = ph_meta('ph_progress');
    $map      = ph_meta('ph_map') ?: ph_meta('ph_address');

    $facts = array_filter([
        ['layers', __('Building type', 'premiumhomes'), ph_meta('ph_floors')],
        ['building', __('Total units', 'premiumhomes'), ph_meta('ph_units')],
        ['building', __('Units per floor', 'premiumhomes'), ph_meta('ph_unit_per_floor')],
        ['area', __('Land size', 'premiumhomes'), ph_meta('ph_land_size')],
        ['area', __('Apartment size', 'premiumhomes'), ph_meta('ph_apt_size')],
        ['bed', __('Bedrooms', 'premiumhomes'), ph_meta('ph_bedrooms')],
        ['pin', __('Road access', 'premiumhomes'), ph_meta('ph_access')],
        ['layers', __('Passenger lifts', 'premiumhomes'), ph_meta('ph_passenger_lift')],
        ['layers', __('Cargo lifts', 'premiumhomes'), ph_meta('ph_cargo_lift')],
        ['shield', __('Electricity backup', 'premiumhomes'), ph_meta('ph_power_backup')],
        ['key', __('Parking', 'premiumhomes'), ph_meta('ph_parking')],
        ['calendar', __('Handover', 'premiumhomes'), ph_meta('ph_handover')],
        ['tag', $range !== '' ? __('Price range', 'premiumhomes') : __('Starting price', 'premiumhomes'), $price],
    ], fn($f) => $f[2] !== '');

    $sections = array_filter([
        'overview'  => [__('Overview', 'premiumhomes'), true],
        'gallery'   => [__('Gallery', 'premiumhomes'), (bool) $gallery],
        'units'     => [__('Available units', 'premiumhomes'), (bool) $units],
        'plans'     => [__('Floor plans', 'premiumhomes'), (bool) $plans],
        'amenities' => [__('Amenities', 'premiumhomes'), (bool) $amen],
        'nearby'    => [__('Nearby', 'premiumhomes'), (bool) $nearby],
        'video'     => [__('Video', 'premiumhomes'), (bool) $video],
        'location'  => [__('Location', 'premiumhomes'), (bool) $map],
    ], fn($s) => $s[1]);
    ?>

    <section class="project-hero">
        <div class="project-hero__media">
            <?php echo has_post_thumbnail() ? get_the_post_thumbnail(null, 'ph-hero', ['alt' => '', 'fetchpriority' => 'high', 'loading' => 'eager']) : '<div class="ph-placeholder ph-placeholder--hero"></div>'; ?>
        </div>
        <div class="container project-hero__content">
            <?php ph_breadcrumbs([__('Projects', 'premiumhomes') => get_post_type_archive_link('project'), get_the_title() => '']); ?>
            <div class="project-hero__badges">
                <?php if ($status) : ?><a class="badge badge--<?php echo esc_attr(ph_term_key($status)); ?>" href="<?php echo esc_url(get_term_link($status)); ?>"><?php echo esc_html($status->name); ?></a><?php endif; ?>
                <?php if ($type) : ?><span class="badge badge--light"><?php echo esc_html($type->name); ?></span><?php endif; ?>
            </div>
            <h1 class="project-hero__title"><?php the_title(); ?></h1>
            <?php if (ph_meta('ph_tagline')) : ?><p class="project-hero__tagline"><?php echo esc_html(ph_meta('ph_tagline')); ?></p><?php endif; ?>
            <?php if (ph_meta('ph_address') || $loc) : ?>
                <p class="project-hero__loc"><?php echo ph_icon('pin'); ?> <?php echo esc_html(ph_meta('ph_address') ?: $loc->name); ?></p>
            <?php endif; ?>
            <div class="project-hero__actions">
                <button type="button" class="btn btn--gold" data-open-modal="consult" data-project="<?php echo esc_attr($pid); ?>"><?php esc_html_e('Book a site visit', 'premiumhomes'); ?></button>
                <button type="button" class="btn btn--ghost-light wish-btn wish-btn--inline" data-wish="<?php echo esc_attr($pid); ?>" aria-pressed="false"><?php echo ph_icon('heart'); ?> <span data-wish-label><?php esc_html_e('Save to wishlist', 'premiumhomes'); ?></span></button>
            </div>
        </div>
    </section>

    <?php if (count($sections) > 2) : ?>
    <nav class="subnav" aria-label="<?php esc_attr_e('Project sections', 'premiumhomes'); ?>">
        <div class="container subnav__inner">
            <?php foreach ($sections as $anchor => [$label]) : ?>
                <a href="#<?php echo esc_attr($anchor); ?>"><?php echo esc_html($label); ?></a>
            <?php endforeach; ?>
        </div>
    </nav>
    <?php endif; ?>

    <div class="container project-layout">
        <div class="project-main">
            <?php if ($facts) : ?>
                <ul class="facts">
                    <?php foreach ($facts as [$icon, $label, $value]) : ?>
                        <li class="facts__item">
                            <span class="facts__icon"><?php echo ph_icon($icon); ?></span>
                            <span><small><?php echo esc_html($label); ?></small><strong><?php echo esc_html($value); ?></strong></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <section id="overview" class="project-section">
                <h2><?php esc_html_e('Overview', 'premiumhomes'); ?></h2>
                <div class="prose"><?php the_content(); ?></div>
            </section>

            <?php if ($progress !== '') : ?>
                <section class="project-section">
                    <h2><?php esc_html_e('Construction progress', 'premiumhomes'); ?></h2>
                    <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr($progress); ?>">
                        <div class="progress__bar" style="width: <?php echo esc_attr((int) $progress); ?>%"></div>
                    </div>
                    <p class="progress__label"><strong><?php echo esc_html(ph_num($progress)); ?>%</strong> <?php esc_html_e('complete', 'premiumhomes'); ?><?php if (ph_meta('ph_handover')) : ?> · <?php echo esc_html(sprintf(__('Expected handover: %s', 'premiumhomes'), ph_meta('ph_handover'))); ?><?php endif; ?></p>
                </section>
            <?php endif; ?>

            <?php if ($gallery) : ?>
                <section id="gallery" class="project-section">
                    <h2><?php esc_html_e('Gallery', 'premiumhomes'); ?></h2>
                    <div class="gallery" data-lightbox-group="gallery">
                        <?php foreach ($gallery as $n => $aid) :
                            $full = wp_get_attachment_image_url($aid, 'large');
                            if (!$full) {
                                continue;
                            } ?>
                            <a class="gallery__item<?php echo $n === 0 ? ' gallery__item--large' : ''; ?>" href="<?php echo esc_url($full); ?>" data-caption="<?php echo esc_attr(wp_get_attachment_caption($aid) ?: get_the_title()); ?>">
                                <?php echo wp_get_attachment_image($aid, $n === 0 ? 'large' : 'ph-card', false, ['loading' => 'lazy', 'alt' => esc_attr(sprintf(__('%1$s photo %2$d', 'premiumhomes'), get_the_title(), $n + 1))]); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($units) : ?>
                <section id="units" class="project-section">
                    <h2><?php esc_html_e('Available units', 'premiumhomes'); ?></h2>
                    <div class="units">
                        <?php foreach ($units as $ui => $u) :
                            $sold = (bool) preg_match('/sold|booked|বিক্রি/i', $u['status']); ?>
                            <article class="unit<?php echo $sold ? ' unit--sold' : ''; ?>">
                                <header class="unit__head">
                                    <h3><?php echo esc_html($u['name']); ?></h3>
                                    <?php if ($u['status'] !== '') : ?><span class="unit__status"><?php echo esc_html($u['status']); ?></span><?php endif; ?>
                                </header>
                                <?php if ($u['size'] !== '') : ?>
                                    <p class="unit__size"><?php echo esc_html(ph_num(is_numeric(str_replace(',', '', $u['size'])) ? number_format((float) str_replace(',', '', $u['size'])) : $u['size'])); ?> <small><?php esc_html_e('sqft', 'premiumhomes'); ?></small></p>
                                <?php endif; ?>
                                <ul class="unit__facts">
                                    <?php if ($u['beds'] !== '') : ?><li><?php echo ph_icon('bed'); ?> <?php echo esc_html(ph_num($u['beds'])); ?> <?php esc_html_e('Bedrooms', 'premiumhomes'); ?></li><?php endif; ?>
                                    <?php if ($u['baths'] !== '') : ?><li><?php echo ph_icon('check'); ?> <?php echo esc_html(ph_num($u['baths'])); ?> <?php esc_html_e('Bathrooms', 'premiumhomes'); ?></li><?php endif; ?>
                                    <?php if ($u['balcony'] !== '') : ?><li><?php echo ph_icon('area'); ?> <?php echo esc_html(ph_num($u['balcony'])); ?> <?php esc_html_e('Balconies', 'premiumhomes'); ?></li><?php endif; ?>
                                    <?php if ($u['facing'] !== '') : ?><li><?php echo ph_icon('pin'); ?> <?php echo esc_html($u['facing']); ?></li><?php endif; ?>
                                </ul>
                                <?php if (!$sold) : ?>
                                    <button type="button" class="link-arrow" data-open-modal="consult" data-project="<?php echo esc_attr($pid); ?>" data-unit="<?php echo esc_attr($pid . ':' . $ui); ?>" data-unit-label="<?php echo esc_attr(ph_unit_label($u)); ?>"><?php esc_html_e('Ask about this unit', 'premiumhomes'); ?> <?php echo ph_icon('arrow-right'); ?></button>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($plans) : ?>
                <section id="plans" class="project-section">
                    <h2><?php esc_html_e('Floor plans', 'premiumhomes'); ?></h2>
                    <div class="plans" data-lightbox-group="plans">
                        <?php foreach ($plans as $n => $aid) :
                            $full = wp_get_attachment_image_url($aid, 'full');
                            if (!$full) {
                                continue;
                            }
                            $caption = wp_get_attachment_caption($aid) ?: get_the_title($aid); ?>
                            <a class="plans__item" href="<?php echo esc_url($full); ?>" data-caption="<?php echo esc_attr($caption); ?>">
                                <?php echo wp_get_attachment_image($aid, 'ph-card', false, ['loading' => 'lazy', 'alt' => esc_attr($caption)]); ?>
                                <span><?php echo esc_html($caption); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($amen) : ?>
                <section id="amenities" class="project-section">
                    <h2><?php esc_html_e('Amenities', 'premiumhomes'); ?></h2>
                    <ul class="amenities">
                        <?php foreach ($amen as $item) : ?>
                            <li><?php echo ph_icon('check'); ?> <?php echo esc_html($item); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>

            <?php if ($nearby) : ?>
                <section id="nearby" class="project-section">
                    <h2><?php esc_html_e('Nearby', 'premiumhomes'); ?></h2>
                    <ul class="nearby">
                        <?php foreach ($nearby as $n => $place) :
                            $img = $near_img[$n] ?? 0; ?>
                            <li class="nearby__item">
                                <span class="nearby__img"><?php echo $img ? wp_get_attachment_image($img, 'thumbnail', false, ['alt' => '', 'loading' => 'lazy']) : ph_icon('pin'); ?></span>
                                <span><?php echo esc_html($place); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>

            <?php if ($video) : ?>
                <section id="video" class="project-section">
                    <h2><?php esc_html_e('Video tour', 'premiumhomes'); ?></h2>
                    <div class="video" data-yt="<?php echo esc_attr($video); ?>">
                        <img src="<?php echo esc_url('https://img.youtube.com/vi/' . $video . '/hqdefault.jpg'); ?>" alt="" loading="lazy">
                        <button type="button" class="video__play" aria-label="<?php esc_attr_e('Play video', 'premiumhomes'); ?>"><?php echo ph_icon('play'); ?></button>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($map) : ?>
                <section id="location" class="project-section">
                    <h2><?php esc_html_e('Location', 'premiumhomes'); ?></h2>
                    <div class="map">
                        <iframe src="<?php echo esc_url(ph_map_src($map)); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="<?php echo esc_attr(sprintf(__('Map of %s', 'premiumhomes'), get_the_title())); ?>"></iframe>
                    </div>
                </section>
            <?php endif; ?>
        </div>

        <aside class="project-aside">
            <div class="card enquiry-card" id="enquiry">
                <p class="enquiry-card__price">
                    <?php if ($price) : ?>
                        <small><?php echo $range !== '' ? esc_html__('Price range', 'premiumhomes') : esc_html__('Starting from', 'premiumhomes'); ?></small>
                        <strong><?php echo esc_html($price); ?></strong>
                    <?php else : ?>
                        <strong><?php esc_html_e('Price on request', 'premiumhomes'); ?></strong>
                    <?php endif; ?>
                </p>
                <div class="enquiry-card__quick">
                    <a class="btn btn--outline" href="<?php echo esc_attr(ph_tel(ph_opt('ph_phone'))); ?>"><?php echo ph_icon('phone'); ?> <?php esc_html_e('Call', 'premiumhomes'); ?></a>
                    <a class="btn btn--wa" href="<?php echo esc_url(ph_whatsapp_url(sprintf(__('Hi, I am interested in %s. Please share details.', 'premiumhomes'), get_the_title()))); ?>" target="_blank" rel="noopener"><?php echo ph_icon('whatsapp'); ?> WhatsApp</a>
                </div>
                <?php if ($brochure) : ?>
                    <a class="btn btn--gold btn--block enquiry-card__brochure" href="<?php echo esc_url($brochure); ?>" target="_blank" rel="noopener"><?php echo ph_icon('arrow-right'); ?> <?php esc_html_e('Get brochure', 'premiumhomes'); ?></a>
                <?php endif; ?>
                <h2 class="enquiry-card__title"><?php esc_html_e('Get price & availability', 'premiumhomes'); ?></h2>
                <?php get_template_part('template-parts/lead-form', null, ['id' => 'project', 'project' => $pid, 'button' => __('Send enquiry', 'premiumhomes')]); ?>
            </div>
        </aside>
    </div>

    <?php
    // Related: same location first, otherwise same status.
    $related_tax = $loc ? ['project_location', $loc->term_id] : ($status ? ['project_status', $status->term_id] : null);
    if ($related_tax) :
        $related = new WP_Query([
            'post_type'      => 'project',
            'posts_per_page' => 3,
            'post__not_in'   => [$pid],
            'no_found_rows'  => true,
            'tax_query'      => [['taxonomy' => $related_tax[0], 'terms' => $related_tax[1]]],
        ]);
        if ($related->have_posts()) : ?>
            <section class="section section--soft">
                <div class="container">
                    <div class="section-head">
                        <div>
                            <p class="eyebrow"><?php esc_html_e('You may also like', 'premiumhomes'); ?></p>
                            <h2><?php esc_html_e('Similar projects', 'premiumhomes'); ?></h2>
                        </div>
                    </div>
                    <div class="grid grid--3">
                        <?php while ($related->have_posts()) : $related->the_post();
                            get_template_part('template-parts/project-card');
                        endwhile;
                        wp_reset_postdata(); ?>
                    </div>
                </div>
            </section>
        <?php endif;
    endif; ?>

<?php endwhile;

get_footer();
