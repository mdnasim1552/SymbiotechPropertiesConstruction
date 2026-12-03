<?php
/**
 * Template Name: Policies index
 *
 * Lists the policy pages (pages using the "Policy" template) grouped by their group field.
 */
defined('ABSPATH') || exit;

get_header();

while (have_posts()) : the_post();
    $docs = get_posts([
        'post_type'      => 'page',
        'posts_per_page' => -1,
        'orderby'        => ['menu_order' => 'ASC', 'title' => 'ASC'],
        'meta_key'       => '_wp_page_template',
        'meta_value'     => 'templates/policy.php',
    ]);
    $groups = [
        'booking' => [__('Booking Policies', 'premiumhomes'), 'বুকিং নীতিমালা', __('Booking', 'premiumhomes')],
        'refund'  => [__('Refund Policies', 'premiumhomes'), 'রিফান্ড নীতিমালা', __('Refund', 'premiumhomes')],
        'legal'   => [__('Legal & Privacy', 'premiumhomes'), 'আইনি ও গোপনীয়তা', __('Legal', 'premiumhomes')],
        'service' => [__('Service Policies', 'premiumhomes'), 'সেবা নীতিমালা', __('Service', 'premiumhomes')],
    ];
    $by_group = [];
    foreach ($docs as $d) {
        $g = sanitize_key(strtolower((string) get_post_meta($d->ID, 'ph_policy_group', true))) ?: 'other';
        $by_group[$g][] = $d;
    }
    ?>
    <section class="policy-hero">
        <div class="container">
            <span class="policy-hero__icon"><?php echo ph_icon('shield'); ?></span>
            <h1><?php the_title(); ?></h1>
            <?php if (has_excerpt()) : ?><p><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>
        </div>
    </section>
    <section class="section section--tight">
        <div class="container container--narrow">
            <h2 class="policies__title"><?php esc_html_e('All Policies', 'premiumhomes'); ?></h2>
            <p class="policies__intro"><?php esc_html_e('The following is a complete index of policies issued by Symbiotech Properties and Construction BD. Each link will direct you to the full policy document. Please read all relevant policies carefully before proceeding with any booking or registration.', 'premiumhomes'); ?></p>
            <?php foreach ($groups + ['other' => [__('Other', 'premiumhomes'), '', '']] as $key => [$label, $label_bn, $tag]) :
                if (empty($by_group[$key])) {
                    continue;
                } ?>
                <div class="policy-group">
                    <h3><?php echo esc_html($label); ?><?php if ($label_bn && !ph_is_bn()) : ?><small><?php echo esc_html($label_bn); ?></small><?php endif; ?></h3>
                    <ul class="policy-list">
                        <?php foreach ($by_group[$key] as $d) :
                            $bn = get_post_meta($d->ID, 'ph_policy_title_bn', true); ?>
                            <li>
                                <a class="policy-card" href="<?php echo esc_url(get_permalink($d)); ?>">
                                    <span class="policy-card__icon"><?php echo ph_icon('tag'); ?></span>
                                    <span class="policy-card__text">
                                        <strong><?php echo esc_html(get_the_title($d)); ?></strong>
                                        <?php if ($bn && $bn !== get_the_title($d)) : ?><small><?php echo esc_html($bn); ?></small><?php endif; ?>
                                    </span>
                                    <?php if ($tag) : ?><span class="policy-card__tag"><?php echo esc_html($tag); ?></span><?php endif; ?>
                                    <?php echo ph_icon('arrow-right'); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
            <?php if (get_the_content()) : ?><div class="prose policies__after"><?php the_content(); ?></div><?php endif; ?>
        </div>
    </section>
<?php endwhile;

get_footer();
