<?php
/**
 * Seite „Wo stand Gladbach?“: der Tabellenplatz nach jedem Ligaspiel seit 1965, eine Säule je Saison, ein Kästchen je Spiel.
 * Die Plätze kommen aus dct_plaetze() und dct_plaetze_jetzt(). js/wo-stand.js schreibt dieselben Sätze. Wer hier etwas ändert, ändert es dort mit.
 */
defined( 'ABSPATH' ) || exit;

/** Mit diesem Kästchen geht die Seite auf: Zehnter nach zehn Spielen, am Ende Meister. */
const DCT_WOSTAND_START = array( 1974, 10 );
/** Bis zu welchem Platz eine Farbe reicht. Was darunter liegt, ist schwarz. */
const DCT_WOSTAND_BIS = array( 1, 3, 6, 12, 15 );
/** So hoch ist das Bild: 1991/92 hatte die Liga 20 Vereine und 38 Spieltage. */
const DCT_WOSTAND_HOCH = 38;

/** Die Farbstufe eines Platzes, 0 ist ganz oben, 5 ganz unten. */
function dct_wostand_stufe( $platz ) {
	foreach ( DCT_WOSTAND_BIS as $i => $bis ) {
		if ( $platz <= $bis ) {
			return $i;
		}
	}
	return count( DCT_WOSTAND_BIS );
}

/** Was zu einer Farbe gehört: „Platz 1“, „2 und 3“, „4 bis 6“ … „ab 16“. */
function dct_wostand_stufen() {
	return array( 'Platz 1', '2 und 3', '4 bis 6', '7 bis 12', '13 bis 15', 'ab 16' );
}

/** Jede Saison seit 1965: j Startjahr, t Name, l Liga, v Vereine, p Plätze, s Spiele, platz und ende (beides erst nach der Saison), ab Abstieg. */
function dct_wostand() {
	static $alle = null;
	if ( null !== $alle ) {
		return $alle;
	}
	$alle = array();
	foreach ( dct_archiv()['zeiten'] ?? array() as $zeit ) {
		$z = dct_spielzeit( $zeit[0] );
		if ( $z && count( $z['plaetze'] ) === count( $z['spiele'] ) && $z['spiele'] ) {
			$alle[] = array( 'j' => $z['jahr'], 't' => dct_zeit_name( $z['jahr'] ), 'l' => $z['liga'], 'v' => $z['vereine'], 'p' => $z['plaetze'], 's' => $z['spiele'], 'platz' => $z['platz'], 'ende' => dct_spielzeit_rang( $z ), 'ab' => ! empty( $z['ab'] ) );
		}
	}
	$d  = dct_saison();
	$p  = $d ? dct_plaetze_jetzt() : array();
	$s  = $d ? array_values( array_filter( dct_alle_spiele(), fn( $s ) => ! empty( $s['laeuft'] ) && dct_spielzeit_von( dct_tag( $s['datum'] ) ) === (int) $d['jahr'] ) ) : array();
	$da = array_column( $alle, 'j' );
	$n  = min( count( $p ), count( $s ) );
	if ( $n && $da && (int) $d['jahr'] > max( $da ) ) {
		$alle[] = array( 'j' => (int) $d['jahr'], 't' => dct_zeit_name( $d['jahr'] ), 'l' => 1, 'v' => 18, 'p' => array_slice( $p, 0, $n ), 's' => array_slice( $s, 0, $n ), 'platz' => 0, 'ende' => '', 'ab' => false );
	}
	return $alle;
}

/** Nur die Jahre in der Bundesliga. */
function dct_wostand_liga() {
	return array_values( array_filter( dct_wostand(), fn( $z ) => 1 === $z['l'] ) );
}

/** Wie viele Spiele lang Gladbach in der Bundesliga auf jeder Stufe stand. */
function dct_wostand_zahlen() {
	$n = array_fill( 0, count( DCT_WOSTAND_BIS ) + 1, 0 );
	foreach ( array_merge( ...array_column( dct_wostand_liga(), 'p' ) ) as $p ) {
		++$n[ dct_wostand_stufe( $p ) ];
	}
	return $n;
}

/** Wie oft Gladbach in der Bundesliga auf welchem Platz stand: Platz => Spiele. */
function dct_wostand_plaetze() {
	$n = array_count_values( array_merge( ...array_column( dct_wostand_liga(), 'p' ) ) );
	ksort( $n );
	return $n;
}

/** Das große Bild. Gleiche Farben untereinander sind ein Stück, die zweite Liga ist schmaler. */
function dct_wostand_bild() {
	$pfad = array_fill( 0, count( DCT_WOSTAND_BIS ) + 1, '' );
	foreach ( dct_wostand() as $x => $z ) {
		$breit = 1 === $z['l'] ? .88 : .4;
		$links = round( $x + ( 1 - $breit ) / 2, 2 );
		$st    = array_map( 'dct_wostand_stufe', $z['p'] );
		$von   = 0;
		foreach ( $st as $i => $s ) {
			if ( ( $st[ $i + 1 ] ?? -1 ) !== $s ) {
				$pfad[ $s ] .= "M$links {$von}h{$breit}v" . ( $i + 1 - $von ) . "h-{$breit}z";
				$von         = $i + 1;
			}
		}
	}
	$html = '<svg viewBox="0 0 ' . count( dct_wostand() ) . ' ' . DCT_WOSTAND_HOCH . '" preserveAspectRatio="none" aria-hidden="true" focusable="false">';
	foreach ( $pfad as $i => $d ) {
		$html .= $d ? '<path class="st-' . $i . '" d="' . $d . '"/>' : '';
	}
	return $html . '</svg>';
}

/** „2:1 gegen Bayern“, mit Link auf den Spielzettel, dahinter der Tag. */
function dct_wostand_spiel( $s ) {
	$url = dct_zettel_am( $s['datum'] );
	$wer = esc_html( $s['tore'] . ':' . $s['gegen'] . ' ' . dct_gegen( $s ) );
	return ( $url ? '<a href="' . esc_url( $url ) . '">' . $wer . '</a>' : $wer ) . esc_html( ' am ' . wp_date( 'j. F Y', $s['datum'] ) );
}

/** Der Satz zum Kästchen: das Spiel davor und wie die Saison ausging. */
function dct_wostand_satz( $z, $n ) {
	return dct_wostand_spiel( $z['s'][ $n - 1 ] ) . '. ' . esc_html( $z['ende'] ? 'Am Ende: ' . $z['ende'] . '.' : 'Die Saison läuft noch.' );
}

/** „Nach 10 Spielen“, „Nach dem ersten Spiel“ */
function dct_wostand_nach( $n ) {
	return 1 === $n ? 'Nach dem ersten Spiel' : "Nach $n Spielen";
}

/** Für das Skript: Vereine (gegen, bei, Kurzname in der Adresse) und Saisons (u: gibt es Spielzettel, Plätze, dazu je Spiel Verein und Ort, Tore, Gegentore, Tage seit dem ersten Spiel). */
function dct_wostand_js() {
	$vereine = array();
	$saisons = array();
	$mittag  = fn( $tag ) => gmmktime( 12, 0, 0, intdiv( $tag, 100 ) % 100, $tag % 100, intdiv( $tag, 10000 ) );
	foreach ( dct_wostand() as $z ) {
		$los = $mittag( dct_tag( $z['s'][0]['datum'] ) );
		$sp  = array();
		foreach ( $z['s'] as $s ) {
			$name = $s['gegner'];
			if ( ! isset( $vereine[ $name ] ) ) {
				$url              = basename( untrailingslashit( dct_zettel_am( $s['datum'] ) ) );
				$vereine[ $name ] = array( dct_gegen( array( 'heim' => true ) + $s ), dct_gegen( array( 'heim' => false ) + $s ), $url ? preg_replace( $s['heim'] ? '/^gladbach-/' : '/-gladbach$/', '', $url ) : '' );
			}
			array_push( $sp, 2 * (int) array_search( $name, array_keys( $vereine ), true ) + ( $s['heim'] ? 1 : 0 ), $s['tore'], $s['gegen'], (int) round( ( $mittag( dct_tag( $s['datum'] ) ) - $los ) / DAY_IN_SECONDS ) );
		}
		$saisons[] = array( 'j' => $z['j'], 't' => $z['t'], 'l' => $z['l'], 'v' => $z['v'], 'e' => $z['ende'], 'u' => '' !== dct_zettel_am( end( $z['s'] )['datum'] ), 'los' => $los, 'p' => $z['p'], 's' => $sp );
	}
	$seite = dct_seite_url( 'saison' );
	return array( 'adresse' => $seite ? trailingslashit( wp_parse_url( $seite, PHP_URL_PATH ) ) : '', 'bis' => DCT_WOSTAND_BIS, 'vereine' => array_values( $vereine ), 'saisons' => $saisons );
}

/** Die Kurve einer Saison durch die Tabelle, mit einem Punkt nach dem $n-ten Spiel. */
function dct_wostand_kurve( $z, $n ) {
	$v = max( 18, $z['v'] );
	$h = count( $z['p'] );
	return '<span class="wostand__kurve" aria-hidden="true" style="--x:' . round( ( $n - .5 ) / $h, 4 ) . ';--y:' . round( ( $z['p'][ $n - 1 ] - .5 ) / $v, 4 ) . '"><svg viewBox="0 0 ' . $h . ' ' . $v . '" preserveAspectRatio="none" focusable="false"><path d="' . dct_platzlinie( $z['p'] ) . '"/></svg><i></i></span>';
}

/**
 * Wie es ausging, wenn Gladbach zur selben Zeit ähnlich dastand wie jetzt. Null, solange die Saison jung oder schon vorbei ist.
 * Steht Gladbach auf 16 oder tiefer, zählen alle Jahre dort unten, sonst alle mit demselben Platz und einem Platz daneben.
 */
function dct_wostand_damals() {
	$alle = dct_wostand_liga();
	$jetzt = $alle ? end( $alle ) : null;
	$n     = $jetzt && ! $jetzt['platz'] ? count( $jetzt['p'] ) : 0;
	if ( $n < 3 || $n > 33 ) {
		return null;
	}
	$platz = end( $jetzt['p'] );
	$tief  = $platz >= 16;
	$wie   = array_values( array_filter( $alle, fn( $z ) => $z['platz'] && isset( $z['p'][ $n - 1 ] ) && ( $tief ? $z['p'][ $n - 1 ] >= 16 : abs( $z['p'][ $n - 1 ] - $platz ) < 2 ) ) );
	return $wie ? array( 'n' => $n, 'platz' => $platz, 'tief' => $tief, 'wie' => $wie, 'ab' => array_values( array_filter( $wie, fn( $z ) => $z['ab'] ) ) ) : null;
}

/** Überschrift und Satz dazu. */
function dct_wostand_damals_text( $d ) {
	$mal = count( $d['wie'] );
	$ab  = count( $d['ab'] );
	$oft = fn( $n ) => 1 === $n ? 'einmal' : dct_zahlwort( $n ) . ( $n > 12 ? '-mal' : 'mal' );
	$jetzt = 'Nach ' . $d['n'] . ' Spielen steht Gladbach auf Platz ' . $d['platz'] . '. ';
	if ( $d['tief'] ) {
		if ( ! $ab ) {
			$wie = 1 === $mal ? 'Abgestiegen ist Gladbach danach nicht.' : 'Abgestiegen ist Gladbach danach nie.';
		} elseif ( $ab === $mal ) {
			$wie = array( 1 => 'Am Ende stieg Gladbach ab.', 2 => 'Beide Male stieg Gladbach ab.' )[ $mal ] ?? 'Jedes Mal stieg Gladbach ab.';
		} else {
			$wie = 'Abgestiegen ist Gladbach danach ' . ( 1 === $ab ? 'nur einmal, ' . $d['ab'][0]['t'] : $oft( $ab ) ) . '.';
		}
		return array( 'So tief unten wie jetzt', $jetzt . 'In der Bundesliga lag der Verein zu dieser Zeit erst ' . $oft( $mal ) . ' auf 16 oder tiefer. ' . $wie );
	}
	$ende = array_column( $d['wie'], 'platz' );
	$hoch = min( $ende );
	$wie  = max( $ende ) > $hoch ? 'Am Ende lag Gladbach dann zwischen Platz ' . $hoch . ' und ' . max( $ende ) . '.' : 'Am Ende wurde es ' . ( array( 1 => '', 2 => 'beide Male ' )[ $mal ] ?? 'jedes Mal ' ) . 'Platz ' . $hoch . '.';
	return array( 'So stand Gladbach schon mal', $jetzt . 'Auf diesem oder einem Platz daneben lag der Verein zu dieser Zeit ' . $oft( $mal ) . '. ' . $wie );
}

/**
 * Die weitesten Wege durch die Tabelle vom dritten Spiel an, je Saison einer: array( nach oben, nach unten ) mit z, n (Spiel) und weit (Plätze).
 */
function dct_wostand_wege( $wie_viele = 4 ) {
	$wege = array( array(), array() );
	foreach ( array_filter( dct_wostand_liga(), fn( $z ) => $z['platz'] ) as $z ) {
		$best = array( array( 0, 0 ), array( 0, 0 ) );
		foreach ( $z['p'] as $i => $p ) {
			foreach ( array( $p - $z['platz'], $z['platz'] - $p ) as $r => $weit ) {
				if ( $i >= 2 && $weit > 0 && $weit >= $best[ $r ][0] ) {
					$best[ $r ] = array( $weit, $i + 1 );
				}
			}
		}
		foreach ( $best as $r => list( $weit, $n ) ) {
			if ( $weit ) {
				$wege[ $r ][] = array( 'z' => $z, 'n' => $n, 'weit' => $weit );
			}
		}
	}
	return array_map( function ( $liste ) use ( $wie_viele ) {
		usort( $liste, fn( $a, $b ) => array( $b['weit'], $b['n'] ) <=> array( $a['weit'], $a['n'] ) );
		return array_slice( $liste, 0, $wie_viele );
	}, $wege );
}

/** Was in diesen Jahren passierte, aus den Spielen der Saison. */
function dct_wostand_warum( $jahr ) {
	return array(
		1965 => 'Es war Gladbachs erstes Jahr in der Bundesliga.',
		1974 => 'Von den 24 Spielen danach verlor Gladbach nur noch eins.',
		1977 => 'Am Ende fehlten drei Tore zur nächsten Meisterschaft.',
		1986 => 'Die letzten zehn Spiele gewann Gladbach alle.',
		1989 => 'Nach 16 Spielen war Gladbach sogar Letzter und blieb doch drin.',
		1998 => 'Nach dem ersten Spiel war Gladbach noch Tabellenführer.',
		2006 => 'Nach dem siebten Spiel gewann Gladbach nur noch zwei.',
		2015 => 'Lucien Favre ging nach fünf Niederlagen. Die nächsten sechs Spiele gewann Gladbach.',
	)[ $jahr ] ?? '';
}

/** Wie weit der Platz nach jedem Spiel im Schnitt vom Platz am Ende weg war, nur Bundesligajahre mit 34 Spielen: Liste für Spiel 1 bis 33. */
function dct_wostand_abstand() {
	$z = array_filter( dct_wostand_liga(), fn( $z ) => $z['platz'] && 34 === count( $z['p'] ) );
	return $z ? array_map( fn( $i ) => array_sum( array_map( fn( $z ) => abs( $z['p'][ $i ] - $z['platz'] ), $z ) ) / count( $z ), range( 0, 32 ) ) : array();
}

/** Die längste Zeit am Stück auf einem Platz in der Bundesliga: z, von, bis. Mit „letzter“ zählt der letzte Platz der Tabelle. */
function dct_wostand_laengste( $letzter = false ) {
	$best = null;
	foreach ( dct_wostand_liga() as $z ) {
		$von = 0;
		foreach ( $z['p'] as $i => $p ) {
			if ( ( $letzter ? $z['v'] : 1 ) !== $p ) {
				$von = $i + 1;
			} elseif ( ! $best || $i - $von > $best['bis'] - $best['von'] ) {
				$best = array( 'z' => $z, 'von' => $von + 1, 'bis' => $i + 1 );
			}
		}
	}
	return $best;
}

/** Vier Zahlen: Überschrift, Zahl, Text als HTML. */
function dct_wostand_marken() {
	$saison = fn( $z ) => '<a href="' . esc_url( dct_spielzeit_url( $z['j'] ) ) . '">' . esc_html( $z['t'] ) . '</a>';
	$lang   = function ( $titel, $b ) use ( $saison ) {
		return $b ? array( array( $titel, dct_menge( $b['bis'] - $b['von'] + 1, 'Spiel', 'Spiele' ), $saison( $b['z'] ) . esc_html( ', vom ' . $b['von'] . '. bis zum ' . $b['bis'] . '. Spiel' ) ) ) : array();
	};
	$oben   = null;
	foreach ( dct_wostand_liga() as $z ) {
		foreach ( $z['p'] as $i => $p ) {
			$oben = 1 === $p ? $z['s'][ $i ] : $oben;
		}
	}
	$n    = dct_wostand_plaetze();
	$oft  = array_keys( $n, max( $n ), true )[0];
	$aus  = array_merge( $lang( 'Am längsten Erster', dct_wostand_laengste() ), $lang( 'Am längsten Letzter', dct_wostand_laengste( true ) ) );
	$aus[] = array( 'Am häufigsten', 'Platz ' . $oft, esc_html( 'Dort stand Gladbach nach ' . $n[ $oft ] . ' Bundesligaspielen.' ) );
	if ( $oben ) {
		$aus[] = array( 'Zuletzt ganz oben', wp_date( 'Y', $oben['datum'] ), 'Nach dem ' . dct_wostand_spiel( $oben ) );
	}
	return $aus;
}

/** Für die Seite „Stöbern“: ein Ausschnitt des Bildes, die siebziger Jahre, Feld 160 mal 90. */
function dct_wostand_silhouette() {
	$html = '<svg class="silhouette wostand__klein" viewBox="0 0 160 90" aria-hidden="true" focusable="false"><rect width="160" height="90" fill="#fff"/>';
	$alle = array_column( dct_wostand(), 'p', 'j' );
	foreach ( range( 1965, 1980 ) as $x => $jahr ) {
		$st  = array_map( 'dct_wostand_stufe', $alle[ $jahr ] ?? array() );
		$von = 0;
		foreach ( $st as $i => $s ) {
			if ( ( $st[ $i + 1 ] ?? -1 ) !== $s ) {
				$html .= '<rect class="st-' . $s . '" x="' . ( $x * 10 + .6 ) . '" y="' . round( $von * 90 / 34, 1 ) . '" width="8.8" height="' . round( ( $i + 1 - $von ) * 90 / 34, 1 ) . '"/>';
				$von   = $i + 1;
			}
		}
	}
	return $html . '</svg>';
}
