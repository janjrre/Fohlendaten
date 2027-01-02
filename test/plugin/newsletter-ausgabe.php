<?php
/**
 * Die Wochenausgabe des Newsletters und die Einrichtung bei Brevo, mit einem nachgebauten Brevo. Verschickt nichts.
 * Aufruf: php newsletter-ausgabe.php <ordner> [Ordner für die fertigen Mails]
 */
require __DIR__ . '/laden.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
switch_to_locale( 'de_DE' );
wp_set_current_user( get_users( array( 'role' => 'administrator', 'number' => 1 ) )[0]->ID );

// Was der Test ändert, steht am Ende wieder wie vorher da.
$vorher = array();
foreach ( array( 'dcw_newsletter', 'dcw_nl_ausgabe', 'dcw_spieltag', 'wp_page_for_privacy_policy' ) as $o ) {
	$vorher[ $o ] = get_option( $o, null );
}
$neu = array();
register_shutdown_function( function () use ( $vorher, &$neu ) {
	foreach ( $neu as $id ) {
		wp_delete_post( $id, true );
	}
	foreach ( $vorher as $o => $w ) {
		null === $w ? delete_option( $o ) : update_option( $o, $w );
	}
} );

/* ---------- Brevo nachgebaut ---------- */
$B = array( 'senders' => array(), 'lists' => array(), 'folders' => array(), 'vorlagen' => array(), 'kampagnen' => array(), 'code' => 0, 'protokoll' => array() );
add_filter( 'pre_http_request', function ( $r, $a, $u ) {
	global $B;
	if ( ! str_contains( $u, 'api.brevo.com/v3/' ) ) {
		return $r;
	}
	$weg = preg_replace( '#^.*?/v3/|\?.*$#', '', $u );
	$d   = json_decode( (string) $a['body'], true );
	$B['protokoll'][] = array( $a['method'], $weg, $d );
	$gib = fn( $code, $daten = array() ) => array( 'response' => array( 'code' => $code ), 'body' => wp_json_encode( $daten ), 'headers' => array(), 'cookies' => array() );
	if ( $B['code'] ) {
		return $gib( $B['code'], array( 'message' => 'Gestellt' ) );
	}
	if ( 'k' !== $a['headers']['api-key'] ) {
		return $gib( 401, array( 'message' => 'Key not found' ) );
	}
	$anlegen = function ( $was, $d ) use ( $gib ) {
		global $B;
		$id = 10 * count( $B ) + count( $B[ $was ] ) + 1;
		$B[ $was ][ $id ] = array( 'id' => $id ) + $d;
		return $gib( 201, array( 'id' => $id ) );
	};
	$eins = function ( $was, $id ) use ( $a, $d, $gib ) {
		global $B;
		if ( ! isset( $B[ $was ][ $id ] ) ) {
			return $gib( 404, array( 'code' => 'document_not_found', 'message' => 'Not found' ) );
		}
		if ( 'PUT' === $a['method'] ) {
			$B[ $was ][ $id ] = $d + $B[ $was ][ $id ];
			return $gib( 204 );
		}
		return $gib( 200, $B[ $was ][ $id ] );
	};
	foreach ( array( 'contacts/lists' => 'lists', 'contacts/folders' => 'folders', 'smtp/templates' => 'vorlagen', 'emailCampaigns' => 'kampagnen' ) as $pfad => $was ) {
		if ( $weg === $pfad ) {
			if ( 'POST' === $a['method'] ) {
				return $anlegen( $was, $d + ( 'kampagnen' === $was ? array( 'status' => 'draft' ) : array() ) );
			}
			return $gib( 200, array( $was => array_values( $B[ $was ] ) ) );
		}
		if ( preg_match( '#^' . $pfad . '/(\d+)$#', $weg, $m ) ) {
			return $eins( $was, (int) $m[1] );
		}
	}
	return 'senders' === $weg ? $gib( 200, array( 'senders' => $B['senders'] ) ) : $gib( 404 );
}, 10, 3 );
add_filter( 'dcw_nl_domain', fn() => 'example.org' );
$rufe = function () {
	global $B;
	$p = array_map( fn( $x ) => $x[0] . ' ' . $x[1], $B['protokoll'] );
	$B['protokoll'] = array();
	return implode( ', ', $p );
};

/* ---------- Einrichten ---------- */
$seite = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Datenschutz im Test', 'post_content' => 'Noch ohne Newsletter.' ) );
$neu[] = $seite;
update_option( 'wp_page_for_privacy_policy', $seite );
delete_option( 'dcw_newsletter' );
gleich( 'Ohne Schlüssel geht nichts', array( dcw_nl_einrichten()[0], $rufe() ), array( false, '' ) );
update_option( 'dcw_newsletter', array( 'weg' => 'brevo', 'an' => '1', 'api_key' => 'falsch' ) );
gleich( 'Falscher Schlüssel', array( dcw_nl_einrichten()[0], str_contains( dcw_nl_einrichten()[1][0], 'nimmt den Schlüssel nicht an' ) ), array( false, true ) );
$rufe();
update_option( 'dcw_newsletter', array( 'weg' => 'brevo', 'an' => '1', 'api_key' => 'k', 'pixel' => '1' ) );
$B['senders'] = array( array( 'id' => 1, 'email' => 'jemand@example.com', 'active' => true ), array( 'id' => 2, 'email' => 'post@example.org', 'active' => false ) );
$r = dcw_nl_einrichten();
gleich( 'Fremder oder unbestätigter Absender reicht nicht', array( $r[0], str_contains( $r[1][0], '@example.org' ), $rufe() ), array( false, true, 'GET senders' ) );
$B['senders'][] = array( 'id' => 3, 'email' => 'Newsletter@example.org', 'active' => true );
$r = dcw_nl_einrichten();
gleich( 'Alles wird angelegt', array( $r[0], $rufe() ), array( true, 'GET senders, GET contacts/lists, GET contacts/folders, POST contacts/folders, POST contacts/lists, POST smtp/templates' ) );
$d = dcw_nl_einstellungen();
gleich( 'Nummern sind gespeichert, der Schlüssel bleibt', array( $d['absender'], (int) $d['liste'] > 0, (int) $d['vorlage'] > 0, $d['api_key'], $d['pixel'] ), array( '3', true, true, 'k', '1' ) );
$v = $B['vorlagen'][ (int) $d['vorlage'] ];
gleich( 'Bestätigungsmail ist aktiv, trägt „optin“ und den Link', array( $v['isActive'], $v['tag'], substr_count( $v['htmlContent'], '{{ params.DOIurl }}' ), $v['sender']['id'] ), array( true, 'optin', 2, 3 ) );
gleich( 'Bestätigungsmail ohne Beiträge und Abmeldelink, mit Datenschutz', array( str_contains( $v['htmlContent'], 'unsubscribe' ), substr_count( $v['htmlContent'], '/datenschutz/' ), preg_match( '/<img|url\(|@import|<script/i', $v['htmlContent'] ) ), array( false, 1, 0 ) );
gleich( 'Zweiter Klick legt nichts doppelt an', array( dcw_nl_einrichten()[0], str_contains( $rufe(), 'POST' ) ), array( true, false ) );
$B['vorlagen'][ (int) $d['vorlage'] ]['isActive'] = false;
$r = dcw_nl_einrichten();
gleich( 'Ausgeschaltete Vorlage fällt auf', array( $r[0], str_contains( end( $r[1] ), 'nicht aktiv' ) ), array( false, true ) );
$B['vorlagen'][ (int) $d['vorlage'] ]['isActive'] = true;
$B['code'] = 500;
gleich( 'Störung ändert nichts', array( dcw_nl_einrichten()[0], dcw_nl_einstellungen() == $d ), array( false, true ) );
$B['code'] = 0;
$rufe();
gleich( 'Formular bleibt weg, solange die Datenschutzseite Brevo nicht nennt', array( dcw_nl_bereit(), dcw_nl_datenschutz_steht() ), array( false, false ) );
wp_update_post( array( 'ID' => $seite, 'post_content' => 'Verschickt wird über Brevo.' ) );
gleich( 'Mit dem Abschnitt erscheint es', array( dcw_nl_bereit(), str_contains( dcw_nl_formular(), 'type="email"' ) ), array( true, true ) );
$_GET['newsletter'] = 'dabei';
gleich( 'Nach der Bestätigung steht da, dass es geklappt hat', str_contains( dcw_nl_formular(), 'Du bist dabei.' ), true );
unset( $_GET['newsletter'] );
wp_update_post( array( 'ID' => $seite, 'post_status' => 'draft' ) );
gleich( 'Eine Datenschutzseite im Entwurf zählt nicht', dcw_nl_datenschutz_steht(), false );
wp_update_post( array( 'ID' => $seite, 'post_status' => 'publish' ) );

/* ---------- Welche Beiträge hineindürfen ---------- */
$beitrag = function ( $titel, $mehr = array() ) use ( &$neu ) {
	static $n = 0;
	$zeit = gmdate( 'Y-m-d H:i:s', time() - HOUR_IN_SECONDS * ++$n );
	$id   = wp_insert_post( wp_slash( $mehr + array( 'post_title' => $titel, 'post_status' => 'publish', 'post_content' => '<!-- wp:paragraph --><p>Erfundener Text.</p><!-- /wp:paragraph -->', 'post_date_gmt' => $zeit, 'post_date' => get_date_from_gmt( $zeit ) ) ) );
	$neu[] = $id;
	return $id;
};
$rubrik = fn( $slug, $name ) => ( get_term_by( 'slug', $slug, 'category' ) ?: (object) wp_insert_term( $name, 'category', array( 'slug' => $slug ) ) )->term_id;
$kurz   = $beitrag( 'Kurz & knapp: „Drei“ <em>Punkte</em>', array( 'meta_input' => array( 'dcw_beschreibung' => 'Beschreibung {{ contact.EMAIL }} mit <b>HTML</b>' ) ) );
$check  = $beitrag( 'Wer köpft hier die Tore?', array( 'post_category' => array( $rubrik( 'datencheck', 'Datencheck' ) ), 'meta_input' => array( 'dcw_beschreibung' => 'Fünfzehn Kopfballtore in einer Saison.' ) ) );
$fragen = array(
	'Entwurf'                    => array( $beitrag( 'Entwurf', array( 'post_status' => 'draft' ) ), 'nicht veröffentlicht' ),
	'Geplant'                    => array( $beitrag( 'Geplant', array( 'post_status' => 'future', 'post_date' => wp_date( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS ), 'post_date_gmt' => gmdate( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS ) ) ), 'nicht veröffentlicht' ),
	'Privat'                     => array( $beitrag( 'Privat', array( 'post_status' => 'private' ) ), 'nicht veröffentlicht' ),
	'Mit Passwort'               => array( $beitrag( 'Geschützt', array( 'post_password' => 'x' ) ), 'mit einem Passwort geschützt' ),
	'Gerücht im Titel'           => array( $beitrag( 'Gerüchte um den Sturm' ), 'ein Gerücht' ),
	'Gerücht als Schlagwort'     => array( $beitrag( 'Neuer Stürmer?', array( 'tags_input' => array( 'Transfergerücht' ) ) ), 'ein Gerücht' ),
	'Platzhalter im Text'        => array( $beitrag( 'Mit Lücke', array( 'post_content' => '<p>Er traf [Zahl prüfen] Mal.</p>' ) ), 'noch ein Platzhalter in eckigen Klammern im Text' ),
	'Platzhalter im Titel'       => array( $beitrag( 'Datencheck [Name]' ), 'noch ein Platzhalter in eckigen Klammern im Text' ),
	'Platzhalter in einem Block' => array( $beitrag( 'Block', array( 'post_content' => '<!-- wp:dcw/zahl {"zahl":"12","text":"[Quelle fehlt]"} /-->' ) ), 'noch ein Platzhalter in eckigen Klammern im Text' ),
	'Platzhalter in der Beschreibung' => array( $beitrag( 'Beschreibung', array( 'meta_input' => array( 'dcw_beschreibung' => 'Alles über [Spieler]' ) ) ), 'noch ein Platzhalter in eckigen Klammern im Text' ),
	'Auslassung im Zitat'        => array( $beitrag( 'Zitat', array( 'post_content' => '<p>„Wir haben […] verdient gewonnen [sic]“</p>[newsletter]<!-- wp:gallery {"ids":[1,2]} --><!-- /wp:gallery -->' ) ), '' ),
	'Seite'                      => array( $seite, 'nicht veröffentlicht' ),
);
foreach ( $fragen as $name => list( $id, $soll ) ) {
	gleich( "Hindernis: $name", dcw_nl_hindernis( $id ), $soll );
}

/* ---------- Die Mail ---------- */
update_option( 'dcw_spieltag', array( 'gegner' => 'Musterstadt', 'anstoss' => wp_date( 'Y-m-d\T15:30', time() + 3 * DAY_IN_SECONDS ), 'ort' => 'auswaerts', 'wettbewerb' => 'Bundesliga', 'runde' => '17. Spieltag', 'link' => get_permalink( $fragen['Entwurf'][0] ) ) );
delete_option( 'dcw_nl_ausgabe' );
$eigene = fn( $a ) => array_values( array_intersect( array_keys( dcw_nl_auswahl( $a ) ), $neu ) );
gleich( 'Ohne Auswahl kommen alle erlaubten, der Datencheck zuerst', $eigene( dcw_nl_ausgabe() ), array( $check, $kurz, $fragen['Auslassung im Zitat'][0] ) );
$wahl = array( 'beitraege' => array( $kurz, $check, $fragen['Entwurf'][0], $fragen['Platzhalter im Text'][0] ), 'erster' => $kurz, 'gruss' => "Hallo!\nEin Test mit {{ unsubscribe }}.", 'zahl' => '15', 'zahl_text' => 'Kopfballtore', 'zahl_quelle' => 'erfunden' );
gleich( 'Gewählte Entwürfe und Platzhalter bleiben trotzdem draußen', $eigene( $wahl + dcw_nl_ausgabe() ), array( $kurz, $check ) );
update_option( 'dcw_nl_ausgabe', $wahl );
$i    = dcw_nl_ausgabe_inhalt( dcw_nl_ausgabe() );
$mail = dcw_nl_mail_ausgabe( $i );
gleich( 'Betreff ist der Titel als Klartext', $i['betreff'], 'Kurz & knapp: „Drei“ Punkte' );
gleich( 'Vorschautext ohne HTML und ohne Klammern von Brevo', $i['vorschau'], 'Beschreibung contact.EMAIL mit HTML' );
gleich( 'Einziger Platzhalter für Brevo ist der Abmeldelink', array( preg_match_all( '/\{\{|\{%/', $mail ), substr_count( $mail, 'href="{{ unsubscribe }}"' ) ), array( 1, 1 ) );
gleich( 'Nichts wird nachgeladen', preg_match( '/<img|<link|url\(|@import|<script|<iframe/i', $mail ), 0 );
gleich( 'Zahl mit Quelle', array( str_contains( $mail, '>15<' ), str_contains( $mail, 'Quelle: erfunden' ) ), array( true, true ) );
gleich( 'Zahl ohne Quelle fällt weg', dcw_nl_ausgabe_inhalt( array( 'zahl_quelle' => '' ) + dcw_nl_ausgabe() )['zahl'], null );
gleich( 'Nächstes Spiel ohne Link auf den Entwurf', array( $i['spiel']['paarung'], $i['spiel']['was'], $i['spiel']['link'], str_contains( $mail, 'Zum Vorbericht' ) ), array( 'Musterstadt – Gladbach', 'Bundesliga, 17. Spieltag', '', false ) );
update_option( 'dcw_spieltag', array( 'link' => get_permalink( $check ) ) + get_option( 'dcw_spieltag' ) );
gleich( 'Vorbericht verlinkt, sobald er erschienen ist', dcw_nl_spiel()['link'], get_permalink( $check ) . '?utm_source=newsletter' );
update_option( 'dcw_spieltag', array( 'anstoss' => wp_date( 'Y-m-d\TH:i', time() - HOUR_IN_SECONDS ) ) + get_option( 'dcw_spieltag' ) );
gleich( 'Angepfiffenes Spiel fällt weg', dcw_nl_spiel(), null );
preg_match_all( '/href="([^"]+)"/', $mail, $m );
$ziele = array_unique( array_filter( $m[1], fn( $u ) => ! str_starts_with( $u, '{{' ) ) );
gleich( 'Alle Links führen auf die eigene Website', array_values( array_filter( $ziele, fn( $u ) => ! str_starts_with( $u, home_url( '/' ) ) ) ), array() );
foreach ( $ziele as $u ) {
	gleich( 'Erreichbar: ' . wp_parse_url( $u, PHP_URL_PATH ), holen( str_replace( home_url(), '', html_entity_decode( $u ) ) )['code'], 200 );
}
$dom = new DOMDocument();
libxml_use_internal_errors( true );
$dom->loadHTML( $mail );
gleich( 'HTML ist sauber', array_values( array_map( fn( $f ) => trim( $f->message ), libxml_get_errors() ) ), array() );
gleich( 'Impressum und Datenschutz stehen im Fuß', array( str_contains( $mail, '/impressum/' ), str_contains( $mail, '/datenschutz/' ) ), array( true, true ) );
gleich( 'Unter 100 KB, sonst schneidet Gmail ab', strlen( $mail ) < 100000, true );
$namen = array_filter( array_map( fn( $u ) => $u->display_name, get_users() ), fn( $n ) => mb_strlen( $n ) > 5 && dcw_nm_blog() !== $n );
gleich( 'Kein Name aus den Benutzerkonten', array_values( array_filter( $namen, fn( $n ) => str_contains( $mail, $n ) ) ), array() );

/* ---------- Ablegen bei Brevo ---------- */
$rufe();
$r  = dcw_nl_ausgabe_ablegen();
$nr = (int) dcw_nl_ausgabe()['kampagne'];
$k  = $B['kampagnen'][ $nr ] ?? array();
gleich( 'Entwurf angelegt', array( $r[0], $rufe(), $k['status'] ?? '', $k['recipients'] ?? '', $k['sender']['id'] ?? 0 ), array( true, 'POST emailCampaigns', 'draft', array( 'listIds' => array( (int) $d['liste'] ) ), 3 ) );
gleich( 'Kein Versandzeitpunkt und nichts sonst dabei', array_keys( array_diff_key( $k, array_flip( array( 'id', 'status' ) ) ) ), array( 'name', 'sender', 'subject', 'previewText', 'htmlContent', 'recipients' ) );
dcw_nl_ausgabe_ablegen();
gleich( 'Noch einmal ersetzt denselben Entwurf', array( $rufe(), count( $B['kampagnen'] ) ), array( "GET emailCampaigns/$nr, PUT emailCampaigns/$nr", 1 ) );
$B['kampagnen'][ $nr ]['status'] = 'queued';
$alt = $B['kampagnen'][ $nr ];
dcw_nl_ausgabe_ablegen();
gleich( 'Was schon geplant ist, bleibt unberührt', array( $rufe(), $B['kampagnen'][ $nr ] == $alt, count( $B['kampagnen'] ) ), array( "GET emailCampaigns/$nr, POST emailCampaigns", true, 2 ) );
$B['kampagnen'] = array();
gleich( 'Bei Brevo gelöschter Entwurf entsteht neu', array( dcw_nl_ausgabe_ablegen()[0], count( $B['kampagnen'] ) ), array( true, 1 ) );
$rufe();
update_option( 'dcw_nl_ausgabe', array( 'betreff' => 'Datencheck [Name]' ) + dcw_nl_ausgabe() );
gleich( 'Platzhalter im Betreff hält alles an', array( dcw_nl_ausgabe_ablegen()[0], $rufe() ), array( false, '' ) );
update_option( 'dcw_nl_ausgabe', array( 'betreff' => '', 'beitraege' => array() ) + dcw_nl_ausgabe() );
gleich( 'Ohne Beitrag keine Ausgabe', array( dcw_nl_ausgabe_ablegen()[0], $rufe() ), array( false, '' ) );
$code = implode( '', array_map( 'file_get_contents', glob( DCW_DIR . 'inc/newsletter*.php' ) ) );
gleich( 'Im Code gibt es keinen Weg zum Verschicken', preg_match( '#sendNow|/sendTest|scheduledAt|sendAtBestTime#', $code ), 0 );

/* ---------- Die Seiten in der Verwaltung ---------- */
update_option( 'dcw_nl_ausgabe', $wahl );
ob_start();
dcw_nl_ausgabe_seite();
$html = ob_get_clean();
preg_match( '/srcdoc="([^"]*)"/', $html, $m );
gleich( 'Vorschau zeigt genau die Mail', html_entity_decode( $m[1] ?? '', ENT_QUOTES | ENT_HTML5 ) === dcw_nl_mail_ausgabe( dcw_nl_ausgabe_inhalt( dcw_nl_ausgabe() ) ), true );
gleich( 'Gesperrte Beiträge sind nicht wählbar', array( substr_count( $html, 'Kommt nicht hinein' ) > 4, preg_match( '/value="' . $fragen['Gerücht im Titel'][0] . '"[^>]* disabled/', $html ) ), array( true, 1 ) );
ob_start();
dcw_nl_seite();
$html = ob_get_clean();
gleich( 'Schlüssel steht nie im HTML', str_contains( $html, 'value="k"' ), false );
gleich( 'Liste zeigt, was fehlt', array( substr_count( $html, 'yes-alt' ), substr_count( $html, 'fehlt noch' ) ), array( 5, 0 ) );
$b = dcw_nl_ausgabe_bereinigen( array( 'seit' => "2026-01-01' OR 1", 'beitraege' => array( '5', 'x', '-3' ), 'betreff' => "Zeile\r\nBcc: <b>x</b>", 'gruss' => "<script>a</script>Hallo\nDu" ), dcw_nl_ausgabe() );
gleich( 'Eingaben werden bereinigt', array( $b['seit'], $b['beitraege'], $b['betreff'], $b['gruss'] ), array( '', array( 5, 3 ), 'Zeile Bcc: x', "Hallo\nDu" ) );
gleich( 'Zeitraum: seit der letzten Ausgabe, höchstens zwei Wochen', array_map( fn( $l ) => dcw_nl_ausgabe_seit( array( 'seit' => '', 'letzte' => $l ? wp_date( 'Y-m-d', time() - $l * DAY_IN_SECONDS ) : '' ) ), array( 0, 3, 10, 40 ) ), array_map( fn( $t ) => wp_date( 'Y-m-d', time() - $t * DAY_IN_SECONDS ), array( 7, 7, 10, 14 ) ) );

if ( ! empty( $argv[2] ) ) {
	wp_mkdir_p( $argv[2] );
	file_put_contents( $argv[2] . '/ausgabe.html', $mail );
	file_put_contents( $argv[2] . '/bestaetigung.html', $v['htmlContent'] );
}
ende();
