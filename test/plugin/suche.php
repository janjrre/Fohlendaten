<?php
/** Titel, strukturierte Daten, llms.txt, News-Sitemap und IndexNow. Aufruf: php suche.php <ordner>. Alle Texte sind erfunden. */
require __DIR__ . '/laden.php';

$alt = array( get_option( 'dcw_start' ), get_option( 'blog_public' ) );
delete_option( 'dcw_start' );
update_option( 'blog_public', '1' );
$titel  = fn( $a ) => preg_match( '#<title>(.*?)</title>#s', $a, $m ) ? html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ) : '';
$robots = fn( $a ) => preg_match( "#<meta name='robots' content='(.*?)'#", $a, $m ) ? $m[1] : '';
$graph  = function ( $a ) {
	preg_match( '#<script type="application/ld\+json">(.*?)</script>#s', $a, $m );
	$aus = array();
	foreach ( json_decode( $m[1] ?? '', true )['@graph'] ?? array() as $k ) {
		$aus[ is_array( $k['@type'] ) ? implode( '+', $k['@type'] ) : $k['@type'] ] = $k;
	}
	return $aus;
};
$beitrag = fn( $mehr = array() ) => wp_insert_post( $mehr + array( 'post_title' => 'Reicht das noch?', 'post_content' => 'Text', 'post_excerpt' => 'Kurz', 'post_status' => 'publish' ) );
// PHPs Testserver kennt vor 8.4 keine Adressen mit Punkt, und zu /robots.txt leitet WordPress weiter.
$datei   = fn( $name ) => holen( $name === 'robots.txt' ? '/?robots=1' : "/index.php/$name" );

// Der Suchtitel ändert nur den Titel im Kopf, nicht die Überschrift und nicht die Vorschau beim Teilen.
$dc = (int) get_category_by_slug( 'datencheck' )->term_id;
$p  = $beitrag( array( 'post_category' => array( $dc ) ) );
gleich( 'Ohne Suchtitel gilt die Überschrift', $titel( holen( "/?p=$p" )['text'] ), 'Reicht das noch? – Fohlendaten' );
update_post_meta( $p, 'dcw_titel', 'Abstiegsrechner: „Reicht“ es?' );
$a = holen( "/?p=$p" )['text'];
gleich( 'Suchtitel steht im Kopf', $titel( $a ), 'Abstiegsrechner: „Reicht“ es? – Fohlendaten' );
gleich( 'Geteilt wird die Überschrift', str_contains( $a, 'og:title" content="Reicht das noch?"' ), true );
update_post_meta( $p, 'dcw_titel', 'Ein Suchtitel, der für sich allein schon fast zu lang für Google ist' );
gleich( 'Bei langen Titeln fällt der Blogname weg', $titel( holen( "/?p=$p" )['text'] ), 'Ein Suchtitel, der für sich allein schon fast zu lang für Google ist' );
update_post_meta( $p, 'dcw_titel', 'Über Fohlendaten' );
gleich( 'Der Blogname steht nie doppelt', $titel( holen( "/?p=$p" )['text'] ), 'Über Fohlendaten' );
gleich( 'Ausschnitte sind unbegrenzt', $robots( $a ), 'max-image-preview:large, max-snippet:-1, max-video-preview:-1' );
gleich( 'Suche bleibt auf noindex', str_contains( $robots( holen( '/?s=Text' )['text'] ), 'noindex' ), true );
gleich( 'Rubrik nennt den Verein', $titel( holen( "/?cat=$dc" )['text'] ), 'Datenchecks zu Borussia Mönchengladbach – Fohlendaten' );

// Strukturierte Daten.
$g  = $graph( $a );
$k  = $g['NewsArticle+AnalysisNewsArticle'] ?? array();
gleich( 'Datencheck: Autor, Herausgeber, Verein', array( $k['author'][0]['name'] ?? '', $k['publisher']['name'] ?? '', $k['about'][0]['name'] ?? '', $k['articleSection'] ?? '' ), array( 'Fohlendaten', 'Fohlendaten', 'Borussia Mönchengladbach', 'Datencheck' ) );
gleich( 'Brotkrumen mit Rubrik', array_column( $g['BreadcrumbList']['itemListElement'] ?? array(), 'name' ), array( 'Fohlendaten', 'Datencheck', 'Reicht das noch?' ) );
gleich( 'Logo aus dem Theme', str_ends_with( $g['Organization']['logo']['url'] ?? '', '/zeichen-512.png' ), true );
$kull = $beitrag( array( 'post_category' => array( (int) get_category_by_slug( 'kull' )->term_id ) ) );
$g    = $graph( holen( "/?p=$kull" )['text'] );
gleich( 'Geschichte ist keine Nachricht', array( isset( $g['Article'] ), isset( $g['NewsArticle'] ), $g['BreadcrumbList']['itemListElement'][1]['name'] ?? '' ), array( true, false, 'Aus der Kull' ) );
wp_delete_post( $kull, true );

// Ansichten des Themes unter einer Seite behalten ihren eigenen Titel.
$s = get_page_by_path( 'spielzeiten' );
update_post_meta( $s->ID, 'dcw_titel', 'Suchtitel der Übersicht' );
gleich( 'Übersicht hat den Suchtitel', $titel( holen( '/spielzeiten/' )['text'] ), 'Suchtitel der Übersicht – Fohlendaten' );
$a = holen( '/spielzeiten/1969-70/' )['text'];
$g = $graph( $a );
gleich( 'Unterseite nicht', array( str_contains( $titel( $a ), '1969/70' ), str_contains( $titel( $a ), 'Suchtitel' ) ), array( true, false ) );
gleich( 'Brotkrumen führen über die Übersicht', array( count( $g['BreadcrumbList']['itemListElement'] ?? array() ), $g['BreadcrumbList']['itemListElement'][1]['item'] ?? '', $g['WebPage']['url'] ?? '' ), array( 3, get_permalink( $s ), get_permalink( $s ) . '1969-70/' ) );
delete_post_meta( $s->ID, 'dcw_titel' );

// Ein Entwurf, der vor Tagen zuletzt bearbeitet wurde und heute erscheint, ist nicht älter als seine Veröffentlichung.
global $wpdb;
$wpdb->update( $wpdb->posts, array( 'post_modified' => '2020-01-01 12:00:00', 'post_modified_gmt' => '2020-01-01 11:00:00' ), array( 'ID' => $p ) );
clean_post_cache( $p );
gleich( 'Stand liegt nie vor dem Erscheinen', dcw_seo_stand( $p ), get_the_date( 'c', $p ) );

// llms.txt und News-Sitemap: nur Veröffentlichtes, nichts Geschütztes, keine Rechtsseiten.
$weg   = array(
	$beitrag( array( 'post_title' => 'Entwurf-Geheimnis', 'post_status' => 'draft', 'post_category' => array( $dc ) ) ),
	$beitrag( array( 'post_title' => 'Passwort-Geheimnis', 'post_password' => 'nur-fuer-tests', 'post_category' => array( $dc ) ) ),
	$beitrag( array( 'post_title' => 'Termin-Geheimnis', 'post_status' => 'future', 'post_date' => wp_date( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS ), 'post_category' => array( $dc ) ) ),
);
$recht = get_page_by_path( 'impressum' ) ? 0 : wp_insert_post( array( 'post_type' => 'page', 'post_title' => 'Impressum', 'post_name' => 'impressum', 'post_status' => 'publish' ) );
$l     = $datei( 'llms.txt' );
gleich( 'llms.txt antwortet als Text', array( $l['code'], (bool) preg_match( '#content-type: text/plain#i', $l['kopf'] ), str_starts_with( $l['text'], "# Fohlendaten\n" ) ), array( 200, true, true ) );
gleich( 'llms.txt nennt den Beitrag mit Adresse', str_contains( $l['text'], '- [Reicht das noch?](' . get_permalink( $p ) . '): Kurz' ), true );
gleich( 'llms.txt verrät nichts', preg_match_all( '/Geheimnis|Impressum/', $l['text'] ), 0 );
$n   = $datei( 'news-sitemap.xml' );
$xml = simplexml_load_string( $n['text'] );
gleich( 'News-Sitemap ist gültig', array( $n['code'], $xml instanceof SimpleXMLElement && count( $xml->url ) > 0, substr_count( $n['text'], 'Geheimnis' ) ), array( 200, true, 0 ) );
gleich( 'Nur Neues trägt die News-Angaben', array( str_contains( $n['text'], '<news:title>Reicht das noch?</news:title>' ), substr_count( $n['text'], '<news:news>' ) < substr_count( $n['text'], '<url>' ) ), array( true, true ) );
$r = $datei( 'robots.txt' )['text'];
gleich( 'robots.txt nennt beide Sitemaps und sperrt niemanden aus', array( substr_count( $r, 'Sitemap: ' ), preg_match( '#^Disallow: /\s*$#m', $r ), str_contains( $r, "Disallow: /saison/zufall/\n" ) ), array( 2, 0, true ) );
gleich( 'Beliebige Textdatei bleibt 404', $datei( str_repeat( 'a', 32 ) . '.txt' )['code'], 404 );

// IndexNow: Anfragen abfangen, nichts verlässt den Rechner.
$gesendet = array();
$antwort  = 200;
add_filter( 'pre_http_request', function ( $x, $args, $url ) use ( &$gesendet, &$antwort ) {
	if ( str_contains( $url, 'indexnow' ) ) {
		$gesendet[] = json_decode( $args['body'], true );
		return array( 'response' => array( 'code' => $antwort, 'message' => '' ), 'headers' => array(), 'body' => '', 'cookies' => array() );
	}
	return $x;
}, 10, 3 );
foreach ( array( 'liste', 'bekannt', 'letzte', 'schluessel' ) as $o ) {
	delete_option( "dcw_indexnow_$o" );
}
gleich( 'Testserver meldet nichts', array( dcw_in_lauf(), count( $gesendet ) ), array( false, 0 ) );
add_filter( 'dcw_indexnow', '__return_true' );
update_option( 'blog_public', '0' );
gleich( 'Solange Suchmaschinen ausgesperrt sind, auch nicht', array( dcw_in_lauf(), count( $gesendet ) ), array( false, 0 ) );
update_option( 'blog_public', '1' );
update_option( 'dcw_start', array( 'an' => 1, 'text' => 'Bald', 'schluessel' => 'nur-fuer-tests' ) );
gleich( 'Hinter der Hinweisseite auch nicht', array( dcw_in_lauf(), count( $gesendet ) ), array( false, 0 ) );
gleich( 'Hinweisseite verbirgt llms.txt', array( $datei( 'llms.txt' )['code'], $datei( 'news-sitemap.xml' )['code'] ), array( 503, 503 ) );
gleich( 'robots.txt nennt vor dem Start keine News-Sitemap', str_contains( $datei( 'robots.txt' )['text'], 'news-sitemap' ), false );
wp_clear_scheduled_hook( 'dcw_in_lauf' );
delete_option( 'dcw_start' );
update_option( 'dcw_start', array( 'an' => 1 ) );
update_option( 'dcw_start', array( 'an' => 0 ) );
gleich( 'Beim Ausschalten wird die Meldung eingeplant', (bool) wp_next_scheduled( 'dcw_in_lauf' ), true );
gleich( 'Start meldet die ganze Website', array( dcw_in_lauf(), count( $gesendet ), in_array( get_permalink( $p ), $gesendet[0]['urlList'], true ), in_array( get_permalink( $s ) . '1969-70/', $gesendet[0]['urlList'], true ) ), array( true, 1, true, true ) );
gleich( 'Gemeldet wird nur Öffentliches', array_values( array_filter( $gesendet[0]['urlList'], fn( $u ) => ! str_starts_with( $u, home_url( '/' ) ) || preg_match( '/geheimnis|impressum|\?p=/', $u ) ) ), array() );
$key = $gesendet[0]['key'];
gleich( 'Der Schlüssel liegt auf der Website', array( strlen( $key ), $datei( "$key.txt" )['text'] ), array( 32, $key ) );
gleich( 'Ohne Neues wird nichts gemeldet', array( dcw_in_lauf(), count( $gesendet ) ), array( true, 1 ) );
$antwort = 429;
wp_update_post( array( 'ID' => $p, 'post_content' => 'Neuer Text' ) );
gleich( 'Nach einem Fehler bleibt die Liste liegen', array( dcw_in_lauf(), get_option( 'dcw_indexnow_liste' ) ), array( false, array( get_permalink( $p ) ) ) );
$antwort = 200;
dcw_in_lauf();
gleich( 'Geändertes wird gemeldet', array( end( $gesendet )['urlList'], get_option( 'dcw_indexnow_liste' ) ), array( array( get_permalink( $p ), home_url( '/' ) ), array() ) );
$url = get_permalink( $p );
wp_update_post( array( 'ID' => $weg[0], 'post_content' => 'Noch ein Entwurf' ) );
wp_trash_post( $p );
dcw_in_lauf();
gleich( 'Zurückgezogenes wird mit der alten Adresse gemeldet, Entwürfe nie', end( $gesendet )['urlList'], array( $url, home_url( '/' ) ) );

foreach ( array_filter( array_merge( $weg, array( $p, $recht ) ) ) as $id ) {
	wp_delete_post( $id, true );
}
foreach ( array( 'liste', 'bekannt', 'letzte', 'schluessel' ) as $o ) {
	delete_option( "dcw_indexnow_$o" );
}
$alt[0] === false ? delete_option( 'dcw_start' ) : update_option( 'dcw_start', $alt[0] );
update_option( 'blog_public', $alt[1] );
ende();
