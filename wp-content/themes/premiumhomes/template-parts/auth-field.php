<?php
/**
 * One input with an icon (login/register style). Args: name, label, type, icon, placeholder, value, autocomplete, required.
 */
defined('ABSPATH') || exit;

$a = wp_parse_args($args ?? [], ['name' => '', 'label' => '', 'type' => 'text', 'icon' => 'user', 'placeholder' => '', 'value' => '', 'autocomplete' => 'off', 'required' => true]);
$id = 'auth-' . $a['name'];
?>
<div class="auth-field">
    <label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($a['label']); ?></label>
    <div class="auth-field__box">
        <span class="auth-field__icon"><?php echo ph_icon($a['icon']); ?></span>
        <input id="<?php echo esc_attr($id); ?>" name="<?php echo esc_attr($a['name']); ?>" type="<?php echo esc_attr($a['type']); ?>" value="<?php echo esc_attr($a['value']); ?>" placeholder="<?php echo esc_attr($a['placeholder']); ?>" autocomplete="<?php echo esc_attr($a['autocomplete']); ?>" <?php echo $a['required'] ? 'required' : ''; ?> <?php echo $a['type'] === 'password' ? 'minlength="8"' : ''; ?>>
        <?php if ($a['type'] === 'password') : ?>
            <button type="button" class="auth-field__eye" data-toggle-password aria-label="<?php esc_attr_e('Show password', 'premiumhomes'); ?>" aria-pressed="false"><?php echo ph_icon('eye'); ?></button>
        <?php endif; ?>
    </div>
</div>
