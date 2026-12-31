<?php
/**
 * Suche: über den Beiträgen stehen die passenden Seiten zum Nachschlagen, also Gegner, Spielzeit, Trainer,
 * Ergebnis, Begriff oder Werkzeug.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Bis zu acht Treffer: array( Art, Titel, Text, Adresse ).
 */
function dct_suche_treffer( $frage ) {
	$q = dct_duell_kurz( mb_substr( $frage, 0, 80 ) );
	if ( strlen( $q ) < 2 ) {
		return array();
	}
	// Ganze Wörter vergleichen: „hsv“ trifft den HSV, „ulm“ nicht „Kulmbach“. Ab vier Buchstaben reicht der Anfang.
	$hat = fn( $wort ) => str_contains( "-$q-", "-$wort-" ) || ( strlen( $q ) > 3 && str_starts_with( $wort, $q ) );
	// „live“ meint die Seite, nicht Liverpool: Was genau so heißt, kommt vor dem, was nur so anfängt.
	$seiten = dct_suche_werkzeuge( $q );
	$genau  = array_filter( $seiten, fn( $t ) => $t[4] );
	$aus    = array_merge( dct_suche_saison( $q ), dct_suche_tag( $frage ), $genau, dct_suche_spieler( $q, $hat ), dct_suche_gegner( $q, $hat, $frage ), dct_suche_europa( $q, $hat ), dct_suche_spielzeiten( $frage ), dct_suche_trainer( $hat ), dct_suche_torjaeger( $hat ), dct_suche_tore( $hat ), dct_suche_ergebnis( $frage ), dct_suche_begriffe( $hat ), array_diff_key( $seiten, $genau ) );
	return array_slice( array_filter( $aus, fn( $t ) => $t[3] ), 0, 8 );
}

/**
 * Wonach am häufigsten gesucht wird: Tabelle, Termine, das nächste Spiel und die Ergebnisse.
 */
function dct_suche_saison( $q ) {
	$seite = get_page_by_path( 'saison' );
	$d     = $seite && 'publish' === get_post_status( $seite ) ? dct_saison() : null;
	if ( ! $d ) {
		return array();
	}
	$url = get_permalink( $seite );
	$hat = fn( ...$worte ) => (bool) array_filter( $worte, fn( $w ) => str_starts_with( $q, $w ) || ( strlen( $q ) > 4 && str_starts_with( $w, $q ) ) || str_contains( $q, "-$w" ) );
	$aus = array();
	$nr  = preg_match( '/(?<!\d)(\d{1,2})-?spieltag|spieltag-(\d{1,2})(?!\d)/', $q, $m ) ? (int) end( $m ) : 0;
	if ( $nr && isset( dct_spieltage( dct_liga( true ) ?? array( 'spiele' => array() ) )[ $nr ] ) ) {
		$t     = dct_spieltage( dct_liga( true ) )[ $nr ];
		$aus[] = array( 'Spieltag', $nr . '. Spieltag', array_filter( $t['spiele'], fn( $s ) => isset( $s['tore'] ) ) ? 'Alle Ergebnisse und die Tabelle danach' : 'Alle Spiele und ihre Chancen', dct_spieltag_url( $nr ) );
	}
	if ( $hat( 'tabelle', 'tabellenplatz', 'tabellenstand', 'platzierung' ) ) {
		$platz = dct_tabelle_da( $d ) ? dct_platz( $d ) - 1 : false;
		$aus[] = array( 'Saison', 'Tabelle', false === $platz ? 'Bundesliga, dazu nur Heim, nur auswärts und die Pausentabelle' : 'Gladbach ist ' . ( $platz + 1 ) . '. mit ' . dct_menge( $d['tabelle'][ $platz ]['punkte'], 'Punkt', 'Punkten' ), $url . '#s-tabelle' );
	}
	$bald = $hat( 'spielplan', 'termine', 'kalender', 'naechste-', 'naechstes-', 'wann-spielt', 'anstoss', 'anpfiff', 'heute' );
	$n    = $bald ? dct_naechstes_spiel() : null;
	if ( $n ) {
		$aus[] = array( 'Nächstes Spiel', $n['heim'] . ' gegen ' . $n['gast'], ucfirst( dct_spieltag_zeit( $n['zeit'] ) ), $n['link'] ? $n['link'] : $url );
	}
	if ( $bald ) {
		$aus[] = array( 'Saison', 'Spielplan', 'Die nächsten Termine und der Kalender fürs Handy', $url . '#s-bald' );
	}
	if ( $hat( 'ergebnisse', 'resultate', 'letztes-spiel', 'letzte-spiele', 'letzten-spiele' ) ) {
		$letzte = array_filter( $d['spiele'] ?? array(), fn( $s ) => ! dct_offen( $s ) && dct_ausgang( $s ) );
		$l      = $letzte ? end( $letzte ) : null;
		$aus[]  = array( 'Saison', 'Ergebnisse', $l ? 'Zuletzt ' . ( $l['heim'] ? $l['tore'][0] . ':' . $l['tore'][1] : $l['tore'][1] . ':' . $l['tore'][0] ) . ' ' . dct_gegen( $l ) : 'Alle Spiele dieser Saison', $url . '#s-ergebnisse' );
	}
	return $aus;
}

/**
 * Wer im Kader so heißt. Stehen genau zwei Namen da, will jemand die beiden vergleichen.
 */
function dct_suche_spieler( $q, $hat ) {
	if ( ! dct_spieler_seite( 'spieler' ) ) {
		return array();
	}
	$alle = dct_spieler_alle();
	$wer  = array_values( array_filter( $alle, fn( $s ) => $hat( $s['id'] ) || $hat( dct_duell_kurz( dct_spieler_nachname( $s ) ) ) ) );
	$zwei = 2 === count( $wer ) && ! array_filter( $wer, 'dct_spieler_weg' ) ? dct_spieler_vergleich_url( $wer[0]['id'], $wer[1]['id'] ) : '';
	// Nur ein Vorname: Dann sind alle gemeint, die so heißen. „Hans Meyer“ meint keinen anderen Hans.
	$wer = $wer || str_contains( $q, '-' ) ? $wer : array_filter( $alle, fn( $s ) => $hat( strtok( $s['id'], '-' ) ) );
	$aus = array_map( fn( $s ) => array( 'Spieler', $s['name'], dct_spieler_weg( $s ) ? $s['pos'] . ', spielte ' . dct_spieler_bis( $s ) . ' für Gladbach' : 'Nummer ' . $s['nr'] . ', ' . $s['pos'], dct_spieler_url( $s['id'] ) ), array_slice( array_values( $wer ), 0, 4 ) );
	return array_merge( $zwei ? array( array( 'Vergleich', dct_spieler_nachname( $wer[0] ) . ' oder ' . dct_spieler_nachname( $wer[1] ) . '?', 'Die beiden nebeneinander', $zwei ) ) : array(), $aus );
}

function dct_suche_gegner( $q, $hat, $frage ) {
	if ( ! dct_duelle_seite() ) {
		return array();
	}
	$namen = array(
		'bvb' => 'Dortmund', 'effzeh' => 'Köln', 'derby' => 'Köln', 's04' => 'Schalke', 'vfb' => 'Stuttgart', 'werder' => 'Bremen', 'eintracht-frankfurt' => 'Frankfurt', 'sge' => 'Frankfurt', 'hamburg' => 'HSV', 'hamburger-sv' => 'HSV',
		'bayer' => 'Leverkusen', 'fcb' => 'Bayern', 'fc-bayern' => 'Bayern', 'bayern-muenchen' => 'Bayern', 'rb' => 'Leipzig', 'rbl' => 'Leipzig', 'tsg' => 'Hoffenheim', 'fck' => 'Kaiserslautern', 'msv' => 'Duisburg', 'meiderich' => 'Duisburg', 'meidericher' => 'Duisburg',
		'union' => 'Union Berlin', 'arminia' => 'Bielefeld', 'club' => 'Nürnberg', 'fcn' => 'Nürnberg', 'ksc' => 'Karlsruhe', 'vfl-wolfsburg' => 'Wolfsburg', 'fca' => 'Augsburg', 'fsv' => 'Mainz', 'sechzig' => '1860 München', 'loewen' => '1860 München', 'alemannia' => 'Aachen', 'rwe' => 'Essen', 'kickers' => 'Offenbach', 'waldhof' => 'Mannheim', 'hansa' => 'Rostock', 'tebe' => 'Tennis Borussia Berlin',
	);
	$vereine = dct_duell_vereine();
	$wahl    = array();
	foreach ( array_keys( $vereine ) as $name ) {
		if ( $hat( dct_duell_kurz( (string) $name ) ) ) {
			$wahl[ $name ] = true;
		}
	}
	foreach ( $namen as $kurz => $name ) {
		if ( str_contains( "-$q-", "-$kurz-" ) && isset( $vereine[ $name ] ) ) {
			$wahl[ $name ] = true;
		}
	}
	// Nur die Stadt genannt: Dann sind alle gemeint, die von dort kommen.
	foreach ( $wahl ? array() : array( 'muenchen' => array( 'Bayern', '1860 München' ), 'berlin' => array( 'Hertha', 'Union Berlin' ), 'lautern' => array( 'Kaiserslautern' ) ) as $stadt => $dort ) {
		foreach ( str_contains( "-$q-", "-$stadt-" ) ? $dort : array() as $name ) {
			$wahl += isset( $vereine[ $name ] ) ? array( $name => true ) : array();
		}
	}
	// „Union Berlin“ und „Hertha“ enthalten sonst auch kürzere Namen: Der längere gewinnt.
	$wahl = array_filter( array_map( 'strval', array_keys( $wahl ) ), fn( $n ) => ! array_filter( array_keys( $wahl ), fn( $m ) => $m !== $n && str_contains( '-' . dct_duell_kurz( (string) $m ) . '-', '-' . dct_duell_kurz( $n ) . '-' ) && str_contains( "-$q-", '-' . dct_duell_kurz( (string) $m ) . '-' ) ) );
	$wahl   = array_slice( array_values( $wahl ), 0, 3 );
	$jahr   = (int) ( dct_saison()['jahr'] ?? 0 );
	$letzte = array();
	foreach ( array_reverse( dct_zettel_kette( $jahr ) ) as $z ) {
		$name = dct_gegner_heute( dct_archiv_verein( $z['gegner'] ) ?: $z['gegner'] );
		if ( in_array( $name, $wahl, true ) && ! isset( $letzte[ $name ] ) ) {
			$letzte[ $name ] = array( 'Spielzettel', dct_zettel_paarung( $z ) . ( $z['tore'] ? ' ' . dct_zettel_stand( $z ) : wp_date( ' \\a\\m j. F', $z['zeit'] ) ), $z['tore'] ? dct_zettel_titel( $z ) : dct_vorschau_titel( $z ), dct_zettel_url( $z, $jahr ) );
		}
	}
	// „Bayern 2021“ oder „Bayern 5:0“: gleich die Spiele selbst.
	$spiele = 1 === count( $wahl ) ? dct_suche_spiele( $vereine[ $wahl[0] ], $frage ) : array();
	if ( $spiele ) {
		$letzte = $spiele;
	}
	return array_merge( array_map( function ( $name ) use ( $vereine ) {
		$b = dct_bilanz( $vereine[ $name ] );
		return array( 'Gegner', 'Gladbach gegen ' . dct_gegner_den( $name ), dct_menge( $b[0], 'Sieg', 'Siege' ) . ' in ' . dct_menge( count( $vereine[ $name ] ), 'Ligaspiel', 'Ligaspielen' ), dct_duell_url( $name ) );
	}, $wahl ), array_values( $letzte ) );
}

/**
 * Die Spiele gegen einen Gegner aus dem genannten Jahr, der Spielzeit oder mit dem genannten Ergebnis, das jüngste zuerst.
 */
function dct_suche_spiele( $spiele, $frage ) {
	$jahr = preg_match( '~(?<!\d)((?:19|20)\d\d)(?!\d)~', $frage, $j ) ? (int) $j[1] : 0;
	$zeit = $jahr && preg_match( '~(?<!\d)(?:19|20)\d\d\s*[/–-]\s*(?:(?:19|20)?\d\d)(?!\d)~u', $frage );
	$erg  = preg_match( '~(?<!\d)(\d\d?)\s*:\s*(\d\d?)(?!\d)~', $frage, $e ) ? array( (int) $e[1], (int) $e[2] ) : null;
	if ( ! $jahr && ! $erg ) {
		return array();
	}
	$aus = array();
	foreach ( array_reverse( $spiele ) as $s ) {
		$im  = $zeit ? dct_spielzeit_von( (int) wp_date( 'Ymd', $s['datum'] ) ) : (int) wp_date( 'Y', $s['datum'] );
		$url = ( ! $jahr || $im === $jahr ) && ( ! $erg || in_array( array( $s['tore'], $s['gegen'] ), array( $erg, array_reverse( $erg ) ), true ) ) ? dct_zettel_am( $s['datum'] ) : '';
		if ( $url && count( $aus ) < 4 ) {
			$aus[] = array( 'Spielzettel', ( $s['heim'] ? 'Gladbach gegen ' . $s['gegner'] . ' ' . $s['tore'] . ':' . $s['gegen'] : $s['gegner'] . ' gegen Gladbach ' . $s['gegen'] . ':' . $s['tore'] ), wp_date( 'j. F Y', $s['datum'] ) . ( dct_archiv_wer( $s ) ? ', Tore: ' . dct_archiv_wer( $s ) : '' ), $url );
		}
	}
	return $aus;
}

/**
 * Gegner aus Europapokal und DFB-Pokal, die es in der Liga nie gab: „Real Madrid“, „Inter“, „Lissabon“, „Viersen“.
 * Im DFB-Pokal muss der ganze Name dastehen, sonst käme bei „Bayern“ auch Hof.
 */
function dct_suche_europa( $q, $hat ) {
	$seite = dct_pokal_seite();
	if ( ! $seite ) {
		return array();
	}
	$stadt = array( 'Benfica' => 'lissabon', 'Juventus' => 'turin', 'Feyenoord' => 'rotterdam', 'Fenerbahçe' => 'istanbul', 'Başakşehir' => 'istanbul', 'Celtic' => 'glasgow', 'AC Mailand' => 'milan', 'Barcelona' => 'barca' );
	$aus   = array();
	foreach ( array( 'g' => dct_pokal_europa(), 'd' => dct_pokal_dfb() ) as $vor => $liste ) {
		foreach ( $liste as $name => $spiele ) {
			$worte = array_filter( explode( '-', dct_duell_kurz( $name ) . '-' . ( $stadt[ $name ] ?? '' ) ), fn( $w ) => strlen( $w ) > 2 );
			$gut   = count( array_filter( $worte, $hat ) );
			if ( $gut && ( 'g' === $vor || count( $worte ) === $gut ) && ! isset( dct_duell_vereine()[ $name ] ) ) {
				$b     = dct_bilanz( array_filter( $spiele, fn( $s ) => $s['zaehlt'] ) );
				$aus[] = array( $gut, array( 'g' === $vor ? 'Europapokal' : 'DFB-Pokal', 'Gladbach gegen ' . dct_gegner_den( $name ), dct_menge( $b[0], 'Sieg', 'Siege' ) . ' in ' . dct_menge( count( $spiele ), 'Spiel', 'Spielen' ), get_permalink( $seite ) . '#' . $vor . '-' . dct_duell_kurz( $name ) ) );
			}
		}
	}
	// „Real Madrid“ meint nicht auch Saragossa: Wer die meisten Wörter trifft, gewinnt.
	$best = $aus ? max( array_column( $aus, 0 ) ) : 0;
	return array_slice( array_column( array_filter( $aus, fn( $a ) => $a[0] === $best ), 1 ), 0, 4 );
}

/**
 * „1970/71“ und „70/71“ meinen eine Spielzeit, „1971“ beide, die in das Jahr fallen.
 */
function dct_suche_spielzeiten( $frage ) {
	$jahre = array();
	if ( preg_match( '~(?<!\d)((?:19|20)?\d\d)\s*[/–-]\s*((?:19|20)?\d\d)(?!\d)~u', $frage, $t ) ) {
		$j     = (int) $t[1] < 100 ? (int) $t[1] + ( (int) $t[1] > 60 ? 1900 : 2000 ) : (int) $t[1];
		$jahre = ( $j + 1 ) % 100 === (int) $t[2] % 100 ? array( $j ) : array();
	} elseif ( preg_match( '~(?<!\d)((?:19|20)\d\d)(?!\d)~', $frage, $t ) ) {
		$jahre = array( (int) $t[1] - 1, (int) $t[1] );
	}
	$aus = array();
	foreach ( $jahre as $j ) {
		$z = dct_spielzeit_url( $j ) ? dct_spielzeit( $j ) : null;
		if ( $z ) {
			$aus[] = array( 'Spielzeit', dct_zeit_name( $j ), ucfirst( dct_spielzeit_rang( $z ) ), dct_spielzeit_url( $j ) );
		}
	}
	return $aus;
}

function dct_suche_trainer( $hat ) {
	$seite = get_page_by_path( 'trainer' );
	if ( ! $seite || 'publish' !== get_post_status( $seite ) ) {
		return array();
	}
	$treffer = array_keys( array_filter( dct_trainer_liste(), fn( $t ) => $hat( dct_duell_kurz( $t[1] ) ) || $hat( dct_duell_kurz( $t[0] ) ) ) );
	return $treffer ? array_slice( array_map( fn( $a ) => array( 'Trainer', $a['name'], ucfirst( $a['zeit'] ) . ', ' . dct_menge( count( $a['spiele'] ), 'Ligaspiel', 'Ligaspiele' ), dct_bank_url( $a['name'] ) ?: get_permalink( $seite ) . '#t-' . $a['nr'] ), array_values( array_filter( dct_trainer_amtszeiten(), fn( $a ) => in_array( $a['nr'], $treffer, true ) ) ) ), 0, 3 ) : array();
}

/**
 * Gladbacher Torschützen seit 1965 mit ihrer Zahl, höchstens drei.
 */
function dct_suche_torjaeger( $hat ) {
	$url  = dct_seite_url( 'torjaeger' );
	$alle = $url ? dct_torjaeger() : array();
	// „Peter Nielsen“ meint nicht auch Carsten.
	$wer = array_filter( $alle, fn( $s ) => $hat( dct_duell_kurz( $s['name'] ) ) );
	$wer = $wer ? $wer : array_filter( $alle, fn( $s ) => $hat( dct_duell_kurz( explode( ',', $s['wer'] )[0] ) ) );
	return array_map( fn( $s ) => array( 'Torjäger', $s['name'], $s['liga'] ? dct_menge( $s['liga'], 'Bundesligator', 'Bundesligatore' ) . ' für Gladbach, Platz ' . $s['platz'] : dct_torjaeger_unterzeile( $s ), dct_torseite_url( $s['wer'] ) ?: $url . '#' . $s['kurz'] ), array_slice( array_values( $wer ), 0, 3 ) );
}

/**
 * Wer seit 1965 für oder gegen Gladbach traf: die letzten drei Spiele mit einem Tor, auch in Pokal und Europapokal.
 */
function dct_suche_tore( $hat ) {
	$aus = array();
	for ( $jahr = (int) ( dct_saison()['jahr'] ?? dct_saison_beginn() ); $jahr >= 1965 && count( $aus ) < 3; $jahr-- ) {
		$aus = array_merge( $aus, dct_suche_tore_saison( $hat, $jahr, 3 - count( $aus ) ) );
	}
	return $aus;
}

function dct_suche_tore_saison( $hat, $jahr, $noch ) {
	$aus = array();
	foreach ( array_reverse( dct_zettel( $jahr ) ) as $z ) {
		$tore = array_filter( $z['lauf'] ?? array(), fn( $t ) => '' !== $t[3] && $hat( dct_duell_kurz( dct_zettel_schuetze( $z, $t ) ) ) );
		if ( $tore && count( $aus ) < $noch ) {
			$namen = array_unique( array_map( fn( $t ) => dct_zettel_schuetze( $z, $t ), $tore ) );
			$stand = $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] );
			// Nur der Gegner ist genannt, also steht das Ergebnis aus Gladbacher Sicht.
			$aus[] = array( 'Torschütze', dct_aufzaehlung( $namen ) . ( count( $namen ) > 1 ? ' treffen, ' : ' trifft, ' ) . $stand[0] . ':' . $stand[1] . ( $z['zusatz'] ? ' ' . $z['zusatz'] : '' ) . ' ' . dct_gegen( $z ), dct_aufzaehlung( array_map( fn( $t ) => dct_zettel_minute( $t, $z['dauer'] ), $tore ) ) . ' Minute, ' . wp_date( 'j. F Y', $z['zeit'] ), dct_zettel_url( $z, $jahr ) );
		}
	}
	return $aus;
}

function dct_suche_ergebnis( $frage ) {
	$seite = get_page_by_path( 'spielarchiv' );
	if ( ! $seite || 'publish' !== get_post_status( $seite ) || ! preg_match( '~(?<!\d)(\d\d?)\s*[:–-]\s*(\d\d?)(?!\d)~u', $frage, $t ) ) {
		return array();
	}
	// „70-71“ ist eine Spielzeit.
	if ( ! str_contains( $frage, ':' ) && (int) $t[1] > 12 ) {
		return array();
	}
	$n = count( array_filter( dct_alle_spiele(), fn( $s ) => $s['tore'] === (int) $t[1] && $s['gegen'] === (int) $t[2] ) );
	return $n ? array( array( 'Ergebnis', 'Jedes ' . (int) $t[1] . ':' . (int) $t[2], dct_mal( $n, true ) . ' in der Liga seit 1965', get_permalink( $seite ) . '#ergebnis=' . (int) $t[1] . '-' . (int) $t[2] ) ) : array();
}

function dct_suche_begriffe( $hat ) {
	$aus = array();
	foreach ( dct_begriffe() as $b ) {
		if ( array_filter( $b['worte'], fn( $w ) => $hat( dct_duell_kurz( $w ) ) ) ) {
			$aus[] = array( 'Begriff', end( $b['worte'] ), 'Kurz erklärt', get_permalink( get_page_by_path( 'begriffe' ) ) . '#' . $b['id'] );
		}
	}
	return array_slice( $aus, 0, 2 );
}

/**
 * Die Seiten zum Nachschlagen und Ausprobieren, dazu Impressum und Co. Vorn steht, was genau so heißt.
 */
function dct_suche_werkzeuge( $q ) {
	$fest = array(
		array( 'impressum', 'Impressum', 'Wer den Blog macht und wie du schreiben kannst', 'impressum kontakt adresse mail email anbieter werbung kooperation' ),
		array( 'ueber', 'Über den Blog', 'Worum es hier geht und wie wir arbeiten', 'ueber-den ueber-uns blog fanblog redaktion autor fohlendaten' ),
		array( 'datenschutz', 'Datenschutz', 'Welche Daten anfallen und was davon bleibt', 'datenschutz dsgvo cookie cookies einwilligung' ),
		array( 'bildnachweise', 'Bildnachweise', 'Alle Fotos mit Urheber und Lizenz', 'bildnachweis bildnachweise bildrechte urheber lizenz fotografen' ),
	);
	$alle = array_merge( dct_werkzeuge(), array_map( fn( $s ) => array( 'name' => $s[1], 'text' => $s[2], 'worte' => $s[3], 'url' => dct_seite_url( $s[0] ) ), $fest ) );
	$aus  = array();
	foreach ( $alle as $w ) {
		$worte = explode( ' ', $w['worte'] );
		$passt = array_filter( $worte, fn( $wort ) => str_contains( strlen( $wort ) > 3 ? "-$q" : "-$q-", strlen( $wort ) > 3 ? "-$wort" : "-$wort-" ) );
		if ( $w['url'] && $passt ) {
			$aus[] = array( 'Seite', $w['name'], $w['text'], $w['url'], in_array( $q, $worte, true ) || dct_duell_kurz( $w['name'] ) === $q, max( array_map( 'strlen', $passt ) ) );
		}
	}
	usort( $aus, fn( $a, $b ) => array( $b[4], $b[5] ) <=> array( $a[4], $a[5] ) );
	return array_slice( $aus, 0, 3 );
}

/**
 * „7.1.1967“ oder „7. Januar 1967“: das Spiel von diesem Tag.
 */
function dct_suche_tag( $frage ) {
	$monate = array( 'jan', 'feb', 'mär', 'apr', 'mai', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dez' );
	if ( ! preg_match( '~(?<!\d)(\d{1,2})\.\s*(?:(\d{1,2})\.|(\p{L}{3})\p{L}*\.?)\s*((?:19|20)\d\d)(?!\d)~u', $frage, $t ) ) {
		return array();
	}
	$monat = $t[2] ? (int) $t[2] : 1 + (int) array_search( mb_strtolower( $t[3] ), $monate, true );
	$monat = $t[2] || in_array( mb_strtolower( $t[3] ), $monate, true ) ? $monat : 0;
	$aus   = array();
	if ( checkdate( $monat, (int) $t[1], (int) $t[4] ) ) {
		$tag = ( new DateTimeImmutable( sprintf( '%d-%02d-%02d 12:00', $t[4], $monat, $t[1] ), wp_timezone() ) )->getTimestamp();
		$da  = array_filter( array( dct_zettel_vom( $tag ), dct_zettel_vom( $tag, true ) ) );
		$da  = $da ? $da : array_filter( dct_zettel_kommende(), fn( $z ) => wp_date( 'Ymd', $z['zeit'] ) === wp_date( 'Ymd', $tag ) );
		foreach ( $da as $z ) {
			$aus[] = array( 'Spielzettel', dct_zettel_paarung( $z ) . ( $z['tore'] ? ' ' . dct_zettel_stand( $z ) : '' ), wp_date( 'j. F Y', $tag ), dct_zettel_url( $z, dct_spielzeit_von( (int) wp_date( 'Ymd', $tag ) ) ) );
		}
	}
	return $aus;
}

/**
 * „koeln“ findet dasselbe wie „Köln“: Namen, die es hier gibt, bekommen ihre Umlaute zurück. „7.1.1967“ wird zu „7. Januar 1967“, so steht es in den Beiträgen.
 */
function dct_suche_umlaute( $frage ) {
	$frage = preg_replace_callback( '~(?<![\d.])(\d{1,2})\.\s?(\d{1,2})\.\s?((?:19|20)\d\d)(?!\d)~', fn( $t ) => checkdate( (int) $t[2], (int) $t[1], (int) $t[3] ) ? (int) $t[1] . '. ' . $GLOBALS['wp_locale']->get_month( (int) $t[2] ) . ' ' . $t[3] : $t[0], $frage );
	if ( ! preg_match( '/[aou]e/i', $frage ) ) {
		return $frage;
	}
	$namen = array( 'Bökelberg', 'Mönchengladbach', 'München', 'Müller', 'Türkei', 'Europäisch', 'Verlängerung', 'Rückrunde', 'Schützen', 'Torjäger', 'Gerüchte', 'Verträge', 'Zuschüsse' );
	preg_match_all( '/\p{L}+/u', implode( ' ', array_map( 'strval', array_keys( dct_duell_vereine() + dct_pokal_europa() ) ) ) . ' ' . implode( ' ', array_column( dct_trainer_liste(), 1 ) ) . ' ' . implode( ' ', array_keys( dct_torjaeger() ) ) . ' ' . implode( ' ', array_column( dct_spieler_alle(), 'name' ) ) . ' ' . implode( ' ', $namen ), $m );
	$mit = array();
	foreach ( $m[0] as $w ) {
		if ( preg_match( '/[äöüÄÖÜ]/u', $w ) ) {
			$mit[ dct_duell_kurz( $w ) ] = $w;
		}
	}
	return preg_replace_callback( '/\p{L}{4,}/u', fn( $w ) => $mit[ strtolower( $w[0] ) ] ?? $w[0], $frage );
}

/**
 * Beiträge, in denen das Wort im Titel oder oft im Text steht, kommen zuerst. WordPress schaut sonst nur auf den Titel und dann aufs Datum.
 */
function dct_suche_reihenfolge( $sql, $q ) {
	global $wpdb;
	$worte = array_filter( (array) $q->get( 'search_terms' ) );
	// „wer“ und „die“ stehen überall, gezählt wird das Übrige.
	$lang  = array_filter( $worte, fn( $w ) => mb_strlen( $w ) > 3 );
	$worte = array_slice( $lang ? $lang : $worte, 0, 5 );
	if ( ! $q->is_main_query() || ! $q->is_search() || is_admin() || ! $worte ) {
		return $sql;
	}
	$teile = array();
	foreach ( $worte as $w ) {
		$w = mb_strtolower( $w );
		foreach ( array( 'post_title' => 20, 'post_excerpt' => 5, 'post_content' => 1 ) as $feld => $wert ) {
			$teile[] = $wpdb->prepare( '%d * ( CHAR_LENGTH( %i ) - CHAR_LENGTH( REPLACE( LOWER( %i ), %s, %s ) ) ) / %d', $wert, $feld, $feld, $w, '', mb_strlen( $w ) );
		}
	}
	return '( ' . implode( ' + ', $teile ) . " ) DESC, $wpdb->posts.post_date DESC";
}
add_filter( 'posts_search_orderby', 'dct_suche_reihenfolge', 10, 2 );

/**
 * „Nezter“ oder „Dortmud“: das ähnlichste Wort, das es hier gibt, eingesetzt in die Frage. Leer, wenn nichts nah genug ist.
 */
function dct_suche_meintest( $frage ) {
	$worte = array();
	$dazu  = function ( $text, $sicher ) use ( &$worte ) {
		preg_match_all( '/\p{Lu}[\p{L}]{3,}/u', $text, $m );
		foreach ( $m[0] as $w ) {
			$worte[ $w ] = $sicher || ! empty( $worte[ $w ] );
		}
	};
	$dazu( implode( ' ', array_map( 'strval', array_keys( dct_duell_vereine() + dct_pokal_europa() ) ) ) . ' ' . implode( ' ', array_column( dct_trainer_liste(), 1 ) ) . ' ' . implode( ' ', array_keys( array_filter( dct_torjaeger(), fn( $s ) => $s['liga'] > 9 ) ) ) . ' ' . implode( ' ', array_map( 'dct_spieler_nachname', dct_spieler_alle() ) ), true );
	foreach ( dct_beitraege( array( 'numberposts' => 200 ) ) as $p ) {
		$dazu( html_entity_decode( wp_strip_all_tags( $p->post_title . ' ' . $p->post_excerpt . ' ' . $p->post_content ), ENT_QUOTES, 'UTF-8' ), false );
	}
	$neu = $frage;
	preg_match_all( '/\p{L}{4,}/u', mb_substr( $frage, 0, 80 ), $m );
	foreach ( array_unique( $m[0] ) as $wort ) {
		$q    = dct_duell_kurz( $wort );
		$wahl = array( 9, '' );
		foreach ( $worte as $w => $sicher ) {
			if ( abs( mb_strlen( $w ) - mb_strlen( $wort ) ) > 2 ) {
				continue;
			}
			$k = dct_duell_kurz( $w );
			if ( $k === $q ) {
				continue 2;
			}
			$n = dct_vertippt( $q, $k );
			if ( $n <= ( $sicher && strlen( $q ) > 6 && $q[0] === $k[0] ? 2 : 1 ) ) {
				$n   -= ( $q[0] === $k[0] ? .3 : 0 ) + ( $sicher ? .2 : 0 );
				$wahl = $n < $wahl[0] ? array( $n, $w ) : $wahl;
			}
		}
		$neu = '' !== $wahl[1] ? str_replace( $wort, $wahl[1], $neu ) : $neu;
	}
	return $neu === $frage ? '' : $neu;
}

/**
 * Wie oft man sich vertippt haben muss: Buchstabe zu viel, zu wenig, falsch oder mit dem Nachbarn vertauscht.
 */
function dct_vertippt( $a, $b ) {
	$d = array( range( 0, strlen( $b ) ) );
	for ( $i = 1; $i <= strlen( $a ); $i++ ) {
		$d[ $i ] = array( $i );
		for ( $j = 1; $j <= strlen( $b ); $j++ ) {
			$d[ $i ][ $j ] = min( $d[ $i - 1 ][ $j ] + 1, $d[ $i ][ $j - 1 ] + 1, $d[ $i - 1 ][ $j - 1 ] + ( $a[ $i - 1 ] === $b[ $j - 1 ] ? 0 : 1 ) );
			if ( $i > 1 && $j > 1 && $a[ $i - 1 ] === $b[ $j - 2 ] && $a[ $i - 2 ] === $b[ $j - 1 ] ) {
				$d[ $i ][ $j ] = min( $d[ $i ][ $j ], $d[ $i - 2 ][ $j - 2 ] + 1 );
			}
		}
	}
	return $d[ strlen( $a ) ][ strlen( $b ) ];
}

/**
 * Die Treffer als Liste über den Beiträgen.
 */
function dct_suche_kasten( $treffer ) {
	$html = '';
	foreach ( $treffer as $t ) {
		$html .= '<li><a href="' . esc_url( $t[3] ) . '"><small>' . esc_html( $t[0] ) . '</small><b>' . esc_html( $t[1] ) . '</b><span>' . esc_html( $t[2] ) . '</span></a></li>';
	}
	return $html ? '<section class="treffer" aria-label="Zum Nachschlagen"><ul>' . $html . '</ul></section>' : '';
}
