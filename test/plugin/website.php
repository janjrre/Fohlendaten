<?php
/** Ruft die laufende Testwebsite wie ein Besucher auf: Name, Firewall, Hinweisseite. Aufruf: php website.php <ordner> */
require __DIR__ . '/laden.php';

// Der Name aus dem Profil darf nirgends öffentlich erscheinen. „Erika Geheimname“ ist erfunden.
$alt = get_option( 'dcw_start' );
delete_option( 'dcw_start' );
wp_update_user( array( 'ID' => 1, 'display_name' => 'Erika Geheimname', 'first_name' => 'Erika', 'last_name' => 'Geheimname', 'nickname' => 'Erika Geheimname', 'user_nicename' => 'erika-geheimname' ) );
$p = wp_insert_post( array( 'post_title' => 'Namenstest', 'post_content' => 'Text', 'post_status' => 'publish', 'post_author' => 1 ) );
wp_insert_comment( array( 'comment_post_ID' => $p, 'user_id' => 1, 'comment_author' => 'Erika Geheimname', 'comment_content' => 'Antwort', 'comment_approved' => 1 ) );
$b = getenv( 'BASIS' ) ?: 'http://127.0.0.1:8099';
foreach ( array( "/?p=$p", '/', '/feed/', '/comments/feed/', "/?p=$p&feed=rss2", '/feed/atom/', '/author/erika-geheimname/', '/?author=1', '/wp-sitemap.xml', "/wp-json/wp/v2/posts/$p?_embed", "/wp-json/wp/v2/comments?post=$p", '/wp-json/wp/v2/users', "/wp-json/oembed/1.0/embed?url=$b/?p=$p", '/?s=Namenstest', '/wp-json/wp/v2/search?search=Namen', "/?p=$p&embed=true" ) as $pfad ) {
	$a = holen( $pfad );
	gleich( "Kein Name und kein Serverfehler: $pfad", array( preg_match_all( '/geheimname|erika/i', $a['kopf'] . $a['text'] ), $a['code'] > 0 && $a['code'] < 500 ), array( 0, true ) );
}

// Ein Beitrag mit Passwort darf seinen Inhalt nicht im Seitenkopf verraten.
$g = wp_insert_post( array( 'post_title' => 'Mit Passwort', 'post_content' => 'Verborgener Haupttext', 'post_excerpt' => 'Verborgener Auszug', 'post_status' => 'publish', 'post_password' => 'nur-fuer-tests' ) );
$a = holen( "/?p=$g" );
gleich( 'Geschützter Beitrag verrät nichts', array( $a['code'], preg_match( '/Verborgener/', $a['text'] ) ), array( 200, 0 ) );
wp_delete_post( $g, true );

// Kopf für Suchmaschinen und Vorschau.
$a = holen( '/' )['text'];
gleich( 'Startseite nennt den Verein im Titel', (bool) preg_match( '#<title>[^<]*Borussia Mönchengladbach#u', $a ), true );
gleich( 'Startseite nennt den Verein in der Beschreibung', (bool) preg_match( '#<meta name="description" content="[^"]*Borussia Mönchengladbach#u', $a ), true );
gleich( 'Startseite hat eine große Vorschaukarte', str_contains( $a, 'name="twitter:card" content="summary_large_image"' ), true );
$g = wp_insert_post( array( 'post_type' => 'page', 'post_title' => 'Anbieter', 'post_content' => 'Musterstraße 1 in Musterstadt', 'post_status' => 'publish' ) );
$a = holen( "/?page_id=$g" )['text'];
gleich( 'Seite ohne Auszug hat keine Beschreibung', preg_match_all( '#<meta (name|property)="(og:)?description"#', $a ), 0 );
wp_update_post( array( 'ID' => $g, 'post_excerpt' => 'Kurz gesagt' ) );
gleich( 'Seite mit Auszug nutzt ihn', str_contains( holen( "/?page_id=$g" )['text'], 'name="description" content="Kurz gesagt"' ), true );
wp_delete_post( $g, true );

// Das Vorschaubild steht in voller Größe im Kopf. WordPress 7.2 speichert Fotos als WebP.
$g    = wp_insert_post( array( 'post_title' => 'Mit Bild', 'post_content' => 'Text', 'post_status' => 'publish' ) );
$ziel = wp_upload_dir()['path'] . '/teilen-test.jpg';
$bild = imagecreatetruecolor( 1200, 630 );
imagejpeg( $bild, $ziel );
$b = wp_insert_attachment( array( 'post_mime_type' => 'image/jpeg', 'post_title' => 'Teilen', 'post_status' => 'inherit' ), $ziel, $g );
require_once ABSPATH . 'wp-admin/includes/image.php';
wp_update_attachment_metadata( $b, wp_generate_attachment_metadata( $b, $ziel ) );
set_post_thumbnail( $g, $b );
$a = holen( "/?p=$g" )['text'];
gleich( 'Vorschaubild in voller Größe', array( (bool) preg_match( '#og:image" content="[^"]*teilen-test\.(?:jpe?g|webp)"#', $a ), str_contains( $a, 'og:image:width" content="1200"' ), str_contains( $a, 'og:image:height" content="630"' ) ), array( true, true, true ) );
wp_delete_attachment( $b, true );
wp_delete_post( $g, true );

// Das Theme darf Vorschaubilder selbst liefern, fehlerhafte Angaben fallen weg.
$g  = wp_insert_post( array( 'post_title' => 'Ohne Bild', 'post_content' => 'Text', 'post_status' => 'publish' ) );
$mu = WPMU_PLUGIN_DIR . '/vorschau-test.php';
file_put_contents( $mu, '<?php
add_filter( "dcw_seo_bilder", function ( $b, $p ) { return array( array( "url" => home_url( "/gezeichnet-" . $p->ID . ".png" ), "breite" => 1200, "hoehe" => 630, "alt" => "Gezeichnet" ), array( "breite" => 5 ), "kaputt" ); }, 10, 2 );
add_filter( "dcw_seo_vorschaubild", function ( $b, $p ) { return $p ? $b : array( "url" => home_url( "/start.png" ), "breite" => 1200, "hoehe" => 630, "alt" => "" ); }, 10, 2 );' );
$a = holen( "/?p=$g" )['text'];
gleich( 'Beitrag ohne Bild nutzt das gezeichnete', array( str_contains( $a, "/gezeichnet-$g.png\"" ), str_contains( $a, 'og:image:width" content="1200"' ), str_contains( $a, 'og:image:alt" content="Gezeichnet"' ) ), array( true, true, true ) );
preg_match( '#<script type="application/ld\+json">(.*?)</script>#s', $a, $m );
gleich( 'Strukturierte Daten bleiben gültig', is_array( json_decode( $m[1] ?? '', true ) ), true );
gleich( 'Startseite nutzt das gelieferte Vorschaubild', str_contains( holen( '/' )['text'], '/start.png"' ), true );
unlink( $mu );
gleich( 'Ohne Theme bleibt ein Beitrag ohne Bild wie bisher', str_contains( holen( "/?p=$g" )['text'], 'gezeichnet' ), false );
wp_delete_post( $g, true );

// Firewall: Angriffe raus, normale Suche rein.
gleich( 'Suche nach Umlauten geht', holen( '/?s=M%C3%B6nchengladbach' )['code'], 200 );
gleich( 'SQL-Angriff wird gesperrt', holen( '/?x=1%20UNION%20SELECT%20user_pass%20FROM%20wp_users' )['code'], 403 );
gleich( 'Pfad-Angriff wird gesperrt', holen( '/?datei=../../wp-config.php' )['code'], 403 );

// Hinweisseite vor dem Start.
update_option( 'dcw_start', array( 'an' => 1, 'text' => 'Bald geht es los.', 'schluessel' => 'nur-fuer-tests' ) );
$a = holen( '/' );
gleich( 'Hinweisseite antwortet mit 503', $a['code'], 503 );
gleich( 'Hinweisseite verrät keinen Beitrag', str_contains( $a['text'], 'Namenstest' ), false );
gleich( 'Hinweisseite nennt den Text und bleibt aus den Suchmaschinen', array( str_contains( $a['text'], 'Bald geht es los.' ), str_contains( $a['text'], 'noindex' ), (bool) preg_match( '/^x-robots-tag: noindex/mi', $a['kopf'] ) ), array( true, true, true ) );
$a = holen( '/impressum/' );
preg_match_all( '#<a [^>]*href="(?:https?://[^/"]+)?(/[^"]*|webcal[^"]*)"#', $a['text'], $m );
gleich( 'Impressum ist offen und verlinkt nur, was Besucher schon sehen dürfen', array( $a['code'], array_values( array_unique( array_diff( $m[1], array( '/', '/impressum/', '/datenschutz/', '/datenschutz-probe/' ) ) ) ), str_contains( $a['text'], 'class="menue"' ) ), array( 200, array(), false ) );
$a = holen( '/?fd_vorschau=nur-fuer-tests', array(), false );
gleich( 'Vorschaulink setzt das Cookie', (bool) preg_match( '/set-cookie: dcw_start=([^;\s]+)/i', $a['kopf'], $m ), true );
gleich( 'Mit Cookie ist die Website sichtbar', holen( '/', array( 'Cookie: dcw_start=' . ( $m[1] ?? '' ) ) )['code'], 200 );
gleich( 'Falscher Schlüssel hilft nicht', holen( '/?fd_vorschau=falsch' )['code'], 503 );
gleich( 'Beiträge bleiben auch über REST verborgen', str_contains( holen( '/wp-json/wp/v2/posts' )['text'], 'Namenstest' ), false );

// Der Zeitplaner ist in wp-config.php abgeschaltet. Überfällige Beiträge muss das Plugin trotzdem veröffentlichen, auch hinter der Hinweisseite.
foreach ( array( 'hinter der Hinweisseite' => 503, 'nach dem Start' => 200 ) as $wann => $code ) {
	if ( 200 === $code ) {
		delete_option( 'dcw_start' );
	}
	$g = wp_insert_post( array( 'post_title' => 'Geplant', 'post_content' => 'Text', 'post_status' => 'future', 'post_date' => wp_date( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS ) ) );
	global $wpdb;
	$wpdb->update( $wpdb->posts, array( 'post_date' => wp_date( 'Y-m-d H:i:s', time() - 60 ), 'post_date_gmt' => gmdate( 'Y-m-d H:i:s', time() - 60 ) ), array( 'ID' => $g ) );
	wp_clear_scheduled_hook( 'publish_future_post', array( $g ) );
	wp_schedule_single_event( time() - 60, 'publish_future_post', array( $g ) );
	delete_transient( 'doing_cron' );
	gleich( "Aufruf $wann", holen( '/' )['code'], $code );
	for ( $i = 0, $ist = ''; $i < 20 && 'publish' !== $ist; $i++ ) {
		usleep( 500000 );
		$ist = $wpdb->get_var( $wpdb->prepare( "SELECT post_status FROM $wpdb->posts WHERE ID = %d", $g ) );
	}
	gleich( "Geplanter Beitrag erscheint $wann", $ist, 'publish' );
	wp_delete_post( $g, true );
}

$alt === false ? delete_option( 'dcw_start' ) : update_option( 'dcw_start', $alt );
wp_delete_post( $p, true );
wp_update_user( array( 'ID' => 1, 'display_name' => 'Fohlendaten', 'first_name' => '', 'last_name' => '', 'nickname' => 'Fohlendaten', 'user_nicename' => 'fohlendaten' ) );
ende();
