<?php
/**
 * wp-config.php for the live server.
 *
 * package.ps1 writes this template to premiumhomes-deploy\wp-config.php with the live
 * address already filled in. First time on a new server:
 * 1. Fill in the database details from your hosting control panel.
 * 2. Replace every security key with fresh ones from https://api.wordpress.org/secret-key/1.1/salt/
 * 3. Upload it to the site's root folder (next to wp-load.php) as wp-config.php.
 * After that, leave the server's copy in place: later uploads don't include wp-config.php.
 *
 * Never commit a filled-in copy: wp-config.php is in .gitignore.
 */

// ** Database settings – from your hosting control panel ** //
define( 'DB_NAME', 'database_name_here' );
define( 'DB_USER', 'username_here' );
define( 'DB_PASSWORD', 'password_here' );
define( 'DB_HOST', 'localhost' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

// ** Security keys – replace all of these ** //
define( 'AUTH_KEY',          'put your unique phrase here' );
define( 'SECURE_AUTH_KEY',   'put your unique phrase here' );
define( 'LOGGED_IN_KEY',     'put your unique phrase here' );
define( 'NONCE_KEY',         'put your unique phrase here' );
define( 'AUTH_SALT',         'put your unique phrase here' );
define( 'SECURE_AUTH_SALT',  'put your unique phrase here' );
define( 'LOGGED_IN_SALT',    'put your unique phrase here' );
define( 'NONCE_SALT',        'put your unique phrase here' );
define( 'WP_CACHE_KEY_SALT', 'put your unique phrase here' );

$table_prefix = 'wp_';

// ** Site address: always this one, whatever the imported database says ** //
define( 'WP_HOME', '__SITE_URL__' );
define( 'WP_SITEURL', '__SITE_URL__' );

// ** Live-site settings ** //
define( 'WP_ENVIRONMENT_TYPE', 'production' );
define( 'WP_DEBUG', false );          // never show PHP errors to visitors
define( 'WP_DEBUG_LOG', false );
define( 'WP_DEBUG_DISPLAY', false );
define( 'WP_CACHE', false );
define( 'DISALLOW_FILE_EDIT', true ); // no theme/plugin code editor in the dashboard
define( 'FORCE_SSL_ADMIN', __FORCE_SSL__ );   // true only when the site address is https://

/* That's all, stop editing! Happy publishing. */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once ABSPATH . 'wp-settings.php';
