<?php defined('ABSPATH') || exit;
$light_logo  = ph_opt_image('ph_logo_light');
$qr          = ph_opt_image('ph_feedback_qr');
$feedback    = ph_opt_url('ph_feedback_url') ?: ph_page_url('contact');
?>
</main>

<?php if (is_front_page()) : // Their site shows this box on the homepage only. ?>
<section class="cta-box-wrap">
    <div class="container">
        <div class="cta-box">
            <h2><?php echo esc_html(ph_opt('ph_cta_title')); ?></h2>
            <p><?php echo esc_html(ph_opt('ph_cta_text')); ?></p>
            <button type="button" class="btn btn--white" data-open-modal="consult"><?php echo esc_html(ph_opt('ph_cta_button')); ?></button>
        </div>
    </div>
</section>
<?php endif; ?>

<footer class="site-footer">
    <div class="container site-footer__grid<?php echo ph_footer_menu_on() ? '' : ' site-footer__grid--no-menu'; ?>">
        <div class="site-footer__brand">
            <a class="footer-logo" href="<?php echo esc_url(home_url('/')); ?>">
                <?php if ($light_logo) : ?>
                    <?php echo wp_get_attachment_image($light_logo, 'medium', false, ['alt' => get_bloginfo('name'), 'loading' => 'lazy']); ?>
                <?php else : ?>
                    <span class="brand brand--light"><span class="brand__mark" aria-hidden="true"><?php echo ph_icon('building'); ?></span><span class="brand__text"><strong><?php bloginfo('name'); ?></strong></span></span>
                <?php endif; ?>
            </a>
            <p><?php echo esc_html(ph_opt('ph_footer_text')); ?></p>
            <?php if (get_theme_mod('ph_show_feedback', true)) : ?>
                <div class="feedback">
                    <?php if ($qr) : ?>
                        <span class="feedback__qr"><?php echo wp_get_attachment_image($qr, 'medium', false, ['alt' => esc_attr__('Feedback QR code', 'premiumhomes'), 'loading' => 'lazy']); ?></span>
                    <?php endif; ?>
                    <h3><?php esc_html_e('Share your feedback', 'premiumhomes'); ?></h3>
                    <p><?php esc_html_e('Scan with your phone’s camera.', 'premiumhomes'); ?></p>
                    <a class="btn-feedback" href="<?php echo esc_url($feedback); ?>"><?php esc_html_e('Give Feedback', 'premiumhomes'); ?> <?php echo ph_icon('arrow-right'); ?></a>
                </div>
            <?php endif; ?>
            <?php ph_social_links('social social--footer'); ?>
        </div>

        <?php if (ph_footer_menu_on()) : ?>
        <div>
            <h3 class="site-footer__title"><?php esc_html_e('Quick Menu', 'premiumhomes'); ?></h3>
            <?php
            wp_nav_menu([
                'theme_location' => 'footer',
                'container'      => false,
                'menu_class'     => 'footer-links',
                'depth'          => 1,
                'fallback_cb'    => 'ph_menu_fallback',
            ]);
            ?>
        </div>
        <?php endif; ?>

        <div>
            <h3 class="site-footer__title"><?php esc_html_e('Contact Us', 'premiumhomes'); ?></h3>
            <ul class="footer-contact">
                <li><?php echo ph_icon('pin'); ?><span><strong><?php esc_html_e('Address:', 'premiumhomes'); ?></strong><?php echo esc_html(ph_opt('ph_address')); ?></span></li>
                <li><?php echo ph_icon('phone'); ?><span><strong><?php esc_html_e('Phone:', 'premiumhomes'); ?></strong><a href="<?php echo esc_attr(ph_tel(ph_opt('ph_phone'))); ?>"><?php echo esc_html(ph_opt('ph_phone')); ?></a></span></li>
                <li><?php echo ph_icon('mail'); ?><span><strong><?php esc_html_e('Email:', 'premiumhomes'); ?></strong><a href="mailto:<?php echo esc_attr(ph_opt('ph_email')); ?>"><?php echo esc_html(ph_opt('ph_email')); ?></a></span></li>
                <?php if (ph_opt('ph_hours')) : ?>
                    <li><?php echo ph_icon('clock'); ?><span><?php echo esc_html(ph_opt('ph_hours')); ?></span></li>
                <?php endif; ?>
            </ul>
        </div>

        <div>
            <h3 class="site-footer__title"><?php esc_html_e('Newsletter', 'premiumhomes'); ?></h3>
            <p class="site-footer__small"><?php echo esc_html(ph_opt('ph_newsletter_text')); ?></p>
            <form class="newsletter" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-newsletter-form novalidate>
                <input type="hidden" name="action" value="ph_subscribe">
                <input type="hidden" name="ph_nonce" value="<?php echo esc_attr(wp_create_nonce('ph_public')); ?>">
                <input type="hidden" name="lang" value="<?php echo esc_attr(ph_current_lang()); ?>">
                <div class="hp" aria-hidden="true"><label>Leave this field empty <input type="text" name="ph_hp" value="" tabindex="-1" autocomplete="one-time-code"></label></div>
                <label class="screen-reader-text" for="nl-email"><?php esc_html_e('Your email address', 'premiumhomes'); ?></label>
                <input id="nl-email" type="email" name="email" required autocomplete="email" placeholder="<?php esc_attr_e('Your email address', 'premiumhomes'); ?>">
                <button type="submit" class="btn btn--emerald btn--block"><?php echo ph_icon('arrow-right'); ?> <?php esc_html_e('Subscribe', 'premiumhomes'); ?></button>
                <p class="newsletter__status" role="status" aria-live="polite" data-newsletter-status></p>
            </form>
        </div>
    </div>

    <div class="site-footer__bottom">
        <div class="container site-footer__bottom-inner">
            <p>&copy; <?php echo esc_html(ph_num(wp_date('Y'))); ?> <?php bloginfo('name'); ?>. <?php esc_html_e('All rights reserved.', 'premiumhomes'); ?></p>
        </div>
    </div>
</footer>

<div class="float-actions">
    <a class="float-actions__btn float-actions__btn--mail" href="mailto:<?php echo esc_attr(ph_opt('ph_email')); ?>" aria-label="<?php esc_attr_e('Email', 'premiumhomes'); ?>"><?php echo ph_icon('mail'); ?></a>
    <a class="float-actions__btn float-actions__btn--call" href="<?php echo esc_attr(ph_tel(ph_opt('ph_phone'))); ?>" aria-label="<?php esc_attr_e('Call us', 'premiumhomes'); ?>"><?php echo ph_icon('phone'); ?></a>
    <a class="float-actions__btn float-actions__btn--wa" href="<?php echo esc_url(ph_whatsapp_url()); ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><?php echo ph_icon('whatsapp'); ?></a>
</div>

<dialog class="modal" id="modal-consult" aria-labelledby="modal-consult-title">
    <div class="modal__panel">
        <button type="button" class="modal__close icon-btn" data-close-modal aria-label="<?php esc_attr_e('Close', 'premiumhomes'); ?>"><?php echo ph_icon('close'); ?></button>
        <p class="eyebrow"><?php esc_html_e('Free consultation', 'premiumhomes'); ?></p>
        <h2 id="modal-consult-title"><?php esc_html_e('Book a consultation', 'premiumhomes'); ?></h2>
        <p class="modal__lead"><?php esc_html_e('Leave your number and a property advisor will call you back within one working day.', 'premiumhomes'); ?></p>
        <?php get_template_part('template-parts/lead-form', null, ['id' => 'modal', 'project' => is_singular('project') ? get_the_ID() : 0]); ?>
    </div>
</dialog>

<dialog class="video-modal" id="modal-video" aria-label="<?php esc_attr_e('Video', 'premiumhomes'); ?>" data-video-modal>
    <button type="button" class="lightbox__close icon-btn" data-close-modal aria-label="<?php esc_attr_e('Close', 'premiumhomes'); ?>"><?php echo ph_icon('close'); ?></button>
    <div class="video-modal__frame" data-video-frame></div>
</dialog>

<dialog class="lightbox" data-lightbox aria-label="<?php esc_attr_e('Image viewer', 'premiumhomes'); ?>">
    <button type="button" class="lightbox__close icon-btn" data-lightbox-close aria-label="<?php esc_attr_e('Close', 'premiumhomes'); ?>"><?php echo ph_icon('close'); ?></button>
    <button type="button" class="lightbox__nav lightbox__nav--prev icon-btn" data-lightbox-prev aria-label="<?php esc_attr_e('Previous image', 'premiumhomes'); ?>"><?php echo ph_icon('arrow-left'); ?></button>
    <figure class="lightbox__figure"><img alt="" data-lightbox-img><figcaption data-lightbox-caption></figcaption></figure>
    <button type="button" class="lightbox__nav lightbox__nav--next icon-btn" data-lightbox-next aria-label="<?php esc_attr_e('Next image', 'premiumhomes'); ?>"><?php echo ph_icon('arrow-right'); ?></button>
</dialog>

<?php wp_footer(); ?>
</body>
</html>
