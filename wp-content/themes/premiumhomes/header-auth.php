<?php defined('ABSPATH') || exit; ?>
<!doctype html>
<html <?php language_attributes(); ?> data-palette="<?php echo esc_attr(ph_palette()); ?>">
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php ph_palette_head(); ?>
    <?php wp_head(); ?>
</head>
<body <?php body_class('auth-body'); ?>>
<?php wp_body_open(); ?>
<main id="main" class="auth">
    <div class="auth__left">
        <span class="auth__blob auth__blob--1" aria-hidden="true"></span>
        <span class="auth__blob auth__blob--2" aria-hidden="true"></span>
