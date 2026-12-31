<?php
/**
 * Seite „Gladbachs Torjäger“: Wer die Tore seit 1965 geschossen hat, Saison für Saison.
 * Gezählt wird aus den Spielzetteln, ein neues Tor ist also nach dem Abpfiff von selbst dabei.
 */
defined( 'ABSPATH' ) || exit;

/** Vornamen. Wo der Spielzettel schon den Rufnamen nennt (Raffael, Dante, Chiquinho, Kahê, Zé Antonio), steht hier nichts. */
const DCT_VORNAMEN = array(
	'Ackermann' => 'Klaus', 'Aidoo' => 'Lawrence', 'Andersson' => 'Patrik', 'Arango' => 'Juan', 'Asanin' => 'Sladjan', 'Auer' => 'Benjamin', 'Bakalorz' => 'Dirk', 'Baumjohann' => 'Alexander',
	'Belanov' => 'Igor', 'Bensebaini' => 'Ramy', 'Bleidick' => 'Hartwig', 'Bobadilla' => 'Raúl', 'Böhme' => 'Jörg', 'Bögelund' => 'Kasper', 'Bolin' => 'Hugo', 'Bonhof' => 'Rainer', 'Borowka' => 'Uli', 'Bradley' => 'Michael', 'Broich' => 'Thomas', 'Brouwers' => 'Roel', 'Bruns' => 'Hans-Günter',
	'Castrop' => 'Jens', 'Christensen' => 'Andreas', 'Colautti' => 'Roberto', 'Coulibaly' => 'Soumaila', 'Criens' => 'Hans-Jörg', 'Čvančara' => 'Tomáš', 'Daems' => 'Filip', 'Dahlin' => 'Martin', 'Dahoud' => 'Mahmoud', 'Danner' => 'Dietmar', 'De Camargo' => 'Igor', 'de Jong' => 'Luuk', 'Del’Haye' => 'Karl', 'Demo' => 'Igor', 'Dietrich' => 'Peter', 'Diks' => 'Kevin', 'Domínguez' => 'Álvaro', 'Dreßen' => 'Hans-Georg', 'Drmić' => 'Josip',
	'Effenberg' => 'Stefan', 'Elvedi' => 'Nico', 'Embolo' => 'Breel', 'Engelhardt' => 'Yannik', 'Fach' => 'Holger', 'Forssell' => 'Mikael', 'Friend' => 'Rob', 'Frontzeck' => 'Michael', 'Ginter' => 'Matthias', 'Gohouri' => 'Steve', 'Hack' => 'Robin', 'Hahn' => 'André', 'Hanke' => 'Mike', 'Hannes' => 'Wilfried', 'Hausweiler' => 'Markus', 'Hazard' => 'Thorgan', 'Heinz' => 'Marek', 'Herlovsen' => 'Kai Erik', 'Herrlich' => 'Heiko', 'Herrmann' => 'Patrick', 'Heynckes' => 'Jupp', 'Hochstätter' => 'Christian', 'Hofmann' => 'Jonas', 'Honorat' => 'Franck', 'Hrgota' => 'Branimir',
	'Idrissou' => 'Mohamadou', 'Insúa' => 'Federico', 'Itakura' => 'Ko', 'Jansen' => 'Marcell', 'Jantschke' => 'Tony', 'Jensen' => 'Henning', 'Johnson' => 'Fabian', 'Juskowiak' => 'Andrzej', 'Kastenmaier' => 'Thomas', 'Ketelaer' => 'Marcel', 'Kleindienst' => 'Tim', 'Klinkert' => 'Michael', 'Klinkhammer' => 'Hans', 'Kluge' => 'Peer', 'Koné' => 'Manu', 'Köppel' => 'Horst', 'Köstner' => 'Lorenz-Günther', 'Korzynietz' => 'Bernd', 'Kramer' => 'Christoph', 'Krauss' => 'Bernd', 'Kruse' => 'Max', 'Kulik' => 'Christian',
	'Lainer' => 'Stefan', 'Laumen' => 'Herbert', 'le Fevre' => 'Ulrik', 'Lidberg' => 'Isac', 'Lienen' => 'Ewald', 'Lupescu' => 'Ioan', 'Machino' => 'Shuto', 'Marin' => 'Marko', 'Marx' => 'Thorben', 'Matmour' => 'Karim', 'Matthäus' => 'Lothar', 'Max' => 'Martin', 'Meier' => 'Norbert', 'Meyer' => 'Peter', 'Milder' => 'Egon', 'Mill' => 'Frank', 'Mlapa' => 'Peniel', 'Mohya' => 'Wael', 'Müller' => 'Ludwig', 'Münch' => 'Markus',
	'Ndjeng' => 'Marcel', 'Netz' => 'Luca', 'Netzer' => 'Günter', 'Neuhaus' => 'Florian', 'Neun' => 'Jörg', 'Neuville' => 'Oliver', 'Ngoumou' => 'Nathan', 'Nickel' => 'Harald', 'Nordtveit' => 'Håvard', 'Paauwe' => 'Patrick', 'Paßlack' => 'Stephan', 'Pettersson' => 'Jörgen', 'Pflipsen' => 'Karlheinz', 'Pinkall' => 'Kurt', 'Pléa' => 'Alassane', 'Pletsch' => 'Marcelo', 'Pöggeler' => 'Rudolf', 'Polster' => 'Toni', 'Rafael' => 'Nando', 'Rahn' => 'Uwe', 'Reich' => 'Siegfried', 'Reitz' => 'Rocco', 'Reus' => 'Marco', 'Ringels' => 'Norbert', 'Rösler' => 'Sascha', 'Rupp' => 'Bernd',
	'Salou' => 'Bachirou', 'Sander' => 'Philipp', 'Scally' => 'Joe', 'Schäfer' => 'Winfried', 'Schäffer' => 'Frank', 'Schneider' => 'Martin', 'Siebatcheu' => 'Jordan', 'Sieloff' => 'Klaus-Dieter', 'Simonsen' => 'Allan', 'Skoubo' => 'Morten', 'Sonck' => 'Wesley', 'Sopic' => 'Željko', 'Spies' => 'Michael', 'Sternkopf' => 'Michael', 'Stielike' => 'Uli', 'Stindl' => 'Lars', 'Stöger' => 'Kevin', 'Stranzl' => 'Martin', 'Strasser' => 'Jeff', 'Svěrkoš' => 'Václav', 'Tabaković' => 'Haris', 'Thiele' => 'Günter', 'Thuram' => 'Marcus', 'Traoré' => 'Ibrahima', 'Ulich' => 'Ivo', 'van Hout' => 'Joris', 'van Houdt' => 'Peter', 'van Lent' => 'Arie', 'Veh' => 'Armin', 'Vestergaard' => 'Jannik', 'Villa' => 'Marco', 'Vogts' => 'Berti',
	'Weigl' => 'Julian', 'Wendt' => 'Oscar', 'Wimmer' => 'Herbert', 'Winkhold' => 'André', 'Witeczek' => 'Marcel', 'Wittkamp' => 'Hans-Jürgen', 'Wohlers' => 'Horst', 'Wolf' => 'Hannes', 'Woronin' => 'Andrij', 'Wuttke' => 'Wolfram', 'Wynhoff' => 'Peter', 'Xhaka' => 'Granit', 'Zakaria' => 'Denis',
);

/** Zwei Spieler, ein Nachname: bis zu welcher Spielzeit es der erste war, wie er hieß und wie der zweite. */
const DCT_NAMENSVETTERN = array( 'Kremers' => array( 1967, 'Erwin', 'Helmut' ), 'Nielsen' => array( 1985, 'Carsten', 'Peter' ), 'Schulz' => array( 2000, '', 'Nico' ) );

/** Die Torschützenkönige der Bundesliga aus Gladbach, dazu, mit wem sie sich den Titel teilten. */
const DCT_TORKOENIGE = array( 1973 => array( 'Heynckes', 'Gerd Müller' ), 1974 => array( 'Heynckes', '' ), 1986 => array( 'Rahn', '' ), 1994 => array( 'Herrlich', 'Mario Basler' ) );

/**
 * Jedes Gladbacher Tor in einem gewerteten Pflichtspiel seit 1965, das älteste zuerst.
 * Köppels 1:0 gegen Bremen im Spiel mit dem Pfostenbruch ist dabei: Gewertet wurde es mit 0:2, beim DFB blieb das Tor stehen.
 * Ein Tor: wer („Heynckes“, „Nielsen, Peter“, „Eigentor“, leer, wenn der Name fehlt), wo („liga“, „zweite“, „pokal“, „europa“, „relegation“), saison, zeit, gegner, heim, tore, gegen, elfer, url.
 */
function dct_tor_liste() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus = array();
	foreach ( dct_profil_zeiten() as $p ) {
		foreach ( dct_zettel( $p['jahr'] ) as $z ) {
			if ( 'nicht gewertet' === ( $z['hinweis'] ?? '' ) ) {
				continue;
			}
			$wett    = $z['pokal'] ? dct_zettel_wett( $z ) : '';
			$wo      = ! $z['pokal'] ? ( 1 === $p['liga'] ? 'liga' : 'zweite' ) : ( array( 'DFB-Pokal' => 'pokal', 'Relegation' => 'relegation' )[ $wett ] ?? 'europa' );
			$wir     = $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] );
			$pfosten = ! $z['pokal'] && '19710403' === wp_date( 'Ymd', $z['zeit'] );
			foreach ( $pfosten ? array( array( 7, 0, true, 'Köppel', '' ) ) : ( $z['lauf'] ?? array() ) as $t ) {
				if ( $t[2] !== $z['heim'] ) {
					continue;
				}
				$aus[] = array( 'wer' => 'Eigentor' === $t[4] ? 'Eigentor' : dct_torjaeger_wer( '' === $t[3] ? '' : dct_zettel_schuetze( $z, $t ), $p['jahr'] ), 'wo' => $wo, 'saison' => $p['jahr'], 'zeit' => $z['zeit'], 'gegner' => $z['gegner'], 'heim' => $z['heim'], 'tore' => $wir[0], 'gegen' => $wir[1], 'elfer' => 'Elfmeter' === $t[4], 'url' => dct_zettel_url( $z, $p['jahr'] ) );
			}
		}
	}
	usort( $aus, fn( $a, $b ) => $a['zeit'] <=> $b['zeit'] );
	return $aus;
}

/** Der Schlüssel eines Schützen, bei Namensvettern mit Vornamen: „Nielsen, Peter“. */
function dct_torjaeger_wer( $name, $jahr ) {
	$zwei = DCT_NAMENSVETTERN[ $name ] ?? null;
	return $zwei ? rtrim( $name . ', ' . $zwei[ $jahr <= $zwei[0] ? 1 : 2 ], ', ' ) : $name;
}

/** „Jupp Heynckes“, „Peter Nielsen“, „Raffael“ */
function dct_torjaeger_name( $wer ) {
	list( $nach, $vor ) = array_pad( explode( ', ', $wer ), 2, DCT_VORNAMEN[ $wer ] ?? '' );
	return ltrim( "$vor $nach" );
}

/**
 * Alle Schützen, die meisten Bundesligatore zuerst: wer, name, kurz (Adresse), liga, zweite, pokal, europa, relegation, elfer (Bundesliga),
 * saisons (Spielzeit => Ligatore), erst und letzt (Ligatore), gegner (array( Name, Tore ) oder null) und platz.
 */
function dct_torjaeger() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus = array();
	foreach ( dct_tor_liste() as $t ) {
		if ( in_array( $t['wer'], array( '', 'Eigentor' ), true ) ) {
			continue;
		}
		$s = &$aus[ $t['wer'] ];
		$s ??= array( 'wer' => $t['wer'], 'name' => dct_torjaeger_name( $t['wer'] ), 'kurz' => dct_duell_kurz( str_replace( ', ', '-', $t['wer'] ) ), 'liga' => 0, 'zweite' => 0, 'pokal' => 0, 'europa' => 0, 'relegation' => 0, 'elfer' => 0, 'saisons' => array(), 'gegen' => array(), 'erst' => null, 'letzt' => null );
		++$s[ $t['wo'] ];
		if ( 'liga' === $t['wo'] || 'zweite' === $t['wo'] ) {
			$s['saisons'][ $t['saison'] ] = ( $s['saisons'][ $t['saison'] ] ?? 0 ) + 1;
		}
		if ( 'liga' === $t['wo'] ) {
			$s['elfer'] += (int) $t['elfer'];
			$g                = dct_gegner_heute( dct_archiv_verein( $t['gegner'] ) ? dct_archiv_verein( $t['gegner'] ) : $t['gegner'] );
			$s['gegen'][ $g ] = ( $s['gegen'][ $g ] ?? 0 ) + 1;
			$s['erst']      ??= $t;
			$s['letzt']       = $t;
		}
		unset( $s );
	}
	uasort( $aus, fn( $a, $b ) => array( $b['liga'], $b['zweite'], $b['pokal'] + $b['europa'], $a['wer'] ) <=> array( $a['liga'], $a['zweite'], $a['pokal'] + $a['europa'], $b['wer'] ) );
	$n = 0;
	$v = null;
	foreach ( $aus as &$s ) {
		++$n;
		$s['platz']  = $v && $v['liga'] === $s['liga'] ? $v['platz'] : $n;
		$hoch        = $s['gegen'] ? max( $s['gegen'] ) : 0;
		$beste       = array_keys( $s['gegen'], $hoch, true );
		$s['gegner'] = $hoch > 2 && 1 === count( $beste ) ? array( $beste[0], $hoch ) : null;
		$v           = $s;
	}
	return $aus;
}

/** Auf der Spielerseite: „17 Bundesligatore für Gladbach, Platz 52 seit 1965“ */
function dct_torjaeger_weg( $s ) {
	$url = dct_seite_url( 'torjaeger' );
	$t   = $url ? dct_torjaeger()[ dct_torjaeger_wer( dct_schuetze( $s['name'] ), PHP_INT_MAX ) ] ?? null : null;
	return $t && $t['liga'] ? '<p class="stationen__weg"><a class="pfeil" href="' . esc_url( $url . '#' . $t['kurz'] ) . '">' . esc_html( dct_menge( $t['liga'], 'Bundesligator', 'Bundesligatore' ) . ' für Gladbach, Platz ' . $t['platz'] . ' seit 1965' ) . '</a></p>' : '';
}

/** Wer heute noch im Kader steht: Schlüssel => Adresse der Spielerseite. */
function dct_torjaeger_kader() {
	$aus = array();
	foreach ( dct_spieler_daten()['spieler'] as $s ) {
		$wer         = dct_torjaeger_wer( dct_schuetze( $s['name'] ), PHP_INT_MAX );
		$aus[ $wer ] = isset( dct_torjaeger()[ $wer ] ) ? dct_spieler_url( $s['id'] ) : '';
	}
	return array_filter( $aus );
}

/** Ligatore je Spielzeit: Jahr => Anzahl, auch die Eigentore der Gegner. */
function dct_torjaeger_saisons() {
	$aus = array_fill_keys( array_column( dct_profil_zeiten(), 'jahr' ), 0 );
	foreach ( dct_tor_liste() as $t ) {
		$aus[ $t['saison'] ] += (int) in_array( $t['wo'], array( 'liga', 'zweite' ), true );
	}
	return $aus;
}

/** „1973/74“ */
function dct_torjaeger_zeit( $jahr ) {
	return $jahr . '/' . sprintf( '%02d', ( $jahr + 1 ) % 100 );
}

/** Eine Säule: links die geraden, rechts die ungeraden Kästchen, unten die des gewählten Spielers. js/torjaeger.js setzt --tw, --twl und --twr neu. */
function dct_torjaeger_saeule( $alle, $wahl, $zweite, $da ) {
	return '<i' . ( $zweite || $da ? ' class="' . trim( ( $zweite ? 'ist-zweite' : '' ) . ( $da ? ' ist-da' : '' ) ) . '"' : '' ) . ' style="--n:' . $alle . ';--nl:' . (int) ceil( $alle / 2 ) . ';--nr:' . intdiv( $alle, 2 ) . ';--tw:' . $wahl . ';--twl:' . (int) ceil( $wahl / 2 ) . ';--twr:' . intdiv( $wahl, 2 ) . '"></i>';
}

/** Die beste Spielzeit eines Schützen, bei Gleichstand die frühere. */
function dct_torjaeger_beste( $s ) {
	return $s['saisons'] ? array_search( max( $s['saisons'] ), $s['saisons'], true ) : 0;
}

/** „Platz 1, Bundesligatore von 1965 bis 1978“ */
function dct_torjaeger_unterzeile( $s ) {
	if ( ! $s['liga'] ) {
		return 'Traf für Gladbach, aber nie in der Bundesliga';
	}
	list( $von, $bis ) = array( wp_date( 'Y', $s['erst']['zeit'] ), wp_date( 'Y', $s['letzt']['zeit'] ) );
	return 'Platz ' . $s['platz'] . ', ' . ( 1 === $s['liga'] ? 'Bundesligator' : 'Bundesligatore' ) . ( $von === $bis ? " im Jahr $von" : " von $von bis $bis" );
}

/** „Davon elf vom Punkt. Dazu 23 im DFB-Pokal und 45 im Europapokal. Die meisten gegen Essen: 15.“ */
function dct_torjaeger_satz( $s ) {
	$dazu = array_filter( array_map( fn( $wo, $wort ) => $s[ $wo ] ? dct_zahlwort( $s[ $wo ] ) . ' ' . $wort : '', array( 'zweite', 'pokal', 'europa', 'relegation' ), array( 'in der 2. Liga', 'im DFB-Pokal', 'im Europapokal', 'in der Relegation' ) ) );
	$ende = array_pop( $dazu );
	return trim( ( $s['elfer'] ? ( $s['elfer'] === $s['liga'] ? 'Alle vom Punkt.' : 'Davon ' . dct_zahlwort( $s['elfer'] ) . ' vom Punkt.' ) : '' ) . ( $ende ? ( $s['liga'] ? ' Dazu ' : ' Es waren ' ) . ( $dazu ? implode( ', ', $dazu ) . ' und ' : '' ) . $ende . '.' : '' ) . ( $s['gegner'] ? ' Die meisten gegen ' . dct_gegner_den( $s['gegner'][0] ) . ': ' . $s['gegner'][1] . '.' : '' ) );
}

/** Die Schützen einer Spielzeit: wer => Tore, die meisten zuerst. */
function dct_torjaeger_saison( $jahr ) {
	$liste = array();
	foreach ( dct_torjaeger() as $wer => $s ) {
		if ( isset( $s['saisons'][ $jahr ] ) ) {
			$liste[ $wer ] = $s['saisons'][ $jahr ];
		}
	}
	arsort( $liste );
	return $liste;
}

/** Der Weg eines Schützen als Streifen über alle Spielzeiten, die Höhe ist die Zahl der Tore. Zweite Liga dunkler. */
function dct_torjaeger_streifen( $s, $jahre, $hoch ) {
	$pfad = array( '', '' );
	$da   = array_flip( $jahre );
	foreach ( $s['saisons'] as $jahr => $n ) {
		$pfad[ 1 === dct_torjaeger_liga( $jahr ) ? 0 : 1 ] .= 'M' . ( $da[ $jahr ] * 10 + 1 ) . ' 30v-' . round( max( 2, $n / $hoch * 30 ), 1 ) . 'h8v' . round( max( 2, $n / $hoch * 30 ), 1 ) . 'z';
	}
	return '<svg class="torjaeger__streifen" viewBox="0 0 ' . ( 10 * count( $jahre ) ) . ' 30" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="' . $pfad[0] . '"/>' . ( $pfad[1] ? '<path class="ist-zweite" d="' . $pfad[1] . '"/>' : '' ) . '</svg>';
}

function dct_torjaeger_liga( $jahr ) {
	static $ligen = null;
	$ligen ??= array_column( dct_profil_zeiten(), 'liga', 'jahr' );
	return $ligen[ $jahr ] ?? 1;
}

/** Eine Zeile der Rangliste. */
function dct_torjaeger_zeile( $s, $jahre, $hoch, $kader ) {
	$von = wp_date( 'Y', $s['erst']['zeit'] );
	$bis = wp_date( 'Y', $s['letzt']['zeit'] );
	return '<li value="' . (int) $s['platz'] . '"><b aria-hidden="true">' . (int) $s['platz'] . '.</b><p><span data-wer="' . esc_attr( $s['kurz'] ) . '">' . esc_html( $s['name'] ) . '</span> <small>' . esc_html( $von === $bis ? $von : $von . '–' . $bis ) . ( isset( $kader[ $s['wer'] ] ) ? ', <a href="' . esc_url( $kader[ $s['wer'] ] ) . '">im Kader</a>' : '' ) . '</small></p>' . dct_torjaeger_streifen( $s, $jahre, $hoch ) . '<strong>' . (int) $s['liga'] . '<span class="screen-reader-text"> Tore</span></strong></li>';
}

/** Die besten Schützen in einem Wettbewerb („pokal“, „europa“), bei Gleichstand auf dem letzten Platz kommen alle mit. */
function dct_torjaeger_wettbewerb( $wo, $anzahl ) {
	$liste = array_filter( array_map( fn( $s ) => $s[ $wo ], dct_torjaeger() ) );
	arsort( $liste );
	$grenze = array_values( $liste )[ $anzahl - 1 ] ?? 1;
	return array_filter( $liste, fn( $n ) => $n >= $grenze );
}

/** Die Spiele, in denen einer vier Tore und mehr schoss, die meisten zuerst: array( wer, Zahl, Tor ). */
function dct_torjaeger_viele() {
	$spiele = array();
	foreach ( dct_tor_liste() as $t ) {
		if ( ! in_array( $t['wer'], array( '', 'Eigentor' ), true ) ) {
			$spiele[ $t['wer'] . '|' . $t['zeit'] ][] = $t;
		}
	}
	$spiele = array_map( fn( $l ) => array( $l[0]['wer'], count( $l ), $l[0] ), array_values( array_filter( $spiele, fn( $l ) => count( $l ) > 3 ) ) );
	usort( $spiele, fn( $a, $b ) => array( $b[1], $b[2]['zeit'] ) <=> array( $a[1], $a[2]['zeit'] ) );
	return $spiele;
}

/** Was js/torjaeger.js braucht. */
function dct_torjaeger_daten() {
	$kader = dct_torjaeger_kader();
	return array(
		'jahre'   => array_keys( dct_torjaeger_saisons() ),
		'koenige' => array_map( fn( $k ) => array( dct_torjaeger()[ $k[0] ]['kurz'] ?? '', $k[1] ), DCT_TORKOENIGE ),
		'leute'   => array_values( array_map( fn( $s ) => array( $s['kurz'], $s['name'], explode( ',', $s['wer'] )[0], $s['liga'], dct_torjaeger_unterzeile( $s ), dct_torjaeger_satz( $s ), $s['saisons'] ? $s['saisons'] : new stdClass(), $kader[ $s['wer'] ] ?? '' ), dct_torjaeger() ) ),
	);
}

/** Das Bild für Kacheln: die Säulen aller Spielzeiten, hell darin der Rekordschütze. */
function dct_torjaeger_silhouette() {
	$saisons = dct_torjaeger_saisons();
	$erster  = current( dct_torjaeger() );
	$hoch    = max( 1, max( $saisons ) );
	$breit   = 160 / max( 1, count( $saisons ) );
	$pfad    = array( '', '' );
	$i       = 0;
	foreach ( $saisons as $jahr => $n ) {
		$w     = $erster['saisons'][ $jahr ] ?? 0;
		$teil  = fn( $von, $bis ) => $bis > $von ? 'M' . round( $i * $breit, 2 ) . ' ' . round( 90 - $von / $hoch * 88, 2 ) . 'h' . round( $breit * .8, 2 ) . 'V' . round( 90 - $bis / $hoch * 88, 2 ) . 'h-' . round( $breit * .8, 2 ) . 'z' : '';
		$pfad[0] .= $teil( $w, $n );
		$pfad[1] .= $teil( 0, $w );
		++$i;
	}
	return '<svg class="silhouette torjaeger__klein" viewBox="0 0 160 90" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="' . $pfad[0] . '"/><path class="ist-da" d="' . $pfad[1] . '"/></svg>';
}
