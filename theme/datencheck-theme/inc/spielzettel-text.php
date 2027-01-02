<?php
/**
 * Der Spielzettel in Worten: ein kurzer Absatz unter dem Ergebnis, dazu Beschreibung und strukturierte Daten für Suchmaschinen.
 * Alles entsteht aus denselben Angaben, die auch die Seite zeigt.
 */
defined( 'ABSPATH' ) || exit;

/** „A, B und C“ */
function dct_zettel_reihe( $teile ) {
	$letzter = array_pop( $teile );
	return $teile ? implode( ', ', $teile ) . ' und ' . $letzter : (string) $letzter;
}

/** „im Achtelfinale des DFB-Pokals“, „in der 1. Runde des Europapokals der Landesmeister“, leer in der Liga. */
function dct_zettel_im_wettbewerb( $z ) {
	$wett = dct_zettel_wett( $z );
	if ( '' === $wett ) {
		return '';
	}
	if ( 'Relegation' === $wett ) {
		return 'im ' . $z['runde'] . ' der Relegation';
	}
	if ( 'Supercup' === $wett ) {
		return 'im Supercup';
	}
	$art   = array( 'Gruppenphase' => 'in der Gruppenphase', 'Play-off' => 'in den Play-offs', 'Qualifikation' => 'in der Qualifikation' );
	$runde = $art[ $z['runde'] ] ?? ( preg_match( '/^\d+\. Runde$/', $z['runde'] ) ? 'in der ' : 'im ' ) . $z['runde'];
	return $runde . ' ' . ( array( 'Landesmeister' => 'des Europapokals der Landesmeister', 'Pokalsieger' => 'des Europapokals der Pokalsieger', 'DFB-Pokal' => 'des DFB-Pokals', 'UEFA-Cup' => 'des UEFA-Cups', 'Ligapokal' => 'des Ligapokals', 'Weltpokal' => 'des Weltpokals' )[ $wett ] ?? "der $wett" );
}

/** „am 5. Dezember 2015“, bei unsicherem Tag „im April 1975“. */
function dct_zettel_wann( $z ) {
	return ( $z['sicher'] ?? true ? 'am ' : 'im ' ) . dct_zettel_tag( $z, 'j. F Y' );
}

/**
 * Wer für ein Team traf, in der Reihenfolge der Tore: array( Tore, Eigentore ), je „Heynckes (8., 20. per Elfmeter)“.
 * Ein Eigentor steht bei dem Team, für das es zählte. Leer, wenn ein Name fehlt.
 */
function dct_zettel_schuetzen( $z, $gladbach, $minuten = true ) {
	$aus = array( array(), array() );
	foreach ( $z['lauf'] ?? array() as $t ) {
		if ( ( $t[2] === $z['heim'] ) !== $gladbach ) {
			continue;
		}
		if ( '' === $t[3] ) {
			return array( array(), array() );
		}
		$aus[ 'Eigentor' === $t[4] ? 1 : 0 ][ dct_zettel_schuetze( $z, $t ) ][] = array( dct_zettel_minute( $t, $z['dauer'] ), 'Elfmeter' === $t[4] );
	}
	// Traf jemand nur vom Punkt, steht das einmal am Ende: „28. und 49., beide per Elfmeter“.
	$wann = fn( $m ) => count( $m ) > 1 && count( $m ) === count( array_filter( array_column( $m, 1 ) ) )
		? dct_zettel_reihe( array_column( $m, 0 ) ) . ( 2 === count( $m ) ? ', beide' : ', alle' ) . ' per Elfmeter'
		: implode( ', ', array_map( fn( $x ) => $x[0] . ( $x[1] ? ' per Elfmeter' : '' ), $m ) );
	return array_map( fn( $l ) => array_map( fn( $n, $m ) => $n . ( $minuten ? ' (' . $wann( $m ) . ')' : '' ), array_map( 'strval', array_keys( $l ) ), $l ), $aus );
}

/**
 * „Für Gladbach trafen Wendt (54.) und Stindl (66.), für Bayern traf Ribéry (81.).“
 */
function dct_zettel_torsatz( $z ) {
	$tore  = $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] );
	$teile = array();
	foreach ( array( 'Gladbach', dct_gegner_den( $z['gegner'] ) ) as $i => $team ) {
		list( $namen, $eigen ) = dct_zettel_schuetzen( $z, ! $i );
		// Fehlt auf einer Seite ein Name, wäre der Satz nur halb richtig.
		if ( ! $namen && ! $eigen ) {
			if ( $tore[ $i ] ) {
				return '';
			}
			continue;
		}
		$viele   = count( $eigen ) > 1 || str_contains( $eigen[0] ?? '', '., ' );
		$eigen   = $eigen ? ( $viele ? 'Eigentore von ' : 'ein Eigentor von ' ) . dct_zettel_reihe( $eigen ) : '';
		$teile[] = "für $team " . ( $namen ? ( 1 === count( $namen ) ? 'traf ' : 'trafen ' ) . dct_zettel_reihe( $namen ) . ( $eigen ? ', dazu ' . ( $viele ? 'kamen ' : 'kam ' ) . $eigen : '' ) : ( $viele ? 'zählten ' : 'zählte ' ) . $eigen );
	}
	return $teile ? ucfirst( implode( ', ', $teile ) ) . '.' : '';
}

/** „Zur Pause führte Gladbach 2:0.“ Leer bei 0:0 oder wenn danach nichts mehr passierte. */
function dct_zettel_pausensatz( $z ) {
	$halb = array( 0, 0 );
	foreach ( $z['lauf'] ?? array() as $t ) {
		$halb[ $t[2] === $z['heim'] ? 0 : 1 ] += $t[1] ? 1 : 0;
	}
	if ( ! array_sum( $halb ) || count( $z['lauf'] ) === array_sum( $halb ) ) {
		return array_sum( $halb ) > 1 ? 'Alle Tore fielen vor der Pause.' : '';
	}
	return 'Zur Pause ' . ( $halb[0] > $halb[1] ? 'führte Gladbach ' : ( $halb[0] < $halb[1] ? 'lag Gladbach ' : 'stand es ' ) ) . "$halb[0]:$halb[1]" . ( $halb[0] < $halb[1] ? ' zurück.' : '.' );
}

/** „nach dem Pfostenbruch mit 0:2 gewertet“ */
function dct_zettel_gewertet( $z, $stand ) {
	return trim( preg_replace( '/^gewertet/', '', $z['hinweis'] ) ) . " mit $stand gewertet";
}

/** Das andere Ligaspiel gegen denselben Gegner in dieser Spielzeit, sonst null. */
function dct_zettel_gegenstueck( $z ) {
	if ( $z['pokal'] || ! isset( $z['jahr'] ) ) {
		return null;
	}
	$andere = array_filter( dct_zettel_kette( $z['jahr'] ), fn( $s ) => ! $s['pokal'] && dct_gegner_heute( $s['gegner'] ) === dct_gegner_heute( $z['gegner'] ) && $s['zeit'] !== $z['zeit'] );
	return 1 === count( $andere ) ? reset( $andere ) : null;
}

/** „Das Rückspiel gewann Gladbach am 23. April 2016 mit 2:1.“ Der Name des Spiels führt auf dessen Seite. */
function dct_zettel_gegensatz( $z ) {
	$s = dct_zettel_gegenstueck( $z );
	if ( ! $s ) {
		return '';
	}
	$davor = $s['zeit'] < $z['zeit'];
	$wort  = $davor ? 'Hinspiel' : 'Rückspiel';
	$url   = dct_zettel_url( $s, $z['jahr'] );
	$das   = 'Das ' . ( $url ? '<a href="' . esc_url( $url ) . '">' . $wort . '</a>' : $wort );
	$wann  = dct_zettel_wann( $s );
	if ( ! $s['tore'] ) {
		return empty( $s['offen'] ) ? "$das ist $wann." : "$das folgt am " . $s['nummer'] . '. Spieltag.';
	}
	list( $wir, $die ) = $s['heim'] ? $s['tore'] : array_reverse( $s['tore'] );
	if ( ! empty( $s['hinweis'] ) ) {
		return "$das $wann wurde " . dct_zettel_gewertet( $s, "$wir:$die" ) . '.';
	}
	if ( $wir === $die ) {
		return $davor ? "$das $wann war $wir:$die ausgegangen." : "$das $wann endete $wir:$die.";
	}
	$tat = $wir > $die ? array( 'gewann', 'gewonnen' ) : array( 'verlor', 'verloren' );
	return $davor ? "$das hatte Gladbach $wann mit $wir:$die $tat[1]." : "$das $tat[0] Gladbach $wann mit $wir:$die.";
}

/**
 * „Nach dem 15. Spieltag stand Gladbach auf Platz 3, am Ende der Saison 2015/16 auf Platz 4.“ Die Punkte stehen oben in der Tafel.
 */
function dct_zettel_tabellensatz( $z ) {
	$nach = $z['tabelle']['nachher'][0] ?? 0;
	if ( ! $nach || ! isset( $z['jahr'] ) ) {
		return '';
	}
	// Ein nachgeholtes Spiel gehört zu einem Spieltag, der längst vorbei war.
	$liga  = array_values( array_filter( dct_zettel_kette( $z['jahr'] ), fn( $s ) => ! $s['pokal'] ) );
	$platz = array_search( $z['zeit'], array_column( $liga, 'zeit' ), true );
	$satz  = ( $z['nummer'] && $platz + 1 === $z['nummer'] ? "Nach dem {$z['nummer']}. Spieltag" : 'Danach' ) . " stand Gladbach auf Platz $nach";
	$zeit  = dct_zettel_alt( $z ) ? dct_spielzeit( $z['jahr'] ) : null;
	if ( ! $zeit ) {
		return "$satz.";
	}
	$url     = dct_spielzeit_url( $z['jahr'] );
	$name    = 'Saison ' . dct_zeit_name( $z['jahr'] );
	$name    = $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a>' : esc_html( $name );
	$ende    = "am Ende der $name";
	$meister = 1 === $zeit['platz'] && 1 === $zeit['liga'];
	$folge   = $zeit['ab'] ? ' und stieg ab' : ( $zeit['auf'] ? ' und stieg in die Bundesliga auf' : '' );
	if ( $platz === count( $liga ) - 1 ) {
		return "Es war das letzte Ligaspiel der $name. " . ( $meister ? 'Gladbach war Deutscher Meister.' : "Gladbach beendete sie auf Platz {$zeit['platz']}$folge." );
	}
	if ( $meister ) {
		return "$satz, $ende war die Mannschaft Deutscher Meister.";
	}
	return $satz . ( $nach === $zeit['platz'] ? ", genau wie $ende" . ( $folge ? '. Gladbach' . substr( $folge, 4 ) : '' ) : ", $ende auf Platz {$zeit['platz']}$folge" ) . '.';
}

/** Der erste Satz: wer, wann, wo, wie es ausging. */
function dct_zettel_ergebnissatz( $z ) {
	list( $wir, $die ) = $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] );
	$wann   = dct_zettel_wann( $z );
	$gegen  = 'gegen ' . dct_gegner_den( $z['gegner'] );
	$wo     = empty( $z['ort'] ) ? ( $z['heim'] ? 'zu Hause' : 'auswärts' ) : 'in ' . $z['ort'];
	$wetter = dct_zettel_im_wettbewerb( $z );
	$wetter = $wetter ? "$wetter " : ( 2 === ( $z['liga'] ?? 1 ) ? 'in der 2. Bundesliga ' : 'in der Bundesliga ' );
	if ( ! empty( $z['hinweis'] ) && 'nicht gewertet' !== $z['hinweis'] ) {
		return "Das Bundesligaspiel zwischen Borussia Mönchengladbach und {$z['gegner']} $wann wurde " . dct_zettel_gewertet( $z, "$wir:$die" ) . '.';
	}
	$elfer = $z['elfer'] ?? null;
	$sieg  = $elfer ? $elfer[0] <=> $elfer[1] : $wir <=> $die;
	$stand = $elfer ? "$elfer[0]:$elfer[1] im Elfmeterschießen" : "$wir:$die" . ( 'n. V.' === $z['zusatz'] ? ' nach Verlängerung' : '' );
	return 'Borussia Mönchengladbach ' . ( $sieg > 0 ? 'gewann' : ( $sieg ? 'verlor' : 'spielte' ) ) . " $wann $wetter$wo $stand $gegen."
		. ( $elfer ? " Nach 120 Minuten hatte es $wir:$die gestanden." : '' )
		. ( empty( $z['hinweis'] ) ? '' : ' Das Ergebnis wurde später nicht gewertet.' );
}

/**
 * Das Spiel in wenigen Sätzen, fertig für die Ausgabe. Vor dem Abpfiff leer.
 */
function dct_zettel_bericht( $z ) {
	if ( ! $z['tore'] ) {
		return '';
	}
	return implode( ' ', array_filter( array(
		esc_html( dct_zettel_ergebnissatz( $z ) ),
		esc_html( dct_zettel_tisch( $z )['kurz'] ?? '' ),
		esc_html( dct_zettel_torsatz( $z ) ),
		esc_html( dct_zettel_pausensatz( $z ) ),
		dct_zettel_gegensatz( $z ),
		dct_zettel_tabellensatz( $z ),
	) ) );
}

/* ---------- Suchmaschinen ---------- */

/**
 * Beschreibung für die Trefferliste, höchstens 155 Zeichen: Paarung mit vollem Vereinsnamen, Tag und wer traf. Bei vielen Toren fallen erst die
 * Zwischenstände weg, dann die Minuten. Ohne Torschützen steht dort, was die Seite sonst zeigt.
 */
function dct_zettel_beschreibung( $z ) {
	$spiel = str_replace( 'Gladbach', 'Borussia Mönchengladbach', dct_zettel_paarung( $z ) ) . ' ' . dct_zettel_stand( $z ) . ' ' . dct_zettel_wann( $z );
	// Das Längste, das noch passt.
	$mit = function ( $anfang, $enden ) {
		$beste = '';
		foreach ( $enden as $ende ) {
			$n     = mb_strlen( $anfang . $ende );
			$beste = $n <= 155 && $n > mb_strlen( $beste ) ? $anfang . $ende : $beste;
		}
		return $beste;
	};
	if ( $z['lauf'] && ! in_array( '', array_column( $z['lauf'], 3 ), true ) ) {
		$folge = array_map( fn( $t ) => $t[5] . ' ' . dct_zettel_schuetze( $z, $t ) . ' (' . dct_zettel_minute( $t, $z['dauer'] ) . ( $t[4] ? ', ' . $t[4] : '' ) . ')', $z['lauf'] );
		// Ohne Zwischenstände trennt ein Strichpunkt die Teams, wie in der Paarung steht das Heimteam vorn.
		$team  = function ( $gladbach, $minuten ) use ( $z ) {
			list( $tore, $eigen ) = dct_zettel_schuetzen( $z, $gladbach, $minuten );
			return implode( ', ', array_merge( $tore, array_map( fn( $x ) => "Eigentor $x", $eigen ) ) );
		};
		$namen = fn( $minuten ) => implode( '; ', array_filter( array( $team( $z['heim'], $minuten ), $team( ! $z['heim'], $minuten ) ) ) );
		$dazu  = $z['pokal'] ? array( ' Dazu: wer wann vorn lag und wie es weiterging.', ' Dazu: wer wann vorn lag.', ' Mit Spielverlauf.', '' ) : array( ' Dazu: wer wann vorn lag und die Tabelle danach.', ' Dazu: Verlauf und Tabelle.', ' Mit Tabelle.', '' );
		foreach ( array( implode( ', ', $folge ), $namen( true ), $namen( false ) ) as $tore ) {
			$text = $mit( "$spiel. Tore: $tore.", $dazu );
			if ( '' !== $text ) {
				return $text;
			}
		}
	}
	$titel = str_replace( "\u{a0}", ' ', dct_zettel_titel( $z ) ) . '. ';
	$dazu  = dct_ist_sonderspiel( $z ) ? array() : ( $z['pokal'] ? array( ': das Ergebnis, der Weg durch den Wettbewerb und alle Duelle.', ': der Weg durch den Wettbewerb und alle Duelle.' ) : array( ': das Ergebnis, die Tabelle danach und alle Duelle mit diesem Gegner.', ': die Tabelle danach und alle Duelle mit diesem Gegner.', ': die Tabelle danach und alle Duelle.' ) );
	$dazu  = array_merge( $dazu, array( ': das Ergebnis und was es bedeutet.', ': das Ergebnis.' ) );
	$text  = $mit( $titel . $spiel, $dazu );
	return '' !== $text ? $text : ( $mit( $spiel, $dazu ) ?: "$spiel." );
}

/**
 * Das Spiel selbst für Suchmaschinen: Anstoß, Ort und beide Vereine. Nur für Spiele von OpenLigaDB mit festem Termin, im Archiv fehlen Uhrzeit und Stadion.
 *
 * @param array $z        Spiel als Spielzettel.
 * @param array $gladbach Der Verein, wie er im Graphen schon steht.
 */
function dct_zettel_ereignis( $z, $gladbach ) {
	if ( dct_zettel_alt( $z ) || ! empty( $z['offen'] ) ) {
		return null;
	}
	$gegner = array( '@type' => 'SportsTeam', 'name' => $z['gegner'], 'sport' => 'Fußball' );
	$stadt  = $z['heim'] ? 'Mönchengladbach' : ( dct_karte()['vereine'][ $z['gegner'] ] ?? $z['gegner'] );
	$adr    = array( '@type' => 'PostalAddress', 'addressLocality' => $stadt, 'addressCountry' => 'DE' );
	$url    = dct_zettel_url( $z, $z['jahr'] );
	$sender = dct_fernsehen( $z );
	return array(
		'@type'               => 'SportsEvent',
		'@id'                 => $url . '#spiel',
		'name'                => str_replace( 'Gladbach', 'Borussia Mönchengladbach', dct_zettel_paarung( $z ) ),
		'description'         => ( $z['pokal'] ? 'DFB-Pokal' : ( 2 === ( $z['liga'] ?? 1 ) ? '2. Bundesliga' : 'Bundesliga' ) ) . ' ' . dct_zeit_name( $z['jahr'] ) . ', ' . ( $z['pokal'] ? $z['runde'] : $z['nummer'] . '. Spieltag' ) . '.' . ( $z['tore'] ? ' Ergebnis: ' . dct_zettel_stand( $z ) . '.' : ( $sender ? " $sender." : '' ) ),
		'sport'               => 'Fußball',
		'startDate'           => wp_date( 'c', $z['zeit'] ),
		'endDate'             => wp_date( 'c', $z['zeit'] + 110 * MINUTE_IN_SECONDS ),
		'eventStatus'         => 'https://schema.org/EventScheduled',
		'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
		'location'            => array( '@type' => 'Place', 'name' => $z['heim'] ? 'Borussia-Park' : $stadt, 'address' => $adr ),
		'homeTeam'            => $z['heim'] ? $gladbach : $gegner,
		'awayTeam'            => $z['heim'] ? $gegner : $gladbach,
		'url'                 => $url,
	);
}

/**
 * Strukturierte Daten: Es geht um beide Vereine, und bei früheren Spielen führt der Pfad über die Spielzeit, nicht über die laufende Saison.
 */
add_filter( 'dcw_seo_graph', function ( $graph ) {
	$z = dct_zettel_gewaehlt();
	if ( ! $z ) {
		return $graph;
	}
	foreach ( $graph as $i => $teil ) {
		if ( 'WebPage' === ( $teil['@type'] ?? '' ) && ! empty( $teil['about']['@type'] ) ) {
			$graph[ $i ]['about'] = array( $teil['about'], array( '@type' => 'SportsTeam', 'name' => $z['gegner'], 'sport' => 'Fußball' ) );
			$spiel                = dct_zettel_ereignis( $z, $teil['about'] );
			if ( $spiel ) {
				$graph[]                   = $spiel;
				$graph[ $i ]['mainEntity'] = array( '@id' => $spiel['@id'] );
			}
		}
		$zeiten = dct_seite( 'spielzeiten' );
		$url    = dct_zettel_alt( $z ) ? dct_spielzeit_url( $z['jahr'] ) : '';
		if ( 'BreadcrumbList' === ( $teil['@type'] ?? '' ) && $url && $zeiten && 3 === count( $teil['itemListElement'] ) ) {
			$pfad = array( $teil['itemListElement'][0], array( 'name' => 'Spielzeiten', 'item' => get_permalink( $zeiten ) ), array( 'name' => dct_zeit_name( $z['jahr'] ), 'item' => $url ), $teil['itemListElement'][2] );
			foreach ( $pfad as $n => $stufe ) {
				$pfad[ $n ] = array( '@type' => 'ListItem', 'position' => $n + 1 ) + $stufe;
			}
			$graph[ $i ]['itemListElement'] = $pfad;
		}
	}
	return $graph;
} );
