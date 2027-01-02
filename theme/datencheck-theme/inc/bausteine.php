<?php
/**
 * Bausteine, die mehrere Vorlagen brauchen.
 */
defined( 'ABSPATH' ) || exit;

/* ---------- Was in einer Zeile zusammenbleibt ---------- */

// „9. Januar“, „14. Spieltag“, „43 Großchancen“, „zu Hause“ und „Borussia-Park“ brechen nicht mehr mitten durch.
function dct_zusammen( $text ) {
	static $fertig = null;
	static $muster = array(
		'/(?<=\d\.) (?=(?:Januar|Februar|März|April|Mai|Juni|Juli|August|September|Oktober|November|Dezember|Spieltag|Spiel|Minute|Liga|Runde|Bundesliga|FC|FSV)\b)|(?<=\d) (?=(?:Uhr|Prozent|Minuten?|Punkte?n?|Tore|Siege?|Spiele?n?|Unentschieden|Niederlagen?|Fällen|xG)\b)|(?<=\b[eniz]\.) (?=[VEB]\.)|(?<=\bDe) (?=Kull\b)|(?<=\bODbL) (?=\d)|(?<=\bPlatz) (?=\d{1,2}\b)/u',
		'/(?<=\d-)(?=mal\b)/u',
		'/(?<=\d) (?=Mio\.|Mrd\.|€)|(?<=\bCC) (?=BY\b|0\b)|(?<=\bBY|\bSA) (?=\d\.\d)|(?<=\d\.\d) (?=DE\b)|(?<=\p{L}|\d) (?=\([HA]\))|(?<=Mio\.|Mrd\.) (?=€|Euro\b)|(?<=\b[Ss]eit) (?=(?:19|20)\d\d\b)|(?<!\d\.[ \x{a0}])\b(?:Januar|Februar|März|April|Mai|Juni|Juli|August|September|Oktober|November|Dezember)\K (?=(?:19|20)\d\d\b)/u',
		'/\b(BY|dl)-(?=SA\b|de\b)/',
		// „DFB-Datencenter“, „VW-Bus“, „3:1-Endstand“ und „Rot-Weiss“: Kurzes bleibt nicht allein am Zeilenende. In Adressen darf der Bindestrich umbrechen, sonst zerbrechen sie bei großer Schrift.
		'/(?<![\p{L}\p{N}-])(\p{Lu}{2,4}|Rot|Pay|\d{1,2}:\d{1,2})-(?=\p{L})/u',
		// Zahl und Hauptwort, aber keine Jahreszahl.
		'/(?<![\d:.,\/-])(\d{1,3}(?:\.\d{3}|,\d+)?) (?=[A-ZÄÖÜ][a-zäöüß]{2,12}\b)/u',
		'/\b([Zz]u) (?=Hause\b)|\b(St\.) (?=Pauli\b)|\b(le) (?=Fevre\b)|\b(Hannover|Darmstadt|Mainz|Como) (?=(?:96|98|05|1907)\b)/',
		'/\b(Borussia|FotMob|Klaus|Hans|Karl|Jan|Heinz|Jean)-(?=[A-ZÄÖÜ][a-zäöü])/',
		// Torschützen: „2:1 Simonsen (70.)“ bleibt zusammen.
		'/(?<=\p{L}) (?=\((?:\d{1,3}\.(?! per)|Elfmeter|Eigentor))|(?<=\d:\d) (?=\p{Lu}|[ni]\.|ter |van |de )|(?<=\d:\d ter) (?=\p{Lu})|(?<=\d\.,) (?=\d{1,3}\.[,)])|(?<=\bper) (?=Elfmeter)|(?<=\d\.) (?=per Elfmeter)|(?<=\b\p{Lu}\.) (?=\p{Lu}\p{Ll})|(?<=\d) (?=davon\b|von \d)|(?<=\d von) (?=\d)|(?<=\(ab) (?=\d)|(?<=\bRidle) (?=Baku\b)|(?<=: Ein|: Der|: Die|: Das|: Eine) (?=\p{Lu})/u',
		// „S-Pulse“, „U-Bahn“, „U-16-WM“ und „Serie A“ in „Serie-A-Saison“: Ein einzelner Buchstabe steht nie allein am Zeilenende.
		'/(?<![\p{L}\p{N}-])(\p{Lu})-(?=[\p{L}\d])/u',
		'/(?<=\p{Ll})-(\p{Lu})(?=-\p{Lu})/u',
		'/\bt-(?=online\b)/',
	);
	// Hinter „261-“ steht ein unsichtbares Zeichen, das den Umbruch am Bindestrich verhindert.
	static $dafuer = array( "\u{a0}", "\u{2060}", "\u{a0}", "\$1-\u{2060}", "\$1-\u{2060}", "\$1\u{a0}", "\$1\$2\$3\$4\u{a0}", "\$1-\u{2060}", "\u{a0}", "\$1-\u{2060}", "-\u{2060}\$1", "t-\u{2060}" );
	// In den Tags bleibt alles, wie es ist: Eine Adresse wie „…/DFB-Pokal_1994/95“ führt mit einem unsichtbaren Zeichen ins Leere.
	$fertig = $fertig ?? array_map( 'dct_nur_text', $muster );
	return is_string( $text ) && preg_match( '/\d|\p{Lu}-| \([HA]\)|(?:Rot|Pay|Mob|sia|aus|ans|arl|Jan|inz|ean)-|[Zz]u Hause|St\. P|De Kull| e\. V|Ridle|t-online|: (?:Eine?|D[eia][res]) \p{Lu}/u', $text ) ? ( preg_replace( $fertig, $dafuer, $text ) ?? $text ) : $text;
}
function dct_nur_text( $muster ) {
	return '/<[^>]*>(*SKIP)(*F)|' . substr( $muster, 1 );
}
// In Impressum und Datenschutz: „Art. 6“, „Abs. 1“, „lit. f“, „§ 25“, „E-Mail“ und „IP-Adresse“ bleiben zusammen.
function dct_zusammen_recht( $text ) {
	return preg_replace( array_map( 'dct_nur_text', array( '/(?<=\bArt\.|\bAbs\.|\blit\.|\bNr\.|§) (?=[\da-z]\d?\b)/u', '/\b(E|IP)-(?=[MA])/', '/\b(Double-)(Opt-)(?=in\b)/' ) ), array( "\u{a0}", "\$1-\u{2060}", "\$1\$2\u{2060}" ), $text ) ?? $text;
}
// Der Seitentitel im Browser und bei Google bricht nicht um und braucht die unsichtbaren Zeichen nicht. WordPress schickt ihn trotzdem durch esc_html.
// Ohne Suchwort stünde im Browser „Suchergebnisse für „““, und genau das liest ein Vorleseprogramm zuerst vor.
add_filter( 'document_title_parts', fn( $teile ) => is_search() && trim( get_search_query( false ) ) === '' ? array( 'title' => 'Suche' ) + $teile : $teile );
add_filter( 'document_title', fn( $titel ) => str_replace( array( "\u{2060}", "\u{a0}" ), array( '', ' ' ), $titel ), 99 );
if ( ! is_admin() ) {
	add_filter( 'esc_html', 'dct_zusammen' );
	add_filter( 'the_content', 'dct_zusammen', 99 );
	add_filter( 'the_content', 'dct_zusammen_recht', 99 );
}

const DCT_MONATE_KURZ = array( '', 'Jan.', 'Feb.', 'März', 'April', 'Mai', 'Juni', 'Juli', 'Aug.', 'Sept.', 'Okt.', 'Nov.', 'Dez.' );

/* ---------- Beiträge finden ---------- */

function dct_beitraege( $args ) {
	$alle = get_posts( wp_parse_args( $args, array(
		'post_status'         => 'publish',
		'ignore_sticky_posts' => true,
		'has_password'        => false,
		'suppress_filters'    => false,
	) ) );
	dct_fotos_vorladen( $alle );
	return $alle;
}

function dct_ist_kull( $post ) {
	return has_category( 'kull', $post );
}

function dct_ist_fans( $post ) {
	return has_category( 'fans', $post );
}
// Titel und Beschreibung der Rubriken für Suchmaschinen. Auf der Seite selbst steht weiter nur „Fans“ und der kurze Vorspann.
add_filter( 'dcw_seo_rubriken', fn( $texte ) => array_replace_recursive( $texte, array(
	'datencheck' => array( 'beschreibung' => 'Abwehr, Torchancen, Heimvorteil, Trainerwechsel: ausführliche Analysen zu Borussia Mönchengladbach mit offengelegten Quellen und einem klaren Urteil.' ),
	'vorbericht' => array( 'beschreibung' => 'Vorberichte zu den nächsten Spielen von Borussia Mönchengladbach: mögliche Aufstellung, Stärken des Gegners und Chancen, dazu Termine und Tabelle.' ),
	'gegner'     => array( 'beschreibung' => 'Stärken und Schwächen der nächsten Gegner von Borussia Mönchengladbach: wie sie zu ihren Toren kommen, wo sie zu packen sind und wie die Bilanz aussieht.' ),
	'kader'      => array( 'beschreibung' => 'Neue Spieler bei Borussia Mönchengladbach: was sie können, was die Daten über sie sagen und ob sie der Mannschaft sofort helfen.' ),
	'fans'       => array(
		'titel'        => 'Gladbachs Fans: Geschichten, Lieder, Freundschaften',
		'beschreibung' => 'Geschichten über die Fans von Borussia Mönchengladbach: Freundschaften, Lieder, Auswärtsfahrten und Leute, die in der Kurve jeder kannte.',
	),
) ) );
// Eine Rubrik ohne Beitrag hat bei Suchmaschinen nichts verloren. Mit dem ersten Beitrag gilt das nicht mehr.
add_filter( 'wp_robots', fn( $r ) => is_category() && ! have_posts() ? array( 'noindex' => true, 'follow' => true ) + array_diff_key( $r, array( 'index' => 1, 'nofollow' => 1 ) ) : $r, 20 );

/**
 * Das Jahr, das bei Geschichten groß über dem Titel steht, bei allen anderen Beiträgen leer.
 */
function dct_erzaehljahr( $post ) {
	return dct_ist_kull( $post ) || dct_ist_fans( $post ) ? dct_jahr( $post ) : '';
}

/**
 * Beiträge der Rubrik „Fans“, der neueste zuerst.
 */
function dct_fans_beitraege() {
	static $liste = null;
	$liste ??= dct_beitraege( array( 'numberposts' => 60, 'category_name' => 'fans' ) );
	return $liste;
}

/**
 * Überschrift der Rubrik „Fans“ auf einem gestrickten Schal, mit Fransen am rechten Ende.
 */
function dct_schal( $ebene, $text, $link = '', $id = '' ) {
	return '<' . $ebene . ' class="schal"' . ( $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . '><span>' . ( $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $text ) . '</a>' : esc_html( $text ) ) . '</span></' . $ebene . '>';
}

/**
 * Geschichten aus der Kull, das jüngste Jahr zuerst.
 */
function dct_kull_geschichten() {
	static $liste = null;
	if ( $liste === null ) {
		$liste = dct_beitraege( array( 'numberposts' => 60, 'category_name' => 'kull', 'orderby' => 'date', 'order' => 'DESC' ) );
		usort( $liste, function ( $x, $y ) {
			$unterschied = array( dct_jahr( $y ), dct_monat( $y ) ) <=> array( dct_jahr( $x ), dct_monat( $x ) );
			return $unterschied ? $unterschied : strcmp( $y->post_date, $x->post_date );
		} );
	}
	return $liste;
}

function dct_jahr( $post ) {
	$jahr = dct_feld( $post, 'jahr' );
	if ( $jahr === '' && preg_match( '/^(\d{4}):/', get_post( $post )->post_title, $m ) ) {
		$jahr = $m[1];
	}
	return $jahr;
}

/**
 * Monat des Spiels als Zahl, aus dem Datum im Spielstand („Bökelberg, 20. Oktober 1971“). 0, wenn keins dasteht.
 */
function dct_monat( $post ) {
	$monate = array( 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' );
	return preg_match( '/\d{1,2}\. (\p{Lu}\p{L}+) \d{4}/u', dct_feld( $post, 'stand' ), $m ) ? (int) array_search( $m[1], $monate, true ) + (int) in_array( $m[1], $monate, true ) : 0;
}

/**
 * Titel ohne die Jahreszahl am Anfang, weil sie daneben groß steht.
 */
function dct_titel( $post ) {
	return preg_replace( '/^\d{4}:\s*/', '', get_the_title( $post ) );
}

/**
 * Der Beitrag, der dazugehört: zum Datencheck die Geschichte und umgekehrt.
 */
function dct_gegenstueck( $post ) {
	$slug = dct_feld( $post, 'gegenstueck' );
	if ( $slug === '' ) {
		return null;
	}
	$partner = get_page_by_path( sanitize_title( $slug ), OBJECT, 'post' );
	if ( ! $partner ) {
		return null;
	}
	return get_post_status( $partner ) === 'publish' || current_user_can( 'edit_post', $partner->ID ) ? $partner : null;
}

/* ---------- Texte ---------- */

/**
 * "28. Dezember 2026, 12 Minuten Lesezeit"
 */
function dct_metasatz( $post, $jahr = true ) {
	$post = get_post( $post );
	$satz = '<time datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( get_the_date( $jahr ? 'j. F Y' : 'j. F', $post ) ) . '</time>';
	if ( function_exists( 'dcw_lesezeit' ) ) {
		$min   = dcw_lesezeit( $post );
		$satz .= ', ' . esc_html( $min ) . ( 1 === $min ? '&nbsp;Minute' : '&nbsp;Minuten' ) . '&nbsp;Lesezeit';
	}
	return $satz;
}

/**
 * Rubrik des Beitrags als array( Name, Adresse ).
 */
function dct_rubrik( $post ) {
	foreach ( array( 'kull' => 'Aus der Kull', 'fans' => 'Fans', 'datencheck' => 'Datencheck', 'dossier' => 'Dossier', 'gegner' => 'Gegner-Analyse', 'vorbericht' => 'Vorbericht', 'spiel-in-zahlen' => 'Spiel in Zahlen', 'kader' => 'Kader-News', 'meinung' => 'Meinung' ) as $slug => $name ) {
		if ( has_category( $slug, $post ) ) {
			return array( $name, get_category_link( dct_kategorie( $slug ) ) );
		}
	}
	return array( '', '' );
}

function dct_auszug( $post ) {
	global $wp_query;
	$schleife = $wp_query->in_the_loop;
	$wp_query->in_the_loop = false;
	$text = wp_strip_all_tags( get_the_excerpt( $post ) );
	$wp_query->in_the_loop = $schleife;
	return $text;
}

function dct_kurztitel( $post ) {
	$kurz = post_password_required( $post ) ? '' : dct_feld( $post, 'kurz' );
	return $kurz !== '' ? $kurz : wp_strip_all_tags( dct_titel( $post ) );
}

function dct_kurztext( $post ) {
	if ( post_password_required( $post ) ) {
		return '';
	}
	$kurz = dct_feld( $post, 'anreisser' );
	return $kurz !== '' ? $kurz : dct_auszug( $post );
}

/* ---------- Bilder ---------- */

/**
 * Zwei Fotos liegen im Ordner bilder/ des Themes, als name.webp und größer als name-breit.webp.
 * Name => array( Alternativtext, Breite, Höhe, Nachweis ).
 */
function dct_motive() {
	return array(
		'abend'     => array( 'Der Borussia-Park leuchtet in der Dämmerung grün, davor liegt ein leerer Parkplatz.', 960, 552, '<b>Der Borussia-Park nach Sonnenuntergang, 2011</b><br>Foto: Käthe und Bernd Limburg, www.limburg-bernd.de, <a href="https://creativecommons.org/licenses/by-sa/3.0/de/deed.de" rel="license noopener">CC BY-SA 3.0 DE</a>, Ausschnitt, <a href="https://commons.wikimedia.org/wiki/File:Stadion_im_Borussiapark_01.JPG" rel="noopener">Quelle</a>' ),
		'nordkurve' => array( 'Choreografie der Nordkurve im Borussia-Park bei Flutlicht, auf dem Unterrang steht in weißen Buchstaben VFL', 960, 973, '<b>Nordkurve vor dem Spiel gegen Lazio Rom, 14. Februar 2013</b><br>Foto: Clemens Vasters, <a href="https://creativecommons.org/licenses/by/2.0/deed.de" rel="license noopener">CC BY 2.0</a>, Ausschnitt, <a href="https://commons.wikimedia.org/wiki/File:Choreografie_Nordkurve_-_Borussia_gegen_Lazio_am_14.2.2013_(8485250739).jpg" rel="noopener">Quelle</a>' ),
	);
}

function dct_bild_url( $name ) {
	return get_template_directory_uri() . '/bilder/' . $name . '.webp?v=' . DCT_VERSION;
}

/**
 * Wie breit ein Foto steht, damit der Browser die passende Datei holt.
 *
 * Handys mit drei Bildpunkten je Pixel würden sonst fünfmal so viele Punkte laden, wie das Auge dort unterscheidet.
 * Der Wert vor dem ersten Komma rechnet deshalb für sie mit zwei: 63vw mal 3 sind so viele Punkte wie 95vw mal 2.
 *
 * Die Werte passen für Fotos bis zum Format 16:10. Breitere werden bis auf die Höhe des Rahmens vergrößert und an den Seiten
 * beschnitten. $mal sagt, um wie viel, damit auch ein Panorama scharf bleibt.
 */
function dct_foto_sizes( $form, $mal = 1 ) {
	$breite = array(
		'spitze'       => array( '', '(min-width:960px) 42rem, (min-width:640px) 14rem, 8rem' ),
		'klein'        => array( '', '(min-width:900px) 22rem, 10rem' ),
		'mittel'       => array( '33vw', '(min-width:900px) 24rem, 50vw' ),
		'mittel-breit' => array( '63vw', '(min-width:900px) 24rem, (min-width:640px) 50vw, 100vw' ),
		'halb'         => array( '33vw', '(min-width:900px) 38rem, 50vw' ),
		'halb-breit'   => array( '63vw', '(min-width:900px) 38rem, 100vw' ),
		'kapitel'      => array( '46vw', '(min-width:960px) 55vw, 100vw' ),
		'gross'        => array( '63vw', '(min-width:960px) 55vw, 100vw' ),
		'text'         => array( '63vw', '(min-width:900px) 58rem, 100vw' ),
		'motiv'        => array( '63vw', '100vw' ),
	)[ $form ] ?? array( '', '100vw' );
	// Einfachen Handys zwischen ein und zwei Bildpunkten je Pixel reicht über die ganze Breite die kleine Datei mit 640 Punkten.
	// Bei genau zwei sind es mit 92vw so viele Punkte wie auf einem Handy mit drei, also die Datei mit 768 statt der mit 1024.
	$sizes  = ( $breite[0] ? "(max-width:639px) and (min-resolution:2.1dppx) $breite[0], " : '' ) . ( '63vw' === $breite[0] ? '(max-width:639px) and (max-resolution:1.9dppx) 22rem, (max-width:639px) 92vw, ' : '' ) . $breite[1];
	return $mal > 1 ? preg_replace_callback( '/([\d.]+)(vw|rem)/', fn( $m ) => round( $m[1] * $mal ) . $m[2], $sizes ) : $sizes;
}

/** Zwei Kacheln stehen nebeneinander. Bleibt am Ende eine übrig, geht sie über die ganze Breite. */
function dct_kachel_form( $i, $zahl ) {
	return ( in_array( $zahl, array( 4, 5, 8 ), true ) ? 'halb' : 'mittel' ) . ( $i % 2 && $i === $zahl - 1 ? '-breit' : '' );
}

/**
 * Foto aus dem Theme in zwei Größen.
 */
function dct_motiv( $name, $form = 'gross', $eilig = false ) {
	$m = dct_motive()[ $name ] ?? null;
	if ( ! $m ) {
		return '';
	}
	return sprintf(
		'<img src="%1$s" srcset="%1$s 960w, %2$s 1920w" sizes="%3$s" alt="%4$s" width="%5$d" height="%6$d"%7$s>',
		esc_url( dct_bild_url( $name ) ),
		esc_url( dct_bild_url( $name . '-breit' ) ),
		'klein' === $form ? '10rem' : dct_foto_sizes( 'gross' === $form ? 'motiv' : $form ),
		esc_attr( $m[0] ),
		$m[1],
		$m[2],
		$eilig ? ' fetchpriority="high"' : ' loading="lazy"'
	);
}

/**
 * Bildunterschrift mit Nachweis zu einem Foto aus dem Theme.
 */
function dct_motiv_nachweis( $name ) {
	return dct_zusammen( dct_motive()[ $name ][3] ?? '' );
}

/**
 * Foto zum Beitrag: array( Nummer aus der Mediathek oder Kürzel aus dem Fotolager, zweiter Teil des Feldes, Unterkante zeigen?, eigener Ausschnitt fürs quadratische Vorschaubild ) oder null.
 */
function dct_foto( $post, $feld = 'foto' ) {
	if ( post_password_required( $post ) ) {
		return null;
	}
	$teile = dct_feld_teile( $post, $feld, 4 );
	$id    = dct_lager_foto( $teile[0] ) ? $teile[0] : (int) $teile[0];
	// Beim zweiten Foto steht hinter dem Strich die Bildunterschrift. Ein Ausschnitt wie „52% 45%“ ist keine.
	$teile[1] = 'foto' !== $feld && preg_match( '/^\d{1,3}% \d{1,3}%$/', $teile[1] ) ? '' : $teile[1];
	return is_string( $id ) || ( $id && wp_attachment_is_image( $id ) ) ? array( $id, $teile[1], 'unten' === $teile[2], $teile[3] ) : null;
}

/**
 * Fotos bleiben unverändert, nur der sichtbare Ausschnitt richtet sich nach dem Platz.
 */
function dct_foto_html( $id, $form = 'text', $ausschnitt = '', $eilig = false ) {
	$lager = dct_lager_foto( $id );
	if ( $lager ) {
		return dct_lager_html( $lager, $form, $ausschnitt, $eilig );
	}
	$mass = wp_get_attachment_metadata( $id );
	$attr = array( 'sizes' => dct_foto_sizes( $form, 'text' === $form || empty( $mass['height'] ) ? 1 : $mass['width'] / $mass['height'] / 1.6 ) );
	if ( preg_match( '/^\d{1,3}% \d{1,3}%$/', $ausschnitt ) ) {
		$attr['style'] = '--ausschnitt:' . $ausschnitt;
	}
	$attr += $eilig ? array( 'loading' => 'eager', 'fetchpriority' => 'high' ) : array( 'loading' => 'lazy' );
	return wp_get_attachment_image( $id, '2048x2048', false, $attr );
}

/** Breite und Höhe eines Fotos aus der Mediathek oder dem Fotolager. */
function dct_foto_groesse( $id ) {
	$lager = dct_lager_foto( $id );
	return $lager ? array( 'width' => $lager['b'], 'height' => $lager['h'] ) : ( $id ? (array) wp_get_attachment_metadata( $id ) : array() );
}

/** Adresse eines Fotos aus der Mediathek oder dem Fotolager. */
function dct_foto_url( $id, $groesse = '2048x2048' ) {
	$lager = dct_lager_foto( $id );
	return $lager ? dct_lager_url( $lager ) : (string) wp_get_attachment_image_url( $id, $groesse );
}

/** Klassen für Seiten mit einem Foto neben dem Text. Ein hochkantes ist so hoch, dass daneben beide Abschnitte Platz haben. */
function dct_foto_klassen( $id ) {
	$mass = dct_foto_groesse( $id );
	return $id ? ' hat-foto' . ( ( $mass['height'] ?? 0 ) > 1.2 * ( $mass['width'] ?? 0 ) ? ' hat-hochbild' : '' ) : '';
}

/**
 * Unter dem Bild: erst was zu sehen ist (Titel in der Mediathek), dann Urheber und Lizenz.
 */
function dct_unterschrift( $id, $text = null, $post = null ) {
	$lager = dct_lager_foto( $id );
	$text  = trim( $text ?? ( $lager ? rtrim( $lager['t'], '.' ) . '.' : get_the_title( $id ) ) );
	$text  = $text !== '' && $post && dct_ist_alt( $text, $post ) ? 'Archivbild. ' . $text : $text;
	return ( $text !== '' ? '<span>' . esc_html( $text ) . '</span> ' : '' ) . '<small>' . dct_nachweis( $id ) . '</small>';
}

/**
 * Zwei Aufnahmen derselben Stelle zum Übereinanderschieben. Ohne Skript stehen sie untereinander.
 */
function dct_vergleich( $post ) {
	$z = array_map( 'trim', ( preg_split( '/\R/u', trim( dct_feld( $post, 'vergleich' ) ), 4 ) ?: array() ) + array( '', '', '', '' ) );
	$b = array_map( 'intval', array_pad( explode( '|', $z[0], 2 ), 2, 0 ) );
	if ( ! $b[0] || ! $b[1] || ! wp_attachment_is_image( $b[0] ) || ! wp_attachment_is_image( $b[1] ) ) {
		return null;
	}
	$t    = array_pad( array_map( 'trim', explode( '|', $z[1], 2 ) ), 2, '' );
	$html = '<figure class="vergleich" data-vergleich><div class="vergleich__feld">';
	foreach ( array( 1, 0 ) as $i ) {
		$html .= '<div class="vergleich__bild vergleich__bild--' . ( $i ? 'neu' : 'alt' ) . '">' . dct_foto_html( $b[ $i ], 'text' ) . '<b>' . esc_html( $t[ $i ] ) . '</b></div>';
	}
	$html .= '<input type="range" min="0" max="100" value="64" step="1" hidden aria-label="' . esc_attr( "Zwischen $t[0] und $t[1] schieben" ) . '"></div>';
	$html .= '<figcaption><span>' . esc_html( $z[2] ) . '</span> <small>' . dct_nachweis( $b[0] ) . '<br>' . dct_nachweis( $b[1] ) . '</small></figcaption></figure>';
	return array( 'html' => $html, 'nach' => $z[3], 'bilder' => $b );
}

/**
 * Alle Fotos eines Beitrags oder einer Seite, für die Seite „Bildnachweise“.
 */
function dct_fotos( $post ) {
	$v = dct_vergleich( $post );
	return array_unique( array_filter( array_merge( array( dct_foto( $post )[0] ?? 0, dct_foto( $post, 'foto_2' )[0] ?? 0, dct_foto( $post, 'foto_3' )[0] ?? 0 ), $v ? $v['bilder'] : array(), array_column( array_merge( ...array_values( dct_chronik_feld( $post, true ) ) ), 0 ) ) ) );
}

/**
 * Urheber und Lizenz stehen als Beschriftung am Bild in der Mediathek.
 */
function dct_nachweis( $id, $mit_links = true ) {
	$lager = dct_lager_foto( $id );
	$text  = $lager ? dct_lager_nachweis( $lager ) : trim( (string) wp_get_attachment_caption( $id ) );
	// Die Lizenz „dl-de“ erlaubt ihre Kurzform, wenn sie zum Lizenztext führt. Ausgeschrieben steht sie auf der Seite „Bildnachweise“.
	$text = is_page( 'bildnachweise' ) ? $text : preg_replace( array( '/Datenlizenz Deutschland\s*[–-]\s*Namensnennung\s*[–-]\s*Version 2\.0/u', '/Datenlizenz Deutschland\s*[–-]\s*Zero\s*[–-]\s*Version 2\.0/u' ), array( 'dl-de/by-2-0', 'dl-de/zero-2-0' ), $text );
	$text = $mit_links ? $text : preg_replace( '/(,\s*<a[^>]*>(Datensatz|Quelle)<\/a>)+\s*$/u', '', $text );
	// Lange Namen wie „Vincenzo.togni“ rücken in die nächste Zeile. Mit „Foto:“ zusammen brächen sie bei großer Schrift mitten im Wort.
	$text = preg_replace( '/(^Foto:|©) (?=\S{1,12}(?:\s|$))/u', "$1\u{a0}", dct_zusammen( $text ) );
	// Der Fotograf „-wuppertaler“ behält seinen Strich.
	$text = preg_replace( '/(?<=[\s\x{a0}]-)(?=\p{L})/u', "\u{2060}", $text );
	return $mit_links ? wp_kses( $text, array( 'a' => array( 'href' => array(), 'rel' => array() ) ) ) : esc_html( wp_strip_all_tags( $text ) );
}

/**
 * Liegt das Jahr in der Bildbeschreibung deutlich vor dem Beitrag? Bei den Geschichten versteht sich das von selbst.
 */
function dct_ist_alt( $text, $post ) {
	return ! dct_ist_kull( $post ) && '' === dct_erzaehljahr( $post ) && preg_match( '/\b(19|20)\d\d\b/', $text, $m ) && (int) $m[0] < (int) get_the_date( 'Y', $post ) - 1;
}

/** Der Titel eines Fotos: was, wo und wann. */
function dct_foto_titel( $id ) {
	$lager = dct_lager_foto( $id );
	return $lager ? $lager['t'] : html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
}

/** Was auf dem Foto zu sehen ist, ohne Fotograf und Lizenz. */
function dct_foto_inhalt( $id ) {
	$lager = dct_lager_foto( $id );
	return trim( $lager ? $lager['t'] : wp_strip_all_tags( (string) get_post_field( 'post_content', $id ) ) );
}

/**
 * Beim Aufmacher steht kurz dabei, was das Foto zeigt (Beschreibung in der Mediathek).
 * Ist es älter als der Beitrag, heißt es „Archivbild“.
 */
function dct_im_bild( $id, $post = null ) {
	$text = dct_foto_inhalt( $id );
	return $text !== '' ? ( $post && dct_ist_alt( $text, $post ) ? 'Archivbild. ' : 'Im Bild: ' ) . esc_html( rtrim( $text, '.' ) ) . '. ' : '';
}

/**
 * Bild zu einem Beitrag: Foto, sonst Beitragsbild, sonst eine große Zahl auf Grün.
 */
function dct_bild( $post, $form = 'gross', $eilig = false ) {
	$foto = dct_foto( $post );
	if ( $foto ) {
		return dct_foto_html( $foto[0], $form, $foto[1], $eilig );
	}
	$text = dct_feld( $post, 'bild' );
	$text = preg_match( '/\d/', $text ) ? $text : '';
	if ( $text === '' && has_post_thumbnail( $post ) ) {
		return get_the_post_thumbnail( $post, 'dct-aufmacher', $eilig ? array( 'loading' => 'eager', 'fetchpriority' => 'high' ) : array() );
	}
	$text = $text !== '' ? $text : ( dct_feld( $post, 'zahl' ) ?: dct_jahr( $post ) );
	// Letzter Halt: die Zahl aus dem Titel („5 von 17“), sonst die Streifen vom Trikot. Leer sieht die Fläche nach einem Ladefehler aus.
	$text = '' === (string) $text && preg_match( '/(\d+)(?: von (\d+))?/', dct_kurztitel( $post ), $m ) ? $m[1] . ( isset( $m[2] ) ? '/' . $m[2] : '' ) : (string) $text;
	return '<span class="schriftbild' . ( '' === $text ? ' schriftbild--streifen' : '' ) . '" style="--n:' . max( 2, mb_strlen( $text ) ) . '" aria-hidden="true">' . esc_html( $text ) . '</span>';
}

/* ---------- Beiträge auf Übersichten ---------- */

/**
 * Aufmacher der Startseite.
 */
function dct_aufmacher( $post ) {
	$foto   = dct_foto( $post );
	$titel  = dct_grosstitel( $post );
	$rubrik = dct_rubrik( $post );
	?>
	<section class="aufmacher" aria-label="Aktuell">
		<div class="aufmacher__innen">
			<a class="aufmacher__bild" href="<?php echo esc_url( get_permalink( $post ) ); ?>" tabindex="-1" aria-hidden="true"><?php echo dct_bild( $post, 'gross', true ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></a>
			<div class="aufmacher__text">
				<h1<?php echo mb_strlen( dct_kurztitel( $post ) ) > 52 ? ' class="ist-lang"' : ''; ?> style="--wort:<?php echo (int) $titel[1]; ?>"><a href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php echo $titel[0]; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></a></h1>
				<p class="aufmacher__vor"><?php echo esc_html( dct_kurztext( $post ) ); ?></p>
				<p class="meta"><?php echo $rubrik[0] ? '<b>' . esc_html( $rubrik[0] ) . '</b>, ' : ''; ?><?php echo esc_html( get_the_date( '', $post ) ); ?></p>
			</div>
			<?php if ( $foto ) : ?><p class="bildtext"><?php echo dct_im_bild( $foto[0], $post ) . dct_nachweis( $foto[0], false ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p><?php endif; ?>
		</div>
	</section>
	<?php
}

/**
 * Zeile mit kleinem Bild: Startseite, Archive, "Weiterlesen".
 */
function dct_zeile( $post, $ebene = 'h2', $text = false, $form = 'klein' ) {
	$rubrik = dct_rubrik( $post );
	$jahr   = dct_erzaehljahr( $post );
	?>
	<article class="zeile<?php echo 'halb-breit' === $form ? ' zeile--halb' : ''; ?>">
		<div class="zeile__text">
			<?php if ( $rubrik[0] && ! ( is_category() && ! $jahr ) ) : ?><p class="rubrik"><?php echo esc_html( $rubrik[0] . ( $jahr !== '' ? ', ' . $jahr : '' ) ); ?></p><?php endif; ?>
			<<?php echo $ebene; // phpcs:ignore ?> class="zeile__titel"><a href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php echo esc_html( dct_kurztitel( $post ) ); ?></a></<?php echo $ebene; // phpcs:ignore ?>>
			<p class="zeile__vor<?php echo $text ? ' zeile__vor--immer' : ''; ?>"><?php echo esc_html( dct_kurztext( $post ) ); ?></p>
			<p class="meta"><?php echo dct_metasatz( $post, false ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
			<?php echo 'spitze' === $form || is_page( array( 'trainer', 'torjaeger' ) ) ? dct_kachel_bildzeile( $post, 'zeile__bildzeile' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</div>
		<div class="zeile__bild"><?php echo dct_bild( $post, $form ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></div>
	</article>
	<?php
}

/**
 * Woran man das Thema eines Beitrags erkennt: Namen und Hauptwörter aus Titel, Vorspann und Anreißer, auf sieben Buchstaben gekürzt.
 */
function dct_stichworte( $post ) {
	$text = html_entity_decode( wp_strip_all_tags( get_post_field( 'post_title', $post ) . ' ' . get_post_field( 'post_excerpt', $post ) . ' ' . dct_feld( $post, 'kurz' ) . ' ' . dct_feld( $post, 'anreisser' ) ), ENT_QUOTES, 'UTF-8' );
	preg_match_all( '/\p{Lu}[\p{L}-]{4,}/u', $text, $m );
	return array_unique( array_map( fn( $w ) => mb_substr( mb_strtolower( $w ), 0, 7 ), $m[0] ) );
}

/**
 * Die Beiträge, die am besten zu diesem passen. Seltene gemeinsame Stichworte zählen viel, häufige fast nichts.
 * Bei Gleichstand steht der neuere vorn.
 */
function dct_verwandte( $post, $liste, $anzahl = 3 ) {
	$worte = array();
	foreach ( $liste as $p ) {
		$worte[ $p->ID ] = dct_stichworte( $p );
	}
	$oft   = array_count_values( array_merge( ...array_values( $worte ) ?: array( array() ) ) );
	$eigen = dct_stichworte( $post );
	$wert  = array();
	foreach ( array_values( $liste ) as $i => $p ) {
		$wert[ $p->ID ] = array_sum( array_map( fn( $w ) => log( ( count( $liste ) + 1 ) / $oft[ $w ] ), array_intersect( $worte[ $p->ID ], $eigen ) ) ) - $i / 1000;
	}
	usort( $liste, fn( $a, $b ) => $wert[ $b->ID ] <=> $wert[ $a->ID ] );
	return array_slice( $liste, 0, $anzahl );
}

/** Adresse einer eigenen Seite, leer, solange sie nicht veröffentlicht ist. */
function dct_seite_url( $kurz ) {
	$seite = dct_seite( $kurz );
	return $seite && 'publish' === get_post_status( $seite ) ? get_permalink( $seite ) : '';
}

/**
 * Wege am Seitenende: eine Liste aus Zeilen mit Pfeil rechts, überall gleich. Je Eintrag Adresse, Text und, wenn nötig, rel. Leere fallen weg.
 */
function dct_wege( $wege ) {
	$html = '';
	foreach ( $wege as $w ) {
		$html .= $w[0] ? '<li><a class="pfeil" href="' . esc_url( $w[0] ) . '"' . ( empty( $w[2] ) ? '' : ' rel="' . esc_attr( $w[2] ) . '"' ) . '>' . esc_html( $w[1] ) . '</a></li>' : '';
	}
	return $html ? '<ul class="wege">' . $html . '</ul>' : '';
}

/**
 * Ende der Seiten zum Stöbern: drei Wege weiter, passend zur Seite. Einzelne Duelle, Spielzeiten und Spieler haben dort ihr eigenes Blättern.
 */
function dct_wege_dazu() {
	$texte = array(
		'saison'         => 'Tabelle und alle Spiele',
		'prognose'       => 'Steigt Gladbach ab?',
		'spieltag'       => 'Spieltag live',
		'abpfiff'        => 'Wann müsste Schluss sein?',
		'rettungsrechner' => 'Restprogramm tippen',
		'duelle'         => 'Gladbach gegen alle',
		'trainer'        => 'Alle Trainer',
		'spielzeiten'    => 'Alle Spielzeiten seit 1904',
		'spielarchiv'    => 'Alle Ligaspiele seit 1965',
		'pokal'          => 'Pokal und Europa',
		'grosse-abende'  => 'Große Abende in Pokal und Europa',
		'spieler'        => 'Gladbachs Kader mit allen Zahlen',
		'vergleich'      => 'Zwei Spieler vergleichen',
		'transfers'      => 'Transfers und Gerüchte',
		'deine-elf'      => 'Stell deine Elf auf',
		'geschichte'     => 'Gladbachs Geschichte seit 1900',
		'fotos'          => 'Gladbach in Bildern',
		'jedes-spiel'    => 'Jedes Spiel in einem Bild',
		'auswaerts'      => 'Alle Auswärtsfahrten auf der Karte',
		'zu-hause'       => 'Alle Heimspiele auf zwei Tribünen',
		'minute-fuer-minute' => 'Wann Gladbachs Tore fielen',
		'gladbacher'     => 'Alle Gladbacher von früher bis heute',
		'torjaeger'      => 'Gladbachs Torjäger seit 1965',
		'juengste-torschuetzen' => 'Die jüngsten Torschützen',
		'kamen-und-gingen' => 'Woher sie kamen, wohin sie gingen',
		'wm-und-em'      => 'Gladbacher bei WM und EM',
		'titelrennen'    => 'Acht Titelrennen zum Ansehen',
		'ewige-tabelle'  => 'Die ewige Tabelle der Bundesliga',
		'wie-ging-das-aus' => 'Wie Spiele mit diesem Stand endeten',
		'zuschauer'      => 'Wie voll es im Stadion war, seit 1965',
		'wo-stand-gladbach' => 'Jeder Tabellenplatz seit 1965 in einem Bild',
		'vornamen'       => 'Tipp deinen Namen und sieh, wer so hieß',
		'anstosszeiten'  => 'Alle Anstoßzeiten und was dabei herauskam',
		'orte'           => 'Gladbachs Orte auf dem Stadtplan',
		'die-ersten-50-jahre' => 'Die ersten 50 Jahre: Gladbach vor 1949',
		'daten'          => 'Alle Spiele als Tabelle für Excel',
		'andere-regeln'  => 'Was wäre mit anderen Regeln gewesen?',
		'saisonvergleich' => 'Zwei Saisons nebeneinander',
		'ihr-schon-wieder' => 'Wer am häufigsten gegen Gladbach traf',
		'wetter'         => 'Bei Regen, Schnee und Hitze',
		'auf-dem-papier' => 'Als Letzter gegen den Ersten',
		'rueckennummern' => 'Wer trug die 10?',
		'kalender'       => 'Jeder Tag im Gladbach-Kalender',
		'rekorde'        => 'Gladbachs Rekorde seit 1965',
		'schiedsrichter' => 'Alle Schiedsrichter von 1965 bis 2008',
		'elfmeter'       => 'Alle Elfmeter seit 1965',
		'geburtsorte'    => 'Wo Gladbachs Spieler geboren sind',
		'nationalspieler' => 'Alle Nationalspieler aus Gladbach',
		'ausgerechnet'   => 'Tore gegen Gladbach von Gladbachern',
		'ueber-ecken'    => 'Wer kennt wen über wie viele Ecken?',
		'die-u23'        => 'Die U23 seit 1980',
		'jugend'         => 'U17 und U19 seit 2003',
		'sammelalbum'    => 'Alle Gladbacher im Sammelalbum',
		'frauen'         => 'Die Frauen seit 2003',
		'tore-des-monats' => 'Alle Tore des Monats seit 1971',
		'jahrhundertelf' => 'Die Jahrhundertelf zum Umstellen',
		'praesidenten-und-manager' => 'Präsidenten, Manager und was auf der Brust stand',
		'ueberraschungen' => 'Gladbachs größte Überraschungen',
		'saisonschal'    => 'Jede Saison als Schal',
		'geburtstag'     => 'Gladbach an deinem Geburtstag',
		'deine-spiele'   => "Deine Spiele: Wo\u{a0}warst du dabei?",
		'raetsel'        => 'Rätsel des Tages: Welche Saison?',
		'tippspiel'      => 'Tippspiel: Wie geht es aus?',
		'quiz'           => 'Quiz: Kennst du die Kull?',
		'stadionheft'    => 'Stadionheft zum Drucken und Falten',
	);
	$dazu  = array(
		'auswaerts'       => array( 'zu-hause', 'zuschauer', 'anstosszeiten', 'geburtsorte', 'deine-spiele', 'duelle' ),
		'abpfiff'         => array( 'wie-ging-das-aus', 'titelrennen', 'minute-fuer-minute', 'rettungsrechner', 'torjaeger' ),
		'begriffe'        => array( 'spieler', 'vergleich', 'abpfiff', 'prognose' ),
		'deine-elf'       => array( 'jahrhundertelf', 'spieler', 'vergleich', 'transfers', 'saison' ),
		'deine-spiele'    => array( 'zu-hause', 'auswaerts', 'saisonschal', 'geburtstag' ),
		'duelle'          => array( 'ihr-schon-wieder', 'ewige-tabelle', 'auswaerts', 'ausgerechnet', 'spielzeiten', 'trainer' ),
		'geburtstag'      => array( 'kalender', 'saisonschal', 'deine-spiele', 'spielzeiten' ),
		'elfmeter'        => array( 'torjaeger', 'pokal', 'rekorde', 'minute-fuer-minute' ),
		'geburtsorte'     => array( 'gladbacher', 'nationalspieler', 'kamen-und-gingen', 'auswaerts' ),
		'nationalspieler' => array( 'wm-und-em', 'geburtsorte', 'jahrhundertelf', 'gladbacher' ),
		'ausgerechnet'    => array( 'ihr-schon-wieder', 'kamen-und-gingen', 'torjaeger', 'duelle', 'minute-fuer-minute' ),
		'ueber-ecken'     => array( 'gladbacher', 'sammelalbum', 'kamen-und-gingen', 'jahrhundertelf' ),
		'sammelalbum'     => array( 'gladbacher', 'ueber-ecken', 'fotos', 'raetsel', 'jahrhundertelf' ),
		'frauen'          => array( 'die-u23', 'jugend', 'spielzeiten', 'geschichte', 'grosse-abende', 'fotos' ),
		'die-u23'         => array( 'jugend', 'frauen', 'spielzeiten', 'kamen-und-gingen', 'spieler' ),
		'jugend'          => array( 'die-u23', 'frauen', 'juengste-torschuetzen', 'kalender', 'geschichte' ),
		'fotos'           => array( 'sammelalbum', 'gladbacher', 'zu-hause', 'geschichte', 'grosse-abende', 'quiz' ),
		'geschichte'      => array( 'die-ersten-50-jahre', 'fotos', 'gladbacher', 'praesidenten-und-manager', 'spielzeiten', 'jedes-spiel', 'quiz' ),
		'gladbacher'      => array( 'sammelalbum', 'vornamen', 'ueber-ecken', 'torjaeger', 'jahrhundertelf', 'wm-und-em', 'kamen-und-gingen', 'juengste-torschuetzen', 'trainer', 'fotos', 'spieler' ),
		'grosse-abende'   => array( 'pokal', 'geschichte', 'quiz' ),
		'jahrhundertelf'  => array( 'tore-des-monats', 'ueber-ecken', 'gladbacher', 'torjaeger', 'wm-und-em' ),
		'jedes-spiel'     => array( 'wo-stand-gladbach', 'wie-ging-das-aus', 'rekorde', 'zuschauer', 'zu-hause', 'saisonschal', 'deine-spiele', 'minute-fuer-minute' ),
		'juengste-torschuetzen' => array( 'torjaeger', 'gladbacher', 'spielzeiten' ),
		'kamen-und-gingen' => array( 'ausgerechnet', 'ueber-ecken', 'gladbacher', 'geburtsorte', 'transfers', 'wm-und-em', 'spielzeiten' ),
		'minute-fuer-minute' => array( 'wie-ging-das-aus', 'torjaeger', 'ihr-schon-wieder', 'elfmeter', 'juengste-torschuetzen', 'abpfiff' ),
		'pokal'           => array( 'grosse-abende', 'elfmeter', 'rekorde', 'torjaeger' ),
		'praesidenten-und-manager' => array( 'trainer', 'schiedsrichter', 'kamen-und-gingen', 'spielzeiten', 'geschichte' ),
		'quiz'            => array( 'geschichte', 'geburtstag', 'fotos', 'raetsel' ),
		'raetsel'         => array( 'sammelalbum', 'quiz', 'spielzeiten', 'geburtstag' ),
		'rettungsrechner' => array( 'abpfiff', 'ueberraschungen', 'duelle', 'prognose' ),
		'saison'          => array( 'spieler', 'abpfiff', 'spielzeiten', 'spieltag' ),
		'schiedsrichter'  => array( 'trainer', 'ueberraschungen', 'duelle', 'praesidenten-und-manager' ),
		'rekorde'         => array( 'wie-ging-das-aus', 'tore-des-monats', 'ueberraschungen', 'torjaeger', 'grosse-abende', 'spielarchiv' ),
		'saisonschal'     => array( 'spielzeiten', 'jedes-spiel', 'stadionheft' ),
		'spieler'         => array( 'transfers', 'gladbacher', 'torjaeger', 'minute-fuer-minute', 'deine-elf' ),
		'spielzeiten'     => array( 'die-ersten-50-jahre', 'wo-stand-gladbach', 'titelrennen', 'ewige-tabelle', 'geschichte', 'rekorde', 'trainer', 'duelle' ),
		'stadionheft'     => array( 'deine-spiele', 'spieler', 'auswaerts', 'tippspiel' ),
		'tippspiel'       => array( 'stadionheft', 'deine-spiele', 'ueberraschungen', 'raetsel' ),
		'kalender'        => array( 'geburtstag', 'wetter', 'jedes-spiel', 'deine-spiele', 'grosse-abende' ),
		'ewige-tabelle'   => array( 'wo-stand-gladbach', 'titelrennen', 'andere-regeln', 'duelle', 'spielzeiten', 'abpfiff', 'rekorde' ),
		'zuschauer'       => array( 'zu-hause', 'wetter', 'auswaerts', 'anstosszeiten', 'titelrennen', 'jedes-spiel', 'rekorde' ),
		'wie-ging-das-aus' => array( 'minute-fuer-minute', 'ueberraschungen', 'rekorde', 'jedes-spiel', 'abpfiff' ),
		'anstosszeiten'   => array( 'wetter', 'zuschauer', 'auswaerts', 'wo-stand-gladbach', 'jedes-spiel', 'saison', 'kalender' ),
		'orte'            => array( 'die-ersten-50-jahre', 'zu-hause', 'geschichte', 'geburtsorte', 'fotos', 'auswaerts' ),
		'die-ersten-50-jahre' => array( 'spielzeiten', 'orte', 'geschichte', 'ewige-tabelle', 'wo-stand-gladbach' ),
		'auf-dem-papier'  => array( 'ueberraschungen', 'wo-stand-gladbach', 'zu-hause', 'titelrennen', 'duelle', 'spielarchiv' ),
		'wetter'          => array( 'anstosszeiten', 'zuschauer', 'auswaerts', 'rekorde', 'kalender', 'jedes-spiel' ),
		'ihr-schon-wieder' => array( 'ausgerechnet', 'duelle', 'torjaeger', 'minute-fuer-minute', 'elfmeter', 'rekorde' ),
		'saisonvergleich' => array( 'wo-stand-gladbach', 'spielzeiten', 'titelrennen', 'andere-regeln', 'prognose' ),
		'andere-regeln'   => array( 'titelrennen', 'saisonvergleich', 'wo-stand-gladbach', 'ewige-tabelle', 'spielzeiten', 'abpfiff' ),
		'daten'           => array( 'spielarchiv', 'torjaeger', 'spielzeiten', 'gladbacher' ),
		'spielarchiv'     => array( 'daten', 'rekorde', 'jedes-spiel', 'duelle' ),
		'rueckennummern'  => array( 'torjaeger', 'gladbacher', 'sammelalbum', 'praesidenten-und-manager', 'deine-elf', 'vornamen' ),
		'vornamen'        => array( 'rueckennummern', 'gladbacher', 'geburtsorte', 'geburtstag', 'sammelalbum', 'jahrhundertelf' ),
		'wo-stand-gladbach' => array( 'auf-dem-papier', 'saisonvergleich', 'titelrennen', 'spielzeiten', 'jedes-spiel', 'ewige-tabelle', 'abpfiff' ),
		'titelrennen'     => array( 'andere-regeln', 'auf-dem-papier', 'wo-stand-gladbach', 'spielzeiten', 'ewige-tabelle', 'zuschauer', 'abpfiff', 'grosse-abende', 'rekorde' ),
		'torjaeger'       => array( 'elfmeter', 'rueckennummern', 'ihr-schon-wieder', 'tore-des-monats', 'juengste-torschuetzen', 'gladbacher', 'rekorde', 'minute-fuer-minute', 'spieler', 'grosse-abende', 'geschichte' ),
		'tore-des-monats' => array( 'torjaeger', 'jahrhundertelf', 'rekorde', 'grosse-abende', 'minute-fuer-minute' ),
		'trainer'         => array( 'praesidenten-und-manager', 'gladbacher', 'spielzeiten', 'ueberraschungen', 'torjaeger', 'duelle' ),
		'ueberraschungen' => array( 'auf-dem-papier', 'wie-ging-das-aus', 'rekorde', 'schiedsrichter', 'grosse-abende', 'trainer', 'duelle' ),
		'vergleich'       => array( 'spieler', 'transfers', 'torjaeger', 'deine-elf' ),
		'wm-und-em'       => array( 'nationalspieler', 'gladbacher', 'jahrhundertelf', 'grosse-abende', 'kamen-und-gingen' ),
		'zu-hause'        => array( 'zuschauer', 'auswaerts', 'jedes-spiel', 'deine-spiele', 'fotos' ),
		// Auf den Seiten einzelner Spiele
		'spiel'           => array( 'deine-spiele', 'jedes-spiel', 'ueberraschungen', 'spielzeiten' ),
		'vorschau'        => array( 'spieler', 'transfers', 'abpfiff', 'spielzeiten' ),
	);
	$slug  = is_page() ? get_post_field( 'post_name', get_queried_object_id() ) : '';
	$z     = 'saison' === $slug ? dct_zettel_gewaehlt() : null;
	$slug  = $z ? ( $z['tore'] ? 'spiel' : 'vorschau' ) : $slug;
	if ( ! isset( $dazu[ $slug ] ) || ( 'duelle' === $slug && dct_duell_gewaehlt() ) || ( 'spieler' === $slug && dct_spieler_gewaehlt() ) || ( 'gladbacher' === $slug && dct_gladbacher_gewaehlt() ) || ( 'trainer' === $slug && dct_bank_gewaehlt() ) || ( 'schiedsrichter' === $slug && dct_pfeife_gewaehlt() ) || ( 'kalender' === $slug && dct_tage_gewaehlt() ) || ( 'spielzeiten' === $slug && dct_spielzeit_gewaehlt() ) ) {
		return '';
	}
	// Auf der Seite eines Spiels geht es zuerst zum Kader von damals, zu einem anderen Spiel oder zum Rest des Spieltags.
	$wege = array_merge( $z ? dct_zettel_wege( $z ) : array(), array_map( fn( $s ) => array( dct_seite_url( $s ), $texte[ $s ] ), $dazu[ $slug ] ) );
	$html = dct_wege( array_slice( array_filter( $wege, fn( $w ) => $w[0] ), 0, 3 ) );
	return $html ? '<nav class="dazu' . ( in_array( $slug, array( 'zu-hause', 'auswaerts', 'deine-elf', 'fotos', 'geschichte', 'gladbacher', 'jedes-spiel', 'quiz', 'raetsel', 'spielzeiten' ), true ) ? ' dazu--dunkel' : '' ) . '" aria-label="Mehr zum Stöbern">' . $html . '</nav>' : '';
}

/**
 * Unter den Beiträgen: Wer bis hierher gelesen hat, darf spielen und stöbern.
 */
function dct_weiter_ausprobieren( $post ) {
	$kull  = dct_ist_kull( $post );
	$wege  = $kull ? dct_spielzeit_weg( $post ) : array();
	$links = $kull
		? array( 'quiz' => 'Quiz: Kennst du die Kull?', 'spielarchiv' => 'Alle Ligaspiele seit 1965', 'geburtstag' => 'Gladbach an deinem Geburtstag' )
		: ( dct_ist_fans( $post ) ? array( 'auswaerts' => 'Alle Auswärtsfahrten auf der Karte', 'geschichte' => 'Gladbachs Geschichte seit 1900', 'quiz' => 'Quiz: Kennst du die Kull?' ) : array( 'deine-elf' => trim( 'Stell deine Elf ' . dct_elf_gegen() ) . ' auf', 'rettungsrechner' => "Reicht das\u{a0}noch? Selbst rechnen" ) + ( dct_tipp_seite() ? array( 'tippspiel' => 'Tipp das ' . ( dct_elf_gegen() ? 'Spiel ' . dct_elf_gegen() : 'nächste Spiel' ) ) : array( 'raetsel' => 'Rätsel des Tages: Welche Saison?' ) ) );
	if ( count( $wege ) > 1 ) {
		unset( $links['spielarchiv'] ); // Der Spielzettel führt schon ins Archiv.
	}
	foreach ( $links as $slug => $text ) {
		$wege[] = array( dct_seite_url( $slug ), $text );
	}
	return dct_wege( $wege );
}

/** Zeichen des längsten Stücks, das nicht umbrechen darf, zum Beispiel „43 Großchancen“. Danach richtet sich die größte Schrift, in der es noch in eine Zeile passt. */
function dct_wort( $titel ) {
	return max( array_map( fn( $w ) => mb_strlen( str_replace( "\u{2060}", '', $w ) ), preg_split( '/[ \x{00AD}]|[–-](?!\x{2060})/u', dct_zusammen( $titel ) ) ) );
}

/**
 * Ein großer Titel: array( HTML, längstes Stück für dct_wort() ). Steht vorn etwas Kurzes mit Doppelpunkt wie „Gladbachs Abwehr:“, bekommt es
 * eine eigene Zeile, sonst hängt der Doppelpunkt mitten im Satz.
 */
function dct_grosstitel( $post ) {
	$titel = dct_kurztitel( $post );
	if ( ! preg_match( '/^([^:]{3,18}:) (.{12,})$/u', $titel, $m ) ) {
		return array( esc_html( $titel ), dct_wort( $titel ) );
	}
	$vorn = str_replace( ' ', "\u{a0}", $m[1] );
	return array( '<span class="titelteil">' . esc_html( $vorn ) . '</span> <span class="titelteil">' . esc_html( $m[2] ) . '</span>', max( dct_wort( $vorn ), dct_wort( $m[2] ) ) );
}

/**
 * Kachel für eine Geschichte: Foto, Jahr, Titel.
 */
function dct_kachel( $post, $gross = false, $ebene = 'h3', $form = 'mittel', $eilig = false ) {
	$bild = dct_bild( $post, $gross ? 'gross' : $form, $eilig );
	$jahr = dct_jahr( $post );
	?>
	<article class="kachel<?php echo $gross ? ' kachel--gross' : ''; ?>">
		<div class="kachel__bild"><?php echo $bild; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></div>
		<div class="kachel__text">
			<?php if ( '' !== $jahr && ! str_contains( $bild, '>' . $jahr . '</span>' ) ) : // Steht das Jahr schon groß auf der Fläche, dann nicht noch einmal. ?><p class="kachel__jahr"><?php echo esc_html( $gross ? $jahr : dct_jahr_genau( $post ) ); ?></p><?php endif; ?>
			<<?php echo $ebene; // phpcs:ignore ?>><a href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php echo esc_html( dct_kurztitel( $post ) ); ?></a></<?php echo $ebene; // phpcs:ignore ?>>
			<p class="kachel__vor"><?php echo esc_html( dct_kurztext( $post ) ); ?></p>
			<?php echo dct_kachel_bildzeile( $post ); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
		</div>
	</article>
	<?php
}

/**
 * Bis zu drei Beiträge der Rubrik „Fans“ als Kacheln, unter dem Schal.
 */
function dct_fans_reihe( $liste, $kopf, $id ) {
	echo '<section class="fans" aria-labelledby="' . esc_attr( $id ) . '">' . $kopf . '<div class="fans__reihe" style="--n:' . count( $liste ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput -- in dct_schal() escaped
	foreach ( array_values( $liste ) as $i => $p ) {
		dct_kachel( $p, false, 'h3', 1 === count( $liste ) ? 'gross' : ( $i && ! ( $i % 2 && $i === count( $liste ) - 1 ) ? 'halb' : 'halb-breit' ) );
	}
	echo '</div>';
	dct_fotozeile( $liste );
	echo '</section>';
}

/**
 * Zwei Geschichten aus demselben Jahr bekommen den Monat dazu.
 */
function dct_jahr_genau( $post ) {
	static $oft = null;
	$oft  ??= array_count_values( array_filter( array_map( 'dct_jahr', dct_kull_geschichten() ) ) );
	$jahr   = dct_jahr( $post );
	return ( $oft[ $jahr ] ?? 0 ) > 1 && preg_match( "/^$jahr-\d\d-\d\d$/", dct_feld( $post, 'tag' ) ) ? wp_date( 'F', strtotime( dct_feld( $post, 'tag' ) . ' 12:00 UTC' ) ) . ' ' . $jahr : $jahr;
}

/**
 * Was das Foto zeigt.
 */
function dct_kachel_bildzeile( $post, $klasse = 'kachel__bildzeile' ) {
	$foto = dct_foto( $post );
	$text = $foto ? trim( dct_im_bild( $foto[0] ) ) : '';
	return $text !== '' ? '<p class="' . esc_attr( $klasse ) . '">' . rtrim( $text, '.' ) . '</p>' : '';
}

/**
 * Zeitstrahl durch die Geschichten, das älteste Jahr zuerst.
 */
function dct_zeitstrahl( $aktuell = 0 ) {
	$liste = array_reverse( dct_kull_geschichten() );
	if ( count( $liste ) < 3 ) {
		return;
	}
	$jahre = array_map( 'dct_jahr', $liste );
	$oft   = array_count_values( $jahre );
	?>
	<nav class="strahl" aria-label="Geschichten nach Jahren">
		<ol style="--n:<?php echo count( $liste ); ?>">
			<?php
			foreach ( $liste as $i => $g ) :
				// Zwei Geschichten aus demselben Jahr unterscheidet der Monat. Große Sprünge sind gestrichelt.
				$monat = $oft[ $jahre[ $i ] ] > 1 ? DCT_MONATE_KURZ[ dct_monat( $g ) ] : '';
				$weit  = (int) ( $jahre[ $i + 1 ] ?? 0 ) - (int) $jahre[ $i ] > 15;
				?>
				<li<?php echo $weit ? ' class="ist-weit"' : ''; ?>><a href="<?php echo esc_url( get_permalink( $g ) ); ?>"<?php echo $aktuell === $g->ID ? ' aria-current="page"' : ''; ?> title="<?php echo esc_attr( dct_kurztitel( $g ) ); ?>"><span><?php echo esc_html( $jahre[ $i ] ); ?></span><?php echo $monat !== '' ? ' <small>' . esc_html( $monat ) . '</small>' : ''; ?><i class="screen-reader-text"> <?php echo esc_html( dct_kurztitel( $g ) ); ?></i></a></li>
			<?php endforeach; ?>
		</ol>
	</nav>
	<?php
}

/**
 * Was die Fotos eines Abschnitts zeigen und von wem sie sind. Ausführlich steht es auf der Seite „Bildnachweise“.
 */
function dct_fotozeile( $beitraege ) {
	dct_fotozeile_zu( array_map( fn( $p ) => dct_foto( $p )[0] ?? 0, $beitraege ) );
}

/** Dasselbe für einzelne Fotos aus der Mediathek oder dem Fotolager. Mit $alle kommen die gesammelten der Startseite dazu. */
function dct_fotozeile_zu( $fotos, $alle = false ) {
	static $start = array();
	// Auf der Startseite stehen die Nachweise aller Abschnitte einmal ganz unten.
	if ( is_front_page() && ! $alle ) {
		$start = array_merge( $start, $fotos );
		return;
	}
	$fotos = $alle ? array_unique( array_merge( $start, $fotos ) ) : $fotos;
	$namen = array();
	foreach ( array_filter( $fotos ) as $id ) {
		$von     = preg_replace( '/^Foto:\s*/u', '', dct_nachweis( $id, false ) );
		$was     = rtrim( dct_foto_inhalt( $id ), '.' );
		$namen[] = $was !== '' ? esc_html( $was ) . ' (' . $von . ')' : $von;
	}
	$namen = array_unique( array_filter( $namen ) );
	$seite = dct_seite( 'bildnachweise' );
	if ( ! $namen ) {
		return;
	}
	$alle = implode( '; ', $namen ) . ( $seite ? '. <a href="' . esc_url( get_permalink( $seite ) ) . '">Alle' . "\u{a0}" . 'Bildnachweise</a>' : '' );
	// Mehrere Nachweise würden auf dem Handy den halben Bildschirm füllen, deshalb zum Aufklappen.
	echo count( $namen ) > 1 ? '<details class="bildtext bildtext--auf"><summary>Bildnachweise</summary><p>' . $alle . '</p></details>' : '<p class="bildtext">Foto: ' . $alle . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- dct_nachweis() escaped
}

/**
 * Newsletter-Formular, aber nur, wenn der Versand eingerichtet ist.
 */
function dct_newsletter_bereit() {
	return function_exists( 'dcw_nl_bereit' ) && dcw_nl_bereit();
}

/* ---------- Marke und Menüs ---------- */

/**
 * Kopfzeile. Auf dem Handy steckt das Menü hinter einem Knopf, ganz ohne Skript.
 */
function dct_kopf() {
	$zu    = dct_geschlossen();
	$eigen = ! $zu && has_nav_menu( 'haupt' ) ? wp_nav_menu( array( 'theme_location' => 'haupt', 'container' => false, 'depth' => 1, 'items_wrap' => '%3$s', 'echo' => false ) ) : '';
	$links = $zu ? '' : ( $eigen ? $eigen : dct_menue_breit() );
	$live  = $zu ? '' : dct_kopf_live();
	$weg   = $links && ! $eigen && ! $live ? dct_hauptwege()['archiv']['archiv'] ?? null : null;
	?>
	<header class="kopf">
		<div class="kopf__innen<?php echo ( $live ? ' hat-live' : '' ) . ( substr_count( $links, '<li' ) > 6 ? ' ist-voll' : '' ); ?>">
			<?php if ( has_custom_logo() ) : ?>
				<?php the_custom_logo(); ?>
			<?php else : ?>
				<a class="marke" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php bloginfo( 'name' ); ?><?php if ( is_front_page() ) : ?><span class="marke__zusatz">Der unabhängige Gladbach-Blog</span><?php endif; ?></a>
			<?php endif; ?>
			<?php echo $live; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?>
			<?php if ( $weg ) : // Auf dem Handy der kurze Weg zum Nachschlagen, breiter steht das Archiv in der Leiste. ?>
				<a class="kopf__archiv" href="<?php echo esc_url( $weg[0] ); ?>"<?php echo $weg[2] ? ' aria-current="' . esc_attr( $weg[2] ) . '"' : ''; ?>><?php echo esc_html( $weg[1] ); ?></a>
			<?php endif; ?>
			<?php if ( $links ) : ?>
				<nav class="kopf__breit" aria-label="Hauptmenü"><ul><?php echo $links; // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></ul></nav>
			<?php endif; ?>
			<?php if ( ! $zu ) : ?>
			<details class="menue">
				<summary><span class="nur-schmal">Menü</span><span class="nur-offen">Schließen</span><span class="nur-breit">Suche</span></summary>
				<div class="menue__inhalt">
					<?php if ( $links ) : ?><nav aria-label="Menü"><?php echo $eigen ? '<ul>' . $eigen . '</ul>' : dct_menue_schmal(); // phpcs:ignore WordPress.Security.EscapeOutput -- in der Funktion escaped ?></nav><?php endif; ?>
					<?php get_search_form(); ?>
				</div>
			</details>
			<?php endif; ?>
		</div>
	</header>
	<?php
}

/**
 * Wohin es geht, in drei Gruppen: was gerade los ist, das Archiv und der Blog selbst. Je Eintrag Adresse, Name und ob er gerade offen ist.
 */
function dct_hauptwege() {
	$rubrik = function ( $slug, $name ) {
		$kat = dct_kategorie( $slug );
		return ! dct_rubrik_voll( $kat ) ? null : array( get_category_link( $kat ), $name, is_category( $kat->term_id ) || ( is_singular( 'post' ) && has_category( $slug, get_queried_object_id() ) ) ? 'page' : '' );
	};
	$seite  = function ( $slug, $name, $drin = false ) {
		$url = dct_seite_url( $slug );
		return ! $url ? null : array( $url, $name, is_page( $slug ) ? 'page' : ( $drin ? 'true' : '' ) );
	};
	$archiv = dct_stoebern_seite();
	$slug   = $archiv ? $archiv->post_name : 'archiv';
	return array(
		'aktuell' => array_filter( array(
			'datencheck' => $rubrik( 'datencheck', 'Datenchecks' ),
			'vorbericht' => $rubrik( 'vorbericht', 'Vorberichte' ),
			'gegner'     => $rubrik( 'gegner', 'Gegner' ),
			'transfers'  => $seite( 'transfers', 'Transfers' ),
			'saison'     => $seite( 'saison', 'Saison', ( dct_im_regal( 'saison' ) && ! is_page( 'transfers' ) ) || is_page( 'tippspiel' ) ),
			'spieler'    => dct_spieler_daten()['spieler'] ? $seite( 'spieler', 'Kader' ) : null,
			'tippspiel'  => $seite( 'tippspiel', 'Tippspiel' ),
			'fans'       => $rubrik( 'fans', 'Fans' ),
		) ),
		'archiv'  => array_filter( array(
			'kull'        => $rubrik( 'kull', 'Aus der Kull' ),
			'gladbacher'  => $seite( 'gladbacher', 'Gladbacher' ),
			'jedes-spiel' => $seite( 'jedes-spiel', 'Jedes Spiel' ),
			'spielzeiten' => $seite( 'spielzeiten', 'Spielzeiten' ),
			'trainer'     => $seite( 'trainer', 'Trainer' ),
			'archiv'      => $seite( $slug, 'Archiv', dct_im_regal( 'archiv', 'raten' ) && ! is_page( 'tippspiel' ) ),
		) ),
		'blog'    => array_filter( array( 'ueber' => $seite( 'ueber', 'Über den Blog' ) ) ),
	);
}

/** Eine Gruppe daraus als Menüpunkte. */
function dct_menuepunkte( $wege, $klassen = array() ) {
	$html = '';
	foreach ( $wege as $slug => $w ) {
		$html .= '<li' . ( isset( $klassen[ $slug ] ) ? ' class="' . esc_attr( $klassen[ $slug ] ) . '"' : '' ) . '><a href="' . esc_url( $w[0] ) . '"' . ( $w[2] ? ' aria-current="' . esc_attr( $w[2] ) . '"' : '' ) . '>' . esc_html( $w[1] ) . '</a></li>';
	}
	return $html;
}

/** Die Punkte in der breiten Kopfzeile: links, was gerade los ist, hinter dem Strich das Archiv. */
function dct_menue_breit() {
	$w      = dct_hauptwege();
	$archiv = array_intersect_key( $w['archiv'], array( 'kull' => 1, 'archiv' => 1 ) );
	$aktuell = array_diff_key( $w['aktuell'], array( 'spieler' => 1, 'tippspiel' => 1 ) );
	return dct_menuepunkte( $aktuell, array( 'fans' => 'ist-weit', 'gegner' => 'ist-eng' ) ) . dct_menuepunkte( $archiv, array( array_key_first( $archiv ) ?? '' => 'ist-neben' ) );
}

/** Dasselbe hinter dem Menüknopf auf dem Handy, dort mit mehr Zielen und einer Überschrift je Gruppe. */
function dct_menue_schmal() {
	$html = '';
	foreach ( dct_hauptwege() as $gruppe => $wege ) {
		$punkte = ( 'blog' === $gruppe && ! is_front_page() ? '<li><a href="' . esc_url( home_url( '/' ) ) . '">Startseite</a></li>' : '' ) . dct_menuepunkte( $wege );
		$name   = array( 'aktuell' => 'Aktuell', 'archiv' => 'Das Gladbach-Archiv' )[ $gruppe ] ?? '';
		$html  .= $punkte ? '<div class="menue__gruppe menue__gruppe--' . $gruppe . '">' . ( $name ? '<p id="menue-' . $gruppe . '">' . esc_html( $name ) . '</p>' : '' ) . '<ul' . ( $name ? ' aria-labelledby="menue-' . $gruppe . '"' : '' ) . '>' . $punkte . '</ul></div>' : '';
	}
	return $html;
}

/**
 * Die Seiten zum Ausprobieren und Nachschlagen, für die Fußzeile.
 */
function dct_extralinks() {
	if ( dct_geschlossen() ) {
		return '';
	}
	$html = '';
	foreach ( dct_werkzeuge() as $w ) {
		if ( in_array( $w['slug'], array( 'prognose', 'spieltag', 'deine-elf', 'raetsel', 'quiz' ), true ) ) {
			$html .= '<li><a href="' . esc_url( $w['url'] ) . '"' . ( is_page( $w['id'] ) ? ' aria-current="page"' : '' ) . '>' . esc_html( $w['name'] ) . '</a></li>';
		}
	}
	return $html . ( dct_saison() ? '<li><a href="' . esc_url( preg_replace( '/^https?:/', 'webcal:', dct_kalender_url() ), array( 'webcal' ) ) . '">Spielplan-Abo</a></li>' : '' ) . '<li><a href="' . esc_url( get_feed_link() ) . '">RSS-Feed</a></li>';
}

/**
 * Knopf zum Teilen. Das Skript zeigt ihn, wenn das Gerät es kann.
 */
function dct_teilen() {
	return '<p class="teilen"><button type="button" hidden>Beitrag teilen</button> <span role="status"></span></p>';
}

/**
 * Pflichtlinks für die Fußzeile, falls kein Fußzeilen-Menü angelegt ist.
 */
function dct_pflichtlinks() {
	$html = '';
	foreach ( array( 'impressum' => 'Impressum', 'datenschutz' => 'Datenschutz' ) + ( dct_geschlossen() ? array() : array( 'bildnachweise' => 'Bildnachweise' ) ) as $slug => $name ) {
		$seite = dct_seite( $slug );
		if ( $seite && 'publish' === get_post_status( $seite ) ) {
			$html .= '<li><a href="' . esc_url( get_permalink( $seite ) ) . '">' . esc_html( $name ) . '</a></li>';
		}
	}
	if ( function_exists( 'dcw_einwilligung_link' ) ) {
		$html .= '<li>' . dcw_einwilligung_link() . '</li>';
	}
	return $html;
}

/* ---------- Kommentare ---------- */

/**
 * Ein Kommentar: Name, Zeit, Text und der Link zum Antworten. Das schließende </li> setzt WordPress selbst, damit die Antworten hineinpassen.
 *
 * @param WP_Comment $kommentar Der Kommentar.
 * @param array      $args      Angaben aus wp_list_comments().
 * @param int        $tiefe     Wie tief die Antwort steckt.
 */
function dct_kommentar( $kommentar, $args, $tiefe ) {
	$vom     = $kommentar->user_id && (int) get_post_field( 'post_author', $kommentar->comment_post_ID ) === (int) $kommentar->user_id;
	$wartet  = '0' === $kommentar->comment_approved;
	// Auf einen Kommentar, der noch wartet, lässt WordPress keine Antwort zu.
	$antwort = $wartet ? '' : get_comment_reply_link( array_merge( $args, array(
		'add_below'     => 'kommentar',
		'depth'         => $tiefe,
		'max_depth'     => $args['max_depth'],
		'reply_text'    => 'Antworten',
		'reply_to_text' => '%s antworten',
	) ), $kommentar );
	printf(
		'<li id="comment-%1$d" class="kommentar%2$s"><article id="kommentar-%1$d" class="kommentar__blatt"><p class="kommentar__kopf"><b>%3$s</b>%4$s <a href="%5$s"><time datetime="%6$s">%7$s</time></a></p>',
		(int) $kommentar->comment_ID,
		$vom ? ' kommentar--blog' : '',
		esc_html( get_comment_author( $kommentar ) ),
		$vom ? ' <span class="kommentar__blog">Blog</span>' : '',
		esc_url( get_comment_link( $kommentar ) ),
		esc_attr( get_comment_date( 'c', $kommentar ) ),
		esc_html( get_comment_date( 'j. F Y, H:i', $kommentar ) . "\u{a0}Uhr" )
	);
	echo $wartet ? '<p class="kommentar__wartet">Dein Kommentar ist da. Er erscheint für alle, sobald wir ihn gelesen haben.</p>' : '';
	comment_text( $kommentar );
	echo $antwort ? '<p class="kommentar__antwort">' . $antwort . '</p>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- fertiger Link von WordPress
	echo '</article>';
}

/**
 * Link zum Nachbarn beim Blättern, $d ist -1 für zurück und 1 für weiter. Die Richtung zeigt sonst nur ein Pfeil, vorgelesen steht sie vor dem Namen.
 */
function dct_blatt_link( $d, $url = '', $name = '' ) {
	return $url ? '<a class="' . ( $d < 0 ? 'zurueck' : 'weiter' ) . '" href="' . esc_url( $url ) . '" rel="' . ( $d < 0 ? 'prev' : 'next' ) . '"><span class="screen-reader-text">' . ( $d < 0 ? 'Zurück: ' : 'Weiter: ' ) . '</span>' . esc_html( $name ) . '</a>' : '<span></span>';
}
