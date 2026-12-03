<?php defined('ABSPATH') || exit; ?>
<ul class="stats">
    <?php for ($i = 1; $i <= 4; $i++) :
        $num = ph_opt("ph_stat{$i}_num");
        if ($num === '') {
            continue;
        } ?>
        <li class="stats__item">
            <strong class="stats__num" data-count><?php echo esc_html($num); ?></strong>
            <span class="stats__label"><?php echo esc_html(ph_opt("ph_stat{$i}_label")); ?></span>
        </li>
    <?php endfor; ?>
</ul>
