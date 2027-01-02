<?php
/**
 * Spielzettel zu allen Pflichtspielen vor dem Start des Blogs: Bundesliga seit 1965, DFB-Pokal, Europapokal und Relegation.
 *
 * Ergebnis und Datum kommen aus daten/alle-spiele.json und daten/pokal.json. Torfolge, Zuschauer, Schiedsrichter und Aufstellung stehen je
 * Spielzeit in daten/spiele/1971.json und werden erst gelesen, wenn jemand ein Spiel aus dieser Spielzeit öffnet. Gebaut und mit einer
 * zweiten Quelle verglichen werden diese Dateien von werkzeuge/spielseiten.py. Je Spiel, mit dem Tag als Schlüssel (steht nur der Monat fest,
 * mit h oder a dahinter): t Tore wie in daten/zettel.json, q Quelle der Tore, w Artikel bei Wikipedia, n Spieltag, z Zuschauer, s Schiedsrichter,
 * a Aufstellung und Trainer, e verschossene Elfmeter und r Platzverweise (Minute, Gladbacher, Name). Fehlt t, kennt keine Quelle die Tore.
 */
defined( 'ABSPATH' ) || exit;

/** Endspiele auf neutralem Platz, bei denen Gladbach als zweites Team angesetzt war. */
const DCT_ZETTEL_ALS_GAST = array( 19770525, 19840531, 19920523, 19950805 );

/**
 * Große Spiele vor 2026, die bei Suchmaschinen erscheinen dürfen. Alle anderen alten Spielzettel sind für Leser da: Tausende ähnliche Seiten
 * würden die Beiträge verdecken. Fehlt die Torfolge oder gibt es zu dem Tag eine eigene Geschichte, bleibt auch von diesen Spielen die Seite weg.
 */
const DCT_ZETTEL_GROSS = array(
	19650814, 19670107, 19671104,
	19700430, 19701021, 19701104, 19710605, 19711020, 19711103, 19730411, 19730510, 19730523, 19730606, 19730623, 19750521, 19750614, 19760303, 19760317, 19760612, 19770406, 19770420, 19770521, 19770525, 19780321, 19780329, 19780412, 19780429, 19780801, 19790424, 19790509, 19790523,
	19800319, 19800422, 19800507, 19800521, 19840501, 19840531, 19841011, 19841107, 19851127, 19851211, 19870422,
	19920407, 19920523, 19950624, 19950805, 19951014, 19960910, 19960925, 19981030, 19981107,
	20110423, 20110514, 20110519, 20110525, 20110807, 20120120, 20120321, 20130214, 20130221, 20150322, 20150523, 20151125, 20151205, 20151208, 20160824, 20161101, 20170216, 20170223, 20170309, 20170316, 20170425, 20191207, 20191212,
	20200311, 20200627, 20201021, 20201027, 20201103, 20201209, 20210108, 20210224, 20211027, 20230218, 20240312,
);

/** Torfolge aus daten/zettel.json oder daten/spiele: je Tor Minute, Schalter (1 erste Hälfte, 2 Heimtor, 4 Eigentor, 8 Elfmeter) und Name. */
function dct_zettel_lauf_lesen( $tore ) {
	if ( null === $tore ) {
		return null;
	}
	$lauf  = array();
	$stand = array( 0, 0 );
	foreach ( $tore as list( $minute, $was, $name ) ) {
		++$stand[ $was & 2 ? 0 : 1 ];
		$lauf[] = array( $minute, (bool) ( $was & 1 ), (bool) ( $was & 2 ), $name, $was & 4 ? 'Eigentor' : ( $was & 8 ? 'Elfmeter' : '' ), $stand[0] . ':' . $stand[1] );
	}
	return $lauf;
}

/**
 * Die Ligaspiele einer Spielzeit vor 2009 mit Platz und Punkten davor und danach. Bis 1995 gab es für einen Sieg zwei Punkte.
 */
function dct_zettel_liga_frueher( $jahr ) {
	static $alle = null;
	if ( null === $alle ) {
		$alle = array();
		foreach ( dct_archiv()['spiele'] as $z ) {
			$alle[ dct_spielzeit_von( abs( $z[0] ) ) ][] = $z;
		}
	}
	$roh = $alle[ $jahr ] ?? array();
	usort( $roh, fn( $a, $b ) => abs( $a[0] ) <=> abs( $b[0] ) );
	$plaetze = dct_plaetze( $jahr, array_map( fn( $z ) => abs( $z[0] ), $roh ) );
	$zeiten  = array_column( dct_archiv()['zeiten'], 1, 0 );
	$punkte  = 0;
	$aus     = array();
	foreach ( $roh as $i => $z ) {
		$s       = dct_archiv_spiel( $z );
		$vorher  = $i ? array( $plaetze[ $i - 1 ], $punkte ) : null;
		$punkte += $s['tore'] > $s['gegen'] ? ( $jahr < 1995 ? 2 : 3 ) : ( $s['tore'] === $s['gegen'] ? 1 : 0 );
		$aus[]   = array(
			'id'      => 0,
			'zeit'    => $s['datum'],
			'pokal'   => false,
			'nummer'  => 0,
			'runde'   => '',
			'heim'    => $s['heim'],
			'gegner'  => $s['gegner'],
			'tore'    => $s['heim'] ? array( $s['tore'], $s['gegen'] ) : array( $s['gegen'], $s['tore'] ),
			'zusatz'  => '',
			'halb'    => null,
			'dauer'   => 90,
			'lauf'    => null,
			'tabelle' => array( 'vorher' => $vorher, 'nachher' => array( $plaetze[ $i ], $punkte ), 'ab' => null ),
			'liga'    => (int) ( $zeiten[ $jahr ] ?? 1 ),
			'hinweis' => $s['schuetzen'] && ! preg_match( '/\d/', $s['schuetzen'] ) ? $s['schuetzen'] : '',
			'fertig'  => true,
		);
	}
	return $aus;
}

/**
 * Ein Spiel aus dct_pokal() als Spielzettel. Der Stand gilt ohne das Elfmeterschießen, das steht in „elfer“ aus Gladbacher Sicht.
 */
function dct_zettel_aus_pokal( $s ) {
	$heim = 2 === $s['heim'] ? ! in_array( dct_tag( $s['datum'] ), DCT_ZETTEL_ALS_GAST, true ) : (bool) $s['heim'];
	return array(
		'id'      => 0,
		'zeit'    => $s['datum'],
		'pokal'   => true,
		'nummer'  => 0,
		'runde'   => $s['runde'],
		'heim'    => $heim,
		'gegner'  => $s['gegner'],
		'tore'    => $heim ? array( $s['tore'], $s['gegen'] ) : array( $s['gegen'], $s['tore'] ),
		'zusatz'  => $s['elfer'] ? 'n. E.' : ( $s['lang'] ? 'n. V.' : '' ),
		'halb'    => null,
		'dauer'   => $s['lang'] ? 120 : 90,
		'lauf'    => null,
		'tabelle' => null,
		'wett'    => $s['wett'],
		'elfer'   => $s['elfer'],
		'sicher'  => $s['sicher'],
		'ort'     => $s['ort'],
		'neutral' => 2 === $s['heim'],
		'hinweis' => $s['zaehlt'] ? '' : 'nicht gewertet',
		'fertig'  => true,
	) + array_intersect_key( $s, array( 'titel' => 1, 'satz' => 1, 'von' => 1, 'wann' => 1 ) );
}

/**
 * Pokal, Europapokal, Relegation und die Spiele aus dct_sonderspiele() einer Spielzeit ohne Torfolge.
 */
function dct_zettel_pokal_frueher( $jahr ) {
	return array_map( 'dct_zettel_aus_pokal', array_values( array_filter( array_merge( dct_pokal(), dct_extraspiele() ), fn( $s ) => $s['saison'] === $jahr ) ) );
}

/** Steht der Tag nicht fest, unterscheidet der Ort Hin- und Rückspiel. */
function dct_zettel_schluessel( $z ) {
	$tag = (string) dct_tag( $z['zeit'] );
	return ( $z['sicher'] ?? true ) || ! empty( $z['wann'] ) ? $tag : substr( $tag, 0, 6 ) . ( $z['heim'] ? 'h' : 'a' );
}

/**
 * Alle Spielzettel einer abgeschlossenen Spielzeit, das erste Spiel zuerst. Mit $ganz kommen Torfolge und Aufstellung dazu, für eine Adresse reicht
 * es ohne. Wurde ein Spiel wiederholt, hängt am zweiten „-wiederholung“.
 */
function dct_zettel_frueher( $jahr, $ganz = true ) {
	static $kurz   = array();
	static $fertig = array();
	if ( ! isset( $kurz[ $jahr ] ) ) {
		$kurz[ $jahr ] = array();
		$roh           = in_array( $jahr, array_column( dct_archiv()['zeiten'], 0 ), true ) ? array_merge( $jahr < DCT_ZETTEL_AB ? dct_zettel_liga_frueher( $jahr ) : dct_zettel_liga_datei( $jahr ), dct_zettel_pokal_frueher( $jahr ) ) : array();
		usort( $roh, fn( $a, $b ) => array( $a['zeit'], $a['heim'] ) <=> array( $b['zeit'], $b['heim'] ) );
		foreach ( $roh as $z ) {
			if ( isset( $kurz[ $jahr ][ dct_zettel_kurz( $z ) ] ) ) {
				$z['nochmal'] = '-wiederholung';
			}
			$kurz[ $jahr ][ dct_zettel_kurz( $z ) ] = $z + array( 'jahr' => $jahr );
		}
	}
	if ( ! $ganz ) {
		return $kurz[ $jahr ];
	}
	if ( ! isset( $fertig[ $jahr ] ) ) {
		$datei           = get_template_directory() . '/daten/spiele/' . $jahr . '.json';
		$dazu            = $kurz[ $jahr ] && is_file( $datei ) ? (array) wp_json_file_decode( $datei, array( 'associative' => true ) ) : array();
		$fertig[ $jahr ] = array_map( function ( $z ) use ( $dazu ) {
			$d = $dazu[ dct_zettel_schluessel( $z ) ] ?? array();
			if ( ! $d || empty( $z['fertig'] ) ) {
				// Ab 2009/10 stehen die Zuschauer der Ligaspiele nicht im Bogen.
				return $z + ( $z['pokal'] ? array() : array( 'leute' => dct_zuschauer_daten()['spiele'][ dct_tag( $z['zeit'] ) ] ?? 0 ) );
			}
			$z['lauf']   = dct_zettel_lauf_lesen( $d['t'] ?? null );
			$z['nummer'] = $d['n'] ?? 0;
			$z['runde']  = $z['nummer'] ? $z['nummer'] . '. Spieltag' : $z['runde'];
			return $z + array( 'quelle' => $d['q'] ?? '', 'artikel' => $d['w'] ?? '', 'leute' => $d['z'] ?? 0, 'pfiff' => $d['s'] ?? '', 'auch' => $d['i'] ?? '', 'elf' => $d['a'] ?? null, 'verschossen' => $d['e'] ?? array(), 'rot' => $d['r'] ?? array() );
		}, $kurz[ $jahr ] );
	}
	return $fertig[ $jahr ];
}

/** Der Spielzettel zu einem Spiel aus dct_pokal() oder dct_extraspiele(), leer, solange es keinen gibt. */
function dct_pokal_zettel_url( $s ) {
	foreach ( dct_zettel_frueher( $s['saison'], false ) as $z ) {
		if ( $z['pokal'] && $z['zeit'] === $s['datum'] && ( $s['sicher'] || $z['heim'] === (bool) $s['heim'] ) ) {
			return dct_zettel_url( $z, $s['saison'] );
		}
	}
	return dct_zettel_am( $s['datum'], true );
}

/* ---------- Worte ---------- */

/** „DFB-Pokal“, „UEFA-Cup“, „Relegation“, leer in der Liga. */
function dct_zettel_wett( $z ) {
	return $z['wett'] ?? ( $z['pokal'] ? 'DFB-Pokal' : '' );
}

/** „Samstag, 16. Oktober 1971“, bei unsicherem Tag „April 1975“. */
function dct_zettel_tag( $z, $form = 'l, j. F Y' ) {
	return empty( $z['wann'] ) ? wp_date( $z['sicher'] ?? true ? $form : 'F Y', $z['zeit'] ) : $z['wann'];
}

/** Der Name eines Torschützen. In den alten Daten steht er schon so da, wie er heißen soll. */
function dct_zettel_schuetze( $z, $t ) {
	return empty( $z['fertig'] ) ? dct_schuetze( $t[3] ) : $t[3];
}

/**
 * Gladbachs Torschützen in einem Spiel aus dem Archiv: „Netzer (8.), Heynckes (20., 83. per Elfmeter)“. Im Pokal
 * kennt das Archiv sie nicht, dann kommen sie vom Spielzettel. Leer, wenn sie auch dort fehlen.
 */
function dct_archiv_wer( $s ) {
	if ( ! empty( $s['schuetzen'] ) || ! $s['tore'] || ! $s['sicher'] ) {
		return empty( $s['schuetzen'] ) ? '' : dct_archiv_tore( $s['schuetzen'] );
	}
	$tag = dct_tag( $s['datum'] );
	$aus = array();
	foreach ( dct_zettel( dct_spielzeit_von( (int) $tag ) ) as $z ) {
		if ( isset( $s['wett'] ) === (bool) $z['pokal'] && dct_tag( $z['zeit'] ) === $tag ) {
			foreach ( $z['lauf'] ?? array() as $t ) {
				if ( $t[2] === $z['heim'] ) {
					$aus[ 'Eigentor' === $t[4] ? 'Eigentor' : dct_zettel_schuetze( $z, $t ) ][] = dct_zettel_minute( $t, $z['dauer'] ) . ( 'Elfmeter' === $t[4] ? ' per Elfmeter' : '' );
				}
			}
		}
	}
	return implode( ', ', array_map( fn( $n, $m ) => $n . ' (' . implode( ', ', $m ) . ')', array_keys( $aus ), $aus ) );
}

/** Trafen beide Teams in derselben Minute, weiß die Quelle nicht, wer zuerst. */
function dct_zettel_offene_folge( $z ) {
	foreach ( empty( $z['fertig'] ) ? array() : array_slice( $z['lauf'] ?? array(), 1 ) as $i => $t ) {
		$davor = $z['lauf'][ $i ];
		if ( $t[0] === $davor[0] && $t[1] === $davor[1] && $t[2] !== $davor[2] ) {
			return 'In der ' . dct_zettel_minute( $t, $z['dauer'] ) . ' Minute trafen beide Teams. Wer zuerst, steht nicht in der Quelle.';
		}
	}
	return '';
}

/**
 * Wo ein Pokalspiel im Weg der Spielzeit steht: weg, schritt, nr (von 0 an) und letztes. Null, wenn es der Weg nicht kennt.
 */
function dct_zettel_lage( $z ) {
	foreach ( $z['pokal'] && 'Relegation' !== dct_zettel_wett( $z ) && ! dct_ist_sonderspiel( $z ) && isset( $z['jahr'] ) && ! empty( $z['fertig'] ) ? dct_pokal_wege( $z['jahr'] ) : array() as $weg ) {
		foreach ( $weg['schritte'] as $s ) {
			foreach ( $s['spiele'] as $i => $x ) {
				if ( $x['datum'] === $z['zeit'] && ( $x['sicher'] || (bool) $x['heim'] === $z['heim'] ) ) {
					return array( 'weg' => $weg, 'schritt' => $s, 'nr' => $i, 'letztes' => $i === count( $s['spiele'] ) - 1 );
				}
			}
		}
	}
	return null;
}

/**
 * Was das Ergebnis im Pokal hieß: „Zusammen 4:3, damit war Gladbach eine Runde weiter.“
 */
function dct_zettel_pokalsatz( $z ) {
	list( $wir, $die ) = $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] );
	if ( 'Relegation' === dct_zettel_wett( $z ) ) {
		return 'Hinspiel' === $z['runde'] ? 'Im Rückspiel sechs Tage später reichte ein 1:1, Gladbach blieb in der Bundesliga.' : 'Mit dem 1:0 aus dem Hinspiel reichte das. Gladbach blieb in der Bundesliga.';
	}
	if ( dct_ist_sonderspiel( $z ) ) {
		return $z['satz'];
	}
	$l = dct_zettel_lage( $z );
	if ( ! $l ) {
		return $wir === $die ? '' : ( $wir > $die ? ( 'Finale' === $z['runde'] ? 'Gladbach gewinnt den DFB-Pokal.' : 'Gladbach ist eine Runde weiter.' ) : 'Damit war der Pokal für Gladbach vorbei.' );
	}
	$s      = $l['schritt'];
	$spiele = $s['spiele'];
	$finale = 'Finale' === $s['runde'];
	$name   = dct_pokal_name( $s['wett'] );
	if ( $spiele[0]['gruppe'] ) {
		$folgt = strstr( $s['satz'], 'weiter' );
		return 'Die Gruppe beendete Gladbach auf Platz ' . $spiele[0]['gruppe'] . ( $folgt ? ', es ging ' . $folgt : ( $s['weiter'] ? ' und kam weiter' : ' und schied aus' ) ) . '.';
	}
	$zaehlt = array_values( array_filter( $spiele, fn( $x ) => $x['zaehlt'] ) );
	$ende   = end( $spiele );
	$durch  = str_contains( $s['satz'], 'Auswärtstore' ) ? ' durch die Auswärtstore' : '';
	$dann   = array_column( $l['weg']['schritte'], 'runde' );
	$dann   = $dann[ (int) array_search( $s['runde'], $dann, true ) + 1 ] ?? '';
	$folge  = $finale ? ( $s['weiter'] ? "gewann Gladbach$durch den $name" : "war das Finale$durch verloren" ) : ( $s['weiter'] ? ( str_ends_with( $dann, 'finale' ) || 'Finale' === $dann ? "stand Gladbach$durch im $dann" : "war Gladbach$durch eine Runde weiter" ) : "war Gladbach$durch ausgeschieden" );
	$folge  = str_starts_with( $s['satz'], 'Weiter in der ' ) ? 'ging es' . strstr( $s['satz'], ' in der' ) . ' weiter' : $folge;
	$stand  = fn( $x ) => $x['tore'] . ':' . $x['gegen'] . ( $x['elfer'] ? ', im Elfmeterschießen ' . $x['elfer'][0] . ':' . $x['elfer'][1] : ( $x['lang'] ? ' nach Verlängerung' : '' ) );
	if ( ! $spiele[ $l['nr'] ]['zaehlt'] ) {
		return 'Das Spiel wurde nicht gewertet und am ' . dct_pokal_tag( $ende ) . ( $ende['ort'] ? ' in ' . $ende['ort'] : '' ) . ' wiederholt, ' . $stand( $ende ) . '.';
	}
	// 1971/72 und 1972/73 gab es auch im DFB-Pokal Hin- und Rückspiel, sonst nach einem Unentschieden eine Wiederholung.
	if ( 'DFB-Pokal' === $s['wett'] && ( 1 === count( $spiele ) || ! in_array( $z['jahr'], array( 1971, 1972 ), true ) ) ) {
		if ( ! $l['letztes'] ) {
			$x = $spiele[ $l['nr'] + 1 ];
			return 'Also gab es eine Wiederholung. Sie endete ' . ( $x['heim'] ? 'zu Hause ' : 'auswärts ' ) . $stand( $x ) . ', ' . ( $x['tore'] === $x['gegen'] && ! $x['elfer'] ? 'also' : 'damit' ) . ' ' . $folge . '.';
		}
		return $finale ? ( $ende['elfer'] ? 'Nach 120 Minuten hatte es ' . $wir . ':' . $die . ' gestanden.' : ( $s['weiter'] ? 'Gladbach gewann den DFB-Pokal.' : 'Der Pokal ging an den Gegner.' ) ) : ( $s['weiter'] ? 'Damit ' . $folge . '.' : 'Damit war der Pokal für Gladbach vorbei.' );
	}
	if ( count( $zaehlt ) < 2 ) {
		return $finale ? ( $s['weiter'] ? "Gladbach gewann den $name." : 'Damit war das Finale verloren.' ) : 'Damit ' . $folge . '.';
	}
	$summe = array_sum( array_column( $zaehlt, 'tore' ) ) . ':' . array_sum( array_column( $zaehlt, 'gegen' ) );
	if ( ! $l['letztes'] ) {
		return 'Das Rückspiel ' . ( $ende['ort'] ? 'in ' . $ende['ort'] : ( $ende['heim'] ? 'zu Hause' : 'auswärts' ) ) . ' endete ' . $stand( $ende ) . ', damit ' . $folge . '.';
	}
	return 'Mit dem Hinspiel zusammen ' . $summe . ', damit ' . $folge . '.';
}

/**
 * Was an einem Pokalspiel auffällt, aus allen Pokalspielen seit 1965 bis zu diesem Tag: array( Zahl, Text, Zusatz ).
 */
function dct_zettel_pokalfakten( $z ) {
	$wett = dct_zettel_wett( $z );
	if ( empty( $z['fertig'] ) || 'Relegation' === $wett || dct_ist_sonderspiel( $z ) ) {
		return array();
	}
	$dfb    = 'DFB-Pokal' === $wett;
	$wo     = $dfb ? 'DFB-Pokal' : 'Europapokal';
	$bisher = array_values( array_filter( dct_pokal(), fn( $s ) => $s['zaehlt'] && ( 'DFB-Pokal' === $s['wett'] ) === $dfb && $s['datum'] < $z['zeit'] ) );
	list( $wir, $die ) = $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] );
	$am     = fn( $s ) => ( $s['sicher'] ? 'am ' : 'im ' ) . dct_pokal_tag( $s );
	$liste  = array();
	if ( $bisher ) {
		$b       = dct_bilanz( $bisher );
		$liste[] = array( ( count( $bisher ) + 1 ) . '.', "Spiel im $wo seit 1965", 'Davor ' . dct_menge( $b[0], 'Sieg', 'Siege' ) . ', ' . dct_menge( $b[1], 'Unentschieden', 'Unentschieden' ) . ' und ' . dct_menge( $b[2], 'Niederlage', 'Niederlagen' ) . ', das Ergebnis nach 90 oder 120 Minuten zählt.' );
		$hoch    = array_filter( $bisher, fn( $s ) => ( $s['tore'] - $s['gegen'] ) * ( $wir <=> $die ) >= abs( $wir - $die ) );
		$gleich  = array_filter( $bisher, fn( $s ) => $s['tore'] === $wir && $s['gegen'] === $die );
		if ( abs( $wir - $die ) > 2 && ! $hoch ) {
			usort( $bisher, fn( $x, $y ) => ( ( $y['tore'] - $y['gegen'] ) <=> ( $x['tore'] - $x['gegen'] ) ) * ( $wir <=> $die ) );
			$liste[] = array( "$wir:$die", ( $wir > $die ? 'Höchster Sieg' : 'Höchste Niederlage' ) . " im $wo bis zu diesem Tag", 'Davor war es ein ' . $bisher[0]['tore'] . ':' . $bisher[0]['gegen'] . ' gegen ' . dct_gegner_den( $bisher[0]['gegner'] ) . ' ' . $am( $bisher[0] ) . '.' );
		} elseif ( $gleich ) {
			$s       = end( $gleich );
			$liste[] = array( (string) ( count( $gleich ) + 1 ), dct_zettel_so_oft( $wir, $die ), "Im $wo seit 1965, dieses Spiel mitgezählt. Davor zuletzt " . $am( $s ) . ' gegen ' . dct_gegner_den( $s['gegner'] ) . '.' );
		}
	}
	$gegen = fn( $s ) => dct_gegner_heute( $s['gegner'] ) === dct_gegner_heute( $z['gegner'] );
	$treff = array_merge( array_filter( dct_pokal(), $gegen ), array_filter( dct_alle_spiele(), $gegen ) );
	usort( $treff, fn( $x, $y ) => $x['datum'] <=> $y['datum'] );
	$davor = array_filter( $treff, fn( $s ) => $s['datum'] < $z['zeit'] );
	$dann  = count( $treff ) - count( $davor ) - 1;
	$wer   = dct_gegner_den( $z['gegner'] );
	if ( $davor ) {
		$s       = end( $davor );
		$liste[] = array( ( count( $davor ) + 1 ) . '.', "Pflichtspiel gegen $wer seit 1965", 'Das davor endete ' . $s['tore'] . ':' . $s['gegen'] . ', ' . dct_pokal_tag( $s ) . '.' );
	} else {
		$liste[] = array( '1.', "Pflichtspiel gegen $wer seit 1965", $dann > 0 ? 'Danach ' . ( 1 === $dann ? 'kam noch eines dazu.' : "kamen noch $dann dazu." ) : 'Es blieb das einzige.' );
	}
	return $liste;
}

/**
 * Zuschauer und Schiedsrichter in einer Zeile, soweit bekannt. Der Name führt zu seinen anderen Gladbach-Spielen, der Text ist escaped.
 */
function dct_zettel_rahmen( $z ) {
	$ort  = empty( $z['ort'] ) ? '' : 'in ' . $z['ort'];
	$teil = array_filter( array( $ort, empty( $z['leute'] ) ? '' : number_format( $z['leute'], 0, ',', '.' ) . ' Zuschauer' ) );
	$teil = array_map( 'esc_html', $teil );
	if ( ! empty( $z['pfiff'] ) ) {
		$teil[] = 'Schiedsrichter ' . dct_pfeife_link( $z['pfiff'] );
	}
	return ucfirst( implode( ', ', $teil ) );
}

/**
 * Platzverweise und verschossene Elfmeter, soweit die Quelle sie nennt: Sätze ohne Anspruch auf Vollständigkeit.
 */
function dct_zettel_beiwerk( $z ) {
	$nenne = fn( $l ) => implode( ', ', array_map( fn( $x ) => $x[2] . ( $x[1] ? '' : ' (' . $z['gegner'] . ')' ) . ' in der ' . $x[0] . '. Minute', $l ) );
	$aus   = array();
	if ( ! empty( $z['verschossen'] ) ) {
		$aus[] = 'Einen Elfmeter vergab ' . $nenne( $z['verschossen'] ) . '.';
	}
	if ( ! empty( $z['rot'] ) ) {
		$aus[] = 'Vom Platz ' . ( 1 === count( $z['rot'] ) ? 'flog ' : 'flogen ' ) . $nenne( $z['rot'] ) . '.';
	}
	return implode( ' ', $aus );
}

/**
 * Zwei Spiele entschied der grüne Tisch, und zu beiden passt keine Torfolge: Beim Pfostenbruch stand es 1:1 statt 0:2, vom annullierten
 * 5:3 gegen Karlsruhe sind nur zwei Torschützen überliefert. Was auf dem Platz geschah, steht deshalb hier und zählt in keiner Statistik.
 *
 * @return array|null titel, text (Absätze), kurz (Satz für „Kurz erzählt“), quelle, dazu lauf und abbruch, wenn sich der Verlauf zeichnen lässt.
 */
function dct_zettel_tisch( $z ) {
	$cc = ', Lizenz <a href="https://creativecommons.org/licenses/by-sa/4.0/deed.de" rel="license noopener">CC&nbsp;BY-SA&nbsp;4.0</a>';
	return array(
		'19710403' => array(
			'titel'   => 'Wer bis zum Pfostenbruch vorn lag',
			'text'    => array( 'In der 88. Minute brach beim Stand von 1:1 ein Torpfosten. Das Spiel wurde abgebrochen und später mit 0:2 gegen Gladbach gewertet.' ),
			'kurz'    => 'Auf dem Platz hatte es 1:1 gestanden: Köppel (7.) traf für Gladbach, Hasebrink (17.) für Bremen.',
			'quelle'  => 'Spielverlauf: <a href="https://de.wikipedia.org/wiki/' . rawurlencode( 'Pfostenbruch_vom_Bökelberg' ) . '" rel="noopener">deutsche Wikipedia</a>' . $cc . ', und <a href="https://www.dfb.de/news/detail/vor-49-jahren-pfostenbruch-in-gladbach-214651/" rel="noopener">DFB</a>. ',
			'lauf'    => array( array( 7, true, true, 'Köppel', '', '1:0' ), array( 17, true, false, 'Hasebrink', '', '1:1' ) ),
			'abbruch' => 88,
		),
		// In welcher Minute das 3:0 fiel, steht in keiner Quelle, nur „kurz nach der Pause“.
		'19730403' => array(
			'titel'  => 'Wer wann traf',
			'text'   => array( 'In der 36. Minute hielt Frankfurts Torwart Peter Kunter einen Elfmeter von Jupp Heynckes, der Nachschuss saß. Dietmar Danner traf in der 40. zum 2:0, Herbert Wimmer kurz nach der Pause zum 3:0. Bernd Hölzenbein verkürzte in der 60. Minute.' ),
			'kurz'   => 'Heynckes, Danner und Wimmer trafen für Gladbach, Hölzenbein für Frankfurt.',
			'quelle' => '',
		),
		'19930911' => array(
			'titel'  => 'Warum das 5:3 nicht zählte',
			'text'   => array(
				'Zur Pause führte Karlsruhe 2:0, nach 90 Minuten stand es 3:3. In der 47. Minute hatte eine Kastanie Torwart Oliver Kahn am Kopf getroffen, in der 85. sah er nach einer Notbremse gegen Hans-Jörg Criens Rot. Karlsruhe durfte nicht mehr wechseln, also ging Feldspieler Rainer Schütterle ins Tor.',
				'In der Verlängerung trafen Karlheinz Pflipsen (115.) zum 4:3 und Peter Wynhoff (119.) zum 5:3. Karlsruhe legte Protest ein, und das Sportgericht des DFB ordnete eine Wiederholung auf neutralem Platz an.',
				'Wer die ersten sechs Tore schoss, steht in keiner der Quellen, aus denen dieses Archiv besteht.',
			),
			'kurz'   => 'Eine Kastanie hatte Karlsruhes Torwart Oliver Kahn am Kopf getroffen, das Sportgericht des DFB setzte das Spiel neu an.',
			'quelle' => 'Spielverlauf: <a href="https://www.dfb.de/news/detail/kastanie-trifft-kahn-das-laengste-dfb-pokalspiel-aller-zeiten-194574/" rel="noopener">DFB</a>. Schiedsrichter: <a href="https://en.wikipedia.org/wiki/' . rawurlencode( '1993–94_DFB-Pokal' ) . '" rel="noopener">Wikipedia</a>' . $cc . '. ',
		),
	)[ $z['sicher'] ?? true ? wp_date( 'Ymd', $z['zeit'] ) : '' ] ?? null;
}

/** Woher die Angaben zu einem alten Spiel stammen. RSSSF erlaubt die Übernahme, wenn die Verfasser genannt sind. */
function dct_zettel_quelle( $z ) {
	if ( dct_ist_sonderspiel( $z ) ) {
		return dct_sonder_quelle( $z['von'] );
	}
	$rsssf = '<a href="https://www.rsssf.org/" rel="noopener">RSSSF</a>';
	$autor = ' (Matthias Arnhold, Marcel Haisma, Antonio Zea)';
	$cc    = ', Lizenz <a href="https://creativecommons.org/licenses/by-sa/4.0/deed.de" rel="license noopener">CC&nbsp;BY-SA&nbsp;4.0</a>';
	$wiki  = '<a href="https://en.wikipedia.org/wiki/' . rawurlencode( str_replace( ' ', '_', $z['artikel'] ?? '' ) ) . '" rel="noopener">Wikipedia</a>' . $cc;
	// Die italienische Wikipedia hat zu jeder Saison einen eigenen Artikel, die Adresse ergibt sich aus der Spielzeit.
	$ital  = '<a href="https://it.wikipedia.org/wiki/' . rawurlencode( 'Borussia_Verein_für_Leibesübungen_1900_Mönchengladbach_' . $z['jahr'] . '-' . ( $z['jahr'] + 1 ) ) . '" rel="noopener">italienische Wikipedia</a>' . $cc;
	$von   = array( 'R' => $rsssf . ( $z['pokal'] ? $autor : '' ), 'W' => $wiki, 'I' => $ital, 'T' => '<a href="https://github.com/dcaribou/transfermarkt-datasets" rel="noopener">transfermarkt-datasets</a>', 'A' => 'Fohlendaten, Seite „Große Abende“' )[ $z['quelle'] ?? '' ] ?? '';
	$auch  = implode( ' und ', array_filter( array( str_contains( $z['auch'] ?? '', 'z' ) ? 'Zuschauer' : '', str_contains( $z['auch'] ?? '', 's' ) ? 'Schiedsrichter' : '' ) ) );
	$teile = array( 'Torfolge' => $von, 'Aufstellung' => ! empty( $z['elf'] ) && 'R' !== $z['quelle'] ? $rsssf . $autor : '', $auch => $auch ? ( 'Jef Dorpmans' === $z['pfiff'] ? '<a href="https://de.wikipedia.org/wiki/B%C3%BCchsenwurfspiel" rel="noopener">Wikipedia</a>' . $cc : $ital ) : '' );
	// Kommt beides aus demselben Artikel, steht er nur einmal da.
	if ( $auch && $von === $ital ) {
		$teile = array( 'Torfolge, ' . $auch => $ital ) + array_diff_key( $teile, array( 'Torfolge' => 1, $auch => 1 ) );
	}
	$teile = array_filter( $teile );
	return ( dct_zettel_tisch( $z )['quelle'] ?? '' ) . implode( '', array_map( fn( $was, $wo ) => "$was: $wo. ", array_keys( $teile ), $teile ) ) . ( $z['pokal'] ? dct_pokal_quelle( ! empty( $z['elfer'] ) && dct_elfer( $z['zeit'] ) ) : dct_archiv_quelle() );
}

/** Für die Seite „Bildnachweise“: woher die Spielzettel vor dem Start des Blogs ihre Tore haben. */
function dct_zettel_quelle_lang() {
	return 'Torfolgen, Aufstellungen und Zuschauer früherer Spiele: <a href="https://www.rsssf.org/" rel="noopener">RSSSF</a> (in der Liga die oben Genannten, Manuel Schmidt und Marcel Haisma, im Europapokal Matthias Arnhold, Marcel Haisma und Antonio Zea), <a href="https://de.wikipedia.org/" rel="noopener">deutsche</a>, <a href="https://en.wikipedia.org/" rel="noopener">englische</a> und <a href="https://it.wikipedia.org/" rel="noopener">italienische Wikipedia</a> (Lizenz <a href="https://creativecommons.org/licenses/by-sa/4.0/deed.de" rel="license noopener">CC&nbsp;BY-SA&nbsp;4.0</a>, der Artikel steht auf dem Spielzettel) und <a href="https://github.com/dcaribou/transfermarkt-datasets" rel="noopener">transfermarkt-datasets</a>.';
}

/* ---------- Suchmaschinen ---------- */

/**
 * Darf der Spielzettel in den Index? Danach richten sich das Robots-Feld und die Sitemap.
 */
function dct_zettel_im_index( $z ) {
	return $z['jahr'] >= 2026 || ( in_array( dct_tag( $z['zeit'] ), DCT_ZETTEL_GROSS, true ) && null !== ( $z['lauf'] ?? null ) && ! dct_zettel_geschichte( $z ) && ! ( ( $z['sicher'] ?? true ) && in_array( wp_date( 'Y-m-d', $z['zeit'] ), dct_zettel_geschichten_geplant(), true ) ) );
}

/**
 * Tage aller Geschichten aus der Kull, auch der geplanten und der Entwürfe. Sonst nähme Google die Spielseite auf und müsste sie
 * wieder streichen, sobald die Geschichte erscheint.
 */
function dct_zettel_geschichten_geplant() {
	static $tage = null;
	$tage ??= array_filter( array_map( fn( $id ) => dct_feld( $id, 'tag' ), get_posts( array( 'post_status' => array( 'publish', 'future', 'draft' ), 'category_name' => 'kull', 'numberposts' => 200, 'fields' => 'ids' ) ) ) );
	return $tage;
}

/** Der Beitrag, der genau von diesem Spiel erzählt, sonst null. */
function dct_zettel_geschichte( $z ) {
	return $z['sicher'] ?? true ? ( dct_pokal_geschichten()[ wp_date( 'Ymd', $z['zeit'] ) ] ?? null ) : null;
}

/**
 * Fotos von genau diesem Spiel aus dem Album: Nummern in der Mediathek. Vorn steht ein querformatiges, am liebsten mit einem Torschützen dieses Spiels.
 */
function dct_zettel_fotos( $z ) {
	$tag   = dct_tag( $z['zeit'] );
	$lager = $z['sicher'] ?? true ? array_keys( array_filter( dct_lager(), fn( $f ) => $f['wir'] && wp_date( 'Y-m-d', $z['zeit'] ) === $f['tag'] ) ) : array();
	$tore  = array_map( fn( $t ) => dct_torjaeger_wer( dct_zettel_schuetze( $z, $t ), $z['jahr'] ?? dct_spielzeit_von( $tag ) ), array_filter( $lager ? $z['lauf'] ?? array() : array(), fn( $t ) => $t[2] === $z['heim'] && '' !== $t[3] && 'Eigentor' !== $t[4] ) );
	$form  = fn( $k ) => array( dct_foto_mass( $k, 0 ) < 1, 'spiel' !== dct_lager()[ $k ]['art'], ! array_filter( dct_lager()[ $k ]['wer'], fn( $w ) => in_array( dct_gladbacher()[ $w ]['wer'] ?? '-', $tore, true ) ), $k );
	usort( $lager, fn( $a, $b ) => $form( $a ) <=> $form( $b ) );
	$lager = array_slice( $lager, 0, 12 );
	// Nur wenn die Mediathek ein Bild von diesem Tag hat, lohnt sich der Blick ins ganze Album.
	$vom = $z['sicher'] ?? true ? get_posts( array( 'post_type' => 'attachment', 'numberposts' => 200, 's' => wp_date( 'Y', $z['zeit'] ), 'search_columns' => array( 'post_title' ) ) ) : array();
	if ( ! array_filter( $vom, fn( $p ) => dct_album_tag( $p->post_title ) === $tag ) ) {
		return $lager;
	}
	$wer  = array_map( fn( $t ) => dct_zettel_schuetze( $z, $t ), array_filter( $z['lauf'] ?? array(), fn( $t ) => $t[2] === $z['heim'] && '' !== $t[3] ) );
	$rang = fn( $f ) => array( dct_foto_mass( $f['id'], 0 ) < 1, ! array_filter( $wer, fn( $w ) => str_contains( $f['text'], $w ) ) );
	$da   = array_values( array_filter( dct_album(), fn( $f ) => $f['tag'] === $tag && is_int( $f['id'] ) ) );
	if ( ! $da ) {
		return $lager;
	}
	usort( $da, fn( $a, $b ) => $rang( $a ) <=> $rang( $b ) );
	// Dasselbe Foto kann in der Mediathek und im Lager liegen.
	$schon = implode( ' ', array_map( 'dct_nachweis', array_column( $da, 'id' ) ) );
	$rest  = array_values( array_filter( $lager, fn( $k ) => ! str_contains( rawurldecode( $schon ), rawurldecode( dct_lager()[ $k ]['q'] ) ) ) );
	// Oben steht ein Bild aus dem Spiel. Zeigt das aus der Mediathek nur jemanden am Rand, geht eins aus dem Lager vor.
	$vorn  = $rest && $rang( $da[0] )[1] && 'spiel' === dct_lager()[ $rest[0] ]['art'] && dct_foto_mass( $rest[0], 0 ) >= 1 ? array( array_shift( $rest ) ) : array();
	return array_merge( $vorn, array_column( $da, 'id' ), $rest );
}

/** Seitenverhältnis für den Rahmen eines Fotos. Hochformate zeigt er als Quadrat. */
function dct_foto_mass( $id, $min = 1 ) {
	$m = dct_foto_groesse( $id );
	return round( min( 2.2, max( $min, empty( $m['height'] ) ? 1.5 : $m['width'] / $m['height'] ) ), 3 );
}

/** Alle großen Spiele von früher, die in den Index dürfen: Adressen für die Sitemap. */
function dct_zettel_grosse() {
	$aus = array();
	foreach ( DCT_ZETTEL_GROSS as $tag ) {
		$jahr = dct_spielzeit_von( $tag );
		foreach ( dct_zettel( $jahr ) as $z ) {
			if ( dct_tag( $z['zeit'] ) === $tag && dct_zettel_im_index( $z + array( 'jahr' => $jahr ) ) ) {
				$aus[] = dct_zettel_url( $z, $jahr );
			}
		}
	}
	return $aus;
}

/**
 * Titel für die Trefferliste, höchstens 62 Zeichen: mit Runde, wenn sie passt, sonst nur mit dem Wettbewerb.
 * „Landesmeister“ allein versteht kaum jemand, gesucht wird nach dem Europapokal.
 */
function dct_zettel_kurztitel( $z ) {
	$spiel = dct_zettel_paarung( $z ) . ' ' . dct_zettel_stand( $z );
	$zeit  = ' ' . dct_zeit_name( $z['jahr'] );
	$nochmal = empty( $z['nochmal'] ) ? '' : ', Wiederholung';
	$kurz  = fn( $w ) => preg_replace( '/^(Landesmeister|Pokalsieger)\b/', 'Europapokal', $w );
	$wett  = $kurz( dct_zettel_wett( $z ) );
	foreach ( array( $spiel . $nochmal . ', ' . $kurz( dct_zettel_runde( $z ) ) . $zeit, $spiel . $nochmal . ( $wett ? ', ' . $wett : '' ) . $zeit, $spiel . $nochmal . $zeit ) as $titel ) {
		if ( mb_strlen( $titel ) <= 62 ) {
			break;
		}
	}
	return $titel;
}
