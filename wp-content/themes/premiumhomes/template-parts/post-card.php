<?php
/** Blog post card. Call inside the loop. */
defined('ABSPATH') || exit;

$read = ph_meta('ph_read_time') ?: sprintf(__('%d min read', 'premiumhomes'), ph_reading_time());
$author = ph_meta('ph_author') ?: (get_the_author() ?: 'Admin');
?>
<article <?php post_class('post-card'); ?>>
    <a class="post-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
        <?php echo ph_thumb(get_the_ID(), 'ph-card', ['alt' => '']); ?>
        <span class="post-card__badge"><?php echo esc_html(ph_num($read)); ?></span>
    </a>
    <div class="post-card__body">
        <h3 class="post-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
        <p class="post-card__excerpt"><?php echo esc_html(get_the_excerpt()); ?></p>
        <p class="post-card__meta"><span><?php echo esc_html(ph_num(get_the_date('Y-m-d'))); ?></span><span><?php echo esc_html($author); ?></span></p>
    </div>
</article>
