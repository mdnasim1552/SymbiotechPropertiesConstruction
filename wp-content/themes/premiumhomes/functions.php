<?php
/**
 * Premium Homes theme bootstrap.
 */

defined('ABSPATH') || exit;

define('PH_VER', '1.0.0');
define('PH_DIR', get_template_directory());
define('PH_URI', get_template_directory_uri());

require PH_DIR . '/inc/helpers.php';
require PH_DIR . '/inc/setup.php';
require PH_DIR . '/inc/post-types.php';
require PH_DIR . '/inc/meta-boxes.php';
require PH_DIR . '/inc/leads.php';
require PH_DIR . '/inc/customizer.php';
require PH_DIR . '/inc/i18n.php';
require PH_DIR . '/inc/seo.php';
require PH_DIR . '/inc/accounts.php';
require PH_DIR . '/inc/sections.php';
require PH_DIR . '/inc/menu-visibility.php';
