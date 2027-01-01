<?php
/**
 * Seite „Transfers und Gerüchte“ (slug transfers): Jeder Name steht mit Einschätzung, Begründung und Quellen im Feld fd_transfers.
 * Ein neuer Stand braucht deshalb keine neue Fassung des Themes.
 *
 * Aufbau des Felds: oben der Kopf der Seite, danach je Spieler ein Abschnitt, der mit „== Name“ beginnt. Eine Angabe je Zeile, „schlüssel: Text“.
 * dafür, dagegen, lage, verlauf und quelle dürfen mehrmals vorkommen.
 *
 *   stand: 2027-01-06 17:30
 *   fazit: Ein Satz, der oben groß steht.
 *   satz: Ein Satz darunter.
 *   lagetitel: Überschrift zur Ausgangslage
 *   lage: Ein Absatz zur Ausgangslage.
 *   quelle: 2027-01-05 | Medium | https://… | was dort steht
 *
 *   == Vorname Nachname
 *   art: gerücht          (oder: bestätigt, erledigt)
 *   richtung: kommt       (oder: geht)
 *   stufe: 5              (1 bis 5, siehe DCT_STUFEN)
 *   kurz: Nachname        (nur, wenn das letzte Wort des Namens nicht reicht)
 *   geboren: 2003-01-31   (setzt in „wer“ das Alter von heute für {alter} ein)
 *   wer: Innenverteidiger, {alter}, Verein
 *   worum: Was berichtet wird.
 *   dafür: Ein Grund.
 *   dagegen: Ein Grund.
 *   verlauf: 2026-12-30 | 5 | warum so eingeschätzt
 *   quelle: 2026-12-30 | Medium | https://… | was dort steht
 *   beitrag: kurzname-des-beitrags
 */
defined( 'ABSPATH' ) || exit;

/**
 * Die fünf Stufen: Name, wie viele von zehn solchen Wechseln klappen müssten, woran man die Stufe erkennt.
 */
const DCT_STUFEN = array(
	5 => array( 'fast sicher', 'etwa 9 von 10', 'Mindestens zwei Redaktionen melden aus eigener Recherche: Der Spieler ist sich mit dem neuen Verein im Grundsatz einig, und die Vereine klären nur noch Einzelheiten. Es fehlt die Unterschrift.' ),
	4 => array( 'wahrscheinlich', 'etwa 7 von 10', 'Die Vereine verhandeln. Das berichten zwei Redaktionen unabhängig voneinander, oder ein Beteiligter sagt es selbst.' ),
	3 => array( 'offen', 'etwa 5 von 10', 'Einer der Beteiligten will den Wechsel, und das ist belegt. Eine wichtige Frage ist noch ungeklärt, zum Beispiel der Preis oder der neue Verein.' ),
	2 => array( 'eher nicht', 'etwa 3 von 10', 'Eine Redaktion berichtet aus eigener Recherche, aber etwas Wichtiges spricht dagegen: der Preis, der Vertrag oder die Aussage eines Vereins.' ),
	1 => array( 'unwahrscheinlich', 'höchstens 1 von 10', 'Dahinter steht nur ein einzelnes Konto in sozialen Netzwerken oder eine Vermutung, jemand mit Einblick hat widersprochen, oder seit Wochen ist nichts Neues dazugekommen.' ),
);

/**
 * Zehn Felder, davon so viele voll, wie solche Wechsel klappen müssten: 9, 7, 5, 3 oder 1. Bestätigt sind alle zehn.
 * Derselbe Balken steht am Gerücht, in der Übersicht, auf der Startseite und bei der Erklärung.
 */
function dct_transfers_balken( $stufe, $fest = false ) {
	$n = $fest ? 10 : 2 * $stufe - 1;
	return '<span class="zehner" aria-hidden="true">' . str_repeat( '<i></i>', $n ) . str_repeat( '<u></u>', 10 - $n ) . '</span>';
}

add_action( 'init', function () {
	register_post_meta( 'page', 'fd_transfers', array(
		'type'              => 'string',
		'single'            => true,
		'default'           => '',
		'show_in_rest'      => true,
		// sanitize_textarea_field löscht „%C3“ aus Adressen, deshalb hier nur Tags und Steuerzeichen.
		'sanitize_callback' => fn( $wert ) => trim( preg_replace( '/[^\P{C}\n\x{AD}]/u', '', str_replace( array( "\r\n", "\r", "\t" ), array( "\n", "\n", ' ' ), wp_strip_all_tags( wp_check_invalid_utf8( (string) $wert ) ) ) ) ?? '' ),
		'auth_callback'     => fn( $erlaubt, $schluessel, $post_id ) => current_user_can( 'edit_post', $post_id ),
	) );
} );

/**
 * Liest das Feld. Ergibt array( 'stand', 'fazit', 'satz', 'lage', 'quelle', 'liste' ), Spieler nach Stufe sortiert.
 * Ein Gerücht ohne Quelle mit Adresse oder ohne Stufe fehlt auf der Seite: Ohne Quelle erscheint hier nichts.
 */
function dct_transfers( $post ) {
	$kopf   = array( 'stand' => '', 'fazit' => '', 'satz' => '', 'lagetitel' => '', 'lage' => array(), 'quelle' => array() );
	$leer   = array( 'name' => '', 'kurz' => '', 'art' => '', 'richtung' => '', 'stufe' => 0, 'geboren' => '', 'wer' => '', 'worum' => array(), 'dafuer' => array(), 'dagegen' => array(), 'verlauf' => array(), 'quelle' => array(), 'beitrag' => '' );
	$liste  = array();
	$ziel   = &$kopf;
	$zeilen = preg_split( '/\R/u', dct_feld( $post, 'transfers' ), -1, PREG_SPLIT_NO_EMPTY );
	foreach ( $zeilen ? $zeilen : array() as $zeile ) {
		if ( preg_match( '/^==\s*(.+?)\s*=*$/u', trim( $zeile ), $m ) ) {
			unset( $ziel );
			$liste[] = array_merge( $leer, array( 'name' => $m[1], 'kurz' => preg_replace( '/^.*\s/u', '', $m[1] ) ) );
			$ziel    = &$liste[ array_key_last( $liste ) ];
			continue;
		}
		if ( ! preg_match( '/^\s*([\p{L}]+)\s*:\s*(\S.*?)\s*$/u', $zeile, $m ) ) {
			continue;
		}
		$k = strtr( mb_strtolower( $m[1] ), array( 'ü' => 'ue' ) );
		if ( 'quelle' === $k ) {
			$q = array_pad( array_map( 'trim', explode( '|', $m[2], 4 ) ), 4, '' );
			if ( dct_transfers_zeit( $q[0] ) && '' !== $q[1] && preg_match( '#^https?://#', $q[2] ) ) {
				$ziel['quelle'][] = array( 'tag' => $q[0], 'medium' => $q[1], 'url' => $q[2], 'text' => $q[3] );
			}
		} elseif ( 'verlauf' === $k && isset( $ziel['verlauf'] ) ) {
			$v = array_pad( array_map( 'trim', explode( '|', $m[2], 3 ) ), 3, '' );
			if ( dct_transfers_zeit( $v[0] ) && isset( DCT_STUFEN[ (int) $v[1] ] ) ) {
				$ziel['verlauf'][] = array( 'tag' => $v[0], 'stufe' => (int) $v[1], 'text' => $v[2] );
			}
		} elseif ( isset( $ziel[ $k ] ) ) {
			if ( is_array( $ziel[ $k ] ) ) {
				$ziel[ $k ][] = $m[2];
			} else {
				$ziel[ $k ] = 'stufe' === $k ? (int) $m[2] : ( in_array( $k, array( 'art', 'richtung' ), true ) ? mb_strtolower( $m[2] ) : $m[2] );
			}
		}
	}
	unset( $ziel );
	$liste = array_values( array_filter( $liste, fn( $e ) => $e['quelle'] && in_array( $e['richtung'], array( 'kommt', 'geht' ), true ) && ( in_array( $e['art'], array( 'bestätigt', 'erledigt' ), true ) || ( 'gerücht' === $e['art'] && isset( DCT_STUFEN[ $e['stufe'] ] ) ) ) ) );
	$ids   = array();
	foreach ( $liste as &$e ) {
		usort( $e['quelle'], fn( $a, $b ) => strcmp( $b['tag'], $a['tag'] ) );
		usort( $e['verlauf'], fn( $a, $b ) => strcmp( $a['tag'], $b['tag'] ) );
		if ( dct_transfers_zeit( $e['geboren'] ) ) {
			$e['wer'] = str_replace( '{alter}', (string) date_diff( date_create_immutable( $e['geboren'], wp_timezone() ), current_datetime() )->y, $e['wer'] );
		}
		$id           = sanitize_title( $e['name'] );
		$ids[ $id ]   = ( $ids[ $id ] ?? 0 ) + 1;
		$e['id']      = $id . ( $ids[ $id ] > 1 ? '-' . $ids[ $id ] : '' );
		$e['tendenz'] = dct_transfers_tendenz( $e, $kopf['stand'] );
	}
	unset( $e );
	usort( $liste, fn( $a, $b ) => $b['stufe'] <=> $a['stufe'] );
	return $kopf + array( 'liste' => $liste );
}

/**
 * „2026-12-30“ oder „2026-12-30 18:00“ in deutscher Zeit, sonst null.
 */
function dct_transfers_zeit( $text ) {
	if ( ! preg_match( '/^\d{4}-\d\d-\d\d(?: \d\d:\d\d)?$/', $text ) ) {
		return null;
	}
	$z = date_create_immutable( $text, wp_timezone() );
	return $z && str_starts_with( $z->format( 'Y-m-d H:i' ), $text ) ? $z->getTimestamp() : null;
}

// Für die Sitemap: Die Seite ändert sich über das Feld „fd_transfers“, dabei bleibt ihr Änderungsdatum stehen. Hier gilt der Stand aus dem Feld.
add_filter( 'dcw_seo_stand', fn( $zeit, $post = null ) => $post && 'page' === $post->post_type && 'transfers' === $post->post_name ? max( (int) $zeit, min( time(), (int) dct_transfers_zeit( dct_transfers( $post )['stand'] ) ) ) : $zeit, 10, 2 );

/**
 * Ist die Einschätzung in den drei Tagen vor dem Stand gestiegen (1) oder gefallen (-1)?
 */
function dct_transfers_tendenz( $e, $stand ) {
	$n = count( $e['verlauf'] );
	if ( 'gerücht' !== $e['art'] || $n < 2 || (int) dct_transfers_zeit( $stand ) - dct_transfers_zeit( $e['verlauf'][ $n - 1 ]['tag'] ) > 4 * DAY_IN_SECONDS ) {
		return 0;
	}
	return $e['verlauf'][ $n - 1 ]['stufe'] <=> $e['verlauf'][ $n - 2 ]['stufe'];
}

function dct_transfers_von( $t, $art, $richtung = '' ) {
	return array_values( array_filter( $t['liste'], fn( $e ) => $art === $e['art'] && ( '' === $richtung || $richtung === $e['richtung'] ) ) );
}

/**
 * Die Leiter: je Stufe die Namen, oben wer kommt, unten wer geht. Bestätigte Wechsel stehen ganz vorn.
 */
function dct_transfers_leiter( $t ) {
	$namen = function ( $liste, $richtung ) {
		$html = '';
		foreach ( $liste as $e ) {
			$html .= '<li><a href="#' . esc_attr( $e['id'] ) . '">' . esc_html( $e['kurz'] ) . ( $e['tendenz'] ? '<i aria-hidden="true">' . ( $e['tendenz'] > 0 ? '↑' : '↓' ) . '</i><span class="screen-reader-text"> (' . ( $e['tendenz'] > 0 ? 'zuletzt gestiegen' : 'zuletzt gefallen' ) . ')</span>' : '' ) . '</a></li>';
		}
		return $html ? '<ul class="leiter__' . $richtung . '" aria-label="' . ( 'kommt' === $richtung ? 'Kommt' : 'Geht' ) . '">' . $html . '</ul>' : '';
	};
	$spalten = array();
	$perfekt = dct_transfers_von( $t, 'bestätigt' );
	if ( $perfekt ) {
		$spalten[] = array( 'perfekt', $perfekt, dct_transfers_balken( 5, true ), 5 );
	}
	foreach ( DCT_STUFEN as $nr => $s ) {
		$spalten[] = array( $s[0], array_filter( dct_transfers_von( $t, 'gerücht' ), fn( $e ) => $nr === $e['stufe'] ), dct_transfers_balken( $nr ), $nr );
	}
	$html = '';
	$breit = array();
	foreach ( $spalten as list( $name, $liste, $balken, $nr ) ) {
		$viele   = count( $liste ) > 4;
		$breit[] = $viele ? 'minmax(0,2fr)' : 'minmax(0,1fr)';
		$html   .= '<li class="' . ( $liste ? 'stufe-' . $nr . '"' . ( $viele ? ' style="--b:2"' : '' ) : 'ist-leer"' ) . '><p>' . esc_html( dct_satzanfang( $name ) ) . $balken . '</p>'
			. $namen( array_filter( $liste, fn( $e ) => 'kommt' === $e['richtung'] ), 'kommt' )
			. $namen( array_filter( $liste, fn( $e ) => 'geht' === $e['richtung'] ), 'geht' )
			. ( $liste ? '' : '<span class="leiter__leer">niemand</span>' ) . '</li>';
	}
	return '<div class="leiter"><div class="leiter__legende"><p aria-hidden="true"><span class="ist-kommt">kommt</span> <span class="ist-geht">geht</span></p><a href="#t-regeln">So schätzen wir ein</a></div><ol aria-label="Wie sicher ist ein Wechsel?" style="--spalten:' . implode( ' ', $breit ) . '">' . $html . '</ol></div>';
}

/**
 * Quellen, die neueste zuerst: Tag, Medium mit Link und was dort steht.
 */
function dct_transfers_quellen( $quellen ) {
	$html = '';
	foreach ( $quellen as $q ) {
		$html .= '<li><time datetime="' . esc_attr( substr( $q['tag'], 0, 10 ) ) . '">' . esc_html( wp_date( 'j.n.', dct_transfers_zeit( $q['tag'] ) ) ) . '</time><p><a href="' . esc_url( $q['url'] ) . '">' . esc_html( $q['medium'] ) . '</a>' . ( '' === $q['text'] ? '' : ' ' . esc_html( $q['text'] ) ) . '</p></li>';
	}
	return $html ? '<ul class="belege">' . $html . '</ul>' : '';
}

/**
 * Der Verlauf in Worten, sobald sich die Einschätzung einmal geändert hat.
 */
function dct_transfers_verlauf( $e ) {
	if ( count( $e['verlauf'] ) < 2 ) {
		return '';
	}
	$html = '';
	foreach ( $e['verlauf'] as $v ) {
		$html .= '<li><b>' . esc_html( DCT_STUFEN[ $v['stufe'] ][0] ) . '</b> seit ' . esc_html( wp_date( 'j. F', dct_transfers_zeit( $v['tag'] ) ) ) . ( '' === $v['text'] ? '' : ': ' . esc_html( $v['text'] ) ) . '</li>';
	}
	return '<div class="geruecht__verlauf"><h4>Unsere Einschätzung bisher</h4><ol>' . $html . '</ol></div>';
}

/** Der Spieler aus unserem Kader, um den es geht, sonst null. Zugänge haben hier noch keine Seite. */
function dct_transfers_unser( $e ) {
	return 'geht' === $e['richtung'] ? current( array_filter( dct_spieler_alle(), fn( $s ) => $s['name'] === $e['name'] && dct_spieler_url( $s['id'] ) ) ) ?: null : null;
}

/**
 * Ein Eintrag mit Einschätzung, Gründen und Quellen. Offen stehen sie nur bei „fast sicher“ und „wahrscheinlich“, sonst wird die Seite am Handy endlos.
 */
function dct_transfers_eintrag( $e ) {
	$war     = array( $e['name'] => true ); // Jeder andere Gladbacher führt einmal zu seiner Seite.
	$satz    = function ( $text ) use ( &$war ) {
		return dct_namen_absatz( esc_html( $text ), $war );
	};
	$worum   = array_map( $satz, $e['worum'] );
	$liste   = fn( $titel, $art, $gruende ) => $gruende ? '<div class="ist-' . $art . '"><h4>' . $titel . '</h4><ul><li>' . implode( '</li><li>', array_map( $satz, $gruende ) ) . '</li></ul></div>' : '';
	$gruende = $liste( 'Dafür spricht', 'dafuer', $e['dafuer'] ) . $liste( 'Dagegen spricht', 'dagegen', $e['dagegen'] );
	$klein   = 'gerücht' === $e['art'] && 1 === $e['stufe'];
	$belege  = ( $gruende ? '<div class="geruecht__gruende">' . $gruende . '</div>' : '' ) . dct_transfers_verlauf( $e ) . '<h4>' . ( count( $e['quelle'] ) > 1 ? 'Quellen' : 'Quelle' ) . '</h4>' . dct_transfers_quellen( $e['quelle'] );
	if ( 'gerücht' === $e['art'] && $e['stufe'] < 4 ) {
		$belege = '<details><summary>' . ( $gruende ? 'Gründe und Quellen' : 'Quellen' ) . '<span class="screen-reader-text"> zu ' . esc_html( $e['name'] ) . '</span></summary><div>' . $belege . '</div></details>';
	}
	$stufe   = '';
	if ( 'gerücht' === $e['art'] ) {
		$stufe = '<p class="screen-reader-text">Unsere Einschätzung: ' . esc_html( DCT_STUFEN[ $e['stufe'] ][0] ) . '</p>';
	} elseif ( 'bestätigt' === $e['art'] ) {
		$stufe = '<p class="geruecht__stufe"><span class="geruecht__marke ist-fest">Bestätigt</span></p>';
	}
	$beitrag = $e['beitrag'] ? get_page_by_path( $e['beitrag'], OBJECT, 'post' ) : null;
	// Wer bei uns spielt, steht mit Porträt da und führt zu seinem Profil.
	$s    = dct_transfers_unser( $e );
	$name = $s ? '<a href="' . esc_url( dct_spieler_url( $s['id'] ) ) . '">' . esc_html( $e['name'] ) . '</a>' : esc_html( $e['name'] );
	$bild = $s ? dct_suche_gesicht( dct_lager_gesicht( dct_spieler_gladbacher( $s['id'] ) ), dct_spieler_nachname( $s ) ) : '';
	return '<article class="geruecht geruecht--' . esc_attr( $e['richtung'] ) . ( $klein ? ' ist-klein' : '' ) . '" id="' . esc_attr( $e['id'] ) . '"><div class="geruecht__kopf' . ( $bild ? ' hat-gesicht' : '' ) . '">' . $bild . '<h3>' . $name . '</h3>' . ( $e['wer'] ? '<p class="geruecht__wer">' . esc_html( $e['wer'] ) . '</p>' : '' ) . $stufe . '</div><div class="geruecht__text">'
		. ( $worum ? '<p>' . implode( '</p><p>', $worum ) . '</p>' : '' )
		. ( $beitrag && 'publish' === get_post_status( $beitrag ) ? '<p><a class="pfeil" href="' . esc_url( get_permalink( $beitrag ) ) . '">' . esc_html( get_the_title( $beitrag ) ) . '</a></p>' : '' )
		. $belege . '</div></article>';
}

/**
 * Was eine Richtung bringt: Bestätigtes zuerst, dann die Gerüchte nach Stufe. Name, Balken und Bedeutung einer Stufe stehen nur einmal darüber.
 */
function dct_transfers_eintraege( $liste ) {
	$html  = '';
	$stufe = array();
	foreach ( $liste as $e ) {
		if ( 'gerücht' === $e['art'] ) {
			$stufe[ $e['stufe'] ][] = dct_transfers_eintrag( $e );
		} else {
			$html .= dct_transfers_eintrag( $e );
		}
	}
	krsort( $stufe );
	foreach ( $stufe as $nr => $eintraege ) {
		$html .= '<div class="geruechte geruecht--' . esc_attr( $liste[0]['richtung'] ) . '"><p class="geruechte__kopf"><b>' . esc_html( dct_satzanfang( DCT_STUFEN[ $nr ][0] ) ) . '</b>' . dct_transfers_balken( $nr ) . '<span>Hier ' . ( 1 === $nr ? 'klappt ' : 'klappen ' ) . esc_html( DCT_STUFEN[ $nr ][1] ) . ' Wechseln.</span></p>' . implode( '', $eintraege ) . '</div>';
	}
	return $html;
}

/**
 * Für einen Hinweis an anderer Stelle: array( Stand als Zeit, Zahl der Gerüchte, der Eintrag ganz oben, die ersten drei, Adresse ) oder null.
 */
function dct_transfers_kurz() {
	$seite = dct_seite( 'transfers' );
	if ( ! $seite || 'publish' !== get_post_status( $seite ) ) {
		return null;
	}
	$t        = dct_transfers( $seite );
	$geruecht = dct_transfers_von( $t, 'gerücht' );
	$fest     = dct_transfers_von( $t, 'bestätigt' );
	return $t['liste'] ? array( 'stand' => dct_transfers_zeit( $t['stand'] ), 'geruechte' => count( $geruecht ), 'oben' => $fest[0] ?? $geruecht[0] ?? null, 'vorn' => array_slice( array_merge( $fest, $geruecht ), 0, 3 ), 'fazit' => $t['fazit'], 'url' => get_permalink( $seite ) ) : null;
}

/**
 * Der Hinweis unter dem nächsten Spiel auf der Startseite: das Fazit und die drei Namen, die am weitesten sind.
 * Ist der Stand älter als zehn Tage, verschwindet er von selbst.
 */
function dct_transfers_hinweis() {
	$t = dct_transfers_kurz();
	if ( ! $t || ! $t['stand'] || $t['stand'] < time() - 10 * DAY_IN_SECONDS ) {
		return '';
	}
	$html = '';
	foreach ( $t['vorn'] as $e ) {
		$fest  = 'bestätigt' === $e['art'];
		$html .= '<li class="geruecht--' . esc_attr( $e['richtung'] ) . '"><a href="' . esc_url( $t['url'] . '#' . $e['id'] ) . '">' . esc_html( $e['kurz'] ) . '</a><span>' . esc_html( ( 'kommt' === $e['richtung'] ? 'Zugang: ' : 'Abgang: ' ) . ( $fest ? 'bestätigt' : DCT_STUFEN[ $e['stufe'] ][0] ) ) . '</span>'
			. dct_transfers_balken( (int) $e['stufe'], $fest ) . '</li>';
	}
	return '<section class="markt" aria-labelledby="markt-titel"><div class="markt__innen"><div><p class="rubrik">Transfers</p><h2 class="ueberschrift" id="markt-titel"><a href="' . esc_url( $t['url'] ) . '">' . esc_html( $t['fazit'] ? rtrim( $t['fazit'], '.' ) : 'Wer kommt, wer geht?' ) . '</a></h2>'
		. '<p><a class="pfeil" href="' . esc_url( $t['url'] ) . '">' . esc_html( $t['geruechte'] > 1 ? 'Alle ' . $t['geruechte'] . ' Gerüchte mit Quellen' : 'Alle Namen mit Quellen' ) . '</a></p></div><div><ul>' . $html . '</ul><p class="klein">Je voller der Balken, desto wahrscheinlicher der Wechsel. So schätzen wir es ein.</p></div></div></section>';
}

/**
 * Für die Kachel: wie viele Namen auf welcher Stufe stehen, links „fast sicher“. Feld 160 mal 90, über der Linie wer kommt, darunter wer geht.
 */
function dct_transfers_silhouette() {
	$seite = dct_seite( 'transfers' );
	$zahl  = array();
	$svg   = '';
	foreach ( $seite ? dct_transfers_von( dct_transfers( $seite ), 'gerücht' ) : array() as $e ) {
		$oben            = 'kommt' === $e['richtung'];
		$fach            = $e['richtung'] . $e['stufe'];
		$zahl[ $fach ] = ( $zahl[ $fach ] ?? 0 ) + 1;
		if ( $zahl[ $fach ] < 5 ) {
			$svg .= '<rect class="ist-' . ( $oben ? 'weiss' : 'schwarz' ) . '" x="' . ( 5 - $e['stufe'] ) * 32.5 . '" y="' . ( $oben ? 44 - $zahl[ $fach ] * 11 : 37 + $zahl[ $fach ] * 11 ) . '" width="30" height="9"/>';
		}
	}
	return $svg . '<path class="linie duenn" d="M0 45H160"/>';
}
