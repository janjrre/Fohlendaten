<?php
/**
 * Baut daten/pfeifen.json: jeder Schiedsrichter mit seinen Gladbach-Spielen von 1965/66 bis 2007/08 und der Vergleich mit dem Zufall.
 *
 * Aufruf: php werkzeuge/pfeifen.php /pfad/zu/wordpress
 *
 * Ab 2008/09 kommen die Ligaspiele von OpenLigaDB, dort steht kein Schiedsrichter. Deshalb endet die Auswertung 2008.
 * Je Spiel: Datum (JJJJMMTT), Spielzeit, Kurzname des Spielzettels, Gegner, Ort (h, a, n), Tore, Gegentore, Wettbewerb („“ in der Liga),
 * verwandelte Elfmeter für und gegen Gladbach, 1 wenn das Spiel zählt, dazu der Stand im Elfmeterschießen, falls es eins gab.
 * „mehr“: Punkte je Spiel im Vergleich zu dem, was Gladbach in derselben Spielzeit zu Hause oder auswärts im Schnitt holte, ab zwölf Spielen.
 * „zufall“: Die Schiedsrichter werden innerhalb einer Spielzeit und getrennt nach zu Hause und auswärts neu verteilt, 10.000 Mal.
 */
if ( empty( $argv[1] ) ) {
	exit( "Aufruf: php werkzeuge/pfeifen.php /pfad/zu/wordpress\n" );
}
$_SERVER['HTTP_HOST'] = '127.0.0.1';
require $argv[1] . '/wp-load.php';

$spiele = array();
foreach ( range( 1965, 2007 ) as $jahr ) {
	foreach ( dct_zettel_frueher( $jahr, true ) as $kurz => $z ) {
		if ( dct_ist_sonderspiel( $z ) ) {
			continue;
		}
		if ( empty( $z['pfiff'] ) ) {
			echo "Ohne Schiedsrichter: $jahr $kurz\n";
			continue;
		}
		$wir   = $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] );
		$elfer = array( 0, 0 );
		foreach ( (array) ( $z['lauf'] ?? dct_zettel_tisch( $z )['lauf'] ?? array() ) as $t ) {
			if ( 'Elfmeter' === ( $t[4] ?? '' ) ) {
				++$elfer[ (bool) $t[2] === (bool) $z['heim'] ? 0 : 1 ];
			}
		}
		$spiele[] = array(
			'name'   => $z['pfiff'],
			'punkte' => $wir[0] > $wir[1] ? 3 : (int) ( $wir[0] === $wir[1] ),
			'topf'   => $jahr . ( $z['heim'] ? 'h' : 'a' ),
			'zeile'  => array( (int) wp_date( 'Ymd', $z['zeit'] ), $jahr, $kurz, $z['gegner'], ! empty( $z['neutral'] ) ? 'n' : ( $z['heim'] ? 'h' : 'a' ), $wir[0], $wir[1], $z['pokal'] ? dct_zettel_wett( $z ) : '', $elfer[0], $elfer[1], 'nicht gewertet' === $z['hinweis'] ? 0 : 1, ...( empty( $z['elfer'] ) ? array() : array( implode( ':', array_slice( $z['elfer'], 0, 2 ) ) ) ) ),
		);
	}
}
echo json_encode( $spiele[0]['zeile'], JSON_UNESCAPED_UNICODE ), "\n";
$zaehlt = array_values( array_filter( $spiele, fn( $s ) => $s['zeile'][10] ) );

// Was in derselben Spielzeit am selben Ort zu erwarten war.
$topf = array();
foreach ( $zaehlt as $i => $s ) {
	$topf[ $s['topf'] ][] = $i;
}
foreach ( $topf as $wer ) {
	$schnitt = array_sum( array_map( fn( $i ) => $zaehlt[ $i ]['punkte'], $wer ) ) / count( $wer );
	foreach ( $wer as $i ) {
		$zaehlt[ $i ]['mehr'] = $zaehlt[ $i ]['punkte'] - $schnitt;
	}
}
$anzahl = array_count_values( array_column( $zaehlt, 'name' ) );
$lang   = array_keys( array_filter( $anzahl, fn( $n ) => $n >= 12 ) );
$werte  = function ( $wer ) use ( $zaehlt, $lang, $anzahl ) {
	$summe = array_fill_keys( $lang, 0 );
	foreach ( $zaehlt as $i => $s ) {
		if ( isset( $summe[ $wer[ $i ] ] ) ) {
			$summe[ $wer[ $i ] ] += $s['mehr'];
		}
	}
	return array_map( fn( $n ) => $summe[ $n ] / $anzahl[ $n ], array_combine( $lang, $lang ) );
};
$streu  = fn( $w ) => sqrt( array_sum( array_map( fn( $x ) => $x * $x, $w ) ) / count( $w ) );
$namen  = array_column( $zaehlt, 'name' );
$echt   = $werte( $namen );
$breit  = $streu( $echt );
mt_srand( 1900 );
$lose = array();
for ( $n = 0; $n < 10000; $n++ ) {
	$neu = $namen;
	foreach ( $topf as $wer ) {
		for ( $i = count( $wer ) - 1; $i > 0; $i-- ) {
			$j                             = mt_rand( 0, $i );
			list( $neu[ $wer[ $i ] ], $neu[ $wer[ $j ] ] ) = array( $neu[ $wer[ $j ] ], $neu[ $wer[ $i ] ] );
		}
	}
	$w      = $werte( $neu );
	$lose[] = array( $streu( $w ), $n < 400 ? array_values( $w ) : null );
}
$alle = array_column( $lose, 0 );
sort( $alle );
$mitte    = $alle[5000];
$beispiel = null;
foreach ( $lose as $l ) {
	if ( $l[1] && ( ! $beispiel || abs( $l[0] - $mitte ) < abs( $beispiel[0] - $mitte ) ) ) {
		$beispiel = $l;
	}
}
$aus = array();
foreach ( $spiele as $s ) {
	$kurz = dct_duell_kurz( $s['name'] );
	if ( isset( $aus[ $kurz ] ) && $aus[ $kurz ]['n'] !== $s['name'] ) {
		exit( "Zwei Namen, eine Adresse: $kurz\n" );
	}
	$aus[ $kurz ] ??= array( 'n' => $s['name'], 's' => array() );
	$aus[ $kurz ]['s'][] = $s['zeile'];
	if ( isset( $echt[ $s['name'] ] ) ) {
		$aus[ $kurz ]['mehr'] = round( $echt[ $s['name'] ], 3 );
	}
}
foreach ( $aus as &$a ) {
	usort( $a['s'], fn( $x, $y ) => $x[0] <=> $y[0] );
}
unset( $a );
uasort( $aus, fn( $a, $b ) => count( $b['s'] ) <=> count( $a['s'] ) ?: $a['s'][0][0] <=> $b['s'][0][0] );
$mehr = count( array_filter( $alle, fn( $x ) => $x >= $breit ) ) / count( $alle );
echo count( $spiele ), ' Spiele, ', count( $aus ), ' Schiedsrichter, ', count( $lang ), ' mit mindestens zwölf Spielen. Streuung ', round( $breit, 3 ), ', bei Zufall ', round( $mitte, 3 ), ', so breit oder breiter in ', round( 100 * $mehr, 1 ), " Prozent der Auslosungen\n";
$beispiel = array_map( fn( $x ) => round( $x, 3 ), $beispiel[1] );
sort( $beispiel );
file_put_contents( dirname( __DIR__ ) . '/theme/datencheck-theme/daten/pfeifen.json', wp_json_encode( array( 'zufall' => array( 'echt' => round( $breit, 3 ), 'mitte' => round( $mitte, 3 ), 'anteil' => round( $mehr, 3 ), 'beispiel' => $beispiel ), 'wer' => $aus ), JSON_UNESCAPED_UNICODE ) . "\n" );
