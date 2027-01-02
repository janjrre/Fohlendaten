<?php
/**
 * Jeder Gladbacher mit einer eigenen Seite: Laufbahn, Saison für Saison, Tore, Weggefährten und seine Geschichte.
 *
 * Adressen: /gladbacher/, /gladbacher/rainer-bonhof/ und /gladbacher/zufall/. Wer gerade im Kader steht, hat seine Seite unter /spieler/, dorthin
 * wird weitergeleitet. Die Eckdaten stehen in daten/gladbacher.json (gebaut von werkzeuge/gladbacher.py, Quelle Wikidata), Tore und
 * Spielzeiten kommen aus dem Archiv. Die Geschichten stehen im Feld fd_gladbacher der Seite „gladbacher“: die Nummer einer JSON-Datei in der
 * Mediathek oder der Inhalt selbst, je Kürzel satz, text (Absätze) und quellen (Name, Adresse).
 */
defined( 'ABSPATH' ) || exit;

add_filter( 'query_vars', fn( $v ) => array_merge( $v, array( 'gladbacher' ) ) );
add_action( 'init', function () {
	add_rewrite_rule( '^gladbacher/([a-z0-9-]+)/?$', 'index.php?pagename=gladbacher&gladbacher=$matches[1]', 'top' );
	register_post_meta( 'page', 'fd_gladbacher', array(
		'type'              => 'string',
		'single'            => true,
		'default'           => '',
		'show_in_rest'      => true,
		'sanitize_callback' => fn( $wert ) => trim( wp_check_invalid_utf8( (string) $wert ) ),
		'auth_callback'     => fn( $erlaubt, $schluessel, $post_id ) => current_user_can( 'edit_post', $post_id ),
	) );
} );

/** Was die Datei weglässt, wenn es leer ist. */
const DCT_GLADBACHER_LEER = array( 'n' => '', 'w' => '', 'wd' => '', 'g' => '', 'o' => '', 'x' => '', 'l' => array(), 'h' => 0, 'p' => '', 'pg' => '', 'z' => array(), 'j' => array(), 'a' => array(), 's' => null, 'bu' => null, 'zw' => null, 'vo' => null, 'v' => array(), 'e' => array(), 't' => array(), 'titel' => '', 'f' => array(), 'gg' => array(), 'wer' => '' );

/** Alle, nach dem Jahr ihrer Ankunft: „rainer-bonhof“ => Eckdaten, dazu id, sp (Ligaspiele oder null) und to (Ligatore). */
function dct_gladbacher() {
	static $aus = null;
	if ( null === $aus ) {
		$aus = array();
		$mit = wp_json_file_decode( get_template_directory() . '/daten/turniere.json', array( 'associative' => true ) )['mit'] ?? array();
		foreach ( wp_json_file_decode( get_template_directory() . '/daten/gladbacher.json', array( 'associative' => true ) )['leute'] ?? array() as $id => $e ) {
			$e       = array_merge( DCT_GLADBACHER_LEER, $e, array( 'id' => $id ) );
			$teile   = array_filter( $e['s'] ? array( $e['s'] ) : array( $e['bu'], $e['zw'], $e['vo'] ) );
			$e['sp'] = $teile ? array_sum( array_column( $teile, 0 ) ) : null;
			$e['to'] = $teile ? array_sum( array_column( $teile, 1 ) ) : null;
			// „a“: ganze Spielzeiten, in denen er ausgeliehen war. Da gehörte er Gladbach, stand aber nicht im Kader.
			$e['alle'] = $e['j'];
			// Alle Turniere, bei denen er im Kader stand, auch aus der Zeit bei anderen Vereinen.
			$e['t'] = $mit ? array_map( fn( $k ) => strtoupper( substr( $k, 0, 2 ) ) . ' ' . ( 'em2020' === $k ? '2021' : substr( $k, 2 ) ), $mit[ $id ] ?? array() ) : $e['t'];
			$e['j']    = array_values( array_diff( $e['j'], array_keys( $e['a'] ) ) );
			$aus[ $id ] = $e;
		}
	}
	return $aus;
}

/** Bis wann die Spiele und Tore gezählt sind: „1. Januar 2027“. */
function dct_gladbacher_stand() {
	$d = wp_json_file_decode( get_template_directory() . '/daten/gladbacher.json', array( 'associative' => true ) );
	return wp_date( 'j. F Y', strtotime( ( $d['stand'] ?? '2027-01-01' ) . ' 12:00' ) );
}

/** Die Geschichten: Kürzel => array( satz, text, quellen ). */
function dct_gladbacher_texte() {
	static $aus = null;
	if ( null !== $aus ) {
		return $aus;
	}
	$seite = dct_seite( 'gladbacher' );
	$roh   = $seite ? trim( (string) get_post_meta( $seite->ID, 'fd_gladbacher', true ) ) : '';
	if ( ctype_digit( $roh ) ) {
		$pfad = get_attached_file( (int) $roh );
		$roh  = $pfad && is_readable( $pfad ) ? (string) file_get_contents( $pfad ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Datei aus der eigenen Mediathek
	}
	$d   = json_decode( (string) strstr( $roh, '{' ), true );
	$aus = is_array( $d ) ? $d : array();
	return $aus;
}

/** Eine große Seite: lang erzählt, mit Zwischenüberschriften. Dann stehen Steckbrief und Jahre alle neben dem Text. */
function dct_gladbacher_gross( $id ) {
	return mb_strlen( implode( '', (array) ( dct_gladbacher_texte()[ $id ]['text'] ?? array() ) ) ) > 1900;
}

/**
 * Ein Satz aus der Geschichte steht noch einmal groß: array( vor welcher Zeile, fertiges Zitat ), ohne Zitat array( -1, '' ).
 * In den Daten steht array( in welchem Absatz er vorkommt, der Satz, wer ihn sagt, wenn nicht er selbst ).
 *
 * Er bleibt immer in seinem eigenen Abschnitt, sonst bezieht man ihn auf die falsche Geschichte. Am liebsten steht er dort zwischen zwei Absätzen,
 * gut 300 Zeichen von seiner Stelle weg, sonst am Anfang oder Ende des Abschnitts, je nachdem, was weiter weg ist. Vorgelesen wird er nur an
 * seiner Stelle im Text. $foto ist die Zeile, vor der ein Foto steht, $name sein Name: Wer spricht, steht immer darunter.
 *
 * Kurze Texte haben keine Zwischenüberschriften und erzählen trotzdem mehrere Geschichten. Dort steht er direkt vor seinem Absatz,
 * liegen dann keine 150 Zeichen dazwischen, eine Lücke höher, notfalls ganz am Anfang.
 */
function dct_gladbacher_zitat( $t, $foto = -1, $name = '' ) {
	list( , $zitat, $von ) = array_values( (array) ( $t['zitat'] ?? array() ) ) + array( 0, '', '' );

	$von = $von ? $von : $name;

	$text  = array_values( (array) ( $t['text'] ?? array() ) );
	$kopf  = array_keys( array_filter( $text, fn( $a ) => str_starts_with( $a, '### ' ) ) );
	$wo    = '' === $zitat ? array() : array_keys( array_filter( $text, fn( $a ) => str_contains( $a, $zitat ) && ! str_starts_with( $a, '### ' ) ) );
	$wo    = $wo[0] ?? -1;
	if ( $wo < 0 ) {
		return array( -1, '' );
	}
	$ab   = max( array_merge( array( -1 ), array_filter( $kopf, fn( $k ) => $k < $wo ) ) ) + 1;
	$bis  = min( array_merge( array( count( $text ) ), array_filter( $kopf, fn( $k ) => $k > $wo ) ) );
	$da   = (int) mb_strpos( $text[ $wo ], $zitat );
	$weit = array();
	for ( $i = $ab; $i <= $bis; $i++ ) {
		$weit[ $i ] = $i <= $wo ? $da + mb_strlen( implode( '', array_slice( $text, $i, $wo - $i ) ) ) : mb_strlen( implode( '', array_slice( $text, $wo, $i - $wo ) ) ) - $da - mb_strlen( $zitat );
	}
	// Ein erster Abschnitt aus nur einem Absatz: Dann beginnt die Geschichte mit dem Satz.
	$nah    = $kopf && ( $ab || 1 !== $bis ) ? array() : array_filter( $weit, fn( $w, $i ) => $i <= $wo && $w >= 150, ARRAY_FILTER_USE_BOTH );
	$mitten = array_filter( $weit, fn( $w, $i ) => $w >= 300 && $i > $ab && $i < $bis, ARRAY_FILTER_USE_BOTH );
	$ohne   = array_diff_key( $weit, array( $foto => 0 ) );
	// Ist die Überschrift selbst ein Zitat, stehen sonst zwei übereinander.
	if ( $ab && $bis > $ab + 1 && str_starts_with( $text[ $ab - 1 ], '### „' ) ) {
		unset( $ohne[ $ab ], $weit[ $ab ] );
	}
	$wahl   = $mitten ? $mitten : ( $ohne && max( $ohne ) >= 200 ? $ohne : $weit );
	$ort    = $nah ? (int) array_key_last( $nah ) : (int) array_search( max( $wahl ), $wahl, true );
	// Zwischen Überschrift und Text reißt der Satz beides auseinander. Besser weiter unten, anderthalb Zeilen Abstand reichen. Sonst steht er darüber und trennt die Abschnitte.
	$unten = $ab && $ort === $ab ? array_filter( $ohne, fn( $w, $i ) => $i > $ab && $w >= 80, ARRAY_FILTER_USE_BOTH ) : array();
	if ( $unten ) {
		$ort = (int) array_search( max( $unten ), $unten, true );
	} elseif ( $ab && $ort === $ab && $ab - 1 !== $foto && ! str_starts_with( $text[ $ab - 1 ], '### „' ) ) {
		--$ort;
	}
	return array( $ort, '<p class="mann__zitat" aria-hidden="true">„' . esc_html( $zitat ) . '“' . ( $von ? ' <small>' . esc_html( $von ) . '</small>' : '' ) . '</p>' );
}

/**
 * Seine Geschichte mit Überschrift und Quellen, leer ohne. Auch für die Profile unter /spieler/.
 * Ein Absatz, der mit „### “ beginnt, ist eine Zwischenüberschrift. $oben ist das Foto, das schon über dem Text steht:
 * In einer langen Geschichte kommt vor die mittlere Zwischenüberschrift ein zweites.
 */
function dct_gladbacher_geschichte( $id, $oben = 0 ) {
	$t = dct_gladbacher_texte()[ $id ] ?? array();
	if ( empty( $t['text'] ) ) {
		return '';
	}
	$html  = '<h2 class="ueberschrift" id="m-geschichte">' . esc_html( empty( $t['titel'] ) ? 'Seine Geschichte' : $t['titel'] ) . '</h2>';
	$teile = array_keys( array_filter( (array) $t['text'], fn( $a ) => str_starts_with( $a, '### ' ) ) );
	$mitte = $oben && count( $teile ) > 1 ? $teile[ intdiv( count( $teile ), 2 ) ] : -1;
	$foto  = $mitte > 0 ? dct_gladbacher_zweites( $id, $oben ) : '';
	list( $davor, $zitat ) = dct_gladbacher_zitat( $t, $foto ? $mitte : -1, dct_gladbacher()[ $id ]['n'] ?? '' );
	// Spiele aus seiner Zeit führen zum Spielzettel. Was er danach erlebte, hat mit Gladbachs Spiel am selben Tag nichts zu tun.
	// Wer hier sonst noch eine Seite hat, ist beim ersten Mal verlinkt.
	$e     = dct_gladbacher()[ $id ] ?? array( 'n' => '', 'j' => array() );
	$war   = array( $e['n'] => true );
	$bank  = dct_namen_trainer( $e );
	foreach ( array_merge( (array) $t['text'], array( '' ) ) as $i => $a ) {
		$html .= ( $i === $davor ? $zitat : '' ) . ( $i === $mitte && $foto ? $foto : '' )
			. ( in_array( $i, $teile, true ) ? '<h3>' . esc_html( trim( substr( $a, 4 ) ) ) . '</h3>' : ( '' === $a ? '' : '<p>' . dct_namen_absatz( dct_mit_spielen( $a, $e['j'] ), $war, $bank ) . '</p>' ) );
	}
	$html .= empty( $t['hinweis'] ) ? '' : dct_gladbacher_hinweis( $t['hinweis'] );
	if ( ! empty( $t['quellen'] ) ) {
		$html .= '<p class="klein">' . ( count( $t['quellen'] ) > 1 ? 'Quellen: ' : 'Quelle: ' ) . implode( ', ', array_map( fn( $q ) => $q[1] ? '<a href="' . esc_url( $q[1] ) . '" rel="noopener">' . esc_html( $q[0] ) . '</a>' : esc_html( $q[0] ), $t['quellen'] ) ) . '</p>';
	}
	return $html;
}

/** Ein zweites Foto von ihm als fertiges Bild mit Unterschrift, leer ohne. $oben steht schon über dem Text, dieselbe Aufnahme kommt nicht noch einmal. */
function dct_gladbacher_zweites( $id, $oben, $klasse = '' ) {
	$name = trim( strrchr( ' ' . ( dct_gladbacher()[ $id ]['n'] ?? '' ), ' ' ) );
	$tag  = $oben ? dct_album_tag( dct_foto_titel( $oben ) ) : 0;
	$wahl = $oben && '' !== $name ? array_filter( dct_lager_von( $id ), function ( $k ) use ( $oben, $name, $tag ) {
		$f = dct_lager()[ $k ];
		return $k !== $oben && str_contains( $f['t'], $name ) && ( ! $tag || 0 === $tag % 100 || dct_album_tag( $f['t'] ) !== $tag );
	} ) : array();
	$k    = current( $wahl );
	return $k ? '<figure class="mann__dazu' . esc_attr( ( $klasse ? ' ' . $klasse : '' ) . dct_foto_klassen( $k ) . ( dct_lager()[ $k ]['b'] < 600 ? ' ist-klein' : '' ) ) . '">' . dct_foto_html( $k, 'halb-breit' ) . '<figcaption>' . dct_unterschrift( $k ) . '</figcaption></figure>' : '';
}

/** Alle großen Seiten, zu denen es ein Hochformat von ihm allein gibt: Kürzel => Foto. */
function dct_gladbacher_grosse() {
	static $da = null;
	if ( null !== $da ) {
		return $da;
	}
	$da = array();
	foreach ( array_keys( dct_gladbacher() ) as $id ) {
		foreach ( dct_gladbacher_gross( $id ) && dct_gladbacher_url( $id ) ? dct_lager_von( $id ) : array() as $k ) {
			$f = dct_lager()[ $k ];
			if ( 1 === count( $f['wer'] ) && $f['b'] >= 480 && $f['h'] >= $f['b'] ) {
				$da[ $id ] = $k;
				break;
			}
		}
	}
	return $da;
}

/** Die schönsten Fotos für die großen Plätze, erst die von früher, dann die neueren: Kürzel => Foto | Ausschnitt. */
const DCT_GLADBACHER_VORN = array(
	array(
		'lothar-matthaeus' => 'dillenburg-matthaeus-1981 | 50% 5%',
		'wolfgang-kleff'   => 'wolfgang-kleff-1975 | 22% 50%',
		'jupp-heynckes'    => 'jupp-heynckes-1975 | 50% 12%',
		'frank-mill'       => 'dillenburg-mill-zweikampf | 42% 50%',
		'volker-danner'    => 'danner1967 | 42% 50%',
		'berti-vogts'      => 'enschede1975-pokal | 50% 55%',
	),
	array(
		'juan-arango'     => 'juan-arango-2010 | 50% 5%',
		'alassane-plea'   => 'alassane-plea-2022 | 50% 10%',
		'max-kruse'       => 'max-kruse-2015 | 50% 20%',
		'ramy-bensebaini' => 'ramy-bensebaini-2022 | 50% 5%',
		'granit-xhaka'    => 'granit-xhaka-training | 50% 5%',
		'marco-reus'      => 'marco-reus-2009 | 50% 5%',
		'ibrahima-traore' => 'ibrahima-traore-2015 | 50% 5%',
		'roel-brouwers'   => 'roel-brouwers-2015 | 50% 10%',
		'jonas-hofmann'   => 'jonas-hofmann-2022 | 50% 5%',
		'jordan-beyer'    => 'jordan-beyer-2022 | 50% 10%',
		'thorben-marx'    => 'thorben-marx-2009 | 50% 5%',
	),
);

/** Der Ausschnitt zu einem dieser Fotos, leer bei allen anderen. */
function dct_gladbacher_blick( $foto ) {
	foreach ( DCT_GLADBACHER_VORN as $liste ) {
		foreach ( $liste as $zeile ) {
			if ( str_starts_with( $zeile, $foto . ' |' ) ) {
				return trim( substr( strrchr( $zeile, '|' ), 1 ) );
			}
		}
	}
	return '';
}

/** Zwei oder vier große Seiten für heute, abwechselnd einer von früher und ein neuerer. Morgen sind es andere. */
function dct_gladbacher_heute( $anzahl = 4 ) {
	$z    = (int) wp_date( 'z' ) + ( $anzahl > 2 ? 2 : 0 );
	$wahl = array();
	// Auf der Startseite stehen auch die Kull-Geschichten. Was dort schon zu sehen ist, kommt hier nicht noch einmal.
	$schon = $anzahl > 2 ? '' : implode( ' ', array_map( fn( $p ) => dct_foto( $p ) ? dct_nachweis( dct_foto( $p )[0] ) : '', dct_kull_geschichten() ) );
	$neu   = fn( $q ) => '' === $schon || ! str_contains( $schon, (string) preg_replace( '/(_\(cropped\))?\.\w+$/', '', basename( $q ) ) );
	foreach ( DCT_GLADBACHER_VORN as $liste ) {
		$liste = array_filter( array_map( fn( $f ) => strtok( $f, ' ' ), $liste ), fn( $k, $id ) => isset( dct_lager()[ $k ] ) && $neu( dct_lager()[ $k ]['q'] ) && dct_gladbacher_gross( $id ) && dct_gladbacher_url( $id ), ARRAY_FILTER_USE_BOTH );
		$n     = count( $liste );
		for ( $i = 0; $i < $anzahl / 2 && $n >= $anzahl; $i++ ) {
			$wahl[ $i ][] = array_slice( $liste, ( $z + $i ) % $n, 1, true );
		}
	}
	$wahl = array_merge( array(), ...array_merge( array(), ...$wahl ) );
	if ( count( $wahl ) === $anzahl ) {
		return $wahl;
	}
	$da  = dct_gladbacher_grosse();
	$wir = array_filter( $da, fn( $k ) => dct_lager()[ $k ]['wir'] );
	$da  = count( $wir ) > $anzahl ? $wir : $da;
	$tag = wp_date( 'Ymd' );
	uksort( $da, fn( $a, $b ) => crc32( $tag . $a ) <=> crc32( $tag . $b ) );
	return array_slice( $da, 0, $anzahl, true );
}

/** Die vier, deren Zeit hier am nächsten an seiner liegt. */
function dct_gladbacher_weiter( $e, $anzahl = 4 ) {
	$heuer = intdiv( dct_tag(), 10000 );
	$mitte = fn( $x ) => $x['z'] ? ( $x['z'][0][0] + ( end( $x['z'] )[1] ?? $heuer ) ) / 2 : 1955;
	$da    = array_diff_key( dct_gladbacher_grosse(), array( $e['id'] => 1 ) );
	$fern  = fn( $id ) => abs( $mitte( dct_gladbacher()[ $id ] ) - $mitte( $e ) );
	uksort( $da, fn( $a, $b ) => array( $fern( $a ), $a ) <=> array( $fern( $b ), $b ) );
	return array_slice( $da, 0, $anzahl, true );
}

/** Waren alle in seinen Jahren hier, mit höchstens drei Jahren Abstand? */
function dct_gladbacher_seine_zeit( $e, $wahl ) {
	$jahre = fn( $x ) => $x['z'] ? array( $x['z'][0][0], end( $x['z'] )[1] ?? (int) wp_date( 'Y' ) ) : array( 0, 0 );
	$er    = $jahre( $e );
	foreach ( array_keys( $wahl ) as $id ) {
		$der = $jahre( dct_gladbacher()[ $id ] );
		if ( $der[0] - $er[1] > 3 || $er[0] - $der[1] > 3 ) {
			return false;
		}
	}
	return true;
}

/** Foto, Name und der Satz über ihn, als Reihe. */
function dct_gladbacher_karten( $wahl ) {
	$html = '';
	foreach ( $wahl as $id => $k ) {
		$html .= '<li><a href="' . esc_url( dct_gladbacher_url( $id ) ) . '">' . dct_foto_html( $k, '(min-width:960px) 18rem, 50vw', dct_gladbacher_blick( $k ) ) . '<b>' . esc_html( dct_gladbacher()[ $id ]['n'] ) . '</b> <span>' . esc_html( dct_gladbacher_texte()[ $id ]['satz'] ?? '' ) . '</span></a></li>';
	}
	return '<ul class="erzaehlt">' . $html . '</ul>';
}

/** Ist die Geschichte deutlich länger als Steckbrief, Jahre und Mitspieler daneben? Dann passt das zweite Foto am Rechner darunter. Gemessen: Der Text ist je Zeichen 0,64 Pixel hoch, die Listen 1.220 und je Spielzeit 62, das Foto gut 500. */
function dct_gladbacher_rand( $e ) {
	return .64 * mb_strlen( implode( '', (array) ( dct_gladbacher_texte()[ $e['id'] ]['text'] ?? array() ) ) ) > 1700 + 62 * count( $e['j'] );
}

/** Ein ruhiger Kasten unter der Geschichte, zum Beispiel mit Hilfsangeboten. Telefonnummern lassen sich antippen, Adressen auch. */
function dct_gladbacher_hinweis( $text ) {
	$text = esc_html( $text );
	$text = preg_replace_callback( '/(?<![\d\/])(?:0\d{2,5} ?\d{5,9}|116 ?\d{3})(?!\d)/', fn( $n ) => '<a href="tel:' . str_replace( ' ', '', $n[0] ) . '">' . str_replace( ' ', "\u{a0}", $n[0] ) . '</a>', $text );
	$text = preg_replace( '/(?<![\w@.\/-])((?:[a-z0-9-]+\.)+(?:de|org|com))(?![\w-])/', '<a href="https://$1/" rel="noopener">$1</a>', $text );
	return '<aside class="mann__hinweis" aria-label="Hinweis"><p>' . $text . '</p></aside>';
}

/** Schlüssel aus dct_torjaeger() => Kürzel. */
function dct_gladbacher_schuetzen() {
	static $aus = null;
	$aus      ??= array_flip( array_filter( array_column( dct_gladbacher(), 'wer', 'id' ) ) );
	return $aus;
}

/** Adresse eines Gladbachers, leer ohne Seite. Wer im Kader steht, hat sie unter /spieler/. */
function dct_gladbacher_url( $id ) {
	$seite = isset( dct_gladbacher()[ $id ] ) ? dct_seite_url( 'gladbacher' ) : '';
	$kader = $seite ? dct_spieler_url( dct_gladbacher_kader()[ $id ] ?? $id ) : '';
	if ( '' === $seite || $kader ) {
		return $kader;
	}
	return get_option( 'permalink_structure' ) ? home_url( user_trailingslashit( 'gladbacher/' . $id ) ) : add_query_arg( 'gladbacher', $id, $seite );
}

/** Wer im Kader anders geschrieben wird als bei uns im Archiv: gleicher Geburtstag und gleicher Vorname. */
function dct_gladbacher_kader() {
	static $aus = null;
	if ( null === $aus ) {
		$aus = array();
		$tag = array();
		foreach ( dct_gladbacher() as $id => $e ) {
			$tag[ $e['g'] ][] = $id;
		}
		foreach ( dct_spieler_alle() as $id => $s ) {
			foreach ( $s['geboren'] && ! isset( dct_gladbacher()[ $id ] ) ? $tag[ $s['geboren'] ] ?? array() : array() as $wer ) {
				$aus[ $wer ] = $id;
			}
		}
	}
	return $aus;
}

/** Wer gerade aufgerufen ist, leer auf der Übersicht, null bei einer Adresse, die es nicht gibt. */
function dct_gladbacher_gewaehlt() {
	$wert = (string) get_query_var( 'gladbacher' );
	return '' === $wert ? array() : ( dct_gladbacher()[ $wert ] ?? null );
}

add_action( 'template_redirect', function () {
	$alt = is_page( 'torjaeger' ) ? (string) get_query_var( 'torjaeger' ) : '';
	$neu = is_page( 'gladbacher' ) ? (string) get_query_var( 'gladbacher' ) : '';
	if ( 'zufall' === $neu ) {
		$wahl = array_keys( array_filter( dct_gladbacher(), fn( $e ) => $e['sp'] > 20 || $e['wer'] ) );
		nocache_headers();
		wp_safe_redirect( dct_gladbacher_url( $wahl[ wp_rand( 0, count( $wahl ) - 1 ) ] ), 302, 'Fohlendaten' );
		exit;
	}
	// Wer den Kader verlässt, verliert sein Profil. Die alte Adresse führt dann zu seiner Seite im Archiv.
	$weg = is_404() ? (string) get_query_var( 'profi' ) : '';
	if ( isset( dct_gladbacher()[ $weg ] ) ) {
		wp_safe_redirect( dct_gladbacher_url( $weg ), 301, 'Fohlendaten' );
		exit;
	}
	$url = $alt || $neu ? dct_gladbacher_url( $alt . $neu ) : '';
	if ( $url && ( $alt || ! preg_match( '~/gladbacher/|[?&]gladbacher=~', $url ) ) ) {
		wp_safe_redirect( $url, 301, 'Fohlendaten' );
		exit;
	}
	if ( ( $alt || $neu ) && ! $url ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
}, 5 );
add_filter( 'redirect_canonical', fn( $ziel ) => is_404() && get_query_var( 'gladbacher' ) ? false : $ziel );

/* ---------- Name und Zeit ---------- */

/** Nachnamen aus zwei Wörtern, denen man es nicht ansieht. */
const DCT_GLADBACHER_ZWEI = array( 'Ben Slimane', 'Oude Kamphuis', 'Borges Sanches', 'Pereira Cardoso' );

/** Der Nachname: „Heynckes“, „ter Stegen“, „De Jong“, bei „Raffael“ der ganze Name. */
function dct_gladbacher_nach( $e ) {
	foreach ( DCT_GLADBACHER_ZWEI as $zwei ) {
		if ( str_ends_with( $e['n'], ' ' . $zwei ) ) {
			return $zwei;
		}
	}
	$wer = explode( ',', $e['wer'] ?? '' )[0];
	// Das Archiv der Tore schreibt manche anders: „Bögelund“ für Bøgelund, „Zé Antonio“ für Zé António.
	if ( '' !== $wer && str_ends_with( mb_strtolower( $e['n'] ), mb_strtolower( $wer ) ) ) {
		return $wer;
	}
	if ( '' !== $wer && remove_accents( $wer ) === remove_accents( $e['n'] ) ) {
		return $e['n'];
	}
	return preg_match( '/\s((?:(?:van|von|vom|de|den|der|ter|ten|la|le|el|al|du|dos|da|di)\s)*\S+)$/iu', $e['n'], $m ) ? $m[1] : $e['n'];
}

/** „1963 bis 1967 und 1970 bis 1978“, ein einzelnes Jahr als „2016“, offen als „seit 2017“. Ist das Ende nicht geprüft, steht dort nur „ab 2017“. */
function dct_gladbacher_zeit( $e ) {
	// Martin Dahlin war 1996 nur ein paar Monate weg. „1991 bis 1996 und 1996 bis 1997“ sähe nach einem Versehen aus.
	if ( 2 === count( $e['z'] ) && $e['z'][0][1] && $e['z'][1][1] && $e['z'][0][1] === $e['z'][1][0] ) {
		return $e['z'][0][0] . ' bis ' . $e['z'][1][1] . ' mit kurzer Pause';
	}
	return dct_aufzaehlung( array_map( fn( $z ) => $z[1] ? ( $z[0] === $z[1] ? (string) $z[0] : $z[0] . ' bis ' . $z[1] ) : ( isset( dct_gladbacher_texte()[ $e['id'] ] ) ? 'seit ' : 'ab ' ) . $z[0], $e['z'] ) );
}

/** Der Teil des Feldes als Wort für den Mann. */
const DCT_GLADBACHER_KURZ = array( 'Tor' => 'Torwart', 'Abwehr' => 'Abwehrspieler', 'Mittelfeld' => 'Mittelfeldspieler', 'Sturm' => 'Stürmer' );

/** Was er war, so genau wie bekannt: „Linksverteidiger“, „Defensiver Mittelfeldspieler“. Mitten im Satz klein, wo es sich so gehört. */
function dct_gladbacher_position( $e, $im_satz = false ) {
	$wort = trim( explode( ',', $e['pg'] )[0] );
	$wort = array(
		'Mittelfeld und Abwehr'                      => 'Mittelfeldspieler und Verteidiger',
		'Mittelfeld und Angriff'                     => 'Mittelfeldspieler und Stürmer',
		'Offensives Mittelfeld und Sturm'            => 'Offensiver Mittelfeldspieler und Stürmer',
		'Angriff und offensives Mittelfeld'          => 'Stürmer und offensiver Mittelfeldspieler',
		'Innenverteidiger und defensives Mittelfeld' => 'Innenverteidiger',
		'Linksaußen und linkes Mittelfeld'           => 'Linksaußen',
		'Außenbahn'                                  => 'Außenbahnspieler',
		'Rechte Außenbahn'                           => 'Rechter Außenbahnspieler',
		'Linke Außenbahn'                            => 'Linker Außenbahnspieler',
		'Rechte Seite'                               => 'Rechter Außenbahnspieler',
	)[ $wort ] ?? preg_replace( '/^(\S+)es Mittelfeld$/u', '$1er Mittelfeldspieler', $wort );
	$wort = $im_satz && preg_match( '/^\S+(?:er|e) \p{Lu}/u', $wort ) ? mb_strtolower( mb_substr( $wort, 0, 1 ) ) . mb_substr( $wort, 1 ) : $wort;
	return $wort ? $wort : ( DCT_GLADBACHER_KURZ[ $e['p'] ] ?? '' );
}

/** Wie viele mehr Ligaspiele haben: der Platz unter allen Gladbachern. */
function dct_gladbacher_rang( $e ) {
	return $e['sp'] ? 1 + count( array_filter( dct_gladbacher(), fn( $x ) => $x['sp'] > $e['sp'] ) ) : 0;
}

/** „9. Mai 1945“ oder nur „1945“. */
function dct_gladbacher_tag( $wert ) {
	return 10 === strlen( $wert ) ? wp_date( 'j. F Y', (int) strtotime( $wert . ' 12:00 UTC' ) ) : $wert;
}

/** Ganze Jahre zwischen zwei Tagen, null ohne genauen Geburtstag. */
function dct_gladbacher_alter( $geboren, $am ) {
	return 10 === strlen( $geboren ) && 10 === strlen( $am ) ? (int) date_diff( date_create( $geboren ), date_create( $am ) )->y : null;
}

/**
 * Alle mit genauem Geburtstag: Monat und Tag wie „0914“ => Einträge, die mit den meisten Ligaspielen zuerst.
 */
function dct_gladbacher_geburtstage() {
	static $aus = null;
	if ( null === $aus ) {
		$aus = array();
		foreach ( dct_gladbacher() as $e ) {
			if ( 10 === strlen( $e['g'] ) ) {
				$aus[ substr( $e['g'], 5, 2 ) . substr( $e['g'], 8, 2 ) ][] = $e;
			}
		}
		array_walk( $aus, fn( &$l ) => usort( $l, fn( $x, $y ) => $y['sp'] <=> $x['sp'] ) );
	}
	return $aus;
}

/** „Am 14. September geboren“ mit Porträts und Jahrgang für das Kalenderblatt. Das Geburtsjahr stimmt auch bei denen, die nicht mehr leben. */
function dct_gladbacher_geboren( $zeit ) {
	$wer = dct_seite_url( 'gladbacher' ) ? dct_gladbacher_geburtstage()[ gmdate( 'md', $zeit ) ] ?? array() : array();
	return $wer ? '<p class="blatt__geboren"><b>' . esc_html( 'Am ' . wp_date( 'j. F', $zeit, new DateTimeZone( 'UTC' ) ) . ' geboren' ) . '</b></p><ul class="blatt__leute">' . implode( '', array_map( fn( $e ) => '<li>' . dct_lager_gesicht_immer( $e ) . '<span>' . dct_gladbacher_link( $e ) . ' <small>' . (int) $e['g'] . '</small></span></li>', $wer ) ) . '</ul>' : '';
}

/** Für die Seite „Geburtstag“: Monat und Tag => Listen aus Name, Adresse, Geburtstag als Zahl, Jahre in Gladbach, Stelle auf dem Gesichterbogen (-1 ohne Porträt), Anfangsbuchstabe. */
function dct_gladbacher_geburtsliste() {
	if ( ! dct_seite_url( 'gladbacher' ) ) {
		return array();
	}
	$start = home_url( '/' );
	$bogen = dct_gesichter_bogen()['wer'] ?? array();
	return array_map( fn( $l ) => array_map( fn( $e ) => array( $e['n'], str_replace( $start, '/', dct_gladbacher_url( $e['id'] ) ), (int) str_replace( '-', '', $e['g'] ), dct_gladbacher_zeit( $e ), $bogen[ $e['id'] ] ?? -1, mb_strtoupper( mb_substr( dct_gladbacher_nach( $e ), 0, 1 ) ) ), $l ), dct_gladbacher_geburtstage() );
}

/* ---------- Saison für Saison ---------- */

/** War er bei diesem Spiel (ein Eintrag aus dct_trainer_spiele()) schon und noch in Gladbach? Bekannt sind nur die Kalenderjahre. */
function dct_gladbacher_war_da( $e, $spiel ) {
	$jahr = intdiv( dct_tag( $spiel['datum'] ), 10000 );
	foreach ( $e['z'] as $z ) {
		if ( $jahr >= $z[0] && ( ! $z[1] || $jahr <= $z[1] ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Seine Spielzeiten, zusammengefasst nach dem Trainer am ersten Spieltag: array( Trainer, Spielzeiten ), je Spielzeit jahr, platz, liga, was (Titel,
 * Aufstieg, Abstieg), art (gut, schlecht oder leer), tore und dann (wer im Lauf der Saison übernahm). Vor 1965 kommt alles aus inc/vorzeit.php, mit „klasse“
 * statt „liga“ und ohne Tore. Vor 1949 gibt es keine Seiten, diese Jahre fehlen.
 */
function dct_gladbacher_jahre( $e, $tore = array() ) {
	$profil = array_column( dct_profil_zeiten(), null, 'jahr' );
	$alle   = array();
	$mit    = array();
	foreach ( dct_trainer_spiele() as $s ) {
		$alle[ $s['saison'] ][ $s['trainer'] ] = dct_trainer_liste()[ $s['trainer'] ][0];
		if ( dct_gladbacher_war_da( $e, $s ) ) {
			$mit[ $s['saison'] ][ $s['trainer'] ] = dct_trainer_liste()[ $s['trainer'] ][0];
		}
	}
	$trainer = $mit + $alle; // Wer im Winter kam, hatte den Trainer aus dem Herbst nicht mehr. Wer im Winter ging, den aus dem Frühjahr nicht.
	$aus = array();
	foreach ( $e['j'] as $jahr ) {
		$z   = $profil[ $jahr ] ?? null;
		$alt = $z ? null : dct_vorzeit_spielzeit( $jahr );
		if ( $alt ) {
			$z                = $alt + array( 'liga' => 0, 'laeuft' => false );
			$trainer[ $jahr ] = dct_vorzeit_trainer( $jahr );
		}
		if ( ! $z || $z['neu'] ) {
			continue;
		}
		$was = $z['titel'];
		$art = $was ? 'gut' : '';
		if ( $alt ? $alt['auf'] || $alt['ab'] : isset( $profil[ $jahr + 1 ] ) && $profil[ $jahr + 1 ]['liga'] !== $z['liga'] ) {
			$ab    = $alt ? $alt['ab'] : 1 === $z['liga'];
			$was[] = $ab ? 'Abstieg' : 'Aufstieg';
			$art   = $ab ? 'schlecht' : 'gut';
		}
		$wer = array_values( array_unique( $trainer[ $jahr ] ?? array() ) );
		$erster = array_shift( $wer ) ?? '';
		if ( ! $aus || end( $aus )[0] !== $erster ) {
			$aus[] = array( $erster, array() );
		}
		$aus[ count( $aus ) - 1 ][1][] = array( 'jahr' => $jahr, 'platz' => $z['platz'], 'liga' => $z['liga'], 'klasse' => $alt ? str_replace( ' West', '', $alt['klasse'] ) : ( 1 === $z['liga'] ? '' : '2. Liga' ), 'laeuft' => $z['laeuft'], 'was' => $was, 'art' => $art, 'tore' => $tore[ $jahr ] ?? 0, 'dann' => $wer );
	}
	return $aus;
}

/* ---------- Weggefährten ---------- */

/** Mit wem er am längsten im selben Kader stand: array( Eckdaten, gemeinsame Spielzeiten ), bei Gleichstand der mit mehr Spielen. */
function dct_gladbacher_mit( $e, $anzahl = 8 ) {
	$aus = array();
	foreach ( $e['j'] ? dct_gladbacher() : array() as $id => $x ) {
		$n = $id === $e['id'] ? 0 : count( array_intersect( $e['j'], $x['j'] ) );
		if ( $n && $x['sp'] ) {
			$aus[] = array( $x, $n );
		}
	}
	usort( $aus, fn( $a, $b ) => array( $b[1], $b[0]['sp'] ) <=> array( $a[1], $a[0]['sp'] ) );
	return array_slice( $aus, 0, $anzahl );
}

/** Wer in derselben Saison dazukam. */
function dct_gladbacher_neue( $e ) {
	$jahr = $e['j'][0] ?? 0;
	return $jahr > 1964 ? array_filter( dct_gladbacher(), fn( $x ) => $x['id'] !== $e['id'] && ( $x['j'][0] ?? 0 ) === $jahr && ( $x['sp'] || $x['wer'] ) ) : array();
}

/** Der Name mit Link. */
function dct_gladbacher_link( $e, $name = '', $vorn = '' ) {
	$url = dct_gladbacher_url( $e['id'] );
	return $url ? '<a href="' . esc_url( $url ) . '">' . $vorn . esc_html( $name ? $name : $e['n'] ) . '</a>' : $vorn . esc_html( $name ? $name : $e['n'] );
}

/** Wer dieses Tor gegen Gladbach schoss, wenn er vorher oder später selbst hier spielte: Eintrag oder null. $stand steht wie auf dem Spielzettel. */
function dct_gladbacher_gegen_uns( $tag, $minute, $stand ) {
	static $da = null;
	if ( null === $da ) {
		$da = array();
		foreach ( dct_gladbacher() as $id => $e ) {
			foreach ( dct_ausger_von( $e ) as $g ) {
				$da[ "$g[0]|$g[2]|$g[3]" ] = $id;
			}
		}
	}
	return dct_gladbacher()[ $da[ "$tag|$minute|$stand" ] ?? '' ] ?? null;
}

/* ---------- Laufbahn ---------- */

/** Alle Stationen mit Jahr, Gladbach dazwischen: verein, von, bis, sp, t, leihe, wir. */
function dct_gladbacher_laufbahn( $e ) {
	$aus = array_map( fn( $v ) => array( 'verein' => dct_verein_damals( $v[0], $v[1] ), 'von' => $v[1], 'bis' => $v[2], 'sp' => $v[3], 't' => $v[4], 'leihe' => (bool) $v[5], 'wir' => false ), $e['v'] );
	foreach ( $e['z'] as $i => $z ) {
		// Die Zahlen gelten für alle Gladbacher Jahre zusammen und stehen deshalb nur bei einer einzigen Zeit in der Zeile.
		$aus[] = array( 'verein' => 'Gladbach', 'von' => $z[0], 'bis' => $z[1], 'sp' => count( $e['z'] ) > 1 ? null : $e['sp'], 't' => count( $e['z'] ) > 1 ? null : $e['to'], 'leihe' => isset( $e['lv'] ) && $e['lv'][1] === $z[0], 'wir' => true );
	}
	usort( $aus, fn( $a, $b ) => array( $a['von'], $a['bis'] ?? 9999 ) <=> array( $b['von'], $b['bis'] ?? 9999 ) );
	return $aus;
}

/* ---------- Was auffällt ---------- */

/** Platzverweise und verschossene Elfmeter aus den Spielzetteln: array( Saison, Tag, Minute ). Die Quellen nennen nicht jeden. */
function dct_gladbacher_zettel( $e, $was ) {
	$aus  = array();
	$nach = dct_gladbacher_nach( $e );
	foreach ( $e['j'] as $jahr ) {
		foreach ( dct_archiv_blatt( $jahr ) as $tag => $z ) {
			foreach ( $z[ $was ] ?? array() as $x ) {
				if ( $x[1] && $x[2] === $nach ) {
					$aus[] = array( $jahr, (string) $tag, $x[0] );
				}
			}
		}
	}
	// Zwei mit demselben Nachnamen in einer Mannschaft: Dann bleibt offen, wer es war.
	$gleich = array_filter( dct_gladbacher(), fn( $x ) => $x['id'] !== $e['id'] && dct_gladbacher_nach( $x ) === $nach && array_intersect( $x['j'], $e['j'] ) );
	return $gleich ? array() : $aus;
}

/** Eine Spielzeit aus daten/spiele, einmal gelesen. */
function dct_archiv_blatt( $jahr ) {
	static $aus = array();
	$pfad           = get_template_directory() . "/daten/spiele/$jahr.json";
	$aus[ $jahr ] ??= is_readable( $pfad ) ? (array) wp_json_file_decode( $pfad, array( 'associative' => true ) ) : array();
	return $aus[ $jahr ];
}

/** Die Fakten unter „Was auffällt“: array( Überschrift, Text ). */
function dct_gladbacher_fakten( $e, $s ) {
	$rang  = dct_gladbacher_rang( $e );
	$rot   = dct_gladbacher_zettel( $e, 'r' );
	$vorbei = dct_gladbacher_zettel( $e, 'e' );
	$zahl  = array_filter( array( $e['bu'] ? $e['bu'][0] . ' in der Bundesliga' : '', $e['zw'] ? $e['zw'][0] . ' in der 2. Liga' : '', $e['vo'] ? $e['vo'][0] . ' vor 1965' : '' ) );
	$tor   = dct_gladbacher_lage()['tor'][ $e['id'] ] ?? 0;
	$erst  = $tor ? dct_gladbacher_alter( $e['g'], wp_date( 'Y-m-d', $tor ) ) : null;
	$halbe = dct_ecken_halbe( $e );
	$kader = $halbe ? count( array_filter( dct_gladbacher(), fn( $x ) => $x['id'] !== $e['id'] && array_intersect( dct_ecken_halbe( $x ), $halbe ) ) ) : 0;
	return array_values( array_filter( array(
		$rang ? array( 'Ligaspiele', $e['sp'] . ( $rang < 101 ? ', Platz ' . $rang . ' unter allen Gladbachern' : '' ) . ( count( $zahl ) > 1 ? '. Davon ' . dct_aufzaehlung( $zahl ) : '' ) ) : null,
		$s && $s['liga'] ? array( 'Bundesligatore', $s['liga'] . ', Platz ' . $s['platz'] . ' unter Gladbachs Torschützen' ) : null,
		null !== $erst ? array( 'Alter beim ersten Tor', $erst . ' Jahre' ) : null,
		$rot ? array( count( $rot ) > 1 ? 'Platzverweise' : 'Platzverweis', dct_aufzaehlung( array_map( 'dct_gladbacher_am', $rot ) ) ) : null,
		$vorbei ? array( count( $vorbei ) > 1 ? 'Verschossene Elfmeter' : 'Verschossener Elfmeter', count( $vorbei ) > 4 ? dct_zahlwort( count( $vorbei ), true ) . ', zuletzt ' . dct_gladbacher_am( end( $vorbei ) ) : dct_aufzaehlung( array_map( 'dct_gladbacher_am', $vorbei ) ) ) : null,
		$kader > 9 ? array( 'Mitspieler', $kader . ' andere Gladbacher standen in seinen Jahren im Kader' ) : null,
	) ) );
}

/** „9. Oktober 1974“, steht der Tag nicht fest, nur die Saison. */
function dct_gladbacher_am( $x ) {
	return preg_match( '/^\d{8}$/', $x[1] ) ? wp_date( 'j. F Y', gmmktime( 12, 0, 0, (int) substr( $x[1], 4, 2 ), (int) substr( $x[1], 6 ), (int) substr( $x[1], 0, 4 ) ) ) : dct_torjaeger_zeit( $x[0] );
}

/** Der Steckbrief: Überschrift => Text. Ab neunzig steht kein Alter da: Fehlt ein Todesjahr, heißt das nicht, dass der Mann noch lebt. */
function dct_gladbacher_pass( $e ) {
	$heute = current_datetime()->format( 'Y-m-d' );
	$alter = dct_gladbacher_alter( $e['g'], $e['x'] ? $e['x'] : $heute );
	$elf   = array();
	foreach ( $e['e'] as $l ) {
		if ( null !== $l[1] ) {
			$elf[ $l[0] ] = max( $elf[ $l[0] ] ?? array( 0, 0 ), array( (int) $l[1], (int) $l[2] ) );
		}
	}
	return array_filter( array(
		'Geboren'    => trim( dct_gladbacher_tag( $e['g'] ) . ( $e['o'] ? ' in ' . $e['o'] : '' ) . ( null !== $alter && $alter < 90 && ! $e['x'] ? ', ' . $alter . ' Jahre' : '' ) ),
		'Gestorben'  => $e['x'] ? substr( $e['x'], 0, 4 ) : '',
		'Position'   => $e['pg'] ? $e['pg'] : dct_gladbacher_position( $e ),
		( count( dct_nummern_leute()[ $e['id'] ] ?? array() ) > 1 ? 'Nummern' : 'Nummer' ) => dct_nummern_pass( $e ),
		'Größe'      => $e['h'] ? dct_spieler_zahl( $e['h'] / 100, 2 ) . ' Meter' : '',
		'Länderspiele' => implode( ', ', array_map( fn( $land, $z ) => $z[0] . ' für ' . dct_gladbacher_land( $land ) . ( $z[1] ? ' (' . dct_menge( $z[1], 'Tor', 'Tore' ) . ')' : '' ), array_keys( $elf ), $elf ) ) . ( ! empty( $e['eh'] ) && $e['eh'] < $e['e'][0][1] ? ', ' . $e['eh'] . ' davon als Gladbacher' : '' ),
		'Turniere'   => implode( ', ', $e['t'] ),
		'Titel mit Gladbach' => $e['titel'],
		'Auszeichnungen' => dct_ehren_pass( $e['id'] ),
		'Tor des Monats' => dct_monatstor_pass( $e['id'] ),
	) );
}

/** „für die Schweiz“, „für die USA“ */
function dct_gladbacher_land( $land ) {
	return ( in_array( $land, array( 'Schweiz', 'Niederlande', 'USA', 'Türkei', 'Ukraine', 'Slowakei', 'Tschechoslowakei', 'Sowjetunion', 'DDR', 'Elfenbeinküste', 'Republik Kongo', 'DR Kongo', 'Bundesrepublik Jugoslawien' ), true ) ? 'die ' : '' ) . $land;
}

/** Ein Foto von ihm aus der eigenen Mediathek oder aus dem Fotolager. Wer nie traf, dessen Jahre stehen in den Eckdaten. */
function dct_gladbacher_foto( $e, $s ) {
	$jahr = fn( $j ) => array( 'zeit' => gmmktime( 0, 0, 0, 7, 1, $j ) );
	$eins = dct_torseite_foto( $s && $s['erst'] ? $s : array( 'name' => $e['n'], 'erst' => $jahr( $e['z'][0][0] ?? 1965 ), 'letzt' => $jahr( end( $e['z'] )[1] ?? 2026 ) ) );
	return $eins ? $eins : ( dct_lager_von( $e['id'] )[0] ?? 0 );
}

/** Alle als Streifen, nach ihrem ersten Jahr: array( Kürzel, erstes Jahr, letztes Jahr, Ligaspiele ). */
function dct_gladbacher_band() {
	$jetzt = (int) current_datetime()->format( 'Y' );
	$aus   = array();
	foreach ( dct_gladbacher() as $id => $e ) {
		if ( $e['z'] ) {
			$aus[] = array( $id, $e['z'][0][0], end( $e['z'] )[1] ?? ( $e['j'] ? min( $jetzt, max( $e['j'] ) + 1 ) : $e['z'][0][0] ), (int) $e['sp'] );
		}
	}
	usort( $aus, fn( $a, $b ) => array( $a[1], $a[2], $a[0] ) <=> array( $b[1], $b[2], $b[0] ) );
	return $aus;
}

/** Das Bild für Kacheln: das Band aller Spieler, hell darin der mit den meisten Ligaspielen. */
function dct_gladbacher_silhouette() {
	$band  = array_values( array_filter( dct_gladbacher_band(), fn( $x ) => $x[3] > 29 ) );
	$von   = $band ? min( array_column( $band, 1 ) ) : 0;
	$jahre = $band ? max( array_column( $band, 2 ) ) + 1 - $von : 1;
	$meist = $band ? max( array_column( $band, 3 ) ) : 0;
	$pfad  = array( '', '' );
	$h     = 90 / max( 1, count( $band ) );
	foreach ( $band as $i => $x ) {
		$ist = $x[3] === $meist;
		$y   = round( $i * $h - ( $ist ? 1 : 0 ), 2 );
		$pfad[ (int) $ist ] .= 'M' . round( ( $x[1] - $von ) / $jahre * 160, 2 ) . ' ' . $y . 'h' . round( ( $x[2] + 1 - $x[1] ) / $jahre * 160, 2 ) . 'v' . round( $ist ? $h + 1.6 : $h * .7, 2 ) . 'h-' . round( ( $x[2] + 1 - $x[1] ) / $jahre * 160, 2 ) . 'z';
	}
	return '<svg class="silhouette torjaeger__klein" viewBox="0 0 160 90" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="' . $pfad[0] . '"/><path class="ist-da" d="' . $pfad[1] . '"/></svg>';
}

/** Woher die Angaben kommen. */
function dct_gladbacher_quelle( $e = null, $tore = true ) {
	$text = 'Lebensdaten, Stationen und Spiele: ' . ( $e && $e['wd'] ? '<a href="' . esc_url( 'https://www.wikidata.org/wiki/' . $e['wd'] ) . '" rel="noopener">Wikidata</a> (CC0)' : 'Wikidata (CC0)' )
		. ( $e && $e['w'] ? ' und <a href="' . esc_url( 'https://de.wikipedia.org/wiki/' . $e['w'] ) . '" rel="noopener">Wikipedia</a>' : ' und Wikipedia' ) . '. Gezählt sind Ligaspiele, vor 1965 auch die in der Oberliga und der Regionalliga. ';
	// Steht in der Statistik eine andere Zahl als in den Spielberichten, sagen wir das.
	$s     = $e && $e['wer'] && $e['z'] && $e['z'][0][0] >= 1965 && end( $e['z'] )[1] && null !== $e['to'] ? dct_torjaeger()[ $e['wer'] ] ?? null : null;
	$liga  = $s ? $s['liga'] + $s['zweite'] : 0;
	$text .= $s && $liga !== $e['to'] ? 'Bei den Ligatoren sind sich die Quellen nicht einig: In der Statistik stehen ' . (int) $e['to'] . ', in den Spielberichten ' . (int) $liga . '. ' : '';
	return $text . ( $tore ? 'Tore: RSSSF, Wikipedia und OpenLigaDB. ' : '' ) . dct_archiv_quelle();
}

/* ---------- Titel, Beschreibung und Adresse für Suchmaschinen und geteilte Links ---------- */

function dct_gladbacher_kopf() {
	return is_page( 'gladbacher' ) && ! is_404() ? dct_gladbacher_gewaehlt() : array();
}

/**
 * Gehört die Seite zu Google? Ja, sobald sie etwas erzählt: mit Geschichte, mit zehn Ligatoren (jedes einzeln im Bild), mit hundert Ligaspielen oder als
 * Nationalspieler mit fünfzig. Wer nur aus Eckdaten besteht, wartet, bis seine Geschichte da ist.
 */
function dct_gladbacher_im_index( $e ) {
	return ! empty( dct_gladbacher_texte()[ $e['id'] ]['text'] ) || $e['to'] > 9 || $e['sp'] > 99 || ( $e['sp'] > 49 && $e['e'] );
}

/** „Torwart in Gladbach, 1982 bis 2004“ */
function dct_gladbacher_wer( $e ) {
	return ( dct_gladbacher_position( $e ) ? dct_gladbacher_position( $e ) : 'Spieler' ) . ' in Gladbach' . ( $e['z'] ? ', ' . dct_gladbacher_zeit( $e ) : '' );
}
/** „zwischen 1968 und 1982“ für alle, die mehr als einmal da waren, sonst leer. */
function dct_gladbacher_zwischen( $e ) {
	$ende = $e['z'] ? end( $e['z'] )[1] : null;
	return count( $e['z'] ) > 1 && $ende ? 'zwischen ' . $e['z'][0][0] . ' und ' . $ende : '';
}

/** Der Suchtitel in höchstens 62 Zeichen, mehr zeigt Google kaum. Wird es zu lang, fallen erst Einzelheiten weg und zuletzt die Jahre. */
function dct_gladbacher_titel( $e ) {
	$wort  = dct_gladbacher_position( $e );
	$wort  = $wort ? $wort : 'Spieler';
	$kurz  = DCT_GLADBACHER_KURZ[ $e['p'] ] ?? $wort;
	$zeit  = $e['z'] ? ', ' . dct_gladbacher_zeit( $e ) : '';
	$rund  = dct_gladbacher_zwischen( $e ) ? ' ' . dct_gladbacher_zwischen( $e ) : $zeit;
	$titel = '';
	foreach ( array( array( $wort, $zeit ), array( $wort, $rund ), array( $kurz, $zeit ), array( $kurz, $rund ), array( $wort, '' ), array( $kurz, '' ) ) as list( $was, $wann ) ) {
		$titel = $e['n'] . ': ' . $was . ' in Gladbach' . $wann;
		if ( mb_strlen( $titel ) < 63 ) {
			break;
		}
	}
	return $titel;
}

/** Die Beschreibung: wer er war und der Satz zu ihm, der nie mitten im Wort endet. Dafür wird der Anfang so weit gekürzt wie nötig. */
function dct_gladbacher_beschreibung( $e ) {
	$s    = $e['wer'] ? dct_torjaeger()[ $e['wer'] ] ?? null : null;
	$satz = dct_gladbacher_texte()[ $e['id'] ]['satz'] ?? 'Laufbahn, Mitspieler und Zahlen auf einen Blick.';
	$zeit = preg_replace( '/(\d{4}) bis/', 'von $1 bis', dct_gladbacher_zeit( $e ) );
	$da   = str_contains( $zeit, 'seit' );
	$wort = dct_gladbacher_position( $e, true );
	$wort = $wort ? $wort : 'Spieler';
	$wer  = $e['n'] . ( $da ? ' ist ' : ' war ' ) . ( $zeit ? $zeit . ' ' : '' ) . $wort;
	$tat  = $e['n'] . ( $da ? ' spielt ' : ' spielte ' );
	$rund = dct_gladbacher_zwischen( $e ) ? dct_gladbacher_zwischen( $e ) : $zeit;
	$text = '';
	foreach ( array( $wer . ' bei Borussia Mönchengladbach. ', $wer . ' in Gladbach. ', $tat . ( $zeit ? $zeit . ' ' : '' ) . 'in Gladbach. ', $tat . ( $rund ? $rund . ' ' : '' ) . 'in Gladbach. ', $e['n'] . ', ' . $wort . ' in Gladbach: ', $e['n'] . ': ' ) as $anfang ) {
		$text = trim( $anfang . $satz );
		if ( mb_strlen( $text ) < 161 ) {
			break;
		}
	}
	$zahl   = array_filter( array( $e['sp'] ? dct_menge( $e['sp'], 'Ligaspiel', 'Ligaspiele' ) : '', $s && $s['liga'] ? dct_menge( $s['liga'], 'Bundesligator', 'Bundesligatore' ) : '' ) );
	$bilanz = $zahl && ! str_contains( $text, (string) $e['sp'] ) ? ' Bilanz: ' . dct_aufzaehlung( $zahl ) . '.' : '';
	return $text . ( mb_strlen( $text . $bilanz ) < 161 ? $bilanz : '' );
}
add_filter( 'single_post_title', function ( $titel, $post = null ) {
	$e = $post && 'gladbacher' === $post->post_name ? dct_gladbacher_kopf() : array();
	return $e ? dct_gladbacher_titel( $e ) : $titel;
}, 10, 2 );
add_filter( 'get_canonical_url', function ( $url, $post ) {
	$e = 'gladbacher' === $post->post_name ? dct_gladbacher_kopf() : array();
	return $e ? dct_gladbacher_url( $e['id'] ) : $url;
}, 10, 2 );
add_filter( 'wp_robots', function ( $r ) {
	$e = dct_gladbacher_kopf();
	return $e && ! dct_gladbacher_im_index( $e ) ? array( 'noindex' => true, 'follow' => true ) + array_diff_key( $r, array( 'index' => 1, 'nofollow' => 1 ) ) : $r;
}, 20 );
add_filter( 'get_post_metadata', function ( $wert, $id, $feld, $einzeln ) {
	static $offen = false;
	if ( ! in_array( $feld, array( 'dcw_beschreibung', 'dcw_titel' ), true ) || $offen || ! did_action( 'wp' ) || is_admin() || (int) $id !== get_queried_object_id() ) {
		return $wert;
	}
	$offen = true;
	$e     = dct_gladbacher_kopf();
	$text  = $e && 'dcw_beschreibung' === $feld ? dct_gladbacher_beschreibung( $e ) : '';
	$offen = false;
	return $e ? ( $einzeln ? $text : array( $text ) ) : $wert;
}, 10, 4 );

// Strukturierte Daten: Um wen geht es? Wikidata und Wikipedia sagen Suchmaschinen und Sprachmodellen, dass es derselbe Mensch ist.
add_filter( 'dcw_seo_graph', function ( $graph ) {
	$e = dct_gladbacher_kopf();
	foreach ( $e ? $graph : array() as $i => $teil ) {
		if ( 'WebPage' === ( $teil['@type'] ?? '' ) ) {
			$verein               = $teil['about'] ?? array();
			$graph[ $i ]['about'] = array_values( array_filter( array(
				array_filter( array(
					'@type'       => 'Person',
					'@id'         => dct_gladbacher_url( $e['id'] ) . '#person',
					'name'        => $e['n'],
					'jobTitle'    => 'Fußballspieler',
					'description' => dct_gladbacher_wer( $e ),
					'birthDate'   => $e['g'],
					'birthPlace'  => $e['o'] ? array( '@type' => 'Place', 'name' => $e['o'] ) : null,
					'deathDate'   => substr( $e['x'], 0, 4 ),
					'height'      => $e['h'] ? array( '@type' => 'QuantitativeValue', 'value' => $e['h'], 'unitCode' => 'CMT' ) : null,
					// Jede Zeit in Gladbach einzeln, damit klar ist, von wann bis wann er dabei war.
					'memberOf'    => $verein ? array_map( fn( $z ) => array_filter( array(
						'@type'     => 'OrganizationRole',
						'roleName'  => dct_gladbacher_position( $e ) ? dct_gladbacher_position( $e ) : 'Spieler',
						'startDate' => (string) $z[0],
						'endDate'   => (string) $z[1],
						'memberOf'  => $verein,
					) ), $e['z'] ) : null,
					'sameAs'      => array_values( array_filter( array( $e['wd'] ? 'https://www.wikidata.org/wiki/' . $e['wd'] : '', $e['w'] ? 'https://de.wikipedia.org/wiki/' . $e['w'] : '' ) ) ),
				) ),
				$verein,
			) ) );
		} elseif ( 'BreadcrumbList' === ( $teil['@type'] ?? '' ) && ! empty( $teil['itemListElement'] ) ) {
			$graph[ $i ]['itemListElement'][ count( $teil['itemListElement'] ) - 1 ]['name'] = $e['n'];
		}
	}
	return $graph;
} );
add_action( 'init', function () {
	if ( class_exists( 'WP_Sitemaps_Provider' ) ) {
		require_once __DIR__ . '/klasse-sitemap.php';
		wp_register_sitemap_provider( 'gladbacher', new DCT_Sitemap( 'gladbacher', fn() => dct_seite_url( 'gladbacher' ) ? array_map( fn( $e ) => dct_gladbacher_url( $e['id'] ), array_values( array_filter( dct_gladbacher(), fn( $e ) => dct_gladbacher_im_index( $e ) && str_contains( dct_gladbacher_url( $e['id'] ), 'gladbacher' ) ) ) ) : array() ) );
	}
} );
