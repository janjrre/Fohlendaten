<?php
/**
 * Newsletter über das eigene Postfach, vom Formular bis zur Abmeldung, mit dem Testmailserver. Alle Adressen sind erfunden.
 * Vorher: sudo test/postfach/aufbau.sh /tmp/postfach
 * Aufruf: php -d openssl.cafile=/tmp/postfach/tls/ca.pem test/postfach/newsletter.php /tmp/postfach [Ordner für die fertigen Mails]
 */
$ziel    = rtrim( $argv[1] ?? '', '/' );
$argv[1] = $ziel . '/web';
putenv( 'BASIS=' . ( getenv( 'BASIS' ) ?: 'http://127.0.0.1:8098' ) );
require dirname( __DIR__ ) . '/plugin/laden.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
global $wpdb;
switch_to_locale( 'de_DE' );
wp_set_current_user( 1 );
$T     = dcw_nl_tabelle();
$stil  = get_option( 'stylesheet' );
$neu   = array();
$rein  = array(); // Ordner => letzte Mail vor dem Test
$regel = fn( $was ) => file_put_contents( $ziel . '/regel', $was );
register_shutdown_function( function () use ( &$neu, &$rein, $stil, $regel ) {
	$regel( '' );
	foreach ( $rein as $ordner => $bis ) { // Die nachgebauten Rückläufer wieder heraus, sonst stimmt der Posteingang für pruefen.mjs nicht.
		$imap = fdp_imap();
		$imap->oeffnen( $ordner, true );
		$imap->loeschen( array_filter( $imap->suchen(), fn( $uid ) => $uid > $bis ) );
		$imap->schliessen();
	}
	foreach ( $neu as $id ) {
		wp_delete_post( $id, true );
	}
	foreach ( array( 'dcw_newsletter', 'dcw_nl_ausgabe', 'dcw_nl_versand', 'dcw_nl_verlauf', 'dcw_nl_ruecklauf', 'dcw_nl_letzter_fehler', 'dcw_nl_verschickt', 'dcw_nl_postfach_seit', 'dcw_start', 'dcw_spieltag', 'wp_page_for_privacy_policy', 'fdp_tresor' ) as $o ) {
		delete_option( $o );
	}
	wp_clear_scheduled_hook( 'dcw_nl_lauf' );
	wp_clear_scheduled_hook( 'dcw_nl_warteschlange' );
	switch_theme( $stil );
} );
switch_theme( 'datencheck-theme' );
$regel( '' );
delete_option( 'dcw_nl_db' );
dcw_nl_tabelle_pruefen();
$wpdb->query( "DELETE FROM $T" );
$wpdb->query( "DELETE FROM $wpdb->options WHERE option_name LIKE '%transient%dcw_nl%' OR option_name LIKE '%transient%fdp_%' OR option_name LIKE 'dcw_nl_lauf%'" );
wp_cache_flush();
$GLOBALS['warnungen'] = array();
add_filter( 'pre_wp_mail', function ( $r, $m ) {
	$GLOBALS['warnungen'][] = $m['message'];
	return true;
}, 10, 2 );
update_option( 'dcw_schutz', array( 'mail' => 'warnung@example.org' ) + (array) get_option( 'dcw_schutz', array() ) );

/* ---------- Helfer ---------- */
/** Alle seit dem letzten Aufruf verschickten Mails: an, von, kopf, text, html. */
$kasten = function () use ( $ziel ) {
	$da = array();
	foreach ( glob( $ziel . '/raus/*.eml' ) as $datei ) {
		$roh   = file_get_contents( $datei );
		$wer   = json_decode( file_get_contents( substr( $datei, 0, -3 ) . 'json' ), true );
		list( $kopf, $rumpf ) = preg_split( '/\r?\n\r?\n/', $roh, 2 );
		$teile = preg_match( '/boundary="([^"]+)"/', $kopf, $m ) ? explode( '--' . $m[1], $rumpf ) : array();
		$lies  = fn( $typ ) => quoted_printable_decode( preg_split( '/\r?\n\r?\n/', array_values( preg_grep( '#^\s*Content-Type: ' . $typ . '#i', $teile ) )[0] ?? "\n\n", 2 )[1] );
		$da[]  = array( 'an' => implode( ',', $wer['an'] ), 'von' => $wer['von'], 'helo' => $wer['helo'], 'kopf' => preg_replace( '/\r?\n[ \t]+/', ' ', $kopf ), 'text' => $lies( 'text/plain' ), 'html' => $lies( 'text/html' ), 'roh' => $roh );
		unlink( $datei );
		unlink( substr( $datei, 0, -3 ) . 'json' );
	}
	return $da;
};
$kasten();
$link  = fn( $mail, $art ) => preg_match( '#https?://\S+?nl=' . $art . '-[0-9a-z-]+#', $mail['text'], $m ) ? $m[0] : '';
$weg   = fn( $url ) => str_replace( home_url(), '', $url );
$sende = function ( $pfad, $felder ) {
	$c = curl_init( getenv( 'BASIS' ) . $pfad );
	curl_setopt_array( $c, array( CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query( $felder ), CURLOPT_TIMEOUT => 60, CURLOPT_PROXY => '', CURLOPT_HEADER => true ) );
	$alles = (string) curl_exec( $c );
	return array( 'code' => curl_getinfo( $c, CURLINFO_RESPONSE_CODE ), 'text' => $alles );
};
$formular = function ( $email, $mehr = array() ) use ( $sende, $wpdb ) {
	$wpdb->query( "DELETE FROM $wpdb->options WHERE option_name LIKE '%transient%dcw_nl_%'" ); // Die Bremsen prüft dieser Test nicht.
	$zeit = time() - 10;
	$a    = $sende( '/wp-admin/admin-post.php', $mehr + array( 'action' => 'dcw_newsletter', 'dcw_t' => $zeit, 'dcw_s' => wp_hash( 'dcw-nl|' . $zeit ), 'dcw_zurueck' => home_url( '/' ), 'dcw_email' => $email, 'dcw_einwilligung' => '1' ) );
	wp_cache_flush();
	return preg_match( '/^Location: .*newsletter=(\w+)/mi', $a['text'], $m ) ? $m[1] : 'HTTP ' . $a['code'];
};
$zeile = fn( $email ) => $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $T WHERE email = %s ORDER BY id DESC LIMIT 1", $email ) );
$titel = fn( $a ) => preg_match( '#<h1[^>]*>(.*?)</h1>\s*<p class="auftakt__vor#s', $a['text'], $m ) ? trim( $m[1] ) : substr( $a['text'], 0, 200 );
$knopf = fn( $a ) => str_contains( $a['text'], '<button class="dcw-newsletter__knopf">' );

/* ---------- Einrichten ---------- */
$tresor = array( 'besitzer' => 1, 'adresse' => 'kontakt@example.org', 'passwort' => 'geheim "ä" \\ 1', 'name' => 'Irgendwer', 'imap_host' => 'localhost', 'imap_port' => 11993, 'imap_art' => 'ssl', 'smtp_host' => 'localhost', 'smtp_port' => 11465, 'smtp_art' => 'ssl' );
delete_option( 'fdp_tresor' );
$seite = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Datenschutz', 'post_name' => 'datenschutz', 'post_content' => 'Noch ohne Newsletter.' ) );
$neu[] = $seite;
update_option( 'wp_page_for_privacy_policy', $seite );
update_option( 'dcw_newsletter', array( 'an' => '1' ) );
gleich( 'Das Postfach ist der Versandweg von Haus aus', dcw_nl_ueber_brevo(), false );
gleich( 'Ohne verbundenes Postfach kein Formular', array( dcw_nl_postfach(), dcw_nl_bereit() ), array( null, false ) );
fdp_tresor_schreiben( array( 'adresse' => 'jemand@example.com' ) + $tresor );
gleich( 'Ein Postfach mit fremder Adresse zählt nicht', dcw_nl_postfach(), null );
fdp_tresor_schreiben( $tresor );
$alter = function ( $tage ) { // So alt ist das Postfach, und in der letzten Stunde ging noch nichts raus.
	update_option( 'dcw_nl_postfach_seit', array( 'adresse' => 'kontakt@example.org', 'zeit' => time() - $tage * DAY_IN_SECONDS - MINUTE_IN_SECONDS ), false );
	delete_option( 'dcw_nl_verschickt' );
	delete_transient( 'dcw_nl_grenze_erreicht' );
};
delete_option( 'dcw_nl_postfach_seit' );
$grenzen = array( dcw_nl_grenze() );
foreach ( array( 0, 7, 8, 14, 15, 30, 31, 400 ) as $tage ) {
	$alter( $tage );
	$grenzen[] = dcw_nl_grenze();
}
gleich( 'Ein neues Postfach darf weniger, unbekannt heißt neu', $grenzen, array( 50, 50, 50, 100, 100, 400, 400, 500, 500 ) );
gleich( 'Ein Fünftel bleibt frei, eine Ausgabe lässt noch mehr Platz', array( dcw_nl_frei( 'an' ), dcw_nl_frei( 'ausgabe' ) ), array( 100, 320 ) );
$stand = array();
foreach ( array( 'Nur das Wort Newsletter.', '<h2>Newsletter</h2>Verschickt wird über Brevo.', '<h2 class="x">Newsletter</h2><p>Über unser Postfach.</p>' ) as $text ) {
	wp_update_post( array( 'ID' => $seite, 'post_content' => $text ) );
	$stand[] = dcw_nl_bereit();
}
gleich( 'Formular erst mit dem richtigen Abschnitt zum Datenschutz', $stand, array( false, false, true ) );
update_option( 'dcw_newsletter', array( 'an' => '0' ) );
gleich( 'Ausgeschaltet bleibt es weg, auch wenn alles bereit ist', dcw_nl_bereit(), false );
update_option( 'dcw_newsletter', array( 'an' => '1' ) );
gleich( 'Einwilligung nennt Brevo nicht, das Formular auch nicht', array( str_contains( dcw_nl_einwilligungstext(), 'Brevo' ), str_contains( dcw_nl_formular(), 'Brevo' ), str_contains( dcw_nl_formular(), 'type="email"' ) ), array( false, false, true ) );

gleich( 'Text und Link neben dem Häkchen stehen zusammen in einem Kasten, sonst zerfallen sie in Spalten', preg_match( '#required>\s*<span>[^<]+<a [^>]+>[^<]+</a>\.</span>\s*</label>#', dcw_nl_formular() ), 1 );

// Das Formular steht auf der Startseite unter den Kacheln, unter langen Beiträgen und über [newsletter] auch auf Seiten. Zurück geht es immer dorthin, wo es stand.
$thema = get_term_by( 'slug', 'datencheck', 'category' );
$thema = $thema ? $thema->term_id : wp_insert_term( 'Datencheck', 'category', array( 'slug' => 'datencheck' ) )['term_id'];
$lang  = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Ein langer Beitrag', 'post_content' => '<p>Text.</p>', 'post_category' => array( $thema ) ) );
$eigen = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Anmelden', 'post_content' => '[newsletter]' ) );
array_push( $neu, $lang, $eigen );
wp_cache_flush();
$ziele = array( home_url( '/' ), get_permalink( $lang ), get_permalink( $eigen ) );
gleich( 'Nach dem Absenden geht es auf die Seite zurück, auf der das Formular stand', array_map( fn( $u ) => preg_match_all( '/name="dcw_zurueck" value="([^"]*)"/', holen( $weg( $u ) )['text'], $m ) === 1 ? html_entity_decode( $m[1][0] ) : count( $m[1] ) . ' Formulare', $ziele ), $ziele );

/* ---------- Anmelden und bestätigen ---------- */
gleich( 'Anmeldung über das Formular', $formular( 'Erika@Example.com' ), 'ok' );
$mails = $kasten();
$m     = $mails[0];
$z     = $zeile( 'erika@example.com' );
gleich( 'Genau eine Mail, an die richtige Adresse, vom Postfach', array( count( $mails ), $m['an'], $m['von'] ), array( 1, 'erika@example.com', 'kontakt@example.org' ) );
gleich( 'Absender ist der Blog, nicht der Name aus dem Postfach', array( preg_match( '/^From: Fohlendaten <kontakt@example\.org>/m', $m['kopf'] ), str_contains( $m['roh'], 'Irgendwer' ) ), array( 1, false ) );
gleich( 'Der Kopf verrät weder Webserver noch Programm', array( $m['helo'], preg_match( '/^(X-Mailer|X-PHP)/mi', $m['kopf'] ), preg_match( '/(?<![\w=+\/-])' . preg_quote( gethostname(), '/' ) . '(?![\w=+\/-])/', $m['kopf'] ) ), array( 'example.org', 0, 0 ) );
gleich( 'Text und HTML mit demselben Link', array( $link( $m, 'an' ) !== '', substr_count( $m['html'], esc_url( $link( $m, 'an' ) ) ), preg_match( '/\{\{|unsubscribe/', $m['html'] . $m['text'] ) ), array( true, 2, 0 ) );
gleich( 'Nachweis steht, aber noch nicht bestätigt', array( $z->weg, $z->bestaetigt, (int) $z->antwort, $z->text_version, strlen( $z->schluessel ), $z->text === dcw_nl_einwilligungstext() ), array( 'postfach', null, 250, DCW_NL_TEXT_VERSION, 32, true ) );
gleich( 'Solange zählt niemand als Empfänger', dcw_nl_empfaenger(), 0 );
$an = $weg( $link( $m, 'an' ) );
$a  = holen( $an );
gleich( 'Der Link zeigt nur einen Knopf und ändert nichts', array( $a['code'], $titel( $a ), $knopf( $a ), $zeile( 'erika@example.com' )->bestaetigt ), array( 200, 'Newsletter bestätigen', true, null ) );
gleich( 'Die Seite ist nicht für Suchmaschinen und Zwischenspeicher', array( preg_match( '/^X-Robots-Tag: noindex/mi', $a['kopf'] ), preg_match( '/^Cache-Control:.*no-store/mi', $a['kopf'] ), preg_match( '/^Referrer-Policy: no-referrer\r?$/mi', $a['kopf'] ), substr_count( $a['text'], '<h1' ) ), array( 1, 1, 1, 1 ) );
$falsch = substr( $an, 0, -1 ) . ( str_ends_with( $an, 'a' ) ? 'b' : 'a' );
gleich( 'Mit falschem Siegel geht nichts', array( $titel( $sende( $falsch, array() ) ), $titel( $sende( str_replace( 'nl=an', 'nl=ab', $an ), array() ) ), $zeile( 'erika@example.com' )->bestaetigt ), array( 'Dieser Link gilt nicht mehr', 'Dieser Link gilt nicht mehr', null ) );
gleich( 'Kaputte Links zeigen die normale Startseite', array_map( fn( $x ) => holen( '/?nl' . $x )['code'], array( '=an-1', '[]=an-1-aaaa', '=zz-1-aaaa', '=an-99999999999999999999-aaaa' ) ), array( 200, 200, 200, 200 ) );
gleich( 'Der Knopf bestätigt', array( $titel( $sende( $an, array() ) ), (bool) $zeile( 'erika@example.com' )->bestaetigt, dcw_nl_empfaenger() ), array( 'Du bist dabei', true, 1 ) );
$wann = $zeile( 'erika@example.com' )->bestaetigt;
gleich( 'Noch ein Klick ändert nichts', array( $titel( holen( $an ) ), $titel( $sende( $an, array() ) ), $zeile( 'erika@example.com' )->bestaetigt ), array( 'Du bist dabei', 'Du bist dabei', $wann ) );
gleich( 'Wer schon dabei ist, bekommt auf der Website dieselbe Antwort', $formular( 'ERIKA@example.com' ), 'ok' );
$mails = $kasten();
gleich( '… und per Mail die Auskunft, ohne zweiten Eintrag', array( count( $mails ), str_contains( $mails[0]['text'], 'schon dabei' ), $link( $mails[0], 'an' ), $link( $mails[0], 'ab' ) !== '', (int) $wpdb->get_var( "SELECT COUNT(*) FROM $T" ) ), array( 1, true, '', true, 1 ) );
gleich( 'Falle für Programme: gefülltes Feld verschickt nichts', array( $formular( 'bot@example.com', array( 'dcw_website' => 'x' ) ), count( $kasten() ), $zeile( 'bot@example.com' ) ), array( 'ok', 0, null ) );
gleich( 'Ohne Häkchen keine Anmeldung', array( $formular( 'ohne@example.com', array( 'dcw_einwilligung' => '' ) ), count( $kasten() ) ), array( 'fehler', 0 ) );
gleich( 'Abgelehnte Adresse: Fehler, kein Empfänger', array( $formular( 'gibtsnicht@example.com' ), count( $kasten() ), (int) $zeile( 'gibtsnicht@example.com' )->antwort, get_option( 'dcw_nl_letzter_fehler' )['wer'], str_contains( get_option( 'dcw_nl_letzter_fehler' )['text'], '@' ) ), array( 'fehler', 0, 550, 'Postfach', false ) );
$formular( 'zweimal@example.com' );
$formular( 'zweimal@example.com' );
list( $e1, $e2 ) = $kasten();
$sende( $weg( $link( $e1, 'an' ) ), array() );
gleich( 'Zwei offene Anmeldungen ergeben einen Empfänger', array( $titel( $sende( $weg( $link( $e2, 'an' ) ), array() ) ), (int) $wpdb->get_var( "SELECT COUNT(*) FROM $T WHERE email = 'zweimal@example.com' AND bestaetigt IS NOT NULL" ) ), array( 'Du bist dabei', 1 ) );

/* ---------- Andrang ---------- */
$an_alle = fn() => array_column( $kasten(), 'an' );
$lauf    = function () { // Der Zeitplaner nimmt den Termin vor dem Lauf heraus.
	wp_clear_scheduled_hook( 'dcw_nl_warteschlange' );
	return dcw_nl_warteschlange();
};
$wpdb->query( "DELETE FROM $T" );
$alter( 3 );
$kasten();
$antworten = array();
for ( $i = 1; $i <= 45; $i++ ) {
	$antworten[] = dcw_nl_anmelden( "abend$i@example.com", 'test' );
}
gleich( 'Startabend mit neuem Postfach: 40 Mails sofort, fünf Leute warten', array( array_count_values( $antworten ), count( $an_alle() ), dcw_nl_wartende(), (bool) wp_next_scheduled( 'dcw_nl_warteschlange' ) ), array( array( 'ok' => 40, 'spaeter' => 5 ), 40, 5, true ) );
gleich( 'Das Formular sagt es auch so', array( $formular( 'abend46@example.com' ), count( $an_alle() ) ), array( 'spaeter', 0 ) );
gleich( 'Wer wartet und es noch einmal versucht, steht nur einmal da', array( $formular( 'ABEND46@example.com' ), (int) $wpdb->get_var( "SELECT COUNT(*) FROM $T WHERE email = 'abend46@example.com'" ) ), array( 'spaeter', 1 ) );
gleich( 'In derselben Stunde geht nichts mehr, der nächste Lauf steht an', array( $lauf(), count( $an_alle() ), (bool) wp_next_scheduled( 'dcw_nl_warteschlange' ) ), array( 0, 0, true ) );
gleich( 'Auch eine Ausgabe müsste warten', dcw_nl_frei( 'ausgabe' ), 0 );
$alter( 3 );
update_option( 'dcw_nl_verschickt', array( (int) floor( time() / 60 ) - 30 => array( 'an' => 38 ), (int) floor( time() / 60 ) - 70 => array( 'an' => 40 ) ), false );
gleich( 'Sind zwei Plätze frei, bekommen ihn die Ersten in der Reihe, nicht die Neuen', array( dcw_nl_anmelden( 'abend47@example.com', 'test' ), $lauf(), $an_alle() ), array( 'spaeter', 2, array( 'abend41@example.com', 'abend42@example.com' ) ) );
$alter( 3 );
gleich( 'Eine Stunde später kommen alle anderen dran, jeder einmal', array( $lauf(), $an_alle(), dcw_nl_wartende(), wp_next_scheduled( 'dcw_nl_warteschlange' ) ), array( 5, array( 'abend43@example.com', 'abend44@example.com', 'abend45@example.com', 'abend46@example.com', 'abend47@example.com' ), 0, false ) );
$alter( 3 );
$formular( 'warter@example.com' );
$kasten();
$regel( 'grenze 1' );
gleich( 'Sagt IONOS selbst „zu viele“, wird vorgemerkt statt verloren', array( $formular( 'vor@example.com' ), $formular( 'nach@example.com' ), $an_alle(), dcw_nl_wartende(), dcw_nl_frei( 'an' ), $lauf() ), array( 'ok', 'spaeter', array( 'vor@example.com' ), 1, 0, 0 ) );
$regel( '' );
$alter( 3 );
gleich( 'Danach kommt die Mail, und ihr Link gilt', array( $lauf(), count( $m = $kasten() ), $titel( $sende( $weg( $link( $m[0], 'an' ) ), array() ) ), (bool) $zeile( 'nach@example.com' )->bestaetigt, (int) $zeile( 'nach@example.com' )->antwort ), array( 1, 1, 'Du bist dabei', true, 250 ) );
$regel( 'spaeter' );
gleich( 'Streikt der Mailserver kurz, geht auch niemand verloren', array( $formular( 'streik@example.com' ), $lauf(), dcw_nl_wartende(), (bool) wp_next_scheduled( 'dcw_nl_warteschlange' ) ), array( 'spaeter', 0, 1, true ) );
$wpdb->query( $wpdb->prepare( "UPDATE $T SET wartet = %s WHERE wartet IS NOT NULL", wp_date( 'Y-m-d H:i:s', time() - 9 * HOUR_IN_SECONDS ) ) );
$GLOBALS['warnungen'] = array();
$lauf();
$lauf();
gleich( 'Dauert es länger als acht Stunden, kommt eine Warnung, ohne Adressen', array( count( $GLOBALS['warnungen'] ), str_contains( implode( $GLOBALS['warnungen'] ), '@example' ) ), array( 1, false ) );
$regel( '' );
gleich( '… und danach die Mail', array( $lauf(), $an_alle() ), array( 1, array( 'streik@example.com' ) ) );
update_option( 'dcw_nl_verschickt', array( (int) floor( time() / 60 ) => array( 'an' => 40 ) ), false );
gleich( 'Wer schon dabei ist, bekommt auch seine Auskunft später', array( $formular( 'nach@example.com' ), (int) $wpdb->get_var( "SELECT COUNT(*) FROM $T WHERE email = 'nach@example.com'" ) ), array( 'spaeter', 1 ) );
$alter( 3 );
$lauf();
$m = $kasten();
gleich( '… mit dem richtigen Text, und der Nachweis bleibt', array( count( $m ), str_contains( $m[0]['text'], 'schon dabei' ), (bool) $zeile( 'nach@example.com' )->bestaetigt ), array( 1, true, true ) );
update_option( 'dcw_nl_verschickt', array( (int) floor( time() / 60 ) => array( 'an' => 40 ) ), false );
$formular( 'nach@example.com' );
$wpdb->query( "UPDATE $T SET abgemeldet = '2026-12-30 12:00:00' WHERE email = 'nach@example.com'" );
$formular( 'alt@example.com' );
$wpdb->query( $wpdb->prepare( "UPDATE $T SET wartet = %s WHERE email = 'alt@example.com'", wp_date( 'Y-m-d H:i:s', time() - 49 * HOUR_IN_SECONDS ) ) );
$alter( 3 );
gleich( 'Abgemeldete und Anmeldungen von vorgestern fallen aus der Schlange', array( $lauf(), count( $an_alle() ), dcw_nl_wartende() ), array( 0, 0, 0 ) );
update_option( 'dcw_nl_verschickt', array( (int) floor( time() / 60 ) => array( 'an' => 40 ) ), false );
$wpdb->query( "DELETE FROM $T" );
for ( $i = 1; $i <= DCW_NL_WARTEN_MAX; $i++ ) {
	$wpdb->insert( $T, array( 'zeit' => current_time( 'mysql' ), 'email' => "reihe$i@example.com", 'text' => 't', 'weg' => 'postfach', 'schluessel' => bin2hex( random_bytes( 16 ) ), 'wartet' => current_time( 'mysql' ) ) );
}
gleich( 'Ist die Schlange voll, sagt das Formular es ehrlich und merkt sich nichts', array( $formular( 'zuviel@example.com' ), $zeile( 'zuviel@example.com' ), dcw_nl_wartende() ), array( 'andrang', null, DCW_NL_WARTEN_MAX ) );
$a = holen( '/?newsletter=andrang' )['text'];
$b = holen( '/?newsletter=spaeter' )['text'];
gleich( 'Beide Meldungen stehen im Formular', array( str_contains( $a, 'dcw-newsletter__meldung--andrang' ), str_contains( $b, 'Das kann ein paar Stunden dauern' ) ), array( true, true ) );
$alter( 60 );
$befehl = escapeshellarg( PHP_BINARY ) . ' -d openssl.cafile=' . escapeshellarg( $ziel . '/tls/ca.pem' ) . ' -r ' . escapeshellarg( '$_SERVER["HTTP_HOST"]="127.0.0.1"; require "' . $argv[1] . '/wp-load.php"; echo dcw_nl_warteschlange();' );
$laeufe = array_map( fn() => popen( $befehl . ' 2>/dev/null', 'r' ), range( 1, 3 ) );
$zahlen = array_map( fn( $l ) => (int) stream_get_contents( $l ), $laeufe );
array_map( 'pclose', $laeufe );
wp_cache_flush();
$an = $an_alle();
gleich( 'Drei Läufe gleichzeitig: 100 Mails, keine doppelt, der Rest wartet', array( count( $an ), count( array_unique( $an ) ), array_sum( $zahlen ), dcw_nl_wartende() ), array( 100, 100, 100, DCW_NL_WARTEN_MAX - 100 ) );
$ip = function ( $zahl ) use ( $sende, $wpdb ) { // Ohne die Bremsen zu lösen, wie es $formular sonst tut.
	$wpdb->query( "DELETE FROM $wpdb->options WHERE option_name LIKE '%transient%dcw_nl_%'" );
	$da = array();
	for ( $i = 1; $i <= $zahl; $i++ ) {
		$zeit = time() - 10;
		$a    = $sende( '/wp-admin/admin-post.php', array( 'action' => 'dcw_newsletter', 'dcw_t' => $zeit, 'dcw_s' => wp_hash( 'dcw-nl|' . $zeit ), 'dcw_zurueck' => home_url( '/' ), 'dcw_email' => 1 === $i ? 'kaputt' : "kneipe$i@example.com", 'dcw_einwilligung' => '1' ) );
		$da[] = preg_match( '/^Location: .*newsletter=(\w+)/mi', $a['text'], $m ) ? $m[1] : '?';
	}
	wp_cache_flush();
	return array_count_values( $da );
};
$wpdb->query( "DELETE FROM $T" );
$alter( 60 );
gleich( 'Zwanzig Leute an einem Anschluss kommen durch, Tippfehler zählen nicht', $ip( 23 ), array( 'fehler' => 1, 'ok' => 20, 'voll' => 2 ) );
$kasten();

/* ---------- Eine Ausgabe ---------- */
// Zurück zu dem Stand, auf dem die nächsten Prüfungen aufbauen: zwei Empfänger.
$wpdb->query( "DELETE FROM $T" );
foreach ( array( 'erika@example.com', 'zweimal@example.com' ) as $email ) {
	$wpdb->insert( $T, array( 'zeit' => '2026-12-01 12:00:00', 'email' => $email, 'text' => 't', 'bestaetigt' => '2026-12-01 12:05:00', 'weg' => 'postfach', 'schluessel' => bin2hex( random_bytes( 16 ) ) ) );
}
$alter( 60 );
$beitrag = function ( $titel, $text = '' ) use ( &$neu ) {
	$id    = wp_insert_post( wp_slash( array( 'post_title' => $titel, 'post_status' => 'publish', 'post_content' => '<!-- wp:paragraph --><p>Erfundener Text.</p><!-- /wp:paragraph -->', 'post_date' => wp_date( 'Y-m-d H:i:s', time() - HOUR_IN_SECONDS ), 'meta_input' => array( 'dcw_beschreibung' => $text ) ) ) );
	$neu[] = $id;
	return $id;
};
foreach ( get_posts( array( 'numberposts' => -1 ) ) as $p ) {
	wp_update_post( array( 'ID' => $p->ID, 'post_date' => '2020-01-01 12:00:00', 'post_date_gmt' => '2020-01-01 11:00:00' ) ); // „Hallo Welt“ soll nicht mit in die Mail.
}
$b1 = $beitrag( 'Wer köpft hier „die“ Tore & warum?', 'Fünfzehn Kopfballtore {{ unsubscribe }} in einer Saison.' );
$b2 = $beitrag( 'Zweiter Beitrag', 'Noch ein Text.' );
delete_option( 'dcw_nl_ausgabe' );
update_option( 'dcw_spieltag', array( 'gegner' => 'Musterstadt', 'anstoss' => wp_date( 'Y-m-d\T15:30', time() + 3 * DAY_IN_SECONDS ), 'ort' => 'heim', 'wettbewerb' => 'Bundesliga', 'runde' => '17. Spieltag', 'link' => '' ) );
$r = dcw_nl_testmail( 'probe@example.org' );
$m = $kasten();
gleich( 'Testmail geht nur an die eine Adresse', array( $r[0], count( $m ), $m[0]['an'] ), array( true, 1, 'probe@example.org' ) );
gleich( 'Ihr Abmeldelink meldet niemanden ab', array( $titel( $sende( $weg( $link( $m[0], 'ab' ) ), array() ) ), dcw_nl_empfaenger() ), array( 'Das war nur ein Test', 2 ) );
$muster = $m[0];

$leute = function ( $zahl, $vorn = 'leser' ) use ( $wpdb, $T ) {
	for ( $i = 1; $i <= $zahl; $i++ ) {
		$wpdb->insert( $T, array( 'zeit' => '2026-12-01 12:00:00', 'email' => "$vorn$i@example.com", 'text' => 't', 'bestaetigt' => '2026-12-01 12:05:00', 'weg' => 'postfach', 'schluessel' => bin2hex( random_bytes( 16 ) ) ) );
	}
};
$leute( 30 );
$formular( 'offen@example.com' );
$kasten();
$weiter = function () {
	dcw_nl_versand_merken( array( 'naechster' => 0, 'letzter' => 0 ) );
	$GLOBALS['alter']( 60 );
	return dcw_nl_lauf();
};
$r = dcw_nl_losschicken();
$v = dcw_nl_versand();
gleich( 'Freigegeben, aber noch keine Mail raus', array( $r[0], $v['status'], $v['nr'], count( $kasten() ), (bool) wp_next_scheduled( 'dcw_nl_lauf' ) ), array( true, 'geplant', 1, 0, true ) );
gleich( 'Ein zweites Mal geht nicht', dcw_nl_losschicken()[0], false );
gleich( 'Nächste Ausgabe ist leer, die Beiträge gelten als verschickt', array( dcw_nl_auswahl( dcw_nl_ausgabe() ), dcw_nl_ausgabe()['schon'] ), array( array(), array( $b2, $b1 ) ) );
gleich( 'Erster Schub: 25 Mails', array( dcw_nl_lauf(), count( $alle = $kasten() ), dcw_nl_versand()['status'] ), array( 25, 25, 'laeuft' ) );
gleich( 'Direkt danach ist Pause', array( dcw_nl_lauf(), count( $kasten() ) ), array( 0, 0 ) );
$leute( 1, 'spaet' );
$wpdb->update( $T, array( 'bestaetigt' => wp_date( 'Y-m-d H:i:s', time() + 60 ) ), array( 'email' => 'spaet1@example.com' ) );
gleich( 'Zweiter Schub: der Rest', array( $weiter(), dcw_nl_versand()['status'], wp_next_scheduled( 'dcw_nl_lauf' ) ), array( 7, 'fertig', false ) );
$alle = array_merge( $alle, $kasten() );
$an   = array_column( $alle, 'an' );
gleich( 'Alle 32 Bestätigten genau einmal, sonst niemand', array( count( $an ), count( array_unique( $an ) ), array_intersect( $an, array( 'offen@example.com', 'spaet1@example.com', 'gibtsnicht@example.com' ) ) ), array( 32, 32, array() ) );
$m = $alle[0];
gleich( 'Jede Mail trägt ihren eigenen Abmeldelink', array( count( array_unique( array_map( fn( $x ) => $link( $x, 'ab' ), $alle ) ) ), array_filter( $alle, fn( $x ) => ! str_contains( $x['kopf'], 'List-Unsubscribe: <' . $link( $x, 'ab' ) . '>' ) || ! str_contains( $x['html'], esc_url( $link( $x, 'ab' ) ) ) ) ), array( 32, array() ) );
gleich( 'Abmelden mit einem Klick im Postfach ist angekündigt', preg_match( '/^List-Unsubscribe-Post: List-Unsubscribe=One-Click\r?$/m', $m['kopf'] ), 1 );
gleich( 'Kein Platzhalter bleibt stehen, auch keiner aus einem Beitrag', array( preg_match( '/\{\{/', $m['html'] . $m['text'] ), substr_count( $m['text'], $link( $m, 'ab' ) ), str_contains( $m['text'], 'Wer köpft hier „die“ Tore & warum?' ), str_contains( $m['text'], 'Nächstes Spiel: Gladbach – Musterstadt' ) ), array( 0, 1, true, true ) );
gleich( 'In keiner Mail steht eine fremde Adresse', array_filter( $alle, fn( $x ) => preg_match_all( '/[\w.]+@example\.com/', $x['roh'], $t ) && array_diff( $t[0], array( $x['an'] ) ) ), array() );
gleich( 'Keine Zeile länger als erlaubt', max( array_map( 'strlen', explode( "\r\n", $m['roh'] ) ) ) <= 998, true );
gleich( 'Verlauf kennt die Ausgabe', array( get_option( 'dcw_nl_verlauf' )[0]['nr'], get_option( 'dcw_nl_verlauf' )[0]['raus'] ), array( 1, 32 ) );

/* ---------- Abmelden ---------- */
$opfer = $alle[3];
$ab    = $weg( $link( $opfer, 'ab' ) );
gleich( 'Nur öffnen meldet niemanden ab', array( $titel( holen( $ab ) ), $knopf( holen( $ab ) ), $zeile( $opfer['an'] )->abgemeldet ), array( 'Newsletter abbestellen', true, null ) );
gleich( 'Ein Klick im Postfach (RFC 8058) meldet ab', array( $sende( $ab, array( 'List-Unsubscribe' => 'One-Click' ) )['code'], (bool) $zeile( $opfer['an'] )->abgemeldet, $zeile( $opfer['an'] )->grund ), array( 200, true, 'selbst' ) );
gleich( 'Danach steht da, dass es geklappt hat', array( $titel( holen( $ab ) ), $knopf( holen( $ab ) ) ), array( 'Du bist abgemeldet', false ) );
update_option( 'dcw_start', array( 'an' => '1', 'text' => 'Noch zu' ) );
$opfer = $alle[4];
gleich( 'Abmelden geht auch hinter der Hinweisseite', array( holen( '/' )['code'], $titel( $sende( $weg( $link( $opfer, 'ab' ) ), array() ) ), (bool) $zeile( $opfer['an'] )->abgemeldet ), array( 503, 'Du bist abgemeldet', true ) );
delete_option( 'dcw_start' );
$formular( $opfer['an'] );
$e1 = $kasten()[0];
gleich( 'Neu anmelden nach der Abmeldung braucht eine neue Bestätigung', array( $link( $e1, 'an' ) !== '', dcw_nl_dabei( $opfer['an'] ) ), array( true, null ) );
$sende( $weg( $link( $e1, 'an' ) ), array() );
gleich( 'Der alte Abmeldelink zeigt „abgemeldet“, der neue Eintrag bleibt', array( $titel( holen( $weg( $link( $opfer, 'ab' ) ) ) ), (bool) dcw_nl_dabei( $opfer['an'] ) ), array( 'Du bist abgemeldet', true ) );

/* ---------- Störungen ---------- */
$start = function ( $zahl ) use ( $wpdb, $T, $leute, $beitrag, $kasten ) {
	$wpdb->query( "DELETE FROM $T" );
	$leute( $zahl );
	$beitrag( 'Neuer Beitrag ' . wp_rand() );
	$GLOBALS['warnungen'] = array();
	$wpdb->query( "DELETE FROM $wpdb->options WHERE option_name LIKE '%transient%dcw_nl_%'" );
	wp_cache_flush();
	$GLOBALS['alter']( 60 );
	$kasten();
	return dcw_nl_losschicken();
};
$start( 8 );
$regel( 'grenze 3' );
gleich( 'Grenze von IONOS erreicht: eine Stunde Pause', array( dcw_nl_lauf(), dcw_nl_versand()['status'], round( ( dcw_nl_versand()['naechster'] - time() ) / 60 ), dcw_nl_versand_zahlen( dcw_nl_versand() )['offen'] ), array( 3, 'laeuft', 60.0, 5 ) );
$regel( '' );
$an = array_column( $kasten(), 'an' );
gleich( 'Danach kommen genau die übrigen dran', array( $weiter(), count( array_unique( array_merge( $an, array_column( $kasten(), 'an' ) ) ) ), dcw_nl_versand()['status'] ), array( 5, 8, 'fertig' ) );

$start( 40 );
$GLOBALS['alter']( 3 );
dcw_nl_lauf();
$a = count( $kasten() );
dcw_nl_versand_merken( array( 'naechster' => 0, 'letzter' => time() - HOUR_IN_SECONDS ) );
dcw_nl_lauf();
$b = count( $kasten() );
dcw_nl_versand_merken( array( 'naechster' => 0, 'letzter' => time() - HOUR_IN_SECONDS ) );
gleich( 'Mit neuem Postfach gehen von einer Ausgabe 32 Mails in der Stunde raus, das ist keine Panne', array( $a, $b, dcw_nl_lauf(), count( $kasten() ), dcw_nl_versand()['status'], dcw_nl_versand()['pannen'] ), array( 25, 7, 0, 0, 'laeuft', 0 ) );
gleich( 'Neue Anmeldungen kommen währenddessen noch durch', array( $formular( 'neben@example.com' ), count( $kasten() ) ), array( 'ok', 1 ) );
gleich( 'Eine Stunde später der Rest', array( $weiter(), count( $kasten() ), dcw_nl_versand()['status'] ), array( 8, 8, 'fertig' ) );

$start( 3 );
$regel( 'spaeter' );
for ( $i = 1; $i < DCW_NL_PANNEN; $i++ ) {
	$weiter();
}
$vorher = dcw_nl_versand()['status'];
$weiter();
gleich( 'Der Server will lange nicht: anhalten und einmal Bescheid geben', array( $vorher, dcw_nl_versand()['status'], count( $GLOBALS['warnungen'] ), count( $kasten() ), wp_next_scheduled( 'dcw_nl_lauf' ) ), array( 'laeuft', 'angehalten', 1, 0, false ) );
$regel( '' );
gleich( 'Weiter verschicken holt alles nach', array( dcw_nl_versand_steuern( 'weiter' )[0], dcw_nl_lauf(), count( $kasten() ), dcw_nl_versand()['status'] ), array( true, 3, 3, 'fertig' ) );

$start( 9 );
$regel( 'zu' );
dcw_nl_lauf();
gleich( 'Jede Adresse abgelehnt: anhalten, niemand verliert den Newsletter', array( dcw_nl_versand()['status'], dcw_nl_empfaenger(), (int) $wpdb->get_var( "SELECT SUM(fehler) + SUM(ausgabe) FROM $T" ) ), array( 'angehalten', 9, 0 ) );
$regel( 'nein' );
dcw_nl_versand_steuern( 'weiter' );
dcw_nl_lauf();
gleich( 'Mail selbst abgelehnt: anhalten', array( dcw_nl_versand()['status'], str_contains( dcw_nl_versand()['grund'], '554' ), dcw_nl_versand_zahlen( dcw_nl_versand() )['offen'] ), array( 'angehalten', true, 9 ) );
$regel( '' );
dcw_nl_versand_steuern( 'weiter' );
gleich( 'Nach beiden Störungen bekommt jeder genau eine Mail', array( dcw_nl_lauf(), count( array_unique( array_column( $kasten(), 'an' ) ) ) ), array( 9, 9 ) );

$start( 3 );
$leute( 1, 'gibtsnicht@example.com,' ); // wird gleich umbenannt
$wpdb->query( "UPDATE $T SET email = 'gibtsnicht@example.com' WHERE email LIKE 'gibtsnicht%'" );
$leute( 1, 'x' );
$wpdb->query( "UPDATE $T SET email = 'spaeter@example.com' WHERE email = 'x1@example.com'" );
$leute( 2, 'danach' );
dcw_nl_lauf();
$z = $zeile( 'gibtsnicht@example.com' );
gleich( 'Einzelne abgelehnte Adresse hält die anderen nicht auf', array( array_column( $kasten(), 'an' ), (int) $z->fehler, $z->abgemeldet, dcw_nl_versand_zahlen( dcw_nl_versand() )['offen'] ), array( array( 'leser1@example.com', 'leser2@example.com', 'leser3@example.com', 'danach1@example.com', 'danach2@example.com' ), 1, null, 1 ) );
dcw_nl_versand_steuern( 'abbrechen' );
gleich( 'Abgebrochen', array( dcw_nl_versand()['status'], $weiter(), count( $kasten() ) ), array( 'abgebrochen', 0, 0 ) );

$start( 1 );
$leute( 1, 'y' );
$wpdb->query( "UPDATE $T SET email = 'abbruch@example.com' WHERE email = 'leser1@example.com'" );
dcw_nl_lauf();
$weiter();
gleich( 'Bricht die Leitung nach der Übertragung ab, kommt die Mail nicht doppelt', array( array_column( $kasten(), 'an' ), dcw_nl_versand()['status'], (int) $zeile( 'abbruch@example.com' )->ausgabe === dcw_nl_versand()['nr'] ), array( array( 'y1@example.com' ), 'fertig', true ) );

$start( 20 );
$befehl = escapeshellarg( PHP_BINARY ) . ' -d openssl.cafile=' . escapeshellarg( $ziel . '/tls/ca.pem' ) . ' -r ' . escapeshellarg( '$_SERVER["HTTP_HOST"]="127.0.0.1"; require "' . $argv[1] . '/wp-load.php"; echo dcw_nl_lauf();' );
$laeufe = array_map( fn() => popen( $befehl . ' 2>/dev/null', 'r' ), range( 1, 4 ) );
$zahlen = array_map( fn( $l ) => (int) stream_get_contents( $l ), $laeufe );
array_map( 'pclose', $laeufe );
wp_cache_flush();
$an = array_column( $kasten(), 'an' );
gleich( 'Vier Läufe gleichzeitig: niemand bekommt zwei Mails', array( count( $an ), count( array_unique( $an ) ), array_sum( $zahlen ) ), array( 20, 20, 20 ) );

fdp_tresor_schreiben( array( 'passwort' => 'falsch' ) + $tresor );
$wpdb->query( "DELETE FROM $wpdb->options WHERE option_name LIKE '%transient%dcw_nl_%'" );
wp_cache_flush();
$GLOBALS['warnungen'] = array();
gleich( 'Falsches Passwort bei einer Anmeldung: Fehler und eine Warnung', array( dcw_nl_anmelden( 'neu@example.com', 'test' ), dcw_nl_anmelden( 'neu@example.com', 'test' ), dcw_nl_wartende(), count( $GLOBALS['warnungen'] ), str_contains( implode( $GLOBALS['warnungen'] ), '@example.com' ) ), array( 'fehler', 'fehler', 0, 1, false ) );
$start( 2 );
dcw_nl_lauf();
$erst = dcw_nl_versand()['status'];
$was  = str_contains( dcw_nl_versand()['grund'], '535' );
dcw_nl_versand_steuern( 'weiter' );
dcw_nl_lauf();
gleich( 'Falsches Passwort: anhalten, und eine Stunde lang kein neuer Versuch', array( $erst, $was, str_contains( dcw_nl_versand()['grund'], 'neu eingeben' ), count( $kasten() ), count( $GLOBALS['warnungen'] ) ), array( 'angehalten', true, true, 0, 2 ) );
fdp_tresor_schreiben( $tresor );
dcw_nl_versand_steuern( 'weiter' );
gleich( 'Mit dem richtigen geht es sofort weiter', array( dcw_nl_lauf(), count( $kasten() ) ), array( 2, 2 ) );

/* ---------- Planen ---------- */
$start( 2 );
dcw_nl_versand_steuern( 'abbrechen' );
$b = $beitrag( 'Geplanter Beitrag' );
$r = dcw_nl_losschicken( time() + 2 * DAY_IN_SECONDS );
$v = dcw_nl_versand();
gleich( 'Geplant: bis dahin geht nichts raus', array( $r[0], dcw_nl_lauf(), $v['status'], abs( wp_next_scheduled( 'dcw_nl_lauf' ) - $v['ab'] ) < 2 ), array( true, 0, 'geplant', true ) );
gleich( 'In der Mail steht der Tag des Versands', array( str_contains( $v['html'], wp_date( 'j. F Y', $v['ab'] ) ), str_contains( $v['html'], 'Musterstadt' ) ), array( true, true ) );
wp_update_post( array( 'ID' => $b, 'post_status' => 'draft' ) );
dcw_nl_versand_merken( array( 'ab' => time() - 1 ) );
dcw_nl_lauf();
gleich( 'Verschwindet der Beitrag vorher, hält alles an', array( dcw_nl_versand()['status'], count( $kasten() ), count( $GLOBALS['warnungen'] ) ), array( 'angehalten', 0, 1 ) );
dcw_nl_versand_steuern( 'abbrechen' );
$beitrag( 'Für übernächste Woche' );
dcw_nl_losschicken( time() + 5 * DAY_IN_SECONDS );
gleich( 'Nach dem Anpfiff steht das Spiel nicht mehr drin', str_contains( dcw_nl_versand()['html'], 'Musterstadt' ), false );
dcw_nl_versand_steuern( 'abbrechen' );
gleich( 'Termine in der Vergangenheit und in weiter Ferne gehen nicht', array( dcw_nl_losschicken( time() - DAY_IN_SECONDS )[0], dcw_nl_losschicken( time() + 40 * DAY_IN_SECONDS )[0] ), array( false, false ) );

/* ---------- Mails, die zurückkommen ---------- */
$urteile = array(
	'Status: 5.1.1'                                                            => 'tot',
	'Status: 5.2.1'                                                            => 'tot',
	'Status: 5.2.2'                                                            => 'panne',
	'Status: 5.7.1'                                                            => 'abgewiesen',
	'Status: 5.1.8'                                                            => 'abgewiesen',
	"Action: delayed\nStatus: 4.4.1"                                           => '',
	"Action: failed\nStatus: 4.4.7"                                            => 'panne',
	'host: mx.example.com (5.1.1.9) reason: 552 mailbox full'                  => 'panne',
	'reason: 550 Requested action not taken: mailbox unavailable'              => 'tot',
	'reason: 550 User unknown'                                                 => 'tot',
	'reason: 550 5.7.26 Unauthenticated email from example.org'                => 'abgewiesen',
	'reason: 554 message rejected due to spam content'                         => 'abgewiesen',
	'550-5.1.1 The email account that you tried to reach does not exist'       => 'tot',
	'host: 10.5.1.1 said: 421 try later'                                       => 'panne',
);
gleich( 'Urteile über Fehlermeldungen', array_map( 'dcw_nl_urteil', array_keys( $urteile ) ), array_values( $urteile ) );
$start( 8 );
dcw_nl_lauf();
$raus = array_column( $kasten(), null, 'an' );
$nr   = dcw_nl_versand()['nr'];
$kopf = fn( $an ) => preg_replace( '/\r?\n/', "\r\n", "Return-Path: <kontakt@example.org>\nReceived: from [192.0.2.1] by mrelay.example.org id 5.1.1\n" ) . preg_split( '/\r?\n\r?\n/', $raus[ $an ]['roh'] )[0] . "\r\n";
$ionos = fn( $an, $grund ) => "From: Mail Delivery System <mailer-daemon@example.net>\r\nTo: kontakt@example.org\r\nSubject: Mail delivery failed: returning message to sender\r\nMessage-ID: <weg$an>\r\nReceived: from x by y id 5.1.1\r\n\r\nThis message was created automatically by mail delivery software.\r\n\r\nA message that you sent could not be delivered to one or more of its recipients.\r\nThe following address failed:\r\n\r\n$an:\r\nSMTP error from remote server for RCPT TO command, host: mx.example.com (192.0.2.7) reason: $grund\r\n\r\n--- The header of the original message is following. ---\r\n\r\n" . $kopf( $an );
$norm  = fn( $an, $action, $status ) => "From: MAILER-DAEMON@mx.example.net\r\nTo: kontakt@example.org\r\nSubject: Undelivered\r\nContent-Type: multipart/report; report-type=delivery-status; boundary=\"g\"\r\n\r\n--g\r\nContent-Type: text/plain\r\n\r\nSorry.\r\n\r\n--g\r\nContent-Type: message/delivery-status\r\n\r\nReporting-MTA: dns; mx.example.net\r\n\r\nFinal-Recipient: rfc822; $an\r\nAction: $action\r\nStatus: $status\r\n\r\n--g\r\nContent-Type: text/rfc822-headers\r\n\r\n" . $kopf( $an ) . "\r\n--g--\r\n";
dcw_nl_postfach_laden();
$imap = fdp_imap();
foreach ( array( 'Spam', 'INBOX' ) as $ordner ) {
	$imap->oeffnen( $ordner, true );
	$rein[ $ordner ] = max( 0, ...$imap->suchen() );
}
$vorher    = $imap->anzahl;
$meldungen = array(
	$ionos( 'leser1@example.com', '550 5.1.1 User unknown' ),
	$ionos( 'leser2@example.com', '552 5.2.2 mailbox full' ),
	$norm( 'leser3@example.com', 'failed', '5.1.1' ),
	$norm( 'leser4@example.com', 'delayed', '4.4.1' ),
	$norm( 'leser5@example.com', 'failed', '5.7.1' ),
	str_replace( 'fdnl.' . $nr . '.', 'fdnl.' . ( $nr + 1 ) . '.', $norm( 'leser6@example.com', 'failed', '5.1.1' ) ), // gefälschte Kennung
	"From: Leser <leser7@example.com>\r\nTo: kontakt@example.org\r\nSubject: Re: Newsletter\r\nReferences: " . ( preg_match( '/<fdnl\.[^>]+>/', $raus['leser7@example.com']['kopf'], $t ) ? $t[0] : '' ) . "\r\n\r\nSuper! 550 5.1.1 User unknown\r\n",
	"From: Mailer-Daemon@example.net\r\nTo: kontakt@example.org\r\nSubject: Andere Mail\r\n\r\n550 5.1.1 User unknown, eine ganz andere Mail.\r\n",
);
foreach ( $meldungen as $x ) {
	$imap->ablegen( 'INBOX', $x, '' );
}
$imap->ablegen( 'Spam', $norm( 'leser8@example.com', 'failed', '5.1.1' ), '' );
$imap->schliessen();
gleich( 'Rückläufer gefunden', dcw_nl_ruecklauf(), 5 );
$lage = array();
foreach ( range( 1, 8 ) as $n ) {
	$z      = $zeile( "leser$n@example.com" );
	$lage[] = $n . ( $z->abgemeldet ? 'weg' : 'da' ) . $z->fehler . ( $z->grund ? $z->grund[0] : '' );
}
gleich( 'Tote Adressen sind raus, volle und abgewiesene bleiben', $lage, array( '1weg1u', '2da1', '3weg1u', '4da0', '5da0', '6da0', '7da0', '8weg1u' ) );
$imap = fdp_imap();
$imap->oeffnen( 'INBOX' );
$uids = array_slice( $imap->suchen(), 0, 8 );
$rot  = $imap->holen( $uids, 'FLAGS' );
ksort( $rot );
gleich( 'Nur unsere Rückläufer gelten als gelesen, gelöscht ist nichts', array( $imap->anzahl - $vorher, implode( '', array_map( fn( $x ) => in_array( '\Seen', (array) $x['FLAGS'], true ) ? 'g' : '-', array_values( $rot ) ) ) ), array( 8, 'ggggg---' ) );
gleich( 'Noch einmal nachsehen zählt nichts doppelt', array( dcw_nl_ruecklauf(), (int) $zeile( 'leser2@example.com' )->fehler ), array( 0, 1 ) );
gleich( 'Der Verlauf nennt die Zahl', get_option( 'dcw_nl_verlauf' )[0]['zurueck'], 5 );
$imap->schliessen();
$z = $zeile( 'leser2@example.com' );
dcw_nl_kam_nicht_an( $z->id, $nr + 1, 'panne' );
$zwei = (bool) $zeile( 'leser2@example.com' )->abgemeldet;
dcw_nl_kam_nicht_an( $z->id, $nr + 2, 'panne' );
gleich( 'Dreimal hintereinander voll: dann ist Schluss', array( $zwei, $zeile( 'leser2@example.com' )->grund ), array( false, 'unzustellbar' ) );
$z = $zeile( 'leser4@example.com' );
foreach ( array( 1, 2, 4, 5 ) as $n ) {
	dcw_nl_kam_nicht_an( $z->id, $nr + $n, 'panne' );
}
gleich( 'Kam dazwischen eine an, zählt es von vorn', array( (int) $zeile( 'leser4@example.com' )->fehler, $zeile( 'leser4@example.com' )->abgemeldet ), array( 2, null ) );
$GLOBALS['warnungen'] = array();
foreach ( range( 1, 6 ) as $n ) {
	dcw_nl_kam_nicht_an( $zeile( 'leser5@example.com' )->id, $nr + $n, 'abgewiesen' );
}
gleich( 'Wer uns als Spam abweist, fliegt nie raus', $zeile( 'leser5@example.com' )->abgemeldet, null );

/* ---------- Löschfristen ---------- */
$wpdb->query( "DELETE FROM $T" );
$tag = fn( $n ) => wp_date( 'Y-m-d H:i:s', time() - $n * DAY_IN_SECONDS );
foreach ( array( array( 'alt-offen', 31, null, null ), array( 'neu-offen', 29, null, null ), array( 'dabei', 400, 400, null ), array( 'lange-weg', 1900, 1890, 1600 ), array( 'gerade-weg', 90, 80, 31 ) ) as $x ) {
	$wpdb->insert( $T, array( 'email' => $x[0] . '@example.com', 'text' => 't', 'weg' => 'postfach', 'antwort' => 250, 'schluessel' => 'x', 'zeit' => $tag( $x[1] ), 'bestaetigt' => $x[2] ? $tag( $x[2] ) : null, 'abgemeldet' => $x[3] ? $tag( $x[3] ) : null ) );
}
$GLOBALS['warnungen'] = array();
dcw_af_newsletter();
gleich( 'Nie bestätigte nach 30 Tagen weg, Nachweise nach drei Jahren, ohne Brevo zu vermissen', array( $wpdb->get_col( "SELECT email FROM $T ORDER BY id" ), $GLOBALS['warnungen'] ), array( array( 'neu-offen@example.com', 'dabei@example.com', 'gerade-weg@example.com' ), array() ) );

/* ---------- Umzug zu Brevo ---------- */
$brevo = array();
$code  = 201;
add_filter( 'pre_http_request', function ( $r, $a, $u ) use ( &$brevo, &$code ) {
	if ( ! str_contains( $u, 'api.brevo.com/v3/' ) ) {
		return $r;
	}
	$brevo[] = $a['method'] . ' ' . preg_replace( '#^.*/v3/|\?.*$#', '', $u ) . ' ' . $a['body'];
	return array( 'response' => array( 'code' => 'PUT' === $a['method'] ? 204 : $code ), 'body' => '{"id":1}', 'headers' => array(), 'cookies' => array() );
}, 10, 3 );
$wpdb->query( "DELETE FROM $T" );
$leute( 3 );
$formular( 'offen@example.com' );
$kasten();
gleich( 'Umzug nur, wenn Brevo gewählt ist', array( dcw_nl_umziehen()[0], $brevo ), array( false, array() ) );
update_option( 'dcw_newsletter', array( 'weg' => 'brevo', 'an' => '1', 'api_key' => 'k', 'liste' => '7', 'vorlage' => '1', 'pixel' => '1' ) );
gleich( 'Mit Brevo passt der Abschnitt zum Datenschutz nicht mehr: kein Formular', dcw_nl_bereit(), false );
$code = 500;
$r    = dcw_nl_umziehen();
gleich( 'Störung bei Brevo: nichts geht verloren', array( $r[0], dcw_nl_empfaenger() ), array( false, 3 ) );
$code  = 201;
$brevo = array();
$r     = dcw_nl_umziehen();
gleich( 'Alle Bestätigten ziehen um, offene nicht', array( $r[0], $brevo[0], count( $brevo ), dcw_nl_empfaenger(), $zeile( 'offen@example.com' )->weg ), array( true, 'POST contacts {"email":"leser1@example.com","listIds":[7],"updateEnabled":true}', 3, 0, 'postfach' ) );
$brevo = array();
gleich( 'Ein alter Abmeldelink meldet auch bei Brevo ab', array( dcw_nl_abmelden( 'leser2@example.com', 'selbst' ), $brevo, (bool) $zeile( 'leser2@example.com' )->abgemeldet ), array( true, array( 'PUT contacts/leser2%40example.com {"unlinkListIds":[7]}' ), true ) );
gleich( 'Über das Postfach geht mit Brevo keine Ausgabe mehr raus', dcw_nl_losschicken()[0], false );

/* ---------- Die Seiten in der Verwaltung ---------- */
update_option( 'dcw_newsletter', array( 'an' => '1' ) );
$start( 3 );
ob_start();
dcw_nl_ausgabe_seite();
$html = ob_get_clean();
gleich( 'Läuft eine Ausgabe, gibt es nur Anhalten und Abbrechen', array( str_contains( $html, 'value="anhalten"' ), str_contains( $html, 'value="los"' ) ), array( true, false ) );
dcw_nl_versand_steuern( 'abbrechen' );
$beitrag( 'Nächster' );
ob_start();
dcw_nl_ausgabe_seite();
$html = ob_get_clean();
gleich( 'Sonst der Knopf mit Zahl der Empfänger und Häkchen', array( str_contains( $html, 'diese Mail an 3 Leute verschicken' ), preg_match( '/name="sicher" value="1" required/', $html ), str_contains( $html, 'Brevo' ) ), array( true, 1, false ) );
ob_start();
dcw_nl_seite();
$html = ob_get_clean();
gleich( 'Einstellungen: alles erledigt, Passwort nirgends', array( substr_count( $html, 'yes-alt' ), substr_count( $html, 'fehlt noch' ), str_contains( $html, 'geheim' ) ), array( 3, 0, false ) );
$s = dcw_nl_bereinigen( array( 'weg' => 'quatsch', 'an' => 'x' ) );
gleich( 'Eingaben werden bereinigt', array( $s['weg'], $s['an'] ), array( 'postfach', '1' ) );

if ( ! empty( $argv[2] ) ) {
	wp_mkdir_p( $argv[2] );
	file_put_contents( $argv[2] . '/ausgabe.html', $muster['html'] );
	file_put_contents( $argv[2] . '/ausgabe.txt', $muster['text'] );
	file_put_contents( $argv[2] . '/ausgabe.eml', $muster['roh'] );
}
ende();
