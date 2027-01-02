<?php
/**
 * Seite „Am Wetter lag es nicht“ (/wetter/) und die Zeile zum Wetter in jedem Spielbericht.
 * Die Werte stehen in daten/wetter.json (gebaut mit werkzeuge/wetter.py), gemessen vom Deutschen Wetterdienst an der Station, die der Stadt am nächsten liegt.
 */
defined( 'ABSPATH' ) || exit;

/** Ab wann welches Wetter zählt. Die Stufen für Hitze und Sommer benutzt auch der Wetterdienst, ab 90 km/h spricht er von schweren Sturmböen. */
const DCT_WETTER_NASS  = 10;
const DCT_WETTER_GUSS  = 4; // Während des Spiels genügen vier Liter für „viel Regen“.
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
 * Das Wetter an einem Tag: tx (Höchsttemperatur), rr (Regen in Litern je Quadratmeter bis zum nächsten Morgen), sh (Schnee in cm), fx (stärkste Böe in km/h), sd (Stunden Sonne), ort, km.
 * Aus den Stundenwerten seit 1995: rg (Regen von 0 bis 24 Uhr), und wo der Anstoß bekannt ist, rs (Regen während des Spiels) mit ab und bis (Uhrzeit). „nass“ ist rg oder, wenn es fehlt, rr.
 * sh, fx, sd, rg und rs sind null, wo niemand gemessen hat. „von“ nennt die Station, wenn sie anderswo gemessen wurden.
 */
function dct_wetter_am( $tag ) {
	$d = dct_wetter_daten();
	$w = $d['tage'][ $tag ] ?? null;
	if ( ! $w ) {
		return null;
	}
	$von = array_map( fn( $i ) => $d['orte'][ $i ] ?? '', $w[7] ?? array( -1, -1, -1 ) );
	$h   = $w[8] ?? array( -1 );
	$rg  = isset( $h[1] ) ? $h[1] / 10 : null;
	return array( 'tx' => $w[2] / 10, 'rr' => $w[3] / 10, 'rg' => $rg, 'nass' => $rg ?? $w[3] / 10, 'rs' => isset( $h[2] ) ? $h[2] / 10 : null, 'ab' => $h[3] ?? 0, 'bis' => $h[4] ?? 0, 'sh' => $w[4], 'fx' => $w[5], 'sd' => null === $w[6] ? null : $w[6] / 10, 'ort' => $d['orte'][ $w[0] ], 'km' => $w[1], 'von' => array( 'sh' => $von[0], 'fx' => $von[1], 'sd' => $von[2], 'rg' => $d['orte'][ $h[0] ] ?? '' ) );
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

/** Ein Eintrag je Grad: [Siege, Remis, Niederlagen, schönstes Spiel, schlimmstes Spiel]. Gab es nur Remis, stehen dort die beiden torreichsten. */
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
		$aus[ $g ] = array( ...dct_wetter_bilanz( $l ), ...( $gut || $schlimm ? array( $gut, $schlimm ) : array( $l[0] ?? null, $l[1] ?? null ) ) );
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
		if ( 1 === $arten[0] ) {
			return $bei . dct_mal( $n ) . ' gespielt, und ' . ( 2 === $n ? 'beide' : 'alle' ) . ' Spiele endeten unentschieden.';
		}
		return $bei . dct_mal( $n ) . ' gespielt und ' . ( 2 === $n ? 'beide Male' : 'jedes Mal' ) . ' ' . ( $e[0] ? 'gewonnen' : 'verloren' ) . '.';
	}
	$wort  = fn( $z, $ein ) => max( $e[0], $e[1], $e[2] ) > 12 ? $z : ( 1 === $z ? $ein : dct_zahlwort( $z ) );
	$teile = array( $wort( $e[0], 'ein' ) . ( 1 === $e[0] ? ' Sieg' : ' Siege' ), $wort( $e[1], 'ein' ) . ' Remis', $wort( $e[2], 'eine' ) . ( 1 === $e[2] ? ' Niederlage' : ' Niederlagen' ) );
	return $bei . dct_mal( $n ) . ' gespielt: ' . dct_aufzaehlung( array_map( fn( $i ) => $teile[ $i ], $arten ) ) . '.';
}

/** „Das sind 42 Prozent Siege, über alle Spiele sind es 43.“ Unter zehn Spielen sagt der Anteil nichts, dann ist der Satz leer. js/wetter.js schreibt ihn genauso. */
function dct_wetter_quote( $e ) {
	$n    = $e[0] + $e[1] + $e[2];
	$alle = dct_wetter_bilanz( dct_wetter_spiele() );
	$hier = (int) round( 100 * $e[0] / max( 1, $n ) );
	$sonst = (int) round( 100 * $alle[0] / max( 1, array_sum( $alle ) ) );
	return $n < 10 ? '' : "Das sind $hier Prozent Siege, über alle Spiele sind es " . ( $hier === $sonst ? 'genauso viele.' : "$sonst." );
}

/** Die Zahlen für js/wetter.js: erstes Grad, Siege über alle Spiele in Prozent und je Grad [Siege, Remis, Niederlagen, [Text, Tag, Adresse], [Text, Tag, Adresse]]. */
function dct_wetter_js() {
	$grade = dct_wetter_grade();
	$kurz  = function ( $s ) {
		if ( ! $s ) {
			return 0;
		}
		list( $text, $url ) = dct_wetter_spiel( $s );
		return array( $text, $s['tag'], (string) wp_parse_url( $url, PHP_URL_PATH ) );
	};
	$alle = dct_wetter_bilanz( dct_wetter_spiele() );
	return array( 'von' => array_key_first( $grade ), 'sieg' => (int) round( 100 * $alle[0] / max( 1, array_sum( $alle ) ) ), 'grade' => array_map( fn( $e ) => array( $e[0], $e[1], $e[2], $kurz( $e[3] ), $kurz( $e[4] ) ), array_values( $grade ) ) );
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
		'regen'  => array( 'Am nassesten', 'nass', false, 'Liter', fn( $w ) => (string) (int) round( $w ) ),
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
		array( 'Trocken', 'kein Tropfen bis zum nächsten Morgen', fn( $s ) => ! $s['rr'] ),
		array( 'Regen', 'mindestens ein paar Tropfen', fn( $s ) => $s['rr'] > 0 ),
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

/** Wie nass es war: 3 viel, 2 etwas, 1 kaum, 0 gar nicht. Wo die Stundenwerte da sind, zählt nur die Zeit des Spiels. */
function dct_wetter_stufe( $w ) {
	if ( null !== $w['rs'] ) {
		return $w['rs'] >= DCT_WETTER_GUSS ? 3 : ( $w['rs'] >= 0.5 ? 2 : (int) ( $w['rs'] > 0 ) );
	}
	return $w['nass'] >= DCT_WETTER_NASS ? 3 : ( $w['nass'] >= 1 ? 2 : (int) ( $w['nass'] > 0 ) );
}

/** Um den Gefrierpunkt kann es auch geschneit haben. */
function dct_wetter_regen( $w ) {
	return $w['tx'] > 3 ? 'Regen' : 'Niederschlag';
}

/** Ein Wort für den Spieltag, das Auffälligste zuerst. */
function dct_wetter_wort( $w ) {
	$stufe = dct_wetter_stufe( $w );
	foreach ( array(
		'Hitze'                         => $w['tx'] >= DCT_WETTER_HEISS,
		'Sturm'                         => (int) $w['fx'] >= DCT_WETTER_STURM,
		'Schnee'                        => (int) $w['sh'] >= 1,
		'Viel ' . dct_wetter_regen( $w ) => 3 === $stufe,
		dct_wetter_regen( $w )          => 2 === $stufe,
		'Frost'                         => $w['tx'] < 0,
		'Sonne'                         => (float) $w['sd'] >= 8,
		'Fast trocken'                  => 1 === $stufe,
	) as $wort => $gilt ) {
		if ( $gilt ) {
			return $wort;
		}
	}
	return 'Trocken';
}

/**
 * Der Satz zum Regen, klein und ohne Punkt. Seit 2009 mit den Stunden des Spiels: „von 15 bis 18 Uhr fielen vier Liter Regen auf den Quadratmeter, über den ganzen Tag waren es 36“.
 * Davor nur mit der Menge des Tages, die bis 1995 erst am nächsten Morgen abgelesen wurde.
 */
function dct_wetter_regensatz( $w ) {
	$was   = dct_wetter_regen( $w );
	$liter = fn( $r, $was = '' ) => 1.0 === round( $r ) ? 'fiel ein Liter' . $was : 'fielen ' . dct_zahlwort( (int) round( $r ) ) . ' Liter' . $was;
	$tag   = $w['nass'];
	if ( null === $w['rs'] ) {
		return $tag >= 1 ? ( null === $w['rg'] ? 'bis zum nächsten Morgen ' : 'es ' ) . $liter( $tag, " $was" ) . ' auf den Quadratmeter' : ( $tag ? "es fiel ein wenig $was" : 'es blieb trocken' );
	}
	if ( ! $w['rs'] ) {
		return $tag ? 'während des Spiels blieb es trocken' . ( $tag >= 1 ? ', über den ganzen Tag ' . $liter( $tag, " $was" ) . ' auf den Quadratmeter' : '' ) : 'es blieb trocken';
	}
	$spiel = "von $w[ab] bis $w[bis] Uhr ";
	if ( $w['rs'] < 1 ) {
		return $spiel . "fiel ein wenig $was" . ( $tag >= 1 ? ', über den ganzen Tag ' . $liter( $tag ) . ' auf den Quadratmeter' : '' );
	}
	return $spiel . $liter( $w['rs'], " $was" ) . ' auf den Quadratmeter' . ( round( $tag ) > round( $w['rs'] ) ? ', über den ganzen Tag waren es ' . dct_zahlwort( (int) round( $tag ) ) : '' );
}

/** „Am Spieltag waren es höchstens 16 Grad. Böen erreichten 87 km/h. Von 15 bis 18 Uhr fielen vier Liter Regen auf den Quadratmeter, über den ganzen Tag waren es 36. Gemessen in Düsseldorf.“ */
function dct_wetter_text( $w ) {
	$teile = array();
	$fremd = array();
	$regen = dct_wetter_regensatz( $w );
	$extra = ! str_starts_with( $regen, 'es ' );
	foreach ( array(
		'sh' => array( (int) $w['sh'] >= 1, 'am Morgen lag' . ( 1 === $w['sh'] ? ' ein' : 'en ' . dct_zahlwort( (int) $w['sh'] ) ) . ' Zentimeter Schnee', 'der Schnee' ),
		'fx' => array( (int) $w['fx'] >= 62, 'Böen erreichten ' . $w['fx'] . ' km/h', 'der Wind' ),
		'sd' => array( (float) $w['sd'] >= 8, 'die Sonne schien ' . dct_zahlwort( (int) round( (float) $w['sd'] ) ) . ' Stunden', 'die Sonne' ),
		'rg' => array( true, $extra ? '' : $regen, $w['rg'] ? 'der ' . dct_wetter_regen( $w ) : '' ),
	) as $feld => list( $gilt, $satz, $was ) ) {
		if ( $gilt ) {
			$teile[] = $satz;
			if ( $was && $w['von'][ $feld ] ) {
				$fremd[ $w['von'][ $feld ] ][] = $was;
			}
		}
	}
	$teile = array_filter( $teile );
	$satz  = $teile ? ' ' . dct_satzanfang( dct_aufzaehlung( array_values( $teile ) ) ) . '.' : '';
	$satz .= $extra ? ' ' . dct_satzanfang( $regen ) . '.' : '';
	$wo    = 'Gemessen in ' . $w['ort'] . ( $w['km'] > 1 ? ', ' . dct_zahlwort( $w['km'] ) . ' Kilometer entfernt' : '' );
	foreach ( $fremd as $ort => $was ) {
		$wo .= ', ' . implode( ' und ', $was ) . " in $ort";
	}
	return 'Am Spieltag waren es höchstens ' . dct_wetter_grad( $w['tx'] ) . ".$satz $wo.";
}

/** Dasselbe als Stichwort: „drei Zentimeter Schnee“, „Böen mit 75 km/h“, „neun Stunden Sonne“, „fünf Liter Regen“, „trocken“ */
function dct_wetter_dazu( $w ) {
	$liter = ( 1.0 === round( $w['nass'] ) ? 'ein' : dct_zahlwort( (int) round( $w['nass'] ) ) ) . ' Liter ' . dct_wetter_regen( $w );
	if ( (int) $w['sh'] >= 1 ) {
		return ( 1 === $w['sh'] ? 'ein' : dct_zahlwort( $w['sh'] ) ) . ' Zentimeter Schnee';
	}
	if ( $w['nass'] >= DCT_WETTER_NASS ) {
		return $liter;
	}
	if ( (int) $w['fx'] >= 62 ) {
		return 'Böen mit ' . $w['fx'] . ' km/h';
	}
	if ( (float) $w['sd'] >= 8 ) {
		return dct_zahlwort( (int) round( $w['sd'] ) ) . ' Stunden Sonne';
	}
	return $w['nass'] >= 1 ? $liter : ( $w['nass'] ? 'fast trocken' : 'trocken' );
}

/** Heimspiele in der Liga, bei denen die Stundenwerte sagen, ob es während des Spiels geregnet hat: [Spiele im Regen, Punkte, Spiele im Trockenen, Punkte]. */
function dct_wetter_im_regen() {
	$l   = array_filter( dct_wetter_spiele(), fn( $s ) => ! $s['pokal'] && 1 === $s['platz'] && null !== $s['rs'] );
	$aus = array();
	foreach ( array( true, false ) as $nass ) {
		$teil  = array_filter( $l, fn( $s ) => ( $s['rs'] > 0 ) === $nass );
		$b     = dct_wetter_bilanz( $teil );
		$aus[] = count( $teil );
		$aus[] = $teil ? ( 3 * $b[0] + $b[1] ) / count( $teil ) : 0;
	}
	return $aus;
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
				$je[ $s['tag'] ] ??= array( 'regen' === $kurz ? ( $i ? 'Die fünf nassesten Spieltage seit 1965' : 'Der nasseste Spieltag seit 1965' ) : ( $i ? 'Die fünf ' : 'Das ' ) . array( 'kalt' => 'kältest', 'heiss' => 'heißest', 'schnee' => 'weißest', 'sturm' => 'stürmischst' )[ $kurz ] . ( $i ? 'en Spiele seit 1965' : 'e Spiel seit 1965' ), $seite . '#' . $kurz );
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
