<?php
/**
 * Probe für die Chancen auf dem Spielzettel: rechnet jedes Ligaspiel seit 2011/12 mit dem Stand vor dem Spieltag und demselben
 * Code wie die Website und zählt, wie oft die Mannschaften mit einer bestimmten Siegchance dann gewonnen haben.
 *
 *   php werkzeuge/spielprobe.php ordner
 *
 * Im Ordner liegen die Spiele von OpenLigaDB als 2010.json, 2011.json … (https://api.openligadb.de/getmatchdata/bl1/2010).
 * Das Ergebnis steht in theme/datencheck-theme/daten/spiel-probe.json: je Stufe Mannschaften, erwartete und echte Siege.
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

$spiele = array();
foreach ( glob( rtrim( $argv[1] ?? '', '/' ) . '/[12][0-9][0-9][0-9].json' ) as $datei ) {
	foreach ( json_decode( file_get_contents( $datei ), true ) as $s ) {
		$ende = array_values( array_filter( $s['matchResults'], fn( $r ) => 2 === $r['resultTypeID'] ) )[0] ?? null;
		if ( $ende ) {
			$spiele[ (int) basename( $datei ) ][] = array( $s['team1']['teamId'], $s['team2']['teamId'], $ende['pointsTeam1'], $ende['pointsTeam2'], $s['group']['groupOrderID'] );
		}
	}
}
ksort( $spiele );
$stufen = array();
$log    = array( 0, 0, 0 );
$grund  = array( 0, 0, 0 );
$jahre  = 0;
foreach ( $spiele as $jahr => $liste ) {
	if ( ! isset( $spiele[ $jahr - 1 ] ) || 306 !== count( $liste ) ) {
		continue;
	}
	++$jahre;
	$basis = dct_prognose_basis_aus( $spiele[ $jahr - 1 ] );
	$ids   = array_values( array_unique( array_column( $liste, 0 ) ) );
	sort( $ids );
	for ( $tag = 1; $tag < 35; $tag++ ) {
		$da    = array_values( array_filter( $liste, fn( $s ) => $s[4] < $tag ) );
		$heute = array_values( array_filter( $liste, fn( $s ) => $s[4] === $tag ) );
		$tore  = dct_prognose_tore( $ids, $da, $heute, $basis );
		foreach ( $heute as $i => $s ) {
			$c   = dct_spiel_chancen( ...$tore[ $i ] );
			$aus = $s[2] > $s[3] ? 0 : ( $s[2] === $s[3] ? 1 : 2 );
			++$grund[ $aus ];
			$log[0] += log( $c[ $aus ] );
			++$log[1];
			$log[2] += $c[ $aus ] >= max( $c ) ? 1 : 0;
			foreach ( array( 0, 2 ) as $wer ) {
				$k = min( 14, (int) floor( $c[ $wer ] * 20 ) );

				$stufen[ $k ]     = $stufen[ $k ] ?? array( 0, 0, 0 );
				$stufen[ $k ][0] += 1;
				$stufen[ $k ][1] += $c[ $wer ];
				$stufen[ $k ][2] += $aus === $wer ? 1 : 0;
			}
		}
	}
}
ksort( $stufen );
$n = array_sum( $grund );
printf( "%d Spielzeiten, %d Spiele. Log-Verlust %.4f, ohne Modell %.4f. Häufigster Ausgang richtig: %.1f %%\n", $jahre, $n, -$log[0] / $log[1], -array_sum( array_map( fn( $g ) => $g * log( $g / $n ), $grund ) ) / $n, 100 * $log[2] / $log[1] );
foreach ( $stufen as $k => $s ) {
	printf( "%2d bis %2d: %4d Mannschaften, erwartet %.1f, echt %.1f\n", $k * 5, $k * 5 + 5, $s[0], 100 * $s[1] / $s[0], 100 * $s[2] / $s[0] );
}
file_put_contents( $theme . '/daten/spiel-probe.json', json_encode( array( 'von' => array_key_first( $spiele ) + 1, 'bis' => array_key_last( $spiele ), 'spiele' => $n, 'stufen' => array_map( fn( $s ) => array( $s[0], round( $s[1], 1 ), $s[2] ), $stufen ) ) ) . "\n" );
