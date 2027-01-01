<?php
/**
 * Seite „Die Schiedsrichter“ (/schiedsrichter/) und die Karte jedes Einzelnen (/schiedsrichter/markus-merk/).
 * Die Zahlen stehen in daten/pfeifen.json, gebaut von werkzeuge/pfeifen.php. Sie reichen von 1965/66 bis 2007/08.
 */
defined( 'ABSPATH' ) || exit;

add_filter( 'query_vars', fn( $v ) => array_merge( $v, array( 'pfeife' ) ) );
add_action( 'init', function () {
	add_rewrite_rule( '^schiedsrichter/([a-z0-9-]+)/?$', 'index.php?pagename=schiedsrichter&pfeife=$matches[1]', 'top' );
} );


/** Alles aus der Datei: zufall (echt, mitte, anteil, beispiel) und wer (Kurzname => n Name, s Spiele, mehr). */
function dct_pfeife_daten() {
	static $aus = null;
	return $aus ??= (array) wp_json_file_decode( get_template_directory() . '/daten/pfeifen.json', array( 'associative' => true ) ) + array( 'zufall' => array(), 'wer' => array() );
}

/** Ein Spiel aus der Datei mit Namen statt Nummern. */
function dct_pfeife_spiel( $s ) {
	return array(
		'tag'    => $s[0],
		'zeit'   => gmmktime( 12, 0, 0, intdiv( $s[0], 100 ) % 100, $s[0] % 100, intdiv( $s[0], 10000 ) ),
		'saison' => $s[1],
		'kurz'   => $s[2],
		'gegner' => $s[3],
		'heim'   => 'a' !== $s[4], // Auf neutralem Platz heißt es „gegen“, nicht „bei“.
		'ort'    => $s[4],
		'tore'   => $s[5],
		'gegen'  => $s[6],
		'wett'   => $s[7],
		'elfer'  => array( $s[8], $s[9] ),
		'zaehlt' => (bool) $s[10],
		'dazu'   => $s[10] ? ( isset( $s[11] ) ? $s[11] . ' im Elfmeterschießen' : '' ) : 'nicht gewertet',
		'art'    => $s[10] ? ( $s[5] > $s[6] ? 's' : ( $s[5] === $s[6] ? 'u' : 'n' ) ) : 'x',
	);
}

/**
 * Ein Schiedsrichter: kurz, name, nach, spiele, s, u, n, zahl, mehr (null unter zwölf Spielen), von und bis (Jahre). Null, wenn es ihn hier nicht gibt.
 */
function dct_pfeife( $kurz ) {
	static $da = array();
	if ( array_key_exists( $kurz, $da ) ) {
		return $da[ $kurz ];
	}
	$p = dct_pfeife_daten()['wer'][ $kurz ] ?? null;
	if ( $p ) {
		$spiele = array_map( 'dct_pfeife_spiel', $p['s'] );
		$arten  = array_count_values( array_column( $spiele, 'art' ) ) + array( 's' => 0, 'u' => 0, 'n' => 0 );
		$wort   = explode( ' ', $p['n'] );
		$zaehlt = array_values( array_filter( $spiele, fn( $s ) => $s['zaehlt'] ) ) ?: $spiele;
		// „van der Kroft“ gehört ganz zum Nachnamen, bei spanischen Namen die letzten zwei Wörter.
		$nach   = preg_match( '/ ((?:van |von |Van |Rosa dos |Franco |Guruceta |Camacho |Sánchez |Lamo |López |Milton ).+)$/u', $p['n'], $m ) ? $m[1] : end( $wort );
		$p      = array(
			'kurz'   => $kurz,
			'name'   => $p['n'],
			'nach'   => $nach,
			'spiele' => $spiele,
			's'      => $arten['s'],
			'u'      => $arten['u'],
			'n'      => $arten['n'],
			'zahl'   => $arten['s'] + $arten['u'] + $arten['n'],
			'mehr'   => $p['mehr'] ?? null,
			'von'    => intdiv( $zaehlt[0]['tag'], 10000 ),
			'bis'    => intdiv( end( $zaehlt )['tag'], 10000 ),
		);
	}
	$da[ $kurz ] = $p;
	return $p;
}

/** Alle mit mindestens zwölf Spielen, die meisten zuerst. */
function dct_pfeife_viele() {
	return array_map( 'dct_pfeife', array_keys( array_filter( dct_pfeife_daten()['wer'], fn( $p ) => isset( $p['mehr'] ) ) ) );
}

/** Wer gerade aufgerufen ist, leer auf der Übersicht, null bei einer Adresse, die es nicht gibt. */
function dct_pfeife_gewaehlt() {
	$wert = (string) get_query_var( 'pfeife' );
	return '' === $wert ? array() : dct_pfeife( $wert );
}
function dct_pfeife_kopf() {
	return is_page( 'schiedsrichter' ) && ! is_404() ? dct_pfeife_gewaehlt() : array();
}

/** Adresse der Karte, leer ohne Karte oder solange die Seite nicht online ist. */
function dct_pfeife_url( $kurz ) {
	$seite = dct_seite_url( 'schiedsrichter' );
	if ( ! $seite || ! isset( dct_pfeife_daten()['wer'][ $kurz ] ) ) {
		return '';
	}
	return get_option( 'permalink_structure' ) ? home_url( user_trailingslashit( 'schiedsrichter/' . $kurz ) ) : add_query_arg( 'pfeife', $kurz, $seite );
}

/** Der Name mit Link auf die Karte, wo es eine gibt. */
function dct_pfeife_link( $name ) {
	$url = dct_pfeife_url( dct_duell_kurz( $name ) );
	return $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a>' : esc_html( $name );
}

add_action( 'wp', function () {
	if ( is_page( 'schiedsrichter' ) && null === dct_pfeife_gewaehlt() ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
} );
add_filter( 'redirect_canonical', fn( $ziel ) => is_404() && get_query_var( 'pfeife' ) ? false : $ziel );

/** „8 Siege, 9 Unentschieden, 17 Niederlagen“, was nicht vorkam, fehlt. */
function dct_pfeife_bilanz( $p ) {
	return implode( ', ', array_filter( array( $p['s'] ? dct_menge( $p['s'], 'Sieg', 'Siege' ) : '', $p['u'] ? $p['u'] . ' Unentschieden' : '', $p['n'] ? dct_menge( $p['n'], 'Niederlage', 'Niederlagen' ) : '' ) ) );
}

/** „1990 bis 2007“ oder „1971“. */
function dct_pfeife_jahre( $p ) {
	return $p['von'] === $p['bis'] ? (string) $p['von'] : $p['von'] . ' bis ' . $p['bis'];
}

/**
 * Pfiff er wohl noch, als unsere Liste im Mai 2008 aufhört? Dann steht das dabei, sonst sieht es aus, als hätte Felix Brych 2007 aufgehört.
 * Wack beendete seine Laufbahn 2007, Merk 2008.
 */
function dct_pfeife_offen( $p ) {
	return $p['bis'] > 2004 && ! in_array( $p['kurz'], array( 'markus-merk', 'franz-xaver-wack' ), true );
}

/** „+0,52“ mit richtigem Minus. */
function dct_pfeife_mehr( $n, $stellen = 2 ) {
	return ( $n < 0 ? '−' : '+' ) . number_format( abs( $n ), $stellen, ',', '' );
}

/** Die Karte: jedes Spiel ein Feld mit Ergebnis und Jahr, von Gladbach aus gesehen. */
function dct_pfeife_karte( $p ) {
	$html = '';
	foreach ( $p['spiele'] as $s ) {
		$url   = dct_zettel_adresse( $s['kurz'], $s['saison'] );
		$dazu  = dct_gegen( $s ) . ', ' . wp_date( 'j. F Y', $s['zeit'] ) . ( $s['dazu'] ? ', ' . $s['dazu'] : '' );
		$innen = '<b>' . $s['tore'] . ':' . $s['gegen'] . '</b> <span class="screen-reader-text">' . esc_html( $dazu ) . '</span><small aria-hidden="true">' . intdiv( $s['tag'], 10000 ) . '</small>' . ( 'x' === $s['art'] && count( $p['spiele'] ) < 5 ? '<small aria-hidden="true">nicht gewertet</small>' : '' );
		$html .= '<li class="ist-' . $s['art'] . '" title="' . esc_attr( $dazu ) . '">' . ( $url ? '<a href="' . esc_url( $url ) . '">' . $innen . '</a>' : '<span>' . $innen . '</span>' ) . '</li>';
	}
	return '<ol class="pfeife__karte' . ( count( $p['spiele'] ) < 5 ? ' ist-kurz' : '' ) . '">' . $html . '</ol>';
}

/** Derselbe Lauf klein und ohne Zahlen: ein Streifen aus Kästchen. */
function dct_pfeife_streifen( $p ) {
	$weg = array( 's' => '', 'u' => '', 'n' => '' );
	foreach ( array_values( array_filter( $p['spiele'], fn( $s ) => $s['zaehlt'] ) ) as $i => $s ) {
		$weg[ $s['art'] ] .= 'M' . $i * 10 . ' 0h8v10h-8z';
	}
	$html = '';
	foreach ( array_filter( $weg ) as $art => $d ) {
		$html .= '<path class="ist-' . $art . '" d="' . $d . '"/>';
	}
	$breit = $p['zahl'] * 10 - 2;
	return '<svg class="pfeife__streifen" style="--b:' . $p['zahl'] . '" viewBox="0 0 ' . $breit . ' 10" width="' . $breit . '" height="10" aria-hidden="true" focusable="false">' . $html . '</svg>';
}

/** Eine Zeile der Rangliste. */
function dct_pfeife_zeile( $p ) {
	return '<li><b class="pfeife__zahl">' . $p['zahl'] . '</b><div><h3>' . dct_pfeife_link( $p['name'] ) . '</h3><small>' . esc_html( dct_pfeife_jahre( $p ) ) . '</small></div>'
		. '<p class="pfeife__sun"><span class="screen-reader-text">' . esc_html( dct_pfeife_bilanz( $p ) ) . '</span><span class="ist-s" aria-hidden="true">' . $p['s'] . '</span><span class="ist-u" aria-hidden="true">' . $p['u'] . '</span><span class="ist-n" aria-hidden="true">' . $p['n'] . '</span></p>' . dct_pfeife_streifen( $p ) . '</li>';
}

/**
 * Das Bild zum Zufall: jeder Punkt ein Schiedsrichter, rechts die mit mehr Punkten als sonst. Oben die echten, unten dieselben Spiele nach einer Auslosung.
 */
function dct_pfeife_vergleich() {
	$d     = dct_pfeife_daten();
	$echt  = array_values( array_filter( array_column( $d['wer'], 'mehr' ), 'is_numeric' ) );
	$lose  = $d['zufall']['beispiel'];
	$fach  = fn( $x ) => (int) floor( $x / .1 + .5 );
	$rand  = max( array_map( fn( $x ) => abs( $fach( $x ) ), array_merge( $echt, $lose ) ) );
	$achse = '<p class="pfeife__achse"><span>weniger Punkte</span><b>wie sonst</b><span>mehr Punkte</span></p>';
	$reihe = function ( $werte ) use ( $fach, $rand ) {
		$html = '';
		sort( $werte );
		$zahl = array_count_values( array_map( $fach, $werte ) );
		for ( $i = -$rand; $i <= $rand; $i++ ) {
			$html .= '<li class="' . ( $i > 0 ? 'ist-s' : ( $i < 0 ? 'ist-n' : 'ist-u' ) ) . '">' . str_repeat( '<i></i>', $zahl[ $i ] ?? 0 ) . '</li>';
		}
		return '<ol>' . $html . '</ol>';
	};
	return '<div class="pfeife__bild" style="--n:' . ( 2 * $rand + 1 ) . '" aria-hidden="true"><p class="pfeife__was">So war es wirklich <span>Ein Punkt ist ein Schiedsrichter</span></p>' . $reihe( $echt ) . $achse
		. '<p class="pfeife__was">So sah es nach einer Auslosung aus</p>' . $reihe( $lose ) . $achse . '</div>';
}

/** Die besten oder schlechtesten fünf gegenüber dem, was Gladbach sonst holte. */
function dct_pfeife_rand( $viele, $unten = false ) {
	usort( $viele, fn( $a, $b ) => $unten ? $a['mehr'] <=> $b['mehr'] : $b['mehr'] <=> $a['mehr'] );
	$html = '';
	foreach ( array_slice( $viele, 0, 5 ) as $p ) {
		$html .= '<li><b>' . dct_pfeife_mehr( $p['mehr'] ) . '</b> <span>' . dct_pfeife_link( $p['name'] ) . ' <small>' . esc_html( dct_pfeife_bilanz( $p ) ) . '</small></span></li>';
	}
	return '<ol class="pfeife__fuenf' . ( $unten ? ' ist-unten' : '' ) . '">' . $html . '</ol>';
}

/**
 * Namen, die man kennt: Kurzname => Tag des Spiels, Überschrift, Text, Quellen. Jede Geschichte ist belegt, die Zahlen stammen aus unseren Spielen.
 */
function dct_pfeife_geschichten() {
	return array(
		'jef-dorpmans'           => array( 19711020, 'Die Dose im Gepäck', 'Nach dem Büchsenwurf gegen Inter ließ der Niederländer weiterspielen. Das 7:1 zählte später nicht, die Dose nahm er mit nach Arnheim. Dort stand sie bis 2012 im Museum von Vitesse. Heute liegt sie in der FohlenWelt.', array( 'Wikipedia' => 'https://de.wikipedia.org/wiki/B%C3%BCchsenwurfspiel' ) ),
		'jack-taylor'            => array( 19711201, 'Zweimal früh Elfmeter', 'Als das Spiel gegen Inter in Berlin wiederholt wurde, gab der Engländer früh Elfmeter für Gladbach. Klaus-Dieter Sieloff scheiterte an Ivano Bordon. Im WM-Finale 1974 gab Taylor wieder früh Elfmeter, den ersten in einem Endspiel überhaupt. Der war drin, aber gegen Deutschland.', array( 'UEFA' => 'https://uefa.com/news-media/news/01ff-0f881277e150-2009686269e5-1000--former-referee-jack-taylor-obe-dies-aged-82', 'Goal Italien' => 'https://www.goal.com/it/notizie/borussia-mgladbach-inter-ripetizione-partita-lattina-bordon/1dbvrciiyk15w1wevnw5li9w1a' ) ),
		'gerd-meuser'            => array( 19710403, 'Zwölf Minuten Pfosten', 'Zwei Minuten fehlten noch, da lag das Bremer Tor am Boden. Meuser schlug vor, Ersatzspieler oder Ordner könnten den Pfosten so lange halten. Keiner wollte. Nach zwölf Minuten brach er ab, und aus dem 1:1 wurde ein 0:2. Es war erst sein viertes Bundesligaspiel.', array( 'DFB' => 'https://www.dfb.de/news/detail/vor-49-jahren-pfostenbruch-in-gladbach-214651/' ) ),
		'kurt-tschenscher'       => array( 19730623, 'Die erste Gelbe Karte', 'Im Pokalfinale 1973 wechselte sich Günter Netzer selbst ein und traf. Tschenscher pfiff. Drei Jahre vorher hatte er bei der WM in Mexiko Geschichte geschrieben, mit der ersten Gelben Karte überhaupt.', array( 'Bundesliga' => 'https://www.bundesliga.com/de/faq/fussball-allgemein/ehemalige-bundesliga-schiedsrichter-ikonen-des-fussballs-22656' ) ),
		'karoly-palotai'         => array( 19750507, 'Erst Gold, dann Pfeife', 'Bevor er pfiff, spielte er: 1964 wurde der Ungar Olympiasieger. Elf Jahre später leitete er das Hinspiel im Finale um den UEFA-Cup, ein 0:0 gegen Twente. Danach pfiff er Gladbach noch dreimal.', array( 'UEFA' => 'https://www.uefa.com/news-media/news/0242-0f8e5cb94065-35a5a0001828-1000--hungary-mourns-renowned-referee-karoly-palotai' ) ),
		'leonardus-van-der-kroft' => array( 19760317, 'Schon auf dem Weg zur Mitte', 'Zwei Gladbacher Tore zählten an diesem Abend in Madrid nicht. Beim zweiten, von Hans-Jürgen Wittkamp, lief der Niederländer schon zur Mitte. Dann sah er seinen Linienrichter und nahm das Tor zurück. Gladbach war ausgeschieden.', array( 'Goal' => 'https://www.goal.com/de/meldungen/borussia-moenchengladbach-real-madrid-ftr-historie-champions-league/kogy8pw5xt7e1os71s8nf11r5' ) ),
		'walter-eschweiler'      => array( 19740126, 'Umgerannt in Vigo', 'Bei der WM 1982 prallte er mit einem Peruaner zusammen und rollte rückwärts über den Rasen. Pfeife und Karten waren weg, ein Schneidezahn auch. Er sammelte alles ein und pfiff weiter. Gladbach verlor mit ihm nur zwei von zwölf Spielen und gewann eins mit 7:1.', array( 'DFB' => 'https://www.dfb.de/news/schiedsrichter-legende-walter-eschweiler-wird-90', 'Zahnärztliche Mitteilungen' => 'https://www.zm-online.de/artikel/2026/zm-2026-13-14/nach-dem-spiel-ist-vor-dem-zahnarzt' ) ),
		'hans-joachim-osmers'    => array( 19841113, 'Das Phantomtor', 'Sein bekanntestes Spiel war keins von Gladbach: 1994 zählte in München ein Tor von Thomas Helmer, das keins war. Die Partie gegen Nürnberg wurde wiederholt. Der höchste Gladbacher Sieg mit ihm war ein 5:1 in Köln, zehn Jahre vorher.', array( 'wissen.de' => 'https://www.wissen.de/was-war-das-so-genannte-phantomtor-der-fussball-bundesliga' ) ),
	);
}

/** Die Geschichten als Liste: wer, was passiert ist und bei welchem Spiel. */
function dct_pfeife_geschichten_html() {
	$html = '';
	foreach ( dct_pfeife_geschichten() as $kurz => $g ) {
		$p = dct_pfeife( $kurz );
		$s = $p ? current( array_filter( $p['spiele'], fn( $s ) => $s['tag'] === $g[0] ) ) : null;
		if ( ! $s ) {
			continue;
		}
		$url   = dct_zettel_adresse( $s['kurz'], $s['saison'] );
		$tag   = $s['tore'] . ':' . $s['gegen'] . ' ' . dct_gegen( $s ) . ', ' . wp_date( 'j. F Y', $s['zeit'] );
		$html .= '<li><p class="pfeife__wer">' . dct_pfeife_link( $p['name'] ) . '</p><h3>' . esc_html( $g[1] ) . '</h3><p>' . dct_namen_satz( $g[2] ) . '</p><p class="pfeife__tag">' . ( $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $tag ) . '</a>' : esc_html( $tag ) ) . '</p></li>';
	}
	return $html ? '<ol class="pfeife__leute">' . $html . '</ol>' : '';
}

/** Alle Namen nach dem Alphabet: Buchstabe => Liste aus dct_pfeife(). */
function dct_pfeife_abc() {
	static $aus = null;
	if ( null === $aus ) {
		$aus = array();
		foreach ( array_keys( dct_pfeife_daten()['wer'] ) as $kurz ) {
			$p     = dct_pfeife( $kurz );
			$aus[] = array( dct_duell_kurz( preg_replace( '/^(?:van|von) (?:der |den )?/u', '', $p['nach'] ) . ' ' . $p['name'] ), $p );
		}
		sort( $aus );
		$nach = array();
		foreach ( $aus as list( $wie, $p ) ) {
			$nach[ strtoupper( $wie[0] ) ][] = $p;
		}
		$aus = $nach;
	}
	return $aus;
}

/** Ein Satz zur Karte. */
function dct_pfeife_satz( $p ) {
	$s     = $p['spiele'][0];
	$offen = dct_pfeife_offen( $p );
	$ende  = $offen ? ' Unsere Liste endet im Mai 2008, spätere Spiele stehen hier nicht.' : '';
	if ( 1 === count( $p['spiele'] ) ) {
		return ( $offen ? 'Bis 2008 pfiff er Gladbach' : 'Er pfiff Gladbach' ) . ' ein einziges Mal: ' . ( $s['wett'] ? ( in_array( $s['wett'], array( 'Landesmeister', 'Pokalsieger' ), true ) ? 'im Europapokal der ' : 'im ' ) . $s['wett'] : 'in der Liga' ) . ' ' . dct_gegen( $s ) . ', am ' . wp_date( 'j. F Y', $s['zeit'] ) . '.' . $ende;
	}
	$zwei = 2 === $p['zahl'];
	$wann = $p['von'] === $p['bis'] ? ( $zwei ? 'beide' : 'alle' ) . ' im Jahr ' . $p['von'] : ( $offen ? 'das erste ' . $p['von'] : 'von ' . dct_pfeife_jahre( $p ) );
	$satz = ( $zwei ? 'Zwei' : dct_zahlwort( $p['zahl'], true ) ) . ' Spiele von Gladbach hat er ' . ( $offen ? 'bis 2008 ' : '' ) . 'gepfiffen, ' . $wann . '. ';
	return $satz . ( $p['s'] === $p['zahl'] ? 'Gladbach gewann ' . ( $zwei ? 'beide' : 'alle' ) . '.' : ( $p['s'] ? dct_mal( $p['s'], true ) . ' gewann Gladbach.' : 'Gewonnen hat Gladbach keins davon.' ) )
		. ( count( $p['spiele'] ) > $p['zahl'] ? ' Dazu kommt eins, das nicht gewertet wurde.' : '' ) . $ende;
}

/** Die Eckdaten: array( Was, Wert ). */
function dct_pfeife_fakten( $p ) {
	$zaehlt = array_values( array_filter( $p['spiele'], fn( $s ) => $s['zaehlt'] ) );
	if ( count( $zaehlt ) < 2 ) {
		return array();
	}
	$sieben = fn( $s ) => $s['tore'] . ':' . $s['gegen'] . ' ' . dct_gegen( $s ) . ', ' . wp_date( 'j. F Y', $s['zeit'] );
	$hoch   = $zaehlt;
	usort( $hoch, fn( $a, $b ) => array( $b['tore'] - $b['gegen'], $b['tore'] ) <=> array( $a['tore'] - $a['gegen'], $a['tore'] ) );
	$tief   = end( $hoch );
	$elfer  = array( array_sum( array_column( array_column( $zaehlt, 'elfer' ), 0 ) ), array_sum( array_column( array_column( $zaehlt, 'elfer' ), 1 ) ) );
	$europa = count( array_filter( $zaehlt, fn( $s ) => '' !== $s['wett'] ) );
	return array_values( array_filter( array(
		array( 'Bilanz', dct_pfeife_bilanz( $p ) ),
		array( 'Punkte je Spiel', number_format( ( 3 * $p['s'] + $p['u'] ) / $p['zahl'], 2, ',', '' ) . ( null === $p['mehr'] ? '' : ', das sind ' . number_format( abs( $p['mehr'] ), 2, ',', '' ) . ( $p['mehr'] < 0 ? ' weniger' : ' mehr' ) . ' als sonst' ) ),
		$hoch[0]['tore'] > $hoch[0]['gegen'] ? array( 'Höchster Sieg', $sieben( $hoch[0] ) ) : null,
		$tief['tore'] < $tief['gegen'] ? array( 'Höchste Niederlage', $sieben( $tief ) ) : null,
		array_sum( $elfer ) ? array( 'Verwandelte Elfmeter', $elfer[0] . ' für Gladbach, ' . $elfer[1] . ' dagegen' ) : null,
		$europa ? array( 'Davon in Pokal und Europa', dct_menge( $europa, 'Spiel', 'Spiele' ) ) : null,
	) ) );
}

/** Die Zahlen für Suchmaschinen und die Vorschau in Nachrichten. */
function dct_pfeife_beschreibung( $p ) {
	$s = $p['spiele'][0];
	return 1 === count( $p['spiele'] )
		? $p['name'] . ' war ' . ( dct_pfeife_offen( $p ) ? 'bis 2008 ' : '' ) . 'einmal Schiedsrichter bei Borussia Mönchengladbach: ' . $s['tore'] . ':' . $s['gegen'] . ' ' . dct_gegen( $s ) . ' am ' . str_replace( "\u{a0}", ' ', wp_date( 'j. F Y', $s['zeit'] ) ) . '.'
		: $p['name'] . ' als Schiedsrichter bei Borussia Mönchengladbach: ' . $p['zahl'] . ' Spiele ' . ( dct_pfeife_offen( $p ) ? 'bis 2008' : ( $p['von'] === $p['bis'] ? 'im Jahr ' : 'von ' ) . dct_pfeife_jahre( $p ) ) . ', ' . dct_pfeife_bilanz( $p ) . '. Jedes Ergebnis mit Datum.';
}

/** Nur wer oft da war oder eine Geschichte hat, kommt in die Suchmaschinen. Ein einzelnes Spiel findet man besser auf der Seite des Spiels. */
function dct_pfeife_im_index( $p ) {
	return null !== $p['mehr'] || isset( dct_pfeife_geschichten()[ $p['kurz'] ] );
}
add_filter( 'wp_robots', function ( $r ) {
	$p = dct_pfeife_kopf();
	return $p && ! dct_pfeife_im_index( $p ) ? array( 'noindex' => true, 'follow' => true ) + array_diff_key( $r, array( 'index' => 1, 'nofollow' => 1 ) ) : $r;
}, 20 );
add_filter( 'single_post_title', function ( $titel, $post = null ) {
	$p = $post && 'schiedsrichter' === $post->post_name ? dct_pfeife_kopf() : array();
	return $p ? $p['name'] . ': ' . ( 1 === count( $p['spiele'] ) ? 'Schiedsrichter bei Gladbach' : $p['zahl'] . ' Gladbach-Spiele ' . ( dct_pfeife_offen( $p ) ? 'bis 2008' : 'als Schiedsrichter' ) ) : $titel;
}, 10, 2 );
add_filter( 'get_canonical_url', function ( $url, $post ) {
	$p = 'schiedsrichter' === $post->post_name ? dct_pfeife_kopf() : array();
	return $p ? dct_pfeife_url( $p['kurz'] ) : $url;
}, 10, 2 );
add_filter( 'get_post_metadata', function ( $wert, $id, $feld, $einzeln ) {
	static $offen = false;
	if ( 'dcw_beschreibung' !== $feld || $offen || ! did_action( 'wp' ) || is_admin() || (int) $id !== get_queried_object_id() ) {
		return $wert;
	}
	$offen = true;
	$p     = dct_pfeife_kopf();
	$offen = false;
	if ( ! $p ) {
		return $wert;
	}
	$text = dct_pfeife_beschreibung( $p );
	return $einzeln ? $text : array( $text );
}, 10, 4 );
add_filter( 'dcw_seo_graph', function ( $graph ) {
	$p = dct_pfeife_kopf();
	foreach ( $p ? $graph : array() as $i => $teil ) {
		if ( 'WebPage' === ( $teil['@type'] ?? '' ) ) {
			$graph[ $i ]['about'] = array_values( array_filter( array( array( '@type' => 'Person', '@id' => dct_pfeife_url( $p['kurz'] ) . '#person', 'name' => $p['name'], 'jobTitle' => 'Fußballschiedsrichter' ), $teil['about'] ?? array() ) ) );
		}
	}
	return $graph;
} );
add_action( 'init', function () {
	if ( class_exists( 'WP_Sitemaps_Provider' ) ) {
		require_once __DIR__ . '/klasse-sitemap.php';
		wp_register_sitemap_provider( 'schiedsrichter', new DCT_Sitemap( 'schiedsrichter', fn() => dct_seite_url( 'schiedsrichter' ) ? array_map( 'dct_pfeife_url', array_values( array_filter( array_keys( dct_pfeife_daten()['wer'] ), fn( $k ) => dct_pfeife_im_index( dct_pfeife( $k ) ) ) ) ) : array() ) );
	}
} );

/** Für die Kachel im Archiv: die Karte des Schiedsrichters mit den meisten Spielen, ohne Zahlen. */
function dct_pfeife_silhouette() {
	$html = '';
	foreach ( dct_pfeife( array_key_first( dct_pfeife_daten()['wer'] ) )['spiele'] as $i => $s ) {
		if ( $i < 32 ) {
			$html .= '<rect class="ist-' . $s['art'] . '" x="' . ( $i % 8 * 20 ) . '" y="' . ( intdiv( $i, 8 ) * 22.5 ) . '" width="18" height="20.5"/>';
		}
	}
	return '<svg class="silhouette silhouette--pfeife" viewBox="0 0 158 88" preserveAspectRatio="xMidYMid meet" aria-hidden="true" focusable="false">' . $html . '</svg>';
}

/** Woher die Geschichten kommen, als Liste von Links. */
function dct_pfeife_quellen() {
	$aus = array();
	foreach ( dct_pfeife_geschichten() as $kurz => $g ) {
		foreach ( $g[3] as $name => $url ) {
			$aus[] = '<a href="' . esc_url( $url ) . '" rel="noopener">' . esc_html( $name . ' (' . dct_pfeife( $kurz )['nach'] . ')' ) . '</a>';
		}
	}
	return implode( ', ', $aus ) . '.';
}
