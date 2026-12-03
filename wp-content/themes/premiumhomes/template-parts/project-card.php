<?php
/**
 * Project card (used in grids, wishlist and related projects). Call inside the loop.
 */
defined('ABSPATH') || exit;

$pid    = get_the_ID();
$status = ph_first_term('project_status', $pid);
$loc    = ph_first_term('project_location', $pid);
$range  = trim(ph_meta('ph_price_range', $pid));
$price  = $range !== '' ? ph_price_text($pid) : ph_price(ph_meta('ph_price_from', $pid));
$facts  = array_filter([
    'area'   => ph_meta('ph_apt_size', $pid),
    'bed'    => ph_meta('ph_bedrooms', $pid) ? sprintf(__('%s beds', 'premiumhomes'), ph_meta('ph_bedrooms', $pid)) : '',
    'layers' => ph_meta('ph_floors', $pid),
]);
?>
<article class="project-card" data-project-id="<?php echo esc_attr($pid); ?>" data-status="<?php echo esc_attr($status ? $status->slug : ''); ?>">
    <div class="project-card__media">
        <a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php echo ph_thumb($pid, 'ph-card', ['alt' => '']); ?></a>
        <?php if ($status) : ?>
            <span class="badge badge--<?php echo esc_attr(ph_term_key($status)); ?>"><?php echo esc_html($status->name); ?></span>
        <?php endif; ?>
        <button type="button" class="wish-btn" data-wish="<?php echo esc_attr($pid); ?>" aria-pressed="false" aria-label="<?php echo esc_attr(sprintf(__('Save %s to wishlist', 'premiumhomes'), get_the_title())); ?>"><?php echo ph_icon('heart'); ?></button>
    </div>
    <div class="project-card__body">
        <?php if ($loc) : ?>
            <p class="project-card__loc"><?php echo ph_icon('pin'); ?> <?php echo esc_html($loc->name); ?></p>
        <?php endif; ?>
        <h3 class="project-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
        <?php if ($facts) : ?>
            <ul class="project-card__facts">
                <?php foreach ($facts as $icon => $text) : ?>
                    <li><?php echo ph_icon($icon); ?> <?php echo esc_html($text); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <div class="project-card__foot">
            <span class="project-card__price">
                <?php if ($price) : ?>
                    <small><?php echo $range !== '' ? esc_html__('Price range', 'premiumhomes') : esc_html__('Starting from', 'premiumhomes'); ?></small> <?php echo esc_html($price); ?>
                <?php else : ?>
                    <small><?php esc_html_e('Price on request', 'premiumhomes'); ?></small>
                <?php endif; ?>
            </span>
            <a class="link-arrow" href="<?php the_permalink(); ?>"><?php esc_html_e('Details', 'premiumhomes'); ?> <?php echo ph_icon('arrow-right'); ?></a>
        </div>
    </div>
</article>
