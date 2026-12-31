<?php
/**
 * Probe für das Tippspiel: Wie viele Punkte hätte die Rechnung in früheren Spielzeiten geholt, und wie viele jemand, der
 * immer dasselbe tippt? Gerechnet mit dem Stand vor jedem Spieltag und demselben Code wie auf der Website.
 *
 *   php werkzeuge/tippprobe.php ordner
 *
 * Schreibt daten/tipp-probe.json, daraus nimmt die Seite „Tippspiel“ ihre Zahlen.
 *
 * Im Ordner liegen die Spiele von OpenLigaDB als 2010.json, 2011.json … (https://api.openligadb.de/getmatchdata/bl1/2010).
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
require $theme . '/inc/tippspiel.php';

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
$alle  = array( 'liga' => array(), 'wir' => array() );
$tipps = array();
$remis = 0;
$jahre = array();
$zu    = function ( $topf, $wer, $punkte ) use ( &$alle ) {
	$alle[ $topf ][ $wer ]     = $alle[ $topf ][ $wer ] ?? array( 0, 0, array( 0, 0, 0, 0, 0 ) );
	$alle[ $topf ][ $wer ][0] += 1;
	$alle[ $topf ][ $wer ][1] += $punkte;
	++$alle[ $topf ][ $wer ][2][ $punkte ];
};
foreach ( $spiele as $jahr => $liste ) {
	if ( ! isset( $spiele[ $jahr - 1 ] ) || 306 !== count( $liste ) ) {
		continue;
	}
	$jahre[] = $jahr;
	$basis   = dct_prognose_basis_aus( $spiele[ $jahr - 1 ] );
	$ids     = array_values( array_unique( array_column( $liste, 0 ) ) );
	sort( $ids );
	for ( $tag = 1; $tag < 35; $tag++ ) {
		$da    = array_values( array_filter( $liste, fn( $s ) => $s[4] < $tag ) );
		$heute = array_values( array_filter( $liste, fn( $s ) => $s[4] === $tag ) );
		foreach ( dct_prognose_tore( $ids, $da, $heute, $basis ) as $i => $t ) {
			$s    = $heute[ $i ];
			$ende = array( $s[2], $s[3] );
			$tipp = dct_tipp_rechnung( ...$t );
			$wir  = DCT_VEREIN === $s[0] || DCT_VEREIN === $s[1];

			$tipps[ implode( ':', $tipp ) ] = ( $tipps[ implode( ':', $tipp ) ] ?? 0 ) + 1;
			$zu( 'liga', 'Rechnung', dct_tipp_punkte( $tipp, $ende ) );
			if ( $wir ) {
				$zu( 'wir', 'Rechnung', dct_tipp_punkte( $tipp, $ende ) );
				$remis += $tipp[0] === $tipp[1] ? 1 : 0;
			}
			foreach ( array( array( 1, 0 ), array( 2, 1 ), array( 2, 0 ), array( 1, 1 ), array( 1, 2 ), array( 3, 1 ) ) as $fest ) {
				$zu( 'liga', 'immer ' . implode( ':', $fest ), dct_tipp_punkte( $fest, $ende ) );
				if ( $wir ) {
					// Bei Gladbachs Spielen stehen Gladbachs Tore vorn.
					$zu( 'wir', 'immer ' . implode( ':', $fest ), dct_tipp_punkte( $fest, DCT_VEREIN === $s[0] ? $ende : array_reverse( $ende ) ) );
				}
			}
		}
	}
}
arsort( $tipps );
printf( "%d Spielzeiten, %d/%02d bis %d/%02d\nTipps der Rechnung: %s\n", count( $jahre ), min( $jahre ), ( min( $jahre ) + 1 ) % 100, max( $jahre ), ( max( $jahre ) + 1 ) % 100, implode( ', ', array_map( fn( $t, $n ) => "$t $n-mal", array_keys( $tipps ), $tipps ) ) );
foreach ( $alle as $topf => $wer ) {
	uasort( $wer, fn( $a, $b ) => $b[1] / $b[0] <=> $a[1] / $a[0] );
	echo 'liga' === $topf ? "Alle Ligaspiele\n" : "Nur Gladbach\n";
	foreach ( $wer as $name => $w ) {
		printf( "  %-10s %4d Spiele, %.3f Punkte je Spiel. Genau %.1f %%, Differenz %.1f %%, Ausgang %.1f %%, daneben %.1f %%\n", $name, $w[0], $w[1] / $w[0], 100 * $w[2][4] / $w[0], 100 * $w[2][3] / $w[0], 100 * $w[2][2] / $w[0], 100 * $w[2][0] / $w[0] );
	}
}
$wir   = $alle['wir'];
$immer = array_filter( $wir, fn( $name ) => 'Rechnung' !== $name, ARRAY_FILTER_USE_KEY );
uasort( $immer, fn( $a, $b ) => $b[1] <=> $a[1] );
$bester = array_key_first( $immer );
file_put_contents(
	$theme . '/daten/tipp-probe.json',
	json_encode(
		array(
			'von'      => min( $jahre ),
			'bis'      => max( $jahre ),
			'spiele'   => $wir['Rechnung'][0],
			'rechnung' => round( $wir['Rechnung'][1] / $wir['Rechnung'][0], 4 ),
			'remis'    => $remis,
			'tipp'     => str_replace( 'immer ', '', $bester ),
			'immer'    => round( $immer[ $bester ][1] / $immer[ $bester ][0], 4 ),
		)
	) . "\n"
);
