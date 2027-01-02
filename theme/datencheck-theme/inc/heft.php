<?php
/**
 * Stadionheft: acht kleine Seiten zum nächsten Spiel auf einem Blatt A4, zum Drucken, Einschneiden und Falten.
 * Alles kommt aus den Daten, die das Theme ohnehin hat. Nach jedem Spiel steht von selbst das nächste drin.
 *
 * Alle Maße hängen an --e: ein Millimeter auf Papier, auf dem Bildschirm so groß, dass man es lesen kann.
 */
defined( 'ABSPATH' ) || exit;

function dct_heft_seite() {
	$seite = dct_seite( 'stadionheft' );
	return $seite && 'publish' === get_post_status( $seite ) ? $seite : null;
}

/**
 * Das Spiel im Heft: das nächste. Läuft es schon, bleibt es bis zum Abpfiff.
 */
function dct_heft_spiel() {
	foreach ( dct_zettel_kommende() as $s ) {
		if ( ! $s['offen'] && $s['zeit'] > time() - 2 * HOUR_IN_SECONDS ) {
			return $s;
		}
	}
	return null;
}

function dct_heft_gegner( $s ) {
	return dct_gegner_heute( dct_archiv_verein( $s['gegner'] ) ?: $s['gegner'] );
}

/**
 * Alle Pflichtspiele gegen diesen Gegner seit 1965, das älteste zuerst.
 */
function dct_heft_duelle( $s ) {
	$name   = dct_heft_gegner( $s );
	$spiele = array_filter( array_merge( dct_alle_spiele(), dct_pokal() ), fn( $x ) => ( $x['zaehlt'] ?? true ) && dct_gegner_heute( $x['gegner'] ) === $name );
	usort( $spiele, fn( $a, $b ) => $a['datum'] <=> $b['datum'] );
	return $spiele;
}

/**
 * Das Duell für die Seite „Damals“: der höchste Sieg am selben Ort, sonst der höchste überhaupt, sonst das letzte Spiel.
 */
function dct_heft_damals( $s, $duelle ) {
	$siege = array_values( array_filter( $duelle, fn( $x ) => $x['tore'] > $x['gegen'] && $x['sicher'] ) );
	$dort  = array_values( array_filter( $siege, fn( $x ) => (bool) $x['heim'] === (bool) $s['heim'] ) );
	$wahl  = $dort ? $dort : ( $siege ? $siege : array_slice( $duelle, -1 ) );
	usort( $wahl, fn( $a, $b ) => array( $b['tore'] - $b['gegen'], $b['tore'], $b['datum'] ) <=> array( $a['tore'] - $a['gegen'], $a['tore'], $a['datum'] ) );
	return $wahl[0] ?? null;
}

/**
 * Seite 1: Titel. Jeder Name steht so groß, wie die Spalte es hergibt, dafür zählt --z seine Buchstaben.
 */
function dct_heft_titel( $s ) {
	$teams = $s['heim'] ? array( 'Gladbach', $s['gegner'] ) : array( $s['gegner'], 'Gladbach' );
	$name  = fn( $n ) => '<span style="--z:' . max( 5, mb_strlen( $n ) ) . '">' . esc_html( $n ) . '</span>';
	return '<p class="heft__marke">Fohlendaten <span>Das Stadionheft</span></p>'
		. '<h2>' . $name( $teams[0] ) . ' <small>gegen</small> ' . $name( $teams[1] ) . '</h2>'
		. '<p class="heft__wann">' . esc_html( wp_date( 'l, j. F Y', $s['zeit'] ) ) . '<br>' . esc_html( wp_date( 'G:i', $s['zeit'] ) . "\u{a0}Uhr, " . dct_spielort( $s ) ) . '</p>'
		. '<p class="heft__nummer">' . ( $s['pokal'] ? '<small>DFB-Pokal<br>' . esc_html( $s['runde'] ) . '</small>' : '<b>' . (int) $s['nummer'] . '.</b> <small>Spieltag</small>' ) . '</p>';
}

/**
 * Seite 2: ein Ausschnitt der Tabelle und die letzten fünf Spiele beider Mannschaften.
 */
function dct_heft_lage( $s ) {
	$tab   = dct_tabelle_da( dct_saison() ) ? dct_saison()['tabelle'] : array();
	$ids   = array_column( $tab, 'id' );
	$wir   = array_search( DCT_VEREIN, $ids, true );
	$die   = array_search( (int) $s['gegner_id'], $ids, true );
	$html  = '';
	$titel = 'Vor dem Anpfiff';
	if ( false !== $wir ) {
		$titel = 'Gladbach ist ' . dct_platz_wort( $wir + 1, count( $tab ) );
		$ab    = max( 0, min( $wir - 1, count( $tab ) - 4 ) );
		$zeigt = array_unique( array_merge( false === $die ? array() : array( $die ), range( $ab, min( $ab + 3, count( $tab ) - 1 ) ) ) );
		sort( $zeigt );
		$vor = null;
		foreach ( $zeigt as $i ) {
			$z     = $tab[ $i ];
			$html .= '<tr class="' . ( $i === $wir ? 'ist-wir' : ( $i === $die ? 'ist-die' : '' ) ) . ( null !== $vor && $i > $vor + 1 ? ' ist-luecke' : '' ) . '"><td>' . ( $i + 1 ) . '</td><th scope="row">' . esc_html( $z['name'] ) . '</th><td>' . (int) $z['tore'] . ':' . (int) $z['gegen'] . '</td><td><b>' . (int) $z['punkte'] . '</b></td></tr>';
			$vor   = $i;
		}
		$html = '<table class="heft__tabelle"><thead><tr><th scope="col"><abbr title="Platz" aria-hidden="true">Pl.</abbr><span class="screen-reader-text">Platz</span></th><th scope="col">Verein</th><th scope="col">Tore</th><th scope="col"><abbr title="Punkte" aria-hidden="true">Pkt.</abbr><span class="screen-reader-text">Punkte</span></th></tr></thead><tbody>' . $html . '</tbody></table>';
	}
	$l = dct_liga();
	foreach ( $l ? array( 'Gladbach' => DCT_VEREIN, $s['gegner'] => (int) $s['gegner_id'] ) : array() as $wer => $id ) {
		$reihe = '';
		foreach ( array_reverse( array_slice( dct_vorschau_spiele( $id, $l ), 0, 5 ) ) as $x ) {
			$art    = array( 'n', 'u', 's' )[ ( $x['stand'][0] <=> $x['stand'][1] ) + 1 ];
			// „gegen den HSV“ bräuchte hier drei Zeilen, dann passt die Seite nicht mehr.
			$reihe .= '<li class="ist-' . $art . '"><b>' . (int) $x['stand'][0] . ':' . (int) $x['stand'][1] . '</b> <small>' . esc_html( str_replace( ' den ', ' ', dct_gegen( $x ) ) ) . '</small></li>';
		}
		$html .= $reihe ? '<div class="heft__form' . ( DCT_VEREIN === $id ? ' ist-wir' : '' ) . '"><h3>' . esc_html( $wer ) . ' zuletzt' . ( DCT_VEREIN === $id ? ' <small>rechts das jüngste Spiel</small>' : ' <small>schwarz Sieg, weiß Niederlage</small>' ) . '</h3><ol>' . $reihe . '</ol></div>' : '';
	}
	// Vor dem ersten Spieltag gibt es weder Tabelle noch Ergebnisse.
	return $html ? '<h2>' . esc_html( $titel ) . '</h2>' . $html : '<h2>Notizen</h2><p class="heft__satz">Hier ist Platz für alles, was dir vor dem Anpfiff auffällt.</p><p class="heft__zeilen" aria-hidden="true">' . str_repeat( '<i></i>', 9 ) . '</p>';
}

/**
 * Seite 3 im Pokal und solange noch nichts zu vergleichen ist: Gladbachs Endspiele.
 */
function dct_heft_endspiele() {
	$spiele = array_filter( dct_pokal_endspiele(), fn( $e ) => 'DFB-Pokal' === $e[1] );
	$siege  = count( array_filter( array_column( $spiele, 2 ) ) );
	$liste  = implode( '', array_map( fn( $e ) => '<li class="' . ( $e[2] ? 'ist-s' : 'ist-n' ) . '"><b>' . (int) $e[0] . '</b> <span>' . ( $e[2] ? 'Gewonnen' : 'Verloren' ) . '<br>' . esc_html( $e[3] ) . '</span></li>', $spiele ) );
	return '<h2>' . esc_html( dct_mal( $siege, true ) . ' Pokalsieger' ) . '</h2><p class="heft__satz">So gingen Gladbachs Endspiele im DFB-Pokal aus.</p><ul class="heft__finale">' . $liste . '</ul>';
}

/**
 * Seite 3: Chancen und Vergleich.
 */
function dct_heft_chancen( $s ) {
	if ( $s['pokal'] ) {
		return dct_heft_endspiele();
	}
	$c    = dct_vorschau_chancen( $s );
	$l    = dct_liga();
	$kurz = array( 'Punkte aus den letzten fünf Spielen' => 'Punkte aus fünf Spielen', 'Minuten in Führung je Spiel' => 'Minuten in Führung' );
	$html = '<h2>' . esc_html( $c ? $c['chancen'][0] . "\u{a0}Prozent Siegchance" : 'Der Vergleich' ) . '</h2>' . ( $c ? dct_chancen_html( $c['chancen'] ) : '' );
	$zeil = '';
	foreach ( $l ? dct_vorschau_vergleich( $s, $l ) : array() as $v ) {
		if ( 'Tabellenplatz' === $v[0] ) {
			continue; // steht schon auf der Seite davor
		}
		$wort  = str_starts_with( $v[0], 'Punkte je Spiel, ' ) ? ( $s['heim'] ? 'Punkte zu Hause / auswärts' : 'Punkte auswärts / zu Hause' ) : ( $kurz[ $v[0] ] ?? $v[0] );
		$werte = $s['heim'] ? array( $v[1], $v[2] ) : array( $v[2], $v[1] );
		$vorn  = null === $v[3] ? null : ( $s['heim'] ? $v[3] : 1 - $v[3] );
		$zeil .= '<tr><td' . ( 0 === $vorn ? ' class="ist-besser ist-wir"' : '' ) . '>' . esc_html( $werte[0] ) . '</td><th scope="row">' . esc_html( $wort ) . '</th><td' . ( 1 === $vorn ? ' class="ist-besser"' : '' ) . '>' . esc_html( $werte[1] ) . '</td></tr>';
	}
	if ( $zeil ) {
		$html .= '<table class="heft__vergleich"><thead><tr><th scope="col" class="ist-wir">Gladbach</th><th><span class="screen-reader-text">Wert</span></th><th scope="col">' . esc_html( $s['gegner'] ) . '</th></tr></thead><tbody>' . $zeil . '</tbody></table>';
	}
	if ( ! $c && ! $zeil ) {
		return dct_heft_endspiele();
	}
	if ( $c && $c['ab'] && $c['jetzt'] >= .03 ) {
		$html .= '<p class="heft__satz">Direkter Abstieg: jetzt <b>' . esc_html( dct_hundert( $c['jetzt'] ) ) . '</b>, nach einem Sieg <b>' . esc_html( dct_hundert( $c['ab'][0] ) ) . '</b>, nach einer Niederlage <b>' . esc_html( dct_hundert( $c['ab'][2] ) ) . '</b> von 100.</p>';
	}
	return $html;
}

/**
 * Seite 4: jedes Duell als Kästchen, das älteste oben links.
 */
function dct_heft_duellfeld( $s, $duelle ) {
	$n    = count( $duelle );
	$name = dct_gegner_den( dct_heft_gegner( $s ) );
	if ( ! $n ) {
		return '<h2>Zum ersten Mal gegen ' . esc_html( $name ) . '</h2><p class="heft__satz">Seit dem Aufstieg 1965 gab es dieses Spiel noch nie. Hier ist Platz für das erste.</p>';
	}
	$zahl = array( 's' => 0, 'u' => 0, 'n' => 0 );
	$feld = '';
	foreach ( $duelle as $x ) {
		$art = dct_duell_art( $x );
		++$zahl[ $art ];
		$feld .= '<i class="ist-' . $art . '"></i>';
	}
	// Das Feld ist 62 Einheiten breit und höchstens 54 hoch. Gesucht ist die kleinste Spaltenzahl, bei der alle Zeilen hineinpassen.
	$spalten = 3;
	while ( ceil( $n / $spalten ) / $spalten > 54 / 62 ) {
		++$spalten;
	}
	$worte = array( 's' => array( 'Sieg', 'Siege' ), 'u' => array( 'Remis', 'Remis' ), 'n' => array( 'Niederlage', 'Niederlagen' ) );
	$text  = '';
	foreach ( $zahl as $art => $z ) {
		$text .= '<li class="ist-' . $art . '"><b>' . $z . '</b> ' . $worte[ $art ][ 1 === $z ? 0 : 1 ] . '</li>';
	}
	return '<h2>' . esc_html( 1 === $n ? 'Erst ein Duell' : "$n-mal gegen $name" ) . '</h2><ul class="heft__bilanz">' . $text . '</ul><div class="heft__duelle" style="--s:' . $spalten . '" aria-hidden="true">' . $feld . '</div>'
		. '<p class="heft__klein heft__jahre"><span>' . esc_html( wp_date( 'Y', $duelle[0]['datum'] ) ) . '</span><span>jedes Kästchen ein Spiel, mit Pokal</span><span>' . esc_html( wp_date( 'Y', $duelle[ $n - 1 ]['datum'] ) ) . '</span></p>';
}

/**
 * Seite 5: das schönste Duell von früher.
 */
function dct_heft_frueher( $s, $duelle ) {
	$x = dct_heft_damals( $s, $duelle );
	if ( ! $x ) {
		return '<h2>Platz für deine Karte</h2><p class="heft__satz">Gegen diesen Gegner gibt es noch nichts zu erzählen. Kleb hier dein Ticket ein.</p><div class="heft__karte" aria-hidden="true"></div>';
	}
	$pokal = isset( $x['wett'] );
	$wer   = dct_archiv_wer( $x );
	$hier  = (bool) $x['heim'] === (bool) $s['heim'];
	$sieg  = $x['tore'] > $x['gegen'];
	$art   = ( $sieg ? 'Der höchste ' . ( $hier ? ( $s['heim'] ? 'Heimsieg' : 'Auswärtssieg' ) : 'Sieg' ) : 'Das letzte Duell' );
	$auch  = $sieg ? array_values( array_filter( $duelle, fn( $y ) => $y !== $x && $y['sicher'] && $y['tore'] === $x['tore'] && $y['gegen'] === $x['gegen'] && ( ! $hier || (bool) $y['heim'] === (bool) $s['heim'] ) ) ) : array();
	$auch  = $auch ? 'Genauso hoch: ' . ( count( $auch ) > 1 ? 'noch ' . dct_mal( count( $auch ) ) . ', davor zuletzt am ' : '' ) . wp_date( 'j. F Y', end( $auch )['datum'] ) : '';
	$html  = '<h2>' . esc_html( $art ) . '</h2><p class="heft__stand" style="--z:' . strlen( $x['tore'] . ':' . $x['gegen'] ) . '">' . (int) $x['tore'] . ':' . (int) $x['gegen'] . '</p>'
		. '<p class="heft__satz"><b>' . esc_html( wp_date( $x['sicher'] ? 'j. F Y' : 'F Y', $x['datum'] ) . ( $pokal ? ', ' . dct_pokal_name( $x['wett'] ) : '' ) ) . '</b>' . ( $wer ? '<br>' . esc_html( $wer ) : '' ) . ( $auch ? '<br>' . esc_html( $auch ) : '' ) . '</p>';
	if ( ! $s['pokal'] ) {
		$satz  = dct_vorschau_satz( $s );
		$html .= '<p class="heft__satz ist-unten">' . esc_html( $sieg && str_contains( $satz, wp_date( 'j. F Y', $x['datum'] ) ) ? 'Das war zugleich der letzte ' . ( $s['heim'] ? 'Heimsieg' : 'Auswärtssieg' ) . ' gegen ' . dct_gegner_den( dct_heft_gegner( $s ) ) . '.' : $satz ) . '</p>';
	}
	return $html;
}

/**
 * Seite 6: ein leeres Feld für die eigene Elf, darunter der Kader zum Abschreiben.
 */
function dct_heft_elf() {
	$feld = '';
	$form = dct_formationen();
	foreach ( reset( $form ) as $p ) {
		$feld .= '<i style="left:' . (int) $p[1] . '%;top:' . (int) $p[2] . '%"></i>';
	}
	$leute = array_filter( dct_spieler_daten()['spieler'], fn( $p ) => $p['nr'] );
	usort( $leute, fn( $a, $b ) => $a['nr'] <=> $b['nr'] );
	$liste = implode( '', array_map( fn( $p ) => '<li><b>' . (int) $p['nr'] . '</b> ' . esc_html( dct_spieler_nachname( $p ) ) . '</li>', $leute ) );
	return '<h2>Deine Elf</h2><div class="heft__feld" aria-hidden="true">' . $feld . '</div>' . ( $liste ? '<ul class="heft__kader">' . $liste . '</ul>' : '' );
}

/**
 * Seite 7: zum Mitschreiben. Vorleseprogramme erfahren, was hier Platz hat, die leeren Zeilen selbst sagen nichts.
 */
function dct_heft_zettel( $s ) {
	$stand = fn( $wort ) => '<li><span>' . $wort . '</span><i></i><b>:</b><i></i></li>';
	return '<h2>Zum Mitschreiben</h2><ul class="heft__tipp">' . $stand( 'Dein Tipp' ) . $stand( 'Halbzeit' ) . $stand( 'Endstand' ) . '</ul>'
		. '<div aria-hidden="true"><p class="heft__kopf"><span>Minute</span><span>Tor</span><span>Stand</span></p><p class="heft__zeilen">' . str_repeat( '<i></i>', 6 ) . '</p>'
		. '<p class="heft__kopf heft__kopf--striche"><span>Strichliste</span><span>Gladbach</span><span>' . esc_html( $s['gegner'] ) . '</span></p>'
		. '<ul class="heft__striche"><li>Chancen</li><li>Ecken</li><li>Gelb</li></ul></div>'
		. '<p class="screen-reader-text">Platz für die Tore mit Minute und Stand und für eine Strichliste mit Chancen, Ecken und Gelben Karten.</p>';
}

/**
 * Seite 8: ein Rätsel, die Lösung steht auf dem Kopf.
 */
function dct_heft_rueckseite( $s ) {
	$jahre = dct_raetsel_jahre();
	$html  = '';
	if ( $jahre ) {
		$jahr = $jahre[ hexdec( substr( md5( 'heft ' . $s['id'] ), 0, 6 ) ) % count( $jahre ) ];
		$z    = dct_spielzeit( $jahr );
		if ( $z && $z['plaetze'] ) {
			$n    = count( $z['plaetze'] );
			$html = '<h2>Welche Saison war das?</h2><p class="heft__satz">So stand Gladbach nach jedem der ' . $n . ' Spiele, oben ist Platz 1.</p>'
				. '<div class="heft__linie" aria-hidden="true"><svg viewBox="0 0 ' . $n . ' ' . (int) $z['vereine'] . '" preserveAspectRatio="none" focusable="false"><path d="' . dct_platzlinie( $z['plaetze'] ) . '"/></svg></div>'
				. '<p class="heft__loesung">' . esc_html( 'Es war ' . dct_zeit_name( $jahr ) . ', am Ende ' . ( 1 === $z['platz'] ? 'Meister' : 'Platz ' . $z['platz'] ) . '.' ) . '</p>';
		}
	}
	return $html . '<p class="heft__adresse">fohlendaten.de</p><p class="heft__klein">Unabhängiger Fanblog, nicht verbunden mit Borussia Mönchengladbach. Daten: OpenLigaDB (ODbL 1.0), RSSSF, Wikipedia, borussia.de (Kader), eigene Rechnung. Stand: ' . esc_html( wp_date( 'j. F Y', min( time(), dct_saison_stand_zeit() ) ) ) . '.</p>';
}

/**
 * Die acht Seiten in Lesereihenfolge: array( Klasse, Inhalt ).
 */
function dct_heft_seiten( $s ) {
	$duelle = dct_heft_duelle( $s );
	return array(
		array( 'titel', dct_heft_titel( $s ) ),
		array( 'lage', dct_heft_lage( $s ) ),
		array( 'chancen', dct_heft_chancen( $s ) ),
		array( 'gegen', dct_heft_duellfeld( $s, $duelle ) ),
		array( 'damals', dct_heft_frueher( $s, $duelle ) ),
		array( 'elf', dct_heft_elf() ),
		array( 'zettel', dct_heft_zettel( $s ) ),
		array( 'rueck', dct_heft_rueckseite( $s ) ),
	);
}

/**
 * Die Handgriffe vom Blatt zum Heft: array( Überschrift, Text, Zeichnung ). Feld 120 mal 84.
 */
function dct_heft_schritte() {
	$blatt = fn( $x, $y, $b, $h ) => '<rect class="papier" x="' . $x . '" y="' . $y . '" width="' . $b . '" height="' . $h . '"/>';
	return array(
		array( 'Acht Felder', 'Das Blatt dreimal in der Mitte falten und wieder aufklappen.', $blatt( 12, 8, 96, 68 ) . '<path class="falz" d="M36 8V76M60 8V76M84 8V76M12 42H108"/>' ),
		array( 'Einschneiden', "Die kurzen Seiten aufeinander\u{ad}legen. Vom Falz aus an der gestrichelten Linie bis zur Mitte schneiden.", $blatt( 36, 8, 48, 68 ) . '<path class="falz" d="M60 8V76M60 42H84"/><path class="schnitt" d="M36 42H60"/><g class="schere"><circle cx="17" cy="36" r="4.5"/><circle cx="17" cy="48" r="4.5"/><path d="M21 38L38 46M21 46L38 38"/></g>' ),
		array( 'Längs falten', "Aufklappen und die langen Seiten aufeinander\u{ad}legen, das Gedruckte nach außen.", $blatt( 12, 40, 96, 34 ) . '<path class="papier" d="M12 40L18 18H102L108 40Z"/><path class="falz" d="M36 40V74M84 40V74"/><path class="schnitt" d="M36 40H84"/>' ),
		array( "Zusammen\u{ad}schieben", 'An beiden Enden anfassen und zur Mitte schieben, bis von oben ein Kreuz zu sehen ist.', '<path class="kante" d="M14 42H42L60 20L78 42H106M42 42L60 64L78 42"/><path class="pfeile" d="M16 60H34M28 54L34 60L28 66M104 60H86M92 54L86 60L92 66"/>' ),
		array( 'Umlegen', 'Alle Seiten in eine Richtung klappen, der Titel kommt nach vorn. Fertig.', '<path class="papier" d="M44 14L78 8V70L44 76Z"/><path class="papier papier--gruen" d="M40 14H74V76H40Z"/><path class="falz falz--weiss" d="M46 24H68M46 32H62"/>' ),
	);
}

/**
 * Hinweis auf das Heft bei dem Spiel, das drinsteht. Sonst leer.
 */
function dct_heft_link( $zeit, $text = 'Stadionheft zum Falten' ) {
	$seite = dct_heft_seite();
	$s     = $seite ? dct_heft_spiel() : null;
	return $s && $s['zeit'] === $zeit ? '<p><a class="pfeil" href="' . esc_url( get_permalink( $seite ) ) . '">' . esc_html( $text ) . '</a></p>' : '';
}

/** Kachel zum Stöbern: das aufgeklappte Blatt mit seinen acht Feldern. Feld 160 mal 90. */
function dct_heft_kachel() {
	$svg = '';
	for ( $i = 0; $i < 8; $i++ ) {
		$x    = $i % 4 * 40;
		$y    = intdiv( $i, 4 ) * 45;
		$svg .= '<rect class="' . ( 7 === $i ? 'ist-s' : 'ist-weiss' ) . '" x="' . $x . '" y="' . $y . '" width="38" height="43"/>';
	}
	return '<svg class="silhouette" viewBox="0 0 158 88" aria-hidden="true" focusable="false">' . $svg . '</svg>';
}
