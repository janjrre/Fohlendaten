<?php
/**
 * Suche: über den Beiträgen stehen die passenden Seiten zum Nachschlagen, also Gegner, Spielzeit, Trainer,
 * Ergebnis, Begriff oder Werkzeug.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Bis zu acht Treffer: array( Art, Titel, Text, Adresse, 'bild' => Porträt ).
 */
function dct_suche_treffer( $frage ) {
	$q = dct_duell_kurz( mb_substr( $frage, 0, 80 ) );
	if ( strlen( $q ) < 2 ) {
		return array();
	}
	$q = dct_suche_getrennt( $q );
	// „Transfers Winter“ und „Gerüchte 2027“ meinen die Seite, nicht Thomas Winter.
	$q = preg_match( '~^(?:(?:transfers?|geruechte?|winter|sommer|20\d\d|aktuell|gladbach)(?:-|$))+$~', $q ) && preg_match( '~transfer|geruecht~', $q, $was ) ? $was[0] . ( 'transfer' === $was[0] ? 's' : 'e' ) : $q;
	// „live“ meint die Seite, nicht Liverpool, und „Schal“ nicht Schalke: Heißt eine Seite genau so, zählen nur noch ganze Wörter.
	$seiten = dct_suche_werkzeuge( $q );
	$genau  = array_filter( $seiten, fn( $t ) => $t[4] );
	// Ganze Wörter vergleichen: „hsv“ trifft den HSV, „ulm“ nicht „Kulmbach“. Ab vier Buchstaben reicht sonst der Anfang.
	$hat = fn( $wort ) => str_contains( "-$q-", "-$wort-" ) || ( ! $genau && strlen( $q ) > 3 && str_starts_with( $wort, $q ) );
	// „Günther Netzer“ meint keinen Torschützen, der Günther heißt.
	$nach    = dct_suche_nachnamen( $q );
	$nur     = $nach === $q ? $hat : fn( $wort ) => str_contains( "-$nach-", "-$wort-" );
	$trainer = dct_suche_trainer( $hat );
	// Mit Vornamen ist klar, wer gemeint ist: Zu „Peter Meyer“ gehört Hans Meyer nicht, auch nicht als Trainer.
	$gemeint = dct_suche_gemeint( $q, $nach );
	$trainer = $gemeint ? array_values( array_filter( $trainer, fn( $t ) => in_array( dct_duell_kurz( $t[1] ), $gemeint, true ) || str_contains( "-$q-", '-' . dct_duell_kurz( $t[1] ) . '-' ) ) ) : $trainer;
	$pfeifen = dct_suche_pfeife( $hat, $nach === $q, $q );
	// „Merk“ ist Markus Merk, erst danach kommen Merkle und Merkhoffer.
	$merk = array_filter( $pfeifen, fn( $t ) => $t[4] );
	$knipser = dct_suche_gladbacher( $hat, $q, $nach );
	// Hieß ein Gladbacher mit Nachnamen genau so, kommt er zuerst: „Wolf“ meint Hannes Wolf und nicht Wolfsburg, „Mori“ nicht Moritz Nicolas.
	$name = $knipser && $knipser[0]['genau'];
	$eng  = $name ? fn( $wort ) => str_contains( "-$q-", "-$wort-" ) : $hat;
	// „de Jong“ und „Callsen-Bracker“ gehören zusammen: Ein anderer, der nur Jong heißt, ist nicht gemeint.
	$paar = $name ? array_filter( dct_suche_doppelnamen(), fn( $n ) => str_contains( "-$nach-", "-$n-" ) ) : array();
	$nur  = $paar ? fn( $wort ) => in_array( $wort, $paar, true ) : $nur;
	// Bei „Mainz 2020“ ist der Verein gemeint, nicht der Torschütze Mainz.
	$orte = array_map( fn( $n ) => dct_duell_kurz( (string) $n ), array_keys( dct_duell_vereine() ) );
	// „Hans Meyer“ war nur Trainer, die Tore schoss ein anderer Meyer.
	$kader = dct_suche_spieler( $q, $eng, $gemeint );
	// „Patrick Wimmer“ hieß bei uns keiner: Dann zählen nur Tore für andere Vereine, und Norbert Meier ist nicht „Alexander Meier“.
	$fremd   = $nach !== $q && ! $gemeint && ! $knipser && ! $kader;
	$trainer = $fremd ? array_values( array_filter( $trainer, fn( $t ) => str_contains( "-$q-", '-' . dct_duell_kurz( $t[1] ) . '-' ) ) ) : $trainer;
	// Steht ein Name auch bei einer Seite als Suchwort, kommt erst der Mensch oder der Gegner, dann die Seite.
	// Heynckes war beides: Dann steht der Spieler vorn, auf seiner Seite geht es auch um die Bank.
	$selbst = array_intersect( array_column( $knipser, 1 ), array_column( $trainer, 1 ) );
	$vorn   = $selbst || $name && ! array_filter( $trainer, fn( $t ) => str_ends_with( dct_duell_kurz( $t[1] ), "-$nach" ) );
	$wer    = array_merge( dct_suche_gegner( $q, $eng, $frage ), dct_suche_europa( $q, $eng, $frage ) );
	$sonst  = $name && ! $wer ? array_merge( dct_suche_gegner( $q, $hat, $frage ), dct_suche_europa( $q, $hat, $frage ) ) : array();
	// „Stindl Bayern“ will die Tore aus diesen Spielen sehen. Und „Gerd Müller“ traf nie neben Thomas.
	$dort = DCT_SUCHE_MUELLER[ $q ] ?? array( array_column( $wer, 'verein' ), 1965, 9999 );
	$dort = array_diff( explode( '-', $q ), ...array_map( fn( $v ) => explode( '-', dct_duell_kurz( $v ) ), $dort[0] ) ) ? $dort : array();
	// „Rouven Schröder“ ist der Manager. Dann zählen weder andere Schröders noch ein Schiedsrichter mit dem Namen.
	$amt    = dct_suche_amt( $q );
	$chef   = array_filter( $amt, fn( $t ) => $t[4] );
	$pfeifen = $chef ? array() : $pfeifen;
	$tore  = $chef || $nach !== $q && $trainer && ! $knipser ? array() : dct_suche_tore( fn( $wort ) => $nur( $wort ) && ! in_array( $wort, $orte, true ), $knipser || $kader, $fremd ? null : $gemeint, $dort );
	// „Klaus Allofs“ traf 15-mal gegen Gladbach. Die Tore seines Bruders sind dann nicht gemeint.
	$gegen = $chef ? array() : dct_suche_striche( $q );
	$tore  = $gegen && $gegen[0]['allein'] && ! $wer && ! $knipser && ! isset( DCT_SUCHE_MUELLER[ $q ] ) ? array() : $tore;
	$aus  = array_merge( dct_suche_saison( $q ), dct_suche_tag( $frage ), dct_suche_kalender( $frage ), dct_suche_besonders( $q ), $knipser || $wer || $amt ? array() : $genau, $kader, dct_suche_geruechte( $eng, $q, $gemeint ), $wer ? $wer : dct_suche_spiele( '', $frage ), dct_suche_monat( $frage ), dct_suche_spielzeiten( $frage ), $vorn ? $knipser : $trainer, $vorn ? $trainer : $knipser, $amt, $knipser || $wer || $amt ? $genau : array(), $merk, $knipser ? array() : $gegen, $tore, $knipser ? $gegen : array(), $sonst, array_diff_key( $pfeifen, $merk ), dct_suche_ergebnis( $frage ), dct_suche_begriffe( $hat ), array_diff_key( $seiten, $genau ) );
	return array_slice( array_filter( $aus, fn( $t ) => $t[3] ), 0, 8 );
}

/**
 * Die Frage ohne Vornamen: „guenther-netzer“ wird „netzer“. Bleibt dabei nichts übrig oder steht nur ein Wort da, bleibt sie, wie sie ist.
 */
function dct_suche_nachnamen( $q ) {
	static $vor = null;
	$worte = explode( '-', $q );
	if ( count( $worte ) < 2 ) {
		return $q;
	}
	if ( null === $vor ) {
		$vor = array( 'gerd', 'karl', 'heinz', 'franz', 'robert', 'thomas', 'manuel', 'mario', 'oliver', 'uwe', 'horst' );
		// Vorname ist nur, was vor dem Nachnamen steht: „ter Stegen“ und „Callsen-Bracker“ bleiben ganz.
		$alle = array_merge( array_map( fn( $e ) => array( $e['n'], dct_gladbacher_nach( $e ) ), array_values( dct_gladbacher() ) ), array_map( fn( $t ) => array( $t[0], $t[1] ), dct_trainer_liste() ), array_map( fn( $s ) => array( $s['name'], dct_spieler_nachname( $s ) ), array_values( dct_spieler_alle() ) ) );
		foreach ( $alle as list( $name, $hinten ) ) {
			$vor = array_merge( $vor, explode( '-', dct_duell_kurz( str_ends_with( $name, $hinten ) ? substr( $name, 0, -strlen( $hinten ) ) : '' ) ) );
		}
		$vor = array_unique( array_filter( $vor, fn( $v ) => strlen( $v ) > 2 ) );
	}
	$ist  = fn( $w ) => (bool) array_filter( $vor, fn( $v ) => $v === $w || ( strlen( $w ) > 4 && $v[0] === $w[0] && dct_vertippt( $w, $v ) < 2 ) );
	$rest = $worte;
	// Der letzte Name ist nie ein Vorname: „Marek Heinz“, auch nicht in „Hazard Dortmund“ oder „Max Köln 1995“.
	$orte = array_merge( array_map( fn( $v ) => dct_duell_kurz( (string) $v ), array_keys( dct_duell_vereine() ) ), array_keys( DCT_SUCHE_SPITZNAMEN ) );
	$ende = count( $worte ) - 1;
	while ( $ende > 0 && ( is_numeric( $worte[ $ende ] ) || in_array( $worte[ $ende ], $orte, true ) ) ) {
		--$ende;
	}
	foreach ( array_slice( $worte, 0, $ende, true ) as $i => $w ) {
		if ( $ist( $w ) ) {
			unset( $rest[ $i ] );
		}
	}
	return implode( '-', $rest );
}

/** Nachnamen aus mehreren Teilen, zusammengeschrieben => mit Strich: terstegen => ter-stegen. */
function dct_suche_doppelnamen() {
	static $wie = null;
	if ( null === $wie ) {
		$wie = array();
		foreach ( dct_gladbacher() as $e ) {
			$nach = dct_duell_kurz( dct_gladbacher_nach( $e ) );
			if ( str_contains( $nach, '-' ) ) {
				$wie[ str_replace( '-', '', $nach ) ] = $nach;
			}
		}
	}
	return $wie;
}

/** „Delhaye“ und „Terstegen“: zusammengeschrieben, was bei uns getrennt steht. */
function dct_suche_getrennt( $q ) {
	return implode( '-', array_map( fn( $w ) => dct_suche_doppelnamen()[ $w ] ?? $w, explode( '-', $q ) ) );
}

/**
 * Wer gemeint ist, wenn ein Vorname dabeisteht: Kürzel => Name in Kleinbuchstaben, aus dem Archiv und dem Kader. „Volker Danner“ ist nicht Dietmar Danner.
 * Ein Tippfehler im Vornamen schadet nicht. Ohne Vornamen bleibt die Liste leer.
 */
function dct_suche_gemeint( $q, $nach ) {
	$ganz = array();
	$fast = array();
	$vor  = array_diff( explode( '-', $q ), explode( '-', $nach ) );
	foreach ( dct_gladbacher() as $id => $e ) {
		$name = dct_duell_kurz( $e['n'] );
		if ( str_contains( $name, '-' ) && str_contains( "-$q-", "-$name-" ) ) {
			$ganz[ $id ] = $name;
		} elseif ( $vor && dct_duell_kurz( dct_gladbacher_nach( $e ) ) === $nach && array_filter( $vor, fn( $w ) => dct_vertippt( $w, strtok( $name, '-' ) ) < 3 ) ) {
			$fast[ $id ] = $name;
		}
	}
	return $ganz ? $ganz : $fast;
}

/**
 * Wonach am häufigsten gesucht wird: Tabelle, Termine, das nächste Spiel und die Ergebnisse.
 */
function dct_suche_saison( $q ) {
	$seite = dct_seite( 'saison' );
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
	if ( ! str_contains( $q, 'ewig' ) && $hat( 'tabelle', 'tabellenplatz', 'tabellenstand', 'platzierung' ) ) {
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
function dct_suche_spieler( $q, $hat, $gemeint = array() ) {
	if ( ! dct_spieler_seite( 'spieler' ) ) {
		return array();
	}
	$alle = dct_spieler_alle();
	$nach = fn( $s ) => dct_duell_kurz( dct_spieler_nachname( $s ) );
	// „Manco Danfa“ heißt für die meisten nur „Danfa“.
	$wer = array_values( array_filter( $alle, fn( $s ) => $hat( $s['id'] ) || $hat( $nach( $s ) ) || $hat( ltrim( (string) strrchr( '-' . $nach( $s ), '-' ), '-' ) ) ) );
	// „Nicolas Kühn“ ist ein einziger Mann, auch wenn im Tor einer steht, der Nicolas heißt.
	$ganz = array_filter( $wer, fn( $s ) => isset( $gemeint[ array_search( $s['id'], dct_gladbacher_kader(), true ) ?: $s['id'] ] ) || str_contains( $s['id'], '-' ) && str_contains( "-$q-", "-$s[id]-" ) );
	$wer  = $ganz || $gemeint ? array_values( $ganz ) : $wer;
	// „Nicolas“ ist zuerst Moritz Nicolas, dann Nicolas Kühn. Verglichen wird nur, wenn beide Nachnamen dastehen.
	usort( $wer, fn( $a, $b ) => ( $nach( $b ) === $q ) <=> ( $nach( $a ) === $q ) );
	$zwei = 2 === count( array_filter( $wer, fn( $s ) => str_contains( "-$q-", '-' . $nach( $s ) . '-' ) ) ) && 2 === count( $wer ) && ! array_filter( $wer, 'dct_spieler_weg' ) ? dct_spieler_vergleich_url( $wer[0]['id'], $wer[1]['id'] ) : '';
	// Nur ein Vorname: Dann sind alle gemeint, die so heißen. „Hans Meyer“ meint keinen anderen Hans.
	$wer = $wer || str_contains( $q, '-' ) ? $wer : array_filter( $alle, fn( $s ) => $hat( strtok( $s['id'], '-' ) ) );
	$aus = array_map( fn( $s ) => array( 'Spieler', $s['name'], dct_spieler_weg( $s ) ? $s['pos'] . ', spielte ' . dct_spieler_bis( $s ) . ' für Gladbach' : 'Nummer ' . $s['nr'] . ', ' . $s['pos'], dct_spieler_url( $s['id'] ), 'bild' => dct_suche_gesicht( dct_lager_gesicht( array_search( $s['id'], dct_gladbacher_kader(), true ) ?: $s['id'] ), dct_spieler_nachname( $s ) ) ), array_slice( array_values( $wer ), 0, 4 ) );
	return array_merge( $zwei ? array( array( 'Vergleich', dct_spieler_nachname( $wer[0] ) . ' oder ' . dct_spieler_nachname( $wer[1] ) . '?', 'Die beiden nebeneinander', $zwei ) ) : array(), $aus );
}

function dct_suche_gegner( $q, $hat, $frage ) {
	if ( ! dct_duelle_seite() ) {
		return array();
	}
	$vereine = dct_duell_vereine();
	$wahl    = array();
	foreach ( array_keys( $vereine ) as $name ) {
		if ( $hat( dct_duell_kurz( (string) $name ) ) ) {
			$wahl[ $name ] = true;
		}
	}
	foreach ( DCT_SUCHE_SPITZNAMEN as $kurz => $name ) {
		if ( str_contains( "-$q-", "-$kurz-" ) && isset( $vereine[ $name ] ) ) {
			$wahl[ $name ] = true;
		}
	}
	foreach ( $wahl ? array() : DCT_SUCHE_VEREINE as $name => $voll ) {
		if ( isset( $vereine[ $name ] ) && array_filter( $voll, fn( $v ) => str_contains( "-$q-", '-' . dct_duell_kurz( $v ) . '-' ) ) ) {
			$wahl[ $name ] = true;
		}
	}
	// „Eintracht“, „Dynamo“ und „Fortuna“ hießen mehrere. „Borussia“ allein meint niemand anderen als Gladbach, und „Köln“ nicht auch Fortuna Köln.
	$heisst = in_array( $q, array_merge( array( 'borussia', 'berlin', 'muenchen' ), array_map( fn( $n ) => dct_duell_kurz( (string) $n ), array_keys( $vereine ) ) ), true );
	foreach ( strlen( $q ) > 4 && ! $heisst ? DCT_SUCHE_VEREINE : array() as $name => $voll ) {
		if ( isset( $vereine[ $name ] ) && array_filter( $voll, fn( $v ) => str_contains( '-' . dct_duell_kurz( $v ) . '-', "-$q-" ) ) ) {
			$wahl[ $name ] = true;
		}
	}
	// Nur die Stadt genannt: Dann sind alle gemeint, die von dort kommen.
	foreach ( $wahl ? array() : array( 'muenchen' => array( 'Bayern', '1860 München' ), 'berlin' => array( 'Hertha', 'Union Berlin' ) ) as $stadt => $dort ) {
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
	$spiele = 1 === count( $wahl ) ? dct_suche_spiele( $wahl[0], $frage ) : array();
	if ( $spiele ) {
		$letzte = $spiele;
	}
	return array_merge( array_map( function ( $name ) use ( $vereine ) {
		$b = dct_bilanz( $vereine[ $name ] );
		return array( 'Gegner', 'Gladbach gegen ' . dct_gegner_den( $name ), dct_menge( $b[0], 'Sieg', 'Siege' ) . ' in ' . dct_menge( count( $vereine[ $name ] ), 'Ligaspiel', 'Ligaspielen' ), dct_duell_url( $name ), 'verein' => $name );
	}, $wahl ), array_values( $letzte ) );
}

/**
 * Die Spiele gegen einen Gegner aus dem genannten Jahr, der Spielzeit oder mit dem genannten Ergebnis, das jüngste zuerst, auch aus Pokal,
 * Europapokal und Relegation. Steht der Wettbewerb dabei, dann nur daraus.
 * Ohne Namen geht es um den Pokal eines Jahres: „Pokal 1995“.
 */
function dct_suche_spiele( $name, $frage ) {
	$jahr  = preg_match( '~(?<!\d)((?:19|20)\d\d)(?!\d)~', $frage, $j ) ? (int) $j[1] : 0;
	$zeit  = $jahr && preg_match( '~(?<!\d)(?:19|20)\d\d\s*[/–-]\s*(?:(?:19|20)?\d\d)(?!\d)~u', $frage );
	$erg   = preg_match( '~(?<!\d)(\d\d?)\s*:\s*(\d\d?)(?!\d)~', $frage, $e ) ? array( (int) $e[1], (int) $e[2] ) : null;
	// „Bayern Pokal“ meint beide Wettbewerbe, „Köln Europapokal“ und „Bochum Relegation“ nur den einen.
	$pokal = preg_match( '~relegation|ligapokal|weltpokal|supercup~i', $frage, $w ) ? ucfirst( strtolower( $w[0] ) ) : ( preg_match( '~europa|uefa|champions|landesmeister~i', $frage ) ? 'Europa' : ( preg_match( '~dfb~i', $frage ) ? 'DFB-Pokal' : ( preg_match( '~pokal~i', $frage ) ? 'Pokal' : '' ) ) );
	$passt = fn( $w ) => match ( $pokal ) {
		'', 'Pokal' => true,
		'Europa'    => ! in_array( $w, array( 'DFB-Pokal', 'Relegation', 'Ligapokal', 'Weltpokal', 'Supercup' ), true ),
		default     => $w === $pokal,
	};
	// Vom Ligapokal, Weltpokal, Supercup und aus der Relegation gibt es nur eine Handvoll Spiele, da braucht es kein Jahr.
	$selten = in_array( $pokal, array( 'Ligapokal', 'Weltpokal', 'Supercup', 'Relegation' ), true );
	if ( '' === $name ? ! $selten && ( ! $jahr || ! $pokal ) : ! $jahr && ! $erg && ! $pokal ) {
		return array();
	}
	$spiele = array_merge( $pokal ? array() : dct_duell_vereine()[ $name ] ?? array(), array_filter( array_merge( dct_pokal(), dct_extraspiele() ), fn( $s ) => ( '' === $name || $s['gegner'] === $name ) && $passt( $s['wett'] ) ) );
	// Beim Pokal eines Jahres steht das Finale vorn.
	$finale = fn( $s ) => (int) ( '' === $name && 'Finale' === $s['runde'] );
	usort( $spiele, fn( $a, $b ) => array( $finale( $b ), $b['datum'] ) <=> array( $finale( $a ), $a['datum'] ) );
	$aus = array();
	foreach ( $spiele as $s ) {
		$im  = $zeit ? dct_spielzeit_von( dct_tag( $s['datum'] ) ) : (int) wp_date( 'Y', $s['datum'] );
		$url = ( ! $jahr || $im === $jahr ) && ( ! $erg || in_array( array( $s['tore'], $s['gegen'] ), array( $erg, array_reverse( $erg ) ), true ) ) ? ( isset( $s['wett'] ) ? dct_pokal_zettel_url( $s ) : dct_zettel_am( $s['datum'] ) ) : '';
		if ( $url && count( $aus ) < 4 ) {
			$lang  = empty( $s['elfer'] ) ? ( empty( $s['lang'] ) ? '' : ' n. V.' ) : ' n. E.';
			$heim  = $s['heim'] && ! in_array( dct_tag( $s['datum'] ), DCT_ZETTEL_ALS_GAST, true );
			$aus[] = array( 'Spielzettel', ( $heim ? 'Gladbach gegen ' . $s['gegner'] . ' ' . $s['tore'] . ':' . $s['gegen'] : $s['gegner'] . ' gegen Gladbach ' . $s['gegen'] . ':' . $s['tore'] ) . $lang, ( $s['wann'] ?? '' ?: wp_date( $s['sicher'] ? 'j. F Y' : 'F Y', $s['datum'] ) ) . ( isset( $s['wett'] ) ? ', ' . dct_pokal_name( $s['wett'] ) : '' ) . ( dct_archiv_wer( $s ) ? ', Tore: ' . dct_archiv_wer( $s ) : '' ), $url );
		}
	}
	return $aus;
}

/**
 * Gegner aus Europapokal und DFB-Pokal, die es in der Liga nie gab: „Real Madrid“, „Inter“, „Lissabon“, „Viersen“.
 * Im DFB-Pokal muss der ganze Name dastehen, sonst käme bei „Bayern“ auch Hof.
 */
function dct_suche_europa( $q, $hat, $frage ) {
	$seite = dct_pokal_seite();
	if ( ! $seite ) {
		return array();
	}
	$aus = array();
	foreach ( array( 'g' => dct_pokal_europa(), 'd' => dct_pokal_dfb() ) as $vor => $liste ) {
		foreach ( $liste as $name => $spiele ) {
			$worte = array_filter( explode( '-', dct_duell_kurz( $name ) . '-' . ( DCT_SUCHE_STADT[ $name ] ?? '' ) ), fn( $w ) => strlen( $w ) > 2 );
			$gut   = count( array_filter( $worte, $hat ) );
			if ( $gut && ( 'g' === $vor || count( $worte ) === $gut ) && ! isset( dct_duell_vereine()[ $name ] ) ) {
				$b     = dct_bilanz( array_filter( $spiele, fn( $s ) => $s['zaehlt'] ) );
				$aus[] = array( $gut, $name, array( 'g' === $vor ? 'Europapokal' : 'DFB-Pokal', 'Gladbach gegen ' . dct_gegner_den( $name ), dct_menge( $b[0], 'Sieg', 'Siege' ) . ' in ' . dct_menge( count( $spiele ), 'Spiel', 'Spielen' ), get_permalink( $seite ) . '#' . $vor . '-' . dct_duell_kurz( $name ), 'verein' => $name ) );
			}
		}
	}
	// Boca Juniors gab es nur im Weltpokal: gleich die Spiele zeigen.
	$boca = array_filter( array_diff( array_unique( array_column( dct_extraspiele(), 'gegner' ) ), array_map( 'strval', array_keys( dct_duell_vereine() + dct_pokal_europa() + dct_pokal_dfb() ) ) ), fn( $n ) => $hat( strtok( dct_duell_kurz( $n ), '-' ) ) );
	if ( ! $aus && $boca ) {
		return dct_suche_spiele( reset( $boca ), $frage . ' Pokal' );
	}
	// „Real Madrid“ meint nicht auch Saragossa: Wer die meisten Wörter trifft, gewinnt.
	$best = $aus ? max( array_column( $aus, 0 ) ) : 0;
	$aus  = array_values( array_filter( $aus, fn( $a ) => $a[0] === $best ) );
	// „Inter 7:1“ oder „Real Madrid 1985“: gleich das Spiel dazu.
	return array_merge( array_slice( array_column( $aus, 2 ), 0, 4 ), 1 === count( $aus ) ? dct_suche_spiele( $aus[0][1], $frage ) : array() );
}

/**
 * „1970/71“ und „70/71“ meinen eine Spielzeit, „1971“ beide, die in das Jahr fallen.
 */
function dct_suche_spielzeiten( $frage ) {
	$jahre = array();
	if ( preg_match( '~(?<!\d)((?:19|20)?\d\d)\s*[/–-]\s*((?:19|20)?\d\d)(?!\d)~u', $frage, $t ) ) {
		$j     = (int) $t[1] < 100 ? (int) $t[1] + ( (int) $t[1] > 48 ? 1900 : 2000 ) : (int) $t[1];
		$jahre = ( $j + 1 ) % 100 === (int) $t[2] % 100 ? array( $j ) : array();
	} elseif ( preg_match( '~(?<!\d)((?:19|20)\d\d)(?!\d)~', $frage, $t ) ) {
		$jahre = array( (int) $t[1] - 1, (int) $t[1] );
		// Mit einem Monat ist klar, welche der beiden gemeint ist.
		$monat = dct_suche_monatszahl( $frage );
		$jahre = $monat ? array( $jahre[ $monat > 6 ? 1 : 0 ] ) : $jahre;
	}
	$aus = array();
	foreach ( $jahre as $j ) {
		if ( (int) ( dct_saison()['jahr'] ?? 0 ) === $j && dct_seite_url( 'saison' ) ) {
			$aus[] = array( 'Saison', dct_zeit_name( $j ), 'Die laufende Saison: Tabelle, Ergebnisse und Termine', dct_seite_url( 'saison' ) );
			continue;
		}
		$z = dct_spielzeit_url( $j ) ? dct_spielzeit( $j ) ?? dct_vorzeit_spielzeit( $j ) : null;
		if ( $z ) {
			$aus[] = array( 'Spielzeit', dct_zeit_name( $j ), ucfirst( dct_spielzeit_rang( $z ) ), dct_spielzeit_url( $j ) );
		}
	}
	return $aus;
}

/** Der Monat in „Dezember 2026“, 0 ohne Monat. Abkürzungen zählen auch, „Mai“ nicht in „Mainz“. */
function dct_suche_monatszahl( $frage ) {
	return preg_match( '~(?<!\p{L})(jan|feb|mär|apr|mai|jun|jul|aug|sep|okt|nov|dez)(?:uar|ruar|z|il|i|ust|t|tember|ober|ember)?\.?(?!\p{L})~iu', $frage, $t ) ? 1 + (int) array_search( mb_strtolower( $t[1] ), array( 'jan', 'feb', 'mär', 'apr', 'mai', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dez' ), true ) : 0;
}

/**
 * „Dezember 2026“: die Spiele aus diesem Monat, wenn sonst nichts dabeisteht. Mit einem Tag davor ist nur dieses eine Spiel gemeint.
 */
function dct_suche_monat( $frage ) {
	$monat = dct_suche_monatszahl( $frage );
	if ( ! $monat || ! preg_match( '~^\s*\p{L}+\.?\s+((?:19|20)\d\d)\s*$~u', $frage, $t ) ) {
		return array();
	}
	$jahr = (int) $t[1] - ( $monat > 6 ? 0 : 1 );
	$aus  = array();
	foreach ( dct_zettel_kette( $jahr ) as $z ) {
		if ( sprintf( '%d%02d', $t[1], $monat ) === wp_date( 'Ym', $z['zeit'] ) ) {
			$aus[] = array( 'Spielzettel', dct_zettel_paarung( $z ) . ( $z['tore'] ? ' ' . dct_zettel_stand( $z ) : '' ), wp_date( 'j. F Y', $z['zeit'] ) . ( $z['pokal'] ? ', ' . dct_pokal_name( dct_zettel_wett( $z ) ) : '' ), dct_zettel_url( $z, $jahr ) );
		}
	}
	return array_slice( $aus, 0, 7 );
}

/**
 * Drei Spiele, die am grünen Tisch entschieden wurden: Wer nach der Büchse, der Kastanie oder dem Pfosten sucht, meint sie.
 */
function dct_suche_besonders( $q ) {
	$aus = array();
	foreach ( array( '3. April 1971' => array( 'pfosten', 'pfostenbruch', 'torpfosten', 'spielabbruch' ), '20. Oktober 1971' => array( 'buechsenwurf', 'buechse' ), '11. September 1993' => array( 'kahn', 'kastanie', 'kastanienwurf', 'annulliert', 'wiederholungsspiel' ) ) as $tag => $worte ) {
		$aus = array_merge( $aus, array_intersect( explode( '-', $q ), $worte ) ? dct_suche_tag( $tag ) : array() );
	}
	return $aus;
}

/**
 * Schiedsrichter nach ihrem Nachnamen, mit Vornamen in der Frage nur nach dem ganzen Namen. Die mit den meisten Spielen zuerst.
 * Der letzte Wert sagt, ob jemand genau so heißt.
 */
function dct_suche_pfeife( $hat, $nachname, $q ) {
	$aus = array();
	foreach ( dct_seite_url( 'schiedsrichter' ) ? dct_pfeife_daten()['wer'] : array() as $kurz => $p ) {
		$nach = count( $aus ) < 3 ? dct_duell_kurz( dct_pfeife( $kurz )['nach'] ) : '';
		if ( $nach && ( $hat( $kurz ) || $nachname && $hat( $nach ) ) ) {
			$aus[] = array( 'Schiedsrichter', $p['n'], dct_pfeife_jahre( dct_pfeife( $kurz ) ) . ', ' . dct_menge( count( $p['s'] ), 'Spiel', 'Spiele' ) . ' von Gladbach', dct_pfeife_url( $kurz ), $nach === $q || $kurz === $q );
		}
	}
	return $aus;
}

/** Alle Namen von der Seite „Transfers und Gerüchte“. */
function dct_suche_gerede() {
	return dct_seite_url( 'transfers' ) ? dct_transfers( dct_seite( 'transfers' ) )['liste'] : array();
}

/** Wer als Zugang oder Abgang im Gespräch ist, mit unserer Einschätzung, höchstens drei. */
function dct_suche_geruechte( $hat, $q, $gemeint ) {
	$wer  = array_filter( dct_suche_gerede(), fn( $e ) => $hat( dct_duell_kurz( $e['name'] ) ) || $hat( dct_duell_kurz( $e['kurz'] ) ) );
	$ganz = array_filter( $wer, fn( $e ) => in_array( dct_duell_kurz( $e['name'] ), $gemeint, true ) || str_contains( $e['name'], ' ' ) && str_contains( "-$q-", '-' . dct_duell_kurz( $e['name'] ) . '-' ) );
	$wer  = $ganz || $gemeint ? $ganz : $wer;
	return array_map( function ( $e ) {
		$wort = 'gerücht' === $e['art'] ? DCT_STUFEN[ $e['stufe'] ][0] : ( 'erledigt' === $e['art'] ? 'vom Tisch' : 'bestätigt' );
		return array( 'Transfers', $e['name'], ( 'kommt' === $e['richtung'] ? 'Zugang: ' : 'Abgang: ' ) . $wort, dct_seite_url( 'transfers' ) . '#' . $e['id'] );
	}, array_slice( array_values( $wer ), 0, 3 ) );
}

/** Präsidenten und Manager, die nie für Gladbach spielten, nach ihrem Nachnamen. Der letzte Wert sagt, ob der ganze Name dasteht. */
function dct_suche_amt( $q ) {
	$seite = dct_seite_url( 'praesidenten-und-manager' );
	$aus   = array();
	foreach ( $seite ? array( 'Präsident' => dct_amt_praesidenten(), 'Manager' => dct_amt_manager() ) : array() as $was => $liste ) {
		foreach ( array_filter( $liste, fn( $e ) => ! isset( dct_gladbacher()[ $e['wer'] ] ) ) as $e ) {
			$name = dct_duell_kurz( $e['name'] );
			$letz = dct_duell_kurz( substr( strrchr( $e['name'], ' ' ), 1 ) );
			$ganz = str_contains( "-$q-", "-$name-" ) || str_ends_with( $q, "-$letz" ) && dct_vertippt( strtok( $q, '-' ), strtok( $name, '-' ) ) < 3;
			if ( $ganz || $letz === $q ) {
				$bild  = dct_lager_gesicht_trainer( $e['name'], (int) substr( (string) $e['zeit'][0][0], 0, 4 ) );
				$aus[] = array( $was, $e['name'], ucfirst( dct_amt_nur_jahre( $e ) ), $seite . '#' . dct_amt_anker( $e['name'] ), $ganz, 'bild' => dct_suche_gesicht( $bild, $e['name'] ) );
			}
		}
	}
	return array_filter( $aus, fn( $t ) => $t[4] ) ? array_values( array_filter( $aus, fn( $t ) => $t[4] ) ) : $aus;
}

function dct_suche_trainer( $hat ) {
	$seite = dct_seite( 'trainer' );
	if ( ! $seite || 'publish' !== get_post_status( $seite ) ) {
		return array();
	}
	$treffer = array_keys( array_filter( dct_trainer_liste(), fn( $t ) => $hat( dct_duell_kurz( $t[1] ) ) || $hat( dct_duell_kurz( $t[0] ) ) ) );
	$frueher = array_filter( dct_vorzeit_baenke(), fn( $b ) => 1964 > $b['von'] && array_filter( $b['wer'], fn( $wer ) => $hat( dct_duell_kurz( $wer ) ) || $hat( dct_duell_kurz( substr( strrchr( $wer, ' ' ), 1 ) ) ) ) );
	if ( ! $treffer && $frueher ) {
		return array_slice( array_map( fn( $b, $nr ) => array( 'Trainer', implode( ' und ', $b['wer'] ), ucfirst( $b['zeit'] ) . ', vor der Bundesliga', get_permalink( $seite ) . '#v-' . $nr ), $frueher, array_keys( $frueher ) ), 0, 3 );
	}
	// Wer zweimal kam, hat trotzdem nur eine Seite: Beide Amtszeiten stehen in einem Kasten.
	$aus = array();
	foreach ( $treffer ? dct_trainer_amtszeiten() : array() as $a ) {
		if ( in_array( $a['nr'], $treffer, true ) ) {
			$url                    = dct_bank_url( $a['name'] ) ?: get_permalink( $seite ) . '#t-' . $a['nr'];
			$aus[ $url ]['name']    = $a['name'];
			$aus[ $url ]['jahr']    = intdiv( dct_trainer_liste()[ $a['nr'] ][2], 10000 );
			$aus[ $url ]['zeit'][]  = $a['zeit'];
			$aus[ $url ]['spiele']  = ( $aus[ $url ]['spiele'] ?? 0 ) + count( $a['spiele'] );
		}
	}
	return array_slice( array_map( fn( $t, $url ) => array( 'Trainer', $t['name'], ucfirst( dct_aufzaehlung( $t['zeit'] ) ) . ', ' . dct_menge( $t['spiele'], 'Ligaspiel', 'Ligaspiele' ), $url, 'bild' => dct_suche_gesicht( dct_lager_gesicht_trainer( $t['name'], $t['jahr'] ), $t['name'] ) ), $aus, array_keys( $aus ) ), 0, 3 );
}

/**
 * Alle früheren Gladbacher, höchstens drei: zuerst, wer mit Nachnamen genau so hieß, dann die mit den meisten Spielen. Vom Nachnamen reicht das letzte
 * Wort, „Stegen“ meint ter Stegen. Steht in der Frage ein Vorname, muss er ungefähr passen: „Gerd Müller“ ist nicht Ludwig Müller.
 * Wer heute im Kader steht, kommt schon aus dct_suche_spieler().
 */
function dct_suche_gladbacher( $hat, $q, $nach ) {
	$alle = dct_seite_url( 'gladbacher' ) ? dct_gladbacher() : array();
	$vornamen = array_diff( explode( '-', $q ), explode( '-', $nach ) );
	$wer      = array();
	$genau    = array();
	foreach ( $alle as $id => $e ) {
		$ganz    = dct_duell_kurz( $e['n'] );
		$hinten  = dct_duell_kurz( dct_gladbacher_nach( $e ) );
		$letztes = ltrim( (string) strrchr( "-$hinten", '-' ), '-' );
		if ( str_contains( "-$q-", "-$ganz-" ) ) {
			$genau[ $id ] = 2;
		} elseif ( in_array( $nach, array( $hinten, $letztes ), true ) ) {
			$genau[ $id ] = 1;
		}
		if ( $hat( $ganz ) || ( $hat( $hinten ) || $hat( $letztes ) ) && ( ! $vornamen || array_filter( $vornamen, fn( $w ) => dct_vertippt( $w, strtok( $ganz, '-' ) ) < 3 ) ) ) {
			$wer[ $id ] = $e;
		}
	}
	// „Peter Nielsen“ meint nicht auch Carsten, „Schulz-Winge“ nicht auch Schulz.
	$wer = in_array( 2, $genau, true ) ? array_intersect_key( $wer, array_filter( $genau, fn( $n ) => 2 === $n ) ) : ( $genau && str_contains( $nach, '-' ) ? array_intersect_key( $wer, $genau ) : $wer );
	uasort( $wer, fn( $a, $b ) => array( $genau[ $b['id'] ] ?? 0, $b['sp'] ) <=> array( $genau[ $a['id'] ] ?? 0, $a['sp'] ) );
	$aus = array();
	foreach ( $wer as $id => $e ) {
		$url = dct_gladbacher_url( $id );
		if ( ! dct_spieler_url( dct_gladbacher_kader()[ $id ] ?? $id ) && count( $aus ) < 3 ) {
			$s     = $e['wer'] ? dct_torjaeger()[ $e['wer'] ] ?? null : null;
			$zahl  = array_filter( array( $e['sp'] ? dct_menge( $e['sp'], 'Ligaspiel', 'Ligaspiele' ) : '', $s && $s['liga'] ? dct_menge( $s['liga'], 'Bundesligator', 'Bundesligatore' ) : '' ) );
			$aus[] = array( 'Gladbacher', $e['n'], implode( ', ', array_filter( array( dct_gladbacher_position( $e ), $e['z'] ? dct_gladbacher_zeit( $e ) : '', dct_aufzaehlung( $zahl ) ) ) ), $url, 'bild' => dct_lager_gesicht_immer( $e ), 'genau' => isset( $genau[ $id ] ) );
		}
	}
	return $aus;
}

/** Wie die Gegner mit vollem Namen heißen: „Schalke 04“ und „Karlsruher SC“ finden sonst niemanden. */
const DCT_SUCHE_VEREINE = array(
	'1860 München'           => array( 'TSV 1860 München' ),
	'Aachen'                 => array( 'Alemannia Aachen' ),
	'Ahlen'                  => array( 'Rot Weiss Ahlen', 'LR Ahlen' ),
	'Aue'                    => array( 'FC Erzgebirge Aue', 'Wismut Aue' ),
	'Augsburg'               => array( 'FC Augsburg' ),
	'Bayern'                 => array( 'FC Bayern München' ),
	'Bielefeld'              => array( 'DSC Arminia Bielefeld' ),
	'Bochum'                 => array( 'VfL Bochum' ),
	'Braunschweig'           => array( 'Eintracht Braunschweig' ),
	'Bremen'                 => array( 'SV Werder Bremen' ),
	'Chemnitz'               => array( 'Chemnitzer FC' ),
	'Cottbus'                => array( 'FC Energie Cottbus' ),
	'Darmstadt'              => array( 'SV Darmstadt 98' ),
	'Dortmund'               => array( 'Borussia Dortmund' ),
	'Dresden'                => array( 'SG Dynamo Dresden' ),
	'Düsseldorf'             => array( 'Fortuna Düsseldorf' ),
	'Duisburg'               => array( 'MSV Duisburg' ),
	'Elversberg'             => array( 'SV Elversberg' ),
	'Essen'                  => array( 'Rot-Weiss Essen' ),
	'Fortuna Köln'           => array( 'SC Fortuna Köln' ),
	'Frankfurt'              => array( 'Eintracht Frankfurt' ),
	'Freiburg'               => array( 'SC Freiburg' ),
	'Fürth'                  => array( 'SpVgg Greuther Fürth' ),
	'Hannover'               => array( 'Hannover 96' ),
	'Heidenheim'             => array( '1. FC Heidenheim' ),
	'Hertha'                 => array( 'Hertha BSC Berlin' ),
	'Hoffenheim'             => array( 'TSG 1899 Hoffenheim' ),
	'Homburg'                => array( 'FC Homburg', 'FC 08 Homburg' ),
	'HSV'                    => array( 'Hamburger SV', 'Hamburg' ),
	'Ingolstadt'             => array( 'FC Ingolstadt 04' ),
	'Jena'                   => array( 'FC Carl Zeiss Jena' ),
	'Kaiserslautern'         => array( '1. FC Kaiserslautern' ),
	'Karlsruhe'              => array( 'Karlsruher SC' ),
	'Kiel'                   => array( 'KSV Holstein Kiel' ),
	'Koblenz'                => array( 'TuS Koblenz' ),
	'Köln'                   => array( '1. FC Köln' ),
	'Leipzig'                => array( 'RB Leipzig' ),
	'Leverkusen'             => array( 'Bayer 04 Leverkusen' ),
	'Mainz'                  => array( '1. FSV Mainz 05' ),
	'Mannheim'               => array( 'SV Waldhof Mannheim' ),
	'Neunkirchen'            => array( 'Borussia Neunkirchen' ),
	'Nürnberg'               => array( '1. FC Nürnberg' ),
	'Oberhausen'             => array( 'Rot-Weiß Oberhausen' ),
	'Offenbach'              => array( 'OFC Kickers Offenbach' ),
	'Osnabrück'              => array( 'VfL Osnabrück' ),
	'Paderborn'              => array( 'SC Paderborn 07' ),
	'Reutlingen'             => array( 'SSV Reutlingen 05' ),
	'Rostock'                => array( 'FC Hansa Rostock' ),
	'Saarbrücken'            => array( '1. FC Saarbrücken' ),
	'Schalke'                => array( 'FC Schalke 04' ),
	'St. Pauli'              => array( 'FC St. Pauli', 'FC Sankt Pauli' ),
	'Stuttgart'              => array( 'VfB Stuttgart' ),
	'Stuttgarter Kickers'    => array( 'SV Stuttgarter Kickers' ),
	'Tasmania Berlin'        => array( 'SC Tasmania 1900 Berlin' ),
	'Uerdingen'              => array( 'Bayer 05 Uerdingen', 'KFC Uerdingen' ),
	'Ulm'                    => array( 'SSV Ulm 1846' ),
	'Union Berlin'           => array( '1. FC Union Berlin' ),
	'Wattenscheid'           => array( 'SG Wattenscheid 09' ),
	'Wehen Wiesbaden'        => array( 'SV Wehen Wiesbaden' ),
	'Wolfsburg'              => array( 'VfL Wolfsburg' ),
	'Wuppertal'              => array( 'Wuppertaler SV' ),
);

/** Spitznamen, mit denen jemand nach einem Gladbacher sucht: Kürzel => Spitzname. */
const DCT_SUCHE_RUFNAMEN = array( 'allan-simonsen' => 'Alan', 'herbert-wimmer' => 'Hacki', 'karl-del-haye' => 'Calle', 'stefan-effenberg' => 'Effe', 'karlheinz-pflipsen' => 'Kalla', 'lothar-matthaeus' => 'Loddar', 'oliver-neuville' => 'Olli', 'patrick-herrmann' => 'Flaco', 'raul-bobadilla' => 'Boba', 'wolfgang-kleff' => 'Otto' );

/** Wo die Gegner aus dem Europapokal zu Hause sind, wenn es nicht im Namen steht. */
const DCT_SUCHE_STADT = array( 'Benfica' => 'lissabon', 'Juventus' => 'turin', 'Feyenoord' => 'rotterdam', 'Fenerbahçe' => 'istanbul', 'Başakşehir' => 'istanbul', 'Celtic' => 'glasgow', 'AC Mailand' => 'milan', 'Barcelona' => 'barca' );

/** Wie ein Gegner noch heißt. */
const DCT_SUCHE_SPITZNAMEN = array(
	'lautern' => 'Kaiserslautern', 'betze' => 'Kaiserslautern', 'kleeblatt' => 'Fürth', 'sankt-pauli' => 'St. Pauli',
	'bvb' => 'Dortmund', 'effzeh' => 'Köln', 'derby' => 'Köln', 's04' => 'Schalke', 'vfb' => 'Stuttgart', 'werder' => 'Bremen', 'eintracht-frankfurt' => 'Frankfurt', 'sge' => 'Frankfurt', 'hamburg' => 'HSV', 'hamburger-sv' => 'HSV',
	'bayer' => 'Leverkusen', 'fcb' => 'Bayern', 'fc-bayern' => 'Bayern', 'bayern-muenchen' => 'Bayern', 'rb' => 'Leipzig', 'rbl' => 'Leipzig', 'tsg' => 'Hoffenheim', 'fck' => 'Kaiserslautern', 'msv' => 'Duisburg', 'meiderich' => 'Duisburg', 'meidericher' => 'Duisburg',
	'union' => 'Union Berlin', 'arminia' => 'Bielefeld', 'club' => 'Nürnberg', 'fcn' => 'Nürnberg', 'ksc' => 'Karlsruhe', 'vfl-wolfsburg' => 'Wolfsburg', 'fca' => 'Augsburg', 'fsv' => 'Mainz', 'sechzig' => '1860 München', '1860' => '1860 München', 'loewen' => '1860 München', 'alemannia' => 'Aachen', 'rwe' => 'Essen', 'kickers' => 'Offenbach', 'waldhof' => 'Mannheim', 'hansa' => 'Rostock', 'tebe' => 'Tennis Borussia Berlin',
);

/** Bekannte Namensvettern, die gegen Gladbach trafen: Vereine, erste und letzte Saison. Von 1981 bis 1984 spielten beide Rummenigges bei den Bayern. */
const DCT_SUCHE_MUELLER = array(
	'gerd-mueller'   => array( array( 'Bayern' ), 1965, 1978 ),
	'dieter-mueller' => array( array( 'Köln' ), 1973, 1980 ),
	'hansi-mueller'  => array( array( 'Stuttgart' ), 1975, 1981 ),
	'thomas-mueller' => array( array( 'Bayern' ), 2008, 2024 ),
	'karl-heinz-rummenigge' => array( array( 'Bayern' ), 1974, 1980 ),
	'michael-rummenigge'    => array( array( 'Bayern', 'Dortmund' ), 1984, 1992 ),
);

/**
 * Wer seit 1965 für oder gegen Gladbach traf: die letzten drei Spiele mit einem Tor, auch in Pokal und Europapokal. Eigentore zählen nicht.
 * Ist es ein Gladbacher, kommen die Tore für Gladbach zuerst: Marco Reus traf später noch oft für Dortmund.
 * $gemeint sagt, wer von uns es sein darf. null heißt: keiner, dann zählen nur die Tore der anderen.
 * $dort grenzt auf Gegner und Jahre ein: array( Vereine, von, bis ). Fiel da kein Tor, zählen wieder alle.
 */
function dct_suche_tore( $hat, $gladbacher = false, $gemeint = array(), $dort = array() ) {
	$wir = array();
	$sie = array();
	if ( $dort && $dort[0] ) {
		for ( $jahr = min( $dort[2], (int) ( dct_saison()['jahr'] ?? dct_saison_beginn() ) ); $jahr >= $dort[1] && count( $wir ) < 3; $jahr-- ) {
			$wir = array_merge( $wir, dct_suche_tore_saison( $hat, $jahr, $gemeint, $dort[0] ) );
		}
		if ( $wir ) {
			return array_slice( $wir, 0, 3 );
		}
	}
	for ( $jahr = (int) ( dct_saison()['jahr'] ?? dct_saison_beginn() ); $jahr >= 1965 && count( $wir ) < 3 && ( $gladbacher || count( $wir ) + count( $sie ) < 3 ); $jahr-- ) {
		foreach ( dct_suche_tore_saison( $hat, $jahr, $gemeint ) as $t ) {
			if ( $gladbacher && $t[4] ) {
				$sie[] = $t;
			} else {
				$wir[] = $t;
			}
		}
	}
	return array_slice( array_merge( $wir, $sie ), 0, 3 );
}

/**
 * Wer gegen Gladbach traf, mit Link auf seine Striche: mit vollem Namen jeder, nur mit Nachnamen die beiden Besten ab drei Toren.
 * „allein“ sagt, dass einer mit vollem Namen gemeint ist, der sich den Nachnamen mit anderen Torschützen teilt.
 */
function dct_suche_striche( $q ) {
	$url = dct_seite_url( 'ihr-schon-wieder' );
	$aus = array();
	$je  = array();
	if ( ! $url || strlen( $q ) < 3 ) {
		return array();
	}
	foreach ( dct_striche()['leute'] as $name => $tore ) {
		$kurz = dct_duell_kurz( $name );
		$hint = substr( '-' . $kurz, strrpos( '-' . $kurz, '-' ) + 1 );
		$voll = str_contains( $kurz, '-' ) && str_contains( "-$q-", "-$kurz-" );

		$je[ $hint ] = ( $je[ $hint ] ?? 0 ) + 1;
		if ( $voll || count( $tore ) > 2 && str_ends_with( "-$kurz", "-$q" ) ) {
			$aus[] = array( 'Gegenspieler', $name, dct_menge( count( $tore ), 'Tor', 'Tore' ) . ' gegen Gladbach, ' . dct_striche_wo( $tore ), $url . '#' . dct_striche_id( $name ), $voll, 'hint' => $hint );
		}
	}
	$ganz = array_filter( $aus, fn( $t ) => $t[4] );
	return array_map( fn( $t ) => $t + array( 'allein' => $t[4] && $je[ $t['hint'] ] > 1 ), array_slice( array_values( $ganz ? $ganz : $aus ), 0, 2 ) );
}

/** Der letzte Wert sagt, ob das Tor gegen Gladbach fiel. */
function dct_suche_tore_saison( $hat, $jahr, $gemeint, $gegen = array() ) {
	$aus = array();
	// Steht ein Vorname dabei, zählen nur Tore von ihm selbst, für Gladbach und für seine anderen Vereine.
	$seins = function ( $z, $t ) use ( $jahr, $gemeint ) {
		if ( null === $gemeint ) {
			return $t[2] !== $z['heim'] && ! dct_gladbacher_gegen_uns( wp_date( 'Ymd', $z['zeit'] ), $t[0], $t[5] );
		}
		if ( $t[2] === $z['heim'] ) {
			return isset( $gemeint[ dct_gladbacher_schuetzen()[ dct_torjaeger_wer( dct_zettel_schuetze( $z, $t ), $jahr ) ] ?? '' ] );
		}
		$e = dct_gladbacher_gegen_uns( wp_date( 'Ymd', $z['zeit'] ), $t[0], $t[5] );
		if ( $e || $jahr < dct_saison_beginn() ) {
			return $e && isset( $gemeint[ $e['id'] ] );
		}
		// In der laufenden Saison steht das noch nicht in der Liste. Da reicht, dass er jetzt bei diesem Gegner spielt.
		return (bool) array_filter( array_intersect_key( dct_gladbacher(), $gemeint ), fn( $e ) => (bool) array_filter( $e['v'], fn( $v ) => null === $v[2] && dct_archiv_verein( $v[0] ) === dct_archiv_verein( $z['gegner'] ) ) );
	};
	foreach ( array_reverse( dct_zettel( $jahr ) ) as $z ) {
		if ( $gegen && ! in_array( dct_gegner_heute( dct_archiv_verein( $z['gegner'] ) ?: $z['gegner'] ), $gegen, true ) ) {
			continue;
		}
		$tore = array_filter( $z['lauf'] ?? array(), fn( $t ) => '' !== $t[3] && 'Eigentor' !== $t[4] && $hat( dct_duell_kurz( dct_zettel_schuetze( $z, $t ) ) ) && ( array() === $gemeint || $seins( $z, $t ) ) );
		if ( $tore ) {
			$namen = array_unique( array_map( fn( $t ) => dct_zettel_schuetze( $z, $t ), $tore ) );
			$stand = $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] );
			$stand = $stand[0] . ':' . $stand[1] . ( $z['zusatz'] ? ' ' . $z['zusatz'] : '' ) . ' ' . dct_gegen( $z );
			$trifft = count( $namen ) > 1 ? ' treffen' : ' trifft';
			// Das Ergebnis steht immer aus Gladbacher Sicht.
			$fuer  = ! array_filter( $tore, fn( $t ) => $t[2] === $z['heim'] );
			$aus[] = array( 'Torschütze', dct_aufzaehlung( $namen ) . $trifft . ( $fuer ? ' ' . wp_date( 'Y', $z['zeit'] ) . ' für ' . dct_gegner_den( $z['gegner'] ) : ', ' . $stand ), ( $fuer ? 'Gladbach ' . $stand . ', ' : '' ) . dct_aufzaehlung( array_map( fn( $t ) => dct_zettel_minute( $t, $z['dauer'] ), $tore ) ) . ' Minute, ' . wp_date( 'j. F Y', $z['zeit'] ), dct_zettel_url( $z, $jahr ), $fuer );
		}
	}
	return $aus;
}

function dct_suche_ergebnis( $frage ) {
	$seite = dct_seite( 'spielarchiv' );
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
			$aus[] = array( 'Begriff', end( $b['worte'] ), 'Kurz erklärt', get_permalink( dct_seite( 'begriffe' ) ) . '#' . $b['id'] );
		}
	}
	return array_slice( $aus, 0, 2 );
}

/** Impressum und Co. und die Rubriken, die gerade etwas zeigen: name, text, worte, url. */
function dct_suche_fest() {
	$aus = array();
	foreach ( array(
		array( 'impressum', 'Impressum', 'Wer den Blog macht und wie du schreiben kannst', 'impressum kontakt adresse mail email anbieter werbung kooperation' ),
		array( 'ueber', 'Über den Blog', 'Worum es hier geht und wie wir arbeiten', 'ueber-den ueber-uns blog fanblog redaktion autor fohlendaten' ),
		array( 'datenschutz', 'Datenschutz', 'Welche Daten anfallen und was davon bleibt', 'datenschutz dsgvo cookie cookies einwilligung' ),
		array( 'bildnachweise', 'Bildnachweise', 'Alle Fotos mit Urheber und Lizenz', 'bildnachweis bildnachweise bildrechte urheber lizenz fotografen' ),
	) as $s ) {
		$aus[] = array( 'name' => $s[1], 'text' => $s[2], 'worte' => $s[3], 'url' => (string) dct_seite_url( $s[0] ) );
	}
	foreach ( array(
		array( 'kull', 'Aus der Kull', 'Geschichten von früher, vom Bökelberg bis Madrid', 'aus-der-kull kull geschichten' ),
		array( 'vorbericht', 'Vorberichte', 'Was vor dem Spiel zu wissen ist', 'vorbericht vorberichte spielvorschau' ),
		array( 'datencheck', 'Datenchecks', 'Was die Zahlen über Gladbach sagen', 'datencheck datenchecks analyse analysen' ),
		array( 'gegner', 'Gegner-Analysen', 'So spielen die nächsten Gegner', 'gegner-analyse gegner-analysen gegneranalyse gegneranalysen' ),
		array( 'fans', 'Fans', 'Kurve, Auswärtsfahrten und Freundschaften', 'fans fanszene nordkurve ultras choreo fanfreundschaften' ),
	) as $s ) {
		$kat   = dct_kategorie( $s[0] );
		$aus[] = array( 'name' => $s[1], 'text' => $s[2], 'worte' => $s[3], 'url' => dct_rubrik_voll( $kat ) ? (string) get_category_link( $kat ) : '' );
	}
	return $aus;
}

/**
 * Die Seiten zum Nachschlagen und Ausprobieren, dazu Impressum und Co. Vorn steht, was genau so heißt, danach zählt, wie weit vorn das Wort in der Liste der Seite steht.
 */
function dct_suche_werkzeuge( $q ) {
	// Kurze und allgemeine Wörter zählen nur ganz: „mail“ steckt sonst in Mailand, „live“ in Liverpool, „Platz“ im Platzverweis. Und eine rote Karte ist keine Landkarte.
	$ganz = array( 'karte', 'platz', 'meine', 'stadt', 'fahrt', 'reise', 'punkte', 'stand' );
	$q    = trim( (string) preg_replace( '~(?<![a-z])(?:rote?|gelbe?|gelb-rote?|gelbrote?)-karten?(?![a-z])~', '', $q ), '-' );
	$alle = array_merge( dct_werkzeuge(), dct_suche_fest() );
	$aus  = array();
	foreach ( $alle as $w ) {
		$worte = explode( ' ', $w['worte'] );
		$passt = array_filter( $worte, fn( $wort ) => str_contains( "-$q-", strlen( $wort ) > 4 && ! in_array( $wort, $ganz, true ) ? "-$wort" : "-$wort-" ) );
		$heisst = dct_duell_kurz( $w['name'] ) === $q;
		if ( $w['url'] && ( $passt || $heisst ) ) {
			$aus[]  = array( 'Seite', $w['name'], $w['text'], $w['url'], $heisst || in_array( $q, $worte, true ), array( $heisst ? 99 : max( array_map( 'strlen', $passt ) ), -(int) array_key_first( $passt ) ) );
		}
	}
	usort( $aus, fn( $a, $b ) => array( $b[4], $b[5] ) <=> array( $a[4], $a[5] ) );
	return array_slice( $aus, 0, 3 );
}

/** „78“ meint 1978, „26“ meint 2026. */
function dct_suche_jahr( $jahr ) {
	return (int) $jahr + ( (int) $jahr > 99 ? 0 : ( (int) $jahr > 60 ? 1900 : 2000 ) );
}

/**
 * „7.1.1967“, „7.1.67“ oder „7. Januar 1967“: das Spiel von diesem Tag.
 */
function dct_suche_tag( $frage ) {
	$monate = array( 'jan', 'feb', 'mär', 'apr', 'mai', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dez' );
	if ( ! preg_match( '~(?<!\d)(\d{1,2})\.\s*(?:(\d{1,2})\.|(\p{L}{3})\p{L}*\.?)\s*((?:19|20)?\d\d)(?!\d)~u', $frage, $t ) ) {
		return array();
	}
	$monat = $t[2] ? (int) $t[2] : 1 + (int) array_search( mb_strtolower( $t[3] ), $monate, true );
	$monat = $t[2] || in_array( mb_strtolower( $t[3] ), $monate, true ) ? $monat : 0;
	$t[4]  = dct_suche_jahr( $t[4] );
	$aus   = array();
	if ( checkdate( $monat, (int) $t[1], $t[4] ) ) {
		$tag = ( new DateTimeImmutable( sprintf( '%d-%02d-%02d 12:00', $t[4], $monat, $t[1] ), wp_timezone() ) )->getTimestamp();
		$da  = array_filter( array( dct_zettel_vom( $tag ), dct_zettel_vom( $tag, true ) ) );
		$da  = $da ? $da : array_filter( dct_zettel_kommende(), fn( $z ) => dct_tag( $z['zeit'] ) === dct_tag( $tag ) );
		foreach ( $da as $z ) {
			$aus[] = array( 'Spielzettel', dct_zettel_paarung( $z ) . ( $z['tore'] ? ' ' . dct_zettel_stand( $z ) : '' ), wp_date( 'j. F Y', $tag ), dct_zettel_url( $z, dct_spielzeit_von( dct_tag( $tag ) ) ) );
		}
	}
	return $aus;
}

/**
 * „koeln“ und „Koln“ finden dasselbe wie „Köln“: Wörter, die es hier gibt, bekommen ihre Umlaute zurück. „7.1.67“ wird zu „7. Januar 1967“, so steht es in den Beiträgen,
 * und „Günther Netzer“ zu Günter.
 */
function dct_suche_umlaute( $frage ) {
	$frage = preg_replace_callback( '~(?<![\d.])(\d{1,2})\.\s?(\d{1,2})\.\s?((?:19|20)?\d\d)(?![\d.])~', fn( $t ) => checkdate( (int) $t[2], (int) $t[1], dct_suche_jahr( $t[3] ) ) ? (int) $t[1] . '. ' . $GLOBALS['wp_locale']->get_month( (int) $t[2] ) . ' ' . dct_suche_jahr( $t[3] ) : $t[0], $frage );
	// Alle Welt sagt Büchse, mancher Dose.
	$frage = preg_replace( '~(?<!\pL)(?:cola-?)?dosen?-?wurf(?!\pL)~iu', 'Büchsenwurf', $frage );
	$frage = preg_replace_callback( '~(\d{1,2}\.\s?\p{L}{3,9})\s(\d\d)(?!\d|:|\s?Uhr)~u', fn( $t ) => dct_suche_monatszahl( $t[1] ) ? $t[1] . ' ' . dct_suche_jahr( $t[2] ) : $t[0], $frage );
	if ( ! preg_match( '/\p{L}{4}/u', $frage ) ) {
		return $frage;
	}
	$namen = array( 'Bökelberg', 'Mönchengladbach', 'München', 'Müller', 'Türkei', 'Europäisch', 'Verlängerung', 'Rückrunde', 'Schützen', 'Torjäger', 'Gerüchte', 'Verträge', 'Zuschüsse', 'Büchsenwurf', 'Büchse', 'Rätsel', 'Überraschung', 'Überraschungen', 'Länderspiel', 'Stürmer', 'Torhüter', 'Rückennummer', 'Aufstellung', 'Fanfreundschaft' );
	preg_match_all( '/\p{L}+/u', implode( ' ', array_map( 'strval', array_keys( dct_duell_vereine() + dct_pokal_europa() ) ) ) . ' ' . implode( ' ', array_column( dct_trainer_liste(), 1 ) ) . ' ' . implode( ' ', array_keys( dct_torjaeger() ) ) . ' ' . implode( ' ', array_column( dct_spieler_alle(), 'name' ) ) . ' ' . implode( ' ', $namen ), $m );
	$mit  = array();
	$ohne = array();
	$da   = array_flip( array_map( 'mb_strtolower', $m[0] ) );
	foreach ( $m[0] as $w ) {
		if ( preg_match( '/[äöüÄÖÜ]/u', $w ) ) {
			$mit[ dct_duell_kurz( $w ) ] = $w;
			$ohne[ mb_strtolower( remove_accents( strtr( $w, array( 'ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'Ä' => 'A', 'Ö' => 'O', 'Ü' => 'U' ) ) ) ) ] = $w;
		}
	}
	// Kasper Bøgelund wird hier meist mit ö geschrieben.
	$mit['boegelund'] = 'Bøgelund';
	// „Kohler“ bleibt Kohler, wenn es ihn gibt. Unter fünf Buchstaben träfe es sonst auch andere Wörter, nur „Koln“ ist eindeutig.
	$frage = preg_replace_callback( '/\p{L}{4,}/u', fn( $w ) => isset( $da[ mb_strtolower( $w[0] ) ] ) ? $w[0] : ( $mit[ dct_duell_kurz( $w[0] ) ] ?? ( mb_strlen( $w[0] ) > 4 || 'koln' === strtolower( $w[0] ) ? $ohne[ strtolower( $w[0] ) ] ?? $w[0] : $w[0] ) ), $frage );
	return dct_suche_vorname( $frage );
}

/**
 * „Günther Netzer“ und „Stephan Effenberg“: Steht hinter einem fast richtigen Vornamen der Nachname eines Torschützen oder Trainers, wird er richtig geschrieben.
 */
function dct_suche_vorname( $frage ) {
	if ( ! preg_match( '/(\p{L}{4,})\s+(\p{L}{3,})\s*$/u', $frage, $w ) ) {
		return $frage;
	}
	$best = array( 3, '' );
	foreach ( array_merge( array_column( dct_torjaeger(), 'name' ), array_column( dct_gladbacher(), 'n' ), array_column( dct_trainer_liste(), 0 ) ) as $name ) {
		$teile = explode( ' ', $name, 2 );
		if ( isset( $teile[1] ) && dct_duell_kurz( $teile[1] ) === dct_duell_kurz( $w[2] ) ) {
			$n    = dct_vertippt( dct_duell_kurz( $w[1] ), dct_duell_kurz( $teile[0] ) );
			$best = $n < $best[0] ? array( $n, $teile[0] ) : $best;
		}
	}
	return $best[0] ? ( '' === $best[1] ? $frage : str_replace( $w[1], $best[1], $frage ) ) : $frage;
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
 * „Enke“ steckt in „denken“ und „Elf“ in „zwölf“: Ganz kurze Wörter und kurze Nachnamen müssen in den Beiträgen am Anfang eines Wortes stehen.
 */
function dct_suche_wortanfang( $sql, $q ) {
	global $wpdb;
	if ( ! $sql || ! $q->is_main_query() || ! $q->is_search() || is_admin() ) {
		return $sql;
	}
	$namen = null;
	foreach ( array_filter( (array) $q->get( 'search_terms' ), fn( $w ) => preg_match( '/^\p{L}{2,6}$/u', $w ) ) as $w ) {
		if ( mb_strlen( $w ) > 3 ) {
			$namen = $namen ?? array_flip( array_map( fn( $n ) => mb_strtolower( (string) preg_replace( '/^.*\s/u', '', $n ) ), array_keys( dct_namen() ) ) );
			if ( ! isset( $namen[ mb_strtolower( $w ) ] ) ) {
				continue;
			}
		}
		$muster = '(^|[^[:alpha:]])' . $w;
		$sql   .= $wpdb->prepare( ' AND ( post_title REGEXP %s OR post_excerpt REGEXP %s OR post_content REGEXP %s )', $muster, $muster, $muster );
	}
	return $sql;
}
add_filter( 'posts_search', 'dct_suche_wortanfang', 10, 2 );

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
	$dazu( implode( ' ', array_map( 'strval', array_keys( dct_duell_vereine() + dct_pokal_europa() ) ) ) . ' ' . implode( ' ', array_column( dct_trainer_liste(), 1 ) ) . ' ' . implode( ' ', array_keys( array_filter( dct_torjaeger(), fn( $s ) => $s['liga'] > 9 ) ) ) . ' ' . implode( ' ', array_map( 'dct_spieler_nachname', dct_spieler_alle() ) ) . ' ' . implode( ' ', array_map( 'dct_gladbacher_nach', array_filter( dct_gladbacher(), fn( $e ) => $e['sp'] > 30 ) ) ) . ' ' . implode( ' ', array_column( dct_suche_gerede(), 'kurz' ) ), true );
	// „rote karte“ meint nicht Roter Stern Belgrad.
	$worte['Roter'] = false;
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
			// „rote“ ist kein Tippfehler von „Roter“, bei Namen schon: „Dortmun“.
			if ( $k === $q || ( ! $sicher && ( str_starts_with( $k, $q ) || str_starts_with( $q, $k ) ) ) ) {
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

/** Naheliegende Adressen, die es so nicht gibt: getippt => Seite oder Rubrik. */
const DCT_SUCHE_ADRESSEN = array(
	'archiv'                   => 'stoebern',
	'spieler'                  => 'kader mannschaft team spielerkader',
	'saison'                   => 'tabelle spielplan ergebnisse termine bundesliga',
	'transfers'                => 'transfer geruechte transfergeruechte wechsel zugaenge abgaenge',
	'spieltag'                 => 'live liveticker ticker',
	'tippspiel'                => 'tipp tipps tippen',
	'torjaeger'                => 'torschuetzen tore scorer',
	'pokal'                    => 'dfb-pokal europapokal europa champions-league',
	'fotos'                    => 'bilder album galerie',
	'gladbacher'               => 'spieler-von-frueher legenden alle-gladbacher',
	'trainer'                  => 'alle-trainer',
	'praesidenten-und-manager' => 'praesidenten praesident manager sportdirektoren',
	'geschichte'               => 'historie chronik vereinsgeschichte',
	'impressum'                => 'kontakt',
	'barcelona'                => 'fc-barcelona',
	'datenschutz'              => 'datenschutzerklaerung',
	'ueber'                    => 'ueber-uns about',
	'datencheck'               => 'datenchecks analyse analysen',
	'vorbericht'               => 'vorberichte vorschau',
	'kull'                     => 'aus-der-kull',
);

/** Wohin eine Adresse führt, die es nicht gibt: zur gemeinten Seite, Rubrik oder Saison, zu einem Gladbacher oder Gegner. Sonst leer. */
function dct_suche_adresse( $pfad ) {
	$wort = sanitize_title( remove_accents( $pfad, 'de_DE' ) );
	if ( ! preg_match( '/^[\p{L}\d -]{3,40}$/u', $pfad ) || '' === $wort ) {
		return '';
	}
	foreach ( DCT_SUCHE_ADRESSEN as $ziel => $worte ) {
		if ( in_array( $wort, explode( ' ', $worte ), true ) ) {
			$wort = $ziel;
			break;
		}
	}
	$seite  = $wort !== $pfad ? dct_seite_url( $wort ) : '';
	$rubrik = dct_kategorie( $wort );
	if ( $seite || ( $rubrik && $rubrik->count ) ) {
		return $seite ? $seite : (string) get_category_link( $rubrik );
	}
	if ( preg_match( '/^(\d{4})-(\d\d)$/', $wort, $m ) ) {
		return (int) $m[2] !== ( $m[1] + 1 ) % 100 ? '' : ( (int) $m[1] === dct_saison_beginn() ? dct_seite_url( 'saison' ) : dct_spielzeit_url( (int) $m[1] ) );
	}
	if ( isset( dct_gladbacher()[ $wort ] ) ) {
		return dct_gladbacher_url( $wort );
	}
	// Ein Nachname oder Verein führt weiter, wenn er eindeutig ist.
	$alle = dct_suche_treffer( strtr( $wort, '-', ' ' ) );
	$da   = array_filter( $alle, fn( $t ) => in_array( $t[0], array( 'Spieler', 'Gladbacher', 'Trainer', 'Manager', 'Präsident', 'Schiedsrichter', 'Gegner', 'Europapokal' ), true ) && str_contains( '-' . sanitize_title( remove_accents( $t[1], 'de_DE' ) ) . '-', '-' . $wort . '-' ) );
	// Ein Schiedsrichter ist nur gemeint, wenn sonst niemand so heißt. Und „Schalke 04“ oder „Werder Bremen“ meinen den Gegner, auch wenn er bei uns kürzer heißt.
	$ohne = array_filter( $da, fn( $t ) => 'Schiedsrichter' !== $t[0] );
	$da   = $ohne ? $ohne : $da;
	$da   = $da ? $da : array_filter( $alle, fn( $t ) => 'Gegner' === $t[0] );
	// Heißt ein Gegner genau so, gewinnt er: „Barcelona“ ist nicht Espanyol Barcelona.
	$genau = array_filter( $da, fn( $t ) => str_ends_with( sanitize_title( remove_accents( $t[1], 'de_DE' ) ), '-gegen-' . $wort ) );
	$da    = $genau ? $genau : $da;
	return 1 === count( array_unique( array_column( $da, 1 ) ) ) ? reset( $da )[3] : '';
}

/** Das kleine Porträt oder, wenn es keins gibt, der Anfangsbuchstabe des Nachnamens. */
function dct_suche_gesicht( $bild, $name ) {
	return $bild ? $bild : '<span class="gesicht gesicht--ohne" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( ltrim( (string) strrchr( ' ' . $name, ' ' ) ), 0, 1 ) ) ) . '</span>';
}

/**
 * Die Treffer als Liste über den Beiträgen.
 */
function dct_suche_kasten( $treffer ) {
	$html = '';
	foreach ( $treffer as $t ) {
		$html .= '<li><a' . ( empty( $t['bild'] ) ? '' : ' class="hat-gesicht"' ) . ' href="' . esc_url( $t[3] ) . '">' . ( $t['bild'] ?? '' ) . '<small>' . esc_html( $t[0] ) . '</small><b>' . esc_html( $t[1] ) . '</b><span>' . esc_html( $t[2] ) . '</span></a></li>';
	}
	$seite = str_contains( $html, '<img' ) ? dct_seite( 'bildnachweise' ) : null;
	return $html ? '<section class="treffer" aria-label="Zum Nachschlagen"><ul>' . $html . '</ul>' . ( $seite ? '<p class="bildtext">Die Porträts stehen mit Jahr und Fotograf bei den <a href="' . esc_url( get_permalink( $seite ) . '#portraets' ) . '">Bildnachweisen</a>.</p>' : '' ) . '</section>' : '';
}
