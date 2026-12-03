<?php
defined('ABSPATH') || exit;

$state = $GLOBALS['ph_auth'] ?? ['errors' => [], 'notice' => ''];
$extra = $args['notice'] ?? '';
?>
<?php if (!empty($state['errors'])) : ?>
    <div class="auth-msg auth-msg--error" role="alert">
        <?php foreach ($state['errors'] as $e) : ?><p><?php echo esc_html($e); ?></p><?php endforeach; ?>
    </div>
<?php endif; ?>
<?php if (!empty($state['notice']) || $extra) : ?>
    <div class="auth-msg auth-msg--ok" role="status"><p><?php echo esc_html($state['notice'] ?: $extra); ?></p></div>
<?php endif; ?>
