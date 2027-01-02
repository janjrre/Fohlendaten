<?php
/**
 * Seite „Samstag, halb vier“ (/anstosszeiten/): an welchem Wochentag und um welche Uhrzeit Gladbach in der Liga spielte und was dabei herauskam.
 * Die Wochentage stehen seit 1965 fest, die Uhrzeiten kennen wir seit 2009 aus OpenLigaDB. Die Texte zu jedem Feld schreibt allein dct_anstoss_feld(), js/anstoss.js setzt sie nur ein.
 */
defined( 'ABSPATH' ) || exit;

/** Die Spalten des Stundenplans: Name, kurz, so viele Kästchen passen nebeneinander. */
const DCT_ANSTOSS_TAGE = array(
	'woche'   => array( 'Montag bis Donnerstag', 'Mo–Do', 12 ),
	'freitag' => array( 'Freitag', 'Fr', 12 ),
	'samstag' => array( 'Samstag', 'Sa', 18 ),
	'sonntag' => array( 'Sonntag', 'So', 12 ),
);

/** Die Wochentage, wie PHP sie zählt. */
const DCT_ANSTOSS_WOCHE = array( 1 => 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag', 'Sonntag' );

/** Die Zeilen: Name, Uhrzeit, bis zu dieser Uhrzeit gehört ein Spiel noch dazu. */
const DCT_ANSTOSS_ZEITEN = array(
	'halb-zwei'   => array( 'halb zwei', '13:30', 1429 ),
	'halb-vier'   => array( 'halb vier', '15:30', 1629 ),
	'halb-sechs'  => array( 'halb sechs', '17:30', 1800 ),
	'halb-sieben' => array( 'halb sieben', '18:30', 1859 ),
	'halb-acht'   => array( 'halb acht', '19:30', 1945 ),
	'halb-neun'   => array( 'halb neun', '20:30', 2359 ),
);

/** Diese vier standen seit 2009 am häufigsten unter den ersten vier der Abschlusstabelle. test/theme.php rechnet das nach. */
const DCT_ANSTOSS_GROSSE = array( 'Bayern', 'Dortmund', 'Leipzig', 'Leverkusen' );

/** In welches Feld ein Anpfiff gehört: „samstag-halb-vier“. */
function dct_anstoss_platz( $zeit ) {
	$tag = (int) wp_date( 'N', $zeit );
	$uhr = (int) wp_date( 'Hi', $zeit );
	$wo  = array( 5 => 'freitag', 6 => 'samstag', 7 => 'sonntag' )[ $tag ] ?? 'woche';
	foreach ( DCT_ANSTOSS_ZEITEN as $name => $z ) {
		if ( $uhr <= $z[2] ) {
			return $wo . '-' . $name;
		}
	}
	return $wo . '-halb-neun';
}

/** Alle Ligaspiele mit bekannter Uhrzeit, das älteste zuerst. Gladbachs Tore stehen vorn. */
function dct_anstoss_spiele() {
	static $alle = null;
	if ( null !== $alle ) {
		return $alle;
	}
	$alle = array();
	foreach ( range( DCT_ZETTEL_AB, max( DCT_ZETTEL_AB, (int) ( dct_saison()['jahr'] ?? 0 ) ) ) as $jahr ) {
		foreach ( dct_zettel( $jahr ) as $z ) {
			if ( $z['pokal'] || ! is_array( $z['tore'] ) ) {
				continue;
			}
			list( $wir, $die ) = $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] );
			$alle[] = array( 'zeit' => $z['zeit'], 'platz' => dct_anstoss_platz( $z['zeit'] ), 'jahr' => $jahr, 'heim' => (bool) $z['heim'], 'gegner' => $z['gegner'], 'tore' => $wir, 'gegen' => $die, 'url' => dct_zettel_url( $z, $jahr ) );
		}
	}
	usort( $alle, fn( $a, $b ) => $a['zeit'] <=> $b['zeit'] );
	return $alle;
}

/** Der Stundenplan: Feld => Spiele. */
function dct_anstoss_plan() {
	$plan = array();
	foreach ( dct_anstoss_spiele() as $s ) {
		$plan[ $s['platz'] ][] = $s;
	}
	return $plan;
}

/** Siege, Unentschieden, Niederlagen und Punkte je Spiel, für alle drei Punkte pro Sieg. */
function dct_anstoss_bilanz( $spiele ) {
	$b = array( 0, 0, 0 );
	foreach ( $spiele as $s ) {
		++$b[ 1 - ( $s['tore'] <=> $s['gegen'] ) ];
	}
	return array( $b[0], $b[1], $b[2], ( 3 * $b[0] + $b[1] ) / max( 1, array_sum( $b ) ) );
}

/** „1,47“ */
function dct_anstoss_zahl( $x ) {
	return number_format( $x, 2, ',', '.' );
}

/** Das nächste Ligaspiel mit festem Termin: array( Feld, Spiel, Adresse ) oder null. */
function dct_anstoss_naechstes() {
	foreach ( dct_zettel_kommende() as $z ) {
		if ( ! $z['pokal'] && ! $z['offen'] && $z['zeit'] > time() - 2 * HOUR_IN_SECONDS ) {
			return array( dct_anstoss_platz( $z['zeit'] ), $z, dct_zettel_url( $z, (int) ( dct_saison()['jahr'] ?? 0 ) ) );
		}
	}
	return null;
}

/** „Samstag, halb sieben“, für die Wochentage davor „Unter der Woche, halb neun“. */
function dct_anstoss_name( $platz ) {
	list( $tag, $zeit ) = explode( '-', $platz, 2 );
	return ( 'woche' === $tag ? 'Unter der Woche' : DCT_ANSTOSS_TAGE[ $tag ][0] ) . ', ' . DCT_ANSTOSS_ZEITEN[ $zeit ][0];
}

/** Was neben dem Stundenplan zu einem Feld steht: Überschrift, Uhrzeiten, Bilanz und ein Satz. */
function dct_anstoss_feld( $platz, $spiele ) {
	$uhr  = array_values( array_unique( array_map( fn( $s ) => wp_date( 'H:i', $s['zeit'] ), $spiele ) ) );
	$wen  = array_count_values( array_column( $spiele, 'gegner' ) );
	$n    = count( $spiele );
	$b    = dct_anstoss_bilanz( $spiele );
	$alle = dct_anstoss_bilanz( dct_anstoss_spiele() );
	sort( $uhr );
	arsort( $wen );
	$oft  = array_keys( $wen, max( $wen ), true );
	$satz = $n < 5 ? 'Zu wenige Spiele, um daraus etwas abzulesen.' : dct_anstoss_zahl( $b[3] ) . ' Punkte im Schnitt, über alle Zeiten sind es ' . dct_anstoss_zahl( $alle[3] ) . '.';
	if ( $n >= 10 && 1 === count( $oft ) ) {
		$satz .= ' Am häufigsten ging es gegen ' . dct_gegner_den( $oft[0] ) . ', ' . dct_mal( max( $wen ), false ) . '.';
	}
	return array(
		'titel' => dct_anstoss_name( $platz ),
		'uhr'   => ( 1 === $n ? 'Ein Ligaspiel' : "$n Ligaspiele" ) . ', Anpfiff um ' . implode( ' oder ', array_filter( array( implode( ', ', array_slice( $uhr, 0, -1 ) ), end( $uhr ) ) ) ) . ' Uhr',
		'b'     => array_slice( $b, 0, 3 ),
		'satz'  => $satz,
	);
}

/** Eine Bahnhofsuhr, die auf die Uhrzeit des Feldes zeigt. Der große Zeiger steht bei jedem Anpfiff unten. */
function dct_anstoss_uhr( $zeit ) {
	list( $h, $m ) = array_map( 'intval', explode( ':', DCT_ANSTOSS_ZEITEN[ $zeit ][1] ) );
	$striche       = '';
	for ( $i = 0; $i < 12; $i++ ) {
		$striche .= '<path d="M0-42v' . ( $i % 3 ? 7 : 12 ) . '" transform="rotate(' . 30 * $i . ')"/>';
	}
	return '<svg class="stundenplan__uhr" viewBox="-50 -50 100 100" aria-hidden="true" focusable="false"><circle r="47"/><g>' . $striche . '</g><path class="stundenplan__stunde" d="M0 9V-25" style="transform:rotate(' . ( ( $h % 12 + $m / 60 ) * 30 ) . 'deg)"/><path class="stundenplan__minute" d="M0 11V-38" style="transform:rotate(' . 6 * $m . 'deg)"/></svg>';
}

/** Ein Link, oder nur der Text, solange die Seite des Spiels fehlt. */
function dct_anstoss_link( $url, $text ) {
	return $url ? '<a class="im-satz" href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>' : esc_html( $text );
}

/** Eine Zeile der Liste: Ergebnis, Gegner, Tag. */
function dct_anstoss_zeile( $s ) {
	$wie = array( 'ist-s', 'ist-u', 'ist-n' )[ 1 - ( $s['tore'] <=> $s['gegen'] ) ];
	return '<li class="' . $wie . '"><b>' . (int) $s['tore'] . ':' . (int) $s['gegen'] . '</b> ' . ( $s['url'] ? '<a href="' . esc_url( $s['url'] ) . '">' . esc_html( dct_gegen( $s ) ) . '</a>' : esc_html( dct_gegen( $s ) ) ) . ' <span>' . esc_html( wp_date( 'j. F Y', $s['zeit'] ) ) . '</span></li>';
}

/** Die Kästchen eines Feldes, jedes ein Spiel: grün gewonnen, grau unentschieden, schwarz verloren. $kommt: dahinter ein leeres für das nächste Spiel. */
function dct_anstoss_kaestchen( $spiele, $breit, $kommt = false ) {
	$pfad = array( '', '', '' );
	foreach ( $spiele as $i => $s ) {
		$pfad[ 1 - ( $s['tore'] <=> $s['gegen'] ) ] .= 'M' . ( $i % $breit ) . ' ' . intdiv( $i, $breit ) . 'h.84v.84h-.84z';
	}
	$n    = count( $spiele );
	$hoch = (int) ceil( ( $n + ( $kommt ? 1 : 0 ) ) / $breit );
	$html = '<svg viewBox="0 0 ' . $breit . ' ' . $hoch . '" aria-hidden="true" focusable="false">';
	foreach ( $pfad as $i => $d ) {
		$html .= $d ? '<path class="' . array( 'ist-s', 'ist-u', 'ist-n' )[ $i ] . '" d="' . $d . '"/>' : '';
	}
	return $html . ( $kommt ? '<path class="ist-kommt" d="M' . ( $n % $breit + .08 ) . ' ' . ( intdiv( $n, $breit ) + .08 ) . 'h.68v.68h-.68z"/>' : '' ) . '</svg>';
}

/** Samstagabend und der Rest, getrennt nach Gegnern: array( abends gegen die vier Großen, sonst gegen die vier, abends gegen alle anderen, sonst gegen alle anderen ). */
function dct_anstoss_topspiel() {
	$gross  = fn( $s ) => in_array( $s['gegner'], DCT_ANSTOSS_GROSSE, true );
	$abend  = dct_anstoss_plan()['samstag-halb-sieben'] ?? array();
	$sonst  = array_filter( dct_anstoss_spiele(), fn( $s ) => 'samstag-halb-sieben' !== $s['platz'] );
	$klein  = fn( $s ) => ! $gross( $s );
	return array( array_filter( $abend, $gross ), array_filter( $sonst, $gross ), array_filter( $abend, $klein ), array_filter( $sonst, $klein ) );
}

/** Überschrift und Text dazu. Ob es am Gegner liegt, entscheidet die Rechnung. */
function dct_anstoss_topspiel_text() {
	list( $gross, $gross_sonst, $klein, $sonst ) = array_map( 'dct_anstoss_bilanz', dct_anstoss_topspiel() );
	$abend  = dct_anstoss_plan()['samstag-halb-sieben'] ?? array();
	$mittag = dct_anstoss_plan()['samstag-halb-vier'] ?? array();
	$n      = count( dct_anstoss_topspiel()[0] );
	$liegt  = abs( $klein[3] - $sonst[3] ) < .12;
	// Wie oft es zu den vieren hinging, am Abend und sonst.
	$weg    = array_map( fn( $l ) => array( count( array_filter( $l, fn( $s ) => ! $s['heim'] ) ), count( $l ) ), array_slice( dct_anstoss_topspiel(), 0, 2 ) );
	$oefter = $weg[0][1] && $weg[1][1] && $weg[0][0] / $weg[0][1] > $weg[1][0] / $weg[1][1] + .05;
	$text   = array(
		'Samstags um halb sieben holt Gladbach im Schnitt ' . dct_anstoss_zahl( dct_anstoss_bilanz( $abend )[3] ) . ' Punkte, um halb vier sind es ' . dct_anstoss_zahl( dct_anstoss_bilanz( $mittag )[3] ) . '. Das liegt vor allem am Gegner: ' . $n . ' der ' . count( $abend ) . ' Spiele gingen gegen Bayern, Dortmund, Leipzig oder Leverkusen, die Stammgäste ganz oben in der Tabelle. Gewonnen hat Gladbach davon ' . dct_zahlwort( $gross[0] ) . '.',
		'Gegen alle anderen sind es auch am Abend ' . dct_anstoss_zahl( $klein[3] ) . ' Punkte, zu den übrigen Zeiten ' . dct_anstoss_zahl( $sonst[3] ) . '.',
	);
	if ( ! $liegt ) {
		$text[0] = str_replace( 'Das liegt vor allem am Gegner: ', '', $text[0] );
	}
	if ( $gross_sonst[3] - $gross[3] > .1 ) {
		$text[] = ( $liegt ? 'Ganz weg ist der Unterschied damit nicht. Zu den übrigen Zeiten' : 'Zu den übrigen Zeiten' ) . ' holt Gladbach auch gegen diese vier mehr, ' . dct_anstoss_zahl( $gross_sonst[3] ) . ' statt ' . dct_anstoss_zahl( $gross[3] ) . ' Punkte.' . ( $oefter ? ' Am Samstagabend musste die Mannschaft allerdings auch öfter zu ihnen hin, in ' . $weg[0][0] . ' von ' . $weg[0][1] . ' Spielen.' : '' );
	}
	return array( $liegt ? 'Um halb sieben liegt es vor allem am Gegner' : 'Samstagabend, Zeit fürs Topspiel', $text );
}

/** Wie viele Ligaspiele jeder Saison auf welchen Tag fielen: Startjahr => array( Samstag, Sonntag, Freitag, Montag bis Donnerstag ). */
function dct_anstoss_saisons() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus = array();
	foreach ( dct_alle_spiele() as $s ) {
		$jahr           = dct_spielzeit_von( dct_tag( $s['datum'] ) );
		$aus[ $jahr ] ??= array( 0, 0, 0, 0 );
		++$aus[ $jahr ][ array( 6 => 0, 7 => 1, 5 => 2 )[ (int) wp_date( 'N', $s['datum'] ) ] ?? 3 ];
	}
	ksort( $aus );
	return $aus;
}

/** Das Bild dazu: eine Säule je Saison, unten der Samstag. */
function dct_anstoss_saeulen() {
	$alle = dct_anstoss_saisons();
	$pfad = array( '', '', '', '' );
	foreach ( array_values( $alle ) as $x => $tage ) {
		$y = 0;
		foreach ( $tage as $i => $n ) {
			$h = round( $n / array_sum( $tage ), 4 );
			if ( $n ) {
				$pfad[ $i ] .= 'M' . ( $x + .08 ) . ' ' . round( 1 - $y, 4 ) . 'h.84v-' . $h . 'h-.84z';
			}
			$y += $h;
		}
	}
	$html = '<svg viewBox="0 0 ' . count( $alle ) . ' 1" preserveAspectRatio="none" aria-hidden="true" focusable="false">';
	foreach ( $pfad as $i => $d ) {
		$html .= '<path class="tag-' . $i . '" d="' . $d . '"/>';
	}
	return $html . '</svg>';
}

/** Überschrift und Text zu den Säulen. */
function dct_anstoss_frueher() {
	$alle   = dct_anstoss_saisons();
	$jahre  = fn( $von, $bis ) => array_filter( $alle, fn( $j ) => $j >= $von && $j <= $bis, ARRAY_FILTER_USE_KEY );
	$anteil = fn( $l ) => (int) round( array_sum( array_column( $l, 0 ) ) / max( 1, array_sum( array_map( 'array_sum', $l ) ) ) * 100 );
	$ohne   = array_keys( array_filter( $alle, fn( $t ) => ! $t[0] && array_sum( $t ) > 20 ) );
	$erste  = $alle[1965] ?? array( 0, 0, 0, 0 );
	$fertig = array_filter( $alle, fn( $t ) => array_sum( $t ) >= 34 );
	$jahr   = array_key_last( $fertig );
	return array(
		$ohne ? dct_zeit_name( $ohne[0] ) . ' gab es keinen einzigen Samstag' : 'Früher war Samstag',
		array(
			'In der ersten Bundesligasaison fielen ' . $erste[0] . ' von ' . array_sum( $erste ) . ' Spielen auf einen Samstag. In den ersten zwanzig Jahren waren es ' . $anteil( $jahre( 1965, 1984 ) ) . ' Prozent, seit 2009 sind es ' . $anteil( $jahre( 2009, 9999 ) ) . '. ' . dct_zeit_name( $jahr ) . ' blieben ' . $fertig[ $jahr ][0] . ' Samstage übrig.',
			$ohne ? 'Am weitesten weg vom Samstag war Gladbach in der zweiten Liga. Die spielte damals freitags, sonntags und montags, und so kam ' . dct_zeit_name( $ohne[0] ) . ' kein einziger zusammen. Aufgestiegen ist Gladbach trotzdem.' : '',
		),
	);
}

/** Die sieben Wochentage seit 1965: Name, Spiele, Satz. Die Sätze nennen Spiele mit ihrem Tag, damit dct_mit_spielen() sie verlinkt. */
function dct_anstoss_wochentage() {
	$saetze = array(
		1 => 'In der Bundesliga gab es nur einen Montag: 3:1 gegen Leipzig am 2. Mai 2022. Alle anderen gehören zur zweiten Liga.',
		2 => 'Der schönste Dienstag war ein Derby: 5:1 in Köln am 13. November 1984.',
		3 => 'Das erste Geisterspiel der Bundesliga, 2:1 gegen Köln am 11. März 2020, war ein Mittwoch.',
		4 => 'Das 4:3 gegen den HSV am 30. April 1970 machte Gladbach zum ersten Mal zum Meister. Auch das 10:0 gegen Braunschweig am 11. Oktober 1984 fiel auf einen Donnerstag.',
		5 => 'Zweimal 6:0 am Bökelberg, gegen Bochum am 23. Februar 1973 und gegen Essen am 24. September 1976. Und ein 2:8 gegen Leverkusen am 30. Oktober 1998.',
		6 => 'Der höchste Sieg der Bundesliga, 12:0 gegen Dortmund am 29. April 1978, und das 0:7 gegen Bremen am 30. April 1966: beides an einem Samstag.',
		7 => 'Der erste Sonntag kam 1970: 4:3 in Oberhausen am 3. Mai 1970, drei Tage nach der ersten Meisterschaft.',
	);
	$aus    = array();
	foreach ( dct_alle_spiele() as $s ) {
		$aus[ (int) wp_date( 'N', $s['datum'] ) ][] = $s;
	}
	ksort( $aus );
	return array_map( fn( $t, $l ) => array( DCT_ANSTOSS_WOCHE[ $t ], $l, $saetze[ $t ] ), array_keys( $aus ), $aus );
}

/** Ein Balken aus Siegen, Unentschieden und Niederlagen, für Vorleseprogramme als Satz. */
function dct_anstoss_balken( $b ) {
	$html = '<p class="stundenplan__balken">';
	foreach ( array( array( 'ist-s', 'gewonnen' ), array( 'ist-u', 'unentschieden' ), array( 'ist-n', 'verloren' ) ) as $i => list( $wie, $wort ) ) {
		$html .= $b[ $i ] ? '<span class="' . $wie . '" style="--w:' . (int) $b[ $i ] . '">' . (int) $b[ $i ] . '<span class="screen-reader-text"> ' . $wort . ( $i < 2 ? ', ' : '' ) . '</span></span>' : '';
	}
	return $html . '</p>';
}

/** Weite Auswärtsfahrten, nach denen am nächsten Morgen Arbeit war: Montag bis Donnerstag oder Sonntag ab halb sechs. Je Stadt, die weiteste zuerst. */
function dct_anstoss_reisen() {
	$k   = dct_karte();
	$aus = array();
	foreach ( dct_anstoss_spiele() as $s ) {
		list( $tag ) = explode( '-', $s['platz'] );
		if ( $s['heim'] || ! ( 'woche' === $tag || 'sonntag' === $tag && (int) wp_date( 'Hi', $s['zeit'] ) >= 1730 ) ) {
			continue;
		}
		$stadt = $k['vereine'][ $s['gegner'] ] ?? $s['gegner'];
		if ( isset( $k['orte'][ $stadt ] ) ) {
			$aus[ $stadt ]['km']       = (int) round( hypot( $k['orte'][ $stadt ][0], $k['orte'][ $stadt ][1] ) );
			$aus[ $stadt ]['spiele'][] = $s;
		}
	}
	uasort( $aus, fn( $a, $b ) => $b['km'] <=> $a['km'] );
	return $aus;
}

/** Jede Anstoßzeit für sich, nach Wochentag und Uhrzeit: „Samstag, 15:30 Uhr“ => Spiele. */
function dct_anstoss_tabelle() {
	$aus = array();
	foreach ( dct_anstoss_spiele() as $s ) {
		$aus[ wp_date( 'N H:i', $s['zeit'] ) ][] = $s;
	}
	ksort( $aus );
	$namen = array_map( fn( $l ) => DCT_ANSTOSS_WOCHE[ (int) wp_date( 'N', $l[0]['zeit'] ) ] . ', ' . wp_date( 'G:i', $l[0]['zeit'] ) . ' Uhr', $aus );
	return array_combine( $namen, $aus );
}

/** Alles, was js/anstoss.js braucht. */
function dct_anstoss_js() {
	$basis  = home_url( '/' );
	$felder = array();
	foreach ( dct_anstoss_plan() as $platz => $spiele ) {
		$felder[ $platz ] = dct_anstoss_feld( $platz, $spiele ) + array( 'spiele' => array_map( fn( $s ) => array( (int) $s['tore'], (int) $s['gegen'], dct_gegen( $s ), wp_date( 'j. F Y', $s['zeit'] ), str_replace( $basis, '', $s['url'] ) ), array_reverse( $spiele ) ) );
	}
	return array( 'adresse' => $basis, 'felder' => $felder );
}

/** Für das Regal im Archiv: der Stundenplan ganz klein. */
function dct_anstoss_silhouette() {
	$plan = array_map( 'count', dct_anstoss_plan() );
	$svg  = '';
	$x    = 0;
	$hoch = $plan ? max( $plan ) : 1;
	foreach ( array_keys( DCT_ANSTOSS_TAGE ) as $tag ) {
		$y = 0;
		foreach ( array_keys( DCT_ANSTOSS_ZEITEN ) as $zeit ) {
			$n    = $plan[ "$tag-$zeit" ] ?? 0;
			$svg .= '<rect x="' . $x . '" y="' . $y . '" width="37" height="12" class="' . ( $n ? 'stundenplan__zug' . ( $n === $hoch ? ' ist-vorn' : '' ) : 'stundenplan__leer' ) . '"' . ( $n && $n < $hoch ? ' opacity="' . round( .35 + .65 * min( 1, $n / 100 ), 2 ) . '"' : '' ) . '/>';
			$y   += 15;
		}
		$x += 41;
	}
	return $svg;
}

/** Der Satz für die Kachel im Archiv und auf der Startseite. */
function dct_anstoss_fund( $sonst ) {
	$n = array_sum( array_map( 'count', dct_anstoss_plan() ) );
	return $n ? "$n Spiele in einem Stundenplan" : $sonst;
}

/** Vor einem Spiel: wie es zu dieser Zeit sonst ausging, mit Link auf das Feld im Stundenplan. Erst ab zehn Spielen. */
function dct_anstoss_hinweis( $zeit ) {
	$platz  = dct_anstoss_platz( $zeit );
	$spiele = dct_anstoss_plan()[ $platz ] ?? array();
	$url    = dct_seite_url( 'anstosszeiten' );
	if ( ! $url || count( $spiele ) < 10 ) {
		return '';
	}
	list( $tag, $uhr ) = explode( '-', $platz, 2 );
	return '<p><a class="pfeil" href="' . esc_url( $url . '#' . $platz ) . '">' . esc_html( ( 'woche' === $tag ? 'Unter der Woche' : DCT_ANSTOSS_TAGE[ $tag ][0] . 's' ) . ' um ' . DCT_ANSTOSS_ZEITEN[ $uhr ][0] . ' gewann Gladbach ' . dct_anstoss_bilanz( $spiele )[0] . ' von ' . count( $spiele ) . ' Ligaspielen' ) . '</a></p>';
}
