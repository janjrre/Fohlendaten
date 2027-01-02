<?php
/**
 * Vorschaubilder für die Archivseiten: Saison, Spielarchiv, jeder Gegner und jede Spielzeit. Gezeichnet wird in teilbild.php.
 */
defined( 'ABSPATH' ) || exit;

/** Grün gewonnen, Grau unentschieden, Dunkel verloren, wie auf den Seiten: Fläche und Schrift. */
const DCT_TB_AUSGANG = array( 's' => array( '#46c983', '#0a1210' ), 'u' => array( '#c3cdc6', '#0a1210' ), 'n' => array( '#55655c', '#ffffff' ) );

/**
 * Ergebnisse als Kästchen, so groß wie möglich. Jedes Spiel ist array( Ausgang, Text ) oder null für ein offenes.
 */
function dct_tb_kaestchen( $bild, $spiele ) {
	$n    = count( $spiele );
	$best = array( 1, 0 );
	for ( $s = 1; $s <= $n; $s++ ) {
		$b    = min( 220, 520 / $s, 550 / ceil( $n / $s ) / .74 );
		$best = $b > $best[1] ? array( $s, $b ) : $best;
	}
	list( $spalten, $b ) = $best;
	$h      = $b * .74;
	$luecke = max( 3, $b * .05 );
	$links  = 640 + ( 520 - $spalten * $b ) / 2;
	$oben   = ( 630 - ceil( $n / $spalten ) * $h ) / 2;
	foreach ( array_values( $spiele ) as $i => $s ) {
		$x = $links + ( $i % $spalten ) * $b;
		$y = $oben + intdiv( $i, $spalten ) * $h;
		if ( ! $s ) {
			dct_tb_flaeche( $bild, $x, $y, $b - $luecke, $h - $luecke, '#1b2622' );
			continue;
		}
		list( $flaeche, $schrift ) = DCT_TB_AUSGANG[ $s[0] ];
		dct_tb_flaeche( $bild, $x, $y, $b - $luecke, $h - $luecke, $flaeche );
		$px = $b * .4;
		dct_tb_text( $bild, $s[1], 'titel', $px, $x + ( $b - $luecke ) / 2, $y + ( $h - $luecke ) / 2 + $px * .33, $schrift, 'mitte' );
	}
}

/** Die laufende Saison: Platz und alle Ligaspiele. */
function dct_tb_saison() {
	$d = dct_saison();
	$i = $d ? array_search( DCT_VEREIN, array_column( $d['tabelle'] ?? array(), 'id' ), true ) : false;
	if ( false === $i || empty( $d['tabelle'][ $i ]['spiele'] ) ) {
		return null;
	}
	$t      = $d['tabelle'][ $i ];
	$spiele = array();
	foreach ( $d['spiele'] as $s ) {
		if ( $s['pokal'] ) {
			continue;
		}
		$wir      = $s['tore'] ? $s['tore'][ $s['heim'] ? 0 : 1 ] : 0;
		$die      = $s['tore'] ? $s['tore'][ $s['heim'] ? 1 : 0 ] : 0;
		$spiele[] = $s['tore'] ? array( strtolower( dct_ausgang( $s )[0] ), "$wir:$die" ) : null;
	}
	return array(
		'titel'  => 'Gladbach ist ' . dct_platz_wort( $i + 1, count( $d['tabelle'] ) ),
		'rubrik' => 'Saison ' . dct_zeit_name( $d['jahr'] ) . ', nach ' . dct_menge( $t['spiele'], 'Spiel', 'Spielen' ),
		'jahr'   => '',
		'fuss'   => 'Alle Ligaspiele aus Gladbacher Sicht. Dazu Tabelle, Spielplan und der Vergleich mit früher',
		'rechts' => fn( $bild ) => dct_tb_kaestchen( $bild, $spiele ),
		'spur'   => $spiele,
	);
}

/** Ein Gegner: Bilanz und jedes Duell. */
function dct_tb_duell( $kurz ) {
	foreach ( dct_duell_vereine() as $name => $spiele ) {
		if ( dct_duell_kurz( (string) $name ) !== $kurz ) {
			continue;
		}
		$b = dct_bilanz( $spiele );
		$n = count( $spiele );
		return array(
			'titel'  => 'Gladbach gegen ' . $name,
			'rubrik' => dct_menge( $b[0], 'Sieg', 'Siege' ) . ', ' . $b[1] . ' Remis, ' . dct_menge( $b[2], 'Niederlage', 'Niederlagen' ),
			'jahr'   => '',
			'fuss'   => dct_alle( $n, 'Ligaspiel', 'Ligaspiele' ) . " seit 1965 aus Gladbacher Sicht. Grün\u{a0}gewonnen, grau\u{a0}unentschieden, dunkel\u{a0}verloren",
			'rechts' => fn( $bild ) => dct_tb_kaestchen( $bild, array_map( fn( $s ) => array( dct_duell_art( $s ), $s['tore'] . ':' . $s['gegen'] ), $spiele ) ),
			'spur'   => array( $n, $b ),
			'name'   => 'duell-' . $kurz,
		);
	}
	return null;
}

/** Eine frühere Spielzeit: was herauskam und der Weg durch die Tabelle. */
function dct_tb_spielzeit( $kurz ) {
	$z = dct_spielzeit( (int) $kurz );
	$f = $z ? null : dct_vorzeit_spielzeit( (int) $kurz );
	if ( $f ) {
		// Vor 1965 ist nur der Platz am Ende bekannt, deshalb steht er groß da.
		return array(
			'titel'  => $f['kopf'],
			'rubrik' => 'Gladbach ' . dct_zeit_name( $f['jahr'] ),
			'jahr'   => '',
			'fuss'   => $f['klasse'] . ', ' . $f['tore'] . ':' . $f['gegen'] . ' Tore und ' . $f['punkte'] . ' Punkte',
			'rechts' => function ( $bild ) use ( $f ) {
				dct_tb_flaeche( $bild, 600, 0, 600, 630, '#00803c' );
				dct_tb_text( $bild, 'Platz', 'titel', 72, 900, 160, '#ffffff', 'mitte' );
				dct_tb_text( $bild, (string) $f['platz'], 'titel', 470, 900, 510, '#ffffff', 'mitte' );
			},
			'spur'   => array( $f['platz'] ),
			'name'   => 'spielzeit-' . $f['jahr'],
		);
	}
	if ( ! $z || ! $z['plaetze'] ) {
		return null;
	}
	return array(
		'titel'  => dct_spielzeit_rang( $z ),
		'rubrik' => 'Gladbach ' . dct_zeit_name( $z['jahr'] ),
		'jahr'   => '',
		'fuss'   => preg_replace( '/(?<=\d) (?=[SRNT])/', "\u{a0}", 'Der Tabellenplatz nach jedem Spieltag. ' . dct_menge( $z['s'], 'Sieg', 'Siege' ) . ', ' . $z['u'] . ' Remis, ' . dct_menge( $z['n'], 'Niederlage', 'Niederlagen' ) . ', ' . $z['tore'] . ':' . $z['gegen'] . ' Tore' ),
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
		'spur'   => $z['plaetze'],
		'name'   => 'spielzeit-' . $z['jahr'],
	);
}

/** „Alle Spielzeiten“: eine kleine Tabellenkurve je Spielzeit seit 1965, die Meisterjahre auf Weiß. */
function dct_tb_spielzeiten() {
	$zeiten = array_values( array_filter( dct_profil_zeiten(), fn( $z ) => ! $z['laeuft'] && ! $z['neu'] ) );
	if ( count( $zeiten ) < 10 ) {
		return null;
	}
	return array(
		'titel'  => get_the_title( dct_spielzeiten_seite() ),
		'rubrik' => 'Zu jeder gibt es Spiele, Tabelle und Kader',
		'jahr'   => '',
		'fuss'   => "Gladbachs Weg durch die Tabelle in jeder Saison seit\u{a0}1965. Weiß\u{a0}hinterlegt sind die Meisterjahre",
		'rechts' => function ( $bild ) use ( $zeiten ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#00803c' );
			$breit = (int) ceil( sqrt( count( $zeiten ) * .8 ) );
			$hoch  = (int) ceil( count( $zeiten ) / $breit );
			$b     = 552 / $breit;
			$h     = 582 / $hoch;
			foreach ( $zeiten as $i => $z ) {
				$voll = dct_spielzeit( $z['jahr'] );
				if ( ! $voll || ! $voll['plaetze'] ) {
					continue;
				}
				$x       = 624 + $i % $breit * $b;
				$y       = 24 + intdiv( $i, $breit ) * $h;
				$meister = in_array( 'Meister', $z['titel'], true );
				dct_tb_flaeche( $bild, $x + 3, $y + 3, $b - 6, $h - 6, $meister ? '#ffffff' : '#006b32' );
				dct_tb_linie( $bild, array_values( $voll['plaetze'] ), (int) $voll['vereine'], array( $x + 11, $y + 11, $b - 22, $h - 22 ), 4, $meister ? '#00803c' : '#ffffff' );
			}
		},
		'spur'   => array( count( $zeiten ), end( $zeiten )['jahr'] ),
	);
}

/** „Alle Trainer“: ein Balken je Amtszeit seit 1965, so lang wie ihre Ligaspiele: vorn die Siege, hinten die Niederlagen. */
function dct_tb_trainer() {
	$zeiten = dct_trainer_amtszeiten();
	if ( count( $zeiten ) < 10 ) {
		return null;
	}
	$bilanz = array_column( $zeiten, 'bilanz' );
	$lang   = max( array_map( 'array_sum', $bilanz ) );
	$wer    = array_values( array_filter( $zeiten, fn( $z ) => $lang === array_sum( $z['bilanz'] ) ) )[0]['name'];
	return array(
		'titel'  => get_the_title( dct_trainer_seite() ),
		'rubrik' => 'Jeder mit eigener Seite und allen Spielen',
		'jahr'   => '',
		'fuss'   => "Jeder Balken eine Amtszeit seit\u{a0}1965: grün\u{a0}Siege, grau\u{a0}Remis, dunkel\u{a0}Niederlagen. Am längsten blieb " . str_replace( ' ', "\u{a0}", $wer ),
		'rechts' => function ( $bild ) use ( $bilanz, $lang ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			$h = 570 / count( $bilanz );
			foreach ( $bilanz as $i => $b ) {
				$x = 632;
				foreach ( $b as $k => $n ) {
					$breit = $n / $lang * 536;
					dct_tb_flaeche( $bild, $x, 30 + $i * $h, $breit, $h - 3, array( '#46c983', '#c3cdc6', '#55655c' )[ $k ] );
					$x += $breit;
				}
			}
		},
		'spur'   => $bilanz,
	);
}

/** „Jedes Spiel“: jede Zeile eine Spielzeit, links die Siege, rechts die Niederlagen. */
function dct_tb_jedes_spiel() {
	$jahre = dct_feld_jahre();
	if ( count( $jahre ) < 60 ) {
		return null;
	}
	return array(
		'titel'  => 'Jedes Spiel seit 1965',
		'rubrik' => number_format( array_sum( array_map( 'array_sum', $jahre ) ), 0, ',', '.' ) . ' Ligaspiele in einem Bild',
		'jahr'   => '',
		'fuss'   => "Jede Zeile ist eine Spielzeit. Grün\u{a0}gewonnen, grau\u{a0}unentschieden, schwarz\u{a0}verloren",
		'rechts' => function ( $bild ) use ( $jahre ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#ffffff' );
			$h = 570 / dct_feld_hoch();
			foreach ( $jahre as $jahr => $b ) {
				$x = 0;
				foreach ( array( '#00803c', '#b7c1ba', '#0a1210' ) as $k => $farbe ) {
					for ( $i = 0; $i < $b[ $k ]; $i++ ) {
						dct_tb_flaeche( $bild, 630 + $x * 14.2, 30 + dct_feld_zeilen()[ $jahr ] * $h, 12.6, $h * .8, $farbe );
						++$x;
					}
				}
			}
		},
		'spur'   => $jahre,
	);
}

/** „Deine Spiele“: das ganze Feld dunkel, hell nur die Heimspiele aus den Meisterjahren, wie auf der Seite. */
function dct_tb_deine_spiele() {
	$alle = dct_dein_alle();
	$hell = dct_dein_beispiel()[0];
	if ( count( $alle ) < 2000 ) {
		return null;
	}
	return array(
		'titel'  => 'Bei welchen Spielen warst du im Stadion?',
		'rubrik' => 'Deine Spiele',
		'jahr'   => '',
		'fuss'   => 'Antippen und die eigene Bilanz sehen, ' . number_format( count( $alle ), 0, ',', '.' ) . " Spiele seit\u{a0}1965",
		'rechts' => function ( $bild ) use ( $alle, $hell ) {
			$h    = 570 / dct_feld_hoch();
			$zahl = array();
			foreach ( $alle as $s ) {
				$x = $zahl[ $s['saison'] ][ $s['reihe'] ] = ( $zahl[ $s['saison'] ][ $s['reihe'] ] ?? -1 ) + 1;
				$y = dct_feld_zeilen()[ $s['saison'] ] ?? null;
				if ( null !== $y ) {
					$art = in_array( $s['tag'], $hell, true ) ? DCT_TB_AUSGANG[ dct_duell_art( $s ) ][0] : '#25332c';
					dct_tb_flaeche( $bild, 640 + ( $x + ( $s['reihe'] ? DCT_DEIN_POKAL : 0 ) ) * 8.7, 30 + $y * $h, 7.4, $h * .8, $art );
				}
			}
		},
		'spur'   => array( count( $alle ), $hell ),
	);
}

/** „Minute für Minute“: neunzig Säulen, jedes Kästchen ein Tor. Unten die Tore bis 2009, darüber die seitdem. */
function dct_tb_minuten() {
	$tore = dct_minuten_tore();
	if ( count( $tore ) < 90 ) {
		return null;
	}
	$alt = array_map( fn( $m ) => count( array_filter( $m, fn( $t ) => $t['saison'] < DCT_MINUTEN_AB ) ), $tore );
	$alle = array_map( 'count', $tore );
	return array(
		'titel'  => 'Minute für Minute',
		'rubrik' => number_format( array_sum( $alle ), 0, ',', '.' ) . ' Ligatore seit 1965, sortiert nach der Spielminute',
		'jahr'   => '',
		'fuss'   => "Jedes Kästchen ist ein Tor, dunkel\u{a0}bis\u{a0}2009, hell\u{a0}seitdem",
		'rechts' => function ( $bild ) use ( $alt, $alle ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#ffffff' );
			$h = 560 / max( $alle );
			foreach ( $alle as $m => $n ) {
				for ( $i = 0; $i < $n; $i++ ) {
					dct_tb_flaeche( $bild, 630 + ( $m - 1 ) * 6, 595 - ( $i + 1 ) * $h, 5, $h - 1, $i < $alt[ $m ] ? '#00803c' : '#46c983' );
				}
			}
		},
		'spur'   => array( $alt, $alle ),
	);
}

/** „Gladbachs Torjäger“: jede Spielzeit eine Säule aus ihren Ligatoren, darin die des Rekordschützen. */
function dct_tb_torjaeger() {
	$alle   = dct_torjaeger_saisons();
	$erster = current( dct_torjaeger() );
	if ( ! $erster || count( $alle ) < 10 ) {
		return null;
	}
	$liga = count( array_filter( dct_tor_liste(), fn( $t ) => 'liga' === $t['wo'] ) );
	return array(
		'titel'  => 'Gladbachs Torjäger',
		'rubrik' => number_format( $liga, 0, ',', '.' ) . ' Bundesligatore seit 1965 und wer sie schoss',
		'jahr'   => '',
		'fuss'   => "Jede Säule ist eine Saison, grün\u{a0}sind die Tore von " . str_replace( ' ', "\u{a0}", $erster['name'] ),
		'rechts' => function ( $bild ) use ( $alle, $erster ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#ffffff' );
			$h = 560 / max( $alle );
			$b = 540 / count( $alle );
			foreach ( array_keys( $alle ) as $i => $jahr ) {
				for ( $k = 0; $k < $alle[ $jahr ]; $k++ ) {
					dct_tb_flaeche( $bild, round( 630 + $i * $b ), 595 - ( $k + 1 ) * $h, floor( $b ) - 1, $h - 1, $k < ( $erster['saisons'][ $jahr ] ?? 0 ) ? '#00803c' : '#b7c1ba' );
				}
			}
		},
		'spur'   => array( $alle, $erster ),
	);
}

/** „So jung waren die Fohlen“: jedes Tor ein Punkt nach Jahr und Alter des Schützen, hell die vor dem 20. Geburtstag. */
function dct_tb_fohlen() {
	$erster = current( dct_fohlen_rang( 1 ) );
	if ( ! $erster || count( dct_fohlen() ) < 20 ) {
		return null;
	}
	$punkte = array();
	foreach ( dct_fohlen() as $s ) {
		foreach ( $s['tore'] as $t ) {
			$punkte[] = array( $t[3]['zeit'], $t[2] / 365.25, $t[0] < 20 );
		}
	}
	usort( $punkte, fn( $a, $b ) => $a[2] <=> $b[2] );
	return array(
		'titel'  => 'So jung waren die Fohlen',
		'rubrik' => 'Jedes Tor seit 1965 nach dem Alter des Schützen',
		'jahr'   => '',
		'fuss'   => "Jeder Punkt ist ein Tor, grün\u{a0}die der Spieler unter\u{a0}20",
		'rechts' => function ( $bild ) use ( $punkte ) {
			$f    = DCT_TB_FEIN;
			$ab   = gmmktime( 0, 0, 0, 7, 1, 1965 );
			$weit = max( array_column( $punkte, 0 ) ) - $ab;
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#ffffff' );
			foreach ( $punkte as $p ) {
				$r = (int) round( ( $p[2] ? 10 : 5.5 ) * $f );
				imagefilledellipse( $bild, (int) round( ( 634 + ( $p[0] - $ab ) / $weit * 530 ) * $f ), (int) round( ( 34 + ( 36 - $p[1] ) / 19.2 * 562 ) * $f ), $r, $r, dct_tb_farbe( $bild, $p[2] ? '#00803c' : '#c3cdc6' ) );
			}
		},
		'spur'   => array( count( $punkte ), $erster[0]['id'] ),
	);
}

/** „Kamen und gingen“: je Spielzeit oben die Neuen, unten die Abgänge. */
function dct_tb_wechsel() {
	$zeiten = array_map( fn( $w ) => array( count( $w[0] ), count( $w[1] ) ), array_values( dct_wechsel_zeiten() ) );
	$oben   = max( array_column( $zeiten, 0 ) );
	$unten  = max( array_column( $zeiten, 1 ) );
	if ( count( $zeiten ) < 40 || $oben < 5 ) {
		return null;
	}
	return array(
		'titel'  => 'Kamen und gingen',
		'rubrik' => 'Woher Gladbachs Spieler kamen und wohin sie gingen',
		'jahr'   => '',
		'fuss'   => "Jede Spalte ist eine Spielzeit seit 1965. Grün\u{a0}die Neuen, grau\u{a0}die Abgänge",
		'rechts' => function ( $bild ) use ( $zeiten, $oben, $unten ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#ffffff' );
			$b = 536 / count( $zeiten );
			$h = 556 / ( $oben + $unten );
			$m = 34 + $oben * $h;
			foreach ( $zeiten as $i => $z ) {
				for ( $n = 0; $n < $z[0]; $n++ ) {
					dct_tb_flaeche( $bild, 632 + $i * $b, $m - ( $n + 1 ) * $h, $b - 1.6, $h - 3, '#00803c' );
				}
				for ( $n = 0; $n < $z[1]; $n++ ) {
					dct_tb_flaeche( $bild, 632 + $i * $b, $m + 6 + $n * $h, $b - 1.6, $h - 3, '#c3cdc6' );
				}
			}
		},
		'spur'   => $zeiten,
	);
}

/** „Gladbacher bei WM und EM“: je Turnier eine Säule aus Kästchen, eins für jeden Spieler. */
function dct_tb_turniere() {
	$alle = array_values( dct_turniere() );
	$hoch = $alle ? max( array_map( fn( $t ) => count( $t['leute'] ), $alle ) ) : 0;
	if ( $hoch < 5 ) {
		return null;
	}
	return array(
		'titel'  => 'Gladbacher bei WM und EM',
		'rubrik' => count( dct_turniere_wer() ) . ' Spieler, von ' . $alle[0]['jahr'] . ' bis heute',
		'jahr'   => '',
		'fuss'   => "Jedes Kästchen ist ein Spieler, jede Säule ein Turnier. Grün\u{a0}mit dem Titel",
		'rechts' => function ( $bild ) use ( $alle, $hoch ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			$b = 536 / count( $alle );
			$h = min( 3.2 * $b, 540 / $hoch );
			foreach ( $alle as $i => $t ) {
				dct_tb_flaeche( $bild, 632 + $i * $b, 592, $b - 2, 4, '#33433b' );
				foreach ( $t['leute'] as $n => $x ) {
					dct_tb_flaeche( $bild, 632 + $i * $b, 586 - ( $n + 1 ) * $h, $b - 2, $h - 3, $n < dct_turnier_gold( $t ) ? '#46c983' : ( 'WM' === $t['art'] ? '#ffffff' : '#b7c1ba' ) );
				}
			}
		},
		'spur'   => array_map( fn( $t ) => array( $t['k'], $t['leute'], $t['titel'] ), $alle ),
	);
}

/** „Gladbachs Rekorde“: das 12:0 als Treppe, eine Stufe je Tor. */
function dct_tb_rekorde() {
	$s    = dct_rekord_hoechster();
	$tore = $s ? dct_rekord_tore( $s ) : array();
	if ( count( $tore ) < 5 ) {
		return null;
	}
	return array(
		'titel'  => 'Gladbachs Rekorde',
		'rubrik' => 'Höchste Siege, Aufholjagden, Serien',
		'jahr'   => '',
		'fuss'   => 'Das ' . $s['tore'] . ':' . $s['gegen'] . ' ' . dct_gegen( $s ) . ' ' . wp_date( 'Y', $s['datum'] ) . ', eine Stufe je Tor',
		'rechts' => function ( $bild ) use ( $tore, $s ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			$h = 590 / count( $tore );
			foreach ( $tore as $i => $t ) {
				$x = 600 + $t[0] * 600 / 93;
				dct_tb_flaeche( $bild, $x, 630 - ( $i + 1 ) * $h, 1200 - $x, $h + 1, '#00803c' );
			}
			dct_tb_text( $bild, $s['tore'] . ':' . $s['gegen'], 'titel', 150, 640, 200, '#46c983' );
		},
		'spur'   => array( $s['tore'], $s['gegen'], $tore ),
	);
}

/** „Tore des Monats“: jeder Monat seit 1971 ein Kästchen, grün die von Gladbach. */
function dct_tb_monatstor() {
	$felder = dct_monatstor_felder();
	$n      = count( dct_monatstore() );
	if ( $n < 10 ) {
		return null;
	}
	return array(
		'titel'  => 'Tore des Monats',
		'rubrik' => $n . ' davon schoss ein Gladbacher',
		'jahr'   => '',
		'fuss'   => "Jedes Kästchen ist ein Monat seit 1971. Grün\u{a0}von Gladbach, mit weißem Kern Tor des Jahres",
		'rechts' => function ( $bild ) use ( $felder ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			// Zwei Blöcke nebeneinander, sonst wären 56 Jahre zu flach.
			$h = 566 / ceil( count( $felder ) / 2 );
			$i = 0;
			foreach ( $felder as $monate ) {
				$spalte = $i >= ceil( count( $felder ) / 2 ) ? 1 : 0;
				$y      = 32 + ( $i - $spalte * ceil( count( $felder ) / 2 ) ) * $h;
				foreach ( $monate as $m => $art ) {
					$x = 632 + $spalte * 276 + ( $m - 1 ) * 21.5;
					if ( 'leer' !== $art ) {
						dct_tb_flaeche( $bild, $x, $y, 19, $h - 3, 'wir' === $art || 'jahr' === $art ? '#46c983' : '#26332c' );
					}
					if ( 'jahr' === $art ) {
						dct_tb_flaeche( $bild, $x + 6, $y + 5, 7, $h - 13, '#ffffff' );
					}
				}
				++$i;
			}
		},
		'spur'   => array( $n, dct_monatstor_daten()['bis'] ),
	);
}

/** „Die Frauen“: die Treppe durch vier Ligen. */
function dct_tb_frauen() {
	$z = dct_frauen_spielzeiten();
	if ( count( $z ) < 20 ) {
		return null;
	}
	return array(
		'titel'  => 'Die Frauen',
		'rubrik' => count( $z ) . ' Spielzeiten, vier Ligen',
		'jahr'   => '',
		'fuss'   => 'Ein Kästchen je Saison. Grün: aufgestiegen, weiß: abgestiegen',
		'rechts' => function ( $bild ) use ( $z ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			$b = 384 / count( $z );
			foreach ( DCT_FRAUEN_LIGEN as $l => $namen ) {
				dct_tb_flaeche( $bild, 636, 75 + 120 * ( $l - 1 ), 530, 1, '#33443b' );
				dct_tb_text( $bild, str_replace( "\u{ad}", '', $namen[1] ), 'text', 20, 636, 75 + 120 * ( $l - 1 ) + 62, '#dbe3de' );
			}
			$i = 0;
			foreach ( $z as $s ) {
				dct_tb_flaeche( $bild, (int) round( 782 + $b * $i++ ), 75 + 120 * ( $s['liga'] - 1 ), (int) round( $b - 3 ), 120, $s['dann'] > 0 ? '#46c983' : ( $s['dann'] < 0 ? '#ffffff' : '#3a5046' ) );
			}
		},
		'spur'   => array( count( $z ), 2 ),
	);
}

/** „Das Sammelalbum“: je Platz ein Kästchen, grün die beklebten. */
function dct_tb_sammel() {
	$p  = array_values( dct_sammel_plaetze() );
	$da = dct_sammel_da( $p );
	if ( ! $da ) {
		return null;
	}
	return array(
		'titel'  => 'Das Sammelalbum',
		'rubrik' => count( $p ) . ' Gladbacher, ' . $da . ' mit Bild',
		'jahr'   => '',
		'fuss'   => 'Ein Kästchen je Spieler. Grün: eingeklebt',
		'rechts' => function ( $bild ) use ( $p ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			foreach ( $p as $i => $x ) {
				dct_tb_flaeche( $bild, 637 + 21 * ( $i % 25 ), 66 + 26 * intdiv( $i, 25 ), 17, 22, $x['foto'] ? '#46c983' : '#2b3a33' );
			}
		},
		'spur'   => array( count( $p ), $da ),
	);
}

/** „Die Geburtsorte“: die Karte mit Mönchengladbach in der Mitte, grün die Mannschaft von heute. */
function dct_tb_wiege() {
	$liste = dct_wiege_liste();
	if ( count( $liste ) < 50 ) {
		return null;
	}
	$jahr  = dct_wiege_start()[0];
	$stadt = count( array_filter( $liste, fn( $e ) => 0 === $e['km'] ) );
	return array(
		'titel'  => 'Geburtsorte',
		'rubrik' => count( $liste ) . ' Gladbacher auf einer Karte',
		'jahr'   => '',
		'fuss'   => 'In der Mitte liegt Mönchengladbach. Grün die Mannschaft von ' . dct_zeit_name( $jahr ),
		'rechts' => function ( $bild ) use ( $liste, $jahr ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			$k     = .62;
			$x0    = 905;
			$y0    = 300;
			$kreis = fn( $x, $y, $d, $f ) => imagefilledellipse( $bild, (int) round( $x * DCT_TB_FEIN ), (int) round( $y * DCT_TB_FEIN ), (int) round( $d * DCT_TB_FEIN ), (int) round( $d * DCT_TB_FEIN ), dct_tb_farbe( $bild, $f ) );
			foreach ( array( 10000, 1000, 100, 10 ) as $i => $km ) {
				$r = 2 * $k * dct_wiege_ring( $km );
				$kreis( $x0, $y0, $r + 3, '#33443b' );
				$kreis( $x0, $y0, $r, array( '#101b17', '#14211c', '#182721', '#1d2e27' )[ $i ] );
			}
			$hell = array_filter( $liste, fn( $e ) => in_array( $jahr, $e['j'], true ) );
			foreach ( array_diff_key( $liste, $hell ) as $e ) {
				$kreis( $x0 + $k * $e['x'], $y0 + $k * $e['y'], 7, '#5d7166' );
			}
			imagesetthickness( $bild, (int) DCT_TB_FEIN );
			foreach ( $hell as $e ) {
				imageline( $bild, (int) ( $x0 * DCT_TB_FEIN ), (int) ( $y0 * DCT_TB_FEIN ), (int) round( ( $x0 + $k * $e['x'] ) * DCT_TB_FEIN ), (int) round( ( $y0 + $k * $e['y'] ) * DCT_TB_FEIN ), dct_tb_farbe( $bild, '#2a6b49' ) );
			}
			foreach ( $hell as $e ) {
				$kreis( $x0 + $k * $e['x'], $y0 + $k * $e['y'], 12, '#46c983' );
			}
		},
		'spur'   => array( count( $liste ), $jahr, $stadt ),
	);
}

/** „Nationalspieler“: jede Saison eine Säule, jeder Spieler im Kader ein Kästchen. */
function dct_tb_nation() {
	$liste = dct_nation_liste();
	if ( count( $liste ) < 50 ) {
		return null;
	}
	$jahre = dct_nation_saisons();
	return array(
		'titel'  => 'Nationalspieler',
		'rubrik' => count( $liste ) . ' Gladbacher mit Länderspielen',
		'jahr'   => '',
		'fuss'   => 'Jedes Kästchen ein Spieler, jede Säule eine Saison. Grün: für Deutschland, hell: für andere Länder',
		'rechts' => function ( $bild ) use ( $jahre ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			$b = 560 / count( $jahre );
			$h = min( 15, 520 / max( array_column( $jahre, 2 ) ) );
			$x = 620;
			foreach ( $jahre as $j ) {
				for ( $i = 0; $i < $j[2]; $i++ ) {
					dct_tb_flaeche( $bild, $x, 575 - $h * ( $i + 1 ), $b - 1.5, $h - 1.5, $i < $j[0] ? '#46c983' : ( $i < $j[0] + $j[1] ? '#dbe3de' : '#26352e' ) );
				}
				$x += $b;
			}
		},
		'spur'   => array( count( $liste ), $jahre ),
	);
}

/** „Ausgerechnet“: eine Zeile je Spieler, grün seine Jahre hier, weiß die Tore gegen uns. */
function dct_tb_ausger() {
	$tore   = dct_ausger_tore();
	$treppe = dct_ausger_treppe();
	if ( count( $tore ) < 100 ) {
		return null;
	}
	return array(
		'titel'  => 'Ausgerechnet',
		'rubrik' => count( $tore ) . ' Tore gegen Gladbach, von Gladbachern',
		'jahr'   => '',
		'fuss'   => 'Jede Zeile ein Spieler. Grün: seine Jahre in Gladbach, weiß: seine Tore gegen Gladbach',
		'rechts' => function ( $bild ) use ( $treppe ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			$h = 560 / count( $treppe );
			$y = 35;
			$k = fn( $p ) => 625 + 5.35 * $p;
			foreach ( $treppe as $z ) {
				dct_tb_flaeche( $bild, $k( 0 ), $y + $h * .62, $k( 100 ) - $k( 0 ), 1, '#33443b' );
				foreach ( $z['zeiten'] as $b ) {
					dct_tb_flaeche( $bild, $k( $b[0] ), $y + $h * .62 - 4, $k( $b[0] + $b[1] ) - $k( $b[0] ), 9, '#46c983' );
				}
				foreach ( $z['baelle'] as $b ) {
					imagefilledellipse( $bild, (int) round( $k( $b[0] ) * DCT_TB_FEIN ), (int) round( ( $y + $h * .62 - 11 * $b[1] * .6 ) * DCT_TB_FEIN ), 14 * DCT_TB_FEIN, 14 * DCT_TB_FEIN, dct_tb_farbe( $bild, '#0a1210' ) );
					imagefilledellipse( $bild, (int) round( $k( $b[0] ) * DCT_TB_FEIN ), (int) round( ( $y + $h * .62 - 11 * $b[1] * .6 ) * DCT_TB_FEIN ), 11 * DCT_TB_FEIN, 11 * DCT_TB_FEIN, dct_tb_farbe( $bild, '#ffffff' ) );
				}
				$y += $h;
			}
		},
		'spur'   => array( count( $tore ), array_keys( $treppe ) ),
	);
}

/** „Vom Punkt“: das Tor mit allen Elfmetern, grün die des besten Schützen. */
function dct_tb_vompunkt() {
	$liste = dct_vompunkt_liste();
	$s     = dct_vompunkt_schuetzen();
	if ( count( $liste ) < 50 ) {
		return null;
	}
	$erster = current( $s );
	$drin   = array_sum( array_column( $s, 'n' ) );
	return array(
		'titel'  => 'Vom Punkt',
		'rubrik' => $drin . ' Elfmeter seit 1965',
		'jahr'   => '',
		'fuss'   => 'Jeder Ball ein Elfmeter für Gladbach. Grün die ' . $erster['n'] . ' von ' . $erster['name'],
		'rechts' => function ( $bild ) use ( $liste, $erster ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			// Das Tor ist dreimal so breit wie hoch und hätte hier kaum Platz: Gezeigt wird die linke Hälfte, rechts läuft es aus dem Bild.
			list( $reihen, $plaetze ) = dct_vompunkt_plaetze();
			$k  = 430 / ( 10 * $reihen );
			$x0 = 640;
			$y0 = 200;
			foreach ( $liste as $i => $e ) {
				$x = $x0 + $plaetze[ $i ][0] * $k;
				$y = $y0 + $plaetze[ $i ][1] * $k;
				if ( $x < 1230 && $y > -20 ) {
					$hex = $e['wer'] === $erster['wer'] ? '#46c983' : '#4c5f55';
					$kreis = fn( $d, $f ) => imagefilledellipse( $bild, (int) round( $x * DCT_TB_FEIN ), (int) round( $y * DCT_TB_FEIN ), (int) round( $d * $k * DCT_TB_FEIN ), (int) round( $d * $k * DCT_TB_FEIN ), dct_tb_farbe( $bild, $f ) );
					$kreis( 7.8, $hex );
					if ( ! $e['drin'] ) {
						$kreis( 5, '#0a1210' );
					}
				}
			}
			dct_tb_flaeche( $bild, $x0 - 22, $y0 - 22, 20, 430 + 22, '#ffffff' );
			dct_tb_flaeche( $bild, $x0 - 22, $y0 - 22, 600, 20, '#ffffff' );
		},
		'spur'   => array( count( $liste ), $drin ),
	);
}

/** „Gladbachs größte Überraschungen“: jedes Spiel ein Kästchen, links die kleinen Chancen, rechts die großen. */
function dct_tb_jahrhundertelf() {
	$elf = array_values( array_filter( array_map( fn( $id ) => dct_gladbacher()[ $id ] ?? null, dct_jelf() ) ) );
	if ( 11 !== count( $elf ) ) {
		return null;
	}
	return array(
		'titel'  => 'Die Jahrhundertelf',
		'rubrik' => 'Gewählt im Jahr 2000',
		'jahr'   => '',
		'fuss'   => "Gladbachs beste Elf aus hundert Jahren. Auf der\u{a0}Seite kannst du sie umstellen",
		'rechts' => function ( $bild ) use ( $elf ) {
			$f = DCT_TB_FEIN;
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#00803c' );
			foreach ( array( array( 612, 0, 3, 618 ), array( 1185, 0, 3, 618 ), array( 612, 615, 576, 3 ), array( 612, 196, 576, 3 ), array( 732, 500, 336, 3 ), array( 732, 500, 3, 115 ), array( 1065, 500, 3, 115 ) ) as $l ) {
				dct_tb_flaeche( $bild, $l[0], $l[1], $l[2], $l[3], '#66b38a' );
			}
			foreach ( dct_jelf_formationen()['4-4-2'] as $i => $p ) {
				$x = 600 + 30 + $p[1] / 100 * 540;
				$y = 14 + $p[2] / 100 * 600;
				$t = dct_gladbacher_nach( $elf[ $i ] );
				$b = dct_tb_breite( $t, 'titel', 30 ) + 18;
				$x = max( 600 + $b / 2 + 18, min( 1200 - $b / 2 - 18, $x ) );
				imagefilledellipse( $bild, (int) round( $x * $f ), (int) round( $y * $f ), 30 * $f, 30 * $f, dct_tb_farbe( $bild, '#ffffff' ) );
				dct_tb_flaeche( $bild, $x - $b / 2, $y + 24, $b, 38, '#0a1210' );
				dct_tb_text( $bild, $t, 'titel', 30, $x, $y + 53, '#ffffff', 'mitte' );
			}
		},
		'spur'   => array_column( $elf, 'id' ),
	);
}

function dct_tb_amt() {
	$namen = array( 'erdgas', 'Datsun', 'Tuborg', 'Diebels', 'Belinea', 'Kyocera', 'Postbank', 'flatex', 'Reuter' );
	return array(
		'titel'  => 'Präsidenten und Manager',
		'rubrik' => 'Und was auf der Brust stand',
		'jahr'   => '',
		'fuss'   => "Zehn Präsidenten, neun Manager und zwölf Trikots seit\u{a0}1948",
		'rechts' => function ( $bild ) use ( $namen ) {
			$f = DCT_TB_FEIN;
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#00803c' );
			foreach ( $namen as $i => $w ) {
				$x = 612 + $i % 3 * 194;
				$y = 14 + intdiv( $i, 3 ) * 204;
				foreach ( range( 0, 48 ) as $n ) {
					dct_tb_flaeche( $bild, $x - 12 + $n * 4.05, $y + 6 + 10 * sin( $n / 48 * M_PI ), 2 === $i % 3 && 48 === $n ? 18 : 4.3, 2.5, '#ffffff' );
				}
				$form = array();
				foreach ( array( 42, 11, 20, 20, 3, 47, 21, 59, 29, 48, 29, 112, 91, 112, 91, 48, 99, 59, 117, 47, 100, 20, 78, 11, 72, 16, 60, 18, 48, 16 ) as $n => $wert ) {
					$form[] = (int) round( ( ( $n % 2 ? $y : $x ) + $wert * 1.5 ) * $f );
				}
				imagefilledpolygon( $bild, $form, dct_tb_farbe( $bild, '#ffffff' ) );
				dct_tb_flaeche( $bild, $x + 50, $y + 6, 8, 20, '#0a1210' );
				dct_tb_flaeche( $bild, $x + 122, $y + 6, 8, 20, '#0a1210' );
				$px = 34;
				while ( $px > 16 && dct_tb_breite( $w, 'titel', $px ) > 84 ) {
					--$px;
				}
				dct_tb_text( $bild, $w, 'titel', $px, $x + 90, $y + 102, '#0a1210', 'mitte' );
			}
		},
		'spur'   => $namen,
	);
}

function dct_tb_ueberraschungen() {
	$saeulen = array_map( 'dct_chancen_bilanz', array_values( dct_chancen_saeulen() ) );
	$erst    = dct_chancen_liste( 's', 1 )[0] ?? null;
	if ( ! $erst || count( $saeulen ) < 40 ) {
		return null;
	}
	return array(
		'titel'  => 'Die größten Überraschungen', // „Gladbachs größte“ bricht so um, dass das g in die Punkte vom Ü läuft
		'rubrik' => $erst['tore'] . ':' . $erst['gegen'] . ' ' . dct_gegen( $erst ) . ' ' . wp_date( 'Y', $erst['datum'] ) . ', Chance vorher: ' . $erst['prozent'][0] . "\u{a0}Prozent",
		'jahr'   => '',
		'fuss'   => "Jedes Kästchen ist ein Bundesligaspiel, links die mit kleinen Chancen. Grün\u{a0}gewonnen, grau\u{a0}unentschieden, schwarz\u{a0}verloren",
		'rechts' => function ( $bild ) use ( $saeulen ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#ffffff' );
			$h = 560 / max( array_map( 'array_sum', $saeulen ) );
			$b = 540 / count( $saeulen );
			foreach ( $saeulen as $i => $s ) {
				$y = 0;
				foreach ( array( '#00803c', '#b7c1ba', '#0a1210' ) as $k => $farbe ) {
					for ( $n = 0; $n < $s[ $k ]; $n++ ) {
						++$y;
						dct_tb_flaeche( $bild, round( 630 + $i * $b, 1 ), 595 - $y * $h, $b - 1, $h - 1, $farbe );
					}
				}
			}
		},
		'spur'   => $saeulen,
	);
}

/** „Der Saisonschal“: rechts der Schal der Saison, ein Streifen je Spiel. Ohne Saison der grünste. */
function dct_tb_schal( $kurz = '' ) {
	$jahr   = '' === $kurz ? ( dct_schal_besondere()[0][0] ?? 0 ) : (int) $kurz;
	$spiele = dct_schal_saisons()[ $jahr ] ?? array();
	if ( ! $spiele || ( '' !== $kurz && dct_schal_kurz( $jahr ) !== $kurz ) ) {
		return null;
	}
	$arten = array_column( $spiele, 'art' );
	return array(
		'titel'  => '' === $kurz ? 'Der Saisonschal' : 'Gladbachs Saison ' . dct_zeit_name( $jahr ) . ' als Schal',
		'rubrik' => '' === $kurz ? 'Jede Saison seit 1965, zum Teilen und Nachstricken' : dct_schal_bilanz( dct_schal_werte( $spiele ) ),
		'jahr'   => '',
		'fuss'   => "Ein Streifen je\u{a0}Ligaspiel. Grün\u{a0}gewonnen, grau\u{a0}unentschieden, schwarz\u{a0}verloren",
		'rechts' => function ( $bild ) use ( $arten ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#f0f3ef' );
			$h    = min( 530 / count( $arten ), 30 );
			$oben = 315 - $h * count( $arten ) / 2;
			for ( $x = 707; $x < 1090; $x += 14 ) {
				dct_tb_flaeche( $bild, $x, $oben - 24, 8, $h * count( $arten ) + 48, '#00803c' );
			}
			foreach ( $arten as $i => $art ) {
				dct_tb_flaeche( $bild, 707, $oben + $i * $h, 386, $h + 1, array( 's' => '#00803c', 'u' => '#b7c1ba', 'n' => '#16211c' )[ $art ] );
			}
			// Zwei rechts, zwei links: Jede zweite Rippe liegt tiefer.
			$furche = imagecolorallocatealpha( $bild, 0, 0, 0, 102 );
			$f      = imagesx( $bild ) / 1200;
			for ( $x = 737; $x < 1090; $x += 48 ) {
				imagefilledrectangle( $bild, (int) round( $x * $f ), (int) round( $oben * $f ), (int) round( ( $x + 18 ) * $f ), (int) round( ( $oben + $h * count( $arten ) ) * $f ), $furche );
			}
		},
		'spur'   => $arten,
		'name'   => 'saisonschal' . ( '' === $kurz ? '' : '-' . $kurz ),
	);
}

/** „Gladbach in Bildern“: das Foto der Seite, sonst das mittlere aus dem Album. */
function dct_tb_fotos() {
	$a = dct_album();
	if ( ! $a ) {
		return null;
	}
	$eigen = dct_foto( dct_album_seite() );
	$da    = array_values( array_filter( $a, fn( $f ) => isset( $f['ort'] ) ) );
	$bild  = $eigen ? $eigen[0] : $da[ intdiv( count( $da ), 2 ) ]['id'] ?? 0;
	// Den Ausschnitt gibt der Beitrag vor, in dem das Foto groß steht.
	$ort   = array_column( $da, 'ort', 'id' )[ $bild ] ?? null;
	$foto  = $ort ? dct_foto( $ort ) : null;
	$wo    = $foto && $foto[0] === $bild ? $foto[1] : '50% 50%';
	return array(
		'titel'  => 'Gladbach in Bildern',
		'rubrik' => count( $a ) . ' Fotos von ' . intdiv( $a[0]['tag'], 10000 ) . ' bis ' . intdiv( end( $a )['tag'], 10000 ),
		'jahr'   => '',
		'fuss'   => dct_tb_bildzeile( $bild ),
		'rechts' => fn( $b ) => dct_tb_foto( $b, $bild, $wo, array( 600, 0, 600, 630 ) ),
		'spur'   => array( $bild, $wo, get_post_field( 'post_modified', $bild ) ),
	);
}

/** „Transfers und Gerüchte“: rechts die fünf Stufen. Namen stehen keine da, denn ein geteiltes Bild bleibt stehen, auch wenn das Gerücht vom Tisch ist. */
function dct_tb_transfers() {
	return array(
		'titel'  => 'Transfers und Gerüchte',
		'rubrik' => 'Wer kommt, wer geht und wie wahrscheinlich das ist',
		'jahr'   => '',
		'fuss'   => "Jedes Gerücht bekommt eine von fünf Stufen, und\u{a0}jede\u{a0}Quelle\u{a0}steht\u{a0}dabei",
		'rechts' => function ( $bild ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#ffffff' );
			$y = 45;
			foreach ( DCT_STUFEN as $nr => $s ) {
				dct_tb_text( $bild, $s[0], 'titel', 34, 630, $y + 32, '#0a1210' );
				for ( $i = 0; $i < 10; $i++ ) {
					dct_tb_flaeche( $bild, 630 + $i * 54.4, $y + 48, 50.4, 34, $i < 2 * $nr - 1 ? '#00803c' : '#dbe2dd' );
				}
				$y += 114;
			}
		},
		'spur'   => array_column( DCT_STUFEN, 0 ),
	);
}

/** „Zu Hause“: rechts die Tribüne am Bökelberg, jeder Platz ein Heimspiel. */
function dct_tb_zu_hause() {
	$reihen = array_values( dct_heim_reihen( false ) );
	if ( count( $reihen ) < 30 ) {
		return null;
	}
	return array(
		'titel'  => 'Zu Hause',
		'rubrik' => number_format( count( dct_heim_spiele() ), 0, ',', '.' ) . ' Heimspiele auf zwei Tribünen',
		'jahr'   => '',
		'fuss'   => "Jeder Platz ein Ligaspiel, jede Reihe eine Saison am\u{a0}Bökelberg. Grün\u{a0}gewonnen, grau\u{a0}unentschieden",
		'rechts' => function ( $bild ) use ( $reihen ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			$h = 580 / count( $reihen );
			foreach ( $reihen as $i => $spiele ) {
				$n = count( $spiele );
				$b = ( 430 + 3 * $i ) / $n;
				foreach ( $spiele as $k => $s ) {
					$t    = ( $k - ( $n - 1 ) / 2 ) / ( $n / 2 );
					$hoch = $h * array( 's' => .76, 'u' => .5, 'n' => .24 )[ $s['art'] ];
					dct_tb_flaeche( $bild, 900 + ( $k - ( $n - 1 ) / 2 ) * $b - $b * .38, 612 - $i * $h - 14 * ( 1 - $t * $t ) - $hoch, $b * .76, $hoch, array( 's' => '#46c983', 'u' => '#c3cdc6', 'n' => '#55655c' )[ $s['art'] ] );
				}
			}
		},
		'spur'   => array_map( 'count', $reihen ),
	);
}

/** „Alle Gladbacher“: jeder Streifen ein Spieler, von seinem ersten bis zu seinem letzten Jahr, grün der mit den meisten Ligaspielen. */
function dct_tb_gladbacher_alle() {
	$band = dct_gladbacher_band();
	if ( count( $band ) < 50 ) {
		return null;
	}
	$von   = min( array_column( $band, 1 ) );
	$jahre = max( array_column( $band, 2 ) ) + 1 - $von;
	$meist = max( array_column( $band, 3 ) );
	$wer   = array_values( array_filter( $band, fn( $x ) => $x[3] === $meist ) )[0][0];
	return array(
		'titel'  => 'Alle Gladbacher',
		'rubrik' => count( dct_gladbacher() ) . ' Spieler, jeder mit eigener Seite',
		'jahr'   => '',
		'fuss'   => 'Jeder Streifen ein Spieler, vom ersten bis zum letzten Jahr, grün ist ' . str_replace( ' ', "\u{a0}", dct_gladbacher()[ $wer ]['n'] ),
		'rechts' => function ( $bild ) use ( $band, $von, $jahre, $wer ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#ffffff' );
			$h = 570 / count( $band );
			foreach ( $band as $i => $x ) {
				$ist = $x[0] === $wer;
				dct_tb_flaeche( $bild, 630 + ( $x[1] - $von ) / $jahre * 540, 30 + $i * $h - ( $ist ? 2 : 0 ), max( 4, ( $x[2] + 1 - $x[1] ) / $jahre * 540 - 1 ), $ist ? $h + 4 : max( 1, $h - .5 ), $ist ? '#00803c' : '#c3cdc6' );
			}
		},
		'spur'   => array( count( $band ), $wer ),
	);
}

/** Ein Gladbacher: ab zehn Bundesligatoren jedes als Punkt, von links nach rechts die Spielzeiten, von oben nach unten die Minuten. Sonst groß, was ihn ausmacht. */
function dct_tb_gladbacher( $id ) {
	$e = dct_gladbacher()[ $id ] ?? null;
	if ( ! $e ) {
		return null;
	}
	$s    = $e['wer'] ? dct_torjaeger()[ $e['wer'] ] ?? null : null;
	$k    = array( 'titel' => $e['n'], 'rubrik' => dct_gladbacher_wer( $e ), 'jahr' => '', 'name' => 'gladbacher-' . $id );
	$gruen = fn( $bild ) => dct_tb_flaeche( $bild, 600, 0, 600, 630, '#00803c' );
	if ( $s && $s['liga'] > 9 ) {
		$d     = dct_torseite( $s );
		$jahre = array_keys( $d['saisons'] );
		$orte  = array_map( fn( $t ) => dct_torseite_ort( $t, $jahre, $d['laenge'] ), $d['tore'] );
		return $k + array(
			'fuss'   => 'Jeder Punkt eins seiner ' . count( $orte ) . ' Tore: links die ersten, rechts die letzten, oben Anpfiff, unten Abpfiff',
			'rechts' => function ( $bild ) use ( $orte, $gruen ) {
				$gruen( $bild );
				$f = imagesx( $bild ) / 1200;
				$r = (int) round( ( count( $orte ) > 120 ? 15 : ( count( $orte ) > 40 ? 20 : 26 ) ) * $f );
				foreach ( $orte as $o ) {
					imagefilledellipse( $bild, (int) round( ( 630 + $o[0] * 540 ) * $f ), (int) round( ( 34 + $o[1] * 562 ) * $f ), $r, $r, dct_tb_farbe( $bild, '#ffffff' ) );
				}
			},
			'spur'   => count( $orte ),
		);
	}
	$satz = fn( $html ) => trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) );
	$x    = dct_gladbacher_besonderes( $e, $s )[0] ?? null;
	$wort = $x ? $satz( $x['wort'] ) : ( $e['sp'] ? (string) $e['sp'] : (string) ( $e['z'][0][0] ?? '' ) );
	$fuss = $x ? $satz( $x['text'] ) : ( $e['sp'] ? dct_menge( $e['sp'], 'Ligaspiel', 'Ligaspiele' ) . ' für Gladbach' : 'Seit diesem Jahr ein Gladbacher' );
	if ( '' === $wort ) {
		return null;
	}
	return $k + array(
		'fuss'   => $fuss,
		'rechts' => function ( $bild ) use ( $wort, $gruen ) {
			$gruen( $bild );
			$zeilen = array( $wort );
			$px     = 330;
			$passt  = fn( $z, $px ) => max( array_map( fn( $t ) => dct_tb_breite( $t, 'titel', $px ), $z ) ) <= 520;
			// Lange Wörter in zwei Zeilen, wenn sie dadurch größer werden.
			if ( substr_count( $wort, ' ' ) && mb_strlen( $wort ) > 6 ) {
				$teile = explode( ' ', $wort );
				$beste = null;
				for ( $i = 1; $i < count( $teile ); $i++ ) {
					$z     = array( implode( ' ', array_slice( $teile, 0, $i ) ), implode( ' ', array_slice( $teile, $i ) ) );
					$breit = max( array_map( fn( $t ) => dct_tb_breite( $t, 'titel', 100 ), $z ) );
					$beste = ! $beste || $breit < $beste[0] ? array( $breit, $z ) : $beste;
				}
				$zeilen = $beste[1];
			}
			$px = min( $px, 440 / count( $zeilen ) );
			while ( ! $passt( $zeilen, $px ) && $px > 40 ) {
				$px -= 4;
			}
			$hoch = $px * ( count( $zeilen ) - 1 );
			foreach ( $zeilen as $i => $t ) {
				dct_tb_text( $bild, $t, 'titel', $px, 900, 315 + $px * .35 - $hoch / 2 + $i * $px, '#ffffff', 'mitte' );
			}
		},
		'spur'   => $wort,
	);
}

/** Ein Trainer: jedes Ligaspiel als Stufe. */
function dct_tb_bank( $kurz ) {
	$b = dct_bank_alle()[ $kurz ] ?? null;
	if ( ! $b ) {
		return null;
	}
	$d = dct_bank( $b );
	return array(
		'titel'  => $b['name'],
		'rubrik' => 'Trainer in ' . count( $d['spiele'] ) . ' Ligaspielen von Gladbach',
		'jahr'   => '',
		'fuss'   => 'Jeder Sieg ist eine Stufe nach oben, jede Niederlage eine nach unten. ' . number_format( dct_bank_schnitt( $b ), 2, ',', '' ) . " Punkte je\u{a0}Bundesligaspiel",
		'rechts' => function ( $bild ) use ( $d ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			$hoehe = $d['oben'] - $d['unten'] + 1;
			$h     = min( 540 / $hoehe, 60 );
			$b     = min( 520 / $d['breit'], 60 );
			$oben  = 315 - $h * $hoehe / 2;
			$links = 900 - $b * $d['breit'] / 2;
			$fug   = count( $d['spiele'] ) > 90 ? 0 : 2;
			$null  = $oben + ( $d['oben'] + .5 ) * $h;
			foreach ( $d['spiele'] as $s ) {
				if ( $s['stand'] ) {
					dct_tb_flaeche( $bild, $links + $s['x'] * $b, min( $null, $null - $s['stand'] * $h ), $b + 1, abs( $s['stand'] ) * $h, $s['stand'] > 0 ? '#0f3524' : '#202c27' );
				}
			}
			dct_tb_flaeche( $bild, $links, $oben + ( $d['oben'] + .5 ) * $h - 1, $b * $d['breit'], 2, '#ffffff' );
			foreach ( $d['spiele'] as $s ) {
				$y = $oben + ( $d['oben'] + .5 - max( $s['stand'], $s['davor'] ) ) * $h;
				if ( 'u' === $s['art'] ) {
					dct_tb_flaeche( $bild, $links + $s['x'] * $b, $y - 3, max( 2.5, $b - $fug ), 6, '#c3cdc6' );
				} else {
					dct_tb_flaeche( $bild, $links + $s['x'] * $b, $y, max( 2.5, $b - $fug ), max( 6, $h - $fug ), 's' === $s['art'] ? '#46c983' : '#55655c' );
				}
			}
		},
		'spur'   => array_column( $d['spiele'], 'stand' ),
		'name'   => 'trainer-' . $kurz,
	);
}

/** „Große Abende“: der Abend von Florenz 2017 als Kurve, unter der Linie liegt Gladbach hinten. */
function dct_tb_abende() {
	$da = dct_abende_florenz();
	if ( ! $da ) {
		return null;
	}
	list( $stuecke, $laenge, $hoch, $tief ) = $da;
	return array(
		'titel'  => 'Große Abende',
		'rubrik' => count( dct_abende() ) . ' Abende im DFB-Pokal und im Europapokal',
		'jahr'   => '',
		'fuss'   => "Hin- und Rückspiel gegen Florenz 2017: erst drei\u{a0}Tore\u{a0}hinten, am\u{a0}Ende eins\u{a0}vorn",
		'rechts' => function ( $bild ) use ( $stuecke, $laenge, $hoch, $tief ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#ffffff' );
			$b   = 540 / $laenge;
			$tor = 480 / ( $hoch + $tief );
			for ( $i = 0; $i <= $hoch + $tief; $i++ ) {
				dct_tb_flaeche( $bild, 630, 75 + $i * $tor - 1, 540, 2, '#dfe5e1' );
			}
			foreach ( $stuecke as list( $von, $bis, $stand ) ) {
				dct_tb_flaeche( $bild, 630 + $von * $b, 75 + ( $hoch - max( 0, $stand ) ) * $tor, ( $bis - $von ) * $b + .5, abs( $stand ) * $tor, $stand > 0 ? '#00803c' : '#0a1210' );
			}
			dct_tb_flaeche( $bild, 630, 75 + $hoch * $tor - 3, 540, 6, '#0a1210' );
		},
		'spur'   => array( $stuecke, count( dct_abende() ) ),
	);
}

/** „Geschichte“: die Kurve durch alle Tabellenplätze, Meisterschaften als Punkte, die laufende Saison weiß. */
function dct_tb_geschichte() {
	$zeiten = dct_profil_zeiten();
	$seite  = dct_chronik_seite();
	if ( ! $seite || count( $zeiten ) < 10 ) {
		return null;
	}
	return array(
		'titel'  => get_the_title( $seite ),
		'rubrik' => 'Gladbachs Geschichte von 1900 bis heute',
		'jahr'   => '',
		'fuss'   => "Jede Ecke ist eine Saison seit 1965, oben\u{a0}Platz\u{a0}1. Große\u{a0}Punkte\u{a0}sind Meisterschaften",
		'rechts' => function ( $bild ) use ( $zeiten ) {
			$f = DCT_TB_FEIN;
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#00803c' );
			dct_tb_flaeche( $bild, 600, 530, 600, 100, '#006b32' );
			$weiss = dct_tb_farbe( $bild, '#ffffff' );
			$n     = count( $zeiten ) - 1;
			$orte  = array_map( fn( $i ) => array( ( 636 + $i / $n * 520 ) * $f, ( 70 + dct_chronik_x( $zeiten[ $i ] ) / 92 * 500 ) * $f ), array_keys( $zeiten ) );
			foreach ( $orte as $i => $o ) {
				if ( $i ) {
					// Ein Strich aus lauter Kreisen hat überall runde Ecken.
					list( $x, $y ) = $orte[ $i - 1 ];
					$schritte      = max( 1, (int) ( hypot( $o[0] - $x, $o[1] - $y ) / 2 ) );
					for ( $k = 0; $k <= $schritte; $k++ ) {
						imagefilledellipse( $bild, (int) round( $x + ( $o[0] - $x ) * $k / $schritte ), (int) round( $y + ( $o[1] - $y ) * $k / $schritte ), 7 * $f, 7 * $f, $weiss );
					}
				}
			}
			foreach ( $orte as $i => $o ) {
				if ( in_array( 'Meister', $zeiten[ $i ]['titel'], true ) || $i === $n ) {
					imagefilledellipse( $bild, (int) $o[0], (int) $o[1], 26 * $f, 26 * $f, $weiss );
				}
				if ( $i === $n ) {
					imagefilledellipse( $bild, (int) $o[0], (int) $o[1], 14 * $f, 14 * $f, dct_tb_farbe( $bild, '#0a1210' ) );
				}
			}
		},
		'spur'   => array_map( fn( $z ) => array( $z['jahr'], $z['platz'], $z['liga'] ), $zeiten ),
	);
}

/** „Auswärts“: die Karte mit allen Reisen in Deutschland. */
function dct_tb_auswaerts() {
	$reisen = dct_reisen();
	if ( ! $reisen ) {
		return null;
	}
	$orte = dct_reise_orte();
	return array(
		'titel'  => 'Auswärts seit 1965',
		'rubrik' => number_format( count( $reisen ), 0, ',', '.' ) . ' Reisen auf einer Karte',
		'jahr'   => '',
		'fuss'   => dct_reise_fazit( dct_reise_km( $reisen ) ) . ': ' . number_format( dct_reise_km( $reisen ), 0, ',', '.' ) . ' Kilometer Luftlinie in ' . count( $orte ) . ' Städte',
		'rechts' => function ( $bild ) use ( $orte ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#121d18' );
			$f = DCT_TB_FEIN;
			$k = 630 / 860;
			$x = fn( $km ) => (int) round( ( 662 + $km * $k ) * $f );
			$y = fn( $km ) => (int) round( ( 315 + $km * $k ) * $f );
			foreach ( dct_karte()['land']['DE'] as $r ) {
				$ecken = array();
				$px    = 0;
				$py    = 0;
				foreach ( array_chunk( $r, 2 ) as $schritt ) {
					$px     += $schritt[0];
					$py     += $schritt[1];
					$ecken[] = $x( $px );
					$ecken[] = $y( $py );
				}
				imagefilledpolygon( $bild, $ecken, dct_tb_farbe( $bild, '#1e2f27' ) );
			}
			$orte = array_filter( $orte, fn( $o ) => $o['inland'] );
			$hell = imagecolorallocatealpha( $bild, 240, 243, 239, 88 );
			foreach ( $orte as $o ) {
				imagesetthickness( $bild, (int) round( ( 1 + count( $o['spiele'] ) * .06 ) * $f ) );
				imageline( $bild, $x( 0 ), $y( 0 ), $x( $o['x'] ), $y( $o['y'] ), $hell );
			}
			foreach ( $orte as $o ) {
				$b = $o['bilanz'];
				$d = (int) round( 2 * ( 3 + 1.7 * sqrt( count( $o['spiele'] ) ) ) * $f );
				$n = $b[0] < $b[2];
				imagefilledellipse( $bild, $x( $o['x'] ), $y( $o['y'] ), $d + 2 * $f, $d + 2 * $f, dct_tb_farbe( $bild, $n ? '#a9b8b0' : '#0a1210' ) );
				imagefilledellipse( $bild, $x( $o['x'] ), $y( $o['y'] ), $d, $d, dct_tb_farbe( $bild, $n ? '#55655c' : ( $b[0] > $b[2] ? '#46c983' : '#c3cdc6' ) ) );
			}
			imagefilledellipse( $bild, $x( 0 ), $y( 0 ), 15 * $f, 15 * $f, dct_tb_farbe( $bild, '#ffffff' ) );
		},
		'spur'   => array( count( $reisen ), dct_reise_km( $reisen ) ),
	);
}

/** Das Spielarchiv: jedes Ergebnis ein Feld, je dunkler, desto öfter. */
function dct_tb_spielarchiv() {
	$alle = dct_alle_spiele();
	if ( ! $alle ) {
		return null;
	}
	$zahl = array();
	foreach ( $alle as $s ) {
		$k          = min( 8, $s['tore'] ) . ':' . min( 7, $s['gegen'] );
		$zahl[ $k ] = ( $zahl[ $k ] ?? 0 ) + 1;
	}
	$farben = array(
		's' => array( '#d3eadc', '#a3d3b7', '#5cb084', '#00803c', '#005c2b' ),
		'u' => array( '#e6ebe8', '#d9e0dc', '#cbd3ce', '#b7c1ba', '#a3afa8' ),
		'n' => array( '#5f6b65', '#48544e', '#323d37', '#1d2823', '#0a1210' ),
	);
	return array(
		'titel'  => 'Das Spielarchiv',
		'rubrik' => number_format( count( $alle ), 0, ',', '.' ) . ' Ligaspiele seit 1965',
		'jahr'   => '',
		'fuss'   => "Jedes Feld ist ein Ergebnis, je dunkler, desto öfter. Grün\u{a0}gewonnen, grau\u{a0}unentschieden, schwarz\u{a0}verloren",
		'rechts' => function ( $bild ) use ( $zahl, $farben ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#ffffff' );
			$hoch = max( $zahl );
			for ( $g = 0; $g <= 7; $g++ ) {
				for ( $t = 0; $t <= 8; $t++ ) {
					$n   = $zahl[ "$t:$g" ] ?? 0;
					$art = $t > $g ? 's' : ( $t === $g ? 'u' : 'n' );
					$w   = dct_stufe( $n, $hoch );
					dct_tb_flaeche( $bild, 630 + $t * 60, 75 + $g * 60, 57, 57, $w ? $farben[ $art ][ $w - 1 ] : '#f0f3ef' );
					if ( $n && $t < 5 && $g < 5 ) {
						dct_tb_text( $bild, "$t:$g", 'titel', 26, 630 + $t * 60 + 28.5, 75 + $g * 60 + 37, 'n' === $art || ( 's' === $art && $w > 3 ) ? '#ffffff' : '#0a1210', 'mitte' );
					}
				}
			}
		},
		'spur'   => $zahl,
	);
}

/** „Gladbachs Kader“: jede Zeile ein Spieler, jede Spalte ein Ligaspiel. Je breiter das Grün, desto länger auf dem Platz. */
function dct_tb_kader() {
	$reihen = dct_spieler_reihen();
	if ( count( $reihen ) < 11 ) {
		return null;
	}
	return array(
		'titel'  => 'Gladbachs Kader',
		'rubrik' => 'Alle ' . count( dct_spieler_daten()['spieler'] ) . ' Profis mit ' . dct_spieler_was(),
		'jahr'   => '',
		'fuss'   => "Jede Zeile ist ein Spieler, jede Spalte ein Ligaspiel. Je\u{a0}mehr\u{a0}Grün, desto länger auf dem Platz",
		'rechts' => function ( $bild ) use ( $reihen ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#ffffff' );
			$h = 570 / count( $reihen );
			$b = 540 / count( $reihen[0] );
			foreach ( $reihen as $i => $r ) {
				foreach ( $r as $j => $m ) {
					dct_tb_flaeche( $bild, 630 + $j * $b, 30 + $i * $h, $b - 4, $h - 4, '#e4e9e5' );
					if ( $m ) {
						dct_tb_flaeche( $bild, 630 + $j * $b, 30 + $i * $h, ( $b - 4 ) * $m, $h - 4, '#00803c' );
					}
				}
			}
		},
		'spur'   => $reihen,
	);
}

/** Ein Spieler: die Rückennummer wie auf dem Trikot, dazu, was gerade auffällt. */
function dct_tb_profi( $kurz ) {
	$s = dct_spieler_alle()[ $kurz ] ?? null;
	if ( ! $s ) {
		return null;
	}
	return array(
		'titel'  => $s['name'],
		'rubrik' => $s['pos'],
		'jahr'   => '',
		'fuss'   => dct_spieler_weg( $s ) ? dct_spieler_wer( $s ) : dct_spieler_fazit( $s ) . ' Stand nach ' . dct_menge( (int) dct_spieler_daten()['spieltag'], 'Spieltag', 'Spieltagen' ),
		'rechts' => function ( $bild ) use ( $s ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#00803c' );
			$px = $s['nr'] > 9 ? 560 : 640;
			dct_tb_text( $bild, (string) $s['nr'], 'titel', $px, 900, 315 + $px * .35, '#ffffff', 'mitte' );
		},
		'spur'   => $s['nr'],
		'name'   => 'spieler-' . $kurz,
	);
}

/** Zwei Spieler: links der eine in Grün, rechts der andere in Schwarz, dazwischen die Werte. */
function dct_tb_vergleich( $kurz = '' ) {
	$alle = dct_spieler_daten()['spieler'];
	$paar = array_values( array_filter( array_map( fn( $k ) => $alle[ $k ] ?? null, explode( '~', $kurz ) ) ) );
	$paar = 2 === count( $paar ) ? $paar : ( dct_spieler_paare()[0] ?? null );
	if ( ! $paar ) {
		return null;
	}
	$zeilen = dct_spieler_zeilen( $paar[0], $paar[1] );
	$werte  = array_slice( dct_spieler_weit( $zeilen ), 0, 6 );
	if ( count( $werte ) < 4 ) {
		return null;
	}
	$namen = array_map( 'dct_spieler_nachname', $paar );
	return array(
		'titel'  => '' === $kurz ? ( dct_spieler_gewertet( $zeilen ) ? 'Wer ist besser?' : 'Zwei im Vergleich' ) : $namen[0] . ' oder ' . $namen[1] . '?',
		'rubrik' => 'Spielervergleich',
		'jahr'   => '',
		'fuss'   => ( '' === $kurz ? 'Zwei Gladbacher nebeneinander, Wert für Wert. Im Bild ' . $namen[0] . ' und ' . $namen[1] : dct_spieler_urteil( $paar[0], $paar[1], $zeilen ) . ( dct_spieler_gewertet( $zeilen ) ? ' Im Bild die größten Unterschiede' : '' ) ),
		'rechts' => function ( $bild ) use ( $werte, $namen ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#ffffff' );
			foreach ( $namen as $i => $n ) {
				$px = 46;
				while ( dct_tb_breite( $n, 'titel', $px ) > 255 && $px > 24 ) {
					$px -= 2;
				}
				dct_tb_text( $bild, $n, 'titel', $px, $i ? 1170 : 630, 66, $i ? '#0a1210' : '#00803c', $i ? 'rechts' : 'links' );
			}
			foreach ( $werte as $i => $w ) {
				$y    = 96 + ( 6 - count( $werte ) ) * 43 + $i * 86;
				$hoch = max( 0.0001, (float) $w[1], (float) $w[2] );
				dct_tb_text( $bild, str_replace( "\u{ad}", '', $w[0] ), 'text', 21, 900, $y + 22, '#4b5a52', 'mitte' );
				foreach ( array( 1, 2 ) as $k ) {
					$b = max( 0, 185 * (float) $w[ $k ] / $hoch );
					if ( $b > 1 ) {
						dct_tb_flaeche( $bild, 1 === $k ? 897 - $b : 903, $y + 33, $b, 30, 1 === $k ? '#00803c' : '#0a1210' );
					}
					dct_tb_text( $bild, $w[ $k + 2 ], 'titel', 32, 1 === $k ? 630 : 1170, $y + 59, 1 === $k ? '#00803c' : '#0a1210', 1 === $k ? 'links' : 'rechts' );
				}
			}
		},
		'spur'   => array( $namen, $werte ),
		'name'   => '' === $kurz ? 'vergleich' : 'vergleich-' . str_replace( '~', '-', $kurz ),
	);
}

/** Stadionheft: der Titel des Hefts, dahinter schaut die nächste Seite hervor. */
function dct_tb_stadionheft() {
	$s = dct_heft_spiel();
	if ( ! $s ) {
		return null;
	}
	$teams = $s['heim'] ? array( 'Gladbach', $s['gegner'] ) : array( $s['gegner'], 'Gladbach' );
	return array(
		'titel'  => 'Das Stadionheft',
		'rubrik' => 'Zum Drucken und Falten',
		'jahr'   => '',
		'fuss'   => 'Acht kleine Seiten auf einem Blatt A4: Tabelle, Chancen, alle Duelle und Platz für deine Elf',
		'rechts' => function ( $bild ) use ( $teams, $s ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#f0f3ef' );
			dct_tb_flaeche( $bild, 762, 72, 358, 506, '#b7c1ba' );
			dct_tb_flaeche( $bild, 744, 62, 358, 506, '#ffffff' );
			dct_tb_flaeche( $bild, 700, 52, 358, 506, '#00803c' );
			$y = 100;
			foreach ( $teams as $i => $wer ) {
				$px = 112;
				while ( dct_tb_breite( $wer, 'titel', $px ) > 302 && $px > 30 ) {
					$px -= 2;
				}
				$y += $px * .82;
				dct_tb_text( $bild, $wer, 'titel', $px, 728, $y, '#ffffff' );
				if ( ! $i ) {
					dct_tb_text( $bild, 'gegen', 'fett', 20, 729, $y + 38, '#ffffff' );
					$y += 52;
				}
			}
			if ( $s['pokal'] ) {
				dct_tb_text( $bild, 'DFB-Pokal', 'titel', 58, 728, 526, '#ffffff' );
				return;
			}
			$zahl = (int) $s['nummer'] . '.';
			dct_tb_text( $bild, $zahl, 'titel', 176, 724, 526, '#ffffff' );
			dct_tb_text( $bild, 'Spieltag', 'titel', 42, 740 + dct_tb_breite( $zahl, 'titel', 176 ), 526, '#ffffff' );
		},
		'spur'   => array( $teams, $s['zeit'], $s['nummer'] ),
	);
}

/** Die Karte eines Schiedsrichters: jedes Spiel ein Feld in seiner Farbe, mit dem Ergebnis. */
function dct_tb_pfeife_felder( $spiele ) {
	return function ( $bild ) use ( $spiele ) {
		dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
		$zahl   = count( $spiele );
		$breit  = min( $zahl, max( 1, (int) ceil( sqrt( $zahl ) ) ) );
		$hoch   = (int) ceil( $zahl / $breit );
		$feld   = min( 240, 548 / max( $breit, $hoch ) );
		$links  = 900 - $feld * $breit / 2;
		$oben   = 315 - $feld * $hoch / 2;
		$farbe  = array( 's' => array( '#00803c', '#ffffff' ), 'u' => array( '#c3cdc6', '#0a1210' ), 'n' => array( '#55655c', '#ffffff' ), 'x' => array( '#202c27', '#ffffff' ) );
		foreach ( $spiele as $i => $s ) {
			$x = $links + $i % $breit * $feld;
			$y = $oben + intdiv( $i, $breit ) * $feld;
			dct_tb_flaeche( $bild, $x + 2, $y + 2, $feld - 4, $feld - 4, $farbe[ $s['art'] ][0] );
			dct_tb_text( $bild, $s['tore'] . ':' . $s['gegen'], 'titel', $feld * .42, $x + $feld / 2, $y + $feld * .64, $farbe[ $s['art'] ][1], 'mitte' );
		}
	};
}

/** Die Seite „Die Schiedsrichter“: die Karte mit den meisten Spielen. */
function dct_tb_pfeifen() {
	$viele = dct_pfeife_viele();
	if ( ! $viele ) {
		return null;
	}
	$p = $viele[0];
	return array(
		'titel'  => 'Die Schiedsrichter',
		'rubrik' => count( dct_pfeife_daten()['wer'] ) . ' Namen von 1965 bis 2008',
		'jahr'   => '',
		'fuss'   => $p['name'] . ' war ' . $p['zahl'] . '-mal da, öfter als jeder andere. ' . dct_mal( $p['s'], true ) . " gewann\u{a0}Gladbach",
		'rechts' => dct_tb_pfeife_felder( $p['spiele'] ),
		'spur'   => array( $p['kurz'], $p['zahl'], $p['s'] ),
	);
}

/** Ein einzelner Schiedsrichter. */
function dct_tb_pfeife( $kurz ) {
	$p = dct_pfeife( $kurz );
	if ( ! $p ) {
		return null;
	}
	$s = $p['spiele'][0];
	return array(
		'titel'  => $p['name'],
		'rubrik' => 1 === count( $p['spiele'] ) ? 'Schiedsrichter in einem Spiel von Gladbach' : 'Schiedsrichter in ' . $p['zahl'] . ' Spielen von Gladbach',
		'jahr'   => '',
		'fuss'   => 1 === count( $p['spiele'] ) ? ucfirst( dct_gegen( $s ) ) . ', ' . wp_date( 'j. F Y', $s['zeit'] ) : dct_pfeife_bilanz( $p ) . ', ' . dct_pfeife_jahre( $p ),
		'rechts' => dct_tb_pfeife_felder( $p['spiele'] ),
		'spur'   => array( $p['kurz'], $p['zahl'], $p['s'], $p['n'] ),
	);
}

/** „Über wie viele Ecken?“: die Treppe von Netzer zu Reus. */
function dct_tb_ecken() {
	$weg = dct_ecken_weg( ...DCT_ECKEN_START );
	if ( count( $weg ) < 3 ) {
		return null;
	}
	$leute = array_map( fn( $id ) => dct_ecken_leute()[ $id ], $weg );
	return array(
		'titel'  => 'Über wie viele Ecken?',
		'rubrik' => preg_replace( '/^\S+ /', '', $leute[0]['n'] ) . ' und ' . preg_replace( '/^\S+ /', '', end( $leute )['n'] ) . ': ' . lcfirst( dct_ecken_titel( $weg ) ),
		'jahr'   => '',
		'fuss'   => 'Wähl zwei Gladbacher und sieh, über welche Mitspieler sie sich kennen',
		'rechts' => function ( $bild ) use ( $leute ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			$jahre = array_merge( ...array_column( $leute, 'j' ) );
			$von   = min( $jahre );
			$k     = fn( $j ) => 640 + 520 * ( $j - $von ) / ( max( $jahre ) + 1 - $von );
			$h     = 540 / count( $leute );
			foreach ( $leute as $i => $e ) {
				$y = 45 + $i * $h;
				if ( isset( $leute[ $i + 1 ] ) ) {
					foreach ( dct_ecken_stuecke( array_values( array_intersect( $e['j'], $leute[ $i + 1 ]['j'] ) ) ) as $s ) {
						dct_tb_flaeche( $bild, $k( $s[0] ), $y, $k( $s[1] + 1 ) - $k( $s[0] ), $h, '#ffffff' );
					}
				}
				foreach ( dct_ecken_stuecke( $e['j'] ) as $s ) {
					dct_tb_flaeche( $bild, $k( $s[0] ), $y, $k( $s[1] + 1 ) - $k( $s[0] ), 26, '#46c983' );
				}
			}
		},
		'spur'   => array( $weg ),
	);
}

/** „Die U23“: jede Saison seit 1980 als Säule, grün die vier ersten Plätze. */
function dct_tb_u23() {
	$alle = dct_u23_plaetze();
	$n    = count( dct_u23_spiele() );
	if ( count( $alle ) < 20 || ! $n ) {
		return null;
	}
	return array(
		'titel'  => 'Die U23',
		'rubrik' => $n . ' Ligaspiele seit 1997',
		'jahr'   => '',
		'fuss'   => 'Eine Säule je Saison seit 1980. Grün: Platz 1',
		'rechts' => function ( $bild ) use ( $alle ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			$b = 530 / count( $alle );
			$i = 0;
			foreach ( $alle as $z ) {
				$h = 500 * ( 19 - $z[1] ) / 18;
				dct_tb_flaeche( $bild, (int) round( 635 + $b * $i ), (int) round( 565 - $h ), (int) round( $b - 3 ), (int) round( $h ), 1 === $z[1] ? '#46c983' : '#3a5046' );
				++$i;
			}
		},
		'spur'   => array( count( $alle ), $n ),
	);
}

/** „Die Jugend“: die Messlatte, links die U17, rechts die U19, grün die Jahre als Erster der Staffel. */
function dct_tb_jugend() {
	$da = array( -1 => dct_jugend_plaetze( 'u17' ), 1 => dct_jugend_plaetze( 'u19' ) );
	$n  = dct_jugend_anzahl();
	if ( ! $n || ! $da[-1] || ! $da[1] ) {
		return null;
	}
	return array(
		'titel'  => 'Die Jugend',
		'rubrik' => $n . ' Spiele von U17 und U19',
		'jahr'   => '',
		'fuss'   => 'Eine Marke je Saison. Links U17, rechts U19. Oben ist Platz 1',
		'rechts' => function ( $bild ) use ( $da ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			$tief = max( array_map( 'max', $da ) );
			$h    = 520 / $tief;
			dct_tb_flaeche( $bild, 872, 40, 56, 550, '#ffffff' );
			for ( $i = 0; $i <= $tief; $i++ ) {
				dct_tb_flaeche( $bild, 872, 55 + $i * $h, 18, 3, '#0a1210' );
				dct_tb_flaeche( $bild, 910, 55 + $i * $h, 18, 3, '#0a1210' );
			}
			foreach ( $da as $seite => $plaetze ) {
				$schon = array();
				foreach ( $plaetze as $platz ) {
					$i = $schon[ $platz ] = ( $schon[ $platz ] ?? -1 ) + 1;
					dct_tb_flaeche( $bild, $seite > 0 ? 942 + 34 * $i : 830 - 34 * $i, 55 + ( $platz - 1 ) * $h + 11, 28, $h - 20, 1 === $platz ? '#46c983' : '#5f6e66' );
				}
			}
		},
		'spur'   => array( $da, $n ),
	);
}

/** „Titelrennen“: Vorsprung und Rückstand nach jedem Spiel der Saison 1976/77. */
function dct_tb_rennen() {
	if ( ! isset( dct_rennen()[ DCT_RENNEN_START ] ) ) {
		return null;
	}
	$vor = array_column( dct_rennen_verlauf( DCT_RENNEN_START ), 'vor' );
	return array(
		'titel'  => 'Titelrennen',
		'rubrik' => 'Acht Saisons zum Ansehen',
		'jahr'   => '',
		'fuss'   => 'Vorsprung und Rückstand nach jedem Spiel, hier ' . dct_zeit_name( DCT_RENNEN_START ),
		'rechts' => function ( $bild ) use ( $vor ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			$b = 530 / count( $vor );
			$e = 500 / ( max( $vor ) - min( $vor ) );
			$m = 65 + max( $vor ) * $e;
			foreach ( $vor as $i => $v ) {
				dct_tb_flaeche( $bild, (int) round( 635 + $b * $i ), (int) round( $v > 0 ? $m - $v * $e : ( $v ? $m : $m - 6 ) ), (int) round( $b - 3 ), (int) round( $v ? abs( $v ) * $e : 12 ), $v > 0 ? '#46c983' : ( $v ? '#55655c' : '#c3cdc6' ) );
			}
		},
		'spur'   => array( $vor ),
	);
}

/** „Ewige Tabelle“: die zehn Ersten als Balken, Gladbach grün. */
function dct_tb_ewig() {
	$alle = dct_ewig() ? array_slice( dct_ewig()[ array_key_last( dct_ewig() ) ], 0, 10, true ) : array();
	if ( ! isset( $alle['Gladbach'] ) ) {
		return null;
	}
	$punkte = array_column( $alle, 1 );
	return array(
		'titel'  => 'Ewige Tabelle',
		'rubrik' => 'Gladbach ist ' . dct_platz_wort( $alle['Gladbach'][0], 0 ),
		'jahr'   => '',
		'fuss'   => 'Alle Bundesligaspiele seit 1963, drei Punkte für jeden Sieg',
		'rechts' => function ( $bild ) use ( $alle, $punkte ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			foreach ( array_keys( $alle ) as $i => $name ) {
				dct_tb_flaeche( $bild, 600, 65 + 51 * $i, (int) round( 535 * $punkte[ $i ] / $punkte[0] ), 41, 'Gladbach' === $name ? '#46c983' : '#55655c' );
			}
		},
		'spur'   => array( $alle ),
	);
}

/** „Wie ging das aus?“: die Spiele mit dem Stand, mit dem die Seite öffnet, Spalte für Spalte von der ersten bis zur 90. Minute. */
function dct_tb_ausgang() {
	$alle = dct_ausgang_bei( ...DCT_AUSGANG_START );
	if ( ! $alle ) {
		return null;
	}
	$zahl = dct_ausgang_zaehlung( $alle );
	$b    = dct_ausgang_bilanz( $alle );
	return array(
		'titel'  => 'Wie ging das aus?',
		'rubrik' => dct_satzanfang( dct_ausgang_wann( DCT_AUSGANG_START[0] ) ) . ' ' . DCT_AUSGANG_START[1] . ':' . DCT_AUSGANG_START[2],
		'jahr'   => '',
		'fuss'   => count( $alle ) . '-mal stand es so, ' . $b[0] . '-mal gewann Gladbach',
		'rechts' => function ( $bild ) use ( $zahl, $alle ) {
			$farben = array( '#46c983', '#25a262', '#00803c', '#c3cdc6', '#7c8b83', '#55655c', '#39463f' );
			for ( $x = 0; $x < 600; $x++ ) {
				$m = 90 * $x / 599;
				$y = 0;
				foreach ( $zahl[ (int) $m ] as $i => $n ) {
					$n += ( $zahl[ min( 90, (int) $m + 1 ) ][ $i ] - $n ) * ( $m - (int) $m );
					$h  = 630 * $n / count( $alle );
					if ( round( $y + $h ) > round( $y ) ) {
						dct_tb_flaeche( $bild, 600 + $x, (int) round( $y ), 1, (int) ( round( $y + $h ) - round( $y ) ), $farben[ $i ] );
					}
					$y += $h;
				}
			}
			dct_tb_flaeche( $bild, 597 + (int) round( 600 * DCT_AUSGANG_START[0] / 90 ), 0, 6, 630, '#ffffff' );
		},
		'spur'   => array( count( $alle ), $b, 'glatt' ),
	);
}

/** „Volle Hütte“: das Stadion von oben in der Saison, mit der die Seite öffnet, ein Punkt für 100 Zuschauer. */
function dct_tb_zuschauer() {
	$schnitt = dct_heim_zuschauer()[ DCT_HUETTE_START ] ?? 0;
	if ( ! $schnitt ) {
		return null;
	}
	return array(
		'titel'  => 'Volle Hütte',
		'rubrik' => 'Zuschauer seit 1965',
		'jahr'   => '',
		'fuss'   => dct_zeit_name( DCT_HUETTE_START ) . ' im Schnitt ' . dct_zuschauer_zahl( $schnitt ) . ', ein Punkt sind 100',
		'rechts' => function ( $bild ) use ( $schnitt ) {
			$f = DCT_TB_FEIN;
			$m = 2.1;
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			// Der Rasen liegt hochkant, so füllt das Stadion die Hälfte.
			dct_tb_flaeche( $bild, (int) ( 900 - 50 * $m ), (int) ( 315 - 78 * $m ), (int) ( 100 * $m ), (int) ( 156 * $m ), '#0b5a31' );
			foreach ( dct_zuschauer_plaetze( false ) as $i => $p ) {
				imagefilledellipse( $bild, (int) round( ( 900 + $p[1] * $m ) * $f ), (int) round( ( 315 + $p[0] * $m ) * $f ), (int) round( 8.2 * $m * $f ), (int) round( 8.2 * $m * $f ), dct_tb_farbe( $bild, $i < dct_zuschauer_punkte( $schnitt ) ? '#ffffff' : '#2a3a32' ) );
			}
		},
		'spur'   => array( $schnitt, 1 ),
	);
}

/** „Heißt einer wie du?“: die häufigsten Vornamen, groß nach Zahl. */
function dct_tb_vornamen() {
	$n = array_slice( dct_vornamen_haeufig(), 0, 7, true );
	if ( count( $n ) < 7 ) {
		return null;
	}
	return array(
		'titel'  => 'Heißt einer wie du?',
		'rubrik' => 'Alle Vornamen der Gladbacher',
		'jahr'   => '',
		'fuss'   => count( dct_vornamen() ) . ' Namen von ' . count( dct_gladbacher() ) . ' Gladbachern',
		'rechts' => function ( $bild ) use ( $n ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#00803c' );
			$y = 24;
			foreach ( $n as $name => $x ) {
				$px = 36 + 92 * ( $x - min( $n ) ) / max( 1, max( $n ) - min( $n ) );
				$y += $px * .82 + 14;
				dct_tb_text( $bild, $name, 'titel', $px, 644, $y, '#ffffff' );
				dct_tb_text( $bild, (string) $x, 'titel', $px, 1156, $y, '#0a1210', 'rechts' );
			}
		},
		'spur'   => array( $n, count( dct_gladbacher() ), 1 ),
	);
}

/** „Wo stand Gladbach?“: jede Saison eine Säule, jedes Spiel ein Kästchen in der Farbe des Platzes. */
function dct_tb_wostand() {
	$alle = dct_wostand();
	if ( ! $alle ) {
		return null;
	}
	return array(
		'titel'  => 'Wo stand Gladbach?',
		'rubrik' => 'Jeder Tabellenplatz seit 1965',
		'jahr'   => '',
		'fuss'   => ( dct_wostand_plaetze()[1] ?? 0 ) . '-mal ganz oben',
		'rechts' => function ( $bild ) use ( $alle ) {
			$ton = array( '#00803c', '#5cb283', '#b9dec7', '#e1e7e2', '#8d9a92', '#0a1210' );
			$b   = 600 / count( $alle );
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#ffffff' );
			foreach ( $alle as $x => $z ) {
				$links = (int) round( 600 + $x * $b );
				$breit = (int) round( 600 + ( $x + 1 ) * $b ) - $links - 1;
				foreach ( $z['p'] as $y => $p ) {
					$oben = (int) round( $y * 630 / 34 );
					dct_tb_flaeche( $bild, $links + ( 1 === $z['l'] ? 0 : 3 ), $oben, $breit - ( 1 === $z['l'] ? 0 : 5 ), (int) round( ( $y + 1 ) * 630 / 34 ) - $oben, $ton[ dct_wostand_stufe( $p ) ] );
				}
			}
		},
		'spur'   => array( count( $alle ), count( end( $alle )['p'] ), 2 ),
	);
}

/** „Samstag, halb vier“: der Stundenplan, jedes Kästchen ein Spiel. */
function dct_tb_anstoss() {
	$plan = dct_anstoss_plan();
	if ( count( $plan ) < 6 ) {
		return null;
	}
	return array(
		'titel'  => 'Samstag, halb vier',
		'rubrik' => 'Alle Anstoßzeiten seit ' . DCT_ZETTEL_AB,
		'jahr'   => '',
		'fuss'   => count( dct_anstoss_spiele() ) . ' Ligaspiele im Stundenplan',
		'rechts' => function ( $bild ) use ( $plan ) {
			$ton = array( '#00803c', '#b7c1ba', '#0a1210' );
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#ffffff' );
			$y = 78;
			$x = 706;
			foreach ( DCT_ANSTOSS_TAGE as $tag ) {
				dct_tb_text( $bild, $tag[1], 'titel', 28, $x, 62, '#0a1210' );
				$x += $tag[2] * 8.2 + 9;
			}
			foreach ( DCT_ANSTOSS_ZEITEN as $zeit => $uhr ) {
				$x    = 706;
				$hoch = 4;
				foreach ( DCT_ANSTOSS_TAGE as $t => $tag ) {
					$hoch = max( $hoch, (int) ceil( count( $plan[ "$t-$zeit" ] ?? array() ) / $tag[2] ) );
				}
				dct_tb_flaeche( $bild, 630, $y, 546, 3, '#0a1210' );
				dct_tb_text( $bild, $uhr[1], 'titel', 28, 630, $y + 36, '#0a1210' );
				foreach ( DCT_ANSTOSS_TAGE as $t => $tag ) {
					foreach ( $plan[ "$t-$zeit" ] ?? array() as $i => $s ) {
						dct_tb_flaeche( $bild, $x + $i % $tag[2] * 8.2, $y + 14 + intdiv( $i, $tag[2] ) * 8.2, 6.8, 6.8, $ton[ 1 - ( $s['tore'] <=> $s['gegen'] ) ] );
					}
					$x += $tag[2] * 8.2 + 9;
				}
				$y += max( 50, $hoch * 8.2 + 29 );
			}
			dct_tb_flaeche( $bild, 630, $y, 546, 3, '#0a1210' );
		},
		'spur'   => array( count( dct_anstoss_spiele() ), 2 ),
	);
}

/** „Wäre, wäre, Fahrradkette“: die Tabelle von 2008/09 und daneben dieselbe mit zwei Punkten pro Sieg, für jeden Verein ein Strich. */
function dct_tb_regeln() {
	list( $jahr, $regel ) = DCT_REGEL_START;
	$tab = dct_regel_tabelle( $jahr, $regel );
	return array(
		'titel'  => 'Wäre, wäre, Fahrradkette',
		'rubrik' => count( dct_regel_jahre() ) . ' Tabellen, sechs Regeln',
		'jahr'   => '',
		'fuss'   => 'Die Saison ' . dct_zeit_name( $jahr ) . ', links wie sie war, rechts mit zwei Punkten pro Sieg',
		'rechts' => function ( $bild ) use ( $tab ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			$f = DCT_TB_FEIN;
			usort( $tab, fn( $a, $b ) => ( 'Gladbach' === $a['name'] ) <=> ( 'Gladbach' === $b['name'] ) );
			foreach ( $tab as $l ) {
				$wir = 'Gladbach' === $l['name'];
				$hex = $wir ? '#46c983' : ( $l['alt'] === $l['neu'] ? '#4d5c54' : '#ffffff' );
				$y   = fn( $platz ) => 33 + ( $platz - 1 ) * 33;
				$d   = $wir ? 6 : 1.75;
				imagefilledpolygon( $bild, array_map( fn( $z ) => (int) round( $z * $f ), array( 690, $y( $l['alt'] ) - $d, 1110, $y( $l['neu'] ) - $d, 1110, $y( $l['neu'] ) + $d, 690, $y( $l['alt'] ) + $d ) ), dct_tb_farbe( $bild, $hex ) );
				if ( $wir ) {
					dct_tb_flaeche( $bild, 622, $y( $l['alt'] ) - 21, 60, 42, '#46c983' );
					dct_tb_flaeche( $bild, 1118, $y( $l['neu'] ) - 21, 60, 42, '#46c983' );
				}
				dct_tb_text( $bild, (string) $l['alt'], 'titel', $wir ? 36 : 26, 652, $y( $l['alt'] ) + ( $wir ? 13 : 9 ), $wir ? '#0a1210' : $hex, 'mitte' );
				dct_tb_text( $bild, (string) $l['neu'], 'titel', $wir ? 36 : 26, 1148, $y( $l['neu'] ) + ( $wir ? 13 : 9 ), $wir ? '#0a1210' : $hex, 'mitte' );
			}
		},
		'spur'   => array( $tab, 1 ),
	);
}

/** „Das hatten wir schon mal“: die Punkte von 1998/99 und 2010/11 als zwei Treppen. Bis zur Winterpause liegen sie aufeinander. */
function dct_tb_zwilling() {
	$alle  = dct_zwilling_alle();
	$linie = array( '#ffffff' => $alle[1998] ?? null, '#46c983' => $alle[2010] ?? null );
	return array(
		'titel'  => 'Das hatten wir schon mal',
		'rubrik' => count( $alle ) . ' Gladbacher Saisons',
		'jahr'   => '',
		'fuss'   => 'Die Punkte von 1998/99 und 2010/11: bis zur Winterpause fast gleich, dann Abstieg und Rettung',
		'rechts' => function ( $bild ) use ( $linie ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			foreach ( array_filter( $linie ) as $hex => $z ) {
				$d   = '#ffffff' === $hex ? 6 : 10;
				$y   = fn( $p ) => 590 - $p * 14.5;
				$vor = 0;
				foreach ( array_slice( $z['r'], 0, 34 ) as $i => $p ) {
					$x = 632 + $i * 13.5;
					dct_tb_flaeche( $bild, $x - $d / 2, $y( $p ) - $d / 2, $d, $y( $vor ) - $y( $p ) + $d, $hex );
					dct_tb_flaeche( $bild, $x - $d / 2, $y( $p ) - $d / 2, 13.5 + $d, $d, $hex );
					$vor = $p;
				}
				dct_tb_text( $bild, (string) $vor, 'titel', 66, 1106, $y( $vor ) + 24, $hex, 'links' );
			}
		},
		'spur'   => array( 1998, 2010, 1 ),
	);
}

/** „Auf dem Papier“: das Karopapier mit allen Paarungen, eingekreist ist Platz 18 gegen Platz 1. */
function dct_tb_papier() {
	$felder = dct_papier_felder();
	$probe  = array_column( dct_papier_proben(), 2, 0 )[ '#' . DCT_PAPIER_PLAETZE . '-1' ] ?? '';
	return array(
		'titel'  => 'Auf dem Papier',
		'rubrik' => dct_zuschauer_zahl( count( dct_papier_spiele() ) ) . ' Spiele nach dem Platz in der Tabelle',
		'jahr'   => '',
		'fuss'   => $probe ? 'Als Letzter gegen den Ersten: ' . lcfirst( $probe ) : '',
		'rechts' => function ( $bild ) use ( $felder ) {
			$k     = 30;
			$links = 600;
			$oben  = 15;
			$f     = DCT_TB_FEIN;
			$meist = max( 1, ...array_map( fn( $z ) => max( array_map( 'count', $z ) ), $felder ) );
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#ffffff' );
			for ( $i = -1; $i <= 20; $i++ ) {
				dct_tb_flaeche( $bild, 600, $oben + $i * $k, 600, 1, '#dde6e0' );
				dct_tb_flaeche( $bild, $links + $i * $k, 0, 1, 630, '#dde6e0' );
			}
			foreach ( $felder as $y => $zeile ) {
				foreach ( $zeile as $x => $liste ) {
					$g   = $k * ( 0.4 + 0.5 * sqrt( count( $liste ) / $meist ) );
					$von = $links + ( $x + 0.5 ) * $k - $g / 2;
					foreach ( dct_papier_bilanz( $liste ) as $i => $z ) {
						$b = $g * $z / count( $liste );
						if ( $z ) {
							dct_tb_flaeche( $bild, $von, $oben + ( $y + 0.5 ) * $k - $g / 2, $b, $g, array( '#00803c', '#b7c1ba', '#0a1210' )[ $i ] );
						}
						$von += $b;
					}
				}
			}
			foreach ( array( array( 18, '#ffffff' ), array( 8, '#0a1210' ) ) as list( $dick, $hex ) ) {
				for ( $r = 0; $r < $dick * $f; $r++ ) {
					imagearc( $bild, (int) ( ( $links + 1.5 * $k ) * $f ), (int) ( ( $oben + 18.5 * $k ) * $f ), (int) ( 58 * $f + $r - $dick * $f / 2 ), (int) ( 52 * $f + $r - $dick * $f / 2 ), 0, 360, dct_tb_farbe( $bild, $hex ) );
				}
			}
		},
		'spur'   => 2,
	);
}

/** „Am Wetter lag es nicht“: für jedes Grad eine Säule, darunter das Thermometer. */
function dct_tb_wetter() {
	$grade = dct_wetter_grade();
	$kalt  = dct_wetter_liste( 'tx', true, 1 )[0] ?? null;
	$heiss = dct_wetter_liste( 'tx', false, 1 )[0] ?? null;
	return array(
		'titel'  => 'Am Wetter lag es nicht',
		'rubrik' => dct_zuschauer_zahl( count( dct_wetter_spiele() ) ) . ' Spiele und das Wetter dazu',
		'jahr'   => '',
		'fuss'   => $kalt ? 'Am kältesten: ' . dct_wetter_spiel( $kalt )[0] . ', ' . dct_wetter_grad( $kalt['tx'] ) . '. Am heißesten: ' . dct_wetter_spiel( $heiss )[0] . ', ' . dct_wetter_grad( $heiss['tx'] ) : '',
		'rechts' => function ( $bild ) use ( $grade ) {
			$hoch  = max( 1, ...array_map( fn( $e ) => $e[0] + $e[1] + $e[2], array_values( $grade ) ) );
			$breit = 520 / max( 1, count( $grade ) );
			$f     = DCT_TB_FEIN;
			$x     = 650;
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			foreach ( $grade as $g => $e ) {
				$y = 470;
				foreach ( array( '#46c983', '#c3cdc6', '#6d8075' ) as $i => $hex ) {
					$h  = 370 * $e[ $i ] / $hoch;
					$y -= $h;
					if ( $h ) {
						dct_tb_flaeche( $bild, $x + 1, $y, $breit - 2, $h, $hex );
					}
				}
				if ( 0 === $g % 10 ) {
					dct_tb_text( $bild, dct_wetter_kurz( $g ), 'fett', 24, $x + $breit / 2, 575, '#dbe3de', 'mitte' );
				}
				$x += $breit;
			}
			dct_tb_flaeche( $bild, 650, 500, 520, 24, '#ffffff' );
			dct_tb_flaeche( $bild, 650, 504, 516, 16, '#0a1210' );
			dct_tb_flaeche( $bild, 650, 504, 13.5 * $breit, 16, '#ffffff' );
			imagefilledellipse( $bild, 650 * $f, 512 * $f, 54 * $f, 54 * $f, dct_tb_farbe( $bild, '#ffffff' ) );
		},
		'spur'   => 1,
	);
}

/** „Ihr schon wieder“: der Bierdeckel mit den Strichen für den, der am häufigsten traf. */
function dct_tb_striche() {
	$leute = dct_striche()['leute'];
	$wer   = array_slice( array_map( 'count', $leute ), 0, 2, true );
	$name  = (string) array_key_first( $wer );
	$arten = array_map( fn( $t ) => dct_striche_art( dct_striche()['spiele'][ $t[0] ] ), $leute[ $name ] );
	return array(
		'titel'  => 'Ihr schon wieder',
		'rubrik' => dct_zuschauer_zahl( count( $leute ) ) . ' Spieler trafen gegen Gladbach',
		'jahr'   => '',
		'fuss'   => 'Am häufigsten ' . $name . ', ' . $wer[ $name ] . '-mal. Dahinter ' . array_key_last( $wer ) . ', ' . end( $wer ) . '-mal',
		'rechts' => function ( $bild ) use ( $name, $arten ) {
			$f     = DCT_TB_FEIN;
			$seite = 470;
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			$deckel = imagecreatetruecolor( $seite * $f, $seite * $f );
			$rund   = function ( $rand, $r, $hex ) use ( $deckel, $seite, $f ) {
				$weit = $seite - 2 * $rand;
				dct_tb_flaeche( $deckel, $rand + $r, $rand, $weit - 2 * $r, $weit, $hex );
				dct_tb_flaeche( $deckel, $rand, $rand + $r, $weit, $weit - 2 * $r, $hex );
				foreach ( array( $rand + $r, $seite - $rand - $r ) as $x ) {
					foreach ( array( $rand + $r, $seite - $rand - $r ) as $y ) {
						imagefilledellipse( $deckel, (int) ( $x * $f ), (int) ( $y * $f ), (int) ( 2 * $r * $f ), (int) ( 2 * $r * $f ), dct_tb_farbe( $deckel, $hex ) );
					}
				}
			};
			dct_tb_flaeche( $deckel, 0, 0, $seite, $seite, '#0a1210' );
			$rund( 0, 40, '#ffffff' );
			$rund( 20, 24, '#00803c' );
			$rund( 27, 17, '#ffffff' );
			dct_tb_text( $deckel, $name, 'titel', 58, $seite / 2, 102, '#0a1210', 'mitte' );
			// Immer fünf Striche in einem Bündel, drei Bündel in einer Reihe, der fünfte Strich geht quer.
			$reihen = (int) ceil( count( $arten ) / 15 );
			foreach ( array_slice( $arten, 0, 45 ) as $i => $art ) {
				$je  = min( 3, (int) ceil( ( count( $arten ) - intdiv( $i, 15 ) * 15 ) / 5 ) );
				$x   = $seite / 2 - $je * 62 + 6 + intdiv( $i % 15, 5 ) * 124;
				$y   = 265 - $reihen * 62 + intdiv( $i, 15 ) * 124;
				$von = 4 === $i % 5 ? array( $x + 2, $y + 76 + $i % 3 * 2 ) : array( $x + 13 + $i % 5 * 24 + $i % 3, $y + 8 );
				$bis = 4 === $i % 5 ? array( $x + 108, $y + 30 ) : array( $x + 13 + $i % 5 * 24 - $i % 2 * 3, $y + 100 - $i % 3 * 2 );
				$hex = array( 'n' => '#0a1210', 'u' => '#7b8b83', 's' => '#00803c' )[ $art ];
				for ( $k = 0; $k <= 120; $k++ ) {
					imagefilledellipse( $deckel, (int) round( ( $von[0] + ( $bis[0] - $von[0] ) * $k / 120 ) * $f ), (int) round( ( $von[1] + ( $bis[1] - $von[1] ) * $k / 120 ) * $f ), (int) ( 10 * $f ), (int) ( 10 * $f ), dct_tb_farbe( $deckel, $hex ) );
				}
			}
			dct_tb_text( $deckel, count( $arten ) . ' Tore gegen Gladbach', 'text', 27, $seite / 2, 404, '#0a1210', 'mitte' );
			$schief = imagerotate( $deckel, 5, dct_tb_farbe( $deckel, '#0a1210' ) );
			imagecopy( $bild, $schief, (int) ( 900 * $f - imagesx( $schief ) / 2 ), (int) ( 315 * $f - imagesy( $schief ) / 2 ), 0, 0, imagesx( $schief ), imagesy( $schief ) );
		},
		'spur'   => array( $wer, 1 ),
	);
}

/** „Daten zum Mitnehmen“: ein Stück vom Blatt mit den letzten Ligaspielen. */
function dct_tb_daten() {
	$zeilen = dct_csv_zeilen( 'ligaspiele' );
	$letzte = array_slice( $zeilen, -9 );
	$nr     = count( $zeilen ) - count( $letzte ) + 2;
	return array(
		'titel'  => 'Daten zum Mitnehmen',
		'rubrik' => dct_zuschauer_zahl( dct_csv_summe() ) . ' Zeilen Gladbach',
		'jahr'   => '',
		'fuss'   => ucfirst( dct_zahlwort( count( dct_csv_dateien() ) ) ) . ' Dateien für Excel, LibreOffice und eigene Programme, kostenlos',
		'rechts' => function ( $bild ) use ( $letzte, $nr ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#ffffff' );
			dct_tb_flaeche( $bild, 600, 0, 90, 630, '#e6ebe6' );
			dct_tb_flaeche( $bild, 600, 0, 600, 54, '#e6ebe6' );
			foreach ( array( 'F' => array( 690, 310 ), 'G' => array( 1000, 100 ), 'H' => array( 1100, 100 ) ) as $wort => list( $x, $b ) ) {
				dct_tb_text( $bild, $wort, 'text', 24, $x + $b / 2, 36, '#4c5952', 'mitte' );
				dct_tb_flaeche( $bild, $x, 0, 2, 630, '#d3dad5' );
			}
			foreach ( $letzte as $i => $z ) {
				$y = 54 + $i * 64;
				dct_tb_flaeche( $bild, 600, $y, 600, 2, '#d3dad5' );
				dct_tb_text( $bild, (string) ( $nr + $i ), 'text', 22, 645, $y + 41, '#4c5952', 'mitte' );
				dct_tb_text( $bild, $z[5], 'text', 30, 710, $y + 43, '#0a1210' );
				dct_tb_text( $bild, (string) $z[6], 'titel', 38, 1050, $y + 46, '#00803c', 'mitte' );
				dct_tb_text( $bild, (string) $z[7], 'titel', 38, 1150, $y + 46, '#0a1210', 'mitte' );
			}
		},
		'spur'   => array( $letzte, dct_csv_summe(), 1 ),
	);
}

/** „Die ersten 50 Jahre“: jede Tabelle ein Turm, grün der Platz von Gladbach. */
function dct_tb_fruehzeit() {
	$alle = dct_frueh();
	return array(
		'titel'  => 'Die ersten 50 Jahre',
		'rubrik' => 'Gladbach von 1900 bis 1949',
		'jahr'   => '',
		'fuss'   => 'Jede Säule ist eine Tabelle, grün ist Gladbach, weiß sind die Nachbarn. Quelle: RSSSF',
		'rechts' => function ( $bild ) use ( $alle ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			$b = 540 / max( 1, count( $alle ) );
			$x = 630;
			foreach ( $alle as $z ) {
				foreach ( $z['z'] as $i => $r ) {
					dct_tb_flaeche( $bild, $x, 92 + $i * 36, $b - 4, 32, dct_frueh_wir( $r ) ? '#46c983' : ( isset( $r[7] ) ? '#ffffff' : '#34463d' ) );
				}
				$x += $b;
			}
			dct_tb_text( $bild, '1909', 'titel', 30, 630, 74, '#ffffff' );
			dct_tb_text( $bild, '1936', 'titel', 30, 1166, 74, '#ffffff', 'rechts' );
		},
		'spur'   => array( count( $alle ), 1 ),
	);
}

/** „Gladbachs Orte“: derselbe Stadtplan wie auf der Seite, gezeichnet aus bilder/orte.svg. */
function dct_tb_orte() {
	$plan = (string) file_get_contents( get_template_directory() . '/bilder/orte.svg' );
	if ( ! preg_match_all( '/<path(?: fill="(#\w+)")?(?: stroke="(#\w+)" stroke-width="([\d.]+)")?[^>]* d="([^"]+)"/', $plan, $wege, PREG_SET_ORDER ) ) {
		return null;
	}
	$orte = dct_orte();
	return array(
		'titel'  => 'Gladbachs Orte',
		'rubrik' => 'Zehn Orte, eine Geschichte',
		'jahr'   => '',
		'fuss'   => number_format( dct_orte_km( 'boekelberg', 'park' ), 1, ',', '.' ) . ' Kilometer vom Bökelberg bis zum Borussia-Park. Karte: © OpenStreetMap',
		'rechts' => function ( $bild ) use ( $wege, $orte ) {
			$f  = .6 * DCT_TB_FEIN;
			$x0 = 600 * DCT_TB_FEIN;
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			imagesetclip( $bild, $x0, 0, 1200 * DCT_TB_FEIN - 1, 630 * DCT_TB_FEIN - 1 );
			foreach ( $wege as list( , $voll, $strich, $dick, $d ) ) {
				$farbe = dct_tb_farbe( $bild, '' !== $voll ? $voll : $strich );
				imagesetthickness( $bild, max( 1, (int) round( (float) $dick * $f ) ) );
				foreach ( explode( 'M', substr( $d, 1 ) ) as $zug ) {
					preg_match_all( '/-?\d+/', $zug, $z );
					$x     = 0;
					$y     = 0;
					$ecken = array();
					foreach ( array_chunk( $z[0], 2 ) as $s ) {
						$x      += (int) $s[0];
						$y      += (int) $s[1];
						$ecken[] = array( (int) round( $x0 + $x * $f ), (int) round( $y * $f ) );
					}
					if ( '' !== $voll ) {
						imagefilledpolygon( $bild, array_merge( ...$ecken ), $farbe );
						continue;
					}
					for ( $i = 1, $n = count( $ecken ); $i < $n; $i++ ) {
						imageline( $bild, $ecken[ $i - 1 ][0], $ecken[ $i - 1 ][1], $ecken[ $i ][0], $ecken[ $i ][1], $farbe );
					}
				}
			}
			$kreis = fn( $p, $d, $hex ) => imagefilledellipse( $bild, (int) round( $x0 + $p[0] * $f ), (int) round( $p[1] * $f ), (int) round( $d * DCT_TB_FEIN ), (int) round( $d * DCT_TB_FEIN ), dct_tb_farbe( $bild, $hex ) );
			$punkt = array_map( fn( $o ) => dct_orte_punkt( $o['lage'] ), $orte );
			for ( $i = 1; $i < 36; $i++ ) {
				$kreis( array( $punkt['boekelberg'][0] + ( $punkt['park'][0] - $punkt['boekelberg'][0] ) * $i / 36, $punkt['boekelberg'][1] + ( $punkt['park'][1] - $punkt['boekelberg'][1] ) * $i / 36 ), 5, '#46c983' );
			}
			foreach ( $punkt as $id => $p ) {
				$kreis( $p, 'park' === $id ? 34 : 20, '#0a1210' );
				$kreis( $p, 'park' === $id ? 26 : 13, 'park' === $id ? '#46c983' : '#ffffff' );
			}
			foreach ( array( 'boekelberg' => array( 'rechts', -18, 4 ), 'lovers-lane' => array( 'links', 16, 2 ), 'park' => array( 'links', 24, 17 ) ) as $id => list( $wo, $dx, $dy ) ) {
				dct_tb_text( $bild, $orte[ $id ]['name'], 'titel', 'park' === $id ? 50 : 40, 600 + .6 * $punkt[ $id ][0] + $dx, .6 * $punkt[ $id ][1] + $dy, 'park' === $id ? '#46c983' : '#ffffff', $wo );
			}
			imagesetclip( $bild, 0, 0, imagesx( $bild ) - 1, imagesy( $bild ) - 1 );
		},
		'spur'   => array( count( $orte ), strlen( $plan ), 3 ),
	);
}

/** „Kalender“: das ganze Jahr, jeder Tag ein Feld. */
function dct_tb_kalender() {
	$arten = array_map( 'dct_tage_art', dct_tage_liste() );
	return array(
		'titel'  => 'Kalender',
		'rubrik' => '366 Tage Gladbach',
		'jahr'   => '',
		'fuss'   => 'Grün: an diesem Tag öfter gewonnen als verloren',
		'rechts' => function ( $bild ) use ( $arten ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			$farbe = array( 's' => '#46c983', 'u' => '#c3cdc6', 'n' => '#55655c', 'leer' => '#1c2723' );
			foreach ( dct_tage_liste() as $i => $mt ) {
				dct_tb_flaeche( $bild, 636 + ( intdiv( $mt, 100 ) - 1 ) * 44, 36 + ( $mt % 100 - 1 ) * 18, 40, 14, $farbe[ $arten[ $i ] ] );
			}
		},
		'spur'   => array( implode( '', array_map( fn( $a ) => $a[0], $arten ) ) ),
	);
}

/** Ein Tag im Kalender: das Blatt zum Abreißen. */
function dct_tb_tag( $kurz ) {
	$nr = array_search( $kurz, array_map( 'dct_tage_kurz', dct_tage_liste() ), true );
	if ( false === $nr ) {
		return null;
	}
	$mt    = dct_tage_liste()[ $nr ];
	$t     = dct_tage()[ $mt ];
	$monat = DCT_MONATE[ intdiv( $mt, 100 ) ];
	$leute = count( dct_tage_geboren( $mt ) );
	return array(
		'titel'  => dct_tage_name( $mt ),
		'rubrik' => 'Gladbach-Kalender',
		'jahr'   => '',
		'fuss'   => ( $t['zahl'] ? dct_tage_bilanz( $mt ) : 'Kein Spiel' ) . ( $leute ? ', ' . dct_menge( $leute, 'Geburtstag', 'Geburtstage' ) : '' ),
		'rechts' => function ( $bild ) use ( $mt, $monat ) {
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#0a1210' );
			dct_tb_flaeche( $bild, 715, 82, 370, 480, '#8d9a92' );
			dct_tb_flaeche( $bild, 705, 72, 390, 480, '#c3cdc6' );
			dct_tb_flaeche( $bild, 695, 62, 410, 480, '#ffffff' );
			dct_tb_flaeche( $bild, 695, 62, 410, 104, '#00803c' );
			dct_tb_text( $bild, $monat, 'titel', 58, 900, 134, '#ffffff', 'mitte' );
			dct_tb_text( $bild, (string) ( $mt % 100 ), 'titel', 330, 900, 482, '#0a1210', 'mitte' );
		},
		'spur'   => array( $mt, $t['zahl'], $t['s'], $t['n'], $leute ),
	);
}

/** „Wer trug die 10?“: ein weißes Trikot von hinten auf Grün, mit dem Namen des Besten und der 10. */
function dct_tb_nummern() {
	$nr    = DCT_NUMMERN_START;
	$tore  = dct_nummern_tore()[ $nr ] ?? array( 0, array() );
	$beste = reset( $tore[1] );
	return array(
		'titel'  => 'Wer trug die 10?',
		'rubrik' => 'Alle Rückennummern seit ' . DCT_NUMMERN_AB,
		'jahr'   => '',
		'fuss'   => $beste ? $tore[0] . ' Tore fielen mit ihr, ' . $beste['tore'] . ' davon schoss ' . $beste['name'] : '',
		'rechts' => function ( $bild ) use ( $nr, $beste ) {
			$f = DCT_TB_FEIN;
			$k = 1.34;
			$p = fn( $x, $y ) => array( (int) round( ( 900 + ( $x - 200 ) * $k ) * $f ), (int) round( ( 315 + ( $y - 232 ) * $k ) * $f ) );
			dct_tb_flaeche( $bild, 600, 0, 600, 630, '#00803c' );
			$punkte = array( array( 138, 34 ), array( 66, 62 ), array( 8, 158 ), array( 68, 198 ), array( 96, 160 ), array( 96, 416 ), array( 304, 416 ), array( 304, 160 ), array( 332, 198 ), array( 392, 158 ), array( 334, 62 ), array( 262, 34 ) );
			// Der Ausschnitt am Hals ist ein flacher Bogen.
			foreach ( range( 1, 11 ) as $i ) {
				$t        = $i / 12;
				$punkte[] = array( ( 1 - $t ) ** 2 * 262 + 2 * ( 1 - $t ) * $t * 200 + $t ** 2 * 138, ( 1 - $t ) ** 2 * 34 + 2 * ( 1 - $t ) * $t * 58 + $t ** 2 * 34 );
			}
			imagefilledpolygon( $bild, array_merge( ...array_map( fn( $q ) => $p( ...$q ), $punkte ) ), dct_tb_farbe( $bild, '#ffffff' ) );
			imagesetthickness( $bild, 3 * $f );
			foreach ( array( array( 96, 160, 104, 92 ), array( 304, 160, 296, 92 ), array( 20, 150, 74, 187 ), array( 380, 150, 326, 187 ), array( 96, 402, 304, 402 ) ) as $l ) {
				imageline( $bild, ...array_merge( $p( $l[0], $l[1] ), $p( $l[2], $l[3] ), array( dct_tb_farbe( $bild, '#c5d1ca' ) ) ) );
			}
			imagesetthickness( $bild, 1 );
			if ( $beste ) {
				dct_tb_text( $bild, mb_strtoupper( $beste['nach'] ), 'titel', 50 * $k, 900, 315 + ( 138 - 232 ) * $k, '#0a1210', 'mitte' );
			}
			dct_tb_text( $bild, (string) $nr, 'titel', 208 * $k, 900, 315 + ( 346 - 232 ) * $k, '#00803c', 'mitte' );
		},
		'spur'   => 1,
	);
}
