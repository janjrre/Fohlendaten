<?php
defined( 'ABSPATH' ) || exit;

/**
 * So sehen die Mails aus: die Ausgabe vor dem Spiel und die Bestätigung der Anmeldung.
 *
 * Mailprogramme kennen nur Tabellen und Stile direkt am Element, deshalb sieht das Markup altmodisch aus.
 * In den Mails stecken keine Bilder und keine fremden Schriften. Zu Fotos müsste sonst in jeder Mail stehen, von wem sie sind.
 * Versprechen darf man damit nichts: Brevo kann ein eigenes Zählbild einsetzen.
 *
 * {{ unsubscribe }} und {{ params.DOIurl }} sind Platzhalter. Brevo füllt sie selbst aus, beim Versand über das eigene
 * Postfach macht das dcw_nl_brief_ausgabe() in newsletter-versand.php. Dort geht jede Mail auch als reiner Text mit.
 */

/** Text für die Mail. Geschweifte Klammern sind bei Brevo Platzhalter und dürfen nicht aus einem Beitrag kommen. */
function dcw_nl_sicher( $text ) {
	return str_replace( array( '{', '}' ), array( '&#123;', '&#125;' ), esc_html( $text ) );
}
/** Dasselbe für Betreff und Vorschautext. Dort gibt es kein HTML. */
function dcw_nl_zeile( $text ) {
	return trim( preg_replace( '/\s+/u', ' ', str_replace( array( '{', '}' ), '', wp_strip_all_tags( $text ) ) ) );
}

function dcw_nl_rechtliches() {
	$links = array();
	foreach ( array( 'impressum' => 'Impressum', 'datenschutz' => 'Datenschutz' ) as $slug => $name ) {
		$seite = get_page_by_path( $slug );
		if ( $seite && $seite->post_status === 'publish' ) {
			$links[] = '<a href="' . esc_url( get_permalink( $seite ) ) . '" class="leise" style="color:#4c5952;text-decoration:underline">' . $name . '</a>';
		}
	}
	return implode( ' &nbsp;·&nbsp; ', $links );
}

/** Rahmen um den Inhalt: Kopf mit den Vereinsfarben, Fuß mit den Pflichtangaben. */
function dcw_nl_rahmen( $titel, $vorschau, $rechts, $zeilen, $fuss ) {
	$blog  = dcw_nl_sicher( dcw_nm_blog() );
	$start = esc_url( home_url( '/' ) );
	// Nach dem Vorschautext zeigt das Postfach sonst den Anfang der Mail an. Die unsichtbaren Zeichen halten das frei.
	$leer = $vorschau !== '' ? str_repeat( '&#8199;&#65279;', 60 ) : '';
	$html = '<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="color-scheme" content="light dark">
<meta name="supported-color-schemes" content="light dark">
<title>' . dcw_nl_sicher( $titel ) . '</title>
<style>
body{margin:0;padding:0;-webkit-text-size-adjust:100%}
a{color:#00803c}
@media (max-width:599px){.rand{padding-left:22px!important;padding-right:22px!important}.gross{font-size:27px!important}.riese{font-size:60px!important}}
@media (prefers-color-scheme:dark){.aussen{background:#0a1210!important}.flaeche{background:#141e19!important}.schrift,.schrift a{color:#fff!important}.leise{color:#aebab3!important}.linie{border-color:#3a4741!important}.marke{color:#46c983!important}}
</style>
</head>
<body class="aussen" style="margin:0;padding:0;background:#f0f3ef">
<div style="display:none;max-height:0;overflow:hidden;mso-hide:all">' . dcw_nl_sicher( $vorschau ) . $leer . '</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="aussen" style="background:#f0f3ef"><tr><td align="center" style="padding:0">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;font-family:Arial,Helvetica,sans-serif">
<tr><td class="rand" style="background:#0a1210;padding:22px 36px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
<td style="font-size:24px;line-height:30px;font-weight:bold"><a href="' . $start . '" style="color:#ffffff;text-decoration:none">' . $blog . '</a></td>
<td align="right" style="font-size:14px;line-height:20px;color:#dbe3de">' . dcw_nl_sicher( $rechts ) . '</td>
</tr></table></td></tr>
<tr><td style="font-size:0;line-height:0"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
<tr><td height="4" style="height:4px;background:#ffffff;font-size:0;line-height:0">&nbsp;</td></tr><tr><td height="2" style="height:2px;background:#0a1210;font-size:0;line-height:0">&nbsp;</td></tr><tr><td height="8" style="height:8px;background:#00803c;font-size:0;line-height:0">&nbsp;</td></tr><tr><td height="2" style="height:2px;background:#0a1210;font-size:0;line-height:0">&nbsp;</td></tr>
</table></td></tr>
' . $zeilen . '
<tr><td class="rand" style="padding:26px 36px 40px"><p class="leise" style="margin:0 0 10px;font-size:14px;line-height:21px;color:#4c5952">' . $fuss . '</p>';
	$rechtliches = dcw_nl_rechtliches();
	return $html . '<p class="leise" style="margin:0;font-size:14px;line-height:21px;color:#4c5952">' . $blog . ', unabhängiger Fanblog' . ( $rechtliches !== '' ? '<br>' . $rechtliches : '' ) . '</p></td></tr>
</table>
</td></tr></table>
</body>
</html>';
}

function dcw_nl_knopf( $ziel, $text ) {
	return '<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td style="background:#00803c"><a href="' . $ziel . '" style="display:inline-block;padding:14px 24px;font-size:17px;line-height:22px;font-weight:bold;color:#ffffff;text-decoration:none">' . dcw_nl_sicher( $text ) . '</a></td></tr></table>';
}

/** Ein Abschnitt auf weißem Grund. */
function dcw_nl_abschnitt( $inhalt, $abstand = '30px 36px' ) {
	return '<tr><td class="rand flaeche" style="background:#ffffff;padding:' . $abstand . '">' . $inhalt . "</td></tr>\n";
}

/**
 * Die Ausgabe vor dem Spiel.
 *
 * @param array $i datum, betreff, vorschau, gruss, beitraege (label, titel, text, link), zahl (zahl, text, quelle), spiel (paarung, wann, was, link).
 */
function dcw_nl_mail_ausgabe( $i ) {
	$z = '';
	if ( $i['gruss'] !== '' ) {
		$z .= dcw_nl_abschnitt( '<p class="schrift" style="margin:0;font-size:17px;line-height:26px;color:#0a1210">' . nl2br( dcw_nl_sicher( $i['gruss'] ) ) . '</p>', '30px 36px 0' );
	}
	$marke = function ( $label ) {
		return $label === '' ? '' : '<p class="marke" style="margin:0 0 6px;font-size:14px;line-height:20px;font-weight:bold;color:#00803c">' . dcw_nl_sicher( $label ) . '</p>';
	};
	foreach ( array_values( $i['beitraege'] ) as $nr => $b ) {
		$ziel = esc_url( $b['link'] );
		if ( $nr === 0 ) {
			$z .= dcw_nl_abschnitt( $marke( $b['label'] )
				. '<h1 class="gross schrift" style="margin:0 0 12px;font-size:32px;line-height:1.15;font-weight:bold;color:#0a1210"><a href="' . $ziel . '" style="color:#0a1210;text-decoration:none">' . dcw_nl_sicher( $b['titel'] ) . '</a></h1>'
				. ( $b['text'] !== '' ? '<p class="schrift" style="margin:0 0 20px;font-size:17px;line-height:26px;color:#0a1210">' . dcw_nl_sicher( $b['text'] ) . '</p>' : '' )
				. dcw_nl_knopf( $ziel, 'Zum ' . ( in_array( $b['label'], array( 'Datencheck', 'Dossier', 'Vorbericht' ), true ) ? $b['label'] : 'Beitrag' ) ), '26px 36px 34px' );
			if ( $i['zahl'] ) {
				$z .= '<tr><td class="rand" style="background:#0a1210;padding:28px 36px 30px">'
					. '<p style="margin:0 0 4px;font-size:14px;line-height:20px;font-weight:bold;color:#dbe3de">Die Zahl der Woche</p>'
					. '<p class="riese" style="margin:0 0 8px;font-size:76px;line-height:1;font-weight:bold;color:#46c983">' . dcw_nl_sicher( $i['zahl']['zahl'] ) . '</p>'
					. '<p style="margin:0;font-size:17px;line-height:26px;color:#ffffff">' . dcw_nl_sicher( $i['zahl']['text'] ) . '</p>'
					. '<p style="margin:10px 0 0;font-size:14px;line-height:20px;color:#aebab3">Quelle: ' . dcw_nl_sicher( $i['zahl']['quelle'] ) . '</p></td></tr>' . "\n";
			}
			continue;
		}
		$z .= dcw_nl_abschnitt( '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td class="linie" style="' . ( $nr === 1 && $i['zahl'] ? '' : 'border-top:1px solid #d3dad5;' ) . 'padding:22px 0">' . $marke( $b['label'] )
			. '<h2 class="schrift" style="margin:0 0 6px;font-size:21px;line-height:27px;font-weight:bold;color:#0a1210"><a href="' . $ziel . '" style="color:#0a1210;text-decoration:underline">' . dcw_nl_sicher( $b['titel'] ) . '</a></h2>'
			. ( $b['text'] !== '' ? '<p class="leise" style="margin:0;font-size:16px;line-height:24px;color:#4c5952">' . dcw_nl_sicher( $b['text'] ) . '</p>' : '' ) . '</td></tr></table>', '0 36px' );
	}
	if ( $i['spiel'] ) {
		$s  = $i['spiel'];
		$z .= dcw_nl_abschnitt( '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td class="linie" style="border-top:3px solid #00803c;padding:18px 0 30px">'
			. '<p class="marke" style="margin:0 0 6px;font-size:14px;line-height:20px;font-weight:bold;color:#00803c">Nächstes Spiel</p>'
			. '<p class="schrift" style="margin:0 0 4px;font-size:21px;line-height:27px;font-weight:bold;color:#0a1210">' . dcw_nl_sicher( $s['paarung'] ) . '</p>'
			. '<p class="leise" style="margin:0;font-size:16px;line-height:24px;color:#4c5952">' . dcw_nl_sicher( $s['wann'] ) . ( $s['was'] !== '' ? '<br>' . dcw_nl_sicher( $s['was'] ) : '' ) . '</p>'
			. ( $s['link'] !== '' ? '<p style="margin:10px 0 0;font-size:16px;line-height:24px"><a href="' . esc_url( $s['link'] ) . '" class="marke" style="color:#00803c;font-weight:bold">Zum Vorbericht</a></p>' : '' )
			. '</td></tr></table>', '6px 36px 0' );
	}
	$ort  = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$fuss = 'Du bekommst diese Mail, weil du dich auf ' . dcw_nl_sicher( $ort ) . ' für den Newsletter angemeldet hast. <a href="{{ unsubscribe }}" class="leise" style="color:#4c5952;text-decoration:underline">Hier kannst du dich abmelden</a>.';
	return dcw_nl_rahmen( $i['betreff'], $i['vorschau'], $i['datum'], $z, $fuss );
}

/** Die Mail mit dem Bestätigungslink. Hier darf nichts anderes stehen, vor allem keine Werbung. */
function dcw_nl_bestaetigung_betreff() {
	return 'Bitte bestätige deine Anmeldung bei ' . dcw_nm_blog();
}
function dcw_nl_mail_bestaetigung() {
	$ort = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$p   = '<p class="schrift" style="margin:0 0 20px;font-size:17px;line-height:26px;color:#0a1210">';
	$z   = dcw_nl_abschnitt( $p . 'Auf ' . dcw_nl_sicher( $ort ) . ' hat sich jemand mit dieser Adresse für den Newsletter angemeldet. Warst du das? Dann bestätige es bitte hier:</p>'
		. dcw_nl_knopf( '{{ params.DOIurl }}', 'Anmeldung bestätigen' )
		. '<p class="leise" style="margin:22px 0 0;font-size:14px;line-height:21px;color:#4c5952">Falls der Knopf nicht funktioniert, kopiere diese Adresse in deinen Browser:<br><span style="word-break:break-all">{{ params.DOIurl }}</span></p>', '32px 36px 34px' );
	return dcw_nl_rahmen( dcw_nl_bestaetigung_betreff(), 'Ein Klick fehlt noch, dann bist du dabei.', '', $z, 'Warst du das nicht? Dann musst du nichts tun. Ohne den Klick bekommst du keinen Newsletter, und wir löschen die Adresse nach etwa 30 Tagen.' );
}

/** Für alle, die sich noch einmal anmelden, obwohl sie den Newsletter schon bekommen. Auf der Website steht davon nichts, sonst ließe sich dort jede Adresse abfragen. */
function dcw_nl_schon_betreff() {
	return 'Du bekommst den Newsletter von ' . dcw_nm_blog() . ' schon';
}
function dcw_nl_mail_schon( $link ) {
	$z = dcw_nl_abschnitt( '<p class="schrift" style="margin:0;font-size:17px;line-height:26px;color:#0a1210">Mit dieser Adresse hat sich gerade jemand noch einmal für den Newsletter angemeldet. Du bist aber schon dabei und musst nichts tun.</p>', '32px 36px 34px' );
	return dcw_nl_rahmen( dcw_nl_schon_betreff(), 'Du musst nichts tun.', '', $z, '<a href="' . esc_url( $link ) . '" class="leise" style="color:#4c5952;text-decoration:underline">Hier kannst du dich abmelden</a>.' );
}

/* ---------- Dieselben Mails als reiner Text ---------- */

/** Ein Absatz. Geschweifte Klammern fallen weg, damit kein Beitrag einen Platzhalter einschleust. */
function dcw_nl_klartext( $text ) {
	return trim( str_replace( array( '{', '}' ), '', wp_specialchars_decode( wp_strip_all_tags( $text ), ENT_QUOTES ) ) );
}
function dcw_nl_text_fuss() {
	$zeilen = array( dcw_nm_blog() . ', unabhängiger Fanblog', home_url( '/' ) );
	foreach ( array( 'impressum' => 'Impressum', 'datenschutz' => 'Datenschutz' ) as $slug => $name ) {
		$seite = get_page_by_path( $slug );
		if ( $seite && $seite->post_status === 'publish' ) {
			$zeilen[] = $name . ': ' . get_permalink( $seite );
		}
	}
	return "-- \n" . implode( "\n", $zeilen ) . "\n";
}
function dcw_nl_text_ausgabe( $i ) {
	$teile = array( dcw_nl_klartext( $i['gruss'] ) );
	foreach ( array_values( $i['beitraege'] ) as $nr => $b ) {
		$teile[] = implode( "\n", array_filter( array( dcw_nl_klartext( ( $b['label'] !== '' ? $b['label'] . ': ' : '' ) . $b['titel'] ), dcw_nl_klartext( $b['text'] ), $b['link'] ) ) );
		if ( $nr === 0 && $i['zahl'] ) {
			$teile[] = dcw_nl_klartext( 'Die Zahl der Woche: ' . $i['zahl']['zahl'] ) . "\n" . dcw_nl_klartext( $i['zahl']['text'] ) . "\n" . dcw_nl_klartext( 'Quelle: ' . $i['zahl']['quelle'] );
		}
	}
	if ( $i['spiel'] ) {
		$s       = $i['spiel'];
		$teile[] = implode( "\n", array_filter( array( dcw_nl_klartext( 'Nächstes Spiel: ' . $s['paarung'] ), dcw_nl_klartext( $s['wann'] ), dcw_nl_klartext( $s['was'] ), $s['link'] !== '' ? 'Vorbericht: ' . $s['link'] : '' ) ) );
	}
	$teile[] = "Du bekommst diese Mail, weil du dich für den Newsletter angemeldet hast. Hier kannst du dich abmelden:\n{{ unsubscribe }}";
	$teile[] = dcw_nl_text_fuss();
	return implode( "\n\n", array_filter( $teile ) );
}
function dcw_nl_text_bestaetigung( $link ) {
	$ort = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	return "Auf $ort hat sich jemand mit dieser Adresse für den Newsletter angemeldet. Warst du das? Dann bestätige es bitte hier:\n\n$link\n\nWarst du das nicht? Dann musst du nichts tun. Ohne die Bestätigung bekommst du keinen Newsletter, und wir löschen die Adresse nach etwa 30 Tagen.\n\n" . dcw_nl_text_fuss();
}
function dcw_nl_text_schon( $link ) {
	return "Mit dieser Adresse hat sich gerade jemand noch einmal für den Newsletter angemeldet. Du bist aber schon dabei und musst nichts tun.\n\nHier kannst du dich abmelden:\n$link\n\n" . dcw_nl_text_fuss();
}
