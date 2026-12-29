<?php
defined( 'ABSPATH' ) || exit;

/**
 * Spieltagsleiste: zeigt das nächste Gladbach-Spiel. Gepflegt wird sie unter
 * Einstellungen → Spieltag. Nach dem Abpfiff (Anstoß + 2 Stunden) blendet sie sich aus.
 */

function dcw_spieltag_daten() {
	$d = get_option( 'dcw_spieltag', array() );
	return wp_parse_args( is_array( $d ) ? $d : array(), array(
		'gegner'     => '',
		'anstoss'    => '',
		'ort'        => 'heim',
		'wettbewerb' => 'Bundesliga',
		'runde'      => '',
		'link'       => '',
	) );
}

add_action( 'admin_menu', function () {
	add_options_page( 'Spieltag', 'Spieltag', 'manage_options', 'dcw-spieltag', 'dcw_spieltag_seite' );
} );

add_action( 'admin_init', function () {
	register_setting( 'dcw_spieltag', 'dcw_spieltag', array(
		'type'              => 'array',
		'sanitize_callback' => 'dcw_spieltag_bereinigen',
		'default'           => array(),
	) );
} );

function dcw_spieltag_bereinigen( $w ) {
	$w = is_array( $w ) ? $w : array();
	return array(
		'gegner'     => sanitize_text_field( $w['gegner'] ?? '' ),
		'anstoss'    => preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $w['anstoss'] ?? '' ) ? $w['anstoss'] : '',
		'ort'        => ( $w['ort'] ?? '' ) === 'auswaerts' ? 'auswaerts' : 'heim',
		'wettbewerb' => sanitize_text_field( $w['wettbewerb'] ?? 'Bundesliga' ),
		'runde'      => sanitize_text_field( $w['runde'] ?? '' ),
		'link'       => esc_url_raw( $w['link'] ?? '' ),
	);
}

function dcw_spieltag_seite() {
	$d = dcw_spieltag_daten();
	?>
	<div class="wrap">
		<h1>Nächstes Spiel</h1>
		<p>Die Angaben erscheinen in der Spieltagsleiste auf der Startseite und unter der Kopfzeile.</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'dcw_spieltag' ); ?>
			<table class="form-table" role="presentation">
				<tr><th><label for="dcw-gegner">Gegner</label></th>
					<td><input id="dcw-gegner" class="regular-text" name="dcw_spieltag[gegner]" value="<?php echo esc_attr( $d['gegner'] ); ?>" placeholder="FC Bayern München"></td></tr>
				<tr><th><label for="dcw-anstoss">Anstoß</label></th>
					<td><input id="dcw-anstoss" type="datetime-local" name="dcw_spieltag[anstoss]" value="<?php echo esc_attr( $d['anstoss'] ); ?>"> <span class="description">Ortszeit Deutschland</span></td></tr>
				<tr><th>Ort</th>
					<td><label><input type="radio" name="dcw_spieltag[ort]" value="heim" <?php checked( $d['ort'], 'heim' ); ?>> Heimspiel</label>
						&nbsp; <label><input type="radio" name="dcw_spieltag[ort]" value="auswaerts" <?php checked( $d['ort'], 'auswaerts' ); ?>> Auswärtsspiel</label></td></tr>
				<tr><th><label for="dcw-wettbewerb">Wettbewerb</label></th>
					<td><input id="dcw-wettbewerb" class="regular-text" name="dcw_spieltag[wettbewerb]" value="<?php echo esc_attr( $d['wettbewerb'] ); ?>"></td></tr>
				<tr><th><label for="dcw-runde">Spieltag oder Runde</label></th>
					<td><input id="dcw-runde" class="regular-text" name="dcw_spieltag[runde]" value="<?php echo esc_attr( $d['runde'] ); ?>" placeholder="15. Spieltag"></td></tr>
				<tr><th><label for="dcw-link">Link zum Vorbericht</label></th>
					<td><input id="dcw-link" class="regular-text" type="url" name="dcw_spieltag[link]" value="<?php echo esc_attr( $d['link'] ); ?>"> <span class="description">optional</span></td></tr>
			</table>
			<?php submit_button( 'Speichern' ); ?>
		</form>
	</div>
	<?php
}

function dcw_spieltagsleiste() {
	$d = dcw_spieltag_daten();
	if ( $d['gegner'] === '' || $d['anstoss'] === '' ) {
		return '';
	}
	$zone = wp_timezone();
	try {
		$anstoss = new DateTimeImmutable( $d['anstoss'], $zone );
	} catch ( Exception $e ) {
		return '';
	}
	$jetzt = new DateTimeImmutable( 'now', $zone );
	if ( $anstoss->getTimestamp() + 2 * HOUR_IN_SECONDS < $jetzt->getTimestamp() ) {
		return '';
	}

	$tage = (int) $jetzt->setTime( 0, 0 )->diff( $anstoss->setTime( 0, 0 ) )->format( '%r%a' );
	if ( $anstoss <= $jetzt ) {
		$abstand = 'läuft';
	} elseif ( $tage === 0 ) {
		$abstand = 'heute';
	} elseif ( $tage === 1 ) {
		$abstand = 'morgen';
	} else {
		$abstand = sprintf( 'in %d Tagen', $tage );
	}

	$paarung = $d['ort'] === 'heim' ? 'Gladbach – ' . $d['gegner'] : $d['gegner'] . ' – Gladbach';
	$termin  = wp_date( 'D, j. F, H:i', $anstoss->getTimestamp(), $zone ) . ' Uhr';
	$wo      = trim( $d['wettbewerb'] . ( $d['runde'] !== '' ? ', ' . $d['runde'] : '' ) );

	$html  = '<div class="dcw-spieltag"><div class="dcw-spieltag__innen">';
	$html .= '<span class="dcw-spieltag__label">Nächstes Spiel</span>';
	$html .= '<strong class="dcw-spieltag__paarung">' . esc_html( $paarung ) . '</strong>';
	$html .= '<span class="dcw-spieltag__termin"><time datetime="' . esc_attr( $anstoss->format( 'c' ) ) . '">' . esc_html( $termin ) . '</time> · ' . esc_html( $abstand ) . '</span>';
	if ( $wo !== '' ) {
		$html .= '<span class="dcw-spieltag__wettbewerb">' . esc_html( $wo ) . '</span>';
	}
	if ( $d['link'] !== '' ) {
		$html .= '<a class="dcw-spieltag__link" href="' . esc_url( $d['link'] ) . '">Zum Vorbericht</a>';
	}
	return $html . '</div></div>';
}
add_shortcode( 'spieltag', 'dcw_spieltagsleiste' );
