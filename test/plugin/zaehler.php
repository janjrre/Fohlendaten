<?php
/** Der Besucherzähler: was zählt, was nicht, was in der Tabelle steht und was die Übersicht daraus macht. Aufruf: php zaehler.php <ordner> */
require __DIR__ . '/laden.php';
require_once DCW_DIR . 'inc/zaehler-seite.php';
global $wpdb;
$t   = dcw_zl_tabelle();
$alt = array();
foreach ( array( 'dcw_start', 'dcw_speicher', 'dcw_zaehler', 'permalink_structure' ) as $o ) {
	$alt[ $o ] = get_option( $o );
}
delete_option( 'dcw_start' );
delete_option( 'dcw_zaehler' );
if ( ! $alt['permalink_structure'] ) {
	update_option( 'permalink_structure', '/%postname%/' );
	flush_rewrite_rules();
}
// Auf einer frischen Website stehen viele Aufgaben an, und jede Änderung leert den Speicher. Solange hier geprüft wird, warten sie.
set_transient( 'doing_cron', sprintf( '%.22F', microtime( true ) + 540 ) );

const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1';
$neu     = fn( $titel, $mehr = array() ) => wp_insert_post( $mehr + array( 'post_title' => $titel, 'post_name' => sanitize_title( $titel ), 'post_content' => "Text zu $titel.", 'post_status' => 'publish' ) );
$mensch  = fn( $mehr = array() ) => array_merge( array( 'User-Agent: ' . IPHONE, 'Accept: text/html,application/xhtml+xml', 'Accept-Language: de-DE', 'Sec-Fetch-Dest: document', 'Sec-Fetch-Mode: navigate' ), $mehr ?: array( 'Sec-Fetch-Site: none' ) );
$intern  = array( 'Sec-Fetch-Site: same-origin', 'Referer: ' . home_url( '/' ) );
// Gezählt wird, nachdem die Seite verschickt ist. Deshalb kurz warten.
$stand   = function () use ( $wpdb, $t ) {
	usleep( 250000 );
	$aus = array();
	foreach ( $wpdb->get_results( "SELECT art, wert, zahl FROM $t ORDER BY art, wert" ) as $z ) {
		$aus[ $z->art . ' ' . $z->wert ] = (int) $z->zahl;
	}
	return $aus;
};
$leer    = fn() => $wpdb->query( "DELETE FROM $t" );

$a  = $neu( 'Zähler Anton' );
$b  = $neu( 'Zähler Berta & „Caesar“' );
$e  = $neu( 'Zähler Entwurf', array( 'post_status' => 'draft' ) );
$wa = str_replace( home_url(), '', get_permalink( $a ) );
$wb = str_replace( home_url(), '', get_permalink( $b ) );

/* Einschalten geht nur mit Datenschutzerklärung. */
$d      = get_page_by_path( 'datenschutz' );
$d_neu  = ! $d;
$d      = $d ? $d->ID : $neu( 'Datenschutz', array( 'post_type' => 'page' ) );
$d_text = get_post( $d )->post_content;
$d_wie  = get_post_status( $d );
wp_update_post( array( 'ID' => $d, 'post_content' => 'Noch ohne Zähler.', 'post_status' => 'publish' ) );
gleich( 'Ohne Abschnitt in der Datenschutzerklärung bleibt er aus', array( dcw_zl_schalten( true ), dcw_zl_an() ), array( 'datenschutz', false ) );
update_option( 'dcw_zaehler', array( 'an' => 1 ) ); // So wie WP-CLI, ohne die Seite „Besucher“.
gleich( 'Auch an der Seite „Besucher“ vorbei bleibt er aus', dcw_zl_an(), false );
wp_update_post( array( 'ID' => $d, 'post_content' => '<h2>Zählung der Seitenaufrufe</h2><p>Text.</p>' ) );
delete_option( 'dcw_zaehler' );
$wpdb->query( "DROP TABLE IF EXISTS $t" );
update_option( 'dcw_zaehler', array( 'an' => 1 ) );
gleich( 'Mit Abschnitt geht er so an, mit Tabelle und Schlüssel', array( dcw_zl_an(), $wpdb->get_var( "SELECT COUNT(*) FROM $t" ), dcw_zl_einstellungen()['seit'], strlen( dcw_zl_einstellungen()['schluessel'] ) ), array( true, '0', wp_date( 'Y-m-d' ), 40 ) );
delete_option( 'dcw_zaehler' );
gleich( 'Mit Abschnitt geht er an', array( dcw_zl_schalten( true ), dcw_zl_an(), dcw_zl_einstellungen()['seit'], strlen( dcw_zl_einstellungen()['schluessel'] ) ), array( 'an', true, wp_date( 'Y-m-d' ), 40 ) );
$leer();

/* Mit und ohne Speicher wird gleich gezählt. */
foreach ( array( '0' => 'frisch gebaut', '1' => 'aus dem Speicher' ) as $an => $wie ) {
	update_option( 'dcw_speicher', (string) $an );
	dcw_sp_neue_nummer();
	$leer();
	holen( $wa, $mensch() );
	$x = holen( $wa, $mensch( $intern ) );
	gleich( "$wie: zwei Aufrufe, ein Besuch", array( str_contains( $x['kopf'], 'X-Fohlendaten: Speicher' ), $stand() ), array( '1' === (string) $an, array( 'h ' => 1, "s $wa" => 2 ) ) );
	gleich( "$wie: kein Cookie, kein Skript", array( false !== stripos( $x['kopf'], 'set-cookie' ), str_contains( $x['text'], 'dcw_zaehler' ) ), array( false, false ) );
	$leer();
	holen( $wa . '?utm_source=instagram&igsh=abc', $mensch() );
	holen( $wa, $mensch( array( 'Sec-Fetch-Site: cross-site', 'Referer: https://www.google.com/' ) ) );
	gleich( "$wie: Herkunft ohne alles, was hinter dem Fragezeichen steht", $stand(), array( 'h Google' => 1, 'h Instagram' => 1, "s $wa" => 2 ) );

	$leer();
	$x = holen( '/?nl=ab-0-test', $mensch() );
	$y = holen( '/?nl=ab-0-test', $mensch( array_merge( $intern, array( 'Sec-Purpose: prefetch' ) ) ) );
	gleich( "$wie: die Seite hinter dem Abmeldelink zählt nicht als Startseite", array( $x['code'], str_contains( $x['text'], 'nur ein Test' ), str_contains( $y['text'], 'body:"' ), $stand() ), array( 200, true, false, array() ) );

	// Auf Vorrat geholt, danach angesehen.
	$leer();
	$x = holen( $wb, $mensch( array_merge( $intern, array( 'Sec-Purpose: prefetch' ) ) ) );
	gleich( "$wie: auf Vorrat geholt zählt noch nicht", $stand(), array() );
	preg_match( '/body:"([^"]+)"/', $x['text'], $zettel );
	$melden = function ( $was, $kopf = array() ) {
		$c = curl_init( ( getenv( 'BASIS' ) ?: 'http://127.0.0.1:8099' ) . '/?dcw_zaehler' );
		curl_setopt_array( $c, array( CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $was, CURLOPT_HTTPHEADER => array_merge( array( 'Content-Type: text/plain', 'User-Agent: ' . IPHONE ), $kopf ), CURLOPT_PROXY => '' ) );
		curl_exec( $c );
		return curl_getinfo( $c, CURLINFO_RESPONSE_CODE );
	};
	gleich( "$wie: angesehen zählt es einmal, ohne neuen Besuch", array( $melden( $zettel[1] ?? '' ), $stand() ), array( 204, array( "s $wb" => 1 ) ) );
	gleich( "$wie: das Skript landet nicht bei anderen", str_contains( holen( $wb, $mensch( $intern ) )['text'], 'dcw_zaehler' ), false );
	$leer();
	$melden( ( $zettel[1] ?? '' ) . 'x' );
	$melden( 'x' . ( $zettel[1] ?? '' ) );
	$melden( '' );
	$melden( $zettel[1] ?? '', array( 'DNT: 1' ) );
	gleich( "$wie: gefälschte Meldungen und solche mit Do Not Track zählen nicht", $stand(), array() );
}

/* Der Zettel: nur heute und gestern. */
$brief = function ( $tag ) {
	$daten = rtrim( strtr( base64_encode( wp_json_encode( array( $tag, '/x/', null, 'X' ) ) ), '+/', '-_' ), '=' );
	return $daten . '.' . dcw_zl_siegel( $daten );
};
gleich( 'Meldung von gestern gilt, von vorgestern nicht', array( dcw_zl_nachtragen( $brief( wp_date( 'Y-m-d', time() - DAY_IN_SECONDS ) ) ), dcw_zl_nachtragen( $brief( wp_date( 'Y-m-d', time() - 2 * DAY_IN_SECONDS ) ) ) ), array( true, false ) );

/* Was nicht zählt. */
$leer();
foreach ( array(
	'Angemeldet'             => array( '/', array( 'Cookie: wordpress_logged_in_abc=erika' ) ),
	'Do Not Track'           => array( '/', array( 'DNT: 1' ) ),
	'Global Privacy Control' => array( '/', array( 'Sec-GPC: 1' ) ),
	'Seite, die es nicht gibt' => array( '/gibt-es-nicht-' . $a . '/', array() ),
	'Suche'                  => array( '/?s=anton', array() ),
	'Feed'                   => array( '/feed/', array() ),
	'Schnittstelle'          => array( '/wp-json/', array() ),
	'Anmeldeseite'           => array( '/wp-login.php', array() ),
	'robots.txt'             => array( '/robots.txt', array() ),
	'Entwurf'                => array( '/?p=' . $e, array() ),
) as $was => list( $pfad, $kopf ) ) {
	holen( $pfad, $mensch( array_merge( array( 'Sec-Fetch-Site: none' ), $kopf ) ) );
	gleich( "Zählt nicht: $was", $stand(), array() );
}
$c = curl_init( ( getenv( 'BASIS' ) ?: 'http://127.0.0.1:8099' ) . '/' );
curl_setopt_array( $c, array( CURLOPT_NOBODY => true, CURLOPT_HTTPHEADER => $mensch(), CURLOPT_PROXY => '' ) );
curl_exec( $c );
gleich( 'Zählt nicht: nur nach dem Kopf gefragt', $stand(), array() );
holen( '/', array( 'User-Agent: Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)', 'Accept: text/html' ) );
holen( '/', array( 'User-Agent: curl/8.0' ) );
gleich( 'Programme: nur eine Zahl', $stand(), array( 'p ' => 2 ) );

/* Mensch oder Programm? */
$wer = function ( $kopf ) {
	foreach ( array( 'HTTP_USER_AGENT', 'HTTP_SEC_FETCH_DEST', 'HTTP_ACCEPT_LANGUAGE', 'HTTP_ACCEPT' ) as $k ) {
		unset( $_SERVER[ $k ] );
	}
	$_SERVER = $kopf + $_SERVER;
	return dcw_zl_mensch();
};
$auf   = array( 'HTTP_SEC_FETCH_DEST' => 'document' );
$frueh = array( 'HTTP_ACCEPT_LANGUAGE' => 'de-de', 'HTTP_ACCEPT' => 'text/html,application/xhtml+xml' );
foreach ( array(
	array( 'Chrome auf Windows', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', $auf, true ),
	array( 'Handy der Marke Cubot', 'Mozilla/5.0 (Linux; Android 13; CUBOT_P80) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Mobile Safari/537.36', $auf, true ),
	array( 'Instagram auf dem iPhone', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/22B83 Instagram 360.0.0 (iPhone15,2; iOS 18_1; de_DE; de; scale=3.00; 1179x2556)', $auf, true ),
	array( 'Google-App auf dem iPhone', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) GSA/340.3.699427450 Mobile/15E148 Safari/604.1', $auf, true ),
	array( 'Altes iPhone ohne Sec-Fetch', 'Mozilla/5.0 (iPhone; CPU iPhone OS 15_8 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/15.6 Mobile/15E148 Safari/604.1', $frueh, true ),
	array( 'Safari 16.3 auf dem Mac', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/16.3 Safari/605.1.15', $frueh, true ),
	array( 'Firefox 88', 'Mozilla/5.0 (Windows NT 10.0; rv:88.0) Gecko/20100101 Firefox/88.0', $frueh, true ),
	array( 'Gibt sich als neues Chrome aus, schickt aber kein Sec-Fetch', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', $frueh, false ),
	array( 'Gibt sich als neues iPhone aus', IPHONE, $frueh, false ),
	array( 'Bild oder Abruf durch ein Skript', IPHONE, array( 'HTTP_SEC_FETCH_DEST' => 'empty' ), false ),
	array( 'Googlebot mit Chrome', 'Mozilla/5.0 (Linux; Android 6.0.1; Nexus 5X Build/MMB29P) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Mobile Safari/537.36 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)', $auf, false ),
	array( 'Vorschau bei Facebook', 'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)', $auf, false ),
	array( 'Vorschau bei WhatsApp', 'WhatsApp/2.23.20.0 A', $auf, false ),
	array( 'Chrome ohne Fenster', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/143.0.0.0 Safari/537.36', $auf, false ),
	array( 'GPTBot', 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; GPTBot/1.2; +https://openai.com/gptbot)', $auf, false ),
	array( 'Unsere eigene Prüfung', 'Mozilla/5.0 (Fohlendaten-Check)', $frueh, false ),
	array( 'Ohne Kennung', '', $frueh, false ),
) as list( $name, $ua, $kopf, $soll ) ) {
	gleich( ( $soll ? 'Mensch: ' : 'Programm: ' ) . $name, $wer( $kopf + array( 'HTTP_USER_AGENT' => $ua ) ), $soll );
}

/* Woher? */
$woher = function ( $von, $frage = array(), $site = 'cross-site' ) {
	$_SERVER['HTTP_REFERER']        = $von;
	$_SERVER['HTTP_SEC_FETCH_SITE'] = $site;
	$_GET                           = $frage;
	$aus                            = dcw_zl_herkunft();
	$_GET                           = array();
	return $aus;
};
foreach ( array(
	array( 'https://www.google.com/', array(), 'Google' ),
	array( 'https://www.google.de/search?q=gladbach', array(), 'Google' ),
	array( 'android-app://com.google.android.googlequicksearchbox/', array(), 'Google' ),
	array( 'https://news.google.com/', array(), 'Google News' ),
	array( 'https://mail.google.com/', array(), 'E-Mail' ),
	array( 'android-app://com.google.android.gm/', array(), 'E-Mail' ),
	array( 'https://deref-gmx.net/', array(), 'E-Mail' ),
	array( 'https://gemini.google.com/', array(), 'Gemini' ),
	array( 'https://l.instagram.com/', array(), 'Instagram' ),
	array( 'https://lm.facebook.com/l.php', array(), 'Facebook' ),
	array( 'https://m.facebook.com/', array(), 'Facebook' ),
	array( 'https://t.co/abc', array(), 'X' ),
	array( 'https://chatgpt.com/', array(), 'ChatGPT' ),
	array( '', array( 'utm_source' => 'chatgpt.com' ), 'ChatGPT' ),
	array( '', array( 'utm_source' => 'Newsletter' ), 'Newsletter' ),
	array( 'https://deref-web.de/', array( 'utm_source' => 'newsletter' ), 'Newsletter' ),
	array( '', array( 'utm_source' => 'irgendwas' ), '' ),
	array( '', array( 'utm_source' => array( 'x' ) ), '' ),
	array( '', array( 'fbclid' => 'abc' ), 'Facebook oder Instagram' ),
	array( '', array( 'igsh' => 'abc' ), 'Instagram' ),
	array( 'https://www.Seitenwahl.de/forum/thema?id=7&nutzer=erika', array(), 'seitenwahl.de' ),
	array( 'https://notgoogle.de/', array(), 'notgoogle.de' ),
	array( 'https://192.168.178.1/', array(), 'Andere Websites' ),
	array( 'https://intranet/', array(), 'Andere Websites' ),
	array( 'https://<script>alert(1)</script>.de/', array(), null ),
	array( 'kein Link', array(), '' ),
	array( home_url( '/saison/' ), array(), null ),
) as list( $von, $frage, $soll ) ) {
	$ist = $woher( $von, $frage );
	if ( str_contains( $von, 'script' ) ) {
		gleich( 'Herkunft mit Schadcode wird nie übernommen', in_array( $ist, array( '', 'Andere Websites' ), true ), true );
		continue;
	}
	gleich( 'Herkunft ' . ( $von ?: '–' ) . ( $frage ? ' ' . wp_json_encode( $frage ) : '' ), $ist, $soll );
}
gleich( 'Von einer eigenen Seite, auch ohne Referrer', $woher( '', array(), 'same-origin' ), null );

/* Adressen und Titel. */
$pfad = function ( $uri ) {
	$_SERVER['REQUEST_URI'] = $uri;
	return dcw_zl_pfad();
};
gleich( 'Adressen', array( $pfad( '/A/b/?x=1' ), $pfad( '/' ), $pfad( '/?p=1' ), $pfad( '/<b>/' ), $pfad( '/' . str_repeat( 'a', 200 ) ), $pfad( '' ) ), array( '/a/b/', '/', '/', '', '', '' ) );
$blog = get_option( 'blogname' );
gleich( 'Titel ohne Namen des Blogs', array( dcw_zl_titel( "Elfer &amp; Tore – $blog" ), dcw_zl_titel( 'Nur <b>Titel</b>' ), mb_strlen( dcw_zl_titel( str_repeat( 'ü', 300 ) ) ) ), array( 'Elfer & Tore', 'Nur Titel', 190 ) );

/* Die Tabelle: nichts über Personen. Die Seite kommt hier aus dem Speicher, der Titel muss trotzdem da sein. */
holen( $wb, $mensch( $intern ) );
$leer();
$x = holen( $wb, $mensch( array( 'Sec-Fetch-Site: cross-site', 'Referer: https://forum.beispiel.de/thema?nutzer=erika' ) ) );
$stand();
gleich( 'Kam aus dem Speicher', str_contains( $x['kopf'], 'X-Fohlendaten: Speicher' ), true );
$roh = wp_json_encode( $wpdb->get_results( "SELECT * FROM $t" ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
gleich( 'Spalten', array_keys( (array) $wpdb->get_row( "SELECT * FROM $t" ) ), array( 'tag', 'art', 'wert', 'titel', 'zahl' ) );
gleich( 'Weder IP-Adresse noch Browserkennung noch die genaue fremde Seite', array( str_contains( $roh, '127.0.0.1' ), str_contains( $roh, 'iPhone' ), str_contains( $roh, 'erika' ), str_contains( $roh, 'forum.beispiel.de' ) ), array( false, false, false, true ) );
gleich( 'Der Titel steht dabei, mit Umlauten und Sonderzeichen', str_contains( $roh, 'Zähler Berta & „Caesar“' ), true );

/* Erfundene Websites füllen die Tabelle nicht. */
$leer();
$werte = array();
for ( $i = 0; $i < DCW_ZL_FREMDE; $i++ ) {
	$werte[] = $wpdb->prepare( '(%s, %s, %s, 1)', wp_date( 'Y-m-d' ), 'h', "fremd$i.de" );
}
$wpdb->query( "INSERT INTO $t (tag, art, wert, zahl) VALUES " . implode( ',', $werte ) );
dcw_zl_eintragen( '/', 'noch-eine.de', '' );
dcw_zl_eintragen( '/', 'fremd7.de', '' );
dcw_zl_eintragen( '/', 'Google', '' );
$x = $stand();
gleich( 'Ab der 201. fremden Website heißt es „Andere Websites“', array( $x['h noch-eine.de'] ?? 0, $x['h Andere Websites'] ?? 0, $x['h fremd7.de'], $x['h Google'] ), array( 0, 1, 2, 1 ) );

/* Auswerten. */
$leer();
$vor = fn( $tage ) => current_datetime()->modify( "-$tage days" )->format( 'Y-m-d' );
foreach ( array( array( 0, 's', $wa, 'alt', 5 ), array( 1, 's', $wa, '', 7 ), array( 1, 's', '/saison/1970-71/werder-bremen-h/', 'Gladbach – Bremen', 4 ), array( 2, 's', '/gladbacher/netzer/', '<b>Netzer</b>', 3 ), array( 2, 's', '/ohne-titel/', '', 1 ), array( 8, 's', '/', '', 9 ), array( 40, 's', '/', '', 11 ), array( 0, 'h', '', '', 2 ), array( 1, 'h', 'Google', '', 6 ), array( 8, 'h', 'Google', '', 1 ), array( 1, 'p', '', '', 30 ) ) as list( $tage, $art, $wert, $titel, $zahl ) ) {
	$wpdb->insert( $t, array( 'tag' => $vor( $tage ), 'art' => $art, 'wert' => $wert, 'titel' => $titel, 'zahl' => $zahl ) );
}
$woche  = dcw_zl_zeitraum( '7' );
$seiten = dcw_zl_seiten( dcw_zl_summen( 's', $woche['von'], $woche['bis'] ) );
gleich( 'Sieben Tage: Summen, Titel und Bereiche', array_map( fn( $s ) => array( $s['titel'], $s['zahl'], $s['bereich'] ), $seiten ), array( array( 'Zähler Anton', 12, 'beitraege' ), array( 'Gladbach – Bremen', 4, 'spiele' ), array( '<b>Netzer</b>', 3, 'leute' ), array( '/ohne-titel/', 1, 'uebrige' ) ) );
$v = dcw_zl_verlauf( $woche );
gleich( 'Verlauf über sieben Tage', array_values( $v ), array( 0, 0, 0, 0, 4, 11, 5 ) );
gleich( 'Die sieben Tage davor', array_sum( array_column( dcw_zl_summen( 's', $woche['vor'], $woche['vor_bis'] ), 'zahl' ) ), 9 );
$jahr = dcw_zl_verlauf( dcw_zl_zeitraum( '365' ) );
gleich( 'Zwölf Monate', array( count( $jahr ), array_sum( $jahr ), array_key_last( $jahr ) ), array( 12, 40, wp_date( 'Y-m' ) ) );
foreach ( array( $vor( 1 ) => $vor( 1 ), wp_date( 'Y-m' ) => wp_date( 'Y-m' ), '2999-01-01' => '7', '2027-02-31' => '7', "1' OR 1=1" => '7', '' => '7', '30' => '30' ) as $ein => $soll ) {
	gleich( "Zeitraum „{$ein}“", dcw_zl_zeitraum( (string) $ein )['wahl'], (string) $soll );
}
gleich( 'Die Achse endet auf einer runden Zahl', array_map( 'dcw_zl_oben', array( 0, 1, 2, 3, 7, 10, 11, 45, 99, 100, 101, 850, 1234 ) ), array( 2, 2, 2, 4, 8, 10, 20, 60, 100, 100, 200, 1000, 2000 ) );

/* Die Übersicht. */
wp_set_current_user( get_users( array( 'role' => 'administrator', 'number' => 1 ) )[0]->ID );
$zeige = function ( $frage = array() ) {
	$_GET = $frage;
	ob_start();
	dcw_zl_seite();
	$_GET = array();
	return str_replace( "\u{a0}", ' ', ob_get_clean() ); // Zwischen Zahl und Wort bricht das Theme nicht um.
};
update_option( 'dcw_zaehler', array( 'seit' => $vor( 60 ) ) + dcw_zl_einstellungen() );
$x = $zeige();
gleich( 'Übersicht: Zahlen', array( str_contains( $x, '<b>20</b>' ), str_contains( $x, '9 in den 7 Tagen davor' ), str_contains( $x, '<b>8</b>' ), str_contains( $x, 'Direkt oder unbekannt' ), str_contains( $x, '30 Abrufe' ) ), array( true, true, true, true, true ) );
gleich( 'Gezählt wird seit dem ersten Aufruf, nicht seit dem Einschalten', str_contains( $zeige( array( 'zeit' => '365' ) ), str_replace( "\u{a0}", ' ', 'Gezählt wird seit dem ' . wp_date( 'j. F Y', strtotime( $vor( 40 ) . ' 12:00' ) ) ) ), true );
gleich( 'Übersicht: fremde Titel bleiben Text', array( str_contains( $x, '<b>Netzer</b>' ), str_contains( $x, '&lt;b&gt;Netzer' ) ), array( false, true ) );
$x = $zeige( array( 'zeit' => '30', 'bereich' => 'spiele' ) );
gleich( 'Übersicht: nur Spiele', array( str_contains( $x, 'Gladbach – Bremen' ), str_contains( $x, 'Zähler Anton' ) ), array( true, false ) );
foreach ( array( '365', $vor( 1 ), $vor( 20 ), wp_date( 'Y-m' ), 'quatsch' ) as $zeit ) {
	gleich( "Übersicht mit „{$zeit}“ läuft durch", str_contains( $zeige( array( 'zeit' => $zeit, 'bereich' => 'quatsch' ) ), 'So wird gezählt' ), true );
}
wp_update_post( array( 'ID' => $d, 'post_content' => 'Abschnitt verschwunden.' ) );
gleich( 'Fehlt der Abschnitt später, steht oben eine Warnung', str_contains( $zeige(), 'fehlt der Abschnitt' ), true );

/* Hinweisseite und Ausschalten. */
update_option( 'dcw_start', array( 'an' => '1', 'text' => 'Bald.', 'schluessel' => 'nurfuertests' ) );
$leer();
holen( '/datenschutz/', $mensch() );
holen( '/?fd_vorschau=nurfuertests', $mensch() );
gleich( 'Solange die Hinweisseite an ist, zählt nichts', $stand(), array() );
gleich( 'Die Übersicht sagt, warum', str_contains( $zeige(), 'zählt er noch nicht' ), true );
delete_option( 'dcw_start' );
holen( '/', $mensch() );
gleich( 'Geht die Hinweisseite aus, zählt er von allein', $stand(), array( 'h ' => 1, 's /' => 1 ) );
$leer();
gleich( 'Ausschalten', array( dcw_zl_schalten( false ), dcw_zl_an() ), array( 'aus', false ) );
holen( '/', $mensch() );
gleich( 'Danach zählt nichts mehr', $stand(), array() );
// Fehlt die Tabelle, sieht der Besucher trotzdem seine Seite.
wp_update_post( array( 'ID' => $d, 'post_content' => 'Zählung der Seitenaufrufe' ) );
update_option( 'dcw_zaehler', array( 'an' => 1 ) + dcw_zl_einstellungen() );
$wpdb->query( "DROP TABLE $t" );
$x = holen( '/', $mensch() );
gleich( 'Ohne Tabelle läuft die Website weiter', array( $x['code'], str_contains( $x['text'], '</html>' ) ), array( 200, true ) );

foreach ( array( $a, $b, $e ) as $id ) {
	wp_delete_post( $id, true );
}
$d_neu ? wp_delete_post( $d, true ) : wp_update_post( wp_slash( array( 'ID' => $d, 'post_content' => $d_text, 'post_status' => $d_wie ) ) );
foreach ( $alt as $o => $w ) {
	false === $w ? delete_option( $o ) : update_option( $o, $w );
}
delete_transient( 'doing_cron' );
ende();
