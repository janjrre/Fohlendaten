<?php
/**
 * Seite „Gladbachs Torjäger“: Wer die Tore seit 1965 geschossen hat, Saison für Saison.
 * Gezählt wird aus den Spielzetteln, ein neues Tor ist also nach dem Abpfiff von selbst dabei.
 */
defined( 'ABSPATH' ) || exit;

/** Vornamen. Wo der Spielzettel schon den Rufnamen nennt (Raffael, Dante, Chiquinho, Kahê, Zé António), steht hier nichts. */
const DCT_VORNAMEN = array(
	'Ackermann' => 'Klaus', 'Aidoo' => 'Lawrence', 'Amrath' => 'Klaus', 'Andersson' => 'Patrik', 'Arango' => 'Juan', 'Ašanin' => 'Slađan', 'Auer' => 'Benjamin',
	'Bäcker' => 'Fabian', 'Bakalorz' => 'Dirk', 'Baumjohann' => 'Alexander', 'Belanow' => 'Igor', 'Bénes' => 'László', 'Bensebaini' => 'Ramy', 'Bleidick' => 'Hartwig', 'Bobadilla' => 'Raúl', 'Bödeker' => 'Ralf', 'Bøgelund' => 'Kasper', 'Böhme' => 'Jörg', 'Bolin' => 'Hugo', 'Bonhof' => 'Rainer', 'Borowka' => 'Uli', 'Bradley' => 'Michael', 'Brandts' => 'Andreas', 'Broich' => 'Thomas', 'Brouwers' => 'Roel', 'Bruns' => 'Hans-Günter', 'Budde' => 'Christoph',
	'Carnell' => 'Bradley', 'Castrop' => 'Jens', 'Chiarodia' => 'Fabio', 'Christensen' => 'Andreas', 'Ciğerci' => 'Tolga', 'Colautti' => 'Roberto', 'Coulibaly' => 'Soumaila', 'Criens' => 'Hans-Jörg', 'Čvančara' => 'Tomáš', 'Daems' => 'Filip', 'Dahlin' => 'Martin', 'Dahoud' => 'Mahmoud', 'Danner' => 'Dietmar', 'De Camargo' => 'Igor', 'de Jong' => 'Luuk', 'Degen' => 'David', 'Deisler' => 'Sebastian', 'Delura' => 'Michael', 'Del’Haye' => 'Karl', 'Demo' => 'Igor', 'Dietrich' => 'Peter', 'Diks' => 'Kevin', 'Domínguez' => 'Álvaro', 'Dreßen' => 'Hans-Georg', 'Drmić' => 'Josip',
	'Effenberg' => 'Stefan', 'El Fakiri' => 'Hassan', 'Elfert' => 'Gerhard', 'Elvedi' => 'Nico', 'Embolo' => 'Breel', 'Engelhardt' => 'Yannik', 'Ertl' => 'Stefan', 'Fach' => 'Holger', 'Feldhoff' => 'Markus', 'Felgenhauer' => 'Daniel', 'Forssell' => 'Mikael', 'Fraulo' => 'Oscar', 'Frenken' => 'Friedhelm', 'Friedrich' => 'Marvin', 'Friend' => 'Rob', 'Frommer' => 'Nico', 'Frontzeck' => 'Michael', 'Fukal' => 'Milan', 'Fukuda' => 'Shio',
	'Ginter' => 'Matthias', 'Gohouri' => 'Steve', 'Gores' => 'Rudi', 'Hack' => 'Robin', 'Hagner' => 'Matthias', 'Hahn' => 'André', 'Hanke' => 'Mike', 'Hannes' => 'Wilfried', 'Hashioka' => 'Daiki', 'Hausweiler' => 'Markus', 'Hazard' => 'Thorgan', 'Heidenreich' => 'Herbert', 'Heinz' => 'Marek', 'Herbst' => 'Thomas', 'Herlovsen' => 'Kai Erik', 'Herrlich' => 'Heiko', 'Herrmann' => 'Patrick', 'Heynckes' => 'Jupp', 'Hochstätter' => 'Christian', 'Hofmann' => 'Jonas', 'Honorat' => 'Franck', 'Hrgota' => 'Branimir',
	'Idrissou' => 'Mohamadou', 'Insúa' => 'Federico', 'Itakura' => 'Ko', 'Ivić' => 'Vladimir', 'Jansen' => 'Marcell', 'Jantschke' => 'Tony', 'Jensen' => 'Henning', 'Johnson' => 'Fabian', 'Juskowiak' => 'Andrzej',
	'Kaiser' => 'Werner', 'Kastenmaier' => 'Thomas', 'Kastrati' => 'Bekim', 'Ketelaer' => 'Marcel', 'Kleindienst' => 'Tim', 'Kleine' => 'Thomas', 'Klinkert' => 'Michael', 'Klinkhammer' => 'Hans', 'Kluge' => 'Peer', 'Kolkka' => 'Joonas', 'Koné' => 'Manu', 'Köppel' => 'Horst', 'Korb' => 'Julian', 'Korell' => 'Steffen', 'Korzynietz' => 'Bernd', 'Köstner' => 'Lorenz-Günther', 'Kramer' => 'Christoph', 'Krauss' => 'Bernd', 'Kruse' => 'Max', 'Kulik' => 'Christian', 'Küntzel' => 'Marco',
	'Lainer' => 'Stefan', 'Lang' => 'Michael', 'Laumen' => 'Herbert', 'Lausen' => 'Helmut', 'Lazaro' => 'Valentino', 'le Fevre' => 'Ulrik', 'Levels' => 'Tobias', 'Lidberg' => 'Isac', 'Lienen' => 'Ewald', 'Loontiens' => 'Peter', 'Lupescu' => 'Ioan',
	'Machino' => 'Shuto', 'Marić' => 'Tomislav', 'Marin' => 'Marko', 'Marx' => 'Thorben', 'Matmour' => 'Karim', 'Matthäus' => 'Lothar', 'Max' => 'Martin', 'Meier' => 'Norbert', 'Meyer' => 'Peter', 'Mięciel' => 'Marcin', 'Milder' => 'Egon', 'Mill' => 'Frank', 'Mlapa' => 'Peniel', 'Mohren' => 'Markus', 'Mohya' => 'Wael', 'Mølby' => 'Johnny', 'Moore' => 'Craig', 'Müller' => 'Ludwig', 'Münch' => 'Markus',
	'Ndjeng' => 'Marcel', 'Netz' => 'Luca', 'Netzer' => 'Günter', 'Neuhaus' => 'Florian', 'Neun' => 'Jörg', 'Neustädter' => 'Roman', 'Neuville' => 'Oliver', 'Ngoumou' => 'Nathan', 'Nickel' => 'Harald', 'Nordtveit' => 'Håvard', 'Osthoff' => 'Markus', 'Paauwe' => 'Patrick', 'Paßlack' => 'Stephan', 'Pedersen' => 'Per', 'Siebatcheu' => 'Jordan', 'Pettersson' => 'Jörgen', 'Pflipsen' => 'Karlheinz', 'Pinkall' => 'Kurt', 'Pléa' => 'Alassane', 'Pletsch' => 'Marcelo', 'Pöggeler' => 'Rudolf', 'Polanski' => 'Eugen', 'Polster' => 'Toni',
	'Rafael' => 'Nando', 'Rahn' => 'Uwe', 'Ranos' => 'Grant-Leon', 'Reich' => 'Siegfried', 'Reitz' => 'Rocco', 'Reus' => 'Marco', 'Reyna' => 'Giovanni', 'Ring' => 'Alexander', 'Ringels' => 'Norbert', 'Rosenthal' => 'Shmuel', 'Rösler' => 'Sascha', 'Rupp' => 'Bernd',
	'Salou' => 'Bachirou', 'Sander' => 'Philipp', 'Scally' => 'Joe', 'Schäfer' => 'Winfried', 'Schäffer' => 'Frank', 'Schmider' => 'Bernd', 'Schneider' => 'Martin', 'Schuhmacher' => 'Michael', 'Sieloff' => 'Klaus-Dieter', 'Simonsen' => 'Allan', 'Skoubo' => 'Morten', 'Sonck' => 'Wesley', 'Sopić' => 'Željko', 'Spies' => 'Michael', 'Stadler' => 'Joachim', 'Stassin' => 'Stéphane', 'Stefes' => 'Manfred', 'Steffen' => 'Horst', 'Sternkopf' => 'Michael', 'Stielike' => 'Uli', 'Stindl' => 'Lars', 'Stöger' => 'Kevin', 'Straka' => 'František', 'Stranzl' => 'Martin', 'Strasser' => 'Jeff', 'Surau' => 'Ulrich', 'Svensson' => 'Bo', 'Svěrkoš' => 'Václav',
	'Tabaković' => 'Haris', 'ter Avest' => 'Berthil', 'Thiele' => 'Günter', 'Thuram' => 'Marcus', 'Thychosen' => 'Steen', 'Touma' => 'Sharbel', 'Traoré' => 'Ibrahima', 'Ulich' => 'Ivo', 'Ullrich' => 'Lukas', 'van den Bergh' => 'Johannes', 'van Houdt' => 'Peter', 'van Hout' => 'Joris', 'van Lent' => 'Arie', 'Veh' => 'Armin', 'Vestergaard' => 'Jannik', 'Villa' => 'Marco', 'Villalba' => 'Julio', 'Vogts' => 'Berti',
	'Weigl' => 'Julian', 'Wendt' => 'Oscar', 'Willaarts' => 'Erik', 'Wimmer' => 'Herbert', 'Winkhold' => 'André', 'Winter' => 'Thomas', 'Witeczek' => 'Marcel', 'Wittkamp' => 'Hans-Jürgen', 'Wloka' => 'Hans-Jürgen', 'Wöber' => 'Maximilian', 'Wohlers' => 'Horst', 'Wolf' => 'Hannes', 'Woronin' => 'Andrij', 'Wuttke' => 'Wolfram', 'Wynhoff' => 'Peter', 'Xhaka' => 'Granit', 'Younes' => 'Amin', 'Zakaria' => 'Denis',
);

/** Zwei Spieler, ein Nachname: bis zu welcher Spielzeit es der erste war, wie er hieß und wie der zweite. */
const DCT_NAMENSVETTERN = array( 'Kremers' => array( 1967, 'Erwin', 'Helmut' ), 'Nielsen' => array( 1985, 'Carsten', 'Peter' ), 'Schulz' => array( 2000, 'Frank', 'Nico' ) );

/** Die Torschützenkönige der Bundesliga aus Gladbach, dazu, mit wem sie sich den Titel teilten. */
const DCT_TORKOENIGE = array( 1973 => array( 'Heynckes', 'Gerd Müller' ), 1974 => array( 'Heynckes', '' ), 1986 => array( 'Rahn', '' ), 1994 => array( 'Herrlich', 'Mario Basler' ) );

/**
 * Jedes Gladbacher Tor in einem gewerteten Pflichtspiel seit 1965, das älteste zuerst.
 * Köppels 1:0 gegen Bremen im Spiel mit dem Pfostenbruch ist dabei: Gewertet wurde es mit 0:2, beim DFB blieb das Tor stehen.
 * Ein Tor: wer („Heynckes“, „Nielsen, Peter“, „Eigentor“, leer, wenn der Name fehlt), wo („liga“, „zweite“, „pokal“, „europa“, „relegation“), wett („UEFA-Cup“, leer in der Liga), saison, zeit, gegner, heim, neutral, tore, gegen,
 * elfer, bei (Spielminute, die Nachspielzeit zählt zur letzten), min („90.+3“), zum („2:1“ aus Gladbacher Sicht), dauer, kurz (für dct_tor_url()).
 */
function dct_tor_liste() {
	static $aus = null;
	if ( null === $aus ) {
		$alt = dct_tore_alt();
		$aus = array_merge( ...array_map( fn( $p ) => $alt[ $p['jahr'] ] ?? dct_tore_saison( $p ), dct_profil_zeiten() ) );
		usort( $aus, fn( $a, $b ) => $a['zeit'] <=> $b['zeit'] );
	}
	return $aus;
}

/**
 * Die Tore der Spielzeiten, an denen sich nichts mehr ändert: Jahr => Tore. Eine Woche lang gemerkt und mit jeder Fassung neu gebaut,
 * sonst läse jede Seite über Torjäger und Trainer alle Spielzettel seit 1965. Wo eine Spielzeit noch in den Einstellungen steht, fehlt sie hier.
 */
function dct_tore_alt() {
	$felder = array( 'wer', 'wo', 'wett', 'saison', 'zeit', 'gegner', 'heim', 'neutral', 'tore', 'gegen', 'elfer', 'bei', 'min', 'zum', 'dauer', 'kurz' );
	$fest   = array_values( array_filter( dct_profil_zeiten(), fn( $p ) => ! $p['neu'] && ! dct_zettel_eigene( $p['jahr'] ) ) );
	$marke  = DCT_VERSION . '-' . md5( (string) wp_json_encode( array_column( $fest, 'liga', 'jahr' ) ) );
	$da     = get_transient( 'dct_tore' );
	if ( ! is_string( $da ) || ! str_starts_with( $da, $marke . "\n" ) ) {
		$alle = array_combine( array_column( $fest, 'jahr' ), array_map( fn( $p ) => array_map( fn( $t ) => array_map( fn( $f ) => $t[ $f ], $felder ), dct_tore_saison( $p ) ), $fest ) );
		$da   = $marke . "\n" . wp_json_encode( $alle, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		set_transient( 'dct_tore', $da, WEEK_IN_SECONDS );
	}
	return array_map( fn( $jahr ) => array_map( fn( $t ) => array_combine( $felder, $t ), $jahr ), (array) json_decode( substr( $da, strlen( $marke ) + 1 ), true ) );
}

/** Adresse des Spielzettels zu einem Tor. */
function dct_tor_url( $t ) {
	return dct_zettel_adresse( $t['kurz'], $t['saison'] );
}

/** Dasselbe wie dct_tor_liste() für eine Spielzeit aus dct_profil_zeiten(). */
function dct_tore_saison( $p ) {
	$aus = array();
	foreach ( dct_zettel( $p['jahr'] ) as $z ) {
		if ( 'nicht gewertet' === ( $z['hinweis'] ?? '' ) || dct_ist_sonderspiel( $z ) ) {
			continue;
		}
		$wett = $z['pokal'] ? dct_zettel_wett( $z ) : '';
		$wo   = ! $z['pokal'] ? ( 1 === $p['liga'] ? 'liga' : 'zweite' ) : ( array( 'DFB-Pokal' => 'pokal', 'Relegation' => 'relegation' )[ $wett ] ?? 'europa' );
		$wir  = $z['heim'] ? $z['tore'] : array_reverse( $z['tore'] );
		$kurz = dct_zettel_kurz( $z );
		foreach ( $z['lauf'] ?? dct_zettel_tisch( $z )['lauf'] ?? array() as $t ) {
			if ( $t[2] !== $z['heim'] ) {
				continue;
			}
			$zum   = explode( ':', $t[5] ?? '' );
			$aus[] = array( 'wer' => 'Eigentor' === $t[4] ? 'Eigentor' : dct_torjaeger_wer( '' === $t[3] ? '' : dct_zettel_schuetze( $z, $t ), $p['jahr'] ), 'wo' => $wo, 'wett' => $wett, 'saison' => $p['jahr'], 'zeit' => $z['zeit'], 'gegner' => $z['gegner'], 'heim' => $z['heim'], 'neutral' => ! empty( $z['neutral'] ), 'tore' => $wir[0], 'gegen' => $wir[1], 'elfer' => 'Elfmeter' === $t[4], 'bei' => min( $t[1] ? 45 : $z['dauer'], $t[0] ), 'min' => dct_zettel_minute( $t, $z['dauer'] ), 'zum' => implode( ':', $z['heim'] ? $zum : array_reverse( $zum ) ), 'dauer' => $z['dauer'], 'kurz' => $kurz );
		}
	}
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
	return str_replace( ' De ', ' de ', ltrim( "$vor $nach" ) );
}

/** Wer zwischendurch bei einem anderen Verein war. Bei allen anderen heißt eine Lücke nur, dass sie nicht trafen. */
const DCT_ZURUECK = array( 'Heynckes', 'Rupp', 'Köppel', 'Lienen', 'Effenberg', 'Frontzeck', 'Schäfer', 'Kramer' );

/**
 * Alle Schützen, die meisten Bundesligatore zuerst: wer, name, kurz (Adresse), liga, zweite, pokal, europa, relegation, elfer (Bundesliga),
 * saisons (Spielzeit => Ligatore), erst und letzt (Ligatore), zeiten (Jahre mit Bundesligatoren, je Rückkehr eine neue: array( von, bis )), gegner (array( Name, Tore ) oder null) und platz.
 */
function dct_torjaeger() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus   = array();
	$heute = array();
	foreach ( dct_tor_liste() as $t ) {
		if ( in_array( $t['wer'], array( '', 'Eigentor' ), true ) ) {
			continue;
		}
		$s = &$aus[ $t['wer'] ];
		$s ??= array( 'wer' => $t['wer'], 'name' => dct_torjaeger_name( $t['wer'] ), 'kurz' => dct_duell_kurz( str_replace( ', ', '-', $t['wer'] ) ), 'liga' => 0, 'zweite' => 0, 'pokal' => 0, 'europa' => 0, 'relegation' => 0, 'elfer' => 0, 'saisons' => array(), 'gegen' => array(), 'erst' => null, 'letzt' => null, 'zeiten' => array() );
		++$s[ $t['wo'] ];
		if ( 'liga' === $t['wo'] || 'zweite' === $t['wo'] ) {
			$s['saisons'][ $t['saison'] ] = ( $s['saisons'][ $t['saison'] ] ?? 0 ) + 1;
		}
		if ( 'liga' === $t['wo'] ) {
			$s['elfer'] += (int) $t['elfer'];
			$heute[ $t['gegner'] ] ??= dct_gegner_heute( dct_archiv_verein( $t['gegner'] ) ?: $t['gegner'] );
			$g                = $heute[ $t['gegner'] ];
			$s['gegen'][ $g ] = ( $s['gegen'][ $g ] ?? 0 ) + 1;
			$s['erst']      ??= $t;
			$jahr             = intdiv( dct_tag( $t['zeit'] ), 10000 );
			if ( ! $s['zeiten'] || ( in_array( $s['wer'], DCT_ZURUECK, true ) && $t['saison'] - $s['letzt']['saison'] > 2 ) ) {
				$s['zeiten'][] = array( $jahr, $jahr );
			}
			$s['zeiten'][ count( $s['zeiten'] ) - 1 ][1] = $jahr;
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

/** Der Schütze zu einem Spieler aus dem Kader, wenn er in Gladbach mindestens zehnmal in der Bundesliga traf: Dann zeigt auch sein Profil jedes Tor. */
function dct_spieler_schuetze( $s ) {
	$t = dct_torjaeger()[ dct_torjaeger_wer( dct_schuetze( $s['name'] ), PHP_INT_MAX ) ] ?? null;
	return $t && $t['liga'] > 9 ? $t : null;
}

/** Die Ligatore in einer Zeile der Stationen: für Gladbach aus unseren eigenen Spielberichten, sonst wie in der Quelle. array( Tore, selbst gezählt? ) */
function dct_stationen_tore( $s, $j ) {
	$t = 'Gladbach' === $j[1] && 'Bundesliga' === $j[2] ? dct_torjaeger()[ dct_torjaeger_wer( dct_schuetze( $s['name'] ), PHP_INT_MAX ) ] ?? null : null;
	return $t ? array( $t['saisons'][ (int) $j[0] ] ?? 0, true ) : array( (int) $j[4], false );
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

/** „Platz 1, Bundesligatore von 1965 bis 1967 und von 1970 bis 1978“ */
function dct_torjaeger_unterzeile( $s ) {
	if ( ! $s['liga'] ) {
		return 'Traf für Gladbach, aber nie in der Bundesliga';
	}
	return 'Platz ' . $s['platz'] . ', ' . ( 1 === $s['liga'] ? 'Bundesligator ' : 'Bundesligatore ' ) . dct_aufzaehlung( array_map( fn( $z ) => $z[0] === $z[1] ? "im Jahr $z[0]" : "von $z[0] bis $z[1]", $s['zeiten'] ) );
}

/** „Davon elf vom Punkt. Dazu 23 im DFB-Pokal und 45 im Europapokal. Die meisten gegen Essen: 15.“ */
function dct_torjaeger_satz( $s, $gegner = true ) {
	$dazu = array_filter( array_map( fn( $wo, $wort ) => $s[ $wo ] ? dct_zahlwort( $s[ $wo ] ) . ' ' . $wort : '', array( 'zweite', 'pokal', 'europa', 'relegation' ), array( 'in der 2. Liga', 'im DFB-Pokal', 'im Europapokal', 'in der Relegation' ) ) );
	$ende = array_pop( $dazu );
	return trim( ( $s['elfer'] ? ( $s['elfer'] === $s['liga'] ? 'Alle vom Punkt.' : 'Davon ' . dct_zahlwort( $s['elfer'] ) . ' vom Punkt.' ) : '' ) . ( $ende ? ( $s['liga'] ? ' Dazu ' : ' Es waren ' ) . ( $dazu ? implode( ', ', $dazu ) . ' und ' : '' ) . $ende . '.' : '' ) . ( $gegner && $s['gegner'] ? ' Die meisten gegen ' . dct_gegner_den( $s['gegner'][0] ) . ': ' . $s['gegner'][1] . '.' : '' ) );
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
	$zeit = implode( ', ', array_map( fn( $z ) => $z[0] === $z[1] ? $z[0] : $z[0] . '–' . $z[1], $s['zeiten'] ) );
	return '<li value="' . (int) $s['platz'] . '"><span class="torjaeger__platz" aria-hidden="true">' . dct_lager_gesicht_wer( $s['wer'], true ) . '<b>' . (int) $s['platz'] . '.</b></span><p><span data-wer="' . esc_attr( $s['kurz'] ) . '">' . dct_torseite_link( $s ) . '</span> <small>' . esc_html( $zeit ) . ( isset( $kader[ $s['wer'] ] ) ? ', <a href="' . esc_url( $kader[ $s['wer'] ] ) . '">im Kader</a>' : '' ) . '</small></p>' . dct_torjaeger_streifen( $s, $jahre, $hoch ) . '<strong>' . (int) $s['liga'] . '<span class="screen-reader-text"> Tore</span></strong></li>';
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
	return array(
		'jahre'   => array_keys( dct_torjaeger_saisons() ),
		'koenige' => array_map( fn( $k ) => array( dct_torjaeger()[ $k[0] ]['kurz'] ?? '', $k[1] ), DCT_TORKOENIGE ),
		'leute'   => array_values( array_map( fn( $s ) => array( $s['kurz'], $s['name'], explode( ',', $s['wer'] )[0], $s['liga'], dct_torjaeger_unterzeile( $s ), dct_torjaeger_satz( $s ), $s['saisons'] ? $s['saisons'] : new stdClass(), wp_make_link_relative( dct_torseite_url( $s['wer'] ) ), $s['liga'] > 9 ? $s['liga'] + $s['zweite'] + $s['pokal'] + $s['europa'] + $s['relegation'] : 0, preg_match( '/src="([^"]+)"/', dct_lager_gesicht_wer( $s['wer'] ), $m ) ? wp_make_link_relative( html_entity_decode( $m[1] ) ) : '' ), dct_torjaeger() ) ),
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
