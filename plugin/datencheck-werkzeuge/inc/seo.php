<?php
defined( 'ABSPATH' ) || exit;

/**
 * SEO-Grundlagen ohne fremdes Plugin: Titel und Beschreibung für Suchmaschinen,
 * Social-Vorschau (Open Graph, X/Twitter) und strukturierte Daten. Die Sitemap
 * erzeugt WordPress selbst unter /wp-sitemap.xml. Was KI-Suchen und die schnelle
 * Meldung neuer Seiten betrifft, steht in inc/ki.php.
 *
 * Ist Yoast SEO oder Rank Math aktiv, hält sich dieser Teil zurück.
 */
function dcw_seo_aktiv() {
	return ! defined( 'WPSEO_VERSION' ) && ! class_exists( 'RankMath' ) && apply_filters( 'dcw_seo_aktiv', true );
}

add_action( 'init', function () {
	foreach ( array( 'post', 'page' ) as $typ ) {
		foreach ( array( 'dcw_titel' => 'sanitize_text_field', 'dcw_beschreibung' => 'sanitize_textarea_field' ) as $feld => $sauber ) {
			register_post_meta( $typ, $feld, array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => $sauber,
				'auth_callback'     => function ( $erlaubt, $schluessel, $objekt_id ) {
					return current_user_can( 'edit_post', $objekt_id );
				},
			) );
		}
	}
} );

add_action( 'add_meta_boxes', function () {
	foreach ( array( 'post', 'page' ) as $typ ) {
		add_meta_box( 'dcw-seo', 'Titel und Beschreibung für Google', 'dcw_seo_box', $typ, 'side' );
	}
} );

function dcw_seo_box( $post ) {
	wp_nonce_field( 'dcw_seo', 'dcw_seo_nonce' );
	$titel = get_post_meta( $post->ID, 'dcw_titel', true );
	$wert  = get_post_meta( $post->ID, 'dcw_beschreibung', true );
	echo '<p><label for="dcw-titel">Titel in den Suchergebnissen</label><input type="text" id="dcw-titel" name="dcw_titel" value="' . esc_attr( $titel ) . '" style="width:100%" maxlength="120"></p>';
	echo '<p class="description">Höchstens 60 Zeichen, mit den Wörtern, nach denen Leute suchen. Leer gilt die Überschrift. Auf der Seite selbst ändert sich nichts.</p>';
	echo '<p><label for="dcw-beschreibung">Beschreibung</label><textarea id="dcw-beschreibung" name="dcw_beschreibung" rows="4" style="width:100%" maxlength="300">' . esc_textarea( $wert ) . '</textarea></p>';
	echo '<p class="description">Ideal sind 120 bis 155 Zeichen, sie erscheint auch bei geteilten Links. Leer gelassen wird der Auszug verwendet.</p>';
}

add_action( 'save_post', function ( $post_id ) {
	if ( ! isset( $_POST['dcw_seo_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['dcw_seo_nonce'] ) ), 'dcw_seo' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$titel = isset( $_POST['dcw_titel'] ) ? sanitize_text_field( wp_unslash( $_POST['dcw_titel'] ) ) : '';
	$wert  = isset( $_POST['dcw_beschreibung'] ) ? sanitize_textarea_field( wp_unslash( $_POST['dcw_beschreibung'] ) ) : '';
	update_post_meta( $post_id, 'dcw_titel', wp_slash( $titel ) );
	update_post_meta( $post_id, 'dcw_beschreibung', wp_slash( $wert ) );
} );

function dcw_beschreibung() {
	if ( is_singular() ) {
		return dcw_seo_beschreibung( get_queried_object() );
	}
	if ( is_category() ) {
		$text = dcw_seo_rubrik( get_queried_object(), 'beschreibung' );
		$text = $text !== '' ? $text : wp_strip_all_tags( category_description() );
	} elseif ( is_front_page() ) {
		$text = dcw_seo_start( 'beschreibung' );
	} else {
		$text = get_bloginfo( 'description' );
	}
	return dcw_seo_kuerzen( $text );
}

/** Die Beschreibung eines Beitrags oder einer Seite: eigenes Feld, sonst Auszug, sonst Textanfang. */
function dcw_seo_beschreibung( $post ) {
	// Geschützte Beiträge verraten weder Auszug noch Text.
	if ( post_password_required( $post ) ) {
		return '';
	}
	$text = (string) get_post_meta( $post->ID, 'dcw_beschreibung', true );
	if ( $text === '' && has_excerpt( $post ) ) {
		$text = $post->post_excerpt;
	} elseif ( $text === '' && $post->post_type !== 'page' ) {
		// Seiten bekommen keine automatische Beschreibung, sonst stünde beim Impressum die Anschrift in der Vorschau.
		$text = wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 30, '…' );
	}
	return dcw_seo_kuerzen( $text );
}

function dcw_seo_kuerzen( $text ) {
	$text = trim( preg_replace( '/\s+/u', ' ', dcw_seo_text( $text ) ) );
	// Auf etwa 155 Zeichen an einer Wortgrenze kürzen, damit Google nicht mitten im Wort abschneidet.
	if ( mb_strlen( $text ) > 160 ) {
		$text = mb_substr( $text, 0, 155 );
		$text = preg_replace( '/\s+\S*$/u', '', $text ) . ' …';
	}
	return $text;
}

/** Titel und Beschreibung der Startseite für Suchmaschinen. Das Motto allein nennt den Verein nicht. */
function dcw_seo_start( $feld ) {
	$texte = apply_filters( 'dcw_seo_start', array(
		'titel'        => 'Datenchecks zu Borussia Mönchengladbach',
		'beschreibung' => 'Datenchecks, Vorberichte und Geschichten vom Bökelberg, dazu jedes Ligaspiel seit 1965: der unabhängige Fanblog über Borussia Mönchengladbach.',
	) );
	return $texte[ $feld ] ?? '';
}

/** Titel der Rubriken in den Suchergebnissen. „Datencheck“ allein sagt dort nicht, worum es geht. */
function dcw_seo_rubrik( $rubrik, $feld ) {
	$texte = apply_filters( 'dcw_seo_rubriken', array(
		'datencheck'      => array( 'titel' => 'Datenchecks zu Borussia Mönchengladbach' ),
		'dossier'         => array( 'titel' => 'Dossiers über Borussia Mönchengladbach' ),
		'spiel-in-zahlen' => array( 'titel' => 'Gladbachs Spiele in Zahlen' ),
		'vorbericht'      => array( 'titel' => 'Vorberichte zu Gladbachs Spielen' ),
		'gegner'          => array( 'titel' => 'Gladbachs nächste Gegner in der Analyse' ),
		'kader'           => array( 'titel' => 'Kader-News zu Borussia Mönchengladbach' ),
		'meinung'         => array( 'titel' => 'Meinung zu Borussia Mönchengladbach' ),
		'kull'            => array(
			'titel'        => 'Aus der Kull: Geschichten vom Bökelberg',
			'beschreibung' => 'Vom Bau in der Kiesgrube bis zum Abschied 2004: Geschichten vom Bökelberg und von den großen Spielen von Borussia Mönchengladbach.',
		),
	) );
	return $rubrik instanceof WP_Term ? (string) ( $texte[ $rubrik->slug ][ $feld ] ?? '' ) : '';
}

/**
 * Zeigt das Theme gerade eine eigene Ansicht unter der Adresse einer Seite, etwa /duelle/bayern/?
 * Dann gelten Titel und Beschreibung, die das Theme dafür liefert, nicht die der Seite.
 */
function dcw_seo_unterseite() {
	if ( ! is_page() || (int) get_query_var( 'page' ) > 1 ) {
		return false;
	}
	$url = wp_get_canonical_url();
	return $url && $url !== get_permalink();
}

/** Klartext ohne HTML und ohne Entities wie &#8211;, für Meta-Tags und JSON-LD. */
function dcw_seo_text( $text ) {
	return html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/** Saubere Adresse der aktuellen Seite, ohne utm- oder andere fremde Parameter. */
function dcw_seo_url() {
	if ( is_singular() ) {
		return wp_get_canonical_url() ?: get_permalink();
	}
	if ( is_front_page() ) {
		$basis = home_url( '/' );
	} elseif ( is_home() && get_option( 'page_for_posts' ) ) {
		$basis = get_permalink( get_option( 'page_for_posts' ) );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$basis = get_term_link( get_queried_object() );
	} elseif ( is_author() ) {
		$basis = get_author_posts_url( get_queried_object_id() );
	} else {
		return '';
	}
	if ( is_wp_error( $basis ) ) {
		return '';
	}
	$seite = (int) get_query_var( 'paged' );
	if ( $seite > 1 ) {
		$basis = get_option( 'permalink_structure' ) ? trailingslashit( $basis ) . 'page/' . $seite . '/' : add_query_arg( 'paged', $seite, $basis );
	}
	return $basis;
}

/** Bild für Vorschau und strukturierte Daten: nur ein echtes Beitragsbild, nie das Logo. */
function dcw_seo_bilder( $post ) {
	$id = get_post_thumbnail_id( $post );
	if ( ! $id ) {
		// Ohne Beitragsbild darf das Theme selbst gezeichnete Bilder liefern.
		$eigene = apply_filters( 'dcw_seo_bilder', array(), get_post( $post ) );
		return array_values( array_filter( array_map( 'dcw_seo_bild_pruefen', is_array( $eigene ) ? $eigene : array() ) ) );
	}
	$bilder = array();
	foreach ( array( 'dct-teilen-16x9', 'dct-teilen-4x3', 'dct-teilen-1x1' ) as $groesse ) {
		$b = wp_get_attachment_image_src( $id, $groesse );
		// Nur echte Zuschnitte: Gibt es die Größe nicht, liefert WordPress das Original.
		if ( $b && ! empty( $b[3] ) ) {
			$bilder[] = array( 'url' => $b[0], 'breite' => (int) $b[1], 'hoehe' => (int) $b[2] );
		}
	}
	if ( ! $bilder ) {
		$b = wp_get_attachment_image_src( $id, 'full' );
		if ( $b ) {
			$bilder[] = array( 'url' => $b[0], 'breite' => (int) $b[1], 'hoehe' => (int) $b[2] );
		}
	}
	$alt = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
	foreach ( $bilder as &$b ) {
		$b['alt'] = $alt;
	}
	return $bilder;
}

/** Bringt ein Bild aus einem Filter auf die Form url, breite, hoehe, alt. Ohne Adresse zählt es nicht. */
function dcw_seo_bild_pruefen( $b ) {
	if ( ! is_array( $b ) || empty( $b['url'] ) || ! is_string( $b['url'] ) ) {
		return null;
	}
	return array( 'url' => $b['url'], 'breite' => (int) ( $b['breite'] ?? 0 ), 'hoehe' => (int) ( $b['hoehe'] ?? 0 ), 'alt' => (string) ( $b['alt'] ?? '' ) );
}

/** Archive brauchen ein eigenes Canonical, WordPress setzt es nur bei einzelnen Seiten. */
add_action( 'wp_head', function () {
	if ( dcw_seo_aktiv() && ! is_singular() && ! is_search() && ! is_404() ) {
		$url = dcw_seo_url();
		if ( $url ) {
			echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
		}
	}
}, 2 );

/** Suchergebnisse und Schlagwort-Seiten nicht in den Index, sie wiederholen nur Inhalte. */
add_filter( 'wp_robots', function ( $robots ) {
	if ( dcw_seo_aktiv() && ( is_search() || is_tag() || is_date() ) ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
} );

/** Suchmaschinen und KI-Antworten dürfen beliebig lange Ausschnitte und große Bilder zeigen. */
add_filter( 'wp_robots', function ( $robots ) {
	if ( dcw_seo_aktiv() && get_option( 'blog_public' ) && empty( $robots['noindex'] ) ) {
		$robots['max-snippet']       = '-1';
		$robots['max-image-preview'] = 'large';
		$robots['max-video-preview'] = '-1';
	}
	return $robots;
}, 30 );

/** Schlagwort-Seiten stehen auf noindex, also gehören sie auch nicht in die Sitemap. */
add_filter( 'wp_sitemaps_taxonomies', function ( $liste ) {
	unset( $liste['post_tag'] );
	return $liste;
} );

/** Beiträge mit Passwort kann niemand lesen, der über eine Suche kommt. */
add_filter( 'wp_sitemaps_posts_query_args', function ( $args ) {
	$args['has_password'] = false;
	return $args;
} );

/**
 * Stand eines Beitrags. Wird ein Entwurf erst Tage später veröffentlicht, liegt seine letzte
 * Bearbeitung vor dem Erscheinen. Dann gilt das Datum der Veröffentlichung.
 */
function dcw_seo_stand( $post, $format = 'c' ) {
	$zeit = max( (int) get_post_timestamp( $post ), (int) get_post_timestamp( $post, 'modified' ) );
	// Seiten, deren Zahlen nach jedem Spiel neu gerechnet werden, sind jünger als ihre letzte Bearbeitung. Das weiß nur das Theme.
	return wp_date( $format, max( $zeit, min( time(), (int) apply_filters( 'dcw_seo_stand', $zeit, get_post( $post ) ) ) ) );
}
add_filter( 'wp_sitemaps_posts_entry', function ( $eintrag, $post ) {
	$eintrag['lastmod'] = dcw_seo_stand( $post );
	return $eintrag;
}, 10, 2 );

/**
 * Die Autorenseite hieße sonst /author/<Login-Name>/ und würde den Benutzernamen verraten.
 * Ist der Kurzname gleich dem Login, wird er aus dem angezeigten Namen gebildet.
 */
function dcw_seo_kurzname_pruefen( $user_id ) {
	$u = get_userdata( $user_id );
	if ( ! $u || $u->user_nicename !== sanitize_title( $u->user_login ) ) {
		return;
	}
	$neu = sanitize_title( $u->display_name );
	if ( $neu === '' || $neu === $u->user_nicename || $neu === sanitize_title( $u->user_login ) || get_user_by( 'slug', $neu ) ) {
		$neu = 'autor-' . $user_id;
	}
	remove_action( 'profile_update', 'dcw_seo_kurzname_pruefen' );
	wp_update_user( array( 'ID' => $user_id, 'user_nicename' => $neu ) );
	add_action( 'profile_update', 'dcw_seo_kurzname_pruefen' );
}
add_action( 'profile_update', 'dcw_seo_kurzname_pruefen' );
add_action( 'user_register', 'dcw_seo_kurzname_pruefen' );
add_action( 'admin_init', function () {
	if ( get_option( 'dcw_kurznamen' ) === '1' || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	foreach ( get_users( array( 'capability' => 'edit_posts', 'fields' => 'ID' ) ) as $id ) {
		dcw_seo_kurzname_pruefen( (int) $id );
	}
	update_option( 'dcw_kurznamen', '1', false );
} );

add_action( 'wp_head', 'dcw_seo_kopf', 1 );
function dcw_seo_kopf() {
	if ( ! dcw_seo_aktiv() ) {
		return;
	}
	$beschreibung = dcw_beschreibung();
	$name         = dcw_seo_text( get_bloginfo( 'name' ) );
	$titel        = dcw_seo_text( is_singular() ? single_post_title( '', false ) : wp_get_document_title() );
	$url          = dcw_seo_url();
	$post         = is_singular() ? get_queried_object() : null;
	$bilder       = $post ? dcw_seo_bilder( $post ) : array();
	$og_bild      = $bilder ? $bilder[0] : ( has_site_icon() ? array( 'url' => get_site_icon_url( 512 ), 'breite' => 512, 'hoehe' => 512, 'alt' => $name ) : null );
	$og_bild      = dcw_seo_bild_pruefen( apply_filters( 'dcw_seo_vorschaubild', $og_bild, $post ) );

	$tags = array(
		array( 'name', 'description', $beschreibung ),
		array( 'property', 'og:locale', 'de_DE' ),
		array( 'property', 'og:site_name', $name ),
		array( 'property', 'og:type', is_singular( 'post' ) ? 'article' : 'website' ),
		array( 'property', 'og:title', $titel ),
		array( 'property', 'og:description', $beschreibung ),
		array( 'property', 'og:url', $url ),
	);
	if ( $og_bild ) {
		$tags[] = array( 'property', 'og:image', $og_bild['url'] );
		$tags[] = array( 'property', 'og:image:width', $og_bild['breite'] ? (string) $og_bild['breite'] : '' );
		$tags[] = array( 'property', 'og:image:height', $og_bild['hoehe'] ? (string) $og_bild['hoehe'] : '' );
		$tags[] = array( 'property', 'og:image:alt', $og_bild['alt'] );
	}
	$tags[] = array( 'name', 'twitter:card', 'summary_large_image' );
	if ( is_singular( 'post' ) ) {
		$tags[] = array( 'property', 'article:published_time', get_the_date( 'c' ) );
		$tags[] = array( 'property', 'article:modified_time', dcw_seo_stand( $post ) );
	}
	foreach ( $tags as $t ) {
		if ( $t[2] !== '' && $t[2] !== false && $t[2] !== null ) {
			printf( '<meta %s="%s" content="%s">' . "\n", esc_attr( $t[0] ), esc_attr( $t[1] ), esc_attr( $t[2] ) );
		}
	}

	$daten = array( '@context' => 'https://schema.org', '@graph' => dcw_seo_graph( $post, $titel, $beschreibung, $url, $bilder ) );
	// JSON_HEX_TAG verhindert, dass ein "</script>" im Text den Block vorzeitig beendet.
	echo '<script type="application/ld+json">' . wp_json_encode( $daten, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . "</script>\n";
}

/** Der Verein, um den es geht. Die Verweise sagen Suchmaschinen und KI eindeutig, welche Borussia gemeint ist. */
function dcw_seo_verein() {
	return array(
		'@type'  => 'SportsTeam',
		'name'   => 'Borussia Mönchengladbach',
		'sport'  => 'Fußball',
		'sameAs' => array( 'https://de.wikipedia.org/wiki/Borussia_M%C3%B6nchengladbach', 'https://www.borussia.de/' ),
	);
}

/** Der Blog als Herausgeber und Autor. Der Name des Betreibers steht nur im Impressum und in der Datenschutzerklärung. */
function dcw_seo_blog( $kurz = false ) {
	$start = home_url( '/' );
	$name  = dcw_seo_text( get_bloginfo( 'name' ) );
	$org   = array( '@type' => 'Organization', '@id' => $start . '#organization', 'name' => $name, 'url' => $start );
	if ( $kurz ) {
		return $org;
	}
	$org['description'] = apply_filters( 'dcw_seo_ueber_den_blog', 'Unabhängiger deutschsprachiger Fanblog mit Datenanalysen und Geschichten über Borussia Mönchengladbach. Nicht mit dem Verein verbunden.' );
	$logo = get_theme_mod( 'custom_logo' ) ? wp_get_attachment_image_url( get_theme_mod( 'custom_logo' ), 'full' ) : ( has_site_icon() ? get_site_icon_url( 512 ) : dcw_seo_zeichen( 512 ) );
	if ( $logo ) {
		$org['logo'] = array( '@type' => 'ImageObject', 'url' => $logo );
	}
	$ueber = get_page_by_path( 'ueber' );
	if ( $ueber && $ueber->post_status === 'publish' ) {
		$org['publishingPrinciples'] = get_permalink( $ueber );
	}
	$org['knowsAbout'] = array( dcw_seo_verein() );
	$profile = array_values( array_filter( (array) apply_filters( 'dcw_seo_profile', array() ) ) );
	if ( $profile ) {
		$org['sameAs'] = $profile;
	}
	return $org;
}

/** Das Zeichen aus dem Theme als PNG, leer, wenn es keins gibt. */
function dcw_seo_zeichen( $groesse ) {
	$datei = '/zeichen-' . (int) $groesse . '.png';
	return is_file( get_template_directory() . $datei ) ? get_template_directory_uri() . $datei : '';
}

function dcw_seo_krumen( $stufen ) {
	$liste = array();
	foreach ( $stufen as $i => $s ) {
		$liste[] = array_filter( array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => dcw_seo_text( $s[0] ), 'item' => $s[1] ?? '' ) );
	}
	return array( '@type' => 'BreadcrumbList', 'itemListElement' => $liste );
}

/** Strukturierte Daten als ein Graph, Teile verweisen über @id aufeinander. */
function dcw_seo_graph( $post, $titel, $beschreibung, $url, $bilder ) {
	$start   = home_url( '/' );
	$name    = dcw_seo_text( get_bloginfo( 'name' ) );
	$website = array(
		'@type'         => 'WebSite',
		'@id'           => $start . '#website',
		'name'          => $name,
		'alternateName' => (string) wp_parse_url( $start, PHP_URL_HOST ),
		'url'           => $start,
		'inLanguage'    => 'de-DE',
		'publisher'     => array( '@id' => $start . '#organization' ),
	);
	$graph   = array( dcw_seo_blog(), $website );
	$teil    = array( 'inLanguage' => 'de-DE', 'isPartOf' => array( '@id' => $start . '#website' ) );

	if ( is_singular( 'post' ) ) {
		if ( has_category( 'meinung', $post ) ) {
			$typ = array( 'NewsArticle', 'OpinionNewsArticle' );
		} elseif ( dcw_ist_langformat( $post ) ) {
			$typ = array( 'NewsArticle', 'AnalysisNewsArticle' );
		} elseif ( has_category( 'kull', $post ) ) {
			// Geschichten aus der Vergangenheit sind keine Nachrichten.
			$typ = 'Article';
		} else {
			$typ = 'NewsArticle';
		}
		$artikel = array(
			'@type'               => $typ,
			'@id'                 => get_permalink( $post ) . '#artikel',
			'headline'            => dcw_seo_text( get_the_title( $post ) ),
			'description'         => $beschreibung,
			'datePublished'       => get_the_date( 'c', $post ),
			'dateModified'        => dcw_seo_stand( $post ),
			'mainEntityOfPage'    => get_permalink( $post ),
			'wordCount'           => dcw_wortzahl( $post ),
			'isAccessibleForFree' => true,
			'author'              => array( dcw_seo_blog( true ) ),
			'publisher'           => dcw_seo_blog( true ),
			'about'               => array( dcw_seo_verein() ),
		) + $teil;
		if ( $bilder ) {
			$artikel['image'] = wp_list_pluck( $bilder, 'url' );
		}
		// Brotkrumen: Start → Rubrik → Beitrag.
		$krumen = array( array( $name, $start ) );
		foreach ( array_merge( array_keys( dcw_formate() ), array( 'kull' ) ) as $slug ) {
			$rubrik = has_category( $slug, $post ) ? get_category_by_slug( $slug ) : null;
			if ( $rubrik ) {
				$krumen[]                  = array( $rubrik->name, get_category_link( $rubrik ) );
				$artikel['articleSection'] = dcw_seo_text( $rubrik->name );
				break;
			}
		}
		$krumen[] = array( get_the_title( $post ) );
		$graph[]  = $artikel;
		$graph[]  = dcw_seo_krumen( $krumen );
	} elseif ( is_page() ) {
		$seite = array(
			'@type'       => is_page( 'ueber' ) ? 'AboutPage' : 'WebPage',
			'@id'         => $url . '#seite',
			'url'         => $url,
			'name'        => $titel,
			'description' => $beschreibung,
			'publisher'   => array( '@id' => $start . '#organization' ),
			'about'       => is_page( 'ueber' ) ? array( '@id' => $start . '#organization' ) : dcw_seo_verein(),
		) + $teil;
		if ( $bilder ) {
			$seite['primaryImageOfPage'] = array( '@type' => 'ImageObject', 'url' => $bilder[0]['url'] );
		}
		$krumen = array( array( $name, $start ) );
		if ( dcw_seo_unterseite() ) {
			$krumen[] = array( $post->post_title, get_permalink( $post ) );
		}
		$krumen[] = array( $titel );
		$graph[]  = array_filter( $seite );
		$graph[]  = dcw_seo_krumen( $krumen );
	} elseif ( is_category() ) {
		$graph[] = array_filter( array(
			'@type'       => 'CollectionPage',
			'@id'         => $url . '#seite',
			'url'         => $url,
			'name'        => dcw_seo_rubrik( get_queried_object(), 'titel' ) ?: single_cat_title( '', false ),
			'description' => $beschreibung,
			'about'       => dcw_seo_verein(),
		) + $teil );
		$graph[] = dcw_seo_krumen( array( array( $name, $start ), array( single_cat_title( '', false ) ) ) );
	}
	return array_values( array_filter( (array) apply_filters( 'dcw_seo_graph', $graph, $post ) ) );
}

/**
 * Seitentitel: "Titel – Blogname", auf der Startseite "Blogname – worum es geht".
 * Google zeigt den Namen der Website ohnehin über jedem Treffer. Wird es zu lang oder steht er schon im Titel, fällt er weg.
 */
add_filter( 'document_title_parts', function ( $teile ) {
	if ( ! dcw_seo_aktiv() ) {
		return $teile;
	}
	if ( is_front_page() ) {
		if ( ! is_paged() && dcw_seo_start( 'titel' ) !== '' ) {
			$teile['tagline'] = dcw_seo_start( 'titel' );
		}
		return $teile;
	}
	$eigener = '';
	if ( is_singular() && ! dcw_seo_unterseite() ) {
		$eigener = (string) get_post_meta( get_queried_object_id(), 'dcw_titel', true );
	} elseif ( is_category() ) {
		$eigener = dcw_seo_rubrik( get_queried_object(), 'titel' );
	}
	if ( trim( $eigener ) !== '' ) {
		$teile['title'] = trim( $eigener );
	}
	$ganz = dcw_seo_text( ( $teile['title'] ?? '' ) . ' – ' . ( $teile['site'] ?? '' ) );
	if ( isset( $teile['title'], $teile['site'] ) && ( ( empty( $teile['page'] ) && mb_strlen( $ganz ) > 62 ) || substr_count( $ganz, dcw_seo_text( $teile['site'] ) ) > 1 ) ) {
		unset( $teile['site'] );
	}
	return $teile;
}, 20 );

add_filter( 'document_title_separator', function () {
	return '–';
} );
