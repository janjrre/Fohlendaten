<?php
/**
 * Baut daten/vompunkt.json: die verschossenen Elfmeter in der Bundesliga und wie oft die Gegner vom Punkt trafen.
 *
 * Aufruf: php -d memory_limit=768M werkzeuge/vompunkt.php /pfad/zu/wordpress
 *
 * „fehl“: Spielzeit, Anstoß, Schütze, Minute, 1 wenn er für Gladbach schoss, 1 wenn er in derselben Minute doch noch traf,
 *         Gegner, 1 wenn zu Hause, Tore, Gegentore, Kurzname des Spielzettels. Nur die Bundesliga und nur bis 1998/99, weiter reicht die RSSSF nicht.
 * „gegner“: Spielzeit => verwandelte Elfmeter der Gegner in der Liga. Die laufende Spielzeit fehlt, die zählt die Seite selbst.
 * Die verwandelten für Gladbach stehen schon in der Torliste (dct_tor_liste()).
 */
if ( empty( $argv[1] ) ) {
	exit( "Aufruf: php werkzeuge/vompunkt.php /pfad/zu/wordpress\n" );
}
$_SERVER['HTTP_HOST'] = '127.0.0.1';
require $argv[1] . '/wp-load.php';

$fehl   = array();
$gegner = array();
foreach ( dct_profil_zeiten() as $p ) {
	$jahr = (int) $p['jahr'];
	if ( $jahr < 1965 || $p['neu'] ) {
		continue;
	}
	$gegner[ $jahr ] = 0;
	foreach ( dct_zettel_frueher( $jahr, true ) as $kurz => $z ) {
		if ( $z['pokal'] ) {
			continue;
		}
		$lauf             = (array) ( $z['lauf'] ?? dct_zettel_tisch( $z )['lauf'] ?? array() );
		$gegner[ $jahr ] += count( array_filter( $lauf, fn( $t ) => 'Elfmeter' === $t[4] && (bool) $t[2] !== (bool) $z['heim'] ) );
		$wir              = $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] );
		foreach ( $z['verschossen'] as list( $min, $uns, $wer ) ) {
			$doch   = (bool) array_filter( $lauf, fn( $t ) => $t[0] === $min && $t[3] === $wer && 'Eigentor' !== $t[4] );
			$fehl[] = array( $jahr, $z['zeit'], $wer, $min, (int) $uns, (int) $doch, $z['gegner'], (int) $z['heim'], $wir[0], $wir[1], (string) $kurz );
		}
	}
}
usort( $fehl, fn( $a, $b ) => array( $a[1], $a[3] ) <=> array( $b[1], $b[3] ) );
$zeile = fn( $x ) => json_encode( $x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
$text  = "{\"gegner\":" . $zeile( $gegner ) . ",\n\"fehl\":[\n" . implode( ",\n", array_map( $zeile, $fehl ) ) . "\n]}\n";
file_put_contents( __DIR__ . '/../theme/datencheck-theme/daten/vompunkt.json', $text );
$uns = count( array_filter( $fehl, fn( $f ) => $f[4] ) );
echo "Verschossen: Gladbach $uns, Gegner " . ( count( $fehl ) - $uns ) . '. Gegner verwandelt: ' . array_sum( $gegner ) . ' in ' . count( $gegner ) . " Spielzeiten\n";
