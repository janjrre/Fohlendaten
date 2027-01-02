<?php
/**
 * Seite „Am Wetter lag es nicht“ (/wetter/) und die Zeile zum Wetter in jedem Spielbericht.
 * Die Werte stehen in daten/wetter.json (gebaut mit werkzeuge/wetter.py), gemessen vom Deutschen Wetterdienst an der Station, die der Stadt am nächsten liegt.
 */
defined( 'ABSPATH' ) || exit;

/** Ab wann welches Wetter zählt. Die Stufen für Hitze und Sommer benutzt auch der Wetterdienst, ab 90 km/h spricht er von schweren Sturmböen. */
const DCT_WETTER_NASS  = 10;
const DCT_WETTER_WARM  = 25;
const DCT_WETTER_HEISS = 30;
const DCT_WETTER_STURM = 90;

/** Mit dieser Temperatur beginnt die Seite, einem gewöhnlichen Tag im Januar. */
const DCT_WETTER_START = 4;

function dct_wetter_daten() {
	static $d = null;
	$d      ??= wp_json_file_decode( get_theme_file_path( 'daten/wetter.json' ), array( 'associative' => true ) ) ?: array( 'stand' => 0, 'orte' => array(), 'tage' => array() );
	return $d;
}

/**
 * Das Wetter an einem Tag: tx (Höchsttemperatur), rr (Regen in Litern je Quadratmeter), sh (Schnee in cm), fx (stärkste Böe in km/h), sd (Stunden Sonne), ort, km.
 * sh, fx und sd sind null, wo niemand gemessen hat. „von“ nennt die Station, wenn sie anderswo gemessen wurden.
 */
function dct_wetter_am( $tag ) {
	$d = dct_wetter_daten();
	$w = $d['tage'][ $tag ] ?? null;
	if ( ! $w ) {
		return null;
	}
	$von = array_map( fn( $i ) => $d['orte'][ $i ] ?? '', $w[7] ?? array( -1, -1, -1 ) );
	return array( 'tx' => $w[2] / 10, 'rr' => $w[3] / 10, 'sh' => $w[4], 'fx' => $w[5], 'sd' => null === $w[6] ? null : $w[6] / 10, 'ort' => $d['orte'][ $w[0] ], 'km' => $w[1], 'von' => array( 'sh' => $von[0], 'fx' => $von[1], 'sd' => $von[2] ) );
}

/** „4 Grad“, „minus 3 Grad“ */
function dct_wetter_grad( $g ) {
	$g = (int) round( $g );
	return ( $g < 0 ? 'minus ' : '' ) . abs( $g ) . ' Grad';
}

/** Alle Spiele mit Wetter, das älteste zuerst. „platz“: 1 zu Hause, 0 auswärts, 2 neutral. */
function dct_wetter_spiele() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus = array();
	foreach ( array_merge( dct_alle_spiele(), dct_pokal(), dct_extraspiele() ) as $s ) {
		$tag = dct_tag( $s['datum'] );
		$w   = ( $s['sicher'] ?? true ) && is_int( $s['tore'] ) ? dct_wetter_am( $tag ) : null;
		if ( $w ) {
			$aus[ $tag ] = array( 'tag' => $tag, 'datum' => $s['datum'], 'platz' => (int) $s['heim'], 'gegner' => $s['gegner'], 'tore' => $s['tore'], 'gegen' => $s['gegen'], 'wett' => $s['wett'] ?? '', 'pokal' => isset( $s['wett'] ), 'elfer' => $s['elfer'] ?? null, 'saison' => $s['saison'] ?? dct_spielzeit_von( $tag ) ) + $w;
		}
	}
	ksort( $aus );
	return $aus;
}

function dct_wetter_art( $s ) {
	return $s['tore'] <=> $s['gegen'];
}

/** Siege, Remis, Niederlagen */
function dct_wetter_bilanz( $spiele ) {
	$b = array( 0, 0, 0 );
	foreach ( $spiele as $s ) {
		++$b[ 1 - dct_wetter_art( $s ) ];
	}
	return $b;
}

/** „2:1 gegen Leverkusen“, „0:0 bei Hertha“, verlinkt mit dem Spielbericht */
function dct_wetter_spiel( $s ) {
	$text = $s['tore'] . ':' . $s['gegen'] . ' ' . ( 0 === $s['platz'] ? dct_gegner_bei( $s['gegner'] ) : 'gegen ' . dct_gegner_den( $s['gegner'] ) );
	$url  = dct_zettel_am( $s['datum'], $s['pokal'] );
	return array( $text, $url ? $url : '' );
}

function dct_wetter_link( $s ) {
	list( $text, $url ) = dct_wetter_spiel( $s );
	return $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>' : esc_html( $text );
}

/** Ein Eintrag je Grad: [Siege, Remis, Niederlagen, schönstes Spiel, schlimmstes Spiel]. */
function dct_wetter_grade() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$je = array();
	foreach ( dct_wetter_spiele() as $s ) {
		$je[ (int) round( $s['tx'] ) ][] = $s;
	}
	$aus = array();
	if ( ! $je ) {
		return $aus;
	}
	foreach ( range( min( array_keys( $je ) ), max( array_keys( $je ) ) ) as $g ) {
		$l = $je[ $g ] ?? array();
		// Bei gleichem Abstand zählt das torreichere Spiel, danach das jüngere.
		usort( $l, fn( $a, $b ) => array( $b['tore'] - $b['gegen'], $b['tore'], $b['tag'] ) <=> array( $a['tore'] - $a['gegen'], $a['tore'], $a['tag'] ) );
		$gut       = $l && dct_wetter_art( $l[0] ) > 0 ? $l[0] : null;
		usort( $l, fn( $a, $b ) => array( $a['tore'] - $a['gegen'], $b['gegen'], $b['tag'] ) <=> array( $b['tore'] - $b['gegen'], $a['gegen'], $a['tag'] ) );
		$schlimm   = $l && dct_wetter_art( $l[0] ) < 0 ? $l[0] : null;
		// Gab es nur Remis, steht das torreichste da.
		$aus[ $g ] = array( ...dct_wetter_bilanz( $l ), $gut || $schlimm ? $gut : ( $l[0] ?? null ), $schlimm );
	}
	return $aus;
}

/** „Bei 4 Grad hat Gladbach 57-mal gespielt: 24 Siege, 13 Remis und 20 Niederlagen.“ js/wetter.js schreibt den Satz genauso. */
function dct_wetter_satz( $g, $e ) {
	$n     = $e[0] + $e[1] + $e[2];
	$bei   = 'Bei ' . dct_wetter_grad( $g ) . ' hat Gladbach ';
	$arten = array_keys( array_filter( array( $e[0], $e[1], $e[2] ) ) );
	if ( ! $n ) {
		return $bei . 'noch nie gespielt.';
	}
	if ( 1 === $n ) {
		return $bei . 'erst einmal gespielt: ' . array( 'ein Sieg', 'ein Remis', 'eine Niederlage' )[ $arten[0] ] . '.';
	}
	if ( 1 === count( $arten ) ) {
		return $bei . dct_mal( $n ) . ' gespielt und ' . ( 2 === $n ? 'beide Male' : 'jedes Mal' ) . ' ' . array( 'gewonnen', 'unentschieden gespielt', 'verloren' )[ $arten[0] ] . '.';
	}
	$wort  = fn( $z, $ein ) => max( $e[0], $e[1], $e[2] ) > 12 ? $z : ( 1 === $z ? $ein : dct_zahlwort( $z ) );
	$teile = array( $wort( $e[0], 'ein' ) . ( 1 === $e[0] ? ' Sieg' : ' Siege' ), $wort( $e[1], 'ein' ) . ' Remis', $wort( $e[2], 'eine' ) . ( 1 === $e[2] ? ' Niederlage' : ' Niederlagen' ) );
	return $bei . dct_mal( $n ) . ' gespielt: ' . dct_aufzaehlung( array_map( fn( $i ) => $teile[ $i ], $arten ) ) . '.';
}

/** Die Zahlen für js/wetter.js: erstes Grad und je Grad [Siege, Remis, Niederlagen, [Text, Tag, Adresse], [Text, Tag, Adresse]]. */
function dct_wetter_js() {
	$grade = dct_wetter_grade();
	$kurz  = function ( $s ) {
		if ( ! $s ) {
			return 0;
		}
		list( $text, $url ) = dct_wetter_spiel( $s );
		return array( $text, $s['tag'], (string) wp_parse_url( $url, PHP_URL_PATH ) );
	};
	return array( 'von' => array_key_first( $grade ), 'grade' => array_map( fn( $e ) => array( $e[0], $e[1], $e[2], $kurz( $e[3] ), $kurz( $e[4] ) ), array_values( $grade ) ) );
}

/** Die Säulen über dem Thermometer, unten die Siege. Breite 10 je Grad, Höhe 100. */
function dct_wetter_saeulen() {
	$grade = dct_wetter_grade();
	$hoch  = max( 1, ...array_map( fn( $e ) => $e[0] + $e[1] + $e[2], array_values( $grade ) ) );
	$wege  = array( '', '', '' );
	$x     = 0;
	foreach ( $grade as $e ) {
		$y = 100.0;
		foreach ( array( 0, 1, 2 ) as $i ) {
			$h = round( 100 * $e[ $i ] / $hoch, 2 );
			if ( $h ) {
				$wege[ $i ] .= 'M' . ( $x + 1 ) . ' ' . round( $y, 2 ) . 'h8v' . -$h . 'h-8z';
				$y          -= $h;
			}
		}
		$x += 10;
	}
	return '<svg viewBox="0 0 ' . $x . ' 100" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path class="ist-s" d="' . $wege[0] . '"/><path class="ist-u" d="' . $wege[1] . '"/><path class="ist-n" d="' . $wege[2] . '"/></svg>';
}

/** Die vier Listen mit den äußersten Werten: [Überschrift, Feld, aufsteigend?, Einheit, Zahl als Text]. */
function dct_wetter_rekorde() {
	$minus = fn( $g ) => str_replace( '-', '−', number_format( $g, 1, ',', '.' ) );
	return array(
		'kalt'   => array( 'Am kältesten', 'tx', true, 'Grad', fn( $w ) => $minus( $w ) ),
		'heiss'  => array( 'Am heißesten', 'tx', false, 'Grad', fn( $w ) => $minus( $w ) ),
		'regen'  => array( 'Am nassesten', 'rr', false, 'Liter', fn( $w ) => (string) (int) round( $w ) ),
		'schnee' => array( 'Am weißesten', 'sh', false, 'cm Schnee', fn( $w ) => (string) (int) $w ),
		'sturm'  => array( 'Am stürmischsten', 'fx', false, 'km/h', fn( $w ) => (string) (int) $w ),
	);
}

/** Die äußersten fünf Spiele einer Liste. Bei gleichem Wert steht das jüngere vorn. */
function dct_wetter_liste( $feld, $auf, $n = 5 ) {
	$l = array_filter( dct_wetter_spiele(), fn( $s ) => null !== $s[ $feld ] );
	usort( $l, fn( $a, $b ) => ( $auf ? $a[ $feld ] <=> $b[ $feld ] : $b[ $feld ] <=> $a[ $feld ] ) ?: $b['tag'] <=> $a['tag'] );
	return array_slice( $l, 0, $n );
}

/**
 * Punkte pro Heimspiel in der Liga, überall mit drei Punkten für einen Sieg: [Name, was dazugehört, Spiele, Punkte]. Zuerst alle, dann bei verschiedenem Wetter.
 */
function dct_wetter_vergleich() {
	$heim = array_filter( dct_wetter_spiele(), fn( $s ) => ! $s['pokal'] && 1 === $s['platz'] );
	$aus  = array();
	foreach ( array(
		array( 'Alle', '', fn() => true ),
		array( 'Trocken', 'kein Tropfen den ganzen Tag', fn( $s ) => ! $s['rr'] ),
		array( 'Regen', 'es fiel etwas, und sei es wenig', fn( $s ) => $s['rr'] > 0 ),
		array( 'Viel Regen', 'mindestens zehn Liter auf den Quadratmeter', fn( $s ) => $s['rr'] >= DCT_WETTER_NASS ),
		array( 'Schnee', 'am Morgen lag mindestens ein Zentimeter', fn( $s ) => (int) $s['sh'] >= 1 ),
		array( 'Kälte', 'den ganzen Tag höchstens drei Grad', fn( $s ) => $s['tx'] <= 3 ),
		array( 'Wärme', 'mindestens 25 Grad', fn( $s ) => $s['tx'] >= DCT_WETTER_WARM ),
	) as $w ) {
		$l     = array_filter( $heim, $w[2] );
		$b     = dct_wetter_bilanz( $l );
		$aus[] = array( $w[0], $w[1], count( $l ), $l ? ( 3 * $b[0] + $b[1] ) / count( $l ) : 0 );
	}
	return $aus;
}

/** „4°“, „−9°“ */
function dct_wetter_kurz( $g ) {
	return str_replace( '-', '−', (string) (int) round( $g ) ) . '°';
}

/** Ein Wort für den ganzen Tag, das Auffälligste zuerst. */
function dct_wetter_wort( $w ) {
	foreach ( array(
		'Hitze'        => $w['tx'] >= DCT_WETTER_HEISS,
		'Sturm'        => (int) $w['fx'] >= DCT_WETTER_STURM,
		'Schnee'       => (int) $w['sh'] >= 1,
		'Viel Regen'   => $w['rr'] >= DCT_WETTER_NASS,
		'Regen'        => $w['rr'] >= 1,
		'Frost'        => $w['tx'] < 0,
		'Sonne'        => (float) $w['sd'] >= 8,
		'Fast trocken' => $w['rr'] > 0,
	) as $wort => $gilt ) {
		if ( $gilt ) {
			return $wort;
		}
	}
	return 'Trocken';
}

/** „Am Spieltag waren es höchstens 6 Grad. Es fielen elf Liter Regen auf den Quadratmeter, und Böen erreichten 87 km/h. Gemessen in Düsseldorf.“ */
function dct_wetter_text( $w ) {
	$regen = $w['tx'] > 1 ? 'Regen' : 'Niederschlag';
	$teile = array();
	if ( $w['rr'] >= 1 ) {
		$teile[] = 'es ' . ( 1.0 === round( $w['rr'] ) ? "fiel ein Liter $regen" : 'fielen ' . dct_zahlwort( (int) round( $w['rr'] ) ) . " Liter $regen" ) . ' auf den Quadratmeter';
	} else {
		$teile[] = $w['rr'] ? 'es gab ' . ( 'Regen' === $regen ? 'ein paar Tropfen Regen' : 'kaum Niederschlag' ) : 'es blieb trocken';
	}
	$fremd = array();
	foreach ( array(
		'sh' => array( (int) $w['sh'] >= 1, 'am Morgen lag' . ( 1 === $w['sh'] ? ' ein' : 'en ' . dct_zahlwort( (int) $w['sh'] ) ) . ' Zentimeter Schnee', 'der Schnee' ),
		'fx' => array( (int) $w['fx'] >= 62, 'Böen erreichten ' . $w['fx'] . ' km/h', 'der Wind' ),
		'sd' => array( (float) $w['sd'] >= 8, 'die Sonne schien ' . dct_zahlwort( (int) round( (float) $w['sd'] ) ) . ' Stunden', 'die Sonne' ),
	) as $feld => list( $gilt, $satz, $was ) ) {
		if ( $gilt ) {
			$teile[] = $satz;
			if ( $w['von'][ $feld ] ) {
				$fremd[ $w['von'][ $feld ] ][] = $was;
			}
		}
	}
	$ende = array_pop( $teile );
	$satz = $teile ? implode( ', ', $teile ) . ' und ' . $ende : $ende;
	$wo   = 'Gemessen in ' . $w['ort'] . ( $w['km'] > 1 ? ', ' . dct_zahlwort( $w['km'] ) . ' Kilometer entfernt' : '' );
	foreach ( $fremd as $ort => $was ) {
		$wo .= ', ' . implode( ' und ', $was ) . " in $ort";
	}
	return 'Am Spieltag waren es höchstens ' . dct_wetter_grad( $w['tx'] ) . '. ' . dct_satzanfang( $satz ) . ". $wo.";
}

/** Dasselbe als Stichwort: „drei Zentimeter Schnee“, „Böen mit 75 km/h“, „neun Stunden Sonne“, „fünf Liter Regen“, „trocken“ */
function dct_wetter_dazu( $w ) {
	if ( (int) $w['sh'] >= 1 ) {
		return ( 1 === $w['sh'] ? 'ein' : dct_zahlwort( $w['sh'] ) ) . ' Zentimeter Schnee';
	}
	if ( $w['rr'] >= DCT_WETTER_NASS ) {
		return dct_zahlwort( (int) round( $w['rr'] ) ) . ' Liter Regen';
	}
	if ( (int) $w['fx'] >= 62 ) {
		return 'Böen mit ' . $w['fx'] . ' km/h';
	}
	if ( (float) $w['sd'] >= 8 ) {
		return dct_zahlwort( (int) round( $w['sd'] ) ) . ' Stunden Sonne';
	}
	return $w['rr'] >= 1 ? ( 1.0 === round( $w['rr'] ) ? 'ein' : dct_zahlwort( (int) round( $w['rr'] ) ) ) . ' Liter Regen' : ( $w['rr'] ? 'ein paar Tropfen' : 'trocken' );
}

/** Große Tage und ihr Wetter: Spieltag => was man davon noch weiß. */
function dct_wetter_tage() {
	return array(
		19670107 => 'Elf Tore bei Frost',
		19710403 => 'Der Pfostenbruch',
		19711020 => 'Der Büchsenwurf',
		19730623 => 'Netzer wechselt sich selbst ein',
		19780429 => 'Der höchste Sieg der Bundesliga',
		19851127 => 'Die Nacht gegen Madrid',
		19950624 => 'Der Pokalsieg in Berlin',
		20211027 => 'Fünf Tore gegen Bayern',
	);
}

/** Steht ein Spiel in einer der fünf Listen? Dann [Linktext, Adresse]. */
function dct_wetter_rekord( $tag ) {
	static $je = null;
	$seite     = dct_seite_url( 'wetter' );
	if ( null === $je ) {
		$je = array();
		foreach ( $seite ? dct_wetter_rekorde() : array() as $kurz => $r ) {
			foreach ( dct_wetter_liste( $r[1], $r[2] ) as $i => $s ) {
				$je[ $s['tag'] ] ??= array( ( $i ? 'Die fünf ' : 'Das ' ) . array( 'kalt' => 'kältest', 'heiss' => 'heißest', 'regen' => 'nassest', 'schnee' => 'weißest', 'sturm' => 'stürmischst' )[ $kurz ] . ( $i ? 'en Spiele seit 1965' : 'e Spiel seit 1965' ), $seite . '#' . $kurz );
			}
		}
	}
	return $je[ $tag ] ?? array( '', '' );
}

/** Die Zeile in den Zahlen zum Spiel: [Zahl, Stichwort, Satz, Adresse, Linktext], leer ohne Werte. */
function dct_wetter_fakt( $z ) {
	$tag = dct_tag( $z['zeit'] );
	$w   = ( $z['sicher'] ?? true ) ? dct_wetter_am( $tag ) : null;
	return $w ? array( dct_wetter_kurz( $w['tx'] ), dct_wetter_wort( $w ), dct_wetter_text( $w ), dct_wetter_rekord( $tag )[1], dct_wetter_rekord( $tag )[0] ) : array();
}

/** Woher die Werte kommen, mit Lizenz. */
function dct_wetter_quelle() {
	return '<a href="https://www.dwd.de/DE/leistungen/klimadatendeutschland/klimadatendeutschland.html" rel="noopener">Deutscher Wetterdienst</a>, Lizenz <a href="https://creativecommons.org/licenses/by/4.0/deed.de" rel="license noopener">CC&nbsp;BY&nbsp;4.0</a>';
}

/** Das Bild für die Kacheln im Archiv: Säulen über einem Thermometer. */
function dct_wetter_silhouette() {
	$svg = '<svg class="silhouette wetter__klein" viewBox="0 0 160 90" aria-hidden="true" focusable="false"><rect width="160" height="90" fill="#0a1210"/>';
	foreach ( array( 4, 9, 17, 29, 40, 46, 41, 37, 33, 22, 13, 7, 3 ) as $i => $h ) {
		$svg .= '<path' . ( 4 === $i ? ' class="ist-jetzt"' : '' ) . ' d="M' . ( 27 + 9 * $i ) . ' 58v-' . $h . 'h6v' . $h . 'z"/>';
	}
	return $svg . '<path class="ist-glas" d="M20 70H144"/><path class="ist-voll" d="M20 70H66"/><circle cx="20" cy="70" r="8"/></svg>';
}
