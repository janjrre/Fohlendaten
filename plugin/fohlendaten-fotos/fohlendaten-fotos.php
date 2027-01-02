<?php
/**
 * Plugin Name:       Fohlendaten Fotos
 * Description:       Freie Fotos zu Spielern, Spielen und Stadien mit Urheber, Lizenz und Quelle. Das Theme „Datencheck“ zeigt sie dort, wo sie hingehören. Ohne das Plugin fehlen nur diese Bilder.
 * Version:           1.8.17
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            Fohlendaten
 * License:           GPL-2.0-or-later (Code), die Fotos haben eigene Lizenzen, siehe fotos.json
 * Update URI:        false
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'dct_fotolager', fn( $ordner ) => $ordner + array( plugin_dir_path( __FILE__ ) => plugin_dir_url( __FILE__ ) ) );
