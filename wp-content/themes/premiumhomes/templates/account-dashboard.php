<?php
/**
 * Template Name: Account – My Account
 *
 * Member Portal (same sections as dpremiumhomes.com/user/dashboard):
 * Overview, Saved Properties, Explore Projects, Support & Inquiries — plus Account Settings.
 */
defined('ABSPATH') || exit;

$user    = get_userdata(get_current_user_id()); // fresh copy, so a just-saved profile shows immediately
$phone   = (string) get_user_meta($user->ID, 'ph_phone', true);
$saved   = array_values(array_unique(array_filter(array_map('ph_tr_id', array_map('absint', (array) get_user_meta($user->ID, 'ph_wishlist', true))))));
$saved_posts = $saved ? get_posts(['post_type' => 'project', 'post__in' => $saved, 'orderby' => 'post__in', 'posts_per_page' => count($saved), 'lang' => '']) : [];
$explore = get_posts(['post_type' => 'project', 'posts_per_page' => 9, 'orderby' => ['menu_order' => 'ASC'], 'tax_query' => [['taxonomy' => 'project_status', 'field' => 'slug', 'terms' => ['ongoing', 'ongoing-bn', 'upcoming', 'upcoming-bn']]]]);
$ongoing_count = 0;
foreach (get_terms(['taxonomy' => 'project_status', 'hide_empty' => true]) as $t) {
    if (ph_term_key($t) === 'ongoing') {
        $ongoing_count += (int) $t->count;
    }
}
$leads   = ph_customer_leads($user);
$labels  = ph_lead_statuses();
$welcome = isset($_GET['welcome']); // phpcs:ignore
$state   = $GLOBALS['ph_auth'] ?? [];
$tab     = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : ''; // phpcs:ignore
if (!empty($_POST['ph_action'])) { // phpcs:ignore -- after saving settings, stay on that tab
    $tab = 'settings';
}
$tabs = [
    'overview' => ['layers', __('Overview', 'premiumhomes')],
    'saved'    => ['heart', __('Saved Properties', 'premiumhomes')],
    'explore'  => ['building', __('Explore Projects', 'premiumhomes')],
    'support'  => ['phone', __('Support & Inquiries', 'premiumhomes')],
    'settings' => ['user', __('Account Settings', 'premiumhomes')],
];
if (!isset($tabs[$tab])) {
    $tab = 'overview';
}

/** Small project row used in Overview, Saved Properties and Explore Projects. */
$card = function (WP_Post $p, bool $removable = false, string $cta = '') {
    $loc = ph_first_term('project_location', $p->ID);
    $img = get_the_post_thumbnail_url($p, 'ph-card');
    ?>
    <article class="mp-card" data-project-id="<?php echo esc_attr($p->ID); ?>">
        <a class="mp-card__media" href="<?php echo esc_url(get_permalink($p)); ?>"><?php echo $img ? '<img src="' . esc_url($img) . '" alt="" loading="lazy">' : ph_thumb($p->ID); ?></a>
        <div class="mp-card__body">
            <h3><a href="<?php echo esc_url(get_permalink($p)); ?>"><?php echo esc_html(get_the_title($p)); ?></a></h3>
            <?php if ($loc) : ?><p><?php echo ph_icon('pin'); ?> <?php echo esc_html($loc->name); ?></p><?php endif; ?>
            <div class="mp-card__actions">
                <a class="link-arrow" href="<?php echo esc_url(get_permalink($p)); ?>"><?php echo esc_html($cta ?: __('View Details', 'premiumhomes')); ?> <?php echo ph_icon('arrow-right'); ?></a>
                <?php if ($removable) : ?>
                    <button type="button" class="mp-card__remove" data-wish-remove="<?php echo esc_attr($p->ID); ?>" aria-label="<?php esc_attr_e('Remove from saved', 'premiumhomes'); ?>"><?php esc_html_e('Remove', 'premiumhomes'); ?></button>
                <?php endif; ?>
            </div>
        </div>
    </article>
    <?php
};
get_header();
?>
<section class="mp" data-mp>
    <div class="container mp__layout">
        <aside class="mp-side">
            <div class="mp-side__head">
                <p class="mp-side__eyebrow"><?php esc_html_e('Member Portal', 'premiumhomes'); ?></p>
                <span class="mp-side__avatar" aria-hidden="true"><?php echo esc_html(mb_strtoupper(mb_substr($user->display_name, 0, 1))); ?></span>
                <h2><?php echo esc_html($user->display_name); ?></h2>
                <span class="mp-badge"><?php echo ph_icon('check'); ?> <?php esc_html_e('Registered Member', 'premiumhomes'); ?></span>
                <ul class="mp-side__contact">
                    <li><strong><?php esc_html_e('Email:', 'premiumhomes'); ?></strong> <?php echo esc_html($user->user_email); ?></li>
                    <?php if ($phone) : ?><li><strong><?php esc_html_e('Phone:', 'premiumhomes'); ?></strong> <?php echo esc_html($phone); ?></li><?php endif; ?>
                </ul>
            </div>
            <nav class="mp-nav" aria-label="<?php esc_attr_e('Navigation', 'premiumhomes'); ?>">
                <?php foreach ($tabs as $key => [$icon, $label]) : ?>
                    <a href="<?php echo esc_url(add_query_arg('tab', $key, get_permalink())); ?>" class="mp-nav__item<?php echo $key === $tab ? ' is-active' : ''; ?>" data-mp-tab="<?php echo esc_attr($key); ?>" <?php echo $key === $tab ? 'aria-current="page"' : ''; ?>>
                        <?php echo ph_icon($icon); ?> <span><?php echo esc_html($label); ?></span>
                        <?php if ($key === 'saved') : ?><span class="mp-nav__count" data-mp-saved-count><?php echo esc_html(ph_num(count($saved_posts))); ?></span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
                <a href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>" class="mp-nav__item mp-nav__item--logout"><?php echo ph_icon('logout'); ?> <span><?php esc_html_e('Logout', 'premiumhomes'); ?></span></a>
            </nav>
        </aside>

        <div class="mp-main">
            <?php if ($welcome) : ?>
                <div class="auth-msg auth-msg--ok" role="status"><p><?php esc_html_e('Your account has been created. Welcome!', 'premiumhomes'); ?></p></div>
            <?php endif; ?>

            <!-- Overview -->
            <section class="mp-panel" data-mp-panel="overview" <?php echo $tab === 'overview' ? '' : 'hidden'; ?>>
                <div class="mp-hello">
                    <div>
                        <h1><?php echo esc_html(sprintf(__('Welcome, %s', 'premiumhomes'), $user->display_name)); ?></h1>
                        <p><?php esc_html_e('Manage your saved properties and stay updated on our projects.', 'premiumhomes'); ?></p>
                    </div>
                    <button type="button" class="btn btn--white" data-open-modal="consult"><?php esc_html_e('Become an Onboarded Client', 'premiumhomes'); ?></button>
                </div>
                <ul class="mp-stats">
                    <li><span class="mp-stats__icon mp-stats__icon--1"><?php echo ph_icon('heart'); ?></span><div><small><?php esc_html_e('Saved Properties', 'premiumhomes'); ?></small><strong data-mp-saved-count><?php echo esc_html(ph_num(count($saved_posts))); ?></strong></div></li>
                    <li><span class="mp-stats__icon mp-stats__icon--2"><?php echo ph_icon('building'); ?></span><div><small><?php esc_html_e('Ongoing Projects', 'premiumhomes'); ?></small><strong><?php echo esc_html(ph_num($ongoing_count)); ?></strong></div></li>
                    <li><span class="mp-stats__icon mp-stats__icon--3"><?php echo ph_icon('shield'); ?></span><div><small><?php esc_html_e('Account Status', 'premiumhomes'); ?></small><strong><?php esc_html_e('Active Member', 'premiumhomes'); ?></strong></div></li>
                </ul>
                <div class="mp-quick">
                    <a class="mp-quick__item" href="<?php echo esc_url(get_post_type_archive_link('project')); ?>">
                        <span class="mp-stats__icon mp-stats__icon--2"><?php echo ph_icon('building'); ?></span>
                        <span><strong><?php esc_html_e('Explore Projects', 'premiumhomes'); ?></strong><small><?php esc_html_e('Discover luxury residential & commercial complexes', 'premiumhomes'); ?></small></span>
                        <?php echo ph_icon('arrow-right'); ?>
                    </a>
                    <?php if (ph_opt('ph_predictor_url')) : ?>
                        <a class="mp-quick__item" href="<?php echo esc_url(ph_opt('ph_predictor_url')); ?>" target="_blank" rel="noopener">
                            <span class="mp-stats__icon mp-stats__icon--3"><?php echo ph_icon('tag'); ?></span>
                            <span><strong><?php echo esc_html(ph_opt('ph_predictor_label')); ?></strong><small><?php esc_html_e('Estimate real-estate market valuation using AI', 'premiumhomes'); ?></small></span>
                            <?php echo ph_icon('arrow-right'); ?>
                        </a>
                    <?php endif; ?>
                </div>
                <div class="mp-box">
                    <div class="mp-box__head">
                        <h2><?php esc_html_e('Saved Properties', 'premiumhomes'); ?></h2>
                        <?php if ($saved_posts) : ?><a href="<?php echo esc_url(add_query_arg('tab', 'saved', get_permalink())); ?>" data-mp-tab="saved" class="link-arrow"><?php echo esc_html(sprintf(__('View all (%s)', 'premiumhomes'), ph_num(count($saved_posts)))); ?> <?php echo ph_icon('arrow-right'); ?></a><?php endif; ?>
                    </div>
                    <?php if ($saved_posts) : ?>
                        <div class="mp-cards"><?php foreach (array_slice($saved_posts, 0, 3) as $p) {
                            $card($p);
                        } ?></div>
                    <?php else : ?>
                        <div class="mp-empty"><?php echo ph_icon('heart'); ?><h3><?php esc_html_e('No saved properties yet', 'premiumhomes'); ?></h3><p><?php esc_html_e('Click the heart icon on any property to save it here for quick review.', 'premiumhomes'); ?></p></div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Saved Properties -->
            <section class="mp-panel" data-mp-panel="saved" <?php echo $tab === 'saved' ? '' : 'hidden'; ?>>
                <div class="mp-box">
                    <div class="mp-box__head">
                        <div><h2><?php esc_html_e('Saved Properties', 'premiumhomes'); ?> <span class="mp-pill" data-mp-saved-count><?php echo esc_html(ph_num(count($saved_posts))); ?></span></h2>
                        <p><?php esc_html_e('Properties you have bookmarked for future consultation or booking.', 'premiumhomes'); ?></p></div>
                    </div>
                    <div class="mp-cards" data-mp-saved-list><?php foreach ($saved_posts as $p) {
                        $card($p, true);
                    } ?></div>
                    <div class="mp-empty" data-mp-saved-empty <?php echo $saved_posts ? 'hidden' : ''; ?>>
                        <?php echo ph_icon('heart'); ?>
                        <h3><?php esc_html_e('Your wishlist is empty', 'premiumhomes'); ?></h3>
                        <p><?php esc_html_e('Find a property you like and tap the heart icon to add it here.', 'premiumhomes'); ?></p>
                        <a class="btn btn--primary" href="<?php echo esc_url(get_post_type_archive_link('project')); ?>"><?php esc_html_e('Browse Projects', 'premiumhomes'); ?></a>
                    </div>
                </div>
            </section>

            <!-- Explore Projects -->
            <section class="mp-panel" data-mp-panel="explore" <?php echo $tab === 'explore' ? '' : 'hidden'; ?>>
                <div class="mp-box">
                    <div class="mp-box__head">
                        <div><h2><?php esc_html_e('Ongoing & Upcoming Projects', 'premiumhomes'); ?></h2>
                        <p><?php esc_html_e('Explore our portfolio of premier commercial & residential buildings.', 'premiumhomes'); ?></p></div>
                        <a class="link-arrow" href="<?php echo esc_url(get_post_type_archive_link('project')); ?>"><?php esc_html_e('View all projects', 'premiumhomes'); ?> <?php echo ph_icon('arrow-right'); ?></a>
                    </div>
                    <div class="mp-cards"><?php foreach ($explore as $p) {
                        $card($p, false, __('Explore Property', 'premiumhomes'));
                    } ?></div>
                </div>
            </section>

            <!-- Support & Inquiries -->
            <section class="mp-panel" data-mp-panel="support" <?php echo $tab === 'support' ? '' : 'hidden'; ?>>
                <div class="mp-support">
                    <h2><?php esc_html_e('Member Support & Consultation', 'premiumhomes'); ?></h2>
                    <p><?php esc_html_e('Our customer relations officers are ready to answer your inquiries.', 'premiumhomes'); ?></p>
                    <div class="mp-support__grid">
                        <a class="mp-support__item" href="<?php echo esc_attr(ph_tel(ph_opt('ph_support_phone'))); ?>">
                            <span class="mp-stats__icon mp-stats__icon--1"><?php echo ph_icon('phone'); ?></span>
                            <span><small><?php esc_html_e('Call us directly for flat bookings and site visits.', 'premiumhomes'); ?></small><strong><?php echo esc_html(ph_opt('ph_support_phone')); ?></strong></span>
                        </a>
                        <div class="mp-support__item">
                            <span class="mp-stats__icon mp-stats__icon--2"><?php echo ph_icon('clock'); ?></span>
                            <span><small><?php esc_html_e('Business Hours', 'premiumhomes'); ?></small><strong><?php echo esc_html(ph_opt('ph_support_hours')); ?></strong></span>
                        </div>
                        <div class="mp-support__item">
                            <span class="mp-stats__icon mp-stats__icon--3"><?php echo ph_icon('pin'); ?></span>
                            <span><small><?php esc_html_e('Head Office', 'premiumhomes'); ?></small><strong><?php echo esc_html(ph_opt('ph_support_office')); ?></strong></span>
                        </div>
                    </div>
                    <div class="btn-row">
                        <button type="button" class="btn btn--white" data-open-modal="consult"><?php esc_html_e('Book a Consultation', 'premiumhomes'); ?></button>
                        <a class="btn btn--ghost-light" href="<?php echo esc_url(ph_page_url('contact')); ?>"><?php esc_html_e('Contact Us', 'premiumhomes'); ?></a>
                    </div>
                </div>
                <div class="mp-box">
                    <div class="mp-box__head"><h2><?php esc_html_e('My enquiries', 'premiumhomes'); ?></h2></div>
                    <?php if ($leads) : ?>
                        <div class="table-wrap">
                            <table class="account-table">
                                <thead><tr><th><?php esc_html_e('Date', 'premiumhomes'); ?></th><th><?php esc_html_e('Project', 'premiumhomes'); ?></th><th><?php esc_html_e('Message', 'premiumhomes'); ?></th><th><?php esc_html_e('Status', 'premiumhomes'); ?></th></tr></thead>
                                <tbody>
                                    <?php foreach ($leads as $l) :
                                        $pid = (int) get_post_meta($l->ID, 'ph_project', true);
                                        $st  = get_post_meta($l->ID, 'ph_status', true) ?: 'new';
                                        $msg = get_post_meta($l->ID, 'ph_type', true) === 'newsletter' ? __('Newsletter subscription', 'premiumhomes') : (get_post_meta($l->ID, 'ph_subject', true) ?: get_post_meta($l->ID, 'ph_message', true)); ?>
                                        <tr>
                                            <td><?php echo esc_html(ph_num(get_the_date('d M Y', $l))); ?></td>
                                            <td><?php echo $pid ? '<a href="' . esc_url(get_permalink(ph_tr_id($pid))) . '">' . esc_html(get_the_title(ph_tr_id($pid))) . '</a>' : '—'; ?></td>
                                            <td><?php echo esc_html(wp_trim_words((string) $msg, 14, '…') ?: '—'); ?></td>
                                            <td><span class="ph-status ph-status--<?php echo esc_attr($st); ?>"><?php echo esc_html($labels[$st] ?? $st); ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else : ?>
                        <p class="account__empty"><?php esc_html_e('You have not sent any enquiries yet.', 'premiumhomes'); ?></p>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Account Settings -->
            <section class="mp-panel" data-mp-panel="settings" <?php echo $tab === 'settings' ? '' : 'hidden'; ?>>
                <?php get_template_part('template-parts/auth-messages'); ?>
                <div class="account__cols">
                    <div class="mp-box">
                        <div class="mp-box__head"><h2><?php esc_html_e('Profile', 'premiumhomes'); ?></h2></div>
                        <form class="lead-form" method="post" action="<?php echo esc_url(add_query_arg('tab', 'settings', get_permalink())); ?>" novalidate>
                            <?php wp_nonce_field('ph_auth_profile', '_ph_auth'); ?>
                            <input type="hidden" name="ph_action" value="profile">
                            <div class="field"><label for="acc-name"><?php esc_html_e('Full Name', 'premiumhomes'); ?></label><input id="acc-name" name="full_name" type="text" value="<?php echo esc_attr($user->display_name); ?>" autocomplete="name" required></div>
                            <div class="field"><label for="acc-email"><?php esc_html_e('Email Address', 'premiumhomes'); ?></label><input id="acc-email" type="email" value="<?php echo esc_attr($user->user_email); ?>" disabled></div>
                            <div class="field"><label for="acc-phone"><?php esc_html_e('Phone Number', 'premiumhomes'); ?></label><input id="acc-phone" name="phone" type="tel" value="<?php echo esc_attr($phone); ?>" autocomplete="tel" required></div>
                            <button type="submit" class="btn btn--primary"><?php esc_html_e('Save changes', 'premiumhomes'); ?></button>
                        </form>
                    </div>
                    <div class="mp-box">
                        <div class="mp-box__head"><h2><?php esc_html_e('Change password', 'premiumhomes'); ?></h2></div>
                        <form class="lead-form" method="post" action="<?php echo esc_url(add_query_arg('tab', 'settings', get_permalink())); ?>" novalidate>
                            <?php wp_nonce_field('ph_auth_password', '_ph_auth'); ?>
                            <input type="hidden" name="ph_action" value="password">
                            <div class="field"><label for="acc-cur"><?php esc_html_e('Current password', 'premiumhomes'); ?></label><input id="acc-cur" name="current" type="password" autocomplete="current-password" required></div>
                            <div class="field"><label for="acc-new"><?php esc_html_e('New password', 'premiumhomes'); ?></label><input id="acc-new" name="password" type="password" minlength="8" autocomplete="new-password" required></div>
                            <button type="submit" class="btn btn--primary"><?php esc_html_e('Change password', 'premiumhomes'); ?></button>
                        </form>
                    </div>
                </div>
            </section>
        </div>
    </div>
</section>
<?php get_footer();
