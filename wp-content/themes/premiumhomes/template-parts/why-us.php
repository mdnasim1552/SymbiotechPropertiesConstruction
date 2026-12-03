<?php
defined('ABSPATH') || exit;

$features = [
    ['shield', __('RAJUK approved', 'premiumhomes'), __('Every project is built on clear land titles with approved designs — documents you can verify before you pay.', 'premiumhomes')],
    ['key', __('On-time handover', 'premiumhomes'), __('Realistic schedules, monthly construction updates and a track record of keys delivered on the promised date.', 'premiumhomes')],
    ['pin', __('Prime locations', 'premiumhomes'), __('Carefully chosen neighbourhoods close to schools, hospitals and main roads, with room for your family to grow.', 'premiumhomes')],
    ['tag', __('Transparent pricing', 'premiumhomes'), __('No hidden charges. Flexible instalment plans and support with home loans from leading banks.', 'premiumhomes')],
];
?>
<section class="section section--soft">
    <div class="container">
        <div class="section-head section-head--center">
            <p class="eyebrow"><?php esc_html_e('Why choose us', 'premiumhomes'); ?></p>
            <h2><?php esc_html_e('Built on trust, delivered with care', 'premiumhomes'); ?></h2>
        </div>
        <div class="features">
            <?php foreach ($features as [$icon, $title, $text]) : ?>
                <div class="feature">
                    <span class="feature__icon"><?php echo ph_icon($icon); ?></span>
                    <h3><?php echo esc_html($title); ?></h3>
                    <p><?php echo esc_html($text); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
