<?php
defined( 'ABSPATH' ) || exit;

/**
 * Eigene Cookie- und Datenschutz-Einwilligung.
 *
 * Grundsätze (TDDDG § 25, DSGVO):
 * - Nichts Externes lädt ohne Zustimmung. Einbettungen (YouTube, X …) stehen als Platzhalter im Text und laden erst nach einem Klick
 *   oder wenn "Externe Medien" erlaubt wurde.
 * - "Alle akzeptieren" und "Nur notwendige" sind gleich groß und gleich auffällig.
 * - Die Auswahl lässt sich jederzeit über "Cookie-Einstellungen" in der Fußzeile ändern.
 * - Gespeichert wird nur die Auswahl selbst, als technisch notwendiges Cookie
 *   "dcw_einwilligung" für 180 Tage. Kein Tracking, keine Daten an Dritte.
 *
 * Die Entscheidung fällt komplett im Browser, damit die Seite auch hinter einem
 * Seiten-Cache funktioniert.
 */

/**
 * Alle Dienste, die eingebettet werden können. Aus dieser Liste entstehen der Banner-Text,
 * die Platzhalter-Hinweise und die Zuordnung der Adressen. Neuer Dienst = hier eintragen
 * und unter Einstellungen → Einwilligung speichern (die Version steigt dann von selbst).
 *
 * usa: Der Anbieter sitzt in den USA oder überträgt Daten dorthin.
 */
function dcw_ew_anbieter() {
	return apply_filters( 'dcw_ew_anbieter', array(
		'YouTube'     => array( 'hosts' => array( 'youtube.com', 'youtu.be', 'youtube-nocookie.com' ), 'sitz' => 'Google Ireland Ltd., Dublin', 'usa' => true, 'datenschutz' => 'https://policies.google.com/privacy' ),
		'X'           => array( 'hosts' => array( 'x.com', 'twitter.com' ), 'sitz' => 'X Internet Unlimited Company, Dublin', 'usa' => true, 'datenschutz' => 'https://x.com/de/privacy' ),
		'Vimeo'       => array( 'hosts' => array( 'vimeo.com' ), 'sitz' => 'Vimeo.com, Inc., New York', 'usa' => true, 'datenschutz' => 'https://vimeo.com/legal/privacy/policy' ),
		'Instagram'   => array( 'hosts' => array( 'instagram.com' ), 'sitz' => 'Meta Platforms Ireland Ltd., Dublin', 'usa' => true, 'datenschutz' => 'https://privacycenter.instagram.com/policy' ),
		'Spotify'     => array( 'hosts' => array( 'open.spotify.com' ), 'sitz' => 'Spotify AB, Stockholm', 'usa' => true, 'datenschutz' => 'https://www.spotify.com/de/legal/privacy-policy/' ),
		'Bluesky'     => array( 'hosts' => array( 'bsky.app' ), 'sitz' => 'Bluesky Social PBC, USA', 'usa' => true, 'datenschutz' => 'https://bsky.social/about/support/privacy-policy' ),
	) );
}

/** Ordnet eine Adresse einem bekannten Dienst zu. Unbekannte Dienste heißen nach ihrem Host. */
function dcw_ew_anbieter_fuer( $url ) {
	$host = wp_parse_url( $url, PHP_URL_HOST );
	$host = $host ? strtolower( preg_replace( '/^(www|m)\./', '', $host ) ) : '';
	foreach ( dcw_ew_anbieter() as $name => $a ) {
		foreach ( $a['hosts'] as $hh ) {
			if ( $host === $hh || substr( $host, -strlen( '.' . $hh ) ) === '.' . $hh ) {
				return $name;
			}
		}
	}
	return $host ? $host : 'einem externen Dienst';
}

/** "A, B und C" */
function dcw_ew_aufzaehlung( $namen ) {
	$namen = array_values( $namen );
	$letzt = array_pop( $namen );
	return $namen ? implode( ', ', $namen ) . ' und ' . $letzt : (string) $letzt;
}

function dcw_ew_einstellungen() {
	$d = get_option( 'dcw_einwilligung', array() );
	return wp_parse_args( is_array( $d ) ? $d : array(), array(
		'banner'  => '1',
		'version' => '1',
		'text'    => 'Wir nutzen keine Tracker und keine Werbung. Inhalte von YouTube, X, Vimeo, Instagram, Spotify und Bluesky laden erst, wenn du zustimmst. Dann geht deine IP-Adresse an diese Dienste. Sie können Daten in die USA übermitteln, wo Behörden darauf zugreifen können, ohne dass du dich wirksam dagegen wehren kannst. Deine Auswahl kannst du jederzeit über „Cookie-Einstellungen“ ändern.',
	) );
}

add_action( 'admin_menu', function () {
	add_options_page( 'Datenschutz-Einwilligung', 'Einwilligung', 'manage_options', 'dcw-einwilligung', 'dcw_ew_seite' );
} );

add_action( 'admin_init', function () {
	register_setting( 'dcw_einwilligung', 'dcw_einwilligung', array(
		'type'              => 'array',
		'sanitize_callback' => function ( $w ) {
			static $ergebnis = null; // WordPress ruft den Callback beim ersten Speichern doppelt auf.
			if ( $ergebnis !== null ) {
				return $ergebnis;
			}
			$w   = is_array( $w ) ? $w : array();
			$alt = dcw_ew_einstellungen();
			$neu = array(
				'banner'  => empty( $w['banner'] ) ? '0' : '1',
				'version' => (string) max( 1, absint( $w['version'] ?? 1 ) ),
				'text'    => sanitize_textarea_field( $w['text'] ?? '' ),
			);
			// Geänderter Text oder neue Dienste = neue Version, damit alle neu gefragt werden.
			// Der alte Stand bleibt im Verlauf als Nachweis, was Besucher wann gesehen haben.
			$anbieter  = implode( ', ', array_keys( dcw_ew_anbieter() ) );
			$geaendert = $neu['text'] !== $alt['text'] || get_option( 'dcw_einwilligung_anbieter' ) !== $anbieter;
			if ( $geaendert && get_option( 'dcw_einwilligung_anbieter' ) !== false && (int) $neu['version'] <= (int) $alt['version'] ) {
				$neu['version'] = (string) ( (int) $alt['version'] + 1 );
			}
			if ( $geaendert || $neu['version'] !== $alt['version'] ) {
				$verlauf   = get_option( 'dcw_einwilligung_verlauf', array() );
				$verlauf   = is_array( $verlauf ) ? $verlauf : array();
				$verlauf[] = array(
					'version'  => $neu['version'],
					'ab'       => time(),
					'text'     => $neu['text'],
					'anbieter' => $anbieter,
				);
				update_option( 'dcw_einwilligung_verlauf', $verlauf, false );
				update_option( 'dcw_einwilligung_anbieter', $anbieter, false );
			}
			$ergebnis = $neu;
			return $neu;
		},
		'default'           => array(),
	) );
} );

function dcw_ew_seite() {
	$d = dcw_ew_einstellungen();
	?>
	<div class="wrap">
		<h1>Datenschutz-Einwilligung</h1>
		<p>Externe Grafiken und Einbettungen laden immer erst nach Zustimmung. Hier stellst du ein, ob Besucher auf Seiten mit solchen Inhalten von selbst gefragt werden.</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'dcw_einwilligung' ); ?>
			<table class="form-table" role="presentation">
				<tr><th>Hinweis auf Seiten mit externen Inhalten</th>
					<td><label><input type="checkbox" name="dcw_einwilligung[banner]" value="1" <?php checked( $d['banner'], '1' ); ?>> Einwilligungs-Hinweis anzeigen</label>
					<p class="description">Ohne Hinweis bleibt es bei der Zwei-Klick-Lösung: Jede Grafik lädt erst nach einem Klick.</p></td></tr>
				<tr><th><label for="dcw-ew-text">Text im Hinweis</label></th>
					<td><textarea id="dcw-ew-text" class="large-text" rows="4" name="dcw_einwilligung[text]"><?php echo esc_textarea( $d['text'] ); ?></textarea></td></tr>
				<tr><th><label for="dcw-ew-version">Version</label></th>
					<td><input id="dcw-ew-version" type="number" min="1" name="dcw_einwilligung[version]" value="<?php echo esc_attr( $d['version'] ); ?>">
					<p class="description">Steigt von selbst, wenn sich der Text oder die Liste der Dienste ändert. Dann werden alle Besucher neu gefragt.</p></td></tr>
			</table>
			<?php submit_button( 'Speichern' ); ?>
		</form>
		<h2>Eingebundene Dienste</h2>
		<p>Diese Liste erscheint im Hinweis und gehört so auch in die Datenschutzerklärung.</p>
		<table class="widefat striped"><thead><tr><th>Dienst</th><th>Anbieter</th><th>USA</th><th>Datenschutz</th></tr></thead><tbody>
		<?php foreach ( dcw_ew_anbieter() as $name => $a ) : ?>
			<tr><td><?php echo esc_html( $name ); ?></td><td><?php echo esc_html( $a['sitz'] ); ?></td><td><?php echo $a['usa'] ? 'ja' : 'nein'; ?></td><td><a href="<?php echo esc_url( $a['datenschutz'] ); ?>"><?php echo esc_html( $a['datenschutz'] ); ?></a></td></tr>
		<?php endforeach; ?>
		</tbody></table>
		<h2>Verlauf der Hinweistexte</h2>
		<?php $verlauf = array_reverse( (array) get_option( 'dcw_einwilligung_verlauf', array() ) ); ?>
		<?php if ( ! $verlauf ) : ?>
			<p>Noch kein Eintrag. Der erste entsteht beim ersten Speichern.</p>
		<?php else : ?>
			<table class="widefat striped"><thead><tr><th>Version</th><th>Gültig ab</th><th>Text</th><th>Dienste</th></tr></thead><tbody>
			<?php foreach ( $verlauf as $v ) : ?>
				<tr><td><?php echo esc_html( $v['version'] ); ?></td><td><?php echo esc_html( wp_date( 'j.n.Y H:i', $v['ab'] ) ); ?></td><td><?php echo esc_html( $v['text'] ); ?></td><td><?php echo esc_html( $v['anbieter'] ?? '' ); ?></td></tr>
			<?php endforeach; ?>
			</tbody></table>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Platzhalter für externe Inhalte. Das eigentliche HTML steckt in einem
 * <template>, das der Browser nicht ausführt, bis die Einwilligung da ist.
 *
 * @param string $html     Das externe HTML (iframe, Skript …).
 * @param string $anbieter Name des Dienstes für den Hinweis.
 * @param string $link     Direktlink zum Inhalt beim Anbieter (optional).
 * @param int    $hoehe    Platzhalterhöhe in Pixeln, damit der Text nicht springt.
 */
function dcw_extern_platzhalter( $html, $anbieter, $link = '', $hoehe = 0 ) {
	$ds    = get_privacy_policy_url();
	$liste = dcw_ew_anbieter();
	$info  = $liste[ $anbieter ] ?? null;
	$usa   = $info ? $info['usa'] : true;
	$stil  = $hoehe ? ' style="min-height:' . (int) $hoehe . 'px"' : '';
	$out   = '<div class="dcw-extern" data-dcw-anbieter="' . esc_attr( $anbieter ) . '"' . ( $info ? ' data-dcw-bekannt' : '' ) . $stil . '>';
	$out  .= '<template class="dcw-extern__vorlage">' . $html . '</template>';
	$out  .= '<div class="dcw-extern__hinweis">';
	$out  .= '<p class="dcw-extern__titel">Inhalt von ' . esc_html( $anbieter ) . '</p>';
	$out  .= '<p class="dcw-extern__text">Beim Laden werden Daten wie deine IP-Adresse an ' . esc_html( $anbieter ) . ' übertragen. Der Dienst kann dabei eigene Cookies setzen'
		. ( $usa ? ' und Daten in die USA übermitteln. Dort können Behörden darauf zugreifen, ohne dass du dich wirksam dagegen wehren kannst. Mit dem Laden stimmst du auch dieser Übermittlung zu' : '' ) . '.'
		. ( $info ? ' <a href="' . esc_url( $info['datenschutz'] ) . '" target="_blank" rel="noopener noreferrer">Datenschutz bei ' . esc_html( $anbieter ) . '</a>' : '' )
		. ( $ds ? ' · <a href="' . esc_url( $ds ) . '">Unsere Datenschutzerklärung</a>' : '' ) . '</p>';
	$out  .= '<p class="dcw-extern__aktionen"><button type="button" class="dcw-extern__laden">Inhalt laden</button>';
	$out  .= '<label class="dcw-extern__immer"><input type="checkbox"> Externe Medien aller Dienste immer laden (' . esc_html( dcw_ew_aufzaehlung( array_keys( $liste ) ) ) . '). Änderbar über „Cookie-Einstellungen“.</label></p>';
	if ( $link ) {
		$out .= '<p class="dcw-extern__link"><a href="' . esc_url( $link ) . '" target="_blank" rel="noopener noreferrer">Direkt bei ' . esc_html( $anbieter ) . ' ansehen</a></p>';
	}
	$out .= '</div></div>';
	return $out;
}

/**
 * Eingebettete Inhalte aus dem Editor (YouTube, X, Vimeo …) bekommen denselben Platzhalter.
 */
add_filter( 'embed_oembed_html', function ( $html, $url ) {
	if ( is_admin() || wp_is_json_request() ) {
		return $html;
	}
	$anbieter = dcw_ew_anbieter_fuer( $url );
	if ( is_feed() ) {
		// Feedreader kennen unsere Einwilligung nicht, deshalb dort nur ein Link.
		return '<p><a href="' . esc_url( $url ) . '">Inhalt bei ' . esc_html( $anbieter ) . ' ansehen</a></p>';
	}
	if ( $anbieter === 'YouTube' ) {
		// Datensparsamere Variante. Ersetzt die Einwilligung nicht, setzt aber weniger Cookies.
		$html = str_replace( array( 'www.youtube.com/embed/', '//youtube.com/embed/' ), array( 'www.youtube-nocookie.com/embed/', '//www.youtube-nocookie.com/embed/' ), $html );
	}
	return dcw_extern_platzhalter( $html, $anbieter, $url );
}, 99, 2 );

/**
 * Fremde iframes und Skripte, die von Hand in einen HTML-Block geschrieben wurden,
 * bekommen ebenfalls einen Platzhalter. Eigene Adressen bleiben unberührt.
 */
add_filter( 'render_block', function ( $inhalt, $block ) {
	if ( is_admin() || wp_is_json_request() || ! in_array( $block['blockName'] ?? '', array( 'core/html', 'core/freeform', '', null ), true ) ) {
		return $inhalt;
	}
	if ( strpos( $inhalt, 'dcw-extern__vorlage' ) !== false ) {
		return $inhalt;
	}
	// Alle fremden Adressen im Block sammeln, nicht nur die erste.
	$eigen = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$fremd = array();
	$tags  = new WP_HTML_Tag_Processor( $inhalt );
	while ( $tags->next_tag() ) {
		$src  = in_array( $tags->get_tag(), array( 'IFRAME', 'SCRIPT' ), true ) ? $tags->get_attribute( 'src' ) : null;
		$host = is_string( $src ) ? wp_parse_url( trim( $src ), PHP_URL_HOST ) : '';
		if ( $host && strcasecmp( $host, $eigen ) !== 0 ) {
			$fremd[ dcw_ew_anbieter_fuer( trim( $src ) ) ] = trim( $src );
		}
	}
	if ( ! $fremd ) {
		return $inhalt;
	}
	$name = dcw_ew_aufzaehlung( array_keys( $fremd ) ); // Mehrere Anbieter: gilt als unbekannt, lädt nur einzeln.
	$m    = array( 2 => reset( $fremd ) );
	if ( is_feed() ) {
		return '<p><a href="' . esc_url( $m[2] ) . '">Inhalt bei ' . esc_html( dcw_ew_anbieter_fuer( $m[2] ) ) . ' ansehen</a></p>';
	}
	return dcw_extern_platzhalter( $inhalt, $name );
}, 20, 2 );

/**
 * Link für Fußzeile oder Datenschutzerklärung, öffnet die Einstellungen erneut.
 */
function dcw_einwilligung_link( $text = 'Cookie-Einstellungen' ) {
	return '<button type="button" class="dcw-einwilligung-oeffnen">' . esc_html( $text ) . '</button>';
}
add_shortcode( 'cookie_einstellungen', function () {
	return dcw_einwilligung_link();
} );

add_action( 'wp_enqueue_scripts', function () {
	$d = dcw_ew_einstellungen();
	wp_enqueue_style( 'dcw-einwilligung', DCW_URL . 'assets/einwilligung.css', array(), DCW_VERSION );
	wp_enqueue_script( 'dcw-einwilligung', DCW_URL . 'assets/einwilligung.js', array(), DCW_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_localize_script( 'dcw-einwilligung', 'dcwEinwilligung', array(
		'version' => (int) $d['version'],
		'banner'  => $d['banner'] === '1',
	) );
} );

add_action( 'wp_footer', function () {
	$d  = dcw_ew_einstellungen();
	$ds = get_privacy_policy_url();
	$im = get_page_by_path( 'impressum' );
	?>
	<div class="dcw-einwilligung" role="dialog" aria-modal="false" aria-labelledby="dcw-ew-titel" aria-describedby="dcw-ew-text" tabindex="-1" hidden>
		<div class="dcw-einwilligung__innen">
			<p id="dcw-ew-titel" class="dcw-einwilligung__titel">Cookie-Einstellungen</p>
			<p id="dcw-ew-text" class="dcw-einwilligung__text"><?php echo esc_html( $d['text'] ); ?></p>
			<div class="dcw-einwilligung__auswahl" hidden>
				<label><input type="checkbox" checked disabled> <span><strong>Notwendig</strong>: speichert nur deine Auswahl (Cookie „dcw_einwilligung“, 180 Tage).</span></label>
				<?php
			$alle = dcw_ew_anbieter();
			$usa  = array_keys( array_filter( $alle, function ( $a ) {
				return $a['usa'];
			} ) );
			?>
			<label><input type="checkbox" class="dcw-einwilligung__medien"> <span><strong>Externe Medien</strong>: Inhalte von <?php echo esc_html( dcw_ew_aufzaehlung( array_keys( $alle ) ) ); ?> laden automatisch. Dabei werden Daten wie deine IP-Adresse an diese Dienste übertragen, sie können eigene Cookies setzen.<?php if ( $usa && strpos( $d['text'], 'USA' ) === false ) : // Steht der Hinweis schon oben im Text, hier nicht wiederholen. ?> <?php echo esc_html( dcw_ew_aufzaehlung( $usa ) ); ?> können Daten in die USA übermitteln, wo Behörden darauf zugreifen können, ohne dass du dich wirksam dagegen wehren kannst.<?php endif; ?> Einzelheiten zu jedem Dienst stehen in der Datenschutzerklärung.</span></label>
			</div>
			<div class="dcw-einwilligung__knoepfe">
				<button type="button" class="dcw-einwilligung__knopf" data-dcw-wahl="alle">Alle akzeptieren</button>
				<button type="button" class="dcw-einwilligung__knopf" data-dcw-wahl="notwendig">Nur notwendige</button>
				<button type="button" class="dcw-einwilligung__knopf dcw-einwilligung__knopf--leise" data-dcw-wahl="anpassen">Einstellungen</button>
				<button type="button" class="dcw-einwilligung__knopf" data-dcw-wahl="speichern" hidden>Auswahl speichern</button>
			</div>
			<p class="dcw-einwilligung__links">
				<?php if ( $ds ) : ?><a href="<?php echo esc_url( $ds ); ?>">Datenschutz</a><?php endif; ?>
				<?php if ( $im && $im->post_status === 'publish' ) : ?><?php echo $ds ? ' · ' : ''; ?><a href="<?php echo esc_url( get_permalink( $im ) ); ?>">Impressum</a><?php endif; ?>
			</p>
		</div>
	</div>
	<?php
}, 50 );
