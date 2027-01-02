<?php
/**
 * Plugin Name:       Datencheck-Werkzeuge
 * Description:       Alle eigenen Werkzeuge für den Gladbach-Blog in einem Plugin: Datencheck-Blöcke, Inhaltsverzeichnis, Lesezeit, Lesefortschritt, Spieltagsleiste, SEO, Newsletter, Cookie-Einwilligung, Gastzugänge, Besucherzähler, Sicherheit und Sicherung.
 * Version:           1.10.1
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            Fohlendaten
 * License:           GPL-2.0-or-later
 * Text Domain:       datencheck-werkzeuge
 * Update URI:        false
 */

defined( 'ABSPATH' ) || exit;

define( 'DCW_VERSION', '1.10.1' );
define( 'DCW_DIR', plugin_dir_path( __FILE__ ) );
define( 'DCW_URL', plugin_dir_url( __FILE__ ) );

// Zuerst der Speicher: Liegt die Seite schon fertig da, ist hier Schluss. Der Zähler steht davor, damit er auch diese Aufrufe sieht.
require_once DCW_DIR . 'inc/zaehler.php';
require_once DCW_DIR . 'inc/speicher.php';
dcw_zl_anfang();
dcw_sp_ausliefern();

require_once DCW_DIR . 'inc/helpers.php';
require_once DCW_DIR . 'inc/blocks.php';
require_once DCW_DIR . 'inc/diagramm.php';
require_once DCW_DIR . 'inc/inhalt.php';
require_once DCW_DIR . 'inc/spieltag.php';
require_once DCW_DIR . 'inc/seo.php';
require_once DCW_DIR . 'inc/name.php';
require_once DCW_DIR . 'inc/ki.php';
require_once DCW_DIR . 'inc/newsletter.php';
require_once DCW_DIR . 'inc/kommentare.php';
require_once DCW_DIR . 'inc/einwilligung.php';
require_once DCW_DIR . 'inc/schutz.php';
require_once DCW_DIR . 'inc/sicherung.php';
require_once DCW_DIR . 'inc/aufraeumen.php';
require_once DCW_DIR . 'inc/zeitplaner.php';
require_once DCW_DIR . 'inc/start.php';
require_once DCW_DIR . 'inc/gaeste.php';
if ( is_admin() ) {
	require_once DCW_DIR . 'inc/gaeste-seite.php';
	require_once DCW_DIR . 'inc/zaehler-seite.php';
}

/**
 * Formate als Kategorien anlegen, wenn das Plugin aktiviert wird.
 */
register_activation_hook( __FILE__, 'dcw_aktivieren' );
function dcw_aktivieren() {
	foreach ( dcw_formate() as $slug => $name ) {
		if ( ! term_exists( $slug, 'category' ) ) {
			wp_insert_term( $name, 'category', array( 'slug' => $slug ) );
		}
	}
	dcw_sz_uploads_sperren();
	dcw_sg_ordner();
}

register_deactivation_hook( __FILE__, function () {
	foreach ( array( 'dcw_sz_taeglich', 'dcw_sg_taeglich', 'dcw_sg_woechentlich', 'dcw_af_taeglich', 'dcw_in_taeglich', 'dcw_in_lauf', 'dcw_nl_lauf' ) as $hook ) {
		wp_clear_scheduled_hook( $hook );
	}
} );

add_action( 'wp_enqueue_scripts', 'dcw_frontend_assets' );
function dcw_frontend_assets() {
	wp_enqueue_style( 'dcw-frontend', DCW_URL . 'assets/frontend.css', array(), DCW_VERSION );
	if ( is_singular( 'post' ) ) {
		wp_enqueue_script( 'dcw-frontend', DCW_URL . 'assets/frontend.js', array(), DCW_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
}
