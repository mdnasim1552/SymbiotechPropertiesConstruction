<?php
/** One review card. Call inside a testimonial loop. */
defined('ABSPATH') || exit;

$rating = (int) (ph_meta('ph_rating') ?: 5);
$name   = get_the_title();
?>
<figure class="review">
    <div class="review__stars" aria-label="<?php echo esc_attr(sprintf(__('%d out of 5 stars', 'premiumhomes'), $rating)); ?>">
        <?php for ($i = 1; $i <= 5; $i++) : ?>
            <span class="<?php echo $i <= $rating ? 'is-on' : ''; ?>"><?php echo ph_icon('star'); ?></span>
        <?php endfor; ?>
    </div>
    <blockquote class="review__text"><?php echo wp_kses_post(wpautop(get_the_content())); ?></blockquote>
    <figcaption class="review__author">
        <?php if (has_post_thumbnail()) : ?>
            <?php the_post_thumbnail('thumbnail', ['class' => 'review__avatar', 'alt' => '']); ?>
        <?php else : ?>
            <span class="review__avatar review__avatar--initials" aria-hidden="true"><?php echo esc_html(mb_strtoupper(mb_substr($name, 0, 1))); ?></span>
        <?php endif; ?>
        <span><strong><?php echo esc_html($name); ?></strong><?php if (ph_meta('ph_designation')) : ?><small><?php echo esc_html(ph_meta('ph_designation')); ?></small><?php endif; ?></span>
    </figcaption>
</figure>
