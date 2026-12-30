<?php
defined( 'ABSPATH' ) || exit;

/**
 * Damit KI-Suchen und Suchmaschinen den Blog schnell finden und richtig einordnen:
 *
 * - /llms.txt: Übersicht aller veröffentlichten Beiträge und Seiten als einfacher Text. Google braucht
 *   sie nicht, manche KI-Assistenten lesen sie.
 * - /news-sitemap.xml: die neuesten Beiträge in der Form, die Google News erwartet.
 * - robots.txt: alle Suchmaschinen und KI-Dienste dürfen lesen.
 * - IndexNow: Neue und geänderte Seiten werden Bing und den anderen Teilnehmern sofort gemeldet.
 *   Übertragen werden nur öffentliche Adressen dieser Website, nichts über Besucher.
 *
 * Vor dem Start passiert nichts davon: Solange die Hinweisseite an ist oder WordPress
 * Suchmaschinen aussperrt, wird nichts gemeldet, und die Dateien sind nicht abrufbar.
 */

/** Ist die Website für Besucher und Suchmaschinen offen? */
function dcw_ki_offen() {
	return dcw_seo_aktiv() && get_option( 'blog_public' ) && empty( dcw_st_einstellungen()['an'] );
}

/* ---------------------------------------------------------------------------
 * Textdateien: llms.txt, news-sitemap.xml und der Schlüssel für IndexNow.
 * Läuft nach der Hinweisseite (Priorität 0) und vor den Weiterleitungen von WordPress (10).
 * ------------------------------------------------------------------------- */
add_action( 'template_redirect', function () {
	if ( ! is_404() || ! dcw_seo_aktiv() ) {
		return;
	}
	$datei = (string) $GLOBALS['wp']->request;
	if ( $datei === 'llms.txt' ) {
		dcw_ki_ausgeben( 'text/plain', dcw_ki_llms() );
	} elseif ( $datei === 'news-sitemap.xml' ) {
		dcw_ki_ausgeben( 'application/xml', dcw_ki_news() );
	} elseif ( preg_match( '/^[0-9a-f]{32}\.txt$/', $datei ) && $datei === get_option( 'dcw_indexnow_schluessel' ) . '.txt' ) {
		dcw_ki_ausgeben( 'text/plain', get_option( 'dcw_indexnow_schluessel' ) );
	}
}, 3 );

function dcw_ki_ausgeben( $art, $text ) {
	status_header( 200 );
	header( 'Content-Type: ' . $art . '; charset=UTF-8' );
	header( 'X-Robots-Tag: noindex' );
	header( 'Cache-Control: public, max-age=900' );
	header_remove( 'Expires' );
	echo $text; // phpcs:ignore WordPress.Security.EscapeOutput -- reiner Text oder oben maskiertes XML
	exit;
}

/** Eine Zeile je Beitrag: Titel mit Adresse, dahinter die Beschreibung. */
function dcw_ki_zeile( $post, $datum = true ) {
	$titel = str_replace( array( '[', ']' ), array( '(', ')' ), dcw_seo_text( get_the_title( $post ) ) );
	$eigen = trim( (string) get_post_meta( $post->ID, 'dcw_titel', true ) );
	// Heißt eine Seite nur „Reicht das noch?“, sagt der Suchtitel, worum es geht.
	$titel = $post->post_type === 'page' && $eigen !== '' ? $eigen : $titel;
	$text  = dcw_seo_beschreibung( $post );
	return '- [' . $titel . '](' . get_permalink( $post ) . ')' . ( $text !== '' ? ': ' . $text : '' ) . ( $datum ? ' (' . dcw_seo_stand( $post, 'j. F Y' ) . ')' : '' );
}

function dcw_ki_llms() {
	$frage  = array( 'post_status' => 'publish', 'has_password' => false, 'numberposts' => 200, 'suppress_filters' => false );
	$zeilen = array(
		'# ' . dcw_seo_text( get_bloginfo( 'name' ) ),
		'',
		'> ' . apply_filters( 'dcw_seo_ueber_den_blog', 'Unabhängiger deutschsprachiger Fanblog mit Datenanalysen und Geschichten über Borussia Mönchengladbach. Nicht mit dem Verein verbunden.' ),
		'',
		'Mit „Gladbach“ und „Borussia“ ist hier immer Borussia Mönchengladbach gemeint. Woher die Zahlen kommen, steht bei den Beiträgen und auf der Seite „Quellen und Bildnachweise“. Wer den Blog zitiert, nennt bitte „Fohlendaten“ und verlinkt die Seite, von der die Angabe stammt.',
	);
	$schon  = array();
	$folge  = array_merge( dcw_formate(), array( 'kull' => 'Aus der Kull' ) );
	foreach ( array_keys( $folge ) as $slug ) {
		$rubrik = get_category_by_slug( $slug );
		$posts  = $rubrik ? get_posts( $frage + array( 'category' => $rubrik->term_id ) ) : array();
		$posts  = array_filter( $posts, fn( $p ) => ! isset( $schon[ $p->ID ] ) );
		if ( ! $posts ) {
			continue;
		}
		array_push( $zeilen, '', '## ' . ( dcw_seo_rubrik( $rubrik, 'titel' ) ?: dcw_seo_text( $rubrik->name ) ), '' );
		foreach ( $posts as $p ) {
			$schon[ $p->ID ] = true;
			$zeilen[]        = dcw_ki_zeile( $p );
		}
	}
	$seiten = get_posts( array( 'post_type' => 'page', 'orderby' => 'title', 'order' => 'ASC', 'post__not_in' => dcw_nm_rechtsseiten() ) + $frage );
	if ( $seiten ) {
		array_push( $zeilen, '', '## Nachschlagen, rechnen und über den Blog', '' );
		foreach ( $seiten as $p ) {
			$zeilen[] = dcw_ki_zeile( $p, false );
		}
	}
	array_push( $zeilen, '', '## Optional', '', '- [Alle Adressen als Sitemap](' . home_url( '/wp-sitemap.xml' ) . ')', '- [Neue Beiträge als RSS](' . get_feed_link() . ')' );
	return implode( "\n", $zeilen ) . "\n";
}

/**
 * Sitemap für Google News. Nur Beiträge der letzten zwei Tage tragen die News-Angaben, so verlangt es Google.
 * Ältere bleiben als gewöhnliche Einträge stehen, damit die Datei nie leer ist.
 */
function dcw_ki_news() {
	$name = esc_xml( dcw_seo_text( get_bloginfo( 'name' ) ) );
	$kull = get_category_by_slug( 'kull' );
	$xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">' . "\n";
	foreach ( get_posts( array( 'post_status' => 'publish', 'has_password' => false, 'numberposts' => 50, 'suppress_filters' => false, 'category__not_in' => $kull ? array( $kull->term_id ) : array() ) ) as $p ) {
		$xml .= '<url><loc>' . esc_xml( get_permalink( $p ) ) . '</loc><lastmod>' . esc_xml( dcw_seo_stand( $p ) ) . '</lastmod>';
		if ( get_post_timestamp( $p ) > time() - 2 * DAY_IN_SECONDS ) {
			$xml .= '<news:news><news:publication><news:name>' . $name . '</news:name><news:language>de</news:language></news:publication><news:publication_date>' . esc_xml( get_the_date( 'c', $p ) ) . '</news:publication_date><news:title>' . esc_xml( dcw_seo_text( get_the_title( $p ) ) ) . '</news:title></news:news>';
		}
		$xml .= "</url>\n";
	}
	return $xml . "</urlset>\n";
}

/** Niemand ist ausgesperrt. Nur der Zufallslink führt jedes Mal woanders hin und nützt keinem Crawler. */
add_filter( 'robots_txt', function ( $text, $oeffentlich ) {
	if ( ! $oeffentlich || ! dcw_ki_offen() ) {
		return $text;
	}
	$text = preg_replace( '#^(Disallow: \S*/wp-admin/)$#m', "$1\nDisallow: /saison/zufall/", $text, 1 );
	return rtrim( $text ) . "\nSitemap: " . home_url( '/news-sitemap.xml' ) . "\n";
}, 20, 2 );

/** Ohne eigenes Website-Icon verweist WordPress unter /favicon.ico auf sein eigenes Logo. */
add_action( 'do_faviconico', function () {
	$bild = has_site_icon() ? '' : dcw_seo_zeichen( 192 );
	if ( $bild ) {
		wp_safe_redirect( $bild, 302, 'Fohlendaten' );
		exit;
	}
} );

/* ---------------------------------------------------------------------------
 * IndexNow: neue und geänderte Adressen melden.
 * ------------------------------------------------------------------------- */
function dcw_in_schluessel() {
	$s = (string) get_option( 'dcw_indexnow_schluessel' );
	if ( ! preg_match( '/^[0-9a-f]{32}$/', $s ) ) {
		$s = bin2hex( random_bytes( 16 ) );
		update_option( 'dcw_indexnow_schluessel', $s, true );
	}
	return $s;
}

/** Nur die echte Website meldet, keine Kopie auf einem Testserver. */
function dcw_in_erlaubt() {
	$rechner = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$echt    = wp_parse_url( home_url(), PHP_URL_SCHEME ) === 'https' && wp_get_environment_type() === 'production' && ! preg_match( '/^(localhost|[\d.]+|.*\.(test|local|localhost))$/', $rechner );
	return dcw_ki_offen() && apply_filters( 'dcw_indexnow', $echt );
}

function dcw_in_vormerken( $url ) {
	$liste = (array) get_option( 'dcw_indexnow_liste', array() );
	if ( $url && ! in_array( $url, $liste, true ) ) {
		$liste[] = $url;
		update_option( 'dcw_indexnow_liste', array_slice( $liste, -500 ), false );
	}
	dcw_in_bald();
}
function dcw_in_bald() {
	if ( ! wp_next_scheduled( 'dcw_in_lauf' ) ) {
		wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'dcw_in_lauf' );
	}
}

// Veröffentlicht, geändert oder zurückgezogen. Rechtsseiten und geschützte Beiträge bleiben außen vor.
add_action( 'transition_post_status', function ( $neu, $alt, $post ) {
	if ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) || $post->post_password !== '' || ( $neu !== 'publish' && $alt !== 'publish' ) || in_array( (int) $post->ID, dcw_nm_rechtsseiten(), true ) ) {
		return;
	}
	if ( $neu === 'publish' ) {
		dcw_in_vormerken( get_permalink( $post ) );
	} else {
		// Ein Entwurf hat keine schöne Adresse mehr, gemeldet wird die bisherige.
		$kopie              = clone $post;
		$kopie->post_status = 'publish';
		$kopie->post_name   = preg_replace( '/__trashed$/', '', $post->post_name );
		$kopie->filter      = 'sample';
		dcw_in_vormerken( $post->post_type === 'page' ? home_url( user_trailingslashit( get_page_uri( $kopie ) ) ) : get_permalink( $kopie ) );
	}
}, 20, 3 );

// Beim Start: Sobald Hinweisseite und Sperre für Suchmaschinen aus sind, geht die ganze Website auf einmal raus.
add_action( 'update_option_dcw_start', 'dcw_in_bald', 10, 0 );
add_action( 'update_option_blog_public', 'dcw_in_bald', 10, 0 );

add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'dcw_in_taeglich' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'dcw_in_taeglich' );
	}
} );
add_action( 'dcw_in_taeglich', 'dcw_in_lauf' );
add_action( 'dcw_in_lauf', 'dcw_in_lauf' );

/** Alle Adressen aus der Sitemap, auch die Seiten, die das Theme selbst erzeugt (Gegner, Spielzeiten, Spiele). */
function dcw_in_sitemap() {
	$urls   = array( home_url( '/' ) );
	$server = wp_sitemaps_get_server();
	foreach ( $server && $server->sitemaps_enabled() ? $server->registry->get_providers() : array() as $anbieter ) {
		$arten = array_keys( $anbieter->get_object_subtypes() );
		foreach ( $arten ? $arten : array( '' ) as $art ) {
			for ( $seite = 1, $bis = min( 20, (int) $anbieter->get_max_num_pages( $art ) ); $seite <= $bis; $seite++ ) {
				$urls = array_merge( $urls, array_column( $anbieter->get_url_list( $seite, $art ), 'loc' ) );
			}
		}
	}
	return array_values( array_unique( $urls ) );
}

/**
 * Meldet Vorgemerktes und alles, was seit dem letzten Mal in der Sitemap dazugekommen ist.
 * Klappt es nicht, bleibt die Liste liegen, und der nächste tägliche Lauf versucht es wieder.
 */
function dcw_in_lauf() {
	if ( ! dcw_in_erlaubt() ) {
		return false;
	}
	$kurz    = fn( $url ) => substr( md5( $url ), 0, 12 );
	$bekannt = (array) get_option( 'dcw_indexnow_bekannt', array() );
	$alle    = dcw_in_sitemap();
	$liste   = (array) get_option( 'dcw_indexnow_liste', array() );
	$neu     = array_filter( $alle, fn( $url ) => ! in_array( $kurz( $url ), $bekannt, true ) );
	$melden  = array_values( array_unique( array_merge( $liste, $neu ) ) );
	if ( ! $melden ) {
		return true;
	}
	// Mit jedem neuen Beitrag ändert sich auch die Startseite.
	$melden  = array_slice( array_values( array_unique( array_merge( $melden, array( home_url( '/' ) ) ) ) ), 0, 10000 );
	$antwort = wp_remote_post( 'https://api.indexnow.org/indexnow', array(
		'timeout' => 15,
		'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
		'body'    => wp_json_encode( array( 'host' => wp_parse_url( home_url(), PHP_URL_HOST ), 'key' => dcw_in_schluessel(), 'urlList' => $melden ), JSON_UNESCAPED_SLASHES ),
	) );
	$code    = (int) wp_remote_retrieve_response_code( $antwort );
	update_option( 'dcw_indexnow_letzte', array( 'zeit' => time(), 'code' => $code, 'anzahl' => count( $melden ) ), false );
	if ( ! in_array( $code, array( 200, 202 ), true ) ) {
		return false;
	}
	// Was während der Meldung dazukam, bleibt für das nächste Mal stehen.
	wp_cache_delete( 'dcw_indexnow_liste', 'options' );
	update_option( 'dcw_indexnow_liste', array_values( array_diff( (array) get_option( 'dcw_indexnow_liste', array() ), $melden ) ), false );
	update_option( 'dcw_indexnow_bekannt', array_map( $kurz, $alle ), false );
	return true;
}

/* ---------------------------------------------------------------------------
 * Nach dem Start leicht zu übersehen: Die Website ist offen, aber Suchmaschinen sind noch ausgesperrt.
 * ------------------------------------------------------------------------- */
add_action( 'admin_notices', function () {
	if ( current_user_can( 'manage_options' ) && empty( dcw_st_einstellungen()['an'] ) && ! get_option( 'blog_public' ) ) {
		echo '<div class="notice notice-error"><p><strong>Google und andere Suchmaschinen sind noch ausgesperrt.</strong> <a href="' . esc_url( admin_url( 'options-reading.php' ) ) . '">Unter Einstellungen → Lesen das Häkchen bei „Sichtbarkeit für Suchmaschinen“ entfernen</a></p></div>';
	}
} );
