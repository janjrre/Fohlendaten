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

// Firewall: Angriffe raus, normale Suche rein.
gleich( 'Suche nach Umlauten geht', holen( '/?s=M%C3%B6nchengladbach' )['code'], 200 );
gleich( 'SQL-Angriff wird gesperrt', holen( '/?x=1%20UNION%20SELECT%20user_pass%20FROM%20wp_users' )['code'], 403 );
gleich( 'Pfad-Angriff wird gesperrt', holen( '/?datei=../../wp-config.php' )['code'], 403 );

// Hinweisseite vor dem Start.
update_option( 'dcw_start', array( 'an' => 1, 'text' => 'Bald geht es los.', 'schluessel' => 'nur-fuer-tests' ) );
$a = holen( '/' );
gleich( 'Hinweisseite antwortet mit 503', $a['code'], 503 );
gleich( 'Hinweisseite verrät keinen Beitrag', str_contains( $a['text'], 'Namenstest' ), false );
$a = holen( '/?fd_vorschau=nur-fuer-tests', array(), false );
gleich( 'Vorschaulink setzt das Cookie', (bool) preg_match( '/set-cookie: dcw_start=([^;\s]+)/i', $a['kopf'], $m ), true );
gleich( 'Mit Cookie ist die Website sichtbar', holen( '/', array( 'Cookie: dcw_start=' . ( $m[1] ?? '' ) ) )['code'], 200 );
gleich( 'Falscher Schlüssel hilft nicht', holen( '/?fd_vorschau=falsch' )['code'], 503 );
gleich( 'Beiträge bleiben auch über REST verborgen', str_contains( holen( '/wp-json/wp/v2/posts' )['text'], 'Namenstest' ), false );

$alt === false ? delete_option( 'dcw_start' ) : update_option( 'dcw_start', $alt );
wp_delete_post( $p, true );
wp_update_user( array( 'ID' => 1, 'display_name' => 'Fohlendaten', 'first_name' => '', 'last_name' => '', 'nickname' => 'Fohlendaten', 'user_nicename' => 'fohlendaten' ) );
ende();
