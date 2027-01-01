<?php
/** Der Speicher für fertige Seiten: was hinein darf, wer die Seite bekommt und wann alles vergessen wird. Aufruf: php speicher.php <ordner> */
require __DIR__ . '/laden.php';
// Nicht für angemeldete Besucher gedacht: Diese Prüfung ruft die Website immer ohne Cookies auf, außer wo es dabeisteht.
$basis = getenv( 'BASIS' ) ?: 'http://127.0.0.1:8099';
$alt   = array( get_option( 'dcw_start' ), get_option( 'dcw_speicher' ), get_option( 'permalink_structure' ) );
delete_option( 'dcw_start' );
// Auf einer frischen Website stehen viele Aufgaben an, und jede Änderung leert den Speicher. Solange hier geprüft wird, warten sie.
set_transient( 'doing_cron', sprintf( '%.22F', microtime( true ) + 540 ) );
sleep( 3 );
$neu   = fn( $titel, $mehr = array() ) => wp_insert_post( $mehr + array( 'post_title' => $titel, 'post_name' => sanitize_title( $titel ), 'post_content' => "Text zu $titel.", 'post_status' => 'publish' ) );
$p     = $neu( 'Speicher Anton', array( 'comment_status' => 'open' ) );
$geheim = $neu( 'Speicher Geheim', array( 'post_password' => 'nur-fuer-tests' ) );
$weg   = fn( $id ) => str_replace( home_url(), '', get_permalink( $id ) );
$da    = fn( $a ) => str_contains( $a['kopf'], 'X-Fohlendaten: Speicher' );
$frisch = function () {
	dcw_sp_neue_nummer();
	dcw_sp_aufraeumen();
};

$schoen = ! str_contains( $weg( $p ), '?' );
if ( ! $schoen ) {
	echo "Ohne sprechende Adressen gibt es hier nur die Startseite zu prüfen.\n";
}

// Auf Testwebsites mit WP_DEBUG ist er aus, sonst sähe man die eigenen Änderungen nicht.
delete_option( 'dcw_speicher' );
holen( '/' );
gleich( 'Aus auf Testwebsites', $da( holen( '/' ) ), false );

update_option( 'dcw_speicher', '1' );
$frisch();
$eins = holen( '/' );
$zwei = holen( '/' );
gleich( 'Erst gebaut, dann aus dem Speicher, Zeichen für Zeichen gleich', array( $eins['code'], $da( $eins ), $zwei['code'], $da( $zwei ), $eins['text'] === $zwei['text'] ), array( 200, false, 200, true, true ) );
foreach ( array( 'Content-Type: text/html', 'X-Content-Type-Options: nosniff', 'X-Frame-Options', 'Referrer-Policy' ) as $zeile ) {
	gleich( "Auch aus dem Speicher mit Kopfzeile $zeile", false !== stripos( $zwei['kopf'], $zeile ), true );
}

// Nur Besucher ohne Cookies.
gleich( 'Die Wahl im Cookie-Fenster stört nicht', $da( holen( '/', array( 'Cookie: dcw_einwilligung=x' ) ) ), true );
foreach ( array( 'wordpress_logged_in_abc=erika', 'comment_author_abc=Anton', 'dcw_start=falsch', 'dcw_gast=falsch', 'irgendwas=1', 'dcw_einwilligung=x; wp-settings-1=y' ) as $keks ) {
	gleich( "Frisch mit Cookie $keks", $da( holen( '/', array( "Cookie: $keks" ) ) ), false );
}
gleich( 'Frisch mit Anmeldung in der Kopfzeile', $da( holen( '/', array( 'Authorization: Basic eDp5' ) ) ), false );
gleich( 'Frisch bei fremdem Host', $da( holen( '/', array( 'Host: beispiel.test' ), false ) ), false );

// Fragen hinter der Adresse.
gleich( 'Facebook und Newsletter hängen etwas an, die Seite bleibt dieselbe', array( $da( holen( '/?fbclid=abc' ) ), $da( holen( '/?utm_source=brief&utm_medium=mail' ) ) ), array( true, true ) );
holen( '/?s=anton' );
gleich( 'Die Suche bleibt draußen', $da( holen( '/?s=anton' ) ), false );
holen( '/?fd_vorschau=falsch' );
gleich( 'Der Vorschaulink bleibt draußen', $da( holen( '/?fd_vorschau=falsch' ) ), false );
$frisch();
holen( '/?fbclid=abc' );
gleich( 'Mit Anhängsel wird nichts gemerkt', $da( holen( '/' ) ), false );

if ( $schoen ) {
	holen( $weg( $p ) );
	gleich( 'Ein Beitrag liegt bereit', $da( holen( $weg( $p ) ) ), true );
	foreach ( array( $weg( $geheim ) => 'Beitrag mit Passwort', '/gibt-es-nicht-' . $p . '/' => 'Seite, die es nicht gibt', '/feed/' => 'Feed', '/wp-json/' => 'Schnittstelle' ) as $pfad => $was ) {
		holen( $pfad );
		gleich( "$was bleibt draußen", $da( holen( $pfad ) ), false );
	}

	// Jede Änderung zählt sofort.
	wp_update_post( array( 'ID' => $p, 'post_content' => 'Jetzt steht hier Berta.' ) );
	$a = holen( $weg( $p ) );
	gleich( 'Nach einer Änderung sofort neu', array( $da( $a ), str_contains( $a['text'], 'Jetzt steht hier Berta.' ) ), array( false, true ) );
	gleich( 'Danach wieder aus dem Speicher', $da( holen( $weg( $p ) ) ), true );
	$k = wp_insert_comment( array( 'comment_post_ID' => $p, 'comment_author' => 'Caesar', 'comment_content' => 'Ein Wort von Caesar', 'comment_approved' => 0 ) );
	gleich( 'Der Kommentar wartet noch', array( str_contains( holen( $weg( $p ) )['text'], 'Ein Wort von Caesar' ), $da( holen( $weg( $p ) ) ) ), array( false, true ) );
	wp_set_comment_status( $k, 'approve' );
	gleich( 'Freigegeben steht er sofort da', str_contains( holen( $weg( $p ) )['text'], 'Ein Wort von Caesar' ), true );
	wp_update_post( array( 'ID' => $p, 'post_status' => 'draft' ) );
	gleich( 'Ein zurückgezogener Beitrag ist sofort weg', holen( $weg( $p ), array(), false )['code'] !== 200 || ! str_contains( holen( $weg( $p ) )['text'], 'Jetzt steht hier Berta.' ), true );
}

// Die Hinweisseite gewinnt immer.
holen( '/' );
gleich( 'Vor der Hinweisseite aus dem Speicher', $da( holen( '/' ) ), true );
update_option( 'dcw_start', array( 'an' => '1', 'text' => 'Bald geht es los.', 'schluessel' => 'nurfuertests' ) );
holen( '/' );
$a = holen( '/' );
gleich( 'Mit Hinweisseite: 503 und nichts aus dem Speicher', array( $a['code'], $da( $a ) ), array( 503, false ) );
$i = get_page_by_path( 'impressum' );
$i = $i && 'publish' === $i->post_status ? 0 : $neu( 'Impressum', array( 'post_type' => 'page' ) );
if ( $schoen ) {
	holen( '/impressum/' );
	gleich( 'Solange die Hinweisseite an ist, kommt auch das Impressum immer frisch', $da( holen( '/impressum/' ) ), false );
	update_option( 'dcw_speicher', 'probe' );
	holen( '/impressum/' );
	holen( '/' );
	$a = array( holen( '/impressum/' ), holen( '/' ) );
	gleich( 'Beim Ausprobieren nur Impressum und Datenschutz', array( $a[0]['code'], $da( $a[0] ), $a[1]['code'], $da( $a[1] ) ), array( 200, true, 503, false ) );
	update_option( 'dcw_speicher', '1' );
}
if ( $i ) {
	wp_delete_post( $i, true );
}
delete_option( 'dcw_start' );
gleich( 'Nach dem Start ist die Website sofort da', holen( '/' )['code'], 200 );

// Abgelaufen: Einer baut neu, die anderen bekommen die alte.
$frisch();
holen( '/' );
$datei = glob( DCW_SP_ORDNER . '/' . dcw_sp_stand() . '/*' )[0] ?? '';
$setze = function ( $bis ) use ( $datei ) {
	list( $kopf, $text ) = explode( "\n", file_get_contents( $datei ), 2 );
	file_put_contents( $datei, wp_json_encode( array( 'bis' => $bis ) + json_decode( $kopf, true ) ) . "\n" . $text );
};
gleich( 'Gilt höchstens fünf Minuten, mindestens zwanzig Sekunden', (bool) array_filter( array( json_decode( explode( "\n", file_get_contents( $datei ), 2 )[0], true )['bis'] - time() ), fn( $x ) => $x >= 15 && $x <= 300 ), true );
$setze( time() - 5 );
touch( $datei . '.neu' );
gleich( 'Abgelaufen, aber einer baut schon: die alte', $da( holen( '/' ) ), true );
unlink( $datei . '.neu' );
gleich( 'Abgelaufen und keiner baut: neu', array( $da( holen( '/' ) ), is_file( $datei . '.neu' ), $da( holen( '/' ) ) ), array( false, false, true ) );
$setze( time() - 5 );
touch( $datei . '.neu', time() - 60 );
gleich( 'Ein vergessener Zettel hält niemanden auf', $da( holen( '/' ) ), false );
$setze( time() - HOUR_IN_SECONDS );
touch( $datei . '.neu' );
gleich( 'Eine Stunde alt: auf keinen Fall', $da( holen( '/' ) ), false );
file_put_contents( $datei, 'kaputt' );
gleich( 'Eine kaputte Datei stört nicht', array( holen( '/' )['code'], $da( holen( '/' ) ) ), array( 200, true ) );

// Aufräumen.
mkdir( DCW_SP_ORDNER . '/frueher' );
touch( DCW_SP_ORDNER . '/frueher/alt' );
touch( $datei, time() - HOUR_IN_SECONDS );
dcw_sp_aufraeumen();
gleich( 'Frühere Fassungen und alte Seiten verschwinden, der Schutz bleibt', array( is_dir( DCW_SP_ORDNER . '/frueher' ), is_file( $datei ), is_file( DCW_SP_ORDNER . '/.htaccess' ) ), array( false, false, true ) );

update_option( 'dcw_speicher', '0' );
holen( '/' );
gleich( 'Mit 0 ist er aus', $da( holen( '/' ) ), false );

wp_delete_post( $p, true );
wp_delete_post( $geheim, true );
delete_transient( 'doing_cron' );
$alt[0] ? update_option( 'dcw_start', $alt[0] ) : delete_option( 'dcw_start' );
false === $alt[1] ? delete_option( 'dcw_speicher' ) : update_option( 'dcw_speicher', $alt[1] );
ende();
