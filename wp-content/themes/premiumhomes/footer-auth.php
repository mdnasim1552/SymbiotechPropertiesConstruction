<?php defined('ABSPATH') || exit;

// Right-hand panel (desktop): which text to show is set by the page template.
$panel = $GLOBALS['ph_auth_panel'] ?? 'login';
$panels = [
    'login' => [
        __('Welcome to The Premium Homes!', 'premiumhomes'),
        __('Access your dashboard to manage your properties and investments', 'premiumhomes'),
        [
            [__('Secure Authentication', 'premiumhomes'), __('Your data is protected with industry-standard encryption', 'premiumhomes')],
            [__('Easy Access', 'premiumhomes'), __('Sign in once and access all features seamlessly', 'premiumhomes')],
            [__('24/7 Support', 'premiumhomes'), __('Our team is always here to help you', 'premiumhomes')],
        ],
    ],
    'register' => [
        __('Join The Premium Homes!', 'premiumhomes'),
        __('Start your journey towards finding your dream luxury property and smart investments.', 'premiumhomes'),
        [
            [__('Personalized Member Dashboard', 'premiumhomes'), __('Save favorite apartments and track your inquiries effortlessly', 'premiumhomes')],
            [__('Secure Account', 'premiumhomes'), __('Your password is encrypted and your details stay private', 'premiumhomes')],
            [__('Dedicated Support', 'premiumhomes'), __('Direct assistance from our dedicated real estate advisors', 'premiumhomes')],
        ],
    ],
];
[$title, $text, $points] = $panels[$panel] ?? $panels['login'];
?>
    </div>
    <aside class="auth-panel" aria-hidden="true">
        <div class="auth-panel__inner">
            <h2><?php echo esc_html($title); ?></h2>
            <p><?php echo esc_html($text); ?></p>
            <ul>
                <?php foreach ($points as [$h, $d]) : ?>
                    <li><strong><?php echo esc_html($h); ?></strong><span><?php echo esc_html($d); ?></span></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </aside>
</main>
<div class="float-actions">
    <a class="float-actions__btn float-actions__btn--mail" href="mailto:<?php echo esc_attr(ph_opt('ph_email')); ?>" aria-label="<?php esc_attr_e('Email', 'premiumhomes'); ?>"><?php echo ph_icon('mail'); ?></a>
    <a class="float-actions__btn float-actions__btn--call" href="<?php echo esc_attr(ph_tel(ph_opt('ph_phone'))); ?>" aria-label="<?php esc_attr_e('Call us', 'premiumhomes'); ?>"><?php echo ph_icon('phone'); ?></a>
    <a class="float-actions__btn float-actions__btn--wa" href="<?php echo esc_url(ph_whatsapp_url()); ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><?php echo ph_icon('whatsapp'); ?></a>
</div>
<?php wp_footer(); ?>
</body>
</html>
