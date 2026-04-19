<?php


/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the web site, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * Localized language
 * * ABSPATH
 *
 * @link https://wordpress.org/support/article/editing-wp-config-php/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'u444959923_UKsU3' );

/** Database username */
define( 'DB_USER', 'u444959923_u0yNu' );

/** Database password */
define( 'DB_PASSWORD', 'y1I69RrFXo' );

/** Database hostname */
define( 'DB_HOST', '127.0.0.1' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',          '%;sjw^SlW#)Q`F|B+.F&_5ecrcZz%QyW}7ijqQ+h8HOB(9__75[^cYMj[D<@dYi2' );
define( 'SECURE_AUTH_KEY',   '+X^~jny612G#P2;UrSks$AMHN|mQ${LxH2(i2KE/{QxTTj~dR|vw]znfc*x]Ljju' );
define( 'LOGGED_IN_KEY',     '3X^zuAE&*NPq!mFZP}T3?B@#OqN02$d>Gp<m>ih`d9Y]{}T*I[*pe-_XS,mp2vAe' );
define( 'NONCE_KEY',         'Z[)4+{_<r:Wbaj?41`r3ksmNG9EtZN9Es=`;sD,6qQfy>4Gwh1iu_8]jl)>PUe= ' );
define( 'AUTH_SALT',         'ieH-;E&/o.BsoDDxrZL4urA_b;(nGL{fAbi>.zzy[54D %8%YZ]fwIS|Siq!%l(]' );
define( 'SECURE_AUTH_SALT',  '][.=LPZ5xH ,l|%k~zNu|xO@x@S5WVAfPHOqQJ}0|3QnGJ lD{*sPO>I0hN2}smy' );
define( 'LOGGED_IN_SALT',    '[e>C(#R)Lb43Jau;>rmD~d7A)i,Rz5 `tA?GRs-L5K^`ZmgkZ|Z8%kw3Ny]Qqpya' );
define( 'NONCE_SALT',        ']?rGKZGmrw{G+#ok9JK[[~5E:-K>:N[0Fn3utI&V ne;5),B.07HV$d-Ae&n~WB+' );
define( 'WP_CACHE_KEY_SALT', 'FscAp2LugTQmn9tC[YY]pl/aO<A3$E,%@+t.eK-SM(R</a05hrGrAgC*)Q-9 z<S' );


/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 */
$table_prefix = 'wp_';


/* Add any custom values between this line and the "stop editing" line. */



/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://wordpress.org/support/article/debugging-in-wordpress/
 */
if ( ! defined( 'WP_DEBUG' ) ) {
	define( 'WP_DEBUG', false );
}

define( 'FS_METHOD', 'direct' );
define( 'COOKIEHASH', 'f59d0589d642868bfab8465c4bf9b480' );
define( 'WP_AUTO_UPDATE_CORE', 'minor' );
/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
