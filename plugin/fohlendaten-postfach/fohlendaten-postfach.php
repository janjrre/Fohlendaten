<?php
/**
 * Plugin Name:       Fohlendaten Postfach
 * Description:       E-Mails des Blogs direkt in WordPress lesen, beantworten und schreiben. Die Mails bleiben beim Mailanbieter, in WordPress wird keine gespeichert.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            Fohlendaten
 * License:           GPL-2.0-or-later
 * Text Domain:       fohlendaten-postfach
 * Update URI:        false
 */

defined( 'ABSPATH' ) || exit;

define( 'FDP_VERSION', '1.0.0' );
define( 'FDP_DIR', plugin_dir_path( __FILE__ ) );
define( 'FDP_URL', plugin_dir_url( __FILE__ ) );
define( 'FDP_SEITE', 'fohlendaten-postfach' );

require_once FDP_DIR . 'inc/tresor.php';

// Alles Weitere wird nur in der Verwaltung gebraucht. Es gibt bewusst keine REST-Route,
// keinen WP-CLI-Befehl und keine „Ability“, über die ein KI-Zugang an die Mails käme.
if ( is_admin() ) {
	require_once FDP_DIR . 'inc/imap.php';
	require_once FDP_DIR . 'inc/nachricht.php';
	require_once FDP_DIR . 'inc/postfach.php';
	require_once FDP_DIR . 'inc/versand.php';
	require_once FDP_DIR . 'inc/ansichten.php';
	require_once FDP_DIR . 'inc/seite.php';
}

register_activation_hook( __FILE__, 'fdp_aktivieren' );
function fdp_aktivieren() {
	require_once FDP_DIR . 'inc/imap.php';
	require_once FDP_DIR . 'inc/postfach.php';
	fdp_ports_pruefen( FDP_IMAP_HOST, FDP_SMTP_HOST );
}
