<?php
/**
 * Probe für „Steigt Gladbach ab?“: rechnet die Spielzeiten seit 2011/12 nach jedem Spieltag mit demselben Code wie die
 * Website und schreibt auf, wer dort über 50 von 100 stand und wo er am Ende landete.
 *
 *   php werkzeuge/prognose.php ordner [läufe]
 *
 * Im Ordner liegen die Spiele von OpenLigaDB als 2010.json, 2011.json … (https://api.openligadb.de/getmatchdata/bl1/2010).
 * Das Ergebnis steht in theme/datencheck-theme/daten/prognose-probe.json. Dauert mit vier Kernen etwa eine Minute.
 */
define( 'ABSPATH', __DIR__ );
$theme = dirname( __DIR__ ) . '/theme/datencheck-theme';
function dct_punkte( $a, $b ) {
	return $a > $b ? 3 : ( $a === $b ? 1 : 0 );
}
function add_action() {}
function add_filter() {}
require $theme . '/inc/prognose.php';

$ordner = rtrim( $argv[1] ?? '', '/' );
$laeufe = (int) ( $argv[2] ?? 4000 );
$jahre  = array();
foreach ( glob( $ordner . '/[12][0-9][0-9][0-9].json' ) as $datei ) {
	// Die erste Spielzeit liefert nur die Stärken zum Start von 2011/12.
	if ( (int) basename( $datei ) >= 2010 ) {
		$jahre[ (int) basename( $datei ) ] = json_decode( file_get_contents( $datei ), true );
	}
}
if ( count( $jahre ) < 2 ) {
	exit( "Aufruf: php werkzeuge/prognose.php ordner [läufe]\n" );
}
ksort( $jahre );
$kurz   = array( 'S04' => 'Schalke', 'Union Berlin' => 'Union', '1. FC Köln' => 'Köln', 'FC Bayern' => 'Bayern' );
$namen  = array();
$spiele = array();
foreach ( $jahre as $jahr => $roh ) {
	foreach ( $roh as $s ) {
		$ende = array_values( array_filter( $s['matchResults'], fn( $r ) => 2 === $r['resultTypeID'] ) )[0] ?? null;
		if ( ! $ende ) {
			exit( "$jahr: Spiel ohne Ergebnis\n" );
		}
		$spiele[ $jahr ][] = array( $s['team1']['teamId'], $s['team2']['teamId'], $ende['pointsTeam1'], $ende['pointsTeam2'], $s['group']['groupOrderID'] );
		foreach ( array( $s['team1'], $s['team2'] ) as $v ) {
			$namen[ $v['teamId'] ] = $kurz[ $v['shortName'] ] ?? $v['shortName'];
		}
	}
	if ( 306 !== count( $spiele[ $jahr ] ) ) {
		exit( "$jahr: " . count( $spiele[ $jahr ] ) . " statt 306 Spiele\n" );
	}
}

/** Eine Spielzeit nach jedem Spieltag. */
function probe( $jahr, $spiele, $laeufe ) {
	$basis = dct_prognose_basis_aus( $spiele[ $jahr - 1 ] );
	$ids   = array_unique( array_column( $spiele[ $jahr ], 0 ) );
	sort( $ids );
	$ende = array_keys( dct_prognose_laeufe( $ids, $spiele[ $jahr ], array(), array(), $ids[0], array(), 1 )['vereine'] );
	$voll = dct_prognose_laeufe( $ids, $spiele[ $jahr ], array(), array(), $ids[0], array(), 1 )['start'];
	arsort( $voll );
	$platz = array();
	foreach ( array_keys( $voll ) as $i => $k ) {
		$platz[ $ende[ $k ] ] = $i + 1;
	}
	$aus = array();
	for ( $tag = 1; $tag < 34; $tag++ ) {
		$da   = array_values( array_filter( $spiele[ $jahr ], fn( $s ) => $s[4] <= $tag ) );
		$rest = array_values( array_filter( $spiele[ $jahr ], fn( $s ) => $s[4] > $tag ) );
		$e    = dct_prognose_laeufe( $ids, $da, $rest, dct_prognose_tore( $ids, $da, $rest, $basis ), $ids[0], array(), $laeufe );
		foreach ( $e['vereine'] as $id => $v ) {
			$aus[] = array( $tag, $jahr, $id, round( $v['ab'], 4 ), $platz[ $id ] );
		}
	}
	return $aus;
}

$alle    = array_slice( array_keys( $spiele ), 1 );
$kinder  = array();
$zwischen = sys_get_temp_dir() . '/prognose-' . getmypid();
foreach ( range( 0, 3 ) as $k ) {
	$kind = pcntl_fork();
	if ( 0 === $kind ) {
		foreach ( $alle as $i => $jahr ) {
			if ( $i % 4 === $k ) {
				file_put_contents( "$zwischen-$jahr.json", json_encode( probe( $jahr, $spiele, $laeufe ) ) );
			}
		}
		exit( 0 );
	}
	$kinder[] = $kind;
}
foreach ( $kinder as $kind ) {
	pcntl_waitpid( $kind, $status );
}
$zeilen = array();
foreach ( $alle as $jahr ) {
	$zeilen = array_merge( $zeilen, json_decode( file_get_contents( "$zwischen-$jahr.json" ), true ) );
	unlink( "$zwischen-$jahr.json" );
}

echo "Vorhersage und Wirklichkeit, alle Spieltage\n";
$mitte = array();
foreach ( array( array( 0, .05 ), array( .05, .2 ), array( .2, .4 ), array( .4, .6 ), array( .6, .8 ), array( .8, 1.01 ) ) as list( $von, $bis ) ) {
	$da = array_filter( $zeilen, fn( $z ) => $z[3] >= $von && $z[3] < $bis );
	if ( .2 === $von ) {
		$mitte = array( (int) round( 100 * array_sum( array_column( $da, 3 ) ) / count( $da ) ), (int) round( 100 * count( array_filter( $da, fn( $z ) => $z[4] > 16 ) ) / count( $da ) ) );
	}
	printf( "%3d bis %3d: gerechnet %5.1f, abgestiegen %5.1f von 100 (%d Fälle)\n", $von * 100, min( 100, $bis * 100 ), 100 * array_sum( array_column( $da, 3 ) ) / count( $da ), 100 * count( array_filter( $da, fn( $z ) => $z[4] > 16 ) ) / count( $da ), count( $da ) );
}
$tage = array();
foreach ( $zeilen as list( $tag, $jahr, $id, $wert, $platz ) ) {
	if ( $wert > .5 ) {
		$tage[ $tag ][] = array( $jahr, $namen[ $id ], (int) round( $wert * 100 ), $platz );
	}
}
foreach ( $tage as &$t ) {
	usort( $t, fn( $a, $b ) => array( $b[2], $a[0] ) <=> array( $a[2], $b[0] ) );
}
unset( $t );
ksort( $tage );
file_put_contents( $theme . '/daten/prognose-probe.json', json_encode( array( 'von' => $alle[0], 'bis' => end( $alle ), 'mitte' => $mitte, 'tage' => $tage ), JSON_UNESCAPED_UNICODE ) );
echo count( $tage[14] ), ' Vereine über 50 nach dem 14. Spieltag, ', count( array_filter( $tage[14], fn( $z ) => $z[3] > 16 ) ), " stiegen direkt ab\n";
