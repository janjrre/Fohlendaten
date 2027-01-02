<?php
/**
 * Das Fotolager: freie Fotos zu Spielern, Spielen und Stadien. Bilder und Angaben liegen in eigenen kleinen Plugins („Fohlendaten Fotos“),
 * damit eine neue Fassung des Themes nicht jedes Mal alle Bilder mitbringt. Fehlen sie, zeigt die Website nur die Fotos aus der Mediathek.
 *
 * Ein Eintrag in fotos.json: t (Bildunterschrift ohne Punkt), a (Bildbeschreibung), u (Urheber), l (Lizenz), q (Seite mit dem Original), b und h (Maße der
 * großen Datei), wer (Kürzel aus gladbacher.json), tr (Trainer mit vollem Namen), tag („2022-05-08“, „2022-05“ oder „2022“), art (spieler, spiel, stadion, fans),
 * wo (Kürzel des Stadions), wir (zeigt Gladbach), x (Ausschnitt des Originals), g (dazu gibt es ein kleines quadratisches Porträt, Endung „-160.webp“), v (Merkmal der Dateien für den Zwischenspeicher).
 *
 * Überall, wo sonst die Nummer aus der Mediathek steht, darf auch das Kürzel aus dem Lager stehen.
 */
defined( 'ABSPATH' ) || exit;

const DCT_LAGER_LIZENZEN = array(
	'CC0'             => 'publicdomain/zero/1.0/',
	'CC BY 2.0'       => 'licenses/by/2.0/',
	'CC BY 2.5'       => 'licenses/by/2.5/',
	'CC BY 3.0'       => 'licenses/by/3.0/',
	'CC BY 4.0'       => 'licenses/by/4.0/',
	'CC BY-SA 1.0'    => 'licenses/by-sa/1.0/',
	'CC BY-SA 2.0'    => 'licenses/by-sa/2.0/',
	'CC BY-SA 2.5'    => 'licenses/by-sa/2.5/',
	'CC BY-SA 3.0'    => 'licenses/by-sa/3.0/',
	'CC BY-SA 4.0'    => 'licenses/by-sa/4.0/',
	'CC BY 2.0 DE'    => 'licenses/by/2.0/de/',
	'CC BY 3.0 DE'    => 'licenses/by/3.0/de/',
	'CC BY-SA 2.0 DE' => 'licenses/by-sa/2.0/de/',
	'CC BY-SA 3.0 DE' => 'licenses/by-sa/3.0/de/',
	'CC BY-SA 2.5 CH' => 'licenses/by-sa/2.5/ch/',
	'dl-de/by-2-0'    => 'https://www.govdata.de/dl-de/by-2-0',
);

/** Die Adresse einer Bilddatei, Größe „1280“, „640“ oder „160“. Mit dem Merkmal v der Datei darf der Browser sie ein Jahr behalten. */
function dct_lager_url( $f, $groesse = '' ) {
	$groesse = $groesse ? $groesse : ( $f['b'] > 640 ? '1280' : '640' );
	return $f['url'] . '-' . $groesse . '.webp' . ( $f['v'] ? '?v=' . $f['v'] : '' );
}

/** Alle Fotos im Lager: Kürzel => Eintrag mit url (Adresse ohne „-640.webp“) und jahr. */
function dct_lager() {
	static $aus = null;
	if ( null === $aus ) {
		$aus = array();
		foreach ( apply_filters( 'dct_fotolager', array() ) as $ordner => $url ) {
			$datei = $ordner . 'fotos.json';
			foreach ( is_readable( $datei ) ? (array) wp_json_file_decode( $datei, array( 'associative' => true ) ) : array() as $id => $f ) {
				$f         += array( 't' => '', 'a' => '', 'u' => '', 'l' => '', 'q' => '', 'b' => 0, 'h' => 0, 'wer' => array(), 'tr' => '', 'tag' => '', 'art' => 'spieler', 'wo' => '', 'wir' => false, 'gast' => false, 'hemd' => '', 'x' => false, 'g' => false, 'g2' => '', 'v' => '' );
				$f['jahr']  = (int) $f['tag'];
				$f['url']   = $url . 'bilder/' . $id;
				$f['pfad']  = $ordner . 'bilder/' . $id;
				$aus[ $id ] = $f;
			}
		}
	}
	return $aus;
}

/** Ein Foto aus dem Lager, sonst null. Nummern aus der Mediathek gehören nicht dazu. */
function dct_lager_foto( $id ) {
	return is_string( $id ) && ! is_numeric( $id ) && '' !== $id ? dct_lager()[ $id ] ?? null : null;
}

function dct_lager_html( $f, $form = 'text', $ausschnitt = '', $eilig = false ) {
	$klein = min( 640, $f['b'] );
	// Ein kleines Foto wird höchstens anderthalbmal so breit wie seine Pixel, sonst ist es auf dem Tablet unscharf.
	$stil  = ( $f['b'] < 700 ? 'max-width:' . (int) ( ( $f['b'] < 300 ? 1 : 1.34 ) * $f['b'] ) . 'px;' : '' ) . ( preg_match( '/^\d{1,3}% \d{1,3}%$/', $ausschnitt ) ? '--ausschnitt:' . $ausschnitt : '' );
	$satz  = dct_lager_url( $f, '640' ) . " {$klein}w" . ( $f['b'] > 640 ? ', ' . dct_lager_url( $f ) . ' ' . $f['b'] . 'w' : '' );
	return '<img src="' . esc_url( dct_lager_url( $f ) ) . '"' . ( $f['b'] > 640 ? ' srcset="' . esc_attr( $satz ) . '" sizes="' . esc_attr( str_contains( $form, '(' ) ? $form : dct_foto_sizes( $form, 'text' === $form ? 1 : $f['b'] / max( 1, $f['h'] ) / 1.6 ) ) . '"' : '' )
		. ' width="' . (int) $f['b'] . '" height="' . (int) $f['h'] . '" alt="' . esc_attr( $f['a'] ) . '"' . ( $stil ? ' style="' . esc_attr( $stil ) . '"' : '' )
		. ( $eilig ? ' loading="eager" fetchpriority="high"' : ' loading="lazy"' ) . ' decoding="async">';
}

/** „Foto: Rob Mieremet / Anefo, CC0, Quelle“, bei einem beschnittenen Bild mit dem Zusatz „Ausschnitt“. */
function dct_lager_nachweis( $f, $mit_links = true ) {
	$pfad   = DCT_LAGER_LIZENZEN[ $f['l'] ] ?? '';
	$lizenz = str_replace( array( 'CC BY', 'BY-SA ', 'BY ' ), array( "CC\u{a0}BY", "BY-SA\u{a0}", "BY\u{a0}" ), $f['l'] );
	$lizenz = $pfad && $mit_links ? '<a href="' . esc_url( str_starts_with( $pfad, 'https' ) ? $pfad : 'https://creativecommons.org/' . $pfad . 'deed.de' ) . '" rel="license noopener">' . esc_html( $lizenz ) . '</a>' : esc_html( $lizenz );
	return 'Foto: ' . esc_html( $f['u'] ) . ', ' . $lizenz . ( $mit_links ? ', <a href="' . esc_url( $f['q'] ) . '" rel="noopener">Quelle</a>' : '' ) . ( $f['x'] ? ', Ausschnitt' : '' );
}

/* ---------- Welches Foto wohin? ---------- */

/** Wie viele Jahre liegt ein Jahr außerhalb einer Zeit? */
function dct_lager_fern( $jahr, $von, $bis ) {
	return $jahr ? max( 0, $von - $jahr, $jahr - $bis ) : 60;
}

/** Wie dct_lager_fern, im ersten und letzten Jahr eines Gladbachers aber genauer: Wer im Sommer 2026 ging, war im Oktober nicht mehr da. */
function dct_lager_abstand( $f, $von, $bis, $e ) {
	$fern = dct_lager_fern( $f['jahr'], $von, $bis );
	if ( $fern || strlen( (string) $f['tag'] ) < 7 || ! $e['j'] ) {
		return $fern;
	}
	$saison = $f['jahr'] - ( (int) substr( $f['tag'], 5, 2 ) < 7 ? 1 : 0 );
	return (int) ( $f['jahr'] === $bis && $saison > max( $e['j'] ) || $f['jahr'] === $von && $saison < min( $e['j'] ) );
}

/** Fotos, auf denen ein Gladbacher zu sehen ist: erst die aus seinen Jahren hier, dann die übrigen, die näheren zuerst. */
function dct_lager_von( $id ) {
	static $nach = null;
	if ( null === $nach ) {
		$nach = array();
		foreach ( dct_lager() as $k => $f ) {
			foreach ( $f['wer'] as $wer ) {
				$nach[ $wer ][] = $k;
			}
		}
	}
	$e = dct_gladbacher()[ $id ] ?? null;
	if ( empty( $nach[ $id ] ) || ! $e ) {
		return array();
	}
	$von  = $e['z'][0][0] ?? 1965;
	$bis  = $e['z'] ? ( end( $e['z'] )[1] ?? (int) current_datetime()->format( 'Y' ) ) : 2100;
	$rang = function ( $k ) use ( $von, $bis ) {
		$f = dct_lager()[ $k ];
		// Allein im Bild schlägt die Gruppe, das Trikot von Gladbach schlägt jedes andere.
		return dct_lager_fern( $f['jahr'], $von, $bis ) + ( $f['wir'] ? 0 : 8 ) + 10 * ( count( $f['wer'] ) - 1 );
	};
	usort( $nach[ $id ], fn( $a, $b ) => array( $rang( $a ), $a ) <=> array( $rang( $b ), $b ) );
	return $nach[ $id ];
}

/** Das kleine Porträt eines Spielers als Bild ohne eigene Beschreibung, sein Name steht immer daneben. Ohne Porträt leer. */
function dct_lager_gesicht( $id, $klasse = 'gesicht' ) {
	$f = dct_lager_gesicht_foto( $id );
	return $f ? '<img class="' . esc_attr( $klasse ) . '" src="' . esc_url( dct_lager_url( $f, '160' ) ) . '" width="160" height="160" alt="" loading="lazy" decoding="async">' : '';
}

/**
 * Der Gesichterbogen aus werkzeuge/gesichter.php: alle kleinen Porträts in einem Bild, für die Seite „Geburtstag“. Adresse, Spalten, Zeilen und
 * wer an welcher Stelle steht, null ohne Foto-Plugin.
 */
function dct_gesichter_bogen() {
	static $aus = false;
	if ( false === $aus ) {
		$aus = null;
		foreach ( (array) apply_filters( 'dct_fotolager', array() ) as $ordner => $url ) {
			$d = is_readable( $ordner . 'gesichter.json' ) && is_readable( $ordner . 'bilder/gesichter.webp' ) ? wp_json_file_decode( $ordner . 'gesichter.json', array( 'associative' => true ) ) : null;
			if ( ! empty( $d['wer'] ) ) {
				$aus = array( 'url' => $url . 'bilder/gesichter.webp?v=' . $d['v'], 'spalten' => (int) $d['spalten'], 'zeilen' => (int) ceil( count( $d['wer'] ) / $d['spalten'] ), 'wer' => array_flip( $d['wer'] ) );
				break;
			}
		}
	}
	return $aus;
}

/** Dasselbe, aber ohne Porträt steht dort sein Anfangsbuchstabe. Für Listen, in denen sonst Lücken blieben. */
function dct_lager_gesicht_immer( $e ) {
	$bild = dct_lager_gesicht( $e['id'] );
	return $bild ? $bild : '<span class="gesicht gesicht--ohne" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( dct_gladbacher_nach( $e ), 0, 1 ) ) ) . '</span>';
}

/** Der Eintrag im Lager, aus dem das kleine Porträt stammt, null ohne. Bei mehreren im Bild steht in g, wen es zeigt, und in g2, wen das zweite. */
function dct_lager_gesicht_foto( $id ) {
	foreach ( dct_lager_von( $id ) as $k ) {
		$f = dct_lager()[ $k ];
		if ( true === $f['g'] || $f['g'] === (string) $id ) {
			return $f;
		}
		if ( $f['g2'] === (string) $id ) {
			return dct_lager_zweites( $f );
		}
	}
	return null;
}

/** Derselbe Eintrag, seine Adresse führt aber zum zweiten Porträt aus diesem Foto. */
function dct_lager_zweites( $f ) {
	return array_merge( $f, array( 'g' => $f['g2'], 'g2' => '', 'url' => $f['url'] . '-2', 'pfad' => $f['pfad'] . '-2' ) );
}

/** Dasselbe zum Namen eines Torschützen, etwa „Nielsen, P.“. Mit $immer steht ohne Porträt der Anfangsbuchstabe da. */
function dct_lager_gesicht_wer( $wer, $immer = false ) {
	$id = dct_gladbacher_schuetzen()[ $wer ] ?? '';
	return ! $id ? '' : ( $immer ? dct_lager_gesicht_immer( dct_gladbacher()[ $id ] ) : dct_lager_gesicht( $id ) );
}

/** Das Foto eines Trainers, das seiner Amtszeit am nächsten kommt, 0 ohne. */
function dct_lager_trainer( $name, $von, $bis ) {
	$da = array_filter( dct_lager(), fn( $f ) => $name === $f['tr'] );
	uasort( $da, fn( $a, $b ) => dct_lager_fern( $a['jahr'], $von, $bis ) + 6 * count( $a['wer'] ) <=> dct_lager_fern( $b['jahr'], $von, $bis ) + 6 * count( $b['wer'] ) );
	return array_key_first( $da ) ?? 0;
}

/** Das kleine Porträt eines Trainers, erst eins als Trainer, sonst eins aus seiner Zeit als Spieler. Ohne Porträt leer. */
function dct_lager_gesicht_trainer( $name, $jahr, $klasse = 'gesicht' ) {
	$da = dct_lager_gesicht_trainer_foto( $name, $jahr );
	if ( $da && $name === $da['tr'] ) {
		return '<img class="' . esc_attr( $klasse ) . '" src="' . esc_url( dct_lager_url( $da, '160' ) ) . '" width="160" height="160" alt="" loading="lazy" decoding="async">';
	}
	$id = array_search( $name, array_column( dct_gladbacher(), 'n', 'id' ), true );
	return $id ? dct_lager_gesicht( $id, $klasse ) : '';
}

/** Der Eintrag im Lager dazu: das Foto als Trainer, das dem Jahr am nächsten ist, sonst das als Spieler, null ohne. */
function dct_lager_gesicht_trainer_foto( $name, $jahr ) {
	$da = array_filter( dct_lager(), fn( $f ) => $name === $f['tr'] && true === $f['g'] );
	uasort( $da, fn( $a, $b ) => abs( $a['jahr'] - $jahr ) <=> abs( $b['jahr'] - $jahr ) );
	$id = $da ? '' : array_search( $name, array_column( dct_gladbacher(), 'n', 'id' ), true );
	return $da ? reset( $da ) : ( $id ? dct_lager_gesicht_foto( $id ) : null );
}

/** Alle kleinen Porträts mit Namen, Jahr und Nachweis für die Seite „Bildnachweise“, nach Nachnamen. */
function dct_lager_portraets() {
	$aus = array();
	foreach ( array_merge( array_values( dct_lager() ), array_map( 'dct_lager_zweites', array_filter( dct_lager(), fn( $f ) => $f['g2'] ) ) ) as $f ) {
		if ( $f['g'] ) {
			$wer   = is_string( $f['g'] ) ? $f['g'] : ( $f['wer'][0] ?? '' );
			$name  = dct_gladbacher()[ $wer ]['n'] ?? $f['tr'];
			$teile = explode( ' ', $name );
			$aus[] = array( remove_accents( end( $teile ) . ' ' . $name ) . $f['jahr'], $name . ( $f['jahr'] ? ', ' . $f['jahr'] : '' ), $f );
		}
	}
	usort( $aus, fn( $a, $b ) => strnatcasecmp( $a[0], $b[0] ) );
	return $aus;
}

/** „Manche der kleinen Porträts sind erst Jahre …“ für Listen mit Porträts. */
function dct_lager_portraet_satz() {
	$seite = dct_lager() ? dct_seite( 'bildnachweise' ) : null;
	return $seite ? ' Manche der kleinen Porträts stammen aus anderen Jahren. Wann und von wem, steht bei den <a href="' . esc_url( get_permalink( $seite ) . '#portraets' ) . '">Bildnachweisen</a>.' : '';
}

/** Fotos fürs Album „Gladbach in Bildern“: die mit „al“, wenn sie dort nicht schon aus der Mediathek stehen. */
function dct_lager_album( $schon ) {
	$da  = rawurldecode( implode( ' ', array_map( 'dct_nachweis', array_column( $schon, 'id' ) ) ) );
	$aus = array();
	foreach ( dct_lager() as $k => $f ) {
		$tag  = (int) str_pad( str_replace( '-', '', $f['tag'] ), 8, '0' );
		$zeit = $tag % 100 ? strtotime( $f['tag'] . ' 12:00' ) : 0;
		$url  = $zeit ? ( dct_zettel_am( $zeit ) ?: dct_zettel_am( $zeit, true ) ) : '';
		$e    = $url ? null : dct_gladbacher()[ $f['wer'][0] ?? '' ] ?? null;
		if ( empty( $f['al'] ) || ! $tag || str_contains( $da, rawurldecode( $f['q'] ) ) ) {
			continue;
		}
		$aus[] = array( 'id' => $k, 'tag' => $tag, 'text' => $f['t'], 'url' => $url ? $url : ( $e ? dct_gladbacher_url( $e['id'] ) : dct_seite_url( 'gladbacher' ) ), 'titel' => $url ? 'Der Spielzettel dazu' : ( $e ? 'Die Seite über ' . $e['n'] : 'Alle Gladbacher' ) );
	}
	return $aus;
}

/** Stadien nach Gegnern: Kürzel, erstes und letztes Jahr. */
function dct_lager_stadien() {
	static $aus = null;
	$aus ??= (array) wp_json_file_decode( get_template_directory() . '/daten/stadien.json', array( 'associative' => true ) );
	return $aus;
}

/**
 * Ein Foto zu einem Spiel, von dem es selbst keins gibt: ein Torschütze, die Mannschaft dieser Jahre, das Stadion oder der Trainer.
 * Liefert array( Kürzel, Satz ), der Satz sagt, was das Foto mit dem Spiel zu tun hat. Gleich gute wechseln sich ab.
 */
function dct_lager_zum_spiel( $z ) {
	$jahr = (int) wp_date( 'Y', $z['zeit'] );
	$wahl = array();
	$dazu = function ( $k, $punkte, $satz ) use ( &$wahl ) {
		if ( $punkte > ( $wahl[ $k ][0] ?? 0 ) ) {
			$wahl[ $k ] = array( $punkte, $satz );
		}
	};
	if ( ! dct_lager() ) {
		return null;
	}
	$tore = array();
	foreach ( $z['lauf'] ?? array() as $t ) {
		if ( $t[2] === $z['heim'] && '' !== $t[3] && 'Eigentor' !== $t[4] ) {
			$tore[ dct_torjaeger_wer( dct_zettel_schuetze( $z, $t ), $z['jahr'] ) ][] = dct_zettel_minute( $t, $z['dauer'] );
		}
	}
	foreach ( $tore ? dct_gladbacher() : array() as $e ) {
		if ( '' !== $e['wer'] && isset( $tore[ $e['wer'] ] ) ) {
			$wann = $tore[ $e['wer'] ];
			foreach ( array_slice( dct_lager_von( $e['id'] ), 0, 3 ) as $k ) {
				$f    = dct_lager()[ $k ];
				$fern = abs( $f['jahr'] - $jahr );
				// Der Satz nennt den Torschützen, dann muss man ihn auf dem Bild auch erkennen. Der Tag steht dabei, weil das Foto oft selbst ein Spiel zeigt, nur ein anderes.
				if ( $fern < 16 && count( $f['wer'] ) < 3 && dct_lager_nennt( $f, $e ) ) {
					$dazu( $k, 100 - 3 * $fern + 6 * count( $wann ) - ( $f['wir'] ? 0 : 12 ), 'Am ' . wp_date( 'j. F Y', $z['zeit'] ) . ' traf ' . dct_gladbacher_nach( $e ) . ' in der ' . dct_aufzaehlung( $wann ) . ' Minute.' );
				}
			}
		}
	}
	$gegner  = dct_archiv_verein( $z['gegner'] ) ?: $z['gegner'];
	$trainer = '';
	$tag     = dct_tag( $z['zeit'] );
	foreach ( dct_trainer_liste() as $t ) {
		$trainer = $t[2] <= $tag && ( ! $t[3] || $t[3] >= $tag ) ? $t[0] : $trainer;
	}
	// Grenzen sind Jahre oder, wenn ein Verein mitten im Jahr umzog, Tage (JJJJMMTT).
	$dort   = fn( $wer ) => array_filter( dct_lager_stadien()[ $wer ] ?? array(), fn( $o ) => ( $o[1] > 9999 ? $tag : $jahr ) >= $o[1] && ( $o[2] > 9999 ? $tag : $jahr ) <= $o[2] );
	$daheim = array_column( dct_lager_stadien()['Gladbach'] ?? array(), 0 );
	$orte   = array_map( fn( $o ) => array( $o[0], 84, $z['heim'] ? dct_lager_zuhause( $o[0] ) : 'Hier ' . ( 'Stuttgarter Kickers' === $gegner ? 'spielten' : ( 2100 === $o[2] ? 'spielt' : 'spielte' ) ) . ' ' . preg_replace( '/^den /', 'der ', dct_gegner_den( $gegner ) ) . ( 2100 === $o[2] ? '' : ' damals' ) . ' zu Hause.' ), ! empty( $z['neutral'] ) ? array() : $dort( $z['heim'] ? 'Gladbach' : $gegner ) );
	// Ein einzelnes Spiel woanders als sonst: Finale, Platzsperre, Umbau. Dann zählt nur dieser Ort.
	$dahin  = dct_lager_stadien()['neutral'][ $tag ] ?? '';
	if ( $dahin ) {
		$orte = array( array( $dahin, empty( $z['neutral'] ) && ! dct_ist_sonderspiel( $z ) ? 84 : 108, preg_match( '/\bfinale\b/i', (string) $z['runde'] ) ? 'In diesem Stadion wurde das Finale gespielt.' : 'In diesem Stadion wurde gespielt.' ) );
	}
	// Aus vielen Orten gibt es kein freies Foto. Dann zeigt die Seite einen Spieler aus dem Kader dieser Saison, zuletzt Gladbachs Stadion.
	$orte = array_merge( $orte, $z['heim'] ? array() : array_map( fn( $o ) => array( $o[0], 40, dct_lager_zuhause( $o[0] ) ), $dort( 'Gladbach' ) ) );
	$kader = array_filter( dct_gladbacher(), fn( $e ) => in_array( $z['jahr'], $e['j'], true ) );
	// Gibt es von dieser Saison ein Mannschaftsfoto, ist ein Einzelner, der nicht getroffen hat, die schlechtere Wahl.
	$alle  = isset( dct_lager()[ 'mannschaft-' . $z['jahr'] ] ) ? 16 : 0;
	// In seiner ersten Saison kam mancher erst im Winter, in seiner letzten ging mancher schon dann.
	$da    = fn( $e ) => ( in_array( $z['jahr'] - 1, $e['j'], true ) || $tag >= ( $z['jahr'] + 1 ) * 10000 + 201 ) && ( in_array( $z['jahr'] + 1, $e['j'], true ) || $z['jahr'] >= dct_spielzeit_von( dct_tag() ) || $tag < ( $z['jahr'] + 1 ) * 10000 );
	foreach ( dct_lager() as $k => $f ) {
		$fern   = $f['jahr'] ? abs( $f['jahr'] - $jahr ) : 40;
		$dabei  = count( array_intersect( $f['wer'], array_keys( $kader ) ) );
		$fremde = count( $f['wer'] ) - $dabei;
		// Das Mannschaftsfoto einer Saison zeigt nur diese Mannschaft.
		if ( str_starts_with( $k, 'mannschaft-' ) && 'mannschaft-' . $z['jahr'] !== $k ) {
			continue;
		}
		// Auf einem Mannschaftsfoto dürfen ein paar andere stehen, bei wenigen mit Namen müssen alle damals hier gespielt haben.
		if ( $f['wir'] && ! $f['gast'] && ( 'spiel' === $f['art'] || count( $f['wer'] ) > 3 ) && $fern < 3 && ( count( $f['wer'] ) > 8 ? $fremde * 4 <= count( $f['wer'] ) : ! $fremde ) ) {
			// Der leere Bökelberg passt nicht zum Spiel in Rostock, da ist das Stadion dort besser.
			// Ein Spieler allein ist noch nicht die Mannschaft, er wechselt sich mit Stadion, Trainer und Kader ab. Das Mannschaftsfoto auch, sonst hätte jedes Spiel der Saison dasselbe.
			$dazu( $k, ( count( $f['wer'] ) === 1 || str_starts_with( $k, 'mannschaft-' ) ? 88 : 96 ) - 10 * $fern - ( $f['wo'] && in_array( $f['wo'], $daheim, true ) !== (bool) $z['heim'] ? 24 : 0 ), str_starts_with( $k, 'mannschaft-' ) ? 'Das ist die Mannschaft dieser Saison.' : 'So sah Gladbach in diesen Jahren aus.' );
		}
		if ( 1 === $dabei && ! $fremde && 'spieler' === $f['art'] && $fern < 16 && $da( $kader[ $f['wer'][0] ] ) && dct_lager_nennt( $f, $kader[ $f['wer'][0] ] ) ) {
			$dazu( $k, 78 - 1.5 * $fern - ( $f['wir'] ? 0 : 6 ) - $alle, dct_satzanfang( dct_gladbacher_nach( $kader[ $f['wer'][0] ] ) ) . ' gehörte ' . dct_zeit_name( $z['jahr'] ) . ' zum Kader.' );
		}
		if ( $trainer && $trainer === $f['tr'] && $fern < 12 ) {
			$dazu( $k, 78 - 3 * $fern, $z['zeit'] > time() ? $trainer . ' ist Gladbachs Trainer.' : 'Am ' . wp_date( 'j. F Y', $z['zeit'] ) . ' war ' . $trainer . ' Gladbachs Trainer.' );
		}
		foreach ( $f['wo'] ? $orte : array() as $o ) {
			if ( $o[0] === $f['wo'] ) {
				// Liegt ein Foto vom Bökelberg Jahre daneben, ist ein Spieler von damals oft die bessere Wahl.
				$dazu( $k, $o[1] - min( 24, $fern / 2 ) - ( 'boekelberg' === $o[0] && $fern > 1 ? 12 : 0 ), $o[2] );
			}
		}
	}
	return dct_lager_wahl( dct_lager_scharf( $wahl ), dct_zettel_kurz( $z ) . $z['jahr'] );
}

/** Was der Satz zu einem Foto von Gladbachs Stadion sagt. */
function dct_lager_zuhause( $wo ) {
	return 'boekelberg' === $wo ? 'Der Bökelberg war bis 2004 Gladbachs Stadion.' : 'Hier spielt Gladbach seit 2004.';
}

/** Nennt die Bildunterschrift den Spieler gleich vorn? Steht er nur am Rand, sucht man ihn neben „traf in der 12. Minute“ vergeblich. */
function dct_lager_nennt( $f, $e ) {
	$wo = mb_stripos( $f['t'], dct_gladbacher_nach( $e ) );
	return false !== $wo && $wo < 36;
}

/** Aus fast gleich guten Fotos immer dasselbe für dieselbe Seite: array( Kürzel, Satz ) oder null. */
function dct_lager_wahl( $wahl, $seite ) {
	if ( ! $wahl ) {
		return null;
	}
	$beste = max( array_column( $wahl, 0 ) );
	$gut   = array_filter( $wahl, fn( $w ) => $w[0] > $beste - 14 );
	ksort( $gut );
	$k = array_keys( $gut )[ crc32( $seite ) % count( $gut ) ];
	return array( $k, $gut[ $k ][1] );
}

/** Ein Foto aus seinen Jahren für einen Gladbacher, von dem es kein eigenes gibt: array( Kürzel, Satz ) oder null. */
function dct_lager_zur_zeit( $e ) {
	if ( ! $e['z'] ) {
		return null;
	}
	$von  = $e['z'][0][0];
	$bis  = end( $e['z'] )[1] ?? max( $von, $e['j'] ? max( $e['j'] ) + 1 : $von );
	$wahl = array();
	foreach ( dct_lager() as $k => $f ) {
		$fern = dct_lager_abstand( $f, $von, $bis, $e );
		// Auf dem Mannschaftsfoto einer Saison, in der er schon weg war, sucht man ihn vergeblich.
		if ( $fern && str_starts_with( $k, 'mannschaft-' ) ) {
			continue;
		}
		// Erst alles aus seiner Zeit, danach das Nächste davor oder danach.
		if ( $f['wir'] && ! $f['gast'] && $fern < 6 && ( 'spiel' === $f['art'] || count( $f['wer'] ) > 2 ) ) {
			$wahl[ $k ] = array( $fern ? 80 - 6 * $fern : 100, '' );
		} elseif ( in_array( $f['wo'], array( 'boekelberg', 'borussia-park' ), true ) && ( 'boekelberg' === $f['wo'] ? $von < 2005 : $bis > 2003 ) ) {
			$wahl[ $k ] = array( $fern ? 70 - min( 40, $fern < 6 ? 3 * $fern : 12 + $fern ) : 96, dct_lager_zuhause( $f['wo'] ) );
		}
	}
	return dct_lager_wahl( dct_lager_scharf( $wahl ), $e['id'] );
}

/** Ein kleines Foto kommt nur dran, wenn es kein ähnlich gutes in groß gibt. */
function dct_lager_scharf( $wahl ) {
	foreach ( $wahl as $k => $w ) {
		$wahl[ $k ][0] -= dct_lager()[ $k ]['b'] < ( dct_lager()[ $k ]['h'] > 1200 ? 560 : 600 ) ? 15 : 0;
	}
	return $wahl;
}

/** „ter Stegen“ wird am Anfang eines Satzes zu „Ter Stegen“. */
function dct_satzanfang( $text ) {
	return mb_strtoupper( mb_substr( $text, 0, 1 ) ) . mb_substr( $text, 1 );
}

/** Was vor diesem Foto steht: Liegt es nicht in seinen Jahren hier, sagt es das auch. */
function dct_lager_zur_zeit_wort( $e, $k ) {
	$von = $e['z'][0][0] ?? 0;
	$bis = $e['z'] ? end( $e['z'] )[1] ?? ( $e['j'] ? max( $e['j'] ) + 1 : $von ) : 0;
	return dct_lager_abstand( dct_lager()[ $k ], $von, $bis, $e ) ? 'Archivbild, nicht aus seiner Zeit in Gladbach.' : 'Archivbild aus seinen Jahren.';
}

/** Das Archivbild mit seiner Zeile darunter. Vorn steht, was es nicht ist, damit es niemand für ein Foto von diesem Tag hält. */
function dct_lager_figur( $wahl, $klasse, $davor, $danach = '', $form = 'halb-breit', $eilig = false, $link = '' ) {
	list( $k, $satz ) = $wahl;
	$f = dct_lager()[ $k ];
	return '<figure class="' . esc_attr( $klasse ) . '" style="--v:' . esc_attr( dct_foto_mass( $k, 1.25 ) ) . '">' . dct_lager_html( $f, $form, '', $eilig )
		. '<figcaption><span><b>' . esc_html( $davor ) . '</b> ' . esc_html( rtrim( $f['t'], '.' ) . '.' . ( $satz ? ' ' . $satz : '' ) . ( $danach ? ' ' . $danach : '' ) ) . ( $link ? ' ' . $link : '' ) . '</span> <small>' . dct_lager_nachweis( $f ) . '</small></figcaption></figure>';
}
