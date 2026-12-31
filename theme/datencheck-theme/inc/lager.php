<?php
/**
 * Das Fotolager: freie Fotos zu Spielern, Spielen und Stadien. Bilder und Angaben liegen in eigenen kleinen Plugins („Fohlendaten Fotos“),
 * damit eine neue Fassung des Themes nicht jedes Mal alle Bilder mitbringt. Fehlen sie, zeigt die Website nur die Fotos aus der Mediathek.
 *
 * Ein Eintrag in fotos.json: t (Bildunterschrift ohne Punkt), a (Bildbeschreibung), u (Urheber), l (Lizenz), q (Seite mit dem Original), b und h (Maße der
 * großen Datei), wer (Kürzel aus gladbacher.json), tr (Trainer mit vollem Namen), tag („2022-05-08“, „2022-05“ oder „2022“), art (spieler, spiel, stadion, fans),
 * wo (Kürzel des Stadions), wir (zeigt Gladbach), x (Ausschnitt des Originals), g (dazu gibt es ein kleines quadratisches Porträt, Endung „-160.webp“).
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

/** Alle Fotos im Lager: Kürzel => Eintrag mit url (Adresse ohne „-640.webp“) und jahr. */
function dct_lager() {
	static $aus = null;
	if ( null === $aus ) {
		$aus = array();
		foreach ( apply_filters( 'dct_fotolager', array() ) as $ordner => $url ) {
			$datei = $ordner . 'fotos.json';
			foreach ( is_readable( $datei ) ? (array) wp_json_file_decode( $datei, array( 'associative' => true ) ) : array() as $id => $f ) {
				$f         += array( 't' => '', 'a' => '', 'u' => '', 'l' => '', 'q' => '', 'b' => 0, 'h' => 0, 'wer' => array(), 'tr' => '', 'tag' => '', 'art' => 'spieler', 'wo' => '', 'wir' => false, 'x' => false, 'g' => false );
				$f['jahr']  = (int) $f['tag'];
				$f['url']   = $url . 'bilder/' . $id;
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
	$satz  = $f['url'] . "-640.webp {$klein}w" . ( $f['b'] > 640 ? ', ' . $f['url'] . '-1280.webp ' . $f['b'] . 'w' : '' );
	return '<img src="' . esc_url( $f['url'] . ( $f['b'] > 640 ? '-1280' : '-640' ) . '.webp' ) . '"' . ( $f['b'] > 640 ? ' srcset="' . esc_attr( $satz ) . '" sizes="' . esc_attr( str_contains( $form, '(' ) ? $form : dct_foto_sizes( $form, 'text' === $form ? 1 : $f['b'] / max( 1, $f['h'] ) / 1.6 ) ) . '"' : '' )
		. ' width="' . (int) $f['b'] . '" height="' . (int) $f['h'] . '" alt="' . esc_attr( $f['a'] ) . '"' . ( preg_match( '/^\d{1,3}% \d{1,3}%$/', $ausschnitt ) ? ' style="--ausschnitt:' . esc_attr( $ausschnitt ) . '"' : '' )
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
		return dct_lager_fern( $f['jahr'], $von, $bis ) + ( $f['wir'] ? 0 : 8 ) + 6 * ( count( $f['wer'] ) - 1 );
	};
	usort( $nach[ $id ], fn( $a, $b ) => array( $rang( $a ), $a ) <=> array( $rang( $b ), $b ) );
	return $nach[ $id ];
}

/** Das kleine Porträt eines Spielers als Bild ohne eigene Beschreibung, sein Name steht immer daneben. Ohne Porträt leer. */
function dct_lager_gesicht( $id, $klasse = 'gesicht' ) {
	foreach ( dct_lager_von( $id ) as $k ) {
		$f = dct_lager()[ $k ];
		if ( $f['g'] ) {
			return '<img class="' . esc_attr( $klasse ) . '" src="' . esc_url( $f['url'] . '-160.webp' ) . '" width="160" height="160" alt="" loading="lazy" decoding="async">';
		}
	}
	return '';
}

/** Dasselbe zum Namen eines Torschützen, etwa „Nielsen, P.“. */
function dct_lager_gesicht_wer( $wer ) {
	$id = dct_gladbacher_schuetzen()[ $wer ] ?? '';
	return $id ? dct_lager_gesicht( $id ) : '';
}

/** Das Foto eines Trainers, das seiner Amtszeit am nächsten kommt, 0 ohne. */
function dct_lager_trainer( $name, $von, $bis ) {
	$da = array_filter( dct_lager(), fn( $f ) => $name === $f['tr'] );
	uasort( $da, fn( $a, $b ) => dct_lager_fern( $a['jahr'], $von, $bis ) + 6 * count( $a['wer'] ) <=> dct_lager_fern( $b['jahr'], $von, $bis ) + 6 * count( $b['wer'] ) );
	return array_key_first( $da ) ?? 0;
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
				// Der Satz nennt den Torschützen, dann muss man ihn auf dem Bild auch erkennen.
				if ( $fern < 16 && count( $f['wer'] ) < 3 ) {
					$dazu( $k, 100 - 3 * $fern + 6 * count( $wann ) - ( $f['wir'] ? 0 : 12 ), dct_gladbacher_nach( $e ) . ' traf in diesem Spiel in der ' . dct_aufzaehlung( $wann ) . ' Minute.' );
				}
			}
		}
	}
	$gegner  = dct_archiv_verein( $z['gegner'] ) ?: $z['gegner'];
	$trainer = '';
	$tag     = (int) wp_date( 'Ymd', $z['zeit'] );
	foreach ( dct_trainer_liste() as $t ) {
		$trainer = $t[2] <= $tag && ( ! $t[3] || $t[3] >= $tag ) ? $t[0] : $trainer;
	}
	// Grenzen sind Jahre oder, wenn ein Verein mitten im Jahr umzog, Tage (JJJJMMTT).
	$dort   = fn( $wer ) => array_filter( dct_lager_stadien()[ $wer ] ?? array(), fn( $o ) => ( $o[1] > 9999 ? $tag : $jahr ) >= $o[1] && ( $o[2] > 9999 ? $tag : $jahr ) <= $o[2] );
	$daheim = array_column( dct_lager_stadien()['Gladbach'] ?? array(), 0 );
	$orte   = array_map( fn( $o ) => array( $o[0], 84, $z['heim'] ? dct_lager_zuhause( $o[0] ) : 'Hier ' . ( 'Stuttgarter Kickers' === $gegner ? 'spielten' : ( 2100 === $o[2] ? 'spielt' : 'spielte' ) ) . ' ' . preg_replace( '/^den /', 'der ', dct_gegner_den( $gegner ) ) . ( 2100 === $o[2] ? '' : ' damals' ) . ' zu Hause.' ), ! empty( $z['neutral'] ) ? array() : $dort( $z['heim'] ? 'Gladbach' : $gegner ) );
	// Aus vielen Orten gibt es kein freies Foto. Dann zeigt die Seite Gladbachs Stadion in dieser Zeit.
	$dahin  = dct_lager_stadien()['neutral'][ $tag ] ?? '';
	if ( $dahin ) {
		$orte[] = array( $dahin, 108, false !== strpos( (string) $z['runde'], 'inale' ) && false === strpos( (string) $z['runde'], 'lfinale' ) ? 'In diesem Stadion wurde das Finale gespielt.' : 'In diesem Stadion wurde gespielt.' );
	}
	$orte   = array_merge( $orte, $z['heim'] ? array() : array_map( fn( $o ) => array( $o[0], 50, dct_lager_zuhause( $o[0] ) ), $dort( 'Gladbach' ) ) );
	foreach ( dct_lager() as $k => $f ) {
		$fern = $f['jahr'] ? abs( $f['jahr'] - $jahr ) : 40;
		if ( $f['wir'] && ( 'spiel' === $f['art'] || count( $f['wer'] ) > 3 ) && $fern < 3 ) {
			// Der leere Bökelberg passt nicht zum Spiel in Rostock, da ist das Stadion dort besser.
			$dazu( $k, 96 - 10 * $fern - ( $f['wo'] && in_array( $f['wo'], $daheim, true ) !== (bool) $z['heim'] ? 24 : 0 ), 'So sah Gladbach in diesen Jahren aus.' );
		}
		if ( $trainer && $trainer === $f['tr'] && $fern < 12 ) {
			$dazu( $k, 78 - 3 * $fern, $trainer . ( $z['zeit'] > time() ? ' ist' : ' war an diesem Tag' ) . ' Gladbachs Trainer.' );
		}
		foreach ( $f['wo'] ? $orte : array() as $o ) {
			if ( $o[0] === $f['wo'] ) {
				$dazu( $k, $o[1] - min( 24, $fern / 2 ), $o[2] );
			}
		}
	}
	return dct_lager_wahl( $wahl, dct_zettel_kurz( $z ) . $z['jahr'] );
}

/** Was der Satz zu einem Foto von Gladbachs Stadion sagt. */
function dct_lager_zuhause( $wo ) {
	return 'boekelberg' === $wo ? 'Der Bökelberg war bis 2004 Gladbachs Stadion.' : 'Hier spielt Gladbach seit 2004.';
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
		$fern = dct_lager_fern( $f['jahr'], $von, $bis );
		if ( $f['wir'] && $fern < 6 && ( 'spiel' === $f['art'] || count( $f['wer'] ) > 2 ) ) {
			$wahl[ $k ] = array( 100 - 9 * $fern, '' );
		} elseif ( in_array( $f['wo'], array( 'boekelberg', 'borussia-park' ), true ) && ( 'boekelberg' === $f['wo'] ? $von < 2005 : $bis > 2003 ) ) {
			$wahl[ $k ] = array( 82 - min( 40, $fern ), dct_lager_zuhause( $f['wo'] ) );
		}
	}
	return dct_lager_wahl( $wahl, $e['id'] );
}

/** Das Archivbild mit seiner Zeile darunter. Vorn steht, was es nicht ist, damit es niemand für ein Foto von diesem Tag hält. */
function dct_lager_figur( $wahl, $klasse, $davor, $danach = '', $form = 'halb-breit', $eilig = false ) {
	list( $k, $satz ) = $wahl;
	$f = dct_lager()[ $k ];
	return '<figure class="' . esc_attr( $klasse ) . '" style="--v:' . esc_attr( dct_foto_mass( $k, 1.25 ) ) . '">' . dct_lager_html( $f, $form, '', $eilig )
		. '<figcaption><span><b>' . esc_html( $davor ) . '</b> ' . esc_html( rtrim( $f['t'], '.' ) . '.' . ( $satz ? ' ' . $satz : '' ) . ( $danach ? ' ' . $danach : '' ) ) . '</span> <small>' . dct_lager_nachweis( $f ) . '</small></figcaption></figure>';
}
