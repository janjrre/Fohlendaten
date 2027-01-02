<?php
/**
 * Alle Ligaspiele seit dem Aufstieg 1965: Rubrik „An diesem Tag“ und die Seite „Wo stand Gladbach, als du geboren wurdest?“.
 *
 * daten/alle-spiele.json enthält nur abgeschlossene Spielzeiten. Gebaut und geprüft wird die Datei mit
 * werkzeuge/alle_spiele.py und werkzeuge/spiele_ausgabe.py, am besten jeden Juni.
 * Ein Minus vor dem Datum hieße: Der Tag steht nicht fest. Zurzeit gibt es kein solches Spiel.
 */
defined( 'ABSPATH' ) || exit;

function dct_archiv() {
	static $daten = null;
	if ( $daten === null ) {
		$daten = wp_json_file_decode( get_template_directory() . '/daten/alle-spiele.json', array( 'associative' => true ) );
		$daten = is_array( $daten ) && ! empty( $daten['spiele'] ) ? $daten : array( 'gegner' => array(), 'spiele' => array(), 'zeiten' => array(), 'stand' => array() );
	}
	return $daten;
}

/**
 * Quellen in einer Zeile. RSSSF erlaubt die Übernahme, wenn die Verfasser genannt sind: Sie stehen auf der Seite „Bildnachweise“,
 * solange es die nicht gibt, gleich hier.
 */
function dct_archiv_quelle() {
	$seite = dct_seite( 'bildnachweise' );
	return $seite && 'publish' === get_post_status( $seite ) ? 'Ergebnisse: RSSSF, engsoccerdata und OpenLigaDB, abgeglichen mit dem DFB. <a href="' . esc_url( get_permalink( $seite ) ) . '#zahlen">Alle&nbsp;Quellen und Verfasser</a>.' : dct_archiv_quelle_lang();
}

function dct_archiv_quelle_lang() {
	return 'Ergebnisse: <a href="https://www.rsssf.org/" rel="noopener">RSSSF</a> (Gwidon Naskrent, Frank Ballesteros, Daniel Dalence Garcia, Ken Butler, Karel Stokkermans, Pierre Winkler, Lars Kubusch, Roberto di Maggio, Anthony Zea), bei Widersprüchen <a href="https://github.com/jalapic/engsoccerdata" rel="noopener">engsoccerdata</a> von James P. Curley, und ab 2008/09 <a href="https://www.openligadb.de/" rel="noopener">OpenLigaDB</a>, Spieltage abgeglichen mit dem <a href="https://datencenter.dfb.de/" rel="noopener">DFB</a>.';
}

/**
 * Seit wann und bis wann das Archiv reicht: array( erstes Jahr, Zahl der Spielzeiten, Zahl der Spiele ).
 */
function dct_archiv_umfang() {
	$a = dct_archiv();
	return array( $a['zeiten'][0][0] ?? 0, count( $a['zeiten'] ), count( $a['spiele'] ) );
}

/**
 * Archivzeile als Spiel: datum (Unix, mittags), heim, gegner, tore, gegen, schuetzen, sicher.
 */
function dct_archiv_spiel( $z ) {
	$d = (string) abs( $z[0] );
	return array(
		'datum'     => gmmktime( 12, 0, 0, (int) substr( $d, 4, 2 ), (int) substr( $d, 6, 2 ), (int) substr( $d, 0, 4 ) ),
		'heim'      => (bool) $z[1],
		'gegner'    => dct_archiv()['gegner'][ $z[2] ],
		'tore'      => $z[3],
		'gegen'     => $z[4],
		'schuetzen' => $z[5] ?? '',
		'sicher'    => $z[0] > 0,
	);
}

/**
 * „12:0 zu Hause gegen Dortmund“
 */
function dct_archiv_satz( $s ) {
	return $s['tore'] . ':' . $s['gegen'] . ' ' . ( isset( $s['wett'] ) ? dct_pokal_wo( $s ) : ( $s['heim'] ? 'zu Hause' : 'auswärts' ) ) . ' gegen ' . dct_gegner_den( $s['gegner'] ) . ( isset( $s['wett'] ) ? ' ' . dct_pokal_im( $s['wett'] ) : '' );
}

/**
 * Den HSV und die Kickers nennt man mit Artikel, alle anderen ohne.
 */
function dct_gegner_den( $name ) {
	if ( str_ends_with( $name, ' Amateure' ) ) {
		return 'die Amateure von ' . substr( $name, 0, -9 );
	}
	return array( 'HSV' => 'den HSV', 'Glasgow Rangers' => 'die Glasgow Rangers', 'Freiburger FC' => 'den Freiburger FC', 'Bonner SC' => 'den Bonner SC', 'BV 04 Düsseldorf' => 'den BV 04 Düsseldorf', 'FSV Frankfurt' => 'den FSV Frankfurt', 'Berliner AK' => 'den Berliner AK', '1. FC Mönchengladbach' => 'den 1. FC Mönchengladbach', 'Greifswalder SC' => 'den Greifswalder SC', 'OSV Hannover' => 'den OSV Hannover', 'VfR Mannheim' => 'den VfR Mannheim', 'AC Turin' => 'den AC Turin', 'AC Mailand' => 'den AC Mailand', 'AS Rom' => 'die AS Rom', 'Cork Hibernians' => 'die Cork Hibernians', 'Young Boys Bern' => 'die Young Boys Bern', 'Stuttgarter Kickers' => 'die Stuttgarter Kickers', 'VfB Leipzig' => 'den VfB Leipzig', 'Boca Juniors' => 'die Boca Juniors' )[ $name ] ?? $name;
}

/** Dasselbe auswärts: „bei Köln“, „beim HSV“, „auf Schalke“, „bei den Stuttgarter Kickers“, „bei der AS Rom“. */
function dct_gegner_bei( $name ) {
	$den = dct_gegner_den( $name );
	if ( str_ends_with( $name, ' Amateure' ) ) {
		return 'bei den Amateuren' . substr( $den, strlen( 'die Amateure' ) );
	}
	$wie = array( 'den ' => 'beim ', 'die ' => 'AS Rom' === $name ? 'bei der ' : 'bei den ' )[ substr( $den, 0, 4 ) ] ?? 'bei ';
	return ( 'Schalke' === $name ? 'auf ' : ( $den === $name ? 'bei ' : $wie ) ) . $name;
}

/**
 * Findet den Verein im Archiv, auch wenn er anders geschrieben ist: „1. FC Köln“ ist Köln, „Union“ ist Union Berlin,
 * „Bayern München“ ist Bayern. Fortuna Köln und der VfB Leipzig bleiben eigene Vereine.
 */
function dct_archiv_verein( $name ) {
	static $da = array();
	return $da[ $name ] ??= dct_archiv_verein_suchen( trim( $name ) );
}
function dct_archiv_verein_suchen( $name ) {
	$alle = dct_archiv()['gegner'];
	if ( in_array( $name, $alle, true ) ) {
		return $name;
	}
	// Aus derselben Stadt, aber ein anderer Verein oder die zweite Mannschaft. Solche Gegner gibt es im Pokal.
	if ( preg_match( '/(?<!\pL)(Amateure|Arminia Hannover|OSV|BV 04|Fichte|VfR Mannheim|Schott|Viktoria|FSV Frankfurt|Türkgücü|Zehlendorf|Alzenau|Bayern Hof|Dynamo|Lok|Lokomotive|Chemie|Schwarz-Weiß|Turu|Phönix|II|U ?2[13])(?!\pL)/ui', $name ) ) {
		return '';
	}
	if ( str_starts_with( $name, 'Hamburg' ) ) {
		return in_array( 'HSV', $alle, true ) ? 'HSV' : '';
	}
	usort( $alle, fn( $a, $b ) => strlen( $b ) <=> strlen( $a ) );
	foreach ( $alle as $v ) {
		if ( preg_match( '/(?<!\pL)' . preg_quote( $v, '/' ) . '(?!\pL)/u', $name ) ) {
			return $v;
		}
	}
	$passt = array_values( array_filter( $alle, fn( $v ) => $name && preg_match( '/(?<!\pL)' . preg_quote( $name, '/' ) . '(?!\pL)/u', $v ) ) );
	return 1 === count( $passt ) ? $passt[0] : '';
}

/**
 * „Heynckes 1, 12 E; Kulik 45+2, 94“ wird „Heynckes (1., 12. per Elfmeter), Kulik (45.+2, 90.+4)“.
 */
function dct_archiv_tore( $text ) {
	return implode( ', ', array_map( fn( $t ) => preg_replace_callback( '/^(\D+?) (\d.*)$/u', fn( $m ) => $m[1] . ' (' . str_replace( ' E', ' per Elfmeter', preg_replace_callback( '/(\d+)(\+\d+)?/', fn( $z ) => isset( $z[2] ) ? $z[1] . '.' . $z[2] : ( $z[1] > 90 ? '90.+' . ( $z[1] - 90 ) : $z[1] . '.' ), $m[2] ) ) . ')', $t ), array_filter( explode( '; ', $text ) ) ) );
}

/**
 * Alle Spiele an einem Kalendertag, auch die im Pokal und in Europa, das sehenswerteste zuerst. Spiele mit unsicherem Datum fehlen.
 * Hohe Siege und runde Jahrestage zählen mehr.
 */
function dct_tag_spiele( $monat, $tag, $jahr ) {
	$liste = array();
	foreach ( dct_archiv()['spiele'] as $z ) {
		if ( $z[0] > 0 && $z[0] % 10000 === $monat * 100 + $tag ) {
			$liste[] = dct_archiv_spiel( $z );
		}
	}
	foreach ( dct_pokal() as $s ) {
		// Das letzte Spiel im laufenden Jahr ist noch kein Jahrestag.
		if ( $s['sicher'] && $s['zaehlt'] && gmdate( 'n-j', $s['datum'] ) === "$monat-$tag" && (int) gmdate( 'Y', $s['datum'] ) < $jahr ) {
			$liste[] = $s + array( 'schuetzen' => '' );
		}
	}
	foreach ( $liste as &$s ) {
		$alter     = $jahr - (int) gmdate( 'Y', $s['datum'] );
		$s['wert'] = ( $s['tore'] > $s['gegen'] ? 3 : 0 ) + abs( $s['tore'] - $s['gegen'] ) + ( $s['tore'] + $s['gegen'] ) / 5 + ( 0 === $alter % 10 ? 2 : ( 0 === $alter % 5 ? 1 : 0 ) ) + ( '' !== $s['schuetzen'] ? .5 : 0 ) + ( str_ends_with( $s['runde'] ?? '', 'finale' ) ? 1.5 : 0 );
	}
	unset( $s );
	usort( $liste, fn( $a, $b ) => array( $b['wert'], $b['datum'] ) <=> array( $a['wert'], $a['datum'] ) );
	return $liste;
}

/**
 * Geschichten mit dem Datum ihres Ereignisses im Feld fd_tag: array( 'MMTT' => array( Beitrag, … ) ).
 */
function dct_tag_geschichten() {
	$aus = array();
	foreach ( array_merge( dct_kull_geschichten(), dct_fans_beitraege() ) as $p ) {
		if ( preg_match( '/^(\d{4})-(\d\d)-(\d\d)$/', dct_feld( $p, 'tag' ), $m ) ) {
			$aus[ $m[2] . $m[3] ][] = array( $p, (int) $m[1] );
		}
	}
	return $aus;
}

/**
 * Was heute zu erzählen ist. An Tagen ohne Spiel das Beste aus den nächsten zehn Tagen. $heute ist ein Unix-Zeitstempel.
 */
function dct_tag_finden( $heute = null ) {
	$heute       = $heute ? $heute : time();
	$geschichten = dct_tag_geschichten();
	$beste       = null;
	for ( $i = 0; $i <= 10; $i++ ) {
		$t = strtotime( wp_date( 'Y-m-d', $heute ) . " 12:00 UTC +$i days" );
		$g = $geschichten[ gmdate( 'md', $t ) ] ?? array();
		$s = dct_tag_spiele( (int) gmdate( 'n', $t ), (int) gmdate( 'j', $t ), (int) gmdate( 'Y', $t ) );
		// Eine Geschichte geht vor, bei Spielen entscheidet, wie sehenswert sie waren.
		$wert = $g ? 100 : ( $s ? $s[0]['wert'] : 0 );
		if ( $wert && ( ! $beste || $wert > $beste['wert'] ) ) {
			$beste = array( 'in' => $i, 'tag' => $t, 'geschichte' => $g ? $g[0] : null, 'spiele' => $s, 'wert' => $wert );
		}
		if ( 0 === $i && $beste ) {
			break;
		}
	}
	return $beste;
}

/** Ein Spiel vom Kalenderblatt, verlinkt mit seinem Spielzettel. */
function dct_tag_link( $s, $text ) {
	$url = dct_zettel_am( $s['datum'], isset( $s['wett'] ) );
	return $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>' : esc_html( $text );
}

/**
 * Kalenderblatt für die Startseite und die Seite „Aus der Kull“.
 */
function dct_kalenderblatt( $stufe = 'h3' ) {
	$f = dct_tag_finden();
	if ( ! $f ) {
		return '';
	}
	$s      = $f['spiele'][0] ?? null;
	$g      = $f['geschichte'];
	$jahr   = $g ? $g[1] : (int) gmdate( 'Y', $s['datum'] );
	$her    = (int) gmdate( 'Y', $f['tag'] ) - $jahr;
	$datum  = wp_date( 'j. F', $f['tag'], new DateTimeZone( 'UTC' ) );
	$wann   = array( 'Heute', 'Morgen' )[ $f['in'] ] ?? 'Am ' . ( $f['in'] < 7 ? wp_date( 'l', $f['tag'], new DateTimeZone( 'UTC' ) ) : $datum );
	$jahre  = 1 === $her ? 'ein Jahr' : dct_zahlwort( $her ) . ' Jahre';
	$link   = dct_geburtstag_link();
	$html   = '<section class="blatt" aria-labelledby="blatt-titel"><p class="blatt__kalender" aria-hidden="true"><span>' . esc_html( wp_date( 'F', $f['tag'], new DateTimeZone( 'UTC' ) ) ) . '</span><b>' . esc_html( gmdate( 'j', $f['tag'] ) ) . '</b><i>' . (int) $jahr . '</i></p><div class="blatt__text">'
		. '<p class="rubrik">' . esc_html( "$wann ist es $jahre her" ) . '</p>';
	if ( $g ) {
		$html .= '<' . $stufe . ' id="blatt-titel"><a href="' . esc_url( get_permalink( $g[0] ) ) . '">' . esc_html( dct_kurztitel( $g[0] ) ) . '</a></' . $stufe . '><p>' . esc_html( dct_kurztext( $g[0] ) ) . '</p>';
	} else {
		$html .= '<' . $stufe . ' id="blatt-titel">' . dct_tag_link( $s, $s['tore'] . ':' . $s['gegen'] . ' gegen ' . $s['gegner'] ) . '</' . $stufe . '>'
			. '<p>' . esc_html( ( isset( $s['wett'] ) ? ucfirst( dct_pokal_wo( $s ) ) . ' ' . dct_pokal_im( $s['wett'] ) . ', ' . $s['runde'] : ( $s['heim'] ? 'Zu Hause' : 'Auswärts' ) ) ) . '<span class="screen-reader-text">, am ' . esc_html( $datum . ' ' . $jahr ) . '</span>.' . esc_html( $s['schuetzen'] ? ' ' . ( preg_match( '/\d/', $s['schuetzen'] ) ? 'Gladbachs Tore: ' . dct_archiv_tore( $s['schuetzen'] ) : mb_strtoupper( mb_substr( $s['schuetzen'], 0, 1 ) ) . mb_substr( $s['schuetzen'], 1 ) ) . '.' : '' ) . '</p>';
	}
	$rest = $g ? array_filter( $f['spiele'], fn( $r ) => (int) gmdate( 'Y', $r['datum'] ) !== $jahr ) : array_slice( $f['spiele'], 1 );
	if ( $rest ) {
		usort( $rest, fn( $a, $b ) => $b['datum'] <=> $a['datum'] );
		$html .= '<details><summary>' . esc_html( ( 1 === count( $rest ) ? 'Noch ein Spiel am ' : dct_zahlwort( count( $rest ), true ) . ' weitere am ' ) . $datum ) . '</summary><ul>';
		foreach ( $rest as $r ) {
			$html .= '<li><b>' . esc_html( gmdate( 'Y', $r['datum'] ) ) . '</b> ' . dct_tag_link( $r, dct_archiv_satz( $r ) ) . '</li>';
		}
		$html .= '</ul></details>';
	}
	$alles = dct_tage_url( (int) gmdate( 'nd', $f['tag'] ) );
	$wege  = ( $alles ? '<a class="pfeil" href="' . esc_url( $alles ) . '">' . esc_html( 'Alles vom ' . $datum ) . '</a>' : '' ) . ( $link ? '<a class="pfeil" href="' . esc_url( $link ) . '">Und an deinem Geburtstag?</a>' : '' );
	return $html . dct_gladbacher_geboren( $f['tag'] ) . ( $wege ? '<p class="blatt__link">' . $wege . '</p>' : '' ) . '</div></section>';
}

function dct_geburtstag_link() {
	$seite = dct_seite( 'geburtstag' );
	return $seite && 'publish' === get_post_status( $seite ) && dct_archiv()['spiele'] ? get_permalink( $seite ) : '';
}

/**
 * Titel und besondere Spielzeiten für das Profil. Meister wird man am letzten Spieltag, Pokale haben ein Datum.
 */
function dct_titel_liste() {
	return array(
		array( 19601005, 'Pokalsieger', 1960 ),
		array( 19700430, 'Meister', 1969 ),
		array( 19710605, 'Meister', 1970 ),
		array( 19730623, 'Pokalsieger', 1972 ),
		array( 19750521, 'UEFA-Cup-Sieger', 1974 ),
		array( 19750614, 'Meister', 1974 ),
		array( 19760612, 'Meister', 1975 ),
		array( 19770521, 'Meister', 1976 ),
		array( 19790523, 'UEFA-Cup-Sieger', 1978 ),
		array( 19950624, 'Pokalsieger', 1994 ),
	);
}

/**
 * Alle Spielzeiten für das Profil: jahr, liga, platz, S, U, N, tore, gegen, punkte, titel, laeuft, neu.
 * „neu“ ist die Saison von OpenLigaDB, die noch nicht im Archiv steht. Sie läuft, solange Spiele offen sind.
 */
function dct_profil_zeiten() {
	$liste = array();
	foreach ( dct_archiv()['zeiten'] as $z ) {
		$extra = array_values( array_unique( array_map( fn( $t ) => $t[1], array_filter( dct_titel_liste(), fn( $t ) => $t[2] === $z[0] ) ) ) );
		$liste[] = array( 'jahr' => $z[0], 'liga' => $z[1], 'platz' => $z[2], 's' => $z[3], 'u' => $z[4], 'n' => $z[5], 'tore' => $z[6], 'gegen' => $z[7], 'punkte' => $z[8], 'titel' => $extra, 'laeuft' => false, 'neu' => false );
	}
	$d = dct_saison();
	$p = dct_tabelle_da( $d ) ? dct_platz( $d ) : 0;
	$j = $d ? (int) ( $d['jahr'] ?? 0 ) : 0;
	if ( $p && $liste && $j > end( $liste )['jahr'] ) {
		$w = $d['tabelle'][ $p - 1 ];
		$a = array_count_values( array_map( fn( $s ) => dct_ausgang( $s )[0], dct_ligaspiele( $d ) ) );
		$liste[] = array( 'jahr' => $j, 'liga' => ( $d['liga'] ?? 'bl1' ) === 'bl1' ? 1 : 2, 'platz' => $p, 's' => $a['S'] ?? 0, 'u' => $a['U'] ?? 0, 'n' => $a['N'] ?? 0, 'tore' => $w['tore'], 'gegen' => $w['gegen'], 'punkte' => $w['punkte'], 'titel' => 1 === $p && ! dct_ligaspiele( $d, false ) && ( $d['liga'] ?? 'bl1' ) === 'bl1' ? array( 'Meister' ) : array(), 'laeuft' => (bool) dct_ligaspiele( $d, false ), 'neu' => true );
	}
	return $liste;
}

/**
 * Das Höhenprofil: je Spielzeit eine Säule, Platz 1 ist der Gipfel. Die zweite Liga liegt im Tal.
 */
function dct_profil( $zeiten ) {
	$html = '';
	foreach ( $zeiten as $i => $z ) {
		$h     = 2 === $z['liga'] ? 4 : round( ( 19.5 - $z['platz'] ) / 18.5 * 100, 1 );
		$art   = array_filter( array( in_array( 'Meister', $z['titel'], true ) ? 'ist-meister' : '', $z['titel'] && ! in_array( 'Meister', $z['titel'], true ) ? 'ist-pokal' : '', 2 === $z['liga'] ? 'ist-zweite' : '', $z['laeuft'] ? 'ist-laufend' : '' ) );
		$html .= '<li style="--h:' . $h . '%"' . ( $art ? ' class="' . implode( ' ', $art ) . '"' : '' ) . ( 5 === $z['jahr'] % 10 ? ' data-jahr="' . (int) $z['jahr'] . '"' : '' ) . '><i class="screen-reader-text">' . esc_html( dct_zeit_name( $z['jahr'] ) . ': ' . ( 2 === $z['liga'] ? 'zweite Liga, ' : '' ) . 'Platz ' . $z['platz'] . ( $z['titel'] ? ', ' . implode( ' und ', $z['titel'] ) : '' ) ) . '</i></li>';
	}
	return '<ol class="profil__saeulen">' . $html . '</ol>';
}
