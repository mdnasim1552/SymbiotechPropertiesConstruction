<?php
/**
 * Single blog post.
 */
defined('ABSPATH') || exit;

get_header();

while (have_posts()) : the_post();
    $blog = get_option('page_for_posts');
    get_template_part('template-parts/page-hero', null, [
        'title' => get_the_title(),
        'trail' => [
            ($blog ? get_the_title($blog) : __('Blog', 'premiumhomes')) => $blog ? get_permalink($blog) : '',
            get_the_title() => '',
        ],
    ]);
    ?>
    <article <?php post_class('section section--tight'); ?>>
        <div class="container container--narrow">
            <p class="post-meta">
                <?php echo ph_icon('calendar'); ?> <?php echo esc_html(ph_num(get_the_date())); ?>
                · <?php echo ph_icon('clock'); ?> <?php /* translators: %d: minutes */ echo esc_html(ph_num(sprintf(__('%d min read', 'premiumhomes'), ph_reading_time()))); ?>
            </p>
            <?php if (has_post_thumbnail()) : ?>
                <figure class="post-cover"><?php the_post_thumbnail('large', ['loading' => 'eager']); ?></figure>
            <?php endif; ?>
            <div class="prose"><?php the_content(); ?></div>
            <?php wp_link_pages(); ?>

            <div class="post-footer">
                <?php the_tags('<p class="tags">', ' ', '</p>'); ?>
                <p class="share">
                    <span><?php esc_html_e('Share:', 'premiumhomes'); ?></span>
                    <a href="<?php echo esc_url('https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode(get_permalink())); ?>" target="_blank" rel="noopener" aria-label="Facebook"><?php echo ph_icon('facebook'); ?></a>
                    <a href="<?php echo esc_url('https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode(get_permalink())); ?>" target="_blank" rel="noopener" aria-label="LinkedIn"><?php echo ph_icon('linkedin'); ?></a>
                    <a href="<?php echo esc_url('https://wa.me/?text=' . rawurlencode(get_the_title() . ' ' . get_permalink())); ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><?php echo ph_icon('whatsapp'); ?></a>
                </p>
            </div>

            <?php the_post_navigation([
                'prev_text' => '<small>' . esc_html__('Previous', 'premiumhomes') . '</small><span>%title</span>',
                'next_text' => '<small>' . esc_html__('Next', 'premiumhomes') . '</small><span>%title</span>',
            ]); ?>
        </div>
    </article>
<?php endwhile;

get_footer();
