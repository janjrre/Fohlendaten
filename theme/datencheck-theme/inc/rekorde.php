<?php
/**
 * Seite „Gladbachs Rekorde“: höchste Siege, größte Aufholjagden, Serien, Spielzeiten, Spieler, Pokal und Europa.
 * Alles wird aus den Spielzetteln, dem Spielarchiv und den Eckdaten der Spieler gezählt. Fällt ein Rekord, steht er nach dem Abpfiff hier.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Jedes Pflichtspiel seit 1965 mit bekannter Torfolge: zeit, gegner, heim, neutral, tore, gegen, wett („“ in der Liga), liga, kurz, saison,
 * lauf (Minute => Vorsprung danach), tief (größter Rückstand als Stand), hoch (größter Vorsprung als Stand), und wie viele Spiele fehlen.
 */
function dct_rekord_spiele() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus = array( array(), 0 );
	foreach ( dct_profil_zeiten() as $p ) {
		foreach ( dct_zettel( $p['jahr'] ) as $z ) {
			if ( 'nicht gewertet' === ( $z['hinweis'] ?? '' ) || dct_ist_sonderspiel( $z ) ) {
				continue;
			}
			$lauf = $z['lauf'] ?? dct_zettel_tisch( $z )['lauf'] ?? null;
			if ( null === $lauf ) {
				++$aus[1];
				continue;
			}
			$wir = $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] );
			$s   = array(
				'zeit'    => $z['zeit'],
				'gegner'  => $z['gegner'],
				'heim'    => $z['heim'],
				'neutral' => ! empty( $z['neutral'] ),
				'tore'    => $wir[0],
				'gegen'   => $wir[1],
				'wett'    => $z['pokal'] ? dct_zettel_wett( $z ) : '',
				'liga'    => $p['liga'],
				'saison'  => $p['jahr'],
				'dauer'   => $z['dauer'],
				'kurz'    => dct_zettel_kurz( $z ),
				'leute'   => (int) ( $z['leute'] ?? 0 ),
				'ort'     => $z['ort'] ?? '',
				'lauf'    => array(),
				'tief'    => array( 0, '' ),
				'hoch'    => array( 0, '' ),
			);
			foreach ( $lauf as $t ) {
				$stand       = array_map( 'intval', explode( ':', $t[5] ) );
				$stand       = $z['heim'] ? $stand : array_reverse( $stand );
				$vor         = $stand[0] - $stand[1];
				$s['lauf'][] = array( min( $t[1] ? 45 : $z['dauer'], $t[0] ), $vor );
				$s['tief']   = $vor < $s['tief'][0] ? array( $vor, implode( ':', $stand ) ) : $s['tief'];
				$s['hoch']   = $vor > $s['hoch'][0] ? array( $vor, implode( ':', $stand ) ) : $s['hoch'];
			}
			$aus[0][] = $s;
		}
	}
	return $aus;
}

/** Nach mindestens zwei Toren Rückstand noch gewonnen oder nach drei nicht verloren: das Größte zuerst, dann nach der Zeit. */
function dct_rekord_gedreht() {
	return dct_rekord_sortiert( array_filter( dct_rekord_spiele()[0], fn( $s ) => $s['tief'][0] < -1 && $s['tore'] >= $s['gegen'] && ( $s['tore'] > $s['gegen'] || $s['tief'][0] < -2 ) ), 'tief' );
}

/** Nach mindestens zwei Toren Vorsprung noch verloren oder nach drei nicht gewonnen. */
function dct_rekord_verspielt() {
	return dct_rekord_sortiert( array_filter( dct_rekord_spiele()[0], fn( $s ) => $s['hoch'][0] > 1 && $s['tore'] <= $s['gegen'] && ( $s['tore'] < $s['gegen'] || $s['hoch'][0] > 2 ) ), 'hoch' );
}

/** Der größte Abstand zuerst, bei gleichem das jüngere Spiel: An das erinnert man sich noch. */
function dct_rekord_sortiert( $liste, $feld ) {
	usort( $liste, fn( $a, $b ) => array( abs( $b[ $feld ][0] ), $b['zeit'] ) <=> array( abs( $a[ $feld ][0] ), $a['zeit'] ) );
	return $liste;
}

/** Der Spielverlauf als kleines Bild: über der Linie führt Gladbach, darunter der Gegner. Die Höhe ist der Abstand in Toren. Nach dem Abpfiff bleibt ein Stück, damit man auch ein Tor in der 90. Minute sieht. */
function dct_rekord_verlauf( $s ) {
	$pfad  = array( '', '' );
	$ab    = 0;
	$stand = 0;
	$ende  = $s['dauer'] + 4;
	foreach ( array_merge( $s['lauf'], array( array( $ende, 0 ) ) ) as list( $min, $neu ) ) {
		if ( $stand && $min > $ab ) {
			$pfad[ $stand > 0 ? 0 : 1 ] .= 'M' . $ab . ' 30V' . ( 30 - 10 * max( -3, min( 3, $stand ) ) ) . 'H' . $min . 'V30z';
		}
		$ab    = $min;
		$stand = $neu;
	}
	return '<svg class="rekord__verlauf" viewBox="0 0 ' . (int) $ende . ' 60" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path class="ist-vorn" d="' . $pfad[0] . '"/><path class="ist-hinten" d="' . $pfad[1] . '"/><path class="rekord__null" d="M0 30H' . (int) $ende . '"/></svg>';
}

/** Eine Karte mit Verlauf, Ergebnis, Gegner und Tag. Vorgelesen wird auch der Stand, von dem aus es kippte. */
function dct_rekord_karte( $s, $feld ) {
	$wo = $s['neutral'] ? 'gegen ' . dct_gegner_den( $s['gegner'] ) : dct_gegen( $s );
	return '<li>' . dct_rekord_verlauf( $s ) . '<p><b>' . $s['tore'] . ':' . $s['gegen'] . '</b> <a href="' . esc_url( dct_zettel_adresse( $s['kurz'], $s['saison'] ) ) . '">' . esc_html( $wo ) . '</a> <small>' . esc_html( 'Nach ' . $s[ $feld ][1] . ', ' . wp_date( 'j. F Y', $s['zeit'] ) . ( $s['wett'] ? ', ' . $s['wett'] : ( 2 === $s['liga'] ? ', zweite Liga' : '' ) ) ) . '</small></p></li>';
}

/** Die Karten, zehn offen, der Rest zum Aufklappen. */
function dct_rekord_karten( $liste, $feld ) {
	$karten = array_map( fn( $s ) => dct_rekord_karte( $s, $feld ), $liste );
	$rest   = array_slice( $karten, 10 );
	return '<ol>' . implode( '', $rest ? array_slice( $karten, 0, 10 ) : $karten ) . '</ol>' . ( $rest ? '<details><summary>' . esc_html( 1 === count( $rest ) ? 'Noch ein Spiel' : 'Die übrigen ' . dct_zahlwort( count( $rest ) ) . ' Spiele' ) . '</summary><ol>' . implode( '', $rest ) . '</ol></details>' : '' );
}

/** „gegen Schalke, 7. Januar 1967“ mit Link zum Spiel. */
function dct_rekord_spiel( $s ) {
	$url  = dct_zettel_am( $s['datum'] );
	$text = dct_gegen( $s );
	return ( $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>' : esc_html( $text ) ) . ', ' . esc_html( wp_date( $s['sicher'] ? 'j. F Y' : 'F Y', $s['datum'] ) );
}

/**
 * Was an einem Nachmittag geschah: Liste aus array( Zahl, Überschrift, erstes Spiel, die nächsten als Liste aus HTML, 1 Sieg oder 0 Remis oder -1 Niederlage ).
 * Nur Ligaspiele, Pokal und Europa haben einen eigenen Abschnitt.
 */
function dct_rekord_tage() {
	$alle = dct_alle_spiele();
	// Gleich hohe Ergebnisse stehen alle da oder gar nicht, sonst fehlte eines ohne Grund.
	$nach = function ( $passt, $wert ) use ( $alle ) {
		$da = array_values( array_filter( $alle, $passt ) );
		usort( $da, fn( $a, $b ) => array( $wert( $b ), $a['datum'] ) <=> array( $wert( $a ), $b['datum'] ) );
		$aus = array();
		while ( $da ) {
			$gleich = array_filter( $da, fn( $s ) => $wert( $s ) === $wert( $da[0] ) );
			if ( $aus && count( $aus ) + count( $gleich ) > 7 ) {
				break;
			}
			$aus = array_merge( $aus, $gleich );
			$da  = array_slice( $da, count( $gleich ) );
		}
		return $aus;
	};
	$aus  = array();
	foreach ( array(
		array( 'Höchster Sieg zu Hause', fn( $s ) => $s['heim'] && $s['tore'] > $s['gegen'], fn( $s ) => array( $s['tore'] - $s['gegen'], $s['tore'] ) ),
		array( 'Höchster Sieg auswärts', fn( $s ) => ! $s['heim'] && $s['tore'] > $s['gegen'], fn( $s ) => array( $s['tore'] - $s['gegen'], $s['tore'] ) ),
		array( 'Höchste Niederlage', fn( $s ) => $s['tore'] < $s['gegen'], fn( $s ) => array( $s['gegen'] - $s['tore'], $s['gegen'] ) ),
		array( 'Die meisten Tore ohne Sieger', fn( $s ) => $s['tore'] === $s['gegen'], fn( $s ) => $s['tore'] ),
	) as list( $titel, $passt, $wert ) ) {
		$da = $nach( $passt, $wert );
		if ( $da ) {
			$aus[] = array( $da[0]['tore'] . ':' . $da[0]['gegen'], $titel, dct_rekord_spiel( $da[0] ), array_map( fn( $s ) => '<b>' . $s['tore'] . ':' . $s['gegen'] . '</b> <span>' . dct_rekord_spiel( $s ) . '</span>', array_slice( $da, 1 ) ), $da[0]['tore'] <=> $da[0]['gegen'] );
		}
	}
	return $aus;
}

/**
 * Was in einer Spielzeit geschah. Je Rekord: Zahl, Überschrift, Jahr, Satz, Werte aller Spielzeiten (Jahr => Zahl, null in der zweiten Liga), schlecht.
 * Punkte zählen überall nach heutiger Regel, sonst lägen die Jahre vor 1995 hinten.
 */
function dct_rekord_jahre() {
	$alle = array_filter( dct_profil_zeiten(), fn( $z ) => ! $z['neu'] && ! $z['laeuft'] );
	$wert = fn( $was ) => array_combine( array_column( $alle, 'jahr' ), array_map( fn( $z ) => 1 === $z['liga'] ? $was( $z ) : null, $alle ) );
	$aus  = array();
	$tor  = array();
	foreach ( dct_torjaeger() as $s ) {
		foreach ( $s['saisons'] as $jahr => $n ) {
			$tor[ $jahr ] = max( $tor[ $jahr ] ?? array( 0, '' ), array( $n, $s['name'] ) );
		}
	}
	foreach ( array(
		array( 'Die meisten Punkte', fn( $z ) => 3 * $z['s'] + $z['u'], 'max', false, fn( $z ) => dct_menge( $z['s'], 'Sieg', 'Siege' ) . ', ' . $z['u'] . ' Remis, ' . dct_menge( $z['n'], 'Niederlage', 'Niederlagen' ) . ', gerechnet mit drei Punkten je Sieg.' ),
		array( 'Die meisten Tore', fn( $z ) => $z['tore'], 'max', false, fn( $z ) => 'Im Schnitt ' . number_format( $z['tore'] / ( $z['s'] + $z['u'] + $z['n'] ), 1, ',', '.' ) . ' je Spiel.' ),
		array( 'Die wenigsten Gegentore', fn( $z ) => $z['gegen'], 'min', false, fn( $z ) => 'In ' . ( $z['s'] + $z['u'] + $z['n'] ) . ' Spielen.' ),
		array( 'Die meisten Tore eines Spielers', fn( $z ) => $tor[ $z['jahr'] ][0] ?? 0, 'max', false, fn( $z ) => $tor[ $z['jahr'] ][1] . ' schoss sie, alle in der Bundesliga.' ),
		array( 'Die wenigsten Punkte', fn( $z ) => 3 * $z['s'] + $z['u'], 'min', true, fn( $z ) => dct_menge( $z['s'], 'Sieg', 'Siege' ) . ', ' . $z['u'] . ' Remis, ' . dct_menge( $z['n'], 'Niederlage', 'Niederlagen' ) . '.' ),
		array( 'Die meisten Gegentore', fn( $z ) => $z['gegen'], 'max', true, fn( $z ) => 'In ' . ( $z['s'] + $z['u'] + $z['n'] ) . ' Spielen.' ),
	) as list( $titel, $was, $wie, $schlecht, $satz ) ) {
		$w  = $wert( $was );
		$da = array_filter( $w, fn( $x ) => null !== $x );
		if ( ! $da ) {
			continue;
		}
		$best  = 'max' === $wie ? max( $da ) : min( $da );
		$jahre = array_keys( $da, $best, true );
		$z     = current( array_filter( $alle, fn( $x ) => $x['jahr'] === $jahre[0] ) );
		$aus[] = array( $best, $titel, $jahre, $satz( $z ), $w, $schlecht );
	}
	return $aus;
}

/** Alle Spielzeiten als Säulen, die mit dem Rekord in Grün oder, wenn es kein guter ist, in Schwarz. */
function dct_rekord_saeulen( $werte, $jahre, $schlecht ) {
	$hoch = max( array_filter( $werte, fn( $x ) => null !== $x ) );
	$html = '';
	foreach ( $werte as $jahr => $w ) {
		$html .= '<i style="--w:' . ( null === $w ? '0' : round( $w / $hoch, 3 ) ) . '"' . ( in_array( $jahr, $jahre, true ) ? ' class="' . ( $schlecht ? 'ist-tief' : 'ist-hoch' ) . '"' : '' ) . '></i>';
	}
	return '<div class="rekord__saeulen" aria-hidden="true"><div>' . $html . '</div><p><span>' . (int) array_key_first( $werte ) . '</span><span>' . (int) array_key_last( $werte ) . '</span></p></div>';
}

/** Was ein Spieler oder Trainer sammelte: Zahl, Überschrift, Bild, Satz als HTML, die nächsten als Liste aus HTML. */
function dct_rekord_leute() {
	$alle = array_values( array_filter( dct_gladbacher(), fn( $e ) => ! empty( $e['bu'] ) || ! empty( $e['s'] ) ) );
	usort( $alle, fn( $a, $b ) => $b['sp'] <=> $a['sp'] );
	$bund = array_values( array_filter( $alle, fn( $e ) => ! empty( $e['bu'] ) ) );
	usort( $bund, fn( $a, $b ) => $b['bu'][0] <=> $a['bu'][0] );
	$tor  = array_values( dct_torjaeger() );
	$elf  = array();
	foreach ( dct_tor_liste() as $t ) {
		if ( $t['elfer'] && $t['wer'] && 'Eigentor' !== $t['wer'] ) {
			$elf[ $t['wer'] ] = array( 'wer' => $t['wer'], 'name' => dct_torjaeger_name( $t['wer'] ), 'elfer' => ( $elf[ $t['wer'] ]['elfer'] ?? 0 ) + 1 );
		}
	}
	usort( $elf, fn( $a, $b ) => $b['elfer'] <=> $a['elfer'] );
	$name = function ( $s ) {
		$id = dct_gladbacher_schuetzen()[ $s['wer'] ] ?? '';
		return $id ? dct_gladbacher_link( dct_gladbacher()[ $id ], $s['name'] ) : esc_html( $s['name'] );
	};
	$zeile = fn( $zahl, $wer ) => '<b>' . $zahl . '</b> <span>' . $wer . '</span>';
	$jung  = array_values( dct_fohlen_rang( 4 ) );
	$alt   = array_values( dct_fohlen_rang( 4, true ) );
	$jahre = fn( $x ) => dct_gladbacher_alter( $x[0]['g'], $x[1][1] );
	$alter = fn( $x ) => '<span class="ist-ganz">' . dct_gladbacher_link( $x[0] ) . ', ' . esc_html( dct_fohlen_alter( $x[0]['g'], $x[1][1] ) ) . '</span>';
	// Wer zweimal da war, dessen Spiele zählen zusammen.
	$bank = array();
	foreach ( dct_trainer_amtszeiten() as $b ) {
		$bank[ $b['name'] ] = array( ( $bank[ $b['name'] ][0] ?? 0 ) + count( $b['spiele'] ), $b['name'], array_merge( $bank[ $b['name'] ][2] ?? array(), array( $b['zeit'] ) ) );
	}
	$bank = array_values( $bank );
	usort( $bank, fn( $a, $b ) => $b[0] <=> $a[0] );
	$aus = array();
	if ( $bund ) {
		$aus[] = array( $bund[0]['bu'][0], "Bundes\u{ad}ligaspiele", dct_lager_gesicht_immer( $bund[0] ), dct_gladbacher_link( $bund[0] ) . ( $alle[0]['id'] !== $bund[0]['id'] ? '. Zählt die zweite Liga mit, liegt ' . dct_gladbacher_link( $alle[0] ) . ' mit ' . $alle[0]['sp'] . ' Spielen vorn' : '' ) . '.', array_map( fn( $e ) => $zeile( $e['bu'][0], dct_gladbacher_link( $e ) ), array_slice( $bund, 1, 4 ) ) );
	}
	if ( $tor && $elf ) {
		$aus[] = array( $tor[0]['liga'], "Bundes\u{ad}ligatore", dct_lager_gesicht_wer( $tor[0]['wer'] ), $name( $tor[0] ) . '. Mit Pokal und Europa waren es ' . ( $tor[0]['liga'] + $tor[0]['zweite'] + $tor[0]['pokal'] + $tor[0]['europa'] + $tor[0]['relegation'] ) . '.', array_map( fn( $s ) => $zeile( $s['liga'], $name( $s ) ), array_slice( $tor, 1, 4 ) ) );
		$aus[] = array( $elf[0]['elfer'], 'verwandelte Elfmeter', dct_lager_gesicht_wer( $elf[0]['wer'] ), $name( $elf[0] ) . ', in allen Wettbewerben zusammen.', array_map( fn( $s ) => $zeile( $s['elfer'], $name( $s ) ), array_slice( $elf, 1, 4 ) ) );
	}
	if ( $jung && $alt ) {
		$aus[] = array( $jahre( $jung[0] ), 'Jahre alt, der jüngste Torschütze', dct_lager_gesicht_immer( $jung[0][0] ), dct_gladbacher_link( $jung[0][0] ) . ' war ' . esc_html( dct_fohlen_alter( $jung[0][0]['g'], $jung[0][1][1] ) ) . ' alt.', array_map( $alter, array_slice( $jung, 1 ) ) );
		$aus[] = array( $jahre( $alt[0] ), 'Jahre alt, der älteste Torschütze', dct_lager_gesicht_immer( $alt[0][0] ), dct_gladbacher_link( $alt[0][0] ) . ' war ' . esc_html( dct_fohlen_alter( $alt[0][0]['g'], $alt[0][1][1] ) ) . ' alt.', array_map( $alter, array_slice( $alt, 1 ) ) );
	}
	if ( $bank ) {
		$aus[] = array( $bank[0][0], 'Ligaspiele als Trainer', dct_lager_gesicht_trainer( $bank[0][1], 1970 ), dct_bank_link( $bank[0][1] ) . ', ' . esc_html( dct_aufzaehlung( $bank[0][2] ) . ( preg_match( '/^\D*19(?:[45]\d|6[0-4])/', $bank[0][2][0] ) ? ', gezählt ab dem Aufstieg 1965' : '' ) ) . '.', array_map( fn( $b ) => $zeile( $b[0], dct_bank_link( $b[1] ) ), array_slice( $bank, 1, 4 ) ) );
	}
	return $aus;
}

/**
 * Pokal und Europa: die höchsten Siege und Niederlagen, die besten Schützen, das größte Heimspiel.
 * Liste aus array( Zahl, Überschrift, Text, Adresse ), wie dct_pokal_auffaellig().
 */
function dct_rekord_pokal() {
	$da  = dct_pokal_auffaellig();
	$aus = array_slice( $da, 0, 4 );
	foreach ( array( 'europa' => 'Tore in Europa', 'pokal' => 'Tore im DFB-Pokal' ) as $wo => $titel ) {
		$tor = array_values( dct_torjaeger() );
		usort( $tor, fn( $a, $b ) => array( $b[ $wo ], $b['liga'] ) <=> array( $a[ $wo ], $a['liga'] ) );
		if ( count( $tor ) > 3 && $tor[2][ $wo ] ) {
			$id     = dct_gladbacher_schuetzen()[ $tor[0]['wer'] ] ?? '';
			$zweite = array_column( array_filter( array_slice( $tor, 1 ), fn( $t ) => $t[ $wo ] === $tor[1][ $wo ] ), 'name' );
			$aus[]  = array( $tor[0][ $wo ], $titel, $tor[0]['name'] . ', dahinter ' . ( count( $zweite ) > 1 ? dct_aufzaehlung( $zweite ) . ' mit je ' . $tor[1][ $wo ] : $tor[1]['name'] . ' mit ' . $tor[1][ $wo ] . ' und ' . $tor[2]['name'] . ' mit ' . $tor[2][ $wo ] ), $id ? dct_gladbacher_url( $id ) : '' );
		}
	}
	$heim = array_filter( dct_rekord_spiele()[0], fn( $s ) => $s['heim'] && ! $s['neutral'] && $s['leute'] );
	usort( $heim, fn( $a, $b ) => $b['leute'] <=> $a['leute'] );
	if ( $heim && $heim[0]['wett'] ) {
		$s     = $heim[0];
		$aus[] = array( number_format( $s['leute'], 0, ',', '.' ), 'Zuschauer beim größten Heimspiel', $s['tore'] . ':' . $s['gegen'] . ' gegen ' . dct_gegner_den( $s['gegner'] ) . ', ' . wp_date( 'j. F Y', $s['zeit'] ) . ( $s['ort'] ? ' in ' . $s['ort'] : '' ), dct_zettel_adresse( $s['kurz'], $s['saison'] ) );
	}
	return array_merge( $aus, array_slice( $da, 5, 1 ) );
}

/** Die meisten Tore eines Spielers in einem Pflichtspiel: Zahl, dann Listen aus array( Tore, Schütze als HTML, erstes Tor ). */
function dct_rekord_fuenf() {
	$je = array();
	foreach ( dct_tor_liste() as $t ) {
		if ( $t['wer'] && 'Eigentor' !== $t['wer'] ) {
			$k        = $t['zeit'] . $t['wer'];
			$je[ $k ] = array( ( $je[ $k ][0] ?? 0 ) + 1, $je[ $k ][1] ?? $t );
		}
	}
	$je = array_values( array_filter( $je, fn( $x ) => $x[0] > 3 ) );
	usort( $je, fn( $a, $b ) => array( $b[0], $a[1]['zeit'] ) <=> array( $a[0], $b[1]['zeit'] ) );
	return array_map(
		function ( $x ) {
			$id = dct_gladbacher_schuetzen()[ $x[1]['wer'] ] ?? '';
			$n  = dct_torjaeger_name( $x[1]['wer'] );
			return array( $x[0], ( $id ? dct_gladbacher_link( dct_gladbacher()[ $id ], $n ) : esc_html( $n ) ) . ' ' . '<a href="' . esc_url( dct_tor_url( $x[1] ) ) . '">' . esc_html( dct_fohlen_spiel( $x[1] ) ) . '</a>, ' . esc_html( wp_date( 'j. F Y', $x[1]['zeit'] ) . ( $x[1]['wett'] ? ', ' . $x[1]['wett'] : '' ) ), $x[1] );
		},
		$je
	);
}

/** Der höchste Sieg in der Liga, das 12:0 von 1978. */
function dct_rekord_hoechster() {
	$siege = array_filter( dct_alle_spiele(), fn( $s ) => $s['tore'] > $s['gegen'] );
	usort( $siege, fn( $a, $b ) => array( $b['tore'] - $b['gegen'], $b['tore'], $a['datum'] ) <=> array( $a['tore'] - $a['gegen'], $a['tore'], $b['datum'] ) );
	return $siege[0] ?? null;
}

/** Die Tore eines Ligaspiels der Reihe nach: Liste aus array( Minute, Schütze ). Leer, wenn die Torfolge fehlt. */
function dct_rekord_tore( $s ) {
	$tag  = dct_tag( $s['datum'] );
	$z    = current( array_filter( dct_zettel( dct_spielzeit_von( $tag ) ), fn( $z ) => ! $z['pokal'] && dct_tag( $z['zeit'] ) === $tag ) );
	$lauf = $z ? ( $z['lauf'] ?? dct_zettel_tisch( $z )['lauf'] ?? null ) : null;
	return array_map( fn( $t ) => array( min( $t[1] ? 45 : 90, $t[0] ), $t[3] ), array_values( $lauf ? $lauf : array() ) );
}

/** Die Stufen als Fläche, zehn Punkte hoch je Tor. Nach der 90. Minute bleibt ein Stück, damit man auch die letzte Stufe sieht. */
function dct_rekord_stufen( $tore ) {
	$hoch = 10 * count( $tore );
	$pfad = 'M0 ' . $hoch;
	foreach ( $tore as $i => $t ) {
		$pfad .= 'H' . $t[0] . 'V' . ( $hoch - 10 * $i - 10 );
	}
	return 'viewBox="0 0 93 ' . $hoch . '" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="' . $pfad . 'H93V' . $hoch . 'z"/></svg>';
}

/** Das 12:0 als Treppe: bei jedem Tor eine Stufe höher. */
function dct_rekord_treppe( $s ) {
	$tore = dct_rekord_tore( $s );
	$wer  = '';
	foreach ( $tore as $i => $t ) {
		$wer .= '<li style="--x:' . round( $t[0] / .93, 2 ) . '%;--y:' . round( 100 * ( $i + 1 ) / count( $tore ), 2 ) . '%"><b>' . $t[0] . '.</b> ' . esc_html( $t[1] ) . '</li>';
	}
	return $tore ? '<div class="rekord__treppe"><svg ' . dct_rekord_stufen( $tore ) . '<p class="rekord__achse" aria-hidden="true"><span>Anpfiff</span> <span>Abpfiff</span></p><ol>' . $wer . '</ol></div>' : '';
}

/** Fürs Archiv: die Treppe im Kleinen. */
function dct_rekord_silhouette() {
	$s    = dct_rekord_hoechster();
	$tore = $s ? dct_rekord_tore( $s ) : array();
	return $tore ? '<svg class="silhouette rekord__klein" ' . dct_rekord_stufen( $tore ) : '';
}
