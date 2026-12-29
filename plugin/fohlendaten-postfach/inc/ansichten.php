<?php
defined( 'ABSPATH' ) || exit;

/** Ausgabe der Postfach-Seite. Hier wird nur noch gezeichnet, geladen ist schon alles. */

function fdp_seite_ausgeben() {
	$lage = fdp_lage();
	echo '<div class="wrap fdp"' . ( isset( $lage['neu'] ) ? ' data-neu="' . (int) $lage['neu'] . '"' : '' ) . '>';
	echo '<header class="fdp-kopf"><h1>Postfach</h1>';
	if ( fdp_darf_lesen() ) {
		echo '<nav aria-label="Postfach">';
		if ( $lage['ansicht'] !== 'schreiben' ) {
			echo '<a class="button button-primary" href="' . esc_url( fdp_url( array( 'ansicht' => 'schreiben' ) ) ) . '">Neue Mail</a>';
		}
		if ( $lage['ansicht'] !== 'liste' ) {
			echo '<a class="button" href="' . esc_url( fdp_url() ) . '">Posteingang</a>';
		}
		if ( $lage['ansicht'] !== 'einstellungen' ) {
			echo '<a class="button" href="' . esc_url( fdp_url( array( 'ansicht' => 'einstellungen' ) ) ) . '">Einstellungen</a>';
		}
		echo '</nav>';
	}
	echo '</header><hr class="wp-header-end">';
	foreach ( $lage['hinweise'] as $t ) {
		echo '<div class="notice notice-success" role="status"><p>' . fdp_h( $t ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	foreach ( $lage['fehler'] as $t ) {
		echo '<div class="notice notice-error" role="alert"><p>' . fdp_h( $t ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	$ansichten = array(
		'liste'         => 'fdp_html_liste',
		'mail'          => 'fdp_html_mail',
		'schreiben'     => 'fdp_html_schreiben',
		'einstellungen' => 'fdp_html_einstellungen',
	);
	if ( isset( $ansichten[ $lage['ansicht'] ] ) ) {
		$ansichten[ $lage['ansicht'] ]( $lage );
	} elseif ( ( $lage['art'] ?? '' ) === 'anmeldung' ) {
		echo '<p>Hast du das Passwort bei IONOS geändert? Dann trag es unter <a href="' . esc_url( fdp_url( array( 'ansicht' => 'einstellungen' ) ) ) . '">Einstellungen</a> neu ein.</p>';
	} else {
		echo '<p><a href="' . esc_url( fdp_url() ) . '">Zum Posteingang</a></p>';
	}
	echo '</div>';
}

function fdp_zeit( $zeit, $lang = false ) {
	if ( ! $zeit ) {
		return '';
	}
	if ( $lang ) {
		return wp_date( 'l, j. F Y, H:i', $zeit ) . ' Uhr';
	}
	if ( wp_date( 'Ymd', $zeit ) === wp_date( 'Ymd' ) ) {
		return wp_date( 'H:i', $zeit );
	}
	return wp_date( wp_date( 'Y', $zeit ) === wp_date( 'Y' ) ? 'j. M' : 'd.m.Y', $zeit );
}

function fdp_html_ordner( array $lage ) {
	echo '<nav class="fdp-ordner" aria-label="Ordner"><ul>';
	foreach ( $lage['ordner'] as $o ) {
		$hier = $o['name'] === $lage['name'];
		echo '<li><a href="' . esc_url( fdp_url( array( 'ordner' => $o['name'] ) ) ) . '"' . ( $hier ? ' aria-current="page"' : '' ) . '>' . fdp_h( $o['titel'] ); // phpcs:ignore WordPress.Security.EscapeOutput
		if ( $o['rolle'] === 'eingang' && $lage['neu'] ) {
			echo ' <span class="fdp-neu">' . (int) $lage['neu'] . '<span class="screen-reader-text"> ungelesen</span></span>';
		}
		echo '</a></li>';
	}
	echo '</ul></nav>';
}

function fdp_rolle( array $lage ) {
	foreach ( $lage['ordner'] as $o ) {
		if ( $o['name'] === $lage['name'] ) {
			return $o['rolle'];
		}
	}
	return '';
}

function fdp_versteckt( array $felder ) {
	foreach ( $felder as $name => $wert ) {
		echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . fdp_h( $wert ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

/** Knöpfe zum Ordnen, passend zum Ordner. */
function fdp_html_knoepfe( $rolle, $gelesen = true ) {
	$knoepfe = array( 'ungelesen' => 'Ungelesen' );
	if ( $gelesen ) {
		$knoepfe = array( 'gelesen' => 'Gelesen' ) + $knoepfe;
	}
	if ( $rolle === 'spam' || $rolle === 'papierkorb' ) {
		$knoepfe['eingang'] = $rolle === 'spam' ? 'Kein Spam' : 'In den Posteingang';
	} elseif ( $rolle !== 'gesendet' && $rolle !== 'entwuerfe' ) {
		$knoepfe['spam'] = 'Spam';
	}
	if ( $rolle === 'papierkorb' ) {
		$knoepfe['endgueltig'] = 'Endgültig löschen';
	} else {
		$knoepfe['papierkorb'] = 'Löschen';
	}
	foreach ( $knoepfe as $was => $titel ) {
		echo '<button class="button" name="was" value="' . esc_attr( $was ) . '"' . ( $was === 'endgueltig' ? ' data-frage="Wirklich endgültig löschen? Das lässt sich nicht rückgängig machen."' : '' ) . '>' . esc_html( $titel ) . '</button> ';
	}
}

/* ---------------------------------------------------------------------------
 * Liste
 * ------------------------------------------------------------------------- */

function fdp_html_liste( array $lage ) {
	$rolle = fdp_rolle( $lage );
	$raus  = $rolle === 'gesendet' || $rolle === 'entwuerfe';
	echo '<div class="fdp-rahmen">';
	fdp_html_ordner( $lage );
	echo '<div class="fdp-inhalt">';
	?>
	<form class="fdp-suche" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" role="search">
		<?php fdp_versteckt( array( 'page' => FDP_SEITE, 'ordner' => $lage['name'] ) ); ?>
		<label class="screen-reader-text" for="fdp-suche">In diesem Ordner suchen</label>
		<input type="search" id="fdp-suche" name="suche" value="<?php echo fdp_h( $lage['suche'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" placeholder="In diesem Ordner suchen">
		<button class="button">Suchen</button>
		<?php if ( $lage['suche'] !== '' ) : ?>
			<a href="<?php echo esc_url( fdp_url( array( 'ordner' => $lage['name'] ) ) ); ?>">Suche aufheben</a>
		<?php endif; ?>
	</form>
	<?php
	if ( ! $lage['mails'] ) {
		echo '<p class="fdp-leer">' . ( $lage['suche'] !== '' ? 'Dazu gibt es in diesem Ordner keine Mail.' : 'Dieser Ordner ist leer.' ) . '</p></div></div>';
		return;
	}
	echo '<form method="post" action="' . esc_url( fdp_url() ) . '" class="fdp-liste">';
	wp_nonce_field( 'fdp-aktion', '_wpnonce', false );
	fdp_versteckt( array( 'fdp_tun' => 'aktion', 'ordner' => $lage['name'], 'uv' => $lage['gueltigkeit'], 'suche' => $lage['suche'], 'blatt' => $lage['seite'] ) );
	echo '<div class="fdp-leiste"><label><input type="checkbox" class="fdp-alle"> Alle</label><span class="fdp-knoepfe">';
	fdp_html_knoepfe( $rolle );
	echo '</span></div><ul class="fdp-mails">';
	foreach ( $lage['mails'] as $m ) {
		$neu    = ! in_array( '\seen', $m['marken'], true );
		$leute  = array();
		foreach ( $raus ? array_merge( $m['an'], $m['cc'], $m['bcc'] ) : $m['von'] as $a ) {
			$leute[] = $a['name'] !== '' ? $a['name'] : $a['adresse'];
		}
		$wer    = $leute ? implode( ', ', array_slice( $leute, 0, 3 ) ) : ( $raus ? 'Ohne Empfänger' : 'Unbekannt' );
		$titel  = $m['betreff'] !== '' ? $m['betreff'] : '(kein Betreff)';
		$adr    = fdp_url( array( 'ansicht' => 'mail', 'ordner' => $lage['name'], 'uid' => $m['uid'], 'uv' => $lage['gueltigkeit'] ) );
		echo '<li class="' . ( $neu ? 'ist-neu' : '' ) . '">';
		echo '<input type="checkbox" name="uids[]" value="' . (int) $m['uid'] . '" aria-label="' . fdp_h( 'Auswählen: ' . $titel ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<a href="' . esc_url( $adr ) . '">';
		echo '<span class="fdp-wer">' . ( $neu ? '<span class="screen-reader-text">Ungelesen: </span>' : '' ) . ( $raus ? 'An: ' : '' ) . fdp_h( $wer ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<span class="fdp-was">' . fdp_h( $titel ); // phpcs:ignore WordPress.Security.EscapeOutput
		if ( in_array( '\answered', $m['marken'], true ) ) {
			echo ' <span class="dashicons dashicons-undo" title="Beantwortet"></span><span class="screen-reader-text">Beantwortet</span>';
		}
		if ( $m['anhang'] ) {
			echo ' <span class="dashicons dashicons-paperclip" title="Mit Anhang"></span><span class="screen-reader-text">Mit Anhang</span>';
		}
		echo '</span><time datetime="' . esc_attr( gmdate( 'c', $m['zeit'] ) ) . '">' . esc_html( fdp_zeit( $m['zeit'] ) ) . '</time></a></li>';
	}
	echo '</ul></form>';
	if ( $lage['seiten'] > 1 ) {
		$adr = array( 'ordner' => $lage['name'] ) + ( $lage['suche'] !== '' ? array( 'suche' => $lage['suche'] ) : array() );
		echo '<nav class="fdp-blaettern" aria-label="Seiten">';
		echo $lage['seite'] > 1 ? '<a class="button" href="' . esc_url( fdp_url( $adr + array( 'blatt' => $lage['seite'] - 1 ) ) ) . '">Neuere</a>' : '<span></span>';
		echo '<span>Seite ' . (int) $lage['seite'] . ' von ' . (int) $lage['seiten'] . '</span>';
		echo $lage['seite'] < $lage['seiten'] ? '<a class="button" href="' . esc_url( fdp_url( $adr + array( 'blatt' => $lage['seite'] + 1 ) ) ) . '">Ältere</a>' : '<span></span>';
		echo '</nav>';
	}
	echo '</div></div>';
}

/* ---------------------------------------------------------------------------
 * Eine Mail
 * ------------------------------------------------------------------------- */

function fdp_html_mail( array $lage ) {
	$m      = $lage['mail'];
	$inhalt = $lage['inhalt'];
	$hier   = array( 'ordner' => $m['ordner'], 'uid' => $m['uid'], 'uv' => $m['gueltigkeit'] );
	$leute  = function ( array $liste ) {
		return fdp_h( implode( ', ', array_map( 'fdp_adresse_text', $liste ) ) );
	};
	// phpcs:disable WordPress.Security.EscapeOutput
	echo '<div class="fdp-rahmen">';
	fdp_html_ordner( $lage );
	echo '<article class="fdp-inhalt fdp-mail">';
	echo '<h2>' . fdp_h( $m['betreff'] !== '' ? $m['betreff'] : '(kein Betreff)' ) . '</h2>';
	echo '<dl><dt>Von</dt><dd><strong>' . $leute( $m['von'] ) . '</strong></dd>';
	$antwort = array_map( 'strtolower', array_column( $m['antwort'], 'adresse' ) );
	if ( $antwort && $antwort !== array_map( 'strtolower', array_column( $m['von'], 'adresse' ) ) ) {
		echo '<dt>Antwort an</dt><dd>' . $leute( $m['antwort'] ) . '</dd>';
	}
	foreach ( array( 'an' => 'An', 'cc' => 'Cc', 'bcc' => 'Bcc' ) as $f => $titel ) {
		if ( $m[ $f ] ) {
			echo '<dt>' . $titel . '</dt><dd>' . $leute( $m[ $f ] ) . '</dd>';
		}
	}
	echo '<dt>Datum</dt><dd>' . esc_html( fdp_zeit( $m['zeit'], true ) ) . '</dd></dl>';

	echo '<div class="fdp-leiste"><span class="fdp-knoepfe">';
	echo '<a class="button button-primary" href="' . esc_url( fdp_url( array( 'ansicht' => 'schreiben', 'art' => 'antwort' ) + $hier ) ) . '">Antworten</a> ';
	if ( count( $m['an'] ) + count( $m['cc'] ) > 1 ) {
		echo '<a class="button" href="' . esc_url( fdp_url( array( 'ansicht' => 'schreiben', 'art' => 'alle' ) + $hier ) ) . '">Allen antworten</a> ';
	}
	echo '<a class="button" href="' . esc_url( fdp_url( array( 'ansicht' => 'schreiben', 'art' => 'weiter' ) + $hier ) ) . '">Weiterleiten</a> ';
	echo '</span><form method="post" action="' . esc_url( fdp_url() ) . '" class="fdp-knoepfe">';
	wp_nonce_field( 'fdp-aktion', '_wpnonce', false );
	fdp_versteckt( array( 'fdp_tun' => 'aktion', 'ordner' => $m['ordner'], 'uv' => $m['gueltigkeit'], 'uids[]' => $m['uid'] ) );
	fdp_html_knoepfe( fdp_rolle( $lage ), false );
	echo '</form></div>';

	if ( $inhalt['anhaenge'] ) {
		echo '<ul class="fdp-anhaenge" aria-label="Anhänge">';
		foreach ( $inhalt['anhaenge'] as $t ) {
			$adr = wp_nonce_url( fdp_url( array( 'ansicht' => 'anhang', 'teil' => $t['nummer'] ) + $hier ), 'fdp-anhang' );
			$gr  = size_format( max( 1, $t['groesse'] * ( $t['kodierung'] === 'base64' ? 0.74 : 1 ) ) );
			echo '<li><a href="' . esc_url( $adr ) . '"><span class="dashicons dashicons-paperclip" aria-hidden="true"></span> ' . fdp_h( $t['name'] ) . '</a> <small>' . esc_html( $gr ) . '</small></li>';
		}
		echo '</ul>';
	}
	if ( $inhalt['gekuerzt'] ) {
		echo '<p class="fdp-info">Diese Mail ist sehr lang und wird hier gekürzt angezeigt.</p>';
	}
	if ( $lage['gesperrt'] ) {
		echo '<p class="fdp-info">Bilder aus dem Internet sind ausgeblendet, damit der Absender nicht sieht, dass du die Mail geöffnet hast. <a href="' . esc_url( fdp_url( array( 'ansicht' => 'mail', 'bilder' => wp_create_nonce( 'fdp-bilder-' . $m['uid'] ) ) + $hier ) ) . '">Bilder laden</a></p>';
	}
	if ( $lage['rahmen'] !== '' ) {
		// Ohne „allow-scripts“ läuft in dem Rahmen kein Programm. „allow-same-origin“ braucht die Seite nur, um die Höhe zu messen.
		echo '<iframe class="fdp-html" title="Inhalt der Mail" sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox" referrerpolicy="no-referrer" srcdoc="' . fdp_h( $lage['rahmen'] ) . '"></iframe>';
		echo '<p class="fdp-umschalten"><a href="' . esc_url( fdp_url( array( 'ansicht' => 'mail', 'nur_text' => '1' ) + $hier ) ) . '">Nur Text anzeigen</a></p>';
	} else {
		echo '<div class="fdp-text">' . fdp_text_anzeigen( $inhalt['text'] !== '' ? $inhalt['text'] : 'Diese Mail enthält keinen Text.' ) . '</div>';
		if ( $lage['nur_text'] && $inhalt['html'] !== '' ) {
			echo '<p class="fdp-umschalten"><a href="' . esc_url( fdp_url( array( 'ansicht' => 'mail' ) + $hier ) ) . '">Mit Gestaltung anzeigen</a></p>';
		}
	}
	echo '</article></div>';
	// phpcs:enable
}

/* ---------------------------------------------------------------------------
 * Schreiben
 * ------------------------------------------------------------------------- */

function fdp_html_schreiben( array $lage ) {
	$b     = $lage['brief'];
	$daten = fdp_tresor_lesen();
	$titel = array( 'antwort' => 'Antworten', 'alle' => 'Allen antworten', 'weiter' => 'Weiterleiten' )[ $b['art'] ] ?? 'Neue Mail';
	// phpcs:disable WordPress.Security.EscapeOutput
	echo '<h2>' . esc_html( $titel ) . '</h2>';
	echo '<form method="post" enctype="multipart/form-data" class="fdp-brief" action="' . esc_url( fdp_url( array( 'ansicht' => 'schreiben' ) ) ) . '" data-hoechstens="' . (int) min( FDP_ANHANG_MAX, wp_max_upload_size() ) . '" data-dateien="' . (int) ini_get( 'max_file_uploads' ) . '">';
	wp_nonce_field( 'fdp-senden', '_wpnonce', false );
	fdp_versteckt( array( 'fdp_tun' => 'senden', 'art' => $b['art'], 'zettel' => bin2hex( random_bytes( 16 ) ), 'dateizahl' => '' ) );
	if ( $b['bezug'] ) {
		fdp_versteckt( array( 'bezug_ordner' => $b['bezug']['ordner'], 'bezug_uid' => $b['bezug']['uid'], 'bezug_uv' => $b['bezug']['uv'], 'bezug_id' => $b['bezug']['id'], 'bezug_kette' => $b['bezug']['kette'] ) );
	}
	echo '<p class="fdp-von">Von: ' . fdp_h( fdp_adresse_text( array( 'name' => $daten['name'], 'adresse' => $daten['adresse'] ) ) ) . '</p>';
	$feld = function ( $name, $titel, $wert, $mehr = '' ) {
		echo '<p class="fdp-feld fdp-feld-' . $name . '"><label for="fdp-' . $name . '">' . $titel . '</label><input type="text" id="fdp-' . $name . '" name="' . $name . '" value="' . fdp_h( $wert ) . '" autocomplete="off"' . $mehr . '></p>';
	};
	$adresse = ' inputmode="email" autocapitalize="off" spellcheck="false"';
	$feld( 'an', 'An', $b['an'], $adresse . ( $b['an'] === '' ? ' autofocus' : '' ) );
	echo '<details class="fdp-mehr"' . ( $b['cc'] . $b['bcc'] !== '' ? ' open' : '' ) . '><summary>Cc und Bcc</summary>';
	$feld( 'cc', 'Cc', $b['cc'], $adresse );
	$feld( 'bcc', 'Bcc', $b['bcc'], $adresse );
	echo '</details>';
	$feld( 'betreff', 'Betreff', $b['betreff'] );
	// Ein Zeilenumbruch direkt nach <textarea> wird vom Browser verschluckt, deshalb steht hier einer extra.
	echo '<p class="fdp-feld"><label for="fdp-text">Text</label><textarea id="fdp-text" name="text" rows="18"' . ( $b['an'] !== '' ? ' data-anfang' : '' ) . ">\n" . fdp_h( $b['text'] ) . '</textarea></p>';
	if ( $b['mitnehmen'] ) {
		echo '<fieldset class="fdp-mitnehmen"><legend>Anhänge der Mail mitschicken</legend>';
		foreach ( $b['mitnehmen'] as $t ) {
			fdp_versteckt( array( 'original[' . $t['nummer'] . ']' => $t['name'] ) );
			echo '<label><input type="checkbox" name="mitnehmen[]" value="' . esc_attr( $t['nummer'] ) . '"' . checked( ! empty( $t['an'] ), true, false ) . '> ' . fdp_h( $t['name'] ) . '</label> ';
		}
		echo '</fieldset>';
	}
	echo '<p class="fdp-feld"><label for="fdp-anhaenge">Anhänge (zusammen höchstens ' . esc_html( size_format( min( FDP_ANHANG_MAX, wp_max_upload_size() ) ) ) . ')</label><input type="file" id="fdp-anhaenge" name="anhaenge[]" multiple></p>';
	echo '<p class="fdp-senden"><button class="button button-primary button-hero">Senden</button> <span class="fdp-meldung" role="status"></span></p>';
	echo '</form>';
	// phpcs:enable
}

/* ---------------------------------------------------------------------------
 * Einstellungen
 * ------------------------------------------------------------------------- */

function fdp_html_einstellungen( array $lage ) {
	$da      = fdp_darf_lesen();
	$daten   = $da ? fdp_tresor_lesen() : array();
	$domain  = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$werte   = array_merge( array(
		'adresse'   => 'kontakt@' . $domain,
		'name'      => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		'signatur'  => "Viele Grüße\n" . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		'imap_host' => FDP_IMAP_HOST,
		'smtp_host' => FDP_SMTP_HOST,
	), array_intersect_key( $daten, array_flip( array( 'adresse', 'name', 'signatur', 'imap_host', 'smtp_host' ) ) ), $lage['eingabe'] ?? array() );
	$ports   = get_option( 'fdp_verbindung', array() );
	// phpcs:disable WordPress.Security.EscapeOutput
	?>
	<h2><?php echo $da ? 'Einstellungen' : 'Postfach einrichten'; ?></h2>
	<form method="post" class="fdp-einrichten" action="<?php echo esc_url( fdp_url( array( 'ansicht' => 'einstellungen' ) ) ); ?>">
		<?php
		wp_nonce_field( 'fdp-einrichten', '_wpnonce', false );
		fdp_versteckt( array( 'fdp_tun' => 'einrichten' ) );
		?>
		<p class="fdp-feld"><label for="fdp-adresse">E-Mail-Adresse</label>
			<input type="email" id="fdp-adresse" name="adresse" required autocomplete="off" value="<?php echo fdp_h( $werte['adresse'] ); ?>"></p>
		<p class="fdp-feld"><label for="fdp-passwort">Passwort des Postfachs</label>
			<input type="password" id="fdp-passwort" name="passwort" autocomplete="new-password"<?php echo $da ? ' placeholder="gespeichert, nur zum Ändern ausfüllen"' : ' required'; ?>>
			<span class="description">Das Passwort, mit dem du dich bei mail.ionos.de anmeldest, nicht das vom IONOS-Kundenkonto. Es wird verschlüsselt gespeichert und nie wieder angezeigt.</span></p>
		<p class="fdp-feld"><label for="fdp-name">Name des Absenders</label>
			<input type="text" id="fdp-name" name="name" value="<?php echo fdp_h( $werte['name'] ); ?>">
			<span class="description">Diesen Namen sehen die Empfänger.</span></p>
		<p class="fdp-feld"><label for="fdp-signatur">Text unter jeder neuen Mail</label>
			<textarea id="fdp-signatur" name="signatur" rows="4"><?php echo "\n" . fdp_h( $werte['signatur'] ); ?></textarea></p>
		<details class="fdp-mehr"<?php echo $werte['imap_host'] !== FDP_IMAP_HOST || $werte['smtp_host'] !== FDP_SMTP_HOST ? ' open' : ''; ?>><summary>Mailserver</summary>
			<p class="description">Für IONOS ist alles richtig eingetragen.</p>
			<p class="fdp-feld"><label for="fdp-imap">Posteingangsserver (IMAP)</label><input type="text" id="fdp-imap" name="imap_host" value="<?php echo fdp_h( $werte['imap_host'] ); ?>"></p>
			<p class="fdp-feld"><label for="fdp-smtp">Postausgangsserver (SMTP)</label><input type="text" id="fdp-smtp" name="smtp_host" value="<?php echo fdp_h( $werte['smtp_host'] ); ?>"></p>
			<?php if ( is_array( $ports ) && isset( $ports['zeit'] ) ) : ?>
				<p class="description">Letzte Prüfung der Ports vom Webserver aus (<?php echo esc_html( wp_date( 'd.m.Y, H:i', (int) $ports['zeit'] ) ); ?> Uhr):</p>
				<ul class="fdp-ports">
					<?php foreach ( array_diff_key( $ports, array( 'zeit' => 1 ) ) as $name => $stand ) : ?>
						<li><?php echo fdp_h( strtoupper( $name ) . ': ' . $stand ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</details>
		<p><button class="button button-primary"><?php echo $da ? 'Prüfen und speichern' : 'Postfach verbinden'; ?></button></p>
	</form>
	<?php if ( $da ) : ?>
		<form method="post" class="fdp-trennen" action="<?php echo esc_url( fdp_url() ); ?>">
			<?php
			wp_nonce_field( 'fdp-einrichten', '_wpnonce', false );
			fdp_versteckt( array( 'fdp_tun' => 'trennen' ) );
			?>
			<h3>Postfach trennen</h3>
			<p>Löscht die Zugangsdaten aus WordPress. Deine Mails bleiben bei IONOS.</p>
			<button class="button" data-frage="Zugangsdaten wirklich aus WordPress löschen?">Zugangsdaten löschen</button>
		</form>
	<?php
	endif;
	// phpcs:enable
}
