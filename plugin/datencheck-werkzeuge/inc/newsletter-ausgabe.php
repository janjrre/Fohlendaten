<?php
defined( 'ABSPATH' ) || exit;

/**
 * Die Ausgabe unter Beiträge → Newsletter: nimmt die neuen Beiträge, zeigt die fertige Mail und verschickt sie auf Knopfdruck
 * über das eigene Postfach, sofort oder zu einem Termin (newsletter-versand.php). Von selbst geht nie eine Ausgabe raus.
 * Ist Brevo der Versandweg, legt sie die Mail dort nur als Entwurf ab, und verschickt wird bei Brevo von Hand.
 *
 * Nicht hinein kommen: Entwürfe, geplante und geschützte Beiträge, Gerüchte und Beiträge, in denen noch
 * ein Platzhalter in eckigen Klammern steht.
 */

function dcw_nl_ausgabe() {
	$a = get_option( 'dcw_nl_ausgabe', array() );
	return wp_parse_args( is_array( $a ) ? $a : array(), array(
		'seit'      => '',    // Beiträge ab diesem Tag, JJJJ-MM-TT.
		'beitraege' => null,  // Gewählte Beiträge. null: noch nichts gewählt, dann alle erlaubten.
		'erster'    => 0,
		'betreff'   => '',
		'vorschau'  => '',
		'gruss'     => 'Hallo! Das ist neu auf Fohlendaten.',
		'zahl'      => '',
		'zahl_text' => '',
		'zahl_quelle' => '',
		'kampagne'  => 0,     // Nummer des Entwurfs bei Brevo.
		'abgelegt'  => 0,     // Wann er dort zuletzt abgelegt wurde.
		'letzte'    => '',    // Tag, an dem die Ausgabe davor abgelegt oder verschickt wurde.
		'schon'     => array(), // Beiträge aus früheren Ausgaben. Sie sind nicht von selbst angehakt.
	) );
}

/** Ab welchem Tag Beiträge zählen: seit der letzten Ausgabe, höchstens aber zwei Wochen zurück. */
function dcw_nl_ausgabe_seit( $a ) {
	if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $a['seit'] ) ) {
		return $a['seit'];
	}
	$woche = wp_date( 'Y-m-d', time() - WEEK_IN_SECONDS );
	$zwei  = wp_date( 'Y-m-d', time() - 2 * WEEK_IN_SECONDS );
	return $a['letzte'] !== '' && $a['letzte'] < $woche ? max( $a['letzte'], $zwei ) : $woche;
}

/** Alle Texte aus den Angaben der Blöcke, denn die Datencheck-Blöcke tragen ihren Text dort und nicht im HTML. */
function dcw_nl_blocktexte( $bloecke ) {
	$text = '';
	foreach ( $bloecke as $b ) {
		$angaben = (array) ( $b['attrs'] ?? array() );
		array_walk_recursive( $angaben, function ( $wert ) use ( &$text ) {
			$text .= is_string( $wert ) ? ' ' . $wert : '';
		} );
		$text .= dcw_nl_blocktexte( $b['innerBlocks'] ?? array() );
	}
	return $text;
}

/** Warum ein Beitrag nicht in den Newsletter darf, sonst ein leerer Text. */
function dcw_nl_hindernis( $post ) {
	$post = get_post( $post );
	if ( ! $post || $post->post_type !== 'post' || $post->post_status !== 'publish' ) {
		return 'nicht veröffentlicht';
	}
	if ( $post->post_password !== '' ) {
		return 'mit einem Passwort geschützt';
	}
	$worte = array_merge( array( $post->post_title, $post->post_name ), wp_get_post_terms( $post->ID, array( 'category', 'post_tag' ), array( 'fields' => 'names' ) ) );
	if ( preg_match( '/ger(ü|ue)cht/iu', implode( ' ', $worte ) ) ) {
		return 'ein Gerücht';
	}
	$text = wp_strip_all_tags( strip_shortcodes( $post->post_title . ' ' . $post->post_excerpt . ' ' . get_post_meta( $post->ID, 'dcw_beschreibung', true ) . ' ' . $post->post_content ) ) . dcw_nl_blocktexte( parse_blocks( $post->post_content ) );
	// „[…]“ und „[sic]“ gehören in Zitate und sind keine Platzhalter.
	if ( preg_match( '/\[(?!\s*(…|\.{3}|sic)\s*\])[^\[\]]{2,}\]/iu', $text ) ) {
		return 'noch ein Platzhalter in eckigen Klammern im Text';
	}
	return '';
}

/** Die neuen Beiträge, neueste zuerst: array( Post, Hindernis ). */
function dcw_nl_kandidaten( $a ) {
	$posts = get_posts( array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => 40,
		'orderby'        => 'date',
		'order'          => 'DESC',
		'date_query'     => array( array( 'after' => dcw_nl_ausgabe_seit( $a ) . ' 00:00:00', 'inclusive' => true ) ),
	) );
	return array_map( fn( $p ) => array( $p, dcw_nl_hindernis( $p ) ), $posts );
}

/** Die gewählten Beiträge in der Reihenfolge der Mail. Vorn steht der ausgesuchte, sonst der neueste Datencheck. */
function dcw_nl_auswahl( $a ) {
	$da = array();
	foreach ( dcw_nl_kandidaten( $a ) as list( $p, $hindernis ) ) {
		if ( $hindernis === '' && ( $a['beitraege'] === null ? ! in_array( $p->ID, (array) $a['schon'], true ) : in_array( $p->ID, array_map( 'intval', (array) $a['beitraege'] ), true ) ) ) {
			$da[ $p->ID ] = $p;
		}
	}
	$vorn = isset( $da[ (int) $a['erster'] ] ) ? (int) $a['erster'] : 0;
	foreach ( $vorn ? array() : $da as $id => $p ) {
		if ( dcw_ist_langformat( $p ) ) {
			$vorn = $id;
			break;
		}
	}
	return $vorn ? array( $vorn => $da[ $vorn ] ) + $da : $da;
}

/** Das nächste Spiel aus Einstellungen → Spieltag, wenn es beim Verschicken ($wann, 0 heißt jetzt) noch nicht angepfiffen ist. */
function dcw_nl_spiel( $wann = 0 ) {
	$d       = dcw_spieltag_daten();
	$anstoss = $d['gegner'] !== '' && $d['anstoss'] !== '' ? date_create_immutable( $d['anstoss'], wp_timezone() ) : false;
	if ( ! $anstoss || $anstoss->getTimestamp() <= max( time(), $wann ) ) {
		return null;
	}
	// Den Vorbericht nur verlinken, wenn ihn schon alle lesen können.
	$bericht = $d['link'] !== '' ? url_to_postid( $d['link'] ) : 0;
	return array(
		'paarung' => $d['ort'] === 'heim' ? 'Gladbach – ' . $d['gegner'] : $d['gegner'] . ' – Gladbach',
		'wann'    => wp_date( 'l, j. F, H:i', $anstoss->getTimestamp() ) . ' Uhr',
		'was'     => trim( $d['wettbewerb'] . ( $d['runde'] !== '' ? ', ' . $d['runde'] : '' ) ),
		'link'    => $bericht && dcw_nl_hindernis( $bericht ) === '' ? dcw_nl_mail_link( $bericht ) : '',
	);
}

/** Link zu einem Beitrag. Der Zusatz ist in jeder Mail gleich: Der Besucherzähler sieht, dass ein Besuch vom Newsletter kommt, aber nicht, von wem. */
function dcw_nl_mail_link( $beitrag ) {
	return add_query_arg( 'utm_source', 'newsletter', get_permalink( $beitrag ) );
}

/** Alles, was in der Mail steht. $wann: Zeitpunkt des Versands, 0 heißt jetzt. */
function dcw_nl_ausgabe_inhalt( $a, $wann = 0 ) {
	$beitraege = array();
	foreach ( dcw_nl_auswahl( $a ) as $p ) {
		$beitraege[] = array(
			'label' => dcw_format_label( $p ),
			'titel' => dcw_seo_text( get_the_title( $p ) ),
			'text'  => dcw_seo_beschreibung( $p ),
			'link'  => dcw_nl_mail_link( $p ),
		);
	}
	$zahl = trim( $a['zahl'] ) !== '' && trim( $a['zahl_text'] ) !== '' && trim( $a['zahl_quelle'] ) !== '';
	return array(
		'datum'     => wp_date( 'j. F Y', $wann ? $wann : null ),
		'betreff'   => dcw_nl_zeile( $a['betreff'] !== '' ? $a['betreff'] : ( $beitraege[0]['titel'] ?? '' ) ),
		'vorschau'  => dcw_nl_zeile( $a['vorschau'] !== '' ? $a['vorschau'] : ( $beitraege[0]['text'] ?? '' ) ),
		'gruss'     => trim( $a['gruss'] ),
		'beitraege' => $beitraege,
		// Eine Zahl ohne Quelle kommt nicht hinein.
		'zahl'      => $zahl ? array( 'zahl' => trim( $a['zahl'] ), 'text' => trim( $a['zahl_text'] ), 'quelle' => trim( $a['zahl_quelle'] ) ) : null,
		'spiel'     => dcw_nl_spiel( $wann ),
	);
}

/** Warum diese Ausgabe so nicht rausdarf, sonst ein leerer Text. */
function dcw_nl_ausgabe_hindernis( $i ) {
	if ( ! $i['beitraege'] ) {
		return 'Es ist kein Beitrag ausgewählt.';
	}
	if ( preg_match( '/\[[^\[\]]{2,}\]/u', $i['betreff'] . $i['vorschau'] . $i['gruss'] . implode( ' ', (array) $i['zahl'] ) ) ) {
		return 'In Betreff, Begrüßung oder Zahl der Woche steht noch ein Platzhalter in eckigen Klammern.';
	}
	return '';
}

/**
 * Legt die Ausgabe bei Brevo als Entwurf ab. Liegt dort schon einer von dieser Woche, wird er ersetzt.
 * Was bei Brevo schon geplant oder verschickt ist, bleibt unberührt.
 *
 * @return array array( geklappt?, Meldung ).
 */
function dcw_nl_ausgabe_ablegen() {
	$a = dcw_nl_ausgabe();
	$d = dcw_nl_einstellungen();
	if ( dcw_nl_schluessel() === '' || ! $d['liste'] || ! $d['absender'] ) {
		return array( false, 'Dafür muss Brevo unter Einstellungen → Newsletter eingerichtet sein.' );
	}
	$i = dcw_nl_ausgabe_inhalt( $a );
	$h = dcw_nl_ausgabe_hindernis( $i );
	if ( $h !== '' ) {
		return array( false, $h );
	}
	$daten = array(
		'name'        => dcw_nm_blog() . ' vom ' . wp_date( 'j. F Y' ),
		'sender'      => array( 'id' => (int) $d['absender'], 'name' => dcw_nm_blog() ),
		'subject'     => $i['betreff'],
		'previewText' => $i['vorschau'],
		'htmlContent' => dcw_nl_mail_ausgabe( $i ),
		'recipients'  => array( 'listIds' => array( (int) $d['liste'] ) ),
	);
	$code = 0;
	$b    = array();
	$nr   = (int) $a['kampagne'];
	if ( $nr ) {
		list( $code, $b ) = dcw_nl_brevo( 'GET', 'emailCampaigns/' . $nr . '?excludeHtmlContent=true' );
		if ( $code !== 404 && $code !== 200 ) {
			return array( false, dcw_nl_brevo_fehler( $code, $b ) );
		}
		$nr = $code === 200 && ( $b['status'] ?? '' ) === 'draft' ? $nr : 0;
	}
	if ( $nr ) {
		list( $code, $b ) = dcw_nl_brevo( 'PUT', 'emailCampaigns/' . $nr, $daten );
		$gut              = $code >= 200 && $code < 300;
	} else {
		list( $code, $b ) = dcw_nl_brevo( 'POST', 'emailCampaigns', $daten );
		$nr               = (int) ( $b['id'] ?? 0 );
		$gut              = $code >= 200 && $code < 300 && $nr;
	}
	if ( ! $gut ) {
		return array( false, dcw_nl_brevo_fehler( $code, $b ) );
	}
	$a['kampagne'] = $nr;
	$a['abgelegt'] = time();
	update_option( 'dcw_nl_ausgabe', $a, false );
	return array( true, 'Der Entwurf liegt bei Brevo unter Kampagnen (Nummer ' . $nr . '). Dort kannst du dir eine Testmail schicken und ihn planen oder verschicken.' );
}

add_action( 'admin_menu', function () {
	add_posts_page( 'Newsletter', 'Newsletter', 'manage_options', 'dcw-nl-ausgabe', 'dcw_nl_ausgabe_seite' );
} );

/** Das Formular in die gespeicherte Form bringen. */
function dcw_nl_ausgabe_bereinigen( $w, $a ) {
	$zeile = fn( $n ) => sanitize_text_field( $w[ $n ] ?? '' );
	return array_merge( $a, array(
		'seit'        => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $zeile( 'seit' ) ) ? $zeile( 'seit' ) : '',
		'beitraege'   => array_values( array_filter( array_map( 'absint', (array) ( $w['beitraege'] ?? array() ) ) ) ),
		'erster'      => absint( $w['erster'] ?? 0 ),
		'betreff'     => $zeile( 'betreff' ),
		'vorschau'    => $zeile( 'vorschau' ),
		'gruss'       => sanitize_textarea_field( $w['gruss'] ?? '' ),
		'zahl'        => $zeile( 'zahl' ),
		'zahl_text'   => $zeile( 'zahl_text' ),
		'zahl_quelle' => $zeile( 'zahl_quelle' ),
	) );
}

add_action( 'admin_post_dcw_nl_ausgabe', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Dafür fehlen dir die Rechte.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'dcw_nl_ausgabe' );
	$was = sanitize_key( wp_unslash( $_POST['was'] ?? '' ) );
	$alt = dcw_nl_ausgabe();
	if ( $was === 'neu' ) {
		// Die nächste Ausgabe beginnt an dem Tag, an dem diese abgelegt wurde.
		update_option( 'dcw_nl_ausgabe', array( 'letzte' => $alt['abgelegt'] ? wp_date( 'Y-m-d', $alt['abgelegt'] ) : $alt['letzte'], 'schon' => $alt['schon'] ), false );
		$ergebnis = array( true, 'Eine neue Ausgabe ist angefangen.' );
	} elseif ( in_array( $was, array( 'anhalten', 'weiter', 'abbrechen' ), true ) ) {
		$ergebnis = dcw_nl_versand_steuern( $was );
	} elseif ( $was === 'los' ) {
		$termin   = sanitize_text_field( wp_unslash( $_POST['termin'] ?? '' ) );
		$ab       = 'termin' === sanitize_key( wp_unslash( $_POST['wann'] ?? '' ) ) ? date_create_immutable_from_format( 'Y-m-d\TH:i', $termin, wp_timezone() ) : null;
		$stand    = sanitize_key( wp_unslash( $_POST['stand'] ?? '' ) );
		if ( $ab === false ) {
			$ergebnis = array( false, 'Bitte einen Termin mit Tag und Uhrzeit eintragen.' );
		} elseif ( empty( $_POST['sicher'] ) || ! hash_equals( dcw_nl_ausgabe_stand(), $stand ) ) {
			$ergebnis = array( false, 'Nicht verschickt: Die Ausgabe hat sich geändert, seit du die Seite geöffnet hast. Sieh dir die Vorschau noch einmal an.' );
		} else {
			$ergebnis = dcw_nl_losschicken( $ab ? $ab->getTimestamp() : 0 );
		}
	} else {
		$neu = dcw_nl_ausgabe_bereinigen( wp_unslash( (array) ( $_POST['dcw_nl'] ?? array() ) ), $alt ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- in dcw_nl_ausgabe_bereinigen()
		// Ein anderer Zeitraum bringt andere Beiträge mit, dann gilt die alte Auswahl nicht mehr.
		if ( $neu['seit'] !== dcw_nl_ausgabe_seit( $alt ) ) {
			$neu['beitraege'] = null;
		}
		update_option( 'dcw_nl_ausgabe', $neu, false );
		$ergebnis = array( true, 'Gespeichert. Die Vorschau ist auf dem neuen Stand.' );
		if ( $was === 'ablegen' ) {
			$ergebnis = dcw_nl_ausgabe_ablegen();
		} elseif ( $was === 'test' ) {
			$ergebnis = dcw_nl_testmail( sanitize_email( wp_unslash( $_POST['test_an'] ?? '' ) ) );
		}
	}
	set_transient( 'dcw_nl_ausgabe_' . get_current_user_id(), $ergebnis, MINUTE_IN_SECONDS );
	wp_safe_redirect( admin_url( 'edit.php?page=dcw-nl-ausgabe' ) );
	exit;
} );

/** Prüfsumme der fertigen Mail. Verschickt wird nur, was beim Klick auch in der Vorschau stand. */
function dcw_nl_ausgabe_stand() {
	return md5( wp_json_encode( dcw_nl_ausgabe_inhalt( dcw_nl_ausgabe() ) ) );
}

/** Kasten oben auf der Seite: die Ausgabe, die gerade rausgeht oder geplant ist, und was vorher rausging. */
function dcw_nl_versand_zeigen() {
	$v = dcw_nl_versand();
	if ( dcw_nl_versand_aktiv( $v ) ) {
		if ( $v['status'] !== 'angehalten' && ! wp_next_scheduled( 'dcw_nl_lauf' ) ) {
			dcw_nl_takt_an( $v['ab'] );
		}
		$z    = dcw_nl_versand_zahlen( $v );
		$text = array(
			'geplant'    => 'Geplant für ' . wp_date( 'l, j. F, H:i', $v['ab'] ) . ' Uhr an ' . $z['offen'] . ' Leute.',
			'laeuft'     => 'Geht gerade raus: ' . $z['raus'] . ' verschickt, ' . $z['offen'] . ' noch offen. Alle fünf Minuten gehen bis zu ' . DCW_NL_SCHUB . ' Mails raus.' . dcw_nl_takt_text() . ( $v['naechster'] > time() + 6 * MINUTE_IN_SECONDS ? ' Der Mailserver braucht eine Pause, weiter geht es gegen ' . wp_date( 'H:i', $v['naechster'] ) . ' Uhr.' : '' ),
			'angehalten' => 'Angehalten: ' . $z['raus'] . ' verschickt, ' . $z['offen'] . ' noch offen. ' . $v['grund'],
		);
		echo '<div class="notice notice-' . ( $v['status'] === 'angehalten' ? 'warning' : 'info' ) . ' inline"><p><strong>„' . esc_html( $v['betreff'] ) . '“</strong><br>' . esc_html( $text[ $v['status'] ] ) . '</p>'
			. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="dcw_nl_ausgabe">';
		wp_nonce_field( 'dcw_nl_ausgabe' );
		echo '<p>' . ( $v['status'] === 'angehalten' ? '<button class="button button-primary" name="was" value="weiter">Weiter verschicken</button> ' : '<button class="button" name="was" value="anhalten">Anhalten</button> ' )
			. '<button class="button" name="was" value="abbrechen">Ganz abbrechen</button></p></form></div>';
	}
	$verlauf = array_filter( (array) get_option( 'dcw_nl_verlauf', array() ), 'is_array' );
	if ( $verlauf ) {
		echo '<details><summary>Frühere Ausgaben</summary><table class="widefat striped" style="max-width:60rem"><thead><tr><th>Tag</th><th>Betreff</th><th>Verschickt</th><th>Zurückgekommen</th></tr></thead><tbody>';
		foreach ( $verlauf as $a ) {
			echo '<tr><td>' . esc_html( wp_date( 'j. F Y', $a['ende'] ) ) . '</td><td>' . esc_html( $a['betreff'] ) . ( $a['status'] === 'abgebrochen' ? ' (abgebrochen)' : '' ) . '</td><td>' . (int) $a['raus'] . '</td><td>' . (int) ( $a['zurueck'] ?? 0 ) . '</td></tr>';
		}
		echo '</tbody></table></details>';
	}
}

function dcw_nl_ausgabe_seite() {
	$a        = dcw_nl_ausgabe();
	$ergebnis = get_transient( 'dcw_nl_ausgabe_' . get_current_user_id() );
	$i        = dcw_nl_ausgabe_inhalt( $a );
	$gewaehlt = array_keys( dcw_nl_auswahl( $a ) );
	$e        = dcw_nl_einstellungen();
	$brevo    = dcw_nl_ueber_brevo();
	$postfach = $brevo ? null : dcw_nl_postfach();
	$geht     = $brevo ? dcw_nl_schluessel() !== '' && $e['liste'] && $e['absender'] : (bool) $postfach;
	$feld     = function ( $name, $text, $wert, $vorgabe = '', $hilfe = '' ) {
		echo '<tr><th><label for="dcw-nl-' . esc_attr( $name ) . '">' . esc_html( $text ) . '</label></th><td><input id="dcw-nl-' . esc_attr( $name ) . '" class="large-text" name="dcw_nl[' . esc_attr( $name ) . ']" value="' . esc_attr( $wert ) . '" placeholder="' . esc_attr( $vorgabe ) . '">' . ( $hilfe !== '' ? '<p class="description">' . esc_html( $hilfe ) . '</p>' : '' ) . '</td></tr>';
	};
	echo '<div class="wrap"><h1>Newsletter</h1>';
	if ( is_array( $ergebnis ) ) {
		delete_transient( 'dcw_nl_ausgabe_' . get_current_user_id() );
		echo '<div class="notice notice-' . ( $ergebnis[0] ? 'success' : 'error' ) . '"><p>' . esc_html( $ergebnis[1] ) . '</p></div>';
	}
	if ( ! $geht ) {
		echo '<div class="notice notice-info inline"><p>Zum Ansehen reicht das hier schon. Zum Verschicken muss ' . ( $brevo ? 'Brevo' : 'das Postfach' ) . ' unter <a href="' . esc_url( admin_url( 'options-general.php?page=dcw-newsletter' ) ) . '">Einstellungen → Newsletter</a> eingerichtet sein.</p></div>';
	}
	dcw_nl_versand_zeigen();
	if ( $brevo && $a['abgelegt'] ) {
		echo '<p>Entwurf ' . (int) $a['kampagne'] . ' liegt seit ' . esc_html( wp_date( 'j. F, H:i', $a['abgelegt'] ) ) . ' Uhr bei Brevo.</p>';
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="dcw_nl_ausgabe">';
	wp_nonce_field( 'dcw_nl_ausgabe' );
	echo '<table class="form-table" role="presentation">';
	echo '<tr><th><label for="dcw-nl-seit">Beiträge seit</label></th><td><input id="dcw-nl-seit" type="date" name="dcw_nl[seit]" value="' . esc_attr( dcw_nl_ausgabe_seit( $a ) ) . '"></td></tr>';
	echo '<tr><th>Beiträge</th><td><table class="widefat striped" style="max-width:60rem"><thead><tr><th>In die Mail</th><th>Nach oben</th><th>Beitrag</th><th>Erschienen</th></tr></thead><tbody>';
	$alle = dcw_nl_kandidaten( $a );
	foreach ( $alle as list( $p, $hindernis ) ) {
		$titel = dcw_seo_text( get_the_title( $p ) );
		echo '<tr><td><input type="checkbox" name="dcw_nl[beitraege][]" value="' . (int) $p->ID . '" aria-label="' . esc_attr( $titel ) . '"' . ( in_array( $p->ID, $gewaehlt, true ) ? ' checked' : '' ) . disabled( $hindernis !== '', true, false ) . '></td>'
			. '<td><input type="radio" name="dcw_nl[erster]" value="' . (int) $p->ID . '" aria-label="' . esc_attr( $titel ) . ' nach oben"' . ( ( $gewaehlt[0] ?? 0 ) === $p->ID ? ' checked' : '' ) . disabled( $hindernis !== '', true, false ) . '></td>'
			. '<td><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $titel ) . '</a>' . ( $hindernis !== '' ? '<br><strong>Kommt nicht hinein: ' . esc_html( $hindernis ) . '</strong>' : ( in_array( $p->ID, (array) $a['schon'], true ) ? '<br>War schon in einer früheren Mail' : '' ) ) . '</td><td>' . esc_html( get_the_date( 'j. F', $p ) ) . '</td></tr>';
	}
	echo ( $alle ? '' : '<tr><td colspan="4">Seit diesem Tag ist kein Beitrag erschienen.</td></tr>' ) . '</tbody></table></td></tr>';
	$feld( 'betreff', 'Betreff', $a['betreff'], $i['betreff'], 'Leer: Titel des obersten Beitrags. Handys zeigen etwa 40 Zeichen.' );
	$feld( 'vorschau', 'Vorschautext', $a['vorschau'], $i['vorschau'], 'Steht im Postfach hinter dem Betreff. Leer: Beschreibung des obersten Beitrags.' );
	echo '<tr><th><label for="dcw-nl-gruss">Begrüßung</label></th><td><textarea id="dcw-nl-gruss" class="large-text" rows="3" name="dcw_nl[gruss]">' . esc_textarea( $a['gruss'] ) . '</textarea></td></tr>';
	$feld( 'zahl', 'Zahl der Woche', $a['zahl'], '', 'Freiwillig. Erscheint nur, wenn alle drei Felder ausgefüllt sind.' );
	$feld( 'zahl_text', 'Was sie bedeutet', $a['zahl_text'] );
	$feld( 'zahl_quelle', 'Quelle der Zahl', $a['zahl_quelle'] );
	echo '</table><p><button class="button button-primary" name="was" value="speichern">Speichern und Vorschau erneuern</button> '
		. ( $brevo ? '<button class="button" name="was" value="ablegen"' . ( $geht ? '' : ' disabled' ) . '>Als Entwurf bei Brevo ablegen</button> ' : '' )
		. '<button class="button-link" name="was" value="neu" style="margin-left:1rem">Neue Ausgabe anfangen</button></p>';
	if ( $brevo ) {
		echo '<p class="description">Von hier wird nichts verschickt.</p>';
	} else {
		echo '<p><label for="dcw-nl-test">Testmail an</label> <input id="dcw-nl-test" type="email" name="test_an" class="regular-text" value="' . esc_attr( $postfach['adresse'] ?? '' ) . '"> <button class="button" name="was" value="test"' . disabled( $geht, false, false ) . '>Speichern und Testmail schicken</button></p>';
	}
	echo '</form>';
	// Die Mail steckt in einem eigenen Rahmen ohne Skripte. Alle Zeichen doppelt kodiert, damit sie dort genau so ankommt.
	$mail = htmlspecialchars( dcw_nl_mail_ausgabe( $i ), ENT_QUOTES, 'UTF-8', true );
	echo '<h2>So kommt sie an</h2><p>Betreff: <strong>' . esc_html( $i['betreff'] ) . '</strong></p><div style="display:flex;flex-wrap:wrap;gap:1.5rem">';
	foreach ( array( 'Am Handy' => 375, 'Am Computer' => 680 ) as $wo => $breit ) {
		echo '<figure style="margin:0"><figcaption>' . esc_html( $wo ) . '</figcaption><iframe sandbox title="' . esc_attr( 'Vorschau ' . lcfirst( $wo ) ) . '" style="width:' . (int) $breit . 'px;max-width:90vw;height:900px;border:1px solid #c3c4c7;background:#fff" srcdoc="' . $mail . '"></iframe></figure>'; // phpcs:ignore WordPress.Security.EscapeOutput -- oben mit htmlspecialchars
	}
	echo '</div>';
	$leute = dcw_nl_empfaenger();
	if ( ! $brevo && $geht && $i['beitraege'] && ! dcw_nl_versand_aktiv( dcw_nl_versand() ) ) {
		echo '<h2 id="verschicken">Verschicken</h2>';
		if ( ! $leute ) {
			echo '<p>Noch hat niemand den Newsletter bestellt.</p>';
		} else {
			$dauer = (int) ceil( $leute / max( 1, floor( dcw_nl_grenze() * 0.64 ) ) );
			echo '<p>Verschickt wird genau das, was oben in der Vorschau steht.' . esc_html( dcw_nl_takt_text() . ( $dauer > 1 ? ' Bis alle die Ausgabe haben, dauert es etwa ' . $dauer . ' Stunden.' : '' ) ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="dcw_nl_ausgabe"><input type="hidden" name="stand" value="' . esc_attr( dcw_nl_ausgabe_stand() ) . '">';
			wp_nonce_field( 'dcw_nl_ausgabe' );
			echo '<p><label><input type="radio" name="wann" value="sofort" checked> jetzt</label><br><label><input type="radio" name="wann" value="termin"> zu diesem Termin:</label> <input type="datetime-local" name="termin" aria-label="Termin" min="' . esc_attr( wp_date( 'Y-m-d\TH:i' ) ) . '"></p>'
				. '<p><label><input type="checkbox" name="sicher" value="1" required> Ja, diese Mail an ' . (int) $leute . ' ' . ( $leute === 1 ? 'Person' : 'Leute' ) . ' verschicken</label></p><p><button class="button button-primary" name="was" value="los">Verschicken</button></p></form>';
		}
	}
	echo '</div>';
}
