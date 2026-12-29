<?php
// Installiert die Testwebsite. Aufruf: php einrichten.php <web-ordner>
define( 'WP_INSTALLING', true );
$_SERVER['HTTP_HOST'] = '127.0.0.1';
require $argv[1] . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
if ( ! is_blog_installed() ) {
	wp_install( 'Fohlendaten', 'test', 'test@example.org', true, '', 'test-passwort' );
}
if ( ! username_exists( 'ki' ) ) {
	wp_insert_user( array( 'user_login' => 'ki', 'user_pass' => 'ki-passwort', 'user_email' => 'ki@example.org', 'role' => 'administrator' ) );
}
update_option( 'WPLANG', 'de_DE' );
update_option( 'timezone_string', 'Europe/Berlin' );
update_option( 'permalink_structure', '/%postname%/' );
foreach ( array( 'fohlendaten-postfach/fohlendaten-postfach.php', 'datencheck-werkzeuge/datencheck-werkzeuge.php' ) as $plugin ) {
	if ( file_exists( WP_PLUGIN_DIR . '/' . $plugin ) ) {
		$fehler = activate_plugin( $plugin );
		if ( is_wp_error( $fehler ) ) {
			fwrite( STDERR, $fehler->get_error_message() . "\n" );
			exit( 1 );
		}
	}
}
echo "WordPress ", get_bloginfo( 'version' ), " eingerichtet.\n";
