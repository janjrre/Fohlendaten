<?php
/**
 * Zusatzfelder für Beiträge: Kurztitel, Grafik, Fotos, Jahr und
 * mitlaufender Spielstand für die Geschichten "Aus der Kull".
 */
defined( 'ABSPATH' ) || exit;

function dct_felder() {
	return array(
		'fd_kurz'        => array( 'Überschrift', 'Kurz und mit der Aussage, zum Beispiel: Nach den Zahlen spielen Diks und Chiarodia. Er steht auch als Überschrift über dem Beitrag, der lange Titel gilt für Suchmaschinen. Leer = normaler Titel.' ),
		'fd_anreisser'   => array( 'Text auf der Startseite', 'Ein bis zwei Sätze. Leer = Auszug.' ),
		'fd_grafik'      => array( 'Grafik', 'namen Diks 59; Chiarodia 58; Sander 48 oder punkte 43 vergeben; 22 genutzt oder minuten 24 Wimmer; 94 Netzer oder verlauf (zeichnet die Werte je Spieltag von unten). Leer = verlauf, falls Werte da sind.' ),
		'fd_grafik_text' => array( 'Was die Grafik zeigt', 'Zum Beispiel: Gewonnene Zweikämpfe nach 14 Spieltagen.' ),
		'fd_quelle'      => array( 'Quelle der Grafiken', 'Zum Beispiel: OpenLigaDB, Stand 29. Dezember 2026.' ),
		'fd_zahl'        => array( 'Große Zahl', 'Endwert der Kurve oder Ergebnis, zum Beispiel 36 oder 12:0.' ),
		'fd_zahl_text'   => array( 'Was die Zahl zählt', 'Zum Beispiel: Gegentore nach 14 Spielen.' ),
		'fd_treppe'      => array( 'Werte', 'Je Spieltag, mit Leerzeichen getrennt: 3 4 5 4 2. Das Theme zählt sie zusammen. Mit = am Anfang gelten die Werte einzeln: =68 49 45. Für Tore mit Minute: 7:1 21:1 34:1.' ),
		'fd_treppe_2'    => array( 'Vergleichswerte', 'Optional, gleiche Schreibweise. Sie erscheinen gepunktet, zum Beispiel erwartete Punkte.' ),
		'fd_zahl_2'      => array( 'Zahl der Vergleichswerte', 'Optional, zum Beispiel 15,8.' ),
		'fd_zahl_2_text' => array( 'Was die Vergleichszahl zählt', 'Optional, zum Beispiel: Punkte nach Chancen.' ),
		'fd_achse'       => array( 'Beschriftung unten', 'Links und rechts, mit | getrennt: 1. Spieltag | 14. Spieltag.' ),
		'fd_linie'       => array( 'Vergleichslinie', 'Wert und Text mit | getrennt: 29 | So viele Gegentore hatte der Meister 1970.' ),
		'fd_bild'        => array( 'Große Zahl statt Foto', 'Nur ohne Foto: erscheint groß auf Grün, zum Beispiel 91.' ),
		'fd_foto'        => array( 'Foto', 'Nummer des Bildes in der Mediathek oder Kürzel aus dem Fotolager, wahlweise mit | und dem Bildausschnitt: 123 | 50% 30%. Danach sind möglich: | unten (die Unterkante des Bildes bleibt zu sehen) und | 70% 40% (eigener Ausschnitt für das Vorschaubild beim Teilen). Der Titel des Bildes in der Mediathek sagt, was zu sehen ist, Urheber und Lizenz gehören ins Feld „Beschriftung“. Beides steht im Beitrag unter dem Bild.' ),
		'fd_zitat'       => array( 'Großes Zitat', 'Ein Satz, der genau so in Anführungszeichen im Text steht, dann | und wer ihn gesagt hat. Er steht dann schon einmal groß, auf Wunsch vor einem bestimmten Absatz: | und dessen erste Wörter.' ),
		'fd_foto_2'      => array( 'Zweites Foto', 'Nummer und Bildunterschrift mit | getrennt. In Geschichten steht es nach dem ersten Absatz, in Datenchecks in der Mitte oder vor einem bestimmten Absatz: | und dessen erste Wörter.' ),
		'fd_foto_3'      => array( 'Drittes Foto', 'Nur für Datenchecks: Nummer, Bildunterschrift oder Ausschnitt (50% 30%) und die ersten Wörter des Absatzes, vor dem es stehen soll, mit | getrennt.' ),
		'fd_vergleich'   => array( 'Vergleich zum Schieben', 'Vier Zeilen: die Nummern der beiden Bilder mit | getrennt, ihre Beschriftung mit | getrennt (1951 | heute), die Bildunterschrift und die Textstelle, nach deren Absatz der Vergleich steht. Beide Bilder brauchen denselben Ausschnitt.' ),
		'fd_jahr'        => array( 'Jahr', 'Nur für „Aus der Kull“ und „Fans“. Fehlt es, nimmt das Theme die Jahreszahl am Anfang des Titels.' ),
		'fd_tag'         => array( 'Tag des Ereignisses', 'Nur für „Aus der Kull“ und „Fans“, in der Form 1971-04-03. An diesem Kalendertag erscheint die Geschichte in der Rubrik „An diesem Tag“.' ),
		'fd_gross'       => array( 'Große Kachel', 'Nur für „Aus der Kull“: ja zeigt die Geschichte auf der Startseite groß. Sonst ist es die neueste.' ),
		'fd_jahr_stil'   => array( 'Besonderheit', 'gestrichen: Das Ergebnis erscheint riesig und durchgestrichen im Text.' ),
		'fd_stand'       => array( 'Mitlaufender Spielstand', 'Erste Zeile: Gladbach : Inter | Bökelberg, 20. Oktober 1971. Danach je Zeile die Textstelle, ab der ein neuer Stand gilt, ein Pfeil und der Stand: Gladbach führte 2:1 => 2:1 | Beim Dosenwurf. Die Stelle muss wortgleich im Text stehen. Mit | gestrichen am Ende wird der Abschnitt grün und das Ergebnis durchgestrichen.' ),
		'fd_gegenstueck' => array( 'Gegenstück', 'Titelform (Slug) des Beitrags, der dazugehört: beim Datencheck die Geschichte, bei der Geschichte der Datencheck.' ),
	);
}

/**
 * Felder mit mehreren Zeilen.
 */
function dct_feld_mehrzeilig( $feld ) {
	return in_array( $feld, array( 'fd_stand', 'fd_vergleich' ), true );
}

add_action( 'init', function () {
	foreach ( array_keys( dct_felder() ) as $feld ) {
		register_post_meta( 'post', $feld, array(
			'type'              => 'string',
			'single'            => true,
			'default'           => '',
			'show_in_rest'      => true,
			'sanitize_callback' => dct_feld_mehrzeilig( $feld ) ? 'sanitize_textarea_field' : 'sanitize_text_field',
			'auth_callback'     => function ( $erlaubt, $schluessel, $post_id ) {
				return current_user_can( 'edit_post', $post_id );
			},
		) );
	}
} );

// Seite „Saison“: Titel und Sätze zu einzelnen Spielen, siehe dct_zettel_wort().
add_action( 'init', function () {
	register_post_meta( 'page', 'fd_spiele', array(
		'type'              => 'string',
		'single'            => true,
		'default'           => '',
		'show_in_rest'      => true,
		'sanitize_callback' => 'sanitize_textarea_field',
		'auth_callback'     => fn( $erlaubt, $schluessel, $post_id ) => current_user_can( 'edit_post', $post_id ),
	) );
} );

add_action( 'add_meta_boxes_post', function () {
	add_meta_box( 'dct-felder', 'Startseite, Grafik und Geschichte', 'dct_felder_box', 'post', 'normal', 'high' );
} );

function dct_felder_box( $post ) {
	wp_nonce_field( 'dct_felder', 'dct_felder_nonce' );
	echo '<p>Alle Felder sind freiwillig. Ohne sie zeigt das Theme Titel und Auszug.</p>';
	foreach ( dct_felder() as $feld => $text ) {
		$wert = get_post_meta( $post->ID, $feld, true );
		printf( '<p><label for="%1$s"><strong>%2$s</strong></label><br>', esc_attr( $feld ), esc_html( $text[0] ) );
		if ( dct_feld_mehrzeilig( $feld ) ) {
			printf( '<textarea class="widefat" rows="6" id="%1$s" name="%1$s">%2$s</textarea>', esc_attr( $feld ), esc_textarea( $wert ) );
		} else {
			printf( '<input type="text" class="widefat" id="%1$s" name="%1$s" value="%2$s">', esc_attr( $feld ), esc_attr( $wert ) );
		}
		printf( '<span class="description">%s</span></p>', esc_html( $text[1] ) );
	}
}

add_action( 'save_post_post', function ( $post_id ) {
	if ( ! isset( $_POST['dct_felder_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['dct_felder_nonce'] ), 'dct_felder' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	foreach ( array_keys( dct_felder() ) as $feld ) {
		if ( ! isset( $_POST[ $feld ] ) ) {
			continue;
		}
		$roh  = wp_unslash( $_POST[ $feld ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- direkt darunter
		$wert = dct_feld_mehrzeilig( $feld ) ? sanitize_textarea_field( $roh ) : sanitize_text_field( $roh );
		if ( $wert === '' ) {
			delete_post_meta( $post_id, $feld );
		} else {
			update_post_meta( $post_id, $feld, wp_slash( $wert ) );
		}
	}
} );

function dct_feld( $post, $name ) {
	$post = get_post( $post );
	$wert = $post ? trim( (string) get_post_meta( $post->ID, 'fd_' . $name, true ) ) : '';
	return ! str_contains( $wert, '[' ) || dct_offene_zeigen( $post ) ? $wert : dct_ohne_offene( $wert );
}

/**
 * Ein Feld der Form "links | rechts" als Liste mit fester Länge.
 */
function dct_feld_teile( $post, $name, $anzahl = 2 ) {
	return array_pad( array_map( 'trim', explode( '|', dct_feld( $post, $name ), $anzahl ) ), $anzahl, '' );
}

// Felder passwortgeschützter Beiträge nicht über die REST-Schnittstelle zeigen.
add_filter( 'rest_prepare_post', function ( $antwort, $post ) {
	if ( $post->post_password !== '' && ! current_user_can( 'edit_post', $post->ID ) ) {
		$daten = $antwort->get_data();
		foreach ( array_keys( dct_felder() ) as $feld ) {
			unset( $daten['meta'][ $feld ] );
		}
		$antwort->set_data( $daten );
	}
	return $antwort;
}, 10, 2 );
