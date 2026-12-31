<?php
/**
 * Alle Ligaspiele der laufenden Saison mit den Torminuten, und was sich daraus rechnen lässt: die Tabelle zu Hause,
 * auswärts, zur Pause und für jede andere Minute (Seite „Abpfiff“).
 *
 * Der Server holt die Spiele bei OpenLigaDB, wenn die Tabelle ein neues Spiel zählt, sonst einmal am Tag. Tore in der
 * Nachspielzeit der ersten Hälfte zählen zur 45. Minute, die der zweiten zum Abpfiff (Minute 91).
 */
defined( 'ABSPATH' ) || exit;

const DCT_ABPFIFF = 91;

/**
 * Macht aus der Torliste eines Spiels die Minuten: positiv für das Heimteam, negativ für die Gäste.
 * Fehlt etwas, zählen die Tore zur Pause oder zum Abpfiff, und das Spiel bekommt eine Lücke.
 */
function dct_liga_minuten( $s ) {
	$stand = array();
	foreach ( $s['matchResults'] ?? array() as $r ) {
		if ( isset( $r['resultTypeID'], $r['pointsTeam1'], $r['pointsTeam2'] ) ) {
			$stand[ (int) $r['resultTypeID'] ] = array( (int) $r['pointsTeam1'], (int) $r['pointsTeam2'] );
		}
	}
	if ( ! isset( $stand[2] ) ) {
		return null;
	}
	$ende  = $stand[2];
	$pause = $stand[1] ?? null;
	$tore  = array_filter( $s['goals'] ?? array(), fn( $t ) => is_array( $t ) && isset( $t['scoreTeam1'], $t['scoreTeam2'], $t['matchMinute'] ) && $t['scoreTeam1'] + $t['scoreTeam2'] > 0 );
	usort( $tore, fn( $a, $b ) => $a['scoreTeam1'] + $a['scoreTeam2'] <=> $b['scoreTeam1'] + $b['scoreTeam2'] );
	$aus    = array();
	$vorher = array( 0, 0 );
	foreach ( $tore as $i => $t ) {
		$jetzt = array( (int) $t['scoreTeam1'], (int) $t['scoreTeam2'] );
		if ( array_sum( $jetzt ) !== $i + 1 || $jetzt[0] < $vorher[0] || $jetzt[1] < $vorher[1] ) {
			break;
		}
		$minute = (int) $t['matchMinute'];
		$erste  = $pause ? $i < array_sum( $pause ) : $minute <= 45;
		$minute = $erste ? max( 1, min( 45, $minute ) ) : max( 46, min( DCT_ABPFIFF, $minute ) );
		$aus[]  = $jetzt[0] > $vorher[0] ? $minute : -$minute;
		$vorher = $jetzt;
	}
	if ( $vorher === $ende && $pause ) {
		return array( $aus, false );
	}
	$pause = $pause ?? array( 0, 0 );
	return array( array_merge( array_fill( 0, $pause[0], 45 ), array_fill( 0, $pause[1], -45 ), array_fill( 0, max( 0, $ende[0] - $pause[0] ), DCT_ABPFIFF ), array_fill( 0, max( 0, $ende[1] - $pause[1] ), -DCT_ABPFIFF ) ), true );
}

function dct_liga_holen() {
	$d = dct_saison();
	if ( ! $d || ! $d['tabelle'] ) {
		return null;
	}
	$alt  = get_option( 'dct_liga' );
	$alt  = is_array( $alt ) && ( $alt['jahr'] ?? 0 ) === $d['jahr'] ? $alt : null;
	$soll = intdiv( array_sum( array_column( $d['tabelle'], 'spiele' ) ), 2 );
	if ( $alt && isset( $alt['rest'], $alt['namen'] ) && count( $alt['spiele'] ) === $soll && ! $alt['luecken'] && $alt['stand'] > time() - DAY_IN_SECONDS ) {
		return $alt;
	}
	$offen  = array();
	$roh    = dct_liga_lesen( 'getmatchdata/' . ( $d['liga'] ?? 'bl1' ) . '/' . $d['jahr'], 25 );
	$spiele = array();
	$rest   = array();
	$namen  = array();
	$neue   = 0;
	$fehlt  = 0;
	foreach ( array_filter( $roh ?? array(), 'is_array' ) as $s ) {
		$zeit = strtotime( (string) ( $s['matchDateTimeUTC'] ?? '' ) );
		$tag  = (int) ( $s['group']['groupOrderID'] ?? 0 );
		// Neunmal dieselbe Anstoßzeit: Der Spieltag ist noch nicht angesetzt. Am letzten ist das immer so.
		$offen[ $tag ][ (int) $zeit ] = 1;
		if ( ! $zeit || empty( $s['team1']['teamId'] ) || empty( $s['team2']['teamId'] ) ) {
			continue;
		}
		$paar = array( 'zeit' => $zeit, 'tag' => $tag, 'heim' => (int) $s['team1']['teamId'], 'gast' => (int) $s['team2']['teamId'] );
		$tore = empty( $s['matchIsFinished'] ) ? null : dct_liga_minuten( $s );
		if ( ! $tore ) {
			$rest[] = $paar;
			continue;
		}
		$spiele[] = $paar + array( 'tore' => $tore[0] ) + ( $tore[1] ? array( 'luecke' => true ) : array() );
		// Minute und Schütze zu jedem Tor, für die Seiten der Spieltage. Fehlt etwas in der Liste, steht dort nur das Ergebnis.
		$namen[ $paar['heim'] . '-' . $paar['gast'] ] = $tore[1] ? array() : array_map( fn( $t ) => array( $t['minute'], $t['name'] ), dct_live_lesen( $s, array( 'heim' => true, 'pokal' => false ) )['tore'] );
		$fehlt   += (int) $tore[1];
		$neue    += (int) ( $tore[1] && $zeit > time() - 2 * DAY_IN_SECONDS );
	}
	// Direkt nach dem Abpfiff fehlen manchmal noch Tore in der Liste. So lange bleibt der letzte vollständige Stand.
	if ( ! ( $spiele || $rest ) || ( $alt && ( $neue || count( $spiele ) < count( $alt['spiele'] ) ) ) ) {
		return $alt;
	}
	usort( $spiele, fn( $a, $b ) => $a['zeit'] <=> $b['zeit'] );
	usort( $rest, fn( $a, $b ) => array( $a['zeit'], $a['tag'] ) <=> array( $b['zeit'], $b['tag'] ) );
	$neu = array( 'jahr' => $d['jahr'], 'stand' => time(), 'luecken' => $fehlt, 'offen' => array_keys( array_filter( array_diff_key( $offen, array( 0 => 1, 34 => 1 ) ), fn( $z ) => 1 === count( $z ) && key( $z ) > time() ) ), 'vereine' => array_column( $d['tabelle'], 'name', 'id' ), 'spiele' => $spiele, 'rest' => $rest, 'namen' => $namen );
	// Gladbachs Platz und Punkte für jede Minute. Das ändert sich nur mit neuen Spielen.
	$neu['reihe'] = array();
	for ( $m = 1; $m <= DCT_ABPFIFF; $m++ ) {
		$tab            = dct_liga_tabelle( $neu, $m );
		$platz          = array_search( DCT_VEREIN, array_column( $tab, 'id' ), true );
		$neu['reihe'][] = false === $platz ? array( 0, 0 ) : array( $platz + 1, $tab[ $platz ]['punkte'] );
	}
	update_option( 'dct_liga', $neu, false );
	return $neu;
}
add_action( 'dct_saison_abruf', 'dct_liga_holen', 20 );

/**
 * Gespeicherte Spiele oder null. Sie müssen zur Tabelle passen, sonst widersprechen sich zwei Zahlen auf einer Seite.
 *
 * @param bool $auch_leer Auch vor dem ersten Ergebnis der Saison, dann ist „spiele“ leer.
 */
function dct_liga( $auch_leer = false ) {
	$l = get_option( 'dct_liga' );
	$d = dct_saison();
	return is_array( $l ) && $d && $l['jahr'] === $d['jahr'] && ( $auch_leer || array_filter( $l['spiele'], fn( $s ) => DCT_VEREIN === $s['heim'] || DCT_VEREIN === $s['gast'] ) ) && $l['reihe'][0][0] ? $l : null;
}

/**
 * Tabelle nach einer Minute. Art: heim, aus oder fuenf (nur die letzten fünf Spiele), sonst alle Spiele.
 */
function dct_liga_tabelle( $l, $minute = DCT_ABPFIFF, $art = '' ) {
	$t = array();
	foreach ( $l['vereine'] as $id => $name ) {
		$t[ $id ] = array( 'id' => (int) $id, 'name' => $name, 'spiele' => 0, 'tore' => 0, 'gegen' => 0, 'punkte' => 0 );
	}
	foreach ( 'fuenf' === $art ? array_reverse( $l['spiele'] ) : $l['spiele'] as $s ) {
		list( $h, $g ) = dct_liga_stand( $s, $minute );
		foreach ( array( array( $s['heim'], $h, $g, 'aus' ), array( $s['gast'], $g, $h, 'heim' ) ) as list( $id, $a, $b, $nicht ) ) {
			if ( $nicht === $art || ! isset( $t[ $id ] ) || ( 'fuenf' === $art && $t[ $id ]['spiele'] > 4 ) ) {
				continue;
			}
			++$t[ $id ]['spiele'];
			$t[ $id ]['tore']   += $a;
			$t[ $id ]['gegen']  += $b;
			$t[ $id ]['punkte'] += dct_punkte( $a, $b );
		}
	}
	usort( $t, fn( $a, $b ) => array( $b['punkte'], $b['tore'] - $b['gegen'], $b['tore'], $a['name'] ) <=> array( $a['punkte'], $a['tore'] - $a['gegen'], $a['tore'], $b['name'] ) );
	return $t;
}

function dct_liga_stand( $s, $minute ) {
	return array( count( array_filter( $s['tore'], fn( $m ) => $m > 0 && $m <= $minute ) ), count( array_filter( $s['tore'], fn( $m ) => $m < 0 && -$m <= $minute ) ) );
}

function dct_punkte( $a, $b ) {
	return $a > $b ? 3 : ( $a === $b ? 1 : 0 );
}

/**
 * „Zehnter“, für den letzten Platz „Letzter“.
 */
function dct_platz_wort( $platz, $vereine = 18 ) {
	return $platz === $vereine ? 'Letzter' : ( array( 1 => 'Erster', 'Zweiter', 'Dritter', 'Vierter', 'Fünfter', 'Sechster', 'Siebter', 'Achter', 'Neunter', 'Zehnter', 'Elfter', 'Zwölfter', 'Dreizehnter', 'Vierzehnter', 'Fünfzehnter', 'Sechzehnter', 'Siebzehnter', 'Achtzehnter', 'Neunzehnter' )[ $platz ] ?? $platz . '.' );
}

/**
 * Die Minute, mit der die Seite anfängt: die späteste, zu der Gladbach in der zweiten Hälfte am besten stand.
 * Stand Gladbach nie besser als am Ende, ist es die späteste mit dem schlechtesten Platz.
 */
function dct_abpfiff_minute( $l ) {
	$plaetze = array_column( $l['reihe'], 0 );
	$zweite  = array_slice( $plaetze, 45, 45, true );
	$ziel    = min( $zweite ) < end( $plaetze ) ? min( $zweite ) : max( $zweite );
	return max( array_keys( $zweite, $ziel, true ) ) + 1;
}

/**
 * Gladbachs Spiele: Gegner, Stand nach der Minute, Endstand, Punkte an beiden Stellen.
 */
function dct_abpfiff_spiele( $l, $minute ) {
	$aus = array();
	foreach ( $l['spiele'] as $s ) {
		$heim = DCT_VEREIN === $s['heim'];
		if ( ! $heim && DCT_VEREIN !== $s['gast'] ) {
			continue;
		}
		$da    = dct_liga_stand( $s, $minute );
		$ende  = dct_liga_stand( $s, DCT_ABPFIFF );
		$da    = $heim ? $da : array_reverse( $da );
		$ende  = $heim ? $ende : array_reverse( $ende );
		$aus[] = array( 'zeit' => $s['zeit'], 'heim' => $heim, 'gegner' => $l['vereine'][ $heim ? $s['gast'] : $s['heim'] ] ?? '', 'tore' => array_map( fn( $m ) => $heim ? $m : -$m, $s['tore'] ), 'da' => $da, 'ende' => $ende, 'mehr' => dct_punkte( ...$ende ) - dct_punkte( ...$da ) );
	}
	return $aus;
}

/**
 * Gladbachs Tore und Gegentore je Viertelstunde, dazu der Satz über die letzte.
 */
function dct_abpfiff_viertel( $l ) {
	$v = array_fill( 0, 6, array( 0, 0 ) );
	foreach ( dct_abpfiff_spiele( $l, DCT_ABPFIFF ) as $s ) {
		foreach ( $s['tore'] as $m ) {
			++$v[ min( 5, intdiv( abs( $m ) - 1, 15 ) ) ][ $m > 0 ? 0 : 1 ];
		}
	}
	$spaet = array_fill_keys( array_keys( $l['vereine'] ), 0 );
	foreach ( $l['spiele'] as $s ) {
		foreach ( $s['tore'] as $m ) {
			if ( abs( $m ) > 75 ) {
				++$spaet[ $m > 0 ? $s['gast'] : $s['heim'] ];
			}
		}
	}
	arsort( $spaet );
	$zweite = array_values( array_diff_key( $spaet, array( DCT_VEREIN => 0 ) ) )[0] ?? 0;
	return array( 'viertel' => $v, 'gegen' => array_sum( array_column( $v, 1 ) ), 'meiste' => ( $spaet[ DCT_VEREIN ] ?? 0 ) > $zweite, 'zweite' => $zweite );
}

function dct_abpfiff_seite() {
	$seite = get_page_by_path( 'abpfiff' );
	return $seite && 'publish' === get_post_status( $seite ) ? $seite : null;
}

/**
 * „Nach 77 Minuten wäre Gladbach Zehnter“
 */
function dct_abpfiff_satz( $l, $minute ) {
	$platz = $l['reihe'][ $minute - 1 ][0];
	$wort  = dct_platz_wort( $platz, count( $l['vereine'] ) );
	return DCT_ABPFIFF === $minute ? "Nach dem Abpfiff ist Gladbach $wort" : 'Nach ' . ( 1 === $minute ? 'einer Minute' : "$minute Minuten" ) . " wäre Gladbach $wort";
}

/**
 * Kachel für die Startseite: der Satz mit der auffälligsten Minute, darunter Gladbachs Platz über 90 Minuten.
 */
function dct_abpfiff_hinweis() {
	$seite = dct_abpfiff_seite();
	$l     = $seite ? dct_liga() : null;
	if ( ! $l ) {
		return '';
	}
	$m     = dct_abpfiff_minute( $l );
	$n     = count( $l['vereine'] );
	$jetzt = end( $l['reihe'] )[0];
	$link  = esc_url( get_permalink( $seite ) );
	$linie = dct_platzlinie( array_column( $l['reihe'], 0 ) );
	$weg   = array_sum( array_column( dct_abpfiff_spiele( $l, $m ), 'mehr' ) );
	$html  = '';
	foreach ( array( 1, $n ) as $p ) {
		$html .= '<span style="top:' . round( ( $p - .5 ) / $n * 100, 2 ) . '%">' . $p . '.</span>';
	}
	return '<section class="lage__teil lage__teil--dunkel" aria-labelledby="lage-minute"><h2 class="ueberschrift" id="lage-minute"><a href="' . $link . '">' . esc_html( dct_abpfiff_satz( $l, $m ) ) . '</a></h2>'
		. '<p>' . esc_html( ( $weg ? dct_abpfiff_weg( $weg ) . '. ' : '' ) . 'Die Linie zeigt Gladbachs Platz, wenn jedes Spiel nach dieser Minute zu Ende gewesen wäre.' ) . '</p>'
		. '<div class="lage__bild lage__linie" style="--n:' . DCT_ABPFIFF . ';--i:' . ( $m - 1 ) . '" role="img" aria-label="' . esc_attr( 'Zur Pause Platz ' . $l['reihe'][44][0] . ", nach $m Minuten Platz " . $l['reihe'][ $m - 1 ][0] . ", am Ende Platz $jetzt." ) . '"><div>' . $html
		. '<svg viewBox="0 0 ' . DCT_ABPFIFF . ' ' . $n . '" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path class="hilfe" d="M0 .5H91M0 ' . ( $n - .5 ) . 'H91M45 0V' . $n . '"/><path class="ist-danach" d="' . $linie . '"/></svg>'
		. '<svg class="ist-bisher" viewBox="0 0 ' . DCT_ABPFIFF . ' ' . $n . '" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="' . $linie . '"/></svg><i></i></div>'
		. '<p aria-hidden="true">' . ( $m < 24 ? '' : '<span style="--x:0">Anpfiff</span>' ) . ( abs( $m - 45 ) < 18 ? '' : '<span style="--x:45">Halbzeit</span>' ) . '<span style="--x:' . $m . '"><b>' . $m . '.</b></span></p></div>'
		. '<p class="lage__wege"><a class="knopf" href="' . $link . '">Stell die Uhr</a></p></section>';
}

/**
 * Überschrift über Gladbachs Spielen und das Feld mit den Punkten.
 */
function dct_abpfiff_weg( $mehr ) {
	$worte = 1 === abs( $mehr ) ? array( ' ging danach verloren', ' kam danach dazu' ) : array( ' gingen danach verloren', ' kamen danach dazu' );
	return $mehr ? dct_menge( abs( $mehr ), 'Punkt', 'Punkte' ) . $worte[ $mehr < 0 ? 0 : 1 ] : 'Danach blieb es bei den Punkten';
}

function dct_abpfiff_mehr( $mehr ) {
	return $mehr ? ( $mehr < 0 ? '−' : '+' ) . abs( $mehr ) : '';
}

/**
 * Die Tabelle der Saisonseite mit Schaltern: alle Spiele, zu Hause, auswärts, zur Pause, die letzten fünf.
 */
function dct_tabellen( $d ) {
	$l     = dct_liga();
	$liga  = $d['liga'] ?? 'bl1';
	$wir   = dct_platz( $d ) ? $d['tabelle'][ dct_platz( $d ) - 1 ] : null;
	$html  = '<div data-tabelle="alle">' . ( $l && $wir ? '<p class="tabellenwahl__wir" hidden>' . esc_html( 'Alle Spiele: Platz ' . dct_platz( $d ) . ', ' . dct_menge( $wir['punkte'], 'Punkt', 'Punkte' ) . ' aus ' . dct_menge( $wir['spiele'], 'Spiel', 'Spielen' ) ) . '</p>' : '' ) . dct_tabelle_html( $d, 1, 20, true ) . ( 'bl3' !== $liga ? '<p class="klein">Platz 16 spielt die Relegation, die Plätze 17 und 18 steigen ab.</p>' : '' ) . '</div>';
	$knopf = '';
	$arten = array(
		'alle'  => array( 'Alle', 'Alle Spiele' ),
		'heim'  => array( 'Heim', 'Heim, nur die Heimspiele' ),
		'aus'   => array( 'Auswärts', 'Auswärts, nur die Auswärtsspiele' ),
		'pause' => array( 'Halbzeit', 'Stand nach jeder ersten Halbzeit' ),
		'fuenf' => array( 'Letzte 5', 'Letzte 5 Spiele jedes Vereins' ),
	);
	foreach ( $l ? $arten : array() as $art => $namen ) {
		$knopf .= '<button type="button" data-art="' . $art . '" aria-pressed="' . ( 'alle' === $art ? 'true' : 'false' ) . '" aria-label="' . esc_attr( $namen[1] ) . '">' . esc_html( $namen[0] ) . '</button>';
		if ( 'alle' === $art ) {
			continue;
		}
		$tab   = dct_liga_tabelle( $l, 'pause' === $art ? 45 : DCT_ABPFIFF, 'pause' === $art ? '' : $art );
		$platz = array_search( DCT_VEREIN, array_column( $tab, 'id' ), true ) + 1;
		$wir   = $tab[ $platz - 1 ];
		$aus   = dct_menge( $wir['punkte'], 'Punkt', 'Punkte' ) . ' aus ' . dct_menge( $wir['spiele'], 'Spiel', 'Spielen' );
		$text  = array(
			'heim'  => "Zu Hause: Platz $platz, $aus",
			'aus'   => "Auswärts: Platz $platz, $aus",
			'pause' => "Wäre zur Halbzeit Schluss: Platz $platz, " . dct_menge( $wir['punkte'], 'Punkt', 'Punkte' ),
			'fuenf' => "Letzte fünf Spiele: Platz $platz, " . dct_menge( $wir['punkte'], 'Punkt', 'Punkte' ),
		)[ $art ];
		$seite = 'pause' === $art ? dct_abpfiff_seite() : null;
		$html .= '<div data-tabelle="' . $art . '" hidden><p class="tabellenwahl__wir">' . esc_html( $text ) . '</p>' . dct_tabelle_html( array( 'tabelle' => $tab ), 1, 20, true, false ) . ( $seite ? '<p class="klein"><a href="' . esc_url( get_permalink( $seite ) ) . '">Und nach jeder anderen Minute?</a></p>' : '' ) . '</div>';
	}
	return ( $knopf ? '<div class="tabellenwahl" role="group" aria-label="Tabelle" hidden>' . $knopf . '</div>' : '' ) . $html;
}
