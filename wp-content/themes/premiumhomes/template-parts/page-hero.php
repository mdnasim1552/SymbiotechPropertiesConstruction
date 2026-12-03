<?php
/**
 * Page header band. Args: title, subtitle, eyebrow, trail (breadcrumb label => url).
 */
defined('ABSPATH') || exit;

$a = wp_parse_args($args ?? [], [
    'title'    => get_the_title(),
    'subtitle' => '',
    'eyebrow'  => '',
    'trail'    => null,
]);
$trail = $a['trail'] ?? [wp_strip_all_tags($a['title']) => ''];
?>
<section class="page-hero">
    <div class="container">
        <?php ph_breadcrumbs($trail); ?>
        <?php if ($a['eyebrow']) : ?><p class="eyebrow eyebrow--light"><?php echo esc_html($a['eyebrow']); ?></p><?php endif; ?>
        <h1 class="page-hero__title"><?php echo esc_html(wp_strip_all_tags($a['title'])); ?></h1>
        <?php if ($a['subtitle']) : ?><p class="page-hero__subtitle"><?php echo esc_html($a['subtitle']); ?></p><?php endif; ?>
    </div>
</section>
