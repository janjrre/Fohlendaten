<?php
/**
 * DFB-Pokal und Europapokal seit 1965: der Weg durch jede Spielzeit als Treppe, die Pokalspiele je Gegner
 * und die Seite „Pokal“ mit allen Jahren.
 *
 * daten/pokal.json, je Zeile: Saison, Wettbewerb, Runde, Datum, Ort (1 zu Hause, 0 auswärts, 2 neutral), Gegner, Tore, Gegentore,
 * Verlängerung, Elfmeterschießen, besonderer Spielort, Hinweis. Fehlt der Tag im Datum, widersprechen sich die Quellen.
 * Gebaut wird die Datei mit werkzeuge/pokal.py.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Alle Spiele, das älteste zuerst.
 */
function dct_pokal() {
	static $spiele = null;
	if ( null === $spiele ) {
		$d      = wp_json_file_decode( get_template_directory() . '/daten/pokal.json', array( 'associative' => true ) );
		$spiele = array();
		foreach ( $d['spiele'] ?? array() as $z ) {
			$tag      = (string) $z[3];
			$spiele[] = array(
				'saison'  => (int) $z[0],
				'wett'    => $d['wettbewerbe'][ $z[1] ],
				'runde'   => $z[2],
				'datum'   => gmmktime( 12, 0, 0, (int) substr( $tag, 4, 2 ), (int) ( substr( $tag, 6, 2 ) ?: 15 ), (int) substr( $tag, 0, 4 ) ),
				'sicher'  => 8 === strlen( $tag ),
				'heim'    => (int) $z[4],
				'gegner'  => $z[5],
				'tore'    => (int) ( $z[6] ?? 0 ),
				'gegen'   => (int) ( $z[7] ?? 0 ),
				'lang'    => ! empty( $z[8] ),
				'elfer'   => ! empty( $z[9] ) ? $z[9] : null,
				'ort'     => ! empty( $z[10] ) ? $z[10] : '',
				'hinweis' => $z[11] ?? '',
				'gruppe'  => 'Gruppenphase' === $z[2] ? ( $d['gruppen'][ $z[0] ] ?? 0 ) : 0,
				'zaehlt'  => 'nicht gewertet' !== ( $z[11] ?? '' ),
			);
		}
	}
	return $spiele;
}

/**
 * Die Runden eines Wettbewerbs in ihrer Reihenfolge. Vor dem Achtelfinale gab es im DFB-Pokal mal eine, mal zwei, mal drei.
 */
function dct_pokal_runden( $wett, $jahr ) {
	$ende = array( 'Achtelfinale', 'Viertelfinale', 'Halbfinale', 'Finale' );
	if ( 'DFB-Pokal' === $wett ) {
		$vor = $jahr < 1974 ? 1 : ( $jahr < 1982 || in_array( $jahr, array( 1991, 1992, 1993, 1999 ), true ) ? 3 : 2 );
		return array_merge( array_map( fn( $n ) => $n . '. Runde', range( 1, $vor ) ), $ende );
	}
	$vor = array(
		'UEFA-Cup'         => array( '1. Runde', '2. Runde' ),
		'Champions League' => array( 'Play-off', 'Gruppenphase' ),
		'Europa League'    => array( 'Play-off', 'Gruppenphase', 'Sechzehntelfinale' ),
	);
	return array_merge( $vor[ $wett ] ?? array( '1. Runde' ), $ende );
}

/**
 * Die Wege einer Spielzeit, erst DFB-Pokal, dann Europa: art, name, schritte, rest (Runden, die Gladbach nicht mehr erreichte), titel.
 * Ein Schritt hat runde, wett, spiele, weiter und satz.
 */
function dct_pokal_wege( $jahr ) {
	static $alle = null;
	if ( null === $alle ) {
		$alle = array();
		foreach ( dct_pokal() as $s ) {
			$art = 'DFB-Pokal' === $s['wett'] ? 'dfb' : 'europa';
			$alle[ $s['saison'] ][ $art ][ $s['wett'] . $s['runde'] ][] = $s;
		}
	}
	$wege  = array();
	$titel = array( '1972dfb', '1994dfb', '1974europa', '1978europa' );
	foreach ( $alle[ $jahr ] ?? array() as $art => $runden ) {
		$weg = array( 'art' => $art, 'jahr' => $jahr, 'titel' => in_array( $jahr . $art, $titel, true ), 'schritte' => array() );
		foreach ( array_values( $runden ) as $i => $spiele ) {
			$s      = $spiele[0];
			$danach = array_values( $runden )[ $i + 1 ][0] ?? null;
			$um     = $danach && $danach['wett'] !== $s['wett'];
			$satz   = '';
			if ( $s['gruppe'] ) {
				$satz = 'Platz ' . $s['gruppe'] . ( $um ? ', weiter in der ' . $danach['wett'] : '' );
			} elseif ( $um ) {
				$satz = 'Weiter in der ' . $danach['wett'];
			} elseif ( 2 === count( $spiele ) && array_sum( array_column( $spiele, 'tore' ) ) === array_sum( array_column( $spiele, 'gegen' ) ) && ! array_filter( $spiele, fn( $x ) => $x['elfer'] || ! $x['zaehlt'] ) ) {
				$satz = ( $danach ? 'Weiter' : ( 'Finale' === $s['runde'] ? 'Verloren' : 'Raus' ) ) . ' durch die Auswärtstore';
			}
			$weg['schritte'][] = array(
				'runde'  => $s['runde'],
				'wett'   => $s['wett'],
				'spiele' => $spiele,
				'weiter' => $danach ? ! $um || (bool) $s['gruppe'] : $weg['titel'],
				'satz'   => $satz,
			);
		}
		$namen       = array_unique( array_column( $weg['schritte'], 'wett' ) );
		$letzter     = end( $weg['schritte'] );
		$folge       = dct_pokal_runden( $letzter['wett'], $jahr );
		$weg['name'] = dct_pokal_name( implode( ' und ', $namen ) );
		$weg['rest'] = array_slice( $folge, (int) array_search( $letzter['runde'], $folge, true ) + 1 );
		// Ein Bundesligist musste 1991 in der ersten Runde nicht spielen.
		if ( 'dfb' === $art && '2. Runde' === $weg['schritte'][0]['runde'] ) {
			array_unshift( $weg['schritte'], array( 'runde' => '1. Runde', 'wett' => 'DFB-Pokal', 'spiele' => array(), 'weiter' => true, 'satz' => 'Freilos' ) );
		}
		$wege[] = $weg;
	}
	return $wege;
}

/**
 * „Pokalsieger“, „Finale verloren“, „Aus im Achtelfinale“, „Aus in der 2. Runde“
 */
function dct_pokal_ende( $weg ) {
	$runde = end( $weg['schritte'] )['runde'];
	if ( $weg['titel'] ) {
		return 'dfb' === $weg['art'] ? 'Pokalsieger' : 'UEFA-Cup-Sieger';
	}
	return 'Finale' === $runde ? 'Finale verloren' : 'Aus ' . ( str_ends_with( $runde, 'finale' ) ? 'im ' : ( 'Play-off' === $runde ? 'in den ' : 'in der ' ) ) . $runde . ( 'Play-off' === $runde ? 's' : '' );
}

/**
 * „2:1 n. V.“, „1:1 n. V., 6:7 i. E.“
 */
function dct_pokal_ergebnis( $s ) {
	return $s['tore'] . ':' . $s['gegen'] . ( $s['elfer'] ? ', ' . $s['elfer'][0] . ':' . $s['elfer'][1] . " i.\u{a0}E." : ( $s['lang'] ? " n.\u{a0}V." : '' ) );
}

function dct_pokal_wo( $s ) {
	return ( $s['ort'] ? 'in ' . $s['ort'] : ( $s['heim'] ? 'zu Hause' : 'auswärts' ) );
}

/**
 * „im DFB-Pokal“, „in der Champions League“, „im Europapokal der Landesmeister“
 */
function dct_pokal_im( $wett ) {
	return ( str_ends_with( $wett, 'League' ) ? 'in der ' : 'im ' ) . dct_pokal_name( $wett );
}

function dct_pokal_name( $wett ) {
	return strtr( $wett, array( 'Landesmeister' => 'Europapokal der Landesmeister', 'Pokalsieger' => 'Europapokal der Pokalsieger' ) );
}

/**
 * Alle Spiele aus Pokal, Europapokal, Relegation und die aus dct_sonderspiele() als Zeilen wie im Spielarchiv, für die Seite „Geburtstag“: Tag (negativ, wenn nur der Monat feststeht), Ort (1 zu Hause, 0 auswärts, 2 woanders),
 * Gegner, Tore, Gegentore, Gladbachs Torschützen, Wettbewerb mit Runde, Weg zum Spielzettel.
 */
function dct_pokal_zeilen() {
	$aus = array();
	foreach ( array_merge( dct_pokal(), dct_extraspiele() ) as $s ) {
		$tag   = dct_tag( $s['datum'] );
		$was   = dct_wett_runde( array( 'wett' => dct_pokal_name( $s['wett'] ), 'runde' => $s['runde'] ) ) . ( $s['ort'] ? ' in ' . $s['ort'] : '' );
		$was  .= $s['elfer'] ? ', ' . $s['elfer'][0] . ':' . $s['elfer'][1] . ' im Elfmeterschießen' : ( $s['lang'] ? ', nach Verlängerung' : '' );
		$aus[] = array( $s['sicher'] ? $tag : -$tag, $s['heim'], $s['gegner'], $s['tore'], $s['gegen'], str_starts_with( $s['hinweis'], 'Tor' ) ? $s['hinweis'] : '', $was . ( $s['zaehlt'] ? '' : ', später nicht gewertet' ), str_replace( home_url( '/saison/' ), '', dct_pokal_zettel_url( $s ) ) );
	}
	return $aus;
}

function dct_pokal_tag( $s ) {
	return wp_date( $s['sicher'] ? 'j. F Y' : 'F Y', $s['datum'] );
}

/**
 * Womit der Weg endete: „1:2 gegen Frankfurt“, „2:2 und 1:1 gegen Real Madrid“
 */
function dct_pokal_letztes( $weg ) {
	$ende   = end( $weg['schritte'] );
	$spiele = array_values( array_filter( $ende['spiele'], fn( $s ) => $s['zaehlt'] ) );
	if ( $ende['spiele'][0]['gruppe'] ) {
		return $ende['satz'];
	}
	return implode( ' und ', array_map( 'dct_pokal_ergebnis', $spiele ) ) . ' gegen ' . dct_gegner_den( $spiele[0]['gegner'] );
}

/**
 * Adresse der Gegnerseite. Nur der genaue Name zählt, „Bayern Amateure“ sind nicht Bayern.
 */
function dct_pokal_gegner_url( $name ) {
	return isset( dct_duell_vereine()[ $name ] ) ? dct_duell_url( $name ) : '';
}

/**
 * Geschichten, die von einem dieser Spiele handeln: Tag (Ymd) => Beitrag.
 */
function dct_pokal_geschichten() {
	static $aus = null;
	if ( null === $aus ) {
		$aus = array();
		foreach ( dct_tag_geschichten() as $tag => $liste ) {
			foreach ( $liste as $g ) {
				$aus[ $g[1] . $tag ] = $g[0];
			}
		}
	}
	return $aus;
}

/**
 * Der Weg als Treppe. Jede Stufe ist eine Runde, die letzte schwarze ist das Aus. Jedes Ergebnis führt zum Spielzettel, auf dem Spielzettel selbst
 * ($hier) ist das eigene unterstrichen statt verlinkt.
 */
function dct_pokal_treppe( $weg, $ebene = 'h3', $hier = null ) {
	$html = '';
	$i    = 0;
	$wett = '';
	$mehr = count( array_unique( array_column( $weg['schritte'], 'wett' ) ) ) > 1;
	$unter = 'h' . ( (int) substr( $ebene, 1 ) + 1 );
	foreach ( $weg['schritte'] as $s ) {
		$gruppe = $s['spiele'] && $s['spiele'][0]['gruppe'];
		$wer    = $s['spiele'] && ! $gruppe ? $s['spiele'][0]['gegner'] : '';
		$url    = $wer ? dct_pokal_gegner_url( $wer ) : '';
		$innen  = '<' . $unter . '>' . esc_html( $s['runde'] ) . ( $mehr && $wett !== $s['wett'] ? ' <small>' . esc_html( $s['wett'] ) . '</small>' : '' ) . '</' . $unter . '>';
		$wett   = $s['wett'];
		$innen .= $wer ? '<p class="stufe__wer">' . ( $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $wer ) . '</a>' : esc_html( $wer ) ) . '</p>' : '';
		$story  = null;
		foreach ( $s['spiele'] as $x ) {
			$selbst = $hier && $hier['zeit'] === $x['datum'] && ( $x['sicher'] || $hier['heim'] === (bool) $x['heim'] );
			$zettel = $selbst ? '' : dct_pokal_zettel_url( $x );
			$stand  = (int) $x['tore'] . ':' . (int) $x['gegen'];
			$innen .= '<p class="stufe__spiel' . ( $gruppe ? ' ist-' . dct_duell_art( $x ) : '' ) . ( $x['zaehlt'] ? '' : ' ist-weg' ) . ( $selbst ? ' ist-hier' : '' ) . '">' . ( $selbst ? '<span class="screen-reader-text">Dieses Spiel: </span>' : '' ) . '<b>' . ( $zettel ? '<a href="' . esc_url( $zettel ) . '" aria-label="' . esc_attr( $stand . ' gegen ' . $x['gegner'] . ', zum Spielzettel' ) . '">' . $stand . '</a>' : $stand ) . '</b> <small>' . ( $gruppe ? '<strong>' . esc_html( $x['gegner'] ) . '</strong> ' : '' )
				. ( $x['elfer'] ? '<strong>' . esc_html( $x['elfer'][0] . ':' . $x['elfer'][1] . ' im Elfmeterschießen' ) . '</strong> ' : ( $x['lang'] ? '<strong>nach Verlängerung</strong> ' : '' ) )
				. esc_html( dct_pokal_wo( $x ) ) . ', ' . esc_html( str_replace( '. ', ".\u{a0}", $gruppe && $x['sicher'] ? wp_date( 'j. F', $x['datum'] ) : dct_pokal_tag( $x ) ) ) . ( $x['hinweis'] ? '<br>' . esc_html( ucfirst( $x['hinweis'] ) ) : '' ) . '</small></p>';
			$story  = $story ?? ( dct_pokal_geschichten()[ dct_tag( $x['datum'] ) ] ?? null );
		}
		$innen .= $s['satz'] ? '<p class="stufe__satz">' . esc_html( $s['satz'] ) . '</p>' : '';
		$innen .= $story ? '<p class="stufe__satz"><a class="pfeil" href="' . esc_url( get_permalink( $story ) ) . '">Die Geschichte dazu</a></p>' : '';
		$innen .= $weg['titel'] && 'Finale' === $s['runde'] ? '<p class="stufe__jahr" aria-hidden="true">' . ( $weg['jahr'] + 1 ) . '</p>' : '';
		$html  .= '<li class="stufe ' . ( $s['weiter'] ? 'ist-weiter' : 'ist-aus' ) . ( $gruppe ? ' ist-gruppe' : '' ) . ( $weg['titel'] && 'Finale' === $s['runde'] ? ' ist-titel' : '' ) . '" style="--i:' . $i++ . '">' . $innen . '</li>';
	}
	foreach ( $weg['rest'] as $runde ) {
		$html .= '<li class="stufe ist-offen" style="--i:' . $i++ . '" aria-hidden="true"><span>' . esc_html( $runde ) . '</span></li>';
	}
	$gruppen = array_filter( $weg['schritte'], fn( $s ) => $s['spiele'] && $s['spiele'][0]['gruppe'] );
	$spalten = implode( ' ', array_map( fn( $s ) => $s && $s['spiele'] && $s['spiele'][0]['gruppe'] ? 'minmax(0,3.2fr)' : 'minmax(0,1fr)', array_merge( $weg['schritte'], array_fill( 0, count( $weg['rest'] ), null ) ) ) );
	// Weiche Trennstellen: Die Stufen sind schmal, die Wörter lang.
	$html = str_replace( array( 'Elfmeterschießen', 'Sechzehntelfinale', 'Auswärtstore' ), array( "Elfmeter\u{ad}schießen", "Sechzehntel\u{ad}finale", "Auswärts\u{ad}tore" ), $html );
	return '<div class="weg' . ( $weg['titel'] ? ' ist-gewonnen' : '' ) . ( $gruppen ? ' hat-gruppe' : '' ) . '"><' . $ebene . '>' . esc_html( $weg['name'] ) . ' <span>' . esc_html( dct_pokal_ende( $weg ) ) . '</span></' . $ebene . '><ol class="treppe" style="--n:' . $i . ';--spalten:' . $spalten . '">' . $html . '</ol></div>';
}

/**
 * Abschnitt auf der Seite einer Spielzeit.
 */
function dct_pokal_abschnitt( $jahr ) {
	$wege = dct_pokal_wege( $jahr );
	if ( ! $wege ) {
		return '';
	}
	$seite = dct_pokal_seite();
	return '<section class="pokal" aria-labelledby="z-pokal"><h2 class="ueberschrift" id="z-pokal">' . ( count( $wege ) > 1 ? 'Pokal und Europa' : 'Im Pokal' ) . '</h2>'
		. implode( '', array_map( 'dct_pokal_treppe', $wege ) ) . dct_sonder_saison( $jahr )
		. '<p class="klein">' . ( $seite ? '<a class="pfeil" href="' . esc_url( get_permalink( $seite ) ) . '">Wie weit Gladbach sonst kam</a> ' : '' ) . '<span>' . dct_pokal_quelle() . '</span></p></section>';
}

/**
 * Abschnitt auf der Seite eines Gegners: alle Duelle in Pokal und Europa, das jüngste zuerst.
 */
function dct_pokal_duelle( $name ) {
	$spiele = array_values( array_filter( dct_pokal(), fn( $s ) => $s['gegner'] === $name ) );
	if ( ! $spiele ) {
		return '';
	}
	// Wie oft kam Gladbach weiter? Ein Hin- und Rückspiel zählt als eine Runde.
	$runden = array( 0, 0 );
	foreach ( array_unique( array_column( $spiele, 'saison' ) ) as $jahr ) {
		foreach ( dct_pokal_wege( $jahr ) as $weg ) {
			foreach ( $weg['schritte'] as $s ) {
				if ( $s['spiele'] && $s['spiele'][0]['gegner'] === $name ) {
					++$runden[ $s['weiter'] ? 0 : 1 ];
				}
			}
		}
	}
	$html = '';
	usort( $spiele, fn( $a, $b ) => $b['datum'] <=> $a['datum'] );
	foreach ( $spiele as $s ) {
		$zeile = dct_pokal_geschichten()[ dct_tag( $s['datum'] ) ] ?? null;
		$url   = dct_pokal_zettel_url( $s );
		$html .= '<li class="ist-' . ( $s['elfer'] ? ( $s['elfer'][0] > $s['elfer'][1] ? 's' : 'n' ) : dct_duell_art( $s ) ) . '"><b>' . (int) $s['tore'] . ':' . (int) $s['gegen'] . '</b><p>' . ( $url ? '<a class="gegen__weg" href="' . esc_url( $url ) . '">' : '' ) . esc_html( dct_pokal_name( $s['wett'] ) . ', ' . $s['runde'] )
			. '<small>' . esc_html( dct_pokal_wo( $s ) . ', ' . preg_replace( '/ (?=\d{4}$)/', "\u{a0}", dct_pokal_tag( $s ) ) . ( $s['elfer'] ? ', ' . $s['elfer'][0] . ':' . $s['elfer'][1] . ' im Elfmeterschießen' : ( $s['lang'] ? ', nach Verlängerung' : '' ) ) . ( $s['hinweis'] ? '. ' . ucfirst( $s['hinweis'] ) : '' ) ) . '</small>'
			. ( $url ? '</a>' : '' ) . ( $zeile ? '<a class="pfeil" href="' . esc_url( get_permalink( $zeile ) ) . '">' . esc_html( dct_kurztitel( $zeile ) ) . '</a>' : '' ) . '</p></li>';
	}
	$summe = array_sum( $runden );
	// Im DFB-Pokal gab es nach einem Remis früher ein zweites Spiel. Dann stehen in der Liste mehr Spiele als Duelle.
	// Nur 1971/72 und 1972/73 gab es auch dort Hin- und Rückspiel.
	$dfb   = array_filter( $spiele, fn( $s ) => 'DFB-Pokal' === $s['wett'] && ! in_array( (int) $s['saison'], array( 1971, 1972 ), true ) );
	$neu   = array_keys( array_filter( array_count_values( array_map( fn( $s ) => (int) $s['saison'], $dfb ) ), fn( $n ) => $n > 1 ) );
	$neu   = array_map( fn( $jahr ) => wp_date( 'Y', max( array_column( array_filter( $dfb, fn( $s ) => (int) $s['saison'] === $jahr ), 'datum' ) ) ), array_reverse( $neu ) );
	$satz  = 1 === $summe ? ( $runden[0] ? 'Ein Duell, und Gladbach kam weiter.' : 'Ein Duell, und Gladbach schied aus.' )
		: ( ! $runden[1] ? dct_zahlwort( $summe, true ) . ' Duelle, und Gladbach kam jedes Mal weiter.' : ( ! $runden[0] ? dct_zahlwort( $summe, true ) . ' Duelle, und Gladbach schied jedes Mal aus.' : dct_zahlwort( $summe, true ) . ' Duelle: ' . dct_mal( $runden[0], true ) . ' kam Gladbach weiter, ' . dct_mal( $runden[1] ) . ' der Gegner.' ) );
	$satz .= $neu ? ' ' . dct_aufzaehlung( $neu ) . ' gab es ein Wiederholungsspiel.' : '';
	return '<section class="gegen__pokal archiv__liste zeit__spiele" aria-labelledby="d-pokal"><h2 class="ueberschrift" id="d-pokal">' . esc_html( array_filter( $spiele, fn( $s ) => 'DFB-Pokal' !== $s['wett'] ) ? 'Im Pokal und in Europa' : 'Im Pokal' ) . '</h2><p>' . esc_html( $satz ) . '</p><ol reversed>' . $html . '</ol></section>';
}

function dct_pokal_quelle( $elfer = false ) {
	return ( $elfer ? 'Schützen im Elfmeterschießen: <a href="https://datencenter.dfb.de/" rel="noopener">DFB-Datencenter</a>. ' : '' ) . 'Pokalspiele: <a href="https://www.rsssf.org/" rel="noopener">RSSSF</a>, <a href="https://de.wikipedia.org/wiki/DFB-Pokal" rel="noopener">Wikipedia</a> und <a href="https://www.openligadb.de/" rel="noopener">OpenLigaDB</a>, miteinander abgeglichen.';
}

function dct_pokal_seite() {
	$seite = dct_seite( 'pokal' );
	return $seite && 'publish' === get_post_status( $seite ) ? $seite : null;
}

/**
 * Wie weit es ging, für alle Jahre vergleichbar: 7 Titel, 6 Finale, 5 Halbfinale, 4 Viertelfinale, 3 Achtelfinale, 2 kurz davor, 1 gleich raus.
 */
function dct_pokal_stufe( $weg ) {
	$runde = end( $weg['schritte'] )['runde'];
	return $weg['titel'] ? 7 : ( array( 'Finale' => 6, 'Halbfinale' => 5, 'Viertelfinale' => 4, 'Achtelfinale' => 3, '3. Runde' => 2, '2. Runde' => 2, 'Sechzehntelfinale' => 2 )[ $runde ] ?? 1 );
}

/**
 * Jede Spielzeit seit 1965: Jahr => array( 'dfb' => Weg, 'europa' => Weg oder null ).
 */
function dct_pokal_jahre() {
	static $aus = null;
	if ( null === $aus ) {
		$aus = array();
		foreach ( array_unique( array_column( dct_pokal(), 'saison' ) ) as $jahr ) {
			$aus[ $jahr ] = array_column( dct_pokal_wege( $jahr ), null, 'art' );
		}
		ksort( $aus );
	}
	return $aus;
}

/**
 * Alle Endspiele: Jahr, Wettbewerb, gewonnen, Text, Spielzeit, Tag, das letzte Spiel. Das von 1960 liegt vor den Daten, belegt bei RSSSF und Wikipedia.
 */
function dct_pokal_endspiele() {
	$aus = array( array( 1960, 'DFB-Pokal', true, '3:2 gegen Karlsruhe', 0, 0, null ) );
	foreach ( dct_pokal_jahre() as $jahr => $wege ) {
		foreach ( $wege as $weg ) {
			if ( 'Finale' === end( $weg['schritte'] )['runde'] ) {
				$spiele = end( $weg['schritte'] )['spiele'];
				$aus[]  = array( $jahr + 1, $weg['name'], $weg['titel'], dct_pokal_letztes( $weg ), $jahr, end( $spiele )['datum'], end( $spiele ) );
			}
		}
	}
	usort( $aus, fn( $a, $b ) => $a[5] <=> $b[5] );
	return $aus;
}

/**
 * Alle Elfmeterschießen, das älteste zuerst.
 */
function dct_pokal_elfmeter() {
	return array_values( array_filter( dct_pokal(), fn( $s ) => $s['elfer'] ) );
}

/**
 * Was auffällt: array( Zahl, Überschrift, Text, Adresse des Spiels ).
 */
function dct_pokal_auffaellig() {
	$aus = array();
	$ort = fn( $s ) => 'gegen ' . dct_gegner_den( $s['gegner'] ) . ', ' . dct_pokal_tag( $s );
	foreach ( array( 'im DFB-Pokal' => true, 'in Europa' => false ) as $name => $dfb ) {
		$spiele = array_values( array_filter( dct_pokal(), fn( $s ) => $s['zaehlt'] && ( 'DFB-Pokal' === $s['wett'] ) === $dfb ) );
		foreach ( array( 'Höchster Sieg ' => 1, 'Höchste Niederlage ' => -1 ) as $was => $v ) {
			usort( $spiele, fn( $a, $b ) => array( $v * ( $b['tore'] - $b['gegen'] ), $v > 0 ? $b['tore'] : $b['gegen'], $b['datum'] ) <=> array( $v * ( $a['tore'] - $a['gegen'] ), $v > 0 ? $a['tore'] : $a['gegen'], $a['datum'] ) );
			$aus[] = array( $spiele[0]['tore'] . ':' . $spiele[0]['gegen'], $was . $name, dct_gleich_hoch( $spiele, $ort ), dct_pokal_zettel_url( $spiele[0] ) );
		}
	}
	$oft   = array_count_values( array_map( fn( $s ) => $s['gegner'], dct_pokal() ) );
	arsort( $oft );
	$wer   = (string) key( $oft );
	$dfb   = count( array_filter( dct_pokal(), fn( $s ) => $s['gegner'] === $wer && 'DFB-Pokal' === $s['wett'] ) );
	$aus[] = array( reset( $oft ), 'Spiele gegen ' . dct_gegner_den( $wer ), 'so oft wie gegen keinen anderen' . ( $dfb && $dfb < reset( $oft ) ? ', davon ' . dct_zahlwort( $dfb ) . ' im DFB-Pokal' : '' ) );
	$start = count( array_filter( dct_pokal_jahre(), fn( $w ) => isset( $w['europa'] ) ) );
	$aus[] = array( $start, 'Spielzeiten in Europa', 'am längsten fehlte Gladbach von 1996 bis 2012' );
	return $aus;
}

/**
 * Alle Gegner in Europa nach dem Alphabet: Name => Spiele.
 */
function dct_pokal_europa() {
	return dct_pokal_nach_gegner( fn( $s ) => 'DFB-Pokal' !== $s['wett'] );
}

/**
 * Dasselbe für den DFB-Pokal. Zweite Mannschaften wie „Bayern Amateure“ sind eigene Gegner.
 */
function dct_pokal_dfb() {
	return dct_pokal_nach_gegner( fn( $s ) => 'DFB-Pokal' === $s['wett'] );
}

function dct_pokal_nach_gegner( $welche ) {
	$aus = array();
	foreach ( array_filter( dct_pokal(), $welche ) as $s ) {
		$aus[ $s['gegner'] ][] = $s;
	}
	uksort( $aus, fn( $a, $b ) => strnatcasecmp( dct_duell_kurz( $a ), dct_duell_kurz( $b ) ) );
	return $aus;
}

/**
 * Gegner aus dem DFB-Pokal, gegen die es nie ein Ligaspiel gab. Zählt nach den Spielen und nicht nach den Links,
 * denn die gibt es erst, wenn die Seite „Gladbach gegen alle“ veröffentlicht ist.
 */
function dct_pokal_nie_liga() {
	return array_keys( array_diff_key( dct_pokal_dfb(), dct_duell_vereine() ) );
}

/**
 * Die Gegner zum Aufklappen, darunter jeweils ihre Spiele. $vor steht vor dem Anker, denn Frankfurt oder Schalke gab es in beiden Wettbewerben.
 */
function dct_pokal_gegnerliste( $gegner, $vor ) {
	$html = '';
	foreach ( $gegner as $name => $liste ) {
		$punkte = '';
		$spiele = '';
		foreach ( $liste as $s ) {
			$art     = $s['zaehlt'] ? esc_attr( dct_duell_art( $s ) ) : 'weg';
			$zusatz  = $s['elfer'] ? ', ' . $s['elfer'][0] . ':' . $s['elfer'][1] . ' im Elfmeterschießen' : ( $s['lang'] ? ', nach Verlängerung' : '' );
			$punkte .= '<i class="ist-' . $art . '"></i>';
			$url     = dct_pokal_zettel_url( $s );
			$was     = esc_html( $s['runde'] . ', ' . dct_pokal_wo( $s ) );
			$spiele .= '<li class="ist-' . $art . '"><b>' . (int) $s['tore'] . ':' . (int) $s['gegen'] . '</b><p>' . ( $url ? '<a href="' . esc_url( $url ) . '">' . $was . '</a>' : $was ) . '<small>' . esc_html( dct_pokal_tag( $s ) . $zusatz . ( $s['zaehlt'] ? '' : ', nicht gewertet' ) ) . '</small></p></li>';
		}
		$html .= '<li><details id="' . esc_attr( $vor . dct_duell_kurz( $name ) ) . '"><summary><b>' . esc_html( $name ) . '</b> <span class="duellpunkte" aria-hidden="true">' . $punkte . '</span><span class="screen-reader-text">' . esc_html( dct_menge( count( $liste ), 'Spiel', 'Spiele' ) ) . '</span></summary><ol>' . $spiele . '</ol></details></li>';
	}
	return '<details class="europaweit__alle klapp"><summary>' . esc_html( 'Alle von ' . array_key_first( $gegner ) . ' bis ' . array_key_last( $gegner ) ) . '</summary><ul>' . $html . '</ul></details>';
}

function dct_pokal_zeile( $weg ) {
	return $weg ? '<b>' . esc_html( dct_pokal_ende( $weg ) ) . '</b> <span>' . esc_html( dct_pokal_letztes( $weg ) ) . '</span>' : '';
}
