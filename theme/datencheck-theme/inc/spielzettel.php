<?php
/**
 * Der Spielzettel: zu jedem Gladbach-Spiel eine eigene Seite, die nach dem Abpfiff von selbst entsteht.
 *
 * Adresse: /saison/2026-27/schalke-gladbach/, im Pokal mit „pokal-“ davor, in Europa mit „europa-“. Torfolge, Platz und Abstiegsgefahr
 * werden je Saison in einer eigenen Option festgehalten. So bleiben die Seiten stehen, wenn eine neue Saison anfängt.
 * Die Spiele vor dem Start des Blogs, zurück bis 1965, stehen in inc/spielzettel-archiv.php.
 */
defined( 'ABSPATH' ) || exit;

/* ---------- Was OpenLigaDB zu einem Spiel weiß ---------- */

// Ab dieser Spielzeit stehen in daten/zettel.json alle Ligaspiele mit Torfolge. Auswertungen über die Minuten zählen erst von hier an, davor fehlen Spiele.
const DCT_ZETTEL_AB = 2009;
// Was in der Quelle fehlt oder falsch ist und im Spielbericht steht: Nummer des Spiels, Stand nach dem Tor, Art oder Minute.
const DCT_NACHGETRAGEN = array(
	83199 => array( '2:1' => 67 ), // El Mala in Köln, laut bundesliga.com.
	83257 => array( '1:1' => 'Elfmeter' ), // Schick in Leverkusen, Handelfmeter, laut kicker.
);

/**
 * Pausenstand, Dauer und Torfolge eines beendeten Spiels. Passt die Torliste nicht zum Endstand, ist „lauf“ null.
 * Ein Tor: Minute, erste Hälfte, Heimtor, Name, Art, Stand danach.
 */
function dct_zettel_lauf( $m ) {
	$pause   = null;
	$staende = array();
	foreach ( $m['matchResults'] ?? array() as $r ) {
		if ( ! isset( $r['resultTypeID'], $r['pointsTeam1'], $r['pointsTeam2'] ) ) {
			continue;
		}
		$wert = array( (int) $r['pointsTeam1'], (int) $r['pointsTeam2'] );
		if ( 1 === (int) $r['resultTypeID'] ) {
			$pause = $wert;
			continue;
		}
		$staende[] = $wert;
	}
	$dauer = dct_endstand( $m )['dauer'] ?? 90;
	// Manche Listen beginnen mit einer leeren Zeile „0:0“.
	$tore = array_filter( $m['goals'] ?? array(), fn( $t ) => is_array( $t ) && isset( $t['scoreTeam1'], $t['scoreTeam2'] ) && $t['scoreTeam1'] + $t['scoreTeam2'] > 0 );
	usort( $tore, fn( $a, $b ) => $a['scoreTeam1'] + $a['scoreTeam2'] <=> $b['scoreTeam1'] + $b['scoreTeam2'] );
	$nach   = DCT_NACHGETRAGEN[ (int) ( $m['matchID'] ?? 0 ) ] ?? array();
	$lauf   = array();
	$vorher = array( 0, 0 );
	$letzte = 0;
	foreach ( $tore as $i => $t ) {
		$jetzt  = array( (int) $t['scoreTeam1'], (int) $t['scoreTeam2'] );
		$eigen  = $nach[ $jetzt[0] . ':' . $jetzt[1] ] ?? '';
		$minute = is_int( $eigen ) ? $eigen : (int) ( $t['matchMinute'] ?? 0 );
		$erste  = $pause && $i < array_sum( $pause );
		// Eine Zeile ohne Minute oder ein übersprungenes Tor: Dann stimmt die ganze Liste nicht.
		if ( array_sum( $jetzt ) !== $i + 1 || $jetzt[0] < $vorher[0] || $jetzt[1] < $vorher[1] || $minute < 1 || ( $letzte > $minute && ! ( ! $erste && $minute > 45 ) ) || ( ! $erste && $minute < 46 ) ) {
			$lauf = null;
			break;
		}
		$lauf[] = array( $minute, $erste, $jetzt[0] > $vorher[0], trim( sanitize_text_field( (string) ( $t['goalGetterName'] ?? '' ) ) ), ! empty( $t['isOwnGoal'] ) ? 'Eigentor' : ( ! empty( $t['isPenalty'] ) ? 'Elfmeter' : ( is_int( $eigen ) ? '' : $eigen ) ), $jetzt[0] . ':' . $jetzt[1] );
		$vorher = $jetzt;
		$letzte = $minute;
	}
	return array(
		'halb'  => $pause,
		'dauer' => $dauer,
		'lauf'  => null !== $lauf && $pause && in_array( $vorher, $staende, true ) ? $lauf : null,
	);
}

/**
 * Wie lange wer vorn lag: Abschnitte aus Stand (1 vorn, 0 gleich, -1 hinten), Anfang und Ende, von Gladbach aus gesehen.
 *
 * @param array $tore Minuten der Tore, die eigenen positiv, die anderen negativ. Nachspielzeit zählt zur 45. und zur letzten Minute.
 */
function dct_abschnitte( $tore, $dauer = 90 ) {
	$aus    = array();
	$ab     = 0;
	$stand  = 0;
	$merken = function ( $bis ) use ( &$aus, &$ab, &$stand ) {
		$bis = max( $ab, $bis );
		$n   = count( $aus );
		if ( $bis > $ab ) {
			if ( $n && ( $stand <=> 0 ) === $aus[ $n - 1 ][0] ) {
				$aus[ $n - 1 ][2] = $bis;
			} else {
				$aus[] = array( $stand <=> 0, $ab, $bis );
			}
		}
		$ab = $bis;
	};
	foreach ( $tore as $t ) {
		$merken( min( $dauer, abs( $t ) ) );
		$stand += $t <=> 0;
	}
	$merken( $dauer );
	return $aus;
}

/**
 * Minuten vorn, gleich und hinten.
 */
function dct_abschnitte_summe( $abschnitte ) {
	$z = array( 1 => 0, 0 => 0, -1 => 0 );
	foreach ( $abschnitte as $a ) {
		$z[ $a[0] ] += $a[2] - $a[1];
	}
	return $z;
}

/**
 * Tore eines Spielzettels als Minuten mit Vorzeichen, für dct_abschnitte().
 */
function dct_zettel_tore( $z ) {
	return array_map( fn( $t ) => ( $t[1] ? min( 45, $t[0] ) : $t[0] ) * ( $t[2] === $z['heim'] ? 1 : -1 ), $z['lauf'] ?? array() );
}

/**
 * „80.“, „45.+2“, „90.+6“
 */
function dct_zettel_minute( $t, $dauer = 90 ) {
	$ende = $t[1] ? 45 : $dauer;
	return $t[0] > $ende ? $ende . '.+' . ( $t[0] - $ende ) : $t[0] . '.';
}

/**
 * Die Überschrift, aus der Torfolge abgeleitet. Alles aus Gladbacher Sicht.
 */
function dct_zettel_titel( $z ) {
	$hand = dct_zettel_wort( $z )[0] ?: ( $z['titel'] ?? '' );
	// „Van Lent trifft dreimal“, auch wenn sich der Name sonst klein schreibt.
	return preg_replace( '/(\d\.?) (Minuten?)/', "$1\u{a0}$2", '' !== $hand ? $hand : dct_satzanfang( dct_zettel_satz( $z ) ) );
}

/**
 * Von Hand geschrieben: Titel und Sätze zu einem Spiel, aus dem Feld fd_spiele der Seite „Saison“.
 * Eine Zeile je Spiel, „2026-27/leverkusen-gladbach | Titel | Sätze“, mit „vor “ davor gilt sie bis zum Anpfiff.
 */
function dct_zettel_wort( $z ) {
	static $alle = null;
	if ( null === $alle ) {
		$alle = array();
		foreach ( preg_split( '/\R/u', dct_feld( dct_seite( 'saison' ), 'spiele' ), -1, PREG_SPLIT_NO_EMPTY ) as $zeile ) {
			$t             = array_pad( array_map( 'trim', explode( '|', $zeile, 3 ) ), 3, '' );
			$alle[ $t[0] ] = array( $t[1], $t[2] );
		}
	}
	if ( ! $alle || ! isset( $z['gegner'], $z['zeit'] ) ) {
		return array( '', '' );
	}
	$jahr = $z['jahr'] ?? (int) wp_date( 'Y', $z['zeit'] ) - ( (int) wp_date( 'n', $z['zeit'] ) < 7 ? 1 : 0 );
	return $alle[ ( $z['tore'] ? '' : 'vor ' ) . $jahr . '-' . sprintf( '%02d', ( $jahr + 1 ) % 100 ) . '/' . dct_zettel_kurz( $z ) ] ?? array( '', '' );
}

function dct_zettel_satz( $z ) {
	list( $wir, $die ) = $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] );
	$sieg              = empty( $z['elfer'] ) ? $wir <=> $die : $z['elfer'][0] <=> $z['elfer'][1];
	// Im Pokal gibt es keine Punkte. Weiter oder raus ist Gladbach erst nach dem letzten Spiel einer Runde.
	$lage   = dct_zettel_lage( $z );
	$punkt  = $z['pokal'] ? "am Ende $wir:$die" : 'am Ende ein Punkt';
	$weiter = $lage ? ( $lage['letztes'] ? ( $lage['schritt']['weiter'] ? 1 : -1 ) : 0 ) : $sieg;
	if ( 'n. E.' === $z['zusatz'] ) {
		return $lage && 'Finale' === $z['runde'] ? ( $sieg > 0 ? 'Pokalsieger nach Elfmeterschießen' : 'Das Finale im Elfmeterschießen verloren' ) : ( $sieg > 0 ? 'Weiter nach Elfmeterschießen' : 'Raus nach Elfmeterschießen' );
	}
	if ( ! empty( $z['hinweis'] ) ) {
		return 'nicht gewertet' === $z['hinweis'] ? "Ein $wir:$die, das nicht zählte" : "Mit $wir:$die " . $z['hinweis'];
	}
	if ( $lage && $weiter > 0 && 'Finale' === $z['runde'] && '' === $z['zusatz'] ) {
		return "$wir:$die, Gladbach holt den " . dct_pokal_name( dct_zettel_wett( $z ) );
	}
	if ( null === $z['lauf'] ) {
		return $sieg > 0 ? "Gladbach gewinnt $wir:$die" : ( $sieg ? "Gladbach verliert $wir:$die" : "$wir:$die" . ( $z['pokal'] ? '' : ', ein Punkt' ) );
	}
	if ( ! $z['lauf'] ) {
		return "Kein Tor in {$z['dauer']} Minuten";
	}
	// Tiefster Rückstand, höchster Vorsprung, die Folge aus vorn und hinten und das Tor, seit dem die Seite nicht mehr wechselte.
	$stand   = array( 0, 0 );
	$tief    = array( 0, '' );
	$hoechst = array( 0, '' );
	$folge   = array();
	$wende   = null;
	$siegtor = null;
	$gleich  = false;
	$vorne   = 0;
	foreach ( $z['lauf'] as $i => $t ) {
		$alt = $stand[0] <=> $stand[1];
		++$stand[ $t[2] === $z['heim'] ? 0 : 1 ];
		$neu = $stand[0] <=> $stand[1];
		if ( $stand[0] - $stand[1] < $tief[0] ) {
			$tief = array( $stand[0] - $stand[1], $stand[0] . ':' . $stand[1] );
		}
		if ( $stand[0] - $stand[1] > $hoechst[0] ) {
			$hoechst = array( $stand[0] - $stand[1], $stand[0] . ':' . $stand[1] );
		}
		if ( $neu && end( $folge ) !== $neu ) {
			$folge[] = $neu;
		}
		$wende  = $neu !== $alt ? array( $i, $t ) : $wende;
		$vorne += $neu > 0 && $alt < 1 ? 1 : 0;
		// Das Siegtor ist das eine, das der Gegner nicht mehr aufholt: bei einem 3:2 das dritte.
		$siegtor = $t[2] === $z['heim'] && $stand[0] === $die + 1 ? $t : $siegtor;
		$gleich = $gleich || ( ! $neu && $i );
	}
	// Wer dreimal trifft, gehört in die Überschrift. Davor steht nur noch ein Ergebnis, das es lange nicht gab.
	$oft   = dct_zettel_oft( dct_zettel_je( $z, true ) );
	$gegen = $sieg < 0 && '' === $oft ? dct_zettel_oft( dct_zettel_je( $z, false ) ) : '';
	$zwei  = $sieg < 0 ? dct_zettel_oft( dct_zettel_je( $z, false ), 2 ) : '';
	$zwei .= str_contains( $zwei, ' trifft ' ) ? ' gegen Gladbach' : '';
	$hoch  = abs( $wir - $die ) > 3 ? dct_zettel_so_hoch( $z, '' === $oft . $gegen ? 3 : 6 ) : '';
	if ( '' === $hoch && '' === $oft . $gegen && abs( $wir - $die ) > 3 ) {
		$dreht = $sieg > 0 && $tief[0] < 0 ? "Gladbach dreht ein $tief[1]" : '';
		$hoch  = dct_zettel_schnell( $z ) ?: ( $tief[0] < -1 ? $dreht : '' ) ?: ( $sieg > 0 ? dct_zettel_allein( $z ) : $zwei ) ?: $dreht ?: dct_zettel_pause( $z );
	}
	if ( '' !== $hoch ) {
		return $hoch;
	}
	$z_minuten = dct_abschnitte_summe( dct_abschnitte( dct_zettel_tore( $z ), $z['dauer'] ) );
	$minute    = $wende[1][0];
	$wann      = $wende[1][1] ? min( 45, $minute ) . '. Minute' : ( $minute > $z['dauer'] ? 'Nachspielzeit' : $minute . '. Minute' );
	$spaet     = ! $wende[1][1] && $minute >= $z['dauer'] - 5;
	$lang      = fn( $n, $gross = false ) => 1 === $n ? ( $gross ? 'Eine Minute' : 'eine Minute' ) : dct_zahlwort( $n, $gross ) . ' Minuten';
	$vorn      = $lang( $z_minuten[1], true );
	$hinten    = $lang( $z_minuten[-1], true );

	if ( $z['pokal'] && 'n. V.' === $z['zusatz'] && ! $spaet && $weiter ) {
		return $lage && 'Finale' === $z['runde'] ? ( $weiter > 0 ? 'Der Titel in der Verlängerung' : 'Das Finale in der Verlängerung verloren' ) : ( $weiter > 0 ? 'Weiter in der Verlängerung' : 'Raus in der Verlängerung' );
	}
	if ( $sieg > 0 ) {
		$knapp = ! $siegtor[1] && $siegtor[0] >= $z['dauer'] - 5;
		$dann  = $siegtor[0] > $z['dauer'] ? 'Nachspielzeit' : ( $siegtor[1] ? min( 45, $siegtor[0] ) : $siegtor[0] ) . '. Minute';
		if ( $tief[0] < 0 ) {
			return $knapp ? "Aus $tief[1] wird\u{a0}$wir:$die, Siegtor in der $dann" : ( '' !== $oft ? "$oft, " : '' ) . "Gladbach dreht ein $tief[1]";
		}
		$wer = $oft ?: ( $gleich ? '' : dct_zettel_allein( $z, ! $lage || $weiter > 0 ) );
		if ( ! $knapp && '' !== $wer ) {
			return $wer;
		}
		return $knapp ? "Siegtor in der $dann" : ( ! $gleich ? "Ab der $wann vorn" : ( $siegtor === $wende[1] ? "Das Siegtor fällt in der $dann" : "Ab der $wann endgültig vorn" ) );
	}
	if ( '' !== $oft ) {
		return $oft . ( $sieg ? ', Gladbach verliert trotzdem' : ( $tief[0] < -1 ? ", aus $tief[1] wird $wir:$die" : ", am Ende $wir:$die" ) );
	}
	if ( $hoechst[0] > 1 ) {
		return "Aus $hoechst[1] wird $wir:$die";
	}
	if ( ! $sieg ) {
		if ( $tief[0] < -1 ) {
			return "Aus $tief[1] wird $wir:$die";
		}
		if ( $spaet ) {
			return $wende[1][2] === $z['heim'] ? "Ausgleich in der $wann" : "Gladbach kassiert in der $wann den Ausgleich";
		}
		if ( array( 1 ) === $folge ) {
			return $z_minuten[1] ? "$vorn vorn, $punkt" : "Der Vorsprung hielt nicht";
		}
		if ( array( -1 ) === $folge ) {
			return $z_minuten[-1] ? "$hinten hinten, $punkt" : 'Gladbach gleicht sofort aus';
		}
		return array( 1, -1 ) === $folge ? "Erst vorn, dann hinten, am Ende $wir:$die" : ( array( -1, 1 ) === $folge ? "Erst hinten, dann vorn, am Ende $wir:$die" : "Hin und her, am Ende $wir:$die" );
	}
	if ( $z_minuten[1] >= 30 ) {
		return "$vorn geführt, trotzdem verloren";
	}
	if ( $spaet ) {
		return "Verloren in der $wann";
	}
	if ( '' !== $gegen ) {
		return "$gegen gegen Gladbach";
	}
	if ( $z_minuten[1] ) {
		return $vorne > 1 ? dct_mal( $vorne, true ) . ' geführt, trotzdem verloren' : 'Der Vorsprung hielt ' . $lang( $z_minuten[1] );
	}
	if ( ! $gleich ) {
		return 1 === $die ? "Das einzige Tor fällt in der $wann" : ( '' !== $zwei ? $zwei : "Ab der $wann hinten" );
	}
	// Das Tor vor der letzten Wende war der Ausgleich.
	$davor = $z['lauf'][ $wende[0] - 1 ];
	$hielt = $minute - ( $davor[1] && ! $wende[1][1] ? min( 45, $davor[0] ) : $davor[0] );
	return $hielt > 0 ? 'Der Ausgleich hielt ' . $lang( $hielt ) : 'Der Ausgleich reichte nicht';
}

/**
 * Tore je Schütze für Gladbach oder den Gegner, Eigentore unter dem leeren Namen. Leer, wenn ein Name fehlt.
 */
function dct_zettel_je( $z, $gladbach ) {
	$je = array();
	foreach ( $z['lauf'] as $t ) {
		if ( ( $t[2] === $z['heim'] ) === $gladbach ) {
			if ( '' === $t[3] && 'Eigentor' !== $t[4] ) {
				return array();
			}
			$name        = 'Eigentor' === $t[4] ? '' : dct_zettel_schuetze( $z, $t );
			$je[ $name ] = ( $je[ $name ] ?? 0 ) + 1;
		}
	}
	return $je;
}

/** „Heynckes trifft fünfmal“, ab drei Toren. Mit $mal „Mill und Hannes treffen doppelt“, „Drei Mann treffen dreimal“. */
function dct_zettel_oft( $je, $mal = 0 ) {
	unset( $je[''] );
	$n   = $mal ?: ( $je ? max( $je ) : 0 );
	$wer = $n > 2 || $mal ? array_keys( $je, $n, true ) : array();
	return $wer ? ( isset( $wer[2] ) ? dct_zahlwort( count( $wer ), true ) . ' Mann treffen' : implode( ' und ', $wer ) . ( isset( $wer[1] ) ? ' treffen' : ' trifft' ) ) . ' ' . ( 2 === $n ? 'doppelt' : dct_mal( $n ) ) : '';
}

/**
 * Wer den Sieg herausschoss: „Ein Tor von Nielsen reicht“, „Beide Tore von Laumen“, „Heynckes und Rupp treffen doppelt“.
 * Leer, wenn niemand zweimal traf. Ein 1:0 im Europapokal reicht nur, wenn Gladbach damit weiter ist.
 */
function dct_zettel_allein( $z, $reicht = true ) {
	list( $wir, $die ) = $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] );
	$je                = dct_zettel_je( $z, true );
	if ( 1 === $wir && $je ) {
		$art = current( array_filter( $z['lauf'], fn( $t ) => $t[2] === $z['heim'] ) )[4];
		if ( ! $reicht ) {
			return 'Das einzige Tor ' . ( isset( $je[''] ) ? 'ist ein Eigentor' : 'schießt ' . key( $je ) );
		}
		return isset( $je[''] ) ? 'Ein Eigentor reicht' : ( 'Elfmeter' === $art ? 'Ein Elfmeter' : 'Ein Tor' ) . ' von ' . key( $je ) . ' reicht';
	}
	$doppelt = dct_zettel_oft( $je, 2 );
	return 2 === $wir && ! $die && '' !== $doppelt ? 'Beide Tore von ' . key( $je ) : $doppelt;
}

/**
 * Was von einem hohen Ergebnis ohne Doppelpack bleibt: „Nach 59 Minuten 4:0“, wenn der Verlierer erst dann traf,
 * sonst „Zur Pause schon 0:3“, „Zur Pause erst 1:0“ oder „Zur Pause noch 0:0“.
 */
function dct_zettel_pause( $z ) {
	$seite = $z['tore'][0] > $z['tore'][1];
	foreach ( $z['lauf'] as $i => $t ) {
		if ( $t[2] !== $seite ) {
			$davor = $i > 2 ? $z['lauf'][ $i - 1 ] : null;
			if ( $davor ) {
				return 'Nach ' . ( $davor[1] ? min( 45, $davor[0] ) : $davor[0] ) . ' Minuten ' . ( $seite === $z['heim'] ? "$i:0" : "0:$i" );
			}
			break;
		}
	}
	$wir  = count( array_filter( $z['lauf'], fn( $t ) => $t[1] && $t[2] === $z['heim'] ) );
	$die  = count( array_filter( $z['lauf'], fn( $t ) => $t[1] && $t[2] !== $z['heim'] ) );
	$vorn = $seite === $z['heim'] ? $wir - $die : $die - $wir;
	$wort = $vorn > 1 ? 'schon' : ( $vorn < 1 ? 'noch' : ( $seite === $z['heim'] ? 'erst' : 'nur' ) );
	return "Zur Pause $wort $wir:$die";
}

/** Ein hohes Ergebnis ohne Dreierpack: „Vier Tore in elf Minuten“ oder „Fünf Tore, fünf Torschützen“. */
function dct_zettel_schnell( $z ) {
	list( $wir, $die ) = $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] );
	$wort              = $wir > $die ? 'Tore' : 'Gegentore';
	$wann              = array_values( array_filter( $z['lauf'], fn( $t ) => ( $t[2] === $z['heim'] ) === $wir > $die ) );
	for ( $n = count( $wann ); $n > 2; --$n ) {
		for ( $i = 0; $i + $n <= count( $wann ); ++$i ) {
			$dauer = $wann[ $i + $n - 1 ][0] - $wann[ $i ][0];
			// Die Pause dazwischen zählt keine Uhr mit.
			if ( $dauer > 1 && $dauer <= 4 * ( $n - 1 ) && $wann[ $i ][1] === $wann[ $i + $n - 1 ][1] ) {
				return dct_zahlwort( $n, true ) . " $wort in " . dct_zahlwort( $dauer ) . ' Minuten';
			}
		}
	}
	$je = dct_zettel_je( $z, true );
	return $wir > $die && ! isset( $je[''] ) && count( $je ) === $wir ? dct_zahlwort( $wir, true ) . ' Tore, ' . dct_zahlwort( $wir ) . ' Torschützen' : '';
}

/**
 * „So hoch gewann Gladbach zuletzt 2023“, wenn ein Ligaspiel mit vier Toren Unterschied oder mehr endet und das letzte
 * ebenso deutliche länger als $jahre Jahre her ist, egal ob in der Liga, im Pokal oder in Europa.
 */
function dct_zettel_so_hoch( $z, $jahre ) {
	if ( $z['pokal'] ) {
		return '';
	}
	list( $wir, $die ) = $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] );
	$richtung          = $wir <=> $die;
	$letztes           = null;
	foreach ( array_merge( dct_alle_spiele(), dct_pokal() ) as $s ) {
		if ( $s['datum'] < $z['zeit'] - DAY_IN_SECONDS && $s['datum'] > ( $letztes['datum'] ?? PHP_INT_MIN ) && ( $s['zaehlt'] ?? true ) && ( $s['tore'] - $s['gegen'] ) * $richtung >= abs( $wir - $die ) ) {
			$letztes = $s;
		}
	}
	return $letztes && $letztes['datum'] < $z['zeit'] - $jahre * YEAR_IN_SECONDS ? "$wir:$die, so hoch " . ( $richtung > 0 ? 'gewann' : 'verlor' ) . ' Gladbach zuletzt ' . wp_date( 'Y', $letztes['datum'] ) : '';
}

/* ---------- Festhalten ---------- */

/** „schalke-gladbach“, im Pokal „pokal-gladbach-darmstadt“, in Europa „europa-gladbach-inter-mailand“. */
function dct_zettel_kurz( $s ) {
	$gegner = dct_duell_kurz( $s['gegner'] );
	$vor    = $s['pokal'] ? array( 'DFB-Pokal' => 'pokal-', 'Relegation' => 'relegation-', 'Ligapokal' => 'ligapokal-', 'Weltpokal' => 'weltpokal-', 'Supercup' => 'supercup-' )[ $s['wett'] ?? 'DFB-Pokal' ] ?? 'europa-' : '';
	return $vor . ( $s['heim'] ? 'gladbach-' . $gegner : $gegner . '-gladbach' ) . ( $s['nochmal'] ?? '' );
}

/**
 * Platz und Punkte vor und nach dem Spieltag, dazu die Abstiegsgefahr. Null, solange der Spieltag noch läuft.
 */
function dct_zettel_tabelle( $s, $l, $p ) {
	$tag = dct_spieltage( $l )[ $s['nummer'] ] ?? null;
	if ( ! $tag ) {
		return null;
	}
	// Bei einem verlegten Spiel zählt nur dieses Spiel, sonst der ganze Spieltag.
	$allein = dct_spieltag_verlegt( $s, $tag );
	$von    = $allein ? $s['zeit'] : $tag['von'];
	$bis    = $allein ? $s['zeit'] : $tag['bis'];
	// Ein Spiel, das zweieinhalb Tage nach dem Anstoß noch kein Ergebnis hat, ist ausgefallen. Darauf wartet die Seite nicht.
	if ( array_filter( $l['rest'] ?? array(), fn( $r ) => $r['zeit'] >= $von && $r['zeit'] <= $bis && $r['zeit'] > time() - 2.5 * DAY_IN_SECONDS ) || ! array_filter( $l['spiele'], fn( $r ) => $r['tag'] === $s['nummer'] && ( DCT_VEREIN === $r['heim'] || DCT_VEREIN === $r['gast'] ) ) ) {
		return null;
	}
	$stand = function ( $spiele ) use ( $l ) {
		$t = dct_liga_tabelle( array( 'spiele' => $spiele ) + $l );
		$i = array_search( DCT_VEREIN, array_column( $t, 'id' ), true );
		// Punkt- und torgleiche Vereine teilen sich den Platz, das kommt fast nur am ersten Spieltag vor.
		$wert = fn( $z ) => array( $z['punkte'], $z['tore'] - $z['gegen'], $z['tore'] );
		return array( 1 + count( array_filter( $t, fn( $z ) => $wert( $z ) > $wert( $t[ $i ] ) ) ), $t[ $i ]['punkte'] );
	};
	$vorher = array_values( array_filter( $l['spiele'], fn( $r ) => $r['zeit'] < $von ) );
	$ab     = fn( $nr ) => ! $allein && isset( $p['verlauf'][ $nr ] ) ? $p['verlauf'][ $nr ][0] : null;
	return array(
		'vorher'  => $vorher ? $stand( $vorher ) : null,
		'nachher' => $stand( array_values( array_filter( $l['spiele'], fn( $r ) => $r['zeit'] <= $bis ) ) ),
		'ab'      => null !== $ab( $s['nummer'] ) ? array( $ab( $s['nummer'] - 1 ), $ab( $s['nummer'] ) ) : null,
	);
}

/**
 * Hält jedes beendete Spiel der Saison fest. Was schon einmal da war, geht nicht mehr verloren.
 */
function dct_zettel_sichern() {
	$d = dct_saison();
	if ( ! $d ) {
		return;
	}
	$name = 'dct_zettel_' . (int) $d['jahr'];
	$alt  = get_option( $name );
	$alt  = is_array( $alt ) ? $alt : array();
	$neu  = $alt;
	$l    = dct_liga();
	$p    = dct_prognose();
	foreach ( $d['spiele'] as $s ) {
		if ( ! $s['tore'] || ! array_key_exists( 'lauf', $s ) ) {
			continue;
		}
		$kurz = dct_zettel_kurz( $s );
		// Heißt der Gegner in der Quelle plötzlich anders, ist es trotzdem dasselbe Spiel.
		foreach ( $s['id'] ? $neu : array() as $k => $n ) {
			if ( $k !== $kurz && ( $n['id'] ?? 0 ) === $s['id'] ) {
				$alt[ $kurz ] = $alt[ $kurz ] ?? $n;
				unset( $neu[ $k ] );
			}
		}
		$z            = array_intersect_key( $s, array_flip( array( 'id', 'zeit', 'pokal', 'nummer', 'runde', 'heim', 'gegner', 'tore', 'zusatz', 'halb', 'dauer', 'lauf' ) ) );
		$gleich       = ( $alt[ $kurz ]['tore'] ?? null ) === $z['tore'];
		$z['lauf']    = $z['lauf'] ?? ( $gleich ? $alt[ $kurz ]['lauf'] : null );
		$z['tabelle'] = ( ! $s['pokal'] && $l ? dct_zettel_tabelle( $s, $l, $p ) : null ) ?? ( $gleich ? $alt[ $kurz ]['tabelle'] : null );
		// Die Abstiegsgefahr gilt für den Abend des Spieltags. Einmal gerechnet, bleibt sie stehen.
		if ( $z['tabelle'] && $gleich && ! empty( $alt[ $kurz ]['tabelle']['ab'] ) ) {
			$z['tabelle']['ab'] = $alt[ $kurz ]['tabelle']['ab'];
		}
		$neu[ $kurz ] = $z;
	}
	uasort( $neu, fn( $a, $b ) => $a['zeit'] <=> $b['zeit'] );
	if ( $neu !== get_option( $name ) ) {
		update_option( $name, $neu, false );
	}
}
add_action( 'dct_saison_abruf', 'dct_zettel_sichern', 45, 0 );

/**
 * Alle Spielzettel einer Saison, das erste Spiel zuerst. Was die Seite nicht selbst festgehalten hat, steht in daten/zettel.json.
 */
function dct_zettel( $jahr ) {
	$z = dct_zettel_eigene( $jahr );
	if ( ! $z ) {
		return dct_zettel_frueher( (int) $jahr );
	}
	// OpenLigaDB kennt den Europapokal nicht. Ist die Spielzeit vorbei, kommt er aus daten/pokal.json dazu.
	$dazu = array_diff_key( dct_zettel_frueher( (int) $jahr ), $z );
	$dazu = array_filter( $dazu, fn( $s ) => $s['pokal'] && 'DFB-Pokal' !== dct_zettel_wett( $s ) );
	if ( $dazu ) {
		$z += $dazu;
		uasort( $z, fn( $a, $b ) => $a['zeit'] <=> $b['zeit'] );
	}
	return $z;
}

/** Gibt es zu diesem Kurznamen einen Spielzettel? Liest bei alten Spielzeiten keine Torfolgen. */
function dct_zettel_gibt( $jahr, $kurz ) {
	return isset( dct_zettel_eigene( $jahr )[ $kurz ] ) || isset( dct_zettel_frueher( (int) $jahr, false )[ $kurz ] );
}

/**
 * Die Ligaspiele einer abgeschlossenen Saison ab 2009/10. Gebaut und mit dem Spielarchiv verglichen von werkzeuge/spielzettel.php.
 */
function dct_zettel_liga_datei( $jahr ) {
	static $daten = null;
	$daten      ??= (array) wp_json_file_decode( get_template_directory() . '/daten/zettel.json', array( 'associative' => true ) );
	$aus          = array();
	foreach ( $daten[ $jahr ] ?? array() as list( $zeit, $tag, $heim, $gegner, $h, $g, $halb, $tore, $vorher, $nachher ) ) {
		$aus[] = array(
			'id'      => 0,
			'zeit'    => $zeit,
			'pokal'   => false,
			'nummer'  => $tag,
			'runde'   => $tag . '. Spieltag',
			'heim'    => (bool) $heim,
			'gegner'  => $gegner,
			'tore'    => array( $h, $g ),
			'zusatz'  => '',
			'halb'    => $halb,
			'dauer'   => 90,
			'lauf'    => dct_zettel_lauf_lesen( $tore ),
			'tabelle' => array( 'vorher' => $vorher, 'nachher' => $nachher, 'ab' => null ),
		);
	}
	return $aus;
}

/**
 * Das Ligaspiel von einem Tag, mit $pokal das Pokalspiel, null, wenn es keines gab.
 */
function dct_zettel_vom( $datum, $pokal = false ) {
	static $tage = array();
	$tag  = dct_tag( $datum );
	$jahr = dct_spielzeit_von( $tag );
	if ( ! isset( $tage[ $jahr ] ) ) {
		$tage[ $jahr ] = array();
		// Für eine Adresse reicht die Zeile aus dem Archiv, die Torfolgen bleiben zu.
		foreach ( dct_zettel_eigene( $jahr ) ?: dct_zettel_frueher( $jahr, false ) as $z ) {
			$tage[ $jahr ][ (int) $z['pokal'] . dct_tag( $z['zeit'] ) ] = $z;
		}
	}
	$tag = (int) $pokal . $tag;
	return $tage[ $jahr ][ $tag ] ?? null;
}

/** Die Adresse seines Spielzettels, leer ohne Spiel an diesem Tag. */
function dct_zettel_am( $datum, $pokal = false ) {
	$z = dct_zettel_vom( $datum, $pokal );
	return $z ? dct_zettel_url( $z, dct_spielzeit_von( dct_tag( $datum ) ) ) : '';
}

/**
 * Verlinkt jedes Spiel, das in einem Text mit seinem Tag steht, mit seinem Spielzettel: „5:0 gegen Tasmania Berlin, 21. August 1965“,
 * „1:1 am 11. März 1978“. Ein Tag ohne Spiel bleibt Text. $gilt( Spiel, Spielzeit ) sagt, ob es gemeint ist. $html ist schon escaped.
 */
function dct_spiele_im_text( $html, $gilt ) {
	$monate = array( 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' );
	return preg_replace_callback(
		'/(?:\d+:\d+[\s\x{a0}]am[\s\x{a0}]|(?:\d+:\d+[\s\x{a0}])?\b(?:gegen|beim?|auf|zu[\s\x{a0}]Hause|auswärts)\b(?:[\s\x{a0}](?:den|die|der|von|[\d\p{Lu}][^\s,;:!?]*)){0,5}(?:,|[\s\x{a0}]am)[\s\x{a0}])?(\d{1,2})\.[\s\x{a0}](' . implode( '|', $monate ) . ')[\s\x{a0}](\d{4})/u',
		function ( $m ) use ( $monate, $gilt ) {
			$zeit = gmmktime( 12, 0, 0, array_search( $m[2], $monate, true ) + 1, (int) $m[1], (int) $m[3] );
			$jahr = dct_spielzeit_von( dct_tag( $zeit ) );
			$z    = dct_zettel_vom( $zeit );
			$z    = $z ? $z : dct_zettel_vom( $zeit, true );
			return $z && $gilt( $z, $jahr, $m[0] ) ? '<a class="im-satz" href="' . esc_url( dct_zettel_url( $z, $jahr ) ) . '">' . $m[0] . '</a>' : $m[0];
		},
		$html
	) ?? $html;
}

/** Ein Satz mit Links auf seine Spiele, escaped. $jahre: Nur Spiele aus diesen Spielzeiten zählen. */
function dct_mit_spielen( $text, $jahre = null ) {
	return dct_spiele_im_text( esc_html( $text ), fn( $z, $jahr ) => null === $jahre || in_array( $jahr, $jahre, true ) );
}

/** Dasselbe für einen Absatz HTML. Verlinkt wird nur, wenn er auch den Gegner oder das Ergebnis nennt und der Satz nicht von einem anderen Spiel handelt. Was schon in einem Link steht, bleibt. */
function dct_spiele_im_absatz( $html ) {
	if ( ! preg_match( '/\d{1,2}\.[\s\x{a0}]\p{Lu}\p{Ll}+[\s\x{a0}]\d{4}/u', $html ) ) {
		return $html;
	}
	$text    = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );
	$saetze  = preg_split( '/(?<=[^\d\s][.!?])\s+(?=\p{Lu})/u', $text );
	$gilt    = function ( $z, $jahr, $tag ) use ( $text, $saetze ) {
		foreach ( $saetze as $satz ) {
			if ( str_contains( $satz, html_entity_decode( $tag, ENT_QUOTES, 'UTF-8' ) ) && ! preg_match( '/Gladbach|Borussia/', str_replace( 'Borussia Dortmund', '', $satz ) ) && ! str_contains( $satz, $z['gegner'] ) && array_filter( array_keys( dct_duell_vereine() ), fn( $v ) => str_contains( $satz, (string) $v ) ) ) {
				return false;
			}
		}
		return str_contains( $text, $z['gegner'] ) || preg_match( '/(?<!\d)(?:' . $z['tore'][0] . ':' . $z['tore'][1] . '|' . $z['tore'][1] . ':' . $z['tore'][0] . ')(?!\d)/', $text );
	};
	$im_link = 0;
	$neu     = '';
	foreach ( preg_split( '/(<[^>]+>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE ) as $stueck ) {
		if ( str_starts_with( $stueck, '<' ) ) {
			$im_link += str_starts_with( $stueck, '<a ' ) ? 1 : ( '</a>' === $stueck ? -1 : 0 );
			$neu     .= $stueck;
		} else {
			$neu .= $im_link ? $stueck : dct_spiele_im_text( $stueck, $gilt );
		}
	}
	return $neu;
}

/**
 * Alle Spiele zum Blättern, die gespielten und die nächsten.
 */
function dct_zettel_kette( $jahr ) {
	$alle = dct_zettel( $jahr ) + ( (int) ( dct_saison()['jahr'] ?? 0 ) === (int) $jahr ? dct_zettel_kommende() : array() );
	uasort( $alle, fn( $a, $b ) => $a['zeit'] <=> $b['zeit'] );
	return $alle;
}

/**
 * Leiste zum Blättern: das Spiel davor, alle Spiele, das Spiel danach.
 */
function dct_zettel_blaettern( $z, $unten = false ) {
	$alle = dct_zettel_kette( $z['jahr'] );
	$k    = array_keys( $alle );
	$i    = array_search( $z['kurz'], $k, true );
	$html = '';
	// Bei früheren Spielzeiten führt die Mitte zur ganzen Spielzeit.
	$zeit  = dct_zettel_alt( $z ) ? dct_spielzeit_url( $z['jahr'] ) : '';
	$mitte = $zeit ? '<a href="' . esc_url( $zeit ) . '">' . esc_html( dct_zeit_name( $z['jahr'] ) ) . '</a>' : '<a href="' . esc_url( get_permalink( dct_seite( 'saison' ) ) ) . '">Alle Spiele</a>';
	foreach ( array( -1, 1 ) as $d ) {
		$s     = $alle[ $k[ $i + $d ] ?? '' ] ?? null;
		$html .= $s ? dct_blatt_link( $d, dct_zettel_url( $s, $z['jahr'] ), $s['gegner'] ) : dct_blatt_link( $d );
		$html .= $d < 0 ? $mitte : '';
	}
	return '<nav class="blaettern" aria-label="' . ( $unten ? 'Spiele, unten' : 'Spiele' ) . '">' . $html . '</nav>';
}

/** Wohin es nach einem Spiel zuerst weitergeht, für dct_wege(). */
function dct_zettel_wege( $z ) {
	$tag = array( dct_tage_url( dct_tag( $z['zeit'] ) % 10000 ), 'Alle Spiele an einem ' . dct_tage_name( dct_tag( $z['zeit'] ) % 10000 ) );
	if ( ! dct_zettel_alt( $z ) ) {
		return array_filter( array( dct_spieltag_weg( $z ), ( $z['fest'] ?? true ) ? $tag : null ) );
	}
	$zeit = isset( dct_mannschaft_schnitte()[ $z['jahr'] ] ) ? dct_spielzeit_url( $z['jahr'] ) : '';
	return array( array( $zeit ? $zeit . '#z-mannschaft' : '', 'Gladbachs Kader ' . dct_zeit_name( $z['jahr'] ) ), ( $z['sicher'] ?? true ) ? $tag : array( '', '' ), array( dct_zufall_url(), 'Irgendein anderes Spiel seit 1965', 'nofollow' ) );
}

/* ---------- Adressen ---------- */

add_filter( 'query_vars', fn( $v ) => array_merge( $v, array( 'spielzettel' ) ) );
add_action( 'init', function () {
	add_rewrite_rule( '^saison/(\d{4}-\d{2}/[a-z0-9-]+)/?$', 'index.php?pagename=saison&spielzettel=$matches[1]', 'top' );
	add_rewrite_rule( '^saison/(\d{4}-\d{2})/?$', 'index.php?pagename=saison&spielzettel=$matches[1]', 'top' );
} );

/**
 * Zu „2026-27/schalke-gladbach“ der Zettel mit jahr und kurz, null, wenn es ihn nicht gibt. Vor dem Abpfiff ist „tore“ leer.
 */
function dct_zettel_finden( $wert ) {
	if ( ! is_string( $wert ) || ! preg_match( '/^(\d{4})-(\d{2})\/([a-z0-9-]+)$/', $wert, $m ) || ( (int) $m[1] + 1 ) % 100 !== (int) $m[2] ) {
		return null;
	}
	$z = dct_zettel( $m[1] )[ $m[3] ] ?? null;
	if ( ! $z && (int) $m[1] === (int) ( dct_saison()['jahr'] ?? 0 ) ) {
		$z = dct_zettel_kommende()[ $m[3] ] ?? null;
	}
	return $z ? $z + array( 'jahr' => (int) $m[1], 'kurz' => $m[3] ) : null;
}

/** Der aufgerufene Spielzettel, sonst null. */
function dct_zettel_gewaehlt() {
	return is_page( 'saison' ) && ! is_404() ? dct_zettel_finden( get_query_var( 'spielzettel' ) ) : null;
}

add_action( 'wp', function () {
	if ( is_page( 'saison' ) && ! in_array( get_query_var( 'spielzettel' ), array( '', 'zufall' ), true ) && ! dct_zettel_gewaehlt() ) {
		// Wer bei „/saison/1973-74/ein-spiel/“ das Spiel weglässt, will die Spielzeit sehen.
		$jahr = preg_match( '/^(\d{4})-(\d{2})$/', get_query_var( 'spielzettel' ), $m ) && ( (int) $m[1] + 1 ) % 100 === (int) $m[2] ? (int) $m[1] : 0;
		$ziel = $jahr && (int) ( dct_saison()['jahr'] ?? 0 ) === $jahr ? get_permalink() : dct_spielzeit_url( $jahr );
		if ( $ziel ) {
			add_action( 'template_redirect', function () use ( $ziel ) {
				wp_safe_redirect( $ziel, 302 );
				exit;
			}, 20 );
			return;
		}
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
} );

/**
 * Adresse zu einem Spiel aus dct_saison(), leer, solange es keinen Zettel gibt.
 */
function dct_zettel_url( $s, $jahr = null ) {
	return dct_zettel_adresse( dct_zettel_kurz( $s ), $jahr );
}

/** Dasselbe mit dem Kurznamen aus dct_zettel_kurz(). */
function dct_zettel_adresse( $kurz, $jahr = null ) {
	$seite = dct_seite( 'saison' );
	$jahr  = (int) ( $jahr ?? dct_saison()['jahr'] ?? 0 );
	if ( ! $seite || 'publish' !== get_post_status( $seite ) || ! ( dct_zettel_gibt( $jahr, $kurz ) || ( (int) ( dct_saison()['jahr'] ?? 0 ) === $jahr && isset( dct_zettel_kommende()[ $kurz ] ) ) ) ) {
		return '';
	}
	$wert = $jahr . '-' . sprintf( '%02d', ( $jahr + 1 ) % 100 ) . '/' . $kurz;
	return get_option( 'permalink_structure' ) ? home_url( user_trailingslashit( 'saison/' . $wert ) ) : add_query_arg( 'spielzettel', rawurlencode( $wert ), get_permalink( $seite ) );
}

/** Stammt der Spielzettel aus einer früheren Spielzeit? */
function dct_zettel_alt( $z ) {
	return isset( $z['jahr'] ) && $z['jahr'] < (int) ( dct_saison()['jahr'] ?? dct_saison_beginn() );
}

/* Ein zufälliges Spiel seit 1965: /saison/zufall/. */
add_action( 'init', fn() => add_rewrite_rule( '^saison/zufall/?$', 'index.php?pagename=saison&spielzettel=zufall', 'top' ) );
add_action( 'template_redirect', function () {
	if ( is_page( 'saison' ) && 'zufall' === get_query_var( 'spielzettel' ) ) {
		$jahre = array_column( dct_archiv()['zeiten'], 0 );
		$jahr  = $jahre ? $jahre[ array_rand( $jahre ) ] : 0;
		$alle  = $jahre ? dct_zettel_frueher( $jahr ) : array();
		// Am schönsten sind Spiele, bei denen man sieht, wer wann vorn lag.
		$mit   = array_filter( $alle, fn( $z ) => $z['lauf'] );
		$alle  = $mit ? $mit : $alle;
		$url   = $alle ? dct_zettel_url( $alle[ array_rand( $alle ) ], $jahr ) : '';
		nocache_headers();
		wp_safe_redirect( $url ? $url : get_permalink( dct_seite( 'saison' ) ), 302, 'Fohlendaten' );
		exit;
	}
} );
function dct_zufall_url() {
	$seite = dct_seite( 'saison' );
	if ( ! $seite || 'publish' !== get_post_status( $seite ) ) {
		return '';
	}
	return get_option( 'permalink_structure' ) ? home_url( user_trailingslashit( 'saison/zufall' ) ) : add_query_arg( 'spielzettel', 'zufall', get_permalink( $seite ) );
}

/* ---------- Suchmaschinen und geteilte Links ---------- */

// Von den Spielen vor dem Start des Blogs stehen nur die großen bei Suchmaschinen, siehe dct_zettel_im_index().
add_filter( 'wp_robots', function ( $r ) {
	$z = dct_zettel_gewaehlt();
	return $z && ! dct_zettel_im_index( $z ) ? array( 'noindex' => true, 'follow' => true ) + array_diff_key( $r, array( 'index' => 1, 'nofollow' => 1 ) ) : $r;
}, 20 );

function dct_zettel_paarung( $z, $wort = ' gegen ' ) {
	return $z['heim'] ? 'Gladbach' . $wort . $z['gegner'] : $z['gegner'] . $wort . 'Gladbach';
}
function dct_zettel_stand( $z ) {
	if ( ! empty( $z['elfer'] ) ) {
		return ( $z['heim'] ? $z['elfer'][0] . ':' . $z['elfer'][1] : $z['elfer'][1] . ':' . $z['elfer'][0] ) . ' i. E.';
	}
	return $z['tore'][0] . ':' . $z['tore'][1] . ( $z['zusatz'] ? ' ' . $z['zusatz'] : '' );
}
function dct_zettel_runde( $z ) {
	if ( $z['pokal'] ) {
		return dct_wett_runde( array( 'wett' => dct_zettel_wett( $z ), 'runde' => $z['runde'] ) );
	}
	$liga = 2 === ( $z['liga'] ?? 1 ) ? '2. Bundesliga' : ( $z['nummer'] ? '' : 'Bundesliga' );
	return implode( ', ', array_filter( array( $liga, $z['nummer'] ? $z['nummer'] . '. Spieltag' : '' ) ) );
}

function dct_zettel_suchtitel( $z ) {
	if ( ! $z['tore'] ) {
		// Kurz genug für die Trefferliste bei Google. Solange der Termin nicht feststeht, gilt der Spieltag.
		return dct_zettel_paarung( $z ) . ( empty( $z['offen'] ) ? ' am ' . wp_date( 'j. F Y', $z['zeit'] ) : ( $z['pokal'] ? ' im DFB-Pokal' : ' am ' . $z['nummer'] . '. Spieltag ' . dct_zeit_name( $z['jahr'] ) ) ) . ': ' . ( dct_vorschau_chancen( $z ) && empty( $z['offen'] ) ? 'Chancen und Form' : 'Form und Duelle' );
	}
	return dct_zettel_kurztitel( $z );
}
add_filter( 'single_post_title', function ( $titel, $post = null ) {
	$z = $post && 'saison' === $post->post_name ? dct_zettel_gewaehlt() : null;
	return $z ? dct_zettel_suchtitel( $z ) : $titel;
}, 10, 2 );
add_filter( 'get_canonical_url', function ( $url, $post ) {
	$z = 'saison' === $post->post_name ? dct_zettel_gewaehlt() : null;
	return $z ? dct_zettel_url( $z, $z['jahr'] ) : $url;
}, 10, 2 );
add_filter( 'get_post_metadata', function ( $wert, $id, $feld, $einzeln ) {
	static $offen = false;
	if ( 'dcw_beschreibung' !== $feld || $offen || ! did_action( 'wp' ) || is_admin() || (int) $id !== get_queried_object_id() ) {
		return $wert;
	}
	$offen = true;
	$z     = dct_zettel_gewaehlt();
	$offen = false;
	if ( ! $z ) {
		return $wert;
	}
	if ( ! $z['tore'] ) {
		$text = ( $z['zeit'] > time() && dct_vorschau_chancen( $z ) ? dct_vorschau_titel( $z ) . '. ' : '' ) . str_replace( 'Gladbach', 'Borussia Mönchengladbach', dct_zettel_paarung( $z ) ) . ' am ' . wp_date( 'j. F Y, G:i', $z['zeit'] ) . "\u{a0}Uhr";
		$ende = ': ' . dct_vorschau_inhalt( $z ) . '.';
		// „Wo läuft das Spiel?“ fragen vor dem Anpfiff viele, also steht der Sender dabei, wenn er noch passt.
		$live  = $z['zeit'] > time() ? preg_replace( '/^Live bei (.+?)(, in der Konferenz.*)?$/', ', live bei $1', dct_fernsehen( $z ) ) : '';
		$text .= ( mb_strlen( $text . $live . $ende ) <= 160 ? $live : '' ) . $ende;
		return $einzeln ? $text : array( $text );
	}
	$text = dct_zettel_beschreibung( $z );
	return $einzeln ? $text : array( $text );
}, 10, 4 );
add_action( 'init', function () {
	if ( class_exists( 'WP_Sitemaps_Provider' ) ) {
		require_once __DIR__ . '/klasse-sitemap.php';
		wp_register_sitemap_provider( 'spielzettel', new DCT_Sitemap( 'spielzettel', function () {
			$liste = dct_zettel_grosse();
			for ( $jahr = 2026; $jahr <= dct_saison_beginn(); $jahr++ ) {
				$liste = array_merge( $liste, array_values( array_map( fn( $z ) => dct_zettel_url( $z, $jahr ), dct_zettel_kette( $jahr ) ) ) );
			}
			return $liste;
		} ) );
	}
} );

/* ---------- Ausgabe ---------- */

/**
 * Der Spielverlauf als Fläche: Über der Mitte lag Gladbach vorn, darunter hinten, auf der Linie stand es gleich.
 * Je höher, desto deutlicher, ab drei Toren Unterschied fast bis zum Rand, damit sich zwei Zeilen nie berühren. Rechts ist ein Stück Nachspielzeit angehängt,
 * damit auch der späteste Treffer zu sehen ist.
 *
 * @param array $tore Minuten der Tore wie bei dct_abschnitte().
 */
function dct_ausschlag( $tore, $dauer = 90 ) {
	$hoehe  = array( 0, 5, 7, 9 );
	$breite = $dauer + 3;
	$wege   = array( 'gleich' => '', 'vorn' => '', 'hinten' => '' );
	$stand  = 0;
	$ab     = 0;
	foreach ( array_merge( $tore, array( null ) ) as $t ) {
		$bis = null === $t ? $breite : max( $ab, min( $dauer, abs( $t ) ) );
		if ( $bis > $ab ) {
			$h     = $hoehe[ min( 3, abs( $stand ) ) ];
			$wege[ $stand > 0 ? 'vorn' : ( $stand ? 'hinten' : 'gleich' ) ] .= $stand ? "M$ab 10V" . ( $stand > 0 ? 10 - $h : 10 + $h ) . "H{$bis}V10z" : "M$ab 10H$bis";
			$ab    = $bis;
		}
		$stand += (int) $t <=> 0;
	}
	$html = '<path class="halbzeit" d="M45 0v20"/>';
	foreach ( array_filter( $wege ) as $k => $d ) {
		$html .= '<path class="ist-' . $k . '" d="' . $d . '"/>';
	}
	return '<svg viewBox="0 0 ' . $breite . ' 20" preserveAspectRatio="none" aria-hidden="true" focusable="false">' . $html . '</svg>';
}

/**
 * Dasselbe mit Rahmen und Vorlesetext.
 */
function dct_streifen( $tore, $dauer = 90 ) {
	$m = dct_abschnitte_summe( dct_abschnitte( $tore, $dauer ) );
	return '<span class="ausschlag" role="img" aria-label="' . esc_attr( "$m[1] Minuten vorn, $m[0] gleich, {$m[-1]} hinten" ) . '">' . dct_ausschlag( $tore, $dauer ) . '</span>';
}

/**
 * „44 Minuten vorn, 46 gleich“ als Zahlen mit Farbfeld, zugleich die Legende.
 */
function dct_minuten_legende( $summe ) {
	$html = '';
	foreach ( array( 1 => array( 'vorn', 'in Führung' ), 0 => array( 'gleich', 'unentschieden' ), -1 => array( 'hinten', 'im Rückstand' ) ) as $k => $w ) {
		$html .= '<li class="ist-' . $w[0] . '"><b>' . esc_html( number_format( $summe[ $k ], 0, ',', '.' ) ) . '</b> <span>' . ( 1 === $summe[ $k ] ? 'Minute ' : 'Minuten ' ) . $w[1] . '</span></li>';
	}
	return '<ul class="fuehrung__legende">' . $html . '</ul>';
}

/**
 * Die Gesichter zu den Gladbacher Toren: Spielstand => Bild. Hat einer der Schützen ein Foto, bekommen die anderen ihren Anfangsbuchstaben, hat keiner eins, bleibt die Liste leer.
 */
function dct_zettel_gesichter( $z ) {
	$jahr = dct_spielzeit_von( dct_tag( $z['zeit'] ) );
	$aus  = array();
	$foto = false;
	foreach ( $z['lauf'] as $t ) {
		if ( $t[2] === $z['heim'] && '' !== $t[3] && 'Eigentor' !== $t[4] ) {
			$wer          = dct_torjaeger_wer( dct_zettel_schuetze( $z, $t ), $jahr );
			$aus[ $t[5] ] = dct_lager_gesicht_wer( $wer, true );
			$foto         = $foto || '' !== dct_lager_gesicht_wer( $wer );
		}
	}
	return $foto ? array_filter( $aus ) : array();
}

/**
 * Das Spiel von oben nach unten: Nach links schlägt die Fläche aus, wenn Gladbach vorn lag, nach rechts, wenn der Gegner führte.
 * Daneben jedes Tor, das Feld mit dem Stand hat die Farbe, die von da an gilt.
 */
function dct_zettel_uhr( $z ) {
	$art   = fn( $diff ) => $diff > 0 ? 'vorn' : ( $diff ? 'hinten' : 'gleich' );
	$teile = array( array( 0, 45, 'Halbzeit', array() ), array( 45, 90, 'Abpfiff', array() ) );
	if ( $z['dauer'] > 90 ) {
		$teile[1][2] = 'Nach 90 Minuten';
		$teile[]     = array( 90, 120, 'Abpfiff', array() );
	}
	if ( ! empty( $z['abbruch'] ) ) {
		$teile[1] = array( 45, $z['abbruch'], 'Abbruch', array() );
	}
	$gesichter = dct_zettel_gesichter( $z );
	$diff      = 0;
	$hoch      = 2;
	foreach ( $z['lauf'] as $t ) {
		$diff += $t[2] === $z['heim'] ? 1 : -1;
		$hoch  = max( $hoch, abs( $diff ) );
		$teile[ $t[1] ? 0 : ( $t[0] > 90 && $z['dauer'] > 90 ? 2 : 1 ) ][3][] = array( $t, $diff );
	}
	$html  = '';
	$stand = '0:0';
	$diff  = 0;
	foreach ( $teile as list( $von, $bis, $ende, $tore ) ) {
		$laenge = $bis - $von + max( 2, $tore ? end( $tore )[0][0] - $bis + 2 : 0 );
		$lagen  = array();
		// Eine Minute ist ein Drittel rem hoch. Zwei Zeilen Text brauchen siebeneinhalb davon, mit etwas Luft fast neun. Fallen viele Tore, rücken sie zusammen.
		// Ab dem siebten Tor reicht auch das nicht, dann wird die ganze Hälfte höher gezeichnet.
		$dehnung = max( 1, ( 6.4 + 7.6 * ( count( $tore ) - 1 ) ) / $laenge );
		$rand    = 3.2 / $dehnung;
		$luft    = max( 7.6 / $dehnung, min( 8.8, ( $laenge - 6.4 ) / max( 1, count( $tore ) - 1 ) ) );
		foreach ( $tore as $i => $t ) {
			$lagen[ $i ] = max( $rand, $t[0][0] - $von, $i ? $lagen[ $i - 1 ] + $luft : 0 );
		}
		$grenze = $laenge - $rand;
		foreach ( array_reverse( $lagen, true ) as $i => $w ) {
			$lagen[ $i ] = min( $w, $grenze );
			$grenze      = $lagen[ $i ] - $luft;
		}
		$flaeche = array();
		$striche = '';
		$liste   = '';
		$ab      = 0;
		$feld    = function ( $nach ) use ( &$flaeche, &$ab, &$diff, $hoch, $art ) {
			$x                          = $diff ? 50 - 50 * $diff / $hoch : 0;
			$flaeche[ $art( $diff ) ][] = $diff ? "M50 {$ab}H" . round( $x, 1 ) . "V{$nach}H50z" : "M47 {$ab}h6V{$nach}h-6z";
			$ab                         = $nach;
		};
		foreach ( $tore as $i => list( $t, $neu ) ) {
			$y = $t[0] - $von;
			if ( $y > $ab ) {
				$feld( $y );
			}
			$diff     = $neu;
			$stand    = $t[5];
			$striche .= "M50 {$y}H102L120 " . round( $lagen[ $i ], 1 );
			$wer      = '' !== $t[3] ? dct_zettel_schuetze( $z, $t ) : 'Torschütze fehlt';
			$minute   = dct_zettel_minute( $t, $z['dauer'] );
			$fremd    = $t[2] === $z['heim'] ? null : dct_gladbacher_gegen_uns( wp_date( 'Ymd', $z['zeit'] ), $t[0], $t[5] );
			$liste   .= '<li style="top:' . round( $lagen[ $i ] / $laenge * 100, 1 ) . '%"' . ( $t[2] === $z['heim'] ? ' class="ist-wir"' : '' ) . '><b class="ist-' . $art( $neu ) . '">' . esc_html( $t[5] ) . '</b> <span>' . ( $t[2] === $z['heim'] && 'Eigentor' !== $t[4] ? dct_torseite_name( $wer, dct_spielzeit_von( dct_tag( $z['zeit'] ) ) ) : ( $fremd ? dct_gladbacher_link( $fremd, $wer ) : esc_html( $wer ) ) ) . ' <small>' . esc_html( $t[4] ? "$minute, $t[4]" : "$minute\u{a0}Minute" ) . ( $t[2] === $z['heim'] ? '' : '<i class="screen-reader-text">, ' . esc_html( $z['gegner'] ) . '</i>' ) . '</small></span>' . ( $gesichter[ $t[5] ] ?? '' ) . '</li>';
		}
		$feld( $laenge );
		$wege = '';
		foreach ( $flaeche as $k => $d ) {
			$wege .= '<path class="ist-' . $k . '" d="' . implode( '', $d ) . '"/>';
		}
		$html .= '<div class="uhr__teil" style="--l:' . round( $laenge * $dehnung, 1 ) . '"><svg viewBox="0 0 120 ' . $laenge . '" preserveAspectRatio="none" aria-hidden="true" focusable="false">' . ( $striche ? '<path class="strich" d="' . $striche . '"/>' : '' ) . $wege . '</svg>' . ( $liste ? '<ol>' . $liste . '</ol>' : '' ) . '</div>'
			. '<p class="uhr__rand">' . $ende . ' <b>' . esc_html( $stand ) . '</b></p>';
	}
	return '<div class="uhr' . ( max( $z['tore'] ) > 9 ? ' uhr--weit' : '' ) . '"><p class="uhr__seiten" aria-hidden="true"><span>vorn</span><span>hinten</span></p><p class="uhr__rand">Anpfiff</p>' . $html . '</div>';
}

/** „So oft verlor Gladbach 1:2“, dahinter steht die Zahl. */
function dct_zettel_so_oft( $wir, $die ) {
	return 'So oft ' . array( 'verlor Gladbach', 'spielte Gladbach', 'gewann Gladbach' )[ ( $wir <=> $die ) + 1 ] . " $wir:$die";
}

/**
 * Was an dem Ergebnis auffällt, aus allen Ligaspielen seit 1965 bis zu diesem Tag: array( Zahl, Text, Zusatz ).
 */
function dct_zettel_fakten( $z ) {
	if ( $z['pokal'] ) {
		return dct_zettel_pokalfakten( $z );
	}
	$bisher = array_values( array_filter( dct_alle_spiele(), fn( $s ) => $s['datum'] <= $z['zeit'] + DAY_IN_SECONDS / 2 ) );
	$dies   = array_pop( $bisher );
	list( $wir, $die ) = $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] );
	if ( ! $bisher || $dies['tore'] !== $wir || $dies['gegen'] !== $die || abs( $dies['datum'] - $z['zeit'] ) > DAY_IN_SECONDS ) {
		return array();
	}
	$liste = array_filter( array( dct_chancen_fakt( $z ) ) );
	$alt   = dct_zettel_alt( $z );
	$wann  = fn( $s ) => wp_date( $s['sicher'] ? 'j. F Y' : 'F Y', $s['datum'] );
	$am    = fn( $s ) => ( $s['sicher'] ? 'am ' : 'im ' ) . $wann( $s );
	$gegen = fn( $s ) => ( $s['heim'] ? 'zu Hause' : 'auswärts' ) . ' gegen ' . dct_gegner_den( $s['gegner'] );

	// Wie oft es dieses Ergebnis gab.
	$gleich  = array_filter( $bisher, fn( $s ) => $s['tore'] === $wir && $s['gegen'] === $die );
	// In den ersten Wochen in der Bundesliga war jedes Ergebnis neu.
	if ( $gleich || count( $bisher ) > 67 ) {
		$liste[] = $gleich
			? array( (string) ( count( $gleich ) + 1 ), dct_zettel_so_oft( $wir, $die ), ( $alt ? 'In der Liga von 1965 bis zu diesem Tag, dieses Spiel mitgezählt. Davor zuletzt ' : 'In der Liga seit 1965, dieses Spiel mitgezählt. Davor zuletzt ' ) . $am( end( $gleich ) ) . ', ' . $gegen( end( $gleich ) ) . '.' )
			: array( '1.', "Mal $wir:$die", $alt ? 'So war für Gladbach in der Liga seit 1965 noch nie ein Spiel ausgegangen.' : 'So ging für Gladbach in der Liga seit 1965 noch nie ein Spiel aus.' );
	}

	// Die auffälligste Serie, die mit diesem Spiel weiterläuft.
	$alle = array_reverse( array_merge( $bisher, array( $dies ) ) );
	foreach ( array(
		array( 3, 'Ligasiege hintereinander', fn( $s ) => $s['tore'] > $s['gegen'], 'Davor' ),
		array( 3, 'Niederlagen hintereinander', fn( $s ) => $s['tore'] < $s['gegen'], 'Den letzten Punkt gab es' ),
		array( 3, 'Ligaspiele ohne eigenes Tor', fn( $s ) => ! $s['tore'], 'Das letzte Tor fiel' ),
		array( 3, 'Ligaspiele ohne Gegentor', fn( $s ) => ! $s['gegen'], 'Das letzte Gegentor fiel' ),
		array( 3, 'Ligaspiele ohne Niederlage', fn( $s ) => $s['tore'] >= $s['gegen'], 'Zuletzt verloren hatte Gladbach' ),
		array( 3, 'Ligaspiele ohne Sieg', fn( $s ) => $s['tore'] <= $s['gegen'], 'Den letzten Sieg gab es' ),
		array( 2, 'Ligasiege hintereinander', fn( $s ) => $s['tore'] > $s['gegen'], 'Davor' ),
		array( 2, 'Niederlagen hintereinander', fn( $s ) => $s['tore'] < $s['gegen'], 'Den letzten Punkt gab es' ),
	) as $r ) {
		$n = 0;
		while ( isset( $alle[ $n ] ) && $r[2]( $alle[ $n ] ) ) {
			++$n;
		}
		if ( $n >= $r[0] && isset( $alle[ $n ] ) ) {
			$b       = $alle[ $n ];
			$liste[] = array( (string) $n, $r[1], ( 'Davor' === $r[3] ? 'Davor gab es ein ' . $b['tore'] . ':' . $b['gegen'] . ' ' : $r[3] . ' ' ) . $am( $b ) . ' ' . $gegen( $b ) . ( 'Davor' === $r[3] ? '' : ', ' . $b['tore'] . ':' . $b['gegen'] ) . '.' );
			break;
		}
	}

	// Der letzte Sieg gegen diesen Gegner am selben Ort.
	$name  = dct_gegner_heute( $dies['gegner'] );
	$dort  = array_filter( $bisher, fn( $s ) => $s['heim'] === $z['heim'] && dct_gegner_heute( $s['gegner'] ) === $name );
	$siege = array_filter( $dort, fn( $s ) => $s['tore'] > $s['gegen'] );
	$ort   = $z['heim'] ? 'zu Hause' : 'auswärts';
	$sieg  = $z['heim'] ? 'Heimsieg' : 'Auswärtssieg';
	if ( $siege ) {
		$s       = end( $siege );
		$liste[] = array( wp_date( 'Y', $s['datum'] ), ( $wir > $die || $alt ? 'Der ' . $sieg . ' davor' : "Letzter $sieg" ) . ' gegen ' . dct_gegner_den( $name ), $s['tore'] . ':' . $s['gegen'] . ' ' . $am( $s ) . '.' );
	} elseif ( count( $dort ) > 2 && $wir > $die ) {
		$liste[] = array( '1.', "$sieg gegen " . dct_gegner_den( $name ), 'Im ' . ( count( $dort ) + 1 ) . '. Versuch.' );
	} elseif ( count( $dort ) > 2 ) {
		$liste[] = array( (string) ( count( $dort ) + 1 ), "Ligaspiele $ort gegen " . dct_gegner_den( $name ) . ' ohne Sieg', $alt ? 'Also alle, die es bis dahin gab.' : 'Also alle, die es bisher gab.' );
	}
	return $liste;
}

/**
 * Wie lange jedes Team der Liga im Schnitt je Spiel vorn lag, das beste zuerst: Vereins-ID => Minuten.
 */
function dct_minuten_liga( $l ) {
	$vorn = array();
	$zahl = array();
	foreach ( $l['spiele'] as $s ) {
		if ( ! empty( $s['luecke'] ) ) {
			continue;
		}
		$summe = dct_abschnitte_summe( dct_abschnitte( $s['tore'] ) );
		foreach ( array( array( $s['heim'], $summe[1] ), array( $s['gast'], $summe[-1] ) ) as $w ) {
			$vorn[ $w[0] ] = ( $vorn[ $w[0] ] ?? 0 ) + $w[1];
			$zahl[ $w[0] ] = ( $zahl[ $w[0] ] ?? 0 ) + 1;
		}
	}
	foreach ( $vorn as $id => $w ) {
		$vorn[ $id ] = $w / $zahl[ $id ];
	}
	arsort( $vorn );
	return $vorn;
}

/**
 * Wie lange Gladbach in einer Ligasaison vorn, gleich und hinten lag. Spiele ohne vollständige Torfolge zählen nicht mit.
 *
 * @return array summe (1, 0, -1 => Minuten), spiele, fehlt, schnitt (Minuten in Führung je Spiel).
 */
function dct_minuten_saison( $jahr ) {
	static $fertig = array();
	if ( ! isset( $fertig[ $jahr ] ) ) {
		$m = array( 'summe' => array( 1 => 0, 0 => 0, -1 => 0 ), 'spiele' => 0, 'fehlt' => 0, 'schnitt' => 0 );
		foreach ( dct_zettel( $jahr ) as $z ) {
			if ( $z['pokal'] ) {
				continue;
			}
			if ( null === $z['lauf'] ) {
				++$m['fehlt'];
				continue;
			}
			++$m['spiele'];
			foreach ( dct_abschnitte_summe( dct_abschnitte( dct_zettel_tore( $z ) ) ) as $k => $w ) {
				$m['summe'][ $k ] += $w;
			}
		}
		$m['schnitt']    = $m['spiele'] ? $m['summe'][1] / $m['spiele'] : 0;
		$fertig[ $jahr ] = $m;
	}
	return $fertig[ $jahr ];
}

/**
 * Die Minuten in Führung je Spiel aller abgeschlossenen Spielzeiten seit $ab: Jahr => Minuten, die beste zuerst.
 * Spielzeiten, zu denen mehr als vier Torfolgen fehlen, bleiben draußen.
 */
function dct_minuten_jahre( $ab = DCT_ZETTEL_AB ) {
	$aus = array();
	foreach ( array_column( dct_archiv()['zeiten'], 0 ) as $jahr ) {
		if ( $jahr >= $ab && dct_minuten_saison( $jahr )['spiele'] && dct_minuten_saison( $jahr )['fehlt'] < 5 ) {
			$aus[ $jahr ] = dct_minuten_saison( $jahr )['schnitt'];
		}
	}
	arsort( $aus );
	return $aus;
}

/**
 * Über der Spieleliste einer früheren Spielzeit: die Minuten als Zahlen und was die Balken an den Spielen zeigen.
 */
function dct_minuten_kopf( $jahr ) {
	$m = dct_minuten_saison( $jahr );
	// Aus 2000/01 und 2007/08 sind nur einzelne Torfolgen bekannt, das ergibt kein Bild der Saison.
	if ( $m['spiele'] < 17 ) {
		return '';
	}
	$alle = array_keys( dct_minuten_jahre( 1965 ) );
	$rang = array_search( (int) $jahr, $alle, true );
	$satz = 'Je Spiel lag Gladbach ' . dct_zahlwort( (int) round( $m['schnitt'] ) ) . ' Minuten vorn.' . ( false === $rang ? '' : ' In dieser Wertung liegt die Saison auf Platz ' . ( $rang + 1 ) . ' von ' . count( $alle ) . '. Gezählt sind die Spielzeiten seit 1965, deren Torminuten bekannt sind.' );
	return '<div class="zeit__minuten">' . dct_minuten_legende( $m['summe'] ) . '<p>' . esc_html( $satz . ( $m['fehlt'] ? ' Gerechnet ohne ' . dct_menge( $m['fehlt'], 'Spiel', 'Spiele' ) . ', zu ' . ( 1 === $m['fehlt'] ? 'dem' : 'denen' ) . ' die Torminuten fehlen.' : '' ) ) . '</p><p class="unterzeile">Unter jedem Spiel sein Verlauf vom Anpfiff bis zum Abpfiff: Über der Linie lag Gladbach vorn, darunter hinten.</p></div>';
}

/** „Je Spiel sind das 19 Minuten, seit 2009 waren es zwischen 18 und 36.“ */
function dct_minuten_rueckblick( $schnitt ) {
	$alle = array_map( 'round', array_values( dct_minuten_jahre() ) );
	return $alle ? ' Je Spiel sind das ' . round( $schnitt ) . ' Minuten. In den Spielzeiten seit 2009 waren es zwischen ' . end( $alle ) . ' und ' . $alle[0] . '.' : '';
}

/** Ein Ligaspiel als Streifen, leer ohne Torfolge. */
function dct_zettel_streifen( $z ) {
	return $z && null !== $z['lauf'] ? dct_streifen( dct_zettel_tore( $z ), $z['dauer'] ) : '';
}

/**
 * Saisonseite: jedes Ligaspiel als Streifen, vom Anpfiff bis zum Abpfiff.
 */
function dct_saison_minuten( $d ) {
	$liga   = array_filter( dct_zettel( $d['jahr'] ), fn( $z ) => ! $z['pokal'] );
	$zettel = array_filter( $liga, fn( $z ) => null !== $z['lauf'] );
	$minuten = dct_minuten_saison( $d['jahr'] );
	$fehlt   = $minuten['fehlt'];
	$summe   = $minuten['summe'];
	if ( count( $zettel ) < 3 ) {
		return '';
	}
	$html = '';
	foreach ( $zettel as $z ) {
		$url = dct_zettel_url( $z, $d['jahr'] );
		$t   = $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] );
		$text  = '<span>' . esc_html( $z['gegner'] ) . ' <small>' . ( $z['heim'] ? 'H<span class="screen-reader-text">eimspiel</span>' : 'A<span class="screen-reader-text">uswärtsspiel</span>' ) . '</small></span>' . dct_zettel_streifen( $z ) . '<b>' . $t[0] . ':' . $t[1] . '</b>';
		$html .= '<li>' . ( $url ? '<a href="' . esc_url( $url ) . '">' . $text . '</a>' : '<div>' . $text . '</div>' ) . '</li>';
	}
	$l    = dct_liga();
	$rang = $l ? array_search( DCT_VEREIN, array_keys( dct_minuten_liga( $l ) ), true ) : false;
	return '<section class="fuehrung" aria-labelledby="s-minuten"><div class="fuehrung__kopf"><h2 class="ueberschrift" id="s-minuten">' . esc_html( number_format( $summe[1], 0, ',', '.' ) . ' von ' . number_format( array_sum( $summe ), 0, ',', '.' ) . ' Minuten lag Gladbach vorn' ) . '</h2><p class="unterzeile">Jede Zeile ist ein Ligaspiel. Über der Linie lag Gladbach vorn, darunter hinten, je höher, desto deutlicher, mehr als drei Tore zeichnen wir wie drei. Ergebnisse aus Gladbacher Sicht.</p>'
		. dct_minuten_legende( $summe ) . '<p class="fuehrung__satz">' . esc_html( trim( ( false !== $rang ? 'Nach Minuten in Führung ist Gladbach ' . dct_platz_wort( $rang + 1, count( $l['vereine'] ) ) . ' der Liga.' : '' ) . dct_minuten_rueckblick( $minuten['schnitt'] ) . ( $fehlt ? ' Zu ' . dct_menge( $fehlt, 'Spiel', 'Spielen' ) . ' fehlen in der Quelle die Torminuten.' : '' ) ) ) . '</p></div>'
		. '<div class="fuehrung__feld"><p class="fuehrung__achse" aria-hidden="true"><span>Anpfiff</span><span>Halbzeit</span><span>Abpfiff</span></p><ol class="fuehrung__liste">' . $html . '</ol></div></section>';
}

/**
 * Link für die Seite „Spieltag live“, vor dem Anpfiff und nach dem Abpfiff.
 */
function dct_zettel_link( $nummer, $fertig ) {
	foreach ( dct_saison()['spiele'] ?? array() as $s ) {
		$url = ! $s['pokal'] && (bool) $s['tore'] === $fertig && $s['nummer'] === $nummer ? dct_zettel_url( $s ) : '';
		if ( $url ) {
			return array( $url, $fertig ? 'Zum Spielzettel' : 'Gladbachs Chancen in diesem Spiel' );
		}
	}
	return array( '', '' );
}
