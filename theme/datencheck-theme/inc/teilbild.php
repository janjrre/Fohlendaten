<?php
/**
 * Vorschaubilder zum Teilen (1200 mal 630), auf dem eigenen Server gezeichnet.
 *
 * Wer einen Link bei WhatsApp verschickt, sieht zuerst dieses Bild. Bei „Spieltag live“ steht deshalb der Stand darauf,
 * bei der Prognose die aktuelle Zahl und beim Rätsel die Linie von heute. Beiträge ohne eigenes Beitragsbild bekommen
 * Titel, Foto und Nachweis. Jedes Bild entsteht einmal und liegt dann als Datei im Uploads-Ordner. Ändert sich der Inhalt,
 * ändert sich der Dateiname.
 */
defined( 'ABSPATH' ) || exit;

// Gezeichnet wird doppelt so groß und dann verkleinert, sonst hätten die Buchstaben Treppen.
const DCT_TB_FEIN  = 2;
const DCT_TB_STAND = 3;

function dct_tb_moeglich() {
	return function_exists( 'imagettftext' ) && function_exists( 'imagecreatetruecolor' ) && function_exists( 'imagejpeg' );
}

/* ---------- Werkzeug zum Zeichnen. Alle Maße in Pixeln des fertigen Bildes. ---------- */

function dct_tb_farbe( $bild, $hex ) {
	return imagecolorallocate( $bild, hexdec( substr( $hex, 1, 2 ) ), hexdec( substr( $hex, 3, 2 ) ), hexdec( substr( $hex, 5, 2 ) ) );
}

function dct_tb_flaeche( $bild, $x, $y, $b, $h, $hex ) {
	$f = DCT_TB_FEIN;
	imagefilledrectangle( $bild, (int) round( $x * $f ), (int) round( $y * $f ), (int) round( ( $x + $b ) * $f ) - 1, (int) round( ( $y + $h ) * $f ) - 1, dct_tb_farbe( $bild, $hex ) );
}

function dct_tb_schrift( $name ) {
	return get_template_directory() . '/fonts/bild-' . $name . '.ttf';
}

/** Breite einer Zeile in Pixeln. */
function dct_tb_breite( $text, $schrift, $px ) {
	$text = str_replace( "\u{2060}", '', $text );
	$k = imagettfbbox( $px * 7.5, 0, dct_tb_schrift( $schrift ), $text );
	return ( $k[2] - $k[0] ) / 10;
}

function dct_tb_umbruch( $text, $schrift, $px, $breite ) {
	$zeilen = array( '' );
	foreach ( preg_split( '/[ \n]+/', trim( $text ) ) as $wort ) {
		$n    = count( $zeilen ) - 1;
		$lang = trim( $zeilen[ $n ] . ' ' . $wort );
		if ( $zeilen[ $n ] !== '' && dct_tb_breite( $lang, $schrift, $px ) > $breite ) {
			$zeilen[] = $wort;
		} else {
			$zeilen[ $n ] = $lang;
		}
	}
	return $zeilen;
}

/**
 * Bricht so um, dass die Zeilen ähnlich lang werden, ohne eine Zeile mehr zu brauchen.
 */
function dct_tb_zeilen( $text, $schrift, $px, $breite ) {
	$zeilen = dct_tb_umbruch( $text, $schrift, $px, $breite );
	if ( count( $zeilen ) < 2 ) {
		return $zeilen;
	}
	for ( $b = $breite * .97; $b > $breite * .4; $b *= .97 ) {
		$neu = dct_tb_umbruch( $text, $schrift, $px, $b );
		if ( count( $neu ) > count( $zeilen ) || max( array_map( fn( $z ) => dct_tb_breite( $z, $schrift, $px ), $neu ) ) > $breite ) {
			break;
		}
		$zeilen = $neu;
	}
	return $zeilen;
}

/** Schreibt eine Zeile. $y ist die Grundlinie, $wo „links“, „mitte“ oder „rechts“. */
function dct_tb_text( $bild, $text, $schrift, $px, $x, $y, $hex, $wo = 'links' ) {
	// Das unsichtbare Zeichen gegen Umbrüche („BY-SA“) zeichnet GD als Lücke.
	$text = str_replace( "\u{2060}", '', $text );
	$f = DCT_TB_FEIN;
	$b = 'links' === $wo ? 0 : dct_tb_breite( $text, $schrift, $px );
	$x = 'mitte' === $wo ? $x - $b / 2 : ( 'rechts' === $wo ? $x - $b : $x );
	imagettftext( $bild, $px * $f * .75, 0, (int) round( $x * $f ), (int) round( $y * $f ), dct_tb_farbe( $bild, $hex ), dct_tb_schrift( $schrift ), $text );
}

/** Weg durch die Tabelle als Treppe, wie dct_platzlinie() sie für den Browser zeichnet. */
function dct_tb_linie( $bild, $plaetze, $vereine, $kasten, $dick, $hex, $ab = 0, $bis = null ) {
	list( $x, $y, $b, $h ) = $kasten;
	$n   = count( $plaetze );
	$bis = $bis ?? $n;
	$s   = $b / $n;
	$auf = fn( $p ) => $y + ( $p - .5 ) / $vereine * $h - $dick / 2;
	for ( $i = $ab; $i < $bis; $i++ ) {
		dct_tb_flaeche( $bild, $x + $i * $s - $dick / 2, $auf( $plaetze[ $i ] ), $s + $dick, $dick, $hex );
		if ( $i > $ab ) {
			$von = min( $auf( $plaetze[ $i ] ), $auf( $plaetze[ $i - 1 ] ) );
			dct_tb_flaeche( $bild, $x + $i * $s - $dick / 2, $von, $dick, abs( $auf( $plaetze[ $i ] ) - $auf( $plaetze[ $i - 1 ] ) ) + $dick, $hex );
		}
	}
}

/** Foto in einen Kasten, der Ausschnitt richtet sich nach „x% y%“ wie object-position. */
function dct_tb_foto( $bild, $id, $ausschnitt, $kasten ) {
	$lager = dct_lager_foto( $id );
	$datei = $lager ? $lager['pfad'] . ( $lager['b'] > 640 ? '-1280' : '-640' ) . '.webp' : get_attached_file( $id );
	$roh   = $datei && is_readable( $datei ) ? imagecreatefromstring( (string) file_get_contents( $datei ) ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents_file_get_contents -- eigene Datei
	if ( ! $roh ) {
		return false;
	}
	list( $x, $y, $b, $h ) = array_map( fn( $w ) => $w * DCT_TB_FEIN, $kasten );
	$bq = imagesx( $roh );
	$hq = imagesy( $roh );
	$m  = max( $b / $bq, $h / $hq );
	$p  = preg_match( '/^(\d{1,3})% (\d{1,3})%$/', $ausschnitt, $t ) ? array( min( 100, $t[1] ) / 100, min( 100, $t[2] ) / 100 ) : array( .5, .5 );
	return imagecopyresampled( $bild, $roh, $x, $y, (int) round( ( $bq - $b / $m ) * $p[0] ), (int) round( ( $hq - $h / $m ) * $p[1] ), $b, $h, (int) round( $b / $m ), (int) round( $h / $m ) );
}

/* ---------- Die Karte: links Text auf Schwarz, dann die Streifen, rechts Foto oder Zeichnung ---------- */

/**
 * $k: titel, rubrik, jahr, fuss und rechts( $bild ), das den Kasten 600, 0, 600, 630 füllt.
 */
function dct_tb_karte( $k ) {
	$f    = DCT_TB_FEIN;
	$bild = imagecreatetruecolor( 1200 * $f, 630 * $f );
	dct_tb_flaeche( $bild, 0, 0, 1200, 630, '#0a1210' );
	$k['rechts']( $bild );
	foreach ( array( array( 560, 9, '#ffffff' ), array( 569, 3, '#0a1210' ), array( 572, 16, '#00803c' ), array( 588, 3, '#0a1210' ), array( 591, 9, '#ffffff' ) ) as $s ) {
		dct_tb_flaeche( $bild, $s[0], 0, $s[1], 630, $s[2] );
	}
	dct_tb_text( $bild, 'Fohlendaten', 'titel', 41, 56, 80, '#ffffff' );

	$fuss = $k['fuss'] ? dct_tb_zeilen( $k['fuss'], 'text', 16, 464 ) : array();
	foreach ( $fuss as $i => $z ) {
		dct_tb_text( $bild, $z, 'text', 16, 56, 584 - ( count( $fuss ) - 1 - $i ) * 22, '#b9c4be' );
	}

	// Der Titel wird so groß, wie es geht: höchstens vier Zeilen, mit großer Jahreszahl drei.
	$rubrik = $k['rubrik'] ? dct_tb_zeilen( $k['rubrik'], 'fett', 24, 464 ) : array();
	$fest   = count( $rubrik ) * 30 + ( $k['jahr'] ? 170 : 0 ) + 8;
	$platz  = 584 - 22 * count( $fuss ) - 100;
	$px     = $k['jahr'] ? 74 : 92;
	do {
		$px    -= 2;
		$titel  = dct_tb_zeilen( $k['titel'], 'titel', $px, 464 );
		$breit  = max( array_map( fn( $z ) => dct_tb_breite( $z, 'titel', $px ), $titel ) );
		$zuviel = count( $titel ) > ( $k['jahr'] ? 3 : 4 ) || $breit > 464 || ( count( $titel ) > 3 && $px > 76 ) || $fest + count( $titel ) * $px * 1.02 > $platz - 24;
	} while ( $zuviel && $px > 34 );
	$oben = 100 + max( 0, ( $platz - $fest - count( $titel ) * $px * 1.02 ) / 2 );
	foreach ( $rubrik as $z ) {
		$oben += 30;
		dct_tb_text( $bild, $z, 'fett', 24, 56, $oben - 7, '#46c983' );
	}
	if ( $k['jahr'] ) {
		dct_tb_text( $bild, $k['jahr'], 'titel', 190, 51, $oben + 146, '#46c983' );
		$oben += 170;
	}
	$oben += 8;
	foreach ( $titel as $i => $z ) {
		dct_tb_text( $bild, $z, 'titel', $px, 56 - $px * .03, $oben + ( $i + 1 ) * $px * 1.02 - $px * .2, '#ffffff' );
	}

	$klein = imagecreatetruecolor( 1200, 630 );
	imagecopyresampled( $klein, $bild, 0, 0, 0, 0, 1200, 630, 1200 * $f, 630 * $f );
	return $klein;
}

/* ---------- Was darauf steht ---------- */

/** Was das Foto zeigt und von wem es ist. */
function dct_tb_bildzeile( $id, $post = null ) {
	$was = dct_foto_inhalt( $id );
	$was = '' !== $was && $post && dct_ist_alt( $was, $post ) ? 'Archivbild. ' . mb_strtoupper( mb_substr( $was, 0, 1 ) ) . mb_substr( $was, 1 ) : $was;
	$von = html_entity_decode( dct_nachweis( $id, false ), ENT_QUOTES, 'UTF-8' );
	$von = $von !== '' && ! str_contains( $von, 'Ausschnitt' ) ? $von . ', Ausschnitt' : $von;
	return preg_replace( array( '/CC BY(-SA)? (\d\.\d)/', '~ / (?=\S)~' ), array( "CC\u{a0}BY$1\u{a0}$2", "\u{a0}/ " ), trim( ( $was !== '' ? mb_strtoupper( mb_substr( $was, 0, 1 ) ) . rtrim( mb_substr( $was, 1 ), '.' ) . '. ' : '' ) . $von ) );
}

/** Beitrag: Titel, Rubrik oder Jahr, Foto mit Nachweis. */
function dct_tb_beitrag( $post ) {
	$foto = dct_foto( $post );
	if ( ! $foto ) {
		return null;
	}
	return array(
		'titel'  => html_entity_decode( wp_strip_all_tags( dct_titel( $post ) ), ENT_QUOTES, 'UTF-8' ),
		'rubrik' => dct_rubrik( $post )[0],
		'jahr'   => dct_erzaehljahr( $post ),
		'fuss'   => dct_tb_bildzeile( $foto[0], $post ),
		'rechts' => fn( $bild ) => dct_tb_foto( $bild, $foto[0], $foto[3] ? $foto[3] : $foto[1], array( 600, 0, 600, 630 ) ),
		'spur'   => array( $foto, dct_lager_foto( $foto[0] )['v'] ?? get_post_field( 'post_modified', $foto[0] ) ),
	);
}

/** „Steigt Gladbach ab?“ mit den hundert Kästchen. */
function dct_tb_prognose() {
	$p = dct_prognose();
	if ( ! $p ) {
		return null;
	}
	$teile = dct_prognose_jetzt( $p );
	return array(
		'titel'  => 'Steigt Gladbach ab?',
		'rubrik' => rtrim( dct_prognose_satz( $p ), '.' ),
		'jahr'   => '',
		'fuss'   => 'Grün gerettet, grau Relegation, schwarz direkt abgestiegen. Stand ' . dct_prognose_wann( $p ),
		'rechts' => function ( $bild ) use ( $teile ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#f0f3ef' );
			for ( $i = 0; $i < 100; $i++ ) {
				$hex = $i < $teile[2] ? '#00803c' : ( $i < $teile[2] + $teile[1] ? '#8d9a92' : '#0a1210' );
				dct_tb_flaeche( $bild, 646 + ( $i % 10 ) * 51.6, 61 + intdiv( $i, 10 ) * 51.6, 44.6, 44.6, $hex );
			}
		},
		'spur'   => $teile,
	);
}

/** „Nach 77 Minuten wäre Gladbach Zehnter“ mit der Linie durch die Minuten. */
function dct_tb_abpfiff() {
	$l = dct_liga();
	if ( ! $l ) {
		return null;
	}
	$m       = dct_abpfiff_minute( $l );
	$plaetze = array_column( $l['reihe'], 0 );
	return array(
		'titel'  => dct_abpfiff_satz( $l, $m ),
		'rubrik' => 'Die Tabelle für jede Minute',
		'jahr'   => '',
		'fuss'   => 'Gladbachs Platz, wenn jedes Spiel nach dieser Minute zu Ende gewesen wäre. Stand nach ' . dct_menge( dct_tb_gespielt( $l ), 'Spiel', 'Spielen' ),
		'rechts' => function ( $bild ) use ( $plaetze, $m, $l ) {
			$n      = count( $l['vereine'] );
			$kasten = array( 650, 90, 470, 420 );
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#00803c' );
			foreach ( array( 1, $n ) as $p ) {
				$y = 90 + ( $p - .5 ) / $n * 420;
				dct_tb_flaeche( $bild, 650, $y - 1, 470, 2, '#66b38a' );
				dct_tb_text( $bild, "$p.", 'fett', 24, 1134, $y + 8, '#ffffff' );
			}
			if ( $m < count( $plaetze ) ) {
				dct_tb_linie( $bild, $plaetze, $n, $kasten, 9, '#0a1210', $m );
			}
			dct_tb_linie( $bild, $plaetze, $n, $kasten, 9, '#ffffff', 0, $m );
			$x = 650 + $m * 470 / count( $plaetze );
			dct_tb_flaeche( $bild, $x - 2, 66, 4, 452, '#ffffff' );
			dct_tb_text( $bild, 'Anpfiff', 'text', 24, 650, 556, '#ffffff' );
			dct_tb_text( $bild, "$m.", 'fett', 28, $x, 556, '#ffffff', 'mitte' );
		},
		'spur'   => array( $plaetze, $m ),
	);
}

function dct_tb_gespielt( $l ) {
	return count( array_filter( $l['spiele'], fn( $s ) => DCT_VEREIN === $s['heim'] || DCT_VEREIN === $s['gast'] ) );
}

/** Das Rätsel von heute. */
function dct_tb_raetsel() {
	$r = dct_raetsel();
	if ( ! $r ) {
		return null;
	}
	$z = $r['zeit'];
	return array(
		'titel'  => 'Welche Saison war das?',
		'rubrik' => 'Das Rätsel vom ' . wp_date( 'j. F' ),
		'jahr'   => '',
		'fuss'   => 'Gladbachs Weg durch die Tabelle, vom ersten bis zum letzten Spieltag. Du hast vier Versuche.',
		'rechts' => function ( $bild ) use ( $z ) {
			$v = (int) $z['vereine'];
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#00803c' );
			foreach ( array( 1, $v ) as $p ) {
				$y = 110 + ( $p - .5 ) / $v * 410;
				dct_tb_flaeche( $bild, 650, $y - 1, 470, 2, '#66b38a' );
				dct_tb_text( $bild, "$p.", 'fett', 24, 1134, $y + 8, '#ffffff' );
			}
			dct_tb_linie( $bild, array_values( $z['plaetze'] ), $v, array( 650, 110, 470, 410 ), 10, '#ffffff' );
		},
		'spur'   => $r['nr'],
	);
}

/** Zwei Mannschaften übereinander, oben das Heimteam, Gladbach auf Grün, daneben die Tore. */
function dct_tb_tafel( $bild, $teams, $stand, $daheim ) {
	$zahl = $stand ? 170 : 0;
	foreach ( $teams as $i => $wer ) {
		$wir = $daheim === ! $i;
		$y   = $i * 317;
		dct_tb_flaeche( $bild, 600, $y, 600, 313, $wir ? '#00803c' : '#ffffff' );
		$px = 104;
		while ( dct_tb_breite( $wer, 'titel', $px ) > 520 - $zahl && $px > 40 ) {
			$px -= 2;
		}
		dct_tb_text( $bild, $wer, 'titel', $px, 640, $y + 156 + $px * .33, $wir ? '#ffffff' : '#0a1210' );
		if ( $zahl ) {
			dct_tb_flaeche( $bild, 1026, $y, 4, 313, '#0a1210' );
			dct_tb_text( $bild, (string) $stand[ $i ], 'titel', 170, 1115, $y + 156 + 56, $wir ? '#ffffff' : '#0a1210', 'mitte' );
		}
	}
}

/** Spielzettel: die Überschrift aus der Torfolge, dazu das Ergebnis und die Torschützen. */
function dct_tb_zettel( $z ) {
	$teams = $z['heim'] ? array( 'Gladbach', $z['gegner'] ) : array( $z['gegner'], 'Gladbach' );
	if ( ! $z['tore'] ) {
		$c = dct_vorschau_chancen( $z );
		return array(
			'titel'  => $z['zeit'] > time() ? ( dct_zettel_wort( $z )[0] ?: dct_vorschau_titel( $z ) ) : dct_zettel_paarung( $z ),
			'rubrik' => dct_zettel_runde( $z ) . ', ' . wp_date( 'j. F, G:i', $z['zeit'] ) . "\u{a0}Uhr",
			'jahr'   => '',
			'fuss'   => ( $c ? ( dct_zettel_wort( $z )[0] ? "Sieg {$c['chancen'][0]}, " : '' ) . "Remis {$c['chancen'][1]}, Niederlage {$c['chancen'][2]} Prozent. Dazu Form, Vergleich und alle Duelle" : dct_vorschau_inhalt( $z ) ),
			'rechts' => fn( $bild ) => dct_tb_tafel( $bild, $teams, null, $z['heim'] ),
			'spur'   => array( $z['gegner'], $z['heim'], $z['zeit'] ),
			'name'   => 'spiel-' . $z['jahr'] . '-' . $z['kurz'],
		);
	}
	$tore = array_map( fn( $t ) => $t[5] . ' ' . ( $t[3] ? dct_zettel_schuetze( $z, $t ) : 'Tor' ) . ' (' . dct_zettel_minute( $t, $z['dauer'] ) . ')', $z['lauf'] ?? array() );
	$liste = implode( ', ', count( $tore ) < 8 ? array_map( fn( $t ) => str_replace( ' ', "\u{a0}", $t ), $tore ) : array() );
	return array(
		'titel'  => dct_zettel_titel( $z ),
		'rubrik' => dct_zettel_runde( $z ) . ', ' . dct_zettel_tag( $z, 'j. F Y' ),
		'jahr'   => '',
		'fuss'   => $liste . ( 'n. E.' === $z['zusatz'] ? ( $liste ? '. Danach' : 'Nach' ) . ' Elfmeterschießen' : '' ),
		'rechts' => fn( $bild ) => dct_tb_tafel( $bild, $teams, $z['tore'], $z['heim'] ),
		'spur'   => array( $z['tore'], $z['gegner'], $z['heim'] ),
		'name'   => 'spiel-' . $z['jahr'] . '-' . $z['kurz'],
	);
}

/** Der Spieltag: oben Heim, unten Gast, mit Stand, sobald gespielt wird. */
function dct_tb_spieltag() {
	$d = dct_spieltag();
	$w = $d ? $d['wir'] : null;
	if ( ! $w ) {
		return null;
	}
	$platz = $d['platz'] && ( $w['laeuft'] || $w['fertig'] ) ? 'Gladbach ist ' . ( $d['laeuft'] ? 'damit im Moment ' : '' ) . dct_platz_wort( $d['platz']['platz'], count( $d['tabelle'] ) ) . '. ' : '';
	return array(
		'titel'  => $w['laeuft'] ? ( dct_live_vorbei( $w['zeit'] ) ? 'Das Ergebnis fehlt noch' : 'Gladbach spielt gerade' ) : ( $d['fertig'] ? 'So ging der ' . $d['nr'] . '. Spieltag aus' : ( $w['fertig'] ? 'Der ' . $d['nr'] . '. Spieltag läuft noch' : $w['heim'] . ' gegen ' . $w['gast'] ) ),
		'rubrik' => $w['laeuft'] || $w['fertig'] ? $d['nr'] . '. Spieltag' : wp_date( 'l, j. F, G:i', $w['zeit'] ) . "\u{a0}Uhr",
		'jahr'   => '',
		'fuss'   => $platz . 'Alle Stände, die Tabelle dazu und was sie für Gladbach heißen',
		'rechts' => fn( $bild ) => dct_tb_tafel( $bild, array( $w['heim'], $w['gast'] ), $w['stand'], $w['daheim'] ),
		'spur'   => array( $w['heim'], $w['gast'], $w['stand'], $w['laeuft'], $w['fertig'], $d['fertig'], dct_live_vorbei( $w['zeit'] ) ),
	);
}

/** Tippspiel: das nächste Spiel auf der Tafel, noch ohne Tore. */
function dct_tb_tippspiel() {
	$s = dct_tipp_naechstes( dct_tipp_daten() );
	if ( ! $s ) {
		return null;
	}
	$teams = $s['heim'] ? array( 'Gladbach', $s['gegner'] ) : array( $s['gegner'], 'Gladbach' );
	return array(
		'titel'  => 'Was tippst du?',
		'rubrik' => 'Tippspiel: ' . wp_date( 'l, j. F, G:i', $s['zeit'] ) . "\u{a0}Uhr",
		'jahr'   => '',
		'fuss'   => 'Jedes Spiel von Gladbach bis zum Anpfiff tippen und gegen unsere Rechnung antreten',
		'rechts' => fn( $bild ) => dct_tb_tafel( $bild, $teams, null, (bool) $s['heim'] ),
		'spur'   => array( $teams, $s['zeit'] ),
	);
}

/* ---------- Dateien ---------- */

/** Seiten, deren Vorschaubild sich mit den Zahlen ändert. */
function dct_tb_seiten() {
	return array( 'rueckennummern' => 'dct_tb_nummern', 'auf-dem-papier' => 'dct_tb_papier', 'wetter' => 'dct_tb_wetter', 'ihr-schon-wieder' => 'dct_tb_striche', 'andere-regeln' => 'dct_tb_regeln', 'saisonvergleich' => 'dct_tb_zwilling', 'daten' => 'dct_tb_daten', 'die-ersten-50-jahre' => 'dct_tb_fruehzeit', 'prognose' => 'dct_tb_prognose', 'abpfiff' => 'dct_tb_abpfiff', 'raetsel' => 'dct_tb_raetsel', 'spieltag' => 'dct_tb_spieltag', 'saison' => 'dct_tb_saison', 'spielarchiv' => 'dct_tb_spielarchiv', 'jedes-spiel' => 'dct_tb_jedes_spiel', 'geschichte' => 'dct_tb_geschichte', 'spielzeiten' => 'dct_tb_spielzeiten', 'trainer' => 'dct_tb_trainer', 'minute-fuer-minute' => 'dct_tb_minuten', 'gladbacher' => 'dct_tb_gladbacher_alle', 'torjaeger' => 'dct_tb_torjaeger', 'juengste-torschuetzen' => 'dct_tb_fohlen', 'kamen-und-gingen' => 'dct_tb_wechsel', 'wm-und-em' => 'dct_tb_turniere', 'rekorde' => 'dct_tb_rekorde', 'schiedsrichter' => 'dct_tb_pfeifen', 'tore-des-monats' => 'dct_tb_monatstor', 'elfmeter' => 'dct_tb_vompunkt', 'geburtsorte' => 'dct_tb_wiege', 'nationalspieler' => 'dct_tb_nation', 'ausgerechnet' => 'dct_tb_ausger', 'ueber-ecken' => 'dct_tb_ecken', 'wo-stand-gladbach' => 'dct_tb_wostand', 'vornamen' => 'dct_tb_vornamen', 'anstosszeiten' => 'dct_tb_anstoss', 'orte' => 'dct_tb_orte', 'titelrennen' => 'dct_tb_rennen', 'ewige-tabelle' => 'dct_tb_ewig', 'wie-ging-das-aus' => 'dct_tb_ausgang', 'zuschauer' => 'dct_tb_zuschauer', 'kalender' => 'dct_tb_kalender', 'die-u23' => 'dct_tb_u23', 'jugend' => 'dct_tb_jugend', 'sammelalbum' => 'dct_tb_sammel', 'frauen' => 'dct_tb_frauen', 'jahrhundertelf' => 'dct_tb_jahrhundertelf', 'praesidenten-und-manager' => 'dct_tb_amt', 'ueberraschungen' => 'dct_tb_ueberraschungen', 'saisonschal' => 'dct_tb_schal', 'grosse-abende' => 'dct_tb_abende', 'zu-hause' => 'dct_tb_zu_hause', 'fotos' => 'dct_tb_fotos', 'transfers' => 'dct_tb_transfers', 'auswaerts' => 'dct_tb_auswaerts', 'deine-spiele' => 'dct_tb_deine_spiele', 'tippspiel' => 'dct_tb_tippspiel', 'stadionheft' => 'dct_tb_stadionheft', 'spieler' => 'dct_tb_kader', 'vergleich' => 'dct_tb_vergleich' );
}

/**
 * Welche Unterseite gerade gemeint ist: Spielzettel, Gegner, Spielzeit, Spieler, Gladbacher, Trainer, Schiedsrichter oder zwei Spieler im Vergleich. Leer auf der Seite selbst.
 */
function dct_tb_unterseite() {
	foreach ( array( 'spielzettel', 'duell', 'spielzeit', 'profi', 'gladbacher', 'bank', 'pfeife', 'schal', 'spieltag', 'kalendertag' ) as $name ) {
		$wert = (string) get_query_var( $name );
		if ( '' !== $wert ) {
			return $wert;
		}
	}
	return is_page( 'vergleich' ) ? dct_spieler_paar_bild() : '';
}

/**
 * Die Angaben zur Karte einer Seite oder eines Beitrags, null, wenn es keine eigene gibt.
 *
 * @param string $unter Auf der Saisonseite der Spielzettel, „2026-27/schalke-gladbach“, sonst der Gegner („bayern“), die Spielzeit („1998-99“), der Spieler oder beide Spieler („anton-ast~bernd-buche“).
 */
function dct_tb_angaben( $post, $unter = '' ) {
	$post = get_post( $post );
	if ( ! $post || ! dct_tb_moeglich() || post_password_required( $post ) || 'publish' !== get_post_status( $post ) ) {
		return null;
	}
	$k = null;
	if ( 'post' === $post->post_type ) {
		$k = dct_tb_beitrag( $post );
	} elseif ( '' !== $unter && 'saison' === $post->post_name ) {
		$z = dct_zettel_finden( $unter );
		$k = $z ? dct_tb_zettel( $z ) : null;
	} elseif ( '' !== $unter && 'duelle' === $post->post_name ) {
		$k = dct_tb_duell( $unter );
	} elseif ( '' !== $unter && 'spielzeiten' === $post->post_name ) {
		$k = dct_tb_spielzeit( $unter );
	} elseif ( '' !== $unter && 'spieler' === $post->post_name ) {
		$k = dct_tb_profi( $unter );
	} elseif ( '' !== $unter && 'gladbacher' === $post->post_name ) {
		$k = dct_tb_gladbacher( $unter );
	} elseif ( '' !== $unter && 'spieltag' === $post->post_name ) {
		$k = dct_tb_spieltag_nummer( $unter );
	} elseif ( '' !== $unter && 'trainer' === $post->post_name ) {
		$k = dct_tb_bank( $unter );
	} elseif ( '' !== $unter && 'schiedsrichter' === $post->post_name ) {
		$k = dct_tb_pfeife( $unter );
	} elseif ( '' !== $unter && 'kalender' === $post->post_name ) {
		$k = dct_tb_tag( $unter );
	} elseif ( '' !== $unter && 'saisonschal' === $post->post_name ) {
		$k = dct_tb_schal( $unter );
	} elseif ( '' !== $unter && 'vergleich' === $post->post_name ) {
		$k = dct_tb_vergleich( $unter );
	} elseif ( 'page' === $post->post_type && isset( dct_tb_seiten()[ $post->post_name ] ) ) {
		$k = dct_tb_seiten()[ $post->post_name ]();
	}
	if ( ! $k ) {
		return null;
	}
	$k['name'] = ( $k['name'] ?? $post->post_name ) . '-' . substr( md5( wp_json_encode( array( DCT_TB_STAND, $k['titel'], $k['rubrik'], $k['jahr'], $k['fuss'], $k['spur'] ) ) ), 0, 10 ) . '.jpg';
	return $k;
}

function dct_tb_ordner() {
	$o = wp_upload_dir( null, false );
	return array( $o['basedir'] . '/vorschau', $o['baseurl'] . '/vorschau' );
}

/**
 * Zeichnet das Bild, wenn es noch fehlt, und gibt den Pfad zurück.
 */
function dct_tb_datei( $k ) {
	$ordner = dct_tb_ordner()[0];
	$pfad   = $ordner . '/' . $k['name'];
	if ( is_file( $pfad ) ) {
		return $pfad;
	}
	if ( ! wp_mkdir_p( $ordner ) ) {
		return null;
	}
	wp_raise_memory_limit( 'image' );
	$neben = $pfad . '.' . wp_generate_password( 6, false ) . '.neu';
	if ( ! imagejpeg( dct_tb_karte( $k ), $neben, 88 ) || ! rename( $neben, $pfad ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- fertig hinstellen, nie halb
		return null;
	}
	// Ältere Fassungen bleiben einen Monat liegen, weil verschickte Links noch auf sie zeigen.
	foreach ( glob( $ordner . '/' . preg_replace( '/-[0-9a-f]{10}\.jpg$/', '', $k['name'] ) . '-??????????.jpg' ) as $alt ) {
		if ( filemtime( $alt ) < time() - MONTH_IN_SECONDS ) {
			wp_delete_file( $alt );
		}
	}
	return $pfad;
}

/**
 * Das Plugin fragt hier nach. Seiten mit wechselnden Zahlen bekommen immer die gezeichnete Karte, Beiträge nur ohne eigenes Beitragsbild.
 */
add_filter( 'dcw_seo_vorschaubild', function ( $bild, $post = null ) {
	if ( $post instanceof WP_Post && ( ! has_post_thumbnail( $post ) || '' !== dct_tb_unterseite() || isset( dct_tb_seiten()[ $post->post_name ] ) ) ) {
		$bild = dct_teilbild( $post ) ?? $bild;
	}
	if ( ! $bild && is_category( 'kull' ) ) {
		return array( 'url' => get_template_directory_uri() . '/bilder/teilen-kull.jpg', 'breite' => 1200, 'hoehe' => 630, 'alt' => 'Aus der Kull: Geschichten vom Bökelberg und von anderswo.' );
	}
	return $bild ? $bild : array( 'url' => get_template_directory_uri() . '/bilder/teilen.jpg', 'breite' => 1200, 'hoehe' => 630, 'alt' => get_bloginfo( 'name' ) );
}, 10, 2 );

/**
 * Suchmaschinen sollen Fotos zeigen, keine Karten mit Text: ohne Beitragsbild die Zuschnitte des Beitragsfotos.
 */
add_filter( 'dcw_seo_bilder', function ( $bilder, $post = null ) {
	$foto = ! $bilder && $post instanceof WP_Post ? dct_foto( $post ) : null;
	$lager = $foto ? dct_lager_foto( $foto[0] ) : null;
	if ( $lager ) {
		return array( array( 'url' => dct_lager_url( $lager ), 'breite' => (int) $lager['b'], 'hoehe' => (int) $lager['h'], 'alt' => $lager['a'] ) );
	}
	foreach ( $foto ? array( 'dct-teilen-16x9', 'dct-teilen-4x3', 'dct-teilen-1x1' ) : array() as $groesse ) {
		$b = wp_get_attachment_image_src( $foto[0], $groesse );
		if ( $b && ! empty( $b[3] ) ) {
			$bilder[] = array( 'url' => $b[0], 'breite' => (int) $b[1], 'hoehe' => (int) $b[2], 'alt' => (string) get_post_meta( $foto[0], '_wp_attachment_image_alt', true ) );
		}
	}
	return $bilder;
}, 10, 2 );

/**
 * Adresse, Maße und Beschreibung für die Angaben im Kopf der Seite. Ist das Bild noch nicht gezeichnet, macht das der erste Abruf.
 */
function dct_teilbild( $post ) {
	$unter = dct_tb_unterseite();
	$k     = dct_tb_angaben( $post, $unter );
	if ( ! $k ) {
		return null;
	}
	list( $ordner, $url ) = dct_tb_ordner();
	return array(
		'url'    => is_file( $ordner . '/' . $k['name'] ) ? $url . '/' . $k['name'] : add_query_arg( array( 'dct_teilbild' => get_post( $post )->ID, 'v' => substr( $k['name'], -14, 10 ) ) + ( '' !== $unter ? array( 'zettel' => $unter ) : array() ), home_url( '/' ) ),
		'breite' => 1200,
		'hoehe'  => 630,
		'alt'    => trim( ( $k['jahr'] ? $k['jahr'] . ': ' : '' ) . $k['titel'] . ( preg_match( '/[.?!]$/', $k['titel'] ) ? ' ' : '. ' ) . $k['rubrik'] ),
	);
}

add_action( 'template_redirect', function () {
	if ( ! isset( $_GET['dct_teilbild'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- liest nur Veröffentlichtes
		return;
	}
	$k    = dct_tb_angaben( absint( $_GET['dct_teilbild'] ), isset( $_GET['zettel'] ) ? sanitize_text_field( wp_unslash( $_GET['zettel'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- liest nur Veröffentlichtes
	$pfad = $k ? dct_tb_datei( $k ) : null;
	if ( ! $pfad ) {
		wp_safe_redirect( get_template_directory_uri() . '/bilder/teilen.jpg', 302, 'Fohlendaten' );
		exit;
	}
	header( 'Content-Type: image/jpeg' );
	header( 'Content-Length: ' . filesize( $pfad ) );
	header( 'Cache-Control: public, max-age=600' );
	readfile( $pfad ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- eigene Datei, eben gezeichnet
	exit;
}, 21 );

// Nach dem stündlichen Abruf und beim Veröffentlichen gleich zeichnen, dann wartet niemand darauf.
add_action( 'dct_saison_abruf', function () {
	foreach ( array_keys( dct_tb_seiten() ) as $name ) {
		$k = dct_tb_angaben( dct_seite( $name ) );
		if ( $k ) {
			dct_tb_datei( $k );
		}
	}
	$jahr = (int) ( dct_saison()['jahr'] ?? 0 );
	$kurz = array_key_last( dct_zettel( $jahr ) );
	$k    = $kurz ? dct_tb_angaben( dct_seite( 'saison' ), $jahr . '-' . sprintf( '%02d', ( $jahr + 1 ) % 100 ) . '/' . $kurz ) : null;
	if ( $k ) {
		dct_tb_datei( $k );
	}
}, 50, 0 );
add_action( 'wp_after_insert_post', function ( $id, $post ) {
	if ( 'post' === $post->post_type && 'publish' === $post->post_status && ! has_post_thumbnail( $id ) ) {
		$k = dct_tb_angaben( $id );
		if ( $k ) {
			dct_tb_datei( $k );
		}
	}
}, 20, 2 );
