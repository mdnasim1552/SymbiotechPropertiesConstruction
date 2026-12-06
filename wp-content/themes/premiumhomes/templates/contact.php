<?php
/**
 * Template Name: Contact
 *
 * Offices and departments are edited in the "Contact page sections" box on this page.
 */
defined('ABSPATH') || exit;

get_header();

while (have_posts()) : the_post();
    $split   = fn(string $line) => array_map('trim', explode('|', $line));
    $offices = array_values(array_filter(array_map($split, ph_lines('ph_offices')), fn($o) => $o[0] !== ''));
    $depts   = array_values(array_filter(array_map($split, ph_lines('ph_departments')), fn($d) => $d[0] !== ''));
    if (!$offices) {
        $offices = [[__('Head office', 'premiumhomes'), ph_opt('ph_address'), ph_opt('ph_phone'), ph_opt('ph_email'), ph_opt('ph_hours')]];
    }
    $title    = ph_meta('ph_contact_title') ?: get_the_title();
    $title_hl = ph_meta('ph_contact_title_hl');
    ?>
    <section class="section contact-page">
        <div class="container">
            <div class="center-head center-head--team">
                <h1><?php echo esc_html($title); ?><?php if ($title_hl) : ?> <span><?php echo esc_html($title_hl); ?></span><?php endif; ?></h1>
                <?php if (ph_meta('ph_contact_text')) : ?><p><?php echo esc_html(ph_meta('ph_contact_text')); ?></p><?php endif; ?>
            </div>

            <div class="contact2">
                <div class="contact2__left">
                    <div class="green-card" id="enquiry">
                        <h2><?php esc_html_e('Send Us a Message', 'premiumhomes'); ?></h2>
                        <?php get_template_part('template-parts/lead-form', null, ['id' => 'contact', 'variant' => 'contact', 'button' => __('Send Message', 'premiumhomes')]); ?>
                    </div>
                </div>

                <div class="contact2__right" data-office-tabs>
                    <?php if (count($offices) > 1) : ?>
                        <div class="office-tabs" role="tablist">
                            <?php foreach ($offices as $i => $o) : ?>
                                <button type="button" class="office-tabs__btn<?php echo $i === 0 ? ' is-active' : ''; ?>" role="tab" aria-selected="<?php echo $i === 0 ? 'true' : 'false'; ?>" data-office="<?php echo (int) $i; ?>"><?php echo esc_html($o[0]); ?></button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php foreach ($offices as $i => $o) :
                        [$name, $addr, $phone, $email, $hours] = array_pad($o, 5, ''); ?>
                        <div class="office" data-office-panel="<?php echo (int) $i; ?>" <?php echo $i ? 'hidden' : ''; ?>>
                            <div class="info-card">
                                <span class="info-card__icon"><?php echo ph_icon('pin'); ?></span>
                                <div><h3><?php echo esc_html($name); ?></h3><p><?php echo esc_html($addr); ?></p></div>
                            </div>
                            <?php if ($phone) : ?>
                                <div class="info-card">
                                    <span class="info-card__icon"><?php echo ph_icon('phone'); ?></span>
                                    <div><h3><?php esc_html_e('Phone Number', 'premiumhomes'); ?></h3><p><a href="<?php echo esc_attr(ph_tel($phone)); ?>"><?php echo esc_html($phone); ?></a></p></div>
                                </div>
                            <?php endif; ?>
                            <?php if ($email) : ?>
                                <div class="info-card">
                                    <span class="info-card__icon"><?php echo ph_icon('mail'); ?></span>
                                    <div><h3><?php esc_html_e('Email Address', 'premiumhomes'); ?></h3><p><a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a></p></div>
                                </div>
                            <?php endif; ?>
                            <?php if ($hours) : ?>
                                <div class="info-card">
                                    <span class="info-card__icon"><?php echo ph_icon('clock'); ?></span>
                                    <div><h3><?php esc_html_e('Business Hours', 'premiumhomes'); ?></h3>
                                        <?php foreach (array_filter(array_map('trim', explode(';', $hours))) as $h) : ?><p><?php echo esc_html($h); ?></p><?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <?php if ($depts) : ?>
        <section class="section section--tight">
            <div class="container">
                <div class="center-head center-head--team">
                    <?php // Editable in Pages → Contact → "Contact page sections"; empty fields use the default (translated) text. ?>
                    <p class="center-head__eyebrow"><?php echo esc_html(ph_meta('ph_dept_eyebrow') ?: __('Departments', 'premiumhomes')); ?></p>
                    <h2><?php echo esc_html(ph_meta('ph_dept_title') ?: __('Reach the Right', 'premiumhomes')); ?> <span><?php echo esc_html(ph_meta('ph_dept_title_hl') ?: __('Department', 'premiumhomes')); ?></span></h2>
                    <p><?php echo esc_html(ph_meta('ph_dept_text') ?: __('Contact the relevant team directly for faster and more personalised assistance.', 'premiumhomes')); ?></p>
                </div>
                <div class="depts">
                    <?php foreach ($depts as $d) :
                        [$dname, $demail, $dphone] = array_pad($d, 3, ''); ?>
                        <div class="dept">
                            <span class="info-card__icon"><?php echo ph_icon('users'); ?></span>
                            <h3><?php echo esc_html($dname); ?></h3>
                            <?php if ($demail) : ?><p><?php echo ph_icon('mail'); ?> <a href="mailto:<?php echo esc_attr($demail); ?>"><?php echo esc_html($demail); ?></a></p><?php endif; ?>
                            <?php if ($dphone) : ?><p><?php echo ph_icon('phone'); ?> <a href="<?php echo esc_attr(ph_tel($dphone)); ?>"><?php echo esc_html($dphone); ?></a></p><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if (get_the_content()) : ?>
        <section class="section section--tight"><div class="container container--narrow prose"><?php the_content(); ?></div></section>
    <?php endif; ?>
<?php endwhile;

get_footer();
