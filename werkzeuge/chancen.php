<?php
/**
 * Wie standen die Chancen vor jedem Bundesligaspiel Gladbachs seit 1965? Für „Gladbachs größte Überraschungen“.
 *
 *   python3 werkzeuge/chancen.py quellordner zielordner
 *   php werkzeuge/chancen.php zielordner/liga.json
 *
 * Gerechnet wird mit demselben Code wie auf der Website und nur mit dem, was am Abend vorher feststand: die Tore dieser Saison
 * bis zum Vortag und die der vorigen. Das Ergebnis steht in theme/datencheck-theme/daten/chancen.json: je Spielzeit Sieg und
 * Niederlage in Promille, in der Reihenfolge von alle-spiele.json. „stufen“ prüft die Rechnung an der ganzen Liga: Mannschaften
 * mit 0 bis 9, 10 bis 19 … Prozent, erwartete und echte Siege.
 */
define( 'ABSPATH', __DIR__ );
const DCT_VEREIN = 87;
$theme = dirname( __DIR__ ) . '/theme/datencheck-theme';
function dct_punkte( $a, $b ) {
	return $a > $b ? 3 : ( $a === $b ? 1 : 0 );
}
function add_action() {}
function add_filter() {}
require $theme . '/inc/prognose.php';
require $theme . '/inc/vorschau-spiel.php';

$liga    = json_decode( file_get_contents( $argv[1] ?? '' ), true );
$archiv  = json_decode( file_get_contents( $theme . '/daten/alle-spiele.json' ), true );
$stufen  = array_fill( 0, 10, array( 0, 0, 0 ) );
$wir     = array();
$verlust = 0;
$alle    = 0;
foreach ( $liga as $jahr => $liste ) {
	if ( ! isset( $liga[ $jahr - 1 ] ) || $jahr < 1965 ) {
		continue;
	}
	$kurz  = fn( $s ) => array_slice( $s, 1 );
	$basis = dct_prognose_basis_aus( array_map( $kurz, $liga[ $jahr - 1 ] ) );
	$ids   = array_values( array_unique( array_column( $liste, 1 ) ) );
	sort( $ids );
	foreach ( array_unique( array_column( $liste, 0 ) ) as $tag ) {
		$heute = array_values( array_filter( $liste, fn( $s ) => $s[0] === $tag ) );
		$tore  = dct_prognose_tore( $ids, array_values( array_map( $kurz, array_filter( $liste, fn( $s ) => $s[0] < $tag ) ) ), array_map( $kurz, $heute ), $basis );
		foreach ( $heute as $i => $s ) {
			$c        = dct_spiel_chancen( ...$tore[ $i ] );
			$aus      = $s[3] > $s[4] ? 0 : ( $s[3] === $s[4] ? 1 : 2 );
			$verlust -= log( $c[ $aus ] );
			++$alle;
			foreach ( array( 0, 2 ) as $wer ) {
				$k = min( 9, (int) floor( round( 100 * $c[ $wer ] ) / 10 ) );
				++$stufen[ $k ][0];
				$stufen[ $k ][1] += $c[ $wer ];
				$stufen[ $k ][2] += (int) ( $aus === $wer );
			}
			if ( in_array( 'Gladbach', array( $s[1], $s[2] ), true ) ) {
				$heim = 'Gladbach' === $s[1];

				$wir[ $jahr ][ $heim . '|' . ( $heim ? $s[2] : $s[1] ) ] = array( (int) round( 1000 * $c[ $heim ? 0 : 2 ] ), (int) round( 1000 * $c[ $heim ? 2 : 0 ] ), ...( $heim ? array( $s[3], $s[4] ) : array( $s[4], $s[3] ) ) );
			}
		}
	}
}
// In die Reihenfolge des Archivs bringen, dabei jedes Ergebnis vergleichen.
$spiele = array();
foreach ( $archiv['spiele'] as $z ) {
	$d      = abs( $z[0] );
	$jahr   = intdiv( $d, 10000 ) - (int) ( $d % 10000 < 701 );
	$gegner = str_replace( 'Meiderich', 'Duisburg', $archiv['gegner'][ $z[2] ] );
	if ( ! isset( $wir[ $jahr ] ) ) {
		continue;
	}
	$c = $wir[ $jahr ][ (bool) $z[1] . '|' . $gegner ] ?? null;
	if ( ! $c || $c[2] !== $z[3] || $c[3] !== $z[4] ) {
		fwrite( STDERR, "Passt nicht: $d $gegner\n" );
		exit( 1 );
	}
	$spiele[ $jahr ][] = array( $c[0], $c[1] );
}
printf( "%d Spiele der Liga, Log-Verlust %.4f. Gladbach: %d Spiele in %d Spielzeiten\n", $alle, $verlust / $alle, array_sum( array_map( 'count', $spiele ) ), count( $spiele ) );
foreach ( $stufen as $k => $s ) {
	printf( "%2d bis %2d: %5d Mannschaften, erwartet %.1f, echt %.1f\n", $k * 10, $k * 10 + 9, $s[0], 100 * $s[1] / $s[0], 100 * $s[2] / $s[0] );
}
file_put_contents( $theme . '/daten/chancen.json', json_encode( array( 'spiele' => $spiele, 'liga' => $alle, 'stufen' => array_map( fn( $s ) => array( $s[0], round( $s[1], 1 ), $s[2] ), $stufen ) ) ) . "\n" );
