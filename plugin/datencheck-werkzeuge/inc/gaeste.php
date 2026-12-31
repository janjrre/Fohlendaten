<?php
defined( 'ABSPATH' ) || exit;

/**
 * Gastzugänge: Links, mit denen einzelne Leute für eine begrenzte Zeit sehen, was noch nicht veröffentlicht ist.
 * Angelegt und gesperrt werden sie im Menü „Gastzugänge“ (inc/gaeste-seite.php).
 *
 * - Ein Zugang gilt für die ganze Website oder nur für ausgewählte Beiträge und Seiten. Er endet immer von selbst.
 * - Der Link steht nicht in der Datenbank. Er entsteht aus der Nummer des Zugangs und den Schlüsseln in wp-config.php.
 *   Zählt man die „fassung“ hoch, gelten der alte Link und alle Cookies dazu nicht mehr.
 * - Wer den Link öffnet, bekommt ein Cookie. Bei jedem Aufruf wird neu geprüft, ob der Zugang noch gilt.
 *   Sperren und Löschen wirken deshalb sofort.
 * - Gespeichert wird je Gerät nur eine Zufallszahl mit der Zeit des letzten Besuchs, keine IP-Adresse.
 * - Vor dem Start kommt man damit an der Hinweisseite vorbei, nach dem Start sieht man einzelne Entwürfe.
 *   In Feeds, Sitemaps, llms.txt und der REST-Schnittstelle ändert sich nie etwas.
 */

// So lange bleibt ein abgelaufener Zugang stehen, damit man ihn verlängern kann. Danach wird er gelöscht.
define( 'DCW_GA_NACHLAUF', 30 * DAY_IN_SECONDS );
define( 'DCW_GA_HOECHSTENS', 366 * DAY_IN_SECONDS );

/* ---------------------------------------------------------------------------
 * Zugänge lesen
 * ------------------------------------------------------------------------- */

/** Alle Zugänge: Nummer => Angaben. Hier schreibt nur die Verwaltung, nie ein Gast. */
function dcw_ga_alle() {
	$d = get_option( 'dcw_gaeste', array() );
	return array_map( 'dcw_ga_ergaenzen', array_filter( is_array( $d ) ? $d : array(), 'is_array' ) );
}

function dcw_ga_ergaenzen( $g ) {
	return array_merge( array(
		'name'     => '',
		'art'      => 'auswahl', // „alles“ oder „auswahl“.
		'ids'      => array(),
		'ab'       => 0,
		'bis'      => 0,
		'pause'    => 0,
		'passwort' => '',
		'geraete'  => 0, // Höchstens so viele Geräte, 0 = egal.
		'fassung'  => 1,
		'erstellt' => 0,
	), $g );
}

function dcw_ga_holen( $id ) {
	return dcw_ga_alle()[ $id ] ?? null;
}

/** offen, spaeter, pause oder abgelaufen. */
function dcw_ga_stand( $g ) {
	if ( $g['bis'] <= time() ) {
		return 'abgelaufen';
	}
	return $g['pause'] ? 'pause' : ( $g['ab'] > time() ? 'spaeter' : 'offen' );
}

function dcw_ga_siegel( ...$teile ) {
	return hash_hmac( 'sha256', 'dcw-gast|' . implode( '|', $teile ), wp_salt( 'auth' ) );
}

function dcw_ga_kennung( $id, $g ) {
	return $id . '-' . substr( dcw_ga_siegel( 'link', $id, $g['fassung'] ), 0, 24 );
}

function dcw_ga_link( $id, $g ) {
	return add_query_arg( 'gast', dcw_ga_kennung( $id, $g ), home_url( '/' ) );
}

/** „Samstag, 3. Januar, 18 Uhr“ */
function dcw_ga_zeit( $zeit, $jahr = false ) {
	return wp_date( $jahr ? 'D, j. F Y, ' : 'l, j. F, ', $zeit ) . wp_date( wp_date( 'i', $zeit ) === '00' ? 'G' : 'G:i', $zeit ) . ' Uhr';
}

/* ---------------------------------------------------------------------------
 * Geräte: Cookie prüfen und Besuche zählen
 * ------------------------------------------------------------------------- */

function dcw_ga_cookie_wert( $id, $g, $geraet ) {
	return $geraet . substr( dcw_ga_siegel( 'cookie', $id, $g['fassung'], $geraet, $g['passwort'] ), 0, 40 );
}

/** Nummer des Geräts aus einem gültigen Cookie, sonst leer. */
function dcw_ga_geraet( $id, $g ) {
	$wert = $_COOKIE[ 'dcw_gast_' . $id ] ?? ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Form und Prüfsumme werden gleich verglichen
	if ( ! is_string( $wert ) || ! preg_match( '/^[0-9a-f]{56}$/', $wert ) ) {
		return '';
	}
	$geraet = substr( $wert, 0, 16 );
	return hash_equals( dcw_ga_cookie_wert( $id, $g, $geraet ), $wert ) ? $geraet : '';
}

/** Besuche stehen getrennt von den Zugängen, damit ein Gast nie überschreibt, was in der Verwaltung gerade gespeichert wird. */
function dcw_ga_nutzung( $id ) {
	$n = get_option( 'dcw_gast_' . $id, array() );
	return array_merge( array( 'geraete' => array(), 'zahl' => 0, 'zuletzt' => 0 ), is_array( $n ) ? $n : array() );
}

/** Führt $tun allein aus. Eine Sperre, die nach drei Sekunden noch steht, ist liegengeblieben. */
function dcw_ga_allein( $id, $tun ) {
	global $wpdb;
	$name = 'dcw_gast_sperre_' . $id;
	for ( $i = 0; $i < 30; $i++ ) {
		if ( $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", $name, time() ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			break;
		}
		usleep( 100000 );
	}
	try {
		return $tun();
	} finally {
		$wpdb->delete( $wpdb->options, array( 'option_name' => $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}

/** Merkt sich den Besuch. false: Der Zugang ist schon auf so vielen Geräten offen, wie er darf. */
function dcw_ga_melden( $id, $g, $geraet ) {
	$n = dcw_ga_nutzung( $id );
	if ( ( $n['geraete'][ $geraet ] ?? 0 ) > time() - 5 * MINUTE_IN_SECONDS ) {
		return true;
	}
	return dcw_ga_allein( $id, function () use ( $id, $g, $geraet ) {
		// Frisch lesen. Auch, dass es noch keinen Eintrag gibt, merkt sich WordPress.
		wp_cache_delete( 'dcw_gast_' . $id, 'options' );
		wp_cache_delete( 'notoptions', 'options' );
		$n = dcw_ga_nutzung( $id );
		if ( ! isset( $n['geraete'][ $geraet ] ) ) {
			if ( $g['geraete'] && count( $n['geraete'] ) >= $g['geraete'] ) {
				return false;
			}
			++$n['zahl'];
		}
		$n['geraete'][ $geraet ] = time();
		$n['zuletzt']            = time();
		arsort( $n['geraete'] );
		$n['geraete'] = array_slice( $n['geraete'], 0, 200, true );
		update_option( 'dcw_gast_' . $id, $n, false );
		return true;
	} );
}

/* ---------------------------------------------------------------------------
 * Was darf dieser Besucher sehen?
 * ------------------------------------------------------------------------- */

function dcw_ga_redaktion() {
	return is_user_logged_in() && current_user_can( 'edit_posts' );
}

/** Was nur Gäste sehen. Papierkorb und angefangene Beiträge ohne Titel gehören nicht dazu. */
function dcw_ga_verborgen() {
	return array( 'draft', 'future', 'pending', 'private' );
}

/** Impressum und Datenschutz mit der Anschrift: Bis sie veröffentlicht sind, sieht sie auch kein Gast. */
function dcw_ga_tabu() {
	static $ids = null;
	$ids = $ids ?? array_values( array_filter( dcw_nm_rechtsseiten(), fn( $id ) => 'publish' !== get_post( $id )->post_status ) );
	return $ids;
}

/** Die Beiträge und Seiten eines Zugangs, die es noch gibt. */
function dcw_ga_beitraege( $g ) {
	$ids = $g['art'] === 'auswahl' ? array_map( 'intval', (array) $g['ids'] ) : array();
	if ( $ids ) {
		_prime_post_caches( $ids, false, true );
	}
	return array_values( array_filter( array_map( 'get_post', $ids ), fn( $p ) => $p && in_array( $p->post_type, array( 'post', 'page' ), true ) && in_array( $p->post_status, array_merge( array( 'publish' ), dcw_ga_verborgen() ), true ) && ! in_array( $p->ID, dcw_ga_tabu(), true ) ) );
}

/**
 * Alle gültigen Zugänge dieses Browsers zusammen: array( 'alles' => bool, 'ids' => Nummern, 'bis' => Ende des längsten ), sonst null.
 */
function dcw_ga_umfang() {
	static $aus = false;
	if ( $aus !== false ) {
		return $aus;
	}
	$aus = null;
	if ( is_admin() || dcw_ga_redaktion() ) {
		return $aus;
	}
	$namen = array_slice( preg_grep( '/^dcw_gast_g[a-z0-9]{9}$/', array_map( 'strval', array_keys( $_COOKIE ) ) ), 0, 20 );
	foreach ( $namen as $name ) {
		$id     = substr( $name, 9 );
		$g      = dcw_ga_holen( $id );
		$geraet = $g && dcw_ga_stand( $g ) === 'offen' ? dcw_ga_geraet( $id, $g ) : '';
		if ( $geraet === '' || ( $g['geraete'] && ! isset( dcw_ga_nutzung( $id )['geraete'][ $geraet ] ) ) ) {
			continue;
		}
		dcw_ga_melden( $id, $g, $geraet );
		$aus          = $aus ?? array( 'alles' => false, 'ids' => array(), 'bis' => 0 );
		$aus['alles'] = $aus['alles'] || $g['art'] === 'alles';
		$aus['ids']   = array_values( array_unique( array_merge( $aus['ids'], wp_list_pluck( dcw_ga_beitraege( $g ), 'ID' ) ) ) );
		$aus['bis']   = max( $aus['bis'], $g['bis'] );
	}
	return $aus;
}

/** Feeds, Sitemaps und Textdateien sind für Maschinen. Dort gibt es keine Vorschau. */
function dcw_ga_fuer_leser() {
	global $wp;
	$v = $wp->query_vars;
	return empty( $v['feed'] ) && empty( $v['sitemap'] ) && empty( $v['sitemap-stylesheet'] ) && empty( $v['embed'] ) && empty( $v['robots'] ) && empty( $v['favicon'] ) && ! preg_match( '/\.(txt|xml|ics)$/i', (string) $wp->request );
}

/** Ist dieser Beitrag, so wie er in der Datenbank steht, für den Gast freigeschaltet? */
function dcw_ga_frei( $post, $u ) {
	if ( ! $post instanceof WP_Post || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
		return false;
	}
	return in_array( $post->ID, $u['ids'], true ) || ( $u['alles'] && in_array( $post->post_status, array( 'publish', 'draft', 'future', 'pending' ), true ) && ! in_array( $post->ID, dcw_ga_tabu(), true ) );
}

/** Kommt der Gast mit dieser Anfrage an der Hinweisseite vorbei? Fragt dcw_st_durchlassen(). */
function dcw_ga_durchlassen() {
	global $wp_query;
	$u = dcw_ga_umfang();
	if ( ! $u || ! dcw_ga_fuer_leser() ) {
		return $u && $u['alles'] && get_query_var( 'dct_kalender' ); // Im Kalender stehen nur Spieltermine.
	}
	if ( is_singular() ) {
		$id = (int) get_queried_object_id();
		return $id && ! empty( $wp_query->post ) && (int) $wp_query->post->ID === $id && dcw_ga_frei( get_post( $id ), $u );
	}
	// Die Seiten zum laufenden Spieltag holen sich Zwischenstände über die Startseite. Das sind nur Spieldaten.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	return $u['alles'] || ( is_home() && $u['ids'] && array_intersect( array( 'dct_live', 'dct_spieltag' ), array_keys( $_GET ) ) );
}

/* ---------------------------------------------------------------------------
 * Entwürfe zeigen. Erst hier einhängen: REST und MCP sind an dieser Stelle schon abgebogen.
 * In der Datenbank ändert sich nichts.
 * ------------------------------------------------------------------------- */
add_action( 'parse_request', function () {
	$u = dcw_ga_umfang();
	if ( ! $u || ! dcw_ga_fuer_leser() ) {
		return;
	}
	// Vor dem Start zeigt das Theme Menü, Rubriken und Entwürfe, wenn es den Vorschaulink erkennt. Wer alles sehen darf, gilt für diesen Aufruf als so jemand.
	$d = dcw_st_einstellungen();
	if ( $u['alles'] && ! empty( $d['an'] ) && $d['schluessel'] !== '' ) {
		$_COOKIE['dcw_start'] = dcw_st_cookie_wert( $d['schluessel'] );
	}

	add_filter( 'get_post_status', fn( $status, $post ) => in_array( $status, dcw_ga_verborgen(), true ) && dcw_ga_frei( $post, $u ) ? 'publish' : $status, 10, 2 );
	// Ein Entwurf ohne eigene Adresse behält die mit der Nummer.
	add_filter( 'post_link', fn( $url, $post ) => '' === $post->post_name ? home_url( '/?p=' . $post->ID ) : $url, 10, 2 );
	add_filter( 'page_link', fn( $url, $id ) => '' === get_post( $id )->post_name ? home_url( '/?page_id=' . $id ) : $url, 10, 2 );

	// Nur Listen von Beiträgen und Seiten. Auch eigenes CSS und Vorlagen holt WordPress auf diesem Weg, die bleiben, wie sie sind.
	$liste = fn( $q ) => ! $q->is_singular() && ! array_diff( array_filter( (array) $q->get( 'post_type' ) ), array( 'post', 'page', 'any' ) );
	add_action( 'pre_get_posts', function ( $q ) use ( $u, $liste ) {
		if ( ! $u['alles'] || ! $liste( $q ) ) {
			return;
		}
		if ( in_array( $q->get( 'post_status' ), array( '', 'publish' ), true ) ) {
			$q->set( 'post_status', array( 'publish', 'draft', 'future' ) );
		}
		if ( dcw_ga_tabu() ) {
			$q->set( 'post__not_in', array_merge( (array) $q->get( 'post__not_in' ), dcw_ga_tabu() ) );
		}
	} );
	// Mit ausgewählten Beiträgen: Sie stehen auch in den Listen. Vor dem Start stehen dort nur sie, denn alles andere ist für diesen Gast noch zu.
	add_filter( 'posts_where', function ( $sql, $q ) use ( $u, $d, $liste ) {
		global $wpdb;
		if ( $u['alles'] || ! $liste( $q ) ) {
			return $sql;
		}
		$ids = "{$wpdb->posts}.ID IN (" . implode( ',', array_map( 'intval', $u['ids'] ? $u['ids'] : array( 0 ) ) ) . ')';
		return str_replace( "{$wpdb->posts}.post_status = 'publish'", empty( $d['an'] ) ? "({$wpdb->posts}.post_status = 'publish' OR $ids)" : $ids, $sql );
	}, 10, 2 );

	// Kommentare nimmt WordPress bei Entwürfen nicht an, also fehlt dort auch das Formular.
	add_filter( 'comments_open', fn( $offen, $id ) => $offen && get_post( $id ) && 'publish' === get_post( $id )->post_status, 10, 2 );
	add_filter( 'body_class', fn( $k ) => array_merge( $k, array( 'ist-gast' ) ) );
	add_filter( 'wp_robots', fn( $r ) => array( 'noindex' => true, 'nofollow' => true ) + $r );
	add_action( 'wp_body_open', 'dcw_ga_leiste', 1 );
}, 98 );

/** Ein Streifen über der Seite: bis wann der Zugang gilt. Dazu verschwindet, was für diesen Gast ins Leere führt. */
function dcw_ga_leiste() {
	$u    = dcw_ga_umfang();
	$post = is_singular() ? get_post( get_queried_object_id() ) : null;
	$neu  = $post && 'publish' !== $post->post_status;
	$zu   = ! empty( dcw_st_einstellungen()['an'] );
	if ( ! $u || ( ! $neu && ! $u['alles'] && ! $zu ) ) {
		return;
	}
	$weg = array_filter( array(
		$neu || $zu ? '.teilen' : '', // Wer den geteilten Link bekäme, stünde vor verschlossener Tür.
		$zu && ! $u['alles'] ? '.neu .wege' : '',
		// „Davor und danach“ unter einer Geschichte, wenn der Gast keine zweite sieht.
		'.kull:has(.kacheln--nachbarn):not(:has(.kacheln--nachbarn>*))',
	) );
	?>
<style>.dcw-gast{box-sizing:border-box;padding:.6rem clamp(1.15rem,4.6vw,3rem);background:#f0f3ef;color:#0a1210;font-size:.9375rem;line-height:1.4;text-align:center}.dcw-gast p{max-width:none;margin:0}.dcw-gast a{color:inherit}@media print{.dcw-gast{display:none}}<?php echo implode( '{display:none!important}', $weg ) . '{display:none!important}'; // phpcs:ignore WordPress.Security.EscapeOutput -- fester Text ?></style>
<aside class="dcw-gast" aria-label="Dein Gastzugang"><p><?php echo $neu ? 'Noch nicht veröffentlicht. ' : ''; ?>Für dich freigeschaltet bis <?php echo esc_html( dcw_ga_zeit( $u['bis'] ) ); ?>.<?php if ( ! $u['alles'] && count( $u['ids'] ) > 1 ) : ?> <a href="<?php echo esc_url( home_url( '/?gast=liste' ) ); ?>">Alles, was du sehen kannst</a><?php endif; ?></p></aside>
	<?php
}

/* ---------------------------------------------------------------------------
 * Link öffnen. Läuft vor der Hinweisseite des Themes (-1) und des Plugins (0).
 * ------------------------------------------------------------------------- */
add_action( 'template_redirect', function () {
	// phpcs:disable WordPress.Security.NonceVerification -- der Link ist selbst der Nachweis
	if ( isset( $_GET['gast'] ) && is_string( $_GET['gast'] ) ) {
		dcw_ga_nicht_merken();
		dcw_ga_oeffnen( sanitize_text_field( wp_unslash( $_GET['gast'] ) ), isset( $_GET['weiter'] ), isset( $_POST['dcw_gast'] ) && is_string( $_POST['dcw_gast'] ) ? wp_unslash( $_POST['dcw_gast'] ) : null ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Passwort, wird nur verglichen
	}
	// phpcs:enable
	$u = dcw_ga_umfang();
	if ( ! $u ) {
		return;
	}
	dcw_ga_nicht_merken();
	$d = dcw_st_einstellungen();
	if ( is_singular() && in_array( (int) get_queried_object_id(), dcw_ga_tabu(), true ) ) {
		dcw_ga_liste( 'Das ist noch nicht freigeschaltet', 403 );
	}
	if ( empty( $d['an'] ) || ! dcw_ga_fuer_leser() || dcw_st_durchlassen( $d ) ) {
		return;
	}
	is_home() || is_front_page() ? dcw_ga_liste() : dcw_ga_liste( 'Das ist für dich noch nicht freigeschaltet', 403 );
}, -4 );

/** Kein Zwischenspeicher und keine Suchmaschine soll behalten, was nur für Gäste ist. */
function dcw_ga_nicht_merken() {
	defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true );
	nocache_headers();
	header( 'X-Robots-Tag: noindex, nofollow' );
}

/**
 * @param string      $wert    Was hinter ?gast= steht.
 * @param bool        $weiter  Zweiter Schritt: Das Cookie ist gesetzt und müsste jetzt da sein.
 * @param string|null $eingabe Abgeschicktes Formular: das Passwort oder „los“, sonst null.
 */
function dcw_ga_oeffnen( $wert, $weiter, $eingabe ) {
	// Die Adresse mit dem Link darf an keine andere Website weitergegeben werden.
	header( 'Referrer-Policy: no-referrer' );
	if ( $wert === 'liste' ) {
		dcw_ga_umfang() ? dcw_ga_liste() : dcw_ga_weiter( home_url( '/' ) );
	}
	$teile = explode( '-', strtolower( $wert ), 2 );
	$id    = $teile[0];
	$g     = dcw_ga_holen( $id );
	if ( ! $g || ! hash_equals( dcw_ga_kennung( $id, $g ), $id . '-' . ( $teile[1] ?? '' ) ) ) {
		dcw_ga_seite( 'Dieser Link funktioniert nicht', '<p>Vielleicht ist er beim Kopieren abgeschnitten worden, oder es gibt schon einen neuen. Frag am besten bei der Person nach, die ihn dir geschickt hat.</p>', 404 );
	}
	switch ( dcw_ga_stand( $g ) ) {
		case 'abgelaufen':
			dcw_ga_seite( 'Dieser Zugang ist abgelaufen', '<p>Er galt bis ' . esc_html( dcw_ga_zeit( $g['bis'] ) ) . '. Wenn du noch lesen möchtest, frag bei der Person nach, die dir den Link geschickt hat.</p>', 403 );
			break;
		case 'pause':
			dcw_ga_seite( 'Dieser Zugang ist gerade gesperrt', '<p>Frag bei der Person nach, die dir den Link geschickt hat.</p>', 403 );
			break;
		case 'spaeter':
			dcw_ga_seite( 'Noch ein bisschen Geduld', '<p>Dieser Link funktioniert ab ' . esc_html( dcw_ga_zeit( $g['ab'] ) ) . '.</p>', 403 );
			break;
	}
	if ( dcw_ga_redaktion() ) {
		dcw_ga_probe( $g );
	}
	$link   = dcw_ga_link( $id, $g );
	$geraet = dcw_ga_geraet( $id, $g );
	if ( $geraet === '' ) {
		if ( $weiter ) {
			dcw_ga_seite( 'Dein Browser nimmt das Cookie nicht an', '<p>Ohne dieses Cookie merkt sich die Website nicht, dass du hineindarfst. Erlaube Cookies für ' . esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ) . ' oder öffne den Link in einem anderen Browser.</p><p><a class="knopf" href="' . esc_url( $link ) . '">Noch einmal versuchen</a></p>' );
		}
		if ( $g['passwort'] !== '' ) {
			dcw_ga_passwort( $id, $g, $eingabe );
		} elseif ( $g['geraete'] && $eingabe === null ) {
			// Nachrichten-Apps und Virenscanner öffnen Links vorab, manche sogar mit Cookies. Ein Gerät zählt deshalb erst nach einem Klick.
			dcw_ga_seite( 'Für dich freigeschaltet', '<p>Dieser Link funktioniert nur auf ' . ( 1 === (int) $g['geraete'] ? 'einem Gerät' : (int) $g['geraete'] . ' Geräten' ) . '. Öffne ihn dort, wo du lesen möchtest.</p><form method="post" action="' . esc_url( $link ) . '"><p><button class="knopf" name="dcw_gast" value="los">Auf diesem Gerät lesen</button></p></form>' );
		}
		$geraet = bin2hex( random_bytes( 8 ) );
		setcookie( 'dcw_gast_' . $id, dcw_ga_cookie_wert( $id, $g, $geraet ), array( 'expires' => $g['bis'] + DCW_GA_NACHLAUF, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
		// Gezählt wird erst, wenn das Cookie zurückkommt. Sonst wäre die Linkvorschau von WhatsApp schon ein Gerät.
		dcw_ga_weiter( add_query_arg( 'weiter', '1', $link ) );
	}
	if ( ! dcw_ga_melden( $id, $g, $geraet ) ) {
		dcw_ga_seite( 'Dieser Zugang ist schon vergeben', '<p>Der Link wurde bereits auf ' . ( 1 === (int) $g['geraete'] ? 'einem anderen Gerät' : (int) $g['geraete'] . ' anderen Geräten' ) . ' geöffnet, mehr sind nicht vorgesehen. Frag bei der Person nach, die ihn dir geschickt hat.</p>', 403 );
	}
	$liste = dcw_ga_beitraege( $g );
	if ( $g['art'] === 'alles' ) {
		dcw_ga_weiter( home_url( '/' ) );
	}
	dcw_ga_weiter( count( $liste ) === 1 ? get_permalink( $liste[0] ) : home_url( '/?gast=liste' ) );
}

function dcw_ga_weiter( $ziel ) {
	wp_safe_redirect( $ziel, 302, 'Fohlendaten' );
	exit;
}

/** Fragt nach dem Passwort. Kehrt nur zurück, wenn es stimmt. Nach zehn Fehlversuchen ist für eine Viertelstunde Schluss. */
function dcw_ga_passwort( $id, $g, $passwort ) {
	$bremse = 'dcw_gast_pw_' . $id;
	$fehl   = (int) get_transient( $bremse );
	if ( $fehl >= 10 ) {
		dcw_ga_seite( 'Zu viele falsche Passwörter', '<p>Bitte versuche es in einer Viertelstunde noch einmal.</p>', 429 );
	}
	$falsch = false;
	if ( $passwort !== null ) {
		if ( strlen( $passwort ) <= 200 && wp_check_password( trim( $passwort ), $g['passwort'] ) ) {
			delete_transient( $bremse );
			return;
		}
		set_transient( $bremse, $fehl + 1, 15 * MINUTE_IN_SECONDS );
		$falsch = true;
	}
	dcw_ga_seite(
		'Wie lautet das Passwort?',
		'<form method="post" action="' . esc_url( dcw_ga_link( $id, $g ) ) . '"><p>Es steht nicht im Link, sondern kommt von der Person, die ihn dir geschickt hat.</p>'
		. ( $falsch ? '<p class="falsch" id="pw-falsch" role="alert">Das war nicht richtig.</p>' : '' )
		. '<p><label for="pw">Passwort</label></p><p class="reihe"><input id="pw" name="dcw_gast" type="text" autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="200" required autofocus' . ( $falsch ? ' aria-invalid="true" aria-describedby="pw-falsch"' : '' ) . '> <button class="knopf">Weiter</button></p></form>',
		$falsch ? 403 : 200
	);
}

/* ---------------------------------------------------------------------------
 * Seiten, die nur Gäste sehen
 * ------------------------------------------------------------------------- */

function dcw_ga_titel( $post ) {
	$titel = function_exists( 'dct_kurztitel' ) ? dct_kurztitel( $post ) : wp_strip_all_tags( get_the_title( $post ) );
	return $titel !== '' ? $titel : 'Ohne Titel';
}

function dcw_ga_liste_html( $beitraege ) {
	$html = '';
	foreach ( $beitraege as $p ) {
		$text  = has_excerpt( $p ) ? wp_strip_all_tags( get_the_excerpt( $p ) ) : '';
		$html .= '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( dcw_ga_titel( $p ) ) . '</a>' . ( $text !== '' ? '<p>' . esc_html( $text ) . '</p>' : '' ) . '</li>';
	}
	return $html !== '' ? '<ul>' . $html . '</ul>' : '';
}

/** Alles, was für diesen Gast freigeschaltet ist. */
function dcw_ga_liste( $titel = 'Für dich freigeschaltet', $code = 200 ) {
	$u     = dcw_ga_umfang();
	$html  = '<p>Dein Zugang gilt bis ' . esc_html( dcw_ga_zeit( $u['bis'] ) ) . '. Bitte gib ihn nicht weiter.</p>';
	$liste = dcw_ga_liste_html( array_map( 'get_post', $u['ids'] ) );
	if ( $liste !== '' ) {
		$html .= ( $code === 200 ? '' : '<h2>Das kannst du schon lesen</h2>' ) . $liste;
	} elseif ( ! $u['alles'] ) {
		$html .= '<p>Im Moment ist kein Beitrag freigeschaltet.</p>';
	}
	if ( $u['alles'] ) {
		$html .= '<p><a class="knopf" href="' . esc_url( home_url( '/' ) ) . '">Zur Startseite</a></p>';
	}
	dcw_ga_seite( $titel, $html, $code );
}

/** Angemeldete sehen ohnehin alles. Statt sie als Gerät zu zählen, steht hier, was der Link zeigt. */
function dcw_ga_probe( $g ) {
	$html = '<p>Du bist angemeldet und siehst ohnehin alles. Öffne den Link in einem privaten Fenster, dann siehst du genau das, was der Gast sieht.</p>';
	$html .= $g['art'] === 'alles' ? '<p>Dieser Zugang zeigt die ganze Website mit allen Entwürfen.</p>' : '<h2>Dieser Zugang zeigt</h2>' . dcw_ga_liste_html( dcw_ga_beitraege( $g ) );
	dcw_ga_seite( 'Der Link funktioniert', $html . '<p><a class="knopf" href="' . esc_url( admin_url( 'admin.php?page=dcw-gaeste' ) ) . '">Zu den Gastzugängen</a></p>' );
}

/** Einfache Seite ohne Menü. Schrift und Streifen kommen aus dem Theme, wenn es da ist. */
function dcw_ga_seite( $titel, $html, $code = 200 ) {
	status_header( $code );
	header( 'Content-Type: text/html; charset=UTF-8' );
	$name  = get_bloginfo( 'name' );
	$basis = get_template_directory_uri();
	$da    = fn( $datei ) => is_file( get_template_directory() . '/' . $datei );
	$links = '';
	foreach ( dcw_st_pflichtseiten() as $wort => $id ) {
		$links .= '<a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( $wort ) . '</a> ';
	}
	?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?php echo esc_html( $titel . ' – ' . $name ); ?></title>
<meta property="og:title" content="<?php echo esc_attr( 'Einladung von ' . $name ); ?>">
<meta property="og:description" content="Hier kannst du vorab reinlesen. Der Link gilt nur für kurze Zeit.">
	<?php if ( $da( 'bilder/teilen.jpg' ) ) : ?>
<meta property="og:image" content="<?php echo esc_url( "$basis/bilder/teilen.jpg" ); ?>">
	<?php endif; ?>
	<?php if ( $da( 'zeichen.svg' ) ) : ?>
<link rel="icon" type="image/svg+xml" href="<?php echo esc_url( "$basis/zeichen.svg" ); ?>">
	<?php endif; ?>
<style>
<?php if ( $da( 'fonts/sofia-latin.woff2' ) && $da( 'fonts/instrument-latin.woff2' ) ) : ?>
@font-face{font-family:Sofia;src:url(<?php echo esc_url( "$basis/fonts/sofia-latin.woff2?v=2" ); ?>) format("woff2");font-weight:900;font-display:swap}
@font-face{font-family:Instrument;src:url(<?php echo esc_url( "$basis/fonts/instrument-latin.woff2?v=2" ); ?>) format("woff2");font-weight:400 700;font-display:swap}
<?php endif; ?>
*{box-sizing:border-box}
body{min-height:100vh;margin:0;border-top:1rem solid #00803c;background:#fff;color:#0a1210;font:1.0625rem/1.55 Instrument,system-ui,sans-serif}
.innen{max-width:42rem;margin:0 auto;padding:1.5rem 1.25rem 3rem}
.marke,h1,li>a{font-family:Sofia,"Arial Narrow",Impact,sans-serif;font-weight:900;line-height:1.02}
.marke{margin:0;font-size:1.75rem}
h1{margin:3rem 0 0;font-size:clamp(2.4rem,11vw,4rem);text-wrap:balance}
h2{margin:2.5rem 0 0;font-size:1.0625rem}
p{margin:1rem 0 0}
ul{margin:1.5rem 0 0;padding:0;list-style:none;border-top:1px solid #d3dad5}
li{padding:1.1rem 0;border-bottom:1px solid #d3dad5}
li>a{font-size:1.75rem;text-decoration:none}
li>a:hover{text-decoration:underline;text-decoration-thickness:.08em}
li p{margin:.4rem 0 0;color:#4c5952}
a{color:inherit}
.reihe{display:flex;flex-wrap:wrap;gap:.6rem;margin-top:.35rem}
input{flex:1 1 12rem;min-width:0;padding:.7rem .8rem;border:2px solid #0a1210;border-radius:0;background:#fff;color:inherit;font:inherit}
.knopf{display:inline-block;padding:.8rem 1.2rem;border:0;border-radius:0;background:#0a1210;color:#fff;font:600 1.0625rem/1.4 Instrument,system-ui,sans-serif;text-decoration:none;cursor:pointer}
.falsch{color:#c8102e;font-weight:600}
:focus-visible{outline:3px solid #00803c;outline-offset:3px}
footer{margin-top:3.5rem;font-size:.9375rem}
footer a{margin-right:1.25rem}
</style>
</head>
<body>
<div class="innen">
<p class="marke"><?php echo esc_html( $name ); ?></p>
<main>
<h1><?php echo esc_html( $titel ); ?></h1>
<?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- in den Funktionen darüber maskiert ?>
</main>
<?php echo $links !== '' ? '<footer>' . $links . '</footer>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- oben maskiert ?>
</div>
</body>
</html>
	<?php
	exit;
}

/* ---------------------------------------------------------------------------
 * Aufräumen: 30 Tage nach dem Ende verschwindet ein Zugang mit allen Besuchszeiten.
 * ------------------------------------------------------------------------- */
function dcw_ga_loeschen( $ids ) {
	$alle = dcw_ga_alle();
	foreach ( $ids as $id ) {
		unset( $alle[ $id ] );
		delete_option( 'dcw_gast_' . $id );
		delete_transient( 'dcw_gast_pw_' . $id );
	}
	update_option( 'dcw_gaeste', $alle, false );
}
add_action( 'dcw_af_taeglich', function () {
	$alt = array_keys( array_filter( dcw_ga_alle(), fn( $g ) => $g['bis'] < time() - DCW_GA_NACHLAUF ) );
	if ( $alt ) {
		dcw_ga_loeschen( $alt );
	}
} );
