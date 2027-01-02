<?php
/**
 * Gibt alle gespielten Partien mit Tag und Stadt als JSON aus, für werkzeuge/wetter.py.
 *
 * Aufruf: php werkzeuge/wetter.php <Ordner einer WordPress-Seite mit diesem Theme> > spiele.json
 */
$_SERVER['HTTP_HOST'] = '127.0.0.1';
require rtrim( $argv[1] ?? '', '/' ) . '/wp-load.php';
$stadien = json_decode( (string) file_get_contents( get_template_directory() . '/daten/stadien.json' ), true );
$karte   = dct_karte();
$aus     = array();
foreach ( array_merge( dct_alle_spiele(), dct_pokal(), dct_extraspiele() ) as $s ) {
	$stadt = $s['ort'] ?? '';
	if ( ! ( $s['sicher'] ?? true ) ) {
		continue; // Der genaue Tag ist nicht bekannt.
	}
	if ( ! isset( $karte['orte'][ $stadt ] ) ) {
		$stadt = 1 === (int) $s['heim'] ? 'Mönchengladbach' : ( $karte['vereine'][ $s['gegner'] ] ?? $s['gegner'] );
	}
	$aus[] = array( dct_tag( $s['datum'] ), $stadt, $stadien['neutral'][ dct_tag( $s['datum'] ) ] ?? '' );
}
echo wp_json_encode( $aus, JSON_UNESCAPED_UNICODE );
