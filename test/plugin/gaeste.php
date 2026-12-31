<?php
/** Gastzugänge: öffnet Links wie ein Besucher, vor und nach dem Start. Aufruf: php gaeste.php <ordner> */
require __DIR__ . '/laden.php';

$alt = array( get_option( 'dcw_start' ), get_option( 'dcw_gaeste' ) );
wp_set_current_user( 1 );
$start = fn( $an ) => update_option( 'dcw_start', array( 'an' => $an ? '1' : '0', 'text' => 'Bald geht es los.', 'schluessel' => 'nurfuertests' ) );
$rubrik = fn( $slug ) => array( get_category_by_slug( $slug )->term_id );
$neu   = fn( $titel, $mehr = array() ) => wp_insert_post( $mehr + array( 'post_title' => $titel, 'post_name' => sanitize_title( $titel ), 'post_content' => "<!-- wp:paragraph --><p>Text zu $titel.</p><!-- /wp:paragraph -->", 'post_excerpt' => "Auszug $titel", 'post_status' => 'draft', 'post_category' => $rubrik( 'datencheck' ) ) );
$a     = $neu( 'Probe Anton' );
$b     = $neu( 'Probe Berta', array( 'post_status' => 'future', 'post_date' => wp_date( 'Y-m-d H:i:s', time() + 9 * DAY_IN_SECONDS ), 'post_category' => $rubrik( 'kull' ) ) );
$c     = $neu( 'Probe Caesar' );
$ohne  = $neu( 'Probe Dora', array( 'post_name' => '' ) );
$seite = $neu( 'Probe Seite', array( 'post_type' => 'page' ) );
$frei  = $neu( 'Probe Frei', array( 'post_status' => 'publish' ) );
$weg   = $neu( 'Probe Weg', array( 'post_status' => 'trash' ) );
$alle  = array();
$bis   = time() + 3 * DAY_IN_SECONDS;
/** Legt einen Zugang an und gibt Nummer und Link zurück. */
$zugang = function ( $mehr, $id = '' ) use ( &$alle, $bis ) {
	$id          = $id ? $id : 'g' . substr( md5( wp_json_encode( $mehr ) . count( $alle ) ), 0, 9 );
	$alle[ $id ] = dcw_ga_ergaenzen( $mehr + ( $alle[ $id ] ?? array( 'name' => 'Test', 'bis' => $bis, 'erstellt' => time() ) ) );
	update_option( 'dcw_gaeste', $alle, false );
	return array( $id, '/?gast=' . dcw_ga_kennung( $id, $alle[ $id ] ) );
};
/** Ein Browser mit eigenem Cookie-Speicher. */
class Gast {
	public $kekse = array();
	public $spur  = array();
	public $ziel  = '';
	public function holen( $pfad, $post = null, $folgen = true ) {
		$this->spur = array();
		for ( $i = 0; $i < 8; $i++ ) {
			$c = curl_init( ( getenv( 'BASIS' ) ?: 'http://127.0.0.1:8099' ) . $pfad );
			curl_setopt_array( $c, array( CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_PROXY => '', CURLOPT_TIMEOUT => 30, CURLOPT_COOKIE => implode( '; ', array_map( fn( $k, $v ) => "$k=$v", array_keys( $this->kekse ), $this->kekse ) ) ) + ( $post === null ? array() : array( CURLOPT_POSTFIELDS => http_build_query( $post ) ) ) );
			$roh  = (string) curl_exec( $c );
			$l    = curl_getinfo( $c, CURLINFO_HEADER_SIZE );
			$aus  = array( 'code' => curl_getinfo( $c, CURLINFO_RESPONSE_CODE ), 'kopf' => substr( $roh, 0, $l ), 'text' => substr( $roh, $l ) );
			preg_match_all( '/^set-cookie: ([^=]+)=([^;\r\n]*)/mi', $aus['kopf'], $m, PREG_SET_ORDER );
			foreach ( $m as $k ) {
				$this->kekse[ $k[1] ] = $k[2];
			}
			$this->ziel = $pfad;
			$this->spur[] = $aus;
			if ( ! $folgen || $aus['code'] < 300 || $aus['code'] > 399 || ! preg_match( '/^location: (\S+)/mi', $aus['kopf'], $m ) ) {
				return $aus;
			}
			$pfad = str_replace( home_url(), '', $m[1] );
			$post = null;
		}
		return $aus;
	}
	public function sieht( $pfad, $text ) {
		$a = $this->holen( $pfad );
		return array( $a['code'], str_contains( $a['text'], $text ) );
	}
}

/* ---------- Vor dem Start: nur ein Beitrag ---------- */
$start( true );
list( $id1, $link1 ) = $zugang( array( 'ids' => array( $a ) ) );
$g = new Gast();
gleich( 'Ohne Zugang bleibt der Entwurf hinter der Hinweisseite', array( $g->sieht( "/?p=$a", 'Text zu Probe Anton' ), $g->sieht( '/probe-anton/', 'Text zu Probe Anton' ) ), array( array( 503, false ), array( 503, false ) ) );
$x = $g->holen( $link1 );
gleich( 'Link führt zum Beitrag, die Adresse verrät ihn nicht mehr', array( $x['code'], str_contains( $x['text'], 'Text zu Probe Anton' ), $g->ziel ), array( 200, true, '/probe-anton/' ) );
gleich( 'Nichts davon wird zwischengespeichert oder gefunden', array( (bool) preg_match( '/^cache-control:.*no-store/mi', $x['kopf'] ), (bool) preg_match( '/^x-robots-tag: noindex/mi', $x['kopf'] ), str_contains( $x['text'], "noindex" ) ), array( true, true, true ) );
gleich( 'Die Seite mit dem Link gibt die Adresse nicht weiter', array( (bool) preg_match( '/^referrer-policy: no-referrer/mi', $g->spur[0]['kopf'] ), (bool) preg_match( '/httponly/i', $g->spur[0]['kopf'] ), (bool) preg_match( '/samesite=lax/i', $g->spur[0]['kopf'] ) ), array( true, true, true ) );
$glatt = fn( $t ) => str_replace( array( "\u{a0}", "\u{2060}", '&nbsp;' ), array( ' ', '', ' ' ), $t );
gleich( 'Der Streifen nennt das Ende', str_contains( $glatt( $x['text'] ), 'Für dich freigeschaltet bis ' . $glatt( dcw_ga_zeit( $bis ) ) ), true );
gleich( 'Unter dem Beitrag stehen keine, die der Gast nicht öffnen kann', (bool) preg_match( '/Probe (Berta|Caesar|Dora|Frei|Seite|Weg)/', $x['text'] ), false );
gleich( 'Kein Menü, kein Kommentarfeld', array( str_contains( $x['text'], 'class="menue"' ), str_contains( $x['text'], 'comment-form' ) ), array( false, false ) );
$x = $g->holen( '/' );
gleich( 'Startseite zeigt nur die eigene Liste', array( $x['code'], str_contains( $x['text'], 'Probe Anton' ), (bool) preg_match( '/Probe (Berta|Caesar|Dora|Frei|Seite|Weg)/', $x['text'] ) ), array( 200, true, false ) );
foreach ( array( "/?p=$b", '/probe-berta/', "/?p=$c", "/?page_id=$seite", "/?p=$frei", '/probe-frei/', '/?s=Probe', '/category/datencheck/', '/saison/', '/feed/', '/?feed=rss2&p=' . $a, "/?p=$a&feed=rss2", '/wp-sitemap.xml', "/?p=$a&embed=true", '/llms.txt', "/?p=$weg", "/?p=$c&page_id=$a", "/?name=probe-anton&p=$c", "/?p=$a&name=probe-caesar", "/?dct_live=1&p=$c", '/?dct_live=1&s=Probe', "/?preview=true&p=$c", "/?attachment_id=$c", "/?dct_teilbild=$c&p=$c", '/?post_type=post&posts_per_page=99', '/2026/', '/author/fohlendaten/', '/?dct_live=1', '/?dct_live=quatsch', '/?dct_spieltag=quatsch', '/?dct_live[]=1' ) as $pfad ) {
	$x = $g->holen( $pfad );
	gleich( "Nur Anton ist frei: $pfad", array( in_array( $x['code'], array( 200, 403, 404, 503 ), true ), preg_match_all( '/Probe[ -](Berta|Caesar|Dora|Frei|Seite|Weg)/i', preg_replace( '/value="[^"]*"|\?s=\S+/', '', $x['text'] ) ) ), array( true, 0 ) );
}
foreach ( array( "/wp-json/wp/v2/posts/$a", '/wp-json/wp/v2/posts?status=draft', "/wp-json/oembed/1.0/embed?url=" . home_url( "/?p=$a" ), '/wp-json/wp/v2/search?search=Probe' ) as $pfad ) {
	gleich( "REST bleibt zu: $pfad", str_contains( $g->holen( $pfad )['text'], 'Probe Anton' ), false );
}
gleich( 'Kommentar zu einem Entwurf geht nicht durch', str_contains( ( $g->holen( '/wp-comments-post.php', array( 'comment_post_ID' => $a, 'comment' => 'Hallo', 'author' => 'X', 'email' => 'x@example.org' ), false ) )['kopf'], 'unapproved=' ) || get_comments( array( 'post_id' => $a, 'count' => true, 'status' => 'any' ) ) > 0, false );
gleich( 'Impressum bleibt offen', $g->holen( '/impressum/' )['code'], 200 );
gleich( 'Ein Besuch, ein Gerät', array( dcw_ga_nutzung( $id1 )['zahl'], count( dcw_ga_nutzung( $id1 )['geraete'] ) ), array( 1, 1 ) );

/* ---------- Gefälschtes ---------- */
$f = new Gast();
foreach ( array( 'Unbekannter Zugang' => '/?gast=gaaaaaaaaa-' . str_repeat( 'a', 24 ), 'Falsche Prüfsumme' => "/?gast=$id1-" . str_repeat( 'a', 24 ), 'Abgeschnitten' => substr( $link1, 0, -1 ), 'Ohne Prüfsumme' => "/?gast=$id1", 'Leer' => '/?gast=' ) as $was => $pfad ) {
	$x = $f->holen( $pfad );
	gleich( "$was: kein Zutritt, kein Cookie", array( $x['code'], $f->kekse, str_contains( $x['text'], 'Probe' ) ), array( 404, array(), false ) );
}
gleich( 'Als Liste geschickt: kein Fehler', $f->holen( '/?gast[]=x' )['code'], 503 );
gleich( 'Großbuchstaben im Link schaden nicht', ( new Gast() )->sieht( strtoupper( $link1 ) === $link1 ? $link1 : '/?gast=' . strtoupper( substr( $link1, 7 ) ), 'Text zu Probe Anton' ), array( 200, true ) );
list( $id2, $link2 ) = $zugang( array( 'ids' => array( $c ) ) );
$f->kekse = array( "dcw_gast_$id2" => $g->kekse[ "dcw_gast_$id1" ] );
gleich( 'Ein Cookie gilt nur für seinen Zugang', $f->sieht( "/?p=$c", 'Text zu Probe Caesar' ), array( 503, false ) );
$f->kekse = array( "dcw_gast_$id1" => str_repeat( '0', 56 ) );
gleich( 'Erfundenes Cookie hilft nicht', $f->sieht( "/?p=$a", 'Text zu Probe Anton' ), array( 503, false ) );
wp_cache_flush();
gleich( 'Ohne Cookies erklärt die Seite das und zählt niemanden', array( ( function () use ( $link2 ) {
	$x = holen( "$link2" );
	return array( $x['code'], str_contains( $x['text'], 'nimmt das Cookie nicht an' ), str_contains( $x['text'], 'og:title' ) );
} )(), dcw_ga_nutzung( $id2 )['zahl'] ), array( array( 200, true, true ), 0 ) );

/* ---------- Mehrere Zugänge, mehrere Beiträge ---------- */
$x = $g->holen( $link2 );
gleich( 'Zweiter Link kommt dazu, der erste gilt weiter', array( str_contains( $x['text'], 'Text zu Probe Caesar' ), $g->sieht( '/probe-anton/', 'Text zu Probe Anton' ) ), array( true, array( 200, true ) ) );
list( $id3, $link3 ) = $zugang( array( 'ids' => array( $b, $ohne, $seite, $weg, 999999 ) ) );
$m = new Gast();
$x = $m->holen( $link3 );
gleich( 'Mehrere Beiträge: erst die Liste, ohne Papierkorb', array( $x['code'], $m->ziel, substr_count( $x['text'], '<li>' ), str_contains( $x['text'], 'Probe Weg' ) ), array( 200, '/?gast=liste', 3, false ) );
gleich( 'Geplantes, Entwurf ohne Adresse und Seite gehen auf', array( $m->sieht( '/probe-berta/', 'Text zu Probe Berta' ), $m->sieht( "/?p=$ohne", 'Text zu Probe Dora' ), $m->sieht( '/probe-seite/', 'Text zu Probe Seite' ), $m->ziel ), array( array( 200, true ), array( 200, true ), array( 200, true ), '/probe-seite/' ) );
gleich( 'Der Papierkorb bleibt zu', $m->sieht( "/?p=$weg", 'Text zu Probe Weg' )[1], false );
gleich( 'Seite mit Unterseiten: Saison samt Spielzeit', ( function () use ( $zugang ) {
	list( , $l ) = $zugang( array( 'ids' => array( get_page_by_path( 'saison' )->ID ) ) );
	$s = new Gast();
	$s->holen( $l );
	return array( $s->ziel, $s->holen( '/?dct_spieltag=1' )['code'], $s->holen( '/zweikaempfe/' )['code'] );
} )(), array( '/saison/', 200, 403 ) );

/* ---------- Ganze Website ---------- */
list( $id4, $link4 ) = $zugang( array( 'art' => 'alles' ) );
$v = new Gast();
$x = $v->holen( $link4 );
gleich( 'Ganze Website: Startseite mit Menü und Entwürfen', array( $x['code'], $v->ziel, str_contains( $x['text'], 'class="menue"' ), $v->sieht( '/category/datencheck/', 'Probe Anton' ), $v->sieht( '/probe-berta/', 'Text zu Probe Berta' ), $v->sieht( '/?s=Caesar', 'Probe Caesar' ) ), array( 200, '/', true, array( 200, true ), array( 200, true ), array( 200, true ) ) );
gleich( 'Für Maschinen ändert sich nichts', array_map( fn( $pfad ) => $v->holen( $pfad )['code'], array( '/feed/', '/wp-sitemap.xml', '/llms.txt', '/robots.txt', '/news-sitemap.xml' ) ), array_map( fn( $pfad ) => holen( $pfad )['code'], array( '/feed/', '/wp-sitemap.xml', '/llms.txt', '/robots.txt', '/news-sitemap.xml' ) ) );
gleich( 'Das Cookie des dauerhaften Links bekommt ein Gast nie', array_keys( $v->kekse ), array( "dcw_gast_$id4" ) );
$impr = get_page_by_path( 'impressum' )->ID;
wp_update_post( array( 'ID' => $impr, 'post_status' => 'draft', 'post_content' => 'Geheimstraße 7' ) );
gleich( 'Unveröffentlichtes Impressum sieht auch dieser Gast nicht', array( $v->sieht( '/impressum/', 'Geheimstraße' ), $v->sieht( "/?page_id=$impr", 'Geheimstraße' ), $v->sieht( '/?s=Geheimstra%C3%9Fe', 'Geheimstraße 7' )[1] ), array( array( 403, false ), array( 403, false ), false ) );
wp_update_post( array( 'ID' => $impr, 'post_status' => 'publish' ) );

/* ---------- Zeit, Sperren, neuer Link ---------- */
$zugang( array( 'pause' => 1 ), $id1 );
$zugang( array( 'bis' => time() - 5 ), $id2 );
gleich( 'Sperren und Ablauf wirken sofort, auch mit Cookie', array( $g->sieht( '/probe-anton/', 'Text zu' ), $g->sieht( '/probe-caesar/', 'Text zu' ), $g->sieht( $link1, 'gerade gesperrt' ), $g->sieht( $link2, 'ist abgelaufen' ) ), array( array( 503, false ), array( 503, false ), array( 403, true ), array( 403, true ) ) );
$zugang( array( 'pause' => 0 ), $id1 );
wp_cache_flush();
$zugang( array( 'bis' => $bis ), $id2 );
gleich( 'Freigeben und Verlängern auch, ohne neues Gerät', array( $g->sieht( '/probe-anton/', 'Text zu' ), $g->sieht( '/probe-caesar/', 'Text zu' ), dcw_ga_nutzung( $id2 )['zahl'] ), array( array( 200, true ), array( 200, true ), 1 ) );
$zugang( array( 'ab' => time() + 3600 ), $id1 );
gleich( 'Vor dem Beginn ist noch zu', array( $g->sieht( '/probe-anton/', 'Text zu' )[1], $g->sieht( $link1, 'funktioniert ab' ) ), array( false, array( 403, true ) ) );
$zugang( array( 'ab' => 0, 'fassung' => 2 ), $id1 );
gleich( 'Neuer Link: alter Link und altes Cookie sind tot', array( $g->sieht( '/probe-anton/', 'Text zu' )[1], $g->sieht( $link1, 'funktioniert nicht' ), $g->sieht( '/?gast=' . dcw_ga_kennung( $id1, $alle[ $id1 ] ), 'Text zu Probe Anton' ) ), array( false, array( 404, true ), array( 200, true ) ) );

/* ---------- Passwort und Geräte ---------- */
list( $id5, $link5 ) = $zugang( array( 'ids' => array( $a ), 'passwort' => wp_hash_password( 'Fohlen' ) ) );
$p = new Gast();
gleich( 'Passwort: erst fragen, falsches abweisen, richtiges durchlassen', array( $p->sieht( $link5, 'Wie lautet das Passwort?' ), $p->kekse, $p->holen( $link5, array( 'dcw_gast' => 'los' ) )['code'], $p->kekse, str_contains( $p->holen( $link5, array( 'dcw_gast' => ' Fohlen ' ) )['text'], 'Text zu Probe Anton' ) ), array( array( 200, true ), array(), 403, array(), true ) );
$zugang( array( 'passwort' => wp_hash_password( 'Anders' ) ), $id5 );
gleich( 'Neues Passwort: alle müssen es neu eingeben', array( $p->sieht( '/probe-anton/', 'Text zu' )[1], $p->sieht( $link5, 'Wie lautet das Passwort?' ) ), array( false, array( 200, true ) ) );
$q = new Gast();
for ( $i = 0; $i < 10; $i++ ) {
	$q->holen( $link5, array( 'dcw_gast' => "falsch$i" ) );
}
gleich( 'Nach zehn Fehlversuchen ist Pause, auch für das richtige', array( $q->holen( $link5, array( 'dcw_gast' => 'Anders' ) )['code'], $q->kekse ), array( 429, array() ) );

list( $id6, $link6 ) = $zugang( array( 'ids' => array( $a ), 'geraete' => 2 ) );
$eins = new Gast();
gleich( 'Begrenzte Geräte: Öffnen allein zählt nicht', array( $eins->sieht( $link6, 'Auf diesem Gerät lesen' ), $eins->kekse, dcw_ga_nutzung( $id6 )['zahl'] ), array( array( 200, true ), array(), 0 ) );
$zwei = new Gast();
$drei = new Gast();
gleich( 'Zwei Geräte gehen, das dritte nicht', array( str_contains( $eins->holen( $link6, array( 'dcw_gast' => 'los' ) )['text'], 'Text zu' ), str_contains( $zwei->holen( $link6, array( 'dcw_gast' => 'los' ) )['text'], 'Text zu' ), str_contains( $drei->holen( $link6, array( 'dcw_gast' => 'los' ) )['text'], 'schon vergeben' ), $drei->sieht( '/probe-anton/', 'Text zu' ), $eins->sieht( $link6, 'Text zu' ) ), array( true, true, true, array( 503, false ), array( 200, true ) ) );
// Zehn gleichzeitig: Es dürfen nur so viele hinein wie erlaubt.
list( $id7, $link7 ) = $zugang( array( 'ids' => array( $a ), 'geraete' => 3 ) );
$mh = curl_multi_init();
$ch = array();
for ( $i = 0; $i < 10; $i++ ) {
	$geraet = bin2hex( random_bytes( 8 ) );
	$ch[]   = $c1 = curl_init( ( getenv( 'BASIS' ) ?: 'http://127.0.0.1:8099' ) . $link7 . '&weiter=1' );
	curl_setopt_array( $c1, array( CURLOPT_RETURNTRANSFER => true, CURLOPT_PROXY => '', CURLOPT_COOKIE => "dcw_gast_$id7=" . dcw_ga_cookie_wert( $id7, $alle[ $id7 ], $geraet ) ) );
	curl_multi_add_handle( $mh, $c1 );
}
do {
	curl_multi_exec( $mh, $laeuft );
	curl_multi_select( $mh, .2 );
} while ( $laeuft );
wp_cache_flush();
gleich( 'Zehn Geräte gleichzeitig, drei erlaubt', array( count( array_filter( $ch, fn( $x ) => curl_getinfo( $x, CURLINFO_RESPONSE_CODE ) === 302 ) ), dcw_ga_nutzung( $id7 )['zahl'] ), array( 3, 3 ) );

/* ---------- Nach dem Start ---------- */
$start( false );
wp_cache_flush();
$o = new Gast();
gleich( 'Nach dem Start: ohne Zugang 404', array( $o->sieht( '/probe-berta/', 'Text zu' ), $o->sieht( '/probe-frei/', 'Text zu Probe Frei' ) ), array( array( 404, false ), array( 200, true ) ) );
$x = $m->holen( '/probe-berta/' );
gleich( 'Gast sieht seinen Entwurf mit Menü und Streifen', array( $x['code'], str_contains( $x['text'], 'Text zu Probe Berta' ), str_contains( $x['text'], 'class="menue"' ), str_contains( $x['text'], 'Noch nicht veröffentlicht.' ) ), array( 200, true, true, true ) );
gleich( 'Andere Entwürfe nicht, Veröffentlichtes schon und ohne Streifen', array( $m->sieht( '/probe-caesar/', 'Text zu' ), $m->sieht( '/probe-frei/', 'Text zu Probe Frei' ), $m->sieht( '/probe-frei/', 'class="dcw-gast"' )[1] ), array( array( 404, false ), array( 200, true ), false ) );
gleich( 'Feed, Sitemap und llms.txt nennen keinen Entwurf', array_map( fn( $pfad ) => preg_match( '/Probe[ -](Anton|Berta|Caesar)/i', $m->holen( $pfad )['text'] . $v->holen( $pfad )['text'] ), array( '/feed/', '/wp-sitemap-posts-post-1.xml', '/llms.txt', '/news-sitemap.xml', '/wp-json/wp/v2/posts?per_page=100' ) ), array( 0, 0, 0, 0, 0 ) );
gleich( 'Ganze Website zeigt auch dann noch Entwürfe', array( $v->sieht( '/probe-caesar/', 'Text zu Probe Caesar' ), $v->sieht( '/category/datencheck/', 'Probe Anton' ) ), array( array( 200, true ), array( 200, true ) ) );
gleich( 'Andere Besucher sehen in den Listen weiter nur Veröffentlichtes', array( $o->sieht( '/category/datencheck/', 'Probe Anton' ), $o->sieht( '/category/datencheck/', 'Probe Frei' ) ), array( array( 200, false ), array( 200, true ) ) );
gleich( 'In der Datenbank ist alles beim Alten', array_map( fn( $i ) => $GLOBALS['wpdb']->get_var( "SELECT post_status FROM {$GLOBALS['wpdb']->posts} WHERE ID = " . (int) $i ), array( $a, $b, $c, $ohne, $seite ) ), array( 'draft', 'future', 'draft', 'draft', 'draft' ) );

/* ---------- Verwaltung ---------- */
$start( true );
$admin = new Gast();
gleich( 'Verwaltung ist ohne Anmeldung zu', array( $admin->holen( '/wp-admin/admin.php?page=dcw-gaeste', null, false )['code'], $admin->holen( '/wp-admin/admin.php?page=dcw-gaeste', array( 'dcw_ga_tun' => 'loeschen', 'zugang' => $id1 ), false )['code'], isset( get_option( 'dcw_gaeste' )[ $id1 ] ) ), array( 302, 302, true ) );
$anmelden = function ( $wer ) {
	$r        = new Gast();
	$ablauf   = time() + 3600;
	$sitzung  = WP_Session_Tokens::get_instance( $wer )->create( $ablauf );
	$r->kekse = array( AUTH_COOKIE => rawurlencode( wp_generate_auth_cookie( $wer, $ablauf, 'auth', $sitzung ) ), LOGGED_IN_COOKIE => rawurlencode( wp_generate_auth_cookie( $wer, $ablauf, 'logged_in', $sitzung ) ) );
	return $r;
};
$red   = wp_insert_user( array( 'user_login' => 'testredaktion', 'user_pass' => wp_generate_password(), 'role' => 'editor' ) );
gleich( 'Redakteure ohne Verwaltungsrechte auch nicht', $anmelden( $red )->holen( '/wp-admin/admin.php?page=dcw-gaeste' )['code'], 403 );
require_once ABSPATH . 'wp-admin/includes/user.php';
wp_delete_user( $red );
$admin = $anmelden( 1 );
$x     = $admin->holen( '/wp-admin/admin.php?page=dcw-gaeste&ansicht=neu&beitrag=' . $b );
preg_match( '/name="_wpnonce" value="([^"]+)"/', $x['text'], $n );
gleich( 'Formular öffnet mit dem gewählten Beitrag', array( $x['code'], (bool) preg_match( '/value="' . $b . '"\s+checked/', $x['text'] ), str_contains( $x['text'], 'geplant für den' ), str_contains( $x['text'], 'Impressum' ) && preg_match( '/name="ids\[\]" value="' . $impr . '"/', $x['text'] ) ), array( 200, true, true, false ) );
$form  = array( '_wpnonce' => $n[1] ?? '', 'dcw_ga_tun' => 'speichern', 'name' => 'Papa "<b>X</b>" O\'Neil', 'art' => 'auswahl', 'ids' => array( $b ), 'dauer' => '72' );
gleich( 'Ohne Sicherheitsschlüssel wird nichts gespeichert', array( $admin->holen( '/wp-admin/admin.php?page=dcw-gaeste', array( '_wpnonce' => 'falsch' ) + $form )['code'], count( get_option( 'dcw_gaeste' ) ) ), array( 403, count( $alle ) ) );
$x = $admin->holen( '/wp-admin/admin.php?page=dcw-gaeste', $form );
wp_cache_flush();
$da = dcw_ga_alle();
$nr = array_key_last( $da );
gleich( 'Anlegen: Name sauber, drei Tage, Link steht da', array( $da[ $nr ]['name'], abs( $da[ $nr ]['bis'] - time() - 3 * DAY_IN_SECONDS ) < 60, $da[ $nr ]['ids'], str_contains( $x['text'], dcw_ga_kennung( $nr, $da[ $nr ] ) ), str_contains( $x['text'], '<b>X' ) ), array( 'Papa "X" O\'Neil', true, array( $b ), true, false ) );
gleich( 'Der neue Link funktioniert', ( new Gast() )->sieht( '/?gast=' . dcw_ga_kennung( $nr, $da[ $nr ] ), 'Text zu Probe Berta' ), array( 200, true ) );
$x = $admin->holen( '/?gast=' . dcw_ga_kennung( $nr, $da[ $nr ] ) );
gleich( 'Angemeldet: Hinweis statt Zählung', array( str_contains( $x['text'], 'Du bist angemeldet' ), dcw_ga_nutzung( $nr )['zahl'] ), array( true, 1 ) );
$knopf = fn( $tun ) => $admin->holen( '/wp-admin/admin.php?page=dcw-gaeste', array( '_wpnonce' => $n[1], 'dcw_ga_tun' => $tun, 'zugang' => $nr ) );
$jetzt = function () use ( $nr ) {
	wp_cache_flush();
	return dcw_ga_alle()[ $nr ] ?? null;
};
$knopf( 'sperren' );
$s1 = dcw_ga_stand( $jetzt() );
$knopf( 'freigeben' );
$s2 = dcw_ga_stand( $jetzt() );
$knopf( 'laenger' );
$s3 = $jetzt()['bis'] - $da[ $nr ]['bis'];
$knopf( 'neuer_link' );
gleich( 'Knöpfe: sperren, freigeben, verlängern, neuer Link', array( $s1, $s2, $s3, $jetzt()['fassung'] ), array( 'pause', 'offen', WEEK_IN_SECONDS, 2 ) );
$zuvor = $jetzt();
$x     = $admin->holen( '/wp-admin/admin.php?page=dcw-gaeste', array( 'zugang' => $nr, 'name' => 'Papa', 'dauer' => 'datum', 'bis' => '2020-01-01T10:00' ) + $form );
gleich( 'Ende in der Vergangenheit: Fehler, nichts geändert', array( str_contains( $x['text'], 'liegt in der Vergangenheit' ), $jetzt() ), array( true, $zuvor ) );
$bald = wp_date( 'Y-m-d\TH:i', time() + 2 * DAY_IN_SECONDS );
$admin->holen( '/wp-admin/admin.php?page=dcw-gaeste', array( 'zugang' => $nr, 'name' => 'Papa', 'dauer' => 'datum', 'bis' => $bald, 'passwort' => 'Raute', 'geraete' => '2' ) + $form );
$x = $jetzt();
gleich( 'Bearbeiten: Ende, Passwort und Geräte', array( $x['name'], wp_date( 'Y-m-d\TH:i', $x['bis'] ), wp_check_password( 'Raute', $x['passwort'] ), $x['geraete'] ), array( 'Papa', $bald, true, 2 ) );
$admin->holen( '/wp-admin/admin.php?page=dcw-gaeste', array( 'zugang' => $nr, 'name' => 'Papa', 'dauer' => 'datum', 'bis' => $bald ) + $form );
gleich( 'Leeres Passwortfeld behält das Passwort', wp_check_password( 'Raute', $jetzt()['passwort'] ), true );
$knopf( 'loeschen' );
gleich( 'Löschen entfernt auch die Besuche', array( $jetzt(), get_option( "dcw_gast_$nr" ) ), array( null, false ) );
$x = $admin->holen( '/wp-admin/edit.php' )['text'];
gleich( 'In der Beitragsliste steht der Gastlink', str_contains( $x, 'ansicht=neu&#038;beitrag=' . $a ) || str_contains( $x, 'ansicht=neu&amp;beitrag=' . $a ), true );
$x = $admin->holen( '/wp-admin/options-general.php?page=dcw-start' )['text'];
preg_match( '/name="_wpnonce" value="([^"]+)"[^>]*><input[^>]*_wp_http_referer[^>]*>\s*<input type="hidden" name="action" value="dcw_st_neu"/', $x, $n2 );
$admin->holen( '/wp-admin/admin-post.php', array( 'action' => 'dcw_st_neu', '_wpnonce' => $n2[1] ?? '' ) );
wp_cache_flush();
gleich( 'Neuer Vorschaulink: der alte ist tot, die Hinweisseite bleibt an', array( ( new Gast() )->holen( '/?fd_vorschau=nurfuertests' )['code'], strlen( get_option( 'dcw_start' )['schluessel'] ), get_option( 'dcw_start' )['an'], get_option( 'dcw_start' )['text'] ), array( 503, 24, '1', 'Bald geht es los.' ) );

/* ---------- Einzelheiten ---------- */
gleich( 'Zeiten gelten in der Zeitzone der Website', array( dcw_ga_zeit( ( new DateTimeImmutable( '2027-01-03 18:00', wp_timezone() ) )->getTimestamp() ), dcw_ga_zeit( ( new DateTimeImmutable( '2027-07-03 18:05', wp_timezone() ) )->getTimestamp() ) ), array( "Sonntag, 3.\u{a0}Januar, 18 Uhr", "Samstag, 3.\u{a0}Juli, 18:05 Uhr" ) );
$alle = dcw_ga_alle();
$alle['galtesalte'] = dcw_ga_ergaenzen( array( 'bis' => time() - 31 * DAY_IN_SECONDS ) );
$alle['gneuesneue'] = dcw_ga_ergaenzen( array( 'bis' => time() - 29 * DAY_IN_SECONDS ) );
update_option( 'dcw_gaeste', $alle, false );
update_option( 'dcw_gast_galtesalte', array( 'zahl' => 1 ), false );
do_action( 'dcw_af_taeglich' );
gleich( 'Nach 30 Tagen wird gelöscht', array( isset( dcw_ga_alle()['galtesalte'] ), isset( dcw_ga_alle()['gneuesneue'] ), get_option( 'dcw_gast_galtesalte' ) ), array( false, true, false ) );

foreach ( array_keys( dcw_ga_alle() ) as $i ) {
	delete_option( "dcw_gast_$i" );
	delete_transient( "dcw_gast_pw_$i" );
}
foreach ( array( $a, $b, $c, $ohne, $seite, $frei, $weg ) as $i ) {
	wp_delete_post( $i, true );
}
foreach ( array( 'dcw_start', 'dcw_gaeste' ) as $i => $o ) {
	$alt[ $i ] === false ? delete_option( $o ) : update_option( $o, $alt[ $i ], false );
}
gleich( 'Keine Sperre bleibt liegen', (int) $GLOBALS['wpdb']->get_var( "SELECT COUNT(*) FROM {$GLOBALS['wpdb']->options} WHERE option_name LIKE 'dcw\\_gast\\_sperre%'" ), 0 );
ende();
