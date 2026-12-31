<?php
defined( 'ABSPATH' ) || exit;

/**
 * Menü „Gastzugänge“: anlegen, Link kopieren, verlängern, sperren, löschen. Was die Zugänge bewirken, steht in inc/gaeste.php.
 */

function dcw_ga_dauern() {
	return array( '24' => '24 Stunden', '72' => '3 Tage', '168' => '7 Tage', '336' => '14 Tage', '720' => '30 Tage', 'datum' => 'bis zu einem bestimmten Zeitpunkt' );
}

function dcw_ga_url( $mehr = array() ) {
	return add_query_arg( array( 'page' => 'dcw-gaeste' ) + $mehr, admin_url( 'admin.php' ) );
}

add_action( 'admin_menu', function () {
	$haken = add_menu_page( 'Gastzugänge', 'Gastzugänge', 'manage_options', 'dcw-gaeste', 'dcw_ga_verwaltung', 'dashicons-admin-network', 27 );
	add_action( 'load-' . $haken, 'dcw_ga_ablauf' );
	add_action( 'admin_print_styles-' . $haken, function () {
		wp_enqueue_style( 'dcw-gaeste', DCW_URL . 'assets/gaeste.css', array(), DCW_VERSION );
		wp_enqueue_script( 'dcw-gaeste', DCW_URL . 'assets/gaeste.js', array(), DCW_VERSION, array( 'in_footer' => true ) );
	} );
} );

/** In den Listen der Beiträge und Seiten: „Gastlink“ legt gleich einen Zugang für diesen einen an. */
function dcw_ga_zeilenlink( $aktionen, $post ) {
	if ( current_user_can( 'manage_options' ) && in_array( $post->post_type, array( 'post', 'page' ), true ) && ( in_array( $post->post_status, dcw_ga_verborgen(), true ) || ( 'publish' === $post->post_status && ! empty( dcw_st_einstellungen()['an'] ) ) ) && ! in_array( $post->ID, dcw_nm_rechtsseiten(), true ) ) {
		$aktionen['dcw_gast'] = '<a href="' . esc_url( dcw_ga_url( array( 'ansicht' => 'neu', 'beitrag' => $post->ID ) ) ) . '">Gastlink</a>';
	}
	return $aktionen;
}
add_filter( 'post_row_actions', 'dcw_ga_zeilenlink', 10, 2 );
add_filter( 'page_row_actions', 'dcw_ga_zeilenlink', 10, 2 );

/* ---------------------------------------------------------------------------
 * Verarbeiten, bevor die Seite gezeichnet wird
 * ------------------------------------------------------------------------- */

/** Was die Seite gerade zeigt. */
function dcw_ga_lage( $neu = null ) {
	static $lage = array( 'fehler' => array(), 'eingabe' => null );
	if ( $neu ) {
		$lage = $neu + $lage;
	}
	return $lage;
}

function dcw_ga_ablauf() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Keine Berechtigung.', '', array( 'response' => 403 ) );
	}
	// Hier stehen gültige Links, die sollen in keinem Zwischenspeicher liegen.
	nocache_headers();
	if ( ! isset( $_POST['dcw_ga_tun'] ) ) {
		return;
	}
	check_admin_referer( 'dcw_gast' );
	$tun  = sanitize_key( wp_unslash( $_POST['dcw_ga_tun'] ) );
	$id   = isset( $_POST['zugang'] ) ? sanitize_key( wp_unslash( $_POST['zugang'] ) ) : '';
	$alle = dcw_ga_alle();
	if ( $id !== '' && ! isset( $alle[ $id ] ) ) {
		dcw_ga_lage( array( 'fehler' => array( 'Diesen Zugang gibt es nicht mehr.' ) ) );
		return;
	}
	if ( $tun === 'speichern' ) {
		$ein = map_deep( wp_unslash( $_POST ), fn( $w ) => is_string( $w ) ? wp_check_invalid_utf8( $w ) : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- jedes Feld wird in dcw_ga_pruefen() einzeln geprüft
		list( $g, $fehler ) = dcw_ga_pruefen( $ein, $id !== '' ? $alle[ $id ] : null );
		if ( $fehler ) {
			dcw_ga_lage( array( 'fehler' => $fehler, 'eingabe' => $g ) );
			return;
		}
		if ( $id === '' ) {
			do {
				$id = 'g' . strtolower( wp_generate_password( 9, false, false ) );
			} while ( isset( $alle[ $id ] ) );
		}
		$alle[ $id ] = $g;
		update_option( 'dcw_gaeste', $alle, false );
		dcw_ga_zurueck( array( 'zugang' => $id, 'fertig' => 'gespeichert' ) );
	}
	if ( $id === '' ) {
		return;
	}
	switch ( $tun ) {
		case 'sperren':
			$alle[ $id ]['pause'] = 1;
			break;
		case 'freigeben':
			$alle[ $id ]['pause'] = 0;
			break;
		case 'laenger':
			$alle[ $id ]['bis'] = min( max( time(), $alle[ $id ]['bis'] ) + WEEK_IN_SECONDS, time() + DCW_GA_HOECHSTENS );
			break;
		case 'neuer_link':
			++$alle[ $id ]['fassung'];
			delete_option( 'dcw_gast_' . $id );
			break;
		case 'geraete':
			delete_option( 'dcw_gast_' . $id );
			break;
		case 'loeschen':
			dcw_ga_loeschen( array( $id ) );
			dcw_ga_zurueck( array( 'fertig' => 'geloescht' ) );
			break;
		default:
			return;
	}
	update_option( 'dcw_gaeste', $alle, false );
	dcw_ga_zurueck( array( 'zugang' => $id, 'fertig' => $tun ) );
}

function dcw_ga_zurueck( $mehr ) {
	wp_safe_redirect( dcw_ga_url( $mehr ) );
	exit;
}

/** „2027-01-03T18:00“ in der Zeitzone der Website als Zeitstempel, sonst 0. */
function dcw_ga_zeitpunkt( $text ) {
	$z = DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', substr( (string) $text, 0, 16 ), wp_timezone() );
	return $z && $z->format( 'Y-m-d\TH:i' ) === substr( (string) $text, 0, 16 ) ? $z->getTimestamp() : 0;
}

/** Liest das Formular. Rückgabe: array( Zugang, Fehler ). Der Zugang füllt bei einem Fehler das Formular wieder. */
function dcw_ga_pruefen( $ein, $alt = null ) {
	$g      = $alt ?? dcw_ga_ergaenzen( array( 'erstellt' => time() ) );
	$fehler = array();
	$text   = fn( $feld ) => isset( $ein[ $feld ] ) && is_string( $ein[ $feld ] ) ? trim( $ein[ $feld ] ) : '';

	$g['name'] = mb_substr( sanitize_text_field( $text( 'name' ) ), 0, 80 );
	if ( $g['name'] === '' ) {
		$fehler[] = 'Gib dem Zugang einen Namen, damit du ihn wiedererkennst.';
	}

	$g['art'] = $text( 'art' ) === 'alles' ? 'alles' : 'auswahl';
	$g['ids'] = $g['art'] === 'auswahl' && isset( $ein['ids'] ) && is_array( $ein['ids'] ) ? array_values( array_unique( array_filter( array_map( 'absint', $ein['ids'] ) ) ) ) : array();
	$g['ids'] = wp_list_pluck( dcw_ga_beitraege( $g ), 'ID' );
	if ( $g['art'] === 'auswahl' && ! $g['ids'] ) {
		$fehler[] = 'Wähle mindestens einen Beitrag oder eine Seite aus.';
	}

	$g['ab'] = $text( 'ab' ) !== '' ? dcw_ga_zeitpunkt( $text( 'ab' ) ) : 0;
	if ( $text( 'ab' ) !== '' && ! $g['ab'] ) {
		$fehler[] = 'Der Beginn ist kein gültiger Zeitpunkt.';
	}
	$dauer    = $text( 'dauer' );
	$g['bis'] = $dauer !== 'datum' && isset( dcw_ga_dauern()[ $dauer ] ) ? max( time(), $g['ab'] ) + (int) $dauer * HOUR_IN_SECONDS : dcw_ga_zeitpunkt( $text( 'bis' ) );
	if ( ! $g['bis'] ) {
		$fehler[] = 'Trag ein, bis wann der Zugang gelten soll.';
	} elseif ( $g['bis'] <= max( time(), $g['ab'] ) ) {
		$fehler[] = 'Das Ende liegt in der Vergangenheit oder vor dem Beginn.';
	} elseif ( $g['bis'] > time() + DCW_GA_HOECHSTENS ) {
		$fehler[] = 'Ein Zugang kann höchstens ein Jahr lang gelten.';
	}

	$pw = $text( 'passwort' );
	if ( ! empty( $ein['ohne_passwort'] ) ) {
		$g['passwort'] = '';
	} elseif ( $pw !== '' ) {
		if ( mb_strlen( $pw ) < 4 || strlen( $pw ) > 200 ) {
			$fehler[] = 'Das Passwort braucht mindestens vier Zeichen.';
		} else {
			$g['passwort'] = wp_hash_password( $pw );
		}
	}
	$g['geraete'] = min( 100, absint( $text( 'geraete' ) ) );
	return array( $g, $fehler );
}

/* ---------------------------------------------------------------------------
 * Ausgabe
 * ------------------------------------------------------------------------- */

function dcw_ga_verwaltung() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- nur Anzeige
	$lage    = dcw_ga_lage();
	$alle    = dcw_ga_alle();
	$id      = isset( $_REQUEST['zugang'] ) ? sanitize_key( wp_unslash( $_REQUEST['zugang'] ) ) : '';
	$id      = isset( $alle[ $id ] ) ? $id : '';
	$ansicht = isset( $_GET['ansicht'] ) ? sanitize_key( wp_unslash( $_GET['ansicht'] ) ) : '';
	$fertig  = isset( $_GET['fertig'] ) ? sanitize_key( wp_unslash( $_GET['fertig'] ) ) : '';
	$beitrag = isset( $_GET['beitrag'] ) ? absint( $_GET['beitrag'] ) : 0;
	// phpcs:enable
	$formular = $lage['eingabe'] || $ansicht === 'neu' || ( $ansicht === 'bearbeiten' && $id !== '' ) || ! $alle;
	$texte    = array(
		'gespeichert' => 'Gespeichert. Unten steht der Link zum Weitergeben.',
		'sperren'     => 'Der Zugang ist gesperrt. Niemand kommt mehr hinein, bis du ihn wieder freigibst.',
		'freigeben'   => 'Der Zugang ist wieder frei. Der bisherige Link gilt weiter.',
		'laenger'     => 'Der Zugang gilt jetzt eine Woche länger. Der Link bleibt gleich.',
		'neuer_link'  => 'Es gibt einen neuen Link. Der alte funktioniert nicht mehr, auch nicht für Leute, die ihn schon geöffnet haben.',
		'geraete'     => 'Die Geräte sind zurückgesetzt. Alle müssen den Link noch einmal öffnen.',
		'geloescht'   => 'Der Zugang ist gelöscht. Der Link funktioniert nicht mehr.',
	);
	echo '<div class="wrap dcw-ga"><h1 class="wp-heading-inline">Gastzugänge</h1>';
	if ( ! $formular ) {
		echo ' <a class="page-title-action" href="' . esc_url( dcw_ga_url( array( 'ansicht' => 'neu' ) ) ) . '">Neuer Zugang</a>';
	} elseif ( $alle ) {
		echo ' <a class="page-title-action" href="' . esc_url( dcw_ga_url() ) . '">Zurück zur Übersicht</a>';
	}
	echo '<hr class="wp-header-end">';
	if ( isset( $texte[ $fertig ] ) && ! $lage['fehler'] ) {
		echo '<div class="notice notice-success" role="status"><p>' . esc_html( $texte[ $fertig ] ) . '</p></div>';
	}
	foreach ( $lage['fehler'] as $t ) {
		echo '<div class="notice notice-error" role="alert"><p>' . esc_html( $t ) . '</p></div>';
	}
	if ( $formular ) {
		$neu = $id === '';
		$g   = $lage['eingabe'] ?? ( $neu ? dcw_ga_ergaenzen( array( 'ids' => $beitrag ? array( $beitrag ) : array() ) ) : $alle[ $id ] );
		dcw_ga_formular( $id, $g );
	} else {
		dcw_ga_uebersicht( $alle, $fertig !== '' ? $id : '' );
	}
	echo '</div>';
}

function dcw_ga_uebersicht( $alle, $oben ) {
	echo '<p>Mit einem Gastzugang sehen einzelne Leute für eine begrenzte Zeit, was noch nicht veröffentlicht ist. Sie brauchen dafür kein Konto, nur den Link.</p>';
	uksort( $alle, fn( $a, $b ) => array( $b === $oben, $alle[ $b ]['bis'] > time(), $alle[ $b ]['erstellt'] ) <=> array( $a === $oben, $alle[ $a ]['bis'] > time(), $alle[ $a ]['erstellt'] ) );
	echo '<ul class="dcw-ga-liste">';
	foreach ( $alle as $id => $g ) {
		dcw_ga_karte( $id, $g, $id === $oben );
	}
	echo '</ul><p class="description">30 Tage nach ihrem Ende werden Zugänge automatisch gelöscht. Gespeichert wird nur, auf wie vielen Geräten ein Link geöffnet wurde und wann zuletzt, keine IP-Adressen.</p>';
}

/** „50 Minuten“, „30 Stunden“, „6 Tage“ */
function dcw_ga_rest( $sekunden ) {
	list( $teiler, $eins, $viele ) = $sekunden < 2 * HOUR_IN_SECONDS ? array( MINUTE_IN_SECONDS, 'Minute', 'Minuten' ) : ( $sekunden < 2 * DAY_IN_SECONDS ? array( HOUR_IN_SECONDS, 'Stunde', 'Stunden' ) : array( DAY_IN_SECONDS, 'Tag', 'Tage' ) );
	$zahl = max( 1, (int) round( $sekunden / $teiler ) );
	return $zahl . ' ' . ( 1 === $zahl ? $eins : $viele );
}

function dcw_ga_karte( $id, $g, $neu ) {
	$stand  = dcw_ga_stand( $g );
	$worte  = array( 'offen' => 'Offen', 'spaeter' => 'Beginnt später', 'pause' => 'Gesperrt', 'abgelaufen' => 'Abgelaufen' );
	$nutzung = dcw_ga_nutzung( $id );
	$liste  = dcw_ga_beitraege( $g );
	$bis    = dcw_ga_zeit( $g['bis'], true );
	$dazu   = array_filter( array(
		$g['passwort'] !== '' ? 'mit Passwort' : '',
		$g['geraete'] ? 'höchstens ' . (int) $g['geraete'] . ( 1 === (int) $g['geraete'] ? ' Gerät' : ' Geräte' ) : '',
	) );
	?>
	<li class="dcw-ga-karte ist-<?php echo esc_attr( $stand ); ?><?php echo $neu ? ' ist-neu' : ''; ?>">
		<h2><?php echo esc_html( $g['name'] ); ?> <span class="dcw-ga-stand"><?php echo esc_html( $worte[ $stand ] ); ?></span></h2>
		<dl>
			<dt>Zeigt</dt>
			<dd>
				<?php if ( $g['art'] === 'alles' ) : ?>
					Die ganze Website mit allen Entwürfen
				<?php elseif ( ! $liste ) : ?>
					Nichts mehr, die ausgewählten Beiträge sind gelöscht
				<?php else : ?>
					<?php foreach ( $liste as $p ) : ?><span><?php echo esc_html( $p->post_title !== '' ? $p->post_title : 'Ohne Titel' ); ?></span><?php endforeach; ?>
				<?php endif; ?>
			</dd>
			<dt>Gilt</dt>
			<dd>
				<?php echo $g['ab'] > time() ? 'ab ' . esc_html( dcw_ga_zeit( $g['ab'], true ) ) . ' ' : ''; ?>bis <?php echo esc_html( $bis ); ?><?php echo $stand === 'abgelaufen' ? '' : esc_html( ', noch ' . dcw_ga_rest( $g['bis'] - time() ) ); ?><?php echo $dazu ? esc_html( ', ' . implode( ', ', $dazu ) ) : ''; ?>
			</dd>
			<dt>Geöffnet</dt>
			<dd><?php echo $nutzung['zahl'] ? esc_html( sprintf( 'auf %s, zuletzt am %s', 1 === (int) $nutzung['zahl'] ? '1 Gerät' : (int) $nutzung['zahl'] . ' Geräten', wp_date( 'j. F, G:i', $nutzung['zuletzt'] ) . ' Uhr' ) ) : 'noch nicht'; ?></dd>
		</dl>
		<?php if ( $stand !== 'abgelaufen' && $stand !== 'pause' ) : ?>
			<p class="dcw-ga-link">
				<label class="screen-reader-text" for="link-<?php echo esc_attr( $id ); ?>">Link für <?php echo esc_html( $g['name'] ); ?></label>
				<input id="link-<?php echo esc_attr( $id ); ?>" type="text" readonly value="<?php echo esc_url( dcw_ga_link( $id, $g ) ); ?>">
				<button type="button" class="button button-primary" data-kopieren hidden>Link kopieren</button>
				<button type="button" class="button" data-teilen="<?php echo esc_attr( ( $g['art'] === 'alles' ? 'Hier kannst du dir ' . get_bloginfo( 'name' ) . ' vorab ansehen' : 'Hier kannst du vorab reinlesen' ) . ', der Link gilt bis ' . dcw_ga_zeit( $g['bis'] ) . ':' ); ?>" hidden>Teilen</button>
			</p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( dcw_ga_url() ); ?>" class="dcw-ga-knoepfe">
			<?php wp_nonce_field( 'dcw_gast', '_wpnonce', false ); ?>
			<input type="hidden" name="zugang" value="<?php echo esc_attr( $id ); ?>">
			<a class="button" href="<?php echo esc_url( dcw_ga_url( array( 'ansicht' => 'bearbeiten', 'zugang' => $id ) ) ); ?>">Bearbeiten</a>
			<button class="button" name="dcw_ga_tun" value="laenger"><?php echo $stand === 'abgelaufen' ? 'Noch 7 Tage öffnen' : '7 Tage länger'; ?></button>
			<?php if ( $stand === 'pause' ) : ?>
				<button class="button" name="dcw_ga_tun" value="freigeben">Wieder freigeben</button>
			<?php elseif ( $stand !== 'abgelaufen' ) : ?>
				<button class="button" name="dcw_ga_tun" value="sperren">Sperren</button>
			<?php endif; ?>
			<?php if ( $g['geraete'] && $nutzung['zahl'] ) : ?>
				<button class="button" name="dcw_ga_tun" value="geraete" data-frage="Alle Geräte zurücksetzen? Wer den Link schon geöffnet hat, muss ihn noch einmal öffnen.">Geräte zurücksetzen</button>
			<?php endif; ?>
			<button class="button" name="dcw_ga_tun" value="neuer_link" data-frage="Neuen Link erzeugen? Der alte funktioniert dann nicht mehr, auch nicht für Leute, die ihn schon geöffnet haben.">Neuer Link</button>
			<button class="button button-link-delete" name="dcw_ga_tun" value="loeschen" data-frage="Diesen Zugang löschen? Der Link funktioniert dann nicht mehr.">Löschen</button>
		</form>
	</li>
	<?php
}

/** Alles, was man freischalten kann: Rubrik => Beiträge, am Ende die Seiten. */
function dcw_ga_auswahl( $gewaehlt ) {
	$offen = empty( dcw_st_einstellungen()['an'] );
	$aus   = array();
	$seiten = array();
	foreach ( get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => array_merge( array( 'publish' ), dcw_ga_verborgen() ), 'numberposts' => 1000, 'orderby' => 'modified', 'order' => 'DESC', 'post__not_in' => dcw_nm_rechtsseiten() ) ) as $p ) { // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams
		// Nach dem Start ist Veröffentlichtes ohnehin für alle da.
		if ( $offen && 'publish' === $p->post_status && ! in_array( $p->ID, $gewaehlt, true ) ) {
			continue;
		}
		if ( 'page' === $p->post_type ) {
			$seiten[] = $p;
			continue;
		}
		$kat = get_the_category( $p->ID );
		$aus[ $kat ? $kat[0]->name : 'Ohne Rubrik' ][] = $p;
	}
	ksort( $aus );
	return $aus + ( $seiten ? array( 'Seiten' => $seiten ) : array() );
}

function dcw_ga_stand_wort( $p ) {
	$worte = array( 'draft' => 'Entwurf', 'pending' => 'Entwurf, wartet auf Prüfung', 'private' => 'privat', 'publish' => 'veröffentlicht' );
	return 'future' === $p->post_status ? 'geplant für den ' . get_the_date( 'j. F', $p ) : $worte[ $p->post_status ];
}

function dcw_ga_formular( $id, $g ) {
	$neu   = $id === '';
	$dauer = $neu && ! $g['bis'] ? '168' : 'datum';
	$feld  = fn( $zeit ) => $zeit ? wp_date( 'Y-m-d\TH:i', $zeit ) : '';
	?>
	<form method="post" action="<?php echo esc_url( dcw_ga_url() ); ?>" class="dcw-ga-formular">
		<?php wp_nonce_field( 'dcw_gast', '_wpnonce', false ); ?>
		<input type="hidden" name="dcw_ga_tun" value="speichern">
		<?php if ( ! $neu ) : ?><input type="hidden" name="zugang" value="<?php echo esc_attr( $id ); ?>"><?php endif; ?>
		<h2><?php echo $neu ? 'Neuer Zugang' : 'Zugang bearbeiten'; ?></h2>

		<p>
			<label for="ga-name"><b>Für wen?</b></label>
			<input id="ga-name" name="name" type="text" class="regular-text" maxlength="80" required value="<?php echo esc_attr( $g['name'] ); ?>" placeholder="zum Beispiel Papa oder Testleser" aria-describedby="ga-name-hilfe">
			<span class="description" id="ga-name-hilfe">Den Namen siehst nur du.</span>
		</p>

		<fieldset>
			<legend>Was darf die Person sehen?</legend>
			<label><input type="radio" name="art" value="auswahl" <?php checked( $g['art'], 'auswahl' ); ?>> Nur ausgewählte Beiträge und Seiten</label>
			<label><input type="radio" name="art" value="alles" <?php checked( $g['art'], 'alles' ); ?>> Die ganze Website mit allen Entwürfen</label>
			<div class="dcw-ga-auswahl" data-auswahl>
				<p class="dcw-ga-suche" data-suche hidden><label for="ga-suche" class="screen-reader-text">Beiträge und Seiten filtern</label><input id="ga-suche" type="search" placeholder="Titel suchen"> <span role="status" data-zahl></span></p>
				<?php foreach ( dcw_ga_auswahl( $g['ids'] ) as $rubrik => $liste ) : ?>
					<details <?php echo $rubrik !== 'Seiten' || array_intersect( wp_list_pluck( $liste, 'ID' ), $g['ids'] ) ? 'open' : ''; ?>>
						<summary><?php echo esc_html( $rubrik ); ?> <span><?php echo count( $liste ); ?></span></summary>
						<p data-alle hidden><button type="button" class="button button-small">Alle auswählen</button></p>
						<?php if ( $rubrik === 'Seiten' ) : ?><p class="description">Unterseiten gehören dazu, zum Beispiel bei „Saison“ alle Spiele.</p><?php endif; ?>
						<ul>
							<?php foreach ( $liste as $p ) : ?>
								<li><label><input type="checkbox" name="ids[]" value="<?php echo (int) $p->ID; ?>" <?php checked( in_array( $p->ID, $g['ids'], true ) ); ?>> <span><?php echo esc_html( $p->post_title !== '' ? $p->post_title : 'Ohne Titel' ); ?> <small><?php echo esc_html( dcw_ga_stand_wort( $p ) ); ?></small></span></label></li>
							<?php endforeach; ?>
						</ul>
					</details>
				<?php endforeach; ?>
			</div>
		</fieldset>

		<fieldset>
			<legend>Wie lange?</legend>
			<p>
				<label for="ga-dauer" class="screen-reader-text">Dauer</label>
				<select id="ga-dauer" name="dauer">
					<?php foreach ( dcw_ga_dauern() as $wert => $wort ) : ?>
						<option value="<?php echo esc_attr( $wert ); ?>" <?php selected( $dauer, (string) $wert ); ?>><?php echo esc_html( ( $neu || $wert === 'datum' ? '' : 'ab jetzt ' ) . $wort ); ?></option>
					<?php endforeach; ?>
				</select>
				<span data-datum><label for="ga-bis">Ende</label> <input id="ga-bis" name="bis" type="datetime-local" value="<?php echo esc_attr( $feld( $g['bis'] ? $g['bis'] : time() + WEEK_IN_SECONDS ) ); ?>"></span>
			</p>
		</fieldset>

		<details class="dcw-ga-mehr" <?php echo $g['ab'] || $g['passwort'] !== '' || $g['geraete'] ? 'open' : ''; ?>>
			<summary>Passwort, Geräte und späterer Beginn</summary>
			<p>
				<label for="ga-passwort"><b>Passwort</b></label>
				<input id="ga-passwort" name="passwort" type="text" class="regular-text" maxlength="100" autocomplete="off" spellcheck="false" placeholder="<?php echo $g['passwort'] !== '' ? 'gesetzt, leer lassen behält es' : 'ohne'; ?>" aria-describedby="ga-passwort-hilfe">
				<span class="description" id="ga-passwort-hilfe">Schützt, falls der Link in falsche Hände kommt. Schick es getrennt vom Link. Du kannst es später nicht mehr nachsehen, nur neu setzen.</span>
				<?php if ( $g['passwort'] !== '' ) : ?><label class="dcw-ga-haken"><input type="checkbox" name="ohne_passwort" value="1"> Passwort entfernen</label><?php endif; ?>
			</p>
			<p>
				<label for="ga-geraete"><b>Höchstens auf so vielen Geräten</b></label>
				<input id="ga-geraete" name="geraete" type="number" min="1" max="100" inputmode="numeric" class="small-text" value="<?php echo $g['geraete'] ? (int) $g['geraete'] : ''; ?>" aria-describedby="ga-geraete-hilfe">
				<span class="description" id="ga-geraete-hilfe">Leer heißt beliebig viele. Handy und Rechner zählen einzeln, zwei Browser auf demselben Handy auch.</span>
			</p>
			<p>
				<label for="ga-ab"><b>Gilt erst ab</b></label>
				<input id="ga-ab" name="ab" type="datetime-local" value="<?php echo esc_attr( $feld( $g['ab'] ) ); ?>" aria-describedby="ga-ab-hilfe">
				<span class="description" id="ga-ab-hilfe">Leer heißt sofort.</span>
			</p>
		</details>

		<p class="submit"><button class="button button-primary"><?php echo $neu ? 'Zugang anlegen' : 'Speichern'; ?></button></p>
	</form>
	<?php
}
