<?php
/**
 * wp-config.php for the live server.
 *
 * 1. Copy this file to the site's root folder as wp-config.php (next to wp-load.php).
 * 2. Fill in the database details from your hosting control panel.
 * 3. Replace every security key with fresh ones from https://api.wordpress.org/secret-key/1.1/salt/
 *
 * Never commit the filled-in copy: wp-config.php is in .gitignore.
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

// ** Live-site settings ** //
define( 'WP_ENVIRONMENT_TYPE', 'production' );
define( 'WP_DEBUG', false );          // never show PHP errors to visitors
define( 'WP_DEBUG_LOG', false );
define( 'WP_DEBUG_DISPLAY', false );
define( 'DISALLOW_FILE_EDIT', true ); // no theme/plugin code editor in the dashboard
define( 'FORCE_SSL_ADMIN', true );    // dashboard and login over HTTPS (needs an SSL certificate)

/* That's all, stop editing! Happy publishing. */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once ABSPATH . 'wp-settings.php';
