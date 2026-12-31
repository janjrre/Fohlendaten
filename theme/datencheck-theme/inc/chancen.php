<?php
/**
 * „Gladbachs größte Überraschungen“: Wie standen die Chancen vor jedem Bundesligaspiel seit 1965, und was wurde daraus?
 *
 * Bis zur vorigen Saison stehen die Chancen in daten/chancen.json (werkzeuge/chancen.py und .php). Die laufende Saison rechnet
 * die Website selbst, mit demselben Code und demselben Wissen: den Toren bis zum Tag vor dem Spiel.
 */
defined( 'ABSPATH' ) || exit;

function dct_chancen_datei() {
	static $d = null;
	$d = $d ?? ( wp_json_file_decode( get_template_directory() . '/daten/chancen.json', array( 'associative' => true ) ) ?: array( 'spiele' => array(), 'liga' => 0, 'stufen' => array() ) );
	return $d;
}

/**
 * Sieg und Niederlage in Promille für Gladbachs gespielte Ligaspiele der laufenden Saison, das älteste zuerst.
 */
function dct_chancen_laufend( $jahr ) {
	$l     = dct_liga();
	$basis = get_option( 'dct_prognose_basis' );
	if ( ! $l || $l['jahr'] !== $jahr || count( $l['vereine'] ) !== 18 || ! is_array( $basis ) || ( $basis['jahr'] ?? 0 ) !== $jahr ) {
		return array();
	}
	$spiele = array_map( fn( $s ) => array( $s['heim'], $s['gast'], ...dct_liga_stand( $s, DCT_ABPFIFF ), wp_date( 'Ymd', $s['zeit'] ) ), $l['spiele'] );
	$spur   = md5( wp_json_encode( array( DCT_VERSION, $spiele, $basis['schnitt'] ) ) );
	$da     = get_transient( 'dct_chancen' );
	if ( is_array( $da ) && $da[0] === $spur ) {
		return $da[1];
	}
	$ids = array_map( 'intval', array_keys( $l['vereine'] ) );
	sort( $ids );
	$aus = array();
	foreach ( $spiele as $s ) {
		if ( DCT_VEREIN !== $s[0] && DCT_VEREIN !== $s[1] ) {
			continue;
		}
		$tore  = dct_prognose_tore( $ids, array_values( array_filter( $spiele, fn( $x ) => $x[4] < $s[4] ) ), array( $s ), $basis );
		$c     = dct_spiel_chancen( ...$tore[0] );
		$heim  = DCT_VEREIN === $s[0];
		$aus[] = array( (int) round( 1000 * $c[ $heim ? 0 : 2 ] ), (int) round( 1000 * $c[ $heim ? 2 : 0 ] ) );
	}
	set_transient( 'dct_chancen', array( $spur, $aus ), DAY_IN_SECONDS );
	return $aus;
}

/**
 * Alle Bundesligaspiele, zu denen es Chancen gibt, das älteste zuerst. Zu den Feldern aus dct_trainer_spiele() kommen „sieg“,
 * „remis“ und „nieder“ in Promille, „prozent“ (die drei gerundet, zusammen 100) und „aus“ (s, u oder n).
 */
function dct_chancen() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus   = array();
	$jahre = array();
	foreach ( dct_trainer_spiele() as $s ) {
		if ( 1 !== $s['liga'] ) {
			continue;
		}
		$jahre[ $s['saison'] ] ??= dct_chancen_datei()['spiele'][ $s['saison'] ] ?? dct_chancen_laufend( $s['saison'] );
		$c = $jahre[ $s['saison'] ][ $s['stelle'] ] ?? null;
		if ( ! $c ) {
			continue;
		}
		$sieg   = (int) round( $c[0] / 10 );
		$nieder = (int) round( $c[1] / 10 );
		$aus[]  = $s + array( 'sieg' => $c[0], 'remis' => 1000 - $c[0] - $c[1], 'nieder' => $c[1], 'prozent' => array( $sieg, 100 - $sieg - $nieder, $nieder ), 'aus' => 'nus'[ 0 === $s['punkte'] ? 0 : ( 1 === $s['punkte'] ? 1 : 2 ) ] );
	}
	return $aus;
}

/** Das 0:2 gegen Bremen 1971 kam vom Sportgericht, nicht vom Platz. Im Archiv steht dann der Grund statt der Torschützen. */
function dct_chancen_gewertet( $s ) {
	return ! empty( $s['schuetzen'] ) && ! preg_match( '/\d/', $s['schuetzen'] );
}

/** Die unwahrscheinlichsten Siege („s“) oder Niederlagen („n“). Bei gleicher Chance das jüngere Spiel zuerst. */
function dct_chancen_liste( $aus, $anzahl ) {
	$feld  = 's' === $aus ? 'sieg' : 'nieder';
	$liste = array_filter( dct_chancen(), fn( $s ) => $s['aus'] === $aus && ! dct_chancen_gewertet( $s ) );
	usort( $liste, fn( $a, $b ) => array( $a[ $feld ], $b['datum'] ) <=> array( $b[ $feld ], $a['datum'] ) );
	return array_slice( $liste, 0, $anzahl );
}

/** „7. Januar 2022“, ohne den Tag, wenn die Quellen sich dabei nicht einig sind. */
function dct_chancen_tag( $s ) {
	return wp_date( $s['sicher'] ? 'j. F Y' : 'F Y', $s['datum'] );
}

/** Die Säulen: Siegchance in Prozent => Spiele. Leere Säulen dazwischen bleiben stehen, am Rand geht es bis zum nächsten Fünfer. */
function dct_chancen_saeulen() {
	$aus = array();
	foreach ( dct_chancen() as $s ) {
		$aus[ $s['prozent'][0] ][] = $s;
	}
	if ( ! $aus ) {
		return array();
	}
	$voll = array();
	for ( $p = 5 * intdiv( min( array_keys( $aus ) ), 5 ), $bis = 5 * (int) ceil( max( array_keys( $aus ) ) / 5 ); $p <= $bis; $p++ ) {
		$voll[ $p ] = $aus[ $p ] ?? array();
	}
	return $voll;
}

/** Siege, Remis und Niederlagen einer Säule. */
function dct_chancen_bilanz( $spiele ) {
	$n = array_count_values( array_column( $spiele, 'aus' ) );
	return array( $n['s'] ?? 0, $n['u'] ?? 0, $n['n'] ?? 0 );
}

/** „17 Spiele: 2 Siege, 1 Remis, 14 Niederlagen“ */
function dct_chancen_satz( $spiele ) {
	list( $s, $u, $n ) = dct_chancen_bilanz( $spiele );
	return $spiele ? dct_menge( count( $spiele ), 'Spiel', 'Spiele' ) . ': ' . implode( ', ', array_filter( array( $s ? dct_menge( $s, 'Sieg', 'Siege' ) : 'kein Sieg', $u ? $u . ' Remis' : '', $n ? dct_menge( $n, 'Niederlage', 'Niederlagen' ) : '' ) ) ) : 'So standen die Chancen noch nie';
}

/**
 * Was in einer Säule gegen die Rechnung lief: unter 50 Prozent die Siege, dann die Remis, darüber die Niederlagen, dann die Remis.
 * Innerhalb davon das höchste Ergebnis zuerst, bei gleichem Abstand das jüngere.
 */
function dct_chancen_gegen( $prozent, $spiele ) {
	$seite = $prozent < 50 ? 1 : -1;
	$liste = array_values( array_filter( $spiele, fn( $s ) => $seite * ( $s['tore'] - $s['gegen'] ) >= 0 ) );
	usort( $liste, fn( $a, $b ) => array( $seite * ( $b['tore'] - $b['gegen'] ), $b['datum'] ) <=> array( $seite * ( $a['tore'] - $a['gegen'] ), $a['datum'] ) );
	return $liste;
}

function dct_chancen_trotz( $prozent ) {
	return $prozent < 50 ? 'Trotzdem nicht verloren' : 'Trotzdem nicht gewonnen';
}

/**
 * Punkte je Saison, überall drei für einen Sieg: Jahr => array( Spiele, erwartet, geholt ). Oder je Trainer, wenn $nach „trainer“ ist.
 */
function dct_chancen_saisons( $nach = 'saison' ) {
	static $fertig = array();
	if ( isset( $fertig[ $nach ] ) ) {
		return $fertig[ $nach ];
	}
	$aus = array();
	foreach ( dct_chancen() as $s ) {
		$z    = &$aus[ $s[ $nach ] ];
		$z    = $z ?? array( 0, 0, 0 );
		$z[0] += 1;
		$z[1] += ( 3 * $s['sieg'] + $s['remis'] ) / 1000;
		$z[2] += $s['punkte'];
		unset( $z );
	}
	$fertig[ $nach ] = $aus;
	return $aus;
}

/**
 * Für die Seite einer Spielzeit: der Sieg mit der kleinsten Chance und die Punkte über oder unter der Erwartung, wenn es drei
 * oder mehr sind. Jeweils array( Zahl, Überschrift, Text ).
 */
function dct_chancen_spielzeit( $jahr ) {
	$aus   = array();
	$siege = array_filter( dct_chancen(), fn( $s ) => $s['saison'] === $jahr && 's' === $s['aus'] );
	usort( $siege, fn( $a, $b ) => $a['sieg'] <=> $b['sieg'] );
	if ( $siege && $siege[0]['prozent'][0] < 34 ) {
		$aus[] = array( $siege[0]['prozent'][0] . "\u{a0}%", 'Kleinste Chance, trotzdem gewonnen', $siege[0]['tore'] . ':' . $siege[0]['gegen'] . ' ' . dct_gegen( $siege[0] ) . ', ' . dct_chancen_tag( $siege[0] ) );
	}
	$z = dct_chancen_saisons()[ $jahr ] ?? null;
	$n = $z ? (int) round( $z[2] - $z[1] ) : 0;
	if ( abs( $n ) > 2 ) {
		$aus[] = array( dct_chancen_plus( $n ), 'Punkte ' . ( $n > 0 ? 'mehr' : 'weniger' ) . ' als erwartet', $z[2] . ' statt ' . ( $z[2] - $n ) . ', gemessen an den Chancen vor jedem Spiel' . ( $jahr < 1995 ? ', mit drei Punkten je Sieg' : '' ) );
	}
	return $aus;
}

/** Für die Seite eines Trainers: geholt und erwartet, ab zehn Bundesligaspielen. Null, wenn es weniger sind. */
function dct_chancen_trainer( $nummern ) {
	$z = array( 0, 0, 0 );
	foreach ( array_intersect_key( dct_chancen_saisons( 'trainer' ), array_flip( $nummern ) ) as $t ) {
		$z = array( $z[0] + $t[0], $z[1] + $t[1], $z[2] + $t[2] );
	}
	$n = (int) round( $z[2] - $z[1] );
	return $z[0] > 9 ? $z[2] . ' Punkte aus ' . $z[0] . ' Bundesligaspielen, ' . ( $n ? ( 1 === abs( $n ) ? 'einer' : abs( $n ) ) . ( $n > 0 ? ' mehr' : ' weniger' ) . ' als nach den Chancen vor jedem Spiel zu erwarten' : 'genau so viele wie nach den Chancen vor jedem Spiel zu erwarten' ) : null;
}

/** „+17“, „−3“ oder „0“ */
function dct_chancen_plus( $wert ) {
	$n = (int) round( $wert );
	return ( $n > 0 ? '+' : ( $n < 0 ? '−' : '' ) ) . abs( $n );
}

/**
 * Das nächste Ligaspiel mit seinen Chancen und dem, was bei so wenig oder weniger bisher herauskam. Null, wenn keins ansteht.
 */
function dct_chancen_naechstes() {
	foreach ( dct_zettel_kommende() as $s ) {
		$c = $s['pokal'] || ! empty( $s['offen'] ) || $s['zeit'] < time() ? null : dct_vorschau_chancen( $s );
		if ( $c ) {
			$p    = $c['chancen'][0];
			$gleich = array_filter( dct_chancen(), fn( $x ) => $p < 50 ? $x['prozent'][0] <= $p : $x['prozent'][0] >= $p );
			return array( 'spiel' => $s, 'prozent' => $p, 'spiele' => count( $gleich ), 'siege' => dct_chancen_bilanz( $gleich )[0] );
		}
	}
	return null;
}

/* ---------- HTML ---------- */

/** Eine Zeile in „Da rechnete keiner mit“ und „Das hätte reichen müssen“. */
function dct_chancen_zeile( $s ) {
	$url  = dct_zettel_am( $s['datum'] );
	$text = esc_html( $s['tore'] . ':' . $s['gegen'] . ' ' . dct_gegen( $s ) );
	$feld = array_combine( array( 's', 'u', 'n' ), $s['prozent'] );
	$html = '';
	foreach ( $feld as $k => $p ) {
		$html .= '<i class="ist-' . $k . ( $k === $s['aus'] ? ' ist-so' : '' ) . '" style="flex-grow:' . (int) $p . '"></i>';
	}
	return '<li><b>' . (int) $feld[ $s['aus'] ] . '<small> %</small></b><div><h3>' . ( $url ? '<a href="' . esc_url( $url ) . '">' . $text . '</a>' : $text ) . '</h3><p>' . esc_html( dct_chancen_tag( $s ) . ( isset( dct_trainer_liste()[ $s['trainer'] ] ) ? ', unter ' . dct_trainer_liste()[ $s['trainer'] ][1] : '' ) ) . '</p><p class="chance__balken" aria-hidden="true">' . $html . '</p></div></li>';
}

/** Ein Feld aus Kästchen: je Säule unten die Siege, darüber die Remis, oben die Niederlagen. */
function dct_chancen_feld( $saeulen, $wahl ) {
	$html = '';
	foreach ( $saeulen as $p => $spiele ) {
		list( $s, $u, $n ) = dct_chancen_bilanz( $spiele );
		$html .= '<i style="--s:' . $s . ';--u:' . ( $s + $u ) . ';--n:' . ( $s + $u + $n ) . '"' . ( $p === $wahl ? ' class="ist-da"' : '' ) . '></i>';
	}
	return $html;
}

/** Die Siege oder Niederlagen einer Säule als Text mit Links. */
function dct_chancen_wer( $prozent, $spiele, $zeigen = 4 ) {
	$liste = dct_chancen_gegen( $prozent, $spiele );
	$html  = '';
	foreach ( array_slice( $liste, 0, $zeigen ) as $s ) {
		$html .= '<li><a href="' . esc_url( dct_zettel_am( $s['datum'] ) ) . '">' . esc_html( $s['tore'] . ':' . $s['gegen'] . ' ' . dct_gegen( $s ) ) . '</a> ' . esc_html( wp_date( 'Y', $s['datum'] ) ) . '</li>';
	}
	return $html . ( count( $liste ) > $zeigen ? '<li>' . esc_html( 'und ' . ( 1 === count( $liste ) - $zeigen ? 'ein weiteres' : ( count( $liste ) - $zeigen ) . ' weitere' ) ) . '</li>' : '' );
}

/** Was js/chancen.js braucht: je Säule Prozent, Satz, Überschrift und die Spiele (Text, Adresse, Jahr), dazu wie viele fehlen. */
function dct_chancen_daten( $saeulen, $zeigen = 4 ) {
	$aus = array();
	foreach ( $saeulen as $p => $spiele ) {
		$liste = dct_chancen_gegen( $p, $spiele );
		$aus[] = array( $p, dct_fest( dct_chancen_satz( $spiele ) ), count( $liste ), array_map( fn( $s ) => array( dct_fest( $s['tore'] . ':' . $s['gegen'] . ' ' . dct_gegen( $s ) ), wp_make_link_relative( dct_zettel_am( $s['datum'] ) ), (int) wp_date( 'Y', $s['datum'] ) ), array_slice( $liste, 0, $zeigen ) ) );
	}
	return $aus;
}

/**
 * Jede Saison eine Säule nach oben oder unten: Punkte mehr oder weniger, als zu erwarten waren.
 */
function dct_chancen_bild( $saisons, $offen = array() ) {
	$jahre = array_keys( $saisons + $offen );
	$von   = min( $jahre );
	$n     = max( $jahre ) - $von + 1;
	$weg   = array_map( fn( $z ) => $z[2] - $z[1], $saisons );
	$jetzt = array_map( fn( $z ) => $z[2] - $z[1], $offen );
	$hoch  = max( array_map( 'abs', $weg + $jetzt ) );
	$saeule = function ( $jahr, $w ) use ( $von, $hoch ) {
		$h = round( abs( $w ) / $hoch * 100, 1 );
		return 'M' . ( ( $jahr - $von ) * 10 + 1 ) . ' 100v' . ( $w > 0 ? -$h : $h ) . 'h8V100z';
	};
	$pfad  = array( '', '' );
	$dazu  = '';
	foreach ( $weg as $jahr => $w ) {
		$pfad[ $w > 0 ? 0 : 1 ] .= $saeule( $jahr, $w );
	}
	foreach ( $jetzt as $jahr => $w ) {
		$dazu .= '<path class="ist-offen ' . ( $w > 0 ? 'ist-s' : 'ist-n' ) . '" d="' . $saeule( $jahr, $w ) . '"/>';
	}
	$oben  = array_keys( $weg, max( $weg ), true )[0];
	$unten = array_keys( $weg, min( $weg ), true )[0];
	$marke = fn( $jahr, $wort ) => '<span class="ueber__marke ' . $wort . ( ( $jahr - $von ) / $n > .6 ? ' ist-links' : '' ) . '" style="--x:' . round( ( $jahr - $von + ( ( $jahr - $von ) / $n > .6 ? 0 : 1 ) ) / $n * 100, 2 ) . '%;--y:' . round( .5 - $weg[ $jahr ] / $hoch / 2, 3 ) . '"><b>' . dct_chancen_plus( $weg[ $jahr ] ) . '</b> ' . esc_html( dct_zeit_name( $jahr ) ) . '</span>';
	$achse = '';
	for ( $jahr = $von; $jahr <= max( $jahre ); $jahr++ ) {
		$achse .= 0 === $jahr % 10 ? '<span style="--x:' . round( ( $jahr - $von + .5 ) / $n * 100, 2 ) . '%">' . (int) $jahr . '</span>' : '';
	}
	return '<div class="ueber" aria-hidden="true"><div class="ueber__feld"><svg viewBox="0 0 ' . ( 10 * $n ) . ' 200" preserveAspectRatio="none" focusable="false"><path class="ist-s" d="' . $pfad[0] . '"/><path class="ist-n" d="' . $pfad[1] . '"/>' . $dazu . '</svg>' . $marke( $oben, 'ist-oben' ) . $marke( $unten, 'ist-unten' ) . '</div><p class="ueber__jahre">' . $achse . '</p></div>';
}

/** Die Säulen als Kachel auf „Stöbern“: hell die Siege, grau die Remis, dunkel die Niederlagen. */
function dct_chancen_silhouette() {
	$saeulen = array_map( 'dct_chancen_bilanz', dct_chancen_saeulen() );
	if ( ! $saeulen ) {
		return '';
	}
	$hoch  = max( array_map( 'array_sum', $saeulen ) );
	$breit = 160 / count( $saeulen );
	$pfad  = array( '', '', '' );
	foreach ( array_values( $saeulen ) as $i => $b ) {
		$y = 0;
		foreach ( $b as $k => $n ) {
			$pfad[ $k ] .= $n ? 'M' . round( $i * $breit, 2 ) . ' ' . round( 90 - $y / $hoch * 88, 2 ) . 'h' . round( $breit * .8, 2 ) . 'v-' . round( $n / $hoch * 88, 2 ) . 'h-' . round( $breit * .8, 2 ) . 'z' : '';
			$y          += $n;
		}
	}
	return '<svg class="silhouette chance__klein" viewBox="0 0 160 90" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path class="ist-s" d="' . $pfad[0] . '"/><path class="ist-u" d="' . $pfad[1] . '"/><path class="ist-n" d="' . $pfad[2] . '"/></svg>';
}

/**
 * Für den Spielzettel: wie die Chancen vor dem Anpfiff standen. array( Zahl, Text, Zusatz, Adresse der Liste, wenn es darin steht ), null ohne Rechnung.
 */
function dct_chancen_fakt( $z ) {
	$tag = wp_date( 'Ymd', $z['zeit'] );
	foreach ( dct_chancen() as $s ) {
		if ( $s['heim'] !== $z['heim'] || wp_date( 'Ymd', $s['datum'] ) !== $tag ) {
			continue;
		}
		$mehr = '';
		$satz = $s['prozent'][1] . ' Prozent Remis, ' . $s['prozent'][2] . ' Prozent Niederlage.';
		foreach ( array(
			's' => array( 'Kein Gladbacher Bundesligasieg war weniger zu erwarten.', 'Nur ein Gladbacher Bundesligasieg war weniger zu erwarten.', 'Nur %s Gladbacher Bundesligasiege waren weniger zu erwarten.' ),
			'n' => array( 'Keine Gladbacher Niederlage in der Bundesliga war weniger zu erwarten.', 'Nur eine Gladbacher Niederlage in der Bundesliga war weniger zu erwarten.', 'Nur %s Gladbacher Niederlagen in der Bundesliga waren weniger zu erwarten.' ),
		) as $aus => $worte ) {
			if ( $s['aus'] !== $aus ) {
				continue;
			}
			$rang  = array_search( $s['datum'], array_column( dct_chancen_liste( $aus, 10 ), 'datum' ), true );
			$satz .= false === $rang ? '' : ' ' . sprintf( $worte[ min( 2, $rang ) ], dct_zahlwort( $rang ) );
			$mehr  = false === $rang ? '' : dct_seite_url( 'ueberraschungen' );
		}
		return array( $s['prozent'][0] . "\u{a0}%", 'Siegchance vor dem Anpfiff', $satz, $mehr );
	}
	return null;
}
