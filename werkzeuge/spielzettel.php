<?php
/**
 * Baut daten/zettel.json: jedes Ligaspiel seit 2009/10 mit Torfolge, Pausenstand, Platz und Punkten vorher und nachher.
 *
 *   php werkzeuge/spielzettel.php ordner
 *
 * Im Ordner liegen die Spielzeiten von OpenLigaDB als 2009.json, 2010.json … (https://api.openligadb.de/getmatchdata/bl1/2009).
 * Gerechnet wird mit demselben Code wie auf der Website. Jedes Ergebnis muss zum Spielarchiv passen und jede Abschlusstabelle
 * zu daten/tabellen.json, sonst bricht das Werkzeug ab. Einmal im Juni laufen lassen, nach alle_spiele.py und tabellen.py.
 *
 * Eine Zeile: Anstoß, Spieltag, Heimspiel, Gegner, Ergebnis (Heim, Gast), Pausenstand oder null,
 * Tore oder null, Platz und Punkte vorher oder null, Platz und Punkte nachher.
 * Ein Tor: Minute, Schalter (1 erste Hälfte, 2 Heimtor, 4 Eigentor, 8 Elfmeter), Nachname.
 *
 * Wo die Torliste der Quelle fehlt, nicht aufgeht oder nachweislich falsch ist, gilt torfolgen.json: Tag => Tore mit Minute, Heimtor, Name,
 * E für Elfmeter oder O für Eigentor und einer 1, wenn das Tor in der Nachspielzeit der ersten Hälfte fiel.
 * Zusammengetragen aus Spielberichten der Bundesliga, der Vereine und der englischen Wikipedia. Alle Tore von 2012 bis 2026 sind außerdem mit
 * der freien Sammlung github.com/dcaribou/transfermarkt-datasets (CC0) verglichen. Alle Tore seit 2009 sind mit der italienischen Wikipedia
 * verglichen, bei Widersprüchen entschied eine dritte Quelle. Auch im Spielarchiv stehen danach die Schützen.
 */
define( 'ABSPATH', __DIR__ );
const DAY_IN_SECONDS    = 86400;
const HOUR_IN_SECONDS   = 3600;
const MINUTE_IN_SECONDS = 60;
const AB_JAHR           = 2009;
$theme                  = dirname( __DIR__ ) . '/theme/datencheck-theme';
function add_action() {}
function add_filter() {}
function sanitize_text_field( $t ) {
	return trim( preg_replace( '/\s+/', ' ', strip_tags( $t ) ) );
}
foreach ( array( 'saison', 'abpfiff', 'spieltag', 'spielzettel' ) as $teil ) {
	require $theme . "/inc/$teil.php";
}

// So heißen Gladbacher und zwei andere Torschützen in der Quelle, wenn sie sich vertippt hat.
const TIPPFEHLER = array( 'Hermann' => 'Herrmann', 'Hoffmann' => 'Hofmann', 'Carmargo' => 'De Camargo', 'Deams' => 'Daems', 'Stindel' => 'Stindl', 'Drimic' => 'Drmić', 'de Araujo' => 'Raffael', 'Mere' => 'Meré', 'P' => 'Cissé' );
// An diesen Tagen nennt die Quelle einen falschen Pausenstand, bei Union am 17. Oktober 2025 zum Beispiel 1:0 statt 2:1.
const HALBZEIT_FALSCH = array( 20141018, 20141217, 20251017 );

$lies     = fn( $name ) => json_decode( file_get_contents( "$theme/daten/$name.json" ), true );
$archiv   = $lies( 'alle-spiele' );
$tabellen = $lies( 'tabellen' );
$bekannt  = array_column( $archiv['spiele'], null, 0 );
$nachtrag = json_decode( file_get_contents( __DIR__ . '/torfolgen.json' ), true );
$fehler   = array();
$aus      = array();
$zahl     = array( 0, 0 );
foreach ( glob( rtrim( $argv[1] ?? '', '/' ) . '/[12][0-9][0-9][0-9].json' ) as $datei ) {
	$jahr = (int) basename( $datei );
	if ( $jahr < AB_JAHR || ! isset( $tabellen['tabellen'][ $jahr ] ) ) {
		continue;
	}
	$l   = array( 'spiele' => array(), 'vereine' => array() );
	$wir = array();
	foreach ( json_decode( file_get_contents( $datei ), true ) as $m ) {
		$ende = dct_endstand( $m );
		$zeit = strtotime( $m['matchDateTimeUTC'] );
		$h    = (int) $m['team1']['teamId'];
		$g    = (int) $m['team2']['teamId'];
		$s    = array( 'zeit' => $zeit, 'tag' => (int) $m['group']['groupOrderID'], 'heim' => $h, 'gast' => $g, 'tore' => array_merge( array_fill( 0, $ende['tore'][0], 1 ), array_fill( 0, $ende['tore'][1], -1 ) ) );

		$l['spiele'][]      = $s;
		$l['vereine'][ $h ] = $m['team1']['shortName'];
		if ( DCT_VEREIN === $h || DCT_VEREIN === $g ) {
			$wir[] = array( $m, $s, $ende['tore'] );
		}
	}
	usort( $l['spiele'], fn( $a, $b ) => $a['zeit'] <=> $b['zeit'] );
	usort( $wir, fn( $a, $b ) => $a[1]['zeit'] <=> $b[1]['zeit'] );

	// Die Abschlusstabelle muss Platz für Platz stimmen.
	$soll = array_map( fn( $t ) => array( $t[4], $t[5], $t[6] ), $tabellen['tabellen'][ $jahr ] );
	$ist  = array_map( fn( $t ) => array( $t['tore'], $t['gegen'], $t['punkte'] ), dct_liga_tabelle( $l ) );
	if ( $soll !== $ist ) {
		foreach ( $soll as $i => $t ) {
			if ( $t !== $ist[ $i ] ) {
				$fehler[] = "$jahr, Platz " . ( $i + 1 ) . ': ' . json_encode( $ist[ $i ] ) . ' statt ' . json_encode( $t );
			}
		}
	}
	foreach ( $wir as list( $m, $s, $tore ) ) {
		$heim = DCT_VEREIN === $s['heim'];
		$tag  = (int) ( new DateTime( '@' . $s['zeit'] ) )->setTimezone( new DateTimeZone( 'Europe/Berlin' ) )->format( 'Ymd' );
		$da   = $bekannt[ $tag ] ?? null;
		if ( ! $da || (bool) $da[1] !== $heim || array( $da[3], $da[4] ) !== ( $heim ? $tore : array_reverse( $tore ) ) ) {
			$fehler[] = "$jahr: $tag steht anders im Spielarchiv";
		}
		$tab  = dct_zettel_tabelle( array( 'nummer' => $s['tag'], 'zeit' => $s['zeit'] ), $l, array() );
		$lauf = dct_zettel_lauf( $m );
		if ( isset( $nachtrag[ $tag ] ) ) {
			$lauf['lauf'] = array();
			$stand        = array( 0, 0 );
			$pause        = array( 0, 0 );
			foreach ( $nachtrag[ $tag ] as $t ) {
				++$stand[ $t[1] ? 0 : 1 ];
				$erste          = $t[0] <= 45 || ! empty( $t[4] );
				$lauf['lauf'][] = array( $t[0], $erste, (bool) $t[1], $t[2], array( 'E' => 'Elfmeter', 'O' => 'Eigentor' )[ $t[3] ?? '' ] ?? '' );
				if ( $erste ) {
					$pause = $stand;
				}
			}
			if ( $stand !== $tore || ( $pause !== $lauf['halb'] && ! in_array( $tag, HALBZEIT_FALSCH, true ) ) ) {
				$fehler[] = "$tag: Nachgetragene Tore ergeben " . implode( ':', $stand ) . ', zur Pause ' . implode( ':', $pause );
			}
			$lauf['halb'] = $pause;
		}
		$gegn = dct_verein_name( $archiv['gegner'][ $da[2] ?? 0 ] );
		$liste = null === $lauf['lauf'] ? null : array_map( function ( $t ) {
			$name = 'P,D. Cisse' === $t[3] ? 'Cissé' : dct_schuetze( $t[3] );
			return array( $t[0], ( $t[1] ? 1 : 0 ) + ( $t[2] ? 2 : 0 ) + array( '' => 0, 'Eigentor' => 4, 'Elfmeter' => 8 )[ $t[4] ], TIPPFEHLER[ $name ] ?? $name );
		}, $lauf['lauf'] );

		$aus[ $jahr ][] = array( $s['zeit'], $s['tag'], $heim ? 1 : 0, $gegn, $tore[0], $tore[1], $lauf['halb'], $liste, $tab['vorher'], $tab['nachher'] );
		// Im Spielarchiv nachtragen, wer für Gladbach traf.
		$schuetzen = array();
		foreach ( $liste ?? array() as $t ) {
			if ( ( $t[1] & 2 ) / 2 === ( $heim ? 1 : 0 ) ) {
				$schuetzen[ $t[1] & 4 ? 'Eigentor' : $t[2] ][] = $t[0] . ( $t[1] & 8 ? ' E' : '' );
			}
		}
		if ( $schuetzen && ( isset( $nachtrag[ $tag ] ) || '' === ( $da[5] ?? '' ) ) ) {
			$archiv['spiele'][ array_search( $da, $archiv['spiele'], true ) ][5] = implode( '; ', array_map( fn( $n, $m ) => $n . ' ' . implode( ', ', $m ), array_keys( $schuetzen ), $schuetzen ) );
		}
		++$zahl[0];
		$zahl[1] += null === $liste ? 1 : 0;
	}
	if ( 34 !== count( $wir ) ) {
		$fehler[] = "$jahr: " . count( $wir ) . ' Spiele';
	}
}
if ( $fehler || ! $aus ) {
	fwrite( STDERR, implode( "\n", $fehler ) . "\nNichts geschrieben.\n" );
	exit( 1 );
}
ksort( $aus );
file_put_contents( "$theme/daten/alle-spiele.json", json_encode( $archiv, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
file_put_contents( "$theme/daten/zettel.json", json_encode( $aus, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
echo "$zahl[0] Spiele, davon $zahl[1] ohne vollständige Torfolge, " . round( filesize( "$theme/daten/zettel.json" ) / 1024 ) . " KB\n";
