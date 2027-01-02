<?php
/**
 * Schreibt die Gegentore der letzten Monate fest in daten/gegenspieler.json. Einmal im Jahr, nach der Saison.
 *
 * Aufruf: php werkzeuge/gegenspieler.php /pfad/zu/wordpress
 *
 * Die Seite „Ihr schon wieder“ zählt neue Tore von selbst mit, kennt aus den Spielzetteln aber oft nur „P. Schick“. Wer schon einmal traf,
 * bekommt seinen vollen Namen, auch wer schon unter „namen“ steht. Alle anderen listet dieses Programm auf: Den vollen Namen bitte danach in der Datei eintragen.
 * Erst laufen lassen, wenn die Spielzeit in daten/zettel.json steht (werkzeuge/saisonende.sh), sonst führen die Links ins Leere.
 */
if ( empty( $argv[1] ) ) {
	exit( "Aufruf: php werkzeuge/gegenspieler.php /pfad/zu/wordpress\n" );
}
$_SERVER['HTTP_HOST'] = '127.0.0.1';
require $argv[1] . '/wp-load.php';

$datei = dirname( __DIR__ ) . '/theme/datencheck-theme/daten/gegenspieler.json';
$alt   = json_decode( (string) file_get_contents( $datei ), true );
$neu   = dct_striche();
$leute = array();
foreach ( $neu['leute'] as $name => $tore ) {
	$leute[] = array( $name, array_merge( ...$tore ) );
}
$bis = max( array( (int) $alt['bis'], ...array_column( $neu['spiele'], 0 ) ) );
file_put_contents( $datei, json_encode( array( 'bis' => $bis, 'namen' => (object) $alt['namen'], 'spiele' => $neu['spiele'], 'leute' => $leute ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
$da    = array_column( $alt['leute'], 0 );
$offen = array_values( array_filter( array_column( $leute, 0 ), fn( $n ) => ! in_array( $n, $da, true ) ) );
echo count( $neu['spiele'] ) - count( $alt['spiele'] ), ' Spiele mit Gegentoren neu, ', count( $leute ), " Spieler in der Datei.\n";
echo $offen ? 'Neu in der Liste, bitte den vollen Namen prüfen: ' . implode( ', ', $offen ) . "\n" : "Kein neuer Name.\n";
