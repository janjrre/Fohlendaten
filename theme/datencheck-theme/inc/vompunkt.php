<?php
/**
 * Seite „Vom Punkt“: jeder verwandelte Elfmeter seit 1965 als Ball in einem Tor, die verschossenen darüber, dazu die Schützen.
 * Die verwandelten kommen aus der Torliste (inc/torjaeger.php), die verschossenen und die Elfmeter der Gegner aus daten/vompunkt.json (werkzeuge/vompunkt.php).
 */
defined( 'ABSPATH' ) || exit;

/** Was in der Datei steht, oder leere Listen: gegner (Spielzeit => verwandelte der Gegner in der Liga) und fehl. */
function dct_vompunkt_daten() {
	static $aus = null;
	if ( null === $aus ) {
		$datei = get_template_directory() . '/daten/vompunkt.json';
		$aus   = ( is_readable( $datei ) ? (array) wp_json_file_decode( $datei, array( 'associative' => true ) ) : array() ) + array( 'gegner' => array(), 'fehl' => array() );
	}
	return $aus;
}

/**
 * Alle Elfmeter für Gladbach, der älteste zuerst: wer, drin, doch (verschossen, aber in derselben Minute getroffen), zeit, saison, bei, min,
 * zum (Spielstand danach aus Gladbacher Sicht, leer bei einem verschossenen), tore, gegen, heim, neutral, gegner, wett, wo („liga“, „pokal“ …), kurz.
 */
function dct_vompunkt_liste() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus = array_map( fn( $t ) => array( 'drin' => true, 'doch' => false ) + $t, array_values( array_filter( dct_tor_liste(), fn( $t ) => $t['elfer'] && $t['wer'] ) ) );
	foreach ( dct_vompunkt_daten()['fehl'] as list( $jahr, $zeit, $wer, $min, $uns, $doch, $gegner, $heim, $tore, $gegen, $kurz ) ) {
		if ( $uns ) {
			$aus[] = array( 'drin' => false, 'doch' => (bool) $doch, 'wer' => dct_torjaeger_wer( $wer, $jahr ), 'zeit' => $zeit, 'saison' => $jahr, 'bei' => $min, 'min' => $min . '.', 'zum' => '', 'tore' => $tore, 'gegen' => $gegen, 'heim' => (bool) $heim, 'neutral' => false, 'gegner' => $gegner, 'wett' => '', 'wo' => 'liga', 'kurz' => $kurz );
		}
	}
	usort( $aus, fn( $a, $b ) => array( $a['zeit'], $a['bei'], $a['drin'] ) <=> array( $b['zeit'], $b['bei'], $b['drin'] ) );
	return $aus;
}

/** Alle Schützen, die meisten verwandelten zuerst: wer, name, kurz, n (verwandelt), v (verschossen), folge (1 drin, 0 nicht), von und bis (Jahr), alt und neu (vor und seit Sommer 1999). */
function dct_vompunkt_schuetzen() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus = array();
	foreach ( dct_vompunkt_liste() as $e ) {
		$jahr = intdiv( dct_tag( $e['zeit'] ), 10000 );
		$s    = $aus[ $e['wer'] ] ?? array( 'wer' => $e['wer'], 'name' => dct_torjaeger_name( $e['wer'] ), 'kurz' => dct_duell_kurz( str_replace( ', ', '-', $e['wer'] ) ), 'n' => 0, 'v' => 0, 'folge' => array(), 'von' => $jahr, 'alt' => false, 'neu' => false );
		++$s[ $e['drin'] ? 'n' : 'v' ];
		$s['folge'][]       = (int) $e['drin'];
		$s['bis']           = $jahr;
		$s[ $e['saison'] < 1999 ? 'alt' : 'neu' ] = true;
		$aus[ $e['wer'] ] = $s;
	}
	uasort( $aus, fn( $a, $b ) => array( $b['n'], $a['v'], $a['name'] ) <=> array( $a['n'], $b['v'], $b['name'] ) );
	return $aus;
}

/** Adresse der Seite mit den Bällen dieses Schützen, leer solange sie nicht veröffentlicht ist. */
function dct_vompunkt_url( $wer ) {
	$seite = dct_seite_url( 'elfmeter' );
	$s     = dct_vompunkt_schuetzen()[ $wer ] ?? null;
	return $seite && $s ? $seite . '#' . $s['kurz'] : '';
}

/** „gegen Dortmund“, „bei Inter Mailand“, auf neutralem Platz immer „gegen“. */
function dct_vompunkt_wo( $e ) {
	return $e['neutral'] ? 'gegen ' . dct_gegner_den( $e['gegner'] ) : dct_gegen( $e );
}

/**
 * Wo jeder Ball liegt. Das Tor hat das echte Verhältnis von 3 zu 1 (7,32 Meter breit, 2,44 Meter hoch), ein Ball braucht 10 Einheiten.
 * Die verwandelten füllen das Tor von links nach rechts, jede Spalte von unten. Die verschossenen schweben über der Spalte, die gerade dran war.
 * Rückgabe: array( Reihen, Plätze in der Folge von dct_vompunkt_liste() als array( x, y ), höchster Stapel über der Latte ).
 */
function dct_vompunkt_plaetze() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$liste  = dct_vompunkt_liste();
	$reihen = max( 1, (int) ceil( sqrt( count( array_filter( $liste, fn( $e ) => $e['drin'] ) ) / 3 ) ) );
	$oben   = array();
	$n      = 0;
	$aus    = array( $reihen, array(), 0 );
	foreach ( $liste as $e ) {
		$spalte = intdiv( $n, $reihen );
		if ( $e['drin'] ) {
			$aus[1][] = array( 10 * $spalte + 5, 10 * ( $reihen - $n % $reihen ) - 5 );
			++$n;
		} else {
			$oben[ $spalte ] = ( $oben[ $spalte ] ?? 0 ) + 1;
			$aus[1][]        = array( 10 * $spalte + 5, -2 - 10 * $oben[ $spalte ] );
			$aus[2]          = max( $aus[2], $oben[ $spalte ] );
		}
	}
	return $aus;
}

/** Ein Ball als Teil eines SVG-Pfads: drin ein Punkt für runde Linienenden, verschossen ein Ring. */
function dct_vompunkt_ball( $drin, $x, $y, $r = 3.4 ) {
	return $drin ? "M{$x} {$y}h0" : 'M' . ( $x - $r ) . " {$y}a{$r} {$r} 0 1 0 " . 2 * $r . " 0a{$r} {$r} 0 1 0 -" . 2 * $r . ' 0';
}

/** Die Pfade für verwandelte und verschossene, auf Wunsch nur die eines Schützen. */
function dct_vompunkt_pfade( $wer = '' ) {
	$aus = array( '', '' );
	foreach ( dct_vompunkt_liste() as $i => $e ) {
		if ( '' === $wer || $wer === $e['wer'] ) {
			$aus[ $e['drin'] ? 0 : 1 ] .= dct_vompunkt_ball( $e['drin'], ...dct_vompunkt_plaetze()[1][ $i ] );
		}
	}
	return $aus;
}

/** Das Tor. $wer leuchtet, $da ist der Ball, zu dem der Text gehört. */
function dct_vompunkt_tor( $wer, $da ) {
	list( $reihen, $plaetze, $hoch ) = dct_vompunkt_plaetze();
	$b    = 30 * $reihen;
	$h    = 10 * $reihen;
	$oben = 10 * $hoch + 10;
	$netz = '';
	for ( $x = 10; $x < $b; $x += 10 ) {
		$netz .= "M{$x} 0v{$h}";
	}
	for ( $y = 10; $y < $h; $y += 10 ) {
		$netz .= "M0 {$y}h{$b}";
	}
	list( $drin, $fehl )   = dct_vompunkt_pfade();
	list( $wdrin, $wfehl ) = dct_vompunkt_pfade( $wer );
	return '<svg class="vompunkt__tor" viewBox="-5 -' . $oben . ' ' . ( $b + 10 ) . ' ' . ( $h + $oben + 2 ) . '" aria-hidden="true" focusable="false" data-reihen="' . $reihen . '"><path class="vompunkt__netz" d="' . $netz . '"/><path class="vompunkt__drin" d="' . $drin . '"/><path class="vompunkt__fehl" d="' . $fehl . '"/><path class="vompunkt__drin ist-wahl" d="' . $wdrin . '"/><path class="vompunkt__fehl ist-wahl" d="' . $wfehl . '"/>'
		. '<circle class="vompunkt__da' . ( $da && ! dct_vompunkt_liste()[ $da ]['drin'] ? ' ist-fehl' : '' ) . '" cx="' . $plaetze[ $da ][0] . '" cy="' . $plaetze[ $da ][1] . '" r="4.4"/><path class="vompunkt__pfosten" d="M-2.5 ' . $h . 'V-2.5H' . ( $b + 2.5 ) . 'V' . $h . '"/></svg>';
}

/** Die Jahrzehnte unter dem Tor: Jahr => Spalte, in der es beginnt, als Anteil der Breite. */
function dct_vompunkt_achse() {
	list( $reihen ) = dct_vompunkt_plaetze();
	$aus            = array();
	$n              = 0;
	foreach ( dct_vompunkt_liste() as $e ) {
		$jahr = intdiv( dct_tag( $e['zeit'] ), 100000 ) * 10;
		if ( $e['drin'] && ! isset( $aus[ $jahr ] ) ) {
			$aus[ $jahr ] = intdiv( $n, $reihen ) / ( 3 * $reihen );
		}
		$n += (int) $e['drin'];
	}
	unset( $aus[1960] );
	return $aus;
}

/** Was unter dem Tor zu einem Ball steht: array( Minute, Überschrift, Spiel, Adresse, Tag und Wettbewerb ). */
function dct_vompunkt_text( $e ) {
	return array(
		$e['min'],
		$e['drin'] ? 'Das ' . $e['zum'] : ( $e['doch'] ? 'Verschossen, dann doch getroffen' : 'Verschossen' ),
		$e['tore'] . ':' . $e['gegen'] . ' ' . dct_vompunkt_wo( $e ),
		dct_tor_url( $e ),
		wp_date( 'j. F Y', $e['zeit'] ) . ( $e['wett'] ? ', ' . dct_pokal_name( $e['wett'] ) : ( 'zweite' === $e['wo'] ? ', 2. Liga' : '' ) ),
	);
}

/** Der Ball, mit dem die Seite beginnt: der späteste des besten Schützen, der ein Spiel entschied, sonst sein erster. */
function dct_vompunkt_start() {
	$wer  = array_key_first( dct_vompunkt_schuetzen() );
	$erst = null;
	foreach ( dct_vompunkt_liste() as $i => $e ) {
		if ( $wer === $e['wer'] ) {
			$erst ??= $i;
			if ( dct_vompunkt_entscheidend( $e ) ) {
				return $i;
			}
		}
	}
	return (int) $erst;
}

/** Ab der 88. Minute verwandelt, und ohne dieses Tor hätte Gladbach verloren oder nur unentschieden gespielt. Gerechnet wird mit dem Endstand, denn danach kann noch etwas fallen. */
function dct_vompunkt_entscheidend( $e ) {
	if ( ! $e['drin'] || $e['bei'] < 88 ) {
		return false;
	}
	return ( $e['tore'] <=> $e['gegen'] ) !== ( $e['tore'] - 1 <=> $e['gegen'] );
}

/** Die Bälle eines Schützen der Reihe nach. */
function dct_vompunkt_reihe( $folge ) {
	return '<i class="vompunkt__reihe" aria-hidden="true">' . implode( '', array_map( fn( $d ) => $d ? '<i></i>' : '<i class="ist-fehl"></i>', $folge ) ) . '</i>';
}

/** Was über die Fehlschüsse bekannt ist: bis Sommer 1999 alle aus der Bundesliga, danach nur, was wir einzeln gefunden haben. */
function dct_vompunkt_fehl( $s ) {
	$einzeln = in_array( $s['name'], array( 'Raffael', 'Martin Stranzl' ), true );
	return ( $s['v'] ? ', ' . $s['v'] . ' verschossen' : '' ) . ( $s['neu'] ? ( $einzeln ? ', mindestens einer verschossen' : ', Fehlschüsse ' . ( $s['alt'] ? 'ab 1999 ' : '' ) . 'nicht bekannt' ) : '' );
}

/** Eine Zeile der Rangliste. */
function dct_vompunkt_zeile( $s ) {
	return '<li data-wer="' . esc_attr( $s['kurz'] ) . '"><b>' . (int) $s['n'] . '</b><div><h3>' . dct_torseite_link( $s ) . ' <small>' . esc_html( ( $s['von'] === $s['bis'] ? $s['von'] : $s['von'] . "\u{a0}bis\u{a0}" . $s['bis'] ) . dct_vompunkt_fehl( $s ) ) . '</small></h3>' . dct_vompunkt_reihe( $s['folge'] ) . '</div></li>';
}

/** Elfmeter in der Liga je Spielzeit: Jahr => array( für Gladbach, gegen Gladbach ). */
function dct_vompunkt_saisons() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$aus = array();
	foreach ( dct_profil_zeiten() as $p ) {
		$gegen = dct_vompunkt_daten()['gegner'][ $p['jahr'] ] ?? null;
		if ( null === $gegen ) {
			$gegen = 0;
			foreach ( dct_zettel( $p['jahr'] ) as $z ) {
				$gegen += $z['pokal'] ? 0 : count( array_filter( (array) ( $z['lauf'] ?? array() ), fn( $t ) => 'Elfmeter' === $t[4] && (bool) $t[2] !== (bool) $z['heim'] ) );
			}
		}
		$aus[ $p['jahr'] ] = array( 0, $gegen );
	}
	foreach ( dct_vompunkt_liste() as $e ) {
		if ( $e['drin'] && isset( $aus[ $e['saison'] ] ) && in_array( $e['wo'], array( 'liga', 'zweite' ), true ) ) {
			++$aus[ $e['saison'] ][0];
		}
	}
	ksort( $aus );
	return $aus;
}

/** Die längste Zeit ohne verwandelten Elfmeter: array( der davor, der danach ). */
function dct_vompunkt_pause() {
	$aus = array();
	$vor = null;
	foreach ( array_filter( dct_vompunkt_liste(), fn( $e ) => $e['drin'] ) as $e ) {
		if ( $vor && ( ! $aus || $e['zeit'] - $vor['zeit'] > $aus[1]['zeit'] - $aus[0]['zeit'] ) ) {
			$aus = array( $vor, $e );
		}
		$vor = $e;
	}
	return $aus;
}

/** Ein Satz zu den spätesten Elfmetern, soweit es einen gibt: Tag => Satz. */
function dct_vompunkt_dazu() {
	return array(
		19791107 => 'Ohne Anlauf: Nickel schob seine Elfmeter aus dem Stand ins Eck.',
		20191207 => 'Manuel Neuer war mit den Fingern fast dran.',
		20201215 => 'Es war das 2:3. Fünf Minuten danach traf Stindl noch einmal, diesmal aus dem Spiel.',
		20230819 => 'Gladbach lag 3:4 hinten, da holte Yvandro Borges Sanches ihn heraus.',
		20260228 => 'Herausgeholt hatte ihn Hugo Bolin.',
	);
}

/** Geschichten vom Punkt, jede steht ausführlich auf der Seite des Spielers: Kürzel => array( Überschrift, Text ). */
function dct_vompunkt_erzaehlt() {
	return array(
		'klaus-dieter-sieloff' => array( 'Zweite Chance', 'Im Oktober 1973 verschoss er gegen Kaiserslautern kurz vor Schluss und traf in derselben Minute doch noch zum 2:2.' ),
		'allan-simonsen'      => array( 'Statt Hannes', 'Im Finale des UEFA-Cups 1979 sollte eigentlich Wilfried Hannes schießen. Der hatte elf Tage vorher verschossen. Simonsen trat an, und das 1:0 gegen Roter Stern Belgrad reichte zum Titel.' ),
		'ioan-lupescu'        => array( 'Sechs von sieben', 'Sieben Bundesligatore schoss er für Gladbach, sechs davon vom Punkt. Das letzte war im Mai 1998 das 1:1 gegen Rostock, eine Woche vor der Rettung.' ),
		'thorben-marx'        => array( 'Der Vertreter', 'Als sich Filip Daems verletzte, übernahm er: in Fürth, beim FC Bayern und gegen Lazio Rom, sechs Minuten vor Schluss.' ),
		'andreas-christensen' => array( 'Nein, danke', 'Im Februar 2016 hatte er gegen Bremen schon zweimal getroffen, als es Elfmeter gab. Die Fans riefen nach ihm. Er wollte nicht und überließ den Ball Raffael. Für den war es der erste verwandelte Elfmeter in Gladbach.' ),
		'ramy-bensebaini'     => array( 'Alle sieben', 'Sieben Elfmeter schoss er in der Bundesliga für Gladbach, alle sieben gingen hinein. Gegen die Bayern hatte er vergessen, dass er an der Reihe war. Der Ersatztorwart Tobias Sippel musste ihn daran erinnern.' ),
	);
}

/** Fürs Archiv: das Tor mit allen Bällen, hell die des besten Schützen. */
function dct_vompunkt_silhouette() {
	$s = dct_vompunkt_schuetzen();
	if ( ! $s ) {
		return '';
	}
	$h = 10 * dct_vompunkt_plaetze()[0];
	return '<svg class="silhouette vompunkt__klein" viewBox="-6 -6 ' . ( 3 * $h + 12 ) . ' ' . ( $h + 6 ) . '" aria-hidden="true" focusable="false"><path class="ist-rest" d="' . dct_vompunkt_pfade()[0] . '"/><path class="ist-wahl" d="' . dct_vompunkt_pfade( array_key_first( $s ) )[0] . '"/><path class="ist-tor" d="M-2.5 ' . $h . 'V-2.5H' . ( 3 * $h + 2.5 ) . 'V' . $h . '"/></svg>';
}
