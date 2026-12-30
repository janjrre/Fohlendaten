<?php
defined( 'ABSPATH' ) || exit;

/**
 * SEO-Grundlagen ohne fremdes Plugin: Meta-Beschreibung, Social-Vorschau
 * (Open Graph, X/Twitter) und strukturierte Daten. Die Sitemap erzeugt
 * WordPress selbst unter /wp-sitemap.xml.
 *
 * Ist Yoast SEO oder Rank Math aktiv, hält sich dieser Teil zurück.
 */
function dcw_seo_aktiv() {
	return ! defined( 'WPSEO_VERSION' ) && ! class_exists( 'RankMath' ) && apply_filters( 'dcw_seo_aktiv', true );
}

add_action( 'init', function () {
	foreach ( array( 'post', 'page' ) as $typ ) {
		register_post_meta( $typ, 'dcw_beschreibung', array(
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'sanitize_textarea_field',
			'auth_callback'     => function ( $erlaubt, $schluessel, $objekt_id ) {
				return current_user_can( 'edit_post', $objekt_id );
			},
		) );
	}
} );

add_action( 'add_meta_boxes', function () {
	foreach ( array( 'post', 'page' ) as $typ ) {
		add_meta_box( 'dcw-seo', 'Beschreibung für Google und Social Media', 'dcw_seo_box', $typ, 'side' );
	}
} );

function dcw_seo_box( $post ) {
	wp_nonce_field( 'dcw_seo', 'dcw_seo_nonce' );
	$wert = get_post_meta( $post->ID, 'dcw_beschreibung', true );
	echo '<textarea name="dcw_beschreibung" rows="4" style="width:100%" maxlength="300">' . esc_textarea( $wert ) . '</textarea>';
	echo '<p class="description">Ideal sind 120 bis 160 Zeichen. Leer gelassen wird der Auszug verwendet.</p>';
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
	$wert = isset( $_POST['dcw_beschreibung'] ) ? sanitize_textarea_field( wp_unslash( $_POST['dcw_beschreibung'] ) ) : '';
	update_post_meta( $post_id, 'dcw_beschreibung', $wert );
} );

function dcw_beschreibung() {
	if ( is_singular() ) {
		$post = get_queried_object();
		// Geschützte Beiträge verraten weder Auszug noch Text.
		if ( post_password_required( $post ) ) {
			return '';
		}
		$text = get_post_meta( $post->ID, 'dcw_beschreibung', true );
		if ( $text === '' && has_excerpt( $post ) ) {
			$text = $post->post_excerpt;
		} elseif ( $text === '' && ! is_page() ) {
			// Seiten bekommen keine automatische Beschreibung, sonst stünde beim Impressum die Anschrift in der Vorschau.
			$text = wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 30, '…' );
		}
	} elseif ( is_category() ) {
		$text = wp_strip_all_tags( category_description() );
	} elseif ( is_front_page() ) {
		$text = dcw_seo_start( 'beschreibung' );
	} else {
		$text = get_bloginfo( 'description' );
	}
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
		'titel'        => 'Datenchecks und Geschichten über Borussia Mönchengladbach',
		'beschreibung' => 'Datenchecks vor den Spielen, Geschichten aus der Kull und jedes Ligaspiel seit 1965. Unabhängiger Fanblog über Borussia Mönchengladbach.',
	) );
	return $texte[ $feld ] ?? '';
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
		$tags[] = array( 'property', 'article:modified_time', get_the_modified_date( 'c' ) );
	}
	foreach ( $tags as $t ) {
		if ( $t[2] !== '' && $t[2] !== false && $t[2] !== null ) {
			printf( '<meta %s="%s" content="%s">' . "\n", esc_attr( $t[0] ), esc_attr( $t[1] ), esc_attr( $t[2] ) );
		}
	}

	// Strukturierte Daten als ein Graph, Teile verweisen über @id aufeinander.
	$start = home_url( '/' );
	$logo  = get_theme_mod( 'custom_logo' ) ? wp_get_attachment_image_url( get_theme_mod( 'custom_logo' ), 'full' ) : ( has_site_icon() ? get_site_icon_url( 512 ) : '' );
	$org   = array(
		'@type' => 'Organization',
		'@id'   => $start . '#organization',
		'name'  => $name,
		'url'   => $start,
	);
	if ( $logo ) {
		$org['logo'] = array( '@type' => 'ImageObject', 'url' => $logo );
	}
	$profile = array_values( array_filter( (array) apply_filters( 'dcw_seo_profile', array() ) ) );
	if ( $profile ) {
		$org['sameAs'] = $profile;
	}
	$graph = array( $org );

	if ( is_front_page() ) {
		$graph[] = array(
			'@type'      => 'WebSite',
			'@id'        => $start . '#website',
			'name'       => $name,
			'url'        => $start,
			'inLanguage' => 'de-DE',
			'publisher'  => array( '@id' => $start . '#organization' ),
		);
	}

	if ( is_singular( 'post' ) ) {
		if ( has_category( 'meinung', $post ) ) {
			$typ = array( 'NewsArticle', 'OpinionNewsArticle' );
		} elseif ( dcw_ist_langformat( $post ) ) {
			$typ = array( 'NewsArticle', 'AnalysisNewsArticle' );
		} else {
			$typ = 'NewsArticle';
		}
		// Als Autor gilt der Blog. Der Name des Betreibers steht nur im Impressum und in der Datenschutzerklärung.
		$autor   = array( '@id' => $start . '#organization' );
		$artikel = array(
			'@type'            => $typ,
			'@id'              => get_permalink( $post ) . '#artikel',
			'headline'         => dcw_seo_text( get_the_title( $post ) ),
			'description'      => $beschreibung,
			'datePublished'    => get_the_date( 'c', $post ),
			'dateModified'     => get_the_modified_date( 'c', $post ),
			'mainEntityOfPage' => get_permalink( $post ),
			'wordCount'        => dcw_wortzahl( $post ),
			'inLanguage'       => 'de-DE',
			'author'           => array( $autor ),
			'publisher'        => array( '@id' => $start . '#organization' ),
		);
		if ( $bilder ) {
			$artikel['image'] = wp_list_pluck( $bilder, 'url' );
		}
		$graph[] = $artikel;

		// Brotkrumen: Start → Format → Beitrag.
		$krumen = array( array( '@type' => 'ListItem', 'position' => 1, 'name' => $name, 'item' => $start ) );
		foreach ( dcw_formate() as $slug => $label ) {
			if ( has_category( $slug, $post ) ) {
				$kat = get_category_by_slug( $slug );
				if ( $kat ) {
					$krumen[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => $label, 'item' => get_category_link( $kat ) );
				}
				break;
			}
		}
		$krumen[] = array( '@type' => 'ListItem', 'position' => count( $krumen ) + 1, 'name' => dcw_seo_text( get_the_title( $post ) ) );
		$graph[]  = array( '@type' => 'BreadcrumbList', 'itemListElement' => $krumen );
	}

	$daten = array( '@context' => 'https://schema.org', '@graph' => $graph );
	// JSON_HEX_TAG verhindert, dass ein "</script>" im Text den Block vorzeitig beendet.
	echo '<script type="application/ld+json">' . wp_json_encode( $daten, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . "</script>\n";
}

/**
 * Seitentitel: "Beitragstitel – Blogname", auf der Startseite "Blogname – worum es geht".
 */
add_filter( 'document_title_parts', function ( $teile ) {
	if ( dcw_seo_aktiv() && is_front_page() && ! is_paged() && dcw_seo_start( 'titel' ) !== '' ) {
		$teile['tagline'] = dcw_seo_start( 'titel' );
	}
	return $teile;
} );

add_filter( 'document_title_separator', function () {
	return '–';
} );
