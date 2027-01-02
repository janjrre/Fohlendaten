<?php
defined( 'ABSPATH' ) || exit;

/**
 * Menü „Besucher“: was gelesen wird und woher die Besuche kommen. Gezählt wird in inc/zaehler.php.
 */

define( 'DCW_ZL_ABSCHNITT', 'Zählung der Seitenaufrufe' ); // So heißt der Abschnitt in der Datenschutzerklärung. Ohne ihn lässt sich der Zähler nicht einschalten.

add_action( 'admin_menu', function () {
	$haken = add_menu_page( 'Besucher', 'Besucher', 'manage_options', 'dcw-zaehler', 'dcw_zl_seite', 'dashicons-chart-bar', 3 );
	add_action( 'admin_print_styles-' . $haken, function () {
		wp_enqueue_style( 'dcw-zaehler', DCW_URL . 'assets/zaehler.css', array(), DCW_VERSION );
	} );
} );

function dcw_zl_url( $mehr = array() ) {
	return add_query_arg( array( 'page' => 'dcw-zaehler' ) + $mehr, admin_url( 'admin.php' ) );
}

/* ---------------------------------------------------------------------------
 * Ein- und ausschalten
 * ------------------------------------------------------------------------- */

/** Steht der Zähler in der veröffentlichten Datenschutzerklärung? */
function dcw_zl_erklaert() {
	$seite = get_page_by_path( 'datenschutz' );
	return $seite && 'publish' === $seite->post_status && str_contains( $seite->post_content, DCW_ZL_ABSCHNITT );
}

/** Rückgabe: „an“, „aus“ oder „datenschutz“, wenn er deshalb nicht angehen darf. */
function dcw_zl_schalten( $an ) {
	$d = dcw_zl_einstellungen();
	if ( $an ) {
		if ( ! dcw_zl_erklaert() ) {
			return 'datenschutz';
		}
		dcw_zl_tabelle_anlegen();
		$d['seit']       = $d['seit'] ?: wp_date( 'Y-m-d' );
		$d['schluessel'] = $d['schluessel'] ?: wp_generate_password( 40, false, false );
	}
	$d['an'] = $an ? 1 : 0;
	update_option( 'dcw_zaehler', $d, true );
	return $an ? 'an' : 'aus';
}

add_action( 'admin_post_dcw_zl_schalten', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Keine Berechtigung.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'dcw_zl_schalten' );
	wp_safe_redirect( dcw_zl_url( array( 'fertig' => dcw_zl_schalten( ! empty( $_POST['an'] ) ) ) ) );
	exit;
} );

/* ---------------------------------------------------------------------------
 * Auswerten
 * ------------------------------------------------------------------------- */

/** Zeitraum aus der Adresse: 7, 30, 365, ein Tag (2027-01-09) oder ein Monat (2027-01). Dazu der gleich lange davor. */
function dcw_zl_zeitraum( $wahl ) {
	$heute = current_datetime()->setTime( 0, 0 );
	$tag   = DateTimeImmutable::createFromFormat( '!Y-m-d', $wahl, wp_timezone() );
	$monat = DateTimeImmutable::createFromFormat( '!Y-m', $wahl, wp_timezone() );
	if ( $tag && $tag->format( 'Y-m-d' ) === $wahl && $tag <= $heute ) {
		$z = array( 'von' => $tag, 'bis' => $tag, 'vor' => $tag->modify( '-1 day' ), 'name' => wp_date( 'l, j. F Y', $tag->getTimestamp() ), 'davor' => 'am Tag davor' );
	} elseif ( $monat && $monat->format( 'Y-m' ) === $wahl && $monat <= $heute ) {
		$z = array( 'von' => $monat, 'bis' => min( $heute, $monat->modify( 'last day of this month' ) ), 'vor' => $monat->modify( '-1 month' ), 'name' => wp_date( 'F Y', $monat->getTimestamp() ), 'davor' => 'im Monat davor' );
	} elseif ( '365' === $wahl ) {
		$von = $heute->modify( 'first day of this month' )->modify( '-11 months' );
		$z   = array( 'von' => $von, 'bis' => $heute, 'vor' => $von->modify( '-12 months' ), 'name' => '12 Monate', 'davor' => 'in den 12 Monaten davor' );
	} else {
		$wahl = '30' === $wahl ? '30' : '7';
		$von  = $heute->modify( '-' . ( (int) $wahl - 1 ) . ' days' );
		$z    = array( 'von' => $von, 'bis' => $heute, 'vor' => $von->modify( "-$wahl days" ), 'name' => "$wahl Tage", 'davor' => "in den $wahl Tagen davor" );
	}
	$z['wahl']    = $wahl;
	$z['vor_bis'] = $z['von']->modify( '-1 day' );
	return $z;
}

/** Summe je Wert zwischen zwei Tagen, die größten zuerst: array( wert, titel, zahl ). */
function dcw_zl_summen( $art, $von, $bis ) {
	global $wpdb;
	$t = dcw_zl_tabelle();
	return array_map( fn( $z ) => array( 'zahl' => (int) $z['zahl'] ) + $z, (array) $wpdb->get_results( $wpdb->prepare( "SELECT wert, MAX(titel) AS titel, SUM(zahl) AS zahl FROM $t WHERE art = %s AND tag BETWEEN %s AND %s GROUP BY wert ORDER BY SUM(zahl) DESC, wert ASC", $art, $von->format( 'Y-m-d' ), $bis->format( 'Y-m-d' ) ), ARRAY_A ) ); // phpcs:ignore WordPress.DB
}

/** Aufrufe je Tag, bei zwölf Monaten je Monat. Tage ohne Aufruf stehen mit 0 da. */
function dcw_zl_verlauf( $z ) {
	global $wpdb;
	$t   = dcw_zl_tabelle();
	$wie = '365' === $z['wahl'] ? 'Y-m' : 'Y-m-d';
	$aus = array();
	for ( $tag = $z['von']; $tag <= $z['bis']; $tag = $tag->modify( 'Y-m' === $wie ? '+1 month' : '+1 day' ) ) {
		$aus[ $tag->format( $wie ) ] = 0;
	}
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT tag, SUM(zahl) AS zahl FROM $t WHERE art = 's' AND tag BETWEEN %s AND %s GROUP BY tag", $z['von']->format( 'Y-m-d' ), $z['bis']->format( 'Y-m-d' ) ) ) as $r ) { // phpcs:ignore WordPress.DB
		$aus[ substr( $r->tag, 0, strlen( gmdate( $wie ) ) ) ] += (int) $r->zahl;
	}
	return $aus;
}

function dcw_zl_bereiche() {
	return array( 'alle' => 'Alle', 'beitraege' => 'Beiträge', 'spiele' => 'Spiele', 'leute' => 'Spieler und Trainer', 'uebrige' => 'Startseite und Übriges' );
}

/** Ordnet jede Seite einem Bereich zu und gibt Beiträgen und Seiten ihren Titel von heute. */
function dcw_zl_seiten( $zeilen ) {
	global $wpdb;
	$da = array();
	foreach ( $wpdb->get_results( "SELECT post_name, post_title, post_type FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ( 'post', 'page' ) AND post_name <> ''" ) as $p ) { // phpcs:ignore WordPress.DB
		$da[ '/' . $p->post_name . '/' ] = $p;
	}
	$wurzel = untrailingslashit( dcw_zl_zu_hause()['weg'] );
	foreach ( $zeilen as &$z ) {
		$pfad = '/' . ltrim( substr( $z['wert'], strlen( $wurzel ) ), '/' );
		$p    = $da[ $pfad ] ?? null;
		if ( '/' === $pfad ) {
			$z['titel'] = 'Startseite';
		} elseif ( $p && '' !== $p->post_title ) {
			$z['titel'] = wp_strip_all_tags( $p->post_title );
		}
		$z['titel']   = $z['titel'] ?: $z['wert'];
		$z['bereich'] = $p && 'post' === $p->post_type ? 'beitraege' : ( preg_match( '#^/saison/\d{4}-\d{2}/[^/]+/$#', $pfad ) ? 'spiele' : ( preg_match( '#^/(?:gladbacher|spieler|trainer|torjaeger|schiedsrichter)/[^/]+/$#', $pfad ) ? 'leute' : 'uebrige' ) );
	}
	return $zeilen;
}

/* ---------------------------------------------------------------------------
 * Ausgabe
 * ------------------------------------------------------------------------- */

function dcw_zl_zahl( $n, $eins, $viele ) {
	return number_format_i18n( $n ) . ' ' . ( 1 === $n ? $eins : $viele );
}

function dcw_zl_seite() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- nur Anzeige
	$fertig  = isset( $_GET['fertig'] ) ? sanitize_key( wp_unslash( $_GET['fertig'] ) ) : '';
	$wahl    = isset( $_GET['zeit'] ) ? sanitize_key( wp_unslash( $_GET['zeit'] ) ) : '7';
	$bereich = isset( $_GET['bereich'] ) ? sanitize_key( wp_unslash( $_GET['bereich'] ) ) : 'alle';
	$ganz    = ! empty( $_GET['ganz'] );
	// phpcs:enable
	$d      = dcw_zl_einstellungen();
	$texte  = array(
		'an'          => array( 'success', 'Der Zähler ist an.' ),
		'aus'         => array( 'success', 'Der Zähler ist aus. Was er bis jetzt gezählt hat, bleibt stehen.' ),
		'datenschutz' => array( 'error', 'Der Zähler bleibt aus, denn in der Datenschutzerklärung fehlt der Abschnitt „' . DCW_ZL_ABSCHNITT . '“.' ),
	);
	echo '<div class="wrap dcw-zl"><h1>Besucher</h1>';
	if ( isset( $texte[ $fertig ] ) ) {
		echo '<div class="notice notice-' . esc_attr( $texte[ $fertig ][0] ) . '" role="status"><p>' . esc_html( $texte[ $fertig ][1] ) . '</p></div>';
	}
	if ( $d['an'] && ! dcw_zl_erklaert() ) {
		echo '<div class="notice notice-error" role="alert"><p><strong>In der Datenschutzerklärung fehlt der Abschnitt „' . esc_html( DCW_ZL_ABSCHNITT ) . '“.</strong> Setz ihn wieder ein oder schalte den Zähler unten aus.</p></div>';
	}
	if ( $d['an'] && ! dcw_zl_an() ) {
		echo '<div class="notice notice-info"><p>Solange die <a href="' . esc_url( admin_url( 'options-general.php?page=dcw-start' ) ) . '">Hinweisseite</a> an ist, zählt er noch nicht.</p></div>';
	}
	if ( $d['seit'] ) {
		dcw_zl_uebersicht( dcw_zl_zeitraum( $wahl ), isset( dcw_zl_bereiche()[ $bereich ] ) ? $bereich : 'alle', $ganz, $d );
	} else {
		echo '<p>Hier siehst du, welche Seiten gelesen werden und woher die Besuche kommen. Der Zähler ist noch aus.</p>';
	}
	dcw_zl_erklaerung( $d );
	echo '</div>';
}

function dcw_zl_uebersicht( $z, $bereich, $ganz, $d ) {
	$hier    = fn( $mehr ) => dcw_zl_url( $mehr + array( 'zeit' => $z['wahl'] ) );
	$heute   = wp_date( 'Y-m-d' );
	$seiten  = dcw_zl_seiten( dcw_zl_summen( 's', $z['von'], $z['bis'] ) );
	$quellen = dcw_zl_summen( 'h', $z['von'], $z['bis'] );
	$vorher  = $d['seit'] <= $z['vor']->format( 'Y-m-d' );
	$kacheln = array(
		'Seitenaufrufe' => array( $seiten, 's' ),
		'Besuche'       => array( $quellen, 'h' ),
	);

	echo '<nav class="dcw-zl-wahl" aria-label="Zeitraum">';
	foreach ( array( $heute => 'Heute', '7' => '7 Tage', '30' => '30 Tage', '365' => '12 Monate' ) as $wert => $wort ) {
		echo '<a href="' . esc_url( dcw_zl_url( array( 'zeit' => $wert ) ) ) . '"' . ( (string) $wert === $z['wahl'] ? ' aria-current="page"' : '' ) . '>' . esc_html( $wort ) . '</a>';
	}
	echo '</nav>';
	if ( ! in_array( $z['wahl'], array( '7', '30', '365' ), true ) ) {
		echo '<h2>' . esc_html( $z['name'] ) . '</h2>';
	}

	echo '<dl class="dcw-zl-zahlen">';
	foreach ( $kacheln as $name => list( $zeilen, $art ) ) {
		echo '<div><dt>' . esc_html( $name ) . '</dt><dd><b>' . esc_html( number_format_i18n( array_sum( array_column( $zeilen, 'zahl' ) ) ) ) . '</b>';
		if ( $vorher ) {
			echo ' <span>' . esc_html( number_format_i18n( array_sum( array_column( dcw_zl_summen( $art, $z['vor'], $z['vor_bis'] ), 'zahl' ) ) ) . ' ' . $z['davor'] ) . '</span>';
		}
		echo '</dd></div>';
	}
	echo '</dl>';
	if ( $d['seit'] > $z['von']->format( 'Y-m-d' ) ) {
		echo '<p class="description">Gezählt wird seit dem ' . esc_html( wp_date( 'j. F Y', strtotime( $d['seit'] . ' 12:00' ) ) ) . '.</p>';
	}
	if ( ! $seiten ) {
		echo '<p>In dieser Zeit hat noch niemand eine Seite aufgerufen.</p>';
		return;
	}
	if ( $z['von'] < $z['bis'] ) {
		dcw_zl_kurve( $z );
	}

	echo '<div class="dcw-zl-spalten"><section><h2>Was gelesen wird</h2><nav class="dcw-zl-wahl ist-klein" aria-label="Bereich">';
	foreach ( dcw_zl_bereiche() as $wert => $wort ) {
		$n = array_sum( array_column( 'alle' === $wert ? $seiten : array_filter( $seiten, fn( $s ) => $s['bereich'] === $wert ), 'zahl' ) );
		echo '<a href="' . esc_url( $hier( array( 'bereich' => $wert ) ) ) . '"' . ( $wert === $bereich ? ' aria-current="page"' : '' ) . '>' . esc_html( $wort ) . ' <span>' . esc_html( number_format_i18n( $n ) ) . '</span></a>';
	}
	echo '</nav>';
	$liste = 'alle' === $bereich ? $seiten : array_values( array_filter( $seiten, fn( $s ) => $s['bereich'] === $bereich ) );
	$zeige = $ganz ? $liste : array_slice( $liste, 0, 25 );
	dcw_zl_tabelle_zeigen( 'Seite', 'Aufrufe', array_map( fn( $s ) => array( 'name' => $s['titel'], 'klein' => '/' === $s['wert'] || $s['titel'] === $s['wert'] ? '' : $s['wert'], 'link' => home_url( substr( $s['wert'], strlen( untrailingslashit( dcw_zl_zu_hause()['weg'] ) ) ) ), 'zahl' => $s['zahl'] ), $zeige ) );
	if ( count( $zeige ) < count( $liste ) ) {
		echo '<p><a class="button" href="' . esc_url( $hier( array( 'bereich' => $bereich, 'ganz' => 1 ) ) ) . '">Alle ' . esc_html( number_format_i18n( count( $liste ) ) ) . ' Seiten zeigen</a></p>';
	}
	echo '</section><section><h2>Woher die Besuche kommen</h2>';
	dcw_zl_tabelle_zeigen( 'Herkunft', 'Besuche', array_map( fn( $q ) => array( 'name' => '' === $q['wert'] ? 'Direkt oder unbekannt' : $q['wert'], 'klein' => '' === $q['wert'] ? 'Adresse eingetippt, Lesezeichen oder eine App wie WhatsApp, die nichts verrät' : '', 'link' => '', 'zahl' => $q['zahl'] ), $quellen ) );
	$programme = array_sum( array_column( dcw_zl_summen( 'p', $z['von'], $z['bis'] ), 'zahl' ) );
	if ( $programme ) {
		echo '<p class="description">Nicht mitgezählt: ' . esc_html( dcw_zl_zahl( $programme, 'Abruf', 'Abrufe' ) ) . ' durch Suchmaschinen und andere Programme.</p>';
	}
	echo '</section></div>';
}

function dcw_zl_tabelle_zeigen( $links, $rechts, $zeilen ) {
	if ( ! $zeilen ) {
		echo '<p>Hier ist noch nichts.</p>';
		return;
	}
	$meiste = max( array_column( $zeilen, 'zahl' ) );
	echo '<table class="dcw-zl-liste"><thead><tr><th scope="col">' . esc_html( $links ) . '</th><th scope="col">' . esc_html( $rechts ) . '</th></tr></thead><tbody>';
	foreach ( $zeilen as $z ) {
		echo '<tr><td>' . ( '' !== $z['link'] ? '<a href="' . esc_url( $z['link'] ) . '">' . esc_html( $z['name'] ) . '</a>' : esc_html( $z['name'] ) ) . ( '' !== $z['klein'] ? '<small>' . esc_html( $z['klein'] ) . '</small>' : '' )
			. '<i style="width:' . esc_attr( round( 100 * $z['zahl'] / $meiste, 1 ) ) . '%"></i></td><td>' . esc_html( number_format_i18n( $z['zahl'] ) ) . '</td></tr>';
	}
	echo '</tbody></table>';
}

/** Eine runde Zahl, die über dem höchsten Balken liegt und sich halbieren lässt. */
function dcw_zl_oben( $hoechste ) {
	$stufe = 10 ** max( 0, strlen( (string) $hoechste ) - 1 );
	foreach ( array( 1, 2, 4, 6, 8, 10 ) as $mal ) {
		if ( $mal * $stufe >= $hoechste && 0 === $mal * $stufe % 2 ) {
			return $mal * $stufe;
		}
	}
	return max( 2, 10 * $stufe );
}

/** Balken je Tag oder Monat. Jeder führt zu seinem Tag, die Zahlen stehen darunter auch als Tabelle. */
function dcw_zl_kurve( $z ) {
	$werte  = dcw_zl_verlauf( $z );
	$monate = '365' === $z['wahl'];
	$oben   = dcw_zl_oben( max( $werte ) );
	$viele  = count( $werte );
	$zeit   = fn( $wann ) => strtotime( ( $monate ? "$wann-01" : $wann ) . ' 12:00' );
	$lang   = fn( $wann ) => wp_date( $monate ? 'F Y' : 'l, j. F', $zeit( $wann ) );
	echo '<figure class="dcw-zl-kurve"><figcaption>Seitenaufrufe je ' . ( $monate ? 'Monat' : 'Tag' ) . '</figcaption><div class="dcw-zl-feld"><div class="dcw-zl-achse" aria-hidden="true"><span>' . esc_html( number_format_i18n( $oben ) ) . '</span><span>' . esc_html( number_format_i18n( $oben / 2 ) ) . '</span><span>0</span></div><ol>';
	$i = 0;
	foreach ( $werte as $wann => $n ) {
		$kurz = $monate ? wp_date( 'M', $zeit( $wann ) ) : ( $viele <= 7 ? wp_date( 'D', $zeit( $wann ) ) : wp_date( 'j.n.', $zeit( $wann ) ) );
		// Bei vielen Tagen trägt nur jeder siebte eine Beschriftung, von heute aus gezählt.
		$zeigen = $viele <= 12 || 0 === ( $viele - 1 - $i ) % 7;
		echo '<li><a href="' . esc_url( dcw_zl_url( array( 'zeit' => $wann ) ) ) . '"><i style="height:' . esc_attr( round( 100 * $n / $oben, 1 ) ) . '%"></i><span class="dcw-zl-tipp"><b>' . esc_html( dcw_zl_zahl( $n, 'Aufruf', 'Aufrufe' ) ) . '</b> ' . esc_html( $lang( $wann ) ) . '</span></a>' . ( $zeigen ? '<small aria-hidden="true">' . esc_html( $kurz ) . '</small>' : '' ) . '</li>';
		++$i;
	}
	echo '</ol></div><details><summary>Als Tabelle</summary><table class="dcw-zl-liste"><thead><tr><th scope="col">' . ( $monate ? 'Monat' : 'Tag' ) . '</th><th scope="col">Aufrufe</th></tr></thead><tbody>';
	foreach ( array_reverse( $werte, true ) as $wann => $n ) {
		echo '<tr><td>' . esc_html( $lang( $wann ) ) . '</td><td>' . esc_html( number_format_i18n( $n ) ) . '</td></tr>';
	}
	echo '</tbody></table></details></figure>';
}

function dcw_zl_erklaerung( $d ) {
	?>
	<section class="dcw-zl-wie">
		<h2>So wird gezählt</h2>
		<ul>
			<li><strong>Seitenaufruf:</strong> Jemand öffnet eine Seite. Wer drei Beiträge liest, zählt dreimal.</li>
			<li><strong>Besuch:</strong> Jemand kommt von außen auf die Website, zum Beispiel über Google. Wer abends noch einmal kommt, zählt wieder. Wie viele verschiedene Menschen das sind, lässt sich ohne Cookies nicht sagen.</li>
			<li><strong>Nicht mitgezählt:</strong> du selbst, solange du angemeldet bist, dazu Suchmaschinen und alle, die im Browser „Do Not Track“ oder „Global Privacy Control“ eingeschaltet haben. Programme, die sich als Mensch ausgeben, rutschen manchmal durch.</li>
			<li><strong>Gespeichert</strong> werden nur Summen je Tag, keine IP-Adressen und keine Cookies.</li>
		</ul>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'dcw_zl_schalten' ); ?>
			<input type="hidden" name="action" value="dcw_zl_schalten">
			<?php if ( $d['an'] ) : ?>
				<button class="button">Zähler ausschalten</button>
			<?php else : ?>
				<button class="button button-primary" name="an" value="1">Zähler einschalten</button>
			<?php endif; ?>
		</form>
	</section>
	<?php
}
