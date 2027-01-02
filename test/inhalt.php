<?php
/**
 * Installiert WordPress und legt erfundene Beiträge an. Alle Texte, Namen und Zahlen sind ausgedacht,
 * die Bilder werden hier gezeichnet. Aufruf: php inhalt.php <ordner>
 */
$ordner = rtrim( $argv[1] ?? '', '/' );
define( 'WP_INSTALLING', true );
$_SERVER['HTTP_HOST'] = '127.0.0.1:8099';
require $ordner . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

if ( ! is_blog_installed() ) {
	wp_install( 'Fohlendaten', 'redaktion', 'test@example.org', true, '', 'nur-fuer-tests' );
}
wp_set_current_user( 1 );
wp_update_user( array( 'ID' => 1, 'display_name' => 'Fohlendaten' ) );
update_option( 'blogdescription', 'Datenchecks und Geschichten über Borussia Mönchengladbach' );
update_option( 'timezone_string', 'Europe/Berlin' );
update_option( 'date_format', 'j. F Y' );
update_option( 'posts_per_page', 10 );
update_option( 'permalink_structure', '/%postname%/' );
update_option( 'show_on_front', 'posts' );
switch_theme( 'datencheck-theme' );
// Alle eigenen Plugins aus dem Ordner plugin/ einschalten.
foreach ( glob( dirname( __DIR__ ) . '/plugin/*', GLOB_ONLYDIR ) as $dct_p ) {
	$dct_n  = basename( $dct_p );
	$fehler = activate_plugin( "$dct_n/$dct_n.php" );
	if ( is_wp_error( $fehler ) ) {
		fwrite( STDERR, $dct_n . ': ' . $fehler->get_error_message() . "\n" );
		exit( 1 );
	}
}
foreach ( get_posts( array( 'post_type' => array( 'post', 'page' ), 'numberposts' => -1, 'post_status' => 'any' ) ) as $alt ) {
	wp_delete_post( $alt->ID, true );
}
kses_remove_filters();

/**
 * Zeichnet ein Spielfeld als Platzhalter.
 */
function test_bild( $nr, $b, $h, $grau ) {
	$g    = imagecreatetruecolor( $b, $h );
	$bahn = $grau ? array( array( 120, 120, 120 ), array( 140, 140, 140 ) ) : array( array( 0, 128, 60 ), array( 12, 142, 74 ) );
	for ( $i = 0; $i < 12; $i++ ) {
		$f = $bahn[ $i % 2 ];
		imagefilledrectangle( $g, (int) ( $i * $b / 12 ), 0, (int) ( ( $i + 1 ) * $b / 12 ), $h, imagecolorallocate( $g, ...$f ) );
	}
	$weiss = imagecolorallocate( $g, 255, 255, 255 );
	imagesetthickness( $g, 8 );
	imagerectangle( $g, 60, 60, $b - 60, $h - 60, $weiss );
	imageline( $g, (int) ( $b / 2 ), 60, (int) ( $b / 2 ), $h - 60, $weiss );
	for ( $r = 0; $r < 8; $r++ ) {
		imageellipse( $g, (int) ( $b / 2 ), (int) ( $h / 2 ), 400 + $r, 400 + $r, $weiss );
	}
	imagefilledellipse( $g, (int) ( $b * ( 0.2 + 0.09 * ( $nr % 7 ) ) ), (int) ( $h * .42 ), 150, 150, imagecolorallocate( $g, 10, 18, 16 ) );
	ob_start();
	imagejpeg( $g, null, 78 );
	$datei = wp_upload_bits( "platzhalter-$nr.jpg", null, ob_get_clean() );
	$id    = wp_insert_attachment( array( 'post_mime_type' => 'image/jpeg', 'post_title' => "Platzhalter $nr: gezeichnetes Spielfeld", 'post_excerpt' => 'Grafik: Test, <a href="https://creativecommons.org/publicdomain/zero/1.0/deed.de" rel="license">CC0</a>, <a href="https://example.org/">Quelle</a>', 'post_content' => 'Gezeichnetes Spielfeld', 'post_status' => 'inherit' ), $datei['file'] );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $datei['file'] ) );
	update_post_meta( $id, '_wp_attachment_image_alt', 'Gezeichnetes Spielfeld von oben' );
	return $id;
}

$absatz = array(
	'Die Mannschaft stand tief, der Ball lief trotzdem. Wer nur das Ergebnis kennt, übersieht, wie lange das Spiel offen war und wie wenig am Ende gefehlt hat.',
	'Aus 25 Metern fällt selten ein Tor. Aus der Nähe schon eher, und genau dort kam in dieser erfundenen Partie kaum jemand an den Ball.',
	'Nach der Pause rückte das Mittelfeld weiter auf. Dahinter entstand Platz, den der Gegner erst in der Schlussphase nutzte, dann aber gleich zweimal.',
	'Alle Zahlen auf dieser Seite sind ausgedacht. Sie stehen hier nur, damit Tabellen, Grafiken und Zeilenumbrüche so aussehen wie später auf der echten Seite.',
);
$p  = fn( $t ) => "<!-- wp:paragraph --><p>$t</p><!-- /wp:paragraph -->\n";
$h2 = fn( $t ) => "<!-- wp:heading --><h2 class=\"wp-block-heading\">$t</h2><!-- /wp:heading -->\n";
$text = function ( $kapitel ) use ( $absatz, $p, $h2 ) {
	$html = $p( $absatz[0] ) . $p( $absatz[1] );
	foreach ( $kapitel as $i => $k ) {
		$html .= $h2( $k ) . $p( $absatz[ $i % 4 ] ) . $p( $absatz[ ( $i + 1 ) % 4 ] ) . $p( $absatz[ ( $i + 2 ) % 4 ] );
	}
	return $html;
};
$tabelle = '<!-- wp:table --><figure class="wp-block-table"><table class="has-fixed-layout"><thead><tr><th>Name</th><th>Zweikämpfe</th><th>Quote</th><th>Fehler</th><th>Note</th><th>Minuten</th></tr></thead><tbody>' . implode( '', array_map( fn( $n ) => "<tr><td>$n</td><td>48</td><td>59 %</td><td>1</td><td>7,1</td><td>1.080</td></tr>", array( 'Muster', 'Beispielmann', 'Langername-Doppelt', 'Test' ) ) ) . '</tbody></table><figcaption class="wp-element-caption">Erfundene Werte</figcaption></figure><!-- /wp:table -->' . "\n";
$bau = '<!-- wp:group {"className":"is-style-zahl"} --><div class="wp-block-group is-style-zahl"><!-- wp:paragraph --><p>36</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>erfundene Gegentore nach 14 erfundenen Spielen</p><!-- /wp:paragraph --></div><!-- /wp:group -->' . "\n"
	. '<!-- wp:shortcode -->[aufstellung titel="Drei hinten, zwei davor" text="3-4-2-1 mit erfundenen Namen" quelle="Test"]1 Muster | 3 Beispiel, 5 Leszczynski, 4 Test? | 22 Links, 8 Sechser, 6 Achter, 17 Rechtsaußen? | 10 Zehner, 11 Halbraum | 9 Stürmer[/aufstellung]<!-- /wp:shortcode -->' . "\n"
	. '<!-- wp:shortcode -->[elfmeterschiessen titel="Alle Elfmeterschießen, Schuss für Schuss" unterzeile="Ein voller Ball war drin. Tippe auf ein Spiel, dann stehen die Schützen da." quelle="DFB-Datencenter"]<!-- /wp:shortcode -->' . "\n"
	. '<!-- wp:group {"className":"is-style-kasten"} --><div class="wp-block-group is-style-kasten"><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Was danach geschah</h3><!-- /wp:heading --><!-- wp:paragraph --><p>Ein kurzer Kasten mit Zahlen und Folgen.</p><!-- /wp:paragraph --></div><!-- /wp:group -->' . "\n";
$fazit   = '<!-- wp:dcw/kurzfazit --><!-- wp:list --><ul class="wp-block-list"><!-- wp:list-item --><li>Der erste Punkt ist ein ganzer Satz mit einer Erkenntnis.</li><!-- /wp:list-item --><!-- wp:list-item --><li>Der zweite Punkt sagt, was daraus folgt.</li><!-- /wp:list-item --></ul><!-- /wp:list --><!-- /wp:dcw/kurzfazit -->' . "\n";
$quellen = '<!-- wp:dcw/quellen {"stand":"1.1.2027"} --><!-- wp:paragraph --><p>Erfundene Quelle: <a href="https://example.org/">Beispiel</a></p><!-- /wp:paragraph --><!-- /wp:dcw/quellen -->' . "\n";

$kat = array();
foreach ( array( 'datencheck' => 'Datencheck', 'vorbericht' => 'Vorbericht', 'gegner' => 'Gegner-Analyse', 'kull' => 'Aus der Kull', 'fans' => 'Fans' ) as $slug => $name ) {
	$da           = get_category_by_slug( $slug );
	$kat[ $slug ] = $da ? $da->term_id : wp_insert_category( array( 'cat_name' => $name, 'category_nicename' => $slug ) );
}

$beitraege = array(
	array( 'datencheck', 'zweikaempfe', 'Wer gehört in die Abwehr? Die Innenverteidiger im großen Datencheck', array( 'fd_kurz' => 'Nach den Zahlen sind Muster und Beispiel gesetzt', 'fd_grafik' => 'namen Muster 59; Beispielmann 58; Leszczynski 48; Test 43', 'fd_grafik_text' => 'Gewonnene Zweikämpfe nach 14 Spieltagen' ), array( 'Muster gewinnt fast sechs von zehn Zweikämpfen', 'Der dritte Platz bleibt offen', 'Hinten links fehlt eine Alternative', 'Gegen schnelle Stürmer wird es eng' ), true, 0 ),
	array( 'vorbericht', 'vorbericht', 'Vorbericht: Gladbach gegen Nordstadt', array( 'fd_kurz' => 'Neun Gegentore nach Standards', 'fd_grafik' => 'punkte 9 Gladbach; 1 Nordstadt', 'fd_grafik_text' => 'Gegentore nach Standards' ), array( 'Die Lage', 'Der Gegner', 'So könnte Gladbach spielen' ), true, 0 ),
	array( 'gegner', 'gegner', 'Wo Nordstadt verwundbar ist', array( 'fd_kurz' => 'Nordstadt hat 43 Großchancen vergeben', 'fd_grafik' => 'punkte 43 vergeben; 22 genutzt', 'fd_grafik_text' => 'Großchancen nach 14 Spieltagen' ), array( 'Vorn', 'Hinten' ), true, 0 ),
	array( 'datencheck', 'chancen', 'Ist Gladbach wirklich so schlecht, wie die Tabelle sagt?', array( 'fd_kurz' => 'Nach den Chancen hätte Gladbach fast 16 Punkte', 'fd_treppe' => '0 0 0 0 0 0 3 1 0 0 1 0 1 0', 'fd_treppe_2' => '0.2 1.5 0.1 1.4 1.2 0.4 2.1 1.6 1.4 0.8 1.8 0.1 1.0 2.2', 'fd_zahl' => '6', 'fd_zahl_text' => 'Punkte geholt', 'fd_zahl_2' => '15,8', 'fd_zahl_2_text' => 'Punkte nach den Chancen', 'fd_achse' => '1. Spieltag | 14. Spieltag', 'fd_quelle' => 'erfunden' ), array( 'Was die Werte messen', 'Die größte Lücke', 'Nach der 75. Minute', 'Was davon bleibt' ), true, 0 ),
	array( 'datencheck', 'ohne-bild', 'Beitrag ohne Foto und ohne Kurztitel, damit auch dieser Fall geprüft ist', array( 'fd_zahl' => '91.' ), array( 'Ein Kapitel' ), false, 0 ),
	array( 'fans', 'fans-trommel', 'Der Mann mit der Trommel', array( 'fd_jahr' => '1977', 'fd_tag' => '1977-05-21' ), array( 'Ein Platz auf dem Zaun', 'Der letzte Schlag' ), true, 1 ),
	array( 'fans', 'fans-freunde', 'Mit wem die Kurve befreundet ist', array(), array( 'Die älteste Freundschaft', 'Die jüngste' ), true, 0 ),
	array( 'fans', 'fans-lied', 'Das Lied kam aus der Dusche', array( 'fd_jahr' => '1995' ), array( 'Erst wollte es keiner' ), true, 2 ),
	array( 'fans', 'fans-reise', 'Eine Nacht im Bus nach Südheim, und am Ende regnet es ab', array( 'fd_jahr' => '2016' ), array( 'Abfahrt' ), false, 0 ),
	array( 'kull', 'kull-2004', '2004: Das letzte Tor im alten Stadion', array(), array( 'Der letzte Nachmittag', 'Abriss' ), true, 1 ),
	array( 'kull', 'kull-1978', '1978: Zwölf Tore, und es reicht nicht', array( 'fd_tag' => '1978-04-29', 'fd_treppe' => '1:1 12:1 13:1 22:1 32:1 38:1 59:1 61:1 66:1 77:1 87:1 90:1', 'fd_quelle' => 'erfunden' ), array( 'Sechs Tore bis zur Pause', 'Fünf im anderen Stadion' ), true, 1 ),
	array( 'kull', 'kull-1973', '1973: Einer wechselt sich selbst ein', array( 'fd_tag' => '1973-06-23', 'fd_grafik' => 'minuten 24 Muster; 94 Beispiel' ), array( 'Neunzig Minuten auf der Bank' ), true, 2 ),
	array( 'kull', 'kull-1971', '1971: Das gestrichene Ergebnis', array( 'fd_stand' => "Gladbach : Südheim | Altes Stadion, 1. Mai 1971\nNach der Pause => 2:1 | Kurz nach der Pause\nAlle Zahlen => 7:1 | Von niemandem gewertet | gestrichen", 'fd_zahl' => '7:1', 'fd_jahr_stil' => 'gestrichen' ), array( 'Vor dem Spiel', 'Nach dem Abpfiff' ), true, 1 ),
	array( 'kull', 'kull-1971-herbst', '1971: Noch eine Geschichte aus demselben Jahr', array( 'fd_tag' => '1971-10-20', 'fd_stand' => "Gladbach : Nordstadt | Altes Stadion, 20. Oktober 1971\nNach der Pause => 1:0 | Kurz nach der Pause" ), array( 'Nach der Pause' ), true, 1 ),
	array( 'kull', 'kull-1970', '1970: Mit 29 Gegentoren zum Titel', array( 'fd_tag' => '1970-04-30', 'fd_treppe' => '=68 49 45 46 29', 'fd_achse' => '1966 | 1970', 'fd_grafik_text' => 'Gegentore je Saison', 'fd_quelle' => 'erfunden' ), array( 'Zwei Neue für die Abwehr' ), true, 2 ),
	array( 'kull', 'kull-1919', '1919: Ein Stadion aus einer Kiesgrube', array(), array( 'Gebaut mit Anteilsscheinen' ), true, 1 ),
);
$ids = array();
foreach ( $beitraege as $i => $b ) {
	$inhalt = in_array( $b[0], array( 'kull', 'fans' ), true ) ? $text( $b[4] ) : $fazit . ( count( $b[4] ) > 3 ? "<!-- wp:dcw/inhalt /-->\n" : '' ) . $text( $b[4] ) . ( 0 === $i ? '<!-- wp:paragraph --><p>Der Testwert liegt bei 0,4, und das ist eine große Probe.</p><!-- /wp:paragraph -->' . "\n" . $tabelle . $bau : ( 'vorbericht' === $b[1] ? $p( 'Was glaubst du, reicht es für einen Punkt?' ) : '' ) );
	$ids[]  = $id = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_name' => $b[1], 'post_title' => $b[2], 'post_excerpt' => 'Ein erfundener Vorspann, der in zwei Sätzen sagt, worum es geht. Er ist so lang wie die echten.', 'post_content' => wp_slash( $inhalt . $quellen ), 'post_category' => array( $kat[ $b[0] ] ), 'post_date' => gmdate( 'Y-m-d H:i:s', strtotime( '2026-12-28 18:00' ) - $i * 86400 ) ) );
	if ( $b[5] ) {
		$b[3]['fd_foto'] = test_bild( $i, 2 === $b[6] ? 1200 : 1920, 2 === $b[6] ? 1600 : 1280, $b[6] > 0 ) . ' | 50% 40%';
	}
	if ( in_array( $i, array( 0, 8 ), true ) ) {
		$b[3]['fd_foto_2'] = (string) test_bild( 20 + $i, 1920, 1280, $i > 5 );
	}
	foreach ( $b[3] as $k => $v ) {
		update_post_meta( $id, $k, wp_slash( $v ) );
	}
}
foreach ( array( 'ueber' => 'Über den Blog', 'saison' => 'Saison', 'rettungsrechner' => 'Reicht das noch?', 'impressum' => 'Impressum', 'datenschutz' => 'Datenschutz', 'bildnachweise' => 'Bildnachweise' ) as $slug => $titel ) {
	wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $titel, 'post_content' => in_array( $slug, array( 'saison', 'rettungsrechner' ), true ) ? '' : wp_slash( $text( array( 'Ein Abschnitt', 'Noch ein Abschnitt' ) ) ) ) );
}
// Das Anmeldeformular des Newsletters steht auf der Startseite und unter langen Beiträgen. Es erscheint nur, wenn alles eingerichtet ist.
// Der Zugang ist erfunden, und die Testwebsite kommt ohnehin nicht ins Netz (WP_HTTP_BLOCK_EXTERNAL).
update_option( 'wp_page_for_privacy_policy', wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'datenschutz-probe', 'post_title' => 'Datenschutz zur Probe', 'post_content' => 'Der Newsletter kommt zur Probe über Brevo.' ) ) );
update_option( 'dcw_newsletter', array( 'weg' => 'brevo', 'an' => '1', 'api_key' => 'probe', 'liste' => '1', 'vorlage' => '1', 'pixel' => '1' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'spielarchiv', 'post_title' => 'Das Spielarchiv' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'jedes-spiel', 'post_title' => 'Jedes Spiel seit 1965' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'auswaerts', 'post_title' => 'Auswärts seit 1965' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'minute-fuer-minute', 'post_title' => 'Minute für Minute' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'torjaeger', 'post_title' => 'Gladbachs Torjäger' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'juengste-torschuetzen', 'post_title' => 'So jung waren die Fohlen' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'kamen-und-gingen', 'post_title' => 'Kamen und gingen' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'wm-und-em', 'post_title' => 'Gladbacher bei WM und EM' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'rekorde', 'post_title' => 'Gladbachs Rekorde' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'tore-des-monats', 'post_title' => 'Tore des Monats' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'elfmeter', 'post_title' => 'Vom Punkt' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'geburtsorte', 'post_title' => 'Geburtsorte' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'nationalspieler', 'post_title' => 'Nationalspieler' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'ausgerechnet', 'post_title' => 'Ausgerechnet' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'ueber-ecken', 'post_title' => 'Über wie viele Ecken?' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'titelrennen', 'post_title' => 'Titelrennen' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'ewige-tabelle', 'post_title' => 'Ewige Tabelle' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'wie-ging-das-aus', 'post_title' => 'Wie ging das aus?' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'zuschauer', 'post_title' => 'Volle Hütte' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'wo-stand-gladbach', 'post_title' => 'Wo stand Gladbach?' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'vornamen', 'post_title' => 'Heißt einer wie du?' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'anstosszeiten', 'post_title' => 'Samstag, halb vier' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'orte', 'post_title' => 'Gladbachs Orte' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'die-ersten-50-jahre', 'post_title' => 'Die ersten 50 Jahre' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'daten', 'post_title' => 'Daten zum Mitnehmen' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'andere-regeln', 'post_title' => 'Wäre, wäre, Fahrradkette' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'saisonvergleich', 'post_title' => 'Das hatten wir schon mal' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'ihr-schon-wieder', 'post_title' => 'Ihr schon wieder' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'wetter', 'post_title' => 'Am Wetter lag es nicht' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'auf-dem-papier', 'post_title' => 'Auf dem Papier' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'rueckennummern', 'post_title' => 'Wer trug die 10?' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'kalender', 'post_title' => 'Kalender' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'sammelalbum', 'post_title' => 'Das Sammelalbum' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'frauen', 'post_title' => 'Die Frauen' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'die-u23', 'post_title' => 'Die U23' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'jugend', 'post_title' => 'Die Jugend' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'jahrhundertelf', 'post_title' => 'Die Jahrhundertelf' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'praesidenten-und-manager', 'post_title' => 'Präsidenten und Manager' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'schiedsrichter', 'post_title' => 'Die Schiedsrichter' ) );
$seite = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'gladbacher', 'post_title' => 'Alle Gladbacher' ) );
update_post_meta( $seite, 'fd_gladbacher', wp_slash( wp_json_encode( array( 'jupp-heynckes' => array( 'satz' => 'Ein erfundener Satz über einen Stürmer, der hier nur die Zeilen füllt.', 'text' => array( $absatz[0], $absatz[1], $absatz[2] ), 'quellen' => array( array( 'Eine erfundene Quelle', 'https://example.org/' ), array( 'Noch eine Quelle mit etwas längerem Namen', 'https://example.org/zwei/' ) ) ), 'uwe-kamps' => array( 'satz' => 'Noch ein erfundener Satz.', 'text' => array( $absatz[3] ), 'quellen' => array( array( 'Eine erfundene Quelle', 'https://example.org/' ) ) ) ), JSON_UNESCAPED_UNICODE ) ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'zu-hause', 'post_title' => 'Zu Hause' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'saisonschal', 'post_title' => 'Der Saisonschal' ) );
$seite = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'ueberraschungen', 'post_title' => 'Gladbachs größte Überraschungen' ) );
update_post_meta( $seite, 'fd_foto', test_bild( 47, 1920, 1280, false ) . ' | 50% 40%' );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'deine-spiele', 'post_title' => 'Deine Spiele' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'tippspiel', 'post_title' => 'Tippspiel' ) );
// Geschichte: Kapitel mit Foto, mit großer Zahl und ohne beides, dazu ein Absatz nur aus Links
$jahre = '';
foreach ( array( 1900 => 'Ein erfundener Anfang', 1919 => 'Ein Platz in der Grube', 1965 => 'Aufstieg mit elf Leuten', 1970 => 'Mit 29 Gegentoren zum Titel', 1978 => 'Zwölf Tore reichen nicht', 1985 => 'Ein Kapitel mit zehn Spielzeiten', 1995 => 'Ein Pokal', 1999 => 'Eine Etage tiefer', 2004 => 'Umzug in ein neues Haus', 2011 => 'Gerettet in der Nachspielzeit', 2026 => 'Ganz unten' ) as $j => $t ) {
	$jahre .= $h2( "$j: $t" ) . $p( $absatz[ $j % 4 ] ) . ( 1970 === $j ? $p( '<a href="/kull-1970/">Mit 29 Gegentoren</a> und <a href="/kull-1971/">das gestrichene Ergebnis</a>' ) : ( 1978 === $j ? $p( '<a href="/kull-1978/">Zwölf Tore, und es reicht nicht</a>' ) : '' ) );
}
$seite = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'geschichte', 'post_title' => 'Rauf und runter', 'post_content' => wp_slash( $jahre . $quellen ) ) );
update_post_meta( $seite, 'fd_kapitel', '1919 | ' . test_bild( 40, 1920, 1280, true ) . " | 50% 40%\n1970 | " . test_bild( 41, 1200, 1600, true ) . " | 50% 40%\n1978 | 12:0 | gegen Nordstadt, erfunden\n2004 | " . test_bild( 42, 1920, 940, false ) . "\n2011 | " . test_bild( 43, 1920, 1280, false ) . ' | 50% 50%' );
// Transfers: erfundene Namen auf allen Stufen. Der Eintrag ohne Quelle und der ohne Stufe dürfen nicht erscheinen.
$transfers = "stand: 2027-01-02 17:30\nfazit: Ein erfundener Verteidiger ist fast da, ein Sechser fehlt.\nsatz: Alle Namen auf dieser Testseite sind ausgedacht.\nlagetitel: Was gesucht wird\nlage: Ein Absatz, der erklärt, welche Position besetzt werden soll und wie viel Geld dafür da ist.\nlage: Und noch einer.\nquelle: 2026-12-27 | Testblatt | https://example.org/lage | nennt den Rahmen\n";
foreach ( array(
	array( 'Bodo van der Buchenholz-Eichenau', 'gerücht', 'kommt', 5, "kurz: Buchenholz-E.\nverlauf: 2026-12-30 | 3 | ein erster Bericht\nverlauf: 2027-01-01 | 5 | die Vereine sind sich im Grundsatz einig\ndafür: Zwei Redaktionen berichten unabhängig voneinander.\ndafür: Er spielt auf der Position, die gesucht wird.\ndagegen: Unterschrieben ist noch nichts." ),
	array( 'Ivo Immergrün', 'gerücht', 'kommt', 3, 'dafür: Er sucht mehr Spielzeit.' ),
	array( 'Karl Klee', 'gerücht', 'kommt', 1, 'dagegen: Es gibt nur ein einzelnes Konto als Quelle.' ),
	array( 'Lutz Linde', 'gerücht', 'kommt', 1, 'dagegen: Sein Verein widerspricht.' ),
	array( 'Max Moos', 'gerücht', 'geht', 4, "verlauf: 2026-12-30 | 5 | alles sah klar aus\nverlauf: 2027-01-02 | 4 | der Preis ist wieder offen\ndafür: Er hat den Wunsch hinterlegt.\ndagegen: Ein Preis steht nicht fest." ),
	array( 'Nils Nelke', 'gerücht', 'geht', 3, 'dafür: Er spielt kaum.' ),
	array( 'Otto Olive', 'gerücht', 'geht', 3, 'dafür: Er spielt kaum.' ),
	array( 'Paul Pappel', 'bestätigt', 'geht', 0, '' ),
	array( 'Quirin Quitte', 'erledigt', 'kommt', 0, '' ),
	array( 'Rolf Ohnestufe', 'gerücht', 'kommt', 0, '' ),
) as list( $wer, $art, $richtung, $stufe, $mehr ) ) {
	$transfers .= "\n== $wer\nart: $art\nrichtung: $richtung\nstufe: $stufe\ngeboren: 2000-02-29\nwer: Innenverteidiger, {alter}, FC Nordstadt\nworum: Ein erfundener Bericht mit ein paar Worten dazu, was genau gemeldet wurde und wann.\n$mehr\nquelle: 2026-12-30 | Testblatt | https://example.org/m%C3%BCnchen?a=1&b=2 | meldet es als Erstes\nquelle: 2027-01-01 | Rundfunk Nordstadt | https://example.org/zwei | bestätigt die Gespräche aus eigener Recherche\n";
}
$transfers .= "\n== Sven Ohnequelle\nart: gerücht\nrichtung: kommt\nstufe: 5\nworum: Darf nicht erscheinen.\nquelle: gestern | Hörensagen | keine Adresse | nichts\n";
$seite = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'transfers', 'post_title' => 'Transfers und Gerüchte', 'post_content' => wp_slash( $h2( 'Die Neuen vom Sommer' ) . $p( $absatz[0] ) ) ) );
update_post_meta( $seite, 'fd_transfers', wp_slash( $transfers ) );
// Große Abende: Titel, Niederlage, drei Spiele in zwei Teilen, zwei Abende in einem Jahr, ein Foto und ein Jahr ohne Spielstand
$jahre = $p( 'Ein erfundener Vorspann, der die Kurven erklärt.' );
foreach ( array( '1960: Der erste Pokal', '1960: Eine hohe Niederlage', '1971: Drei Spiele', '1973: Regen am Abend', '1973: Einer wechselt sich selbst ein', '1975: Fünf Tore auswärts', '1999: Ein Abend ohne Kurve', '2017: Drei Tore hinten und trotzdem weiter' ) as $j => $t ) {
	$jahre .= $h2( $t ) . $p( $absatz[ $j % 4 ] ) . ( 2 === $j ? $p( '<a href="/kull-1971/">Das gestrichene Ergebnis</a>' ) : '' );
}
$seite = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'grosse-abende', 'post_title' => 'Große Abende', 'post_content' => wp_slash( $jahre . $quellen ) ) );
update_post_meta( $seite, 'fd_kapitel', '1973 | ' . test_bild( 44, 1920, 1280, true ) . " | 50% 40%\n1975 | " . test_bild( 45, 1200, 1600, true ) . ' | 50% 40%' );
// Gladbach in Bildern: Tag und Jahr stehen in der Beschreibung, eins ganz ohne Jahr darf nicht erscheinen, ein doppeltes nur einmal
foreach ( array( 40 => 'Der erfundene Platz im Jahr 1919, von oben gezeichnet.', 41 => 'Einlaufen zum Testspiel gegen Nordstadt am 12. Mai 1970. Alles daran ist ausgedacht, auch der Regen und die vielen Leute hinter dem Tor.', 42 => 'Der leere Platz im September 2004.', 43 => 'Die Mannschaft 2010/11 am 14. Oktober 2010, alle Namen erfunden.', 44 => 'Feld im Regen, 23. Juni 1973.', 45 => 'Ein Hochformat vom 21. Mai 1975, damit auch das einmal vorkommt.' ) as $nr => $titel ) {
	wp_update_post( array( 'ID' => get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'title' => "Platzhalter $nr: gezeichnetes Spielfeld", 'numberposts' => 1 ) )[0]->ID, 'post_title' => $titel ) );
}
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'fotos', 'post_title' => 'Gladbach in Bildern' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'stadionheft', 'post_title' => 'Das Stadionheft' ) );
// Spieler: alle Namen und Zahlen nach fester Regel erfunden. Viel, wenig und gar nicht gespielt, ein langer Name, einer ohne Text, einer nur im Pokal dabei, einer im November gegangen
// Wie auf der echten Seite ohne Noten und Werte aus Spieldaten. Mit NOTEN=1 davor sind beide dabei
$mit    = (bool) getenv( 'NOTEN' );
$orte   = array( 'Nordstadt', 'Südheim', 'Ostberg', 'Westfeld', 'Hafenstadt', 'Seedorf', 'Waldhausen', 'Neukirchen', 'Altendorf', 'Bergheim', 'Talstadt', 'Flusshausen', 'Brückenau', 'Steinfeld', 'Heidenau', 'Langenhorst', 'Kleinau' );
$partie = array();
foreach ( $orte as $i => $o ) {
	$partie[] = array( gmdate( 'Y-m-d', strtotime( '2026-08-22' ) + $i * 7 * 86400 ), $o, $i % 2, $i % 4, ( $i * 3 ) % 5, in_array( $i, array( 0, 8, 13 ), true ) ? 1 : 0 );
}
$werte  = array(
	'tw'   => array( 'parade' => 3.2, 'paradenquote' => null, 'verhindert' => -0.2, 'gegentor' => 1.4, 'zunull' => 0.2, 'hoch' => 0.9, 'raus' => 0.4, 'passquote' => null, 'lang' => 6.1, 'langquote' => null ),
	'feld' => array( 'tor' => 0.2, 'xg' => 0.24, 'schuss' => 1.6, 'strafraum' => 2.4, 'vorlage' => 0.1, 'xa' => 0.14, 'chance' => 1.1, 'dribbling' => 0.8, 'passquote' => null, 'linie' => 4.2, 'lang' => 1.9, 'verlust' => 0.7, 'zweikampf' => null, 'kopfball' => null, 'tackling' => 1.6, 'abgefangen' => 0.9, 'erobert' => 3.4, 'geklaert' => 2.8, 'ausgespielt' => 0.6, 'foul' => 1.2 ),
);
$kader = array();
$ueber = $p( 'Ein erfundener Vorspann in einem Satz.' );
foreach ( array(
	array( 1, 'Anton Ast', 'Torwart', 'Torwart', 'tw', 90, 14 ),
	array( 21, 'Bernd Buche', 'Torwart', 'Torwart', 'tw', 45, 9 ),
	array( 31, 'Carl Czerniawski', 'Torwart', 'Torwart', 'tw', 0, 0 ),
	array( 2, 'Dirk Dorn', 'Abwehr', 'Innenverteidiger', 'iv', 90, 13 ),
	array( 3, 'Emil Eiche', 'Abwehr', 'Linksverteidiger', 'av', 81, 12 ),
	array( 4, 'Finn Farn', 'Abwehr', 'Innen- und Rechtsverteidiger', 'iv', 68, 10 ),
	array( 13, 'Hans Halm', 'Abwehr', 'Rechtsverteidiger', 'av', 9, 5 ),
	array( 6, 'Karl Klee', 'Mittelfeld', 'Defensives Mittelfeld', 'mf', 77, 14 ),
	array( 10, 'Nils Nelke', 'Mittelfeld', 'Offensives Mittelfeld', 'om', 63, 11 ),
	array( 14, 'Otto Olive', 'Mittelfeld', 'Zentrales Mittelfeld', 'mf', 0, 0 ),
	array( 17, 'Udo Ulme', 'Mittelfeld', 'Offensive Außenbahn', 'om', 71, 9 ),
	array( 9, 'Sven Schwarzerle', 'Sturm', 'Mittelstürmer', 'st', 84, 12 ),
	array( 18, 'Veit Veilchen', 'Sturm', 'Stürmer', 'st', 33, 10 ),
	array( 99, 'Maximilian Langenhorst-Beispielmann', 'Sturm', 'Mittelstürmer', 'st', 1, 1 ),
	array( 8, 'Gerd Ginster', 'Mittelfeld', 'Zentrales Mittelfeld', 'mf', 90, 14 ),
) as $n => list( $nr, $name, $teil, $pos, $gruppe, $je, $oft ) ) {
	$s     = array( 'id' => sanitize_title( $name ), 'name' => $name, 'nr' => $nr, 'teil' => $teil, 'pos' => $pos, 'gruppe' => $gruppe, 'geboren' => 2 === $n ? '1992-02-29' : ( 1990 + $n ) . '-0' . ( $n % 9 + 1 ) . '-14', 'groesse' => 175 + $n, 'fuss' => $n % 3 ? 'rechts' : 'links', 'land' => $n % 4 ? 'Deutschland' : 'Vereinigtes Beispielland', 'seit' => (string) ( 2015 + $n % 11 ), 'vertrag' => 7 === $n ? '' : ( 2027 + $n % 4 ) . '-06-30', 'leihe' => 5 === $n ? 'FC Nordstadt' : '', 'vereine' => array( 'FC Nordstadt', 'SV Südheim 1908' ), 'quelle' => 'https://example.org/vertrag', 'sp' => 0, 'st' => 0, 'min' => 0, 't' => 0, 'v' => 0, 'gelb' => $n % 5, 'rot' => 2 === $n % 7 ? 1 : 0, 'note' => null, 'km' => 0, 'tempo' => 30 + $n / 4, 'hinweis' => 3 === $n ? 'Ein erfundener Hinweis zu einem Tor, das zwei Quellen verschieden zählen.' : '', 'andere' => 60, 'werte' => array(), 'spiele' => array(), 'jahre' => array(), 'buli' => array( 9 * $n, $n ), 'wiki' => $n % 3 ? $name . ' (footballer)' : '' );
	if ( 14 === $n ) {
		$s = array( 'seit' => '2023', 'vertrag' => '2028-06-30', 'bis' => '2026-11-20', 'danach' => 'Neuer Verein: Beispielverein Langenhorst.', 'stand' => '2026-11-14', 'spieltag' => 11, 'meldung' => 'https://example.org/' ) + $s;
	}
	$noten = array();
	$dran  = 0;
	foreach ( $partie as $i => $g ) {
		$da = $g[5] ? 9 === $n || $n < 5 : ( $i * 7 + $n * 3 ) % 17 < $oft * 17 / 14 && $dran < $oft;
		if ( isset( $s['bis'] ) && $g[0] > $s['bis'] ) {
			$s['spiele'][] = null;
			continue;
		}
		if ( ! $da ) {
			$s['spiele'][] = $i % 3 ? array( 0 ) : null;
			continue;
		}
		$m             = $je ? max( 1, min( 90, $je + ( $i % 3 - 1 ) * 6 ) ) : 20;
		$tor           = 'tw' !== $gruppe && 0 === ( $i + $n * 2 ) % 5 ? 1 : 0;
		$note          = 5.5 + ( $i * 5 + $n * 7 ) % 31 / 10;
		$ab            = $m > 45 ? 0 : 90 - $m;
		$rot           = $s['rot'] && 12 === $i ? 1 : 0;
		$s['spiele'][] = array( $m, $mit ? $note : null, $tor, 0, $rot, $ab, $m > 45 && ( $m < 90 || $rot ) ? $m : 0 );
		if ( $tor ) {
			$partie[ $i ][6][] = array( $ab + max( 1, $m - 2 * $n ), 1, 0, $s['id'], '', 3 === $n ? 'Elfmeter' : '' );
		}
		if ( ! $g[5] ) {
			++$dran;
			++$s['sp'];
			$s['st']  += $m > 45 ? 1 : 0;
			$s['min'] += $m;
			$s['t']   += $tor;
			$noten[]   = $note;
		}
	}
	$s['note'] = $mit && $noten ? round( array_sum( $noten ) / count( $noten ), 2 ) : null;
	$s['km']   = round( $s['min'] * .121, 1 );
	foreach ( $s['min'] && $mit ? $werte[ 'tw' === $gruppe ? 'tw' : 'feld' ] : array() as $k => $w ) {
		$rang             = ( crc32( $k . $name ) >> 3 ) % 101;
		$zahl             = null === $w ? 30 + $rang / 2 : round( $w * ( .3 + $rang / 70 ), 2 );
		$s['werte'][ $k ] = null === $w ? array( $zahl, null, $rang ) : array( round( $zahl * $s['min'] / 90, 'xg' === $k || 'xa' === $k ? 2 : 0 ), $zahl, 3 === $n && 'tor' === $k ? null : $rang );
	}
	for ( $j = 0; $j < $n % 9; $j++ ) {
		$s['jahre'][] = array_slice( array( ( 2025 - $j ) . '/' . ( 26 - $j ), $j < 3 ? 'Gladbach' : 'Beispielverein Langenhorst', $j < 3 ? 'Bundesliga' : 'Regionalliga', 30 - $j, $j, 2 * $j ), 0, $mit ? 6 : 5 );
	}
	$kader[] = $s;
	$ueber  .= 10 === $n ? '' : $h2( $name ) . $p( $absatz[ $n % 4 ] . ' <a href="https://example.org/">Eine erfundene Meldung</a> gab es dazu auch.' );
}
// Die Tore der Reihe nach, mit Vorlagen von anderen auf dem Platz. Daraus folgt, was mit und ohne jemanden fiel
$dabei = fn( $e, $m ) => ! empty( $e[0] ) && $m > $e[5] && ( ! $e[6] || $m <= $e[6] );
foreach ( $partie as $i => &$g ) {
	$tore = $g[6] ?? array();
	for ( $j = 0; $j < $g[4]; $j++ ) {
		$tore[] = array( 3 === $j ? 92 : 11 + 23 * $j, 0, 1, '', '', '' );
	}
	if ( 6 === $i ) {
		$tore[] = array( 40, 1, 0, '', '', 'Eigentor' );
	}
	usort( $tore, fn( $a, $b ) => array( $a[0], $a[1] ) <=> array( $b[0], $b[1] ) );
	$g[3] = 0;
	$g[4] = 0;
	$g[6] = array();
	foreach ( $tore as $j => $z ) {
		$g[3] += $z[1];
		$g[4] += $z[2];
		foreach ( $z[3] && $j % 3 ? array_keys( $kader ) : array() as $k ) {
			if ( ! $z[4] && $k > 2 + ( $i + $j ) % 8 && $kader[ $k ]['id'] !== $z[3] && $dabei( $kader[ $k ]['spiele'][ $i ], $z[0] ) ) {
				$z[4] = $kader[ $k ]['id'];
				++$kader[ $k ]['spiele'][ $i ][3];
				$kader[ $k ]['v'] += $g[5] ? 0 : 1;
			}
		}
		$g[6][] = array( $z[0], $g[3], $g[4], $z[3], $z[4], $z[5] );
	}
	$g[7] = $i % 5 ? 'https://example.org/bericht' : '';
	foreach ( $kader as &$s ) {
		$s   += array( 'auf' => array( 0, 0 ), 'zunull' => 0 );
		$e    = $s['spiele'][ $i ];
		$hier = $g[5] || empty( $e[0] ) ? array() : array_filter( $tore, fn( $z ) => $dabei( $e, $z[0] ) );

		$s['auf'][0] += array_sum( array_column( $hier, 1 ) );
		$s['auf'][1] += array_sum( array_column( $hier, 2 ) );
		$s['zunull'] += ! $g[5] && 'tw' === $s['gruppe'] && ! empty( $e[0] ) && ! array_sum( array_column( $hier, 2 ) ) ? 1 : 0;
		$s['neben']   = $s['min'] ? array_values( array_filter( array( array( 'dirk-dorn', 700 ), array( 'karl-klee', 650 ), array( 'gerd-ginster', 1 ) ), fn( $x ) => $x[0] !== $s['id'] ) ) : array();
	}
	unset( $s );
}
unset( $g );
$seite = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'spieler', 'post_title' => 'Gladbachs Kader', 'post_content' => wp_slash( $ueber ) ) );
update_post_meta( $seite, 'fd_spieler', wp_slash( "Erfundene Zahlen\n" . wp_json_encode( array( 'saison' => '2026/27', 'stand' => end( $partie )[0], 'spieltag' => 14, 'quellen' => array( 'berichte', 'openligadb', 'wikipedia' ), 'dazu' => 'Veit Vogelbeere aus der U23 steht nicht in der Liste.', 'spiele' => $partie, 'spieler' => $kader ) ) ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'vergleich', 'post_title' => 'Spielervergleich' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'raetsel', 'post_title' => 'Welche Saison war das?' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'archiv', 'post_title' => 'Das Gladbach-Archiv' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'pokal', 'post_title' => 'Pokal und Europa', 'post_content' => '<p>Hier steht ein kurzer Text zur Seite.</p>' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'abpfiff', 'post_title' => 'Wann müsste Schluss sein?', 'post_content' => '<p>Hier steht ein kurzer Text zur Seite.</p>' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'prognose', 'post_title' => 'Steigt Gladbach ab?' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'spieltag', 'post_title' => 'Spieltag live' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'deine-elf', 'post_title' => 'Deine Elf', 'post_content' => '<p>Tor: 1 Anton Ast, 21 Bernd Buche, 31 Carl Czerniawski</p>
<p>Abwehr: 2 Dirk Dorn (CB), 3 Emil Eiche (LB, LWB), 4 Finn Farn (CB, RB), 5 Gerd Grasberger (CB), 13 Hans Halm (RB, RWB), 15 Ivo Immergrün (CB, CDM), 19 Jan Jasmin (LWB, LM)</p>
<p>Mittelfeld: 6 Karl Klee (CDM, CM), 7 Lutz Linde (RM, RW), 8 Max Moos (CM), 10 Nils Nelke (CAM, CM), 14 Otto Olive (CDM), 16 Paul Pappel (LW, LM), 20 Quirin Quitte (CM, CAM), 22 Rolf Rose (RWB, RM)</p>
<p>Sturm: 9 Sven Schwarzerle (ST), 11 Timo Tanne (LW, ST), 17 Udo Ulme (RW), 18 Veit Veilchen (ST), 24 Willi Weide (ST)</p>
<p>Stand: 1. Januar 2027</p>
<p>Quelle: Erfunden</p>' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'duelle', 'post_title' => 'Gladbach gegen alle' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'trainer', 'post_title' => 'Alle Trainer seit 1946' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'spielzeiten', 'post_title' => 'Alle Spielzeiten seit 1904' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'geburtstag', 'post_title' => 'Wo stand Gladbach, als du geboren wurdest?' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'begriffe', 'post_title' => 'Begriffe', 'post_content' => '<!-- wp:paragraph --><p>Erfundene Erklärungen.</p><!-- /wp:paragraph --><!-- wp:heading --><h2 class="wp-block-heading">Ein Abschnitt</h2><!-- /wp:heading --><!-- wp:paragraph --><p><strong>Testwert (xT)</strong> ist ein erfundener Wert zwischen 0 und 1, der in den Beiträgen einmal vorkommt.</p><!-- /wp:paragraph --><!-- wp:paragraph --><p><strong>Große Probe</strong> sagt man, wenn viele Spiele hinter einer Zahl stehen.</p><!-- /wp:paragraph -->' ) );
// Quiz: Die letzte Frage gehört zu einem Entwurf und darf nicht erscheinen.
$entwurf = wp_insert_post( array( 'post_status' => 'draft', 'post_title' => 'Entwurf' ) );
wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'quiz', 'post_title' => 'Ein Quiz', 'post_content' => "<!-- wp:shortcode -->[quiz]\nWie viele Tore zählt ein Tor? | *Eins | Zwei | Drei | Eins, auch im Test. | {$ids[0]}\nWelche Farbe hat der Rasen in dieser etwas längeren Frage? | Blau | *Grün, und zwar überall | Rot | Grün ist er. | {$ids[0]}\nUnd noch eine? | Nein | Vielleicht | *Ja | Das war die letzte. | {$ids[0]}\nNicht zu sehen? | *A | B | C. | $entwurf\n[/quiz]<!-- /wp:shortcode -->" ) );
wp_insert_comment( array( 'comment_post_ID' => $ids[0], 'comment_author' => 'Testleser', 'comment_content' => 'Ein erfundener Kommentar.', 'comment_approved' => 1 ) );

// Erfundene Liga: Nur die Nummer von Gladbach ist echt, weil das Theme danach sucht.
$orte[] = 'Gladbach';
$tabell = array();
foreach ( $orte as $i => $o ) {
	$tabell[] = array( 'id' => 'Gladbach' === $o ? 87 : 1000 + $i, 'name' => $o, 'spiele' => 14, 'tore' => 36 - $i, 'gegen' => 14 + $i, 'punkte' => max( 6, 36 - 2 * $i ) );
}
$spiele = array();
for ( $i = 0; $i < 34; $i++ ) {
	$spiele[] = array( 'id' => 5000 + $i, 'zeit' => time() + ( $i - 14 ) * 7 * 86400 + 7200, 'heim' => 0 === $i % 2, 'gegner' => $orte[ $i % 17 ], 'gegner_id' => 14 === $i ? 40 : 1000 + $i % 17, 'runde' => ( $i + 1 ) . '. Spieltag', 'pokal' => false, 'fest' => $i < 18, 'nummer' => $i + 1, 'tore' => $i < 14 ? array( $i % 4, ( $i * 3 ) % 5 ) : null );
}
update_option( 'dct_saison', array( 'jahr' => function_exists( 'dct_saison_beginn' ) ? dct_saison_beginn() : 2026, 'tabelle' => $tabell, 'spiele' => $spiele, 'stand' => time(), 'liga' => 'bl1' ), false );
// Alle Ligaspiele mit Torminuten, so wie OpenLigaDB sie liefert: jeder gegen jeden, Tore nach fester Regel. Diese Saison 14 Runden, die vorige alle 34.
$roh   = array( array(), array() );
$ids87 = array_column( $tabell, 'id' );
for ( $r = 0; $r < 34; $r++ ) {
	for ( $i = 0; $i < 9; $i++ ) {
		$a    = 8 === $i ? 17 : ( $r + $i ) % 17;
		$b    = ( $r + 16 - $i ) % 17;
		$heim = $r % 2 xor $r > 16;
		$k    = $r * 9 + $i;
		$min  = array();
		for ( $j = 0; $j < $k % 5; $j++ ) {
			$min[] = ( $k * 37 + $j * 29 ) % 95 + 1;
		}
		sort( $min );
		$tore = array();
		$st   = array( 0, 0 );
		$hz   = array( 0, 0 );
		foreach ( $min as $j => $m ) {
			++$st[ ( $k + $j ) % 2 ];
			$hz     = $m < 46 ? $st : $hz;
			$tore[] = array( 'scoreTeam1' => $st[0], 'scoreTeam2' => $st[1], 'matchMinute' => $m );
		}
		$spiel = array( 'matchDateTimeUTC' => gmdate( 'Y-m-d\TH:i:s\Z', time() + ( $r - 14 ) * 7 * 86400 + $i * 60 ), 'matchIsFinished' => true, 'group' => array( 'groupOrderID' => $r + 1 ), 'team1' => array( 'teamId' => $ids87[ $heim ? $a : $b ] ), 'team2' => array( 'teamId' => $ids87[ $heim ? $b : $a ] ), 'matchResults' => array( array( 'resultTypeID' => 1, 'pointsTeam1' => $hz[0], 'pointsTeam2' => $hz[1] ), array( 'resultTypeID' => 2, 'pointsTeam1' => $st[0], 'pointsTeam2' => $st[1] ) ), 'goals' => $tore );

		$roh[1][] = $spiel;
		$roh[0][] = $r < 14 ? $spiel : array( 'matchIsFinished' => false, 'matchResults' => array(), 'goals' => array() ) + $spiel;
	}
}
// Während der Installation lädt WordPress das Theme nicht von selbst.
if ( ! function_exists( 'dct_liga_holen' ) ) {
	require_once get_template_directory() . '/functions.php';
}
if ( function_exists( 'dct_liga_holen' ) ) {
	add_filter( 'pre_http_request', fn( $x, $y, $url ) => array( 'response' => array( 'code' => 200 ), 'body' => wp_json_encode( $roh[ str_ends_with( $url, '/' . ( dct_saison_beginn() - 1 ) ) ? 1 : 0 ] ), 'headers' => array(), 'cookies' => array() ), 10, 3 );
	echo count( dct_liga_holen()['spiele'] ?? array() ), " Ligaspiele angelegt\n";
	do {
		$vorher = count( get_option( 'dct_prognose' )['verlauf'] ?? array() );
		$weg    = count( dct_prognose_holen()['verlauf'] ?? array() );
	} while ( $weg > $vorher );
	echo "Prognose nach $weg Ständen\n";
}
flush_rewrite_rules();
echo count( $ids ), " Beiträge angelegt\n";
