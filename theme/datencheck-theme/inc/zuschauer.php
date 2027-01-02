<?php
/**
 * Seite „Volle Hütte“: wie voll es bei Gladbachs Ligaheimspielen in jeder Saison seit 1965 war. Ein Punkt im Stadion sind 100 Menschen.
 * Die Zahlen stehen in daten/zuschauer.json (Schnitt je Saison) und daten/zuschauer-spiele.json (je Spiel, soweit bekannt), beide baut werkzeuge/zuschauer.py.
 */
defined( 'ABSPATH' ) || exit;

/** Punkte je Stadion: am Bökelberg zuletzt 34.500 Plätze, im Borussia-Park gut 54.000. */
const DCT_HUETTE_PUNKTE = array( 345, 540 );

/** Mit dieser Saison beginnt die Seite: der Pokalsieg von 1973. */
const DCT_HUETTE_START = 1972;

/** Ab so vielen Zuschauern reicht die Säule bis oben. */
const DCT_HUETTE_HOCH = 55000;

/** Zuschauer je Ligaspiel: spiele (JJJJMMTT: Zahl), ol (Tage, deren Zahl aus OpenLigaDB kommt), voll (Startjahr: ausverkaufte Heimspiele). */
function dct_zuschauer_daten() {
	static $d = null;
	$d      ??= ( wp_json_file_decode( get_template_directory() . '/daten/zuschauer-spiele.json', array( 'associative' => true ) ) ?: array() ) + array( 'spiele' => array(), 'ol' => array(), 'voll' => array() );
	return $d;
}

/** Alle Ligaspiele mit bekannter Zuschauerzahl, das älteste zuerst, dazu tag, leute und wo: „berg“, „park“, „fern“ oder „gast“. */
function dct_zuschauer_spiele( $wo = '' ) {
	static $alle = null;
	if ( null === $alle ) {
		$zahl = dct_zuschauer_daten()['spiele'];
		$alle = array();
		foreach ( dct_trainer_spiele() as $s ) {
			$tag = dct_tag( $s['datum'] );
			if ( isset( $zahl[ $tag ] ) ) {
				$alle[] = array( 'tag' => $tag, 'leute' => (int) $zahl[ $tag ], 'wo' => ! $s['heim'] ? 'gast' : ( isset( DCT_AUSWEICH[ $tag ] ) ? 'fern' : ( $tag < DCT_PARK ? 'berg' : 'park' ) ) ) + $s;
			}
		}
	}
	return '' === $wo ? $alle : array_values( array_filter( $alle, fn( $s ) => $s['wo'] === $wo ) );
}

/** Wie viele Zuschauer alle Heimspiele in Mönchengladbach zusammen hatten, aus dem Schnitt jeder Saison. */
function dct_zuschauer_summe() {
	$z = dct_heim_zuschauer();
	return array_sum( array_map( fn( $s ) => 'fern' === $s['wo'] ? 0 : ( $z[ $s['saison'] ] ?? 0 ), dct_heim_spiele() ) );
}

/**
 * Wo die Punkte im Stadion sitzen, in der Reihenfolge, in der sich die Plätze füllen: array( x, y ). Ringe um den Rasen, der Rasen ist 156 mal 100 groß und
 * liegt um 0/0. Die linke Kurve füllt sich zuerst, sonst geht es durcheinander wie auf echten Rängen.
 */
function dct_zuschauer_plaetze( $park ) {
	$ringe = $park ? 7 : 5;
	$mass   = array();
	for ( $i = 0; $i < $ringe; $i++ ) {
		$ab    = 11.5 * $i + ( $park && $i > 3 ? 5 : 0 );
		$mass[] = array( 97 + $ab, 69 + $ab, ( $park ? 22 : 40 ) + $ab );
	}
	$lang  = array_map( fn( $m ) => 4 * ( $m[0] + $m[1] ) - 8 * $m[2] + 2 * M_PI * $m[2], $mass );
	$platz = array();
	$rest  = DCT_HUETTE_PUNKTE[ (int) $park ];
	foreach ( $mass as $i => list( $b, $h, $r ) ) {
		$n     = (int) round( $rest * $lang[ $i ] / array_sum( array_slice( $lang, $i ) ) );
		$rest -= $n;
		for ( $k = 0; $k < $n; $k++ ) {
			$platz[] = dct_zuschauer_ecke( ( $k + $i % 2 / 2 ) / $n * $lang[ $i ], $b, $h, $r );
		}
	}
	// Ein fester Zufall, damit jeder Aufruf dasselbe Bild zeigt.
	$wert = fn( $p, $i ) => ( $p[0] + 170 ) / 340 * .45 + fmod( abs( sin( ( $i + 1 ) * 12.9898 ) * 43758.5453 ), 1 );
	$rang = array_map( $wert, $platz, array_keys( $platz ) );
	array_multisort( $rang, $platz );
	return $platz;
}

/** Der Punkt, den man nach $weg Einheiten auf einem Rechteck mit runden Ecken erreicht, oben links geht es los. Maße: halbe Breite, halbe Höhe, Eckradius. */
function dct_zuschauer_ecke( $weg, $b, $h, $r ) {
	$bogen = M_PI / 2 * $r;
	foreach ( array( array( 1, 0, $b, $h ), array( 0, 1, $h, $b ), array( -1, 0, $b, $h ), array( 0, -1, $h, $b ) ) as $n => list( $x, $y, $laengs, $quer ) ) {
		$gerade = 2 * ( $laengs - $r );
		if ( $weg <= $gerade ) {
			$vor = $weg - $laengs + $r;
			return array( round( $x * $vor + $y * $quer, 1 ), round( $y * $vor - $x * $quer, 1 ) );
		}
		$weg -= $gerade;
		if ( $weg <= $bogen ) {
			$w = $n * M_PI / 2 - M_PI / 2 + $weg / $r;
			$m = array( array( $b - $r, $r - $h ), array( $b - $r, $h - $r ), array( $r - $b, $h - $r ), array( $r - $b, $r - $h ) )[ $n ];
			return array( round( $m[0] + $r * cos( $w ), 1 ), round( $m[1] + $r * sin( $w ), 1 ) );
		}
		$weg -= $bogen;
	}
	return array( round( $r - $b, 1 ), round( -$h, 1 ) );
}

/** Die ersten $n Plätze als ein Pfad aus Punkten, das Stadion hat dafür runde Strichenden. */
function dct_zuschauer_pfad( $platz, $n ) {
	return implode( '', array_map( fn( $p ) => 'M' . $p[0] . ' ' . $p[1] . 'h0', array_slice( $platz, 0, $n ) ) );
}

/** Wie viele Punkte hell sind: einer je 100 Zuschauer, mindestens einer, sobald jemand da war. */
function dct_zuschauer_punkte( $leute ) {
	return $leute ? max( 1, (int) round( $leute / 100 ) ) : 0;
}

/** Ein Stadion von oben mit so vielen hellen Punkten, wie Leute da waren. */
function dct_zuschauer_stadion( $park, $leute ) {
	$platz = dct_zuschauer_plaetze( $park );
	$rand  = $park ? '<rect class="huette__dach" x="-182" y="-154" width="364" height="308" rx="44"/>' : '<path class="huette__dach" d="M-88-124H88"/><path class="huette__mast" d="M-152-112l-8-8M152-112l8-8M-152 112l-8 8M152 112l8 8"/>';
	return '<svg viewBox="-190 -160 380 320" aria-hidden="true" focusable="false">' . $rand
		. '<rect class="huette__rasen" x="-78" y="-50" width="156" height="100"/><path class="huette__linien" d="M0-50V50M-78-28h22v56h-22M78-28h-22v56h22"/><circle class="huette__linien" r="13"/>'
		. '<path class="huette__leer" d="' . dct_zuschauer_pfad( $platz, count( $platz ) ) . '"/><path class="huette__voll" d="' . dct_zuschauer_pfad( $platz, dct_zuschauer_punkte( $leute ) ) . '"/></svg>';
}

/** Ein Feld aus $alle Punkten, $hell davon leuchten, verstreut wie ein paar Leute in einem leeren Stadion. */
function dct_zuschauer_menge( $alle, $hell ) {
	$punkt = fn( $i ) => 'M' . ( $i % 48 * 17 + 8 ) . ' ' . ( intdiv( $i, 48 ) * 17 + 8 ) . 'h0';
	$wo    = array_map( fn( $i ) => (int) ( ( $i + .5 ) / $hell * $alle + array( 9, -14, 17, -5, 12, -18, 4, -11 )[ $i % 8 ] ), range( 0, $hell - 1 ) );
	return '<svg class="huette__menge" viewBox="0 0 815 ' . ( ceil( $alle / 48 ) * 17 - 1 ) . '" aria-hidden="true" focusable="false"><path class="huette__leer" d="' . implode( '', array_map( $punkt, range( 0, $alle - 1 ) ) ) . '"/><path class="huette__voll" d="' . implode( '', array_map( $punkt, $wo ) ) . '"/></svg>';
}

/** So viele Punkte in vier Reihen, Spalte für Spalte. */
function dct_zuschauer_block( $n ) {
	return '<svg viewBox="0 0 200 40" aria-hidden="true" focusable="false"><path class="huette__voll" d="' . implode( '', array_map( fn( $i ) => 'M' . ( intdiv( $i, 4 ) * 8 + 4 ) . ' ' . ( $i % 4 * 10 + 5 ) . 'h0', range( 0, $n - 1 ) ) ) . '"/></svg>';
}

/** „12.345“. */
function dct_zuschauer_zahl( $n ) {
	return number_format( $n, 0, ',', '.' );
}

/** Ein Spiel mit Link: „2:1 gegen Köln am 3. Mai 1970“. */
function dct_zuschauer_spiel( $s, $mit_tag = true ) {
	$url = dct_zettel_am( $s['datum'] );
	$wer = esc_html( $s['tore'] . ':' . $s['gegen'] . ' ' . dct_gegen( $s ) );
	return ( $url ? '<a href="' . esc_url( $url ) . '">' . $wer . '</a>' : $wer ) . ( $mit_tag ? esc_html( ' am ' . wp_date( 'j. F Y', $s['datum'] ) ) : '' );
}

/** Was in der Saison los war, in ein bis zwei Sätzen. */
function dct_zuschauer_satz( $jahr ) {
	static $zeiten = null;
	$zeiten      ??= array_column( dct_profil_zeiten(), null, 'jahr' );
	$z             = $zeiten[ $jahr ] ?? array( 'platz' => 0, 'liga' => 1, 'titel' => array() );
	$titel         = array_map( fn( $t ) => array( 'Pokalsieger' => 'den DFB-Pokal', 'UEFA-Cup-Sieger' => 'den UEFA-Cup' )[ $t ] ?? '', array_diff( $z['titel'], array( 'Meister' ) ) );
	$satz          = in_array( 'Meister', $z['titel'], true ) ? 'Gladbach wurde Meister' : ( $z['platz'] ? 'Gladbach wurde ' . dct_platz_wort( $z['platz'] ) . ( 2 === $z['liga'] ? ' der zweiten Liga' : '' ) : '' );
	$satz         .= $titel ? ' und holte ' . dct_aufzaehlung( $titel ) : '';
	$voll          = dct_zuschauer_daten()['voll'][ $jahr ] ?? null;
	$dazu          = array(
		1977 => 'Drei Heimspiele fanden wegen des Umbaus am Bökelberg woanders statt, sie zählen hier nicht mit.',
		2003 => 'Es war die letzte Saison am Bökelberg.',
		2004 => 'Es war die erste Saison im Borussia-Park.',
		2019 => 'Ab März 2020 blieben die Ränge wegen Corona leer.',
		2020 => 'Wegen Corona durften nur zu zwei Heimspielen ein paar Leute ins Stadion.',
		2021 => 'Wegen Corona durfte oft nur ein Teil der Plätze besetzt werden.',
	)[ $jahr ] ?? ( null === $voll ? '' : 'Ausverkauft war ' . ( 1 === $voll ? 'ein Heimspiel' : 'es bei ' . dct_zahlwort( $voll ) . ' von 17 Heimspielen' ) . '.' );
	return trim( ( $satz ? $satz . '. ' : '' ) . $dazu );
}

/**
 * Jede Saison fertig beschriftet: j Startjahr, t „1972/73“, n Schnitt, s Satz, dazu v und l (array( Zahl, „beim 2:1 gegen …“ mit Link )) für das vollste und das leerste
 * Heimspiel, wenn wir von jedem Heimspiel der Saison die Zahl kennen, und m, wenn es ein Meisterjahr war.
 */
function dct_zuschauer_saisons() {
	static $aus = null;
	if ( null === $aus ) {
		$aus    = array();
		$spiele = array();
		$heim   = array_count_values( array_column( array_filter( dct_heim_spiele(), fn( $s ) => 'fern' !== $s['wo'] ), 'saison' ) );
		foreach ( array_merge( dct_zuschauer_spiele( 'berg' ), dct_zuschauer_spiele( 'park' ) ) as $s ) {
			$spiele[ $s['saison'] ][] = $s;
		}
		foreach ( dct_heim_zuschauer() as $jahr => $schnitt ) {
			$x = array( 'j' => (int) $jahr, 't' => dct_zeit_name( $jahr ), 'n' => (int) $schnitt, 's' => dct_zuschauer_satz( $jahr ) ) + ( in_array( $jahr, dct_heim_meister(), true ) ? array( 'm' => 1 ) : array() );
			$l = $spiele[ $jahr ] ?? array();
			if ( $l && count( $l ) === ( $heim[ $jahr ] ?? 0 ) ) {
				usort( $l, fn( $a, $b ) => $a['leute'] <=> $b['leute'] );
				foreach ( array( 'l' => $l, 'v' => array_reverse( $l ) ) as $k => $reihe ) {
					$auch    = count( array_keys( array_column( $l, 'leute' ), $reihe[0]['leute'], true ) ) - 1;
					$x[ $k ] = array( $reihe[0]['leute'], 'beim ' . dct_zuschauer_spiel( $reihe[0] ) . ( $auch ? esc_html( ' und ' . ( 1 === $auch ? 'einem weiteren Spiel' : dct_zahlwort( $auch ) . ' weiteren Spielen' ) ) : '' ) );
				}
			}
			$aus[] = $x;
		}
	}
	return $aus;
}

/** Alles fürs Skript: Punkte beider Stadien in der Reihenfolge, in der sie sich füllen, die Saisons und wo der Umzug war. */
function dct_zuschauer_js() {
	return array( 'plaetze' => array_map( fn( $park ) => array_merge( ...dct_zuschauer_plaetze( $park ) ), array( false, true ) ), 'saisons' => dct_zuschauer_saisons(), 'park' => intdiv( DCT_PARK, 10000 ), 'hoch' => DCT_HUETTE_HOCH );
}

/** Die Säulen aller Saisons als Zeichnung, je Saison 10 breit und 100 hoch. */
function dct_zuschauer_saeulen( $saisons, $wahl = 0 ) {
	$html = '';
	foreach ( $saisons as $i => $x ) {
		$h     = max( .8, round( $x['n'] / DCT_HUETTE_HOCH * 100, 1 ) );
		$html .= '<path class="' . ( empty( $x['m'] ) ? '' : 'ist-m' ) . ( $x['j'] === $wahl ? ' ist-da' : '' ) . '" d="M' . ( $i * 10 + 1 ) . ' 100v-' . $h . 'h8v' . $h . 'z"/>';
	}
	return '<svg viewBox="0 0 ' . count( $saisons ) * 10 . ' 100" preserveAspectRatio="none" aria-hidden="true" focusable="false">' . $html . '</svg>';
}

/** Jahre mit leeren oder halb gesperrten Rängen. */
const DCT_ZUSCHAUER_OHNE = array( 2019, 2020, 2021 );

/**
 * Wer die Ränge füllt: je Gegner mit mindestens zehn bekannten Heimspielen array( Name, Abstand zum Schnitt der Saison in Prozent, Spiele ), die Größten zuerst.
 * Verglichen wird mit den Spielen derselben Saison, sonst lägen alle vorn, die oft im großen Borussia-Park zu Gast waren.
 */
function dct_zuschauer_gegner() {
	$z   = dct_heim_zuschauer();
	$aus = array();
	foreach ( dct_zuschauer_spiele() as $s ) {
		// Mit leeren oder halb gesperrten Rängen sagt der Vergleich nichts.
		if ( in_array( $s['wo'], array( 'berg', 'park' ), true ) && ! empty( $z[ $s['saison'] ] ) && ! in_array( $s['saison'], DCT_ZUSCHAUER_OHNE, true ) ) {
			$aus[ dct_gegner_heute( $s['gegner'] ) ][] = $s['leute'] / $z[ $s['saison'] ];
		}
	}
	$aus = array_filter( $aus, fn( $l ) => count( $l ) >= 10 );
	$aus = array_map( fn( $name, $l ) => array( (string) $name, (int) round( array_sum( $l ) / count( $l ) * 100 - 100 ), count( $l ) ), array_keys( $aus ), $aus );
	usort( $aus, fn( $a, $b ) => $b[1] <=> $a[1] ?: $b[2] <=> $a[2] );
	return $aus;
}

/** Aus so vielen Heimspielen entsteht der Vergleich der Gegner: alle mit bekannter Zahl, ohne die Corona-Jahre. */
function dct_zuschauer_gerechnet() {
	return count( array_filter( dct_zuschauer_spiele(), fn( $s ) => in_array( $s['wo'], array( 'berg', 'park' ), true ) && ! in_array( $s['saison'], DCT_ZUSCHAUER_OHNE, true ) ) );
}

/** Hohe Siege vor wenigen Leuten: mindestens fünf Gladbacher Tore und höchstens 10.000 Zuschauer, das leerste Stadion zuerst. */
function dct_zuschauer_zeugen() {
	$l = array_filter( dct_zuschauer_spiele( 'berg' ), fn( $s ) => $s['tore'] >= 5 && $s['tore'] - $s['gegen'] >= 3 && $s['leute'] <= 10000 );
	usort( $l, fn( $a, $b ) => array( $a['leute'], $b['tore'] - $b['gegen'], $a['tag'] ) <=> array( $b['leute'], $a['tore'] - $a['gegen'], $b['tag'] ) );
	return $l;
}

/** Die Ränder der Liste: array( Überschrift, Spiel, Genauso viele ). */
function dct_zuschauer_rekorde() {
	$von = function ( $wo, $viele ) {
		$l = dct_zuschauer_spiele( $wo );
		usort( $l, fn( $a, $b ) => $viele ? $b['leute'] <=> $a['leute'] : $a['leute'] <=> $b['leute'] );
		$auch = array_values( array_filter( array_slice( $l, 1 ), fn( $s ) => $s['leute'] === $l[0]['leute'] ) );
		return array( $l[0], $auch );
	};
	return array(
		array( 'Vollster Bökelberg', ...$von( 'berg', true ) ),
		array( 'Leerster Bökelberg', ...$von( 'berg', false ) ),
		array( 'Vollstes Auswärtsspiel', ...$von( 'gast', true ) ),
		array( 'Leerstes Auswärtsspiel', ...$von( 'gast', false ) ),
	);
}

/** Woher die Zahlen sind. */
function dct_zuschauer_quelle() {
	$cc   = ', Lizenz <a href="https://creativecommons.org/licenses/by-sa/4.0/deed.de" rel="license noopener">CC&nbsp;BY-SA&nbsp;4.0</a>.';
	$wiki = fn( $artikel, $text ) => '<a href="https://de.wikipedia.org/wiki/' . rawurlencode( $artikel ) . '" rel="noopener">' . $text . '</a>';
	return 'Zuschauerzahlen bis 2008/09: <a href="https://www.rsssf.org/" rel="noopener">RSSSF</a>. Danach die Saisonartikel der deutschen und der englischen Wikipedia, einzelne Spiele aus <a href="https://www.openligadb.de/" rel="noopener">OpenLigaDB</a>. Rekord in Berlin, Bundesligaskandal und erstes Geisterspiel: Wikipedia, Artikel ' . $wiki( 'SC_Tasmania_1900_Berlin', 'SC Tasmania 1900 Berlin' ) . ', ' . $wiki( 'Fußball-Bundesliga_1971/72', 'Bundesliga 1971/72' ) . ' und ' . $wiki( 'Geisterspiel', 'Geisterspiel' ) . $cc;
}

/** Für die Seite „Stöbern“: ein Ausschnitt der Ränge, Feld 160 mal 90. */
function dct_zuschauer_silhouette() {
	$platz = dct_zuschauer_plaetze( true );
	return '<svg class="silhouette huette__klein" viewBox="-160 -90 320 180" aria-hidden="true" focusable="false"><rect class="huette__rasen" x="-78" y="-50" width="156" height="100"/><path class="huette__leer" d="' . dct_zuschauer_pfad( $platz, count( $platz ) ) . '"/><path class="huette__voll" d="' . dct_zuschauer_pfad( $platz, 340 ) . '"/></svg>';
}
