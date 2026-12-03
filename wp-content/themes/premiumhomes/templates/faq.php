<?php
/**
 * Template Name: FAQ
 */
defined('ABSPATH') || exit;

get_header();

while (have_posts()) : the_post();
    $faqs = get_posts(['post_type' => 'faq', 'posts_per_page' => -1, 'orderby' => ['menu_order' => 'ASC', 'date' => 'ASC']]);

    // Group questions by FAQ category (in category order), uncategorised last.
    $groups = [];
    $terms  = get_terms(['taxonomy' => 'faq_group', 'hide_empty' => true]);
    $terms  = is_wp_error($terms) ? [] : $terms;
    usort($terms, fn($a, $b) => (int) get_term_meta($a->term_id, 'ph_order', true) <=> (int) get_term_meta($b->term_id, 'ph_order', true));
    foreach ($terms as $t) {
        $groups[$t->slug] = ['name' => $t->name, 'items' => []];
    }
    foreach ($faqs as $f) {
        $g = get_the_terms($f->ID, 'faq_group');
        $slug = (is_array($g) && $g) ? $g[0]->slug : 'other';
        if (!isset($groups[$slug])) {
            $groups[$slug] = ['name' => __('Other', 'premiumhomes'), 'items' => []];
        }
        $groups[$slug]['items'][] = $f;
    }
    $groups = array_filter($groups, fn($g) => $g['items']);
    $schema = [];
    ?>
    <section class="faq-hero">
        <div class="container">
            <h1><?php the_title(); ?></h1>
            <p><?php echo esc_html(has_excerpt() ? get_the_excerpt() : __('Find answers to common questions about Symbiotech Properties and Construction BD.', 'premiumhomes')); ?></p>
        </div>
    </section>

    <section class="section section--tight">
        <div class="container faq-layout" data-faq>
            <aside class="faq-cats">
                <h2><?php esc_html_e('Categories', 'premiumhomes'); ?></h2>
                <?php $first = true;
                foreach ($groups as $slug => $g) : ?>
                    <button type="button" class="faq-cats__btn<?php echo $first ? ' is-active' : ''; ?>" data-faq-tab="<?php echo esc_attr($slug); ?>" aria-pressed="<?php echo $first ? 'true' : 'false'; ?>"><?php echo esc_html($g['name']); ?></button>
                    <?php $first = false;
                endforeach; ?>
            </aside>

            <div class="faq-panels">
                <?php $first = true;
                foreach ($groups as $slug => $g) : ?>
                    <div class="faq-panel" data-faq-panel="<?php echo esc_attr($slug); ?>" <?php echo $first ? '' : 'hidden'; ?>>
                        <h2 class="faq-panel__title"><?php echo esc_html($g['name']); ?></h2>
                        <div class="faq">
                            <?php foreach ($g['items'] as $i => $f) :
                                $answer = apply_filters('the_content', $f->post_content);
                                $schema[] = ['@type' => 'Question', 'name' => get_the_title($f), 'acceptedAnswer' => ['@type' => 'Answer', 'text' => wp_strip_all_tags($answer)]]; ?>
                                <details class="faq__item" <?php echo ($first && $i === 0) ? 'open' : ''; ?>>
                                    <summary><?php echo esc_html(get_the_title($f)); ?></summary>
                                    <div class="faq__answer prose"><?php echo wp_kses_post($answer); ?></div>
                                </details>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php $first = false;
                endforeach; ?>

                <div class="faq-help">
                    <div>
                        <h2><?php esc_html_e('Need help? Talk to our expert.', 'premiumhomes'); ?></h2>
                        <p><?php esc_html_e('Talk to our experts or Browse through more flats.', 'premiumhomes'); ?></p>
                    </div>
                    <div class="faq-help__actions">
                        <a class="btn btn--primary" href="<?php echo esc_url(ph_page_url('contact')); ?>"><?php esc_html_e('Contact Us', 'premiumhomes'); ?></a>
                        <a class="faq-help__phone" href="<?php echo esc_attr(ph_tel(ph_opt('ph_phone'))); ?>"><?php echo ph_icon('phone'); ?> <?php echo esc_html(ph_opt('ph_phone')); ?></a>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php if ($schema) : ?>
        <script type="application/ld+json"><?php echo wp_json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $schema], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
    <?php endif; ?>
<?php endwhile;

get_footer();
